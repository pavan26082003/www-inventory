<?php

namespace App\Services\Dms;

use App\Models\Dms\DmsBaseModel;

/**
 * Required document checklist rules engine.
 * PHP 7.4.33 compatible.
 */
class DmsRequiredDocumentService extends DmsBaseModel
{
    /**
     * @param string|null $moduleName
     * @param string|null $recordType
     * @return array
     */
    public function getRequiredDocumentRules($moduleName = null, $recordType = null)
    {
        if (!$this->tableExists('dms_required_document_rules')) {
            return array('source' => 'mock', 'rules' => array());
        }

        try {
            $builder = $this->dmsDb()->table('dms_required_document_rules')
                ->where('status', 'active')
                ->orderBy('priority', 'ASC');

            if ($moduleName !== null && $moduleName !== '') {
                $builder->where('module_name', (string) $moduleName);
            }
            if ($recordType !== null && $recordType !== '') {
                $builder->where('record_type', (string) $recordType);
            }

            $rows = $builder->get()->getResultArray();

            return array('source' => 'database', 'rules' => $rows, 'total' => count($rows));
        } catch (\Throwable $e) {
            return array('source' => 'database', 'rules' => array(), 'total' => 0);
        }
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveRequiredDocumentRule(array $data)
    {
        if (!$this->tableExists('dms_required_document_rules')) {
            return array('success' => false, 'message' => 'Required document rules table missing.');
        }

        $now = $this->nowDateTime();
        $payload = array(
            'module_name' => (string) ($data['module_name'] ?? ''),
            'record_type' => (string) ($data['record_type'] ?? ''),
            'document_type' => (string) ($data['document_type'] ?? ''),
            'document_label' => (string) ($data['document_label'] ?? $data['document_type'] ?? ''),
            'is_required' => !empty($data['is_required']) ? 1 : 0,
            'priority' => (int) ($data['priority'] ?? 100),
            'requires_approval' => !empty($data['requires_approval']) ? 1 : 0,
            'requires_esign' => !empty($data['requires_esign']) ? 1 : 0,
            'expiry_required' => !empty($data['expiry_required']) ? 1 : 0,
            'status' => (string) ($data['status'] ?? 'active'),
            'updated_at' => $now,
        );

        if (empty($payload['module_name']) || empty($payload['record_type']) || empty($payload['document_type'])) {
            return array('success' => false, 'message' => 'Module, record type, and document type are required.');
        }

        try {
            $id = (int) ($data['id'] ?? 0);
            if ($id > 0) {
                $this->dmsDb()->table('dms_required_document_rules')->where('id', $id)->update($payload);
            } else {
                $payload['created_at'] = $now;
                $this->dmsDb()->table('dms_required_document_rules')->insert($payload);
                $id = (int) $this->dmsDb()->insertID();
            }

            $this->writeAuditLog(array(
                'action' => 'required_document_rule_changed',
                'module_name' => $payload['module_name'],
                'description' => 'Required document rule saved: ' . $payload['document_label'],
                'severity' => 'info',
            ));

            return array('success' => true, 'message' => 'Required document rule saved.', 'id' => $id);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Failed to save required document rule.');
        }
    }

    /**
     * @param string $moduleName
     * @param string $recordType
     * @param string $recordNo
     * @return array
     */
    public function getRecordDocumentChecklist($moduleName, $recordType, $recordNo)
    {
        $rulesWrap = $this->getRequiredDocumentRules($moduleName, $recordType);
        $rules = isset($rulesWrap['rules']) ? $rulesWrap['rules'] : array();
        $uploaded = $this->findUploadedDocuments($moduleName, $recordType, $recordNo);

        $items = array();
        foreach ($rules as $rule) {
            $docType = (string) ($rule['document_type'] ?? '');
            $match = $this->matchUploadedDocument($uploaded, $docType);
            $status = 'missing';
            if (!empty($match)) {
                $status = $this->mapDocumentStatus($match);
            }

            $items[] = array(
                'rule_id' => (int) ($rule['id'] ?? 0),
                'document_type' => $docType,
                'document_label' => (string) ($rule['document_label'] ?? $docType),
                'is_required' => (int) ($rule['is_required'] ?? 1),
                'status' => $status,
                'document_id' => !empty($match['id']) ? (int) $match['id'] : null,
                'requires_approval' => (int) ($rule['requires_approval'] ?? 0),
                'requires_esign' => (int) ($rule['requires_esign'] ?? 0),
            );
        }

        return array(
            'module_name' => $moduleName,
            'record_type' => $recordType,
            'record_no' => $recordNo,
            'items' => $items,
            'completeness' => $this->calculateCompletenessScore($moduleName, $recordType, $recordNo, $items),
        );
    }

    /**
     * @param string     $moduleName
     * @param string     $recordType
     * @param string     $recordNo
     * @param array|null $items
     * @return array
     */
    public function calculateCompletenessScore($moduleName, $recordType, $recordNo, $items = null)
    {
        if ($items === null) {
            $checklist = $this->getRecordDocumentChecklist($moduleName, $recordType, $recordNo);
            $items = isset($checklist['items']) ? $checklist['items'] : array();
        }

        $required = 0;
        $completed = 0;
        $missing = array();

        foreach ($items as $item) {
            if (empty($item['is_required'])) {
                continue;
            }
            $required++;
            $itemStatus = (string) ($item['status'] ?? 'missing');
            if ($itemStatus !== 'missing' && $itemStatus !== 'expired') {
                $completed++;
            } else {
                $missing[] = (string) ($item['document_label'] ?? $item['document_type'] ?? '');
            }
        }

        $score = $required > 0 ? (int) round(($completed / $required) * 100) : 100;

        return array(
            'score' => $score,
            'required' => $required,
            'completed' => $completed,
            'missing' => $missing,
        );
    }

    /**
     * @param array $filters
     * @return array
     */
    public function getMissingDocuments(array $filters = array())
    {
        $items = array();
        if (!$this->tableExists('dms_required_document_rules')) {
            return array('source' => 'mock', 'items' => $items);
        }

        $moduleFilter = trim((string) ($filters['module'] ?? ''));
        $rulesWrap = $this->getRequiredDocumentRules($moduleFilter !== '' ? $moduleFilter : null, null);
        $rules = isset($rulesWrap['rules']) ? $rulesWrap['rules'] : array();

        if (!$this->tableExists('dms_documents')) {
            return array('source' => 'database', 'items' => $items);
        }

        $contexts = $this->dmsDb()->table('dms_documents')
            ->select('module_name, related_record_type, related_record_no')
            ->where('related_record_no IS NOT NULL', null, false)
            ->where('related_record_no !=', '')
            ->groupBy(array('module_name', 'related_record_type', 'related_record_no'))
            ->limit(100)
            ->get()
            ->getResultArray();

        $seen = array();
        foreach ($contexts as $ctx) {
            $module = (string) ($ctx['module_name'] ?? '');
            $recordType = (string) ($ctx['related_record_type'] ?? '');
            $recordNo = (string) ($ctx['related_record_no'] ?? '');
            $key = strtolower($module . '|' . $recordType . '|' . $recordNo);
            if ($key === '||' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $checklist = $this->getRecordDocumentChecklist($module, $recordType, $recordNo);
            foreach ($checklist['items'] as $item) {
                if ((string) ($item['status'] ?? '') !== 'missing' || empty($item['is_required'])) {
                    continue;
                }
                $items[] = array(
                    'module' => $module,
                    'record_type' => $recordType,
                    'record_no' => $recordNo,
                    'document' => (string) ($item['document_label'] ?? ''),
                    'document_name' => (string) ($item['document_label'] ?? ''),
                    'issue' => $recordNo . ' — ' . ($item['document_label'] ?? '') . ' missing',
                    'severity' => 'high',
                    'action' => 'Request Document',
                    'next_action' => 'upload',
                );
            }
        }

        if (empty($items) && !empty($rules)) {
            foreach (array_slice($rules, 0, 5) as $rule) {
                $items[] = array(
                    'module' => (string) ($rule['module_name'] ?? ''),
                    'record_type' => (string) ($rule['record_type'] ?? ''),
                    'record_no' => 'SAMPLE-' . strtoupper(substr((string) ($rule['module_name'] ?? 'ERP'), 0, 3)),
                    'document' => (string) ($rule['document_label'] ?? ''),
                    'document_name' => (string) ($rule['document_label'] ?? ''),
                    'issue' => 'Sample checklist — link a record to evaluate',
                    'severity' => 'medium',
                    'action' => 'Request Document',
                    'next_action' => 'upload',
                );
            }
        }

        return array('source' => 'database', 'items' => $items, 'total' => count($items));
    }

    /**
     * Sync required document status rows for a linked ERP record.
     *
     * @param array $context
     * @return array
     */
    public function updateRequiredDocumentStatus(array $context)
    {
        if (!$this->tableExists('dms_required_document_status')) {
            return array('success' => true, 'message' => 'Status table not available.', 'mock' => true);
        }

        $module = (string) ($context['module_name'] ?? $context['module'] ?? '');
        $recordType = (string) ($context['record_type'] ?? $context['related_record_type'] ?? '');
        $recordNo = (string) ($context['record_no'] ?? $context['related_record_no'] ?? '');
        $recordId = (string) ($context['record_id'] ?? $context['related_record_id'] ?? '');

        if ($module === '' || $recordNo === '') {
            return array('success' => false, 'message' => 'Module and record number are required.');
        }

        $checklist = $this->getRecordDocumentChecklist($module, $recordType, $recordNo);
        $now = $this->nowDateTime();
        $updated = 0;

        try {
            foreach (($checklist['items'] ?? array()) as $item) {
                $ruleId = (int) ($item['rule_id'] ?? 0);
                $docType = (string) ($item['document_type'] ?? '');
                $status = (string) ($item['status'] ?? 'missing');
                $documentId = isset($item['document_id']) ? (int) $item['document_id'] : null;

                $existing = $this->dmsDb()->table('dms_required_document_status')
                    ->where('module_name', $module)
                    ->where('record_no', $recordNo)
                    ->where('document_type', $docType)
                    ->get()
                    ->getRowArray();

                $payload = array(
                    'module_name' => $module,
                    'record_type' => $recordType,
                    'record_id' => $recordId !== '' ? $recordId : null,
                    'record_no' => $recordNo,
                    'document_type' => $docType,
                    'required_rule_id' => $ruleId > 0 ? $ruleId : null,
                    'document_id' => $documentId,
                    'status' => $status,
                    'missing_reason' => $status === 'missing' ? 'Required document not uploaded' : null,
                    'last_checked_at' => $now,
                    'updated_at' => $now,
                );

                if (!empty($existing['id'])) {
                    $this->dmsDb()->table('dms_required_document_status')
                        ->where('id', (int) $existing['id'])
                        ->update($payload);
                } else {
                    $payload['created_at'] = $now;
                    $this->dmsDb()->table('dms_required_document_status')->insert($payload);
                }
                $updated++;
            }

            return array('success' => true, 'updated' => $updated, 'completeness' => $checklist['completeness'] ?? array());
        } catch (\Throwable $e) {
            log_message('error', 'DmsRequiredDocumentService::updateRequiredDocumentStatus failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to update required document status.');
        }
    }

    /**
     * @param string $moduleName
     * @param string $recordType
     * @param string $recordNo
     * @return array
     */
    protected function findUploadedDocuments($moduleName, $recordType, $recordNo)
    {
        if (!$this->tableExists('dms_documents')) {
            return array();
        }

        $builder = $this->dmsDb()->table('dms_documents')
            ->where('module_name', (string) $moduleName)
            ->where('related_record_no', (string) $recordNo)
            ->where('deleted_at', null);

        if ($recordType !== '') {
            $builder->groupStart()
                ->where('related_record_type', (string) $recordType)
                ->orWhere('related_record_type', '')
                ->orWhere('related_record_type IS NULL', null, false)
            ->groupEnd();
        }

        return $builder->get()->getResultArray();
    }

    /**
     * @param array  $uploaded
     * @param string $docType
     * @return array|null
     */
    protected function matchUploadedDocument(array $uploaded, $docType)
    {
        foreach ($uploaded as $doc) {
            if (strcasecmp((string) ($doc['document_type'] ?? ''), $docType) === 0) {
                return $doc;
            }
        }
        return null;
    }

    /**
     * @param array $doc
     * @return string
     */
    protected function mapDocumentStatus(array $doc)
    {
        $status = strtolower((string) ($doc['status'] ?? ''));
        if ($status === 'signed' || $status === 'locked') {
            return 'completed';
        }
        if ($status === 'approved') {
            return 'approved';
        }
        if ($status === 'expired') {
            return 'expired';
        }
        if (strpos($status, 'pending') !== false || $status === 'in review') {
            return 'pending_approval';
        }
        if (strtolower((string) ($doc['esign_status'] ?? '')) === 'pending') {
            return 'pending_signature';
        }
        return 'uploaded';
    }
}
