<?php

namespace App\Models\Crm;

class CrmActivityModel extends CrmBaseModel
{
    protected $table = 'sales_activities';

    public function listActivities(array $context, array $filters = array()): array
    {
        return $this->listRows($context, $filters, 200);
    }
}
