<?php

namespace App\Models\Crm;

/**
 * CRM leads live in sales_leads with origin_module = 'crm'.
 */
class CrmLeadModel extends CrmBaseModel
{
    protected $table = 'sales_leads';

    public function listCrmLeads(array $context, array $filters = array()): array
    {
        if (!$this->tableExists($this->table)) {
            return array();
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        if ($this->db->fieldExists('origin_module', $this->table)) {
            $builder->where('origin_module', 'crm');
        }
        if (!empty($filters['status'])) {
            $builder->where('status', $filters['status']);
        }
        if (!empty($filters['source'])) {
            $builder->where('source', $filters['source']);
        }
        if (!empty($filters['owner_user_id'])) {
            $builder->where('owner_user_id', (int) $filters['owner_user_id']);
        }
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('company_name', $q)
                ->orLike('name', $q)
                ->orLike('lead_no', $q)
                ->orLike('email', $q)
                ->orLike('phone', $q)
                ->groupEnd();
        }
        $this->applyClaimVisibility($builder, $context);
        $builder->orderBy('id', 'DESC')->limit(200);
        return $builder->get()->getResultArray();
    }

    public function countsByStatus(array $context): array
    {
        if (!$this->tableExists($this->table)) {
            return array();
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        if ($this->db->fieldExists('origin_module', $this->table)) {
            $builder->where('origin_module', 'crm');
        }
        $this->applyClaimVisibility($builder, $context);
        $builder->select('status, COUNT(*) AS cnt', false)->groupBy('status');
        $out = array();
        foreach ($builder->get()->getResultArray() as $row) {
            $out[(string) ($row['status'] ?? 'Unknown')] = (int) ($row['cnt'] ?? 0);
        }
        return $out;
    }

    protected function applyClaimVisibility($builder, array $context)
    {
        try {
            (new \App\Services\Crm\CrmLeadClaimService())->applyVisibility($builder, $context);
        } catch (\Throwable $e) {
        }
        return $builder;
    }
}
