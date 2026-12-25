<?php
/** Disposable 100-row Employee Master import/export regression. Run only with --write-fixture. */
$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Services\HRMS\Employees\EmployeeBulkTransferService;
use Config\HRMS_Database;

if (!in_array('--write-fixture', $argv, true)) {
    echo "NOT RUN: pass --write-fixture for disposable employee imports.\n";
    exit(0);
}
$db = HRMS_Database::connect();
$key = 'BULK-OFFLINE-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
$file = tempnam(sys_get_temp_dir(), 'hrms-employee-import-');
$xlsxFile = tempnam(sys_get_temp_dir(), 'hrms-employee-xlsx-');
$batchId = 0;
$pass = 0;
$fail = 0;
function bulkCheck(string $name, bool $ok): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo '[' . ($ok ? 'PASS' : 'FAIL') . '] ' . $name . PHP_EOL;
}
function bulkCount(\mysqli $db, string $table): int
{
    return (int) $db->query('SELECT COUNT(*) total FROM ' . $table)->fetch_assoc()['total'];
}
$before = array();
foreach (array('hrms_users','hrms_user_roles','hrms_audit_logs','hrms_employee_import_batches') as $table) {
    $before[$table] = bulkCount($db, $table);
}
try {
    $org = $db->query("SELECT b.branch_code,b.branch_name,d.department_code,d.department_name,
        g.designation_code,g.designation_name FROM hrms_branches b
        JOIN hrms_departments d ON d.brand_id=b.brand_id AND (d.branch_id=b.id OR d.branch_id IS NULL) AND d.status='active'
        JOIN hrms_designations g ON g.brand_id=d.brand_id AND g.department_id=d.id AND g.status='active'
        WHERE b.brand_id=1 AND b.status='active' ORDER BY b.id,d.id,g.id LIMIT 1")->fetch_assoc();
    if (!$org) { throw new RuntimeException('No active brand-1 organization.'); }
    $branch = $org['branch_code'] ?: $org['branch_name'];
    $department = $org['department_code'] ?: $org['department_name'];
    $designation = $org['designation_code'] ?: $org['designation_name'];
    $stream = fopen($file, 'w');
    fputcsv($stream, (new EmployeeBulkTransferService())->headers());
    for ($i = 1; $i <= 100; $i++) {
        fputcsv($stream, array($key . '-' . $i, 'Offline', 'Fixture ' . $i,
            '', '', date('Y-m-d'), 'full_time', $branch, $department, $designation, 'active'));
    }
    fputcsv($stream, array($key . '-BAD', 'Wrong', 'Department', '', '', date('Y-m-d'),
        'full_time', $branch, 'NONEXISTENT-DEPARTMENT', $designation, 'active'));
    fputcsv($stream, array($key . '-1', 'Duplicate', 'Code', '', '', date('Y-m-d'),
        'full_time', $branch, $department, $designation, 'active'));
    fclose($stream);
    $bulk = new EmployeeBulkTransferService();
    $preview = $bulk->preview($file, 'employees.csv', 1);
    bulkCheck('PREVIEW_100_READY_2_ERRORS', $preview['ready_rows'] === 100 && $preview['error_rows'] === 2);
    bulkCheck('PREVIEW_NO_WRITE', bulkCount($db, 'hrms_users') === $before['hrms_users']);
    if (class_exists('ZipArchive') || class_exists('PharData')) {
        $workbook = '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Employees" sheetId="1" r:id="rId1"/></sheets></workbook>';
        $sheet = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        $xlsxRows = array($bulk->headers(), array($key . '-XLSX', 'Xlsx', 'Fixture', '', '',
            date('Y-m-d'), 'full_time', $branch, $department, $designation, 'active'));
        foreach ($xlsxRows as $rowIndex => $cells) {
            $sheet .= '<row r="' . ($rowIndex + 1) . '">';
            foreach ($cells as $column => $value) {
                $sheet .= '<c r="' . chr(65 + $column) . ($rowIndex + 1) . '" t="inlineStr"><is><t>'
                    . htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</t></is></c>';
            }
            $sheet .= '</row>';
        }
        $sheet .= '</sheetData></worksheet>';
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($xlsxFile, ZipArchive::OVERWRITE) !== true) { throw new RuntimeException('Cannot build XLSX fixture.'); }
            $zip->addFromString('xl/workbook.xml', $workbook);
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
            $zip->close();
        } else {
            unlink($xlsxFile);
            $xlsxFile .= '.zip';
            $zip = new PharData($xlsxFile, 0, null, Phar::ZIP);
            $zip->addFromString('xl/workbook.xml', $workbook);
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
            unset($zip);
        }
        $xlsxPreview = $bulk->preview($xlsxFile, 'employees.xlsx', 1);
        bulkCheck('XLSX_PREVIEW_READY', $xlsxPreview['ready_rows'] === 1 && $xlsxPreview['error_rows'] === 0);
        bulkCheck('XLSX_PREVIEW_NO_WRITE', bulkCount($db, 'hrms_users') === $before['hrms_users']);
    }
    $result = $bulk->commit($file, 'employees.csv', 1, 0, $preview['source_sha256']);
    $batchId = (int) ($result['batch_id'] ?? 0);
    bulkCheck('COMMIT_100_CREATED', $result['created_rows'] === 100 && $batchId > 0);
    $prefix = $db->real_escape_string($key . '-%');
    $row = $db->query("SELECT COUNT(*) total,SUM(can_login=0 AND factor_user_id IS NULL AND external_user_id IS NULL) offline_count
        FROM hrms_users WHERE brand_id=1 AND employee_code LIKE '" . $prefix . "'")->fetch_assoc();
    bulkCheck('ALL_OFFLINE_NO_ACCESS', (int) $row['total'] === 100 && (int) $row['offline_count'] === 100);
    $export = $bulk->exportRows(1, array('selected' => array(), 'search' => $key));
    bulkCheck('EXPORT_100_FILTERED', count($export) === 100);
    $history = $bulk->batch(1, $batchId);
    bulkCheck('HISTORY_AND_ERRORS', count($history['rows'] ?? array()) === 102
        && (int) ($history['error_rows'] ?? 0) === 2);
} catch (Throwable $e) {
    bulkCheck('EXECUTION', false);
    echo $e->getMessage() . PHP_EOL;
} finally {
    $prefix = $db->real_escape_string($key . '-%');
    $ids = array();
    $result = $db->query("SELECT id FROM hrms_users WHERE brand_id=1 AND employee_code LIKE '" . $prefix . "'");
    while ($row = $result->fetch_assoc()) { $ids[] = (int) $row['id']; }
    if ($ids) {
        $list = implode(',', $ids);
        $db->query("DELETE FROM hrms_audit_logs WHERE brand_id=1 AND record_table IN ('hrms_users','users') AND record_id IN (" . $list . ")");
        $db->query('DELETE FROM hrms_user_roles WHERE brand_id=1 AND user_id IN (' . $list . ')');
        $db->query("DELETE FROM hrms_users WHERE brand_id=1 AND id IN (" . $list . ") AND employee_code LIKE '" . $prefix . "'");
    }
    if ($batchId > 0) { $db->query('DELETE FROM hrms_employee_import_batches WHERE brand_id=1 AND id=' . $batchId); }
    if ($file && is_file($file)) { unlink($file); }
    if ($xlsxFile && is_file($xlsxFile)) { unlink($xlsxFile); }
    foreach ($before as $table => $count) { bulkCheck('CLEANUP_' . strtoupper($table), bulkCount($db, $table) === $count); }
}
echo json_encode(array('PASS' => $pass, 'FAIL' => $fail, 'run_key' => $key)) . PHP_EOL;
exit($fail ? 1 : 0);
