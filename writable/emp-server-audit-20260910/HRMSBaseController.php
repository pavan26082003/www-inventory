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
    protected bool $hrmsAllowLocalDevelopmentUrlBridge = true;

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
    protected ?HRMSBaseModel $hrmsBaseModel = null;

    public function __construct()
    {
        parent::__construct();
        $this->hrmsBaseModel = new HRMSBaseModel();
    }

    protected function requireHrmsLogin()
    {
        $context = $this->getHrmsContext();

        if (!empty($context['can_login']) && (string) ($context['status'] ?? '') === 'active') {
            return true;
        }

        if (!$this->isHrmsDevelopmentRuntime() && (!$this->login_user || empty($this->login_user->id))) {
            app_redirect('signin');
            return false;
        }

        return $this->hrmsAccessDeniedPage($context);
    }

    protected function requireHrmsAjaxLogin()
    {
        $context = $this->getHrmsContext();

        if (!empty($context['can_login']) && (string) ($context['status'] ?? '') === 'active') {
            return null;
        }

        return $this->response
            ->setStatusCode(403)
            ->setBody('HRMS access denied. The main website user is not mapped to an active HRMS login user.');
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
     * Important: no demo/admin fallback is allowed here. If the resolved user is not found
     * in hrms_users.external_user_id, HRMS must show "user not found / access denied".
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
            $externalUserId = (int) ($session->get('hrms_external_user_id') ?: 0);
            $source = $externalUserId > 0 ? 'hrms_session' : 'none';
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

        // Brand values are selection hints only. HRMSBaseModel validates every hint against
        // the authenticated ERP user's active brand memberships before it becomes data scope.
        $brandId = $this->positiveIntFromRequest(array('brand_id', 'company_id'));
        $explicitHrmsBrandId = $this->positiveIntFromRequest(array('hrms_brand_id'));
        $brandHintId = $explicitHrmsBrandId > 0
            ? $explicitHrmsBrandId
            : ($brandId > 0 ? $brandId : (int) ($session->get('hrms_brand_hint_id') ?: 0));

        return array(
            'external_user_id' => (int) $externalUserId,
            'appusername' => (string) $appUsername,
            'external_email' => (string) $email,
            'brand_hint_id' => (int) $brandHintId,
            'explicit_hrms_brand_id' => (int) $explicitHrmsBrandId,
            'source' => $source,
        );
    }

    protected function getHrmsContext(): array
    {
        if (is_array($this->hrmsContext)) {
            return $this->hrmsContext;
        }

        $bridge = $this->getIncomingHrmsBridge();
        $externalUserId = (int) ($bridge['external_user_id'] ?? 0);
        $bridgeName = (string) ($bridge['appusername'] ?? $this->hrmsDevelopmentUsername);
        $bridgeEmail = (string) ($bridge['external_email'] ?? $this->hrmsDevelopmentEmail);
        $brandHintId = (int) ($bridge['brand_hint_id'] ?? 0);
        $explicitHrmsBrandId = (int) ($bridge['explicit_hrms_brand_id'] ?? 0);

        $erpContext = array();
        $erpCanAccess = false;
        $erpAccessLevel = '';

        try {
            $erpContext = $this->hrmsBaseModel->buildHrmsErpContext($externalUserId, $bridgeEmail, $brandHintId);
            if (!empty($erpContext['erp_user_id'])) {
                $externalUserId = (int) $erpContext['erp_user_id'];
            }
            $erpCanAccess = !empty($erpContext['erp_can_access']);
            $erpAccessLevel = (string) ($erpContext['access_level'] ?? '');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS ERP context load failed: ' . $e->getMessage());
            $erpContext = array(
                'erp_enabled' => false,
                'erp_can_access' => false,
                'message' => $e->getMessage(),
            );
        }

        $user = array();
        $roles = array();
        $permissions = array();

        $hrmsScopeBrandId = $this->hrmsBaseModel->resolveHrmsBrandIdForScope(
            $erpContext,
            $brandHintId,
            $explicitHrmsBrandId
        );

        try {
            $user = $this->hrmsBaseModel->getHrmsUserByExternalId(
                $externalUserId,
                $bridgeEmail,
                $hrmsScopeBrandId
            );

            // An explicitly resolved brand must never fall back to an unscoped employee lookup.
            // The only safe unscoped fallback is a user with exactly one active HRMS brand and
            // no ERP/brand scope resolved at all.
            if (empty($user) && $hrmsScopeBrandId <= 0) {
                $brandCount = $this->hrmsBaseModel->countHrmsUsersByExternalId($externalUserId, $bridgeEmail);
                if ($brandCount === 1) {
                    $user = $this->hrmsBaseModel->getHrmsUserByExternalId($externalUserId, $bridgeEmail, 0);
                }
            }

            if (!empty($user) && $hrmsScopeBrandId > 0
                && (int) ($user['brand_id'] ?? 0) !== $hrmsScopeBrandId) {
                log_message(
                    'warning',
                    'HRMS rejected a user/brand context mismatch. hrms_user_id='
                    . (int) ($user['hrms_user_id'] ?? 0)
                    . ' user_brand_id=' . (int) ($user['brand_id'] ?? 0)
                    . ' scope_brand_id=' . $hrmsScopeBrandId
                );
                $user = array();
            }

            if (!empty($user['hrms_user_id'])) {
                $roles = $this->hrmsBaseModel->getHrmsUserRoles(
                    (int) $user['hrms_user_id'],
                    (int) ($user['brand_id'] ?? 0)
                );

                $permissions = $this->hrmsBaseModel->getHrmsUserPermissions(
                    (int) $user['hrms_user_id'],
                    (int) ($user['brand_id'] ?? 0)
                );

                // added this for role and permission //start
                $permissions = $this->applyHrmsUserPermissionOverrides(
                    is_array($permissions) ? $permissions : array(),
                    (int) $user['hrms_user_id'],
                    (int) ($user['brand_id'] ?? 0)
                );
                // end

                if (!empty($erpContext['permissions']) && is_array($erpContext['permissions'])) {
                    $permissions = array_values(array_unique(array_merge($permissions, $erpContext['permissions'])));
                }

                $this->hrmsBaseModel->touchLastLogin((int) $user['hrms_user_id']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS context load failed: ' . $e->getMessage());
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

        if (!empty($user['user_type']) && (string) $user['user_type'] === 'brand_admin') {
            if (!in_array('admin', $roleKeys, true)) {
                $roleKeys[] = 'admin';
            }
            $permissions = array('*');
        }

        if ($erpCanAccess && in_array($erpAccessLevel, array('owner', 'admin'), true)) {
            if (!in_array('admin', $roleKeys, true)) {
                $roleKeys[] = 'admin';
            }
            $permissions = array('*');
        }

        $primaryRole = $roles[0] ?? array(
            'role_key' => !empty($roleKeys) ? $roleKeys[0] : 'employee',
            'role_name' => !empty($roleKeys) ? ucwords(str_replace('_', ' ', $roleKeys[0])) : 'Employee',
        );

        // A successfully resolved HRMS employee record is the final brand authority.
        // If no user was found, keep the validated scope only for access-denied context rendering.
        $userBrandId = (int) ($user['brand_id'] ?? 0);
        $resolvedBrandId = $userBrandId > 0 ? $userBrandId : $hrmsScopeBrandId;

        $visualContext = $this->loadHrmsVisualContext(
            $resolvedBrandId > 0 ? $resolvedBrandId : (int) ($user['brand_id'] ?? 0),
            (int) ($user['hrms_user_id'] ?? 0)
        );

        $hrmsCanLogin = !empty($user) && (int) ($user['can_login'] ?? 0) === 1 && (string) ($user['status'] ?? '') === 'active';
        $canLogin = $hrmsCanLogin && (!$this->hrmsRequireErpAccess || $erpCanAccess);

        // Persist brand hint only after a successful authorized resolve (never from raw foreign brand_id).
        if ($canLogin && $resolvedBrandId > 0) {
            $this->hrmsSession()->set('hrms_brand_hint_id', $resolvedBrandId);
        }

        $this->hrmsContext = array(
            'hrms_user' => $user,
            'hrms_user_id' => (int) ($user['hrms_user_id'] ?? 0),
            'user_id' => (int) ($user['hrms_user_id'] ?? 0),
            'external_user_id' => (int) ($user['external_user_id'] ?? $externalUserId),
            'main_user_id' => (int) ($erpContext['main_user_id'] ?? $externalUserId),
            'erp_user_id' => (int) ($erpContext['erp_user_id'] ?? $externalUserId),
            'erp_can_access' => $erpCanAccess ? 1 : 0,
            'erp_access_level' => $erpAccessLevel,
            'erp_access_message' => (string) ($erpContext['message'] ?? ''),
            'strict_access_ready' => ($erpCanAccess && !empty($user) && $hrmsCanLogin) ? 1 : 0,
            'strict_access_enforced' => $this->hrmsRequireErpAccess ? 1 : 0,
            'erp_context' => $erpContext,
            'erp_brand_id' => (int) ($erpContext['brand_id'] ?? 0),
            'hrms_brand_id' => $resolvedBrandId,
            'brand_id' => $resolvedBrandId,
            'branch_id' => !empty($user['branch_id']) ? (int) $user['branch_id'] : null,
            'department_id' => !empty($user['department_id']) ? (int) $user['department_id'] : null,
            'designation_id' => !empty($user['designation_id']) ? (int) $user['designation_id'] : null,
            'brand_name' => (string) ($user['brand_name'] ?? ($erpContext['brand_name'] ?? '')),
            'brand_code' => (string) ($user['brand_code'] ?? ($erpContext['brand_code'] ?? '')),
            'erp_brand_name' => (string) ($erpContext['brand_name'] ?? ''),
            'erp_brand_code' => (string) ($erpContext['brand_code'] ?? ''),
            'erp_branch_name' => (string) ($erpContext['branch_name'] ?? ''),
            'erp_branch_code' => (string) ($erpContext['branch_code'] ?? ''),
            'accessible_brands' => is_array($erpContext['accessible_brands'] ?? null) ? $erpContext['accessible_brands'] : array(),
            'brand_logo_path' => (string) ($visualContext['brand_logo_path'] ?? ''),
            'profile_photo_path' => (string) ($visualContext['profile_photo_path'] ?? ''),
            'profile_photo_url' => (string) ($visualContext['profile_photo_path'] ?? ''),
            'theme_mode' => (string) ($visualContext['theme_mode'] ?? 'light'),
            'display_name' => (string) ($user['display_name'] ?? (($erpContext['erp_user']['display_name'] ?? '') ?: $bridgeName)),
            'email' => (string) (($user['external_email'] ?? '') ?: (($user['work_email'] ?? '') ?: (($erpContext['erp_user']['email'] ?? '') ?: $bridgeEmail))),
            'user_type' => (string) ($user['user_type'] ?? ''),
            'can_login' => $canLogin ? 1 : 0,
            'hrms_can_login' => $hrmsCanLogin ? 1 : 0,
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
     * Brand logo is stored in hrms_brand_settings.logo_path.
     * User photo is stored in hrms_user_settings.profile_photo_path.
     *
     * The method returns an empty string when the DB path points to a missing
     * file, so the UI can fall back to initials instead of rendering broken 404 images.
     */
    protected function loadHrmsVisualContext(int $brandId, int $hrmsUserId): array
    {
        $data = array(
            'brand_logo_path' => '',
            'profile_photo_path' => '',
            'theme_mode' => 'light',
        );

        if ($brandId <= 0) {
            return $data;
        }

        try {
            $db = \Config\HRMS_Database::ci();

            if ($db->tableExists('hrms_brand_settings')) {
                $brandSettings = $db->table('hrms_brand_settings')
                    ->where('brand_id', $brandId)
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();

                if (is_array($brandSettings)) {
                    $brandLogoPath = $this->normalizeHrmsPublicPath((string) ($brandSettings['logo_path'] ?? ''));
                    if ($this->hrmsPublicPathExists($brandLogoPath)) {
                        $data['brand_logo_path'] = $brandLogoPath;
                    }

                    $themeMode = trim((string) ($brandSettings['theme_mode'] ?? 'light'));
                    if ($themeMode !== '') {
                        $data['theme_mode'] = $themeMode;
                    }
                }
            }

            if ($hrmsUserId > 0 && $db->tableExists('hrms_user_settings')) {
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

    protected function getHrmsUserId(): int
    {
        $context = $this->getHrmsContext();
        return (int) ($context['hrms_user_id'] ?? 0);
    }

    protected function getHrmsBrandId(): int
    {
        $context = $this->getHrmsContext();
        return (int) ($context['brand_id'] ?? 0);
    }

    protected function getHrmsBranchId(): ?int
    {
        $context = $this->getHrmsContext();
        return !empty($context['branch_id']) ? (int) $context['branch_id'] : null;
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
    protected function applyHrmsUserPermissionOverrides(array $permissions, int $hrmsUserId, int $brandId): array
    {
        $permissionSet = array();
        foreach ($permissions as $permissionKey) {
            $permissionKey = trim((string) $permissionKey);
            if ($permissionKey !== '') {
                $permissionSet[$permissionKey] = true;
            }
        }

        if ($hrmsUserId <= 0 || $brandId <= 0) {
            return array_values(array_keys($permissionSet));
        }

        $deniedViewKeys = array();

        try {
            $db = HRMS_Database::ci();
            $rows = $db->table('hrms_user_permission_overrides upo')
                ->select('p.permission_key, upo.allowed')
                ->join('hrms_permissions p', 'p.id = upo.permission_id', 'inner')
                ->where('upo.brand_id', $brandId)
                ->where('upo.user_id', $hrmsUserId)
                ->where('p.status', 'active')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $permissionKey = trim((string) ($row['permission_key'] ?? ''));
                if ($permissionKey === '') {
                    continue;
                }

                if ((int) ($row['allowed'] ?? 0) === 1) {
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

    protected function isHrmsBrandAdminContext(array $context): bool
    {
        if (in_array('*', $this->getHrmsPermissions(), true)) {
            return true;
        }

        $userType = strtolower(trim((string) ($context['user_type'] ?? '')));
        if (in_array($userType, array('brand_admin', 'admin', 'system', 'super_admin'), true)) {
            return true;
        }

        $roleKeys = array();
        if (isset($context['role_keys']) && is_array($context['role_keys'])) {
            foreach ($context['role_keys'] as $roleKey) {
                $roleKey = strtolower(trim((string) $roleKey));
                if ($roleKey !== '') {
                    $roleKeys[] = $roleKey;
                }
            }
        }

        $roleKey = strtolower(trim((string) ($context['role_key'] ?? '')));
        if ($roleKey !== '' && !in_array($roleKey, $roleKeys, true)) {
            $roleKeys[] = $roleKey;
        }

        foreach (array('admin', 'brand_admin', 'owner', 'super_admin', 'hrms_admin', 'erp_owner') as $adminRole) {
            if (in_array($adminRole, $roleKeys, true)) {
                return true;
            }
        }

        return false;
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

        return $this->hasHrmsPermission($moduleKey . '.' . $action);
    }

    protected function requireHrmsPermission(string $moduleKey, string $action = 'view')
    {
        if (!$this->canAccessHrmsModule($moduleKey, $action)) {
            // added this for role and permission //start
            if (isset($this->request) && $this->request->isAJAX()) {
                return $this->hrmsJsonError('Forbidden: your HRMS role does not have permission for this action.', 403);
            }
            // end

            return $this->response
                ->setStatusCode(403)
                ->setBody('Forbidden: your HRMS role does not have permission for this action.');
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
        $brandId = (int) ($context['brand_id'] ?? 0);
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
        ));

        $viewData = array(
            'login_user' => $loginUser,
            'hrms_context' => $context,
            'hrms_auth_query' => $authQuery,
            'hrms_user_id' => $context['hrms_user_id'] ?? 0,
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
            'designations' => 'employees/designations',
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
            'attendance-corrections' => 'attendance/corrections',
            'device-logs' => 'logs/device-logs',
            'sync-runs' => 'logs/sync-runs',
            'face-logs' => 'logs/face-logs',
            'activity-logs' => 'logs/activity-logs',
            'company-rules' => 'organization/company-rules',
            'attendance-settings' => 'attendance/settings',
            'attendance-rules' => 'organization/attendance-rules',
            'calendar-off-days' => 'organization/calendar-off-days',
            'payroll-overview' => 'payroll/overview',
            'salary-structure' => 'payroll/salary-structure',
            'process-payroll' => 'payroll/process-payroll',
            'payroll-review' => 'payroll/review',
            'payroll-records' => 'payroll/records',
            'recruitment-dashboard' => 'recruitment/dashboard',
            'recruitment-jobs' => 'recruitment/hiring/job-openings',
            'recruitment-candidates' => 'recruitment/candidate-pipeline',
            'recruitment-onboarding' => 'recruitment/onboarding',
            'exit-dashboard' => 'exit/dashboard',
            'exit-overview' => 'exit/dashboard',
            'exit-my-exit' => 'exit/dashboard',
            'exit-case-queues' => 'exit/dashboard',
            'exit-manager-queue' => 'exit/dashboard',
            'exit-case-inbox' => 'exit/dashboard',
            'exit-offboarding' => 'exit/dashboard',
            'exit-offboarding-workbench' => 'exit/dashboard',
            'exit-department-clearances' => 'exit/dashboard',
            'exit-settlement-documents' => 'exit/dashboard',
            'exit-insights' => 'exit/dashboard',
            'exit-setup' => 'exit/dashboard',
            'exit-settings' => 'exit/dashboard',
            'exit-audit-log' => 'exit/dashboard',
            'exit-case-overview' => 'exit/dashboard',
            'exit-case-decision' => 'exit/dashboard',
            'exit-case-notice' => 'exit/dashboard',
            'exit-case-handover' => 'exit/dashboard',
            'exit-case-clearance' => 'exit/dashboard',
            'exit-case-settlement' => 'exit/dashboard',
            'exit-case-documents' => 'exit/dashboard',
            'exit-case-interview' => 'exit/dashboard',
            'exit-case-closure' => 'exit/dashboard',
            'exit-case-timeline' => 'exit/dashboard',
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

    protected function hrmsJsonError(string $message = 'Something went wrong', int $statusCode = 400, array $data = [])
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON(array(
                'success' => false,
                'message' => $message,
                'data' => $data,
            ));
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

    protected function hrmsHtmlException(string $message, \Throwable $e, int $statusCode = 500)
    {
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

    private function hrmsAccessDeniedPage(array $context)
    {
        $externalUserId = (int) ($context['external_user_id'] ?? $this->getMainWebsiteUserId());
        $message = 'HRMS access denied. Main website user_id ' . $externalUserId . ' is not mapped to an active HRMS user with can_login = 1.';

        return $this->response
            ->setStatusCode(403)
            ->setBody(
                "<section style='max-width:760px;margin:48px auto;padding:24px;border:1px solid #fecaca;border-radius:18px;background:#fff7f7;color:#7f1d1d;font-family:system-ui,-apple-system,Segoe UI,sans-serif;'>" .
                '<h2 style="margin:0 0 10px;font-size:22px;">HRMS access denied</h2>' .
                '<p style="margin:0 0 12px;line-height:1.6;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>' .
                '<code style="display:block;background:#fff;padding:12px;border-radius:12px;color:#991b1b;">Expected DB match: hrms_users.external_user_id = ' . $externalUserId . '</code>' .
                '</section>'
            );
    }

    private function canUseHrmsUrlLoginBridge(int $requestUserId, int $currentLoginUserId): bool
    {
        if (!$this->hrmsAllowUrlLoginBridge || $requestUserId <= 0) {
            return false;
        }

        // A launch URL may repeat the authenticated id, but it can never switch it.
        if ($currentLoginUserId > 0) {
            return $requestUserId === $currentLoginUserId;
        }

        return $this->hrmsAllowLocalDevelopmentUrlBridge
            && $this->isHrmsDevelopmentRuntime()
            && $this->isLoopbackRequest();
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

    private function hrmsSession()
    {
        return \Config\Services::session();
    }
}
