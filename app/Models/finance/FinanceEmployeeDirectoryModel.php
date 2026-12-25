<?php

namespace App\Models\finance;

use App\Services\finance\FinanceEfactorIdentityApiService;
use App\Services\finance\FinanceErpUserProvisionService;

/**
 * Finance Employee Directory — HRMS-style Factor verify → erp_db → Finance role.
 * Does not load App\Services\Erp\ErpFactorUserProvisionService.
 * Identity lookup/invitations use central eFactor APIs only.
 * PHP 7.4.33 compatible.
 */
class FinanceEmployeeDirectoryModel extends FinanceBaseModel
{
    /** @var string[] */
    private $departmentOptions = array(
        'Finance', 'Accounts', 'Treasury', 'Audit', 'Operations', 'Sales', 'HR', 'IT', 'Administration', 'Other',
    );

    /** @var string[] */
    private $accessLevelOptions = array('viewer', 'operator', 'manager', 'admin', 'owner', 'restricted');

    public function getPageData(int $companyId, int $branchId = 0, bool $refreshIdentity = false): array
    {
        try {
            $this->ensureIdentityCacheColumns();
        } catch (\Throwable $e) {
        }
        try {
            $catalog = new FinancePermissionsCatalogModel();
            $catalog->ensureInstalled($companyId > 0 ? $companyId : 1);
        } catch (\Throwable $e) {
            log_message('error', 'Employee Directory catalog skipped: ' . $e->getMessage());
        }

        $companyId = $companyId > 0 ? $companyId : $this->getDefaultCompanyId();
        $rolesModel = new FinanceRolesPermissionsModel();
        $roles = $rolesModel->getRoles($companyId);
        $erpUsers = array();
        try {
            $provision = new FinanceErpUserProvisionService();
            $erpUsers = $provision->listErpFinanceUsers($companyId);
        } catch (\Throwable $e) {
            log_message('error', 'Employee Directory ERP list skipped: ' . $e->getMessage());
        }
        $financeUsers = $rolesModel->getUsers($companyId, $branchId);
        $users = $this->mergeDirectoryUsers($erpUsers, $financeUsers);
        $users = $this->excludeOffboardedUsers($users, $companyId);
        try {
            $users = $this->ensureFinanceRowsForUsers($users, $companyId, $branchId);
        } catch (\Throwable $e) {
            log_message('error', 'Employee Directory finance backfill skipped: ' . $e->getMessage());
        }
        $users = $this->attachDirectoryProfileFields($users, $companyId);
        $identitySync = $this->enrichUsersWithIdentity($users, $companyId, $refreshIdentity);
        $users = $identitySync['users'];

        return array(
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'summary' => $this->buildSummary($users, $roles),
            'users' => $users,
            'roles' => $roles,
            'branches' => $this->getBranches($companyId),
            'departments' => $this->departmentOptions,
            'access_levels' => $this->accessLevelOptions,
            'status_options' => array('active', 'inactive'),
            'identity_sync' => $identitySync['meta'],
            'apk_url' => (new FinanceEfactorIdentityApiService())->apkUrl(),
            'directory_build' => '2026-09-11-directory-audit-fix',
            'role_access_map' => $this->buildRoleAccessMap($roles),
            'flow' => array(
                'save' => 'Save the employee in finance_db even if they are not in eFactor yet',
                'verify' => 'Read Factor identity only — never write factor_db',
                'invite' => 'Invitation updates finance_db only and does not create an ERP user',
                'confirm' => 'Manager Confirm + Save creates/links erp_db and Finance module access',
                'finance' => 'Finance roles and permissions stay in finance_db',
            ),
        );
    }

    public function verifyFactorUser(int $externalUserId, string $email = '', string $mobile = '', int $companyId = 0, string $employeeReference = '', string $name = ''): array
    {
        $identity = new FinanceEfactorIdentityApiService();
        $lookup = $identity->lookupUser($email, $externalUserId, $companyId, $employeeReference, $mobile, $name);
        if (empty($lookup['api_available'])) {
            return array(
                'success' => false,
                'found' => false,
                'unavailable' => true,
                'api_available' => false,
                'message' => 'Unable to verify eFactor identity right now.',
            );
        }

        $data = is_array($lookup['data'] ?? null) ? $lookup['data'] : array();
        $exists = !empty($data['exists']) || !empty($data['account_exists']);
        if (!$exists) {
            return array(
                'success' => true,
                'found' => false,
                'exists' => false,
                'usable' => false,
                'can_invite' => true,
                'identity_status' => 'not_registered',
                'login_status' => 'not_registered',
                'invitation_status' => $data['invitation_status'] ?? null,
                'message' => 'No eFactor account found.',
                'user' => array(),
            );
        }

        $mainUserId = (int) ($data['main_user_id'] ?? 0);
        $canonical = strtoupper(trim((string) ($data['factor_id'] ?? $data['canonical_factor_id'] ?? '')));
        $hasLoggedIn = !empty($data['has_logged_in']);
        $accountStatus = strtolower((string) ($data['account_status'] ?? 'active'));
        $usable = $accountStatus === 'active';
        if ($mobile !== '' && !empty($data['phone'])) {
            $stored = preg_replace('/\D+/', '', (string) $data['phone']);
            $want = preg_replace('/\D+/', '', $mobile);
            if ($stored !== '' && $want !== '' && substr($stored, -10) !== substr($want, -10)) {
                $usable = false;
            }
        }

        $user = array(
            'id' => $mainUserId,
            'external_user_id' => $mainUserId,
            'main_user_id' => $mainUserId,
            'canonical_factor_id' => $canonical,
            'factor_id' => $canonical,
            'display_name' => (string) ($data['name'] ?? ''),
            'full_name' => (string) ($data['name'] ?? ''),
            'email' => (string) ($data['email'] ?? $email),
            'phone' => (string) ($data['phone'] ?? ''),
            'job_title' => (string) ($data['job_title'] ?? ''),
            'is_active' => $usable ? 1 : 0,
            'account_status' => $accountStatus,
            'has_logged_in' => $hasLoggedIn,
            'first_login_at' => $data['first_login_at'] ?? null,
            'last_login_at' => $data['last_login_at'] ?? null,
            'identity_status' => (string) ($data['identity_status'] ?? 'registered'),
            'login_status' => (string) ($data['login_status'] ?? ''),
            'invitation_status' => $data['invitation_status'] ?? null,
        );

        $message = 'eFactor account found.';
        if (!$hasLoggedIn) {
            $message = 'Employee has registered but has not logged in.';
        } elseif ($hasLoggedIn) {
            $message = 'Employee successfully logged into eFactor.';
        }

        return array(
            'success' => true,
            'found' => true,
            'exists' => true,
            'usable' => $usable,
            'can_invite' => false,
            'message' => $usable ? $message : 'eFactor account found but is inactive or does not match.',
            'user' => $user,
        );
    }

    public function saveEmployee(int $companyId, int $branchId, array $payload, int $actorUserId = 0): array
    {
        if (empty($payload['branch_id']) && $branchId > 0) {
            $payload['branch_id'] = $branchId;
        }

        $wantsGrant = !empty($payload['can_login']);
        $verified = $this->verifiedFactorForPayload($companyId, $payload);
        $verify = array(
            'found' => !empty($verified['verified']),
            'usable' => !empty($verified['verified']),
            'unavailable' => !empty($verified['unavailable']),
            'identity_status' => !empty($verified['verified']) ? 'verified' : 'not_registered',
        );
        if (empty($verified['verified'])) {
            $payload['can_login'] = 0;
        }

        $saved = $this->savePendingEmployee($companyId, $branchId, $payload, $verify);
        if (empty($saved['success']) || empty($verified['verified'])) {
            if ($wantsGrant && !empty($verified['unavailable']) && !empty($saved['success'])) {
                $saved['success'] = false;
                $saved['message'] = 'Employee saved in Finance. eFactor could not be verified, so Finance access was not saved.';
            }
            return $saved;
        }

        return $this->finishVerifiedModuleAccess($companyId, $actorUserId, $saved, $payload, $verified, false);
    }

    public function assignRole(int $companyId, int $branchId, array $payload): array
    {
        $roleId = (int) ($payload['role_id'] ?? 0);
        $financeUserId = (int) ($payload['finance_user_id'] ?? 0);
        $email = strtolower(trim((string) ($payload['email'] ?? $payload['work_email'] ?? '')));

        if ($roleId <= 0) {
            return array('success' => false, 'message' => 'Select a Finance role.');
        }

        if ($financeUserId <= 0 && $email !== '') {
            $existingQuery = $this->financeDb()->table('finance_users');
            $this->scopeFinanceUsersByCompany($existingQuery, $companyId);
            $existing = $existingQuery
                ->groupStart()
                ->where('work_email', $email)
                ->orWhere('external_email', $email)
                ->groupEnd()
                ->get()
                ->getRowArray();
            $financeUserId = (int) ($existing['id'] ?? 0);
        }
        if ($financeUserId <= 0) {
            return array('success' => false, 'message' => 'Save the employee in Finance before assigning a role.');
        }

        try {
            (new FinanceRolesPermissionsModel())->assignUserRole($companyId, $branchId, $financeUserId, $roleId);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Finance role could not be assigned.');
        }

        return array(
            'success' => true,
            'message' => 'Finance role assigned. ERP is updated only after the employee is confirmed.',
            'finance_user_id' => $financeUserId,
            'role_id' => $roleId,
        );
    }

    private function mergeDirectoryUsers(array $erpUsers, array $financeUsers): array
    {
        $byExternal = array();
        $byEmail = array();
        foreach ($financeUsers as $fu) {
            $ext = (int) ($fu['external_user_id'] ?? 0);
            if ($ext <= 0 && !empty($fu['user_id'])) {
                $ext = (int) $fu['user_id'];
            }
            if ($ext > 0 && !isset($byExternal[$ext])) {
                $byExternal[$ext] = $fu;
            }
            $email = strtolower(trim((string) (($fu['work_email'] ?? '') ?: ($fu['external_email'] ?? ''))));
            if ($email !== '') {
                $byEmail[$email] = $fu;
            }
        }

        $out = array();
        $seenErp = array();
        $usedFinance = array();
        foreach ($erpUsers as $eu) {
            $erpUserId = (int) ($eu['erp_user_id'] ?? 0);
            $ext = (int) ($eu['external_user_id'] ?? 0);
            $email = strtolower(trim((string) (($eu['email'] ?? '') ?: ($eu['external_email'] ?? ''))));
            if ($erpUserId > 0 && !empty($seenErp[$erpUserId])) {
                continue;
            }
            if ($erpUserId > 0) {
                $seenErp[$erpUserId] = true;
            }
            $finance = array();
            if ($email !== '' && !empty($byEmail[$email])) {
                $finance = $byEmail[$email];
            } elseif ($ext > 0 && !empty($byExternal[$ext])) {
                $candidate = $byExternal[$ext];
                $candidateId = (int) ($candidate['id'] ?? 0);
                $candidateEmail = strtolower(trim((string) (($candidate['work_email'] ?? '') ?: ($candidate['external_email'] ?? ''))));
                if ($candidateId > 0 && empty($usedFinance[$candidateId]) && ($email === '' || $candidateEmail === '' || $candidateEmail === $email)) {
                    $finance = $candidate;
                }
            }
            $financeId = (int) ($finance['id'] ?? 0);
            if ($financeId > 0) {
                $usedFinance[$financeId] = true;
            }
            $factorId = $ext;
            if ($factorId <= 0 && $email !== '' && !empty($finance['external_user_id'])) {
                $financeEmail = strtolower(trim((string) (($finance['work_email'] ?? '') ?: ($finance['external_email'] ?? ''))));
                if ($financeEmail === $email) {
                    $factorId = (int) $finance['external_user_id'];
                }
            }
            $financeName = trim((string) ($finance['display_name'] ?? ''));
            $financeEmail = trim((string) (($finance['work_email'] ?? '') ?: ($finance['external_email'] ?? '')));
            $financePhone = trim((string) ($finance['phone'] ?? ''));
            $out[] = array(
                'erp_user_id' => $erpUserId,
                'external_user_id' => $factorId,
                'finance_user_id' => $financeId,
                'display_name' => (string) ($financeName !== '' ? $financeName : (($eu['display_name'] ?? '') ?: '—')),
                'work_email' => (string) ($financeEmail !== '' ? $financeEmail : ($email !== '' ? $email : '')),
                'phone' => (string) ($financePhone !== '' ? $financePhone : ($eu['phone'] ?? '')),
                'department' => (string) ($finance['department'] ?? ''),
                'designation' => (string) ($finance['designation'] ?? $finance['role_title'] ?? ''),
                'role_title' => (string) ($finance['role_title'] ?? $finance['designation'] ?? ''),
                'role_names' => (string) ($finance['role_names'] ?? ''),
                'role_ids_array' => $finance['role_ids_array'] ?? array(),
                'branch_name' => (string) ($finance['branch_name'] ?? ''),
                'branch_id' => (int) ($finance['branch_id'] ?? $eu['branch_id'] ?? 0),
                'access_level' => (string) ($eu['access_level'] ?? ''),
                'status' => (string) (($eu['status'] ?? '') ?: ($finance['status'] ?? 'active')),
                'can_login' => (int) ($finance['can_login'] ?? 1),
                'source' => 'erp_db',
                'canonical_factor_id' => (string) ($finance['canonical_factor_id'] ?? ''),
                'identity_status' => 'verified',
                'invitation_status' => (string) ($finance['invitation_status'] ?? ''),
                'first_login_at' => $finance['first_login_at'] ?? null,
                'last_login_at' => $finance['last_login_at'] ?? null,
            );
        }

        foreach ($financeUsers as $fu) {
            $fid = (int) ($fu['id'] ?? 0);
            if ($fid > 0 && !empty($usedFinance[$fid])) {
                continue;
            }
            $ext = (int) ($fu['external_user_id'] ?? 0);
            if ($ext <= 0 && !empty($fu['user_id'])) {
                $ext = (int) $fu['user_id'];
            }
            $out[] = array(
                'erp_user_id' => 0,
                'external_user_id' => $ext,
                'finance_user_id' => $fid,
                'display_name' => (string) ($fu['display_name'] ?? '—'),
                'work_email' => (string) (($fu['work_email'] ?? '') ?: ($fu['external_email'] ?? '')),
                'phone' => (string) ($fu['phone'] ?? ''),
                'department' => (string) ($fu['department'] ?? ''),
                'designation' => (string) ($fu['designation'] ?? $fu['role_title'] ?? ''),
                'role_title' => (string) ($fu['role_title'] ?? ''),
                'role_names' => (string) ($fu['role_names'] ?? ''),
                'role_ids_array' => $fu['role_ids_array'] ?? array(),
                'branch_name' => (string) ($fu['branch_name'] ?? ''),
                'branch_id' => (int) ($fu['branch_id'] ?? 0),
                'access_level' => '',
                'status' => (string) ($fu['status'] ?? 'active'),
                'can_login' => (int) ($fu['can_login'] ?? 1),
                'source' => 'finance_db',
                'canonical_factor_id' => (string) ($fu['canonical_factor_id'] ?? ''),
                'identity_status' => (string) ($fu['identity_status'] ?? ''),
                'invitation_status' => (string) ($fu['invitation_status'] ?? ''),
                'first_login_at' => $fu['first_login_at'] ?? null,
                'last_login_at' => $fu['last_login_at'] ?? null,
            );
        }

        return $out;
    }

    private function ensureFinanceRowsForUsers(array $users, int $companyId, int $branchId): array
    {
        $blocked = $this->offboardedIdentityIndex($companyId);
        foreach ($users as $i => $user) {
            if ((int) ($user['finance_user_id'] ?? 0) > 0) {
                continue;
            }
            $email = strtolower(trim((string) ($user['work_email'] ?? $user['external_email'] ?? '')));
            $factorId = (int) ($user['external_user_id'] ?? $user['main_user_id'] ?? 0);
            if ($email !== '' && !empty($blocked['emails'][$email])) {
                continue;
            }
            if ($factorId > 0 && !empty($blocked['factors'][$factorId])) {
                continue;
            }
            $name = trim((string) ($user['display_name'] ?? ''));
            if ($email === '' || $name === '' || $name === '—') {
                continue;
            }
            $inErp = ((int) ($user['erp_user_id'] ?? 0) > 0) || (string) ($user['source'] ?? '') === 'erp_db';
            $rowBranch = (int) ($user['branch_id'] ?? 0);
            if ($rowBranch <= 0) {
                $rowBranch = $branchId;
            }
            try {
                $saved = $this->savePendingEmployee($companyId, $rowBranch, array(
                    'email' => $email,
                    'display_name' => $name,
                    'phone' => (string) ($user['phone'] ?? ''),
                    'department' => (string) ($user['department'] ?? ''),
                    'designation' => (string) ($user['designation'] ?? $user['role_title'] ?? ''),
                    'external_user_id' => (int) ($user['external_user_id'] ?? $user['main_user_id'] ?? 0),
                    'branch_id' => $rowBranch,
                    'status' => (string) ($user['status'] ?? 'active'),
                    'can_login' => 1,
                ), array(
                    'identity_status' => $inErp ? 'verified' : 'not_registered',
                ));
            } catch (\Throwable $e) {
                log_message('error', 'Employee Directory finance backfill row skipped: ' . $e->getMessage());
                continue;
            }
            if (!empty($saved['finance_user_id'])) {
                $users[$i]['finance_user_id'] = (int) $saved['finance_user_id'];
                $users[$i]['branch_id'] = $rowBranch;
                if ($inErp) {
                    $users[$i]['identity_status'] = 'verified';
                }
            }
        }
        return $users;
    }

    private function findFinanceUser(int $companyId, int $financeUserId = 0, string $email = '', int $externalUserId = 0)
    {
        $db = $this->financeDb();
        if ($financeUserId > 0) {
            $builder = $db->table('finance_users')->where('id', $financeUserId);
            $this->scopeFinanceUsersByCompany($builder, $companyId);
            $row = $builder->get()->getRowArray();
            if ($row) {
                return $row;
            }
        }
        $email = strtolower(trim($email));
        if ($email !== '') {
            $builder = $db->table('finance_users');
            $this->scopeFinanceUsersByCompany($builder, $companyId);
            $row = $builder->groupStart()
                ->where('work_email', $email)
                ->orWhere('external_email', $email)
                ->groupEnd()
                ->get()
                ->getRowArray();
            if ($row) {
                return $row;
            }
        }
        if ($externalUserId > 0) {
            $builder = $db->table('finance_users');
            $this->scopeFinanceUsersByCompany($builder, $companyId);
            $builder->groupStart();
            if ($this->financeUsersHasColumn('external_user_id')) {
                $builder->where('external_user_id', $externalUserId);
                if ($this->financeUsersHasColumn('user_id')) {
                    $builder->orWhere('user_id', $externalUserId);
                }
            } else {
                $builder->where('user_id', $externalUserId);
            }
            $row = $builder->groupEnd()->get()->getRowArray();
            if ($row) {
                return $row;
            }
        }
        return null;
    }

    private function attachDirectoryProfileFields(array $users, int $companyId): array
    {
        $ids = array();
        foreach ($users as $user) {
            $id = (int) ($user['finance_user_id'] ?? 0);
            if ($id > 0) {
                $ids[$id] = true;
            }
        }
        if (empty($ids)) {
            return $users;
        }

        $cols = array('id');
        foreach (array('phone', 'department', 'role_title', 'designation', 'user_name', 'branch_id', 'identity_status', 'invitation_status', 'external_user_id', 'user_id', 'can_login', 'first_login_at', 'last_login_at') as $column) {
            if ($this->financeUsersHasColumn($column)) {
                $cols[] = $column;
            }
        }

        try {
            $profileQuery = $this->financeDb()
                ->table('finance_users')
                ->select(implode(', ', $cols))
                ->whereIn('id', array_keys($ids));
            $this->scopeFinanceUsersByCompany($profileQuery, $companyId);
            $rows = $profileQuery->get()->getResultArray();
        } catch (\Throwable $e) {
            return $users;
        }

        $map = array();
        foreach ($rows as $row) {
            $map[(int) ($row['id'] ?? 0)] = $row;
        }

        foreach ($users as $i => $user) {
            $fid = (int) ($user['finance_user_id'] ?? 0);
            if ($fid <= 0 || empty($map[$fid])) {
                continue;
            }
            $profile = $map[$fid];
            if (trim((string) ($user['phone'] ?? '')) === '' && !empty($profile['phone'])) {
                $user['phone'] = (string) $profile['phone'];
            }
            if (trim((string) ($user['department'] ?? '')) === '' && !empty($profile['department'])) {
                $user['department'] = (string) $profile['department'];
            }
            $designation = (string) (($profile['designation'] ?? '') ?: ($profile['role_title'] ?? ''));
            if (trim((string) ($user['designation'] ?? '')) === '' && $designation !== '') {
                $user['designation'] = $designation;
                $user['role_title'] = $designation;
            }
            if (empty($user['branch_id']) && !empty($profile['branch_id'])) {
                $user['branch_id'] = (int) $profile['branch_id'];
            }
            if ($this->financeUsersHasColumn('identity_status') && !empty($profile['identity_status']) && trim((string) ($user['identity_status'] ?? '')) === '') {
                $user['identity_status'] = (string) $profile['identity_status'];
            }
            if (!empty($user['erp_user_id']) || (string) ($user['source'] ?? '') === 'erp_db') {
                $user['identity_status'] = 'verified';
            }
            if ($this->financeUsersHasColumn('invitation_status') && !empty($profile['invitation_status']) && trim((string) ($user['invitation_status'] ?? '')) === '') {
                $user['invitation_status'] = (string) $profile['invitation_status'];
            }
            $profileFactorId = (int) (($profile['external_user_id'] ?? 0) ?: ($profile['user_id'] ?? 0));
            if ($profileFactorId > 0 && (int) ($user['external_user_id'] ?? 0) <= 0) {
                $user['external_user_id'] = $profileFactorId;
                $user['main_user_id'] = $profileFactorId;
            }
            if ($this->financeUsersHasColumn('can_login') && isset($profile['can_login'])) {
                $user['can_login'] = (int) $profile['can_login'];
            }
            if (empty($user['first_login_at']) && !empty($profile['first_login_at'])) {
                $user['first_login_at'] = $profile['first_login_at'];
            }
            if (empty($user['last_login_at']) && !empty($profile['last_login_at'])) {
                $user['last_login_at'] = $profile['last_login_at'];
            }
            $users[$i] = $user;
        }

        return $users;
    }

    private function updateErpContact($erpUserId, $externalUserId, $email, $name, $phone, $companyId = 1)
    {
        // Do not call ERP provision from contact edits.
        // Module grants require acting administrator + Control Center entitlement;
        // a directory name/email/phone change must never create or refresh grants.
        unset($erpUserId, $externalUserId, $email, $name, $phone, $companyId);
    }

    private function buildSummary(array $users, array $roles): array
    {
        $activeUsers = 0;
        $assigned = 0;
        $verified = 0;
        $pendingInvites = 0;
        foreach ($users as $user) {
            if (strtolower((string) ($user['status'] ?? 'active')) === 'active') {
                $activeUsers++;
            }
            if (!empty($user['role_ids_array']) || trim((string) ($user['role_names'] ?? '')) !== '') {
                $assigned++;
            }
            $identity = strtolower((string) ($user['identity_status'] ?? ''));
            $identityLabel = strtolower((string) ($user['identity_label'] ?? ''));
            if ($identity === 'verified' || $identity === 'logged_in' || $identityLabel === 'verified user' || $identityLabel === 'verified') {
                $verified++;
            }
            $invite = strtolower((string) ($user['invitation_status'] ?? ''));
            if ($invite === 'pending' || $identity === 'invitation_sent' || $identity === 'waiting_for_app_login') {
                $pendingInvites++;
            }
        }

        $activeRoles = 0;
        foreach ($roles as $role) {
            if (strtolower((string) ($role['status'] ?? 'active')) === 'active') {
                $activeRoles++;
            }
        }

        return array(
            'total_users' => count($users),
            'active_users' => $activeUsers,
            'assigned_users' => $assigned,
            'unassigned_users' => max(0, count($users) - $assigned),
            'active_roles' => $activeRoles,
            'verified_identities' => $verified,
            'pending_invitations' => $pendingInvites,
        );
    }

    public function sendEmployeeInvitation(int $companyId, int $branchId, array $payload, int $actorUserId = 0, string $companyName = '', bool $resend = false): array
    {
        $email = strtolower(trim((string) ($payload['email'] ?? $payload['employee_email'] ?? '')));
        $name = trim((string) ($payload['display_name'] ?? $payload['employee_name'] ?? $payload['name'] ?? ''));
        $employeeReference = trim((string) ($payload['employee_reference'] ?? $payload['finance_user_id'] ?? ''));
        $financeUserId = (int) ($payload['finance_user_id'] ?? 0);
        if ($employeeReference === '0') {
            $employeeReference = '';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'status_code' => 422, 'message' => 'A valid employee email is required.');
        }

        if ($name === '' || $financeUserId <= 0) {
            $known = $this->findFinanceUser($companyId, $financeUserId, $email, 0);
            if (is_array($known)) {
                if ($financeUserId <= 0) {
                    $financeUserId = (int) ($known['id'] ?? 0);
                }
                if ($name === '') {
                    $name = trim((string) ($known['display_name'] ?? ''));
                }
            }
        }
        if ($name === '') {
            $localName = strstr($email, '@', true);
            $name = is_string($localName) && $localName !== '' ? $localName : 'Employee';
        }
        $payload['display_name'] = $name;
        $payload['email'] = $email;

        if ($financeUserId <= 0 && $employeeReference === '') {
            $pending = $this->savePendingEmployee($companyId, $branchId, $payload, array('identity_status' => 'PENDING_VERIFICATION'));
            if (!empty($pending['success'])) {
                $financeUserId = (int) ($pending['finance_user_id'] ?? 0);
                $employeeReference = (string) $financeUserId;
            }
        }
        if ($employeeReference === '' && $financeUserId > 0) {
            $employeeReference = (string) $financeUserId;
        }

        if ($financeUserId > 0) {
            $current = $this->findFinanceUser($companyId, $financeUserId, $email, 0);
            if (is_array($current) && strtolower(trim((string) ($current['identity_status'] ?? ''))) === 'verified') {
                return array(
                    'success' => true,
                    'skipped' => true,
                    'message' => 'Verified employees do not need another invitation.',
                    'employee_reference' => $employeeReference,
                    'finance_user_id' => $financeUserId,
                );
            }
        }

        $identity = new FinanceEfactorIdentityApiService();
        $mail = $this->invitationEmailPayload($name !== '' ? $name : $email, $email, $companyName);
        $sent = (new \App\Services\finance\FinanceInvitationMailService())->send(
            $companyId,
            $email,
            (string) ($mail['subject'] ?? ''),
            (string) ($mail['html'] ?? ''),
            (string) ($mail['text'] ?? '')
        );
        $emailSent = !empty($sent['success']);
        if ($financeUserId > 0) {
            try {
                $this->cacheIdentityFields($financeUserId, $companyId, array(
                    'identity_status' => $emailSent ? 'invitation_sent' : 'PENDING_VERIFICATION',
                    'invitation_status' => $emailSent ? 'pending' : 'failed',
                ));
            } catch (\Throwable $e) {
                log_message('error', 'Invitation status update skipped: ' . $e->getMessage());
            }
        }
        $message = (string) ($sent['message'] ?? '');
        if ($message === '') {
            $message = $emailSent
                ? ('Invitation sent to ' . $email . '. Check inbox and spam.')
                : 'Invitation email could not be delivered.';
        }
        if (!$emailSent && $financeUserId > 0) {
            $message = 'Employee saved in Finance. ' . $message;
        }

        return array(
            'success' => $emailSent,
            'message' => $message,
            'employee_reference' => $employeeReference,
            'finance_user_id' => $financeUserId,
            'email_sent' => $emailSent,
            'email_to' => $email,
            'email_delivery' => (string) ($sent['source'] ?? ''),
            'apk_url' => $identity->apkUrl(),
        );
    }

    public function sendBulkInvitations(int $companyId, int $branchId, array $payload, int $actorUserId = 0, string $companyName = ''): array
    {
        $employees = isset($payload['employees']) && is_array($payload['employees']) ? $payload['employees'] : array();
        if (empty($employees) && !empty($payload['finance_user_ids']) && is_array($payload['finance_user_ids'])) {
            $employees = $this->employeesFromIds($companyId, $payload['finance_user_ids']);
        }
        if (empty($employees)) {
            return array('success' => false, 'message' => 'Select at least one employee.');
        }

        $normalized = array();
        foreach ($employees as $employee) {
            if (!is_array($employee)) {
                continue;
            }
            $email = strtolower(trim((string) ($employee['email'] ?? $employee['employee_email'] ?? $employee['work_email'] ?? '')));
            $name = trim((string) ($employee['name'] ?? $employee['display_name'] ?? ''));
            $ref = trim((string) ($employee['employee_reference'] ?? $employee['finance_user_id'] ?? ''));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $normalized[] = array(
                'employee_reference' => $ref,
                'name' => $name,
                'email' => $email,
            );
        }
        if (empty($normalized)) {
            return array('success' => false, 'message' => 'A valid employee email is required.');
        }

        $emailPayloads = array();
        $results = array();
        $sent = 0;
        $failed = 0;
        $skipped = 0;
        $resend = !empty($payload['resend']);
        foreach ($normalized as $employee) {
            $one = $this->sendEmployeeInvitation($companyId, $branchId, array(
                'email' => $employee['email'],
                'display_name' => $employee['name'],
                'finance_user_id' => (int) ($employee['employee_reference'] ?? 0),
                'employee_reference' => (string) ($employee['employee_reference'] ?? ''),
            ), $actorUserId, $companyName, $resend);
            $results[] = $one;
            if (!empty($one['skipped'])) {
                $skipped++;
                continue;
            }
            if (empty($one['success'])) {
                $failed++;
                continue;
            }
            $sent++;
            if (!empty($one['email_payload']) && is_array($one['email_payload'])) {
                $emailPayloads[] = $one['email_payload'];
            }
        }
        $message = $sent . ' invitation' . ($sent === 1 ? '' : 's') . ' sent.';
        if ($skipped > 0) {
            $message .= ' ' . $skipped . ' verified employee' . ($skipped === 1 ? '' : 's') . ' skipped.';
        }
        if ($failed > 0) {
            $message .= ' ' . $failed . ' invitation' . ($failed === 1 ? '' : 's') . ' could not be delivered.';
            $firstFailure = '';
            foreach ($results as $one) {
                if (empty($one['success']) && empty($one['skipped']) && !empty($one['message'])) {
                    $firstFailure = (string) $one['message'];
                    break;
                }
            }
            if ($sent === 0 && $firstFailure !== '') {
                $message = $firstFailure;
            }
        }

        return array(
            'success' => $sent > 0 || ($failed === 0 && $skipped > 0),
            'message' => $message,
            'sent' => $sent,
            'failed' => $failed,
            'skipped' => $skipped,
            'results' => $results,
            'email_payloads' => $emailPayloads,
        );
    }

    public function getEmployeeIdentityStatus(int $companyId, string $employeeReference, string $email): array
    {
        $identity = new FinanceEfactorIdentityApiService();
        $result = $identity->getIdentityStatus($employeeReference, $email, $companyId);
        if (empty($result['api_available'])) {
            return array(
                'unavailable' => true,
                'api_available' => false,
                'message' => 'Unable to verify eFactor identity right now.',
            );
        }
        $data = is_array($result['data'] ?? null) ? $result['data'] : array();
        $data['api_available'] = true;
        $data['message'] = (string) ($result['message'] ?? 'Identity status loaded.');
        return $data;
    }

    public function getEmployeeDetails(int $companyId, int $branchId, int $financeUserId, int $erpUserId = 0, string $email = ''): array
    {
        $page = $this->getPageData($companyId, $branchId, false);
        $match = null;
        $email = strtolower(trim($email));
        foreach ($page['users'] as $user) {
            if ($financeUserId > 0 && (int) ($user['finance_user_id'] ?? 0) === $financeUserId) {
                $match = $user;
                break;
            }
            if ($erpUserId > 0 && (int) ($user['erp_user_id'] ?? 0) === $erpUserId) {
                $match = $user;
                break;
            }
            if ($email !== '' && strtolower((string) ($user['work_email'] ?? '')) === $email) {
                $match = $user;
                break;
            }
        }
        if (!$match) {
            $row = $this->findFinanceUser($companyId, $financeUserId, $email, 0);
            if ($row) {
                $match = array(
                    'finance_user_id' => (int) ($row['id'] ?? 0),
                    'erp_user_id' => $erpUserId,
                    'external_user_id' => (int) (($row['external_user_id'] ?? 0) ?: ($row['user_id'] ?? 0)),
                    'display_name' => (string) ($row['display_name'] ?? ''),
                    'work_email' => (string) (($row['work_email'] ?? '') ?: ($row['external_email'] ?? '')),
                    'phone' => (string) ($row['phone'] ?? ''),
                    'department' => (string) ($row['department'] ?? ''),
                    'designation' => (string) (($row['designation'] ?? '') ?: ($row['role_title'] ?? '')),
                    'role_title' => (string) ($row['role_title'] ?? ''),
                    'branch_id' => (int) ($row['branch_id'] ?? 0),
                    'status' => (string) ($row['status'] ?? 'active'),
                    'can_login' => (int) ($row['can_login'] ?? 1),
                    'identity_status' => (string) ($row['identity_status'] ?? ''),
                    'invitation_status' => (string) ($row['invitation_status'] ?? ''),
                    'role_ids_array' => array(),
                    'role_names' => '',
                );
            }
        }
        if ($match) {
            $match = $this->hydrateEmployeeFromFinance($match, $companyId);
        }
        return array(
            'employee' => $match,
            'apk_url' => $page['apk_url'] ?? '',
        );
    }

    private function hydrateEmployeeFromFinance(array $user, int $companyId): array
    {
        $financeUserId = (int) ($user['finance_user_id'] ?? 0);
        $email = strtolower(trim((string) ($user['work_email'] ?? $user['external_email'] ?? '')));
        $row = $this->findFinanceUser($companyId, $financeUserId, $email, (int) ($user['external_user_id'] ?? 0));
        if (!$row) {
            return $this->decorateIdentityDisplay($user);
        }
        $user['finance_user_id'] = (int) ($row['id'] ?? $financeUserId);
        foreach (array('display_name', 'phone', 'department', 'status', 'identity_status', 'invitation_status') as $key) {
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') {
                $user[$key] = $row[$key];
            }
        }
        $workEmail = trim((string) (($row['work_email'] ?? '') ?: ($row['external_email'] ?? '')));
        if ($workEmail !== '') {
            $user['work_email'] = $workEmail;
        }
        $designation = trim((string) (($row['designation'] ?? '') ?: ($row['role_title'] ?? '')));
        if ($designation !== '') {
            $user['designation'] = $designation;
            $user['role_title'] = $designation;
        }
        if (!empty($row['branch_id'])) {
            $user['branch_id'] = (int) $row['branch_id'];
        }
        if (isset($row['can_login'])) {
            $user['can_login'] = (int) $row['can_login'];
        }
        $factorId = (int) (($row['external_user_id'] ?? 0) ?: ($row['user_id'] ?? 0));
        if ($factorId > 0) {
            $user['external_user_id'] = $factorId;
            $user['main_user_id'] = $factorId;
        }
        try {
            $rolesQ = $this->financeDb()->table('finance_user_roles fur')
                ->select('fur.role_id, fr.role_name')
                ->join('finance_roles fr', 'fr.id = fur.role_id', 'left')
                ->where('fur.user_id', (int) $user['finance_user_id'])
                ->where('fur.status', 'active');
            if ($this->financeTableHasColumn('finance_user_roles', 'brand_id')
                && !$this->financeTableHasColumn('finance_user_roles', 'company_id')) {
                $brand = $this->resolveFactorBrandFromCompany($companyId);
                if ($brand !== '') {
                    $rolesQ->where('fur.brand_id', $brand);
                }
            } else {
                $rolesQ->where('fur.company_id', $companyId);
            }
            $roles = $rolesQ->get()->getResultArray();
            $ids = array();
            $names = array();
            foreach ($roles as $role) {
                $rid = (int) ($role['role_id'] ?? 0);
                if ($rid > 0) {
                    $ids[] = $rid;
                }
                $name = trim((string) ($role['role_name'] ?? ''));
                if ($name !== '') {
                    $names[] = $name;
                }
            }
            if (!empty($ids)) {
                $user['role_ids_array'] = $ids;
                $user['role_id'] = $ids[0];
            }
            if (!empty($names)) {
                $user['role_names'] = implode(', ', $names);
            }
        } catch (\Throwable $e) {
        }
        return $this->decorateIdentityDisplay($user);
    }

    public function updateEmployee(int $companyId, int $branchId, array $payload, int $actorUserId = 0): array
    {
        $email = strtolower(trim((string) ($payload['email'] ?? $payload['work_email'] ?? '')));
        $factorId = (int) ($payload['external_user_id'] ?? $payload['factor_user_id'] ?? 0);
        $financeUserId = (int) ($payload['finance_user_id'] ?? 0);
        $existing = $this->findFinanceUser($companyId, $financeUserId, $email, $factorId);
        $financeUserId = (int) ($existing['id'] ?? 0);

        $name = trim((string) ($payload['display_name'] ?? $payload['full_name'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $department = trim((string) ($payload['department'] ?? ''));
        $designation = trim((string) ($payload['designation'] ?? $payload['role_title'] ?? ''));
        $status = strtolower(trim((string) ($payload['status'] ?? 'active')));
        $nextBranchId = (int) ($payload['branch_id'] ?? $branchId);
        if (!in_array($status, array('active', 'inactive'), true)) {
            $status = 'active';
        }
        if ($name === '') {
            return array('success' => false, 'message' => 'Employee name is required.');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'A valid email address is required.');
        }

        if ($financeUserId <= 0) {
            $erpUserId = (int) ($payload['erp_user_id'] ?? 0);
            $saved = $this->savePendingEmployee($companyId, $nextBranchId > 0 ? $nextBranchId : $branchId, array(
                'email' => $email,
                'display_name' => $name,
                'phone' => $phone,
                'department' => $department,
                'designation' => $designation,
                'external_user_id' => $factorId,
                'branch_id' => $nextBranchId > 0 ? $nextBranchId : $branchId,
                'status' => $status,
                'can_login' => array_key_exists('can_login', $payload) ? (!empty($payload['can_login']) ? 1 : 0) : 1,
                'role_id' => (int) ($payload['role_id'] ?? 0),
            ), array(
                'identity_status' => ($erpUserId > 0 || strtolower((string) ($payload['identity_status'] ?? '')) === 'verified')
                    ? 'verified'
                    : 'PENDING_VERIFICATION',
            ));
            if (empty($saved['success']) || empty($saved['finance_user_id'])) {
                return array('success' => false, 'message' => (string) ($saved['message'] ?? 'Employee could not be saved in Finance.'));
            }
            $financeUserId = (int) $saved['finance_user_id'];
            $existing = $this->findFinanceUser($companyId, $financeUserId, $email, $factorId);
        }

        $db = $this->financeDb();
        if (!$existing) {
            $existingQuery = $db->table('finance_users')->where('id', $financeUserId);
            $this->scopeFinanceUsersByCompany($existingQuery, $companyId);
            $existing = $existingQuery->get()->getRowArray();
        }
        if (!$existing) {
            return array('success' => false, 'message' => 'Employee was not found in this company.');
        }

        $duplicateQuery = $db->table('finance_users')
            ->where('id !=', $financeUserId)
            ->groupStart()
            ->where('work_email', $email)
            ->orWhere('external_email', $email)
            ->groupEnd();
        $this->scopeFinanceUsersByCompany($duplicateQuery, $companyId);
        $duplicate = $duplicateQuery->get()->getRowArray();
        if ($duplicate) {
            return array('success' => false, 'message' => 'Another employee already uses that email.');
        }

        $oldEmail = strtolower(trim((string) (($existing['work_email'] ?? '') ?: ($existing['external_email'] ?? ''))));
        $now = date('Y-m-d H:i:s');
        $row = array(
            'display_name' => $name,
            'work_email' => $email,
            'external_email' => $email,
            'status' => $status,
            'updated_at' => $now,
        );
        if ($this->financeUsersHasColumn('phone')) {
            $row['phone'] = $phone;
        }
        if ($this->financeUsersHasColumn('department')) {
            $row['department'] = $department;
        }
        if ($this->financeUsersHasColumn('role_title')) {
            $row['role_title'] = $designation;
        }
        if ($this->financeUsersHasColumn('designation')) {
            $row['designation'] = $designation;
        }
        if ($this->financeUsersHasColumn('user_name')) {
            $row['user_name'] = $name;
        }
        if ($this->financeUsersHasColumn('branch_id') && $nextBranchId > 0) {
            $row['branch_id'] = $nextBranchId;
        }
        if ($this->financeUsersHasColumn('can_login') && array_key_exists('can_login', $payload)) {
            $row['can_login'] = 0;
        }
        $row = $this->applyFactorBrandBranchFromMap($row, $companyId, $nextBranchId > 0 ? $nextBranchId : $branchId);

        $upd = $db->table('finance_users')->where('id', $financeUserId);
        $this->scopeFinanceUsersByCompany($upd, $companyId);
        $upd->update($row);
        $this->updateErpContact(
            (int) ($payload['erp_user_id'] ?? 0),
            (int) ($factorId ?: (($existing['external_user_id'] ?? 0) ?: ($existing['user_id'] ?? 0))),
            $email,
            $name,
            $phone,
            $companyId
        );

        $roleId = (int) ($payload['role_id'] ?? 0);
        if ($roleId > 0) {
            try {
                (new FinanceRolesPermissionsModel())->assignUserRole($companyId, $nextBranchId, $financeUserId, $roleId);
            } catch (\Throwable $e) {
                log_message('error', 'Employee Directory role assign skipped: ' . $e->getMessage());
            }
        }

        $invitationNote = '';
        $inviteStatus = strtolower(trim((string) ($existing['invitation_status'] ?? $payload['invitation_status'] ?? '')));
        $identityStatus = strtolower(trim((string) ($existing['identity_status'] ?? $payload['identity_status'] ?? '')));
        $emailChanged = $oldEmail !== '' && $oldEmail !== $email;
        $pendingInvite = in_array($inviteStatus, array('pending', 'expired', 'failed'), true)
            || in_array($identityStatus, array('invitation_sent', 'not_registered', 'invitation_expired'), true);
        if ($emailChanged && $pendingInvite) {
            $invitationNote = ' Finance record updated. Use Resend to send the invitation to the corrected email.';
        }

        $factorId = (int) ($payload['external_user_id'] ?? $payload['factor_user_id'] ?? $existing['external_user_id'] ?? $existing['user_id'] ?? 0);
        $payload['external_user_id'] = $factorId;
        $payload['email'] = $email;
        $payload['phone'] = $phone;
        $verified = $this->verifiedFactorForPayload($companyId, $payload);
        $wantsGrant = !empty($payload['can_login']);
        if (empty($verified['verified'])) {
            $this->setFinanceCanLogin($financeUserId, 0);
            if ($wantsGrant) {
                return array(
                    'success' => false,
                    'message' => !empty($verified['unavailable'])
                        ? 'Employee saved in Finance. eFactor could not be verified, so Finance access was not saved.'
                        : 'Employee saved in Finance. Finance access stays off until the eFactor account is verified.',
                    'finance_user_id' => $financeUserId,
                    'identity_status' => $identityStatus !== '' ? $identityStatus : 'not_registered',
                );
            }
            return array(
                'success' => true,
                'message' => 'Employee details saved in Finance.' . $invitationNote,
                'finance_user_id' => $financeUserId,
                'email' => $email,
                'display_name' => $name,
                'identity_status' => $identityStatus !== '' ? $identityStatus : 'not_registered',
            );
        }

        $saved = array(
            'finance_user_id' => $financeUserId,
            'email' => $email,
            'display_name' => $name,
            'identity_status' => 'verified',
        );
        $revokeExisting = !$wantsGrant && (int) ($existing['can_login'] ?? 0) === 1;
        $finished = $this->finishVerifiedModuleAccess($companyId, $actorUserId, $saved, $payload, $verified, $revokeExisting);
        if (!empty($finished['success'])) {
            $finished['message'] = (string) ($finished['message'] ?? 'Employee details saved.') . $invitationNote;
        }
        return $finished;
    }

    public function applyIdentityLinked(array $payload): array
    {
        $companyId = (int) ($payload['company_id'] ?? 0);
        $employeeReference = (int) ($payload['employee_reference'] ?? 0);
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $canonical = strtoupper(trim((string) ($payload['factor_id'] ?? '')));
        $mainUserId = (int) ($payload['main_user_id'] ?? 0);

        $this->ensureIdentityCacheColumns();
        $db = $this->financeDb();
        $builder = $db->table('finance_users');
        $this->scopeFinanceUsersByCompany($builder, $companyId > 0 ? $companyId : 1);
        if ($employeeReference > 0) {
            $builder->groupStart()->where('id', $employeeReference);
            if ($email !== '') {
                $builder->orWhere('work_email', $email)->orWhere('external_email', $email);
            }
            $builder->groupEnd();
        } elseif ($email !== '') {
            $builder->groupStart()->where('work_email', $email)->orWhere('external_email', $email)->groupEnd();
        } else {
            return array('success' => false, 'message' => 'Employee reference is required.');
        }
        $row = $builder->get()->getRowArray();
        if (!$row) {
            return array('success' => false, 'message' => 'Employee could not be linked.');
        }

        $financeUserId = (int) $row['id'];
        $companyId = (int) ($row['company_id'] ?? $companyId);
        $existingIdentity = strtolower(trim((string) ($row['identity_status'] ?? '')));
        $nextIdentity = $existingIdentity === 'verified' ? 'verified' : 'needs_verify';
        if ($mainUserId <= 0 && $canonical !== '' && ctype_digit(ltrim($canonical, 'U'))) {
            $mainUserId = (int) preg_replace('/\D+/', '', $canonical);
        }
        $this->cacheIdentityFields($financeUserId, $companyId, array(
            'identity_status' => $nextIdentity,
            'invitation_status' => $existingIdentity === 'verified' ? (string) ($row['invitation_status'] ?? '') : 'accepted',
            'main_user_id' => $mainUserId,
            'last_login_at' => $payload['last_login_at'] ?? date('Y-m-d H:i:s'),
            'first_login_at' => $payload['first_login_at'] ?? date('Y-m-d H:i:s'),
        ));

        $autoProvision = array(
            'attempted' => false,
            'success' => false,
            'pending' => false,
            'message' => 'Factor identity linked. Finance access is saved only when the owner ticks it after verification.',
        );

        return array(
            'success' => true,
            'finance_user_id' => $financeUserId,
            'employee_reference' => (string) $financeUserId,
            'main_user_id' => $mainUserId,
            'identity_status' => $nextIdentity,
            'auto_provision' => $autoProvision,
        );
    }

    public function offboardEmployee(int $companyId, int $financeUserId, int $actorExternalUserId = 0, array $payload = array()): array
    {
        $financeUserId = (int) $financeUserId;
        $companyId = $companyId > 0 ? $companyId : 1;
        $email = strtolower(trim((string) ($payload['email'] ?? $payload['work_email'] ?? '')));
        $externalFromPayload = (int) ($payload['external_user_id'] ?? $payload['factor_user_id'] ?? 0);
        $erpUserId = (int) ($payload['erp_user_id'] ?? 0);
        $existing = $this->findFinanceUser($companyId, $financeUserId, $email, $externalFromPayload);
        $financeUserId = (int) ($existing['id'] ?? 0);
        $targetExternal = (int) ($existing['external_user_id'] ?? $existing['user_id'] ?? $externalFromPayload);
        if ($email === '' && is_array($existing)) {
            $email = strtolower(trim((string) (($existing['work_email'] ?? '') ?: ($existing['external_email'] ?? ''))));
        }

        if ($financeUserId <= 0 && $targetExternal <= 0 && $email === '') {
            return array('success' => false, 'message' => 'Employee could not be identified for delete.');
        }

        $db = $this->financeDb();
        $alreadyOffboarded = $existing && $this->financeUsersHasColumn('deleted_at') && !empty($existing['deleted_at']) && $existing['deleted_at'] !== '0000-00-00 00:00:00';

        if ($actorExternalUserId > 0 && $targetExternal > 0 && $targetExternal === $actorExternalUserId) {
            return array('success' => false, 'message' => 'You cannot delete your own employee record.');
        }

        if ($financeUserId > 0 && empty($alreadyOffboarded)) {
            $roleKeys = $this->employeeRoleKeys($companyId, $financeUserId);
            $isAdminEmployee = false;
            foreach ($roleKeys as $roleKey) {
                if (in_array($roleKey, array('owner', 'admin', 'super_admin', 'finance_admin', 'company_admin', 'brand_admin'), true)) {
                    $isAdminEmployee = true;
                    break;
                }
            }
            if ($isAdminEmployee && $this->countActiveCompanyAdmins($companyId, $financeUserId) < 1) {
                return array('success' => false, 'message' => 'Cannot delete the last Owner/Admin for this company.');
            }
        }

        $erpResult = (new FinanceErpUserProvisionService())->revokeFinanceCompanyAccess(
            $targetExternal,
            $companyId,
            $actorExternalUserId,
            $erpUserId,
            $email
        );
        if (empty($erpResult['success'])) {
            return array(
                'success' => false,
                'message' => 'Employee was not removed because ERP Finance access could not be revoked.',
                'erp' => $erpResult,
            );
        }

        if ($financeUserId <= 0 || !empty($alreadyOffboarded)) {
            return array(
                'success' => true,
                'message' => !empty($alreadyOffboarded)
                    ? 'Finance employee was already offboarded. Finance and ERP Finance access are inactive. The eFactor account was not deleted.'
                    : 'ERP Finance module access is inactive. No active Finance employee row was left. The eFactor account was not deleted.',
                'finance_user_id' => $financeUserId,
                'external_user_id' => $targetExternal,
                'factor_db_writes' => 0,
                'erp' => $erpResult,
            );
        }

        $now = date('Y-m-d H:i:s');
        try {
            if ($db->tableExists('finance_user_roles')) {
                $db->table('finance_user_roles')
                    ->where('company_id', $companyId)
                    ->where('user_id', $financeUserId)
                    ->delete();
            }
            if ($db->tableExists('finance_user_settings')) {
                try {
                    $db->table('finance_user_settings')->where('user_id', $financeUserId)->delete();
                } catch (\Throwable $e) {
                }
            }
            if ($db->tableExists('finance_user_directory_profiles')) {
                try {
                    $db->table('finance_user_directory_profiles')
                        ->where('company_id', $companyId)
                        ->groupStart()
                        ->where('finance_user_id', $financeUserId)
                        ->orWhere('external_user_id', $targetExternal)
                        ->groupEnd()
                        ->delete();
                } catch (\Throwable $e) {
                }
            }

            $update = array(
                'status' => 'inactive',
                'updated_at' => $now,
            );
            if ($this->financeUsersHasColumn('can_login')) {
                $update['can_login'] = 0;
            }
            if ($this->financeUsersHasColumn('deleted_at')) {
                $update['deleted_at'] = $now;
            }
            $off = $db->table('finance_users')->where('id', $financeUserId);
            $this->scopeFinanceUsersByCompany($off, $companyId);
            $off->update($update);
        } catch (\Throwable $e) {
            log_message('error', 'Finance employee offboard failed after ERP revoke: ' . $e->getMessage());
            return array(
                'success' => false,
                'message' => 'ERP Finance access was revoked, but the Finance employee could not be offboarded. Try Delete again.',
            );
        }

        return array(
            'success' => true,
            'message' => 'Employee offboarded. Finance status is inactive and ERP Finance access is inactive. The eFactor account was not deleted.',
            'finance_user_id' => $financeUserId,
            'external_user_id' => $targetExternal,
            'factor_db_writes' => 0,
            'erp' => $erpResult,
        );
    }

    private function enrichUsersWithIdentity(array $users, int $companyId, bool $forceRefresh): array
    {
        $identity = new FinanceEfactorIdentityApiService();
        $employees = array();
        foreach ($users as $user) {
            $employees[] = array(
                'employee_reference' => (string) ($user['finance_user_id'] ?? ''),
                'email' => (string) ($user['work_email'] ?? ''),
                'phone' => (string) ($user['phone'] ?? ''),
                'name' => (string) ($user['display_name'] ?? ''),
            );
        }
        $result = $identity->getBulkIdentityStatus($companyId, $employees);
        $meta = array(
            'api_available' => !empty($result['api_available']),
            'refreshed' => $forceRefresh,
        );
        if (empty($result['api_available'])) {
            $meta['message'] = 'Unable to verify eFactor identity right now.';
            foreach ($users as $i => $user) {
                $users[$i] = $this->decorateIdentityDisplay($user);
            }
            return array('users' => $users, 'meta' => $meta);
        }

        $byRef = array();
        $byEmail = array();
        foreach ((array) (($result['data']['employees'] ?? $result['data']['users'] ?? array())) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $ref = trim((string) ($row['employee_reference'] ?? ''));
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            if ($ref !== '' && $ref !== '0') {
                $byRef[$ref] = $row;
            }
            if ($email !== '') {
                $byEmail[$email] = $row;
            }
        }

        foreach ($users as $i => $user) {
            $ref = (string) ($user['finance_user_id'] ?? '');
            $email = strtolower(trim((string) ($user['work_email'] ?? '')));
            $row = array();
            if ($ref !== '' && $ref !== '0' && isset($byRef[$ref])) {
                $row = $byRef[$ref];
            } elseif ($email !== '' && isset($byEmail[$email])) {
                $row = $byEmail[$email];
            }
            $samePerson = false;
            $mainUserId = 0;
            $currentStatus = strtolower(trim((string) ($user['identity_status'] ?? '')));
            if (!empty($row)) {
                $rowEmail = strtolower(trim((string) ($row['email'] ?? '')));
                $rowRef = trim((string) ($row['employee_reference'] ?? ''));
                $mainUserId = (int) ($row['main_user_id'] ?? 0);
                $emailMatches = $email !== '' && $rowEmail !== '' && $rowEmail === $email;
                $refMatches = $ref !== '' && $ref !== '0' && $rowRef !== '' && $rowRef === $ref;
                $samePerson = $emailMatches || ($email === '' && $refMatches);
                if ($email !== '' && !$emailMatches) {
                    $row = array();
                    $samePerson = false;
                }
            }
            if (!empty($row) && !empty($samePerson)) {
                $hasLoggedIn = !empty($row['has_logged_in']);
                $accountExists = !empty($row['account_exists']);
                $user['first_login_at'] = $row['first_login_at'] ?? $user['first_login_at'] ?? null;
                $user['last_login_at'] = $row['last_login_at'] ?? $user['last_login_at'] ?? null;
                $user['account_exists'] = $accountExists;
                $user['has_logged_in'] = $hasLoggedIn;
                $user['account_status'] = $row['account_status'] ?? null;
                if ($mainUserId > 0) {
                    $user['external_user_id'] = $mainUserId;
                    $user['main_user_id'] = $mainUserId;
                }
                $inErp = !empty($user['erp_user_id']) || (string) ($user['source'] ?? '') === 'erp_db';
                if ($inErp || $currentStatus === 'verified') {
                    $user['identity_status'] = 'verified';
                } elseif ($currentStatus !== 'verified' && $accountExists) {
                    $user['identity_status'] = 'needs_verify';
                    $user['invitation_status'] = $hasLoggedIn ? 'accepted' : (string) ($user['invitation_status'] ?: 'pending');
                }
                if (!empty($user['finance_user_id'])) {
                    $this->cacheIdentityFields((int) $user['finance_user_id'], $companyId, array(
                        'identity_status' => (string) ($user['identity_status'] ?? ''),
                        'invitation_status' => (string) ($user['invitation_status'] ?? ''),
                        'first_login_at' => $user['first_login_at'],
                        'last_login_at' => $user['last_login_at'],
                        'main_user_id' => $mainUserId > 0 ? $mainUserId : 0,
                    ));
                }
            } elseif ($email !== '') {
                $inErp = !empty($user['erp_user_id']) || (string) ($user['source'] ?? '') === 'erp_db' || $currentStatus === 'verified';
                if (!$inErp) {
                    $user['external_user_id'] = 0;
                    $user['main_user_id'] = 0;
                    $user['first_login_at'] = null;
                    $user['last_login_at'] = null;
                }
            }
            $users[$i] = $this->decorateIdentityDisplay($user);
        }

        return array('users' => $users, 'meta' => $meta);
    }

    private function decorateIdentityDisplay(array $user): array
    {
        $canonical = strtoupper(trim((string) ($user['canonical_factor_id'] ?? '')));
        $user['canonical_factor_id'] = $canonical;
        $mainUserId = (int) ($user['external_user_id'] ?? $user['main_user_id'] ?? 0);
        $user['main_user_id'] = $mainUserId;
        $user['factor_id_display'] = $mainUserId > 0 ? (string) $mainUserId : '—';
        $identity = strtolower((string) ($user['identity_status'] ?? ''));
        $invite = strtolower((string) ($user['invitation_status'] ?? ''));
        $login = strtolower((string) ($user['login_status'] ?? ''));
        $inErp = !empty($user['erp_user_id']) || (string) ($user['source'] ?? '') === 'erp_db';
        $label = 'Not Registered';
        if ($identity === 'verified' || $inErp) {
            $identity = 'verified';
            $user['identity_status'] = 'verified';
            $label = 'Verified User';
        } elseif ($identity === 'needs_verify' || (!empty($user['account_exists']) && $mainUserId > 0 && !$inErp)) {
            $label = 'Needs to Verify';
        } elseif ($login === 'logged_in' || $identity === 'logged_in') {
            $label = 'Needs to Verify';
        } elseif ($invite === 'pending' || $identity === 'invitation_sent' || $login === 'waiting_for_app_login') {
            $label = 'Invitation Link Sent';
        } elseif ($invite === 'expired' || $identity === 'invitation_expired') {
            $label = 'Invitation Expired';
        } elseif ($identity === 'never_logged_in' || $login === 'never_logged_in') {
            $label = 'Invitation Link Sent';
        } elseif ($identity === 'account_disabled') {
            $label = 'Account Disabled';
        } elseif ($identity === 'finance_access_pending') {
            $label = 'Finance Access Pending';
        } elseif ($mainUserId > 0 && $identity !== 'not_registered' && $identity !== 'invitation_sent' && $invite !== 'pending') {
            $label = 'Needs to Verify';
        }
        $user['identity_label'] = $label;
        if ($label === 'Invitation Sent' && empty($user['login_status'])) {
            $user['login_status'] = 'waiting_for_app_login';
        }
        $user['login_label'] = $this->loginLabel($user);
        $user['can_invite'] = in_array($label, array('Not Registered', 'Invitation Expired'), true) || $invite === 'failed';
        $user['can_resend'] = in_array($invite, array('pending', 'expired', 'failed'), true) || $label === 'Invitation Link Sent';
        $user['can_confirm'] = $label === 'Needs to Verify';
        $user['finance_access_label'] = !empty($user['can_login']) ? 'Finance module access allowed' : 'Finance module access off';
        return $user;
    }

    private function loginLabel(array $user): string
    {
        $login = strtolower((string) ($user['login_status'] ?? ''));
        if ((string) ($user['identity_label'] ?? '') === 'Needs to Verify') {
            return 'Logged in — confirm Factor ID';
        }
        if ($login === 'logged_in' || !empty($user['has_logged_in'])) {
            return 'Logged In';
        }
        if ($login === 'waiting_for_app_login' || (string) ($user['identity_label'] ?? '') === 'Invitation Link Sent') {
            return 'Waiting for App Login';
        }
        if ($login === 'never_logged_in') {
            return 'Never Logged In';
        }
        return '—';
    }

    private function abbreviateFactorId($canonical)
    {
        $canonical = strtoupper(trim((string) $canonical));
        if ($canonical === '') {
            return '—';
        }
        if (strlen($canonical) <= 12) {
            return $canonical;
        }
        return substr($canonical, 0, 4) . '••••' . substr($canonical, -4);
    }

    /**
     * @param array $payload
     * @return array{verified:bool,unavailable:bool,factor_id:int,user:array}
     */
    private function verifiedFactorForPayload(int $companyId, array &$payload): array
    {
        $email = trim((string) ($payload['email'] ?? $payload['work_email'] ?? ''));
        $typedEmail = strtolower($email);
        $externalUserId = (int) ($payload['external_user_id'] ?? $payload['factor_user_id'] ?? 0);
        $empty = array('verified' => false, 'unavailable' => false, 'factor_id' => 0, 'user' => array());
        if ($externalUserId <= 0 && $typedEmail === '') {
            $payload['external_user_id'] = 0;
            return $empty;
        }
        try {
            $verify = $this->verifyFactorUser(
                $externalUserId,
                $email,
                (string) ($payload['phone'] ?? ''),
                $companyId,
                (string) ($payload['employee_reference'] ?? ''),
                trim((string) ($payload['display_name'] ?? $payload['full_name'] ?? ''))
            );
        } catch (\Throwable $e) {
            $payload['external_user_id'] = 0;
            $payload['can_login'] = 0;
            $empty['unavailable'] = true;
            return $empty;
        }
        if (!empty($verify['unavailable'])) {
            $payload['can_login'] = 0;
            $empty['unavailable'] = true;
            return $empty;
        }
        $user = is_array($verify['user'] ?? null) ? $verify['user'] : array();
        $factorId = (int) ($user['main_user_id'] ?? 0);
        $factorEmail = strtolower(trim((string) ($user['email'] ?? '')));
        $idOk = $externalUserId <= 0 || $factorId === $externalUserId;
        $emailOk = $typedEmail === '' || ($factorEmail !== '' && $typedEmail === $factorEmail);
        if (empty($verify['found']) || empty($verify['usable']) || $factorId <= 0 || !$idOk || !$emailOk) {
            $payload['external_user_id'] = 0;
            $payload['can_login'] = 0;
            return $empty;
        }
        $payload['external_user_id'] = $factorId;
        if ($factorEmail !== '' && ($typedEmail === '' || $typedEmail === $factorEmail)) {
            $payload['email'] = (string) $user['email'];
        }
        return array(
            'verified' => true,
            'unavailable' => false,
            'factor_id' => $factorId,
            'user' => $user,
        );
    }

    /**
     * @param array $saved
     * @param array $payload
     * @param array $verified
     */
    private function finishVerifiedModuleAccess(int $companyId, int $actorUserId, array $saved, array $payload, array $verified, bool $revokeExisting = false): array
    {
        $financeUserId = (int) ($saved['finance_user_id'] ?? 0);
        $factorId = (int) ($verified['factor_id'] ?? $payload['external_user_id'] ?? 0);
        $wantsGrant = !empty($payload['can_login']);
        if ($wantsGrant) {
            $grant = $this->persistFinanceModuleAccess($companyId, $actorUserId, $factorId, $payload, true);
        } elseif ($revokeExisting) {
            $grant = $this->persistFinanceModuleAccess($companyId, $actorUserId, $factorId, $payload, false);
        } else {
            $grant = array('success' => true, 'unchanged' => true, 'access_level' => '');
        }
        if (empty($grant['success'])) {
            $this->setFinanceCanLogin($financeUserId, 0);
            return array(
                'success' => false,
                'message' => 'Employee saved in Finance. Finance access was not saved: ' . (string) ($grant['message'] ?? 'Factor refused the grant.'),
                'finance_user_id' => $financeUserId,
                'external_user_id' => $factorId,
                'identity_status' => 'verified',
            );
        }
        $this->setFinanceCanLogin($financeUserId, $wantsGrant ? 1 : 0);
        $user = is_array($verified['user'] ?? null) ? $verified['user'] : array();
        $this->cacheIdentityFields($financeUserId, $companyId, array(
            'identity_status' => 'verified',
            'invitation_status' => '',
            'main_user_id' => $factorId,
            'first_login_at' => $user['first_login_at'] ?? null,
            'last_login_at' => $user['last_login_at'] ?? null,
        ));
        $saved['success'] = true;
        $saved['external_user_id'] = $factorId;
        $saved['identity_status'] = 'verified';
        $saved['can_login'] = $wantsGrant ? 1 : 0;
        $saved['access_level'] = $wantsGrant ? (string) ($grant['access_level'] ?? '') : '';
        if ($wantsGrant && !empty($grant['unchanged'])) {
            $saved['message'] = 'Employee saved in Finance.';
        } elseif ($wantsGrant) {
            $saved['message'] = 'Employee saved in Finance. Finance access was saved for this verified user.';
        } else {
            $saved['message'] = 'Employee saved in Finance. Finance access stays off until it is ticked.';
        }
        return $saved;
    }

    private function persistFinanceModuleAccess(int $companyId, int $actorUserId, int $factorUserId, array $payload, bool $grant): array
    {
        $brand = strtoupper(trim((string) ($payload['factor_brand_id'] ?? $payload['brand_id'] ?? '')));
        $branch = trim((string) ($payload['factor_branch_id'] ?? ''));
        if (!preg_match('/^BR[A-Z0-9]+$/', $brand) || !preg_match('/^BH[A-Z0-9]+$/', $branch)) {
            try {
                $map = (new FinanceTenantFactorMapModel())->findByLocalCompany($companyId, $companyId, 0);
                if (!preg_match('/^BR[A-Z0-9]+$/', $brand)) {
                    $brand = strtoupper(trim((string) ($map['factor_brand_id'] ?? '')));
                }
                if (!preg_match('/^BH[A-Z0-9]+$/', $branch)) {
                    $branch = trim((string) ($map['factor_branch_id'] ?? ''));
                }
            } catch (\Throwable $e) {
            }
        }
        if (!preg_match('/^BR[A-Z0-9]+$/', $brand) || !preg_match('/^BH[A-Z0-9]+$/', $branch)) {
            return array('success' => false, 'message' => 'The Factor brand or branch for this Finance company is missing.');
        }
        if ($factorUserId <= 0 || $actorUserId <= 0) {
            return array('success' => false, 'message' => 'A verified Factor user and an acting owner are required.');
        }
        $raw = strtolower(trim((string) ($payload['access_level'] ?? '')));
        $allowed = array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted');
        if ($grant && $raw === '') {
            $check = (new \App\Services\finance\FinanceFactorHttpClient())->checkModuleAccess($factorUserId, $brand, 'finance', $branch);
            $allowed = !empty($check['data']['allowed']);
            if ($allowed) {
                return array('success' => true, 'access_level' => '', 'unchanged' => true, 'message' => '');
            }
            return array('success' => false, 'message' => 'Select a user access level before allowing Finance access.');
        }
        if ($grant && !in_array($raw, $allowed, true)) {
            return array('success' => false, 'message' => 'Select a user access level before allowing Finance access.');
        }
        if ($grant && $raw === 'owner') {
            $owner = new \App\Services\Factor\FactorOwnershipService();
            if (!$owner->isCurrentOwner($factorUserId, $brand)) {
                return array('success' => false, 'message' => 'Owner access can be saved only for the current brand owner.');
            }
        }
        if ($grant) {
            $result = (new \App\Services\Factor\FactorModuleUserOnboardingService())->addToModule(
                $actorUserId,
                $factorUserId,
                $brand,
                $branch,
                'finance',
                array(
                    'module_admin_local' => true,
                    'finance_admin_local' => true,
                    'access_level' => $raw,
                )
            );
            if (empty($result['ok'])) {
                return array('success' => false, 'message' => (string) ($result['message'] ?? 'Factor did not save Finance access.'));
            }
            return array('success' => true, 'access_level' => $raw, 'message' => (string) ($result['message'] ?? ''));
        }
        $result = (new FinanceErpUserProvisionService())->setFinanceModuleAccess(
            $factorUserId,
            $companyId,
            false,
            0,
            'viewer',
            $brand,
            $branch,
            $actorUserId
        );
        if (empty($result['success'])) {
            return array('success' => false, 'message' => (string) ($result['message'] ?? 'Factor did not save Finance access.'));
        }
        return array('success' => true, 'access_level' => $grant ? $raw : '', 'message' => (string) ($result['message'] ?? ''));
    }

    private function setFinanceCanLogin(int $financeUserId, int $canLogin): void
    {
        if ($financeUserId <= 0 || !$this->financeUsersHasColumn('can_login')) {
            return;
        }
        $row = array(
            'can_login' => $canLogin ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($this->financeUsersHasColumn('module_access_status')) {
            $row['module_access_status'] = $canLogin ? 'active' : 'pending';
        }
        $this->writeFinanceUserRow($financeUserId, $row);
    }

    private function savePendingEmployee(int $companyId, int $branchId, array $payload, array $verify): array
    {
        $this->ensureIdentityCacheColumns();
        $this->ensureUnregisteredUserIdAllowed();
        $email = strtolower(trim((string) ($payload['email'] ?? $payload['work_email'] ?? '')));
        $name = trim((string) ($payload['display_name'] ?? $payload['full_name'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
            return array('success' => false, 'message' => 'Name and a valid email are required.');
        }
        $db = $this->financeDb();
        $now = date('Y-m-d H:i:s');
        $saveBranchId = (int) ($payload['branch_id'] ?? $branchId);
        if ($saveBranchId < 0) {
            $saveBranchId = 0;
        }
        $status = strtolower(trim((string) ($payload['status'] ?? 'active')));
        if (!in_array($status, array('active', 'inactive', 'suspended'), true)) {
            $status = 'active';
        }
        $existingQ = $db->table('finance_users');
        $this->scopeFinanceUsersByCompany($existingQ, $companyId);
        $existing = $existingQ
            ->groupStart()
            ->where('work_email', $email)
            ->orWhere('external_email', $email)
            ->groupEnd()
            ->get()
            ->getRowArray();
        $factorId = (int) ($payload['external_user_id'] ?? 0);
        if ($factorId <= 0) {
            $factorId = 0;
        }
        if (!is_array($existing) && $factorId > 0) {
            $builder = $db->table('finance_users');
            $this->scopeFinanceUsersByCompany($builder, $companyId);
            $builder->groupStart();
            if ($this->financeUsersHasColumn('external_user_id')) {
                $builder->where('external_user_id', $factorId);
            } else {
                $builder->where('user_id', $factorId);
            }
            if ($this->financeUsersHasColumn('user_id')) {
                $builder->orWhere('user_id', $factorId);
            }
            $existing = $builder->groupEnd()->get()->getRowArray();
        }

        $row = array(
            'display_name' => $name,
            'updated_at' => $now,
        );
        if ($this->financeUsersHasColumn('company_id')) {
            $row['company_id'] = $companyId;
        }
        if ($this->financeUsersHasColumn('work_email')) {
            $row['work_email'] = $email;
        }
        if ($this->financeUsersHasColumn('external_email')) {
            $row['external_email'] = $email;
        }
        if ($this->financeUsersHasColumn('phone')) {
            $row['phone'] = trim((string) ($payload['phone'] ?? ''));
        }
        if ($this->financeUsersHasColumn('department')) {
            $row['department'] = trim((string) ($payload['department'] ?? ''));
        }
        $designation = trim((string) ($payload['designation'] ?? $payload['role_title'] ?? ''));
        if ($this->financeUsersHasColumn('role_title')) {
            $row['role_title'] = $designation;
        }
        if ($this->financeUsersHasColumn('designation')) {
            $row['designation'] = $designation;
        }
        if ($this->financeUsersHasColumn('status')) {
            $row['status'] = $status;
        }
        if ($this->financeUsersHasColumn('user_name')) {
            $row['user_name'] = $name;
        }
        $existingStatus = is_array($existing) ? strtolower(trim((string) ($existing['identity_status'] ?? ''))) : '';
        $existingUserId = is_array($existing) ? (int) ($existing['user_id'] ?? 0) : 0;
        $existingExt = is_array($existing) ? (int) ($existing['external_user_id'] ?? 0) : 0;
        $existingDeletedAt = is_array($existing) ? (string) ($existing['deleted_at'] ?? '') : '';
        $restoringOffboarded = $existingDeletedAt !== '' && $existingDeletedAt !== '0000-00-00 00:00:00';
        if ($restoringOffboarded) {
            if ($this->financeUsersHasColumn('deleted_at')) {
                $row['deleted_at'] = null;
            }
            if ($this->financeUsersHasColumn('status')) {
                $row['status'] = 'active';
            }
        }
        $nextStatus = strtolower(trim((string) ($verify['identity_status'] ?? '')));
        if ($existingStatus === 'verified') {
            $rowStatus = 'verified';
        } elseif ($nextStatus === 'needs_verify' && $factorId > 0) {
            $rowStatus = 'needs_verify';
        } elseif ($existingStatus === 'invitation_sent' || $existingStatus === 'needs_verify') {
            $rowStatus = $existingStatus;
        } elseif ($nextStatus === 'verified') {
            $rowStatus = 'verified';
        } elseif ($nextStatus === 'pending_verification' || $nextStatus === 'not_registered' || $nextStatus === '') {
            $rowStatus = 'PENDING_VERIFICATION';
        } elseif ($nextStatus !== '' && $nextStatus !== 'needs_verify') {
            $rowStatus = strtoupper($nextStatus) === 'PENDING_VERIFICATION' ? 'PENDING_VERIFICATION' : $nextStatus;
        } else {
            $rowStatus = 'PENDING_VERIFICATION';
        }
        if ($this->financeUsersHasColumn('can_login')) {
            $row['can_login'] = 0;
        }
        if ($this->financeUsersHasColumn('provisioning_status')) {
            $row['provisioning_status'] = ($rowStatus === 'verified') ? 'active' : 'PENDING_VERIFICATION';
        }
        if ($this->financeUsersHasColumn('module_access_status')) {
            $row['module_access_status'] = 'pending';
        }
        if ($this->financeUsersHasColumn('identity_status')) {
            $row['identity_status'] = $rowStatus;
        }
        if ($this->financeUsersHasColumn('invitation_status')) {
            $row['invitation_status'] = (string) ($verify['invitation_status'] ?? (is_array($existing) ? ($existing['invitation_status'] ?? '') : ''));
        }
        if ($factorId > 0) {
            if ($this->financeUsersHasColumn('external_user_id')) {
                $row['external_user_id'] = $factorId;
            }
            if ($this->financeUsersHasColumn('user_id')) {
                $row['user_id'] = $factorId;
            }
        } else {
            // Not Registered: store NULL, never 0 (unique user_id/company/branch).
            if ($this->financeUsersHasColumn('external_user_id') && $existingExt <= 0) {
                $row['external_user_id'] = null;
            }
            if ($this->financeUsersHasColumn('user_id') && $existingUserId <= 0) {
                $row['user_id'] = null;
            }
        }
        if ($this->financeUsersHasColumn('branch_id')) {
            $existingBranch = is_array($existing) ? trim((string) ($existing['branch_id'] ?? '')) : '';
            if ($existingBranch !== '' && preg_match('/^BH[A-Z0-9]+$/', $existingBranch)) {
                $row['branch_id'] = $existingBranch;
            } elseif ($saveBranchId > 0) {
                $row['branch_id'] = (string) $saveBranchId;
            }
        }
        if ($this->financeUsersHasColumn('role') && (!is_array($existing) || empty($existing['role']))) {
            $row['role'] = 'finance_user';
        }
        if ($this->financeUsersHasColumn('user_type') && (!is_array($existing) || empty($existing['user_type']))) {
            $row['user_type'] = 'finance_user';
        }
        $row = $this->applyFactorBrandBranchFromMap($row, $companyId, $saveBranchId);

        $id = 0;
        try {
            if (is_array($existing) && !empty($existing['id'])) {
                $this->writeFinanceUserRow((int) $existing['id'], $row);
                $id = (int) $existing['id'];
            } else {
                $row['created_at'] = $now;
                $id = $this->insertFinanceUserRow($row);
            }
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if ($factorId <= 0 && (stripos($msg, 'Duplicate') !== false || stripos($msg, 'uq_finance_user') !== false)) {
                unset($row['user_id'], $row['external_user_id']);
                try {
                    if (is_array($existing) && !empty($existing['id'])) {
                        $this->writeFinanceUserRow((int) $existing['id'], $row);
                        $id = (int) $existing['id'];
                    } else {
                        if (empty($row['created_at'])) {
                            $row['created_at'] = $now;
                        }
                        $id = $this->insertFinanceUserRow($row);
                    }
                } catch (\Throwable $e2) {
                    return array('success' => false, 'message' => 'Employee could not be saved in Finance: ' . $e2->getMessage());
                }
            } else {
                return array('success' => false, 'message' => 'Employee could not be saved in Finance: ' . $msg);
            }
        }
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Employee could not be saved in Finance.');
        }

        $roleId = (int) ($payload['role_id'] ?? 0);
        if ($roleId > 0 && $id > 0) {
            try {
                (new FinanceRolesPermissionsModel())->assignUserRole($companyId, $saveBranchId, $id, $roleId);
            } catch (\Throwable $e) {
                log_message('error', 'Pending employee role assign skipped: ' . $e->getMessage());
            }
        }

        $savedStatus = $rowStatus;
        $message = 'Employee saved in Finance.';
        if ($savedStatus === 'needs_verify') {
            $message = 'Employee saved in Finance. eFactor account found — Confirm to finish verification. ERP access is not created yet.';
        } elseif ($savedStatus === 'invitation_sent') {
            $message = 'Employee saved in Finance. Invitation is still pending.';
        } else {
            $message = 'Employee saved in Finance. eFactor account is not registered yet — send an app invitation.';
        }

        return array(
            'success' => true,
            'message' => $message,
            'finance_user_id' => $id,
            'employee_reference' => (string) $id,
            'external_user_id' => $factorId,
            'identity_status' => $savedStatus,
            'can_invite' => $savedStatus === 'not_registered' || $savedStatus === 'invitation_expired',
            'role_id' => $roleId,
        );
    }

    private function cacheIdentityFields($financeUserId, int $companyId, array $fields)
    {
        $financeUserId = (int) $financeUserId;
        if ($financeUserId <= 0) {
            return;
        }
        $this->ensureIdentityCacheColumns();
        $db = $this->financeDb();
        $update = array('updated_at' => date('Y-m-d H:i:s'));
        if ($this->financeUsersHasColumn('identity_last_synced_at')) {
            $update['identity_last_synced_at'] = date('Y-m-d H:i:s');
        }
        if (!empty($fields['canonical_factor_id']) && $this->financeUsersHasColumn('canonical_factor_id')) {
            $update['canonical_factor_id'] = strtoupper(trim((string) $fields['canonical_factor_id']));
        }
        if (isset($fields['identity_status']) && $this->financeUsersHasColumn('identity_status')) {
            $nextStatus = strtolower(trim((string) $fields['identity_status']));
            $currentQuery = $db->table('finance_users')
                ->select('identity_status')
                ->where('id', $financeUserId);
            $this->scopeFinanceUsersByCompany($currentQuery, $companyId);
            $current = $currentQuery->get()->getRowArray();
            $currentStatus = strtolower(trim((string) ($current['identity_status'] ?? '')));
            if ($currentStatus === 'verified' && $nextStatus !== 'verified') {
                // Never downgrade a verified Finance employee back to Needs to Verify.
            } else {
                $update['identity_status'] = (string) $fields['identity_status'];
            }
        }
        if (isset($fields['invitation_status']) && $this->financeUsersHasColumn('invitation_status')) {
            $update['invitation_status'] = (string) $fields['invitation_status'];
        }
        if (!empty($fields['first_login_at']) && $this->financeUsersHasColumn('first_login_at')) {
            $update['first_login_at'] = $fields['first_login_at'];
        }
        if (!empty($fields['last_login_at']) && $this->financeUsersHasColumn('last_login_at')) {
            $update['last_login_at'] = $fields['last_login_at'];
        }
        if (!empty($fields['main_user_id'])) {
            if ($this->financeUsersHasColumn('external_user_id')) {
                $update['external_user_id'] = (int) $fields['main_user_id'];
            }
            if ($this->financeUsersHasColumn('user_id')) {
                $update['user_id'] = (int) $fields['main_user_id'];
            }
        }
        $cacheUpd = $db->table('finance_users')->where('id', $financeUserId);
        $this->scopeFinanceUsersByCompany($cacheUpd, $companyId);
        $cacheUpd->update($update);
    }

    private function employeesFromIds(int $companyId, array $ids): array
    {
        $out = array();
        $db = $this->financeDb();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0) {
                continue;
            }
            $q = $db->table('finance_users')->where('id', $id);
            $this->scopeFinanceUsersByCompany($q, $companyId);
            $row = $q->get()->getRowArray();
            if (!$row) {
                continue;
            }
            $out[] = array(
                'employee_reference' => (string) $id,
                'finance_user_id' => $id,
                'name' => (string) ($row['display_name'] ?? ''),
                'email' => (string) (($row['work_email'] ?? '') ?: ($row['external_email'] ?? '')),
            );
        }
        return $out;
    }

    /**
     * finance_users.user_id is the Factor identity link and is unique with company+branch.
     * Not Registered employees have no Factor ID, so user_id must be NULL (not 0).
     */
    private function ensureUnregisteredUserIdAllowed()
    {
        foreach (array('user_id', 'external_user_id') as $column) {
            if (!$this->financeUsersHasColumn($column)) {
                continue;
            }
            try {
                $db = $this->financeDb();
                $fields = $db->getFieldData('finance_users');
                foreach ($fields as $field) {
                    if (strcasecmp((string) $field->name, $column) !== 0) {
                        continue;
                    }
                    $nullable = isset($field->nullable) ? $field->nullable : null;
                    $isNullable = ($nullable === true || $nullable === 1 || strtoupper((string) $nullable) === 'YES');
                    if ($isNullable) {
                        break;
                    }
                    $db->query('ALTER TABLE finance_users MODIFY `' . $column . '` BIGINT UNSIGNED NULL DEFAULT NULL');
                    break;
                }
            } catch (\Throwable $e) {
                // Live may already allow NULL, or ALTER may be restricted; insert still tries NULL.
            }
        }
    }

    private function insertFinanceUserRow(array $row): int
    {
        $db = $this->financeDb();
        $builder = $db->table('finance_users');
        foreach ($row as $column => $value) {
            if (!$this->financeUsersHasColumn((string) $column)) {
                continue;
            }
            if ($value === null) {
                $builder->set($column, 'NULL', false);
            } else {
                $builder->set($column, $value);
            }
        }
        $builder->insert();
        return (int) $db->insertID();
    }

    private function writeFinanceUserRow(int $id, array $row): void
    {
        $db = $this->financeDb();
        $builder = $db->table('finance_users');
        foreach ($row as $column => $value) {
            if (!$this->financeUsersHasColumn((string) $column)) {
                continue;
            }
            if ($value === null) {
                $builder->set($column, 'NULL', false);
            } else {
                $builder->set($column, $value);
            }
        }
        $builder->where('id', $id)->update();
    }

    /**
     * Scope finance_users queries by Factor brand (preferred) or legacy company_id.
     */
    private function scopeFinanceUsersByCompany($builder, int $companyId)
    {
        if ($companyId <= 0) {
            return $builder;
        }
        if ($this->financeUsersHasColumn('company_id')) {
            return $builder->where('company_id', $companyId);
        }
        if ($this->financeUsersHasColumn('brand_id') || $this->financeUsersHasColumn('factor_brand_id')) {
            try {
                $map = (new FinanceTenantFactorMapModel())->findByLocalCompany($companyId, $companyId, 0);
                $brand = strtoupper(trim((string) ($map['factor_brand_id'] ?? '')));
                if ($brand !== '') {
                    $builder->groupStart();
                    $opened = false;
                    if ($this->financeUsersHasColumn('brand_id')) {
                        $builder->where('brand_id', $brand);
                        $opened = true;
                    }
                    if ($this->financeUsersHasColumn('factor_brand_id')) {
                        if ($opened) {
                            $builder->orWhere('factor_brand_id', $brand);
                        } else {
                            $builder->where('factor_brand_id', $brand);
                        }
                    }
                    return $builder->groupEnd();
                }
            } catch (\Throwable $e) {
            }
        }
        return $builder;
    }

    private function resolveAccessForSave(int $companyId, array &$payload, bool $autoUpgrade = false): array
    {
        $roleId = (int) ($payload['role_id'] ?? 0);
        $access = strtolower(trim((string) ($payload['access_level'] ?? '')));
        if ($roleId <= 0) {
            return array('valid' => true);
        }
        $provision = new FinanceErpUserProvisionService();
        $roleKey = $this->roleKeyById($companyId, $roleId);
        $required = $provision->minimumAccessLevelForRoleKey($roleKey !== '' ? $roleKey : 'viewer');
        if ($access === '' || $access === '0') {
            $payload['access_level'] = $required;
            return array('valid' => true, 'required_access' => $required);
        }
        $check = $provision->validateRoleAccessLevel($roleKey !== '' ? $roleKey : 'viewer', $access);
        if (!empty($check['valid'])) {
            $payload['access_level'] = (string) ($check['selected_access'] ?? $access);
            return array('valid' => true, 'required_access' => $check['required_access']);
        }
        if ($autoUpgrade) {
            $payload['access_level'] = $required;
            return array('valid' => true, 'required_access' => $required, 'upgraded' => true);
        }
        return array(
            'success' => false,
            'valid' => false,
            'message' => (string) ($check['message'] ?? 'Selected access level is not compatible with the Finance role.'),
            'required_access' => $check['required_access'] ?? $required,
            'suggestion' => $check['suggestion'] ?? '',
        );
    }

    private function assertRoleAccessCompatible(int $companyId, int $roleId, string $accessLevel): array
    {
        if ($roleId <= 0) {
            return array('valid' => true);
        }
        $accessLevel = strtolower(trim($accessLevel));
        if ($accessLevel === '') {
            return array('valid' => true);
        }
        $roleKey = $this->roleKeyById($companyId, $roleId);
        if ($roleKey === '') {
            return array('valid' => true);
        }
        $check = (new FinanceErpUserProvisionService())->validateRoleAccessLevel($roleKey, $accessLevel);
        if (!empty($check['valid'])) {
            return array('valid' => true, 'required_access' => $check['required_access']);
        }
        return array(
            'success' => false,
            'valid' => false,
            'message' => (string) ($check['message'] ?? 'Selected access level is not compatible with the Finance role.'),
            'required_access' => $check['required_access'] ?? 'manager',
            'suggestion' => $check['suggestion'] ?? '',
        );
    }

    private function buildRoleAccessMap(array $roles): array
    {
        $provision = new FinanceErpUserProvisionService();
        $map = array();
        foreach ($roles as $role) {
            $id = (int) ($role['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $roleKey = strtolower(trim((string) ($role['role_key'] ?? '')));
            $required = $provision->minimumAccessLevelForRoleKey($roleKey !== '' ? $roleKey : 'viewer');
            $map[(string) $id] = array(
                'role_id' => $id,
                'role_key' => $roleKey,
                'role_name' => (string) ($role['role_name'] ?? ''),
                'minimum_access' => $required,
                'minimum_access_label' => ucfirst($required),
            );
        }
        return $map;
    }

    private function roleKeyById(int $companyId, int $roleId): string
    {
        if ($roleId <= 0) {
            return '';
        }
        try {
            $row = $this->financeDb()->table('finance_roles')
                ->select('role_key')
                ->where('company_id', $companyId)
                ->where('id', $roleId)
                ->get()
                ->getRowArray();
            return strtolower(trim((string) ($row['role_key'] ?? '')));
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function employeeRoleKeys(int $companyId, int $financeUserId): array
    {
        try {
            $builder = $this->financeDb()->table('finance_user_roles fur')
                ->select('fr.role_key')
                ->join('finance_roles fr', 'fr.id = fur.role_id', 'left')
                ->where('fur.user_id', $financeUserId)
                ->where('fur.status', 'active');
            if ($this->financeTableHasColumn('finance_user_roles', 'brand_id')
                && !$this->financeTableHasColumn('finance_user_roles', 'company_id')) {
                $brand = $this->resolveFactorBrandFromCompany($companyId);
                if ($brand === '') {
                    return array();
                }
                $builder->where('fur.brand_id', $brand);
            } else {
                $builder->where('fur.company_id', $companyId);
            }
            $rows = $builder->get()->getResultArray();
            $keys = array();
            foreach ($rows as $row) {
                $key = strtolower(trim((string) ($row['role_key'] ?? '')));
                if ($key !== '') {
                    $keys[] = $key;
                }
            }
            return $keys;
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function countActiveCompanyAdmins(int $companyId, int $exceptFinanceUserId = 0): int
    {
        try {
            $useFactor = $this->financeTableHasColumn('finance_user_roles', 'brand_id')
                && !$this->financeTableHasColumn('finance_user_roles', 'company_id');
            $brand = $useFactor ? $this->resolveFactorBrandFromCompany($companyId) : '';
            if ($useFactor && $brand === '') {
                return 0;
            }
            $userJoin = $useFactor
                ? 'fu.id = fur.user_id AND fu.brand_id = fur.brand_id'
                : 'fu.id = fur.user_id AND fu.company_id = fur.company_id';
            if ($useFactor && !$this->financeUsersHasColumn('brand_id')) {
                $userJoin = 'fu.id = fur.user_id';
            }
            $builder = $this->financeDb()->table('finance_user_roles fur')
                ->select('COUNT(DISTINCT fur.user_id) AS c')
                ->join('finance_roles fr', 'fr.id = fur.role_id', 'inner')
                ->join('finance_users fu', $userJoin, 'inner')
                ->where('fur.status', 'active')
                ->where('fu.status', 'active')
                ->whereIn('fr.role_key', array('owner', 'admin', 'super_admin', 'finance_admin', 'company_admin', 'brand_admin'));
            if ($useFactor) {
                $builder->where('fur.brand_id', $brand);
            } else {
                $builder->where('fur.company_id', $companyId);
            }
            if ($this->financeUsersHasColumn('deleted_at')) {
                $builder->where('fu.deleted_at', null);
            }
            if ($exceptFinanceUserId > 0) {
                $builder->where('fur.user_id !=', $exceptFinanceUserId);
            }
            $row = $builder->get()->getRowArray();
            return (int) ($row['c'] ?? 0);
        } catch (\Throwable $e) {
            return 1;
        }
    }

    private function excludeOffboardedUsers(array $users, int $companyId = 0): array
    {
        $blocked = $this->offboardedIdentityIndex($companyId);
        if (empty($blocked['ids']) && empty($blocked['emails']) && empty($blocked['factors'])) {
            return $users;
        }
        $out = array();
        foreach ($users as $user) {
            $id = (int) ($user['finance_user_id'] ?? 0);
            $email = strtolower(trim((string) ($user['work_email'] ?? $user['external_email'] ?? '')));
            $factorId = (int) ($user['external_user_id'] ?? $user['main_user_id'] ?? 0);
            if ($id > 0 && !empty($blocked['ids'][$id])) {
                continue;
            }
            if ($email !== '' && !empty($blocked['emails'][$email])) {
                continue;
            }
            if ($factorId > 0 && !empty($blocked['factors'][$factorId])) {
                continue;
            }
            $out[] = $user;
        }
        return $out;
    }

    /**
     * Offboarded Finance identities that must not reappear or regain access.
     *
     * @return array{ids: array, emails: array, factors: array}
     */
    private function offboardedIdentityIndex(int $companyId = 0)
    {
        $out = array('ids' => array(), 'emails' => array(), 'factors' => array());
        if ($companyId <= 0 || !$this->financeUsersHasColumn('deleted_at')) {
            return $out;
        }
        try {
            $offboardQuery = $this->financeDb()->table('finance_users')
                ->select('id, work_email, external_email, external_user_id, user_id, deleted_at');
            $this->scopeFinanceUsersByCompany($offboardQuery, $companyId);
            $rows = $offboardQuery->get()->getResultArray();
        } catch (\Throwable $e) {
            return $out;
        }
        foreach ($rows as $row) {
            $stamp = (string) ($row['deleted_at'] ?? '');
            if ($stamp === '' || $stamp === '0000-00-00 00:00:00') {
                continue;
            }
            $out['ids'][(int) ($row['id'] ?? 0)] = true;
            $email = strtolower(trim((string) (($row['work_email'] ?? '') ?: ($row['external_email'] ?? ''))));
            if ($email !== '') {
                $out['emails'][$email] = true;
            }
            $factorId = (int) (($row['external_user_id'] ?? 0) ?: ($row['user_id'] ?? 0));
            if ($factorId > 0) {
                $out['factors'][$factorId] = true;
            }
        }
        return $out;
    }

    /**
     * Attach canonical Factor brand/branch from verified tenant map only (never invent).
     */
    private function applyFactorBrandBranchFromMap(array $row, int $companyId, int $branchId = 0): array
    {
        try {
            $map = (new FinanceTenantFactorMapModel())->findByLocalCompany($companyId, $companyId, $branchId);
            if (empty($map['factor_brand_id'])) {
                return $row;
            }
            $brand = strtoupper((string) $map['factor_brand_id']);
            if ($this->financeUsersHasColumn('brand_id')) {
                $row['brand_id'] = $brand;
            }
            if ($this->financeUsersHasColumn('factor_brand_id')) {
                $row['factor_brand_id'] = $brand;
            }
            $branch = trim((string) ($map['factor_branch_id'] ?? ''));
            if ($branch !== '' && preg_match('/^BH[A-Z0-9]+$/', $branch) && $this->financeUsersHasColumn('factor_branch_id')) {
                $row['factor_branch_id'] = $branch;
            }
        } catch (\Throwable $e) {
            // Map unavailable — leave row unchanged.
        }
        return $row;
    }

    private function ensureIdentityCacheColumns()
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_users')) {
            return;
        }
        $columns = array(
            'identity_status' => "VARCHAR(40) NULL",
            'invitation_status' => "VARCHAR(40) NULL",
            'identity_last_synced_at' => "DATETIME NULL",
            'first_login_at' => "DATETIME NULL",
            'factor_brand_id' => 'VARCHAR(80) NULL',
            'factor_branch_id' => 'VARCHAR(80) NULL',
        );
        foreach ($columns as $name => $ddl) {
            if (!$this->financeUsersHasColumn($name)) {
                    try {
                    $db->query("ALTER TABLE finance_users ADD COLUMN `" . $name . "` " . $ddl);
                    $this->financeUserColumnCache[strtolower($name)] = true;
                    } catch (\Throwable $e) {
                    // Column may already exist on concurrent requests.
                    }
            }
        }
    }

    /** @var array|null */
    private $financeUserColumnCache = null;

    private function financeUsersHasColumn($column)
    {
        if ($this->financeUserColumnCache === null) {
            $this->financeUserColumnCache = array();
            try {
                foreach ($this->financeDb()->getFieldNames('finance_users') as $field) {
                    $this->financeUserColumnCache[strtolower((string) $field)] = true;
                }
            } catch (\Throwable $e) {
                $this->financeUserColumnCache = array();
            }
        }
        return !empty($this->financeUserColumnCache[strtolower((string) $column)]);
    }

    private function getBranches(int $companyId): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_branches')) {
            return array();
        }

        return $db->table('finance_branches')
            ->select('id, branch_name, branch_code, status')
            ->where('company_id', $companyId)
            ->orderBy('branch_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function invitationEmailPayload($name, $email, $companyName)
    {
        $apk = (new FinanceEfactorIdentityApiService())->apkUrl();
        $companyName = trim((string) $companyName);
        if ($companyName === '') {
            $companyName = 'your company';
        }
        $safeName = htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
        $safeCompany = htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8');
        $safeEmail = htmlspecialchars((string) $email, ENT_QUOTES, 'UTF-8');
        $safeApk = htmlspecialchars($apk, ENT_QUOTES, 'UTF-8');
        $html = '<div style="background-color:#eeeeef;padding:50px 0;">'
            . '<div style="max-width:640px;margin:0 auto;">'
            . '<div style="color:#fff;text-align:center;background-color:#1d4ed8;padding:30px;border-top-left-radius:3px;border-top-right-radius:3px;margin:0;">'
            . '<h1 style="margin:0;font-size:24px;">You\'re invited to eFactor</h1></div>'
            . '<div style="padding:28px 24px;background-color:#fff;">'
            . '<p style="margin:0 0 12px;font-size:15px;">Hello ' . $safeName . ',</p>'
            . '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;">' . $safeCompany . ' has invited you to access eFactor Finance.</p>'
            . '<p style="margin:0 0 12px;font-size:14px;line-height:1.6;">Download the eFactor application and sign in or create your account using this email address:</p>'
            . '<p style="margin:0 0 18px;font-size:16px;"><strong>' . $safeEmail . '</strong></p>'
            . '<p style="text-align:center;margin:24px 0;">'
            . '<a href="' . $safeApk . '" style="display:inline-block;background:#1d4ed8;color:#fff;text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:700;">Download eFactor App</a>'
            . '</p>'
            . '<p style="margin:0 0 12px;color:#64748b;font-size:12px;line-height:1.7;">If the button does not work, copy and open this link:<br>'
            . '<span style="word-break:break-all;color:#1d4ed8;">' . $safeApk . '</span></p>'
            . '<p style="margin:18px 0 0;">Regards,<br>eFactor Team</p>'
            . '</div></div></div>';
        $text = "Hello {$name},\n\n{$companyName} has invited you to access eFactor Finance.\n\nDownload the eFactor application and sign in using {$email}\n\n{$apk}\n";
        return array(
            'to' => $email,
            'subject' => "You're invited to eFactor",
            'html' => $html,
            'text' => $text,
            'apk_url' => $apk,
        );
    }
}
