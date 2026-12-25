<?php

namespace App\Services\HRMS\HrCases;

use App\Models\HRMS\HRMSBaseModel;

/**
 * Secure local storage for Employee Relations evidence attachments.
 *
 * Files are stored under HRMSStorageService brand case paths and streamed only
 * through the governed HR Case API after case-scope and permission checks.
 * Legacy WRITEPATH hr_cases/evidence/... paths remain readable.
 *
 * PHP 7.4 compatible.
 */
class HrCaseEvidenceStorageService extends HRMSBaseModel
{
    private const OWNER_TYPE = 'hr_case';
    private const DOCUMENT_TYPE = 'employee_relations_evidence';
    private const RELATIVE_PREFIX = 'hr_cases/evidence/';

    /** @param object $uploadedFile CodeIgniter UploadedFile */
    public function storeUploadedFile($uploadedFile, $brandId, int $caseId, int $actorUserId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $caseId <= 0) {
            throw new \InvalidArgumentException('The Employee Relations evidence target is invalid.');
        }
        if (!$this->tableExists('hrms_documents')) {
            throw new \RuntimeException('Secure HRMS document registry is not available.');
        }
        if (!is_object($uploadedFile)
            || !method_exists($uploadedFile, 'isValid')
            || !$uploadedFile->isValid()
            || (method_exists($uploadedFile, 'hasMoved') && $uploadedFile->hasMoved())) {
            throw new \InvalidArgumentException('Choose a valid evidence file.');
        }

        $case = $this->fetchOne(
            'SELECT id,status FROM hrms_hr_cases WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($case)) {
            throw new \InvalidArgumentException('HR Case was not found.');
        }
        if (in_array((string) ($case['status'] ?? ''), array('closed', 'cancelled'), true)) {
            throw new \LogicException('Closed or cancelled cases cannot accept evidence uploads.');
        }

        $originalName = method_exists($uploadedFile, 'getClientName')
            ? (string) $uploadedFile->getClientName()
            : 'evidence.bin';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $extension = preg_replace('/[^a-z0-9]/', '', $extension);
        $allowedExtensions = array(
            'pdf', 'jpg', 'jpeg', 'png', 'webp',
            'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'eml',
            'mp3', 'm4a', 'wav', 'mp4', 'webm'
        );
        if (!in_array($extension, $allowedExtensions, true)) {
            throw new \InvalidArgumentException('Unsupported evidence file type. Use PDF, image, Office, CSV/TXT, email, audio, or MP4/WebM files.');
        }

        $sizeBytes = method_exists($uploadedFile, 'getSize') ? (int) $uploadedFile->getSize() : 0;
        if ($sizeBytes <= 0) {
            throw new \InvalidArgumentException('The selected evidence file is empty.');
        }
        if ($sizeBytes > 25 * 1024 * 1024) {
            throw new \InvalidArgumentException('Evidence file must be 25 MB or smaller.');
        }

        $mimeType = '';
        if (method_exists($uploadedFile, 'getMimeType')) {
            $mimeType = strtolower(trim((string) $uploadedFile->getMimeType()));
        }
        if ($mimeType === '' && method_exists($uploadedFile, 'getClientMimeType')) {
            $mimeType = strtolower(trim((string) $uploadedFile->getClientMimeType()));
        }
        if (!$this->allowedMime($mimeType, $extension)) {
            throw new \InvalidArgumentException('The uploaded evidence file content type is not allowed.');
        }

        $uuid = $this->uuid();
        $storage = new \App\Services\HRMS\HRMSStorageService();
        $storageKeyDir = $storage->caseEvidenceKey($brandId, $caseId, $uuid);
        try {
            $targetDir = $storage->ensureDirectory($storageKeyDir);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Secure Employee Relations evidence storage is unavailable.');
        }

        $storedName = 'evidence_' . date('YmdHis') . '_' . substr(str_replace('-', '', $this->uuid()), 0, 12) . '.' . $extension;
        try {
            $uploadedFile->move($targetDir, $storedName, false);
        } catch (\Throwable $e) {
            log_message('error', 'Employee Relations evidence storage failed: ' . $e->getMessage());
            throw new \RuntimeException('Unable to store the evidence file securely.');
        }

        $relativePath = str_replace('\\', '/', $storageKeyDir . '/' . $storedName);
        $absolutePath = $this->resolveRelativeFile($relativePath);
        if ($absolutePath === '' || !is_file($absolutePath)) {
            @unlink($targetDir . DIRECTORY_SEPARATOR . $storedName);
            throw new \RuntimeException('Unable to verify the stored evidence file.');
        }
        $hash = hash_file('sha256', $absolutePath);
        if (!is_string($hash) || $hash === '') {
            @unlink($absolutePath);
            throw new \RuntimeException('Unable to verify the evidence file checksum.');
        }

        $documentId = $this->insertRow('hrms_documents', array(
            'brand_id' => $brandId,
            'owner_type' => self::OWNER_TYPE,
            'owner_id' => $caseId,
            'document_type' => self::DOCUMENT_TYPE,
            'file_name' => basename(str_replace('\\', '/', $originalName)),
            'file_path' => $relativePath,
            'mime_type' => $mimeType !== '' ? $mimeType : null,
            'size_bytes' => $sizeBytes,
            'status' => 'active',
            'uploaded_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($documentId <= 0) {
            @unlink($absolutePath);
            throw new \RuntimeException('Unable to register the evidence document.');
        }

        return array(
            'document_id' => $documentId,
            'reference_code' => 'HRMS-DOC:' . $documentId,
            'content_hash' => $hash,
            'file_name' => basename(str_replace('\\', '/', $originalName)),
            'mime_type' => $mimeType,
            'size_bytes' => $sizeBytes,
            'storage_driver' => 'secure_local',
        );
    }

    public function discardStoredDocument($brandId, int $caseId, int $documentId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $caseId <= 0 || $documentId <= 0) {
            return;
        }
        try {
            $row = $this->fetchOne(
                "SELECT id,file_path FROM hrms_documents
                 WHERE id=? AND brand_id=? AND owner_type=? AND owner_id=? AND document_type=? LIMIT 1",
                array($documentId, $brandId, self::OWNER_TYPE, $caseId, self::DOCUMENT_TYPE)
            );
            if (empty($row)) {
                return;
            }
            $absolutePath = $this->resolveRelativeFile((string) ($row['file_path'] ?? ''));
            $this->updateRows('hrms_documents', array('status' => 'deleted', 'updated_at' => $this->now()), array('id' => $documentId, 'brand_id' => $brandId));
            if ($absolutePath !== '' && is_file($absolutePath)) {
                @unlink($absolutePath);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Unable to clean up Employee Relations evidence document ' . $documentId . ': ' . $e->getMessage());
        }
    }

    public function getEvidenceFile($brandId, int $evidenceId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $evidenceId <= 0) {
            throw new \InvalidArgumentException('Evidence file was not found.');
        }
        $row = $this->fetchOne(
            "SELECT e.id AS evidence_id,e.case_id,e.document_id,e.reference_code,e.confidentiality,
                    d.file_name,d.file_path,d.mime_type,d.size_bytes
             FROM hrms_hr_case_evidence e
             INNER JOIN hrms_documents d
               ON d.id=e.document_id AND d.brand_id=e.brand_id
              AND d.owner_type=? AND d.owner_id=e.case_id AND d.document_type=? AND d.status='active'
             WHERE e.brand_id=? AND e.id=? AND e.status='active'
               AND e.reference_code=CONCAT('HRMS-DOC:',d.id)
             LIMIT 1",
            array(self::OWNER_TYPE, self::DOCUMENT_TYPE, $brandId, $evidenceId)
        );
        if (empty($row)) {
            throw new \InvalidArgumentException('Evidence attachment was not found.');
        }
        $absolutePath = $this->resolveRelativeFile((string) ($row['file_path'] ?? ''));
        if ($absolutePath === '' || !is_file($absolutePath)) {
            throw new \InvalidArgumentException('Evidence attachment was not found.');
        }
        $row['absolute_path'] = $absolutePath;
        return $row;
    }


    private function tableExists(string $table): bool
    {
        $safe = $this->db->real_escape_string($table);
        $result = $this->db->query("SHOW TABLES LIKE '{$safe}'");
        $exists = $result && $result->num_rows > 0;
        if ($result) {
            $result->free();
        }
        return $exists;
    }

    private function allowedMime(string $mimeType, string $extension): bool
    {
        if ($mimeType === '') {
            return false;
        }
        $allowed = array(
            'application/pdf',
            'image/jpeg', 'image/png', 'image/webp',
            'text/plain', 'text/csv', 'message/rfc822',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/wav', 'audio/x-wav',
            'video/mp4', 'video/webm',
            // Office formats may be reported as ZIP/octet-stream by some PHP stacks.
            'application/zip', 'application/octet-stream'
        );
        if (!in_array($mimeType, $allowed, true)) {
            return false;
        }
        if (in_array($mimeType, array('application/zip', 'application/octet-stream'), true)) {
            return in_array($extension, array('docx', 'xlsx', 'eml'), true);
        }
        return true;
    }

    private function resolveRelativeFile(string $relativePath): string
    {
        $path = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($path === '' || strpos($path, '..') !== false) {
            return '';
        }
        $allowed = (
            strpos($path, 'brands/') === 0
            || strpos($path, self::RELATIVE_PREFIX) === 0
            || strpos($path, 'private/' . self::RELATIVE_PREFIX) === 0
        );
        if (!$allowed) {
            return '';
        }
        $storage = new \App\Services\HRMS\HRMSStorageService();
        return $storage->resolveExistingFile($path);
    }

    private function secureRoot(): string
    {
        return (new \App\Services\HRMS\HRMSStorageService())->root();
    }

    private function uuid(): string
    {
        try {
            $bytes = random_bytes(16);
            $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
            $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
        } catch (\Throwable $e) {
            return sprintf(
                '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            );
        }
    }
}
