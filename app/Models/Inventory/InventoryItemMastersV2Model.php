<?php

namespace App\Models\Inventory;

use RuntimeException;

/**
 * Item Masters V2. Item definitions are brand-wide; stock is NOT summarized as
 * global availability on this page. Brand context is the Factor brand code.
 * PHP 7.4.33 compatible.
 */
class InventoryItemMastersV2Model extends InventoryMastersModel
{
    private function textLength(string $value): int
    {
        if (function_exists('mb_strlen')) { return mb_strlen($value, 'UTF-8'); }
        $length = preg_match_all('/./us', $value);
        return $length !== false ? (int) $length : strlen($value);
    }

    private function scope(array $context): string
    {
        $brand = $this->scopeBrand($context);
        $branch = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        if ($this->brandMissing($brand) || $branch === '' || empty($context['can_access'])) {
            throw new RuntimeException('Choose an authorized Inventory company and branch.');
        }
        return $brand;
    }

    public function workspace(array $context, array $query = array()): array
    {
        $brand = $this->scope($context);
        $page = max(1, (int) ($query['page'] ?? 1));
        $size = min(50, max(10, (int) ($query['limit'] ?? 20)));
        $where = "i.brand_id=? AND i.status<>'archived'";
        $params = array($brand);
        $search = trim((string) ($query['search'] ?? ''));
        if ($search !== '') {
            $where .= ' AND (i.item_code LIKE ? OR i.item_name LIKE ? OR i.sku LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like; $params[] = $like; $params[] = $like;
        }
        $category = (int) ($query['category_id'] ?? 0);
        if ($category > 0) { $where .= ' AND i.category_id=?'; $params[] = $category; }
        $type = (string) ($query['item_type'] ?? '');
        if ($type !== '' && in_array($type, InventoryItemMasterPolicy::ITEM_TYPES, true)) {
            $where .= ' AND i.item_type=?'; $params[] = $type;
        }
        $status = (string) ($query['status'] ?? '');
        if (in_array($status, array('draft', 'active', 'inactive'), true)) {
            $where .= ' AND i.status=?'; $params[] = $status;
        }
        $count = (int) ($this->fetchOne("SELECT COUNT(*) total FROM inventory_items i WHERE {$where}", $params)['total'] ?? 0);
        $page = min($page, max(1, (int) ceil($count / $size)));
        $offset = ($page - 1) * $size;
        $rows = $this->fetchAll(
            "SELECT i.id,i.item_code,i.sku,i.item_name,i.item_type,i.supply_policy,i.category_id,i.unit_id,
                    i.is_stockable,i.is_purchasable,i.is_saleable,i.is_manufacturable,
                    i.batch_tracking_enabled,i.serial_tracking_enabled,i.expiry_tracking_enabled,
                    i.warranty_tracking_enabled,i.status,i.created_at,
                    c.category_name,u.unit_short_name
             FROM inventory_items i
             LEFT JOIN inventory_categories c ON c.id=i.category_id AND c.brand_id=i.brand_id
             LEFT JOIN inventory_units u ON u.id=i.unit_id AND u.brand_id=i.brand_id
             WHERE {$where} ORDER BY i.id DESC LIMIT {$size} OFFSET {$offset}", $params
        );
        $stats = $this->fetchOne(
            "SELECT COUNT(*) total, SUM(status='active') active,
                    SUM(status='draft') draft,
                    SUM(is_manufacturable=1) manufacturable,
                    SUM(batch_tracking_enabled=1 OR serial_tracking_enabled=1 OR expiry_tracking_enabled=1) tracked
             FROM inventory_items WHERE brand_id=? AND status<>'archived'", array($brand)
        );
        return array(
            'summary' => array(
                'items' => (int) ($stats['total'] ?? 0),
                'active' => (int) ($stats['active'] ?? 0),
                'draft' => (int) ($stats['draft'] ?? 0),
                'manufactured' => (int) ($stats['manufacturable'] ?? 0),
                'tracked' => (int) ($stats['tracked'] ?? 0),
            ),
            'items' => $rows, 'total' => $count, 'page' => $page, 'page_size' => $size,
            'categories' => $this->getCategories($context), 'units' => $this->getUnits($context),
            'item_types' => InventoryItemMasterPolicy::ITEM_TYPES,
            'type_defaults' => $this->getTypeDefaultsMatrix(),
        );
    }

    public function item(array $context, int $id): array
    {
        $brand = $this->scope($context);
        $item = $this->fetchOne('SELECT * FROM inventory_items WHERE id=? AND brand_id=? AND status<>\'archived\' LIMIT 1', array($id, $brand));
        if (!$item) { throw new RuntimeException('Item not found in your company.'); }
        $item['has_history'] = $this->hasHistory($brand, $id);
        return $item;
    }

    private function hasHistory(string $brand, int $id): bool
    {
        $checks = array(
            'inventory_stock_ledger' => 'item_id',
            'inventory_stock_balances' => 'item_id',
            'inventory_bom_version_lines' => 'component_item_id',
            'inventory_boms' => 'output_item_id',
        );
        foreach ($checks as $table => $field) {
            $row = $this->fetchOne("SELECT id FROM {$table} WHERE brand_id=? AND {$field}=? LIMIT 1", array($brand, $id));
            if ($row) { return true; }
        }
        return false;
    }

    private function referencedByBom(string $brand, int $id): bool
    {
        if ($this->fetchOne("SELECT id FROM inventory_bom_version_lines WHERE brand_id=? AND component_item_id=? LIMIT 1", array($brand, $id))) {
            return true;
        }
        return !empty($this->fetchOne("SELECT id FROM inventory_boms WHERE brand_id=? AND output_item_id=? LIMIT 1", array($brand, $id)));
    }

    public function saveItemV2(array $context, array $input): array
    {
        foreach (array('batch_tracking_enabled','serial_tracking_enabled','expiry_tracking_enabled','warranty_tracking_enabled') as $trackingField) {
            $input[$trackingField] = 0;
        }
        if (isset($input['item_type']) && !in_array((string)$input['item_type'], array('raw_material','packaging_material','finished_goods'), true)) {
            throw new \RuntimeException('Only Raw Materials, Packaging Materials and Finished Goods are supported.');
        }

        $brand = $this->scope($context);
        $id = max(0, (int) ($input['id'] ?? 0));
        $allowed = array('item_code', 'sku', 'item_name', 'description', 'category_id', 'unit_id',
            'item_type', 'supply_policy', 'status', 'hsn_code', 'tax_category', 'barcode_value',
            'standard_cost', 'standard_selling_price', 'reorder_level', 'minimum_order_quantity',
            'maximum_stock_level', 'lead_time_days', 'safety_stock', 'order_multiple',
            'batch_tracking_enabled', 'serial_tracking_enabled', 'expiry_tracking_enabled',
            'warranty_tracking_enabled', 'is_stockable', 'is_purchasable', 'is_saleable',
            'is_manufacturable', 'is_returnable', 'is_qc_required', 'is_asset_item',
            'valuation_method', 'weight_kg', 'length_cm', 'width_cm', 'height_cm');
        $payload = array_intersect_key($input, array_flip($allowed));
        $old = array();
        if ($id) {
            $old = $this->item($context, $id);
            // Merge the actual persisted fields: an edit cannot silently reset
            // tracking, supply roles, description, pricing or item category.
            $payload = array_merge(array_intersect_key($old, array_flip($allowed)), $payload);
        }
        // Existing saved items must also lose retired tracking flags after merge.
        foreach (array('batch_tracking_enabled','serial_tracking_enabled','expiry_tracking_enabled','warranty_tracking_enabled') as $field) {
            $payload[$field] = 0;
        }
        $payload['id'] = $id;
        $payload['item_name'] = trim((string) ($payload['item_name'] ?? ''));
        if ($payload['item_name'] === '' || $this->textLength($payload['item_name']) > 220) {
            throw new RuntimeException('Item name is required (maximum 220 characters).');
        }
        $payload['item_type'] = (string) ($payload['item_type'] ?? 'raw_material');
        if (!in_array($payload['item_type'], InventoryItemMasterPolicy::ITEM_TYPES, true)) {
            throw new RuntimeException('Select a valid item type.');
        }
        $status = (string) ($payload['status'] ?? 'draft');
        if (!in_array($status, array('draft', 'active', 'inactive'), true)) {
            throw new RuntimeException('Invalid item status.');
        }
        $code = strtoupper(trim((string) ($payload['item_code'] ?? '')));
        if ($code === '' && $id === 0) {
            $code = 'ITM-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        }
        if (!preg_match('/^[A-Z0-9][A-Z0-9._-]{0,99}$/', $code)) {
            throw new RuntimeException('Item code accepts letters, numbers, dots, hyphens and underscores.');
        }
        $payload['item_code'] = $code;
        if ($status === 'active' && (empty($payload['category_id']) || empty($payload['unit_id']) || trim((string) ($payload['description'] ?? '')) === '')) {
            throw new RuntimeException('Activation requires a category, stock unit and description. Save as Draft until complete.');
        }
        foreach (array('standard_cost', 'standard_selling_price', 'reorder_level', 'safety_stock', 'minimum_order_quantity', 'maximum_stock_level', 'lead_time_days', 'order_multiple') as $amount) {
            if (isset($payload[$amount]) && (!is_numeric($payload[$amount]) || (float) $payload[$amount] < 0)) {
                throw new RuntimeException(ucwords(str_replace('_', ' ', $amount)) . ' must be zero or more.');
            }
        }
        $payload['status'] = $status;
        if ($id && $status === 'inactive' && (string) ($old['status'] ?? '') !== 'inactive') {
            $stock = $this->fetchOne(
                "SELECT COALESCE(SUM(quantity_on_hand),0) on_hand,COALESCE(SUM(reserved_quantity),0) reserved
                 FROM inventory_stock_balances WHERE brand_id=? AND item_id=? AND status='active'",
                array($brand, $id)
            );
            if ((float) ($stock['on_hand'] ?? 0) > 0 || (float) ($stock['reserved'] ?? 0) > 0) {
                throw new RuntimeException('Item has physical stock or reservations; clear them before deactivation.');
            }
            if ($this->referencedByBom($brand, $id)) {
                throw new RuntimeException('This item is referenced by a BOM. Resolve the BOM relationship before deactivation.');
            }
        }
        if (!empty($payload['expiry_tracking_enabled']) && empty($payload['batch_tracking_enabled'])) {
            throw new RuntimeException('Expiry tracking requires batch tracking.');
        }
        if (!empty($payload['serial_tracking_enabled']) && empty($payload['is_stockable'])) {
            throw new RuntimeException('Non-stock items cannot require serial tracking.');
        }
        if ($id && $this->hasHistory($brand, $id)) {
            foreach (array('item_code', 'sku', 'unit_id', 'item_type', 'is_stockable',
                     'batch_tracking_enabled', 'serial_tracking_enabled', 'expiry_tracking_enabled',
                     'valuation_method', 'barcode_value') as $protected) {
                if ((string) ($old[$protected] ?? '') !== (string) ($payload[$protected] ?? '')) {
                    throw new RuntimeException('Cannot change ' . str_replace('_', ' ', $protected) . ' after stock or BOM activity.');
                }
            }
        }
        return $this->saveItem($context, $payload);
    }

    public function itemStatus(array $context, int $id, string $status): array
    {
        $this->scope($context);
        if (!in_array($status, array('active', 'inactive'), true)) {
            throw new RuntimeException('Invalid item status.');
        }
        $item = $this->item($context, $id);
        return $this->saveItemV2($context, array('id' => $id, 'status' => $status));
    }

    public function saveCategoryV2(array $context, array $payload): array
    {
        $brand = $this->scope($context);
        $id = (int) ($payload['id'] ?? 0);
        if ($id) {
            $old = $this->fetchOne('SELECT * FROM inventory_categories WHERE id=? AND brand_id=? LIMIT 1', array($id, $brand));
            if (!$old) { throw new RuntimeException('Category not found.'); }
            $payload = array_merge($old, $payload);
        }
        $name = trim((string) ($payload['category_name'] ?? ''));
        if ($name === '' || $this->textLength($name) > 180) { throw new RuntimeException('Category name is required (max 180 characters).'); }
        $code = strtoupper(trim((string) ($payload['category_code'] ?? '')));
        if ($code === '') { $code = 'CAT-' . strtoupper(bin2hex(random_bytes(4))); }
        if (!preg_match('/^[A-Z0-9][A-Z0-9._-]{0,79}$/', $code)) { throw new RuntimeException('Invalid category code.'); }
        $status = (string) ($payload['status'] ?? 'active');
        if (!in_array($status, array('active', 'inactive'), true)) { throw new RuntimeException('Invalid category status.'); }
        if ($id && $status === 'inactive') {
            $this->assertCategoryCanDeactivate($brand, $id);
        }
        return $this->saveCategory($context, array_merge($payload, array('category_code' => $code)));
    }

    private function assertCategoryCanDeactivate(string $brand, int $id): void
    {
        $child = $this->fetchOne("SELECT id FROM inventory_categories WHERE brand_id=? AND parent_id=? AND status='active' LIMIT 1", array($brand, $id));
        $item = $this->fetchOne("SELECT id FROM inventory_items WHERE brand_id=? AND category_id=? AND status='active' LIMIT 1", array($brand, $id));
        if ($child || $item) { throw new RuntimeException('Category is used by active items or subcategories.'); }
    }

    public function categoryStatus(array $context, int $id): array
    {
        $this->scope($context);
        return $this->toggleCategory($context, $id);
    }

    public function saveUnitV2(array $context, array $payload): array
    {
        $brand = $this->scope($context);
        $id = (int) ($payload['id'] ?? 0);
        if ($id) {
            $old = $this->fetchOne('SELECT * FROM inventory_units WHERE id=? AND brand_id=? LIMIT 1', array($id, $brand));
            if (!$old) { throw new RuntimeException('Unit not found.'); }
            $payload = array_merge($old, $payload);
            $used = $this->unitUsed($brand, $id);
            if ($used) {
                foreach (array('decimal_allowed', 'base_unit_id', 'conversion_factor') as $field) {
                    if ((string) ($old[$field] ?? '') !== (string) ($payload[$field] ?? '')) {
                        throw new RuntimeException('Cannot change unit conversion or decimals while items use this unit.');
                    }
                }
            }
        }
        $name = trim((string) ($payload['unit_name'] ?? ''));
        $short = strtoupper(trim((string) ($payload['unit_short_name'] ?? '')));
        if ($name === '' || $this->textLength($name) > 120 || !preg_match('/^[A-Z0-9][A-Z0-9._-]{0,39}$/', $short)) {
            throw new RuntimeException('Enter a unit name (max 120 characters) and valid abbreviation.');
        }
        $status = (string) ($payload['status'] ?? 'active');
        if (!in_array($status, array('active', 'inactive'), true)) { throw new RuntimeException('Invalid unit status.'); }
        $base = (int) ($payload['base_unit_id'] ?? 0);
        if ($base > 0) {
            if ($base === $id) { throw new RuntimeException('Unit cannot convert to itself.'); }
            $row = $this->fetchOne("SELECT id FROM inventory_units WHERE id=? AND brand_id=? AND status='active'", array($base, $brand));
            if (!$row) { throw new RuntimeException('Select an active base unit in this company.'); }
        }
        if (isset($payload['conversion_factor']) && (!is_numeric($payload['conversion_factor']) || (float) $payload['conversion_factor'] <= 0)) {
            throw new RuntimeException('Unit conversion factor must be greater than zero.');
        }
        if ($id && $status === 'inactive' && $this->unitUsed($brand, $id)) { throw new RuntimeException('Unit is used by items and cannot be deactivated.'); }
        if ($id && $base > 0) {
            $ancestor = $base;
            for ($depth = 0; $depth < 25 && $ancestor > 0; $depth++) {
                if ($ancestor === $id) { throw new RuntimeException('Unit conversion cannot contain a cycle.'); }
                $row = $this->fetchOne('SELECT base_unit_id FROM inventory_units WHERE brand_id=? AND id=? LIMIT 1', array($brand, $ancestor));
                $ancestor = (int) ($row['base_unit_id'] ?? 0);
            }
            if ($ancestor > 0) { throw new RuntimeException('Unit conversion hierarchy is too deep or cyclic.'); }
        }
        return $this->saveUnit($context, array_merge($payload, array('unit_short_name' => $short)));
    }

    private function unitUsed(string $brand, int $id): bool
    {
        $item = $this->fetchOne("SELECT id FROM inventory_items WHERE brand_id=? AND unit_id=? AND status<>'archived' LIMIT 1", array($brand, $id));
        if ($item) { return true; }
        $uom = $this->fetchOne('SELECT id FROM inventory_item_uoms WHERE brand_id=? AND uom_id=? LIMIT 1', array($brand, $id));
        if ($uom) { return true; }
        $base = $this->fetchOne("SELECT id FROM inventory_units WHERE brand_id=? AND base_unit_id=? AND status='active' LIMIT 1", array($brand, $id));
        return !empty($base);
    }

    public function unitStatus(array $context, int $id): array
    {
        $brand = $this->scope($context);
        $row = $this->fetchOne('SELECT id,status FROM inventory_units WHERE brand_id=? AND id=?', array($brand, $id));
        if (!$row) { throw new RuntimeException('Unit not found.'); }
        if ($row['status'] === 'active' && $this->unitUsed($brand, $id)) {
            throw new RuntimeException('Unit is used by items and cannot be deactivated.');
        }
        return $this->toggleUnit($context, $id);
    }
}
