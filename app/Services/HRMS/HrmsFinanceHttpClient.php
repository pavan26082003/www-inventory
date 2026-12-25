<?php

namespace App\Services\HRMS;

use Config\HrmsFinance;
use RuntimeException;

/**
 * Minimal HTTP client for HRMS → Finance API calls.
 */
class HrmsFinanceHttpClient
{
    /** @var HrmsFinance */
    protected $config;

    public function __construct(?HrmsFinance $config = null)
    {
        $this->config = $config ?? config('HrmsFinance');
    }

    public function postJson(string $path, array $body, ?string $idempotencyKey = null): array
    {
        return $this->request('POST', $path, $body, $idempotencyKey);
    }

    public function getJson(string $path, array $query = []): array
    {
        if (!empty($query)) {
            $path .= (strpos($path, '?') === false ? '?' : '&') . http_build_query($query);
        }

        return $this->request('GET', $path, null, null);
    }

    protected function request(string $method, string $path, ?array $body, ?string $idempotencyKey): array
    {
        $base = rtrim((string) ($this->config->financeBaseUrl ?? ''), '/');
        if ($base === '') {
            throw new RuntimeException('Finance base URL is not configured.');
        }

        $url = $base . '/' . ltrim($path, '/');
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        $apiKey = trim((string) ($this->config->financeApiKey ?? ''));
        if ($apiKey !== '') {
            $headers[] = 'X-Finance-Api-Key: ' . $apiKey;
        }

        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $headers[] = 'X-Idempotency-Key: ' . substr($idempotencyKey, 0, 191);
        }

        $context = [
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers) . "\r\n",
                'timeout' => 30,
                'ignore_errors' => true,
            ],
        ];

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
            $decoded = [];
        }

        $success = $httpStatus >= 200 && $httpStatus < 300 && !empty($decoded['success']);

        return [
            'success' => $success,
            'http_status' => $httpStatus,
            'body' => $decoded,
            'raw' => (string) $raw,
            'url' => $url,
        ];
    }
}
