<?php

namespace App\Services\Factor;

use Config\FactorModuleAuthClient;

/**
 * HTTP client for the universal Factor API.
 * Callers send GET or POST to api/v1/factor. They do not construct Factor services.
 * Redirects are not followed. A 303 is a failed call, not an authorization decision.
 * PHP 7.4 compatible.
 */
class FactorUniversalApiClient
{
    /** @var float */
    private static $budgetEnds = 0;

    /** @var array<int,array<string,mixed>> */
    private static $trace = array();

    /** @var string */
    private static $traceRequest = '';

    /**
     * @param float $seconds
     */
    public static function beginBudget($seconds)
    {
        self::$budgetEnds = microtime(true) + (float) $seconds;
    }

    public static function clearBudget()
    {
        self::$budgetEnds = 0;
    }

    /**
     * @return bool
     */
    public static function budgetExpired()
    {
        return self::$budgetEnds > 0 && microtime(true) >= self::$budgetEnds;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function trace()
    {
        self::rotateTrace();
        return self::$trace;
    }

    /**
     * @param string $path
     * @param array<string,mixed> $query
     * @return array<string,mixed>
     */
    public function get($path, array $query = array(), array $extraHeaders = array(), $timeout = 8)
    {
        $url = FactorModuleAuthClient::ciEndpoint($path);
        $query = \App\Services\Factor\FactorRequestIdentity::attachGridIds($query);
        if ($query) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }
        return $this->request('GET', $url, '', $extraHeaders, (int) $timeout);
    }

    /**
     * Same GET as get(), issued together so a payroll page does not wait
     * for one employee bank lookup to finish before the next starts.
     *
     * @param string $path
     * @param array<int|string,array<string,mixed>> $queriesByKey
     * @param array<int,string> $extraHeaders
     * @return array<int|string,array<string,mixed>>
     */
    public function getMany($path, array $queriesByKey, array $extraHeaders = array(), $timeout = 8)
    {
        $results = array();
        $pending = array();
        foreach ($queriesByKey as $key => $query) {
            if (!is_array($query)) {
                $results[$key] = $this->failed('Factor API payload could not be encoded.', 0);
                continue;
            }
            $pending[$key] = \App\Services\Factor\FactorRequestIdentity::attachGridIds($query);
        }
        if (!$pending) {
            return $results;
        }
        $apiKey = FactorModuleAuthClient::apiKey();
        $sampleUrl = FactorModuleAuthClient::ciEndpoint($path);
        if ($apiKey === '' || trim((string) $sampleUrl) === '' || !function_exists('curl_init') || !function_exists('curl_multi_init')) {
            foreach ($pending as $key => $query) {
                $results[$key] = $this->get($path, $query, $extraHeaders, $timeout);
            }
            return $results;
        }

        $headers = array_merge(array(
            'Accept: application/json',
            'X-API-Key: ' . $apiKey,
            'X-Requested-With: XMLHttpRequest',
        ), $extraHeaders);
        $actor = 0;
        foreach ($pending as $query) {
            $actor = (int) ($query['actor_user_id'] ?? 0);
            if ($actor > 0) {
                break;
            }
        }
        if ($actor > 0) {
            try {
                $proof = \App\Services\Factor\FactorActorProof::issue($actor);
            } catch (\Throwable $e) {
                $proof = '';
            }
            if ($proof !== '') {
                $headers[] = 'X-Factor-Actor-Proof: ' . $proof;
            }
        }
        $hostHeader = FactorModuleAuthClient::loopbackHostHeader();
        $urlHost = parse_url((string) $sampleUrl, PHP_URL_HOST);
        if ($hostHeader !== '' && ($urlHost === '127.0.0.1' || $urlHost === 'localhost')) {
            $headers[] = 'Host: ' . $hostHeader;
        }

        $timeout = $this->boundedTimeout((int) $timeout);
        $multi = curl_multi_init();
        if ($multi === false || $timeout <= 0) {
            foreach ($pending as $key => $query) {
                $results[$key] = $timeout <= 0
                    ? $this->record('GET', $sampleUrl, 0, 28, 0, $this->failed('Factor API time budget exhausted.', 0))
                    : $this->get($path, $query, $headers, 8);
            }
            if ($multi !== false) {
                curl_multi_close($multi);
            }
            return $results;
        }

        $handles = array();
        foreach ($pending as $key => $query) {
            $url = FactorModuleAuthClient::ciEndpoint($path);
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
            $ch = curl_init($url);
            if ($ch === false) {
                $results[$key] = $this->failed('Factor API HTTP client could not initialize.', 0, 'FACTOR_HTTP_CLIENT_UNAVAILABLE');
                continue;
            }
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(3, $timeout));
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            curl_multi_add_handle($multi, $ch);
            $handles[$key] = array('handle' => $ch, 'url' => $url, 'started' => microtime(true));
        }

        $paused = $this->pauseSession();
        $running = null;
        do {
            $status = curl_multi_exec($multi, $running);
            if ($running) {
                curl_multi_select($multi, 1.0);
            }
        } while ($running && $status === CURLM_OK);
        $this->resumeSession($paused);

        foreach ($handles as $key => $meta) {
            $ch = $meta['handle'];
            $raw = curl_multi_getcontent($ch);
            $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $errno = (int) curl_errno($ch);
            $error = curl_error($ch);
            $elapsed = (int) round((microtime(true) - $meta['started']) * 1000);
            curl_multi_remove_handle($multi, $ch);
            curl_close($ch);
            if ($raw === false || $raw === null || $errno !== 0) {
                $results[$key] = $this->record('GET', $meta['url'], $httpStatus, $errno, $elapsed, $this->failed('Factor API request failed: ' . $error, $httpStatus));
                continue;
            }
            $decoded = json_decode((string) $raw, true);
            if (!is_array($decoded)) {
                $message = $httpStatus === 303
                    ? 'Factor API redirected before the controller ran.'
                    : 'Factor API returned a non-JSON response.';
                $results[$key] = $this->record('GET', $meta['url'], $httpStatus, $errno, $elapsed, $this->failed($message, $httpStatus, $httpStatus >= 300 && $httpStatus < 400 ? 'FACTOR_API_REDIRECT' : 'FACTOR_API_NON_JSON'));
                continue;
            }
            $success = !empty($decoded['success']);
            $data = isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : array();
            $results[$key] = $this->record('GET', $meta['url'], $httpStatus, $errno, $elapsed, array(
                'ok' => $httpStatus >= 200 && $httpStatus < 300 && $success,
                'success' => $success,
                'message' => isset($decoded['message']) ? (string) $decoded['message'] : '',
                'data' => $data,
                'error_code' => isset($decoded['error_code']) ? (string) $decoded['error_code'] : '',
                'http_status' => $httpStatus,
            ));
        }
        curl_multi_close($multi);
        return $results;
    }

    /**
     * @param string $path
     * @param array<string,mixed> $payload
     * @param array<int,string> $extraHeaders
     * @return array<string,mixed>
     */
    public function post($path, array $payload, array $extraHeaders = array(), $timeout = 8)
    {
        $payload = \App\Services\Factor\FactorRequestIdentity::attachGridIds($payload);
        $body = json_encode($payload);
        if ($body === false) {
            return $this->failed('Factor API payload could not be encoded.', 0);
        }
        return $this->request('POST', FactorModuleAuthClient::ciEndpoint($path), $body, $extraHeaders, (int) $timeout);
    }

    /**
     * @param string $method
     * @param string $url
     * @param string $body
     * @param array<int,string> $extraHeaders
     * @return array<string,mixed>
     */
    private function request($method, $url, $body, array $extraHeaders, $timeout = 8)
    {
        $apiKey = FactorModuleAuthClient::apiKey();
        if ($apiKey === '' || trim((string) $url) === '') {
            return $this->record($method, $url, 0, 0, 0, $this->failed('Factor API key or URL is not configured.', 0, 'FACTOR_KEY_OR_URL_UNAVAILABLE'));
        }

        $headers = array_merge(array(
            'Accept: application/json',
            'X-API-Key: ' . $apiKey,
            'X-Requested-With: XMLHttpRequest',
        ), $extraHeaders);
        $hostHeader = FactorModuleAuthClient::loopbackHostHeader();
        $urlHost = parse_url((string) $url, PHP_URL_HOST);
        if ($hostHeader !== '' && ($urlHost === '127.0.0.1' || $urlHost === 'localhost')) {
            $headers[] = 'Host: ' . $hostHeader;
        }
        if (strtoupper($method) === 'POST') {
            $headers[] = 'Content-Type: application/json';
        }

        if (!function_exists('curl_init')) {
            return $this->record($method, $url, 0, 0, 0, $this->failed('Factor API HTTP client is unavailable.', 0, 'FACTOR_HTTP_CLIENT_UNAVAILABLE'));
        }

        $ch = curl_init((string) $url);
        if ($ch === false) {
            return $this->record($method, $url, 0, 0, 0, $this->failed('Factor API HTTP client could not initialize.', 0, 'FACTOR_HTTP_CLIENT_UNAVAILABLE'));
        }
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper((string) $method));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $timeout = $this->boundedTimeout((int) $timeout);
        if ($timeout <= 0) {
            curl_close($ch);
            return $this->record($method, $url, 0, 28, 0, $this->failed('Factor API time budget exhausted.', 0));
        }
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(3, $timeout));
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $paused = $this->pauseSession();
        $started = microtime(true);
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = (int) curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);
        $this->resumeSession($paused);
        $elapsed = (int) round((microtime(true) - $started) * 1000);
        if ($raw === false) {
            return $this->record($method, $url, $status, $errno, $elapsed, $this->failed('Factor API request failed: ' . $error, $status));
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            $message = $status === 303
                ? 'Factor API redirected before the controller ran.'
                : 'Factor API returned a non-JSON response.';
            return $this->record($method, $url, $status, $errno, $elapsed, $this->failed($message, $status, $status >= 300 && $status < 400 ? 'FACTOR_API_REDIRECT' : 'FACTOR_API_NON_JSON'));
        }

        $success = !empty($decoded['success']);
        $data = isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : array();
        return $this->record($method, $url, $status, $errno, $elapsed, array(
            'ok' => $status >= 200 && $status < 300 && $success,
            'success' => $success,
            'message' => isset($decoded['message']) ? (string) $decoded['message'] : '',
            'data' => $data,
            'error_code' => isset($decoded['error_code']) ? (string) $decoded['error_code'] : '',
            'http_status' => $status,
        ));
    }

    /**
     * @param int $requested
     * @return int
     */
    private function boundedTimeout($requested)
    {
        if ($requested < 1) {
            $requested = 8;
        }
        if (self::$budgetEnds <= 0) {
            return $requested;
        }
        $left = self::$budgetEnds - microtime(true);
        if ($left < 0.3) {
            return 0;
        }
        return (int) min($requested, max(1, (int) ceil($left)));
    }

    /**
     * @return bool
     */
    private function pauseSession()
    {
        if (!function_exists('session_status') || session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }
        session_write_close();
        return true;
    }

    /**
     * @param bool $paused
     */
    private function resumeSession($paused)
    {
        if (!$paused || !function_exists('session_status') || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        @session_start();
    }

    private static function rotateTrace()
    {
        $token = isset($_SERVER['REQUEST_TIME_FLOAT']) ? (string) $_SERVER['REQUEST_TIME_FLOAT'] : 'cli';
        if (self::$traceRequest === $token) {
            return;
        }
        self::$traceRequest = $token;
        self::$trace = array();
    }

    /**
     * @param string $method
     * @param string $url
     * @param int $status
     * @param int $errno
     * @param int $elapsed
     * @param array<string,mixed> $result
     * @return array<string,mixed>
     */
    private function record($method, $url, $status, $errno, $elapsed, array $result)
    {
        $path = (string) parse_url((string) $url, PHP_URL_PATH);
        if ($path === '') {
            $path = '/';
        }
        self::rotateTrace();
        self::$trace[] = array(
            'method' => strtoupper((string) $method),
            'path' => $path,
            'status' => (int) $status,
            'curl' => (int) $errno,
            'ms' => (int) $elapsed,
        );
        $line = 'Factor API ' . strtoupper((string) $method) . ' ' . $path
            . ' status=' . (int) $status . ' curl=' . (int) $errno . ' ms=' . (int) $elapsed;
        if (empty($result['ok'])) {
            log_message('error', $line);
        } else {
            log_message('info', $line);
        }
        return $result;
    }

    /**
     * @param string $message
     * @param int $status
     * @return array<string,mixed>
     */
    private function failed($message, $status, $code = '')
    {
        return array(
            'ok' => false,
            'success' => false,
            'message' => $message,
            'data' => array(),
            'error_code' => (string) $code,
            'http_status' => (int) $status,
        );
    }
}
