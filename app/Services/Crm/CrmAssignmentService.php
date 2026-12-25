<?php

namespace App\Services\Crm;

use App\Models\Crm\CrmBaseModel;
use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesAccessService;
use App\Services\Sales\SalesLeadService;

/**
 * Assignment rules: who owns Lead / Opportunity / Conversation.
 */
class CrmAssignmentService
{
    /** @var CrmBaseModel */
    protected $rules;

    /** @var SalesBaseModel */
    protected $dbModel;

    /** @var SalesAccessService */
    protected $access;

    /** @var CrmConditionEvaluator */
    protected $evaluator;

    public function __construct()
    {
        $this->rules = new class extends CrmBaseModel {
            protected $table = 'crm_assignment_rules';
        };
        $this->dbModel = new SalesBaseModel();
        $this->access = new SalesAccessService();
        $this->evaluator = new CrmConditionEvaluator();
    }

    public function listRules(array $context, array $filters = array()): array
    {
        $this->assertView($context);
        $this->ensureSchema();
        if (!$this->rules->tableExists('crm_assignment_rules')) {
            return array('items' => array(), 'total' => 0);
        }
        $b = $this->rules->db()->table('crm_assignment_rules');
        $this->rules->applyTenant($b, $context);
        $b->where('deleted_at IS NULL', null, false);
        if (!empty($filters['entity_type'])) {
            $b->where('entity_type', $filters['entity_type']);
        }
        if (isset($filters['enabled']) && $filters['enabled'] !== '') {
            $b->where('enabled', (int) (bool) $filters['enabled']);
        }
        $b->orderBy('priority', 'ASC')->orderBy('id', 'ASC')->limit(200);
        $rows = $b->get()->getResultArray();
        return array('items' => array_map(array($this, 'dto'), $rows), 'total' => count($rows));
    }

    public function get(array $context, int $id): array
    {
        $this->assertView($context);
        $row = $this->rules->findById($context, $id);
        if (!$row || !empty($row['deleted_at'])) {
            throw new \InvalidArgumentException('Assignment rule not found.');
        }
        return $this->dto($row);
    }

    public function save(array $context, array $payload, int $id = 0): array
    {
        $this->assertManage($context);
        $this->ensureSchema();
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('name is required.');
        }
        $entity = $this->normalizeEntity($payload['entity_type'] ?? 'lead');
        $strategy = $this->normalizeStrategy($payload['strategy'] ?? 'user');
        $data = array(
            'name' => $name,
            'entity_type' => $entity,
            'priority' => (int) ($payload['priority'] ?? 100),
            'enabled' => !empty($payload['enabled']) ? 1 : 0,
            'stop_processing' => array_key_exists('stop_processing', $payload) ? (!empty($payload['stop_processing']) ? 1 : 0) : 1,
            'conditions_json' => json_encode($payload['conditions'] ?? array()),
            'strategy' => $strategy,
            'target_user_id' => (int) ($payload['target_user_id'] ?? 0) ?: null,
            'target_team_id' => (int) ($payload['target_team_id'] ?? 0) ?: null,
            'pool_json' => json_encode($payload['pool'] ?? $payload['pool_json'] ?? array()),
            'fallback_user_id' => (int) ($payload['fallback_user_id'] ?? 0) ?: null,
            'fallback_mode' => trim((string) ($payload['fallback_mode'] ?? 'fallback_user')) ?: 'fallback_user',
            'respect_manual_override' => array_key_exists('respect_manual_override', $payload)
                ? (!empty($payload['respect_manual_override']) ? 1 : 0) : 1,
            'updated_by' => (int) ($context['user_id'] ?? 0) ?: null,
        );
        if ($id > 0) {
            $this->rules->updateRow($context, $id, $data);
            return $this->get($context, $id);
        }
        $data['rule_no'] = $this->nextNo($context, 'ASG');
        $data['created_by'] = (int) ($context['user_id'] ?? 0) ?: null;
        $newId = $this->rules->insertRow($context, $data);
        return $this->get($context, $newId);
    }

    public function setEnabled(array $context, int $id, bool $enabled): array
    {
        $this->assertManage($context);
        $this->rules->updateRow($context, $id, array(
            'enabled' => $enabled ? 1 : 0,
            'updated_by' => (int) ($context['user_id'] ?? 0) ?: null,
        ));
        return $this->get($context, $id);
    }

    public function cloneRule(array $context, int $id): array
    {
        $src = $this->get($context, $id);
        $src['name'] = $src['name'] . ' (Copy)';
        $src['enabled'] = false;
        unset($src['id'], $src['rule_no']);
        return $this->save($context, $src);
    }

    /**
     * Dry-run: evaluate conditions + resolve assignee without mutating.
     */
    public function test(array $context, int $ruleId, array $record): array
    {
        $this->assertManage($context);
        $rule = $this->get($context, $ruleId);
        $eval = $this->evaluator->evaluate($rule['entity_type'], $record, $rule['conditions'] ?? array());
        $assignee = null;
        $warnings = array();
        if ($eval['matched']) {
            $assignee = $this->resolveAssignee($context, $rule, $record, true);
            if (!$assignee) {
                $warnings[] = 'No valid assignee resolved (fallback may leave unassigned).';
            }
        }
        return array(
            'matched' => $eval['matched'],
            'condition_details' => $eval['details'],
            'resolved_assignee' => $assignee,
            'actions_that_would_execute' => $eval['matched']
                ? array(array('action' => 'assign', 'user_id' => $assignee, 'strategy' => $rule['strategy']))
                : array(),
            'warnings' => $warnings,
            'mutated' => false,
        );
    }

    /**
     * Apply enabled assignment rules for entity after create/update.
     *
     * @return array{assigned:bool,user_id:?int,rule_id:?int,status:string}
     */
    public function applyForRecord(array $context, string $entityType, int $entityId, array $record, array $eventMeta = array()): array
    {
        $this->ensureSchema();
        $entityType = $this->normalizeEntity($entityType);
        if (!$this->rules->tableExists('crm_assignment_rules')) {
            return array('assigned' => false, 'user_id' => null, 'rule_id' => null, 'status' => 'Skipped');
        }
        // Prefer live DB flag for leads (DTO may be stale mid-chain)
        if ($entityType === 'lead' && $entityId > 0 && $this->dbModel->tableExists('sales_leads')
            && $this->dbModel->db()->fieldExists('manual_override', 'sales_leads')) {
            $live = $this->dbModel->db()->table('sales_leads')->select('manual_override, owner_user_id')
                ->where('id', $entityId)->get()->getRowArray();
            if ($live) {
                $record['manual_override'] = !empty($live['manual_override']);
                if (empty($record['owner_user_id']) && !empty($live['owner_user_id'])) {
                    $record['owner_user_id'] = (int) $live['owner_user_id'];
                }
            }
        }
        if (!empty($record['manual_override']) && empty($eventMeta['force'])) {
            return array('assigned' => false, 'user_id' => null, 'rule_id' => null, 'status' => 'Blocked', 'reason' => 'manual_override');
        }

        $b = $this->rules->db()->table('crm_assignment_rules');
        $this->rules->applyTenant($b, $context);
        $b->where('entity_type', $entityType)->where('enabled', 1)->where('deleted_at IS NULL', null, false)
            ->orderBy('priority', 'ASC')->orderBy('id', 'ASC');
        $rules = $b->get()->getResultArray();

        foreach ($rules as $raw) {
            $rule = $this->dto($raw);
            if (!empty($rule['respect_manual_override']) && !empty($record['manual_override'])) {
                continue;
            }
            $eval = $this->evaluator->evaluate($entityType, $record, $rule['conditions'] ?? array());
            if (!$eval['matched']) {
                $this->logExecution($context, 'assignment', (int) $rule['id'], 'assignment_evaluate', $entityType, $entityId, false, 'Skipped', array('details' => $eval['details']));
                continue;
            }
            $userId = $this->resolveAssignee($context, $rule, $record, false);
            if (!$userId) {
                $this->logExecution($context, 'assignment', (int) $rule['id'], 'assignment_apply', $entityType, $entityId, true, 'Failed', array('error' => 'No assignee'));
                if (!empty($rule['stop_processing'])) {
                    return array('assigned' => false, 'user_id' => null, 'rule_id' => (int) $rule['id'], 'status' => 'Failed');
                }
                continue;
            }
            $ok = $this->applyOwner($context, $entityType, $entityId, $userId, $rule, $record);
            $this->logExecution($context, 'assignment', (int) $rule['id'], 'assignment_apply', $entityType, $entityId, true, $ok ? 'Succeeded' : 'Failed', array(
                'user_id' => $userId,
                'strategy' => $rule['strategy'],
            ));
            if ($ok && !empty($rule['stop_processing'])) {
                return array('assigned' => true, 'user_id' => $userId, 'rule_id' => (int) $rule['id'], 'status' => 'Succeeded');
            }
            if ($ok) {
                return array('assigned' => true, 'user_id' => $userId, 'rule_id' => (int) $rule['id'], 'status' => 'Succeeded');
            }
        }
        return array('assigned' => false, 'user_id' => null, 'rule_id' => null, 'status' => 'Skipped');
    }

    protected function resolveAssignee(array $context, array $rule, array $record, bool $preview): ?int
    {
        $strategy = $rule['strategy'];
        if ($strategy === 'user') {
            $uid = (int) ($rule['target_user_id'] ?? 0);
            return $uid > 0 ? $uid : $this->fallback($rule);
        }
        if ($strategy === 'team') {
            $pool = $this->teamMembers($context, (int) ($rule['target_team_id'] ?? 0));
            if (!$pool) {
                return $this->fallback($rule);
            }
            if ($preview) {
                return $pool[0];
            }
            return (new CrmRoundRobinService())->nextUser($context, (int) $rule['id'], $pool, 'team') ?: $this->fallback($rule);
        }
        if ($strategy === 'round_robin') {
            $pool = $rule['pool'] ?? array();
            if (!is_array($pool)) {
                $pool = array();
            }
            $pool = array_map('intval', $pool);
            if (!$pool) {
                return $this->fallback($rule);
            }
            if ($preview) {
                return $pool[0];
            }
            return (new CrmRoundRobinService())->nextUser($context, (int) $rule['id'], $pool, 'default') ?: $this->fallback($rule);
        }
        if (in_array($strategy, array('territory', 'product', 'source', 'campaign'), true)) {
            // Field-based: use pool filtered implicitly by conditions; assign via round_robin pool or target user
            if (!empty($rule['target_user_id'])) {
                return (int) $rule['target_user_id'];
            }
            $pool = array_map('intval', $rule['pool'] ?? array());
            if ($pool) {
                if ($preview) {
                    return $pool[0];
                }
                return (new CrmRoundRobinService())->nextUser($context, (int) $rule['id'], $pool, $strategy) ?: $this->fallback($rule);
            }
        }
        if ($strategy === 'inherit') {
            $uid = (int) ($record['owner_user_id'] ?? 0);
            return $uid > 0 ? $uid : $this->fallback($rule);
        }
        return $this->fallback($rule);
    }

    protected function fallback(array $rule): ?int
    {
        $mode = $rule['fallback_mode'] ?? 'fallback_user';
        if ($mode === 'leave_unassigned') {
            return null;
        }
        $uid = (int) ($rule['fallback_user_id'] ?? 0);
        return $uid > 0 ? $uid : null;
    }

    protected function teamMembers(array $context, int $teamId): array
    {
        if ($teamId <= 0 || !$this->dbModel->tableExists('sales_team_members')) {
            return array();
        }
        $b = $this->dbModel->db()->table('sales_team_members')->where('team_id', $teamId);
        $rows = $b->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $uid = (int) ($r['user_id'] ?? 0);
            if ($uid > 0) {
                $out[] = $uid;
            }
        }
        return $out;
    }

    protected function applyOwner(array $context, string $entityType, int $entityId, int $userId, array $rule, array $record): bool
    {
        try {
            if ($entityType === 'lead') {
                $leads = new SalesLeadService();
                // Use assign with automation meta via reason string
                $leads->assign($context, $entityId, $userId, 'Assignment rule #' . $rule['id'] . ' · ' . $rule['strategy']);
                $this->stampLeadMeta($context, $entityId, $rule, $userId);
                return true;
            }
            if ($entityType === 'opportunity' || $entityType === 'crm_opportunity') {
                if (!$this->dbModel->tableExists('crm_opportunities')) {
                    return false;
                }
                $this->dbModel->db()->table('crm_opportunities')->where('id', $entityId)->update(array(
                    'owner_user_id' => $userId,
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
                try {
                    (new CrmTimelineService())->add($context, 'opportunity', $entityId, 'assignment', 'Assigned by rule #' . $rule['id'], array(
                        'rule_id' => $rule['id'],
                        'owner_user_id' => $userId,
                    ));
                } catch (\Throwable $e) {
                }
                return true;
            }
            if ($entityType === 'conversation') {
                (new CrmCommunicationService())->assign($context, $entityId, array('owner_user_id' => $userId));
                return true;
            }
        } catch (\Throwable $e) {
            return false;
        }
        return false;
    }

    protected function stampLeadMeta(array $context, int $leadId, array $rule, int $newOwnerId = 0): void
    {
        $upd = array();
        if ($this->dbModel->db()->fieldExists('last_assignment_rule_id', 'sales_leads')) {
            $upd['last_assignment_rule_id'] = (int) $rule['id'];
        }
        if ($this->dbModel->db()->fieldExists('last_assigned_at', 'sales_leads')) {
            $upd['last_assigned_at'] = date('Y-m-d H:i:s');
        }
        if ($upd) {
            $this->dbModel->db()->table('sales_leads')->where('id', $leadId)->update($upd);
        }
        try {
            if ($this->dbModel->tableExists('crm_lead_assignment_events')) {
                $prev = 0;
                if ($this->dbModel->db()->fieldExists('previous_owner_id', 'sales_leads')) {
                    $live = $this->dbModel->db()->table('sales_leads')->select('previous_owner_id')->where('id', $leadId)->get()->getRowArray();
                    $prev = (int) ($live['previous_owner_id'] ?? 0);
                }
                $this->dbModel->db()->table('crm_lead_assignment_events')->insert(array(
                    'company_id' => (int) ($context['company_id'] ?? 0),
                    'brand_id' => (int) ($context['brand_id'] ?? 0),
                    'lead_id' => $leadId,
                    'previous_owner_id' => $prev ?: null,
                    'new_owner_id' => $newOwnerId ?: null,
                    'rule_id' => (int) ($rule['id'] ?? 0) ?: null,
                    'assigned_by' => $this->dbModel->userId($context),
                    'source' => 'rule',
                    'reason' => (string) ($rule['name'] ?? ''),
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        } catch (\Throwable $e) {
        }
    }

    protected function logExecution(array $context, string $ruleType, int $ruleId, string $event, string $entityType, int $entityId, bool $matched, string $status, array $meta = array()): void
    {
        if (!$this->dbModel->tableExists('crm_automation_executions')) {
            return;
        }
        $execId = bin2hex(random_bytes(8));
        $chain = (string) ($meta['event_chain_id'] ?? $execId);
        try {
            $this->dbModel->db()->table('crm_automation_executions')->insert(array(
                'company_id' => (int) ($context['company_id'] ?? 0),
                'brand_id' => (int) ($context['brand_id'] ?? 0),
                'execution_id' => $execId,
                'event_chain_id' => $chain,
                'rule_id' => $ruleId,
                'rule_type' => $ruleType,
                'event_type' => $event,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'condition_matched' => $matched ? 1 : 0,
                'status' => $status,
                'actions_attempted' => $matched ? 1 : 0,
                'actions_succeeded' => $status === 'Succeeded' ? 1 : 0,
                'actions_failed' => $status === 'Failed' ? 1 : 0,
                'error_message' => isset($meta['error']) ? mb_substr((string) $meta['error'], 0, 480) : null,
                'metadata_json' => json_encode($meta),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
        }
    }

    protected function dto(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'rule_no' => (string) ($row['rule_no'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'entity_type' => (string) ($row['entity_type'] ?? 'lead'),
            'priority' => (int) ($row['priority'] ?? 100),
            'enabled' => !empty($row['enabled']),
            'stop_processing' => !empty($row['stop_processing']),
            'conditions' => json_decode((string) ($row['conditions_json'] ?? '{}'), true) ?: array(),
            'strategy' => (string) ($row['strategy'] ?? 'user'),
            'target_user_id' => (int) ($row['target_user_id'] ?? 0) ?: null,
            'target_team_id' => (int) ($row['target_team_id'] ?? 0) ?: null,
            'pool' => json_decode((string) ($row['pool_json'] ?? '[]'), true) ?: array(),
            'fallback_user_id' => (int) ($row['fallback_user_id'] ?? 0) ?: null,
            'fallback_mode' => (string) ($row['fallback_mode'] ?? 'fallback_user'),
            'respect_manual_override' => !empty($row['respect_manual_override']),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    protected function normalizeEntity(string $t): string
    {
        $t = strtolower(trim($t));
        $map = array(
            'lead' => 'lead', 'leads' => 'lead',
            'opportunity' => 'opportunity', 'crm_opportunity' => 'opportunity', 'opp' => 'opportunity',
            'conversation' => 'conversation', 'communication' => 'conversation',
        );
        return $map[$t] ?? 'lead';
    }

    protected function normalizeStrategy(string $s): string
    {
        $s = strtolower(trim($s));
        $allowed = array('user', 'team', 'round_robin', 'territory', 'product', 'source', 'campaign', 'inherit');
        return in_array($s, $allowed, true) ? $s : 'user';
    }

    protected function nextNo(array $context, string $prefix): string
    {
        $p = $prefix . '-' . date('Y') . '-';
        $b = $this->rules->db()->table('crm_assignment_rules');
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
            throw new \RuntimeException('Not allowed: view assignment rules', 403);
        }
    }

    protected function assertManage(array $context): void
    {
        if (!$this->access->can($context, 'automation.manage') && !$this->access->can($context, 'settings.manage') && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed: manage assignment rules', 403);
        }
    }
}
