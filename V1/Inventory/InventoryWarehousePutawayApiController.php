<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryWarehousePutawayModel;

class InventoryWarehousePutawayApiController extends InventoryBaseController
{
    protected function model(): InventoryWarehousePutawayModel
    {
        return new InventoryWarehousePutawayModel();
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

    protected function filters(): array
    {
        return array(
            'search' => (string) $this->request->getGet('search'),
            'status' => (string) $this->request->getGet('status'),
            'branch_id' => (int) ($this->request->getGet('branch_id') ?: 0),
            'warehouse_id' => (int) ($this->request->getGet('warehouse_id') ?: 0),
            'location_type' => (string) $this->request->getGet('location_type'),
        );
    }

    protected function requireAccess()
    {
        $context = $this->getInventoryContext();
        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('You do not have access to Inventory.', 403);
        }
        return null;
    }

    protected function requirePermission($permissions, string $message)
    {
        $error = $this->requireAccess();
        if ($error) {
            return $error;
        }
        return $this->requireInventoryPermission($permissions, $message);
    }

    public function workspace()
    {
        $error = $this->requirePermission(
            array('inventory.warehouse_location.manage', 'inventory.putaway.view', 'inventory.item_locator.view', 'inventory.masters.view'),
            'You do not have permission to view warehouse storage.'
        );
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->workspace($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function warehouses()
    {
        $error = $this->requirePermission(array('inventory.warehouse_location.manage', 'inventory.masters.view'), 'Warehouse access denied.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess(array('rows' => $this->model()->listWarehouses($this->getInventoryContext())));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveWarehouse()
    {
        $error = $this->requirePermission('inventory.warehouse_location.manage', 'Warehouse management permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->saveWarehouse($this->getInventoryContext(), $this->payload()), 'Warehouse saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function toggleWarehouse()
    {
        $error = $this->requirePermission('inventory.warehouse_location.manage', 'Warehouse management permission is required.');
        if ($error) return $error;
        try {
            $payload = $this->payload();
            return $this->inventoryJsonSuccess($this->model()->toggleWarehouse($this->getInventoryContext(), (int) ($payload['id'] ?? 0)), 'Warehouse status updated.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function locations()
    {
        $error = $this->requirePermission(array('inventory.warehouse_location.manage', 'inventory.masters.view'), 'Location access denied.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess(array('rows' => $this->model()->listLocations($this->getInventoryContext(), $this->filters())));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveLocation()
    {
        $error = $this->requirePermission('inventory.warehouse_location.manage', 'Location management permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->saveLocation($this->getInventoryContext(), $this->payload()), 'Storage location saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function toggleLocation()
    {
        $error = $this->requirePermission('inventory.warehouse_location.manage', 'Location management permission is required.');
        if ($error) return $error;
        try {
            $payload = $this->payload();
            return $this->inventoryJsonSuccess($this->model()->toggleLocation($this->getInventoryContext(), (int) ($payload['id'] ?? 0)), 'Storage location status updated.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function generateLocationBarcode()
    {
        $error = $this->requirePermission('inventory.warehouse_location.manage', 'Location management permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->generateLocationBarcode($this->getInventoryContext(), $this->payload()), 'Location barcode prepared.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function storageProfiles()
    {
        $error = $this->requirePermission(array('inventory.storage_profile.manage', 'inventory.masters.view'), 'Storage profile access denied.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess(array('rows' => $this->model()->listStorageProfiles($this->getInventoryContext(), $this->filters())));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveStorageProfile()
    {
        $error = $this->requirePermission('inventory.storage_profile.manage', 'Storage profile management permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->saveStorageProfile($this->getInventoryContext(), $this->payload()), 'Storage profile saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function putawayTasks()
    {
        $error = $this->requirePermission('inventory.putaway.view', 'Putaway view permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess(array('rows' => $this->model()->listPutawayTasks($this->getInventoryContext(), $this->filters())));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function createPutawayTask()
    {
        $error = $this->requirePermission('inventory.putaway.assign', 'Putaway assignment permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->createPutawayTask($this->getInventoryContext(), $this->payload()), 'Putaway task created.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function assignPutaway()
    {
        $error = $this->requirePermission('inventory.putaway.assign', 'Putaway assignment permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->assignPutaway($this->getInventoryContext(), $this->payload()), 'Putaway allocation saved.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function updatePutawayAllocation()
    {
        $error = $this->requirePermission('inventory.putaway.assign', 'Putaway assignment permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess(
                $this->model()->updatePutawayAllocation($this->getInventoryContext(), $this->payload()),
                'Putaway allocation updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function cancelPutawayAllocation()
    {
        $error = $this->requirePermission('inventory.putaway.assign', 'Putaway assignment permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess(
                $this->model()->cancelPutawayAllocation($this->getInventoryContext(), $this->payload()),
                'Putaway allocation cancelled.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function flagPutawayAllocation()
    {
        $error = $this->requirePermission('inventory.putaway.assign', 'Putaway assignment permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess(
                $this->model()->flagPutawayAllocation($this->getInventoryContext(), $this->payload()),
                'Putaway allocation status updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function cancelPutawayTask()
    {
        $error = $this->requirePermission('inventory.putaway.assign', 'Putaway assignment permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess(
                $this->model()->cancelPutawayTask($this->getInventoryContext(), $this->payload()),
                'Putaway task cancelled.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function confirmPutaway()
    {
        $error = $this->requirePermission('inventory.putaway.confirm', 'Putaway confirmation permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->confirmPutaway($this->getInventoryContext(), $this->payload()), 'Putaway confirmed through the official stock posting service.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function itemLocator()
    {
        $error = $this->requirePermission('inventory.item_locator.view', 'Item Locator view permission is required.');
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess($this->model()->itemLocator($this->getInventoryContext(), $this->filters()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }
}
