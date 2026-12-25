<?php

namespace App\Models\CustomerSupport;


use App\Services\CustomerSupport\BrandContext;
/**
 * Dedicated Customer Support integration credentials.
 * Secrets are stored as SHA-256 hashes only.
 * PHP 7.4.33 compatible.
 */
class IntegrationClientModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_integration_clients';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = array();

    public function isReady()
    {
        return $this->db->tableExists($this->table);
    }

    public function listClients($brandId = null)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table($this->table)
            ->orderBy('module_code', 'ASC')
            ->orderBy('id', 'ASC');

        $scopeBrand = $brandId !== null
            ? (int) $brandId
            : (int) BrandContext::current()->getBrandId();
        if ($scopeBrand > 0) {
            $builder->where('workspace_id', $scopeBrand);
        }

        return $builder->get()->getResultArray();
    }

    public function getById($id, $brandId = null)
    {
        if (!$this->isReady() || (int) $id <= 0) {
            return null;
        }

        $builder = $this->db->table($this->table)
            ->where('id', (int) $id);

        $scopeBrand = $brandId !== null
            ? (int) $brandId
            : (int) BrandContext::current()->getBrandId();
        if ($scopeBrand > 0) {
            $builder->where('workspace_id', $scopeBrand);
        }

        return $builder->get()->getRowArray();
    }

    /**
     * Auth lookup: secret hash alone. Workspace is activated from the client row.
     *
     * @param string $hash
     * @return array|null
     */
    public function findBySecretHash($hash)
    {
        if (!$this->isReady() || $hash === '') {
            return null;
        }

        return $this->db->table($this->table)
            ->where('secret_hash', (string) $hash)
            ->get()
            ->getRowArray();
    }

    /**
     * @param string $moduleCode
     * @param int $brandId
     * @return array|null
     */
    public function findRegisteredSource($moduleCode, $brandId)
    {
        if (!$this->isReady() || (int) $brandId <= 0) {
            return null;
        }

        $moduleCode = strtoupper(trim((string) $moduleCode));
        if ($moduleCode === '') {
            return null;
        }

        $builder = $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('module_code', $moduleCode)
            ->orderBy('id', 'ASC')
            ->limit(1);

        if ($this->db->fieldExists('source_kind', $this->table)) {
            $builder->where('source_kind', 'registered_application');
        }

        return $builder->get()->getRowArray();
    }

    /**
     * @return bool
     */
    public function hasUniversalColumns()
    {
        return $this->isReady()
            && $this->db->fieldExists('integration_type', $this->table)
            && $this->db->fieldExists('source_kind', $this->table);
    }

    /**
     * Build 44 lifecycle / provisioning columns.
     *
     * @return bool
     */
    public function hasLifecycleColumns()
    {
        return $this->isReady()
            && $this->db->fieldExists('creation_source', $this->table)
            && $this->db->fieldExists('origin_product_id', $this->table);
    }

    /**
     * @param int $productId
     * @param int $brandId
     * @return array|null
     */
    public function findByOriginProduct($productId, $brandId)
    {
        if (!$this->hasLifecycleColumns() || (int) $productId <= 0 || (int) $brandId <= 0) {
            return null;
        }

        return $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('origin_product_id', (int) $productId)
            ->orderBy('id', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();
    }

    /**
     * @param int $brandId
     * @return array
     */
    public function statusCounts($brandId)
    {
        $empty = array(
            'total' => 0,
            'active' => 0,
            'pending_setup' => 0,
            'disabled' => 0
        );
        if (!$this->isReady() || (int) $brandId <= 0) {
            return $empty;
        }

        $rows = $this->db->table($this->table)
            ->select('status, COUNT(*) AS total', false)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->groupBy('status')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $status = strtolower(trim((string) (isset($row['status']) ? $row['status'] : '')));
            $count = isset($row['total']) ? (int) $row['total'] : 0;
            $empty['total'] += $count;
            if ($status === 'active') {
                $empty['active'] += $count;
            } elseif ($status === 'pending_setup') {
                $empty['pending_setup'] += $count;
            } elseif ($status === 'disabled') {
                $empty['disabled'] += $count;
            } else {
                // Unknown historical values count as disabled for summary safety.
                $empty['disabled'] += $count;
            }
        }

        return $empty;
    }

    public function insertClient(array $row)
    {
        $this->db->table($this->table)->insert($row);
        return (int) $this->db->insertID();
    }

    public function updateClient($id, array $row)
    {
        return $this->db->table($this->table)
            ->where('id', (int) $id)
            ->update($row);
    }

    public function touchLastUsed($id)
    {
        if ((int) $id <= 0) {
            return;
        }

        $this->db->table($this->table)
            ->where('id', (int) $id)
            ->update(array('last_used_at' => date('Y-m-d H:i:s')));
    }

    /**
     * Record request outcome and promote pending_setup → active on first success.
     *
     * @param int $id
     * @param int $httpStatus
     * @return void
     */
    public function recordRequestOutcome($id, $httpStatus)
    {
        if ((int) $id <= 0 || !$this->isReady()) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $httpStatus = (int) $httpStatus;
        $update = array(
            'last_used_at' => $now,
            'updated_at' => $now
        );
        if ($this->db->fieldExists('last_request_at', $this->table)) {
            $update['last_request_at'] = $now;
        }
        if ($this->db->fieldExists('last_http_status', $this->table)) {
            $update['last_http_status'] = $httpStatus > 0 ? $httpStatus : null;
        }

        $client = $this->getById((int) $id);
        $status = $client && isset($client['status'])
            ? strtolower(trim((string) $client['status']))
            : '';

        if ($httpStatus >= 200 && $httpStatus < 400) {
            if ($this->db->fieldExists('first_success_at', $this->table)
                && $client
                && empty($client['first_success_at'])
            ) {
                $update['first_success_at'] = $now;
            }
            // First successful authenticated request activates Pending Setup.
            // Disabled integrations never auto-reactivate.
            if ($status === 'pending_setup') {
                $update['status'] = 'active';
            }
        }

        $this->db->table($this->table)
            ->where('id', (int) $id)
            ->update($update);
    }
}
