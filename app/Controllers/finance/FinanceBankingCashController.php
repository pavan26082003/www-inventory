<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceBankingCashModel;

/**
 * FinanceBankingCashController
 * DB API for the Banking & Cash page.
 * PHP 7.4.33 compatible.
 */
class FinanceBankingCashController extends Finance_BaseController
{
    private $bankingCashModel;

    public function __construct()
    {
        parent::__construct();
        $this->bankingCashModel = new FinanceBankingCashModel();
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('banking-cash', 'view');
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
            'branch_id' => (int) $this->request->getGet('branch_id'),
            'period' => (string) $this->request->getGet('period'),
            'status' => (string) $this->request->getGet('status'),
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'page' => (int) $this->request->getGet('page'),
            'per_page' => (int) $this->request->getGet('per_page'),
            'detail_key' => (string) $this->request->getGet('detail_key'),
        );

        try {
            $data = $this->bankingCashModel->getPageData($companyId, $filters);
            return $this->financeJsonSuccess($data, 'Banking & Cash data loaded from database.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Banking Cash data failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load Banking & Cash data: ' . $e->getMessage(), 500);
        }
    }

    public function save($tab = 'cash')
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
        $permissionCheck = $this->requireFinancePermission('banking-cash', $id > 0 ? 'edit' : 'create');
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
            $result = $this->bankingCashModel->saveRecord($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to save Banking & Cash record.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Banking & Cash record saved.'));
        } catch (\Throwable $e) {
            log_message('error', 'Finance Banking Cash save failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to save Banking & Cash record: ' . $e->getMessage(), 500);
        }
    }

    public function delete($tab = 'cash', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('banking-cash', 'delete');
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
            $companyId = (int) $this->request->getGet('company_id');
        }
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->bankingCashModel->deleteRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to delete Banking & Cash record.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, 'Banking & Cash record deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Banking Cash delete failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to delete Banking & Cash record: ' . $e->getMessage(), 500);
        }
    }

    public function duplicate($tab = 'cash', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('banking-cash', 'create');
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
            $companyId = (int) $this->request->getGet('company_id');
        }
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->bankingCashModel->duplicateRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to duplicate Banking & Cash record.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, 'Banking & Cash record duplicated.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Banking Cash duplicate failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to duplicate Banking & Cash record: ' . $e->getMessage(), 500);
        }
    }

    public function import($tab = 'cash')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('banking-cash', 'create');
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
            $result = $this->bankingCashModel->importRecords($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to import Banking & Cash records.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, 'Banking & Cash records imported.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Banking Cash import failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to import Banking & Cash records: ' . $e->getMessage(), 500);
        }
    }

    public function reconcileMatch()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('banking-cash', 'edit');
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

        $companyId = (int) ($payload['company_id'] ?? $this->getFinanceCompanyId());
        try {
            $service = new \App\Services\finance\FinanceBankReconciliationService();
            if (!empty($payload['import_id'])) {
                $data = $service->autoMatchImport($companyId, (int) $payload['import_id']);
            } else {
                $data = $service->manualMatch(
                    $companyId,
                    (int) ($payload['statement_line_id'] ?? 0),
                    (int) ($payload['ledger_entry_id'] ?? 0),
                    $this->getFinanceUserId()
                );
            }
            return $this->financeJsonSuccess($data, (string) ($data['message'] ?? 'Bank lines matched.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function reconcileFinalize($id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('banking-cash', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = (int) ($this->request->getPost('company_id') ?: $this->getFinanceCompanyId());
        try {
            $service = new \App\Services\finance\FinanceBankReconciliationService();
            $data = $service->finalizeReconciliation($companyId, (int) $id, $this->getFinanceUserId());
            return $this->financeJsonSuccess($data, (string) ($data['message'] ?? 'Reconciliation finalized.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function unreconciledReport()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('banking-cash', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = (int) ($this->request->getGet('company_id') ?: $this->getFinanceCompanyId());
        $filters = array(
            'bank_account' => (string) $this->request->getGet('bank_account'),
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
        );

        try {
            $service = new \App\Services\finance\FinanceBankReconciliationService();
            $data = $service->getUnreconciledReport($companyId, $filters);
            return $this->financeJsonSuccess($data, 'Unreconciled bank report loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }
}
