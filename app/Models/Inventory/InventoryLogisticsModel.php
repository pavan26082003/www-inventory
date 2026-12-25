<?php

namespace App\Models\Inventory;

use RuntimeException;

/**
 * Retired inbound boundary.
 *
 * Procurement and other modules may still call these methods in-process.
 * They no longer create receipts, receiving lines, or stock movements.
 * PHP 7.4 compatible.
 */
class InventoryLogisticsModel extends InventoryBaseModel
{
    public function createExpectedInboundFromPurchaseOrder(array $poPayload)
    {
        return $this->retired('Expected inbound receipts');
    }

    public function createExpectedInboundFromTransferDispatch(array $context, int $dispatchId, array $options = array()): array
    {
        return $this->retired('Transfer inbound receipts');
    }

    public function createReplacementInboundFromPrn(array $context)
    {
        return $this->retired('Replacement inbound receipts');
    }

    public function seedReplacementReceivingLinesFromPrn(string $brandId, int $inboundDeliveryId, int $procReturnId): array
    {
        return $this->retired('Replacement receiving lines');
    }

    public function saveInboundDelivery(array $context, array $payload): array
    {
        throw new RuntimeException('Inbound receiving has been retired.');
    }

    public function postStockInFromInbound(array $context, array $payload): array
    {
        throw new RuntimeException('Inbound stock posting has been retired. Use Stock In.');
    }

    public function postStockOutFromDispatch(array $context, array $payload): array
    {
        throw new RuntimeException('Dispatch stock posting has been retired. Use Stock Out.');
    }

    /**
     * @return array{id:int,retired:bool,message:string}
     */
    private function retired(string $action): array
    {
        return array(
            'id' => 0,
            'retired' => true,
            'message' => $action . ' are no longer created. The previous Inwards workflow has been removed.',
        );
    }
}
