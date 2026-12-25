<?php

namespace App\Services\HRMS\RecruitmentV2;

use CodeIgniter\HTTP\Files\UploadedFile;

/** Private resume storage for Recruitment V2 public applications. */
class RecruitmentV2DocumentStorage
{
    public function storeResume($brandId, UploadedFile $file): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            throw new \InvalidArgumentException('Brand context is missing.');
        }
        if (!$file->isValid() || $file->hasMoved()) {
            throw new \InvalidArgumentException('Choose a valid resume file.');
        }
        $size = (int)$file->getSize();
        if ($size <= 0 || $size > (5 * 1024 * 1024)) {
            throw new \InvalidArgumentException('Resume must be 5 MB or smaller.');
        }
        $clientName = (string)$file->getClientName();
        $ext = strtolower((string)$file->getClientExtension());
        $mime = strtolower((string)$file->getClientMimeType());
        $allowedExt = array('pdf','doc','docx');
        $allowedMime = array(
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/octet-stream',
            'application/zip',
            'application/x-zip-compressed',
        );
        if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
            throw new \InvalidArgumentException('Resume must be a PDF, DOC or DOCX file.');
        }

        $storage = new \App\Services\HRMS\HRMSStorageService();
        $files = new \App\Services\Storage\FileStorageService();
        $checked = $files->inspectUpload($file, $allowedExt, 5 * 1024 * 1024);
        $ext = $checked['extension'];
        $mime = $checked['mime'];
        $size = $checked['size'];
        $keyDir = $storage->candidateKey($brandId, 'resumes/' . date('Y') . '/' . date('m'));
        try {
            $root = $storage->ensureDirectory($keyDir);
        } catch (\Throwable $e) {
            throw new \RuntimeException($this->storageMessage($e));
        }
        $name = $files->uniqueStoredName($root, $ext, 'resume');
        $absolute = $files->moveUpload($file, $root, $name);
        return array(
            'path' => $keyDir . '/' . $name,
            'original_name' => substr($clientName, 0, 255),
            'mime' => $mime,
            'size' => (int) filesize($absolute),
        );
    }

    public function resolveResume($brandId, string $relativePath): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') { throw new \InvalidArgumentException('Brand context is missing.'); }
        $relativePath = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($relativePath === '' || strpos($relativePath, '..') !== false || strpos($relativePath, "\0") !== false) {
            throw new \InvalidArgumentException('Resume file is not available.');
        }
        $legacyPrefix = 'uploads/hrms/recruitment-v2/brand-' . $brandId . '/candidate-resumes/';
        $currentPrefix = 'candidates/' . $brandId . '/hrms/recruitment/resumes/';
        $legacy = strpos($relativePath, $legacyPrefix) === 0;
        $current = strpos($relativePath, $currentPrefix) === 0 || strpos($relativePath, 'files/' . $currentPrefix) === 0;
        if (!$legacy && !$current) {
            throw new \InvalidArgumentException('Resume file is not available.');
        }
        if ($legacy) {
            $writeRoot = realpath((string)WRITEPATH);
            $absolute = realpath(rtrim((string)WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
            if (!$writeRoot || !$absolute || strpos($absolute, $writeRoot . DIRECTORY_SEPARATOR) !== 0 || !is_file($absolute)) {
                throw new \InvalidArgumentException('Resume file is not available.');
            }
        } else {
            $absolute = (new \App\Services\HRMS\HRMSStorageService())->resolveExistingFile($relativePath);
            if ($absolute === '' || !is_file($absolute)) {
                throw new \InvalidArgumentException('Resume file is not available.');
            }
        }
        $size = (int)filesize($absolute);
        if ($size <= 0 || $size > (5 * 1024 * 1024)) {
            throw new \InvalidArgumentException('Resume file is not available.');
        }
        return array('absolute_path' => $absolute, 'size' => $size);
    }

    public function remove(array $meta): void
    {
        $relative = trim((string)($meta['path'] ?? ''));
        if ($relative === '' || strpos($relative, '..') !== false) { return; }
        if (strpos($relative, 'uploads/hrms/recruitment-v2/') === 0) {
            $root = realpath((string)WRITEPATH);
            $path = realpath(rtrim((string)WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));
            if ($root && $path && strpos($path, $root . DIRECTORY_SEPARATOR) === 0 && is_file($path)) {
                @unlink($path);
            }
            return;
        }
        $path = (new \App\Services\HRMS\HRMSStorageService())->resolveExistingFile($relative);
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
    }

    protected function storageMessage(\Throwable $e): string
    {
        $message = $e->getMessage();
        if (strpos($message, 'Directory not writable') !== false) {
            return 'Directory not writable.';
        }
        if (strpos($message, 'Storage unavailable') !== false) {
            return 'Storage unavailable.';
        }
        if (strpos($message, 'Invalid file type') !== false) {
            return 'Invalid file type.';
        }
        return 'Unable to prepare Recruitment resume storage.';
    }
}
