<?php

/**
 * Read-only HRMS service credential for attendance reads.
 * The secret hash is provisioned in hrms_service.local.php and is not code.
 */

function hrmsServiceLocalConfig(): array
{
    $empty = array(
        'enabled' => false,
        'token_hash' => '',
        'brand_ids' => array(),
    );
    $path = __DIR__ . '/hrms_service.local.php';
    if (!is_file($path) || !is_readable($path)) {
        return $empty;
    }

    $data = require $path;
    if (!is_array($data)) {
        return $empty;
    }

    $brandIds = array();
    foreach ((array) ($data['brand_ids'] ?? array()) as $brandId) {
        $brandId = (int) $brandId;
        if ($brandId > 0) {
            $brandIds[$brandId] = $brandId;
        }
    }

    $hash = trim((string) ($data['token_hash'] ?? ''));

    return array(
        'enabled' => !empty($data['enabled']) && $hash !== '',
        'token_hash' => $hash,
        'brand_ids' => array_values($brandIds),
    );
}

function hrmsPresentedServiceToken(): string
{
    $headerToken = trim((string) ($_SERVER['HTTP_X_HRMS_ATTENDANCE_TOKEN'] ?? ''));
    if ($headerToken !== '') {
        return $headerToken;
    }

    $authorization = trim((string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '')));
    if ($authorization === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            foreach ($headers as $name => $value) {
                if (strcasecmp((string) $name, 'Authorization') === 0) {
                    $authorization = trim((string) $value);
                }
                if (strcasecmp((string) $name, 'X-HRMS-Attendance-Token') === 0) {
                    $headerToken = trim((string) $value);
                }
            }
        }
    }

    if ($headerToken !== '') {
        return $headerToken;
    }

    if (preg_match('/^Bearer\s+(\S+)$/i', $authorization, $matches)) {
        return trim((string) $matches[1]);
    }

    return '';
}

function hrmsServiceReject(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array(
        'success' => false,
        'message' => $message,
    ));
    exit;
}

/**
 * Null when no service credential was presented.
 * Exits with 401 when a credential was presented but is not valid.
 *
 * @return array<string, mixed>|null
 */
function authenticateHrmsAttendanceRead(): ?array
{
    $presented = hrmsPresentedServiceToken();
    if ($presented === '') {
        return null;
    }

    $config = hrmsServiceLocalConfig();
    if (empty($config['enabled']) || $config['token_hash'] === '') {
        hrmsServiceReject(401, 'HRMS attendance read access is not provisioned.');
    }

    if (!password_verify($presented, (string) $config['token_hash'])) {
        hrmsServiceReject(401, 'Service credential was rejected.');
    }

    return $config;
}

function hrmsServiceAllowsBrand(array $service, int $brandId): bool
{
    if ($brandId <= 0) {
        return false;
    }

    $allowed = isset($service['brand_ids']) && is_array($service['brand_ids'])
        ? $service['brand_ids']
        : array();

    foreach ($allowed as $allowedId) {
        if ((int) $allowedId === $brandId) {
            return true;
        }
    }

    return false;
}
