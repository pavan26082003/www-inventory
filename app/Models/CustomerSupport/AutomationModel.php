<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 12 Automation persistence (existing cs_automation_* tables).
 * PHP 7.4.33 compatible.
 */
class AutomationModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_automation_rules';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    public function __construct()
    {
        parent::__construct();
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isReady()
    {
        foreach (array(
            'cs_automation_rules',
            'cs_automation_conditions',
            'cs_automation_actions',
            'cs_automation_runs'
        ) as $table) {
            if (!$this->db->tableExists($table)) {
                return false;
            }
        }
        return true;
    }

    public function listRules($enabledOnly = false)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_automation_rules')
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false);

        if ($enabledOnly) {
            $builder->where('enabled', 1);
        }

        return $builder
            ->orderBy('priority', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function listRulesForEvent($eventKey, $enabledOnly = true)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_automation_rules')
            ->where('workspace_id', $this->brandId())
            ->where('event', (string) $eventKey)
            ->where('deleted_at IS NULL', null, false);

        if ($enabledOnly) {
            $builder->where('enabled', 1);
        }

        return $builder
            ->orderBy('priority', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getRule($ruleId)
    {
        $ruleId = (int) $ruleId;
        if ($ruleId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_automation_rules')
            ->where('id', $ruleId)
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function getConditions($ruleId)
    {
        return $this->db->table('cs_automation_conditions')
            ->where('rule_id', (int) $ruleId)
            ->orderBy('condition_group', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getActions($ruleId)
    {
        return $this->db->table('cs_automation_actions')
            ->where('rule_id', (int) $ruleId)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function saveRule(array $rule, array $conditions, array $actions, $actorId = null)
    {
        $now = date('Y-m-d H:i:s');
        $ruleId = !empty($rule['id']) ? (int) $rule['id'] : 0;

        $payload = array(
            'support_brand_id' => $this->brandId(),
            'name' => trim((string) (isset($rule['name']) ? $rule['name'] : '')),
            'event' => trim((string) (isset($rule['event']) ? $rule['event'] : '')),
            'description' => isset($rule['description']) ? (string) $rule['description'] : null,
            'priority' => isset($rule['priority']) ? (int) $rule['priority'] : 100,
            'enabled' => !empty($rule['enabled']) ? 1 : 0,
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        if ($payload['name'] === '' || $payload['event'] === '') {
            throw new \InvalidArgumentException('Rule name and event are required.');
        }

        if ($ruleId > 0) {
            $existing = $this->getRule($ruleId);
            if (!$existing) {
                throw new \RuntimeException('Automation rule was not found.');
            }
            $this->db->table('cs_automation_rules')
                ->where('id', $ruleId)
                ->where('workspace_id', $this->brandId())
                ->update($payload);
        } else {
            $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
            $payload['created_at'] = $now;
            $this->db->table('cs_automation_rules')->insert($payload);
            $ruleId = (int) $this->db->insertID();
        }

        $this->db->table('cs_automation_conditions')->where('rule_id', $ruleId)->delete();
        $this->db->table('cs_automation_actions')->where('rule_id', $ruleId)->delete();

        $group = 1;
        $sort = 0;
        foreach ($conditions as $condition) {
            $field = isset($condition['field_name']) ? trim((string) $condition['field_name']) : '';
            $operator = isset($condition['operator']) ? trim((string) $condition['operator']) : '';
            if ($field === '' || $operator === '') {
                continue;
            }
            $this->db->table('cs_automation_conditions')->insert(array(
                'rule_id' => $ruleId,
                'field_name' => $field,
                'operator' => $operator,
                'comparison_value' => isset($condition['comparison_value'])
                    ? (string) $condition['comparison_value']
                    : null,
                'condition_group' => isset($condition['condition_group'])
                    ? max(1, (int) $condition['condition_group'])
                    : $group,
                'sort_order' => isset($condition['sort_order'])
                    ? (int) $condition['sort_order']
                    : $sort,
                'created_at' => $now
            ));
            $sort++;
        }

        $sort = 0;
        foreach ($actions as $action) {
            $type = isset($action['action_type']) ? trim((string) $action['action_type']) : '';
            if ($type === '') {
                continue;
            }
            $this->db->table('cs_automation_actions')->insert(array(
                'rule_id' => $ruleId,
                'action_type' => $type,
                'action_value' => isset($action['action_value'])
                    ? (string) $action['action_value']
                    : null,
                'sort_order' => isset($action['sort_order'])
                    ? (int) $action['sort_order']
                    : $sort,
                'created_at' => $now
            ));
            $sort++;
        }

        return $ruleId;
    }

    public function softDeleteRule($ruleId, $actorId = null)
    {
        $rule = $this->getRule($ruleId);
        if (!$rule) {
            throw new \RuntimeException('Automation rule was not found.');
        }

        $this->db->table('cs_automation_rules')
            ->where('id', (int) $ruleId)
            ->where('workspace_id', $this->brandId())
            ->update(array(
                'deleted_at' => date('Y-m-d H:i:s'),
                'enabled' => 0,
                'updated_by_id' => $actorId !== null ? (string) $actorId : null,
                'updated_at' => date('Y-m-d H:i:s')
            ));

        return true;
    }

    /**
     * Flip enabled without rewriting conditions or actions.
     *
     * @param int $ruleId
     * @param bool $enabled
     * @param string|null $actorId
     * @return bool
     */
    public function setEnabled($ruleId, $enabled, $actorId = null)
    {
        $rule = $this->getRule($ruleId);
        if (!$rule) {
            throw new \RuntimeException('Automation rule was not found.');
        }

        $this->db->table('cs_automation_rules')
            ->where('id', (int) $ruleId)
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false)
            ->update(array(
                'enabled' => $enabled ? 1 : 0,
                'updated_by_id' => $actorId !== null ? (string) $actorId : null,
                'updated_at' => date('Y-m-d H:i:s')
            ));

        return true;
    }

    /**
     * Copy a rule as a disabled draft. Execution history is not copied.
     *
     * @param int $ruleId
     * @param string|null $actorId
     * @return int
     */
    public function duplicateRule($ruleId, $actorId = null)
    {
        $rule = $this->getRule($ruleId);
        if (!$rule) {
            throw new \RuntimeException('Automation rule was not found.');
        }

        $name = 'Copy of ' . (isset($rule['name']) ? (string) $rule['name'] : 'rule');
        if (strlen($name) > 255) {
            $name = substr($name, 0, 255);
        }

        return $this->saveRule(
            array(
                'name' => $name,
                'event' => isset($rule['event']) ? $rule['event'] : '',
                'description' => isset($rule['description']) ? $rule['description'] : '',
                'priority' => isset($rule['priority']) ? (int) $rule['priority'] : 100,
                'enabled' => 0
            ),
            $this->getConditions($ruleId),
            $this->getActions($ruleId),
            $actorId
        );
    }

    public function createRun(array $data)
    {
        $payload = array(
            'rule_id' => (int) $data['rule_id'],
            'ticket_id' => !empty($data['ticket_id']) ? (int) $data['ticket_id'] : null,
            'status' => isset($data['status']) ? (string) $data['status'] : 'Pending',
            'started_at' => isset($data['started_at']) ? $data['started_at'] : date('Y-m-d H:i:s'),
            'completed_at' => isset($data['completed_at']) ? $data['completed_at'] : null,
            'result_json' => isset($data['result_json']) ? (string) $data['result_json'] : null,
            'error_message' => isset($data['error_message']) ? (string) $data['error_message'] : null,
            'created_at' => date('Y-m-d H:i:s')
        );

        $this->db->table('cs_automation_runs')->insert($payload);
        return (int) $this->db->insertID();
    }

    public function updateRun($runId, array $data)
    {
        $payload = array();
        foreach (array('status', 'completed_at', 'result_json', 'error_message', 'started_at') as $key) {
            if (array_key_exists($key, $data)) {
                $payload[$key] = $data[$key];
            }
        }
        if (empty($payload)) {
            return;
        }

        $this->db->table('cs_automation_runs')
            ->where('id', (int) $runId)
            ->update($payload);
    }

    public function listRuns($limit = 50, $offset = 0)
    {
        if (!$this->isReady()) {
            return array();
        }

        return $this->db->table('cs_automation_runs r')
            ->select('r.*, ar.name AS rule_name, ar.event AS event_key, t.ticket_number')
            ->join('cs_automation_rules ar', 'ar.id = r.rule_id', 'left')
            ->join('cs_tickets t', 't.id = r.ticket_id', 'left')
            ->where('ar.workspace_id', $this->brandId())
            ->orderBy('r.id', 'DESC')
            ->limit(max(1, min(200, (int) $limit)), max(0, (int) $offset))
            ->get()
            ->getResultArray();
    }

    public function countRecentSuccessfulTimeRuns($ruleId, $ticketId, $withinSeconds)
    {
        $since = date('Y-m-d H:i:s', time() - max(60, (int) $withinSeconds));

        return (int) $this->db->table('cs_automation_runs')
            ->where('rule_id', (int) $ruleId)
            ->where('ticket_id', (int) $ticketId)
            ->whereIn('status', array('Completed', 'PartiallyCompleted', 'Matched'))
            ->where('created_at >=', $since)
            ->countAllResults();
    }
}
