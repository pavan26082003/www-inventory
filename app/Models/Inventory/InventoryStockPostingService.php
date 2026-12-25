<?php

namespace App\Models\Inventory;

/**
 * Central stock posting entry point for vouchers, balances, and ledger.
 * PHP 7.4.33 compatible.
 */
class InventoryStockPostingService
{
    /** @var InventoryStockControlModel */
    protected $stockControl;

    public function __construct(?\mysqli $connection = null)
    {
        $this->stockControl = new InventoryStockControlModel($connection);
    }

    public function postMovement(array $context, array $payload, string $voucherType): array
    {
        return $this->stockControl->postMovement($context, $payload, $voucherType);
    }
}
