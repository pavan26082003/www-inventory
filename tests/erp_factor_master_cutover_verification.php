<?php

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

use App\Models\ERP\ERPBaseModel;
use App\Services\ERP\ErpFactorUserProvisionService;
use App\Services\ERP\ErpOrganizationService;

$results = array();

function check($name, $ok, $detail = '')
{
    global $results;
    $results[] = array($ok ? 'PASS' : 'FAIL', $name, $detail);
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

$erp = \Config\ERP_Database::connect();
$brands = $erp->query("SHOW TABLES LIKE 'erp_brands'");
$branches = $erp->query("SHOW TABLES LIKE 'erp_branches'");
check('erp_brands absent', $brands && $brands->num_rows === 0);
check('erp_branches absent', $branches && $branches->num_rows === 0);
$users = $erp->query('SELECT COUNT(*) AS c FROM erp_users')->fetch_assoc();
$roles = $erp->query('SELECT COUNT(*) AS c FROM erp_roles')->fetch_assoc();
check('erp users kept', (int) ($users['c'] ?? 0) === 40, (string) ($users['c'] ?? ''));
check('erp roles kept', (int) ($roles['c'] ?? 0) === 33, (string) ($roles['c'] ?? ''));
$nullGrants = $erp->query("SELECT
    (SELECT COUNT(*) FROM erp_user_brand_access WHERE branch_id IS NULL OR branch_id = '')
    + (SELECT COUNT(*) FROM erp_user_module_access WHERE branch_id IS NULL OR branch_id = '')
    + (SELECT COUNT(*) FROM erp_user_roles WHERE branch_id IS NULL OR branch_id = '')
    + (SELECT COUNT(*) FROM erp_user_permission_overrides WHERE branch_id IS NULL OR branch_id = '') AS c")->fetch_assoc();
check('no empty branch grant', (int) ($nullGrants['c'] ?? -1) === 0, (string) ($nullGrants['c'] ?? ''));

$org = new ErpOrganizationService();
$companies = $org->listCompanies(74);
$companyIds = array();
if (!empty($companies['ok'])) {
    foreach ($companies['data'] as $company) {
        $companyIds[] = (string) ($company['company_id'] ?? '');
    }
}
check('user 74 can read Factor companies', !empty($companies['ok']) && in_array('Artic-Fox-Code', $companyIds, true), implode(',', $companyIds));
$branch = $org->getBranch(74, 'BH26NDX76FG5');
check('user 74 can read Factor branch', !empty($branch['ok']) && (string) ($branch['data']['company_id'] ?? '') === 'Artic-Fox-Code');
$wrong = $org->branchBelongsToCompany(74, 203, 'BH26S39BAKRY');
check('other company branch is rejected', empty($wrong['ok']));
$outsider = $org->getBranch(1, 'BH26NDX76FG5');
check('user without membership is rejected', empty($outsider['ok']));
$numeric = $org->getBranch(74, '1');
check('numeric branch id is rejected', empty($numeric['ok']));

$model = new ERPBaseModel();
$access = $model->getUserBrandAccess(74);
$matched = false;
foreach ($access as $row) {
    if ((string) ($row['brand_id'] ?? '') === 'Artic-Fox-Code' && (string) ($row['branch_id'] ?? '') === 'BH26NDX76FG5') {
        $matched = (string) ($row['brand_name'] ?? '') !== '';
    }
}
check('ERP context uses Factor company and branch', $matched, 'rows ' . count($access));
$invalidModule = $model->getModuleAccess(74, 203, '1', 'inventory');
check('invalid branch does not match a module grant', $invalidModule === array());
$missingModule = $model->getModuleAccess(74, 203, '', 'inventory');
check('empty branch does not become company-wide', $missingModule === array());
$validModule = $model->getModuleAccess(74, 203, 'BH26NDX76FG5', 'inventory');
check('authorized branch module grant resolves', !empty($validModule));
$wideRoles = $model->getUserRoles(74, 203, 'not-a-branch', 'inventory');
check('invalid branch returns no roles', $wideRoles === array());
$context = $model->buildInventoryContext(74, '', 203, 'BH26E6Y2K6KY');
check('ungranted branch context is denied', empty($context['can_access']));
$home = $model->buildInventoryContext(74, '', 203, 'BH26NDX76FG5');
check('authorized ERP context is established', !empty($home['can_access']) && (string) ($home['branch_id'] ?? '') === 'BH26NDX76FG5');
check('authorized ERP context publishes the canonical Brand ID', (string) ($home['canonical_brand_id'] ?? '') === 'Artic-Fox-Code' || (string) ($home['brand_code'] ?? '') === 'Artic-Fox-Code', json_encode(array(
    'canonical_brand_id' => $home['canonical_brand_id'] ?? '',
    'brand_code' => $home['brand_code'] ?? '',
    'brand_id' => $home['brand_id'] ?? '',
)));

$stockColumn = $erp->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='inventory_db' AND TABLE_NAME='inventory_stock_balances' AND COLUMN_NAME='brand_id'")->fetch_assoc();
check('inventory stock brand column stays numeric', stripos((string) ($stockColumn['COLUMN_TYPE'] ?? ''), 'bigint') !== false, (string) ($stockColumn['COLUMN_TYPE'] ?? ''));

$probe = new class extends \App\Models\Inventory\InventoryBaseModel {
    public function probe($userId, $companyId, $branchId)
    {
        return $this->assertFactorBranch($userId, $companyId, $branchId);
    }
};
$warehouse = '';
$warehouseError = '';
try {
    $warehouse = $probe->probe(74, 'Artic-Fox-Code', 'BH2694RPE5FP');
} catch (Throwable $e) {
    $warehouseError = $e->getMessage();
}
check('inventory warehouse access accepts the canonical Brand ID', $warehouse === 'BH2694RPE5FP', $warehouseError);
$foreign = false;
try {
    $probe->probe(74, 'Artic-Fox-Code', 'BH26S39BAKRY');
} catch (Throwable $e) {
    $foreign = true;
}
check('inventory rejects a branch from another company', $foreign);
$metronixDenied = false;
try {
    $probe->probe(74, 'Artic-Fox-Code', 'BH26P69MFU8F');
} catch (Throwable $e) {
    $metronixDenied = true;
}
$metronixParent = $erp->query("SELECT brand_id FROM factor_db2.branches WHERE id='BH26P69MFU8F'")->fetch_assoc();
check('Metronix branch stays owned by METRONIX and is closed to Artic Fox', $metronixDenied && (string) ($metronixParent['brand_id'] ?? '') === 'METRONIX', (string) ($metronixParent['brand_id'] ?? ''));

$service = new ErpFactorUserProvisionService();
$refused = $service->syncFactorUser(203, array('id' => 74), array('branch_id' => '1', 'modules' => array('inventory')));
check('numeric branch grant is refused', empty($refused['success']));
$after = $erp->query("SELECT COUNT(*) AS c FROM erp_user_module_access WHERE user_id=74 AND (branch_id IS NULL OR branch_id = '' OR branch_id = '1')")->fetch_assoc();
check('refused grant did not widen access', (int) ($after['c'] ?? -1) === 0);

$hrms = new \App\Models\HRMS\HRMSBaseModel();
$hrmsContext = $hrms->buildHrmsErpContext(177, '', 203, 203);
check('HRMS context keeps tenant 203 and publishes Artic-Fox-Code', (int) ($hrmsContext['brand_id'] ?? 0) === 203 && (string) ($hrmsContext['canonical_brand_id'] ?? '') === 'Artic-Fox-Code', json_encode(array(
    'brand_id' => $hrmsContext['brand_id'] ?? '',
    'canonical_brand_id' => $hrmsContext['canonical_brand_id'] ?? '',
    'branch_id' => $hrmsContext['branch_id'] ?? '',
    'can_access' => $hrmsContext['can_access'] ?? '',
    'message' => $hrmsContext['message'] ?? '',
)));
$hrmsForeign = $hrms->buildHrmsErpContext(177, '', 205, 205);
check('Artic Fox HRMS user is denied the Metronix tenant', empty($hrmsForeign['can_access']), (string) ($hrmsForeign['message'] ?? ''));

$failed = 0;
foreach ($results as $row) {
    if ($row[0] === 'FAIL') {
        $failed++;
    }
}
echo 'FAILED ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
