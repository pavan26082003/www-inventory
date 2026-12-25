<?php

namespace App\Models\Crm;

class CrmSalesHandoffModel extends CrmBaseModel
{
    protected $table = 'crm_sales_handoffs';

    public function findByOpportunity(array $context, int $opportunityId): ?array
    {
        if ($opportunityId <= 0 || !$this->tableExists($this->table)) {
            return null;
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        $builder->where('opportunity_id', $opportunityId);
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }
}
