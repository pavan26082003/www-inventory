<?php

define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

use App\Models\HRMS\HRMSBaseModel;
use App\Services\ERP\FactorBranchId;
use App\Services\HRMS\Employees\EmployeeBulkTransferService;

$results = array();
function check($name, $ok, $detail = '')
{
    global $results;
    $results[] = array($ok ? 'PASS' : 'FAIL', $name, $detail);
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

$hrms = new HRMSBaseModel();
$db = $hrms->getMysqli();
$export = new EmployeeBulkTransferService();
$file = $export->exportFile('BR26W3Z5V8AD', array());
$headers = $file['headers'];
$rows = $file['rows'];
$brandIndex = count($headers) - 2;
$branchIndex = count($headers) - 1;

check('export headers keep the existing columns', array_slice($headers, 0, 10) === array(
    'employee_code', 'name', 'employment_status', 'employment_type', 'branch',
    'department', 'designation', 'joining_date', 'identity_status', 'hrms_access',
));
check('Brand ID and Branch ID are the final columns', array_slice($headers, -2) === array('Brand ID', 'Branch ID'));
check('Artic Fox export has employees', count($rows) > 0, (string) count($rows));

$expected = array();
$result = $db->query(
    "SELECT u.employee_code, u.branch_id AS factor_branch_id
     FROM hrms_users u
     WHERE u.brand_id = 'BR26W3Z5V8AD' AND u.user_type = 'employee'"
);
while ($row = $result->fetch_assoc()) {
    $code = (string) $row['employee_code'];
    $expected[$code] = array(
        'factor_branch_id' => FactorBranchId::normalize($row['factor_branch_id'] ?? ''),
    );
}

$brandOk = true;
$branchOk = true;
$distinct = array();
$numericLeak = array();
$blankUnmapped = true;
foreach ($rows as $row) {
    $code = (string) $row[0];
    $brand = (string) $row[$brandIndex];
    $branch = (string) $row[$branchIndex];
    if ($brand !== 'BR26W3Z5V8AD') {
        $brandOk = false;
    }
    $known = isset($expected[$code]) ? $expected[$code] : array('factor_branch_id' => '');
    if ($branch !== $known['factor_branch_id']) {
        $branchOk = false;
    }
    if ($branch !== '' && ($branch === '0' || ctype_digit($branch))) {
        $numericLeak[] = $code . ':' . $branch;
    }
    if ($branch === '') {
        $blankUnmapped = $blankUnmapped && $known['factor_branch_id'] === '';
    }
    if (!isset($distinct[$branch])) {
        $distinct[$branch] = array($code, (string) $row[4], $brand, $branch);
    }
}
$unmappedCodes = array();
foreach ($file['unmapped'] as $item) {
    $unmappedCodes[(string) $item['employee_code']] = (int) $item['location_id'];
}
$unmappedMatches = true;
foreach ($expected as $code => $item) {
    if ($item['factor_branch_id'] === '' && !isset($unmappedCodes[$code])) {
        $unmappedMatches = false;
    }
    if ($item['factor_branch_id'] !== '' && isset($unmappedCodes[$code])) {
        $unmappedMatches = false;
    }
}

check('every Artic Fox employee exports Brand ID BR26W3Z5V8AD', $brandOk);
check('exported Branch IDs match the location Factor branch', $branchOk);
check('no numeric HRMS location id is exported as a Factor branch', $numericLeak === array(), json_encode($numericLeak));
check('employees without a Factor branch are blank and reported', $blankUnmapped && $unmappedMatches, (string) count($file['unmapped']));
check('export contains more than one Factor branch', count(array_filter(array_keys($distinct))) > 1, json_encode(array_keys($distinct)));

$sampleCode = (string) $rows[0][0];
$searched = $export->exportFile('BR26W3Z5V8AD', array('search' => $sampleCode));
$searchOk = count($searched['rows']) >= 1;
foreach ($searched['rows'] as $row) {
    $haystack = strtolower(implode(' ', array($row[0], $row[1], $row[4], $row[5], $row[6])));
    if (strpos($haystack, strtolower($sampleCode)) === false) {
        $searchOk = false;
    }
    if ((string) $row[$brandIndex] !== 'BR26W3Z5V8AD') {
        $searchOk = false;
    }
}
check('search export stays inside the match and company', $searchOk, $sampleCode . ' => ' . count($searched['rows']));

$location = $db->query(
    "SELECT branch_id FROM hrms_users
     WHERE brand_id = 'BR26W3Z5V8AD' AND user_type = 'employee'
       AND branch_id IS NOT NULL AND branch_id <> ''
     ORDER BY branch_id ASC LIMIT 1"
)->fetch_assoc();
$filtered = $export->exportFile('BR26W3Z5V8AD', array('branch_id' => (string) $location['branch_id']));
$filterBranch = FactorBranchId::normalize($location['branch_id']);
$filterOk = count($filtered['rows']) > 0;
foreach ($filtered['rows'] as $row) {
    if ((string) $row[$branchIndex] !== $filterBranch || (string) $row[$brandIndex] !== 'BR26W3Z5V8AD') {
        $filterOk = false;
    }
}
check('branch filter exports only that Factor branch', $filterOk, $filterBranch . ' => ' . count($filtered['rows']));

$otherCompany = $export->exportFile('BR26W3Z5V8AD', array('branch_id' => 'BH26HCTTGVD9'));
check('a removed demo branch is not exported from Artic Fox', $otherCompany['rows'] === array());

$company205 = $export->exportFile('205', array());
check('numeric tenant 205 exports nothing', $company205['rows'] === array(), (string) count($company205['rows']));
check('numeric tenant 9 exports nothing', $export->exportFile(9, array())['rows'] === array());
check('numeric tenant 203 exports nothing', $export->exportFile(203, array())['rows'] === array());

$withContact = $export->exportFile('BR26W3Z5V8AD', array(), 0, true);
check('contact columns stay ahead of the Factor columns', array_slice($withContact['headers'], -4) === array(
    'work_email', 'mobile', 'Brand ID', 'Branch ID',
));

$view = file_get_contents(FCPATH . 'app/Views/Hrms/pages/employees/list.php');
$thead = '';
if (preg_match('/<thead>(.*?)<\\/thead>/s', $view, $match)) {
    $thead = $match[1];
}
check('Employee Directory table does not show Brand ID or Branch ID', strpos($thead, 'Brand ID') === false && strpos($thead, 'Branch ID') === false);

$stream = fopen('php://temp', 'w+');
fputcsv($stream, $headers);
foreach (array_slice($rows, 0, 5) as $row) {
    fputcsv($stream, $row);
}
rewind($stream);
$csvHeader = fgetcsv($stream);
$csvRow = fgetcsv($stream);
fclose($stream);
check('CSV keeps the Factor branch as text', $csvHeader === $headers && (string) $csvRow[$branchIndex] === (string) $rows[0][$branchIndex] && !ctype_digit((string) $csvRow[$branchIndex]));

echo 'SAMPLE_HEADER ' . implode(',', $headers) . PHP_EOL;
foreach ($distinct as $sample) {
    echo 'SAMPLE_ROW ' . implode(' | ', $sample) . PHP_EOL;
}
echo 'UNMAPPED ' . count($file['unmapped']) . PHP_EOL;
foreach ($file['unmapped'] as $item) {
    echo 'UNMAPPED_ROW ' . $item['employee_code'] . ' location ' . $item['location_id'] . PHP_EOL;
}

$failed = 0;
foreach ($results as $row) {
    if ($row[0] === 'FAIL') {
        $failed++;
    }
}
echo 'FAILED ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
