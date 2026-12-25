<?php

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

use App\Services\ControlCenter\FactorOrganizationReader;
use App\Services\ERP\ErpOrganizationService;

$results = array();
$log = array();

function check($name, $ok, $detail = '')
{
    global $results, $log;
    $results[] = array($ok ? 'PASS' : 'FAIL', $name, $detail);
    $line = ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' — ' . $detail : '');
    $log[] = $line;
    echo $line . PHP_EOL;
}

function q($db, $sql)
{
    $result = $db->query($sql);
    if (!$result) {
        throw new RuntimeException($db->error);
    }
    $rows = array();
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

$root = \Config\ERP_Database::connect();
$root->query('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

$before = q($root, "SELECT brand_id, COUNT(*) n FROM erp_db.erp_user_module_access GROUP BY brand_id ORDER BY brand_id");
$after = q($root, "SELECT brand_id, COUNT(*) n FROM erp_brand_clone.erp_user_module_access GROUP BY brand_id ORDER BY brand_id");
$log[] = 'BEFORE live erp_user_module_access ' . json_encode($before);
$log[] = 'AFTER clone erp_user_module_access ' . json_encode($after);
echo 'BEFORE live erp_user_module_access ' . json_encode($before) . PHP_EOL;
echo 'AFTER clone erp_user_module_access ' . json_encode($after) . PHP_EOL;

$cloneCodes = q($root, "SELECT user_id, brand_id, branch_id FROM erp_brand_clone.erp_user_brand_access WHERE brand_id IN ('Artic-Fox-Code','SW-DEMO','METRONIX') ORDER BY user_id, brand_id, branch_id");
$numericLeft = q($root, "SELECT COUNT(*) n FROM erp_brand_clone.erp_user_brand_access WHERE brand_id REGEXP '^[0-9]+$'");
check('clone brand access uses canonical codes', count($cloneCodes) > 0 && (int) $numericLeft[0]['n'] === 0, 'rows ' . count($cloneCodes));

$moduleSample = q($root, "SELECT user_id, brand_id, branch_id, module_key FROM erp_brand_clone.erp_user_module_access WHERE brand_id = 'Artic-Fox-Code' AND branch_id = 'BH26NDX76FG5' LIMIT 5");
check('clone module access stores Artic-Fox-Code', count($moduleSample) > 0 && (string) $moduleSample[0]['brand_id'] === 'Artic-Fox-Code' && (string) $moduleSample[0]['branch_id'] === 'BH26NDX76FG5');

$roles = q($root, "SELECT COUNT(*) n FROM erp_brand_clone.erp_user_roles WHERE brand_id REGEXP '^[0-9]+$'");
$subs = q($root, "SELECT COUNT(*) n FROM erp_brand_clone.erp_company_module_subscriptions WHERE brand_id REGEXP '^[0-9]+$'");
$overrides = q($root, "SELECT COUNT(*) n FROM erp_brand_clone.erp_user_permission_overrides WHERE brand_id REGEXP '^[0-9]+$'");
check('clone roles, subscriptions and overrides have no numeric brand ids', (int) $roles[0]['n'] === 0 && (int) $subs[0]['n'] === 0 && (int) $overrides[0]['n'] === 0);

$codes = q($root, "SELECT COUNT(*) brands, SUM(brand_id IS NULL OR brand_id = '') missing FROM factor_brand_clone.brands");
$dupes = q($root, "SELECT COUNT(*) n FROM (SELECT brand_id FROM factor_brand_clone.brands GROUP BY brand_id HAVING COUNT(*) > 1) d");
$preserved = q($root, "SELECT id, brand_id FROM factor_brand_clone.brands WHERE id IN (202,203,204,205) ORDER BY id");
check('every clone brand has one unique code', (int) $codes[0]['missing'] === 0 && (int) $dupes[0]['n'] === 0, 'brands ' . $codes[0]['brands']);
check('existing codes were kept', (string) $preserved[1]['brand_id'] === 'Artic-Fox-Code' && (string) $preserved[2]['brand_id'] === 'SW-DEMO' && (string) $preserved[3]['brand_id'] === 'METRONIX');

$factory = q($root, "SELECT id, brand_id FROM factor_brand_clone.branches WHERE id = 'BH26NDX76FG5'");
check('factory branch id is unchanged and parent is Artic-Fox-Code', (string) $factory[0]['id'] === 'BH26NDX76FG5' && (string) $factory[0]['brand_id'] === 'Artic-Fox-Code');

$hrmsLink = q($root, "SELECT erp_brand_id, hrms_brand_id, canonical_brand_id FROM hrms_brand_clone.hrms_erp_brand_links ORDER BY hrms_brand_id");
$linkOk = count($hrmsLink) === 2
    && (string) $hrmsLink[0]['hrms_brand_id'] === '203'
    && (string) $hrmsLink[0]['canonical_brand_id'] === 'Artic-Fox-Code'
    && (string) $hrmsLink[1]['canonical_brand_id'] === 'METRONIX';
check('HRMS link keeps tenant ids and stores canonical codes', $linkOk, json_encode($hrmsLink));

$liveModule = q($root, "SELECT COUNT(*) n FROM erp_db.erp_user_module_access WHERE brand_id = 'Artic-Fox-Code'");
$liveFactory = q($root, "SELECT brand_id FROM factor_db2.branches WHERE id = 'BH26NDX76FG5'");
$liveMissing = q($root, "SELECT COUNT(*) n FROM factor_db2.brands WHERE brand_id IS NULL OR brand_id = ''");
$liveNumeric = q($root, "SELECT COUNT(*) n FROM erp_db.erp_user_brand_access WHERE brand_id REGEXP '^[0-9]+$'");
check('live ERP and Factor rows use canonical Brand IDs', (int) $liveModule[0]['n'] === 31 && (string) $liveFactory[0]['brand_id'] === 'Artic-Fox-Code' && (int) $liveMissing[0]['n'] === 0 && (int) $liveNumeric[0]['n'] === 0);

$attendance = q($root, "SELECT
    (SELECT COUNT(*) FROM hrms_db.hrms_daily_attendance WHERE brand_id = 203) attendance_rows,
    (SELECT COUNT(*) FROM hrms_db.hrms_users WHERE brand_id = 203 AND user_type = 'employee') employees,
    (SELECT COUNT(*) FROM hrms_db.hrms_payroll_runs WHERE brand_id = 203) payroll_runs,
    (SELECT COUNT(*) FROM hrms_db.hrms_branches WHERE brand_id = 203) locations");
check('live attendance, employees, payroll and locations remain keyed by tenant 203', (int) $attendance[0]['attendance_rows'] > 0 && (int) $attendance[0]['employees'] > 0 && (int) $attendance[0]['payroll_runs'] > 0 && (int) $attendance[0]['locations'] > 0, json_encode($attendance[0]));

$org = new ErpOrganizationService(new FactorOrganizationReader('factor_brand_clone'));
$companies = $org->listCompanies(74);
$companyIds = array();
if (!empty($companies['ok'])) {
    foreach ($companies['data'] as $company) {
        $companyIds[] = (string) ($company['company_id'] ?? '');
    }
}
check('cloned organization resolves Artic-Fox-Code', !empty($companies['ok']) && in_array('Artic-Fox-Code', $companyIds, true), implode(',', $companyIds));
check('cloned organization does not return surrogate 203', !in_array('203', $companyIds, true));

$branch = $org->getBranch(74, 'BH26NDX76FG5');
check('cloned branch keeps BH26NDX76FG5 under Artic-Fox-Code', !empty($branch['ok']) && (string) ($branch['data']['company_id'] ?? '') === 'Artic-Fox-Code' && (string) ($branch['data']['branch_id'] ?? '') === 'BH26NDX76FG5');
$wrong = $org->branchBelongsToCompany(74, 'Artic-Fox-Code', 'BH26S39BAKRY');
check('cross-company branch is denied', empty($wrong['ok']));
$surrogate = $org->getCompany(74, '203');
check('surrogate 203 resolves to Artic-Fox-Code', !empty($surrogate['ok']) && (string) ($surrogate['data']['company_id'] ?? '') === 'Artic-Fox-Code');
$outsider = $org->getBranch(1, 'BH26NDX76FG5');
check('user without membership is denied', empty($outsider['ok']));

$liveOrg = new ErpOrganizationService();
$liveCompanies = $liveOrg->listCompanies(74);
$liveIds = array();
if (!empty($liveCompanies['ok'])) {
    foreach ($liveCompanies['data'] as $company) {
        $liveIds[] = (string) ($company['company_id'] ?? '');
    }
}
check('live organization resolves Artic-Fox-Code', !empty($liveCompanies['ok']) && in_array('Artic-Fox-Code', $liveIds, true) && !in_array('203', $liveIds, true), implode(',', $liveIds));

$failed = 0;
foreach ($results as $row) {
    if ($row[0] !== 'PASS') {
        $failed++;
    }
}
file_put_contents(FCPATH . 'writable/canonical_brand_migration.log', implode(PHP_EOL, $log) . PHP_EOL . 'FAILED ' . $failed . PHP_EOL);
echo 'FAILED ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
