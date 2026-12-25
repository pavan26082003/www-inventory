<?php

namespace App\Controllers\finance;

use App\Models\finance\FinancePayrollFinanceModel;

/**
 * FinancePayrollFinanceController
 * DB API for Payroll Finance.
 * PHP 7.4.33 compatible.
 */
class FinancePayrollFinanceController extends Finance_BaseController
{
    private $payrollModel;

    public function __construct()
    {
        parent::__construct();
        $this->payrollModel = new FinancePayrollFinanceModel();
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('payroll-finance', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        $filters = array(
            'tab' => (string) $this->request->getGet('tab'),
            'search' => (string) $this->request->getGet('search'),
            'branch' => (string) $this->request->getGet('branch'),
            'month' => (string) $this->request->getGet('month'),
            'period' => (string) $this->request->getGet('period'),
            'status' => (string) $this->request->getGet('status'),
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'page' => (int) $this->request->getGet('page'),
            'per_page' => (int) $this->request->getGet('per_page'),
            'detail_key' => (string) $this->request->getGet('detail_key'),
        );

        try {
            try {
                $sync = new \App\Services\finance\FinanceVoucherModuleSyncService();
                $backfill = $sync->backfillModuleFromVouchers($companyId, 'payroll', 80, $this->getFinanceUserId());
            } catch (\Throwable $syncErr) {
                log_message('error', 'Payroll voucher backfill failed: ' . $syncErr->getMessage());
                $backfill = array('success' => false, 'message' => $syncErr->getMessage());
            }

            $data = $this->payrollModel->getPageData($companyId, $filters);
            $data['voucher_sync'] = $backfill;
            return $this->financeJsonSuccess($data, 'Payroll Finance data loaded from database.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Payroll Finance data failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load Payroll Finance data: ' . $e->getMessage(), 500);
        }
    }

    public function save($tab = 'salary')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $id = (int) ($payload['id'] ?? 0);
        $permissionCheck = $this->requireFinancePermission('payroll-finance', $id > 0 ? 'edit' : 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->payrollModel->saveRecord($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to save Payroll Finance record.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Payroll Finance record saved.'));
        } catch (\Throwable $e) {
            log_message('error', 'Finance Payroll Finance save failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to save Payroll Finance record: ' . $e->getMessage(), 500);
        }
    }

    public function delete($tab = 'salary', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('payroll-finance', 'delete');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->payrollModel->deleteRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to delete Payroll Finance record.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, 'Payroll Finance record deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Payroll Finance delete failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to delete Payroll Finance record: ' . $e->getMessage(), 500);
        }
    }

    public function duplicate($tab = 'salary', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('payroll-finance', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->payrollModel->duplicateRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to duplicate Payroll Finance record.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, 'Payroll Finance record duplicated.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Payroll Finance duplicate failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to duplicate Payroll Finance record: ' . $e->getMessage(), 500);
        }
    }

    public function import($tab = 'salary')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('payroll-finance', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->payrollModel->importRecords($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to import Payroll Finance records.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, 'Payroll Finance records imported.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Payroll Finance import failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to import Payroll Finance records: ' . $e->getMessage(), 500);
        }
    }
}
