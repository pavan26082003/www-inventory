<?php
/**
 * Stage 2 ERP Core authorization against Factor + simplified erp_db baseline.
 * PHP 7.4 compatible. Does not modify Control Center or other module DBs.
 */
define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

use App\Models\ERP\ERPBaseModel;
use App\Services\ERP\CanonicalBrandId;
use App\Services\ERP\ErpFactorUserProvisionService;
use App\Services\ERP\ErpOrganizationService;
use App\Services\Erp\ModuleEntitlementService;

$results = array();
function check($name, $ok, $detail = '')
{
    global $results;
    $results[] = array($ok ? 'PASS' : 'FAIL', $name, $detail);
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

$db = \Config\ERP_Database::connect();

// Schema gates
foreach (array('erp_user_brand_access', 'erp_roles', 'erp_user_roles', 'erp_role_permissions', 'erp_company_module_subscriptions', 'erp_modules', 'erp_brands') as $gone) {
    $q = $db->query("SHOW TABLES LIKE '" . $db->real_escape_string($gone) . "'");
    check($gone . ' absent', $q && $q->num_rows === 0);
}
$kept = $db->query("SHOW TABLES LIKE 'erp_user_module_access'");
check('erp_user_module_access present', $kept && $kept->num_rows === 1);
$perms = $db->query("SHOW TABLES LIKE 'erp_permissions'");
check('erp_permissions present', $perms && $perms->num_rows === 1);

$brand = 'BR26W3Z5V8AD';
$branch = 'BH26NDX76FG5';
$ownerId = 177;
$viewerId = 173;
$emptyModulesUser = 74;

check('canonical brand maps', CanonicalBrandId::grantBrandKey($brand) === $brand);
check('legacy numeric 203 does not invent a code', CanonicalBrandId::grantBrandKey(203) === '', CanonicalBrandId::grantBrandKey(203));
check('surrogate 224 maps to Artic Fox code', CanonicalBrandId::grantBrandKey(224) === $brand);

$org = new ErpOrganizationService();
$companies = $org->listCompanies($ownerId);
$ids = array();
if (!empty($companies['ok'])) {
    foreach ($companies['data'] as $c) {
        $ids[] = (string) ($c['canonical_brand_id'] ?? $c['company_id'] ?? '');
    }
}
check('owner lists Factor company', !empty($companies['ok']) && in_array($brand, $ids, true), implode(',', $ids));

$model = new ERPBaseModel();
$access = $model->getUserBrandAccess($ownerId);
$matchedBranch = false;
foreach ($access as $row) {
    if ((string) ($row['brand_id'] ?? '') === $brand && (string) ($row['branch_id'] ?? '') === $branch) {
        $matchedBranch = true;
    }
}
check('getUserBrandAccess uses Factor branches', $matchedBranch, 'rows=' . count($access));

$availOwner = $model->factorModuleAvailability($ownerId, $brand);
check('owner Factor JSON includes inventory', !empty($availOwner['membership']) && in_array('inventory', $availOwner['modules'], true), json_encode($availOwner['modules']));
$availEmpty = $model->factorModuleAvailability($emptyModulesUser, $brand);
check('empty Factor JSON has membership but no modules', !empty($availEmpty['membership']) && empty($availEmpty['modules']));

$moduleOk = $model->getModuleAccess($ownerId, $brand, $branch, 'inventory');
check('owner inventory ERP grant resolves', !empty($moduleOk) && (string) ($moduleOk['access_level'] ?? '') === 'owner');
$moduleDeniedEmpty = $model->getModuleAccess($emptyModulesUser, $brand, $branch, 'inventory');
check('empty Factor JSON blocks ERP module even if grant existed', empty($moduleDeniedEmpty));
$moduleBadBranch = $model->getModuleAccess($ownerId, $brand, 'not-a-branch', 'inventory');
check('invalid branch denied', empty($moduleBadBranch));
$moduleSuspendedPath = $model->getModuleAccess(6, $brand, $branch, 'hrms');
check('suspended ERP grant denied', empty($moduleSuspendedPath));

$roles = $model->getUserRoles($ownerId, $brand, $branch, 'inventory');
check('soft roles from access_level (no erp_roles)', !empty($roles) && (string) ($roles[0]['access_level'] ?? '') === 'owner');
$permissions = $model->getUserPermissions($ownerId, $brand, $branch, 'inventory');
check('owner gets inventory.access', in_array('inventory.access', $permissions, true), 'count=' . count($permissions));
check('owner may manage inventory settings', in_array('inventory.settings.manage', $permissions, true));

$viewerPerms = $model->getUserPermissions($viewerId, $brand, $branch, 'hrms');
check('viewer gets hrms.access', in_array('hrms.access', $viewerPerms, true), 'count=' . count($viewerPerms));
check('viewer does not get roles.manage', !in_array('hrms.roles.manage', $viewerPerms, true) && !in_array('hrms.roles_permissions.roles.create', $viewerPerms, true));

$ctx = $model->buildInventoryContext($ownerId, '', 0, $branch);
check('inventory context authorized for owner', !empty($ctx['can_access']) && (string) ($ctx['canonical_brand_id'] ?? '') === $brand, json_encode(array(
    'can_access' => $ctx['can_access'] ?? false,
    'canonical' => $ctx['canonical_brand_id'] ?? '',
    'branch' => $ctx['branch_id'] ?? '',
)));
$ctxDenied = $model->buildInventoryContext($emptyModulesUser, '', 0, $branch);
check('inventory context denied for empty Factor modules', empty($ctxDenied['can_access']));

$ent = new ModuleEntitlementService();
check('Factor subscription enables hrms', $ent->isModuleEnabled($brand, 'HRMS') === true);
check('Factor subscription enables inventory', $ent->isModuleEnabled($brand, 'inventory') === true);
$dmsDetails = $ent->subscriptionDetails($brand, 'DMS');
check('entitlement source is Factor', (string) ($dmsDetails['source'] ?? '') === 'factor_db2.subscriptions+software_modules', (string) ($dmsDetails['source'] ?? ''));
check('unknown brand fails closed', $ent->isModuleEnabled('NO-SUCH-BRAND', 'HRMS') === false);
check('legacy 203 fails closed (no invented map)', $ent->isModuleEnabled(203, 'HRMS') === false);

$provisioner = new ErpFactorUserProvisionService();
$refused = $provisioner->syncFactorUser($brand, array('id' => $emptyModulesUser), array(
    'branch_id' => $branch,
    'modules' => array('inventory'),
    'access_level' => 'viewer',
));
check('provision refuses module absent from Factor JSON', empty($refused['success']), (string) ($refused['message'] ?? ''));

$ownerSync = $provisioner->syncFactorUser($brand, array(
    'id' => $ownerId,
    'email' => 'prafulsshah@yahoo.com',
    'first_name' => 'Praful',
    'last_name' => 'Shah',
), array(
    'branch_id' => $branch,
    'modules' => array('inventory'),
    'access_level' => 'owner',
    'owner_verified' => true,
));
check('owner provision succeeds when Factor JSON allows inventory', !empty($ownerSync['success']), (string) ($ownerSync['message'] ?? ''));

$suspend = $provisioner->suspendModuleGrants($brand, $viewerId, array('hrms'), $ownerId);
check('suspendModuleGrants API works', !empty($suspend['success']), (string) ($suspend['message'] ?? ''));
// restore viewer grant for local baseline if we suspended it
if (!empty($suspend['success']) && (int) ($suspend['updated'] ?? 0) > 0) {
    $db->query("UPDATE erp_user_module_access SET access_status='active' WHERE user_id={$viewerId} AND brand_id='{$brand}' AND module_key='hrms' AND access_level='viewer'");
}

$failed = 0;
foreach ($results as $row) {
    if ($row[0] === 'FAIL') {
        $failed++;
    }
}
echo PHP_EOL . ($failed === 0 ? 'ALL PASS' : "FAILED {$failed}") . ' (' . count($results) . ' checks)' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
