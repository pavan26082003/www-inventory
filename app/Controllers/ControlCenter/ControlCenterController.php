<?php

namespace App\Controllers\ControlCenter;

use Api\V1\ControlCenter\ControlCenterClient;
use App\Controllers\Security_Controller;

/**
 * Control Center screens. Data and changes come from API/V1/ControlCenter.
 * PHP 7.4 compatible.
 */
class ControlCenterController extends Security_Controller
{
    /** @var ControlCenterClient */
    protected $apiClient;

    public function __construct()
    {
        parent::__construct();
        helper(array('form', 'url', 'control_center'));
        $this->requireControlCenterAccess();
        $this->apiClient = new ControlCenterClient();
    }

    /**
     * @param string $view
     * @param array $data
     * @return string
     */
    protected function renderPage($view, $data = array())
    {
        $data['content_view'] = $view;
        // Shell auth must see the session user (super-admin 177 gate).
        if (!isset($data['login_user']) && isset($this->login_user)) {
            $data['login_user'] = $this->login_user;
        }
        $data['ccIsAdmin'] = function_exists('control_center_is_admin')
            ? control_center_is_admin($this->login_user)
            : false;
        return $this->template->view('layout/control_center', $data);
    }

    /**
     * TEMP debug logger (browser via modal HTML + PHP error_log). Remove later.
     *
     * @param string $label
     * @param array $context
     * @return void
     */
    protected function ccDebug($label, array $context = array())
    {
        if (!defined('CC_DEBUG') || !CC_DEBUG) {
            return;
        }
        $line = '[CC-DEBUG] ' . $label;
        if ($context) {
            $json = json_encode($context);
            if (is_string($json) && $json !== '') {
                $line .= ' ' . $json;
            }
        }
        @error_log($line);
    }

    /**
     * @param string $path
     * @param array $query
     * @return array
     */
    protected function apiData($path, array $query = array())
    {
        $this->ccDebug('apiData request', array('path' => $path, 'query' => $query));
        $result = $this->apiClient->get($path, $query);
        $this->ccDebug('apiData response', array(
            'path' => $path,
            'status' => (int) ($result['status'] ?? 0),
            'success' => !empty($result['body']['success']),
            'message' => isset($result['body']['message']) ? (string) $result['body']['message'] : '',
            'curl_error' => isset($result['curl_error']) ? (string) $result['curl_error'] : '',
            'raw_preview' => isset($result['raw_preview']) ? (string) $result['raw_preview'] : '',
        ));
        return $this->unwrapApi($result);
    }

    /**
     * Render a modal view; on failure return HTML that prints exact console errors.
     *
     * @param string $view
     * @param string $apiPath
     * @param array $query
     * @return string
     */
    protected function renderModal($view, $apiPath, array $query = array())
    {
        try {
            $data = $this->apiData($apiPath, $query);
            $this->ccDebug('renderModal ok', array('view' => $view, 'apiPath' => $apiPath));
            $html = $this->template->view($view, $data);
            $boot = '<script>if(window.ccDebug){window.ccDebug("modal rendered",'
                . json_encode(array('view' => $view, 'apiPath' => $apiPath))
                . ');}</script>';
            return $boot . $html;
        } catch (\Throwable $e) {
            $payload = array(
                'view' => $view,
                'apiPath' => $apiPath,
                'query' => $query,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            );
            $this->ccDebug('renderModal FAIL', $payload);
            $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            $json = json_encode($payload);
            return '<div class="p-3">'
                . '<p class="text-danger mb-2"><strong>Control Center modal failed</strong></p>'
                . '<pre style="white-space:pre-wrap;font-size:12px;">' . $msg . '</pre>'
                . '</div>'
                . '<script>'
                . 'console.error("[CC-DEBUG] modal failed", ' . ($json !== false ? $json : '{}') . ');'
                . 'if(window.ccDebugError){window.ccDebugError("modal failed", ' . ($json !== false ? $json : '{}') . ');}'
                . '</script>';
        }
    }

    /**
     * @param array $result
     * @return array
     */
    protected function unwrapApi(array $result)
    {
        $status = (int) ($result['status'] ?? 0);
        if ($status === 302 || $status === 401) {
            $this->ccDebug('unwrapApi redirect auth', array('status' => $status));
            app_redirect('signin');
        }
        if ($status === 403) {
            $this->ccDebug('unwrapApi forbidden', array('status' => $status));
            app_redirect('forbidden');
        }
        if ($status === 404) {
            $this->ccDebug('unwrapApi not found', array('status' => $status));
            app_redirect('control-center');
        }

        $body = isset($result['body']) && is_array($result['body']) ? $result['body'] : array();
        if (empty($body['success']) || !isset($body['data']) || !is_array($body['data'])) {
            $message = trim((string) ($body['message'] ?? ''));
            $this->ccDebug('unwrapApi failure', array(
                'status' => $status,
                'message' => $message,
                'body_keys' => array_keys($body),
                'raw_preview' => isset($result['raw_preview']) ? (string) $result['raw_preview'] : '',
                'curl_error' => isset($result['curl_error']) ? (string) $result['curl_error'] : '',
            ));
            throw new \RuntimeException($message !== '' ? $message : 'Control Center API did not respond.');
        }
        if (isset($body['data']['plans']) && is_array($body['data']['plans'])) {
            control_center_use_subscription_plans($body['data']['plans']);
        }

        return $body['data'];
    }

    /**
     * Params for page/modal API calls.
     * Rise ajax-modal always POSTs (ajaxModal=1 + data-post-*). Strip transport noise
     * so the API only sees real form filters (Production-style clean query).
     *
     * @return array
     */
    protected function requestQuery()
    {
        $query = $this->request->getGet();
        $post = $this->request->getPost();
        if (!is_array($query)) {
            $query = array();
        }
        if (!is_array($post)) {
            $post = array();
        }

        $merged = array_merge($query, $post);
        unset($merged['ajaxModal']);
        if (function_exists('csrf_token')) {
            $csrfName = (string) csrf_token();
            if ($csrfName !== '') {
                unset($merged[$csrfName]);
            }
        }
        unset($merged['csrf_test_name'], $merged['csrf_hash'], $merged['csrf_token_name']);

        return $merged;
    }

    /**
     * Serve the Control Center CSS bundle from app/Views/ControlCenter/styles/.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function styles_bundle()
    {
        $path = APPPATH . 'Views/ControlCenter/styles/control-center.bundle.css';
        if (!is_file($path)) {
            // Build once if missing (same sources as _styles.php).
            $styleDir = APPPATH . 'Views/ControlCenter/styles/';
            $files = array(
                'tokens.php', 'palettes.php', 'layout.php', 'components.php', 'charts.php',
                'textures.php', 'forms.php', 'modals.php', 'motion.php', 'theme-apply.php', 'responsive.php',
                'shell-frame.php',
            );
            $css = "/* Control Center bundle — auto-built from styles/ */\n";
            foreach ($files as $file) {
                $filePath = $styleDir . $file;
                if (is_file($filePath)) {
                    $css .= "\n/* === " . $file . " === */\n";
                    $css .= file_get_contents($filePath);
                    $css .= "\n";
                }
            }
            @file_put_contents($path, $css);
        }

        if (!is_file($path)) {
            return $this->response
                ->setStatusCode(404)
                ->setHeader('Content-Type', 'text/plain; charset=UTF-8')
                ->setBody('Control Center styles not found.');
        }

        $mtime = (int) @filemtime($path);
        $etag = '"' . md5($path . ':' . $mtime . ':' . filesize($path)) . '"';
        $inm = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) : '';
        if ($inm !== '' && $inm === $etag) {
            return $this->response->setStatusCode(304);
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/css; charset=UTF-8')
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setHeader('ETag', $etag)
            ->setHeader('Last-Modified', gmdate('D, d M Y H:i:s', $mtime) . ' GMT')
            ->setBody((string) file_get_contents($path));
    }

    public function index()
    {
        return $this->renderPage('ControlCenter/index', $this->apiData('page/overview', $this->requestQuery()));
    }

    public function analytics()
    {
        $this->requireControlCenterAdmin();
        return $this->renderPage('ControlCenter/analytics', $this->apiData('page/analytics', $this->requestQuery()));
    }

    public function subscriptions()
    {
        $this->requireControlCenterAdmin();
        return $this->renderPage('ControlCenter/subscriptions', $this->apiData('page/subscriptions', $this->requestQuery()));
    }

    public function access()
    {
        $this->requireControlCenterAdmin();
        return $this->renderPage('ControlCenter/access', $this->apiData('page/access', $this->requestQuery()));
    }

    public function settings()
    {
        $this->requireControlCenterAdmin();
        return $this->renderPage('ControlCenter/settings', $this->apiData('page/settings', $this->requestQuery()));
    }

    public function activity()
    {
        $this->requireControlCenterAdmin();
        return $this->renderPage('ControlCenter/activity', $this->apiData('page/activity', $this->requestQuery()));
    }

    public function ios_tracking()
    {
        $this->requireControlCenterAdmin();
        return $this->renderPage('ControlCenter/ios_tracking', $this->apiData('page/ios-tracking', $this->requestQuery()));
    }

    public function brands()
    {
        return $this->renderPage('ControlCenter/brands/index', $this->apiData('page/brands', $this->requestQuery()));
    }

    public function branches()
    {
        return $this->renderPage('ControlCenter/branches', $this->apiData('page/branches', $this->requestQuery()));
    }

    public function modules()
    {
        $this->requireControlCenterAdmin();
        return $this->renderPage('ControlCenter/modules/index', $this->apiData('page/modules', $this->requestQuery()));
    }

    public function modal_form_module()
    {
        $this->requireControlCenterAdmin();
        return $this->renderModal('ControlCenter/modals/module_form', 'page/module', $this->requestQuery());
    }

    public function ownership()
    {
        $this->requireControlCenterAdmin();
        return $this->renderPage('ControlCenter/ownership/index', $this->apiData('page/ownership', $this->requestQuery()));
    }

    public function roles()
    {
        $this->requireControlCenterAdmin();
        return $this->renderPage('ControlCenter/roles/index', $this->apiData('page/user-access', $this->requestQuery()));
    }

    public function modal_form_user_role()
    {
        $this->requireControlCenterAdmin();
        return $this->renderModal('ControlCenter/modals/role_form', 'page/user-role', $this->requestQuery());
    }

    public function modal_form_owner_transfer()
    {
        $this->requireControlCenterAdmin();
        return $this->renderModal('ControlCenter/modals/owner_transfer', 'page/owner-transfer', $this->requestQuery());
    }

    public function modal_form_brand_detail()
    {
        return $this->renderModal('ControlCenter/modals/brand_detail', 'page/brand-detail', $this->requestQuery());
    }

    public function brand($brandId = 0)
    {
        $brandId = function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($brandId) : trim((string) $brandId);
        $query = $this->requestQuery();
        unset($query['id']);
        return $this->renderPage('ControlCenter/brands/show', $this->apiData('page/brand/' . rawurlencode($brandId), $query));
    }

    public function application_access($brandId = 0, $moduleKey = '')
    {
        $this->requireControlCenterAdmin();
        $brandId = function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($brandId) : trim((string) $brandId);
        $moduleKey = trim((string) $moduleKey);
        return $this->renderPage(
            'ControlCenter/applications/access',
            $this->apiData('page/application-access/' . rawurlencode($brandId) . '/' . rawurlencode($moduleKey))
        );
    }

    public function modal_form_brand()
    {
        return $this->renderModal('ControlCenter/modals/brand_form', 'page/brand-form', $this->requestQuery());
    }

    public function modal_form_branch()
    {
        return $this->renderModal('ControlCenter/modals/add_branch', 'page/branch-form', $this->requestQuery());
    }

    public function modal_form_subscription()
    {
        $this->requireControlCenterAdmin();
        return $this->modal_form_manage_subscriptions();
    }

    public function modal_form_subscription_detail()
    {
        $this->requireControlCenterAdmin();
        return $this->renderModal('ControlCenter/modals/subscription_detail', 'page/subscription-detail', $this->requestQuery());
    }

    public function modal_form_access()
    {
        $this->requireControlCenterAdmin();
        return $this->renderModal('ControlCenter/modals/access_form', 'page/access-form', $this->requestQuery());
    }

    public function modal_form_access_detail()
    {
        $this->requireControlCenterAdmin();
        return $this->renderModal('ControlCenter/modals/access_detail', 'page/access-detail', $this->requestQuery());
    }

    public function modal_form_manage_subscriptions()
    {
        $this->requireControlCenterAdmin();
        return $this->renderModal('ControlCenter/modals/manage_subscriptions', 'page/manage-subscriptions', $this->requestQuery());
    }

    public function modal_form_plan()
    {
        $this->requireControlCenterAdmin();
        return $this->renderModal('ControlCenter/modals/plan_form', 'page/plan', $this->requestQuery());
    }

    public function modal_form_activity_monitor()
    {
        $this->requireControlCenterAdmin();
        return $this->renderModal('ControlCenter/modals/activity_monitor', 'page/activity-monitor', $this->requestQuery());
    }

    public function modal_form_ios_assign()
    {
        $this->requireControlCenterAdmin();
        return $this->renderModal('ControlCenter/modals/ios_assign', 'page/ios-assign', $this->requestQuery());
    }

    public function modal_form_ios_detail()
    {
        $this->requireControlCenterAdmin();
        return $this->renderModal('ControlCenter/modals/ios_detail', 'page/ios-detail', $this->requestQuery());
    }

    protected function requireControlCenterAccess()
    {
        if (!control_center_is_authorized($this->login_user)) {
            app_redirect('forbidden');
        }
    }

    protected function requireControlCenterAdmin()
    {
        if (!control_center_is_admin($this->login_user)) {
            app_redirect('forbidden');
        }
    }
}
