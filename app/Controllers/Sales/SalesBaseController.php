<?php

namespace App\Controllers\Sales;

use App\Controllers\Security_Controller;
use App\Services\Sales\SalesContextService;

/**
 * Sales module base. Reuses eFactor login (Security_Controller).
 * PHP 7.4 compatible.
 */
class SalesBaseController extends Security_Controller
{
    protected string $salesViewFolder = 'Sales';
    protected string $salesPagesFolder = 'Sales/pages';
    protected string $salesDefaultRoute = 'dashboard';

    /** @var array|null */
    protected $salesContext = null;

    public function __construct()
    {
        parent::__construct(true);
        // Tenant context MUST NOT be resolved here. CI4 sets $this->request only in
        // initController() after new Controller(). Building context in __construct
        // ignored brand_id/branch_id/branch_scope and reused the PHP session branch
        // (Main Factory), so every CRM dashboard scope returned the same KPIs.
    }

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->enforceSalesAccess();
    }

    protected function enforceSalesAccess(): void
    {
        $context = $this->getSalesContext();
        if (!empty($context['can_access']) && (string) ($context['status'] ?? '') === 'active') {
            $this->enforceEntitledModuleSurface($context);
            return;
        }

        $isApi = $this->isSalesApiRequest();
        $message = (string) ($context['deny_reason'] ?? 'You do not have access to Sales.');
        $diagnostic = isset($context['access_diagnostic']) && is_array($context['access_diagnostic'])
            ? $context['access_diagnostic'] : array();
        if (class_exists(\App\Services\Sales\SalesFactorApiClient::class) && \App\Services\Sales\SalesFactorApiClient::$trace) {
            $diagnostic = array(
                'calls' => \App\Services\Sales\SalesFactorApiClient::$trace,
                'context' => $diagnostic,
            );
        }
        $code = empty($this->login_user->id) ? 401 : 403;

        if ($isApi) {
            $this->response
                ->setStatusCode($code)
                ->setJSON(array(
                    'success' => false,
                    'message' => $code === 401 ? 'Please sign in again to continue.' : $message,
                    'data' => $diagnostic ? array('diagnostic' => $diagnostic) : array(),
                ))
                ->send();
            exit;
        }

        if ($code === 401) {
            app_redirect('signin?redirect=' . get_uri(uri_string()));
            return;
        }

        echo $this->salesAccessDeniedPage($message, $diagnostic);
        exit;
    }

    /**
     * Standalone-safe: Sales APIs require Sales entitlement, CRM requires CRM,
     * Home requires both (modules.home). Shared auth still uses can_access.
     */
    protected function enforceEntitledModuleSurface(array $context): void
    {
        $uri = strtolower((string) uri_string());
        $modules = is_array($context['modules'] ?? null) ? $context['modules'] : array();
        $needed = '';
        $label = '';

        if (strpos($uri, 'api/v1/home') !== false || strpos($uri, 'api/home') !== false
            || preg_match('#(^|/)home(/|$)#', $uri)) {
            $needed = 'home';
            $label = 'Home';
        } elseif (strpos($uri, 'api/v1/crm') !== false || strpos($uri, 'api/crm') !== false
            || preg_match('#(^|/)crm(/|$)#', $uri)) {
            $needed = 'crm';
            $label = 'CRM';
        } elseif (strpos($uri, 'api/v1/sales') !== false || strpos($uri, 'api/sales') !== false
            || preg_match('#(^|/)sales(/|$)#', $uri)) {
            $needed = 'sales';
            $label = 'Sales';
        }

        if ($needed === '' || !empty($modules[$needed])) {
            return;
        }

        $message = $label . ' is not enabled for this company. Enable the ' . $label
            . ' module subscription, or open the module you are subscribed to.';
        $isApi = $this->isSalesApiRequest();
        if ($isApi) {
            $this->response
                ->setStatusCode(403)
                ->setJSON(array(
                    'success' => false,
                    'message' => $message,
                    'data' => array('modules' => $modules),
                ))
                ->send();
            exit;
        }

        echo $this->salesAccessDeniedPage($message);
        exit;
    }

    protected function isSalesApiRequest(): bool
    {
        $uri = strtolower((string) uri_string());
        if (strpos($uri, 'api/') === 0 || strpos($uri, 'index.php/api/') !== false) {
            return true;
        }
        $accept = isset($_SERVER['HTTP_ACCEPT']) ? (string) $_SERVER['HTTP_ACCEPT'] : '';
        $xrw = isset($_SERVER['HTTP_X_REQUESTED_WITH']) ? strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) : '';
        return $xrw === 'xmlhttprequest' || stripos($accept, 'application/json') !== false;
    }

    protected function getSalesContext(): array
    {
        if (is_array($this->salesContext)) {
            return $this->salesContext;
        }

        if (!class_exists(SalesContextService::class, false)) {
            $salesContextFile = APPPATH . 'Services/Sales/SalesContextService.php';
            if (is_file($salesContextFile)) {
                require_once $salesContextFile;
            }
        }
        // Prefer controller request after initController; fall back to the shared
        // request service so query tenant params are never silently dropped.
        $request = $this->request;
        if ($request === null) {
            try {
                $request = service('request');
            } catch (\Throwable $e) {
                $request = null;
            }
        }
        $service = new SalesContextService();
        $this->salesContext = $service->build(
            $this->login_user,
            $request,
            session()
        );

        return $this->salesContext;
    }

    protected function getSalesBaseViewData(array $extra = []): array
    {
        $context = $this->getSalesContext();
        $loginUser = $this->login_user ?? (object) array(
            'id' => $context['user_id'],
            'email' => $context['email'],
            'first_name' => $context['display_name'],
        );

        $viewData = array(
            'login_user' => $loginUser,
            'sales_context' => $context,
            'sales_auth_query' => http_build_query(array(
                'user_id' => (int) ($context['user_id'] ?? 0),
                'appuser' => (string) ($context['display_name'] ?? 'User'),
            )),
            'user_id' => (int) ($context['user_id'] ?? 0),
            'brand_id' => (int) ($context['brand_id'] ?? 0),
            'brand_name' => (string) ($context['brand_name'] ?? 'Sales'),
            'brand_code' => (string) ($context['brand_code'] ?? 'SALES'),
            'role_key' => (string) ($context['role_key'] ?? 'sales_executive'),
            'role_name' => (string) ($context['role_name'] ?? 'Sales User'),
            'role_keys' => $context['role_keys'] ?? array(),
            'permissions' => $context['permissions'] ?? array(),
            'appusername' => (string) ($context['display_name'] ?? 'User'),
            'user_photo_url' => (string) ($context['profile_photo_url'] ?? ''),
            'page_title' => 'Sales Management',
            'asset_base' => rtrim(base_url('crm-sales-ui/assets'), '/') . '/',
            'api_base' => rtrim(site_url('api/v1/sales'), '/') . '/',
            'crm_api_base' => rtrim(site_url('api/v1/crm'), '/') . '/',
            'home_api_base' => rtrim(site_url('api/v1/home'), '/') . '/',
        );

        return array_merge($viewData, $extra);
    }

    protected function normalizeSalesPageKey($page): string
    {
        $page = strtolower(trim((string) $page));
        $page = preg_replace('/[^a-z0-9\-]/', '', $page);
        return $page !== '' ? $page : $this->salesDefaultRoute;
    }

    protected function renderSalesShell(array $viewData = [])
    {
        return view($this->salesViewFolder . '/standalone', $viewData);
    }

    protected function renderSalesLegacyShell(array $viewData = [])
    {
        return view($this->salesViewFolder . '/index', $viewData);
    }

    protected function renderSalesPartial(string $viewFile, array $viewData = [])
    {
        $viewFile = trim((string) $viewFile);
        $safeViewFile = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $viewFile);
        $safeViewFile = trim((string) $safeViewFile, '/');

        if ($safeViewFile === '' || strpos($safeViewFile, '..') !== false) {
            return $this->salesHtmlError('Invalid Sales view file.', 404);
        }

        $viewPath = APPPATH . 'Views/' . $this->salesPagesFolder . '/' . $safeViewFile . '.php';
        if (!is_file($viewPath)) {
            return $this->salesHtmlError('Sales page view not found: ' . $safeViewFile, 404);
        }

        return view($this->salesPagesFolder . '/' . $safeViewFile, $viewData);
    }

    protected function salesJsonSuccess($data = array(), string $message = 'Success')
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        ));
    }

    protected function salesJsonError(string $message = 'Something went wrong', int $statusCode = 400, array $data = [])
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON(array(
                'success' => false,
                'message' => $message,
                'data' => $data,
            ));
    }

    protected function salesHtmlError(string $message, int $statusCode = 400)
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setBody(
                '<div class="crm-error-banner">' .
                htmlspecialchars($message, ENT_QUOTES, 'UTF-8') .
                '</div>'
            );
    }

    protected function salesAccessDeniedPage(string $message, array $diagnostic = array()): string
    {
        $safe = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $payload = json_encode(array(
            'message' => $message,
            'diagnostic' => $diagnostic,
        ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        if (!is_string($payload)) {
            $payload = '{}';
        }
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Sales access denied</title>'
            . '<style>body{font-family:Inter,Arial,sans-serif;background:#f6f7fb;color:#1a1d27;padding:48px}'
            . '.card{max-width:720px;margin:0 auto;background:#fff;border-radius:16px;padding:28px;box-shadow:0 8px 30px rgba(0,0,0,.06)}'
            . 'h1{font-size:20px;margin:0 0 8px}p{color:#5b6170}'
            . 'pre{white-space:pre-wrap;word-break:break-word;font-size:12px;background:#f4f6fa;padding:12px;border-radius:8px}</style></head><body><div class="card">'
            . '<h1>Access denied</h1><p>' . $safe . '</p>'
            . '<pre id="sales-access-detail"></pre>'
            . '<p><a href="' . htmlspecialchars(site_url('signin'), ENT_QUOTES, 'UTF-8') . '">Return to eFactor login</a></p>'
            . '</div><script>var salesAccessDetail=' . $payload . ';'
            . 'console.error("[Sales access]", salesAccessDetail);'
            . 'var salesAccessPre=document.getElementById("sales-access-detail");'
            . 'if(salesAccessPre){salesAccessPre.textContent=JSON.stringify(salesAccessDetail,null,2);}'
            . '</script></body></html>';
    }

    protected function salesPayload(): array
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        return is_array($payload) ? $payload : array();
    }

    protected function salesFilters(): array
    {
        return array(
            'page' => (int) ($this->request->getGet('page') ?: 1),
            'per_page' => (int) ($this->request->getGet('per_page') ?: $this->request->getGet('limit') ?: 50),
            'q' => trim((string) ($this->request->getGet('q') ?: $this->request->getGet('search') ?: '')),
            'status' => trim((string) ($this->request->getGet('status') ?: '')),
            'source' => trim((string) ($this->request->getGet('source') ?: '')),
            'stage' => trim((string) ($this->request->getGet('stage') ?: '')),
            'from' => trim((string) ($this->request->getGet('from') ?: '')),
            'to' => trim((string) ($this->request->getGet('to') ?: '')),
            'period' => trim((string) ($this->request->getGet('period') ?: $this->request->getGet('preset') ?: '')),
            'type' => trim((string) ($this->request->getGet('type') ?: $this->request->getGet('sales_type') ?: '')),
            'sales_type' => trim((string) ($this->request->getGet('sales_type') ?: $this->request->getGet('type') ?: '')),
            'related' => trim((string) ($this->request->getGet('related') ?: $this->request->getGet('related_no') ?: '')),
            'related_type' => trim((string) ($this->request->getGet('related_type') ?: $this->request->getGet('related_entity_type') ?: '')),
            'related_id' => trim((string) ($this->request->getGet('related_id') ?: $this->request->getGet('related_entity_id') ?: '')),
            'origin_module' => trim((string) ($this->request->getGet('origin_module') ?: $this->request->getGet('origin') ?: '')),
            'workspace' => trim((string) ($this->request->getGet('workspace') ?: '')),
        );
    }

    protected function handleSalesException(\Throwable $e)
    {
        $code = (int) $e->getCode();
        if ($e instanceof \InvalidArgumentException) {
            return $this->salesJsonError($e->getMessage(), 422);
        }
        if ($code === 401) {
            return $this->salesJsonError($e->getMessage(), 401);
        }
        if ($code === 403) {
            return $this->salesJsonError($e->getMessage(), 403);
        }
        if ($code === 503) {
            return $this->salesJsonError($e->getMessage(), 503);
        }
        log_message('error', 'Sales API: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        $msg = $e->getMessage();
        if (strpos($msg, 'foreach()') !== false) {
            $msg .= ' [' . basename($e->getFile()) . ':' . $e->getLine() . ']';
        }
        return $this->salesJsonError($msg, 500);
    }
}
