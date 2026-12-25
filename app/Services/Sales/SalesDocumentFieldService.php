<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * One custom-field engine for quotation, proforma and invoice.
 * Definitions live in sales_custom_fields. Values live in sales_custom_field_values.
 * PHP 7.4 compatible.
 */
class SalesDocumentFieldService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
        $this->ensure();
    }

    public function entities(): array
    {
        return array('quote', 'proforma', 'invoice');
    }

    public function types(): array
    {
        return array('text', 'textarea', 'number', 'currency', 'percentage', 'date', 'dropdown', 'multi-select', 'checkbox', 'phone', 'email', 'photo', 'pdf');
    }

    public function listDefinitions(array $context, string $entity, bool $activeOnly = true): array
    {
        $this->assertView($context);
        $entity = $this->entity($entity);
        if (!$this->ready()) {
            return array('entity' => $entity, 'items' => array());
        }
        $b = $this->model->db()->table('sales_custom_fields');
        $this->model->applyTenant($b, $context);
        $b->where('entity_type', $entity);
        if ($this->model->db()->fieldExists('deleted_at', 'sales_custom_fields')) {
            $b->where('deleted_at IS NULL', null, false);
        }
        if ($activeOnly) {
            $b->where('is_active', 1);
        }
        $b->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC');
        $items = array();
        foreach ($b->get()->getResultArray() as $row) {
            $items[] = $this->definitionDto($row);
        }
        return array('entity' => $entity, 'items' => $items);
    }

    public function saveDefinition(array $context, string $entity, array $payload): array
    {
        $this->assertManage($context);
        $entity = $this->entity($entity);
        if (!$this->ready()) {
            throw new \RuntimeException('Custom field tables are not installed.');
        }
        $label = trim((string) ($payload['label'] ?? ''));
        if ($label === '') {
            throw new \InvalidArgumentException('Field label is required.');
        }
        $type = $this->type((string) ($payload['data_type'] ?? $payload['type'] ?? 'text'));
        $key = $this->key((string) ($payload['field_key'] ?? $payload['key'] ?? ''), $label);
        $id = (int) ($payload['id'] ?? 0);
        $internal = !empty($payload['internal_only']) ? 1 : 0;
        $row = array(
            'label' => $label,
            'data_type' => $type,
            'default_value' => $this->clip((string) ($payload['default_value'] ?? ''), 255),
            'is_required' => !empty($payload['is_required']) || !empty($payload['required']) ? 1 : 0,
            'is_active' => array_key_exists('is_active', $payload) || array_key_exists('active', $payload)
                ? (!empty($payload['is_active']) || !empty($payload['active']) ? 1 : 0)
                : 1,
            'sort_order' => (int) ($payload['sort_order'] ?? 0),
            'options_json' => json_encode($this->options($payload['options'] ?? array())),
            'show_on_form' => $internal ? 1 : $this->flag($payload, 'show_on_form', 1),
            'show_on_detail' => $this->flag($payload, 'show_on_detail', 1),
            'show_on_pdf' => $internal ? 0 : $this->flag($payload, 'show_on_pdf', 0),
            'show_to_customer' => $internal ? 0 : $this->flag($payload, 'show_to_customer', 0),
            'internal_only' => $internal,
            'updated_by' => $this->model->userId($context),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        $row = $this->withPricingColumns($row, $payload);
        if ($id > 0) {
            $existing = $this->findDefinition($context, $entity, $id);
            if (!$existing) {
                throw new \InvalidArgumentException('Field not found.');
            }
            $this->assertKeyFree($context, $entity, $key, $id);
            $row['field_key'] = $key;
            $this->model->db()->table('sales_custom_fields')->where('id', $id)->update($row);
        } else {
            $this->assertKeyFree($context, $entity, $key, 0);
            $row['company_id'] = $this->model->companyId($context);
            $row['brand_id'] = $this->model->brandId($context);
            $row['entity_type'] = $entity;
            $row['field_key'] = $key;
            $row['created_by'] = $this->model->userId($context);
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->model->db()->table('sales_custom_fields')->insert($row);
            $id = (int) $this->model->db()->insertID();
        }
        $saved = $this->findDefinition($context, $entity, $id);
        return $this->definitionDto($saved ?: array());
    }

    public function deactivate(array $context, string $entity, int $id): array
    {
        $this->assertManage($context);
        $entity = $this->entity($entity);
        $existing = $this->findDefinition($context, $entity, $id);
        if (!$existing) {
            throw new \InvalidArgumentException('Field not found.');
        }
        $this->model->db()->table('sales_custom_fields')->where('id', $id)->update(array(
            'is_active' => 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return array('id' => $id, 'active' => false);
    }

    /**
     * @param string $audience staff|customer|pdf
     */
    public function valuesFor(array $context, string $entity, int $entityId, string $audience = 'staff'): array
    {
        $entity = $this->entity($entity);
        if ($entityId <= 0 || !$this->ready()) {
            return array();
        }
        $defs = $this->listDefinitions($context, $entity, true);
        $values = $this->valueMap($entity, $entityId);
        $out = array();
        foreach ($defs['items'] as $field) {
            if (!$this->visible($field, $audience)) {
                continue;
            }
            $stored = array_key_exists((int) $field['id'], $values) ? $values[(int) $field['id']] : null;
            if ($audience === 'staff' && ($stored === null || $stored === '')) {
                $field['value'] = (string) ($field['default_value'] ?? '');
            } else {
                $field['value'] = $stored === null ? '' : $stored;
            }
            if ($audience !== 'staff') {
                unset($field['default_value']);
            }
            $out[] = $field;
        }
        return $out;
    }

    public function pdfLines(array $context, string $entity, int $entityId): array
    {
        $lines = array();
        foreach ($this->valuesFor($context, $entity, $entityId, 'pdf') as $field) {
            $text = $this->display($field);
            if ($text === '') {
                continue;
            }
            $lines[] = $field['label'] . ': ' . $text;
        }
        return $lines;
    }

    public function saveValues(array $context, string $entity, int $entityId, array $input): array
    {
        $entity = $this->entity($entity);
        if ($entityId <= 0) {
            throw new \InvalidArgumentException('Document not found.');
        }
        if ($entity === 'quote') {
            if (!$this->access->can($context, 'quotations.edit') && !$this->access->can($context, 'quotations.create')) {
                $this->access->assertCan($context, 'quotations.edit');
            }
        } elseif ($entity === 'invoice') {
            $this->access->assertCan($context, 'orders.edit');
        } elseif ($entity === 'proforma') {
            $this->access->assertCan($context, 'quotations.edit');
        } else {
            $this->assertManage($context);
        }
        if (!$this->ready()) {
            return array();
        }
        $defs = $this->listDefinitions($context, $entity, true);
        $byKey = array();
        foreach ($defs['items'] as $field) {
            $byKey[$field['field_key']] = $field;
        }
        foreach ($byKey as $key => $field) {
            if (empty($field['show_on_form']) || empty($field['required'])) {
                continue;
            }
            $raw = $input[$key] ?? null;
            if ($this->blank($field, $raw)) {
                throw new \InvalidArgumentException($field['label'] . ' is required.');
            }
        }
        foreach ($input as $key => $raw) {
            $key = (string) $key;
            if (!isset($byKey[$key])) {
                continue;
            }
            $field = $byKey[$key];
            if (empty($field['show_on_form'])) {
                continue;
            }
            $clean = $this->validate($field, $raw);
            $this->writeValue((int) $field['id'], $entity, $entityId, $field['data_type'], $clean);
        }
        return $this->valuesFor($context, $entity, $entityId, 'staff');
    }

    protected function ensure(): void
    {
        try {
            (new \App\Database\SalesCrmSchemaInstaller())->ensureDocumentFieldColumns();
        } catch (\Throwable $e) {
        }
    }

    protected function ready(): bool
    {
        return $this->model->tableExists('sales_custom_fields') && $this->model->tableExists('sales_custom_field_values');
    }

    protected function entity(string $entity): string
    {
        $entity = strtolower(trim($entity));
        if ($entity === 'quotation') {
            $entity = 'quote';
        }
        if ($entity === 'proforma_invoice') {
            $entity = 'proforma';
        }
        if (!in_array($entity, $this->entities(), true)) {
            throw new \InvalidArgumentException('Unknown document type.');
        }
        return $entity;
    }

    protected function type(string $type): string
    {
        $type = strtolower(trim($type));
        if ($type === 'select' || $type === 'selection') {
            $type = 'dropdown';
        }
        if ($type === 'multiselect') {
            $type = 'multi-select';
        }
        if ($type === 'decimal' || $type === 'calculated') {
            $type = 'number';
        }
        if ($type === 'boolean') {
            $type = 'checkbox';
        }
        if (!in_array($type, $this->types(), true)) {
            throw new \InvalidArgumentException('Unsupported field type.');
        }
        return $type;
    }

    protected function key(string $key, string $label): string
    {
        $key = strtolower(trim($key));
        if ($key === '') {
            $key = strtolower($label);
        }
        $key = preg_replace('/[^a-z0-9_]+/', '_', $key);
        $key = trim((string) $key, '_');
        if ($key === '') {
            throw new \InvalidArgumentException('Field key is required.');
        }
        return substr($key, 0, 80);
    }

    protected function options($raw): array
    {
        if (is_string($raw)) {
            $raw = preg_split('/\r\n|\n|\r|,/', $raw);
        }
        if (!is_array($raw)) {
            return array();
        }
        $out = array();
        foreach ($raw as $item) {
            if (is_array($item)) {
                $item = $item['label'] ?? $item['value'] ?? '';
            }
            $item = trim((string) $item);
            if ($item !== '' && !in_array($item, $out, true)) {
                $out[] = $item;
            }
        }
        return $out;
    }

    /**
     * Pricing behaviour is stored only after the CPQ columns exist.
     * A numeric field stays display-only until it is linked to a formula or rule.
     *
     * @param array<string,mixed> $row
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    protected function withPricingColumns(array $row, array $payload)
    {
        $map = array(
            'pricing_role' => 'pricing_role',
            'formula_code' => 'formula_code',
            'unit_label' => 'unit',
            'min_value' => 'min_value',
            'max_value' => 'max_value',
            'affects_cost' => 'affects_cost',
            'affects_price' => 'affects_price',
        );
        if (!$this->model->tableExists('sales_custom_fields')) {
            return $row;
        }
        foreach ($map as $column => $key) {
            if (!$this->model->db()->fieldExists($column, 'sales_custom_fields') || !array_key_exists($key, $payload)) {
                continue;
            }
            if ($column === 'pricing_role') {
                $role = strtolower(trim((string) $payload[$key]));
                if (!in_array($role, array('display', 'calculated', 'price_parameter', 'cost_component'), true)) {
                    $role = 'display';
                }
                $row[$column] = $role;
            } elseif ($column === 'affects_cost' || $column === 'affects_price') {
                $row[$column] = !empty($payload[$key]) ? 1 : 0;
            } elseif ($column === 'min_value' || $column === 'max_value') {
                $row[$column] = ($payload[$key] === '' || $payload[$key] === null) ? null : (float) $payload[$key];
            } else {
                $row[$column] = $this->clip((string) $payload[$key], 80);
            }
        }
        return $row;
    }

    protected function flag(array $payload, string $name, int $default): int
    {
        if (!array_key_exists($name, $payload)) {
            return $default;
        }
        return !empty($payload[$name]) ? 1 : 0;
    }

    protected function clip(string $value, int $len): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $len);
        }
        return substr($value, 0, $len);
    }

    protected function assertView(array $context): void
    {
        if (!empty($context['is_admin']) || $this->access->can($context, 'sales.*') || $this->access->can($context, 'settings.manage')
            || $this->access->can($context, 'quotations.view') || $this->access->can($context, 'invoices.view') || $this->access->can($context, 'orders.view')) {
            return;
        }
        throw new \RuntimeException('Not allowed to view document fields.', 403);
    }

    protected function assertManage(array $context): void
    {
        if (!empty($context['is_admin']) || $this->access->can($context, 'sales.*') || $this->access->can($context, 'settings.manage') || $this->access->can($context, 'quotations.edit')) {
            return;
        }
        throw new \RuntimeException('Not allowed to manage document fields.', 403);
    }

    protected function findDefinition(array $context, string $entity, int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $b = $this->model->db()->table('sales_custom_fields');
        $this->model->applyTenant($b, $context);
        $b->where('entity_type', $entity)->where('id', $id);
        $row = $b->get()->getRowArray();
        return $row ?: null;
    }

    protected function assertKeyFree(array $context, string $entity, string $key, int $ignoreId): void
    {
        $b = $this->model->db()->table('sales_custom_fields');
        $this->model->applyTenant($b, $context);
        $b->where('entity_type', $entity)->where('field_key', $key);
        if ($ignoreId > 0) {
            $b->where('id !=', $ignoreId);
        }
        if ($this->model->db()->fieldExists('deleted_at', 'sales_custom_fields')) {
            $b->where('deleted_at IS NULL', null, false);
        }
        if ($b->countAllResults() > 0) {
            throw new \InvalidArgumentException('A field with this key already exists.');
        }
    }

    protected function definitionDto(array $row): array
    {
        $options = json_decode((string) ($row['options_json'] ?? '[]'), true);
        if (!is_array($options)) {
            $options = array();
        }
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'field_key' => (string) ($row['field_key'] ?? ''),
            'label' => (string) ($row['label'] ?? ''),
            'data_type' => (string) ($row['data_type'] ?? 'text'),
            'required' => !empty($row['is_required']),
            'default_value' => (string) ($row['default_value'] ?? ''),
            'options' => $options,
            'active' => !empty($row['is_active']),
            'sort_order' => (int) ($row['sort_order'] ?? 0),
            'show_on_form' => !isset($row['show_on_form']) || !empty($row['show_on_form']),
            'show_on_detail' => !isset($row['show_on_detail']) || !empty($row['show_on_detail']),
            'show_on_pdf' => !empty($row['show_on_pdf']),
            'show_to_customer' => !empty($row['show_to_customer']),
            'internal_only' => !empty($row['internal_only']),
            'pricing_role' => (string) ($row['pricing_role'] ?? 'display'),
            'formula_code' => (string) ($row['formula_code'] ?? ''),
            'unit' => (string) ($row['unit_label'] ?? ''),
            'min_value' => isset($row['min_value']) && $row['min_value'] !== null && $row['min_value'] !== '' ? (float) $row['min_value'] : null,
            'max_value' => isset($row['max_value']) && $row['max_value'] !== null && $row['max_value'] !== '' ? (float) $row['max_value'] : null,
            'affects_cost' => !empty($row['affects_cost']),
            'affects_price' => !empty($row['affects_price']),
        );
    }

    protected function visible(array $field, string $audience): bool
    {
        if ($audience === 'customer') {
            return !empty($field['show_to_customer']) && empty($field['internal_only']);
        }
        if ($audience === 'pdf') {
            return !empty($field['show_on_pdf']) && empty($field['internal_only']);
        }
        return true;
    }

    protected function valueMap(string $entity, int $entityId): array
    {
        $rows = $this->model->db()->table('sales_custom_field_values')
            ->where('entity_type', $entity)
            ->where('entity_id', $entityId)
            ->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[(int) $row['field_id']] = $this->storedValue($row);
        }
        return $out;
    }

    protected function storedValue(array $row)
    {
        if ($row['value_number'] !== null && $row['value_number'] !== '') {
            return (string) $row['value_number'];
        }
        if (!empty($row['value_date']) && $row['value_date'] !== '0000-00-00') {
            return (string) $row['value_date'];
        }
        return (string) ($row['value_text'] ?? '');
    }

    protected function blank(array $field, $raw): bool
    {
        if ($field['data_type'] === 'checkbox') {
            return false;
        }
        if (is_array($raw)) {
            return count($raw) === 0;
        }
        return trim((string) $raw) === '';
    }

    protected function validate(array $field, $raw)
    {
        $type = $field['data_type'];
        if ($type === 'checkbox') {
            return !empty($raw) && $raw !== '0' && $raw !== 'false' ? '1' : '0';
        }
        if ($type === 'multi-select') {
            $picked = $this->options($raw);
            foreach ($picked as $item) {
                if ($field['options'] && !in_array($item, $field['options'], true)) {
                    throw new \InvalidArgumentException($field['label'] . ' has an unknown option.');
                }
            }
            return $picked;
        }
        $text = trim((string) $raw);
        if ($text === '') {
            return '';
        }
        if ($type === 'dropdown' && $field['options'] && !in_array($text, $field['options'], true)) {
            throw new \InvalidArgumentException($field['label'] . ' has an unknown option.');
        }
        if ($type === 'email' && !filter_var($text, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException($field['label'] . ' must be an email address.');
        }
        if ($type === 'phone' && !preg_match('/^[0-9+\-\s]{8,20}$/', $text)) {
            throw new \InvalidArgumentException($field['label'] . ' must be a phone number.');
        }
        if (in_array($type, array('number', 'currency', 'percentage'), true) && !is_numeric($text)) {
            throw new \InvalidArgumentException($field['label'] . ' must be a number.');
        }
        if ($type === 'percentage' && ((float) $text < 0 || (float) $text > 100)) {
            throw new \InvalidArgumentException($field['label'] . ' must be between 0 and 100.');
        }
        if ($type === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $text)) {
            throw new \InvalidArgumentException($field['label'] . ' must be a date.');
        }
        return $text;
    }

    protected function writeValue(int $fieldId, string $entity, int $entityId, string $type, $clean): void
    {
        $data = array(
            'value_text' => null,
            'value_number' => null,
            'value_date' => null,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if (is_array($clean)) {
            $data['value_text'] = json_encode(array_values($clean));
        } elseif (in_array($type, array('number', 'currency', 'percentage'), true) && $clean !== '') {
            $data['value_number'] = $clean;
            $data['value_text'] = (string) $clean;
        } elseif ($type === 'date' && $clean !== '') {
            $data['value_date'] = $clean;
            $data['value_text'] = $clean;
        } else {
            $data['value_text'] = (string) $clean;
        }
        $existing = $this->model->db()->table('sales_custom_field_values')
            ->where('field_id', $fieldId)
            ->where('entity_type', $entity)
            ->where('entity_id', $entityId)
            ->get()->getRowArray();
        if ($existing) {
            $this->model->db()->table('sales_custom_field_values')->where('id', (int) $existing['id'])->update($data);
            return;
        }
        $data['field_id'] = $fieldId;
        $data['entity_type'] = $entity;
        $data['entity_id'] = $entityId;
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->model->db()->table('sales_custom_field_values')->insert($data);
    }

    public function display(array $field): string
    {
        $value = $field['value'] ?? '';
        if (is_array($value)) {
            return implode(', ', $value);
        }
        $type = (string) ($field['data_type'] ?? 'text');
        if ($type === 'multi-select' && is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return implode(', ', $decoded);
            }
        }
        if ($type === 'checkbox') {
            return ((string) $value === '1') ? 'Yes' : 'No';
        }
        return trim((string) $value);
    }
}
