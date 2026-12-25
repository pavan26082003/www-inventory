<?php

namespace App\Models\AssetManagement;

/**
 * @deprecated Inventory bridge removed from Asset Management.
 * Physical fulfillment uses Procurement; asset identity uses AssetsTag / registration lookup.
 */
class InventoryBridgeService
{
    protected function disabled()
    {
        throw new \DomainException(
            'Inventory bridge is no longer available in Asset Management. Use Procurement and Asset Registration instead.'
        );
    }

    public function isAvailable()
    {
        return false;
    }

    public function status()
    {
        $this->disabled();
    }

    public function searchItems($brandId, $query = '', $limit = 50)
    {
        $this->disabled();
    }

    public function mapInventoryRow(array $row, $sourceTable = 'inventory')
    {
        $this->disabled();
    }
}
