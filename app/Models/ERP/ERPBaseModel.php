<?php

namespace App\Models\ERP;

use App\Services\ERP\ErpOrganizationService;
use App\Services\ERP\FactorBranchId;
use Config\ERP_Database;
use mysqli;
use RuntimeException;

class ERPBaseModel
{
    protected mysqli $db;
    protected string $factorSchema;

    /**
     * Surviving erp_db operational tables only.
     * Organization membership and identity live in the default Factor database (users, access, brands, branches).
     * Role masters (erp_roles / erp_user_roles / erp_role_permissions / erp_user_brand_access) were removed.
     * erp_users / erp_user_module_access are retired — do not query them at runtime.
     * Map keys 'users' / 'module_access' remain only for legacy tableName() callers that must be migrated.
     */
    protected array $erpTables = array(
        'users'             => 'erp_users', // RETIRED — use Factor users via getUserById/getUserByEmail
        'module_access'     => 'erp_user_module_access', // RETIRED — use FactorAuthorizationService
        'permissions'       => 'erp_permissions',
        'audit_logs'        => 'erp_audit_logs',
        'financial_periods' => 'erp_financial_periods',
        'fiscal_years'      => 'erp_fiscal_years',
    );

    public function __construct()
    {
        $this->db = ERP_Database::connect();
        $this->factorSchema = \App\Services\ERP\FactorSchema::name();
    }

    protected function tableName(string $key): string
    {
        if (!isset($this->erpTables[$key])) {
            throw new RuntimeException("Unknown ERP table key: {$key}");
        }

        return $this->erpTables[$key];
    }

    protected function fetchAll(string $sql, array $params = array()): array
    {
        $stmt = $this->prepareAndExecute($sql, $params);

        if (!$stmt) {
            return array();
        }

        try {
            $rows = \App\Services\ERP\MysqliStatementRows::all($stmt);
        } catch (\Throwable $e) {
            log_message('error', 'ERP prepared SELECT fetch failed in authorization reader: ' . $e->getMessage());
            $stmt->close();
            return array();
        }
        $stmt->close();
        return $rows;
    }

    protected function fetchOne(string $sql, array $params = array()): array
    {
        $rows = $this->fetchAll($sql, $params);

        return $rows[0] ?? array();
    }

    protected function executeStatement(string $sql, array $params = array()): bool
    {
        $stmt = $this->prepareAndExecute($sql, $params);

        if (!$stmt) {
            return false;
        }

        $ok = $stmt->affected_rows >= 0;
        $stmt->close();

        return $ok;
    }


    protected function updateRows(string $table, array $data, array $where): bool
    {
        if (empty($data) || empty($where)) {
            return false;
        }

        $setParts = array();
        foreach (array_keys($data) as $column) {
            $setParts[] = "`{$column}` = ?";
        }

        $whereParts = array();
        foreach (array_keys($where) as $column) {
            $whereParts[] = "`{$column}` = ?";
        }

        $sql = "UPDATE {$table} SET " . implode(', ', $setParts) . " WHERE " . implode(' AND ', $whereParts);

        return $this->executeStatement($sql, array_merge(array_values($data), array_values($where)));
    }

    protected function insertRow(string $table, array $data): int
    {
        if (empty($data)) {
            return 0;
        }

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = "INSERT INTO {$table} (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->prepareAndExecute($sql, array_values($data));

        if (!$stmt) {
            return 0;
        }

        $insertId = (int) $this->db->insert_id;
        $stmt->close();

        return $insertId;
    }

    protected function prepareAndExecute(string $sql, array $params = array())
    {
        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            log_message('error', 'ERP SQL prepare failed: ' . $this->db->error . ' SQL: ' . $sql);
            return null;
        }

        if (!empty($params)) {
            $types = $this->getParamTypes($params);
            $bindParams = array($types);

            foreach ($params as $key => $value) {
                $bindParams[] = &$params[$key];
            }

            call_user_func_array(array($stmt, 'bind_param'), $bindParams);
        }

        if (!$stmt->execute()) {
            log_message('error', 'ERP SQL execute failed: ' . $stmt->error . ' SQL: ' . $sql);
            $stmt->close();
            return null;
        }

        return $stmt;
    }

    protected function getParamTypes(array $params): string
    {
        $types = '';

        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }

        return $types;
    }

    protected function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    public function getUserById(int $userId): array
    {
        if ($userId <= 0) {
            return array();
        }

        $schema = $this->factorSchema;
        $row = $this->fetchOne(
            "SELECT
                id,
                id AS external_user_id,
                email,
                email AS external_email,
                phone,
                first_name,
                last_name,
                TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS display_name,
                user_type,
                status
             FROM {$schema}.users
             WHERE id = ? AND deleted = 0 AND status = 'active'
             LIMIT 1",
            array($userId)
        );

        return $row;
    }

    public function getUserByEmail(string $email): array
    {
        $email = trim($email);

        if ($email === '') {
            return array();
        }

        $schema = $this->factorSchema;
        $row = $this->fetchOne(
            "SELECT
                id,
                id AS external_user_id,
                email,
                email AS external_email,
                phone,
                first_name,
                last_name,
                TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS display_name,
                user_type,
                status
             FROM {$schema}.users
             WHERE LOWER(email) = LOWER(?) AND deleted = 0 AND status = 'active'
             LIMIT 1",
            array($email)
        );

        return $row;
    }

    /**
     * Active Factor company membership expanded to Factor branches.
     * Does not read removed erp_user_brand_access. Does not create ERP grants.
     */
    public function getUserBrandAccess(int $userId): array
    {
        if ($userId <= 0) {
            return array();
        }

        $organization = new ErpOrganizationService();
        $companies = $organization->listCompanies($userId);
        if ($this->organizationUnavailable($companies)) {
            return array();
        }
        if (empty($companies['ok']) || !is_array($companies['data'] ?? null)) {
            return array();
        }

        $verified = array();
        foreach ($companies['data'] as $company) {
            $companyId = trim((string) ($company['company_id'] ?? ''));
            $canonical = trim((string) ($company['canonical_brand_id'] ?? ($company['brand_code'] ?? '')));
            if ($canonical === '') {
                $canonical = \App\Services\ERP\CanonicalBrandId::grantBrandKey($companyId);
            }
            if ($canonical === '') {
                // Factor access row references a brand code absent from brands — skip, do not invent.
                continue;
            }
            $branches = $organization->listBranches($userId, $canonical !== '' ? $canonical : $companyId);
            if ($this->organizationUnavailable($branches)) {
                return array();
            }
            if (empty($branches['ok']) || !is_array($branches['data'] ?? null)) {
                continue;
            }
            foreach ($branches['data'] as $branch) {
                $branchId = FactorBranchId::normalize($branch['branch_id'] ?? '');
                if ($branchId === '') {
                    continue;
                }
                $verified[] = array(
                    'user_id' => $userId,
                    'brand_id' => $canonical,
                    'branch_id' => $branchId,
                    'access_status' => 'active',
                    'is_default' => !empty($branch['is_head_office']) ? 1 : 0,
                    'brand_name' => (string) ($company['name'] ?? ''),
                    'brand_code' => $canonical,
                    'canonical_brand_id' => $canonical,
                    'logo_path' => '',
                    'branch_name' => (string) ($branch['branch_name'] ?? ''),
                    'branch_code' => (string) ($branch['branch_code'] ?? ''),
                );
            }
        }

        usort($verified, function ($a, $b) {
            $ad = (int) ($a['is_default'] ?? 0);
            $bd = (int) ($b['is_default'] ?? 0);
            if ($ad !== $bd) {
                return $bd - $ad;
            }
            return strcmp((string) ($a['brand_id'] ?? ''), (string) ($b['brand_id'] ?? ''));
        });

        return $verified;
    }

    /**
     * Diagnostic view of Factor membership + ERP module grant branch scopes.
     * Does not authorize by itself and does not invent brand codes.
     *
     * @return array<int, array<string, mixed>>
     */
    public function storedBrandGrants(int $userId): array
    {
        if ($userId <= 0) {
            return array();
        }

        $factorRows = $this->fetchAll(
            "SELECT brand_id, access_status, module_access
             FROM {$this->factorSchema}.access
            WHERE user_id = ?
             ORDER BY id ASC",
            array($userId)
        );
        $organization = new ErpOrganizationService();
        $report = array();
        foreach ($factorRows as $row) {
            $storedBrand = trim((string) ($row['brand_id'] ?? ''));
            $companyId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($storedBrand);
            if ($companyId === '' && preg_match('/^[A-Za-z]/', $storedBrand)) {
                // Preserve unmatched Factor codes for reporting; do not invent brands rows.
                $companyId = '';
            }
            $status = strtolower((string) ($row['access_status'] ?? ''));
            $modules = $this->decodeFactorModuleAccess($row['module_access'] ?? '');
            $entry = array(
                'user_id' => $userId,
                'stored_brand_id' => $storedBrand,
                'brand_id' => $companyId !== '' ? $companyId : $storedBrand,
                'access_status' => $status,
                'factor_modules' => $modules,
                'branch_id' => '',
            );
            if ($companyId === '') {
                $entry['organization_status'] = 'missing_factor_brand';
                $report[] = $entry;
                continue;
            }
            if ($status !== 'active') {
                $entry['organization_status'] = 'factor_membership_' . ($status !== '' ? $status : 'inactive');
                $report[] = $entry;
                continue;
            }
            $branches = $organization->listBranches($userId, $companyId);
            if ($this->organizationUnavailable($branches)) {
                $entry['organization_status'] = 'organization_unavailable';
                $report[] = $entry;
                continue;
            }
            if (empty($branches['ok'])) {
                $entry['organization_status'] = 'company_forbidden';
                $report[] = $entry;
                continue;
            }
            $branchList = is_array($branches['data'] ?? null) ? $branches['data'] : array();
            if (empty($branchList)) {
                $entry['organization_status'] = 'no_active_branches';
                $report[] = $entry;
                continue;
            }
            foreach ($branchList as $branch) {
                $branchId = FactorBranchId::normalize($branch['branch_id'] ?? '');
                if ($branchId === '') {
                    continue;
                }
                $copy = $entry;
                $copy['branch_id'] = $branchId;
                $copy['organization_status'] = 'branch_authorized';
                $report[] = $copy;
            }
        }
        return $report;
    }

    /**
     * @param mixed $raw
     * @return string[]
     */
    protected function decodeFactorModuleAccess($raw): array
    {
        $decoded = json_decode((string) $raw, true);
        $modules = array();
        if (!is_array($decoded)) {
            return $modules;
        }
        foreach ($decoded as $module) {
            $module = strtolower(trim((string) $module));
            if ($module !== '' && !in_array($module, $modules, true)) {
                $modules[] = $module;
            }
        }
        return $modules;
    }

    /**
     * Factor JSON module list introspection (Control Center eligibility display).
     * NOT used as the ERP module authorization gate — see getModuleAccess().
     * Suspended/inactive Factor membership fails closed.
     */
    public function factorAllowsModule(int $factorUserId, $brandId, string $moduleKey): bool
    {
        $availability = $this->factorModuleAvailability($factorUserId, $brandId);
        if (empty($availability['membership'])) {
            return false;
        }
        $moduleKey = strtolower(trim($moduleKey));
        if ($moduleKey === '') {
            return false;
        }
        return in_array($moduleKey, $availability['modules'], true);
    }

    /**
     * Factor membership and Factor module availability.
     * This is not ERP authorization and it never creates an ERP grant.
     *
     * @param mixed $companyId
     * @return array{membership:bool,modules:array<int,string>,brand_id:string}
     */
    public function factorModuleAvailability(int $factorUserId, $companyId): array
    {
        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($companyId);
        $empty = array('membership' => false, 'modules' => array(), 'brand_id' => $brandId);
        if ($factorUserId <= 0 || $brandId === '') {
            return $empty;
        }
        $row = $this->fetchOne(
            'SELECT access_status, module_access FROM ' . $this->factorSchema . '.access WHERE user_id = ? AND brand_id = ? LIMIT 1',
            array($factorUserId, $brandId)
        );
        if (empty($row)) {
            return $empty;
        }
        return array(
            'membership' => strtolower((string) ($row['access_status'] ?? '')) === 'active',
            'modules' => $this->decodeFactorModuleAccess($row['module_access'] ?? ''),
            'brand_id' => $brandId,
        );
    }

    /**
     * Factor organization reads are required. A transport or database failure
     * is not treated as "no companies".
     */
    private function organizationUnavailable(array $result): bool
    {
        return empty($result['ok']) && (string) ($result['error']['code'] ?? '') === 'organization_unavailable';
    }

    /**
     * Resolve active module authorization for a user/company/branch.
     *
     * Factor-only authority (2026-10-30 refactor):
     * $userId is the Factor users.id. Authorization uses Factor membership,
     * access.module_access JSON, subscriptions, and branch scope via
     * FactorAuthorizationService. ERP erp_user_module_access is not consulted.
     *
     * Returns a synthetic grant-shaped array for backward-compatible callers.
     */
    public function getModuleAccess(int $userId, $brandId, $branchId, string $moduleKey): array
    {
        $branchId = FactorBranchId::normalize($branchId);
        $brandKey = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        $moduleKey = strtolower(trim($moduleKey));
        if ($userId <= 0 || $brandKey === '' || $branchId === '' || $moduleKey === '') {
            return array();
        }

        try {
            return (new \App\Services\Factor\FactorAuthorizationService())
                ->authorizeAsGrant($userId, $brandKey, $branchId, $moduleKey);
        } catch (\Throwable $e) {
            log_message('error', 'Factor getModuleAccess failed closed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Soft role projection from Factor authorization access_level.
     * Does not query erp_user_module_access or removed erp_roles tables.
     */
    public function getUserRoles(int $userId, $brandId, $branchId = '', ?string $moduleKey = null): array
    {
        $branchId = FactorBranchId::normalize($branchId);
        $brandKey = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        if ($userId <= 0 || $brandKey === '' || $branchId === '') {
            return array();
        }

        if ($moduleKey !== null && $moduleKey !== '') {
            $moduleKey = strtolower(trim($moduleKey));
            $grant = $this->getModuleAccess($userId, $brandKey, $branchId, $moduleKey);
            if (empty($grant)) {
                return array();
            }
            $level = strtolower(trim((string) ($grant['access_level'] ?? 'viewer')));
            $mk = strtolower(trim((string) ($grant['module_key'] ?? $moduleKey)));
            return array(array(
                'id' => 0,
                'role_key' => $mk . '_' . $level,
                'role_name' => strtoupper($mk) . ' ' . ucfirst($level),
                'module_key' => $mk,
                'brand_id' => $brandKey,
                'branch_id' => $branchId,
                'is_primary' => 1,
                'access_level' => $level,
            ));
        }

        $listed = (new \App\Services\Factor\FactorAuthorizationService())
            ->listAssignedModules($userId, $brandKey);
        $moduleKeys = !empty($listed['ok']) ? $listed['modules'] : array();

        $out = array();
        $seen = array();
        foreach ($moduleKeys as $mk) {
            $mk = strtolower(trim((string) $mk));
            if ($mk === '' || isset($seen[$mk])) {
                continue;
            }
            $resolved = $this->getModuleAccess($userId, $brandKey, $branchId, $mk);
            if (empty($resolved)) {
                continue;
            }
            $seen[$mk] = true;
            $level = strtolower(trim((string) ($resolved['access_level'] ?? 'viewer')));
            $out[] = array(
                'id' => 0,
                'role_key' => $mk . '_' . $level,
                'role_name' => strtoupper($mk) . ' ' . ucfirst($level),
                'module_key' => $mk,
                'brand_id' => $brandKey,
                'branch_id' => $branchId,
                'is_primary' => 1,
                'access_level' => $level,
            );
        }
        return $out;
    }

    /**
     * Permission keys derived from erp_permissions catalogue × access_level.
     * Suspended / Factor-revoked modules yield no permissions. No role tables.
     */
    public function getUserPermissions(int $userId, $brandId, $branchId = '', ?string $moduleKey = null): array
    {
        $branchId = FactorBranchId::normalize($branchId);
        $brandKey = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        if ($userId <= 0 || $brandKey === '' || $branchId === '') {
            return array();
        }

        $roles = $this->getUserRoles($userId, $brandKey, $branchId, $moduleKey);
        if (empty($roles)) {
            return array();
        }

        $permissionMap = array();
        $permissionsTable = $this->tableName('permissions');

        foreach ($roles as $role) {
            $mk = strtolower((string) ($role['module_key'] ?? ''));
            $level = strtolower((string) ($role['access_level'] ?? 'viewer'));
            if ($mk === '') {
                continue;
            }
            $catalogue = $this->fetchAll(
                "
                SELECT permission_key
                FROM {$permissionsTable}
                WHERE status = 'active'
                  AND (module_key = ? OR module_key = 'erp')
                ORDER BY permission_key ASC
                ",
                array($mk)
            );
            foreach ($catalogue as $permRow) {
                $key = (string) ($permRow['permission_key'] ?? '');
                if ($key !== '' && $this->accessLevelAllowsPermission($level, $key, $mk)) {
                    $permissionMap[$key] = true;
                }
            }
        }

        return array_values(array_keys($permissionMap));
    }

    /**
     * Conservative permission filter by operational access_level.
     * Does not invent new permission keys; only filters the catalogue.
     */
    protected function accessLevelAllowsPermission(string $level, string $permissionKey, string $moduleKey): bool
    {
        $level = strtolower(trim($level));
        $permissionKey = strtolower(trim($permissionKey));
        $moduleKey = strtolower(trim($moduleKey));
        if ($permissionKey === '') {
            return false;
        }

        // Privilege-management keys stay owner/admin only.
        $privileged = (
            strpos($permissionKey, 'roles') !== false
            || strpos($permissionKey, 'access_control') !== false
            || strpos($permissionKey, 'user_overrides') !== false
            || $permissionKey === 'erp.roles.manage'
            || $permissionKey === 'erp.users.manage'
            || $permissionKey === 'erp.brand.manage'
            || $permissionKey === 'erp.settings.manage'
        );

        if (in_array($level, array('owner', 'admin'), true)) {
            return true;
        }
        if ($privileged) {
            return false;
        }

        $accessKey = $moduleKey . '.access';
        if ($level === 'restricted') {
            return $permissionKey === $accessKey || $permissionKey === 'erp.access';
        }

        $isView = (
            substr($permissionKey, -5) === '.view'
            || strpos($permissionKey, '.view.') !== false
            || $permissionKey === $accessKey
            || $permissionKey === 'erp.access'
            || $permissionKey === 'erp.brand.select'
            || $permissionKey === 'erp.notifications.dismiss'
        );
        if ($level === 'viewer') {
            return $isView;
        }

        $isWriteLite = (
            $isView
            || substr($permissionKey, -7) === '.create'
            || substr($permissionKey, -7) === '.update'
            || strpos($permissionKey, '.create') !== false
            || strpos($permissionKey, '.update') !== false
            || substr($permissionKey, -5) === '.send'
        );
        if ($level === 'operator') {
            return $isWriteLite && strpos($permissionKey, '.manage') === false && strpos($permissionKey, '.approve') === false;
        }

        // manager: operational + approve, but not settings/company manage or roles.
        if ($level === 'manager') {
            if (strpos($permissionKey, 'settings.company') !== false) {
                return false;
            }
            if (substr($permissionKey, -7) === '.manage' && strpos($permissionKey, 'foundation') === false) {
                // Allow common operational *.manage except company/settings/roles already blocked.
                if (strpos($permissionKey, 'settings') !== false || strpos($permissionKey, 'company.manage') !== false) {
                    return false;
                }
            }
            return true;
        }

        return false;
    }

    public function getCurrentPeriodForDate(int $brandId, string $date): array
    {
        $periods = $this->tableName('financial_periods');

        return $this->fetchOne(
            "
            SELECT
                id AS financial_period_id,
                fiscal_year_id,
                period_name,
                start_date,
                end_date,
                lock_status
            FROM {$periods}
            WHERE brand_id = ?
              AND ? BETWEEN start_date AND end_date
              AND status = 'active'
            ORDER BY period_type = 'month' DESC, start_date DESC
            LIMIT 1
            ",
            array($brandId, $date)
        );
    }

    public function buildInventoryContext(int $userId, string $appUserEmail = '', int $requestedBrandId = 0, $requestedBranchId = ''): array
    {
        if ($userId <= 0 && $appUserEmail !== '') {
            $userByEmail = $this->getUserByEmail($appUserEmail);
            $userId = (int) ($userByEmail['id'] ?? 0);
        }

        $user = $this->getUserById($userId);

        if (empty($user)) {
            return array(
                'can_access' => false,
                'message' => 'ERP user not found.',
                'main_user_id' => $userId,
                'user_id' => $userId,
                'brand_id' => 0,
                'branch_id' => 0,
                'permissions' => array(),
                'roles' => array(),
                'accessible_brands' => array(),
            );
        }

        $brands = $this->getUserBrandAccess($userId);

        if (empty($brands)) {
            return array(
                'can_access' => false,
                'message' => 'No active ERP brand access found for this user.',
                'main_user_id' => $userId,
                'user_id' => $userId,
                'brand_id' => 0,
                'branch_id' => 0,
                'display_name' => $user['display_name'] ?? 'ERP User',
                'email' => $user['email'] ?? '',
                'permissions' => array(),
                'roles' => array(),
                'accessible_brands' => array(),
            );
        }

        $requestedBranch = FactorBranchId::normalize($requestedBranchId);
        $requestedCode = \App\Services\ERP\CanonicalBrandId::grantBrandKey($requestedBrandId);
        $selected = null;
        foreach ($brands as $brand) {
            $canonicalBrandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brand['brand_id'] ?? '');
            if ($canonicalBrandId === '') {
                continue;
            }
            $brandId = \App\Services\ERP\CanonicalBrandId::surrogate($canonicalBrandId);
            $branchId = (string) ($brand['branch_id'] ?? '');
            $brandMatches = ($requestedBrandId <= 0 && $requestedCode === '')
                || ($requestedCode !== '' && $canonicalBrandId === $requestedCode)
                || ($brandId > 0 && $brandId === (int) $requestedBrandId);
            $branchMatches = $requestedBranch === '' || $branchId === $requestedBranch;
            if ($brandMatches && $branchMatches) {
                $brand['resolved_brand_id'] = $brandId;
                $brand['resolved_canonical_brand_id'] = $canonicalBrandId;
                    $selected = $brand;
                    break;
                }
            }

        if ($selected === null) {
            return array(
                'can_access' => false,
                'message' => 'The requested Factor company and branch are not authorized.',
                'main_user_id' => $userId,
                'user_id' => $userId,
                'brand_id' => 0,
                'branch_id' => '',
                'display_name' => $user['display_name'] ?? 'ERP User',
                'email' => $user['email'] ?? '',
                'permissions' => array(),
                'roles' => array(),
                'accessible_brands' => $brands,
            );
        }

        $brandId = (int) ($selected['resolved_brand_id'] ?? 0);
        $canonicalBrandId = (string) ($selected['resolved_canonical_brand_id'] ?? '');
        $branchId = (string) ($selected['branch_id'] ?? '');

        $moduleAccess = $this->getModuleAccess($userId, $canonicalBrandId !== '' ? $canonicalBrandId : $brandId, $branchId, 'inventory');
        $roles = $this->getUserRoles($userId, $canonicalBrandId !== '' ? $canonicalBrandId : $brandId, $branchId, 'inventory');
        $permissions = $this->getUserPermissions($userId, $canonicalBrandId !== '' ? $canonicalBrandId : $brandId, $branchId, 'inventory');

        // Active ERP grant + Factor JSON eligibility required (permissions alone never elevate).
        $canAccess = !empty($moduleAccess) && (
            in_array('inventory.access', $permissions, true) || in_array('erp.access', $permissions, true) || !empty($roles)
        );

        return array(
            'can_access' => $canAccess,
            'message' => $canAccess ? 'OK' : 'Inventory module access is not active for this brand.',
            'main_user_id' => $userId,
            'user_id' => $userId,
            'brand_id' => $brandId,
            'canonical_brand_id' => $canonicalBrandId,
            'branch_id' => $branchId,
            'brand_name' => $selected['brand_name'] ?? '',
            'brand_code' => $selected['brand_code'] ?? '',
            'branch_name' => $selected['branch_name'] ?? '',
            'branch_code' => $selected['branch_code'] ?? '',
            'display_name' => $user['display_name'] ?? 'ERP User',
            'email' => $user['email'] ?? ($user['external_email'] ?? ''),
            'module_key' => 'inventory',
            'module_access' => $moduleAccess,
            'roles' => $roles,
            'permissions' => $permissions,
            'accessible_brands' => $brands,
        );
    }

    /**
     * Phase 2A helper: ERP common branches keyed by branch_code.
     * HRMS keeps local branch_id for now, but display labels can be sourced from ERP.
     */
    public function getBranchesByCode(int $brandId): array
    {
            return array();
    }

    public function getDepartmentsByCode(int $brandId): array
    {
        return array();
    }

    public function getDesignationsByCode(int $brandId): array
    {
        return array();
    }

    /**
     * Soft HRMS access-level labels. erp_roles was removed; do not invent role masters.
     */
    public function getHrmsRolesByKey(): array
    {
        $levels = array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted');
        $map = array();
        foreach ($levels as $level) {
            $map['hrms_' . $level] = array(
                'id' => 0,
                'role_key' => 'hrms_' . $level,
                'role_name' => 'HRMS ' . ucfirst($level),
                'module_key' => 'hrms',
                'status' => 'active',
                'access_level' => $level,
            );
        }
        return $map;
    }

    /**
     * Phase 2A helper: ERP users keyed by id for HRMS profile enrichment.
     */
    public function getUsersByIds(array $userIds): array
    {
        $ids = array();
        foreach ($userIds as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        if (empty($ids)) {
            return array();
        }

        $schema = $this->factorSchema;
        $idList = implode(',', array_values($ids));

        $rows = $this->fetchAll(
            "
            SELECT
                id,
                TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS display_name,
                first_name,
                last_name,
                email,
                email AS external_email,
                phone,
                user_type,
                status
            FROM {$schema}.users
            WHERE id IN ({$idList})
              AND deleted = 0
              AND status = 'active'
            "
        );

        $map = array();
        foreach ($rows as $row) {
            $map[(int) ($row['id'] ?? 0)] = $row;
        }

        return $map;
    }


    /**
     * Phase 2B: ERP common master helpers for HRMS organization masters.
     * HRMS keeps local IDs for safety, but branch/department/designation rows are mirrored to ERP by code.
     */
    public function getBranchByCode(int $brandId, string $code): array
    {
            return array();
    }

    public function getDepartmentByCode(int $brandId, string $code): array
    {
        return array();
    }

    public function getDesignationByCode(int $brandId, string $code): array
    {
        return array();
    }

    public function saveBranchCommon(int $brandId, array $data, int $userId = 0): int
    {
            return 0;
    }

    public function saveDepartmentCommon(int $brandId, array $data, int $userId = 0): int
    {
        return 0;
    }

    public function saveDesignationCommon(int $brandId, array $data, int $userId = 0): int
    {
        return 0;
    }

    public function setDepartmentCommonStatusByCode(int $brandId, string $code, string $status, int $userId = 0): bool
    {
        return true;
    }

    public function setDesignationCommonStatusByCode(int $brandId, string $code, string $status, int $userId = 0): bool
    {
        return true;
    }

    private function makeCommonCode($code, string $name, string $prefix): string
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            $code = strtoupper(preg_replace('/[^A-Z0-9]+/', '-', $name));
            $code = trim($code, '-');
            if ($code === '') {
                $code = $prefix . '-' . date('His');
            }
        }

        return substr($code, 0, 60);
    }

    private function cleanText($value): string
    {
        return trim((string) $value);
    }

    private function cleanNullable($value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    private function normalizeErpStatus($status): string
    {
        $status = strtolower(trim((string) $status));
        return in_array($status, array('active', 'inactive', 'archived'), true) ? $status : 'active';
    }

}
