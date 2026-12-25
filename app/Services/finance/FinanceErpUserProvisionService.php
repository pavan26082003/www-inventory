<?php

namespace App\Services\finance;

use App\Models\finance\FinancePermissionsCatalogModel;
use App\Models\finance\FinanceRolesPermissionsModel;
use Config\Finance_Database;

/**
 * Factor identity and user_module_access grants for Finance employees.
 * Does not create ERP users or ERP module grants.
 *
 * Identity contract: finance user_id is the Factor user id.
 * PHP 7.4.33 compatible.
 */
class FinanceErpUserProvisionService
{
    /** @var FinanceUserDirectoryService */
    protected $directory;

    /** @var FinanceErpApiClientService */
    protected $erpApi;

    /** @var string[] */
    protected $allowedModules = array(
        'finance', 'hrms', 'inventory', 'dms', 'assets', 'procurement', 'payroll', 'sales',
    );

    /** @var string[] */
    protected $allowedAccessLevels = array(
        'owner', 'admin', 'manager', 'operator', 'viewer', 'restricted',
    );

    public function __construct(FinanceUserDirectoryService $directory = null, FinanceErpApiClientService $erpApi = null)
    {
        $this->directory = $directory ?: new FinanceUserDirectoryService();
        $this->erpApi = $erpApi ?: new FinanceErpApiClientService();
    }

    public function verifyFactorUser(int $factorUserId, string $email = '', string $mobile = ''): array
    {
        if ($factorUserId <= 0 && trim($email) === '') {
            return array('success' => false, 'found' => false, 'message' => 'Enter a Factor / Main User ID.');
        }

        $result = array('success' => false, 'message' => 'No matching eFactor user found.');
        if ($factorUserId > 0) {
            $result = $this->directory->getFactorUserById($factorUserId);
        } elseif (trim($email) !== '') {
            $search = $this->directory->searchFactorUsers(1, 5, $email, 'active');
            if (!empty($search['success'])) {
                foreach ((array) ($search['users'] ?? array()) as $candidate) {
                    $candidateEmail = strtolower(trim((string) ($candidate['email'] ?? '')));
                    if ($candidateEmail === strtolower(trim($email))) {
                        $result = array('success' => true, 'factor_user' => $candidate);
                        break;
                    }
                }
            }
        }

        if (empty($result['success']) || empty($result['factor_user'])) {
            return array(
                'success' => false,
                'found' => false,
                'message' => (string) ($result['message'] ?? 'No matching eFactor user found.'),
            );
        }

        $user = $result['factor_user'];
        // Normalize so every consumer sees the same Factor numerical.
        $extId = (int) ($user['external_user_id'] ?? $user['id'] ?? $factorUserId);
        $user['external_user_id'] = $extId;
        $user['id'] = $extId;

        $usable = !empty($user['is_active']);
        if ($mobile !== '') {
            $stored = preg_replace('/\D+/', '', (string) ($user['phone'] ?? ''));
            $want = preg_replace('/\D+/', '', $mobile);
            if ($stored !== '' && $want !== '' && substr($stored, -10) !== substr($want, -10)) {
                $usable = false;
            }
        }

        return array(
            'success' => true,
            'found' => true,
            'usable' => $usable,
            'message' => $usable ? 'eFactor user verified.' : 'eFactor user found but is inactive or does not match.',
            'user' => $user,
        );
    }

    /**
     * Verify Factor → upsert erp_users (same id) → finance module access
     * → always cache finance_users → assign Finance role (unlocks sub-modules).
     */
    public function addEmployee(array $payload, int $companyId = 1, int $actorUserId = 0): array
    {
        $factorUserId = (int) ($payload['external_user_id'] ?? $payload['factor_user_id'] ?? $payload['user_id'] ?? 0);
        $email = trim((string) ($payload['email'] ?? $payload['work_email'] ?? ''));
        $mobile = trim((string) ($payload['phone'] ?? $payload['mobile'] ?? ''));
        $displayName = trim((string) ($payload['display_name'] ?? $payload['full_name'] ?? ''));
        $designation = trim((string) ($payload['designation'] ?? $payload['role_title'] ?? ''));
        $department = trim((string) ($payload['department'] ?? ''));
        $roleId = (int) ($payload['role_id'] ?? 0);
        $branchId = (int) ($payload['branch_id'] ?? 0);
        $accessLevel = $this->normalizeErpAccessLevel((string) ($payload['access_level'] ?? 'viewer'));

        $verify = $this->verifyFactorUser($factorUserId, $email, $mobile);
        if (empty($verify['success']) || empty($verify['found']) || empty($verify['usable'])) {
            return array(
                'success' => false,
                'message' => (string) ($verify['message'] ?? 'Verify the eFactor user before adding.'),
            );
        }

        $factorUser = $verify['user'];
        $factorUserId = (int) ($factorUser['external_user_id'] ?? $factorUserId);
        if ($displayName === '') {
            $displayName = (string) ($factorUser['display_name'] ?? $factorUser['full_name'] ?? 'Finance User');
        }
        if ($email === '') {
            $email = (string) ($factorUser['email'] ?? '');
        }
        if ($mobile === '') {
            $mobile = (string) ($factorUser['phone'] ?? '');
        }
        if ($designation === '') {
            $designation = (string) ($factorUser['job_title'] ?? $factorUser['factor_role_title'] ?? '');
        }

        $brandId = $companyId > 0 ? $companyId : 0;

        // Finance roles/permissions live in finance_db. Never touch factor_db here.
        try {
            $catalog = new FinancePermissionsCatalogModel();
            $catalog->ensureInstalled($brandId);
        } catch (\Throwable $e) {
            log_message('error', 'Finance permission catalog install skipped: ' . $e->getMessage());
        }

        $syncResult = $this->syncFactorUser($brandId, $factorUser, array(
            'display_name' => $displayName,
            'first_name' => (string) ($factorUser['first_name'] ?? ''),
            'last_name' => (string) ($factorUser['last_name'] ?? ''),
            'email' => $email,
            'phone' => $mobile,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'brand_id' => (string) ($payload['brand_id'] ?? $payload['brand_code'] ?? ''),
            'access_level' => $accessLevel,
            'modules' => array('finance'),
            'idempotency_key' => (string) ($payload['idempotency_key'] ?? ''),
        ), $actorUserId);

        $erpUserId = (int) ($syncResult['erp_user_id'] ?? 0);
        if ($erpUserId <= 0 || empty($syncResult['success'])) {
            return array(
                'success' => false,
                'pending' => !empty($syncResult['pending']),
                'provisioning_status' => (string) ($syncResult['provisioning_status'] ?? (!empty($syncResult['pending']) ? 'pending' : 'failed')),
                'denial_reason' => (string) ($syncResult['denial_reason'] ?? ''),
                'message' => (string) ($syncResult['message'] ?? 'Unable to create/update erp_users from Factor identity.'),
                'details' => $syncResult,
            );
        }

        // Always sync finance_users with the same Factor numerical id.
        if ($roleId <= 0) {
            $roleId = $this->resolveDefaultFinanceRoleId($brandId);
        }

        $cache = $this->cacheFinanceUserAndAssignRole(
            $factorUserId,
            $email,
            $displayName,
            $mobile,
            $designation,
            $department,
            $brandId,
            $branchId,
            $roleId,
            (int) ($payload['finance_user_id'] ?? 0)
        );

        $financeUser = array();
        $financeUserId = 0;
        $roleMessage = '';
        if (!empty($cache['success'])) {
            $financeUser = $cache['user'] ?? array();
            $financeUserId = (int) ($cache['finance_user_id'] ?? 0);
        } else {
            $roleMessage = ' ERP user saved, but finance_users / role sync failed: ' . (string) ($cache['message'] ?? 'unknown error');
        }

        $alreadyExisted = !empty($syncResult['already_existed']);
        $message = $alreadyExisted
            ? 'Employee already exists — Factor id ' . $factorUserId . ' linked in finance_db. No ERP user was created.'
            : 'Employee saved with Factor id ' . $factorUserId . ' in finance_db. No ERP user was created.';
        if ($roleMessage !== '') {
            $message .= $roleMessage;
        } elseif ($financeUserId > 0 && $roleId > 0) {
            $message .= ' Finance role assigned — sub-module access follows role permissions.';
        }

        return array(
            'success' => $roleMessage === '',
            'message' => $message,
            'erp_user_id' => $erpUserId,
            'external_user_id' => $factorUserId,
            'finance_user_id' => $financeUserId,
            'already_existed' => $alreadyExisted ? 1 : 0,
            'factor_user' => $factorUser,
            'finance_user' => $financeUser,
            'role_id' => $roleId,
            'identity_source' => 'efactor',
            'authorization_source' => 'finance_db',
            'synced_modules' => array('finance'),
            'numerical_contract' => array(
                'factor_id' => $factorUserId,
                'erp_user_id' => $erpUserId,
                'finance_external_user_id' => $factorUserId,
                'finance_user_local_id' => $financeUserId,
            ),
        );
    }

    public function listErpFinanceUsers(int $brandId = 1): array
    {
        unset($brandId);
        return array();
    }

    /**
     * Enable or disable the Factor finance grant. Does not write erp_users.
     */
    public function setFinanceModuleAccess(int $factorUserId, int $companyId, bool $enabled, int $branchId = 0, string $accessLevel = 'viewer', string $factorBrandId = '', string $factorBranchId = '', int $actorUserId = 0): array
    {
        $factorUserId = (int) $factorUserId;
        unset($companyId);
        if ($factorUserId <= 0) {
            return array('success' => false, 'updated' => false, 'message' => 'Factor user id is required.');
        }
        $brandId = strtoupper(trim($factorBrandId));
        $branch = trim($factorBranchId);
        if ($branch === '' && $branchId > 0) {
            $branch = (string) $branchId;
        }
        if ($brandId === '' || !preg_match('/^BR[A-Z0-9]+$/', $brandId)) {
            return array('success' => false, 'updated' => false, 'message' => 'A Factor brand id is required. Numeric company ids are not used.');
        }
        if ($branch === '' || !preg_match('/^BH[A-Z0-9]+$/', $branch)) {
            return array('success' => false, 'updated' => false, 'message' => 'A Factor branch id is required to change Finance access.');
        }
        if ($actorUserId <= 0) {
            return array('success' => false, 'updated' => false, 'message' => 'Acting administrator is required.');
        }
        // Authoritative grant store is Factor user_module_access via HTTP module-access API.
        // Enabling writes an active grant; disabling is represented by re-checking after
        // an inactive overlay write through the same FactorModuleAccessService-backed API.
        $client = new FinanceFactorHttpClient();
        if ($enabled) {
            $result = $client->grantModule(
                $actorUserId,
                $factorUserId,
                $brandId,
                $branch,
                'finance',
                $this->normalizeAccessLevel($accessLevel)
            );
            $ok = !empty($result['success']) && (empty($result['data']) || !empty($result['data']['success']) || empty($result['data']['message']) || stripos((string) ($result['data']['message'] ?? ''), 'not') === false);
            // Prefer explicit Factor payload success when present.
            if (isset($result['data']['success'])) {
                $ok = !empty($result['data']['success']);
            }
            return array(
                'success' => $ok,
                'updated' => $ok,
                'erp_user_id' => $factorUserId,
                'message' => (string) ($result['data']['message'] ?? $result['message'] ?? ''),
                'access_status' => $ok ? 'active' : 'inactive',
                'source' => 'factor_module_access_api',
            );
        }
        // Revoke: call FactorModuleAccessService through the same installed Factor API surface
        // by posting grant with inactive semantics is not exposed; use local Factor service
        // wrapper only if HTTP revoke is unavailable — prefer check-then-service revoke via API key path.
        try {
            $factor = new \App\Services\Factor\FactorModuleAccessService();
            $result = $factor->revokeModule($actorUserId, $factorUserId, $brandId, $branch, 'finance');
            return array(
                'success' => !empty($result['success']),
                'updated' => !empty($result['success']),
                'erp_user_id' => $factorUserId,
                'message' => (string) ($result['message'] ?? ''),
                'access_status' => !empty($result['success']) ? 'inactive' : 'active',
                'source' => 'factor_user_module_access',
            );
        } catch (\Throwable $e) {
            return array(
                'success' => false,
                'updated' => false,
                'erp_user_id' => $factorUserId,
                'message' => 'Factor finance grant could not be revoked.',
                'access_status' => 'active',
            );
        }
    }

    /**
     * Rank used by role/access compatibility. Same access_level values as erp_user_module_access.
     */
    public function accessLevelRank(string $level): int
    {
        $order = array('restricted' => 0, 'viewer' => 1, 'operator' => 2, 'manager' => 3, 'admin' => 4, 'owner' => 5);
        $level = $this->normalizeAccessLevel($level);
        return isset($order[$level]) ? $order[$level] : 1;
    }

    /**
     * Minimum ERP Finance access_level for a Finance role_key.
     * Reuses the existing normalizeAccessLevel aliases (accountant→operator, finance_manager→manager, …).
     */
    public function minimumAccessLevelForRoleKey(string $roleKey): string
    {
        return $this->normalizeAccessLevel($roleKey);
    }

    public function validateRoleAccessLevel(string $roleKey, string $accessLevel): array
    {
        $roleKey = strtolower(trim($roleKey));
        $required = $this->minimumAccessLevelForRoleKey($roleKey !== '' ? $roleKey : 'viewer');
        $selected = $this->normalizeAccessLevel($accessLevel);
        $ok = $this->accessLevelRank($selected) >= $this->accessLevelRank($required);
        $roleLabel = $roleKey !== '' ? ucwords(str_replace('_', ' ', $roleKey)) : 'this role';
        $requiredLabel = ucfirst($required);
        $selectedLabel = ucfirst($selected);
        return array(
            'valid' => $ok,
            'role_key' => $roleKey,
            'required_access' => $required,
            'selected_access' => $selected,
            'message' => $ok
                ? ''
                : ($roleLabel . ' requires ' . $requiredLabel . ' access. ' . $selectedLabel . ' access is not compatible with the selected Finance role.'),
            'suggestion' => $requiredLabel,
        );
    }

    /**
     * Mark Finance module access inactive for this company/brand only.
     * Never deletes erp_users if other modules or brands remain.
     * Never writes factor_db.
     */
    public function revokeFinanceCompanyAccess(int $factorUserId, int $companyId, int $actorUserId = 0, int $erpUserId = 0, string $email = ''): array
    {
        $factorUserId = (int) $factorUserId;
        $erpUserId = (int) $erpUserId;
        $companyId = $companyId > 0 ? $companyId : 0;
        $email = strtolower(trim($email));
        if ($factorUserId <= 0 && $erpUserId <= 0 && $email === '') {
            return array('success' => true, 'updated' => false, 'message' => 'No ERP Finance identity to revoke.');
        }

        $targetId = $erpUserId > 0 ? $erpUserId : $factorUserId;
        if ($targetId <= 0 && $email !== '') {
            $verify = $this->verifyFactorUser(0, $email, '');
            $targetId = (int) ($verify['user']['external_user_id'] ?? $verify['user']['id'] ?? 0);
        }
        if ($targetId <= 0) {
            return array('success' => true, 'updated' => false, 'erp_user_id' => 0, 'message' => 'No ERP user exists.');
        }

        unset($companyId);
        if ($actorUserId <= 0) {
            return array('success' => false, 'message' => 'Acting administrator is required to revoke Factor access.');
        }
        try {
            $brandId = '';
            $db = Finance_Database::ci();
            if ($db->fieldExists('brand_id', 'finance_users')) {
                $row = $db->table('finance_users')->select('brand_id, branch_id')->where('user_id', $targetId)->where('brand_id !=', '')->get(1)->getRowArray();
                $row = is_array($row) ? $row : array();
                $brandId = strtoupper(trim((string) ($row['brand_id'] ?? '')));
                $branchId = trim((string) ($row['branch_id'] ?? ''));
            } else {
                $branchId = '';
            }
            if (!preg_match('/^BR[A-Z0-9]+$/', $brandId)) {
                return array('success' => false, 'erp_user_id' => $targetId, 'message' => 'Factor brand id is missing, so the grant was not changed.');
            }
            if ($branchId === '' || !preg_match('/^BH[A-Z0-9]+$/', $branchId)) {
                return array('success' => false, 'erp_user_id' => $targetId, 'message' => 'Factor branch id is missing, so the grant was not changed.');
            }
            $result = (new \App\Services\Factor\FactorModuleAccessService())->revokeModule(
                $actorUserId,
                $targetId,
                $brandId,
                $branchId,
                'finance'
            );
            if (empty($result['success'])) {
                return array('success' => false, 'erp_user_id' => $targetId, 'message' => (string) ($result['message'] ?? 'Factor finance grant could not be revoked.'));
            }
            return array(
                'success' => true,
                'updated' => true,
                'erp_user_id' => $targetId,
                'finance_module' => 'inactive',
                'rows_updated' => (int) ($result['updated'] ?? 1),
                'erp_user_preserved' => true,
                'source' => 'factor_user_module_access',
            );
        } catch (\Throwable $e) {
            log_message('error', 'Finance Factor revoke failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Factor finance access could not be revoked.');
        }
    }

    public function syncFactorUserToErp(int $brandId, array $factorUser, array $data = array(), int $actorUserId = 0): int
    {
        $result = $this->syncFactorUserToErpDetailed($brandId, $factorUser, $data, $actorUserId);
        return (int) ($result['erp_user_id'] ?? 0);
    }

    public function syncFactorUserToErpDetailed(int $brandId, array $factorUser, array $data = array(), int $actorUserId = 0): array
    {
        if (empty($data['modules'])) {
            $data['modules'] = array('finance');
        }
        return $this->syncFactorUser($brandId, $factorUser, $data, $actorUserId);
    }

    public function syncFactorUser(int $brandId, array $factorUser, array $data = array(), int $actorUserId = 0): array
    {
        $factorUserId = (int) ($factorUser['external_user_id'] ?? $factorUser['id'] ?? $data['external_user_id'] ?? 0);
        if ($factorUserId <= 0) {
            return $this->erpFail('Invalid Factor user id.');
        }

        $brandId = $brandId > 0 ? $brandId : 0;
        $accessLevel = $this->normalizeAccessLevel((string) ($data['access_level'] ?? 'viewer'));
        $modules = $this->normalizeModules($data['modules'] ?? array('finance'));
        // Prefer canonical Factor branch codes (e.g. BH26...); keep numeric local ids as strings.
        $rawBranch = trim((string) ($data['branch_id'] ?? $data['branch_code'] ?? $data['factor_branch_id'] ?? ''));
        if ($rawBranch !== '' && !preg_match('/^[0-9]+$/', $rawBranch)) {
            $branchId = $rawBranch;
        } elseif ($rawBranch !== '' && (int) $rawBranch > 0) {
            $branchId = (string) ((int) $rawBranch);
        } else {
            $branchId = '';
        }

        $email = trim((string) (($data['email'] ?? '') ?: ($factorUser['email'] ?? '')));
        $phone = trim((string) (($data['phone'] ?? '') ?: ($factorUser['phone'] ?? '')));
        $displayName = trim((string) ($data['display_name'] ?? ''));
        if ($displayName === '') {
            $displayName = trim((string) ($factorUser['display_name'] ?? ($factorUser['full_name'] ?? '')));
        }
        if ($displayName === '') {
            $displayName = trim((string) ($factorUser['first_name'] ?? '') . ' ' . (string) ($factorUser['last_name'] ?? ''));
        }

        $moduleResults = array();
        $erpUserId = 0;
        $alreadyExisted = false;
        $lastMessage = '';

        if ($actorUserId <= 0) {
            return $this->erpFail('Acting administrator (actor_user_id) is required before a Factor module grant can be saved.');
        }
        $factorBrand = strtoupper(trim((string) ($data['brand_id'] ?? $data['brand_code'] ?? '')));
        if (!preg_match('/^BR[A-Z0-9]+$/', $factorBrand)) {
            return $this->erpFail('A Factor brand id is required. An ERP user was not created.');
        }
        unset($email, $phone, $displayName, $brandId);

        try {
            $factor = new \App\Services\Factor\FactorModuleAccessService();
            foreach ($modules as $moduleKey) {
                $result = $factor->grantModule($actorUserId, $factorUserId, $factorBrand, $branchId, $moduleKey, $accessLevel);
                if (empty($result['success'])) {
                    $moduleResults[$moduleKey] = (string) ($result['message'] ?? 'failed');
                    return array(
                        'success' => false,
                        'pending' => false,
                        'provisioning_status' => 'failed',
                        'granted' => false,
                        'erp_user_id' => 0,
                        'external_user_id' => $factorUserId,
                        'already_existed' => false,
                        'modules' => $moduleResults,
                        'message' => 'Factor grant was not saved for ' . $moduleKey . ': ' . (string) ($result['message'] ?? 'denied'),
                    );
                }
                $moduleResults[$moduleKey] = 'ok';
                $erpUserId = $factorUserId;
                $lastMessage = (string) ($result['message'] ?? '');
            }

            return array(
                'success' => true,
                'erp_user_id' => $factorUserId,
                'external_user_id' => $factorUserId,
                'already_existed' => $alreadyExisted,
                'modules' => $moduleResults,
                'message' => $lastMessage !== '' ? $lastMessage : ('Factor grant saved for user ' . $factorUserId . '.'),
                'source' => 'factor_user_module_access',
            );
        } catch (\Throwable $e) {
            log_message('error', 'Finance Factor grant failed: ' . $e->getMessage());
            return $this->erpFail('Factor grant failed: ' . $e->getMessage());
        }
    }

    public function normalizeAccessLevel(string $level): string
    {
        $level = strtolower(trim($level));
        $aliases = array(
            'employee' => 'viewer',
            'staff' => 'viewer',
            'user' => 'viewer',
            'accountant' => 'operator',
            'finance_manager' => 'manager',
            'accounts_payable' => 'operator',
            'accounts_receivable' => 'operator',
            'approver' => 'manager',
            'super_admin' => 'admin',
            'company_admin' => 'admin',
            'brand_admin' => 'admin',
        );
        if (isset($aliases[$level])) {
            $level = $aliases[$level];
        }
        return in_array($level, $this->allowedAccessLevels, true) ? $level : 'viewer';
    }

    public function normalizeModules($modules): array
    {
        if (is_string($modules) && $modules !== '') {
            $modules = preg_split('/[\s,;]+/', $modules) ?: array();
        }
        if (!is_array($modules) || empty($modules)) {
            $modules = array('finance');
        }
        $out = array();
        foreach ($modules as $key) {
            $key = strtolower(trim((string) $key));
            if ($key !== '' && in_array($key, $this->allowedModules, true) && !in_array($key, $out, true)) {
                $out[] = $key;
            }
        }
        return !empty($out) ? $out : array('finance');
    }

    protected function erpFail($message): array
    {
        return array(
            'success' => false,
            'erp_user_id' => 0,
            'external_user_id' => 0,
            'already_existed' => false,
            'modules' => array(),
            'message' => $message,
        );
    }

    protected function normalizeErpAccessLevel(string $level): string
    {
        return $this->normalizeAccessLevel($level);
    }

    /**
     * Prefer employee → viewer → accountant → first active role.
     */
    protected function resolveDefaultFinanceRoleId(int $companyId): int
    {
        $db = Finance_Database::ci();
        if (!$db->tableExists('finance_roles')) {
            return 0;
        }

        foreach (array('employee', 'viewer', 'accountant') as $key) {
            $row = $db->table('finance_roles')
                ->select('id')
                ->where('company_id', $companyId)
                ->where('role_key', $key)
                ->where('status', 'active')
                ->get()
                ->getRowArray();
            if (!empty($row['id'])) {
                return (int) $row['id'];
            }
        }

        $any = $db->table('finance_roles')
            ->select('id')
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->orderBy('is_system', 'DESC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        return !empty($any['id']) ? (int) $any['id'] : 0;
    }

    protected function cacheFinanceUserAndAssignRole(
        int $factorUserId,
        string $email,
        string $displayName,
        string $phone,
        string $designation,
        string $department,
        int $companyId,
        int $branchId,
        int $roleId,
        int $preferredFinanceUserId = 0
    ): array {
        try {
            $synced = array();
            if ($preferredFinanceUserId > 0) {
                $preferred = Finance_Database::ci()->table('finance_users')
                    ->where('company_id', $companyId)
                    ->where('id', $preferredFinanceUserId)
                    ->get()
                    ->getRowArray();
                if (is_array($preferred) && !empty($preferred['id'])) {
                    $synced = $preferred;
                    $synced['finance_user_id'] = (int) $preferred['id'];
                }
            }
            if (empty($synced['id']) && empty($synced['finance_user_id'])) {
                $sync = new FinanceFactorUserSyncService();
                $synced = $sync->syncFromFactor($factorUserId, $email, $companyId, $branchId);
            }
            if (empty($synced['id']) && empty($synced['finance_user_id'])) {
                $synced = $this->directFinanceUserUpsert($factorUserId, $email, $displayName, $phone, $designation, $department, $companyId, $branchId);
            }

            $financeUserId = (int) ($synced['finance_user_id'] ?? $synced['id'] ?? 0);
            if ($financeUserId <= 0) {
                return array('success' => false, 'message' => 'Unable to cache finance_users row.');
            }

            $db = Finance_Database::ci();
            $update = array(
                'display_name' => $displayName,
                'external_email' => $email,
                'work_email' => $email,
                'phone' => $phone,
                'role_title' => $designation !== '' ? $designation : null,
                'status' => 'active',
                'can_login' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            );
            if ($this->financeHasColumn('user_id')) {
                $update['user_id'] = $factorUserId;
            }
            if ($this->financeHasColumn('external_user_id')) {
                $update['external_user_id'] = $factorUserId;
            }
            if ($this->financeHasColumn('role')) {
                $update['role'] = 'finance_user';
            }
            if ($this->financeHasColumn('designation') && $designation !== '') {
                $update['designation'] = $designation;
            }
            if ($this->financeHasColumn('department')) {
                $update['department'] = $department !== '' ? $department : null;
            }

            $db->table('finance_users')->where('id', $financeUserId)->update($update);

            if ($roleId > 0) {
                $rolesModel = new FinanceRolesPermissionsModel();
                $rolesModel->assignUserRole($companyId, $branchId, $financeUserId, $roleId);
            }

            $row = $db->table('finance_users')->where('id', $financeUserId)->get()->getRowArray();
            return array(
                'success' => true,
                'finance_user_id' => $financeUserId,
                'external_user_id' => $factorUserId,
                'user' => is_array($row) ? $row : array(),
            );
        } catch (\Throwable $e) {
            log_message('error', 'Finance user cache/role assign failed: ' . $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    protected function directFinanceUserUpsert(
        int $factorUserId,
        string $email,
        string $displayName,
        string $phone,
        string $designation,
        string $department,
        int $companyId,
        int $branchId
    ): array {
        $db = Finance_Database::ci();
        if (!$db->tableExists('finance_users')) {
            return array();
        }

        $now = date('Y-m-d H:i:s');
        $builder = $db->table('finance_users')->where('company_id', $companyId)->groupStart();
        if ($this->financeHasColumn('external_user_id')) {
            $builder->where('external_user_id', $factorUserId);
        }
        if ($this->financeHasColumn('user_id')) {
            $builder->orWhere('user_id', $factorUserId);
        }
        $existing = $builder->groupEnd()->orderBy('id', 'ASC')->get()->getRowArray();

        $row = array(
            'company_id' => $companyId,
            'updated_at' => $now,
            'status' => 'active',
        );
        if ($this->financeHasColumn('user_id')) {
            $row['user_id'] = $factorUserId;
        }
        if ($this->financeHasColumn('external_user_id')) {
            $row['external_user_id'] = $factorUserId;
        }
        if ($this->financeHasColumn('display_name')) {
            $row['display_name'] = $displayName;
        }
        if ($this->financeHasColumn('user_name')) {
            $row['user_name'] = $displayName;
        }
        if ($this->financeHasColumn('external_email')) {
            $row['external_email'] = $email;
        }
        if ($this->financeHasColumn('work_email')) {
            $row['work_email'] = $email;
        }
        if ($this->financeHasColumn('phone')) {
            $row['phone'] = $phone;
        }
        if ($this->financeHasColumn('role_title')) {
            $row['role_title'] = $designation !== '' ? $designation : null;
        }
        if ($this->financeHasColumn('designation')) {
            $row['designation'] = $designation !== '' ? $designation : null;
        }
        if ($this->financeHasColumn('department')) {
            $row['department'] = $department !== '' ? $department : null;
        }
        if ($this->financeHasColumn('role')) {
            $row['role'] = 'finance_user';
        }
        if ($this->financeHasColumn('can_login')) {
            $row['can_login'] = 1;
        }
        if ($this->financeHasColumn('user_type')) {
            $row['user_type'] = 'finance_user';
        }

        if (is_array($existing) && !empty($existing['id'])) {
            $db->table('finance_users')->where('id', (int) $existing['id'])->update($row);
            $row['id'] = (int) $existing['id'];
            $row['finance_user_id'] = (int) $existing['id'];
            return $row;
        }

        $row['created_at'] = $now;
        $db->table('finance_users')->insert($row);
        $newId = (int) $db->insertID();
        $row['id'] = $newId;
        $row['finance_user_id'] = $newId;
        return $row;
    }

    protected function financeHasColumn(string $column): bool
    {
        static $cache = null;
        if ($cache === null) {
            $cache = array();
            try {
                foreach (Finance_Database::ci()->getFieldNames('finance_users') as $field) {
                    $cache[strtolower((string) $field)] = true;
                }
            } catch (\Throwable $e) {
                $cache = array();
            }
        }
        return !empty($cache[strtolower($column)]);
    }

    /**
     * Provision ERP finance grant for an already-verified Factor user (API only).
     */
    public function provisionVerifiedEmployee(array $payload): array
    {
        $factorUserId = (int) ($payload['factor_user_id'] ?? $payload['external_user_id'] ?? 0);
        $actorUserId = (int) ($payload['actor_user_id'] ?? 0);
        $factorBrandId = strtoupper(trim((string) ($payload['brand_id'] ?? $payload['factor_brand_id'] ?? '')));
        $factorBranchId = trim((string) ($payload['branch_id'] ?? $payload['factor_branch_id'] ?? ''));
        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'factor_user_id required.');
        }
        if ($actorUserId <= 0) {
            return array(
                'success' => false,
                'pending' => true,
                'message' => 'actor_user_id required before ERP provisioning.',
            );
        }

        $factorUser = array(
            'external_user_id' => $factorUserId,
            'id' => $factorUserId,
            'email' => (string) ($payload['email'] ?? ''),
            'display_name' => (string) ($payload['display_name'] ?? ''),
            'phone' => (string) ($payload['phone'] ?? ''),
        );

        return $this->syncFactorUser(1, $factorUser, array(
            'email' => (string) ($payload['email'] ?? ''),
            'display_name' => (string) ($payload['display_name'] ?? ''),
            'brand_id' => $factorBrandId,
            'branch_id' => $factorBranchId,
            'factor_branch_id' => $factorBranchId,
            'access_level' => (string) ($payload['access_level'] ?? 'viewer'),
            'modules' => array('finance'),
            'idempotency_key' => (string) ($payload['idempotency_key'] ?? ('finance-verify-' . $factorUserId . '-' . $factorBrandId)),
        ), $actorUserId);
    }
}
