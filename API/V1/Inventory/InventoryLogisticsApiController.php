<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryLogisticsModel;

class InventoryLogisticsApiController extends InventoryBaseController
{
    protected function model(): InventoryLogisticsModel
    {
        return new InventoryLogisticsModel();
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
                $this->model()->getOutboundDispatchDashboard($this->getInventoryContext(), $this->filters())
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
                $this->model()->saveOutboundDispatch($this->getInventoryContext(), $this->payload()),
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
                $this->model()->updateOutboundDispatchStatus($this->getInventoryContext(), $this->payload()),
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
                $this->model()->createOutboundGatePass($this->getInventoryContext(), $this->payload()),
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
                $this->model()->saveDeliveryProof($this->getInventoryContext(), $this->payload()),
                'Proof of delivery saved.'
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
            $brandId = $this->inventoryBrandKey($context['canonical_brand_id'] ?? ($context['brand_id'] ?? ''));
            $lines = $this->model()->getInboundReceivingLines($brandId, (int) $deliveryId);

            return $this->inventoryJsonSuccess(array(
                'delivery_id' => (int) $deliveryId,
                'lines' => $lines,
            ));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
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
                $this->model()->postStockOutFromDispatch($this->getInventoryContext(), $this->payload()),
                'Stock out posted from dispatch.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

}
