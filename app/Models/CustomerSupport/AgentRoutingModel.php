<?php

namespace App\Models\CustomerSupport;

/**
 * AgentRoutingModel
 *
 * Build 10E persistence for agent presence, capacity, skills and routing audit.
 * All data remains inside the central Customer Support database.
 *
 * PHP 7.4.33 compatible.
 */
class AgentRoutingModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_agent_skills';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $memberFields = null;

    public function hasMemberField($field)
    {
        if ($this->memberFields === null) {
            try {
                $this->memberFields = $this->db->getFieldNames('cs_team_members');
            } catch (\Throwable $e) {
                $this->memberFields = array();
            }
        }

        return in_array((string) $field, $this->memberFields, true);
    }

    public function skillsReady()
    {
        return $this->db->tableExists('cs_agent_skills');
    }

    public function auditReady()
    {
        return $this->db->tableExists('cs_agent_routing_audit');
    }

    public function updateMemberRoutingFields($memberId, $brandId, array $data)
    {
        $allowed = array(
            'presence_status',
            'max_active_tickets',
            'is_primary_team'
        );

        $update = array();

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data) && $this->hasMemberField($field)) {
                $update[$field] = $data[$field];
            }
        }

        if (empty($update)) {
            return true;
        }

        if (array_key_exists('updated_by_id', $data)) {
            $update['updated_by_id'] = $data['updated_by_id'];
        }

        $update['updated_at'] = date('Y-m-d H:i:s');

        return (bool) $this->db
            ->table('cs_team_members')
            ->where('id', (int) $memberId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('deleted_at IS NULL', null, false)
            ->update($update);
    }

    public function clearOtherPrimaryTeams($personId, $memberId, $brandId, $updatedBy = null)
    {
        if (!$this->hasMemberField('is_primary_team')) {
            return true;
        }

        $data = array(
            'is_primary_team' => 0,
            'updated_at' => date('Y-m-d H:i:s')
        );

        if ($updatedBy !== null && $updatedBy !== '') {
            $data['updated_by_id'] = (string) $updatedBy;
        }

        return (bool) $this->db
            ->table('cs_team_members')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('person_id', (int) $personId)
            ->where('id !=', (int) $memberId)
            ->where('deleted_at IS NULL', null, false)
            ->update($data);
    }

    public function hasPrimaryTeam($personId, $brandId)
    {
        if (!$this->hasMemberField('is_primary_team')) {
            return false;
        }

        return $this->db
            ->table('cs_team_members')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('person_id', (int) $personId)
            ->where('is_primary_team', 1)
            ->where('deleted_at IS NULL', null, false)
            ->countAllResults() > 0;
    }

    public function getWorkloadMap(array $personIds, $brandId)
    {
        $result = array();
        $personIds = array_values(array_unique(array_filter(array_map('intval', $personIds))));

        if (empty($personIds)) {
            return $result;
        }

        $rows = $this->db
            ->table('cs_tickets')
            ->select(
                "assigned_person_id,
                 SUM(CASE WHEN status IN ('New','Open','In Progress','Pending Customer') THEN 1 ELSE 0 END) AS open_tickets,
                 COUNT(*) AS assigned_tickets",
                false
            )
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->whereIn('assigned_person_id', $personIds)
            ->where('deleted_at IS NULL', null, false)
            ->groupBy('assigned_person_id')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $personId = isset($row['assigned_person_id'])
                ? (int) $row['assigned_person_id']
                : 0;

            if ($personId <= 0) {
                continue;
            }

            $result[$personId] = array(
                'open_tickets' => isset($row['open_tickets']) ? (int) $row['open_tickets'] : 0,
                'assigned_tickets' => isset($row['assigned_tickets']) ? (int) $row['assigned_tickets'] : 0
            );
        }

        return $result;
    }

    public function getSkillsMap(array $personIds, $brandId)
    {
        $result = array();
        $personIds = array_values(array_unique(array_filter(array_map('intval', $personIds))));

        if (empty($personIds) || !$this->skillsReady()) {
            return $result;
        }

        $rows = $this->db
            ->table('cs_agent_skills')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->whereIn('person_id', $personIds)
            ->where('status', 'Active')
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('proficiency_level', 'DESC')
            ->orderBy('skill_label', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $personId = isset($row['person_id']) ? (int) $row['person_id'] : 0;
            if ($personId <= 0) {
                continue;
            }

            if (!isset($result[$personId])) {
                $result[$personId] = array();
            }

            $result[$personId][] = array(
                'id' => isset($row['id']) ? (int) $row['id'] : 0,
                'type' => isset($row['skill_type']) ? strtolower((string) $row['skill_type']) : '',
                'key' => isset($row['skill_key']) ? (string) $row['skill_key'] : '',
                'label' => isset($row['skill_label']) ? (string) $row['skill_label'] : '',
                'product_id' => !empty($row['product_id']) ? (int) $row['product_id'] : null,
                'level' => isset($row['proficiency_level']) ? (int) $row['proficiency_level'] : 1,
                'primary' => !empty($row['is_primary'])
            );
        }

        return $result;
    }

    public function replaceSkills($personId, $brandId, array $skills, $updatedBy = null)
    {
        if (!$this->skillsReady()) {
            return empty($skills);
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            $inactive = array(
                'status' => 'Inactive',
                'deleted_at' => $now,
                'updated_at' => $now
            );

            if ($updatedBy !== null && $updatedBy !== '') {
                $inactive['updated_by_id'] = (string) $updatedBy;
            }

            $this->db
                ->table('cs_agent_skills')
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->where('person_id', (int) $personId)
                ->where('deleted_at IS NULL', null, false)
                ->update($inactive);

            foreach ($skills as $skill) {
                $row = array(
                    'workspace_id' => $this->resolveWorkspaceId($brandId),
                    'person_id' => (int) $personId,
                    'skill_type' => strtoupper((string) $skill['type']),
                    'skill_key' => (string) $skill['key'],
                    'skill_label' => (string) $skill['label'],
                    'product_id' => !empty($skill['product_id']) ? (int) $skill['product_id'] : null,
                    'proficiency_level' => isset($skill['level']) ? (int) $skill['level'] : 1,
                    'is_primary' => !empty($skill['primary']) ? 1 : 0,
                    'status' => 'Active',
                    'created_by_id' => $updatedBy,
                    'updated_by_id' => $updatedBy,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null
                );

                $this->db->table('cs_agent_skills')->insert($row);
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                return false;
            }

            $this->db->transCommit();
            return true;

        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function getActiveProducts($brandId)
    {
        if (!$this->db->tableExists('cs_products')) {
            return array();
        }

        return $this->db
            ->table('cs_products')
            ->select('id, product_code, product_name')
            ->where('deleted_at IS NULL', null, false)
            ->where('status', 'Active')
            ->groupStart()
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd()
            ->orderBy('product_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function logAudit($brandId, $teamId, $memberId, $personId, $actionType, array $before, array $after, $changedBy = null)
    {
        if (!$this->auditReady()) {
            return true;
        }

        return (bool) $this->db
            ->table('cs_agent_routing_audit')
            ->insert(array(
                'workspace_id' => $this->resolveWorkspaceId($brandId),
                'team_id' => (int) $teamId,
                'team_member_id' => (int) $memberId,
                'person_id' => (int) $personId,
                'action_type' => (string) $actionType,
                'before_json' => json_encode($before),
                'after_json' => json_encode($after),
                'changed_by_id' => $changedBy,
                'created_at' => date('Y-m-d H:i:s')
            ));
    }
}
