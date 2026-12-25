<?php

namespace Config;

/**
 * Canonical PMS filesystem storage configuration.
 *
 * Production:
 *   /var/www/html/files/users/{factor_user_id}/pms/...
 *
 * Physical ownership is always the authenticated uploader. brand_id/project_id
 * remain business/authorization metadata and never become the storage owner.
 *
 * Override with PMS_STORAGE_ROOT for local development.
 * PHP 7.4 compatible.
 */
class PMS_Storage
{
    public const PRODUCTION_ROOT = '/var/www/html/files';
    public const ENV_ROOT_KEY = 'PMS_STORAGE_ROOT';
    public const PRIVATE_ENV_ROOT_KEY = 'PMS_PRIVATE_STORAGE_ROOT';

    public static function root(): string
    {
        $configured = self::envValue(self::ENV_ROOT_KEY);
        if ($configured !== '') {
            return self::normalizeRoot($configured);
        }

        if (stripos(PHP_OS, 'WIN') === false) {
            return self::normalizeRoot(self::PRODUCTION_ROOT);
        }

        $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], "\\/") : '';
        if ($docRoot === '' && defined('FCPATH')) {
            $docRoot = rtrim((string) FCPATH, "\\/");
        }
        if ($docRoot === '') {
            $docRoot = rtrim((string) getcwd(), "\\/");
        }
        return self::normalizeRoot($docRoot . DIRECTORY_SEPARATOR . 'files');
    }

    /**
     * Non-public storage used for access-controlled PMS content such as
     * Messages attachments. The default is a sibling of the web document root;
     * deployments may set PMS_PRIVATE_STORAGE_ROOT explicitly.
     */
    public static function privateRoot(): string
    {
        $configured = self::envValue(self::PRIVATE_ENV_ROOT_KEY);
        if ($configured !== '') {
            return self::normalizeRoot($configured);
        }

        $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? rtrim((string) $_SERVER['DOCUMENT_ROOT'], "\\/") : '';
        if ($docRoot === '' && defined('FCPATH')) {
            $docRoot = rtrim((string) FCPATH, "\\/");
        }
        if ($docRoot === '' && defined('ROOTPATH')) {
            $docRoot = rtrim((string) ROOTPATH, "\\/");
        }
        if ($docRoot === '') {
            $docRoot = rtrim((string) getcwd(), "\\/");
        }

        return self::normalizeRoot(dirname($docRoot) . DIRECTORY_SEPARATOR . 'pms-private-storage');
    }

    protected static function envValue(string $key): string
    {
        $value = getenv($key);
        $value = $value === false ? '' : trim((string) $value);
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
        return rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, trim($path)), "\\/");
    }
}
