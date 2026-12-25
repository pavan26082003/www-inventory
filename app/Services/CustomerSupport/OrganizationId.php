<?php

namespace App\Services\CustomerSupport;

/**
 * Canonical Factor organization identifiers vs local Customer Support isolation keys.
 *
 * Factor brand:  BR…  (varchar)
 * Factor branch: BH…  (varchar) or company-wide "all"
 * Local desk:    support_brand_id (bigint) — never equal to Factor brand by coincidence
 *
 * PHP 7.4.33 compatible.
 */
class OrganizationId
{
    /**
     * @param mixed $value
     * @return bool
     */
    public static function isFactorBrandCode($value)
    {
        $value = strtoupper(trim((string) $value));
        return (bool) preg_match('/^BR[A-Z0-9]{4,}$/', $value);
    }

    /**
     * @param mixed $value
     * @return bool
     */
    public static function isFactorBranchCode($value)
    {
        $value = strtoupper(trim((string) $value));
        if ($value === 'ALL') {
            return true;
        }
        return (bool) preg_match('/^BH[A-Z0-9]{4,}$/', $value);
    }

    /**
     * Normalize a Factor brand code or return empty string.
     *
     * @param mixed $value
     * @return string
     */
    public static function normalizeBrand($value)
    {
        $value = strtoupper(trim((string) $value));
        return self::isFactorBrandCode($value) ? $value : '';
    }

    /**
     * Normalize a Factor branch code or return empty string.
     *
     * @param mixed $value
     * @return string
     */
    public static function normalizeBranch($value)
    {
        $value = strtoupper(trim((string) $value));
        if ($value === 'ALL') {
            return 'all';
        }
        return self::isFactorBranchCode($value) ? $value : '';
    }

    /**
     * Local CS workspace isolation key (numeric). Rejects BR… strings.
     * Deprecated for active authority — prefer workspaceId() + normalizeBrand().
     *
     * @param mixed $value
     * @return int
     */
    public static function supportBrandId($value)
    {
        if (is_string($value) && self::isFactorBrandCode($value)) {
            return 0;
        }
        $id = (int) $value;
        return $id > 0 ? $id : 0;
    }

    /**
     * Customer Support workspace id (cs_support_workspaces.id).
     *
     * @param mixed $value
     * @return int
     */
    public static function workspaceId($value)
    {
        if (is_string($value) && (self::isFactorBrandCode($value) || self::isFactorBranchCode($value))) {
            return 0;
        }
        $id = (int) $value;
        return $id > 0 ? $id : 0;
    }

    /**
     * Reject ambiguous requests that send a legacy numeric as if it were a Factor brand.
     *
     * @param mixed $value
     * @return string empty when not a canonical Factor brand
     */
    public static function requireFactorBrandOrEmpty($value)
    {
        return self::normalizeBrand($value);
    }

    /**
     * Apply a Factor branch equality filter that works before and after build_47 cutover.
     *
     * Pre-cutover: numeric `branch_id` + optional `canonical_branch_id`.
     * Post-cutover: varchar `branch_id` (BH…) + `legacy_branch_id`.
     *
     * @param object $builder CI4 query builder
     * @param string $alias table alias (e.g. "t") or empty for no prefix
     * @param mixed $branchId BH… code or legacy numeric id
     * @param object|null $db database connection for fieldExists (optional)
     * @param string $table physical table name for fieldExists (optional)
     * @return void
     */
    public static function applyBranchEquals($builder, $alias, $branchId, $db = null, $table = '')
    {
        if (!is_object($builder)) {
            return;
        }

        $prefix = ($alias !== null && $alias !== '') ? (rtrim((string) $alias, '.') . '.') : '';
        $bh = self::normalizeBranch($branchId);
        $legacy = (int) $branchId;

        $hasLegacyCol = false;
        $branchIsVarchar = false;
        $hasCanonicalCol = false;
        if ($db !== null && $table !== '' && is_object($db) && method_exists($db, 'fieldExists')) {
            $hasLegacyCol = (bool) $db->fieldExists('legacy_branch_id', $table);
            $hasCanonicalCol = (bool) $db->fieldExists('canonical_branch_id', $table);
            if (method_exists($db, 'getFieldData')) {
                foreach ((array) $db->getFieldData($table) as $field) {
                    if (isset($field->name) && $field->name === 'branch_id') {
                        $type = isset($field->type) ? strtolower((string) $field->type) : '';
                        $branchIsVarchar = (strpos($type, 'char') !== false || strpos($type, 'text') !== false);
                        break;
                    }
                }
            } elseif ($hasLegacyCol) {
                // build_47 renames numeric branch_id → legacy_branch_id then adds varchar branch_id
                $branchIsVarchar = true;
            }
        }

        if ($bh !== '' && $bh !== 'all') {
            if ($branchIsVarchar || $hasLegacyCol) {
                $builder->groupStart()
                    ->where($prefix . 'branch_id', $bh);
                if ($hasCanonicalCol) {
                    $builder->orWhere($prefix . 'canonical_branch_id', $bh);
                }
                $builder->groupEnd();
                return;
            }
            if ($hasCanonicalCol) {
                $builder->where($prefix . 'canonical_branch_id', $bh);
                return;
            }
            // No varchar/canonical column available — cannot match a BH code.
            $builder->where('1 = 0', null, false);
            return;
        }

        if ($legacy > 0) {
            if ($hasLegacyCol) {
                $builder->where($prefix . 'legacy_branch_id', $legacy);
            } else {
                $builder->where($prefix . 'branch_id', $legacy);
            }
        }
    }

    /**
     * Normalize a write payload branch value for the current schema shape.
     *
     * @param mixed $branchId
     * @param object|null $db
     * @param string $table
     * @return array{branch_id?:mixed,legacy_branch_id?:int|null,canonical_branch_id?:string|null}
     */
    public static function branchWritePayload($branchId, $db = null, $table = '')
    {
        $out = array();
        if ($branchId === null || $branchId === '') {
            return $out;
        }

        $bh = self::normalizeBranch($branchId);
        $legacy = (int) $branchId;
        $hasLegacyCol = false;
        $branchIsVarchar = false;
        $hasCanonicalCol = false;
        if ($db !== null && $table !== '' && is_object($db) && method_exists($db, 'fieldExists')) {
            $hasLegacyCol = (bool) $db->fieldExists('legacy_branch_id', $table);
            $hasCanonicalCol = (bool) $db->fieldExists('canonical_branch_id', $table);
            if ($hasLegacyCol) {
                $branchIsVarchar = true;
            }
        }

        if ($bh !== '' && $bh !== 'all') {
            if ($branchIsVarchar || $hasLegacyCol) {
                $out['branch_id'] = $bh;
            }
            if ($hasCanonicalCol) {
                $out['canonical_branch_id'] = $bh;
            }
            return $out;
        }

        if ($legacy > 0) {
            if ($hasLegacyCol) {
                $out['legacy_branch_id'] = $legacy;
            } else {
                $out['branch_id'] = $legacy;
            }
        }

        return $out;
    }
}
