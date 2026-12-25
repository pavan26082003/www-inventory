<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesCustomerService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAuditService */
    protected $audit;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->audit = new SalesAuditService($this->model);
        $this->access = new SalesAccessService();
    }

    public function list(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'customers.view');
        if (!$this->model->tableExists('sales_accounts')) {
            return array('items' => array(), 'total' => 0);
        }
        $this->ensureAccountOriginColumn();
        $builder = $this->model->db()->table('sales_accounts');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        $origin = strtolower(trim((string) ($filters['origin_module'] ?? $filters['origin'] ?? '')));
        if ($origin === 'crm' && $this->accountHasColumn('origin_module')) {
            $builder->where('origin_module', 'crm');
        } elseif (($origin === 'sales' || $origin === '') && $this->accountHasColumn('origin_module')) {
            // Sales customers: exclude CRM-only accounts
            $builder->where(
                "(origin_module = 'sales' OR origin_module IS NULL OR origin_module = '')",
                null,
                false
            );
        }
        if (!empty($filters['q'])) {
            $q = $filters['q'];
            $builder->groupStart()->like('name', $q)->orLike('account_no', $q)->orLike('email', $q)->groupEnd();
        }
        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $page['items'] = array_map(array($this, 'toDto'), $page['items']);
        return $page;
    }

    public function create(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'customers.create');
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Customer name is required.');
        }
        $this->ensureAccountOriginColumn();
        $origin = strtolower(trim((string) ($payload['origin_module'] ?? $payload['origin'] ?? 'sales')));
        if ($origin === 'crm') {
            $this->access->assertModule($context, 'crm');
        } else {
            $origin = 'sales';
            $this->access->assertModule($context, 'sales');
        }
        // Duplicate prevention: same brand + email or gstin
        $email = trim((string) ($payload['email'] ?? ''));
        $gst = trim((string) ($payload['gst'] ?? $payload['gstin'] ?? ''));
        if ($email !== '' || $gst !== '') {
            $dup = $this->model->db()->table('sales_accounts');
            $this->model->applyTenant($dup, $context);
            $dup->groupStart();
            if ($email !== '') {
                $dup->orWhere('email', $email);
            }
            if ($gst !== '') {
                $dup->orWhere('gstin', $gst);
            }
            $dup->groupEnd();
            $existing = $dup->get()->getRowArray();
            if ($existing) {
                throw new \InvalidArgumentException('An account/customer with the same email or GSTIN already exists (' . ($existing['account_no'] ?? $existing['id']) . ').');
            }
        }
        $prefix = $origin === 'crm' ? 'ACC-' : 'CUS-';
        $no = $this->model->nextNumber($context, $origin === 'crm' ? 'ACC' : 'CUS', $prefix);
        $row = array(
            'account_no' => $no,
            'name' => $name,
            'account_type' => (string) ($payload['type'] ?? ($origin === 'crm' ? 'CRM Account' : 'Customer')),
            'phone' => (string) ($payload['phone'] ?? ''),
            'email' => $email,
            'gstin' => $gst,
            'credit_limit' => $this->money($payload['credit'] ?? 0),
            'territory' => (string) ($payload['territory'] ?? ''),
            'owner_user_id' => (int) ($payload['owner_user_id'] ?? $this->model->userId($context)),
            'status' => 'Active',
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
        if ($this->accountHasColumn('origin_module')) {
            $row['origin_module'] = $origin;
        }
        $this->ensureFactorTenantColumns();
        $row = $this->model->stampFactorScope($row, $context, 'sales_accounts', array('payload' => $payload));
        $this->model->db()->table('sales_accounts')->insert($row);
        $id = (int) $this->model->db()->insertID();
        $this->audit->log($context, $origin === 'crm' ? 'account' : 'customer', $id, 'create', null, $row);
        return $this->get($context, $id);
    }

    public function get(array $context, int $id): array
    {
        $builder = $this->model->db()->table('sales_accounts')->where('id', $id);
        $this->model->applyTenant($builder, $context);
        $row = $builder->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Customer not found.');
        }
        return $this->toDto($row);
    }

    public function view360(array $context, $ref): array
    {
        $this->access->assertCan($context, 'customers.view');
        $row = $this->findByRef($context, $ref);
        if (!$row) {
            throw new \InvalidArgumentException('Customer not found.');
        }
        $accountId = (int) $row['id'];
        $dto = $this->toDto($row);
        $deals = $this->relatedDeals($context, $accountId);
        $quotes = $this->relatedQuotes($context, $accountId);
        $orders = $this->relatedOrders($context, $accountId);
        $invoices = $this->relatedInvoices($context, $accountId);
        $payments = $this->relatedPayments($context, $accountId);
        $returns = $this->relatedReturns($context, $accountId);
        $activities = $this->relatedActivities($context, $accountId);
        $supportPack = array('items' => array(), 'summary' => array());
        try {
            $supportPack = (new \App\Services\Sales\SalesSupportBridgeService())->forAccount($context, $accountId);
        } catch (\Throwable $e) {
            $supportPack = array('items' => $this->relatedTickets($context, $accountId), 'summary' => array());
        }
        $tickets = array();
        foreach ($supportPack['items'] ?? array() as $row) {
            $tickets[] = array(
                'id' => (string) ($row['id'] ?? ''),
                'issue' => (string) ($row['subject'] ?? $row['issue'] ?? ''),
                'subject' => (string) ($row['subject'] ?? $row['issue'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'priority' => (string) ($row['priority'] ?? ''),
                'date' => (string) ($row['created'] ?? $row['date'] ?? ''),
                'product' => (string) ($row['product'] ?? ''),
                'created' => (string) ($row['created'] ?? ''),
                'updated' => (string) ($row['updated'] ?? ''),
                'open_url' => (string) ($row['open_url'] ?? ''),
            );
        }
        $lifetime = $this->sumOrderValue($orders);
        $outstanding = $this->sumOutstanding($invoices);
        $openOrders = count(array_filter($orders, function ($o) {
            return !in_array((string) ($o['status'] ?? ''), array('Delivered', 'Closed', 'Cancelled'), true);
        }));
        $openQuotes = count(array_filter($quotes, function ($q) {
            return !in_array((string) ($q['status'] ?? ''), array('Accepted', 'Converted to Order', 'Rejected', 'Cancelled', 'Expired'), true);
        }));
        $openDeals = count(array_filter($deals, function ($d) {
            return !in_array((string) ($d['status'] ?? ''), array('Won', 'Lost', 'Abandoned'), true);
        }));
        $dto['kpis'] = array(
            'lifetime_sales' => $lifetime,
            'outstanding' => $outstanding,
            'open_orders' => $openOrders,
            'open_quotes' => $openQuotes,
            'open_deals' => $openDeals,
            'average_order_value' => count($orders) > 0 ? round($lifetime / max(1, count($orders)), 2) : 0,
        );
        $dto['deals'] = $deals;
        $dto['quotations'] = $quotes;
        $dto['orders'] = $orders;
        $dto['invoices'] = $invoices;
        $dto['payments'] = $payments;
        $dto['returns'] = $returns;
        $dto['activities'] = $activities;
        $dto['support'] = $tickets;
        $dto['support_summary'] = $supportPack['summary'] ?? array();
        try {
            $postSale = new \App\Services\Sales\SalesPostSaleService();
            $dto['post_sale'] = $postSale->timelineForAccount($accountId);
            $dto['relationship'] = $postSale->relationshipScore($accountId);
        } catch (\Throwable $e) {
            $dto['post_sale'] = array();
        }
        $dto['sales_history'] = $this->mergeSalesHistory($deals, $quotes, $orders, $invoices);
        return $dto;
    }

    public function findByRef(array $context, $id): ?array
    {
        if (!$this->model->tableExists('sales_accounts')) {
            return null;
        }
        $raw = trim((string) $id);
        if ($raw === '') {
            return null;
        }
        if (strpos($raw, ' · ') !== false) {
            $raw = trim(explode(' · ', $raw)[0]);
        }
        $builder = $this->model->db()->table('sales_accounts');
        $this->model->applyTenant($builder, $context);
        if (is_numeric($raw) && strpos($raw, '-') === false) {
            $builder->where('id', (int) $raw);
        } else {
            $builder->groupStart()->where('account_no', $raw)->orWhere('id', (int) $raw)->groupEnd();
        }
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    public function toDto(array $row): array
    {
        return array(
            'numeric_id' => (int) $row['id'],
            'id' => (string) $row['account_no'],
            'name' => (string) $row['name'],
            'type' => (string) ($row['account_type'] ?? 'Customer'),
            'contact' => (string) ($row['name'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'owner' => $this->model->personLabel($row['owner_user_id'] ?? 0),
            'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
            'crm_owner' => $this->model->personLabel($row['crm_owner_user_id'] ?? 0),
            'crm_owner_user_id' => (int) ($row['crm_owner_user_id'] ?? 0),
            'outstanding' => (float) ($row['outstanding_amount'] ?? 0),
            'territory' => (string) ($row['territory'] ?? ''),
            'revenue' => (float) ($row['lifetime_value'] ?? 0),
            'status' => (string) ($row['status'] ?? 'Active'),
            'gst' => (string) ($row['gstin'] ?? ''),
            'credit' => (float) ($row['credit_limit'] ?? 0),
            'terms' => (string) ($row['payment_terms'] ?? ''),
            'priceBook' => '',
            'billing' => '',
            'shipping' => '',
            'since' => (string) ($row['created_at'] ?? ''),
            'origin_module' => (string) ($row['origin_module'] ?? 'sales'),
            'linked_customer_id' => (int) ($row['linked_customer_id'] ?? 0),
        );
    }

    protected function money($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    /** @var array|null */
    protected $accountColumnCache = null;

    protected function accountHasColumn(string $column): bool
    {
        if ($this->accountColumnCache === null) {
            $this->accountColumnCache = array();
            try {
                if ($this->model->tableExists('sales_accounts')) {
                    foreach ($this->model->db()->query('SHOW COLUMNS FROM `sales_accounts`')->getResultArray() as $c) {
                        $this->accountColumnCache[strtolower((string) $c['Field'])] = true;
                    }
                }
            } catch (\Throwable $e) {
                $this->accountColumnCache = array();
            }
        }
        return !empty($this->accountColumnCache[strtolower($column)]);
    }

    protected function ensureAccountOriginColumn(): void
    {
        static $done = false;
        if ($done || !$this->model->tableExists('sales_accounts')) {
            return;
        }
        $done = true;
        if (!$this->accountHasColumn('origin_module')) {
            try {
                $this->model->db()->query("ALTER TABLE `sales_accounts` ADD COLUMN `origin_module` VARCHAR(20) NOT NULL DEFAULT 'sales'");
            } catch (\Throwable $e) {
            }
            $this->accountColumnCache = null;
        }
        if (!$this->accountHasColumn('linked_customer_id')) {
            try {
                $this->model->db()->query('ALTER TABLE `sales_accounts` ADD COLUMN `linked_customer_id` INT UNSIGNED NULL');
            } catch (\Throwable $e) {
            }
            $this->accountColumnCache = null;
        }
    }

    protected function relatedDeals(array $context, int $accountId): array
    {
        if ($accountId <= 0 || !$this->model->tableExists('sales_deals')) {
            return array();
        }
        $b = $this->model->db()->table('sales_deals')->where('account_id', $accountId);
        $this->model->applyTenant($b, $context);
        $rows = $b->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array(
                'id' => (string) ($r['deal_no'] ?? $r['id']),
                'name' => (string) ($r['name'] ?? ''),
                'stage' => (string) ($r['next_action'] ?? ''),
                'status' => (string) ($r['status'] ?? ''),
                'value' => (float) ($r['amount'] ?? 0),
                'date' => (string) ($r['created_at'] ?? ''),
            );
        }
        return $out;
    }

    protected function relatedQuotes(array $context, int $accountId): array
    {
        if ($accountId <= 0 || !$this->model->tableExists('sales_quotes')) {
            return array();
        }
        $b = $this->model->db()->table('sales_quotes')->where('account_id', $accountId);
        $this->model->applyTenant($b, $context);
        $rows = $b->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array(
                'id' => (string) ($r['quote_no'] ?? $r['id']),
                'status' => (string) ($r['status'] ?? ''),
                'value' => (float) ($r['total_amount'] ?? 0),
                'date' => (string) ($r['created_at'] ?? ''),
            );
        }
        return $out;
    }

    protected function relatedOrders(array $context, int $accountId): array
    {
        if ($accountId <= 0 || !$this->model->tableExists('sales_orders')) {
            return array();
        }
        $b = $this->model->db()->table('sales_orders')->where('account_id', $accountId);
        $this->model->applyTenant($b, $context);
        $rows = $b->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $val = (float) ($r['grand_total'] ?? $r['total_amount'] ?? $r['amount'] ?? 0);
            $out[] = array(
                'id' => (string) ($r['order_no'] ?? $r['id']),
                'status' => (string) ($r['status'] ?? ''),
                'value' => $val,
                'date' => (string) ($r['created_at'] ?? ''),
            );
        }
        return $out;
    }

    protected function relatedInvoices(array $context, int $accountId): array
    {
        if ($accountId <= 0 || !$this->model->tableExists('sales_invoices')) {
            return array();
        }
        $b = $this->model->db()->table('sales_invoices')->where('account_id', $accountId);
        $this->model->applyTenant($b, $context);
        $rows = $b->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array(
                'id' => (string) ($r['invoice_no'] ?? $r['id']),
                'status' => (string) ($r['status'] ?? ''),
                'value' => (float) ($r['total_amount'] ?? $r['amount'] ?? 0),
                'outstanding' => (float) ($r['outstanding_amount'] ?? $r['balance_amount'] ?? 0),
                'date' => (string) ($r['invoice_date'] ?? $r['created_at'] ?? ''),
            );
        }
        return $out;
    }

    protected function relatedPayments(array $context, int $accountId): array
    {
        if ($accountId <= 0 || !$this->model->tableExists('sales_payments')) {
            return array();
        }
        $b = $this->model->db()->table('sales_payments')->where('account_id', $accountId);
        $this->model->applyTenant($b, $context);
        $rows = $b->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array(
                'id' => (string) ($r['payment_no'] ?? $r['id']),
                'amount' => (float) ($r['amount'] ?? 0),
                'date' => (string) ($r['paid_at'] ?? $r['created_at'] ?? ''),
            );
        }
        return $out;
    }

    protected function relatedReturns(array $context, int $accountId): array
    {
        if ($accountId <= 0 || !$this->model->tableExists('sales_returns')) {
            return array();
        }
        $b = $this->model->db()->table('sales_returns')->where('account_id', $accountId);
        $this->model->applyTenant($b, $context);
        $rows = $b->orderBy('id', 'DESC')->limit(30)->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array(
                'id' => (string) ($r['return_no'] ?? $r['id']),
                'reason' => (string) ($r['reason'] ?? ''),
                'status' => (string) ($r['status'] ?? ''),
                'date' => (string) ($r['created_at'] ?? ''),
            );
        }
        return $out;
    }

    protected function relatedActivities(array $context, int $accountId): array
    {
        if ($accountId <= 0 || !$this->model->tableExists('sales_activities')) {
            return array();
        }
        $b = $this->model->db()->table('sales_activities');
        $this->model->applyTenant($b, $context);
        $b->where('related_entity_type', 'account')->where('related_entity_id', $accountId);
        $rows = $b->orderBy('id', 'DESC')->limit(30)->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array(
                'id' => (int) ($r['id'] ?? 0),
                'type' => (string) ($r['type'] ?? ''),
                'subject' => (string) ($r['subject'] ?? ''),
                'status' => (string) ($r['status'] ?? ''),
                'due_at' => (string) ($r['due_at'] ?? ''),
            );
        }
        return $out;
    }

    protected function relatedTickets(array $context, int $accountId): array
    {
        if ($accountId <= 0 || !$this->model->tableExists('sales_support_tickets')) {
            return array();
        }
        $b = $this->model->db()->table('sales_support_tickets')->where('account_id', $accountId);
        $this->model->applyTenant($b, $context);
        $rows = $b->orderBy('id', 'DESC')->limit(30)->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array(
                'id' => (string) ($r['ticket_no'] ?? $r['id']),
                'issue' => (string) ($r['subject'] ?? ''),
                'status' => (string) ($r['status'] ?? ''),
                'priority' => (string) ($r['priority'] ?? ''),
                'date' => (string) ($r['created_at'] ?? ''),
            );
        }
        return $out;
    }

    protected function sumOrderValue(array $orders): float
    {
        $sum = 0.0;
        foreach ($orders as $o) {
            $sum += (float) ($o['value'] ?? 0);
        }
        return round($sum, 2);
    }

    protected function sumOutstanding(array $invoices): float
    {
        $sum = 0.0;
        foreach ($invoices as $i) {
            $sum += (float) ($i['outstanding'] ?? 0);
        }
        return round($sum, 2);
    }

    protected function ensureFactorTenantColumns(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            (new SalesFactorTenantScopeService($this->model->db()))->ensure();
        } catch (\Throwable $e) {
        }
    }

    protected function mergeSalesHistory(array $deals, array $quotes, array $orders, array $invoices): array
    {
        $hist = array();
        foreach ($deals as $d) {
            $hist[] = array('type' => 'Deal', 'ref' => $d['id'], 'value' => $d['value'], 'status' => $d['stage'] ?: $d['status'], 'date' => $d['date']);
        }
        foreach ($quotes as $q) {
            $hist[] = array('type' => 'Quotation', 'ref' => $q['id'], 'value' => $q['value'], 'status' => $q['status'], 'date' => $q['date']);
        }
        foreach ($orders as $o) {
            $hist[] = array('type' => 'Sales Order', 'ref' => $o['id'], 'value' => $o['value'], 'status' => $o['status'], 'date' => $o['date']);
        }
        foreach ($invoices as $i) {
            $hist[] = array('type' => 'Invoice', 'ref' => $i['id'], 'value' => $i['value'], 'status' => $i['status'], 'date' => $i['date']);
        }
        usort($hist, function ($a, $b) {
            return strcmp((string) $b['date'], (string) $a['date']);
        });
        return array_slice($hist, 0, 40);
    }
}
