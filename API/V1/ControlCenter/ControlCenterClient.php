<?php

namespace Api\V1\ControlCenter;

/**
 * Calls the Control Center page APIs.
 * HTML screens prefer an in-process invoke (no second HTTP bootstrap).
 * External clients still use the HTTP endpoints unchanged.
 * PHP 7.4 compatible.
 */
class ControlCenterClient
{
    /**
     * @param string $label
     * @param array $context
     * @return void
     */
    private function ccDebug($label, array $context = array())
    {
        if (!defined('CC_DEBUG') || !CC_DEBUG) {
            return;
        }
        $line = '[CC-DEBUG] client ' . $label;
        if ($context) {
            $json = json_encode($context);
            if (is_string($json) && $json !== '') {
                $line .= ' ' . $json;
            }
        }
        @error_log($line);
    }

    /**
     * @param string $path path under api/v1/control-center/
     * @param array $query
     * @return array{status:int,body:array}
     */
    public function get($path, array $query = array())
    {
        $local = $this->invokeLocal($path, $query);
        if ($local !== null) {
            return $local;
        }

        $url = function_exists('site_url') ? site_url('api/v1/control-center/' . ltrim((string) $path, '/')) : '';
        if ($query) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }

        return $this->request($url);
    }

    /**
     * In-process page API call — skips curl + second CI bootstrap.
     *
     * @param string $path
     * @param array $query
     * @return array{status:int,body:array}|null
     */
    private function invokeLocal($path, array $query = array())
    {
        $path = trim((string) $path, '/');
        if ($path === '' || strpos($path, 'page/') !== 0) {
            return null;
        }

        $mapped = $this->mapPagePath($path);
        if ($mapped === null) {
            return null;
        }

        try {
            $controller = new ControlCenterPagesApiController();
            if (method_exists($controller, 'withLocalQuery')) {
                $controller->withLocalQuery($query);
            }
            $method = $mapped['method'];
            $args = $mapped['args'];
            if (!method_exists($controller, $method)) {
                return null;
            }

            $response = call_user_func_array(array($controller, $method), $args);
            if (!is_object($response) || !method_exists($response, 'getStatusCode')) {
                return null;
            }

            $status = (int) $response->getStatusCode();
            $decoded = null;
            if (method_exists($response, 'getJSON')) {
                $decoded = $response->getJSON(true);
            }
            if (!is_array($decoded) && method_exists($response, 'getBody')) {
                $raw = (string) $response->getBody();
                $decoded = json_decode($raw, true);
            }
            if (!is_array($decoded)) {
                $decoded = array(
                    'success' => false,
                    'message' => 'Control Center local API returned an unexpected response.',
                );
            }

            $this->ccDebug('local ok', array(
                'path' => $path,
                'method' => $method,
                'status' => $status,
                'success' => !empty($decoded['success']),
            ));

            return array(
                'status' => $status > 0 ? $status : 200,
                'body' => $decoded,
                'curl_error' => '',
                'raw_preview' => '',
            );
        } catch (\Throwable $e) {
            $this->ccDebug('local fail', array(
                'path' => $path,
                'error' => $e->getMessage(),
            ));
            // Fall through to HTTP so a local wiring issue does not hard-break screens.
            return null;
        }
    }

    /**
     * @param string $path e.g. page/overview or page/brand/BR123
     * @return array{method:string,args:array}|null
     */
    private function mapPagePath($path)
    {
        $rest = substr($path, 5); // strip "page/"
        if ($rest === false || $rest === '') {
            return null;
        }

        if (preg_match('#^brand/([^/]+)$#', $rest, $m)) {
            return array('method' => 'brand', 'args' => array(rawurldecode($m[1])));
        }
        if (preg_match('#^application-access/([^/]+)/([^/]+)$#', $rest, $m)) {
            return array(
                'method' => 'application_access',
                'args' => array(rawurldecode($m[1]), rawurldecode($m[2])),
            );
        }

        $aliases = array(
            'module' => 'module_form',
            'user-role' => 'user_role_form',
            'owner-transfer' => 'owner_transfer_form',
            'brand-detail' => 'brand_detail',
            'brand-form' => 'brand_form',
            'branch-form' => 'branch_form',
            'subscription-detail' => 'subscription_detail',
            'access-form' => 'access_form',
            'access-detail' => 'access_detail',
            'manage-subscriptions' => 'manage_subscriptions',
            'plan' => 'plan_form',
            'activity-monitor' => 'activity_monitor',
            'user-access' => 'user_access',
        );
        if (isset($aliases[$rest])) {
            return array('method' => $aliases[$rest], 'args' => array());
        }

        $method = str_replace('-', '_', $rest);
        if (!preg_match('/^[a-z][a-z0-9_]*$/', $method)) {
            return null;
        }
        return array('method' => $method, 'args' => array());
    }

    /**
     * @param string $url
     * @return array{status:int,body:array,curl_error?:string,raw_preview?:string}
     */
    private function request($url)
    {
        $empty = array(
            'status' => 0,
            'body' => array('success' => false, 'message' => 'Control Center API is unavailable.'),
            'curl_error' => '',
            'raw_preview' => '',
        );
        if ($url === '' || !function_exists('curl_init')) {
            $this->ccDebug('request skipped', array('url' => $url, 'curl' => function_exists('curl_init')));
            return $empty;
        }

        $cookie = isset($_SERVER['HTTP_COOKIE']) ? (string) $_SERVER['HTTP_COOKIE'] : '';
        if ($cookie === '' && !empty($_COOKIE) && is_array($_COOKIE)) {
            $parts = array();
            foreach ($_COOKIE as $name => $value) {
                $parts[] = $name . '=' . $value;
            }
            $cookie = implode('; ', $parts);
        }

        if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $this->ccDebug('curl start', array(
            'url' => $url,
            'has_cookie' => $cookie !== '',
        ));

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Accept: application/json',
            'X-Requested-With: XMLHttpRequest',
        ));
        curl_setopt($ch, CURLOPT_COOKIE, $cookie);
        curl_setopt($ch, CURLOPT_TIMEOUT, 25);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $effective = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);

        $rawPreview = is_string($raw) ? substr($raw, 0, 1200) : '';
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($decoded)) {
            $decoded = array(
                'success' => false,
                'message' => $status > 0 ? 'Control Center API returned an unexpected response.' : 'Control Center API did not respond.',
            );
        }

        $this->ccDebug('curl done', array(
            'url' => $url,
            'effective_url' => $effective,
            'status' => $status,
            'curl_error' => $curlError,
            'success' => !empty($decoded['success']),
            'message' => isset($decoded['message']) ? (string) $decoded['message'] : '',
            'raw_preview' => $rawPreview,
        ));

        return array(
            'status' => $status,
            'body' => $decoded,
            'curl_error' => $curlError,
            'raw_preview' => $rawPreview,
        );
    }
}
