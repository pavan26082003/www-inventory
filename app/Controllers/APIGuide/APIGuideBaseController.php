<?php

namespace App\Controllers\APIGuide;

use App\Models\APIGuide\APIGuideUserPreferenceModel;
use App\Services\APIGuide\APIGuideAccessService;
use App\Services\APIGuide\APIGuideCatalogService;
use App\Services\APIGuide\APIGuideAuditService;
use App\Services\APIGuide\APIGuideSoftwareHierarchy;
use App\Services\APIGuide\APIGuideNotificationService;
use App\Services\APIGuide\APIGuideThemeColor;
use App\Services\APIGuide\APIGuideVisibleDescription;

/**
 * API Guide base controller.
 *
 * Architecture:
 * - Security_Controller session is authoritative
 * - API Guide DB stores local API Guide profile/role + catalogue/documentation
 * - ERP DB is read-only context for existing company/subscription visibility
 * - Supported API Guide audiences: Customer, Developer, Admin
 * - Users/common platform APIs remain visible to those audiences
 *
 * PHP 7.4.33 compatible.
 */
if (!class_exists(__NAMESPACE__ . '\\APIGuideBaseParent', false)) {
    if (class_exists('\\App\\Controllers\\Security_Controller')) {
        class APIGuideBaseParent extends \App\Controllers\Security_Controller
        {
        }
    } else {
        class APIGuideBaseParent extends \CodeIgniter\Controller
        {
            protected $helpers = array('url');
        }
    }
}

class APIGuideBaseController extends APIGuideBaseParent
{
    protected $helpers = array('url');

    protected $agContext = null;
    protected $accessService;
    protected $catalogService;
    protected $auditService;

    public function __construct()
    {
        $teamUserId = 0;
        $erpSessionUserId = 0;

        try {
            $session = \Config\Services::session();
            $teamUserId = (int) $session->get('ag_team_user_id');
            $erpSessionUserId = (int) $session->get('user_id');
        } catch (\Throwable $e) {
            $teamUserId = 0;
            $erpSessionUserId = 0;
        }

        $parent = get_parent_class($this);

        if ($parent && method_exists($parent, '__construct')) {
            if ($teamUserId > 0 && $erpSessionUserId <= 0) {
                parent::__construct(false);
            } else {
                parent::__construct();
            }
        }

        $this->accessService = new APIGuideAccessService();
        $this->catalogService = new APIGuideCatalogService();
        $this->auditService = new APIGuideAuditService();
    }

    protected function getAPIGuideContext()
    {
        if (is_array($this->agContext)) {
            return $this->agContext;
        }

        $loginUser = isset($this->login_user)
            ? $this->login_user
            : null;

        $userId = 0;
        $email = '';

        if ($loginUser && !empty($loginUser->id)) {
            $userId = (int) $loginUser->id;

            foreach (
                array('email', 'work_email', 'external_email')
                as $field
            ) {
                if (!empty($loginUser->{$field})) {
                    $email = trim((string) $loginUser->{$field});
                    break;
                }
            }
        }

        $session = \Config\Services::session();

        // Request brand wins over a previous API Guide company. Applist launch
        // fills an empty request. The saved session brand is only a last resort.
        $brandHintId = $this->apiGuideScopeFromRequest(array('erp_brand_id', 'brand_id', 'company_id'));
        $branchHintId = $this->apiGuideScopeFromRequest(array('branch_id', 'erp_branch_id', 'factor_branch_id'));
        $explicitBrand = $brandHintId !== '';
        if ($userId > 0) {
            try {
                $launch = (new \App\Services\Factor\FactorModuleLaunchService())->fill(
                    $userId,
                    array('api_guide'),
                    $brandHintId,
                    $branchHintId
                );
                if ($brandHintId === '' && !empty($launch['brand_id'])) {
                    $brandHintId = strtoupper(trim((string) $launch['brand_id']));
                    $explicitBrand = !empty($launch['from_launch']);
                }
                if ($branchHintId === '' && !empty($launch['branch_id'])) {
                    $branchHintId = trim((string) $launch['branch_id']);
                }
            } catch (\Throwable $e) {
                // Keep request or session hints.
            }
        }
        if ($brandHintId === '') {
            $brandHintId = trim((string) ($session->get('ag_brand_id') ?: ''));
            $explicitBrand = false;
        }
        if ($branchHintId === '') {
            $branchHintId = trim((string) ($session->get('ag_branch_id') ?: ''));
        }
        // Old API Guide sessions stored numeric ERP surrogate IDs (usually 1).
        // They are not canonical Factor brand/branch identifiers.
        if ($brandHintId !== '' && ctype_digit($brandHintId)) {
            $brandHintId = '';
            $explicitBrand = false;
        }
        if ($branchHintId !== '' && (ctype_digit($branchHintId)
            || strcasecmp($branchHintId, 'All branches') === 0
            || strcasecmp($branchHintId, 'all') === 0
            || strcasecmp($branchHintId, 'all_branches') === 0)) {
            $branchHintId = '';
        }

        $loginProfile = array();

        if ($loginUser) {
            foreach (
                array(
                    'first_name',
                    'last_name',
                    'display_name',
                    'email',
                    'work_email',
                    'external_email',
                    'mobile',
                    'phone',
                    'profile_photo_path',
                    'brand_id',
                    'branch_id',
                    'brand_name',
                    'brand_code',
                ) as $field
            ) {
                if (isset($loginUser->{$field})) {
                    $loginProfile[$field] = $loginUser->{$field};
                }
            }

            if (empty($loginProfile['email'])) {
                foreach (array('work_email', 'external_email') as $emailField) {
                    if (!empty($loginProfile[$emailField])) {
                        $loginProfile['email'] = $loginProfile[$emailField];
                        break;
                    }
                }
            }
        }

        $teamUserId = (int) $session->get('ag_team_user_id');

        if ($userId > 0 && $teamUserId > 0) {
            $session->remove('ag_team_user_id');
            $teamUserId = 0;
        }

        if ($userId <= 0 && $teamUserId > 0) {
            $this->agContext = $this->accessService->buildTeamMemberContext($teamUserId);

            if (empty($this->agContext['authenticated'])) {
                $session->remove('ag_team_user_id');
            }

            return $this->agContext;
        }

        $this->agContext = $this->accessService->buildContext(
            $userId,
            $email,
            $brandHintId,
            $branchHintId,
            $loginProfile,
            $explicitBrand
        );

        if (!empty($this->agContext['can_access_api_guide'])) {
            $session->set(
                'ag_brand_id',
                (string) ($this->agContext['brand_id'] ?? '')
            );
            $session->set(
                'ag_branch_id',
                (string) ($this->agContext['branch_id'] ?? '')
            );
        }

        return $this->agContext;
    }

    /**
     * Return the authenticated user's real API Guide access type.
     *
     * The standalone "User" dashboard/access mode has been removed.
     * Users/common platform APIs are still catalogue content and remain
     * available to Customer, Developer and Admin audiences.
     */
    protected function getRealAPIGuideAccessType(array $context)
    {
        $type = strtolower(
            trim(
                (string) (
                    $context['api_guide_access_type']
                    ?? ''
                )
            )
        );

        if (
            in_array(
                $type,
                array('customer', 'developer', 'admin'),
                true
            )
        ) {
            return $type;
        }

        return '';
    }

    /**
     * First non-empty request value for an Applist or module brand/branch hint.
     *
     * @param array $keys
     * @return string
     */
    protected function apiGuideScopeFromRequest(array $keys)
    {
        foreach ($keys as $key) {
            $value = '';
            if (isset($this->request)) {
                $value = trim((string) $this->request->getGet($key));
                if ($value === '') {
                    $value = trim((string) $this->request->getPost($key));
                }
            }
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /**
     * Customer Owner / Customer Developer documentation audience.
     * Admin and Developer catalogue review keep verification metadata.
     *
     * @param array|null $context
     * @return bool
     */
    protected function isCustomerDocumentationAudience(array $context = null)
    {
        if ($context === null) {
            $context = $this->getAPIGuideContext();
        }

        return $this->getRealAPIGuideAccessType($context) === 'customer';
    }

    /**
     * Strip internal verification / ZIP-import notes for customer docs only.
     *
     * @param array $endpoint
     * @return array
     */
    protected function presentCustomerEndpointDocumentation(array $endpoint)
    {
        if (!$this->isCustomerDocumentationAudience()) {
            return $endpoint;
        }

        return (new APIGuideVisibleDescription())->applyCustomerFacingEndpoint($endpoint);
    }

    /**
     * @param array $module
     * @return array
     */
    protected function presentCustomerModuleDocumentation(array $module)
    {
        if (!$this->isCustomerDocumentationAudience()) {
            return $module;
        }

        return (new APIGuideVisibleDescription())->applyCustomerFacingModule($module);
    }

    /**
     * The visible dashboard is the logged-in user's real role.
     * A query or saved preview cannot switch it.
     */
    protected function getAPIGuideViewMode(array $context)
    {
        $session = \Config\Services::session();
        $session->remove('ag_preview_mode');

        /*
         * The dashboard follows the logged-in user.
         * Preview As cannot switch Customer, Developer, or Admin.
         */
        return $this->getRealAPIGuideAccessType($context);
    }

    /**
     * Build a display-only access context.
     *
     * Real backend authorization continues to use getAPIGuideContext().
     * Customer preview hides management controls without changing real
     * Developer/Admin permissions.
     */
    protected function getAPIGuideDisplayContext()
    {
        $realContext = $this->getAPIGuideContext();
        $displayContext = $realContext;

        $realType = $this->getRealAPIGuideAccessType($realContext);
        $viewMode = $this->getAPIGuideViewMode($realContext);

        // Normal UI must reflect the logged-in user's effective per-user
        // permissions. Only Admin Preview uses the selected role defaults.
        if ($viewMode === $realType) {
            $viewPermissions = isset($realContext['permissions']) && is_array($realContext['permissions'])
                ? $realContext['permissions']
                : $this->accessService->permissionsForRole($realType);
        } else {
            $viewPermissions = $this->accessService->permissionsForRole($viewMode);
        }

        $displayContext['real_access_type'] = $realType;
        $displayContext['view_access_type'] = $viewMode;
        $displayContext['is_preview_mode'] = ($viewMode !== $realType);
        $displayContext['permissions'] = $viewPermissions;
        $displayContext['can_manage_api_guide'] = !empty($viewPermissions['manage_catalogue']);
        $displayContext['is_api_guide_editor'] = !empty($viewPermissions['manage_catalogue']);

        return $displayContext;
    }

    protected function requirePortalAccess()
    {
        $context = $this->getAPIGuideContext();

        if (empty($context['authenticated'])) {
            return redirect()->to(
                site_url(
                    'signin?redirect=' .
                    rawurlencode('/index.php/api-guide')
                )
            );
        }

        if (empty($context['can_access_api_guide'])) {
            $message = trim((string) ($context['message'] ?? ''));
            if ($message === '' || $message === 'OK') {
                $message = 'Your E-Factor account is not authorized to access the API Guide.';
            }

            return $this->renderAccessDenied(
                'API Guide access denied',
                $message
            );
        }

        $realType = $this->getRealAPIGuideAccessType($context);

        if (
            !in_array(
                $realType,
                array('customer', 'developer', 'admin'),
                true
            )
        ) {
            return $this->renderAccessDenied(
                'API Guide access denied',
                'API Guide access is available only to Customer, Developer or Admin accounts.'
            );
        }

        return true;
    }

    protected function requireAPIGuidePermission($permission, $title, $message)
    {
        $portal = $this->requirePortalAccess();

        if ($portal !== true) {
            return $portal;
        }

        $context = $this->getAPIGuideContext();

        if (!$this->accessService->can($context, $permission)) {
            return $this->renderAccessDenied(
                $title,
                $message,
                'Required API Guide permission: ' . (string) $permission
            );
        }

        return true;
    }

    /** Developer/Admin catalogue maintenance. */
    protected function requireEditorAccess()
    {
        return $this->requireAPIGuidePermission(
            'manage_catalogue',
            'API Guide editing access denied',
            'Only API Guide developers or administrators can maintain the catalogue.'
        );
    }

    /** Developer/Admin history access. */
    protected function requireManagerAccess()
    {
        return $this->requireAPIGuidePermission(
            'view_history',
            'API Guide history access denied',
            'Only API Guide developers or administrators can view organization-wide history.'
        );
    }

    /**
     * Real logged-in Admin only. Preview As cannot satisfy this.
     *
     * @return mixed
     */
    protected function requireRealAdmin()
    {
        $portal = $this->requirePortalAccess();

        if ($portal !== true) {
            return $portal;
        }

        $context = $this->getAPIGuideContext();

        if ($this->getRealAPIGuideAccessType($context) !== 'admin') {
            return $this->renderAccessDenied(
                'API Guide administrator access denied',
                'Notifications are available only to an API Guide administrator.'
            );
        }

        return true;
    }

    /** Admin-only destructive/administrative actions. */
    protected function requireAdminAccess($permission = 'manage_roles_permissions')
    {
        return $this->requireAPIGuidePermission(
            $permission,
            'API Guide administrator access denied',
            'This action is available only to the API Guide administrator.'
        );
    }

    /**
     * Permission + Manage Catalogue software scope for one ag_modules.id.
     *
     * @param string $permission
     * @param int    $moduleId
     * @param string $title
     * @param string $message
     * @return mixed true|Response
     */
    protected function requireSoftwareManagePermission(
        $permission,
        $moduleId,
        $title,
        $message
    ) {
        $access = $this->requireAPIGuidePermission($permission, $title, $message);

        if ($access !== true) {
            return $access;
        }

        $context = $this->getAPIGuideContext();

        if (!$this->accessService->canManageSoftware($context, (int) $moduleId)) {
            return $this->renderAccessDenied(
                $title,
                'You do not have Manage Catalogue access for this software.'
            );
        }

        return true;
    }

    protected function softwareHierarchy()
    {
        return new APIGuideSoftwareHierarchy();
    }

    protected function getVisibleModules()
    {
        $modules = $this->catalogService->allModules();

        $modules = $this->accessService->filterVisibleModules(
            $this->getAPIGuideDisplayContext(),
            $modules
        );

        $modules = $this->catalogService->attachEndpointCounts($modules);
        $modules = $this->softwareHierarchy()->decorateModules($modules);
        $displayContext = $this->getAPIGuideDisplayContext();
        $role = strtolower(trim((string) ($displayContext['api_guide_access_type'] ?? '')));
        if ($role !== 'customer' || empty($displayContext['entitlement_discovery_complete'])) {
            return $modules;
        }

        $seen = array();
        foreach ($modules as $module) {
            if (!is_array($module)) {
                continue;
            }
            foreach (array('software_key', 'slug', 'access_module_key') as $field) {
                $key = strtolower(trim((string) ($module[$field] ?? '')));
                if ($key !== '') {
                    $seen[$key] = true;
                }
            }
        }
        foreach ((array) ($displayContext['live_entitlements'] ?? array()) as $live) {
            if (!is_array($live)) {
                continue;
            }
            $key = strtolower(trim((string) ($live['module_key'] ?? '')));
            if ($key === '' || isset($seen[$key])) {
                continue;
            }
            $name = trim((string) ($live['module_name'] ?? ''));
            $modules[] = array(
                'id' => 0,
                'slug' => '',
                'name' => $name !== '' ? $name : $key,
                'software_key' => $key,
                'software_name' => $name !== '' ? $name : $key,
                'endpoint_count' => 0,
                'documentation_state' => 'empty',
                'is_platform' => 0,
                'href' => '',
            );
            $seen[$key] = true;
        }

        return $modules;
    }

    protected function findVisibleModule($slug)
    {
        $slug = strtolower(trim((string) $slug));
        $module = $this->catalogService->module($slug);

        if (empty($module)) {
            return array();
        }

        $displayContext = $this->getAPIGuideDisplayContext();

        if (
            !$this->accessService->canAccessCatalogModule(
                $displayContext,
                $module
            )
        ) {
            return $this->softwareHierarchy()->decorateModule(
                array('_denied' => true) + $module
            );
        }

        if (isset($module['endpoints']) && is_array($module['endpoints'])) {
            $module['endpoints'] =
                $this->accessService->filterVisibleEndpoints(
                    $displayContext,
                    $module['endpoints']
                );
        }

        $module = $this->softwareHierarchy()->decorateModule($module);

        return $this->presentCustomerModuleDocumentation($module);
    }

    protected function canViewEndpoint(array $endpoint)
    {
        return $this->accessService->canAccessCatalogEndpoint(
            $this->getAPIGuideDisplayContext(),
            $endpoint
        );
    }

    protected function baseViewData(array $extra)
    {
        $context = $this->getAPIGuideContext();
        $displayContext = $this->getAPIGuideDisplayContext();

        $realAccessType = $this->getRealAPIGuideAccessType($context);

        /*
         * Catalogue records are loaded by CatalogApiController.
         * The page shell must not query modules while rendering.
         */
        $platformModules = array();
        $erpModules = array();
        $erpSoftwareGroups = array();

        $adminNotifications = array();
        $adminNotificationUnread = 0;

        if ($realAccessType === 'admin') {
            $notificationSummary = (new APIGuideNotificationService())->summary($context);
            $adminNotifications = isset($notificationSummary['items']) && is_array($notificationSummary['items'])
                ? $notificationSummary['items']
                : array();
            $adminNotificationUnread = (int) ($notificationSummary['unread'] ?? 0);
        }

        $themeColor = '';
        $themeTokens = array();
        $themeUserId = (int) ($context['api_guide_user_id'] ?? 0);

        if ($themeUserId > 0) {
            try {
                $storedTheme = (new APIGuideUserPreferenceModel())->getValue(
                    $themeUserId,
                    APIGuideThemeColor::PREFERENCE_KEY
                );
                $themeColor = APIGuideThemeColor::normalize($storedTheme);
                if ($themeColor !== '') {
                    $themeTokens = APIGuideThemeColor::tokens($themeColor);
                }
            } catch (\Throwable $e) {
                $themeColor = '';
                $themeTokens = array();
            }
        }

        $base = array(
            'agContext' => $context,
            'profileName' =>
                (string) ($context['display_name'] ?? 'Profile'),
            'profileEmail' =>
                (string) ($context['email'] ?? ''),
            'profileCompany' =>
                (string) ($context['brand_name'] ?? ''),
            'profilePhotoPath' =>
                (string) ($context['profile_photo_path'] ?? ''),
            'canManageAPIGuide' =>
                !empty($displayContext['can_manage_api_guide']),
            'realCanManageAPIGuide' =>
                !empty($context['can_manage_api_guide']),
            'canAdministerAPIGuide' =>
                $this->accessService->can($displayContext, 'manage_roles_permissions'),
            'realCanAdministerAPIGuide' =>
                $this->accessService->can($context, 'manage_roles_permissions'),
            'canUseAPIGuidePreview' =>
                $this->accessService->can($displayContext, 'use_preview'),
            'canUseAPIGuideTester' =>
                !empty($displayContext['authenticated'])
                && !empty($displayContext['can_access_api_guide']),
            'canViewAPIGuideHistory' =>
                $this->accessService->can($displayContext, 'view_history'),
            // Add Software ZIP (ag_modules) — add_software (+ legacy add_module fallback).
            'canAddAPIGuideModule' =>
                $this->accessService->canCreateSoftware($displayContext),
            'canAddAPIGuideSoftware' =>
                $this->accessService->canCreateSoftware($displayContext),
            'canDeleteAPIGuideSoftware' =>
                $this->accessService->canDeleteSoftware($displayContext),
            // Add Module ZIP / groups under assigned/managed software.
            'canAddAPIGuideGroup' =>
                $this->accessService->can($displayContext, 'manage_catalogue'),
            'canAddAPIGuideModuleZip' =>
                $this->accessService->can($displayContext, 'add_module'),
            'canEditAPIGuideModule' =>
                $this->accessService->can($displayContext, 'edit_module'),
            'canAddAPIGuideAPI' =>
                $this->accessService->can($displayContext, 'add_api'),
            // Edit API reuses add_api (no new permission key).
            'canEditAPIGuideAPI' =>
                $this->accessService->can($displayContext, 'add_api'),
            'canImportAPIGuideAPI' =>
                $this->accessService->can($displayContext, 'import_api'),
            'canArchiveAPIGuideAPI' =>
                $this->accessService->can($displayContext, 'archive_api'),
            'canArchiveAPIGuideModule' =>
                $this->accessService->can($displayContext, 'archive_module'),
            'canRestoreAPIGuideModule' =>
                $this->accessService->can($displayContext, 'restore_module'),
            'canDeleteAPIGuideAPI' =>
                $this->accessService->can($displayContext, 'delete_api'),
            'canDeleteAPIGuideModule' =>
                $this->accessService->can($displayContext, 'delete_module'),
            'developerCatalogueScope' =>
                (string) ($displayContext['developer_catalogue_scope'] ?? ''),
            'developerModuleIds' =>
                isset($displayContext['developer_module_ids']) && is_array($displayContext['developer_module_ids'])
                    ? $displayContext['developer_module_ids']
                    : array(),
            'apiGuideUser' =>
                isset($context['api_guide_user']) && is_array($context['api_guide_user'])
                    ? $context['api_guide_user']
                    : array(),
            'profileRealAccessType' => ucfirst($realAccessType),
            'profileAccessType' => ucfirst($realAccessType),
            'isErpOwner' => !empty($context['is_erp_owner']),
            'isCustomerTeamMember' => !empty($context['is_customer_team_member']),
            'canAddAPIGuideTeamUser' => $this->accessService->canManageCustomerTeam($context),
            'canManageAdminTeam' => $this->accessService->canManageAdminTeam($context),
            'isAPIGuidePreview' => false,
            'platformModules' => $platformModules,
            'erpModules' => $erpModules,
            'erpSoftwareGroups' => $erpSoftwareGroups,
            'catalogShellUrl' => site_url('api-guide/api/catalog/shell'),
            'pageType' => 'home',
            'activeDoc' => '',
            'selectedModule' => array(),
            'selectedEndpoint' => array(),
            'historyRows' => array(),
            'pageTitle' => 'E-Factor API Guide',
            'showAdminNotifications' => $realAccessType === 'admin',
            'adminNotifications' => $adminNotifications,
            'adminNotificationUnread' => $adminNotificationUnread,
            'agThemeColor' => $themeColor,
            'agThemeTokens' => $themeTokens,
            'agThemePresets' => APIGuideThemeColor::presets(),
            'agThemeDefault' => APIGuideThemeColor::DEFAULT_ACCENT,
        );

        return array_merge($base, $extra);
    }

    protected function recordAudit($action, array $details)
    {
        return $this->auditService->record(
            $this->getAPIGuideContext(),
            $action,
            $details
        );
    }

    protected function renderAccessDenied($title, $message, $detail = '')
    {
        $data = array(
            'deniedTitle' => (string) $title,
            'deniedMessage' => (string) $message,
            'deniedDetail' => (string) $detail,
            'backUrl' => site_url(''),
        );

        return $this->response
            ->setStatusCode(403)
            ->setBody(
                view(
                    'APIGuide/access-denied-standalone',
                    $data
                )
            );
    }

    protected function renderNotFound($message)
    {
        $data = $this->baseViewData(array(
            'pageType' => 'not-found',
            'pageTitle' => 'Not Found',
            'notFoundMessage' => $message,
        ));

        return $this->response
            ->setStatusCode(404)
            ->setBody(view('APIGuide/index', $data));
    }

    /**
     * Documentation is outside the caller's current API Guide assignment.
     * Portal entry is already allowed, so the API Guide shell stays available.
     *
     * @return \CodeIgniter\HTTP\Response
     */
    protected function renderDocumentationDenied()
    {
        $data = $this->baseViewData(array(
            'pageType' => 'access-denied',
            'pageTitle' => 'API not included',
            'deniedTitle' => 'API not included',
            'deniedMessage' => \App\Services\APIGuide\APIGuideAccessService::DOCUMENTATION_DENIED_MESSAGE,
        ));

        return $this->response
            ->setStatusCode(403)
            ->setBody(view('APIGuide/index', $data));
    }
}
