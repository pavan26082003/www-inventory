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
        $itemType = $policy->normalizeItemType((string) ($payload['item_type'] ?? 'raw_material'));
        $merged = $policy->typeDefaults($itemType);
        $merged['item_type'] = $itemType;

        $categoryId = (int) ($payload['category_id'] ?? 0);
        if ($categoryId > 0) {
            $catDefaults = $this->resolveCategoryDefaults((int) ($context['brand_id'] ?? 0), $categoryId);
            foreach ($catDefaults as $key => $value) {
                if ($value !== null && $value !== '') {
                    $merged[$key] = $value;
                }
            }
        }

        $templateId = (int) ($payload['template_id'] ?? ($merged['default_template_id'] ?? 0));
        if ($templateId > 0) {
            $tpl = $this->fetchOne(
                'SELECT * FROM inventory_item_templates WHERE id = ? AND brand_id = ? LIMIT 1',
                array($templateId, (int) ($context['brand_id'] ?? 0))
            );
            if (!empty($tpl)) {
                if (!empty($tpl['default_item_type'])) {
                    $merged['item_type'] = $tpl['default_item_type'];
                }
                if ($tpl['default_supply_policy'] !== null && $tpl['default_supply_policy'] !== '') {
                    $merged['supply_policy'] = $tpl['default_supply_policy'];
                }
                foreach (array('is_stockable', 'is_purchasable', 'is_saleable', 'is_manufacturable', 'is_returnable', 'is_qc_required') as $flag) {
                    $col = 'default_' . $flag;
                    if ($tpl[$col] !== null && $tpl[$col] !== '') {
                        $merged[$flag] = (int) $tpl[$col];
                    }
                }
                $merged['template_id'] = $templateId;
            }
        }

        return $merged;
    }

    public function getSummary(array $context): array
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        $branchId = (int) ($context['branch_id'] ?? 0);

        $categories = $this->tableName('categories');
        $units = $this->tableName('units');
        $items = $this->tableName('items');
        $warehouses = $this->tableName('warehouses');
        $locations = $this->tableName('locations');
        $balances = $this->tableName('stock_balances');

        $stockWhere = 'brand_id = ?';
        $stockParams = array($brandId);

        if ($branchId > 0) {
            $stockWhere .= ' AND (branch_id = ? OR branch_id IS NULL)';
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
        $brandId = (int) ($context['brand_id'] ?? 0);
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
        $brandId = (int) ($context['brand_id'] ?? 0);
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
        $brandId = (int) ($context['brand_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);

        $name = $this->safeString($payload['category_name'] ?? ($payload['name'] ?? ''));
        $code = strtoupper($this->safeString($payload['category_code'] ?? ($payload['code'] ?? '')));
        $parentId = (int) ($payload['parent_id'] ?? 0);

        if ($name === '') {
            throw new RuntimeException('Category name is required.');
        }

        if ($code === '') {
            $code = $this->generateCode('CAT', $name);
        }

        if ($id > 0 && $parentId === $id) {
            throw new RuntimeException('A category cannot be its own parent.');
        }

        if ($parentId > 0) {
            $this->assertValidCategoryParent($brandId, $id, $parentId);
        }

        $table = $this->tableName('categories');

        $data = array(
            'brand_id' => $brandId,
            'parent_id' => $parentId > 0 ? $parentId : null,
            'category_code' => $code,
            'category_name' => $name,
            'description' => $this->nullIfEmpty($payload['description'] ?? ''),
            'sort_order' => (int) ($payload['sort_order'] ?? 0),
            'status' => $this->safeString($payload['status'] ?? 'active') ?: 'active',
            'updated_by_user_id' => $userId,
            'default_item_type' => $this->nullIfEmpty($payload['default_item_type'] ?? ''),
            'default_template_id' => (int) ($payload['default_template_id'] ?? 0) > 0 ? (int) $payload['default_template_id'] : null,
            'default_unit_id' => (int) ($payload['default_unit_id'] ?? 0) > 0 ? (int) $payload['default_unit_id'] : null,
            'default_supply_policy' => $this->nullIfEmpty($payload['default_supply_policy'] ?? ''),
            'default_is_stockable' => array_key_exists('default_is_stockable', $payload) ? (!empty($payload['default_is_stockable']) ? 1 : 0) : null,
            'default_is_purchasable' => array_key_exists('default_is_purchasable', $payload) ? (!empty($payload['default_is_purchasable']) ? 1 : 0) : null,
            'default_is_saleable' => array_key_exists('default_is_saleable', $payload) ? (!empty($payload['default_is_saleable']) ? 1 : 0) : null,
            'default_is_manufacturable' => array_key_exists('default_is_manufacturable', $payload) ? (!empty($payload['default_is_manufacturable']) ? 1 : 0) : null,
            'default_is_returnable' => array_key_exists('default_is_returnable', $payload) ? (!empty($payload['default_is_returnable']) ? 1 : 0) : null,
            'default_is_qc_required' => array_key_exists('default_is_qc_required', $payload) ? (!empty($payload['default_is_qc_required']) ? 1 : 0) : null,
            'default_hsn_code' => $this->nullIfEmpty($payload['default_hsn_code'] ?? ''),
            'default_valuation_method' => $this->nullIfEmpty($payload['default_valuation_method'] ?? ''),
            'numbering_prefix' => $this->nullIfEmpty($payload['numbering_prefix'] ?? ''),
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
        $brandId = (int) ($context['brand_id'] ?? 0);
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
        $brandId = (int) ($context['brand_id'] ?? 0);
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
        $brandId = (int) ($context['brand_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);

        $name = $this->safeString($payload['unit_name'] ?? ($payload['name'] ?? ''));
        $short = strtoupper($this->safeString($payload['unit_short_name'] ?? ($payload['short'] ?? '')));

        if ($name === '' || $short === '') {
            throw new RuntimeException('Unit name and short name are required.');
        }

        $table = $this->tableName('units');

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
        $brandId = (int) ($context['brand_id'] ?? 0);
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
        $brandId = (int) ($context['brand_id'] ?? 0);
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
                t.template_name,
                t.template_code,
                f.family_name,
                f.family_code,
                COALESCE(SUM(b.quantity_on_hand), 0) AS quantity_on_hand,
                COALESCE(SUM(b.reserved_quantity), 0) AS reserved_quantity,
                COALESCE(SUM(b.available_quantity), 0) AS available_quantity,
                COALESCE(SUM(b.total_value), 0) AS stock_value
            FROM {$items} i
            LEFT JOIN {$categories} c ON c.id = i.category_id AND c.brand_id = i.brand_id
            LEFT JOIN {$units} u ON u.id = i.unit_id AND u.brand_id = i.brand_id
            LEFT JOIN inventory_item_templates t ON t.id = i.template_id AND t.brand_id = i.brand_id
            LEFT JOIN inventory_product_families f ON f.id = i.product_family_id AND f.brand_id = i.brand_id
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
        $brandId = (int) ($context['brand_id'] ?? 0);
        $row = $this->fetchOne(
            "SELECT i.*, c.category_name, c.category_code, u.unit_name, u.unit_short_name,
                    t.template_name, t.template_code, f.family_name, f.family_code,
                    COALESCE(SUM(b.quantity_on_hand), 0) AS quantity_on_hand,
                    COALESCE(SUM(b.reserved_quantity), 0) AS reserved_quantity,
                    COALESCE(SUM(b.available_quantity), 0) AS available_quantity,
                    COALESCE(SUM(b.total_value), 0) AS stock_value
             FROM inventory_items i
             LEFT JOIN inventory_categories c ON c.id = i.category_id AND c.brand_id = i.brand_id
             LEFT JOIN inventory_units u ON u.id = i.unit_id AND u.brand_id = i.brand_id
             LEFT JOIN inventory_item_templates t ON t.id = i.template_id AND t.brand_id = i.brand_id
             LEFT JOIN inventory_product_families f ON f.id = i.product_family_id AND f.brand_id = i.brand_id
             LEFT JOIN inventory_stock_balances b ON b.item_id = i.id AND b.brand_id = i.brand_id
             WHERE i.id = ? AND i.brand_id = ? AND i.status != 'archived'
             GROUP BY i.id LIMIT 1",
            array($id, $brandId)
        );
        if (empty($row)) {
            throw new RuntimeException('Item not found.');
        }

        $ext = new InventoryItemMasterModel($this->db);
        $row['attribute_values'] = $ext->getItemAttributeValues($context, $id);
        $row['attribute_schema'] = (int) ($row['template_id'] ?? 0) > 0
            ? $ext->getTemplateAttributeSchema($context, (int) $row['template_id'], $id, (int) ($row['product_family_id'] ?? 0))
            : array();
        $row['uoms'] = $ext->getItemUoms($context, $id);
        return $row;
    }

    public function saveItem(array $context, array $payload): array
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);
        $policy = new InventoryItemMasterPolicy();
        $ext = new InventoryItemMasterModel($this->db);

        $name = $this->safeString($payload['item_name'] ?? ($payload['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Item name is required.');
        }
        $code = strtoupper($this->safeString($payload['item_code'] ?? ''));
        if ($code === '') {
            $code = $this->nextItemCode($brandId);
        }
        $sku = $this->nullIfEmpty($payload['sku'] ?? '');
        $table = $this->tableName('items');

        $itemType = $policy->normalizeItemType((string) ($payload['item_type'] ?? 'raw_material'));
        $valuation = $policy->normalizeValuationMethod((string) ($payload['valuation_method'] ?? 'weighted_average'));
        $applyDefaults = $id <= 0 || !empty($payload['apply_type_defaults']);
        if ($applyDefaults && $id <= 0) {
            $preview = $this->previewItemDefaults($context, $payload);
            foreach ($preview as $key => $value) {
                if (!array_key_exists($key, $payload) || $payload[$key] === '' || $payload[$key] === null) {
                    $payload[$key] = $value;
                }
            }
            if (!empty($preview['item_type'])) {
                $itemType = $policy->normalizeItemType((string) $preview['item_type']);
            }
        }

        $categoryId = (int) ($payload['category_id'] ?? 0);
        $templateId = (int) ($payload['template_id'] ?? 0);
        $familyId = (int) ($payload['product_family_id'] ?? 0);
        $parentItemId = (int) ($payload['parent_item_id'] ?? 0);
        $unitId = (int) ($payload['unit_id'] ?? 0);

        $this->assertItemReference('inventory_categories', $categoryId, $brandId, 'Category', true);
        $this->assertItemReference('inventory_units', $unitId, $brandId, 'Stock UOM', true);
        $this->assertItemReference('inventory_item_templates', $templateId, $brandId, 'Item template', true);
        $family = $this->assertItemReference('inventory_product_families', $familyId, $brandId, 'Product family', true);
        if ($familyId > 0 && $templateId <= 0 && !empty($family['default_template_id'])) {
            $templateId = (int) $family['default_template_id'];
            $payload['template_id'] = $templateId;
        }
        if ($familyId > 0 && !empty($family['default_template_id']) && $templateId > 0 && (int) $family['default_template_id'] !== $templateId) {
            throw new RuntimeException('The selected product family uses a different item template.');
        }
        if ($parentItemId > 0) {
            if ($parentItemId === $id) {
                throw new RuntimeException('An item cannot be its own parent.');
            }
            $parent = $this->assertItemReference('inventory_items', $parentItemId, $brandId, 'Parent item', false);
            if ($familyId > 0 && !empty($parent['product_family_id']) && (int) $parent['product_family_id'] !== $familyId) {
                throw new RuntimeException('Parent item must belong to the same product family.');
            }
            $this->assertNoItemParentCycle($brandId, $id, $parentItemId);
        }

        $roles = $policy->buildRoleFields($itemType, $payload, $itemType === 'service_item');
        if ((int) $roles['is_stockable'] === 1 && $unitId <= 0) {
            throw new RuntimeException('Stock UOM is required for stockable items.');
        }

        $batch = !empty($payload['batch_tracking_enabled']) ? 1 : 0;
        $serial = !empty($payload['serial_tracking_enabled']) ? 1 : 0;
        $expiry = !empty($payload['expiry_tracking_enabled']) ? 1 : 0;
        $warranty = !empty($payload['warranty_tracking_enabled']) ? 1 : 0;
        if ((int) $roles['is_stockable'] === 0) {
            $batch = $serial = $expiry = $warranty = 0;
        }

        $desiredStatus = $this->safeString($payload['status'] ?? 'active') ?: 'active';
        $description = $this->nullIfEmpty($payload['description'] ?? '');
        if ($desiredStatus === 'active' && $description === null) {
            throw new RuntimeException('A clear item description is required before activation. Save as draft while the description is incomplete.');
        }
        $allowIncompleteAttributes = $desiredStatus === 'draft';
        $attributeValues = isset($payload['attribute_values']) && is_array($payload['attribute_values'])
            ? $payload['attribute_values'] : array();
        $preparedAttributes = $ext->prepareItemAttributeValues($context, $templateId, $familyId, $attributeValues, $allowIncompleteAttributes);
        $variantSignature = $familyId > 0 ? $preparedAttributes['signature'] : null;
        $variantLabel = $familyId > 0 ? $preparedAttributes['label'] : null;
        if ($familyId > 0 && $variantSignature !== null) {
            $duplicate = $this->fetchOne(
                "SELECT id, item_code, item_name FROM inventory_items
                 WHERE brand_id = ? AND product_family_id = ? AND variant_signature = ?
                   AND status != 'archived' AND id != ? LIMIT 1",
                array($brandId, $familyId, $variantSignature, $id)
            );
            if (!empty($duplicate)) {
                throw new RuntimeException('This variant combination already exists as ' . $duplicate['item_code'] . ' — ' . $duplicate['item_name'] . '.');
            }
        }

        $data = array(
            'brand_id' => $brandId,
            'item_code' => $code,
            'sku' => $sku,
            'item_name' => $name,
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'template_id' => $templateId > 0 ? $templateId : null,
            'product_family_id' => $familyId > 0 ? $familyId : null,
            'parent_item_id' => $parentItemId > 0 ? $parentItemId : null,
            'variant_signature' => $variantSignature,
            'variant_label' => $variantLabel,
            'unit_id' => $unitId > 0 ? $unitId : null,
            'item_type' => $itemType,
            'supply_policy' => $roles['supply_policy'],
            'hsn_code' => $this->nullIfEmpty($payload['hsn_code'] ?? ''),
            'tax_category' => $this->nullIfEmpty($payload['tax_category'] ?? ''),
            'barcode_value' => $this->nullIfEmpty($payload['barcode_value'] ?? ''),
            'description' => $description,
            'standard_cost' => $this->numeric($payload['standard_cost'] ?? 0),
            'standard_selling_price' => $this->numeric($payload['standard_selling_price'] ?? 0),
            'reorder_level' => $this->numeric($payload['reorder_level'] ?? 0),
            'minimum_order_quantity' => $this->numeric($payload['minimum_order_quantity'] ?? 0),
            'maximum_stock_level' => $this->numeric($payload['maximum_stock_level'] ?? 0),
            'lead_time_days' => (int) ($payload['lead_time_days'] ?? 0),
            'safety_stock' => $this->numeric($payload['safety_stock'] ?? 0),
            'order_multiple' => $this->numeric($payload['order_multiple'] ?? 0),
            'batch_tracking_enabled' => $batch,
            'serial_tracking_enabled' => $serial,
            'expiry_tracking_enabled' => $expiry,
            'warranty_tracking_enabled' => $warranty,
            'is_asset_item' => (int) $roles['is_asset_item'],
            'is_stockable' => (int) $roles['is_stockable'],
            'is_purchasable' => (int) $roles['is_purchasable'],
            'is_saleable' => (int) $roles['is_saleable'],
            'is_manufacturable' => (int) $roles['is_manufacturable'],
            'is_returnable' => (int) $roles['is_returnable'],
            'is_qc_required' => (int) $roles['is_qc_required'],
            'valuation_method' => $valuation,
            'weight_kg' => isset($payload['weight_kg']) && $payload['weight_kg'] !== '' ? $this->numeric($payload['weight_kg']) : null,
            'length_cm' => isset($payload['length_cm']) && $payload['length_cm'] !== '' ? $this->numeric($payload['length_cm']) : null,
            'width_cm' => isset($payload['width_cm']) && $payload['width_cm'] !== '' ? $this->numeric($payload['width_cm']) : null,
            'height_cm' => isset($payload['height_cm']) && $payload['height_cm'] !== '' ? $this->numeric($payload['height_cm']) : null,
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
            $ext->saveItemAttributeValues($context, $savedId, $attributeValues, $templateId, $familyId, $allowIncompleteAttributes);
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
                'new_data' => array_merge($data, array('attribute_values' => $preparedAttributes['rows'], 'uoms' => $payload['uoms'] ?? array())),
            ));
            $this->commit();
            return array('id' => $savedId, 'variant_signature' => $variantSignature, 'variant_label' => $variantLabel);
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    private function assertItemReference(string $table, int $id, int $brandId, string $label, bool $mustBeActive): array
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

    private function assertNoItemParentCycle(int $brandId, int $itemId, int $parentItemId): void
    {
        if ($itemId <= 0 || $parentItemId <= 0) {
            return;
        }
        $visited = array();
        $current = $parentItemId;
        for ($depth = 0; $depth < 50 && $current > 0; $depth++) {
            if ($current === $itemId || isset($visited[$current])) {
                throw new RuntimeException('Item parent relationship would create a cycle.');
            }
            $visited[$current] = true;
            $row = $this->fetchOne('SELECT parent_item_id FROM inventory_items WHERE id = ? AND brand_id = ? LIMIT 1', array($current, $brandId));
            $current = (int) ($row['parent_item_id'] ?? 0);
        }
    }

    public function toggleItem(array $context, int $id): array
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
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
        $brandId = (int) ($context['brand_id'] ?? 0);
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
        $brandId = (int) ($context['brand_id'] ?? 0);
        $branchId = (int) ($context['branch_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);

        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $locationId = (int) ($payload['location_id'] ?? 0);
        $itemId = (int) ($payload['item_id'] ?? 0);
        $quantity = $this->numeric($payload['quantity'] ?? 0);
        $unitCost = $this->numeric($payload['unit_cost'] ?? 0);
        $openingDate = $this->safeString($payload['opening_date'] ?? $this->today());
        $remarks = $this->nullIfEmpty($payload['remarks'] ?? '');

        if ($warehouseId <= 0 || $itemId <= 0 || $quantity <= 0) {
            throw new RuntimeException('Warehouse, item and quantity are required.');
        }

        $itemRow = $this->fetchOne(
            'SELECT id, item_type, is_stockable, status FROM inventory_items WHERE id = ? AND brand_id = ? LIMIT 1',
            array($itemId, $brandId)
        );
        (new InventoryItemMasterPolicy())->assertStockOperationAllowed($itemRow, 'opening_stock');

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

        $totalValue = $quantity * $unitCost;
        $fiscalYearId = (int) ($payload['fiscal_year_id'] ?? 1);
        $periodId = (int) ($payload['financial_period_id'] ?? 1);

        $this->beginTransaction();

        try {
            $openingTable = $this->tableName('opening_stock');
            $openingItemsTable = $this->tableName('opening_stock_items');
            $vouchersTable = $this->tableName('stock_vouchers');
            $voucherItemsTable = $this->tableName('stock_voucher_items');
            $ledgerTable = $this->tableName('stock_ledger');

            $openingNo = $this->nextDocumentNo('OPEN', $openingTable, 'opening_no', $brandId);
            $voucherNo = $openingNo;

            $openingId = $this->insertRow($openingTable, array(
                'brand_id' => $brandId,
                'branch_id' => $branchId > 0 ? $branchId : null,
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
                'branch_id' => $branchId > 0 ? $branchId : null,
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

            $openingItemId = $this->insertRow($openingItemsTable, array(
                'brand_id' => $brandId,
                'opening_stock_id' => $openingId,
                'warehouse_id' => $warehouseId,
                'location_id' => $locationId > 0 ? $locationId : null,
                'item_id' => $itemId,
                'batch_id' => null,
                'serial_id' => null,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'total_value' => $totalValue,
                'remarks' => $remarks,
                'created_at' => $this->now(),
            ));

            $voucherItemId = $this->insertRow($voucherItemsTable, array(
                'brand_id' => $brandId,
                'voucher_id' => $voucherId,
                'item_id' => $itemId,
                'unit_id' => $this->getItemUnitId($itemId),
                'to_location_id' => $locationId > 0 ? $locationId : null,
                'quantity' => $quantity,
                'transaction_qty' => $this->numeric($qtyResolved['transaction_qty'] ?? $quantity),
                'transaction_uom_id' => !empty($qtyResolved['transaction_uom_id']) ? (int) $qtyResolved['transaction_uom_id'] : null,
                'conversion_factor_applied' => $this->numeric($qtyResolved['conversion_factor_applied'] ?? 1),
                'unit_cost' => $unitCost,
                'total_value' => $totalValue,
                'remarks' => $remarks,
                'created_at' => $this->now(),
            ));

            $newBalance = $this->increaseStockBalance($brandId, $branchId, $warehouseId, $locationId, $itemId, null, null, $quantity, $unitCost);

            $ledgerId = $this->insertRow($ledgerTable, array(
                'brand_id' => $brandId,
                'branch_id' => $branchId > 0 ? $branchId : null,
                'fiscal_year_id' => $fiscalYearId,
                'financial_period_id' => $periodId,
                'warehouse_id' => $warehouseId,
                'location_id' => $locationId > 0 ? $locationId : null,
                'item_id' => $itemId,
                'voucher_id' => $voucherId,
                'voucher_item_id' => $voucherItemId,
                'movement_date' => $openingDate . ' ' . date('H:i:s'),
                'movement_type' => 'opening',
                'source_module' => 'inventory',
                'reference_type' => 'opening_stock',
                'reference_id' => $openingId,
                'quantity_in' => $quantity,
                'quantity_out' => 0,
                'balance_after' => $newBalance,
                'unit_cost' => $unitCost,
                'total_value' => $totalValue,
                'remarks' => $remarks,
                'created_by_user_id' => $userId,
                'created_at' => $this->now(),
            ));

            if ($openingItemId <= 0 || $voucherItemId <= 0 || $ledgerId <= 0) {
                throw new RuntimeException('Unable to complete opening stock posting.');
            }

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
                ),
            ));

            $this->commit();

            return array(
                'id' => $openingId,
                'opening_no' => $openingNo,
                'voucher_id' => $voucherId,
            );
        } catch (\Throwable $e) {
            $this->rollback();
            throw new RuntimeException($e->getMessage());
        }
    }


    public function getWarehousesList(array $context): array
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        $warehouses = $this->tableName('warehouses');

        return $this->fetchAll(
            "
            SELECT
                w.*,
                (
                    SELECT COUNT(*)
                    FROM inventory_warehouse_locations l
                    WHERE l.warehouse_id = w.id
                      AND l.status != 'archived'
                ) AS location_count,
                COALESCE((
                    SELECT SUM(b.available_quantity)
                    FROM inventory_stock_balances b
                    WHERE b.warehouse_id = w.id
                      AND b.status = 'active'
                ), 0) AS available_quantity
            FROM {$warehouses} w
            WHERE w.brand_id = ?
              AND w.status != 'archived'
            ORDER BY w.is_default DESC, w.warehouse_name ASC
            ",
            array($brandId)
        );
    }

    public function saveWarehouse(array $context, array $payload): array
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        $branchId = (int) ($context['branch_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);

        $name = $this->safeString($payload['warehouse_name'] ?? '');
        $code = strtoupper($this->safeString($payload['warehouse_code'] ?? ''));

        if ($name === '') {
            throw new RuntimeException('Warehouse name is required.');
        }

        if ($code === '') {
            $code = $this->generateCode('WH', $name);
        }

        $type = $this->safeString($payload['warehouse_type'] ?? 'main');
        $validTypes = array('main','branch','production','transit','returns','scrap','third_party');
        if (!in_array($type, $validTypes, true)) {
            $type = 'main';
        }

        $table = $this->tableName('warehouses');

        $data = array(
            'branch_id' => (int) ($payload['branch_id'] ?? 0) > 0 ? (int) $payload['branch_id'] : ($branchId > 0 ? $branchId : null),
            'warehouse_code' => $code,
            'warehouse_name' => $name,
            'warehouse_type' => $type,
            'manager_user_id' => (int) ($payload['manager_user_id'] ?? 0) > 0 ? (int) $payload['manager_user_id'] : null,
            'email' => $this->nullIfEmpty($payload['email'] ?? ''),
            'phone' => $this->nullIfEmpty($payload['phone'] ?? ''),
            'address_line1' => $this->nullIfEmpty($payload['address_line1'] ?? ''),
            'address_line2' => $this->nullIfEmpty($payload['address_line2'] ?? ''),
            'city' => $this->nullIfEmpty($payload['city'] ?? ''),
            'state' => $this->nullIfEmpty($payload['state'] ?? ''),
            'country' => $this->nullIfEmpty($payload['country'] ?? 'India'),
            'pincode' => $this->nullIfEmpty($payload['pincode'] ?? ''),
            'is_default' => !empty($payload['is_default']) ? 1 : 0,
            'status' => $this->safeString($payload['status'] ?? 'active') ?: 'active',
            'updated_by_user_id' => $userId,
        );

        if ($id > 0) {
            $ok = $this->updateRows($table, $data, array('id' => $id, 'brand_id' => $brandId));
            if (!$ok) {
                throw new RuntimeException('Unable to update warehouse.');
            }
            $savedId = $id;
            $action = 'inventory.warehouse.updated';
        } else {
            $data['brand_id'] = $brandId;
            $data['created_by_user_id'] = $userId;
            $data['created_at'] = $this->now();
            $savedId = $this->insertRow($table, $data);
            if ($savedId <= 0) {
                throw new RuntimeException('Unable to create warehouse. Check duplicate warehouse code.');
            }
            $action = 'inventory.warehouse.created';
        }

        if (!empty($data['is_default'])) {
            $this->executeStatement("UPDATE {$table} SET is_default = 0 WHERE brand_id = ? AND id != ?", array($brandId, $savedId));
        }

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'user_id' => $userId,
            'action_key' => $action,
            'record_table' => $table,
            'record_id' => $savedId,
            'new_data' => $data,
        ));

        return array('id' => $savedId);
    }

    public function toggleWarehouse(array $context, int $id): array
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        $table = $this->tableName('warehouses');
        $row = $this->fetchOne("SELECT id, status FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", array($id, $brandId));

        if (empty($row)) {
            throw new RuntimeException('Warehouse not found.');
        }

        $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';

        $this->updateRows($table, array(
            'status' => $newStatus,
            'updated_by_user_id' => (int) ($context['user_id'] ?? 0),
        ), array('id' => $id, 'brand_id' => $brandId));

        return array('id' => $id, 'status' => $newStatus);
    }

    public function getLocationsList(array $context): array
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        $locations = $this->tableName('locations');
        $warehouses = $this->tableName('warehouses');

        return $this->fetchAll(
            "
            SELECT
                l.*,
                w.warehouse_name,
                w.warehouse_code,
                p.location_name AS parent_name
            FROM {$locations} l
            INNER JOIN {$warehouses} w ON w.id = l.warehouse_id
            LEFT JOIN {$locations} p ON p.id = l.parent_id
            WHERE l.brand_id = ?
              AND l.status != 'archived'
            ORDER BY w.warehouse_name ASC, l.location_code ASC
            ",
            array($brandId)
        );
    }

    public function saveLocation(array $context, array $payload): array
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        $branchId = (int) ($context['branch_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);

        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $name = $this->safeString($payload['location_name'] ?? '');
        $code = strtoupper($this->safeString($payload['location_code'] ?? ''));

        if ($warehouseId <= 0 || $name === '') {
            throw new RuntimeException('Warehouse and location name are required.');
        }

        if ($code === '') {
            $code = $this->generateCode('LOC', $name);
        }

        $type = $this->safeString($payload['location_type'] ?? 'bin');
        $validTypes = array('zone','rack','bin','shelf','floor_area','cold_storage');
        if (!in_array($type, $validTypes, true)) {
            $type = 'bin';
        }

        $table = $this->tableName('locations');

        $data = array(
            'branch_id' => $branchId > 0 ? $branchId : null,
            'warehouse_id' => $warehouseId,
            'parent_id' => (int) ($payload['parent_id'] ?? 0) > 0 ? (int) $payload['parent_id'] : null,
            'location_type' => $type,
            'location_code' => $code,
            'location_name' => $name,
            'zone_name' => $this->nullIfEmpty($payload['zone_name'] ?? ''),
            'rack_name' => $this->nullIfEmpty($payload['rack_name'] ?? ''),
            'bin_name' => $this->nullIfEmpty($payload['bin_name'] ?? ''),
            'capacity_qty' => $this->numeric($payload['capacity_qty'] ?? 0),
            'status' => $this->safeString($payload['status'] ?? 'active') ?: 'active',
            'updated_by_user_id' => $userId,
        );

        if ($id > 0) {
            $ok = $this->updateRows($table, $data, array('id' => $id, 'brand_id' => $brandId));
            if (!$ok) {
                throw new RuntimeException('Unable to update location.');
            }
            $savedId = $id;
            $action = 'inventory.location.updated';
        } else {
            $data['brand_id'] = $brandId;
            $data['created_by_user_id'] = $userId;
            $data['created_at'] = $this->now();
            $savedId = $this->insertRow($table, $data);
            if ($savedId <= 0) {
                throw new RuntimeException('Unable to create location. Check duplicate location code inside the warehouse.');
            }
            $action = 'inventory.location.created';
        }

        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'user_id' => $userId,
            'action_key' => $action,
            'record_table' => $table,
            'record_id' => $savedId,
            'new_data' => $data,
        ));

        return array('id' => $savedId);
    }

    public function toggleLocation(array $context, int $id): array
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        $table = $this->tableName('locations');
        $row = $this->fetchOne("SELECT id, status FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", array($id, $brandId));

        if (empty($row)) {
            throw new RuntimeException('Location not found.');
        }

        $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';

        $this->updateRows($table, array(
            'status' => $newStatus,
            'updated_by_user_id' => (int) ($context['user_id'] ?? 0),
        ), array('id' => $id, 'brand_id' => $brandId));

        return array('id' => $id, 'status' => $newStatus);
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
            'templates' => $this->getActiveTemplates($context),
            'families' => $this->getActiveFamilies($context),
            'attributes' => $this->getActiveAttributes($context),
            'type_defaults' => $this->getTypeDefaultsMatrix(),
            'valuation_options' => (new InventoryItemMasterPolicy())->valuationOptionsForUi(),
            'supply_policies' => InventoryItemMasterPolicy::SUPPLY_POLICIES,
            'item_types' => InventoryItemMasterPolicy::ITEM_TYPES,
        );
    }

    private function getActiveCategories(array $context): array
    {
        $table = $this->tableName('categories');
        return $this->fetchAll(
            "SELECT id, category_name, category_code, parent_id, default_template_id, default_item_type, default_unit_id, default_supply_policy FROM {$table} WHERE brand_id = ? AND status = 'active' ORDER BY category_name ASC",
            array((int) ($context['brand_id'] ?? 0))
        );
    }

    private function getActiveUnits(array $context): array
    {
        $table = $this->tableName('units');
        return $this->fetchAll(
            "SELECT id, unit_name, unit_short_name, decimal_allowed FROM {$table} WHERE brand_id = ? AND status = 'active' ORDER BY unit_name ASC",
            array((int) ($context['brand_id'] ?? 0))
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
        return $this->fetchAll($sql, array((int) ($context['brand_id'] ?? 0)));
    }

    private function getActiveTemplates(array $context): array
    {
        return $this->fetchAll(
            "SELECT id, template_code, template_name, default_item_type, default_supply_policy FROM inventory_item_templates WHERE brand_id = ? AND status = 'active' ORDER BY template_name ASC",
            array((int) ($context['brand_id'] ?? 0))
        );
    }

    private function getActiveFamilies(array $context): array
    {
        return $this->fetchAll(
            "SELECT id, family_code, family_name, default_template_id FROM inventory_product_families WHERE brand_id = ? AND status = 'active' ORDER BY family_name ASC",
            array((int) ($context['brand_id'] ?? 0))
        );
    }

    private function getActiveAttributes(array $context): array
    {
        return $this->fetchAll(
            "SELECT id, attribute_code, attribute_name, attribute_type, data_type, input_type, is_required, is_searchable, is_filterable, is_variant_dimension, is_quality_spec, unit_id, unit_label, min_value, max_value, decimal_precision, sort_order FROM inventory_item_attributes WHERE brand_id = ? AND status = 'active' ORDER BY sort_order ASC, attribute_name ASC",
            array((int) ($context['brand_id'] ?? 0))
        );
    }

    private function getWarehouses(array $context): array
    {
        $table = $this->tableName('warehouses');
        return $this->fetchAll(
            "
            SELECT id, warehouse_code, warehouse_name, branch_id, warehouse_type
            FROM {$table}
            WHERE brand_id = ?
              AND status = 'active'
            ORDER BY is_default DESC, warehouse_name ASC
            ",
            array((int) ($context['brand_id'] ?? 0))
        );
    }

    private function getLocations(array $context): array
    {
        $table = $this->tableName('locations');
        return $this->fetchAll(
            "
            SELECT id, warehouse_id, location_code, location_name, location_type
            FROM {$table}
            WHERE brand_id = ?
              AND status = 'active'
            ORDER BY warehouse_id ASC, location_code ASC
            ",
            array((int) ($context['brand_id'] ?? 0))
        );
    }

    private function assertValidCategoryParent(int $brandId, int $categoryId, int $parentId): void
    {
        $table = $this->tableName('categories');
        $parent = $this->fetchOne(
            "SELECT id, brand_id, parent_id, status FROM {$table} WHERE id = ? LIMIT 1",
            array($parentId)
        );

        if (empty($parent)) {
            throw new RuntimeException('Parent category not found.');
        }
        if ((int) $parent['brand_id'] !== $brandId) {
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
    private function resolveCategoryDefaults(int $brandId, int $categoryId): array
    {
        $table = $this->tableName('categories');
        $chain = array();
        $cursor = $categoryId;
        $guard = 0;
        while ($cursor > 0 && $guard < 20) {
            $row = $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", array($cursor, $brandId));
            if (empty($row)) {
                break;
            }
            array_unshift($chain, $row);
            $cursor = (int) ($row['parent_id'] ?? 0);
            $guard++;
        }

        $merged = array();
        foreach ($chain as $row) {
            if (!empty($row['default_item_type'])) {
                $merged['item_type'] = $row['default_item_type'];
            }
            if (!empty($row['default_template_id'])) {
                $merged['default_template_id'] = (int) $row['default_template_id'];
                $merged['template_id'] = (int) $row['default_template_id'];
            }
            if (!empty($row['default_unit_id'])) {
                $merged['unit_id'] = (int) $row['default_unit_id'];
            }
            if (!empty($row['default_supply_policy'])) {
                $merged['supply_policy'] = $row['default_supply_policy'];
            }
            foreach (array('is_stockable', 'is_purchasable', 'is_saleable', 'is_manufacturable', 'is_returnable', 'is_qc_required') as $flag) {
                $col = 'default_' . $flag;
                if ($row[$col] !== null && $row[$col] !== '') {
                    $merged[$flag] = (int) $row[$col];
                }
            }
            if (!empty($row['default_hsn_code'])) {
                $merged['hsn_code'] = $row['default_hsn_code'];
            }
            if (!empty($row['default_valuation_method'])) {
                $merged['valuation_method'] = $row['default_valuation_method'];
            }
        }

        return $merged;
    }

    private function generateCode(string $prefix, string $name): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', $name));
        $clean = trim($clean, '-');

        if ($clean === '') {
            $clean = strtoupper($prefix);
        }

        return strtoupper($prefix) . '-' . substr($clean, 0, 20);
    }

    private function nextItemCode(int $brandId): string
    {
        $table = $this->tableName('items');
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM {$table} WHERE brand_id = ?", array($brandId));
        $next = ((int) ($row['total'] ?? 0)) + 1;

        return 'ITM-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    private function nextDocumentNo(string $prefix, string $table, string $column, int $brandId): string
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
        int $brandId,
        int $branchId,
        int $warehouseId,
        int $locationId,
        int $itemId,
        ?int $batchId,
        ?int $serialId,
        float $quantity,
        float $unitCost
    ): float {
        $table = $this->tableName('stock_balances');

        $row = $this->fetchOne(
            "
            SELECT *
            FROM {$table}
            WHERE brand_id = ?
              AND warehouse_id = ?
              AND " . ($locationId > 0 ? "location_id = ?" : "location_id IS NULL") . "
              AND item_id = ?
              AND batch_id IS NULL
              AND serial_id IS NULL
            LIMIT 1
            ",
            $locationId > 0
                ? array($brandId, $warehouseId, $locationId, $itemId)
                : array($brandId, $warehouseId, $itemId)
        );

        if (empty($row)) {
            $newQty = $quantity;
            $available = $quantity;
            $totalValue = $quantity * $unitCost;

            $this->insertRow($table, array(
                'brand_id' => $brandId,
                'branch_id' => $branchId > 0 ? $branchId : null,
                'warehouse_id' => $warehouseId,
                'location_id' => $locationId > 0 ? $locationId : null,
                'item_id' => $itemId,
                'batch_id' => null,
                'serial_id' => null,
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
