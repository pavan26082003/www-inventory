<?php

namespace App\Models\ERP;

use Config\ERP_Database;
use mysqli;
use RuntimeException;

class ERPBaseModel
{
    protected mysqli $db;

    protected array $erpTables = array(
        'users'              => 'erp_users',
        'brands'             => 'erp_brands',
        'branches'           => 'erp_branches',
        'departments'        => 'erp_departments',
        'designations'       => 'erp_designations',
        'brand_access'       => 'erp_user_brand_access',
        'module_access'      => 'erp_user_module_access',
        'roles'              => 'erp_roles',
        'permissions'        => 'erp_permissions',
        'role_permissions'   => 'erp_role_permissions',
        'user_roles'         => 'erp_user_roles',
        'audit_logs'         => 'erp_audit_logs',
        'financial_periods'  => 'erp_financial_periods',
        'fiscal_years'       => 'erp_fiscal_years',
    );

    public function __construct()
    {
        $this->db = ERP_Database::connect();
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

        $result = $stmt->get_result();

        if (!$result) {
            $stmt->close();
            return array();
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);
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

        $users = $this->tableName('users');

        return $this->fetchOne(
            "SELECT * FROM {$users} WHERE id = ? AND status = 'active' LIMIT 1",
            array($userId)
        );
    }

    public function getUserByEmail(string $email): array
    {
        $email = trim($email);

        if ($email === '') {
            return array();
        }

        $users = $this->tableName('users');

        return $this->fetchOne(
            "
            SELECT *
            FROM {$users}
            WHERE (email = ? OR external_email = ?)
              AND status = 'active'
            LIMIT 1
            ",
            array($email, $email)
        );
    }

    public function getUserBrandAccess(int $userId): array
    {
        if ($userId <= 0) {
            return array();
        }

        $access = $this->tableName('brand_access');
        $brands = $this->tableName('brands');
        $branches = $this->tableName('branches');

        return $this->fetchAll(
            "
            SELECT
                a.*,
                b.brand_name,
                b.brand_code,
                b.logo_path,
                br.branch_name,
                br.branch_code
            FROM {$access} a
            INNER JOIN {$brands} b
                ON b.id = a.brand_id
            LEFT JOIN {$branches} br
                ON br.id = a.branch_id
            WHERE a.user_id = ?
              AND a.access_status = 'active'
              AND b.status = 'active'
            ORDER BY a.is_default DESC, b.brand_name ASC, br.branch_name ASC
            ",
            array($userId)
        );
    }

    public function getModuleAccess(int $userId, int $brandId, int $branchId, string $moduleKey): array
    {
        $table = $this->tableName('module_access');

        return $this->fetchOne(
            "
            SELECT *
            FROM {$table}
            WHERE user_id = ?
              AND brand_id = ?
              AND (branch_id = ? OR branch_id IS NULL)
              AND module_key = ?
              AND access_status = 'active'
            ORDER BY branch_id DESC
            LIMIT 1
            ",
            array($userId, $brandId, $branchId, $moduleKey)
        );
    }

    public function getUserRoles(int $userId, int $brandId, int $branchId = 0, ?string $moduleKey = null): array
    {
        $userRoles = $this->tableName('user_roles');
        $roles = $this->tableName('roles');

        $params = array($userId, $brandId);
        $branchWhere = '';
        $moduleWhere = '';

        if ($branchId > 0) {
            $branchWhere = ' AND (ur.branch_id = ? OR ur.branch_id IS NULL) ';
            $params[] = $branchId;
        }

        if ($moduleKey !== null && $moduleKey !== '') {
            $moduleWhere = ' AND (ur.module_key = ? OR ur.module_key IS NULL) ';
            $params[] = $moduleKey;
        }

        return $this->fetchAll(
            "
            SELECT
                r.id,
                r.role_key,
                r.role_name,
                r.module_key,
                ur.brand_id,
                ur.branch_id,
                ur.is_primary
            FROM {$userRoles} ur
            INNER JOIN {$roles} r
                ON r.id = ur.role_id
            WHERE ur.user_id = ?
              AND ur.brand_id = ?
              {$branchWhere}
              {$moduleWhere}
              AND ur.status = 'active'
              AND r.status = 'active'
            ORDER BY ur.is_primary DESC, r.role_name ASC
            ",
            $params
        );
    }

    public function getUserPermissions(int $userId, int $brandId, int $branchId = 0, ?string $moduleKey = null): array
    {
        $userRoles = $this->tableName('user_roles');
        $roles = $this->tableName('roles');
        $rolePermissions = $this->tableName('role_permissions');
        $permissionsTable = $this->tableName('permissions');

        $params = array($userId, $brandId);
        $branchWhere = '';
        $moduleWhere = '';

        if ($branchId > 0) {
            $branchWhere = ' AND (ur.branch_id = ? OR ur.branch_id IS NULL) ';
            $params[] = $branchId;
        }

        if ($moduleKey !== null && $moduleKey !== '') {
            $moduleWhere = ' AND (p.module_key = ? OR p.module_key = \"erp\") ';
            $params[] = $moduleKey;
        }

        $rows = $this->fetchAll(
            "
            SELECT DISTINCT p.permission_key
            FROM {$userRoles} ur
            INNER JOIN {$roles} r
                ON r.id = ur.role_id
            INNER JOIN {$rolePermissions} rp
                ON rp.role_id = r.id
            INNER JOIN {$permissionsTable} p
                ON p.id = rp.permission_id
            WHERE ur.user_id = ?
              AND ur.brand_id = ?
              {$branchWhere}
              {$moduleWhere}
              AND ur.status = 'active'
              AND r.status = 'active'
              AND p.status = 'active'
            ORDER BY p.permission_key ASC
            ",
            $params
        );

        $permissionMap = array();

        foreach ($rows as $row) {
            if (!empty($row['permission_key'])) {
                $permissionMap[(string) $row['permission_key']] = true;
            }
        }

        $overrideParams = array($userId, $brandId);
        $overrideBranchWhere = '';
        if ($branchId > 0) {
            $overrideBranchWhere = ' AND (upo.branch_id = ? OR upo.branch_id IS NULL) ';
            $overrideParams[] = $branchId;
        }

        $overrideModuleWhere = '';
        if ($moduleKey !== null && $moduleKey !== '') {
            $overrideModuleWhere = ' AND (p.module_key = ? OR p.module_key = "erp") ';
            $overrideParams[] = $moduleKey;
        }

        $overrides = $this->fetchAll(
            "
            SELECT p.permission_key, upo.allowed
            FROM erp_user_permission_overrides upo
            INNER JOIN {$permissionsTable} p
                ON p.id = upo.permission_id
            WHERE upo.user_id = ?
              AND upo.brand_id = ?
              {$overrideBranchWhere}
              {$overrideModuleWhere}
              AND p.status = 'active'
            ORDER BY upo.branch_id DESC
            ",
            $overrideParams
        );

        foreach ($overrides as $override) {
            $permissionKey = (string) ($override['permission_key'] ?? '');
            if ($permissionKey === '') {
                continue;
            }
            if ((int) ($override['allowed'] ?? 0) === 1) {
                $permissionMap[$permissionKey] = true;
            } else {
                unset($permissionMap[$permissionKey]);
            }
        }

        return array_values(array_keys($permissionMap));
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

    public function buildInventoryContext(int $userId, string $appUserEmail = '', int $requestedBrandId = 0, int $requestedBranchId = 0): array
    {
        if ($userId <= 0 && $appUserEmail !== '') {
            $userByEmail = $this->getUserByEmail($appUserEmail);
            $userId = (int) ($userByEmail['id'] ?? 0);
        }

        if ($userId <= 0 && ENVIRONMENT !== 'production') {
            $userId = 177;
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

        $selected = $brands[0];

        foreach ($brands as $brand) {
            $brandId = (int) ($brand['brand_id'] ?? 0);
            $branchId = (int) ($brand['branch_id'] ?? 0);

            if ($requestedBrandId > 0 && $brandId === $requestedBrandId) {
                if ($requestedBranchId <= 0 || $branchId === $requestedBranchId) {
                    $selected = $brand;
                    break;
                }
            }
        }

        $brandId = (int) ($selected['brand_id'] ?? 0);
        $branchId = (int) ($selected['branch_id'] ?? 0);

        $moduleAccess = $this->getModuleAccess($userId, $brandId, $branchId, 'inventory');
        $roles = $this->getUserRoles($userId, $brandId, $branchId, 'inventory');
        $permissions = $this->getUserPermissions($userId, $brandId, $branchId, 'inventory');

        $canAccess = !empty($moduleAccess) || in_array('inventory.access', $permissions, true) || in_array('erp.access', $permissions, true);

        return array(
            'can_access' => $canAccess,
            'message' => $canAccess ? 'OK' : 'Inventory module access is not active for this brand.',
            'main_user_id' => $userId,
            'user_id' => $userId,
            'brand_id' => $brandId,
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
        if ($brandId <= 0) {
            return array();
        }

        $branches = $this->tableName('branches');
        $rows = $this->fetchAll(
            "
            SELECT id, brand_id, branch_name, branch_code, status
            FROM {$branches}
            WHERE brand_id = ?
              AND status = 'active'
            ORDER BY branch_name ASC
            ",
            array($brandId)
        );

        $map = array();
        foreach ($rows as $row) {
            $code = strtoupper(trim((string) ($row['branch_code'] ?? '')));
            if ($code !== '') {
                $map[$code] = $row;
            }
        }

        return $map;
    }

    /**
     * Phase 2A helper: ERP common departments keyed by department_code.
     */
    public function getDepartmentsByCode(int $brandId): array
    {
        if ($brandId <= 0) {
            return array();
        }

        $departments = $this->tableName('departments');
        $rows = $this->fetchAll(
            "
            SELECT id, brand_id, branch_id, department_name, department_code, manager_user_id, status
            FROM {$departments}
            WHERE brand_id = ?
              AND status = 'active'
            ORDER BY department_name ASC
            ",
            array($brandId)
        );

        $map = array();
        foreach ($rows as $row) {
            $code = strtoupper(trim((string) ($row['department_code'] ?? '')));
            if ($code !== '') {
                $map[$code] = $row;
            }
        }

        return $map;
    }

    /**
     * Phase 2A helper: ERP common designations keyed by designation_code.
     */
    public function getDesignationsByCode(int $brandId): array
    {
        if ($brandId <= 0) {
            return array();
        }

        $designations = $this->tableName('designations');
        $rows = $this->fetchAll(
            "
            SELECT id, brand_id, department_id, designation_name, designation_code, level_name, status
            FROM {$designations}
            WHERE brand_id = ?
              AND status = 'active'
            ORDER BY designation_name ASC
            ",
            array($brandId)
        );

        $map = array();
        foreach ($rows as $row) {
            $code = strtoupper(trim((string) ($row['designation_code'] ?? '')));
            if ($code !== '') {
                $map[$code] = $row;
            }
        }

        return $map;
    }

    /**
     * Phase 2A helper: ERP HRMS roles keyed by role_key.
     */
    public function getHrmsRolesByKey(): array
    {
        $roles = $this->tableName('roles');
        $rows = $this->fetchAll(
            "
            SELECT id, role_key, role_name, module_key, status
            FROM {$roles}
            WHERE status = 'active'
              AND (module_key = 'hrms' OR module_key IS NULL)
            ORDER BY role_name ASC
            "
        );

        $map = array();
        foreach ($rows as $row) {
            $key = trim((string) ($row['role_key'] ?? ''));
            if ($key !== '') {
                $map[$key] = $row;
            }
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

        $users = $this->tableName('users');
        $idList = implode(',', array_values($ids));

        $rows = $this->fetchAll(
            "
            SELECT id, external_user_id, display_name, first_name, last_name, email, external_email, phone, user_type, status
            FROM {$users}
            WHERE id IN ({$idList})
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
        $code = strtoupper(trim($code));
        if ($brandId <= 0 || $code === '') {
            return array();
        }

        $table = $this->tableName('branches');
        return $this->fetchOne(
            "SELECT * FROM {$table} WHERE brand_id = ? AND UPPER(branch_code) = ? LIMIT 1",
            array($brandId, $code)
        );
    }

    public function getDepartmentByCode(int $brandId, string $code): array
    {
        $code = strtoupper(trim($code));
        if ($brandId <= 0 || $code === '') {
            return array();
        }

        $table = $this->tableName('departments');
        return $this->fetchOne(
            "SELECT * FROM {$table} WHERE brand_id = ? AND UPPER(department_code) = ? LIMIT 1",
            array($brandId, $code)
        );
    }

    public function getDesignationByCode(int $brandId, string $code): array
    {
        $code = strtoupper(trim($code));
        if ($brandId <= 0 || $code === '') {
            return array();
        }

        $table = $this->tableName('designations');
        return $this->fetchOne(
            "SELECT * FROM {$table} WHERE brand_id = ? AND UPPER(designation_code) = ? LIMIT 1",
            array($brandId, $code)
        );
    }

    public function saveBranchCommon(int $brandId, array $data, int $userId = 0): int
    {
        $name = $this->cleanText($data['branch_name'] ?? ($data['name'] ?? ''));
        $code = $this->makeCommonCode($data['branch_code'] ?? ($data['code'] ?? ''), $name, 'BR');

        if ($brandId <= 0 || $name === '' || $code === '') {
            return 0;
        }

        $table = $this->tableName('branches');
        $existing = $this->getBranchByCode($brandId, $code);
        $payload = array(
            'brand_id' => $brandId,
            'branch_name' => $name,
            'branch_code' => $code,
            'email' => $this->cleanNullable($data['email'] ?? null),
            'phone' => $this->cleanNullable($data['phone'] ?? null),
            'address_line1' => $this->cleanNullable($data['address_line1'] ?? ($data['address'] ?? null)),
            'city' => $this->cleanNullable($data['city'] ?? null),
            'state' => $this->cleanNullable($data['state'] ?? null),
            'country' => $this->cleanNullable($data['country'] ?? 'India') ?: 'India',
            'timezone' => $this->cleanNullable($data['timezone'] ?? 'Asia/Kolkata') ?: 'Asia/Kolkata',
            'status' => $this->normalizeErpStatus($data['status'] ?? 'active'),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        );

        if (!empty($existing)) {
            $id = (int) ($existing['id'] ?? 0);
            unset($payload['brand_id']);
            unset($payload['branch_code']);
            return $this->updateRows($table, $payload, array('id' => $id, 'brand_id' => $brandId)) ? $id : 0;
        }

        $payload['created_by_user_id'] = $userId > 0 ? $userId : null;
        $payload['created_at'] = $this->now();
        return $this->insertRow($table, $payload);
    }

    public function saveDepartmentCommon(int $brandId, array $data, int $userId = 0): int
    {
        $name = $this->cleanText($data['department_name'] ?? ($data['name'] ?? ''));
        $code = $this->makeCommonCode($data['department_code'] ?? ($data['code'] ?? ''), $name, 'DEPT');

        if ($brandId <= 0 || $name === '' || $code === '') {
            return 0;
        }

        $table = $this->tableName('departments');
        $existing = $this->getDepartmentByCode($brandId, $code);
        $payload = array(
            'brand_id' => $brandId,
            'branch_id' => !empty($data['erp_branch_id']) ? (int) $data['erp_branch_id'] : (!empty($data['branch_id']) ? (int) $data['branch_id'] : null),
            'department_name' => $name,
            'department_code' => $code,
            'manager_user_id' => !empty($data['erp_manager_user_id']) ? (int) $data['erp_manager_user_id'] : (!empty($data['manager_user_id']) ? (int) $data['manager_user_id'] : null),
            'description' => $this->cleanNullable($data['description'] ?? null),
            'status' => $this->normalizeErpStatus($data['status'] ?? 'active'),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        );

        if (!empty($existing)) {
            $id = (int) ($existing['id'] ?? 0);
            unset($payload['brand_id']);
            unset($payload['department_code']);
            return $this->updateRows($table, $payload, array('id' => $id, 'brand_id' => $brandId)) ? $id : 0;
        }

        $payload['created_by_user_id'] = $userId > 0 ? $userId : null;
        $payload['created_at'] = $this->now();
        return $this->insertRow($table, $payload);
    }

    public function saveDesignationCommon(int $brandId, array $data, int $userId = 0): int
    {
        $name = $this->cleanText($data['designation_name'] ?? ($data['name'] ?? ''));
        $code = $this->makeCommonCode($data['designation_code'] ?? ($data['code'] ?? ''), $name, 'DESG');

        if ($brandId <= 0 || $name === '' || $code === '') {
            return 0;
        }

        $table = $this->tableName('designations');
        $existing = $this->getDesignationByCode($brandId, $code);
        $payload = array(
            'brand_id' => $brandId,
            'department_id' => !empty($data['erp_department_id']) ? (int) $data['erp_department_id'] : (!empty($data['department_id']) ? (int) $data['department_id'] : null),
            'designation_name' => $name,
            'designation_code' => $code,
            'level_name' => $this->cleanNullable($data['level_name'] ?? ($data['level'] ?? null)),
            'description' => $this->cleanNullable($data['description'] ?? null),
            'status' => $this->normalizeErpStatus($data['status'] ?? 'active'),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        );

        if (!empty($existing)) {
            $id = (int) ($existing['id'] ?? 0);
            unset($payload['brand_id']);
            unset($payload['designation_code']);
            return $this->updateRows($table, $payload, array('id' => $id, 'brand_id' => $brandId)) ? $id : 0;
        }

        $payload['created_by_user_id'] = $userId > 0 ? $userId : null;
        $payload['created_at'] = $this->now();
        return $this->insertRow($table, $payload);
    }

    public function setDepartmentCommonStatusByCode(int $brandId, string $code, string $status, int $userId = 0): bool
    {
        $row = $this->getDepartmentByCode($brandId, $code);
        if (empty($row)) {
            return true;
        }
        $table = $this->tableName('departments');
        return $this->updateRows($table, array(
            'status' => $this->normalizeErpStatus($status),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ), array('id' => (int) $row['id'], 'brand_id' => $brandId));
    }

    public function setDesignationCommonStatusByCode(int $brandId, string $code, string $status, int $userId = 0): bool
    {
        $row = $this->getDesignationByCode($brandId, $code);
        if (empty($row)) {
            return true;
        }
        $table = $this->tableName('designations');
        return $this->updateRows($table, array(
            'status' => $this->normalizeErpStatus($status),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ), array('id' => (int) $row['id'], 'brand_id' => $brandId));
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
