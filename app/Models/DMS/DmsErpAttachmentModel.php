<?php

namespace App\Models\Dms;

use App\Models\ERP\ERPBaseModel;

/**
 * ERP module attachment bridge.
 *
 * Provides one DMS-side panel/API that HRMS, Finance, Procurement, Inventory,
 * and AMSERP can call without each module owning document storage logic.
 * PHP 7.4 compatible.
 */
class DmsErpAttachmentModel extends DmsBaseModel
{
    /**
     * @return array
     */
    public function getModuleCatalog()
    {
        $items = array(
            array('module_key' => 'HRMS', 'module_name' => 'HRMS', 'record_types' => array('Employee', 'Candidate', 'Onboarding', 'Payroll Run'), 'upload_label' => 'Attach HR document'),
            array('module_key' => 'Finance', 'module_name' => 'Finance', 'record_types' => array('Vendor Invoice', 'Voucher', 'Payment', 'Receipt', 'Payroll Payment'), 'upload_label' => 'Attach finance proof'),
            array('module_key' => 'Procurement', 'module_name' => 'Procurement', 'record_types' => array('RFQ', 'Vendor Quotation', 'Purchase Order', 'Vendor Invoice'), 'upload_label' => 'Attach procurement document'),
            array('module_key' => 'Inventory', 'module_name' => 'Inventory', 'record_types' => array('GRN', 'Delivery Challan', 'Quality Check', 'Stock Transfer'), 'upload_label' => 'Attach inventory document'),
            array('module_key' => 'AMSERP', 'module_name' => 'AMSERP', 'record_types' => array('Asset', 'Assignment', 'Maintenance', 'Damage/Lost', 'Retirement/Disposal'), 'upload_label' => 'Attach asset document'),
        );

        if ($this->tableExists('dms_erp_module_catalog') && !$this->isTableEmpty('dms_erp_module_catalog')) {
            try {
                $rows = $this->dmsDb()->table('dms_erp_module_catalog')
                    ->where('status', 'active')
                    ->orderBy('sort_order', 'ASC')
                    ->get()
                    ->getResultArray();
                $items = array();
                foreach ($rows as $row) {
                    $types = array();
                    if (!empty($row['record_types_json'])) {
                        $decoded = json_decode((string) $row['record_types_json'], true);
                        $types = is_array($decoded) ? $decoded : array();
                    }
                    $items[] = array(
                        'module_key' => (string) ($row['module_key'] ?? $row['module_name'] ?? ''),
                        'module_name' => (string) ($row['module_name'] ?? $row['module_key'] ?? ''),
                        'record_types' => $types,
                        'upload_label' => (string) ($row['upload_label'] ?? 'Attach document'),
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'DMS ERP module catalog failed: ' . $e->getMessage());
            }
        }

        return array('items' => ERPBaseModel::excludeInternalSharedModules($items));
    }

    /**
     * @param array $filters
     * @return array
     */
    public function getPanelData(array $filters)
    {
        $context = $this->normalizeContext($filters);
        if ($context['module_name'] === '' || $context['record_no'] === '') {
            return array('success' => false, 'message' => 'Module and record number are required.', 'context' => $context);
        }

        $linked = $this->getLinkedDocuments($context);
        $checklist = $this->getRequiredChecklist($context, $linked['document_types']);
        $summary = $this->getErpSummary($context);

        return array(
            'success' => true,
            'context' => $context,
            'record_summary' => $summary,
            'linked_documents' => $linked['items'],
            'linked_count' => count($linked['items']),
            'required_documents' => $checklist['items'],
            'completeness' => $checklist['completeness'],
            'pending_approval' => $linked['pending_approval'],
            'pending_signature' => $linked['pending_signature'],
            'restricted_count' => $linked['restricted_count'],
            'upload_defaults' => $this->getUploadDefaults($context, $checklist),
            'actions' => $this->getPanelActions($context),
            'module_catalog' => $this->getModuleCatalog(),
        );
    }

    /**
     * @param array $payload
     * @return array
     */
    public function linkDocument(array $payload)
    {
        $context = $this->normalizeContext($payload);
        $documentId = (int) ($payload['document_id'] ?? 0);
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'A valid document_id is required.');
        }
        if ($context['module_name'] === '' || $context['record_no'] === '') {
            return array('success' => false, 'message' => 'Module and record number are required.');
        }
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'dms_documents table is missing.');
        }

        try {
            $db = $this->dmsDb();
            $document = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($document)) {
                return array('success' => false, 'message' => 'Document not found.');
            }

            $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', array(
                'module_name' => $context['module_name'],
                'related_record_type' => $context['record_type'],
                'related_record_id' => ctype_digit($context['record_id']) ? (int) $context['record_id'] : null,
                'related_record_no' => $context['record_no'],
                'document_scope' => 'erp_record',
                'source_type' => (string) ($payload['source_type'] ?? 'erp'),
                'updated_at' => $this->nowDateTime(),
            )));

            $this->upsertLink($documentId, $context, array(
                'link_source' => (string) ($payload['link_source'] ?? 'manual'),
                'notes' => (string) ($payload['notes'] ?? ''),
            ));
            $this->updateRequiredDocumentStatus(array(
                'module_name' => $context['module_name'],
                'record_type' => $context['record_type'],
                'record_no' => $context['record_no'],
                'record_id' => $context['record_id'],
            ));

            $this->writeAttachmentEvent($context, $documentId, 'document_linked', 'Document linked to ERP record', array('payload' => $payload));
            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'module_name' => $context['module_name'],
                'action' => 'erp_record_linked',
                'description' => 'Document linked to ' . $context['module_name'] . ' record ' . $context['record_no'],
            ));

            return array('success' => true, 'message' => 'Document linked.', 'document_id' => $documentId, 'context' => $context);
        } catch (\Throwable $e) {
            log_message('error', 'DMS ERP link document failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to link document.');
        }
    }

    /**
     * @param array $payload
     * @return array
     */
    public function unlinkDocument(array $payload)
    {
        $context = $this->normalizeContext($payload);
        $documentId = (int) ($payload['document_id'] ?? 0);
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'A valid document_id is required.');
        }

        try {
            if ($this->tableExists('dms_erp_document_links')) {
                $this->dmsDb()->table('dms_erp_document_links')
                    ->where('document_id', $documentId)
                    ->where('module_name', $context['module_name'])
                    ->where('record_no', $context['record_no'])
                    ->update(array('link_status' => 'unlinked', 'unlinked_by' => $this->currentUserId(), 'unlinked_by_name' => $this->currentUserName(), 'unlinked_at' => $this->nowDateTime(), 'updated_at' => $this->nowDateTime()));
            }

            $this->writeAttachmentEvent($context, $documentId, 'document_unlinked', 'Document unlinked from ERP record', array('payload' => $payload));
            $this->writeAuditLog(array('document_id' => $documentId, 'module_name' => $context['module_name'], 'action' => 'erp_record_unlinked', 'description' => 'Document unlinked from ERP record ' . $context['record_no']));

            return array('success' => true, 'message' => 'Document unlinked.');
        } catch (\Throwable $e) {
            log_message('error', 'DMS ERP unlink document failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to unlink document.');
        }
    }

    /**
     * @param array $payload
     * @return array
     */
    public function registerExternalDocument(array $payload)
    {
        $context = $this->normalizeContext($payload);
        if ($context['module_name'] === '' || $context['record_no'] === '') {
            return array('success' => false, 'message' => 'Module and record number are required.');
        }

        $title = trim((string) ($payload['title'] ?? $payload['document_title'] ?? ''));
        if ($title === '') {
            $title = trim($context['record_no'] . ' ' . (string) ($payload['document_type'] ?? 'Document'));
        }

        $upload = new UploadDocumentsModel();
        $save = $upload->saveDocumentMetadata(array_merge($payload, array(
            'title' => $title,
            'document_scope' => 'erp_record',
            'source_type' => (string) ($payload['source_type'] ?? 'api'),
            'module_name' => $context['module_name'],
            'related_record_type' => $context['record_type'],
            'related_record_id' => $context['record_id'],
            'related_record_no' => $context['record_no'],
            'linked_record_id' => $context['record_no'],
            'status' => (string) ($payload['status'] ?? 'Draft'),
        )));

        if (empty($save['success'])) {
            return $save;
        }

        $documentId = (int) ($save['document_id'] ?? 0);
        if ($documentId > 0) {
            $this->upsertLink($documentId, $context, array('link_source' => 'api_register', 'notes' => (string) ($payload['notes'] ?? '')));
            $this->writeAttachmentEvent($context, $documentId, 'external_document_registered', 'External module registered document metadata', array('payload' => $payload));
        }

        return array('success' => true, 'message' => 'External document registered.', 'document_id' => $documentId, 'context' => $context);
    }

    /**
     * @param array $context
     * @return array
     */
    public function getLinkedDocuments(array $context)
    {
        $context = $this->normalizeContext($context);
        $items = array();
        $types = array();
        $seen = array();
        $pendingApproval = 0;
        $pendingSignature = 0;
        $restricted = 0;

        if (!$this->tableExists('dms_documents')) {
            return array('items' => array(), 'document_types' => array(), 'pending_approval' => 0, 'pending_signature' => 0, 'restricted_count' => 0);
        }

        try {
            $rows = $this->dmsDb()->table('dms_documents')
                ->groupStart()
                    ->where('related_record_no', $context['record_no'])
                    ->orWhere('related_record_id', $context['record_id'] !== '' ? $context['record_id'] : $context['record_no'])
                ->groupEnd()
                ->where('module_name', $context['module_name'])
                ->where('deleted_at', null)
                ->orderBy('updated_at', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id > 0) {
                    $seen[$id] = true;
                }
                $type = (string) ($row['document_type'] ?? 'Document');
                $types[] = $type;
                if (stripos((string) ($row['approval_status'] ?? ''), 'pending') !== false) {
                    $pendingApproval++;
                }
                if (stripos((string) ($row['esign_status'] ?? ''), 'pending') !== false || stripos((string) ($row['esign_status'] ?? ''), 'sent') !== false) {
                    $pendingSignature++;
                }
                if (in_array(strtolower((string) ($row['security_level'] ?? $row['confidentiality'] ?? '')), array('restricted', 'confidential'), true)) {
                    $restricted++;
                }
                $items[] = $this->formatAttachmentDocument($row, 'dms_documents');
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS ERP linked documents query failed: ' . $e->getMessage());
        }

        if ($this->tableExists('dms_erp_document_links')) {
            try {
                $rows = $this->dmsDb()->table('dms_erp_document_links l')
                    ->select('l.*, d.document_no, d.document_title, d.file_name, d.document_type, d.status, d.lifecycle_status, d.approval_status, d.esign_status, d.security_level, d.confidentiality, d.updated_at, d.created_at')
                    ->join('dms_documents d', 'd.id = l.document_id', 'left')
                    ->where('l.module_name', $context['module_name'])
                    ->where('l.record_no', $context['record_no'])
                    ->where('l.link_status', 'active')
                    ->orderBy('l.updated_at', 'DESC')
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $id = (int) ($row['document_id'] ?? 0);
                    if ($id > 0 && isset($seen[$id])) {
                        continue;
                    }
                    $type = (string) ($row['document_type'] ?? 'Document');
                    $types[] = $type;
                    $items[] = $this->formatAttachmentDocument($row, 'dms_erp_document_links');
                }
            } catch (\Throwable $e) {
                log_message('error', 'DMS ERP document links query failed: ' . $e->getMessage());
            }
        }

        return array(
            'items' => $items,
            'document_types' => array_values(array_unique(array_filter($types))),
            'pending_approval' => $pendingApproval,
            'pending_signature' => $pendingSignature,
            'restricted_count' => $restricted,
        );
    }

    /**
     * @param int   $documentId
     * @param array $context
     * @param array $extra
     * @return array
     */
    public function upsertLink($documentId, array $context, array $extra = array())
    {
        $documentId = (int) $documentId;
        $context = $this->normalizeContext($context);
        if ($documentId <= 0 || !$this->tableExists('dms_erp_document_links')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'Required ERP attachment table missing. Demo success is disabled.');
        }

        try {
            $now = $this->nowDateTime();
            $db = $this->dmsDb();
            $existing = $db->table('dms_erp_document_links')
                ->where('document_id', $documentId)
                ->where('module_name', $context['module_name'])
                ->where('record_no', $context['record_no'])
                ->get()
                ->getRowArray();
            $row = array(
                'document_id' => $documentId,
                'module_name' => $context['module_name'],
                'record_type' => $context['record_type'],
                'record_id' => $context['record_id'],
                'record_no' => $context['record_no'],
                'record_title' => $context['record_title'],
                'source_context' => (string) ($extra['link_source'] ?? 'dms'),
                'link_status' => 'active',
                'notes' => (string) ($extra['notes'] ?? ''),
                'updated_at' => $now,
            );
            $row = $this->filterExistingColumns('dms_erp_document_links', $row);
            if (!empty($existing)) {
                $db->table('dms_erp_document_links')->where('id', (int) $existing['id'])->update($row);
            } else {
                $row['linked_by'] = $this->currentUserId();
                $row['linked_by_name'] = $this->currentUserName();
                $row['linked_at'] = $now;
                $row['created_at'] = $now;
                $db->table('dms_erp_document_links')->insert($this->filterExistingColumns('dms_erp_document_links', $row));
            }

            return array('success' => true);
        } catch (\Throwable $e) {
            log_message('error', 'DMS ERP upsert link failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to write ERP link.');
        }
    }

    /**
     * @param array $context
     * @param string $eventType
     * @return array
     */
    public function writeAttachmentEvent(array $context, $documentId, $eventType, $description, array $payload = array())
    {
        if (!$this->tableExists('dms_erp_attachment_events')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'Required ERP attachment table missing. Demo success is disabled.');
        }

        $context = $this->normalizeContext($context);
        try {
            $this->dmsDb()->table('dms_erp_attachment_events')->insert($this->filterExistingColumns('dms_erp_attachment_events', array(
                'document_id' => (int) $documentId > 0 ? (int) $documentId : null,
                'module_name' => $context['module_name'],
                'record_type' => $context['record_type'],
                'record_id' => $context['record_id'],
                'record_no' => $context['record_no'],
                'event_type' => (string) $eventType,
                'event_description' => (string) $description,
                'event_payload_json' => json_encode($payload),
                'performed_by' => $this->currentUserId(),
                'performed_by_name' => $this->currentUserName(),
                'created_at' => $this->nowDateTime(),
            )));

            return array('success' => true);
        } catch (\Throwable $e) {
            log_message('error', 'DMS ERP attachment event failed: ' . $e->getMessage());
            return array('success' => false);
        }
    }

    /**
     * @param array $context
     * @return array
     */
    private function getErpSummary(array $context)
    {
        if (class_exists('\\App\\Services\\Dms\\DmsErpRecordService')) {
            try {
                $svc = new \App\Services\Dms\DmsErpRecordService();
                return $svc->getRecordSummary($context['module_name'], $context['record_no'], $context['record_type']);
            } catch (\Throwable $e) {
                log_message('error', 'DMS ERP summary service failed: ' . $e->getMessage());
            }
        }

        return array('found' => false, 'module' => $context['module_name'], 'record_no' => $context['record_no'], 'record_type' => $context['record_type'], 'record_title' => $context['record_title'], 'source' => 'context');
    }

    /**
     * @param array $context
     * @param array $foundTypes
     * @return array
     */
    private function getRequiredChecklist(array $context, array $foundTypes)
    {
        $rules = $this->getRequiredRules($context['module_name'], $context['record_type']);
        $items = array();
        $required = 0;
        $available = 0;
        $foundLower = array();
        foreach ($foundTypes as $type) {
            $foundLower[] = strtolower(trim((string) $type));
        }

        foreach ($rules as $rule) {
            $isRequired = (int) ($rule['is_required'] ?? 1) === 1;
            if ($isRequired) {
                $required++;
            }
            $type = (string) ($rule['document_type'] ?? 'Document');
            $label = (string) ($rule['document_label'] ?? $type);
            $matched = false;
            foreach ($foundLower as $found) {
                if ($found !== '' && (strpos($found, strtolower($type)) !== false || strpos(strtolower($type), $found) !== false)) {
                    $matched = true;
                    break;
                }
            }
            if ($matched) {
                $available++;
            }
            $items[] = array(
                'rule_id' => (int) ($rule['id'] ?? 0),
                'document_type' => $type,
                'document_label' => $label,
                'is_required' => $isRequired ? 1 : 0,
                'status' => $matched ? 'available' : ($isRequired ? 'missing' : 'optional'),
                'workflow_required' => (int) ($rule['workflow_required'] ?? 0),
                'esign_required' => (int) ($rule['esign_required'] ?? 0),
                'security_level' => (string) ($rule['security_level'] ?? 'internal'),
                'sort_order' => (int) ($rule['sort_order'] ?? 0),
            );
        }

        if (empty($rules)) {
            $items[] = array('rule_id' => 0, 'document_type' => 'General Document', 'document_label' => 'General Document', 'is_required' => 0, 'status' => !empty($foundTypes) ? 'available' : 'optional', 'workflow_required' => 0, 'esign_required' => 0, 'security_level' => 'internal', 'sort_order' => 0);
        }

        return array(
            'items' => $items,
            'completeness' => array(
                'score' => $required > 0 ? (int) round(($available / $required) * 100) : (!empty($foundTypes) ? 100 : 0),
                'required' => $required,
                'available' => $available,
                'missing' => max(0, $required - $available),
            ),
        );
    }

    /**
     * @param string $module
     * @param string $recordType
     * @return array
     */
    private function getRequiredRules($module, $recordType)
    {
        if (!$this->tableExists('dms_required_document_rules')) {
            return array();
        }
        try {
            $builder = $this->dmsDb()->table('dms_required_document_rules')
                ->where('module_name', $module)
                ->where('status', 'active')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC');
            if ($recordType !== '') {
                $builder->groupStart()
                    ->where('record_type', $recordType)
                    ->orWhere('record_type', '')
                    ->orWhere('record_type', null)
                    ->groupEnd();
            }
            return $builder->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS ERP required rules failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param array $context
     * @param array $checklist
     * @return array
     */
    private function getUploadDefaults(array $context, array $checklist)
    {
        $nextMissing = null;
        foreach (($checklist['items'] ?? array()) as $item) {
            if (($item['status'] ?? '') === 'missing') {
                $nextMissing = $item;
                break;
            }
        }
        if ($nextMissing === null && !empty($checklist['items'][0])) {
            $nextMissing = $checklist['items'][0];
        }

        return array(
            'document_scope' => 'erp_record',
            'source_type' => 'erp',
            'module_name' => $context['module_name'],
            'related_record_type' => $context['record_type'],
            'related_record_id' => $context['record_id'],
            'related_record_no' => $context['record_no'],
            'linked_record_id' => $context['record_no'],
            'document_type' => (string) ($nextMissing['document_type'] ?? 'General Document'),
            'title' => trim($context['record_no'] . ' - ' . (string) ($nextMissing['document_label'] ?? 'Document')),
            'security_level' => (string) ($nextMissing['security_level'] ?? 'internal'),
            'send_approval' => !empty($nextMissing['workflow_required']) ? '1' : '0',
            'request_esign' => !empty($nextMissing['esign_required']) ? '1' : '0',
        );
    }

    /**
     * @param array $context
     * @return array
     */
    private function getPanelActions(array $context)
    {
        $query = http_build_query(array(
            'module' => $context['module_name'],
            'record_type' => $context['record_type'],
            'record_id' => $context['record_id'] !== '' ? $context['record_id'] : $context['record_no'],
            'record_no' => $context['record_no'],
            'document_scope' => 'erp_record',
            'source_type' => 'erp',
        ));

        return array(
            'panel_data' => 'erp/attachments/panel-data?' . $query,
            'upload_center' => 'page/upload-center?' . $query,
            'document_library' => 'page/document-library?' . $query,
            'attach_existing' => 'erp/attachments/link',
            'register_external' => 'erp/attachments/register-external',
        );
    }

    /**
     * @param array  $row
     * @param string $source
     * @return array
     */
    private function formatAttachmentDocument(array $row, $source)
    {
        $id = (int) ($row['document_id'] ?? $row['id'] ?? 0);
        $title = (string) ($row['document_title'] ?? $row['title'] ?? $row['file_name'] ?? 'Document');

        return array(
            'document_id' => $id,
            'id' => $id,
            'document_no' => (string) ($row['document_no'] ?? ''),
            'title' => $title,
            'file_name' => (string) ($row['file_name'] ?? ''),
            'document_type' => (string) ($row['document_type'] ?? 'Document'),
            'status' => (string) ($row['status'] ?? ''),
            'lifecycle_status' => (string) ($row['lifecycle_status'] ?? ''),
            'approval_status' => (string) ($row['approval_status'] ?? ''),
            'esign_status' => (string) ($row['esign_status'] ?? ''),
            'security_level' => (string) ($row['security_level'] ?? $row['confidentiality'] ?? 'internal'),
            'updated_at' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
            'source' => $source,
            'preview_url' => $id > 0 ? 'document-vault/view/' . $id : '',
            'download_url' => $id > 0 ? 'document-vault/file/' . $id : '',
        );
    }

    /**
     * @param array $data
     * @return array
     */
    private function normalizeContext(array $data)
    {
        $module = trim((string) ($data['module_name'] ?? $data['module'] ?? ''));
        $module = $this->normalizeModuleName($module);
        $recordNo = trim((string) ($data['record_no'] ?? $data['related_record_no'] ?? $data['linked_record_id'] ?? ''));
        $recordId = trim((string) ($data['record_id'] ?? $data['related_record_id'] ?? ''));
        if ($recordNo === '' && $recordId !== '') {
            $recordNo = $recordId;
        }
        if ($recordId === '' && $recordNo !== '') {
            $recordId = $recordNo;
        }

        return array(
            'module_name' => $module,
            'record_type' => trim((string) ($data['record_type'] ?? $data['related_record_type'] ?? 'ERP Record')),
            'record_id' => $recordId,
            'record_no' => $recordNo,
            'record_title' => trim((string) ($data['record_title'] ?? $data['linked_record_label'] ?? $recordNo)),
        );
    }

    /**
     * @param string $module
     * @return string
     */
    private function normalizeModuleName($module)
    {
        $module = trim((string) $module);
        $lower = strtolower($module);
        $map = array(
            'hr' => 'HRMS',
            'hrms' => 'HRMS',
            'finance' => 'Finance',
            'procurement' => 'Procurement',
            'inventory' => 'Inventory',
            'asset' => 'AMSERP',
            'assets' => 'AMSERP',
            'asset management' => 'AMSERP',
            'amserp' => 'AMSERP',
        );

        return isset($map[$lower]) ? $map[$lower] : $module;
    }
}
