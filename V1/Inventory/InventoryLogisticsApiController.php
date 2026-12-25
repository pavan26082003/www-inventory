<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryLogisticsModel;
use App\Models\Inventory\InventoryOutboundOperationsModel;
use App\Models\Inventory\InventoryOutboundPlanningModel;

class InventoryLogisticsApiController extends InventoryBaseController
{
    protected function model(): InventoryLogisticsModel
    {
        return new InventoryLogisticsModel();
    }

    protected function outboundModel(): InventoryOutboundOperationsModel
    {
        return new InventoryOutboundOperationsModel();
    }

    protected function outboundPlanningModel(): InventoryOutboundPlanningModel
    {
        return new InventoryOutboundPlanningModel();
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
            'status' => (string) $this->request->getGet('status'),
            'warehouse_id' => (int) ($this->request->getGet('warehouse_id') ?: 0),
            'logistics_branch_id' => (int) ($this->request->getGet('logistics_branch_id') ?: 0),
            'branch_id' => (int) ($this->request->getGet('branch_id') ?: 0),
            'reference_type' => (string) $this->request->getGet('reference_type'),
            'dispatch_type' => (string) $this->request->getGet('dispatch_type'),
            'purpose_key' => (string) $this->request->getGet('purpose_key'),
        );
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

    public function outboundDispatch()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->getDashboard($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveOutboundDispatch()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->saveDispatch($this->getInventoryContext(), $this->payload()),
                'Outbound dispatch saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function updateOutboundDispatchStatus()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->updateStatus($this->getInventoryContext(), $this->payload()),
                'Dispatch status updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function createOutboundGatePass()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->createGatePass($this->getInventoryContext(), $this->payload()),
                'Gate pass generated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function saveProofOfDelivery()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->saveDeliveryProof($this->getInventoryContext(), $this->payload()),
                'Proof of delivery saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function outboundDispatchDetail($dispatchId = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->getDetail($this->getInventoryContext(), (int) $dispatchId)
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 404);
        }
    }

    public function saveOutboundDispatchLines()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->saveLines($this->getInventoryContext(), $this->payload()),
                'Outbound deliverable lines saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function seedOutboundDispatchLines($dispatchId = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->seedLinesFromSourceRequest($this->getInventoryContext(), (int) $dispatchId, true),
                'Outbound lines synchronized from the source request.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function updateOutboundLineProgress()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->updateLineProgress($this->getInventoryContext(), $this->payload()),
                'Picking and packing progress updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function saveOutboundPackage()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->savePackage($this->getInventoryContext(), $this->payload()),
                'Outbound package saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function reportOutboundException()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->reportException($this->getInventoryContext(), $this->payload()),
                'Delivery exception recorded.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function resolveOutboundException()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->resolveException($this->getInventoryContext(), $this->payload()),
                'Delivery exception updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function createOutboundReturn()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->createReturn($this->getInventoryContext(), $this->payload()),
                'Outbound return created for warehouse inspection.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function receiveOutboundReturn()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $permError = $this->requireInventoryPermission(array('inventory.stock.stock_in', 'inventory.*'));
        if ($permError) {
            return $permError;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->receiveReturn($this->getInventoryContext(), $this->payload()),
                'Returned quantities posted to restock or quarantine.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function outboundPlanning()
    {
        $error = $this->requireInventoryAccess();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess(
                $this->outboundPlanningModel()->getWorkspace($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function searchOutboundItems()
    {
        $error = $this->requireInventoryAccess();
        if ($error) return $error;
        $filters = array(
            'warehouse_id' => (int) ($this->request->getGet('warehouse_id') ?: 0),
            'purpose_key' => (string) $this->request->getGet('purpose_key'),
            'search' => (string) $this->request->getGet('search'),
            'item_type' => (string) $this->request->getGet('item_type'),
            'page' => (int) ($this->request->getGet('page') ?: 1),
            'limit' => (int) ($this->request->getGet('limit') ?: 25),
            'include_zero_stock' => (int) ($this->request->getGet('include_zero_stock') ?: 0),
        );
        try {
            return $this->inventoryJsonSuccess(
                $this->outboundPlanningModel()->searchStockItems($this->getInventoryContext(), $filters)
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function saveOutboundDestination()
    {
        $error = $this->requireInventoryAccess();
        if ($error) return $error;
        $permissionError = $this->requireInventoryPermission(array('inventory.logistics.dispatch', 'inventory.*'));
        if ($permissionError) return $permissionError;
        try {
            return $this->inventoryJsonSuccess(
                $this->outboundPlanningModel()->saveDestination($this->getInventoryContext(), $this->payload()),
                'Outbound destination saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function saveOutboundPurposeSetting()
    {
        $error = $this->requireInventoryAccess();
        if ($error) return $error;
        $permissionError = $this->requireInventoryPermission(array('inventory.settings.manage', 'inventory.*'));
        if ($permissionError) return $permissionError;
        try {
            return $this->inventoryJsonSuccess(
                $this->outboundPlanningModel()->savePurposeSetting($this->getInventoryContext(), $this->payload()),
                'Outbound purpose policy saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function saveOutboundDemand()
    {
        $error = $this->requireInventoryAccess();
        if ($error) return $error;
        $permissionError = $this->requireInventoryPermission(array('inventory.logistics.dispatch', 'inventory.*'));
        if ($permissionError) return $permissionError;
        try {
            return $this->inventoryJsonSuccess(
                $this->outboundPlanningModel()->saveDemand($this->getInventoryContext(), $this->payload()),
                'Outbound demand saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function outboundDemandDetail($demandId = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) return $error;
        try {
            return $this->inventoryJsonSuccess(
                $this->outboundPlanningModel()->getDemandDetail($this->getInventoryContext(), (int) $demandId)
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 404);
        }
    }

    public function createOutboundRelease()
    {
        $error = $this->requireInventoryAccess();
        if ($error) return $error;
        $permissionError = $this->requireInventoryPermission(array('inventory.logistics.dispatch', 'inventory.*'));
        if ($permissionError) return $permissionError;
        try {
            return $this->inventoryJsonSuccess(
                $this->outboundPlanningModel()->createRelease($this->getInventoryContext(), $this->payload()),
                'Partial release and warehouse execution created.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function updateOutboundDemandStatus()
    {
        $error = $this->requireInventoryAccess();
        if ($error) return $error;
        $permissionError = $this->requireInventoryPermission(array('inventory.logistics.dispatch', 'inventory.*'));
        if ($permissionError) return $permissionError;
        try {
            return $this->inventoryJsonSuccess(
                $this->outboundPlanningModel()->updateDemandStatus($this->getInventoryContext(), $this->payload()),
                'Outbound demand status updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function inboundDeliveries()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getInboundDeliveriesDashboard($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveInboundDelivery()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $permissionError = $this->requireInventoryPermission(array('inventory.logistics.inbound', 'inventory.*'));
        if ($permissionError) return $permissionError;

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveInboundDelivery($this->getInventoryContext(), $this->payload()),
                'Inbound delivery saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function updateInboundDeliveryStatus()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $permissionError = $this->requireInventoryPermission(array('inventory.logistics.inbound', 'inventory.*'));
        if ($permissionError) return $permissionError;

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->updateInboundDeliveryStatus($this->getInventoryContext(), $this->payload()),
                'Inbound delivery status updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function createInboundGatePass()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $permissionError = $this->requireInventoryPermission(array('inventory.logistics.inbound', 'inventory.*'));
        if ($permissionError) return $permissionError;

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->createInboundGatePass($this->getInventoryContext(), $this->payload()),
                'Inward gate pass marked.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }


    public function gatePass()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getGatePassDashboard($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveGatePass()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveGatePass($this->getInventoryContext(), $this->payload()),
                'Gate pass saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function updateGatePassStatus()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->updateGatePassStatus($this->getInventoryContext(), $this->payload()),
                'Gate pass status updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function proofOfDelivery()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getProofOfDeliveryDashboard($this->getInventoryContext(), $this->filters())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function markProofOfDelivery()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->markProofOfDelivery($this->getInventoryContext(), $this->payload()),
                'Proof of delivery updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function purchaseReturnPrefillFromInbound($deliveryId = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getPurchaseReturnPrefillFromInbound(
                    $this->getInventoryContext(),
                    (int) $deliveryId,
                    $this->payload()
                )
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function createPurchaseReturnFromInbound($deliveryId = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $result = $this->model()->createPurchaseReturnFromInbound(
                $this->getInventoryContext(),
                (int) $deliveryId,
                $this->payload()
            );

            return $this->inventoryJsonSuccess(
                $result['data'] ?? $result,
                $result['message'] ?? 'Purchase return request created.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function purchaseReturns()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getPurchaseReturnsWorkspace($this->getInventoryContext(), $this->payload())
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function purchaseReturnDetail($erpRequestId = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $workspace = $this->model()->getPurchaseReturnsWorkspace($this->getInventoryContext());
            $erpRequestId = (int) $erpRequestId;
            $detail = null;
            foreach (($workspace['items'] ?? array()) as $item) {
                if ((int) ($item['erp_request_id'] ?? 0) === $erpRequestId) {
                    $detail = $item;
                    break;
                }
            }
            if ($detail === null) {
                return $this->inventoryJsonError('PRN not found.', 404);
            }
            return $this->inventoryJsonSuccess($detail);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 404);
        }
    }

    public function dispatchPurchaseReturn()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $permError = $this->requireInventoryPermission(array('inventory.stock.stock_out', 'inventory.*'));
        if ($permError) {
            return $permError;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->postPurchaseReturnDispatch($this->getInventoryContext(), $this->payload()),
                'Purchase return dispatched and quarantine stock posted out.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function inboundDeliveryDetail($deliveryId = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getInboundDeliveryDetail($this->getInventoryContext(), (int) $deliveryId)
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 404);
        }
    }

    public function saveInboundReceivingLines()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $permissionError = $this->requireInventoryPermission(array('inventory.logistics.inbound', 'inventory.*'));
        if ($permissionError) return $permissionError;

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveInboundReceivingLines($this->getInventoryContext(), $this->payload()),
                'Receiving lines saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function getInboundReceivingLines($deliveryId = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $context = $this->getInventoryContext();
            $brandId = (int) ($context['brand_id'] ?? 0);
            $lines = $this->model()->getInboundReceivingLines($brandId, (int) $deliveryId);

            return $this->inventoryJsonSuccess(array(
                'delivery_id' => (int) $deliveryId,
                'lines' => $lines,
            ));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function getInboundReceiptHistory($deliveryId = 0)
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->getInboundReceiptHistory($this->getInventoryContext(), (int) $deliveryId)
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function generateInboundInternalLabels()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $permissionError = $this->requireInventoryPermission(array('inventory.logistics.inbound', 'inventory.barcode.manage', 'inventory.*'));
        if ($permissionError) return $permissionError;

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->generateInboundInternalLabels($this->getInventoryContext(), $this->payload()),
                'Internal warehouse labels created.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function postStockInFromInbound()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $permError = $this->requireInventoryPermission(array('inventory.stock.stock_in', 'inventory.*'));
        if ($permError) {
            return $permError;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->postStockInFromInbound($this->getInventoryContext(), $this->payload()),
                'Stock in posted from inbound delivery.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function postStockOutFromDispatch()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        $permError = $this->requireInventoryPermission(array('inventory.stock.stock_out', 'inventory.*'));
        if ($permError) {
            return $permError;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->outboundModel()->postStockOut($this->getInventoryContext(), $this->payload()),
                'Stock out posted from dispatch.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

}
