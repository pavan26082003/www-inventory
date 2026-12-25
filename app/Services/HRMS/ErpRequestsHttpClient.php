<?php

namespace App\Services\HRMS;

use RuntimeException;

/**
 * HTTP client for HRMS → ERP Requests API.
 * Never opens erp_db from Appraisals.
 * PHP 7.4 compatible.
 */
class ErpRequestsHttpClient
{
    public function create(array $body, ?string $idempotencyKey = null, ?string $correlationId = null): array
    {
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $body['idempotency_key'] = $idempotencyKey;
        }
        if ($correlationId !== null && $correlationId !== '') {
            $body['correlation_id'] = $correlationId;
        }
        return $this->request('POST', 'api/v1/erp/requests/create', $body, $idempotencyKey, $correlationId);
    }

    public function status(array $query): array
    {
        $qs = http_build_query(array_filter($query, function ($v) {
            return $v !== null && $v !== '' && $v !== 0 && $v !== '0';
        }));
        $path = 'api/v1/erp/requests/status' . ($qs !== '' ? ('?' . $qs) : '');
        return $this->request('GET', $path, null, null, null);
    }

    protected function request(string $method, string $path, ?array $body, ?string $idempotencyKey, ?string $correlationId): array
    {
        $base = rtrim((string) (getenv('ERP_REQUESTS_API_BASE_URL') ?: ''), '/');
        if ($base === '') {
            $base = $this->defaultSiteBaseUrl();
        }
        if ($base === '') {
            throw new RuntimeException('ERP Requests API base URL is not configured (ERP_REQUESTS_API_BASE_URL).');
        }

        $url = $base . '/' . ltrim($path, '/');
        $headers = array(
            'Content-Type: application/json',
            'Accept: application/json',
        );

        $apiKey = trim((string) (getenv('ERP_REQUESTS_API_TOKEN') ?: ''));
        if ($apiKey !== '') {
            $headers[] = 'X-ERP-Api-Key: ' . $apiKey;
        }
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $headers[] = 'X-Idempotency-Key: ' . substr($idempotencyKey, 0, 180);
            $headers[] = 'Idempotency-Key: ' . substr($idempotencyKey, 0, 180);
        }
        if ($correlationId !== null && $correlationId !== '') {
            $headers[] = 'X-Correlation-Id: ' . substr($correlationId, 0, 120);
        }

        $context = array(
            'http' => array(
                'method' => $method,
                'header' => implode("\r\n", $headers) . "\r\n",
                'timeout' => 30,
                'ignore_errors' => true,
            ),
        );
        if ($method !== 'GET' && $body !== null) {
            $context['http']['content'] = json_encode($body);
        }

        $raw = @file_get_contents($url, false, stream_context_create($context));
        $httpStatus = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $httpStatus = (int) $m[1];
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            $decoded = array();
        }

        $success = $httpStatus >= 200 && $httpStatus < 300 && !empty($decoded['success']);

        return array(
            'success' => $success,
            'http_status' => $httpStatus,
            'body' => $decoded,
            'data' => is_array($decoded['data'] ?? null) ? $decoded['data'] : array(),
            'message' => (string) ($decoded['message'] ?? ''),
            'raw' => (string) $raw,
            'url' => $url,
        );
    }

    protected function defaultSiteBaseUrl(): string
    {
        if (function_exists('base_url')) {
            try {
                $u = rtrim((string) base_url(), '/');
                if ($u !== '') {
                    return $u;
                }
            } catch (\Throwable $e) {
                // fall through
            }
        }
        $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '';
        if ($host === '') {
            return 'http://127.0.0.1';
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        return $scheme . '://' . $host;
    }
}
