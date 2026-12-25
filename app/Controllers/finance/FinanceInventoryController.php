<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceInventoryModel;

/**
 * FinanceInventoryController
 * DB API for the Inventory Finance page.
 * PHP 7.4.33 compatible.
 */
class FinanceInventoryController extends Finance_BaseController
{
    private $inventoryModel;

    public function __construct()
    {
        parent::__construct();
        $this->inventoryModel = new FinanceInventoryModel();
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('inventory', 'view');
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
            'warehouse' => (string) $this->request->getGet('warehouse'),
            'category' => (string) $this->request->getGet('category'),
            'period' => (string) $this->request->getGet('period'),
            'status' => (string) $this->request->getGet('status'),
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'page' => (int) $this->request->getGet('page'),
            'per_page' => (int) $this->request->getGet('per_page'),
            'detail_key' => (string) $this->request->getGet('detail_key'),
        );

        try {
            // Pull latest posted inventory-related vouchers into finance_inv_* so the page is live.
            try {
                $sync = new \App\Services\finance\FinanceVoucherModuleSyncService();
                $backfill = $sync->backfillModuleFromVouchers($companyId, 'inventory', 80, $this->getFinanceUserId());
            } catch (\Throwable $syncErr) {
                log_message('error', 'Inventory voucher backfill failed: ' . $syncErr->getMessage());
                $backfill = array('success' => false, 'message' => $syncErr->getMessage());
            }

            // Mirror live Inventory module stock into Finance registers when inventory_db is reachable.
            $moduleBackfill = null;
            $caps = null;
            try {
                $caps = (new \App\Services\finance\FinanceHybridCapabilityService())->resolve($companyId);
            } catch (\Throwable $capErr) {
                $caps = null;
            }
            try {
                $invSync = new \App\Services\finance\FinanceInventoryModuleSyncService();
                $brandId = is_array($caps) ? (int) ($caps['brand_id'] ?? $companyId) : $companyId;
                $moduleBackfill = $invSync->backfillFromInventoryModule(
                    $companyId,
                    $this->getFinanceUserId(),
                    $brandId,
                    100
                );
            } catch (\Throwable $modErr) {
                log_message('error', 'Inventory module backfill failed: ' . $modErr->getMessage());
                $moduleBackfill = array('success' => false, 'message' => $modErr->getMessage());
            }

            $data = $this->inventoryModel->getPageData($companyId, $filters);
            $data['voucher_sync'] = $backfill;
            $data['inventory_module_sync'] = $moduleBackfill;
            $data['hybrid'] = isset($caps) && is_array($caps) ? $caps : null;
            return $this->financeJsonSuccess($data, 'Inventory Finance data loaded from database.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Inventory data failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load Inventory Finance data: ' . $e->getMessage(), 500);
        }
    }

    public function save($tab = 'valuation')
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
        $permissionCheck = $this->requireFinancePermission('inventory', $id > 0 ? 'edit' : 'create');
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
            $result = $this->inventoryModel->saveRecord($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to save Inventory Finance record.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Inventory Finance record saved.'));
        } catch (\Throwable $e) {
            log_message('error', 'Finance Inventory save failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to save Inventory Finance record: ' . $e->getMessage(), 500);
        }
    }

    public function delete($tab = 'valuation', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('inventory', 'delete');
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
            $result = $this->inventoryModel->deleteRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to delete Inventory Finance record.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, 'Inventory Finance record deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Inventory delete failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to delete Inventory Finance record: ' . $e->getMessage(), 500);
        }
    }

    public function duplicate($tab = 'valuation', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('inventory', 'create');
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
            $result = $this->inventoryModel->duplicateRecord($companyId, (string) $tab, (int) $id, $this->getFinanceUserId());
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to duplicate Inventory Finance record.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, 'Inventory Finance record duplicated.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Inventory duplicate failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to duplicate Inventory Finance record: ' . $e->getMessage(), 500);
        }
    }

    public function import($tab = 'valuation')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('inventory', 'create');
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
            $result = $this->inventoryModel->importRecords($companyId, $this->getFinanceUserId(), (string) $tab, $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to import Inventory Finance records.'), 400, $result);
            }
            return $this->financeJsonSuccess($result, 'Inventory Finance records imported.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Inventory import failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to import Inventory Finance records: ' . $e->getMessage(), 500);
        }
    }
}
