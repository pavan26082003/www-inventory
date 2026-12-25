<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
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

        try {
            return $this->inventoryJsonSuccess($this->model()->getStockLedgerRows($this->getInventoryContext(), $this->filters()));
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
