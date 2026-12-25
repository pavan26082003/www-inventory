<?php

namespace App\Services\Dms;

use App\Models\Dms\DmsBaseModel;

/**
 * Links DMS documents to business contexts (PO packets, employee folders, etc.).
 * Does not duplicate files. PHP 7.4 compatible.
 */
class DocumentRelationshipService extends DmsBaseModel
{
    /**
     * @param array $data
     * @return array
     */
    public function link(array $data)
    {
        $documentId = (int) ($data['document_id'] ?? 0);
        $contextType = trim((string) ($data['context_type'] ?? 'erp_record'));
        $contextId = trim((string) ($data['context_id'] ?? $data['context_number'] ?? ''));
        if ($documentId <= 0 || $contextId === '') {
            return array('success' => false, 'message' => 'document_id and context_id are required.');
        }
        if (!$this->tableExists('dms_document_relationships')) {
            return array('success' => false, 'message' => 'dms_document_relationships table is missing. Import dms_enterprise_sharing_migration.sql.');
        }

        $now = $this->nowDateTime();
        $row = $this->filterExistingColumns('dms_document_relationships', array(
            'document_id' => $documentId,
            'brand_id' => (int) ($data['brand_id'] ?? 0) ?: null,
            'context_type' => $contextType !== '' ? $contextType : 'erp_record',
            'context_id' => $contextId,
            'context_number' => (string) ($data['context_number'] ?? $contextId),
            'relation_type' => (string) ($data['relation_type'] ?? 'related'),
            'source_module' => (string) ($data['source_module'] ?? ''),
            'source_record_type' => (string) ($data['source_record_type'] ?? ''),
            'created_by' => $this->currentUserId(),
            'created_at' => $now,
            'updated_at' => $now,
        ));

        try {
            $existing = $this->dmsDb()->table('dms_document_relationships')
                ->where('document_id', $documentId)
                ->where('context_type', $row['context_type'])
                ->where('context_id', $contextId)
                ->get()->getRowArray();
            if (!empty($existing['id'])) {
                return array('success' => true, 'message' => 'Relationship already exists.', 'id' => (int) $existing['id']);
            }
            $this->dmsDb()->table('dms_document_relationships')->insert($row);
            $id = (int) $this->dmsDb()->insertID();
            return array('success' => true, 'message' => 'Document linked to context.', 'id' => $id);
        } catch (\Throwable $e) {
            log_message('error', 'DocumentRelationshipService::link failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to link document.');
        }
    }

    /**
     * Permission-aware related documents for a business context.
     *
     * @param string $module
     * @param string $recordType
     * @param string $recordId
     * @param array  $visibleDocumentIds
     * @return array
     */
    public function listForContext($module, $recordType, $recordId, array $visibleDocumentIds = array())
    {
        $module = trim((string) $module);
        $recordType = trim((string) $recordType);
        $recordId = trim((string) $recordId);
        if ($recordId === '' || !$this->tableExists('dms_documents')) {
            return array();
        }

        $items = array();
        try {
            // Relationships table
            if ($this->tableExists('dms_document_relationships')) {
                $builder = $this->dmsDb()->table('dms_document_relationships r')
                    ->select('r.*, d.document_no, d.document_title, d.document_type, d.source_module, d.mime_type, d.security_level, d.status')
                    ->join('dms_documents d', 'd.id = r.document_id', 'left')
                    ->groupStart()
                        ->where('r.context_id', $recordId)
                        ->orWhere('r.context_number', $recordId)
                    ->groupEnd();
                if ($module !== '' && $this->hasColumn('dms_document_relationships', 'source_module')) {
                    $builder->groupStart()
                        ->where('r.source_module', $module)
                        ->orWhere('r.source_module', null)
                        ->orWhere('r.source_module', '')
                        ->groupEnd();
                }
                $rows = $builder->orderBy('r.id', 'DESC')->limit(200)->get()->getResultArray();
                foreach ($rows as $row) {
                    $id = (int) ($row['document_id'] ?? 0);
                    if ($id <= 0) {
                        continue;
                    }
                    if (!empty($visibleDocumentIds) && !in_array($id, $visibleDocumentIds, true)) {
                        continue;
                    }
                    $items[$id] = array(
                        'document_id' => $id,
                        'document_no' => (string) ($row['document_no'] ?? ''),
                        'title' => (string) ($row['document_title'] ?? ''),
                        'document_type' => (string) ($row['document_type'] ?? ''),
                        'source_module' => (string) ($row['source_module'] ?? $module),
                        'relation_type' => (string) ($row['relation_type'] ?? 'related'),
                        'mime_type' => (string) ($row['mime_type'] ?? ''),
                        'status' => (string) ($row['status'] ?? ''),
                    );
                }
            }

            // Fallback: documents linked by related_record_no / source fields
            $docBuilder = $this->dmsDb()->table('dms_documents');
            if ($this->hasColumn('dms_documents', 'deleted_at')) {
                $docBuilder->where('deleted_at', null);
            }
            $docBuilder->groupStart();
            if ($this->hasColumn('dms_documents', 'related_record_no')) {
                $docBuilder->where('related_record_no', $recordId);
            }
            if ($this->hasColumn('dms_documents', 'source_record_number')) {
                $docBuilder->orWhere('source_record_number', $recordId);
            }
            if ($this->hasColumn('dms_documents', 'source_record_id')) {
                $docBuilder->orWhere('source_record_id', $recordId);
            }
            $docBuilder->groupEnd();
            if ($module !== '' && $this->hasColumn('dms_documents', 'source_module')) {
                $docBuilder->groupStart()
                    ->where('source_module', $module)
                    ->orWhere('module_name', $module)
                    ->groupEnd();
            }
            $docs = $docBuilder->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
            foreach ($docs as $doc) {
                $id = (int) ($doc['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                if (!empty($visibleDocumentIds) && !in_array($id, $visibleDocumentIds, true)) {
                    continue;
                }
                if (isset($items[$id])) {
                    continue;
                }
                $items[$id] = array(
                    'document_id' => $id,
                    'document_no' => (string) ($doc['document_no'] ?? ''),
                    'title' => (string) ($doc['document_title'] ?? $doc['title'] ?? ''),
                    'document_type' => (string) ($doc['document_type'] ?? ''),
                    'source_module' => (string) ($doc['source_module'] ?? $doc['module_name'] ?? $module),
                    'relation_type' => 'erp_link',
                    'mime_type' => (string) ($doc['mime_type'] ?? ''),
                    'status' => (string) ($doc['status'] ?? ''),
                );
            }
        } catch (\Throwable $e) {
            log_message('error', 'DocumentRelationshipService::listForContext failed: ' . $e->getMessage());
            return array();
        }

        return array_values($items);
    }
}
