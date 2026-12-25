<?php

namespace Config;

/**
 * Control Center data layout:
 *
 * Single source of truth: app/Config/Database.php default connection (factor DB).
 * Tables: brands, branches, access, subscriptions, software_modules,
 * brand_owner_history, user_module_access, users, settings, …
 *
 * Optional karat_db.* monitoring tables are best-effort only (never required).
 *
 * PHP 7.4 compatible.
 */
final class ControlCenterOrg
{
    public const KARAT_DB = 'karat_db';

    public const TABLE_BRANDS = 'brands';
    public const TABLE_BRANCHES = 'branches';
    public const TABLE_ACCESS = 'access';
    public const TABLE_SUBSCRIPTIONS = 'subscriptions';
    public const TABLE_SOFTWARE_MODULES = 'software_modules';
    public const TABLE_USER_MODULE_ACCESS = 'user_module_access';

    public const TABLE_SETTINGS = 'settings';
    public const TABLE_AUDIT_LOGS = 'audit_logs';
    public const TABLE_ACTIVITY_LOGS = 'activity_logs';
    public const TABLE_REQUESTS = 'requests';

    /** Web-relative storage root under DOCUMENT_ROOT. */
    public const STORAGE_WEB = 'ControlCenter';

    /**
     * Default connection from app/Config/Database.php. That file is not copied here.
     *
     * @return array
     */
    public static function databaseSettings()
    {
        $config = config('Database');
        $group = 'default';
        if (is_object($config) && isset($config->defaultGroup) && trim((string) $config->defaultGroup) !== '') {
            $group = trim((string) $config->defaultGroup);
        }
        if (!is_object($config) || !isset($config->{$group}) || !is_array($config->{$group})) {
            throw new \RuntimeException('app/Config/Database.php has no default connection.');
        }

        return $config->{$group};
    }

    /**
     * Database name from app/Config/Database.php.
     *
     * @return string
     */
    public static function databaseName()
    {
        $settings = self::databaseSettings();
        $name = preg_replace('/[^A-Za-z0-9_]/', '', (string) ($settings['database'] ?? ''));
        if ($name === '') {
            throw new \RuntimeException('app/Config/Database.php has no database name.');
        }

        return $name;
    }

    /**
     * Qualified org table, for example factor_db2.brands when Database.php says factor_db2.
     */
    public static function table(string $logical): string
    {
        $map = array(
            'brands' => self::TABLE_BRANDS,
            'branches' => self::TABLE_BRANCHES,
            'access' => self::TABLE_ACCESS,
            'module_access' => self::TABLE_ACCESS,
            'brand_access' => self::TABLE_ACCESS,
            'subscriptions' => self::TABLE_SUBSCRIPTIONS,
            'software_modules' => self::TABLE_SOFTWARE_MODULES,
            'user_module_access' => self::TABLE_USER_MODULE_ACCESS,
            'erp_user_module_access' => self::TABLE_USER_MODULE_ACCESS,
            'brand_owner_history' => 'brand_owner_history',
            self::TABLE_BRANDS => self::TABLE_BRANDS,
            self::TABLE_BRANCHES => self::TABLE_BRANCHES,
            self::TABLE_ACCESS => self::TABLE_ACCESS,
            self::TABLE_SUBSCRIPTIONS => self::TABLE_SUBSCRIPTIONS,
            self::TABLE_SOFTWARE_MODULES => self::TABLE_SOFTWARE_MODULES,
            self::TABLE_USER_MODULE_ACCESS => self::TABLE_USER_MODULE_ACCESS,
        );

        $name = $map[$logical] ?? $logical;

        return self::databaseName() . '.' . $name;
    }

    /**
     * Qualified karat_db monitoring / info / request table.
     */
    public static function karat(string $logical): string
    {
        $map = array(
            'settings' => self::TABLE_SETTINGS,
            'audit_logs' => self::TABLE_AUDIT_LOGS,
            'activity_logs' => self::TABLE_ACTIVITY_LOGS,
            'requests' => self::TABLE_REQUESTS,
            'request_approvals' => 'request_approvals',
            'request_attachments' => 'request_attachments',
            'request_comments' => 'request_comments',
            'request_documents' => 'request_documents',
            'request_events' => 'request_events',
            'request_items' => 'request_items',
            'request_module_links' => 'request_module_links',
            'notifications' => 'notifications',
            'notification_reads' => 'notification_reads',
            'module_events' => 'module_events',
            'module_integration_requests' => 'module_integration_requests',
            'integration_attempt_history' => 'integration_attempt_history',
            'integration_runtime_states' => 'integration_runtime_states',
            // legacy aliases used in older CC SQL
            'erp_settings' => self::TABLE_SETTINGS,
            'erp_audit_logs' => self::TABLE_AUDIT_LOGS,
            'erp_requests' => self::TABLE_REQUESTS,
        );

        $name = $map[$logical] ?? $logical;

        return self::KARAT_DB . '.' . $name;
    }

    /**
     * Absolute filesystem path for Control Center uploads.
     */
    public static function storagePath(string $subPath = ''): string
    {
        $root = rtrim(str_replace('\\', '/', FCPATH), '/') . '/' . self::STORAGE_WEB;
        $subPath = trim(str_replace('\\', '/', $subPath), '/');

        return $subPath === '' ? $root : ($root . '/' . $subPath);
    }

    /**
     * Public URL path for a stored file (relative to site root).
     */
    public static function storageUrl(string $relativePath): string
    {
        $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (strpos($relativePath, self::STORAGE_WEB . '/') === 0) {
            return $relativePath;
        }

        return self::STORAGE_WEB . '/' . $relativePath;
    }
}
