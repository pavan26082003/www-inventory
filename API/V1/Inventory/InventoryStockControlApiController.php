<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryStockAuditModel;
use App\Models\Inventory\InventoryStockControlModel;

class InventoryStockControlApiController extends InventoryBaseController
{
    protected function model(): InventoryStockControlModel
    {
        return new InventoryStockControlModel();
    }

    protected function requireInventoryAccess()
    {
        $context = $this->getInventoryContext();

        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('You do not have access to Inventory.', 403);
        }

        return null;
    }

    protected function filters(): array
    {
        return array(
            'search' => (string) $this->request->getGet('search'),
            'warehouse_id' => (int) ($this->request->getGet('warehouse_id') ?: 0),
            'location_id' => (int) ($this->request->getGet('location_id') ?: 0),
            'category_id' => (int) ($this->request->getGet('category_id') ?: 0),
            'item_id' => (int) ($this->request->getGet('item_id') ?: 0),
            'movement_type' => (string) $this->request->getGet('movement_type'),
            'date_from' => (string) $this->request->getGet('date_from'),
            'date_to' => (string) $this->request->getGet('date_to'),
            'branch_scope' => strtolower(trim((string) $this->request->getGet('branch_scope'))) === 'authorized' ? 'authorized' : '',
        );
    }

    public function bootstrap()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getBootstrap($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function summary()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $perm = $this->requireInventoryPermission(array('inventory.stock.view', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getSummary($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function dropdowns()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getDropdowns($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function warehouseStock()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $perm = $this->requireInventoryPermission(array('inventory.stock.view', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getWarehouseStockRows($this->getInventoryContext(), $this->filters()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function stockLedger()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $perm = $this->requireInventoryPermission(array('inventory.stock.view', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            $context = $this->getInventoryContext();
            $filters = $this->filters();
            if (($filters['branch_scope'] ?? '') === 'authorized') {
                $context['branch_scope'] = 'authorized';
                $context['authorized_branch_ids'] = $this->authorizedInventoryBranchIds($context);
            }
            return $this->inventoryJsonSuccess($this->model()->getStockLedgerRows($context, $filters));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function stockIn()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $perm = $this->requireInventoryPermission(array('inventory.stock.stock_in', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getStockInRows($this->getInventoryContext(), $this->filters()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function stockOut()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $perm = $this->requireInventoryPermission(array('inventory.stock.stock_out', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getStockOutRows($this->getInventoryContext(), $this->filters()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function stockTransfer()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getStockTransferRows($this->getInventoryContext(), $this->filters()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function stockAdjustment()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getStockAdjustmentRows($this->getInventoryContext(), $this->filters()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveStockIn()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $perm = $this->requireInventoryPermission(array('inventory.stock.stock_in', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->saveStockIn($this->getInventoryContext(), $this->inputData()), 'Stock in posted successfully.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function saveStockOut()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $perm = $this->requireInventoryPermission(array('inventory.stock.stock_out', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->saveStockOut($this->getInventoryContext(), $this->inputData()), 'Stock out posted successfully.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function saveStockTransfer()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $perm = $this->requireInventoryPermission(array('inventory.stock.transfer', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->saveStockTransfer($this->getInventoryContext(), $this->inputData()), 'Stock transfer posted successfully.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function saveStockAdjustment()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $perm = $this->requireInventoryPermission(array('inventory.stock.adjust', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->saveStockAdjustment($this->getInventoryContext(), $this->inputData()), 'Stock adjustment posted successfully.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }


    public function physicalStockCount()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getPhysicalStockCountRows($this->getInventoryContext(), $this->filters()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function savePhysicalStockCount()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $perm = $this->requireInventoryPermission(array('inventory.stock.count', 'inventory.*'));
        if ($perm) {
            return $perm;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->savePhysicalStockCount($this->getInventoryContext(), $this->inputData()), 'Physical stock count posted successfully.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function stockAudits()
    {
        $error = $this->auditRead();
        if ($error) {
            return $error;
        }
        try {
            return $this->inventoryJsonSuccess((new InventoryStockAuditModel())->listAudits($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function stockAudit($id = 0)
    {
        $error = $this->auditRead();
        if ($error) {
            return $error;
        }
        try {
            return $this->inventoryJsonSuccess((new InventoryStockAuditModel())->showAudit($this->getInventoryContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function openStockAudit()
    {
        $error = $this->auditRead();
        if ($error) {
            return $error;
        }
        try {
            return $this->inventoryJsonSuccess((new InventoryStockAuditModel())->openAudit($this->getInventoryContext(), $this->inputData()), 'Stock audit opened. System quantities are frozen.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function saveStockAuditCounts()
    {
        $error = $this->auditCount();
        if ($error) {
            return $error;
        }
        try {
            return $this->inventoryJsonSuccess((new InventoryStockAuditModel())->saveCounts($this->getInventoryContext(), $this->inputData()), 'Counted quantities saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function submitStockAudit()
    {
        $error = $this->auditCount();
        if ($error) {
            return $error;
        }
        try {
            return $this->inventoryJsonSuccess((new InventoryStockAuditModel())->submitAudit($this->getInventoryContext(), $this->inputData()), 'Audit submitted for review.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function postStockAudit()
    {
        $error = $this->auditPost();
        if ($error) {
            return $error;
        }
        try {
            $result = (new InventoryStockAuditModel())->postAudit($this->getInventoryContext(), $this->inputData());
            $message = empty($result['failures']) ? 'Audit variances posted.' : 'Some variances could not be posted.';
            return $this->inventoryJsonSuccess($result, $message);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function cancelStockAudit()
    {
        $error = $this->auditPost();
        if ($error) {
            return $error;
        }
        try {
            return $this->inventoryJsonSuccess((new InventoryStockAuditModel())->cancelAudit($this->getInventoryContext(), $this->inputData()), 'Stock audit cancelled.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    protected function auditRead()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        return $this->requireInventoryPermission(array('inventory.stock.count', 'inventory.*'));
    }

    protected function auditCount()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        if ($this->hasInventoryPermission(array('inventory.stock.approve_adjustment', 'inventory.*'))) {
            return $this->inventoryJsonError('Managers review stock audits. An operator saves and submits the count.', 403);
        }
        return $this->requireInventoryPermission(array('inventory.stock.count', 'inventory.*'));
    }

    protected function auditPost()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        return $this->requireInventoryPermission(array('inventory.stock.approve_adjustment', 'inventory.*'));
    }

    protected function inputData(): array
    {
        $json = $this->request->getJSON(true);

        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();

        return is_array($post) ? $post : array();
    }


}
