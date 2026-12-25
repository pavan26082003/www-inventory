<?php

namespace App\Models\Inventory;

use RuntimeException;

/**
 * Runtime DDL is intentionally disabled.
 *
 * Apply DB/patches/2026_07_28_item_attribute_variant_customization_v3.sql
 * through the normal reviewed deployment process before using Item Masters v3.
 */
class InventoryItemMasterSchema extends InventoryBaseModel
{
    public function ensureSchema(): void
    {
        throw new RuntimeException(
            'Runtime Item Master schema changes are disabled. Apply the reviewed inventory_db patch before loading this feature.'
        );
    }
}
