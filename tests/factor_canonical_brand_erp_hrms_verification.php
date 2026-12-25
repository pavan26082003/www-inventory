<?php

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

use App\Models\ERP\ERPBaseModel;
use App\Models\HRMS\HRMSBaseModel;
use App\Services\ERP\CanonicalBrandId;
use App\Services\ERP\ErpOrganizationService;
use App\Services\ERP\ModuleEntitlementService;

$results = array();
function record($status, $name, $detail = '')
{
    global $results;
    $results[] = array($status, $name, $detail);
    echo $status . ' ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

$erp = new ERPBaseModel();
$hrms = new HRMSBaseModel();
$db = $hrms->getMysqli();

function scalar($db, $sql)
{
    $result = $db->query($sql);
    if (!$result) {
        return '';
    }
    $row = $result->fetch_row();
    return $row ? (string) $row[0] : '';
}

$brandAccess = scalar($db, "SELECT COUNT(*) FROM erp_db.erp_user_brand_access WHERE brand_id='BR26W3Z5V8AD'");
$moduleAccess = scalar($db, "SELECT COUNT(*) FROM erp_db.erp_user_module_access WHERE brand_id='BR26W3Z5V8AD'");
$roles = scalar($db, "SELECT COUNT(*) FROM erp_db.erp_user_roles WHERE brand_id='BR26W3Z5V8AD'");
$subscriptions = scalar($db, "SELECT COUNT(*) FROM erp_db.erp_company_module_subscriptions WHERE brand_id='BR26W3Z5V8AD'");
$oldLeft = (int) scalar($db, "SELECT COUNT(*) FROM erp_db.erp_user_brand_access WHERE brand_id IN ('Artic-Fox-Code','METRONIX','SW-DEMO')")
    + (int) scalar($db, "SELECT COUNT(*) FROM erp_db.erp_user_module_access WHERE brand_id IN ('Artic-Fox-Code','METRONIX','SW-DEMO')")
    + (int) scalar($db, "SELECT COUNT(*) FROM erp_db.erp_user_roles WHERE brand_id IN ('Artic-Fox-Code','METRONIX','SW-DEMO')")
    + (int) scalar($db, "SELECT COUNT(*) FROM erp_db.erp_company_module_subscriptions WHERE brand_id IN ('Artic-Fox-Code','METRONIX','SW-DEMO')");

record($brandAccess === '17' && $moduleAccess === '31' && $roles === '30' && $subscriptions === '5' && $oldLeft === 0 ? 'PASS' : 'FAIL', 'ERP Brand ID is BR26W3Z5V8AD and demo grants are gone', "access {$brandAccess}, modules {$moduleAccess}, roles {$roles}, subscriptions {$subscriptions}, stale {$oldLeft}");

$beforePath = FCPATH . 'writable/factor_canonical_brand_before.tsv';
$scopeOk = false;
$scopeDetail = 'before snapshot missing';
if (is_file($beforePath)) {
    $expected = array();
    $lines = file($beforePath, FILE_IGNORE_NEW_LINES);
    foreach ($lines as $line) {
        if ($line === '' || strpos($line, 'user_id') === 0) {
            continue;
        }
        $expected[] = $line;
    }
    sort($expected);
    $after = array();
    $result = $db->query("SELECT user_id, module_key, branch_id, access_level, access_status FROM erp_db.erp_user_module_access WHERE brand_id='BR26W3Z5V8AD' ORDER BY user_id, module_key, branch_id");
    while ($row = $result->fetch_row()) {
        $after[] = implode("\t", $row);
    }
    sort($after);
    $scopeOk = $after === $expected;
    $scopeDetail = count($after) . ' rows';
}
record($scopeOk ? 'PASS' : 'FAIL', 'Existing ERP permissions retain their scope', $scopeDetail);

$employees = scalar($db, "SELECT COUNT(*) FROM hrms_db.hrms_users WHERE brand_id=203 AND user_type='employee'");
$attendance = scalar($db, "SELECT COUNT(*) FROM hrms_db.hrms_daily_attendance WHERE brand_id=203");
$payroll = scalar($db, "SELECT COUNT(*) FROM hrms_db.hrms_payroll_runs WHERE brand_id=203");
$canonical = scalar($db, "SELECT canonical_brand_id FROM hrms_db.hrms_erp_brand_links WHERE hrms_brand_id=203 AND status='active'");
record($employees === '54' && $attendance === '2181' && $payroll === '1' && $canonical === 'BR26W3Z5V8AD' ? 'PASS' : 'FAIL', 'HRMS employees, attendance, and payroll stay on internal tenant 203', "employees {$employees}, attendance {$attendance}, payroll {$payroll}, canonical {$canonical}");

$tenant = $hrms->hrmsTenantForCanonical('BR26W3Z5V8AD');
$missingTenant = $hrms->hrmsTenantForCanonical('METRONIX');
record($tenant === 203 && $missingTenant === 0 ? 'PASS' : 'FAIL', 'Canonical Brand ID maps to the historical tenant and a missing brand does not', "tenant {$tenant}, metronix {$missingTenant}");

record(CanonicalBrandId::code(203) === '' && CanonicalBrandId::code('BR26W3Z5V8AD') === 'BR26W3Z5V8AD' ? 'PASS' : 'FAIL', 'Factor brands.id 203 is not treated as Artic Fox', 'code(203)=' . CanonicalBrandId::code(203));

$organization = new ErpOrganizationService();
$company = $organization->getCompany(74, 'BR26W3Z5V8AD');
record(!empty($company['ok']) && (string) ($company['data']['company_id'] ?? '') === 'BR26W3Z5V8AD' ? 'PASS' : 'FAIL', 'User 74 company lookup uses BR26W3Z5V8AD', (string) ($company['data']['company_id'] ?? ($company['error']['code'] ?? '')));

$missing = $organization->getCompany(74, 'METRONIX');
$oldCode = $organization->getCompany(74, 'Artic-Fox-Code');
$numeric = $organization->getCompany(74, 203);
record(empty($missing['ok']) && empty($oldCode['ok']) && empty($numeric['ok']) ? 'PASS' : 'FAIL', 'Missing organizations are denied', (string) ($missing['error']['code'] ?? '') . '/' . (string) ($oldCode['error']['code'] ?? '') . '/' . (string) ($numeric['error']['code'] ?? ''));

$cross = $organization->getCompany(74, 'BR26LVSJJ52K');
record(empty($cross['ok']) ? 'PASS' : 'FAIL', 'Cross-company access is denied', (string) ($cross['error']['code'] ?? 'allowed'));

$availability = $erp->factorModuleAvailability(74, 'BR26W3Z5V8AD');
$erpGrant = $erp->getModuleAccess(74, 'BR26W3Z5V8AD', 'BH26NDX76FG5', 'inventory');
record(!empty($availability['membership']) && $availability['modules'] === array() && !empty($erpGrant) && (string) ($erpGrant['access_level'] ?? '') === 'viewer' ? 'PASS' : 'FAIL', 'Factor module availability stays separate from the ERP inventory grant', 'modules ' . json_encode($availability['modules']) . ', level ' . (string) ($erpGrant['access_level'] ?? ''));

$entitlement = new ModuleEntitlementService();
record($entitlement->isModuleEnabled(203, 'FINANCE') && !$entitlement->isModuleEnabled('METRONIX', 'FINANCE') && !$entitlement->isModuleEnabled('SW-DEMO', 'INVENTORY') ? 'PASS' : 'FAIL', 'ERP subscriptions follow the canonical brand and demo companies fail closed');

$branch = $organization->branchBelongsToCompany(74, 'BR26W3Z5V8AD', 'BH26NDX76FG5');
record(empty($branch['ok']) ? 'PASS' : 'FAIL', 'Branch authorization does not bypass the unmatched Factor parent', (string) ($branch['error']['code'] ?? 'allowed'));
record('BLOCKED', 'Branch-scoped authorization for BH26NDX76FG5', 'factor_db2.branches.brand_id is still Artic-Fox-Code');

$context = $hrms->buildHrmsErpContext(177, '', 0, 203);
record(empty($context['erp_can_access']) && strpos((string) ($context['message'] ?? ''), 'Branch authorization was not bypassed') !== false ? 'PASS' : 'FAIL', 'Authenticated HRMS context fails closed on the branch parent', (string) ($context['message'] ?? ''));
record('BLOCKED', 'Employee Directory, employee editing, ESS, and signed-in HRMS permissions', 'company context cannot be authorized until Factor branch parents match BR26W3Z5V8AD');
record('BLOCKED', 'Daily and monthly attendance screens and payroll screens', 'existing rows were preserved; signed-in screens need the blocked branch relationship');

$brandsLeft = scalar($db, "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='hrms_db' AND table_name='hrms_brands'");
$locations = scalar($db, "SELECT COUNT(*) FROM hrms_db.hrms_branches WHERE brand_id=203");
record($brandsLeft === '1' && $locations === '4' ? 'PASS' : 'FAIL', 'hrms_brands and Artic Fox work locations are retained', "brands table {$brandsLeft}, locations {$locations}");

$metronixEmployees = scalar($db, "SELECT COUNT(*) FROM hrms_db.hrms_users WHERE brand_id=205 AND user_type='employee'");
$metronixAttendance = scalar($db, "SELECT COUNT(*) FROM hrms_db.hrms_daily_attendance WHERE brand_id=205");
record($metronixEmployees === '7' && $metronixAttendance === '16' ? 'PASS' : 'FAIL', 'Metronix employees and attendance were not deleted', "employees {$metronixEmployees}, attendance {$metronixAttendance}");

$failed = 0;
foreach ($results as $row) {
    if ($row[0] === 'FAIL') {
        $failed++;
    }
}
echo 'FAILED ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
