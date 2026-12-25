<?php

namespace App\Services\Crm\Campaigns;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Crm\CrmCampaignModel;
use App\Services\Sales\HrmsEmployeeService;

/**
 * Resolves campaign audience from existing CRM records.
 * PHP 7.4 compatible.
 */
class CampaignAudienceService
{
    /** @var CrmCampaignModel */
    protected $model;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmCampaignSchema();
        $this->model = new CrmCampaignModel();
    }

    public function variableSources(): array
    {
        return array(
            array('key' => 'first_name', 'label' => 'First Name'),
            array('key' => 'last_name', 'label' => 'Last Name'),
            array('key' => 'full_name', 'label' => 'Full Name'),
            array('key' => 'company', 'label' => 'Company'),
            array('key' => 'phone', 'label' => 'Phone'),
            array('key' => 'email', 'label' => 'Email'),
            array('key' => 'lead_source', 'label' => 'Lead Source'),
            array('key' => 'lead_owner', 'label' => 'Lead Owner'),
            array('key' => 'product', 'label' => 'Product'),
            array('key' => 'opportunity', 'label' => 'Opportunity'),
            array('key' => 'assigned_employee', 'label' => 'Assigned Employee'),
            array('key' => 'custom', 'label' => 'Custom CRM Field'),
            array('key' => 'static', 'label' => 'Static Value'),
        );
    }

    public function conditionFields(): array
    {
        return array(
            'leads' => array(
                array('key' => 'status', 'label' => 'Lead Status'),
                array('key' => 'source', 'label' => 'Lead Source'),
                array('key' => 'product_interest', 'label' => 'Product Interest'),
                array('key' => 'city', 'label' => 'City'),
                array('key' => 'state', 'label' => 'State'),
                array('key' => 'owner', 'label' => 'Assigned To'),
                array('key' => 'last_contacted', 'label' => 'Last Contacted'),
            ),
            'customers' => array(
                array('key' => 'status', 'label' => 'Customer Type'),
                array('key' => 'city', 'label' => 'City'),
                array('key' => 'state', 'label' => 'State'),
                array('key' => 'owner', 'label' => 'Assigned To'),
                array('key' => 'support_customer', 'label' => 'Support Customer'),
                array('key' => 'purchase_product', 'label' => 'Purchase Product'),
                array('key' => 'last_contacted', 'label' => 'Last Contacted'),
            ),
            'opportunities' => array(
                array('key' => 'stage', 'label' => 'Opportunity Stage'),
                array('key' => 'product', 'label' => 'Product'),
                array('key' => 'source', 'label' => 'Lead Source'),
                array('key' => 'owner', 'label' => 'Assigned To'),
            ),
            'contacts' => array(
                array('key' => 'company', 'label' => 'Company'),
            ),
            'all_contacts' => array(
                array('key' => 'city', 'label' => 'City'),
                array('key' => 'state', 'label' => 'State'),
                array('key' => 'source', 'label' => 'Lead Source'),
            ),
        );
    }

    public function hydrate(array $context, string $type, int $id): array
    {
        if ($id <= 0) {
            return array();
        }
        if ($type === 'lead') {
            $row = $this->findRow('sales_leads', $id);
            return $row ? $this->personFromLead($row) : array();
        }
        if ($type === 'customer') {
            $row = $this->findRow('sales_accounts', $id);
            return $row ? $this->personFromAccount($row) : array();
        }
        if ($type === 'contact') {
            foreach ($this->contacts($context, array()) as $person) {
                if ((int) $person['source_id'] === $id) {
                    return $person;
                }
            }
        }
        if ($type === 'opportunity') {
            foreach ($this->opportunities($context, array()) as $person) {
                if ((int) $person['source_id'] === $id) {
                    return $person;
                }
            }
        }
        return array();
    }

    public function preview(array $context, array $audience): array
    {
        $people = $this->resolve($context, $audience, 1000);
        $sample = isset($people[0]) ? $this->sampleFrom($people[0]) : $this->emptySample();
        return array(
            'total' => count($people),
            'items' => array_slice($people, 0, 30),
            'sample' => $sample,
            'fields' => $this->conditionFields(),
            'variable_sources' => $this->variableSources(),
            'cap' => 300,
        );
    }

    public function resolve(array $context, array $audience, int $limit = 300): array
    {
        $audience = $this->expandSegment($context, $audience);
        $source = strtolower(trim((string) ($audience['source'] ?? 'leads')));
        $conditions = isset($audience['conditions']) && is_array($audience['conditions']) ? $audience['conditions'] : array();
        if ($source === 'manual') {
            $people = $this->manual($context, $audience);
        } elseif ($source === 'customers') {
            $people = $this->customers($context, $conditions);
        } elseif ($source === 'opportunities') {
            $people = $this->opportunities($context, $conditions);
        } elseif ($source === 'contacts') {
            $people = $this->contacts($context, $conditions);
        } elseif ($source === 'all_contacts') {
            $people = $this->dedupe(array_merge(
                $this->leads($context, $conditions),
                $this->contacts($context, $conditions),
                $this->customers($context, $conditions)
            ));
        } else {
            $people = $this->leads($context, $conditions);
        }
        if ($limit > 0 && count($people) > $limit) {
            $people = array_slice($people, 0, $limit);
        }
        return array_values($people);
    }

    public function listSegments(array $context): array
    {
        if (!$this->model->tableExists('crm_saved_filters')) {
            return array('items' => array());
        }
        $b = $this->model->db()->table('crm_saved_filters');
        $this->model->applyTenant($b, $context);
        $b->where('entity_type', 'campaign_audience');
        $b->orderBy('id', 'DESC');
        $b->limit(100);
        $items = array();
        foreach ($b->get()->getResultArray() as $row) {
            $filters = json_decode((string) ($row['filters_json'] ?? ''), true);
            $items[] = array(
                'id' => (int) $row['id'],
                'name' => (string) ($row['name'] ?? ''),
                'source' => is_array($filters) ? (string) ($filters['source'] ?? '') : '',
                'conditions' => is_array($filters) && isset($filters['conditions']) && is_array($filters['conditions']) ? $filters['conditions'] : array(),
            );
        }
        return array('items' => $items);
    }

    public function saveSegment(array $context, array $payload): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Segment name is required.');
        }
        if (!$this->model->tableExists('crm_saved_filters')) {
            throw new \RuntimeException('Saved segments are not available.');
        }
        $filters = array(
            'source' => (string) ($payload['source'] ?? 'leads'),
            'conditions' => isset($payload['conditions']) && is_array($payload['conditions']) ? $payload['conditions'] : array(),
        );
        $this->model->db()->table('crm_saved_filters')->insert(array(
            'company_id' => $this->model->companyId($context),
            'brand_id' => $this->model->brandId($context),
            'entity_type' => 'campaign_audience',
            'name' => $name,
            'filters_json' => json_encode($filters),
            'owner_user_id' => $this->model->userId($context),
            'visibility' => 'company',
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return array(
            'id' => (int) $this->model->db()->insertID(),
            'name' => $name,
            'source' => $filters['source'],
            'conditions' => $filters['conditions'],
        );
    }

    protected function expandSegment(array $context, array $audience): array
    {
        $segmentId = (int) ($audience['segment_id'] ?? 0);
        $source = strtolower(trim((string) ($audience['source'] ?? '')));
        if ($segmentId <= 0 || $source !== 'segment' || !$this->model->tableExists('crm_saved_filters')) {
            return $audience;
        }
        $b = $this->model->db()->table('crm_saved_filters');
        $this->model->applyTenant($b, $context);
        $row = $b->where('id', $segmentId)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Saved segment was not found.');
        }
        $filters = json_decode((string) ($row['filters_json'] ?? ''), true);
        if (!is_array($filters)) {
            throw new \InvalidArgumentException('Saved segment has no audience.');
        }
        $filters['segment_id'] = $segmentId;
        $filters['segment_name'] = (string) ($row['name'] ?? '');
        return $filters;
    }

    protected function leads(array $context, array $conditions): array
    {
        if (!$this->model->tableExists('sales_leads')) {
            return array();
        }
        $b = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($b, $context);
        $this->applyColumnConditions($b, $conditions, array(
            'status' => 'status',
            'source' => 'source',
            'product_interest' => 'product_interest',
            'city' => 'city',
            'state' => 'state',
        ));
        $this->applyOwnerCondition($b, $context, $conditions, 'owner_user_id');
        $this->applyOlderThan($b, $conditions, 'last_activity_at');
        $b->orderBy('id', 'DESC')->limit(1000);
        $people = array();
        foreach ($b->get()->getResultArray() as $row) {
            $people[] = $this->personFromLead($row);
        }
        return $people;
    }

    protected function customers(array $context, array $conditions): array
    {
        if (!$this->model->tableExists('sales_accounts')) {
            return array();
        }
        $b = $this->model->db()->table('sales_accounts');
        $this->model->applyTenant($b, $context);
        $this->applyColumnConditions($b, $conditions, array(
            'status' => 'status',
            'city' => 'city',
            'state' => 'state',
        ));
        $this->applyOwnerCondition($b, $context, $conditions, 'owner_user_id');
        $this->applyOlderThan($b, $conditions, 'last_activity_at');
        $supportIds = $this->supportAccountIds();
        $purchaseIds = $this->purchaseAccountIds($conditions);
        if ($purchaseIds !== null) {
            if (!$purchaseIds) {
                return array();
            }
            $b->whereIn('id', $purchaseIds);
        }
        $b->orderBy('id', 'DESC')->limit(1000);
        $people = array();
        foreach ($b->get()->getResultArray() as $row) {
            $id = (int) ($row['id'] ?? 0);
            $support = in_array($id, $supportIds, true) ? 'Yes' : 'No';
            if (!$this->matchesFlag($conditions, 'support_customer', $support)) {
                continue;
            }
            $person = $this->personFromAccount($row);
            $person['support_customer'] = $support;
            $people[] = $person;
        }
        return $people;
    }

    protected function opportunities(array $context, array $conditions): array
    {
        if (!$this->model->tableExists('crm_opportunities')) {
            return array();
        }
        $b = $this->model->db()->table('crm_opportunities');
        $this->model->applyTenant($b, $context);
        $this->applyColumnConditions($b, $conditions, array(
            'stage' => 'stage',
            'product' => 'product',
            'source' => 'source',
        ));
        $owner = $this->conditionValue($conditions, 'owner');
        if ($owner !== '') {
            $b->groupStart()->like('owner_name', $owner);
            $ids = $this->ownerIds($context, $owner);
            if ($ids) {
                $b->orWhereIn('owner_user_id', $ids);
            }
            $b->groupEnd();
        }
        $b->orderBy('id', 'DESC')->limit(1000);
        $rows = $b->get()->getResultArray();
        $leadIds = array();
        $accountIds = array();
        foreach ($rows as $row) {
            if (!empty($row['lead_id'])) {
                $leadIds[] = (int) $row['lead_id'];
            }
            if (!empty($row['account_id'])) {
                $accountIds[] = (int) $row['account_id'];
            }
        }
        $leads = $this->rowsById('sales_leads', $leadIds);
        $accounts = $this->rowsById('sales_accounts', $accountIds);
        $people = array();
        foreach ($rows as $row) {
            $lead = $leads[(int) ($row['lead_id'] ?? 0)] ?? array();
            $account = $accounts[(int) ($row['account_id'] ?? 0)] ?? array();
            $name = trim((string) ($row['contact_name'] ?? $lead['name'] ?? $account['name'] ?? ''));
            $parts = $this->splitName($name);
            $people[] = array(
                'source_type' => 'opportunity',
                'source_id' => (int) ($row['id'] ?? 0),
                'name' => $name,
                'first_name' => $parts[0],
                'last_name' => $parts[1],
                'company_name' => (string) ($row['account_name'] ?? $lead['company_name'] ?? $account['name'] ?? ''),
                'email' => (string) ($lead['email'] ?? $account['email'] ?? ''),
                'phone' => (string) ($lead['phone'] ?? $account['phone'] ?? ''),
                'lead_source' => (string) ($row['source'] ?? $lead['source'] ?? ''),
                'owner_name' => (string) ($row['owner_name'] ?? ''),
                'product' => (string) ($row['product'] ?? ''),
                'opportunity' => (string) ($row['name'] ?? $row['opp_no'] ?? ''),
                'city' => (string) ($lead['city'] ?? $account['city'] ?? ''),
                'state' => (string) ($lead['state'] ?? $account['state'] ?? ''),
                'custom' => array(),
            );
        }
        return $people;
    }

    protected function contacts(array $context, array $conditions): array
    {
        if (!$this->model->tableExists('crm_contacts')) {
            return array();
        }
        $rows = $this->model->db()->table('crm_contacts')->orderBy('id', 'DESC')->limit(1000)->get()->getResultArray();
        $accountIds = array();
        foreach ($rows as $row) {
            if (!empty($row['account_id'])) {
                $accountIds[] = (int) $row['account_id'];
            }
        }
        $accounts = $this->rowsById('sales_accounts', $accountIds);
        $crmAccounts = $this->rowsById('crm_accounts', $accountIds);
        $people = array();
        foreach ($rows as $row) {
            $account = $accounts[(int) ($row['account_id'] ?? 0)] ?? ($crmAccounts[(int) ($row['account_id'] ?? 0)] ?? array());
            $company = (string) ($account['name'] ?? '');
            $companyCond = $this->conditionValue($conditions, 'company');
            if ($companyCond !== '' && stripos($company, $companyCond) === false) {
                continue;
            }
            $parts = $this->splitName((string) ($row['name'] ?? ''));
            $people[] = array(
                'source_type' => 'contact',
                'source_id' => (int) ($row['id'] ?? 0),
                'name' => (string) ($row['name'] ?? ''),
                'first_name' => $parts[0],
                'last_name' => $parts[1],
                'company_name' => $company,
                'email' => (string) ($row['email'] ?? ''),
                'phone' => (string) ($row['phone'] ?? ''),
                'lead_source' => '',
                'owner_name' => (string) ($account['owner'] ?? ''),
                'product' => '',
                'opportunity' => '',
                'city' => (string) ($account['city'] ?? ''),
                'state' => (string) ($account['state'] ?? ''),
                'custom' => array(),
            );
        }
        return $people;
    }

    protected function manual(array $context, array $audience): array
    {
        $ids = isset($audience['manual_ids']) && is_array($audience['manual_ids']) ? $audience['manual_ids'] : array();
        $people = array();
        foreach ($ids as $token) {
            $token = trim((string) $token);
            if ($token === '' || strpos($token, ':') === false) {
                continue;
            }
            list($type, $id) = explode(':', $token, 2);
            $id = (int) $id;
            if ($id <= 0) {
                continue;
            }
            if ($type === 'lead') {
                $row = $this->findRow('sales_leads', $id);
                if ($row) {
                    $people[] = $this->personFromLead($row);
                }
            } elseif ($type === 'customer') {
                $row = $this->findRow('sales_accounts', $id);
                if ($row) {
                    $people[] = $this->personFromAccount($row);
                }
            } elseif ($type === 'contact') {
                $found = $this->contacts($context, array());
                foreach ($found as $person) {
                    if ((int) $person['source_id'] === $id) {
                        $people[] = $person;
                        break;
                    }
                }
            } elseif ($type === 'opportunity') {
                $found = $this->opportunities($context, array());
                foreach ($found as $person) {
                    if ((int) $person['source_id'] === $id) {
                        $people[] = $person;
                        break;
                    }
                }
            }
        }
        return $people;
    }

    protected function personFromLead(array $row): array
    {
        $parts = $this->splitName((string) ($row['name'] ?? ''));
        $custom = array();
        if (!empty($row['custom_json'])) {
            $decoded = json_decode((string) $row['custom_json'], true);
            if (is_array($decoded)) {
                $custom = $decoded;
            }
        }
        return array(
            'source_type' => 'lead',
            'source_id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'first_name' => $parts[0],
            'last_name' => $parts[1],
            'company_name' => (string) ($row['company_name'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'lead_source' => (string) ($row['source'] ?? ''),
            'owner_name' => (string) ($row['owner_user_id'] ?? ''),
            'product' => (string) ($row['product_interest'] ?? ''),
            'opportunity' => '',
            'city' => (string) ($row['city'] ?? ''),
            'state' => (string) ($row['state'] ?? ''),
            'custom' => $custom,
        );
    }

    protected function personFromAccount(array $row): array
    {
        $parts = $this->splitName((string) ($row['name'] ?? ''));
        return array(
            'source_type' => 'customer',
            'source_id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'first_name' => $parts[0],
            'last_name' => $parts[1],
            'company_name' => (string) ($row['name'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'lead_source' => '',
            'owner_name' => (string) ($row['owner'] ?? ''),
            'product' => '',
            'opportunity' => '',
            'city' => (string) ($row['city'] ?? ''),
            'state' => (string) ($row['state'] ?? ''),
            'custom' => array(),
        );
    }

    protected function applyColumnConditions($builder, array $conditions, array $map): void
    {
        foreach ($conditions as $condition) {
            if (!is_array($condition)) {
                continue;
            }
            $field = (string) ($condition['field'] ?? '');
            if (!isset($map[$field])) {
                continue;
            }
            $op = strtolower(trim((string) ($condition['op'] ?? 'equals')));
            $value = trim((string) ($condition['value'] ?? ''));
            if ($value === '') {
                continue;
            }
            $column = $map[$field];
            if ($op === 'contains') {
                $builder->like($column, $value);
            } elseif ($op === 'not_equals') {
                $builder->where($column . ' !=', $value);
            } else {
                $builder->where($column, $value);
            }
        }
    }

    protected function applyOwnerCondition($builder, array $context, array $conditions, string $column): void
    {
        $owner = $this->conditionValue($conditions, 'owner');
        if ($owner === '') {
            return;
        }
        $ids = $this->ownerIds($context, $owner);
        if ($ids) {
            $builder->whereIn($column, $ids);
            return;
        }
        if ($this->model->db()->fieldExists('owner', $builder->getTable())) {
            $builder->like('owner', $owner);
        } else {
            $builder->where($column, -1);
        }
    }

    protected function applyOlderThan($builder, array $conditions, string $column): void
    {
        foreach ($conditions as $condition) {
            if (!is_array($condition) || (string) ($condition['field'] ?? '') !== 'last_contacted') {
                continue;
            }
            $days = max(0, (int) ($condition['value'] ?? 0));
            if ($days <= 0) {
                continue;
            }
            $cut = date('Y-m-d H:i:s', strtotime('-' . $days . ' days'));
            $builder->groupStart()
                ->where($column . ' <', $cut)
                ->orWhere($column, null)
                ->groupEnd();
        }
    }

    protected function matchesFlag(array $conditions, string $field, string $actual): bool
    {
        $value = $this->conditionValue($conditions, $field);
        if ($value === '') {
            return true;
        }
        return strcasecmp($actual, $value) === 0;
    }

    protected function conditionValue(array $conditions, string $field): string
    {
        foreach ($conditions as $condition) {
            if (is_array($condition) && (string) ($condition['field'] ?? '') === $field) {
                return trim((string) ($condition['value'] ?? ''));
            }
        }
        return '';
    }

    protected function ownerIds(array $context, string $name): array
    {
        $ids = array();
        try {
            $dir = (new HrmsEmployeeService())->directory($context, array('q' => $name));
            foreach ($dir['items'] as $emp) {
                $label = (string) ($emp['full_name'] ?? '');
                if ($label !== '' && stripos($label, $name) !== false) {
                    if (!empty($emp['external_user_id'])) {
                        $ids[] = (int) $emp['external_user_id'];
                    }
                    if (!empty($emp['employee_id'])) {
                        $ids[] = (int) $emp['employee_id'];
                    }
                }
            }
        } catch (\Throwable $e) {
        }
        return array_values(array_unique(array_filter($ids)));
    }

    protected function supportAccountIds(): array
    {
        $db = $this->model->db();
        if (!$db->tableExists('sales_support_tickets') || !$db->fieldExists('account_id', 'sales_support_tickets')) {
            return array();
        }
        $ids = array();
        $rows = $db->table('sales_support_tickets')->select('account_id')->where('account_id >', 0)->groupBy('account_id')->get()->getResultArray();
        foreach ($rows as $row) {
            $ids[] = (int) $row['account_id'];
        }
        return $ids;
    }

    /**
     * @return array|null null when the filter is not used
     */
    protected function purchaseAccountIds(array $conditions)
    {
        $product = $this->conditionValue($conditions, 'purchase_product');
        if ($product === '') {
            return null;
        }
        $db = $this->model->db();
        if (!$db->tableExists('sales_orders') || !$db->tableExists('sales_order_items')) {
            return array();
        }
        $rows = $db->query(
            'SELECT DISTINCT o.account_id AS account_id FROM sales_orders o INNER JOIN sales_order_items i ON i.order_id = o.id WHERE o.deleted_at IS NULL AND i.product_name LIKE ?',
            array('%' . $product . '%')
        )->getResultArray();
        $ids = array();
        foreach ($rows as $row) {
            if (!empty($row['account_id'])) {
                $ids[] = (int) $row['account_id'];
            }
        }
        return $ids ?: array(0);
    }

    protected function rowsById(string $table, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids || !$this->model->tableExists($table)) {
            return array();
        }
        $out = array();
        foreach ($this->model->db()->table($table)->whereIn('id', $ids)->get()->getResultArray() as $row) {
            $out[(int) $row['id']] = $row;
        }
        return $out;
    }

    protected function findRow(string $table, int $id): ?array
    {
        if ($id <= 0 || !$this->model->tableExists($table)) {
            return null;
        }
        $row = $this->model->db()->table($table)->where('id', $id)->get()->getRowArray();
        return $row ?: null;
    }

    protected function dedupe(array $people): array
    {
        $seen = array();
        $out = array();
        foreach ($people as $person) {
            $email = strtolower(trim((string) ($person['email'] ?? '')));
            $phone = preg_replace('/\D+/', '', (string) ($person['phone'] ?? ''));
            $key = $email !== '' ? 'e:' . $email : ($phone !== '' ? 'p:' . $phone : ($person['source_type'] . ':' . $person['source_id']));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $person;
        }
        return $out;
    }

    protected function splitName(string $name): array
    {
        $name = trim($name);
        if ($name === '') {
            return array('', '');
        }
        $parts = preg_split('/\s+/', $name, 2);
        return array($parts[0], isset($parts[1]) ? $parts[1] : '');
    }

    protected function sampleFrom(array $person): array
    {
        return array(
            'first_name' => (string) ($person['first_name'] ?? ''),
            'last_name' => (string) ($person['last_name'] ?? ''),
            'full_name' => (string) ($person['name'] ?? ''),
            'company' => (string) ($person['company_name'] ?? ''),
            'phone' => (string) ($person['phone'] ?? ''),
            'email' => (string) ($person['email'] ?? ''),
            'lead_source' => (string) ($person['lead_source'] ?? ''),
            'lead_owner' => (string) ($person['owner_name'] ?? ''),
            'product' => (string) ($person['product'] ?? ''),
            'opportunity' => (string) ($person['opportunity'] ?? ''),
            'assigned_employee' => (string) ($person['owner_name'] ?? ''),
        );
    }

    protected function emptySample(): array
    {
        return array(
            'first_name' => '', 'last_name' => '', 'full_name' => '', 'company' => '',
            'phone' => '', 'email' => '', 'lead_source' => '', 'lead_owner' => '',
            'product' => '', 'opportunity' => '', 'assigned_employee' => '',
        );
    }
}
