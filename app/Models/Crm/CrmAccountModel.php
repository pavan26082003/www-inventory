<?php

namespace App\Models\Crm;

class CrmAccountModel extends CrmBaseModel
{
    protected $table = 'sales_accounts';

    public function listCrmAccounts(array $context, array $filters = array()): array
    {
        if (!$this->tableExists($this->table)) {
            return array();
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        if ($this->db->fieldExists('origin_module', $this->table)) {
            $builder->where(
                "(origin_module = 'crm' OR origin_module IS NULL OR origin_module = '')",
                null,
                false
            );
        }
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()->like('name', $q)->orLike('email', $q)->orLike('phone', $q)->groupEnd();
        }
        $builder->orderBy('id', 'DESC')->limit(200);
        return $builder->get()->getResultArray();
    }
}
