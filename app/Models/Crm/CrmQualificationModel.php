<?php

namespace App\Models\Crm;

class CrmQualificationModel extends CrmBaseModel
{
    protected $table = 'crm_qualifications';

    public function forLead(array $context, int $leadId): ?array
    {
        if ($leadId <= 0 || !$this->tableExists($this->table)) {
            return null;
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        $builder->where('lead_id', $leadId);
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }
}
