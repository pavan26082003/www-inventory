<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\OrganizationId;

/**
 * Local Customer Support employee-to-Factor-branch assignments.
 *
 * workspace_id = numeric Customer Support workspace id
 * brand_id     = canonical Factor BR... code from verified workspace mapping
 * branch_id    = canonical Factor BH... code
 *
 * Human identity and module grants are authorized by Factor HTTP APIs in the
 * calling services; this local model cannot grant Factor module access.
 *
 * PHP 7.4.33 compatible.
 */
class PeopleBranchAccessModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_people_branch_access';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    protected $allowedFields = array(
        'workspace_id',
        'person_id',
        'brand_id',
        'branch_id',
        'is_primary',
        'status',
        'created_at',
        'updated_at'
    );

    protected $useTimestamps = true;

    protected $createdField = 'created_at';

    protected $updatedField = 'updated_at';

    public function isReady()
    {
        try {
            return $this->db->tableExists($this->table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Retrieve the locally stored, previously verified Factor company mapping.
     * This is NOT a replacement for a fresh Factor authorization check.
     *
     * @param int $workspaceId
     * @return string canonical BR code or empty string
     */
    protected function verifiedBrandForWorkspace($workspaceId)
    {
        if ($workspaceId <= 0) {
            return '';
        }

        $workspace = $this->db->table('cs_support_workspaces')
            ->select('brand_id')
            ->where('id', $workspaceId)
            ->limit(1)
            ->get()
            ->getRowArray();
        $workspaceBrand = OrganizationId::normalizeBrand(
            isset($workspace['brand_id']) ? $workspace['brand_id'] : ''
        );
        if ($workspaceBrand === '') {
            return '';
        }

        $mapping = $this->db->table('cs_company_workspaces')
            ->select('brand_id, ownership_status')
            ->where('workspace_id', $workspaceId)
            ->limit(1)
            ->get()
            ->getRowArray();
        $mappedBrand = OrganizationId::normalizeBrand(
            isset($mapping['brand_id']) ? $mapping['brand_id'] : ''
        );
        $status = strtolower(trim((string) (isset($mapping['ownership_status']) ? $mapping['ownership_status'] : '')));
        if ($status !== 'verified' || $mappedBrand === '' || $mappedBrand !== $workspaceBrand) {
            return '';
        }
        return $mappedBrand;
    }

    /**
     * @param int $personId local person primary key
     * @param int $supportBrandId local workspace id (historical method name)
     * @param mixed $branchId canonical Factor BH code
     * @return bool
     */
    public function personHasBranchAccess($personId, $supportBrandId, $branchId)
    {
        if (!$this->isReady()) {
            return false;
        }
        $personId = (int) $personId;
        $workspaceId = OrganizationId::supportBrandId($supportBrandId);
        $bh = OrganizationId::normalizeBranch($branchId);
        if ($personId <= 0 || $workspaceId <= 0 || $bh === '' || $bh === 'all') {
            return false;
        }
        $brand = $this->verifiedBrandForWorkspace($workspaceId);
        if ($brand === '') {
            return false;
        }
        $row = $this->builder()
            ->where('workspace_id', $workspaceId)
            ->where('person_id', $personId)
            ->where('brand_id', $brand)
            ->where('branch_id', $bh)
            ->where('status', 'active')
            ->limit(1)
            ->get()
            ->getRowArray();
        return !empty($row);
    }

    /**
     * List locally assigned BH branches. The caller must enforce Factor's
     * current module authorization separately before allowing operations.
     *
     * @param int $personId
     * @param int $supportBrandId local workspace id
     * @return array
     */
    public function listBranchIdsForPerson($personId, $supportBrandId)
    {
        if (!$this->isReady()) {
            return array();
        }
        $personId = (int) $personId;
        $workspaceId = OrganizationId::supportBrandId($supportBrandId);
        if ($personId <= 0 || $workspaceId <= 0) {
            return array();
        }
        $brand = $this->verifiedBrandForWorkspace($workspaceId);
        if ($brand === '') {
            return array();
        }
        $rows = $this->builder()
            ->select('branch_id')
            ->where('workspace_id', $workspaceId)
            ->where('person_id', $personId)
            ->where('brand_id', $brand)
            ->where('status', 'active')
            ->orderBy('is_primary', 'DESC')
            ->get()
            ->getResultArray();
        $ids = array();
        foreach ($rows as $row) {
            $bh = OrganizationId::normalizeBranch(isset($row['branch_id']) ? $row['branch_id'] : '');
            if ($bh !== '' && $bh !== 'all') {
                $ids[] = $bh;
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * Idempotently insert/update a local branch assignment. Both $branchId and
     * optional $branchCode are accepted for existing caller compatibility, but
     * numeric and ambiguous branch ids are rejected (never converted to BH).
     *
     * @param int $supportBrandId local workspace id
     * @param int $personId local person id
     * @param mixed $branchId Factor BH code
     * @param bool $isPrimary
     * @param string $branchCode optional matching BH code
     * @return int|false
     */
    public function grantAccess($supportBrandId, $personId, $branchId, $isPrimary = false, $branchCode = '')
    {
        if (!$this->isReady()) {
            return false;
        }
        $workspaceId = OrganizationId::supportBrandId($supportBrandId);
        $personId = (int) $personId;
        $bh = OrganizationId::normalizeBranch($branchCode !== '' ? $branchCode : $branchId);
        $suppliedBh = OrganizationId::normalizeBranch($branchId);
        if ($workspaceId <= 0 || $personId <= 0 || $bh === '' || $bh === 'all') {
            return false;
        }
        if ($suppliedBh !== '' && $suppliedBh !== 'all' && $suppliedBh !== $bh) {
            return false;
        }
        $brand = $this->verifiedBrandForWorkspace($workspaceId);
        if ($brand === '') {
            return false;
        }

        $existing = $this->builder()
            ->where('workspace_id', $workspaceId)
            ->where('person_id', $personId)
            ->where('branch_id', $bh)
            ->limit(1)
            ->get()
            ->getRowArray();
        $now = date('Y-m-d H:i:s');
        $payload = array(
            'brand_id' => $brand,
            'branch_id' => $bh,
            'status' => 'active',
            'is_primary' => $isPrimary ? 1 : 0,
            'updated_at' => $now
        );
        if ($existing) {
            // Never silently reassign a branch row from a different BR.
            $oldBrand = OrganizationId::normalizeBrand(isset($existing['brand_id']) ? $existing['brand_id'] : '');
            if ($oldBrand !== '' && $oldBrand !== $brand) {
                return false;
            }
            $ok = $this->builder()->where('id', (int) $existing['id'])->update($payload);
            return $ok ? (int) $existing['id'] : false;
        }
        $payload['workspace_id'] = $workspaceId;
        $payload['person_id'] = $personId;
        $payload['created_at'] = $now;
        $ok = $this->builder()->insert($payload);
        return $ok ? (int) $this->db->insertID() : false;
    }
}
