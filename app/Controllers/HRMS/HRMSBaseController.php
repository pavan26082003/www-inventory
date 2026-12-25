<?php

namespace App\Controllers\HRMS;

use App\Controllers\Security_Controller;
use App\Models\HRMS\HRMSBaseModel;
use Config\HRMS_Database;

/**
 * HRMS_BaseController
 *
 * Main website -> HRMS bridge:
 * URL from main website: /hrms/admin?user_id=177&appuser=Demo+Admin
 * This controller maps user_id to hrms_users.external_user_id, stores that bridge in session,
 * and every AJAX request reuses the same resolved HRMS user/brand/role context.
 *
 * PHP 7.4 compatible.
 */
class HRMSBaseController extends Security_Controller
{
    /**
     * Explicit development override. Keep false in committed/server code.
     * The normal CodeIgniter ENVIRONMENT=development flag is also recognised locally.
     */
    protected bool $hrmsDevelopmentMode = false;

    /**
     * Local fallback only when no URL/session/main-site user exists.
     * Uploaded demo DB maps external_user_id 177 to the brand admin row.
     */
    protected int $hrmsDevelopmentExternalUserId = 177;
    protected string $hrmsDevelopmentUsername = 'Demo Admin';
    protected string $hrmsDevelopmentEmail = 'admin@demo.com';

    /**
     * Compatibility bridge for the main-site launch URL.
     * A request user id is accepted only when it matches the authenticated main-site user,
     * or from a loopback request while CodeIgniter is explicitly in development mode.
     */
    protected bool $hrmsAllowUrlLoginBridge = true;

    /**
     * True when the entry page had a stored Factor login that did not validate.
     * A plain CI session cookie is not enough: anonymous visitors also receive one.
     */
    protected bool $hrmsSawStoredLogin = false;
    protected bool $hrmsAllowLocalDevelopmentUrlBridge = true;

    /**
     * External Attendance API controller sets this so a rewritten production
     * URL cannot fall through to the browser sign-in redirect.
     */
    protected bool $hrmsSkipBrowserLogin = false;

    /**
     * Phase-1 ERP migration safety switch.
     * false = ERP context is loaded and attached, but HRMS keeps working if ERP access is missing.
     * true  = ERP HRMS module access is required before HRMS opens.
     */
    protected bool $hrmsRequireErpAccess = true;

    protected string $hrmsViewFolder = 'Hrms';
    protected string $hrmsPagesFolder = 'Hrms/pages';
    protected string $hrmsDefaultRoute = 'dashboard';

    protected ?array $hrmsContext = null;

    /** @var bool */
    private $hrmsContextBuilding = false;
    protected ?HRMSBaseModel $hrmsBaseModel = null;

    public function __construct()
    {
        $uri = function_exists('uri_string') ? (string) uri_string() : '';
        $entryPage = ($uri === 'hrms/admin' || $uri === 'hrms/admin/companies');
        // uri_string() is not loaded yet, and production rewrites often leave
        // the path in PATH_INFO or the query string instead of REQUEST_URI.
        $requestPath = $this->hrmsAttendanceRequestBlob();
        $deviceApi = strpos($requestPath, 'api/v1/hrms/attendance/device') !== false;
        $externalApi = !$deviceApi && strpos($requestPath, 'api/v1/hrms/attendance/') !== false;
        $skipBrowserLogin = $this->hrmsSkipBrowserLogin;
        if ($entryPage) {
            try {
                $storedLogin = \Config\Services::session()->get('user_id');
                $this->hrmsSawStoredLogin = !empty($storedLogin);
            } catch (\Throwable $e) {
                $this->hrmsSawStoredLogin = false;
            }
        }
        // Entry pages render their own sign-in state. Every other HRMS route
        // keeps the shared Factor sign-in redirect. The external attendance
        // controller opts out because its actions use the Bearer guard.
        parent::__construct(!$entryPage && !$deviceApi && !$externalApi && !$skipBrowserLogin);
        $this->hrmsBaseModel = new HRMSBaseModel();
    }

    /**
     * Every place a rewritten attendance URL can still be seen during construction.
     */
    private function hrmsAttendanceRequestBlob(): string
    {
        $parts = array(
            (string) ($_SERVER['REQUEST_URI'] ?? ''),
            (string) ($_SERVER['PATH_INFO'] ?? ''),
            (string) ($_SERVER['ORIG_PATH_INFO'] ?? ''),
            (string) ($_SERVER['REDIRECT_URL'] ?? ''),
            (string) ($_SERVER['REDIRECT_URI'] ?? ''),
            (string) ($_SERVER['QUERY_STRING'] ?? ''),
            (string) ($_SERVER['HTTP_X_ORIGINAL_URL'] ?? ''),
            (string) ($_SERVER['HTTP_X_REWRITE_URL'] ?? ''),
        );
        try {
            $request = \Config\Services::request();
            if (is_object($request) && method_exists($request, 'getUri')) {
                $parts[] = (string) $request->getUri()->getPath();
            }
        } catch (\Throwable $e) {
            // The controller flag still covers the external API if the URI is hidden.
        }
        return strtolower(implode("\n", $parts));
    }

    protected function requireHrmsLogin()
    {
        $context = $this->getHrmsContext();

        $decision = is_array($context['access_result'] ?? null) ? $context['access_result'] : array();
        if (!empty($context['can_login']) && (string) ($context['status'] ?? '') === 'active' && (empty($decision) || !empty($decision['allowed']))) {
            return true;
        }

        return $this->hrmsAccessDeniedPage($context);
    }

    protected function requireHrmsAjaxLogin()
    {
        $context = $this->getHrmsContext();

        $decision = is_array($context['access_result'] ?? null) ? $context['access_result'] : array();
        if (!empty($context['can_login']) && (string) ($context['status'] ?? '') === 'active' && (empty($decision) || !empty($decision['allowed']))) {
            return null;
        }

        $reference = $this->hrmsLogAccessDenial($context);
        $copy = \App\Services\HRMS\Authorization\HrmsAccessDecision::presentation((string) ($decision['reason_code'] ?? ''));
        $status = (($decision['failure_layer'] ?? '') === 'authentication') ? 401 : 403;

        return $this->response
            ->setStatusCode($status)
            ->setBody((string) ($copy['title'] ?? 'Access not granted') . ' Reference: ' . $reference);
    }

    protected function getMainWebsiteUserId(): int
    {
        $bridge = $this->getIncomingHrmsBridge();
        return (int) ($bridge['external_user_id'] ?? 0);
    }

    /**
     * Resolve the main website user that is trying to enter HRMS.
     * Priority:
     * 1. Current URL button payload: ?user_id=...
     * 2. Current main website login session: $this->login_user->id
     * 3. HRMS bridge session, used only for AJAX requests after the shell is already loaded
     *
     * Important: no demo/admin fallback is allowed here. The website session id must
     * match hrms_users.factor_user_id or hrms_users.external_user_id. Those keys are
     * not interchangeable with hrms_users.id.
     */
    protected function getIncomingHrmsBridge(): array
    {
        $session = $this->hrmsSession();

        $currentLoginUserId = 0;
        if ($this->login_user && !empty($this->login_user->id)) {
            $currentLoginUserId = (int) $this->login_user->id;
        }

        $requestUserId = $this->positiveIntFromRequest(array(
            'user_id',
            'external_user_id',
            'main_user_id',
            'app_user_id',
        ));
        $urlBridgeAccepted = $this->canUseHrmsUrlLoginBridge($requestUserId, $currentLoginUserId);

        if ($requestUserId > 0 && !$urlBridgeAccepted) {
            log_message(
                'warning',
                'HRMS ignored an untrusted URL user bridge. request_user_id=' . $requestUserId
                . ' authenticated_user_id=' . $currentLoginUserId
            );
        }

        $source = 'none';
        $externalUserId = 0;

        // The authenticated main-site session is always authoritative.
        if ($currentLoginUserId > 0) {
            $externalUserId = $currentLoginUserId;
            $source = 'main_session';
        } elseif ($urlBridgeAccepted && $requestUserId > 0) {
            $externalUserId = $requestUserId;
            $source = 'local_development_url';
        } else {
            $externalUserId = 0;
            $source = 'none';
        }

        if ($externalUserId > 0) {
            $session->set('hrms_external_user_id', $externalUserId);
        } else {
            $session->remove('hrms_external_user_id');
        }

        // Identity labels come from the authenticated session. Request labels are accepted
        // only for the loopback development bridge because they are display metadata, not authority.
        $appUsername = '';
        $email = '';

        if ($this->login_user) {
            foreach (array('name', 'first_name', 'last_name', 'email') as $property) {
                if (!empty($this->login_user->{$property})) {
                    $appUsername = trim((string) $this->login_user->{$property});
                    break;
                }
            }
            foreach (array('email', 'work_email', 'external_email') as $property) {
                if (!empty($this->login_user->{$property})) {
                    $email = trim((string) $this->login_user->{$property});
                    break;
                }
            }
        } elseif ($urlBridgeAccepted) {
            $appUsername = $this->stringFromRequest(array('appuser', 'appusername', 'username', 'user_name', 'name'));
            $email = $this->stringFromRequest(array('email', 'user_email', 'external_email'));
        }

        if ($appUsername !== '') {
            $session->set('hrms_appusername', $appUsername);
        } else {
            $appUsername = (string) ($session->get('hrms_appusername') ?: 'Unknown User');
        }

        if ($email !== '') {
            $session->set('hrms_external_email', $email);
        } else {
            $email = (string) ($session->get('hrms_external_email') ?: '');
        }

        // Brand/branch are selection hints only. HRMSBaseModel validates every hint against
        // Factor-authorized HRMS memberships before they become data scope.
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id(
            $this->stringFromRequest(array('erp_brand_id', 'brand_id', 'company_id'))
        );
        $explicitHrmsBrandId = \App\Services\HRMS\FactorOrganizationKey::id(
            $this->stringFromRequest(array('hrms_brand_id'))
        );
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize(
            $this->stringFromRequest(array('branch_id', 'erp_branch_id', 'factor_branch_id'))
        );
        // Applist launch session fills empty request scope (never overrides an explicit brand).
        if ($externalUserId > 0) {
            try {
                $stored = (new \App\Services\Factor\FactorModuleLaunchService())->read(
                    $externalUserId,
                    array('hrms')
                );
                if (is_array($stored)) {
                    if ($brandId === '' && !empty($stored['brand_id'])) {
                        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($stored['brand_id']);
                    }
                    if ($branchId === '' && !empty($stored['branch_id'])) {
                        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($stored['branch_id']);
                    }
                }
                if ($brandId === '' || $branchId === '') {
                    $launch = (new \App\Services\HRMS\Authorization\FactorApiV1Client())->discoverLaunch(
                        $externalUserId,
                        array('hrms'),
                        $brandId,
                        $branchId
                    );
                    if ($brandId === '' && !empty($launch['brand_id'])) {
                        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($launch['brand_id']);
                    }
                    if ($branchId === '' && !empty($launch['branch_id'])) {
                        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($launch['branch_id']);
                    }
                }
            } catch (\Throwable $e) {
                // Keep request/session hints only.
            }
        }
        $requestHint = ($brandId !== '' || $explicitHrmsBrandId !== '' || $branchId !== '');
        $brandHintId = $brandId !== '' ? $brandId
            : ($explicitHrmsBrandId !== '' ? '' : \App\Services\HRMS\FactorOrganizationKey::id($session->get('hrms_erp_brand_hint_id')));

        return array(
            'external_user_id' => (int) $externalUserId,
            'appusername' => (string) $appUsername,
            'external_email' => (string) $email,
            'brand_hint_id' => $brandHintId,
            'branch_hint_id' => $branchId,
            'hint_source' => $requestHint ? 'request' : 'session',
            'explicit_hrms_brand_id' => $explicitHrmsBrandId,
            'source' => $source,
        );
    }

    protected function getHrmsContext(): array
    {
        if (is_array($this->hrmsContext)) {
            return $this->hrmsContext;
        }
        if ($this->hrmsContextBuilding) {
            log_message('error', 'HRMS context recursion blocked. A lookup during construction asked for the same context.');
            return $this->incompleteHrmsContext();
        }
        $this->hrmsContextBuilding = true;
        try {
            return $this->assembleHrmsContext();
        } finally {
            $this->hrmsContextBuilding = false;
        }
    }

    /**
     * Denied shell used only when context construction calls itself.
     * It does not grant Factor or HRMS access.
     *
     * @return array<string,mixed>
     */
    private function incompleteHrmsContext()
    {
        return array(
            'hrms_user' => array(),
            'hrms_user_id' => 0,
            'user_id' => 0,
            'factor_user_id' => 0,
            'external_user_id' => 0,
            'erp_can_access' => 0,
            'erp_access_level' => '',
            'can_login' => 0,
            'hrms_can_login' => 0,
            'permissions' => array(),
            'brand_id' => '',
            'hrms_brand_id' => '',
            'branch_id' => '',
            'brand_name' => '',
            'brand_logo_path' => '',
            'profile_photo_path' => '',
            'access_deny_reason' => 'context_recursion',
            'authorization_stage' => 'context_recursion',
        );
    }

    /**
     * @return array<string,mixed>
     */
    private function assembleHrmsContext()
    {
        $bridge = $this->getIncomingHrmsBridge();
        $externalUserId = (int) ($bridge['external_user_id'] ?? 0);
        $sessionUserId = $externalUserId;
        $authenticatedSessionUserId = ($this->login_user && !empty($this->login_user->id))
            ? (int) $this->login_user->id
            : 0;
        $sessionAuthenticated = $authenticatedSessionUserId > 0;
        $factorIdentityResolved = $sessionAuthenticated
            && $externalUserId > 0
            && $externalUserId === $authenticatedSessionUserId;
        $bridgeName = (string) ($bridge['appusername'] ?? $this->hrmsDevelopmentUsername);
        $bridgeEmail = (string) ($bridge['external_email'] ?? $this->hrmsDevelopmentEmail);
        $brandHintId = \App\Services\HRMS\FactorOrganizationKey::id($bridge['brand_hint_id'] ?? '');
        $branchHintId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($bridge['branch_hint_id'] ?? '');
        $explicitHrmsBrandId = \App\Services\HRMS\FactorOrganizationKey::id($bridge['explicit_hrms_brand_id'] ?? '');

        $erpContext = array();
        $erpCanAccess = false;
        $erpAccessLevel = '';

        try {
            $erpContext = $this->hrmsBaseModel->buildHrmsErpContext(
                $externalUserId,
                $bridgeEmail,
                $brandHintId,
                $explicitHrmsBrandId,
                $branchHintId
            );
            // A previously-selected ERP company may lose its HRMS grant. A session-only
            // hint is not an access request: retry another ERP-authorized company, and
            // clear the stale session selection. Never retry an explicit URL/form hint.
            if (empty($erpContext['erp_can_access']) && $brandHintId !== ''
                && (string) ($bridge['hint_source'] ?? '') === 'session' && $explicitHrmsBrandId === '') {
                $fallback = $this->hrmsBaseModel->buildHrmsErpContext($externalUserId, $bridgeEmail, '', '', '');
                if (!empty($fallback['erp_can_access'])) {
                    $this->hrmsSession()->remove('hrms_erp_brand_hint_id');
                    $erpContext = $fallback;
                }
            }
            $erpCanAccess = !empty($erpContext['erp_can_access']);
            $erpAccessLevel = (string) ($erpContext['access_level'] ?? '');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS ERP context load failed: ' . $e->getMessage());
            $erpContext = array(
                'erp_enabled' => false,
                'erp_can_access' => false,
                'message' => $e->getMessage(),
                'authorization_failure_reason_code' => 'ERP_CONTEXT_RUNTIME_FAILURE',
            );
        }

        $user = array();
        $roles = array();
        $permissions = array();
        $accessDenyReason = '';
        $erpId = (int) ($erpContext['erp_user_id'] ?? 0);

        $hrmsScopeBrandId = $this->hrmsBaseModel->resolveHrmsBrandIdForScope(
            $erpContext,
            $brandHintId,
            $explicitHrmsBrandId
        );
        $scopeBrandReady = \App\Services\HRMS\FactorOrganizationKey::id($hrmsScopeBrandId) !== '';

        if ($erpCanAccess && $scopeBrandReady && $externalUserId > 0 && $erpId > 0) {
            try {
                $user = $this->hrmsBaseModel->findHrmsUserForAuthorizedIdentity(
                    $externalUserId, $erpId, $hrmsScopeBrandId
                );
                if (empty($user)) {
                    // Only preauthorized ERP management/HR grants may create a nonemployee
                    // actor for legacy audit ids. This operation grants NO ERP access.
                    $user = $this->hrmsBaseModel->provisionAuthorizedErpActor($erpContext, $externalUserId);
                }
                if (!empty($user) && \App\Services\HRMS\FactorOrganizationKey::id($user['brand_id'] ?? '') !== \App\Services\HRMS\FactorOrganizationKey::id($hrmsScopeBrandId)) {
                    $accessDenyReason = 'brand_mismatch';
                    $user = array();
                }
                if (!empty($user) && (string) ($user['status'] ?? '') === 'active') {
                    $contextBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($erpContext['branch_id'] ?? '');
                    $locationId = $this->hrmsBaseModel->hrmsLocationIdForFactorBranch($hrmsScopeBrandId, $contextBranch);
                    $roles = $this->hrmsBaseModel->getHrmsUserRoles(
                        (int) $user['hrms_user_id'], $hrmsScopeBrandId, $locationId
                    );
                    // Local HRMS roles may constrain features, but cannot grant entry or
                    // elevate ERP viewer/operator to module Owner/Admin.
                    $permissions = $this->hrmsBaseModel->getHrmsUserPermissions(
                        (int) $user['hrms_user_id'], $hrmsScopeBrandId, $locationId
                    );
                    if (!in_array($erpAccessLevel, array('owner', 'admin'), true)) {
                        // A legacy HRMS administrator role must not be an independent
                        // route to ERP Owner/Admin-equivalent feature permissions.
                        $privilegedLocalRole = false;
                        foreach ($roles as $localRole) {
                            if (in_array((string) ($localRole['role_key'] ?? ''),
                                array('admin', 'brand_admin', 'owner', 'super_admin'), true)) {
                                $privilegedLocalRole = true;
                            }
                        }
                        if ($privilegedLocalRole || (string) ($user['user_type'] ?? '') === 'brand_admin') {
                            $permissions = array();
                            $roles = array_values(array_filter($roles, function ($role) {
                                return !in_array((string) ($role['role_key'] ?? ''),
                                    array('admin', 'brand_admin', 'owner', 'super_admin'), true);
                            }));
                        }
                    }
                    $permissions = array_values(array_unique(array_merge(
                        is_array($permissions) ? $permissions : array(),
                        is_array($erpContext['permissions'] ?? null) ? $erpContext['permissions'] : array()
                    )));
                    if (!in_array($erpAccessLevel, array('owner', 'admin'), true)) {
                        $permissions = array_values(array_diff($permissions, array('*')));
                        $permissions = $this->applyHrmsUserPermissionOverrides(
                            $permissions,
                            (int) $user['hrms_user_id'],
                            $hrmsScopeBrandId,
                            $contextBranch
                        );
                        // Overrides must not be able to inject administrative wildcard either.
                        $permissions = array_values(array_diff($permissions, array('*')));
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'HRMS context load failed: ' . $e->getMessage());
                $accessDenyReason = 'lookup_failed';
                $user = array();
            }
        }

        $roleKeys = array();
        foreach ($roles as $role) {
            if (!empty($role['role_key'])) {
                $roleKeys[] = (string) $role['role_key'];
            }
        }
        if (!empty($erpContext['roles']) && is_array($erpContext['roles'])) {
            foreach ($erpContext['roles'] as $erpRole) {
                $erpRoleKey = $this->normalizeErpHrmsRoleKey((string) ($erpRole['role_key'] ?? ''));
                if ($erpRoleKey !== '') {
                    $roleKeys[] = $erpRoleKey;
                }
            }
        }

        $roleKeys = array_values(array_unique($roleKeys));
        if (!in_array($erpAccessLevel, array('owner', 'admin'), true)) {
            // A locally assigned admin role cannot impersonate an external ERP Owner/Admin.
            $roleKeys = array_values(array_diff($roleKeys, array('admin', 'brand_admin', 'owner', 'super_admin', 'erp_owner')));
        }

        // Factor hrms_hr / local HR actors must receive Attendance Settings write and
        // employee-directory edit defaults from the system HR role matrix, even when
        // Factor does not mirror those keys or the local primary row is still catching up.
        $hrFamilyKeys = array('hr', 'hr_admin', 'human_resources', 'hr_manager');
        $userTypeForHr = strtolower((string) ($user['user_type'] ?? ''));
        $isHrActor = (bool) array_intersect($roleKeys, $hrFamilyKeys)
            || in_array($userTypeForHr, array('hr', 'hr_admin'), true);
        $hasCustomPrimary = false;
        foreach ($roles as $localRole) {
            if (strpos((string) ($localRole['role_key'] ?? ''), 'custom_') === 0) { $hasCustomPrimary = true; break; }
        }
        if ($isHrActor && !$hasCustomPrimary && !in_array($erpAccessLevel, array('owner', 'admin'), true)) {
            try {
                (new \App\Models\HRMS\HRMSRolesModel())->ensureHrOperationalDefaults();
            } catch (\Throwable $e) {
                log_message('warning', 'HRMS HR default permission ensure failed: ' . $e->getMessage());
            }
            $hrPermissions = $this->hrmsBaseModel->getPermissionKeysForRoleKeys($hrFamilyKeys);
            if (!empty($hrPermissions)) {
                $permissions = array_values(array_unique(array_merge(
                    is_array($permissions) ? $permissions : array(),
                    $hrPermissions
                )));
            }
            // The HR fallback must not undo an explicit employee-level denial.
            if (!empty($user['hrms_user_id'])) {
                $permissions = $this->applyHrmsUserPermissionOverrides(
                    is_array($permissions) ? $permissions : array(),
                    (int) $user['hrms_user_id'],
                    $hrmsScopeBrandId,
                    \App\Services\HRMS\Authorization\FactorBranchId::normalize($erpContext['branch_id'] ?? '')
                );
                $permissions = array_values(array_diff($permissions, array('*')));
            }
            if (!array_intersect($roleKeys, $hrFamilyKeys)) {
                $roleKeys[] = 'hr';
            }
        }

        if ($erpCanAccess && in_array($erpAccessLevel, array('owner', 'admin'), true)) {
            if (!in_array('admin', $roleKeys, true)) {
                $roleKeys[] = 'admin';
            }
            $permissions = array('*');
        }

        $primaryKey = !empty($roleKeys) ? (string) $roleKeys[0] : 'employee';
        $primaryRole = in_array($erpAccessLevel, array('owner', 'admin'), true)
            ? array('role_key' => 'admin', 'role_name' => 'Administrator')
            : array('role_key' => $primaryKey, 'role_name' => ucwords(str_replace('_', ' ', $primaryKey)));

        // A successfully resolved HRMS employee record is the final brand authority.
        // If no user was found, keep the validated scope only for access-denied context rendering.
        $userBrandId = \App\Services\HRMS\FactorOrganizationKey::id($user['brand_id'] ?? '');
        $resolvedBrandId = $userBrandId !== '' ? $userBrandId : \App\Services\HRMS\FactorOrganizationKey::id($hrmsScopeBrandId);

        $visualFactorUserId = (int) ($user['factor_user_id'] ?? 0);
        if ($visualFactorUserId <= 0) {
            $visualFactorUserId = (int) ($erpContext['factor_user_id'] ?? ($erpContext['erp_user_id'] ?? $externalUserId));
        }
        $visualContext = $this->loadHrmsVisualContext(
            $resolvedBrandId !== '' ? $resolvedBrandId : \App\Services\HRMS\FactorOrganizationKey::id($user['brand_id'] ?? ''),
            (int) ($user['hrms_user_id'] ?? 0),
            $visualFactorUserId
        );

        $userType = (string) ($user['user_type'] ?? '');
        // can_login is the employee login switch. Legacy owner provisioning
        // uses user_type system and is not granted by that switch. status
        // other than active is an explicit local restriction for every
        // account, including brand_admin, and is not cleared here.
        $hrmsCanLogin = \App\Services\HRMS\Authorization\HrmsAccessDecision::localLoginAllowed($user);
        $hasManagementGrant = in_array($erpAccessLevel, array('owner', 'admin', 'manager'), true);
        foreach ((array) ($erpContext['roles'] ?? array()) as $erpRole) {
            if (in_array((string) ($erpRole['role_key'] ?? ''),
                array('hrms_admin', 'hrms_hr', 'hr_manager', 'hrms_manager', 'department_manager'), true)) {
                $hasManagementGrant = true;
            }
        }
        // Local system/brand_admin rows are never an independent access authority.
        // Former Owner shadows (inactive system) are already blocked by localLoginAllowed.
        // Active system rows still require a live Factor management/owner grant.
        $actorAllowed = !in_array($userType, array('system', 'brand_admin'), true) || $hasManagementGrant;
        $canLogin = $erpCanAccess && $scopeBrandReady && $hrmsCanLogin && $actorAllowed;
        if ($canLogin && !empty($user['hrms_user_id'])) {
            $this->hrmsBaseModel->touchLastLogin((int) $user['hrms_user_id']);
        }
        if (!$canLogin && $accessDenyReason === '') {
            if (!$erpCanAccess || !$scopeBrandReady) {
                $accessDenyReason = 'erp_module';
            } elseif (empty($user)) {
                $accessDenyReason = 'not_mapped';
            } elseif (!$hrmsCanLogin) {
                $accessDenyReason = 'inactive';
            } elseif (!$actorAllowed) {
                $accessDenyReason = 'erp_module';
            }
        }
        // Diagnostic stage is logged server-side only. It never grants access.
        $authorizationStage = 'allowed';
        if (!$canLogin) {
            if ($externalUserId <= 0) {
                $authorizationStage = 'factor_session_identity';
            } elseif (!$erpCanAccess) {
                $authorizationStage = 'erp_context';
            } elseif (!$scopeBrandReady) {
                $authorizationStage = 'brand_scope';
            } elseif (empty($user)) {
                $authorizationStage = 'hrms_actor_lookup_or_provision';
            } elseif (!$hrmsCanLogin) {
                $authorizationStage = 'hrms_login_status';
            } elseif (!$actorAllowed) {
                $authorizationStage = 'hrms_actor_erp_level';
            } else {
                $authorizationStage = 'hrms_context';
            }
        }

        // Persist brand hint only after a successful authorized resolve (never from raw foreign brand_id).
        if ($canLogin && \App\Services\HRMS\FactorOrganizationKey::id($resolvedBrandId) !== '') {
            $sessionBrandId = \App\Services\HRMS\FactorOrganizationKey::id($resolvedBrandId);
            $sessionBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($erpContext['branch_id'] ?? '');
            $this->hrmsSession()->set('hrms_erp_brand_hint_id', \App\Services\HRMS\FactorOrganizationKey::id($erpContext['brand_id'] ?? ''));
            $this->hrmsSession()->set('hrms_brand_id', $sessionBrandId);
            // Empty is the verified company-wide selection, not a request to retain an old branch.
            $this->hrmsSession()->set('hrms_branch_id', $sessionBranchId);
            $this->ensureAuthorizedDefaultBranch(\App\Services\HRMS\FactorOrganizationKey::id($erpContext['brand_id'] ?? ''), $resolvedBrandId);
        }

        // factor_user_id = E-Factor users.id (global messaging identity).
        // Never confuse with external_user_id (ERP portal id) or hrms_user_id (local PK).
        // Messaging requires this column to be set; do not invent IDs.
        $resolvedFactorUserId = (int) ($user['factor_user_id'] ?? 0);

        $this->hrmsContext = array(
            'hrms_user' => $user,
            'hrms_user_id' => (int) ($user['hrms_user_id'] ?? 0),
            'user_id' => (int) ($user['hrms_user_id'] ?? 0),
            'factor_user_id' => $resolvedFactorUserId > 0 ? $resolvedFactorUserId : 0,
            'external_user_id' => $resolvedFactorUserId > 0 ? $resolvedFactorUserId : (int) $externalUserId,
            'main_user_id' => (int) ($erpContext['main_user_id'] ?? $externalUserId),
            'erp_user_id' => (int) ($erpContext['erp_user_id'] ?? $externalUserId),
            'erp_can_access' => $erpCanAccess ? 1 : 0,
            'erp_access_level' => $erpAccessLevel,
            // Factor brand ownership only — never inferred from local user_type=system.
            'is_factor_owner' => ($erpAccessLevel === 'owner') ? 1 : 0,
            'is_owner' => ($erpAccessLevel === 'owner') ? 1 : 0,
            'erp_access_message' => (string) ($erpContext['message'] ?? ''),
            'strict_access_ready' => $canLogin ? 1 : 0,
            'strict_access_enforced' => $this->hrmsRequireErpAccess ? 1 : 0,
            'erp_context' => $erpContext,
            'erp_brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($erpContext['brand_id'] ?? ''),
            'hrms_brand_id' => $resolvedBrandId,
            'brand_id' => $resolvedBrandId,
            // The selected, Factor-authorized concrete branch is the operative context.
            // A legacy hrms_users.branch_id cannot override a valid module decision.
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($erpContext['branch_id'] ?? ''),
            'department_id' => !empty($user['department_id']) ? (int) $user['department_id'] : null,
            'designation_id' => !empty($user['designation_id']) ? (int) $user['designation_id'] : null,
            'brand_name' => $this->resolveDisplayBrandName(
                (string) ($visualContext['brand_name'] ?? ''),
                (string) ($erpContext['brand_name'] ?? ''),
                (string) ($user['brand_name'] ?? '')
            ),
            'brand_code' => (string) ($user['brand_code'] ?? ($erpContext['brand_code'] ?? '')),
            'erp_brand_name' => (string) ($erpContext['brand_name'] ?? ''),
            'erp_brand_code' => (string) ($erpContext['brand_code'] ?? ''),
            'erp_branch_name' => (string) ($erpContext['branch_name'] ?? ''),
            'erp_branch_code' => (string) ($erpContext['branch_code'] ?? ''),
            'accessible_brands' => is_array($erpContext['accessible_brands'] ?? null) ? $erpContext['accessible_brands'] : array(),
            'company_setup' => array('needed' => false),
            'brand_logo_path' => (string) ($visualContext['brand_logo_path'] ?? ''),
            'profile_photo_path' => (string) ($visualContext['profile_photo_path'] ?? ''),
            'profile_photo_url' => (string) ($visualContext['profile_photo_path'] ?? ''),
            'theme_mode' => (string) ($visualContext['theme_mode'] ?? 'light'),
            'display_name' => (string) ($user['display_name'] ?? (($erpContext['erp_user']['display_name'] ?? '') ?: $bridgeName)),
            'email' => (string) (($user['external_email'] ?? '') ?: (($user['work_email'] ?? '') ?: (($erpContext['erp_user']['email'] ?? '') ?: $bridgeEmail))),
            'user_type' => (string) ($user['user_type'] ?? ''),
            'can_login' => $canLogin ? 1 : 0,
            'hrms_can_login' => $hrmsCanLogin ? 1 : 0,
            'access_deny_reason' => $canLogin ? '' : $accessDenyReason,
            'authorization_stage' => $authorizationStage,
            'diagnostic_session_authenticated' => $sessionAuthenticated ? 1 : 0,
            'diagnostic_factor_user_resolved' => $factorIdentityResolved ? 1 : 0,
            'access_result' => $this->hrmsBuildAccessResult(
                $sessionAuthenticated,
                $erpCanAccess,
                $erpContext,
                $canLogin,
                $user,
                $accessDenyReason,
                $hrmsCanLogin,
                $erpAccessLevel
            ),
            'status' => $canLogin ? 'active' : (string) ($user['status'] ?? 'inactive'),
            'roles' => $roles,
            'role_keys' => $roleKeys,
            'role_key' => (string) ($primaryRole['role_key'] ?? 'employee'),
            'role_name' => (string) ($primaryRole['role_name'] ?? 'Employee'),
            'permissions' => is_array($permissions) ? array_values(array_unique($permissions)) : array(),
            'bridge' => $bridge,
        );

        return $this->hrmsContext;
    }

    /**
     * Load visual assets for the HRMS shell/topbar.
     *
     * Prefer Factor-owned images:
     * - company logo: factor brands.brandlogo / brands.img_path
     * - user profile: factor users.image
     *
     * Fall back to HRMS-local copies when Factor has no usable file:
     * - hrms_brand_settings.logo_path
     * - hrms_user_settings.profile_photo_path
     *
     * Returns empty paths when files are missing so the UI can use initials.
     */
    protected function loadHrmsVisualContext($brandId, int $hrmsUserId, int $factorUserId = 0): array
    {
        $data = array(
            'brand_logo_path' => '',
            'brand_name' => '',
            'profile_photo_path' => '',
            'theme_mode' => 'light',
        );

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brandId === '') {
            return $data;
        }

        try {
            $factorBrand = $this->resolveFactorBrandIdentity($brandId, $factorUserId);
            if (($factorBrand['logo_path'] ?? '') !== '') {
                $data['brand_logo_path'] = (string) $factorBrand['logo_path'];
            }
            if (($factorBrand['brand_name'] ?? '') !== '') {
                $data['brand_name'] = (string) $factorBrand['brand_name'];
            }

            if ($factorUserId <= 0 && $hrmsUserId > 0) {
                $factorUserId = $this->lookupFactorUserIdForHrmsUser($brandId, $hrmsUserId);
            }
            $factorProfilePhoto = $this->resolveFactorUserImagePath($factorUserId);
            if ($factorProfilePhoto !== '') {
                $data['profile_photo_path'] = $factorProfilePhoto;
            }

            $db = \Config\HRMS_Database::ci();

            if ($db->tableExists('hrms_brand_settings')) {
                $brandSettings = $db->table('hrms_brand_settings')
                    ->where('brand_id', $brandId)
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();

                if (is_array($brandSettings)) {
                    if ($data['brand_logo_path'] === '') {
                        $brandLogoPath = $this->normalizeHrmsPublicPath((string) ($brandSettings['logo_path'] ?? ''));
                        if ($this->hrmsPublicPathExists($brandLogoPath)) {
                            $data['brand_logo_path'] = $brandLogoPath;
                        }
                    }

                    $themeMode = trim((string) ($brandSettings['theme_mode'] ?? 'light'));
                    if ($themeMode !== '') {
                        $data['theme_mode'] = $themeMode;
                    }
                }
            }

            if ($data['profile_photo_path'] === '' && $hrmsUserId > 0 && $db->tableExists('hrms_user_settings')) {
                $userSettings = $db->table('hrms_user_settings')
                    ->where('brand_id', $brandId)
                    ->where('user_id', $hrmsUserId)
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();

                if (is_array($userSettings)) {
                    $profilePhotoPath = $this->normalizeHrmsPublicPath((string) ($userSettings['profile_photo_path'] ?? ''));
                    if ($this->hrmsPublicPathExists($profilePhotoPath)) {
                        $data['profile_photo_path'] = $profilePhotoPath;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS visual context failed: ' . $e->getMessage());
        }

        return $data;
    }

    /** Prefer Factor company name, then ERP / HRMS labels; ignore empty and literal "HRMS". */
    protected function resolveDisplayBrandName(string ...$candidates): string
    {
        foreach ($candidates as $candidate) {
            $name = trim($candidate);
            if ($name === '' || strcasecmp($name, 'HRMS') === 0) {
                continue;
            }
            return $name;
        }
        return '';
    }

    /**
     * Factor brands.name + brandlogo / img_path for the active company.
     * @return array{brand_name:string,logo_path:string}
     */
    protected function resolveFactorBrandIdentity($brandId, $factorUserId = 0): array
    {
        $out = array('brand_name' => '', 'logo_path' => '');
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $factorUserId = (int) $factorUserId;
        if ($brandId === '' || $factorUserId <= 0) {
            return $out;
        }
        try {
            $profile = (new \App\Services\HRMS\Authorization\FactorApiV1Client())
                ->brandProfile($factorUserId, $brandId);
            $out['brand_name'] = trim((string) ($profile['name'] ?? ''));
            $path = $this->normalizeFactorBrandImagePath((string) ($profile['logo_path'] ?? ''));
            if ($path !== '' && $this->hrmsPublicPathExists($path)) {
                $out['logo_path'] = $path;
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Factor brand identity resolve failed: ' . $e->getMessage());
        }
        return $out;
    }

    /**
     * Factor brands.brandlogo / img_path → existing public relative path.
     */
    protected function resolveFactorBrandLogoPath($brandId): string
    {
        return (string) ($this->resolveFactorBrandIdentity($brandId)['logo_path'] ?? '');
    }

    /**
     * Factor users.image (serialized file meta or filename) → public relative path.
     */
    protected function resolveFactorUserImagePath(int $factorUserId): string
    {
        if ($factorUserId <= 0) {
            return '';
        }
        try {
            $identity = (new \App\Services\HRMS\Authorization\FactorApiV1Client())->identity($factorUserId);
            $raw = trim((string) ($identity['photo'] ?? ''));
            if ($raw === '') {
                return '';
            }
            $path = $this->normalizeFactorUserImagePath($raw);
            if ($path !== '' && $this->hrmsPublicPathExists($path)) {
                return $path;
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Factor user image resolve failed: ' . $e->getMessage());
        }
        return '';
    }

    protected function lookupFactorUserIdForHrmsUser($brandId, int $hrmsUserId): int
    {
        if ($hrmsUserId <= 0) {
            return 0;
        }
        try {
            $db = \Config\HRMS_Database::ci();
            $row = $db->table('hrms_users')
                ->select('factor_user_id')
                ->where('id', $hrmsUserId)
                ->where('brand_id', $brandId)
                ->get()
                ->getRowArray();
            return (int) ($row['factor_user_id'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function normalizeFactorBrandImagePath(string $raw): string
    {
        $raw = trim(str_replace('\\', '/', $raw));
        if ($raw === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $raw)) {
            $urlPath = parse_url($raw, PHP_URL_PATH);
            $raw = is_string($urlPath) ? ltrim($urlPath, '/') : '';
        }
        $raw = ltrim($raw, '/');
        if ($raw === '' || strpos($raw, '..') !== false) {
            return '';
        }

        // Already a public relative path.
        $normalized = $this->normalizeHrmsPublicPath($raw);
        if ($normalized !== '') {
            return $normalized;
        }
        if (strpos($raw, 'ControlCenter/') === 0 || strpos($raw, 'files/') === 0) {
            return $raw;
        }

        // Legacy Factor brand logo filename → files/brand_logo/{name}
        if (preg_match('/^[A-Za-z0-9._-]+$/', $raw) && preg_match('/\.(png|jpe?g|gif|webp|svg)$/i', $raw)) {
            return 'files/brand_logo/' . $raw;
        }
        return '';
    }

    protected function normalizeFactorUserImagePath(string $raw): string
    {
        $raw = trim(str_replace('\\', '/', $raw));
        if ($raw === '') {
            return '';
        }

        $fileName = '';
        if ($raw[0] === 'a' || $raw[0] === 'O') {
            $parsed = @unserialize($raw);
            if (is_array($parsed)) {
                $fileName = basename((string) ($parsed['file_name'] ?? ($parsed['file'] ?? '')));
            }
        }
        if ($fileName === '') {
            if (preg_match('#^https?://#i', $raw)) {
                $urlPath = parse_url($raw, PHP_URL_PATH);
                $raw = is_string($urlPath) ? ltrim($urlPath, '/') : '';
            }
            $raw = ltrim($raw, '/');
            if (strpos($raw, 'files/') === 0 || strpos($raw, 'uploads/') === 0) {
                return $this->normalizeHrmsPublicPath($raw);
            }
            $fileName = basename($raw);
        }

        if ($fileName === '' || strpos($fileName, '..') !== false) {
            return '';
        }
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $fileName)) {
            return '';
        }
        return 'files/profile_images/' . $fileName;
    }

    /**
     * Convert DB paths/full URLs into a safe relative public path.
     * Supports legacy uploads/hrms/..., files/users/..., and portable users|brands|candidates keys.
     */
    protected function normalizeHrmsPublicPath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));

        if ($path === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $path)) {
            $urlPath = parse_url($path, PHP_URL_PATH);
            $path = is_string($urlPath) ? $urlPath : '';
        }

        $path = ltrim($path, '/');

        if (strpos($path, 'public/uploads/') === 0 || strpos($path, 'public/files/') === 0) {
            $path = substr($path, strlen('public/'));
        }

        // Portable storage keys → web-relative files/... paths
        if (
            strpos($path, 'users/') === 0
            || strpos($path, 'brands/') === 0
            || strpos($path, 'candidates/') === 0
        ) {
            $path = 'files/' . $path;
        }

        $allowed = (strpos($path, 'uploads/') === 0) || (strpos($path, 'files/') === 0);
        if (!$allowed) {
            return '';
        }

        if (strpos($path, '..') !== false) {
            return '';
        }

        return $path;
    }

    /**
     * Check whether a relative public upload path exists under HRMS storage / DOCUMENT_ROOT / FCPATH.
     */
    protected function hrmsPublicPathExists(string $path): bool
    {
        if ($path === '') {
            return false;
        }

        try {
            $storage = new \App\Services\HRMS\HRMSStorageService();
            $resolved = $storage->resolveExistingFile($path);
            if ($resolved !== '' && is_file($resolved)) {
                return true;
            }
        } catch (\Throwable $e) {
            // fall through to legacy candidates
        }

        $relative = str_replace('/', DIRECTORY_SEPARATOR, $path);
        $candidates = array();

        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $candidates[] = rtrim((string) $_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR
                . $relative;
        }

        if (defined('FCPATH')) {
            $candidates[] = rtrim(FCPATH, DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR
                . $relative;
        }

        foreach ($candidates as $filePath) {
            if (is_file($filePath)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Local HRMS employee primary key (hrms_users.id).
     * Do NOT use this as the global Messaging identity.
     */
    protected function getHrmsUserId(): int
    {
        $context = $this->getHrmsContext();
        return (int) ($context['hrms_user_id'] ?? 0);
    }

    /**
     * Global E-Factor user id for Messaging (hrms_users.factor_user_id only).
     * Never returns external_user_id / erp_users.id / hrms_users.id.
     * Returns 0 when the employee is not Factor-linked (no invented IDs).
     */
    protected function getHrmsFactorUserId(): int
    {
        $context = $this->getHrmsContext();
        $factorUserId = (int) ($context['factor_user_id'] ?? 0);
        return $factorUserId > 0 ? $factorUserId : 0;
    }

    protected function getHrmsBrandId(): string
    {
        $context = $this->getHrmsContext();
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        \App\Services\HRMS\FactorAssetContext::remember($brandId, $this->getHrmsFactorUserId());
        return $brandId;
    }

    protected function getHrmsBranchId(): string
    {
        $context = $this->getHrmsContext();
        return \App\Services\HRMS\FactorOrganizationKey::id($context['branch_id'] ?? '');
    }

    protected function getHrmsUsername(): string
    {
        $context = $this->getHrmsContext();
        return (string) ($context['display_name'] ?? 'Admin');
    }

    // added this for role and permission //start
    /**
     * Apply user-level permission overrides on top of role permissions.
     * This is the missing bridge that makes the "Specific User Access" drawer work.
     *
     * Rules:
     * - allow  => add permission for this user only
     * - deny   => remove permission for this user only
     * - denying *.view also removes related manage/create/edit/delete/process/export permissions
     * - allowing a non-view permission automatically keeps its related *.view permission
     */
    protected function applyHrmsUserPermissionOverrides(array $permissions, int $hrmsUserId, $brandId, $branchId = ''): array
    {
        $permissionSet = array();
        foreach ($permissions as $permissionKey) {
            $permissionKey = trim((string) $permissionKey);
            if ($permissionKey !== '') {
                $permissionSet[$permissionKey] = true;
            }
        }

        if ($hrmsUserId <= 0 || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array_values(array_keys($permissionSet));
        }

        $deniedViewKeys = array();

        try {
            $db = HRMS_Database::ci();
            $contextBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchId);
            $rows = $db->table('hrms_user_permission_overrides upo')
                ->select('p.permission_key, upo.allowed, upo.factor_branch_id')
                ->join('hrms_permissions p', 'p.id = upo.permission_id', 'inner')
                ->where('upo.brand_id', $brandId)
                ->where('upo.user_id', $hrmsUserId)
                ->where('p.status', 'active')
                ->get()
                ->getResultArray();

            $legacy = array();
            $scoped = array();
            foreach ($rows as $row) {
                $permissionKey = trim((string) ($row['permission_key'] ?? ''));
                $rowBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['factor_branch_id'] ?? '');
                if ($permissionKey === '') {
                    continue;
                }
                if ($rowBranch === '') {
                    $legacy[$permissionKey] = (int) ($row['allowed'] ?? 0);
                } elseif ($contextBranch !== '' && $rowBranch === $contextBranch) {
                    $scoped[$permissionKey] = (int) ($row['allowed'] ?? 0);
                }
            }
            $effective = $legacy;
            foreach ($scoped as $permissionKey => $allowed) {
                $effective[$permissionKey] = $allowed;
            }

            foreach ($effective as $permissionKey => $allowed) {
                if ((int) $allowed === 1) {
                    $permissionSet[$permissionKey] = true;
                    continue;
                }

                unset($permissionSet[$permissionKey]);
                if (substr($permissionKey, -5) === '.view') {
                    $deniedViewKeys[$permissionKey] = true;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS user permission override load failed: ' . $e->getMessage());
        }

        foreach (array_keys($permissionSet) as $permissionKey) {
            if ($permissionKey === '*' || substr($permissionKey, -5) === '.view') {
                continue;
            }

            $viewKey = $this->inferHrmsViewPermissionKey($permissionKey);
            if ($viewKey !== '' && empty($deniedViewKeys[$viewKey])) {
                $permissionSet[$viewKey] = true;
            }
        }

        foreach (array_keys($deniedViewKeys) as $viewKey) {
            unset($permissionSet[$viewKey]);
            $prefix = substr($viewKey, 0, -5);
            foreach (array_keys($permissionSet) as $permissionKey) {
                if (strpos($permissionKey, $prefix . '.') === 0) {
                    unset($permissionSet[$permissionKey]);
                }
            }
        }

        return array_values(array_unique(array_keys($permissionSet)));
    }

    protected function inferHrmsViewPermissionKey(string $permissionKey): string
    {
        $permissionKey = trim($permissionKey);
        if ($permissionKey === '' || substr($permissionKey, -5) === '.view') {
            return $permissionKey;
        }

        $parts = explode('.', $permissionKey);
        if (count($parts) > 1) {
            $parts[count($parts) - 1] = 'view';
            return implode('.', $parts);
        }

        return '';
    }
    // end


    protected function normalizeErpHrmsRoleKey(string $roleKey): string
    {
        $roleKey = trim($roleKey);
        if ($roleKey === '') {
            return '';
        }

        $map = array(
            'hrms_admin' => 'admin',
            'hrms_hr' => 'hr',
            'hrms_manager' => 'manager',
            'hrms_payroll' => 'payroll',
            'hrms_employee' => 'employee',
            'hrms_viewer' => 'viewer',
        );

        if (isset($map[$roleKey])) {
            return $map[$roleKey];
        }

        if (strpos($roleKey, 'hrms_custom_') === 0) {
            return substr($roleKey, strlen('hrms_custom_'));
        }

        if (strpos($roleKey, 'hrms_') === 0) {
            return substr($roleKey, 5);
        }

        return $roleKey;
    }

    protected function getHrmsPermissions(): array
    {
        $context = $this->getHrmsContext();
        return is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
    }

    protected function hasHrmsPermission(string $permissionKey): bool
    {
        $permissionKey = trim($permissionKey);

        if ($permissionKey === '') {
            return false;
        }

        $permissions = $this->getHrmsPermissions();

        if (in_array('*', $permissions, true)) {
            return true;
        }

        return in_array($permissionKey, $permissions, true);
    }

    /** ERP module access level, not a local HRMS row/role, is the administrator authority. */
    protected function isHrmsBrandAdminContext(array $context): bool
    {
        return !empty($context['erp_can_access'])
            && in_array(strtolower((string) ($context['erp_access_level'] ?? '')),
                array('owner', 'admin'), true);
    }

    protected function canAccessHrmsModule(string $moduleKey, string $action = 'view'): bool
    {
        $moduleKey = trim($moduleKey);
        $action = trim($action);

        if ($moduleKey === '') {
            return false;
        }

        if ($this->hasHrmsPermission('*')) {
            return true;
        }

        if ($this->hasHrmsPermission($moduleKey . '.' . $action)) {
            return true;
        }

        $aliases = array(
            'update' => array('edit'),
            'edit' => array('update'),
            'delete' => array('deactivate'),
            'deactivate' => array('delete'),
        );
        if (isset($aliases[$action])) {
            foreach ($aliases[$action] as $alias) {
                if ($this->hasHrmsPermission($moduleKey . '.' . $alias)) {
                    return true;
                }
            }
        }

        // Departments and designations are stored as view + manage only.
        // manage is the write grant; create/update/delete are not catalogue keys.
        if (in_array($moduleKey, array('departments', 'designations', 'field_operations'), true)
            && in_array($action, array('view', 'create', 'update', 'edit', 'delete', 'deactivate'), true)
            && $this->hasHrmsPermission($moduleKey . '.manage')) {
            return true;
        }

        return false;
    }

    protected function requireHrmsPermission(string $moduleKey, string $action = 'view')
    {
        if (!$this->canAccessHrmsModule($moduleKey, $action)) {
            $context = $this->getHrmsContext();
            $context['required_permission'] = $moduleKey . '.' . $action;
            $context['access_result'] = \App\Services\HRMS\Authorization\HrmsAccessDecision::build(array(
                'session_authenticated' => !empty($context['diagnostic_session_authenticated']),
                'factor_allowed' => !empty($context['erp_can_access']),
                'factor_reason' => !empty($context['erp_can_access']) ? 'ACCESS_GRANTED' : (string) ($context['erp_context']['authorization_failure_reason_code'] ?? ''),
                'local_allowed' => false,
                'local_stage' => 'permission',
                'local_user_found' => (int) ($context['hrms_user_id'] ?? 0) > 0,
                'user_type' => (string) ($context['user_type'] ?? ''),
                'user_status' => 'active',
                'hrms_can_login' => !empty($context['hrms_can_login']),
                'branch_assigned' => true,
            ));
            if (isset($this->request) && $this->request->isAJAX()) {
                $reference = $this->hrmsLogAccessDenial($context);
                $message = $action === 'view'
                    ? 'You can\'t open this HRMS page. Reference: ' . $reference
                    : 'You don\'t have permission for this action. Reference: ' . $reference;
                return $this->hrmsJsonError($message, 403);
            }
            return $this->hrmsAccessDeniedPage($context);
        }

        return null;
    }

    // added this for role and permission //start
    protected function hasAnyHrmsPermission(array $permissionKeys): bool
    {
        if ($this->hasHrmsPermission('*')) {
            return true;
        }

        foreach ($permissionKeys as $permissionKey) {
            $permissionKey = trim((string) $permissionKey);
            if ($permissionKey !== '' && $this->hasHrmsPermission($permissionKey)) {
                return true;
            }
        }

        return false;
    }

    protected function requireAnyHrmsPermission(array $permissionKeys, string $message = 'Forbidden: your HRMS role does not have permission for this action.')
    {
        if ($this->hasAnyHrmsPermission($permissionKeys)) {
            return null;
        }

        if (isset($this->request) && $this->request->isAJAX()) {
            return $this->hrmsJsonError($message, 403);
        }

        return $this->response
            ->setStatusCode(403)
            ->setBody($message);
    }
    // end


    /**
     * Resolve Field Operations visibility/action access without making the module globally visible.
     * Admin/HR users with field permissions can manage it, field agents can see their own work,
     * and managers can see review/live tracking only when they own field assignment rows.
     */
    protected function resolveHrmsFieldOperationsAccess(array $context): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $hrmsUserId = (int) ($context['hrms_user_id'] ?? 0);
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        $roleKeys = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();

        try {
            if (class_exists('\\App\\Models\\HRMS\\HRMSFieldOperationsModel')) {
                $model = new \App\Models\HRMS\HRMSFieldOperationsModel();
                $access = $model->getAccessSummary($brandId, $hrmsUserId, $permissions, $roleKeys);

                if (is_array($access)) {
                    $access['show_sidebar'] = !empty($access['can_open']) || !empty($access['can_view']);
                    return $access;
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS field operations access resolver fell back: ' . $e->getMessage());
        }

        $hasPermission = function (array $keys) use ($permissions): bool {
            if (in_array('*', $permissions, true)) {
                return true;
            }

            foreach ($keys as $key) {
                if (in_array($key, $permissions, true)) {
                    return true;
                }
            }

            return false;
        };

        $normalizedRoles = array();
        foreach ($roleKeys as $roleKey) {
            $roleKey = strtolower(trim((string) $roleKey));
            if ($roleKey !== '') {
                $normalizedRoles[] = $roleKey;
            }
        }

        $canManage = $hasPermission(array('field_operations.manage', 'field_operations.admin', 'hrms.field_operations.manage'));
        $canView = $canManage || $hasPermission(array('field_operations.view', 'field_operations.assignments.view', 'field_operations.live.view', 'hrms.field_operations.view'));
        $roleCanManage = in_array('admin', $normalizedRoles, true) || in_array('hr', $normalizedRoles, true) || in_array('hrms_admin', $normalizedRoles, true) || in_array('brand_admin', $normalizedRoles, true);
        $canManage = $canManage || $roleCanManage;
        $canView = $canView || $canManage;

        return array(
            'can_open' => $canView,
            'can_view' => $canView,
            'can_manage' => $canManage,
            'can_create_assignments' => $canManage,
            'can_configure_profiles' => $canManage,
            'can_review' => $canManage,
            'can_start_own_tracking' => false,
            'is_field_agent' => false,
            'has_assigned_work' => false,
            'has_managed_work' => false,
            'profile_count' => 0,
            'assigned_count' => 0,
            'managed_count' => 0,
            'show_sidebar' => $canView,
            'default_tab' => 'assignments',
            'source' => $canView ? 'permission_fallback' : 'none',
        );
    }

    /** True when the signed-in employee is currently assigned as an interviewer (drives the My Interviews menu item). */
    private function hrmsIsInterviewer(array $context): bool
    {
        $userId = (int) ($context['hrms_user_id'] ?? 0);
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        if ($userId <= 0 || $brandId === '') {
            return false;
        }
        try {
            return (new \App\Models\HRMS\Recruitment\InterviewModel())->isAnyPanelist($brandId, $userId);
        } catch (\Throwable $e) {
            return false;
        }
    }
    protected function getHrmsBaseViewData(array $extra = []): array
    {
        $context = $this->getHrmsContext();
        if (!isset($context['field_operations_access']) || !is_array($context['field_operations_access'])) {
            $context['field_operations_access'] = $this->resolveHrmsFieldOperationsAccess($context);
            $this->hrmsContext = $context;
        }
        $loginUser = $this->login_user ?? null;

        if (!$loginUser) {
            $loginUser = (object) array(
                'id' => $context['external_user_id'] ?? $this->hrmsDevelopmentExternalUserId,
                'email' => $context['email'] ?? $this->hrmsDevelopmentEmail,
                'first_name' => $context['display_name'] ?? $this->hrmsDevelopmentUsername,
            );
        }

        $authQuery = http_build_query(array(
            'user_id' => (int) ($context['external_user_id'] ?? 0),
            'appuser' => (string) ($context['display_name'] ?? 'Admin'),
            'erp_brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($context['erp_brand_id'] ?? ''),
            'hrms_brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''),
        ));

        $viewData = array(
            'login_user' => $loginUser,
            'hrms_context' => $context,
            'hrms_auth_query' => $authQuery,
            'hrms_user_id' => $context['hrms_user_id'] ?? 0,
            'factor_user_id' => $context['factor_user_id'] ?? 0,
            'external_user_id' => $context['external_user_id'] ?? 0,
            'brand_id' => $context['brand_id'] ?? 0,
            'branch_id' => $context['branch_id'] ?? null,
            'brand_name' => $context['brand_name'] ?? '',
            'brand_code' => $context['brand_code'] ?? '',
            'role_key' => $context['role_key'] ?? '',
            'role_name' => $context['role_name'] ?? '',
            'role_keys' => $context['role_keys'] ?? array(),
            'permissions' => $context['permissions'] ?? array(),
            'field_operations_access' => $context['field_operations_access'] ?? array(),
            'appusername' => $context['display_name'] ?? 'Admin',
            'page_title' => 'HRMS Admin',
            'hrms_is_interviewer' => $this->hrmsIsInterviewer($context),
        );

        return array_merge($viewData, $extra);
    }

    protected function normalizeHrmsPageKey($page): string
    {
        $page = strtolower(trim((string) $page));
        $page = preg_replace('/[^a-z0-9\-]/', '', $page);
        return $page ?: $this->hrmsDefaultRoute;
    }

    protected function renderHrmsShell(array $viewData = [])
    {
        return view($this->hrmsViewFolder . '/index', $viewData);
    }

    /**
     * Map route keys (hash / page slug) to nested view paths under Views/Hrms/pages/.
     * Single-item pages stay flat; multi-page modules live in folders.
     * Used by both HRMSController and API page controllers via renderHrmsPartial().
     */
    protected function resolveHrmsPageView(string $page): string
    {
        $page = trim((string) $page);
        $page = trim($page, '/');

        $map = array(
            'employee-list' => 'employees/list',
            'employee-details' => 'employees/details',
            'my-profile' => 'employees/details',
            'departments' => 'employees/departments',
            'department-details' => 'employees/department-details',
            'designations' => 'employees/designations',
            'designation-details' => 'employees/designation-details',
            'branches' => 'employees/branches',
            'employee-organization' => 'employees/organization',
            'employee-positions-workforce' => 'employees/positions-workforce',
            'employee-movements' => 'employees/movements',
            'employee-configuration' => 'employees/setup',
            'employee-setup' => 'employees/setup',
            'headcount-plan' => 'employees/headcount-plan',
            'daily-attendance' => 'attendance/daily',
            'monthly-attendance' => 'attendance/monthly',
            'manual-attendance' => 'attendance/manual',
            'attendance-workbench' => 'attendance/workbench',
            'attendance-corrections' => 'attendance/workbench',
            'device-logs' => 'logs/device-logs',
            'sync-runs' => 'logs/sync-runs',
            'face-logs' => 'logs/face-logs',
            'activity-logs' => 'logs/activity-logs',
            'company-rules' => 'organization/company-rules',
            'attendance-settings' => 'attendance/settings',
            'attendance-rules' => 'organization/attendance-rules',
            'calendar-off-days' => 'organization/calendar-off-days',
            'payroll' => 'payroll/workspace',
            'payroll-company-settings' => 'payroll/company-settings',
            'payroll-overview' => 'payroll/overview',
            'salary-structure' => 'payroll/salary-structure',
            'process-payroll' => 'payroll/process-payroll',
            'process-payroll-v2' => 'payroll/process-payroll-v2',
            'payroll-review' => 'payroll/process-payroll',
            'payroll-records' => 'payroll/records',
            'recruitment-dashboard' => 'recruitment/dashboard',
            'recruitment-jobs' => 'recruitment/hiring/job-openings',
            'recruitment-candidates' => 'recruitment/candidate-pipeline',
            'recruitment-onboarding' => 'recruitment/onboarding',
            'recruitment-onboarding-workspace' => 'recruitment/onboarding-workspace',
            'exit-management-v2' => 'exit-v2/index',
            'employee-relations-v2' => 'employee-relations-v2/index',
            'hr-cases-overview' => 'hr_cases/dashboard',
            'hr-cases-cases' => 'hr_cases/dashboard',
            'hr-cases-my-actions' => 'hr_cases/dashboard',
            'hr-cases-investigations' => 'hr_cases/dashboard',
            'hr-cases-decisions' => 'hr_cases/dashboard',
            'hr-cases-administration' => 'hr_cases/dashboard',
            'hr-cases-my' => 'hr_cases/dashboard',
            'hr-cases-manager' => 'hr_cases/dashboard',
            'hr-cases-inbox' => 'hr_cases/dashboard',
            'hr-cases-insights' => 'hr_cases/dashboard',
            'hr-cases-settings' => 'hr_cases/dashboard',
            'hr-cases-audit' => 'hr_cases/dashboard',
            'appraisal-dashboard' => 'appraisals/appraisal-dashboard',
            'my-appraisal' => 'appraisals/my-appraisal',
            'team-appraisals' => 'appraisals/team-appraisals',
            'appraisal-setup' => 'appraisals/appraisal-setup',
            'review-finalize' => 'appraisals/review-finalize',
            'appraisal-approval-desk' => 'appraisals/review-finalize',
            'appraisals/approval-desk' => 'appraisals/review-finalize',
            'appraisals' => 'appraisals',
        );

        return isset($map[$page]) ? (string) $map[$page] : $page;
    }

    protected function renderHrmsPartial(string $viewFile, array $viewData = [])
    {
        $viewFile = trim((string) $viewFile);

        if ($viewFile === '') {
            return $this->hrmsHtmlError('Missing HRMS view file.', 404);
        }

        $viewFile = $this->resolveHrmsPageView($viewFile);

        $safeViewFile = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $viewFile);
        $safeViewFile = trim((string) $safeViewFile, '/');

        if ($safeViewFile === '' || strpos($safeViewFile, '..') !== false) {
            return $this->hrmsHtmlError('Invalid HRMS view file.', 404);
        }

        $viewPath = APPPATH . 'Views/' . $this->hrmsPagesFolder . '/' . $safeViewFile . '.php';

        if (!is_file($viewPath)) {
            return $this->hrmsHtmlError('HRMS page view not found: ' . $safeViewFile, 404);
        }

        return view($this->hrmsPagesFolder . '/' . $safeViewFile, $viewData);
    }

    protected function hrmsJsonSuccess(array $data = [], string $message = 'Success')
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        ));
    }

    protected function hrmsJsonError(string $message = 'Something went wrong', int $statusCode = 400, array $data = [], array $diagnostic = [])
    {
        $payload = array(
            'success' => false,
            'message' => $message,
            'data' => $data,
        );

        if (!empty($diagnostic) && \Config\HRMS_Diagnostics::enabled()) {
            $payload['diagnostic'] = $diagnostic;
        }

        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON($payload);
    }

    /* ─────────────────────────────────────────────────────────────────────
     * TEMPORARY HRMS live diagnostics.
     * Records a fixed-vocabulary stage trail so a browser can name the point
     * of failure without server log access. See app/Config/HRMS_Diagnostics.php
     * for the switch and removal notes.
     * ───────────────────────────────────────────────────────────────────── */

    /** @var string Short area code used in the error id, e.g. ED / DA / SC. */
    private $hrmsDiagArea = 'GEN';

    /** @var string Most recent checkpoint. */
    private $hrmsDiagStageName = 'start';

    /** @var array Full checkpoint trail; server log only. */
    private $hrmsDiagTrail = array();

    protected function hrmsDiagBegin(string $area, string $stage = 'start'): void
    {
        $this->hrmsDiagArea = preg_replace('/[^A-Z]/', '', strtoupper($area)) ?: 'GEN';
        $this->hrmsDiagTrail = array();
        $this->hrmsDiagMark($stage);
    }

    protected function hrmsDiagMark(string $stage): void
    {
        $this->hrmsDiagStageName = \Config\HRMS_Diagnostics::safeStage($stage);
        $this->hrmsDiagTrail[] = $this->hrmsDiagStageName;
    }

    protected function hrmsDiagStageName(): string
    {
        return $this->hrmsDiagStageName;
    }

    protected function hrmsDiagNewErrorId(): string
    {
        try {
            $suffix = bin2hex(random_bytes(2));
        } catch (\Throwable $e) {
            $suffix = substr(md5((string) mt_rand()), 0, 4);
        }

        return 'HRMS-' . $this->hrmsDiagArea . '-' . date('Ymd-His') . '-' . $suffix;
    }

    /**
     * Sanitized block for the browser: stage vocabulary and an opaque id only.
     *
     * @return array
     */
    protected function hrmsDiagBlock(string $errorId = '', array $extra = array()): array
    {
        if (!\Config\HRMS_Diagnostics::enabled()) {
            return array();
        }

        $block = array('stage' => $this->hrmsDiagStageName);
        if ($errorId !== '') {
            $block['error_id'] = $errorId;
        }

        // Only scalar counts/flags are ever merged in by callers.
        foreach ($extra as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $block[$key] = $value;
            }
        }

        return $block;
    }

    /**
     * Log the full failure server-side and return the sanitized browser block.
     * The error id ties the two together.
     *
     * @return array
     */
    protected function hrmsDiagFail(string $context, \Throwable $e): array
    {
        $errorId = $this->hrmsDiagNewErrorId();

        log_message('error', sprintf(
            '%s [%s] %s: %s in %s:%d | stage=%s | trail=[%s]',
            $context,
            $errorId,
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $this->hrmsDiagStageName,
            implode(' > ', $this->hrmsDiagTrail)
        ));

        return $this->hrmsDiagBlock($errorId);
    }

    /**
     * Reference lines appended to an HTML error body. Sanitized vocabulary and
     * opaque id only, so it is safe to render in production.
     */
    protected function hrmsDiagHtmlSuffix(array $diagnostic): string
    {
        if (empty($diagnostic)) {
            return '';
        }

        $out = '';
        if (!empty($diagnostic['error_id'])) {
            $out .= "\n\nReference: " . $diagnostic['error_id'];
        }
        if (!empty($diagnostic['stage'])) {
            $out .= "\nStage: " . $diagnostic['stage'];
        }

        return $out;
    }

    protected function hrmsHtmlError(string $message, int $statusCode = 400)
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setBody(
                "<div style='margin:18px;padding:16px;border:1px solid #fecaca;border-radius:14px;background:#fff7f7;color:#991b1b;font-family:system-ui,-apple-system,Segoe UI,sans-serif;'>" .
                htmlspecialchars($message, ENT_QUOTES, 'UTF-8') .
                '</div>'
            );
    }

    protected function hrmsHtmlException(string $message, \Throwable $e, int $statusCode = 500, array $diagnostic = [])
    {
        $message .= $this->hrmsDiagHtmlSuffix($diagnostic);

        if ($this->isHrmsDevelopmentRuntime()) {
            $message .= "\n\n" . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine();
        }

        return $this->response
            ->setStatusCode($statusCode)
            ->setBody(
                "<pre style='white-space:pre-wrap;margin:18px;padding:16px;border:1px solid #fecaca;border-radius:14px;background:#fff7f7;color:#991b1b;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;'>" .
                htmlspecialchars($message, ENT_QUOTES, 'UTF-8') .
                '</pre>'
            );
    }

    private function hrmsSafeReasonCode($value): string
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', (string) $value));
        return $code !== '' ? $code : 'NONE';
    }

    private function hrmsSafePermissionKey($value): string
    {
        $key = strtolower(preg_replace('/[^a-z0-9_.]/', '', (string) $value));
        return $key !== '' ? $key : 'NONE';
    }

    private function hrmsSafeScopeId($value): string
    {
        $id = preg_replace('/[^A-Za-z0-9_\- ]/', '', (string) $value);
        $id = trim((string) $id);
        return $id !== '' ? $id : 'NONE';
    }

    private function hrmsLogAccessDenial(array $context): string
    {
        $reason = (string) ($context['access_deny_reason'] ?? 'not_mapped');
        if ($reason === '') {
            $reason = 'not_mapped';
        }
        try {
            $reference = 'HA-' . substr(bin2hex(random_bytes(4)), 0, 8);
        } catch (\Throwable $e) {
            $reference = 'HA-' . substr(md5((string) mt_rand()), 0, 8);
        }
        $decision = is_array($context['access_result'] ?? null) ? $context['access_result'] : array();
        $erpMessage = preg_replace('/\s+/', ' ', trim((string) ($context['erp_access_message'] ?? '')));
        $authorizationStage = preg_replace(
            '/[^a-z0-9_\-]/',
            '',
            strtolower((string) ($context['authorization_stage'] ?? 'unknown'))
        );
        try {
            $matrix = $this->hrmsAuthorizationDiagnosticMatrix($context);
            $encodedMatrix = json_encode($matrix, JSON_UNESCAPED_SLASHES);
            $factorGranted = is_array($decision['factor'] ?? null)
                ? !empty($decision['factor']['allowed'])
                : !empty($context['erp_can_access']);
            $denialLine = 'HRMS access denied ref=' . $reference
                . ' reason=' . $reason
                . ' session_present=' . (!empty($context['diagnostic_session_authenticated']) ? '1' : '0')
                . ' factor_user_id=' . (int) ($context['external_user_id'] ?? 0)
                . ' hrms_user_id=' . (int) ($context['hrms_user_id'] ?? 0)
                . ' local_login=' . (!empty($context['hrms_can_login']) ? '1' : '0')
                . ' failure_stage=' . ($authorizationStage !== '' ? $authorizationStage : 'unknown')
                . ' failure_layer=' . $this->hrmsSafeReasonCode($decision['failure_layer'] ?? 'unknown')
                . ' hrms_reason=' . $this->hrmsSafeReasonCode($decision['reason_code'] ?? '')
                . ' factor_reason=' . $this->hrmsSafeReasonCode($decision['factor']['reason_code'] ?? ($context['erp_context']['authorization_failure_reason_code'] ?? ($context['erp_context']['factor_reason_code'] ?? '')))
                . ' local_reason=' . $this->hrmsSafeReasonCode($decision['local']['reason_code'] ?? '')
                . ' error_category=' . $this->hrmsSafeReasonCode($decision['failure_layer'] ?? 'unknown')
                . ' subscription=' . $this->hrmsSafeReasonCode($context['erp_context']['subscription_status'] ?? '')
                . ' required_permission=' . $this->hrmsSafePermissionKey($context['required_permission'] ?? '')
                . ' factor_decision=' . ($factorGranted ? 'ACCESS_GRANTED' : 'DENIED')
                . ' brand=' . $this->hrmsSafeScopeId($context['erp_brand_id'] ?? '')
                . ' branch=' . $this->hrmsSafeScopeId($context['branch_id'] ?? '')
                . ' diagnostic_matrix=' . ($encodedMatrix !== false ? $encodedMatrix : 'unavailable')
                . ($erpMessage !== '' ? ' message=' . $erpMessage : '');
            log_message('warning', $denialLine);
            if (defined('WRITEPATH')) {
                @file_put_contents(WRITEPATH . 'logs/hrms-access-denials.log', $denialLine . PHP_EOL, FILE_APPEND | LOCK_EX);
            }
        } catch (\Throwable $diagnosticError) {
            // Diagnostics must never mask or replace the original 403 response.
        }

        return $reference;
    }

    protected function hrmsAccessDeniedPage(array $context)
    {
        $reference = $this->hrmsLogAccessDenial($context);
        $decision = is_array($context['access_result'] ?? null) ? $context['access_result'] : array();
        $reason = (string) ($decision['reason_code'] ?? '');
        if ($reason === '') {
            $reason = 'AUTHORIZATION_SERVICE_UNAVAILABLE';
        }
        $presentation = \App\Services\HRMS\Authorization\HrmsAccessDecision::presentation($reason);
        $companyIds = array();
        foreach ((array) ($context['accessible_brands'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $companyId = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
            if ($companyId !== '') {
                $companyIds[$companyId] = $companyId;
            }
        }
        $layer = (string) ($decision['failure_layer'] ?? '');
        $status = $layer === 'authentication' ? 401 : 403;
        $home = function_exists('get_uri') ? get_uri('') : '/';
        $signIn = function_exists('get_uri') ? get_uri('signin') : '/index.php/signin';
        $retry = function_exists('get_uri') ? get_uri('hrms/admin') : '/index.php/hrms/admin';
        $companies = function_exists('get_uri') ? get_uri('hrms/admin/companies') : '/index.php/hrms/admin/companies';

        return $this->response
            ->setStatusCode($status)
            ->setBody(view('Hrms/pages/access_denied', array(
                'presentation' => $presentation,
                'reference' => $reference,
                'show_companies' => $companyIds !== array() && (string) ($presentation['action'] ?? '') === 'companies',
                'sign_in_url' => $signIn,
                'home_url' => $home,
                'retry_url' => $retry,
                'companies_url' => $companies,
            )));
    }

    /**
     * @param array<string,mixed> $erpContext
     * @param array<string,mixed> $user
     * @return array<string,mixed>
     */
    private function hrmsBuildAccessResult(
        $sessionAuthenticated,
        $erpCanAccess,
        array $erpContext,
        $localAllowed,
        array $user,
        $accessDenyReason,
        $hrmsCanLogin,
        $erpAccessLevel
    ) {
        $factorReason = trim((string) ($erpContext['authorization_failure_reason_code'] ?? ''));
        if ($factorReason === '' && !empty($erpContext['factor_reason_code'])) {
            $factorReason = (string) $erpContext['factor_reason_code'];
        }
        if ($erpCanAccess) {
            $factorReason = 'ACCESS_GRANTED';
        }
        return \App\Services\HRMS\Authorization\HrmsAccessDecision::build(array(
            'session_authenticated' => $sessionAuthenticated,
            'session_cookie' => $this->hrmsSawStoredLogin,
            'factor_allowed' => $erpCanAccess,
            'factor_reason' => $factorReason,
            'local_allowed' => $localAllowed,
            'local_stage' => (string) $accessDenyReason,
            'local_user_found' => (int) ($user['hrms_user_id'] ?? 0) > 0,
            'user_type' => (string) ($user['user_type'] ?? ''),
            'user_status' => (string) ($user['status'] ?? ''),
            'hrms_can_login' => $hrmsCanLogin,
            'branch_assigned' => (string) $accessDenyReason !== 'brand_mismatch',
            'owner_provision_failed' => $erpCanAccess
                && in_array((string) $erpAccessLevel, array('owner', 'admin'), true)
                && (int) ($user['hrms_user_id'] ?? 0) <= 0
                && (string) $accessDenyReason !== 'lookup_failed',
        ));
    }

    /**
     * Fixed-vocabulary authorization matrix. It contains no SQL, exception
     * text, credentials, tokens, cookies, names or email addresses.
     */
    private function hrmsAuthorizationDiagnosticMatrix(array $context): array
    {
        $erpChecks = is_array($context['erp_context']['authorization_checks'] ?? null)
            ? $context['erp_context']['authorization_checks']
            : array();
        $rows = array();
        $rows[] = $this->hrmsAuthorizationDiagnosticRow(
            'Authenticated session exists',
            !empty($context['diagnostic_session_authenticated']) ? 'PASS' : 'FAIL',
            !empty($context['diagnostic_session_authenticated']) ? 'OK' : 'AUTH_SESSION_MISSING'
        );
        $rows[] = $this->hrmsAuthorizationDiagnosticRow(
            'Authenticated Factor user resolved',
            !empty($context['diagnostic_factor_user_resolved']) ? 'PASS' : 'FAIL',
            !empty($context['diagnostic_factor_user_resolved']) ? 'OK' : 'FACTOR_IDENTITY_UNRESOLVED'
        );

        $map = array(
            'factor_account_valid' => 'Factor account valid',
            'factor_identity_resolved' => 'Factor identity resolved',
            'selected_brand_resolved' => 'Selected brand resolved',
            'factor_hrms_authorized' => 'Factor HRMS authorization',
            'factor_brand_matches' => 'Factor brand matches',
            'factor_branch_matches' => 'Factor branch matches',
        );
        foreach ($map as $key => $label) {
            $check = is_array($erpChecks[$key] ?? null) ? $erpChecks[$key] : array();
            $rows[] = $this->hrmsAuthorizationDiagnosticRow(
                $label,
                (string) ($check['status'] ?? 'NOT_REACHED'),
                (string) ($check['reason_code'] ?? 'NOT_REACHED')
            );
        }

        $erpReady = !empty($context['erp_can_access']);
        $hrmsResolved = (int) ($context['hrms_user_id'] ?? 0) > 0;
        $rows[] = $this->hrmsAuthorizationDiagnosticRow(
            'HRMS operational user resolved/provisioned',
            $erpReady ? ($hrmsResolved ? 'PASS' : 'FAIL') : 'NOT_REACHED',
            $erpReady ? ($hrmsResolved ? 'OK' : 'HRMS_IDENTITY_RESOLUTION_FAILED') : 'NOT_REACHED'
        );
        $rows[] = $this->hrmsAuthorizationDiagnosticRow(
            'HRMS local login eligibility',
            $hrmsResolved ? (!empty($context['hrms_can_login']) ? 'PASS' : 'FAIL') : 'NOT_REACHED',
            $hrmsResolved ? (!empty($context['hrms_can_login']) ? 'OK' : 'HRMS_LOCAL_LOGIN_DENIED') : 'NOT_REACHED'
        );
        $rows[] = $this->hrmsAuthorizationDiagnosticRow(
            'Final HRMS entry decision',
            !empty($context['can_login']) ? 'PASS' : 'FAIL',
            !empty($context['can_login'])
                ? 'OK'
                : (string) ($context['erp_context']['authorization_failure_reason_code'] ?? 'HRMS_ENTRY_DENIED')
        );

        return $rows;
    }

    private function hrmsAuthorizationDiagnosticRow(string $stage, string $status, string $reasonCode): array
    {
        $status = strtoupper(trim($status));
        if (!in_array($status, array('PASS', 'FAIL', 'NOT_REACHED'), true)) {
            $status = 'NOT_REACHED';
        }
        $reasonCode = strtoupper(preg_replace('/[^A-Z0-9_]/', '', $reasonCode));

        return array(
            'stage' => $stage,
            'status' => $status,
            'reason_code' => $reasonCode !== '' ? $reasonCode : 'NOT_REACHED',
        );
    }

    private function hrmsAuthorizationConsoleScript(array $context, string $reference): string
    {
        try {
            $authenticatedFactorUserId = ($this->login_user && !empty($this->login_user->id))
                ? (int) $this->login_user->id
                : 0;
            $contextFactorUserId = (int) ($context['external_user_id'] ?? 0);
            if ($authenticatedFactorUserId <= 0
                || $authenticatedFactorUserId !== $contextFactorUserId
                || !\Config\HRMS_Diagnostics::authorizationConsoleAllowed($authenticatedFactorUserId)) {
                return '';
            }

            $matrix = $this->hrmsAuthorizationDiagnosticMatrix($context);
            $firstFailure = array('stage' => 'Unknown', 'reason_code' => 'HRMS_ENTRY_DENIED');
            foreach ($matrix as $row) {
                if ((string) ($row['status'] ?? '') === 'FAIL') {
                    $firstFailure = $row;
                    break;
                }
            }
            $payload = array(
                'reference' => preg_replace('/[^A-Za-z0-9\-]/', '', $reference),
                'stages' => $matrix,
                'first_failed_stage' => (string) ($firstFailure['stage'] ?? 'Unknown'),
                'reason_code' => (string) ($firstFailure['reason_code'] ?? 'HRMS_ENTRY_DENIED'),
            );
            $json = json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            if ($json === false) {
                return '';
            }

            return '<script>(function(){try{var d=' . $json . ';'
                . "console.groupCollapsed('[HRMS] Authorization Diagnostics');"
                . "console.log('Reference:',d.reference);"
                . 'console.table(d.stages);'
                . "console.error('[HRMS] First failed stage:',d.first_failed_stage,'Reason code:',d.reason_code);"
                . 'console.groupEnd();'
                . '}catch(e){}})();</script>';
        } catch (\Throwable $diagnosticError) {
            return '';
        }
    }

    private function canUseHrmsUrlLoginBridge(int $requestUserId, int $currentLoginUserId): bool
    {
        if (!$this->hrmsAllowUrlLoginBridge || $requestUserId <= 0) {
            return false;
        }

        // A launch URL may repeat the authenticated id, but it can never switch it.
        if ($currentLoginUserId <= 0) {
            return false;
        }

        return $requestUserId === $currentLoginUserId;
    }

    private function isHrmsDevelopmentRuntime(): bool
    {
        if ($this->hrmsDevelopmentMode) {
            return true;
        }

        return defined('ENVIRONMENT') && (string) ENVIRONMENT === 'development';
    }

    private function isLoopbackRequest(): bool
    {
        $ipAddress = '';
        if ($this->request && method_exists($this->request, 'getIPAddress')) {
            $ipAddress = (string) $this->request->getIPAddress();
        }

        if (in_array($ipAddress, array('127.0.0.1', '::1'), true)) {
            return true;
        }

        $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
        $host = preg_replace('/:\\d+$/', '', $host);

        return in_array($host, array('localhost', '127.0.0.1', '[::1]'), true);
    }

    private function positiveIntFromRequest(array $keys): int
    {
        if (!$this->request) {
            return 0;
        }

        foreach ($keys as $key) {
            $value = $this->request->getGet($key);
            if ($value === null || $value === '') {
                $value = $this->request->getPost($key);
            }

            if ($value !== null && $value !== '') {
                $intValue = filter_var($value, FILTER_VALIDATE_INT);
                if ($intValue !== false && (int) $intValue > 0) {
                    return (int) $intValue;
                }
            }
        }

        return 0;
    }

    private function stringFromRequest(array $keys): string
    {
        if (!$this->request) {
            return '';
        }

        foreach ($keys as $key) {
            $value = $this->request->getGet($key);
            if ($value === null || $value === '') {
                $value = $this->request->getPost($key);
            }

            if ($value !== null && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return '';
    }

    /**
     * Create or adopt the ERP Head Office once per session.
     * A missing head office is remembered for the session so ordinary navigation
     * does not repeat the lookup. Settings reads ERP directly.
     */
    private function ensureAuthorizedDefaultBranch($erpBrandId, $hrmsBrandId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($erpBrandId) === '' || \App\Services\HRMS\FactorOrganizationKey::id($hrmsBrandId) === '') {
            return;
        }
        try {
            $session = $this->hrmsSession();
            // v2 ignores an older session that cached a not-ready sync as finished.
            $key = 'hrms_default_branch_ready_v2_' . $erpBrandId . '_' . $hrmsBrandId;
            if ((int) $session->get($key) === 1) {
                return;
            }
            $result = (new \App\Services\HRMS\Administration\ErpCompanyBranchSyncService())
                ->ensureDefaultBranch($erpBrandId, $hrmsBrandId);
            if (!empty($result['ready'])) {
                $session->set($key, 1);
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS default branch sync skipped: ' . $e->getMessage());
        }
    }

    private function hrmsSession()
    {
        return \Config\Services::session();
    }
}
