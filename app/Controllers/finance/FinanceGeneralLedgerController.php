<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceGeneralLedgerModel;

/**
 * FinanceGeneralLedgerController
 * DB API for the General Ledger page.
 *
 * Important: controllers/models are inside app/Controllers/finance and app/Models/finance,
 * so namespace must be App\Controllers\finance / App\Models\finance.
 *
 * PHP 7.4.33 compatible.
 */
class FinanceGeneralLedgerController extends Finance_BaseController
{
    private FinanceGeneralLedgerModel $generalLedgerModel;

    public function __construct()
    {
        parent::__construct();
        $this->generalLedgerModel = new FinanceGeneralLedgerModel();
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('general-ledger', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = $this->resolveRequestCompanyId();
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        $period = strtolower(trim((string) $this->request->getGet('period')));
        if ($period === '') {
            $period = 'all';
        }

        $filters = array(
            'company_id' => $companyId,
            'tab' => (string) $this->request->getGet('tab'),
            'search' => (string) $this->request->getGet('search'),
            'branch_id' => (int) $this->request->getGet('branch_id'),
            'period' => $period,
            'status' => (string) $this->request->getGet('status'),
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'page' => (int) $this->request->getGet('page'),
            'per_page' => (int) $this->request->getGet('per_page'),
            'detail_key' => (string) $this->request->getGet('detail_key'),
            'voucher_id' => (int) $this->request->getGet('voucher_id'),
            'account_group' => (string) $this->request->getGet('account_group'),
            'fiscal_year' => \App\Services\finance\FinancePeriodLockService::canonicalFiscalYear((string) $this->request->getGet('fiscal_year')),
        );

        try {
            $data = $this->generalLedgerModel->getPageData($companyId, $filters);
            return $this->financeJsonSuccess($data, 'General Ledger data loaded from database.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL data failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load General Ledger data: ' . $e->getMessage(), 500);
        }
    }

    public function recordDetail()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('general-ledger', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = $this->resolveRequestCompanyId();
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        $tab = (string) $this->request->getGet('tab');
        $id = (int) $this->request->getGet('id');

        try {
            $result = $this->generalLedgerModel->getRecordDetail($companyId, $tab, $id);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Record detail not found.'), 404, $result);
            }

            return $this->financeJsonSuccess($result['detail'] ?? array(), 'Record detail loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL record detail failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load record detail: ' . $e->getMessage(), 500);
        }
    }

    public function save($tab = 'chart')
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

        $isEdit = !empty($payload['id']) || !empty($payload['_id']);
        $permissionCheck = $this->requireFinancePermission('general-ledger', $isEdit ? 'edit' : 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = $this->resolveRequestCompanyId($payload);
        $userId = $this->getFinanceUserId();

        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        $result = $this->generalLedgerModel->saveRecord($companyId, $userId, (string) $tab, $payload);

        if (empty($result['success'])) {
            return $this->financeJsonError((string) ($result['message'] ?? 'Unable to save General Ledger record.'), 422, $result);
        }

        return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'General Ledger record saved.'));
    }

    public function syncLedger()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('general-ledger', 'edit');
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

        $companyId = $this->resolveRequestCompanyId($payload);
        $userId = $this->getFinanceUserId();

        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->generalLedgerModel->syncMissingLedgerEntries($companyId, $userId);
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Ledger sync completed.'));
        } catch (\Throwable $e) {
            log_message('error', 'Finance GL sync failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to sync vouchers to ledger: ' . $e->getMessage(), 500);
        }
    }

    public function delete($tab = 'chart', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('general-ledger', 'delete');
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

        $companyId = $this->resolveRequestCompanyId($payload);
        $userId = $this->getFinanceUserId();

        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        $result = $this->generalLedgerModel->deleteRecord($companyId, $userId, (string) $tab, (int) $id);

        if (empty($result['success'])) {
            return $this->financeJsonError((string) ($result['message'] ?? 'Unable to delete General Ledger record.'), 422, $result);
        }

        return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'General Ledger record deleted.'));
    }

    public function duplicate($tab = 'chart', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('general-ledger', 'create');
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

        $companyId = $this->resolveRequestCompanyId($payload);
        $userId = $this->getFinanceUserId();

        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        $result = $this->generalLedgerModel->duplicateRecord($companyId, $userId, (string) $tab, (int) $id);

        if (empty($result['success'])) {
            return $this->financeJsonError((string) ($result['message'] ?? 'Unable to duplicate General Ledger record.'), 422, $result);
        }

        return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'General Ledger record duplicated.'));
    }

    public function import($tab = 'chart')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('general-ledger', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = array();
        }

        $rows = array();
        if (isset($payload['rows']) && is_array($payload['rows'])) {
            $rows = $payload['rows'];
        }

        if (empty($rows)) {
            return $this->financeJsonError('No import rows were received.', 422);
        }

        $companyId = $this->resolveRequestCompanyId($payload);
        $userId = $this->getFinanceUserId();

        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        $result = $this->generalLedgerModel->importRows($companyId, $userId, (string) $tab, $rows);

        if (empty($result['success'])) {
            return $this->financeJsonError((string) ($result['message'] ?? 'Import failed.'), 422, $result);
        }

        return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Import completed.'));
    }

    /**
     * The view sends selected company_id. The old controller ignored it and always used
     * the session company, so records saved under another company could never display.
     */
    private function resolveRequestCompanyId(array $payload = array()): int
    {
        $sessionCompanyId = (int) $this->getFinanceCompanyId();
        $requestedCompanyId = 0;

        if (isset($payload['company_id'])) {
            $requestedCompanyId = (int) $payload['company_id'];
        } elseif (isset($payload['_company_id'])) {
            $requestedCompanyId = (int) $payload['_company_id'];
        } else {
            $requestedCompanyId = (int) $this->request->getGetPost('company_id');
        }

        if ($requestedCompanyId > 0) {
            return $requestedCompanyId;
        }

        return $sessionCompanyId;
    }
}
