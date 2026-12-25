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
            $month = $this->request->getGet('month') ?: date('Y-m-01');
            $data = $this->payrollModel->getPayrollOverview($brandId, $month);

            return $this->renderHrmsPartial('payroll-overview', $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load Payroll Overview.', $e, 500);
        }
    }

    public function salary_structure()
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
            $data = $this->payrollModel->getSalaryStructurePageData($brandId);

            return $this->renderHrmsPartial('salary-structure', $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load Salary Structure.', $e, 500);
        }
    }

    public function process_payroll()
    {
        // added this for role and permission //start
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }

        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $brandId = $this->getHrmsBrandId();
            $month = $this->request->getGet('month') ?: date('Y-m-01');
            $data = $this->payrollModel->getProcessPayrollPageData($brandId, $month);

            // Process Payroll is now the single operational payroll workspace.
            // Reuse the existing review/read contracts without changing the
            // payroll calculation, lock, Finance, or payment state machine.
            $runId = (int) (($data['run']['id'] ?? 0));
            $reviewFilters = array('payroll_month' => $month);
            if ($runId > 0) {
                $reviewFilters['run_id'] = $runId;
            }
            $data['review'] = $this->payrollModel->getPayrollReviewPageData($brandId, $reviewFilters);
            $data['payroll_endpoints'] = $this->payrollReviewEndpoints();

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
            $data = $this->payrollModel->getPayrollRecordsPageData($brandId);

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

        // added this for role and permission //start
        $permissionError = $this->requireHrmsPermission('payroll', 'process');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $id = $this->payrollModel->saveEmployeeSalaryStructure($brandId, $this->request->getPost(), $actorId);

            return $this->hrmsJsonSuccess(['id' => $id], 'Salary structure saved.');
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
            $month = $this->request->getPost('month') ?: date('Y-m-01');
            $runId = $this->payrollModel->generatePayrollDraft($brandId, $month, $actorId);
            $data = $this->payrollModel->getProcessPayrollPageData($brandId, $month);

            return $this->hrmsJsonSuccess(['run_id' => $runId, 'page' => $data], 'Payroll draft generated.');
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
        }, 'Payroll locked.');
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
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $runId = (int) $this->request->getPost('run_id');
            $count = $this->payrollModel->generatePayslips($brandId, $runId, $actorId);

            return $this->hrmsJsonSuccess(['count' => $count], $count . ' payslips generated.');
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
            $count = $this->payrollModel->releasePayslips($brandId, $runId, $actorId);

            return $this->hrmsJsonSuccess(['count' => $count], $count . ' payslips released.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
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
