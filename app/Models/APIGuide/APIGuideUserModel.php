<?php

namespace App\Models\APIGuide;

/**
 * API Guide local user/profile model.
 *
 * IMPORTANT:
 * - This table is NOT an authentication source.
 * - E-Factor Security_Controller session remains authoritative for login.
 * - ag_users stores API Guide-local profile/role metadata only.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideUserModel extends APIGuideBaseModel
{
    public function findByEfactorUserId($efactorUserId)
    {
        $efactorUserId = (int) $efactorUserId;

        if ($efactorUserId <= 0) {
            return array();
        }

        $row = $this->db->table('ag_users')
            ->where('efactor_user_id', $efactorUserId)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    /**
     * Create or update only the currently authenticated E-Factor user.
     *
     * Existing Administrator and Developer roles stay as stored.
     * A new account is a Customer until an Administrator assigns another role.
     * Company fields are written only after a live authorized membership.
     */
    public function syncLoggedInUser($efactorUserId, array $profile)
    {
        $efactorUserId = (int) $efactorUserId;

        if ($efactorUserId <= 0) {
            return array();
        }

        $this->ensureProfileTable();

        $existing = $this->findByEfactorUserId($efactorUserId);
        $role = !empty($existing['role'])
            ? strtolower((string) $existing['role'])
            : 'customer';

        if (!in_array($role, array('customer', 'developer', 'admin'), true)) {
            $role = 'customer';
        }

        $now = date('Y-m-d H:i:s');

        $row = array(
            'identity_source' => 'efactor',
            'first_name' => $this->nullableText($profile['first_name'] ?? null),
            'last_name' => $this->nullableText($profile['last_name'] ?? null),
            'display_name' => $this->displayName($profile),
            'email' => $this->nullableText($profile['email'] ?? null),
            'mobile' => $this->nullableText($profile['mobile'] ?? null),
            'profile_photo_path' => $this->nullableText($profile['profile_photo_path'] ?? null),
            'role' => $role,
            'last_seen_at' => $now,
            'updated_at' => $now,
        );

        if (!empty($profile['persist_company'])) {
            $row['brand_id'] = trim((string) ($profile['brand_id'] ?? ''));
            $row['branch_id'] = trim((string) ($profile['branch_id'] ?? ''));
        }

        if (!empty($existing)) {
            $existingId = (int) ($existing['id'] ?? 0);
            $team = new APIGuideCustomerTeamModel();
            if ($existingId > 0 && $team->tablesReady() && !empty($team->findByChildUserId($existingId))) {
                $this->db->table('ag_users')
                    ->where('id', $existingId)
                    ->update(array(
                        'last_seen_at' => $now,
                        'updated_at' => $now,
                    ));

                return $this->findById($existingId);
            }

            $this->db->table('ag_users')
                ->where('id', $existingId)
                ->update($row);

            return $this->findByEfactorUserId($efactorUserId);
        }

        $row['efactor_user_id'] = $efactorUserId;
        $row['status'] = 'active';
        $row['created_at'] = $now;

        $this->db->table('ag_users')->insert($row);

        return $this->findByEfactorUserId($efactorUserId);
    }

    /**
     * Create ag_users when the API Guide database has no profile table yet,
     * and widen brand/branch columns so Factor BR…/BH… ids can be stored.
     *
     * @return void
     */
    public function ensureProfileTable()
    {
        if (!method_exists($this->db, 'tableExists') || !$this->db->tableExists('ag_users')) {
            $this->db->query(
                "CREATE TABLE IF NOT EXISTS ag_users (
                    id bigint unsigned NOT NULL AUTO_INCREMENT,
                    efactor_user_id bigint unsigned DEFAULT NULL,
                    brand_id varchar(80) DEFAULT NULL,
                    branch_id varchar(80) DEFAULT NULL,
                    identity_source varchar(30) NOT NULL DEFAULT 'efactor',
                    first_name varchar(100) DEFAULT NULL,
                    last_name varchar(100) DEFAULT NULL,
                    display_name varchar(150) NOT NULL,
                    email varchar(150) DEFAULT NULL,
                    mobile varchar(30) DEFAULT NULL,
                    profile_photo_path varchar(500) DEFAULT NULL,
                    role enum('customer','developer','admin') NOT NULL DEFAULT 'customer',
                    developer_role_key varchar(60) DEFAULT NULL,
                    status enum('active','inactive') NOT NULL DEFAULT 'active',
                    software_access_status enum('active','inactive') NOT NULL DEFAULT 'active',
                    last_seen_at datetime DEFAULT NULL,
                    created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_ag_users_efactor_user (efactor_user_id),
                    KEY idx_ag_users_role_status (role, status),
                    KEY idx_ag_users_brand (brand_id, status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            return;
        }

        $this->widenOrganizationColumn('brand_id');
        $this->widenOrganizationColumn('branch_id');
        if (method_exists($this->db, 'fieldExists') && !$this->db->fieldExists('developer_role_key', 'ag_users')) {
            $this->db->query('ALTER TABLE ag_users ADD COLUMN developer_role_key varchar(60) DEFAULT NULL');
        }
        if (method_exists($this->db, 'fieldExists') && !$this->db->fieldExists('software_access_status', 'ag_users')) {
            $this->db->query("ALTER TABLE ag_users ADD COLUMN software_access_status enum('active','inactive') NOT NULL DEFAULT 'active'");
        }
    }

    /**
     * @param string $column
     * @return void
     */
    protected function widenOrganizationColumn($column)
    {
        $column = $column === 'branch_id' ? 'branch_id' : 'brand_id';
        $row = $this->db->query('SHOW COLUMNS FROM ag_users LIKE ' . $this->db->escape($column))->getRowArray();
        $type = strtolower((string) ($row['Type'] ?? ''));
        if ($type === '' || strpos($type, 'char') !== false) {
            return;
        }
        $this->db->query('ALTER TABLE ag_users MODIFY COLUMN ' . $column . ' varchar(80) DEFAULT NULL');
    }

    public function findById($id)
    {
        $id = (int) $id;

        if ($id <= 0) {
            return array();
        }

        $row = $this->db->table('ag_users')
            ->where('id', $id)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    /**
     * Find an existing API Guide user by exact email (duplicate protection).
     */
    public function findByEmail($email)
    {
        $email = trim((string) $email);

        if ($email === '') {
            return array();
        }

        $row = $this->db->table('ag_users')
            ->where('email', $email)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    /**
     * Create a Customer API Guide profile for an existing E-Factor user.
     * Does not store passwords. Role is always customer; status always active.
     *
     * ag_users.brand_id / branch_id store Factor alphanumeric organization IDs
     * (e.g. BR26… / BH26…). Numeric-only values are rejected.
     */
    public function createCustomer(array $profile)
    {
        $efactorUserId = (int) ($profile['efactor_user_id'] ?? 0);
        $brandId = strtoupper(trim((string) ($profile['brand_id'] ?? '')));
        $branchStorageId = trim((string) ($profile['branch_id'] ?? ''));

        if (
            $efactorUserId <= 0 ||
            $brandId === '' ||
            preg_match('/^\d+$/', $brandId) ||
            ($branchStorageId !== '' && preg_match('/^\d+$/', $branchStorageId))
        ) {
            return array();
        }

        $now = date('Y-m-d H:i:s');
        $row = array(
            'efactor_user_id' => $efactorUserId,
            'brand_id' => $brandId,
            'branch_id' => $branchStorageId,
            'identity_source' => 'efactor',
            'first_name' => $this->nullableText($profile['first_name'] ?? null),
            'last_name' => $this->nullableText($profile['last_name'] ?? null),
            'display_name' => $this->displayName($profile),
            'email' => $this->nullableText($profile['email'] ?? null),
            'mobile' => $this->nullableText($profile['mobile'] ?? null),
            'profile_photo_path' => $this->nullableText($profile['profile_photo_path'] ?? null),
            'role' => 'customer',
            'status' => 'active',
            'last_seen_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        );

        $this->db->table('ag_users')->insert($row);

        return $this->findByEfactorUserId($efactorUserId);
    }

    /**
     * Soft-deactivate an API Guide Customer (status = inactive). Never deletes.
     */
    public function deactivateCustomer($id)
    {
        $id = (int) $id;

        if ($id <= 0) {
            return false;
        }

        $row = $this->findById($id);

        if (
            empty($row) ||
            strtolower((string) ($row['role'] ?? '')) !== 'customer' ||
            (int) ($row['efactor_user_id'] ?? 0) === 177
        ) {
            return false;
        }

        return (bool) $this->db->table('ag_users')
            ->where('id', $id)
            ->where('role', 'customer')
            ->update(array(
                'status' => 'inactive',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    /**
     * Reactivate an inactive API Guide Customer. Optionally refresh branch/brand.
     */
    public function reactivateCustomer($id, array $profile = array())
    {
        $id = (int) $id;

        if ($id <= 0) {
            return array();
        }

        $row = $this->findById($id);

        if (
            empty($row) ||
            strtolower((string) ($row['role'] ?? '')) !== 'customer' ||
            (int) ($row['efactor_user_id'] ?? 0) === 177
        ) {
            return array();
        }

        $update = array(
            'status' => 'active',
            'role' => 'customer',
            'updated_at' => date('Y-m-d H:i:s'),
        );

        if (isset($profile['brand_id'])) {
            $brandId = strtoupper(trim((string) $profile['brand_id']));
            if ($brandId !== '' && !preg_match('/^\d+$/', $brandId)) {
                $update['brand_id'] = $brandId;
            }
        }

        if (isset($profile['branch_id'])) {
            $branchId = trim((string) $profile['branch_id']);
            if ($branchId !== '' && !preg_match('/^\d+$/', $branchId)) {
                $update['branch_id'] = $branchId;
            }
        }

        $ok = (bool) $this->db->table('ag_users')
            ->where('id', $id)
            ->where('role', 'customer')
            ->update($update);

        return $ok ? $this->findById($id) : array();
    }

    public function permissionTableReady()
    {
        return method_exists($this->db, 'tableExists')
            ? (bool) $this->db->tableExists('ag_user_permissions')
            : true;
    }

    public function developerRoleColumnReady()
    {
        if (!method_exists($this->db, 'fieldExists')) {
            return true;
        }

        return (bool) $this->db->fieldExists('developer_role_key', 'ag_users');
    }

    /**
     * Junior software-management gate (separate from account status).
     */
    public function softwareAccessStatusColumnReady()
    {
        if (!method_exists($this->db, 'fieldExists')) {
            return true;
        }

        return (bool) $this->db->fieldExists('software_access_status', 'ag_users');
    }

    /**
     * @param int    $id
     * @param string $status active|inactive
     * @return bool
     */
    public function setSoftwareAccessStatus($id, $status)
    {
        $id = (int) $id;
        $status = strtolower(trim((string) $status));

        if (
            $id <= 0
            || !in_array($status, array('active', 'inactive'), true)
            || !$this->softwareAccessStatusColumnReady()
        ) {
            return false;
        }

        $row = $this->findById($id);
        if (empty($row) || (int) ($row['efactor_user_id'] ?? 0) === 177) {
            return false;
        }

        return (bool) $this->db->table('ag_users')
            ->where('id', $id)
            ->update(array(
                'software_access_status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    /**
     * Assign Admin / Lead Developer / Junior Developer / Customer in one write.
     *
     * @param int    $id
     * @param string $assignRole
     * @return bool
     */
    public function assignGuideRole($id, $assignRole)
    {
        $id = (int) $id;
        $assignRole = strtolower(trim((string) $assignRole));

        $map = array(
            'admin' => array('role' => 'admin', 'developer_role_key' => null),
            'customer' => array('role' => 'customer', 'developer_role_key' => null),
            'lead_developer' => array('role' => 'developer', 'developer_role_key' => 'lead_developer'),
            'junior_developer' => array('role' => 'developer', 'developer_role_key' => 'junior_developer'),
        );

        if ($id <= 0 || !isset($map[$assignRole])) {
            return false;
        }

        $row = $this->findById($id);
        if (empty($row)) {
            return false;
        }

        if ((int) ($row['efactor_user_id'] ?? 0) === 177) {
            $assignRole = 'admin';
        }

        $payload = array(
            'role' => $map[$assignRole]['role'],
            'updated_at' => date('Y-m-d H:i:s'),
        );

        if ($this->developerRoleColumnReady()) {
            $payload['developer_role_key'] = $map[$assignRole]['developer_role_key'];
        }

        return (bool) $this->db->table('ag_users')
            ->where('id', $id)
            ->update($payload);
    }

    /**
     * Assign or clear a Developer sub-role key. Only valid for role=developer.
     * Pass empty string / null to clear (Not Assigned / legacy defaults).
     *
     * @param int         $id
     * @param string|null $developerRoleKey
     * @return bool
     */
    public function setDeveloperRoleKey($id, $developerRoleKey)
    {
        $id = (int) $id;

        if ($id <= 0 || !$this->developerRoleColumnReady()) {
            return false;
        }

        $row = $this->findById($id);

        if (
            empty($row) ||
            strtolower((string) ($row['role'] ?? '')) !== 'developer' ||
            (int) ($row['efactor_user_id'] ?? 0) === 177
        ) {
            return false;
        }

        $key = strtolower(trim((string) $developerRoleKey));

        return (bool) $this->db->table('ag_users')
            ->where('id', $id)
            ->where('role', 'developer')
            ->update(array(
                'developer_role_key' => $key !== '' ? $key : null,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    /**
     * Soft-deactivate a Developer (status = inactive). Never deletes.
     *
     * @param int $id
     * @return bool
     */
    public function deactivateDeveloper($id)
    {
        $id = (int) $id;

        if ($id <= 0) {
            return false;
        }

        $row = $this->findById($id);

        if (
            empty($row) ||
            strtolower((string) ($row['role'] ?? '')) !== 'developer' ||
            (int) ($row['efactor_user_id'] ?? 0) === 177
        ) {
            return false;
        }

        return (bool) $this->db->table('ag_users')
            ->where('id', $id)
            ->where('role', 'developer')
            ->update(array(
                'status' => 'inactive',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    /**
     * Reactivate an inactive Developer. Preserves developer_role_key and overrides.
     *
     * @param int $id
     * @return array
     */
    public function reactivateDeveloper($id)
    {
        $id = (int) $id;

        if ($id <= 0) {
            return array();
        }

        $row = $this->findById($id);

        if (
            empty($row) ||
            strtolower((string) ($row['role'] ?? '')) !== 'developer' ||
            (int) ($row['efactor_user_id'] ?? 0) === 177
        ) {
            return array();
        }

        $ok = (bool) $this->db->table('ag_users')
            ->where('id', $id)
            ->where('role', 'developer')
            ->update(array(
                'status' => 'active',
                'role' => 'developer',
                'updated_at' => date('Y-m-d H:i:s'),
            ));

        return $ok ? $this->findById($id) : array();
    }

    /**
     * Return explicit API Guide permission overrides for one local user.
     * Missing rows mean "use the role default".
     */
    public function getPermissionOverrides($userId)
    {
        $userId = (int) $userId;

        if ($userId <= 0 || !$this->permissionTableReady()) {
            return array();
        }

        $rows = $this->db->table('ag_user_permissions')
            ->where('user_id', $userId)
            ->get()
            ->getResultArray();

        $map = array();

        foreach ($rows as $row) {
            $key = trim((string) ($row['permission_key'] ?? ''));
            if ($key !== '') {
                $map[$key] = !empty($row['allowed']);
            }
        }

        return $map;
    }

    /**
     * Replace one user's permission overrides.
     * allowed = 1 enables; allowed = 0 disables for that user only.
     * Missing keys fall back to the role default.
     */
    public function replacePermissionOverrides($userId, array $permissionMap)
    {
        $userId = (int) $userId;

        if ($userId <= 0 || !$this->permissionTableReady()) {
            return false;
        }

        $this->db->transStart();

        $this->db->table('ag_user_permissions')
            ->where('user_id', $userId)
            ->delete();

        $now = date('Y-m-d H:i:s');

        foreach ($permissionMap as $key => $allowed) {
            $key = trim((string) $key);
            if ($key === '' || $key === 'use_preview') {
                continue;
            }

            $this->db->table('ag_user_permissions')->insert(array(
                'user_id' => $userId,
                'permission_key' => $key,
                'allowed' => !empty($allowed) ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }

        $this->db->transComplete();

        return $this->db->transStatus();
    }

    public function clearPermissionOverrides($userId)
    {
        $userId = (int) $userId;

        if ($userId <= 0 || !$this->permissionTableReady()) {
            return false;
        }

        return (bool) $this->db->table('ag_user_permissions')
            ->where('user_id', $userId)
            ->delete();
    }

    public function allUsers()
    {
        return $this->db->table('ag_users')
            ->orderBy('display_name', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function updateRole($id, $role)
    {
        $id = (int) $id;
        $role = strtolower(trim((string) $role));

        if ($id <= 0 || !in_array($role, array('customer', 'developer', 'admin'), true)) {
            return false;
        }

        $row = $this->db->table('ag_users')->where('id', $id)->get(1)->getRowArray();
        if (!is_array($row) || empty($row)) {
            return false;
        }

        // Praful / E-Factor user 177 must always remain Admin.
        if ((int) ($row['efactor_user_id'] ?? 0) === 177) {
            $role = 'admin';
        }

        return (bool) $this->db->table('ag_users')
            ->where('id', $id)
            ->update(array(
                'role' => $role,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    protected function displayName(array $profile)
    {
        $name = trim((string) ($profile['display_name'] ?? ''));

        if ($name !== '') {
            return $name;
        }

        $name = trim(
            (string) ($profile['first_name'] ?? '') . ' ' .
            (string) ($profile['last_name'] ?? '')
        );

        return $name !== '' ? $name : 'E-Factor User';
    }

    protected function nullableText($value)
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }
}
