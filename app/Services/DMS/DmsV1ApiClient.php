<?php

namespace App\Services\Dms;

/**
 * Server-side HTTP client for /index.php/api/v1/dms/*
 *
 * Application Controllers / modules must use this (or the browser must call the
 * V1 API directly) instead of querying dms_db themselves.
 * Forwards the browser session cookie so auth matches the UI.
 * PHP 7.4 compatible.
 */
class DmsV1ApiClient
{
    /** @var int */
    protected $timeout = 30;

    /**
     * @param string $method GET|POST|PUT|DELETE
     * @param string $path   Path under api/v1/dms (e.g. vault/status)
     * @param array  $query  Query string params
     * @param array|null $body JSON body for POST/PUT
     * @return array{success:bool,status:int,message:string,data:mixed,raw:array}
     */
    public function request($method, $path, array $query = array(), $body = null)
    {
        $method = strtoupper(trim((string) $method));
        $path = trim((string) $path, '/');
        $base = $this->baseUrl();
        $url = rtrim($base, '/') . '/' . $path;

        if (!empty($query)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }

        // Preserve actor identity + tenant from the current request.
        $url = $this->appendIncomingIdentity($url);

        $headers = array(
            'Accept: application/json',
            'X-Requested-With: XMLHttpRequest',
        );
        $cookie = $this->incomingCookieHeader();
        if ($cookie !== '') {
            $headers[] = 'Cookie: ' . $cookie;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return $this->errorResult('Unable to initialize DMS V1 API client.', 500);
        }

        // Avoid PHP session-file deadlock when this request proxies to the same app.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $opts = array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_HEADER => false,
        );

        if (in_array($method, array('POST', 'PUT', 'PATCH'), true)) {
            $json = json_encode(is_array($body) ? $body : array());
            $headers[] = 'Content-Type: application/json';
            $opts[CURLOPT_HTTPHEADER] = $headers;
            $opts[CURLOPT_POSTFIELDS] = $json !== false ? $json : '{}';
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno) {
            log_message('error', 'DmsV1ApiClient curl error: ' . $error . ' url=' . $url);
            return $this->errorResult('DMS V1 API request failed: ' . $error, 502);
        }

        $decoded = array();
        if (is_string($raw) && $raw !== '') {
            $tmp = json_decode($raw, true);
            if (is_array($tmp)) {
                $decoded = $tmp;
            }
        }

        $success = !empty($decoded['success']);
        return array(
            'success' => $success,
            'status' => $status > 0 ? $status : ($success ? 200 : 500),
            'message' => (string) ($decoded['message'] ?? ($success ? 'OK' : 'Request failed')),
            'data' => $decoded['data'] ?? null,
            'raw' => $decoded,
            'errors' => $decoded['errors'] ?? array(),
        );
    }

    public function get($path, array $query = array())
    {
        return $this->request('GET', $path, $query, null);
    }

    public function post($path, array $body = array(), array $query = array())
    {
        return $this->request('POST', $path, $query, $body);
    }

    /**
     * POST with extra headers (module service keys).
     *
     * @param string $path
     * @param array $body
     * @param array $extraHeaders map of Header => value
     * @param array $query
     * @return array
     */
    public function postWithHeaders($path, array $body = array(), array $extraHeaders = array(), array $query = array())
    {
        $method = 'POST';
        $path = trim((string) $path, '/');
        $base = $this->baseUrl();
        $url = rtrim($base, '/') . '/' . $path;
        if (!empty($query)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }
        $url = $this->appendIncomingIdentity($url);

        $headers = array(
            'Accept: application/json',
            'X-Requested-With: XMLHttpRequest',
            'Content-Type: application/json',
        );
        foreach ($extraHeaders as $hk => $hv) {
            $headers[] = $hk . ': ' . $hv;
        }
        $cookie = $this->incomingCookieHeader();
        if ($cookie !== '') {
            $headers[] = 'Cookie: ' . $cookie;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return $this->errorResult('Unable to initialize DMS V1 API client.', 500);
        }
        $json = json_encode(is_array($body) ? $body : array());
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $json !== false ? $json : '{}',
        ));
        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($errno) {
            return $this->errorResult('DMS V1 API request failed: ' . $error, 502);
        }
        $decoded = array();
        if (is_string($raw) && $raw !== '') {
            $tmp = json_decode($raw, true);
            if (is_array($tmp)) {
                $decoded = $tmp;
            }
        }
        $success = !empty($decoded['success']);
        return array(
            'success' => $success,
            'status' => $status > 0 ? $status : ($success ? 200 : 500),
            'message' => (string) ($decoded['message'] ?? ($success ? 'OK' : 'Request failed')),
            'data' => $decoded['data'] ?? null,
            'raw' => $decoded,
            'errors' => $decoded['errors'] ?? array(),
        );
    }

    /**
     * @return string
     */
    protected function baseUrl()
    {
        $configured = trim((string) (getenv('DMS_V1_API_BASE_URL') ?: ''));
        if ($configured !== '') {
            return rtrim($configured, '/');
        }
        // Prefer absolute local URL so curl works behind AMPPS rewrites.
        if (function_exists('base_url')) {
            return rtrim(base_url('index.php/api/v1/dms'), '/');
        }
        return 'http://127.0.0.1/index.php/api/v1/dms';
    }

    /**
     * @param string $url
     * @return string
     */
    protected function appendIncomingIdentity($url)
    {
        $req = service('request');
        $params = array();
        foreach (array('user_id', 'appuser', 'brand_id', 'branch_id') as $key) {
            $val = trim((string) $req->getGet($key));
            if ($val === '' && method_exists($req, 'getPost')) {
                $val = trim((string) $req->getPost($key));
            }
            if ($val !== '') {
                $params[$key] = $val;
            }
        }
        if (empty($params)) {
            return $url;
        }
        return $url . (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
    }

    /**
     * @return string
     */
    protected function incomingCookieHeader()
    {
        if (!empty($_SERVER['HTTP_COOKIE'])) {
            return (string) $_SERVER['HTTP_COOKIE'];
        }
        if (empty($_COOKIE) || !is_array($_COOKIE)) {
            return '';
        }
        $parts = array();
        foreach ($_COOKIE as $k => $v) {
            $parts[] = $k . '=' . $v;
        }
        return implode('; ', $parts);
    }

    /**
     * @param string $message
     * @param int $status
     * @return array
     */
    protected function errorResult($message, $status)
    {
        return array(
            'success' => false,
            'status' => (int) $status,
            'message' => (string) $message,
            'data' => null,
            'raw' => array(),
            'errors' => array(),
        );
    }
}
