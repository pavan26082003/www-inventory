<?php

namespace App\Services\ProjectManagement;

use Config\PMS_Storage;

/**
 * PMS uploader-owned storage.
 *
 * Canonical DB key:
 *   users/{factor_user_id}/pms/{domain}/{entity_id}/{type}/file.ext
 *
 * Existing WRITEPATH/uploads/project_management/... keys are read-only legacy
 * references and continue to resolve for backward compatibility.
 */
class ProjectManagementStorageService
{
    public const MODULE = 'pms';
    public const PRIVATE_REFERENCE_PREFIX = 'private/';

    public function root(): string
    {
        return PMS_Storage::root();
    }

    public function privateRoot(): string
    {
        return PMS_Storage::privateRoot();
    }

    public function uploaderKey(int $factorUserId, string $domain, int $entityId, string $type = '', string $fileName = ''): string
    {
        if ($factorUserId <= 0) {
            throw new \InvalidArgumentException('PMS storage requires a verified factor_user_id.');
        }
        if ($entityId <= 0) {
            throw new \InvalidArgumentException('PMS storage requires a positive entity id.');
        }
        $domain = $this->safeSegment($domain);
        if ($domain === '') {
            throw new \InvalidArgumentException('PMS storage domain is required.');
        }
        $key = 'users/' . $factorUserId . '/' . self::MODULE . '/' . $domain . '/' . $entityId;
        $type = $this->safeSegment($type);
        if ($type !== '') {
            $key .= '/' . $type;
        }
        $fileName = $this->sanitizeFileName($fileName);
        if ($fileName !== '') {
            $key .= '/' . $fileName;
        }
        return $key;
    }

    public function directoryKey(int $factorUserId, string $domain, int $entityId, string $type = ''): string
    {
        return $this->uploaderKey($factorUserId, $domain, $entityId, $type, '');
    }

    public function absolutePath(string $storageKey): string
    {
        $key = $this->normalizeKey($storageKey);
        if ($key === '' || strpos($key, 'users/') !== 0) {
            return '';
        }
        return $this->root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $key);
    }

    public function ensureDirectory(string $directoryKey): string
    {
        $absolute = $this->absolutePath($directoryKey);
        if ($absolute === '') {
            throw new \RuntimeException('Invalid PMS storage directory.');
        }
        if (!is_dir($absolute) && !@mkdir($absolute, 0775, true) && !is_dir($absolute)) {
            throw new \RuntimeException('Unable to create PMS storage directory.');
        }
        if (!is_writable($absolute)) {
            throw new \RuntimeException('PMS storage directory is not writable.');
        }
        $this->ensurePmsWebDenyFile($directoryKey);
        return $absolute;
    }

    /**
     * Defense-in-depth: every users/{id}/pms tree gets a local deny-all so
     * documents/settings/comment files are never served as static URLs even if
     * parent rewrite rules are unavailable. Shared /files assets outside /pms
     * remain untouched.
     */
    private function ensurePmsWebDenyFile(string $directoryKey): void
    {
        $key = $this->normalizeKey($directoryKey);
        if (!preg_match('#^users/[0-9]+/pms(?:/|$)#', $key)) {
            return;
        }
        $parts = explode('/', $key);
        if (count($parts) < 3) {
            return;
        }
        $pmsRootKey = $parts[0] . '/' . $parts[1] . '/' . $parts[2];
        $pmsRoot = $this->absolutePath($pmsRootKey);
        if ($pmsRoot === '' || !is_dir($pmsRoot)) {
            return;
        }
        $htaccess = $pmsRoot . DIRECTORY_SEPARATOR . '.htaccess';
        if (is_file($htaccess)) {
            return;
        }
        $contents = "# PMS uploader-owned files — controller download only.\n"
            . "Options -Indexes\n"
            . "<IfModule mod_authz_core.c>\n"
            . "    Require all denied\n"
            . "</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n"
            . "    Order deny,allow\n"
            . "    Deny from all\n"
            . "</IfModule>\n"
            . "RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .phps .cgi .pl .py\n"
            . "RemoveType .php .phtml .php3 .php4 .php5 .php7 .phps\n";
        @file_put_contents($htaccess, $contents);
    }

    public function storeUploadedFile($file, int $factorUserId, string $domain, int $entityId, string $type, string $storedName): array
    {
        $storedName = $this->sanitizeFileName($storedName);
        if ($storedName === '') {
            throw new \InvalidArgumentException('A safe stored filename is required.');
        }
        $dirKey = $this->directoryKey($factorUserId, $domain, $entityId, $type);
        $directory = $this->ensureDirectory($dirKey);
        $file->move($directory, $storedName, true);
        $absolute = $directory . DIRECTORY_SEPARATOR . $storedName;
        if (!is_file($absolute)) {
            throw new \RuntimeException('PMS upload did not land on disk.');
        }
        return array(
            'storage_reference' => $dirKey . '/' . $storedName,
            'absolute_path' => $absolute,
            'file_name' => $storedName,
            'file_size' => (int) @filesize($absolute),
        );
    }

    /** Store an access-controlled upload outside the web document root. */
    public function storePrivateUploadedFile($file, int $factorUserId, string $domain, int $entityId, string $type, string $storedName): array
    {
        $storedName = $this->sanitizeFileName($storedName);
        if ($storedName === '') {
            throw new \InvalidArgumentException('A safe stored filename is required.');
        }
        $publicShapeKey = $this->directoryKey($factorUserId, $domain, $entityId, $type);
        $storageReference = self::PRIVATE_REFERENCE_PREFIX . $publicShapeKey;
        $directory = $this->ensurePrivateDirectory($storageReference);
        $file->move($directory, $storedName, true);
        $absolute = $directory . DIRECTORY_SEPARATOR . $storedName;
        if (!is_file($absolute)) {
            throw new \RuntimeException('PMS private upload did not land on disk.');
        }
        return array(
            'storage_reference' => $storageReference . '/' . $storedName,
            'absolute_path' => $absolute,
            'file_name' => $storedName,
            'file_size' => (int) @filesize($absolute),
        );
    }

    /** Resolve canonical storage, then legacy PMS WRITEPATH storage. */
    public function resolveExistingPath(string $storageReference): string
    {
        $key = $this->normalizeKey($storageReference);
        if ($key === '' || strpos($key, '..') !== false) {
            return '';
        }
        if (strpos($key, self::PRIVATE_REFERENCE_PREFIX . 'users/') === 0) {
            $this->assertPrivateRootOutsideWebRoot();
            $relative = substr($key, strlen(self::PRIVATE_REFERENCE_PREFIX));
            $candidate = $this->privateRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            return $this->jailedExistingPath($this->privateRoot(), $candidate);
        }
        if (strpos($key, 'users/') === 0) {
            return $this->jailedExistingPath($this->root(), $this->absolutePath($key));
        }
        if (strpos($key, 'project_management/') === 0 && defined('WRITEPATH')) {
            $legacyRoot = rtrim((string) WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uploads';
            $legacy = $legacyRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $key);
            return $this->jailedExistingPath($legacyRoot, $legacy);
        }
        return '';
    }

    public function remove(string $storageReference): void
    {
        $path = $this->resolveExistingPath($storageReference);
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
    }

    private function ensurePrivateDirectory(string $storageReference): string
    {
        $this->assertPrivateRootOutsideWebRoot();
        $key = $this->normalizeKey($storageReference);
        if (strpos($key, self::PRIVATE_REFERENCE_PREFIX . 'users/') !== 0 || strpos($key, '..') !== false) {
            throw new \RuntimeException('Invalid PMS private storage directory.');
        }
        $relative = substr($key, strlen(self::PRIVATE_REFERENCE_PREFIX));
        $absolute = $this->privateRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!is_dir($absolute) && !@mkdir($absolute, 0775, true) && !is_dir($absolute)) {
            throw new \RuntimeException('Unable to create PMS private storage directory.');
        }
        if (!is_writable($absolute)) {
            throw new \RuntimeException('PMS private storage directory is not writable.');
        }
        return $absolute;
    }

    private function assertPrivateRootOutsideWebRoot(): void
    {
        $privateRoot = $this->normalizedAbsoluteRoot($this->privateRoot());
        $webRoot = '';
        if (defined('FCPATH')) {
            $webRoot = (string) FCPATH;
        } elseif (defined('ROOTPATH')) {
            $webRoot = (string) ROOTPATH;
        } elseif (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $webRoot = (string) $_SERVER['DOCUMENT_ROOT'];
        } else {
            $webRoot = (string) getcwd();
        }
        $webRoot = $this->normalizedAbsoluteRoot($webRoot);
        if ($privateRoot === '' || $webRoot === '') {
            throw new \RuntimeException('PMS private storage requires absolute root paths.');
        }

        $comparePrivate = stripos(PHP_OS, 'WIN') === 0 ? strtolower($privateRoot) : $privateRoot;
        $compareWeb = stripos(PHP_OS, 'WIN') === 0 ? strtolower($webRoot) : $webRoot;
        $webPrefix = rtrim($compareWeb, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($comparePrivate === rtrim($compareWeb, DIRECTORY_SEPARATOR)
            || strpos(rtrim($comparePrivate, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR, $webPrefix) === 0) {
            throw new \RuntimeException('PMS private storage root must be outside the web document root.');
        }
    }

    private function normalizedAbsoluteRoot(string $path): string
    {
        $path = rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, trim($path)), DIRECTORY_SEPARATOR);
        if ($path === '') {
            return '';
        }
        $isWindowsAbsolute = (bool) preg_match('/^[A-Za-z]:\\\\/', $path);
        $isUnixAbsolute = substr($path, 0, 1) === DIRECTORY_SEPARATOR;
        return ($isWindowsAbsolute || $isUnixAbsolute) ? $path : '';
    }

    private function jailedExistingPath(string $root, string $candidate): string
    {
        $realRoot = realpath($root);
        $realPath = realpath($candidate);
        if ($realRoot === false || $realPath === false || !is_file($realPath)) {
            return '';
        }
        $prefix = rtrim($realRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        return strpos($realPath, $prefix) === 0 ? $realPath : '';
    }

    private function normalizeKey(string $key): string
    {
        return ltrim(str_replace('\\', '/', trim($key)), '/');
    }

    private function safeSegment(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9_-]+/', '-', $value);
        return trim((string) $value, '-_');
    }

    private function sanitizeFileName(string $name): string
    {
        $name = basename(str_replace('\\', '/', trim($name)));
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name);
        return trim((string) $name, '._');
    }
}
