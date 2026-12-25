<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceTaxManagementModel;

/**
 * FinanceTaxManagementController
 * DB API for the Tax Management page.
 * PHP 7.4.33 compatible.
 */
class FinanceTaxManagementController extends Finance_BaseController
{
    private $taxModel;

    public function __construct()
    {
        parent::__construct();
        $this->taxModel = new FinanceTaxManagementModel();
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('tax-management', 'view');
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
            'tax_type' => (string) $this->request->getGet('tax_type'),
            'period' => (string) $this->request->getGet('period'),
            'status' => (string) $this->request->getGet('status'),
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'page' => (int) $this->request->getGet('page'),
            'per_page' => (int) $this->request->getGet('per_page'),
            'detail_key' => (string) $this->request->getGet('detail_key'),
        );

        try {
            $data = $this->taxModel->getPageData($companyId, $filters);
            return $this->financeJsonSuccess($data, 'Tax Management data loaded from database.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Tax Management data failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load Tax Management data: ' . $e->getMessage(), 500);
        }
    }

    public function save($tab = 'gstInput')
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
        $permissionCheck = $this->requireFinancePermission('tax-management', $id > 0 ? 'edit' : 'create');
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
            $result = $this->taxModel->saveRecord($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to save Tax Management record.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Tax Management record saved.'));
        } catch (\Throwable $e) {
            log_message('error', 'Finance Tax Management save failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to save Tax Management record: ' . $e->getMessage(), 500);
        }
    }

    public function delete($tab = 'gstInput', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('tax-management', 'delete');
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
            $result = $this->taxModel->deleteRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to delete Tax Management record.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, 'Tax Management record deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Tax Management delete failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to delete Tax Management record: ' . $e->getMessage(), 500);
        }
    }

    public function duplicate($tab = 'gstInput', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('tax-management', 'create');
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
            $result = $this->taxModel->duplicateRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to duplicate Tax Management record.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, 'Tax Management record duplicated.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Tax Management duplicate failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to duplicate Tax Management record: ' . $e->getMessage(), 500);
        }
    }

    public function import($tab = 'gstInput')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('tax-management', 'create');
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
            $result = $this->taxModel->importRecords($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to import Tax Management records.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, 'Tax Management records imported.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Tax Management import failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to import Tax Management records: ' . $e->getMessage(), 500);
        }
    }
}
