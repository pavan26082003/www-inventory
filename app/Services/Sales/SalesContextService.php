<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Resolves Factor identity, the Factor sales_crm grant, and the local sales_db tenant map.
 * Does not query erp_db or invent new Factor IDs.
 * PHP 7.4 compatible.
 */
class SalesContextService
{
    /** @var SalesIdentityAccessService */
    protected $identityAccess;

    public function __construct($access = null, $entitlement = null, ?SalesIdentityAccessService $identityAccess = null)
    {
        unset($access, $entitlement);
        $this->identityAccess = $identityAccess ?: new SalesIdentityAccessService();
    }

    /**
     * @param object|null $loginUser eFactor Users_model access info
     * @param \CodeIgniter\HTTP\IncomingRequest|null $request
     * @param \CodeIgniter\Session\Session|null $session
     */
    public function build($loginUser, $request = null, $session = null): array
    {
        // Do not run schema/backfill on ordinary context builds (Phase 2+).
        $factor = $this->resolveFactorIdentity($loginUser, $request, $session);
        $userId = (int) ($factor['id'] ?? 0);
        $email = (string) ($factor['email'] ?? '');
        $status = strtolower(trim((string) ($factor['status'] ?? ($loginUser->status ?? 'active'))));
        $disabled = !empty($factor['disabled']) || $status === 'inactive' || $status === 'disabled' || $status === 'banned';

        $first = trim((string) ($factor['first_name'] ?? ($loginUser->first_name ?? '')));
        $last = trim((string) ($factor['last_name'] ?? ($loginUser->last_name ?? '')));
        $display = trim($first . ' ' . $last);
        if ($display === '') {
            $display = (string) ($factor['display_name'] ?? ($loginUser->user_name ?? ($email !== '' ? $email : 'Sales User')));
        }

        $photo = trim((string) ($loginUser->image ?? $loginUser->profile_image ?? ''));
        $photoUrl = '';
        if ($photo !== '' && function_exists('get_avatar')) {
            $photoUrl = (string) get_avatar($photo);
        } elseif ($photo !== '' && function_exists('base_url')) {
            $photoUrl = base_url(ltrim($photo, '/'));
        }

        $requestedFactorBrand = '';
        $requestedFactorBranch = '';
        $requestedLocalCompany = 0;
        $requestedLocalBranch = 0;
        $requestHadBrand = false;
        $requestHadBranch = false;
        $allBranchesScope = false;
        $explicitScope = '';
        if ($request) {
            // Explicit scope from API/bootstrap (multi-tab safe). Values: all | branch
            $explicitScope = strtolower(trim((string) ($request->getGet('branch_scope') ?? '')));
            if ($explicitScope === 'all_branches' || $explicitScope === 'all-branches') {
                $explicitScope = 'all';
            }
            $rawBrandParam = $request->getGet('factor_brand_id');
            if ($rawBrandParam === null) {
                $rawBrandParam = $request->getGet('brand_id');
            }
            if ($rawBrandParam === null) {
                $rawBrandParam = $request->getGet('brand_code');
            }
            if ($rawBrandParam === null) {
                $rawBrandParam = $request->getGet('company_id');
            }
            $rawBranchParam = $request->getGet('factor_branch_id');
            if ($rawBranchParam === null) {
                $rawBranchParam = $request->getGet('branch_id');
            }
            if ($rawBranchParam === null) {
                $rawBranchParam = $request->getGet('branch_code');
            }
            $rawBrand = trim((string) ($rawBrandParam ?? ''));
            $rawBranch = trim((string) ($rawBranchParam ?? ''));
            if ($this->isAllBranchesToken($rawBranch)) {
                $rawBranch = '';
                $explicitScope = $explicitScope !== '' ? $explicitScope : 'all';
            }
            $requestHadBrand = $rawBrandParam !== null && $rawBrand !== '';
            $requestHadBranch = $rawBranchParam !== null && $rawBranch !== '';
            if ($explicitScope === 'all' || ($requestHadBrand && !$requestHadBranch && $explicitScope !== 'branch')) {
                // Brand-only / explicit All Branches: never reuse a prior BH… from PHP session (multi-tab).
                $allBranchesScope = true;
                $requestedFactorBranch = '';
            }
            if ($rawBrand !== '' && !ctype_digit($rawBrand)) {
                $requestedFactorBrand = strtoupper($rawBrand);
            } elseif ($rawBrand !== '' && ctype_digit($rawBrand)) {
                $mapped = \App\Services\ERP\CanonicalBrandId::code($rawBrand);
                if ($mapped !== '') {
                    $requestedFactorBrand = $mapped;
                } else {
                    $requestedLocalCompany = (int) $rawBrand;
                }
            }
            if (!$allBranchesScope && $rawBranch !== '' && !ctype_digit($rawBranch)) {
                // Canonical Factor branch codes are uppercase BH…
                $requestedFactorBranch = strtoupper($rawBranch);
            } elseif (!$allBranchesScope && $rawBranch !== '' && ctype_digit($rawBranch)) {
                $requestedLocalBranch = (int) $rawBranch;
            }
        }
        // The Factor entry API resolves an empty brand. Do not call Factor launch services here.
        // Session is a last-resort fallback ONLY when this request carries no brand/branch/scope
        // (deep link without query). Never let another tab's session override an explicit launch.
        if ($session && !$requestHadBrand && !$requestHadBranch && $explicitScope === '') {
            if ($requestedFactorBrand === '') {
                $requestedFactorBrand = strtoupper(trim((string) ($session->get('sales_factor_brand_id') ?: '')));
            }
            if (!$allBranchesScope && $requestedFactorBranch === '') {
                $sessionScope = strtolower(trim((string) ($session->get('sales_branch_scope') ?: '')));
                if ($sessionScope === 'all') {
                    $allBranchesScope = true;
                } else {
                    $requestedFactorBranch = strtoupper(trim((string) ($session->get('sales_factor_branch_id') ?: '')));
                }
            }
            if ($requestedLocalCompany <= 0) {
                $requestedLocalCompany = (int) ($session->get('sales_active_brand_id') ?: 0);
            }
            if ($requestedLocalBranch <= 0) {
                $requestedLocalBranch = (int) ($session->get('sales_active_branch_id') ?: 0);
            }
        }

        // "All branches" in Sales means every branch this employee is authorized for.
        // Resolve that set before Factor entry so a single-branch grant is authorized
        // as that concrete branch. Never send the company-wide token and then retry it.
        $concreteGrantIds = null;
        $gateBranchHint = $requestedFactorBranch;
        $entryReady = true;
        $entryDenial = '';
        $entryDiagnostic = array();
        $entryDenyCode = 'factor_api_unavailable';
        if ($allBranchesScope) {
            $entry = $this->resolveAllBranchesEntry($userId, $requestedFactorBrand);
            if (empty($entry['available'])) {
                $entryReady = false;
                $entryDenial = (string) ($entry['message'] ?? 'Factor branch authorization could not be checked.');
                $entryDiagnostic = isset($entry['diagnostic']) && is_array($entry['diagnostic']) ? $entry['diagnostic'] : array();
            } elseif (!empty($entry['deny'])) {
                $entryReady = false;
                $entryDenyCode = 'access_denied_module_grant_missing';
                $entryDenial = (string) ($entry['message'] ?? 'No authorized Sales branch is available for this company.');
            } else {
                $gateBranchHint = (string) ($entry['hint'] ?? '');
                if (empty($entry['company_wide'])) {
                    $concreteGrantIds = isset($entry['ids']) && is_array($entry['ids']) ? $entry['ids'] : array();
                }
            }
        }
        $method = $request ? strtolower((string) $request->getMethod()) : 'get';
        $freshFactorDecision = $request && ($method !== 'get' || $this->isSensitiveRead($request));
        if (!$entryReady) {
            $gate = array(
                'allowed' => false,
                'denial_reason' => $entryDenyCode,
                'deny_message' => $entryDenial,
                'brand_id' => 0,
                'company_id' => 0,
                'branch_id' => 0,
                'erp_user_id' => $userId,
                'factor_brand_id' => $requestedFactorBrand,
                'factor_branch_id' => '',
                'factor_auth_branch_id' => '',
                'brand_name' => '',
                'access_level' => '',
                'sales_enabled' => false,
                'crm_enabled' => false,
                'diagnostic' => $entryDiagnostic,
            );
        } else {
            $gate = $this->identityAccess->resolve(
                $userId,
                $email,
                $requestedFactorBrand,
                $gateBranchHint,
                $requestedLocalCompany,
                $requestedLocalBranch,
                $freshFactorDecision
            );
        }
        if ($concreteGrantIds !== null && !empty($gate['allowed'])) {
            $gate['sales_branch_ids'] = $concreteGrantIds;
        }

        $brandId = (int) ($gate['brand_id'] ?? 0);
        $companyId = (int) ($gate['company_id'] ?? $brandId);
        $branchId = (int) ($gate['branch_id'] ?? 0);
        $erpUserId = (int) ($gate['erp_user_id'] ?? $userId);
        $erpCanAccess = !empty($gate['allowed']);
        $accessLevel = (string) ($gate['access_level'] ?? '');
        $factorBrandId = (string) ($gate['factor_brand_id'] ?? '');
        // Operative auth branch from Factor (may be head office when All Branches).
        $factorAuthBranchId = strtoupper(trim((string) ($gate['factor_auth_branch_id'] ?? $gate['factor_branch_id'] ?? '')));
        // Effective data scope: never fall back to sales_tenant_factor_map / Main Factory on brand-only.
        if ($allBranchesScope) {
            $factorBranchId = '';
        } elseif ($requestedFactorBranch !== '') {
            // Keep the explicitly requested Factor branch for data filtering.
            // Do NOT replace it with the gate's operative/auth branch — that value is often
            // the user's default (e.g. Main Factory) and was wiping Corporate / other BH filters.
            if ($factorAuthBranchId !== '' && strcasecmp($factorAuthBranchId, $requestedFactorBranch) === 0) {
                $factorBranchId = $factorAuthBranchId;
            } else {
                $factorBranchId = $requestedFactorBranch;
            }
        } else {
            $factorBranchId = $factorAuthBranchId;
        }
        $isAdmin = !empty($loginUser->is_admin) || !empty($factor['is_admin']) || in_array(strtolower($accessLevel), array('owner', 'admin'), true);

        $salesEnabled = !empty($gate['sales_enabled']);
        $crmEnabled = !empty($gate['crm_enabled']);
        if ($this->isCrmForceDisabled($companyId)) {
            $crmEnabled = false;
        }

        $canAccess = false;
        $denyReason = '';
        $denialCode = (string) ($gate['denial_reason'] ?? '');
        if ($userId <= 0) {
            $denyReason = 'Please sign in with eFactor to open Sales.';
            $denialCode = 'access_denied_factor_user_not_registered';
        } elseif ($disabled) {
            $denyReason = 'This eFactor account is inactive and cannot access Sales.';
            $denialCode = 'access_denied_factor_user_not_verified';
        } elseif (!$erpCanAccess) {
            $denyReason = (string) ($gate['deny_message'] ?? 'ACCESS DENIED: Factor Sales access and the local Sales brand map do not match.');
            if ($denialCode === '') {
                $denialCode = 'access_denied_erp_module_access_inactive';
            }
        } else {
            $canAccess = true;
        }

        if ($canAccess && $brandId <= 0) {
            $canAccess = false;
            $denyReason = 'Local Sales brand mapping is missing for the authorized Factor brand.';
            $denialCode = 'access_denied_local_brand_mismatch';
        }

        $resolvedBranchScope = ($allBranchesScope || $factorBranchId === '') ? 'all' : 'branch';
        // Session mirror is informational only (last launch). Request query remains authoritative per tab.
        if ($session && $canAccess) {
            $session->set('sales_active_brand_id', $brandId);
            $session->set('sales_active_branch_id', $branchId);
            $session->set('sales_factor_brand_id', $factorBrandId);
            $session->set('sales_factor_branch_id', $factorBranchId);
            $session->set('sales_factor_auth_branch_id', $factorAuthBranchId);
            $session->set('sales_branch_scope', $resolvedBranchScope);
            $session->set('sales_external_user_id', $userId);
        }

        $scope = array(
            'brand_id' => $brandId,
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'erp_user_id' => $erpUserId,
            'brand_name' => (string) ($gate['brand_name'] ?? ''),
            'brand_code' => $factorBrandId !== '' ? $factorBrandId : (string) ($gate['brand_code'] ?? ''),
            'logo_path' => '',
            'access_level' => $accessLevel,
            'can_access' => $canAccess ? 1 : 0,
            'factor_brand_id' => $factorBrandId,
            'factor_branch_id' => $factorBranchId,
            'factor_auth_branch_id' => $factorAuthBranchId,
            'branch_scope' => $resolvedBranchScope,
            'denial_reason' => $denialCode,
        );

        $roleUserId = $erpUserId > 0 ? $erpUserId : $userId;
        unset($roleUserId);
        // Do not replace this launch's company with another brand's Sales role row.
        $roles = $this->loadSalesRoles($userId, $companyId, $brandId, $erpUserId, $factorBrandId, $factorBranchId);
        $isFactorBrandOwner = false;
        // Control Centre "Owner" is brands.current_owner_user_id. Sales My Profile
        // previously only promoted Owner when ultimateOwner() also passed a
        // sales_crm module grant on a concrete BH — so a Control Centre owner
        // with a local sales_executive row stayed labelled Sales Executive.
        if ($canAccess && $factorBrandId !== '') {
            try {
                $isFactorBrandOwner = (new SalesFactorApiClient())->isCurrentOwner($userId, $factorBrandId);
            } catch (\Throwable $e) {
                log_message('error', 'Sales Factor owner check failed: ' . $e->getMessage());
                $isFactorBrandOwner = false;
            }
        }
        if ($isFactorBrandOwner) {
            $roles = $this->ensureOwnerRoleFirst($roles);
            $isAdmin = true;
            $accessLevel = 'owner';
        } else {
            $keptRoles = array();
            foreach ($roles as $roleRow) {
                if (strtolower((string) ($roleRow['code'] ?? '')) === 'owner') {
                    continue;
                }
                $keptRoles[] = $roleRow;
            }
            $roles = $keptRoles;
            if (strtolower((string) $accessLevel) === 'owner') {
                $accessLevel = 'viewer';
            }
            if ($canAccess && !$roles) {
                $canAccess = false;
                $denyReason = 'A local Sales role is required for this brand.';
                $denialCode = 'access_denied_local_role_missing';
                $scope['can_access'] = 0;
                $scope['denial_reason'] = $denialCode;
            }
        }
        $permissions = $this->loadPermissions($roles, $companyId, $brandId, $isAdmin, $accessLevel, $erpUserId > 0 ? $erpUserId : $userId);
        foreach ($roles as $roleRow) {
            $roleCode = strtolower((string) ($roleRow['code'] ?? ''));
            if (in_array($roleCode, array('sales_administrator', 'erp_owner', 'owner', 'admin'), true)) {
                $isAdmin = true;
            }
        }
        $accessScope = $this->resolveAccessScope($roles, $permissions, $isAdmin, $accessLevel);
        $factorBranchRows = $this->loadFactorBranches($userId, $factorBrandId);
        $salesBranchIds = isset($gate['sales_branch_ids']) && is_array($gate['sales_branch_ids']) ? $gate['sales_branch_ids'] : array();
        if ($salesBranchIds) {
            $salesAllowed = array();
            foreach ($salesBranchIds as $salesBranchId) {
                $salesBranchId = strtoupper(trim((string) $salesBranchId));
                if ($salesBranchId !== '') {
                    $salesAllowed[$salesBranchId] = true;
                }
            }
            $filteredBranches = array();
            foreach ($factorBranchRows as $branchRow) {
                $branchKey = strtoupper(trim((string) ($branchRow['branch_id'] ?? $branchRow['id'] ?? '')));
                if ($branchKey !== '' && isset($salesAllowed[$branchKey])) {
                    $filteredBranches[] = $branchRow;
                }
            }
            $factorBranchRows = $filteredBranches;
        }
        $effectiveBranches = (new SalesBranchAccessService())->effective(
            $userId,
            $factorBrandId,
            $factorBranchRows,
            $isFactorBrandOwner
        );
        $allowedBranchIds = array();
        foreach ($effectiveBranches as $branchRow) {
            $allowedBranchIds[] = (string) $branchRow['branch_id'];
        }
        if ($canAccess && $factorBranchId !== '' && !in_array($factorBranchId, $allowedBranchIds, true)) {
            $canAccess = false;
            $denyReason = 'This branch is not in your authorized Sales branches for this company.';
            $denialCode = 'access_denied_branch';
            $scope['can_access'] = 0;
            $scope['denial_reason'] = $denialCode;
        }

        $demoMode = $this->resolveDemoMode();

        // Module surfaces: independently deployable. Home only when both are on.
        $modules = array(
            'sales' => $canAccess && $salesEnabled,
            'crm' => $canAccess && $crmEnabled,
            'home' => $canAccess && $salesEnabled && $crmEnabled,
        );

        $built = array(
            'can_access' => $canAccess,
            'can_login' => $canAccess,
            'status' => $disabled ? 'inactive' : 'active',
            'deny_reason' => $denyReason,
            'denial_reason' => (string) ($scope['denial_reason'] ?? $denialCode ?? ''),
            'company_id' => $companyId > 0 ? $companyId : $brandId,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'factor_brand_id' => (string) ($scope['factor_brand_id'] ?? ''),
            'factor_branch_id' => (string) ($scope['factor_branch_id'] ?? ''),
            'factor_auth_branch_id' => (string) ($scope['factor_auth_branch_id'] ?? ''),
            'branch_scope' => (string) ($scope['branch_scope'] ?? 'all'),
            'brand_name' => (string) ($scope['brand_name'] ?? 'Sales'),
            'brand_code' => (string) ($scope['brand_code'] ?? 'SALES'),
            'brand_logo_url' => (string) ($scope['logo_path'] ?? ''),
            'user_id' => $userId,
            'erp_user_id' => $erpUserId > 0 ? $erpUserId : $userId,
            'external_user_id' => $userId,
            'display_name' => $display,
            'email' => $email !== '' ? $email : (string) ($loginUser->email ?? ''),
            'is_admin' => $isAdmin,
            'erp_can_access' => $erpCanAccess,
            'role_name' => $this->primaryRole($roles, $isAdmin)['name'],
            'role_key' => $this->primaryRole($roles, $isAdmin)['code'],
            'role_keys' => array_values(array_unique(array_map(function ($r) {
                return (string) $r['code'];
            }, $roles))),
            'roles' => $roles,
            'access_level' => $accessLevel !== '' ? $accessLevel : ($isAdmin ? 'admin' : 'user'),
            'access_scope' => $accessScope,
            'standalone' => true,
            'permissions' => $permissions,
            'profile_photo_url' => $photoUrl,
            'hrms_brand_id' => $brandId,
            'module_key' => $salesEnabled ? 'sales' : ($crmEnabled ? 'crm' : 'sales'),
            'module_code' => $salesEnabled ? 'SALES' : ($crmEnabled ? 'CRM' : 'SALES'),
            'modules' => $modules,
            'demo_mode' => $demoMode,
            'team_ids' => $this->loadTeamIds($userId, $companyId, $brandId),
            'access_diagnostic' => isset($gate['diagnostic']) && is_array($gate['diagnostic']) ? $gate['diagnostic'] : array(),
            'factor_branches' => $effectiveBranches,
            'allowed_branch_ids' => $allowedBranchIds,
            'territories' => $this->loadTerritories($userId, $companyId, $brandId),
            'integrations' => array(
                // Honest flags: true = connected & usable; false = available/optional but not wired.
                'hrms' => true,
                'crm' => $crmEnabled,
                'inventory' => (bool) (getenv('SALES_INVENTORY_CONNECTED') ?: false),
                'finance' => (bool) (getenv('SALES_FINANCE_CONNECTED') ?: false),
                'manufacturing' => (bool) (getenv('SALES_MANUFACTURING_CONNECTED') ?: false),
                'procurement' => (bool) (getenv('SALES_PROCUREMENT_CONNECTED') ?: false),
                'dms' => (bool) (getenv('SALES_DMS_CONNECTED') ?: false),
            ),
        );
        return $this->applySignedInContext($built, $session);
    }

    /**
     * Dashboard follows the signed-in factor user and the company subscription.
     * A stored role preview is cleared and is not applied.
     */
    protected function applySignedInContext(array $built, $session): array
    {
        if ($session) {
            $session->remove('sales_dashboard_preview');
        }
        $built['can_preview'] = false;
        $built['preview_active'] = false;
        $built['preview_role_key'] = '';
        $built['actual_role_key'] = (string) ($built['role_key'] ?? '');
        $built['actual_role_name'] = (string) ($built['role_name'] ?? '');
        $built['actual_access_scope'] = (string) ($built['access_scope'] ?? '');
        $built['actual_is_admin'] = !empty($built['is_admin']);
        \App\Models\Sales\SalesBaseModel::rememberContext($built);
        return $built;
    }

    /**
     * Contact, money, employee, role, and export reads skip the 60-second allow.
     */
    protected function isSensitiveRead($request)
    {
        $path = strtolower((string) $request->getUri()->getPath());
        foreach (array(
            '/employees',
            '/roles',
            '/permissions',
            '/contacts',
            '/customers',
            '/accounts',
            '/quotations',
            '/quotes',
            '/invoices',
            '/payments',
            '/reports',
            '/export',
        ) as $needle) {
            if (strpos($path, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    protected function resolveFactorIdentity($loginUser, $request, $session): array
    {
        $userId = 0;
        $email = '';
        if ($request) {
            $userId = (int) ($request->getGet('user_id') ?: $request->getGet('external_user_id') ?: 0);
            $email = trim((string) ($request->getGet('appuser') ?: $request->getGet('email') ?: ''));
            if ($email !== '') {
                $email = urldecode($email);
            }
        }
        if ($userId <= 0) {
            $userId = (int) ($loginUser->id ?? 0);
        }
        if ($email === '') {
            $email = trim((string) ($loginUser->email ?? ''));
        }
        if ($userId <= 0 && $session) {
            $userId = (int) ($session->get('sales_external_user_id') ?: $session->get('user_id') ?: 0);
        }
        if ($email === '' && $session) {
            $email = trim((string) ($session->get('appuser') ?: $session->get('email') ?: ''));
        }

        $row = $this->loadFactorUser($userId, $email);
        if (!empty($row['id'])) {
            $userId = (int) $row['id'];
        }
        if ($email === '' && !empty($row['email'])) {
            $email = (string) $row['email'];
        }
        if ($session && $userId > 0) {
            $session->set('sales_external_user_id', $userId);
            $session->set('user_id', $userId);
            if ($email !== '') {
                $session->set('appuser', $email);
            }
        }

        return array(
            'id' => $userId,
            'email' => $email,
            'first_name' => (string) ($row['first_name'] ?? ($loginUser->first_name ?? '')),
            'last_name' => (string) ($row['last_name'] ?? ($loginUser->last_name ?? '')),
            'display_name' => (string) ($row['display_name'] ?? ''),
            'status' => (string) ($row['status'] ?? ($loginUser->status ?? 'active')),
            'is_admin' => !empty($row['is_admin']) || !empty($loginUser->is_admin),
            'disabled' => !empty($row['disabled']),
        );
    }

    protected function loadFactorUser(int $userId, string $email): array
    {
        // Prefer Factor Identity HTTP API — do not open factor_db2 from Sales.
        try {
            $client = new SalesFactorApiClient();
            $result = $client->lookupIdentity($userId, $email);
            if (!empty($result['api_available']) && !empty($result['data']['exists'])) {
                $data = $result['data'];
                return array(
                    'id' => (int) ($data['user_id'] ?? $data['id'] ?? $userId),
                    'email' => (string) ($data['email'] ?? $email),
                    'first_name' => (string) ($data['first_name'] ?? ''),
                    'last_name' => (string) ($data['last_name'] ?? ''),
                    'display_name' => (string) ($data['display_name'] ?? ''),
                    'status' => (string) ($data['status'] ?? 'active'),
                    'is_admin' => false,
                    'disabled' => empty($data['usable']) && empty($data['is_active']),
                );
            }
            if (!empty($result['api_available']) && empty($result['data']['exists'])) {
                return array();
            }
        } catch (\Throwable $e) {
            log_message('error', 'Sales Factor identity API failed: ' . $e->getMessage());
        }
        return array();
    }

    protected function resolveErpScope(int $factorUserId, string $email, int $requestedBrandId, int $requestedBranchId, $session): array
    {
        $empty = array(
            'brand_id' => 0,
            'company_id' => 0,
            'branch_id' => 0,
            'erp_user_id' => 0,
            'brand_name' => '',
            'brand_code' => '',
            'logo_path' => '',
            'access_level' => 'restricted',
            'can_access' => 0,
        );

        if ($factorUserId <= 0 && $email === '') {
            return $empty;
        }
        unset($requestedBrandId, $requestedBranchId, $session);
        return $empty;
    }

    /**
     * Sales role rows are stored for the Sales company. Use that company when
     * the user's default ERP brand has no Sales role of its own.
     */
    protected function alignSalesCompany(int $userId, int $companyId): int
    {
        if ($userId <= 0) {
            return $companyId;
        }
        try {
            $model = new SalesBaseModel();
            if (!$model->tableExists('sales_user_roles')) {
                return $companyId;
            }
            if ($companyId > 0) {
                $builder = $model->db()->table('sales_user_roles')
                    ->where('user_id', $userId)->where('status', 'active');
                if ($model->salesUserRolesHasColumn('company_id')) {
                    $builder->where('company_id', $companyId);
                } elseif ($model->salesUserRolesHasColumn('brand_id')) {
                    $factorBrand = $model->factorBrandId(array('company_id' => $companyId, 'brand_id' => $companyId));
                    if ($factorBrand !== '') {
                        $builder->where('brand_id', $factorBrand);
                    }
                }
                if ($builder->countAllResults() > 0) {
                    return $companyId;
                }
            }
        } catch (\Throwable $e) {
        }
        return $companyId;
    }

    /**
     * @param array<int,array<string,mixed>> $roles
     * @return array{code:string,name:string}
     */
    /**
     * Put Factor/Control Centre Owner ahead of any Sales operative role.
     *
     * @param array<int,array<string,mixed>> $roles
     * @return array<int,array<string,mixed>>
     */
    protected function ensureOwnerRoleFirst(array $roles): array
    {
        $filtered = array();
        foreach ($roles as $role) {
            if (strtolower((string) ($role['code'] ?? '')) === 'owner') {
                continue;
            }
            $filtered[] = $role;
        }
        array_unshift($filtered, array(
            'code' => 'owner',
            'name' => 'Owner',
            'source' => 'factor_owner',
            'access_scope' => 'organisation',
        ));
        return $filtered;
    }

    protected function primaryRole(array $roles, bool $isAdmin): array
    {
        $fallbackCode = $isAdmin ? 'sales_administrator' : 'sales_executive';
        $fallbackName = $isAdmin ? 'Sales Administrator' : 'Sales User';

        // Always prefer Owner (Control Centre / Factor) over Sales Executive etc.
        foreach ($roles as $role) {
            if (strtolower((string) ($role['code'] ?? '')) === 'owner'
                || (string) ($role['source'] ?? '') === 'factor_owner') {
                return array(
                    'code' => 'owner',
                    'name' => (string) ($role['name'] ?? 'Owner'),
                );
            }
        }

        if ($isAdmin) {
            return array(
                'code' => (string) ($roles[0]['code'] ?? $fallbackCode),
                'name' => (string) ($roles[0]['name'] ?? $fallbackName),
            );
        }
        foreach ($roles as $role) {
            if (($role['source'] ?? '') === 'sales') {
                return array('code' => (string) $role['code'], 'name' => (string) $role['name']);
            }
        }
        return array(
            'code' => (string) ($roles[0]['code'] ?? $fallbackCode),
            'name' => (string) ($roles[0]['name'] ?? $fallbackName),
        );
    }

    protected function loadSalesRoles(int $userId, int $companyId, int $brandId, int $erpUserId = 0, string $factorBrandId = '', string $factorBranchId = ''): array
    {
        $roles = array();
        $factorBrandId = strtoupper(trim($factorBrandId));
        $factorBranchId = strtoupper(trim($factorBranchId));
        if ($factorBrandId === '' || !preg_match('/^BR[A-Z0-9]+$/', $factorBrandId)) {
            return $roles;
        }
        try {
            $model = new SalesBaseModel();
            if ($model->tableExists('sales_user_roles') && $model->tableExists('sales_roles')) {
                $ids = array();
                foreach (array($userId, $erpUserId) as $candidate) {
                    $candidate = (int) $candidate;
                    if ($candidate > 0) {
                        $ids[$candidate] = $candidate;
                    }
                }
                if (!$ids || !$model->salesUserRolesHasColumn('brand_id')) {
                    return $roles;
                }
                $rows = $model->db()->table('sales_user_roles ur')
                    ->select('r.code, r.name, r.access_scope, ur.branch_id, ur.id')
                    ->join('sales_roles r', 'r.code = ur.role_key', 'inner')
                    ->whereIn('ur.user_id', array_values($ids))
                    ->where('ur.brand_id', $factorBrandId)
                    ->where('ur.status', 'active')
                    ->where('r.status', 'active')
                    ->orderBy('ur.id', 'DESC')
                    ->get()
                    ->getResultArray();
                $matched = array();
                $brandWide = array();
                foreach ($rows as $row) {
                    $rowBranch = strtoupper(trim((string) ($row['branch_id'] ?? '')));
                    if ($factorBranchId !== '' && $rowBranch === $factorBranchId) {
                        $matched[] = $row;
                    } elseif ($rowBranch === '') {
                        $brandWide[] = $row;
                    }
                }
                $chosen = $matched ?: ($brandWide ?: $rows);
                foreach ($chosen as $row) {
                    $roles[] = array(
                        'code' => (string) $row['code'],
                        'name' => (string) $row['name'],
                        'access_scope' => (string) ($row['access_scope'] ?? 'own'),
                        'source' => 'sales',
                        'branch_id' => strtoupper(trim((string) ($row['branch_id'] ?? ''))),
                    );
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Sales roles load failed: ' . $e->getMessage());
        }
        unset($companyId, $brandId);
        return $roles;
    }

    protected function loadPermissions(array $roles, int $companyId, int $brandId, bool $isAdmin, string $accessLevel, int $erpUserId = 0): array
    {
        $ownerCodes = array('erp_owner', 'owner', 'admin', 'sales_administrator');
        foreach ($roles as $role) {
            if (in_array(strtolower((string) ($role['code'] ?? '')), $ownerCodes, true)) {
                $isAdmin = true;
                break;
            }
        }
        if ($isAdmin || in_array(strtolower($accessLevel), array('admin', 'owner'), true)) {
            return array('sales.*', 'sales.access', 'dashboard.view');
        }

        $perms = array('sales.access');
        $codes = array();
        foreach ($roles as $role) {
            $codes[] = (string) $role['code'];
        }

        try {
            $model = new SalesBaseModel();
            if ($codes && $model->tableExists('sales_role_permissions')) {
                $rows = $model->db()->table('sales_role_permissions')
                    ->whereIn('role_code', $codes)
                    ->where('is_allowed', 1)
                    ->groupStart()
                    ->where('company_id', $companyId > 0 ? $companyId : 1)
                    ->orWhere('company_id', 0)
                    ->orWhere('company_id', 1)
                    ->groupEnd()
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $perms[] = (string) $row['permission_code'];
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Sales permissions load failed: ' . $e->getMessage());
        }
        return array_values(array_unique($perms));
    }

    protected function resolveAccessScope(array $roles, array $permissions, bool $isAdmin, string $accessLevel): string
    {
        if ($isAdmin || strtolower($accessLevel) === 'admin' || strtolower($accessLevel) === 'owner' || in_array('sales.*', $permissions, true)) {
            return 'organisation';
        }
        $priority = array('organisation' => 6, 'company' => 5, 'brand' => 5, 'branch' => 4, 'territory' => 3, 'team' => 2, 'own' => 1);
        $best = 'own';
        $bestN = 1;
        foreach ($roles as $role) {
            $scope = strtolower((string) ($role['access_scope'] ?? 'own'));
            $n = $priority[$scope] ?? 1;
            if ($n > $bestN) {
                $best = $scope;
                $bestN = $n;
            }
        }
        return $best;
    }

    protected function loadTeamIds(int $userId, int $companyId, int $brandId): array
    {
        try {
            $model = new SalesBaseModel();
            if (!$model->tableExists('sales_team_members')) {
                return array();
            }
            $rows = $model->db()->table('sales_team_members')
                ->select('team_id')
                ->where('user_id', $userId)
                ->where('status', 'active')
                ->get()
                ->getResultArray();
            return array_map(function ($r) {
                return (int) $r['team_id'];
            }, $rows);
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function loadTerritories(int $userId, int $companyId, int $brandId): array
    {
        try {
            $model = new SalesBaseModel();
            if (!$model->tableExists('sales_territory_assignments')) {
                return array();
            }
            $today = date('Y-m-d');
            $rows = $model->db()->table('sales_territory_assignments ta')
                ->select('t.name, t.code')
                ->join('sales_territories t', 't.id = ta.territory_id', 'inner')
                ->where('ta.user_id', $userId)
                ->where('ta.status', 'active')
                ->groupStart()->where('ta.effective_from <=', $today)->orWhere('ta.effective_from', null)->groupEnd()
                ->groupStart()->where('ta.effective_to >=', $today)->orWhere('ta.effective_to', null)->groupEnd()
                ->get()
                ->getResultArray();
            $out = array();
            foreach ($rows as $row) {
                $out[] = (string) ($row['name'] ?: $row['code']);
            }
            return $out;
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * Factor `access` branches for the signed-in owner on the active brand.
     *
     * @return array<int,array{id:string,branch_id:string,branch_code:string,branch_name:string,is_head_office:bool}>
     */
    protected function loadFactorBranches(int $userId, string $factorBrandId): array
    {
        $factorBrandId = strtoupper(trim($factorBrandId));
        if ($userId <= 0 || $factorBrandId === '') {
            return array();
        }
        try {
            $result = (new SalesFactorApiClient())->listBranches($userId, $factorBrandId);
            $out = array();
            $branches = (isset($result['branches']) && is_array($result['branches']))
                ? $result['branches']
                : array();
            foreach ($branches as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $id = \App\Services\Erp\FactorBranchId::normalize($row['id'] ?? '');
                if ($id === '') {
                    continue;
                }
                $out[] = array(
                    'id' => $id,
                    'branch_id' => $id,
                    'branch_code' => (string) ($row['branch_code'] ?? ''),
                    'branch_name' => (string) ($row['branch_name'] ?? $id),
                    'is_head_office' => !empty($row['is_head_office']),
                );
            }
            return $out;
        } catch (\Throwable $e) {
            log_message('error', 'Sales Factor branch list failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Sales "All branches" is the employee's authorized set, not a company-wide grant.
     * Current owners and an active company-wide grant still authorize as All branches.
     * Concrete grants authorize one covering branch and keep the whole set for data.
     *
     * @return array{available:bool,company_wide:bool,hint:string,ids:array<int,string>,message:string,deny:bool}
     */
    protected function resolveAllBranchesEntry($userId, $brandId): array
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $empty = array(
            'available' => true,
            'company_wide' => true,
            'hint' => 'All branches',
            'ids' => array(),
            'message' => '',
            'deny' => false,
        );
        if ($userId <= 0 || $brandId === '') {
            return $empty;
        }
        $client = new SalesFactorApiClient();
        try {
            if ($client->isCurrentOwner($userId, $brandId)) {
                return $empty;
            }
            $listed = $client->listModuleAccessResult($userId, $brandId);
        } catch (\Throwable $e) {
            return array(
                'available' => false,
                'company_wide' => false,
                'hint' => '',
                'ids' => array(),
                'message' => 'Factor branch authorization could not be checked.',
                'deny' => false,
                'diagnostic' => array(
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ),
            );
        }
        if (empty($listed['ok'])) {
            return array(
                'available' => false,
                'company_wide' => false,
                'hint' => '',
                'ids' => array(),
                'message' => (string) ($listed['message'] ?? 'Factor branch authorization could not be checked.'),
                'deny' => false,
                'diagnostic' => isset($listed['diagnostic']) && is_array($listed['diagnostic']) ? $listed['diagnostic'] : array(),
            );
        }
        $ids = array();
        $companyWide = false;
        foreach ($listed['access'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            if (strtoupper(trim((string) ($row['brand_id'] ?? ''))) !== $brandId) {
                continue;
            }
            if (strtolower(trim((string) ($row['access_status'] ?? ''))) !== 'active') {
                continue;
            }
            $moduleKey = (string) ($row['module_key'] ?? '');
            if ($moduleKey === '' || !\App\Services\Factor\FactorModuleKeys::same($moduleKey, \App\Services\Factor\FactorModuleKeys::SALES_CRM)) {
                continue;
            }
            $branchId = trim((string) ($row['branch_id'] ?? ''));
            if ($this->isAllBranchesToken($branchId)) {
                $companyWide = true;
                continue;
            }
            $branchId = strtoupper($branchId);
            if (preg_match('/^BH[A-Z0-9]+$/', $branchId)) {
                $ids[$branchId] = $branchId;
            }
        }
        if ($companyWide) {
            return $empty;
        }
        $ids = array_values($ids);
        if (!$ids) {
            return array(
                'available' => true,
                'company_wide' => false,
                'hint' => '',
                'ids' => array(),
                'message' => 'No authorized Sales branch is available for this company.',
                'deny' => true,
            );
        }
        $hint = $ids[0];
        try {
            $branches = $client->listBranches($userId, $brandId);
            foreach ((array) ($branches['branches'] ?? array()) as $row) {
                if (!is_array($row) || empty($row['is_head_office'])) {
                    continue;
                }
                $headId = strtoupper(trim((string) ($row['id'] ?? ($row['branch_id'] ?? ''))));
                if ($headId !== '' && in_array($headId, $ids, true)) {
                    $hint = $headId;
                    break;
                }
            }
        } catch (\Throwable $e) {
            $hint = $ids[0];
        }
        return array(
            'available' => true,
            'company_wide' => false,
            'hint' => $hint,
            'ids' => $ids,
            'message' => '',
            'deny' => false,
        );
    }

    protected function isAllBranchesToken(string $value): bool
    {
        $value = trim($value);
        if ($value === '') {
            return false;
        }
        return strcasecmp($value, 'All branches') === 0
            || strcasecmp($value, 'all') === 0
            || strcasecmp($value, 'all_branches') === 0
            || strcasecmp($value, 'all-branches') === 0;
    }

    /**
     * Demo seed / offline mock data is allowed only when explicitly enabled.
     * Set SALES_DEMO_MODE=1 (or true) in the environment. Never default on in production.
     */
    protected function resolveDemoMode(): bool
    {
        $raw = getenv('SALES_DEMO_MODE');
        if ($raw === false || $raw === null || $raw === '') {
            $raw = getenv('sales_demo_mode');
        }
        if ($raw === false || $raw === null || $raw === '') {
            return false;
        }
        $v = strtolower(trim((string) $raw));
        return in_array($v, array('1', 'true', 'yes', 'on'), true);
    }

    /** True only when CRM_FORCE_DISABLED_BRANDS lists this company. */
    protected function isCrmForceDisabled(int $companyId): bool
    {
        $raw = getenv('CRM_FORCE_DISABLED_BRANDS') ?: '';
        if ($raw === '') {
            return false;
        }
        $ids = array();
        foreach (explode(',', $raw) as $part) {
            $n = (int) trim($part);
            if ($n > 0) {
                $ids[] = $n;
            }
        }
        return in_array($companyId, $ids, true);
    }
}
