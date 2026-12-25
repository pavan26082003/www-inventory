<?php

namespace App\Models\Crm;

class CrmCommunicationModel extends CrmBaseModel
{
    protected $table = 'crm_communications';

    public function listThreads(array $context, array $filters = array()): array
    {
        return $this->listRows($context, $filters, 100);
    }

    public function messages(array $context, int $communicationId): array
    {
        if (!$this->tableExists('crm_communication_messages') || $communicationId <= 0) {
            return array();
        }
        $builder = $this->db->table('crm_communication_messages');
        $this->applyTenant($builder, $context);
        $builder->where('communication_id', $communicationId)->orderBy('id', 'ASC');
        return $builder->get()->getResultArray();
    }
}
