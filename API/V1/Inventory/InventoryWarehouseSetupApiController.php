<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryWarehousePutawayModel;
use App\Models\Inventory\InventoryWarehouseSetupModel;

class InventoryWarehouseSetupApiController extends InventoryBaseController
{
    protected function model(): InventoryWarehouseSetupModel
    {
        return new InventoryWarehouseSetupModel();
    }

    protected function payload(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    protected function requireView()
    {
        return $this->requireInventoryPermission(
            array('inventory.masters.view', 'inventory.warehouse_location.manage'),
            'Warehouse Setup access is required.'
        );
    }

    protected function requireManage()
    {
        return $this->requireInventoryPermission(
            'inventory.warehouse_location.manage',
            'Warehouse Setup management permission is required.'
        );
    }

    public function workspace()
    {
        $error = $this->requireView();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->workspace($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function warehouse($id = 0)
    {
        $error = $this->requireView();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->warehouseDetail($this->getInventoryContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function saveWarehouse()
    {
        $error = $this->requireManage();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->saveWarehouse($this->getInventoryContext(), $this->payload()), 'Warehouse setup saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function toggleWarehouse()
    {
        $error = $this->requireManage();
        if ($error) return $error;
        try {
            $payload = $this->payload();
            $result = $this->model()->toggleWarehouse(
                $this->getInventoryContext(),
                (int) ($payload['id'] ?? 0)
            );
            return $this->inventoryJsonSuccess($result, 'Warehouse status updated.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function saveLocation()
    {
        $error = $this->requireManage();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->saveLocation($this->getInventoryContext(), $this->payload()), 'Warehouse location saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function toggleLocation()
    {
        $error = $this->requireManage();
        if ($error) return $error;
        try {
            $payload = $this->payload();
            $result = (new InventoryWarehousePutawayModel())->toggleLocation($this->getInventoryContext(), (int) ($payload['id'] ?? 0));
            return $this->inventoryJsonSuccess($result, 'Location status updated.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

}
