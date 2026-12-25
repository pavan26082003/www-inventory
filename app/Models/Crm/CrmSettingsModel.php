<?php

namespace App\Models\Crm;

class CrmSettingsModel extends CrmBaseModel
{
    protected $table = 'crm_settings';

    public function getSection(array $context, string $section): array
    {
        if (!$this->tableExists($this->table) || $section === '') {
            return array();
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        $builder->where('section_key', $section);
        $row = $builder->get()->getRowArray();
        if (!$row) {
            return array();
        }
        $json = json_decode((string) ($row['settings_json'] ?? '{}'), true);
        return is_array($json) ? $json : array();
    }

    public function saveSection(array $context, string $section, array $settings): bool
    {
        if (!$this->tableExists($this->table) || $section === '') {
            return false;
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        $builder->where('section_key', $section);
        $existing = $builder->get()->getRowArray();
        $payload = array(
            'section_key' => $section,
            'settings_json' => json_encode($settings),
            'updated_by' => $this->userId($context),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($existing) {
            return $this->updateRow($context, (int) $existing['id'], $payload);
        }
        $this->insertRow($context, $payload);
        return true;
    }
}
