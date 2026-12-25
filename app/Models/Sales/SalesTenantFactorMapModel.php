<?php

namespace App\Models\Sales;

use Config\Sales_Database;

/**
 * Maps sales_db company_id ↔ Factor brand_id/branch_id (ERP-style strings).
 * PHP 7.4.33 compatible.
 */
class SalesTenantFactorMapModel
{
    public function ensureSchema()
    {
        $db = Sales_Database::ci();
        if (!$db->tableExists('sales_tenant_factor_map')) {
            $db->query("CREATE TABLE IF NOT EXISTS sales_tenant_factor_map (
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
              KEY idx_sales_map_company (company_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        if ($db->tableExists('sales_user_roles')) {
            $this->ensureColumn($db, 'sales_user_roles', 'brand_id', 'VARCHAR(80) NULL');
            $this->ensureColumn($db, 'sales_user_roles', 'branch_id', 'VARCHAR(60) NULL');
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
        $brand = strtoupper(trim((string) ($row['brand_id'] ?? $row['factor_brand_id'] ?? '')));
        $branch = trim((string) ($row['branch_id'] ?? $row['factor_branch_id'] ?? ''));
        if ($brand !== '' && !preg_match('/^BR[A-Z0-9]+$/', $brand)) {
            $brand = '';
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
        $db = Sales_Database::ci();
        $brandCol = $db->fieldExists('brand_id', 'sales_tenant_factor_map') ? 'brand_id' : 'factor_brand_id';
        $branchCol = $db->fieldExists('branch_id', 'sales_tenant_factor_map') ? 'branch_id' : 'factor_branch_id';
        $builder = $db->table('sales_tenant_factor_map')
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
        $db = Sales_Database::ci();
        $row = $db->table('sales_tenant_factor_map')
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();
        return $this->normalizeRow(is_array($row) ? $row : array());
    }

    public function seedIfEmpty($companyId, $brandId, $branchId, $factorBrandId, $factorBranchId, $notes = '')
    {
        $this->ensureSchema();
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
        Sales_Database::ci()->table('sales_tenant_factor_map')->insert(array(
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
     * After Factor already authorized this brand/branch, ensure a local Sales
     * tenant row exists so a newly granted Control Center brand can open
     * Sales the same way HRMS opens without a pre-seeded map.
     *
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
        // Brand-wide map (any branch) is enough for open; keep one company per Factor brand.
        $existingBrand = $this->findByFactorBrand($factorBrandId, '');
        if (!empty($existingBrand['id'])) {
            return $existingBrand;
        }

        $db = Sales_Database::ci();
        $maxRow = $db->table('sales_tenant_factor_map')
            ->selectMax('company_id', 'max_company_id')
            ->get()
            ->getRowArray();
        $companyId = max(1, ((int) ($maxRow['max_company_id'] ?? 0)) + 1);

        // Always seed brand-wide (empty branch). Applist BH… is request scope in
        // SalesContextService, not a second sales_tenant_factor_map identity.
        return $this->seedIfEmpty(
            $companyId,
            0,
            0,
            $factorBrandId,
            '',
            'Auto-mapped on first authorized Sales open for Factor brand ' . $factorBrandId
            . ($factorBranchId !== '' ? (' (opened via ' . $factorBranchId . ')') : '')
        );
    }
}
