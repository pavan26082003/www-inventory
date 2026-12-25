<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryItemMastersV2Model;
use RuntimeException;

/** Item Masters V2: read permission and specific management permissions. */
class InventoryItemMastersV2ApiController extends InventoryBaseController
{
    private function modelV2(): InventoryItemMastersV2Model
    {
        return new InventoryItemMastersV2Model();
    }

    private function guard(string $area = 'view')
    {
        $ctx = $this->getInventoryContext();
        if (empty($ctx['can_access']) || empty($ctx['brand_id']) || empty($ctx['branch_id'])) {
            return $this->inventoryJsonError('Choose an authorized company and branch.', 403);
        }
        $permissions = array(
            'view' => array('inventory.masters.view', 'inventory.masters.items.manage', 'inventory.masters.manage', 'inventory.*'),
            'item' => array('inventory.masters.items.manage', 'inventory.masters.manage', 'inventory.*'),
            'category' => array('inventory.masters.categories.manage', 'inventory.masters.manage', 'inventory.*'),
            'unit' => array('inventory.masters.uom.manage', 'inventory.masters.manage', 'inventory.*'),
        );
        return $this->requireInventoryPermission($permissions[$area] ?? $permissions['view'], 'Item Masters ' . $area . ' permission is required.');
    }

    private function payload(): array
    {
        $data = $this->request->getJSON(true);
        if (!is_array($data)) { $data = $this->request->getPost(); }
        return is_array($data) ? $data : array();
    }

    private function reply(callable $handler)
    {
        try {
            return $this->inventoryJsonSuccess($handler());
        } catch (RuntimeException $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'Item Masters V2: ' . $e->getMessage());
            return $this->inventoryJsonError('Unable to complete the operation. Check server logs.', 500);
        }
    }

    public function workspace()
    {
        if ($error = $this->guard()) { return $error; }
        return $this->reply(function () {
            return $this->modelV2()->workspace($this->getInventoryContext(), $this->request->getGet());
        });
    }

    public function item($id)
    {
        if ($error = $this->guard()) { return $error; }
        return $this->reply(function () use ($id) {
            return $this->modelV2()->item($this->getInventoryContext(), (int) $id);
        });
    }

    public function saveItem()
    {
        if ($error = $this->guard('item')) { return $error; }
        return $this->reply(function () {
            return $this->modelV2()->saveItemV2($this->getInventoryContext(), $this->payload());
        });
    }

    public function itemStatus()
    {
        if ($error = $this->guard('item')) { return $error; }
        return $this->reply(function () {
            $p = $this->payload();
            return $this->modelV2()->itemStatus($this->getInventoryContext(), (int) ($p['id'] ?? 0), (string) ($p['status'] ?? ''));
        });
    }

    public function saveCategory()
    {
        if ($error = $this->guard('category')) { return $error; }
        return $this->reply(function () {
            return $this->modelV2()->saveCategoryV2($this->getInventoryContext(), $this->payload());
        });
    }

    public function categoryStatus()
    {
        if ($error = $this->guard('category')) { return $error; }
        return $this->reply(function () {
            return $this->modelV2()->categoryStatus($this->getInventoryContext(), (int) ($this->payload()['id'] ?? 0));
        });
    }

    public function saveUnit()
    {
        if ($error = $this->guard('unit')) { return $error; }
        return $this->reply(function () {
            return $this->modelV2()->saveUnitV2($this->getInventoryContext(), $this->payload());
        });
    }

    public function unitStatus()
    {
        if ($error = $this->guard('unit')) { return $error; }
        return $this->reply(function () {
            return $this->modelV2()->unitStatus($this->getInventoryContext(), (int) ($this->payload()['id'] ?? 0));
        });
    }
}
