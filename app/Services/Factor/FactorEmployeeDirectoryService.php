<?php

namespace App\Services\Factor;

use App\Models\Factor\FactorUserModel;
use App\Services\finance\FinanceInvitationMailService;
use Config\DmsDatabase;
use Config\Finance_Database;
use Config\Procurement_Native_Database;
use Config\Sales_Database;
use mysqli;

/**
 * Owner-managed employee onboarding for the five local modules.
 * Pending people get no Factor grant. A grant is written only after Factor
 * verifies the person and the acting user is allowed to grant.
 * PHP 7.4.33 compatible.
 */
class FactorEmployeeDirectoryService
{
    /**
     * @param string $appId
     * @return string
     */
    public function moduleKey($appId)
    {
        $keys = FactorModuleKeys::authKeysForApp($appId);
        if ($keys) {
            return (string) $keys[0];
        }
        return FactorModuleKeys::canonicalize($appId);
    }

    /**
     * @param int $actorUserId
     * @param string $brandId
     * @param string $query
     * @return array
     */
    public function search($actorUserId, $brandId, $query)
    {
        $gate = $this->actorMayManage($actorUserId, $brandId, '', $this->moduleKey('finance'));
        if (empty($gate['allowed']) && !(new FactorOwnershipService())->isCurrentOwner($actorUserId, $brandId)) {
            return array('success' => false, 'message' => 'Only the brand owner or a module admin can search employees.');
        }
        $query = trim((string) $query);
        if ($query === '') {
            return array('success' => false, 'message' => 'Enter a name, email, or GRID ID.');
        }
        $found = (new FactorUserModel())->search(1, 10, $query, '');
        $rows = isset($found['users']) && is_array($found['users']) ? $found['users'] : array();
        $users = array();
        foreach ($rows as $row) {
            $users[] = array(
                'user_id' => (int) ($row['id'] ?? 0),
                'name' => trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? '')),
                'email' => (string) ($row['email'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'grid_id' => FactorGridIdentity::clean($row['grid_id'] ?? ''),
            );
        }
        return array('success' => true, 'users' => $users);
    }

    /**
     * @param int $actorUserId
     * @param string $appId
     * @param string $brandId
     * @param string $branchId
     * @param string $email
     * @param string $name
     * @param string $roleKey
     * @return array
     */
    public function savePending($actorUserId, $appId, $brandId, $branchId, $email, $name, $roleKey, $gridId = '')
    {
        $moduleKey = $this->moduleKey($appId);
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $email = strtolower(trim((string) $email));
        $name = trim((string) $name);
        $roleKey = $this->safeRole($roleKey);
        $parsedGrid = FactorGridIdentity::supplied($gridId);
        if (!empty($parsedGrid['present']) && empty($parsedGrid['valid'])) {
            return array('success' => false, 'message' => 'Enter a valid GRID ID.');
        }
        $gridId = (string) $parsedGrid['value'];
        $gate = $this->actorMayManage($actorUserId, $brandId, $branchId, $moduleKey);
        if (empty($gate['allowed'])) {
            return $gate;
        }
        if ($moduleKey === '' || $branchId === '' || $name === '') {
            return array('success' => false, 'message' => 'Module, brand, branch, and name are required.');
        }
        $users = new FactorUserModel();
        $found = array();
        if ($gridId !== '') {
            $matches = $users->findByGridId($gridId, false);
            if (count($matches) !== 1) {
                return array('success' => false, 'message' => 'No Factor account has this GRID ID.');
            }
            $found = $matches[0];
            $foundEmail = strtolower(trim((string) ($found['email'] ?? '')));
            if ($email === '') {
                $email = $foundEmail;
            } elseif ($foundEmail !== '' && $email !== $foundEmail) {
                return array('success' => false, 'message' => 'The GRID ID and email belong to different Factor accounts.');
            }
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Enter a GRID ID or a valid email address.');
        }
        if ($roleKey === 'owner') {
            $existingOwner = $found ? $found : $users->findByEmail($email);
            $targetId = (int) ($existingOwner['id'] ?? 0);
            if (!(new FactorOwnershipService())->isCurrentOwner($targetId, $brandId)) {
                return array('success' => false, 'message' => 'The owner role can only be held by the current Factor brand owner.');
            }
        }
        $db = $this->dbFor($moduleKey);
        if (!$db) {
            return array('success' => false, 'message' => 'The module database is unavailable.');
        }
        $this->ensureTable($db);
        if (!$found) {
            $found = $users->findByEmail($email);
        }
        $userId = (int) ($found['id'] ?? 0);
        $storedGrid = FactorGridIdentity::clean($found['grid_id'] ?? $gridId);
        $status = ($userId > 0 && strtolower((string) ($found['status'] ?? '')) === 'active' && (int) ($found['disable_login'] ?? 0) === 0)
            ? 'verified_pending_grant'
            : 'pending_verification';
        $existing = $this->one($db, 'SELECT id, status FROM module_employee_directory WHERE email = ? AND brand_id = ? AND branch_id = ? AND module_key = ? LIMIT 1', 'ssss', array($email, $brandId, $branchId, $moduleKey));
        $hasGridColumn = $this->directoryHasGrid($db);
        if (!empty($existing['id'])) {
            if ((string) ($existing['status'] ?? '') === 'active') {
                return array('success' => false, 'message' => 'This employee is already active for the selected brand and branch.');
            }
            $sql = $hasGridColumn
                ? 'UPDATE module_employee_directory SET user_id = ?, grid_id = ?, display_name = ?, role_key = ?, status = ?, updated_at = NOW() WHERE id = ? AND brand_id = ? AND branch_id = ?'
                : 'UPDATE module_employee_directory SET user_id = ?, display_name = ?, role_key = ?, status = ?, updated_at = NOW() WHERE id = ? AND brand_id = ? AND branch_id = ?';
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                return array('success' => false, 'message' => 'The employee record could not be updated.');
            }
            $id = (int) $existing['id'];
            $storedUser = $userId > 0 ? $userId : 0;
            if ($hasGridColumn) {
                $this->bind($stmt, 'issssiss', array($storedUser, $storedGrid, $name, $roleKey, $status, $id, $brandId, $branchId));
            } else {
                $this->bind($stmt, 'isssiss', array($storedUser, $name, $roleKey, $status, $id, $brandId, $branchId));
            }
            $stmt->execute();
            $stmt->close();
            return array('success' => true, 'id' => $id, 'status' => $status, 'grid_id' => $storedGrid !== '' ? $storedGrid : null, 'message' => 'Pending employee updated. No module grant was created.');
        }
        $sql = $hasGridColumn
            ? 'INSERT INTO module_employee_directory (user_id, grid_id, email, display_name, brand_id, branch_id, module_key, role_key, status, email_sent, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)'
            : 'INSERT INTO module_employee_directory (user_id, email, display_name, brand_id, branch_id, module_key, role_key, status, email_sent, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?)';
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return array('success' => false, 'message' => 'The employee record could not be saved.');
        }
        $storedUser = $userId > 0 ? $userId : 0;
        if ($hasGridColumn) {
            $this->bind($stmt, 'issssssssi', array($storedUser, $storedGrid, $email, $name, $brandId, $branchId, $moduleKey, $roleKey, $status, $actorUserId));
        } else {
            $this->bind($stmt, 'isssssssi', array($storedUser, $email, $name, $brandId, $branchId, $moduleKey, $roleKey, $status, $actorUserId));
        }
        $stmt->execute();
        $id = (int) $stmt->insert_id;
        $stmt->close();
        return array('success' => true, 'id' => $id, 'status' => $status, 'grid_id' => $storedGrid !== '' ? $storedGrid : null, 'message' => 'Employee saved as pending. Module access is not active.');
    }

    /**
     * @param int $actorUserId
     * @param string $appId
     * @param int $directoryId
     * @param object|null $mailer
     * @return array
     */
    public function invite($actorUserId, $appId, $directoryId, $mailer = null)
    {
        $moduleKey = $this->moduleKey($appId);
        $db = $this->dbFor($moduleKey);
        $row = $db ? $this->one($db, 'SELECT * FROM module_employee_directory WHERE id = ? AND module_key = ? LIMIT 1', 'is', array((int) $directoryId, $moduleKey)) : array();
        if (empty($row['id'])) {
            return array('success' => false, 'email_sent' => false, 'message' => 'Employee record was not found.');
        }
        $gate = $this->actorMayManage($actorUserId, (string) $row['brand_id'], (string) $row['branch_id'], $moduleKey);
        if (empty($gate['allowed'])) {
            return $gate;
        }
        if ((string) ($row['status'] ?? '') === 'active') {
            return array('success' => false, 'email_sent' => false, 'message' => 'This employee is already active.');
        }
        $token = bin2hex(random_bytes(16));
        $hash = hash('sha256', $token);
        $expires = date('Y-m-d H:i:s', time() + (7 * 86400));
        $stamp = $db->prepare('UPDATE module_employee_directory SET invitation_token_hash = ?, invitation_expires_at = ?, email_sent = 0 WHERE id = ?');
        if ($stamp) {
            $id = (int) $row['id'];
            $this->bind($stamp, 'ssi', array($hash, $expires, $id));
            $stamp->execute();
            $stamp->close();
        }
        $mailer = $mailer ?: new FinanceInvitationMailService();
        $sent = $mailer->send(
            0,
            (string) $row['email'],
            'You are invited to join ' . $moduleKey,
            '<p>Hello ' . htmlspecialchars((string) $row['display_name'], ENT_QUOTES, 'UTF-8') . ',</p><p>Your invitation code is ' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '.</p><p>It expires on ' . htmlspecialchars($expires, ENT_QUOTES, 'UTF-8') . '.</p>',
            'Invitation code ' . $token . ' expires ' . $expires
        );
        if (empty($sent['success'])) {
            return array(
                'success' => false,
                'email_sent' => false,
                'message' => (string) ($sent['message'] ?? 'Invitation email was not sent.'),
            );
        }
        $mark = $db->prepare('UPDATE module_employee_directory SET email_sent = 1, status = ? WHERE id = ? AND email_sent = 0');
        if ($mark) {
            $status = 'invitation_sent';
            $id = (int) $row['id'];
            $this->bind($mark, 'si', array($status, $id));
            $mark->execute();
            $mark->close();
        }
        return array('success' => true, 'email_sent' => true, 'message' => 'Invitation email was sent.');
    }

    /**
     * @param int $actorUserId
     * @param string $appId
     * @param int $directoryId
     * @return array
     */
    public function activate($actorUserId, $appId, $directoryId)
    {
        $moduleKey = $this->moduleKey($appId);
        $db = $this->dbFor($moduleKey);
        $row = $db ? $this->one($db, 'SELECT * FROM module_employee_directory WHERE id = ? AND module_key = ? LIMIT 1', 'is', array((int) $directoryId, $moduleKey)) : array();
        if (empty($row['id'])) {
            return array('success' => false, 'message' => 'Employee record was not found.');
        }
        $brandId = (string) $row['brand_id'];
        $branchId = (string) $row['branch_id'];
        $gate = $this->actorMayManage($actorUserId, $brandId, $branchId, $moduleKey);
        if (empty($gate['allowed'])) {
            return $gate;
        }
        if ((string) ($row['status'] ?? '') === 'active') {
            return array('success' => true, 'message' => 'Employee is already active.', 'status' => 'active');
        }
        $user = (new FactorUserModel())->findByEmail((string) $row['email']);
        $userId = (int) ($user['id'] ?? 0);
        $usable = $userId > 0 && strtolower((string) ($user['status'] ?? '')) === 'active' && (int) ($user['disable_login'] ?? 0) === 0 && (int) ($user['deleted'] ?? 0) === 0;
        if (!$usable) {
            return array('success' => false, 'message' => 'Factor has not verified this person yet. The employee stays pending.');
        }
        $roleKey = $this->safeRole((string) ($row['role_key'] ?? 'employee'));
        if ($roleKey === 'owner' && !(new FactorOwnershipService())->isCurrentOwner($userId, $brandId)) {
            return array('success' => false, 'message' => 'This person is not the current brand owner, so the owner role was not granted.');
        }
        $level = $roleKey === 'owner' ? 'owner' : ($roleKey === 'admin' ? 'admin' : ($roleKey === 'viewer' ? 'viewer' : 'operator'));
        $grant = $this->grantModuleEligibility($actorUserId, $userId, $brandId, $branchId, $moduleKey, $level);
        if (empty($grant['success'])) {
            return array('success' => false, 'message' => (string) ($grant['message'] ?? 'Factor did not store the module grant. The employee was not activated.'));
        }
        $gridId = FactorGridIdentity::clean($user['grid_id'] ?? '');
        $hasGridColumn = $this->directoryHasGrid($db);
        $stmt = $hasGridColumn
            ? $db->prepare('UPDATE module_employee_directory SET user_id = ?, grid_id = ?, status = ?, invitation_token_hash = NULL, updated_at = NOW() WHERE id = ? AND status <> ?')
            : $db->prepare('UPDATE module_employee_directory SET user_id = ?, status = ?, invitation_token_hash = NULL, updated_at = NOW() WHERE id = ? AND status <> ?');
        if ($stmt) {
            $status = 'active';
            $id = (int) $row['id'];
            if ($hasGridColumn) {
                $this->bind($stmt, 'issis', array($userId, $gridId, $status, $id, $status));
            } else {
                $this->bind($stmt, 'isis', array($userId, $status, $id, $status));
            }
            $stmt->execute();
            $stmt->close();
        }
        $this->linkLocalRole($moduleKey, $userId, $brandId, $branchId, $roleKey);
        (new ModuleGridIdSync())->rememberLinked($moduleKey, $userId, $brandId);
        $gridId = FactorGridIdentity::clean($user['grid_id'] ?? '');
        return array('success' => true, 'status' => 'active', 'user_id' => $userId, 'grid_id' => $gridId, 'message' => 'Factor grant stored and the local employee is active.');
    }

    /**
     * @param int $actorUserId
     * @param string $appId
     * @param string $brandId
     * @return array
     */
    public function syncGrid($actorUserId, $appId, $brandId, $branchId = '')
    {
        $moduleKey = $this->moduleKey($appId);
        $brandId = strtoupper(trim((string) $brandId));
        if ($moduleKey === '' || $brandId === '') {
            return array('success' => false, 'message' => 'Open this module from the app list so the brand is selected.');
        }
        $gate = $this->actorMayManage($actorUserId, $brandId, (string) $branchId, $moduleKey);
        if (empty($gate['allowed']) && !(new FactorOwnershipService())->isCurrentOwner((int) $actorUserId, $brandId)) {
            return array('success' => false, 'message' => 'Only the brand owner or a module admin can sync GRID IDs.');
        }
        return (new ModuleGridIdSync())->syncModule($moduleKey, $brandId);
    }

    /**
     * @param int $actorUserId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    protected function actorMayManage($actorUserId, $brandId, $branchId, $moduleKey)
    {
        $actorUserId = (int) $actorUserId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        if ($actorUserId <= 0 || $brandId === '') {
            return array('success' => false, 'allowed' => false, 'message' => 'Acting administrator is required.');
        }
        $auth = new FactorAuthorizationService();
        if ($auth->isBrandOwner($actorUserId, $brandId) || $auth->isControlCenterSuperAdmin($actorUserId)) {
            return array('allowed' => true);
        }
        if ($moduleKey === '' || $branchId === '') {
            return array('success' => false, 'allowed' => false, 'message' => 'Only the current brand owner can do this.');
        }
        if ($moduleKey === 'finance' && $auth->actorMayManageFinanceAccess($actorUserId, $brandId, $branchId, array(
            'finance_admin_local' => true,
        ))) {
            return array('allowed' => true);
        }
        if ($moduleKey === 'sales_crm' && $auth->actorMayManageSalesCrmAccess($actorUserId, $brandId, $branchId, array(
            'sales_crm_admin_local' => true,
        ))) {
            return array('allowed' => true);
        }
        // Procurement / Asset / DMS keep prior UMA admin check until those modules move to Mutator.
        $check = (new FactorModuleAccessService())->check($actorUserId, $brandId, $branchId, $moduleKey);
        $level = strtolower((string) ($check['access']['access_level'] ?? ''));
        if (!empty($check['allowed']) && in_array($level, array('owner', 'admin'), true)) {
            return array('allowed' => true);
        }
        return array('success' => false, 'allowed' => false, 'message' => 'Only the current brand owner or a module admin can manage employees.');
    }

    /**
     * Finance and Sales/CRM use Mutator eligibility (same as HRMS). Other modules keep legacy grant.
     *
     * @param int $actorUserId
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @param string $level
     * @return array
     */
    protected function grantModuleEligibility($actorUserId, $userId, $brandId, $branchId, $moduleKey, $level)
    {
        $moduleKey = strtolower(trim((string) $moduleKey));
        unset($level);
        $auth = new FactorAuthorizationService();
        $isOwner = $auth->isBrandOwner($actorUserId, $brandId) || $auth->isControlCenterSuperAdmin($actorUserId);
        $result = (new FactorModuleUserOnboardingService())->addToModule(
            $actorUserId,
            $userId,
            $brandId,
            $branchId,
            $moduleKey,
            array(
                'module_admin_local' => !$isOwner,
                'finance_admin_local' => $moduleKey === 'finance' && !$isOwner,
                'sales_crm_admin_local' => $moduleKey === 'sales_crm' && !$isOwner,
                'hrms_admin_local' => $moduleKey === 'hrms' && !$isOwner,
                'inventory_admin_local' => $moduleKey === 'inventory' && !$isOwner,
            )
        );
        return array(
            'success' => !empty($result['ok']),
            'message' => (string) ($result['message'] ?? ''),
            'reason_code' => (string) ($result['reason_code'] ?? ''),
        );
    }

    /**
     * @param string $roleKey
     * @return string
     */
    protected function safeRole($roleKey)
    {
        $roleKey = strtolower(trim((string) $roleKey));
        $roleKey = preg_replace('/[^a-z0-9_]/', '', $roleKey);
        if (in_array($roleKey, array('erp_owner', 'brand_owner', 'module_owner'), true)) {
            return 'owner';
        }
        if ($roleKey === '' || $roleKey === 'owner') {
            return $roleKey === 'owner' ? 'owner' : 'employee';
        }
        return substr($roleKey, 0, 80);
    }

    /**
     * @param string $moduleKey
     * @return mysqli|null
     */
    protected function dbFor($moduleKey)
    {
        if ($moduleKey === 'finance') {
            return Finance_Database::connect();
        }
        if ($moduleKey === 'sales_crm') {
            return Sales_Database::connect();
        }
        if ($moduleKey === 'documents') {
            return DmsDatabase::connect();
        }
        if ($moduleKey === 'procurement') {
            return Procurement_Native_Database::connect();
        }
        if ($moduleKey === 'asset_management') {
            $cfg = Finance_Database::settings();
            $db = @new mysqli($cfg['hostname'], $cfg['username'], $cfg['password'], 'amserp_db', (int) $cfg['port']);
            if ($db->connect_errno) {
                return null;
            }
            $db->set_charset('utf8mb4');
            return $db;
        }
        return null;
    }

    /**
     * @param mysqli $db
     * @return void
     */
    protected function ensureTable($db)
    {
        $db->query(
            'CREATE TABLE IF NOT EXISTS module_employee_directory (
              id bigint unsigned NOT NULL AUTO_INCREMENT,
              user_id bigint unsigned NOT NULL DEFAULT 0,
              grid_id varchar(20) DEFAULT NULL,
              email varchar(190) NOT NULL,
              display_name varchar(180) NOT NULL,
              brand_id varchar(80) NOT NULL,
              branch_id varchar(60) NOT NULL,
              module_key varchar(80) NOT NULL,
              role_key varchar(80) NOT NULL,
              status varchar(40) NOT NULL DEFAULT \'pending_verification\',
              invitation_token_hash char(64) DEFAULT NULL,
              invitation_expires_at datetime DEFAULT NULL,
              email_sent tinyint(1) NOT NULL DEFAULT 0,
              created_by_user_id bigint unsigned NOT NULL DEFAULT 0,
              created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (id),
              UNIQUE KEY uk_module_employee_scope (email, brand_id, branch_id, module_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $this->ensureGridColumn($db);
    }

    /**
     * @param mysqli $db
     * @return void
     */
    protected function ensureGridColumn($db)
    {
        $check = $db->query("SHOW COLUMNS FROM module_employee_directory LIKE 'grid_id'");
        if ($check && $check->num_rows === 0) {
            $db->query('ALTER TABLE module_employee_directory ADD COLUMN grid_id varchar(20) DEFAULT NULL AFTER user_id, ADD INDEX idx_module_employee_grid (grid_id)');
        }
        if ($check) {
            $check->free();
        }
    }

    /**
     * @param mysqli $db
     * @return bool
     */
    protected function directoryHasGrid($db)
    {
        $check = $db->query("SHOW COLUMNS FROM module_employee_directory LIKE 'grid_id'");
        $has = $check && $check->num_rows > 0;
        if ($check) {
            $check->free();
        }
        return (bool) $has;
    }

    /**
     * @param string $moduleKey
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $roleKey
     * @return void
     */
    protected function linkLocalRole($moduleKey, $userId, $brandId, $branchId, $roleKey)
    {
        if ($roleKey === 'owner') {
            (new FactorLocalOwnerSync())->apply($userId, $brandId, $branchId, $moduleKey);
            return;
        }
        if ($moduleKey === 'finance') {
            $db = Finance_Database::connect();
            $existing = $this->one($db, 'SELECT id FROM finance_users WHERE user_id = ? AND brand_id = ? AND branch_id = ? ORDER BY id ASC LIMIT 1', 'iss', array($userId, $brandId, $branchId));
            if (!empty($existing['id'])) {
                $stmt = $db->prepare('UPDATE finance_users SET role = ?, status = ?, can_login = 1 WHERE id = ? AND user_id = ? AND brand_id = ? AND branch_id = ? AND role <> ?');
                if ($stmt) {
                    $status = 'active';
                    $id = (int) $existing['id'];
                    $owner = 'owner';
                    $this->bind($stmt, 'ssiisss', array($roleKey, $status, $id, $userId, $brandId, $branchId, $owner));
                    $stmt->execute();
                    $stmt->close();
                }
            }
            return;
        }
        if ($moduleKey === 'sales_crm') {
            $db = Sales_Database::connect();
            $existing = $this->one($db, 'SELECT id FROM sales_user_roles WHERE user_id = ? AND brand_id = ? AND branch_id = ? LIMIT 1', 'iss', array($userId, $brandId, $branchId));
            if (!empty($existing['id'])) {
                $stmt = $db->prepare('UPDATE sales_user_roles SET role_key = ?, status = ? WHERE id = ? AND role_key <> ?');
                if ($stmt) {
                    $status = 'active';
                    $id = (int) $existing['id'];
                    $owner = 'owner';
                    $this->bind($stmt, 'ssis', array($roleKey, $status, $id, $owner));
                    $stmt->execute();
                    $stmt->close();
                }
            }
            return;
        }
        if ($moduleKey === 'documents') {
            $db = DmsDatabase::connect();
            $stmt = $db->prepare('UPDATE dms_users SET role_key = ? WHERE factor_user_id = ? AND brand_id = ? AND branch_id = ? AND role_key <> ?');
            if ($stmt) {
                $owner = 'owner';
                $this->bind($stmt, 'sisss', array($roleKey, $userId, $brandId, $branchId, $owner));
                $stmt->execute();
                $stmt->close();
            }
            return;
        }
        $table = $moduleKey === 'procurement' ? 'procurement_users' : 'amserp_users';
        $db = $this->dbFor($moduleKey);
        if (!$db) {
            return;
        }
        $existing = $this->one($db, 'SELECT id FROM `' . $table . '` WHERE user_id = ? AND brand_id = ? AND branch_id = ? LIMIT 1', 'iss', array($userId, $brandId, $branchId));
        if (!empty($existing['id'])) {
            $stmt = $db->prepare('UPDATE `' . $table . '` SET role_key = ?, status = ? WHERE id = ? AND role_key <> ?');
            if ($stmt) {
                $status = 'active';
                $id = (int) $existing['id'];
                $owner = 'owner';
                $this->bind($stmt, 'ssis', array($roleKey, $status, $id, $owner));
                $stmt->execute();
                $stmt->close();
            }
            return;
        }
        $stmt = $db->prepare('INSERT INTO `' . $table . '` (user_id, brand_id, branch_id, role_key, status) VALUES (?, ?, ?, ?, ?)');
        if ($stmt) {
            $status = 'active';
            $this->bind($stmt, 'issss', array($userId, $brandId, $branchId, $roleKey, $status));
            $stmt->execute();
            $stmt->close();
        }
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
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return is_array($row) ? $row : array();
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
}
