<?php

namespace App\Models\Crm;

class CrmCustomer360Model extends CrmBaseModel
{
    protected $table = 'crm_customer_360';

    public function forAccount(array $context, int $accountId): ?array
    {
        if ($accountId <= 0 || !$this->tableExists($this->table)) {
            return null;
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        $builder->where('account_id', $accountId);
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    public function buildLive(array $context, int $accountId): array
    {
        $accounts = new CrmAccountModel($this->db);
        $account = $accounts->findById($context, $accountId);
        $contacts = new CrmContactModel($this->db);
        $contactRows = array();
        if ($this->tableExists('sales_contacts')) {
            $b = $this->db->table('sales_contacts');
            $this->applyTenant($b, $context);
            if ($this->db->fieldExists('account_id', 'sales_contacts')) {
                $b->where('account_id', $accountId);
            }
            $contactRows = $b->limit(50)->get()->getResultArray();
        }
        return array(
            'account' => $account,
            'contacts' => $contactRows,
            'summary' => array(
                'contacts' => count($contactRows),
                'open_deals' => 0,
                'won_deals' => 0,
                'total_revenue' => 0,
            ),
            'timeline' => array(),
        );
    }
}
