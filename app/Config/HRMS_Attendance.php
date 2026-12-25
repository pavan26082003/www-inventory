<?php

namespace Config;

/**
 * HRMS Attendance runtime flags (demo mode, etc.).
 * PHP 7.4 compatible.
 *
 * Optional local overrides: writable/hrms-attendance.local.env
 * Example:
 *   HRMS_ATTENDANCE_DEMO_MODE=true
 */
class HRMS_Attendance
{
    public const DEMO_MODE_ENV_KEY = 'HRMS_ATTENDANCE_DEMO_MODE';

    /**
     * External attendance read endpoint. Same host on the live server.
     * Local overrides may set the full URL in writable/hrms-attendance.local.env.
     */
    public const API_BASE_PATH = '/attendance-filter-api/api/v1/attendance';

    /**
     * Read-only HTTPS URL for production scheduled CLI jobs with no HTTP host.
     * Credentials are not included. Web sync keeps its same-host URL.
     */
    public const API_CLI_BASE_URL = 'https://efactor.tech/attendance-filter-api/api/v1/attendance';

    /** @var bool|null */
    private static $localEnvLoaded = null;

    /**
     * Temporary HRMS demo attendance generation is retired.
     * Env flag is ignored so demo mode cannot be reactivated accidentally.
     */
    public static function isDemoModeEnabled(): bool
    {
        return false;
    }

    private static function resolveEnvString(string $key, string $default = ''): string
    {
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

    private static function loadLocalEnvOnce(): void
    {
        if (self::$localEnvLoaded === true) {
            return;
        }
        self::$localEnvLoaded = true;

        $paths = array();
        if (defined('WRITEPATH')) {
            $paths[] = rtrim((string) WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'hrms-attendance.local.env';
        }
        $paths[] = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'hrms-attendance.local.env';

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
                list($key, $val) = explode('=', $line, 2);
                $key = trim($key);
                $val = trim($val, " \t\"'");
                if ($key === '') {
                    continue;
                }
                if (getenv($key) === false || getenv($key) === '') {
                    putenv($key . '=' . $val);
                    $_ENV[$key] = $val;
                    $_SERVER[$key] = $val;
                }
            }

            break;
        }
    }
}
