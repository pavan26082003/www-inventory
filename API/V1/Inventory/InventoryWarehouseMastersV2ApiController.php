<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryWarehouseMastersV2Model;
use RuntimeException;

/** Warehouse Masters V2: branch-scoped reads, permission-controlled writes. */
class InventoryWarehouseMastersV2ApiController extends InventoryBaseController
{
    private function warehouseModel(): InventoryWarehouseMastersV2Model
    {
        return new InventoryWarehouseMastersV2Model();
    }

    private function warehouseGuard(bool $write = false)
    {
        $context = $this->getInventoryContext();
        if (empty($context['can_access']) || empty($context['brand_id']) || empty($context['branch_id'])) {
            return $this->inventoryJsonError('Choose an authorized company and branch.', 403);
        }
        $permissions = $write
            ? array('inventory.warehouse_location.manage', 'inventory.masters.manage', 'inventory.*')
            : array('inventory.masters.view', 'inventory.warehouse_location.manage', 'inventory.*');
        return $this->requireInventoryPermission($permissions, $write
            ? 'Warehouse management permission is required.'
            : 'Warehouse Masters view permission is required.');
    }

    private function warehousePayload(): array
    {
        $data = $this->request->getJSON(true);
        if (!is_array($data)) {
            $data = $this->request->getPost();
        }
        return is_array($data) ? $data : array();
    }

    private function warehouseResponse(callable $handler)
    {
        try {
            return $this->inventoryJsonSuccess($handler());
        } catch (RuntimeException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'Warehouse Masters V2: ' . $e->getMessage());
            return $this->inventoryJsonError('Warehouse operation failed. Check server logs.', 500);
        }
    }

    public function workspace()
    {
        if ($error = $this->warehouseGuard()) { return $error; }
        return $this->warehouseResponse(function () {
            return $this->warehouseModel()->workspace($this->getInventoryContext());
        });
    }

    public function saveWarehouse()
    {
        if ($error = $this->warehouseGuard(true)) { return $error; }
        return $this->warehouseResponse(function () {
            return $this->warehouseModel()->saveWarehouse($this->getInventoryContext(), $this->warehousePayload());
        });
    }

    public function toggleWarehouse()
    {
        if ($error = $this->warehouseGuard(true)) { return $error; }
        return $this->warehouseResponse(function () {
            return $this->warehouseModel()->toggleWarehouse($this->getInventoryContext(), (int) ($this->warehousePayload()['id'] ?? 0));
        });
    }

    public function initializeStaging()
    {
        if ($error = $this->warehouseGuard(true)) { return $error; }
        return $this->warehouseResponse(function () {
            return $this->warehouseModel()->initializeStaging($this->getInventoryContext(), (int) ($this->warehousePayload()['id'] ?? 0));
        });
    }

    public function saveLocation()
    {
        if ($error = $this->warehouseGuard(true)) { return $error; }
        return $this->warehouseResponse(function () {
            return $this->warehouseModel()->saveLocation($this->getInventoryContext(), $this->warehousePayload());
        });
    }

    public function toggleLocation()
    {
        if ($error = $this->warehouseGuard(true)) { return $error; }
        return $this->warehouseResponse(function () {
            return $this->warehouseModel()->toggleLocation($this->getInventoryContext(), (int) ($this->warehousePayload()['id'] ?? 0));
        });
    }
}
