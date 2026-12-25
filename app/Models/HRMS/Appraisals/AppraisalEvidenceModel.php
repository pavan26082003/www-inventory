<?php

namespace App\Models\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalReviewModel;

/**
 * Employee appraisal evidence domain model.
 *
 * Owns self-review evidence upload validation, storage, and per-question
 * evidence retrieval. Read-only evidence helpers shared by Team/Finalize stay
 * in the legacy shared layer until those domains are extracted.
 *
 * PHP 7.4 compatible.
 */
class AppraisalEvidenceModel extends AppraisalReviewModel
{

    public function uploadSelfReviewEvidenceFile($brandId, int $viewerUserId, array $payload, $uploadedFile, array $meta = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        $assignmentId = (int) ($payload['assignment_id'] ?? 0);
        $questionId = (int) ($payload['question_id'] ?? 0);

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $viewerUserId <= 0 || $assignmentId <= 0 || $questionId <= 0) {
            throw new \RuntimeException('Invalid appraisal evidence upload request.');
        }
        if (!$this->hasTable($this->tables['evidence_files'])) {
            throw new \RuntimeException('Appraisal evidence table is not installed yet. Run the Ticket 2 SQL patch first.');
        }
        if (!$this->hasUploadedEvidenceFile($uploadedFile)) {
            throw new \RuntimeException('Choose a valid evidence file before uploading.');
        }

        $detail = $this->getSelfReviewDetail($brandId, $viewerUserId, $assignmentId);
        if (!$detail) {
            throw new \RuntimeException('Self-review assignment was not found.');
        }
        if (!$this->selfReviewCanEdit((string) ($detail['status'] ?? ''))) {
            throw new \RuntimeException('This self review is locked and evidence cannot be uploaded now.');
        }

        $validQuestionIds = $this->selfReviewQuestionIds($brandId, (int) ($detail['template_id'] ?? 0));
        if (empty($validQuestionIds[$questionId])) {
            throw new \RuntimeException('This evidence question is not available in the selected self-review form.');
        }

        $factorUserId = $this->factorUserIdForHrmsUser($brandId, $viewerUserId);
        if ($factorUserId <= 0) {
            throw new \RuntimeException('This employee is not linked to an eFactor user, so appraisal evidence cannot be stored safely.');
        }

        $file = $this->storeSelfReviewEvidenceFile($factorUserId, $assignmentId, $questionId, $uploadedFile);
        $now = date('Y-m-d H:i:s');
        $reviewId = (int) ($detail['review']['id'] ?? 0);
        $row = array(
            'brand_id' => $brandId,
            'cycle_id' => (int) ($detail['cycle_id'] ?? 0),
            'assignment_id' => $assignmentId,
            'review_id' => $reviewId > 0 ? $reviewId : null,
            'employee_user_id' => $viewerUserId,
            'factor_user_id' => $factorUserId,
            'question_id' => $questionId,
            'file_uuid' => $file['file_uuid'],
            'original_name' => $file['original_name'],
            'stored_name' => $file['stored_name'],
            'file_path' => $file['file_path'],
            'file_url' => $file['file_url'],
            'mime_type' => $file['mime_type'],
            'extension' => $file['extension'],
            'size_bytes' => $file['size_bytes'],
            'file_hash' => $file['file_hash'],
            'storage_driver' => 'local',
            'uploaded_by_user_id' => $viewerUserId,
            'uploaded_at' => $now,
            'status' => 'active',
            'deleted' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $fileId = (int) $this->dbInsertRow($this->tables['evidence_files'], $row);
        $row['id'] = $fileId;

        $saved = $this->getSelfReviewDetail($brandId, $viewerUserId, $assignmentId);
        $this->writeAppraisalAudit(
            $brandId,
            $viewerUserId,
            'appraisal_self_review.evidence_uploaded',
            array('assignment_id' => $assignmentId, 'question_id' => $questionId),
            array('file_id' => $fileId, 'file_name' => $file['original_name'], 'file_path' => $file['file_path']),
            $meta
        );

        return array(
            'file' => $this->formatEvidenceFileRow($row),
            'files' => $this->evidenceFilesForQuestion($brandId, $assignmentId, $questionId),
            'selected_assignment' => $saved ?: array(),
        );
    }


    private function evidenceFilesForQuestion($brandId, int $assignmentId, int $questionId): array
    {
        if (!$this->hasTable($this->tables['evidence_files'])) {
            return array();
        }

        try {
            $rows = $this->fetchAll(
                "SELECT * FROM {$this->tables['evidence_files']} WHERE brand_id = ? AND assignment_id = ? AND question_id = ? AND status = 'active' AND deleted = 0 ORDER BY uploaded_at DESC, id DESC",
                array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $assignmentId, (int) $questionId)
            );
        } catch (Throwable $e) {
            return array();
        }

        $files = array();
        foreach ($rows as $row) {
            $files[] = $this->formatEvidenceFileRow($row);
        }
        return $files;
    }


    private function hasUploadedEvidenceFile($uploadedFile): bool
    {
        if (!is_object($uploadedFile)) {
            return false;
        }
        if (method_exists($uploadedFile, 'isValid') && !$uploadedFile->isValid()) {
            return false;
        }
        if (method_exists($uploadedFile, 'hasMoved') && $uploadedFile->hasMoved()) {
            return false;
        }
        return true;
    }


    private function storeSelfReviewEvidenceFile(int $factorUserId, int $assignmentId, int $questionId, $uploadedFile): array
    {
        $extension = strtolower((string) (method_exists($uploadedFile, 'getClientExtension') ? $uploadedFile->getClientExtension() : ''));
        if ($extension === '') {
            $clientName = method_exists($uploadedFile, 'getClientName') ? (string) $uploadedFile->getClientName() : '';
            $extension = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));
        }
        $extension = preg_replace('/[^a-z0-9]/', '', (string) $extension);

        $allowedExtensions = array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt');
        if (!in_array($extension, $allowedExtensions, true)) {
            throw new \RuntimeException('Only PDF, image, Word, Excel, CSV, and TXT evidence files are allowed.');
        }

        $sizeBytes = method_exists($uploadedFile, 'getSize') ? (int) $uploadedFile->getSize() : 0;
        if ($sizeBytes <= 0) {
            throw new \RuntimeException('The selected evidence file is empty.');
        }
        if ($sizeBytes > 15 * 1024 * 1024) {
            throw new \RuntimeException('Evidence file must be 15 MB or smaller.');
        }

        $fileUuid = $this->appraisalUuid();
        $safePrefix = 'evidence_q' . (int) $questionId;
        $storedName = $safePrefix . '_' . date('YmdHis') . '_' . substr(str_replace('-', '', $fileUuid), 0, 12) . '.' . $extension;
        $originalName = method_exists($uploadedFile, 'getClientName') ? (string) $uploadedFile->getClientName() : $storedName;
        $mimeType = method_exists($uploadedFile, 'getClientMimeType') ? (string) $uploadedFile->getClientMimeType() : '';

        $storage = new \App\Services\HRMS\HRMSStorageService();
        $storageKeyDir = $storage->employeeKey(
            (int) $factorUserId,
            \App\Services\HRMS\HRMSStorageService::CAT_APPRAISALS,
            'evidence/' . (int) $assignmentId . '/' . (int) $questionId
        );
        try {
            $targetDir = $storage->ensureDirectory($storageKeyDir);
        } catch (Throwable $e) {
            throw new \RuntimeException($e->getMessage());
        }

        try {
            $uploadedFile->move($targetDir, $storedName, true);
        } catch (Throwable $e) {
            throw new \RuntimeException('Unable to move appraisal evidence file: ' . $e->getMessage());
        }

        $storedPath = rtrim($targetDir, "\\/") . DIRECTORY_SEPARATOR . $storedName;
        $relativePath = str_replace('\\', '/', $storage->publicUrlPath($storageKeyDir . '/' . $storedName));
        $hash = is_file($storedPath) ? hash_file('sha256', $storedPath) : null;

        return array(
            'file_uuid' => $fileUuid,
            'original_name' => $originalName,
            'stored_name' => $storedName,
            'file_path' => $relativePath,
            'file_url' => $relativePath,
            'mime_type' => $mimeType,
            'extension' => $extension,
            'size_bytes' => $sizeBytes,
            'file_hash' => $hash,
        );
    }


    private function factorUserIdForHrmsUser($brandId, int $hrmsUserId): int
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $hrmsUserId <= 0 || !$this->hasTable($this->tables['users'])) {
            return 0;
        }

        try {
            $row = $this->fetchOne(
                "SELECT factor_user_id FROM {$this->tables['users']} WHERE brand_id = ? AND id = ? LIMIT 1",
                array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $hrmsUserId)
            );
        } catch (Throwable $e) {
            return 0;
        }

        return (int) ($row['factor_user_id'] ?? 0);
    }


    private function appraisalUuid(): string
    {
        try {
            $bytes = random_bytes(16);
            $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
            $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
        } catch (Throwable $e) {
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
