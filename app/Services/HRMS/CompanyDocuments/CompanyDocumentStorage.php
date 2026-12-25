<?php

namespace App\Services\HRMS\CompanyDocuments;

use App\Services\HRMS\HRMSStorageService;

/**
 * Brand-scoped company policy document storage (stream-only, PHP-shielded).
 *
 * Layout: files/hrms/company-documents/{brandId}/{documentId}/{versionId}/{uuid}/{file}.php
 *
 * PHP 7.4 compatible.
 */
class CompanyDocumentStorage
{
    /** @var HRMSStorageService */
    protected $storage;

    public function __construct(?HRMSStorageService $storage = null)
    {
        $this->storage = $storage ?: HRMSStorageService::webFiles();
    }

    /**
     * @param object $uploadedFile CodeIgniter UploadedFile
     */
    public function storeVersionFile($uploadedFile, $brandId, int $documentId, int $versionId): array
    {
        if (!$uploadedFile || !is_object($uploadedFile) || !method_exists($uploadedFile, 'isValid') || !$uploadedFile->isValid()) {
            return array('success' => false, 'message' => 'Select a valid document file.');
        }
        if (method_exists($uploadedFile, 'hasMoved') && $uploadedFile->hasMoved()) {
            return array('success' => false, 'message' => 'The uploaded file was already processed.');
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $documentId <= 0 || $versionId <= 0) {
            return array('success' => false, 'message' => 'Invalid company document upload target.');
        }

        $originalName = method_exists($uploadedFile, 'getClientName') ? (string) $uploadedFile->getClientName() : 'document.bin';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension === '' && method_exists($uploadedFile, 'getExtension')) {
            $extension = strtolower((string) $uploadedFile->getExtension());
        }
        $allowedExtensions = array('pdf', 'doc', 'docx');
        if ($extension === '' || !in_array($extension, $allowedExtensions, true)) {
            return array('success' => false, 'message' => 'Unsupported document type. Use PDF or Word files.');
        }

        $size = method_exists($uploadedFile, 'getSize') ? (int) $uploadedFile->getSize() : 0;
        if ($size <= 0 || $size > 15 * 1024 * 1024) {
            return array('success' => false, 'message' => 'Document must be between 1 byte and 15 MB.');
        }

        $mime = method_exists($uploadedFile, 'getMimeType') ? strtolower((string) $uploadedFile->getMimeType()) : '';
        if ($mime === '' && method_exists($uploadedFile, 'getClientMimeType')) {
            $mime = strtolower((string) $uploadedFile->getClientMimeType());
        }
        $allowedMimes = array(
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream',
        );
        if ($mime === '' || !in_array($mime, $allowedMimes, true)) {
            return array('success' => false, 'message' => 'The uploaded file content type is not allowed.');
        }

        $documentUuid = $this->uuid();
        try {
            $storageKeyDir = $this->storage->companyDocumentKey($brandId, $documentId, $versionId, $documentUuid);
        } catch (\InvalidArgumentException $e) {
            return array('success' => false, 'message' => 'Invalid company document upload target.');
        }

        try {
            $targetDir = $this->storage->ensureDirectory($storageKeyDir);
        } catch (\Throwable $e) {
            // log_message() is switched off on most installs, so also write to the PHP error log.
            $reason = $e->getMessage();
            $detail = 'Company document storage prepare failed: ' . $reason . ' (root=' . $this->storage->root() . ', key=' . $storageKeyDir . ')';
            log_message('error', $detail);
            error_log('[HRMS] ' . $detail);
            return array('success' => false, 'message' => $this->storageFailureMessage($reason));
        }

        $storedName = 'policy_' . date('YmdHis') . '_' . substr(str_replace('-', '', $this->uuid()), 0, 12) . '.' . $extension . '.php';
        try {
            $uploadedFile->move($targetDir, $storedName, false);
        } catch (\Throwable $e) {
            log_message('error', 'Company document storage move failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to store the document securely.');
        }

        $storedAbsolute = rtrim($targetDir, "\\/") . DIRECTORY_SEPARATOR . $storedName;
        if (!$this->storage->shieldStoredFile($storedAbsolute)) {
            @unlink($storedAbsolute);
            return array('success' => false, 'message' => 'Unable to store the document securely.');
        }

        $storageKey = str_replace('\\', '/', $storageKeyDir . '/' . $storedName);
        $absolutePath = $this->resolveExistingFile($storageKey);
        if ($absolutePath === '' || !is_file($absolutePath)) {
            return array('success' => false, 'message' => 'Unable to verify the stored document.');
        }

        return array(
            'success' => true,
            'storage_key' => $storageKey,
            'stored_filename' => $storedName,
            'original_filename' => basename(str_replace('\\', '/', $originalName)),
            'mime_type' => $mime,
            'file_size' => $size,
            'file_hash' => hash('sha256', $this->storage->readAuthorizedBytes($absolutePath)),
            'document_uuid' => $documentUuid,
        );
    }

    public function resolveExistingFile(string $storageKey, $brandId = ''): string
    {
        $path = ltrim(str_replace('\\', '/', trim($storageKey)), '/');
        if ($path === '' || strpos($path, '..') !== false) {
            return '';
        }

        $canonical = 'hrms/company-documents/';
        if (strpos($path, $canonical) !== 0 && strpos($path, 'files/' . $canonical) !== 0) {
            return '';
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brandId !== '' && preg_match('#hrms/company-documents/([A-Za-z][A-Za-z0-9_-]{3,59})/#', $path, $m) === 1) {
            if ($m[1] !== $brandId) {
                return '';
            }
        }

        return $this->storage->resolveExistingFile($path);
    }

    public function readAuthorizedBytes(string $absolutePath): string
    {
        return $this->storage->readAuthorizedBytes($absolutePath);
    }

    public function deleteVersionFile(string $storageKey, $brandId = ''): bool
    {
        $absolute = $this->resolveExistingFile($storageKey, $brandId);
        if ($absolute === '' || !@unlink($absolute)) {
            return false;
        }
        $dir = dirname($absolute);
        if (is_dir($dir)) {
            $remaining = @scandir($dir);
            if (is_array($remaining) && count($remaining) <= 2) {
                @unlink($dir . DIRECTORY_SEPARATOR . '.htaccess');
                @rmdir($dir);
            }
        }
        return true;
    }

    /**
     * Remove a version file and the now-empty upload folders above it
     * (uuid folder, version folder, document folder).
     */
    public function purgeVersionFile(string $storageKey, $brandId = ''): bool
    {
        $absolute = $this->resolveExistingFile($storageKey, $brandId);
        if ($absolute === '') {
            return false;
        }
        $removed = !is_file($absolute) || @unlink($absolute);
        $dir = dirname($absolute);
        for ($i = 0; $i < 3; $i++) {
            if (!is_dir($dir) || strpos(str_replace('\\', '/', $dir), '/hrms/company-documents/') === false) {
                break;
            }
            $items = @scandir($dir);
            if (!is_array($items)) {
                break;
            }
            $left = array_diff($items, array('.', '..', '.htaccess'));
            if ($left) {
                break;
            }
            @unlink($dir . DIRECTORY_SEPARATOR . '.htaccess');
            if (!@rmdir($dir)) {
                break;
            }
            $dir = dirname($dir);
        }
        return $removed;
    }

    private function storageFailureMessage(string $reason): string
    {
        if (stripos($reason, 'not writable') !== false) {
            return 'Document storage is not writable. Ask your administrator to give the web server write access to files/hrms/company-documents.';
        }
        if (stripos($reason, 'unavailable') !== false) {
            return 'Document storage folder was not found or is outside the approved storage root. Ask your administrator to check the files folder.';
        }
        return 'Unable to prepare document storage.';
    }

    private function uuid(): string
    {
        try {
            return strtolower((string) \Ramsey\Uuid\Uuid::uuid4());
        } catch (\Throwable $e) {
            return sprintf(
                '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0xffff)
            );
        }
    }
}