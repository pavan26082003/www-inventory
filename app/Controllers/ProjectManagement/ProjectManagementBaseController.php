<?php

namespace App\Controllers\ProjectManagement;

use App\Models\ERP\ERPBaseModel;

/**
 * Project Management base controller.
 *
 * HRMS-aligned access pattern:
 * - active main ERP/Security_Controller session is authoritative
 * - URL bridge is accepted only when it matches the authenticated ERP user,
 *   or during local development loopback
 * - brand/branch hints are validated against Factor organization reads
 * - module access is resolved via FactorAuthorizationService (project_management)
 * - all shell/page/API calls share the same PMS context
 *
 * PMS scope is project-related work only. No HRMS appraisal, employee
 * performance evidence, or all-module work tracking is included.
 *
 * PHP 7.4 compatible.
 */
if (!class_exists(__NAMESPACE__ . '\\ProjectManagementBaseParent', false)) {
    if (class_exists('\\App\\Controllers\\Security_Controller')) {
        class ProjectManagementBaseParent extends \App\Controllers\Security_Controller
        {
        }
    } else {
        class ProjectManagementBaseParent extends \CodeIgniter\Controller
        {
            protected $helpers = array('url');
        }
    }
}

class ProjectManagementBaseController extends ProjectManagementBaseParent
{
    protected $helpers = array('url');

    protected string $pmModuleKey = 'project_management';
    protected string $pmViewFolder = 'ProjectManagement';
    protected string $pmPagesFolder = 'ProjectManagement/pages';
    protected string $pmDefaultPage = 'dashboard';

    protected bool $pmAllowUrlLoginBridge = true;
    protected bool $pmAllowLocalDevelopmentUrlBridge = true;
    protected bool $pmRequireErpAccess = true;

    protected ?array $pmContext = null;

    protected array $pmPages = array(
        'dashboard' => array('label' => 'Dashboard', 'icon' => 'layout-dashboard', 'permission' => array('project_management.dashboard.view', 'project_management.access')),
        'projects' => array('label' => 'Projects', 'icon' => 'folder-kanban', 'permission' => array('project_management.projects.view')),
        'people' => array('label' => 'People / Users', 'icon' => 'users-round', 'permission' => array('project_management.people.view')),
        'teams' => array('label' => 'Teams', 'icon' => 'users', 'permission' => array('project_management.teams.view')),
        'messages' => array('label' => 'Messages', 'icon' => 'messages-square', 'permission' => array('project_management.access')),
        'inbox' => array('label' => 'Inbox', 'icon' => 'inbox', 'permission' => array('project_management.notifications.view')),
        'search' => array('label' => 'Search', 'icon' => 'search', 'permission' => array('project_management.access')),
        'planning' => array('label' => 'Planning Overview', 'icon' => 'calendar-range', 'permission' => array('project_management.dashboard.view', 'project_management.access')),
        'calendar' => array('label' => 'Calendar', 'icon' => 'calendar-range', 'permission' => array('project_management.projects.view', 'project_management.work_items.view', 'project_management.milestones.view', 'project_management.meetings.view', 'project_management.agile.view', 'project_management.releases.view')),
        'timeline' => array('label' => 'Timeline', 'icon' => 'gantt-chart-square', 'wide' => true, 'permission' => array('project_management.projects.view', 'project_management.work_items.view', 'project_management.milestones.view', 'project_management.agile.view', 'project_management.releases.view')),
        'my-project-work' => array('label' => 'My Project Work', 'icon' => 'check-check', 'permission' => array('project_management.work_items.view')),
        'work-items' => array('label' => 'Work Items', 'icon' => 'list-checks', 'permission' => array('project_management.work_items.view')),
        'board' => array('label' => 'Board', 'icon' => 'columns-3', 'wide' => true, 'permission' => array('project_management.board.view', 'project_management.work_items.view')),
        'milestones' => array('label' => 'Milestones', 'icon' => 'flag', 'permission' => array('project_management.milestones.view')),
        'meetings' => array('label' => 'Meetings', 'icon' => 'calendar-days', 'permission' => array('project_management.meetings.view')),
        'timesheets' => array('label' => 'Timesheets', 'icon' => 'timer', 'permission' => array('project_management.timesheets.view')),
        'documents' => array('label' => 'Documents', 'icon' => 'files', 'permission' => array('project_management.documents.view')),
        'reports' => array('label' => 'Reports', 'icon' => 'bar-chart-3', 'permission' => array('project_management.reports.view')),
        'settings' => array('label' => 'Settings', 'icon' => 'settings', 'permission' => array('project_management.settings.view', 'project_management.settings.manage', 'project_management.access', 'erp.access')),
        'roles-permissions' => array('label' => 'Roles & Permissions', 'icon' => 'shield-check', 'permission' => array('project_management.roles.view', 'project_management.roles.manage')),
        'coming-soon' => array('label' => 'Coming Soon', 'icon' => 'sparkles', 'hidden' => true),
    );

    public function __construct()
    {
        $parent = get_parent_class($this);
        if ($parent && method_exists($parent, '__construct')) {
            parent::__construct();
        }
    }

    protected function getProjectManagementContext(): array
    {
        if (is_array($this->pmContext)) {
            return $this->pmContext;
        }

        $bridge = $this->getIncomingProjectManagementBridge();
        $bridgeSource = (string) ($bridge['source'] ?? 'none');
        $externalUserId = (int) ($bridge['external_user_id'] ?? 0);
        $bridgeName = (string) ($bridge['appusername'] ?? 'ERP User');
        $bridgeEmail = (string) ($bridge['external_email'] ?? '');
        $brandHintId = (int) ($bridge['brand_hint_id'] ?? 0);
        $branchHintId = (int) ($bridge['branch_hint_id'] ?? 0);

        $erpContext = array();
        try {
            $erpContext = $this->buildProjectManagementErpContext($externalUserId, $bridgeEmail, $brandHintId, $branchHintId);
            if (!empty($erpContext['erp_user_id'])) {
                $externalUserId = (int) $erpContext['erp_user_id'];
            }
        } catch (\Throwable $e) {
            log_message('error', 'PMS ERP context load failed: ' . $e->getMessage());
            $erpContext = array(
                'erp_enabled' => false,
                'erp_can_access' => false,
                'message' => $e->getMessage(),
                'main_user_id' => $externalUserId,
                'erp_user_id' => $externalUserId,
                'brand_id' => 0,
                'branch_id' => 0,
                'permissions' => array(),
                'roles' => array(),
                'accessible_brands' => array(),
            );
        }

        $erpUser = is_array($erpContext['erp_user'] ?? null) ? $erpContext['erp_user'] : array();
        $displayName = trim((string) ($erpUser['display_name'] ?? ''));
        if ($displayName === '') {
            $firstName = trim((string) ($erpUser['first_name'] ?? ''));
            $lastName = trim((string) ($erpUser['last_name'] ?? ''));
            $displayName = trim($firstName . ' ' . $lastName);
        }
        if ($displayName === '') {
            $displayName = $bridgeName !== '' ? $bridgeName : 'ERP User';
        }

        $email = trim((string) ($erpUser['email'] ?? ''));
        if ($email === '') {
            $email = trim((string) ($erpUser['external_email'] ?? ''));
        }
        if ($email === '') {
            $email = $bridgeEmail;
        }

        $roles = is_array($erpContext['roles'] ?? null) ? $erpContext['roles'] : array();
        $permissions = is_array($erpContext['permissions'] ?? null) ? array_values(array_unique($erpContext['permissions'])) : array();
        $roleKeys = array();
        $roleName = '';
        foreach ($roles as $role) {
            $roleKey = trim((string) ($role['role_key'] ?? ''));
            if ($roleKey !== '') {
                $roleKeys[] = $roleKey;
            }
            if ($roleName === '' && !empty($role['role_name'])) {
                $roleName = (string) $role['role_name'];
            }
        }
        if ($roleName === '') {
            $accessLevel = trim((string) ($erpContext['access_level'] ?? ''));
            $roleName = $accessLevel !== '' ? ucwords(str_replace('_', ' ', $accessLevel)) : 'Project User';
        }

        $canAccess = !empty($erpContext['erp_can_access']);
        if ($canAccess && !in_array('project_management.access', $permissions, true)) {
            $permissions[] = 'project_management.access';
        }

        // Match the established HRMS/ERP authority model: a brand-level ERP
        // Owner/Admin is the top-level administrator for enabled modules and
        // must not lose module pages simply because PMS-specific role rows have
        // not yet been seeded/assigned. Project-level roles still govern normal
        // PMS users; this bypass is only for the ERP administrative access tier.
        $erpAccessLevel = strtolower(trim((string) ($erpContext['access_level'] ?? '')));
        if ($canAccess && in_array($erpAccessLevel, array('owner', 'admin', 'administrator', 'full'), true)) {
            $permissions = array('*');
        }

        $permissions = array_values(array_unique($permissions));
        $canLogin = $externalUserId > 0 && (!$this->pmRequireErpAccess || $canAccess);

        $session = $this->pmSession();
        if ($canLogin && $bridgeSource === 'main_session') {
            $session->set('pm_external_user_id', $externalUserId);
            $session->set('pm_display_name', $displayName);
            $session->set('pm_external_email', $email);
            $session->set('pm_brand_id', (int) ($erpContext['brand_id'] ?? 0));
            $session->set('pm_branch_id', (int) ($erpContext['branch_id'] ?? 0));
        }

        $this->pmContext = array(
            'external_user_id' => $externalUserId,
            'main_user_id' => $externalUserId,
            'erp_user_id' => (int) ($erpContext['erp_user_id'] ?? $externalUserId),
            'user_id' => $externalUserId,
            'brand_id' => (int) ($erpContext['brand_id'] ?? 0),
            'branch_id' => (int) ($erpContext['branch_id'] ?? 0),
            'brand_name' => (string) ($erpContext['brand_name'] ?? ''),
            'brand_code' => (string) ($erpContext['brand_code'] ?? ''),
            'brand_logo_path' => (string) ($erpContext['brand_logo_path'] ?? ''),
            'profile_photo_path' => (string) ($erpContext['profile_photo_path'] ?? ''),
            'branch_name' => (string) ($erpContext['branch_name'] ?? ''),
            'branch_code' => (string) ($erpContext['branch_code'] ?? ''),
            'display_name' => $displayName,
            'email' => $email,
            'module_key' => $this->pmModuleKey,
            'role_key' => $roleKeys[0] ?? (string) ($erpContext['access_level'] ?? 'project_user'),
            'role_keys' => array_values(array_unique($roleKeys)),
            'role_name' => $roleName,
            'source' => (string) ($bridge['source'] ?? 'none'),
            'can_login' => $canLogin ? 1 : 0,
            'can_access' => $canAccess ? 1 : 0,
            'access_level' => (string) ($erpContext['access_level'] ?? ''),
            'module_access' => is_array($erpContext['module_access'] ?? null) ? $erpContext['module_access'] : array(),
            'roles' => $roles,
            'permissions' => $permissions,
            'accessible_brands' => is_array($erpContext['accessible_brands'] ?? null) ? $erpContext['accessible_brands'] : array(),
            'erp_context' => $erpContext,
            'message' => (string) ($erpContext['message'] ?? ''),
        );

        return $this->pmContext;
    }

    protected function getIncomingProjectManagementBridge(): array
    {
        $session = $this->pmSession();

        $currentLoginUserId = 0;
        $loginUser = $this->login_user ?? null;
        if ($loginUser && !empty($loginUser->id)) {
            $currentLoginUserId = (int) $loginUser->id;
        }

        $requestUserId = $this->positiveIntFromProjectManagementRequest(array('user_id', 'external_user_id', 'main_user_id', 'app_user_id'));
        $urlBridgeAccepted = $this->canUseProjectManagementUrlBridge($requestUserId, $currentLoginUserId);

        if ($requestUserId > 0 && !$urlBridgeAccepted) {
            log_message(
                'warning',
                'PMS ignored an untrusted URL user bridge. request_user_id=' . $requestUserId .
                ' authenticated_user_id=' . $currentLoginUserId
            );
        }

        $source = 'none';
        $externalUserId = 0;

        if ($currentLoginUserId > 0) {
            $externalUserId = $currentLoginUserId;
            $source = 'main_session';
        } elseif ($urlBridgeAccepted && $requestUserId > 0) {
            // Local development URL identity is intentionally request-scoped. Never
            // persist an unauthenticated bridge identity into the PMS session.
            $externalUserId = $requestUserId;
            $source = 'local_development_url';
        }

        if ($currentLoginUserId > 0) {
            $session->set('pm_external_user_id', $currentLoginUserId);
        } else {
            // No ERP login means no PMS identity hints may survive in session.
            // Local development bridging is carried on each request via authQuery.
            foreach (array('pm_external_user_id', 'pm_display_name', 'pm_external_email', 'pm_brand_id', 'pm_branch_id') as $sessionKey) {
                $session->remove($sessionKey);
            }
        }

        $appUsername = '';
        $email = '';
        if ($loginUser) {
            foreach (array('name', 'first_name', 'last_name', 'email') as $property) {
                if (!empty($loginUser->{$property})) {
                    $appUsername = trim((string) $loginUser->{$property});
                    break;
                }
            }
            foreach (array('email', 'work_email', 'external_email') as $property) {
                if (!empty($loginUser->{$property})) {
                    $email = trim((string) $loginUser->{$property});
                    break;
                }
            }
            if ($appUsername !== '') {
                $session->set('pm_display_name', $appUsername);
            }
            if ($email !== '') {
                $session->set('pm_external_email', $email);
            }
        } elseif ($urlBridgeAccepted) {
            // Request-scoped developer metadata; never persist it.
            $appUsername = $this->stringFromProjectManagementRequest(array('appuser', 'appusername', 'username', 'user_name', 'name'));
            $email = $this->stringFromProjectManagementRequest(array('email', 'user_email', 'external_email'));
        }

        if ($appUsername === '') {
            $appUsername = $currentLoginUserId > 0 ? (string) ($session->get('pm_display_name') ?: 'ERP User') : 'ERP User';
        }
        if ($email === '' && $currentLoginUserId > 0) {
            $email = (string) ($session->get('pm_external_email') ?: '');
        }

        $brandHintId = $this->positiveIntFromProjectManagementRequest(array('brand_id', 'company_id', 'erp_brand_id'));
        if ($brandHintId <= 0 && $currentLoginUserId > 0) {
            $brandHintId = (int) ($session->get('pm_brand_id') ?: 0);
        }

        $branchHintId = $this->positiveIntFromProjectManagementRequest(array('branch_id', 'erp_branch_id'));
        if ($branchHintId <= 0 && $currentLoginUserId > 0) {
            $branchHintId = (int) ($session->get('pm_branch_id') ?: 0);
        }

        return array(
            'external_user_id' => $externalUserId,
            'appusername' => $appUsername,
            'external_email' => $email,
            'brand_hint_id' => $brandHintId,
            'branch_hint_id' => $branchHintId,
            'source' => $source,
        );
    }

    protected function buildProjectManagementErpContext(int $externalUserId, string $email = '', int $brandHintId = 0, int $branchHintId = 0): array
    {
        $context = array(
            'erp_enabled' => false,
            'erp_can_access' => false,
            'message' => 'ERP Project Management context was not resolved.',
            'main_user_id' => $externalUserId,
            'erp_user_id' => 0,
            'erp_user' => array(),
            'brand_id' => 0,
            'branch_id' => 0,
            'brand_name' => '',
            'brand_code' => '',
            'brand_logo_path' => '',
            'profile_photo_path' => '',
            'branch_name' => '',
            'branch_code' => '',
            'module_key' => $this->pmModuleKey,
            'access_level' => '',
            'module_access' => array(),
            'roles' => array(),
            'permissions' => array(),
            'accessible_brands' => array(),
        );

        if (!class_exists('\\App\\Models\\ERP\\ERPBaseModel')) {
            $context['message'] = 'ERPBaseModel is not available. PMS must be opened through ERP access control.';
            return $context;
        }

        $erp = new ERPBaseModel();
        $factorAuth = new \App\Services\Factor\FactorAuthorizationService();

        if ($externalUserId <= 0 && trim($email) !== '') {
            $externalUserId = $this->resolveProjectManagementFactorUserIdByEmail(trim($email));
        }

        if ($externalUserId <= 0) {
            $context['message'] = 'Missing main website / ERP user id.';
            return $context;
        }

        $proof = (new \App\Services\ERP\ErpFactorIdentityVerifier())->verify($externalUserId);
        if (empty($proof['verified'])) {
            $context['erp_enabled'] = true;
            $context['main_user_id'] = $externalUserId;
            $context['message'] = 'Factor identity is not verified or inactive.';
            return $context;
        }

        $erpUser = $this->buildProjectManagementSyntheticErpUser($externalUserId, trim($email));

        $brandAccessRows = $erp->getUserBrandAccess($externalUserId);
        if (empty($brandAccessRows)) {
            $context['erp_enabled'] = true;
            $context['main_user_id'] = $externalUserId;
            $context['erp_user_id'] = $externalUserId;
            $context['erp_user'] = $erpUser;
            $context['message'] = 'ERP brand access is not active for this user.';
            return $context;
        }

        $selectedBrand = $brandAccessRows[0];
        $hintBrandKey = $brandHintId > 0 ? \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandHintId) : '';
        $hintBranchKey = $branchHintId > 0 ? \App\Services\ERP\FactorBranchId::normalize($branchHintId) : '';
        if ($hintBrandKey !== '') {
            foreach ($brandAccessRows as $row) {
                $rowBrandKey = \App\Services\ERP\CanonicalBrandId::grantBrandKey($row['brand_id'] ?? '');
                $rowBranchKey = \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? '');
                if ($rowBrandKey === $hintBrandKey && ($hintBranchKey === '' || $rowBranchKey === $hintBranchKey)) {
                    $selectedBrand = $row;
                    break;
                }
            }
        }

        $brandKey = \App\Services\ERP\CanonicalBrandId::grantBrandKey($selectedBrand['brand_id'] ?? '');
        $brandId = \App\Services\ERP\CanonicalBrandId::surrogate($brandKey);
        if ($brandId <= 0 && $brandKey !== '') {
            $brandId = $brandHintId > 0 ? $brandHintId : 0;
        }
        $branchId = \App\Services\ERP\FactorBranchId::normalize($selectedBrand['branch_id'] ?? '');
        if ($branchId === '' && $hintBranchKey !== '') {
            $branchId = $hintBranchKey;
        }
        if ($branchId === '' && $brandKey !== '') {
            $branchList = $factorAuth->listAuthorizedBranches($externalUserId, $brandKey);
            $branches = (!empty($branchList['ok']) && is_array($branchList['branches'])) ? $branchList['branches'] : array();
            if (!empty($branches[0]['id'])) {
                $branchId = \App\Services\ERP\FactorBranchId::normalize($branches[0]['id']);
            }
        }
        if ($brandKey === '' || $branchId === '') {
            $context['erp_enabled'] = true;
            $context['main_user_id'] = $externalUserId;
            $context['erp_user_id'] = $externalUserId;
            $context['erp_user'] = $erpUser;
            $context['message'] = 'Authorized Factor brand/branch scope could not be resolved.';
            return $context;
        }

        $moduleAccess = $factorAuth->authorizeAsGrant($externalUserId, $brandKey, $branchId, $this->pmModuleKey);
        $roles = $erp->getUserRoles($externalUserId, $brandId, $branchId, $this->pmModuleKey);
        $permissions = $erp->getUserPermissions($externalUserId, $brandId, $branchId, $this->pmModuleKey);
        $permissions = $this->normalizeProjectManagementPermissionKeys($permissions);

        $accessLevel = (string) ($moduleAccess['access_level'] ?? '');
        $canAccess = !empty($moduleAccess);

        $context['erp_enabled'] = true;
        $context['erp_can_access'] = $canAccess;
        $context['message'] = $canAccess ? 'OK' : 'ERP Project Management module access is not active for this user.';
        $context['main_user_id'] = $externalUserId;
        $context['erp_user_id'] = $externalUserId;
        $context['erp_user'] = $erpUser;
        $context['brand_id'] = $brandId;
        $context['branch_id'] = $branchId;
        $context['brand_name'] = (string) ($selectedBrand['brand_name'] ?? '');
        $context['brand_code'] = (string) ($selectedBrand['brand_code'] ?? '');
        $context['brand_logo_path'] = (string) ($selectedBrand['logo_path'] ?? '');
        $context['profile_photo_path'] = (string) ($erpUser['profile_photo_path'] ?? '');
        $context['branch_name'] = (string) ($selectedBrand['branch_name'] ?? '');
        $context['branch_code'] = (string) ($selectedBrand['branch_code'] ?? '');
        $context['access_level'] = $accessLevel;
        $context['module_access'] = $moduleAccess;
        $context['roles'] = $roles;
        $context['permissions'] = $permissions;
        $context['accessible_brands'] = $brandAccessRows;

        return $context;
    }

    protected function resolveProjectManagementFactorUserIdByEmail(string $email): int
    {
        $email = trim($email);
        if ($email === '') {
            return 0;
        }
        try {
            $schema = \App\Services\ERP\FactorSchema::name();
            $db = \Config\ERP_Database::connect();
            $stmt = $db->prepare("SELECT id FROM `{$schema}`.users WHERE LOWER(email) = LOWER(?) AND status = 'active' AND deleted = 0 AND disable_login = 0 LIMIT 1");
            if (!$stmt) {
                return 0;
            }
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : null;
            $stmt->close();
            return is_array($row) ? (int) ($row['id'] ?? 0) : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * @return array<string,mixed>
     */
    protected function buildProjectManagementSyntheticErpUser(int $factorUserId, string $fallbackEmail = ''): array
    {
        $user = array(
            'id' => $factorUserId,
            'email' => $fallbackEmail,
            'external_email' => $fallbackEmail,
            'display_name' => '',
            'first_name' => '',
            'last_name' => '',
            'profile_photo_path' => '',
            'status' => 'active',
        );
        try {
            $schema = \App\Services\ERP\FactorSchema::name();
            $db = \Config\ERP_Database::connect();
            $stmt = $db->prepare("SELECT id, email, first_name, last_name, image FROM `{$schema}`.users WHERE id = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('i', $factorUserId);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res ? $res->fetch_assoc() : null;
                $stmt->close();
                if (is_array($row)) {
                    $first = trim((string) ($row['first_name'] ?? ''));
                    $last = trim((string) ($row['last_name'] ?? ''));
                    $user['first_name'] = $first;
                    $user['last_name'] = $last;
                    $user['display_name'] = trim($first . ' ' . $last);
                    $factorEmail = trim((string) ($row['email'] ?? ''));
                    if ($factorEmail !== '') {
                        $user['email'] = $factorEmail;
                        $user['external_email'] = $factorEmail;
                    }
                    if (!empty($row['image'])) {
                        $user['profile_photo_path'] = (string) $row['image'];
                    }
                }
            }
        } catch (\Throwable $e) {
            // optional
        }
        if ((string) ($user['display_name'] ?? '') === '') {
            $user['display_name'] = 'User #' . $factorUserId;
        }
        return $user;
    }

    protected function normalizeProjectManagementPermissionKeys(array $permissions): array
    {
        $out = array();
        foreach ($permissions as $permissionKey) {
            $permissionKey = trim((string) $permissionKey);
            if ($permissionKey === '') {
                continue;
            }
            $out[$permissionKey] = true;

            if ($permissionKey === 'pms.access') {
                $out['project_management.access'] = true;
            }
            if (strpos($permissionKey, 'pms.') === 0) {
                $out['project_management.' . substr($permissionKey, 4)] = true;
            }
        }

        return array_values(array_keys($out));
    }

    protected function requireProjectManagementLogin()
    {
        $context = $this->getProjectManagementContext();
        if (!empty($context['can_login'])) {
            return true;
        }

        if (!$this->isProjectManagementDevelopmentRuntime() && (!isset($this->login_user) || !$this->login_user || empty($this->login_user->id))) {
            if (function_exists('app_redirect')) {
                app_redirect('signin');
                return false;
            }
        }

        return $this->projectManagementHtmlError(
            (string) ($context['message'] ?? 'Project Management access denied. Please open PMS from the ERP module launcher.'),
            403
        );
    }

    protected function requireProjectManagementAjaxLogin()
    {
        $context = $this->getProjectManagementContext();
        if (!empty($context['can_login'])) {
            return null;
        }

        $status = (int) ($context['external_user_id'] ?? 0) > 0 ? 403 : 401;
        return $this->projectManagementJsonError(
            (string) ($context['message'] ?? 'Project Management access denied. Please open PMS from the ERP module launcher.'),
            $status
        );
    }

    protected function getProjectManagementBaseViewData(array $extra = array()): array
    {
        $context = $this->getProjectManagementContext();
        $loginUser = $this->login_user ?? null;

        if (!$loginUser) {
            $loginUser = (object) array(
                'id' => $context['external_user_id'] ?? 0,
                'email' => $context['email'] ?? '',
                'first_name' => $context['display_name'] ?? 'ERP User',
            );
        }

        $authQuery = http_build_query(array(
            'user_id' => (int) ($context['external_user_id'] ?? 0),
            'brand_id' => (int) ($context['brand_id'] ?? 0),
            'branch_id' => (int) ($context['branch_id'] ?? 0),
            'appuser' => (string) ($context['display_name'] ?? 'ERP User'),
        ));

        $data = array(
            'login_user' => $loginUser,
            'pm_context' => $context,
            'pm_auth_query' => $authQuery,
            'moduleTitle' => 'Project Management',
            'userId' => (string) ($context['external_user_id'] ?? ''),
            'userEmail' => (string) ($context['email'] ?? ''),
            'brandId' => (string) ($context['brand_id'] ?? ''),
            'branchId' => (string) ($context['branch_id'] ?? ''),
            'viewMode' => 'admin',
            'userDisplayName' => (string) ($context['display_name'] ?? 'ERP User'),
            'userPhotoPath' => (string) ($context['profile_photo_path'] ?? ''),
            'companyLogoPath' => (string) ($context['brand_logo_path'] ?? ''),
            'companyDisplayName' => (string) ($context['brand_name'] ?? ''),
            'companyDisplayCode' => (string) ($context['brand_code'] ?? ''),
            'pmFilesBaseUrl' => function_exists('base_url') ? rtrim((string) base_url('files'), '/') : '/files',
            'pmSiteBaseUrl' => function_exists('base_url') ? rtrim((string) base_url(), '/') : '',
            'pm_csrf' => $this->getProjectManagementCsrfData(),
        );

        return array_merge($data, $extra);
    }

    /**
     * Expose the current CodeIgniter CSRF contract to the PMS shell.
     * The hash is refreshed on every full page load. Security.php currently
     * uses a stable token (regenerate=false), while JS also prefers the live
     * CSRF cookie when it is available.
     */
    protected function getProjectManagementCsrfData(): array
    {
        $securityConfig = config('Security');
        $headerName = 'X-CSRF-TOKEN';
        $tokenName = 'csrf_test_name';
        $cookieName = 'csrf_cookie_name';
        if (is_object($securityConfig)) {
            if (!empty($securityConfig->headerName)) $headerName = (string) $securityConfig->headerName;
            if (!empty($securityConfig->tokenName)) $tokenName = (string) $securityConfig->tokenName;
            if (!empty($securityConfig->cookieName)) $cookieName = (string) $securityConfig->cookieName;
        }

        $hash = '';
        try {
            $security = service('security');
            if ($security && method_exists($security, 'getHash')) {
                $hash = (string) $security->getHash();
            }
        } catch (\Throwable $e) {
            log_message('warning', 'PMS CSRF context unavailable: ' . $e->getMessage());
        }

        return array(
            'headerName' => $headerName,
            'tokenName' => $tokenName,
            'cookieName' => $cookieName,
            'hash' => $hash,
        );
    }

    /** Standard response mapping for model-style {success,message,data} results. */
    protected function projectManagementResultResponse(array $result)
    {
        if (empty($result['success'])) {
            return $this->projectManagementJsonError(
                (string) ($result['message'] ?? 'Request failed.'),
                $this->projectManagementResultStatusCode($result),
                is_array($result['data'] ?? null) ? $result['data'] : array()
            );
        }

        return $this->projectManagementJsonSuccess(
            is_array($result['data'] ?? null) ? $result['data'] : array(),
            (string) ($result['message'] ?? 'Success')
        );
    }

    /** Map known domain failures to stable HTTP semantics without exposing SQL. */
    protected function projectManagementResultStatusCode(array $result): int
    {
        $data = is_array($result['data'] ?? null) ? $result['data'] : array();
        $explicit = isset($data['http_status']) && is_numeric($data['http_status']) ? (int) $data['http_status'] : 0;
        if ($explicit >= 400 && $explicit <= 599) return $explicit;
        return $this->projectManagementRuntimeStatus((string) ($result['message'] ?? ''));
    }

    /**
     * Convert a RuntimeException into a stable JSON response. Database details
     * stay in the application log and are never returned to production clients.
     */
    protected function projectManagementRuntimeExceptionResponse(\RuntimeException $e, string $databaseMessage = 'PMS database request failed. Verify the current incremental schema patches and application logs.')
    {
        $rawMessage = trim((string) $e->getMessage());
        $status = $this->projectManagementRuntimeStatus($rawMessage);
        $message = $rawMessage !== '' ? $rawMessage : 'PMS request failed.';

        if ($this->isProjectManagementDatabaseFailureMessage($rawMessage)) {
            log_message('error', 'PMS database/runtime failure: ' . $rawMessage);
            $message = $databaseMessage;
            $status = 503;
        }

        return $this->projectManagementJsonError(
            $message,
            $status >= 400 ? $status : 500,
            (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? array('error' => $rawMessage) : array()
        );
    }

    protected function isProjectManagementDatabaseFailureMessage(string $message): bool
    {
        $message = strtolower(trim($message));
        return strpos($message, 'database query failed') !== false
            || strpos($message, 'database connection failed') !== false
            || strpos($message, 'database transaction') !== false
            || strpos($message, 'unable to set pms database charset') !== false
            || strpos($message, 'unable to set erp database charset') !== false;
    }

    /** Shared RuntimeException/error-message status classifier for PMS APIs. */
    protected function projectManagementRuntimeStatus(string $message): int
    {
        $message = strtolower(trim($message));
        if ($message === '') return 400;

        if (strpos($message, 'not authenticated') !== false
            || strpos($message, 'authentication required') !== false
            || strpos($message, 'brand context is required') !== false
            || strpos($message, 'brand context is unavailable') !== false) {
            return 401;
        }
        if (strpos($message, 'permission') !== false
            || strpos($message, 'access denied') !== false
            || strpos($message, 'not a member') !== false
            || strpos($message, 'not allowed') !== false
            || strpos($message, 'read only') !== false) {
            return 403;
        }
        if (strpos($message, 'not found') !== false
            || strpos($message, 'does not exist') !== false
            || strpos($message, 'missing or not accessible') !== false) {
            return 404;
        }
        if (strpos($message, 'schema') !== false
            || strpos($message, 'database patch') !== false
            || strpos($message, 'database query failed') !== false
            || strpos($message, 'database connection failed') !== false
            || strpos($message, 'missing table') !== false
            || strpos($message, 'missing column') !== false
            || strpos($message, 'not ready') !== false) {
            return 503;
        }
        if (strpos($message, 'already ') !== false
            || strpos($message, 'duplicate') !== false
            || strpos($message, 'conflict') !== false) {
            return 409;
        }
        return 400;
    }

    /**
     * Server-side upload allowlist. Company settings may narrow this list but
     * may not expand it to executable/active web content.
     */
    protected function projectManagementSafeUploadExtensions(array $configured = array(), bool $useDefaultsWhenEmpty = true): array
    {
        $safe = array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt', 'md', 'png', 'jpg', 'jpeg', 'webp');
        if (empty($configured) && $useDefaultsWhenEmpty) {
            return $safe;
        }

        $out = array();
        foreach ($configured as $extension) {
            $extension = strtolower(ltrim(trim((string) $extension), '.'));
            if ($extension !== '' && in_array($extension, $safe, true)) {
                $out[$extension] = true;
            }
        }
        return array_values(array_keys($out));
    }

    /**
     * Reject obvious active/executable content even when the client disguises
     * it behind an allowed extension. Office Open XML may legitimately report
     * application/zip, so validation is deny-active-content rather than a brittle
     * exact MIME map.
     */
    protected function projectManagementInspectUploadedFile($file): array
    {
        $mime = '';
        try {
            if ($file && method_exists($file, 'getMimeType')) {
                $mime = strtolower(trim((string) $file->getMimeType()));
            }
            if ($mime === '' && $file && method_exists($file, 'getClientMimeType')) {
                $mime = strtolower(trim((string) $file->getClientMimeType()));
            }
        } catch (\Throwable $e) {
            $mime = '';
        }

        $blocked = array(
            'text/html', 'application/xhtml+xml', 'image/svg+xml',
            'application/javascript', 'text/javascript', 'application/x-javascript',
            'application/x-httpd-php', 'application/x-php', 'text/x-php',
            'application/xml', 'text/xml'
        );
        if ($mime !== '' && in_array($mime, $blocked, true)) {
            return array('success' => false, 'message' => 'Active or executable web content cannot be uploaded to PMS.', 'mime_type' => $mime);
        }

        return array('success' => true, 'message' => 'Upload content accepted.', 'mime_type' => $mime);
    }

    protected function projectManagementSafeDownloadName(string $name, string $fallback): string
    {
        $name = basename(str_replace(array("\r", "\n", "\0"), '', trim($name)));
        return $name !== '' ? $name : $fallback;
    }

    protected function normalizeProjectManagementPageKey($page)
    {
        $page = strtolower(trim((string) $page));
        $page = preg_replace('/[^a-z0-9\-]/', '', $page);

        $aliases = array(
            'tasks' => 'work-items',
            'project-board' => 'board',
            'team' => 'people',
            'employees' => 'people',
            'members' => 'people',
            'roles' => 'roles-permissions',
            'permissions' => 'roles-permissions',
            'roles-permissions' => 'roles-permissions',
            'budget' => 'coming-soon',
        );

        if (isset($aliases[$page])) {
            $page = $aliases[$page];
        }

        return $page !== '' ? $page : $this->pmDefaultPage;
    }

    protected function isAllowedProjectManagementPage($page): bool
    {
        return isset($this->pmPages[$page]);
    }

    protected function getProjectManagementPageTitle($page): string
    {
        return isset($this->pmPages[$page]['label']) ? (string) $this->pmPages[$page]['label'] : 'Dashboard';
    }

    /**
     * Return every page the current ERP user may open, including secondary
     * destinations that are intentionally no longer rendered as standalone
     * sidebar entries (for example Inbox, Search, Board and Teams).
     */
    protected function getProjectManagementAllowedPages(): array
    {
        $pages = array();
        foreach ($this->pmPages as $slug => $page) {
            if (!empty($page['hidden'])) {
                continue;
            }
            $permissions = is_array($page['permission'] ?? null) ? $page['permission'] : array();
            if (!empty($permissions) && !$this->hasAnyProjectManagementPermission($permissions)) {
                continue;
            }
            $pages[] = (string) $slug;
        }
        return array_values(array_unique($pages));
    }

    /**
     * Primary PMS information architecture.
     *
     * Secondary pages remain real routes and retain their own page views; they
     * are exposed as compact workspace tabs once the user enters a grouped
     * area. This avoids breaking deep links while keeping the shell navigation
     * focused on user goals rather than one item per backend feature.
     */
    protected function getProjectManagementMenuItems(): array
    {
        $groups = array(
            array(
                'key' => 'dashboard',
                'label' => 'Dashboard',
                'icon' => 'layout-dashboard',
                'section' => 'Workspace',
                'pages' => array(
                    array('slug' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'),
                ),
            ),
            array(
                'key' => 'projects',
                'label' => 'Projects',
                'icon' => 'folder-kanban',
                'section' => 'Workspace',
                'pages' => array(
                    array('slug' => 'projects', 'label' => 'Projects', 'icon' => 'folder-kanban'),
                ),
            ),
            array(
                'key' => 'work',
                'label' => 'Work',
                'icon' => 'list-checks',
                'section' => 'Workspace',
                'pages' => array(
                    array('slug' => 'my-project-work', 'label' => 'My Work', 'icon' => 'check-check'),
                    array('slug' => 'work-items', 'label' => 'All Work', 'icon' => 'list-checks'),
                    array('slug' => 'board', 'label' => 'Board', 'icon' => 'columns-3'),
                ),
            ),
            array(
                'key' => 'planning',
                'label' => 'Planning',
                'icon' => 'calendar-range',
                'section' => 'Workspace',
                'pages' => array(
                    array('slug' => 'planning', 'label' => 'Overview', 'icon' => 'layout-dashboard'),
                    array('slug' => 'calendar', 'label' => 'Calendar', 'icon' => 'calendar-range'),
                    array('slug' => 'timeline', 'label' => 'Timeline', 'icon' => 'gantt-chart-square'),
                    array('slug' => 'milestones', 'label' => 'Milestones', 'icon' => 'flag'),
                ),
            ),
            array(
                'key' => 'people',
                'label' => 'People',
                'icon' => 'users-round',
                'section' => 'Collaboration',
                'pages' => array(
                    array('slug' => 'people', 'label' => 'People', 'icon' => 'users-round'),
                ),
            ),
            array(
                'key' => 'teams',
                'label' => 'Teams',
                'icon' => 'users',
                'section' => 'Collaboration',
                'pages' => array(
                    array('slug' => 'teams', 'label' => 'Teams', 'icon' => 'users'),
                ),
            ),
            array(
                'key' => 'messages',
                'label' => 'Messages',
                'icon' => 'messages-square',
                'section' => 'Collaboration',
                'pages' => array(
                    array('slug' => 'messages', 'label' => 'Messages', 'icon' => 'messages-square'),
                ),
            ),
            array(
                'key' => 'meetings',
                'label' => 'Meetings',
                'icon' => 'calendar-days',
                'section' => 'Collaboration',
                'pages' => array(
                    array('slug' => 'meetings', 'label' => 'Meetings', 'icon' => 'calendar-days'),
                ),
            ),
            array(
                'key' => 'timesheets',
                'label' => 'Timesheets',
                'icon' => 'timer',
                'section' => 'Operations',
                'pages' => array(
                    array('slug' => 'timesheets', 'label' => 'Timesheets', 'icon' => 'timer'),
                ),
            ),
            array(
                'key' => 'documents',
                'label' => 'Documents',
                'icon' => 'files',
                'section' => 'Operations',
                'pages' => array(
                    array('slug' => 'documents', 'label' => 'Documents', 'icon' => 'files'),
                ),
            ),
            array(
                'key' => 'reports',
                'label' => 'Reports',
                'icon' => 'bar-chart-3',
                'section' => 'Operations',
                'pages' => array(
                    array('slug' => 'reports', 'label' => 'Reports', 'icon' => 'bar-chart-3'),
                ),
            ),
            array(
                'key' => 'settings',
                'label' => 'Settings',
                'icon' => 'settings',
                'section' => 'Administration',
                'pages' => array(
                    array('slug' => 'settings', 'label' => 'General', 'icon' => 'settings'),
                    array('slug' => 'roles-permissions', 'label' => 'Roles & Permissions', 'icon' => 'shield-check'),
                ),
            ),
        );

        $items = array();
        foreach ($groups as $group) {
            $children = array();
            foreach ($group['pages'] as $child) {
                $slug = (string) ($child['slug'] ?? '');
                if ($slug === '' || !isset($this->pmPages[$slug]) || !empty($this->pmPages[$slug]['hidden'])) {
                    continue;
                }
                $permissions = is_array($this->pmPages[$slug]['permission'] ?? null)
                    ? $this->pmPages[$slug]['permission']
                    : array();
                if (!empty($permissions) && !$this->hasAnyProjectManagementPermission($permissions)) {
                    continue;
                }
                $children[] = array(
                    'slug' => $slug,
                    'label' => (string) ($child['label'] ?? $this->pmPages[$slug]['label']),
                    'icon' => (string) ($child['icon'] ?? $this->pmPages[$slug]['icon']),
                );
            }

            if (empty($children)) {
                continue;
            }

            $items[] = array(
                'key' => (string) $group['key'],
                'slug' => (string) $children[0]['slug'],
                'label' => (string) $group['label'],
                'icon' => (string) $group['icon'],
                'section' => (string) $group['section'],
                'pages' => array_values(array_map(static function ($child) {
                    return (string) ($child['slug'] ?? '');
                }, $children)),
                'children' => $children,
                'wide' => false,
            );
        }

        return $items;
    }

    protected function stringFromProjectManagementRequest($keys, $default = ''): string
    {
        if (!$this->request) {
            return (string) $default;
        }

        foreach ((array) $keys as $key) {
            $value = $this->request->getGet($key);
            if ($value === null || $value === '') {
                $value = $this->request->getPost($key);
            }
            if ($value !== null && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return (string) $default;
    }

    protected function positiveIntFromProjectManagementRequest($keys): int
    {
        foreach ((array) $keys as $key) {
            $value = $this->request ? $this->request->getGet($key) : null;
            if ($value === null || $value === '') {
                $value = $this->request ? $this->request->getPost($key) : null;
            }
            if (is_numeric($value) && (int) $value > 0) {
                return (int) $value;
            }
        }
        return 0;
    }

    protected function getProjectManagementShellData($activePage = 'dashboard', $extra = array()): array
    {
        $activePage = $this->normalizeProjectManagementPageKey($activePage);
        if (!$this->isAllowedProjectManagementPage($activePage)) {
            $activePage = $this->pmDefaultPage;
        }

        $menuItems = $this->getProjectManagementMenuItems();
        $data = $this->getProjectManagementBaseViewData(array(
            'pageTitle' => $this->getProjectManagementPageTitle($activePage),
            'activePage' => $activePage,
            'menuItems' => $menuItems,
            'allowedPages' => $this->getProjectManagementAllowedPages(),
            'navigationGroups' => $menuItems,
        ));

        return array_merge($data, is_array($extra) ? $extra : array());
    }

    protected function locateProjectManagementAsset($relativePath): string
    {
        $relativePath = str_replace('\\', '/', trim((string) $relativePath));
        $relativePath = ltrim($relativePath, '/');
        $relativePath = str_replace('..', '', $relativePath);

        $candidates = array(
            ROOTPATH . 'ProjectManagementAssets/' . $relativePath,
            FCPATH . 'ProjectManagementAssets/' . $relativePath,
            APPPATH . 'Views/ProjectManagement/assets/' . $relativePath,
        );

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return '';
    }

    protected function serveProjectManagementAsset($relativePath, $contentType)
    {
        $filePath = $this->locateProjectManagementAsset($relativePath);
        if ($filePath === '') {
            return $this->response
                ->setStatusCode(404)
                ->setHeader('Content-Type', 'text/plain; charset=UTF-8')
                ->setBody('Project Management asset not found: ' . $relativePath);
        }

        return $this->response
            ->setHeader('Content-Type', $contentType)
            ->setHeader('Cache-Control', 'no-store, max-age=0')
            ->setBody((string) file_get_contents($filePath));
    }

    /**
     * Resolve the shell landing page without touching permission state before
     * the normal shell login/access checks run.
     *
     * Kept as an explicit compatibility helper because some PMS shell
     * controller revisions call getProjectManagementLandingPage() while older
     * revisions pass 'dashboard' directly. Both code paths are valid after
     * this method is present.
     *
     * PHP 7.4 compatible.
     */
    protected function getProjectManagementLandingPage(): string
    {
        $page = trim((string) $this->pmDefaultPage);
        return $page !== '' ? $page : 'dashboard';
    }

    protected function renderProjectManagementShell($activePage = 'dashboard')
    {
        $login = $this->requireProjectManagementLogin();
        if ($login !== true) {
            return $login;
        }

        $activePage = $this->firstAllowedProjectManagementPage($activePage);
        if ($activePage === '') {
            return $this->response
                ->setStatusCode(403)
                ->setBody('Project Management access is enabled, but your ERP role does not permit any PMS page. Ask an administrator to review your PMS module permissions.');
        }

        $data = $this->getProjectManagementShellData($activePage);
        $data['initialContent'] = view($this->pmPagesFolder . '/' . $activePage, $data);

        return view($this->pmViewFolder . '/index', $data);
    }

    protected function firstAllowedProjectManagementPage($preferred = 'dashboard'): string
    {
        $preferred = $this->normalizeProjectManagementPageKey($preferred);
        $candidates = array();
        if ($this->isAllowedProjectManagementPage($preferred) && empty($this->pmPages[$preferred]['hidden'])) {
            $candidates[] = $preferred;
        }
        foreach ($this->pmPages as $slug => $page) {
            if (!empty($page['hidden']) || in_array($slug, $candidates, true)) {
                continue;
            }
            $candidates[] = $slug;
        }

        foreach ($candidates as $slug) {
            $permissions = is_array($this->pmPages[$slug]['permission'] ?? null)
                ? $this->pmPages[$slug]['permission']
                : array('project_management.access', 'erp.access');
            if (empty($permissions) || $this->hasAnyProjectManagementPermission($permissions)) {
                return $slug;
            }
        }

        return '';
    }

    protected function renderProjectManagementPage($page = 'dashboard')
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $page = $this->normalizeProjectManagementPageKey($page);
        if (!$this->isAllowedProjectManagementPage($page)) {
            $data = $this->getProjectManagementShellData('coming-soon', array(
                'requestedPage' => $page,
                'pageTitle' => 'Page Not Available',
            ));
            return view($this->pmPagesFolder . '/coming-soon', $data);
        }

        $pagePermissions = is_array($this->pmPages[$page]['permission'] ?? null) ? $this->pmPages[$page]['permission'] : array('project_management.access', 'erp.access');
        $permissionError = $this->requireAnyProjectManagementPermission($pagePermissions);
        if ($permissionError) {
            return $permissionError;
        }

        $viewPath = APPPATH . 'Views/' . $this->pmPagesFolder . '/' . $page . '.php';
        if (!is_file($viewPath)) {
            $data = $this->getProjectManagementShellData('coming-soon', array(
                'requestedPage' => $page,
                'pageTitle' => 'Page Not Available',
            ));
            return view($this->pmPagesFolder . '/coming-soon', $data);
        }

        $data = $this->getProjectManagementShellData($page);
        return view($this->pmPagesFolder . '/' . $page, $data);
    }

    protected function projectManagementJsonSuccess(array $data = array(), string $message = 'Success')
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        ));
    }

    protected function projectManagementJsonError(string $message = 'Something went wrong', int $statusCode = 400, array $data = array())
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON(array(
                'success' => false,
                'message' => $message,
                'data' => $data,
            ));
    }

    protected function projectManagementHtmlError(string $message, int $statusCode = 400)
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setBody(
                "<div style='margin:18px;padding:16px;border:1px solid #fecaca;border-radius:8px;background:#fff7f7;color:#991b1b;font-family:system-ui,-apple-system,Segoe UI,sans-serif;'>" .
                htmlspecialchars($message, ENT_QUOTES, 'UTF-8') .
                '</div>'
            );
    }

    protected function inputData(): array
    {
        $json = $this->request ? $this->request->getJSON(true) : null;
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request ? $this->request->getPost() : array();
        if (is_array($post) && !empty($post)) {
            return $post;
        }

        $raw = $this->request ? (string) $this->request->getBody() : '';
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return array();
    }

    protected function payloadId(array $input, $routeId = null): int
    {
        if (is_numeric($routeId) && (int) $routeId > 0) {
            return (int) $routeId;
        }
        foreach (array('id', 'project_id', 'work_item_id', 'meeting_id', 'action_item_id') as $key) {
            if (isset($input[$key]) && is_numeric($input[$key]) && (int) $input[$key] > 0) {
                return (int) $input[$key];
            }
        }
        return 0;
    }

    protected function getProjectManagementPermissions(): array
    {
        $context = $this->getProjectManagementContext();
        return is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
    }

    protected function hasProjectManagementPermission(string $permissionKey): bool
    {
        $permissionKey = trim($permissionKey);
        if ($permissionKey === '') {
            return false;
        }
        $permissions = $this->getProjectManagementPermissions();
        if (in_array('*', $permissions, true)) {
            return true;
        }
        $context = $this->getProjectManagementContext();
        if (($permissionKey === 'project_management.access' || $permissionKey === 'pms.access') && !empty($context['can_access'])) {
            return true;
        }
        if (in_array($permissionKey, array('project_management.settings.view', 'project_management.settings.manage', 'project_management.roles.view', 'project_management.roles.manage'), true)) {
            $accessLevel = strtolower(trim((string) ($context['access_level'] ?? '')));
            if (in_array($accessLevel, array('admin', 'administrator', 'owner', 'full'), true)) {
                return true;
            }
        }
        return in_array($permissionKey, $permissions, true);
    }

    protected function hasAnyProjectManagementPermission(array $permissionKeys): bool
    {
        if ($this->hasProjectManagementPermission('*')) {
            return true;
        }
        foreach ($permissionKeys as $permissionKey) {
            $permissionKey = trim((string) $permissionKey);
            if ($permissionKey !== '' && $this->hasProjectManagementPermission($permissionKey)) {
                return true;
            }
        }
        return false;
    }

    protected function requireAnyProjectManagementPermission(array $permissionKeys, string $message = 'Forbidden: your ERP role does not have Project Management permission for this action.')
    {
        if ($this->hasAnyProjectManagementPermission($permissionKeys)) {
            return null;
        }

        if (isset($this->request) && $this->request->isAJAX()) {
            return $this->projectManagementJsonError($message, 403);
        }

        return $this->response
            ->setStatusCode(403)
            ->setBody($message);
    }

    protected function getProjectManagementBrandId(): int
    {
        $context = $this->getProjectManagementContext();
        return (int) ($context['brand_id'] ?? 0);
    }

    protected function getProjectManagementBranchId(): int
    {
        $context = $this->getProjectManagementContext();
        return (int) ($context['branch_id'] ?? 0);
    }

    private function canUseProjectManagementUrlBridge(int $requestUserId, int $currentLoginUserId): bool
    {
        if (!$this->pmAllowUrlLoginBridge || $requestUserId <= 0) {
            return false;
        }
        if ($currentLoginUserId > 0) {
            return $currentLoginUserId === $requestUserId;
        }
        return $this->pmAllowLocalDevelopmentUrlBridge && $this->isProjectManagementDevelopmentRuntime();
    }

    private function isProjectManagementDevelopmentRuntime(): bool
    {
        // Sessionless URL identity is only a local developer convenience. Require
        // BOTH the explicit development environment and a real loopback address.
        // Empty REMOTE_ADDR is never trusted because proxies/misconfiguration can
        // otherwise turn it into an authentication bypass.
        if (!defined('ENVIRONMENT') || ENVIRONMENT !== 'development') {
            return false;
        }

        $server = trim((string) service('request')->getServer('REMOTE_ADDR'));
        if ($server === '') {
            return false;
        }
        return in_array($server, array('127.0.0.1', '::1', 'localhost'), true);
    }

    private function pmSession()
    {
        return \Config\Services::session();
    }
}
