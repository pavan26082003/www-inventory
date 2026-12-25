<?php

namespace App\Services\Grid;

use Config\FactorModuleAuthClient;

/**
 * Reads authoritative GRID mappings from the existing Factor identity API.
 * Does not open the Factor database.
 * PHP 7.4 compatible.
 */
class FactorGridHttpClient
{
    /** @var array<int,array{ok:bool,error:string,user:?array<string,mixed>}> */
    private static $candidateMemory = array();

    /** @var array<string,array<string,mixed>> */
    private static $lookupMemory = array();

    /**
     * @param array<int,int> $ids
     * @return array{ok:bool,error:string,rows:array<int,array<string,mixed>>}
     */
    public function map(array $ids)
    {
        $clean = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        $clean = array_slice(array_values($clean), 0, 50);
        if (!$clean) {
            return array('ok' => true, 'error' => '', 'rows' => array());
        }
        if (FactorModuleAuthClient::apiKey() === '' || FactorModuleAuthClient::ciEndpoint('identity') === '') {
            return array('ok' => false, 'error' => 'FACTOR_GRID_API_UNAVAILABLE', 'rows' => array());
        }

        $resolved = array();
        $gridIds = array();
        foreach ($clean as $id) {
            $candidate = $this->candidateForUserId($id);
            if (empty($candidate['ok'])) {
                return array(
                    'ok' => false,
                    'error' => (string) ($candidate['error'] !== '' ? $candidate['error'] : 'FACTOR_GRID_API_FAILED'),
                    'rows' => array(),
                );
            }
            $resolved[$id] = $candidate['user'];
            $grid = is_array($candidate['user']) ? trim((string) ($candidate['user']['grid_id'] ?? '')) : '';
            if ($grid !== '') {
                $gridIds[$grid] = $grid;
            }
        }

        $mapped = array();
        if ($gridIds) {
            $response = $this->requestIdentity(array(
                'action' => 'grid-map',
                'grid_ids' => implode(',', array_values($gridIds)),
            ), 4);
            $status = (int) ($response['status'] ?? 0);
            if ($status === 401 || $status === 403) {
                return array('ok' => false, 'error' => 'FACTOR_GRID_API_UNAUTHORIZED', 'rows' => array());
            }
            if ($status === 0 || $status === 303) {
                return array('ok' => false, 'error' => 'FACTOR_GRID_API_UNAVAILABLE', 'rows' => array());
            }
            $body = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
            $users = isset($body['data']['users']) && is_array($body['data']['users'])
                ? $body['data']['users']
                : (isset($body['users']) && is_array($body['users']) ? $body['users'] : null);
            if (empty($response['ok']) || !is_array($users)) {
                return array('ok' => false, 'error' => 'FACTOR_GRID_API_FAILED', 'rows' => array());
            }
            foreach ($users as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $userId = (int) ($row['user_id'] ?? 0);
                if ($userId > 0) {
                    $mapped[$userId] = $row;
                }
            }
        }

        $rows = array();
        foreach ($clean as $id) {
            if (isset($mapped[$id])) {
                $rows[] = $mapped[$id];
                continue;
            }
            $user = isset($resolved[$id]) ? $resolved[$id] : null;
            if (is_array($user) && (int) ($user['id'] ?? 0) === $id) {
                $grid = trim((string) ($user['grid_id'] ?? ''));
                $rows[] = array(
                    'user_id' => $id,
                    'grid_id' => $grid === '' ? null : $grid,
                    'exists' => true,
                    'status' => (string) ($user['status'] ?? ''),
                    'deleted' => (int) ($user['deleted'] ?? 0),
                );
                continue;
            }
            $rows[] = array(
                'user_id' => $id,
                'grid_id' => null,
                'exists' => false,
                'status' => '',
                'deleted' => 0,
            );
        }
        return array('ok' => true, 'error' => '', 'rows' => $rows);
    }

    /**
     * @param int $userId
     * @param string $email
     * @param string $gridId
     * @return array<string,mixed>
     */
    public function lookup($userId = 0, $email = '', $gridId = '')
    {
        $userId = (int) $userId;
        $email = trim((string) $email);
        $gridId = trim((string) $gridId);
        $cacheKey = $userId . '|' . strtolower($email) . '|' . $gridId;
        if (isset(self::$lookupMemory[$cacheKey])) {
            return self::$lookupMemory[$cacheKey];
        }

        $query = array('action' => 'lookup');
        if ($userId > 0) {
            $query['user_id'] = $userId;
        }
        if ($email !== '') {
            $query['email'] = $email;
        }
        if ($gridId !== '') {
            $query['grid_id'] = $gridId;
        }

        if ($gridId === '' && $email === '' && $userId > 0) {
            $candidate = $this->candidateForUserId($userId);
            if (empty($candidate['ok'])) {
                $result = array(
                    'ok' => false,
                    'error' => (string) ($candidate['error'] !== '' ? $candidate['error'] : 'FACTOR_GRID_API_FAILED'),
                    'status' => (int) ($candidate['status'] ?? 0),
                    'data' => array(),
                );
                self::$lookupMemory[$cacheKey] = $result;
                return $result;
            }
            $user = $candidate['user'];
            if (!is_array($user)) {
                $result = $this->lookupBody(true, 200, array(
                    'success' => true,
                    'message' => 'No eFactor account found.',
                    'data' => array('exists' => false),
                ));
                self::$lookupMemory[$cacheKey] = $result;
                return $result;
            }
            $resolvedGrid = trim((string) ($user['grid_id'] ?? ''));
            $resolvedEmail = strtolower(trim((string) ($user['email'] ?? '')));
            if ($resolvedGrid !== '') {
                $query['grid_id'] = $resolvedGrid;
            } elseif ($resolvedEmail !== '') {
                $query['email'] = $resolvedEmail;
            } else {
                $result = $this->lookupFromCandidate($user, $userId);
                self::$lookupMemory[$cacheKey] = $result;
                return $result;
            }
        }

        $response = $this->requestIdentity($query, 3);
        $status = (int) ($response['status'] ?? 0);
        $body = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        if ($status === 401 || $status === 403) {
            $result = array('ok' => false, 'error' => 'FACTOR_GRID_API_UNAUTHORIZED', 'status' => $status, 'data' => $body);
        } elseif (($status !== 200 && $status !== 422) || empty($response['raw'])) {
            $result = array('ok' => false, 'error' => 'FACTOR_GRID_API_FAILED', 'status' => $status, 'data' => $body);
        } else {
            $result = array('ok' => true, 'error' => '', 'status' => $status, 'data' => $body);
        }
        self::$lookupMemory[$cacheKey] = $result;
        return $result;
    }

    /**
     * Exact candidate search. Empty users is a completed lookup, not a transport failure.
     *
     * @param string $identifier
     * @param string $value
     * @return array<string,mixed>
     */
    public function candidates($identifier, $value)
    {
        $identifier = strtolower(trim((string) $identifier));
        $value = trim((string) $value);
        $url = $this->endpoint();
        $key = $this->apiKey();
        if ($url === '' || $key === '' || $identifier === '' || $value === '' || !function_exists('curl_init')) {
            return array('ok' => false, 'error' => 'FACTOR_GRID_API_UNAVAILABLE', 'status' => 0, 'data' => array());
        }
        $url = preg_replace('#/identity/?$#', '/identity/candidates', $url);
        $response = $this->requestUrl($url, array(
            'identifier' => $identifier,
            'value' => $value,
        ), 4);
        $status = (int) ($response['status'] ?? 0);
        $body = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        if ($status === 401 || $status === 403) {
            return array('ok' => false, 'error' => 'FACTOR_GRID_API_UNAUTHORIZED', 'status' => $status, 'data' => $body);
        }
        if ($status !== 200 || empty($response['raw'])) {
            return array('ok' => false, 'error' => 'FACTOR_GRID_API_FAILED', 'status' => $status, 'data' => $body);
        }
        return array('ok' => true, 'error' => '', 'status' => $status, 'data' => $body);
    }

    /**
     * @param int $userId
     * @return array{ok:bool,error:string,status:int,user:?array<string,mixed>}
     */
    private function candidateForUserId($userId)
    {
        $userId = (int) $userId;
        if (isset(self::$candidateMemory[$userId])) {
            return self::$candidateMemory[$userId];
        }
        $response = $this->candidates('user_id', (string) $userId);
        if (empty($response['ok'])) {
            $result = array(
                'ok' => false,
                'error' => (string) ($response['error'] ?? 'FACTOR_GRID_API_FAILED'),
                'status' => (int) ($response['status'] ?? 0),
                'user' => null,
            );
            self::$candidateMemory[$userId] = $result;
            return $result;
        }
        $body = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $users = isset($body['data']['users']) && is_array($body['data']['users'])
            ? $body['data']['users']
            : (isset($body['users']) && is_array($body['users']) ? $body['users'] : array());
        $matched = null;
        foreach ($users as $user) {
            if (is_array($user) && (int) ($user['id'] ?? 0) === $userId) {
                $matched = $user;
                break;
            }
        }
        $result = array('ok' => true, 'error' => '', 'status' => 200, 'user' => $matched);
        self::$candidateMemory[$userId] = $result;
        return $result;
    }

    /**
     * @param array<string,mixed> $query
     * @param int $timeout
     * @return array{ok:bool,status:int,raw:bool,data:array<string,mixed>}
     */
    private function requestIdentity(array $query, $timeout)
    {
        return $this->requestUrl($this->endpoint(), $query, $timeout);
    }

    /**
     * @param string $url
     * @param array<string,mixed> $query
     * @param int $timeout
     * @return array{ok:bool,status:int,raw:bool,data:array<string,mixed>}
     */
    private function requestUrl($url, array $query, $timeout)
    {
        $key = $this->apiKey();
        if ($url === '' || $key === '' || !function_exists('curl_init')) {
            return array('ok' => false, 'status' => 0, 'raw' => false, 'data' => array());
        }
        $separator = strpos($url, '?') === false ? '?' : '&';
        $ch = curl_init($url . $separator . http_build_query($query));
        if ($ch === false) {
            return array('ok' => false, 'status' => 0, 'raw' => false, 'data' => array());
        }
        curl_setopt_array($ch, array(
            CURLOPT_HTTPGET => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => (int) $timeout,
            CURLOPT_HTTPHEADER => $this->headers($key),
        ));
        $paused = function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE;
        if ($paused) {
            session_write_close();
        }
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($paused && function_exists('session_status') && session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $body = is_string($raw) ? json_decode($raw, true) : array();
        if (!is_array($body)) {
            $body = array();
        }
        return array(
            'ok' => $status === 200,
            'status' => $status,
            'raw' => is_string($raw),
            'data' => $body,
        );
    }

    /**
     * @param array<string,mixed> $user
     * @param int $userId
     * @return array<string,mixed>
     */
    private function lookupFromCandidate(array $user, $userId)
    {
        $usable = strtolower((string) ($user['status'] ?? '')) === 'active'
            && (int) ($user['deleted'] ?? 0) === 0
            && (int) ($user['disable_login'] ?? 0) === 0;
        $grid = trim((string) ($user['grid_id'] ?? ''));
        return $this->lookupBody(true, 200, array(
            'success' => true,
            'message' => 'eFactor identity loaded.',
            'data' => array(
                'exists' => true,
                'usable' => $usable,
                'id' => (int) ($user['id'] ?? $userId),
                'user_id' => (int) ($user['id'] ?? $userId),
                'grid_id' => $grid === '' ? null : $grid,
                'email' => (string) ($user['email'] ?? ''),
                'first_name' => (string) ($user['first_name'] ?? ''),
                'last_name' => (string) ($user['last_name'] ?? ''),
            ),
        ));
    }

    /**
     * @param bool $ok
     * @param int $status
     * @param array<string,mixed> $body
     * @return array<string,mixed>
     */
    private function lookupBody($ok, $status, array $body)
    {
        return array('ok' => (bool) $ok, 'error' => '', 'status' => (int) $status, 'data' => $body);
    }

    /**
     * @param string $key
     * @return array<int,string>
     */
    private function headers($key)
    {
        $headers = array(
            'X-API-Key: ' . $key,
            'Accept: application/json',
            'X-Requested-With: XMLHttpRequest',
        );
        $hostHeader = FactorModuleAuthClient::loopbackHostHeader();
        $urlHost = parse_url($this->endpoint(), PHP_URL_HOST);
        if ($hostHeader !== '' && ($urlHost === '127.0.0.1' || $urlHost === 'localhost')) {
            $headers[] = 'Host: ' . $hostHeader;
        }
        return $headers;
    }

    /**
     * @return string
     */
    private function apiKey()
    {
        return FactorModuleAuthClient::apiKey();
    }

    /**
     * Trusted configuration only. The request Host header is not a credential target.
     *
     * @return string
     */
    public function endpoint()
    {
        $env = getenv('FACTOR_GRID_MAP_URL');
        if (is_string($env) && trim($env) !== '') {
            return trim($env);
        }
        return FactorModuleAuthClient::ciEndpoint('identity');
    }
}
