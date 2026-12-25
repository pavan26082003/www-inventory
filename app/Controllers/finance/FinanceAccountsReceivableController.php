<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceAccountsReceivableModel;

/**
 * FinanceAccountsReceivableController
 * DB API for Accounts Receivable page.
 * PHP 7.4.33 compatible.
 */
class FinanceAccountsReceivableController extends Finance_BaseController
{
    private $accountsReceivableModel;

    public function __construct()
    {
        parent::__construct();
        $this->accountsReceivableModel = new FinanceAccountsReceivableModel();
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounts-receivable', 'view');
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
            'priority' => (string) $this->request->getGet('priority'),
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'page' => (int) $this->request->getGet('page'),
            'per_page' => (int) $this->request->getGet('per_page'),
            'detail_key' => (string) $this->request->getGet('detail_key'),
        );

        try {
            $data = $this->accountsReceivableModel->getPageData($companyId, $filters);
            return $this->financeJsonSuccess($data, 'Accounts Receivable data loaded from database.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance AR data failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load Accounts Receivable data: ' . $e->getMessage(), 500);
        }
    }

    public function save($tab = 'so')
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
        $permissionCheck = $this->requireFinancePermission('accounts-receivable', $id > 0 ? 'edit' : 'create');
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
            $result = $this->accountsReceivableModel->saveRecord($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to save Accounts Receivable record.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Accounts Receivable record saved.'));
        } catch (\Throwable $e) {
            log_message('error', 'Finance AR save failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to save Accounts Receivable record: ' . $e->getMessage(), 500);
        }
    }

    public function delete($tab = 'so', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounts-receivable', 'delete');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = (int) $this->request->getPost('company_id');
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
            $result = $this->accountsReceivableModel->deleteRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to delete record.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, 'Accounts Receivable record deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance AR delete failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to delete Accounts Receivable record: ' . $e->getMessage(), 500);
        }
    }

    public function duplicate($tab = 'so', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounts-receivable', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = (int) $this->request->getPost('company_id');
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
            $result = $this->accountsReceivableModel->duplicateRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to duplicate record.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, 'Accounts Receivable record duplicated.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance AR duplicate failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to duplicate Accounts Receivable record: ' . $e->getMessage(), 500);
        }
    }

    public function import($tab = 'so')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounts-receivable', 'create');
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
            $result = $this->accountsReceivableModel->importRecords($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to import records.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, 'Accounts Receivable records imported.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance AR import failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to import Accounts Receivable records: ' . $e->getMessage(), 500);
        }
    }
}
