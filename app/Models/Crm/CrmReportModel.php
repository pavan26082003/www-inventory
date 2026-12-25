<?php

namespace App\Models\Crm;

class CrmReportModel extends CrmBaseModel
{
    protected $table = 'crm_saved_reports';

    public function listByModule(array $context, string $module = 'crm'): array
    {
        if (!$this->tableExists($this->table)) {
            return array();
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        $builder->where('module_key', $module)->orderBy('is_favorite', 'DESC')->orderBy('id', 'DESC');
        return $builder->get()->getResultArray();
    }
}
