<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 13 pause rules and escalation rules/actions.
 *
 * Owns cs_sla_pause_rules, cs_sla_escalation_rules and
 * cs_sla_escalation_actions. Escalation execution itself reuses the existing
 * AssignmentService / TicketService / Build 12 AutomationService.
 *
 * PHP 7.4.33 compatible.
 */
class SlaEscalationModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_sla_escalation_rules';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    const TRIGGER_AT_RISK = 'AT_RISK';
    const TRIGGER_BREACHED = 'BREACHED';

    const ACTION_ESCALATE_TEAM = 'ESCALATE_TEAM';
    const ACTION_INCREASE_PRIORITY = 'INCREASE_PRIORITY';
    const ACTION_ADD_INTERNAL_NOTE = 'ADD_INTERNAL_NOTE';
    const ACTION_NOTIFY_MANAGER = 'NOTIFY_MANAGER';
    const ACTION_TRIGGER_AUTOMATION = 'TRIGGER_AUTOMATION';

    public function __construct()
    {
        parent::__construct();
    }

    public static function triggerStates()
    {
        return array(self::TRIGGER_AT_RISK, self::TRIGGER_BREACHED);
    }

    public static function actionTypes()
    {
        return array(
            self::ACTION_ESCALATE_TEAM,
            self::ACTION_INCREASE_PRIORITY,
            self::ACTION_ADD_INTERNAL_NOTE,
            self::ACTION_NOTIFY_MANAGER,
            self::ACTION_TRIGGER_AUTOMATION
        );
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isReady()
    {
        foreach (array(
            'cs_sla_pause_rules',
            'cs_sla_escalation_rules',
            'cs_sla_escalation_actions'
        ) as $table) {
            if (!$this->db->tableExists($table)) {
                return false;
            }
        }

        return true;
    }

    /* ------------------------------------------------------------------
     | Pause rules
     |------------------------------------------------------------------ */

    public function listPauseRules($activeOnly = false)
    {
        if (!$this->db->tableExists('cs_sla_pause_rules')) {
            return array();
        }

        $builder = $this->db->table('cs_sla_pause_rules')
            ->where('deleted_at IS NULL', null, false)
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd();

        if ($activeOnly) {
            $builder->where('status', 'Active');
        }

        return $builder
            ->orderBy('ticket_status', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Most specific active pause rule for a status: policy-specific first,
     * then brand-specific, then global.
     */
    public function findPauseRule($ticketStatus, $policyId = null)
    {
        $ticketStatus = trim((string) $ticketStatus);

        if ($ticketStatus === '' || !$this->db->tableExists('cs_sla_pause_rules')) {
            return null;
        }

        $rows = $this->db->table('cs_sla_pause_rules')
            ->where('ticket_status', $ticketStatus)
            ->where('status', 'Active')
            ->where('deleted_at IS NULL', null, false)
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return null;
        }

        $policyId = $policyId !== null ? (int) $policyId : 0;
        $best = null;
        $bestScore = -1;

        foreach ($rows as $row) {
            $rowPolicyId = isset($row['sla_policy_id']) && $row['sla_policy_id'] !== null
                ? (int) $row['sla_policy_id']
                : 0;

            if ($rowPolicyId > 0 && $rowPolicyId !== $policyId) {
                continue;
            }

            $score = 0;

            if ($rowPolicyId > 0) {
                $score += 4;
            }

            if (!empty($row['workspace_id'])) {
                $score += 2;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $row;
            }
        }

        return $best;
    }

    public function savePauseRule(array $data, $actorId = null)
    {
        if (!$this->db->tableExists('cs_sla_pause_rules')) {
            throw new \RuntimeException(
                'Build 13 pause rule table is not installed.'
            );
        }

        $ticketStatus = trim((string) (isset($data['ticket_status']) ? $data['ticket_status'] : ''));

        if ($ticketStatus === '') {
            throw new \InvalidArgumentException('A ticket status is required.');
        }

        $now = date('Y-m-d H:i:s');
        $ruleId = isset($data['id']) ? (int) $data['id'] : 0;
        $policyId = isset($data['sla_policy_id']) ? (int) $data['sla_policy_id'] : 0;

        $payload = array(
            'sla_policy_id' => $policyId > 0 ? $policyId : null,
            'ticket_status' => $ticketStatus,
            'label' => isset($data['label']) && trim((string) $data['label']) !== ''
                ? trim((string) $data['label'])
                : $ticketStatus,
            'pause_first_response' => !empty($data['pause_first_response']) ? 1 : 0,
            'pause_next_response' => !empty($data['pause_next_response']) ? 1 : 0,
            'pause_resolution' => !empty($data['pause_resolution']) ? 1 : 0,
            'status' => isset($data['status']) && (string) $data['status'] === 'Inactive'
                ? 'Inactive'
                : 'Active',
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        if ($ruleId > 0) {
            $this->db->table('cs_sla_pause_rules')
                ->where('id', $ruleId)
                ->where('deleted_at IS NULL', null, false)
                ->update($payload);

            return $ruleId;
        }

        $duplicate = $this->db->table('cs_sla_pause_rules')
            ->where('ticket_status', $ticketStatus)
            ->where('workspace_id', $this->brandId() > 0 ? $this->brandId() : null)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if ($duplicate && $policyId <= 0) {
            $this->db->table('cs_sla_pause_rules')
                ->where('id', (int) $duplicate['id'])
                ->update($payload);

            return (int) $duplicate['id'];
        }

        $payload['workspace_id'] = $this->requireWorkspaceId();
        $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
        $payload['created_at'] = $now;

        $this->db->table('cs_sla_pause_rules')->insert($payload);

        return (int) $this->db->insertID();
    }

    public function softDeletePauseRule($ruleId, $actorId = null)
    {
        $ruleId = (int) $ruleId;

        if ($ruleId <= 0 || !$this->db->tableExists('cs_sla_pause_rules')) {
            return false;
        }

        $now = date('Y-m-d H:i:s');

        return (bool) $this->db->table('cs_sla_pause_rules')
            ->where('id', $ruleId)
            ->update(array(
                'deleted_at' => $now,
                'updated_by_id' => $actorId !== null ? (string) $actorId : null,
                'updated_at' => $now
            ));
    }

    /* ------------------------------------------------------------------
     | Escalation rules
     |------------------------------------------------------------------ */

    public function listEscalationRules($activeOnly = false)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_sla_escalation_rules')
            ->where('deleted_at IS NULL', null, false)
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd();

        if ($activeOnly) {
            $builder->where('status', 'Active');
        }

        $rules = $builder
            ->orderBy('priority_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rules as $index => $rule) {
            $rules[$index]['actions'] = $this->getActions((int) $rule['id']);
        }

        return $rules;
    }

    /**
     * Active rules for one SLA transition, ordered deterministically.
     */
    public function findEscalationRules($triggerState, $metric, $policyId = null)
    {
        if (!$this->isReady()) {
            return array();
        }

        $triggerState = strtoupper(trim((string) $triggerState));
        $metric = strtoupper(trim((string) $metric));

        $rules = $this->db->table('cs_sla_escalation_rules')
            ->where('trigger_state', $triggerState)
            ->where('status', 'Active')
            ->where('deleted_at IS NULL', null, false)
            ->groupStart()
            ->where('metric', $metric)
            ->orWhere('metric', 'ANY')
            ->groupEnd()
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd()
            ->orderBy('priority_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $policyId = $policyId !== null ? (int) $policyId : 0;
        $matched = array();

        foreach ($rules as $rule) {
            $rulePolicyId = isset($rule['sla_policy_id']) && $rule['sla_policy_id'] !== null
                ? (int) $rule['sla_policy_id']
                : 0;

            if ($rulePolicyId > 0 && $rulePolicyId !== $policyId) {
                continue;
            }

            $rule['actions'] = $this->getActions((int) $rule['id']);
            $matched[] = $rule;
        }

        return $matched;
    }

    public function getEscalationRule($ruleId)
    {
        $ruleId = (int) $ruleId;

        if ($ruleId <= 0 || !$this->isReady()) {
            return null;
        }

        $rule = $this->db->table('cs_sla_escalation_rules')
            ->where('id', $ruleId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$rule) {
            return null;
        }

        $rule['actions'] = $this->getActions($ruleId);

        return $rule;
    }

    public function getActions($ruleId)
    {
        $ruleId = (int) $ruleId;

        if ($ruleId <= 0 || !$this->db->tableExists('cs_sla_escalation_actions')) {
            return array();
        }

        return $this->db->table('cs_sla_escalation_actions')
            ->where('escalation_rule_id', $ruleId)
            ->orderBy('run_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function saveEscalationRule(array $data, array $actions, $actorId = null)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException(
                'Build 13 escalation tables are not installed.'
            );
        }

        $name = trim((string) (isset($data['name']) ? $data['name'] : ''));

        if ($name === '') {
            throw new \InvalidArgumentException('Escalation rule name is required.');
        }

        $triggerState = strtoupper(trim((string) (isset($data['trigger_state']) ? $data['trigger_state'] : '')));

        if (!in_array($triggerState, self::triggerStates(), true)) {
            $triggerState = self::TRIGGER_BREACHED;
        }

        $metric = strtoupper(trim((string) (isset($data['metric']) ? $data['metric'] : 'ANY')));
        $allowedMetrics = array_merge(SlaPolicyModel::metrics(), array('ANY'));

        if (!in_array($metric, $allowedMetrics, true)) {
            $metric = 'ANY';
        }

        $now = date('Y-m-d H:i:s');
        $ruleId = isset($data['id']) ? (int) $data['id'] : 0;
        $policyId = isset($data['sla_policy_id']) ? (int) $data['sla_policy_id'] : 0;

        $payload = array(
            'sla_policy_id' => $policyId > 0 ? $policyId : null,
            'name' => $name,
            'description' => isset($data['description'])
                ? trim((string) $data['description'])
                : null,
            'metric' => $metric,
            'trigger_state' => $triggerState,
            'priority_order' => isset($data['priority_order'])
                ? (int) $data['priority_order']
                : 100,
            'status' => isset($data['status']) && (string) $data['status'] === 'Inactive'
                ? 'Inactive'
                : 'Active',
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        if ($ruleId > 0) {
            $this->db->table('cs_sla_escalation_rules')
                ->where('id', $ruleId)
                ->where('deleted_at IS NULL', null, false)
                ->update($payload);
        } else {
            $payload['workspace_id'] = $this->requireWorkspaceId();
            $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
            $payload['created_at'] = $now;

            $this->db->table('cs_sla_escalation_rules')->insert($payload);
            $ruleId = (int) $this->db->insertID();
        }

        if ($ruleId <= 0) {
            throw new \RuntimeException('Unable to save the escalation rule.');
        }

        $this->replaceActions($ruleId, $actions);

        return $ruleId;
    }

    protected function replaceActions($ruleId, array $actions)
    {
        $ruleId = (int) $ruleId;
        $now = date('Y-m-d H:i:s');

        $this->db->table('cs_sla_escalation_actions')
            ->where('escalation_rule_id', $ruleId)
            ->delete();

        $rows = array();
        $order = 1;

        foreach ($actions as $action) {
            if (!is_array($action)) {
                continue;
            }

            $type = strtoupper(trim((string) (isset($action['action_type']) ? $action['action_type'] : '')));

            if (!in_array($type, self::actionTypes(), true)) {
                continue;
            }

            $value = isset($action['action_value']) ? $action['action_value'] : null;

            if (is_array($value)) {
                $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $value = $encoded !== false ? $encoded : null;
            } elseif ($value !== null) {
                $value = trim((string) $value);
            }

            $rows[] = array(
                'escalation_rule_id' => $ruleId,
                'action_type' => $type,
                'action_value' => $value !== '' ? $value : null,
                'run_order' => $order,
                'created_at' => $now,
                'updated_at' => $now
            );

            $order++;
        }

        if (empty($rows)) {
            return true;
        }

        return (bool) $this->db->table('cs_sla_escalation_actions')->insertBatch($rows);
    }

    public function softDeleteEscalationRule($ruleId, $actorId = null)
    {
        $ruleId = (int) $ruleId;

        if ($ruleId <= 0 || !$this->isReady()) {
            return false;
        }

        $now = date('Y-m-d H:i:s');

        return (bool) $this->db->table('cs_sla_escalation_rules')
            ->where('id', $ruleId)
            ->update(array(
                'deleted_at' => $now,
                'updated_by_id' => $actorId !== null ? (string) $actorId : null,
                'updated_at' => $now
            ));
    }
}
