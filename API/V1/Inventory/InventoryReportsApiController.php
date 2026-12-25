<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryReportsModel;

class InventoryReportsApiController extends InventoryBaseController
{
    protected function model(): InventoryReportsModel
    {
        return new InventoryReportsModel();
    }

    protected function requireInventoryAccess($needles = null)
    {
        $context = $this->getInventoryContext();

        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('You do not have access to Inventory reports.', 403);
        }

        if ($needles === null) {
            $needles = array('inventory.reports.view', 'inventory.*');
        }

        return $this->requireInventoryPermission($needles);
    }

    protected function filters(): array
    {
        return array(
            'search' => (string) $this->request->getGet('search'),
            'stock_branch_id' => (int) ($this->request->getGet('stock_branch_id') ?: 0),
            'warehouse_id' => (int) ($this->request->getGet('warehouse_id') ?: 0),
            'location_id' => (int) ($this->request->getGet('location_id') ?: 0),
            'category_id' => (int) ($this->request->getGet('category_id') ?: 0),
            'item_id' => (int) ($this->request->getGet('item_id') ?: 0),
            'status' => (string) ($this->request->getGet('status') ?: 'all'),
            'movement_type' => (string) ($this->request->getGet('movement_type') ?: 'all'),
            'reference_type' => (string) ($this->request->getGet('reference_type') ?: 'all'),
            'date_from' => (string) $this->request->getGet('date_from'),
            'date_to' => (string) $this->request->getGet('date_to'),
        );
    }

    public function stockSummary()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getStockSummary($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }


    public function warehouseStockReport()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getWarehouseStockReport($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }



    public function itemMovementReport()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getItemMovementReport($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }




    public function lowStockReport()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getLowStockReport($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function valuationReport()
    {
        $error = $this->requireInventoryAccess(array('inventory.reports.valuation', 'inventory.*'));
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getValuationReport($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function transferReport()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getTransferReport($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function adjustmentReport()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getAdjustmentReport($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function stockLedgerReport()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getStockLedgerReport($this->getInventoryContext(), $this->filters())
            );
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
            return $this->inventoryJsonSuccess(
                $this->model()->getDropdowns($this->getInventoryContext())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }
}
