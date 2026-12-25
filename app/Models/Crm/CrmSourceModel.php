<?php

namespace App\Models\Crm;

class CrmSourceModel extends CrmBaseModel
{
    protected $table = 'crm_lead_sources';

    public function ensureDefaults(array $context): void
    {
        if (!$this->tableExists($this->table)) {
            return;
        }
        $existing = $this->listRows($context, array(), 5);
        if (!empty($existing)) {
            return;
        }
        $defaults = array(
            array('code' => 'facebook', 'name' => 'Facebook', 'channel_group' => 'Meta'),
            array('code' => 'instagram', 'name' => 'Instagram', 'channel_group' => 'Meta'),
            array('code' => 'whatsapp', 'name' => 'WhatsApp', 'channel_group' => 'Meta'),
            array('code' => 'google_ads', 'name' => 'Google Ads', 'channel_group' => 'Google'),
            array('code' => 'indiamart', 'name' => 'IndiaMART', 'channel_group' => 'Marketplace'),
            array('code' => 'justdial', 'name' => 'Justdial', 'channel_group' => 'Marketplace'),
            array('code' => 'tradeindia', 'name' => 'TradeIndia', 'channel_group' => 'Marketplace'),
            array('code' => 'website', 'name' => 'Website', 'channel_group' => 'Organic'),
            array('code' => 'referral', 'name' => 'Referral', 'channel_group' => 'Organic'),
            array('code' => 'walk_in', 'name' => 'Walk-in', 'channel_group' => 'Organic'),
            array('code' => 'manual', 'name' => 'Manual', 'channel_group' => 'Organic'),
        );
        foreach ($defaults as $i => $row) {
            try {
                $this->insertRow($context, $row);
            } catch (\Throwable $e) {
                // ignore duplicates
            }
        }
    }
}
