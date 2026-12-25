<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSPayrollModel;
use Throwable;

class HRMSPayrollApiController extends HRMSBaseController
{
    protected HRMSPayrollModel $payrollModel;

    public function __construct()
    {
        parent::__construct();
        $this->payrollModel = new HRMSPayrollModel();
    }

    /**
     * Payroll Overview page partial.
     * Uses HRMS_PayrollModel::getPayrollOverview() and the existing HRMS shell partial renderer.
     * PHP 7.4.33 compatible.
     */
    public function payroll_workspace()
    {
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }

        $canViewPayroll = $this->canAccessHrmsModule('payroll', 'view');
        $canProcessPayroll = $this->canAccessHrmsModule('payroll', 'process');
        if (!$canViewPayroll && !$canProcessPayroll) {
            $permissionError = $this->requireHrmsPermission('payroll', 'view');
            if ($permissionError) {
                return $permissionError;
            }
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $section = strtolower(trim((string) $this->request->getGet('payroll_section')));
            // Legacy section names map into the V3 workspace panels.
            $legacyMap = array(
                'overview' => 'workflow',
                'process' => 'workflow',
                'records' => 'history',
                'configuration' => 'workflow',
                'workflow' => 'workflow',
                'history' => 'history',
                'payslips' => 'payslips',
                'settings' => 'workflow',
            );
            $section = isset($legacyMap[$section]) ? $legacyMap[$section] : 'workflow';
            if (!$canProcessPayroll && $section === 'workflow' && $canViewPayroll) {
                $section = 'history';
            }
            if (!$canViewPayroll && $section !== 'workflow') {
                $section = 'workflow';
            }

            $data = array(
                'payrollSection' => $section,
                'canViewPayroll' => $canViewPayroll ? 1 : 0,
                'canProcessPayroll' => $canProcessPayroll ? 1 : 0,
                'payrollEmbedded' => true,
            );

            if ($canProcessPayroll && $section === 'workflow') {
                $service = new \App\Services\HRMS\Payroll\StandalonePayrollV2Service();
                $month = $service->normalizeMonth($this->request->getGet('month'));
                $data = array_merge($data, $service->getPageData($brandId, $month));
                $data['v2_clear_admin'] = $this->isHrmsBrandAdminContext($this->getHrmsContext());
                $data['v2_clear_enabled'] = !empty($data['v2_clear_enabled']) && $data['v2_clear_admin'];
                $data['selectedMonth'] = $month;
            } elseif ($section === 'payslips' && ($canViewPayroll || $canProcessPayroll)) {
                $month = $this->payrollPageMonth($this->request->getGet('month'));
                $runId = (int) $this->request->getGet('run_id');
                $slipData = $this->payrollModel->getPayslipManagementData($brandId, $month, $runId, (int) $this->getHrmsUserId());
                $data['selectedMonth'] = (string) ($slipData['month'] ?? $month);
                $data['v2_month'] = $data['selectedMonth'];
                $data['v2_month_label'] = (string) ($slipData['month_label'] ?? '');
                $data['payslipPage'] = $slipData;
            } else {
                $month = $this->payrollPageMonth($this->request->getGet('month'));
                $data['selectedMonth'] = $month;
                $data['v2_month'] = $month;
                $data['v2_month_label'] = date('F Y', strtotime($month));
                $data['v2_recent_runs'] = $this->payrollModel->getPayrollRuns($brandId, 24);
            }

            return $this->renderHrmsPartial('payroll', $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load Payroll.', $e, 500);
        }
    }

    /**
     * Company-only payroll configuration: never loads individual salary or bank data.
     * Component edits continue to use the existing payroll/process-gated save endpoint.
     */
    public function payroll_company_settings()
    {
        if (($login = $this->requireHrmsLogin()) !== true) {
            return $login;
        }
        $canView = $this->canAccessHrmsModule('payroll', 'view');
        $canProcess = $this->canAccessHrmsModule('payroll', 'process');
        if (!$canView && !$canProcess) {
            return $this->requireHrmsPermission('payroll', 'view');
        }
        try {
            $brandId = $this->getHrmsBrandId();
            $month = $this->payrollPageMonth($this->request->getGet('month'));
            $data = $this->payrollModel->getPayrollCompanySettingsData($brandId, $month);
            $data['canEditPayrollConfig'] = $canProcess;
            return $this->renderHrmsPartial('payroll-company-settings', $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load company payroll settings.', $e, 500);
        }
    }

    public function payroll_overview()
    {
        // added this for role and permission //start
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'view');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $brandId = $this->getHrmsBrandId();
            $month = $this->payrollPageMonth($this->request->getGet('month'));
            $data = $this->payrollModel->getPayrollOverview($brandId, $month);

            return $this->renderHrmsPartial('payroll-overview', $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load Payroll Overview.', $e, 500);
        }
    }

    public function salary_structure()
    {
        // Legacy Payroll salary assignment UI is retired for normal users.
        // Individual compensation is maintained under Employees → Employee Setup.
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        $employeeId = (int) ($this->request->getGet('employee_id') ?: $this->request->getGet('user_id'));
        $target = $employeeId > 0
            ? '#employee-details?employee_id=' . $employeeId
            : '#employees';
        $html = '<section class="erp-page" style="padding:24px;font-family:Outfit,system-ui;color:var(--ems-text)">'
            . '<h2 style="margin:0 0 8px;font-size:18px">Salary assignment moved</h2>'
            . '<p style="margin:0 0 14px;color:var(--ems-muted);font-size:13px;line-height:1.5">'
            . 'Individual employee salary structures are configured in Employees → Employee Details → Employee Setup → Salary Structure. '
            . 'The legacy Payroll salary-assignment screen is no longer part of the monthly Payroll workflow.'
            . '</p>'
            . '<p><a href="' . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . '">Open Employee Setup</a></p>'
            . '<script>try{sessionStorage.setItem("hrms_employee_open_tab","salary");}catch(e){}'
            . 'if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.navigate==="function"){'
            . 'window.HRMS_ADMIN.navigate(' . ($employeeId > 0 ? '"employee-details",{employee_id:"' . $employeeId . '"}' : '"employees"') . ');'
            . '}</script></section>';

        return $this->response->setStatusCode(200)->setBody($html);
    }

    /** Canonical Process Payroll page: standalone-first V2. */
    public function process_payroll()
    {
        if (($login = $this->requireHrmsLogin()) !== true) return $login;
        if ($blocked = $this->requireHrmsPermission('payroll', 'process')) return $blocked;
        try {
            $service = new \App\Services\HRMS\Payroll\StandalonePayrollV2Service();
            $month = $service->normalizeMonth($this->request->getGet('month'));
            $data = $service->getPageData($this->getHrmsBrandId(), $month);
            $data['v2_clear_admin'] = $this->isHrmsBrandAdminContext($this->getHrmsContext());
            $data['v2_clear_enabled'] = !empty($data['v2_clear_enabled']) && $data['v2_clear_admin'];
            return $this->renderHrmsPartial('process-payroll', $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load Process Payroll.', $e, 500);
        }
    }

    public function payroll_records()
    {
        // added this for role and permission //start
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'view');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $brandId = $this->getHrmsBrandId();
            $data = $this->payrollModel->getPayrollRecordsPageData($brandId, (int) $this->request->getGet('run_id'));

            return $this->renderHrmsPartial('payroll-records', $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load Payroll Records.', $e, 500);
        }
    }

    public function save_salary_structure()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $canSaveSalary = $this->canAccessHrmsModule('payroll', 'process')
            || \App\Services\HRMS\Employees\EmployeePermissionResolver::can($this->getHrmsPermissions(), 'salary.manage');
        if (!$canSaveSalary) {
            return $this->hrmsJsonError('You do not have permission to manage salary structure.', 403);
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $id = $this->payrollModel->saveEmployeeSalaryStructure($brandId, $this->request->getPost(), $actorId);

            return $this->hrmsJsonSuccess(['id' => $id], 'Salary structure saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }


    public function save_component_definition()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $component = $this->payrollModel->savePayrollComponentDefinition($brandId, $this->request->getPost(), $actorId);

            return $this->hrmsJsonSuccess(['component' => $component], 'Payroll component saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function apply_company_component()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->requireHrmsPermission('payroll', 'process')) return $blocked;
        try {
            $brandId = $this->getHrmsBrandId();
            $month = $this->payrollPageMonth($this->request->getPost('month'));
            if ((string) $this->request->getPost('confirm') !== 'yes') {
                return $this->hrmsJsonError('Explicit confirmation is required.', 400);
            }
            $result = $this->payrollModel->applyCompanyPayrollComponent(
                $brandId, (int) $this->request->getPost('component_id'), $month, $this->getHrmsUserId()
            );
            return $this->hrmsJsonSuccess($result, 'Monthly payroll inputs applied. Review amounts before generating a draft.');
        } catch (\Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    /**
     * Create or update a controlled monthly payroll adjustment for one employee.
     */
    public function save_payroll_adjustment()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->requireHrmsPermission('payroll', 'process')) {
            return $blocked;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $payload = $this->request->getPost();
            if (!is_array($payload)) {
                $payload = array();
            }
            $payload['payroll_month'] = $this->payrollPageMonth($payload['payroll_month'] ?? ($payload['month'] ?? null));
            $payload['source_module'] = trim((string) ($payload['source_module'] ?? 'payroll')) ?: 'payroll';
            if (empty($payload['status'])) {
                $payload['status'] = 'active';
            }
            $id = $this->payrollModel->upsertPayrollInput($brandId, $payload, $actorId);
            $month = (string) $payload['payroll_month'];
            $adjustments = $this->payrollModel->getPayrollReviewMonthAdjustments($brandId, $month);

            return $this->hrmsJsonSuccess(array(
                'id' => $id,
                'adjustments' => $adjustments,
            ), 'Monthly adjustment saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function generate_draft()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $month = $this->payrollPageMonth($this->request->getPost('month'));
            $runId = $this->payrollModel->generatePayrollDraft($brandId, $month, $actorId);
            $data = $this->payrollModel->getProcessPayrollPageData($brandId, $month);

            return $this->hrmsJsonSuccess(['run_id' => $runId, 'page' => $data], 'Payroll draft generated from the latest Attendance snapshot.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function submit_for_approval()
    {
        return $this->runAction('submit', function ($brandId, $runId, $actorId) {
            return $this->payrollModel->submitPayrollForApproval($brandId, $runId, $actorId);
        }, 'Payroll submitted for approval.');
    }

    public function approve_payroll()
    {
        return $this->runAction('approve', function ($brandId, $runId, $actorId) {
            return $this->payrollModel->approvePayroll($brandId, $runId, $actorId);
        }, 'Payroll approved.');
    }

    public function lock_payroll()
    {
        return $this->runAction('lock', function ($brandId, $runId, $actorId) {
            return $this->payrollModel->lockPayroll($brandId, $runId, $actorId);
        }, 'Payroll finalized.');
    }

    public function mark_payment_done()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $runId = (int) $this->request->getPost('run_id');
            $result = $this->payrollModel->markPayrollPaymentDone($brandId, $runId, $this->request->getPost() ?: array(), $actorId);

            return $this->hrmsJsonSuccess($result, !empty($result['already_paid'])
                ? 'Payroll payment was already marked done.'
                : 'Payroll payment marked done.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function download_register($runId = null)
    {
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $runId = (int) $runId;
            if ($runId <= 0) {
                $runId = (int) $this->request->getGet('run_id');
            }

            $data = $this->payrollModel->getPayrollRegisterExportData($brandId, $runId);
            $run = $data['run'];
            $items = $data['items'];
            $month = date('Y-m', strtotime((string) ($run['payroll_month'] ?? 'now')));
            $status = strtolower((string) ($run['status'] ?? 'draft'));
            $kind = in_array($status, array('locked', 'paid', 'completed'), true) ? 'Final' : 'Draft';
            $filename = 'payroll_register_' . $month . '.csv';

            $stream = fopen('php://temp', 'w+');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, array(
                'Payroll Month', 'Period From', 'Period To', 'Period Label', 'Run Code',
                'Employee Code', 'Employee Name', 'Work Email', 'Branch', 'Town', 'Department', 'Designation',
                'Joining Date', 'Exit Date', 'PF Number', 'UAN', 'ESI Number', 'PAN', 'Work State',
                'Payment Mode', 'Beneficiary Name', 'Bank Name',
                'Bank Branch', 'IFSC', 'Account Type', 'Masked Account', 'Bank Verification',
                'Working Days', 'Present Days', 'Absent Days', 'Leave Days', 'Paid Leave Days', 'Unpaid Leave Days',
                'Half Days', 'Week Off Days', 'Holiday Days', 'Late Days', 'Early Exit Minutes',
                'Work Minutes', 'Payable Days', 'LOP Days', 'Approved OT Minutes', 'Full Day OT Days',
                'Proration Factor',
                'Basic Pay', 'HRA', 'Special Allowance', 'DA', 'Conveyance', 'Medical', 'Other Earnings',
                'Monthly Gross', 'Gross Earnings', 'Bonus', 'Overtime',
                'Employee PF', 'Employee ESI', 'Professional Tax', 'TDS', 'Employee Deductions',
                'Employer PF', 'Employer ESI', 'Employer Contributions',
                'LOP Deduction', 'Late Deduction', 'Net Payable', 'Net Payable In Words',
                'Item Status', 'Payment Status', 'Payment Date', 'Payment Reference'
            ));

            foreach ($items as $item) {
                fputcsv($stream, array(
                    $this->payrollCsvText($item['payroll_month'] ?? ''),
                    $this->payrollCsvText($item['period_from'] ?? ''),
                    $this->payrollCsvText($item['period_to'] ?? ''),
                    $this->payrollCsvText($item['period_label'] ?? ''),
                    $this->payrollCsvText($item['run_code'] ?? ''),
                    $this->payrollCsvText($item['employee_code'] ?? $item['employee_code_snapshot'] ?? ''),
                    $this->payrollCsvText($item['display_name'] ?? $item['display_name_snapshot'] ?? $item['employee_name_snapshot'] ?? ''),
                    $this->payrollCsvText($item['work_email'] ?? ''),
                    $this->payrollCsvText($item['branch_name'] ?? ''),
                    $this->payrollCsvText($item['town'] ?? $item['branch_name'] ?? ''),
                    $this->payrollCsvText($item['department_name'] ?? ''),
                    $this->payrollCsvText($item['designation_name'] ?? ''),
                    $this->payrollCsvText($item['joining_date'] ?? ''),
                    $this->payrollCsvText($item['exit_date'] ?? ''),
                    $this->payrollCsvText($item['pf_number'] ?? ''),
                    $this->payrollCsvText($item['uan'] ?? ''),
                    $this->payrollCsvText($item['esi_number'] ?? ''),
                    $this->payrollCsvText($item['pan'] ?? ''),
                    $this->payrollCsvText($item['work_state'] ?? ''),
                    $this->payrollCsvText($item['payment_mode'] ?? ''),
                    $this->payrollCsvText($item['beneficiary_name'] ?? ''),
                    $this->payrollCsvText($item['bank_name'] ?? ''),
                    $this->payrollCsvText($item['bank_branch_name'] ?? ''),
                    $this->payrollCsvText($item['ifsc_code'] ?? ''),
                    $this->payrollCsvText($item['bank_account_type'] ?? ''),
                    $this->payrollCsvText($item['account_number_masked'] ?? ''),
                    $this->payrollCsvText($item['bank_verification_status'] ?? ''),
                    (string) ($item['working_days'] ?? 0),
                    (string) ($item['present_days'] ?? 0),
                    (string) ($item['absent_days'] ?? 0),
                    (string) ($item['leave_days'] ?? 0),
                    (string) ($item['paid_leave_days'] ?? 0),
                    (string) ($item['unpaid_leave_days'] ?? 0),
                    (string) ($item['half_days'] ?? 0),
                    (string) ($item['week_off_days'] ?? 0),
                    (string) ($item['holiday_days'] ?? 0),
                    (string) ($item['late_days'] ?? 0),
                    (string) ($item['total_early_leave_minutes'] ?? 0),
                    (string) ($item['total_work_minutes'] ?? 0),
                    (string) ($item['payable_days'] ?? 0),
                    (string) ($item['lop_days'] ?? 0),
                    (string) ($item['approved_overtime_minutes'] ?? $item['total_overtime_minutes'] ?? 0),
                    (string) ($item['full_day_overtime_days'] ?? 0),
                    number_format((float) ($item['proration_factor'] ?? 1), 6, '.', ''),
                    number_format((float) ($item['basic_pay'] ?? $item['basic_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['hra_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['special_allowance'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['da_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['conveyance_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['medical_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['other_earnings_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['monthly_gross'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['gross_earnings'] ?? $item['earned_gross'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['bonus_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['overtime_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['employee_pf_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['employee_esi_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['professional_tax_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['tds_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['employee_deduction_total'] ?? $item['employee_deductions_total'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['employer_pf_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['employer_esi_amount'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['employer_contribution_total'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['lop_deduction'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['late_deduction'] ?? 0), 2, '.', ''),
                    number_format((float) ($item['review_payable_input'] ?? $item['net_payable'] ?? 0), 2, '.', ''),
                    $this->payrollCsvText($item['net_payable_words'] ?? ''),
                    $this->payrollCsvText($item['status'] ?? ''),
                    $this->payrollCsvText($item['payment_status'] ?? 'pending'),
                    $this->payrollCsvText($run['payment_date'] ?? ''),
                    $this->payrollCsvText($run['payment_reference'] ?? ''),
                ));
            }

            rewind($stream);
            $csv = stream_get_contents($stream);
            fclose($stream);

            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
                ->setBody($csv);
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to download payroll register.', $e, 400);
        }
    }

    public function complete_demo_payment()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $runId = (int) $this->request->getPost('run_id');
            $mode = trim((string) ($this->request->getPost('demo_mode') ?: 'success'));

            if (!in_array($mode, ['success', 'partial', 'fail'], true)) {
                $mode = 'success';
            }

            $this->payrollModel->completeDemoPayment($brandId, $runId, $mode, $actorId);

            return $this->hrmsJsonSuccess(['run_id' => $runId, 'mode' => $mode], 'Demo payment completed inside HRMS.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function send_mock_erp()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $runId = (int) $this->request->getPost('run_id');
            $mode = trim((string) ($this->request->getPost('simulation_mode') ?: 'success'));

            if (!in_array($mode, ['success', 'partial', 'fail'], true)) {
                $mode = 'success';
            }

            $exportId = $this->payrollModel->sendPayrollToMockErp($brandId, $runId, $mode, $actorId);

            return $this->hrmsJsonSuccess(['export_id' => $exportId], 'Payroll sent to Mock ERP.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function retry_failed_erp()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $exportId = (int) $this->request->getPost('export_id');
            $this->payrollModel->retryFailedErpItems($brandId, $exportId, $actorId);

            return $this->hrmsJsonSuccess(['export_id' => $exportId], 'Failed ERP items retried.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function generate_payslips()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            if (function_exists('set_time_limit')) {
                set_time_limit(120);
            }
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $runId = (int) $this->request->getPost('run_id');
            $userIds = $this->payslipPostedUserIds();
            $replace = (string) $this->request->getPost('replace') === '1';
            $result = $this->payrollModel->generatePayslipSelection($brandId, $runId, $actorId, $userIds, $replace);

            return $this->hrmsJsonSuccess($result, (string) $result['message']);
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function release_payslips()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $runId = (int) $this->request->getPost('run_id');
            $userIds = $this->payslipPostedUserIds();
            $result = $this->payrollModel->releasePayslipSelection($brandId, $runId, $actorId, $userIds);
            if ((int) $result['released'] <= 0) {
                return $this->hrmsJsonError((string) $result['message'], 400);
            }

            return $this->hrmsJsonSuccess($result, (string) $result['message']);
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function save_payslip_template()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }
        try {
            $scope = strtolower(trim((string) $this->request->getPost('scope')));
            if (!in_array($scope, array('company', 'run'), true)) {
                $scope = 'run';
            }
            $template = $this->payrollModel->savePayslipTemplatePreference(
                $this->getHrmsBrandId(),
                (string) $this->request->getPost('template'),
                $scope,
                (int) $this->request->getPost('run_id'),
                (int) $this->getHrmsUserId()
            );
            return $this->hrmsJsonSuccess(array('template' => $template, 'scope' => $scope), 'Payslip template saved. Released payslips keep the file already generated.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function payslip_preview()
    {
        $login = $this->requireHrmsLogin();
        if ($login !== true) {
            return $login;
        }
        $permissionError = $this->requireHrmsPermission('payroll', 'view');
        if ($permissionError) {
            return $permissionError;
        }
        try {
            $preview = $this->payrollModel->previewPayslipDocument(
                $this->getHrmsBrandId(),
                (int) $this->request->getGet('run_id'),
                (int) $this->request->getGet('item_id'),
                (string) $this->request->getGet('template'),
                (int) $this->getHrmsUserId()
            );
            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', 'text/html; charset=UTF-8')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('Cache-Control', 'private, no-store')
                ->setBody($this->payslipHtmlDocument((string) ($preview['title'] ?? 'Payslip'), (string) ($preview['html'] ?? '')));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to preview this payslip.', $e, 400);
        }
    }

    public function payslip_zip($runId = null)
    {
        $login = $this->requireHrmsLogin();
        if ($login !== true) {
            return $login;
        }
        $permissionError = $this->requireHrmsPermission('payroll', 'view');
        if ($permissionError) {
            return $permissionError;
        }
        $zipPath = '';
        try {
            $raw = (string) $this->request->getGet('user_ids');
            $ids = $raw === '' ? array() : preg_split('/[^0-9]+/', $raw);
            $file = $this->payrollModel->buildPayslipZip($this->getHrmsBrandId(), (int) $runId, is_array($ids) ? $ids : array());
            $zipPath = (string) ($file['path'] ?? '');
            $binary = $zipPath !== '' ? @file_get_contents($zipPath) : false;
            if ($binary === false) {
                throw new RuntimeException('Payslip archive could not be read.');
            }
            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', 'application/zip')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $this->safePayslipDownloadName((string) ($file['download_name'] ?? 'Payslips.zip')) . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('Cache-Control', 'private, no-store')
                ->setBody($binary);
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to download payslips.', $e, 400);
        } finally {
            if ($zipPath !== '' && is_file($zipPath)) {
                @unlink($zipPath);
            }
        }
    }


    public function payroll_review_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $data = $this->payrollModel->getPayrollReviewPageData($brandId, $this->payrollReviewRequestPayload());

            return $this->hrmsJsonSuccess($data, 'Payroll review data loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function payroll_review_lock($runId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $runId = (int) $runId;
            if ($runId <= 0) {
                $runId = (int) $this->request->getPost('run_id');
            }

            $this->payrollModel->lockPayroll($brandId, $runId, $actorId);

            return $this->hrmsJsonSuccess(['run_id' => $runId], 'Payroll review locked.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function payroll_review_send_erp($runId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $runId = (int) $runId;
            if ($runId <= 0) {
                $runId = (int) $this->request->getPost('run_id');
            }

            $exportId = $this->payrollModel->sendPayrollToMockErp($brandId, $runId, 'success', $actorId);

            return $this->hrmsJsonSuccess(['run_id' => $runId, 'export_id' => $exportId], 'Payroll payable input sent to ERP.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function payroll_review_send_finance($runId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $runId = (int) $runId;
            if ($runId <= 0) {
                $runId = (int) $this->request->getPost('run_id');
            }

            $result = $this->payrollModel->sendPayrollToFinance($brandId, $runId, $actorId);

            return $this->hrmsJsonSuccess($result, !empty($result['duplicate'])
                ? 'Payroll payment request already exists in Finance.'
                : 'Payroll sent to Finance for payment processing.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function payroll_review_finance_status($runId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $runId = (int) $runId;
            if ($runId <= 0) {
                $runId = (int) ($this->request->getGet('run_id') ?: $this->request->getPost('run_id'));
            }

            $result = $this->payrollModel->pollPayrollFinanceStatus($brandId, $runId);

            return $this->hrmsJsonSuccess($result, 'Finance payroll status refreshed.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function finance_callback()
    {
        $config = config('HrmsFinance');
        $financeConfigured = !empty($config->enabled);
        if (!$financeConfigured) {
            return $this->hrmsJsonError('Finance payroll integration is disabled.', 404);
        }
        $configuredToken = trim((string) ($config->callbackToken ?? ''));
        if ($configuredToken !== '') {
            $token = trim((string) $this->request->getHeaderLine('X-HRMS-Callback-Token'));
            if ($token === '') {
                $token = trim((string) $this->request->getHeaderLine('X-Finance-Api-Key'));
            }
            if ($token === '' || !hash_equals($configuredToken, $token)) {
                return $this->hrmsJsonError('Invalid callback token.', 401);
            }
        }

        $payload = $this->payrollReviewRequestPayload();
        if (empty($payload)) {
            return $this->hrmsJsonError('JSON body is required.', 422);
        }

        try {
            $result = $this->payrollModel->applyFinanceCallback($payload);

            return $this->hrmsJsonSuccess($result, 'Finance callback applied.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function run_details($runId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $runId = (int) $runId;
            $run = $this->payrollModel->getPayrollRunById($brandId, $runId);
            $items = $this->payrollModel->getPayrollRunItems($brandId, $runId, 200);
            $payslips = $this->payrollModel->getPayslips($brandId, $runId, 200);
            $exports = $this->payrollModel->getPayrollErpExports($brandId, $runId);

            $financeExport = $this->payrollModel->getPayrollFinanceExport($brandId, $runId);
            if (!empty($financeExport) && is_array($run)) {
                $run['finance_request_no'] = (string) ($financeExport['finance_request_no'] ?? $financeExport['request_no'] ?? '');
            }

            return $this->hrmsJsonSuccess([
                'run' => $run,
                'items' => $items,
                'payslips' => $payslips,
                'exports' => $exports,
                'finance_export' => $financeExport,
            ], 'Payroll run loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function payslip_details($payslipId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $payslipId = (int) $payslipId;
            $detail = $this->payrollModel->getPayslipDetail($brandId, $payslipId);

            return $this->hrmsJsonSuccess($detail, 'Payslip loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function my_payslip_details($payslipId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        try {
            $detail = $this->payrollModel->getReleasedPayslipDetailForEmployee(
                $this->getHrmsBrandId(),
                (int) $payslipId,
                $this->getHrmsUserId()
            );

            return $this->hrmsJsonSuccess($detail, 'Released payslip loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 404);
        }
    }


    public function my_payslip_view($payslipId = null)
    {
        $login = $this->requireHrmsLogin();
        if ($login !== true) {
            return $login;
        }

        try {
            $detail = $this->payrollModel->getReleasedPayslipDetailForEmployee(
                $this->getHrmsBrandId(),
                (int) $payslipId,
                $this->getHrmsUserId()
            );
            $html = $this->payrollModel->renderPayslipPrintDocument(
                $this->getHrmsBrandId(),
                (int) $payslipId,
                false
            );
            return $this->payslipPrintResponse($html);
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Released payslip was not found.', $e, 404);
        }
    }

    public function my_payslip_download($payslipId = null)
    {
        $login = $this->requireHrmsLogin();
        if ($login !== true) {
            return $login;
        }

        try {
            // Ownership + released-status check MUST happen before document access.
            $this->payrollModel->getReleasedPayslipDetailForEmployee(
                $this->getHrmsBrandId(),
                (int) $payslipId,
                $this->getHrmsUserId()
            );
            $html = $this->payrollModel->renderPayslipPrintDocument($this->getHrmsBrandId(), (int) $payslipId, true);
            return $this->payslipPrintResponse($html);
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to download released payslip.', $e, 404);
        }
    }

    public function payslip_download($payslipId = null)
    {
        $login = $this->requireHrmsLogin();
        if ($login !== true) {
            return $login;
        }
        $permissionError = $this->requireHrmsPermission('payroll', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $html = $this->payrollModel->renderPayslipPrintDocument($this->getHrmsBrandId(), (int) $payslipId, true);
            return $this->payslipPrintResponse($html);
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to download payslip.', $e, 404);
        }
    }

    private function payslipPrintResponse(string $html)
    {
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/html; charset=UTF-8')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($html);
    }

    private function payslipHtmlDocument(string $title, string $snapshot): string
    {
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>' . $safeTitle . '</title>'
            . '<style>body{margin:0;background:#f5f7fa;font-family:Arial,sans-serif}.pay-doc{max-width:860px;margin:28px auto;background:#fff;padding:30px;border:1px solid #dfe3e8}@media(max-width:760px){.pay-doc{margin:0;border:0;padding:18px}}</style>'
            . '</head><body><main class="pay-doc">' . $snapshot . '</main></body></html>';
    }

    private function payslipPostedUserIds(): array
    {
        $raw = $this->request->getPost('user_ids');
        if (is_array($raw)) {
            return $raw;
        }
        $text = trim((string) $raw);
        if ($text === '') {
            return array();
        }
        $parts = preg_split('/[^0-9]+/', $text);
        return is_array($parts) ? $parts : array();
    }

    private function safePayslipDownloadName(string $name): string
    {
        $name = preg_replace('/[^A-Za-z0-9._\-]+/', '_', $name);
        $name = trim((string) $name, '._');
        if ($name === '') {
            $name = 'Payslip.pdf';
        }
        if (strtolower(substr($name, -4)) !== '.pdf') {
            $name .= '.pdf';
        }
        return $name;
    }

    private function payrollCsvText($value): string
    {
        $text = (string) $value;
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@'], true)) {
            return "'" . $text;
        }
        return $text;
    }

    private function payrollPageMonth($value): string
    {
        $month = $this->payrollModel->monthStart((string) $value);
        if ($month > date('Y-m-01')) {
            throw new \RuntimeException('Future payroll months are not available.');
        }

        return $month;
    }

    private function payrollReviewRequestPayload(): array
    {
        $payload = array_merge($this->request->getGet() ?: [], $this->request->getPost() ?: []);

        if (empty($payload)) {
            $raw = $this->request->getBody();
            $json = json_decode((string) $raw, true);
            if (is_array($json)) {
                $payload = $json;
            } 
        }

        return is_array($payload) ? $payload : [];
    }

    private function payrollReviewEndpoints(): array
    {
        return [
            'page' => site_url('hrms/admin/page/process-payroll'),
            'data' => site_url('hrms/admin/payroll/review/data'),
            'lockBase' => site_url('hrms/admin/payroll/review/lock'),
            'sendToErpBase' => site_url('hrms/admin/payroll/review/send-erp'),
            'sendToFinanceBase' => site_url('hrms/admin/payroll/review/send-finance'),
            'financeStatusBase' => site_url('hrms/admin/payroll/review/finance-status'),
            'markPayment' => site_url('hrms/admin/payroll/mark-payment-done'),
            'downloadBase' => site_url('hrms/admin/payroll/register-download'),
        ];
    }

    private function runAction(string $action, callable $callback, string $message)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $runId = (int) $this->request->getPost('run_id');
            $callback($brandId, $runId, $actorId);

            return $this->hrmsJsonSuccess(['run_id' => $runId, 'action' => $action], $message);
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }
}
