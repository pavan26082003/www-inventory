<?php

namespace App\Controllers\finance;

use App\Controllers\Security_Controller;
use App\Models\finance\FinanceBaseModel;
use Config\Finance_Database;

/**
 * Finance_BaseController
 *
 * Main website -> FinCore Finance bridge.
 * Example URL: /finance?user_id={main_user_id}&appuser={name}
 *
 * This controller resolves the main website user, stores finance context in session,
 * and gives every Finance controller/page the same company/user/role context.
 *
 * PHP 7.4.33 compatible.
 */
class Finance_BaseController extends Security_Controller
{
    /**
     * Production/live mode: every Finance user must exist in finance_users.
     */
    protected bool $financeDevelopmentMode = false;
    protected bool $financeStrictDbUserMapping = true;

    /**
     * Fallback values are only used inside access-denied messages when no DB user is resolved.
     */
    protected int $financeDevelopmentExternalUserId = 177;
    protected string $financeDevelopmentUsername = 'Finance Admin';
    protected string $financeDevelopmentEmail = 'finance.admin@example.com';

    protected bool $financeAllowUrlLoginBridge = true;

    protected string $financeViewFolder = 'finance';
    protected string $financePagesFolder = 'finance/pages';
    protected string $financeDefaultRoute = 'dashboard';

    protected ?array $financeContext = null;
    protected ?FinanceBaseModel $financeBaseModel = null;

    public function __construct()
    {
        parent::__construct();
        $this->financeBaseModel = new FinanceBaseModel();
    }

    protected function requireFinanceLogin()
    {
        $context = $this->getFinanceContext();

        if (!empty($context['can_login']) && (string) ($context['status'] ?? '') === 'active') {
            return true;
        }

        if (!$this->financeDevelopmentMode && (!$this->login_user || empty($this->login_user->id))) {
            app_redirect('signin');
            return false;
        }

        return $this->financeAccessDeniedPage($context);
    }

    protected function requireFinanceAjaxLogin()
    {
        $context = $this->getFinanceContext();

        if (!empty($context['can_login']) && (string) ($context['status'] ?? '') === 'active') {
            return null;
        }

        return $this->response
            ->setStatusCode(403)
            ->setBody('Finance access denied. The main website user is not mapped to an active Finance user.');
    }

    protected function getMainWebsiteUserId(): int
    {
        $bridge = $this->getIncomingFinanceBridge();
        return (int) ($bridge['external_user_id'] ?? 0);
    }

    /**
     * Resolve the main website user entering Finance.
     * Priority:
     * 1. URL: ?user_id=...
     * 2. Main website login session: $this->login_user->id
     * 3. Finance bridge session, useful for AJAX/page injection after shell load
     */
    protected function getIncomingFinanceBridge(): array
    {
        $session = $this->financeSession();

        $requestUserId = 0;
        if ($this->financeAllowUrlLoginBridge) {
            $requestUserId = $this->positiveIntFromRequest(array('user_id', 'external_user_id', 'main_user_id', 'app_user_id'));
        }

        $currentLoginUserId = 0;
        if ($this->login_user && !empty($this->login_user->id)) {
            $currentLoginUserId = (int) $this->login_user->id;
        }

        $appUsername = $this->stringFromRequest(array('appuser', 'appusername', 'username', 'user_name', 'name'));
        $email = $this->stringFromRequest(array('email', 'user_email', 'external_email'));
        $companyId = $this->positiveIntFromRequest(array('company_id', 'brand_id', 'tenant_id'));
        $branchId = $this->positiveIntFromRequest(array('branch_id'));

        if ($appUsername === '' && $this->login_user) {
            foreach (array('name', 'first_name', 'last_name', 'email') as $property) {
                if (!empty($this->login_user->{$property})) {
                    $appUsername = trim((string) $this->login_user->{$property});
                    break;
                }
            }
        }

        if ($email === '' && $this->login_user) {
            foreach (array('email', 'work_email', 'external_email') as $property) {
                if (!empty($this->login_user->{$property})) {
                    $email = trim((string) $this->login_user->{$property});
                    break;
                }
            }
        }

        $source = 'none';
        $externalUserId = 0;

        if ($requestUserId > 0) {
            $externalUserId = $requestUserId;
            $source = 'url';
        } elseif ($currentLoginUserId > 0) {
            $externalUserId = $currentLoginUserId;
            $source = 'main_session';
        } else {
            $externalUserId = (int) ($session->get('finance_external_user_id') ?: 0);
            $source = $externalUserId > 0 ? 'finance_session' : 'none';
        }

        if ($externalUserId > 0) {
            $session->set('finance_external_user_id', $externalUserId);
        } elseif (!$this->financeStrictDbUserMapping && $this->financeDevelopmentMode) {
            $externalUserId = $this->financeDevelopmentExternalUserId;
            $session->set('finance_external_user_id', $externalUserId);
            $source = 'development_fallback';
        } else {
            $session->remove('finance_external_user_id');
        }

        if ($appUsername !== '') {
            $session->set('finance_appusername', $appUsername);
        } else {
            $appUsername = (string) ($session->get('finance_appusername') ?: $this->financeDevelopmentUsername);
        }

        if ($email !== '') {
            $session->set('finance_external_email', $email);
        } else {
            $email = (string) ($session->get('finance_external_email') ?: $this->financeDevelopmentEmail);
        }

        if ($companyId > 0) {
            $session->set('finance_company_hint_id', $companyId);
        }
        $companyHintId = $companyId > 0 ? $companyId : (int) ($session->get('finance_company_hint_id') ?: 0);

        if ($branchId > 0) {
            $session->set('finance_branch_hint_id', $branchId);
        }
        $branchHintId = $branchId > 0 ? $branchId : (int) ($session->get('finance_branch_hint_id') ?: 0);

        return array(
            'external_user_id' => (int) $externalUserId,
            'appusername' => (string) $appUsername,
            'external_email' => (string) $email,
            'company_hint_id' => (int) $companyHintId,
            'branch_hint_id' => (int) $branchHintId,
            'source' => $source,
        );
    }

    protected function getFinanceContext(): array
    {
        if (is_array($this->financeContext)) {
            return $this->financeContext;
        }

        $bridge = $this->getIncomingFinanceBridge();
        $externalUserId = (int) ($bridge['external_user_id'] ?? 0);
        $bridgeName = (string) ($bridge['appusername'] ?? $this->financeDevelopmentUsername);
        $bridgeEmail = (string) ($bridge['external_email'] ?? $this->financeDevelopmentEmail);

        $user = array();
        $roles = array();
        $permissions = array();

        try {
            if ($this->financeBaseModel) {
                $user = $this->financeBaseModel->getFinanceUserByExternalId($externalUserId, $bridgeEmail);

                if (!empty($user['finance_user_id'])) {
                    $roles = $this->financeBaseModel->getFinanceUserRoles(
                        (int) $user['finance_user_id'],
                        (int) ($user['company_id'] ?? 0)
                    );

                    $permissions = $this->financeBaseModel->getFinanceUserPermissions(
                        (int) $user['finance_user_id'],
                        (int) ($user['company_id'] ?? 0)
                    );

                    $this->financeBaseModel->touchLastLogin((int) $user['finance_user_id']);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Finance context load failed: ' . $e->getMessage());
        }

        if (empty($user) && !$this->financeStrictDbUserMapping && $this->financeDevelopmentMode) {
            $user = $this->developmentFinanceUser($externalUserId, $bridgeName, $bridgeEmail, (int) ($bridge['company_hint_id'] ?? 0));
            $roles = array(array('role_key' => 'admin', 'role_name' => 'Finance Admin'));
            $permissions = array('*');
        }

        $roleKeys = array();
        foreach ($roles as $role) {
            if (!empty($role['role_key'])) {
                $roleKeys[] = (string) $role['role_key'];
            }
        }
        $roleKeys = array_values(array_unique($roleKeys));

        if (!empty($user['user_type']) && in_array((string) $user['user_type'], array('finance_admin', 'company_admin', 'brand_admin'), true)) {
            if (!in_array('admin', $roleKeys, true)) {
                $roleKeys[] = 'admin';
            }
            $permissions = array('*');
        }

        $primaryRole = $roles[0] ?? array(
            'role_key' => !empty($roleKeys) ? $roleKeys[0] : 'finance_user',
            'role_name' => !empty($roleKeys) ? ucwords(str_replace('_', ' ', $roleKeys[0])) : 'Finance User',
        );

        $visualContext = $this->loadFinanceVisualContext(
            (int) ($user['company_id'] ?? 0),
            (int) ($user['finance_user_id'] ?? 0)
        );

        $canLogin = !empty($user) && (int) ($user['can_login'] ?? 0) === 1 && (string) ($user['status'] ?? '') === 'active';

        $this->financeContext = array(
            'finance_user' => $user,
            'finance_user_id' => (int) ($user['finance_user_id'] ?? 0),
            'user_id' => (int) ($user['finance_user_id'] ?? 0),
            'external_user_id' => (int) ($user['external_user_id'] ?? $externalUserId),
            'company_id' => (int) ($user['company_id'] ?? 0),
            'brand_id' => (int) ($user['company_id'] ?? 0),
            'branch_id' => !empty($user['branch_id']) ? (int) $user['branch_id'] : null,
            'company_name' => (string) ($user['company_name'] ?? 'FinCore ERP'),
            'company_code' => (string) ($user['company_code'] ?? 'FC'),
            'company_logo_path' => (string) ($visualContext['company_logo_path'] ?? ''),
            'profile_photo_path' => (string) ($visualContext['profile_photo_path'] ?? ''),
            'profile_photo_url' => (string) ($visualContext['profile_photo_path'] ?? ''),
            'theme_mode' => (string) ($visualContext['theme_mode'] ?? 'light'),
            'display_name' => (string) ($user['display_name'] ?? $bridgeName),
            'email' => (string) (($user['external_email'] ?? '') ?: (($user['work_email'] ?? '') ?: $bridgeEmail)),
            'user_type' => (string) ($user['user_type'] ?? 'finance_user'),
            'can_login' => $canLogin ? 1 : 0,
            'status' => (string) ($user['status'] ?? 'inactive'),
            'roles' => $roles,
            'role_keys' => $roleKeys,
            'role_key' => (string) ($primaryRole['role_key'] ?? 'finance_user'),
            'role_name' => (string) ($primaryRole['role_name'] ?? 'Finance User'),
            'permissions' => is_array($permissions) ? array_values(array_unique($permissions)) : array(),
            'bridge' => $bridge,
        );

        return $this->financeContext;
    }

    protected function developmentFinanceUser(int $externalUserId, string $name, string $email, int $companyHintId): array
    {
        return array(
            'finance_user_id' => 1,
            'external_user_id' => $externalUserId > 0 ? $externalUserId : $this->financeDevelopmentExternalUserId,
            'company_id' => $companyHintId > 0 ? $companyHintId : 1,
            'branch_id' => null,
            'company_name' => 'FinCore ERP',
            'company_code' => 'FC',
            'display_name' => $name !== '' ? $name : $this->financeDevelopmentUsername,
            'external_email' => $email !== '' ? $email : $this->financeDevelopmentEmail,
            'work_email' => $email !== '' ? $email : $this->financeDevelopmentEmail,
            'user_type' => 'finance_admin',
            'can_login' => 1,
            'status' => 'active',
        );
    }

    /**
     * Company logo can be stored in finance_company_settings.logo_path.
     * User photo can be stored in finance_user_settings.profile_photo_path.
     */
    protected function loadFinanceVisualContext(int $companyId, int $financeUserId): array
    {
        $data = array(
            'company_logo_path' => '',
            'profile_photo_path' => '',
            'theme_mode' => 'light',
        );

        if ($companyId <= 0) {
            return $data;
        }

        try {
            $db = Finance_Database::ci();

            if ($db->tableExists('finance_company_settings')) {
                $companySettings = $db->table('finance_company_settings')
                    ->where('company_id', $companyId)
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();

                if (is_array($companySettings)) {
                    $companyLogoPath = $this->normalizeFinancePublicPath((string) ($companySettings['logo_path'] ?? ''));
                    if ($this->financePublicPathExists($companyLogoPath)) {
                        $data['company_logo_path'] = $companyLogoPath;
                    }

                    $themeMode = trim((string) ($companySettings['theme_mode'] ?? 'light'));
                    if ($themeMode !== '') {
                        $data['theme_mode'] = $themeMode;
                    }
                }
            }

            if ($financeUserId > 0 && $db->tableExists('finance_user_settings')) {
                $userSettings = $db->table('finance_user_settings')
                    ->where('company_id', $companyId)
                    ->where('user_id', $financeUserId)
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();

                if (is_array($userSettings)) {
                    $profilePhotoPath = $this->normalizeFinancePublicPath((string) ($userSettings['profile_photo_path'] ?? ''));
                    if ($this->financePublicPathExists($profilePhotoPath)) {
                        $data['profile_photo_path'] = $profilePhotoPath;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Finance visual context failed: ' . $e->getMessage());
        }

        return $data;
    }

    protected function normalizeFinancePublicPath(string $path): string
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

        if (strpos($path, 'public/uploads/') === 0) {
            $path = substr($path, strlen('public/'));
        }

        if (strpos($path, 'uploads/') !== 0) {
            return '';
        }

        if (strpos($path, '..') !== false) {
            return '';
        }

        return $path;
    }

    protected function financePublicPathExists(string $path): bool
    {
        if ($path === '') {
            return false;
        }

        $filePath = rtrim(FCPATH, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $path);

        return is_file($filePath);
    }

    protected function getFinanceUserId(): int
    {
        $context = $this->getFinanceContext();
        return (int) ($context['finance_user_id'] ?? 0);
    }

    protected function getFinanceCompanyId(): int
    {
        $context = $this->getFinanceContext();
        return (int) ($context['company_id'] ?? 0);
    }

    protected function getFinanceBranchId(): ?int
    {
        $context = $this->getFinanceContext();
        return !empty($context['branch_id']) ? (int) $context['branch_id'] : null;
    }

    protected function getFinanceUsername(): string
    {
        $context = $this->getFinanceContext();
        return (string) ($context['display_name'] ?? 'Finance Admin');
    }

    protected function getFinancePermissions(): array
    {
        $context = $this->getFinanceContext();
        return is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
    }

    protected function hasFinancePermission(string $permissionKey): bool
    {
        $permissionKey = trim($permissionKey);

        if ($permissionKey === '') {
            return false;
        }

        $permissions = $this->getFinancePermissions();

        if (in_array('*', $permissions, true)) {
            return true;
        }

        return in_array($permissionKey, $permissions, true);
    }

    protected function canAccessFinanceModule(string $moduleKey, string $action = 'view'): bool
    {
        $moduleKey = trim($moduleKey);
        $action = trim($action);

        if ($moduleKey === '') {
            return false;
        }

        if ($this->hasFinancePermission('*')) {
            return true;
        }

        return $this->hasFinancePermission($moduleKey . '.' . $action);
    }

    protected function requireFinancePermission(string $moduleKey, string $action = 'view')
    {
        if (!$this->canAccessFinanceModule($moduleKey, $action)) {
            if (isset($this->request) && $this->request->isAJAX()) {
                return $this->financeJsonError('Forbidden: your Finance role does not have permission for this action.', 403);
            }

            return $this->response
                ->setStatusCode(403)
                ->setBody('Forbidden: your Finance role does not have permission for this action.');
        }

        return null;
    }

    protected function getFinanceBaseViewData(array $extra = []): array
    {
        $context = $this->getFinanceContext();
        $loginUser = $this->login_user ?? null;

        if (!$loginUser) {
            $loginUser = (object) array(
                'id' => $context['external_user_id'] ?? $this->financeDevelopmentExternalUserId,
                'email' => $context['email'] ?? $this->financeDevelopmentEmail,
                'first_name' => $context['display_name'] ?? $this->financeDevelopmentUsername,
            );
        }

        $authQuery = http_build_query(array(
            'user_id' => (int) ($context['external_user_id'] ?? 0),
            'appuser' => (string) ($context['display_name'] ?? 'Finance Admin'),
        ));

        $viewData = array(
            'login_user' => $loginUser,
            'finance_context' => $context,
            'finance_auth_query' => $authQuery,
            'finance_user_id' => $context['finance_user_id'] ?? 0,
            'external_user_id' => $context['external_user_id'] ?? 0,
            'company_id' => $context['company_id'] ?? 0,
            'branch_id' => $context['branch_id'] ?? null,
            'company_name' => $context['company_name'] ?? 'FinCore ERP',
            'company_code' => $context['company_code'] ?? 'FC',
            'role_key' => $context['role_key'] ?? '',
            'role_name' => $context['role_name'] ?? '',
            'role_keys' => $context['role_keys'] ?? array(),
            'permissions' => $context['permissions'] ?? array(),
            'appusername' => $context['display_name'] ?? 'Finance Admin',
            'page_title' => 'FinCore Finance & Accounting',
        );

        return array_merge($viewData, $extra);
    }

    protected function normalizeFinancePageKey($page): string
    {
        $page = strtolower(trim((string) $page));
        $page = preg_replace('/[^a-z0-9\-]/', '', $page);
        return $page ?: $this->financeDefaultRoute;
    }

    protected function renderFinanceShell(array $viewData = [])
    {
        return view($this->financeViewFolder . '/index', $viewData);
    }

    protected function renderFinancePartial(string $viewFile, array $viewData = [])
    {
        $viewFile = trim((string) $viewFile);

        if ($viewFile === '') {
            return $this->financeHtmlError('Missing Finance view file.', 404);
        }

        $safeViewFile = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $viewFile);
        $safeViewFile = trim((string) $safeViewFile, '/');

        if ($safeViewFile === '' || strpos($safeViewFile, '..') !== false) {
            return $this->financeHtmlError('Invalid Finance view file.', 404);
        }

        $viewPath = APPPATH . 'Views/' . $this->financePagesFolder . '/' . $safeViewFile . '.php';

        if (!is_file($viewPath)) {
            return $this->financeHtmlError('Finance page view not found: ' . $safeViewFile, 404);
        }

        return view($this->financePagesFolder . '/' . $safeViewFile, $viewData);
    }

    protected function financeJsonSuccess(array $data = [], string $message = 'Success')
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        ));
    }

    protected function financeJsonError(string $message = 'Something went wrong', int $statusCode = 400, array $data = [])
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON(array(
                'success' => false,
                'message' => $message,
                'data' => $data,
            ));
    }

    protected function financeHtmlError(string $message, int $statusCode = 400)
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setBody(
                "<div style='margin:18px;padding:16px;border:1px solid #fecaca;border-radius:14px;background:#fff7f7;color:#991b1b;font-family:system-ui,-apple-system,Segoe UI,sans-serif;'>" .
                htmlspecialchars($message, ENT_QUOTES, 'UTF-8') .
                '</div>'
            );
    }

    protected function financeHtmlException(string $message, \Throwable $e, int $statusCode = 500)
    {
        if ($this->financeDevelopmentMode) {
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

    private function financeAccessDeniedPage(array $context)
    {
        $externalUserId = (int) ($context['external_user_id'] ?? $this->getMainWebsiteUserId());
        $message = 'Finance access denied. Main website user_id ' . $externalUserId . ' is not mapped to an active Finance user with can_login = 1.';

        return $this->response
            ->setStatusCode(403)
            ->setBody(
                "<section style='max-width:760px;margin:48px auto;padding:24px;border:1px solid #fecaca;border-radius:18px;background:#fff7f7;color:#7f1d1d;font-family:system-ui,-apple-system,Segoe UI,sans-serif;'>" .
                '<h2 style="margin:0 0 10px;font-size:22px;">Finance access denied</h2>' .
                '<p style="margin:0 0 12px;line-height:1.6;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>' .
                '<code style="display:block;background:#fff;padding:12px;border-radius:12px;color:#991b1b;">Expected DB match: finance_users.external_user_id = ' . $externalUserId . '</code>' .
                '</section>'
            );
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

    private function financeSession()
    {
        return \Config\Services::session();
    }
}
