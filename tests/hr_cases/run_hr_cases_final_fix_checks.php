<?php
/**
 * Quick API checks after FINAL fixture + P1 fixes (manager participant, view scope).
 * Uses Factor cookie login. PHP 7.4.
 */
$root = dirname(__DIR__, 2);
require $root . '/tests/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HrCases\HrCaseModel;
use App\Services\HRMS\HrCases\HrCasePermissionResolver;
use Config\HRMS_Database;

$stateFile = $root . '/writable/hr-cases-final-uat/state.json';
$state = json_decode((string) file_get_contents($stateFile), true);
if (!$state) {
    fwrite(STDERR, "No FINAL state\n");
    exit(2);
}
$BASE = $state['hrms_admin_url'] ? preg_replace('#/hrms/admin$#', '', $state['hrms_admin_url']) : 'http://localhost/index.php';
$PREFIX = $state['prefix'];
$pass = 0;
$fail = 0;

function qok(&$pass, &$fail, $name, $ok, $detail = '')
{
    if ($ok) {
        $pass++;
        echo "PASS  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $fail++;
        echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
}

qok($pass, $fail, 'scope_view_alone_none', HrCasePermissionResolver::scopeMode(array('hr_cases.view')) === 'none');
qok($pass, $fail, 'scope_triage_operations', HrCasePermissionResolver::scopeMode(array('hr_cases.view', 'hr_cases.triage')) === 'operations');
qok($pass, $fail, 'scope_approve_approver', HrCasePermissionResolver::scopeMode(array('hr_cases.view', 'hr_cases.approve')) === 'approver');

$hrms = HRMS_Database::connect();
$model = new HrCaseModel();
$brand = (int) $state['brand_id'];
$mgr = (int) $state['personas']['manager']['hrms_user_id'];
$hrOps = (int) $state['personas']['hr_ops']['hrms_user_id'];
$caseId = 0;
foreach ($state['cases'] as $c) {
    if (!empty($c['id'])) {
        $caseId = (int) $c['id'];
        break;
    }
}
if ($caseId <= 0) {
    $row = $hrms->query("SELECT id FROM hrms_hr_cases WHERE title LIKE '" . $hrms->real_escape_string($PREFIX) . "%' LIMIT 1")->fetch_assoc();
    $caseId = (int) ($row['id'] ?? 0);
}

try {
    $part = $model->addParticipant($brand, $caseId, $hrOps, array(
        'user_id' => $mgr,
        'participant_role' => 'manager',
    ));
    $role = (string) ($part['participant_role'] ?? '');
    qok($pass, $fail, 'manager_participant_role_persists', $role === 'manager', $role);
} catch (Throwable $e) {
    qok($pass, $fail, 'manager_participant_role_persists', false, $e->getMessage());
}

$list = $model->getCaseList($brand, array(
    '_scope_mode' => 'manager',
    '_actor_user_id' => $mgr,
    '_permissions' => array('hr_cases.manager.view'),
    'manager_view' => 'requires',
    'per_page' => 50,
));
$found = false;
foreach (($list['rows'] ?? array()) as $row) {
    if ((int) ($row['id'] ?? 0) === $caseId) {
        $found = true;
        break;
    }
}
qok($pass, $fail, 'cases_requiring_me_sees_manager_participant', $found, 'case=' . $caseId . ' total=' . (int) ($list['pagination']['total'] ?? 0));

echo "TOTAL pass={$pass} fail={$fail}\n";
exit($fail > 0 ? 1 : 0);
