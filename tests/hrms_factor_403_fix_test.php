<?php
/**
 * HRMS consumes the shared Factor authorization contract.
 * Read-only for Factor rows except a grant/revoke that restores the original module list.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$app = require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app->initialize();

use App\Models\HRMS\HRMSBaseModel;
use App\Services\HRMS\Authorization\FactorAuthorizationService;
use App\Services\HRMS\Authorization\FactorModuleAccessMutator;

function h403(&$rows, $id, $ok, $detail)
{
    $status = $ok ? 'PASS' : 'FAIL';
    $rows[] = array('id' => $id, 'status' => $status, 'detail' => $detail);
    echo str_pad($status, 6) . ' | ' . $id . ' | ' . $detail . PHP_EOL;
}

$rows = array();
$auth = new FactorAuthorizationService();
h403($rows, 'adapter-is-shared-service', $auth instanceof \App\Services\Factor\FactorAuthorizationService, get_class($auth));

$source = file_get_contents(FCPATH . 'app/Services/HRMS/Authorization/FactorAuthorizationService.php');
h403($rows, 'no-obsolete-subscription-sql', strpos($source, 'subscription_status') === false && strpos($source, 'modules_json') === false, 'adapter source');

$decision = $auth->authorizeModule(177, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
h403(
    $rows,
    'owner-177-hrms',
    !empty($decision['allowed']) && ($decision['reason_code'] ?? '') === 'ACCESS_GRANTED',
    (string) ($decision['reason_code'] ?? '')
);

$branches = $auth->listAuthorizedBranches(177, 'BR26W3Z5V8AD');
$branchIds = array();
foreach ((array) ($branches['branches'] ?? array()) as $branch) {
    $branchIds[] = (string) ($branch['id'] ?? '');
}
h403($rows, 'all-branches-expands', !empty($branches['ok']) && in_array('BH26NDX76FG5', $branchIds, true) && count($branchIds) > 1, implode(',', $branchIds));

$wrongBrand = $auth->authorizeModule(177, 'BR26HHW7TBA5', 'BH26NDX76FG5', 'hrms');
h403($rows, 'wrong-brand', ($wrongBrand['reason_code'] ?? '') === 'BRAND_ACCESS_DENIED', (string) ($wrongBrand['reason_code'] ?? ''));

$wrongBranch = $auth->authorizeModule(177, 'BR26W3Z5V8AD', 'BH26DOESNOTEXIST', 'hrms');
h403($rows, 'wrong-branch', ($wrongBranch['reason_code'] ?? '') === 'BRANCH_ACCESS_DENIED', (string) ($wrongBranch['reason_code'] ?? ''));

$missing = $auth->authorizeModule(6, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
h403($rows, 'hrms-not-assigned', ($missing['reason_code'] ?? '') === 'MODULE_NOT_ASSIGNED', (string) ($missing['reason_code'] ?? ''));

$anon = $auth->authorizeModule(0, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
h403($rows, 'unauthenticated', ($anon['reason_code'] ?? '') === 'AUTHENTICATION_REQUIRED', (string) ($anon['reason_code'] ?? ''));

$model = new HRMSBaseModel();
$context = $model->buildHrmsErpContext(177, '', 'BR26W3Z5V8AD', '');
h403(
    $rows,
    'owner-entry-context',
    !empty($context['erp_can_access'])
        && ($context['brand_id'] ?? '') === 'BR26W3Z5V8AD'
        && ($context['branch_id'] ?? '') === 'BH26NDX76FG5'
        && ($context['factor_reason_code'] ?? '') === 'ACCESS_GRANTED',
    'brand=' . ($context['brand_id'] ?? '') . ' branch=' . ($context['branch_id'] ?? '') . ' reason=' . ($context['authorization_failure_reason_code'] ?? '') . ' msg=' . ($context['message'] ?? '')
);

$existing = $model->findHrmsUserForAuthorizedIdentity(177, 177, 'BR26W3Z5V8AD');
h403($rows, 'owner-local-user', (int) ($existing['hrms_user_id'] ?? 0) > 0 && (string) ($existing['status'] ?? '') === 'active', 'id=' . (int) ($existing['hrms_user_id'] ?? 0) . ' type=' . (string) ($existing['user_type'] ?? ''));

$again = $model->provisionAuthorizedErpActor($context, 177);
h403($rows, 'owner-provision-idempotent', (int) ($again['hrms_user_id'] ?? 0) === (int) ($existing['hrms_user_id'] ?? 0), 'id=' . (int) ($again['hrms_user_id'] ?? 0));

$otherOwner = $auth->authorizeModule(338, 'BR266D5TVQ77', 'BH26NDX76FG5', 'hrms');
h403($rows, 'second-owner-without-hrms-denied', empty($otherOwner['allowed']), (string) ($otherOwner['reason_code'] ?? ''));

$db = \Config\Database::connect();
$db->initialize();
$mysqli = $db->connID;
$target = $mysqli->query("SELECT module_access FROM access WHERE user_id = 280 AND brand_id = 'BR26W3Z5V8AD' LIMIT 1")->fetch_assoc();
$before = (string) ($target['module_access'] ?? '');
$mutator = new FactorModuleAccessMutator($auth);
$revoke = $mutator->revokeModule(177, 280, 'BR26W3Z5V8AD', 'hrms', 'BH26NDX76FG5');
$mid = $auth->authorizeModule(280, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
$grant = $mutator->grantModule(177, 280, 'BR26W3Z5V8AD', 'hrms', 'BH26NDX76FG5');
$restored = $auth->authorizeModule(280, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'hrms');
$after = $mysqli->query("SELECT module_access FROM access WHERE user_id = 280 AND brand_id = 'BR26W3Z5V8AD' LIMIT 1")->fetch_assoc();
if ((string) ($after['module_access'] ?? '') !== $before) {
    $escaped = $mysqli->real_escape_string($before);
    $mysqli->query("UPDATE access SET module_access = '{$escaped}' WHERE user_id = 280 AND brand_id = 'BR26W3Z5V8AD'");
}
$decoded = json_decode((string) ($after['module_access'] ?? '[]'), true);
h403(
    $rows,
    'disable-enable-hrms-only',
    ($mid['reason_code'] ?? '') === 'MODULE_NOT_ASSIGNED'
        && !empty($restored['allowed'])
        && in_array('hrms', (array) $decoded, true),
    'revoke=' . ($revoke['reason_code'] ?? '') . ' mid=' . ($mid['reason_code'] ?? '') . ' grant=' . ($grant['reason_code'] ?? '')
);

$hrms = \Config\HRMS_Database::connect();
$login = $hrms->query("SELECT can_login FROM hrms_users WHERE id = 91")->fetch_assoc();
$hrms->query('UPDATE hrms_users SET can_login = 0 WHERE id = 91');
$disabled = $hrms->query("SELECT can_login FROM hrms_users WHERE id = 91")->fetch_assoc();
$hrms->query('UPDATE hrms_users SET can_login = ' . (int) ($login['can_login'] ?? 0) . ' WHERE id = 91');
$back = $hrms->query("SELECT can_login FROM hrms_users WHERE id = 91")->fetch_assoc();
h403($rows, 'employee-can-login-toggle', (int) ($disabled['can_login'] ?? 1) === 0 && (int) ($back['can_login'] ?? 0) === (int) ($login['can_login'] ?? 0), 'restored=' . (int) ($back['can_login'] ?? -1));

$erpUsers = $mysqli->query("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'erp_db' AND TABLE_NAME IN ('erp_users','erp_user_module_access')")->fetch_assoc();
h403($rows, 'no-erp-identity-tables', (int) ($erpUsers['c'] ?? 1) === 0, 'tables=' . (int) ($erpUsers['c'] ?? -1));

$failed = 0;
foreach ($rows as $row) {
    if ($row['status'] !== 'PASS') {
        $failed++;
    }
}
echo ($failed === 0 ? 'ALL PASS' : ('FAILED ' . $failed)) . PHP_EOL;
exit($failed === 0 ? 0 : 1);
