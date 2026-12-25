<?php

namespace App\Services\Sales;

use Config\Sales_Database;

/**
 * System column registry, organisation defaults, and per-user table preferences.
 * Column keys are registry ids. They are never SQL identifiers from the client.
 * PHP 7.4 compatible.
 */
class TableColumnService
{
    public function board(array $context): array
    {
        $this->ensureSchema();
        $tables = array();
        foreach ($this->definitions($context) as $key => $def) {
            $tables[$key] = $this->describe($context, $key, $def);
        }
        return array(
            'can_manage' => $this->canManage($context),
            'tables' => $tables,
        );
    }

    public function saveAdmin(array $context, array $payload): array
    {
        $this->assertManage($context);
        $this->ensureSchema();
        $key = $this->tableKey($payload['table'] ?? '');
        $def = $this->definition($context, $key);
        $incoming = isset($payload['columns']) && is_array($payload['columns']) ? $payload['columns'] : array();
        $known = array();
        foreach ($def['columns'] as $column) {
            $known[$column['key']] = $column;
        }
        $stored = array();
        foreach ($incoming as $index => $row) {
            if (!is_array($row)) {
                continue;
            }
            $columnKey = $this->columnKey($row['key'] ?? '');
            if (!isset($known[$columnKey])) {
                throw new \InvalidArgumentException('Unknown column.');
            }
            $system = $known[$columnKey];
            $required = !empty($system['required']);
            $label = $this->label($row['label'] ?? '', $system['label']);
            $available = $required ? true : !empty($row['available']);
            $visible = $required ? true : ($available && !empty($row['visible']));
            $locked = $required ? true : ($available && !empty($row['locked']));
            if ($locked) {
                $visible = true;
            }
            $stored[$columnKey] = array(
                'label' => $label,
                'available' => $available,
                'visible' => $visible,
                'locked' => $locked,
                'width' => $this->widthOrNull($row['width'] ?? null),
                'sort' => isset($row['sort']) ? (int) $row['sort'] : ((int) $index + 1),
            );
        }
        $config = $this->readConfig($context, $key);
        $config['columns'] = $stored;
        $this->writeConfig($context, $key, $config);
        return $this->describe($context, $key, $def);
    }

    public function addCustomColumn(array $context, array $payload): array
    {
        $this->assertManage($context);
        $this->ensureSchema();
        $tableKey = $this->tableKey($payload['table'] ?? '');
        $def = $this->definition($context, $tableKey);
        $label = $this->label($payload['label'] ?? '', '');
        if ($label === '') {
            throw new \InvalidArgumentException('Column name is required.');
        }
        $type = strtolower(trim((string) ($payload['type'] ?? 'text')));
        if (!in_array($type, array('text', 'number', 'date', 'select'), true)) {
            $type = 'text';
        }
        $options = $type === 'select' ? $this->choiceList($payload['options'] ?? '') : array();
        if ($type === 'select' && !$options) {
            throw new \InvalidArgumentException('Add at least one choice for a dropdown column.');
        }
        $columnKey = $this->uniqueCustomKey($label, $def);
        $config = $this->readConfig($context, $tableKey);
        $custom = isset($config['custom']) && is_array($config['custom']) ? $config['custom'] : array();
        $custom[] = array(
            'key' => $columnKey,
            'label' => $label,
            'type' => $type,
            'options' => $options,
            'available' => true,
            'visible' => !isset($payload['visible']) || !empty($payload['visible']),
        );
        $config['custom'] = $custom;
        if (!isset($config['columns']) || !is_array($config['columns'])) {
            $config['columns'] = array();
        }
        $this->writeConfig($context, $tableKey, $config);
        return $this->describe($context, $tableKey, $this->definition($context, $tableKey));
    }

    public function removeCustomColumn(array $context, array $payload): array
    {
        $this->assertManage($context);
        $this->ensureSchema();
        $tableKey = $this->tableKey($payload['table'] ?? '');
        $columnKey = $this->columnKey($payload['key'] ?? '');
        $config = $this->readConfig($context, $tableKey);
        $custom = isset($config['custom']) && is_array($config['custom']) ? $config['custom'] : array();
        $next = array();
        $found = false;
        foreach ($custom as $column) {
            if (!is_array($column)) {
                continue;
            }
            if ((string) ($column['key'] ?? '') === $columnKey) {
                $found = true;
                continue;
            }
            $next[] = $column;
        }
        if (!$found) {
            throw new \InvalidArgumentException('That column is part of the page and cannot be removed.');
        }
        $config['custom'] = $next;
        if (isset($config['columns'][$columnKey])) {
            unset($config['columns'][$columnKey]);
        }
        $this->writeConfig($context, $tableKey, $config);
        $db = Sales_Database::ci();
        $db->table('sales_table_custom_values')
            ->where('company_id', $this->companyId($context))
            ->where('table_key', $tableKey)
            ->where('column_key', $columnKey)
            ->delete();
        return $this->describe($context, $tableKey, $this->definition($context, $tableKey));
    }

    public function values(array $context, string $table): array
    {
        $this->ensureSchema();
        $tableKey = $this->tableKey($table);
        $this->definition($context, $tableKey);
        $db = Sales_Database::ci();
        $rows = $db->table('sales_table_custom_values')
            ->where('company_id', $this->companyId($context))
            ->where('table_key', $tableKey)
            ->limit(5000)
            ->get()
            ->getResultArray();
        $values = array();
        foreach ($rows as $row) {
            $record = (string) ($row['record_key'] ?? '');
            $columnKey = (string) ($row['column_key'] ?? '');
            if ($record === '' || $columnKey === '') {
                continue;
            }
            if (!isset($values[$record])) {
                $values[$record] = array();
            }
            $values[$record][$columnKey] = (string) ($row['value_text'] ?? '');
        }
        return array('table' => $tableKey, 'values' => $values);
    }

    public function saveValue(array $context, array $payload): array
    {
        $this->ensureSchema();
        $userId = $this->userId($context);
        if ($userId <= 0) {
            throw new \RuntimeException('Sign in to save a column value.', 401);
        }
        $tableKey = $this->tableKey($payload['table'] ?? '');
        $columnKey = $this->columnKey($payload['key'] ?? '');
        $record = $this->recordKey($payload['record'] ?? '');
        $def = $this->definition($context, $tableKey);
        $column = null;
        foreach ($def['columns'] as $item) {
            if ($item['key'] === $columnKey && !empty($item['custom'])) {
                $column = $item;
            }
        }
        if (!$column) {
            throw new \InvalidArgumentException('Unknown column.');
        }
        $value = $this->cleanValue($column, $payload['value'] ?? '');
        $db = Sales_Database::ci();
        $where = array(
            'company_id' => $this->companyId($context),
            'table_key' => $tableKey,
            'record_key' => $record,
            'column_key' => $columnKey,
        );
        $data = $where + array(
            'brand_id' => $this->brandId($context),
            'value_text' => $value,
            'updated_by' => $userId,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        $existing = $db->table('sales_table_custom_values')->where($where)->get()->getRowArray();
        if ($existing) {
            $db->table('sales_table_custom_values')->where('id', (int) $existing['id'])->update($data);
        } else {
            $db->table('sales_table_custom_values')->insert($data);
        }
        return array('table' => $tableKey, 'record' => $record, 'key' => $columnKey, 'value' => $value);
    }

    public function resetAdmin(array $context, array $payload): array
    {
        $this->assertManage($context);
        $this->ensureSchema();
        $key = $this->tableKey($payload['table'] ?? '');
        $existing = $this->readConfig($context, $key);
        $custom = isset($existing['custom']) && is_array($existing['custom']) ? $existing['custom'] : array();
        $db = Sales_Database::ci();
        if ($custom) {
            $this->writeConfig($context, $key, array('columns' => array(), 'custom' => $custom));
        } else {
            $db->table('sales_table_column_configs')
                ->where('company_id', $this->companyId($context))
                ->where('brand_id', $this->brandId($context))
                ->where('table_key', $key)
                ->delete();
        }
        return $this->describe($context, $key, $this->definition($context, $key));
    }

    public function savePreference(array $context, array $payload): array
    {
        $this->ensureSchema();
        $userId = $this->userId($context);
        if ($userId <= 0) {
            throw new \RuntimeException('Sign in to save your columns.', 401);
        }
        $key = $this->tableKey($payload['table'] ?? '');
        $def = $this->definition($context, $key);
        $described = $this->describe($context, $key, $def);
        $allowed = array();
        foreach ($described['columns'] as $column) {
            if (!empty($column['available'])) {
                $allowed[$column['key']] = $column;
            }
        }
        $order = array();
        foreach ((array) ($payload['order'] ?? array()) as $columnKey) {
            $columnKey = $this->columnKey($columnKey);
            if (isset($allowed[$columnKey]) && !in_array($columnKey, $order, true)) {
                $order[] = $columnKey;
            }
        }
        $hidden = array();
        foreach ((array) ($payload['hidden'] ?? array()) as $columnKey) {
            $columnKey = $this->columnKey($columnKey);
            if (!isset($allowed[$columnKey])) {
                continue;
            }
            if (!empty($allowed[$columnKey]['locked']) || !empty($allowed[$columnKey]['required'])) {
                continue;
            }
            $hidden[] = $columnKey;
        }
        $widths = array();
        $rawWidths = isset($payload['widths']) && is_array($payload['widths']) ? $payload['widths'] : array();
        foreach ($rawWidths as $columnKey => $width) {
            $columnKey = $this->columnKey($columnKey);
            if (!isset($allowed[$columnKey])) {
                continue;
            }
            $clean = $this->widthOrNull($width);
            if ($clean !== null) {
                $widths[$columnKey] = $clean;
            }
        }
        $this->writePreference($context, $key, array(
            'order' => $order,
            'hidden' => $hidden,
            'widths' => $widths,
        ));
        return $this->describe($context, $key, $def);
    }

    public function resetPreference(array $context, array $payload): array
    {
        $this->ensureSchema();
        $key = $this->tableKey($payload['table'] ?? '');
        $def = $this->definition($context, $key);
        $db = Sales_Database::ci();
        $db->table('sales_table_column_prefs')
            ->where('company_id', $this->companyId($context))
            ->where('user_id', $this->userId($context))
            ->where('table_key', $key)
            ->delete();
        return $this->describe($context, $key, $def);
    }

    protected function describe(array $context, string $key, array $def): array
    {
        $admin = $this->readConfig($context, $key);
        $adminCols = isset($admin['columns']) && is_array($admin['columns']) ? $admin['columns'] : array();
        $columns = array();
        foreach ($def['columns'] as $index => $system) {
            $over = isset($adminCols[$system['key']]) && is_array($adminCols[$system['key']]) ? $adminCols[$system['key']] : array();
            $required = !empty($system['required']);
            $available = $required ? true : (array_key_exists('available', $over) ? !empty($over['available']) : true);
            $visible = $required ? true : (array_key_exists('visible', $over) ? !empty($over['visible']) : !empty($system['visible']));
            $locked = $required ? true : !empty($over['locked']);
            if (!$available) {
                $visible = false;
                $locked = false;
            }
            if ($locked) {
                $visible = true;
            }
            $columns[] = array(
                'key' => $system['key'],
                'system_label' => $system['label'],
                'label' => $this->label($over['label'] ?? '', $system['label']),
                'available' => $available,
                'visible' => $visible,
                'locked' => $locked,
                'required' => $required,
                'width' => $this->widthOrNull(array_key_exists('width', $over) ? $over['width'] : ($system['width'] ?? null)),
                'sort' => isset($over['sort']) ? (int) $over['sort'] : ($index + 1),
                'custom' => !empty($system['custom']),
                'type' => (string) ($system['type'] ?? 'text'),
                'options' => isset($system['options']) && is_array($system['options']) ? array_values($system['options']) : array(),
            );
        }
        usort($columns, function ($a, $b) {
            if ($a['sort'] === $b['sort']) {
                return 0;
            }
            return $a['sort'] < $b['sort'] ? -1 : 1;
        });
        $resolved = $this->resolveUser($context, $key, $columns);
        return array(
            'key' => $key,
            'module' => $def['module'],
            'page' => $def['page'],
            'columns' => $columns,
            'resolved' => $resolved,
        );
    }

    protected function resolveUser(array $context, string $key, array $columns): array
    {
        $pref = $this->readPreference($context, $key);
        $order = isset($pref['order']) && is_array($pref['order']) ? $pref['order'] : array();
        $hidden = array();
        foreach ((array) ($pref['hidden'] ?? array()) as $columnKey) {
            $hidden[(string) $columnKey] = true;
        }
        $widths = isset($pref['widths']) && is_array($pref['widths']) ? $pref['widths'] : array();
        $byKey = array();
        $available = array();
        foreach ($columns as $column) {
            $byKey[$column['key']] = $column;
            if (!empty($column['available'])) {
                $available[] = $column['key'];
            }
        }
        $sorted = array();
        foreach ($order as $columnKey) {
            if (in_array($columnKey, $available, true) && !in_array($columnKey, $sorted, true)) {
                $sorted[] = $columnKey;
            }
        }
        foreach ($available as $columnKey) {
            if (!in_array($columnKey, $sorted, true)) {
                $sorted[] = $columnKey;
            }
        }
        $hasPref = !empty($order) || !empty($hidden) || !empty($widths);
        $resolved = array();
        foreach ($sorted as $columnKey) {
            $column = $byKey[$columnKey];
            $locked = !empty($column['locked']) || !empty($column['required']);
            if (isset($hidden[$columnKey]) && !$locked) {
                continue;
            }
            if (!$hasPref && empty($column['visible']) && !$locked) {
                continue;
            }
            if ($hasPref && !$locked && !in_array($columnKey, $order, true) && empty($column['visible'])) {
                continue;
            }
            $width = $this->widthOrNull($widths[$columnKey] ?? null);
            if ($width === null) {
                $width = $column['width'];
            }
            $resolved[] = array(
                'key' => $columnKey,
                'label' => $column['label'],
                'width' => $width,
                'locked' => !empty($column['locked']) || !empty($column['required']),
            );
        }
        return $resolved;
    }

    protected function definitions(array $context): array
    {
        $tables = $this->registry();
        foreach ($tables as $key => $def) {
            $tables[$key]['columns'] = array_merge(
                $def['columns'],
                $this->storedCustomColumns($context, $key, $def['columns'])
            );
        }
        $tables['crm.leads']['columns'] = array_merge(
            $tables['crm.leads']['columns'],
            $this->customLeadColumns($context, $tables['crm.leads']['columns'])
        );
        return $tables;
    }

    protected function definition(array $context, string $key): array
    {
        $tables = $this->definitions($context);
        if (!isset($tables[$key])) {
            throw new \InvalidArgumentException('Unknown table.');
        }
        return $tables[$key];
    }

    /**
     * Safe registry. Keys are presentation ids, not database column names.
     */
    protected function registry(): array
    {
        return array(
            'crm.leads' => $this->table('CRM', 'Leads', array(
                $this->col('name', 'Lead Name', true, true),
                $this->col('company', 'Company', true),
                $this->col('phone', 'Phone', false),
                $this->col('email', 'Email', false),
                $this->col('source', 'Source', true),
                $this->col('status', 'Status', true),
                $this->col('qualification', 'Qualification', false),
                $this->col('opportunity_stage', 'Opportunity Stage', false),
                $this->col('owner', 'Owner', true),
                $this->col('product', 'Product Interest', false),
                $this->col('created', 'Created Date', false),
                $this->col('last', 'Last Activity', true),
                $this->col('id', 'Lead ID', false),
                $this->col('industry', 'Industry', false),
                $this->col('campaign', 'Campaign', false),
                $this->col('territory', 'Territory', false),
                $this->col('contacted', 'Contacted By', false),
                $this->col('contact_status', 'Contact Status', false),
                $this->col('score', 'Lead Score', false),
                $this->col('temperature', 'Temperature', false),
                $this->col('next', 'Next Follow-up', false),
                $this->col('action', 'Action', false),
            )),
            'crm.opportunities' => $this->table('CRM', 'Opportunities', array(
                $this->col('opportunity', 'Opportunity', true, true),
                $this->col('contact_status', 'Contact Status', true),
                $this->col('stage', 'CRM Stage', true),
                $this->col('readiness', 'Readiness', true),
                $this->col('sales_status', 'Sales Status', true),
                $this->col('value', 'Value', true),
                $this->col('owner', 'Owner', true),
                $this->col('actions', 'Actions', true),
            )),
            'crm.contacts' => $this->table('CRM', 'Contacts', array(
                $this->col('id', 'Contact ID', true),
                $this->col('name', 'Name', true, true),
                $this->col('account', 'Account', true),
                $this->col('phone', 'Mobile', true),
                $this->col('email', 'Email', true),
                $this->col('designation', 'Designation', true),
                $this->col('owner', 'Owner', true),
                $this->col('last_activity', 'Last Activity', true),
                $this->col('created', 'Created Date', true),
            )),
            'crm.accounts' => $this->table('CRM', 'Accounts', array(
                $this->col('id', 'Account ID', true),
                $this->col('company', 'Company Name', true, true),
                $this->col('industry', 'Industry', true),
                $this->col('contact', 'Primary Contact', true),
                $this->col('phone', 'Phone', true),
                $this->col('email', 'Email', true),
                $this->col('website', 'Website', true),
                $this->col('location', 'Location', true),
                $this->col('status', 'Status', true),
                $this->col('type', 'Customer Type', true),
                $this->col('owner', 'Account Owner', true),
                $this->col('opportunities', 'Open Opportunities', true),
                $this->col('revenue', 'Lifetime Revenue', true),
                $this->col('last_activity', 'Last Activity', true),
                $this->col('next_follow_up', 'Next Follow-up', true),
                $this->col('created', 'Created', true),
                $this->col('actions', 'Actions', true, true),
                $this->col('territory', 'Territory', false),
                $this->col('contacts', 'Contacts', false),
            )),
            'crm.campaigns' => $this->table('CRM', 'Campaigns', array(
                $this->col('name', 'Campaign Name', true, true),
                $this->col('channel', 'Channel', true),
                $this->col('audience', 'Audience', true),
                $this->col('recipients', 'Recipients', true),
                $this->col('scheduled', 'Scheduled Time', true),
                $this->col('status', 'Status', true),
                $this->col('sent', 'Sent', true),
                $this->col('delivered', 'Delivered', true),
                $this->col('read', 'Read/Open', true),
                $this->col('replied', 'Replied', true),
                $this->col('failed', 'Failed', true),
                $this->col('created_by', 'Created By', true),
                $this->col('created_at', 'Created At', true),
                $this->col('actions', 'Actions', true),
            )),
            'sales.opportunities' => $this->table('Sales', 'Deals', array(
                $this->col('id', 'ID', true, true),
                $this->col('name', 'Name', true),
                $this->col('buyer', 'Buyer', true),
                $this->col('contact', 'Contact', true),
                $this->col('product', 'Product', true),
                $this->col('value', 'Value', true),
                $this->col('stage', 'Stage', true),
                $this->col('probability', 'Prob.', true),
                $this->col('close', 'Close', true),
                $this->col('owner', 'Owner', true),
                $this->col('source', 'Source', true),
                $this->col('follow_up', 'Follow-up', true),
                $this->col('actions', 'Actions', true),
            )),
            'sales.quotations' => $this->table('Sales', 'Quotations', array(
                $this->col('quote', 'Quote', true, true),
                $this->col('buyer', 'Buyer', true),
                $this->col('opportunity', 'Opportunity', true),
                $this->col('date', 'Date', true),
                $this->col('valid', 'Valid', true),
                $this->col('amount', 'Amount', true),
                $this->col('discount', 'Discount', true),
                $this->col('tax', 'Tax', true),
                $this->col('total', 'Total', true),
                $this->col('status', 'Status', true),
                $this->col('owner', 'Owner', true),
            )),
            'sales.orders' => $this->table('Sales', 'Sales Orders', array(
                $this->col('so', 'SO', true, true),
                $this->col('customer', 'Customer', true),
                $this->col('opportunity', 'Opportunity', true),
                $this->col('quote', 'Quote', true),
                $this->col('po', 'PO', true),
                $this->col('date', 'Date', true),
                $this->col('value', 'Value', true),
                $this->col('delivery', 'Delivery', true),
                $this->col('owner', 'Owner', true),
                $this->col('status', 'Status', true),
                $this->col('invoice', 'Invoice', true),
            )),
            'sales.proformas' => $this->table('Sales', 'Proforma Invoices', array(
                $this->col('proforma', 'Proforma', true, true),
                $this->col('buyer', 'Buyer', true),
                $this->col('quotation', 'Quotation', true),
                $this->col('version', 'Version', true),
                $this->col('date', 'Date', true),
                $this->col('valid', 'Valid until', true),
                $this->col('total', 'Total', true),
                $this->col('status', 'Status', true),
                $this->col('actions', 'Actions', true),
            )),
            'sales.invoices' => $this->table('Sales', 'Invoices', array(
                $this->col('invoice', 'Invoice', true, true),
                $this->col('customer', 'Customer', true),
                $this->col('order', 'Order', true),
                $this->col('date', 'Date', true),
                $this->col('due', 'Due', true),
                $this->col('amount', 'Amount', true),
                $this->col('paid', 'Paid', true),
                $this->col('outstanding', 'Outstanding', true),
                $this->col('status', 'Status', true),
            )),
            'sales.customers' => $this->table('Sales', 'Customers', array(
                $this->col('customer', 'Customer', true, true),
                $this->col('contact', 'Primary contact', true),
                $this->col('crm_owner', 'CRM owner', true),
                $this->col('sales_owner', 'Sales owner', true),
                $this->col('team', 'Team', true),
                $this->col('outstanding', 'Outstanding', true),
                $this->col('status', 'Status', true),
                $this->col('actions', 'Actions', true),
            )),
            'sales.products' => $this->table('Sales', 'Products', array(
                $this->col('code', 'Code', true),
                $this->col('product', 'Product', true, true),
                $this->col('category', 'Category', true),
                $this->col('unit', 'Unit', true),
                $this->col('price', 'Price', true),
                $this->col('tax', 'Tax', true),
                $this->col('sold', 'Sold', true),
                $this->col('sold_value', 'Sold value', true),
                $this->col('received', 'Cash received', true),
                $this->col('selling', 'Selling', true),
            )),
            'sales.support_tickets' => $this->table('Sales', 'Support Tickets', array(
                $this->col('ticket', 'Ticket', true, true),
                $this->col('subject', 'Subject', true),
                $this->col('customer', 'Customer', true),
                $this->col('product', 'Product', true),
                $this->col('order', 'Order', true),
                $this->col('priority', 'Priority', true),
                $this->col('status', 'Status', true),
                $this->col('team', 'Support Team', true),
                $this->col('agent', 'Agent', true),
                $this->col('created', 'Created', true),
                $this->col('sla_due', 'SLA Due', true),
                $this->col('last_reply', 'Last Reply', true),
                $this->col('actions', 'Actions', true),
            )),
            'sales.support_queries' => $this->table('Sales', 'Support Queries', array(
                $this->col('query', 'Query', true, true),
                $this->col('customer', 'Customer', true),
                $this->col('contact', 'Contact', true),
                $this->col('email_phone', 'Email / Phone', true),
                $this->col('subject', 'Subject', true),
                $this->col('source', 'Source', true),
                $this->col('received', 'Received', true),
                $this->col('order', 'Related Order', true),
                $this->col('product', 'Product', true),
                $this->col('status', 'Status', true),
                $this->col('assigned', 'Assigned To', true),
                $this->col('actions', 'Actions', true),
            )),
        );
    }

    protected function customLeadColumns(array $context, array $existing): array
    {
        $taken = array();
        foreach ($existing as $column) {
            $taken[$column['key']] = true;
        }
        try {
            $db = Sales_Database::ci();
            if (!$db->tableExists('crm_lead_fields')) {
                return array();
            }
            $rows = $db->table('crm_lead_fields')
                ->where('company_id', $this->companyId($context))
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
        $extra = array();
        foreach ($rows as $row) {
            if (!empty($row['is_system']) || (isset($row['is_active']) && (string) $row['is_active'] === '0')) {
                continue;
            }
            $key = strtolower(trim((string) ($row['field_key'] ?? '')));
            if (!preg_match('/^[a-z][a-z0-9_]{0,40}$/', $key) || isset($taken[$key])) {
                continue;
            }
            $taken[$key] = true;
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                $label = $key;
            }
            $extra[] = $this->col($key, $label, !empty($row['visible_list']));
        }
        return $extra;
    }

    protected function table(string $module, string $page, array $columns): array
    {
        return array('module' => $module, 'page' => $page, 'columns' => $columns);
    }

    protected function col(string $key, string $label, bool $visible, bool $required = false): array
    {
        return array(
            'key' => $key,
            'label' => $label,
            'visible' => $visible || $required,
            'required' => $required,
        );
    }

    protected function storedCustomColumns(array $context, string $tableKey, array $existing): array
    {
        $taken = array();
        foreach ($existing as $column) {
            $taken[$column['key']] = true;
        }
        $config = $this->readConfig($context, $tableKey);
        $rows = isset($config['custom']) && is_array($config['custom']) ? $config['custom'] : array();
        $extra = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $key = strtolower(trim((string) ($row['key'] ?? '')));
            if (!preg_match('/^custom_[a-z0-9_]{1,34}$/', $key) || isset($taken[$key])) {
                continue;
            }
            $taken[$key] = true;
            $type = strtolower(trim((string) ($row['type'] ?? 'text')));
            if (!in_array($type, array('text', 'number', 'date', 'select'), true)) {
                $type = 'text';
            }
            $column = $this->col($key, $this->label($row['label'] ?? '', $key), !empty($row['visible']));
            $column['custom'] = true;
            $column['type'] = $type;
            $column['options'] = $type === 'select' && isset($row['options']) && is_array($row['options'])
                ? array_values($row['options'])
                : array();
            $extra[] = $column;
        }
        return $extra;
    }

    protected function uniqueCustomKey(string $label, array $def): string
    {
        $slug = strtolower($label);
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
        $slug = trim((string) $slug, '_');
        if ($slug === '') {
            throw new \InvalidArgumentException('Column name is required.');
        }
        $base = 'custom_' . substr($slug, 0, 24);
        $taken = array();
        foreach ($def['columns'] as $column) {
            $taken[$column['key']] = true;
        }
        $key = $base;
        $n = 2;
        while (isset($taken[$key])) {
            $key = substr($base, 0, 32) . '_' . $n;
            $n++;
        }
        return $this->columnKey($key);
    }

    protected function choiceList($raw): array
    {
        $parts = is_array($raw) ? $raw : preg_split('/[\r\n,]+/', (string) $raw);
        $options = array();
        foreach ($parts as $part) {
            $part = trim(strip_tags((string) $part));
            if ($part === '' || strlen($part) > 40 || count($options) >= 20) {
                continue;
            }
            $options[] = $part;
        }
        return $options;
    }

    protected function cleanValue(array $column, $value): string
    {
        $value = trim(strip_tags((string) $value));
        if (strlen($value) > 500) {
            $value = substr($value, 0, 500);
        }
        $type = (string) ($column['type'] ?? 'text');
        if ($value === '') {
            return '';
        }
        if ($type === 'number' && !is_numeric($value)) {
            throw new \InvalidArgumentException('Enter a number for this column.');
        }
        if ($type === 'date' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            throw new \InvalidArgumentException('Enter a date for this column.');
        }
        if ($type === 'select') {
            $options = isset($column['options']) && is_array($column['options']) ? $column['options'] : array();
            if (!in_array($value, $options, true)) {
                throw new \InvalidArgumentException('Choose one of the listed values.');
            }
        }
        return $value;
    }

    protected function recordKey($value): string
    {
        $key = trim((string) $value);
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_.:-]{0,78}$/', $key)) {
            throw new \InvalidArgumentException('This row cannot store a custom column.');
        }
        return $key;
    }

    protected function readConfig(array $context, string $key): array
    {
        $db = Sales_Database::ci();
        $row = $db->table('sales_table_column_configs')
            ->where('company_id', $this->companyId($context))
            ->where('brand_id', $this->brandId($context))
            ->where('table_key', $key)
            ->get()
            ->getRowArray();
        return $this->decode($row['config_json'] ?? '');
    }

    protected function readPreference(array $context, string $key): array
    {
        $userId = $this->userId($context);
        if ($userId <= 0) {
            return array();
        }
        $db = Sales_Database::ci();
        $row = $db->table('sales_table_column_prefs')
            ->where('company_id', $this->companyId($context))
            ->where('user_id', $userId)
            ->where('table_key', $key)
            ->get()
            ->getRowArray();
        return $this->decode($row['pref_json'] ?? '');
    }

    protected function writeConfig(array $context, string $key, array $config): void
    {
        $db = Sales_Database::ci();
        $where = array(
            'company_id' => $this->companyId($context),
            'brand_id' => $this->brandId($context),
            'table_key' => $key,
        );
        $data = $where + array(
            'config_json' => json_encode($config),
            'updated_by' => $this->userId($context),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        $existing = $db->table('sales_table_column_configs')->where($where)->get()->getRowArray();
        if ($existing) {
            $db->table('sales_table_column_configs')->where('id', (int) $existing['id'])->update($data);
            return;
        }
        $db->table('sales_table_column_configs')->insert($data);
    }

    protected function writePreference(array $context, string $key, array $pref): void
    {
        $db = Sales_Database::ci();
        $where = array(
            'company_id' => $this->companyId($context),
            'user_id' => $this->userId($context),
            'table_key' => $key,
        );
        $data = $where + array(
            'brand_id' => $this->brandId($context),
            'pref_json' => json_encode($pref),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        $existing = $db->table('sales_table_column_prefs')->where($where)->get()->getRowArray();
        if ($existing) {
            $db->table('sales_table_column_prefs')->where('id', (int) $existing['id'])->update($data);
            return;
        }
        $db->table('sales_table_column_prefs')->insert($data);
    }

    protected function ensureSchema(): void
    {
        $db = Sales_Database::ci();
        if (!$db->tableExists('sales_table_column_configs') || !$db->tableExists('sales_table_column_prefs')) {
        $db->query(
            'CREATE TABLE IF NOT EXISTS sales_table_column_configs (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id INT UNSIGNED NOT NULL DEFAULT 0,
                brand_id INT UNSIGNED NOT NULL DEFAULT 0,
                table_key VARCHAR(80) NOT NULL,
                config_json LONGTEXT NOT NULL,
                updated_by INT UNSIGNED NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_sales_table_cfg (company_id, brand_id, table_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $db->query(
            'CREATE TABLE IF NOT EXISTS sales_table_column_prefs (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id INT UNSIGNED NOT NULL DEFAULT 0,
                brand_id INT UNSIGNED NOT NULL DEFAULT 0,
                user_id INT UNSIGNED NOT NULL,
                table_key VARCHAR(80) NOT NULL,
                pref_json LONGTEXT NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_sales_table_pref (company_id, user_id, table_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        }
        if (!$db->tableExists('sales_table_custom_values')) {
            $db->query(
                'CREATE TABLE IF NOT EXISTS sales_table_custom_values (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    company_id INT UNSIGNED NOT NULL DEFAULT 0,
                    brand_id INT UNSIGNED NOT NULL DEFAULT 0,
                    table_key VARCHAR(80) NOT NULL,
                    record_key VARCHAR(80) NOT NULL,
                    column_key VARCHAR(48) NOT NULL,
                    value_text VARCHAR(500) NOT NULL DEFAULT \'\',
                    updated_by INT UNSIGNED NOT NULL DEFAULT 0,
                    updated_at DATETIME NOT NULL,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_sales_table_value (company_id, table_key, record_key, column_key)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
        }
        if (method_exists($db, 'resetDataCache')) {
            $db->resetDataCache();
        }
    }

    protected function canManage(array $context): bool
    {
        if (!empty($context['is_admin'])) {
            return true;
        }
        $access = new SalesAccessService();
        return $access->can($context, 'settings.manage');
    }

    protected function assertManage(array $context): void
    {
        if (!$this->canManage($context)) {
            throw new \RuntimeException('Only an administrator can change table defaults.', 403);
        }
    }

    protected function tableKey($value): string
    {
        $key = strtolower(trim((string) $value));
        if (!preg_match('/^[a-z]+\.[a-z0-9_]+$/', $key)) {
            throw new \InvalidArgumentException('Unknown table.');
        }
        return $key;
    }

    protected function columnKey($value): string
    {
        $key = strtolower(trim((string) $value));
        if (!preg_match('/^[a-z][a-z0-9_]{0,40}$/', $key)) {
            throw new \InvalidArgumentException('Unknown column.');
        }
        return $key;
    }

    protected function label($value, string $fallback): string
    {
        $label = trim(strip_tags((string) $value));
        if ($label === '' || strlen($label) > 80) {
            return $fallback;
        }
        return $label;
    }

    protected function widthOrNull($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $width = (int) $value;
        if ($width < 40 || $width > 600) {
            return null;
        }
        return $width;
    }

    protected function decode($json): array
    {
        if (!is_string($json) || $json === '') {
            return array();
        }
        $data = json_decode($json, true);
        return is_array($data) ? $data : array();
    }

    protected function companyId(array $context): int
    {
        return (int) ($context['company_id'] ?? 0);
    }

    protected function brandId(array $context): int
    {
        return (int) ($context['brand_id'] ?? 0);
    }

    protected function userId(array $context): int
    {
        return (int) ($context['user_id'] ?? 0);
    }
}
