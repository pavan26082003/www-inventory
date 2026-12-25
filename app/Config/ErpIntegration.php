<?php

namespace Config;

/**
 * Cross-module Inventory/Procurement/Finance integration flags.
 * PHP 7.4.33 compatible.
 *
 * ERP_INTEGRATION_API_ONLY:
 * - During development may be 0 (legacy direct-DB allowed for rollback testing).
 * - Production cutover (Phase E) defaults to 1: API/MIR only, no silent DB fallback.
 */
class ErpIntegration
{
    /**
     * When true, modules must not open another module's database.
     * Failures must be recorded as failed/retry_pending (Integration Center).
     */
    public static function apiOnly(): bool
    {
        $raw = getenv('ERP_INTEGRATION_API_ONLY');
        if ($raw === false || $raw === null || $raw === '') {
            // Phase E cutover default: API-only ON.
            return true;
        }
        $v = strtolower(trim((string) $raw));
        return in_array($v, array('1', 'true', 'yes', 'on'), true);
    }

    /**
     * Legacy MIR consumer path (existing flag). Unchanged semantics.
     */
    public static function consumersEnabled(): bool
    {
        $raw = getenv('ERP_INTEGRATION_CONSUMERS');
        if ($raw === false || $raw === null || $raw === '') {
            return true;
        }
        $v = strtolower(trim((string) $raw));
        return in_array($v, array('1', 'true', 'yes', 'on'), true);
    }

    /**
     * Base URL for Inventory module HTTP APIs (no trailing slash).
     */
    public static function inventoryApiBase(): string
    {
        $base = getenv('INVENTORY_MODULE_API_BASE');
        if (is_string($base) && trim($base) !== '') {
            return rtrim(trim($base), '/');
        }
        if (function_exists('site_url')) {
            return rtrim((string) site_url('api/v1/inventory'), '/');
        }
        return 'http://localhost/index.php/api/v1/inventory';
    }

    /**
     * Shared internal module API key (X-ERP-API-Key / X-Module-API-Key).
     * Empty when unset — callers must fail closed (no demo-erp-key default).
     */
    public static function moduleApiKey(): string
    {
        if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            $key = \App\Services\Factor\FactorSharedCredentials::erpModuleApiKey();
            if ($key !== '') {
                return $key;
            }
        }
        self::loadLocalSecrets();
        $key = getenv('ERP_MODULE_API_KEY');
        if (is_string($key) && trim($key) !== '') {
            return trim($key);
        }
        $key = getenv('ERP_API_KEY');
        if (is_string($key) && trim($key) !== '') {
            return trim($key);
        }
        return '';
    }

    /**
     * Optional local AMPPS secrets (writable/dms-secrets.local.env).
     */
    protected static function loadLocalSecrets(): void
    {
        static $loaded = false;
        if ($loaded) {
            return;
        }
        $loaded = true;
        $path = '';
        if (defined('WRITEPATH')) {
            $path = rtrim(WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'dms-secrets.local.env';
        }
        if ($path === '' || !is_file($path)) {
            $fallback = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'dms-secrets.local.env';
            if (is_file($fallback)) {
                $path = $fallback;
            }
        }
        if ($path === '' || !is_file($path)) {
            return;
        }
        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            list($key, $val) = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            if ($key === '') {
                continue;
            }
            if (getenv($key) === false || getenv($key) === '') {
                putenv($key . '=' . $val);
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
    }

    /**
     * Optional module allow-list for service credentials.
     * Env ERP_MODULE_ALLOWED_MODULES=Inventory,Finance,HRMS,Procurement,AMSERP,IT,Sales
     */
    public static function moduleAllowed($module)
    {
        self::loadLocalSecrets();
        $module = strtolower(trim((string) $module));
        if ($module === '') {
            return false;
        }
        $raw = getenv('ERP_MODULE_ALLOWED_MODULES');
        if ($raw === false || trim((string) $raw) === '') {
            $allowed = array('inventory', 'hrms', 'procurement', 'amserp', 'it', 'sales', 'manufacturing');
        } else {
            $allowed = array_map('strtolower', array_filter(array_map('trim', explode(',', (string) $raw))));
        }
        return in_array($module, $allowed, true);
    }

    /**
     * Optional action allow-list for service credentials.
     * Env ERP_MODULE_ALLOWED_ACTIONS=upload,view
     */
    public static function actionAllowed($action)
    {
        self::loadLocalSecrets();
        $action = strtolower(trim((string) $action));
        if ($action === '') {
            return false;
        }
        $raw = getenv('ERP_MODULE_ALLOWED_ACTIONS');
        if ($raw === false || trim((string) $raw) === '') {
            $allowed = array('upload', 'view');
        } else {
            $allowed = array_map('strtolower', array_filter(array_map('trim', explode(',', (string) $raw))));
        }
        return in_array($action, $allowed, true);
    }
}
