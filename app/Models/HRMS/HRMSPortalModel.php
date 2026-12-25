<?php

namespace App\Models\HRMS;

use Config\ERP_Database;
use mysqli;
use RuntimeException;

/**
 * HRMS-owned portal identity, access and common-master integration.
 *
 * Required workflows extracted from the shared model; no ERP model is loaded.
 * Factor is the identity/authorization authority; portal helpers delegate to Factor services.
 * Inventory context and financial-period workflows are deliberately excluded.
 * PHP 7.4 compatible.
 */
class HRMSPortalModel
{
    protected ?mysqli $db = null;

    /**
     * Surviving non-identity ERP helpers only.
     * Auth identity uses Factor users via getUserByEfactorId — never erp_users / erp_user_module_access.
     */
    protected array $erpTables = array(
        'permissions' => 'erp_permissions',
    );

    public function __construct()
    {
        // HRMS entry must never require an ERP connection.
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
            $rows = \App\Services\HRMS\Authorization\MysqliStatementRows::all($stmt);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS ERP identity SELECT fetch failed: ' . $e->getMessage());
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
        if ($this->db === null) {
            try { $this->db = ERP_Database::connect(); }
            catch (\Throwable $e) { log_message('error', 'HRMS ERP non-identity query unavailable: ' . $e->getMessage()); return null; }
        }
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
        $obs = null;
        return $this->getUserByEfactorId($userId, $obs);
    }

    /**
     * Resolve Factor identity for an authenticated Factor user.
     * Does not require erp_users. Synthetic row uses Factor id as identity.
     */
    public function getUserByEfactorId(int $factorUserId, &$identityObservation = null): array
    {
        $identityObservation = array(
            'factor_account_valid' => false,
            'erp_identity_resolved' => false,
        );
        if ($factorUserId <= 0) {
            return array();
        }

        $proof = (new \App\Services\HRMS\Authorization\ErpFactorIdentityVerifier())->verify($factorUserId);
        if (empty($proof['verified'])) {
            return array();
        }
        $identityObservation['factor_account_valid'] = true;

        try {
            $main = \Config\Database::connect('default', false);
            $factorRow = $main->table('users')
                ->select('id, email, phone, first_name, last_name, status, deleted, disable_login')
                ->where('id', $factorUserId)
                ->get()->getRowArray();
        } catch (\Throwable $e) {
            $factorRow = array();
        }
        if (empty($factorRow['id'])
            || strtolower((string) ($factorRow['status'] ?? '')) !== 'active'
            || !empty($factorRow['deleted'])
            || !empty($factorRow['disable_login'])) {
            return array();
        }

        $row = array(
            'id' => $factorUserId,
            'factor_user_id' => $factorUserId,
            'email' => (string) ($factorRow['email'] ?? ''),
            'phone' => (string) ($factorRow['phone'] ?? ''),
            'first_name' => (string) ($factorRow['first_name'] ?? ''),
            'last_name' => (string) ($factorRow['last_name'] ?? ''),
            'display_name' => trim((string) ($factorRow['first_name'] ?? '') . ' ' . (string) ($factorRow['last_name'] ?? '')),
            'status' => 'active',
            'user_type' => 'employee',
            'source' => 'factor',
        );
        $identityObservation['erp_identity_resolved'] = true;
        return $row;
    }

    public function getUserByEmail(string $email): array
    {
        $email = trim($email);
        if ($email === '') {
            return array();
        }
        try {
            $main = \Config\Database::connect('default', false);
            $factorRow = $main->table('users')
                ->select('id, email, phone, first_name, last_name, status, deleted, disable_login')
                ->where('email', $email)
                ->where('status', 'active')
                ->get()->getRowArray();
            if (empty($factorRow['id']) || !empty($factorRow['deleted']) || !empty($factorRow['disable_login'])) {
                return array();
            }
            $obs = null;
            return $this->getUserByEfactorId((int) $factorRow['id'], $obs);
        } catch (\Throwable $e) {
            return array();
        }
    }

    /** HRMS-only Factor membership/branch projection; never reads ERP identity tables. */
    public function getUserBrandAccess(int $userId): array
    {
        return array_values(array_filter($this->storedBrandGrants($userId), function ($r) {
            return ($r['organization_status'] ?? '') === 'branch_authorized';
        }));
    }

    public function storedBrandGrants(int $userId): array
    {
        if ($userId <= 0) {
            return array();
        }
        $api = new \App\Services\HRMS\Authorization\FactorApiV1Client();
        $discovered = $api->brands($userId);
        if (empty($discovered['ok'])) {
            return array(array(
                'organization_status' => 'factor_unavailable',
                'reason_code' => (string) ($discovered['reason_code'] ?? 'FACTOR_UNAVAILABLE'),
            ));
        }
        $report = array();
        foreach ((array) ($discovered['brands'] ?? array()) as $brandRow) {
            $brand = \App\Services\HRMS\Authorization\CanonicalBrandId::grantBrandKey(
                is_array($brandRow) ? ($brandRow['brand_id'] ?? '') : $brandRow
            );
            if ($brand === '') {
                continue;
            }
            $result = $api->branches($userId, $brand);
            if ((string) ($result['reason_code'] ?? '') === 'FACTOR_UNAVAILABLE') {
                return array(array(
                    'organization_status' => 'factor_unavailable',
                    'reason_code' => 'FACTOR_UNAVAILABLE',
                    'brand_id' => $brand,
                ));
            }
            if (empty($result['ok'])) {
                $report[] = array(
                    'user_id' => $userId,
                    'brand_id' => $brand,
                    'organization_status' => 'factor_membership_inactive',
                    'reason_code' => (string) ($result['reason_code'] ?? 'BRAND_ACCESS_DENIED'),
                );
                continue;
            }
            foreach ((array) ($result['branches'] ?? array()) as $branch) {
                $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['id'] ?? '');
                if ($branchId === '') {
                    continue;
                }
                $report[] = array(
                    'user_id' => $userId,
                    'brand_id' => $brand,
                    'branch_id' => $branchId,
                    'organization_status' => 'branch_authorized',
                    'reason_code' => 'ACCESS_GRANTED',
                );
            }
        }
        return $report;
    }

    public function getModuleAccess(int $userId, $brandId, $branchId, string $moduleKey): array
    {
        return (new \App\Services\HRMS\Authorization\FactorApiV1Client())
            ->moduleGrant($userId, $brandId, $branchId, $moduleKey);
    }

    public function getUserRoles(int $userId, $brandId, $branchId = '', ?string $moduleKey = null): array
    {
        $moduleKey = $moduleKey ?: 'hrms';
        $grant = $this->getModuleAccess($userId, $brandId, $branchId, $moduleKey);
        if (empty($grant)) { return array(); }
        $level = strtolower((string) ($grant['access_level'] ?? 'viewer'));
        return array(array(
            'id' => 0,
            'role_key' => $moduleKey . '_' . $level,
            'role_name' => strtoupper($moduleKey) . ' ' . ucfirst($level),
            'module_key' => $moduleKey,
            'brand_id' => (string) ($grant['brand_id'] ?? ''),
            'branch_id' => (string) ($grant['branch_id'] ?? ''),
            'is_primary' => 1,
            'access_level' => $level,
        ));
    }

    public function getUserPermissions(int $userId, $brandId, $branchId = '', ?string $moduleKey = null): array
    {
        // Only the minimum module-entry permission is projected here; all detailed
        // employee permissions continue to come from HRMS local roles in hrms_db.
        $moduleKey = $moduleKey ?: 'hrms';
        $grant = $this->getModuleAccess($userId, $brandId, $branchId, $moduleKey);
        return !empty($grant) ? array($moduleKey . '.access') : array();
    }

    public function getBranchesByCode($brandId): array
    {
        return array();
    }


    public function getDepartmentsByCode($brandId): array
    {
        return array();
    }

    public function getDesignationsByCode($brandId): array
    {
        return array();
    }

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

        $map = array();
        foreach ($ids as $id) {
            $obs = null;
            $row = $this->getUserByEfactorId((int) $id, $obs);
            if (!empty($row['id'])) {
                $map[(int) $row['id']] = $row;
            }
        }

        return $map;
    }

    public function getBranchByCode($brandId, string $code): array
    {
        $brandId = \App\Services\HRMS\Authorization\CanonicalBrandId::grantBrandKey($brandId);
        $code = strtoupper(trim($code));
        if ($brandId === '' || $code === '') { return array(); }
        try {
            $row = \Config\Database::connect()->table('branches')
                ->where('brand_id', $brandId)
                ->where('branch_code', $code)
                ->where('status', 'active')
                ->get()->getRowArray();
            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Factor branch lookup unavailable: ' . $e->getMessage());
            return array();
        }
    }

    public function getDepartmentByCode($brandId, string $code): array
    {
        return array();
    }

    public function getDesignationByCode($brandId, string $code): array
    {
        return array();
    }

    public function saveDepartmentCommon($brandId, array $data, int $userId = 0): int
    {
        return 0;
    }

    public function saveDesignationCommon($brandId, array $data, int $userId = 0): int
    {
        return 0;
    }

    public function setDepartmentCommonStatusByCode($brandId, string $code, string $status, int $userId = 0): bool
    {
        return true;
    }

    public function setDesignationCommonStatusByCode($brandId, string $code, string $status, int $userId = 0): bool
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
