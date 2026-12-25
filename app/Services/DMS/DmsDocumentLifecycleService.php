<?php

namespace App\Services\Dms;

use App\Models\Dms\DmsBaseModel;

/**
 * Canonical document lifecycle resolver and mutation service.
 *
 * All DMS pages and lifecycle actions should use this service so Library,
 * Archive, Trash, Retention, Reports and API endpoints classify documents in
 * the same way. Existing columns are retained for backward compatibility.
 * PHP 7.4 compatible.
 */
class DmsDocumentLifecycleService extends DmsBaseModel
{
    const STATE_ACTIVE = 'active';
    const STATE_ARCHIVED = 'archived';
    const STATE_TRASHED = 'trashed';
    const STATE_DISPOSAL_PENDING = 'disposal_pending';
    const STATE_DISPOSED = 'disposed';

    /**
     * Resolve one canonical state from legacy/current lifecycle columns.
     *
     * @param array $document
     * @return string
     */
    public function canonicalState(array $document)
    {
        $deletedAt = trim((string) ($document['deleted_at'] ?? ''));
        $archivedAt = trim((string) ($document['archived_at'] ?? ''));
        $disposedAt = trim((string) ($document['disposed_at'] ?? ''));
        $status = $this->normalizeValue($document['status'] ?? '');
        $lifecycle = $this->normalizeValue($document['lifecycle_status'] ?? '');
        $retention = $this->normalizeValue($document['retention_status'] ?? '');
        $disposalApproval = $this->normalizeValue($document['disposal_approval_status'] ?? '');

        if ($disposedAt !== ''
            || in_array($lifecycle, array('disposed'), true)
            || in_array($retention, array('disposed'), true)
            || in_array($status, array('disposed'), true)) {
            return self::STATE_DISPOSED;
        }

        if (in_array($lifecycle, array('disposal_pending'), true)
            || in_array($retention, array('disposal_due', 'disposal_pending'), true)
            || in_array($status, array('disposal_pending'), true)
            || in_array($disposalApproval, array('pending', 'pending_approval', 'approved'), true)) {
            return self::STATE_DISPOSAL_PENDING;
        }

        if ($deletedAt !== ''
            || in_array($lifecycle, array('deleted', 'trashed'), true)
            || in_array($retention, array('trash'), true)
            || in_array($status, array('deleted', 'trashed'), true)) {
            return self::STATE_TRASHED;
        }

        if ($archivedAt !== ''
            || in_array($lifecycle, array('archived'), true)
            || in_array($retention, array('archived'), true)
            || in_array($status, array('archived', 'archive'), true)) {
            return self::STATE_ARCHIVED;
        }

        return self::STATE_ACTIVE;
    }

    public function isActive(array $document)
    {
        return $this->canonicalState($document) === self::STATE_ACTIVE;
    }

    public function isArchived(array $document)
    {
        return $this->canonicalState($document) === self::STATE_ARCHIVED;
    }

    public function isTrashed(array $document)
    {
        return $this->canonicalState($document) === self::STATE_TRASHED;
    }

    /**
     * Apply canonical lifecycle filtering to a CodeIgniter query builder.
     *
     * @param object $builder
     * @param string $scope active|archived|trash|disposed|all
     * @param string $table
     * @return object
     */
    public function applyScopeToBuilder($builder, $scope = 'active', $table = 'dms_documents')
    {
        $scope = strtolower(trim((string) $scope));
        if ($scope === 'all' || !$this->tableExists($table)) {
            return $builder;
        }

        if ($scope === 'archived') {
            $this->applyArchivedCondition($builder, $table);
            $this->applyNotTrashCondition($builder, $table);
            $this->applyNotDisposedCondition($builder, $table);
            return $builder;
        }

        if ($scope === 'trash' || $scope === 'trashed') {
            $this->applyTrashCondition($builder, $table);
            $this->applyNotDisposedCondition($builder, $table);
            return $builder;
        }

        if ($scope === 'disposed') {
            $this->applyDisposedCondition($builder, $table);
            return $builder;
        }

        // Active = not archived, not trashed, not disposed/disposal pending.
        $this->applyNotTrashCondition($builder, $table);
        $this->applyNotArchivedCondition($builder, $table);
        $this->applyNotDisposedCondition($builder, $table);
        return $builder;
    }

    /**
     * Archive a document using one consistent state update.
     */
    public function archiveDocument($documentId, $reason = '', array $actor = array())
    {
        return $this->transition((int) $documentId, self::STATE_ARCHIVED, (string) $reason, $actor);
    }

    public function restoreFromArchive($documentId, $reason = '', array $actor = array())
    {
        return $this->transition((int) $documentId, self::STATE_ACTIVE, (string) $reason, $actor, self::STATE_ARCHIVED);
    }

    public function moveToTrash($documentId, $reason = '', array $actor = array())
    {
        return $this->transition((int) $documentId, self::STATE_TRASHED, (string) $reason, $actor);
    }

    public function restoreFromTrash($documentId, $reason = '', array $actor = array())
    {
        return $this->transition((int) $documentId, self::STATE_ACTIVE, (string) $reason, $actor, self::STATE_TRASHED);
    }

    protected function transition($documentId, $targetState, $reason, array $actor, $expectedState = '')
    {
        if ($documentId <= 0 || !$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'Document not found.');
        }

        try {
            $db = $this->dmsDb();
            $document = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($document)) {
                return array('success' => false, 'message' => 'Document not found.');
            }

            $oldState = $this->canonicalState($document);
            if ($expectedState !== '' && $oldState !== $expectedState) {
                return array('success' => false, 'message' => 'Document is not in the expected lifecycle state.', 'state' => $oldState);
            }
            if ($oldState === self::STATE_DISPOSED && $targetState !== self::STATE_DISPOSED) {
                return array('success' => false, 'message' => 'Disposed documents cannot be restored through normal lifecycle actions.');
            }
            if (!empty($document['legal_hold_flag']) && in_array($targetState, array(self::STATE_TRASHED, self::STATE_DISPOSED), true)) {
                return array('success' => false, 'message' => 'Document is under legal hold and cannot be moved to Trash or disposed.');
            }

            $now = $this->nowDateTime();
            $actorId = (int) ($actor['user_id'] ?? $this->currentUserId());
            $actorName = trim((string) ($actor['user_name'] ?? $actor['name'] ?? $this->currentUserName()));
            if ($actorName === '') { $actorName = 'Website User'; }

            $payload = $this->transitionPayload($document, $targetState, $reason, $actorId, $actorName, $now);
            $payload = $this->filterExistingColumnsPublic('dms_documents', $payload);
            if (empty($payload)) {
                return array('success' => false, 'message' => 'No compatible lifecycle columns were found.');
            }

            $db->transStart();
            $db->table('dms_documents')->where('id', $documentId)->update($payload);
            $this->writeLifecycleHistory($documentId, $oldState, $targetState, $reason, $actorId, $actorName, $now);
            $db->transComplete();

            if (!$db->transStatus()) {
                return array('success' => false, 'message' => 'Lifecycle update could not be saved.');
            }

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'user_id' => $actorId,
                'user_name' => $actorName,
                'action' => 'document.' . $targetState,
                'description' => 'Document lifecycle changed from ' . $oldState . ' to ' . $targetState . '.',
                'action_reason' => $reason,
                'old_value_json' => array('canonical_state' => $oldState),
                'new_value_json' => array('canonical_state' => $targetState),
                'module_name' => (string) ($document['module_name'] ?? 'DMS'),
                'created_at' => $now,
            ));

            try {
                (new DocumentEventService())->emit('document.' . $targetState, array(
                    'document_id' => $documentId,
                    'document_no' => (string) ($document['document_no'] ?? ''),
                    'brand_id' => (int) ($document['brand_id'] ?? 0),
                    'source_module' => (string) ($document['module_name'] ?? 'DMS'),
                    'source_record_type' => (string) ($document['related_record_type'] ?? ''),
                    'source_record_id' => (string) ($document['related_record_id'] ?? ''),
                    'document_type' => (string) ($document['document_type'] ?? ''),
                    'actor_user_id' => $actorId,
                    'old_state' => $oldState,
                    'new_state' => $targetState,
                    'reason' => $reason,
                ));
            } catch (\Throwable $e) {
                log_message('warning', 'DMS lifecycle event emission failed: ' . $e->getMessage());
            }

            return array('success' => true, 'document_id' => $documentId, 'old_state' => $oldState, 'state' => $targetState);
        } catch (\Throwable $e) {
            log_message('error', 'DmsDocumentLifecycleService transition failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Lifecycle update failed.', 'error' => $e->getMessage());
        }
    }

    protected function transitionPayload(array $document, $targetState, $reason, $actorId, $actorName, $now)
    {
        $originalStatus = trim((string) ($document['original_status'] ?? ''));
        if ($originalStatus === '') {
            $candidate = trim((string) ($document['status'] ?? ''));
            if ($candidate !== '' && !in_array($this->normalizeValue($candidate), array('archived', 'deleted', 'trashed', 'disposed'), true)) {
                $originalStatus = $candidate;
            }
        }
        if ($originalStatus === '') { $originalStatus = 'Active'; }

        if ($targetState === self::STATE_ARCHIVED) {
            return array(
                'original_status' => $originalStatus,
                'status' => 'Archived',
                'lifecycle_status' => 'archived',
                'retention_status' => 'archived',
                'archived_at' => $now,
                'archived_by' => $actorId,
                'archived_by_name' => $actorName,
                'archive_reason' => $reason,
                'deleted_at' => null,
                'updated_at' => $now,
                'updated_by' => $actorId,
            );
        }

        if ($targetState === self::STATE_TRASHED) {
            return array(
                'original_status' => $originalStatus,
                'status' => 'Deleted',
                'lifecycle_status' => 'trashed',
                'retention_status' => 'trash',
                'deleted_at' => $now,
                'deleted_by' => $actorId,
                'deleted_by_name' => $actorName,
                'delete_reason' => $reason !== '' ? $reason : 'Moved to Trash',
                'purge_after_date' => date('Y-m-d', strtotime('+30 days')),
                'disposal_approval_status' => 'not_requested',
                'updated_at' => $now,
                'updated_by' => $actorId,
                'updated_by_name' => $actorName,
            );
        }

        if ($targetState === self::STATE_ACTIVE) {
            return array(
                'status' => $originalStatus,
                'lifecycle_status' => $this->restoredLifecycleStatus($document),
                'retention_status' => 'active',
                'archived_at' => null,
                'archived_by' => null,
                'archived_by_name' => null,
                'archive_reason' => null,
                'deleted_at' => null,
                'deleted_by' => null,
                'deleted_by_name' => null,
                'delete_reason' => null,
                'purge_after_date' => null,
                'disposal_approval_status' => null,
                'original_status' => null,
                'updated_at' => $now,
                'updated_by' => $actorId,
                'updated_by_name' => $actorName,
            );
        }

        return array();
    }

    protected function restoredLifecycleStatus(array $document)
    {
        $status = $this->normalizeValue($document['original_status'] ?? '');
        if (in_array($status, array('approved', 'published', 'signed'), true)) {
            return $status;
        }
        return 'uploaded';
    }

    protected function writeLifecycleHistory($documentId, $oldState, $newState, $reason, $actorId, $actorName, $now)
    {
        if (!$this->tableExists('dms_lifecycle_status_history')) { return; }
        try {
            $row = array(
                'document_id' => (int) $documentId,
                'status_field' => 'canonical_state',
                'old_status' => (string) $oldState,
                'new_status' => (string) $newState,
                'reason' => (string) $reason,
                'changed_by' => (int) $actorId,
                'changed_by_name' => (string) $actorName,
                'created_at' => (string) $now,
            );
            $this->dmsDb()->table('dms_lifecycle_status_history')->insert($this->filterExistingColumnsPublic('dms_lifecycle_status_history', $row));
        } catch (\Throwable $e) {
            log_message('warning', 'DMS lifecycle history write failed: ' . $e->getMessage());
        }
    }

    protected function applyTrashCondition($builder, $table)
    {
        $builder->groupStart();
        $used = false;
        if ($this->columnExists($table, 'deleted_at')) { $builder->where($table . '.deleted_at IS NOT NULL', null, false); $used = true; }
        if ($this->columnExists($table, 'lifecycle_status')) { $used ? $builder->orWhereIn($table . '.lifecycle_status', array('deleted','trashed')) : $builder->whereIn($table . '.lifecycle_status', array('deleted','trashed')); $used = true; }
        if ($this->columnExists($table, 'retention_status')) { $used ? $builder->orWhere($table . '.retention_status', 'trash') : $builder->where($table . '.retention_status', 'trash'); $used = true; }
        if ($this->columnExists($table, 'status')) { $used ? $builder->orWhereIn($table . '.status', array('Deleted','Trashed','deleted','trashed')) : $builder->whereIn($table . '.status', array('Deleted','Trashed','deleted','trashed')); $used = true; }
        if (!$used) { $builder->where($table . '.id', 0); }
        $builder->groupEnd();
    }

    protected function applyArchivedCondition($builder, $table)
    {
        $builder->groupStart();
        $used = false;
        if ($this->columnExists($table, 'archived_at')) { $builder->where($table . '.archived_at IS NOT NULL', null, false); $used = true; }
        if ($this->columnExists($table, 'lifecycle_status')) { $used ? $builder->orWhere($table . '.lifecycle_status', 'archived') : $builder->where($table . '.lifecycle_status', 'archived'); $used = true; }
        if ($this->columnExists($table, 'retention_status')) { $used ? $builder->orWhere($table . '.retention_status', 'archived') : $builder->where($table . '.retention_status', 'archived'); $used = true; }
        if ($this->columnExists($table, 'status')) { $used ? $builder->orWhereIn($table . '.status', array('Archived','archived','Archive','archive')) : $builder->whereIn($table . '.status', array('Archived','archived','Archive','archive')); $used = true; }
        if (!$used) { $builder->where($table . '.id', 0); }
        $builder->groupEnd();
    }

    protected function applyDisposedCondition($builder, $table)
    {
        $builder->groupStart();
        $used = false;
        if ($this->columnExists($table, 'disposed_at')) { $builder->where($table . '.disposed_at IS NOT NULL', null, false); $used = true; }
        if ($this->columnExists($table, 'lifecycle_status')) { $used ? $builder->orWhere($table . '.lifecycle_status', 'disposed') : $builder->where($table . '.lifecycle_status', 'disposed'); $used = true; }
        if ($this->columnExists($table, 'retention_status')) { $used ? $builder->orWhereIn($table . '.retention_status', array('disposed','disposal_due','disposal_pending')) : $builder->whereIn($table . '.retention_status', array('disposed','disposal_due','disposal_pending')); $used = true; }
        if ($this->columnExists($table, 'status')) { $used ? $builder->orWhereIn($table . '.status', array('Disposed','Disposal Pending','disposed','disposal pending')) : $builder->whereIn($table . '.status', array('Disposed','Disposal Pending','disposed','disposal pending')); $used = true; }
        if (!$used) { $builder->where($table . '.id', 0); }
        $builder->groupEnd();
    }

    protected function applyNotTrashCondition($builder, $table)
    {
        // DATETIME columns must be compared with NULL only. Comparing a DATETIME
        // column to an empty string raises "Incorrect DATETIME value" on MySQL 8
        // strict mode and caused every lifecycle-scoped page to return no rows.
        if ($this->columnExists($table, 'deleted_at')) {
            $builder->where($table . '.deleted_at', null);
        }
        if ($this->columnExists($table, 'lifecycle_status')) { $builder->groupStart()->whereNotIn($table . '.lifecycle_status', array('deleted','trashed'))->orWhere($table . '.lifecycle_status', null)->orWhere($table . '.lifecycle_status', '')->groupEnd(); }
        if ($this->columnExists($table, 'retention_status')) { $builder->groupStart()->where($table . '.retention_status !=', 'trash')->orWhere($table . '.retention_status', null)->orWhere($table . '.retention_status', '')->groupEnd(); }
        if ($this->columnExists($table, 'status')) { $builder->groupStart()->whereNotIn($table . '.status', array('Deleted','Trashed','deleted','trashed'))->orWhere($table . '.status', null)->orWhere($table . '.status', '')->groupEnd(); }
    }

    protected function applyNotArchivedCondition($builder, $table)
    {
        if ($this->columnExists($table, 'archived_at')) {
            $builder->where($table . '.archived_at', null);
        }
        if ($this->columnExists($table, 'lifecycle_status')) { $builder->groupStart()->where($table . '.lifecycle_status !=', 'archived')->orWhere($table . '.lifecycle_status', null)->orWhere($table . '.lifecycle_status', '')->groupEnd(); }
        if ($this->columnExists($table, 'retention_status')) { $builder->groupStart()->where($table . '.retention_status !=', 'archived')->orWhere($table . '.retention_status', null)->orWhere($table . '.retention_status', '')->groupEnd(); }
        if ($this->columnExists($table, 'status')) { $builder->groupStart()->whereNotIn($table . '.status', array('Archived','archived','Archive','archive'))->orWhere($table . '.status', null)->orWhere($table . '.status', '')->groupEnd(); }
    }

    protected function applyNotDisposedCondition($builder, $table)
    {
        if ($this->columnExists($table, 'disposed_at')) {
            $builder->where($table . '.disposed_at', null);
        }
        if ($this->columnExists($table, 'lifecycle_status')) { $builder->groupStart()->whereNotIn($table . '.lifecycle_status', array('disposed','disposal_pending'))->orWhere($table . '.lifecycle_status', null)->orWhere($table . '.lifecycle_status', '')->groupEnd(); }
        if ($this->columnExists($table, 'retention_status')) { $builder->groupStart()->whereNotIn($table . '.retention_status', array('disposed','disposal_due','disposal_pending'))->orWhere($table . '.retention_status', null)->orWhere($table . '.retention_status', '')->groupEnd(); }
    }

    protected function normalizeValue($value)
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);
        return trim((string) $value, '_');
    }

    protected function columnExists($table, $column)
    {
        try { return $this->tableExists($table) && $this->dmsDb()->fieldExists((string) $column, (string) $table); }
        catch (\Throwable $e) { return false; }
    }

    protected function filterExistingColumnsPublic($table, array $payload)
    {
        try {
            $fields = $this->dmsDb()->getFieldNames((string) $table);
            return array_intersect_key($payload, array_flip($fields));
        } catch (\Throwable $e) {
            return $payload;
        }
    }
}
