<?php

namespace App\Models\CustomerSupport;

/**
 * Explicit module and record-type product mappings.
 * PHP 7.4.33 compatible.
 */
class IntegrationProductMappingModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_integration_product_mappings';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = array();

    public function isReady()
    {
        return $this->db->tableExists($this->table);
    }

    /**
     * Active mapping for one scope. Empty record type is the module default.
     *
     * @param int $brandId
     * @param string $moduleCode
     * @param string $recordType
     * @return array
     */
    public function findActive($brandId, $moduleCode, $recordType)
    {
        if (!$this->isReady()) {
            return array();
        }

        $row = $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('module_code', (string) $moduleCode)
            ->where('record_type', (string) $recordType)
            ->where('status', 'Active')
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ? $row : array();
    }

    /**
     * Any row for the unique scope, including a disabled row.
     *
     * @param int $brandId
     * @param string $moduleCode
     * @param string $recordType
     * @return array
     */
    public function findScope($brandId, $moduleCode, $recordType)
    {
        if (!$this->isReady()) {
            return array();
        }

        $row = $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('module_code', (string) $moduleCode)
            ->where('record_type', (string) $recordType)
            ->get()
            ->getRowArray();

        return $row ? $row : array();
    }

    /**
     * @param int $brandId
     * @return array
     */
    public function listForBrand($brandId)
    {
        if (!$this->isReady()) {
            return array();
        }

        return $this->db->table($this->table . ' m')
            ->select('m.id, m.workspace_id, m.module_code, m.record_type, m.product_id, m.status, m.deleted_at, p.product_name, p.product_code, p.status AS product_status')
            ->join('cs_products p', 'p.id = m.product_id', 'left')
            ->where('m.workspace_id', (int) $brandId)
            ->orderBy('m.module_code', 'ASC')
            ->orderBy('m.record_type', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Insert or revive the one row for this scope.
     *
     * @param int $brandId
     * @param string $moduleCode
     * @param string $recordType
     * @param int $productId
     * @param string $actorId
     * @return int
     */
    public function saveMapping($brandId, $moduleCode, $recordType, $productId, $actorId)
    {
        $existing = $this->findScope($brandId, $moduleCode, $recordType);
        $now = date('Y-m-d H:i:s');
        $row = array(
            'product_id' => (int) $productId,
            'status' => 'Active',
            'updated_by_id' => (string) $actorId,
            'updated_at' => $now,
            'deleted_at' => null
        );

        if ($existing) {
            $this->db->table($this->table)
                ->where('id', (int) $existing['id'])
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->update($row);
            return (int) $existing['id'];
        }

        $row['workspace_id'] = (int) $brandId;
        $row['module_code'] = (string) $moduleCode;
        $row['record_type'] = (string) $recordType;
        $row['created_by_id'] = (string) $actorId;
        $row['created_at'] = $now;
        $this->db->table($this->table)->insert($row);

        return (int) $this->db->insertID();
    }

    /**
     * @param int $id
     * @param int $brandId
     * @param string $actorId
     * @return bool
     */
    public function disable($id, $brandId, $actorId)
    {
        if (!$this->isReady() || (int) $id <= 0 || (int) $brandId <= 0) {
            return false;
        }

        $this->db->table($this->table)
            ->where('id', (int) $id)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->update(array(
                'status' => 'Disabled',
                'deleted_at' => date('Y-m-d H:i:s'),
                'updated_by_id' => (string) $actorId,
                'updated_at' => date('Y-m-d H:i:s')
            ));

        return $this->db->affectedRows() > 0;
    }
}
