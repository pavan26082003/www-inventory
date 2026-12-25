<?php

namespace App\Models\Inventory;

use RuntimeException;

/**
 * Item Master v2 — type defaults, role validation, stockability rules.
 * PHP 7.4.33 compatible.
 */
class InventoryItemMasterPolicy
{
    public const SUPPLY_POLICIES = array('buy', 'make', 'make_or_buy', 'not_applicable');

    public const ITEM_TYPES = array('raw_material', 'finished_goods', 'packaging_material');

    public const UOM_ROLES = array('stock', 'purchase', 'sales', 'production', 'issue', 'pack');

    /**
     * Default roles and supply policy by item_type.
     *
     * @return array<string, mixed>
     */
    public function typeDefaults(string $itemType): array
    {
        $matrix = array(
            'raw_material' => array(
                'is_stockable' => 1, 'is_purchasable' => 1, 'is_saleable' => 0,
                'is_manufacturable' => 0, 'is_returnable' => 1, 'is_qc_required' => 0,
                'supply_policy' => 'buy', 'is_asset_item' => 0,
            ),
            'packaging_material' => array(
                'is_stockable' => 1, 'is_purchasable' => 1, 'is_saleable' => 0,
                'is_manufacturable' => 0, 'is_returnable' => 1, 'is_qc_required' => 0,
                'supply_policy' => 'buy', 'is_asset_item' => 0,
            ),
            'semi_finished' => array(
                'is_stockable' => 1, 'is_purchasable' => 0, 'is_saleable' => 0,
                'is_manufacturable' => 1, 'is_returnable' => 0, 'is_qc_required' => 0,
                'supply_policy' => 'make', 'is_asset_item' => 0,
            ),
            'finished_goods' => array(
                'is_stockable' => 1, 'is_purchasable' => 1, 'is_saleable' => 1,
                'is_manufacturable' => 1, 'is_returnable' => 1, 'is_qc_required' => 0,
                'supply_policy' => 'make_or_buy', 'is_asset_item' => 0,
            ),
            'spare_part' => array(
                'is_stockable' => 1, 'is_purchasable' => 1, 'is_saleable' => 0,
                'is_manufacturable' => 0, 'is_returnable' => 1, 'is_qc_required' => 0,
                'supply_policy' => 'buy', 'is_asset_item' => 0,
            ),
            'consumable' => array(
                'is_stockable' => 1, 'is_purchasable' => 1, 'is_saleable' => 0,
                'is_manufacturable' => 0, 'is_returnable' => 0, 'is_qc_required' => 0,
                'supply_policy' => 'buy', 'is_asset_item' => 0,
            ),
            'asset_item' => array(
                'is_stockable' => 1, 'is_purchasable' => 1, 'is_saleable' => 0,
                'is_manufacturable' => 0, 'is_returnable' => 0, 'is_qc_required' => 0,
                'supply_policy' => 'buy', 'is_asset_item' => 1,
            ),
            'service_item' => array(
                'is_stockable' => 0, 'is_purchasable' => 1, 'is_saleable' => 1,
                'is_manufacturable' => 0, 'is_returnable' => 0, 'is_qc_required' => 0,
                'supply_policy' => 'not_applicable', 'is_asset_item' => 0,
            ),
        );

        if (!isset($matrix[$itemType])) {
            return $matrix['raw_material'];
        }

        return $matrix[$itemType];
    }

    public function normalizeItemType(string $itemType): string
    {
        $itemType = strtolower(trim($itemType));

        return in_array($itemType, self::ITEM_TYPES, true) ? $itemType : 'raw_material';
    }

    public function normalizeSupplyPolicy(string $policy): string
    {
        $policy = strtolower(trim($policy));

        return in_array($policy, self::SUPPLY_POLICIES, true) ? $policy : 'buy';
    }

    /**
     * Translate the simplified Item Master contract into the operational
     * columns retained for stock, planning and manufacturing workflows.
     * Existing API consumers that already send the operational fields remain
     * supported when use_case/tracking are omitted.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function applySimplifiedContract(array $payload): array
    {
        if (array_key_exists('item_type', $payload) && !in_array((string) $payload['item_type'], self::ITEM_TYPES, true)) {
            throw new RuntimeException('Select one of Raw Materials, Packaging Materials or Finished Goods.');
        }

        // Batch/serial/expiry are retired from Item Masters and normal Inventory workflows.
        // Ignore legacy tracking payloads rather than allowing older screens to re-enable them.
        unset($payload['tracking']);
        $payload['batch_tracking_enabled'] = 0;
        $payload['serial_tracking_enabled'] = 0;
        $payload['expiry_tracking_enabled'] = 0;
        $payload['warranty_tracking_enabled'] = 0;

        if (!empty($payload['use_case']) && strtolower((string) $payload['use_case']) === 'service') {
            $payload['batch_tracking_enabled'] = 0;
            $payload['serial_tracking_enabled'] = 0;
            $payload['expiry_tracking_enabled'] = 0;
            $payload['warranty_tracking_enabled'] = 0;
        }

        return $payload;
    }

    /**
     * Merge payload with type defaults; apply hard rules.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function buildRoleFields(string $itemType, array $payload, bool $applyTypeDefaults = false): array
    {
        $itemType = $this->normalizeItemType($itemType);
        $defaults = $this->typeDefaults($itemType);

        $fields = array(
            'is_stockable' => $this->boolFromPayload($payload, 'is_stockable', $defaults['is_stockable']),
            'is_purchasable' => $this->boolFromPayload($payload, 'is_purchasable', $defaults['is_purchasable']),
            'is_saleable' => $this->boolFromPayload($payload, 'is_saleable', $defaults['is_saleable']),
            'is_manufacturable' => $this->boolFromPayload($payload, 'is_manufacturable', $defaults['is_manufacturable']),
            'is_returnable' => $this->boolFromPayload($payload, 'is_returnable', $defaults['is_returnable']),
            'is_qc_required' => $this->boolFromPayload($payload, 'is_qc_required', $defaults['is_qc_required']),
            'is_asset_item' => $this->boolFromPayload($payload, 'is_asset_item', $defaults['is_asset_item']),
            'supply_policy' => $this->normalizeSupplyPolicy(
                isset($payload['supply_policy']) ? (string) $payload['supply_policy'] : $defaults['supply_policy']
            ),
        );

        if ($applyTypeDefaults && $itemType === 'service_item') {
            $fields = array_merge($fields, $this->typeDefaults('service_item'));
        }

        $this->assertRoleCombination($itemType, $fields);

        if ((int) $fields['is_stockable'] === 0) {
            $fields['batch_tracking_enabled'] = 0;
            $fields['serial_tracking_enabled'] = 0;
            $fields['expiry_tracking_enabled'] = 0;
            $fields['warranty_tracking_enabled'] = 0;
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $fields
     */
    public function assertRoleCombination(string $itemType, array $fields): void
    {
        $itemType = $this->normalizeItemType($itemType);
        $stockable = (int) ($fields['is_stockable'] ?? 0);
        $manufacturable = (int) ($fields['is_manufacturable'] ?? 0);

        if ($itemType === 'service_item' && $stockable === 1) {
            throw new RuntimeException('Service items cannot be stockable.');
        }

        if ($stockable === 0 && $manufacturable === 1) {
            throw new RuntimeException('Non-stockable items cannot be manufacturable.');
        }
    }

    /**
     * @param array<string, mixed>|null $itemRow
     */
    public function assertStockOperationAllowed(?array $itemRow, string $operation): void
    {
        if (empty($itemRow)) {
            throw new RuntimeException('Item not found.');
        }

        $stockable = (int) ($itemRow['is_stockable'] ?? 1);
        $itemType = (string) ($itemRow['item_type'] ?? '');
        $status = (string) ($itemRow['status'] ?? 'active');

        if ($status !== 'active') {
            throw new RuntimeException('Item is not active.');
        }

        if ($itemType === 'service_item' || $stockable === 0) {
            throw new RuntimeException('Stock operations are not allowed for non-stockable items (' . $operation . ').');
        }
    }

    public function valuationOptionsForUi(): array
    {
        return array(
            'weighted_average' => array('label' => 'Weighted Average', 'supported' => true),
            'standard_cost' => array('label' => 'Standard Cost (reference only)', 'supported' => false),
            'fifo' => array('label' => 'FIFO (future — not applied in posting)', 'supported' => false),
            'lifo' => array('label' => 'LIFO (future — not applied in posting)', 'supported' => false),
        );
    }

    public function normalizeValuationMethod(string $method): string
    {
        $method = strtolower(trim($method));
        $allowed = array('weighted_average', 'standard_cost', 'fifo', 'lifo');

        return in_array($method, $allowed, true) ? $method : 'weighted_average';
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function boolFromPayload(array $payload, string $key, int $default): int
    {
        if (!array_key_exists($key, $payload)) {
            return $default ? 1 : 0;
        }

        return !empty($payload[$key]) ? 1 : 0;
    }
}
