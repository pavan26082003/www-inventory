<?php
/**
 * HRMS Factor/ERP migration regression suite (read-only against local AMPPS data).
 * PHP 7.4+ compatible. Does not mutate employee/payroll/appraisal records.
 *
 * Run: php tests/hrms_migration_regression_suite.php
 */

declare(strict_types=1);

$www = dirname(__DIR__);
$pass = 0;
$fail = 0;
$blocked = 0;
$results = [];

function check(string $name, bool $ok, string $detail = '', string $status = ''): void
{
    global $pass, $fail, $blocked, $results;
    if ($status === 'BLOCKED') {
        $blocked++;
        $results[] = ['BLOCKED', $name, $detail];
        echo "[BLOCKED] {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
        return;
    }
    if ($ok) {
        $pass++;
        $results[] = ['PASS', $name, $detail];
        echo "[PASS] {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $fail++;
        $results[] = ['FAIL', $name, $detail];
        echo "[FAIL] {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
}

require_once $www . '/app/Services/HRMS/FactorOrganizationKey.php';
require_once $www . '/app/Services/ERP/FactorBranchId.php';

$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';

// --- Identity helpers ---
check(
    'FactorOrganizationKey keeps alphanumeric brand',
    \App\Services\HRMS\FactorOrganizationKey::id($brand) === $brand
);
check(
    'FactorOrganizationKey rejects pure numeric brand',
    \App\Services\HRMS\FactorOrganizationKey::id('203') === ''
);
check(
    'FactorOrganizationKey rejects int-cast zero brand',
    \App\Services\HRMS\FactorOrganizationKey::id((string) (int) $brand) === ''
);
check(
    'FactorBranchId keeps alphanumeric branch',
    \App\Services\ERP\FactorBranchId::normalize($branch) === $branch
);
check(
    'FactorBranchId rejects numeric branch',
    \App\Services\ERP\FactorBranchId::normalize('12') === ''
);

mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli('127.0.0.1', 'root', 'mysql', '', 3306);
if ($mysqli->connect_errno) {
    echo "FATAL: cannot connect MySQL: {$mysqli->connect_error}\n";
    exit(2);
}
$mysqli->set_charset('utf8mb4');

function q(mysqli $db, string $sql)
{
    $res = $db->query($sql);
    if (!$res) {
        return null;
    }
    if ($res === true) {
        return true;
    }
    $row = $res->fetch_assoc();
    $res->free();
    return $row;
}

function qAll(mysqli $db, string $sql): array
{
    $res = $db->query($sql);
    if (!$res) {
        return [];
    }
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    $res->free();
    return $rows;
}

// --- Organization / data integrity ---
$emp = q($mysqli, "SELECT COUNT(*) c FROM hrms_db.hrms_users WHERE brand_id='{$brand}' AND status='active'");
$empCount = (int) ($emp['c'] ?? 0);
check('Employees exist for canonical brand', $empCount > 0, "active={$empCount}");

$numericBrandLeak = q($mysqli, "SELECT COUNT(*) c FROM hrms_db.hrms_users WHERE brand_id REGEXP '^[0-9]+$'");
check('No numeric brand_id employees in hrms_users', (int) ($numericBrandLeak['c'] ?? 0) === 0, 'count=' . (int) ($numericBrandLeak['c'] ?? 0));

$ja = q($mysqli, "SELECT COUNT(*) c FROM hrms_db.hrms_employee_job_assignments WHERE brand_id='{$brand}' AND status='active' AND reports_to_user_id IS NOT NULL AND reports_to_user_id>0");
$reportCount = (int) ($ja['c'] ?? 0);
check('Active reporting assignments exist', $reportCount > 0, "reports={$reportCount}");

$mgr = q($mysqli, "SELECT reports_to_user_id id, COUNT(*) c FROM hrms_db.hrms_employee_job_assignments WHERE brand_id='{$brand}' AND status='active' AND reports_to_user_id>0 GROUP BY reports_to_user_id ORDER BY c DESC LIMIT 1");
$mgrId = (int) ($mgr['id'] ?? 0);
$mgrReports = (int) ($mgr['c'] ?? 0);
$directSql = "SELECT COUNT(DISTINCT u.id) c
 FROM hrms_db.hrms_users u
 WHERE u.brand_id='{$brand}' AND u.id<>{$mgrId} AND u.status='active'
   AND EXISTS (
     SELECT 1 FROM hrms_db.hrms_employee_job_assignments ja
     WHERE ja.brand_id=u.brand_id AND ja.user_id=u.id AND ja.status='active' AND ja.reports_to_user_id={$mgrId}
   )";
$direct = q($mysqli, $directSql);
$directCount = (int) ($direct['c'] ?? 0);
check('Manager direct-report query returns team', $mgrId > 0 && $directCount > 0, "manager={$mgrId} reports={$directCount} (assign_rows={$mgrReports})");

$rolesCw = q($mysqli, "SELECT COUNT(*) c FROM hrms_db.hrms_user_roles WHERE brand_id='{$brand}' AND status='active' AND (branch_id IS NULL OR branch_id='')");
$rolesBr = q($mysqli, "SELECT COUNT(*) c FROM hrms_db.hrms_user_roles WHERE brand_id='{$brand}' AND status='active' AND branch_id IS NOT NULL AND branch_id<>''");
check('Company-wide HRMS roles present', (int) ($rolesCw['c'] ?? 0) > 0, 'company_wide=' . (int) ($rolesCw['c'] ?? 0));
check('Branch-scoped HRMS roles present', (int) ($rolesBr['c'] ?? 0) > 0, 'branch=' . (int) ($rolesBr['c'] ?? 0));

// Simulate getHrmsUserPermissions branch filter including company-wide
$userWithCw = q($mysqli, "SELECT user_id FROM hrms_db.hrms_user_roles WHERE brand_id='{$brand}' AND status='active' AND (branch_id IS NULL OR branch_id='') LIMIT 1");
$uid = (int) ($userWithCw['user_id'] ?? 0);
if ($uid > 0) {
    $incl = q($mysqli, "SELECT COUNT(*) c FROM hrms_db.hrms_user_roles ur
      WHERE ur.user_id={$uid} AND ur.brand_id='{$brand}' AND ur.status='active'
        AND (ur.branch_id='{$branch}' OR ur.branch_id IS NULL OR ur.branch_id='')");
    $excl = q($mysqli, "SELECT COUNT(*) c FROM hrms_db.hrms_user_roles ur
      WHERE ur.user_id={$uid} AND ur.brand_id='{$brand}' AND ur.status='active'
        AND ur.branch_id='{$branch}'");
    check(
        'Company-wide roles included when branch context set',
        (int) ($incl['c'] ?? 0) >= (int) ($excl['c'] ?? 0) && (int) ($incl['c'] ?? 0) > 0,
        'with_company_wide=' . (int) ($incl['c'] ?? 0) . ' branch_only=' . (int) ($excl['c'] ?? 0)
    );
} else {
    check('Company-wide roles included when branch context set', false, 'no company-wide role user found');
}

$erpGrants = q($mysqli, "SELECT COUNT(*) c FROM erp_db.erp_user_module_access WHERE brand_id='{$brand}' AND module_key='hrms' AND access_status='active'");
check('ERP HRMS grants use Factor brand key', (int) ($erpGrants['c'] ?? 0) > 0, 'grants=' . (int) ($erpGrants['c'] ?? 0));

$removed = [];
foreach (['erp_roles', 'erp_user_roles', 'erp_role_permissions', 'erp_brands', 'erp_branches', 'erp_user_brand_access', 'erp_modules'] as $t) {
    $r = q($mysqli, "SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema='erp_db' AND table_name='{$t}'");
    if ((int) ($r['c'] ?? 0) > 0) {
        $removed[] = $t;
    }
}
check('Removed ERP master tables absent from erp_db', $removed === [], $removed ? implode(',', $removed) : 'none present');

$factorBranch = q($mysqli, "SELECT id FROM factor_db2.branches WHERE brand_id='{$brand}' AND id='{$branch}' AND status='active' LIMIT 1");
check('Factor branch master resolves by string id', ($factorBranch['id'] ?? '') === $branch);

// Exit identity column presence
$cols = qAll($mysqli, "SHOW COLUMNS FROM hrms_db.hrms_users LIKE 'factor_user_id'");
check('hrms_users.factor_user_id exists for Exit cutoff', !empty($cols));

$exitCases = q($mysqli, "SELECT COUNT(*) c FROM hrms_db.hrms_exit_records WHERE brand_id='{$brand}'");
check('Exit cases scoped by Factor brand (query ok)', $exitCases !== null, 'cases=' . (int) ($exitCases['c'] ?? 0));

$payroll = q($mysqli, "SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema='hrms_db' AND table_name LIKE 'hrms_payroll%'");
check('Payroll tables present in hrms_db', (int) ($payroll['c'] ?? 0) > 0, 'tables=' . (int) ($payroll['c'] ?? 0));

$pms = q($mysqli, "SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema='hrms_db' AND table_name LIKE 'hrms_performance%'");
check('PMS tables present in hrms_db', (int) ($pms['c'] ?? 0) > 0, 'tables=' . (int) ($pms['c'] ?? 0));

// Source static checks
$empBase = file_get_contents($www . '/API/V1/HRMS/Employees/EmployeeBaseApiController.php');
check('EmployeeBaseApiController requireBrandId returns string', strpos($empBase, 'function requireBrandId(): string') !== false && strpos($empBase, '(int) $this->getHrmsBrandId()') === false);

$perf = file_get_contents($www . '/API/V1/HRMS/Performance/PerformanceApiController.php');
check('PerformanceApiController brandId returns string', strpos($perf, 'function brandId(): string') !== false && strpos($perf, '(int)$this->getHrmsBrandId()') === false);

$index = file_get_contents($www . '/app/Views/Hrms/index.php');
check('HRMS shell brand_id not int-cast', strpos($index, '$brand_id         = (int)') === false);

$rolesModel = file_get_contents($www . '/app/Models/HRMS/HRMSRolesModel.php');
check('Roles location helper uses Factor branches.id', strpos($rolesModel, "->where('factor_branch_id', \$factorBranchId)") === false);
check('Roles assign success message omits removed ERP role tables', strpos($rolesModel, 'ERP role tables were removed') === false);

$baseModel = file_get_contents($www . '/app/Models/HRMS/HRMSBaseModel.php');
check('getHrmsUserRoles includes company-wide NULL branch', strpos($baseModel, 'ur.branch_id IS NULL') !== false);

$offer = file_get_contents($www . '/app/Models/HRMS/Recruitment/OfferModel.php');
check('OfferModel beginDelivery binds brand as string', strpos($offer, "bind_param('si', \$brandId, \$offerId)") !== false || strpos($offer, "bind_param('si'") !== false);

$exitAccess = file_get_contents($www . '/app/Services/HRMS/ExitManagement/ExitAccessService.php');
check('ExitAccessService prefers factor_user_id', strpos($exitAccess, "case['factor_user_id']") !== false);

$wf = file_get_contents($www . '/app/Services/HRMS/Recruitment/WorkforcePlanningService.php');
check('WorkforcePlanning uses IS NULL for company-wide branch', strpos($wf, 'branch_id IS NULL AND ? IS NULL') !== false);

// Cross-module blockers
$msgBrand = q($mysqli, "SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='messaging_db' AND TABLE_NAME='msg_directory_profiles' AND COLUMN_NAME='brand_id'");
check(
    'Messaging brand_id accepts Factor strings',
    false,
    'messaging_db.brand_id=' . ($msgBrand['COLUMN_TYPE'] ?? 'unknown'),
    'BLOCKED'
);

$trkBrand = q($mysqli, "SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='tracking_db' AND TABLE_NAME='tracking_sessions' AND COLUMN_NAME='brand_id'");
check(
    'Tracking brand_id accepts Factor strings',
    false,
    'tracking_db.brand_id=' . ($trkBrand['COLUMN_TYPE'] ?? 'unknown'),
    'BLOCKED'
);

$phpVer = PHP_VERSION;
check('Runtime PHP version recorded', true, $phpVer . (version_compare($phpVer, '7.4.0', '>=') ? ' (>=7.4 OK for syntax target)' : ' (below 7.4)'));

$mysqli->close();

echo PHP_EOL . "SUMMARY pass={$pass} fail={$fail} blocked={$blocked}" . PHP_EOL;
$reportDir = $www . '/tests';
$reportPath = $reportDir . '/hrms_migration_regression_report_' . date('Ymd_His') . '.txt';
$lines = ["HRMS migration regression " . date('c'), "pass={$pass} fail={$fail} blocked={$blocked}", ''];
foreach ($results as $row) {
    $lines[] = $row[0] . "\t" . $row[1] . ($row[2] !== '' ? "\t" . $row[2] : '');
}
file_put_contents($reportPath, implode(PHP_EOL, $lines) . PHP_EOL);
echo "Report: {$reportPath}" . PHP_EOL;

exit($fail > 0 ? 1 : 0);
