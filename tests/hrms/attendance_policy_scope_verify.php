<?php

declare(strict_types=1);

/** Future-dated, self-cleaning test of the simplified policy save contract. */
$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\HRMSOrganizationModel;
use Config\HRMS_Database;

$brand = 'BR26W3Z5V8AD';
$departmentId = 129;
$employeeId = 3302;
$actorId = 1;
$ruleId = 0;
$ruleSetId = 0;
$pass = 0;
$fail = 0;
function apsvCheck(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
    $ok ? $pass++ : $fail++;
}

$db = HRMS_Database::ci();
try {
    $model = new HRMSOrganizationModel();
    $companyBefore = $db->query(
        "SELECT COUNT(*) AS n FROM hrms_org_rules r JOIN hrms_org_rule_sets s ON s.id=r.rule_set_id
         WHERE r.brand_id=? AND r.rule_type='attendance_policy' AND s.scope_type='company' AND r.status<>'archived'",
        array($brand)
    )->getRowArray();

    $saved = $model->saveAttendancePolicyDefinition($brand, array(
        'rule_type' => 'attendance_policy',
        'scope_type' => 'department',
        'department_id' => $departmentId,
        'effective_from' => '2035-01-01',
        'effective_to' => '2035-12-31',
        'config' => array(
            'grace_minutes' => 7,
            'minimum_full_day_minutes' => 480,
            'minimum_half_day_minutes' => 240,
            'auto_mark_absent' => 1,
        ),
    ), $actorId);
    $ruleId = (int) ($saved['rule_id'] ?? 0);
    $ruleSetId = (int) ($saved['rule_set_id'] ?? 0);
    apsvCheck('department policy saves', $ruleId > 0 && $ruleSetId > 0);

    $savedAgain = $model->saveAttendancePolicyDefinition($brand, array(
        'rule_type' => 'attendance_policy',
        'scope_type' => 'department',
        'department_id' => $departmentId,
        'effective_from' => '2035-01-01',
        'effective_to' => '2035-12-31',
        'config' => array('grace_minutes' => 9),
    ), $actorId);
    apsvCheck(
        'repeated save updates instead of duplicating',
        (int) ($savedAgain['rule_id'] ?? 0) === $ruleId && (int) ($savedAgain['rule_set_id'] ?? 0) === $ruleSetId
    );

    $setup = $model->getEffectiveAttendanceSetup($brand, $employeeId, '2035-06-15');
    apsvCheck(
        'department override wins for matching employee/date',
        (int) ($setup['attendance_policy']['config']['grace_minutes'] ?? -1) === 9
            && (string) ($setup['attendance_policy']['scope'] ?? '') === 'department',
        json_encode($setup['attendance_policy'] ?? array())
    );

    $companyAfter = $db->query(
        "SELECT COUNT(*) AS n FROM hrms_org_rules r JOIN hrms_org_rule_sets s ON s.id=r.rule_set_id
         WHERE r.brand_id=? AND r.rule_type='attendance_policy' AND s.scope_type='company' AND r.status<>'archived'",
        array($brand)
    )->getRowArray();
    apsvCheck('company default remains unchanged', (int) ($companyBefore['n'] ?? -1) === (int) ($companyAfter['n'] ?? -2));

    $wrongBrandBlocked = false;
    try {
        $model->saveAttendancePolicyDefinition('BR-INVALID-QA', array(
            'rule_type' => 'attendance_policy',
            'scope_type' => 'department',
            'department_id' => $departmentId,
            'effective_from' => '2035-01-01',
            'config' => array('grace_minutes' => 5),
        ), $actorId);
    } catch (Throwable $e) {
        $wrongBrandBlocked = true;
    }
    apsvCheck('cross-company policy scope is rejected', $wrongBrandBlocked);
} catch (Throwable $e) {
    $fail++;
    echo 'ERROR ' . get_class($e) . ': ' . $e->getMessage() . PHP_EOL;
} finally {
    if ($ruleId > 0 || $ruleSetId > 0) {
        $db->table('hrms_org_rule_audit_logs')->where('brand_id', $brand)
            ->groupStart()->where('rule_id', $ruleId)->orWhere('rule_set_id', $ruleSetId)->groupEnd()->delete();
        if ($ruleId > 0) $db->table('hrms_org_rules')->where('brand_id', $brand)->where('id', $ruleId)->delete();
        if ($ruleSetId > 0) $db->table('hrms_org_rule_sets')->where('brand_id', $brand)->where('id', $ruleSetId)->delete();
    }
}

echo 'RESULT pass=' . $pass . ' fail=' . $fail . PHP_EOL;
exit($fail === 0 ? 0 : 1);

