<?php

namespace App\Models\CustomerSupport;

/**
 * Allowed products for a registered integration client.
 * Does not duplicate cs_products. PHP 7.4.33 compatible.
 */
class IntegrationClientProductModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_integration_client_products';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = array();

    public function isReady()
    {
        return $this->db->tableExists($this->table);
    }

    /**
     * @param int $clientId
     * @param int $brandId
     * @param bool $activeOnly
     * @return array
     */
    public function listForClient($clientId, $brandId = 0, $activeOnly = true)
    {
        if (!$this->isReady() || (int) $clientId <= 0) {
            return array();
        }

        $builder = $this->db->table($this->table . ' icp')
            ->select(
                'icp.*, p.product_code, p.product_name, p.status AS product_status'
            )
            ->join(
                'cs_products p',
                'p.id = icp.product_id AND p.deleted_at IS NULL',
                'left'
            )
            ->where('icp.client_id', (int) $clientId)
            ->where('icp.deleted_at IS NULL', null, false);

        if ((int) $brandId > 0) {
            $builder->where('icp.workspace_id', (int) $brandId);
        }
        if ($activeOnly) {
            $builder->where('icp.status', 'active');
        }

        return $builder->orderBy('icp.id', 'ASC')->get()->getResultArray();
    }

    /**
     * @param int $clientId
     * @param int $productId
     * @param int $brandId
     * @return bool
     */
    public function clientAllowsProduct($clientId, $productId, $brandId)
    {
        if (!$this->isReady() || (int) $clientId <= 0 || (int) $productId <= 0) {
            return false;
        }

        $row = $this->db->table($this->table)
            ->where('client_id', (int) $clientId)
            ->where('product_id', (int) $productId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('status', 'active')
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return !empty($row);
    }

    /**
     * @param int $clientId
     * @param int $brandId
     * @return bool
     */
    public function clientHasAllowlist($clientId, $brandId)
    {
        if (!$this->isReady() || (int) $clientId <= 0) {
            return false;
        }

        $row = $this->db->table($this->table)
            ->select('id')
            ->where('client_id', (int) $clientId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('status', 'active')
            ->where('deleted_at IS NULL', null, false)
            ->limit(1)
            ->get()
            ->getRowArray();

        return !empty($row);
    }

    /**
     * Client IDs actively linked to a product in a workspace.
     *
     * @param int $productId
     * @param int $brandId
     * @return int[]
     */
    public function listClientIdsForProduct($productId, $brandId)
    {
        if (!$this->isReady() || (int) $productId <= 0 || (int) $brandId <= 0) {
            return array();
        }

        $rows = $this->db->table($this->table)
            ->select('client_id')
            ->where('product_id', (int) $productId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('status', 'active')
            ->where('deleted_at IS NULL', null, false)
            ->groupBy('client_id')
            ->get()
            ->getResultArray();

        $out = array();
        foreach ($rows as $row) {
            $id = isset($row['client_id']) ? (int) $row['client_id'] : 0;
            if ($id > 0) {
                $out[] = $id;
            }
        }

        return $out;
    }

    /**
     * Replace active allowlist for a client (soft-disable removed products).
     *
     * @param int $clientId
     * @param int $brandId
     * @param array $productIds
     * @param string $actorFactorUserId
     * @return void
     */
    public function replaceForClient($clientId, $brandId, array $productIds, $actorFactorUserId = '')
    {
        if (!$this->isReady() || (int) $clientId <= 0 || (int) $brandId <= 0) {
            return;
        }

        $wanted = array();
        foreach ($productIds as $productId) {
            $productId = (int) $productId;
            if ($productId > 0) {
                $wanted[$productId] = $productId;
            }
        }

        $existing = $this->db->table($this->table)
            ->where('client_id', (int) $clientId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();

        $seen = array();
        foreach ($existing as $row) {
            $pid = isset($row['product_id']) ? (int) $row['product_id'] : 0;
            if ($pid <= 0) {
                continue;
            }
            if (isset($wanted[$pid])) {
                $this->db->table($this->table)
                    ->where('id', (int) $row['id'])
                    ->update(array(
                        'status' => 'active',
                        'updated_at' => date('Y-m-d H:i:s')
                    ));
                $seen[$pid] = true;
            } else {
                $this->db->table($this->table)
                    ->where('id', (int) $row['id'])
                    ->update(array(
                        'status' => 'disabled',
                        'deleted_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ));
            }
        }

        foreach ($wanted as $pid) {
            if (isset($seen[$pid])) {
                continue;
            }
            $this->db->table($this->table)->insert(array(
                'workspace_id' => $this->resolveWorkspaceId($brandId),
                'client_id' => (int) $clientId,
                'product_id' => (int) $pid,
                'status' => 'active',
                'created_by_factor_user_id' => $actorFactorUserId !== ''
                    ? (string) $actorFactorUserId
                    : null,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
                'deleted_at' => null
            ));
        }
    }
}
