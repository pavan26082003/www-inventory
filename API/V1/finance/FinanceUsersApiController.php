<?php

namespace APIs\V1\finance;

use App\Services\finance\FinanceUserDirectoryService;

/**
 * FinanceUsersApiController
 *
 * User identity is fetched from factor_db through the Universal Main User API.
 * Finance roles and permissions are stored and resolved only from finance_db.
 *
 * GET  api/v1/finance/users/contract
 * GET  api/v1/finance/users/me
 * GET  api/v1/finance/users/factor
 * GET  api/v1/finance/users/factor/(:num)
 * GET  api/v1/finance/users
 * GET  api/v1/finance/users/(:num)
 * GET  api/v1/finance/users/(:num)/roles
 * GET  api/v1/finance/users/(:num)/permissions
 * POST api/v1/finance/users/sync
 * POST api/v1/finance/users/sync/bulk
 *
 * PHP 7.4.33 compatible.
 */
class FinanceUsersApiController extends FinanceApiBaseController
{
    /** @var FinanceUserDirectoryService */
    protected $directory;

    public function __construct()
    {
        parent::__construct();
        $this->directory = new FinanceUserDirectoryService();
    }

    public function contract()
    {
        return $this->jsonSuccess(array(
            'module' => 'finance-users',
            'identity_source' => 'universal_main_user_api',
            'authorization_source' => 'finance_db',
            'notes' => array(
                'Factor role_title/user_type are informational hints only.',
                'Finance module access is controlled by finance_roles and finance_permissions.',
            ),
            'endpoints' => array(
                'GET users/me' => 'Current session user from factor (forwards browser cookie to Main User API).',
                'GET users/factor' => 'Search factor users (page, limit, search, status).',
                'GET users/factor/{external_user_id}' => 'One factor user by external user ID.',
                'GET users' => 'List finance_users with finance roles/permissions.',
                'GET users/{finance_user_id}' => 'One finance user with optional factor profile.',
                'GET users/{finance_user_id}/roles' => 'Finance roles for a finance user.',
                'GET users/{finance_user_id}/permissions' => 'Finance permissions for a finance user.',
                'POST users/sync' => 'Sync one user from factor into finance_users.',
                'POST users/sync/bulk' => 'Sync a page of factor users into finance_users.',
            ),
        ), 'Finance user API contract.');
    }

    public function me()
    {
        $result = $this->directory->mainUserApi()->currentUser();
        if (empty($result['success']) || empty($result['user'])) {
            return $this->jsonError(
                (string) ($result['message'] ?? 'Unable to resolve session user from factor.'),
                (int) ($result['status_code'] ?? 401)
            );
        }

        $factorUser = $this->directory->normalizeFactorUserRow($result['user']);
        $companyId = (int) ($this->request->getGet('company_id') ?: 1);
        $branchId = (int) ($this->request->getGet('branch_id') ?: 0);

        $financeUser = $this->directory->enrichFinanceUser(
            $this->financeUserFromExternal((int) $factorUser['external_user_id'], (string) $factorUser['email'], $companyId)
        );

        return $this->jsonSuccess(array(
            'factor_user' => $factorUser,
            'finance_user' => $financeUser,
            'source' => (string) ($result['source'] ?? 'universal_main_user_api'),
        ), 'Current session user loaded.');
    }

    public function factorList()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'users.factor.list');
        if ($auth !== null) {
            return $auth;
        }

        $page = max(1, (int) ($this->request->getGet('page') ?: 1));
        $limit = max(1, min(100, (int) ($this->request->getGet('limit') ?: 25)));
        $search = trim((string) ($this->request->getGet('search') ?: ''));
        $status = trim((string) ($this->request->getGet('status') ?: ''));

        $result = $this->directory->searchFactorUsers($page, $limit, $search, $status);
        if (empty($result['success'])) {
            return $this->jsonError((string) ($result['message'] ?? 'Unable to load factor users.'), (int) ($result['status_code'] ?? 502));
        }

        return $this->jsonSuccess(array(
            'users' => $result['users'],
            'pagination' => $result['pagination'],
            'source' => $result['source'],
        ), 'Factor users loaded.');
    }

    public function factorShow($externalUserId = 0)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'users.factor.show');
        if ($auth !== null) {
            return $auth;
        }

        $result = $this->directory->getFactorUserById((int) $externalUserId);
        if (empty($result['success'])) {
            return $this->jsonError((string) ($result['message'] ?? 'Factor user not found.'), (int) ($result['status_code'] ?? 404));
        }

        return $this->jsonSuccess(array(
            'factor_user' => $result['factor_user'],
            'source' => $result['source'],
        ), 'Factor user loaded.');
    }

    public function index()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'users.list');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = (int) ($this->request->getGet('company_id') ?: 0);
        $page = max(1, (int) ($this->request->getGet('page') ?: 1));
        $limit = max(1, min(100, (int) ($this->request->getGet('limit') ?: 25)));
        $search = trim((string) ($this->request->getGet('search') ?: ''));

        $result = $this->directory->listFinanceUsers($companyId, $page, $limit, $search);
        return $this->jsonSuccess(array(
            'users' => $result['users'],
            'pagination' => $result['pagination'],
        ), 'Finance users loaded.');
    }

    public function show($financeUserId = 0)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'users.show');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = (int) ($this->request->getGet('company_id') ?: 0);
        $includeFactor = (int) ($this->request->getGet('include_factor') ?: 1) === 1;

        $result = $this->directory->getFinanceUserById((int) $financeUserId, $companyId, $includeFactor);
        if (empty($result['success'])) {
            return $this->jsonError((string) ($result['message'] ?? 'Finance user not found.'), (int) ($result['status_code'] ?? 404));
        }

        return $this->jsonSuccess(array(
            'finance_user' => $result['finance_user'],
            'finance_roles' => $result['finance_roles'],
            'finance_permissions' => $result['finance_permissions'],
            'factor_user' => $result['factor_user'],
            'identity_source' => $result['identity_source'],
            'authorization_source' => $result['authorization_source'],
        ), 'Finance user loaded.');
    }

    public function roles($financeUserId = 0)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'users.roles');
        if ($auth !== null) {
            return $auth;
        }

        $result = $this->directory->getFinanceUserById((int) $financeUserId, (int) ($this->request->getGet('company_id') ?: 0), false);
        if (empty($result['success'])) {
            return $this->jsonError((string) ($result['message'] ?? 'Finance user not found.'), (int) ($result['status_code'] ?? 404));
        }

        return $this->jsonSuccess(array(
            'finance_user_id' => (int) ($result['finance_user_id'] ?? 0),
            'finance_roles' => $result['finance_roles'],
            'authorization_source' => 'finance_db',
        ), 'Finance roles loaded.');
    }

    public function permissions($financeUserId = 0)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'users.permissions');
        if ($auth !== null) {
            return $auth;
        }

        $result = $this->directory->getFinanceUserById((int) $financeUserId, (int) ($this->request->getGet('company_id') ?: 0), false);
        if (empty($result['success'])) {
            return $this->jsonError((string) ($result['message'] ?? 'Finance user not found.'), (int) ($result['status_code'] ?? 404));
        }

        return $this->jsonSuccess(array(
            'finance_user_id' => (int) ($result['finance_user_id'] ?? 0),
            'finance_permissions' => $result['finance_permissions'],
            'authorization_source' => 'finance_db',
        ), 'Finance permissions loaded.');
    }

    public function sync()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'users.sync');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $externalUserId = (int) ($body['external_user_id'] ?? $body['user_id'] ?? $body['factor_user_id'] ?? 0);
        $email = trim((string) ($body['email'] ?? ''));
        $companyId = (int) ($body['company_id'] ?? ($this->request->getGet('company_id') ?: 1));
        $branchId = (int) ($body['branch_id'] ?? 0);

        $result = $this->directory->syncUserFromFactor($externalUserId, $email, $companyId, $branchId);
        if (empty($result['success'])) {
            return $this->jsonError((string) ($result['message'] ?? 'Sync failed.'), (int) ($result['status_code'] ?? 422));
        }

        return $this->jsonSuccess(array(
            'finance_user' => $result['finance_user'],
            'finance_roles' => $result['finance_roles'],
            'finance_permissions' => $result['finance_permissions'],
            'factor_user' => $result['factor_user'],
            'identity_source' => 'universal_main_user_api',
            'authorization_source' => 'finance_db',
        ), 'User synced into finance_users.');
    }

    public function syncBulk()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'users.sync.bulk');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = (int) ($body['company_id'] ?? 1);
        $branchId = (int) ($body['branch_id'] ?? 0);
        $page = max(1, (int) ($body['page'] ?? 1));
        $limit = max(1, min(100, (int) ($body['limit'] ?? 25)));
        $search = trim((string) ($body['search'] ?? ''));
        $status = trim((string) ($body['status'] ?? 'active'));

        $factorResult = $this->directory->searchFactorUsers($page, $limit, $search, $status);
        if (empty($factorResult['success'])) {
            return $this->jsonError((string) ($factorResult['message'] ?? 'Unable to load factor users for sync.'), (int) ($factorResult['status_code'] ?? 502));
        }

        $synced = array();
        $failed = array();
        foreach ((array) ($factorResult['users'] ?? array()) as $factorUser) {
            $externalUserId = (int) ($factorUser['external_user_id'] ?? 0);
            if ($externalUserId <= 0 || empty($factorUser['is_active'])) {
                $failed[] = array('external_user_id' => $externalUserId, 'reason' => 'inactive_or_invalid');
                continue;
            }

            $syncResult = $this->directory->syncUserFromFactor(
                $externalUserId,
                (string) ($factorUser['email'] ?? ''),
                $companyId,
                $branchId
            );

            if (!empty($syncResult['success'])) {
                $synced[] = array(
                    'external_user_id' => $externalUserId,
                    'finance_user_id' => (int) ($syncResult['finance_user_id'] ?? 0),
                );
            } else {
                $failed[] = array(
                    'external_user_id' => $externalUserId,
                    'reason' => (string) ($syncResult['message'] ?? 'sync_failed'),
                );
            }
        }

        return $this->jsonSuccess(array(
            'synced' => $synced,
            'failed' => $failed,
            'pagination' => $factorResult['pagination'],
            'company_id' => $companyId,
        ), 'Bulk user sync completed.');
    }

    protected function financeUserFromExternal($externalUserId, $email, $companyId)
    {
        if ($externalUserId <= 0 && trim($email) === '') {
            return array();
        }

        if (!$this->tableExists('finance_users')) {
            return array();
        }

        $builder = $this->db->table('finance_users fu')->select('fu.*, fu.id AS finance_user_id');
        if ($companyId > 0) {
            $builder->where('fu.company_id', $companyId);
        }

        if ($externalUserId > 0) {
            $builder->where('fu.external_user_id', $externalUserId);
        } else {
            $builder->groupStart()
                ->where('fu.external_email', $email)
                ->orWhere('fu.work_email', $email)
                ->groupEnd();
        }

        $row = $builder->orderBy('fu.id', 'ASC')->get()->getRowArray();
        return is_array($row) ? $row : array();
    }
}
