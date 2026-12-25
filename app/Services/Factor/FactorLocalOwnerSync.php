<?php

namespace App\Services\Factor;

use Config\DmsDatabase;
use Config\Finance_Database;
use Config\Procurement_Native_Database;
use Config\Sales_Database;
use mysqli;

/**
 * Writes the local ultimate-owner role when Factor already says both:
 * the user is the brand owner, and the existing module grant is access level owner.
 * Does not create Factor grants and does not change another branch.
 * PHP 7.4.33 compatible.
 */
class FactorLocalOwnerSync
{
    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    public function apply($userId, $brandId, $branchId, $moduleKey)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        if ($moduleKey === 'customer_support') {
            // CS resolves BH… from Factor when branch is empty/company-wide.
            if ($userId <= 0 || $brandId === '') {
                return array('applied' => false, 'message' => 'Owner sync needs a user and brand.');
            }
            $csBranch = strtoupper($branchId);
            if ($csBranch === '' || strcasecmp($csBranch, 'all') === 0 || !preg_match('/^BH[A-Z0-9]+$/', $csBranch)) {
                $csBranch = '';
            }
            // Brand ownership alone provisions the CS desk; module grant is still
            // required for module launch, but desk creation is ownership-driven.
            if (!(new FactorOwnershipService())->isCurrentOwner($userId, $brandId)) {
                return array('applied' => false, 'message' => 'Factor does not confirm brand ownership for Customer Support.');
            }
            return $this->customerSupport($userId, $brandId, $csBranch);
        }
        if ($userId <= 0 || $brandId === '' || $branchId === '' || $moduleKey === '') {
            return array('applied' => false, 'message' => 'Owner sync needs a user, brand, branch, and module.');
        }
        if (!(new FactorModuleAccessService())->ultimateOwner($userId, $brandId, $branchId, $moduleKey)) {
            return array('applied' => false, 'message' => 'Factor does not confirm brand ownership and an owner grant for this module.');
        }
        if ($moduleKey === 'finance') {
            return $this->finance($userId, $brandId, $branchId);
        }
        if ($moduleKey === 'sales_crm') {
            return $this->sales($userId, $brandId, $branchId);
        }
        if ($moduleKey === 'documents' || $moduleKey === 'dms') {
            return $this->dms($userId, $brandId, $branchId);
        }
        if ($moduleKey === 'procurement') {
            return $this->scopeUser(Procurement_Native_Database::connect(), 'procurement_users', $userId, $brandId, $branchId);
        }
        if ($moduleKey === 'asset_management') {
            return $this->scopeUser($this->assetDb(), 'amserp_users', $userId, $brandId, $branchId);
        }
        if ($moduleKey === 'api_guide') {
            return $this->directoryOwner($userId, $brandId, $branchId, $moduleKey);
        }
        return array('applied' => false, 'message' => 'This module does not store a local owner role.');
    }

    /**
     * Make the local role match the fresh Factor decision.
     * A current owner with a valid grant becomes owner. A stale local owner is demoted.
     *
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    public function reconcile($userId, $brandId, $branchId, $moduleKey)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $isOwner = false;
        if ($moduleKey === 'customer_support') {
            $isOwner = (new FactorOwnershipService())->isCurrentOwner($userId, $brandId);
        } else {
            $isOwner = (new FactorModuleAccessService())->ultimateOwner($userId, $brandId, $branchId, $moduleKey);
        }
        if ($isOwner) {
            $result = $this->apply($userId, $brandId, $branchId, $moduleKey);
            $this->audit($userId, $brandId, $branchId, $moduleKey, 'owner_synced', !empty($result['applied']) ? 'local owner confirmed' : (string) ($result['message'] ?? 'sync skipped'));
            return $result;
        }
        $result = $this->demote($userId, $brandId, $branchId, $moduleKey);
        if (!empty($result['demoted'])) {
            $this->audit($userId, $brandId, $branchId, $moduleKey, 'owner_removed', 'stale local owner demoted');
        }
        return $result;
    }

    /**
     * After Control Center changes brands.current_owner_user_id, reconcile local
     * owner roles on branches that already have individual grants, and always
     * provision the Customer Support desk for the new brand owner.
     * Does not create Factor grants.
     *
     * @param string $brandId
     * @param int $fromUserId
     * @param int $toUserId
     * @return array
     */
    public function onTransfer($brandId, $fromUserId, $toUserId)
    {
        $brandId = strtoupper(trim((string) $brandId));
        $modules = array('procurement', 'asset_management', 'finance', 'sales_crm', 'documents', 'dms', 'api_guide', 'customer_support');
        $results = array();
        $access = new FactorModuleAccessService();
        foreach (array((int) $fromUserId, (int) $toUserId) as $userId) {
            if ($userId <= 0) {
                continue;
            }
            foreach ($access->listGrants($userId, $brandId) as $grant) {
                $key = strtolower((string) ($grant['module_key'] ?? ''));
                $branchId = trim((string) ($grant['branch_id'] ?? ''));
                if (!in_array($key, $modules, true) || $branchId === '' || strcasecmp($branchId, 'all') === 0) {
                    continue;
                }
                if (strtolower((string) ($grant['access_status'] ?? '')) !== 'active') {
                    $results[] = $this->demote($userId, $brandId, $branchId, $key);
                    continue;
                }
                $results[] = $this->reconcile($userId, $brandId, $branchId, $key === 'dms' ? 'documents' : $key);
            }
        }
        // CS workspace must exist even before a customer_support grant row exists.
        try {
            $results[] = (new \App\Services\CustomerSupport\CustomerSupportFactorOwnerSync())
                ->onOwnershipTransfer($brandId, (int) $fromUserId, (int) $toUserId);
        } catch (\Throwable $e) {
            $results[] = array('applied' => false, 'module' => 'customer_support', 'message' => $e->getMessage());
        }
        $this->audit((int) $toUserId, $brandId, '', 'brand', 'ownership_transferred', 'from ' . (int) $fromUserId . ' to ' . (int) $toUserId);
        return array('brand_id' => $brandId, 'results' => $results);
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    protected function finance($userId, $brandId, $branchId)
    {
        $result = (new \App\Services\finance\FinanceFactorOwnerSync())->ensureOwner($brandId, $branchId);
        if (!empty($result['success'])) {
            return array(
                'applied' => true,
                'module' => 'finance',
                'local_user_id' => (int) ($result['finance_user_id'] ?? 0),
                'message' => (string) ($result['message'] ?? ''),
            );
        }
        $db = Finance_Database::connect();
        $local = $this->one($db, 'SELECT id FROM finance_users WHERE user_id = ? AND brand_id = ? AND branch_id = ? AND status = ? ORDER BY id ASC LIMIT 1', 'isss', array($userId, $brandId, $branchId, 'active'));
        if (empty($local['id'])) {
            return array('applied' => false, 'module' => 'finance', 'message' => 'No active Finance account matches this Factor brand and branch.');
        }
        $localId = (int) $local['id'];
        $company = $this->one($db, 'SELECT company_id FROM finance_roles WHERE factor_brand_id = ? AND status = ? ORDER BY id ASC LIMIT 1', 'ss', array($brandId, 'active'));
        $companyId = (int) ($company['company_id'] ?? 0);
        if ($companyId <= 0) {
            return array('applied' => false, 'module' => 'finance', 'message' => 'Finance owner role needs a company already mapped to this Factor brand.');
        }
        $role = $this->one($db, 'SELECT id FROM finance_roles WHERE company_id = ? AND role_key = ? AND status = ? ORDER BY id ASC LIMIT 1', 'iss', array($companyId, 'owner', 'active'));
        $roleId = (int) ($role['id'] ?? 0);
        if ($roleId <= 0) {
            $stmt = $db->prepare('INSERT INTO finance_roles (company_id, role_key, role_name, description, is_system, status, factor_brand_id, created_at, updated_at) VALUES (?, ?, ?, ?, 1, ?, ?, NOW(), NOW())');
            if (!$stmt) {
                return array('applied' => false, 'module' => 'finance', 'message' => 'Finance owner role could not be created.');
            }
            $name = 'Owner';
            $description = 'Ultimate owner from the Factor brand owner and an owner module grant.';
            $status = 'active';
            $this->bind($stmt, 'isssss', array($companyId, 'owner', $name, $description, $status, $brandId));
            $stmt->execute();
            $roleId = (int) $stmt->insert_id;
            $stmt->close();
        }
        $copied = $this->one($db, 'SELECT COUNT(*) AS c FROM finance_role_permissions WHERE role_id = ?', 'i', array($roleId));
        if ((int) ($copied['c'] ?? 0) === 0) {
            $source = $this->one($db, 'SELECT id FROM finance_roles WHERE company_id = ? AND role_key = ? AND status = ? ORDER BY id ASC LIMIT 1', 'iss', array($companyId, 'admin', 'active'));
            $sourceId = (int) ($source['id'] ?? 0);
            if ($sourceId > 0) {
                $copy = $db->prepare('INSERT INTO finance_role_permissions (company_id, role_id, permission_id, is_allowed, factor_brand_id, created_at, updated_at) SELECT company_id, ?, permission_id, is_allowed, factor_brand_id, NOW(), NOW() FROM finance_role_permissions WHERE role_id = ?');
                if ($copy) {
                    $this->bind($copy, 'ii', array($roleId, $sourceId));
                    $copy->execute();
                    $copy->close();
                }
            }
        }
        $userUpdate = $db->prepare('UPDATE finance_users SET role = ?, role_title = ? WHERE id = ? AND user_id = ? AND brand_id = ? AND branch_id = ?');
        if ($userUpdate) {
            $roleKey = 'owner';
            $roleTitle = 'Owner';
            $this->bind($userUpdate, 'ssiiss', array($roleKey, $roleTitle, $localId, $userId, $brandId, $branchId));
            $userUpdate->execute();
            $userUpdate->close();
        }
        $link = $this->one($db, 'SELECT id FROM finance_user_roles WHERE user_id = ? AND brand_id = ? AND branch_id = ? AND status = ? ORDER BY id ASC LIMIT 1', 'isss', array($localId, $brandId, $branchId, 'active'));
        if (!empty($link['id'])) {
            $linkUpdate = $db->prepare('UPDATE finance_user_roles SET role_id = ?, updated_at = NOW() WHERE id = ? AND user_id = ? AND brand_id = ? AND branch_id = ?');
            if ($linkUpdate) {
                $linkId = (int) $link['id'];
                $this->bind($linkUpdate, 'iiiss', array($roleId, $linkId, $localId, $brandId, $branchId));
                $linkUpdate->execute();
                $linkUpdate->close();
            }
        }
        return array('applied' => true, 'module' => 'finance', 'local_user_id' => $localId, 'role_id' => $roleId);
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    protected function sales($userId, $brandId, $branchId)
    {
        $db = Sales_Database::connect();
        $role = $this->one($db, 'SELECT id FROM sales_roles WHERE code = ? AND status = ? ORDER BY id ASC LIMIT 1', 'ss', array('owner', 'active'));
        if (empty($role['id'])) {
            $stmt = $db->prepare('INSERT INTO sales_roles (company_id, brand_id, code, name, description, access_scope, is_system, status, factor_brand_id) VALUES (0, 0, ?, ?, ?, ?, 1, ?, ?)');
            if (!$stmt) {
                return array('applied' => false, 'module' => 'sales_crm', 'message' => 'Sales owner role could not be created.');
            }
            $code = 'owner';
            $name = 'Owner';
            $description = 'Ultimate owner from the Factor brand owner and an owner module grant.';
            $scope = 'organisation';
            $status = 'active';
            $this->bind($stmt, 'ssssss', array($code, $name, $description, $scope, $status, $brandId));
            $stmt->execute();
            $stmt->close();
        }
        $copied = $this->one($db, 'SELECT COUNT(*) AS c FROM sales_role_permissions WHERE role_code = ?', 's', array('owner'));
        if ((int) ($copied['c'] ?? 0) === 0) {
            $copy = $db->prepare('INSERT INTO sales_role_permissions (company_id, brand_id, sales_type_id, role_code, permission_code, scope, is_allowed, factor_brand_id) SELECT company_id, brand_id, sales_type_id, ?, permission_code, scope, is_allowed, factor_brand_id FROM sales_role_permissions WHERE role_code = ?');
            if ($copy) {
                $ownerCode = 'owner';
                $sourceCode = 'sales_administrator';
                $this->bind($copy, 'ss', array($ownerCode, $sourceCode));
                $copy->execute();
                $copy->close();
            }
        }
        $link = $this->one($db, 'SELECT id FROM sales_user_roles WHERE user_id = ? AND brand_id = ? AND branch_id = ? AND status = ? ORDER BY id ASC LIMIT 1', 'isss', array($userId, $brandId, $branchId, 'active'));
        if (empty($link['id'])) {
            $created = $this->insertSalesOwnerRole($db, $userId, $brandId, $branchId);
            if (empty($created['id'])) {
                return array('applied' => false, 'module' => 'sales_crm', 'message' => (string) ($created['message'] ?? 'Sales owner role could not be created.'));
            }
            $link = $created;
        }
        $update = $db->prepare('UPDATE sales_user_roles SET role_key = ? WHERE id = ? AND user_id = ? AND brand_id = ? AND branch_id = ?');
        if ($update) {
            $roleKey = 'owner';
            $linkId = (int) $link['id'];
            $this->bind($update, 'siiss', array($roleKey, $linkId, $userId, $brandId, $branchId));
            $update->execute();
            $update->close();
        }
        return array('applied' => true, 'module' => 'sales_crm', 'role_key' => 'owner');
    }

    /**
     * Create the Sales owner assignment for this Factor user, brand, and branch.
     * Company id is copied from the Factor tenant map when that column exists.
     *
     * @param mysqli $db
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    protected function insertSalesOwnerRole($db, $userId, $brandId, $branchId)
    {
        $columns = array();
        $described = $db->query('SHOW COLUMNS FROM sales_user_roles');
        if ($described) {
            while ($column = $described->fetch_assoc()) {
                $columns[strtolower((string) ($column['Field'] ?? ''))] = $column;
            }
            $described->free();
        }
        $row = array(
            'user_id' => (int) $userId,
            'role_key' => 'owner',
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'status' => 'active',
        );
        if (!empty($columns['company_id'])) {
            $companyId = 0;
            try {
                $map = (new \App\Models\Sales\SalesTenantFactorMapModel())->findByFactorBrand($brandId, $branchId);
                $companyId = (int) ($map['company_id'] ?? 0);
            } catch (\Throwable $e) {
                $companyId = 0;
            }
            if ($companyId <= 0) {
                $nullOk = strtoupper((string) ($columns['company_id']['Null'] ?? '')) === 'YES';
                if (!$nullOk) {
                    return array('message' => 'Sales owner role needs a company already mapped to this Factor brand.');
                }
            } else {
                $row['company_id'] = $companyId;
            }
        }
        if (!empty($columns['effective_from'])) {
            $row['effective_from'] = date('Y-m-d');
        }
        if (!empty($columns['created_at'])) {
            $row['created_at'] = date('Y-m-d H:i:s');
        }
        if (!empty($columns['updated_at'])) {
            $row['updated_at'] = date('Y-m-d H:i:s');
        }
        $fields = array();
        $holders = array();
        $types = '';
        $params = array();
        foreach ($row as $field => $value) {
            if (!empty($columns) && empty($columns[$field])) {
                continue;
            }
            $fields[] = '`' . $field . '`';
            $holders[] = '?';
            if (is_int($value)) {
                $types .= 'i';
            } else {
                $types .= 's';
            }
            $params[] = $value;
        }
        if (!$fields) {
            return array('message' => 'Sales owner role columns were not found.');
        }
        $stmt = $db->prepare('INSERT INTO sales_user_roles (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $holders) . ')');
        if (!$stmt) {
            return array('message' => 'Sales owner role could not be created.');
        }
        $this->bind($stmt, $types, $params);
        $stmt->execute();
        $id = (int) $stmt->insert_id;
        $stmt->close();
        if ($id <= 0) {
            return array('message' => 'Sales owner role could not be created.');
        }
        return array('id' => $id);
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    protected function dms($userId, $brandId, $branchId)
    {
        $db = DmsDatabase::connect();
        $user = $db->prepare('UPDATE dms_users SET role_key = ? WHERE factor_user_id = ? AND brand_id = ? AND branch_id = ? AND access_status = ?');
        if ($user) {
            $roleKey = 'owner';
            $status = 'active';
            $this->bind($user, 'sisss', array($roleKey, $userId, $brandId, $branchId, $status));
            $user->execute();
            $user->close();
        }
        $role = $db->prepare('UPDATE dms_user_roles SET role_key = ?, access_level = ? WHERE factor_user_id = ? AND brand_id = ? AND branch_id = ? AND status = ?');
        if ($role) {
            $roleKey = 'owner';
            $level = 'owner';
            $status = 'active';
            $this->bind($role, 'ssisss', array($roleKey, $level, $userId, $brandId, $branchId, $status));
            $role->execute();
            $role->close();
        }
        return array('applied' => true, 'module' => 'documents', 'role_key' => 'owner');
    }

    /**
     * @param mysqli|null $db
     * @param string $table
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    protected function scopeUser($db, $table, $userId, $brandId, $branchId)
    {
        if (!$db instanceof mysqli) {
            return array('applied' => false, 'module' => $table, 'message' => 'Local database is unavailable.');
        }
        $safe = $table === 'amserp_users' ? 'amserp_users' : 'procurement_users';
        $db->query(
            'CREATE TABLE IF NOT EXISTS `' . $safe . '` (
              `id` bigint unsigned NOT NULL AUTO_INCREMENT,
              `user_id` bigint unsigned NOT NULL,
              `brand_id` varchar(80) NOT NULL,
              `branch_id` varchar(60) NOT NULL,
              `role_key` varchar(80) NOT NULL,
              `status` varchar(20) NOT NULL DEFAULT \'active\',
              `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uk_factor_owner_scope` (`user_id`, `brand_id`, `branch_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $existing = $this->one($db, 'SELECT id FROM `' . $safe . '` WHERE user_id = ? AND brand_id = ? AND branch_id = ? LIMIT 1', 'iss', array($userId, $brandId, $branchId));
        if (!empty($existing['id'])) {
            $update = $db->prepare('UPDATE `' . $safe . '` SET role_key = ?, status = ? WHERE id = ? AND user_id = ? AND brand_id = ? AND branch_id = ?');
            if ($update) {
                $roleKey = 'owner';
                $status = 'active';
                $id = (int) $existing['id'];
                $this->bind($update, 'ssiiss', array($roleKey, $status, $id, $userId, $brandId, $branchId));
                $update->execute();
                $update->close();
            }
            return array('applied' => true, 'module' => $safe, 'role_key' => 'owner');
        }
        $insert = $db->prepare('INSERT INTO `' . $safe . '` (user_id, brand_id, branch_id, role_key, status) VALUES (?, ?, ?, ?, ?)');
        if (!$insert) {
            return array('applied' => false, 'module' => $safe, 'message' => 'Local owner row could not be created.');
        }
        $roleKey = 'owner';
        $status = 'active';
        $this->bind($insert, 'issss', array($userId, $brandId, $branchId, $roleKey, $status));
        $insert->execute();
        $insert->close();
        return array('applied' => true, 'module' => $safe, 'role_key' => 'owner');
    }

    /**
     * @return mysqli|null
     */
    protected function assetDb()
    {
        $cfg = Finance_Database::settings();
        $db = @new mysqli($cfg['hostname'], $cfg['username'], $cfg['password'], 'amserp_db', (int) $cfg['port']);
        if ($db->connect_errno) {
            return null;
        }
        $db->set_charset('utf8mb4');
        return $db;
    }

    /**
     * @param mysqli $db
     * @param string $sql
     * @param string $types
     * @param array $params
     * @return array
     */
    protected function one($db, $sql, $types, array $params)
    {
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return array();
        }
        $this->bind($stmt, $types, $params);
        $stmt->execute();
        $row = FactorStatementRows::one($stmt);
        $stmt->close();
        return $row;
    }

    /**
     * @param \mysqli_stmt $stmt
     * @param string $types
     * @param array $params
     * @return void
     */
    protected function bind($stmt, $types, array $params)
    {
        $refs = array($types);
        foreach ($params as $i => $value) {
            $params[$i] = $value;
            $refs[] = &$params[$i];
        }
        call_user_func_array(array($stmt, 'bind_param'), $refs);
    }

    /**
     * Remove a stale local owner role. Employee history rows stay in place.
     *
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    protected function demote($userId, $brandId, $branchId, $moduleKey)
    {
        $moduleKey = $moduleKey === 'dms' ? 'documents' : $moduleKey;
        if ($moduleKey === 'finance') {
            return $this->demoteFinance($userId, $brandId, $branchId);
        }
        if ($moduleKey === 'sales_crm') {
            return $this->demoteKeyed(Sales_Database::connect(), 'sales_user_roles', 'user_id', 'sales_executive', $userId, $brandId, $branchId, 'sales_crm');
        }
        if ($moduleKey === 'documents') {
            $users = $this->demoteKeyed(DmsDatabase::connect(), 'dms_users', 'factor_user_id', 'employee', $userId, $brandId, $branchId, 'documents');
            $roles = DmsDatabase::connect()->prepare('UPDATE dms_user_roles SET role_key = ?, access_level = ? WHERE factor_user_id = ? AND brand_id = ? AND branch_id = ? AND role_key = ? AND status = ?');
            if ($roles) {
                $next = 'employee';
                $level = 'employee';
                $owner = 'owner';
                $status = 'active';
                $this->bind($roles, 'ssissss', array($next, $level, $userId, $brandId, $branchId, $owner, $status));
                $roles->execute();
                $roles->close();
            }
            return $users;
        }
        if ($moduleKey === 'procurement') {
            return $this->demoteKeyed(Procurement_Native_Database::connect(), 'procurement_users', 'user_id', 'employee', $userId, $brandId, $branchId, 'procurement');
        }
        if ($moduleKey === 'asset_management') {
            return $this->demoteKeyed($this->assetDb(), 'amserp_users', 'user_id', 'employee', $userId, $brandId, $branchId, 'asset_management');
        }
        if ($moduleKey === 'customer_support') {
            try {
                $result = (new \App\Services\CustomerSupport\CustomerSupportFactorOwnerSync())
                    ->demoteOwner($userId, $brandId);
                return is_array($result) ? $result : array('demoted' => false, 'module' => 'customer_support');
            } catch (\Throwable $e) {
                return array('demoted' => false, 'module' => 'customer_support', 'message' => $e->getMessage());
            }
        }
        if ($moduleKey === 'api_guide') {
            return $this->demoteDirectoryOwner($userId, $brandId, $branchId, $moduleKey);
        }
        return array('demoted' => false, 'module' => $moduleKey);
    }

    /**
     * Create/refresh the CS canonical workspace and Owner RBAC from Factor ownership.
     *
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    protected function customerSupport($userId, $brandId, $branchId)
    {
        try {
            $result = (new \App\Services\CustomerSupport\CustomerSupportFactorOwnerSync())
                ->ensureOwner((int) $userId, $brandId, $branchId);
            if (!is_array($result)) {
                return array('applied' => false, 'module' => 'customer_support', 'message' => 'Customer Support owner sync failed.');
            }
            if (!isset($result['module'])) {
                $result['module'] = 'customer_support';
            }
            return $result;
        } catch (\Throwable $e) {
            return array('applied' => false, 'module' => 'customer_support', 'message' => $e->getMessage());
        }
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    /**
     * API Guide and customer support store the owner role on the shared directory row.
     *
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    protected function directoryOwner($userId, $brandId, $branchId, $moduleKey)
    {
        $db = Sales_Database::connect();
        $db->query(
            'CREATE TABLE IF NOT EXISTS module_employee_directory (
              id bigint unsigned NOT NULL AUTO_INCREMENT,
              user_id bigint unsigned NOT NULL DEFAULT 0,
              email varchar(190) NOT NULL,
              display_name varchar(180) NOT NULL,
              brand_id varchar(80) NOT NULL,
              branch_id varchar(60) NOT NULL,
              module_key varchar(80) NOT NULL,
              role_key varchar(80) NOT NULL,
              status varchar(40) NOT NULL DEFAULT \'pending_verification\',
              created_by_user_id bigint unsigned NOT NULL DEFAULT 0,
              created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (id),
              UNIQUE KEY uk_module_employee_scope (email, brand_id, branch_id, module_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $existing = $this->one($db, 'SELECT id FROM module_employee_directory WHERE user_id = ? AND brand_id = ? AND branch_id = ? AND module_key = ? ORDER BY id ASC LIMIT 1', 'isss', array($userId, $brandId, $branchId, $moduleKey));
        if (!empty($existing['id'])) {
            $stmt = $db->prepare('UPDATE module_employee_directory SET role_key = ?, status = ? WHERE id = ? AND module_key = ?');
            if ($stmt) {
                $role = 'owner';
                $status = 'active';
                $id = (int) $existing['id'];
                $this->bind($stmt, 'ssis', array($role, $status, $id, $moduleKey));
                $stmt->execute();
                $stmt->close();
            }
            return array('applied' => true, 'module' => $moduleKey, 'role_key' => 'owner');
        }
        $user = (new \App\Models\Factor\FactorUserModel())->findById($userId);
        $email = strtolower(trim((string) ($user['email'] ?? '')));
        if ($email === '') {
            $email = 'user' . $userId . '@factor.local';
        }
        $name = trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));
        if ($name === '') {
            $name = 'Owner';
        }
        $stmt = $db->prepare('INSERT INTO module_employee_directory (user_id, email, display_name, brand_id, branch_id, module_key, role_key, status, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$stmt) {
            return array('applied' => false, 'module' => $moduleKey, 'message' => 'Local owner row could not be created.');
        }
        $role = 'owner';
        $status = 'active';
        $this->bind($stmt, 'isssssssi', array($userId, $email, $name, $brandId, $branchId, $moduleKey, $role, $status, $userId));
        $stmt->execute();
        $stmt->close();
        return array('applied' => true, 'module' => $moduleKey, 'role_key' => 'owner');
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    protected function demoteDirectoryOwner($userId, $brandId, $branchId, $moduleKey)
    {
        $db = Sales_Database::connect();
        $stmt = $db->prepare('UPDATE module_employee_directory SET role_key = ? WHERE user_id = ? AND brand_id = ? AND branch_id = ? AND module_key = ? AND role_key = ?');
        if (!$stmt) {
            return array('demoted' => false, 'module' => $moduleKey);
        }
        $next = 'employee';
        $owner = 'owner';
        $this->bind($stmt, 'sissss', array($next, $userId, $brandId, $branchId, $moduleKey, $owner));
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();
        return array('demoted' => $changed, 'module' => $moduleKey);
    }

    protected function demoteFinance($userId, $brandId, $branchId)
    {
        $db = Finance_Database::connect();
        $local = $this->one($db, 'SELECT id, role FROM finance_users WHERE user_id = ? AND brand_id = ? AND branch_id = ? AND status = ? ORDER BY id ASC LIMIT 1', 'isss', array($userId, $brandId, $branchId, 'active'));
        if (empty($local['id']) || strtolower((string) ($local['role'] ?? '')) !== 'owner') {
            return array('demoted' => false, 'module' => 'finance');
        }
        $localId = (int) $local['id'];
        $update = $db->prepare('UPDATE finance_users SET role = ? WHERE id = ? AND user_id = ? AND brand_id = ? AND branch_id = ? AND role = ?');
        if ($update) {
            $next = 'employee';
            $owner = 'owner';
            $this->bind($update, 'siisss', array($next, $localId, $userId, $brandId, $branchId, $owner));
            $update->execute();
            $update->close();
        }
        $employee = $this->one($db, 'SELECT id FROM finance_roles WHERE role_key = ? AND status = ? AND factor_brand_id = ? ORDER BY id ASC LIMIT 1', 'sss', array('employee', 'active', $brandId));
        $roleId = (int) ($employee['id'] ?? 0);
        if ($roleId > 0) {
            $link = $db->prepare('UPDATE finance_user_roles SET role_id = ?, updated_at = NOW() WHERE user_id = ? AND brand_id = ? AND branch_id = ? AND status = ?');
            if ($link) {
                $status = 'active';
                $this->bind($link, 'iisss', array($roleId, $localId, $brandId, $branchId, $status));
                $link->execute();
                $link->close();
            }
        }
        return array('demoted' => true, 'module' => 'finance', 'local_user_id' => $localId);
    }

    /**
     * @param mysqli|null $db
     * @param string $table
     * @param string $userColumn
     * @param string $nextRole
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $module
     * @return array
     */
    protected function demoteKeyed($db, $table, $userColumn, $nextRole, $userId, $brandId, $branchId, $module)
    {
        if (!$db instanceof mysqli) {
            return array('demoted' => false, 'module' => $module);
        }
        $allowed = array(
            'sales_user_roles' => 'user_id',
            'dms_users' => 'factor_user_id',
            'procurement_users' => 'user_id',
            'amserp_users' => 'user_id',
        );
        if (!isset($allowed[$table]) || $allowed[$table] !== $userColumn) {
            return array('demoted' => false, 'module' => $module);
        }
        $statusColumn = $table === 'dms_users' ? 'access_status' : 'status';
        $sql = 'UPDATE `' . $table . '` SET role_key = ? WHERE `' . $userColumn . '` = ? AND brand_id = ? AND branch_id = ? AND role_key = ? AND `' . $statusColumn . '` = ?';
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return array('demoted' => false, 'module' => $module);
        }
        $owner = 'owner';
        $status = 'active';
        $this->bind($stmt, 'sissss', array($nextRole, $userId, $brandId, $branchId, $owner, $status));
        $stmt->execute();
        $changed = $stmt->affected_rows > 0;
        $stmt->close();
        return array('demoted' => $changed, 'module' => $module);
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @param string $action
     * @param string $detail
     * @return void
     */
    protected function audit($userId, $brandId, $branchId, $moduleKey, $action, $detail)
    {
        try {
            $db = FactorConnection::mysqli();
            $db->query(
                'CREATE TABLE IF NOT EXISTS factor_owner_sync_log (
                  id bigint unsigned NOT NULL AUTO_INCREMENT,
                  user_id bigint unsigned NOT NULL,
                  brand_id varchar(80) NOT NULL,
                  branch_id varchar(60) NOT NULL,
                  module_key varchar(80) NOT NULL,
                  action_key varchar(80) NOT NULL,
                  detail varchar(255) NOT NULL,
                  created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (id),
                  KEY idx_owner_sync_user (user_id, brand_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );
            $stmt = $db->prepare('INSERT INTO factor_owner_sync_log (user_id, brand_id, branch_id, module_key, action_key, detail) VALUES (?, ?, ?, ?, ?, ?)');
            if (!$stmt) {
                return;
            }
            $detail = substr((string) $detail, 0, 255);
            $this->bind($stmt, 'isssss', array($userId, $brandId, $branchId, $moduleKey, $action, $detail));
            $stmt->execute();
            $stmt->close();
        } catch (\Throwable $e) {
        }
    }
}
