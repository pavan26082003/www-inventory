<?php

namespace App\Services\HRMS\CompanyDocuments;

use App\Models\HRMS\CompanyDocuments\CompanyDocumentModel;

/**
 * Company Documents orchestration.
 * PHP 7.4 compatible.
 */
class CompanyDocumentService
{
    /** @var CompanyDocumentModel */
    protected $model;

    /** @var CompanyDocumentStorage */
    protected $storage;

    public function __construct(?CompanyDocumentModel $model = null, ?CompanyDocumentStorage $storage = null)
    {
        $this->model = $model ?: new CompanyDocumentModel();
        $this->storage = $storage ?: new CompanyDocumentStorage();
    }

    private function write($brandId, callable $operation): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->model->acquireDocumentWriteLock($brandId)) {
            return array('success' => false, 'message' => 'Documents are busy. Please retry shortly.');
        }
        $started = false;
        $committed = false;
        $commitAttempted = false;
        $newFiles = array();
        try {
            if (!$this->model->beginTransaction()) {
                throw new \RuntimeException('Unable to begin document transaction.');
            }
            $started = true;
            $result = $operation($newFiles);
            if (empty($result['success'])) {
                return $result;
            }
            $this->model->assertDocumentWriteSucceeded();
            $commitAttempted = true;
            if (!$this->model->commitTransaction()) {
                throw new \RuntimeException('Unable to commit document transaction.');
            }
            $committed = true;
            return $result;
        } finally {
            try {
                if ($started && !$committed) {
                    $rolledBack = $this->model->rollbackTransaction();
                    // Only discard newly uploaded files after a confirmed rollback.
                    if ($rolledBack && !$commitAttempted) {
                        foreach ($newFiles as $key) {
                            $this->storage->deleteVersionFile($key, $brandId);
                        }
                    }
                }
            } finally {
                $this->model->releaseDocumentWriteLock($brandId);
            }
        }
    }

    private function uploadHash($file): string
    {
        if (!$file || !$file->isValid() || $file->hasMoved() || $file->getSize() <= 0 || $file->getSize() > 15 * 1024 * 1024) {
            return '';
        }
        $hash = hash_file('sha256', $file->getTempName());
        return is_string($hash) ? $hash : '';
    }

    private function attachFile($brandId, int $documentId, int $versionId, int $actorId, $file, array &$newFiles): array
    {
        $stored = $this->storage->storeVersionFile($file, $brandId, $documentId, $versionId);
        if (empty($stored['success'])) {
            return $stored;
        }
        $newFiles[] = $stored['storage_key'];
        return $this->model->updateVersionDraftFile($brandId, $versionId, $stored, $actorId);
    }

    public function createDraftWithFile($brandId, array $data, int $actorId, $uploadedFile): array
    {
        $hash = $this->uploadHash($uploadedFile);
        if ($hash === '') {
            return array('success' => false, 'message' => 'Select a valid PDF or Word file (up to 15 MB).');
        }
        return $this->write($brandId, function (array &$newFiles) use ($brandId, $data, $actorId, $uploadedFile, $hash) {
            $duplicate = $this->model->findMatchingDocument($brandId, $data, $hash);
            if ($duplicate !== null) {
                return array('success' => true, 'duplicate' => true,
                    'message' => 'This document and version already exist. No new copy was created. Edit the existing draft if needed.',
                    'document' => $this->model->getDocument($brandId, (int) $duplicate['document_id']),
                    'version_id' => (int) $duplicate['version_id']);
            }
            $created = $this->model->createDocument($brandId, $data, $actorId);
            if (empty($created['success'])) return $created;
            $documentId = (int) $created['document_id'];
            $versionData = $data;
            $versionData['version_label'] = trim((string) ($data['version_label'] ?? '1.0')) ?: '1.0';
            $version = $this->model->createVersion($brandId, $documentId, $versionData, $actorId);
            if (empty($version['success'])) return $version;
            $versionId = (int) $version['version_id'];
            $attached = $this->attachFile($brandId, $documentId, $versionId, $actorId, $uploadedFile, $newFiles);
            if (empty($attached['success'])) return $attached;
            return array('success' => true, 'message' => 'Draft created.',
                'document' => $this->model->getDocument($brandId, $documentId), 'version_id' => $versionId);
        });
    }

    public function updateDraft($brandId, int $documentId, array $data, int $actorId, $uploadedFile = null, int $versionId = 0): array
    {
        $result = $this->updateDraftLocked($brandId, $documentId, $data, $actorId, $uploadedFile, $versionId);
        // The replaced draft file is no longer referenced once the update has committed.
        if (!empty($result['success']) && !empty($result['replaced_key'])) {
            $this->storage->purgeVersionFile((string) $result['replaced_key'], $brandId);
        }
        unset($result['replaced_key']);
        return $result;
    }

    private function updateDraftLocked($brandId, int $documentId, array $data, int $actorId, $uploadedFile, int $versionId): array
    {
        return $this->write($brandId, function (array &$newFiles) use ($brandId, $documentId, $data, $actorId, $uploadedFile, $versionId) {
            $document = $this->model->getDocument($brandId, $documentId);
            if ($document === null || (string) $document['status'] !== 'draft') {
                return array('success' => false, 'message' => 'Only draft documents can be edited.');
            }
            $versionId = $versionId > 0 ? $versionId : (int) $document['current_version_id'];
            $version = $this->model->getVersion($brandId, $versionId);
            if ($version === null || (int) $version['document_id'] !== $documentId || $version['status'] !== 'draft') {
                return array('success' => false, 'message' => 'The selected draft version does not belong to this document.');
            }
            $updated = $this->model->updateDraftDocument($brandId, $documentId, $data, $actorId);
            if (empty($updated['success'])) return $updated;
            $meta = $this->model->updateVersionDraftMetadata($brandId, $versionId, $data);
            if (empty($meta['success'])) return $meta;
            // CI UploadedFile can be an object even when the input was left blank.
            $replacedKey = '';
            if ($uploadedFile && (int) $uploadedFile->getError() !== UPLOAD_ERR_NO_FILE) {
                $replacedKey = trim((string) ($version['storage_key'] ?? ''));
                $attached = $this->attachFile($brandId, $documentId, $versionId, $actorId, $uploadedFile, $newFiles);
                if (empty($attached['success'])) return $attached;
            }
            return array('success' => true, 'message' => 'Draft updated.', 'document' => $this->model->getDocument($brandId, $documentId), 'replaced_key' => $replacedKey);
        });
    }

    public function publishVersion($brandId, int $documentId, int $versionId, int $actorId): array
    {
        return $this->write($brandId, function (array &$newFiles) use ($brandId, $documentId, $versionId, $actorId) {
            return $this->publishVersionLocked($brandId, $documentId, $versionId, $actorId);
        });
    }

    private function publishVersionLocked($brandId, int $documentId, int $versionId, int $actorId): array
    {
        $result = $this->model->markPublished($brandId, $documentId, $versionId, $actorId);
        if (empty($result['success'])) {
            return $result;
        }

        $document = is_array($result['document'] ?? null) ? $result['document'] : $this->model->getDocument($brandId, $documentId);
        $version = is_array($result['version'] ?? null) ? $result['version'] : $this->model->getVersion($brandId, $versionId);
        if ($document === null || $version === null) {
            return array('success' => false, 'message' => 'Unable to load published version.');
        }

        $isUpdate = !empty($result['is_update']);
        $eventKey = 'published_v' . $versionId;
        $eligible = $this->model->eligibleEmployeeIds($brandId, $document);
        $recipientCount = count($eligible);

        $this->model->recordPublishEvent(
            $brandId,
            $documentId,
            $versionId,
            $eventKey,
            $actorId,
            $recipientCount,
            array('is_update' => $isUpdate ? 1 : 0)
        );

        if (empty($result['already_published'])) {
            $title = $isUpdate ? 'Company Policy Updated' : 'Company Policy Published';
            $label = (string) ($version['version_label'] ?? '');
            $docTitle = (string) ($document['title'] ?? 'Company document');
            $message = $isUpdate
                ? ($docTitle . ' has been updated to Version ' . $label . '. Please review the latest changes.')
                : ($docTitle . ' Version ' . $label . ' is now available.');

            $actionUrl = 'employee-details?tab=company-docs&document_id=' . $documentId . '&version_id=' . $versionId;
            $rows = array();
            foreach ($eligible as $recipientId) {
                $rows[] = array(
                    'recipient_user_id' => $recipientId,
                    'title' => $title,
                    'message' => $message,
                    'action_url' => $actionUrl,
                );
            }
            $this->model->insertNotificationsBatch($brandId, $documentId, $versionId, $rows);
        }

        return array(
            'success' => true,
            'message' => !empty($result['already_published']) ? 'Version is already published.' : 'Document published.',
            'already_published' => !empty($result['already_published']),
            'document' => $document,
            'version' => $version,
            'recipient_count' => $recipientCount,
        );
    }

    public function uploadNewVersion($brandId, int $documentId, array $data, int $actorId, $uploadedFile): array
    {
        $hash = $this->uploadHash($uploadedFile);
        if ($hash === '') return array('success' => false, 'message' => 'Select a valid PDF or Word file (up to 15 MB).');
        return $this->write($brandId, function (array &$newFiles) use ($brandId, $documentId, $data, $actorId, $uploadedFile, $hash) {
            $document = $this->model->getDocument($brandId, $documentId);
            if ($document === null || $document['status'] === 'archived') {
                return array('success' => false, 'message' => 'Archived or missing documents cannot receive new versions.');
            }
            $label = trim((string) ($data['version_label'] ?? ''));
            foreach ($this->model->listVersions($brandId, $documentId) as $existing) {
                if (strcasecmp((string) $existing['version_label'], $label) !== 0) continue;
                if ((string) ($existing['file_hash'] ?? '') === $hash && !empty($existing['storage_key'])) {
                    return array('success' => true, 'duplicate' => true, 'message' => 'This version already exists. No new copy was created.', 'version_id' => (int) $existing['id']);
                }
                return array('success' => false, 'message' => 'This version label already exists. Use a different label.');
            }
            $version = $this->model->createVersion($brandId, $documentId, $data, $actorId);
            if (empty($version['success'])) return $version;
            $versionId = (int) $version['version_id'];
            $attached = $this->attachFile($brandId, $documentId, $versionId, $actorId, $uploadedFile, $newFiles);
            if (empty($attached['success'])) return $attached;
            return array('success' => true, 'message' => 'Draft version created.', 'document_id' => $documentId,
                'version_id' => $versionId, 'version' => $this->model->getVersion($brandId, $versionId));
        });
    }

    public function archiveDocument($brandId, int $documentId, int $actorId): array
    {
        return $this->write($brandId, function (array &$newFiles) use ($brandId, $documentId, $actorId) {
            return $this->model->archiveDocument($brandId, $documentId, $actorId);
        });
    }

    public function deleteDocument($brandId, int $documentId): array
    {
        $result = $this->write($brandId, function (array &$newFiles) use ($brandId, $documentId) {
            return $this->model->deleteDocument($brandId, $documentId);
        });
        if (!empty($result['success'])) {
            // Database change is committed; now remove the stored files.
            foreach ((array) ($result['storage_keys'] ?? array()) as $key) {
                $this->storage->purgeVersionFile((string) $key, $brandId);
            }
            unset($result['storage_keys']);
        }
        return $result;
    }

    public function employeeAcknowledge($brandId, int $versionId, int $userId, array $meta = array()): array
    {
        return $this->model->acknowledge($brandId, $versionId, $userId, $meta);
    }

    public function employeeView($brandId, int $versionId, int $userId): array
    {
        $item = $this->findEmployeeVersion($brandId, $userId, $versionId);
        if ($item === null) {
            return array('success' => false, 'message' => 'Document not available.');
        }
        $this->model->recordView($brandId, $versionId, $userId);
        return array('success' => true, 'message' => 'View recorded.');
    }

    public function streamVersion($brandId, int $versionId, int $userId, bool $adminScope): array
    {
        $version = $this->model->getVersion($brandId, $versionId);
        if ($version === null) {
            return array('success' => false, 'message' => 'File not found.', 'status' => 404);
        }

        $documentId = (int) ($version['document_id'] ?? 0);
        $document = $this->model->getDocument($brandId, $documentId);
        if ($document === null) {
            return array('success' => false, 'message' => 'File not found.', 'status' => 404);
        }

        if (!$adminScope) {
            $item = $this->findEmployeeVersion($brandId, $userId, $versionId);
            if ($item === null) {
                return array('success' => false, 'message' => 'You are not allowed to access this file.', 'status' => 403);
            }
        }

        $storageKey = trim((string) ($version['storage_key'] ?? ''));
        if ($storageKey === '') {
            return array('success' => false, 'message' => 'No file attached to this version.', 'status' => 404);
        }

        $absolute = $this->storage->resolveExistingFile($storageKey, $brandId);
        if ($absolute === '') {
            return array('success' => false, 'message' => 'Stored file is unavailable.', 'status' => 404);
        }

        $binary = $this->storage->readAuthorizedBytes($absolute);
        if ($binary === '') {
            return array('success' => false, 'message' => 'Stored file is empty or unreadable.', 'status' => 404);
        }

        return array(
            'success' => true,
            'binary' => $binary,
            'mime_type' => (string) ($version['mime_type'] ?? 'application/octet-stream'),
            'filename' => (string) ($version['original_filename'] ?? 'document.bin'),
        );
    }

    private function findEmployeeVersion($brandId, int $userId, int $versionId): ?array
    {
        $items = $this->model->listEmployeeDocuments($brandId, $userId);
        foreach ($items as $item) {
            if ((int) ($item['version_id'] ?? 0) === $versionId) {
                return $item;
            }
        }

        // Allow employees to stream a specific historical published version if visible via current document.
        $version = $this->model->getVersion($brandId, $versionId);
        if ($version === null || (string) ($version['status'] ?? '') !== 'published') {
            return null;
        }
        $document = $this->model->getDocument($brandId, (int) ($version['document_id'] ?? 0));
        if ($document === null || (string) ($document['status'] ?? '') !== 'published') {
            return null;
        }

        $user = $this->model->getActiveUserRow($brandId, $userId);
        if ($user === null || !$this->model->isVisibleToUser($document, $user)) {
            return null;
        }

        return array(
            'document_id' => (int) ($document['id'] ?? 0),
            'version_id' => $versionId,
        );
    }

}