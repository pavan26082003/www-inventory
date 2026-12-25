<?php

namespace App\Services\finance;

use App\Models\finance\FinanceBaseModel;
use Config\Finance_Database;

/**
 * Finance user directory: factor identity via Main User API, roles/permissions in finance_db.
 * PHP 7.4.33 compatible.
 */
class FinanceUserDirectoryService
{
    /** @var FinanceMainUserApiService */
    protected $mainUserApi;

    /** @var FinanceFactorUserSyncService */
    protected $syncService;

    /** @var FinanceBaseModel */
    protected $financeModel;

    public function __construct(
        FinanceMainUserApiService $mainUserApi = null,
        FinanceFactorUserSyncService $syncService = null,
        FinanceBaseModel $financeModel = null
    ) {
        $this->mainUserApi = $mainUserApi ?: new FinanceMainUserApiService();
        $this->syncService = $syncService ?: new FinanceFactorUserSyncService();
        $this->financeModel = $financeModel ?: new FinanceBaseModel();
    }

    public function mainUserApi()
    {
        return $this->mainUserApi;
    }

    public function normalizeFactorUserRow(array $row)
    {
        $id = (int) ($row['id'] ?? $row['user_id'] ?? $row['external_user_id'] ?? 0);
        $fullName = trim((string) ($row['full_name'] ?? ''));
        if ($fullName === '') {
            $fullName = trim((string) (($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')));
        }

        $roleKey = $this->normalizeRoleKey((string) ($row['user_type'] ?? $row['role_title'] ?? $row['job_title'] ?? 'employee'));
        $roleTitle = trim((string) ($row['role_title'] ?? ''));
        if ($roleTitle === '') {
            $roleTitle = ucwords(str_replace('_', ' ', $roleKey));
        }

        return array(
            'external_user_id' => $id,
            'id' => $id,
            'first_name' => (string) ($row['first_name'] ?? ''),
            'last_name' => (string) ($row['last_name'] ?? ''),
            'full_name' => $fullName !== '' ? $fullName : 'Finance User',
            'display_name' => $fullName !== '' ? $fullName : 'Finance User',
            'email' => (string) ($row['email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? $row['alternative_phone'] ?? ''),
            'job_title' => (string) ($row['job_title'] ?? ''),
            'status' => (string) ($row['status'] ?? 'active'),
            'image' => (string) ($row['image'] ?? ''),
            'factor_role_key' => $roleKey,
            'factor_role_title' => $roleTitle,
            'is_active' => $this->isFactorUserActive($row) ? 1 : 0,
            'owned_brands' => isset($row['owned_brands']) && is_array($row['owned_brands']) ? $row['owned_brands'] : array(),
            'source' => 'universal_main_user_api',
            'raw' => $row,
        );
    }

    public function isFactorUserActive(array $row)
    {
        if (!empty($row['deleted']) && (int) $row['deleted'] === 1) {
            return false;
        }
        if (!empty($row['disable_login']) && (int) $row['disable_login'] === 1) {
            return false;
        }
        $status = strtolower(trim((string) ($row['status'] ?? 'active')));
        return $status === '' || $status === 'active';
    }

    public function enrichFinanceUser(array $financeUser)
    {
        $financeUserId = (int) ($financeUser['finance_user_id'] ?? $financeUser['id'] ?? 0);
        $companyId = (int) ($financeUser['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->financeModel->getDefaultCompanyId() ?: 1;
        }

        $roles = array();
        $permissions = array();
        if ($financeUserId > 0) {
            $roles = $this->financeModel->getFinanceUserRoles($financeUserId, $companyId);
            $permissions = $this->financeModel->getFinanceUserPermissions($financeUserId, $companyId);
        }

        return array(
            'finance_user' => $financeUser,
            'finance_user_id' => $financeUserId,
            'external_user_id' => (int) ($financeUser['external_user_id'] ?? 0),
            'company_id' => $companyId,
            'finance_roles' => $roles,
            'finance_permissions' => $permissions,
            'identity_source' => 'finance_db_cache',
            'authorization_source' => 'finance_db',
        );
    }

    public function getFactorUserById($externalUserId)
    {
        $externalUserId = (int) $externalUserId;
        if ($externalUserId <= 0) {
            return array('success' => false, 'message' => 'A valid external user ID is required.', 'status_code' => 422);
        }

        $result = $this->mainUserApi->userById($externalUserId);
        if (empty($result['success']) || empty($result['user'])) {
            return array(
                'success' => false,
                'message' => (string) ($result['message'] ?? 'Factor user not found.'),
                'status_code' => (int) ($result['status_code'] ?? 404),
            );
        }

        return array(
            'success' => true,
            'message' => 'Factor user loaded.',
            'status_code' => 200,
            'factor_user' => $this->normalizeFactorUserRow($result['user']),
            'source' => (string) ($result['source'] ?? 'universal_main_user_api'),
        );
    }

    public function searchFactorUsers($page, $limit, $search = '', $status = '')
    {
        $result = $this->mainUserApi->users($page, $limit, $search, $status);
        if (empty($result['success'])) {
            return array(
                'success' => false,
                'message' => (string) ($result['message'] ?? 'Unable to load factor users.'),
                'status_code' => (int) ($result['status_code'] ?? 502),
            );
        }

        $data = is_array($result['data'] ?? null) ? $result['data'] : array();
        $users = array();
        foreach ((array) ($data['users'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $users[] = $this->normalizeFactorUserRow($row);
        }

        return array(
            'success' => true,
            'message' => 'Factor users loaded.',
            'status_code' => 200,
            'users' => $users,
            'pagination' => isset($data['pagination']) ? $data['pagination'] : array(),
            'source' => (string) ($result['source'] ?? 'universal_main_user_api'),
        );
    }

    public function syncUserFromFactor($externalUserId, $email = '', $companyId = 1, $branchId = 0)
    {
        $externalUserId = (int) $externalUserId;
        $email = trim((string) $email);
        $companyId = (int) $companyId > 0 ? (int) $companyId : 1;

        if ($externalUserId <= 0 && $email === '') {
            return array('success' => false, 'message' => 'external_user_id or email is required.', 'status_code' => 422);
        }

        if ($externalUserId > 0) {
            $factorResult = $this->getFactorUserById($externalUserId);
            if (!empty($factorResult['success']) && !empty($factorResult['factor_user']['email'])) {
                $email = (string) $factorResult['factor_user']['email'];
            }
        }

        $financeUser = $this->syncService->syncFromFactor($externalUserId, $email, $companyId, (int) $branchId);
        if (empty($financeUser)) {
            return array(
                'success' => false,
                'message' => 'User could not be synced from factor_db.',
                'status_code' => 404,
            );
        }

        $enriched = $this->enrichFinanceUser($financeUser);
        $enriched['factor_user'] = null;
        if ($externalUserId > 0) {
            $factorResult = $this->getFactorUserById($externalUserId);
            if (!empty($factorResult['success'])) {
                $enriched['factor_user'] = $factorResult['factor_user'];
            }
        }

        return array_merge(array('success' => true, 'message' => 'Finance user synced from factor.'), $enriched);
    }

    public function listFinanceUsers($companyId = 0, $page = 1, $limit = 25, $search = '')
    {
        $db = Finance_Database::ci();
        if (!$db->tableExists('finance_users')) {
            return array('success' => true, 'users' => array(), 'pagination' => array('page' => 1, 'limit' => $limit, 'total' => 0, 'total_pages' => 0));
        }

        $companyId = (int) $companyId;
        $page = max(1, (int) $page);
        $limit = max(1, min(100, (int) $limit));
        $offset = ($page - 1) * $limit;
        $search = trim((string) $search);

        $builder = $db->table('finance_users fu');
        if ($companyId > 0) {
            $builder->where('fu.company_id', $companyId);
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $builder->groupStart()
                ->like('fu.display_name', $like)
                ->orLike('fu.external_email', $like)
                ->orLike('fu.work_email', $like)
                ->orLike('fu.user_name', $like)
                ->orWhere('fu.external_user_id', (int) $search)
                ->groupEnd();
        }

        $countBuilder = $db->table('finance_users fu');
        if ($companyId > 0) {
            $countBuilder->where('fu.company_id', $companyId);
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $countBuilder->groupStart()
                ->like('fu.display_name', $like)
                ->orLike('fu.external_email', $like)
                ->orLike('fu.work_email', $like)
                ->orLike('fu.user_name', $like)
                ->orWhere('fu.external_user_id', (int) $search)
                ->groupEnd();
        }
        $total = (int) $countBuilder->countAllResults();

        $rows = $builder
            ->select('fu.*, fu.id AS finance_user_id')
            ->orderBy('fu.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        $users = array();
        foreach ($rows as $row) {
            $users[] = $this->enrichFinanceUser($row);
        }

        return array(
            'success' => true,
            'users' => $users,
            'pagination' => array(
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $limit) : 0,
            ),
        );
    }

    public function getFinanceUserById($financeUserId, $companyId = 0, $includeFactor = true)
    {
        $financeUserId = (int) $financeUserId;
        if ($financeUserId <= 0) {
            return array('success' => false, 'message' => 'A valid finance_user_id is required.', 'status_code' => 422);
        }

        $db = Finance_Database::ci();
        if (!$db->tableExists('finance_users')) {
            return array('success' => false, 'message' => 'finance_users table is not available.', 'status_code' => 500);
        }

        $builder = $db->table('finance_users fu')->select('fu.*, fu.id AS finance_user_id')->where('fu.id', $financeUserId);
        if ((int) $companyId > 0) {
            $builder->where('fu.company_id', (int) $companyId);
        }

        $row = $builder->get()->getRowArray();
        if (!is_array($row) || empty($row)) {
            return array('success' => false, 'message' => 'Finance user not found.', 'status_code' => 404);
        }

        $payload = $this->enrichFinanceUser($row);
        $payload['success'] = true;
        $payload['message'] = 'Finance user loaded.';
        $payload['status_code'] = 200;
        $payload['factor_user'] = null;

        if ($includeFactor) {
            $externalUserId = (int) ($row['external_user_id'] ?? 0);
            if ($externalUserId > 0) {
                $factorResult = $this->getFactorUserById($externalUserId);
                if (!empty($factorResult['success'])) {
                    $payload['factor_user'] = $factorResult['factor_user'];
                }
            }
        }

        return $payload;
    }

    protected function normalizeRoleKey($role)
    {
        $role = strtolower(trim((string) $role));
        $role = preg_replace('/[^a-z0-9]+/', '_', $role);
        $role = trim((string) $role, '_');
        if ($role === '') {
            return 'employee';
        }

        $aliases = array(
            'administrator' => 'admin',
            'superadmin' => 'super_admin',
            'finance_user' => 'accountant',
            'finance' => 'accountant',
            'staff' => 'employee',
            'user' => 'employee',
        );

        return $aliases[$role] ?? $role;
    }
}
