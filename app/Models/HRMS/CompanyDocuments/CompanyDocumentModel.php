<?php

namespace App\Models\HRMS\CompanyDocuments;

use App\Models\HRMS\HRMSBaseModel;

/**
 * Company Documents & Policies persistence.
 * PHP 7.4 compatible.
 */
class CompanyDocumentModel extends HRMSBaseModel
{
    public function __construct()
    {
        parent::__construct();
        $this->hrmsTables['company_documents'] = 'hrms_company_documents';
        $this->hrmsTables['company_document_versions'] = 'hrms_company_document_versions';
        $this->hrmsTables['company_document_views'] = 'hrms_company_document_views';
        $this->hrmsTables['company_document_acknowledgments'] = 'hrms_company_document_acknowledgments';
        $this->hrmsTables['company_document_notifications'] = 'hrms_company_document_notifications';
        $this->hrmsTables['company_document_publish_events'] = 'hrms_company_document_publish_events';
    }

    // Serialize company-document mutations across PHP workers on the HRMS DB.
    public function acquireDocumentWriteLock($brandId): bool
    {
        $key = 'hrms-docs:' . substr(hash('sha256', strtolower((string) $brandId)), 0, 48);
        $this->setLastSqlError('');
        $row = $this->fetchOne('SELECT GET_LOCK(?, 10) AS acquired', array($key));
        return (int) ($row['acquired'] ?? 0) === 1;
    }

    public function assertDocumentWriteSucceeded(): void
    {
        if ($this->lastSqlError() !== '') {
            throw new \RuntimeException('A company document database operation failed.');
        }
    }

    public function releaseDocumentWriteLock($brandId): void
    {
        $key = 'hrms-docs:' . substr(hash('sha256', strtolower((string) $brandId)), 0, 48);
        $this->fetchOne('SELECT RELEASE_LOCK(?) AS released', array($key));
    }

    public function findMatchingDocument($brandId, array $data, string $hash): ?array
    {
        $docs = $this->tableName('company_documents');
        $versions = $this->tableName('company_document_versions');
        $visibility = (string) ($data['visibility'] ?? 'all');
        $branch = $visibility === 'branch' ? \App\Services\HRMS\FactorOrganizationKey::id($data['branch_id'] ?? '') : '';
        $department = $visibility === 'department' ? (int) ($data['department_id'] ?? 0) : 0;
        $label = trim((string) ($data['version_label'] ?? '1.0')) ?: '1.0';
        $this->setLastSqlError('');
        $row = $this->fetchOne(
            "SELECT d.id AS document_id, v.id AS version_id FROM {$docs} d
             JOIN {$versions} v ON v.brand_id = d.brand_id AND v.document_id = d.id
             WHERE d.brand_id = ? AND d.status <> 'archived' AND d.title = ? AND d.category = ?
               AND d.visibility = ? AND COALESCE(d.branch_id, '') = ? AND COALESCE(d.department_id, 0) = ?
               AND v.version_label = ? AND v.file_hash = ? AND v.storage_key <> ''
             ORDER BY d.id ASC, v.id ASC LIMIT 1",
            array($brandId, trim((string) ($data['title'] ?? '')), trim((string) ($data['category'] ?? '')),
                $visibility, $branch, $department, $label, $hash)
        );
        if ($this->lastSqlError() !== '') {
            throw new \RuntimeException('Unable to check for duplicate documents.');
        }
        return empty($row) ? null : $row;
    }

    public static function categories(): array
    {
        return array(
            array('key' => 'company_policies', 'label' => 'Company Policies'),
            array('key' => 'employee_handbook', 'label' => 'Employee Handbook'),
            array('key' => 'hr_guidelines', 'label' => 'HR Guidelines'),
            array('key' => 'leave_attendance', 'label' => 'Leave & Attendance Policies'),
            array('key' => 'workplace_safety', 'label' => 'Workplace Safety'),
            array('key' => 'information_security', 'label' => 'Information Security'),
            array('key' => 'benefits_reimbursements', 'label' => 'Benefits & Reimbursements'),
            array('key' => 'general', 'label' => 'General Company Documents'),
        );
    }

    public function listDocuments($brandId, array $filters = array()): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array();
        }

        $docTable = $this->tableName('company_documents');
        $verTable = $this->tableName('company_document_versions');
        $where = array('d.brand_id = ?');
        $params = array($brandId);

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, array('draft', 'published', 'archived'), true)) {
            $where[] = 'd.status = ?';
            $params[] = $status;
        }

        $category = trim((string) ($filters['category'] ?? ''));
        if ($category !== '') {
            $where[] = 'd.category = ?';
            $params[] = $category;
        }

        $search = trim((string) ($filters['q'] ?? ($filters['search'] ?? '')));
        if ($search !== '') {
            $where[] = '(d.title LIKE ? OR d.description LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "
            SELECT d.*,
                   cv.version_label AS current_version_label,
                   cv.effective_date AS current_effective_date,
                   cv.status AS current_version_status,
                   cv.acknowledgment_required AS current_ack_required,
                   (SELECT MAX(dv.id) FROM {$verTable} dv WHERE dv.brand_id = d.brand_id AND dv.document_id = d.id AND dv.status = 'draft') AS pending_draft_version_id
              FROM {$docTable} d
              LEFT JOIN {$verTable} cv ON cv.id = d.current_version_id AND cv.brand_id = d.brand_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY d.updated_at DESC, d.id DESC
             LIMIT 500";

        $rows = $this->fetchAll($sql, $params);
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->mapDocumentRow($row);
        }
        return $out;
    }

    public function getDocument($brandId, int $id): ?array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $id <= 0) {
            return null;
        }
        $docTable = $this->tableName('company_documents');
        $verTable = $this->tableName('company_document_versions');
        $row = $this->fetchOne(
            "SELECT d.*,
                    cv.version_label AS current_version_label,
                    cv.effective_date AS current_effective_date,
                    cv.status AS current_version_status,
                    cv.employee_message AS current_employee_message,
                    cv.change_summary AS current_change_summary,
                    cv.original_filename,
                    cv.stored_filename,
                    cv.storage_key,
                    cv.mime_type,
                    cv.file_size,
                    cv.file_hash,
                    cv.published_at AS current_version_published_at
               FROM {$docTable} d
               LEFT JOIN {$verTable} cv ON cv.id = d.current_version_id AND cv.brand_id = d.brand_id
              WHERE d.brand_id = ? AND d.id = ?
              LIMIT 1",
            array($brandId, $id)
        );
        return !empty($row) ? $this->mapDocumentRow($row, true) : null;
    }

    public function createDocument($brandId, array $data, int $actorId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $actorId <= 0) {
            return array('success' => false, 'message' => 'Invalid request.');
        }

        $title = trim((string) ($data['title'] ?? ''));
        $category = trim((string) ($data['category'] ?? ''));
        if ($title === '') {
            return array('success' => false, 'message' => 'Document title is required.');
        }
        if (!$this->isValidCategory($category)) {
            return array('success' => false, 'message' => 'Select a valid category.');
        }

        $visibility = (string) ($data['visibility'] ?? 'all');
        if (!in_array($visibility, array('all', 'branch', 'department'), true)) {
            return array('success' => false, 'message' => 'Invalid visibility.');
        }

        $branchId = null;
        $departmentId = null;
        if ($visibility === 'branch') {
            $branchId = \App\Services\HRMS\FactorOrganizationKey::id($data['branch_id'] ?? '');
            if ($branchId === '') {
                return array('success' => false, 'message' => 'Select a branch audience.');
            }
        } elseif ($visibility === 'department') {
            $departmentId = (int) ($data['department_id'] ?? 0);
            if ($departmentId <= 0) {
                return array('success' => false, 'message' => 'Select a department audience.');
            }
        }

        $ack = !empty($data['acknowledgment_required']) ? 1 : 0;
        $docTable = $this->tableName('company_documents');

        $documentId = $this->insertRow($docTable, array(
            'brand_id' => $brandId,
            'title' => $title,
            'category' => $category,
            'description' => trim((string) ($data['description'] ?? '')),
            'status' => 'draft',
            'visibility' => $visibility,
            'branch_id' => $branchId,
            'department_id' => $departmentId > 0 ? $departmentId : null,
            'acknowledgment_required' => $ack,
            'created_by_user_id' => $actorId,
            'updated_by_user_id' => $actorId,
            'created_at' => $this->now(),
        ));

        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Unable to create document.');
        }

        return array('success' => true, 'document_id' => $documentId);
    }

    public function updateDraftDocument($brandId, int $documentId, array $data, int $actorId): array
    {
        $document = $this->getDocument($brandId, $documentId);
        if ($document === null) {
            return array('success' => false, 'message' => 'Document not found.');
        }
        if ((string) ($document['status'] ?? '') !== 'draft') {
            return array('success' => false, 'message' => 'Only draft documents can be edited.');
        }

        $fields = array();
        if (array_key_exists('title', $data)) {
            $title = trim((string) $data['title']);
            if ($title === '') {
                return array('success' => false, 'message' => 'Document title is required.');
            }
            $fields['title'] = $title;
        }
        if (array_key_exists('category', $data)) {
            $category = trim((string) $data['category']);
            if (!$this->isValidCategory($category)) {
                return array('success' => false, 'message' => 'Select a valid category.');
            }
            $fields['category'] = $category;
        }
        if (array_key_exists('description', $data)) {
            $fields['description'] = trim((string) $data['description']);
        }
        if (array_key_exists('acknowledgment_required', $data)) {
            $fields['acknowledgment_required'] = !empty($data['acknowledgment_required']) ? 1 : 0;
        }
        if (array_key_exists('visibility', $data)) {
            $visibility = (string) $data['visibility'];
            if (!in_array($visibility, array('all', 'branch', 'department'), true)) {
                return array('success' => false, 'message' => 'Invalid visibility.');
            }
            $fields['visibility'] = $visibility;
            $fields['branch_id'] = null;
            $fields['department_id'] = null;
            if ($visibility === 'branch') {
                $branchId = \App\Services\HRMS\FactorOrganizationKey::id($data['branch_id'] ?? '');
                if ($branchId === '') {
                    return array('success' => false, 'message' => 'Select a branch audience.');
                }
                $fields['branch_id'] = $branchId;
            } elseif ($visibility === 'department') {
                $departmentId = (int) ($data['department_id'] ?? 0);
                if ($departmentId <= 0) {
                    return array('success' => false, 'message' => 'Select a department audience.');
                }
                $fields['department_id'] = $departmentId;
            }
        }

        if (empty($fields)) {
            return array('success' => true, 'message' => 'No changes to save.');
        }

        $fields['updated_by_user_id'] = $actorId;
        $fields['updated_at'] = $this->now();
        $ok = $this->updateRows($this->tableName('company_documents'), $fields, array(
            'brand_id' => $brandId,
            'id' => $documentId,
        ));

        return $ok
            ? array('success' => true, 'message' => 'Draft updated.')
            : array('success' => false, 'message' => 'Unable to update document.');
    }

    public function createVersion($brandId, int $documentId, array $data, int $actorId, ?array $fileMeta = null): array
    {
        $document = $this->getDocument($brandId, $documentId);
        if ($document === null) {
            return array('success' => false, 'message' => 'Document not found.');
        }

        $versionLabel = trim((string) ($data['version_label'] ?? ''));
        if ($versionLabel === '') {
            return array('success' => false, 'message' => 'Version label is required.');
        }

        $verTable = $this->tableName('company_document_versions');
        $existingLabel = $this->fetchOne(
            "SELECT id FROM {$verTable} WHERE brand_id = ? AND document_id = ? AND version_label = ? LIMIT 1",
            array($brandId, $documentId, $versionLabel)
        );
        if (!empty($existingLabel['id'])) {
            return array('success' => false, 'message' => 'This version label already exists.');
        }

        $effectiveDate = $this->normalizeDate($data['effective_date'] ?? null);
        $ack = array_key_exists('acknowledgment_required', $data)
            ? (!empty($data['acknowledgment_required']) ? 1 : 0)
            : (int) ($document['acknowledgment_required'] ?? 0);

        $row = array(
            'brand_id' => $brandId,
            'document_id' => $documentId,
            'version_label' => $versionLabel,
            'change_summary' => trim((string) ($data['change_summary'] ?? '')),
            'employee_message' => trim((string) ($data['employee_message'] ?? '')),
            'status' => 'draft',
            'effective_date' => $effectiveDate,
            'acknowledgment_required' => $ack,
            'original_filename' => '',
            'stored_filename' => '',
            'storage_key' => '',
            'mime_type' => '',
            'file_size' => 0,
            'file_hash' => '',
            'uploaded_by_user_id' => $actorId,
            'created_at' => $this->now(),
        );

        if (is_array($fileMeta) && !empty($fileMeta['storage_key'])) {
            $row['original_filename'] = (string) ($fileMeta['original_filename'] ?? '');
            $row['stored_filename'] = (string) ($fileMeta['stored_filename'] ?? '');
            $row['storage_key'] = (string) $fileMeta['storage_key'];
            $row['mime_type'] = (string) ($fileMeta['mime_type'] ?? '');
            $row['file_size'] = (int) ($fileMeta['file_size'] ?? 0);
            $row['file_hash'] = (string) ($fileMeta['file_hash'] ?? '');
        }

        $versionId = $this->insertRow($verTable, $row);
        if ($versionId <= 0) {
            return array('success' => false, 'message' => 'Unable to create version.');
        }

        if ((string) ($document['status'] ?? '') === 'draft' && (int) ($document['current_version_id'] ?? 0) <= 0) {
            $this->updateRows($this->tableName('company_documents'), array(
                'current_version_id' => $versionId,
                'updated_by_user_id' => $actorId,
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => $documentId));
        }

        return array('success' => true, 'version_id' => $versionId);
    }

    public function getVersion($brandId, int $versionId): ?array
    {
        if ($versionId <= 0) {
            return null;
        }
        $verTable = $this->tableName('company_document_versions');
        $row = $this->fetchOne(
            "SELECT * FROM {$verTable} WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $versionId)
        );
        return !empty($row) ? $row : null;
    }

    public function listVersions($brandId, int $documentId): array
    {
        $verTable = $this->tableName('company_document_versions');
        return $this->fetchAll(
            "SELECT * FROM {$verTable}
              WHERE brand_id = ? AND document_id = ?
              ORDER BY id DESC",
            array($brandId, $documentId)
        );
    }

    public function updateVersionDraftMetadata($brandId, int $versionId, array $data): array
    {
        $version = $this->getVersion($brandId, $versionId);
        if ($version === null) {
            return array('success' => false, 'message' => 'Version not found.');
        }
        if ((string) ($version['status'] ?? '') !== 'draft') {
            return array('success' => false, 'message' => 'Only draft versions can be edited.');
        }

        $fields = array('updated_at' => $this->now());
        if (array_key_exists('version_label', $data)) {
            $label = trim((string) $data['version_label']);
            if ($label === '' || strlen($label) > 40) {
                return array('success' => false, 'message' => 'Enter a valid version label (up to 40 characters).');
            }
            $verTable = $this->tableName('company_document_versions');
            $existing = $this->fetchOne("SELECT id FROM {$verTable} WHERE brand_id = ? AND document_id = ? AND version_label = ? AND id <> ? LIMIT 1",
                array($brandId, (int) $version['document_id'], $label, $versionId));
            if (!empty($existing['id'])) {
                return array('success' => false, 'message' => 'This version label already exists.');
            }
            $fields['version_label'] = $label;
        }
        if (array_key_exists('change_summary', $data)) {
            $fields['change_summary'] = trim((string) $data['change_summary']);
        }
        if (array_key_exists('employee_message', $data)) {
            $fields['employee_message'] = trim((string) $data['employee_message']);
        }
        if (array_key_exists('effective_date', $data)) {
            $fields['effective_date'] = $this->normalizeDate($data['effective_date']);
        }
        if (array_key_exists('acknowledgment_required', $data)) {
            $fields['acknowledgment_required'] = !empty($data['acknowledgment_required']) ? 1 : 0;
        }

        if (count($fields) <= 1) {
            return array('success' => true);
        }

        $ok = $this->updateRows($this->tableName('company_document_versions'), $fields, array(
            'brand_id' => $brandId,
            'id' => $versionId,
        ));

        return $ok ? array('success' => true) : array('success' => false, 'message' => 'Unable to update version.');
    }

    public function getActiveUserRow($brandId, int $userId): ?array
    {
        $userTable = $this->tableName('users');
        $row = $this->fetchOne(
            "SELECT id, branch_id, department_id, status, can_login
               FROM {$userTable}
              WHERE brand_id = ? AND id = ?
              LIMIT 1",
            array($brandId, $userId)
        );
        if (empty($row) || (string) ($row['status'] ?? '') !== 'active') {
            return null;
        }
        return $row;
    }

    public function updateVersionDraftFile($brandId, int $versionId, array $fileMeta, int $actorId): array
    {
        $version = $this->getVersion($brandId, $versionId);
        if ($version === null) {
            return array('success' => false, 'message' => 'Version not found.');
        }
        if ((string) ($version['status'] ?? '') !== 'draft') {
            return array('success' => false, 'message' => 'Only draft versions accept file uploads.');
        }

        $ok = $this->updateRows($this->tableName('company_document_versions'), array(
            'original_filename' => (string) ($fileMeta['original_filename'] ?? ''),
            'stored_filename' => (string) ($fileMeta['stored_filename'] ?? ''),
            'storage_key' => (string) ($fileMeta['storage_key'] ?? ''),
            'mime_type' => (string) ($fileMeta['mime_type'] ?? ''),
            'file_size' => (int) ($fileMeta['file_size'] ?? 0),
            'file_hash' => (string) ($fileMeta['file_hash'] ?? ''),
            'uploaded_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $versionId));

        return $ok
            ? array('success' => true)
            : array('success' => false, 'message' => 'Unable to attach file.');
    }

    public function setCurrentVersion($brandId, int $documentId, int $versionId): bool
    {
        return $this->updateRows($this->tableName('company_documents'), array(
            'current_version_id' => $versionId,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $documentId));
    }

    public function markPublished($brandId, int $documentId, int $versionId, int $actorId): array
    {
        $document = $this->getDocument($brandId, $documentId);
        if ($document === null || (string) ($document['status'] ?? '') === 'archived') {
            return array('success' => false, 'message' => 'Archived or missing documents cannot be published.');
        }
        $version = $this->getVersion($brandId, $versionId);
        if ($version === null || (int) ($version['document_id'] ?? 0) !== $documentId) {
            return array('success' => false, 'message' => 'Version not found.');
        }

        if ((string) ($version['status'] ?? '') === 'published') {
            $doc = $this->getDocument($brandId, $documentId);
            return array('success' => true, 'already_published' => true, 'document' => $doc, 'version' => $version);
        }

        if ((string) ($version['status'] ?? '') !== 'draft') {
            return array('success' => false, 'message' => 'Only draft versions can be published.');
        }

        if (trim((string) ($version['storage_key'] ?? '')) === '') {
            return array('success' => false, 'message' => 'Upload a document file before publishing.');
        }

        $now = $this->now();
        $verTable = $this->tableName('company_document_versions');

        $this->executeStatement(
            "UPDATE {$verTable}
                SET status = 'superseded', updated_at = ?
              WHERE brand_id = ? AND document_id = ? AND status = 'published' AND id <> ?",
            array($now, $brandId, $documentId, $versionId)
        );

        $this->updateRows($verTable, array(
            'status' => 'published',
            'published_by_user_id' => $actorId,
            'published_at' => $now,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $versionId));

        $priorPublished = $this->fetchOne(
            "SELECT id FROM {$verTable}
              WHERE brand_id = ? AND document_id = ? AND status = 'superseded' AND id <> ?
              LIMIT 1",
            array($brandId, $documentId, $versionId)
        );
        $isUpdate = !empty($priorPublished['id']);

        $this->updateRows($this->tableName('company_documents'), array(
            'status' => 'published',
            'current_version_id' => $versionId,
            'acknowledgment_required' => (int) ($version['acknowledgment_required'] ?? 0),
            'published_at' => $now,
            'updated_by_user_id' => $actorId,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $documentId));

        return array(
            'success' => true,
            'already_published' => false,
            'is_update' => $isUpdate,
            'document' => $this->getDocument($brandId, $documentId),
            'version' => $this->getVersion($brandId, $versionId),
        );
    }

    public function archiveDocument($brandId, int $documentId, int $actorId): array
    {
        $document = $this->getDocument($brandId, $documentId);
        if ($document === null) {
            return array('success' => false, 'message' => 'Document not found.');
        }

        $ok = $this->updateRows($this->tableName('company_documents'), array(
            'status' => 'archived',
            'archived_at' => $this->now(),
            'updated_by_user_id' => $actorId,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $documentId));

        return $ok
            ? array('success' => true, 'message' => 'Document archived.')
            : array('success' => false, 'message' => 'Unable to archive document.');
    }

    /**
     * Permanently remove a document with its versions, views, acknowledgments,
     * notifications and publish events. Returns the stored file keys so the
     * caller can delete the files once the database change is committed.
     */
    public function deleteDocument($brandId, int $documentId): array
    {
        $document = $this->getDocument($brandId, $documentId);
        if ($document === null) {
            return array('success' => false, 'message' => 'Document not found.');
        }
        $keys = array();
        foreach ($this->listVersions($brandId, $documentId) as $version) {
            $key = trim((string) ($version['storage_key'] ?? ''));
            if ($key !== '') {
                $keys[] = $key;
            }
        }

        $this->setLastSqlError('');
        foreach (array(
            'company_document_notifications',
            'company_document_acknowledgments',
            'company_document_views',
            'company_document_publish_events',
            'company_document_versions',
            'company_documents',
        ) as $name) {
            $table = $this->tableName($name);
            $column = $name === 'company_documents' ? 'id' : 'document_id';
            $ok = $this->executeStatement(
                "DELETE FROM {$table} WHERE brand_id = ? AND {$column} = ?",
                array($brandId, $documentId)
            );
            if (!$ok) {
                return array('success' => false, 'message' => 'Unable to delete document.');
            }
        }

        return array('success' => true, 'message' => 'Document deleted.', 'storage_keys' => $keys, 'title' => (string) ($document['title'] ?? ''));
    }

    public function recordView($brandId, int $versionId, int $userId): bool
    {
        if ($versionId <= 0 || $userId <= 0) {
            return false;
        }
        $version = $this->getVersion($brandId, $versionId);
        if ($version === null) {
            return false;
        }

        $documentId = (int) ($version['document_id'] ?? 0);
        $viewsTable = $this->tableName('company_document_views');
        $now = $this->now();

        $existing = $this->fetchOne(
            "SELECT id, view_count FROM {$viewsTable}
              WHERE brand_id = ? AND version_id = ? AND user_id = ?
              LIMIT 1",
            array($brandId, $versionId, $userId)
        );

        if (!empty($existing['id'])) {
            return (bool) $this->executeStatement(
                "UPDATE {$viewsTable}
                    SET last_viewed_at = ?, view_count = view_count + 1
                  WHERE id = ?",
                array($now, (int) $existing['id'])
            );
        }

        $viewId = $this->insertRow($viewsTable, array(
            'brand_id' => $brandId,
            'document_id' => $documentId,
            'version_id' => $versionId,
            'user_id' => $userId,
            'first_viewed_at' => $now,
            'last_viewed_at' => $now,
            'view_count' => 1,
        ));

        return $viewId > 0;
    }

    public function acknowledge($brandId, int $versionId, int $userId, array $meta = array()): array
    {
        $version = $this->getVersion($brandId, $versionId);
        if ($version === null) {
            return array('success' => false, 'message' => 'Version not found.');
        }
        if ((string) ($version['status'] ?? '') !== 'published') {
            return array('success' => false, 'message' => 'Only published versions can be acknowledged.');
        }
        if (empty($version['acknowledgment_required'])) {
            return array('success' => false, 'message' => 'Acknowledgment is not required for this document.');
        }

        $documentId = (int) ($version['document_id'] ?? 0);
        $ackTable = $this->tableName('company_document_acknowledgments');

        $existing = $this->fetchOne(
            "SELECT id FROM {$ackTable}
              WHERE brand_id = ? AND version_id = ? AND user_id = ?
              LIMIT 1",
            array($brandId, $versionId, $userId)
        );
        if (!empty($existing['id'])) {
            return array('success' => true, 'message' => 'Already acknowledged.', 'already' => true);
        }

        $ackId = $this->insertRow($ackTable, array(
            'brand_id' => $brandId,
            'document_id' => $documentId,
            'version_id' => $versionId,
            'user_id' => $userId,
            'acknowledged_at' => $this->now(),
            'acknowledged_ip' => substr(trim((string) ($meta['ip'] ?? '')), 0, 45),
            'user_agent' => substr(trim((string) ($meta['user_agent'] ?? '')), 0, 255),
            'created_at' => $this->now(),
        ));

        return $ackId > 0
            ? array('success' => true, 'message' => 'Acknowledgment recorded.')
            : array('success' => false, 'message' => 'Unable to record acknowledgment.');
    }

    public function listAcknowledgments($brandId, int $documentId, array $filters = array()): array
    {
        $document = $this->getDocument($brandId, $documentId);
        if ($document === null) {
            return array();
        }

        $versionId = (int) ($filters['version_id'] ?? ($document['current_version_id'] ?? 0));
        if ($versionId <= 0) {
            return array();
        }

        $eligible = $this->eligibleEmployeeIds($brandId, $document);
        if (empty($eligible)) {
            return array();
        }

        $userTable = $this->tableName('users');
        $branchTable = $this->tableName('branches');
        $viewsTable = $this->tableName('company_document_views');
        $ackTable = $this->tableName('company_document_acknowledgments');
        $notifyTable = $this->tableName('company_document_notifications');

        $placeholders = implode(',', array_fill(0, count($eligible), '?'));
        $params = array_merge(
            array($brandId, $versionId, $brandId, $versionId, $brandId, $versionId, $brandId),
            $eligible
        );

        $rows = $this->fetchAll(
            "
            SELECT u.id AS user_id,
                   u.employee_code,
                   u.display_name,
                   u.branch_id,
                   b.branch_name,
                   n.id AS notification_id,
                   n.is_read AS notification_read,
                   v.id AS view_id,
                   v.last_viewed_at,
                   a.id AS acknowledgment_id,
                   a.acknowledged_at
              FROM {$userTable} u
              LEFT JOIN {$branchTable} b ON b.id = u.branch_id
              LEFT JOIN {$notifyTable} n
                     ON n.brand_id = ? AND n.version_id = ? AND n.recipient_user_id = u.id
              LEFT JOIN {$viewsTable} v
                     ON v.brand_id = ? AND v.version_id = ? AND v.user_id = u.id
              LEFT JOIN {$ackTable} a
                     ON a.brand_id = ? AND a.version_id = ? AND a.user_id = u.id
             WHERE u.brand_id = ? AND u.id IN ({$placeholders})
             ORDER BY u.display_name ASC",
            $params
        );

        $statusFilter = trim((string) ($filters['status'] ?? ''));
        $branchFilter = \App\Services\HRMS\FactorOrganizationKey::id($filters['branch_id'] ?? '');

        $out = array();
        foreach ($rows as $row) {
            $mapped = array(
                'user_id' => (int) ($row['user_id'] ?? 0),
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'employee_name' => (string) ($row['display_name'] ?? ''),
                'branch_id' => (string) ($row['branch_id'] ?? ''),
                'branch_name' => (string) ($row['branch_name'] ?? ''),
                'version_id' => $versionId,
                'notification_status' => !empty($row['notification_id'])
                    ? (!empty($row['notification_read']) ? 'read' : 'unread')
                    : 'none',
                'viewed_status' => !empty($row['view_id']) ? 'viewed' : 'not_viewed',
                'viewed_at' => (string) ($row['last_viewed_at'] ?? ''),
                'acknowledgment_status' => !empty($row['acknowledgment_id']) ? 'acknowledged' : 'pending',
                'acknowledged_at' => (string) ($row['acknowledged_at'] ?? ''),
            );

            if ($branchFilter !== '' && $mapped['branch_id'] !== $branchFilter) {
                continue;
            }

            if ($statusFilter === 'pending' && $mapped['acknowledgment_status'] !== 'pending') {
                continue;
            }
            if ($statusFilter === 'acknowledged' && $mapped['acknowledgment_status'] !== 'acknowledged') {
                continue;
            }
            if ($statusFilter === 'not_viewed' && $mapped['viewed_status'] !== 'not_viewed') {
                continue;
            }

            $out[] = $mapped;
        }

        return $out;
    }

    public function eligibleEmployeeIds($brandId, $document): array
    {
        if (!is_array($document) || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array();
        }

        $userTable = $this->tableName('users');
        $where = array('brand_id = ?', "status = 'active'", 'can_login = 1');
        $params = array($brandId);

        $visibility = (string) ($document['visibility'] ?? 'all');
        if ($visibility === 'branch') {
            $branchId = \App\Services\HRMS\FactorOrganizationKey::id($document['branch_id'] ?? '');
            if ($branchId === '') {
                return array();
            }
            $where[] = 'branch_id = ?';
            $params[] = $branchId;
        } elseif ($visibility === 'department') {
            $departmentId = (int) ($document['department_id'] ?? 0);
            if ($departmentId <= 0) {
                return array();
            }
            $where[] = 'department_id = ?';
            $params[] = $departmentId;
        }

        $rows = $this->fetchAll(
            'SELECT id FROM ' . $userTable . ' WHERE ' . implode(' AND ', $where),
            $params
        );

        $ids = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    public function insertNotificationsBatch($brandId, int $documentId, int $versionId, array $rows): int
    {
        if (empty($rows)) {
            return 0;
        }

        $table = $this->tableName('company_document_notifications');
        $inserted = 0;
        foreach (array_chunk($rows, 100) as $chunk) {
            $values = array();
            $params = array();
            foreach ($chunk as $row) {
                $recipientId = (int) ($row['recipient_user_id'] ?? 0);
                if ($recipientId <= 0) {
                    continue;
                }
                $values[] = '(?, ?, ?, ?, ?, ?, ?, 0, ?)';
                $params[] = $brandId;
                $params[] = $documentId;
                $params[] = $versionId;
                $params[] = $recipientId;
                $params[] = (string) ($row['title'] ?? '');
                $params[] = (string) ($row['message'] ?? '');
                $params[] = (string) ($row['action_url'] ?? '');
                $params[] = $this->now();
            }
            if (empty($values)) {
                continue;
            }
            $sql = "INSERT IGNORE INTO {$table}
                (brand_id, document_id, version_id, recipient_user_id, title, message, action_url, is_read, created_at)
                VALUES " . implode(', ', $values);
            if ($this->executeStatement($sql, $params)) {
                $inserted += count($chunk);
            }
        }
        return $inserted;
    }

    public function listUnreadNotifications($brandId, int $userId): array
    {
        $table = $this->tableName('company_document_notifications');
        $docTable = $this->tableName('company_documents');
        return $this->fetchAll(
            "SELECT n.*, d.title AS document_title
               FROM {$table} n
               JOIN {$docTable} d ON d.id = n.document_id AND d.brand_id = n.brand_id
              WHERE n.brand_id = ? AND n.recipient_user_id = ? AND n.is_read = 0
              ORDER BY n.created_at DESC
              LIMIT 200",
            array($brandId, $userId)
        );
    }

    public function markNotificationRead($brandId, int $notificationId, int $userId): bool
    {
        $table = $this->tableName('company_document_notifications');
        return (bool) $this->executeStatement(
            "UPDATE {$table}
                SET is_read = 1, read_at = ?
              WHERE brand_id = ? AND id = ? AND recipient_user_id = ?",
            array($this->now(), $brandId, $notificationId, $userId)
        );
    }

    public function listEmployeeDocuments($brandId, int $userId): array
    {
        $userTable = $this->tableName('users');
        $user = $this->fetchOne(
            "SELECT id, branch_id, department_id, status, can_login
               FROM {$userTable}
              WHERE brand_id = ? AND id = ?
              LIMIT 1",
            array($brandId, $userId)
        );
        if (empty($user) || (string) ($user['status'] ?? '') !== 'active') {
            return array();
        }

        $docTable = $this->tableName('company_documents');
        $verTable = $this->tableName('company_document_versions');
        $viewsTable = $this->tableName('company_document_views');
        $ackTable = $this->tableName('company_document_acknowledgments');

        $rows = $this->fetchAll(
            "SELECT d.*,
                    v.id AS version_id,
                    v.version_label,
                    v.effective_date,
                    v.employee_message,
                    v.change_summary,
                    v.acknowledgment_required AS version_ack_required,
                    v.published_at AS version_published_at,
                    v.original_filename,
                    v.mime_type,
                    v.file_size,
                    vw.last_viewed_at,
                    vw.view_count,
                    a.acknowledged_at
               FROM {$docTable} d
               JOIN {$verTable} v ON v.id = d.current_version_id AND v.brand_id = d.brand_id
               LEFT JOIN {$viewsTable} vw
                      ON vw.brand_id = d.brand_id AND vw.version_id = v.id AND vw.user_id = ?
               LEFT JOIN {$ackTable} a
                      ON a.brand_id = d.brand_id AND a.version_id = v.id AND a.user_id = ?
              WHERE d.brand_id = ?
                AND d.status = 'published'
                AND v.status = 'published'
              ORDER BY d.title ASC",
            array($userId, $userId, $brandId)
        );

        $out = array();
        foreach ($rows as $row) {
            if (!$this->isVisibleToUser($row, $user)) {
                continue;
            }
            $ackRequired = !empty($row['version_ack_required']) || !empty($row['acknowledgment_required']);
            $viewed = !empty($row['last_viewed_at']);
            $acknowledged = !empty($row['acknowledged_at']);
            $out[] = array(
                'document_id' => (int) ($row['id'] ?? 0),
                'title' => (string) ($row['title'] ?? ''),
                'category' => (string) ($row['category'] ?? ''),
                'category_label' => $this->categoryLabel((string) ($row['category'] ?? '')),
                'description' => (string) ($row['description'] ?? ''),
                'version_id' => (int) ($row['version_id'] ?? 0),
                'version_label' => (string) ($row['version_label'] ?? ''),
                'effective_date' => (string) ($row['effective_date'] ?? ''),
                'employee_message' => (string) ($row['employee_message'] ?? ''),
                'change_summary' => (string) ($row['change_summary'] ?? ''),
                'acknowledgment_required' => $ackRequired ? 1 : 0,
                'viewed' => $viewed ? 1 : 0,
                'viewed_at' => (string) ($row['last_viewed_at'] ?? ''),
                'acknowledged' => $acknowledged ? 1 : 0,
                'acknowledged_at' => (string) ($row['acknowledged_at'] ?? ''),
                'status_label' => $this->employeeStatusLabel($ackRequired, $viewed, $acknowledged),
                'original_filename' => (string) ($row['original_filename'] ?? ''),
                'mime_type' => (string) ($row['mime_type'] ?? ''),
                'file_size' => (int) ($row['file_size'] ?? 0),
                'version_published_at' => (string) ($row['version_published_at'] ?? ''),
            );
        }

        return $out;
    }

    public function getEmployeeDocument($brandId, int $userId, int $documentId): ?array
    {
        $items = $this->listEmployeeDocuments($brandId, $userId);
        foreach ($items as $item) {
            if ((int) ($item['document_id'] ?? 0) === $documentId) {
                return $item;
            }
        }
        return null;
    }

    public function summaryCounts($brandId): array
    {
        $docTable = $this->tableName('company_documents');
        $row = $this->fetchOne(
            "SELECT
                SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) AS published,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) AS draft
             FROM {$docTable}
             WHERE brand_id = ?",
            array($brandId)
        );

        return array(
            'published' => (int) ($row['published'] ?? 0),
            'draft' => (int) ($row['draft'] ?? 0),
            'pending_acks' => $this->pendingAcknowledgmentCount($brandId),
        );
    }

    public function recordPublishEvent($brandId, int $documentId, int $versionId, string $eventKey, int $actorId, int $recipientCount, ?array $payload = null): bool
    {
        $table = $this->tableName('company_document_publish_events');
        $payloadJson = null;
        if (is_array($payload)) {
            $encoded = json_encode($payload);
            $payloadJson = $encoded !== false ? $encoded : null;
        }

        return (bool) $this->executeStatement(
            "INSERT IGNORE INTO {$table}
                (brand_id, document_id, version_id, event_key, actor_user_id, recipient_count, payload_json, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            array($brandId, $documentId, $versionId, $eventKey, $actorId, $recipientCount, $payloadJson, $this->now())
        );
    }

    public function pendingAcknowledgmentCount($brandId): int
    {
        $docTable = $this->tableName('company_documents');
        $verTable = $this->tableName('company_document_versions');
        $ackTable = $this->tableName('company_document_acknowledgments');
        $userTable = $this->tableName('users');

        $documents = $this->fetchAll(
            "SELECT d.*, v.id AS version_id
               FROM {$docTable} d
               JOIN {$verTable} v ON v.id = d.current_version_id AND v.brand_id = d.brand_id
              WHERE d.brand_id = ?
                AND d.status = 'published'
                AND v.status = 'published'
                AND (d.acknowledgment_required = 1 OR v.acknowledgment_required = 1)",
            array($brandId)
        );

        $pending = 0;
        foreach ($documents as $doc) {
            $eligible = $this->eligibleEmployeeIds($brandId, $doc);
            if (empty($eligible)) {
                continue;
            }
            $versionId = (int) ($doc['version_id'] ?? 0);
            $placeholders = implode(',', array_fill(0, count($eligible), '?'));
            $params = array_merge(array($brandId, $versionId), $eligible);
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS missing
                   FROM {$userTable} u
                   LEFT JOIN {$ackTable} a
                          ON a.brand_id = ? AND a.version_id = ? AND a.user_id = u.id
                  WHERE u.id IN ({$placeholders}) AND a.id IS NULL",
                $params
            );
            $pending += (int) ($row['missing'] ?? 0);
        }

        return $pending;
    }

    public function isVisibleToUser(array $document, array $userRow): bool
    {
        $visibility = (string) ($document['visibility'] ?? 'all');
        if ($visibility === 'all') {
            return true;
        }
        if ($visibility === 'branch') {
            $docBranch = \App\Services\HRMS\FactorOrganizationKey::id($document['branch_id'] ?? '');
            $userBranch = \App\Services\HRMS\FactorOrganizationKey::id($userRow['branch_id'] ?? '');
            return $docBranch !== '' && $docBranch === $userBranch;
        }
        if ($visibility === 'department') {
            return (int) ($document['department_id'] ?? 0) > 0
                && (int) ($document['department_id'] ?? 0) === (int) ($userRow['department_id'] ?? 0);
        }
        return false;
    }

    private function mapDocumentRow(array $row, bool $includeFile = false): array
    {
        $mapped = array(
            'id' => (int) ($row['id'] ?? 0),
            'brand_id' => (string) ($row['brand_id'] ?? ''),
            'title' => (string) ($row['title'] ?? ''),
            'category' => (string) ($row['category'] ?? ''),
            'category_label' => $this->categoryLabel((string) ($row['category'] ?? '')),
            'description' => (string) ($row['description'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'visibility' => (string) ($row['visibility'] ?? 'all'),
            'branch_id' => (string) ($row['branch_id'] ?? ''),
            'department_id' => (int) ($row['department_id'] ?? 0),
            'acknowledgment_required' => (int) ($row['acknowledgment_required'] ?? 0),
            'current_version_id' => (int) ($row['current_version_id'] ?? 0),
            'current_version_label' => (string) ($row['current_version_label'] ?? ''),
            'current_effective_date' => (string) ($row['current_effective_date'] ?? ''),
            'current_version_status' => (string) ($row['current_version_status'] ?? ''),
            'pending_draft_version_id' => (int) ($row['pending_draft_version_id'] ?? 0),
            'current_employee_message' => (string) ($row['current_employee_message'] ?? ''),
            'current_change_summary' => (string) ($row['current_change_summary'] ?? ''),
            'published_at' => (string) ($row['published_at'] ?? ''),
            'archived_at' => (string) ($row['archived_at'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );

        if ($includeFile) {
            $mapped['file'] = array(
                'original_filename' => (string) ($row['original_filename'] ?? ''),
                'stored_filename' => (string) ($row['stored_filename'] ?? ''),
                'storage_key' => (string) ($row['storage_key'] ?? ''),
                'mime_type' => (string) ($row['mime_type'] ?? ''),
                'file_size' => (int) ($row['file_size'] ?? 0),
                'file_hash' => (string) ($row['file_hash'] ?? ''),
            );
        }

        return $mapped;
    }

    private function isValidCategory(string $category): bool
    {
        foreach (self::categories() as $item) {
            if (($item['key'] ?? '') === $category) {
                return true;
            }
        }
        return false;
    }

    private function categoryLabel(string $key): string
    {
        foreach (self::categories() as $item) {
            if (($item['key'] ?? '') === $key) {
                return (string) ($item['label'] ?? $key);
            }
        }
        return $key;
    }

    private function employeeStatusLabel(bool $ackRequired, bool $viewed, bool $acknowledged): string
    {
        if ($ackRequired && $acknowledged) {
            return 'Acknowledged';
        }
        if ($ackRequired && !$acknowledged) {
            return 'Acknowledgment Required';
        }
        if ($viewed) {
            return 'Viewed';
        }
        return 'Not Viewed';
    }

    private function normalizeDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : null;
    }
}