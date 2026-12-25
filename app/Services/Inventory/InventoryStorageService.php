<?php

namespace App\Services\Inventory;

use Config\Inventory_Storage;

/**
 * Central Inventory storage path builder and resolver.
 *
 * Canonical production layout (USER-OWNED only — same convention as HRMS users/*):
 *   /var/www/html/files/users/{factor_user_id}/inventory/{domain}/{entity_id}/{type}/file.ext
 *
 * Example POD:
 *   users/1002/inventory/dispatch/984/pod/pod_001.jpg
 * Absolute:
 *   /var/www/html/files/users/1002/inventory/dispatch/984/pod/pod_001.jpg
 *
 * Database relative paths are portable WITHOUT a leading slash (and WITHOUT brand_id):
 *   users/{factor_user_id}/inventory/...
 *
 * Physical ownership  = who uploaded (factor_user_id folder)
 * Business ownership  = linked_entity_type + linked_entity_id in DB metadata
 * Authorization       = Inventory permissions (not folder ACL alone)
 *
 * Forbidden conventions (do not implement / do not migrate toward):
 *   brands/{brand_id}/inventory/...
 *   /files/brands/{brand_id}/inventory/...
 *
 * PHP 7.4 compatible.
 */
class InventoryStorageService
{
    public const MODULE = 'inventory';

    /** Domain folders under users/{id}/inventory/ */
    public const DOMAIN_ITEMS = 'items';
    public const DOMAIN_RECEIVING = 'receiving';
    public const DOMAIN_DISPATCH = 'dispatch';
    public const DOMAIN_TRANSFERS = 'transfers';
    public const DOMAIN_RETURNS = 'returns';
    public const DOMAIN_STOCK_ADJUSTMENTS = 'stock-adjustments';
    public const DOMAIN_AUDITS = 'audits';
    public const DOMAIN_OTHER = 'other';

    /** Common file-type subfolders */
    public const TYPE_POD = 'pod';
    public const TYPE_PHOTO = 'photo';
    public const TYPE_DOCUMENT = 'document';
    public const TYPE_SIGNATURE = 'signature';
    public const TYPE_EVIDENCE = 'evidence';
    public const TYPE_IMAGE = 'image';

    /** @var string|null */
    protected $root;

    public function __construct(?string $root = null)
    {
        $this->root = $root !== null && trim($root) !== ''
            ? rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $root), "\\/")
            : null;
    }

    public function root(): string
    {
        if ($this->root !== null) {
            return $this->root;
        }
        return Inventory_Storage::root();
    }

    /**
     * Build uploader-owned relative storage key (no leading slash, no brand_id).
     *
     * @param int         $factorUserId Authoritative factor_user_id (server-resolved)
     * @param string      $domain      items|receiving|dispatch|transfers|returns|stock-adjustments|audits|other
     * @param int         $entityId    Business record id (dispatch_id, item_id, …)
     * @param string      $fileType    e.g. pod, photo, document, evidence
     * @param string      $fileName    Stored filename only (not a path)
     */
    public function uploaderKey(
        int $factorUserId,
        string $domain,
        int $entityId,
        string $fileType = '',
        string $fileName = ''
    ): string {
        if ($factorUserId <= 0) {
            throw new \InvalidArgumentException('Inventory storage requires a positive factor_user_id.');
        }
        if ($entityId <= 0) {
            throw new \InvalidArgumentException('Inventory storage requires a positive linked entity id.');
        }

        $domain = $this->normalizeDomain($domain);
        $base = 'users/' . $factorUserId . '/' . self::MODULE . '/' . $domain . '/' . $entityId;

        $type = $this->safeSegment($fileType);
        if ($type !== '') {
            $base .= '/' . $type;
        }

        $name = $this->sanitizeFileName($fileName);
        if ($name !== '') {
            $base .= '/' . $name;
        }

        return $base;
    }

    /**
     * Directory key (no filename) for an upload target.
     */
    public function uploaderDirectoryKey(int $factorUserId, string $domain, int $entityId, string $fileType = ''): string
    {
        return $this->uploaderKey($factorUserId, $domain, $entityId, $fileType, '');
    }

    /**
     * Explicitly unavailable. Inventory must not use brand folders for physical files.
     *
     * @throws \LogicException always
     */
    public function brandKey(int $brandId, string $domain = '', string $subPath = ''): string
    {
        throw new \LogicException(
            'Inventory physical storage must not use brands/{brand_id}/inventory. '
            . 'Use users/{factor_user_id}/inventory via uploaderKey().'
        );
    }

    /**
     * Resolve absolute filesystem path for a storage key or legacy relative path.
     */
    public function absolutePath(string $storageKey): string
    {
        $key = $this->normalizeStorageKey($storageKey);
        if ($key === '') {
            return '';
        }
        return $this->root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $key);
    }

    /**
     * Ensure a subdirectory of the approved root exists and is writable.
     * Does not create the storage root. Pass $publicAsset only for images
     * that the product already renders from a /files URL, such as a logo.
     */
    public function ensureDirectory(string $storageKeyOrDir, bool $publicAsset = false): string
    {
        $key = $this->normalizeStorageKey($storageKeyOrDir);
        if ($key === '') {
            throw new \RuntimeException('Storage unavailable.');
        }
        $files = new \App\Services\Storage\FileStorageService();
        $deny = !$publicAsset && $files->shouldDenyDirectAccess($key);
        $absolute = $files->prepareKeyDirectory($this->root(), $key, $deny);
        if ($deny) {
            $this->ensureHtaccessDeny($absolute);
        }
        return $absolute;
    }

    public function ensureParentDirectory(string $storageKey): string
    {
        $key = $this->normalizeStorageKey($storageKey);
        $parent = str_replace('\\', '/', dirname($key));
        if ($parent === '.' || $parent === '') {
            throw new \RuntimeException('Invalid Inventory storage parent directory.');
        }
        return $this->ensureDirectory($parent);
    }

    /**
     * Store an uploaded file under the uploader-owned Inventory tree.
     *
     * @param object $uploadedFile CodeIgniter UploadedFile (or compatible)
     * @param int    $factorUserId  Server-resolved factor_user_id
     * @param string $domain
     * @param int    $entityId
     * @param string $fileType
     * @param string $storedName     Final safe filename
     * @return array{relative_path:string,absolute_path:string,stored_filename:string,original_filename:string,mime_type:string,file_size:int,uploaded_by_factor_user_id:int,linked_entity_type:string,linked_entity_id:int}
     */
    public function storeUploadedFile(
        $uploadedFile,
        int $factorUserId,
        string $domain,
        int $entityId,
        string $fileType,
        string $storedName
    ): array {
        $original = '';
        if (is_object($uploadedFile) && method_exists($uploadedFile, 'getClientName')) {
            $original = (string) $uploadedFile->getClientName();
        } elseif (is_object($uploadedFile) && method_exists($uploadedFile, 'getName')) {
            $original = (string) $uploadedFile->getName();
        }

        $mime = '';
        if (is_object($uploadedFile) && method_exists($uploadedFile, 'getClientMimeType')) {
            $mime = (string) $uploadedFile->getClientMimeType();
        }

        $size = 0;
        if (is_object($uploadedFile) && method_exists($uploadedFile, 'getSize')) {
            $size = (int) $uploadedFile->getSize();
        }

        $files = new \App\Services\Storage\FileStorageService();
        $extension = strtolower(pathinfo($storedName, PATHINFO_EXTENSION));
        if ($extension === '') {
            $extension = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        }
        $allowed = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'txt');
        $inspected = $files->inspectUpload($uploadedFile, $allowed, \App\Services\Storage\FileStorageService::MAX_BYTES);
        $extension = $inspected['extension'];
        $mime = $inspected['mime'];
        $size = $inspected['size'];
        if ($original === '') {
            $original = $inspected['original_name'];
        }

        $publicAsset = $fileType === 'logo';
        $relativeDir = $this->uploaderKey($factorUserId, $domain, $entityId, $fileType, '');
        $directory = $this->ensureDirectory($relativeDir, $publicAsset);
        $storedName = $files->uniqueStoredName($directory, $extension, $fileType !== '' ? $fileType : 'file');
        $absolute = $files->moveUpload($uploadedFile, $directory, $storedName);
        $relative = trim($relativeDir, '/') . '/' . $storedName;

        if ($size <= 0) {
            $size = (int) @filesize($absolute);
        }

        return array(
            'relative_path' => $relative,
            'absolute_path' => $absolute,
            'stored_filename' => basename($absolute),
            'original_filename' => $original,
            'mime_type' => $mime,
            'file_size' => $size,
            'uploaded_by_factor_user_id' => $factorUserId,
            'linked_entity_type' => $this->normalizeDomain($domain),
            'linked_entity_id' => $entityId,
        );
    }

    /**
     * Safe stored filename from original client name + optional label.
     */
    public function makeStoredFileName(string $originalName, string $label = 'file', string $extension = ''): string
    {
        $originalName = basename(str_replace('\\', '/', $originalName));
        if ($extension === '') {
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        }
        $extension = preg_replace('/[^a-z0-9]/', '', strtolower($extension));
        $label = preg_replace('/[^a-z0-9_\\-]+/i', '_', strtolower(trim($label)));
        if ($label === '' || $label === null) {
            $label = 'file';
        }
        $hash = substr(bin2hex(random_bytes(4)), 0, 8);
        $name = $label . '_' . date('YmdHis') . '_' . $hash;
        return $extension !== '' ? ($name . '.' . $extension) : $name;
    }

    /**
     * Resolve an existing file under the storage root (and legacy files/ prefix).
     * Returns absolute path or empty string. Does not authorize access.
     */
    public function resolveExistingFile(string $storageKeyOrLegacy): string
    {
        $raw = trim(str_replace('\\', '/', $storageKeyOrLegacy));
        $raw = ltrim($raw, '/');
        if ($raw === '' || strpos($raw, '..') !== false) {
            return '';
        }

        // Reject brand-owned Inventory paths — they are not a supported convention.
        if (preg_match('#(?:^|/)brands/\d+/inventory(?:/|$)#i', $raw)) {
            log_message('error', 'Rejected unsupported Inventory brand storage path: ' . $raw);
            return '';
        }

        $candidates = array();
        try {
            $key = $this->normalizeStorageKey($raw);
            if ($key !== '') {
                $candidates[] = $this->absolutePath($key);
            }
        } catch (\Throwable $e) {
            // continue
        }

        if (strpos($raw, 'files/') === 0) {
            if (!empty($_SERVER['DOCUMENT_ROOT'])) {
                $candidates[] = rtrim((string) $_SERVER['DOCUMENT_ROOT'], "\\/")
                    . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $raw);
            }
            if (defined('FCPATH')) {
                $candidates[] = rtrim((string) FCPATH, "\\/")
                    . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $raw);
            }
        }

        $rootReal = realpath($this->root());
        $docReal = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
        $fcReal = defined('FCPATH') ? realpath((string) FCPATH) : false;

        foreach ($candidates as $candidate) {
            if ($candidate === '' || !is_file($candidate)) {
                continue;
            }
            $real = realpath($candidate);
            if ($real === false) {
                continue;
            }
            $ok = false;
            foreach (array($rootReal, $docReal, $fcReal) as $allowedRoot) {
                if ($allowedRoot === false || $allowedRoot === '') {
                    continue;
                }
                $prefix = rtrim(str_replace('\\', '/', $allowedRoot), '/') . '/';
                if (strpos(str_replace('\\', '/', $real), $prefix) === 0) {
                    $ok = true;
                    break;
                }
            }
            if ($ok) {
                return $real;
            }
        }
        return '';
    }

    /**
     * Normalize keys to canonical form under storage root.
     * - files/users/... → users/...
     * - Rejects brands/{id}/inventory
     */
    public function normalizeStorageKey(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        $path = ltrim($path, '/');
        if ($path === '') {
            return '';
        }
        if (strpos($path, '..') !== false) {
            throw new \InvalidArgumentException('Invalid Inventory storage path.');
        }
        if (preg_match('#(?:^|/)brands/\d+/inventory(?:/|$)#i', $path)) {
            throw new \InvalidArgumentException(
                'Unsupported Inventory path brands/{brand_id}/inventory. Use users/{factor_user_id}/inventory.'
            );
        }
        if (strpos($path, 'files/') === 0) {
            $path = substr($path, strlen('files/'));
        }
        return $this->normalizeRelative($path);
    }

    /**
     * Allowed Inventory domain segments.
     *
     * @return string[]
     */
    public function allowedDomains(): array
    {
        return array(
            self::DOMAIN_ITEMS,
            self::DOMAIN_RECEIVING,
            self::DOMAIN_DISPATCH,
            self::DOMAIN_TRANSFERS,
            self::DOMAIN_RETURNS,
            self::DOMAIN_STOCK_ADJUSTMENTS,
            self::DOMAIN_AUDITS,
            self::DOMAIN_OTHER,
        );
    }

    protected function normalizeDomain(string $domain): string
    {
        $domain = $this->safeSegment($domain);
        if ($domain === '') {
            $domain = self::DOMAIN_OTHER;
        }
        $aliases = array(
            'item' => self::DOMAIN_ITEMS,
            'receipt' => self::DOMAIN_RECEIVING,
            'inbound' => self::DOMAIN_RECEIVING,
            'outbound' => self::DOMAIN_DISPATCH,
            'transfer' => self::DOMAIN_TRANSFERS,
            'return' => self::DOMAIN_RETURNS,
            'adjustment' => self::DOMAIN_STOCK_ADJUSTMENTS,
            'stock-adjustment' => self::DOMAIN_STOCK_ADJUSTMENTS,
            'stock_adjustments' => self::DOMAIN_STOCK_ADJUSTMENTS,
            'audit' => self::DOMAIN_AUDITS,
        );
        if (isset($aliases[$domain])) {
            $domain = $aliases[$domain];
        }
        if (!in_array($domain, $this->allowedDomains(), true)) {
            $domain = self::DOMAIN_OTHER;
        }
        return $domain;
    }

    protected function normalizeRelative(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        $path = trim($path, '/');
        if ($path === '' || $path === '.') {
            return '';
        }
        if (strpos($path, '..') !== false) {
            throw new \InvalidArgumentException('Invalid Inventory relative path.');
        }
        $parts = array();
        foreach (explode('/', $path) as $part) {
            $part = trim($part);
            if ($part === '' || $part === '.') {
                continue;
            }
            $parts[] = $part;
        }
        return implode('/', $parts);
    }

    protected function safeSegment(string $value): string
    {
        $value = strtolower(trim(str_replace('\\', '/', $value)));
        $value = preg_replace('/[^a-z0-9_\\-]+/', '-', $value);
        return trim((string) $value, '-');
    }

    protected function sanitizeFileName(string $name): string
    {
        $name = basename(str_replace('\\', '/', trim($name)));
        $name = preg_replace('/[^a-zA-Z0-9._\\-]+/', '_', $name);
        $name = trim((string) $name, '._');
        return $name;
    }

    /**
     * Inventory files are not public CDN assets. Deny direct Apache access under the tree.
     */
    protected function ensureHtaccessDeny(string $absoluteDir): void
    {
        $htaccess = rtrim($absoluteDir, "\\/") . DIRECTORY_SEPARATOR . '.htaccess';
        if (is_file($htaccess)) {
            return;
        }
        @file_put_contents($htaccess, "Require all denied\nDeny from all\n");
    }
}
