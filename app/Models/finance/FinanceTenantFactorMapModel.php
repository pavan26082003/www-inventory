<?php

namespace App\Models\finance;

use Config\Finance_Database;

/**
 * Maps finance_db operational company_id ↔ Factor brand_id/branch_id (ERP-style string IDs).
 * PHP 7.4.33 compatible.
 */
class FinanceTenantFactorMapModel
{
    public function ensureSchema()
    {
        $db = Finance_Database::ci();
        if (!$db->tableExists('finance_tenant_factor_map')) {
            $db->query("CREATE TABLE IF NOT EXISTS finance_tenant_factor_map (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT,
              company_id INT UNSIGNED NOT NULL,
              brand_id VARCHAR(80) NOT NULL,
              branch_id VARCHAR(60) NULL,
              status VARCHAR(20) NOT NULL DEFAULT 'active',
              notes VARCHAR(255) NULL,
              synced_at DATETIME NULL,
              created_at DATETIME NOT NULL,
              updated_at DATETIME NOT NULL,
              PRIMARY KEY (id),
              UNIQUE KEY uq_finance_map_brand_branch (brand_id, branch_id),
              KEY idx_finance_map_company (company_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        // Identity tables use ERP-style brand_id / branch_id (Factor string values).
        $this->ensureColumn($db, 'finance_users', 'brand_id', 'VARCHAR(80) NULL');
        $this->ensureColumn($db, 'finance_users', 'branch_id', 'VARCHAR(60) NULL');
        $this->ensureColumn($db, 'finance_users', 'module_access_status', 'VARCHAR(40) NULL');
        $this->ensureColumn($db, 'finance_users', 'access_block_reason', 'VARCHAR(80) NULL');
        $this->ensureColumn($db, 'finance_users', 'erp_grant_ref', 'VARCHAR(80) NULL');
        $this->ensureColumn($db, 'finance_users', 'access_synced_at', 'DATETIME NULL');
        if ($db->tableExists('finance_branches')) {
            $this->ensureColumn($db, 'finance_branches', 'brand_id', 'VARCHAR(80) NULL');
            $this->ensureColumn($db, 'finance_branches', 'branch_id', 'VARCHAR(60) NULL');
        }
        if ($db->tableExists('finance_companies')) {
            $this->ensureColumn($db, 'finance_companies', 'brand_id', 'VARCHAR(80) NULL');
        }
    }

    protected function ensureColumn($db, $table, $column, $definition)
    {
        if (!$db->tableExists($table)) {
            return;
        }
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

    /**
     * Normalize map row: brand_id/branch_id are Factor strings.
     * Also expose legacy factor_* keys for transitional callers.
     */
    protected function normalizeRow($row)
    {
        if (!is_array($row) || empty($row)) {
            return array();
        }
        $brand = strtoupper(trim((string) ($row['brand_id'] ?? $row['factor_brand_id'] ?? '')));
        $branch = trim((string) ($row['branch_id'] ?? $row['factor_branch_id'] ?? ''));
        // Reject numeric leftovers accidentally stored as brand
        if ($brand !== '' && !preg_match('/^BR[A-Z0-9]+$/', $brand)) {
            if (!empty($row['factor_brand_id']) && preg_match('/^BR[A-Z0-9]+$/', strtoupper((string) $row['factor_brand_id']))) {
                $brand = strtoupper(trim((string) $row['factor_brand_id']));
            } else {
                $brand = '';
            }
        }
        $row['brand_id'] = $brand;
        $row['branch_id'] = $branch;
        $row['factor_brand_id'] = $brand;
        $row['factor_branch_id'] = $branch;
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
        $db = Finance_Database::ci();
        $brandCol = $db->fieldExists('brand_id', 'finance_tenant_factor_map') ? 'brand_id' : 'factor_brand_id';
        $branchCol = $db->fieldExists('branch_id', 'finance_tenant_factor_map') ? 'branch_id' : 'factor_branch_id';
        $builder = $db->table('finance_tenant_factor_map')
            ->where($brandCol, $factorBrandId)
            ->where('status', 'active');
        if ($factorBranchId !== '') {
            $builder->groupStart()
                ->where($branchCol, $factorBranchId)
                ->orWhere($branchCol, null)
                ->orWhere($branchCol, '')
                ->groupEnd();
            $builder->orderBy($branchCol, 'DESC');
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
        $db = Finance_Database::ci();
        $builder = $db->table('finance_tenant_factor_map')
            ->where('company_id', $companyId)
            ->where('status', 'active');
        // branchId may be legacy numeric; only filter when map still has numeric branch (pre-convert)
        // After convert, branch_id is Factor string — ignore numeric branch filter.
        $branchColType = '';
        try {
            foreach ($db->getFieldData('finance_tenant_factor_map') as $f) {
                if (strcasecmp($f->name, 'branch_id') === 0) {
                    $branchColType = strtolower((string) $f->type);
                    break;
                }
            }
        } catch (\Throwable $e) {
        }
        $branchId = (int) $branchId;
        if ($branchId > 0 && (strpos($branchColType, 'int') !== false)) {
            $builder->groupStart()
                ->where('branch_id', $branchId)
                ->orWhere('branch_id', null)
                ->groupEnd();
            $builder->orderBy('branch_id', 'DESC');
        }
        $row = $builder->orderBy('id', 'ASC')->get()->getRowArray();
        return $this->normalizeRow(is_array($row) ? $row : array());
    }

    public function seedIfEmpty($companyId, $brandId, $branchId, $factorBrandId, $factorBranchId, $notes = '')
    {
        $this->ensureSchema();
        $existing = $this->findByFactorBrand($factorBrandId, $factorBranchId);
        if (!empty($existing['id'])) {
            return $existing;
        }
        $now = date('Y-m-d H:i:s');
        $factorBrandId = strtoupper(trim((string) $factorBrandId));
        $factorBranchId = trim((string) $factorBranchId);
        if ($factorBrandId === '' || !preg_match('/^BR[A-Z0-9]+$/', $factorBrandId)) {
            return array();
        }
        Finance_Database::ci()->table('finance_tenant_factor_map')->insert(array(
            'company_id' => (int) $companyId,
            'brand_id' => $factorBrandId,
            'branch_id' => $factorBranchId !== '' ? $factorBranchId : null,
            'status' => 'active',
            'notes' => $notes !== '' ? $notes : null,
            'synced_at' => $now,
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
        $maxRow = Finance_Database::ci()->table('finance_tenant_factor_map')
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
            'Auto-mapped on first authorized Finance open for Factor brand ' . $factorBrandId
        );
    }

    public function listActiveMaps()
    {
        $this->ensureSchema();
        $rows = Finance_Database::ci()->table('finance_tenant_factor_map')
            ->where('status', 'active')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        $out = array();
        foreach ((array) $rows as $row) {
            $out[] = $this->normalizeRow($row);
        }
        return $out;
    }
}
