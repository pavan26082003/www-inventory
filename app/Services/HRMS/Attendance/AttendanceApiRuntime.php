<?php

namespace App\Services\HRMS\Attendance;

/**
 * Resolves Attendance API runtime configuration for web (Apache/AMPPS) and CLI.
 *
 * Resolution order for the attendance endpoint base URL:
 * 1. ATTENDANCE_API_BASE_URL from the environment or writable/hrms-attendance.local.env.
 * 2. Current request origin + /attendance-filter-api/api/v1/attendance.
 * 3. Local mock fallback only for non-strict local/CLI development.
 *
 * Production never silently falls back to 127.0.0.1 / localhost mock URLs.
 * PHP 7.4 compatible.
 */
class AttendanceApiRuntime
{
    public const LOCAL_DEV_MOCK_BASE_URL = 'http://127.0.0.1:8765';
    public const DEFAULT_BASE_PATH = '/attendance-filter-api/api/v1/attendance';

    /** @var bool|null */
    private static $localEnvLoaded = null;

    /**
     * Read env the same way CodeIgniter does: $_ENV, $_SERVER, then getenv().
     * Also loads writable/hrms-attendance.local.env once (ATTENDANCE_API_* keys).
     */
    public static function resolveEnvString(string $key, string $default = ''): string
    {
        self::loadLocalAttendanceEnvOnce();

        $value = null;

        if (function_exists('env')) {
            $candidate = env($key, null);
            if ($candidate !== null && $candidate !== false) {
                $value = $candidate;
            }
        }

        if ($value === null) {
            if (array_key_exists($key, $_ENV) && $_ENV[$key] !== false && $_ENV[$key] !== null) {
                $value = $_ENV[$key];
            } elseif (array_key_exists($key, $_SERVER) && $_SERVER[$key] !== false && $_SERVER[$key] !== null) {
                $value = $_SERVER[$key];
            } else {
                $candidate = getenv($key);
                if ($candidate !== false) {
                    $value = $candidate;
                }
            }
        }

        if ($value === null || $value === false) {
            return $default;
        }

        $value = trim((string) $value);
        return $value !== '' ? $value : $default;
    }

    private static function loadLocalAttendanceEnvOnce(): void
    {
        if (self::$localEnvLoaded === true) {
            return;
        }
        self::$localEnvLoaded = true;

        $paths = array();
        if (defined('WRITEPATH')) {
            $paths[] = rtrim((string) WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'hrms-attendance.local.env';
        }
        $paths[] = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'hrms-attendance.local.env';

        foreach ($paths as $path) {
            if (!is_file($path) || !is_readable($path)) {
                continue;
            }

            $lines = @file($path, FILE_IGNORE_NEW_LINES);
            if (!is_array($lines)) {
                continue;
            }

            foreach ($lines as $line) {
                $line = trim((string) $line);
                if ($line === '' || $line[0] === '#') {
                    continue;
                }
                if (strpos($line, '=') === false) {
                    continue;
                }
                list($envKey, $val) = explode('=', $line, 2);
                $envKey = trim($envKey);
                $val = trim($val, " \t\"'");
                if ($envKey === '') {
                    continue;
                }
                if (getenv($envKey) === false || getenv($envKey) === '') {
                    putenv($envKey . '=' . $val);
                    $_ENV[$envKey] = $val;
                    $_SERVER[$envKey] = $val;
                }
            }

            break;
        }
    }

    public static function resolveEnvironmentName(): string
    {
        $fromServer = self::resolveEnvString('CI_ENVIRONMENT', '');
        if ($fromServer !== '') {
            return strtolower($fromServer);
        }

        if (defined('ENVIRONMENT')) {
            return strtolower(trim((string) ENVIRONMENT));
        }

        return 'production';
    }

    public static function isCliRuntime(): bool
    {
        if (defined('SPARKED')) {
            return true;
        }

        $sapi = php_sapi_name();
        return $sapi === 'cli' || $sapi === 'phpdbg';
    }

    public static function resolveHttpHost(): string
    {
        $host = '';
        if (isset($_SERVER['HTTP_HOST'])) {
            $host = (string) $_SERVER['HTTP_HOST'];
        } elseif (isset($_SERVER['SERVER_NAME'])) {
            $host = (string) $_SERVER['SERVER_NAME'];
        }

        $host = strtolower(trim($host));
        if ($host !== '' && strpos($host, ':') !== false) {
            $host = explode(':', $host, 2)[0];
        }

        return $host;
    }

    public static function isLocalHost(?string $host = null): bool
    {
        if ($host === null) {
            $host = self::resolveHttpHost();
        }

        if ($host === '') {
            return self::isCliRuntime();
        }

        return in_array($host, array('localhost', '127.0.0.1', '::1'), true);
    }

    /**
     * True when Attendance API must be explicitly configured (no localhost mock fallback).
     */
    public static function isStrictProductionRuntime(): bool
    {
        $env = self::resolveEnvironmentName();

        if (in_array($env, array('development', 'testing', 'local'), true)) {
            return false;
        }

        // AMPPS/Apache on localhost: CI defaults to production — still local web.
        if (!self::isCliRuntime() && self::isLocalHost()) {
            return false;
        }

        if (self::isCliRuntime()) {
            return $env === 'production';
        }

        return $env === 'production';
    }

    public static function resolveBasePath(): string
    {
        $configured = self::resolveEnvString('ATTENDANCE_API_BASE_PATH', '');
        if ($configured !== '') {
            $path = $configured;
        } elseif (class_exists('\\Config\\HRMS_Attendance')) {
            $path = \Config\HRMS_Attendance::API_BASE_PATH;
        } else {
            $path = self::DEFAULT_BASE_PATH;
        }

        $path = '/' . ltrim(str_replace('\\', '/', $path), '/');
        return rtrim($path, '/');
    }

    public static function serviceToken(): string
    {
        if (class_exists('\\Config\\HRMS_AttendanceIntegration')) {
            $token = \Config\HRMS_AttendanceIntegration::serviceToken();
            if ($token !== '') {
                return $token;
            }
        }

        return self::resolveEnvString('ATTENDANCE_API_TOKEN', '');
    }

    /**
     * Build origin from the current HTTP request (scheme + host[:port]).
     */
    public static function resolveRequestOrigin(): string
    {
        $hostHeader = '';
        if (isset($_SERVER['HTTP_HOST'])) {
            $hostHeader = trim((string) $_SERVER['HTTP_HOST']);
        } elseif (isset($_SERVER['SERVER_NAME'])) {
            $hostHeader = trim((string) $_SERVER['SERVER_NAME']);
            $port = isset($_SERVER['SERVER_PORT']) ? (int) $_SERVER['SERVER_PORT'] : 0;
            if ($port > 0 && !in_array($port, array(80, 443), true) && strpos($hostHeader, ':') === false) {
                $hostHeader .= ':' . $port;
            }
        }

        if ($hostHeader === '') {
            return '';
        }

        $https = false;
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            $https = true;
        } elseif (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            $https = true;
        } elseif (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
            && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https'
        ) {
            $https = true;
        }

        return ($https ? 'https' : 'http') . '://' . $hostHeader;
    }

    public static function allowLocalDevMockFallback(): bool
    {
        if (self::resolveEnvString('ATTENDANCE_API_BASE_URL', '') !== '') {
            return false;
        }

        // Prefer same-host path whenever a web host is available.
        if (self::resolveRequestOrigin() !== '') {
            return false;
        }

        return !self::isStrictProductionRuntime();
    }

    /**
     * @return array{base_url:string,using_local_dev_fallback:bool,source:string,base_path:string}
     */
    public static function resolveBaseUrl(): array
    {
        $basePath = self::resolveBasePath();
        $configured = rtrim(self::resolveEnvString('ATTENDANCE_API_BASE_URL', ''), '/');
        if ($configured !== '') {
            $parts = parse_url($configured);
            $path = isset($parts['path']) ? rtrim((string) $parts['path'], '/') : '';
            // Allow ATTENDANCE_API_BASE_URL to be either a full endpoint or a host origin.
            if ($path === '' || $path === '/') {
                $configured = rtrim($configured, '/') . $basePath;
            }

            return array(
                'base_url' => $configured,
                'using_local_dev_fallback' => false,
                'source' => 'env',
                'base_path' => $basePath,
            );
        }

        $origin = self::resolveRequestOrigin();
        if ($origin !== '') {
            return array(
                'base_url' => rtrim($origin, '/') . $basePath,
                'using_local_dev_fallback' => false,
                'source' => 'same_host',
                'base_path' => $basePath,
            );
        }

        // Production CLI workers lack HTTP_HOST. Use the approved read-only
        // Filter API URL from app/Config, without introducing an .env file.
        if (self::isCliRuntime() && self::isStrictProductionRuntime()
            && class_exists('\\Config\\HRMS_Attendance')
        ) {
            $cliUrl = trim((string) \Config\HRMS_Attendance::API_CLI_BASE_URL);
            if ($cliUrl !== '' && filter_var($cliUrl, FILTER_VALIDATE_URL)
                && strtolower((string) parse_url($cliUrl, PHP_URL_SCHEME)) === 'https'
            ) {
                return array(
                    'base_url' => rtrim($cliUrl, '/'),
                    'using_local_dev_fallback' => false,
                    'source' => 'config_cli',
                    'base_path' => $basePath,
                );
            }
        }

        if (self::allowLocalDevMockFallback()) {
            return array(
                'base_url' => self::LOCAL_DEV_MOCK_BASE_URL,
                'using_local_dev_fallback' => true,
                'source' => 'local_dev_fallback',
                'base_path' => $basePath,
            );
        }

        return array(
            'base_url' => '',
            'using_local_dev_fallback' => false,
            'source' => 'none',
            'base_path' => $basePath,
        );
    }

    public static function shouldExposeDiagnostics(): bool
    {
        return !self::isStrictProductionRuntime();
    }

    /**
     * Non-secret runtime metadata for local troubleshooting.
     *
     * @return array<string, mixed>
     */
    public static function diagnostics(): array
    {
        $resolved = self::resolveBaseUrl();

        return array(
            'environment' => self::resolveEnvironmentName(),
            'php_sapi' => php_sapi_name(),
            'http_host' => self::resolveHttpHost(),
            'request_origin' => self::resolveRequestOrigin(),
            'is_local_host' => self::isLocalHost(),
            'is_strict_production' => self::isStrictProductionRuntime(),
            'attendance_api_base_url_configured' => self::resolveEnvString('ATTENDANCE_API_BASE_URL', '') !== '',
            'attendance_api_base_path' => self::resolveBasePath(),
            'resolved_base_url' => $resolved['base_url'],
            'resolved_source' => $resolved['source'],
            'using_local_dev_fallback' => $resolved['using_local_dev_fallback'],
        );
    }
}
