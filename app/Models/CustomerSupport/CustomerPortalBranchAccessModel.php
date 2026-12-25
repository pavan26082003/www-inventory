<?php

namespace App\Models\CustomerSupport;

/**
 * cs_customer_portal_branch_access
 *
 * Maps one portal identity to zero, one, or many customer branches.
 * Stores only global branch IDs. Does not load branch master rows.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerPortalBranchAccessModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_customer_portal_branch_access';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    protected $allowedFields = array(
        'portal_identity_id',
        'customer_branch_id',
        'is_primary',
        'status',
        'created_by_id',
        'updated_by_id',
        'created_at',
        'updated_at',
        'deleted_at'
    );

    protected $useTimestamps = true;

    protected $createdField = 'created_at';

    protected $updatedField = 'updated_at';

    protected $useSoftDeletes = true;

    protected $deletedField = 'deleted_at';

    /**
     * @return bool
     */
    public function isReady()
    {
        try {
            return $this->db->tableExists($this->table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Active customer branch IDs for one portal identity inside one support brand.
     *
     * @param int $brandId support brand_id
     * @param int $portalIdentityId
     * @return array
     */
    public function getActiveBranchIds($brandId, $portalIdentityId)
    {
        $rows = $this->getActiveBranches($brandId, $portalIdentityId);
        $ids = array();

        foreach ($rows as $row) {
            $ids[] = (int) $row['customer_branch_id'];
        }

        return $ids;
    }

    /**
     * @param int $brandId
     * @param int $portalIdentityId
     * @param int $customerBranchId
     * @return bool
     */
    public function hasActiveBranchAccess($brandId, $portalIdentityId, $customerBranchId)
    {
        $brandId = (int) $brandId;
        $portalIdentityId = (int) $portalIdentityId;
        $customerBranchId = (int) $customerBranchId;

        if ($brandId <= 0 || $portalIdentityId <= 0 || $customerBranchId <= 0 || !$this->isReady()) {
            return false;
        }

        $row = $this->builder()
            ->select('id')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('portal_identity_id', $portalIdentityId)
            ->where('customer_branch_id', $customerBranchId)
            ->where('status', 'Active')
            ->where('deleted_at', null)
            ->limit(1)
            ->get()
            ->getRowArray();

        return !empty($row);
    }

    /**
     * @param int $brandId
     * @param int $portalIdentityId
     * @return int|null
     */
    public function getPrimaryActiveBranchId($brandId, $portalIdentityId)
    {
        $brandId = (int) $brandId;
        $portalIdentityId = (int) $portalIdentityId;

        if ($brandId <= 0 || $portalIdentityId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->builder()
            ->select('customer_branch_id')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('portal_identity_id', $portalIdentityId)
            ->where('is_primary', 1)
            ->where('status', 'Active')
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (!$row || empty($row['customer_branch_id'])) {
            return null;
        }

        return (int) $row['customer_branch_id'];
    }

    /**
     * Mapping rows only. Does not join the branch master.
     *
     * @param int $brandId
     * @param int $portalIdentityId
     * @return array
     */
    public function getActiveBranches($brandId, $portalIdentityId)
    {
        $brandId = (int) $brandId;
        $portalIdentityId = (int) $portalIdentityId;

        if ($brandId <= 0 || $portalIdentityId <= 0 || !$this->isReady()) {
            return array();
        }

        return $this->builder()
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('portal_identity_id', $portalIdentityId)
            ->where('status', 'Active')
            ->where('deleted_at', null)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('customer_branch_id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Replace the active branch set for one portal identity.
     * Reactivates a soft-deleted pair instead of inserting a duplicate.
     * Does not validate factor branch ownership.
     *
     * @param int $brandId
     * @param int $portalIdentityId
     * @param array $branchIds
     * @param string|null $actorId
     * @return array active branch ids after sync
     */
    public function syncBranchAccess($brandId, $portalIdentityId, array $branchIds, $actorId = null)
    {
        $brandId = (int) $brandId;
        $portalIdentityId = (int) $portalIdentityId;
        $desired = array();
        foreach ($branchIds as $branchId) {
            $branchId = (int) $branchId;
            if ($branchId > 0) {
                $desired[$branchId] = $branchId;
            }
        }

        $existing = $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('portal_identity_id', $portalIdentityId)
            ->get()
            ->getResultArray();

        $now = date('Y-m-d H:i:s');
        $seen = array();

        foreach ($existing as $row) {
            $id = (int) $row['id'];
            $branchId = (int) $row['customer_branch_id'];
            $seen[$branchId] = $id;
            if (isset($desired[$branchId])) {
                $this->db->table($this->table)->where('id', $id)->update(array(
                    'status' => 'Active',
                    'deleted_at' => null,
                    'updated_by_id' => $actorId,
                    'updated_at' => $now
                ));
            } elseif ($row['deleted_at'] === null && strcasecmp((string) $row['status'], 'Active') === 0) {
                $this->db->table($this->table)->where('id', $id)->update(array(
                    'status' => 'Inactive',
                    'deleted_at' => $now,
                    'updated_by_id' => $actorId,
                    'updated_at' => $now
                ));
            }
        }

        foreach ($desired as $branchId) {
            if (isset($seen[$branchId])) {
                continue;
            }
            $ok = $this->db->table($this->table)->insert(array(
                'workspace_id' => $this->resolveWorkspaceId($brandId),
                'portal_identity_id' => $portalIdentityId,
                'customer_branch_id' => $branchId,
                'is_primary' => 0,
                'status' => 'Active',
                'created_by_id' => $actorId,
                'updated_by_id' => $actorId,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null
            ));
            if (!$ok) {
                throw new \RuntimeException('Customer branch mapping could not be saved.');
            }
        }

        return array_values($desired);
    }
}
