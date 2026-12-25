<?php

namespace Config;

/**
 * Central Inventory filesystem storage configuration.
 *
 * Production Linux physical root (authoritative):
 *   /var/www/html/files/
 *
 * Inventory documents resolve to USER-OWNED paths only:
 *   /var/www/html/files/users/{factor_user_id}/inventory/...
 *
 * Do NOT use brands/{brand_id}/inventory for physical storage.
 * brand_id remains a business/authorization context, never a folder owner.
 *
 * Override with environment variable INVENTORY_STORAGE_ROOT for local Windows/dev.
 * PHP 7.4 compatible.
 */
class Inventory_Storage
{
    /** Production default when env is unset and Linux path exists. */
    public const PRODUCTION_ROOT = '/var/www/html/files';

    /** Environment key for overrides (Windows/dev). */
    public const ENV_ROOT_KEY = 'INVENTORY_STORAGE_ROOT';

    /**
     * Absolute filesystem root for Inventory file storage (no trailing slash).
     *
     * Resolution order matches HRMS_Storage:
     * 1) INVENTORY_STORAGE_ROOT env
     * 2) {DOCUMENT_ROOT}/files or {FCPATH}/files
     * 3) /var/www/html/files only when it is that same web files directory
     *
     * users/{id}/inventory is not created unless that parent root exists
     * and is writable. This method does not create it.
     */
    public static function root(): string
    {
        return \Config\HRMS_Storage::root();
    }

    /**
     * Whether the resolved root is the production Linux location.
     */
    public static function isProductionRoot(): bool
    {
        $root = str_replace('\\', '/', self::root());
        return $root === self::PRODUCTION_ROOT || $root === '/var/www/html/files/';
    }

    protected static function envValue(string $key): string
    {
        $value = getenv($key);
        if ($value === false || $value === null) {
            $value = '';
        }
        $value = trim((string) $value);
        if ($value === '' && isset($_ENV[$key])) {
            $value = trim((string) $_ENV[$key]);
        }
        if ($value === '' && isset($_SERVER[$key])) {
            $value = trim((string) $_SERVER[$key]);
        }
        return $value;
    }

    protected static function normalizeRoot(string $path): string
    {
        $path = trim($path);
        $path = str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $path);
        return rtrim($path, "\\/");
    }

    protected static function isLinuxHost(): bool
    {
        return stripos(PHP_OS, 'WIN') === false;
    }

    protected static function isWindowsDrivePath(string $path): bool
    {
        return (bool) preg_match('/^[A-Za-z]:[\\\\\\/]/', $path);
    }
}
