<?php

namespace App\Models\CustomerSupport;

/**
 * SupportWorkspaceModel
 *
 * Stores the single support-desk workspace used by E-Factor Customer Support.
 * Customer companies such as TCS/Infosys are customers inside this workspace;
 * they are not separate internal support tenants.
 *
 * PHP 7.4.33 compatible.
 */
class SupportWorkspaceModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_support_workspaces';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    protected $allowedFields = array(
        'workspace_key',
        'workspace_name',
        'brand_id',
        'organization_mode',
        'is_default',
        'status',
        'created_by_id',
        'updated_by_id'
    );

    protected $useSoftDeletes = true;

    protected $deletedField = 'deleted_at';

    /**
     * Return an active default workspace only when it is canonical with a Factor BR… code.
     * Legacy unresolved / fixture desks are never returned via is_default.
     */
    public function getDefaultActiveWorkspace()
    {
        if (!$this->db->tableExists($this->table)) {
            return null;
        }

        $row = $this->builder()
            ->where('is_default', 1)
            ->where('status', 'Active')
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        if (!$row) {
            return null;
        }

        $mode = isset($row['organization_mode']) ? (string) $row['organization_mode'] : '';
        if ($mode === 'legacy_unresolved' || $mode === 'fixture') {
            return null;
        }
        $brand = isset($row['brand_id']) ? strtoupper(trim((string) $row['brand_id'])) : '';
        if ($mode !== 'canonical' || $brand === '' || !preg_match('/^BR[A-Z0-9]+$/', $brand)) {
            return null;
        }

        return $row;
    }

    /**
     * Active canonical workspace for a Factor brand code (BR…).
     *
     * @param string $factorBrandCode
     * @return array|null
     */
    public function getActiveCanonicalByFactorBrandCode($factorBrandCode)
    {
        $factorBrandCode = strtoupper(trim((string) $factorBrandCode));
        if ($factorBrandCode === '' || !preg_match('/^BR[A-Z0-9]+$/', $factorBrandCode) || !$this->db->tableExists($this->table)) {
            return null;
        }

        $builder = $this->builder()
            ->where('status', 'Active')
            ->where('deleted_at', null)
            ->where('brand_id', $factorBrandCode);
        if ($this->db->fieldExists('organization_mode', $this->table)) {
            $builder->where('organization_mode', 'canonical');
        }
        $row = $builder->orderBy('id', 'ASC')->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * @param array|null $workspace
     * @return bool
     */
    public function isLegacyUnresolvedWorkspace($workspace)
    {
        if (!is_array($workspace)) {
            return false;
        }
        $mode = isset($workspace['organization_mode']) ? (string) $workspace['organization_mode'] : '';
        if ($mode === 'legacy_unresolved') {
            return true;
        }
        $map = $this->getCompanyMap(isset($workspace['id']) ? (int) $workspace['id'] : 0);
        return is_array($map) && isset($map['ownership_status'])
            && (string) $map['ownership_status'] === 'legacy_unresolved';
    }

    /**
     * @param array|null $workspace
     * @return bool
     */
    public function isCanonicalWorkspace($workspace)
    {
        if (!is_array($workspace)) {
            return false;
        }
        $mode = isset($workspace['organization_mode']) ? (string) $workspace['organization_mode'] : '';
        if ($mode === 'canonical') {
            return true;
        }
        $code = isset($workspace['brand_id']) ? strtoupper(trim((string) $workspace['brand_id'])) : '';
        if ($code !== '' && preg_match('/^BR[A-Z0-9]+$/', $code)) {
            $map = $this->getCompanyMap(isset($workspace['id']) ? (int) $workspace['id'] : 0);
            return $this->isFactorMapVerified($map);
        }

        return false;
    }

    /**
     * Return a support workspace by ID.
     */
    public function getWorkspaceById($workspaceId)
    {
        $workspaceId = (int) $workspaceId;

        if ($workspaceId <= 0 || !$this->db->tableExists($this->table)) {
            return null;
        }

        $row = $this->builder()
            ->where('id', $workspaceId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * @deprecated Build 52 — support_brand_id removed from active workspace table.
     * Resolves via archive metadata only (not authorization authority).
     *
     * @param int $supportBrandId
     * @return array|null
     */
    public function getActiveBySupportBrandId($supportBrandId)
    {
        $workspaceId = $this->findWorkspaceIdByArchivedSupportBrand($supportBrandId);
        if ($workspaceId <= 0) {
            return null;
        }

        return $this->getWorkspaceById($workspaceId);
    }

    /**
     * Map archived numeric support_brand_id → workspace id (migration metadata only).
     *
     * @param int $supportBrandId
     * @return int
     */
    public function findWorkspaceIdByArchivedSupportBrand($supportBrandId)
    {
        $supportBrandId = (int) $supportBrandId;
        if ($supportBrandId <= 0) {
            return 0;
        }

        // Prefer live workspace id if caller already passed a workspace PK.
        $direct = $this->getWorkspaceById($supportBrandId);
        if ($direct && (isset($direct['status']) ? (string) $direct['status'] : '') === 'Active') {
            return (int) $direct['id'];
        }

        if (!$this->db->tableExists('cs_org_legacy_support_brand_archive')) {
            return 0;
        }

        $row = $this->db->table('cs_org_legacy_support_brand_archive')
            ->select('workspace_id')
            ->where('table_name', 'cs_support_workspaces')
            ->where('support_brand_id', $supportBrandId)
            ->where('workspace_id IS NOT NULL', null, false)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return $row && !empty($row['workspace_id']) ? (int) $row['workspace_id'] : 0;
    }

    /**
     * Active support workspaces. Caller decides which ones a worker may open.
     *
     * @return array
     */
    public function listActiveWorkspaces()
    {
        if (!$this->db->tableExists($this->table)) {
            return array();
        }

        $rows = $this->builder()
            ->where('status', 'Active')
            ->where('deleted_at', null)
            ->orderBy('is_default', 'DESC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return is_array($rows) ? $rows : array();
    }

    /**
     * @return bool
     */
    public function companyMapReady()
    {
        return $this->db->tableExists('cs_company_workspaces');
    }

    /**
     * @param int $workspaceId
     * @return array|null
     */
    public function getCompanyMap($workspaceId)
    {
        if (!$this->companyMapReady()) {
            return null;
        }

        $row = $this->db->table('cs_company_workspaces')
            ->where('workspace_id', (int) $workspaceId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * @param int $erpBrandId
     * @return array|null
     */
    public function getVerifiedMapByErpBrand($erpBrandId)
    {
        $erpBrandId = (int) $erpBrandId;
        if ($erpBrandId <= 0 || !$this->companyMapReady()) {
            return null;
        }

        $row = $this->db->table('cs_company_workspaces')
            ->where('erp_brand_id', $erpBrandId)
            ->where('ownership_status', 'verified')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Canonical Factor brand code from a company map row (BR…).
     *
     * @param array|null $map
     * @return string
     */
    public function factorBrandCodeFromMap($map)
    {
        if (!is_array($map)) {
            return '';
        }
        // Canonical Factor brand_id (BR…) preferred; factor_brand_code retained during dual-write.
        foreach (array('brand_id', 'factor_brand_code') as $key) {
            $code = isset($map[$key]) ? strtoupper(trim((string) $map[$key])) : '';
            if ($code !== '' && preg_match('/^BR[A-Z0-9]+$/', $code)) {
                return $code;
            }
        }

        return '';
    }

    /**
     * Map is Factor-authorization ready when ownership is verified and a BR… code exists.
     * Numeric factor_brand_id alone is never sufficient.
     *
     * @param array|null $map
     * @return bool
     */
    public function isFactorMapVerified($map)
    {
        if (!is_array($map)) {
            return false;
        }
        $ownership = isset($map['ownership_status']) ? (string) $map['ownership_status'] : '';
        return $ownership === 'verified' && $this->factorBrandCodeFromMap($map) !== '';
    }

    /**
     * Persist an authoritative company-map attempt. Never invents verified ownership.
     *
     * @param int $workspaceId
     * @param int|null $factorBrandId
     * @param int|null $erpBrandId
     * @param string $ownershipStatus
     * @param string $note
     * @param string|null $factorBrandCode
     * @param string|null $primaryBranchId canonical BH… used for Factor module checks
     * @return array|null
     */
    public function recordCompanyMapAttempt($workspaceId, $factorBrandId, $erpBrandId, $ownershipStatus, $note, $factorBrandCode = null, $primaryBranchId = null)
    {
        $workspaceId = (int) $workspaceId;
        if ($workspaceId <= 0 || !$this->companyMapReady()) {
            return null;
        }

        $allowed = array('pending_reconciliation', 'verified', 'rejected', 'legacy_unresolved');
        if (!in_array((string) $ownershipStatus, $allowed, true)) {
            $ownershipStatus = 'pending_reconciliation';
        }

        $now = date('Y-m-d H:i:s');
        $existing = $this->getCompanyMap($workspaceId);
        $payload = array(
            'factor_brand_id' => $factorBrandId !== null && (int) $factorBrandId > 0 ? (int) $factorBrandId : null,
            'erp_brand_id' => $erpBrandId !== null && (int) $erpBrandId > 0 ? (int) $erpBrandId : null,
            'ownership_status' => (string) $ownershipStatus,
            'note' => substr(trim((string) $note), 0, 255),
            'updated_at' => $now
        );

        $branch = $primaryBranchId !== null ? strtoupper(trim((string) $primaryBranchId)) : '';
        if ($branch !== '' && preg_match('/^BH[A-Z0-9]+$/', $branch)
            && $this->db->fieldExists('primary_branch_id', 'cs_company_workspaces')
        ) {
            $payload['primary_branch_id'] = $branch;
        }

        $code = $factorBrandCode !== null ? strtoupper(trim((string) $factorBrandCode)) : '';
        if ($code !== '' && preg_match('/^BR[A-Z0-9]+$/', $code)) {
            if ($this->db->fieldExists('brand_id', 'cs_company_workspaces')) {
                $payload['brand_id'] = $code;
            }
            if ($this->db->fieldExists('factor_brand_code', 'cs_company_workspaces')) {
                $payload['factor_brand_code'] = $code;
            }
        }

        // Never mark verified without a canonical brand code.
        if ((string) $ownershipStatus === 'verified' && empty($payload['brand_id']) && empty($payload['factor_brand_code'])) {
            $existingCode = $this->factorBrandCodeFromMap($existing);
            if ($existingCode === '') {
                $payload['ownership_status'] = 'pending_reconciliation';
                $payload['note'] = substr(
                    trim((string) $note) . ' Verified status withheld: canonical brand_id (BR…) missing.',
                    0,
                    255
                );
            }
        }

        if ($existing) {
            $this->db->table('cs_company_workspaces')
                ->where('workspace_id', $workspaceId)
                ->update($payload);
        } else {
            $payload['workspace_id'] = $workspaceId;
            $payload['created_at'] = $now;
            $this->db->table('cs_company_workspaces')->insert($payload);
        }

        return $this->getCompanyMap($workspaceId);
    }

    /**
     * Lookup verified map by canonical Factor brand code.
     *
     * @param string $factorBrandCode
     * @return array|null
     */
    public function getVerifiedMapByFactorBrandCode($factorBrandCode)
    {
        $factorBrandCode = strtoupper(trim((string) $factorBrandCode));
        if ($factorBrandCode === '' || !$this->companyMapReady()) {
            return null;
        }

        $builder = $this->db->table('cs_company_workspaces')
            ->where('ownership_status', 'verified');
        if ($this->db->fieldExists('brand_id', 'cs_company_workspaces')) {
            $builder->groupStart()
                ->where('brand_id', $factorBrandCode);
            if ($this->db->fieldExists('factor_brand_code', 'cs_company_workspaces')) {
                $builder->orWhere('factor_brand_code', $factorBrandCode);
            }
            $builder->groupEnd();
        } elseif ($this->db->fieldExists('factor_brand_code', 'cs_company_workspaces')) {
            $builder->where('factor_brand_code', $factorBrandCode);
        } else {
            return null;
        }

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }
}
