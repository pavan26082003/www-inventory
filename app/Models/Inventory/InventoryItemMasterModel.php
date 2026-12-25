<?php

namespace App\Models\Inventory;

use RuntimeException;

/**
 * Configurable Item Master services: attributes, templates, families, variants,
 * item UOMs, clone and import. PHP 7.4.33 compatible.
 */
class InventoryItemMasterModel extends InventoryBaseModel
{
    public const DATA_TYPES = array('text', 'integer', 'decimal', 'boolean', 'date', 'datetime', 'json', 'reference');
    public const INPUT_TYPES = array('text', 'textarea', 'number', 'single_select', 'multi_select', 'checkbox', 'colour', 'date', 'datetime', 'unit_value', 'file_reference');
    public const INHERITANCE_MODES = array('item_override', 'family_locked', 'item_only');

    public function __construct(?\mysqli $connection = null)
    {
        parent::__construct($connection);
    }

    // -------------------------------------------------------------------------
    // Attributes
    // -------------------------------------------------------------------------

    public function getAttributes(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $rows = $this->fetchAll(
            "SELECT a.*, u.unit_name, u.unit_short_name,
                    (SELECT COUNT(*) FROM inventory_item_template_attributes ta
                     WHERE ta.brand_id = a.brand_id AND ta.attribute_id = a.id AND ta.status = 'active') AS template_count
             FROM inventory_item_attributes a
             LEFT JOIN inventory_units u ON u.id = a.unit_id AND u.brand_id = a.brand_id
             WHERE a.brand_id = ? AND a.status != 'archived'
             ORDER BY a.sort_order ASC, a.attribute_name ASC",
            array($brandId)
        );

        if (empty($rows)) {
            return array();
        }

        $options = $this->fetchAll(
            "SELECT * FROM inventory_item_attribute_options
             WHERE brand_id = ? AND status != 'archived'
             ORDER BY attribute_id ASC, sort_order ASC, option_label ASC",
            array($brandId)
        );
        $byAttribute = array();
        foreach ($options as $option) {
            $byAttribute[(int) $option['attribute_id']][] = $option;
        }
        foreach ($rows as &$row) {
            $row['options'] = $byAttribute[(int) $row['id']] ?? array();
            $row['attribute_type'] = $row['data_type'] ?? $row['attribute_type'] ?? 'text';
        }
        unset($row);
        return $rows;
    }

    public function saveAttribute(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);
        $name = $this->safeString($payload['attribute_name'] ?? '');
        $code = strtoupper($this->safeString($payload['attribute_code'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Attribute name is required.');
        }
        if ($code === '') {
            $code = strtoupper(trim((string) preg_replace('/[^A-Z0-9]+/i', '_', $name), '_'));
        }

        $dataType = strtolower($this->safeString($payload['data_type'] ?? $payload['attribute_type'] ?? 'text'));
        $inputType = strtolower($this->safeString($payload['input_type'] ?? $this->defaultInputType($dataType)));
        if (!in_array($dataType, self::DATA_TYPES, true)) {
            throw new RuntimeException('Unsupported attribute data type.');
        }
        if (!in_array($inputType, self::INPUT_TYPES, true)) {
            throw new RuntimeException('Unsupported attribute input type.');
        }
        $this->assertInputTypeCompatibility($dataType, $inputType);

        $unitId = (int) ($payload['unit_id'] ?? 0);
        if ($unitId > 0) {
            $this->assertBrandRecord('inventory_units', $unitId, $brandId, 'Unit', true);
        }

        $status = strtolower($this->safeString($payload['status'] ?? 'active'));
        if (!in_array($status, array('active', 'inactive'), true)) {
            $status = 'active';
        }
        $options = isset($payload['options']) && is_array($payload['options']) ? $payload['options'] : array();
        $legacyOptionValues = array();
        foreach ($options as $option) {
            if (is_string($option)) {
                $legacyOptionValues[] = $option;
            } elseif (is_array($option)) {
                $value = $option['option_value'] ?? $option['value'] ?? $option['option_label'] ?? $option['label'] ?? null;
                if ($value !== null && trim((string) $value) !== '') {
                    $legacyOptionValues[] = trim((string) $value);
                }
            }
        }

        $data = array(
            'brand_id' => $brandId,
            'attribute_code' => $code,
            'attribute_name' => $name,
            'description' => $this->nullIfEmpty($payload['description'] ?? ''),
            // Keep the legacy column populated for old readers.
            'attribute_type' => $this->legacyAttributeType($dataType, $inputType),
            'data_type' => $dataType,
            'input_type' => $inputType,
            'options_json' => in_array($inputType, array('single_select', 'multi_select'), true) ? json_encode(array_values($legacyOptionValues)) : null,
            'is_required' => !empty($payload['is_required']) ? 1 : 0,
            'is_searchable' => !empty($payload['is_searchable']) ? 1 : 0,
            'is_filterable' => !empty($payload['is_filterable']) ? 1 : 0,
            'is_variant_dimension' => !empty($payload['is_variant_dimension']) ? 1 : 0,
            'is_quality_spec' => !empty($payload['is_quality_spec']) ? 1 : 0,
            'is_unique_per_item' => !empty($payload['is_unique_per_item']) ? 1 : 0,
            'unit_label' => $this->nullIfEmpty($payload['unit_label'] ?? ''),
            'unit_id' => $unitId > 0 ? $unitId : null,
            'min_value' => $this->nullableNumeric($payload['min_value'] ?? null),
            'max_value' => $this->nullableNumeric($payload['max_value'] ?? null),
            'decimal_precision' => max(0, min(8, (int) ($payload['decimal_precision'] ?? 2))),
            'validation_regex' => $this->nullIfEmpty($payload['validation_regex'] ?? ''),
            'reference_source' => $this->nullIfEmpty($payload['reference_source'] ?? ''),
            'sort_order' => (int) ($payload['sort_order'] ?? 0),
            'default_value' => $this->nullIfEmpty($payload['default_value'] ?? ''),
            'status' => $status,
            'updated_by_user_id' => $userId,
        );

        if (in_array($inputType, array('single_select', 'multi_select'), true) && empty($options)) {
            throw new RuntimeException('Select attributes require at least one option.');
        }

        $this->beginTransaction();
        try {
            if ($id > 0) {
                $existing = $this->assertBrandRecord('inventory_item_attributes', $id, $brandId, 'Attribute');
                unset($data['brand_id']);
                if (!$this->updateRows('inventory_item_attributes', $data, array('id' => $id, 'brand_id' => $brandId))) {
                    throw new RuntimeException('Unable to update attribute.');
                }
                $savedId = $id;
                $action = 'inventory.attribute.updated';
            } else {
                $data['created_by_user_id'] = $userId;
                $data['created_at'] = $this->now();
                $savedId = $this->insertRow('inventory_item_attributes', $data);
                if ($savedId <= 0) {
                    throw new RuntimeException('Unable to create attribute. Check duplicate attribute code.');
                }
                $existing = array();
                $action = 'inventory.attribute.created';
            }

            $this->replaceAttributeOptions($brandId, $savedId, $options, $userId);
            $this->addInventoryAuditLog(array(
                'brand_id' => $brandId,
                'branch_id' => $context['branch_id'] ?? null,
                'user_id' => $userId,
                'action_key' => $action,
                'record_table' => 'inventory_item_attributes',
                'record_id' => $savedId,
                'old_data' => $existing,
                'new_data' => array_merge($data, array('options' => $options)),
            ));
            $this->commit();
            return array('id' => $savedId);
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function toggleAttribute(array $context, int $id): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $row = $this->assertBrandRecord('inventory_item_attributes', $id, $brandId, 'Attribute');
        $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';
        $this->updateRows('inventory_item_attributes', array(
            'status' => $newStatus,
            'updated_by_user_id' => $userId,
        ), array('id' => $id, 'brand_id' => $brandId));
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => $context['branch_id'] ?? null,
            'user_id' => $userId,
            'action_key' => 'inventory.attribute.status_changed',
            'record_table' => 'inventory_item_attributes',
            'record_id' => $id,
            'old_data' => $row,
            'new_data' => array('status' => $newStatus),
        ));
        return array('id' => $id, 'status' => $newStatus);
    }

    private function replaceAttributeOptions(string $brandId, int $attributeId, array $options, int $userId): void
    {
        $this->executeStatement(
            "UPDATE inventory_item_attribute_options
             SET status = 'inactive', updated_by_user_id = ?, updated_at = ?
             WHERE brand_id = ? AND attribute_id = ? AND status != 'archived'",
            array($userId ?: null, $this->now(), $brandId, $attributeId)
        );

        $usedCodes = array();
        $usedValues = array();
        foreach ($options as $index => $option) {
            if (is_string($option)) {
                $option = array('option_label' => $option, 'option_value' => $option);
            }
            if (!is_array($option)) {
                continue;
            }
            $label = $this->safeString($option['option_label'] ?? $option['label'] ?? $option['option_value'] ?? $option['value'] ?? '');
            $value = $this->safeString($option['option_value'] ?? $option['value'] ?? $label);
            if ($label === '' || $value === '') {
                continue;
            }
            $code = strtoupper($this->safeString($option['option_code'] ?? ''));
            if ($code === '') {
                $code = strtoupper(trim((string) preg_replace('/[^A-Z0-9]+/i', '_', $value), '_'));
            }
            if (isset($usedCodes[$code]) || isset($usedValues[strtolower($value)])) {
                throw new RuntimeException('Duplicate attribute option: ' . $label);
            }
            $usedCodes[$code] = true;
            $usedValues[strtolower($value)] = true;

            $existing = $this->fetchOne(
                "SELECT id FROM inventory_item_attribute_options
                 WHERE brand_id = ? AND attribute_id = ? AND (option_code = ? OR option_value = ?)
                 ORDER BY id ASC LIMIT 1",
                array($brandId, $attributeId, $code, $value)
            );
            $row = array(
                'option_code' => $code,
                'option_label' => $label,
                'option_value' => $value,
                'sort_order' => (int) ($option['sort_order'] ?? $index),
                'status' => !empty($option['status']) && $option['status'] === 'inactive' ? 'inactive' : 'active',
                'updated_by_user_id' => $userId ?: null,
            );
            if (!empty($existing['id'])) {
                $this->updateRows('inventory_item_attribute_options', $row, array('id' => (int) $existing['id'], 'brand_id' => $brandId));
            } else {
                $row['brand_id'] = $brandId;
                $row['attribute_id'] = $attributeId;
                $row['created_by_user_id'] = $userId ?: null;
                $row['created_at'] = $this->now();
                if ($this->insertRow('inventory_item_attribute_options', $row) <= 0) {
                    throw new RuntimeException('Unable to save attribute option: ' . $label);
                }
            }
        }
    }

    // -------------------------------------------------------------------------
    // Templates and template-driven item schema
    // -------------------------------------------------------------------------

    public function getTemplates(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        return $this->fetchAll(
            "SELECT t.*,
                (SELECT COUNT(*) FROM inventory_item_template_attributes ta
                 WHERE ta.brand_id = t.brand_id AND ta.template_id = t.id AND ta.status = 'active') AS attribute_count,
                (SELECT COUNT(*) FROM inventory_item_template_attributes ta
                 WHERE ta.brand_id = t.brand_id AND ta.template_id = t.id AND ta.status = 'active' AND ta.is_variant_dimension = 1) AS variant_dimension_count,
                (SELECT COUNT(*) FROM inventory_item_template_categories tc
                 WHERE tc.brand_id = t.brand_id AND tc.template_id = t.id AND tc.status = 'active') AS category_count,
                (SELECT COUNT(*) FROM inventory_items i
                 WHERE i.brand_id = t.brand_id AND i.template_id = t.id AND i.status != 'archived') AS item_count
             FROM inventory_item_templates t
             WHERE t.brand_id = ? AND t.status != 'archived'
             ORDER BY t.template_name ASC",
            array($brandId)
        );
    }

    public function getTemplateDetails(array $context, int $id): array
    {
        $brandId = $this->scopeBrand($context);
        $tpl = $this->assertBrandRecord('inventory_item_templates', $id, $brandId, 'Template');
        $tpl['attributes'] = $this->getTemplateAttributeSchema($context, $id);
        $tpl['categories'] = $this->fetchAll(
            "SELECT tc.category_id, c.category_name, c.category_code, c.parent_id
             FROM inventory_item_template_categories tc
             INNER JOIN inventory_categories c ON c.id = tc.category_id AND c.brand_id = tc.brand_id
             WHERE tc.template_id = ? AND tc.brand_id = ? AND tc.status = 'active'
             ORDER BY c.category_name ASC",
            array($id, $brandId)
        );
        $tpl['category_ids'] = array_map('intval', array_column($tpl['categories'], 'category_id'));
        return $tpl;
    }

    public function getTemplateAttributeSchema(array $context, int $templateId, int $itemId = 0, int $familyId = 0): array
    {
        $brandId = $this->scopeBrand($context);
        if ($templateId <= 0) {
            return array();
        }
        $this->assertBrandRecord('inventory_item_templates', $templateId, $brandId, 'Template', true);
        $rows = $this->fetchAll(
            "SELECT ta.id AS template_attribute_id, ta.template_id, ta.attribute_id,
                    ta.is_required, ta.is_variant_dimension, ta.is_visible, ta.is_editable,
                    ta.inheritance_mode, ta.default_value AS template_default_value, ta.sort_order,
                    a.attribute_code, a.attribute_name, a.description, a.data_type, a.input_type,
                    a.attribute_type, a.default_value AS attribute_default_value, a.is_searchable,
                    a.is_filterable, a.is_quality_spec, a.is_unique_per_item, a.unit_id, a.unit_label,
                    a.min_value, a.max_value, a.decimal_precision, a.validation_regex,
                    a.reference_source, u.unit_name, u.unit_short_name
             FROM inventory_item_template_attributes ta
             INNER JOIN inventory_item_attributes a
               ON a.id = ta.attribute_id AND a.brand_id = ta.brand_id AND a.status = 'active'
             LEFT JOIN inventory_units u ON u.id = a.unit_id AND u.brand_id = a.brand_id
             WHERE ta.brand_id = ? AND ta.template_id = ? AND ta.status = 'active'
             ORDER BY ta.sort_order ASC, a.attribute_name ASC",
            array($brandId, $templateId)
        );
        if (empty($rows)) {
            return array();
        }

        $attributeIds = array_map('intval', array_column($rows, 'attribute_id'));
        $options = $this->fetchOptionsForAttributes($brandId, $attributeIds);
        $itemValues = $itemId > 0 ? $this->fetchAttributeValueMap('inventory_item_attribute_values', 'item_id', $itemId, $brandId) : array();
        $familyValues = $familyId > 0 ? $this->fetchAttributeValueMap('inventory_family_attribute_values', 'family_id', $familyId, $brandId) : array();

        foreach ($rows as &$row) {
            $aid = (int) $row['attribute_id'];
            $itemValue = array_key_exists($aid, $itemValues) ? $itemValues[$aid] : null;
            $familyValue = array_key_exists($aid, $familyValues) ? $familyValues[$aid] : null;
            $defaultValue = $row['template_default_value'] !== null && $row['template_default_value'] !== ''
                ? $row['template_default_value']
                : $row['attribute_default_value'];
            $row['options'] = $options[$aid] ?? array();
            $row['item_value'] = $itemValue;
            $row['family_value'] = $familyValue;
            $row['effective_value'] = $itemValue !== null && $itemValue !== ''
                ? $itemValue
                : ($familyValue !== null && $familyValue !== '' ? $familyValue : $defaultValue);
            $row['value_source'] = $itemValue !== null && $itemValue !== ''
                ? 'item'
                : ($familyValue !== null && $familyValue !== '' ? 'family' : 'default');
        }
        unset($row);
        return $rows;
    }

    public function saveTemplate(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);
        $name = $this->safeString($payload['template_name'] ?? '');
        $code = strtoupper($this->safeString($payload['template_code'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Template name is required.');
        }
        if ($code === '') {
            $code = strtoupper(trim((string) preg_replace('/[^A-Z0-9]+/i', '_', $name), '_'));
        }

        $attributes = isset($payload['attributes']) && is_array($payload['attributes']) ? $payload['attributes'] : array();
        $categoryIds = isset($payload['category_ids']) && is_array($payload['category_ids']) ? array_values(array_unique(array_map('intval', $payload['category_ids']))) : array();
        $this->validateTemplateMappings($brandId, $attributes, $categoryIds);

        $data = array(
            'brand_id' => $brandId,
            'template_code' => $code,
            'template_name' => $name,
            'description' => $this->nullIfEmpty($payload['description'] ?? ''),
            'default_item_type' => $this->nullIfEmpty($payload['default_item_type'] ?? ''),
            'default_supply_policy' => $this->nullIfEmpty($payload['default_supply_policy'] ?? ''),
            'default_is_stockable' => $this->nullableBool($payload, 'default_is_stockable'),
            'default_is_purchasable' => $this->nullableBool($payload, 'default_is_purchasable'),
            'default_is_saleable' => $this->nullableBool($payload, 'default_is_saleable'),
            'default_is_manufacturable' => $this->nullableBool($payload, 'default_is_manufacturable'),
            'default_is_returnable' => $this->nullableBool($payload, 'default_is_returnable'),
            'default_is_qc_required' => $this->nullableBool($payload, 'default_is_qc_required'),
            'status' => in_array(($payload['status'] ?? 'active'), array('active', 'inactive'), true) ? $payload['status'] : 'active',
            'updated_by_user_id' => $userId,
        );

        $this->beginTransaction();
        try {
            if ($id > 0) {
                $existing = $this->assertBrandRecord('inventory_item_templates', $id, $brandId, 'Template');
                unset($data['brand_id']);
                if (!$this->updateRows('inventory_item_templates', $data, array('id' => $id, 'brand_id' => $brandId))) {
                    throw new RuntimeException('Unable to update template.');
                }
                $savedId = $id;
                $action = 'inventory.template.updated';
            } else {
                $data['created_by_user_id'] = $userId;
                $data['created_at'] = $this->now();
                $savedId = $this->insertRow('inventory_item_templates', $data);
                if ($savedId <= 0) {
                    throw new RuntimeException('Unable to create template. Check duplicate template code.');
                }
                $existing = array();
                $action = 'inventory.template.created';
            }

            $this->replaceTemplateAttributes($brandId, $savedId, $attributes, $userId);
            $this->replaceTemplateCategories($brandId, $savedId, $categoryIds);
            $this->addInventoryAuditLog(array(
                'brand_id' => $brandId,
                'branch_id' => $context['branch_id'] ?? null,
                'user_id' => $userId,
                'action_key' => $action,
                'record_table' => 'inventory_item_templates',
                'record_id' => $savedId,
                'old_data' => $existing,
                'new_data' => array_merge($data, array('attributes' => $attributes, 'category_ids' => $categoryIds)),
            ));
            $this->commit();
            return array('id' => $savedId);
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function cloneTemplate(array $context, int $id): array
    {
        $details = $this->getTemplateDetails($context, $id);
        unset($details['id'], $details['created_at'], $details['updated_at']);
        $details['template_code'] = $details['template_code'] . '_COPY';
        $details['template_name'] = $details['template_name'] . ' (Copy)';
        $details['category_ids'] = array_map('intval', $details['category_ids'] ?? array());
        return $this->saveTemplate($context, $details);
    }

    public function toggleTemplate(array $context, int $id): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $row = $this->assertBrandRecord('inventory_item_templates', $id, $brandId, 'Template');
        $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';
        $this->updateRows('inventory_item_templates', array('status' => $newStatus, 'updated_by_user_id' => $userId), array('id' => $id, 'brand_id' => $brandId));
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId, 'branch_id' => $context['branch_id'] ?? null, 'user_id' => $userId,
            'action_key' => 'inventory.template.status_changed', 'record_table' => 'inventory_item_templates',
            'record_id' => $id, 'old_data' => $row, 'new_data' => array('status' => $newStatus),
        ));
        return array('id' => $id, 'status' => $newStatus);
    }

    // -------------------------------------------------------------------------
    // Product families, shared values and independent SKU variants
    // -------------------------------------------------------------------------

    public function getFamilies(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        return $this->fetchAll(
            "SELECT f.*, t.template_name AS default_template_name, t.template_code AS default_template_code,
                (SELECT COUNT(*) FROM inventory_items i
                 WHERE i.brand_id = f.brand_id AND i.product_family_id = f.id AND i.status != 'archived') AS item_count,
                (SELECT COUNT(*) FROM inventory_family_attribute_values fv
                 WHERE fv.brand_id = f.brand_id AND fv.family_id = f.id) AS shared_attribute_count
             FROM inventory_product_families f
             LEFT JOIN inventory_item_templates t ON t.id = f.default_template_id AND t.brand_id = f.brand_id
             WHERE f.brand_id = ? AND f.status != 'archived'
             ORDER BY f.family_name ASC",
            array($brandId)
        );
    }

    public function getFamilyDetails(array $context, int $id): array
    {
        $brandId = $this->scopeBrand($context);
        $family = $this->assertBrandRecord('inventory_product_families', $id, $brandId, 'Product family');
        $templateId = (int) ($family['default_template_id'] ?? 0);
        $family['attribute_schema'] = $templateId > 0 ? $this->getTemplateAttributeSchema($context, $templateId, 0, $id) : array();
        $family['shared_values'] = $this->fetchAll(
            "SELECT fv.*, a.attribute_code, a.attribute_name
             FROM inventory_family_attribute_values fv
             INNER JOIN inventory_item_attributes a ON a.id = fv.attribute_id AND a.brand_id = fv.brand_id
             WHERE fv.brand_id = ? AND fv.family_id = ?
             ORDER BY a.sort_order ASC, a.attribute_name ASC",
            array($brandId, $id)
        );
        $family['variants'] = $this->fetchAll(
            "SELECT i.id, i.item_code, i.sku, i.item_name, i.variant_label, i.variant_signature,
                    i.status, i.standard_cost, i.standard_selling_price, u.unit_short_name,
                    COALESCE(SUM(b.available_quantity), 0) AS available_quantity
             FROM inventory_items i
             LEFT JOIN inventory_units u ON u.id = i.unit_id AND u.brand_id = i.brand_id
             LEFT JOIN inventory_stock_balances b ON b.item_id = i.id AND b.brand_id = i.brand_id AND b.status = 'active'
             WHERE i.brand_id = ? AND i.product_family_id = ? AND i.status != 'archived'
             GROUP BY i.id
             ORDER BY i.item_name ASC, i.id ASC",
            array($brandId, $id)
        );
        if (!empty($family['variants'])) {
            $ids = array_map('intval', array_column($family['variants'], 'id'));
            $valueRows = $this->fetchAll(
                "SELECT v.item_id, v.attribute_id, v.attribute_value, a.attribute_code, a.attribute_name
                 FROM inventory_item_attribute_values v
                 INNER JOIN inventory_item_attributes a ON a.id = v.attribute_id AND a.brand_id = v.brand_id
                 WHERE v.brand_id = ? AND v.item_id IN (" . implode(',', $ids) . ")",
                array($brandId)
            );
            $valueMap = array();
            foreach ($valueRows as $valueRow) {
                $valueMap[(int) $valueRow['item_id']][(string) $valueRow['attribute_code']] = $valueRow['attribute_value'];
            }
            foreach ($family['variants'] as &$variant) {
                $variant['attributes'] = $valueMap[(int) $variant['id']] ?? array();
            }
            unset($variant);
        }
        return $family;
    }

    public function saveFamily(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);
        $name = $this->safeString($payload['family_name'] ?? '');
        $code = strtoupper($this->safeString($payload['family_code'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Family name is required.');
        }
        if ($code === '') {
            $code = strtoupper(trim((string) preg_replace('/[^A-Z0-9]+/i', '_', $name), '_'));
        }
        $templateId = (int) ($payload['default_template_id'] ?? 0);
        if ($templateId > 0) {
            $this->assertBrandRecord('inventory_item_templates', $templateId, $brandId, 'Template', true);
        }
        $sharedValues = isset($payload['shared_values']) && is_array($payload['shared_values']) ? $payload['shared_values'] : array();
        $normalizedShared = $templateId > 0
            ? $this->validateAttributeValues($context, $templateId, 0, $sharedValues, true, true)
            : array('rows' => array(), 'signature' => null, 'label' => null);

        $data = array(
            'brand_id' => $brandId,
            'family_code' => $code,
            'family_name' => $name,
            'description' => $this->nullIfEmpty($payload['description'] ?? ''),
            'default_template_id' => $templateId > 0 ? $templateId : null,
            'status' => in_array(($payload['status'] ?? 'active'), array('active', 'inactive'), true) ? $payload['status'] : 'active',
            'updated_by_user_id' => $userId,
        );

        $this->beginTransaction();
        try {
            if ($id > 0) {
                $existing = $this->assertBrandRecord('inventory_product_families', $id, $brandId, 'Product family');
                unset($data['brand_id']);
                if (!$this->updateRows('inventory_product_families', $data, array('id' => $id, 'brand_id' => $brandId))) {
                    throw new RuntimeException('Unable to update family.');
                }
                $savedId = $id;
                $action = 'inventory.family.updated';
            } else {
                $data['created_by_user_id'] = $userId;
                $data['created_at'] = $this->now();
                $savedId = $this->insertRow('inventory_product_families', $data);
                if ($savedId <= 0) {
                    throw new RuntimeException('Unable to create family. Check duplicate family code.');
                }
                $existing = array();
                $action = 'inventory.family.created';
            }
            $this->replaceAttributeValueRows('inventory_family_attribute_values', 'family_id', $savedId, $brandId, $normalizedShared['rows'], $userId);
            $this->addInventoryAuditLog(array(
                'brand_id' => $brandId, 'branch_id' => $context['branch_id'] ?? null, 'user_id' => $userId,
                'action_key' => $action, 'record_table' => 'inventory_product_families', 'record_id' => $savedId,
                'old_data' => $existing, 'new_data' => array_merge($data, array('shared_values' => $normalizedShared['rows'])),
            ));
            $this->commit();
            return array('id' => $savedId);
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function toggleFamily(array $context, int $id): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $row = $this->assertBrandRecord('inventory_product_families', $id, $brandId, 'Product family');
        $newStatus = $row['status'] === 'active' ? 'inactive' : 'active';
        $this->updateRows('inventory_product_families', array('status' => $newStatus, 'updated_by_user_id' => $userId), array('id' => $id, 'brand_id' => $brandId));
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId, 'branch_id' => $context['branch_id'] ?? null, 'user_id' => $userId,
            'action_key' => 'inventory.family.status_changed', 'record_table' => 'inventory_product_families',
            'record_id' => $id, 'old_data' => $row, 'new_data' => array('status' => $newStatus),
        ));
        return array('id' => $id, 'status' => $newStatus);
    }

    // -------------------------------------------------------------------------
    // Item values, validation and variant signature
    // -------------------------------------------------------------------------

    public function getItemAttributeValues(array $context, int $itemId): array
    {
        $brandId = $this->scopeBrand($context);
        return $this->fetchAll(
            "SELECT v.*, a.attribute_code, a.attribute_name, a.data_type, a.input_type,
                    a.attribute_type, a.is_variant_dimension, a.is_quality_spec, a.unit_id, a.unit_label
             FROM inventory_item_attribute_values v
             INNER JOIN inventory_item_attributes a ON a.id = v.attribute_id AND a.brand_id = v.brand_id
             WHERE v.brand_id = ? AND v.item_id = ?
             ORDER BY a.sort_order ASC, a.attribute_name ASC",
            array($brandId, $itemId)
        );
    }

    public function prepareItemAttributeValues(array $context, int $templateId, int $familyId, array $values, bool $allowIncomplete = false): array
    {
        return $this->validateAttributeValues($context, $templateId, $familyId, $values, false, $allowIncomplete);
    }

    public function saveItemAttributeValues(array $context, int $itemId, array $values, int $templateId = 0, int $familyId = 0, bool $allowIncomplete = false): void
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $normalized = $this->validateAttributeValues($context, $templateId, $familyId, $values, false, $allowIncomplete);
        $this->replaceAttributeValueRows('inventory_item_attribute_values', 'item_id', $itemId, $brandId, $normalized['rows'], $userId);
    }

    private function validateAttributeValues(array $context, int $templateId, int $familyId, array $values, bool $familyMode, bool $allowIncomplete): array
    {
        $brandId = $this->scopeBrand($context);
        if ($templateId <= 0) {
            if (!empty($values)) {
                throw new RuntimeException('Select an item template before entering custom attributes.');
            }
            return array('rows' => array(), 'signature' => null, 'label' => null);
        }
        $schema = $this->getTemplateAttributeSchema($context, $templateId, 0, $familyId);
        $schemaById = array();
        foreach ($schema as $attribute) {
            $schemaById[(int) $attribute['attribute_id']] = $attribute;
        }

        $provided = array();
        foreach ($values as $row) {
            if (!is_array($row)) {
                continue;
            }
            $aid = (int) ($row['attribute_id'] ?? 0);
            if ($aid <= 0) {
                continue;
            }
            if (!isset($schemaById[$aid])) {
                throw new RuntimeException('An attribute does not belong to the selected template.');
            }
            $provided[$aid] = $row['attribute_value'] ?? $row['value'] ?? null;
        }

        $normalizedRows = array();
        $variantParts = array();
        $variantLabels = array();
        foreach ($schema as $attribute) {
            $aid = (int) $attribute['attribute_id'];
            $raw = array_key_exists($aid, $provided) ? $provided[$aid] : null;
            $familyValue = $attribute['family_value'] ?? null;
            $defaultValue = $attribute['template_default_value'] !== null && $attribute['template_default_value'] !== ''
                ? $attribute['template_default_value']
                : $attribute['attribute_default_value'];

            if ($familyMode && !empty($attribute['is_variant_dimension']) && $raw !== null && $raw !== '') {
                throw new RuntimeException('Variant dimension "' . $attribute['attribute_name'] . '" belongs on each SKU, not on the product family.');
            }
            if (!$familyMode && ($attribute['inheritance_mode'] ?? 'item_override') === 'family_locked' && $familyValue !== null && $familyValue !== '') {
                $raw = null; // locked family value is inherited and not stored on SKU.
            }

            $effective = $raw;
            if (($effective === null || $effective === '') && !$familyMode && $familyValue !== null && $familyValue !== '') {
                $effective = $familyValue;
            }
            if (($effective === null || $effective === '') && $defaultValue !== null && $defaultValue !== '') {
                $effective = $defaultValue;
            }

            if (!empty($attribute['is_required']) && ($effective === null || $effective === '' || $effective === array())) {
                if (!$allowIncomplete) {
                    throw new RuntimeException('Required attribute missing: ' . $attribute['attribute_name']);
                }
            }

            if ($raw !== null && $raw !== '' && $raw !== array()) {
                $normalized = $this->normalizeAttributeValue($attribute, $raw);
                $normalizedRows[] = array('attribute_id' => $aid, 'attribute_value' => $normalized);
            } else {
                $normalized = $effective !== null && $effective !== '' ? $this->normalizeAttributeValue($attribute, $effective) : null;
            }

            if (!$familyMode && !empty($attribute['is_variant_dimension'])) {
                if ($normalized === null || $normalized === '') {
                    if (!$allowIncomplete) {
                        throw new RuntimeException('Variant value required: ' . $attribute['attribute_name']);
                    }
                    continue;
                }
                $signatureValue = $this->canonicalVariantValue($normalized);
                $variantParts[] = strtolower((string) $attribute['attribute_code']) . '=' . $signatureValue;
                $variantLabels[] = $attribute['attribute_name'] . ': ' . $this->displayAttributeValue($attribute, $normalized);
            }
        }

        sort($variantParts, SORT_STRING);
        $signature = empty($variantParts) ? null : implode('|', $variantParts);
        if ($signature !== null && strlen($signature) > 620) {
            $signature = 'sha256:' . hash('sha256', $signature);
        }
        return array(
            'rows' => $normalizedRows,
            'signature' => $signature,
            'label' => empty($variantLabels) ? null : implode(' · ', $variantLabels),
        );
    }

    private function normalizeAttributeValue(array $attribute, $raw): string
    {
        $dataType = $attribute['data_type'] ?? 'text';
        $inputType = $attribute['input_type'] ?? 'text';
        if ($inputType === 'multi_select') {
            $values = is_array($raw) ? $raw : json_decode((string) $raw, true);
            if (!is_array($values)) {
                $values = array_filter(array_map('trim', explode(',', (string) $raw)), 'strlen');
            }
            $allowed = array_column($attribute['options'] ?? array(), 'option_value');
            $clean = array();
            foreach ($values as $value) {
                $value = trim((string) $value);
                if ($value === '') {
                    continue;
                }
                if (!empty($allowed) && !in_array($value, $allowed, true)) {
                    throw new RuntimeException('Invalid option for ' . $attribute['attribute_name'] . ': ' . $value);
                }
                $clean[] = $value;
            }
            $clean = array_values(array_unique($clean));
            sort($clean, SORT_STRING);
            return json_encode($clean);
        }
        if ($inputType === 'single_select') {
            $value = trim((string) $raw);
            $allowed = array_column($attribute['options'] ?? array(), 'option_value');
            if (!in_array($value, $allowed, true)) {
                throw new RuntimeException('Invalid option for ' . $attribute['attribute_name'] . '.');
            }
            return $value;
        }
        if ($dataType === 'integer') {
            if (filter_var($raw, FILTER_VALIDATE_INT) === false) {
                throw new RuntimeException($attribute['attribute_name'] . ' must be an integer.');
            }
            $value = (int) $raw;
            $this->assertNumericRange($attribute, $value);
            return (string) $value;
        }
        if ($dataType === 'decimal') {
            if (!is_numeric($raw)) {
                throw new RuntimeException($attribute['attribute_name'] . ' must be numeric.');
            }
            $value = (float) $raw;
            $this->assertNumericRange($attribute, $value);
            $precision = max(0, min(8, (int) ($attribute['decimal_precision'] ?? 2)));
            return number_format($value, $precision, '.', '');
        }
        if ($dataType === 'boolean') {
            return in_array($raw, array(true, 1, '1', 'true', 'yes', 'on'), true) ? '1' : '0';
        }
        if ($dataType === 'date' || $dataType === 'datetime') {
            $timestamp = strtotime((string) $raw);
            if ($timestamp === false) {
                throw new RuntimeException($attribute['attribute_name'] . ' has an invalid date.');
            }
            return $dataType === 'date' ? date('Y-m-d', $timestamp) : date('Y-m-d H:i:s', $timestamp);
        }
        if ($dataType === 'json') {
            if (is_array($raw)) {
                return json_encode($raw);
            }
            json_decode((string) $raw, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new RuntimeException($attribute['attribute_name'] . ' must contain valid JSON.');
            }
            return (string) $raw;
        }

        $value = trim((string) $raw);
        if (!empty($attribute['validation_regex']) && @preg_match('/' . str_replace('/', '\\/', $attribute['validation_regex']) . '/u', '') !== false) {
            if (!preg_match('/' . str_replace('/', '\\/', $attribute['validation_regex']) . '/u', $value)) {
                throw new RuntimeException($attribute['attribute_name'] . ' does not match the required format.');
            }
        }
        return $value;
    }

    private function replaceAttributeValueRows(string $table, string $ownerColumn, int $ownerId, string $brandId, array $rows, int $userId): void
    {
        $this->executeStatement("DELETE FROM {$table} WHERE brand_id = ? AND {$ownerColumn} = ?", array($brandId, $ownerId));
        foreach ($rows as $row) {
            $data = array(
                'brand_id' => $brandId,
                $ownerColumn => $ownerId,
                'attribute_id' => (int) $row['attribute_id'],
                'attribute_value' => $row['attribute_value'],
                'created_at' => $this->now(),
            );
            // family values have audit user columns; item values intentionally do not in current schema.
            if ($table === 'inventory_family_attribute_values') {
                $data['created_by_user_id'] = $userId ?: null;
                $data['updated_by_user_id'] = $userId ?: null;
            }
            if ($this->insertRow($table, $data) <= 0) {
                throw new RuntimeException('Unable to save configurable attribute values.');
            }
        }
    }

    // -------------------------------------------------------------------------
    // Internal validation helpers
    // -------------------------------------------------------------------------

    private function validateTemplateMappings(string $brandId, array $attributes, array $categoryIds): void
    {
        $seen = array();
        foreach ($attributes as $attribute) {
            $aid = (int) ($attribute['attribute_id'] ?? 0);
            if ($aid <= 0) {
                continue;
            }
            if (isset($seen[$aid])) {
                throw new RuntimeException('The same attribute cannot be assigned twice to one template.');
            }
            $seen[$aid] = true;
            $this->assertBrandRecord('inventory_item_attributes', $aid, $brandId, 'Attribute', true);
            $mode = $attribute['inheritance_mode'] ?? 'item_override';
            if (!in_array($mode, self::INHERITANCE_MODES, true)) {
                throw new RuntimeException('Invalid attribute inheritance mode.');
            }
        }
        foreach ($categoryIds as $categoryId) {
            if ($categoryId > 0) {
                $this->assertBrandRecord('inventory_categories', $categoryId, $brandId, 'Category', true);
            }
        }
    }

    private function replaceTemplateAttributes(string $brandId, int $templateId, array $attributes, int $userId): void
    {
        $this->executeStatement(
            "UPDATE inventory_item_template_attributes SET status = 'inactive', updated_by_user_id = ?, updated_at = ? WHERE brand_id = ? AND template_id = ?",
            array($userId ?: null, $this->now(), $brandId, $templateId)
        );
        foreach ($attributes as $index => $attribute) {
            $aid = (int) ($attribute['attribute_id'] ?? 0);
            if ($aid <= 0) {
                continue;
            }
            $row = array(
                'is_required' => !empty($attribute['is_required']) ? 1 : 0,
                'is_variant_dimension' => !empty($attribute['is_variant_dimension']) ? 1 : 0,
                'is_visible' => array_key_exists('is_visible', $attribute) ? (!empty($attribute['is_visible']) ? 1 : 0) : 1,
                'is_editable' => array_key_exists('is_editable', $attribute) ? (!empty($attribute['is_editable']) ? 1 : 0) : 1,
                'inheritance_mode' => in_array(($attribute['inheritance_mode'] ?? 'item_override'), self::INHERITANCE_MODES, true)
                    ? $attribute['inheritance_mode'] : 'item_override',
                'sort_order' => (int) ($attribute['sort_order'] ?? $index),
                'default_value' => $this->nullIfEmpty($attribute['default_value'] ?? ''),
                'status' => 'active',
                'updated_by_user_id' => $userId ?: null,
                'updated_at' => $this->now(),
            );
            $existing = $this->fetchOne(
                "SELECT id FROM inventory_item_template_attributes
                 WHERE brand_id = ? AND template_id = ? AND attribute_id = ? LIMIT 1",
                array($brandId, $templateId, $aid)
            );
            if (!empty($existing['id'])) {
                $this->updateRows('inventory_item_template_attributes', $row, array('id' => (int) $existing['id']));
            } else {
                $row['brand_id'] = $brandId;
                $row['template_id'] = $templateId;
                $row['attribute_id'] = $aid;
                $row['created_at'] = $this->now();
                if ($this->insertRow('inventory_item_template_attributes', $row) <= 0) {
                    throw new RuntimeException('Unable to save template attributes.');
                }
            }
        }
    }

    private function replaceTemplateCategories(string $brandId, int $templateId, array $categoryIds): void
    {
        $this->executeStatement(
            "UPDATE inventory_item_template_categories SET status = 'inactive' WHERE brand_id = ? AND template_id = ?",
            array($brandId, $templateId)
        );
        foreach ($categoryIds as $categoryId) {
            if ($categoryId <= 0) {
                continue;
            }
            $existing = $this->fetchOne(
                "SELECT id FROM inventory_item_template_categories
                 WHERE brand_id = ? AND template_id = ? AND category_id = ? LIMIT 1",
                array($brandId, $templateId, $categoryId)
            );
            if (!empty($existing['id'])) {
                $this->updateRows('inventory_item_template_categories', array('status' => 'active'), array('id' => (int) $existing['id']));
            } else {
                if ($this->insertRow('inventory_item_template_categories', array(
                    'brand_id' => $brandId, 'template_id' => $templateId, 'category_id' => $categoryId,
                    'status' => 'active', 'created_at' => $this->now(),
                )) <= 0) {
                    throw new RuntimeException('Unable to save template categories.');
                }
            }
        }
    }

    private function fetchOptionsForAttributes(string $brandId, array $attributeIds): array
    {
        if (empty($attributeIds)) {
            return array();
        }
        $ids = implode(',', array_map('intval', $attributeIds));
        $rows = $this->fetchAll(
            "SELECT * FROM inventory_item_attribute_options
             WHERE brand_id = ? AND attribute_id IN ({$ids}) AND status = 'active'
             ORDER BY attribute_id ASC, sort_order ASC, option_label ASC",
            array($brandId)
        );
        $out = array();
        foreach ($rows as $row) {
            $out[(int) $row['attribute_id']][] = $row;
        }
        return $out;
    }

    private function fetchAttributeValueMap(string $table, string $ownerColumn, int $ownerId, string $brandId): array
    {
        $rows = $this->fetchAll(
            "SELECT attribute_id, attribute_value FROM {$table} WHERE brand_id = ? AND {$ownerColumn} = ?",
            array($brandId, $ownerId)
        );
        $out = array();
        foreach ($rows as $row) {
            $out[(int) $row['attribute_id']] = $row['attribute_value'];
        }
        return $out;
    }

    private function assertBrandRecord(string $table, int $id, string $brandId, string $label, bool $mustBeActive = false): array
    {
        $sql = "SELECT * FROM {$table} WHERE id = ? AND brand_id = ?";
        if ($mustBeActive) {
            $sql .= " AND status = 'active'";
        }
        $sql .= ' LIMIT 1';
        $row = $this->fetchOne($sql, array($id, $brandId));
        if (empty($row)) {
            throw new RuntimeException($label . ' is invalid, inactive or belongs to another brand.');
        }
        return $row;
    }

    private function defaultInputType(string $dataType): string
    {
        if ($dataType === 'integer' || $dataType === 'decimal') return 'number';
        if ($dataType === 'boolean') return 'checkbox';
        if ($dataType === 'date') return 'date';
        if ($dataType === 'datetime') return 'datetime';
        return 'text';
    }

    private function assertInputTypeCompatibility(string $dataType, string $inputType): void
    {
        $allowed = array(
            'text' => array('text', 'textarea', 'single_select', 'multi_select', 'colour', 'file_reference'),
            'integer' => array('number', 'single_select', 'unit_value'),
            'decimal' => array('number', 'single_select', 'unit_value'),
            'boolean' => array('checkbox', 'single_select'),
            'date' => array('date', 'single_select'),
            'datetime' => array('datetime'),
            'json' => array('textarea', 'multi_select'),
            'reference' => array('single_select', 'file_reference'),
        );
        if (!in_array($inputType, $allowed[$dataType] ?? array(), true)) {
            throw new RuntimeException('The selected input control is not compatible with the attribute data type.');
        }
    }

    private function legacyAttributeType(string $dataType, string $inputType): string
    {
        if ($inputType === 'single_select' || $inputType === 'multi_select') return 'select';
        if ($dataType === 'integer' || $dataType === 'decimal') return 'number';
        if ($dataType === 'boolean') return 'boolean';
        if ($dataType === 'date' || $dataType === 'datetime') return 'date';
        return 'text';
    }

    private function nullableNumeric($value): ?float
    {
        return $value === null || $value === '' ? null : (is_numeric($value) ? (float) $value : null);
    }

    private function nullableBool(array $payload, string $key): ?int
    {
        if (!array_key_exists($key, $payload) || $payload[$key] === '' || $payload[$key] === null) {
            return null;
        }
        return !empty($payload[$key]) ? 1 : 0;
    }

    private function assertNumericRange(array $attribute, float $value): void
    {
        if ($attribute['min_value'] !== null && $attribute['min_value'] !== '' && $value < (float) $attribute['min_value']) {
            throw new RuntimeException($attribute['attribute_name'] . ' must be at least ' . $attribute['min_value'] . '.');
        }
        if ($attribute['max_value'] !== null && $attribute['max_value'] !== '' && $value > (float) $attribute['max_value']) {
            throw new RuntimeException($attribute['attribute_name'] . ' must not exceed ' . $attribute['max_value'] . '.');
        }
    }

    private function canonicalVariantValue(string $value): string
    {
        $decoded = json_decode($value, true);
        if (is_array($decoded)) {
            $decoded = array_map('strval', $decoded);
            sort($decoded, SORT_STRING);
            return strtolower(implode(',', $decoded));
        }
        return strtolower(trim(preg_replace('/\s+/', ' ', $value)));
    }

    private function displayAttributeValue(array $attribute, string $value): string
    {
        $decoded = json_decode($value, true);
        $display = is_array($decoded) ? implode(', ', $decoded) : $value;
        if (!empty($attribute['unit_short_name'])) {
            $display .= ' ' . $attribute['unit_short_name'];
        } elseif (!empty($attribute['unit_label'])) {
            $display .= ' ' . $attribute['unit_label'];
        }
        return $display;
    }

    // -------------------------------------------------------------------------
    // UOMs
    // -------------------------------------------------------------------------

    public function getItemUoms(array $context, int $itemId): array
    {
        $brandId = $this->scopeBrand($context);
        return $this->fetchAll(
            "SELECT u.*, un.unit_name, un.unit_short_name
             FROM inventory_item_uoms u
             LEFT JOIN inventory_units un ON un.id = u.uom_id
             WHERE u.brand_id = ? AND u.item_id = ? AND u.status != 'archived'
             ORDER BY FIELD(u.usage_role, 'stock','purchase','sales','production','issue','pack'), u.id ASC",
            array($brandId, $itemId)
        );
    }

    public function ensureStockUomRow(string $brandId, int $itemId, int $unitId, int $userId = 0): void
    {
        $existing = $this->fetchOne(
            "SELECT id FROM inventory_item_uoms WHERE brand_id = ? AND item_id = ? AND usage_role = 'stock' AND status = 'active' LIMIT 1",
            array($brandId, $itemId)
        );
        if (!empty($existing['id'])) {
            $this->updateRows('inventory_item_uoms', array(
                'uom_id' => $unitId,
                'conversion_to_stock' => 1,
                'is_default_for_role' => 1,
                'updated_by_user_id' => $userId ?: null,
                'updated_at' => $this->now(),
            ), array('id' => (int) $existing['id']));
            return;
        }
        $this->insertRow('inventory_item_uoms', array(
            'brand_id' => $brandId,
            'item_id' => $itemId,
            'uom_id' => $unitId,
            'usage_role' => 'stock',
            'conversion_to_stock' => 1,
            'is_default_for_role' => 1,
            'status' => 'active',
            'created_by_user_id' => $userId ?: null,
            'created_at' => $this->now(),
        ));
    }

    public function replaceItemUoms(array $context, int $itemId, array $rows): void
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $this->executeStatement(
            "UPDATE inventory_item_uoms SET status = 'inactive' WHERE brand_id = ? AND item_id = ? AND usage_role != 'stock'",
            array($brandId, $itemId)
        );

        foreach ($rows as $row) {
            $role = strtolower(trim((string) ($row['usage_role'] ?? '')));
            if (!in_array($role, InventoryItemMasterPolicy::UOM_ROLES, true)) {
                continue;
            }
            if ($role === 'stock') {
                continue;
            }
            $uomId = (int) ($row['uom_id'] ?? 0);
            if ($uomId <= 0) {
                continue;
            }
            $factor = $this->numeric($row['conversion_to_stock'] ?? 1);
            if ($factor <= 0) {
                $factor = 1;
            }
            $this->insertRow('inventory_item_uoms', array(
                'brand_id' => $brandId,
                'item_id' => $itemId,
                'uom_id' => $uomId,
                'usage_role' => $role,
                'conversion_to_stock' => $factor,
                'is_default_for_role' => !empty($row['is_default_for_role']) ? 1 : 0,
                'precision_scale' => (int) ($row['precision_scale'] ?? 4),
                'rounding_rule' => $this->safeString($row['rounding_rule'] ?? 'round_half_up') ?: 'round_half_up',
                'barcode' => $this->nullIfEmpty($row['barcode'] ?? ''),
                'pack_description' => $this->nullIfEmpty($row['pack_description'] ?? ''),
                'status' => 'active',
                'created_by_user_id' => $userId,
                'created_at' => $this->now(),
            ));
        }
    }

    public function saveItemUom(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);
        $itemId = (int) ($payload['item_id'] ?? 0);
        $uomId = (int) ($payload['uom_id'] ?? 0);
        $role = strtolower($this->safeString($payload['usage_role'] ?? 'purchase'));

        if ($itemId <= 0 || $uomId <= 0) {
            throw new RuntimeException('Item and UOM are required.');
        }
        if (!in_array($role, InventoryItemMasterPolicy::UOM_ROLES, true)) {
            throw new RuntimeException('Invalid UOM usage role.');
        }

        $factor = $this->numeric($payload['conversion_to_stock'] ?? 1);
        if ($factor <= 0) {
            throw new RuntimeException('Conversion to stock must be greater than zero.');
        }
        if ($role === 'stock' && abs($factor - 1) > 0.0000001) {
            throw new RuntimeException('Stock UOM conversion must be 1.');
        }

        $data = array(
            'brand_id' => $brandId,
            'item_id' => $itemId,
            'uom_id' => $uomId,
            'usage_role' => $role,
            'conversion_to_stock' => $factor,
            'is_default_for_role' => !empty($payload['is_default_for_role']) ? 1 : 0,
            'precision_scale' => (int) ($payload['precision_scale'] ?? 4),
            'rounding_rule' => $this->safeString($payload['rounding_rule'] ?? 'round_half_up') ?: 'round_half_up',
            'barcode' => $this->nullIfEmpty($payload['barcode'] ?? ''),
            'pack_description' => $this->nullIfEmpty($payload['pack_description'] ?? ''),
            'status' => $this->safeString($payload['status'] ?? 'active') ?: 'active',
            'updated_by_user_id' => $userId,
        );

        if (!empty($data['is_default_for_role'])) {
            $this->executeStatement(
                "UPDATE inventory_item_uoms SET is_default_for_role = 0 WHERE brand_id = ? AND item_id = ? AND usage_role = ?",
                array($brandId, $itemId, $role)
            );
        }

        if ($id > 0) {
            unset($data['brand_id']);
            if (!$this->updateRows('inventory_item_uoms', $data, array('id' => $id, 'brand_id' => $brandId))) {
                throw new RuntimeException('Unable to update item UOM.');
            }
            $savedId = $id;
        } else {
            $data['created_by_user_id'] = $userId;
            $data['created_at'] = $this->now();
            $savedId = $this->insertRow('inventory_item_uoms', $data);
            if ($savedId <= 0) {
                throw new RuntimeException('Unable to create item UOM.');
            }
        }

        if ($role === 'stock') {
            $this->updateRows('inventory_items', array('unit_id' => $uomId), array('id' => $itemId, 'brand_id' => $brandId));
        }

        return array('id' => $savedId);
    }

    /**
     * Resolve posted quantity using item_uom_conversion_enabled (default OFF).
     * When disabled, stock qty equals entered qty (current behaviour).
     *
     * @return array{stock_qty:float,transaction_qty:float,transaction_uom_id:int|null,conversion_factor_applied:float,conversion_enabled:bool}
     */
    public function resolvePostedQuantity(array $context, int $itemId, float $txnQty, $txnUomId = null, string $role = 'purchase'): array
    {
        $brandId = $this->scopeBrand($context);
        $settingsWrap = (new InventorySettingsModel())->getInventorySettings($context);
        $settings = isset($settingsWrap['settings']) && is_array($settingsWrap['settings']) ? $settingsWrap['settings'] : array();
        $enabled = !empty($settings['item_master']['item_uom_conversion_enabled']);
        $uomId = $txnUomId !== null ? (int) $txnUomId : 0;

        if (!$enabled || $uomId <= 0) {
            return array(
                'stock_qty' => $txnQty,
                'transaction_qty' => $txnQty,
                'transaction_uom_id' => $uomId > 0 ? $uomId : null,
                'conversion_factor_applied' => 1.0,
                'conversion_enabled' => $enabled,
            );
        }

        $converted = $this->convertToStockQty($brandId, $itemId, $txnQty, $uomId, $role);
        $converted['conversion_enabled'] = true;
        return $converted;
    }

    /**
     * Convert transaction qty to stock qty once. Feature-flagged externally.
     *
     * @return array{stock_qty:float,transaction_qty:float,transaction_uom_id:int|null,conversion_factor_applied:float}
     */
    public function convertToStockQty(string $brandId, int $itemId, float $txnQty, ?int $txnUomId, string $role = 'purchase'): array
    {
        if ($txnUomId === null || $txnUomId <= 0) {
            return array(
                'stock_qty' => $txnQty,
                'transaction_qty' => $txnQty,
                'transaction_uom_id' => null,
                'conversion_factor_applied' => 1.0,
            );
        }

        $row = $this->fetchOne(
            "SELECT conversion_to_stock, precision_scale, rounding_rule FROM inventory_item_uoms
             WHERE brand_id = ? AND item_id = ? AND uom_id = ? AND usage_role = ? AND status = 'active' LIMIT 1",
            array($brandId, $itemId, $txnUomId, $role)
        );

        if (empty($row)) {
            $row = $this->fetchOne(
                "SELECT conversion_to_stock, precision_scale, rounding_rule FROM inventory_item_uoms
                 WHERE brand_id = ? AND item_id = ? AND uom_id = ? AND status = 'active' LIMIT 1",
                array($brandId, $itemId, $txnUomId)
            );
        }

        $factor = !empty($row) ? (float) $row['conversion_to_stock'] : 1.0;
        if ($factor <= 0) {
            $factor = 1.0;
        }
        $precision = !empty($row) ? (int) $row['precision_scale'] : 4;
        $stockQty = round($txnQty * $factor, $precision);

        return array(
            'stock_qty' => $stockQty,
            'transaction_qty' => $txnQty,
            'transaction_uom_id' => $txnUomId,
            'conversion_factor_applied' => $factor,
        );
    }

    // -------------------------------------------------------------------------
    // Clone item
    // -------------------------------------------------------------------------

    public function cloneItem(array $context, int $itemId, array $overrides = array()): array
    {
        $brandId = $this->scopeBrand($context);
        $source = $this->fetchOne('SELECT * FROM inventory_items WHERE id = ? AND brand_id = ? LIMIT 1', array($itemId, $brandId));
        if (empty($source)) {
            throw new RuntimeException('Source item not found.');
        }

        $payload = $source;
        unset($payload['id'], $payload['created_at'], $payload['updated_at'], $payload['created_by_user_id']);
        $payload['item_name'] = ($source['item_name'] ?? 'Item') . ' (Copy)';
        $payload['item_code'] = '';
        $payload['sku'] = null;
        $payload['barcode_value'] = null;
        $payload['status'] = 'draft';
        $payload['parent_item_id'] = $itemId;
        foreach ($overrides as $k => $v) {
            $payload[$k] = $v;
        }

        $values = $this->getItemAttributeValues($context, $itemId);
        $variantIds = array();
        $templateId = (int) ($source['template_id'] ?? 0);
        if ($templateId > 0) {
            foreach ($this->getTemplateAttributeSchema($context, $templateId, 0, (int) ($source['product_family_id'] ?? 0)) as $schemaRow) {
                if (!empty($schemaRow['is_variant_dimension'])) {
                    $variantIds[(int) $schemaRow['attribute_id']] = true;
                }
            }
        }
        $payload['attribute_values'] = array();
        foreach ($values as $v) {
            if (isset($variantIds[(int) $v['attribute_id']])) {
                continue; // new variant must choose its own combination.
            }
            $payload['attribute_values'][] = array(
                'attribute_id' => $v['attribute_id'],
                'attribute_value' => $v['attribute_value'],
            );
        }

        $uoms = $this->getItemUoms($context, $itemId);
        $payload['uoms'] = array();
        foreach ($uoms as $u) {
            if (($u['usage_role'] ?? '') === 'stock') {
                continue;
            }
            $payload['uoms'][] = $u;
        }

        return (new InventoryMastersModel($this->db))->saveItem($context, $payload);
    }

    // -------------------------------------------------------------------------
    // Import
    // -------------------------------------------------------------------------

    /**
     * Columns and allowed values the Item Masters importer accepts.
     * The sample workbook and CSV are built from this list so a later
     * importer change does not leave the downloadable template behind.
     * Barcode/QR and retired batch/serial fields are not included.
     *
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function importTemplateSchema(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $units = array();
        $categories = array();
        $unitsTable = $this->tableName('units');
        $categoriesTable = $this->tableName('categories');
        $unitRows = $this->fetchAll(
            "SELECT unit_short_name, unit_name FROM `{$unitsTable}` WHERE brand_id = ? AND status = 'active' ORDER BY unit_short_name ASC, unit_name ASC",
            array($brandId)
        );
        foreach ($unitRows as $row) {
            $label = trim((string) ($row['unit_short_name'] ?? ''));
            if ($label === '') {
                $label = trim((string) ($row['unit_name'] ?? ''));
            }
            if ($label !== '') {
                $units[$label] = $label;
            }
        }
        $categoryRows = $this->fetchAll(
            "SELECT category_name FROM `{$categoriesTable}` WHERE brand_id = ? AND status = 'active' ORDER BY category_name ASC LIMIT 40",
            array($brandId)
        );
        foreach ($categoryRows as $row) {
            $label = trim((string) ($row['category_name'] ?? ''));
            if ($label !== '') {
                $categories[] = $label;
            }
        }

        return array(
            'file_name' => 'Inventory_Items_Import_Template',
            'sheet' => 'Items',
            'columns' => array(
                array('header' => 'ITEM NAME', 'required' => true, 'note' => 'Required. This becomes the item name.'),
                array('header' => 'ITEM CODE', 'required' => false, 'note' => 'Optional. Leave blank and Inventory generates a code such as ITM-260101-AB12CD.'),
                array('header' => 'ITEM TYPE', 'required' => false, 'list' => true, 'note' => 'Finished Goods, Raw Materials, or Packaging Materials. Blank uses the import default.'),
                array('header' => 'CATEGORY', 'required' => true, 'note' => 'Required. A new name is created when automatic categories are enabled.'),
                array('header' => 'UNIT', 'required' => true, 'note' => 'Required for stock. Use a short code such as PCS or KG.'),
                array('header' => 'SUPPLY METHOD', 'required' => false, 'list' => true, 'note' => 'Purchased, Manufactured, or Purchased or Manufactured.'),
                array('header' => 'COST', 'required' => false, 'note' => 'Optional standard cost. Use a number, or leave blank.'),
                array('header' => 'OPENING QTY', 'required' => false, 'note' => 'Optional quantity. It is not posted until Post opening stock is set to Yes.'),
                array('header' => 'STATUS', 'required' => false, 'list' => true, 'note' => 'Active or Inactive. Blank is saved as Active.'),
                array('header' => 'SKU', 'required' => false, 'note' => 'Optional. Must be unique in the file and in this brand.'),
                array('header' => 'DESCRIPTION', 'required' => false, 'note' => 'Optional. Blank uses the item name.'),
                array('header' => 'HSN / SAC', 'required' => false, 'note' => 'Optional tax code.'),
                array('header' => 'SELLING PRICE', 'required' => false, 'note' => 'Optional. Use a number, or leave blank.'),
                array('header' => 'REORDER LEVEL', 'required' => false, 'note' => 'Optional. Use a number, or leave blank.'),
            ),
            'lists' => array(
                'ITEM TYPE' => array('Finished Goods', 'Raw Materials', 'Packaging Materials'),
                'SUPPLY METHOD' => array('Purchased', 'Manufactured', 'Purchased or Manufactured'),
                'STATUS' => array('Active', 'Inactive'),
            ),
            'examples' => array(
                array('Item' => 'Finished Jewellery Box', 'Type' => 'Finished Goods', 'Unit' => 'PCS'),
                array('Item' => 'Raw Metal Sheet', 'Type' => 'Raw Materials', 'Unit' => 'KG'),
                array('Item' => 'Packaging Carton', 'Type' => 'Packaging Materials', 'Unit' => 'PCS'),
            ),
            'units' => array_values($units),
            'categories' => $categories,
        );
    }

    /**
     * The browser sends large catalogues as rows_b64 so the JSON body stays
     * text-safe. Older callers still send rows as an array.
     *
     * @param array<string,mixed> $payload
     * @return array<int,mixed>
     */
    protected function importRowsFromPayload(array $payload): array
    {
        if (isset($payload['rows']) && is_array($payload['rows']) && count($payload['rows']) > 0) {
            return array_values($payload['rows']);
        }
        $encoded = trim((string) ($payload['rows_b64'] ?? ''));
        if ($encoded === '') {
            return array();
        }
        $json = base64_decode($encoded, true);
        if ($json === false || $json === '') {
            throw new RuntimeException('The uploaded rows could not be decoded. Reload the file and run Check Data again.');
        }
        $rows = json_decode($json, true);
        if (!is_array($rows)) {
            throw new RuntimeException('The uploaded rows were not a valid list. Reload the file and run Check Data again.');
        }
        return array_values($rows);
    }

    public function previewImport(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $rows = $this->importRowsFromPayload($payload);
        if (count($rows) === 0) {
            throw new RuntimeException('No data rows were received. Reload the file and run Check Data again.');
        }
        $mapping = isset($payload['mapping']) && is_array($payload['mapping']) ? $payload['mapping'] : array();
        $options = $this->normalizeImportOptions($payload);
        $mappedFields = array();
        foreach ($mapping as $targetField) {
            $targetField = trim((string) $targetField);
            if ($targetField !== '' && strpos($targetField, 'attr:') !== 0) {
                $mappedFields[$targetField] = true;
            }
        }

        $preview = array();
        $errors = array();
        $seenCodes = array();
        $seenSkus = array();
        $seenNames = array();
        $ready = 0;
        $warningCount = 0;
        $skippedExisting = 0;
        $usedKeys = array();
        $stockTargetError = $this->importStockTargetError($brandId, $options);
        $unitsByCode = $this->loadUnitLookup($brandId);
        $categoriesByCode = $this->loadCategoryLookup($brandId);
        $policy = new InventoryItemMasterPolicy();
        $stockToPost = 0;

        foreach ($rows as $index => $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $mapped = array();
            foreach ($mapping as $sourceCol => $targetField) {
                if ($targetField === '' || $targetField === null) {
                    continue;
                }
                if (strpos((string) $targetField, 'attr:') === 0) {
                    continue;
                }
                if (array_key_exists($sourceCol, $raw)) {
                    $mapped[$targetField] = $raw[$sourceCol];
                }

                // Auto-heal: stock-statement columns mapped to Unit/code/type → treat value as opening qty.
                if ($this->looksLikeStockQuantityHeader((string) $sourceCol)
                    && in_array((string) $targetField, array('unit_code', 'item_type', 'item_code', 'sku'), true)
                ) {
                    if (!isset($mapped['opening_qty']) && !isset($mapped['stock_qty']) && !isset($mapped['closing_stock'])) {
                        $mapped['opening_qty'] = $raw[$sourceCol];
                    }
                    unset($mapped[$targetField]);
                }
            }

            $rawMapped = $mapped;
            $mapped = $this->normalizeImportMappedRow($mapped, $options, $policy);

            $lineErrors = array();
            $rawUse = trim((string) ($rawMapped['item_use'] ?? ''));
            if ($rawUse !== '') {
                $useKey = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($rawUse)), '_');
                $allowedUses = array(
                    'purchased', 'purchase', 'purchased_stock', 'buy',
                    'manufactured', 'manufacture', 'manufactured_stock', 'make',
                    'purchase_or_manufacture', 'purchased_or_manufactured', 'buy_make', 'make_or_buy',
                    'internal', 'internal_stock', 'internal_stock_consumable', 'consumable',
                    'service', 'service_non_stock', 'non_stock', 'non_stock_service',
                );
                if (!in_array($useKey, $allowedUses, true)) {
                    $lineErrors[] = 'Invalid item use';
                }
            }
            // Legacy TRACKING import columns are ignored: quantities are now the only stock mode.
            foreach (array('opening_qty', 'stock_qty', 'closing_stock', 'quantity_on_hand') as $quantityKey) {
                if (array_key_exists($quantityKey, $rawMapped)
                    && trim((string) $rawMapped[$quantityKey]) !== ''
                    && !is_numeric($rawMapped[$quantityKey])) {
                    $lineErrors[] = 'Invalid opening quantity';
                    break;
                }
            }
            foreach (array('_item_type_error', '_supply_error', '_status_error', '_reorder_error', '_cost_error', '_price_error') as $flag) {
                if (!empty($mapped[$flag])) {
                    $lineErrors[] = (string) $mapped[$flag];
                }
            }
            $lineWarnings = array();
            $name = trim((string) ($mapped['item_name'] ?? ''));
            $code = strtoupper(trim((string) ($mapped['item_code'] ?? '')));
            $sku = trim((string) ($mapped['sku'] ?? ''));
            $openingQty = $this->numeric($mapped['opening_qty'] ?? 0);
            if ($openingQty < 0) {
                if ($options['post_opening_stock']) {
                    $lineErrors[] = 'Opening quantity cannot be negative. Use Stock Out or Stock Adjustment for negative balances.';
                } else {
                    $lineWarnings[] = 'Negative opening quantity was excluded and will not be posted.';
                }
                $openingQty = 0;
            }

            if ($name === '') {
                $lineErrors[] = 'Item name is required.';
            } elseif ($code === '') {
                // Catalogue sheets reuse short names (BALI, TOPS, MIX SIZES) across subgroups.
                // Disambiguate instead of blocking the whole import.
                $originalName = $name;
                $name = $this->disambiguateImportItemName($name, $mapped, $seenNames, $index + 1);
                $mapped['item_name'] = $name;
                if (strcasecmp($name, $originalName) !== 0) {
                    $lineWarnings[] = 'Repeated item name in this file. This row will be saved as "' . $name . '".';
                }
                $seenNames[strtolower($name)] = true;
            } else {
                $nameKey = strtolower($name);
                if (isset($seenNames[$nameKey])) {
                    $lineErrors[] = 'Duplicate item_name in file';
                }
                $seenNames[$nameKey] = true;
            }

            $unitResolved = $this->resolveImportUnitId($mapped, $unitsByCode);
            $unitError = $unitResolved['error'] !== '';
            if (!empty($unitResolved['unit_code'])) {
                $mapped['unit_code'] = $unitResolved['unit_code'];
            }
            if ($unitError) {
                $importUnitCode = trim((string) ($mapped['unit_code'] ?? ''));
                if ($options['auto_create_units'] && $importUnitCode !== '' && !preg_match('/^-?\d+(\.\d+)?$/', $importUnitCode)) {
                    $mapped['_unit_will_create'] = 1;
                } else {
                    $lineErrors[] = $unitResolved['error'];
                }
            } elseif ($unitResolved['unit_id'] > 0) {
                $mapped['unit_id'] = $unitResolved['unit_id'];
            }

            $categoryResolved = $this->resolveImportCategoryId($mapped, $categoriesByCode);
            if ($categoryResolved['error'] !== '') {
                $lineErrors[] = $categoryResolved['error'];
            } elseif ($categoryResolved['category_id'] > 0) {
                $mapped['category_id'] = $categoryResolved['category_id'];
            } elseif ($options['auto_create_categories']
                && (trim((string) ($mapped['category_code'] ?? '')) !== '' || trim((string) ($mapped['category_group'] ?? '')) !== '')
            ) {
                $mapped['_category_will_create'] = 1;
            }
            $categoryLabel = trim((string) ($mapped['category_group'] ?? ''));
            $leafLabel = trim((string) ($mapped['category_code'] ?? ''));
            if (empty($mapped['category_id']) && empty($mapped['_category_will_create']) && $categoryResolved['error'] === '') {
                if ($categoryLabel !== '' || $leafLabel !== '') {
                    $lineErrors[] = 'Category "' . ($leafLabel !== '' ? $leafLabel : $categoryLabel) . '" was not found.';
                } else {
                    $lineErrors[] = 'Category is required. Map Category or Category group.';
                }
            }

            $itemType = $policy->normalizeItemType((string) ($mapped['item_type'] ?? $options['default_item_type']));
            $mapped['item_type'] = $itemType;
            $roles = $policy->buildRoleFields($itemType, $mapped, true);
            if ((int) ($roles['is_stockable'] ?? 0) === 1 && empty($mapped['unit_id']) && empty($mapped['_unit_will_create']) && !$unitError) {
                $lineErrors[] = 'Stock UOM is required. Set Default unit (e.g. PCS) or map a Unit code column.';
            }

            $canPostStock = false;
            if ($options['post_opening_stock'] && $openingQty > 0) {
                if ($stockTargetError !== '') {
                    $lineErrors[] = $stockTargetError;
                } else {
                    $canPostStock = true;
                }
            }
            $mapped['opening_qty'] = $openingQty;

            $exists = array();
            if ($code !== '') {
                if (isset($seenCodes[$code])) {
                    $lineErrors[] = 'Duplicate item code in this file.';
                }
                $seenCodes[$code] = true;
                $exists = $this->findImportExistingItem($brandId, $code, '');
            } elseif ($name !== '') {
                $exists = $this->findImportExistingItem($brandId, '', $name);
                if (!empty($exists['item_code'])) {
                    $mapped['item_code'] = $exists['item_code'];
                }
            }
            $mapped['_existing_id'] = !empty($exists['id']) ? (int) $exists['id'] : 0;
            $mapped['_keep'] = $this->importKeepFields($exists);
            if ((int) $mapped['_existing_id'] > 0 && $options['duplicate_mode'] === 'update') {
                $mappedTargets = array();
                foreach ($mappedFields as $targetName => $unused) {
                    $mappedTargets[(string) $targetName] = true;
                }
                if (!isset($mappedTargets['category_code']) && !isset($mappedTargets['category_group']) && (int) ($exists['category_id'] ?? 0) > 0) {
                    $mapped['category_id'] = (int) $exists['category_id'];
                    $lineErrors = array_values(array_filter($lineErrors, function ($message) {
                        return stripos((string) $message, 'category') === false;
                    }));
                }
                if (!isset($mappedTargets['unit_code']) && (int) ($exists['unit_id'] ?? 0) > 0) {
                    $mapped['unit_id'] = (int) $exists['unit_id'];
                    $lineErrors = array_values(array_filter($lineErrors, function ($message) {
                        $message = (string) $message;
                        return stripos($message, 'unit') === false && stripos($message, 'uom') === false;
                    }));
                }
                foreach (array('item_type', 'supply_policy', 'standard_cost', 'standard_selling_price', 'hsn_code', 'sku', 'description', 'status', 'reorder_level') as $keepKey) {
                    if (!isset($mappedTargets[$keepKey]) && array_key_exists($keepKey, $exists)) {
                        $mapped[$keepKey] = $exists[$keepKey];
                    }
                }
            }

            if ($sku !== '') {
                if (isset($seenSkus[strtolower($sku)])) {
                    $lineErrors[] = 'Duplicate SKU in this file.';
                }
                $seenSkus[strtolower($sku)] = true;
                $skuOwner = $this->fetchOne(
                    "SELECT id FROM inventory_items WHERE brand_id = ? AND sku = ? AND status != 'archived' LIMIT 1",
                    array($brandId, $sku)
                );
                if (!empty($skuOwner['id']) && (int) $skuOwner['id'] !== (int) $mapped['_existing_id']) {
                    $lineErrors[] = 'SKU already belongs to another item.';
                }
            }

            $sourceRow = (int) ($raw['__source_row'] ?? 0);
            if ($sourceRow <= 0) {
                $sourceRow = $index + 2;
            }
            $disposition = 'create';
            if (!empty($lineErrors)) {
                $disposition = 'error';
            } elseif ((int) $mapped['_existing_id'] > 0 && $options['duplicate_mode'] !== 'update') {
                $disposition = 'skip';
                $lineWarnings[] = 'Existing item will be skipped. Choose Update existing to change it.';
                $skippedExisting++;
            } elseif ((int) $mapped['_existing_id'] > 0) {
                $disposition = 'update';
                $ready++;
            } else {
                $ready++;
            }
            if ($canPostStock && ($disposition === 'create' || $disposition === 'update')) {
                $stockToPost++;
            }
            if (!empty($lineWarnings)) {
                $warningCount++;
            }

            // Legacy attr:* mappings are ignored by the simplified master importer.
            $mapped['attribute_values'] = array();
            $mapped['_mapped_fields'] = array_keys($mappedFields);
            $mapped['_row'] = $sourceRow;
            $importKey = 'r' . $sourceRow;
            if (isset($usedKeys[$importKey])) {
                $importKey = 'r' . $sourceRow . '-' . ($index + 1);
            }
            $usedKeys[$importKey] = true;
            $mapped['_import_key'] = $importKey;
            $mapped['_warnings'] = $lineWarnings;
            $mapped['_errors'] = $lineErrors;
            $mapped['_disposition'] = $disposition;
            $mapped['_ok'] = $disposition === 'create' || $disposition === 'update';
            if (!empty($lineErrors)) {
                $errors[] = array('row' => $sourceRow, 'field' => $lineErrors[0], 'errors' => $lineErrors);
            }
            $preview[] = $mapped;
        }

        $jobId = $this->insertRow('inventory_item_import_jobs', array(
            'brand_id' => $brandId,
            'file_name' => $this->nullIfEmpty($payload['file_name'] ?? 'import.csv'),
            'job_status' => 'preview',
            'preview_json' => json_encode(array(
                'mapping' => $mapping,
                'options' => $options,
                'rows' => $preview,
                'errors' => $errors,
            )),
            'created_by_user_id' => (int) ($context['user_id'] ?? 0),
            'created_at' => $this->now(),
        ));

        return array(
            'job_id' => $jobId,
            'total' => count($preview),
            'valid' => $ready,
            'invalid' => count($errors),
            'warnings' => $warningCount,
            'skipped_existing' => $skippedExisting,
            'errors' => $errors,
            'rows' => $preview,
            'options' => $options,
            'opening_stock_rows' => $stockToPost,
            'duplicate_mode' => $options['duplicate_mode'],
        );
    }

    public function commitImport(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $jobId = (int) ($payload['job_id'] ?? 0);
        $job = $this->fetchOne('SELECT * FROM inventory_item_import_jobs WHERE id = ? AND brand_id = ? LIMIT 1', array($jobId, $brandId));
        if (empty($job)) {
            throw new RuntimeException('Import job not found.');
        }

        $preview = json_decode((string) ($job['preview_json'] ?? '{}'), true);
        $rows = isset($preview['rows']) && is_array($preview['rows']) ? $preview['rows'] : array();
        $storedOptions = isset($preview['options']) && is_array($preview['options']) ? $preview['options'] : array();
        $options = $this->normalizeImportOptions($storedOptions);
        if ($this->importOptionsDiffer($options, $payload)) {
            throw new RuntimeException('Import defaults changed. Run Check Data again.');
        }
        $masters = new InventoryMastersModel($this->db);
        $unitsByCode = $this->loadUnitLookup($brandId);
        $categoriesByCode = $this->loadCategoryLookup($brandId);
        $policy = new InventoryItemMasterPolicy();

        $selection = $this->importSelection($rows, $payload);
        $targetRows = $selection['rows'];
        $selectionMode = $selection['mode'];
        $selectionSignature = $selection['signature'];

        // Chunks walk only the requested rows. A later chunk cannot continue into rows
        // the user did not select.
        $chunkSize = isset($payload['chunk_size']) ? (int) $payload['chunk_size'] : 0;
        $chunkSize = $chunkSize > 0 ? max(1, min(50, $chunkSize)) : 0;
        $chunked = $chunkSize > 0;
        $totalRows = count($targetRows);

        $previous = json_decode((string) ($job['result_json'] ?? '{}'), true);
        if (!is_array($previous)) {
            $previous = array();
        }
        $sessionProcessed = isset($previous['session_processed']) && is_array($previous['session_processed'])
            ? $previous['session_processed']
            : array();
        $sameRun = (string) ($previous['selection_signature'] ?? '') === $selectionSignature && empty($payload['restart']);
        if ($sameRun && !empty($previous['done']) && (int) ($previous['total'] ?? -1) === $totalRows) {
            $session = isset($previous['session_processed']) && is_array($previous['session_processed']) ? $previous['session_processed'] : array();
            $already = 0;
            foreach ($targetRows as $targetRow) {
                $targetKey = trim((string) ($targetRow['_import_key'] ?? ''));
                if ($targetKey !== '' && isset($session[$targetKey])) {
                    $already++;
                }
            }
            $replaySource = $previous;
            $replaySource['created'] = 0;
            $replaySource['updated'] = 0;
            $replaySource['stock_posted'] = 0;
            $replaySource['already_processed'] = $already;
            $replaySource['message'] = '';
            $replay = $this->importCommitResponse($replaySource, $selectionMode);
            $replay['job_id'] = $jobId;
            return $replay;
        }
        if (!$sameRun) {
            $previous = array('session_processed' => $sessionProcessed);
        }

        $offset = $chunked ? max(0, (int) ($previous['next_offset'] ?? 0)) : 0;
        if ($offset > $totalRows) {
            $offset = $totalRows;
        }
        $workRows = $chunked ? array_slice($targetRows, $offset, $chunkSize) : $targetRows;

        $created = $sameRun ? (int) ($previous['created'] ?? 0) : 0;
        $updated = $sameRun ? (int) ($previous['updated'] ?? 0) : 0;
        $failed = $sameRun ? (int) ($previous['failed'] ?? 0) : 0;
        $skippedExisting = $sameRun ? (int) ($previous['skipped_existing'] ?? 0) : 0;
        $alreadyProcessed = $sameRun ? (int) ($previous['already_processed'] ?? 0) : 0;
        $stockPosted = $sameRun ? (int) ($previous['stock_posted'] ?? 0) : 0;
        $stockSkipped = $sameRun ? (int) ($previous['stock_skipped'] ?? 0) : 0;
        $stockFailed = $sameRun ? (int) ($previous['stock_failed'] ?? 0) : 0;
        $results = $sameRun && isset($previous['results']) && is_array($previous['results']) ? $previous['results'] : array();
        $failures = $sameRun && isset($previous['failures']) && is_array($previous['failures']) ? $previous['failures'] : array();
        $firstError = $sameRun ? (string) ($previous['first_error'] ?? '') : '';

        foreach ($workRows as $row) {
            $importKey = trim((string) ($row['_import_key'] ?? ''));
            $prior = ($importKey !== '' && isset($sessionProcessed[$importKey]) && is_array($sessionProcessed[$importKey]))
                ? $sessionProcessed[$importKey]
                : array();
            if (!empty($prior) && (string) ($prior['stock'] ?? '') !== 'failed') {
                $alreadyProcessed++;
                $results[] = array(
                    'row' => $row['_row'] ?? ($prior['row'] ?? null),
                    'id' => (int) ($prior['id'] ?? 0),
                    'action' => 'already_processed',
                );
                continue;
            }
            if (!empty($row['_missing'])) {
                $failed++;
                $messageText = 'This row is not part of the current import session.';
                $results[] = array('row' => null, 'action' => 'failed', 'error' => $messageText);
                if (count($failures) < 40) {
                    $failures[] = array('row' => null, 'error' => $messageText);
                }
                if ($firstError === '') {
                    $firstError = $messageText;
                }
                continue;
            }
            if (($row['_disposition'] ?? '') === 'skip') {
                $skippedExisting++;
                $results[] = array(
                    'row' => $row['_row'] ?? null,
                    'action' => 'skipped_existing',
                    'error' => 'Existing item skipped.',
                );
                continue;
            }
            if (empty($row['_ok'])) {
                $failed++;
                $messageText = implode('; ', isset($row['_errors']) && is_array($row['_errors']) ? $row['_errors'] : array('Preview validation failed'));
                $results[] = array(
                    'row' => $row['_row'] ?? null,
                    'action' => 'failed',
                    'error' => $messageText,
                );
                if (count($failures) < 40) {
                    $failures[] = array('row' => $row['_row'] ?? null, 'error' => $messageText);
                }
                if ($firstError === '') {
                    $firstError = $messageText;
                }
                continue;
            }

            try {
                $previewExistingId = (int) ($row['_existing_id'] ?? 0);
                $savePayload = $this->normalizeImportMappedRow($row, $options, $policy);
                $existingIdPreview = (int) ($row['_existing_id'] ?? 0);
                if ($existingIdPreview > 0) {
                    $mappedFields = array();
                    foreach ((isset($row['_mapped_fields']) && is_array($row['_mapped_fields'])) ? $row['_mapped_fields'] : array() as $fieldName) {
                        $mappedFields[(string) $fieldName] = true;
                    }
                    $keep = (isset($row['_keep']) && is_array($row['_keep'])) ? $row['_keep'] : array();
                    foreach ($keep as $keepKey => $keepValue) {
                        if (!isset($mappedFields[(string) $keepKey])) {
                            $savePayload[$keepKey] = $keepValue;
                        }
                    }
                }
                $openingQty = $this->numeric($savePayload['opening_qty'] ?? 0);
                if ($openingQty < 0) {
                    throw new RuntimeException('Opening quantity cannot be negative.');
                }
                if ($options['post_opening_stock'] && $openingQty > 0) {
                    $stockTargetError = $this->importStockTargetError($brandId, $options);
                    if ($stockTargetError !== '') {
                        throw new RuntimeException($stockTargetError);
                    }
                }

                if (empty($savePayload['unit_id'])) {
                    $unitResolved = $this->resolveImportUnitId($savePayload, $unitsByCode);
                    if ($unitResolved['error'] !== '') {
                        if ($options['auto_create_units']) {
                            $unitId = $this->ensureImportUnit($context, $masters, $savePayload, $unitsByCode);
                            if ($unitId > 0) {
                                $savePayload['unit_id'] = $unitId;
                            } else {
                                throw new RuntimeException($unitResolved['error']);
                            }
                        } else {
                            throw new RuntimeException($unitResolved['error']);
                        }
                    } elseif ($unitResolved['unit_id'] > 0) {
                        $savePayload['unit_id'] = $unitResolved['unit_id'];
                    }
                }

                if ($options['auto_create_categories']) {
                    $categoryId = $this->ensureImportCategoryTree($context, $savePayload, $categoriesByCode);
                    if ($categoryId > 0) {
                        $savePayload['category_id'] = $categoryId;
                    }
                } elseif (empty($savePayload['category_id'])) {
                    $categoryResolved = $this->resolveImportCategoryId($savePayload, $categoriesByCode);
                    if ($categoryResolved['category_id'] > 0) {
                        $savePayload['category_id'] = $categoryResolved['category_id'];
                    }
                }

                // Re-resolve at commit time. This makes a timed-out chunk safe to retry:
                // a row created before the timeout becomes an update, not a duplicate item.
                $existingId = $previewExistingId > 0
                    ? $previewExistingId
                    : $this->resolveExistingImportItemId($brandId, $savePayload);
                if ($existingId <= 0 && !empty($prior['id'])) {
                    $existingId = (int) $prior['id'];
                }
                if ($existingId > 0) {
                    $savePayload['id'] = $existingId;
                }

                unset(
                    $savePayload['_ok'],
                    $savePayload['_errors'],
                    $savePayload['_row'],
                    $savePayload['_existing_id'],
                    $savePayload['_category_will_create'],
                    $savePayload['_unit_will_create'],
                    $savePayload['_import_key'],
                    $savePayload['_warnings'],
                    $savePayload['_disposition'],
                    $savePayload['_mapped_fields'],
                    $savePayload['_keep'],
                    $savePayload['unit_code'],
                    $savePayload['category_code'],
                    $savePayload['category_group'],
                    $savePayload['closing_stock'],
                    $savePayload['stock_qty'],
                    $savePayload['quantity_on_hand'],
                    $savePayload['opening_qty']
                );

                $stockRetry = !empty($prior) && (string) ($prior['stock'] ?? '') === 'failed' && (int) ($prior['id'] ?? 0) > 0;
                if ($stockRetry) {
                    $itemId = (int) $prior['id'];
                    $action = 'already_processed';
                    $alreadyProcessed++;
                } else {
                    $res = $masters->saveItem($context, $savePayload);
                    $itemId = (int) ($res['id'] ?? 0);
                    if ($itemId <= 0) {
                        throw new RuntimeException('Unable to save imported item.');
                    }
                    if ($existingId > 0) {
                        $updated++;
                        $action = 'updated';
                    } else {
                        $created++;
                        $action = 'created';
                    }
                }

                $stockAction = 'none';
                if ($options['post_opening_stock'] && $openingQty > 0) {
                    try {
                        $priorImportStock = $this->hasMatchingPriorImportOpeningStock(
                            $brandId,
                            $itemId,
                            (int) $options['warehouse_id'],
                            (int) $options['location_id'],
                            $openingQty,
                            (string) $options['opening_date']
                        );
                        if ($priorImportStock) {
                            $stockAction = 'already_posted';
                        } else {
                            $stockResult = $masters->saveOpeningStock($context, array(
                                'warehouse_id' => (int) $options['warehouse_id'],
                                'location_id' => (int) $options['location_id'],
                                'item_id' => $itemId,
                                'quantity' => $openingQty,
                                'unit_cost' => $this->numeric($savePayload['standard_cost'] ?? 0),
                                'opening_date' => $options['opening_date'],
                                'remarks' => 'CSV item import job #' . $jobId . ' · ' . (string) ($job['file_name'] ?? 'import.csv'),
                                'idempotency_key' => $this->buildImportOpeningStockKey(
                                    (string) ($job['file_name'] ?? 'import.csv'),
                                    (int) ($row['_row'] ?? 0),
                                    $itemId,
                                    (int) $options['warehouse_id'],
                                    (int) $options['location_id'],
                                    (string) $options['opening_date'],
                                    $openingQty
                                ),
                            ));
                            if (empty($stockResult['idempotent'])) {
                                $stockPosted++;
                                $stockAction = 'posted';
                            } else {
                                $stockAction = 'already_posted';
                            }
                        }
                    } catch (\Throwable $stockError) {
                        $stockFailed++;
                        $stockAction = 'failed';
                        $stockMessage = 'Row ' . (int) ($row['_row'] ?? 0) . ': item was saved but opening stock was not posted. ' . $stockError->getMessage();
                        if ($firstError === '') {
                            $firstError = $stockMessage;
                        }
                        if (count($failures) < 40) {
                            $failures[] = array('row' => $row['_row'] ?? null, 'error' => $stockMessage);
                        }
                    }
                } elseif ($openingQty > 0 && !$options['post_opening_stock']) {
                    $stockSkipped++;
                    $stockAction = 'skipped';
                }

                if ($importKey !== '') {
                    $sessionProcessed[$importKey] = array(
                        'action' => $action,
                        'id' => $itemId,
                        'row' => $row['_row'] ?? null,
                        'stock' => $stockAction,
                    );
                }
                $results[] = array(
                    'row' => $row['_row'] ?? null,
                    'id' => $itemId,
                    'action' => $action,
                    'opening_qty' => $openingQty,
                    'stock' => $stockAction,
                );
            } catch (\Throwable $e) {
                $failed++;
                if ($firstError === '') {
                    $firstError = 'Row ' . (int) ($row['_row'] ?? 0) . ': ' . $e->getMessage();
                }
                if (count($failures) < 40) {
                    $failures[] = array('row' => $row['_row'] ?? null, 'error' => $e->getMessage());
                }
                $results[] = array('error' => $e->getMessage(), 'row' => $row['_row'] ?? null, 'action' => 'failed');
            }
        }

        $nextOffset = $chunked ? min($totalRows, $offset + count($workRows)) : $totalRows;
        $done = $nextOffset >= $totalRows;
        $processed = $nextOffset;
        $progressPercent = $totalRows > 0 ? min(100, (int) floor(($processed / $totalRows) * 100)) : 100;

        $resultPayload = array(
            'created' => $created,
            'updated' => $updated,
            'failed' => $failed,
            'skipped_existing' => $skippedExisting,
            'already_processed' => $alreadyProcessed,
            'stock_posted' => $stockPosted,
            'stock_skipped' => $stockSkipped,
            'stock_failed' => $stockFailed,
            'first_error' => $firstError,
            'failures' => $failures,
            'results' => $results,
            'session_processed' => $sessionProcessed,
            'selection_signature' => $selectionSignature,
            'selection_mode' => $selectionMode,
            'next_offset' => $nextOffset,
            'processed' => $processed,
            'total' => $totalRows,
            'done' => $done,
            'progress_percent' => $progressPercent,
        );

        $resultPayload['message'] = $this->importCommitMessage($resultPayload);
        $jobUpdate = array(
            'job_status' => $done ? 'completed' : 'processing',
            'result_json' => json_encode($resultPayload),
        );
        if ($done) {
            $jobUpdate['completed_at'] = $this->now();
        }
        $this->updateRows('inventory_item_import_jobs', $jobUpdate, array('id' => $jobId));

        if ($done && $created === 0 && $updated === 0 && $failed > 0 && $alreadyProcessed === 0 && $skippedExisting === 0) {
            throw new RuntimeException($resultPayload['message']);
        }

        $response = $this->importCommitResponse($resultPayload, $selectionMode);
        $response['job_id'] = $jobId;
        return $response;
    }

    /**
     * @param array<int,mixed> $rows
     * @param array<string,mixed> $payload
     * @return array{mode:string,signature:string,rows:array<int,array<string,mixed>>}
     */
    protected function importSelection(array $rows, array $payload): array
    {
        $mode = strtolower(trim((string) ($payload['selection_mode'] ?? '')));
        if ($mode !== 'selected' && $mode !== 'all_valid') {
            $mode = 'all_valid';
        }

        $byKey = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $key = trim((string) ($row['_import_key'] ?? ''));
            if ($key === '') {
                $key = 'r' . (int) ($row['_row'] ?? 0);
            }
            if (!isset($byKey[$key])) {
                $byKey[$key] = $row;
            }
        }

        $target = array();
        $signature = 'all_valid';
        if ($mode === 'all_valid') {
            foreach ($rows as $row) {
                if (!is_array($row) || !empty($row['_errors'])) {
                    continue;
                }
                $target[] = $row;
            }
        } else {
            $requested = array();
            $rawKeys = isset($payload['selected_keys']) && is_array($payload['selected_keys']) ? $payload['selected_keys'] : array();
            foreach ($rawKeys as $key) {
                $key = trim((string) $key);
                if ($key !== '') {
                    $requested[$key] = true;
                }
            }
            if (count($requested) === 0) {
                throw new RuntimeException('Select at least one row to import.');
            }
            foreach ($requested as $key => $unused) {
                if (!isset($byKey[$key])) {
                    $target[] = array(
                        '_import_key' => $key,
                        '_missing' => 1,
                        '_ok' => false,
                        '_errors' => array('This row is not part of the current import session.'),
                        '_disposition' => 'error',
                    );
                    continue;
                }
                $target[] = $byKey[$key];
            }
            $signature = sha1(implode("\n", array_keys($requested)));
        }

        if (count($target) === 0) {
            throw new RuntimeException('No valid rows are available to import.');
        }

        return array(
            'mode' => $mode,
            'signature' => $signature,
            'rows' => $target,
        );
    }

    /**
     * @param array<string,mixed> $stored
     * @param array<string,mixed> $payload
     */
    protected function importOptionsDiffer(array $stored, array $payload): bool
    {
        $watched = array('duplicate_mode', 'post_opening_stock', 'default_item_type', 'default_unit_code', 'warehouse_id', 'location_id', 'opening_date');
        $present = false;
        foreach ($watched as $key) {
            if (array_key_exists($key, $payload)) {
                $present = true;
                break;
            }
        }
        if (!$present) {
            return false;
        }
        $incoming = $this->normalizeImportOptions(array_merge($stored, $payload));
        foreach (array('duplicate_mode', 'default_item_type', 'default_unit_code') as $key) {
            if ((string) ($incoming[$key] ?? '') !== (string) ($stored[$key] ?? '')) {
                return true;
            }
        }
        if ((bool) ($incoming['post_opening_stock'] ?? false) !== (bool) ($stored['post_opening_stock'] ?? false)) {
            return true;
        }
        if (!empty($stored['post_opening_stock']) || !empty($incoming['post_opening_stock'])) {
            if ((int) ($incoming['warehouse_id'] ?? 0) !== (int) ($stored['warehouse_id'] ?? 0)) {
                return true;
            }
            if ((int) ($incoming['location_id'] ?? 0) !== (int) ($stored['location_id'] ?? 0)) {
                return true;
            }
            if ((string) ($incoming['opening_date'] ?? '') !== (string) ($stored['opening_date'] ?? '')) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<string,mixed> $result
     * @return array<string,mixed>
     */
    protected function importCommitResponse(array $result, string $selectionMode): array
    {
        $message = (string) ($result['message'] ?? '');
        if ($message === '') {
            $message = $this->importCommitMessage($result);
        }
        return array(
            'created' => (int) ($result['created'] ?? 0),
            'updated' => (int) ($result['updated'] ?? 0),
            'failed' => (int) ($result['failed'] ?? 0),
            'skipped_existing' => (int) ($result['skipped_existing'] ?? 0),
            'already_processed' => (int) ($result['already_processed'] ?? 0),
            'stock_posted' => (int) ($result['stock_posted'] ?? 0),
            'stock_skipped' => (int) ($result['stock_skipped'] ?? 0),
            'stock_failed' => (int) ($result['stock_failed'] ?? 0),
            'first_error' => (string) ($result['first_error'] ?? ''),
            'failures' => isset($result['failures']) && is_array($result['failures']) ? $result['failures'] : array(),
            'processed' => (int) ($result['processed'] ?? 0),
            'total' => (int) ($result['total'] ?? 0),
            'next_offset' => (int) ($result['next_offset'] ?? 0),
            'done' => !empty($result['done']),
            'progress_percent' => (int) ($result['progress_percent'] ?? 0),
            'selection_mode' => $selectionMode,
            'message' => $message,
        );
    }

    /**
     * @param array<string,mixed> $result
     */
    protected function importCommitMessage(array $result): string
    {
        $created = (int) ($result['created'] ?? 0);
        $updated = (int) ($result['updated'] ?? 0);
        $failed = (int) ($result['failed'] ?? 0);
        $skipped = (int) ($result['skipped_existing'] ?? 0);
        $already = (int) ($result['already_processed'] ?? 0);
        $stockFailed = (int) ($result['stock_failed'] ?? 0);
        $done = !empty($result['done']);
        if (!$done) {
            return 'Importing: ' . (int) ($result['processed'] ?? 0) . ' of ' . (int) ($result['total'] ?? 0) . ' selected rows.';
        }
        $prefix = ($failed > 0 || $stockFailed > 0) ? 'Import finished with problems: ' : 'Import completed: ';
        $message = $prefix . $created . ' created, ' . $updated . ' updated, ' . $skipped . ' skipped, ' . $failed . ' failed';
        if ($already > 0) {
            $message .= ', ' . $already . ' already processed';
        }
        if ($stockFailed > 0) {
            $message .= ', ' . $stockFailed . ' opening-stock failed';
        }
        $first = trim((string) ($result['first_error'] ?? ''));
        if ($first !== '' && ($failed > 0 || $stockFailed > 0)) {
            $message .= '. ' . $first;
        }
        return $message;
    }

    protected function importStockTargetError(string $brandId, array $options): string
    {
        if (empty($options['post_opening_stock'])) {
            return '';
        }
        $warehouseId = (int) ($options['warehouse_id'] ?? 0);
        $locationId = (int) ($options['location_id'] ?? 0);
        if ($warehouseId <= 0 || $locationId <= 0) {
            return 'Warehouse and stock location are required to post opening quantity.';
        }
        $warehouse = $this->fetchOne(
            "SELECT id, status FROM inventory_warehouses WHERE id = ? AND brand_id = ? LIMIT 1",
            array($warehouseId, $brandId)
        );
        if (empty($warehouse) || (string) ($warehouse['status'] ?? '') !== 'active') {
            return 'Warehouse is not available for this brand.';
        }
        $location = $this->fetchOne(
            "SELECT id, status, is_stock_holding, is_quarantine
             FROM inventory_warehouse_locations
             WHERE id = ? AND brand_id = ? AND warehouse_id = ?
             LIMIT 1",
            array($locationId, $brandId, $warehouseId)
        );
        if (empty($location) || (string) ($location['status'] ?? '') !== 'active') {
            return 'Stock location is not available for this warehouse.';
        }
        if ((int) ($location['is_stock_holding'] ?? 0) !== 1) {
            return 'Opening stock requires a stock-holding location.';
        }
        if ((int) ($location['is_quarantine'] ?? 0) === 1) {
            return 'Opening stock cannot post into a quarantine location.';
        }
        return '';
    }

    /**
     * Resolve an item again at commit time so a chunk can be retried safely after
     * a timeout or network interruption without creating a duplicate item row.
     */
    protected function resolveExistingImportItemId(string $brandId, array $mapped): int
    {
        $code = strtoupper(trim((string) ($mapped['item_code'] ?? '')));
        if ($code !== '') {
            $row = $this->fetchOne(
                "SELECT id FROM inventory_items WHERE brand_id = ? AND item_code = ? AND status != 'archived' LIMIT 1",
                array($brandId, $code)
            );
            if (!empty($row['id'])) {
                return (int) $row['id'];
            }
        }

        $sku = trim((string) ($mapped['sku'] ?? ''));
        if ($sku !== '') {
            $row = $this->fetchOne(
                "SELECT id FROM inventory_items WHERE brand_id = ? AND sku = ? AND status != 'archived' LIMIT 1",
                array($brandId, $sku)
            );
            if (!empty($row['id'])) {
                return (int) $row['id'];
            }
        }

        $name = trim((string) ($mapped['item_name'] ?? ''));
        if ($name !== '') {
            $row = $this->fetchOne(
                "SELECT id FROM inventory_items WHERE brand_id = ? AND item_name = ? AND status != 'archived' LIMIT 1",
                array($brandId, $name)
            );
            if (!empty($row['id'])) {
                return (int) $row['id'];
            }
        }

        return 0;
    }

    /**
     * Build an opening-stock idempotency key that survives a fresh Preview/job id.
     */
    protected function buildImportOpeningStockKey(
        string $fileName,
        int $rowNumber,
        int $itemId,
        int $warehouseId,
        int $locationId,
        string $openingDate,
        float $quantity
    ): string {
        $fingerprint = implode('|', array(
            strtolower(trim($fileName)),
            $rowNumber,
            $itemId,
            $warehouseId,
            $locationId,
            $openingDate,
            number_format($quantity, 6, '.', ''),
        ));
        return 'item-import-' . substr(sha1($fingerprint), 0, 40);
    }

    /**
     * Detect stock already posted by a previous CSV import attempt. This covers
     * imports that timed out before the old job could persist its progress.
     */
    protected function hasMatchingPriorImportOpeningStock(
        string $brandId,
        int $itemId,
        int $warehouseId,
        int $locationId,
        float $quantity,
        string $openingDate
    ): bool {
        if ($this->brandMissing($brandId) || $itemId <= 0 || $warehouseId <= 0 || $locationId <= 0 || $quantity <= 0 || $openingDate === '') {
            return false;
        }
        $row = $this->fetchOne(
            "SELECT osi.id
             FROM inventory_opening_stock_items osi
             INNER JOIN inventory_opening_stock os ON os.id = osi.opening_stock_id AND os.brand_id = osi.brand_id
             WHERE osi.brand_id = ?
               AND osi.item_id = ?
               AND osi.warehouse_id = ?
               AND osi.location_id = ?
               AND ABS(osi.quantity - ?) < 0.000001
               AND os.opening_date = ?
               AND os.remarks LIKE 'CSV item import job #%'
             ORDER BY osi.id DESC
             LIMIT 1",
            array($brandId, $itemId, $warehouseId, $locationId, $quantity, $openingDate)
        );
        return !empty($row['id']);
    }

    /**
     * @return array<string,int> lowercase code/name => unit id
     */
    protected function loadUnitLookup(string $brandId): array
    {
        $rows = $this->fetchAll(
            "SELECT id, unit_short_name, unit_name FROM inventory_units WHERE brand_id = ? AND status = 'active'",
            array($brandId)
        );
        $map = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            foreach (array($row['unit_short_name'] ?? '', $row['unit_name'] ?? '') as $label) {
                $key = strtolower(trim((string) $label));
                if ($key !== '') {
                    $map[$key] = $id;
                }
            }
        }
        return $map;
    }

    /**
     * @return array<string,int> lowercase code/name => category id
     */
    protected function loadCategoryLookup(string $brandId): array
    {
        $rows = $this->fetchAll(
            "SELECT id, category_code, category_name FROM inventory_categories WHERE brand_id = ? AND status = 'active'",
            array($brandId)
        );
        $map = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            foreach (array($row['category_code'] ?? '', $row['category_name'] ?? '') as $label) {
                $key = strtolower(trim((string) $label));
                if ($key !== '') {
                    $map[$key] = $id;
                }
            }
        }
        return $map;
    }

    /**
     * @param array<string,mixed> $mapped
     * @param array<string,int>   $unitsByCode
     * @return array{unit_id:int,error:string}
     */
    protected function resolveImportUnitId(array $mapped, array $unitsByCode): array
    {
        if (!empty($mapped['unit_id']) && (int) $mapped['unit_id'] > 0) {
            return array('unit_id' => (int) $mapped['unit_id'], 'unit_code' => '', 'error' => '');
        }
        $raw = trim((string) ($mapped['unit_code'] ?? ''));
        if ($raw === '') {
            return array('unit_id' => 0, 'unit_code' => '', 'error' => '');
        }
        // Pure numeric values are almost always closing-stock quantities mis-mapped as UOM.
        if (preg_match('/^-?\d+(\.\d+)?$/', $raw)) {
            return array(
                'unit_id' => 0,
                'unit_code' => '',
                'error' => 'Unit "' . $raw . '" looks like a quantity, not a unit such as PCS, KG or MTR.',
            );
        }
        $key = strtolower($raw);
        $aliases = array(
            'pc' => 'pcs', 'piece' => 'pcs', 'pieces' => 'pcs', 'nos' => 'pcs', 'no' => 'pcs', 'each' => 'pcs', 'ea' => 'pcs',
            'kilogram' => 'kg', 'kilograms' => 'kg', 'kgs' => 'kg',
            'gram' => 'g', 'grams' => 'g', 'gm' => 'g',
            'meter' => 'mtr', 'meters' => 'mtr', 'metre' => 'mtr', 'metres' => 'mtr',
            'litre' => 'ltr', 'liter' => 'ltr', 'litres' => 'ltr', 'liters' => 'ltr',
        );
        if (isset($aliases[$key]) && isset($unitsByCode[$aliases[$key]])) {
            $key = $aliases[$key];
            $raw = strtoupper($key);
        }
        if (isset($unitsByCode[$key])) {
            return array('unit_id' => (int) $unitsByCode[$key], 'unit_code' => strtoupper($key), 'error' => '');
        }
        return array(
            'unit_id' => 0,
            'unit_code' => strtoupper($raw),
            'error' => 'Unknown unit "' . $raw . '". Use an existing unit such as PCS, KG or MTR.',
        );
    }

    /**
     * @param array<string,mixed> $mapped
     * @param array<string,int>   $categoriesByCode
     * @return array{category_id:int,error:string}
     */
    protected function resolveImportCategoryId(array $mapped, array $categoriesByCode): array
    {
        if (!empty($mapped['category_id']) && (int) $mapped['category_id'] > 0) {
            return array('category_id' => (int) $mapped['category_id'], 'error' => '');
        }
        $raw = trim((string) ($mapped['category_code'] ?? ''));
        if ($raw === '') {
            return array('category_id' => 0, 'error' => '');
        }
        $key = strtolower($raw);
        if (isset($categoriesByCode[$key])) {
            return array('category_id' => (int) $categoriesByCode[$key], 'error' => '');
        }
        // Soft: unknown category does not hard-fail create; item can be uncategorized.
        return array('category_id' => 0, 'error' => '');
    }

    /**
     * Make catalogue item names unique within the import file.
     *
     * @param array<string,mixed> $mapped
     * @param array<string,bool>  $seenNames
     */
    protected function disambiguateImportItemName(string $name, array $mapped, array $seenNames, int $rowNumber): string
    {
        $base = trim($name);
        if ($base === '') {
            return $base;
        }
        $key = strtolower($base);
        if (!isset($seenNames[$key])) {
            return $base;
        }

        $group = trim((string) ($mapped['category_code'] ?? ''));
        $size = trim((string) ($mapped['description'] ?? ''));
        $candidates = array();
        if ($group !== '') {
            $candidates[] = $base . ' — ' . $group;
        }
        if ($group !== '' && $size !== '' && strcasecmp($size, $base) !== 0) {
            $candidates[] = $base . ' — ' . $group . ' (' . $size . ')';
        }
        if ($size !== '' && strcasecmp($size, $base) !== 0) {
            $candidates[] = $base . ' (' . $size . ')';
        }
        $candidates[] = $base . ' #' . $rowNumber;

        foreach ($candidates as $candidate) {
            if (!isset($seenNames[strtolower($candidate)])) {
                return $candidate;
            }
        }
        return $base . ' #' . $rowNumber . '-' . substr(md5($base . $rowNumber), 0, 4);
    }

    /**
     * @param array<string,mixed> $payload
     * @return array{
     *   default_unit_code:string,
     *   default_item_type:string,
     *   auto_create_categories:bool,
     *   post_opening_stock:bool,
     *   warehouse_id:int,
     *   location_id:int,
     *   opening_date:string
     * }
     */
    protected function normalizeImportOptions(array $payload): array
    {
        $policy = new InventoryItemMasterPolicy();
        $unit = strtoupper(trim((string) ($payload['default_unit_code'] ?? 'PCS')));
        if ($unit === '') {
            $unit = 'PCS';
        }
        $date = trim((string) ($payload['opening_date'] ?? ''));
        if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }

        $postStock = false;
        if (array_key_exists('post_opening_stock', $payload)) {
            $rawPost = $payload['post_opening_stock'];
            $postStock = $rawPost === true || $rawPost === 1 || $rawPost === '1';
        }
        $duplicateMode = strtolower(trim((string) ($payload['duplicate_mode'] ?? 'skip')));
        if (!in_array($duplicateMode, array('skip', 'update'), true)) {
            $duplicateMode = 'skip';
        }
        $autoCats = array_key_exists('auto_create_categories', $payload)
            ? !empty($payload['auto_create_categories'])
            : true;
        $autoUnits = array_key_exists('auto_create_units', $payload)
            ? !empty($payload['auto_create_units'])
            : true;

        return array(
            'default_unit_code' => $unit,
            'default_item_type' => $policy->normalizeItemType((string) ($payload['default_item_type'] ?? 'finished_goods')),
            'auto_create_categories' => $autoCats,
            'auto_create_units' => $autoUnits,
            'post_opening_stock' => $postStock,
            'duplicate_mode' => $duplicateMode,
            'warehouse_id' => (int) ($payload['warehouse_id'] ?? 0),
            'location_id' => (int) ($payload['location_id'] ?? 0),
            'opening_date' => $date,
        );
    }

    /**
     * @param array<string,mixed> $mapped
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    protected function normalizeImportMappedRow(array $mapped, array $options, InventoryItemMasterPolicy $policy): array
    {
        // Collapse quantity aliases into opening_qty.
        $qtyRaw = null;
        foreach (array('opening_qty', 'stock_qty', 'closing_stock', 'quantity_on_hand') as $qtyKey) {
            if (array_key_exists($qtyKey, $mapped) && $mapped[$qtyKey] !== '' && $mapped[$qtyKey] !== null) {
                $qtyRaw = $mapped[$qtyKey];
                break;
            }
        }
        $mapped['opening_qty'] = $this->numeric($qtyRaw ?? 0);

        $rawType = trim((string) ($mapped['item_type'] ?? ''));
        $typeKey = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($rawType)), '_');
        $typeAliases = array(
            'finished_good' => 'finished_goods', 'finished_goods' => 'finished_goods',
            'finished_product' => 'finished_goods', 'finished_products' => 'finished_goods', 'fg' => 'finished_goods',
            'raw_material' => 'raw_material', 'raw_materials' => 'raw_material', 'rm' => 'raw_material',
            'packaging_material' => 'packaging_material', 'packaging_materials' => 'packaging_material',
            'packaging' => 'packaging_material', 'packing_material' => 'packaging_material',
            'packing_materials' => 'packaging_material', 'packing' => 'packaging_material', 'pm' => 'packaging_material',
        );
        $defaultType = $policy->normalizeItemType((string) ($options['default_item_type'] ?? 'finished_goods'));
        if ($typeKey === '') {
            $itemType = $defaultType;
        } elseif (isset($typeAliases[$typeKey])) {
            $itemType = $typeAliases[$typeKey];
        } else {
            $mapped['_item_type_error'] = 'Item type "' . $rawType . '" is not one of Finished Goods, Raw Materials or Packaging Materials.';
            $itemType = $defaultType;
        }
        $mapped['item_type'] = $itemType;

        $rawSupply = trim((string) ($mapped['supply_policy'] ?? ''));
        $supplyKey = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($rawSupply)), '_');
        $supplyAliases = array(
            'purchased' => 'buy', 'purchase' => 'buy', 'buy' => 'buy', 'bought' => 'buy',
            'manufactured' => 'make', 'manufacture' => 'make', 'make' => 'make',
            'both' => 'make_or_buy', 'purchased_or_manufactured' => 'make_or_buy',
            'purchase_or_manufacture' => 'make_or_buy', 'make_or_buy' => 'make_or_buy',
            'buy_or_make' => 'make_or_buy', 'make_and_buy' => 'make_or_buy',
            'not_applicable' => 'not_applicable', 'na' => 'not_applicable', 'none' => 'not_applicable',
        );
        if ($supplyKey === '') {
            $supply = (string) $policy->typeDefaults($itemType)['supply_policy'];
        } elseif (isset($supplyAliases[$supplyKey])) {
            $supply = $supplyAliases[$supplyKey];
        } else {
            $mapped['_supply_error'] = 'Supply method "' . $rawSupply . '" is not Buy, Make, Make or Buy, or Not applicable.';
            $supply = (string) $policy->typeDefaults($itemType)['supply_policy'];
        }
        $roles = $policy->buildRoleFields($itemType, array('supply_policy' => $supply), true);
        $mapped['supply_policy'] = $roles['supply_policy'];
        $mapped['is_stockable'] = (int) $roles['is_stockable'];
        $mapped['is_purchasable'] = (int) $roles['is_purchasable'];
        $mapped['is_manufacturable'] = (int) $roles['is_manufacturable'];
        $mapped['is_saleable'] = (int) $roles['is_saleable'];
        $mapped['is_returnable'] = (int) $roles['is_returnable'];
        $mapped['is_qc_required'] = (int) $roles['is_qc_required'];
        $mapped['is_asset_item'] = (int) $roles['is_asset_item'];
        unset($mapped['item_use'], $mapped['barcode_value'], $mapped['tracking']);

        foreach (array('standard_cost' => '_cost_error', 'standard_selling_price' => '_price_error', 'reorder_level' => '_reorder_error') as $numberKey => $numberFlag) {
            if (array_key_exists($numberKey, $mapped) && trim((string) $mapped[$numberKey]) !== '' && !is_numeric($mapped[$numberKey])) {
                $mapped[$numberFlag] = ucfirst(str_replace('_', ' ', $numberKey)) . ' must be a number.';
            }
        }

        // Always quantity-based. Do not resurrect tracking from old worksheets.
        unset($mapped['tracking']);
        $mapped['batch_tracking_enabled'] = 0;
        $mapped['serial_tracking_enabled'] = 0;
        $mapped['expiry_tracking_enabled'] = 0;
        $mapped['warranty_tracking_enabled'] = 0;

        if (trim((string) ($mapped['unit_code'] ?? '')) === '' && empty($mapped['unit_id'])) {
            $mapped['unit_code'] = $options['default_unit_code'];
        }

        $name = trim((string) ($mapped['item_name'] ?? ''));
        $description = trim((string) ($mapped['description'] ?? ''));
        if ($description === '' && $name !== '') {
            $mapped['description'] = $name;
        }

        $rawStatus = strtolower(trim((string) ($mapped['status'] ?? '')));
        $statusAliases = array('active' => 'active', 'enabled' => 'active', 'inactive' => 'inactive', 'disabled' => 'inactive');
        if ($rawStatus === '') {
            $mapped['status'] = 'active';
        } elseif (isset($statusAliases[$rawStatus])) {
            $mapped['status'] = $statusAliases[$rawStatus];
        } else {
            $mapped['_status_error'] = 'Status "' . trim((string) $mapped['status']) . '" must be Active or Inactive.';
            $mapped['status'] = 'active';
        }

        return $mapped;
    }

    /**
     * Create a simple stock unit on import when a client uses a new UOM code.
     *
     * @param array<string,mixed> $mapped
     * @param array<string,int>   $unitsByCode
     */
    protected function ensureImportUnit(
        array $context,
        InventoryMastersModel $masters,
        array $mapped,
        array &$unitsByCode
    ): int {
        $code = strtoupper(trim((string) ($mapped['unit_code'] ?? '')));
        if ($code === '' || preg_match('/^-?\d+(\.\d+)?$/', $code)) {
            return 0;
        }
        $key = strtolower($code);
        if (isset($unitsByCode[$key])) {
            return (int) $unitsByCode[$key];
        }

        $decimalCodes = array('KG','G','GM','GRAM','LTR','L','ML','MTR','M','CM','MM','SQM','CBM');
        $saved = $masters->saveUnit($context, array(
            'unit_name' => $code,
            'unit_short_name' => $code,
            'decimal_allowed' => in_array($code, $decimalCodes, true) ? 1 : 0,
            'description' => 'Created from client item import',
            'status' => 'active',
        ));
        $id = (int) ($saved['id'] ?? 0);
        if ($id > 0) {
            $unitsByCode[$key] = $id;
        }
        return $id;
    }

    /**
     * Create/find CATEGORY group + SUB GROUP leaf for catalogue CSVs.
     *
     * @param array<string,mixed> $mapped
     * @param array<string,int>   $categoriesByCode
     */
    protected function ensureImportCategoryTree(array $context, array $mapped, array &$categoriesByCode): int
    {
        $brandId = $this->scopeBrand($context);
        $groupName = trim((string) ($mapped['category_group'] ?? ''));
        $leafName = trim((string) ($mapped['category_code'] ?? ($mapped['category_name'] ?? '')));
        if ($leafName === '' && $groupName === '') {
            return !empty($mapped['category_id']) ? (int) $mapped['category_id'] : 0;
        }
        if ($leafName === '') {
            $leafName = $groupName;
            $groupName = '';
        }

        $masters = new InventoryMastersModel($this->db);
        $parentId = 0;

        if ($groupName !== '') {
            $parentId = $this->findOrCreateImportCategory($context, $masters, $categoriesByCode, $groupName, 0);
        }

        return $this->findOrCreateImportCategory($context, $masters, $categoriesByCode, $leafName, $parentId);
    }

    /**
     * @param array<string,int> $categoriesByCode
     */
    protected function findOrCreateImportCategory(
        array $context,
        InventoryMastersModel $masters,
        array &$categoriesByCode,
        string $name,
        int $parentId
    ): int {
        $key = strtolower(trim($name));
        if ($key === '') {
            return 0;
        }
        $scopedKey = $parentId . '|' . $key;
        if (isset($categoriesByCode[$scopedKey])) {
            return (int) $categoriesByCode[$scopedKey];
        }

        $brandId = $this->scopeBrand($context);
        $parentSql = $parentId > 0 ? 'parent_id = ?' : '(parent_id IS NULL OR parent_id = 0)';
        $params = array($brandId, $key, $key);
        if ($parentId > 0) {
            $params[] = $parentId;
        }
        $existing = $this->fetchOne(
            "SELECT id FROM inventory_categories
             WHERE brand_id = ? AND status = 'active'
               AND (LOWER(category_name) = ? OR LOWER(category_code) = ?)
               AND {$parentSql}
             LIMIT 1",
            $params
        );
        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            $categoriesByCode[$scopedKey] = $id;
            $categoriesByCode[$key] = $id;
            return $id;
        }

        $code = $this->uniqueImportCategoryCode($brandId, $this->slugImportCategoryCode($name));
        $saved = $masters->saveCategory($context, array(
            'category_name' => $name,
            'category_code' => $code,
            'parent_id' => $parentId > 0 ? $parentId : null,
            'status' => 'active',
            'default_item_type' => 'raw_material',
            'default_is_stockable' => 1,
            'default_is_saleable' => 1,
        ));
        $id = (int) ($saved['id'] ?? 0);
        if ($id > 0) {
            $categoriesByCode[$scopedKey] = $id;
            $categoriesByCode[$key] = $id;
            $categoriesByCode[strtolower($code)] = $id;
        }
        return $id;
    }

    protected function uniqueImportCategoryCode(string $brandId, string $base): string
    {
        $code = $base;
        $suffix = 2;
        while ($suffix < 50) {
            $existing = $this->fetchOne(
                "SELECT id FROM inventory_categories WHERE brand_id = ? AND category_code = ? LIMIT 1",
                array($brandId, $code)
            );
            if (empty($existing['id'])) {
                return $code;
            }
            $code = substr($base, 0, 54) . '-' . $suffix;
            $suffix++;
        }
        return substr($base, 0, 48) . '-' . substr(sha1($base . microtime(true)), 0, 8);
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    protected function findImportExistingItem(string $brandId, string $code, string $name): array
    {
        $columns = 'id, item_code, item_name, item_type, supply_policy, unit_id, category_id, standard_cost, standard_selling_price, hsn_code, sku, description, status, reorder_level';
        if ($code !== '') {
            $row = $this->fetchOne(
                "SELECT {$columns} FROM inventory_items WHERE brand_id = ? AND item_code = ? AND status != 'archived' LIMIT 1",
                array($brandId, $code)
            );
            return is_array($row) ? $row : array();
        }
        if ($name !== '') {
            $row = $this->fetchOne(
                "SELECT {$columns} FROM inventory_items WHERE brand_id = ? AND item_name = ? AND status != 'archived' LIMIT 1",
                array($brandId, $name)
            );
            return is_array($row) ? $row : array();
        }
        return array();
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    protected function importKeepFields(array $row): array
    {
        if (empty($row['id'])) {
            return array();
        }
        $keep = array();
        foreach (array('item_type', 'supply_policy', 'unit_id', 'category_id', 'standard_cost', 'standard_selling_price', 'hsn_code', 'sku', 'description', 'status', 'reorder_level') as $key) {
            if (array_key_exists($key, $row)) {
                $keep[$key] = $row[$key];
            }
        }
        return $keep;
    }

    protected function slugImportCategoryCode(string $name): string
    {
        $slug = strtoupper(trim($name));
        $slug = preg_replace('/[^A-Z0-9]+/', '-', $slug);
        $slug = trim((string) $slug, '-');
        if ($slug === '') {
            $slug = 'CAT';
        }
        if (strpos($slug, 'CAT-') !== 0) {
            $slug = 'CAT-' . $slug;
        }
        return substr($slug, 0, 60);
    }

    protected function looksLikeStockQuantityHeader(string $header): bool
    {
        $h = strtolower(trim($header));
        if ($h === '') {
            return false;
        }
        if (preg_match('/\bas\s*on\b|\bclosing\b|\bon[\s_-]*hand\b|\bstock\b|\bqty\b|\bquantity\b|\bavailable\b|\bbalance\b/', $h)) {
            return true;
        }
        // Headers that are only a date often come from stock-statement exports.
        if (preg_match('/^\d{1,2}[.\-\/]\d{1,2}[.\-\/]\d{2,4}$/', $h)) {
            return true;
        }
        return false;
    }

    public function saveImportMap(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $name = $this->safeString($payload['map_name'] ?? 'Default map');
        $map = isset($payload['mapping']) ? $payload['mapping'] : array();
        $id = $this->insertRow('inventory_item_import_maps', array(
            'brand_id' => $brandId,
            'map_name' => $name,
            'map_json' => json_encode($map),
            'status' => 'active',
            'created_by_user_id' => $userId,
            'created_at' => $this->now(),
        ));
        return array('id' => $id);
    }

    public function getImportMaps(array $context): array
    {
        return $this->fetchAll(
            "SELECT id, map_name, map_json, status, created_at FROM inventory_item_import_maps WHERE brand_id = ? AND status = 'active' ORDER BY id DESC",
            array($this->scopeBrand($context))
        );
    }
}
