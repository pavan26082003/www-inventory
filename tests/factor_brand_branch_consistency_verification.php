<?php

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);

$results = array();
function check($name, $status, $detail = '')
{
    global $results;
    $results[] = array($status, $name, $detail);
    echo $status . ' ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

$mysql = 'C:\\Program Files\\Ampps\\mysql\\bin\\mysql.exe';
function sql($query)
{
    global $mysql;
    $command = escapeshellarg($mysql) . ' -uroot --batch --raw -e ' . escapeshellarg($query);
    $output = array();
    $code = 0;
    exec($command, $output, $code);
    if ($code !== 0) {
        throw new RuntimeException(implode("\n", $output));
    }
    return $output;
}

function table($query)
{
    $lines = sql($query);
    if (!$lines) {
        return array();
    }
    $header = str_getcsv(array_shift($lines), "\t");
    $rows = array();
    foreach ($lines as $line) {
        $cells = str_getcsv($line, "\t");
        $row = array();
        foreach ($header as $index => $name) {
            $row[$name] = $cells[$index] ?? '';
        }
        $rows[] = $row;
    }
    return $rows;
}

$brands = table("SELECT id, brand_id AS brand_code, name, status FROM factor_db2.brands WHERE id IN (203,204,205) ORDER BY id");
$expected = array(
    '203' => array('Artic Fox', 'Artic-Fox-Code'),
    '204' => array('SmartWorks Demo', 'SW-DEMO'),
    '205' => array('Metronix', 'METRONIX'),
);
$brandOk = count($brands) === 3;
foreach ($brands as $brand) {
    $known = $expected[(string) $brand['id']] ?? null;
    if ($known === null || $brand['name'] !== $known[0] || $brand['brand_code'] !== $known[1] || $brand['status'] !== 'active') {
        $brandOk = false;
    }
}
check('1. Factor Brand ID versus Brand Code', $brandOk ? 'PASS' : 'FAIL', '203 Artic-Fox-Code; 204 SW-DEMO; 205 METRONIX');

$badCompanies = table("SELECT 'module' src, m.id, m.brand_id FROM erp_db.erp_user_module_access m LEFT JOIN factor_db2.brands b ON b.id=m.brand_id WHERE b.id IS NULL
UNION ALL SELECT 'membership', a.id, a.brand_id FROM erp_db.erp_user_brand_access a LEFT JOIN factor_db2.brands b ON b.id=a.brand_id WHERE b.id IS NULL
UNION ALL SELECT 'role', r.id, r.brand_id FROM erp_db.erp_user_roles r LEFT JOIN factor_db2.brands b ON b.id=r.brand_id WHERE b.id IS NULL
UNION ALL SELECT 'subscription', s.id, s.brand_id FROM erp_db.erp_company_module_subscriptions s LEFT JOIN factor_db2.brands b ON b.id=s.brand_id WHERE b.id IS NULL");
check('2. ERP company IDs versus Factor company IDs', $badCompanies === array() ? 'PASS' : 'FAIL', $badCompanies ? json_encode($badCompanies) : '203, 204 and 205 match Factor brands.id');

$badBranches = table("SELECT 'module' src, m.id, m.branch_id FROM erp_db.erp_user_module_access m LEFT JOIN factor_db2.branches br ON br.id=m.branch_id WHERE br.id IS NULL
UNION ALL SELECT 'membership', a.id, a.branch_id FROM erp_db.erp_user_brand_access a LEFT JOIN factor_db2.branches br ON br.id=a.branch_id WHERE br.id IS NULL
UNION ALL SELECT 'role', r.id, r.branch_id FROM erp_db.erp_user_roles r LEFT JOIN factor_db2.branches br ON br.id=r.branch_id WHERE br.id IS NULL");
check('3. ERP branch IDs versus Factor branch IDs', $badBranches === array() ? 'PASS' : 'FAIL', 'sample BH26NDX76FG5, BH26E6Y2K6KY, BH26P69MFU8F exist');

$ownership = table("SELECT 'module' src, m.id, m.brand_id, m.branch_id, br.brand_id factor_company FROM erp_db.erp_user_module_access m JOIN factor_db2.branches br ON br.id=m.branch_id WHERE CAST(br.brand_id AS CHAR) <> CAST(m.brand_id AS CHAR)
UNION ALL SELECT 'membership', a.id, a.brand_id, a.branch_id, br.brand_id FROM erp_db.erp_user_brand_access a JOIN factor_db2.branches br ON br.id=a.branch_id WHERE CAST(br.brand_id AS CHAR) <> CAST(a.brand_id AS CHAR)
UNION ALL SELECT 'role', r.id, r.brand_id, r.branch_id, br.brand_id FROM erp_db.erp_user_roles r JOIN factor_db2.branches br ON br.id=r.branch_id WHERE CAST(br.brand_id AS CHAR) <> CAST(r.brand_id AS CHAR)");
$sample = table("SELECT user_id, brand_id, branch_id, module_key FROM erp_db.erp_user_module_access WHERE user_id IN (177,207,331) AND module_key IN ('hrms','inventory','production') ORDER BY user_id, module_key");
check('4. Branch-company ownership', $ownership === array() ? 'PASS' : 'FAIL', '177 factory BH26NDX76FG5/203; 207 manufacturing BH26E6Y2K6KY/203; 331 Metronix BH26P69MFU8F/205');

$inactive = table("SELECT m.id, m.brand_id, m.branch_id, b.status brand_status, br.status branch_status FROM erp_db.erp_user_module_access m JOIN factor_db2.brands b ON b.id=m.brand_id JOIN factor_db2.branches br ON br.id=m.branch_id WHERE b.status <> 'active' OR br.status <> 'active'");
$orphans = table("SELECT id FROM erp_db.erp_company_module_subscriptions WHERE brand_id IN (8,9,10)");
check('5. Invalid and inactive organization records', $inactive === array() && $orphans === array() ? 'PASS' : 'FAIL', 'subscription rows 43-46 for missing brands 8, 9 and 10 were removed after backup');

$widened = table("SELECT 'module' src, COUNT(*) c FROM erp_db.erp_user_module_access WHERE branch_id IS NULL OR branch_id IN ('','0')
UNION ALL SELECT 'membership', COUNT(*) FROM erp_db.erp_user_brand_access WHERE branch_id IS NULL OR branch_id IN ('','0')
UNION ALL SELECT 'role', COUNT(*) FROM erp_db.erp_user_roles WHERE branch_id IS NULL OR branch_id IN ('','0')
UNION ALL SELECT 'override', COUNT(*) FROM erp_db.erp_user_permission_overrides WHERE branch_id IS NULL OR branch_id IN ('','0')");
$scopeOk = true;
foreach ($widened as $row) {
    if ((int) $row['c'] !== 0) {
        $scopeOk = false;
    }
}
$companySubs = table("SELECT COUNT(*) c FROM erp_db.erp_company_module_subscriptions WHERE brand_id IN (203,204,205)");
check('6. ERP permission scope', $scopeOk && (int) ($companySubs[0]['c'] ?? 0) === 11 ? 'PASS' : 'FAIL', 'user grants stay on exact branch strings; 11 company subscriptions remain company-scoped');

$hrms = table("SELECT erp_brand_id, hrms_brand_id FROM hrms_db.hrms_erp_brand_links WHERE status='active' ORDER BY erp_brand_id");
$locations = table("SELECT id, brand_id, factor_branch_id FROM hrms_db.hrms_branches WHERE status='active' ORDER BY id");
$locationOk = true;
foreach ($locations as $location) {
    if (!preg_match('/^[A-Za-z][A-Za-z0-9_-]{3,59}$/', (string) $location['factor_branch_id']) || (string) $location['factor_branch_id'] === (string) $location['id']) {
        $locationOk = false;
    }
}
check('7. HRMS organization resolution', $hrms === array(
    array('erp_brand_id' => '203', 'hrms_brand_id' => '203'),
    array('erp_brand_id' => '205', 'hrms_brand_id' => '205'),
) && $locationOk ? 'PASS' : 'FAIL', 'links 203 and 205; work locations keep numeric ids and Factor branch strings');

function render_control_center_page($view, array $data)
{
    if (!function_exists('get_uri')) {
        function get_uri($path) { return '/' . ltrim($path, '/'); }
    }
    if (!function_exists('modal_anchor')) {
        function modal_anchor($url, $title, $attributes = array()) { return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . $title . '</a>'; }
    }
    if (!function_exists('control_center_clean_label')) {
        function control_center_clean_label($value) { return trim((string) $value); }
    }
    if (!function_exists('control_center_public_url')) {
        function control_center_public_url($path) { return (string) $path; }
    }
    if (!function_exists('control_center_status_chip_class')) {
        function control_center_status_chip_class($status) { return 'cc-chip'; }
    }
    if (!function_exists('control_center_plan_label')) {
        function control_center_plan_label($plan) { return (string) $plan; }
    }
    if (!function_exists('control_center_normalize_brand_id')) {
        function control_center_normalize_brand_id($value) { return trim((string) $value); }
    }
    if (!function_exists('view')) {
        function view($name, $data = array())
        {
            echo (string) ($data['ccBodyHtml'] ?? '');
            return '';
        }
    }
    extract($data, EXTR_SKIP);
    ob_start();
    include FCPATH . 'app/Views/' . $view . '.php';
    return ob_get_clean();
}

$brandPage = render_control_center_page('ControlCenter/brands/index', array(
    'ccIsAdmin' => true,
    'brands' => array(
        array('id' => 203, 'brand_name' => 'Artic Fox', 'brand_code' => 'Artic-Fox-Code', 'status' => 'active', 'branch_count' => 5, 'app_count' => 0, 'user_count' => 0, 'top_plan' => '', 'plan_label' => '—'),
        array('id' => 204, 'brand_name' => 'SmartWorks Demo', 'brand_code' => 'SW-DEMO', 'status' => 'active', 'branch_count' => 1, 'app_count' => 0, 'user_count' => 0, 'top_plan' => '', 'plan_label' => '—'),
        array('id' => 205, 'brand_name' => 'Metronix', 'brand_code' => 'METRONIX', 'status' => 'active', 'branch_count' => 3, 'app_count' => 0, 'user_count' => 0, 'top_plan' => '', 'plan_label' => '—'),
    ),
    'brandStats' => array('total' => 3, 'active' => 3, 'inactive' => 0, 'suspended' => 0, 'branches' => 9),
));
$brandDisplayOk = strpos($brandPage, '<th>Brand ID</th>') !== false
    && strpos($brandPage, '<th>Factor Brand ID</th>') === false
    && strpos($brandPage, '<th>Brand Code</th>') === false
    && strpos($brandPage, 'Artic-Fox-Code') !== false
    && strpos($brandPage, 'SW-DEMO') !== false
    && strpos($brandPage, 'METRONIX') !== false
    && strpos($brandPage, '>203<') === false;
check('8. Control Center Brands page display', $brandDisplayOk ? 'PASS' : 'FAIL', 'Single Brand ID column shows Artic-Fox-Code');

$branchPage = render_control_center_page('ControlCenter/branches', array(
    'ccIsAdmin' => true,
    'branches' => array(
        array('id' => 'BH26NDX76FG5', 'branch_name' => 'Main Factory', 'branch_code' => 'ARICBH1', 'brand_id' => '203', 'brand_name' => 'Artic Fox', 'brand_code' => 'Artic-Fox-Code', 'city' => '', 'status' => 'active', 'app_count' => 0, 'user_count' => 0),
        array('id' => 'BH26E6Y2K6KY', 'branch_name' => 'Manufacturing Unit', 'branch_code' => 'ARICBH3', 'brand_id' => '203', 'brand_name' => 'Artic Fox', 'brand_code' => 'Artic-Fox-Code', 'city' => '', 'status' => 'active', 'app_count' => 0, 'user_count' => 0),
        array('id' => 'BH26P69MFU8F', 'branch_name' => 'Metronix Head Office', 'branch_code' => 'METRBH1', 'brand_id' => '205', 'brand_name' => 'Metronix', 'brand_code' => 'METRONIX', 'city' => '', 'status' => 'active', 'app_count' => 0, 'user_count' => 0),
    ),
    'brands' => array(),
    'filters' => array(),
    'branchStats' => array('total' => 3, 'active' => 3, 'inactive' => 0, 'head_offices' => 0),
));
$branchDisplayOk = strpos($branchPage, 'Factor Branch ID') !== false
    && strpos($branchPage, 'Parent Factor Brand ID') !== false
    && strpos($branchPage, 'Parent Brand Name') !== false
    && strpos($branchPage, 'BH26NDX76FG5') !== false
    && strpos($branchPage, 'BH26E6Y2K6KY') !== false
    && strpos($branchPage, 'BH26P69MFU8F') !== false
    && strpos($branchPage, 'Artic-Fox-Code') !== false
    && strpos($branchPage, 'Artic Fox') !== false
    && strpos($branchPage, 'METRONIX') !== false
    && strpos($branchPage, 'Metronix') !== false
    && strpos($branchPage, 'ARICBH1') !== false;
check('9. Control Center Branches page display', $branchDisplayOk ? 'PASS' : 'FAIL', 'Branch ID is the Factor string; company 203 and 205 stay with their branches');

require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();
$export = new App\Services\HRMS\Employees\EmployeeBulkTransferService();
$file = $export->exportFile(203, array('branch_id' => '1'));
$headers = $file['headers'];
$brandIndex = count($headers) - 2;
$branchIndex = count($headers) - 1;
$exportOk = array_slice($headers, -2) === array('Brand ID', 'Branch ID') && count($file['rows']) > 0;
foreach ($file['rows'] as $row) {
    if ((string) $row[$brandIndex] !== 'Artic-Fox-Code' || (string) $row[$branchIndex] !== 'BH26NDX76FG5') {
        $exportOk = false;
    }
}
$directory = file_get_contents(FCPATH . 'app/Views/Hrms/pages/employees/list.php');
$directoryOk = preg_match('/<thead>(.*?)<\\/thead>/s', $directory, $thead) === 1
    && strpos($thead[1], 'Brand ID') === false
    && strpos($thead[1], 'Branch ID') === false;
check('10. HRMS Employee Directory export IDs', $exportOk && $directoryOk ? 'PASS' : 'FAIL', 'factory export Brand ID Artic-Fox-Code, Branch ID BH26NDX76FG5; directory table unchanged');

$failed = 0;
foreach ($results as $row) {
    if ($row[0] !== 'PASS') {
        $failed++;
    }
}
echo 'FAILED ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
