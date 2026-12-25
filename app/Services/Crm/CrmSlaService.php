<?php

namespace App\Services\Crm;

use App\Models\Crm\CrmBaseModel;
use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesAccessService;

/**
 * Simple CRM SLA layer — first response / escalation (elapsed time, not business hours).
 * First-response definition aligns with Phase 5 Lead Response Time (first real activity/contact).
 */
class CrmSlaService
{
    /** @var CrmBaseModel */
    protected $rules;

    /** @var SalesBaseModel */
    protected $dbModel;

    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->rules = new class extends CrmBaseModel {
            protected $table = 'crm_sla_rules';
        };
        $this->dbModel = new SalesBaseModel();
        $this->access = new SalesAccessService();
    }

    public function listRules(array $context, array $filters = array()): array
    {
        $this->assertView($context);
        $this->ensureSchema();
        if (!$this->rules->tableExists('crm_sla_rules')) {
            return array('items' => array(), 'total' => 0);
        }
        $b = $this->rules->db()->table('crm_sla_rules');
        $this->rules->applyTenant($b, $context);
        $b->where('deleted_at IS NULL', null, false)->orderBy('id', 'DESC')->limit(100);
        $rows = $b->get()->getResultArray();
        return array('items' => array_map(array($this, 'dto'), $rows), 'total' => count($rows));
    }

    public function save(array $context, array $payload, int $id = 0): array
    {
        $this->assertManage($context);
        $this->ensureSchema();
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('name is required.');
        }
        $data = array(
            'name' => $name,
            'entity_type' => trim((string) ($payload['entity_type'] ?? 'lead')) ?: 'lead',
            'sla_type' => trim((string) ($payload['sla_type'] ?? 'first_response')) ?: 'first_response',
            'target_minutes' => max(1, (int) ($payload['target_minutes'] ?? 60)),
            'enabled' => !empty($payload['enabled']) ? 1 : 0,
            'conditions_json' => json_encode($payload['conditions'] ?? array()),
            'escalation_actions_json' => json_encode($payload['escalation_actions'] ?? $payload['actions'] ?? array()),
            'updated_by' => (int) ($context['user_id'] ?? 0) ?: null,
        );
        if ($id > 0) {
            $this->rules->updateRow($context, $id, $data);
            return $this->get($context, $id);
        }
        $data['rule_no'] = $this->nextNo($context);
        $data['created_by'] = (int) ($context['user_id'] ?? 0) ?: null;
        $newId = $this->rules->insertRow($context, $data);
        return $this->get($context, $newId);
    }

    public function get(array $context, int $id): array
    {
        $row = $this->rules->findById($context, $id);
        if (!$row || !empty($row['deleted_at'])) {
            throw new \InvalidArgumentException('SLA rule not found.');
        }
        return $this->dto($row);
    }

    public function setEnabled(array $context, int $id, bool $enabled): array
    {
        $this->assertManage($context);
        $this->rules->updateRow($context, $id, array('enabled' => $enabled ? 1 : 0));
        return $this->get($context, $id);
    }

    public function startForEntity(array $context, string $entityType, int $entityId, array $record): void
    {
        $this->ensureSchema();
        if (!$this->rules->tableExists('crm_sla_rules') || !$this->dbModel->tableExists('crm_sla_state')) {
            return;
        }
        $b = $this->rules->db()->table('crm_sla_rules');
        $this->rules->applyTenant($b, $context);
        $b->where('entity_type', $entityType)->where('enabled', 1)->where('deleted_at IS NULL', null, false);
        $eval = new CrmConditionEvaluator();
        foreach ($b->get()->getResultArray() as $raw) {
            $rule = $this->dto($raw);
            $match = $eval->evaluate($entityType, $record, $rule['conditions'] ?? array());
            if (!$match['matched']) {
                continue;
            }
            $started = date('Y-m-d H:i:s');
            $due = date('Y-m-d H:i:s', time() + ((int) $rule['target_minutes'] * 60));
            try {
                $this->dbModel->db()->table('crm_sla_state')->insert(array(
                    'company_id' => (int) ($context['company_id'] ?? 0),
                    'brand_id' => (int) ($context['brand_id'] ?? 0),
                    'sla_rule_id' => (int) $rule['id'],
                    'entity_type' => $entityType,
                    'entity_id' => $entityId,
                    'started_at' => $started,
                    'due_at' => $due,
                    'status' => 'Open',
                    'created_at' => $started,
                ));
            } catch (\Throwable $e) {
                // unique already started
            }
        }
    }

    /**
     * Resolve first-response SLA when a contact activity exists (Phase 5 definition).
     */
    public function resolveFirstResponse(array $context, int $leadId): void
    {
        if (!$this->dbModel->tableExists('crm_sla_state')) {
            return;
        }
        $b = $this->dbModel->db()->table('crm_sla_state');
        $this->dbModel->applyTenant($b, $context);
        $b->where('entity_type', 'lead')->where('entity_id', $leadId)->where('status', 'Open');
        foreach ($b->get()->getResultArray() as $st) {
            $this->dbModel->db()->table('crm_sla_state')->where('id', (int) $st['id'])->update(array(
                'status' => 'Resolved',
                'resolved_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    public function processBreaches(array $context): array
    {
        $this->ensureSchema();
        if (!$this->dbModel->tableExists('crm_sla_state')) {
            return array('breached' => 0);
        }
        $now = date('Y-m-d H:i:s');
        $b = $this->dbModel->db()->table('crm_sla_state');
        $this->dbModel->applyTenant($b, $context);
        $b->where('status', 'Open')->where('due_at <', $now)->limit(100);
        $rows = $b->get()->getResultArray();
        $n = 0;
        $executor = new CrmAutomationActionExecutor();
        foreach ($rows as $st) {
            $this->dbModel->db()->table('crm_sla_state')->where('id', (int) $st['id'])->update(array(
                'status' => 'Breached',
                'breached_at' => $now,
            ));
            $rule = null;
            try {
                $rule = $this->get($context, (int) $st['sla_rule_id']);
            } catch (\Throwable $e) {
            }
            $entityType = (string) $st['entity_type'];
            $entityId = (int) $st['entity_id'];
            $record = array('id' => $entityId);
            if ($entityType === 'lead') {
                try {
                    $dto = (new \App\Services\Sales\SalesLeadService())->get($context, $entityId);
                    $record = is_array($dto) ? $dto : $record;
                } catch (\Throwable $e) {
                }
            }
            $actions = $rule['escalation_actions'] ?? array(
                array('type' => 'create_followup', 'subject' => 'SLA breached — first response overdue', 'due_minutes' => 30),
                array('type' => 'notify_owner', 'title' => 'Lead SLA breached', 'message' => 'No first response within SLA target.'),
            );
            foreach ($actions as $action) {
                $executor->execute($context, (string) ($action['type'] ?? ''), $action, $entityType, $entityId, $record);
            }
            $n++;
        }
        return array('breached' => $n);
    }

    protected function dto(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'rule_no' => (string) ($row['rule_no'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'entity_type' => (string) ($row['entity_type'] ?? 'lead'),
            'sla_type' => (string) ($row['sla_type'] ?? 'first_response'),
            'target_minutes' => (int) ($row['target_minutes'] ?? 60),
            'enabled' => !empty($row['enabled']),
            'conditions' => json_decode((string) ($row['conditions_json'] ?? '{}'), true) ?: array(),
            'escalation_actions' => json_decode((string) ($row['escalation_actions_json'] ?? '[]'), true) ?: array(),
            'created_at' => (string) ($row['created_at'] ?? ''),
        );
    }

    protected function nextNo(array $context): string
    {
        $p = 'SLA-' . date('Y') . '-';
        $b = $this->rules->db()->table('crm_sla_rules');
        $this->rules->applyTenant($b, $context);
        $b->like('rule_no', $p, 'after')->orderBy('id', 'DESC')->limit(1);
        $last = $b->get()->getRowArray();
        $n = 1;
        if ($last && preg_match('/(\d+)$/', (string) $last['rule_no'], $m)) {
            $n = (int) $m[1] + 1;
        }
        return $p . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    protected function ensureSchema(): void
    {
        try {
            $i = new \App\Database\SalesCrmSchemaInstaller();
            if (method_exists($i, 'ensureCrmAutomationSchema')) {
                $i->ensureCrmAutomationSchema();
            }
        } catch (\Throwable $e) {
        }
    }

    protected function assertView(array $context): void
    {
        if (!$this->access->can($context, 'sla.view') && !$this->access->can($context, 'automation.view') && !$this->access->can($context, 'settings.manage') && !$this->access->can($context, 'crm.view') && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed', 403);
        }
    }

    protected function assertManage(array $context): void
    {
        if (!$this->access->can($context, 'sla.manage') && !$this->access->can($context, 'automation.manage') && !$this->access->can($context, 'settings.manage') && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed', 403);
        }
    }
}
