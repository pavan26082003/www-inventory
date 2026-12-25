<?php

namespace App\Models\Crm;

class CrmContactModel extends CrmBaseModel
{
    protected $table = 'sales_contacts';

    public function listContacts(array $context, array $filters = array()): array
    {
        return $this->listRows($context, $filters, 200);
    }
}
