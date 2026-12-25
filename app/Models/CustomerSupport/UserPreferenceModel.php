<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Personal Customer Support preferences. Brand + person scoped.
 * PHP 7.4.33 compatible.
 */
class UserPreferenceModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_user_preferences';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    public function isReady()
    {
        return $this->db->tableExists($this->table);
    }

    public function allForPerson($personId)
    {
        if (!$this->isReady() || (int) $personId <= 0) {
            return array();
        }

        $rows = $this->db->table($this->table)
            ->where('workspace_id', (int) BrandContext::current()->getBrandId())
            ->where('person_id', (int) $personId)
            ->get()
            ->getResultArray();

        $out = array();
        foreach ($rows as $row) {
            $decoded = json_decode((string) $row['preference_value_json'], true);
            $out[(string) $row['preference_key']] = $decoded;
        }

        return $out;
    }

    public function put($personId, $key, $value)
    {
        $now = date('Y-m-d H:i:s');
        $brandId = (int) BrandContext::current()->getBrandId();
        $existing = $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('person_id', (int) $personId)
            ->where('preference_key', (string) $key)
            ->get()
            ->getRowArray();

        $payload = array(
            'preference_value_json' => json_encode($value),
            'updated_at' => $now
        );

        if ($existing) {
            $this->db->table($this->table)
                ->where('id', (int) $existing['id'])
                ->update($payload);
            return;
        }

        $payload['workspace_id'] = method_exists($this, 'resolveWorkspaceId') ? $this->resolveWorkspaceId($brandId) : \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId);
        $payload['person_id'] = (int) $personId;
        $payload['preference_key'] = (string) $key;
        $payload['created_at'] = $now;
        $this->db->table($this->table)->insert($payload);
    }

    public function remove($personId, $key)
    {
        $this->db->table($this->table)
            ->where('workspace_id', (int) BrandContext::current()->getBrandId())
            ->where('person_id', (int) $personId)
            ->where('preference_key', (string) $key)
            ->delete();
    }
}
