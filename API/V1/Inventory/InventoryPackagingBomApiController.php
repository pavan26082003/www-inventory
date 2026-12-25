<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryPackagingBomModel;
use Throwable;

class InventoryPackagingBomApiController extends InventoryBaseController
{
    private function model(): InventoryPackagingBomModel
    {
        return new InventoryPackagingBomModel();
    }

    private function payload(): array
    {
        $body=$this->request->getJSON(true);
        return is_array($body) ? $body : (array) $this->request->getPost();
    }

    private function authorize(bool $manage)
    {
        $ctx=$this->getInventoryContext();
        if (isset($ctx['can_access']) && !$ctx['can_access']) return $this->inventoryJsonError('Inventory access denied.',403);
        return $this->requireInventoryPermission(
            $manage ? array('inventory.masters.manage','inventory.masters.items.manage','inventory.*') : array('inventory.masters.view','inventory.masters.manage','inventory.*'),
            $manage ? 'Packaging BOM management permission required.' : 'Packaging BOM viewing permission required.'
        );
    }

    public function workspace()
    {
        if ($error=$this->authorize(false)) return $error;
        try { return $this->inventoryJsonSuccess($this->model()->workspace($this->getInventoryContext())); }
        catch (Throwable $e) { return $this->inventoryJsonError($e->getMessage(),422); }
    }
    public function details($id)
    {
        if ($error=$this->authorize(false)) return $error;
        try { return $this->inventoryJsonSuccess($this->model()->details($this->getInventoryContext(),(int)$id)); }
        catch (Throwable $e) { return $this->inventoryJsonError($e->getMessage(),422); }
    }
    public function save()
    {
        if ($error=$this->authorize(true)) return $error;
        try { return $this->inventoryJsonSuccess($this->model()->save($this->getInventoryContext(),$this->payload()),'Packaging BOM draft saved.'); }
        catch (Throwable $e) { return $this->inventoryJsonError($e->getMessage(),422); }
    }
    public function publish()
    {
        if ($error=$this->authorize(true)) return $error;
        try { $p=$this->payload();return $this->inventoryJsonSuccess($this->model()->publish($this->getInventoryContext(),(int)($p['bom_id']??0)),'Packaging BOM published.'); }
        catch (Throwable $e) { return $this->inventoryJsonError($e->getMessage(),422); }
    }
    public function toggle()
    {
        if ($error=$this->authorize(true)) return $error;
        try { $p=$this->payload();return $this->inventoryJsonSuccess($this->model()->toggle($this->getInventoryContext(),(int)($p['bom_id']??0)),'Packaging BOM status changed.'); }
        catch (Throwable $e) { return $this->inventoryJsonError($e->getMessage(),422); }
    }
}
