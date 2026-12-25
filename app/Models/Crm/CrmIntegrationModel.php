<?php

namespace App\Models\Crm;

class CrmIntegrationModel extends CrmBaseModel
{
    protected $table = 'crm_integrations';

    public function ensureCatalog(array $context): void
    {
        if (!$this->tableExists($this->table)) {
            return;
        }
        if (!empty($this->listRows($context, array(), 3))) {
            return;
        }
        $providers = array(
            array('provider' => 'facebook', 'display_name' => 'Facebook'),
            array('provider' => 'instagram', 'display_name' => 'Instagram'),
            array('provider' => 'whatsapp', 'display_name' => 'WhatsApp'),
            array('provider' => 'google', 'display_name' => 'Google Ads'),
            array('provider' => 'google-forms', 'display_name' => 'Google Lead Forms'),
            array('provider' => 'indiamart', 'display_name' => 'IndiaMART'),
            array('provider' => 'justdial', 'display_name' => 'Justdial'),
            array('provider' => 'tradeindia', 'display_name' => 'TradeIndia'),
        );
        foreach ($providers as $p) {
            try {
                $this->insertRow($context, $p);
            } catch (\Throwable $e) {
            }
        }
    }
}
