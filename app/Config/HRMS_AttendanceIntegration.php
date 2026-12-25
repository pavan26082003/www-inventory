<?php

namespace Config;

/**
 * Outbound HRMS → Attendance filter API credentials.
 *
 * Secrets live only in HRMS_AttendanceService.local.php (server-local; not committed).
 * This class no longer hosts inbound external device API clients.
 * PHP 7.4 compatible.
 */
class HRMS_AttendanceIntegration
{
    /**
     * @return array<string, mixed>
     */
    public static function localConfig(): array
    {
        $path = __DIR__ . DIRECTORY_SEPARATOR . 'HRMS_AttendanceService.local.php';
        if (!is_file($path) || !is_readable($path)) {
            return array();
        }

        $data = require $path;

        return is_array($data) ? $data : array();
    }

    /** Outbound token used by AttendanceApiClient / AttendanceApiRuntime. */
    public static function serviceToken(): string
    {
        $config = self::localConfig();
        $token = isset($config['token']) ? trim((string) $config['token']) : '';

        return $token;
    }
}
