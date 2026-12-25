<?php

namespace App\Models\Inventory;

use RuntimeException;

class InventoryMastersModel extends InventoryBaseModel
{
    public function __construct(?\mysqli $connection = null)
    {
        parent::__construct($connection);
    }

    public function getBootstrap(array $context): array
    {
        return array(
            'summary' => $this->getSummary($context),
            'categories' => $this->getCategories($context),
            'units' => $this->getUnits($context),
            'items' => $this->getItems($context),
            'warehouses' => $this->getWarehousesList($context),
            'locations' => $this->getLocationsList($context),
            'opening_stock' => $this->getOpeningStockRows($context),
            'dropdowns' => $this->getDropdowns($context),
            'type_defaults' => $this->getTypeDefaultsMatrix(),
            'valuation_options' => (new InventoryItemMasterPolicy())->valuationOptionsForUi(),
        );
    }

    public function getTypeDefaultsMatrix(): array
    {
        $policy = new InventoryItemMasterPolicy();
        $out = array();
        foreach (InventoryItemMasterPolicy::ITEM_TYPES as $type) {
            $out[$type] = $policy->typeDefaults($type);
        }
        return $out;
    }

    public function previewItemDefaults(array $context, array $payload): array
    {
        $policy = new InventoryItemMasterPolicy();
        $payload = $policy->applySimplifiedContract($payload);
        $itemType = $policy->normalizeItemType((string) ($payload['item_type'] ?? 'raw_material'));
        $merged = $policy->typeDefaults($itemType);
        $merged['item_type'] = $itemType;
        return array_merge($merged, array_intersect_key($payload, $merged));
    }

    public function getSummary(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0);

        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $items = $this->tableName('items');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');
        $balances = $this->tableName('stock_balances');

        $stockWhere = 'brand_id = ?';
        $stockParams = array($brandId);
        if ($branchId === '') {
            $stockWhere .= ' AND 1 = 0';
        } else {
            $stockWhere .= ' AND branch_id = ?';
            $stockParams[] = $branchId;
        }

        return array(
            'categories' => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$categories} WHERE brand_id = ? AND status != 'archived'", array($brandId))['total'] ?? 0),
            'units' => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$units} WHERE brand_id = ? AND status != 'archived'", array($brandId))['total'] ?? 0),
            'items' => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$items} WHERE brand_id = ? AND status != 'archived'", array($brandId))['total'] ?? 0),
            'warehouses' => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$warehouses} WHERE brand_id = ? AND status != 'archived'", array($brandId))['total'] ?? 0),
            'locations' => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$locations} WHERE brand_id = ? AND status != 'archived'", array($brandId))['total'] ?? 0),
            'stock_value' => (float) ($this->fetchOne("SELECT COALESCE(SUM(total_value), 0) AS total FROM {$balances} WHERE {$stockWhere}", $stockParams)['total'] ?? 0),
            'low_stock' => $this->countLowStock($context),
        );
    }

    private function countLowStock(array $context): int
    {
        $brandId = $this->scopeBrand($context);
        $items = $this->tableName('items');
        $balances = $this->tableName('stock_balances');

        $row = $this->fetchOne(
            "
            SELECT COUNT(*) AS total
            FROM {$items} i
            LEFT JOIN (
                SELECT brand_id, item_id, SUM(available_quantity) AS available_quantity
                FROM {$balances}
                WHERE brand_id = ?
                GROUP BY brand_id, item_id
            ) b ON b.item_id = i.id AND b.brand_id = i.brand_id
            WHERE i.brand_id = ?
              AND i.status = 'active'
              AND i.reorder_level > 0
              AND COALESCE(b.available_quantity, 0) <= i.reorder_level
            ",
            array($brandId, $brandId)
        );

        return (int) ($row['total'] ?? 0);
    }

    public function getCategories(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $categories = $this->tableName('categories');

        $rows = $this->fetchAll(
            "
            SELECT
                c.*,
                p.category_name AS parent_name,
                (
                    SELECT COUNT(*)
                    FROM inventory_items i
                    WHERE i.category_id = c.id
                      AND i.status != 'archived'
                ) AS item_count,
                (
                    SELECT COUNT(*)
                    FROM {$categories} ch
                    WHERE ch.parent_id = c.id
                      AND ch.status != 'archived'
                ) AS child_count
            FROM {$categories} c
            LEFT JOIN {$categories} p ON p.id = c.parent_id
            WHERE c.brand_id = ?
              AND c.status != 'archived'
            ORDER BY c.sort_order ASC, c.category_name ASC
            ",
            array($brandId)
        );

        $byId = array();
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }

        foreach ($rows as &$row) {
            $path = array($row['category_name']);
            $pid = (int) ($row['parent_id'] ?? 0);
            $guard = 0;
            while ($pid > 0 && isset($byId[$pid]) && $guard < 20) {
                array_unshift($path, $byId[$pid]['category_name']);
                $pid = (int) ($byId[$pid]['parent_id'] ?? 0);
                $guard++;
            }
            $row['category_path'] = implode(' / ', $path);
            $row['depth'] = max(0, count($path) - 1);
        }
        unset($row);

        return $rows;
    }

    public function saveCategory(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);

        $name = $this->safeString($payload['category_name'] ?? ($payload['name'] ?? ''));
        $suppliedCode = strtoupper($this->safeString($payload['category_code'] ?? ($payload['code'] ?? '')));
        $parentId = (int) ($payload['parent_id'] ?? 0);

        if ($name === '') {
            throw new RuntimeException('Category name is required.');
        }

        $table = $this->tableName('categories');
        if ($suppliedCode === '') {
            $code = $this->unusedMasterCode($table, 'category_code', $brandId, $this->generateCode('CAT', $name), $id, 80);
        } else {
            if (strlen($suppliedCode) > 80) {
                throw new RuntimeException('Category code must be 80 characters or fewer.');
            }
            $code = $suppliedCode;
            $this->assertMasterCodeAvailable($table, 'category_code', $brandId, $code, $id, 'A category with this code already exists.');
        }

        if ($id > 0 && $parentId === $id) {
            throw new RuntimeException('A category cannot be its own parent.');
        }

        if ($parentId > 0) {
            $this->assertValidCategoryParent($brandId, $id, $parentId);
        }

        $data = array(
            'brand_id' => $brandId,
            'parent_id' => $parentId > 0 ? $parentId : null,
            'category_code' => $code,
            'category_name' => $name,
            'description' => $this->nullIfEmpty($payload['description'] ?? ''),
            'sort_order' => (int) ($payload['sort_order'] ?? 0),
            'status' => $this->safeString($payload['status'] ?? 'active') ?: 'active',
            'updated_by_user_id' => $userId,
        );

        if ($id > 0) {
            unset($data['brand_id']);
            $ok = $this->updateRows($table, $data, array('id' => $id, 'brand_id' => $brandId));
            if (!$ok) {
                throw new RuntimeException('Unable to update category.');
            }
            $savedId = $id;
            $action = 'inventory.category.updated';
        } else {
            $data['created_by_user_id'] = $userId;
            $data['created_at'] = $this->now();
            $savedId = $this->insertRow($table, $data);
            if ($savedId <= 0) {
                throw new RuntimeException('Unable to create category. Check duplicate category code.');
            }
            $action = 'inventory.category.created';
        }

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => $context['branch_id'] ?? null,
            'user_id' => $userId,
            'action_key' => $action,
            'record_table' => $table,
            'record_id' => $savedId,
            'new_data' => $data,
        ));

        return array('id' => $savedId);
    }

    public function toggleCategory(array $context, int $id): array
    {
        $brandId = $this->scopeBrand($context);
        $table = $this->tableName('categories');
        $row = $this->fetchOne("SELECT id, status FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", array($id, $brandId));

        if (empty($row)) {
            throw new RuntimeException('Category not found.');
        }

        $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';

        if ($newStatus === 'inactive') {
            $childCount = (int) ($this->fetchOne(
                "SELECT COUNT(*) AS c FROM {$table} WHERE parent_id = ? AND brand_id = ? AND status = 'active'",
                array($id, $brandId)
            )['c'] ?? 0);
            $itemCount = (int) ($this->fetchOne(
                "SELECT COUNT(*) AS c FROM inventory_items WHERE category_id = ? AND brand_id = ? AND status = 'active'",
                array($id, $brandId)
            )['c'] ?? 0);
            if ($childCount > 0 || $itemCount > 0) {
                throw new RuntimeException('Cannot deactivate category with active children or items. Move or deactivate them first.');
            }
        }

        $this->updateRows($table, array(
            'status' => $newStatus,
            'updated_by_user_id' => (int) ($context['user_id'] ?? 0),
        ), array('id' => $id, 'brand_id' => $brandId));

        return array('id' => $id, 'status' => $newStatus);
    }

    public function getUnits(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $units = $this->tableName('units');

        return $this->fetchAll(
            "
            SELECT
                u.id,
                u.brand_id,
                u.unit_name,
                u.unit_short_name,
                u.decimal_allowed,
                u.base_unit_id,
                u.conversion_factor,
                u.description,
                u.status,
                b.unit_name AS base_unit_name
            FROM {$units} u
            LEFT JOIN {$units} b ON b.id = u.base_unit_id
            WHERE u.brand_id = ?
              AND u.status != 'archived'
            ORDER BY u.unit_name ASC
            ",
            array($brandId)
        );
    }

    public function saveUnit(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);

        $name = $this->safeString($payload['unit_name'] ?? ($payload['name'] ?? ''));
        $short = strtoupper($this->safeString($payload['unit_short_name'] ?? ($payload['short'] ?? '')));

        if ($name === '' || $short === '') {
            throw new RuntimeException('Unit name and short name are required.');
        }
        if (strlen($short) > 40) {
            throw new RuntimeException('Unit abbreviation must be 40 characters or fewer.');
        }

        $table = $this->tableName('units');
        $this->assertMasterCodeAvailable($table, 'unit_short_name', $brandId, $short, $id, 'A unit with this abbreviation already exists.');

        $data = array(
            'brand_id' => $brandId,
            'unit_name' => $name,
            'unit_short_name' => $short,
            'decimal_allowed' => !empty($payload['decimal_allowed']) ? 1 : 0,
            'base_unit_id' => (int) ($payload['base_unit_id'] ?? 0) > 0 ? (int) $payload['base_unit_id'] : null,
            'conversion_factor' => $this->numeric($payload['conversion_factor'] ?? 1) > 0 ? $this->numeric($payload['conversion_factor'] ?? 1) : 1,
            'description' => $this->nullIfEmpty($payload['description'] ?? ''),
            'status' => $this->safeString($payload['status'] ?? 'active') ?: 'active',
            'updated_by_user_id' => $userId,
        );

        if ($id > 0) {
            unset($data['brand_id']);
            $ok = $this->updateRows($table, $data, array('id' => $id, 'brand_id' => $brandId));
            if (!$ok) {
                throw new RuntimeException('Unable to update unit.');
            }
            $savedId = $id;
            $action = 'inventory.unit.updated';
        } else {
            $data['created_by_user_id'] = $userId;
            $data['created_at'] = $this->now();
            $savedId = $this->insertRow($table, $data);
            if ($savedId <= 0) {
                throw new RuntimeException('Unable to create unit. Check duplicate short name.');
            }
            $action = 'inventory.unit.created';
        }

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => $context['branch_id'] ?? null,
            'user_id' => $userId,
            'action_key' => $action,
            'record_table' => $table,
            'record_id' => $savedId,
            'new_data' => $data,
        ));

        return array('id' => $savedId);
    }

    public function toggleUnit(array $context, int $id): array
    {
        $brandId = $this->scopeBrand($context);
        $table = $this->tableName('units');
        $row = $this->fetchOne("SELECT id, status FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", array($id, $brandId));

        if (empty($row)) {
            throw new RuntimeException('Unit not found.');
        }

        $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';

        $this->updateRows($table, array(
            'status' => $newStatus,
            'updated_by_user_id' => (int) ($context['user_id'] ?? 0),
        ), array('id' => $id, 'brand_id' => $brandId));

        return array('id' => $id, 'status' => $newStatus);
    }

    public function getItems(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $items = $this->tableName('items');
        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $balances = $this->tableName('stock_balances');

        return $this->fetchAll(
            "
            SELECT
                i.*,
                c.category_name,
                c.category_code,
                u.unit_name,
                u.unit_short_name,
                COALESCE(SUM(b.quantity_on_hand), 0) AS quantity_on_hand,
                COALESCE(SUM(b.reserved_quantity), 0) AS reserved_quantity,
                COALESCE(SUM(b.available_quantity), 0) AS available_quantity,
                COALESCE(SUM(b.total_value), 0) AS stock_value
            FROM {$items} i
            LEFT JOIN {$categories} c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN {$units} u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            LEFT JOIN {$balances} b
                ON b.item_id = i.id
               AND b.brand_id = i.brand_id
            WHERE i.brand_id = ?
              AND i.status != 'archived'
            GROUP BY i.id
            ORDER BY i.created_at DESC, i.item_name ASC
            ",
            array($brandId)
        );
    }

    public function getItemDetails(array $context, int $id): array
    {
        $brandId = $this->scopeBrand($context);
        $row = $this->fetchOne(
            "SELECT i.*, c.category_name, c.category_code, u.unit_name, u.unit_short_name,
                    COALESCE(SUM(b.quantity_on_hand), 0) AS quantity_on_hand,
                    COALESCE(SUM(b.reserved_quantity), 0) AS reserved_quantity,
                    COALESCE(SUM(b.available_quantity), 0) AS available_quantity,
                    COALESCE(SUM(b.total_value), 0) AS stock_value
             FROM inventory_items i
             LEFT JOIN inventory_categories c ON c.id = i.category_id AND c.brand_id = i.brand_id
             LEFT JOIN inventory_units u ON u.id = i.unit_id AND u.brand_id = i.brand_id
             LEFT JOIN inventory_stock_balances b ON b.item_id = i.id AND b.brand_id = i.brand_id
             WHERE i.id = ? AND i.brand_id = ? AND i.status != 'archived'
             GROUP BY i.id LIMIT 1",
            array($id, $brandId)
        );
        if (empty($row)) {
            throw new RuntimeException('Item not found.');
        }

        $ext = new InventoryItemMasterModel($this->db);
        $row['uoms'] = $ext->getItemUoms($context, $id);
        $row['stock_locations'] = $this->fetchAll(
            "SELECT b.id, b.warehouse_id, b.location_id, b.quantity_on_hand,
                    b.reserved_quantity, b.available_quantity, b.batch_id, b.serial_id,
                    w.warehouse_code, w.warehouse_name,
                    l.location_code, l.location_name
             FROM inventory_stock_balances b
             LEFT JOIN inventory_warehouses w ON w.id=b.warehouse_id AND w.brand_id=b.brand_id
             LEFT JOIN inventory_warehouse_locations l ON l.id=b.location_id AND l.brand_id=b.brand_id
             WHERE b.brand_id=? AND b.item_id=? AND b.status='active'
             ORDER BY b.available_quantity DESC, w.warehouse_name, l.location_name LIMIT 100",
            array($brandId, $id)
        );
        $row['recent_activity'] = $this->fetchAll(
            "SELECT sl.id, sl.movement_date, sl.movement_type, sl.reference_type,
                    sl.reference_id, sl.quantity_in, sl.quantity_out, sl.balance_after,
                    sl.remarks, w.warehouse_name, l.location_name
             FROM inventory_stock_ledger sl
             LEFT JOIN inventory_warehouses w ON w.id=sl.warehouse_id AND w.brand_id=sl.brand_id
             LEFT JOIN inventory_warehouse_locations l ON l.id=sl.location_id AND l.brand_id=sl.brand_id
             WHERE sl.brand_id=? AND sl.item_id=?
             ORDER BY sl.movement_date DESC, sl.id DESC LIMIT 30",
            array($brandId, $id)
        );
        $row['bom_summary'] = $this->fetchOne(
            "SELECT b.id AS bom_id, b.bom_code, b.bom_name, b.status,
                    b.current_approved_version_id,
                    v.version_no, v.output_quantity,
                    (SELECT COUNT(*) FROM inventory_bom_version_lines bl WHERE bl.bom_version_id=v.id) AS component_count
             FROM inventory_boms b
             LEFT JOIN inventory_bom_versions v ON v.id=COALESCE(b.current_approved_version_id,
                 (SELECT v2.id FROM inventory_bom_versions v2 WHERE v2.brand_id=b.brand_id AND v2.bom_id=b.id ORDER BY v2.version_no DESC, v2.id DESC LIMIT 1))
             WHERE b.brand_id=? AND b.output_item_id=? AND b.status<>'archived' LIMIT 1",
            array($brandId, $id)
        );
        return $row;
    }

    public function saveItem(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);
        $policy = new InventoryItemMasterPolicy();
        $payload = $policy->applySimplifiedContract($payload);
        $ext = new InventoryItemMasterModel($this->db);

        $name = $this->safeString($payload['item_name'] ?? ($payload['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Item name is required.');
        }
        $code = strtoupper($this->safeString($payload['item_code'] ?? ''));
        if ($code === '') {
            $code = $this->nextItemCode($brandId);
        } elseif (strlen($code) > 100) {
            throw new RuntimeException('Item code must be 100 characters or fewer.');
        }
        $sku = $this->nullIfEmpty($payload['sku'] ?? '');
        $table = $this->tableName('items');
        $this->assertMasterCodeAvailable($table, 'item_code', $brandId, $code, $id, 'An item with this code already exists.');
        if ($sku !== null) {
            if (strlen($sku) > 120) {
                throw new RuntimeException('SKU must be 120 characters or fewer.');
            }
            $this->assertMasterCodeAvailable($table, 'sku', $brandId, $sku, $id, 'An item with this SKU already exists.');
        }
        $existingItem = array();
        if ($id > 0) {
            $existingItem = $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", array($id, $brandId));
            if (empty($existingItem)) {
                throw new RuntimeException('Item not found.');
            }
        }
        $editValue = static function (string $key, $default = null) use (&$payload, $existingItem, $id) {
            if (array_key_exists($key, $payload)) {
                return $payload[$key];
            }
            if ($id > 0 && array_key_exists($key, $existingItem)) {
                return $existingItem[$key];
            }
            return $default;
        };

        $rawItemType = strtolower(trim((string) $editValue('item_type', 'raw_material')));
        if (!in_array($rawItemType, array('raw_material', 'finished_goods', 'packaging_material'), true)) {
            throw new RuntimeException('Choose Raw Material, Finished Goods or Packaging Material.');
        }
        $itemType = $rawItemType;
        $valuation = $policy->normalizeValuationMethod((string) $editValue('valuation_method', 'weighted_average'));
        $categoryId = (int) $editValue('category_id', 0);
        $unitId = (int) $editValue('unit_id', 0);

        if ($categoryId <= 0) {
            throw new RuntimeException('A category is required.');
        }
        $this->assertItemReference('inventory_categories', $categoryId, $brandId, 'Category', true);
        $this->assertItemReference('inventory_units', $unitId, $brandId, 'Stock UOM', true);

        $roles = $policy->buildRoleFields($itemType, $payload, $itemType === 'service_item');
        if ((int) $roles['is_stockable'] === 1 && $unitId <= 0) {
            throw new RuntimeException('Stock UOM is required for stockable items.');
        }

        $batch = !empty($editValue('batch_tracking_enabled', 0)) ? 1 : 0;
        $serial = !empty($editValue('serial_tracking_enabled', 0)) ? 1 : 0;
        $expiry = !empty($editValue('expiry_tracking_enabled', 0)) ? 1 : 0;
        $warranty = !empty($editValue('warranty_tracking_enabled', 0)) ? 1 : 0;
        $batch = $serial = $expiry = $warranty = 0; // retired item-tracking policy
        if ((int) $roles['is_stockable'] === 0) {
            $batch = $serial = $expiry = $warranty = 0;
        }
        if ($id > 0 && (
            $batch !== (int) ($existingItem['batch_tracking_enabled'] ?? 0) ||
            $serial !== (int) ($existingItem['serial_tracking_enabled'] ?? 0) ||
            $expiry !== (int) ($existingItem['expiry_tracking_enabled'] ?? 0)
        )) {
            $balances = $this->fetchOne('SELECT id FROM inventory_stock_balances WHERE brand_id = ? AND item_id = ? LIMIT 1', array($brandId, $id));
            $history = $this->fetchOne('SELECT id FROM inventory_stock_ledger WHERE brand_id = ? AND item_id = ? LIMIT 1', array($brandId, $id));
            if ($balances || $history) {
                throw new RuntimeException('Stock tracking cannot be changed after stock or ledger activity exists. Use a controlled stock migration.');
            }
        }

        $desiredStatus = $this->safeString($editValue('status', 'active')) ?: 'active';
        $description = $this->nullIfEmpty($payload['description'] ?? '');
        $data = array(
            'brand_id' => $brandId,
            'item_code' => $code,
            'sku' => $this->nullIfEmpty($editValue('sku', '')),
            'item_name' => $name,
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'unit_id' => $unitId > 0 ? $unitId : null,
            'item_type' => $itemType,
            'supply_policy' => $roles['supply_policy'],
            'hsn_code' => $this->nullIfEmpty($editValue('hsn_code', '')),
            'tax_category' => $this->nullIfEmpty($payload['tax_category'] ?? ''),
            'barcode_value' => $id > 0 ? ($existingItem['barcode_value'] ?? null) : null, // Codes & Labels owns assignments
            'description' => $this->nullIfEmpty($editValue('description', '')),
            'standard_cost' => $this->numeric($editValue('standard_cost', 0)),
            'standard_selling_price' => $this->numeric($editValue('standard_selling_price', 0)),
            'reorder_level' => $this->numeric($editValue('reorder_level', 0)),
            'minimum_order_quantity' => $this->numeric($editValue('minimum_order_quantity', 0)),
            'maximum_stock_level' => $this->numeric($editValue('maximum_stock_level', 0)),
            'lead_time_days' => (int) $editValue('lead_time_days', 0),
            'safety_stock' => $this->numeric($editValue('safety_stock', 0)),
            'order_multiple' => $this->numeric($editValue('order_multiple', 0)),
            'batch_tracking_enabled' => 0,
            'serial_tracking_enabled' => 0,
            'expiry_tracking_enabled' => 0,
            'warranty_tracking_enabled' => 0,
            'is_asset_item' => (int) $roles['is_asset_item'],
            'is_stockable' => (int) $roles['is_stockable'],
            'is_purchasable' => (int) $roles['is_purchasable'],
            'is_saleable' => (int) $roles['is_saleable'],
            'is_manufacturable' => (int) $roles['is_manufacturable'],
            'is_returnable' => (int) $roles['is_returnable'],
            'is_qc_required' => (int) $roles['is_qc_required'],
            'valuation_method' => $valuation,
            'weight_kg' => ($editValue('weight_kg', null) !== '' && $editValue('weight_kg', null) !== null) ? $this->numeric($editValue('weight_kg')) : null,
            'length_cm' => ($editValue('length_cm', null) !== '' && $editValue('length_cm', null) !== null) ? $this->numeric($editValue('length_cm')) : null,
            'width_cm' => ($editValue('width_cm', null) !== '' && $editValue('width_cm', null) !== null) ? $this->numeric($editValue('width_cm')) : null,
            'height_cm' => ($editValue('height_cm', null) !== '' && $editValue('height_cm', null) !== null) ? $this->numeric($editValue('height_cm')) : null,
            'status' => $desiredStatus,
            'updated_by_user_id' => $userId,
        );

        $this->beginTransaction();
        try {
            if ($id > 0) {
                $old = $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", array($id, $brandId));
                if (empty($old)) {
                    throw new RuntimeException('Item not found.');
                }
                unset($data['brand_id']);
                if (!$this->updateRows($table, $data, array('id' => $id, 'brand_id' => $brandId))) {
                    throw new RuntimeException('Unable to update item.');
                }
                $savedId = $id;
                $action = 'inventory.item.updated';
            } else {
                $old = array();
                $data['created_by_user_id'] = $userId;
                $data['created_at'] = $this->now();
                $savedId = $this->insertRow($table, $data);
                if ($savedId <= 0) {
                    throw new RuntimeException('Unable to create item. Check duplicate item code, SKU or variant.');
                }
                $action = 'inventory.item.created';
            }

            if ($unitId > 0) {
                $ext->ensureStockUomRow($brandId, $savedId, $unitId, $userId);
            }
            if (isset($payload['uoms']) && is_array($payload['uoms'])) {
                $ext->replaceItemUoms($context, $savedId, $payload['uoms']);
            }

            $this->addInventoryAuditLog(array(
                'brand_id' => $brandId,
                'branch_id' => $context['branch_id'] ?? null,
                'user_id' => $userId,
                'action_key' => $action,
                'record_table' => $table,
                'record_id' => $savedId,
                'old_data' => $old,
                'new_data' => array_merge($data, array('uoms' => $payload['uoms'] ?? array())),
            ));
            $this->commit();
            return array('id' => $savedId);
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    private function assertItemReference(string $table, int $id, string $brandId, string $label, bool $mustBeActive): array
    {
        if ($id <= 0) {
            return array();
        }
        $sql = "SELECT * FROM {$table} WHERE id = ? AND brand_id = ?";
        if ($mustBeActive) {
            $sql .= " AND status = 'active'";
        }
        $sql .= " LIMIT 1";
        $row = $this->fetchOne($sql, array($id, $brandId));
        if (empty($row)) {
            throw new RuntimeException($label . ' is invalid, inactive or belongs to another brand.');
        }
        return $row;
    }

    public function toggleItem(array $context, int $id): array
    {
        $brandId = $this->scopeBrand($context);
        $table = $this->tableName('items');
        $row = $this->fetchOne("SELECT id, status FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", array($id, $brandId));

        if (empty($row)) {
            throw new RuntimeException('Item not found.');
        }

        $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';

        $this->updateRows($table, array(
            'status' => $newStatus,
            'updated_by_user_id' => (int) ($context['user_id'] ?? 0),
        ), array('id' => $id, 'brand_id' => $brandId));

        return array('id' => $id, 'status' => $newStatus);
    }

    public function getOpeningStockRows(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $opening = $this->tableName('opening_stock');
        $openingItems = $this->tableName('opening_stock_items');
        $items = $this->tableName('items');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');

        return $this->fetchAll(
            "
            SELECT
                oi.id,
                o.id AS opening_stock_id,
                o.opening_no,
                o.opening_date,
                o.posting_status,
                oi.warehouse_id,
                oi.location_id,
                oi.item_id,
                oi.batch_id,
                oi.serial_id,
                oi.quantity,
                oi.unit_cost,
                oi.total_value,
                i.item_name,
                i.item_code,
                i.sku,
                w.warehouse_name,
                l.location_name,
                l.location_code
            FROM {$openingItems} oi
            INNER JOIN {$opening} o ON o.id = oi.opening_stock_id
            INNER JOIN {$items} i ON i.id = oi.item_id
            INNER JOIN {$warehouses} w ON w.id = oi.warehouse_id
            LEFT JOIN {$locations} l ON l.id = oi.location_id
            WHERE oi.brand_id = ?
            ORDER BY o.opening_date DESC, oi.id DESC
            LIMIT 200
            ",
            array($brandId)
        );
    }

    public function saveOpeningStock(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);

        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $locationId = (int) ($payload['location_id'] ?? 0);
        $itemId = (int) ($payload['item_id'] ?? 0);
        $quantity = $this->numeric($payload['quantity'] ?? 0);
        $unitCost = $this->numeric($payload['unit_cost'] ?? 0);
        $openingDate = $this->safeString($payload['opening_date'] ?? $this->today());
        $remarks = $this->nullIfEmpty($payload['remarks'] ?? '');
        $idempotencyKey = substr(trim((string) ($payload['idempotency_key'] ?? '')), 0, 180);
        $batchNo = strtoupper(trim((string) ($payload['batch_no'] ?? ($payload['internal_batch_no'] ?? ''))));
        $batchId = (int) ($payload['batch_id'] ?? 0);
        $manufacturingDate = $this->nullIfEmpty($payload['manufacturing_date'] ?? '');
        $expiryDate = $this->nullIfEmpty($payload['expiry_date'] ?? '');
        $serials = $this->normalizeOpeningSerials($payload);

        if ($warehouseId <= 0 || $itemId <= 0 || $quantity <= 0) {
            throw new RuntimeException('Warehouse, item and quantity are required.');
        }
        if ($locationId <= 0) {
            throw new RuntimeException('A stock-holding location is required for opening stock.');
        }

        $itemRow = $this->fetchOne(
            "SELECT id, item_type, is_stockable, status, unit_id,
                    batch_tracking_enabled, serial_tracking_enabled, expiry_tracking_enabled
             FROM inventory_items WHERE id = ? AND brand_id = ? LIMIT 1",
            array($itemId, $brandId)
        );
        (new InventoryItemMasterPolicy())->assertStockOperationAllowed($itemRow, 'opening_stock');

        $batchTracked = (int) ($itemRow['batch_tracking_enabled'] ?? 0) === 1;
        $serialTracked = (int) ($itemRow['serial_tracking_enabled'] ?? 0) === 1;
        $expiryTracked = (int) ($itemRow['expiry_tracking_enabled'] ?? 0) === 1;

        if ($serialTracked) {
            if (empty($serials)) {
                throw new RuntimeException('Serial numbers are required for serial-controlled opening stock.');
            }
            if (count($serials) !== (int) round($quantity)) {
                throw new RuntimeException('Serial count mismatch: opening quantity must equal the number of serial numbers.');
            }
            $quantity = (float) count($serials);
        } elseif (!empty($serials)) {
            throw new RuntimeException('Serial numbers were supplied for an item that is not serial-controlled.');
        }

        if ($batchTracked && $batchId <= 0 && $batchNo === '') {
            throw new RuntimeException('An internal batch number is required for batch-controlled opening stock.');
        }
        if ($expiryTracked && ($expiryDate === null || $expiryDate === '')) {
            throw new RuntimeException('Expiry date is required for expiry-controlled opening stock and cannot be omitted.');
        }
        if ($expiryDate !== null && $expiryDate !== '' && !$this->isValidDateYmd($expiryDate)) {
            throw new RuntimeException('Invalid expiry date.');
        }
        if ($manufacturingDate !== null && $manufacturingDate !== '' && !$this->isValidDateYmd($manufacturingDate)) {
            throw new RuntimeException('Invalid manufacturing date.');
        }
        if ($expiryDate !== null && $expiryDate !== '' && $expiryDate < $this->today()) {
            throw new RuntimeException('Expired batches cannot be posted as normal opening stock.');
        }

        $txnUomId = (int) ($payload['transaction_uom_id'] ?? ($payload['uom_id'] ?? 0));
        $qtyResolved = (new InventoryItemMasterModel())->resolvePostedQuantity(
            $context,
            $itemId,
            $quantity,
            $txnUomId > 0 ? $txnUomId : null,
            'purchase'
        );
        $quantity = $this->numeric($qtyResolved['stock_qty'] ?? $quantity);
        if ($quantity <= 0) {
            throw new RuntimeException('Converted stock quantity must be greater than zero.');
        }
        if ($serialTracked && (int) round($quantity) !== count($serials)) {
            throw new RuntimeException('Serial count mismatch after UOM conversion.');
        }

        $totalValue = $quantity * $unitCost;
        $fiscalYearId = (int) ($payload['fiscal_year_id'] ?? 1);
        $periodId = (int) ($payload['financial_period_id'] ?? 1);
        $operationKey = 'opening_stock';

        $this->beginTransaction();

        try {
            if ($idempotencyKey !== '') {
                $claimed = $this->claimOpeningIdempotency($brandId, $operationKey, $idempotencyKey, $userId);
                if (is_array($claimed)) {
                    $this->commit();
                    return $claimed;
                }
            }

            $location = $this->fetchOne(
                "SELECT id, is_stock_holding, is_quarantine, status
                 FROM inventory_warehouse_locations
                 WHERE id = ? AND brand_id = ? AND warehouse_id = ? LIMIT 1",
                array($locationId, $brandId, $warehouseId)
            );
            if (empty($location) || (string) ($location['status'] ?? '') !== 'active') {
                throw new RuntimeException('Opening stock location is invalid or inactive.');
            }
            if ((int) ($location['is_stock_holding'] ?? 0) !== 1) {
                throw new RuntimeException('Opening stock requires a stock-holding location.');
            }
            if ((int) ($location['is_quarantine'] ?? 0) === 1) {
                throw new RuntimeException('Opening stock cannot post into a quarantine location as normal available stock.');
            }

            if ($batchTracked || $batchNo !== '' || $batchId > 0) {
                $batchId = $this->resolveOpeningBatchId(
                    $brandId,
                    $userId,
                    $itemId,
                    $batchId,
                    $batchNo,
                    $manufacturingDate,
                    $expiryDate,
                    $expiryTracked
                );
            } else {
                $batchId = 0;
            }

            $openingTable = $this->tableName('opening_stock');
            $openingItemsTable = $this->tableName('opening_stock_items');
            $vouchersTable = $this->tableName('stock_vouchers');
            $voucherItemsTable = $this->tableName('stock_voucher_items');
            $ledgerTable = $this->tableName('stock_ledger');

            $openingNo = $this->nextDocumentNo('OPEN', $openingTable, 'opening_no', $brandId);
            $voucherNo = $openingNo;

            $openingId = $this->insertRow($openingTable, array(
                'brand_id' => $brandId,
                'branch_id' => (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null,
                'fiscal_year_id' => $fiscalYearId,
                'opening_no' => $openingNo,
                'opening_date' => $openingDate,
                'posting_status' => 'posted',
                'remarks' => $remarks,
                'created_by_user_id' => $userId,
                'posted_by_user_id' => $userId,
                'posted_at' => $this->now(),
                'created_at' => $this->now(),
            ));

            if ($openingId <= 0) {
                throw new RuntimeException('Unable to create opening stock header.');
            }

            $voucherId = $this->insertRow($vouchersTable, array(
                'brand_id' => $brandId,
                'branch_id' => (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null,
                'fiscal_year_id' => $fiscalYearId,
                'financial_period_id' => $periodId,
                'voucher_no' => $voucherNo,
                'voucher_type' => 'opening',
                'voucher_date' => $openingDate,
                'source_module' => 'inventory',
                'reference_type' => 'opening_stock',
                'reference_id' => $openingId,
                'to_warehouse_id' => $warehouseId,
                'approval_status' => 'approved',
                'remarks' => $remarks,
                'status' => 'posted',
                'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
                'created_by_user_id' => $userId,
                'approved_by_user_id' => $userId,
                'approved_at' => $this->now(),
                'posted_by_user_id' => $userId,
                'posted_at' => $this->now(),
                'created_at' => $this->now(),
            ));

            if ($voucherId <= 0) {
                throw new RuntimeException('Unable to create stock voucher.');
            }

            $this->updateRows($openingTable, array('stock_voucher_id' => $voucherId), array('id' => $openingId, 'brand_id' => $brandId));

            $unitId = $this->getItemUnitId($itemId);
            $postedSerialIds = array();
            $lineDefs = array();

            if ($serialTracked) {
                foreach ($serials as $serialNo) {
                    $serialId = $this->createOpeningSerial(
                        $brandId,
                        $userId,
                        $itemId,
                        $batchId,
                        $warehouseId,
                        $locationId,
                        $serialNo,
                        $openingId
                    );
                    $postedSerialIds[] = $serialId;
                    $lineDefs[] = array('qty' => 1.0, 'batch_id' => $batchId > 0 ? $batchId : null, 'serial_id' => $serialId);
                }
            } else {
                $lineDefs[] = array(
                    'qty' => $quantity,
                    'batch_id' => $batchId > 0 ? $batchId : null,
                    'serial_id' => null,
                );
            }

            $firstOpeningItemId = 0;
            $firstVoucherItemId = 0;
            $firstLedgerId = 0;
            $balanceAfter = 0.0;

            foreach ($lineDefs as $line) {
                $lineQty = $this->numeric($line['qty']);
                $lineBatchId = $line['batch_id'];
                $lineSerialId = $line['serial_id'];
                $lineValue = $lineQty * $unitCost;

                $openingItemId = $this->insertRow($openingItemsTable, array(
                    'brand_id' => $brandId,
                    'opening_stock_id' => $openingId,
                    'warehouse_id' => $warehouseId,
                    'location_id' => $locationId,
                    'item_id' => $itemId,
                    'batch_id' => $lineBatchId,
                    'serial_id' => $lineSerialId,
                    'quantity' => $lineQty,
                    'unit_cost' => $unitCost,
                    'total_value' => $lineValue,
                    'remarks' => $remarks,
                    'created_at' => $this->now(),
                ));

                $voucherItemId = $this->insertRow($voucherItemsTable, array(
                    'brand_id' => $brandId,
                    'voucher_id' => $voucherId,
                    'item_id' => $itemId,
                    'unit_id' => $unitId,
                    'batch_id' => $lineBatchId,
                    'serial_id' => $lineSerialId,
                    'to_location_id' => $locationId,
                    'quantity' => $lineQty,
                    'transaction_qty' => $lineQty,
                    'transaction_uom_id' => !empty($qtyResolved['transaction_uom_id']) ? (int) $qtyResolved['transaction_uom_id'] : null,
                    'conversion_factor_applied' => $this->numeric($qtyResolved['conversion_factor_applied'] ?? 1),
                    'unit_cost' => $unitCost,
                    'total_value' => $lineValue,
                    'remarks' => $remarks,
                    'created_at' => $this->now(),
                ));

                $balanceAfter = $this->increaseStockBalance(
                    $brandId,
                    $branchId,
                    $warehouseId,
                    $locationId,
                    $itemId,
                    $lineBatchId,
                    $lineSerialId,
                    $lineQty,
                    $unitCost
                );

                $ledgerId = $this->insertRow($ledgerTable, array(
                    'brand_id' => $brandId,
                    'branch_id' => (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null,
                    'fiscal_year_id' => $fiscalYearId,
                    'financial_period_id' => $periodId,
                    'warehouse_id' => $warehouseId,
                    'location_id' => $locationId,
                    'item_id' => $itemId,
                    'batch_id' => $lineBatchId,
                    'serial_id' => $lineSerialId,
                    'voucher_id' => $voucherId,
                    'voucher_item_id' => $voucherItemId,
                    'movement_date' => $openingDate . ' ' . date('H:i:s'),
                    'movement_type' => 'opening',
                    'source_module' => 'inventory',
                    'reference_type' => 'opening_stock',
                    'reference_id' => $openingId,
                    'quantity_in' => $lineQty,
                    'quantity_out' => 0,
                    'balance_after' => $balanceAfter,
                    'unit_cost' => $unitCost,
                    'total_value' => $lineValue,
                    'remarks' => $remarks,
                    'created_by_user_id' => $userId,
                    'created_at' => $this->now(),
                ));

                if ($openingItemId <= 0 || $voucherItemId <= 0 || $ledgerId <= 0) {
                    throw new RuntimeException('Unable to complete opening stock posting.');
                }
                if ($firstOpeningItemId <= 0) {
                    $firstOpeningItemId = $openingItemId;
                    $firstVoucherItemId = $voucherItemId;
                    $firstLedgerId = $ledgerId;
                }
            }

            $result = array(
                'id' => $openingId,
                'opening_no' => $openingNo,
                'voucher_id' => $voucherId,
                'voucher_item_id' => $firstVoucherItemId,
                'ledger_id' => $firstLedgerId,
                'opening_item_id' => $firstOpeningItemId,
                'batch_id' => $batchId > 0 ? $batchId : null,
                'serial_ids' => $postedSerialIds,
                'quantity' => $quantity,
                'idempotent' => false,
            );

            $this->addInventoryAuditLog(array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'user_id' => $userId,
                'action_key' => 'inventory.opening_stock.posted',
                'record_table' => $openingTable,
                'record_id' => $openingId,
                'new_data' => array(
                    'opening_no' => $openingNo,
                    'item_id' => $itemId,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'batch_id' => $batchId > 0 ? $batchId : null,
                    'serial_count' => count($postedSerialIds),
                ),
            ));

            if ($idempotencyKey !== '') {
                $this->completeOpeningIdempotency($brandId, $operationKey, $idempotencyKey, $result);
            }

            $this->commit();

            return $result;
        } catch (\Throwable $e) {
            $this->rollback();
            throw new RuntimeException($e->getMessage());
        }
    }

    private function normalizeOpeningSerials(array $payload): array
    {
        $raw = $payload['serials'] ?? ($payload['serial_numbers'] ?? ($payload['serial_nos'] ?? array()));
        if (is_string($raw)) {
            $raw = preg_split('/[\r\n,;]+/', $raw);
        }
        if (!is_array($raw)) {
            return array();
        }
        $out = array();
        $seen = array();
        foreach ($raw as $entry) {
            if (is_array($entry)) {
                $serialNo = strtoupper(trim((string) ($entry['serial_no'] ?? ($entry['serial'] ?? ''))));
            } else {
                $serialNo = strtoupper(trim((string) $entry));
            }
            if ($serialNo === '') {
                throw new RuntimeException('Blank serial numbers are not allowed for opening stock.');
            }
            if (isset($seen[$serialNo])) {
                throw new RuntimeException('Duplicate serial number in this opening stock request: ' . $serialNo);
            }
            $seen[$serialNo] = true;
            $out[] = $serialNo;
        }
        return $out;
    }

    private function isValidDateYmd($value): bool
    {
        $value = trim((string) $value);
        if ($value === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }
        $parts = explode('-', $value);
        return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
    }

    private function claimOpeningIdempotency(string $brandId, string $operationKey, string $idempotencyKey, int $userId)
    {
        $inserted = $this->executeAffectingStatement(
            "INSERT IGNORE INTO inventory_stock_posting_idempotency
                (brand_id, operation_key, idempotency_key, posting_status, created_by_user_id, created_at, updated_at)
             VALUES (?, ?, ?, 'processing', ?, ?, ?)",
            array($brandId, $operationKey, $idempotencyKey, $userId > 0 ? $userId : null, $this->now(), $this->now())
        );
        if ($inserted === 1) {
            return null;
        }
        $existing = $this->fetchOne(
            "SELECT posting_status, result_json
             FROM inventory_stock_posting_idempotency
             WHERE brand_id = ? AND operation_key = ? AND idempotency_key = ?
             LIMIT 1 FOR UPDATE",
            array($brandId, $operationKey, $idempotencyKey)
        );
        if ((string) ($existing['posting_status'] ?? '') === 'completed') {
            $result = json_decode((string) ($existing['result_json'] ?? ''), true);
            if (is_array($result)) {
                $result['idempotent'] = true;
                return $result;
            }
        }
        throw new RuntimeException('This opening stock request is already being processed. Retry with the same key after the first request completes.');
    }

    private function completeOpeningIdempotency(string $brandId, string $operationKey, string $idempotencyKey, array $result): void
    {
        $this->updateRows('inventory_stock_posting_idempotency', array(
            'posting_status' => 'completed',
            'result_json' => json_encode($result),
            'updated_at' => $this->now(),
        ), array(
            'brand_id' => $brandId,
            'operation_key' => $operationKey,
            'idempotency_key' => $idempotencyKey,
        ));
    }

    private function resolveOpeningBatchId(
        string $brandId,
        int $userId,
        int $itemId,
        int $batchId,
        string $batchNo,
        $manufacturingDate,
        $expiryDate,
        bool $expiryTracked
    ): int {
        if ($batchId > 0) {
            $batch = $this->fetchOne(
                "SELECT id, item_id, batch_no, expiry_date, status
                 FROM inventory_batches WHERE id = ? AND brand_id = ? LIMIT 1",
                array($batchId, $brandId)
            );
            if (empty($batch) || (int) ($batch['item_id'] ?? 0) !== $itemId) {
                throw new RuntimeException('Selected batch does not belong to this item.');
            }
            if ((string) ($batch['status'] ?? '') === 'expired' || (
                !empty($batch['expiry_date']) && (string) $batch['expiry_date'] < $this->today()
            )) {
                throw new RuntimeException('Expired batches cannot be posted as normal opening stock.');
            }
            if ($expiryTracked && empty($batch['expiry_date']) && ($expiryDate === null || $expiryDate === '')) {
                throw new RuntimeException('Expiry date is required for expiry-controlled opening stock and cannot be omitted.');
            }
            if ($expiryDate !== null && $expiryDate !== '' && (string) ($batch['expiry_date'] ?? '') !== ''
                && (string) $batch['expiry_date'] !== (string) $expiryDate) {
                throw new RuntimeException('Provided expiry date does not match the existing batch identity.');
            }
            return (int) $batch['id'];
        }

        $existing = $this->fetchOne(
            "SELECT id, expiry_date, status FROM inventory_batches
             WHERE brand_id = ? AND item_id = ? AND batch_no = ? LIMIT 1",
            array($brandId, $itemId, $batchNo)
        );
        if (!empty($existing['id'])) {
            if ((string) ($existing['status'] ?? '') === 'expired' || (
                !empty($existing['expiry_date']) && (string) $existing['expiry_date'] < $this->today()
            )) {
                throw new RuntimeException('Expired batches cannot be posted as normal opening stock.');
            }
            if ($expiryTracked && empty($existing['expiry_date'])) {
                throw new RuntimeException('Expiry date is required for expiry-controlled opening stock and cannot be omitted.');
            }
            if ($expiryDate !== null && $expiryDate !== '' && !empty($existing['expiry_date'])
                && (string) $existing['expiry_date'] !== (string) $expiryDate) {
                throw new RuntimeException('Provided expiry date does not match the existing batch identity.');
            }
            return (int) $existing['id'];
        }

        $newId = $this->insertRow('inventory_batches', array(
            'brand_id' => $brandId,
            'item_id' => $itemId,
            'batch_no' => $batchNo,
            'manufacturing_date' => $manufacturingDate,
            'expiry_date' => $expiryDate,
            'status' => 'active',
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($newId <= 0) {
            throw new RuntimeException('Unable to create opening stock batch identity.');
        }
        return $newId;
    }

    private function createOpeningSerial(
        string $brandId,
        int $userId,
        int $itemId,
        int $batchId,
        int $warehouseId,
        int $locationId,
        string $serialNo,
        int $openingId
    ): int {
        $duplicate = $this->fetchOne(
            "SELECT id FROM inventory_serial_numbers WHERE brand_id = ? AND serial_no = ? LIMIT 1",
            array($brandId, $serialNo)
        );
        if (!empty($duplicate['id'])) {
            throw new RuntimeException('Serial number already exists for this brand: ' . $serialNo);
        }
        $serialId = $this->insertRow('inventory_serial_numbers', array(
            'brand_id' => $brandId,
            'item_id' => $itemId,
            'batch_id' => $batchId > 0 ? $batchId : null,
            'serial_no' => $serialNo,
            'warehouse_id' => $warehouseId,
            'location_id' => $locationId,
            'current_status' => 'in_stock',
            'source_module' => 'inventory',
            'reference_type' => 'opening_stock',
            'reference_id' => $openingId,
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($serialId <= 0) {
            throw new RuntimeException('Unable to create opening stock serial: ' . $serialNo);
        }
        return $serialId;
    }


    public function getWarehousesList(array $context): array
    {
        return (new InventoryWarehousePutawayModel($this->db))->listWarehouses($context);
    }

    public function saveWarehouse(array $context, array $payload): array
    {
        return (new InventoryWarehousePutawayModel($this->db))->saveWarehouse($context, $payload);
    }

    public function toggleWarehouse(array $context, int $id): array
    {
        return (new InventoryWarehousePutawayModel($this->db))->toggleWarehouse($context, $id);
    }

    public function getLocationsList(array $context): array
    {
        return (new InventoryWarehousePutawayModel($this->db))->listLocations($context);
    }

    public function saveLocation(array $context, array $payload): array
    {
        return (new InventoryWarehousePutawayModel($this->db))->saveLocation($context, $payload);
    }

    public function toggleLocation(array $context, int $id): array
    {
        return (new InventoryWarehousePutawayModel($this->db))->toggleLocation($context, $id);
    }

    public function getDropdowns(array $context): array
    {
        $stockableOnly = !empty($context['stockable_only']);
        return array(
            'categories' => $this->getActiveCategories($context),
            'units' => $this->getActiveUnits($context),
            'items' => $this->getActiveItems($context, $stockableOnly),
            'warehouses' => $this->getWarehouses($context),
            'locations' => $this->getLocations($context),
            'branches' => $this->getErpBranches($context),
            'warehouse_managers' => $this->getErpWarehouseManagers($context),
            'type_defaults' => $this->getTypeDefaultsMatrix(),
            'valuation_options' => (new InventoryItemMasterPolicy())->valuationOptionsForUi(),
            'supply_policies' => InventoryItemMasterPolicy::SUPPLY_POLICIES,
            'item_types' => InventoryItemMasterPolicy::ITEM_TYPES,
        );
    }

    private function getErpBranches(array $context): array
    {
        $userId = (int) ($context['user_id'] ?? 0);
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        if ($userId <= 0 || $this->brandMissing($brandId) || $branchId === '') {
            return array();
        }
        $db = \App\Services\Factor\FactorConnection::mysqli();
        $stmt = $db->prepare("SELECT id, branch_name, branch_code, city, state FROM branches WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1");
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param('ss', $brandId, $branchId);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if (!is_array($data)) {
            return array();
        }
        return array(array(
            'id' => (string) ($data['id'] ?? $branchId),
            'brand_id' => $brandId,
            'branch_code' => (string) ($data['branch_code'] ?? ''),
            'branch_name' => (string) ($data['branch_name'] ?? ''),
            'city' => (string) ($data['city'] ?? ''),
            'state' => (string) ($data['state'] ?? ''),
        ));
    }

    private function getErpWarehouseManagers(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        if ($this->brandMissing($brandId) || $branchId === '') {
            return array();
        }
        try {
            $canonicalBrandId = \App\Services\ERP\CanonicalBrandId::code($brandId);
            if ($canonicalBrandId === '') {
                return array();
            }
            return (new \App\Services\Inventory\InventoryModuleGrantService())->usersForBranch($canonicalBrandId, $branchId);
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function getActiveCategories(array $context): array
    {
        $table = $this->tableName('categories');
        return $this->fetchAll(
            "SELECT id, category_name, category_code, parent_id FROM {$table} WHERE brand_id = ? AND status = 'active' ORDER BY category_name ASC",
            array($this->scopeBrand($context))
        );
    }

    private function getActiveUnits(array $context): array
    {
        $table = $this->tableName('units');
        return $this->fetchAll(
            "SELECT id, unit_name, unit_short_name, decimal_allowed FROM {$table} WHERE brand_id = ? AND status = 'active' ORDER BY unit_name ASC",
            array($this->scopeBrand($context))
        );
    }

    private function getActiveItems(array $context, bool $stockableOnly = false): array
    {
        $table = $this->tableName('items');
        $sql = "SELECT id, item_code, sku, item_name, unit_id, item_type, is_stockable, is_purchasable, is_saleable, is_manufacturable, supply_policy, standard_cost, reorder_level FROM {$table} WHERE brand_id = ? AND status = 'active'";
        if ($stockableOnly) {
            $sql .= ' AND is_stockable = 1 AND item_type != \'service_item\'';
        }
        $sql .= ' ORDER BY item_name ASC';
        return $this->fetchAll($sql, array($this->scopeBrand($context)));
    }

    private function getWarehouses(array $context): array
    {
        $table = $this->tableName('warehouses');
        $branchId = $this->requireFactorBranch($context['branch_id'] ?? '');
        // The master bootstrap also feeds stock and request selectors. Never
        // offer warehouses belonging to a different branch in those selectors.
        return $this->fetchAll(
            "
            SELECT id, warehouse_code, warehouse_name, branch_id, warehouse_type
            FROM {$table}
            WHERE brand_id = ? AND branch_id = ?
              AND status = 'active'
            ORDER BY is_default DESC, warehouse_name ASC
            ",
            array($this->scopeBrand($context), $branchId)
        );
    }

    private function getLocations(array $context): array
    {
        $table = $this->tableName('locations');
        $warehouses = $this->tableName('warehouses');
        $branchId = $this->requireFactorBranch($context['branch_id'] ?? '');
        return $this->fetchAll(
            "
            SELECT l.id, l.warehouse_id, l.location_code, l.location_name, l.location_type
            FROM {$table} l
            INNER JOIN {$warehouses} w
              ON w.id = l.warehouse_id AND w.brand_id = l.brand_id AND w.branch_id = l.branch_id
            WHERE l.brand_id = ? AND l.branch_id = ?
              AND l.status = 'active' AND w.status = 'active'
            ORDER BY l.warehouse_id ASC, l.location_code ASC
            ",
            array($this->scopeBrand($context), $branchId)
        );
    }

    private function assertValidCategoryParent(string $brandId, int $categoryId, int $parentId): void
    {
        $table = $this->tableName('categories');
        $parent = $this->fetchOne(
            "SELECT id, brand_id, parent_id, status FROM {$table} WHERE id = ? LIMIT 1",
            array($parentId)
        );

        if (empty($parent)) {
            throw new RuntimeException('Parent category not found.');
        }
        if (\App\Services\ERP\CanonicalBrandId::grantBrandKey($parent['brand_id'] ?? '') !== $brandId) {
            throw new RuntimeException('Parent category must belong to the same brand.');
        }
        if (!in_array((string) $parent['status'], array('active'), true)) {
            throw new RuntimeException('Parent category must be active.');
        }

        $cursor = $parentId;
        $guard = 0;
        while ($cursor > 0 && $guard < 50) {
            if ($categoryId > 0 && $cursor === $categoryId) {
                throw new RuntimeException('Category hierarchy cycle detected.');
            }
            $row = $this->fetchOne("SELECT parent_id FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", array($cursor, $brandId));
            if (empty($row)) {
                break;
            }
            $cursor = (int) ($row['parent_id'] ?? 0);
            $guard++;
        }
    }

    /**
     * Walk category ancestors and merge defaults (child overrides parent).
     *
     * @return array<string, mixed>
     */
    private function generateCode(string $prefix, string $name): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $name));
        $clean = trim($clean, '-');

        if ($clean === '') {
            $clean = strtoupper($prefix);
        }

        return strtoupper($prefix) . '-' . substr($clean, 0, 20);
    }

    private function nextItemCode(string $brandId): string
    {
        $table = $this->tableName('items');
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM {$table} WHERE brand_id = ?", array($brandId));
        $next = ((int) ($row['total'] ?? 0)) + 1;
        for ($step = 0; $step < 1000; $step++) {
            $code = 'ITM-' . str_pad((string) ($next + $step), 5, '0', STR_PAD_LEFT);
            $taken = $this->fetchOne("SELECT id FROM {$table} WHERE brand_id = ? AND item_code = ? LIMIT 1", array($brandId, $code));
            if (empty($taken)) {
                return $code;
            }
        }

        throw new RuntimeException('Could not assign a unique item code. Enter one manually.');
    }

    private function assertMasterCodeAvailable(string $table, string $column, string $brandId, string $value, int $ignoreId, string $message): void
    {
        if ($value === '' || !in_array($column, array('category_code', 'unit_short_name', 'item_code', 'sku'), true)) {
            return;
        }
        $row = $this->fetchOne(
            "SELECT id FROM {$table} WHERE brand_id = ? AND {$column} = ? AND id <> ? LIMIT 1",
            array($brandId, $value, $ignoreId)
        );
        if (!empty($row)) {
            throw new RuntimeException($message);
        }
    }

    private function unusedMasterCode(string $table, string $column, string $brandId, string $base, int $ignoreId, int $maxLength): string
    {
        if (!in_array($column, array('category_code', 'unit_short_name', 'item_code', 'sku'), true)) {
            throw new RuntimeException('Could not assign a unique code. Enter one manually.');
        }
        $base = substr($base, 0, $maxLength);
        $code = $base;
        for ($n = 2; $n <= 50; $n++) {
            $taken = $this->fetchOne(
                "SELECT id FROM {$table} WHERE brand_id = ? AND {$column} = ? AND id <> ? LIMIT 1",
                array($brandId, $code, $ignoreId)
            );
            if (empty($taken)) {
                return $code;
            }
            $suffix = '-' . $n;
            $code = substr($base, 0, max(1, $maxLength - strlen($suffix))) . $suffix;
        }

        throw new RuntimeException('Could not assign a unique code. Enter one manually.');
    }

    private function nextDocumentNo(string $prefix, string $table, string $column, string $brandId): string
    {
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM {$table} WHERE brand_id = ?", array($brandId));
        $next = ((int) ($row['total'] ?? 0)) + 1;

        return $prefix . '-' . date('Y') . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    private function getItemUnitId(int $itemId): ?int
    {
        $table = $this->tableName('items');
        $row = $this->fetchOne("SELECT unit_id FROM {$table} WHERE id = ? LIMIT 1", array($itemId));

        if (empty($row) || empty($row['unit_id'])) {
            return null;
        }

        return (int) $row['unit_id'];
    }

    private function increaseStockBalance(
        string $brandId,
        $branchId,
        int $warehouseId,
        int $locationId,
        int $itemId,
        ?int $batchId,
        ?int $serialId,
        float $quantity,
        float $unitCost
    ): float {
        $table = $this->tableName('stock_balances');
        $batchKey = $batchId !== null && (int) $batchId > 0 ? (int) $batchId : 0;
        $serialKey = $serialId !== null && (int) $serialId > 0 ? (int) $serialId : 0;

        $row = $this->fetchOne(
            "
            SELECT *
            FROM {$table}
            WHERE brand_id = ?
              AND warehouse_id = ?
              AND " . ($locationId > 0 ? "location_id = ?" : "location_id IS NULL") . "
              AND item_id = ?
              AND COALESCE(batch_id, 0) = ?
              AND COALESCE(serial_id, 0) = ?
            LIMIT 1
            FOR UPDATE
            ",
            $locationId > 0
                ? array($brandId, $warehouseId, $locationId, $itemId, $batchKey, $serialKey)
                : array($brandId, $warehouseId, $itemId, $batchKey, $serialKey)
        );

        if (empty($row)) {
            $newQty = $quantity;
            $available = $quantity;
            $totalValue = $quantity * $unitCost;

            $this->insertRow($table, array(
                'brand_id' => $brandId,
                'branch_id' => (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null,
                'warehouse_id' => $warehouseId,
                'location_id' => $locationId > 0 ? $locationId : null,
                'item_id' => $itemId,
                'batch_id' => $batchKey > 0 ? $batchKey : null,
                'serial_id' => $serialKey > 0 ? $serialKey : null,
                'quantity_on_hand' => $newQty,
                'reserved_quantity' => 0,
                'available_quantity' => $available,
                'average_cost' => $unitCost,
                'total_value' => $totalValue,
                'last_movement_at' => $this->now(),
                'status' => 'active',
                'created_at' => $this->now(),
            ));

            return $newQty;
        }

        $oldQty = (float) ($row['quantity_on_hand'] ?? 0);
        $reserved = (float) ($row['reserved_quantity'] ?? 0);
        $oldValue = (float) ($row['total_value'] ?? 0);
        $incomingValue = $quantity * $unitCost;
        $newQty = $oldQty + $quantity;
        $newValue = $oldValue + $incomingValue;
        $averageCost = $newQty > 0 ? ($newValue / $newQty) : $unitCost;
        $available = $newQty - $reserved;

        $this->updateRows($table, array(
            'quantity_on_hand' => $newQty,
            'available_quantity' => $available,
            'average_cost' => $averageCost,
            'total_value' => $newValue,
            'last_movement_at' => $this->now(),
            'updated_at' => $this->now(),
        ), array('id' => (int) $row['id']));

        return $newQty;
    }
}
