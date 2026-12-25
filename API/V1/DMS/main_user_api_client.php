<?php
/**
 * Small HTTP client used by DMS to consume the Universal Main User API.
 * Compatible with PHP 7.4.33.
 */

function dms_main_api_request(array $config, array $parameters, $forwardSessionCookie)
{
    $baseUrl = isset($config['main_user_api_url'])
        ? trim((string) $config['main_user_api_url'])
        : '';

    if ($baseUrl === '') {
        throw new RuntimeException('Main User API URL is not configured.');
    }

    $queryString = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    $url = $baseUrl . (strpos($baseUrl, '?') === false ? '?' : '&') . $queryString;

    $headers = array('Accept: application/json');

    $action = isset($parameters['action']) ? strtolower((string) $parameters['action']) : '';
    if ($action !== 'me') {
        $mainApiKey = isset($config['main_user_api_key'])
            ? trim((string) $config['main_user_api_key'])
            : '';

        if ($mainApiKey === '') {
            throw new RuntimeException('Main User API key is not configured.');
        }

        $headers[] = 'X-API-Key: ' . $mainApiKey;
    }

    if ($forwardSessionCookie && !empty($_SERVER['HTTP_COOKIE'])) {
        $headers[] = 'Cookie: ' . (string) $_SERVER['HTTP_COOKIE'];
    }

    $timeout = isset($config['request_timeout_seconds'])
        ? max(1, (int) $config['request_timeout_seconds'])
        : 15;

    $verifySsl = !empty($config['verify_ssl']);

    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
        ));

        $body = curl_exec($curl);
        $curlError = curl_error($curl);
        $statusCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($body === false) {
            throw new RuntimeException('Main User API request failed: ' . $curlError);
        }
    } else {
        $context = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'header' => implode("\r\n", $headers) . "\r\n",
                'timeout' => $timeout,
                'ignore_errors' => true,
            ),
            'ssl' => array(
                'verify_peer' => $verifySsl,
                'verify_peer_name' => $verifySsl,
            ),
        ));

        $body = @file_get_contents($url, false, $context);
        if ($body === false) {
            throw new RuntimeException('Main User API request failed. Enable PHP cURL or allow_url_fopen.');
        }

        $statusCode = 200;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $responseHeader) {
                if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $responseHeader, $matches)) {
                    $statusCode = (int) $matches[1];
                    break;
                }
            }
        }
    }

    $decoded = json_decode((string) $body, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Main User API returned invalid JSON.');
    }

    return array(
        'status_code' => $statusCode > 0 ? $statusCode : 502,
        'body' => $decoded,
    );
}
