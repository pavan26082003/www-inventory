<?php

namespace App\Services\Crm;

use App\Models\Crm\CrmCampaignModel;
use App\Models\Crm\CrmSourceModel;
use App\Models\Sales\SalesBaseModel;

/**
 * Campaign CRUD + validated status lifecycle (Phase 4).
 */
class CrmCampaignService
{
    /** @var CrmCampaignModel */
    protected $model;
    /** @var CrmTimelineService */
    protected $timeline;

    /** @var array */
    protected $statuses = array('Draft', 'Scheduled', 'Active', 'Paused', 'Completed', 'Failed', 'Cancelled');

    /** @var array */
    protected $transitions = array(
        'Draft' => array('Scheduled', 'Active', 'Cancelled'),
        'Scheduled' => array('Active', 'Draft', 'Cancelled'),
        'Active' => array('Paused', 'Completed', 'Failed', 'Cancelled'),
        'Paused' => array('Active', 'Completed', 'Cancelled'),
        'Failed' => array('Active', 'Cancelled'),
        'Completed' => array(),
        'Cancelled' => array(),
    );

    public function __construct()
    {
        $this->model = new CrmCampaignModel();
        $this->timeline = new CrmTimelineService();
    }

    /**
     * Fail closed when campaigns table is absent. No silent schema install / backfill.
     */
    protected function assertCampaignSchema(): void
    {
        if (!$this->model->tableExists('crm_campaigns')) {
            throw new \RuntimeException(
                'Campaign schema is not available (crm_campaigns missing). Deploy the supported Sales/CRM schema before using campaigns.',
                503
            );
        }
    }

    public function list(array $context, array $filters = array()): array
    {
        if (!$this->model->tableExists('crm_campaigns')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('crm_campaigns');
        $this->model->applyTenant($builder, $context);
        $builder->where('deleted_at IS NULL', null, false);

        if (!empty($filters['status'])) {
            $statusFilter = (string) $filters['status'];
            if (strcasecmp($statusFilter, 'Running') === 0) {
                $builder->whereIn('status', array('Active', 'Running'));
            } else {
                $builder->where('status', $statusFilter);
            }
        }
        if (!empty($filters['owner']) && $this->model->db()->fieldExists('owner_name', 'crm_campaigns')) {
            $builder->like('owner_name', trim((string) $filters['owner']));
        }
        if (!empty($filters['audience']) && $this->model->db()->fieldExists('target_audience', 'crm_campaigns')) {
            $builder->like('target_audience', trim((string) $filters['audience']));
        }
        if (!empty($filters['channel'])) {
            $builder->where('channel', $filters['channel']);
        }
        if (!empty($filters['owner_user_id'])) {
            $builder->where('owner_user_id', (int) $filters['owner_user_id']);
        }
        if (!empty($filters['territory']) && $this->model->db()->fieldExists('territory', 'crm_campaigns')) {
            $builder->where('territory', $filters['territory']);
        }
        if (!empty($filters['product']) && $this->model->db()->fieldExists('product_group', 'crm_campaigns')) {
            $builder->like('product_group', $filters['product']);
        }
        if (!empty($filters['date_from'])) {
            $builder->groupStart()
                ->where('start_date >=', $filters['date_from'])
                ->orWhere('created_at >=', $filters['date_from'] . ' 00:00:00')
                ->groupEnd();
        }
        if (!empty($filters['date_to'])) {
            $builder->groupStart()
                ->where('end_date <=', $filters['date_to'])
                ->orWhere('created_at <=', $filters['date_to'] . ' 23:59:59')
                ->groupEnd();
        }
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('name', $q)
                ->orLike('campaign_no', $q)
                ->orLike('channel', $q)
                ->groupEnd();
        }

        $sort = strtolower((string) ($filters['sort'] ?? 'id'));
        $dir = strtolower((string) ($filters['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
        $sortMap = array(
            'id' => 'id', 'name' => 'name', 'status' => 'status', 'start' => 'start_date',
            'budget' => 'budget', 'created' => 'created_at',
        );
        $builder->orderBy($sortMap[$sort] ?? 'id', $dir);

        $page = max(1, (int) ($filters['page'] ?? 1));
        $per = max(1, min(200, (int) ($filters['per_page'] ?? 50)));
        $total = (clone $builder)->countAllResults(false);
        $builder->limit($per, ($page - 1) * $per);
        $rows = $builder->get()->getResultArray();

        $analytics = new CrmCampaignAnalyticsService();
        $items = array();
        foreach ($rows as $row) {
            $items[] = $analytics->enrichListRow($context, $row);
        }
        return array('items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $per);
    }

    public function get(array $context, $id): array
    {
        $this->assertCampaignSchema();
        $row = $this->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        return (new CrmCampaignAnalyticsService())->summary($context, (int) $row['id']);
    }

    public function create(array $context, array $payload): array
    {
        $this->assertCampaignSchema();
        $data = $this->normalizePayload($context, $payload, true);
        $status = (string) ($data['status'] ?? 'Draft');
        if (!in_array($status, $this->statuses, true)) {
            $status = 'Draft';
        }
        $data['status'] = $status;
        $this->assertDates($data);

        if (empty($data['campaign_no'])) {
            $data['campaign_no'] = $this->model->nextNumber($context, 'CRM_CMP', 'CMP-');
        }
        $data = $this->applyWorkflow($data, $payload, array());
        $createCtx = $context;
        $createCtx['_ownership_payload'] = $payload;
        $id = $this->model->insertRow($createCtx, $this->onlyExisting($data));
        $this->timeline->add($context, 'campaign', $id, 'created', 'Campaign created · ' . ($data['name'] ?? ''));
        return $this->get($context, $id);
    }

    public function update(array $context, $id, array $payload): array
    {
        $this->assertCampaignSchema();
        $row = $this->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        $status = (string) ($row['status'] ?? 'Draft');
        if ($status === 'Cancelled') {
            throw new \InvalidArgumentException('Cancelled campaigns cannot be edited. Reopen is not supported in this phase.');
        }
        if ($status === 'Completed') {
            // Allow non-status field edits only (notes/spend), not reactivation via update
            unset($payload['status']);
        }
        $data = $this->normalizePayload($context, $payload, false);
        unset($data['status'], $data['campaign_no']);
        $data = $this->applyWorkflow($data, $payload, $row);
        $merged = array_merge($row, $data);
        $this->assertDates($merged);
        $this->model->updateRow($context, (int) $row['id'], $this->onlyExisting($data));
        $this->timeline->add($context, 'campaign', (int) $row['id'], 'updated', 'Campaign updated');
        return $this->get($context, (int) $row['id']);
    }

    public function setStatus(array $context, $id, string $toStatus, array $payload = array()): array
    {
        $row = $this->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        $from = (string) ($row['status'] ?? 'Draft');
        $toStatus = $this->normalizeStatus($toStatus);
        if ($from === $toStatus) {
            return $this->get($context, (int) $row['id']);
        }
        $allowed = $this->transitions[$from] ?? array();
        if (!in_array($toStatus, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid status transition: ' . $from . ' → ' . $toStatus);
        }
        if (in_array($toStatus, array('Scheduled', 'Active'), true)) {
            $start = $payload['start_date'] ?? $row['start_date'] ?? null;
            if (!$start) {
                throw new \InvalidArgumentException('Start date is required for Scheduled/Active campaigns.');
            }
        }
        $update = array('status' => $toStatus);
        if (!empty($payload['start_date'])) {
            $update['start_date'] = $this->dateOrNull($payload['start_date']);
        }
        if (!empty($payload['end_date'])) {
            $update['end_date'] = $this->dateOrNull($payload['end_date']);
        }
        $this->model->updateRow($context, (int) $row['id'], $update);
        $this->timeline->add($context, 'campaign', (int) $row['id'], 'status', 'Status ' . $from . ' → ' . $toStatus);
        return $this->get($context, (int) $row['id']);
    }

    public function cloneCampaign(array $context, $id, array $payload = array()): array
    {
        $row = $this->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        $copy = $row;
        unset($copy['id'], $copy['created_at'], $copy['updated_at'], $copy['deleted_at']);
        $copy['name'] = trim((string) ($payload['name'] ?? ($row['name'] . ' (Copy)')));
        $copy['campaign_no'] = $this->model->nextNumber($context, 'CRM_CMP', 'CMP-');
        $copy['status'] = 'Draft';
        unset($copy['scheduled_at']);
        if (!empty($copy['meta_json'])) {
            $meta = json_decode((string) $copy['meta_json'], true);
            if (is_array($meta)) {
                unset($meta['last_error']);
                $copy['meta_json'] = json_encode($meta);
            }
        }
        $copy['leads_count'] = 0;
        $copy['qualified_count'] = 0;
        $copy['opportunities_count'] = 0;
        $copy['won_count'] = 0;
        $copy['revenue'] = 0;
        $copy['roi_pct'] = null;
        // Clone is an independent create under the current Factor launch context.
        // Do not silently keep another branch's ownership when cloning under All Branches / another branch.
        unset($copy['factor_brand_id'], $copy['factor_branch_id']);
        $createCtx = $context;
        $createCtx['_ownership_payload'] = $payload;
        $newId = $this->model->insertRow($createCtx, $this->onlyExisting($copy));
        $this->timeline->add($context, 'campaign', $newId, 'cloned', 'Cloned from ' . ($row['campaign_no'] ?? $row['id']));
        return $this->get($context, $newId);
    }

    /**
     * @param int|string $id
     */
    public function resolve(array $context, $id): ?array
    {
        $raw = trim((string) $id);
        if ($raw === '') {
            return null;
        }
        if (is_numeric($raw) && strpos($raw, '-') === false) {
            return $this->model->findById($context, (int) $raw);
        }
        $b = $this->model->db()->table('crm_campaigns');
        $this->model->applyTenant($b, $context);
        $b->where('deleted_at IS NULL', null, false);
        $b->groupStart()->where('campaign_no', $raw)->orWhere('name', $raw)->groupEnd();
        $row = $b->get()->getRowArray();
        return $row ?: null;
    }

    public function assertAttributable(array $context, int $campaignId): array
    {
        $row = $this->model->findById($context, $campaignId);
        if (!$row || !empty($row['deleted_at'])) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        $st = (string) ($row['status'] ?? '');
        if ($st === 'Cancelled') {
            throw new \InvalidArgumentException('Cancelled campaigns cannot receive new lead attribution.');
        }
        return $row;
    }

    protected function normalizePayload(array $context, array $payload, bool $creating): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($creating && $name === '') {
            throw new \InvalidArgumentException('Campaign name is required.');
        }
        $budget = (float) ($payload['budget'] ?? 0);
        $spend = (float) ($payload['actual_spend'] ?? $payload['spend'] ?? 0);
        if ($budget < 0 || $spend < 0) {
            throw new \InvalidArgumentException('Budget and actual spend must be >= 0.');
        }
        $data = array(
            'name' => $name !== '' ? $name : null,
            'campaign_no' => trim((string) ($payload['campaign_no'] ?? $payload['code'] ?? '')),
            'campaign_type' => trim((string) ($payload['campaign_type'] ?? $payload['type'] ?? '')),
            'channel' => trim((string) ($payload['channel'] ?? '')),
            'owner_user_id' => (int) ($payload['owner_user_id'] ?? $this->model->userId($context)) ?: null,
            'owner_name' => trim((string) ($payload['owner_name'] ?? $payload['owner'] ?? ($context['display_name'] ?? ''))),
            'status' => $this->normalizeStatus((string) ($payload['status'] ?? 'Draft')),
            'start_date' => $this->dateOrNull($payload['start_date'] ?? $payload['start'] ?? null),
            'end_date' => $this->dateOrNull($payload['end_date'] ?? $payload['end'] ?? null),
            'budget' => $budget,
            'actual_spend' => $spend,
            'currency' => trim((string) ($payload['currency'] ?? 'INR')) ?: 'INR',
            'target_audience' => trim((string) ($payload['target_audience'] ?? '')),
            'target_industry' => trim((string) ($payload['target_industry'] ?? '')),
            'territory' => trim((string) ($payload['territory'] ?? '')),
            'product_group' => trim((string) ($payload['product_group'] ?? $payload['product'] ?? '')),
            'description' => trim((string) ($payload['description'] ?? '')),
            'utm_source' => trim((string) ($payload['utm_source'] ?? '')),
            'utm_medium' => trim((string) ($payload['utm_medium'] ?? '')),
            'utm_campaign' => trim((string) ($payload['utm_campaign'] ?? '')),
            'external_ref' => trim((string) ($payload['external_ref'] ?? '')),
            'notes' => trim((string) ($payload['notes'] ?? '')),
        );
        if (!$creating) {
            $data = array_filter($data, function ($v, $k) use ($payload) {
                if ($k === 'name' && ($v === null || $v === '')) {
                    return false;
                }
                // Keep numeric zeros
                if (in_array($k, array('budget', 'actual_spend'), true) && array_key_exists($k, $payload)) {
                    return true;
                }
                if ($v === null || $v === '') {
                    return array_key_exists($k, $payload);
                }
                return true;
            }, ARRAY_FILTER_USE_BOTH);
        }
        return $data;
    }

    protected function assertDates(array $data): void
    {
        $start = $data['start_date'] ?? null;
        $end = $data['end_date'] ?? null;
        $status = (string) ($data['status'] ?? '');
        if (in_array($status, array('Scheduled', 'Active'), true) && !$start) {
            throw new \InvalidArgumentException('Start date is required when status is Scheduled or Active.');
        }
        if ($start && $end && strtotime((string) $end) < strtotime((string) $start)) {
            throw new \InvalidArgumentException('End date cannot be before start date.');
        }
    }

    protected function normalizeStatus(string $status): string
    {
        $map = array(
            'draft' => 'Draft', 'scheduled' => 'Scheduled', 'active' => 'Active',
            'running' => 'Active', 'paused' => 'Paused', 'pause' => 'Paused',
            'completed' => 'Completed', 'complete' => 'Completed',
            'failed' => 'Failed', 'cancelled' => 'Cancelled', 'canceled' => 'Cancelled',
            'cancel' => 'Cancelled',
        );
        $key = strtolower(trim($status));
        if (isset($map[$key])) {
            return $map[$key];
        }
        foreach ($this->statuses as $s) {
            if (strcasecmp($s, $status) === 0) {
                return $s;
            }
        }
        throw new \InvalidArgumentException('Invalid campaign status: ' . $status);
    }

    protected function onlyExisting(array $data): array
    {
        $out = array();
        foreach ($data as $k => $v) {
            if ($v === null) {
                continue;
            }
            if ($this->model->db()->fieldExists($k, 'crm_campaigns')) {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    public function deleteCampaign(array $context, $id): array
    {
        $row = $this->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        if ((string) ($row['status'] ?? '') !== 'Draft') {
            throw new \InvalidArgumentException('Only draft campaigns can be deleted.');
        }
        $this->model->updateRow($context, (int) $row['id'], array('deleted_at' => date('Y-m-d H:i:s')));
        return array('id' => (int) $row['id'], 'deleted' => true);
    }

    protected function applyWorkflow(array $data, array $payload, array $existing): array
    {
        if (isset($payload['workflow']) && is_array($payload['workflow'])) {
            $old = array();
            if (!empty($existing['meta_json'])) {
                $decoded = json_decode((string) $existing['meta_json'], true);
                if (is_array($decoded)) {
                    $old = $decoded;
                }
            }
            foreach ($payload['workflow'] as $key => $value) {
                $old[$key] = $value;
            }
            $data['meta_json'] = json_encode($old);
            if (!empty($old['audience']) && is_array($old['audience'])) {
                $data['target_audience'] = $this->audienceLabel($old['audience']);
            }
        }
        if (array_key_exists('scheduled_at', $payload)) {
            $when = $this->dateTimeOrNull($payload['scheduled_at']);
            if ($when !== null) {
                $data['scheduled_at'] = $when;
            }
        }
        return $data;
    }

    protected function audienceLabel(array $audience): string
    {
        $labels = array(
            'all_contacts' => 'All Contacts',
            'leads' => 'Leads',
            'customers' => 'Customers',
            'opportunities' => 'Opportunities',
            'segment' => 'Saved Segment',
            'manual' => 'Manual Selection',
            'filters' => 'Custom Filters',
        );
        $source = (string) ($audience['source'] ?? '');
        $label = $labels[$source] ?? ($source !== '' ? $source : 'Audience');
        $conditions = isset($audience['conditions']) && is_array($audience['conditions']) ? $audience['conditions'] : array();
        if (count($conditions) > 0 && $source !== 'segment') {
            $label .= ' · ' . count($conditions) . ' filter' . (count($conditions) === 1 ? '' : 's');
        }
        return $label;
    }

    protected function dateTimeOrNull($value): ?string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        $ts = strtotime($v);
        return $ts ? date('Y-m-d H:i:s', $ts) : null;
    }

    protected function dateOrNull($value): ?string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        $ts = strtotime($v);
        return $ts ? date('Y-m-d', $ts) : null;
    }
}
