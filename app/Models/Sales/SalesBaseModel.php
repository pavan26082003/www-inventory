<?php

namespace App\Models\Sales;

use Config\Sales_Database;
use CodeIgniter\Database\BaseConnection;

/**
 * Tenant-scoped Sales query helper. Business workflows stay in services.
 * PHP 7.4 compatible.
 */
class SalesBaseModel
{
    /** @var array<string,mixed> */
    protected static $activeContext = array();

    /**
     * The Sales or CRM request that already passed entry authorization.
     * Display-name lookups use this actor and brand. They do not open Factor.
     *
     * @param array<string,mixed> $context
     */
    public static function rememberContext(array $context)
    {
        self::$activeContext = $context;
    }
    /** @var BaseConnection */
    protected $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?: Sales_Database::ci();
    }

    public function db(): BaseConnection
    {
        return $this->db;
    }

    public function tableExists(string $table): bool
    {
        try {
            return $this->db->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function companyId(array $context): int
    {
        return (int) ($context['company_id'] ?? $context['brand_id'] ?? 0);
    }

    public function brandId(array $context): int
    {
        return (int) ($context['brand_id'] ?? 0);
    }

    public function factorBrandId(array $context): string
    {
        $canonical = strtoupper(trim((string) ($context['brand_id'] ?? '')));
        if (preg_match('/^BR[A-Z0-9]+$/', $canonical)) {
            return $canonical;
        }
        $code = strtoupper(trim((string) ($context['factor_brand_id'] ?? $context['brand_code'] ?? '')));
        if ($code !== '') {
            return $code;
        }
        // Resolve from local company/brand via tenant map when context only has ints.
        $companyId = $this->companyId($context);
        $brandId = $this->brandId($context);
        if ($companyId <= 0 && $brandId <= 0) {
            return '';
        }
        try {
            $map = (new SalesTenantFactorMapModel())->findByLocalCompany(
                $companyId > 0 ? $companyId : $brandId,
                $brandId > 0 ? $brandId : $companyId,
                0
            );
            return strtoupper(trim((string) ($map['factor_brand_id'] ?? '')));
        } catch (\Throwable $e) {
            return '';
        }
    }

    public function factorBranchId(array $context): string
    {
        $canonical = trim((string) ($context['branch_id'] ?? ''));
        if (preg_match('/^BH[A-Z0-9]+$/i', $canonical)) {
            return $canonical;
        }
        $code = trim((string) ($context['factor_branch_id'] ?? $context['branch_code'] ?? ''));
        if ($code !== '') {
            return $code;
        }
        $auth = trim((string) ($context['factor_auth_branch_id'] ?? ''));
        if ($auth !== '') {
            return $auth;
        }
        try {
            $brand = $this->factorBrandId($context);
            if ($brand === '') {
                return '';
            }
            $map = (new SalesTenantFactorMapModel())->findByFactorBrand($brand, '');
            return trim((string) ($map['factor_branch_id'] ?? ''));
        } catch (\Throwable $e) {
            return '';
        }
    }

    public function salesUserRolesHasColumn($column): bool
    {
        static $cache = null;
        if ($cache === null) {
            $cache = array();
            try {
                if ($this->tableExists('sales_user_roles')) {
                    foreach ($this->db->getFieldNames('sales_user_roles') as $field) {
                        $cache[strtolower((string) $field)] = true;
                    }
                }
            } catch (\Throwable $e) {
                $cache = array();
            }
        }
        return !empty($cache[strtolower((string) $column)]);
    }

    public function userId(array $context): int
    {
        return (int) ($context['user_id'] ?? $context['external_user_id'] ?? 0);
    }

    public function personLabel($userId): string
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return 'Unassigned';
        }
        $names = $this->personLabels(array($userId));
        return $names[$userId] ?? 'Unmapped owner';
    }

    public function personLabels(array $ids): array
    {
        static $cache = array();
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $missing = array();
        foreach ($ids as $id) {
            if (!array_key_exists($id, $cache)) {
                $missing[] = $id;
            }
        }
        if ($missing) {
            $found = array();
            $context = self::$activeContext;
            $actorId = (int) ($context['user_id'] ?? $context['external_user_id'] ?? 0);
            $brandId = strtoupper(trim((string) ($context['factor_brand_id'] ?? '')));
            $branchId = trim((string) ($context['factor_branch_id'] ?? ''));
            if ($branchId === '') {
                $branchId = trim((string) ($context['factor_auth_branch_id'] ?? ''));
            }
            if (!empty($context['can_access']) && $actorId > 0 && $brandId !== '') {
                try {
                    $found = (new \App\Services\Sales\SalesFactorApiClient())->lookupDisplayNames(
                        $actorId,
                        $brandId,
                        $branchId,
                        $missing
                    );
                } catch (\Throwable $e) {
                    $found = array();
                }
            }
            foreach ($missing as $id) {
                $cache[$id] = $found[$id] ?? 'Unmapped owner';
            }
        }
        $out = array();
        foreach ($ids as $id) {
            $out[$id] = $cache[$id];
        }
        return $out;
    }

    /**
     * Brand-wide reads/writes (Integrations, shared catalog). Clears branch scope
     * so applyTenant does not partition by BH….
     */
    public function brandWideContext(array $context): array
    {
        $ctx = $context;
        $ctx['factor_branch_id'] = '';
        $ctx['branch_scope'] = 'all';
        $ctx['skip_branch_scope'] = 1;
        return $ctx;
    }

    public function applyTenant($builder, array $context)
    {
        $companyId = $this->companyId($context);
        $brandId = $this->brandId($context);
        if ($companyId > 0 && $this->builderHasColumn($builder, 'company_id')) {
            $builder->where('company_id', $companyId);
        }
        if ($brandId > 0 && $this->builderHasColumn($builder, 'brand_id')) {
            $builder->where('brand_id', $brandId);
        }
        $branchScope = strtolower(trim((string) ($context['branch_scope'] ?? '')));
        $skipBranch = !empty($context['skip_branch_scope']) || $branchScope === 'all';
        $factorBranch = trim((string) ($context['factor_branch_id'] ?? ''));
        $factorBrand = trim((string) ($context['factor_brand_id'] ?? $context['brand_code'] ?? ''));
        // Prefer Factor brand code when present (in addition to local numeric brand_id).
        if ($factorBrand !== '' && $this->builderHasColumn($builder, 'factor_brand_id')) {
            $builder->where('factor_brand_id', $factorBrand);
        }
        // Specific Applist branch: exact BH… only. Brand-level reads are the
        // caller's authorized branches, not every branch on the brand.
        if ($this->builderHasColumn($builder, 'factor_branch_id') && empty($context['skip_branch_scope'])) {
            $allowed = array();
            if (isset($context['allowed_branch_ids']) && is_array($context['allowed_branch_ids'])) {
                foreach ($context['allowed_branch_ids'] as $allowedId) {
                    $allowedId = strtoupper(trim((string) $allowedId));
                    if ($allowedId !== '') {
                        $allowed[$allowedId] = $allowedId;
                    }
                }
            }
            $shareBrandRows = !empty($context['include_brand_shared_rows']);
            if ($shareBrandRows) {
                $builder->groupStart();
            }
            if (!$skipBranch && $factorBranch !== '') {
                $factorBranch = strtoupper($factorBranch);
                if ($allowed && !isset($allowed[$factorBranch])) {
                    $builder->where('factor_branch_id', '__unauthorized__');
                } else {
                    $builder->where('factor_branch_id', $factorBranch);
                }
            } elseif ($allowed) {
                $builder->whereIn('factor_branch_id', array_values($allowed));
            } elseif (isset($context['allowed_branch_ids']) && is_array($context['allowed_branch_ids'])) {
                $builder->where('factor_branch_id', '__unauthorized__');
            }
            if ($shareBrandRows) {
                $builder->orGroupStart();
                if ($this->builderHasColumn($builder, 'channel')) {
                    $builder->where('channel', 'instagram');
                }
                $builder->groupStart();
                $builder->where('factor_branch_id', null);
                $builder->orWhere('factor_branch_id', '');
                $builder->groupEnd();
                $builder->groupEnd();
                $builder->groupEnd();
            }
        }
        if ($this->builderHasColumn($builder, 'deleted_at')) {
            $builder->where('deleted_at', null);
        }
        return $builder;
    }

    /**
     * Stamp Factor brand/branch codes onto a row when columns exist.
     *
     * Operational tables: uses SalesFactorOwnershipService (no silent factor_auth_branch_id).
     * Pass $options['shared']=true or a shared table name for brand-only catalog/config.
     * Pass $options['parent'] / $options['payload'] for inheritance / All Branches destination.
     * Pass $options['ownership_resolved']=true when context was already resolved for create.
     *
     * @param array<string,mixed> $options
     */
    public function stampFactorScope(array $row, array $context, string $table = '', array $options = array()): array
    {
        $hasBrandCol = $table !== ''
            ? $this->db->fieldExists('factor_brand_id', $table)
            : true;
        $hasBranchCol = $table !== ''
            ? $this->db->fieldExists('factor_branch_id', $table)
            : true;

        $shared = !empty($options['shared'])
            || ($table !== '' && \App\Services\Sales\SalesFactorOwnershipService::isSharedTable($table));
        $operational = $table !== '' && \App\Services\Sales\SalesFactorOwnershipService::isOperationalTable($table);
        $already = !empty($options['ownership_resolved']);

        if (!$already && ($operational || !empty($options['parent']) || !empty($options['payload']) || array_key_exists('require_branch', $options))) {
            $opts = $options;
            $opts['table'] = $table;
            if ($shared) {
                $opts['shared'] = true;
            }
            $row = (new \App\Services\Sales\SalesFactorOwnershipService())->stampRow($row, $context, $table, $opts);
        } else {
            $factorBrand = $this->factorBrandId($context);
            $factorBranch = trim((string) ($context['factor_branch_id'] ?? ''));
            // Never fall back to factor_auth_branch_id for operational ownership.
            // Shared / already-resolved contexts may leave branch empty.
            if ($hasBrandCol && $factorBrand !== '') {
                $row['factor_brand_id'] = $factorBrand;
            }
            if ($hasBranchCol && $factorBranch !== '') {
                $row['factor_branch_id'] = $factorBranch;
            }
        }

        if (!$hasBrandCol) {
            unset($row['factor_brand_id']);
        }
        if (!$hasBranchCol) {
            unset($row['factor_branch_id']);
        }
        // Operational table missing columns: fail closed rather than create unscoped rows.
        if ($operational && $hasBranchCol === false && $table !== '') {
            throw new \RuntimeException(
                'Table ' . $table . ' is missing factor_branch_id; controlled schema migration required before create.'
            );
        }
        if ($operational && $hasBrandCol === false && $table !== '') {
            throw new \RuntimeException(
                'Table ' . $table . ' is missing factor_brand_id; controlled schema migration required before create.'
            );
        }
        if ($operational && $hasBranchCol && trim((string) ($row['factor_branch_id'] ?? '')) === '' && empty($options['shared'])) {
            throw new \InvalidArgumentException('Select an authorized branch before creating this record.');
        }
        return $row;
    }

    protected function builderHasColumn($builder, string $column): bool
    {
        try {
            $table = $builder->getTable();
            return $this->db->fieldExists($column, $table);
        } catch (\Throwable $e) {
            return true;
        }
    }

    public function nextNumber(array $context, string $key, string $prefix, array $fmt = array()): string
    {
        $companyId = max(1, $this->companyId($context));
        $brandId = max(1, $this->brandId($context));
        $year = date('Y');
        $db = $this->db;
        $prefix = rtrim((string) ($fmt['prefix'] ?? $prefix), '-');
        $digits = max(2, min(8, (int) ($fmt['digits'] ?? 4)));
        $includeYear = !isset($fmt['year']) || !empty($fmt['year']);

        if ($this->tableExists('sales_sequence_numbers')) {
            $builder = $db->table('sales_sequence_numbers')
                ->where('company_id', $companyId)
                ->where('brand_id', $brandId);
            if ($db->fieldExists('doc_type', 'sales_sequence_numbers')) {
                $builder->where('doc_type', $key);
            } else {
                $builder->where('prefix', $prefix);
            }
            $row = $builder->get()->getRowArray();
            if (!$row) {
                $ins = array(
                    'company_id' => $companyId,
                    'brand_id' => $brandId,
                    'prefix' => $prefix,
                    'next_number' => 2,
                    'created_at' => date('Y-m-d H:i:s'),
                );
                if ($db->fieldExists('branch_id', 'sales_sequence_numbers')) {
                    $ins['branch_id'] = 0;
                }
                if ($db->fieldExists('sales_type_id', 'sales_sequence_numbers')) {
                    $ins['sales_type_id'] = 0;
                }
                if ($db->fieldExists('doc_type', 'sales_sequence_numbers')) {
                    $ins['doc_type'] = $key;
                }
                if ($db->fieldExists('include_year', 'sales_sequence_numbers')) {
                    $ins['include_year'] = $includeYear ? 1 : 0;
                }
                if ($db->fieldExists('padding', 'sales_sequence_numbers')) {
                    $ins['padding'] = $digits;
                }
                $db->table('sales_sequence_numbers')->insert($ins);
                $n = 1;
            } else {
                $n = (int) ($row['next_number'] ?? 1);
                $upd = array(
                    'next_number' => $n + 1,
                    'updated_at' => date('Y-m-d H:i:s'),
                );
                if ($db->fieldExists('prefix', 'sales_sequence_numbers')) {
                    $upd['prefix'] = $prefix;
                }
                $db->table('sales_sequence_numbers')->where('id', (int) $row['id'])->update($upd);
                if (empty($fmt['digits']) && $db->fieldExists('padding', 'sales_sequence_numbers') && !empty($row['padding'])) {
                    $digits = max(2, min(8, (int) $row['padding']));
                }
                if (!isset($fmt['year']) && $db->fieldExists('include_year', 'sales_sequence_numbers')) {
                    $includeYear = !empty($row['include_year']);
                }
            }
            $seq = str_pad((string) $n, $digits, '0', STR_PAD_LEFT);
            return $includeYear ? ($prefix . '-' . $year . '-' . $seq) : ($prefix . '-' . $seq);
        }

        $seq = str_pad((string) random_int(1000, 9999), $digits, '0', STR_PAD_LEFT);
        return $includeYear ? ($prefix . '-' . $year . '-' . $seq) : ($prefix . '-' . $seq);
    }

    public function paginateQuery($builder, int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $perPage = min(200, max(1, $perPage));
        $countBuilder = clone $builder;
        $total = (int) $countBuilder->countAllResults(false);
        $rows = $builder->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();
        return array(
            'items' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        );
    }
}
