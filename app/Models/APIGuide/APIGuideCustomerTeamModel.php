<?php

namespace App\Models\APIGuide;

/**
 * API Guide-only customer team identities.
 *
 * These rows are not E-Factor ERP users. Passwords and invite tokens
 * stay in ag_customer_team_auth. Tokens are stored as SHA-256 hashes.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideCustomerTeamModel extends APIGuideBaseModel
{
    public function tablesReady()
    {
        return $this->db->tableExists('ag_customer_team_members')
            && $this->db->tableExists('ag_customer_team_software')
            && $this->db->tableExists('ag_customer_team_auth');
    }

    public function findByChildUserId($childUserId)
    {
        $childUserId = (int) $childUserId;

        if ($childUserId <= 0 || !$this->tablesReady()) {
            return array();
        }

        $row = $this->db->table('ag_customer_team_members')
            ->where('child_ag_user_id', $childUserId)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function findMemberById($memberId)
    {
        $memberId = (int) $memberId;
        if ($memberId <= 0 || !$this->tablesReady()) {
            return array();
        }

        $row = $this->db->table('ag_customer_team_members')
            ->where('id', $memberId)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function findMemberForCompany($memberId, $companyUserId, $brandId)
    {
        $memberId = (int) $memberId;
        $companyUserId = (int) $companyUserId;
        $brandId = trim((string) $brandId);

        if ($memberId <= 0 || $companyUserId <= 0 || $brandId === '' || !$this->tablesReady()) {
            return array();
        }

        $row = $this->db->table('ag_customer_team_members')
            ->where('id', $memberId)
            ->where('company_ag_user_id', $companyUserId)
            ->where('brand_id', $brandId)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function listForCompany($companyUserId, $brandId)
    {
        $companyUserId = (int) $companyUserId;
        $brandId = trim((string) $brandId);

        if ($companyUserId <= 0 || $brandId === '' || !$this->tablesReady()) {
            return array();
        }

        $rows = $this->db->table('ag_customer_team_members m')
            ->select(
                'm.id, m.company_ag_user_id, m.child_ag_user_id, m.brand_id, m.branch_id, m.status, m.created_at, ' .
                'u.display_name, u.email, u.mobile, u.efactor_user_id, a.password_set_at, a.invite_expires_at, ' .
                'p.phone, p.department, p.designation, p.erp_user_id, p.identity_status, p.invitation_status, ' .
                'p.access_level, p.api_guide_role_id, p.first_login_at, p.last_login_at, p.pending_factor_user_id'
            )
            ->join('ag_users u', 'u.id = m.child_ag_user_id', 'inner')
            ->join('ag_customer_team_auth a', 'a.child_ag_user_id = m.child_ag_user_id', 'left')
            ->join('ag_customer_team_employee_profiles p', 'p.team_user_id = m.child_ag_user_id', 'left')
            ->where('m.company_ag_user_id', $companyUserId)
            ->where('m.brand_id', $brandId)
            ->orderBy('u.display_name', 'ASC')
            ->get()
            ->getResultArray();

        return is_array($rows) ? $rows : array();
    }

    /**
     * Every local employee row for this Customer Owner account.
     * Callers apply Factor brand and branch scope. Rows are not reassigned here.
     *
     * @param int $companyUserId
     * @return array
     */
    public function listOwnedRows($companyUserId)
    {
        $companyUserId = (int) $companyUserId;
        if ($companyUserId <= 0 || !$this->tablesReady()) {
            return array();
        }

        $rows = $this->db->table('ag_customer_team_members m')
            ->select(
                'm.id, m.company_ag_user_id, m.child_ag_user_id, m.brand_id, m.branch_id, m.status, m.created_at, ' .
                'u.display_name, u.email, u.efactor_user_id'
            )
            ->join('ag_users u', 'u.id = m.child_ag_user_id', 'inner')
            ->where('m.company_ag_user_id', $companyUserId)
            ->orderBy('m.id', 'ASC')
            ->get()
            ->getResultArray();

        return is_array($rows) ? $rows : array();
    }

    public function assignedModuleIds($teamMemberId)
    {
        $ids = array();
        foreach ($this->softwareAssignments($teamMemberId) as $row) {
            $id = (int) ($row['module_id'] ?? 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * Software rows with access_status (pending|active).
     *
     * @param int $teamMemberId
     * @return array<int, array{module_id:int,access_status:string}>
     */
    public function softwareAssignments($teamMemberId)
    {
        $teamMemberId = (int) $teamMemberId;
        $out = array();

        if ($teamMemberId <= 0 || !$this->tablesReady()) {
            return $out;
        }

        $builder = $this->db->table('ag_customer_team_software')
            ->where('team_member_id', $teamMemberId);
        if ($this->db->fieldExists('access_status', 'ag_customer_team_software')) {
            $builder->select('module_id, access_status');
        } else {
            $builder->select('module_id');
        }
        $rows = $builder->get()->getResultArray();

        foreach ($rows as $row) {
            $id = (int) ($row['module_id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $status = strtolower(trim((string) ($row['access_status'] ?? 'active')));
            if ($status !== 'pending') {
                $status = 'active';
            }
            $out[] = array(
                'module_id' => $id,
                'access_status' => $status,
            );
        }

        return $out;
    }

    public function findUserByEmail($email)
    {
        $email = strtolower(trim((string) $email));

        if ($email === '') {
            return array();
        }

        $row = $this->db->query(
            'SELECT * FROM ag_users WHERE LOWER(email) = ? LIMIT 1',
            array($email)
        )->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function findAuthByTokenHash($tokenHash)
    {
        $tokenHash = strtolower(trim((string) $tokenHash));

        if (!preg_match('/^[a-f0-9]{64}$/', $tokenHash) || !$this->tablesReady()) {
            return array();
        }

        $row = $this->db->table('ag_customer_team_auth')
            ->where('invite_token_hash', $tokenHash)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function findAuthByChildUserId($childUserId)
    {
        $childUserId = (int) $childUserId;

        if ($childUserId <= 0 || !$this->tablesReady()) {
            return array();
        }

        $row = $this->db->table('ag_customer_team_auth')
            ->where('child_ag_user_id', $childUserId)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    /**
     * @param array $userRow
     * @param array $memberRow
     * @param array $authRow
     * @param array $moduleIds
     * @return int child ag_users.id
     */
    public function insertInvite(array $userRow, array $memberRow, array $authRow, array $moduleIds)
    {
        $this->db->table('ag_users')->insert($userRow);
        $childId = (int) $this->db->insertID();

        if ($childId <= 0) {
            return 0;
        }

        $memberRow['child_ag_user_id'] = $childId;
        $this->db->table('ag_customer_team_members')->insert($memberRow);
        $memberId = (int) $this->db->insertID();

        if ($memberId <= 0) {
            return 0;
        }

        $authRow['child_ag_user_id'] = $childId;
        $this->db->table('ag_customer_team_auth')->insert($authRow);
        $this->replaceSoftware($memberId, $moduleIds);

        return $childId;
    }

    public function replaceSoftware($teamMemberId, array $moduleIds, $accessStatus = 'active')
    {
        $teamMemberId = (int) $teamMemberId;
        $accessStatus = strtolower(trim((string) $accessStatus));
        if ($accessStatus !== 'pending') {
            $accessStatus = 'active';
        }

        if ($teamMemberId <= 0) {
            return false;
        }

        $this->db->table('ag_customer_team_software')
            ->where('team_member_id', $teamMemberId)
            ->delete();

        $now = date('Y-m-d H:i:s');
        $seen = array();
        $hasStatus = $this->db->fieldExists('access_status', 'ag_customer_team_software');

        foreach ($moduleIds as $moduleId) {
            $moduleId = (int) $moduleId;

            if ($moduleId <= 0 || isset($seen[$moduleId])) {
                continue;
            }

            $seen[$moduleId] = true;
            $row = array(
                'team_member_id' => $teamMemberId,
                'module_id' => $moduleId,
                'created_at' => $now,
            );
            if ($hasStatus) {
                $row['access_status'] = $accessStatus;
            }
            $this->db->table('ag_customer_team_software')->insert($row);
        }

        $this->forgetEffectiveAccessCache();

        return true;
    }

    /**
     * Assignment changes must be visible on the employee's next request.
     * Subscriptions are not cached as the assignment list. This drops the
     * short Factor read cache so company entitlements are read again too.
     *
     * @return void
     */
    protected function forgetEffectiveAccessCache()
    {
        try {
            if (!class_exists('\Config\Services', false) && !class_exists('\Config\Services')) {
                return;
            }
            $session = \Config\Services::session();
            $session->remove('ag_factor_http_cache');
        } catch (\Throwable $e) {
            log_message('error', 'API Guide effective-access cache could not be cleared.');
        }
    }

    /**
     * Mark existing software rows active after confirmation / Factor grant.
     *
     * @param int $teamMemberId
     * @param array $moduleIds empty = all pending for member
     * @return bool
     */
    public function markSoftwareActive($teamMemberId, array $moduleIds = array())
    {
        $teamMemberId = (int) $teamMemberId;
        if ($teamMemberId <= 0 || !$this->db->fieldExists('access_status', 'ag_customer_team_software')) {
            return false;
        }

        $builder = $this->db->table('ag_customer_team_software')
            ->where('team_member_id', $teamMemberId)
            ->where('access_status', 'pending');
        if (!empty($moduleIds)) {
            $ids = array();
            foreach ($moduleIds as $moduleId) {
                $moduleId = (int) $moduleId;
                if ($moduleId > 0) {
                    $ids[] = $moduleId;
                }
            }
            if (empty($ids)) {
                return true;
            }
            $builder->whereIn('module_id', $ids);
        }

        return (bool) $builder->update(array('access_status' => 'active'));
    }

    public function setMemberStatus($memberId, $status)
    {
        $memberId = (int) $memberId;
        $status = strtolower(trim((string) $status));

        if ($memberId <= 0 || !in_array($status, array('active', 'inactive'), true)) {
            return false;
        }

        return (bool) $this->db->table('ag_customer_team_members')
            ->where('id', $memberId)
            ->update(array(
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    public function setUserStatus($userId, $status)
    {
        $userId = (int) $userId;
        $status = strtolower(trim((string) $status));

        if ($userId <= 0 || !in_array($status, array('active', 'inactive'), true)) {
            return false;
        }

        return (bool) $this->db->table('ag_users')
            ->where('id', $userId)
            ->update(array(
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    public function replaceInviteToken($childUserId, $tokenHash, $expiresAt)
    {
        $childUserId = (int) $childUserId;
        $tokenHash = strtolower(trim((string) $tokenHash));

        if ($childUserId <= 0 || !preg_match('/^[a-f0-9]{64}$/', $tokenHash)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $existing = $this->findAuthByChildUserId($childUserId);
        if (empty($existing)) {
            return (bool) $this->db->table('ag_customer_team_auth')->insert(array(
                'child_ag_user_id' => $childUserId,
                'password_hash' => null,
                'invite_token_hash' => $tokenHash,
                'invite_expires_at' => (string) $expiresAt,
                'password_set_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }

        return (bool) $this->db->table('ag_customer_team_auth')
            ->where('child_ag_user_id', $childUserId)
            ->update(array(
                'invite_token_hash' => $tokenHash,
                'invite_expires_at' => (string) $expiresAt,
                'updated_at' => $now,
            ));
    }

    public function savePassword($childUserId, $passwordHash)
    {
        $childUserId = (int) $childUserId;

        if ($childUserId <= 0 || $passwordHash === '') {
            return false;
        }

        $now = date('Y-m-d H:i:s');

        return (bool) $this->db->table('ag_customer_team_auth')
            ->where('child_ag_user_id', $childUserId)
            ->update(array(
                'password_hash' => $passwordHash,
                'invite_token_hash' => null,
                'invite_expires_at' => null,
                'password_set_at' => $now,
                'updated_at' => $now,
            ));
    }

    public function updateDisplayName($childUserId, $name)
    {
        $childUserId = (int) $childUserId;
        $name = trim((string) $name);

        if ($childUserId <= 0 || $name === '') {
            return false;
        }

        $parts = preg_split('/\s+/', $name, 2);

        return (bool) $this->db->table('ag_users')
            ->where('id', $childUserId)
            ->where('identity_source', 'api_guide')
            ->where('role', 'customer')
            ->update(array(
                'display_name' => $name,
                'first_name' => isset($parts[0]) ? $parts[0] : $name,
                'last_name' => isset($parts[1]) ? $parts[1] : null,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    public function saveEmployeeProfile($childUserId, $phone, $department, $designation)
    {
        $childUserId = (int) $childUserId;

        if ($childUserId <= 0 || !$this->db->tableExists('ag_customer_team_employee_profiles')) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $row = array(
            'phone' => $phone !== '' ? $phone : null,
            'department' => $department !== '' ? $department : null,
            'designation' => $designation !== '' ? $designation : null,
            'updated_at' => $now,
        );
        $existing = $this->db->table('ag_customer_team_employee_profiles')
            ->where('team_user_id', $childUserId)
            ->get(1)
            ->getRowArray();

        if (is_array($existing) && !empty($existing)) {
            return (bool) $this->db->table('ag_customer_team_employee_profiles')
                ->where('team_user_id', $childUserId)
                ->update($row);
        }

        $row['team_user_id'] = $childUserId;
        $row['created_at'] = $now;

        return (bool) $this->db->table('ag_customer_team_employee_profiles')->insert($row);
    }

    public function listRoles()
    {
        return array();
    }

    public function findRole($roleId)
    {
        return array();
    }

    public function profileByUser($childUserId)
    {
        $childUserId = (int) $childUserId;
        if ($childUserId <= 0 || !$this->db->tableExists('ag_customer_team_employee_profiles')) {
            return array();
        }

        $row = $this->db->table('ag_customer_team_employee_profiles')
            ->where('team_user_id', $childUserId)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function saveIdentity($childUserId, array $fields)
    {
        $childUserId = (int) $childUserId;
        if ($childUserId <= 0 || !$this->db->tableExists('ag_customer_team_employee_profiles')) {
            return false;
        }

        $allowed = array(
            'phone', 'department', 'designation', 'erp_user_id', 'identity_status',
            'invitation_status', 'access_level', 'api_guide_role_id',
            'first_login_at', 'last_login_at', 'pending_factor_user_id',
        );
        $row = array('updated_at' => date('Y-m-d H:i:s'));
        foreach ($allowed as $key) {
            if (array_key_exists($key, $fields)) {
                $row[$key] = $fields[$key];
            }
        }

        $existing = $this->profileByUser($childUserId);
        if (!empty($existing)) {
            return (bool) $this->db->table('ag_customer_team_employee_profiles')
                ->where('team_user_id', $childUserId)
                ->update($row);
        }

        $row['team_user_id'] = $childUserId;
        $row['created_at'] = $row['updated_at'];

        return (bool) $this->db->table('ag_customer_team_employee_profiles')->insert($row);
    }

    public function linkFactorIdentity($childUserId, $factorUserId)
    {
        $childUserId = (int) $childUserId;
        $factorUserId = (int) $factorUserId;
        if ($childUserId <= 0 || $factorUserId <= 0 || empty($this->findByChildUserId($childUserId))) {
            return false;
        }

        $other = $this->db->table('ag_users')
            ->select('id')
            ->where('efactor_user_id', $factorUserId)
            ->where('id !=', $childUserId)
            ->get(1)
            ->getRowArray();

        if (!empty($other['id'])) {
            return false;
        }

        return (bool) $this->db->table('ag_users')
            ->where('id', $childUserId)
            ->where('identity_source', 'api_guide')
            ->where('role', 'customer')
            ->update(array(
                'efactor_user_id' => $factorUserId,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    public function recordLogin($childUserId)
    {
        $childUserId = (int) $childUserId;
        $profile = $this->profileByUser($childUserId);
        if ($childUserId <= 0) {
            return false;
        }
        if (empty($profile)) {
            if (empty($this->findByChildUserId($childUserId))) {
                return false;
            }
            $this->saveIdentity($childUserId, array(
                'identity_status' => 'not_registered',
                'invitation_status' => 'pending',
            ));
            $profile = $this->profileByUser($childUserId);
        }
        if (empty($profile)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $fields = array('last_login_at' => $now);
        if (trim((string) ($profile['first_login_at'] ?? '')) === '') {
            $fields['first_login_at'] = $now;
        }

        return $this->saveIdentity($childUserId, $fields);
    }

    /**
     * Read-only child user id => parent customer and employee access.
     * Duplicate memberships stay visible and are marked for review.
     *
     * @return array
     */
    /**
     * ok=false means the employee relationship could not be read.
     * Callers must not change roles or accounts in that case.
     *
     * @return array
     */
    public function loadAccountLinks()
    {
        $message = 'Employee relationships could not be loaded. Role and account changes are disabled until this check succeeds.';
        try {
            if (!$this->tablesReady()) {
                return array(
                    'ok' => false,
                    'links' => array(),
                    'message' => $message,
                );
            }

            return array(
                'ok' => true,
                'links' => $this->accountLinks(),
                'message' => '',
            );
        } catch (\Throwable $e) {
            return array(
                'ok' => false,
                'links' => array(),
                'message' => $message,
            );
        }
    }

    /**
     * Directory-eligible employees across all companies (Admin User Access source).
     * Same rules as listForCompany: living child user, parent Customer, matching brand_id.
     *
     * @return array<int, array>
     */
    public function listDirectoryEligibleEmployees()
    {
        if (!$this->tablesReady()) {
            return array();
        }

        $rows = $this->db->table('ag_customer_team_members m')
            ->select(
                'm.id, m.company_ag_user_id, m.child_ag_user_id, m.brand_id, m.status, m.created_at, ' .
                'u.display_name, u.email, u.mobile, u.efactor_user_id, u.status AS user_status, ' .
                'u.identity_source, u.role AS user_role, ' .
                'p.phone, p.department, p.designation, p.erp_user_id, p.identity_status, p.invitation_status, ' .
                'p.access_level, p.api_guide_role_id, p.first_login_at, p.last_login_at, p.pending_factor_user_id, ' .
                'parent.display_name AS parent_name, parent.email AS parent_email, parent.brand_id AS parent_brand_id'
            )
            ->join('ag_users u', 'u.id = m.child_ag_user_id', 'inner')
            ->join('ag_users parent', 'parent.id = m.company_ag_user_id', 'inner')
            ->join('ag_customer_team_employee_profiles p', 'p.team_user_id = m.child_ag_user_id', 'left')
            ->where('u.role', 'customer')
            ->where('parent.role', 'customer')
            ->where('parent.efactor_user_id >', 0)
            ->orderBy('parent.display_name', 'ASC')
            ->orderBy('u.display_name', 'ASC')
            ->get()
            ->getResultArray();

        if (!is_array($rows)) {
            return array();
        }

        $eligible = array();
        foreach ($rows as $row) {
            $memberBrand = trim((string) ($row['brand_id'] ?? ''));
            $parentBrand = trim((string) ($row['parent_brand_id'] ?? ''));
            if ($memberBrand === '' || $parentBrand === '' || $memberBrand !== $parentBrand) {
                continue;
            }
            $eligible[] = $row;
        }

        return $eligible;
    }

    /**
     * Primary Customer accounts only (local Customer role, not team employees).
     *
     * @return array<int, array>
     */
    public function listPrimaryCustomers()
    {
        $rows = $this->db->table('ag_users u')
            ->select('u.*')
            ->where('u.role', 'customer')
            ->where('u.efactor_user_id >', 0)
            ->orderBy('u.display_name', 'ASC')
            ->get()
            ->getResultArray();
        if (!is_array($rows)) {
            return array();
        }

        $employeeIds = array();
        if ($this->tablesReady()) {
            $memberRows = $this->db->table('ag_customer_team_members')
                ->select('child_ag_user_id')
                ->get()
                ->getResultArray();
            foreach ($memberRows as $memberRow) {
                $childId = (int) ($memberRow['child_ag_user_id'] ?? 0);
                if ($childId > 0) {
                    $employeeIds[$childId] = $childId;
                }
            }
        }

        $primaries = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0 || isset($employeeIds[$id])) {
                continue;
            }
            $primaries[] = $row;
        }

        return $primaries;
    }

    /**
     * Remove team debris whose child ag_users row no longer exists.
     * Does not delete living employees or historical primary Customer accounts.
     *
     * @return array{members:int,profiles:int,auth:int,software:int}
     */
    public function purgeOrphanTeamDebris()
    {
        $result = array('members' => 0, 'profiles' => 0, 'auth' => 0, 'software' => 0);
        if (!$this->tablesReady()) {
            return $result;
        }

        $orphanMembers = $this->db->query(
            'SELECT m.id, m.child_ag_user_id
             FROM ag_customer_team_members m
             LEFT JOIN ag_users u ON u.id = m.child_ag_user_id
             WHERE u.id IS NULL'
        )->getResultArray();
        $orphanMemberIds = array();
        $orphanChildIds = array();
        foreach ($orphanMembers as $row) {
            $mid = (int) ($row['id'] ?? 0);
            $cid = (int) ($row['child_ag_user_id'] ?? 0);
            if ($mid > 0) {
                $orphanMemberIds[] = $mid;
            }
            if ($cid > 0) {
                $orphanChildIds[$cid] = $cid;
            }
        }

        if (!empty($orphanMemberIds)) {
            $this->db->table('ag_customer_team_software')
                ->whereIn('team_member_id', $orphanMemberIds)
                ->delete();
            $result['software'] = (int) $this->db->affectedRows();
            $this->db->table('ag_customer_team_members')
                ->whereIn('id', $orphanMemberIds)
                ->delete();
            $result['members'] = (int) $this->db->affectedRows();
        }

        if ($this->db->tableExists('ag_customer_team_employee_profiles')) {
            $orphanProfiles = $this->db->query(
                'SELECT p.team_user_id
                 FROM ag_customer_team_employee_profiles p
                 LEFT JOIN ag_users u ON u.id = p.team_user_id
                 WHERE u.id IS NULL'
            )->getResultArray();
            $profileIds = array();
            foreach ($orphanProfiles as $row) {
                $cid = (int) ($row['team_user_id'] ?? 0);
                if ($cid > 0) {
                    $profileIds[$cid] = $cid;
                }
            }
            $profileIds = array_values(array_unique(array_merge($profileIds, array_values($orphanChildIds))));
            if (!empty($profileIds)) {
                $this->db->table('ag_customer_team_employee_profiles')
                    ->whereIn('team_user_id', $profileIds)
                    ->delete();
                $result['profiles'] = (int) $this->db->affectedRows();
            }
        }

        $orphanAuth = $this->db->query(
            'SELECT a.child_ag_user_id
             FROM ag_customer_team_auth a
             LEFT JOIN ag_users u ON u.id = a.child_ag_user_id
             WHERE u.id IS NULL'
        )->getResultArray();
        $authIds = array();
        foreach ($orphanAuth as $row) {
            $cid = (int) ($row['child_ag_user_id'] ?? 0);
            if ($cid > 0) {
                $authIds[$cid] = $cid;
            }
        }
        $authIds = array_values(array_unique(array_merge($authIds, array_values($orphanChildIds))));
        if (!empty($authIds)) {
            $this->db->table('ag_customer_team_auth')
                ->whereIn('child_ag_user_id', $authIds)
                ->delete();
            $result['auth'] = (int) $this->db->affectedRows();
        }

        return $result;
    }

    public function accountLinks()
    {
        if (!$this->tablesReady()) {
            return array();
        }

        // Only living child users — matches Customer Employee Directory joins.
        $members = $this->db->table('ag_customer_team_members m')
            ->select(
                'm.id, m.company_ag_user_id, m.child_ag_user_id, m.brand_id, m.status, ' .
                'c.display_name AS child_name, c.email AS child_email, c.role AS child_role, ' .
                'c.status AS child_status, c.efactor_user_id AS child_efactor_user_id, ' .
                'p.display_name AS parent_name, p.email AS parent_email, ' .
                'p.role AS parent_role, p.status AS parent_status, ' .
                'p.brand_id AS parent_brand_id, ' .
                'p.efactor_user_id AS parent_efactor_user_id'
            )
            ->join('ag_users c', 'c.id = m.child_ag_user_id', 'inner')
            ->join('ag_users p', 'p.id = m.company_ag_user_id', 'left')
            ->orderBy('m.id', 'ASC')
            ->get()
            ->getResultArray();

        $profiles = array();
        if ($this->db->tableExists('ag_customer_team_employee_profiles')) {
            $profileRows = $this->db->table('ag_customer_team_employee_profiles')
                ->get()
                ->getResultArray();
            foreach ($profileRows as $profile) {
                $profiles[(int) ($profile['team_user_id'] ?? 0)] = $profile;
            }
        }

        $software = array();
        $softwareItems = array();
        $hasSoftStatus = $this->db->fieldExists('access_status', 'ag_customer_team_software');
        $softwareSelect = $hasSoftStatus
            ? 's.team_member_id, s.module_id, s.access_status, modu.name AS module_name'
            : 's.team_member_id, s.module_id, modu.name AS module_name';
        $softwareRows = $this->db->table('ag_customer_team_software s')
            ->select($softwareSelect)
            ->join('ag_modules modu', 'modu.id = s.module_id', 'left')
            ->orderBy('s.module_id', 'ASC')
            ->get()
            ->getResultArray();
        foreach ($softwareRows as $softwareRow) {
            $memberId = (int) ($softwareRow['team_member_id'] ?? 0);
            $moduleId = (int) ($softwareRow['module_id'] ?? 0);
            $name = trim((string) ($softwareRow['module_name'] ?? ''));
            if ($memberId <= 0 || $name === '') {
                continue;
            }
            $softStatus = strtolower(trim((string) ($softwareRow['access_status'] ?? 'active')));
            if ($softStatus !== 'pending') {
                $softStatus = 'active';
            }
            if (!isset($softwareItems[$memberId])) {
                $softwareItems[$memberId] = array();
            }
            $softwareItems[$memberId][] = array(
                'module_id' => $moduleId,
                'name' => $name,
                'access_status' => $softStatus,
            );
            // Legacy name list: active assignments only (pending is not effective access).
            if ($softStatus === 'active') {
                if (!isset($software[$memberId])) {
                    $software[$memberId] = array();
                }
                $software[$memberId][$name] = $name;
            }
        }

        $links = array();
        foreach ($members as $member) {
            $childId = (int) ($member['child_ag_user_id'] ?? 0);
            if ($childId <= 0) {
                continue;
            }

            $reasons = array();
            $parentId = (int) ($member['company_ag_user_id'] ?? 0);
            $parentName = trim((string) ($member['parent_name'] ?? ''));
            $memberBrand = trim((string) ($member['brand_id'] ?? ''));
            $parentBrand = trim((string) ($member['parent_brand_id'] ?? ''));
            $childRole = strtolower(trim((string) ($member['child_role'] ?? '')));
            if ($parentId <= 0 || ($parentName === '' && trim((string) ($member['parent_email'] ?? '')) === '')) {
                $reasons[] = 'Parent customer record is missing.';
            }
            if (strtolower(trim((string) ($member['parent_role'] ?? ''))) !== 'customer') {
                $reasons[] = 'Parent account is not a Customer.';
            }
            if ((int) ($member['parent_efactor_user_id'] ?? 0) <= 0) {
                $reasons[] = 'Parent customer has no verified E-Factor identity.';
            }
            if ($childRole !== 'customer') {
                $reasons[] = 'Linked account is not a Customer Employee role.';
            }
            if ($memberBrand === '' || $parentBrand === '' || $memberBrand !== $parentBrand) {
                $reasons[] = 'Team membership brand does not match the parent Customer directory brand.';
            }
            if (isset($links[$childId])) {
                $reasons[] = 'More than one team membership exists for this user.';
                $reasons = array_merge(
                    isset($links[$childId]['review_reasons']) ? $links[$childId]['review_reasons'] : array(),
                    $reasons
                );
            }

            $profile = isset($profiles[$childId]) && is_array($profiles[$childId])
                ? $profiles[$childId]
                : array();
            $memberId = (int) ($member['id'] ?? 0);
            $accessLevel = strtolower(trim((string) ($profile['access_level'] ?? '')));
            if ($accessLevel === '') {
                $accessLevel = 'viewer';
            }

            $pendingFactorId = (int) ($profile['pending_factor_user_id'] ?? 0);
            $identityStatus = strtolower(trim((string) ($profile['identity_status'] ?? '')));
            $memberStatus = strtolower(trim((string) ($member['status'] ?? '')));
            $items = isset($softwareItems[$memberId]) ? $softwareItems[$memberId] : array();
            $activeNames = isset($software[$memberId]) ? array_values($software[$memberId]) : array();
            $pendingNames = array();
            foreach ($items as $item) {
                if (($item['access_status'] ?? '') === 'pending') {
                    $pendingNames[] = (string) ($item['name'] ?? '');
                }
            }

            // Same eligibility as Customer Employee Directory listForCompany().
            $directoryEligible = $parentId > 0
                && strtolower(trim((string) ($member['parent_role'] ?? ''))) === 'customer'
                && (int) ($member['parent_efactor_user_id'] ?? 0) > 0
                && $childRole === 'customer'
                && $memberBrand !== ''
                && $parentBrand !== ''
                && $memberBrand === $parentBrand;

            $links[$childId] = array(
                'member_id' => $memberId,
                'company_ag_user_id' => $parentId,
                'brand_id' => $memberBrand,
                'parent_brand_id' => $parentBrand,
                'parent_name' => $parentName,
                'parent_email' => trim((string) ($member['parent_email'] ?? '')),
                'member_status' => $memberStatus,
                'access_level' => $accessLevel,
                'identity_status' => $identityStatus,
                'invitation_status' => strtolower(trim((string) ($profile['invitation_status'] ?? ''))),
                'pending_factor_user_id' => $pendingFactorId > 0 ? $pendingFactorId : null,
                'software_names' => $activeNames,
                'software_pending_names' => array_values(array_filter($pendingNames)),
                'software_items' => $items,
                'has_active_software' => !empty($activeNames),
                'has_pending_software' => !empty($pendingNames),
                'directory_eligible' => $directoryEligible ? 1 : 0,
                'review_reasons' => array_values(array_unique($reasons)),
            );
        }

        return $links;
    }
}
