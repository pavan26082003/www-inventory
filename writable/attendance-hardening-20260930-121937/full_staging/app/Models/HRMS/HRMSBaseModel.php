<?php

namespace App\Models\HRMS;

use Config\HRMS_Database;
use Config\ERP_Database;
use mysqli;
use RuntimeException;

class HRMSBaseModel
{
    protected mysqli $db;

    protected array $hrmsTables = [
        'brands'           => 'hrms_brands',
        'branches'         => 'hrms_branches',
        'departments'      => 'hrms_departments',
        'designations'     => 'hrms_designations',
        'users'            => 'hrms_users',
        'roles'            => 'hrms_roles',
        'permissions'      => 'hrms_permissions',
        'role_permissions' => 'hrms_role_permissions',
        'user_roles'       => 'hrms_user_roles',
        'audit_logs'       => 'hrms_audit_logs',
    ];

    public function __construct()
    {
        $this->db = HRMS_Database::connect();
    }

    /** HRMS-owned adapter; callers keep their existing ERP identity contracts. */
    protected function createPortalModel(): HRMSPortalModel
    {
        return new HRMSPortalModel();
    }

    protected function tableName(string $key): string
    {
        if (!isset($this->hrmsTables[$key])) {
            throw new RuntimeException("Unknown HRMS table key: {$key}");
        }

        return $this->hrmsTables[$key];
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->prepareAndExecute($sql, $params);

        if (!$stmt) {
            return [];
        }

        $rows = $this->fetchStatementRows($stmt);
        $stmt->close();

        return $rows;
    }

    /**
     * Portable SELECT result fetch for hosts without mysqlnd / stmt::get_result().
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchStatementRows(\mysqli_stmt $stmt): array
    {
        if (method_exists($stmt, 'get_result')) {
            $result = @$stmt->get_result();
            if ($result instanceof \mysqli_result) {
                $rows = $result->fetch_all(MYSQLI_ASSOC);

                return is_array($rows) ? $rows : [];
            }
        }

        if (!$stmt->store_result()) {
            log_message('error', 'HRMS SQL store_result failed: ' . $stmt->error);

            return [];
        }

        $meta = $stmt->result_metadata();
        if (!$meta) {
            return [];
        }

        $fields = [];
        $row = [];
        $bind = [];

        while ($field = $meta->fetch_field()) {
            $fields[] = $field->name;
            $row[$field->name] = null;
            $bind[] = &$row[$field->name];
        }

        $meta->free();

        if (empty($fields)) {
            return [];
        }

        call_user_func_array([$stmt, 'bind_result'], $bind);

        $rows = [];
        while ($stmt->fetch()) {
            $copy = [];
            foreach ($fields as $field) {
                $copy[$field] = $row[$field];
            }
            $rows[] = $copy;
        }

        return $rows;
    }

    protected function fetchOne(string $sql, array $params = []): array
    {
        $rows = $this->fetchAll($sql, $params);

        return $rows[0] ?? [];
    }

    protected function executeStatement(string $sql, array $params = []): bool
    {
        $stmt = $this->prepareAndExecute($sql, $params);

        if (!$stmt) {
            return false;
        }

        $ok = $stmt->affected_rows >= 0;

        $stmt->close();

        return $ok;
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

    protected function updateRows(string $table, array $data, array $where): bool
    {
        if (empty($data) || empty($where)) {
            return false;
        }

        $setParts = [];
        foreach (array_keys($data) as $column) {
            $setParts[] = "`{$column}` = ?";
        }

        $whereParts = [];
        foreach (array_keys($where) as $column) {
            $whereParts[] = "`{$column}` = ?";
        }

        $sql = "UPDATE {$table} SET " . implode(', ', $setParts) . " WHERE " . implode(' AND ', $whereParts);

        return $this->executeStatement($sql, array_merge(array_values($data), array_values($where)));
    }

    private function prepareAndExecute(string $sql, array $params = [])
    {
        $stmt = $this->db->prepare($sql);

        if (!$stmt) {
            log_message('error', 'HRMS SQL prepare failed: ' . $this->db->error . ' SQL: ' . $sql);
            return null;
        }

        if (!empty($params)) {
            $types = $this->getParamTypes($params);
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            log_message('error', 'HRMS SQL execute failed: ' . $stmt->error . ' SQL: ' . $sql);
            $stmt->close();
            return null;
        }

        return $stmt;
    }

    private function getParamTypes(array $params): string
    {
        $types = '';

        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } elseif ($param === null) {
                $types .= 's';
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

    protected function safeLimit($limit, int $default = 20, int $max = 100): int
    {
        $limit = (int) $limit;

        if ($limit <= 0) {
            return $default;
        }

        return min($limit, $max);
    }

    protected function safeString($value): string
    {
        return trim((string) $value);
    }

    protected function nullIfEmpty($value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    protected function valueOrFallback($value, string $fallback): string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : $fallback;
    }

    protected function formatDate($date): string
    {
        if (empty($date)) {
            return 'Not set';
        }

        $timestamp = strtotime((string) $date);

        if (!$timestamp) {
            return 'Not set';
        }

        return date('M d, Y', $timestamp);
    }

    /**
     * Build the ERP-side HRMS access context without changing HRMS operational IDs.
     *
     * Phase-1 migration rule:
     * - erp_users.id is the main website user id.
     * - hrms_users.external_user_id maps that ERP/main user to the HRMS employee profile.
     * - Attendance, payroll, messages and device sync still use hrms_users.id internally.
     */
    public function buildHrmsErpContext(int $externalUserId, string $email = '', int $brandHintId = 0): array
    {
        $context = array(
            'erp_enabled' => false,
            'erp_can_access' => false,
            'message' => 'ERP HRMS context was not resolved.',
            'main_user_id' => $externalUserId,
            'erp_user_id' => 0,
            'erp_user' => array(),
            'brand_id' => 0,
            'hrms_brand_id' => 0,
            'branch_id' => 0,
            'brand_name' => '',
            'brand_code' => '',
            'branch_name' => '',
            'branch_code' => '',
            'module_key' => 'hrms',
            'access_level' => '',
            'module_access' => array(),
            'roles' => array(),
            'permissions' => array(),
            'accessible_brands' => array(),
        );

        try {
            $erp = $this->createPortalModel();

            if ($externalUserId <= 0 && trim($email) !== '') {
                $emailUser = $erp->getUserByEmail(trim($email));
                $externalUserId = (int) ($emailUser['id'] ?? 0);
            }

            if ($externalUserId <= 0) {
                $context['message'] = 'Missing main website / ERP user id.';
                return $context;
            }

            $erpUser = $erp->getUserById($externalUserId);

            if (empty($erpUser)) {
                $context['erp_enabled'] = true;
                $context['main_user_id'] = $externalUserId;
                $context['message'] = 'ERP user not found or inactive.';
                return $context;
            }

            $brandAccessRows = $erp->getUserBrandAccess($externalUserId);

            if (empty($brandAccessRows)) {
                $context['erp_enabled'] = true;
                $context['main_user_id'] = $externalUserId;
                $context['erp_user_id'] = $externalUserId;
                $context['erp_user'] = $erpUser;
                $context['message'] = 'ERP brand access is not active for this user.';
                return $context;
            }

            $selectedBrand = $brandAccessRows[0];
            if ($brandHintId > 0) {
                foreach ($brandAccessRows as $row) {
                    $rowBrandId = (int) ($row['brand_id'] ?? 0);
                    $rowHrmsBrandId = $this->mapErpBrandToHrmsBrandId(
                        $rowBrandId,
                        (string) ($row['brand_code'] ?? ''),
                        (string) ($row['brand_name'] ?? '')
                    );

                    // A UI hint may carry either an ERP brand id or its mapped HRMS brand id.
                    // Only rows already present in the authenticated user's access list can match.
                    if ($rowBrandId === $brandHintId || $rowHrmsBrandId === $brandHintId) {
                        $selectedBrand = $row;
                        break;
                    }
                }
            }

            $brandId = (int) ($selectedBrand['brand_id'] ?? 0);
            $branchId = (int) ($selectedBrand['branch_id'] ?? 0);

            $moduleAccess = $erp->getModuleAccess($externalUserId, $brandId, $branchId, 'hrms');
            $roles = $erp->getUserRoles($externalUserId, $brandId, $branchId, 'hrms');
            $permissions = $erp->getUserPermissions($externalUserId, $brandId, $branchId, 'hrms');
            $permissions = $this->normalizeErpHrmsPermissionKeys($permissions);

            $accessLevel = (string) ($moduleAccess['access_level'] ?? '');
            $canAccess = !empty($moduleAccess)
                || in_array('hrms.access', $permissions, true)
                || in_array('erp.access', $permissions, true);

            $context['erp_enabled'] = true;
            $context['erp_can_access'] = $canAccess;
            $context['message'] = $canAccess ? 'OK' : 'ERP HRMS module access is not active for this user.';
            $context['main_user_id'] = $externalUserId;
            $context['erp_user_id'] = $externalUserId;
            $context['erp_user'] = $erpUser;
            $context['brand_id'] = $brandId;
            $context['hrms_brand_id'] = $this->mapErpBrandToHrmsBrandId(
                $brandId,
                (string) ($selectedBrand['brand_code'] ?? ''),
                (string) ($selectedBrand['brand_name'] ?? '')
            );
            $context['branch_id'] = $branchId;
            $context['brand_name'] = (string) ($selectedBrand['brand_name'] ?? '');
            $context['brand_code'] = (string) ($selectedBrand['brand_code'] ?? '');
            $context['branch_name'] = (string) ($selectedBrand['branch_name'] ?? '');
            $context['branch_code'] = (string) ($selectedBrand['branch_code'] ?? '');
            $context['access_level'] = $accessLevel;
            $context['module_access'] = $moduleAccess;
            $context['roles'] = $roles;
            $context['permissions'] = $permissions;
            $context['accessible_brands'] = $brandAccessRows;

            return $context;
        } catch (\Throwable $e) {
            log_message('error', 'ERP HRMS context failed: ' . $e->getMessage());
            $context['message'] = 'ERP context failed: ' . $e->getMessage();
            return $context;
        }
    }


    protected function normalizeErpHrmsPermissionKeys(array $permissions): array
    {
        $out = array();

        foreach ($permissions as $permissionKey) {
            $permissionKey = trim((string) $permissionKey);
            if ($permissionKey === '') {
                continue;
            }

            if ($permissionKey === 'hrms.access') {
                $out[] = 'dashboard.view';
                continue;
            }

            if (strpos($permissionKey, 'hrms.') === 0) {
                $permissionKey = substr($permissionKey, 5);
            }

            if ($permissionKey !== '') {
                $out[] = $permissionKey;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * Map an ERP erp_brands.id to the matching hrms_brands.id.
     * ERP and HRMS brand primary keys are not guaranteed to match (e.g. Metronix ERP=3, HRMS=2).
     */
    public function mapErpBrandToHrmsBrandId(int $erpBrandId, string $brandCode = '', string $brandName = ''): int
    {
        if ($erpBrandId <= 0 && trim($brandCode) === '' && trim($brandName) === '') {
            return 0;
        }

        $brandsTable = $this->tableName('brands');

        if ($erpBrandId > 0) {
            $direct = $this->fetchOne(
                "SELECT id FROM {$brandsTable} WHERE id = ? AND status = 'active' LIMIT 1",
                array($erpBrandId)
            );
            if (!empty($direct['id'])) {
                return (int) $direct['id'];
            }

            if ($brandCode === '' && $brandName === '') {
                try {
                    $erpDb = ERP_Database::connect();
                    $stmt = $erpDb->prepare('SELECT brand_name, brand_code FROM erp_brands WHERE id = ? LIMIT 1');
                    if ($stmt) {
                        $stmt->bind_param('i', $erpBrandId);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $erpBrand = $result ? ($result->fetch_assoc() ?: array()) : array();
                        $stmt->close();
                        if (!empty($erpBrand)) {
                            $brandCode = (string) ($erpBrand['brand_code'] ?? '');
                            $brandName = (string) ($erpBrand['brand_name'] ?? '');
                        }
                    }
                } catch (\Throwable $e) {
                    // ERP lookup is best-effort for cross-db brand mapping.
                }
            }
        }

        $brandCode = strtoupper(trim($brandCode));
        $brandName = trim($brandName);

        if ($brandCode !== '') {
            $normalizedCode = preg_replace('/-DEMO$/', '', $brandCode);
            $byCode = $this->fetchOne(
                "SELECT id FROM {$brandsTable}
                 WHERE status = 'active'
                   AND (
                        UPPER(brand_code) = ?
                     OR UPPER(brand_code) = ?
                     OR UPPER(brand_code) LIKE CONCAT(?, '%')
                     OR ? LIKE CONCAT(UPPER(brand_code), '%')
                   )
                 ORDER BY id ASC
                 LIMIT 1",
                array($brandCode, $normalizedCode, $normalizedCode, $brandCode)
            );
            if (!empty($byCode['id'])) {
                return (int) $byCode['id'];
            }
        }

        if ($brandName !== '') {
            $byName = $this->fetchOne(
                "SELECT id FROM {$brandsTable}
                 WHERE status = 'active'
                   AND (
                        LOWER(brand_name) = LOWER(?)
                     OR LOWER(brand_name) LIKE CONCAT('%', LOWER(?), '%')
                     OR LOWER(?) LIKE CONCAT('%', LOWER(brand_name), '%')
                   )
                 ORDER BY id ASC
                 LIMIT 1",
                array($brandName, $brandName, $brandName)
            );
            if (!empty($byName['id'])) {
                return (int) $byName['id'];
            }
        }

        return 0;
    }

    /**
     * Resolve the HRMS brand id to use for data scoping from ERP context / hints.
     */
    public function resolveHrmsBrandIdForScope(array $erpContext, int $brandHintId = 0, int $explicitHrmsBrandId = 0): int
    {
        $accessibleHrmsBrandIds = $this->accessibleHrmsBrandIdsFromErpContext($erpContext);

        // No authenticated ERP brand membership means there is no safe HRMS data scope.
        if (empty($accessibleHrmsBrandIds)) {
            return 0;
        }

        $candidates = array();
        if ($explicitHrmsBrandId > 0) {
            $candidates[] = $explicitHrmsBrandId;
        }

        $fromErp = (int) ($erpContext['hrms_brand_id'] ?? 0);
        if ($fromErp > 0) {
            $candidates[] = $fromErp;
        }

        if ($brandHintId > 0) {
            $candidates[] = $brandHintId;
            $mappedHint = $this->mapErpBrandToHrmsBrandId($brandHintId);
            if ($mappedHint > 0) {
                $candidates[] = $mappedHint;
            }
        }

        foreach (array_values(array_unique($candidates)) as $candidate) {
            $candidate = (int) $candidate;
            if ($candidate > 0 && in_array($candidate, $accessibleHrmsBrandIds, true)) {
                return $candidate;
            }
        }

        // The ERP context already selected one of the user's memberships. If a stale or
        // unauthorized request hint did not match, fall back only to that authenticated choice.
        if ($fromErp > 0 && in_array($fromErp, $accessibleHrmsBrandIds, true)) {
            return $fromErp;
        }

        return count($accessibleHrmsBrandIds) === 1 ? (int) $accessibleHrmsBrandIds[0] : 0;
    }

    /**
     * Convert the authenticated ERP brand-access list into the HRMS brand ids that may be scoped.
     * Client-provided brand ids are never added to this list.
     */
    public function accessibleHrmsBrandIdsFromErpContext(array $erpContext): array
    {
        $ids = array();
        $rows = is_array($erpContext['accessible_brands'] ?? null)
            ? $erpContext['accessible_brands']
            : array();

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $erpBrandId = (int) ($row['brand_id'] ?? 0);
            $hrmsBrandId = $this->mapErpBrandToHrmsBrandId(
                $erpBrandId,
                (string) ($row['brand_code'] ?? ''),
                (string) ($row['brand_name'] ?? '')
            );

            if ($hrmsBrandId > 0) {
                $ids[] = $hrmsBrandId;
            }
        }

        $selectedHrmsBrandId = (int) ($erpContext['hrms_brand_id'] ?? 0);
        if ($selectedHrmsBrandId > 0) {
            $ids[] = $selectedHrmsBrandId;
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids, SORT_NUMERIC);

        return $ids;
    }

    public function countHrmsUsersByExternalId(int $externalUserId, string $email = ''): int
    {
        if ($externalUserId <= 0 && trim($email) === '') {
            return 0;
        }

        $usersTable = $this->tableName('users');
        $whereParts = array();
        $binds = array();

        if ($externalUserId > 0) {
            $whereParts[] = 'external_user_id = ?';
            $binds[] = $externalUserId;
        } elseif (trim($email) !== '') {
            $whereParts[] = '(external_email = ? OR work_email = ?)';
            $binds[] = trim($email);
            $binds[] = trim($email);
        }

        $row = $this->fetchOne(
            'SELECT COUNT(DISTINCT brand_id) AS total FROM ' . $usersTable
            . ' WHERE (' . implode(' OR ', $whereParts) . ") AND can_login = 1 AND status = 'active'",
            $binds
        );

        return (int) ($row['total'] ?? 0);
    }

    public function getHrmsUserByExternalId(int $externalUserId, string $email = '', int $brandHintId = 0): array
    {
        $email = trim($email);

        if ($externalUserId <= 0 && $email === '') {
            return [];
        }

        $usersTable = $this->tableName('users');
        $brandsTable = $this->tableName('brands');

        $whereParts = array();
        $binds = array();

        if ($externalUserId > 0) {
            $whereParts[] = 'u.external_user_id = ?';
            $binds[] = $externalUserId;
        } elseif ($email !== '') {
            $whereParts[] = 'u.external_email = ?';
            $whereParts[] = 'u.work_email = ?';
            $binds[] = $email;
            $binds[] = $email;
        }

        $brandWhere = '';
        if ($brandHintId > 0) {
            $brandWhere = ' AND u.brand_id = ? ';
            $binds[] = $brandHintId;
        }

        return $this->fetchOne(
            "
            SELECT
                u.id AS hrms_user_id,
                u.brand_id,
                u.branch_id,
                u.department_id,
                u.designation_id,
                u.external_user_id,
                u.factor_user_id,
                u.external_email,
                u.employee_code,
                u.biometric_code,
                u.first_name,
                u.last_name,
                u.display_name,
                u.work_email,
                u.mobile,
                u.user_type,
                u.can_login,
                u.status,
                b.brand_name,
                b.brand_code
            FROM {$usersTable} u
            INNER JOIN {$brandsTable} b
                ON b.id = u.brand_id
            WHERE (" . implode(' OR ', $whereParts) . ")
              {$brandWhere}
              AND u.can_login = 1
              AND u.status = 'active'
              AND b.status = 'active'
            ORDER BY u.external_user_id = ? DESC, u.id ASC
            LIMIT 1
            ",
            array_merge($binds, array($externalUserId))
        );
    }

    public function getHrmsUserRoles(int $hrmsUserId, ?int $brandId = null): array
    {
        if ($hrmsUserId <= 0) {
            return [];
        }

        $userRolesTable = $this->tableName('user_roles');
        $rolesTable = $this->tableName('roles');

        $binds = [$hrmsUserId];
        $brandWhere = '';

        if ($brandId !== null && $brandId > 0) {
            $brandWhere = ' AND ur.brand_id = ? ';
            $binds[] = $brandId;
        }

        return $this->fetchAll(
            "
            SELECT
                r.id,
                r.role_key,
                r.role_name,
                ur.brand_id,
                ur.branch_id,
                ur.is_primary
            FROM {$userRolesTable} ur
            INNER JOIN {$rolesTable} r
                ON r.id = ur.role_id
            WHERE ur.user_id = ?
              {$brandWhere}
              AND ur.status = 'active'
              AND r.status = 'active'
            ORDER BY ur.is_primary DESC, r.role_name ASC
            ",
            $binds
        );
    }

    public function getHrmsUserPermissions(int $hrmsUserId, ?int $brandId = null): array
    {
        if ($hrmsUserId <= 0) {
            return [];
        }

        $userRolesTable = $this->tableName('user_roles');
        $rolesTable = $this->tableName('roles');
        $rolePermissionsTable = $this->tableName('role_permissions');
        $permissionsTable = $this->tableName('permissions');

        $binds = [$hrmsUserId];
        $brandWhere = '';

        if ($brandId !== null && $brandId > 0) {
            $brandWhere = ' AND ur.brand_id = ? ';
            $binds[] = $brandId;
        }

        $rows = $this->fetchAll(
            "
            SELECT DISTINCT
                p.permission_key
            FROM {$userRolesTable} ur
            INNER JOIN {$rolesTable} r
                ON r.id = ur.role_id
            INNER JOIN {$rolePermissionsTable} rp
                ON rp.role_id = r.id
            INNER JOIN {$permissionsTable} p
                ON p.id = rp.permission_id
            WHERE ur.user_id = ?
              {$brandWhere}
              AND ur.status = 'active'
              AND r.status = 'active'
              AND p.status = 'active'
            ORDER BY p.permission_key ASC
            ",
            $binds
        );

        $permissions = [];

        foreach ($rows as $row) {
            if (!empty($row['permission_key'])) {
                $permissions[] = $row['permission_key'];
            }
        }

        return $permissions;
    }

    public function addAuditLog(array $data): int
    {
        $auditTable = $this->tableName('audit_logs');

        return $this->insertRow($auditTable, [
            'brand_id'     => $data['brand_id'] ?? null,
            'branch_id'    => $data['branch_id'] ?? null,
            'user_id'      => $data['user_id'] ?? null,
            'action_key'   => $data['action_key'] ?? 'unknown.action',
            'module_key'   => $data['module_key'] ?? 'system',
            'record_table' => $data['record_table'] ?? null,
            'record_id'    => $data['record_id'] ?? null,
            'old_data'     => isset($data['old_data']) ? json_encode($data['old_data']) : null,
            'new_data'     => isset($data['new_data']) ? json_encode($data['new_data']) : null,
            'ip_address'   => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent'   => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'created_at'   => $this->now(),
        ]);
    }

    public function touchLastLogin(int $hrmsUserId): void
    {
        if ($hrmsUserId <= 0) {
            return;
        }

        $usersTable = $this->tableName('users');

        $this->executeStatement(
            "UPDATE {$usersTable} SET last_login_at = ? WHERE id = ? LIMIT 1",
            [$this->now(), $hrmsUserId]
        );
    }

    public function debugHrmsDatabase(): array
    {
        $usersTable = $this->tableName('users');

        $database = null;
        $result = $this->db->query("SELECT DATABASE() AS db");

        if ($result) {
            $row = $result->fetch_assoc();
            $database = $row['db'] ?? null;
        }

        return [
            'connected' => $this->db->ping(),
            'database' => $database,
            'users_total' => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$usersTable}")['total'] ?? 0),
            'sample_users' => $this->fetchAll("
                SELECT id, employee_code, display_name, user_type, status
                FROM {$usersTable}
                ORDER BY id ASC
                LIMIT 10
            "),
        ];
    }

    /**
     * Expose mysqli for controlled transactional cutovers (Employees domain).
     */
    public function getMysqli(): mysqli
    {
        return $this->db;
    }

    public function beginTransaction(): bool
    {
        return $this->db->begin_transaction();
    }

    public function commitTransaction(): bool
    {
        return $this->db->commit();
    }

    public function rollbackTransaction(): bool
    {
        return $this->db->rollback();
    }
}
