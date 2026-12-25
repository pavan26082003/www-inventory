<?php
/**
 * Payslip generation smoke tests.
 * Run: php writable/tests/payslip_generation_test.php
 */

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);

require FCPATH . 'system/Test/bootstrap.php';

$results = [];
$pass = 0;
$fail = 0;

function payslip_test_assert(string $name, bool $ok, string $detail = ''): void
{
    global $results, $pass, $fail;
    $results[] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
    if ($ok) {
        $pass++;
        echo "[PASS] {$name}\n";
    } else {
        $fail++;
        echo "[FAIL] {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    }
}

try {
    $model = new \App\Models\HRMS\HRMSPayrollModel();
    payslip_test_assert('HRMSPayrollModel loads', $model instanceof \App\Models\HRMS\HRMSPayrollModel);
    payslip_test_assert('getPayslipDetail method exists', method_exists($model, 'getPayslipDetail'));
    payslip_test_assert('generatePayslips method exists', method_exists($model, 'generatePayslips'));

    $reflection = new ReflectionClass($model);
    $method = $reflection->getMethod('buildPayslipHtmlSnapshot');
    $method->setAccessible(true);

    $html = $method->invoke($model, 1, [
        'payroll_code' => 'PAY-TEST-001',
        'payroll_month' => '2026-06-01',
    ], [
        'id' => 99,
        'display_name_snapshot' => 'Test Employee',
        'employee_code' => 'EMP999',
        'department_name' => 'Engineering',
        'designation_name' => 'Developer',
        'working_days' => 26,
        'payable_days' => 24,
        'present_days' => 24,
        'absent_days' => 2,
        'total_overtime_minutes' => 120,
        'earned_gross' => 50000,
        'employee_deductions_total' => 5000,
        'net_payable' => 45000,
    ], [
        ['component_name' => 'Basic Pay', 'component_type' => 'earning', 'amount' => 30000],
        ['component_name' => 'Employee PF', 'component_type' => 'deduction', 'amount' => 3600],
        ['component_name' => 'Employer PF', 'component_type' => 'employer_contribution', 'amount' => 3600],
    ]);

    payslip_test_assert('Payslip snapshot includes employee name', strpos($html, 'Test Employee') !== false);
    payslip_test_assert('Payslip snapshot includes Earnings section', stripos($html, 'Earnings') !== false);
    payslip_test_assert('Payslip snapshot includes Deductions section', stripos($html, 'Deductions') !== false);
    payslip_test_assert('Payslip snapshot includes Net Payable', stripos($html, 'Net Payable') !== false);
    payslip_test_assert('Payslip snapshot includes Basic Pay line', strpos($html, 'Basic Pay') !== false);

    $routesFile = FCPATH . 'app/Config/HRMS_Routes.php';
    $routesContent = is_file($routesFile) ? (string) file_get_contents($routesFile) : '';
    payslip_test_assert('Route payslip-details registered', strpos($routesContent, 'payslip-details') !== false);

    $recordsView = FCPATH . 'app/Views/Hrms/pages/payroll-records.php';
    $recordsContent = is_file($recordsView) ? (string) file_get_contents($recordsView) : '';
    payslip_test_assert('Payroll Records view has payslip modal', strpos($recordsContent, 'data-payslip-modal') !== false);
    payslip_test_assert('Payroll Records view has payslip click handler', strpos($recordsContent, 'openPayslipDetail') !== false);
} catch (Throwable $e) {
    payslip_test_assert('Test bootstrap', false, $e->getMessage());
}

echo "\nSummary: {$pass} passed, {$fail} failed.\n";
exit($fail > 0 ? 1 : 0);
