<?php

namespace App\Services\integration;

use Config\ErpIntegration;

/**
 * Lightweight internal HTTP client for module↔module APIs.
 * PHP 7.4.33 compatible.
 */
class ModuleApiClient
{
    public static function financeBase(): string
    {
        $base = getenv('FINANCE_MODULE_API_BASE');
        if (is_string($base) && trim($base) !== '') {
            return rtrim(trim($base), '/');
        }
        if (function_exists('site_url')) {
            return rtrim((string) site_url('api/v1/finance'), '/');
        }
        return 'http://localhost/index.php/api/v1/finance';
    }

    public static function procurementBase(): string
    {
        $base = getenv('PROCUREMENT_MODULE_API_BASE');
        if (is_string($base) && trim($base) !== '') {
            return rtrim(trim($base), '/');
        }
        if (function_exists('site_url')) {
            return rtrim((string) site_url('api/v1/procurement'), '/');
        }
        return 'http://localhost/index.php/api/v1/procurement';
    }

    /**
     * @return array{success:bool,status:int,message:string,data:array,raw?:string}
     */
    public static function post($url, array $payload, array $headers = array())
    {
        return self::request('POST', $url, $payload, $headers);
    }

    /**
     * @return array{success:bool,status:int,message:string,data:array,raw?:string}
     */
    public static function get($url, array $headers = array())
    {
        return self::request('GET', $url, array(), $headers);
    }

    private static function request($method, $url, array $payload, array $headers)
    {
        $method = strtoupper((string) $method);
        $defaultHeaders = array(
            'Content-Type: application/json',
            'Accept: application/json',
            'X-ERP-API-Key: ' . ErpIntegration::moduleApiKey(),
            'X-Module-API-Key: ' . ErpIntegration::moduleApiKey(),
            'X-Request-Timestamp: ' . gmdate('c'),
        );
        if (!empty($payload['idempotency_key'])) {
            $defaultHeaders[] = 'Idempotency-Key: ' . (string) $payload['idempotency_key'];
        }
        if (!empty($payload['correlation_id'])) {
            $defaultHeaders[] = 'X-Correlation-Id: ' . (string) $payload['correlation_id'];
        }
        $allHeaders = array_merge($defaultHeaders, $headers);

        if (!function_exists('curl_init')) {
            return array('success' => false, 'status' => 0, 'message' => 'cURL extension required.', 'data' => array());
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $allHeaders);
        curl_setopt($ch, CURLOPT_TIMEOUT, 45);
        if ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return array('success' => false, 'status' => $status, 'message' => $err !== '' ? $err : 'HTTP request failed.', 'data' => array());
        }
        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return array('success' => false, 'status' => $status, 'message' => 'Invalid JSON response.', 'data' => array(), 'raw' => (string) $raw);
        }
        return array(
            'success' => !empty($decoded['success']) || ($status >= 200 && $status < 300 && !isset($decoded['success'])),
            'status' => $status,
            'message' => (string) ($decoded['message'] ?? ''),
            'data' => isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : $decoded,
            'raw' => (string) $raw,
        );
    }
}
