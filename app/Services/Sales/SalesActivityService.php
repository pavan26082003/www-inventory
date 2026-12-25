<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Calls, emails, meetings, follow-ups, tasks and notes.
 * PHP 7.4 compatible.
 */
class SalesActivityService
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
        $this->access->assertCan($context, 'activities.view');
        if (!$this->model->tableExists('sales_activities')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_activities');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);

        if (!empty($filters['type']) && $filters['type'] !== 'all') {
            $builder->where('type', $this->normalizeType($filters['type']));
        }
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $builder->where('status', $filters['status']);
        }

        $related = $this->resolveRelated($context, $filters);
        if ($related) {
            $builder->where('related_entity_type', $related['type']);
            $builder->where('related_entity_id', $related['id']);
        } elseif (!empty($filters['related_type'])) {
            $builder->where('related_entity_type', $this->normalizeRelatedType($filters['related_type']));
        }

        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $page['items'] = array_map(array($this, 'toDto'), $page['items']);
        return $page;
    }

    public function get(array $context, $id): array
    {
        $this->access->assertCan($context, 'activities.view');
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Activity not found.');
        }
        return $this->toDto($row);
    }

    /**
     * Log or schedule a call, email, meeting, follow-up or task.
     */
    public function create(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'activities.create');
        if (!$this->model->tableExists('sales_activities')) {
            throw new \RuntimeException('Activities table is not installed.');
        }

        $type = $this->normalizeType($payload['type'] ?? 'task');
        $related = $this->resolveRelated($context, $payload);
        if (!$related) {
            throw new \InvalidArgumentException('Save this opportunity or inquiry in Sales first, then log the call, email or meeting against it.');
        }

        $subject = trim((string) ($payload['subject'] ?? $payload['title'] ?? $payload['name'] ?? ''));
        if ($subject === '') {
            $subject = $this->defaultSubject($type, $related, $payload);
        }

        $now = date('Y-m-d H:i:s');
        $when = $this->dateTimeOrNull($payload['when'] ?? ($payload['due'] ?? ($payload['start_at'] ?? ($payload['scheduled_at'] ?? null))));
        $immediate = in_array($type, array('call', 'email', 'note'), true) && empty($payload['when']) && empty($payload['due']);
        if ($immediate) {
            $when = $now;
        }
        $status = trim((string) ($payload['status'] ?? ''));
        if ($status === '') {
            $status = $immediate ? 'Completed' : 'Scheduled';
        }

        $notes = trim((string) ($payload['notes'] ?? ($payload['description'] ?? ($payload['body'] ?? ''))));
        $outcome = trim((string) ($payload['outcome'] ?? ''));
        $priority = trim((string) ($payload['priority'] ?? 'Medium'));
        if ($priority === '') {
            $priority = 'Medium';
        }

        $row = array(
            'activity_no' => $this->model->nextNumber($context, 'ACT', 'ACT-'),
            'type' => $type,
            'subject' => $subject,
            'description' => $notes,
            'notes' => $notes,
            'related_entity_type' => $related['type'],
            'related_entity_id' => $related['id'],
            'owner_user_id' => $this->model->userId($context),
            'start_at' => $when,
            'due_at' => $when,
            'duration_minutes' => (int) ($payload['duration'] ?? $payload['duration_minutes'] ?? 0) ?: null,
            'priority' => $priority,
            'status' => $status,
            'outcome' => $outcome !== '' ? $outcome : null,
            'outcome_notes' => $notes !== '' ? $notes : null,
            'location' => trim((string) ($payload['location'] ?? ($payload['to'] ?? ''))),
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'created_by' => $this->model->userId($context),
            'created_at' => $now,
        );
        if ($status === 'Completed') {
            $row['completed_at'] = $now;
            $row['completed_by'] = $this->model->userId($context);
        }
        $stampOpts = array('payload' => $payload);
        if (!empty($related['row']) && is_array($related['row'])) {
            $stampOpts['parent'] = $related['row'];
        }
        $row = $this->model->stampFactorScope($row, $context, 'sales_activities', $stampOpts);
        $row = $this->onlyExisting('sales_activities', $row);

        $db = $this->model->db();
        $db->transStart();
        try {
            $db->table('sales_activities')->insert($row);
            $id = (int) $db->insertID();

            $this->writeNote($context, $related, $type, $subject, $notes);
            $this->writeFollowUp($context, $related, $type, $when, $notes, $outcome, $status);
            $this->touchRelated($context, $related, $when, $type, $status);

            $this->audit->log($context, 'activity', $id, 'create', null, $row);
            $this->appendCrmTimeline($context, $related, $type, $subject);

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Activity create transaction failed.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        $saved = $this->find($context, $id);
        $dto = $saved ? $this->toDto($saved) : array('numeric_id' => $id, 'id' => $row['activity_no']);
        try {
            if (($related['type'] ?? '') === 'lead') {
                (new \App\Services\Crm\CrmSlaService())->resolveFirstResponse($context, (int) $related['id']);
            }
            if (in_array(($related['type'] ?? ''), array('lead', 'crm_opportunity'), true)) {
                (new \App\Services\Crm\CrmAutomationEngine())->dispatch(
                    $context,
                    $status === 'Completed' ? 'activity_completed' : 'activity_created',
                    $related['type'] === 'crm_opportunity' ? 'opportunity' : 'lead',
                    (int) $related['id'],
                    array('id' => (int) $related['id'], 'activity' => $dto),
                    array()
                );
            }
        } catch (\Throwable $e) {
        }
        return $dto;
    }

    public function complete(array $context, int $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'activities.create');
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Activity not found.');
        }
        $now = date('Y-m-d H:i:s');
        $update = array(
            'status' => 'Completed',
            'completed_at' => $now,
            'completed_by' => $this->model->userId($context),
            'outcome' => trim((string) ($payload['outcome'] ?? ($row['outcome'] ?? ''))),
            'outcome_notes' => trim((string) ($payload['notes'] ?? ($row['outcome_notes'] ?? ''))),
        );
        $this->model->db()->table('sales_activities')->where('id', $id)->update($this->onlyExisting('sales_activities', $update));
        return $this->get($context, $id);
    }

    public function listNotes(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'activities.view');
        if (!$this->model->tableExists('sales_notes')) {
            return array('items' => array(), 'total' => 0);
        }
        $related = $this->resolveRelated($context, $filters);
        $builder = $this->model->db()->table('sales_notes');
        $this->model->applyTenant($builder, $context);
        if ($related) {
            $builder->where('entity_type', $related['type']);
            $builder->where('entity_id', $related['id']);
        }
        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $items = array();
        foreach ($page['items'] as $row) {
            $items[] = array(
                'numeric_id' => (int) $row['id'],
                'title' => (string) ($row['title'] ?? ''),
                'body' => (string) ($row['body'] ?? ''),
                'note_type' => (string) ($row['note_type'] ?? 'general'),
                'at' => (string) ($row['created_at'] ?? ''),
            );
        }
        $page['items'] = $items;
        return $page;
    }

    public function createNote(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'activities.create');
        $related = $this->resolveRelated($context, $payload);
        if (!$related) {
            throw new \InvalidArgumentException('Link the note to an opportunity, inquiry or customer.');
        }
        $body = trim((string) ($payload['body'] ?? ($payload['notes'] ?? ($payload['note'] ?? ''))));
        if ($body === '') {
            throw new \InvalidArgumentException('Note text is required.');
        }
        $title = trim((string) ($payload['title'] ?? 'Note'));
        $this->writeNote($context, $related, 'note', $title, $body);
        return array('title' => $title, 'body' => $body, 'at' => date('Y-m-d H:i:s'));
    }

    public function find(array $context, $id): ?array
    {
        if (!$this->model->tableExists('sales_activities')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_activities');
        $this->model->applyTenant($builder, $context);
        if (is_numeric($id) && strpos((string) $id, '-') === false) {
            $builder->where('id', (int) $id);
        } else {
            $builder->groupStart()->where('activity_no', (string) $id)->orWhere('id', (int) $id)->groupEnd();
        }
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    public function toDto(array $row): array
    {
        $type = $this->typeLabel((string) ($row['type'] ?? 'task'));
        $relatedNo = $this->relatedDisplayNo((string) ($row['related_entity_type'] ?? ''), (int) ($row['related_entity_id'] ?? 0));
        $when = (string) ($row['start_at'] ?? ($row['due_at'] ?? $row['created_at'] ?? ''));
        $status = (string) ($row['status'] ?? 'Open');
        return array(
            'numeric_id' => (int) $row['id'],
            'id' => (string) ($row['activity_no'] ?: $row['id']),
            'name' => (string) ($row['subject'] ?? ''),
            'subject' => (string) ($row['subject'] ?? ''),
            'type' => $type,
            'type_key' => (string) ($row['type'] ?? ''),
            'related' => $relatedNo,
            'relatedType' => $this->relatedLabel((string) ($row['related_entity_type'] ?? '')),
            'related_entity_type' => (string) ($row['related_entity_type'] ?? ''),
            'related_entity_id' => (int) ($row['related_entity_id'] ?? 0),
            'owner' => (string) ($row['owner_user_id'] ?? ''),
            'due' => $this->friendlyDue($when),
            'when' => $when,
            'priority' => (string) ($row['priority'] ?? 'Medium'),
            'status' => $status,
            'notes' => (string) ($row['notes'] ?? ($row['description'] ?? '')),
            'outcome' => (string) ($row['outcome'] ?? ''),
            'checkin' => '',
        );
    }

    protected function resolveRelated(array $context, array $payload): ?array
    {
        $type = $this->normalizeRelatedType(
            $payload['related_entity_type'] ?? ($payload['related_type'] ?? ($payload['relatedType'] ?? ''))
        );
        $rawId = $payload['related_entity_id'] ?? ($payload['related_id'] ?? ($payload['related'] ?? ($payload['related_no'] ?? '')));
        if ($rawId === '' || $rawId === null) {
            $rawId = $payload['deal_id'] ?? ($payload['opportunity'] ?? ($payload['opp'] ?? ($payload['lead_id'] ?? ($payload['account_id'] ?? ''))));
        }
        if ($type === '' && is_string($rawId)) {
            if (strpos($rawId, 'COPP') === 0) {
                $type = 'crm_opportunity';
            } elseif (strpos($rawId, 'OPP') === 0) {
                $type = 'deal';
            } elseif (strpos($rawId, 'INQ') === 0 || strpos($rawId, 'L-') === 0) {
                $type = 'lead';
            } elseif (strpos($rawId, 'CUS') === 0 || strpos($rawId, 'ACC') === 0) {
                $type = 'account';
            }
        }
        if ($type === '') {
            $type = 'deal';
        }
        if ($rawId === '' || $rawId === null || $rawId === 0 || $rawId === '0') {
            return null;
        }

        if ($type === 'crm_opportunity') {
            if (!$this->model->tableExists('crm_opportunities')) {
                return null;
            }
            $builder = $this->model->db()->table('crm_opportunities');
            $this->model->applyTenant($builder, $context);
            if (is_numeric($rawId) && strpos((string) $rawId, '-') === false) {
                $builder->where('id', (int) $rawId);
            } else {
                $builder->groupStart()->where('opp_no', (string) $rawId)->orWhere('id', (int) $rawId)->groupEnd();
            }
            $row = $builder->get()->getRowArray();
            if (!$row) {
                return null;
            }
            return array(
                'type' => 'crm_opportunity',
                'id' => (int) $row['id'],
                'no' => (string) ($row['opp_no'] ?? $row['id']),
                'name' => (string) ($row['name'] ?? ''),
                'row' => $row,
            );
        }

        if ($type === 'contact') {
            if (!$this->model->tableExists('sales_contacts')) {
                return null;
            }
            $builder = $this->model->db()->table('sales_contacts');
            $this->model->applyTenant($builder, $context);
            if (is_numeric($rawId) && strpos((string) $rawId, '-') === false) {
                $builder->where('id', (int) $rawId);
            } else {
                $builder->groupStart()->where('contact_no', (string) $rawId)->orWhere('id', (int) $rawId)->groupEnd();
            }
            $row = $builder->get()->getRowArray();
            if (!$row) {
                return null;
            }
            return array(
                'type' => 'contact',
                'id' => (int) $row['id'],
                'no' => (string) ($row['contact_no'] ?? $row['id']),
                'name' => (string) ($row['name'] ?? ''),
                'row' => $row,
            );
        }

        $table = $type === 'lead' ? 'sales_leads' : ($type === 'account' ? 'sales_accounts' : 'sales_deals');
        $noCol = $type === 'lead' ? 'lead_no' : ($type === 'account' ? 'account_no' : 'deal_no');
        if (!$this->model->tableExists($table)) {
            return null;
        }
        $builder = $this->model->db()->table($table);
        $this->model->applyTenant($builder, $context);
        if (is_numeric($rawId) && strpos((string) $rawId, '-') === false) {
            $builder->where('id', (int) $rawId);
        } else {
            $builder->groupStart()->where($noCol, (string) $rawId)->orWhere('id', (int) $rawId)->groupEnd();
        }
        $row = $builder->get()->getRowArray();
        if (!$row) {
            return null;
        }
        return array(
            'type' => $type,
            'id' => (int) $row['id'],
            'no' => (string) ($row[$noCol] ?? $row['id']),
            'name' => (string) ($row['name'] ?? ($row['company_name'] ?? ($row['deal_no'] ?? ''))),
            'row' => $row,
        );
    }

    protected function writeNote(array $context, array $related, string $type, string $title, string $body): void
    {
        if ($body === '' || !$this->model->tableExists('sales_notes')) {
            return;
        }
        $noteType = 'general';
        if ($type === 'call') {
            $noteType = 'call_log';
        } elseif ($type === 'meeting') {
            $noteType = 'meeting_minutes';
        } elseif ($type === 'email') {
            $noteType = 'general';
        }
        try {
            $this->model->db()->table('sales_notes')->insert($this->onlyExisting('sales_notes', array(
                'company_id' => max(1, $this->model->companyId($context)),
                'brand_id' => max(1, $this->model->brandId($context)),
                'entity_type' => $related['type'],
                'entity_id' => $related['id'],
                'title' => $title,
                'body' => $body,
                'note_type' => $noteType,
                'owner_user_id' => $this->model->userId($context),
                'created_by' => $this->model->userId($context),
                'created_at' => date('Y-m-d H:i:s'),
            )));
        } catch (\Throwable $e) {
        }
    }

    protected function writeFollowUp(array $context, array $related, string $type, $when, string $notes, string $outcome, string $status): void
    {
        if (!$this->model->tableExists('sales_follow_ups')) {
            return;
        }
        if (!in_array($type, array('call', 'email', 'meeting', 'follow_up', 'follow-up'), true)) {
            return;
        }
        $mode = $type === 'follow_up' || $type === 'follow-up' ? 'call' : $type;
        try {
            $this->model->db()->table('sales_follow_ups')->insert($this->onlyExisting('sales_follow_ups', array(
                'follow_up_no' => $this->model->nextNumber($context, 'FU', 'FU-'),
                'lead_id' => $related['type'] === 'lead' ? $related['id'] : null,
                'deal_id' => $related['type'] === 'deal' ? $related['id'] : null,
                'account_id' => $related['type'] === 'account' ? $related['id'] : null,
                'contact_id' => $related['type'] === 'contact' ? $related['id'] : null,
                'mode' => $mode,
                'scheduled_at' => $when,
                'discussion_summary' => $notes !== '' ? $notes : null,
                'outcome' => $outcome !== '' ? $outcome : null,
                'status' => $status === 'Completed' ? 'Completed' : 'Planned',
                'owner_user_id' => $this->model->userId($context),
                'completed_by' => $status === 'Completed' ? $this->model->userId($context) : null,
                'completed_at' => $status === 'Completed' ? date('Y-m-d H:i:s') : null,
                'company_id' => max(1, $this->model->companyId($context)),
                'brand_id' => max(1, $this->model->brandId($context)),
                'created_by' => $this->model->userId($context),
                'created_at' => date('Y-m-d H:i:s'),
            )));
        } catch (\Throwable $e) {
        }
    }

    protected function touchRelated(array $context, array $related, $when, string $type, string $status): void
    {
        $now = date('Y-m-d H:i:s');
        $table = $related['type'] === 'lead' ? 'sales_leads' : ($related['type'] === 'account' ? 'sales_accounts' : 'sales_deals');
        if (!$this->model->tableExists($table)) {
            return;
        }
        $update = array();
        if ($this->model->db()->fieldExists('last_activity_at', $table)) {
            $update['last_activity_at'] = $now;
        }
        if ($related['type'] === 'deal' && $this->model->db()->fieldExists('next_action_at', $table) && $status === 'Scheduled' && $when) {
            $update['next_action_at'] = $when;
        }
        if (empty($update)) {
            return;
        }
        try {
            $this->model->db()->table($table)->where('id', $related['id'])->update($update);
        } catch (\Throwable $e) {
        }
    }

    protected function defaultSubject(string $type, array $related, array $payload): string
    {
        $name = $related['name'] !== '' ? $related['name'] : $related['no'];
        if ($type === 'call') {
            return 'Call — ' . $name;
        }
        if ($type === 'email') {
            $sub = trim((string) ($payload['email_subject'] ?? ''));
            return $sub !== '' ? $sub : ('Email — ' . $name);
        }
        if ($type === 'meeting') {
            return 'Meeting — ' . $name;
        }
        if ($type === 'follow_up' || $type === 'follow-up') {
            return 'Follow-up — ' . $name;
        }
        return $this->typeLabel($type) . ' — ' . $name;
    }

    protected function normalizeType($value): string
    {
        $raw = strtolower(trim((string) $value));
        $map = array(
            'call' => 'call',
            'phone' => 'call',
            'email' => 'email',
            'mail' => 'email',
            'meeting' => 'meeting',
            'meet' => 'meeting',
            'task' => 'task',
            'follow-up' => 'follow_up',
            'follow_up' => 'follow_up',
            'followup' => 'follow_up',
            'visit' => 'visit',
            'site visit' => 'visit',
            'note' => 'note',
            'demo' => 'demo',
        );
        return isset($map[$raw]) ? $map[$raw] : ($raw !== '' ? $raw : 'task');
    }

    protected function typeLabel(string $type): string
    {
        $map = array(
            'call' => 'Call',
            'email' => 'Email',
            'meeting' => 'Meeting',
            'task' => 'Task',
            'follow_up' => 'Follow-up',
            'visit' => 'Site visit',
            'note' => 'Note',
            'demo' => 'Product demo',
        );
        return isset($map[$type]) ? $map[$type] : ucfirst($type);
    }

    protected function normalizeRelatedType($value): string
    {
        $raw = strtolower(trim((string) $value));
        $map = array(
            'deal' => 'deal',
            'opportunity' => 'deal',
            'opportunities' => 'deal',
            'opp' => 'deal',
            'lead' => 'lead',
            'inquiry' => 'lead',
            'inquiries' => 'lead',
            'crm_opportunity' => 'crm_opportunity',
            'crm_opp' => 'crm_opportunity',
            'account' => 'account',
            'customer' => 'account',
            'customers' => 'account',
            'contact' => 'contact',
            'contacts' => 'contact',
            'quote' => 'quote',
            'quotation' => 'quote',
            'order' => 'order',
            'invoice' => 'invoice',
        );
        return isset($map[$raw]) ? $map[$raw] : $raw;
    }

    protected function relatedLabel(string $type): string
    {
        $map = array(
            'deal' => 'Opportunity',
            'lead' => 'Inquiry',
            'crm_opportunity' => 'CRM Opportunity',
            'account' => 'Customer',
            'quote' => 'Quotation',
            'order' => 'Order',
            'invoice' => 'Invoice',
        );
        return isset($map[$type]) ? $map[$type] : ucfirst($type);
    }

    protected function appendCrmTimeline(array $context, array $related, string $type, string $subject): void
    {
        $entityType = null;
        if (($related['type'] ?? '') === 'lead') {
            $entityType = 'lead';
        } elseif (($related['type'] ?? '') === 'crm_opportunity') {
            $entityType = 'opportunity';
        } elseif (($related['type'] ?? '') === 'account') {
            $entityType = 'account';
        }
        if (!$entityType) {
            return;
        }
        try {
            (new \App\Services\Crm\CrmTimelineService())->add(
                $context,
                $entityType,
                (int) $related['id'],
                'activity',
                ucfirst($type) . ': ' . $subject,
                array('activity_type' => $type, 'related_no' => $related['no'] ?? '')
            );
        } catch (\Throwable $e) {
        }
    }

    protected function relatedDisplayNo(string $type, int $id): string
    {
        if ($id <= 0) {
            return '';
        }
        $table = $type === 'lead' ? 'sales_leads' : ($type === 'account' ? 'sales_accounts' : ($type === 'deal' ? 'sales_deals' : ''));
        $col = $type === 'lead' ? 'lead_no' : ($type === 'account' ? 'account_no' : 'deal_no');
        if ($table === '' || !$this->model->tableExists($table)) {
            return (string) $id;
        }
        try {
            $row = $this->model->db()->table($table)->select($col)->where('id', $id)->get()->getRowArray();
            if ($row && !empty($row[$col])) {
                return (string) $row[$col];
            }
        } catch (\Throwable $e) {
        }
        return (string) $id;
    }

    protected function friendlyDue($when): string
    {
        $when = trim((string) $when);
        if ($when === '') {
            return '—';
        }
        $ts = strtotime($when);
        if ($ts === false) {
            return $when;
        }
        if (date('Y-m-d', $ts) === date('Y-m-d')) {
            return 'Today ' . date('H:i', $ts);
        }
        return date('d M Y H:i', $ts);
    }

    protected function dateTimeOrNull($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '—') {
            return null;
        }
        $value = str_replace('T', ' ', $value);
        $ts = strtotime($value);
        if ($ts === false) {
            return null;
        }
        return date('Y-m-d H:i:s', $ts);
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
                $out[$key] = $value;
            }
        }
        return $out;
    }
}
