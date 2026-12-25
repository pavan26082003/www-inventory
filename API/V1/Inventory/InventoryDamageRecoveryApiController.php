<?php
namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryDamageRecoveryModel;

class InventoryDamageRecoveryApiController extends InventoryBaseController
{
    private function guard()
    {
        if (empty($this->getInventoryContext()['can_access'])) return $this->inventoryJsonError('Inventory access is required.',403);
        return $this->requireInventoryPermission(['inventory.*','inventory.stock.approve_adjustment','inventory.qc.inspect','inventory.recovery.repair']);
    }
    public function index()
    {
        if ($e=$this->guard()) return $e;
        try {
            $model=new InventoryDamageRecoveryModel(); $key=trim((string)$this->request->getGet('damage_key'));
            return $this->inventoryJsonSuccess($key!==''?$model->history($this->getInventoryContext(),$key):$model->register($this->getInventoryContext()));
        }
        catch (\Throwable $e) {return $this->inventoryJsonError($e->getMessage(),422);}
    }
    public function transition()
    {
        if ($e=$this->guard()) return $e;
        try {
            $data=$this->request->getJSON(true); if (!is_array($data)) $data=$this->request->getPost()?:[];
            return $this->inventoryJsonSuccess((new InventoryDamageRecoveryModel())->transition($this->getInventoryContext(),$data),'Recovery record updated.');
        } catch (\Throwable $e) {return $this->inventoryJsonError($e->getMessage(),422);}
    }
}
