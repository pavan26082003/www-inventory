<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceBudgetControlsModel;

/**
 * FinanceBudgetControlsController
 * DB API for Budget & Controls.
 * PHP 7.4.33 compatible.
 */
class FinanceBudgetControlsController extends Finance_BaseController
{
    private $budgetModel;

    public function __construct()
    {
        parent::__construct();
        $this->budgetModel = new FinanceBudgetControlsModel();
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('budget-controls', 'view');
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
            'department' => (string) $this->request->getGet('department'),
            'period' => (string) $this->request->getGet('period'),
            'status' => (string) $this->request->getGet('status'),
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'page' => (int) $this->request->getGet('page'),
            'per_page' => (int) $this->request->getGet('per_page'),
            'detail_key' => (string) $this->request->getGet('detail_key'),
        );

        try {
            $data = $this->budgetModel->getPageData($companyId, $filters);
            return $this->financeJsonSuccess($data, 'Budget & Controls data loaded from database.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Budget & Controls data failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load Budget & Controls data: ' . $e->getMessage(), 500);
        }
    }

    public function save($tab = 'allotment')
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
        $permissionCheck = $this->requireFinancePermission('budget-controls', $id > 0 ? 'edit' : 'create');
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
            $result = $this->budgetModel->saveRecord($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to save Budget & Controls record.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Budget & Controls record saved.'));
        } catch (\Throwable $e) {
            log_message('error', 'Finance Budget & Controls save failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to save Budget & Controls record: ' . $e->getMessage(), 500);
        }
    }

    public function delete($tab = 'allotment', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('budget-controls', 'delete');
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
            $result = $this->budgetModel->deleteRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to delete Budget & Controls record.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, 'Budget & Controls record deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Budget & Controls delete failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to delete Budget & Controls record: ' . $e->getMessage(), 500);
        }
    }

    public function duplicate($tab = 'allotment', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('budget-controls', 'create');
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
            $result = $this->budgetModel->duplicateRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to duplicate Budget & Controls record.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, 'Budget & Controls record duplicated.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Budget & Controls duplicate failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to duplicate Budget & Controls record: ' . $e->getMessage(), 500);
        }
    }

    public function import($tab = 'allotment')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('budget-controls', 'create');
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
            $result = $this->budgetModel->importRecords($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to import Budget & Controls records.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, 'Budget & Controls records imported.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Budget & Controls import failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to import Budget & Controls records: ' . $e->getMessage(), 500);
        }
    }
}
