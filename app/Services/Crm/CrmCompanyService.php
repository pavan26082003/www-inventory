<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Crm\CrmAccountModel;
use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesAccessService;
use App\Services\Sales\SalesAuditService;

/**
 * Companies UI over sales_accounts. Does not create a second company table.
 */
class CrmCompanyService
{
    /** @var CrmAccountModel */
    protected $accounts;
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;
    /** @var SalesAuditService */
    protected $audit;
    /** @var CrmTimelineService */
    protected $timeline;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmRelationshipWorkflowSchema();
        $this->accounts = new CrmAccountModel();
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
        $this->audit = new SalesAuditService($this->model);
        $this->timeline = new CrmTimelineService();
    }

    public function list(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'crm.accounts');
        if (!$this->model->tableExists('sales_accounts')) {
            return array('items' => array(), 'total' => 0, 'page' => 1, 'per_page' => 25);
        }
        $builder = $this->model->db()->table('sales_accounts');
        $this->model->applyTenant($builder, $context);
        if (!$this->access->isCrmManager($context)) {
            $userId = (int) ($context['user_id'] ?? 0);
            $assignedIds = array(0);
            if ($this->model->tableExists('crm_customer_assignments')) {
                $ab = $this->model->db()->table('crm_customer_assignments');
                $this->model->applyTenant($ab, $context);
                $ab->select('account_id')->where('salesperson_user_id', $userId)->where('status', 'active');
                foreach ($ab->get()->getResultArray() as $asg) {
                    $assignedIds[] = (int) $asg['account_id'];
                }
            }
            $builder->groupStart()
                ->where('owner_user_id', $userId)
                ->orWhereIn('id', $assignedIds)
                ->groupEnd();
        }
        if ($this->model->db()->fieldExists('origin_module', 'sales_accounts')) {
            $builder->groupStart()
                ->where('origin_module', 'crm')
                ->orWhere('origin_module', null)
                ->orWhere('origin_module', '')
                ->groupEnd();
        }
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('name', $q)
                ->orLike('email', $q)
                ->orLike('phone', $q)
                ->orLike('website', $q)
                ->orLike('city', $q)
                ->groupEnd();
        }
        if (!empty($filters['status'])) {
            $builder->where('status', $filters['status']);
        }
        if (!empty($filters['industry'])) {
            $builder->where('industry', $filters['industry']);
        }
        if (!empty($filters['account_type'])) {
            $builder->where('account_type', $filters['account_type']);
        }
        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $items = array();
        foreach ($page['items'] as $row) {
            $items[] = $this->present($context, $row, true);
        }
        $page['items'] = $items;
        return $page;
    }

    public function get(array $context, int $id): array
    {
        $this->access->assertCan($context, 'crm.accounts');
        $row = $this->accounts->findById($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Company not found.');
        }
        if (!$this->canSeeAccount($context, $row)) {
            throw new \RuntimeException('Not allowed: company', 403);
        }
        return $this->present($context, $row, false);
    }

    /**
     * @return array{matches:array,blocked:bool}
     */
    public function findDuplicates(array $context, array $payload, int $ignoreId = 0): array
    {
        if (!$this->model->tableExists('sales_accounts')) {
            return array('matches' => array(), 'blocked' => false);
        }
        $name = trim((string) ($payload['name'] ?? ($payload['company_name'] ?? '')));
        $email = strtolower(trim((string) ($payload['email'] ?? ($payload['company_email'] ?? ''))));
        $phone = preg_replace('/\D+/', '', (string) ($payload['phone'] ?? ''));
        $website = strtolower(trim((string) ($payload['website'] ?? '')));
        $domain = $this->domainFromWebsite($website !== '' ? $website : $email);
        $builder = $this->model->db()->table('sales_accounts');
        $this->model->applyTenant($builder, $context);
        if ($ignoreId > 0) {
            $builder->where('id !=', $ignoreId);
        }
        $builder->groupStart();
        $any = false;
        if ($email !== '') {
            $builder->orWhere('email', $email);
            $any = true;
        }
        if ($phone !== '' && strlen($phone) >= 8) {
            $builder->orLike('phone', substr($phone, -10));
            $any = true;
        }
        if ($website !== '') {
            $builder->orWhere('website', $website);
            $any = true;
        }
        if ($name !== '') {
            $builder->orWhere('name', $name);
            $any = true;
        }
        $builder->groupEnd();
        if (!$any) {
            return array('matches' => array(), 'blocked' => false);
        }
        $rows = $builder->limit(8)->get()->getResultArray();
        $matches = array();
        $blocked = false;
        foreach ($rows as $row) {
            $reasons = array();
            if ($email !== '' && strtolower((string) ($row['email'] ?? '')) === $email) {
                $reasons[] = 'email';
                $blocked = true;
            }
            $rowPhone = preg_replace('/\D+/', '', (string) ($row['phone'] ?? ''));
            if ($phone !== '' && $rowPhone !== '' && substr($rowPhone, -10) === substr($phone, -10)) {
                $reasons[] = 'phone';
                $blocked = true;
            }
            $rowDomain = $this->domainFromWebsite((string) ($row['website'] ?? ($row['email'] ?? '')));
            if ($domain !== '' && $rowDomain === $domain) {
                $reasons[] = 'website/domain';
                $blocked = true;
            }
            if ($name !== '' && strcasecmp((string) ($row['name'] ?? ''), $name) === 0) {
                $reasons[] = 'name';
            }
            if (!$reasons) {
                continue;
            }
            $matches[] = array(
                'id' => (int) $row['id'],
                'name' => (string) ($row['name'] ?? ''),
                'email' => (string) ($row['email'] ?? ''),
                'phone' => (string) ($row['phone'] ?? ''),
                'website' => (string) ($row['website'] ?? ''),
                'reasons' => $reasons,
            );
        }
        return array('matches' => $matches, 'blocked' => $blocked && !empty($matches));
    }

    public function create(array $context, array $payload, bool $force = false): array
    {
        $this->access->assertCan($context, 'customers.create');
        $mapped = $this->mapPayload($payload);
        if ($mapped['name'] === '') {
            throw new \InvalidArgumentException('Company name is required.');
        }
        $this->validate($mapped);
        if (!$force) {
            $dup = $this->findDuplicates($context, $mapped);
            if ($dup['blocked']) {
                return array(
                    'duplicate' => true,
                    'blocked' => true,
                    'message' => 'A company with the same email, phone or website already exists.',
                    'matches' => $dup['matches'],
                );
            }
            if (!empty($dup['matches'])) {
                return array(
                    'duplicate' => true,
                    'blocked' => false,
                    'message' => 'Possible duplicate companies found. Confirm to create anyway.',
                    'matches' => $dup['matches'],
                );
            }
        }
        $now = date('Y-m-d H:i:s');
        $row = $mapped;
        $row['origin_module'] = 'crm';
        $row['company_id'] = max(1, $this->model->companyId($context));
        $row['brand_id'] = max(1, $this->model->brandId($context));
        $row['created_by'] = (int) ($context['user_id'] ?? 0);
        $row['created_at'] = $now;
        $row['status'] = $row['status'] !== '' ? $row['status'] : 'Active';
        if ($this->model->db()->fieldExists('account_no', 'sales_accounts') && empty($row['account_no'])) {
            $row['account_no'] = $this->model->nextNumber($context, 'ACC', 'ACC-');
        }
        $createCtx = $context;
        $createCtx['_ownership_payload'] = $payload;
        $id = $this->accounts->insertRow($createCtx, $this->onlyExisting($row));
        $this->timeline->add($context, 'account', $id, 'company_created', 'Company created: ' . $mapped['name']);
        $this->audit->log($context, 'account', $id, 'create', null, $row);
        return array('duplicate' => false, 'id' => $id, 'item' => $this->get($context, $id));
    }

    public function update(array $context, int $id, array $payload): array
    {
        $this->access->assertCan($context, 'customers.create');
        $existing = $this->accounts->findById($context, $id);
        if (!$existing) {
            throw new \InvalidArgumentException('Company not found.');
        }
        $mapped = $this->mapPayload($payload);
        if ($mapped['name'] === '') {
            $mapped['name'] = (string) ($existing['name'] ?? '');
        }
        $this->validate($mapped);
        $dup = $this->findDuplicates($context, $mapped, $id);
        if ($dup['blocked']) {
            return array(
                'duplicate' => true,
                'blocked' => true,
                'message' => 'Another company already uses this email, phone or website.',
                'matches' => $dup['matches'],
            );
        }
        $mapped['updated_by'] = (int) ($context['user_id'] ?? 0);
        unset($mapped['created_by'], $mapped['owner_user_id']);
        $this->accounts->updateRow($context, $id, $this->onlyExisting($mapped));
        $this->timeline->add($context, 'account', $id, 'company_updated', 'Company updated: ' . $mapped['name']);
        $this->audit->log($context, 'account', $id, 'update', $existing, $mapped);
        return array('duplicate' => false, 'id' => $id, 'item' => $this->get($context, $id));
    }

    protected function canSeeAccount(array $context, array $row): bool
    {
        if ($this->access->isCrmManager($context)) {
            return true;
        }
        $userId = (int) ($context['user_id'] ?? 0);
        if ((int) ($row['owner_user_id'] ?? 0) === $userId) {
            return true;
        }
        if (!$this->model->tableExists('crm_customer_assignments')) {
            return false;
        }
        $b = $this->model->db()->table('crm_customer_assignments');
        $this->model->applyTenant($b, $context);
        $b->where('account_id', (int) $row['id'])
            ->where('salesperson_user_id', $userId)
            ->where('status', 'active');
        return (bool) $b->get()->getRowArray();
    }

    protected function present(array $context, array $row, bool $summary): array
    {
        $id = (int) ($row['id'] ?? 0);
        $out = array(
            'id' => $id,
            'numeric_id' => $id,
            'account_no' => (string) ($row['account_no'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'industry' => (string) ($row['industry'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'alt_phone' => (string) ($row['alt_phone'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'website' => (string) ($row['website'] ?? ''),
            'city' => (string) ($row['city'] ?? ''),
            'state' => (string) ($row['state'] ?? ''),
            'country' => (string) ($row['country'] ?? ''),
            'pincode' => (string) ($row['pincode'] ?? ''),
            'address_line1' => (string) ($row['billing_street'] ?? ($row['address'] ?? '')),
            'address_line2' => (string) ($row['billing_street2'] ?? ''),
            'status' => (string) ($row['status'] ?? 'Active'),
            'account_type' => (string) ($row['account_type'] ?? 'Prospect'),
            'customer_type' => (string) ($row['account_type'] ?? 'Prospect'),
            'source' => (string) ($row['source'] ?? ''),
            'description' => (string) ($row['notes'] ?? ($row['description'] ?? '')),
            'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
            'owner' => '',
            'created_at' => (string) ($row['created_at'] ?? ''),
            'last_activity_at' => (string) ($row['last_activity_at'] ?? ''),
        );
        if ($out['owner_user_id'] > 0) {
            try {
                $out['owner'] = (new CrmSalesPerformanceService())->userName($context, $out['owner_user_id']);
            } catch (\Throwable $e) {
                $out['owner'] = 'User #' . $out['owner_user_id'];
            }
        }
        $stats = $this->accountStats($context, $id);
        $out = array_merge($out, $stats);
        if (!$summary) {
            $out['contacts'] = $this->relatedContacts($context, $id);
            $out['opportunities'] = $this->relatedOpps($context, $id);
            $asg = new CrmCustomerAssignmentService();
            $out['assignment'] = $asg->currentForAccount($context, $id);
            $out['assignment_history'] = $asg->historyForAccount($context, $id);
        }
        return $out;
    }

    protected function accountStats(array $context, int $accountId): array
    {
        $out = array(
            'primary_contact' => '',
            'primary_contact_phone' => '',
            'contacts_count' => 0,
            'open_opps' => 0,
            'pipeline_value' => 0,
            'next_follow_up' => '',
        );
        if ($accountId <= 0) {
            return $out;
        }
        try {
            if ($this->model->tableExists('sales_contacts')) {
                $cb = $this->model->db()->table('sales_contacts');
                $this->model->applyTenant($cb, $context);
                $cb->where('account_id', $accountId)->orderBy('is_primary', 'DESC')->orderBy('id', 'ASC');
                $contacts = $cb->get()->getResultArray();
                $out['contacts_count'] = count($contacts);
                if ($contacts) {
                    $out['primary_contact'] = (string) ($contacts[0]['name'] ?? '');
                    $out['primary_contact_phone'] = (string) ($contacts[0]['phone'] ?? ($contacts[0]['mobile'] ?? ''));
                }
            }
        } catch (\Throwable $e) {
        }
        try {
            if ($this->model->tableExists('crm_opportunities')) {
                $ob = $this->model->db()->table('crm_opportunities');
                $this->model->applyTenant($ob, $context);
                $ob->where('account_id', $accountId);
                foreach ($ob->get()->getResultArray() as $opp) {
                    $st = strtolower((string) ($opp['status'] ?? ($opp['stage'] ?? '')));
                    if ($st === 'won' || $st === 'lost') {
                        continue;
                    }
                    $out['open_opps']++;
                    $out['pipeline_value'] += (float) ($opp['expected_value'] ?? ($opp['amount'] ?? 0));
                }
            }
        } catch (\Throwable $e) {
        }
        try {
            if ($this->model->tableExists('sales_activities')) {
                $ab = $this->model->db()->table('sales_activities');
                $this->model->applyTenant($ab, $context);
                $ab->where('related_entity_type', 'account')->where('related_entity_id', $accountId)
                    ->whereNotIn('status', array('Completed', 'Cancelled'))
                    ->orderBy('due_at', 'ASC')->limit(1);
                $next = $ab->get()->getRowArray();
                if ($next && !empty($next['due_at'])) {
                    $out['next_follow_up'] = (string) $next['due_at'];
                }
            }
        } catch (\Throwable $e) {
        }
        return $out;
    }

    protected function relatedContacts(array $context, int $accountId): array
    {
        if (!$this->model->tableExists('sales_contacts')) {
            return array();
        }
        $b = $this->model->db()->table('sales_contacts');
        $this->model->applyTenant($b, $context);
        $b->where('account_id', $accountId)->orderBy('id', 'DESC')->limit(50);
        return $b->get()->getResultArray();
    }

    protected function relatedOpps(array $context, int $accountId): array
    {
        if (!$this->model->tableExists('crm_opportunities')) {
            return array();
        }
        $b = $this->model->db()->table('crm_opportunities');
        $this->model->applyTenant($b, $context);
        $b->where('account_id', $accountId)->orderBy('id', 'DESC')->limit(50);
        return $b->get()->getResultArray();
    }

    protected function mapPayload(array $payload): array
    {
        $name = trim((string) ($payload['name'] ?? ($payload['company_name'] ?? ($payload['company'] ?? ''))));
        $email = strtolower(trim((string) ($payload['email'] ?? ($payload['company_email'] ?? ''))));
        $type = trim((string) ($payload['account_type'] ?? ($payload['company_type'] ?? ($payload['customer_type'] ?? 'Prospect'))));
        $street = trim((string) ($payload['billing_street'] ?? ($payload['address_line1'] ?? ($payload['address'] ?? ''))));
        $street2 = trim((string) ($payload['billing_street2'] ?? ($payload['address_line2'] ?? '')));
        return array(
            'name' => $name,
            'legal_name' => trim((string) ($payload['legal_name'] ?? $name)),
            'industry' => trim((string) ($payload['industry'] ?? '')),
            'website' => trim((string) ($payload['website'] ?? '')),
            'email' => $email,
            'phone' => trim((string) ($payload['phone'] ?? '')),
            'alt_phone' => trim((string) ($payload['alt_phone'] ?? ($payload['alternate_phone'] ?? ''))),
            'billing_street' => $street,
            'billing_street2' => $street2,
            'city' => trim((string) ($payload['city'] ?? '')),
            'state' => trim((string) ($payload['state'] ?? '')),
            'country' => trim((string) ($payload['country'] ?? '')),
            'pincode' => trim((string) ($payload['pincode'] ?? ($payload['postal_code'] ?? ($payload['postal'] ?? '')))),
            'account_type' => $type !== '' ? $type : 'Prospect',
            'status' => trim((string) ($payload['status'] ?? 'Active')),
            'notes' => trim((string) ($payload['notes'] ?? ($payload['description'] ?? ''))),
            'source' => trim((string) ($payload['source'] ?? ($payload['lead_source'] ?? ''))),
        );
    }

    protected function validate(array $mapped): void
    {
        if ($mapped['email'] !== '' && !filter_var($mapped['email'], FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Enter a valid company email.');
        }
        if ($mapped['website'] !== '' && !preg_match('~^(https?://)?([a-z0-9-]+\.)+[a-z]{2,}(/.*)?$~i', $mapped['website'])) {
            throw new \InvalidArgumentException('Enter a valid website.');
        }
        $phone = preg_replace('/\D+/', '', $mapped['phone']);
        if ($mapped['phone'] !== '' && strlen($phone) < 8) {
            throw new \InvalidArgumentException('Enter a valid phone number.');
        }
    }

    protected function domainFromWebsite(string $value): string
    {
        $value = strtolower(trim($value));
        if ($value === '') {
            return '';
        }
        if (strpos($value, '@') !== false) {
            $parts = explode('@', $value);
            return (string) end($parts);
        }
        $host = parse_url((strpos($value, '://') === false ? 'http://' : '') . $value, PHP_URL_HOST);
        return $host ? preg_replace('/^www\./', '', strtolower($host)) : '';
    }

    protected function onlyExisting(array $row): array
    {
        $out = array();
        foreach ($row as $key => $value) {
            try {
                if ($this->model->db()->fieldExists($key, 'sales_accounts')) {
                    $out[$key] = $value;
                }
            } catch (\Throwable $e) {
            }
        }
        return $out;
    }
}
