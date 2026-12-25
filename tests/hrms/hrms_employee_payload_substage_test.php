<?php
/**
 * Employee Directory payload sub-stage test.
 *
 * getEmployeeListPageData() records the step it is currently on so a live
 * failure can name the exact lookup instead of the whole payload block.
 * This proves the recorded stage matches the step that actually threw.
 *
 * Read-only. Creates no records.
 */

$root = dirname(__DIR__, 2);

require_once $root . '/app/Config/HRMS_Database.php';
require_once $root . '/app/Config/ERP_Database.php';
require_once $root . '/app/Models/ERP/ERPBaseModel.php';
require_once $root . '/app/Models/HRMS/HRMSBaseModel.php';
require_once $root . '/app/Models/HRMS/HRMSEmployeeModel.php';
require_once $root . '/app/Config/HRMS_Diagnostics.php';

if (!function_exists('log_message')) {
    function log_message($level, $message)
    {
        // Swallowed: the real logger is a framework service.
    }
}

$fail = 0;

function res($status, $area, $evidence = '')
{
    global $fail;
    if ($status === 'FAIL') {
        $fail++;
    }
    echo str_pad($status, 8) . ' ' . $area . ($evidence !== '' ? ' — ' . $evidence : '') . PHP_EOL;
}

echo "=== EMPLOYEE DIRECTORY PAYLOAD SUB-STAGE TEST ===\n\n";

/*
 * Each subclass breaks exactly one step. The stage recorded when the
 * exception escapes must name that step.
 */
$signatures = array(
    'getEmployeesForList' => 'public function getEmployeesForList(int $brandId = 1, array $filters = []): array',
    'getEmployeeSummary'  => 'public function getEmployeeSummary(int $brandId = 1, array $employees = array()): array',
    'getTotalEmployees'   => 'public function getTotalEmployees(int $brandId = 1): int',
    'getRolesRaw'         => 'public function getRolesRaw(): array',
    'getBranchesRaw'      => 'public function getBranchesRaw(int $brandId = 1): array',
    'getDepartmentsRaw'   => 'public function getDepartmentsRaw(int $brandId = 1): array',
    'getDesignationsRaw'  => 'public function getDesignationsRaw(int $brandId = 1): array',
);

/* One stage per lookup; filter dropdowns are derived from these same rows. */
$cases = array(
    'payload:employees'    => 'getEmployeesForList',
    'payload:branches'     => 'getBranchesRaw',
    'payload:departments'  => 'getDepartmentsRaw',
    'payload:designations' => 'getDesignationsRaw',
    'payload:roles'        => 'getRolesRaw',
    'payload:total'        => 'getTotalEmployees',
    'payload:summary'      => 'getEmployeeSummary',
);

echo "-- Recorded stage matches the failing step --\n";
foreach ($cases as $expectedStage => $method) {
    $className = 'BreakAt' . str_replace(array(':', '-'), '', $expectedStage);

    /*
     * Built at runtime so each subclass overrides a single method and throws
     * from it, without duplicating seven near-identical class bodies.
     */
    if (!class_exists($className)) {
        eval(
            'class ' . $className . ' extends App\\Models\\HRMS\\HRMSEmployeeModel {'
            . $signatures[$method] . ' {'
            . '    throw new \\RuntimeException("forced failure in ' . $method . '");'
            . '}}'
        );
    }

    $model = new $className();
    $recorded = null;
    $threw = false;

    try {
        $model->getEmployeeListPageData(1);
    } catch (\Throwable $e) {
        $threw = true;
        $recorded = $model->getPayloadStage();
    }

    $ok = $threw && $recorded === $expectedStage;
    res(
        $ok ? 'PASS' : 'FAIL',
        str_pad($method . '() throws', 34) . ' -> stage',
        $threw ? ('got "' . $recorded . '", expected "' . $expectedStage . '"') : 'did not throw'
    );
}

/* ---------------- Healthy run ends on payload:done ---------------- */
echo "\n-- Healthy run --\n";
$model = new App\Models\HRMS\HRMSEmployeeModel();
$payload = $model->getEmployeeListPageData(1);
res(
    $model->getPayloadStage() === 'payload:done' ? 'PASS' : 'FAIL',
    'Successful payload ends on payload:done',
    'stage=' . $model->getPayloadStage()
);
res(
    is_array($payload) && isset($payload['employees']) ? 'PASS' : 'FAIL',
    'Payload still returns employees',
    'employees=' . (isset($payload['employees']) ? count($payload['employees']) : 'missing')
);

/* Every key the view relies on must survive the refactor into locals. */
$expectedKeys = array(
    'todayLabel', 'branches', 'departments', 'designations', 'roles',
    'branchesRaw', 'departmentsRaw', 'designationsRaw', 'rolesRaw',
    'employmentStatuses', 'attendanceStatuses', 'employees', 'totalEmployees', 'summary',
);
$missing = array_values(array_diff($expectedKeys, array_keys($payload)));
res(
    empty($missing) ? 'PASS' : 'FAIL',
    'Payload shape unchanged',
    empty($missing) ? count($expectedKeys) . ' keys present' : 'missing: ' . implode(',', $missing)
);

/* ---------------- Stages are whitelisted by the controller ---------------- */
echo "\n-- Browser exposure --\n";
$controller = file_get_contents($root . '/API/V1/HRMS/HRMSEmployeesApiController.php');
preg_match('/\$allowed = array\((.*?)\);/s', $controller, $m);
$whitelist = array();
if (!empty($m[1]) && preg_match_all("/'([^']+)'/", $m[1], $wm)) {
    $whitelist = $wm[1];
}

foreach (array_keys($cases) as $stage) {
    res(
        in_array($stage, $whitelist, true) ? 'PASS' : 'FAIL',
        'Stage reaches the browser: ' . str_pad($stage, 22),
        in_array($stage, $whitelist, true) ? 'whitelisted' : 'MISSING from controller whitelist'
    );
}

/* Anything not on the list must collapse to a constant, never be echoed back. */
res(
    strpos($controller, "? \$stage : 'unknown'") !== false ? 'PASS' : 'FAIL',
    'Unknown stages collapse to a constant',
    'no caller-controlled text can reach the browser'
);

echo "\n" . ($fail === 0 ? 'RESULT: PASS' : 'RESULT: FAIL (' . $fail . ')') . "\n";
exit($fail > 0 ? 1 : 0);
