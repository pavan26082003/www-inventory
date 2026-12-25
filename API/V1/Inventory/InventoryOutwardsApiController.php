<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryOutwardsModel;

/** All actions enforce Factor entry, local roles, and scoped Inventory operations. */
class InventoryOutwardsApiController extends InventoryBaseController
{
    private function model(): InventoryOutwardsModel { return new InventoryOutwardsModel(); }

    private function guard(string $permission = 'inventory.outwards.view')
    {
        $context = $this->getInventoryContext();
        if (empty($context['can_access'])) return $this->inventoryJsonError('Inventory access denied by Factor.',403);
        return $this->requireInventoryPermission(array($permission,'inventory.*'));
    }

    /** Floor work stays with an operator. A manager, admin, or owner reviews and posts. */
    private function operatorFloor()
    {
        $context = $this->getInventoryContext();
        if (empty($context['can_access'])) return $this->inventoryJsonError('Inventory access denied by Factor.',403);
        if ($this->hasInventoryPermission(array('inventory.outwards.manage','inventory.*'))) {
            return $this->inventoryJsonError('Managers review picking. An operator claims, picks, and submits the issue.',403);
        }
        return $this->requireInventoryPermission(array('inventory.outwards.execute'));
    }

    private function data(): array
    {
        $json=$this->request->getJSON(true);
        return is_array($json)?$json:(array)$this->request->getPost();
    }

    private function reply(callable $fn)
    {
        try { return $this->inventoryJsonSuccess($fn()); }
        catch (\Throwable $e) {
            log_message('warning','Inventory Outwards action rejected: '.$e->getMessage());
            return $this->inventoryJsonError($e->getMessage(),422);
        }
    }

    public function overview() { if ($e=$this->guard()) return $e; return $this->reply(function(){return $this->model()->overview($this->getInventoryContext());}); }
    public function ready() { if ($e=$this->guard()) return $e; return $this->reply(function(){return $this->model()->ready($this->getInventoryContext());}); }
    public function stock() { if ($e=$this->operatorFloor()) return $e; return $this->reply(function(){return $this->model()->stockOptions($this->getInventoryContext(),(int)$this->request->getGet('item_id'),(int)$this->request->getGet('warehouse_id'),(int)$this->request->getGet('outward_id'));}); }
    public function show($id=0) { if ($e=$this->guard()) return $e; return $this->reply(function()use($id){return $this->model()->show($this->getInventoryContext(),(int)$id);}); }
    public function prepare() { if ($e=$this->guard('inventory.outwards.manage')) return $e; return $this->reply(function(){return $this->model()->prepare($this->getInventoryContext(),$this->data());}); }
    public function claim() { if ($e=$this->operatorFloor()) return $e; return $this->reply(function(){ $d=$this->data();return $this->model()->claim($this->getInventoryContext(),(int)($d['outward_id']??0));}); }
    public function release() { if ($e=$this->guard('inventory.outwards.manage')) return $e; return $this->reply(function(){ $d=$this->data();return $this->model()->release($this->getInventoryContext(),(int)($d['outward_id']??0),trim((string)($d['reason']??'')));}); }
    public function submit() { if ($e=$this->operatorFloor()) return $e; return $this->reply(function(){ $d=$this->data();return $this->model()->submit($this->getInventoryContext(),(int)($d['outward_id']??0),trim((string)($d['note']??'')));}); }
    public function review() { if ($e=$this->guard('inventory.outwards.manage')) return $e; return $this->reply(function(){ $d=$this->data();return $this->model()->review($this->getInventoryContext(),(int)($d['outward_id']??0),trim((string)($d['decision']??'')),trim((string)($d['note']??'')),!empty($d['allow_partial']),trim((string)($d['release_type']??'')));}); }
    public function assign() { if ($e=$this->guard('inventory.outwards.manage')) return $e; return $this->reply(function(){ $d=$this->data();return $this->model()->assign($this->getInventoryContext(),(int)($d['outward_id']??0),(int)($d['employee_id']??0));}); }
    public function pick() { if ($e=$this->operatorFloor()) return $e; return $this->reply(function(){return $this->model()->pick($this->getInventoryContext(),$this->data());}); }
    public function reportDamage() { if ($e=$this->operatorFloor()) return $e; return $this->reply(function(){return $this->model()->reportDamage($this->getInventoryContext(),$this->data());}); }
    public function cancel() { if ($e=$this->guard('inventory.outwards.manage')) return $e; return $this->reply(function(){ $d=$this->data();return $this->model()->cancel($this->getInventoryContext(),(int)($d['outward_id']??0));}); }
    public function handover() { if ($e=$this->guard('inventory.outwards.handover')) return $e; return $this->reply(function(){ $d=$this->data();return $this->model()->handover($this->getInventoryContext(),(int)($d['outward_id']??0),trim((string)($d['receiver_name']??'')),trim((string)($d['destination']??'')),trim((string)($d['remarks']??'')));}); }
    public function retrySync() { if ($e=$this->guard('inventory.outwards.manage')) return $e; return $this->reply(function(){ $d=$this->data();return $this->model()->retryRequestSync($this->getInventoryContext(),(int)($d['outward_id']??0));}); }
}
