<?php

namespace App\Models\Dms;


/**
 * Phase 6: permissions, storage, email queue, required document rules.
 * PHP 7.4.33 compatible.
 */
class Phase6SecurityModel extends DmsBaseModel
{
    /**
     * @return array
     */
    public function getPermissionRules()
    {
        if (!$this->tableExists('dms_permission_rules')) {
            return array('source' => 'database', 'rules' => array(), 'total' => 0, 'disabled' => true, 'message' => 'dms_permission_rules table missing.');
        }

        try {
            $rows = $this->dmsDb()->table('dms_permission_rules')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            return array('source' => 'database', 'rules' => $rows, 'total' => count($rows));
        } catch (\Throwable $e) {
            return array('source' => 'database', 'rules' => array(), 'total' => 0);
        }
    }

    /**
     * @param array $data
     * @return array
     */
    public function savePermissionRule(array $data)
    {
        if (!$this->tableExists('dms_permission_rules')) {
            return array('success' => false, 'message' => 'Permission rules table missing.');
        }

        $now = $this->nowDateTime();
        $payload = array(
            'rule_name' => (string) ($data['rule_name'] ?? 'Rule'),
            'module_name' => (string) ($data['module_name'] ?? ''),
            'document_type' => (string) ($data['document_type'] ?? ''),
            'confidentiality' => (string) ($data['confidentiality'] ?? ''),
            'role_key' => (string) ($data['role_key'] ?? ''),
            'department' => (string) ($data['department'] ?? ''),
            'branch' => (string) ($data['branch'] ?? ''),
            'can_view' => !empty($data['can_view']) ? 1 : 0,
            'can_download' => !empty($data['can_download']) ? 1 : 0,
            'can_share' => !empty($data['can_share']) ? 1 : 0,
            'can_approve' => !empty($data['can_approve']) ? 1 : 0,
            'can_sign' => !empty($data['can_sign']) ? 1 : 0,
            'can_manage' => !empty($data['can_manage']) ? 1 : 0,
            'status' => (string) ($data['status'] ?? 'active'),
            'updated_at' => $now,
        );

        try {
            $id = (int) ($data['id'] ?? 0);
            if ($id > 0) {
                $this->dmsDb()->table('dms_permission_rules')->where('id', $id)->update($payload);
            } else {
                $payload['created_at'] = $now;
                $this->dmsDb()->table('dms_permission_rules')->insert($payload);
                $id = (int) $this->dmsDb()->insertID();
            }

            $this->writeAuditLog(array(
                'action' => 'setting_changed',
                'description' => 'Permission rule saved: ' . $payload['rule_name'],
                'severity' => 'info',
            ));

            return array('success' => true, 'message' => 'Permission rule saved.', 'id' => $id);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Failed to save permission rule.');
        }
    }

    /**
     * @param string|null $status
     * @return array
     */
    public function getEmailQueue($status = null)
    {
        if (!$this->tableExists('dms_email_queue')) {
            return array(
                'source' => 'database',
                'items' => array(),
                'counts' => array('pending' => 0, 'sent' => 0, 'failed' => 0),
                'disabled' => true,
                'message' => 'dms_email_queue table missing.',
            );
        }

        try {
            $builder = $this->dmsDb()->table('dms_email_queue')->orderBy('created_at', 'DESC')->limit(100);
            if ($status !== null && $status !== '') {
                $builder->where('status', (string) $status);
            }
            $rows = $builder->get()->getResultArray();

            $counts = array('pending' => 0, 'sent' => 0, 'failed' => 0, 'cancelled' => 0);
            foreach ($this->dmsDb()->table('dms_email_queue')->select('status, COUNT(*) AS cnt')->groupBy('status')->get()->getResultArray() as $c) {
                $key = strtolower((string) ($c['status'] ?? ''));
                if (isset($counts[$key])) {
                    $counts[$key] = (int) ($c['cnt'] ?? 0);
                }
            }

            return array('source' => 'database', 'items' => $rows, 'counts' => $counts, 'total' => count($rows));
        } catch (\Throwable $e) {
            return array('source' => 'database', 'items' => array(), 'counts' => array(), 'total' => 0);
        }
    }

    /**
     * @param array $data
     * @return array
     */
    public function emailQueueAction(array $data)
    {
        $id = (int) ($data['id'] ?? 0);
        $action = strtolower(trim((string) ($data['action'] ?? '')));
        if ($id <= 0 || $action === '') {
            return array('success' => false, 'message' => 'Email queue action requires id and action.');
        }

        $notify = $this;
        if ($action === 'resend') {
            if (!$this->tableExists('dms_email_queue')) {
                return array('success' => false, 'disabled' => true, 'message' => 'dms_email_queue table missing. Placeholder resend is disabled.');
            }
            $this->dmsDb()->table('dms_email_queue')->where('id', $id)->update(array(
                'status' => 'pending',
                'updated_at' => $this->nowDateTime(),
            ));
            return array('success' => true, 'message' => 'Email re-queued as pending for the next delivery worker run.');
        }
        if ($action === 'cancel') {
            $this->dmsDb()->table('dms_email_queue')->where('id', $id)->update(array(
                'status' => 'cancelled',
                'updated_at' => $this->nowDateTime(),
            ));
            return array('success' => true, 'message' => 'Email cancelled.');
        }
        if ($action === 'mark_sent') {
            $notify->markEmailSent($id);
            return array('success' => true, 'message' => 'Email marked sent.');
        }

        return array('success' => false, 'message' => 'Unknown email queue action.');
    }

    /**
     * @return array
     */
    public function getStorageSummary()
    {
        $summary = array(
            'total_files' => 0,
            'total_bytes' => 0,
            'total_storage_mb' => 0,
            'archived_files' => 0,
            'missing_physical_files' => 0,
            'failed_previews' => 0,
        );

        if (!$this->tableExists('dms_documents')) {
            return array('source' => 'database', 'summary' => $summary, 'disabled' => true, 'message' => 'dms_documents table missing.');
        }

        try {
            $rows = $this->dmsDb()->table('dms_documents')
                ->select('id, file_path, file_size, status, deleted_at')
                ->where('deleted_at', null)
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $summary['total_files']++;
                $summary['total_bytes'] += (int) ($row['file_size'] ?? 0);
                if (strcasecmp((string) ($row['status'] ?? ''), 'Archived') === 0) {
                    $summary['archived_files']++;
                }
                $info = $this->resolveFileAbsolutePath((string) ($row['file_path'] ?? ''));
                if ($info === '' || !is_file($info)) {
                    $summary['missing_physical_files']++;
                    $summary['failed_previews']++;
                }
            }

            $summary['total_storage_mb'] = round($summary['total_bytes'] / (1024 * 1024), 2);

            return array(
                'source' => 'database',
                'summary' => $summary,
                'by_module' => $this->getStorageByModule(),
                'large_files' => $this->getLargeFiles(5),
                'missing_files' => $this->getMissingPhysicalFiles(10),
            );
        } catch (\Throwable $e) {
            return array('source' => 'database', 'summary' => $summary);
        }
    }

    /**
     * @return array
     */
    public function getStorageByModule()
    {
        if (!$this->tableExists('dms_documents')) {
            return array();
        }

        $rows = $this->dmsDb()->table('dms_documents')
            ->select('module_name, COUNT(*) AS file_count, SUM(file_size) AS total_bytes')
            ->where('deleted_at', null)
            ->groupBy('module_name')
            ->orderBy('total_bytes', 'DESC')
            ->get()
            ->getResultArray();

        $items = array();
        foreach ($rows as $row) {
            $items[] = array(
                'module' => (string) ($row['module_name'] ?? 'Unknown'),
                'file_count' => (int) ($row['file_count'] ?? 0),
                'total_mb' => round(((int) ($row['total_bytes'] ?? 0)) / (1024 * 1024), 2),
            );
        }

        return $items;
    }

    /**
     * @param int $limit
     * @return array
     */
    public function getLargeFiles($limit = 10)
    {
        if (!$this->tableExists('dms_documents')) {
            return array();
        }

        $rows = $this->dmsDb()->table('dms_documents')
            ->select('id, document_title, file_name, file_size, module_name')
            ->where('deleted_at', null)
            ->orderBy('file_size', 'DESC')
            ->limit(max(1, (int) $limit))
            ->get()
            ->getResultArray();

        $items = array();
        foreach ($rows as $row) {
            $items[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'title' => (string) ($row['document_title'] ?? $row['file_name'] ?? ''),
                'module' => (string) ($row['module_name'] ?? ''),
                'size_mb' => round(((int) ($row['file_size'] ?? 0)) / (1024 * 1024), 2),
            );
        }

        return $items;
    }

    /**
     * @param int $limit
     * @return array
     */
    public function getMissingPhysicalFiles($limit = 20)
    {
        if (!$this->tableExists('dms_documents')) {
            return array();
        }

        $rows = $this->dmsDb()->table('dms_documents')
            ->select('id, document_title, file_name, file_path, module_name')
            ->where('deleted_at', null)
            ->where('file_path IS NOT NULL', null, false)
            ->where('file_path !=', '')
            ->limit(200)
            ->get()
            ->getResultArray();

        $items = array();
        foreach ($rows as $row) {
            $abs = $this->resolveFileAbsolutePath((string) ($row['file_path'] ?? ''));
            if ($abs !== '' && is_file($abs)) {
                continue;
            }
            $items[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'title' => (string) ($row['document_title'] ?? $row['file_name'] ?? ''),
                'module' => (string) ($row['module_name'] ?? ''),
                'file_path' => (string) ($row['file_path'] ?? ''),
            );
            if (count($items) >= $limit) {
                break;
            }
        }

        return $items;
    }

    /**
     * @param string|null $moduleName
     * @param string|null $recordType
     * @return array
     */
    public function getRequiredDocumentRules($module = '', $recordType = '')
    {
        return parent::getRequiredDocumentRules((string) $module, (string) $recordType);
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

        $module = trim((string) ($data['module_name'] ?? $data['module'] ?? ''));
        $documentType = trim((string) ($data['document_type'] ?? ''));
        $documentLabel = trim((string) ($data['document_label'] ?? $data['label'] ?? $documentType));

        if ($module === '' || $documentType === '') {
            return array('success' => false, 'message' => 'Module and document type are required.');
        }

        $now = $this->nowDateTime();
        $payload = array(
            'module_name' => $module,
            'record_type' => (string) ($data['record_type'] ?? ''),
            'document_type' => $documentType,
            'document_label' => $documentLabel !== '' ? $documentLabel : $documentType,
            'is_required' => !empty($data['is_required']) ? 1 : 0,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'status' => (string) ($data['status'] ?? 'active'),
            'updated_at' => $now,
        );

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
                'action' => 'required_document_rule_saved',
                'module_name' => 'DMS',
                'description' => 'Required document rule saved: ' . $module . ' / ' . $documentType,
                'severity' => 'info',
            ));

            return array('success' => true, 'message' => 'Required document rule saved.', 'id' => $id);
        } catch (\Throwable $e) {
            log_message('error', 'Phase6SecurityModel::saveRequiredDocumentRule failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Required document rule could not be saved.');
        }
    }

    /**
     * @param string $filePath
     * @return string
     */
    protected function resolveFileAbsolutePath($filePath)
    {
        $filePath = (string) $filePath;
        if ($filePath === '') {
            return '';
        }
        if (strpos($filePath, 'writable/') === 0) {
            return WRITEPATH . str_replace('writable/', '', str_replace('/', DIRECTORY_SEPARATOR, $filePath));
        }
        if (strpos($filePath, 'uploads/') === 0) {
            return WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, $filePath);
        }
        if (is_file($filePath)) {
            return $filePath;
        }

        return '';
    }
}
