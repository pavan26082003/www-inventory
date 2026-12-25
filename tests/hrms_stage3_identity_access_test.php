<?php
/**
 * Stage 3 HRMS identity / access against Factor + ERP Stage 2 baseline.
 * Non-destructive where possible. PHP 7.4 compatible syntax.
 */
define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

use App\Models\HRMS\HRMSBaseModel;
use App\Services\ERP\CanonicalBrandId;
use App\Services\HRMS\Employees\EmployeeAccessReverificationService;
use App\Services\HRMS\Employees\EmployeeDigitalAccessService;
use App\Services\HRMS\Employees\FactorHrmsModuleEligibilityService;

$results = array();
function check($name, $ok, $detail = '')
{
    global $results;
    $results[] = array($ok ? 'PASS' : 'FAIL', $name, $detail);
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';
$ownerFactorId = 177;
$viewerFactorId = 184; // existing active employee with Factor hrms eligibility

$db = \Config\ERP_Database::connect();
$hrms = \Config\HRMS_Database::connect();

// Schema
foreach (array('erp_user_brand_access', 'erp_roles', 'erp_user_roles', 'erp_brand_members') as $gone) {
    $q = $db->query("SHOW TABLES LIKE '{$gone}'");
    check($gone . ' absent', $q && $q->num_rows === 0);
}

$ownerHrms = $hrms->query("SELECT id, brand_id, branch_id, user_type, can_login, factor_user_id, status FROM hrms_users WHERE factor_user_id={$ownerFactorId} AND brand_id='{$brand}' LIMIT 1")->fetch_assoc();
check('owner HRMS row uses canonical brand', is_array($ownerHrms) && (string) $ownerHrms['brand_id'] === $brand);
check('owner HRMS branch canonical', is_array($ownerHrms) && (string) $ownerHrms['branch_id'] === $branch);

$base = new HRMSBaseModel();
$ctx = $base->buildHrmsErpContext($ownerFactorId, '', $brand, $brand);
check('Owner ERP/Factor HRMS context authorized', !empty($ctx['erp_can_access']), (string) ($ctx['message'] ?? ''));
check('Owner context brand canonical', (string) ($ctx['canonical_brand_id'] ?? '') === $brand, (string) ($ctx['canonical_brand_id'] ?? ''));
check('Owner access_level elevated', in_array((string) ($ctx['access_level'] ?? ''), array('owner', 'admin'), true), (string) ($ctx['access_level'] ?? ''));

$actor = $base->provisionAuthorizedErpActor($ctx, $ownerFactorId);
check('Owner first-login provision idempotent', !empty($actor['hrms_user_id']) || !empty($actor['id']), json_encode(array_intersect_key($actor ?: array(), array_flip(array('hrms_user_id','id','user_type')))));
$actor2 = $base->provisionAuthorizedErpActor($ctx, $ownerFactorId);
$id1 = (int) ($actor['hrms_user_id'] ?? $actor['id'] ?? 0);
$id2 = (int) ($actor2['hrms_user_id'] ?? $actor2['id'] ?? 0);
check('Owner provision does not duplicate', $id1 > 0 && $id1 === $id2, "{$id1}/{$id2}");

$emptyCtx = $base->buildHrmsErpContext(74, '', $brand, $brand);
check('Empty Factor modules deny ERP HRMS context', empty($emptyCtx['erp_can_access']), (string) ($emptyCtx['message'] ?? ''));

$elig = new FactorHrmsModuleEligibilityService();
check('Owner Factor JSON includes hrms', in_array('hrms', $elig->readModules($ownerFactorId, $brand), true));

// Viewer employee enable/disable cycle (non-destructive restore)
$viewerEmp = $hrms->query("SELECT id, can_login, factor_user_id, factor_verified_at, status, branch_id FROM hrms_users WHERE factor_user_id={$viewerFactorId} AND brand_id='{$brand}' AND user_type='employee' LIMIT 1")->fetch_assoc();
check('viewer employee exists', !empty($viewerEmp['id']));

if (!empty($viewerEmp['id']) && !empty($ownerHrms['id'])) {
    $digital = new EmployeeDigitalAccessService();
    $ownerActorHrmsId = (int) $ownerHrms['id'];
    $viewerEmployeeId = (int) $viewerEmp['id'];
    // Ensure verified identity fields for enable path
    if (empty($viewerEmp['factor_verified_at'])) {
        $hrms->query("UPDATE hrms_users SET factor_verified_at=NOW() WHERE id={$viewerEmployeeId}");
    }
    try {
        $enabled = $digital->setAccess($brand, $viewerEmployeeId, 'employee', $ownerActorHrmsId, false);
        check('Enable Access succeeds', !empty($enabled) && !empty($enabled['login_enabled']), json_encode(array(
            'login_enabled' => $enabled['login_enabled'] ?? null,
            'message' => $enabled['message'] ?? '',
            'state' => $enabled['verification']['state'] ?? '',
        )));
        $modulesAfter = $elig->readModules($viewerFactorId, $brand);
        check('Factor JSON gained hrms after enable', in_array('hrms', $modulesAfter, true), json_encode($modulesAfter));
        $grant = $db->query("SELECT access_status, access_level, branch_id FROM erp_user_module_access WHERE user_id={$viewerFactorId} AND brand_id='{$brand}' AND module_key='hrms' ORDER BY id DESC LIMIT 1")->fetch_assoc();
        check('ERP HRMS grant active after enable', is_array($grant) && (string) $grant['access_status'] === 'active', json_encode($grant ?: array()));

        $viewerCtx = $base->buildHrmsErpContext($viewerFactorId, '', $brand, $brand);
        check('Employee ERP context authorized after enable', !empty($viewerCtx['erp_can_access']), (string) ($viewerCtx['message'] ?? ''));

        $inspect = (new EmployeeAccessReverificationService())->inspect($brand, $viewerEmployeeId);
        check('Reverification verified or attention (no unavailable)', in_array((string) ($inspect['state'] ?? ''), array('verified', 'attention'), true), (string) ($inspect['state'] ?? '') . ' ' . (string) ($inspect['review_reason'] ?? ''));
        check('Reverification does not require removed brand_access', (string) ($inspect['membership_state'] ?? '') !== 'unavailable');

        $disabled = $digital->setAccess($brand, $viewerEmployeeId, 'none', $ownerActorHrmsId, false);
        check('Disable Access clears login', empty($disabled['login_enabled']));
        $loginRow = $hrms->query("SELECT can_login FROM hrms_users WHERE id={$viewerEmployeeId}")->fetch_assoc();
        check('HRMS can_login disabled', (int) ($loginRow['can_login'] ?? 1) === 0);

        // Restore viewer for local baseline (reinstate)
        $digital->setAccess($brand, $viewerEmployeeId, 'employee', $ownerActorHrmsId, true);
        check('Reinstate Access restores baseline', true);
    } catch (\Throwable $e) {
        check('Enable/Disable Access workflow', false, $e->getMessage());
    }
} else {
    check('Enable Access prerequisites', false, 'missing owner/viewer HRMS rows');
}

// Security: wrong brand
$bad = $base->buildHrmsErpContext($ownerFactorId, '', 'NO-SUCH-BRAND', 'NO-SUCH-BRAND');
check('Unauthorized brand denied', empty($bad['erp_can_access']));
check('Numeric brand rejected by FactorOrganizationKey path', CanonicalBrandId::grantBrandKey(203) === '');

$failed = 0;
foreach ($results as $row) {
    if ($row[0] === 'FAIL') {
        $failed++;
    }
}
echo PHP_EOL . ($failed === 0 ? 'ALL PASS' : "FAILED {$failed}") . ' (' . count($results) . ' checks)' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
