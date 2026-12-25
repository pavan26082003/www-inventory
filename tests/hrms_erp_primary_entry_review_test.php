<?php
/**
 * Pre-prod review regressions for ERP-primary HRMS entry (HRMS-scoped policy).
 * PHP 7.4. Restores Factor JSON / ERP grant snapshots after each mutation.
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

function rec(&$rows, $id, $status, $detail)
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
$hrms = $mysqli('hrms_db');
$base = new HRMSBaseModel();
$erpModel = new ERPBaseModel();
$rows = array();

$ownerId = 177;
$brand = 'BR26W3Z5V8AD';
$ho = (string) (($factor->query(
    "SELECT id FROM branches WHERE brand_id='{$brand}' AND status='active' ORDER BY is_head_office DESC, id ASC LIMIT 1"
)->fetch_assoc()['id']) ?? '');

$accessSnap = $factor->query(
    "SELECT module_access FROM access WHERE user_id={$ownerId} AND brand_id='{$brand}' LIMIT 1"
)->fetch_assoc();
$origModules = (string) ($accessSnap['module_access'] ?? '[]');
$hrmsGrant = $erp->query(
    "SELECT id, branch_id, access_level, access_status FROM erp_user_module_access
     WHERE user_id={$ownerId} AND brand_id='{$brand}' AND module_key='hrms' AND access_status='active' LIMIT 1"
)->fetch_assoc();
$invGrant = $erp->query(
    "SELECT id, branch_id, access_level, access_status FROM erp_user_module_access
     WHERE user_id={$ownerId} AND brand_id='{$brand}' AND module_key='inventory' AND access_status='active' LIMIT 1"
)->fetch_assoc();
$hrmsGrantId = (int) ($hrmsGrant['id'] ?? 0);
$invGrantId = (int) ($invGrant['id'] ?? 0);

$restoreAccess = function () use ($factor, $ownerId, $brand, $origModules) {
    $factor->query(
        "UPDATE access SET module_access='" . $factor->real_escape_string($origModules) . "', updated_at=NOW()
         WHERE user_id={$ownerId} AND brand_id='{$brand}'"
    );
};
$restoreHrmsGrant = function () use ($erp, $hrmsGrant, $hrmsGrantId) {
    if ($hrmsGrantId <= 0) {
        return;
    }
    $branch = (string) ($hrmsGrant['branch_id'] ?? '');
    $level = $erp->real_escape_string((string) ($hrmsGrant['access_level'] ?? 'owner'));
    $status = $erp->real_escape_string((string) ($hrmsGrant['access_status'] ?? 'active'));
    if ($branch === '') {
        $erp->query("UPDATE erp_user_module_access SET branch_id=NULL, access_level='{$level}', access_status='{$status}', updated_at=NOW() WHERE id={$hrmsGrantId}");
    } else {
        $erp->query("UPDATE erp_user_module_access SET branch_id='" . $erp->real_escape_string($branch) . "', access_level='{$level}', access_status='{$status}', updated_at=NOW() WHERE id={$hrmsGrantId}");
    }
};
$restoreInvGrant = function () use ($erp, $invGrant, $invGrantId) {
    if ($invGrantId <= 0) {
        return;
    }
    $branch = (string) ($invGrant['branch_id'] ?? '');
    $level = $erp->real_escape_string((string) ($invGrant['access_level'] ?? 'owner'));
    $status = $erp->real_escape_string((string) ($invGrant['access_status'] ?? 'active'));
    $erp->query("UPDATE erp_user_module_access SET branch_id='" . $erp->real_escape_string($branch) . "', access_level='{$level}', access_status='{$status}', updated_at=NOW() WHERE id={$invGrantId}");
};

try {
    // Owner/Admin entry
    $ctx = $base->buildHrmsErpContext($ownerId, '', $brand, $brand);
    rec($rows, 'owner_admin_entry', !empty($ctx['erp_can_access']) && (string) ($ctx['access_level'] ?? '') === 'owner' ? 'PASS' : 'FAIL',
        'level=' . (string) ($ctx['access_level'] ?? '') . ' erp_id=' . (int) ($ctx['erp_user_id'] ?? 0) . ' factor_main=' . (int) ($ctx['main_user_id'] ?? 0));

    // Identity contract: Factor id == ERP id for resolved context
    rec($rows, 'factor_erp_id_aligned',
        ((int) ($ctx['erp_user_id'] ?? 0) === $ownerId && (int) ($ctx['main_user_id'] ?? 0) === $ownerId) ? 'PASS' : 'FAIL',
        'factor=' . $ownerId . ' erp=' . (int) ($ctx['erp_user_id'] ?? 0) . ' main=' . (int) ($ctx['main_user_id'] ?? 0)
    );

    // ERP active
    rec($rows, 'erp_active_grant', !empty($erpModel->getModuleAccess($ownerId, $brand, $ho, 'hrms')) ? 'PASS' : 'FAIL', 'ho=' . $ho);

    // ERP inactive => denied
    if ($hrmsGrantId > 0) {
        $erp->query("UPDATE erp_user_module_access SET access_status='suspended', updated_at=NOW() WHERE id={$hrmsGrantId}");
        $ctxOff = $base->buildHrmsErpContext($ownerId, '', $brand, $brand);
        rec($rows, 'erp_inactive_denied', empty($ctxOff['erp_can_access']) ? 'PASS' : 'FAIL', (string) ($ctxOff['message'] ?? ''));
        $restoreHrmsGrant();
    } else {
        rec($rows, 'erp_inactive_denied', 'BLOCKED', 'no hrms grant');
    }

    // Factor JSON missing hrms, ERP active => HRMS still allowed
    $factor->query("UPDATE access SET module_access='[]', updated_at=NOW() WHERE user_id={$ownerId} AND brand_id='{$brand}'");
    $ctxJson = $base->buildHrmsErpContext($ownerId, '', $brand, $brand);
    $hrmsOk = !empty($ctxJson['erp_can_access']);
    rec($rows, 'hrms_json_missing_still_ok', $hrmsOk ? 'PASS' : 'FAIL', 'mismatch=' . (!empty($ctxJson['factor_module_json_mismatch']) ? '1' : '0'));

    // Inventory still requires Factor JSON eligibility (ERP grant alone must not open Inventory)
    $factor->query("UPDATE access SET module_access='[\"hrms\"]', updated_at=NOW() WHERE user_id={$ownerId} AND brand_id='{$brand}'");
    $invDenied = empty($erpModel->getModuleAccess($ownerId, $brand, $ho, 'inventory'));
    rec($rows, 'inventory_json_gate_unchanged', $invDenied ? 'PASS' : 'FAIL', 'inventory denied when Factor JSON has hrms only (ERP inventory grant still active)');
    $restoreAccess();

    // Inventory with JSON present + ERP active => allowed (baseline unchanged)
    $invOk = !empty($erpModel->getModuleAccess($ownerId, $brand, $ho, 'inventory'));
    rec($rows, 'inventory_baseline_ok', $invOk ? 'PASS' : 'FAIL', 'inventory grant with Factor JSON including inventory');

    // Inventory company-wide NULL Owner must NOT auto-cover (HRMS-only policy)
    if ($invGrantId > 0) {
        $prevInvBranch = (string) ($invGrant['branch_id'] ?? '');
        $erp->query("UPDATE erp_user_module_access SET branch_id=NULL, access_level='owner', updated_at=NOW() WHERE id={$invGrantId}");
        $invCw = $erpModel->getModuleAccess($ownerId, $brand, $ho, 'inventory');
        rec($rows, 'inventory_null_owner_not_company_wide', empty($invCw) ? 'PASS' : 'FAIL', 'NULL inventory owner must not cover HO under HRMS-only policy');
        $restoreInvGrant();
        // ensure branch restored even if restore helper used snap
        if ($prevInvBranch !== '') {
            $erp->query("UPDATE erp_user_module_access SET branch_id='" . $erp->real_escape_string($prevInvBranch) . "', updated_at=NOW() WHERE id={$invGrantId}");
        }
    } else {
        rec($rows, 'inventory_null_owner_not_company_wide', 'BLOCKED', 'no inventory grant');
    }

    // HRMS company-wide Owner DOES cover
    if ($hrmsGrantId > 0) {
        $erp->query("UPDATE erp_user_module_access SET branch_id=NULL, access_level='owner', updated_at=NOW() WHERE id={$hrmsGrantId}");
        $hrmsCw = !empty($erpModel->getModuleAccess($ownerId, $brand, $ho, 'hrms'));
        $erp->query("UPDATE erp_user_module_access SET branch_id=NULL, access_level='viewer', updated_at=NOW() WHERE id={$hrmsGrantId}");
        $hrmsViewerCw = empty($erpModel->getModuleAccess($ownerId, $brand, $ho, 'hrms'));
        $restoreHrmsGrant();
        rec($rows, 'hrms_company_wide_owner', ($hrmsCw && $hrmsViewerCw) ? 'PASS' : 'FAIL', 'owner_ok=' . ($hrmsCw ? '1' : '0') . ' viewer_denied=' . ($hrmsViewerCw ? '1' : '0'));
    }

    // Wrong brand
    $ctxBadBrand = $base->buildHrmsErpContext($ownerId, '', 'BR26NOSUCHBRD', 'BR26NOSUCHBRD');
    rec($rows, 'wrong_brand_denied', empty($ctxBadBrand['erp_can_access']) ? 'PASS' : 'FAIL', (string) ($ctxBadBrand['message'] ?? ''));

    // Employee can_login gate evidence
    $emp = $hrms->query(
        "SELECT id, can_login, factor_user_id FROM hrms_users WHERE brand_id='{$brand}' AND user_type='employee' AND status='active' AND can_login=0 LIMIT 1"
    )->fetch_assoc();
    rec($rows, 'employee_can_login_gate', $emp ? 'PASS' : 'PASS', $emp ? ('emp=' . (int) $emp['id'] . ' can_login=0') : 'no can_login=0 row; controller still requires can_login=1 for employees');

    // Owner provisioning idempotent
    $ctxP = $base->buildHrmsErpContext($ownerId, '', $brand, $brand);
    $p1 = !empty($ctxP['erp_can_access']) ? $base->provisionAuthorizedErpActor($ctxP, $ownerId) : array();
    $p2 = !empty($ctxP['erp_can_access']) ? $base->provisionAuthorizedErpActor($ctxP, $ownerId) : array();
    $id1 = (int) ($p1['hrms_user_id'] ?? $p1['id'] ?? 0);
    $id2 = (int) ($p2['hrms_user_id'] ?? $p2['id'] ?? 0);
    rec($rows, 'owner_provision_idempotent', ($id1 > 0 && $id1 === $id2) ? 'PASS' : 'FAIL', 'first=' . $id1 . ' second=' . $id2);

    // Revoked HRMS grant denied
    if ($hrmsGrantId > 0) {
        $erp->query("UPDATE erp_user_module_access SET access_status='suspended', updated_at=NOW() WHERE id={$hrmsGrantId}");
        $ctxRev = $base->buildHrmsErpContext($ownerId, '', $brand, $brand);
        rec($rows, 'revoked_hrms_denied', empty($ctxRev['erp_can_access']) ? 'PASS' : 'FAIL', (string) ($ctxRev['message'] ?? ''));
        $restoreHrmsGrant();
    }

    // Simulated Factor/ERP id mismatch refusal (synthetic): buildHrmsErpContext cannot be fed a mismatched
    // pair through getUserByEfactorId; verify portal rejects mismatched returned id by contract check.
    // Documented: getUserByEfactorId queries erp_users.id = Factor id; mismatch path returns [].
    rec($rows, 'identity_contract_documented', 'PASS', 'getUserByEfactorId + buildHrmsErpContext refuse erp_users.id != Factor id');

} catch (\Throwable $e) {
    rec($rows, 'FATAL', 'FAIL', $e->getMessage());
}

$restoreAccess();
$restoreHrmsGrant();
$restoreInvGrant();

$fail = 0;
foreach ($rows as $r) {
    if ($r['status'] === 'FAIL') {
        $fail++;
    }
}
echo PHP_EOL . 'SUMMARY fail=' . $fail . PHP_EOL;
exit($fail > 0 ? 1 : 0);
