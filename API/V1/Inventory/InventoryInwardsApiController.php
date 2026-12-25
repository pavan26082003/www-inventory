<?php
namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryInwardsModel;

class InventoryInwardsApiController extends InventoryBaseController
{
    private function model(): InventoryInwardsModel { return new InventoryInwardsModel(); }
    private function guard(string $permission = 'inventory.inwards.view')
    {
        $context=$this->getInventoryContext();
        if (empty($context['can_access'])) return $this->inventoryJsonError('Verified Factor Inventory access required.',403);
        return $this->requireInventoryPermission(array($permission,'inventory.*'));
    }
    /** Floor work stays with an operator. A manager, admin, or owner reviews and posts. */
    private function operatorFloor()
    {
        $context=$this->getInventoryContext();
        if (empty($context['can_access'])) return $this->inventoryJsonError('Verified Factor Inventory access required.',403);
        if ($this->hasInventoryPermission(array('inventory.inwards.manage','inventory.*'))) {
            return $this->inventoryJsonError('Managers review receiving. An operator claims, records, and submits the receipt.',403);
        }
        return $this->requireInventoryPermission(array('inventory.inwards.execute'));
    }
    private function payload(): array
    {
        $json=$this->request->getJSON(true);
        return is_array($json) ? $json : (array)$this->request->getPost();
    }
    private function reply(callable $cb)
    {
        try { return $this->inventoryJsonSuccess($cb()); }
        catch (\Throwable $e) {
            log_message('warning','Inventory Inwards action rejected: '.$e->getMessage());
            return $this->inventoryJsonError($e->getMessage(),422);
        }
    }
    public function overview(){if($e=$this->guard())return $e;return $this->reply(function(){return $this->model()->overview($this->getInventoryContext());});}
    public function show($id=0){if($e=$this->guard())return $e;return $this->reply(function()use($id){return $this->model()->show($this->getInventoryContext(),(int)$id);});}
    public function create(){if($e=$this->guard('inventory.inwards.manage'))return $e;return $this->reply(function(){return $this->model()->create($this->getInventoryContext(),$this->payload());});}
    public function assign(){if($e=$this->guard('inventory.inwards.manage'))return $e;return $this->reply(function(){$d=$this->payload();return $this->model()->assign($this->getInventoryContext(),(int)($d['receipt_id']??0),(int)($d['employee_id']??0));});}
    public function claim(){if($e=$this->operatorFloor())return $e;return $this->reply(function(){$d=$this->payload();return $this->model()->claim($this->getInventoryContext(),(int)($d['receipt_id']??0));});}
    public function release(){if($e=$this->guard('inventory.inwards.manage'))return $e;return $this->reply(function(){$d=$this->payload();return $this->model()->release($this->getInventoryContext(),(int)($d['receipt_id']??0),(string)($d['reason']??''));});}
    public function submit(){if($e=$this->operatorFloor())return $e;return $this->reply(function(){$d=$this->payload();return $this->model()->submit($this->getInventoryContext(),(int)($d['receipt_id']??0));});}
    public function review(){if($e=$this->guard('inventory.inwards.manage'))return $e;return $this->reply(function(){$d=$this->payload();return $this->model()->review($this->getInventoryContext(),(int)($d['receipt_id']??0),(string)($d['decision']??''),(string)($d['reason']??''));});}
    public function record(){if($e=$this->operatorFloor())return $e;return $this->reply(function(){return $this->model()->record($this->getInventoryContext(),$this->payload());});}
    public function assignReceivingCode(){if($e=$this->operatorFloor())return $e;return $this->reply(function(){return $this->model()->assignReceivingCode($this->getInventoryContext(),$this->payload());});}
    public function printReceivingLabel(){if($e=$this->guard('inventory.inwards.view'))return $e;return $this->reply(function(){return $this->model()->printReceivingLabel($this->getInventoryContext(),$this->payload());});}
    public function scanIdentity(){if($e=$this->operatorFloor())return $e;return $this->reply(function(){return $this->model()->scanIdentity($this->getInventoryContext(),$this->payload());});}
    public function saveBatchCapture(){if($e=$this->operatorFloor())return $e;return $this->reply(function(){return $this->model()->saveBatchCapture($this->getInventoryContext(),$this->payload());});}
    public function removeBatchCapture(){if($e=$this->operatorFloor())return $e;return $this->reply(function(){return $this->model()->removeBatchCapture($this->getInventoryContext(),$this->payload());});}
    public function removeSerialIdentity(){if($e=$this->operatorFloor())return $e;return $this->reply(function(){return $this->model()->removeSerialIdentity($this->getInventoryContext(),$this->payload());});}
    public function addRejectedGoods(){if($e=$this->operatorFloor())return $e;return $this->reply(function(){return $this->model()->addRejectedGoods($this->getInventoryContext(),$this->payload());});}
    public function updateRejectedGoods(){if($e=$this->operatorFloor())return $e;return $this->reply(function(){return $this->model()->updateRejectedGoods($this->getInventoryContext(),$this->payload());});}
    public function removeRejectedGoods(){if($e=$this->operatorFloor())return $e;return $this->reply(function(){return $this->model()->removeRejectedGoods($this->getInventoryContext(),$this->payload());});}
    public function confirmRejectedPlacement(){if($e=$this->operatorFloor())return $e;return $this->reply(function(){return $this->model()->confirmRejectedPlacement($this->getInventoryContext(),$this->payload());});}
    public function decideRejectedGoods(){if($e=$this->guard('inventory.inwards.manage'))return $e;return $this->reply(function(){return $this->model()->decideRejectedGoods($this->getInventoryContext(),$this->payload());});}
    public function resolveRejectedGoods(){if($e=$this->guard('inventory.inwards.manage'))return $e;return $this->reply(function(){return $this->model()->resolveRejectedGoods($this->getInventoryContext(),$this->payload());});}
    public function cancel(){if($e=$this->guard('inventory.inwards.manage'))return $e;return $this->reply(function(){$d=$this->payload();return $this->model()->cancel($this->getInventoryContext(),(int)($d['receipt_id']??0));});}
    public function confirm(){if($e=$this->guard('inventory.inwards.confirm'))return $e;return $this->reply(function(){$d=$this->payload();return $this->model()->confirm($this->getInventoryContext(),(int)($d['receipt_id']??0));});}
}
