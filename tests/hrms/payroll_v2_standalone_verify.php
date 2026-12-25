<?php

/** Read-only Payroll V2 standalone workflow verification. */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Services\HRMS\Payroll\StandalonePayrollV2Service;

$pass = 0;
$fail = 0;
function pv2Verify(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
    if ($ok) $pass++; else $fail++;
}

try {
    $service = new StandalonePayrollV2Service();
    $october = $service->getPageData(1, '2026-10-01');
    $employees = (array) ($october['v2_employees'] ?? array());
    $withSalary = array_values(array_filter($employees, function (array $row): bool {
        return (int) ($row['salary_structure_id'] ?? 0) > 0;
    }));
    $withoutSalary = array_values(array_filter($employees, function (array $row): bool {
        return (int) ($row['salary_structure_id'] ?? 0) <= 0;
    }));
    $missingBank = array_values(array_filter($employees, function (array $row): bool {
        return (string) ($row['bank_details_status'] ?? 'missing') === 'missing';
    }));

    pv2Verify('October eligible population is canonical', count($employees) === 38, 'employees=' . count($employees));
    pv2Verify('October configured salary count is exact', count($withSalary) === 17, 'configured=' . count($withSalary));
    pv2Verify('October genuinely missing salary count is exact', count($withoutSalary) === 21, 'missing=' . count($withoutSalary));
    pv2Verify('configured salaries carry actual gross', count(array_filter($withSalary, function (array $row): bool { return (float) ($row['salary_monthly_gross'] ?? 0) <= 0; })) === 0);
    $salaryPage = (new \App\Models\HRMS\HRMSPayrollModel())->getSalaryStructurePageData(1);
    pv2Verify('Salary Structure current-month workforce matches Process Payroll',
        (int) ($salaryPage['stats']['active_employees'] ?? 0) === count($employees)
        && (int) ($salaryPage['stats']['assigned_employees'] ?? 0) === count($withSalary)
        && count($salaryPage['needsSetupEmployees'] ?? array()) === count($withoutSalary));
    pv2Verify('readiness payload exposes optional bank status', count($missingBank) >= 0 && count($employees) === count(array_filter($employees, function (array $row): bool { return isset($row['bank_details_status']); })));

    $readyState = $service->state(array(), array(), array(), array(), array(), array(
        'active_employees' => 1,
        'employees_without_salary' => 0,
        'attendance_unresolved_cases' => 0,
        'employees_without_attendance_summary' => 0,
        'attendance_ready_for_payroll' => true,
    ));
    pv2Verify('missing bank is absent from calculation gate', !empty($readyState['can_calculate']));
    $missingSummaryState = $service->state(array(), array(), array(), array(), array(), array(
        'active_employees' => 1,
        'employees_without_salary' => 0,
        'attendance_unresolved_cases' => 0,
        'employees_without_attendance_summary' => 1,
        'attendance_ready_for_payroll' => false,
    ));
    pv2Verify('missing monthly summary blocks draft before backend preparation', empty($missingSummaryState['can_calculate']));

    $draftState = $service->state(array('id' => 99, 'status' => 'calculated', 'payment_status' => 'pending'), array(array('id' => 1, 'payment_status' => 'pending')), array(), array(), array(), array('active_employees' => 1, 'employees_without_salary' => 0, 'attendance_unresolved_cases' => 0));
    pv2Verify('calculated draft unlocks finalization', !empty($draftState['can_finalize']) && ($draftState['primary'] ?? '') === 'finalize');
    $lockedState = $service->state(array('id' => 99, 'status' => 'locked', 'payment_status' => 'pending'), array(array('id' => 1, 'payment_status' => 'pending')), array(), array(), array(), array());
    pv2Verify('locked payroll unlocks payment confirmation', !empty($lockedState['can_pay']) && ($lockedState['primary'] ?? '') === 'payment');
    $paidState = $service->state(array('id' => 99, 'status' => 'paid', 'payment_status' => 'paid'), array(array('id' => 1, 'payment_status' => 'paid')), array(), array(), array(), array());
    pv2Verify('paid payroll unlocks payslip generation', !empty($paidState['can_generate_payslips']) && ($paidState['primary'] ?? '') === 'generate-payslips');
    $generatedState = $service->state(array('id' => 99, 'status' => 'paid', 'payment_status' => 'paid'), array(array('id' => 1, 'payment_status' => 'paid')), array(array('id' => 1, 'status' => 'generated')), array(), array(), array());
    pv2Verify('generated payslips unlock release', !empty($generatedState['can_release_payslips']) && ($generatedState['primary'] ?? '') === 'release-payslips');
    $releasedState = $service->state(array('id' => 99, 'status' => 'paid', 'payment_status' => 'paid'), array(array('id' => 1, 'payment_status' => 'paid')), array(array('id' => 1, 'status' => 'released')), array(), array(), array());
    pv2Verify('released payslip state is terminal', ($releasedState['stage'] ?? '') === 'released' && empty($releasedState['can_release_payslips']));

    $september = $service->getPageData(1, '2026-09-01');
    pv2Verify('Finance/ERP-linked September remains read-only', ($september['v2_state']['stage'] ?? '') === 'legacy' && !empty($september['v2_state']['external']));

    $view = (string) file_get_contents($root . '/app/Views/Hrms/pages/payroll/process-payroll.php');
    $model = (string) file_get_contents($root . '/app/Models/HRMS/HRMSPayrollModel.php');
    $serviceSource = (string) file_get_contents($root . '/app/Services/HRMS/Payroll/StandalonePayrollV2Service.php');
    $reset = (string) file_get_contents($root . '/tests/hrms/payroll_v2_demo_reset.php');
    $fixture = (string) file_get_contents($root . '/tests/hrms/payroll_v2_demo_attendance_fixture.php');
    pv2Verify('Process Payroll exposes all six stages', strpos($view, "'calculate'") !== false && strpos($view, "'download'") !== false && strpos($view, "'finalize'") !== false && strpos($view, "'payment'") !== false && strpos($view, "'generate-payslips'") !== false && strpos($view, "'release-payslips'") !== false);
    pv2Verify('UI labels bank warning as non-blocking', strpos($view, 'does not block calculation') !== false && strpos($view, 'Missing (non-blocking)') !== false);
    pv2Verify('salary setup remains actionable', strpos($view, 'data-pv2-salary-user') !== false && strpos($view, 'Assign salary') !== false && strpos($view, 'href="#salary-structure"') !== false);
    pv2Verify('register uses internal scroll and sticky header', strpos($view, '.pv2-scroll{') !== false && strpos($view, 'position:sticky') !== false);
    pv2Verify('salary lookup uses canonical employee and effective month', strpos($model, 's2.user_id = u.id') !== false && strpos($model, 's2.effective_from <= ?') !== false && strpos($model, 's2.effective_to IS NULL OR s2.effective_to >= ?') !== false);
    pv2Verify('bank does not participate in service readiness gate', strpos($serviceSource, 'bank_details') === false && strpos($serviceSource, '$missingSalary === 0 && $attendanceIssues === 0') !== false);
    pv2Verify('reset requires demo ownership and blocks protected evidence', strpos($reset, 'PAYROLL_V2_DEMO') !== false && strpos($reset, 'protected_financial_evidence') !== false && strpos($reset, 'begin_transaction') !== false);
    pv2Verify('attendance fixture preserves existing rows and elapsed October', strpos($fixture, 'preserved_existing') !== false && strpos($fixture, '$monthEnd > $today') !== false && strpos($fixture, 'PAYROLL_V2_DEMO_FIXTURE') !== false);

    echo 'RESULT pass=' . $pass . ' fail=' . $fail . PHP_EOL;
    exit($fail === 0 ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, 'FAIL runtime bootstrap: ' . get_class($e) . ' ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
