<?php

namespace App\Models\CustomerSupport;

/**
 * Sanitized configuration audit.
 * PHP 7.4.33 compatible.
 */
class SettingAuditModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_setting_audit';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = array();

    public function isReady()
    {
        return $this->db->tableExists($this->table);
    }

    public function insertAudit(array $row)
    {
        if (!$this->isReady()) {
            return 0;
        }

        $this->db->table($this->table)->insert($row);
        return (int) $this->db->insertID();
    }

    public function latestForBrand($brandId)
    {
        if (!$this->isReady() || (int) $brandId <= 0) {
            return null;
        }

        $row = $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return $row ? $row : null;
    }


    public function listRecent(array $filters, $limit = 50, $offset = 0)
    {
        if (!$this->isReady()) {
            return array();
        }

        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);
        $builder = $this->db->table($this->table)->orderBy('id', 'DESC');

        if (!empty($filters['setting_group'])) {
            $builder->where('setting_group', (string) $filters['setting_group']);
        }
        if (!empty($filters['actor'])) {
            $builder->where('changed_by_factor_user_id', (string) $filters['actor']);
        }
        if (!empty($filters['date_from'])) {
            $builder->where('changed_at >=', (string) $filters['date_from'] . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $builder->where('changed_at <=', (string) $filters['date_to'] . ' 23:59:59');
        }

        return $builder->limit($limit, $offset)->get()->getResultArray();
    }
}
