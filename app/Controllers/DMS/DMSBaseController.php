<?php

namespace App\Controllers\Dms;

use CodeIgniter\Controller;
use App\Services\Dms\DmsMainUserApiService;
use App\Services\Dms\DmsUiDataService;
use App\Services\Dms\DmsDocumentQueryService;
use App\Services\Dms\DocumentAccessService;

/**
 * DMS shared controller base.
 *
 * Finance-module style: controllers own request/session/security helpers and
 * workflow adapters. There is no App\Services\Dms folder and no pseudo-service
 * model dependency in this layer.
 * PHP 7.4.33 compatible.
 */
abstract class DmsBaseController extends Controller
{
    /** @var array|null Main User API-backed authenticated DMS context for this request. */
    protected $dmsContext = null;

    /** @var DmsMainUserApiService|null */
    protected $dmsMainUserApi = null;

    /** @var DmsUiDataService|null */
    protected $dmsUiData = null;

    protected function dmsUiDataService()
    {
        if (!$this->dmsUiData instanceof DmsUiDataService) {
            $this->dmsUiData = new DmsUiDataService();
        }
        return $this->dmsUiData;
    }

    protected function isAjaxRequest()
    {
        return $this->request->isAJAX()
            || strtolower((string) $this->request->getHeaderLine('X-Requested-With')) === 'xmlhttprequest';
    }

    protected function renderPagePartial($view, array $data = array())
    {
        $ctx = $this->userContext();
        $data['dms_context'] = $ctx;
        $data['dms_permissions'] = is_array($ctx['permissions'] ?? null) ? $ctx['permissions'] : array();
        $data['allowed_pages'] = is_array($ctx['allowed_pages'] ?? null) ? $ctx['allowed_pages'] : array();
        $data['is_dms_admin'] = !empty($ctx['is_admin'])
            || $this->isDmsAdminRole((string) ($ctx['role_key'] ?? $ctx['role'] ?? ''));
        $data['dms_ui'] = $this->dmsUiDataService();

        if (!isset($data['demo'])) {
            $data['demo'] = $this->contextualDemoData();
        }
        $data['demo'] = $this->dmsUiDataService()->mergeControllerPageData(
            is_array($data['demo']) ? $data['demo'] : array(),
            $data,
            $ctx
        );

        if ($this->isAjaxRequest()) {
            return view($view, $data);
        }

        // A direct page URL must receive the same authenticated identity as /dms.
        // Previously this path passed only permissions, so the shell fell back to
        // the demo "Admin User" even for normal employees.
        return view('dms/index', array(
            'demo' => $data['demo'],
            'shell' => $this->buildDmsShellContextForView($ctx, $data['demo']),
            'dms_ui' => $this->dmsUiDataService(),
        ));
    }

    /**
     * Build a complete role-aware shell payload for direct page requests.
     *
     * @param array $ctx
     * @param array $demo
     * @return array
     */
    protected function buildDmsShellContextForView(array $ctx, array $demo = array())
    {
        $companies = is_array($ctx['companies'] ?? null) ? $ctx['companies'] : array();
        $branches = is_array($ctx['branches'] ?? null) ? $ctx['branches'] : array();
        $brandId = strtoupper(trim((string) ($ctx['brand_id'] ?? '')));
        $branchId = trim((string) ($ctx['branch_id'] ?? ''));
        $company = array();
        foreach ($companies as $candidate) {
            if (is_array($candidate) && strtoupper(trim((string) ($candidate['id'] ?? ''))) === $brandId) {
                $company = $candidate;
                break;
            }
        }
        if (empty($company) && !empty($companies[0]) && is_array($companies[0])) {
            $company = $companies[0];
        }

        $name = (string) ($ctx['display_name'] ?? $ctx['name'] ?? 'Website User');
        $parts = preg_split('/\s+/', trim($name));
        $first = isset($parts[0]) ? (string) $parts[0] : '';
        $second = isset($parts[1]) ? (string) $parts[1] : '';
        $initials = strtoupper(substr($first, 0, 1) . ($second !== '' ? substr($second, 0, 1) : substr($first, 1, 1)));
        if ($initials === '') {
            $initials = 'U';
        }

        $notifications = isset($demo['notifications']) && is_array($demo['notifications'])
            ? $demo['notifications'] : array();

        return array(
            'authenticated' => !empty($ctx['can_login']),
            'user' => array(
                'id' => (int) ($ctx['user_id'] ?? 0),
                'external_user_id' => (string) ($ctx['external_user_id'] ?? ''),
                'name' => $name,
                'display_name' => $name,
                'role' => (string) ($ctx['role_name'] ?? 'Employee'),
                'role_key' => (string) ($ctx['role_key'] ?? 'employee'),
                'role_name' => (string) ($ctx['role_name'] ?? 'Employee'),
                'user_type' => (string) ($ctx['user_type'] ?? 'employee'),
                'email' => (string) ($ctx['email'] ?? ''),
                'phone' => (string) ($ctx['phone'] ?? ''),
                'initials' => $initials,
                'profile_photo_url' => (string) ($ctx['profile_photo_url'] ?? ''),
                'branch_name' => (string) ($ctx['branch_name'] ?? ''),
                'company_name' => (string) ($ctx['brand_name'] ?? ''),
                'department_name' => (string) ($ctx['department_name'] ?? ''),
                'designation' => (string) (($ctx['designation_name'] ?? '') ?: ($ctx['role_name'] ?? 'Employee')),
                'access_type' => (string) (($ctx['access_level'] ?? '') ?: ($ctx['role_name'] ?? 'Employee')),
                'dms_profile_id' => (string) ($ctx['external_user_id'] ?? ''),
                'status' => !empty($ctx['can_login']) ? 'Active' : 'Denied',
                'is_admin' => !empty($ctx['is_admin']),
            ),
            'company' => $company,
            'companies' => $companies,
            'branches' => $branches,
            'all_branches' => $branches,
            'active_brand_id' => $brandId,
            'active_branch_id' => $branchId,
            'permissions' => is_array($ctx['permissions'] ?? null) ? $ctx['permissions'] : array(),
            'allowed_pages' => is_array($ctx['allowed_pages'] ?? null) ? $ctx['allowed_pages'] : array(),
            'notifications' => $notifications,
            'ui_appearance' => $this->organizationUiAppearance(),
            'stats' => array(
                'documents' => count(isset($demo['documents']) && is_array($demo['documents']) ? $demo['documents'] : array()),
                'notifications_unread' => count(array_filter($notifications, function ($notification) {
                    return !empty($notification['unread']);
                })),
            ),
        );
    }

    /**
     * Organization theme/accent shared by every DMS user.
     *
     * @return array{theme:string,accent:string,source?:string}
     */
    protected function organizationUiAppearance()
    {
        static $cached = null;
        if (is_array($cached)) {
            return $cached;
        }
        try {
            if (class_exists('\\App\\Models\\Dms\\SettingsLogsModel')) {
                $cached = (new \App\Models\Dms\SettingsLogsModel())->getUiAppearance();
                return $cached;
            }
        } catch (\Throwable $e) {
            // fall through to defaults
        }
        $cached = array('theme' => 'light', 'accent' => 'enterprise-blue', 'source' => 'default');
        return $cached;
    }

    protected function contextualDemoData()
    {
        // Method name is retained for route/view compatibility, but the payload is
        // now database-only. No helper or demo seed data is loaded.
        $ctx = $this->userContext();
        $brandId = strtoupper(trim((string) ($ctx['brand_id'] ?? '')));
        $branchId = trim((string) ($ctx['branch_id'] ?? ''));

        $data = $this->dmsUiDataService()->emptyPageData();

        $dbDocuments = $this->databaseDocumentsForUi(false);
        $libraryDocuments = array();
        foreach ($dbDocuments as $document) {
            if ($this->documentRequiresVaultUnlock($document)) {
                continue;
            }
            $libraryDocuments[] = $document;
        }

        // Authenticated website users never receive global demo records. All
        // dashboard, document, share, task and activity data is rebuilt from the
        // actor-scoped database result.
        if (!empty($ctx['can_login'])) {
            $visibleIds = array();
            foreach ($libraryDocuments as $document) {
                $id = (int) ($document['db_id'] ?? $document['id'] ?? 0);
                if ($id > 0) { $visibleIds[] = $id; }
            }
            // Keep vault docs visible for share/task scoping when needed, but lists hide them.
            $allVisibleIds = array();
            foreach ($dbDocuments as $document) {
                $id = (int) ($document['db_id'] ?? $document['id'] ?? 0);
                if ($id > 0) { $allVisibleIds[] = $id; }
            }
            $visibleIds = array_values(array_unique($visibleIds));
            $allVisibleIds = array_values(array_unique($allVisibleIds));

            $data['documents'] = $libraryDocuments;
            $data['current_user'] = array(
                'user_id' => (int) ($ctx['user_id'] ?? 0),
                'name' => (string) ($ctx['display_name'] ?? $ctx['name'] ?? 'Website User'),
                'email' => (string) ($ctx['email'] ?? ''),
                'role' => (string) ($ctx['role_name'] ?? 'Employee'),
                'role_key' => (string) ($ctx['role_key'] ?? 'employee'),
                'department_id' => (int) ($ctx['department_id'] ?? 0),
                'department_name' => (string) ($ctx['department_name'] ?? ''),
            );
            $data['companies'] = is_array($ctx['companies'] ?? null) ? $ctx['companies'] : array();
            $data['branches'] = is_array($ctx['branches'] ?? null) ? $ctx['branches'] : array();
            // Include vault/confidential ids so share rows still resolve titles
            // and Open works for shared confidential docs.
            $data['shares'] = $this->databaseSharesForContext($ctx, !empty($allVisibleIds) ? $allVisibleIds : $visibleIds);
            $data['assigned_tasks'] = $this->databaseAssignedTasksForContext($ctx, $allVisibleIds);
            $data['activity_feed'] = $this->databaseActivityForContext($ctx, $allVisibleIds);
            $data['dashboard_stats'] = $this->buildRoleAwareDashboardStats($libraryDocuments, $data['shares'], $data['assigned_tasks']);
            $data['dashboard_stats']['confidential'] = count($this->listConfidentialDocumentsForActor(100));
            $data['audit_logs'] = !empty($ctx['is_admin']) ? ($data['audit_logs'] ?? array()) : array();
            $data['reports'] = !empty($ctx['is_admin']) ? ($data['reports'] ?? array()) : array();
            $data['data_source'] = 'database';

            // Filter selector values are derived only from visible documents.
            $departments = array();
            $folders = array();
            $categories = array();
            foreach ($libraryDocuments as $document) {
                $department = trim((string) ($document['department'] ?? ''));
                $folder = trim((string) ($document['folder'] ?? ''));
                $category = trim((string) ($document['category'] ?? ''));
                if ($department !== '') { $departments[$department] = true; }
                if ($folder !== '') { $folders[$folder] = true; }
                if ($category !== '') { $categories[$category] = true; }
            }
            $data['departments'] = array_values(array_keys($departments));

            // Build full folder objects (id/dept/count/…) expected by folders_categories.php.
            // A name-only list caused HTTP 500 (Undefined array key "id").
            $preparedFolders = $this->dmsUiDataService()->prepareFolderTree(
                $libraryDocuments,
                is_array($data['folders'] ?? null) ? $data['folders'] : array()
            );
            $data['folders'] = is_array($preparedFolders['folders'] ?? null) ? $preparedFolders['folders'] : array();
            if (empty($data['folders']) && !empty($folders)) {
                $i = 1;
                foreach (array_keys($folders) as $name) {
                    $data['folders'][] = array(
                        'id' => 'f' . $i,
                        'name' => $name,
                        'folder_key' => $name,
                        'dept' => $name,
                        'visibility' => 'Department',
                        'owner' => (string) ($ctx['display_name'] ?? 'User'),
                        'count' => 0,
                        'total_size' => '—',
                    );
                    $i++;
                }
            }

            $data['categories'] = array_map(function ($name) {
                $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]+/', '', (string) $name), 0, 8));
                if ($code === '') { $code = 'CAT'; }
                return array(
                    'name' => $name,
                    'code' => $code,
                    'dept' => $name,
                    'approval' => 0,
                    'retention' => '7 years',
                    'status' => 'Active',
                );
            }, array_values(array_keys($categories)));

            $documentTypes = array();
            foreach ($libraryDocuments as $document) {
                $type = trim((string) ($document['type'] ?? ''));
                if ($type !== '') { $documentTypes[$type] = true; }
            }
            $data['doc_types'] = array_values(array_keys($documentTypes));
            natcasesort($data['doc_types']);
            $data['doc_types'] = array_values($data['doc_types']);

            // Notifications must be user-scoped. Never feed global/admin events to employees.
            $data['notifications'] = $this->getNotifications(array(
                'target_user_id' => (int) ($ctx['user_id'] ?? 0),
                'role_key' => (string) ($ctx['role_key'] ?? 'employee'),
                'is_admin' => !empty($ctx['is_admin']) ? 1 : 0,
            ), 20)['items'] ?? array();

            if (!in_array('workflows', $ctx['allowed_pages'] ?? array(), true)) { $data['workflows'] = array(); }
            if (!in_array('versions', $ctx['allowed_pages'] ?? array(), true)) { $data['versions'] = array(); }
        } elseif (!empty($dbDocuments)) {
            $data['documents'] = $dbDocuments;
        }

        return $data;
    }

    protected function contextualBrandId()
    {
        // Brand selection is resolved and validated by userContext(). Never trust a raw
        // query-string brand here because it could be changed to cross tenant boundaries.
        $ctx = $this->userContext();
        return (string) ($ctx['brand_id'] ?? '');
    }

    protected function contextualBranchId()
    {
        // Branch selection is resolved against the authenticated website user's access list.
        $ctx = $this->userContext();
        return (string) ($ctx['branch_id'] ?? '');
    }

    protected function jsonSuccess(array $data = array(), $status = 200, $message = '')
    {
        $payload = array('success' => true, 'data' => $data);
        if ($message !== '') {
            $payload['message'] = (string) $message;
        }
        return $this->response->setStatusCode((int) $status)->setJSON($payload);
    }

    protected function jsonError($message, $status = 400, array $extra = array())
    {
        $payload = array('success' => false, 'message' => (string) $message);
        if (!empty($extra)) {
            $payload = array_merge($payload, $extra);
        }
        return $this->response->setStatusCode((int) $status)->setJSON($payload);
    }

    protected function safeJson(callable $callback)
    {
        try {
            return $callback();
        } catch (\Throwable $e) {
            log_message('error', 'DMS controller error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            return $this->jsonError('Unable to process this DMS request. Please try again or contact your administrator.', 500);
        }
    }

    protected function collectPayload()
    {
        $payload = null;
        try {
            $payload = $this->request->getJSON(true);
        } catch (\Throwable $e) {
            $payload = null;
        }
        if (!is_array($payload) || empty($payload)) {
            $raw = trim((string) $this->request->getBody());
            if ($raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && !empty($decoded)) {
                    $payload = $decoded;
                }
            }
        }
        if (!is_array($payload) || empty($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }
        return $payload;
    }


    protected function collectPostPayload()
    {
        return $this->collectPayload();
    }

    protected function permissionService()
    {
        return $this;
    }

    public function logAccessDenied($action, $documentId = 0, array $context = array())
    {
        $this->writeControllerAudit(array(
            'document_id' => (int) $documentId,
            'user_id' => isset($context['user_id']) ? (int) $context['user_id'] : 0,
            'user_name' => (string) ($context['name'] ?? 'System'),
            'action' => 'access_denied',
            'description' => 'Access denied for action: ' . (string) $action,
            'severity' => 'warning',
            'status' => 'Failed',
        ));
        $this->writeControllerSecurityEvent(array(
            'document_id' => (int) $documentId,
            'event_type' => 'access_denied',
            'event_title' => 'Access denied',
            'description' => 'Access denied for action: ' . (string) $action,
            'permission_key' => (string) $action,
            'decision' => 'denied',
            'severity' => 'warning',
            'status' => 'denied',
        ));
        return true;
    }

    protected function respondModelResult(array $result)
    {
        if (isset($result['success']) && $result['success'] === false) {
            return $this->jsonError((string) ($result['message'] ?? 'Request failed.'), (int) ($result['status'] ?? 400));
        }
        return $this->jsonSuccess($result);
    }

    protected function dmsDb()
    {
        if (class_exists('\\Config\\DmsDatabase')) {
            return \Config\DmsDatabase::ci();
        }
        return \Config\Database::connect();
    }

    protected function tableExists($table)
    {
        try { return $this->dmsDb()->tableExists((string) $table); } catch (\Throwable $e) { return false; }
    }

    protected function nowDateTime()
    {
        return date('Y-m-d H:i:s');
    }

    /**
     * Resolve the authenticated website user entering DMS.
     *
     * Identity priority on the initial shell request:
     * 1. Main website/session identity
     * 2. Verified URL bridge (?user_id=&appuser=) used by the ERP module card
     * 3. Previously resolved dms_context for AJAX/page requests
     *
     * There is deliberately no demo/admin fallback. An unresolved user is denied.
     */
    protected function userContext()
    {
        if (is_array($this->dmsContext)) {
            return $this->dmsContext;
        }

        try {
            $session = session();
        } catch (\Throwable $e) {
            $session = null;
        }

        $stored = $session ? $session->get('dms_context') : null;
        $stored = is_array($stored) ? $stored : array();

        $requestUserId = $this->positiveDmsRequestInt(array('user_id', 'factor_user_id', 'external_user_id', 'main_user_id', 'app_user_id'));
        $requestIdentity = $this->firstDmsRequestString(array('email', 'user_email', 'external_email', 'appuser', 'appusername'));
        $requestEmail = filter_var($requestIdentity, FILTER_VALIDATE_EMAIL) ? strtolower($requestIdentity) : '';
        $requestNonce = $this->firstDmsRequestString(array('dms_nonce', 'bridge_nonce'));

        $bridgeUserId = $session ? (int) ($session->get('dms_bridge_user_id') ?: 0) : 0;
        $bridgeEmail = $session ? strtolower(trim((string) ($session->get('dms_bridge_email') ?: ''))) : '';
        $bridgeNonce = $session ? trim((string) ($session->get('dms_bridge_nonce') ?: '')) : '';
        $bridgeIssuedAt = $session ? (int) ($session->get('dms_bridge_issued_at') ?: 0) : 0;
        $bridgeMaxAge = max(300, (int) (getenv('DMS_BRIDGE_TTL_SECONDS') ?: 28800)); // Default: 8 hours.
        $bridgeFresh = $bridgeIssuedAt > 0 && $bridgeIssuedAt <= time()
            && (time() - $bridgeIssuedAt) <= $bridgeMaxAge;
        $bridgeEmailMatches = $requestEmail === '' || $bridgeEmail === ''
            || strcasecmp($requestEmail, $bridgeEmail) === 0;
        $bridgeValid = $requestNonce !== '' && $bridgeNonce !== '' && $bridgeFresh
            && hash_equals($bridgeNonce, $requestNonce)
            && $requestUserId > 0 && $bridgeUserId === $requestUserId
            && $bridgeEmailMatches;

        // Resolve the actual company-website identity independently of DMS bridge
        // cache keys. A stale dms_bridge_user_id from a previous login must never
        // override the active website session (this caused owner 177 to be denied
        // after an employee had used DMS in the same browser).
        $websiteSessionIdentity = $this->resolveWebsiteSessionIdentity($session);
        $sessionWebsiteUserId = (int) ($websiteSessionIdentity['user_id'] ?? 0);
        $sessionWebsiteEmail = strtolower(trim((string) ($websiteSessionIdentity['email'] ?? '')));

        $legacyRequestMatchesSession = ($requestUserId > 0 && $sessionWebsiteUserId > 0 && $requestUserId === $sessionWebsiteUserId)
            && ($requestEmail === '' || $sessionWebsiteEmail === '' || strcasecmp($requestEmail, $sessionWebsiteEmail) === 0);

        // A previously cached DMS context belongs to exactly one Factor user. Drop
        // it immediately when the website account changes.
        $storedFactorUserId = (int) ($stored['factor_user_id'] ?? $stored['user_id'] ?? 0);
        if ($requestUserId > 0 && $storedFactorUserId > 0 && $requestUserId !== $storedFactorUserId) {
            $stored = array();
            if ($session) {
                $session->remove('dms_context');
                $session->remove('dms_context_cached_at');
            }
        }

        /*
         * Internal DMS page/API requests must reuse the identity that was already
         * verified when the shell opened. The company website and /API/V1 can use
         * different PHP session scopes on AMPPS, so re-checking the website session
         * here can incorrectly replace an employee with the previous account or
         * return HTTP 403.
         *
         * Account switching is handled above by the explicit user_id/appuser values
         * on the new shell request. Therefore a request without a new identity hint
         * is always bound to the existing verified DMS context.
         */
        $hasRequestIdentityHint = $requestUserId > 0 || $requestEmail !== '' || $requestNonce !== '';
        if (!$hasRequestIdentityHint && !empty($stored['can_login']) && $storedFactorUserId > 0) {
            // Brand/branch selectors are accepted only when they already belong to
            // the verified user's cached company/branch lists.
            $brandHint = $this->positiveDmsRequestInt(array('brand_id', 'company_id'));
            $branchHint = $this->positiveDmsRequestInt(array('branch_id'));

            if ($brandHint > 0) {
                $allowedBrandIds = array();
                foreach ((array) ($stored['companies'] ?? array()) as $company) {
                    if (is_array($company) && (int) ($company['id'] ?? 0) > 0) {
                        $allowedBrandIds[] = (int) $company['id'];
                    }
                }
                if (in_array($brandHint, $allowedBrandIds, true)) {
                    $stored['brand_id'] = $brandHint;
                }
            }

            if ($branchHint > 0) {
                foreach ((array) ($stored['branches'] ?? array()) as $branch) {
                    if (!is_array($branch) || (int) ($branch['id'] ?? 0) !== $branchHint) {
                        continue;
                    }
                    $branchBrandId = (int) ($branch['brand_id'] ?? $branch['company_id'] ?? 0);
                    if ($branchBrandId <= 0 || $branchBrandId === (int) ($stored['brand_id'] ?? 0)) {
                        $stored['branch_id'] = $branchHint;
                        $stored['branch_name'] = (string) ($branch['branch_name'] ?? $branch['name'] ?? ($stored['branch_name'] ?? ''));
                    }
                    break;
                }
            }

            $stored['identity_source'] = (string) (($stored['identity_source'] ?? '') ?: 'main_user_api_session_cache');
            $stored = $this->refreshCachedDmsRolePermissions($stored);
            return $this->rememberDmsContext($stored, $session);
        }

        if ($bridgeValid) {
            $factorUserId = $requestUserId;
            $email = $requestEmail !== '' ? $requestEmail : $bridgeEmail;
        } elseif (($requestUserId > 0 || $requestEmail !== '') && $legacyRequestMatchesSession) {
            // Legacy links are accepted only when they match the authenticated website session.
            // A user cannot become another DMS user merely by editing query-string values.
            $factorUserId = $requestUserId;
            $email = $requestEmail !== '' ? $requestEmail : $sessionWebsiteEmail;
        } elseif ($requestUserId > 0 || $requestEmail !== '') {
            // URL values are only identity hints. The Main User API action=me must
            // confirm that they belong to the authenticated website session. They
            // are never trusted by themselves.
            $factorUserId = $requestUserId;
            $email = $requestEmail;
        } elseif (!empty($stored['can_login']) && (int) ($stored['factor_user_id'] ?? $stored['user_id'] ?? 0) > 0) {
            $factorUserId = (int) ($stored['factor_user_id'] ?? $stored['user_id']);
            $email = strtolower(trim((string) ($stored['email'] ?? '')));
        } else {
            $factorUserId = $sessionWebsiteUserId;
            $email = $sessionWebsiteEmail;
        }

        // Finance / HRMS / Procurement launcher style:
        // ?user_id=&appuser= is enough to resolve the Factor user from factor_db
        // when the website session cookie is not visible to the standalone User API.
        // If a real website session exists for a *different* user, ignore the URL id.
        $launcherBridge = false;
        if ($requestUserId > 0 && ($requestEmail !== '' || $requestNonce !== '')) {
            if ($sessionWebsiteUserId <= 0 || $sessionWebsiteUserId === $requestUserId) {
                $launcherBridge = true;
            }
        }

        $context = $this->emptyDmsContext($factorUserId, $email);
        if ($factorUserId <= 0 && $email === '') {
            $context['access_message'] = 'No authenticated company website user was supplied to DMS.';
            return $this->rememberDmsContext($context, $session);
        }

        try {
            $identityResult = $this->resolveMainUserApiIdentity(
                $factorUserId,
                $email,
                ($bridgeValid || $legacyRequestMatchesSession || $launcherBridge),
                $session
            );
            if (empty($identityResult['success'])) {
                $context['access_message'] = (string) ($identityResult['message'] ?? 'The authenticated website user could not be resolved through the Main User API.');
                return $this->rememberDmsContext($context, $session);
            }

            $factorRow = is_array($identityResult['user'] ?? null) ? $identityResult['user'] : array();
            if (empty($factorRow)) {
                $context['access_message'] = 'The Main User API did not return a website user record.';
                return $this->rememberDmsContext($context, $session);
            }
            if (!$this->isFactorUserActive($factorRow)) {
                $context['access_message'] = 'This website user is inactive, deleted, blocked, or login-disabled.';
                return $this->rememberDmsContext($context, $session);
            }

            $factor = $this->normalizeFactorUserRow($factorRow);

            // When the Main User API returns only profile fields, preserve a role/admin
            // flag already present in the authenticated website session. This hint is
            // accepted only when the session user ID matches the API user ID, so a URL
            // parameter cannot promote another account.
            $resolvedFactorUserId = (int) ($factor['id'] ?? 0);
            if ($sessionWebsiteUserId > 0 && $resolvedFactorUserId === $sessionWebsiteUserId) {
                $sessionRoleHint = strtolower(trim((string) ($websiteSessionIdentity['user_type'] ?? '')));
                if (!empty($websiteSessionIdentity['is_admin'])) {
                    $factor['is_admin'] = 1;
                    $factor['user_type'] = 'admin';
                } elseif ($sessionRoleHint !== ''
                    && in_array(strtolower((string) ($factor['user_type'] ?? 'employee')), array('', 'employee', 'user', 'staff'), true)) {
                    $factor['user_type'] = $sessionRoleHint;
                }
            }

            $factorUserId = (int) ($factor['id'] ?? 0);
            if ($factorUserId <= 0) {
                $context['access_message'] = 'The Main User API returned an invalid user identifier.';
                return $this->rememberDmsContext($context, $session);
            }

            // If both values were supplied they must resolve to the same factor_db row.
            if ($email !== '' && !empty($factor['email']) && strcasecmp($email, (string) $factor['email']) !== 0) {
                $context['access_message'] = 'The DMS link email does not match the authenticated Main User API account.';
                return $this->rememberDmsContext($context, $session);
            }

            $localUser = $this->syncDmsUserFromFactor($factor);
            $accessStatus = strtolower(trim((string) ($localUser['access_status'] ?? 'active')));
            if (in_array($accessStatus, array('inactive', 'blocked', 'disabled', 'suspended', 'denied'), true)) {
                $context['access_message'] = 'DMS access is disabled for this user.';
                return $this->rememberDmsContext(array_merge($context, $this->factorUserContextFields($factor)), $session);
            }

            $brandHint = $this->positiveDmsRequestInt(array('brand_id', 'company_id'));
            $branchHint = $this->positiveDmsRequestInt(array('branch_id'));
            $factorBrandHint = $this->dmsRequestFactorCode(array('brand_id', 'brand_code', 'company_id'));
            $factorBranchHint = $this->dmsRequestFactorCode(array('branch_id', 'branch_code'));
            $dmsLaunch = (new \App\Services\Factor\FactorModuleLaunchService())->fill($factorUserId, array('documents'), $factorBrandHint, $factorBranchHint);
            if ($factorBrandHint === '' && !empty($dmsLaunch['brand_id'])) {
                $factorBrandHint = (string) $dmsLaunch['brand_id'];
                if ($factorBranchHint === '') {
                    $factorBranchHint = (string) $dmsLaunch['branch_id'];
                }
            }

            // Prefer Factor brand/branch codes + local dms_tenant_factor_map.
            $identityGate = (new \App\Services\Dms\DmsIdentityAccessService())->resolve(
                $factorUserId,
                (string) ($factor['email'] ?? $email),
                $factorBrandHint,
                $factorBranchHint,
                $brandHint,
                $branchHint
            );

            $erpMembership = array();
            if (!empty($identityGate['allowed'])) {
                $erpMembership = array(
                    'brand_id' => (string) ($identityGate['brand_id'] ?? ''),
                    'branch_id' => (string) ($identityGate['branch_id'] ?? ''),
                    'local_company_id' => (int) ($identityGate['company_id'] ?? 0),
                    'erp_user_id' => (int) ($identityGate['erp_user_id'] ?? $identityGate['factor_user_id'] ?? $factorUserId),
                    'brand_name' => (string) ($identityGate['brand_name'] ?? ''),
                    'brand_code' => (string) ($identityGate['brand_id'] ?? $identityGate['brand_code'] ?? ''),
                    'branch_name' => '',
                    'is_erp_admin' => !empty($identityGate['is_erp_admin']),
                    'companies' => isset($identityGate['companies']) ? $identityGate['companies'] : array(),
                    'allowed_brand_ids' => isset($identityGate['allowed_brand_ids']) ? $identityGate['allowed_brand_ids'] : array(),
                    'denial_reason' => '',
                    'access_level' => (string) ($identityGate['access_level'] ?? ''),
                );
            } else {
                $context['access_message'] = (string) ($identityGate['deny_message'] ?? 'ACCESS DENIED: Factor DMS access and the local DMS brand map do not match.');
                return $this->rememberDmsContext(array_merge($context, $this->factorUserContextFields($factor), array(
                    'can_login' => 0,
                    'status' => 'denied',
                    'denial_reason' => (string) ($identityGate['denial_reason'] ?? 'access_denied_erp_module_access_inactive'),
                    'erp_user_id' => (int) ($identityGate['erp_user_id'] ?? 0),
                    'brand_id' => (string) ($identityGate['brand_id'] ?? ''),
                    'branch_id' => (string) ($identityGate['branch_id'] ?? ''),
                )), $session);
            }

            $brandId = strtoupper(trim((string) ($erpMembership['brand_id'] ?? '')));
            $branchId = trim((string) ($erpMembership['branch_id'] ?? ''));

            if ($brandId === '' || $branchId === '') {
                $context['access_message'] = 'No company/brand context is available for this user. DMS access is denied until the Factor brand and the local DMS map match.';
                return $this->rememberDmsContext(array_merge($context, $this->factorUserContextFields($factor), array(
                    'can_login' => 0,
                    'status' => 'denied',
                    'erp_user_id' => (int) ($erpMembership['erp_user_id'] ?? 0),
                    'denial_reason' => (string) ($identityGate['denial_reason'] ?? 'access_denied_local_brand_mismatch'),
                )), $session);
            }
            // Persist resolved brand onto dms_users so later Factor syncs do not wipe it.
            $this->persistDmsUserBrandContext((int) ($localUser['id'] ?? 0), $brandId, $branchId, $erpMembership);

            // Enrich display fields from ERP when Factor profile is sparse.
            if (!empty($erpMembership['brand_name']) && trim((string) ($factor['brand_name'] ?? '')) === '') {
                $factor['brand_name'] = (string) $erpMembership['brand_name'];
            }
            if (!empty($erpMembership['brand_code']) && trim((string) ($factor['brand_code'] ?? '')) === '') {
                $factor['brand_code'] = (string) $erpMembership['brand_code'];
            }
            if (!empty($erpMembership['branch_name']) && trim((string) ($factor['branch_name'] ?? '')) === '') {
                $factor['branch_name'] = (string) $erpMembership['branch_name'];
            }

            // Roles/admin flags come from erp_db only. Factor provides personal profile fields.
            if (!empty($erpMembership['is_erp_admin'])) {
                $factor['is_admin'] = 1;
                $factor['user_type'] = 'admin';
            } else {
                $factor['is_admin'] = 0;
            }

            $roleAssignment = $this->resolveLocalDmsRoleAssignment($factor, $localUser, $brandId, $branchId, $erpMembership);
            $roleKey = (string) ($roleAssignment['role_key'] ?? 'employee');
            $roleName = $this->dmsRoleLabel($roleKey);
            $isAdmin = $this->isDmsAdminRole($roleKey) || !empty($erpMembership['is_erp_admin']);
            $permissions = $this->resolveFactorDmsPermissions($factorUserId, $roleKey, $isAdmin, $brandId, $branchId, $erpMembership);
            $canLogin = !empty($permissions) || $isAdmin;
            $allowedPages = $this->resolveAllowedDmsPages($permissions, $roleKey, $canLogin);

            $brandName = trim((string) (($erpMembership['brand_name'] ?? '') ?: ($localUser['brand_name'] ?? '') ?: ($factor['brand_name'] ?? '') ?: (getenv('DMS_COMPANY_NAME') ?: 'Company')));
            $branchName = trim((string) (($erpMembership['branch_name'] ?? '') ?: ($localUser['branch_name'] ?? '') ?: ($factor['branch_name'] ?? '') ?: 'Main Branch'));
            $departmentId = (int) (($localUser['department_id'] ?? 0) ?: ($factor['department_id'] ?? 0) ?: ($erpMembership['department_id'] ?? 0));
            $departmentName = trim((string) (($localUser['department_name'] ?? '') ?: ($factor['department_name'] ?? '') ?: ($erpMembership['department_name'] ?? '')));
            $designationName = trim((string) (($localUser['designation_name'] ?? '') ?: ($factor['designation_name'] ?? '') ?: ($erpMembership['designation_name'] ?? '')));

            $companies = !empty($erpMembership['companies']) && is_array($erpMembership['companies'])
                ? $erpMembership['companies']
                : array(array(
                    'id' => $brandId,
                    'name' => $brandName,
                    'brand' => $brandName,
                    'code' => (string) (($erpMembership['brand_code'] ?? '') ?: ($localUser['brand_code'] ?? '') ?: ($factor['brand_code'] ?? '')),
                    'logo' => (string) (($localUser['brand_logo_path'] ?? '') ?: ($factor['brand_logo_path'] ?? '')),
                    'status' => 'active',
                ));
            $branches = array(array(
                'id' => $branchId,
                'company_id' => $brandId,
                'brand_id' => $brandId,
                'name' => $branchName,
                'branch_name' => $branchName,
                'code' => (string) (($localUser['branch_code'] ?? '') ?: ($factor['branch_code'] ?? '')),
                'status' => 'active',
            ));

            $context = array_merge($context, $this->factorUserContextFields($factor), array(
                'can_login' => $canLogin ? 1 : 0,
                'status' => $canLogin ? 'active' : 'denied',
                'access_message' => $canLogin ? '' : 'No active DMS permissions are assigned to this user.',
                'identity_source' => (string) (($identityResult['source'] ?? 'main_user_api') . (!empty($erpMembership['erp_user_id']) ? '+erp_membership' : '')),
                'identity_verified_at' => $this->nowDateTime(),
                'user_id' => $factorUserId,
                'factor_user_id' => $factorUserId,
                'external_user_id' => $factorUserId,
                'main_user_id' => $factorUserId,
                'dms_user_id' => (int) ($localUser['id'] ?? 0),
                'erp_user_id' => (int) ($erpMembership['erp_user_id'] ?? 0),
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'local_company_id' => (int) ($erpMembership['local_company_id'] ?? 0),
                'department_id' => $departmentId,
                'designation_id' => (int) (($localUser['designation_id'] ?? 0) ?: ($factor['designation_id'] ?? 0)),
                'brand_name' => $brandName,
                'brand_code' => (string) (($erpMembership['brand_code'] ?? '') ?: ($localUser['brand_code'] ?? '') ?: ($factor['brand_code'] ?? '')),
                'brand_logo_path' => (string) (($localUser['brand_logo_path'] ?? '') ?: ($factor['brand_logo_path'] ?? '')),
                'branch_name' => $branchName,
                'branch_code' => (string) (($localUser['branch_code'] ?? '') ?: ($factor['branch_code'] ?? '')),
                'department_name' => $departmentName,
                'designation_name' => $designationName,
                'job_title' => (string) ($factor['job_title'] ?? $designationName),
                'role_title' => (string) ($factor['role_title'] ?? ''),
                'access_level' => (string) ($roleAssignment['access_level'] ?? $roleKey),
                'assigned_source' => (string) ($roleAssignment['assigned_source'] ?? 'main_user_api'),
                'role' => $roleKey,
                'role_key' => $roleKey,
                'role_name' => $roleName,
                'role_keys' => array($roleKey),
                'permissions' => $permissions,
                'is_admin' => $isAdmin ? 1 : 0,
                'companies' => $companies,
                'branches' => $branches,
                'allowed_pages' => $allowedPages,
                'module_key' => 'dms',
            ));

            // Persist ERP-resolved company onto the local DMS profile cache.
            if ((int) ($localUser['id'] ?? 0) > 0 && $this->tableExists('dms_users')) {
                try {
                    $this->dmsDb()->table('dms_users')->where('id', (int) $localUser['id'])->update(array(
                        'brand_id' => $brandId,
                        'branch_id' => trim((string) $branchId) !== '' ? $branchId : null,
                        'brand_name' => $brandName,
                        'brand_code' => (string) (($erpMembership['brand_code'] ?? '') ?: ($localUser['brand_code'] ?? '')),
                        'branch_name' => $branchName,
                        'department_name' => $departmentName,
                        'designation_name' => $designationName,
                        'updated_at' => $this->nowDateTime(),
                    ));
                } catch (\Throwable $e) {
                    log_message('warning', 'DMS local brand sync from ERP failed: ' . $e->getMessage());
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS Main User API authentication context failed: ' . $e->getMessage());
            $context['access_message'] = 'Unable to verify DMS access through the Main User API: ' . $e->getMessage();
        }

        return $this->rememberDmsContext($context, $session);
    }



    /**
     * Read the authoritative company website identity from CI session and native
     * PHP session values. DMS bridge keys are intentionally excluded here; they
     * are validated separately with their nonce.
     *
     * @param mixed $session
     * @return array{user_id:int,email:string}
     */
    protected function resolveWebsiteSessionIdentity($session = null)
    {
        $containers = array();
        $topLevel = array();

        if ($session) {
            foreach (array(
                'external_user_id', 'main_user_id', 'login_user_id',
                'factor_user_id', 'app_user_id', 'user_id', 'id',
                'email', 'user_email', 'external_email', 'appuser', 'appusername'
            ) as $key) {
                try {
                    $value = $session->get($key);
                    if ($value !== null && $value !== '') { $topLevel[$key] = $value; }
                } catch (\Throwable $e) {
                    // Continue with native session values.
                }
            }

            foreach (array('login_user', 'user', 'auth_user', 'logged_in_user', 'userdata', 'user_data', 'profile', 'account') as $key) {
                try {
                    $value = $session->get($key);
                    if (is_array($value) || is_object($value)) { $containers[] = $value; }
                } catch (\Throwable $e) {
                    // Ignore unavailable nested values.
                }
            }
        }

        if (!empty($_SESSION) && is_array($_SESSION)) {
            $containers[] = $_SESSION;
            foreach (array('login_user', 'user', 'auth_user', 'logged_in_user', 'userdata', 'user_data', 'profile', 'account') as $key) {
                if (isset($_SESSION[$key]) && (is_array($_SESSION[$key]) || is_object($_SESSION[$key]))) {
                    $containers[] = $_SESSION[$key];
                }
            }
        }

        array_unshift($containers, $topLevel);

        $userId = 0;
        $email = '';
        $isAdmin = false;
        $userType = '';
        foreach ($containers as $container) {
            $row = is_object($container) ? get_object_vars($container) : (is_array($container) ? $container : array());
            if (empty($row)) { continue; }

            if ($userId <= 0) {
                foreach (array('external_user_id', 'main_user_id', 'login_user_id', 'factor_user_id', 'app_user_id', 'user_id', 'id') as $key) {
                    $candidate = isset($row[$key]) ? (int) $row[$key] : 0;
                    if ($candidate > 0) { $userId = $candidate; break; }
                }
            }

            if ($email === '') {
                foreach (array('email', 'user_email', 'external_email', 'appuser', 'appusername', 'username') as $key) {
                    $candidate = isset($row[$key]) ? strtolower(trim((string) $row[$key])) : '';
                    if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_EMAIL)) { $email = $candidate; break; }
                }
            }

            if (!$isAdmin) {
                foreach (array('is_admin', 'admin', 'is_owner', 'owner', 'is_super_admin', 'super_admin') as $key) {
                    if (!array_key_exists($key, $row)) { continue; }
                    $candidate = $row[$key];
                    if ($candidate === true || (is_numeric($candidate) && (int) $candidate === 1)
                        || in_array(strtolower(trim((string) $candidate)), array('yes', 'true', 'admin', 'owner'), true)) {
                        $isAdmin = true;
                        break;
                    }
                }
            }

            if ($userType === '') {
                foreach (array('user_type', 'role_key', 'role', 'user_role', 'account_type', 'access_level') as $key) {
                    if (!array_key_exists($key, $row) || is_array($row[$key]) || is_object($row[$key])) { continue; }
                    $candidate = strtolower(trim((string) $row[$key]));
                    if ($candidate !== '') { $userType = $candidate; break; }
                }
            }

            if ($userId > 0 && $email !== '' && ($isAdmin || $userType !== '')) { break; }
        }

        return array(
            'user_id' => $userId,
            'email' => $email,
            'is_admin' => $isAdmin ? 1 : 0,
            'user_type' => $userType,
        );
    }


    protected function factorIdentityConfig()
    {
        try {
            if (class_exists('\\Config\\DmsIdentity')) { return config('DmsIdentity'); }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS identity config could not be loaded: ' . $e->getMessage());
        }
        return null;
    }


    /**
     * @return DmsMainUserApiService
     */
    protected function mainUserApiService()
    {
        if ($this->dmsMainUserApi instanceof DmsMainUserApiService) {
            return $this->dmsMainUserApi;
        }

        $this->dmsMainUserApi = new DmsMainUserApiService($this->factorIdentityConfig());
        return $this->dmsMainUserApi;
    }

    /**
     * Resolve a website identity through the supplied DMS User API proxy.
     *
     * A valid session-bound dashboard bridge is resolved first through the
     * protected action=user endpoint. Without a bridge, action=me remains the
     * authoritative website-session path.
     *
     * @param int $expectedUserId
     * @param string $expectedEmail
     * @param bool $verifiedLookupAllowed
     * @param mixed $session
     * @return array
     */
    protected function resolveMainUserApiIdentity($expectedUserId, $expectedEmail, $verifiedLookupAllowed, $session = null)
    {
        $expectedUserId = (int) $expectedUserId;
        $expectedEmail = strtolower(trim((string) $expectedEmail));
        $service = $this->mainUserApiService();

        /*
         * A session-bound dashboard bridge has already proved that the user ID was
         * issued by the authenticated website session. Resolve that exact user by
         * the protected server-to-server endpoint first. This intentionally avoids
         * action=me because the standalone /API/V1 PHP scripts can use a different
         * session handler/path from CodeIgniter on AMPPS.
         */
        if ($verifiedLookupAllowed && $expectedUserId > 0) {
            $byId = $service->userById($expectedUserId);
            if (!empty($byId['success']) && !empty($byId['user']) && is_array($byId['user'])) {
                $user = $byId['user'];
                $normalized = $this->normalizeFactorUserRow($user);
                $resolvedId = (int) ($normalized['id'] ?? 0);
                $resolvedEmail = strtolower(trim((string) ($normalized['email'] ?? '')));

                if ($resolvedId > 0 && $resolvedId === $expectedUserId) {
                    if ($expectedEmail === '' || $resolvedEmail === '' || strcasecmp($expectedEmail, $resolvedEmail) === 0) {
                        return array(
                            'success' => true,
                            'user' => $user,
                            'source' => 'main_user_api_verified_bridge',
                            'status_code' => (int) ($byId['status_code'] ?? 200),
                        );
                    }
                    return array(
                        'success' => false,
                        'message' => 'The verified DMS bridge email does not match the Main User API account.',
                        'status_code' => 403,
                    );
                }
            }

            // Verified launcher bridge: resolve the same way Finance/HRMS do when the
            // HTTP user API is unavailable — read the website user from factor_db(2).
            $factorFallback = $this->loadFactorDbUserForVerifiedBridge($expectedUserId, $expectedEmail);
            if (!empty($factorFallback['success'])) {
                return $factorFallback;
            }

            return array(
                'success' => false,
                'message' => (string) (($byId['message'] ?? '') ?: 'The verified DMS bridge user could not be resolved through the Main User API or factor_db.'),
                'status_code' => (int) ($byId['status_code'] ?? 401),
            );
        }

        // When no bridge was supplied, action=me remains the first path.
        $me = $service->currentUser();
        if (!empty($me['success']) && !empty($me['user']) && is_array($me['user'])) {
            $user = $me['user'];
            $normalized = $this->normalizeFactorUserRow($user);
            $resolvedId = (int) ($normalized['id'] ?? 0);
            $resolvedEmail = strtolower(trim((string) ($normalized['email'] ?? '')));

            if ($expectedUserId > 0 && $resolvedId > 0 && $expectedUserId !== $resolvedId) {
                return array(
                    'success' => false,
                    'message' => 'The DMS link user does not match the authenticated website session. Reopen DMS from the current user dashboard.',
                );
            }

            if ($expectedEmail !== '' && $resolvedEmail !== '' && strcasecmp($expectedEmail, $resolvedEmail) !== 0) {
                return array(
                    'success' => false,
                    'message' => 'The DMS link email does not match the authenticated website session.',
                );
            }

            return array(
                'success' => true,
                'user' => $user,
                'source' => 'main_user_api_me',
                'status_code' => (int) ($me['status_code'] ?? 200),
            );
        }

        /*
         * Finance-style fallback: standalone /API/V1 often cannot see the CI session
         * cookie on AMPPS, so action=me returns "No factor_db user could be resolved
         * from the active session." Resolve the launcher user_id from factor_db2
         * (and/or the protected user-by-id API) exactly like other ERP modules.
         */
        if ($expectedUserId > 0) {
            $byId = $service->userById($expectedUserId);
            if (!empty($byId['success']) && !empty($byId['user']) && is_array($byId['user'])) {
                $normalized = $this->normalizeFactorUserRow($byId['user']);
                $resolvedId = (int) ($normalized['id'] ?? 0);
                $resolvedEmail = strtolower(trim((string) ($normalized['email'] ?? '')));
                if ($resolvedId === $expectedUserId
                    && ($expectedEmail === '' || $resolvedEmail === '' || strcasecmp($expectedEmail, $resolvedEmail) === 0)) {
                    return array(
                        'success' => true,
                        'user' => $byId['user'],
                        'source' => 'main_user_api_user_id_fallback',
                        'status_code' => (int) ($byId['status_code'] ?? 200),
                    );
                }
            }

            $factorFallback = $this->loadFactorDbUserForVerifiedBridge($expectedUserId, $expectedEmail);
            if (!empty($factorFallback['success'])) {
                $factorFallback['source'] = 'factor_db_launcher_fallback';
                return $factorFallback;
            }
        }

        $identity = $this->factorIdentityConfig();
        $allowDirectFallback = !empty($identity->allowDirectDatabaseFallback);
        if ($allowDirectFallback && ($expectedUserId > 0 || $expectedEmail !== '')) {
            try {
                $factorDb = $this->factorDb();
                $factorTable = $this->detectFactorUserTable($factorDb);
                if ($factorTable !== '') {
                    $row = $this->loadFactorUserRow($factorDb, $factorTable, $expectedUserId, $expectedEmail);
                    if (!empty($row)) {
                        return array(
                            'success' => true,
                            'user' => $row,
                            'source' => 'direct_factor_db_emergency_fallback',
                            'status_code' => 200,
                        );
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'DMS emergency factor_db fallback failed: ' . $e->getMessage());
            }
        }

        $message = trim((string) ($me['message'] ?? ''));
        if ($message === '') {
            $message = 'The authenticated website user could not be resolved through the DMS User API.';
        }

        return array(
            'success' => false,
            'message' => $message,
            'status_code' => (int) ($me['status_code'] ?? 401),
        );
    }

    protected function factorDb()
    {
        $identity = $this->factorIdentityConfig();
        $configuredDatabase = trim((string) (getenv('FACTOR_DB_DATABASE') ?: getenv('DMS_FACTOR_DB_DATABASE') ?: ($identity->database ?? 'factor_db2')));
        $fallbacks = is_array($identity->databaseFallbacks ?? null) ? $identity->databaseFallbacks : array('factor_db2', 'factor_db');
        $databases = array_values(array_unique(array_filter(array_merge(array($configuredDatabase), $fallbacks, array('factor_db2', 'factor_db')))));
        $lastError = '';

        // Prefer an explicit factor connection. This prevents a DMS default connection
        // from being mistaken for the company identity database merely because it has a
        // generic table named users.
        foreach ($databases as $database) {
            try {
                $config = array(
                    'DSN' => '',
                    'hostname' => getenv('FACTOR_DB_HOST') ?: '127.0.0.1',
                    'username' => getenv('FACTOR_DB_USERNAME') ?: 'root',
                    'password' => getenv('FACTOR_DB_PASSWORD') !== false ? (string) getenv('FACTOR_DB_PASSWORD') : 'mysql',
                    'database' => $database,
                    'DBDriver' => 'MySQLi',
                    'DBPrefix' => '',
                    'pConnect' => false,
                    'DBDebug' => (ENVIRONMENT !== 'production'),
                    'charset' => 'utf8mb4',
                    'DBCollat' => 'utf8mb4_unicode_ci',
                    'swapPre' => '',
                    'encrypt' => false,
                    'compress' => false,
                    'strictOn' => false,
                    'failover' => array(),
                    'port' => (int) (getenv('FACTOR_DB_PORT') ?: 3306),
                );
                $db = \Config\Database::connect($config, false);
                if ($this->detectFactorUserTable($db) !== '') { return $db; }
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
            }
        }

        // Some installations already define factor_db as the application default and
        // do not expose separate credentials. Use it only after explicit candidates fail.
        try {
            $default = \Config\Database::connect();
            if ($this->detectFactorUserTable($default) !== '') { return $default; }
        } catch (\Throwable $e) {
            $lastError = $e->getMessage();
        }

        throw new \RuntimeException('Unable to connect to factor_db user storage.' . ($lastError !== '' ? ' ' . $lastError : ''));
    }

    protected function detectFactorUserTable($db)
    {
        $identity = $this->factorIdentityConfig();
        $configured = trim((string) (getenv('DMS_FACTOR_USER_TABLE') ?: ''));
        $configuredCandidates = is_array($identity->userTableCandidates ?? null)
            ? $identity->userTableCandidates : array('users', 'app_users', 'user_details', 'factor_users', 'efactor_users');
        $candidates = array_values(array_unique(array_filter(array_merge(array($configured), $configuredCandidates))));
        foreach ($candidates as $table) {
            try { if ($db->tableExists($table)) { return $table; } } catch (\Throwable $e) { /* try next */ }
        }
        return '';
    }

    protected function factorTableFields($db, $table)
    {
        try { return array_map('strtolower', $db->getFieldNames($table)); } catch (\Throwable $e) { return array(); }
    }

    protected function firstExistingFactorColumn(array $fields, array $candidates)
    {
        foreach ($candidates as $candidate) {
            if (in_array(strtolower($candidate), $fields, true)) { return $candidate; }
        }
        return '';
    }

    protected function loadFactorUserRow($db, $table, $userId, $email)
    {
        $fields = $this->factorTableFields($db, $table);
        $idColumns = array();
        foreach (array('id', 'user_id', 'factor_user_id', 'external_user_id', 'main_user_id') as $column) {
            if (in_array($column, $fields, true)) { $idColumns[] = $column; }
        }
        $emailColumns = array();
        foreach (array('email', 'user_email', 'external_email', 'username') as $column) {
            if (in_array($column, $fields, true)) { $emailColumns[] = $column; }
        }
        if (empty($idColumns) && empty($emailColumns)) { return array(); }

        $row = array();
        if ((int) $userId > 0 && !empty($idColumns)) {
            $builder = $db->table($table)->groupStart();
            foreach ($idColumns as $index => $column) {
                if ($index === 0) { $builder->where($column, (int) $userId); }
                else { $builder->orWhere($column, (int) $userId); }
            }
            $row = $builder->groupEnd()->limit(1)->get()->getRowArray() ?: array();
        }
        if (empty($row) && $email !== '' && !empty($emailColumns)) {
            $builder = $db->table($table)->groupStart();
            foreach ($emailColumns as $index => $column) {
                if ($index === 0) { $builder->where('LOWER(' . $column . ')', strtolower($email)); }
                else { $builder->orWhere('LOWER(' . $column . ')', strtolower($email)); }
            }
            $row = $builder->groupEnd()->limit(1)->get()->getRowArray() ?: array();
        }
        return $row;
    }

    protected function isFactorUserActive(array $row)
    {
        foreach (array('deleted', 'is_deleted') as $column) {
            if (array_key_exists($column, $row) && (int) $row[$column] === 1) { return false; }
        }
        foreach (array('disable_login', 'login_disabled', 'is_login_disabled') as $column) {
            if (array_key_exists($column, $row) && (int) $row[$column] === 1) { return false; }
        }
        foreach (array('is_active', 'active', 'can_login') as $column) {
            if (array_key_exists($column, $row) && (int) $row[$column] === 0) { return false; }
        }
        foreach (array('status', 'user_status', 'account_status') as $column) {
            if (!array_key_exists($column, $row)) { continue; }
            $value = strtolower(trim((string) $row[$column]));
            if (in_array($value, array('inactive', 'blocked', 'disabled', 'deleted', 'suspended', 'rejected', '0'), true)) { return false; }
        }
        return true;
    }

    protected function normalizeFactorUserRow(array $row)
    {
        $value = function (array $keys, $default = '') use ($row) {
            foreach ($keys as $key) {
                if (array_key_exists($key, $row) && $row[$key] !== null && trim((string) $row[$key]) !== '') { return $row[$key]; }
            }
            return $default;
        };
        $id = (int) $value(array('id', 'user_id', 'factor_user_id', 'external_user_id', 'main_user_id'), 0);
        $email = strtolower(trim((string) $value(array('email', 'user_email', 'external_email', 'username'), '')));
        $firstName = trim((string) $value(array('first_name', 'firstname', 'firstName'), ''));
        $lastName = trim((string) $value(array('last_name', 'lastname', 'lastName'), ''));
        $name = trim((string) $value(array('display_name', 'full_name', 'name', 'user_name'), trim($firstName . ' ' . $lastName)));
        if ($name === '') { $name = $email !== '' ? $email : ('User ' . $id); }
        $rawRoleValue = $value(array(
            'user_type', 'role_key', 'role', 'user_role', 'system_role',
            'account_type', 'access_level', 'type', 'role_title'
        ), 'employee');
        if (is_array($rawRoleValue)) {
            $rawRoleValue = $rawRoleValue['role_key'] ?? $rawRoleValue['key'] ?? $rawRoleValue['name'] ?? 'employee';
        } elseif (is_object($rawRoleValue)) {
            $rawRoleValue = $rawRoleValue->role_key ?? $rawRoleValue->key ?? $rawRoleValue->name ?? 'employee';
        }
        $rawRole = strtolower(trim((string) $rawRoleValue));

        $adminValue = $value(array(
            'is_admin', 'admin', 'is_owner', 'owner', 'is_super_admin', 'super_admin'
        ), 0);
        $isAdminFlag = $adminValue === true
            || (is_numeric($adminValue) && (int) $adminValue === 1)
            || in_array(strtolower(trim((string) $adminValue)), array('yes', 'true', 'admin', 'owner'), true);
        $isAdmin = $isAdminFlag || in_array($rawRole, array(
            'owner', 'admin', 'administrator', 'superadmin', 'super_admin',
            'system', 'brand_admin', 'erp_owner', 'dms_admin'
        ), true);

        $brandId = strtoupper(trim((string) $value(array('brand_id'), '')));
        $branchId = strtoupper(trim((string) $value(array('branch_id'), '')));
        // Numeric legacy company/location identifiers are not Factor organisation IDs.
        // Leave them unresolved instead of overwriting a verified canonical DMS scope.
        if ($brandId !== '' && !preg_match('/^BR[A-Z0-9]+$/', $brandId)) {
            $brandId = '';
        }
        if ($branchId !== '' && !preg_match('/^BH[A-Z0-9]+$/', $branchId)) {
            $branchId = '';
        }

        return array(
            'id' => $id,
            'email' => $email,
            'name' => $name,
            'display_name' => $name,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => (string) $value(array('phone', 'mobile', 'phone_number', 'contact_no'), ''),
            'profile_photo_path' => (string) $value(array('profile_photo_path', 'profile_image', 'photo', 'avatar'), ''),
            'user_type' => $rawRole !== '' ? $rawRole : 'employee',
            'is_admin' => $isAdmin ? 1 : 0,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'department_id' => (int) $value(array('department_id', 'dept_id'), 0),
            'designation_id' => (int) $value(array('designation_id'), 0),
            'brand_name' => (string) $value(array('brand_name', 'company_name'), ''),
            'brand_code' => (string) $value(array('brand_code', 'company_code'), ''),
            'brand_logo_path' => (string) $value(array('brand_logo_path', 'company_logo', 'logo_path'), ''),
            'branch_name' => (string) $value(array('branch_name', 'location_name'), ''),
            'branch_code' => (string) $value(array('branch_code', 'location_code'), ''),
            'department_name' => (string) $value(array('department_name', 'department', 'dept_name', 'department_title'), ''),
            'designation_name' => (string) $value(array('designation_name', 'designation', 'job_title', 'title'), ''),
            'job_title' => (string) $value(array('job_title', 'designation_name', 'designation', 'title'), ''),
            'role_title' => (string) $value(array('role_title', 'role_name', 'roles_title', 'r.title'), ''),
            'status' => (string) $value(array('status', 'user_status', 'account_status'), 'active'),
            'can_login' => (int) $value(array('can_login', 'is_active', 'active'), 1),
            'disable_login' => (int) $value(array('disable_login', 'login_disabled', 'is_login_disabled'), 0),
            'deleted' => (int) $value(array('deleted', 'is_deleted'), 0),
        );
    }

    protected function factorUserContextFields(array $factor)
    {
        return array(
            'name' => (string) ($factor['name'] ?? 'Website User'),
            'display_name' => (string) ($factor['display_name'] ?? $factor['name'] ?? 'Website User'),
            'email' => (string) ($factor['email'] ?? ''),
            'phone' => (string) ($factor['phone'] ?? ''),
            'profile_photo_url' => (string) ($factor['profile_photo_path'] ?? ''),
            'profile_photo_path' => (string) ($factor['profile_photo_path'] ?? ''),
            'user_type' => (string) ($factor['user_type'] ?? 'employee'),
        );
    }

    protected function syncDmsUserFromFactor(array $factor)
    {
        if (!$this->tableExists('dms_users')) { return array(); }
        $db = $this->dmsDb();
        $factorUserId = (int) ($factor['id'] ?? 0);
        $existing = $db->table('dms_users')->where('factor_user_id', $factorUserId)->limit(1)->get()->getRowArray() ?: array();
        $now = $this->nowDateTime();
        $data = array(
            'factor_user_id' => $factorUserId,
            'email' => (string) ($factor['email'] ?? ''),
            'display_name' => (string) ($factor['display_name'] ?? $factor['name'] ?? ''),
            'phone' => (string) ($factor['phone'] ?? ''),
            'profile_photo_path' => (string) ($factor['profile_photo_path'] ?? ''),
            'factor_user_type' => (string) ($factor['user_type'] ?? 'employee'),
            // Never wipe an existing canonical scope with an empty Factor profile value.
            'brand_id' => (string) (($factor['brand_id'] ?? '') !== '' ? $factor['brand_id'] : ($existing['brand_id'] ?? '')),
            'branch_id' => (string) (($factor['branch_id'] ?? '') !== '' ? $factor['branch_id'] : ($existing['branch_id'] ?? '')),
            'department_id' => (int) (($factor['department_id'] ?? 0) ?: ($existing['department_id'] ?? 0)),
            'designation_id' => (int) (($factor['designation_id'] ?? 0) ?: ($existing['designation_id'] ?? 0)),
            'brand_name' => (string) (($factor['brand_name'] ?? '') !== '' ? $factor['brand_name'] : ($existing['brand_name'] ?? '')),
            'brand_code' => (string) (($factor['brand_code'] ?? '') !== '' ? $factor['brand_code'] : ($existing['brand_code'] ?? '')),
            'brand_logo_path' => (string) (($factor['brand_logo_path'] ?? '') !== '' ? $factor['brand_logo_path'] : ($existing['brand_logo_path'] ?? '')),
            'branch_name' => (string) (($factor['branch_name'] ?? '') !== '' ? $factor['branch_name'] : ($existing['branch_name'] ?? '')),
            'branch_code' => (string) (($factor['branch_code'] ?? '') !== '' ? $factor['branch_code'] : ($existing['branch_code'] ?? '')),
            'department_name' => (string) (($factor['department_name'] ?? '') !== '' ? $factor['department_name'] : ($existing['department_name'] ?? '')),
            'designation_name' => (string) (($factor['designation_name'] ?? '') !== '' ? $factor['designation_name'] : ($existing['designation_name'] ?? '')),
            'identity_source' => 'main_user_api',
            'source_status' => (string) ($factor['status'] ?? $factor['user_status'] ?? ''),
            'source_can_login' => $this->isFactorUserActive($factor) ? 1 : 0,
            'source_deleted' => (int) ($factor['deleted'] ?? $factor['is_deleted'] ?? 0),
            'last_verified_at' => $now,
            'last_synced_at' => $now,
            'last_login_at' => $now,
            'updated_at' => $now,
        );
        $data = $this->filterDmsTableColumns('dms_users', $data);
        if (!empty($existing)) {
            $db->table('dms_users')->where('id', (int) $existing['id'])->update($data);
        } else {
            $data['access_status'] = 'active';
            $data['created_at'] = $now;
            $db->table('dms_users')->insert($this->filterDmsTableColumns('dms_users', $data));
        }
        return $db->table('dms_users')->where('factor_user_id', $factorUserId)->limit(1)->get()->getRowArray() ?: $existing;
    }

    /**
     * Resolve the DMS operating role for the verified Factor user.
     *
     * Priority:
     * 1. Factor website owner / is_admin => always dms_admin (cannot be demoted by stale rows)
     * 2. Active primary row in dms_user_roles (admin-granted DMS role)
     * 3. dms_users.role_key when set by an admin assignment
     * 4. Derive from Factor identity fields (user_type, job_title, role_title, department)
     *
     * factor_db remains the identity source; dms_db stores the admin-managed DMS role.
     */
    /**
     * Re-apply admin-assigned roles/permissions onto a cached DMS context so
     * Settings role changes take effect without forcing a full re-login.
     */
    protected function refreshCachedDmsRolePermissions(array $stored)
    {
        $factorUserId = (int) ($stored['factor_user_id'] ?? $stored['user_id'] ?? 0);
        if ($factorUserId <= 0) {
            return $stored;
        }

        $wasFactorAdmin = ((string) ($stored['assigned_source'] ?? '') === 'main_user_api_admin')
            || (!empty($stored['is_admin']) && in_array((string) ($stored['assigned_source'] ?? ''), array('main_user_api_admin', 'main_user_api'), true)
                && $this->isDmsAdminRole((string) ($stored['role_key'] ?? '')));

        $factor = array(
            'id' => $factorUserId,
            'is_admin' => $wasFactorAdmin ? 1 : 0,
            'user_type' => (string) ($stored['user_type'] ?? 'employee'),
            'department_name' => (string) ($stored['department_name'] ?? ''),
            'designation_name' => (string) ($stored['designation_name'] ?? ''),
            'job_title' => (string) ($stored['job_title'] ?? $stored['designation_name'] ?? ''),
            'role_title' => (string) ($stored['role_title'] ?? ''),
        );

        $localUser = array(
            'id' => (int) ($stored['dms_user_id'] ?? 0),
            'role_key' => (string) ($stored['role_key'] ?? ''),
            'brand_id' => strtoupper(trim((string) ($stored['brand_id'] ?? ''))),
            'branch_id' => trim((string) ($stored['branch_id'] ?? '')),
            'department_name' => (string) ($stored['department_name'] ?? ''),
            'designation_name' => (string) ($stored['designation_name'] ?? ''),
        );

        $brandId = $localUser['brand_id'];
        $branchId = $localUser['branch_id'];
        $erpMembership = array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'local_company_id' => (int) ($stored['local_company_id'] ?? 0),
            'erp_user_id' => (int) ($stored['erp_user_id'] ?? $factorUserId),
            'is_erp_admin' => (string) ($stored['assigned_source'] ?? '') === 'erp_owner_admin' ? 1 : 0,
            'has_dms_module' => $this->erpUserHasDmsModuleAccess(
                (int) ($stored['erp_user_id'] ?? $factorUserId),
                $brandId
            ) ? 1 : 0,
        );
        if (!empty($erpMembership['is_erp_admin'])) {
            $factor['is_admin'] = 1;
        } else {
            $factor['is_admin'] = 0;
        }

        $roleAssignment = $this->resolveLocalDmsRoleAssignment(
            $factor,
            $localUser,
            $brandId,
            $branchId,
            $erpMembership
        );
        $roleKey = (string) ($roleAssignment['role_key'] ?? 'employee');
        $isAdmin = $this->isDmsAdminRole($roleKey) || !empty($erpMembership['is_erp_admin']);
        $permissions = $this->resolveFactorDmsPermissions(
            $factorUserId,
            $roleKey,
            $isAdmin,
            $brandId,
            $branchId,
            $erpMembership
        );
        $canLogin = !empty($permissions) || $isAdmin;
        $allowedPages = $this->resolveAllowedDmsPages($permissions, $roleKey, $canLogin);

        $stored['role'] = $roleKey;
        $stored['role_key'] = $roleKey;
        $stored['role_name'] = $this->dmsRoleLabel($roleKey);
        $stored['role_keys'] = array($roleKey);
        $stored['access_level'] = (string) ($roleAssignment['access_level'] ?? $roleKey);
        $stored['assigned_source'] = (string) ($roleAssignment['assigned_source'] ?? ($stored['assigned_source'] ?? ''));
        $stored['permissions'] = $permissions;
        $stored['is_admin'] = $isAdmin ? 1 : 0;
        $stored['allowed_pages'] = $allowedPages;
        $stored['can_login'] = $canLogin ? 1 : 0;
        $stored['status'] = $canLogin ? 'active' : 'denied';
        $stored['access_message'] = $canLogin ? '' : 'No active DMS permissions are assigned to this user.';

        return $stored;
    }

    /**
     * Resolve DMS operating role.
     * Priority: erp_db roles → dms_user_roles → employee.
     * Factor identity fields are NOT used for role elevation.
     *
     * @param array $factor
     * @param array $localUser
     * @param string $brandId
     * @param string $branchId
     * @param array $erpMembership
     * @return array
     */
    protected function resolveLocalDmsRoleAssignment(array $factor, array $localUser, $brandId, $branchId, array $erpMembership = array())
    {
        $factorUserId = (int) ($factor['id'] ?? ($erpMembership['erp_user_id'] ?? 0));
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);

        if ($factorUserId > 0 && $brandId !== '' && $branchId !== '' && $this->factorBrandOwner($factorUserId, $brandId, $branchId, 'documents')) {
            return array(
                'role_key' => 'owner',
                'access_level' => 'owner',
                'assigned_source' => 'factor_brand_owner',
            );
        }

        $assigned = $this->loadAssignedDmsRole($factorUserId, $brandId, $branchId);
        if (!empty($assigned['role_key'])) {
            return $assigned;
        }

        $localRole = $this->canonicalDmsRoleKey((string) ($localUser['role_key'] ?? ''));
        if ($localRole !== '' && $localRole !== 'employee') {
            return array(
                'role_key' => $localRole,
                'access_level' => $localRole === 'dms_admin' ? 'admin' : $localRole,
                'assigned_source' => 'dms_users_role_key',
            );
        }

        return array(
            'role_key' => 'employee',
            'access_level' => 'employee',
            'assigned_source' => 'erp_default_employee',
        );
    }

    /**
     * Map erp_db roles / module access into a DMS role_key.
     *
     * @param int   $factorUserId
     * @param string $brandId
     * @param string $branchId
     * @param array $erpMembership
     * @return array
     */
    protected function resolveErpDmsRoleAssignment($factorUserId, $brandId, $branchId, array $erpMembership = array())
    {
        $factorUserId = (int) $factorUserId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        if ($factorUserId <= 0) {
            return array();
        }

        if (!empty($erpMembership['is_erp_admin'])) {
            return array(
                'role_key' => 'dms_admin',
                'access_level' => 'admin',
                'assigned_source' => 'erp_owner_admin',
            );
        }

        try {
            $db = $this->erpDb();
            if (!$this->erpTableExists($db, 'erp_users')) {
                return array();
            }

            $erpUser = $db->table('erp_users')->where('status', 'active')->groupStart()
                ->where('id', $factorUserId)->orWhere('external_user_id', $factorUserId)
                ->groupEnd()->orderBy('id', 'ASC')->get()->getRowArray();
            if (empty($erpUser['id'])) {
                return array();
            }
            $erpUserId = (int) $erpUser['id'];

            $roleKeys = array();
            if ($this->erpTableExists($db, 'erp_user_roles') && $this->erpTableExists($db, 'erp_roles')) {
                $roleBuilder = $db->table('erp_user_roles ur')
                    ->select('r.role_key, r.role_name')
                    ->join('erp_roles r', 'r.id = ur.role_id', 'left')
                    ->where('ur.user_id', $erpUserId);
                if ($brandId !== '') {
                    $roleBuilder->groupStart()
                        ->where('ur.brand_id', $brandId)
                        ->orWhere('ur.brand_id', '')
                        ->orWhere('ur.brand_id', null)
                        ->groupEnd();
                }
                foreach ($roleBuilder->limit(50)->get()->getResultArray() as $rr) {
                    $rk = strtolower(trim((string) ($rr['role_key'] ?? '')));
                    if ($rk !== '') {
                        $roleKeys[] = $rk;
                    }
                }
            }

            // Self-service employee roles first (hrms_employee contains "hr"/"hrms"
            // and must never elevate to dms_hr via substring matching).
            foreach ($roleKeys as $rk) {
                if ($this->isErpSelfServiceEmployeeRole($rk)) {
                    return array(
                        'role_key' => 'employee',
                        'access_level' => 'employee',
                        'assigned_source' => 'erp_role:' . $rk,
                    );
                }
            }

            foreach ($roleKeys as $rk) {
                if (in_array($rk, array('erp_owner', 'owner', 'admin', 'administrator', 'superadmin', 'super_admin', 'brand_admin'), true)
                    || preg_match('/(^|_)(owner|admin|administrator)(_|$)/', $rk)) {
                    return array(
                        'role_key' => 'dms_admin',
                        'access_level' => 'admin',
                        'assigned_source' => 'erp_role:' . $rk,
                    );
                }
            }

            foreach ($roleKeys as $rk) {
                if ($this->isErpHrOperatorRole($rk)) {
                    return array(
                        'role_key' => 'dms_hr',
                        'access_level' => 'dms_hr',
                        'assigned_source' => 'erp_role:' . $rk,
                    );
                }
            }

            foreach ($roleKeys as $rk) {
                if ($this->isErpManagerOperatorRole($rk)) {
                    return array(
                        'role_key' => 'dms_manager',
                        'access_level' => 'dms_manager',
                        'assigned_source' => 'erp_role:' . $rk,
                    );
                }
            }

            // Active DMS module access without a mapped ERP role → employee operator.
            if (!empty($erpMembership['has_dms_module']) || $this->erpUserHasDmsModuleAccess($erpUserId, $brandId)) {
                return array(
                    'role_key' => 'employee',
                    'access_level' => 'employee',
                    'assigned_source' => 'erp_module_access_dms',
                );
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS ERP role resolve failed: ' . $e->getMessage());
        }

        return array();
    }

    protected function factorBrandOwner($userId, $brandId, $branchId, $moduleKey)
    {
        $class = 'App\\Services\\Factor\\FactorModuleAccessService';
        if (!class_exists($class, false)) {
            $file = APPPATH . 'Services/Factor/FactorModuleAccessService.php';
            if (is_file($file)) {
                require_once $file;
            }
        }
        if (!class_exists($class, false)) {
            return false;
        }
        try {
            return (new $class())->ultimateOwner((int) $userId, (string) $brandId, (string) $branchId, (string) $moduleKey);
        } catch (\Throwable $e) {
            log_message('error', 'Factor owner check skipped: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param int $erpUserId
     * @param string $brandId
     * @return bool
     */
    protected function erpUserHasDmsModuleAccess($erpUserId, $brandId = 0)
    {
        $erpUserId = (int) $erpUserId;
        $brandId = strtoupper(trim((string) $brandId));
        if ($erpUserId <= 0) {
            return false;
        }
        try {
            $service = new \App\Services\Factor\FactorModuleAccessService();
            $keys = array('dms', 'documents', 'document');
            if ($brandId === '') {
                foreach ($service->listAuthorized($erpUserId) as $row) {
                    if (in_array(strtolower((string) ($row['module_key'] ?? '')), $keys, true)) {
                        return true;
                    }
                }
                return false;
            }
            foreach ($keys as $key) {
                $decision = $service->check($erpUserId, $brandId, '', $key);
                if (!empty($decision['allowed'])) {
                    return true;
                }
            }
            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Load an active admin-assigned DMS role for a Factor user.
     */
    protected function loadAssignedDmsRole($factorUserId, $brandId, $branchId)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0 || !$this->tableExists('dms_user_roles')) {
            return array();
        }

        try {
            $db = $this->dmsDb();
            $brandId = strtoupper(trim((string) $brandId));
            $branchId = trim((string) $branchId);
            if ($brandId === '') {
                return array();
            }

            $builder = $db->table('dms_user_roles')
                ->where('factor_user_id', $factorUserId)
                ->where('status', 'active')
                ->where('is_primary', 1)
                ->groupStart()
                    ->where('brand_id', $brandId)
                    ->orWhere('brand_id', null)
                    ->orWhere('brand_id', '')
                ->groupEnd()
                ->orderBy('brand_id', 'DESC')
                ->orderBy('branch_id', 'DESC')
                ->orderBy('id', 'DESC');
            $rows = $builder->limit(5)->get()->getResultArray();
            foreach ($rows as $row) {
                $rowBrand = strtoupper(trim((string) ($row['brand_id'] ?? '')));
                $rowBranch = trim((string) ($row['branch_id'] ?? ''));
                if ($rowBrand !== '' && $rowBrand !== $brandId) {
                    continue;
                }
                if ($rowBranch !== '' && $branchId !== '' && $rowBranch !== $branchId) {
                    continue;
                }
                $roleKey = $this->canonicalDmsRoleKey((string) ($row['role_key'] ?? ''));
                if ($roleKey === '') {
                    continue;
                }
                return array(
                    'role_key' => $roleKey,
                    'access_level' => (string) (($row['access_level'] ?? '') ?: ($roleKey === 'dms_admin' ? 'admin' : $roleKey)),
                    'assigned_source' => (string) (($row['assigned_source'] ?? '') ?: 'dms_user_roles'),
                );
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS assigned role lookup failed: ' . $e->getMessage());
        }

        return array();
    }

    /**
     * Map Main User API identity fields into the DMS operating role.
     * Priority: owner/admin -> HR -> manager/head -> approver/auditor -> employee.
     */
    protected function deriveDmsRoleFromFactorIdentity(array $factor)
    {
        $sourceRole = strtolower(trim((string) ($factor['user_type'] ?? 'employee')));
        $department = strtolower(trim((string) ($factor['department_name'] ?? '')));
        $designation = strtolower(trim((string) ($factor['designation_name'] ?? '')));
        $jobTitle = strtolower(trim((string) ($factor['job_title'] ?? '')));
        $roleTitle = strtolower(trim((string) ($factor['role_title'] ?? '')));
        $combined = trim($sourceRole . ' ' . $department . ' ' . $designation . ' ' . $jobTitle . ' ' . $roleTitle);

        if (!empty($factor['is_admin'])
            || in_array($sourceRole, array('owner', 'admin', 'administrator', 'superadmin', 'super_admin', 'system'), true)
            || preg_match('/\b(owner|super\s*admin|system\s*admin)\b/i', $combined)) {
            return 'dms_admin';
        }

        // HR is checked before manager so a title such as "HR Manager" stays
        // within the HR document scope instead of receiving company-wide manager access.
        if (preg_match('/\b(hr|hrms|human\s*resources?|people\s*operations?|people\s*ops|talent|recruit(?:er|ment)?|payroll)\b/i', $combined)) {
            return 'dms_hr';
        }

        if (preg_match('/\b(manager|management|head|lead|supervisor|director|chief|hod)\b/i', $combined)) {
            return 'dms_manager';
        }

        if (preg_match('/\b(approver|reviewer)\b/i', $combined)) {
            return 'approver';
        }

        if (preg_match('/\b(auditor|audit|compliance)\b/i', $combined)) {
            return 'auditor';
        }

        return 'employee';
    }

    protected function resolveFactorDmsPermissions($factorUserId, $roleKey, $isAdmin, $brandId = '', $branchId = '', array $erpMembership = array())
    {
        if ($isAdmin || $this->isDmsAdminRole($roleKey) || !empty($erpMembership['is_erp_admin'])) {
            return array('*');
        }

        $set = array();
        $denied = array();
        $hasConfiguredPermissions = false;
        $factorUserId = (int) $factorUserId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);

        // Primary: erp_db permissions (Finance/HRMS style), including dms.* and erp-wide keys.
        $erpPerms = $this->loadErpDmsPermissionKeys($factorUserId, $brandId, $branchId);
        if (!empty($erpPerms)) {
            $hasConfiguredPermissions = true;
            foreach ($erpPerms as $key) {
                $set[$key] = true;
            }
            // ERP owner-style wildcards.
            if (in_array('*', $erpPerms, true) || in_array('dms.*', $erpPerms, true) || in_array('erp.*', $erpPerms, true)) {
                return array('*');
            }
        }

        if ($this->tableExists('dms_role_permissions')) {
            $rows = $this->dmsDb()->table('dms_role_permissions')
                ->select('permission_key, is_allowed')->where('role_key', $roleKey)->where('status', 'active')->get()->getResultArray();
            if (!empty($rows)) { $hasConfiguredPermissions = true; }
            foreach ($rows as $row) {
                $key = trim((string) ($row['permission_key'] ?? ''));
                if ($key === '') { continue; }
                if (!empty($row['is_allowed'])) { $set[$key] = true; unset($denied[$key]); }
                else { unset($set[$key]); $denied[$key] = true; }
            }
        }

        if ($this->tableExists('dms_user_permissions')) {
            $rows = $this->dmsDb()->table('dms_user_permissions')
                ->select('permission_key, is_allowed')->where('user_id', $factorUserId)->where('status', 'active')
                ->groupStart()->where('expires_at', null)->orWhere('expires_at >=', $this->nowDateTime())->groupEnd()
                ->get()->getResultArray();
            if (!empty($rows)) { $hasConfiguredPermissions = true; }
            foreach ($rows as $row) {
                $key = trim((string) ($row['permission_key'] ?? ''));
                if ($key === '') { continue; }
                if (!empty($row['is_allowed'])) { $set[$key] = true; unset($denied[$key]); }
                else { unset($set[$key]); $denied[$key] = true; }
            }
        }

        // Safe defaults only when neither ERP nor DMS permission matrices are seeded.
        if (!$hasConfiguredPermissions) {
            foreach ($this->fallbackDmsPermissionKeys($roleKey) as $key) { $set[$key] = true; }
        }

        // Employees/managers/HR must be able to share upward even when ERP matrices
        // omit dms.sharing.share. Explicit denies in dms_*_permissions still win.
        // Peer policy blocks employee→employee; this only restores the Share action.
        $roleNorm = strtolower(trim((string) $roleKey));
        if (in_array($roleNorm, array('employee', 'dms_hr', 'dms_manager', 'approver'), true)
            && empty($denied['dms.sharing.share'])) {
            $set['dms.sharing.view'] = true;
            $set['dms.sharing.share'] = true;
        }

        return array_values(array_keys($set));
    }

    /**
     * Load permission keys from erp_db for the DMS module (and erp-wide).
     *
     * @param int $factorUserId
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    protected function loadErpDmsPermissionKeys($factorUserId, $brandId, $branchId = '')
    {
        $factorUserId = (int) $factorUserId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        if ($factorUserId <= 0 || $brandId === '') {
            return array();
        }

        try {
            if (class_exists('\\App\\Models\\ERP\\ERPBaseModel')) {
                $erp = new \App\Models\ERP\ERPBaseModel();
                if (method_exists($erp, 'getUserPermissions')) {
                    $keys = $erp->getUserPermissions($factorUserId, $brandId, $branchId, 'dms');
                    if (is_array($keys) && !empty($keys)) {
                        return array_values(array_unique(array_map('strval', $keys)));
                    }
                    // Also accept ERP-wide permissions when DMS-specific rows are absent.
                    $keys = $erp->getUserPermissions($factorUserId, $brandId, $branchId, null);
                    if (is_array($keys) && !empty($keys)) {
                        $mapped = array();
                        foreach ($keys as $key) {
                            $key = (string) $key;
                            if ($key === '*' || strpos($key, 'dms.') === 0 || strpos($key, 'erp.') === 0) {
                                $mapped[] = $key;
                            }
                        }
                        if (!empty($mapped)) {
                            return array_values(array_unique($mapped));
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS ERP permission load failed: ' . $e->getMessage());
        }

        return array();
    }

    protected function filterDmsTableColumns($table, array $data)
    {
        try {
            $fields = $this->dmsDb()->getFieldNames($table);
            return array_intersect_key($data, array_flip($fields));
        } catch (\Throwable $e) {
            return $data;
        }
    }
    protected function emptyDmsContext($externalUserId = 0, $email = '')
    {
        return array(
            'can_login' => 0,
            'status' => 'denied',
            'access_message' => 'DMS access denied.',
            'user_id' => 0,
            'erp_user_id' => 0,
            'factor_user_id' => (int) $externalUserId,
            'identity_source' => 'main_user_api',
            'identity_verified_at' => null,
            'external_user_id' => (int) $externalUserId,
            'main_user_id' => (int) $externalUserId,
            'name' => 'Unknown Website User',
            'display_name' => 'Unknown Website User',
            'email' => (string) $email,
            'phone' => '',
            'profile_photo_url' => '',
            'profile_photo_path' => '',
            'user_type' => '',
            'role' => 'employee',
            'role_key' => 'employee',
            'role_name' => 'Employee',
            'access_level' => '',
            'brand_id' => '',
            'branch_id' => '',
            'local_company_id' => 0,
            'department_id' => 0,
            'designation_id' => 0,
            'brand_name' => '',
            'brand_code' => '',
            'branch_name' => '',
            'branch_code' => '',
            'department_name' => '',
            'designation_name' => '',
            'permissions' => array(),
            'is_admin' => 0,
            'companies' => array(),
            'branches' => array(),
            'allowed_pages' => array(),
        );
    }


    protected function positiveDmsRequestInt(array $keys)
    {
        foreach ($keys as $key) {
            $value = (int) ($this->request->getGet($key) ?: $this->request->getPost($key));
            if ($value > 0) { return $value; }
        }
        return 0;
    }

    protected function firstDmsRequestString(array $keys)
    {
        foreach ($keys as $key) {
            $value = trim((string) ($this->request->getGet($key) ?: $this->request->getPost($key)));
            if ($value !== '') { return $value; }
        }
        return '';
    }

    /**
     * Read Factor brand/branch codes from request (non-numeric strings only).
     */
    protected function dmsRequestFactorCode(array $keys)
    {
        foreach ($keys as $key) {
            $value = trim((string) ($this->request->getGet($key) ?: $this->request->getPost($key)));
            if ($value !== '' && !ctype_digit($value)) {
                return strtoupper($value);
            }
        }
        return '';
    }

    protected function rememberDmsContext(array $context, $session = null)
    {
        $this->dmsContext = $context;
        if ($session) {
            $session->set('dms_context', $context);
            $session->set('dms_context_cached_at', time());
            if (!empty($context['can_login'])) {
                $session->set(array(
                    'dms_user_id' => (int) ($context['dms_user_id'] ?? 0),
                    'dms_external_user_id' => (int) ($context['external_user_id'] ?? 0),
                    'dms_factor_user_id' => (int) ($context['factor_user_id'] ?? $context['user_id'] ?? 0),
                    'dms_factor_email' => (string) ($context['email'] ?? ''),
                    'dms_role_key' => (string) ($context['role_key'] ?? 'employee'),
                    'dms_brand_id' => (string) ($context['brand_id'] ?? ''),
                    'dms_branch_id' => (string) ($context['branch_id'] ?? ''),
                    'dms_local_company_id' => (int) ($context['local_company_id'] ?? 0),
                ));
            }
        }
        return $context;
    }







    /**
     * ERP self-service roles (employee dossier access only — not HR operators).
     */
    protected function isErpSelfServiceEmployeeRole($roleKey)
    {
        $rk = strtolower(trim((string) $roleKey));
        if ($rk === '') {
            return false;
        }
        if (in_array($rk, array('employee', 'staff', 'user', 'hrms_employee', 'erp_employee', 'dms_employee'), true)) {
            return true;
        }
        // e.g. hrms_employee, crm_employee — never treat as HR/manager operators.
        return (bool) preg_match('/(^|_)employee(_|$)/', $rk);
    }

    /**
     * ERP HR operator roles (can see HRMS module queues). Excludes *_employee.
     */
    protected function isErpHrOperatorRole($roleKey)
    {
        $rk = strtolower(trim((string) $roleKey));
        if ($rk === '' || $this->isErpSelfServiceEmployeeRole($rk)) {
            return false;
        }
        if (in_array($rk, array('dms_hr', 'hr', 'hrms', 'hr_manager', 'hr_admin', 'hr_officer', 'human_resources', 'people', 'people_ops'), true)) {
            return true;
        }
        // Tokenized hr/hrms only — never substring of "hrms_employee".
        return (bool) preg_match('/(^|_)(hr|hrms)(_|$)/', $rk);
    }

    /**
     * ERP manager operator roles. Excludes *_employee.
     */
    protected function isErpManagerOperatorRole($roleKey)
    {
        $rk = strtolower(trim((string) $roleKey));
        if ($rk === '' || $this->isErpSelfServiceEmployeeRole($rk)) {
            return false;
        }
        if (in_array($rk, array('dms_manager', 'manager', 'management', 'supervisor', 'hod', 'director', 'department_manager'), true)) {
            return true;
        }
        return (bool) preg_match('/(^|_)(manager|head|lead|supervisor)(_|$)/', $rk);
    }

    protected function canonicalDmsRoleKey($roleKey)
    {
        $roleKey = strtolower(trim((string) $roleKey));
        if ($this->isErpSelfServiceEmployeeRole($roleKey)) {
            return 'employee';
        }
        $aliases = array(
            'admin' => 'dms_admin',
            'administrator' => 'dms_admin',
            'owner' => 'dms_admin',
            'erp_owner' => 'dms_admin',
            'brand_admin' => 'dms_admin',
            'superadmin' => 'dms_admin',
            'super_admin' => 'dms_admin',
            'manager' => 'dms_manager',
            'management' => 'dms_manager',
            'department_manager' => 'dms_manager',
            'hr' => 'dms_hr',
            'hrms' => 'dms_hr',
            'human_resources' => 'dms_hr',
            'hr_manager' => 'dms_hr',
            'staff' => 'employee',
            'user' => 'employee',
            'hrms_employee' => 'employee',
        );
        if (isset($aliases[$roleKey])) { return $aliases[$roleKey]; }
        return in_array($roleKey, array('dms_admin','dms_manager','dms_hr','approver','auditor','employee'), true)
            ? $roleKey : '';
    }


    protected function dmsRoleLabel($roleKey)
    {
        $labels = array(
            'owner' => 'Owner',
            'dms_admin' => 'DMS Administrator',
            'dms_manager' => 'DMS Manager',
            'dms_hr' => 'HR Document Officer',
            'approver' => 'Approver',
            'auditor' => 'Auditor',
            'employee' => 'Employee',
        );
        return $labels[$roleKey] ?? ucwords(str_replace('_', ' ', (string) $roleKey));
    }


    protected function fallbackDmsPermissionKeys($roleKey)
    {
        if ($roleKey === 'dms_manager') {
            return array(
                'dms.dashboard.view',
                'dms.documents.view','dms.documents.preview','dms.documents.download','dms.documents.upload','dms.documents.edit','dms.documents.manage',
                'dms.sharing.view','dms.sharing.share',
                'dms.workflows.view','dms.workflows.manage',
                'dms.approvals.submit','dms.approvals.review','dms.approvals.approve',
                'dms.esign.send','dms.esign.sign',
                'dms.versions.view','dms.versions.compare','dms.versions.checkout','dms.versions.checkin','dms.versions.restore',
                'dms.retention.manage','dms.retention.archive','dms.retention.dispose','dms.retention.legal_hold',
                'dms.ocr.run','dms.ocr.apply',
                'dms.erp_attachments.view','dms.erp_attachments.link',
                'dms.reports.view','dms.reports.export',
                'dms.notifications.view'
            );
        }
        if ($roleKey === 'dms_hr') {
            return array(
                'dms.dashboard.view',
                'dms.documents.view','dms.documents.preview','dms.documents.download','dms.documents.upload','dms.documents.edit','dms.documents.manage',
                'dms.sharing.view','dms.sharing.share',
                'dms.workflows.view','dms.approvals.submit',
                'dms.esign.send','dms.esign.sign',
                'dms.versions.view','dms.versions.compare','dms.versions.checkout','dms.versions.checkin','dms.versions.restore',
                'dms.retention.archive',
                'dms.ocr.run','dms.ocr.apply',
                'dms.erp_attachments.view','dms.erp_attachments.link',
                'dms.notifications.view'
            );
        }
        if ($roleKey === 'approver') {
            return array('dms.dashboard.view','dms.documents.view','dms.documents.preview','dms.documents.download','dms.approvals.review','dms.approvals.approve','dms.esign.sign','dms.versions.view','dms.notifications.view');
        }
        if ($roleKey === 'auditor') {
            return array('dms.dashboard.view','dms.documents.view','dms.documents.preview','dms.documents.download','dms.versions.view','dms.audit.view','dms.reports.view','dms.notifications.view');
        }
        return array(
            'dms.dashboard.view',
            'dms.documents.view','dms.documents.preview','dms.documents.download','dms.documents.upload',
            'dms.esign.sign','dms.versions.view',
            // Employees may share their docs upward (HR / manager / owner).
            // Employee→employee shares are blocked in SharePeerPolicy.
            'dms.sharing.view','dms.sharing.share',
            'dms.notifications.view',
        );
    }


    protected function dmsPagePermissionMap()
    {
        return array(
            'dashboard' => array('dms.dashboard.view'),
            'document-library' => array('dms.documents.view'),
            'confidential-vault' => array('dms.documents.view'),
            'my-documents' => array('dms.documents.view'),
            'upload-center' => array('dms.documents.upload'),
            'folders-categories' => array('dms.documents.view'),
            'approvals' => array('dms.approvals.review','dms.approvals.approve','dms.esign.sign'),
            'workflows' => array('dms.workflows.view','dms.workflows.manage'),
            'versions' => array('dms.versions.view','dms.versions.compare','dms.documents.view'),
            'shared-documents' => array('dms.sharing.view','dms.sharing.share','dms.documents.view'),
            'expiry-retention' => array('dms.retention.manage','dms.retention.archive','dms.retention.legal_hold'),
            'archive' => array('dms.retention.archive'),
            'trash' => array('dms.documents.manage','dms.retention.dispose'),
            'audit-logs' => array('dms.audit.view','dms.reports.view','dms.settings.view'),
            'reports' => array('dms.reports.view'),
            'settings' => array('dms.settings.view','dms.settings.manage','dms.settings.permissions_manage'),
            'processing-monitor' => array('dms.processing.monitor'),
        );
    }

    protected function resolveAllowedDmsPages(array $permissions, $roleKey, $canLogin)
    {
        if (!$canLogin) { return array(); }
        if ($this->isDmsAdminRole($roleKey) || in_array('*', $permissions, true)) {
            return array_keys($this->dmsPagePermissionMap());
        }
        $allowed = array();
        foreach ($this->dmsPagePermissionMap() as $page => $keys) {
            foreach ($keys as $key) {
                if (in_array($key, $permissions, true)) { $allowed[] = $page; break; }
            }
        }
        return array_values(array_unique($allowed));
    }

    protected function hasAnyDmsPermission(array $permissions)
    {
        foreach ($permissions as $permission) {
            if ($this->hasDmsPermission($permission)) { return true; }
        }
        return false;
    }

    protected function canAccessDmsPage($pageSlug)
    {
        $ctx = $this->userContext();
        if (empty($ctx['can_login'])) { return false; }
        $pageSlug = strtolower(trim((string) $pageSlug));
        $allowed = is_array($ctx['allowed_pages'] ?? null) ? $ctx['allowed_pages'] : array();
        return in_array($pageSlug, $allowed, true);
    }

    protected function requireDmsLogin()
    {
        $ctx = $this->userContext();
        if (!empty($ctx['can_login'])) { return null; }
        $message = (string) (($ctx['access_message'] ?? '') ?: 'DMS access denied.');
        if ($this->isAjaxRequest()) { return $this->jsonError($message, 403, array('code' => 'DMS_ACCESS_DENIED')); }
        return $this->response->setStatusCode(403)->setBody($this->dmsAccessDeniedHtml($message, $ctx));
    }

    protected function requireDmsPageAccess($pageSlug)
    {
        $loginDenied = $this->requireDmsLogin();
        if ($loginDenied !== null) { return $loginDenied; }
        if ($this->canAccessDmsPage($pageSlug)) { return null; }
        return $this->permissionDenied('open_' . $pageSlug, 0);
    }

    protected function dmsAccessDeniedHtml($message, array $ctx = array())
    {
        $safeMessage = htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8');
        $userId = (int) ($ctx['external_user_id'] ?? 0);
        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>DMS access denied</title><style>body{margin:0;background:#f6f8fc;color:#172033;font-family:Arial,sans-serif}.box{max-width:720px;margin:10vh auto;padding:32px;background:#fff;border:1px solid #dfe5ef;border-radius:10px;box-shadow:0 12px 32px rgba(16,24,40,.08)}h1{margin:0 0 12px;font-size:26px}p{line-height:1.6;color:#526079}.meta{margin-top:20px;padding:14px;background:#f8fafc;border-radius:7px;font-size:13px}</style></head><body><main class="box"><h1>DMS access denied</h1><p>' . $safeMessage . '</p><div class="meta">Website / Factor user ID: ' . $userId . '<br>Expected: an active Factor website user with a Factor DMS grant for this brand, plus an active DMS role in dms_db.</div></main></body></html>';
    }


    protected function normalizeDmsPermissionKey($permission)
    {
        $key = strtolower(trim((string) $permission));
        if ($key === '') { return 'dms.documents.view'; }
        $map = array(
            'view' => 'dms.documents.view',
            'view_document' => 'dms.documents.view',
            'view_passport' => 'dms.documents.view',
            'view_metadata' => 'dms.documents.view',
            'view_versions' => 'dms.documents.view',
            'view_activity' => 'dms.documents.view',
            'preview' => 'dms.documents.preview',
            'preview_document' => 'dms.documents.preview',
            'compare_versions' => 'dms.versions.compare',
            'download' => 'dms.documents.download',
            'download_document' => 'dms.documents.download',
            'upload' => 'dms.documents.upload',
            'bulk_upload' => 'dms.documents.upload',
            'save_metadata' => 'dms.documents.edit',
            'update_metadata' => 'dms.documents.edit',
            'edit' => 'dms.documents.edit',
            'manage' => 'dms.documents.manage',
            'share' => 'dms.sharing.share',
            'share_document' => 'dms.sharing.share',
            'approve' => 'dms.approvals.approve',
            'reject' => 'dms.approvals.approve',
            'request_changes' => 'dms.approvals.approve',
            'send_approval' => 'dms.approvals.submit',
            'send_for_approval' => 'dms.approvals.submit',
            'submit_approval' => 'dms.approvals.submit',
            'sign' => 'dms.esign.sign',
            'send_esign' => 'dms.esign.send',
            'send_for_esign' => 'dms.esign.send',
            'send_reminder' => 'dms.esign.send',
            'lock' => 'dms.versions.lock',
            'checkout_document' => 'dms.versions.checkout',
            'check_out' => 'dms.versions.checkout',
            'checkout' => 'dms.versions.checkout',
            'checkin_document' => 'dms.versions.checkin',
            'check_in' => 'dms.versions.checkin',
            'checkin' => 'dms.versions.checkin',
            'cancel_checkout' => 'dms.versions.checkout',
            'restore_version' => 'dms.versions.restore',
            'archive' => 'dms.retention.archive',
            'archive_document' => 'dms.retention.archive',
            'restore_document' => 'dms.retention.archive',
            'retention_governance' => 'dms.retention.manage',
            'apply_retention_rule' => 'dms.retention.manage',
            'legal_hold' => 'dms.retention.legal_hold',
            'place_legal_hold' => 'dms.retention.legal_hold',
            'release_legal_hold' => 'dms.retention.legal_hold',
            'request_disposal' => 'dms.retention.dispose',
            'approve_disposal' => 'dms.retention.dispose',
            'reject_disposal' => 'dms.retention.dispose',
            'complete_disposal' => 'dms.retention.dispose',
            'dispose' => 'dms.retention.dispose',
            'run_ocr' => 'dms.ocr.run',
            'ocr_run' => 'dms.ocr.run',
            'apply_ocr_metadata' => 'dms.ocr.apply',
            'erp_record_link' => 'dms.erp_attachments.link',
            'erp_record_unlink' => 'dms.erp_attachments.link',
            'notifications_view' => 'dms.notifications.view',
            'notification_center' => 'dms.notifications.view',
            'notifications_manage' => 'dms.notifications.manage',
            'save_notification_rule' => 'dms.notifications.manage',
            'save_escalation_rule' => 'dms.notifications.manage',
            'send_test_notification' => 'dms.notifications.manage',
            'process_escalations' => 'dms.notifications.escalate',
            'view_email_delivery_center' => 'dms.email_delivery.view',
            'email_delivery_center' => 'dms.email_delivery.view',
            'save_smtp_profile' => 'dms.email_delivery.manage',
            'test_smtp_profile' => 'dms.email_delivery.manage',
            'process_email_queue' => 'dms.email_delivery.manage',
            'retry_failed_email' => 'dms.email_delivery.manage',
            'send_external_share_email' => 'dms.email_delivery.manage',
            'approve_external_share' => 'dms.sharing.external_approve',
            'reject_external_share' => 'dms.sharing.external_approve',
            'view_esign_evidence_center' => 'dms.esign.evidence.view',
            'esign_evidence_center' => 'dms.esign.evidence.view',
            'manage_esign_evidence' => 'dms.esign.evidence.manage',
            'rebuild_esign_evidence' => 'dms.esign.evidence.manage',
            'generate_esign_certificate' => 'dms.esign.certificate.generate',
            'verify_esign_certificate' => 'dms.esign.certificate.verify',
            'view_esign_certificate' => 'dms.esign.certificate.verify',
            'revoke_esign_certificate' => 'dms.esign.certificate.revoke',
            'pdf_generation_center' => 'dms.pdf.view',
            'generate_pdf' => 'dms.pdf.generate',
            'download_pdf' => 'dms.pdf.download',
            'process_pdf_queue' => 'dms.pdf.manage',
            'pdf_queue_process' => 'dms.pdf.manage',
            'storage_center' => 'dms.storage.view',
            'view_storage_center' => 'dms.storage.view',
            'storage_integrity' => 'dms.storage.integrity',
            'run_integrity_check' => 'dms.storage.integrity',
            'storage_cleanup' => 'dms.storage.cleanup',
            'orphan_file_scan' => 'dms.storage.cleanup',
            'storage_backup' => 'dms.storage.backup',
            'backup_manifest' => 'dms.storage.backup',
            'storage_virus_scan' => 'dms.storage.virus_scan',
            'virus_scan_placeholder' => 'dms.storage.virus_scan',
            'storage_quarantine' => 'dms.storage.quarantine',
            'quarantine_document' => 'dms.storage.quarantine',
            'production_qa' => 'dms.production_qa.view',
            'production_qa_view' => 'dms.production_qa.view',
            'production_qa_run' => 'dms.production_qa.run_tests',
            'production_qa_run_tests' => 'dms.production_qa.run_tests',
            'production_qa_run_integrations' => 'dms.production_qa.run_integrations',
            'production_qa_schema_check' => 'dms.production_qa.schema_check',
            'production_qa_deployment_checklist' => 'dms.production_qa.deployment_checklist',
            'production_qa_release_snapshot' => 'dms.production_qa.release_snapshot',
            'production_qa_export' => 'dms.production_qa.export',
            'processing_monitor' => 'dms.processing.monitor',
        );
        if (isset($map[$key])) { return $map[$key]; }
        if (strpos($key, 'dms.') === 0) { return $key; }
        if (strpos($key, '.') !== false) { return 'dms.' . $key; }
        return 'dms.documents.' . $key;
    }

    protected function hasDmsPermission($permission, $documentId = 0)
    {
        $ctx = $this->userContext();
        if (empty($ctx['can_login'])) { return false; }

        $role = strtolower(trim((string) ($ctx['role_key'] ?? $ctx['role'] ?? 'employee')));
        $userId = (int) ($ctx['user_id'] ?? 0);
        $permissionKey = $this->normalizeDmsPermissionKey($permission);
        $contextPermissions = is_array($ctx['permissions'] ?? null) ? $ctx['permissions'] : array();

        if ($this->isDmsAdminRole($role) || in_array('*', $contextPermissions, true)) { return true; }

        // DMS-local user override wins over role/ERP permissions.
        if ($this->tableExists('dms_user_permissions') && $userId > 0) {
            try {
                $row = $this->dmsDb()->table('dms_user_permissions')
                    ->where('user_id', $userId)
                    ->where('permission_key', $permissionKey)
                    ->where('status', 'active')
                    ->groupStart()->where('expires_at', null)->orWhere('expires_at >=', $this->nowDateTime())->groupEnd()
                    ->orderBy('id', 'DESC')->get()->getRowArray();
                if (!empty($row)) { return !empty($row['is_allowed']); }
            } catch (\Throwable $e) { log_message('warning', 'DMS user permission check failed: ' . $e->getMessage()); }
        }

        if (in_array($permissionKey, $contextPermissions, true)) { return true; }

        if ($this->tableExists('dms_role_permissions')) {
            try {
                $row = $this->dmsDb()->table('dms_role_permissions')
                    ->where('role_key', $role)->where('permission_key', $permissionKey)
                    ->where('status', 'active')->get()->getRowArray();
                if (!empty($row)) { return !empty($row['is_allowed']); }
            } catch (\Throwable $e) { log_message('warning', 'DMS role permission check failed: ' . $e->getMessage()); }
        }

        // Built-in role matrix when DB permission rows are missing.
        if ($this->fallbackDmsPermission($role, $permissionKey)) {
            return true;
        }

        // Factor/session admin flag (even when role_key is stale).
        if (!empty($ctx['is_admin'])) {
            return true;
        }

        return false;
    }

    protected function requireDmsPermission($permission, $actionLabel = '', $documentId = 0)
    {
        $documentId = (int) $documentId;
        if (!$this->hasDmsPermission($permission, $documentId)) {
            return $this->permissionDenied($actionLabel !== '' ? $actionLabel : $permission, $documentId);
        }

        // A module-level permission never grants access to every document. When a
        // document is involved, enforce ownership/department/share/assignment scope too.
        if ($documentId > 0) {
            $level = $this->documentLevelForPermission($permission);
            if ($level !== '' && !$this->hasDocumentPermission($documentId, $level)) {
                return $this->permissionDenied($actionLabel !== '' ? $actionLabel : $permission, $documentId);
            }
        }

        return null;
    }

    protected function documentLevelForPermission($permission)
    {
        $key = $this->normalizeDmsPermissionKey($permission);
        if (strpos($key, 'download') !== false) { return 'download'; }
        if (strpos($key, 'preview') !== false) { return 'preview'; }
        if (strpos($key, 'sharing.') !== false || strpos($key, '.share') !== false) { return 'share'; }
        if (strpos($key, 'approvals.') !== false) { return 'approve'; }
        if (strpos($key, 'esign.') !== false) { return strpos($key, '.sign') !== false ? 'sign' : 'manage'; }
        if (strpos($key, 'versions.view') !== false || strpos($key, 'versions.compare') !== false) { return 'view'; }
        if (strpos($key, 'documents.view') !== false) { return 'view'; }
        if (strpos($key, 'documents.edit') !== false) { return 'edit'; }
        if (strpos($key, 'documents.manage') !== false || strpos($key, 'versions.') !== false || strpos($key, 'retention.') !== false || strpos($key, 'ocr.') !== false || strpos($key, 'erp_attachments.link') !== false) { return 'manage'; }
        if (strpos($key, 'erp_attachments.view') !== false || strpos($key, 'pdf.view') !== false) { return 'view'; }
        if (strpos($key, 'pdf.download') !== false) { return 'download'; }
        if (strpos($key, 'pdf.generate') !== false) { return 'manage'; }
        return '';
    }

    protected function isDmsAdminRole($role)
    {
        $role = strtolower(trim((string) $role));
        return in_array($role, array('admin', 'superadmin', 'super_admin', 'dms_admin', 'owner', 'erp_owner', 'brand_admin', 'administrator'), true);
    }

    protected function fallbackDmsPermission($role, $permissionKey)
    {
        $role = strtolower((string) $role);
        $permissionKey = strtolower((string) $permissionKey);
        if ($this->isDmsAdminRole($role)) { return true; }
        if ($role === 'auditor') {
            return strpos($permissionKey, '.view') !== false || strpos($permissionKey, 'reports.') !== false || strpos($permissionKey, 'audit') !== false || $permissionKey === 'dms.documents.preview' || $permissionKey === 'dms.documents.download' || $permissionKey === 'dms.notifications.view' || $permissionKey === 'dms.email_delivery.view' || $permissionKey === 'dms.esign.certificate.verify' || $permissionKey === 'dms.pdf.view' || $permissionKey === 'dms.pdf.download' || $permissionKey === 'dms.storage.view' || $permissionKey === 'dms.storage.integrity' || $permissionKey === 'dms.storage.backup' || $permissionKey === 'dms.production_qa.view' || $permissionKey === 'dms.processing.monitor';
        }
        if ($role === 'approver') {
            return in_array($permissionKey, array('dms.dashboard.view','dms.documents.view','dms.documents.preview','dms.documents.download','dms.approvals.review','dms.approvals.approve','dms.esign.sign','dms.esign.evidence.view','dms.esign.certificate.generate','dms.esign.certificate.verify','dms.reports.view','dms.pdf.view','dms.pdf.generate','dms.pdf.download','dms.storage.view','dms.storage.integrity','dms.processing.monitor'), true);
        }
        if ($role === 'dms_manager' || strpos($role, 'manager') !== false || strpos($role, 'head') !== false || strpos($role, 'lead') !== false) {
            return !in_array($permissionKey, array('dms.settings.permissions_manage', 'dms.storage.quarantine'), true);
        }
        if ($role === 'dms_hr') {
            return in_array($permissionKey, $this->fallbackDmsPermissionKeys('dms_hr'), true);
        }
        return in_array($permissionKey, array('dms.dashboard.view','dms.documents.view','dms.documents.preview','dms.documents.download','dms.documents.upload','dms.esign.sign','dms.esign.certificate.verify','dms.erp_attachments.view','dms.notifications.view','dms.pdf.view','dms.pdf.generate','dms.pdf.download','dms.storage.view'), true);
    }

    protected function logDmsPermissionDecision($permission, $documentId, $decision, $reason = '')
    {
        if (!$this->tableExists('dms_permission_decisions')) { return false; }
        try {
            $ctx = $this->userContext();
            $this->dmsDb()->table('dms_permission_decisions')->insert(array(
                'permission_key' => $this->normalizeDmsPermissionKey($permission),
                'document_id' => (int) $documentId > 0 ? (int) $documentId : null,
                'role_key' => strtolower((string) ($ctx['role'] ?? 'employee')),
                'user_id' => (int) ($ctx['user_id'] ?? 0),
                'user_name' => (string) ($ctx['name'] ?? 'User'),
                'decision' => (string) $decision,
                'reason' => (string) $reason,
                'source' => 'controller',
                'ip_address' => (string) $this->request->getIPAddress(),
                'device_info' => (string) $this->request->getUserAgent(),
                'created_at' => $this->nowDateTime(),
            ));
            return true;
        } catch (\Throwable $e) { log_message('warning', 'DMS permission decision log failed: ' . $e->getMessage()); return false; }
    }

    protected function documentRow($documentId)
    {
        if (!$this->tableExists('dms_documents')) { return array(); }
        try { return $this->dmsDb()->table('dms_documents')->where('id', (int) $documentId)->get()->getRowArray() ?: array(); }
        catch (\Throwable $e) { return array(); }
    }
    protected function hasDocumentPermission($documentId, $level)
    {
        $ctx = $this->userContext();
        $doc = $this->documentRow($documentId);
        if (empty($doc) || empty($ctx['can_login'])) { return false; }

        $role = strtolower((string) ($ctx['role_key'] ?? $ctx['role'] ?? 'employee'));
        $userId = (int) ($ctx['user_id'] ?? 0);
        $level = strtolower(trim((string) $level));
        if ($level === '') { $level = 'view'; }

        $permissionKey = $this->normalizeDmsPermissionKey($level);
        if (!$this->hasDmsPermission($permissionKey, (int) $documentId)) { return false; }

        // Owner / DMS admin: full access across brands (same expectation as ERP owner).
        if ($this->isDmsAdminRole($role) || !empty($ctx['is_admin'])) {
            return true;
        }

        // Explicit share / access grant bypasses company lock (intentional cross-brand share).
        $explicitIds = $userId > 0 ? $this->explicitDmsDocumentIdsForUser($userId, $role) : array();
        $hasExplicitGrant = in_array((int) $documentId, $explicitIds, true);

        // Non-admin roles remain tenant-bound unless they have an explicit grant.
        $brandId = strtoupper(trim((string) ($ctx['brand_id'] ?? '')));
        $branchId = strtoupper(trim((string) ($ctx['branch_id'] ?? '')));
        $documentBrandId = strtoupper(trim((string) ($doc['brand_id'] ?? '')));
        if (!$hasExplicitGrant && $brandId !== '' && $documentBrandId !== ''
            && $documentBrandId !== $brandId) {
            $allowedBrandIds = array();
            foreach ((array) ($ctx['companies'] ?? array()) as $company) {
                $allowedBrandId = is_array($company)
                    ? strtoupper(trim((string) ($company['id'] ?? '')))
                    : strtoupper(trim((string) $company));
                if ($allowedBrandId !== '') {
                    $allowedBrandIds[] = $allowedBrandId;
                }
            }
            if (!in_array($documentBrandId, $allowedBrandIds, true)) {
                return false;
            }
        }
        $documentBranchId = strtoupper(trim((string) ($doc['branch_id'] ?? '')));
        if (!$hasExplicitGrant && $branchId !== '' && $documentBranchId !== ''
            && $documentBranchId !== $branchId) { return false; }

        // Canonical resolver is authoritative for download/edit/share/etc.
        // Legacy checks below may still grant view/preview for uncommon paths,
        // but must never re-open a denied download/edit/share decision.
        try {
            $access = new DocumentAccessService();
            $accessContext = $ctx;
            $allowed = false;
            if (in_array($level, array('view', 'preview'), true)) { $allowed = $access->canView((int) $documentId, $accessContext); }
            elseif ($level === 'download') { $allowed = $access->canDownload((int) $documentId, $accessContext); }
            elseif ($level === 'comment') { $allowed = $access->canComment((int) $documentId, $accessContext); }
            elseif ($level === 'edit') { $allowed = $access->canEdit((int) $documentId, $accessContext); }
            elseif ($level === 'share') { $allowed = $access->canShare((int) $documentId, $accessContext); }
            elseif ($level === 'approve') { $allowed = $access->canApprove((int) $documentId, $accessContext); }
            elseif ($level === 'sign') { $allowed = $access->canSign((int) $documentId, $accessContext); }
            elseif (in_array($level, array('manage', 'archive', 'delete'), true)) { $allowed = $access->canManageAccess((int) $documentId, $accessContext); }
            if ($allowed) { return true; }
            // Edit/share/manage decisions from DocumentAccessService are final so a
            // Viewer share cannot be escalated by legacy manager/owner fallbacks.
            // Download may still be granted below to assigned approvers/signers.
            if (in_array($level, array('comment', 'edit', 'share', 'manage', 'archive', 'delete'), true)) {
                return false;
            }
        } catch (\Throwable $e) {
            log_message('warning', 'Canonical DMS access resolver failed; using compatibility checks: ' . $e->getMessage());
        }

        $isReadAction = in_array($level, array('view', 'preview', 'download'), true);
        $isManager = $role === 'dms_manager' || $role === 'manager';
        $isHr = $role === 'dms_hr' || $role === 'hr';
        $isAuditor = in_array($role, array('auditor', 'dms_auditor'), true);

        // Managers may view non-sensitive tenant documents. Write/download/share
        // already decided above via DocumentAccessService.
        if ($isManager && in_array($level, array('view', 'preview'), true)) {
            $securityKey = strtolower(trim((string) ($doc['security_level'] ?? '')));
            $scopeKey = strtolower(trim((string) ($doc['document_scope'] ?? '')));
            $confKey = strtolower(trim((string) ($doc['confidentiality_level'] ?? $doc['confidentiality'] ?? '')));
            $sensitive = in_array($securityKey, array('confidential','restricted'), true)
                || $scopeKey === 'confidential'
                || strpos($confKey, 'confidential') !== false
                || strpos($confKey, 'restricted') !== false;
            if (!$sensitive || ((int) ($ctx['department_id'] ?? 0) > 0
                && (int) ($doc['department_id'] ?? 0) === (int) ($ctx['department_id'] ?? 0))) {
                return true;
            }
        }
        if ($isAuditor) { return in_array($level, array('view', 'preview'), true); }

        $isTrustedActorDocument = $this->documentMatchesTrustedActor($doc, $userId);
        $explicitIds = $this->explicitDmsDocumentIdsForUser($userId, $role);
        $hasExplicitAccess = in_array((int) $documentId, $explicitIds, true);
        $isHrDocument = $isHr && $this->isHrDocumentRow($doc, $ctx);

        $isAssignedApproval = false;
        $isAssignedSignature = false;
        try {
            if ($userId > 0 && $this->tableExists('dms_approvals')
                && $this->dmsColumnExists('dms_approvals', 'approver_user_id')) {
                $isAssignedApproval = $this->dmsDb()->table('dms_approvals')
                    ->where('document_id', (int) $documentId)
                    ->where('approver_user_id', $userId)
                    ->countAllResults() > 0;
            }
            if ($userId > 0 && $this->tableExists('dms_esign_requests')) {
                $builder = $this->dmsDb()->table('dms_esign_requests')
                    ->where('document_id', (int) $documentId);
                $builder->groupStart();
                $used = false;
                if ($this->dmsColumnExists('dms_esign_requests', 'signer_user_id')) {
                    $builder->where('signer_user_id', $userId);
                    $used = true;
                } elseif ($this->dmsColumnExists('dms_esign_requests', 'assigned_user_id')) {
                    $builder->where('assigned_user_id', $userId);
                    $used = true;
                }
                $email = strtolower(trim((string) ($ctx['email'] ?? '')));
                if ($email !== '' && $this->dmsColumnExists('dms_esign_requests', 'signer_email')) {
                    $used ? $builder->orWhere('LOWER(signer_email)', $email) : $builder->where('LOWER(signer_email)', $email);
                    $used = true;
                }
                if (!$used) { $builder->where('id', 0); }
                $builder->groupEnd();
                $isAssignedSignature = $builder->countAllResults() > 0;
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS assigned action scope failed: ' . $e->getMessage());
        }

        $security = strtolower((string) ($doc['security_level'] ?? ''));
        $scope = strtolower((string) ($doc['document_scope'] ?? ''));
        $conf = strtolower((string) ($doc['confidentiality_level'] ?? $doc['confidentiality'] ?? 'internal'));
        if ($security === '' || $security === 'public') {
            $security = strpos($conf, 'restricted') !== false ? 'restricted'
                : (strpos($conf, 'confidential') !== false ? 'confidential' : 'internal');
        }
        $isRestricted = $security === 'restricted' || strpos($conf, 'restricted') !== false;
        $isConfidential = $isRestricted || $security === 'confidential'
            || strpos($conf, 'confidential') !== false || $scope === 'confidential';

        if ($level === 'download' && isset($doc['is_download_allowed'])
            && (int) $doc['is_download_allowed'] === 0 && !$isTrustedActorDocument && !$isHrDocument) {
            return false;
        }
        if ($level === 'share' && isset($doc['is_external_share_allowed'])
            && (int) $doc['is_external_share_allowed'] === 0 && !$isTrustedActorDocument && !$isHrDocument) {
            return false;
        }

        // Explicit document permissions/access rules may grant an action, but only
        // after tenant and global role permissions have already passed.
        // View must never imply download, and preview must never imply edit.
        $permissionKeys = array($level, 'manage');
        if ($level === 'manage') { $permissionKeys[] = 'admin'; }
        if ($level === 'view') { $permissionKeys[] = 'preview'; }
        if ($level === 'preview') { $permissionKeys[] = 'view'; }

        if ($this->tableExists('dms_document_permissions')) {
            try {
                $row = $this->dmsDb()->table('dms_document_permissions')
                    ->where('document_id', (int) $documentId)
                    ->groupStart()->where('user_id', $userId)->orWhere('role_key', $role)->groupEnd()
                    ->whereIn('permission_key', array_values(array_unique($permissionKeys)))
                    ->where('is_allowed', 1)
                    ->groupStart()->where('expires_at', null)->orWhere('expires_at >=', $this->nowDateTime())->groupEnd()
                    ->get()->getRowArray();
                if (!empty($row)) { return true; }
            } catch (\Throwable $e) {
                log_message('warning', 'DMS document permission override failed: ' . $e->getMessage());
            }
        }

        if ($this->tableExists('dms_document_access')) {
            try {
                $accessLevels = array('admin', 'manage', $level);
                if ($level === 'preview') { $accessLevels[] = 'view'; }
                $row = $this->dmsDb()->table('dms_document_access')
                    ->where('document_id', (int) $documentId)
                    ->where('status', 'active')
                    ->groupStart()->where('user_id', $userId)->orWhere('role_key', $role)->groupEnd()
                    ->groupStart()
                        ->whereIn('access_level', array_values(array_unique($accessLevels)))
                        ->orWhereIn('permission_key', array_values(array_unique($permissionKeys)))
                    ->groupEnd()
                    ->groupStart()->where('expires_at', null)->orWhere('expires_at >=', $this->nowDateTime())->groupEnd()
                    ->get()->getRowArray();
                if (!empty($row)) { return true; }
            } catch (\Throwable $e) {
                log_message('warning', 'DMS document access override failed: ' . $e->getMessage());
            }
        }

        // Owner / subject identity may still unlock view/preview via legacy paths.
        // Download/edit/share already returned from DocumentAccessService above.
        if ($isTrustedActorDocument && in_array($level, array('view', 'preview'), true)) { return true; }
        if ($isHrDocument && in_array($level, array('view', 'preview'), true)) { return true; }

        if ($isAssignedApproval && in_array($level, array('view', 'preview', 'download', 'approve'), true)) {
            return true;
        }
        if ($isAssignedSignature && in_array($level, array('view', 'preview', 'download', 'sign'), true)) {
            return true;
        }
        // Explicit share/access grants view only here. Download/edit must already
        // have passed DocumentAccessService (Viewer + allow_download=0 stays blocked).
        if ($hasExplicitAccess && in_array($level, array('view', 'preview'), true)) {
            return true;
        }

        // Employees and approvers never receive organization-wide visibility merely
        // because a legacy row is marked public/internal. It must be linked, assigned
        // or explicitly shared with their verified Factor user identity.
        if ($isConfidential || $isRestricted) { return false; }
        return false;
    }

    protected function permissionDenied($actionLabel, $documentId = 0)
    {
        $this->logDmsPermissionDecision($actionLabel, (int) $documentId, 'denied', 'Controller permission guard denied access.');
        $this->writeControllerAudit(array(
            'document_id' => (int) $documentId,
            'action' => 'access_denied',
            'description' => 'Access denied for action: ' . (string) $actionLabel,
            'severity' => 'warning',
        ));
        $this->writeControllerSecurityEvent(array(
            'document_id' => (int) $documentId,
            'event_type' => 'access_denied',
            'event_title' => 'Access denied',
            'description' => 'Access denied for action: ' . (string) $actionLabel,
            'permission_key' => (string) $actionLabel,
            'decision' => 'denied',
            'severity' => 'warning',
            'status' => 'denied',
        ));
        return $this->jsonError('You do not have permission to perform this action.', 403, array('errors' => array('permission' => 'denied')));
    }

    protected function requireDocumentPermission($documentId, $level, $actionLabel = '')
    {
        if (!$this->hasDocumentPermission($documentId, $level)) {
            return $this->permissionDenied($actionLabel !== '' ? $actionLabel : $level, $documentId);
        }
        $quarantined = $this->requireNotQuarantined((int) $documentId, $level);
        if ($quarantined !== null) {
            return $quarantined;
        }
        return $this->requireConfidentialVaultUnlock((int) $documentId);
    }

    /**
     * Block preview/download when a document is malware-quarantined.
     *
     * @param int    $documentId
     * @param string $level
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    protected function requireNotQuarantined($documentId, $level)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return null;
        }
        $level = strtolower((string) $level);
        if (!in_array($level, array('view', 'preview', 'download'), true)) {
            return null;
        }
        try {
            if (!$this->tableExists('dms_documents')) {
                return null;
            }
            $doc = $this->documentRow($documentId);
            $q = strtolower((string) ($doc['quarantine_status'] ?? ''));
            if ($q === 'quarantined') {
                $this->writeControllerAudit(array(
                    'document_id' => $documentId,
                    'action' => 'permission_denied_quarantine',
                    'description' => 'Blocked access to quarantined document',
                ));
                return $this->jsonError('This document is quarantined and cannot be previewed or downloaded.', 403, array(
                    'errors' => array('quarantine' => 'blocked'),
                    'quarantined' => true,
                ));
            }
        } catch (\Throwable $e) {
            log_message('error', 'requireNotQuarantined failed: ' . $e->getMessage());
        }
        return null;
    }

    /**
     * Photo-vault style gate for confidential / restricted documents.
     * Even owners must unlock with their personal vault code.
     *
     * @param int $documentId
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    protected function requireConfidentialVaultUnlock($documentId)
    {
        $doc = $this->documentRow((int) $documentId);
        if (!$this->documentRequiresVaultUnlock($doc)) {
            return null;
        }
        if ($this->isConfidentialVaultUnlocked()) {
            return null;
        }
        $hasPin = $this->userHasVaultPin();
        return $this->jsonError(
            $hasPin
                ? 'Enter your confidential vault code to open this document.'
                : 'Set a confidential vault code in Settings → General, then unlock to open this document.',
            403,
            array(
                'vault_required' => true,
                'has_vault_pin' => $hasPin,
                'vault_setup_required' => !$hasPin,
                'document_id' => (int) $documentId,
            )
        );
    }

    /**
     * Vault lock applies only when security_level or document_scope is explicitly
     * confidential/restricted. Softer "Confidential" labels on Internal docs
     * (e.g. payslips) must NOT trigger the vault.
     *
     * @param array $doc
     * @return bool
     */
    protected function documentRequiresVaultUnlock(array $doc)
    {
        if (empty($doc)) {
            return false;
        }
        $security = strtolower(trim((string) ($doc['security_level'] ?? '')));
        $scope = strtolower(trim((string) ($doc['document_scope'] ?? '')));
        return in_array($security, array('confidential', 'restricted'), true)
            || $scope === 'confidential';
    }

    /**
     * Stable Factor / Main User API id for vault PIN storage and unlock session.
     *
     * @return int
     */
    protected function vaultActorUserId()
    {
        $ctx = $this->userContext();
        $candidates = array(
            (int) ($ctx['factor_user_id'] ?? 0),
            (int) ($ctx['external_user_id'] ?? 0),
            (int) ($ctx['main_user_id'] ?? 0),
            (int) ($ctx['user_id'] ?? 0),
        );
        foreach ($candidates as $id) {
            if ($id > 0) {
                return $id;
            }
        }
        return 0;
    }

    /**
     * @return string
     */
    protected function vaultPinSettingKey()
    {
        return 'confidential_vault_pin_user_' . $this->vaultActorUserId();
    }

    /**
     * @return bool
     */
    protected function userHasVaultPin()
    {
        $hash = $this->getVaultPinHash();
        return is_string($hash) && $hash !== '';
    }

    /**
     * @return string
     */
    protected function getVaultPinHash()
    {
        if (!$this->tableExists('dms_settings')) {
            return '';
        }
        $userId = $this->vaultActorUserId();
        if ($userId <= 0) {
            return '';
        }
        try {
            $row = $this->dmsDb()->table('dms_settings')
                ->where('setting_key', $this->vaultPinSettingKey())
                ->get()
                ->getRowArray();
            return trim((string) ($row['setting_value'] ?? ''));
        } catch (\Throwable $e) {
            log_message('error', 'DMS vault pin read failed: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * @param string $pin
     * @return bool
     */
    protected function isValidVaultPinFormat($pin)
    {
        $pin = trim((string) $pin);
        return (bool) preg_match('/^[0-9]{6}$/', $pin);
    }

    /**
     * Unlock accepts 6 digits (current rule). Legacy 4–8 digit codes still unlock so
     * existing vaults are not locked out until the user updates to 6 digits.
     *
     * @param string $pin
     * @return bool
     */
    protected function isValidVaultPinUnlockFormat($pin)
    {
        $pin = trim((string) $pin);
        return (bool) preg_match('/^[0-9]{4,8}$/', $pin);
    }

    /**
     * Exclude confidential vault documents from library / workspace lists.
     * Matches documentRequiresVaultUnlock() rules.
     *
     * @param object $builder Query builder
     * @return void
     */
    protected function applyExcludeVaultDocumentsFromBuilder($builder)
    {
        if (!$builder) {
            return;
        }
        try {
            if ($this->dmsColumnExists('dms_documents', 'security_level')) {
                $builder->groupStart()
                    ->whereNotIn('security_level', array('confidential', 'restricted'))
                    ->orWhere('security_level', null)
                    ->orWhere('security_level', '')
                    ->groupEnd();
            }
            if ($this->dmsColumnExists('dms_documents', 'document_scope')) {
                $builder->groupStart()
                    ->where('document_scope !=', 'confidential')
                    ->orWhere('document_scope', null)
                    ->orWhere('document_scope', '')
                    ->groupEnd();
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS vault exclude filter failed: ' . $e->getMessage());
        }
    }

    /**
     * @param string $pin
     * @param string $currentPin
     * @return array
     */
    protected function setConfidentialVaultPin($pin, $currentPin = '')
    {
        $pin = trim((string) $pin);
        $currentPin = trim((string) $currentPin);
        $userId = $this->vaultActorUserId();
        if ($userId <= 0) {
            return array('success' => false, 'message' => 'Your account could not be identified. Refresh DMS and try again.');
        }
        if (!$this->isValidVaultPinFormat($pin)) {
            return array('success' => false, 'message' => 'Vault password must be exactly 6 digits.');
        }
        if (!$this->tableExists('dms_settings')) {
            return array('success' => false, 'message' => 'Settings storage is not available.');
        }

        $existing = $this->getVaultPinHash();
        if ($existing !== '') {
            if (!$this->isValidVaultPinFormat($currentPin) || !password_verify($currentPin, $existing)) {
                return array('success' => false, 'message' => 'Current vault code is incorrect.');
            }
        }

        $hash = password_hash($pin, PASSWORD_DEFAULT);
        if (!is_string($hash) || $hash === '') {
            return array('success' => false, 'message' => 'Unable to encrypt vault code.');
        }
        $key = $this->vaultPinSettingKey();
        $now = $this->nowDateTime();
        try {
            $db = $this->dmsDb();
            $row = $db->table('dms_settings')->where('setting_key', $key)->get()->getRowArray();
            if (!empty($row['id'])) {
                $ok = $db->table('dms_settings')->where('id', (int) $row['id'])->update(array(
                    'setting_value' => $hash,
                    'updated_at' => $now,
                ));
            } else {
                $payload = $this->filterDmsTableColumns('dms_settings', array(
                    'setting_key' => $key,
                    'setting_value' => $hash,
                    'setting_group' => 'security',
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
                $ok = $db->table('dms_settings')->insert($payload);
            }
            if ($ok === false) {
                log_message('error', 'DMS vault pin save query failed for key ' . $key);
                return array('success' => false, 'message' => 'Unable to save vault code.');
            }

            // Confirm write actually persisted.
            $saved = trim((string) (($db->table('dms_settings')->where('setting_key', $key)->get()->getRowArray()['setting_value'] ?? '')));
            if ($saved === '' || !password_verify($pin, $saved)) {
                log_message('error', 'DMS vault pin save verification failed for key ' . $key);
                return array('success' => false, 'message' => 'Vault code did not persist. Please try again.');
            }

            $this->lockConfidentialVault();
            $this->writeControllerAudit(array(
                'action' => 'vault_pin_updated',
                'description' => 'Confidential vault code was ' . ($existing !== '' ? 'changed' : 'created'),
                'severity' => 'warning',
            ));
            return array('success' => true, 'message' => ($existing !== '' ? 'Vault code updated.' : 'Vault code created.') . ' Vault is locked — enter the code to open confidential documents.');
        } catch (\Throwable $e) {
            log_message('error', 'DMS vault pin save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to save vault code.');
        }
    }

    /**
     * @param string $pin
     * @return array
     */
    protected function verifyConfidentialVaultPin($pin)
    {
        $pin = trim((string) $pin);
        if ($this->vaultActorUserId() <= 0) {
            return array('success' => false, 'message' => 'Your account could not be identified. Refresh DMS and try again.');
        }
        if (!$this->userHasVaultPin()) {
            return array('success' => false, 'message' => 'No vault code is set. Create one in Settings → General.');
        }
        if (!$this->isValidVaultPinUnlockFormat($pin)) {
            return array('success' => false, 'message' => 'Enter your 6-digit vault password.');
        }
        $hash = $this->getVaultPinHash();
        if (!password_verify($pin, $hash)) {
            $this->writeControllerSecurityEvent(array(
                'event_type' => 'vault_unlock_failed',
                'event_title' => 'Vault unlock failed',
                'description' => 'Incorrect confidential vault code entered',
                'decision' => 'denied',
                'severity' => 'warning',
                'status' => 'denied',
            ));
            return array('success' => false, 'message' => 'Incorrect vault code.');
        }
        $this->unlockConfidentialVault(20);
        $this->writeControllerAudit(array(
            'action' => 'vault_unlocked',
            'description' => 'Confidential vault unlocked for this session',
            'severity' => 'info',
        ));
        return array('success' => true);
    }

    /**
     * @param int $minutes
     * @return void
     */
    protected function unlockConfidentialVault($minutes = 20)
    {
        $userId = $this->vaultActorUserId();
        $until = time() + (max(1, (int) $minutes) * 60);
        try {
            $session = session();
            $session->set('dms_vault_unlocked_until', $until);
            $session->set('dms_vault_unlocked_user', $userId);
        } catch (\Throwable $e) { /* ignore */ }
    }

    /**
     * @return void
     */
    protected function lockConfidentialVault()
    {
        try {
            $session = session();
            $session->remove('dms_vault_unlocked_until');
            $session->remove('dms_vault_unlocked_user');
        } catch (\Throwable $e) { /* ignore */ }
    }

    /**
     * @return bool
     */
    protected function isConfidentialVaultUnlocked()
    {
        try {
            $session = session();
            $until = (int) $session->get('dms_vault_unlocked_until');
            $unlockedUser = (int) $session->get('dms_vault_unlocked_user');
            $userId = $this->vaultActorUserId();
            if ($userId <= 0 || $unlockedUser <= 0 || $unlockedUser !== $userId) {
                return false;
            }
            if ($until <= time()) {
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return array
     */
    protected function vaultStatusPayload()
    {
        $unlocked = $this->isConfidentialVaultUnlocked();
        $until = 0;
        try {
            $until = (int) session()->get('dms_vault_unlocked_until');
        } catch (\Throwable $e) {
            $until = 0;
        }
        return array(
            'has_pin' => $this->userHasVaultPin(),
            'unlocked' => $unlocked,
            'user_bound' => $this->vaultActorUserId() > 0,
            'unlock_expires_at' => $unlocked && $until > 0 ? date('c', $until) : '',
            'unlock_remaining_seconds' => $unlocked && $until > time() ? ($until - time()) : 0,
            'confidential_count' => $this->countConfidentialDocumentsForActor(),
        );
    }

    /**
     * Count vault-protected documents visible to the current actor.
     *
     * @return int
     */
    protected function countConfidentialDocumentsForActor()
    {
        return count($this->listConfidentialDocumentsForActor(100));
    }

    /**
     * @param int $limit
     * @return array
     */
    protected function listConfidentialDocumentsForActor($limit = 40)
    {
        $limit = max(1, min(100, (int) $limit));
        $visibleIds = $this->visibleDmsDocumentIds();
        if (empty($visibleIds) || !$this->tableExists('dms_documents')) {
            return array();
        }

        try {
            $rows = $this->dmsDb()->table('dms_documents')
                ->whereIn('id', $visibleIds)
                ->orderBy('updated_at', 'DESC')
                ->limit(500)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }

        $out = array();
        foreach ($rows as $row) {
            if (!$this->documentRequiresVaultUnlock($row)) {
                continue;
            }
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $out[] = array(
                'id' => $id,
                'title' => (string) ($row['document_title'] ?? $row['title'] ?? ('Document #' . $id)),
                'document_no' => (string) ($row['document_no'] ?? ''),
                'department' => (string) ($row['department_name'] ?? $row['department'] ?? '—'),
                'status' => (string) ($row['approval_status'] ?? $row['lifecycle_status'] ?? $row['status'] ?? 'Active'),
                'security_level' => (string) ($row['security_level'] ?? 'confidential'),
                'confidentiality' => (string) ($row['confidentiality_level'] ?? $row['confidentiality'] ?? 'Confidential'),
                'updated_at' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
            );
            if (count($out) >= $limit) {
                break;
            }
        }
        return $out;
    }

    /**
     * Documents the actor can see that are not yet in the confidential vault.
     *
     * @param int $limit
     * @param string $search
     * @return array
     */
    protected function listVaultAddCandidates($limit = 40, $search = '')
    {
        $limit = max(1, min(100, (int) $limit));
        $search = trim((string) $search);
        $visibleIds = $this->visibleDmsDocumentIds();
        if (empty($visibleIds) || !$this->tableExists('dms_documents')) {
            return array();
        }

        try {
            $builder = $this->dmsDb()->table('dms_documents')->whereIn('id', $visibleIds);
            if ($search !== '') {
                $builder->groupStart()
                    ->like('document_title', $search)
                    ->orLike('document_no', $search)
                    ->orLike('file_name', $search)
                    ->groupEnd();
            }
            $rows = $builder->orderBy('updated_at', 'DESC')->limit(300)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }

        $out = array();
        foreach ($rows as $row) {
            if ($this->documentRequiresVaultUnlock($row)) {
                continue;
            }
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $out[] = array(
                'id' => $id,
                'title' => (string) ($row['document_title'] ?? $row['title'] ?? ('Document #' . $id)),
                'document_no' => (string) ($row['document_no'] ?? ''),
                'department' => (string) ($row['department_name'] ?? $row['department'] ?? '—'),
                'security_level' => (string) ($row['security_level'] ?? 'internal'),
                'has_file' => trim((string) ($row['file_path'] ?? $row['storage_path'] ?? '')) !== ''
                    && (int) ($row['file_size'] ?? 0) > 0,
            );
            if (count($out) >= $limit) {
                break;
            }
        }
        return $out;
    }

    /**
     * Mark documents as vault-protected (confidential scope + security).
     *
     * @param array $documentIds
     * @return array
     */
    protected function addDocumentsToConfidentialVault(array $documentIds)
    {
        $ids = array();
        foreach ($documentIds as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);
        if (empty($ids)) {
            return array('success' => false, 'message' => 'Select at least one document.', 'updated' => 0);
        }
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'Documents table unavailable.', 'updated' => 0);
        }

        $visible = array_flip($this->visibleDmsDocumentIds());
        $updated = 0;
        $skipped = 0;
        $now = $this->nowDateTime();
        foreach ($ids as $id) {
            if (!isset($visible[$id])) {
                $skipped++;
                continue;
            }
            try {
                $row = $this->dmsDb()->table('dms_documents')->where('id', $id)->get()->getRowArray();
                if (empty($row)) {
                    $skipped++;
                    continue;
                }
                if ($this->documentRequiresVaultUnlock($row)) {
                    $skipped++;
                    continue;
                }
                $payload = $this->filterDmsTableColumns('dms_documents', array(
                    'security_level' => 'confidential',
                    'document_scope' => 'confidential',
                    'confidentiality' => 'Confidential',
                    'confidentiality_level' => 'Confidential',
                    'updated_at' => $now,
                ));
                $ok = $this->dmsDb()->table('dms_documents')->where('id', $id)->update($payload);
                if ($ok === false) {
                    $skipped++;
                    continue;
                }
                $updated++;
                $this->writeControllerAudit(array(
                    'document_id' => $id,
                    'action' => 'vault_document_added',
                    'description' => 'Document added to confidential vault: ' . (string) ($row['document_no'] ?? $id),
                    'severity' => 'warning',
                ));
            } catch (\Throwable $e) {
                log_message('error', 'DMS vault add failed for #' . $id . ': ' . $e->getMessage());
                $skipped++;
            }
        }
        if ($updated <= 0) {
            return array(
                'success' => false,
                'message' => $skipped > 0
                    ? 'No documents were added (already in vault, or outside your access).'
                    : 'No documents were added.',
                'updated' => 0,
                'skipped' => $skipped,
            );
        }
        return array(
            'success' => true,
            'message' => $updated . ' document(s) added to the confidential vault.',
            'updated' => $updated,
            'skipped' => $skipped,
        );
    }

    /**
     * Remove vault protection (return to internal).
     *
     * @param array $documentIds
     * @return array
     */
    protected function removeDocumentsFromConfidentialVault(array $documentIds)
    {
        $ids = array();
        foreach ($documentIds as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);
        if (empty($ids)) {
            return array('success' => false, 'message' => 'Select at least one document.', 'updated' => 0);
        }
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'Documents table unavailable.', 'updated' => 0);
        }

        $visible = array_flip($this->visibleDmsDocumentIds());
        $updated = 0;
        $skipped = 0;
        $now = $this->nowDateTime();
        foreach ($ids as $id) {
            if (!isset($visible[$id])) {
                $skipped++;
                continue;
            }
            try {
                $row = $this->dmsDb()->table('dms_documents')->where('id', $id)->get()->getRowArray();
                if (empty($row) || !$this->documentRequiresVaultUnlock($row)) {
                    $skipped++;
                    continue;
                }
                $payload = $this->filterDmsTableColumns('dms_documents', array(
                    'security_level' => 'internal',
                    'document_scope' => 'company',
                    'confidentiality' => 'Internal',
                    'confidentiality_level' => 'Internal',
                    'updated_at' => $now,
                ));
                $ok = $this->dmsDb()->table('dms_documents')->where('id', $id)->update($payload);
                if ($ok === false) {
                    $skipped++;
                    continue;
                }
                $updated++;
                $this->writeControllerAudit(array(
                    'document_id' => $id,
                    'action' => 'vault_document_removed',
                    'description' => 'Document removed from confidential vault: ' . (string) ($row['document_no'] ?? $id),
                    'severity' => 'info',
                ));
            } catch (\Throwable $e) {
                log_message('error', 'DMS vault remove failed for #' . $id . ': ' . $e->getMessage());
                $skipped++;
            }
        }
        if ($updated <= 0) {
            return array(
                'success' => false,
                'message' => 'No documents were removed from the vault.',
                'updated' => 0,
                'skipped' => $skipped,
            );
        }
        return array(
            'success' => true,
            'message' => $updated . ' document(s) removed from the confidential vault.',
            'updated' => $updated,
            'skipped' => $skipped,
        );
    }

    protected function writeControllerAudit(array $data)
    {
        if (!$this->tableExists('dms_audit_logs')) { return false; }
        try {
            $ctx = $this->userContext();
            $this->dmsDb()->table('dms_audit_logs')->insert(array(
                'document_id' => isset($data['document_id']) ? (int) $data['document_id'] : null,
                'user_id' => (int) ($data['user_id'] ?? $ctx['user_id']),
                'user_name' => (string) ($data['user_name'] ?? $ctx['name']),
                'action' => (string) ($data['action'] ?? 'activity'),
                'description' => (string) ($data['description'] ?? ''),
                'module_name' => (string) ($data['module_name'] ?? 'DMS'),
                'ip_address' => (string) ($data['ip_address'] ?? $this->request->getIPAddress()),
                'device_info' => (string) ($data['device_info'] ?? $this->request->getUserAgent()),
                'severity' => (string) ($data['severity'] ?? 'info'),
                'status' => (string) ($data['status'] ?? 'Success'),
                'created_at' => (string) ($data['created_at'] ?? $this->nowDateTime()),
            ));
            return true;
        } catch (\Throwable $e) { log_message('error', 'DMS controller audit failed: ' . $e->getMessage()); return false; }
    }

    protected function writeControllerSecurityEvent(array $data)
    {
        if ($this->tableExists('dms_security_events')) {
            try {
                $ctx = $this->userContext();
                $this->dmsDb()->table('dms_security_events')->insert(array(
                    'document_id' => isset($data['document_id']) ? (int) $data['document_id'] : null,
                    'user_id' => (int) ($data['user_id'] ?? $ctx['user_id']),
                    'user_name' => (string) ($data['user_name'] ?? $ctx['name']),
                    'event_type' => (string) ($data['event_type'] ?? $data['action'] ?? 'security_event'),
                    'event_title' => (string) ($data['event_title'] ?? $data['description'] ?? 'Security event'),
                    'event_description' => (string) ($data['event_description'] ?? $data['description'] ?? ''),
                    'severity' => (string) ($data['severity'] ?? 'warning'),
                    'ip_address' => (string) ($data['ip_address'] ?? $this->request->getIPAddress()),
                    'device_info' => (string) ($data['device_info'] ?? $this->request->getUserAgent()),
                    'status' => (string) ($data['status'] ?? 'logged'),
                    'created_at' => (string) ($data['created_at'] ?? $this->nowDateTime()),
                ));
            } catch (\Throwable $e) { log_message('error', 'DMS controller security event failed: ' . $e->getMessage()); }
        }

        if ($this->tableExists('dms_confidential_access_audit')) {
            try {
                $ctx = $this->userContext();
                $doc = array();
                $documentId = isset($data['document_id']) ? (int) $data['document_id'] : 0;
                if ($documentId > 0) { $doc = $this->documentRow($documentId); }
                $this->dmsDb()->table('dms_confidential_access_audit')->insert(array(
                    'document_id' => $documentId > 0 ? $documentId : null,
                    'user_id' => (int) ($data['user_id'] ?? $ctx['user_id']),
                    'user_name' => (string) ($data['user_name'] ?? $ctx['name']),
                    'user_role' => (string) ($data['user_role'] ?? $ctx['role']),
                    'permission_key' => (string) ($data['permission_key'] ?? $data['action'] ?? ''),
                    'decision' => (string) ($data['decision'] ?? $data['status'] ?? 'logged'),
                    'reason' => (string) ($data['reason'] ?? $data['description'] ?? ''),
                    'security_level' => (string) ($doc['security_level'] ?? ''),
                    'document_scope' => (string) ($doc['document_scope'] ?? ''),
                    'ip_address' => (string) ($data['ip_address'] ?? $this->request->getIPAddress()),
                    'device_info' => (string) ($data['device_info'] ?? $this->request->getUserAgent()),
                    'created_at' => (string) ($data['created_at'] ?? $this->nowDateTime()),
                ));
            } catch (\Throwable $e) { log_message('error', 'DMS confidential audit write failed: ' . $e->getMessage()); }
        }
        return true;
    }

    protected function createNotification(array $data)
    {
        if (!$this->tableExists('dms_notifications')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_notifications table missing. Demo notification success is disabled.'); }
        try {
            $now = $this->nowDateTime();
            $ctx = $this->userContext();
            $row = array(
                'brand_id' => (int) ($data['brand_id'] ?? ($ctx['brand_id'] ?? 0)),
                'branch_id' => (int) ($data['branch_id'] ?? ($ctx['branch_id'] ?? 0)),
                'module_name' => (string) ($data['module_name'] ?? $data['module_key'] ?? 'DMS'),
                'target_user_id' => isset($data['target_user_id']) ? (int) $data['target_user_id'] : null,
                'document_id' => isset($data['document_id']) ? (int) $data['document_id'] : null,
                'notification_type' => (string) ($data['notification_type'] ?? $data['type'] ?? 'info'),
                'title' => (string) ($data['title'] ?? 'DMS notification'),
                'message' => (string) ($data['message'] ?? ''),
                'action_url' => (string) ($data['action_url'] ?? 'dms'),
                'priority' => (string) ($data['priority'] ?? 'normal'),
                'status' => (string) ($data['status'] ?? 'unread'),
                'created_at' => $now,
                'updated_at' => $now,
            );
            $this->dmsDb()->table('dms_notifications')->insert($row);
            return array('success' => true, 'id' => (int) $this->dmsDb()->insertID());
        } catch (\Throwable $e) { log_message('error', 'DMS controller notification failed: ' . $e->getMessage()); return array('success' => false, 'message' => 'Notification could not be created.'); }
    }

    protected function getNotifications(array $filters = array(), $limit = 15)
    {
        if (!$this->tableExists('dms_notifications')) { return array('items' => array(), 'unread_count' => 0); }
        try {
            $userId = (int) ($filters['target_user_id'] ?? $filters['user_id'] ?? $filters['factor_user_id'] ?? 0);
            $isAdmin = !empty($filters['is_admin']) || $this->isDmsAdminRole((string) ($filters['role_key'] ?? $filters['role'] ?? ''));

            $builder = $this->dmsDb()->table('dms_notifications')->orderBy('created_at', 'DESC')->limit(max(1, (int) $limit));

            // Employees/managers/HR only see notifications addressed to their Factor user id.
            // Broadcast rows (target_user_id NULL) remain admin-only so settings/workflow
            // system noise does not appear on non-admin accounts.
            if ($userId > 0 && !$isAdmin) {
                $builder->where('target_user_id', $userId);
            } elseif ($userId > 0 && $isAdmin) {
                $builder->groupStart()
                    ->where('target_user_id', $userId)
                    ->orWhere('target_user_id', null)
                    ->groupEnd();
            } elseif ($userId <= 0 && !$isAdmin) {
                return array('items' => array(), 'unread_count' => 0);
            }

            $rows = $builder->get()->getResultArray();
            $items = array(); $unread = 0;
            foreach ($rows as $row) {
                $isUnread = strtolower((string) ($row['status'] ?? 'unread')) !== 'read';
                if ($isUnread) { $unread++; }
                $items[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'type' => (string) ($row['notification_type'] ?? 'info'),
                    'title' => (string) ($row['title'] ?? ''),
                    'message' => (string) ($row['message'] ?? ''),
                    'module' => (string) ($row['module_name'] ?? 'DMS'),
                    'document_id' => (int) ($row['document_id'] ?? 0),
                    'action_url' => (string) ($row['action_url'] ?? 'dms'),
                    'priority' => (string) ($row['priority'] ?? 'normal'),
                    'created_at' => (string) ($row['created_at'] ?? ''),
                    'unread' => $isUnread,
                );
            }
            return array('items' => $items, 'unread_count' => $unread);
        } catch (\Throwable $e) { log_message('error', 'DMS controller notifications fetch failed: ' . $e->getMessage()); return array('items' => array(), 'unread_count' => 0); }
    }

    protected function markNotificationRead($id)
    {
        if (!$this->tableExists('dms_notifications')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_notifications table missing. Demo notification success is disabled.'); }
        $id = (int) $id;
        if ($id <= 0) { return array('success' => false, 'message' => 'Notification id is required.'); }

        $ctx = $this->userContext();
        $userId = (int) ($ctx['user_id'] ?? 0);
        $isAdmin = !empty($ctx['is_admin']) || $this->isDmsAdminRole((string) ($ctx['role_key'] ?? $ctx['role'] ?? ''));

        $builder = $this->dmsDb()->table('dms_notifications')->where('id', $id);
        if (!$isAdmin) {
            if ($userId <= 0) { return array('success' => false, 'message' => 'Not allowed.'); }
            $builder->where('target_user_id', $userId);
        }
        $updated = $builder->update(array('status' => 'read', 'read_at' => $this->nowDateTime(), 'updated_at' => $this->nowDateTime()));
        if (!$updated) {
            return array('success' => false, 'message' => 'Notification not found or not allowed.');
        }
        return array('success' => true);
    }

    protected function markAllNotificationsRead($userId = null)
    {
        if (!$this->tableExists('dms_notifications')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_notifications table missing. Demo notification success is disabled.'); }
        $ctx = $this->userContext();
        $user = $userId !== null ? (int) $userId : (int) ($ctx['user_id'] ?? 0);
        $isAdmin = !empty($ctx['is_admin']) || $this->isDmsAdminRole((string) ($ctx['role_key'] ?? $ctx['role'] ?? ''));

        $builder = $this->dmsDb()->table('dms_notifications')->where('status !=', 'read');
        if ($user > 0 && !$isAdmin) {
            $builder->where('target_user_id', $user);
        } elseif ($user > 0 && $isAdmin) {
            $builder->groupStart()
                ->where('target_user_id', $user)
                ->orWhere('target_user_id', null)
                ->groupEnd();
        } elseif ($user <= 0 && !$isAdmin) {
            return array('success' => true);
        }
        $builder->update(array('status' => 'read', 'read_at' => $this->nowDateTime(), 'updated_at' => $this->nowDateTime()));
        return array('success' => true);
    }

    protected function loadUiPageData()
    {
        $data = $this->dmsUiDataService()->emptyPageData();
        // Library / UI lists never expose vault documents.
        $dbDocuments = $this->databaseDocumentsForUi(true);
        $ctx = $this->userContext();
        if (!empty($ctx['can_login'])) {
            $data['documents'] = $dbDocuments;
            $data['data_source'] = 'database';
        } elseif (!empty($dbDocuments)) {
            $data['documents'] = $dbDocuments;
        }
        if (!isset($data['documents']) || !is_array($data['documents'])) {
            $data['documents'] = array();
        }
        return $data;
    }

    protected function findUiDocument($id)
    {
        $id = (string) $id;
        $data = $this->loadUiPageData();
        foreach (($data['documents'] ?? array()) as $doc) {
            if ((string) ($doc['id'] ?? '') === $id || (string) ($doc['db_id'] ?? '') === $id || (string) ($doc['document_no'] ?? '') === $id) {
                return $doc;
            }
        }
        // Vault docs are excluded from library lists; still resolve by id when permitted + unlocked.
        $docs = $this->databaseDocumentsForUi(false);
        foreach ($docs as $doc) {
            if ((string) ($doc['id'] ?? '') === $id || (string) ($doc['db_id'] ?? '') === $id || (string) ($doc['document_no'] ?? '') === $id) {
                return $doc;
            }
        }
        return array();
    }

    protected function dmsColumnExists($table, $column)
    {
        try { return $this->dmsDb()->fieldExists((string) $column, (string) $table); }
        catch (\Throwable $e) { return false; }
    }

    /**
     * Apply mandatory tenant + actor visibility scope to document queries.
     * Admin sees the selected company/branch. Managers see their department plus
     * directly owned/shared documents. Employees see only owned, uploaded,
     * explicitly shared, approval-assigned, or signature-assigned documents.
     */
    /**
     * Match document ownership only when the actor ID was written from the verified
     * Main User API. Legacy numeric IDs are intentionally ignored because they can
     * collide with Factor user IDs.
     */
    protected function documentMatchesTrustedActor(array $doc, $userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) { return false; }
        $trustedSources = array('factor_user', 'main_user_api', 'main_user_api_verified');

        $subjectSource = strtolower(trim((string) ($doc['subject_user_source'] ?? '')));
        if ((int) ($doc['subject_user_id'] ?? 0) === $userId
            && in_array($subjectSource, $trustedSources, true)) {
            return true;
        }

        $uploadSource = strtolower(trim((string) ($doc['uploaded_by_user_source'] ?? '')));
        if ((int) ($doc['uploaded_by_user_id'] ?? 0) === $userId
            && in_array($uploadSource, $trustedSources, true)) {
            return true;
        }

        return false;
    }

    /**
     * HR users may operate HR/employee records in the selected tenant, in addition
     * to their directly linked/shared/assigned documents.
     */
    protected function isHrDocumentRow(array $doc, array $ctx = array())
    {
        $haystack = strtolower(implode(' ', array_filter(array(
            (string) ($doc['department_name'] ?? $doc['department'] ?? ''),
            (string) ($doc['module_name'] ?? $doc['business_module'] ?? ''),
            (string) ($doc['document_type'] ?? ''),
            (string) ($doc['category_name'] ?? $doc['category'] ?? ''),
            (string) ($doc['folder_name'] ?? $doc['folder'] ?? ''),
            (string) ($doc['record_type'] ?? $doc['related_record_type'] ?? ''),
            (string) ($doc['document_scope'] ?? ''),
        ))));

        return preg_match('/\b(hr|hrms|human\s*resources?|employee|staff|people\s*(ops|operations)?|talent|recruit(?:ment|er)?|payroll|attendance|appraisal|offer\s*letter|appointment\s*letter)\b/i', $haystack) === 1;
    }

    protected function appendTrustedActorQuery($builder, $userId, $prefix = '', $or = false)
    {
        $userId = (int) $userId;
        if ($userId <= 0) { return false; }
        $prefix = $prefix !== '' ? rtrim($prefix, '.') . '.' : '';
        $trustedSources = array('factor_user', 'main_user_api', 'main_user_api_verified');
        $added = false;

        if ($this->dmsColumnExists('dms_documents', 'subject_user_id')
            && $this->dmsColumnExists('dms_documents', 'subject_user_source')) {
            $or ? $builder->orGroupStart() : $builder->groupStart();
            $builder->where($prefix . 'subject_user_id', $userId)
                ->whereIn($prefix . 'subject_user_source', $trustedSources)
                ->groupEnd();
            $added = true;
            $or = true;
        }

        if ($this->dmsColumnExists('dms_documents', 'uploaded_by_user_id')
            && $this->dmsColumnExists('dms_documents', 'uploaded_by_user_source')) {
            $or ? $builder->orGroupStart() : $builder->groupStart();
            $builder->where($prefix . 'uploaded_by_user_id', $userId)
                ->whereIn($prefix . 'uploaded_by_user_source', $trustedSources)
                ->groupEnd();
            $added = true;
        }

        return $added;
    }

    protected function appendHrDocumentQuery($builder, $prefix = '', $or = false)
    {
        $prefix = $prefix !== '' ? rtrim($prefix, '.') . '.' : '';
        $columns = array(
            'department_name', 'department', 'module_name', 'business_module',
            'document_type', 'category_name', 'folder_name',
            'record_type', 'related_record_type'
        );
        $terms = array('HR', 'HRMS', 'Human Resource', 'Employee', 'Staff', 'People', 'Talent', 'Recruit', 'Payroll', 'Attendance', 'Appraisal', 'Offer Letter', 'Appointment Letter');
        $usable = array();
        foreach ($columns as $column) {
            if ($this->dmsColumnExists('dms_documents', $column)) { $usable[] = $column; }
        }
        if (empty($usable)) { return false; }

        $or ? $builder->orGroupStart() : $builder->groupStart();
        $first = true;
        foreach ($usable as $column) {
            foreach ($terms as $term) {
                $first ? $builder->like($prefix . $column, $term) : $builder->orLike($prefix . $column, $term);
                $first = false;
            }
        }
        $builder->groupEnd();
        return !$first;
    }
    protected function applyDocumentVisibilityScope($builder, array $ctx)
    {
        $brandId = strtoupper(trim((string) ($ctx['brand_id'] ?? '')));
        $branchId = strtoupper(trim((string) ($ctx['branch_id'] ?? '')));
        $userId = (int) ($ctx['user_id'] ?? 0);
        $role = strtolower((string) ($ctx['role_key'] ?? $ctx['role'] ?? 'employee'));

        // Resolve share/access grants first so cross-brand shares are not
        // eliminated by a hard brand_id = current-company filter.
        $accessibleIds = ($userId > 0) ? $this->explicitDmsDocumentIdsForUser($userId, $role) : array();

        $allowedBrandIds = array();
        foreach ((array) ($ctx['companies'] ?? array()) as $company) {
            $allowedBrandId = is_array($company)
                ? strtoupper(trim((string) ($company['id'] ?? '')))
                : strtoupper(trim((string) $company));
            if ($allowedBrandId !== '') {
                $allowedBrandIds[] = $allowedBrandId;
            }
        }
        if ($brandId !== '') {
            $allowedBrandIds[] = $brandId;
        }
        $allowedBrandIds = array_values(array_unique(array_filter($allowedBrandIds)));

        if (!empty($allowedBrandIds) && $this->dmsColumnExists('dms_documents', 'brand_id')) {
            $builder->groupStart()->whereIn('brand_id', $allowedBrandIds);
            if (!empty($accessibleIds)) {
                $builder->orWhereIn('id', $accessibleIds);
            }
            // Employee's own subject/uploaded docs must remain visible even when
            // the active company selector differs from the document's brand.
            if ($userId > 0
                && !$this->isDmsAdminRole($role)
                && !in_array($role, array('dms_manager', 'manager', 'auditor', 'dms_auditor'), true)) {
                if ($this->dmsColumnExists('dms_documents', 'subject_user_id')
                    && $this->dmsColumnExists('dms_documents', 'subject_user_source')) {
                    $builder->orGroupStart()
                        ->where('subject_user_id', $userId)
                        ->whereIn('subject_user_source', array('factor_user', 'main_user_api', 'main_user_api_verified'))
                        ->groupEnd();
                }
                if ($this->dmsColumnExists('dms_documents', 'uploaded_by_user_id')
                    && $this->dmsColumnExists('dms_documents', 'uploaded_by_user_source')) {
                    $builder->orGroupStart()
                        ->where('uploaded_by_user_id', $userId)
                        ->whereIn('uploaded_by_user_source', array('factor_user', 'main_user_api', 'main_user_api_verified'))
                        ->groupEnd();
                }
            }
            $builder->groupEnd();
        }
        if ($branchId !== '' && $this->dmsColumnExists('dms_documents', 'branch_id')) {
            $builder->groupStart()
                ->where('branch_id', $branchId)
                ->orWhere('branch_id', null)
                ->orWhere('branch_id', 0)
                ->groupEnd();
        }

        // Administrator/owner, manager and auditor receive the tenant document set.
        // Their available actions still come from the permission matrix.
        if ($this->isDmsAdminRole($role)
            || in_array($role, array('dms_manager', 'manager', 'auditor', 'dms_auditor'), true)) {
            return $builder;
        }

        if ($userId <= 0) {
            $builder->where('id', 0);
            return $builder;
        }

        $builder->groupStart();
        $hasCondition = $this->appendTrustedActorQuery($builder, $userId, '', false);

        if ($role === 'dms_hr' || $role === 'hr') {
            $hrAdded = $this->appendHrDocumentQuery($builder, '', $hasCondition);
            $hasCondition = $hasCondition || $hrAdded;
        }

        if (!empty($accessibleIds)) {
            $hasCondition ? $builder->orWhereIn('id', $accessibleIds) : $builder->whereIn('id', $accessibleIds);
            $hasCondition = true;
        }

        if (!$hasCondition) {
            $builder->where('id', 0);
        }
        $builder->groupEnd();

        return $builder;
    }
    protected function explicitDmsDocumentIdsForUser($userId, $role)
    {
        $ids = array();
        $userId = (int) $userId;
        $role = strtolower((string) $role);
        if ($userId <= 0) { return $ids; }

        try {
            if ($this->tableExists('dms_document_permissions')) {
                $builder = $this->dmsDb()->table('dms_document_permissions')
                    ->select('document_id')
                    ->where('is_allowed', 1)
                    ->groupStart()->where('user_id', $userId)->orWhere('role_key', $role)->groupEnd();
                if ($this->dmsColumnExists('dms_document_permissions', 'expires_at')) {
                    $builder->groupStart()->where('expires_at', null)->orWhere('expires_at >=', $this->nowDateTime())->groupEnd();
                }
                foreach ($builder->get()->getResultArray() as $row) {
                    if ((int) ($row['document_id'] ?? 0) > 0) { $ids[] = (int) $row['document_id']; }
                }
            }

            if ($this->tableExists('dms_document_access')) {
                $builder = $this->dmsDb()->table('dms_document_access')
                    ->select('document_id')
                    ->groupStart()->where('user_id', $userId)->orWhere('role_key', $role)->groupEnd();
                if ($this->dmsColumnExists('dms_document_access', 'status')) {
                    $builder->where('status', 'active');
                }
                if ($this->dmsColumnExists('dms_document_access', 'expires_at')) {
                    $builder->groupStart()->where('expires_at', null)->orWhere('expires_at >=', $this->nowDateTime())->groupEnd();
                }
                foreach ($builder->get()->getResultArray() as $row) {
                    if ((int) ($row['document_id'] ?? 0) > 0) { $ids[] = (int) $row['document_id']; }
                }
            }

            // A share grants visibility only to its recipient. The share creator is
            // not treated as an owner because legacy numeric IDs can collide.
            if ($this->tableExists('dms_document_shares')) {
                $builder = $this->dmsDb()->table('dms_document_shares')->select('document_id');
                $userEmail = strtolower(trim((string) ($this->userContext()['email'] ?? '')));
                $builder->groupStart()->where('shared_with_id', $userId);
                if ($userEmail !== '') {
                    if ($this->dmsColumnExists('dms_document_shares', 'shared_with_email')) {
                        $builder->orWhere('LOWER(shared_with_email)', $userEmail);
                    }
                    // Legacy shares often store the email only in shared_with_name.
                    if ($this->dmsColumnExists('dms_document_shares', 'shared_with_name')) {
                        $builder->orWhere('LOWER(shared_with_name)', $userEmail);
                    }
                }
                $builder->groupEnd();
                if ($this->dmsColumnExists('dms_document_shares', 'share_status')) {
                    $builder->groupStart()->where('share_status', 'active')->orWhere('share_status', null)->orWhere('share_status', '')->groupEnd();
                }
                if ($this->dmsColumnExists('dms_document_shares', 'expires_at')) {
                    $builder->groupStart()->where('expires_at', null)->orWhere('expires_at >=', $this->nowDateTime())->groupEnd();
                }
                foreach ($builder->get()->getResultArray() as $row) {
                    if ((int) ($row['document_id'] ?? 0) > 0) { $ids[] = (int) $row['document_id']; }
                }
            }

            if ($this->tableExists('dms_approvals') && $this->dmsColumnExists('dms_approvals', 'approver_user_id')) {
                foreach ($this->dmsDb()->table('dms_approvals')->select('document_id')
                    ->where('approver_user_id', $userId)->get()->getResultArray() as $row) {
                    if ((int) ($row['document_id'] ?? 0) > 0) { $ids[] = (int) $row['document_id']; }
                }
            }

            if ($this->tableExists('dms_esign_requests')) {
                $builder = $this->dmsDb()->table('dms_esign_requests')->select('document_id');
                $builder->groupStart();
                $used = false;
                if ($this->dmsColumnExists('dms_esign_requests', 'signer_user_id')) {
                    $builder->where('signer_user_id', $userId);
                    $used = true;
                } elseif ($this->dmsColumnExists('dms_esign_requests', 'assigned_user_id')) {
                    $builder->where('assigned_user_id', $userId);
                    $used = true;
                }
                $email = strtolower(trim((string) ($this->userContext()['email'] ?? '')));
                if ($email !== '' && $this->dmsColumnExists('dms_esign_requests', 'signer_email')) {
                    $used ? $builder->orWhere('LOWER(signer_email)', $email) : $builder->where('LOWER(signer_email)', $email);
                    $used = true;
                }
                if (!$used) { $builder->where('id', 0); }
                $builder->groupEnd();
                foreach ($builder->get()->getResultArray() as $row) {
                    if ((int) ($row['document_id'] ?? 0) > 0) { $ids[] = (int) $row['document_id']; }
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS explicit document access scope failed: ' . $e->getMessage());
        }

        return array_values(array_unique($ids));
    }

    protected function visibleDmsDocumentIds()
    {
        if (!$this->tableExists('dms_documents')) { return array(); }
        try {
            $context = $this->userContext();
            if (empty($context['can_login'])) { return array(); }
            $builder = $this->dmsDb()->table('dms_documents')->select('id');
            $this->applyDocumentVisibilityScope($builder, $context);
            $rows = $builder->get()->getResultArray();
            $ids = array();
            foreach ($rows as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id > 0) { $ids[] = $id; }
            }
            return array_values(array_unique($ids));
        } catch (\Throwable $e) {
            log_message('warning', 'DMS visible document id scope failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Map dms_documents rows into UI document payloads.
     *
     * @param bool $excludeVault When true, omit confidential vault documents.
     * @return array
     */
    /**
     * Return actor-visible documents for one lifecycle bucket using the same
     * database and permission scope as Document Library. Filtering is performed
     * after the authoritative visible set is loaded so governance pages do not
     * depend on a second legacy actor-scope implementation.
     *
     * @param string $scope archive|trash|active|all
     * @param int $limit
     * @return array
     */
    protected function databaseLifecycleDocumentsForUi($scope, $limit = 250)
    {
        $scope = strtolower(trim((string) $scope));
        if (!in_array($scope, array('archive', 'trash', 'active', 'all'), true)) {
            $scope = 'active';
        }

        // Load a generous permission-scoped set once, then apply lifecycle rules
        // consistently in PHP. This avoids SQL/schema variations such as NULL vs
        // empty-string dates and legacy rows where only status was updated.
        $rows = $this->databaseDocumentsForUi(false, 'all', max(500, (int) $limit * 4));
        $out = array();
        foreach ($rows as $row) {
            $status = strtolower(trim((string) ($row['status'] ?? '')));
            $lifecycle = strtolower(trim((string) ($row['lifecycle_status'] ?? '')));
            $retention = strtolower(trim((string) ($row['retention_status'] ?? '')));
            $archivedAt = $this->nonZeroDmsDate((string) ($row['archived_at'] ?? ''));
            $deletedAt = $this->nonZeroDmsDate((string) ($row['deleted_at'] ?? ''));

            $isArchived = $archivedAt !== ''
                || strpos($status, 'archive') !== false
                || $lifecycle === 'archived'
                || $retention === 'archived';
            $isTrash = $deletedAt !== ''
                || in_array($status, array('deleted', 'trashed', 'disposed', 'disposal pending'), true)
                || in_array($lifecycle, array('deleted', 'trashed', 'disposed', 'disposal_pending'), true)
                || in_array($retention, array('trash', 'disposed', 'disposal_due', 'disposal_pending'), true);

            $include = $scope === 'all'
                || ($scope === 'archive' && $isArchived && !$isTrash)
                || ($scope === 'trash' && $isTrash)
                || ($scope === 'active' && !$isArchived && !$isTrash);
            if (!$include) { continue; }

            $out[] = $row;
            if (count($out) >= max(1, (int) $limit)) { break; }
        }
        return $out;
    }

    /**
     * Permission-scoped audit stream for the governance Audit Logs page.
     * dms_audit_logs has no tenant columns in legacy databases, so document IDs
     * are resolved through the already tenant-scoped visible document set.
     *
     * @param array $filters
     * @param int $limit
     * @return array
     */
    protected function databaseAuditLogsForUi(array $filters = array(), $limit = 250)
    {
        $limit = max(1, min(1000, (int) $limit));
        $ctx = $this->userContext();
        if (empty($ctx['can_login'])) {
            return array();
        }

        $visibleDocs = $this->databaseLifecycleDocumentsForUi('all', 1000);
        $documentMap = array();
        foreach ($visibleDocs as $document) {
            $id = (int) ($document['db_id'] ?? $document['id'] ?? 0);
            if ($id > 0) { $documentMap[$id] = $document; }
        }

        $rows = array();
        if ($this->tableExists('dms_audit_logs')) {
            try {
                $rows = $this->dmsDb()->table('dms_audit_logs')
                    ->orderBy($this->dmsColumnExists('dms_audit_logs', 'created_at') ? 'created_at' : 'id', 'DESC')
                    ->limit(max($limit * 4, 500))
                    ->get()->getResultArray();
            } catch (\Throwable $e) {
                log_message('warning', 'DMS permission-scoped audit read failed: ' . $e->getMessage());
                $rows = array();
            }
        }

        $currentUserId = (int) ($ctx['user_id'] ?? 0);
        $out = array();
        foreach ($rows as $row) {
            $documentId = (int) ($row['document_id'] ?? 0);
            if ($documentId > 0) {
                if (!isset($documentMap[$documentId])) { continue; }
            } else {
                // Tenant cannot be proven for legacy document-less events. Show
                // only events created by the current authenticated actor.
                if ((int) ($row['user_id'] ?? 0) !== $currentUserId) { continue; }
            }

            $doc = $documentId > 0 && isset($documentMap[$documentId]) ? $documentMap[$documentId] : array();
            $createdAt = (string) ($row['created_at'] ?? '');
            $action = (string) ($row['action'] ?? 'activity');
            $module = (string) (($row['module_name'] ?? '') ?: ($doc['module'] ?? 'DMS'));
            $severity = strtolower((string) ($row['severity'] ?? 'info'));
            $status = (string) ($row['status'] ?? 'Success');
            $description = (string) ($row['description'] ?? $row['action_reason'] ?? '');
            $userName = (string) (($row['user_name'] ?? '') ?: 'System');
            $documentNo = (string) (($doc['document_no'] ?? '') ?: ($documentId > 0 ? ('Document #' . $documentId) : '—'));
            $documentTitle = (string) (($doc['title'] ?? '') ?: $documentNo);

            if (!empty($filters['document_id']) && $documentId !== (int) $filters['document_id']) { continue; }
            if (!empty($filters['action']) && stripos($action, (string) $filters['action']) === false) { continue; }
            if (!empty($filters['module']) && strcasecmp($module, (string) $filters['module']) !== 0) { continue; }
            if (!empty($filters['severity']) && strcasecmp($severity, (string) $filters['severity']) !== 0) { continue; }
            if (!empty($filters['from_date']) && $createdAt < ((string) $filters['from_date'] . ' 00:00:00')) { continue; }
            if (!empty($filters['to_date']) && $createdAt > ((string) $filters['to_date'] . ' 23:59:59')) { continue; }
            if (!empty($filters['search'])) {
                $needle = strtolower((string) $filters['search']);
                $haystack = strtolower(implode(' ', array($action, $module, $description, $userName, $documentNo, $documentTitle)));
                if (strpos($haystack, $needle) === false) { continue; }
            }

            $row['document_id'] = $documentId;
            $row['document_no'] = $documentNo;
            $row['document_title'] = $documentTitle;
            $row['module_name'] = $module;
            $row['severity'] = $severity !== '' ? $severity : 'info';
            $row['status'] = $status !== '' ? $status : 'Success';
            $row['created_at'] = $createdAt;
            $row['user_name'] = $userName;
            $row['action'] = $action;
            $row['description'] = $description;
            $row['event_source'] = 'dms_audit_logs';
            $out[] = $row;
            if (count($out) >= $limit) { break; }
        }

        // A real-data fallback keeps the page useful on installations where the
        // audit table has not yet been backfilled. No demo records are created.
        if (empty($out)) {
            foreach (array_slice($visibleDocs, 0, $limit) as $doc) {
                $out[] = array(
                    'id' => (int) ($doc['db_id'] ?? $doc['id'] ?? 0),
                    'document_id' => (int) ($doc['db_id'] ?? $doc['id'] ?? 0),
                    'document_no' => (string) ($doc['document_no'] ?? ''),
                    'document_title' => (string) ($doc['title'] ?? 'Document'),
                    'user_id' => (int) ($doc['owner_user_id'] ?? 0),
                    'user_name' => (string) ($doc['owner'] ?? 'System'),
                    'action' => 'document_registered',
                    'description' => 'Document record registered in DMS.',
                    'module_name' => (string) ($doc['module'] ?? 'DMS'),
                    'severity' => 'info',
                    'status' => (string) ($doc['status'] ?? 'Success'),
                    'created_at' => (string) (($doc['created_at'] ?? '') ?: ($doc['updated_at'] ?? '')),
                    'event_source' => 'dms_documents',
                );
            }
        }

        return $out;
    }

    /** Treat MySQL zero dates as empty lifecycle values. */
    protected function nonZeroDmsDate($value)
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
            return '';
        }
        return $value;
    }

    protected function databaseDocumentsForUi($excludeVault = false, $lifecycleScope = 'active', $limit = 50)
    {
        if (!$this->tableExists('dms_documents')) { return array(); }
        try {
            $ctx = $this->userContext();
            if (empty($ctx['can_login'])) { return array(); }
            $scope = strtolower(trim((string) $lifecycleScope));
            if (!in_array($scope, array('active', 'archive', 'archived', 'trash', 'all'), true)) {
                $scope = 'active';
            }
            $queryScope = $scope === 'archive' ? 'archived' : $scope;
            $filters = array(
                'user_id' => (int) ($ctx['user_id'] ?? 0),
                'brand_id' => strtoupper(trim((string) ($ctx['brand_id'] ?? ''))),
                'branch_id' => strtoupper(trim((string) ($ctx['branch_id'] ?? ''))),
                'local_company_id' => (int) ($ctx['local_company_id'] ?? 0),
                'department_id' => (int) ($ctx['department_id'] ?? 0),
                'department_name' => (string) ($ctx['department_name'] ?? ''),
                'actor_email' => (string) ($ctx['email'] ?? ''),
                'actor_role' => (string) ($ctx['role_key'] ?? $ctx['role'] ?? 'employee'),
                'role_keys' => is_array($ctx['role_keys'] ?? null) ? $ctx['role_keys'] : array((string) ($ctx['role_key'] ?? 'employee')),
                'module_codes' => is_array($ctx['module_codes'] ?? null) ? $ctx['module_codes'] : (array) ($ctx['allowed_modules'] ?? array()),
                'team_ids' => is_array($ctx['team_ids'] ?? null) ? $ctx['team_ids'] : array(),
                'team_names' => is_array($ctx['team_names'] ?? null) ? $ctx['team_names'] : array(),
                'companies' => is_array($ctx['companies'] ?? null) ? $ctx['companies'] : array(),
                'actor_is_admin' => !empty($ctx['is_admin']) ? 1 : 0,
                'strict_actor_scope' => 1,
                'exclude_vault' => $excludeVault ? 1 : 0,
            );
            $rows = (new DmsDocumentQueryService())->query($filters, $queryScope, max(1000, (int) $limit * 5));
            $items = array();
            $lifecycleModel = class_exists('\\App\\Models\\Dms\\DocumentVaultModel') ? new \App\Models\Dms\DocumentVaultModel() : null;
            $accessService = new DocumentAccessService();
            foreach ($rows as $r) {
                if ($excludeVault && $this->documentRequiresVaultUnlock($r)) {
                    continue;
                }
                $recordType = (string) ($r['record_type'] ?? $r['related_record_type'] ?? $r['document_type'] ?? 'Document');
                $recordNo = (string) ($r['record_no'] ?? $r['related_record_no'] ?? '');
                $moduleName = (string) ($r['business_module'] ?? $r['module_name'] ?? 'DMS');
                $departmentName = (string) ($r['department_name'] ?? $r['department'] ?? $moduleName);
                $life = $lifecycleModel ? $lifecycleModel->normalizeDocumentLifecycle($r) : $r;
                $lifecycleStatus = (string) ($life['lifecycle_status'] ?? 'uploaded');
                $workflowStatus = (string) ($life['workflow_status'] ?? 'not_started');
                $approvalStatus = (string) ($life['approval_status'] ?? 'not_required');
                $esignStatus = (string) ($life['esign_status'] ?? 'not_required');
                $versionStatus = (string) ($life['version_status'] ?? 'current');
                $retentionStatus = (string) ($life['retention_status'] ?? 'active');
                $securityLevel = (string) ($life['security_level'] ?? 'internal');
                $documentScope = (string) ($life['document_scope'] ?? 'erp_record');
                $sourceType = (string) ($life['source_type'] ?? 'manual_upload');
                $items[] = array(
                    'id' => (string) $r['id'], 'db_id' => (int) $r['id'], 'source' => 'database',
                    'subject_user_id' => (int) ($r['subject_user_id'] ?? 0),
                    'subject_user_source' => (string) ($r['subject_user_source'] ?? ''),
                    'uploaded_by_user_id' => (int) ($r['uploaded_by_user_id'] ?? 0),
                    'uploaded_by_user_source' => (string) ($r['uploaded_by_user_source'] ?? ''),
                    'owner_user_id' => (int) ($r['owner_user_id'] ?? 0),
                    'department_id' => (int) ($r['department_id'] ?? 0),
                    'document_no' => (string) ($r['document_no'] ?? ('DMS-' . $r['id'])),
                    'title' => (string) ($r['title'] ?? $r['document_title'] ?? $r['file_name'] ?? 'Untitled'),
                    'type' => (string) ($r['document_type'] ?? 'Document'),
                    'category' => (string) (($r['category_name'] ?? '') ?: ($r['company_document_category'] ?? '') ?: ($r['document_type'] ?? '—')),
                    'folder' => (string) ($r['folder_name'] ?? $moduleName),
                    'department' => $departmentName,
                    'module' => $moduleName,
                    'owner' => (string) ($r['owner_name'] ?? 'Website User'),
                    'status' => (string) ($r['status'] ?? 'Draft'),
                    'version' => (string) ($r['version_no'] ?? $r['current_version'] ?? '1.0'),
                    'updated_at' => (string) ($r['updated_at'] ?? $r['created_at'] ?? ''),
                    'created_at' => (string) ($r['created_at'] ?? ''),
                    'description' => (string) ($r['description'] ?? ''),
                    'visibility' => (string) ($r['confidentiality_level'] ?? $r['confidentiality'] ?? 'Internal'),
                    'confidentiality' => (string) ($r['confidentiality_level'] ?? $r['confidentiality'] ?? 'Internal'),
                    'file_name' => (string) ($r['file_name'] ?? ''),
                    'file_type' => (string) ($r['mime_type'] ?? $r['file_type'] ?? ''),
                    'mime_type' => (string) ($r['mime_type'] ?? $r['file_type'] ?? ''),
                    'file_size' => (string) ($r['file_size'] ?? ''),
                    'expiry_date' => (string) (($r['expiry_date'] ?? '') ?: ($r['valid_to'] ?? '')),
                    'valid_from' => (string) ($r['valid_from'] ?? ''),
                    'valid_to' => (string) ($r['valid_to'] ?? ''),
                    'retention_due_date' => (string) ($r['retention_due_date'] ?? ''),
                    'archive_due_date' => (string) ($r['archive_due_date'] ?? ''),
                    'archived_at' => (string) ($r['archived_at'] ?? ''),
                    'archived_by_name' => (string) ($r['archived_by_name'] ?? ''),
                    'archive_reason' => (string) ($r['archive_reason'] ?? ''),
                    'legal_hold_flag' => !empty($r['legal_hold_flag']) ? 1 : 0,
                    'legal_hold_reason' => (string) ($r['legal_hold_reason'] ?? ''),
                    'purge_after_date' => (string) ($r['purge_after_date'] ?? ''),
                    'deleted_at' => (string) ($r['deleted_at'] ?? ''),
                    'deleted_by' => (string) ($r['deleted_by'] ?? ''),
                    'deleted_by_name' => (string) ($r['deleted_by_name'] ?? ''),
                    'delete_reason' => (string) ($r['delete_reason'] ?? ''),
                    'original_status' => (string) ($r['original_status'] ?? ''),
                    'disposal_reason' => (string) ($r['disposal_reason'] ?? ''),
                    'disposal_approval_status' => (string) ($r['disposal_approval_status'] ?? ''),
                    'business_scope' => (string) ($r['business_scope'] ?? ($recordNo !== '' ? 'ERP Record' : 'Company General')),
                    'business_module' => $moduleName,
                    'record_type' => $recordType,
                    'record_no' => $recordNo,
                    'linked_module' => $moduleName,
                    'linked_reference' => $recordNo !== '' ? ($recordType . ' / ' . $recordNo) : '—',
                    'document_scope' => $documentScope,
                    'document_scope_label' => $lifecycleModel ? $lifecycleModel->getScopeLabel($documentScope) : ucwords(str_replace('_', ' ', $documentScope)),
                    'source_type' => $sourceType,
                    'source_type_label' => $lifecycleModel ? $lifecycleModel->getSourceTypeLabel($sourceType) : ucwords(str_replace('_', ' ', $sourceType)),
                    'lifecycle_status' => $lifecycleStatus,
                    'lifecycle_status_label' => ucwords(str_replace('_', ' ', $lifecycleStatus)),
                    'workflow_status' => $workflowStatus,
                    'workflow_status_label' => ucwords(str_replace('_', ' ', $workflowStatus)),
                    'approval_status' => $approvalStatus,
                    'approval_status_label' => ucwords(str_replace('_', ' ', $approvalStatus)),
                    'esign_status' => $esignStatus,
                    'esign_status_label' => ucwords(str_replace('_', ' ', $esignStatus)),
                    'signed_at' => (string) ($r['signed_at'] ?? $life['signed_at'] ?? ''),
                    'signer_name' => (string) ($r['signer_name'] ?? $r['signed_by_name'] ?? $r['owner_name'] ?? ''),
                    'version_status' => $versionStatus,
                    'version_status_label' => ucwords(str_replace('_', ' ', $versionStatus)),
                    'is_checked_out' => !empty($r['is_checked_out']) ? 1 : 0,
                    'checked_out_by' => (int) ($r['checked_out_by'] ?? 0),
                    'checked_out_by_name' => (string) ($r['checked_out_by_name'] ?? ''),
                    'checked_out_at' => (string) ($r['checked_out_at'] ?? ''),
                    'checked_out_until' => (string) ($r['checked_out_until'] ?? ''),
                    'check_out_reason' => (string) ($r['check_out_reason'] ?? ''),
                    'checkout_status' => (string) ($r['checkout_status'] ?? (!empty($r['is_checked_out']) ? 'active' : 'none')),
                    'current_version_id' => (int) ($r['current_version_id'] ?? 0),
                    'previous_version_id' => (int) ($r['previous_version_id'] ?? 0),
                    'last_versioned_at' => (string) ($r['last_versioned_at'] ?? ''),
                    'retention_status' => $retentionStatus,
                    'retention_status_label' => ucwords(str_replace('_', ' ', $retentionStatus)),
                    'security_level' => $securityLevel,
                    'security_level_label' => ucwords(str_replace('_', ' ', $securityLevel)),
                    'uploaded_by_label' => (string) ($r['uploaded_by_label'] ?? $r['owner_name'] ?? 'Website User'),
                    'owner_role' => (string) ($r['owner_role'] ?? ($moduleName . ' Manager')),
                    'access_view' => (string) ($r['access_view'] ?? ($departmentName . ' Team')),
                    'access_approve' => (string) ($r['access_approve'] ?? ($moduleName . ' Head')),
                    'access_audit' => (string) ($r['access_audit'] ?? 'Auditor'),
                    'access_share' => (string) ($r['access_share'] ?? 'DMS Admin'),
                    'ocr_status' => (string) ($r['ocr_status'] ?? 'not_started'),
                    'ocr_status_label' => ucwords(str_replace('_', ' ', (string) ($r['ocr_status'] ?? 'not_started'))),
                    'ocr_provider' => (string) ($r['ocr_provider'] ?? 'mock_ocr'),
                    'ocr_confidence_score' => (float) ($r['ocr_confidence_score'] ?? 0),
                    'ocr_processed_at' => (string) ($r['ocr_processed_at'] ?? ''),
                    'ocr_text_excerpt' => (string) ($r['ocr_text_excerpt'] ?? ''),
                    'ai_metadata_status' => (string) ($r['ai_metadata_status'] ?? 'not_started'),
                    'ai_metadata_status_label' => ucwords(str_replace('_', ' ', (string) ($r['ai_metadata_status'] ?? 'not_started'))),
                    'ai_classification_status' => (string) ($r['ai_classification_status'] ?? 'not_started'),
                    'ai_classification_status_label' => ucwords(str_replace('_', ' ', (string) ($r['ai_classification_status'] ?? 'not_started'))),
                    'in_confidential_vault' => $this->documentRequiresVaultUnlock($life) || $this->documentRequiresVaultUnlock($r),
                );
                try {
                    $caps = $accessService->capabilities((int) $r['id'], $ctx);
                    $items[count($items) - 1] = array_merge($items[count($items) - 1], $caps);
                } catch (\Throwable $e) {
                    // list remains usable without per-doc caps
                }
            }
            $filtered = array();
            foreach ($items as $item) {
                $status = strtolower(trim((string) ($item['status'] ?? '')));
                $lifecycle = strtolower(trim((string) ($item['lifecycle_status'] ?? '')));
                $retention = strtolower(trim((string) ($item['retention_status'] ?? '')));
                $archivedAt = $this->nonZeroDmsDate((string) ($item['archived_at'] ?? ''));
                $deletedAt = $this->nonZeroDmsDate((string) ($item['deleted_at'] ?? ''));

                $isTrash = $deletedAt !== ''
                    || in_array($status, array('deleted','trashed','disposed','disposal pending'), true)
                    || in_array($lifecycle, array('deleted','trashed','disposed','disposal_pending'), true)
                    || in_array($retention, array('trash','disposed','disposal_due','disposal_pending'), true);
                $isArchived = !$isTrash && ($archivedAt !== ''
                    || strpos($status, 'archive') !== false
                    || $lifecycle === 'archived'
                    || $retention === 'archived');

                $include = $scope === 'all'
                    || ($scope === 'trash' && $isTrash)
                    || ($scope === 'archive' && $isArchived)
                    || ($scope === 'active' && !$isTrash && !$isArchived);
                if (!$include) { continue; }
                $filtered[] = $item;
                if (count($filtered) >= max(1, (int) $limit)) { break; }
            }
            return $filtered;
        } catch (\Throwable $e) { log_message('warning', 'DMS controller UI database docs failed: ' . $e->getMessage()); return array(); }
    }


    /**
     * Return only shares connected to documents visible to the current actor.
     */
    protected function databaseSharesForContext(array $ctx, array $visibleIds)
    {
        if (!$this->tableExists('dms_document_shares')) { return array(); }

        try {
            $role = strtolower((string) ($ctx['role_key'] ?? 'employee'));
            $userId = (int) ($ctx['user_id'] ?? 0);
            $email = strtolower(trim((string) ($ctx['email'] ?? '')));
            $canManageVisibleShares = !empty($ctx['is_admin'])
                || $role === 'dms_manager'
                || $role === 'dms_hr';

            $builder = $this->dmsDb()->table('dms_document_shares s')
                ->select('s.*, d.document_title, d.title, d.file_name, d.owner_name')
                ->join('dms_documents d', 'd.id = s.document_id', 'left');

            if (!empty($visibleIds)) {
                $builder->whereIn('s.document_id', $visibleIds);
            } elseif (!$canManageVisibleShares && $userId <= 0 && $email === '') {
                return array();
            }

            if (!$canManageVisibleShares) {
                // Employees see shares TO them (incoming) and shares THEY created (outgoing).
                $builder->groupStart();
                $builder->groupStart()->where('s.shared_with_id', $userId);
                if ($email !== '') {
                    if ($this->dmsColumnExists('dms_document_shares', 'shared_with_email')) {
                        $builder->orWhere('LOWER(s.shared_with_email)', $email);
                    }
                    if ($this->dmsColumnExists('dms_document_shares', 'shared_with_name')) {
                        $builder->orWhere('LOWER(s.shared_with_name)', $email);
                    }
                }
                $builder->groupEnd();
                if ($this->dmsColumnExists('dms_document_shares', 'created_by')) {
                    $builder->orWhere('s.created_by', $userId);
                }
                $builder->groupEnd();
            } elseif (empty($visibleIds)) {
                // Admin/manager with no visible doc list: still return actor-relevant shares.
                $builder->groupStart();
                $builder->where('s.shared_with_id', $userId);
                if ($email !== '') {
                    if ($this->dmsColumnExists('dms_document_shares', 'shared_with_email')) {
                        $builder->orWhere('LOWER(s.shared_with_email)', $email);
                    }
                }
                if ($this->dmsColumnExists('dms_document_shares', 'created_by')) {
                    $builder->orWhere('s.created_by', $userId);
                }
                $builder->groupEnd();
            }

            if ($this->dmsColumnExists('dms_document_shares', 'share_status')) {
                $builder->groupStart()->where('s.share_status', 'active')->orWhere('s.share_status', null)->orWhere('s.share_status', '')->groupEnd();
            }

            if ($this->dmsColumnExists('dms_document_shares', 'expires_at')) {
                $builder->groupStart()->where('s.expires_at', null)->orWhere('s.expires_at >=', $this->nowDateTime())->groupEnd();
            }

            $rows = $builder->orderBy('s.updated_at', 'DESC')->limit(100)->get()->getResultArray();
            $items = array();
            foreach ($rows as $row) {
                $sharedWithId = (int) ($row['shared_with_id'] ?? 0);
                $shareEmail = strtolower(trim((string) ($row['shared_with_email'] ?? '')));
                $shareName = strtolower(trim((string) ($row['shared_with_name'] ?? '')));
                $createdBy = (int) ($row['created_by'] ?? 0);

                // Incoming = shared TO current user. Outgoing = shared BY current user.
                $isIncoming = ($sharedWithId > 0 && $sharedWithId === $userId)
                    || ($email !== '' && ($shareEmail === $email || $shareName === $email));
                $isOutgoing = ($createdBy > 0 && $createdBy === $userId) && !$isIncoming;
                // If both match (self-share), prefer incoming for the recipient view.
                if ($isIncoming) {
                    $direction = 'in';
                } elseif ($isOutgoing || ($createdBy === $userId)) {
                    $direction = 'out';
                } else {
                    // Admin/manager viewing others' shares: treat as outgoing from creator's perspective.
                    $direction = 'out';
                }

                $documentId = (int) ($row['document_id'] ?? 0);
                $sharedByName = $this->resolveShareActorDisplayName($createdBy, (string) ($row['owner_name'] ?? ''));
                $sharedWithEmail = trim((string) ($row['shared_with_email'] ?? ''));
                $sharedWithLabel = (string) (($row['shared_with_name'] ?? '') ?: ($sharedWithEmail !== '' ? $sharedWithEmail : 'DMS User'));
                $expiresAt = trim((string) ($row['expires_at'] ?? ''));
                $docTitle = (string) (($row['document_title'] ?? '') ?: ($row['title'] ?? '') ?: ($row['file_name'] ?? ($documentId > 0 ? ('Document #' . $documentId) : 'Untitled document')));
                $permission = (string) ($row['permission_level'] ?? 'View');
                $status = (string) (($row['share_status'] ?? '') ?: 'Active');

                $items[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'document_id' => $documentId,
                    'doc_id' => $documentId,
                    'document_title' => $docTitle,
                    'title' => $docTitle,
                    'doc' => $docTitle,
                    'by' => $sharedByName,
                    'shared_by' => $sharedByName,
                    'shared_by_name' => $sharedByName,
                    'with' => $sharedWithLabel,
                    'shared_with_name' => (string) ($row['shared_with_name'] ?? $sharedWithLabel),
                    'shared_with_email' => $sharedWithEmail,
                    'shared_with_id' => $sharedWithId,
                    'shared_with_type' => (string) ($row['shared_with_type'] ?? 'User'),
                    'access' => $permission,
                    'permission_level' => $permission,
                    'expires_at' => $expiresAt,
                    'expiry' => $expiresAt !== '' ? $expiresAt : 'No expiry',
                    'status' => $status,
                    'share_status' => $status,
                    'direction' => $direction,
                    'shared_with_me' => $isIncoming ? 1 : 0,
                    'shared_by_me' => ($createdBy === $userId) ? 1 : 0,
                    'created_by' => $createdBy,
                    'allow_download' => isset($row['allow_download']) ? (int) $row['allow_download'] : 1,
                    'allow_reshare' => isset($row['allow_reshare']) ? (int) $row['allow_reshare'] : 0,
                );
            }
            return $items;
        } catch (\Throwable $e) {
            log_message('warning', 'DMS scoped share query failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Display name for a share creator (Factor / DMS profile), not document owner_name.
     *
     * @param int    $factorUserId
     * @param string $fallback
     * @return string
     */
    protected function resolveShareActorDisplayName($factorUserId, $fallback = '')
    {
        $factorUserId = (int) $factorUserId;
        $fallback = trim((string) $fallback);
        if ($factorUserId <= 0) {
            return $fallback !== '' ? $fallback : 'DMS User';
        }

        try {
            if ($this->tableExists('dms_users')) {
                $row = $this->dmsDb()->table('dms_users')
                    ->select('display_name, email')
                    ->where('factor_user_id', $factorUserId)
                    ->orderBy('id', 'DESC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();
                $name = trim((string) ($row['display_name'] ?? ''));
                if ($name !== '') {
                    return $name;
                }
                $email = trim((string) ($row['email'] ?? ''));
                if ($email !== '') {
                    return $email;
                }
            }
        } catch (\Throwable $e) {
            // Fall through to Factor identity.
        }

        try {
            $factorDb = $this->factorDb();
            $factorTable = $this->detectFactorUserTable($factorDb);
            if ($factorTable !== '') {
                $row = $this->loadFactorUserRow($factorDb, $factorTable, $factorUserId, '');
                if (is_array($row) && !empty($row)) {
                    foreach (array('display_name', 'full_name', 'name', 'first_name', 'email') as $key) {
                        $value = trim((string) ($row[$key] ?? ''));
                        if ($value !== '') {
                            if ($key === 'first_name') {
                                $last = trim((string) ($row['last_name'] ?? ''));
                                return trim($value . ($last !== '' ? (' ' . $last) : ''));
                            }
                            return $value;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fall through.
        }

        return $fallback !== '' ? $fallback : ('User #' . $factorUserId);
    }

    /**
     * Build the current actor's approval/signature task list.
     */
    protected function databaseAssignedTasksForContext(array $ctx, array $visibleIds)
    {
        if (empty($visibleIds)) { return array(); }

        $role = strtolower((string) ($ctx['role_key'] ?? 'employee'));
        $userId = (int) ($ctx['user_id'] ?? 0);
        $email = strtolower(trim((string) ($ctx['email'] ?? '')));
        $canManageAllTasks = !empty($ctx['is_admin']) || $role === 'dms_manager';
        $tasks = array();

        try {
            if ($this->tableExists('dms_approvals')) {
                $builder = $this->dmsDb()->table('dms_approvals a')
                    ->select('a.*, d.document_title, d.title, d.file_name, d.department, d.department_name')
                    ->join('dms_documents d', 'd.id = a.document_id', 'left')
                    ->whereIn('a.document_id', $visibleIds);

                if (!$canManageAllTasks) {
                    $builder->where('a.approver_user_id', $userId);
                }

                $rows = $builder->orderBy('a.updated_at', 'DESC')->limit(100)->get()->getResultArray();
                foreach ($rows as $row) {
                    $status = strtolower(trim((string) ($row['approval_status'] ?? 'pending')));
                    if (strpos($status, 'approved') !== false || strpos($status, 'reject') !== false || strpos($status, 'complete') !== false) {
                        continue;
                    }
                    $tasks[] = array(
                        'kind' => 'approval',
                        'id' => (int) ($row['id'] ?? 0),
                        'document_id' => (int) ($row['document_id'] ?? 0),
                        'title' => (string) (($row['document_title'] ?? '') ?: ($row['title'] ?? '') ?: ($row['file_name'] ?? 'Document')),
                        'department' => (string) (($row['department_name'] ?? '') ?: ($row['department'] ?? '')),
                        'status' => (string) ($row['approval_status'] ?? 'Pending Approval'),
                        'stage' => (string) ($row['approval_stage'] ?? 'Review'),
                        'updated_at' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
                    );
                }
            }

            if ($this->tableExists('dms_esign_requests')) {
                $builder = $this->dmsDb()->table('dms_esign_requests e')
                    ->select('e.*, d.document_title, d.title, d.file_name, d.department, d.department_name')
                    ->join('dms_documents d', 'd.id = e.document_id', 'left')
                    ->whereIn('e.document_id', $visibleIds);

                if (!$canManageAllTasks) {
                    $builder->groupStart()->where('e.signer_user_id', $userId);
                    if ($email !== '' && $this->dmsColumnExists('dms_esign_requests', 'signer_email')) {
                        $builder->orWhere('LOWER(e.signer_email)', $email);
                    }
                    $builder->groupEnd();
                }

                $rows = $builder->orderBy('e.updated_at', 'DESC')->limit(100)->get()->getResultArray();
                foreach ($rows as $row) {
                    $status = strtolower(trim((string) (($row['request_status'] ?? '') ?: ($row['esign_status'] ?? 'pending'))));
                    if (strpos($status, 'signed') !== false || strpos($status, 'declin') !== false || strpos($status, 'complete') !== false || strpos($status, 'cancel') !== false) {
                        continue;
                    }
                    $tasks[] = array(
                        'kind' => 'signature',
                        'id' => (int) ($row['id'] ?? 0),
                        'document_id' => (int) ($row['document_id'] ?? 0),
                        'title' => (string) (($row['document_title'] ?? '') ?: ($row['title'] ?? '') ?: ($row['file_name'] ?? 'Document')),
                        'department' => (string) (($row['department_name'] ?? '') ?: ($row['department'] ?? '')),
                        'status' => (string) (($row['esign_status'] ?? '') ?: ($row['request_status'] ?? 'Pending')),
                        'stage' => 'Signature',
                        'updated_at' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
                    );
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS scoped task query failed: ' . $e->getMessage());
        }

        usort($tasks, function ($left, $right) {
            return strcmp((string) ($right['updated_at'] ?? ''), (string) ($left['updated_at'] ?? ''));
        });
        return array_slice($tasks, 0, 100);
    }

    /**
     * Activity is restricted to visible documents. This avoids legacy numeric user
     * IDs being mistaken for current factor_db user IDs.
     */
    protected function databaseActivityForContext(array $ctx, array $visibleIds)
    {
        if (empty($visibleIds) || !$this->tableExists('dms_audit_logs')) { return array(); }

        try {
            $builder = $this->dmsDb()->table('dms_audit_logs')
                ->whereIn('document_id', $visibleIds)
                ->orderBy('created_at', 'DESC')
                ->limit(20);
            $rows = $builder->get()->getResultArray();
            $items = array();
            foreach ($rows as $row) {
                $items[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'document_id' => (int) ($row['document_id'] ?? 0),
                    'user' => (string) (($row['user_name'] ?? '') ?: 'DMS User'),
                    'action' => (string) (($row['action'] ?? '') ?: 'updated'),
                    'description' => (string) (($row['description'] ?? '') ?: 'Document activity'),
                    'status' => (string) (($row['status'] ?? '') ?: 'Success'),
                    'severity' => (string) (($row['severity'] ?? '') ?: 'info'),
                    'time' => (string) ($row['created_at'] ?? ''),
                    'created_at' => (string) ($row['created_at'] ?? ''),
                );
            }
            return $items;
        } catch (\Throwable $e) {
            log_message('warning', 'DMS scoped activity query failed: ' . $e->getMessage());
            return array();
        }
    }

    protected function buildRoleAwareDashboardStats(array $documents, array $shares, array $tasks)
    {
        $stats = array(
            'total' => count($documents),
            'approved' => 0,
            'pending_tasks' => count($tasks),
            'pending_approvals' => 0,
            'pending_signatures' => 0,
            'expiring' => 0,
            'confidential' => 0,
            'shared' => count($shares),
            'company_documents' => 0,
            'ocr_review' => 0,
            'employee_documents' => 0,
        );

        $today = strtotime(date('Y-m-d'));
        $next60 = strtotime('+60 days');

        foreach ($documents as $document) {
            $status = strtolower((string) (($document['approval_status'] ?? '') . ' ' . ($document['status'] ?? '') . ' ' . ($document['lifecycle_status'] ?? '')));
            $security = strtolower((string) (($document['security_level'] ?? '') . ' ' . ($document['confidentiality'] ?? '') . ' ' . ($document['visibility'] ?? '')));
            $expiry = (string) (($document['valid_to'] ?? '') ?: ($document['expiry_date'] ?? ''));
            $module = strtolower((string) (($document['module'] ?? '') . ' ' . ($document['department'] ?? '') . ' ' . ($document['type'] ?? '')));

            if (strpos($status, 'approved') !== false || strpos($status, 'published') !== false || strpos($status, 'signed') !== false) { $stats['approved']++; }
            if (strpos($security, 'confidential') !== false || strpos($security, 'restricted') !== false) { $stats['confidential']++; }
            if (($document['document_scope'] ?? '') === 'company_general') { $stats['company_documents']++; }
            if (preg_match('/\b(hr|hrms|human\s*resources?|employee|talent|payroll)\b/i', $module)) { $stats['employee_documents']++; }
            if (in_array(strtolower((string) ($document['ocr_status'] ?? '')), array('queued', 'processing', 'review_required'), true)
                || strpos(strtolower((string) ($document['ai_metadata_status'] ?? '')), 'review') !== false) {
                $stats['ocr_review']++;
            }
            if ($expiry !== '') {
                $timestamp = strtotime($expiry);
                if ($timestamp !== false && $timestamp >= $today && $timestamp <= $next60) { $stats['expiring']++; }
            }
        }

        foreach ($tasks as $task) {
            if (($task['kind'] ?? '') === 'signature') { $stats['pending_signatures']++; }
            else { $stats['pending_approvals']++; }
        }

        return $stats;
    }

    /**
     * Verified launcher bridge → read website user from factor_db / factor_db2
     * (same identity store Finance sync uses when the HTTP API is down).
     *
     * @param int $expectedUserId
     * @param string $expectedEmail
     * @return array
     */
    protected function loadFactorDbUserForVerifiedBridge($expectedUserId, $expectedEmail = '')
    {
        $expectedUserId = (int) $expectedUserId;
        $expectedEmail = strtolower(trim((string) $expectedEmail));
        if ($expectedUserId <= 0) {
            return array('success' => false);
        }

        try {
            $factorDb = $this->factorDb();
            $factorTable = $this->detectFactorUserTable($factorDb);
            if ($factorTable === '') {
                return array('success' => false);
            }
            $row = $this->loadFactorUserRow($factorDb, $factorTable, $expectedUserId, $expectedEmail);
            if (empty($row)) {
                return array('success' => false);
            }
            $normalized = $this->normalizeFactorUserRow($row);
            $resolvedId = (int) ($normalized['id'] ?? 0);
            if ($resolvedId !== $expectedUserId) {
                return array('success' => false);
            }
            $resolvedEmail = strtolower(trim((string) ($normalized['email'] ?? '')));
            if ($expectedEmail !== '' && $resolvedEmail !== '' && strcasecmp($expectedEmail, $resolvedEmail) !== 0) {
                return array('success' => false);
            }
            return array(
                'success' => true,
                'user' => $row,
                'source' => 'factor_db_verified_bridge',
                'status_code' => 200,
            );
        } catch (\Throwable $e) {
            log_message('error', 'DMS factor_db verified bridge lookup failed: ' . $e->getMessage());
            return array('success' => false);
        }
    }

    /**
     * Resolve company/brand the same way Finance / HRMS / Procurement do:
     * Factor user id → erp_users → erp_user_brand_access / members / module access.
     *
     * @param int $factorUserId
     * @param string $email
     * @param int $brandHintId
     * @param int $branchHintId
     * @return array
     */
    protected function resolveErpMembershipContext($factorUserId, $email = '', $brandHintId = 0, $branchHintId = 0)
    {
        $empty = array(
            'brand_id' => 0,
            'branch_id' => 0,
            'brand_name' => '',
            'brand_code' => '',
            'branch_name' => '',
            'department_id' => 0,
            'department_name' => '',
            'designation_name' => '',
            'erp_user_id' => 0,
            'is_erp_admin' => 0,
            'allowed_brand_ids' => array(),
            'companies' => array(),
            'has_dms_module' => 0,
        );

        $factorUserId = (int) $factorUserId;
        $email = trim((string) $email);
        $brandHintId = (int) $brandHintId;
        $branchHintId = (int) $branchHintId;
        if ($factorUserId <= 0 && $email === '') {
            return $empty;
        }
        // ERP membership is not a human authorization source.
        return $empty;

        try {
            $db = $this->erpDb();
            if (!$this->erpTableExists($db, 'erp_users')) {
                return $empty;
            }

            $userBuilder = $db->table('erp_users')->where('status', 'active')->groupStart();
            $hasCond = false;
            if ($factorUserId > 0) {
                $userBuilder->where('external_user_id', $factorUserId)->orWhere('id', $factorUserId);
                $hasCond = true;
            }
            if ($email !== '') {
                if ($hasCond) {
                    $userBuilder->orWhere('email', $email)->orWhere('external_email', $email);
                } else {
                    $userBuilder->where('email', $email)->orWhere('external_email', $email);
                }
                $hasCond = true;
            }
            $userBuilder->groupEnd();
            if (!$hasCond) {
                return $empty;
            }

            $erpUser = $userBuilder->orderBy('id', 'ASC')->get()->getRowArray();
            if (!is_array($erpUser) || empty($erpUser['id'])) {
                return $empty;
            }

            $erpUserId = (int) $erpUser['id'];
            $empty['erp_user_id'] = $erpUserId;
            $brandId = 0;
            $branchId = $branchHintId > 0 ? $branchHintId : 0;
            $allowedBrandIds = array();
            $companies = array();
            $departmentId = 0;
            $departmentName = '';
            $designationName = '';
            $brandName = '';
            $brandCode = '';
            $branchName = '';
            $isErpAdmin = 0;

            if ($this->erpTableExists($db, 'erp_user_brand_access')) {
                $accessBuilder = $db->table('erp_user_brand_access')
                    ->where('user_id', $erpUserId)
                    ->where('access_status', 'active');
                if ($brandHintId > 0) {
                    // Prefer hinted brand when membership allows it; still load all for company list.
                }
                $accessRows = $accessBuilder
                    ->orderBy('is_default', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();

                foreach ($accessRows as $row) {
                    $bid = (int) ($row['brand_id'] ?? 0);
                    if ($bid > 0) {
                        $allowedBrandIds[] = $bid;
                    }
                }
                $allowedBrandIds = array_values(array_unique($allowedBrandIds));

                $selected = array();
                if ($brandHintId > 0) {
                    foreach ($accessRows as $row) {
                        if ((int) ($row['brand_id'] ?? 0) === $brandHintId) {
                            $selected = $row;
                            break;
                        }
                    }
                }
                if (empty($selected) && !empty($accessRows)) {
                    $selected = $accessRows[0];
                }
                if (!empty($selected)) {
                    $brandId = (int) ($selected['brand_id'] ?? 0);
                    if ($branchId <= 0) {
                        $branchId = (int) ($selected['branch_id'] ?? 0);
                    }
                    $departmentId = (int) ($selected['department_id'] ?? 0);
                    $departmentName = (string) ($selected['department_name'] ?? '');
                    $designationName = (string) ($selected['designation_name'] ?? '');
                }
                if ($brandId <= 0 && !empty($allowedBrandIds)) {
                    $brandId = (int) $allowedBrandIds[0];
                }
            }

            if ($brandId <= 0 && $this->erpTableExists($db, 'erp_brand_members')) {
                $member = null;
                if ($brandHintId > 0) {
                    $member = $db->table('erp_brand_members')
                        ->where('user_id', $erpUserId)
                        ->where('member_status', 'active')
                        ->where('brand_id', $brandHintId)
                        ->orderBy('id', 'ASC')
                        ->get()
                        ->getRowArray();
                }
                if (empty($member)) {
                    $member = $db->table('erp_brand_members')
                        ->where('user_id', $erpUserId)
                        ->where('member_status', 'active')
                        ->orderBy('id', 'ASC')
                        ->get()
                        ->getRowArray();
                }
                if (!empty($member['brand_id'])) {
                    $brandId = (int) $member['brand_id'];
                    $allowedBrandIds[] = $brandId;
                }
            }

            if ($this->erpTableExists($db, 'erp_user_module_access')) {
                $modRows = $db->table('erp_user_module_access')
                    ->where('user_id', $erpUserId)
                    ->where('access_status', 'active')
                    ->whereIn('module_key', array('dms', 'DMS', 'document', 'documents'))
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();
                if (!empty($modRows)) {
                    $empty['has_dms_module'] = 1;
                    if ($brandId <= 0) {
                        $brandId = (int) ($modRows[0]['brand_id'] ?? 0);
                    }
                    foreach ($modRows as $row) {
                        $bid = (int) ($row['brand_id'] ?? 0);
                        if ($bid > 0) {
                            $allowedBrandIds[] = $bid;
                        }
                    }
                }
                // Also accept any active module membership brand (Finance/HRMS/Procurement users).
                if ($brandId <= 0) {
                    $anyMod = $db->table('erp_user_module_access')
                        ->where('user_id', $erpUserId)
                        ->where('access_status', 'active')
                        ->orderBy('id', 'ASC')
                        ->limit(1)
                        ->get()
                        ->getRowArray();
                    if (!empty($anyMod['brand_id'])) {
                        $brandId = (int) $anyMod['brand_id'];
                        $allowedBrandIds[] = $brandId;
                    }
                }
            }

            $allowedBrandIds = array_values(array_unique(array_filter(array_map('intval', $allowedBrandIds))));

            if ($this->erpTableExists($db, 'erp_brands') && !empty($allowedBrandIds)) {
                $brandRows = $db->table('erp_brands')
                    ->whereIn('id', $allowedBrandIds)
                    ->where('status', 'active')
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();
                foreach ($brandRows as $b) {
                    $id = (int) ($b['id'] ?? 0);
                    $name = (string) (($b['brand_name'] ?? '') ?: ($b['name'] ?? '') ?: ('Brand ' . $id));
                    $code = (string) ($b['brand_code'] ?? '');
                    $companies[] = array(
                        'id' => $id,
                        'name' => $name,
                        'brand' => $name,
                        'code' => $code,
                        'logo' => (string) ($b['logo_path'] ?? ''),
                        'status' => 'active',
                    );
                    if ($id === $brandId) {
                        $brandName = $name;
                        $brandCode = $code;
                    }
                }
            } elseif ($brandId > 0 && $this->erpTableExists($db, 'erp_brands')) {
                $b = $db->table('erp_brands')->where('id', $brandId)->get()->getRowArray();
                if (!empty($b)) {
                    $brandName = (string) (($b['brand_name'] ?? '') ?: ($b['name'] ?? ''));
                    $brandCode = (string) ($b['brand_code'] ?? '');
                    $companies[] = array(
                        'id' => $brandId,
                        'name' => $brandName,
                        'brand' => $brandName,
                        'code' => $brandCode,
                        'logo' => '',
                        'status' => 'active',
                    );
                }
            }

            if ($branchId > 0 && $this->erpTableExists($db, 'erp_branches')) {
                $br = $db->table('erp_branches')->where('id', $branchId)->get()->getRowArray();
                if (!empty($br)) {
                    $branchName = (string) (($br['branch_name'] ?? '') ?: ($br['name'] ?? ''));
                }
            }

            // Elevate when ERP role is OWNER/ADMIN (same pattern as ERP modules).
            if ($this->erpTableExists($db, 'erp_user_roles') && $this->erpTableExists($db, 'erp_roles')) {
                $roleRows = $db->table('erp_user_roles ur')
                    ->select('r.role_key, r.role_name')
                    ->join('erp_roles r', 'r.id = ur.role_id', 'left')
                    ->where('ur.user_id', $erpUserId)
                    ->groupStart()
                        ->where('ur.brand_id', $brandId)
                        ->orWhere('ur.brand_id', 0)
                        ->orWhere('ur.brand_id', null)
                    ->groupEnd()
                    ->limit(20)
                    ->get()
                    ->getResultArray();
                foreach ($roleRows as $rr) {
                    $rk = strtolower(trim((string) (($rr['role_key'] ?? '') . ' ' . ($rr['role_name'] ?? ''))));
                    // Match erp_owner / brand_admin too (underscore roles are one \b word).
                    if (preg_match('/(^|[^a-z])(erp_)?(owner|admin|administrator|super[\s_-]*admin|brand_admin)([^a-z]|$)/', $rk)
                        || in_array(strtolower(trim((string) ($rr['role_key'] ?? ''))), array('erp_owner', 'owner', 'admin', 'administrator', 'superadmin', 'super_admin', 'brand_admin'), true)) {
                        $isErpAdmin = 1;
                        break;
                    }
                }
            }

            return array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'brand_name' => $brandName,
                'brand_code' => $brandCode,
                'branch_name' => $branchName,
                'department_id' => $departmentId,
                'department_name' => $departmentName,
                'designation_name' => $designationName,
                'erp_user_id' => $erpUserId,
                'is_erp_admin' => $isErpAdmin,
                'allowed_brand_ids' => $allowedBrandIds,
                'companies' => $companies,
                'has_dms_module' => (int) ($empty['has_dms_module'] ?? 0),
            );
        } catch (\Throwable $e) {
            log_message('error', 'DMS ERP membership resolve failed: ' . $e->getMessage());
            return $empty;
        }
    }

    protected function erpDb()
    {
        // Match Finance: reuse the app Database.php credentials and only swap the schema to erp_db.
        // Production servers often have ERP_DB_* env unset; Factor/Finance still work via Config\Database.
        try {
            $config = config('Database');
            $connection = array();
            if ($config && isset($config->default)) {
                $connection = (array) $config->default;
            }
            if (!empty($connection)) {
                $connection['database'] = getenv('ERP_DB_DATABASE') !== false && trim((string) getenv('ERP_DB_DATABASE')) !== ''
                    ? trim((string) getenv('ERP_DB_DATABASE'))
                    : 'erp_db';
                if (getenv('ERP_DB_HOST') !== false && trim((string) getenv('ERP_DB_HOST')) !== '') {
                    $connection['hostname'] = trim((string) getenv('ERP_DB_HOST'));
                }
                if (getenv('ERP_DB_USERNAME') !== false && trim((string) getenv('ERP_DB_USERNAME')) !== '') {
                    $connection['username'] = trim((string) getenv('ERP_DB_USERNAME'));
                }
                if (getenv('ERP_DB_PASSWORD') !== false) {
                    $connection['password'] = (string) getenv('ERP_DB_PASSWORD');
                }
                if (getenv('ERP_DB_PORT') !== false && (int) getenv('ERP_DB_PORT') > 0) {
                    $connection['port'] = (int) getenv('ERP_DB_PORT');
                }
                return \Config\Database::connect($connection, false);
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS erpDb via Config\\Database failed: ' . $e->getMessage());
        }

        if (class_exists('\\Config\\ERP_Database') && method_exists('\\Config\\ERP_Database', 'ci')) {
            try {
                return \Config\ERP_Database::ci();
            } catch (\Throwable $e) {
                log_message('warning', 'DMS erpDb via ERP_Database::ci failed: ' . $e->getMessage());
            }
        }

        $config = array(
            'DSN' => '',
            'hostname' => getenv('ERP_DB_HOST') ?: '127.0.0.1',
            'username' => getenv('ERP_DB_USERNAME') ?: 'root',
            'password' => getenv('ERP_DB_PASSWORD') !== false ? (string) getenv('ERP_DB_PASSWORD') : 'mysql',
            'database' => getenv('ERP_DB_DATABASE') ?: 'erp_db',
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug' => (ENVIRONMENT !== 'production'),
            'charset' => 'utf8mb4',
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre' => '',
            'encrypt' => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => array(),
            'port' => (int) (getenv('ERP_DB_PORT') ?: 3306),
        );
        return \Config\Database::connect($config, false);
    }

    /**
     * Keep dms_users brand/branch in sync with the resolved ERP membership.
     *
     * @param int   $dmsUserId
     * @param int   $brandId
     * @param int   $branchId
     * @param array $erpMembership
     * @return void
     */
    protected function persistDmsUserBrandContext($dmsUserId, $brandId, $branchId, array $erpMembership = array())
    {
        $dmsUserId = (int) $dmsUserId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        if ($dmsUserId <= 0 || $brandId === '' || $branchId === '' || !$this->tableExists('dms_users')) {
            return;
        }
        try {
            $brandCode = $brandId;
            $branchCode = $branchId;
            $payload = $this->filterDmsTableColumns('dms_users', array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'brand_name' => (string) ($erpMembership['brand_name'] ?? ''),
                'brand_code' => $brandCode,
                'branch_name' => (string) ($erpMembership['branch_name'] ?? ''),
                'branch_code' => $branchCode,
                'department_id' => (int) ($erpMembership['department_id'] ?? 0),
                'department_name' => (string) ($erpMembership['department_name'] ?? ''),
                'designation_name' => (string) ($erpMembership['designation_name'] ?? ''),
                'updated_at' => $this->nowDateTime(),
            ));
            // Do not blank existing labels with empty ERP strings.
            foreach (array('brand_name', 'brand_code', 'branch_name', 'branch_code', 'department_name', 'designation_name') as $labelKey) {
                if (array_key_exists($labelKey, $payload) && trim((string) $payload[$labelKey]) === '') {
                    unset($payload[$labelKey]);
                }
            }
            if ((int) ($payload['department_id'] ?? 0) <= 0) {
                unset($payload['department_id']);
            }
            if (!empty($payload)) {
                $this->dmsDb()->table('dms_users')->where('id', $dmsUserId)->update($payload);
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS persist brand context failed: ' . $e->getMessage());
        }
    }

    protected function erpTableExists($db, $table)
    {
        try { return $db->tableExists($table); } catch (\Throwable $e) { return false; }
    }

    protected function getErpRecordSummary($moduleName, $recordNo, $recordType = '')
    {
        $moduleName = trim((string) $moduleName); $recordNo = trim((string) $recordNo);
        if ($moduleName === '' || $recordNo === '') { return array('found' => false); }
        try {
            $db = $this->erpDb();
            if ($this->erpTableExists($db, 'erp_requests')) {
                $builder = $db->table('erp_requests')
                    ->groupStart()->where('request_no', $recordNo)->orWhere('id', ctype_digit($recordNo) ? (int) $recordNo : 0)->groupEnd()
                    ->groupStart()->where('source_module', strtolower($moduleName))->orWhere('target_module', strtolower($moduleName))->groupEnd()->limit(1);
                $row = $builder->get()->getRowArray();
                if (!empty($row)) {
                    return array('found'=>true,'source'=>'erp_bridge','module'=>$moduleName,'record_no'=>(string)($row['request_no']??$recordNo),'record_id'=>(string)($row['id']??''),'record_type'=>(string)($row['request_type']??$recordType),'status'=>(string)($row['request_status']??''),'approval_status'=>(string)($row['approval_status']??''),'title'=>strtoupper($moduleName).' '.(string)($row['request_no']??$recordNo),'payload'=>json_decode((string)($row['request_payload_json']??'{}'), true) ?: array());
                }
            }
        } catch (\Throwable $e) { log_message('warning', 'DMS controller ERP lookup failed: ' . $e->getMessage()); }
        return $this->catalogSummary($moduleName, $recordNo, $recordType);
    }

    protected function searchErpRecords($moduleName, $query = '', $limit = 20)
    {
        $items = array();
        try {
            $db = $this->erpDb();
            if ($this->erpTableExists($db, 'erp_requests')) {
                $builder = $db->table('erp_requests')->select('id, request_no, request_type, source_module, target_module, request_status, approval_status, created_at')->limit(max(1, min(100, (int) $limit)))->orderBy('created_at', 'DESC');
                if (trim((string) $moduleName) !== '') { $m = strtolower(trim((string) $moduleName)); $builder->groupStart()->where('source_module', $m)->orWhere('target_module', $m)->groupEnd(); }
                if (trim((string) $query) !== '') { $q = trim((string) $query); $builder->groupStart()->like('request_no', $q)->orLike('request_type', $q)->groupEnd(); }
                foreach ($builder->get()->getResultArray() as $r) {
                    $items[] = array('id'=>(string)$r['id'],'record_no'=>(string)$r['request_no'],'record_type'=>(string)$r['request_type'],'module'=>$moduleName ?: (string)($r['source_module'] ?: $r['target_module']),'title'=>(string)$r['request_no'],'status'=>(string)$r['request_status']);
                }
            }
        } catch (\Throwable $e) { log_message('warning', 'DMS controller ERP search failed: ' . $e->getMessage()); }
        if (!empty($items)) { return array('items'=>$items,'source'=>'erp_bridge'); }
        $catalog = array_values($this->erpCatalog());
        if ($moduleName !== '') { $catalog = array_values(array_filter($catalog, function ($r) use ($moduleName) { return strtolower($r['module']) === strtolower((string) $moduleName); })); }
        if ($query !== '') { $catalog = array_values(array_filter($catalog, function ($r) use ($query) { return stripos($r['record_no'].' '.$r['title'].' '.$r['record_type'], (string) $query) !== false; })); }
        return array('items'=>array_slice($catalog, 0, max(1, (int)$limit)), 'source'=>'catalog');
    }

    protected function templateFields($templateKey, $recordId, $moduleName = '')
    {
        $summary = $this->getErpRecordSummary($moduleName !== '' ? $moduleName : 'HRMS', $recordId, $templateKey);
        $fields = array('company_name'=>getenv('DMS_COMPANY_NAME') ?: 'eFactor ERP','document_date'=>date('d M Y'),'record_no'=>(string)($summary['record_no']??$recordId),'module_name'=>(string)($summary['module']??$moduleName),'record_type'=>(string)($summary['record_type']??$templateKey),'status'=>(string)($summary['status']??''));
        $key = strtolower((string) $templateKey);
        if (strpos($key, 'offer') !== false || strpos($key, 'appointment') !== false) { $fields += array('employee_name'=>'Employee Name','designation'=>'Designation','department'=>'Department','joining_date'=>date('d M Y'),'salary_ctc'=>'As per HRMS record','hr_signatory_name'=>'HR Manager'); }
        elseif (strpos($key, 'invoice') !== false || strpos($key, 'po') !== false || strpos($key, 'purchase') !== false) { $fields += array('vendor_name'=>'Vendor Name','po_number'=>(string)($summary['record_no']??$recordId),'amount'=>'0.00','tax_amount'=>'0.00','payment_terms'=>'As agreed'); }
        return array('fields'=>$fields, 'summary'=>$summary, 'source'=>(string)($summary['source']??'catalog'));
    }

    private function catalogSummary($module, $recordNo, $recordType)
    {
        foreach ($this->erpCatalog() as $row) { if (strtolower($row['module']) === strtolower($module) && strtolower($row['record_no']) === strtolower($recordNo)) { $row['found'] = true; $row['source'] = 'catalog'; return $row; } }
        return array('found'=>false,'source'=>'catalog','module'=>$module,'record_no'=>$recordNo,'record_type'=>$recordType,'title'=>$module.' '.$recordNo,'status'=>'Draft');
    }

    private function erpCatalog()
    {
        return array(
            array('id'=>'EMP001','module'=>'HRMS','record_no'=>'EMP001','record_type'=>'employee','title'=>'Rahul Sharma','status'=>'Active'),
            array('id'=>'INV-REQ-001','module'=>'Inventory','record_no'=>'REQ-INV-NOTIF-20260623105511','record_type'=>'purchase_request','title'=>'Inventory Purchase Request','status'=>'Submitted'),
            array('id'=>'PO-001','module'=>'Procurement','record_no'=>'PO-2026-0001','record_type'=>'purchase_order','title'=>'Purchase Order','status'=>'Approved'),
            array('id'=>'FIN-001','module'=>'Finance','record_no'=>'PAY-2026-0001','record_type'=>'payment','title'=>'Vendor Payment','status'=>'Pending'),
            array('id'=>'AST-001','module'=>'Assets','record_no'=>'AST-2026-0001','record_type'=>'asset','title'=>'Laptop Asset','status'=>'Assigned'),
        );
    }
}
