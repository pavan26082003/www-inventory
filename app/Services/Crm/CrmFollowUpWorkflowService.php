<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesAccessService;
use App\Services\Sales\SalesActivityService;
use App\Services\Sales\SalesAuditService;

/**
 * Follow-ups on top of sales_activities (+ sales_follow_ups write path).
 */
class CrmFollowUpWorkflowService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesActivityService */
    protected $activities;
    /** @var SalesAccessService */
    protected $access;
    /** @var SalesAuditService */
    protected $audit;
    /** @var CrmTimelineService */
    protected $timeline;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmRelationshipWorkflowSchema();
        $this->model = new SalesBaseModel();
        $this->activities = new SalesActivityService();
        $this->access = new SalesAccessService();
        $this->audit = new SalesAuditService($this->model);
        $this->timeline = new CrmTimelineService();
    }

    public function create(array $context, array $payload): array
    {
        $payload['type'] = $payload['type'] ?? ($payload['followup_type'] ?? 'follow_up');
        if (empty($payload['when']) && (!empty($payload['followup_date']) || !empty($payload['follow_up_date']))) {
            $date = (string) ($payload['followup_date'] ?? $payload['follow_up_date']);
            $time = (string) ($payload['followup_time'] ?? ($payload['follow_up_time'] ?? '09:00'));
            $payload['when'] = trim($date . ' ' . $time);
        }
        $dto = $this->activities->create($context, $payload);
        $this->patchExtras((int) ($dto['numeric_id'] ?? 0), $payload);
        $related = $this->relatedFromPayload($payload);
        if ($related) {
            $this->timeline->add(
                $context,
                $related['timeline_type'],
                $related['id'],
                'followup_scheduled',
                'Follow-up scheduled: ' . (string) ($payload['subject'] ?? $dto['subject'] ?? ''),
                array('activity_id' => (int) ($dto['numeric_id'] ?? 0))
            );
        }
        return $this->decorate($this->findRow((int) ($dto['numeric_id'] ?? 0)) ?: $dto);
    }

    public function complete(array $context, int $id, array $payload): array
    {
        $this->access->assertCan($context, 'activities.create');
        $completed = $this->activities->complete($context, $id, $payload);
        $this->patchExtras($id, $payload);
        $row = $this->findRow($id);
        $related = $this->relatedFromRow($row ?: array());
        if ($related) {
            $this->timeline->add(
                $context,
                $related['timeline_type'],
                $related['id'],
                'followup_completed',
                'Follow-up completed',
                array('outcome' => (string) ($payload['outcome'] ?? ''), 'activity_id' => $id)
            );
        }
        $this->audit->log($context, 'activity', $id, 'complete', null, $payload);
        $next = null;
        if (!empty($payload['schedule_next']) || !empty($payload['next_date']) || !empty($payload['next_follow_up_date'])) {
            $nextPayload = $payload;
            $nextPayload['subject'] = trim((string) ($payload['next_subject'] ?? ('Follow-up: ' . ($payload['next_action'] ?? 'Next step'))));
            $nextDate = (string) ($payload['next_date'] ?? ($payload['next_follow_up_date'] ?? ''));
            $nextTime = (string) ($payload['next_time'] ?? ($payload['next_follow_up_time'] ?? '09:00'));
            if ($nextDate !== '') {
                $nextPayload['when'] = trim($nextDate . ' ' . $nextTime);
                $nextPayload['status'] = 'Scheduled';
                $nextPayload['type'] = $payload['next_type'] ?? ($payload['type'] ?? 'follow_up');
                if ($row) {
                    $nextPayload['related_entity_type'] = $row['related_entity_type'] ?? '';
                    $nextPayload['related_entity_id'] = $row['related_entity_id'] ?? 0;
                }
                unset($nextPayload['schedule_next'], $nextPayload['outcome']);
                $next = $this->create($context, $nextPayload);
            }
        }
        return array(
            'completed' => $this->decorate($row ?: $completed),
            'next' => $next,
        );
    }

    public function reschedule(array $context, int $id, array $payload): array
    {
        $this->access->assertCan($context, 'activities.create');
        $row = $this->findRow($id);
        if (!$row) {
            throw new \InvalidArgumentException('Follow-up not found.');
        }
        $old = (string) ($row['due_at'] ?? ($row['start_at'] ?? ''));
        $date = (string) ($payload['followup_date'] ?? ($payload['date'] ?? ''));
        $time = (string) ($payload['followup_time'] ?? ($payload['time'] ?? '09:00'));
        if ($date === '') {
            throw new \InvalidArgumentException('New follow-up date is required.');
        }
        $when = trim($date . ' ' . $time);
        $now = date('Y-m-d H:i:s');
        $update = array(
            'due_at' => $when,
            'start_at' => $when,
            'status' => 'Scheduled',
            'updated_at' => $now,
        );
        $this->model->db()->table('sales_activities')->where('id', $id)->update($this->onlyExisting('sales_activities', $update));
        if ($this->model->tableExists('crm_activity_reschedules')) {
            $this->model->db()->table('crm_activity_reschedules')->insert(array(
                'company_id' => max(1, $this->model->companyId($context)),
                'brand_id' => max(1, $this->model->brandId($context)),
                'activity_id' => $id,
                'old_due_at' => $old ?: null,
                'new_due_at' => $when,
                'changed_by' => (int) ($context['user_id'] ?? 0),
                'changed_at' => $now,
                'notes' => trim((string) ($payload['notes'] ?? '')),
            ));
        }
        $related = $this->relatedFromRow($row);
        if ($related) {
            $this->timeline->add(
                $context,
                $related['timeline_type'],
                $related['id'],
                'followup_rescheduled',
                'Follow-up rescheduled from ' . $old . ' to ' . $when,
                array('old_due_at' => $old, 'new_due_at' => $when)
            );
        }
        $this->audit->log($context, 'activity', $id, 'reschedule', array('due_at' => $old), array('due_at' => $when));
        return $this->decorate($this->findRow($id) ?: $row);
    }

    public function buckets(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'activities.view');
        $userId = (int) ($filters['user_id'] ?? 0);
        $manager = $this->access->isCrmManager($context);
        if (!$manager) {
            $userId = (int) ($context['user_id'] ?? 0);
        }
        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');
        $rows = $this->queryActivities($context, $userId);
        $ownerIds = array();
        $relatedIds = array('lead' => array(), 'account' => array(), 'deal' => array(), 'crm_opportunity' => array());
        foreach ($rows as $row) {
            $ownerIds[] = (int) ($row['owner_user_id'] ?? 0);
            $bucket = $this->relatedBucket((string) ($row['related_entity_type'] ?? ''));
            $relatedId = (int) ($row['related_entity_id'] ?? 0);
            if ($bucket !== '' && $relatedId > 0) {
                $relatedIds[$bucket][] = $relatedId;
            }
        }
        $relatedOwners = $this->loadRelatedOwners($relatedIds);
        $owners = $this->model->personLabels(array_merge($ownerIds, array_values($relatedOwners)));
        $related = $this->loadRelatedLabels($relatedIds);
        $out = array(
            'today' => array(),
            'overdue' => array(),
            'upcoming' => array(),
            'completed' => array(),
            'completed_today' => array(),
        );
        foreach ($rows as $row) {
            $dto = $this->decorate($row);
            $bucketKey = $this->relatedBucket((string) ($row['related_entity_type'] ?? ''));
            $relatedId = (int) ($row['related_entity_id'] ?? 0);
            $labelKey = $bucketKey . ':' . $relatedId;
            $follow = $this->followerFromOwners(
                (int) ($relatedOwners[$labelKey] ?? 0),
                (int) ($dto['owner_user_id'] ?? 0),
                $owners
            );
            $dto['follower_user_id'] = $follow['follower_user_id'];
            $dto['follower'] = $follow['follower'];
            $dto['owner_name'] = $follow['follower'];
            if ($relatedId > 0 && isset($related[$labelKey]) && $related[$labelKey] !== '') {
                $dto['related_label'] = $related[$labelKey];
            }
            $status = strtolower((string) ($row['status'] ?? ''));
            $due = (string) ($row['due_at'] ?? ($row['start_at'] ?? ''));
            $dueDay = $due !== '' ? substr($due, 0, 10) : '';
            $done = in_array($status, array('completed', 'cancelled'), true);
            if ($done) {
                $out['completed'][] = $dto;
                $completedAt = substr((string) ($row['completed_at'] ?? ''), 0, 10);
                if ($completedAt === $today) {
                    $out['completed_today'][] = $dto;
                }
                continue;
            }
            if ($due !== '' && $due < $now) {
                $dto['display_status'] = 'Overdue';
                $out['overdue'][] = $dto;
            } elseif ($dueDay === $today) {
                $dto['display_status'] = 'Due Today';
                $out['today'][] = $dto;
            } else {
                $dto['display_status'] = 'Scheduled';
                $out['upcoming'][] = $dto;
            }
        }
        return $out;
    }

    protected function queryActivities(array $context, int $userId): array
    {
        if (!$this->model->tableExists('sales_activities')) {
            return array();
        }
        $b = $this->model->db()->table('sales_activities');
        $this->model->applyTenant($b, $context);
        if ($userId > 0) {
            $b->groupStart()->where('owner_user_id', $userId)->orWhere('created_by', $userId)->groupEnd();
        }
        $b->orderBy('due_at', 'ASC')->limit(400);
        return $b->get()->getResultArray();
    }

    protected function decorate(array $row): array
    {
        $status = (string) ($row['status'] ?? 'Scheduled');
        $due = (string) ($row['due_at'] ?? ($row['start_at'] ?? ($row['when'] ?? '')));
        $display = $status;
        if (!in_array(strtolower($status), array('completed', 'cancelled'), true) && $due !== '') {
            if ($due < date('Y-m-d H:i:s')) {
                $display = 'Overdue';
            } elseif (substr($due, 0, 10) === date('Y-m-d')) {
                $display = 'Due Today';
            } else {
                $display = 'Scheduled';
            }
        }
        $follow = $this->followerFromOwners(0, (int) ($row['owner_user_id'] ?? 0));
        return array(
            'numeric_id' => (int) ($row['id'] ?? ($row['numeric_id'] ?? 0)),
            'id' => (string) ($row['activity_no'] ?? ($row['id'] ?? '')),
            'type' => (string) ($row['type'] ?? ($row['type_key'] ?? '')),
            'subject' => (string) ($row['subject'] ?? ($row['name'] ?? '')),
            'status' => $status,
            'display_status' => $display,
            'priority' => (string) ($row['priority'] ?? 'Medium'),
            'due_at' => $due,
            'when' => $due,
            'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
            'owner_name' => $follow['follower'],
            'follower_user_id' => $follow['follower_user_id'],
            'follower' => $follow['follower'],
            'related_entity_type' => (string) ($row['related_entity_type'] ?? ''),
            'related_entity_id' => (int) ($row['related_entity_id'] ?? 0),
            'related_label' => trim((string) ($row['related_entity_type'] ?? 'Record') . ((int) ($row['related_entity_id'] ?? 0) > 0 ? (' #' . (int) $row['related_entity_id']) : '')),
            'outcome' => (string) ($row['outcome'] ?? ''),
            'customer_response' => (string) ($row['customer_response'] ?? ''),
            'objection' => (string) ($row['objection'] ?? ''),
            'next_action' => (string) ($row['next_action'] ?? ''),
            'notes' => (string) ($row['notes'] ?? ($row['description'] ?? '')),
        );
    }

    protected function patchExtras(int $id, array $payload): void
    {
        if ($id <= 0) {
            return;
        }
        $extra = array();
        foreach (array('customer_response', 'objection', 'next_action', 'expected_purchase_date') as $col) {
            if (isset($payload[$col]) && $payload[$col] !== '') {
                $extra[$col] = $payload[$col];
            }
        }
        if (!$extra) {
            return;
        }
        $this->model->db()->table('sales_activities')->where('id', $id)->update($this->onlyExisting('sales_activities', $extra));
    }

    protected function findRow(int $id): ?array
    {
        if ($id <= 0 || !$this->model->tableExists('sales_activities')) {
            return null;
        }
        $row = $this->model->db()->table('sales_activities')->where('id', $id)->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * Owners and administrators monitor work. They are not the person following up.
     *
     * @param array<int,string> $names
     * @return array{follower_user_id:int,follower:string}
     */
    protected function followerFromOwners(int $recordOwner, int $activityOwner, array $names = array()): array
    {
        $monitors = array_flip($this->monitorUserIds());
        $id = 0;
        if ($recordOwner > 0 && !isset($monitors[$recordOwner])) {
            $id = $recordOwner;
        } elseif ($activityOwner > 0 && !isset($monitors[$activityOwner])) {
            $id = $activityOwner;
        }
        if ($id <= 0) {
            return array('follower_user_id' => 0, 'follower' => 'Unassigned');
        }
        $label = $names[$id] ?? $this->model->personLabel($id);
        return array('follower_user_id' => $id, 'follower' => $label);
    }

    protected function monitorUserIds(): array
    {
        static $ids = null;
        if ($ids !== null) {
            return $ids;
        }
        $ids = array();
        try {
            if (!$this->model->tableExists('sales_user_roles') || !$this->model->tableExists('sales_roles')) {
                return $ids;
            }
            $rows = $this->model->db()->table('sales_user_roles')
                ->select('sales_user_roles.user_id')
                ->join('sales_roles', 'sales_roles.code = sales_user_roles.role_key')
                ->where('sales_user_roles.status', 'active')
                ->whereIn('sales_roles.code', array('sales_administrator', 'owner', 'admin', 'erp_owner'))
                ->get()->getResultArray();
            foreach ($rows as $row) {
                $ids[] = (int) ($row['user_id'] ?? 0);
            }
        } catch (\Throwable $e) {
            $ids = array();
        }
        $ids = array_values(array_unique(array_filter($ids)));
        return $ids;
    }

    protected function loadRelatedOwners(array $grouped): array
    {
        $tables = array(
            'lead' => 'sales_leads',
            'account' => 'sales_accounts',
            'deal' => 'sales_deals',
            'crm_opportunity' => 'crm_opportunities',
        );
        $out = array();
        foreach ($tables as $bucket => $table) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $grouped[$bucket] ?? array()))));
            if (!$ids || !$this->model->tableExists($table)) {
                continue;
            }
            try {
                if (!$this->model->db()->fieldExists('owner_user_id', $table)) {
                    continue;
                }
            } catch (\Throwable $e) {
                continue;
            }
            $rows = $this->model->db()->table($table)->select('id, owner_user_id')->whereIn('id', $ids)->get()->getResultArray();
            foreach ($rows as $row) {
                $out[$bucket . ':' . (int) $row['id']] = (int) ($row['owner_user_id'] ?? 0);
            }
        }
        return $out;
    }

    protected function relatedBucket(string $type): string
    {
        $type = strtolower(trim($type));
        $map = array(
            'lead' => 'lead',
            'sales_lead' => 'lead',
            'account' => 'account',
            'customer' => 'account',
            'company' => 'account',
            'deal' => 'deal',
            'opportunity' => 'deal',
            'sales_deal' => 'deal',
            'crm_opportunity' => 'crm_opportunity',
        );
        return isset($map[$type]) ? $map[$type] : '';
    }

    protected function loadRelatedLabels(array $grouped): array
    {
        $specs = array(
            'lead' => array('sales_leads', array('company_name', 'name', 'lead_no')),
            'account' => array('sales_accounts', array('name', 'account_no')),
            'deal' => array('sales_deals', array('name', 'title', 'deal_no')),
            'crm_opportunity' => array('crm_opportunities', array('name', 'title', 'opportunity_no')),
        );
        $out = array();
        foreach ($specs as $bucket => $spec) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $grouped[$bucket] ?? array()))));
            if (!$ids || !$this->model->tableExists($spec[0])) {
                continue;
            }
            $cols = array('id');
            foreach ($spec[1] as $col) {
                try {
                    if ($this->model->db()->fieldExists($col, $spec[0])) {
                        $cols[] = $col;
                    }
                } catch (\Throwable $e) {
                }
            }
            $rows = $this->model->db()->table($spec[0])->select(implode(',', $cols))->whereIn('id', $ids)->get()->getResultArray();
            foreach ($rows as $row) {
                $label = '';
                foreach ($spec[1] as $col) {
                    $value = trim((string) ($row[$col] ?? ''));
                    if ($value !== '') {
                        $label = $value;
                        break;
                    }
                }
                $out[$bucket . ':' . (int) $row['id']] = $label !== '' ? $label : ('#' . (int) $row['id']);
            }
        }
        return $out;
    }

    protected function relatedFromPayload(array $payload): ?array
    {
        $type = strtolower((string) ($payload['related_entity_type'] ?? ($payload['related_type'] ?? '')));
        $id = (int) ($payload['related_entity_id'] ?? ($payload['related_id'] ?? 0));
        if ($id <= 0) {
            return null;
        }
        $map = array('lead' => 'lead', 'account' => 'account', 'customer' => 'account', 'crm_opportunity' => 'opportunity', 'opportunity' => 'opportunity', 'contact' => 'account');
        if (!isset($map[$type])) {
            return null;
        }
        return array('timeline_type' => $map[$type], 'id' => $id);
    }

    protected function relatedFromRow(array $row): ?array
    {
        return $this->relatedFromPayload($row);
    }

    protected function onlyExisting(string $table, array $row): array
    {
        $out = array();
        foreach ($row as $key => $value) {
            try {
                if ($this->model->db()->fieldExists($key, $table)) {
                    $out[$key] = $value;
                }
            } catch (\Throwable $e) {
            }
        }
        return $out;
    }
}
