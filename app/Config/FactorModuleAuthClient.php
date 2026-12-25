<?php

namespace Config;

/**
 * Customer Support HTTP client config for Factor identity / membership /
 * module-access / ownership APIs. Does not open Factor databases.
 * PHP 7.4.33 compatible.
 */
class FactorModuleAuthClient
{
    /**
     * Prefer CI Factor routes. Legacy AMPPS adapters under API/V1/Factor/*.php
     * depend on a missing shared autoload and are not used by Customer Support.
     *
     * @return string
     */
    public static function legacyBaseUrl()
    {
        $fromEnv = self::env('FACTOR_LEGACY_API_BASE_URL');
        if ($fromEnv !== '') {
            return rtrim($fromEnv, '/');
        }

        // Prefer CI Factor API — same contract, mounted via Factor_Routes.
        return self::ciApiBaseUrl();
    }

    /**
     * CI Factor API base (identity, membership, module-access, ownership).
     *
     * @return string
     */
    public static function ciApiBaseUrl()
    {
        $fromEnv = self::env('FACTOR_CI_API_BASE_URL');
        if ($fromEnv !== '') {
            return rtrim($fromEnv, '/');
        }
        $appBase = self::env('APP_BASE_URL');
        if ($appBase !== '') {
            return rtrim($appBase, '/') . '/index.php/api/v1/factor';
        }
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
            return 'http://127.0.0.1/index.php/api/v1/factor';
        }
        $script = isset($_SERVER['SCRIPT_NAME']) && trim((string) $_SERVER['SCRIPT_NAME']) !== ''
            ? (string) $_SERVER['SCRIPT_NAME']
            : '/index.php';
        // Stay on this machine. A server-side call to the public HTTPS name fails
        // certificate verification (cURL 60) or cannot hairpin back to itself.
        return 'http://127.0.0.1' . $script . '/api/v1/factor';
    }

    /**
     * Public hostname for the Host header when the Factor URL is loopback.
     *
     * @return string
     */
    public static function loopbackHostHeader()
    {
        $host = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : '';
        if ($host === '' || $host === '127.0.0.1') {
            return '';
        }
        return $host;
    }

    /**
     * @param string $relativePath e.g. identity/lookup
     * @return string
     */
    public static function ciEndpoint($relativePath)
    {
        $base = self::ciApiBaseUrl();
        if ($base === '') {
            return '';
        }
        return rtrim($base, '/') . '/' . ltrim((string) $relativePath, '/');
    }

    /**
     * Explicit grant endpoint override (POST). Empty = derive from ciApiBaseUrl.
     *
     * @return string
     */
    public static function grantUrl()
    {
        $fromEnv = self::env('FACTOR_MODULE_ACCESS_GRANT_URL');
        if ($fromEnv !== '') {
            return trim($fromEnv);
        }

        $base = self::ciApiBaseUrl();
        return $base !== '' ? ($base . '/module-access/grant') : '';
    }

    /**
     * Explicit ownership check URL override.
     *
     * @return string
     */
    public static function ownershipCheckUrl()
    {
        $fromEnv = self::env('FACTOR_OWNERSHIP_CHECK_URL');
        if ($fromEnv !== '') {
            return trim($fromEnv);
        }

        $base = self::ciApiBaseUrl();
        return $base !== '' ? ($base . '/ownership/check') : '';
    }

    /**
     * @return string
     */
    public static function apiKey()
    {
        // Hardcoded module key wins. Env and the secrets file are only a fallback.
        if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            try {
                $shared = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
                if ($shared !== '') {
                    return $shared;
                }
            } catch (\Throwable $e) {
            }
        }
        $main = self::env('MAIN_USER_API_KEY');
        if ($main !== '') {
            return $main;
        }
        $factor = self::env('FACTOR_API_KEY');
        if ($factor !== '') {
            return $factor;
        }
        $fromFile = self::keyFromSecretsFile();
        if ($fromFile !== '') {
            return $fromFile;
        }
        if (function_exists('config') && class_exists('\\Config\\FinanceIdentity')) {
            try {
                $cfg = config('FinanceIdentity');
                $finance = trim((string) ($cfg->userApiKey ?? ''));
                if ($finance !== '') {
                    return $finance;
                }
            } catch (\Throwable $e) {
            }
        }
        if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            try {
                $shared = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
                if ($shared !== '') {
                    return $shared;
                }
            } catch (\Throwable $e) {
            }
        }
        return '';
    }

    /**
     * @return string
     */
    private static function keyFromSecretsFile()
    {
        $path = '';
        if (defined('WRITEPATH')) {
            $path = WRITEPATH . 'dms-secrets.local.env';
        } elseif (is_file(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'dms-secrets.local.env')) {
            $path = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'dms-secrets.local.env';
        }
        if ($path === '' || !is_file($path)) {
            return '';
        }
        $found = array();
        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return '';
        }
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if ($value !== '' && ($name === 'MAIN_USER_API_KEY' || $name === 'FACTOR_API_KEY')) {
                $found[$name] = $value;
            }
        }
        if (!empty($found['MAIN_USER_API_KEY'])) {
            return $found['MAIN_USER_API_KEY'];
        }
        if (!empty($found['FACTOR_API_KEY'])) {
            return $found['FACTOR_API_KEY'];
        }

        return '';
    }

    /**
     * Module key used for Customer Support grants/checks.
     *
     * @return string
     */
    public static function moduleKey()
    {
        return 'customer_support';
    }

    /**
     * @return int
     */
    public static function timeoutSeconds()
    {
        $raw = self::env('FACTOR_MODULE_AUTH_TIMEOUT');
        $n = $raw !== '' ? (int) $raw : 15;
        return $n > 0 ? $n : 15;
    }

    /**
     * @param string $name
     * @return string
     */
    protected static function env($name)
    {
        $value = getenv($name);
        if ($value === false || $value === null) {
            return '';
        }

        return trim((string) $value);
    }
}
