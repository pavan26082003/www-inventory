<?php
/**
 * Factor-only authorization acceptance (HRMS first + shared getModuleAccess).
 * PHP 7.4.33 compatible.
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
use App\Models\ERP\ERPBaseModel;
use App\Services\Factor\FactorAuthorizationService;
use App\Services\Factor\FactorModuleAccessMutator;

function fot(&$rows, $id, $status, $detail)
{
    $rows[] = compact('id', 'status', 'detail');
    echo str_pad($status, 8) . ' | ' . $id . ' | ' . $detail . PHP_EOL;
}

$mysqli = static function ($schema) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = new mysqli('127.0.0.1', 'root', 'mysql', $schema, 3306);
    if ($db->connect_errno) {
        throw new RuntimeException($db->connect_error);
    }
    $db->set_charset('utf8mb4');
    return $db;
};

$factor = $mysqli('factor_db2');
$erp = $mysqli('erp_db');
$base = new HRMSBaseModel();
$erpModel = new ERPBaseModel();
$auth = new FactorAuthorizationService();
$mutator = new FactorModuleAccessMutator($auth);
$rows = array();

$ownerId = 177;
$brand = 'BR26W3Z5V8AD';
$ho = 'BH26NDX76FG5';

$snap = $factor->query("SELECT module_access FROM access WHERE user_id={$ownerId} AND brand_id='{$brand}' LIMIT 1")->fetch_assoc();
$ownerModulesJson = (string) ($snap['module_access'] ?? '[]');

// Prefer proving Factor-only with ERP identity tables absent.
$erpHasGrants = $erp->query("SHOW TABLES LIKE 'erp_user_module_access'");
$erpGrantsExist = $erpHasGrants && $erpHasGrants->num_rows > 0;
if ($erpGrantsExist) {
    $erp->query("CREATE TEMPORARY TABLE _erp_grants_snap AS SELECT * FROM erp_user_module_access WHERE user_id={$ownerId}");
    $erp->query("DELETE FROM erp_user_module_access WHERE user_id={$ownerId}");
}

try {
    $ctx = $base->buildHrmsErpContext($ownerId, '', $brand, $brand);
    fot($rows, 'owner_without_erp_user_grant', !empty($ctx['erp_can_access']) ? 'PASS' : 'FAIL',
        'can=' . (int) !empty($ctx['erp_can_access']) . ' level=' . ($ctx['access_level'] ?? '') . ' msg=' . ($ctx['message'] ?? ''));

    $grant = $erpModel->getModuleAccess($ownerId, $brand, $ho, 'hrms');
    fot($rows, 'getModuleAccess_factor_only_hrms', !empty($grant) ? 'PASS' : 'FAIL',
        'level=' . ($grant['access_level'] ?? '') . ' source=' . ($grant['source'] ?? ''));

    $inv = $erpModel->getModuleAccess($ownerId, $brand, $ho, 'inventory');
    fot($rows, 'inventory_factor_only', !empty($inv) ? 'PASS' : 'FAIL', 'level=' . ($inv['access_level'] ?? ''));

    $decision = $auth->authorizeModule($ownerId, $brand, $ho, 'hrms');
    fot($rows, 'authorize_api_shape', (!empty($decision['allowed']) && ($decision['reason_code'] ?? '') === 'ACCESS_GRANTED') ? 'PASS' : 'FAIL',
        json_encode(array(
            'allowed' => !empty($decision['allowed']),
            'factor_user_id' => (int) ($decision['factor_user_id'] ?? 0),
            'brand_id' => (string) ($decision['brand_id'] ?? ''),
            'branch_id' => (string) ($decision['branch_id'] ?? ''),
            'module_key' => (string) ($decision['module_key'] ?? ''),
            'reason_code' => (string) ($decision['reason_code'] ?? ''),
        )));

    // User 6: suspended overlay / removed hrms from JSON after reconcile
    $d6 = $auth->authorizeModule(6, $brand, $ho, 'hrms');
    fot($rows, 'user6_hrms_denied', empty($d6['allowed']) ? 'PASS' : 'FAIL',
        'reason=' . ($d6['reason_code'] ?? ''));

    // Wrong brand
    $ctxBad = $base->buildHrmsErpContext($ownerId, '', 'BR26DOESNOTEXIST', 'BR26DOESNOTEXIST');
    fot($rows, 'wrong_brand_denied', empty($ctxBad['erp_can_access']) ? 'PASS' : 'FAIL',
        'msg=' . ($ctxBad['message'] ?? ''));

    // Revoke then restore hrms via mutator (idempotent)
    $rev = $mutator->revokeModule($ownerId, $ownerId, $brand, 'hrms', $ho, array('delegated_module' => 'hrms'));
    $ctxRev = $base->buildHrmsErpContext($ownerId, '', $brand, $brand);
    fot($rows, 'revoke_hrms_denies_entry', (empty($ctxRev['erp_can_access']) && !empty($rev['ok'])) ? 'PASS' : 'FAIL',
        'rev_ok=' . (int) !empty($rev['ok']) . ' can=' . (int) !empty($ctxRev['erp_can_access']));

    // Ensure finance still present after hrms revoke
    $listed = $auth->listAssignedModules($ownerId, $brand);
    $hasFinance = in_array('finance', $listed['modules'] ?? array(), true);
    $hasHrms = in_array('hrms', $listed['modules'] ?? array(), true);
    fot($rows, 'revoke_preserves_other_modules', ($hasFinance && !$hasHrms) ? 'PASS' : 'FAIL',
        'finance=' . (int) $hasFinance . ' hrms=' . (int) $hasHrms);

    $gr = $mutator->grantModule($ownerId, $ownerId, $brand, 'hrms', $ho, array('delegated_module' => 'hrms'));
    $ctxBack = $base->buildHrmsErpContext($ownerId, '', $brand, $brand);
    fot($rows, 'grant_hrms_restores_entry', (!empty($gr['ok']) && !empty($ctxBack['erp_can_access'])) ? 'PASS' : 'FAIL',
        'grant_ok=' . (int) !empty($gr['ok']) . ' can=' . (int) !empty($ctxBack['erp_can_access']) . ' msg=' . ($ctxBack['message'] ?? ''));

    // Concurrent-safe noop grant
    $gr2 = $mutator->grantModule($ownerId, $ownerId, $brand, 'hrms', $ho, array('delegated_module' => 'hrms'));
    fot($rows, 'grant_idempotent', (!empty($gr2['ok']) && empty($gr2['changed'])) ? 'PASS' : 'FAIL',
        'changed=' . (int) !empty($gr2['changed']) . ' code=' . ($gr2['reason_code'] ?? ''));

    // Fail closed on missing branch
    $noBranch = $auth->authorizeModule($ownerId, $brand, '', 'hrms');
    fot($rows, 'empty_branch_denied', empty($noBranch['allowed']) ? 'PASS' : 'FAIL',
        'reason=' . ($noBranch['reason_code'] ?? ''));

    // Owner may manage HRMS
    fot($rows, 'owner_may_manage_hrms', $auth->actorMayManageHrmsAccess($ownerId, $brand, $ho) ? 'PASS' : 'FAIL', 'owner');

} catch (Throwable $e) {
    fot($rows, 'exception', 'FAIL', $e->getMessage());
}

// Restore Factor modules; ERP grant restore only if table still exists.
$esc = $factor->real_escape_string($ownerModulesJson);
$factor->query("UPDATE access SET module_access='{$esc}' WHERE user_id={$ownerId} AND brand_id='{$brand}'");
if ($erpGrantsExist) {
    $still = $erp->query("SHOW TABLES LIKE 'erp_user_module_access'");
    if ($still && $still->num_rows > 0) {
        $erp->query("DELETE FROM erp_user_module_access WHERE user_id={$ownerId}");
        $erp->query("INSERT INTO erp_user_module_access SELECT * FROM _erp_grants_snap");
    }
}

$fail = 0;
foreach ($rows as $r) {
    if ($r['status'] !== 'PASS') {
        $fail++;
    }
}
echo PHP_EOL . 'SUMMARY fail=' . $fail . PHP_EOL;
exit($fail > 0 ? 1 : 0);
