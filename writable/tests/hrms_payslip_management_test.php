<?php
/**
 * Disposable local payslip tests. Marker: HRMS_PAYSLIP_TEST_20261123
 * Does not modify payroll run 15.
 */
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
require FCPATH . 'system/Test/bootstrap.php';
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

use App\Models\HRMS\HRMSPayrollModel;
use App\Services\HRMS\Payroll\PayrollPayslipDocumentService;
use App\Services\HRMS\Payroll\PayslipTemplateRenderer;

const PSLIP_BRAND = 'BR26W3Z5V8AD';
const PSLIP_MARKER = 'HRMS_PAYSLIP_TEST_20261123';
const PSLIP_MONTH = '2099-01-01';

$pass = 0;
$fail = 0;
$results = array();

function p_assert($name, $ok, $detail = '')
{
    global $pass, $fail, $results;
    $results[] = array('name' => $name, 'ok' => (bool) $ok, 'detail' => (string) $detail);
    if ($ok) {
        $pass++;
        echo '[PASS] ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
    } else {
        $fail++;
        echo '[FAIL] ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
    }
}

function p_db()
{
    $h = new mysqli('localhost', 'root', 'mysql', 'hrms_db');
    if ($h->connect_error) {
        throw new RuntimeException($h->connect_error);
    }
    return $h;
}

$renderer = new PayslipTemplateRenderer();
$sample = $renderer->sampleData();
$html = array();
foreach (array('classic', 'modern', 'compact') as $key) {
    $html[$key] = $renderer->render($key, $sample);
}
$net = '₹' . $renderer->inr(40200);
p_assert('Three templates share the sample net', substr_count($html['classic'], $net) > 0 && substr_count($html['modern'], $net) > 0 && substr_count($html['compact'], $net) > 0, $net);
p_assert('Templates share gross and deduction', strpos($html['classic'], $renderer->inr(42000)) !== false && strpos($html['compact'], $renderer->inr(1800)) !== false && strpos($html['modern'], $renderer->inr(42000)) !== false);
p_assert('Employer contribution is separate', strpos($html['classic'], 'Employer contributions') !== false && strpos($html['modern'], 'Employer PF') !== false);
p_assert('Amount in words is present', strpos($html['classic'], 'Rupees') !== false);
$draft = $sample;
$draft['draft'] = true;
$draftHtml = $renderer->render('classic', $draft);
p_assert('Draft watermark is present', strpos($draftHtml, 'DRAFT — NOT FOR RELEASE') !== false);
p_assert('Official sample has no draft watermark', strpos($html['classic'], 'DRAFT — NOT FOR RELEASE') === false);
p_assert('Indian grouping', $renderer->inr(1234567.5) === '12,34,567.50');

$h = p_db();
$host = gethostname();
$dbName = $h->query('SELECT DATABASE() d')->fetch_assoc()['d'];
p_assert('Local database is hrms_db', $dbName === 'hrms_db', $dbName . ' @ ' . $host);
$run15before = $h->query("SELECT status, payment_status, net_payable_total, total_employees FROM hrms_payroll_runs WHERE id=15")->fetch_assoc();
$slips15before = (int) $h->query('SELECT COUNT(*) c FROM hrms_payslips WHERE payroll_run_id=15')->fetch_assoc()['c'];

$user = $h->query("SELECT id, employee_code FROM hrms_users WHERE brand_id='" . PSLIP_BRAND . "' ORDER BY id ASC LIMIT 1")->fetch_assoc();
p_assert('Brand has an employee to attach the fixture', !empty($user['id']), (string) ($user['employee_code'] ?? ''));
$userId = (int) ($user['id'] ?? 0);
$other = $h->query("SELECT id FROM hrms_users WHERE brand_id='" . PSLIP_BRAND . "' AND id<>{$userId} ORDER BY id ASC LIMIT 1")->fetch_assoc();
$otherId = (int) ($other['id'] ?? 0);

$salaryBefore = null;
$salaryId = 0;
$salaryRow = $h->query("SELECT id, monthly_gross FROM hrms_employee_salary_structures WHERE brand_id='" . PSLIP_BRAND . "' AND user_id={$userId} ORDER BY id DESC LIMIT 1");
if ($salaryRow && ($row = $salaryRow->fetch_assoc())) {
    $salaryId = (int) $row['id'];
    $salaryBefore = $row['monthly_gross'];
}

$model = new HRMSPayrollModel();
$runId = 0;
$itemId = 0;
$pdfPath = '';
try {
    $h->query("INSERT INTO hrms_payroll_runs (brand_id, payroll_code, payroll_month, cycle_start_date, cycle_end_date, status, payment_status, total_employees, gross_total, earning_total, deduction_total, net_payable_total, notes, created_by_user_id)
        VALUES ('" . PSLIP_BRAND . "', '" . PSLIP_MARKER . "', '" . PSLIP_MONTH . "', '2099-01-01', '2099-01-31', 'calculated', 'pending', 1, 42000, 42000, 1800, 40200, '" . PSLIP_MARKER . "', {$userId})");
    $runId = (int) $h->insert_id;
    $h->query("INSERT INTO hrms_payroll_run_items (brand_id, payroll_run_id, user_id, employee_code_snapshot, employee_name_snapshot, attendance_month, working_days, present_days, payable_days, gross_earnings, employee_deduction_total, employer_contribution_total, net_payable, status, payment_status)
        VALUES ('" . PSLIP_BRAND . "', {$runId}, {$userId}, 'PSLIPTEST', 'Payslip Fixture', '" . PSLIP_MONTH . "', 26, 26, 26, 42000, 1800, 1800, 40200, 'calculated', 'not_started')");
    $itemId = (int) $h->insert_id;
    $h->query("INSERT INTO hrms_payroll_run_item_components (brand_id, payroll_run_id, payroll_run_item_id, user_id, component_key, component_name, component_type, amount, sort_order) VALUES
        ('" . PSLIP_BRAND . "', {$runId}, {$itemId}, {$userId}, 'basic', 'Basic', 'earning', 30000, 1),
        ('" . PSLIP_BRAND . "', {$runId}, {$itemId}, {$userId}, 'hra', 'HRA', 'earning', 12000, 2),
        ('" . PSLIP_BRAND . "', {$runId}, {$itemId}, {$userId}, 'employee_pf', 'Employee PF', 'deduction', 1800, 3),
        ('" . PSLIP_BRAND . "', {$runId}, {$itemId}, {$userId}, 'employer_pf', 'Employer PF', 'employer_contribution', 1800, 4)");
    p_assert('Fixture run inserted', $runId > 0 && $itemId > 0, 'run ' . $runId);

    $preview = $model->previewPayslipDocument(PSLIP_BRAND, $runId, $itemId, 'modern', $userId);
    p_assert('Calculated run preview is a draft', !empty($preview['draft']) && strpos((string) $preview['html'], 'DRAFT — NOT FOR RELEASE') !== false);
    p_assert('Draft preview is not stored', (int) $h->query("SELECT COUNT(*) c FROM hrms_payslips WHERE payroll_run_id={$runId}")->fetch_assoc()['c'] === 0);
    $blocked = false;
    try {
        $model->generatePayslipSelection(PSLIP_BRAND, $runId, $userId, array());
    } catch (Throwable $e) {
        $blocked = strpos($e->getMessage(), 'finalized') !== false;
    }
    p_assert('Official generation is blocked before finalization and payment', $blocked);

    $h->query("UPDATE hrms_payroll_runs SET status='paid', payment_status='paid', locked_at=NOW() WHERE id={$runId}");
    $h->query("UPDATE hrms_payroll_run_items SET status='locked', payment_status='paid' WHERE id={$itemId}");
    $model->savePayslipTemplatePreference(PSLIP_BRAND, 'classic', 'run', $runId, $userId);
    $first = $model->generatePayslipSelection(PSLIP_BRAND, $runId, $userId, array($userId));
    p_assert('Individual generation writes one payslip', (int) $first['generated'] === 1 && (int) $first['failed'] === 0, (string) $first['message']);
    $slip = $h->query("SELECT id, status, html_snapshot, pdf_path, template_key, template_version, document_sha256, generated_by_user_id FROM hrms_payslips WHERE payroll_run_id={$runId}")->fetch_assoc();
    $pdfPath = (string) ($slip['pdf_path'] ?? '');
    $absolute = (new PayrollPayslipDocumentService())->resolve($pdfPath);
    $htmlSnap = (string) ($slip['html_snapshot'] ?? '');
    p_assert('PDF file exists', $absolute !== '' && is_file($absolute) && filesize($absolute) > 500, (string) filesize($absolute));
    p_assert('Snapshot keeps inserted net, not a recalculation', strpos($htmlSnap, '40,200.00') !== false && strpos($htmlSnap, '30,000.00') !== false && strpos($htmlSnap, 'Employer PF') !== false);
    p_assert('Template metadata stored', ($slip['template_key'] ?? '') === 'classic' && ($slip['template_version'] ?? '') === '2' && strlen((string) $slip['document_sha256']) === 64);
    p_assert('Generated status is not released', ($slip['status'] ?? '') === 'generated');
    $denied = false;
    try {
        $model->getReleasedPayslipDetailForEmployee(PSLIP_BRAND, (int) $slip['id'], $userId);
    } catch (Throwable $e) {
        $denied = true;
    }
    p_assert('Unreleased payslip is hidden from the employee', $denied);

    $second = $model->generatePayslipSelection(PSLIP_BRAND, $runId, $userId, array($userId));
    $countAfter = (int) $h->query("SELECT COUNT(*) c FROM hrms_payslips WHERE payroll_run_id={$runId}")->fetch_assoc()['c'];
    $slip2 = $h->query("SELECT pdf_path FROM hrms_payslips WHERE id=" . (int) $slip['id'])->fetch_assoc();
    p_assert('Repeat generation reuses the payslip', (int) $second['reused'] === 1 && (int) $second['generated'] === 0 && $countAfter === 1 && $slip2['pdf_path'] === $pdfPath);

    $released = $model->releasePayslipSelection(PSLIP_BRAND, $runId, $userId, array($userId));
    p_assert('Authorized release updates one row', (int) $released['released'] === 1);
    $own = $model->getReleasedPayslipDetailForEmployee(PSLIP_BRAND, (int) $slip['id'], $userId);
    p_assert('Employee can read own released payslip', (float) ($own['summary']['net_payable'] ?? 0) === 40200.0);
    $otherDenied = false;
    if ($otherId > 0) {
        try {
            $model->getReleasedPayslipDetailForEmployee(PSLIP_BRAND, (int) $slip['id'], $otherId);
        } catch (Throwable $e) {
            $otherDenied = true;
        }
    }
    p_assert('Another employee cannot read it', $otherId > 0 && $otherDenied);
    $brandDenied = false;
    try {
        $model->getPayslipDetail('BR_NOT_THIS_BRAND', (int) $slip['id']);
    } catch (Throwable $e) {
        $brandDenied = true;
    }
    p_assert('Another brand cannot read the payslip', $brandDenied);

    if ($salaryId > 0) {
        $h->query("UPDATE hrms_employee_salary_structures SET monthly_gross=999999.99 WHERE id={$salaryId}");
    }
    $third = $model->generatePayslipSelection(PSLIP_BRAND, $runId, $userId, array($userId));
    $slip3 = $h->query("SELECT html_snapshot, pdf_path, status FROM hrms_payslips WHERE id=" . (int) $slip['id'])->fetch_assoc();
    p_assert('Released payslip is unchanged after a later salary edit', (int) $third['reused'] === 1 && $slip3['html_snapshot'] === $htmlSnap && $slip3['pdf_path'] === $pdfPath && $slip3['status'] === 'released');

    $zip = $model->buildPayslipZip(PSLIP_BRAND, $runId, array($userId));
    $zipOk = is_file($zip['path']) && (int) $zip['added'] === 1;
    if (is_file($zip['path'])) {
        @unlink($zip['path']);
    }
    p_assert('ZIP contains the selected payslip and the temp file is removed', $zipOk && !is_file($zip['path']));

    $page = $model->getPayslipManagementData(PSLIP_BRAND, PSLIP_MONTH, $runId, $userId);
    p_assert('Register counts come from saved rows', (int) ($page['counts']['employees'] ?? 0) === 1 && (int) ($page['counts']['released'] ?? 0) === 1 && (int) ($page['counts']['generated'] ?? 0) === 1);
} catch (Throwable $e) {
    p_assert('Payslip fixture flow', false, $e->getMessage());
} finally {
    if ($salaryId > 0 && $salaryBefore !== null) {
        $stmt = $h->prepare('UPDATE hrms_employee_salary_structures SET monthly_gross=? WHERE id=?');
        $stmt->bind_param('si', $salaryBefore, $salaryId);
        $stmt->execute();
        $stmt->close();
    }
    if ($pdfPath !== '') {
        $abs = (new PayrollPayslipDocumentService())->resolve($pdfPath);
        if ($abs !== '' && is_file($abs)) {
            @unlink($abs);
        }
    }
    if ($runId > 0) {
        $h->query("DELETE FROM hrms_payslips WHERE payroll_run_id={$runId}");
        $h->query("DELETE FROM hrms_payroll_run_item_components WHERE payroll_run_id={$runId}");
        $h->query("DELETE FROM hrms_payroll_run_items WHERE payroll_run_id={$runId}");
        $h->query("DELETE FROM hrms_payroll_audit_logs WHERE payroll_run_id={$runId}");
        $h->query("DELETE FROM hrms_payroll_runs WHERE id={$runId} AND notes='" . PSLIP_MARKER . "'");
    }
    $h->query("DELETE FROM hrms_payroll_runs WHERE notes='" . PSLIP_MARKER . "'");
}

$run15after = $h->query("SELECT status, payment_status, net_payable_total, total_employees FROM hrms_payroll_runs WHERE id=15")->fetch_assoc();
$slips15after = (int) $h->query('SELECT COUNT(*) c FROM hrms_payslips WHERE payroll_run_id=15')->fetch_assoc()['c'];
$left = (int) $h->query("SELECT COUNT(*) c FROM hrms_payroll_runs WHERE notes='" . PSLIP_MARKER . "'")->fetch_assoc()['c'];
p_assert('September run 15 was not modified', $run15before == $run15after && $slips15before === $slips15after, json_encode($run15after));
p_assert('Disposable payroll run removed', $left === 0);

file_put_contents(__DIR__ . '/hrms_payslip_management_results.json', json_encode(array(
    'pass' => $pass,
    'fail' => $fail,
    'results' => $results,
    'run15' => $run15after,
), JSON_PRETTY_PRINT));
echo "PASS={$pass} FAIL={$fail}" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
