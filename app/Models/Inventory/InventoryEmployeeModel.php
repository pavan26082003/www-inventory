<?php

namespace App\Models\Inventory;

/**
 * Inventory employees and branch operational roles.
 * Module eligibility stays in Factor access.module_access.
 * PHP 7.4 compatible.
 */
class InventoryEmployeeModel extends InventoryBaseModel
{
    public function __construct(?\mysqli $connection = null)
    {
        parent::__construct($connection);
        $this->ensureSchema();
    }

    public function listForScope(string $brandId, string $branchId): array
    {
        $brandId = trim($brandId);
        $branchId = trim($branchId);
        if ($brandId === '' || $branchId === '') {
            return array();
        }
        $rows = $this->fetchAll(
            'SELECT * FROM inventory_employees WHERE brand_id = ? AND branch_id = ? ORDER BY first_name ASC, last_name ASC, id ASC',
            array($brandId, $branchId)
        );
        foreach ($rows as $index => $row) {
            $rows[$index]['roles'] = $this->roleKeysForEmployee((int) $row['id'], $branchId);
        }
        return $rows;
    }

    public function find(string $brandId, int $employeeId): array
    {
        $row = $this->fetchOne(
            'SELECT * FROM inventory_employees WHERE id = ? AND brand_id = ? LIMIT 1',
            array($employeeId, $brandId)
        );
        if (empty($row)) {
            return array();
        }
        $row['roles'] = $this->roleKeysForEmployee((int) $row['id'], (string) ($row['branch_id'] ?? ''));
        return $row;
    }

    public function findByFactorUser(string $brandId, int $factorUserId): array
    {
        if ($brandId === '' || $factorUserId <= 0) {
            return array();
        }
        return $this->fetchOne(
            'SELECT * FROM inventory_employees WHERE brand_id = ? AND factor_user_id = ? LIMIT 1',
            array($brandId, $factorUserId)
        );
    }

    /**
     * Prevent duplicate pending or verified directory records for one brand.
     */
    public function findByEmail(string $brandId, string $email): array
    {
        $email = strtolower(trim($email));
        if ($brandId === '' || $email === '') {
            return array();
        }
        return $this->fetchOne(
            'SELECT * FROM inventory_employees WHERE brand_id = ? AND LOWER(email) = ? LIMIT 1',
            array($brandId, $email)
        );
    }

    /**
     * Linking a saved, login-disabled record never grants module entry.
     */
    public function linkFactorIdentity(int $employeeId, string $brandId, int $factorUserId, array $verified): bool
    {
        if ($employeeId <= 0 || $brandId === '' || $factorUserId <= 0) {
            return false;
        }
        return $this->updateRows('inventory_employees', array(
            'factor_user_id' => $factorUserId,
            'first_name' => (string) ($verified['first_name'] ?? ''),
            'last_name' => (string) ($verified['last_name'] ?? ''),
            'email' => strtolower(trim((string) ($verified['email'] ?? ''))),
            'updated_at' => $this->now(),
        ), array('id' => $employeeId, 'brand_id' => $brandId));
    }

    /**
     * Save a Factor-confirmed GRID only when the local value is empty.
     * A different stored value is left unchanged and reported as a conflict.
     */
    public function fillVerifiedGrid(int $employeeId, string $brandId, int $factorUserId, string $gridId): bool
    {
        $gridId = trim($gridId);
        if ($employeeId <= 0 || $brandId === '' || $factorUserId <= 0 || $gridId === '') {
            return true;
        }
        $current = $this->fetchOne(
            'SELECT grid_id FROM inventory_employees WHERE id = ? AND brand_id = ? AND factor_user_id = ? LIMIT 1',
            array($employeeId, $brandId, $factorUserId)
        );
        if (!$current) {
            return false;
        }
        $saved = trim((string) ($current['grid_id'] ?? ''));
        if ($saved !== '') {
            return strcmp($saved, $gridId) === 0;
        }
        try {
            return $this->updateRows('inventory_employees', array(
                'grid_id' => $gridId,
                'updated_at' => $this->now(),
            ), array('id' => $employeeId, 'brand_id' => $brandId, 'factor_user_id' => $factorUserId));
        } catch (\App\Services\Grid\GridIdentityConflictException $e) {
            $message = $e->getMessage();
            if (strpos($message, 'does not match') !== false) {
                return false;
            }
            return true;
        }
    }

    /**
     * Active local role keys for a Factor user on one branch.
     * Empty when the person has no Inventory employee row.
     *
     * @return array<int,string>
     */
    public function activeRoleKeys(string $brandId, string $branchId, int $factorUserId): array
    {
        $employee = $this->findByFactorUser($brandId, $factorUserId);
        if (empty($employee) || (string) ($employee['branch_id'] ?? '') !== $branchId) {
            return array();
        }
        if ((string) ($employee['access_status'] ?? '') !== 'active') {
            return array();
        }
        return $this->roleKeysForEmployee((int) $employee['id'], $branchId);
    }

    public function hasEmployeeRow(string $brandId, string $branchId, int $factorUserId): bool
    {
        $employee = $this->findByFactorUser($brandId, $factorUserId);
        return !empty($employee) && (string) ($employee['branch_id'] ?? '') === $branchId;
    }

    public function create(array $data): int
    {
        $now = $this->now();
        $id = $this->insertRow('inventory_employees', array(
            'brand_id' => (string) $data['brand_id'],
            'branch_id' => (string) $data['branch_id'],
            'factor_user_id' => (int) ($data['factor_user_id'] ?? 0) > 0 ? (int) $data['factor_user_id'] : null,
            'employee_code' => (string) ($data['employee_code'] ?? ''),
            'first_name' => (string) ($data['first_name'] ?? ''),
            'last_name' => (string) ($data['last_name'] ?? ''),
            'email' => (string) ($data['email'] ?? ''),
            'mobile' => (string) ($data['mobile'] ?? ''),
            'status' => 'active',
            'access_status' => 'none',
            'created_by' => (int) ($data['created_by'] ?? 0),
            'grid_id' => trim((string) ($data['grid_id'] ?? '')) !== '' ? trim((string) $data['grid_id']) : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        // Stable ID-based code avoids duplicate COUNT()+1 numbers during concurrent adds.
        if ($id > 0 && trim((string) ($data['employee_code'] ?? '')) === '') {
            $code = 'INV-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
            $this->updateRows('inventory_employees', array('employee_code' => $code), array('id' => $id));
        }
        return $id;
    }

    public function nextCode(string $brandId): string
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM inventory_employees WHERE brand_id = ?',
            array($brandId)
        );
        $n = (int) ($row['total'] ?? 0) + 1;
        return 'INV-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public function setAccessState(int $employeeId, string $brandId, string $accessStatus): void
    {
        $this->updateRows('inventory_employees', array(
            'access_status' => $accessStatus,
            'updated_at' => $this->now(),
        ), array(
            'id' => $employeeId,
            'brand_id' => $brandId,
        ));
    }

    /**
     * @param array<int,string> $roleKeys
     */
    public function replaceRoles(int $employeeId, string $brandId, string $branchId, array $roleKeys): void
    {
        $this->executeStatement(
            'DELETE FROM inventory_employee_roles WHERE employee_id = ? AND brand_id = ? AND branch_id = ?',
            array($employeeId, $brandId, $branchId)
        );
        $now = $this->now();
        foreach ($roleKeys as $roleKey) {
            $roleKey = trim((string) $roleKey);
            if ($roleKey === '') {
                continue;
            }
            $this->insertRow('inventory_employee_roles', array(
                'employee_id' => $employeeId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'role_key' => $roleKey,
                'status' => 'active',
                'created_at' => $now,
            ));
        }
    }

    /**
     * @return array<int,string>
     */
    public function roleKeysForEmployee(int $employeeId, string $branchId): array
    {
        if ($employeeId <= 0 || $branchId === '') {
            return array();
        }
        $rows = $this->fetchAll(
            "SELECT role_key FROM inventory_employee_roles WHERE employee_id = ? AND branch_id = ? AND status = 'active' ORDER BY role_key ASC",
            array($employeeId, $branchId)
        );
        $keys = array();
        foreach ($rows as $row) {
            $key = trim((string) ($row['role_key'] ?? ''));
            if ($key !== '') {
                $keys[] = $key;
            }
        }
        return $keys;
    }

    /**
     * Inventory-owned audit record for access lifecycle changes; never stores credentials.
     */
    public function recordAudit(string $brandId, string $branchId, int $actorId, string $actionKey, int $employeeId, array $old, array $new): void
    {
        $this->insertRow('inventory_audit_logs', array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'user_id' => $actorId > 0 ? $actorId : null,
            'action_key' => $actionKey,
            'record_table' => 'inventory_employees',
            'record_id' => $employeeId,
            'old_data_json' => json_encode($old),
            'new_data_json' => json_encode($new),
            'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 80),
            'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            'created_at' => $this->now(),
        ));
    }

    private function ensureSchema(): void
    {
        $this->db->query(
            'CREATE TABLE IF NOT EXISTS inventory_employees (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                brand_id VARCHAR(60) NOT NULL,
                branch_id VARCHAR(60) NOT NULL,
                factor_user_id INT UNSIGNED NULL DEFAULT NULL,
                employee_code VARCHAR(40) NOT NULL DEFAULT \'\',
                first_name VARCHAR(80) NOT NULL DEFAULT \'\',
                last_name VARCHAR(80) NOT NULL DEFAULT \'\',
                email VARCHAR(190) NOT NULL DEFAULT \'\',
                mobile VARCHAR(40) NOT NULL DEFAULT \'\',
                status VARCHAR(20) NOT NULL DEFAULT \'active\',
                access_status VARCHAR(20) NOT NULL DEFAULT \'none\',
                created_by INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_inv_employee_brand_factor (brand_id, factor_user_id),
                KEY idx_inv_employee_branch (brand_id, branch_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $this->db->query(
            'CREATE TABLE IF NOT EXISTS inventory_employee_roles (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                employee_id INT UNSIGNED NOT NULL,
                brand_id VARCHAR(60) NOT NULL,
                branch_id VARCHAR(60) NOT NULL,
                role_key VARCHAR(60) NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT \'active\',
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_inv_employee_role (employee_id, branch_id, role_key),
                KEY idx_inv_employee_role_brand (brand_id, branch_id, role_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }
}
