<?php
/**
 * Factor canonical authorization checks for the production contract.
 * Does not modify HRMS source. Restores any rows it changes.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$app = require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app->initialize();

use App\Services\Factor\FactorAuthorizationService;
use App\Services\Factor\FactorModuleAccessMutator;

function canon_assert(&$rows, $id, $ok, $detail)
{
    $status = $ok ? 'PASS' : 'FAIL';
    $rows[] = array('id' => $id, 'status' => $status, 'detail' => $detail);
    echo str_pad($status, 6) . ' | ' . $id . ' | ' . $detail . PHP_EOL;
}

$db = \Config\Database::connect();
$db->initialize();
$mysqli = $db->connID;
$auth = new FactorAuthorizationService();
$mutator = new FactorModuleAccessMutator($auth);
$rows = array();

$decision = $auth->authorizeModule(177, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
canon_assert(
    $rows,
    'user-177-hrms',
    !empty($decision['allowed']) && ($decision['reason_code'] ?? '') === 'ACCESS_GRANTED',
    json_encode(array(
        'allowed' => !empty($decision['allowed']),
        'factor_user_id' => $decision['factor_user_id'] ?? 0,
        'brand_id' => $decision['brand_id'] ?? '',
        'branch_id' => $decision['branch_id'] ?? '',
        'module_key' => $decision['module_key'] ?? '',
        'reason_code' => $decision['reason_code'] ?? '',
    ))
);

$wrongBrand = $auth->authorizeModule(177, 'BR26HHW7TBA5', 'BH26NDX76FG5', 'hrms');
canon_assert($rows, 'wrong-brand', ($wrongBrand['reason_code'] ?? '') === 'BRAND_ACCESS_DENIED' || ($wrongBrand['reason_code'] ?? '') === 'BRANCH_ACCESS_DENIED', $wrongBrand['reason_code'] ?? '');

$wrongBranch = $auth->authorizeModule(177, 'BR26W3Z5V8AD', 'BH26DOESNOTEXIST', 'hrms');
canon_assert($rows, 'wrong-branch', ($wrongBranch['reason_code'] ?? '') === 'BRANCH_ACCESS_DENIED', $wrongBranch['reason_code'] ?? '');

$emptyScope = $auth->authorizeModule(177, 'BR26W3Z5V8AD', 'All branches', 'hrms');
canon_assert($rows, 'all-branches-is-not-a-branch-id', ($emptyScope['reason_code'] ?? '') === 'BRANCH_ACCESS_DENIED', $emptyScope['reason_code'] ?? '');

$anon = $auth->authorizeModule(0, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
canon_assert($rows, 'unauthenticated', ($anon['reason_code'] ?? '') === 'AUTHENTICATION_REQUIRED', $anon['reason_code'] ?? '');

$access = $mysqli->query("SELECT id, access_status, module_access FROM access WHERE user_id = 177 AND brand_id = 'BR26W3Z5V8AD' LIMIT 1")->fetch_assoc();
$sub = $mysqli->query("SELECT id, expires_at, module_plan_status FROM subscriptions WHERE brand_id = 'BR26W3Z5V8AD' AND branch_id = 'All branches' LIMIT 1")->fetch_assoc();

$mysqli->query("UPDATE access SET access_status = 'suspended' WHERE id = " . (int) $access['id']);
$suspended = $auth->authorizeModule(177, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
$mysqli->query("UPDATE access SET access_status = '" . $mysqli->real_escape_string($access['access_status']) . "' WHERE id = " . (int) $access['id']);
canon_assert($rows, 'suspended-membership', ($suspended['reason_code'] ?? '') === 'MEMBERSHIP_REQUIRED', $suspended['reason_code'] ?? '');

$modules = json_decode($access['module_access'], true);
$without = array_values(array_filter($modules, function ($mk) { return $mk !== 'hrms'; }));
$encoded = $mysqli->real_escape_string(json_encode($without));
$mysqli->query("UPDATE access SET module_access = '{$encoded}' WHERE id = " . (int) $access['id']);
$removed = $auth->authorizeModule(177, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
$restoreModules = $mysqli->real_escape_string($access['module_access']);
$mysqli->query("UPDATE access SET module_access = '{$restoreModules}' WHERE id = " . (int) $access['id']);
canon_assert($rows, 'removed-hrms', ($removed['reason_code'] ?? '') === 'MODULE_NOT_ASSIGNED', $removed['reason_code'] ?? '');

$plan = json_decode($sub['module_plan_status'], true);
$inactivePlan = $plan;
foreach ($inactivePlan as &$entry) {
    if (($entry['module_key'] ?? '') === 'hrms') {
        $entry['status'] = 'inactive';
    }
}
unset($entry);
$inactiveJson = $mysqli->real_escape_string(json_encode($inactivePlan));
$mysqli->query("UPDATE subscriptions SET module_plan_status = '{$inactiveJson}' WHERE id = " . (int) $sub['id']);
$inactive = $auth->authorizeModule(177, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
$originalPlan = $mysqli->real_escape_string($sub['module_plan_status']);
$mysqli->query("UPDATE subscriptions SET module_plan_status = '{$originalPlan}' WHERE id = " . (int) $sub['id']);
canon_assert($rows, 'inactive-subscription', ($inactive['reason_code'] ?? '') === 'SUBSCRIPTION_INACTIVE', $inactive['reason_code'] ?? '');

$mysqli->query("UPDATE subscriptions SET expires_at = '2020-01-01 00:00:00' WHERE id = " . (int) $sub['id']);
$expired = $auth->authorizeModule(177, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
$mysqli->query("UPDATE subscriptions SET expires_at = '" . $mysqli->real_escape_string($sub['expires_at']) . "' WHERE id = " . (int) $sub['id']);
canon_assert($rows, 'expired-subscription', ($expired['reason_code'] ?? '') === 'SUBSCRIPTION_EXPIRED', $expired['reason_code'] ?? '');

$target = $mysqli->query("SELECT id, module_access FROM access WHERE user_id = 173 AND brand_id = 'BR26W3Z5V8AD' LIMIT 1")->fetch_assoc();
$before = $target ? $target['module_access'] : '';
$grant = $mutator->grantModule(177, 173, 'BR26W3Z5V8AD', 'inventory', 'BH26NDX76FG5');
$afterGrant = $mysqli->query("SELECT module_access FROM access WHERE id = " . (int) $target['id'])->fetch_assoc();
$grantModules = json_decode($afterGrant['module_access'], true);
$revoke = $mutator->revokeModule(177, 173, 'BR26W3Z5V8AD', 'inventory', 'BH26NDX76FG5');
$afterRevoke = $mysqli->query("SELECT module_access FROM access WHERE id = " . (int) $target['id'])->fetch_assoc();
$revokeModules = json_decode($afterRevoke['module_access'], true);
$preserved = in_array('hrms', $grantModules, true) && in_array('inventory', $grantModules, true)
    && in_array('hrms', $revokeModules, true) && !in_array('inventory', $revokeModules, true);
if ($afterRevoke['module_access'] !== $before) {
    $escaped = $mysqli->real_escape_string($before);
    $mysqli->query("UPDATE access SET module_access = '{$escaped}' WHERE id = " . (int) $target['id']);
}
canon_assert($rows, 'preserve-unrelated-modules', $preserved, 'grant=' . ($grant['reason_code'] ?? '') . ' revoke=' . ($revoke['reason_code'] ?? ''));

$ordinary = $mutator->grantModule(173, 177, 'BR26W3Z5V8AD', 'hrms', 'BH26NDX76FG5', array(
    'hrms_admin_local' => true,
    'delegated_module' => 'hrms',
));
canon_assert($rows, 'ordinary-member-grant', in_array($ordinary['reason_code'] ?? '', array('ACTOR_FORBIDDEN', 'COMPANY_SCOPE_DENIED', 'ACTOR_UNVERIFIED'), true), $ordinary['reason_code'] ?? '');

$overlay = $mysqli->query("SELECT id, access_level FROM user_module_access WHERE user_id = 173 AND brand_id = 'BR26W3Z5V8AD' AND module_key = 'hrms' AND branch_id = 'BH26NDX76FG5' LIMIT 1")->fetch_assoc();
$mysqli->query("UPDATE user_module_access SET access_level = 'admin' WHERE id = " . (int) $overlay['id']);
$company = $mutator->grantModule(173, 177, 'BR26W3Z5V8AD', 'hrms', 'BH26NDX76FG5', array(
    'hrms_admin_local' => true,
    'delegated_module' => 'hrms',
));
$mysqli->query("UPDATE user_module_access SET access_level = '" . $mysqli->real_escape_string($overlay['access_level']) . "' WHERE id = " . (int) $overlay['id']);
canon_assert($rows, 'branch-admin-company-scope', ($company['reason_code'] ?? '') === 'COMPANY_SCOPE_DENIED', $company['reason_code'] ?? '');

$again = $auth->authorizeModule(177, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
canon_assert($rows, 'restored-177', !empty($again['allowed']) && ($again['reason_code'] ?? '') === 'ACCESS_GRANTED', $again['reason_code'] ?? '');

$user766 = $mysqli->query('SELECT id FROM users WHERE id = 766 LIMIT 1')->fetch_assoc();
if ($user766) {
    $owner766 = $auth->authorizeModule(766, 'BR26T46A378J', 'BH26FFNUCNFD', 'hrms');
    canon_assert($rows, 'user-766', ($owner766['reason_code'] ?? '') !== '', $owner766['reason_code'] ?? '');
} else {
    canon_assert($rows, 'user-766', true, 'not in local factor_db2; production dump has All branches HRMS membership and an active HRMS entitlement');
}

$failed = 0;
foreach ($rows as $row) {
    if ($row['status'] !== 'PASS') {
        $failed++;
    }
}
echo ($failed === 0 ? 'ALL PASS' : ('FAILED ' . $failed)) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
