<?php

namespace App\Services\Crm;

use App\Models\Crm\CrmBaseModel;
use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesAccessService;

/**
 * Automation rule engine — triggers, conditions, actions, recursion + idempotency guards.
 */
class CrmAutomationEngine
{
    const MAX_DEPTH = 3;
    const MAX_RULES = 50;
    const MAX_ACTIONS = 10;

    /** @var array<string,int> */
    protected static $chainDepth = array();

    /** @var array<string,bool> */
    protected static $chainRules = array();

    /** @var CrmBaseModel */
    protected $rules;

    /** @var SalesBaseModel */
    protected $dbModel;

    /** @var SalesAccessService */
    protected $access;

    /** @var CrmConditionEvaluator */
    protected $evaluator;

    /** @var CrmAutomationActionExecutor */
    protected $executor;

    public function __construct()
    {
        $this->rules = new class extends CrmBaseModel {
            protected $table = 'crm_automation_rules';
        };
        $this->dbModel = new SalesBaseModel();
        $this->access = new SalesAccessService();
        $this->evaluator = new CrmConditionEvaluator();
        $this->executor = new CrmAutomationActionExecutor();
    }

    /**
     * Domain event entry — called from CRM/Sales services after successful mutations.
     */
    public function dispatch(array $context, string $trigger, string $entityType, int $entityId, array $record, array $eventMeta = array()): array
    {
        $this->ensureSchema();
        if (!$this->rules->tableExists('crm_automation_rules') || $entityId <= 0) {
            return array('executions' => array(), 'status' => 'Skipped');
        }

        $chainId = (string) ($eventMeta['event_chain_id'] ?? bin2hex(random_bytes(8)));
        $depth = (int) (self::$chainDepth[$chainId] ?? 0);
        if ($depth >= self::MAX_DEPTH) {
            return array('executions' => array(), 'status' => 'Blocked', 'reason' => 'max_depth');
        }
        self::$chainDepth[$chainId] = $depth + 1;

        $entityType = $this->normalizeEntity($entityType);
        $trigger = preg_replace('/[^a-z0-9_]/', '', strtolower($trigger));

        // Assignment rules first for create/inbound style events
        $assignmentResult = null;
        if (in_array($trigger, array('lead_created', 'opportunity_created', 'conversation_created', 'inbound_message'), true)) {
            try {
                $assignmentResult = (new CrmAssignmentService())->applyForRecord($context, $entityType, $entityId, $record, array(
                    'event_chain_id' => $chainId,
                ));
                // Refresh owner on record if assigned
                if (!empty($assignmentResult['user_id'])) {
                    $record['owner_user_id'] = $assignmentResult['user_id'];
                }
            } catch (\Throwable $e) {
                $assignmentResult = array('status' => 'Failed', 'error' => $e->getMessage());
            }
        }

        // SLA start on lead created
        if ($trigger === 'lead_created') {
            try {
                (new CrmSlaService())->startForEntity($context, 'lead', $entityId, $record);
            } catch (\Throwable $e) {
            }
        }

        $b = $this->rules->db()->table('crm_automation_rules');
        $this->rules->applyTenant($b, $context);
        $b->where('entity_type', $entityType)
            ->where('trigger_key', $trigger)
            ->where('execution_mode', 'immediate')
            ->where('enabled', 1)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('priority', 'ASC')->orderBy('id', 'ASC')
            ->limit(self::MAX_RULES);
        $rules = $b->get()->getResultArray();

        $results = array();
        foreach ($rules as $raw) {
            $rule = $this->ruleDto($raw);
            $guardKey = $chainId . ':' . $rule['id'] . ':' . $entityType . ':' . $entityId;
            if (!empty(self::$chainRules[$guardKey])) {
                $results[] = array('rule_id' => $rule['id'], 'status' => 'Blocked', 'reason' => 'same_rule_in_chain');
                continue;
            }
            self::$chainRules[$guardKey] = true;

            $out = $this->runRule($context, $rule, $entityType, $entityId, $record, $trigger, $chainId, false);
            $results[] = $out;
            if (!empty($rule['stop_processing']) && !empty($out['matched'])) {
                break;
            }
        }

        self::$chainDepth[$chainId] = max(0, (self::$chainDepth[$chainId] ?? 1) - 1);

        return array(
            'assignment' => $assignmentResult,
            'executions' => $results,
            'event_chain_id' => $chainId,
        );
    }

    public function listRules(array $context, array $filters = array()): array
    {
        $this->assertView($context);
        $this->ensureSchema();
        if (!$this->rules->tableExists('crm_automation_rules')) {
            return array('items' => array(), 'total' => 0);
        }
        $b = $this->rules->db()->table('crm_automation_rules');
        $this->rules->applyTenant($b, $context);
        $b->where('deleted_at IS NULL', null, false);
        if (!empty($filters['entity_type'])) {
            $b->where('entity_type', $filters['entity_type']);
        }
        if (!empty($filters['trigger'])) {
            $b->where('trigger_key', $filters['trigger']);
        }
        if (isset($filters['enabled']) && $filters['enabled'] !== '') {
            $b->where('enabled', (int) (bool) $filters['enabled']);
        }
        $b->orderBy('priority', 'ASC')->orderBy('id', 'ASC')->limit(200);
        $rows = $b->get()->getResultArray();
        return array('items' => array_map(array($this, 'ruleDto'), $rows), 'total' => count($rows));
    }

    public function getRule(array $context, int $id): array
    {
        $this->assertView($context);
        $row = $this->rules->findById($context, $id);
        if (!$row || !empty($row['deleted_at'])) {
            throw new \InvalidArgumentException('Automation rule not found.');
        }
        return $this->ruleDto($row);
    }

    public function saveRule(array $context, array $payload, int $id = 0): array
    {
        $this->assertManage($context);
        $this->ensureSchema();
        $name = trim((string) ($payload['name'] ?? ''));
        $trigger = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($payload['trigger'] ?? $payload['trigger_key'] ?? '')));
        if ($name === '' || $trigger === '') {
            throw new \InvalidArgumentException('name and trigger are required.');
        }
        $actions = $payload['actions'] ?? array();
        if (!is_array($actions)) {
            $actions = array();
        }
        $data = array(
            'name' => $name,
            'entity_type' => $this->normalizeEntity($payload['entity_type'] ?? 'lead'),
            'trigger_key' => $trigger,
            'execution_mode' => in_array(($payload['execution_mode'] ?? ''), array('scheduled', 'watch'), true) ? 'scheduled' : 'immediate',
            'priority' => (int) ($payload['priority'] ?? 100),
            'enabled' => !empty($payload['enabled']) ? 1 : 0,
            'stop_processing' => !empty($payload['stop_processing']) ? 1 : 0,
            'conditions_json' => json_encode($payload['conditions'] ?? array()),
            'actions_json' => json_encode($actions),
            'updated_by' => (int) ($context['user_id'] ?? 0) ?: null,
        );
        if ($id > 0) {
            $this->rules->updateRow($context, $id, $data);
            return $this->getRule($context, $id);
        }
        $data['rule_no'] = $this->nextNo($context);
        $data['created_by'] = (int) ($context['user_id'] ?? 0) ?: null;
        $newId = $this->rules->insertRow($context, $data);
        return $this->getRule($context, $newId);
    }

    public function setEnabled(array $context, int $id, bool $enabled): array
    {
        $this->assertManage($context);
        $this->rules->updateRow($context, $id, array('enabled' => $enabled ? 1 : 0));
        return $this->getRule($context, $id);
    }

    public function cloneRule(array $context, int $id): array
    {
        $src = $this->getRule($context, $id);
        $src['name'] = $src['name'] . ' (Copy)';
        $src['enabled'] = false;
        unset($src['id'], $src['rule_no']);
        return $this->saveRule($context, $src);
    }

    public function testRule(array $context, int $ruleId, array $record): array
    {
        $this->assertManage($context);
        $rule = $this->getRule($context, $ruleId);
        $eval = $this->evaluator->evaluate($rule['entity_type'], $record, $rule['conditions'] ?? array());
        $would = array();
        if ($eval['matched']) {
            foreach (array_slice($rule['actions'] ?? array(), 0, self::MAX_ACTIONS) as $action) {
                $would[] = array(
                    'type' => $action['type'] ?? $action['action'] ?? '',
                    'params' => $action,
                );
            }
        }
        return array(
            'matched' => $eval['matched'],
            'condition_details' => $eval['details'],
            'actions_that_would_execute' => $would,
            'warnings' => array(),
            'mutated' => false,
        );
    }

    public function listExecutions(array $context, array $filters = array()): array
    {
        $this->assertView($context);
        if (!$this->dbModel->tableExists('crm_automation_executions')) {
            return array('items' => array(), 'total' => 0);
        }
        $b = $this->dbModel->db()->table('crm_automation_executions');
        $this->dbModel->applyTenant($b, $context);
        if (!empty($filters['rule_id'])) {
            $b->where('rule_id', (int) $filters['rule_id']);
        }
        if (!empty($filters['entity_type'])) {
            $b->where('entity_type', $filters['entity_type']);
        }
        if (!empty($filters['status'])) {
            $b->where('status', $filters['status']);
        }
        $b->orderBy('id', 'DESC')->limit(100);
        $rows = $b->get()->getResultArray();
        return array('items' => $rows, 'total' => count($rows));
    }

    /**
     * Run scheduled/watch rules (CLI).
     */
    public function runScheduled(array $context): array
    {
        $this->ensureSchema();
        $summary = array('sla' => null, 'watch' => array());
        try {
            $summary['sla'] = (new CrmSlaService())->processBreaches($context);
        } catch (\Throwable $e) {
            $summary['sla'] = array('error' => $e->getMessage());
        }
        try {
            $summary['watch'][] = $this->runStaleOpportunities($context);
            $summary['watch'][] = $this->runNoContactLeads($context);
            $summary['operations'] = (new \App\Services\Sales\SalesCommercialService())->sweep($context);
        } catch (\Throwable $e) {
            $summary['watch'][] = array('error' => $e->getMessage());
        }
        return $summary;
    }

    protected function runRule(array $context, array $rule, string $entityType, int $entityId, array $record, string $trigger, string $chainId, bool $dryRun): array
    {
        $t0 = microtime(true);
        $eval = $this->evaluator->evaluate($entityType, $record, $rule['conditions'] ?? array());
        if (!$eval['matched']) {
            $this->persistExecution($context, $rule, $trigger, $entityType, $entityId, $chainId, false, 'Skipped', 0, 0, 0, null, $eval, (int) ((microtime(true) - $t0) * 1000));
            return array('rule_id' => $rule['id'], 'matched' => false, 'status' => 'Skipped');
        }

        $idem = 'r' . $rule['id'] . ':' . $entityType . ':' . $entityId . ':' . $trigger . ':' . date('YmdH');
        if ($this->alreadySucceeded($context, $idem) && in_array($trigger, array('lead_created', 'inbound_message', 'opportunity_won'), true)) {
            return array('rule_id' => $rule['id'], 'matched' => true, 'status' => 'Skipped', 'reason' => 'idempotent');
        }

        $attempted = 0;
        $ok = 0;
        $fail = 0;
        $actionResults = array();
        if (!$dryRun) {
            foreach (array_slice($rule['actions'] ?? array(), 0, self::MAX_ACTIONS) as $action) {
                $attempted++;
                $type = (string) ($action['type'] ?? $action['action'] ?? '');
                $res = $this->executor->execute($context, $type, $action, $entityType, $entityId, $record, array('event_chain_id' => $chainId));
                $actionResults[] = array_merge(array('type' => $type), $res);
                if (($res['status'] ?? '') === 'Succeeded') {
                    $ok++;
                } elseif (($res['status'] ?? '') === 'Failed') {
                    $fail++;
                    // Critical stop
                    if (in_array($type, array('change_opportunity_stage', 'assign_user'), true)) {
                        break;
                    }
                }
            }
        }
        $status = $fail > 0 ? ($ok > 0 ? 'Partially Failed' : 'Failed') : 'Succeeded';
        $this->persistExecution(
            $context,
            $rule,
            $trigger,
            $entityType,
            $entityId,
            $chainId,
            true,
            $status,
            $attempted,
            $ok,
            $fail,
            $idem,
            array('actions' => $actionResults, 'conditions' => $eval['details']),
            (int) ((microtime(true) - $t0) * 1000)
        );
        return array('rule_id' => $rule['id'], 'matched' => true, 'status' => $status, 'actions' => $actionResults);
    }

    protected function runStaleOpportunities(array $context): array
    {
        if (!$this->dbModel->tableExists('crm_opportunities')) {
            return array('type' => 'stale_opportunity', 'processed' => 0);
        }
        $days = 7;
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . $days . ' days'));
        $b = $this->dbModel->db()->table('crm_opportunities');
        $this->dbModel->applyTenant($b, $context);
        $b->where('status !=', 'Won')->where('status !=', 'Lost')
            ->where('stage !=', 'Won')->where('stage !=', 'Lost')
            ->where('updated_at <', $cutoff)
            ->orderBy('id', 'ASC')->limit(50);
        $rows = $b->get()->getResultArray();
        $n = 0;
        foreach ($rows as $row) {
            $this->dispatch($context, 'opportunity_stale', 'opportunity', (int) $row['id'], $row, array());
            // Default assistive action if no rule: create task once
            $idem = 'stale-default:' . $row['id'] . ':' . date('Ymd');
            if (!$this->alreadySucceeded($context, $idem)) {
                try {
                    $this->executor->execute($context, 'create_task', array(
                        'subject' => 'Stale opportunity — no activity for ' . $days . ' days',
                        'due_minutes' => 120,
                    ), 'opportunity', (int) $row['id'], $row);
                    $this->persistExecution($context, array('id' => 0, 'name' => 'System Stale Watch'), 'opportunity_stale', 'opportunity', (int) $row['id'], bin2hex(random_bytes(4)), true, 'Succeeded', 1, 1, 0, $idem, array(), 0);
                } catch (\Throwable $e) {
                }
            }
            $n++;
        }
        return array('type' => 'stale_opportunity', 'processed' => $n);
    }

    protected function runNoContactLeads(array $context): array
    {
        if (!$this->dbModel->tableExists('sales_leads')) {
            return array('type' => 'no_contact', 'processed' => 0);
        }
        $cutoff = date('Y-m-d H:i:s', strtotime('-1 day'));
        $b = $this->dbModel->db()->table('sales_leads');
        $this->dbModel->applyTenant($b, $context);
        if ($this->dbModel->db()->fieldExists('origin_module', 'sales_leads')) {
            $b->groupStart()->where('origin_module', 'crm')->orWhere('origin_module', '')->orWhere('origin_module IS NULL', null, false)->groupEnd();
        }
        $b->whereIn('status', array('New', 'Assigned'))
            ->where('created_at <', $cutoff)
            ->orderBy('id', 'ASC')->limit(50);
        $rows = $b->get()->getResultArray();
        $n = 0;
        foreach ($rows as $row) {
            $this->dispatch($context, 'lead_no_contact', 'lead', (int) $row['id'], $row, array());
            $n++;
        }
        return array('type' => 'no_contact', 'processed' => $n);
    }

    protected function alreadySucceeded(array $context, string $idem): bool
    {
        if ($idem === '' || !$this->dbModel->tableExists('crm_automation_executions')) {
            return false;
        }
        $b = $this->dbModel->db()->table('crm_automation_executions');
        $this->dbModel->applyTenant($b, $context);
        $b->where('idempotency_key', $idem)->where('status', 'Succeeded')->limit(1);
        return (bool) $b->get()->getRowArray();
    }

    protected function persistExecution(array $context, array $rule, string $event, string $entityType, int $entityId, string $chainId, bool $matched, string $status, int $attempted, int $ok, int $fail, ?string $idem, array $meta, int $ms): void
    {
        if (!$this->dbModel->tableExists('crm_automation_executions')) {
            return;
        }
        try {
            $this->dbModel->db()->table('crm_automation_executions')->insert(array(
                'company_id' => (int) ($context['company_id'] ?? 0),
                'brand_id' => (int) ($context['brand_id'] ?? 0),
                'execution_id' => bin2hex(random_bytes(8)),
                'event_chain_id' => $chainId,
                'rule_id' => (int) ($rule['id'] ?? 0) ?: null,
                'rule_type' => 'automation',
                'event_type' => $event,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'condition_matched' => $matched ? 1 : 0,
                'status' => $status,
                'actions_attempted' => $attempted,
                'actions_succeeded' => $ok,
                'actions_failed' => $fail,
                'duration_ms' => $ms,
                'metadata_json' => json_encode($meta),
                'idempotency_key' => $idem,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            // Unique idempotency collision is OK
        }
    }

    protected function ruleDto(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'rule_no' => (string) ($row['rule_no'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'entity_type' => (string) ($row['entity_type'] ?? 'lead'),
            'trigger' => (string) ($row['trigger_key'] ?? ''),
            'trigger_key' => (string) ($row['trigger_key'] ?? ''),
            'execution_mode' => (string) ($row['execution_mode'] ?? 'immediate'),
            'priority' => (int) ($row['priority'] ?? 100),
            'enabled' => !empty($row['enabled']),
            'stop_processing' => !empty($row['stop_processing']),
            'conditions' => json_decode((string) ($row['conditions_json'] ?? '{}'), true) ?: array(),
            'actions' => json_decode((string) ($row['actions_json'] ?? '[]'), true) ?: array(),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    protected function normalizeEntity(string $t): string
    {
        $t = strtolower(trim($t));
        $map = array(
            'lead' => 'lead',
            'opportunity' => 'opportunity', 'crm_opportunity' => 'opportunity',
            'conversation' => 'conversation', 'communication' => 'conversation',
            'activity' => 'activity', 'handoff' => 'handoff',
        );
        return $map[$t] ?? $t;
    }

    protected function nextNo(array $context): string
    {
        $p = 'AUTO-' . date('Y') . '-';
        $b = $this->rules->db()->table('crm_automation_rules');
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
        if (!$this->access->can($context, 'automation.view') && !$this->access->can($context, 'settings.manage') && !$this->access->can($context, 'crm.view') && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed', 403);
        }
    }

    protected function assertManage(array $context): void
    {
        if (!$this->access->can($context, 'automation.manage') && !$this->access->can($context, 'settings.manage') && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed: manage automation', 403);
        }
    }
}
