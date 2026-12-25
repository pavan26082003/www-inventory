<?php

namespace App\Models\Dms;

use Config\DmsDatabase;

/**
 * Maps dms_db company_id ↔ Factor brand_id/branch_id (ERP-style strings).
 * PHP 7.4.33 compatible.
 */
class DmsTenantFactorMapModel
{
    public function ensureSchema()
    {
        $db = DmsDatabase::ci();
        if (!$db->tableExists('dms_tenant_factor_map')) {
            $db->query("CREATE TABLE IF NOT EXISTS dms_tenant_factor_map (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              company_id INT UNSIGNED NOT NULL,
              brand_id VARCHAR(80) NOT NULL,
              branch_id VARCHAR(60) NULL,
              status VARCHAR(20) NOT NULL DEFAULT 'active',
              notes VARCHAR(255) NULL,
              created_at DATETIME NOT NULL,
              updated_at DATETIME NOT NULL,
              PRIMARY KEY (id),
              UNIQUE KEY uq_map_brand_branch (brand_id, branch_id),
              KEY idx_dms_map_company (company_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if ($db->tableExists('dms_user_roles')) {
            $this->ensureColumn($db, 'dms_user_roles', 'brand_id', 'VARCHAR(80) NULL');
            $this->ensureColumn($db, 'dms_user_roles', 'branch_id', 'VARCHAR(60) NULL');
        }
    }

    protected function ensureColumn($db, $table, $column, $definition)
    {
        try {
            if ($db->fieldExists($column, $table)) {
                return;
            }
        } catch (\Throwable $e) {
        }
        try {
            $db->query('ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $definition);
        } catch (\Throwable $e) {
            if (stripos($e->getMessage(), 'Duplicate column') === false) {
                throw $e;
            }
        }
    }

    protected function normalizeRow($row)
    {
        if (!is_array($row) || empty($row)) {
            return array();
        }
        $brand = strtoupper(trim((string) ($row['brand_id'] ?? '')));
        $branch = trim((string) ($row['branch_id'] ?? ''));
        if ($brand !== '' && !preg_match('/^BR[A-Z0-9]+$/', $brand)) {
            $brand = '';
        }
        $row['brand_id'] = $brand;
        $row['branch_id'] = $branch;
        return $row;
    }

    public function findByFactorBrand($factorBrandId, $factorBranchId = '')
    {
        $this->ensureSchema();
        $factorBrandId = strtoupper(trim((string) $factorBrandId));
        $factorBranchId = trim((string) $factorBranchId);
        if ($factorBrandId === '') {
            return array();
        }
        $db = DmsDatabase::ci();
        $brandCol = 'brand_id';
        $branchCol = 'branch_id';
        $builder = $db->table('dms_tenant_factor_map')->where($brandCol, $factorBrandId)->where('status', 'active');
        if ($factorBranchId !== '') {
            $builder->groupStart()
                ->where($branchCol, $factorBranchId)
                ->orWhere($branchCol, null)
                ->orWhere($branchCol, '')
                ->groupEnd()
                ->orderBy($branchCol, 'DESC');
        }
        $row = $builder->orderBy('id', 'ASC')->get()->getRowArray();
        return $this->normalizeRow(is_array($row) ? $row : array());
    }

    public function findByLocalCompany($companyId, $brandId = 0, $branchId = 0)
    {
        $this->ensureSchema();
        $companyId = (int) $companyId;
        if ($companyId <= 0) {
            return array();
        }
        $db = DmsDatabase::ci();
        $builder = $db->table('dms_tenant_factor_map')->where('company_id', $companyId)->where('status', 'active');
        $row = $builder->orderBy('id', 'ASC')->get()->getRowArray();
        return $this->normalizeRow(is_array($row) ? $row : array());
    }

    public function seedIfEmpty($companyId, $brandId, $branchId, $factorBrandId, $factorBranchId, $notes = '')
    {
        $existing = $this->findByFactorBrand($factorBrandId, $factorBranchId);
        if (!empty($existing['id'])) {
            return $existing;
        }
        $factorBrandId = strtoupper(trim((string) $factorBrandId));
        $factorBranchId = trim((string) $factorBranchId);
        if ($factorBrandId === '' || !preg_match('/^BR[A-Z0-9]+$/', $factorBrandId)) {
            return array();
        }
        $now = date('Y-m-d H:i:s');
        DmsDatabase::ci()->table('dms_tenant_factor_map')->insert(array(
            'company_id' => (int) $companyId,
            'brand_id' => $factorBrandId,
            'branch_id' => $factorBranchId !== '' ? $factorBranchId : null,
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
        $this->ensureSchema();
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
        $db = DmsDatabase::ci();
        $maxRow = $db->table('dms_tenant_factor_map')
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
            'Auto-mapped on first authorized DMS open for Factor brand ' . $factorBrandId
        );
    }
}
