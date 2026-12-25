<?php

namespace App\Models\APIGuide;

/**
 * API Guide-only admin team identities.
 *
 * These rows are not E-Factor ERP users. Passwords and invite tokens
 * stay in ag_admin_team_auth. Tokens are stored as SHA-256 hashes.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideAdminTeamModel extends APIGuideBaseModel
{
    public function tablesReady()
    {
        return $this->db->tableExists('ag_admin_team_members')
            && $this->db->tableExists('ag_admin_team_software')
            && $this->db->tableExists('ag_admin_team_auth');
    }

    public function findByChildUserId($childUserId)
    {
        $childUserId = (int) $childUserId;

        if ($childUserId <= 0 || !$this->tablesReady()) {
            return array();
        }

        $row = $this->db->table('ag_admin_team_members')
            ->where('child_ag_user_id', $childUserId)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function findMemberForAdmin($memberId, $adminUserId = 0)
    {
        $memberId = (int) $memberId;
        $adminUserId = (int) $adminUserId;

        if ($memberId <= 0 || !$this->tablesReady()) {
            return array();
        }

        $builder = $this->db->table('ag_admin_team_members')
            ->where('id', $memberId);
        if ($adminUserId > 0) {
            $builder->where('admin_ag_user_id', $adminUserId);
        }
        $row = $builder->get(1)->getRowArray();

        return is_array($row) ? $row : array();
    }

    /** @deprecated Alias kept for mirrored call sites. */
    public function findMemberForCompany($memberId, $companyUserId, $brandId = '')
    {
        return $this->findMemberForAdmin($memberId, (int) $companyUserId);
    }

    public function listForAdmin($adminUserId = 0)
    {
        if (!$this->tablesReady()) {
            return array();
        }

        $builder = $this->db->table('ag_admin_team_members m')
            ->select(
                'm.id, m.admin_ag_user_id, m.child_ag_user_id, m.brand_id, m.branch_id, m.status, m.created_at, ' .
                'u.display_name, u.email, u.mobile, u.efactor_user_id, u.developer_role_key, a.password_set_at, a.invite_expires_at, ' .
                'p.phone, p.department, p.designation, p.erp_user_id, p.identity_status, p.invitation_status, ' .
                'p.access_level, p.factor_access_level, p.developer_role_key AS profile_developer_role_key, ' .
                'p.api_guide_role_id, p.first_login_at, p.last_login_at, p.pending_factor_user_id'
            )
            ->join('ag_users u', 'u.id = m.child_ag_user_id', 'inner')
            ->join('ag_admin_team_auth a', 'a.child_ag_user_id = m.child_ag_user_id', 'left')
            ->join('ag_admin_team_employee_profiles p', 'p.team_user_id = m.child_ag_user_id', 'left')
            ->where('u.role', 'developer')
            ->orderBy('u.display_name', 'ASC');
        $adminUserId = (int) $adminUserId;
        if ($adminUserId > 0) {
            $builder->where('m.admin_ag_user_id', $adminUserId);
        }

        $rows = $builder->get()->getResultArray();

        return is_array($rows) ? $rows : array();
    }

    public function listForCompany($companyUserId, $brandId = '')
    {
        return $this->listForAdmin((int) $companyUserId);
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

        $builder = $this->db->table('ag_admin_team_software')
            ->where('team_member_id', $teamMemberId);
        if ($this->db->fieldExists('access_status', 'ag_admin_team_software')) {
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

        $row = $this->db->table('ag_admin_team_auth')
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

        $row = $this->db->table('ag_admin_team_auth')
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
        $this->db->table('ag_admin_team_members')->insert($memberRow);
        $memberId = (int) $this->db->insertID();

        if ($memberId <= 0) {
            return 0;
        }

        $authRow['child_ag_user_id'] = $childId;
        $this->db->table('ag_admin_team_auth')->insert($authRow);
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

        $this->db->table('ag_admin_team_software')
            ->where('team_member_id', $teamMemberId)
            ->delete();

        $now = date('Y-m-d H:i:s');
        $seen = array();
        $hasStatus = $this->db->fieldExists('access_status', 'ag_admin_team_software');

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
            $this->db->table('ag_admin_team_software')->insert($row);
        }

        return true;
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
        if ($teamMemberId <= 0 || !$this->db->fieldExists('access_status', 'ag_admin_team_software')) {
            return false;
        }

        $builder = $this->db->table('ag_admin_team_software')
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

        return (bool) $this->db->table('ag_admin_team_members')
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
            return (bool) $this->db->table('ag_admin_team_auth')->insert(array(
                'child_ag_user_id' => $childUserId,
                'password_hash' => null,
                'invite_token_hash' => $tokenHash,
                'invite_expires_at' => (string) $expiresAt,
                'password_set_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }

        return (bool) $this->db->table('ag_admin_team_auth')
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

        return (bool) $this->db->table('ag_admin_team_auth')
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
            ->where('role', 'developer')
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

        if ($childUserId <= 0 || !$this->db->tableExists('ag_admin_team_employee_profiles')) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $row = array(
            'phone' => $phone !== '' ? $phone : null,
            'department' => $department !== '' ? $department : null,
            'designation' => $designation !== '' ? $designation : null,
            'updated_at' => $now,
        );
        $existing = $this->db->table('ag_admin_team_employee_profiles')
            ->where('team_user_id', $childUserId)
            ->get(1)
            ->getRowArray();

        if (is_array($existing) && !empty($existing)) {
            return (bool) $this->db->table('ag_admin_team_employee_profiles')
                ->where('team_user_id', $childUserId)
                ->update($row);
        }

        $row['team_user_id'] = $childUserId;
        $row['created_at'] = $now;

        return (bool) $this->db->table('ag_admin_team_employee_profiles')->insert($row);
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
        if ($childUserId <= 0 || !$this->db->tableExists('ag_admin_team_employee_profiles')) {
            return array();
        }

        $row = $this->db->table('ag_admin_team_employee_profiles')
            ->where('team_user_id', $childUserId)
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function saveIdentity($childUserId, array $fields)
    {
        $childUserId = (int) $childUserId;
        if ($childUserId <= 0 || !$this->db->tableExists('ag_admin_team_employee_profiles')) {
            return false;
        }

        $allowed = array(
            'phone', 'department', 'designation', 'erp_user_id', 'identity_status',
            'invitation_status', 'access_level', 'factor_access_level', 'developer_role_key',
            'api_guide_role_id', 'first_login_at', 'last_login_at', 'pending_factor_user_id',
        );
        $row = array('updated_at' => date('Y-m-d H:i:s'));
        foreach ($allowed as $key) {
            if (array_key_exists($key, $fields)) {
                $row[$key] = $fields[$key];
            }
        }

        $existing = $this->profileByUser($childUserId);
        if (!empty($existing)) {
            return (bool) $this->db->table('ag_admin_team_employee_profiles')
                ->where('team_user_id', $childUserId)
                ->update($row);
        }

        $row['team_user_id'] = $childUserId;
        $row['created_at'] = $row['updated_at'];

        return (bool) $this->db->table('ag_admin_team_employee_profiles')->insert($row);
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
            ->where('role', 'developer')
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

    public function accountLinks()
    {
        if (!$this->tablesReady()) {
            return array();
        }

        $members = $this->db->table('ag_admin_team_members m')
            ->select(
                'm.id, m.admin_ag_user_id, m.child_ag_user_id, m.status, ' .
                'p.display_name AS parent_name, p.email AS parent_email, ' .
                'p.role AS parent_role, p.status AS parent_status, ' .
                'p.efactor_user_id AS parent_efactor_user_id'
            )
            ->join('ag_users p', 'p.id = m.admin_ag_user_id', 'left')
            ->orderBy('m.id', 'ASC')
            ->get()
            ->getResultArray();

        $profiles = array();
        if ($this->db->tableExists('ag_admin_team_employee_profiles')) {
            $profileRows = $this->db->table('ag_admin_team_employee_profiles')
                ->get()
                ->getResultArray();
            foreach ($profileRows as $profile) {
                $profiles[(int) ($profile['team_user_id'] ?? 0)] = $profile;
            }
        }

        $software = array();
        $softwareRows = $this->db->table('ag_admin_team_software s')
            ->select('s.team_member_id, modu.name AS module_name')
            ->join('ag_modules modu', 'modu.id = s.module_id', 'left')
            ->orderBy('s.module_id', 'ASC')
            ->get()
            ->getResultArray();
        foreach ($softwareRows as $softwareRow) {
            $memberId = (int) ($softwareRow['team_member_id'] ?? 0);
            $name = trim((string) ($softwareRow['module_name'] ?? ''));
            if ($memberId <= 0 || $name === '') {
                continue;
            }
            if (!isset($software[$memberId])) {
                $software[$memberId] = array();
            }
            $software[$memberId][$name] = $name;
        }

        $links = array();
        foreach ($members as $member) {
            $childId = (int) ($member['child_ag_user_id'] ?? 0);
            if ($childId <= 0) {
                continue;
            }

            $reasons = array();
            $parentId = (int) ($member['admin_ag_user_id'] ?? 0);
            $parentName = trim((string) ($member['parent_name'] ?? ''));
            if ($parentId <= 0 || ($parentName === '' && trim((string) ($member['parent_email'] ?? '')) === '')) {
                $reasons[] = 'Parent customer record is missing.';
            }
            if (strtolower(trim((string) ($member['parent_role'] ?? ''))) !== 'customer') {
                $reasons[] = 'Parent account is not a Customer.';
            }
            if ((int) ($member['parent_efactor_user_id'] ?? 0) <= 0) {
                $reasons[] = 'Parent customer has no verified E-Factor identity.';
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

            $links[$childId] = array(
                'member_id' => $memberId,
                'admin_ag_user_id' => $parentId,
                'parent_name' => $parentName,
                'parent_email' => trim((string) ($member['parent_email'] ?? '')),
                'member_status' => strtolower(trim((string) ($member['status'] ?? ''))),
                'access_level' => $accessLevel,
                'identity_status' => strtolower(trim((string) ($profile['identity_status'] ?? ''))),
                'invitation_status' => strtolower(trim((string) ($profile['invitation_status'] ?? ''))),
                'software_names' => isset($software[$memberId]) ? array_values($software[$memberId]) : array(),
                'review_reasons' => array_values(array_unique($reasons)),
            );
        }

        return $links;
    }
}

