<?php

namespace Config;

/**
 * Central HRMS filesystem storage configuration.
 *
 * Production Linux physical root (authoritative):
 *   /var/www/html/files/
 *
 * Employee HRMS documents resolve to:
 *   /var/www/html/files/users/{factor_user_id}/hrms/...
 *
 * Override with environment variable HRMS_STORAGE_ROOT for local Windows/dev.
 * PHP 7.4 compatible.
 */
class HRMS_Storage
{
    /** Production default when env is unset and Linux path exists. */
    public const PRODUCTION_ROOT = '/var/www/html/files';

    /** Environment key for overrides (Windows/dev). */
    public const ENV_ROOT_KEY = 'HRMS_STORAGE_ROOT';

    /**
     * Absolute filesystem root for HRMS file storage (no trailing slash).
     *
     * Resolution order:
     * 1) HRMS_STORAGE_ROOT env
     * 2) Linux: /var/www/html/files when that directory already exists
     * 3) {DOCUMENT_ROOT}/files or {FCPATH}/files
     *
     * October production resumes were stored under /var/www/html/files.
     * A later change preferred DOCUMENT_ROOT/files even when that path was
     * missing, so a writable /var/www/html/files was never used.
     * On Windows, a leftover C:\var\www\html\files folder must not steal
     * uploads away from Ampps DOCUMENT_ROOT/files.
     *
     * A configured path is not created here. Missing roots fail closed
     * when a write is attempted.
     */
    public static function root(): string
    {
        $configured = self::envValue(self::ENV_ROOT_KEY);
        if ($configured !== '') {
            return self::normalizeRoot($configured);
        }

        if (self::isLinuxHost() && is_dir(self::PRODUCTION_ROOT)) {
            return self::normalizeRoot(self::PRODUCTION_ROOT);
        }

        $docRoot = self::webDocumentRoot();
        $webFiles = $docRoot !== ''
            ? self::normalizeRoot($docRoot . DIRECTORY_SEPARATOR . 'files')
            : '';

        if ($webFiles !== '') {
            return $webFiles;
        }

        return self::normalizeRoot((string) getcwd() . DIRECTORY_SEPARATOR . 'files');
    }

    /**
     * Site document root used to publish /files/... URLs.
     */
    protected static function webDocumentRoot(): string
    {
        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            return rtrim((string) $_SERVER['DOCUMENT_ROOT'], "\\/");
        }
        if (defined('FCPATH') && (string) FCPATH !== '') {
            return rtrim((string) FCPATH, "\\/");
        }

        return '';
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
