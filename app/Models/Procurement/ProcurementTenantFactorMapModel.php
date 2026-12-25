<?php

namespace App\Models\Procurement;

use Config\Procurement_Database;

/** PHP 7.4.33 */
class ProcurementTenantFactorMapModel
{
    protected function db()
    {
        $cfg = new Procurement_Database();
        return \Config\Database::connect($cfg->procurement, false);
    }

    public function ensureSchema()
    {
        $db = $this->db();
        if (!$db->tableExists('procurement_tenant_factor_map')) {
            $db->query("CREATE TABLE IF NOT EXISTS procurement_tenant_factor_map (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              company_id INT UNSIGNED NOT NULL,
              brand_id INT UNSIGNED NOT NULL,
              branch_id INT UNSIGNED NULL,
              factor_brand_id VARCHAR(80) NOT NULL,
              factor_branch_id VARCHAR(80) NULL,
              status VARCHAR(20) NOT NULL DEFAULT 'active',
              notes VARCHAR(255) NULL,
              created_at DATETIME NOT NULL,
              updated_at DATETIME NOT NULL,
              PRIMARY KEY (id),
              UNIQUE KEY uq_proc_factor_brand_branch (factor_brand_id, factor_branch_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function findByFactorBrand($factorBrandId, $factorBranchId = '')
    {
        $this->ensureSchema();
        $factorBrandId = strtoupper(trim((string) $factorBrandId));
        if ($factorBrandId === '') {
            return array();
        }
        $builder = $this->db()->table('procurement_tenant_factor_map')
            ->where('factor_brand_id', $factorBrandId)->where('status', 'active');
        $factorBranchId = trim((string) $factorBranchId);
        if ($factorBranchId !== '') {
            $builder->groupStart()->where('factor_branch_id', $factorBranchId)->orWhere('factor_branch_id', null)->orWhere('factor_branch_id', '')->groupEnd()
                ->orderBy('factor_branch_id', 'DESC');
        }
        $row = $builder->orderBy('id', 'ASC')->get()->getRowArray();
        return is_array($row) ? $row : array();
    }

    public function findByLocalCompany($companyId, $brandId = 0, $branchId = 0)
    {
        $this->ensureSchema();
        $companyId = (int) $companyId;
        if ($companyId <= 0) {
            return array();
        }
        $row = $this->db()->table('procurement_tenant_factor_map')
            ->where('company_id', $companyId)->where('status', 'active')
            ->orderBy('id', 'ASC')->get()->getRowArray();
        return is_array($row) ? $row : array();
    }

    public function seedIfEmpty($companyId, $brandId, $branchId, $factorBrandId, $factorBranchId, $notes = '')
    {
        $existing = $this->findByFactorBrand($factorBrandId, $factorBranchId);
        if (!empty($existing['id'])) {
            return $existing;
        }
        $now = date('Y-m-d H:i:s');
        $this->db()->table('procurement_tenant_factor_map')->insert(array(
            'company_id' => (int) $companyId,
            'brand_id' => (int) $brandId,
            'branch_id' => $branchId > 0 ? (int) $branchId : null,
            'factor_brand_id' => strtoupper(trim((string) $factorBrandId)),
            'factor_branch_id' => trim((string) $factorBranchId) !== '' ? trim((string) $factorBranchId) : null,
            'status' => 'active',
            'notes' => $notes !== '' ? $notes : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        return $this->findByFactorBrand($factorBrandId, $factorBranchId);
    }

    /**
     * @param string $factorBrandId
     * @param string $factorBranchId
     * @return array
     */
    public function ensureForAuthorizedFactorBrand($factorBrandId, $factorBranchId = '')
    {
        $factorBrandId = strtoupper(trim((string) $factorBrandId));
        $factorBranchId = trim((string) $factorBranchId);
        if ($factorBrandId === '' || !preg_match('/^BR[A-Z0-9]+$/', $factorBrandId)) {
            return array();
        }
        $existing = $this->findByFactorBrand($factorBrandId, $factorBranchId);
        if (!empty($existing['id'])) {
            return $existing;
        }
        $existingBrand = $this->findByFactorBrand($factorBrandId, '');
        if (!empty($existingBrand['id'])) {
            return $existingBrand;
        }
        $maxRow = $this->db()->table('procurement_tenant_factor_map')
            ->selectMax('company_id', 'max_company_id')
            ->get()
            ->getRowArray();
        $companyId = max(1, ((int) ($maxRow['max_company_id'] ?? 0)) + 1);
        return $this->seedIfEmpty(
            $companyId,
            0,
            0,
            $factorBrandId,
            $factorBranchId,
            'Auto-mapped on first authorized Procurement open for Factor brand ' . $factorBrandId
        );
    }
}
