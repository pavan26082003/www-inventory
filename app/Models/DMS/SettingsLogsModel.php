<?php

namespace App\Models\Dms;

/**
 * DMS Settings & Audit Logs data provider.
 * PHP 7.4.33 compatible.
 */
class SettingsLogsModel extends DmsBaseModel
{
    /**
     * @return array
     */
    public function getSettingsData()
    {
        return array(
            'source' => $this->hasSettingsTables() ? 'database' : 'mock',
            'document_types' => $this->getDocumentTypes(),
            'document_categories' => $this->getDocumentCategories(),
            'file_rules' => $this->getFileRules(),
            'approval_rules' => $this->getApprovalRules(),
            'esign_settings' => $this->getEsignSettings(),
            'archive_settings' => $this->getArchiveSettings(),
            'general_settings' => $this->getGeneralSettings(),
            'numbering_series' => $this->getNumberingSeries(),
            'modules' => array('HRMS', 'Finance', 'Procurement', 'Inventory', 'Sales', 'Assets', 'Legal', 'Admin'),
            'statuses' => array('Draft', 'In Review', 'Pending Approval', 'Approved', 'Rejected', 'Signed', 'Locked', 'Archived', 'Expired'),
        );
    }

    /**
     * @return array
     */
    public function getGeneralSettings()
    {
        $stored = $this->getSettingValue('general_settings');
        if (is_array($stored) && !empty($stored)) {
            return array('source' => 'database', 'settings' => $stored);
        }

        return array(
            'source' => 'mock',
            'settings' => array(
                'versioning_enabled' => true,
                'require_classification' => true,
                'auto_link_erp' => false,
                'sla_notifications' => true,
            ),
        );
    }

    /**
     * @return array
     */
    public function getNumberingSeries()
    {
        $format = $this->getSettingValue('document_numbering_format');
        if ($format === null || $format === '') {
            $fileRules = $this->getFileRules();
            $rules = isset($fileRules['rules']) ? $fileRules['rules'] : array();
            $format = isset($rules['naming_convention']) ? $rules['naming_convention'] : 'DOC-{YEAR}-{SEQ}';
        }

        return array(
            'source' => $this->hasSettingsTables() ? 'database' : 'mock',
            'format' => (string) $format,
            'tokens' => array('{MODULE}', '{TYPE}', '{YEAR}', '{MONTH}', '{DATE}', '{SEQ}', '{BRANCH}'),
            'example' => $this->previewNumberingFormat((string) $format),
        );
    }

    /**
     * @param string $format
     * @return string
     */
    protected function previewNumberingFormat($format)
    {
        $format = trim((string) $format);
        if ($format === '') {
            $format = 'DOC-{YEAR}-{SEQ}';
        }

        return str_replace(
            array('{MODULE}', '{TYPE}', '{YEAR}', '{MONTH}', '{DATE}', '{SEQ}', '{BRANCH}'),
            array('FIN', 'INV', date('Y'), date('m'), date('Ymd'), '0042', 'HO'),
            $format
        );
    }

    /**
     * @return array
     */
    public function getDocumentTypes()
    {
        $stored = $this->getSettingValue('document_types');
        if (is_array($stored) && !empty($stored)) {
            return array('source' => 'database', 'types' => $this->normalizeDocumentTypes($stored));
        }

        return array(
            'source' => 'mock',
            'types' => $this->normalizeDocumentTypes(array(
                array('id' => 1, 'name' => 'Invoice', 'code' => 'INV', 'module' => 'Finance', 'dept' => 'Finance', 'retention_years' => 7, 'retention' => '7 years', 'requires_approval' => true, 'approval' => true, 'status' => 'Active'),
                array('id' => 2, 'name' => 'Contract', 'code' => 'CON', 'module' => 'Legal', 'dept' => 'Legal', 'retention_years' => 10, 'retention' => '10 years', 'requires_approval' => true, 'approval' => true, 'status' => 'Active'),
                array('id' => 3, 'name' => 'Purchase Order', 'code' => 'PO', 'module' => 'Procurement', 'dept' => 'Procurement', 'retention_years' => 7, 'retention' => '7 years', 'requires_approval' => true, 'approval' => true, 'status' => 'Active'),
                array('id' => 4, 'name' => 'GRN', 'code' => 'GRN', 'module' => 'Inventory', 'dept' => 'Inventory', 'retention_years' => 5, 'retention' => '5 years', 'requires_approval' => false, 'approval' => false, 'status' => 'Active'),
                array('id' => 5, 'name' => 'Quotation', 'code' => 'QUO', 'module' => 'Sales', 'dept' => 'Sales', 'retention_years' => 3, 'retention' => '3 years', 'requires_approval' => false, 'approval' => false, 'status' => 'Active'),
                array('id' => 6, 'name' => 'Policy', 'code' => 'POL', 'module' => 'HRMS', 'dept' => 'HR', 'retention_years' => 10, 'retention' => '10 years', 'requires_approval' => true, 'approval' => true, 'status' => 'Active'),
                array('id' => 7, 'name' => 'NDA', 'code' => 'NDA', 'module' => 'Legal', 'dept' => 'Legal', 'retention_years' => 10, 'retention' => '10 years', 'requires_approval' => true, 'approval' => true, 'status' => 'Active'),
                array('id' => 8, 'name' => 'Report', 'code' => 'RPT', 'module' => 'Finance', 'dept' => 'Finance', 'retention_years' => 7, 'retention' => '7 years', 'requires_approval' => true, 'approval' => true, 'status' => 'Active'),
            )),
        );
    }

    /**
     * @return array
     */
    public function getDocumentCategories()
    {
        $stored = $this->getSettingValue('document_categories');
        if (is_array($stored) && !empty($stored)) {
            return array('source' => 'database', 'categories' => $this->normalizeDocumentCategories($stored));
        }

        return array(
            'source' => 'mock',
            'categories' => $this->normalizeDocumentCategories(array(
                array('id' => 1, 'name' => 'Onboarding', 'code' => 'HR-ONB', 'dept' => 'HR', 'approval' => true, 'retention' => '5 years', 'status' => 'Active'),
                array('id' => 2, 'name' => 'Contracts', 'code' => 'LEG-CON', 'dept' => 'Legal', 'approval' => true, 'retention' => '10 years', 'status' => 'Active'),
                array('id' => 3, 'name' => 'Procurement', 'code' => 'PRO-GEN', 'dept' => 'Procurement', 'approval' => true, 'retention' => '7 years', 'status' => 'Active'),
                array('id' => 4, 'name' => 'Billing', 'code' => 'FIN-BIL', 'dept' => 'Finance', 'approval' => false, 'retention' => '8 years', 'status' => 'Active'),
                array('id' => 5, 'name' => 'Payments', 'code' => 'FIN-PAY', 'dept' => 'Finance', 'approval' => true, 'retention' => '8 years', 'status' => 'Active'),
                array('id' => 6, 'name' => 'HR Policies', 'code' => 'HR-POL', 'dept' => 'HR', 'approval' => true, 'retention' => 'Active+5y', 'status' => 'Active'),
                array('id' => 7, 'name' => 'Compliance', 'code' => 'LEG-COM', 'dept' => 'Legal', 'approval' => true, 'retention' => '10 years', 'status' => 'Active'),
                array('id' => 8, 'name' => 'Audit', 'code' => 'ADM-AUD', 'dept' => 'Administration', 'approval' => true, 'retention' => '10 years', 'status' => 'Inactive'),
            )),
        );
    }

    /**
     * @param array $rows
     * @return array
     */
    protected function normalizeDocumentTypes(array $rows)
    {
        $out = array();
        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $dept = trim((string) ($row['dept'] ?? $row['module'] ?? 'Administration'));
            $approval = !empty($row['requires_approval']) || !empty($row['approval']);
            $years = (int) ($row['retention_years'] ?? 0);
            $retention = trim((string) ($row['retention'] ?? ''));
            if ($retention === '' && $years > 0) {
                $retention = $years . ' years';
            }
            if ($years <= 0 && preg_match('/(\d+)/', $retention, $m)) {
                $years = (int) $m[1];
            }
            if ($years <= 0) {
                $years = 7;
            }
            if ($retention === '') {
                $retention = $years . ' years';
            }
            $code = strtoupper(trim((string) ($row['code'] ?? '')));
            if ($code === '') {
                $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 6));
            }
            $out[] = array(
                'id' => (int) ($row['id'] ?? ($index + 1)),
                'name' => $name,
                'code' => $code,
                'module' => $dept,
                'dept' => $dept,
                'retention_years' => $years,
                'retention' => $retention,
                'requires_approval' => $approval,
                'approval' => $approval,
                'status' => trim((string) ($row['status'] ?? 'Active')) ?: 'Active',
            );
        }
        return $out;
    }

    /**
     * @param array $rows
     * @return array
     */
    protected function normalizeDocumentCategories(array $rows)
    {
        $out = array();
        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $dept = trim((string) ($row['dept'] ?? $row['department'] ?? 'Administration'));
            $approval = !empty($row['approval']) || !empty($row['requires_approval']);
            $code = strtoupper(trim((string) ($row['code'] ?? $row['category_code'] ?? '')));
            if ($code === '') {
                $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 8));
            }
            $out[] = array(
                'id' => (int) ($row['id'] ?? ($index + 1)),
                'name' => $name,
                'code' => $code,
                'dept' => $dept,
                'department' => $dept,
                'approval' => $approval,
                'requires_approval' => $approval,
                'retention' => trim((string) ($row['retention'] ?? '5 years')) ?: '5 years',
                'status' => trim((string) ($row['status'] ?? 'Active')) ?: 'Active',
            );
        }
        return $out;
    }

    /**
     * @return array
     */
    public function getFileRules()
    {
        if ($this->tableExists('dms_settings') && !$this->isTableEmpty('dms_settings')) {
            try {
                $stored = $this->getSettingValue('file_rules');
                if (is_array($stored) && !empty($stored)) {
                    return array('source' => 'database', 'rules' => $stored);
                }

                $maxSize = $this->getSettingValue('max_file_size_mb');
                $allowed = $this->getSettingValue('allowed_file_types');
                $autoVersion = $this->getSettingValue('auto_versioning');
                $numbering = $this->getSettingValue('document_numbering_format');

                if ($maxSize !== null || $allowed !== null) {
                    $extensions = is_string($allowed)
                        ? array_values(array_filter(array_map('trim', explode(',', $allowed))))
                        : array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg');

                    return array(
                        'source' => 'database',
                        'rules' => array(
                            'max_file_size_mb' => (int) $maxSize,
                            'allowed_extensions' => $extensions,
                            'auto_version_on_upload' => (string) $autoVersion === '1',
                            'naming_convention' => (string) ($numbering ?: 'DOC-{YEAR}-{SEQ}'),
                        ),
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'SettingsLogsModel::getFileRules failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'rules' => array(
                'max_file_size_mb' => 25,
                'allowed_extensions' => array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg'),
                'blocked_extensions' => array('exe', 'bat', 'sh', 'js'),
                'virus_scan_enabled' => true,
                'duplicate_detection' => true,
                'auto_version_on_upload' => true,
                'naming_convention' => '{MODULE}-{TYPE}-{DATE}-{SEQ}',
            ),
        );
    }

    /**
     * @return array
     */
    public function getApprovalRules()
    {
        $stored = $this->getSettingValue('approval_rules');
        if (is_array($stored) && !empty($stored)) {
            return array('source' => 'database', 'rules' => $stored);
        }

        return array(
            'source' => 'mock',
            'rules' => array(
                array('module' => 'Finance', 'document_type' => 'Invoice', 'min_amount' => 50000, 'approver_role' => 'Finance Manager', 'sla_hours' => 24, 'requires_esign' => false),
                array('module' => 'Finance', 'document_type' => 'Invoice', 'min_amount' => 500000, 'approver_role' => 'CFO', 'sla_hours' => 48, 'requires_esign' => true),
                array('module' => 'Procurement', 'document_type' => 'Purchase Order', 'min_amount' => 100000, 'approver_role' => 'Procurement Head', 'sla_hours' => 48, 'requires_esign' => false),
                array('module' => 'Procurement', 'document_type' => 'Contract', 'min_amount' => 0, 'approver_role' => 'Legal Head', 'sla_hours' => 72, 'requires_esign' => true),
                array('module' => 'HRMS', 'document_type' => 'Policy', 'min_amount' => 0, 'approver_role' => 'HR Director', 'sla_hours' => 72, 'requires_esign' => false),
                array('module' => 'Sales', 'document_type' => 'Contract', 'min_amount' => 250000, 'approver_role' => 'Sales Director', 'sla_hours' => 48, 'requires_esign' => true),
            ),
        );
    }

    /**
     * @return array
     */
    public function getEsignSettings()
    {
        if ($this->tableExists('dms_settings') && !$this->isTableEmpty('dms_settings')) {
            try {
                $stored = $this->getSettingValue('esign_settings');
                if (is_array($stored) && !empty($stored)) {
                    return array('source' => 'database', 'settings' => $stored);
                }

                $provider = $this->getSettingValue('esign_provider');
                if ($provider !== null && $provider !== '') {
                    return array(
                        'source' => 'database',
                        'settings' => array(
                            'provider' => (string) $provider,
                            'otp_required' => true,
                            'reminder_interval_hours' => 24,
                            'max_reminders' => 3,
                            'signature_types' => array('Draw', 'Type', 'Upload'),
                            'legal_disclaimer' => 'By signing, you agree that this electronic signature is legally binding.',
                            'audit_certificate' => true,
                            'expiry_days' => 30,
                        ),
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'SettingsLogsModel::getEsignSettings failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'settings' => array(
                'provider' => 'Internal E-Sign',
                'otp_required' => true,
                'reminder_interval_hours' => 24,
                'max_reminders' => 3,
                'signature_types' => array('Draw', 'Type', 'Upload'),
                'legal_disclaimer' => 'By signing, you agree that this electronic signature is legally binding.',
                'audit_certificate' => true,
                'expiry_days' => 30,
            ),
        );
    }

    /**
     * @return array
     */
    public function getArchiveSettings()
    {
        if ($this->tableExists('dms_settings') && !$this->isTableEmpty('dms_settings')) {
            try {
                $stored = $this->getSettingValue('archive_settings');
                if (is_array($stored) && !empty($stored)) {
                    return array('source' => 'database', 'settings' => $stored);
                }

                $archiveDays = $this->getSettingValue('archive_after_days');
                if ($archiveDays !== null && $archiveDays !== '') {
                    return array(
                        'source' => 'database',
                        'settings' => array(
                            'auto_archive_after_years' => max(1, (int) round(((int) $archiveDays) / 365)),
                            'archive_storage' => 'Cold Storage',
                            'retention_policy' => 'Module-based retention from document type rules',
                            'legal_hold_enabled' => true,
                            'purge_after_archive_years' => 3,
                            'notify_before_expiry_days' => 30,
                            'default_status_on_archive' => 'Archived',
                        ),
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'SettingsLogsModel::getArchiveSettings failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'settings' => array(
                'auto_archive_after_years' => 7,
                'archive_storage' => 'Cold Storage',
                'retention_policy' => 'Module-based retention from document type rules',
                'legal_hold_enabled' => true,
                'purge_after_archive_years' => 3,
                'notify_before_expiry_days' => 30,
                'default_status_on_archive' => 'Archived',
            ),
        );
    }

    /**
     * @param array $filters
     * @return array
     */
    public function getAuditLogs(array $filters = array())
    {
        if (!$this->isTableEmpty('dms_audit_logs')) {
            try {
                $builder = $this->dmsDb()->table('dms_audit_logs');

                if (!empty($filters['brand_id']) && $this->dmsDb()->fieldExists('brand_id', 'dms_audit_logs')) {
                    $builder->where('brand_id', (int) $filters['brand_id']);
                }
                if (!empty($filters['branch_id']) && $this->dmsDb()->fieldExists('branch_id', 'dms_audit_logs')) {
                    $builder->groupStart()
                        ->where('branch_id', (int) $filters['branch_id'])
                        ->orWhere('branch_id', null)
                        ->orWhere('branch_id', 0)
                        ->groupEnd();
                }
                if (!empty($filters['module'])) {
                    $builder->where('module_name', (string) $filters['module']);
                }
                if (!empty($filters['action'])) {
                    $builder->like('action', (string) $filters['action']);
                }
                if (!empty($filters['actor'])) {
                    $builder->like('user_name', (string) $filters['actor']);
                }
                if (!empty($filters['search'])) {
                    $builder->groupStart()
                        ->like('description', (string) $filters['search'])
                        ->orLike('user_name', (string) $filters['search'])
                        ->orLike('action', (string) $filters['search'])
                    ->groupEnd();
                }
                if (!empty($filters['severity'])) {
                    $builder->where('severity', (string) $filters['severity']);
                }
                if (!empty($filters['date_from'])) {
                    $builder->where('created_at >=', (string) $filters['date_from']);
                }
                if (!empty($filters['date_to'])) {
                    $builder->where('created_at <=', (string) $filters['date_to'] . ' 23:59:59');
                }

                $limit = isset($filters['limit']) ? max(1, (int) $filters['limit']) : 100;
                $rows = $builder->orderBy('created_at', 'DESC')->limit($limit)->get()->getResultArray();

                if (!empty($rows)) {
                    $logs = array();
                    foreach ($rows as $row) {
                        $status = strtolower((string) ($row['status'] ?? 'success'));
                        $severity = $status === 'failed' ? 'danger' : 'info';
                        $action = strtolower((string) ($row['action'] ?? ''));
                        if (strpos($action, 'approv') !== false || strpos($action, 'sign') !== false) {
                            $severity = 'success';
                        } elseif (strpos($action, 'den') !== false || strpos($action, 'reject') !== false) {
                            $severity = 'danger';
                        } elseif (strpos($action, 'pending') !== false || strpos($action, 'review') !== false) {
                            $severity = 'warning';
                        }

                        $logs[] = array(
                            'id' => (int) ($row['id'] ?? 0),
                            'document_id' => (int) ($row['document_id'] ?? 0),
                            'action' => (string) ($row['action'] ?? ''),
                            'actor' => (string) ($row['user_name'] ?? ''),
                            'module' => (string) ($row['module_name'] ?? ''),
                            'details' => (string) ($row['description'] ?? ''),
                            'ip_address' => (string) ($row['ip_address'] ?? ''),
                            'severity' => !empty($row['severity']) ? (string) $row['severity'] : $severity,
                            'created_at' => (string) ($row['created_at'] ?? ''),
                        );
                    }
                    return array('source' => 'database', 'logs' => $logs, 'total' => count($logs));
                }
            } catch (\Throwable $e) {
                log_message('error', 'SettingsLogsModel::getAuditLogs failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'total' => 8,
            'logs' => array(
                array('id' => 1, 'document_id' => 1, 'action' => 'approved', 'actor' => 'CFO', 'module' => 'Finance', 'details' => 'Q2 Financial Report.pdf approved', 'severity' => 'success', 'created_at' => '2025-06-22 10:30:00'),
                array('id' => 2, 'document_id' => 11, 'action' => 'uploaded', 'actor' => 'Store Manager', 'module' => 'Inventory', 'details' => 'Inventory Analysis - Apr 2025.xlsx uploaded', 'severity' => 'info', 'created_at' => '2025-06-22 09:15:00'),
                array('id' => 3, 'document_id' => 2, 'action' => 'sent_for_approval', 'actor' => 'Procurement Lead', 'module' => 'Procurement', 'details' => 'Vendor Contract - ABC Ltd.docx sent for approval', 'severity' => 'warning', 'created_at' => '2025-06-21 16:45:00'),
                array('id' => 4, 'document_id' => 0, 'action' => 'access_denied', 'actor' => 'Guest User', 'module' => 'Admin', 'details' => 'Restricted document access attempt blocked', 'severity' => 'danger', 'created_at' => '2025-06-21 14:10:00'),
                array('id' => 5, 'document_id' => 5, 'action' => 'shared_external', 'actor' => 'Sales Rep', 'module' => 'Sales', 'details' => 'Sales Quotation SQ-2025-118.pdf shared externally', 'severity' => 'info', 'created_at' => '2025-06-18 11:00:00'),
                array('id' => 6, 'document_id' => 4, 'action' => 'approved', 'actor' => 'Finance Manager', 'module' => 'Procurement', 'details' => 'PO-2025-1456.pdf approved', 'severity' => 'success', 'created_at' => '2025-06-19 15:30:00'),
                array('id' => 7, 'document_id' => 7, 'action' => 'locked', 'actor' => 'Legal Head', 'module' => 'Legal', 'details' => 'NDA - Partner Corp.docx locked after signing', 'severity' => 'info', 'created_at' => '2025-06-16 12:00:00'),
                array('id' => 8, 'document_id' => 3, 'action' => 'metadata_updated', 'actor' => 'HR Admin', 'module' => 'HRMS', 'details' => 'Employee Handbook v2.1.pdf metadata updated', 'severity' => 'info', 'created_at' => '2025-06-20 14:00:00'),
            ),
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveSetting(array $data)
    {
        $key = trim((string) ($data['setting_key'] ?? $data['key'] ?? ''));
        $value = $data['setting_value'] ?? $data['value'] ?? null;

        if ($key === '') {
            return array('success' => false, 'message' => 'Setting key is required.');
        }

        if (!$this->tableExists('dms_settings')) {
            return array(
                'success' => true,
                'message' => 'Setting saved (demo mode).',
                'setting_key' => $key,
                'mock' => true,
            );
        }

        try {
            $db = $this->dmsDb();
            $now = $this->nowDateTime();
            $encoded = is_array($value) ? json_encode($value) : (string) $value;

            $existing = $db->table('dms_settings')->where('setting_key', $key)->get()->getRowArray();

            if (!empty($existing)) {
                $db->table('dms_settings')->where('setting_key', $key)->update(array(
                    'setting_value' => $encoded,
                    'updated_at' => $now,
                ));
            } else {
                $db->table('dms_settings')->insert(array(
                    'setting_key' => $key,
                    'setting_value' => $encoded,
                    'setting_group' => (string) ($data['setting_group'] ?? 'general'),
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
            }

            $this->writeAuditLog(array(
                'action' => 'setting_updated',
                'module_name' => 'Admin',
                'description' => 'Updated setting: ' . $key,
                'created_at' => $now,
            ));

            return array(
                'success' => true,
                'message' => 'Setting saved successfully.',
                'setting_key' => $key,
            );
        } catch (\Throwable $e) {
            log_message('error', 'SettingsLogsModel::saveSetting failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save setting.');
        }
    }

    /**
     * Organization-wide UI appearance (theme + accent) applied to every DMS user.
     *
     * @return array{theme:string,accent:string,source:string}
     */
    public function getUiAppearance()
    {
        $defaults = array(
            'theme' => 'light',
            'accent' => 'enterprise-blue',
            'source' => 'default',
        );

        $fromDb = $this->readUiAppearanceFromDb();
        if (!empty($fromDb)) {
            return array_merge($defaults, $fromDb, array('source' => 'database'));
        }

        $fromFile = $this->readUiAppearanceFromFile();
        if (!empty($fromFile)) {
            return array_merge($defaults, $fromFile, array('source' => 'file'));
        }

        return $defaults;
    }

    /**
     * Persist organization-wide UI appearance for all users.
     *
     * @param array $data
     * @return array
     */
    public function saveUiAppearance(array $data)
    {
        $theme = strtolower(trim((string) ($data['theme'] ?? $data['theme_mode'] ?? 'light')));
        $accent = strtolower(trim((string) ($data['accent'] ?? $data['accent_preset'] ?? 'enterprise-blue')));
        if ($theme !== 'dark') {
            $theme = 'light';
        }
        $allowedAccents = array(
            'enterprise-blue', 'google-slate', 'aws-indigo', 'violet-premium',
            'teal-modern', 'emerald-operations', 'rose-compliance', 'midnight-corporate',
        );
        if (!in_array($accent, $allowedAccents, true)) {
            $accent = 'enterprise-blue';
        }

        $payload = array('theme' => $theme, 'accent' => $accent);
        $savedDb = false;

        if ($this->tableExists('dms_settings')) {
            $themeResult = $this->saveSetting(array(
                'setting_key' => 'ui.theme_mode',
                'setting_value' => $theme,
                'setting_group' => 'ui',
            ));
            $accentResult = $this->saveSetting(array(
                'setting_key' => 'ui.accent',
                'setting_value' => $accent,
                'setting_group' => 'ui',
            ));
            $savedDb = !empty($themeResult['success']) && !empty($accentResult['success']);
        }

        $savedFile = $this->writeUiAppearanceToFile($payload);
        if (!$savedDb && !$savedFile) {
            return array('success' => false, 'message' => 'Unable to save organization theme.');
        }

        return array(
            'success' => true,
            'message' => 'Organization theme saved for all DMS users.',
            'appearance' => array_merge($payload, array('source' => $savedDb ? 'database' : 'file')),
        );
    }

    /**
     * @return array
     */
    protected function readUiAppearanceFromDb()
    {
        if (!$this->tableExists('dms_settings')) {
            return array();
        }
        try {
            $rows = $this->dmsDb()->table('dms_settings')
                ->whereIn('setting_key', array('ui.theme_mode', 'ui.accent'))
                ->get()->getResultArray();
            if (empty($rows)) {
                return array();
            }
            $out = array();
            foreach ($rows as $row) {
                $key = (string) ($row['setting_key'] ?? '');
                $value = trim((string) ($row['setting_value'] ?? ''));
                if ($key === 'ui.theme_mode' && $value !== '') {
                    $out['theme'] = ($value === 'dark') ? 'dark' : 'light';
                }
                if ($key === 'ui.accent' && $value !== '') {
                    $out['accent'] = $value;
                }
            }
            return $out;
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @return array
     */
    protected function readUiAppearanceFromFile()
    {
        $path = $this->uiAppearanceFilePath();
        if (!is_file($path)) {
            return array();
        }
        try {
            $raw = file_get_contents($path);
            $parsed = json_decode((string) $raw, true);
            return is_array($parsed) ? $parsed : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @param array $payload
     * @return bool
     */
    protected function writeUiAppearanceToFile(array $payload)
    {
        $path = $this->uiAppearanceFilePath();
        $dir = dirname($path);
        try {
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            return false !== file_put_contents(
                $path,
                json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            );
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return string
     */
    protected function uiAppearanceFilePath()
    {
        $base = defined('WRITEPATH') ? WRITEPATH : (ROOTPATH . 'writable' . DIRECTORY_SEPARATOR);
        return rtrim($base, '\\/') . DIRECTORY_SEPARATOR . 'dms_ui_appearance.json';
    }

    /**
     * @return array
     */
    public function getMetadataFields()
    {
        if ($this->tableExists('dms_metadata_fields') && !$this->isTableEmpty('dms_metadata_fields')) {
            try {
                $rows = $this->dmsDb()->table('dms_metadata_fields')
                    ->orderBy('document_type', 'ASC')
                    ->orderBy('sort_order', 'ASC')
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    return array('source' => 'database', 'fields' => $rows);
                }
            } catch (\Throwable $e) {
                log_message('error', 'SettingsLogsModel::getMetadataFields failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'fields' => array(
                array('id' => 1, 'document_type' => 'Vendor Invoice', 'field_key' => 'invoice_no', 'field_label' => 'Invoice Number', 'field_type' => 'text', 'is_required' => 1, 'module_name' => 'Finance', 'sort_order' => 1, 'status' => 'Active'),
                array('id' => 2, 'document_type' => 'Vendor Invoice', 'field_key' => 'vendor_name', 'field_label' => 'Vendor Name', 'field_type' => 'text', 'is_required' => 1, 'module_name' => 'Finance', 'sort_order' => 2, 'status' => 'Active'),
                array('id' => 3, 'document_type' => 'Offer Letter', 'field_key' => 'employee_name', 'field_label' => 'Employee Name', 'field_type' => 'text', 'is_required' => 1, 'module_name' => 'HRMS', 'sort_order' => 1, 'status' => 'Active'),
            ),
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveMetadataField(array $data)
    {
        $fieldKey = trim((string) ($data['field_key'] ?? ''));
        $documentType = trim((string) ($data['document_type'] ?? ''));

        if ($fieldKey === '' || $documentType === '') {
            return array('success' => false, 'message' => 'Document type and field key are required.');
        }

        if (!$this->tableExists('dms_metadata_fields')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_metadata_fields table missing. Demo save is disabled.');
        }

        try {
            $now = $this->nowDateTime();
            $db = $this->dmsDb();
            $row = array(
                'document_type' => $documentType,
                'field_key' => $fieldKey,
                'field_label' => (string) ($data['field_label'] ?? $fieldKey),
                'field_type' => (string) ($data['field_type'] ?? 'text'),
                'is_required' => !empty($data['is_required']) ? 1 : 0,
                'module_name' => (string) ($data['module_name'] ?? ''),
                'default_value' => (string) ($data['default_value'] ?? ''),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'status' => (string) ($data['status'] ?? 'Active'),
                'updated_at' => $now,
            );

            $id = (int) ($data['id'] ?? 0);
            if ($id > 0) {
                $db->table('dms_metadata_fields')->where('id', $id)->update($row);
            } else {
                $row['created_at'] = $now;
                $db->table('dms_metadata_fields')->insert($row);
                $id = (int) $db->insertID();
            }

            return array('success' => true, 'message' => 'Metadata field saved.', 'id' => $id);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Failed to save metadata field.');
        }
    }

    /**
     * @return array
     */
    public function getAiRules()
    {
        if ($this->tableExists('dms_ai_rules') && !$this->isTableEmpty('dms_ai_rules')) {
            try {
                $rows = $this->dmsDb()->table('dms_ai_rules')
                    ->orderBy('document_type', 'ASC')
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    return array('source' => 'database', 'rules' => $rows);
                }
            } catch (\Throwable $e) {
                log_message('error', 'SettingsLogsModel::getAiRules failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'rules' => array(
                array('id' => 1, 'rule_name' => 'Vendor Invoice Detection', 'document_type' => 'Vendor Invoice', 'module_name' => 'Finance', 'match_keywords' => 'invoice,inv-', 'suggested_next_action' => 'Send to Finance', 'confidence_score' => 94, 'status' => 'Active'),
                array('id' => 2, 'rule_name' => 'Offer Letter Detection', 'document_type' => 'Offer Letter', 'module_name' => 'HRMS', 'match_keywords' => 'offer,offer letter', 'suggested_next_action' => 'Send for E-Sign', 'confidence_score' => 89, 'status' => 'Active'),
            ),
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveAiRule(array $data)
    {
        $ruleName = trim((string) ($data['rule_name'] ?? ''));
        if ($ruleName === '') {
            return array('success' => false, 'message' => 'Rule name is required.');
        }

        if (!$this->tableExists('dms_ai_rules')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'Required settings table missing. Demo AI rule save is disabled.');
        }

        try {
            $now = $this->nowDateTime();
            $db = $this->dmsDb();
            $row = array(
                'rule_name' => $ruleName,
                'document_type' => (string) ($data['document_type'] ?? ''),
                'module_name' => (string) ($data['module_name'] ?? ''),
                'match_keywords' => (string) ($data['match_keywords'] ?? ''),
                'suggested_metadata_json' => is_array($data['suggested_metadata'] ?? null) ? json_encode($data['suggested_metadata']) : (string) ($data['suggested_metadata_json'] ?? '{}'),
                'suggested_next_action' => (string) ($data['suggested_next_action'] ?? ''),
                'confidence_score' => (float) ($data['confidence_score'] ?? 85),
                'status' => (string) ($data['status'] ?? 'Active'),
                'updated_at' => $now,
            );

            $id = (int) ($data['id'] ?? 0);
            if ($id > 0) {
                $db->table('dms_ai_rules')->where('id', $id)->update($row);
            } else {
                $row['created_at'] = $now;
                $db->table('dms_ai_rules')->insert($row);
                $id = (int) $db->insertID();
            }

            return array('success' => true, 'message' => 'AI rule saved.', 'id' => $id);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Failed to save AI rule.');
        }
    }

    /**
     * @return array
     */
    public function getAiSettings()
    {
        $stored = $this->getSettingValue('ai_settings');
        if (is_array($stored) && !empty($stored)) {
            return array('source' => 'database', 'settings' => $stored);
        }

        return array(
            'source' => 'mock',
            'settings' => array(
                'enable_smart_metadata' => true,
                'enable_ocr_placeholder' => false,
                'confidence_threshold' => 75,
                'ai_provider' => 'Internal Rule Engine',
                'require_human_review' => true,
                'auto_apply_high_confidence' => false,
            ),
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveAiSetting(array $data)
    {
        $settings = isset($data['settings']) && is_array($data['settings']) ? $data['settings'] : $data;
        unset($settings['setting_key'], $settings['key']);

        return $this->saveSetting(array(
            'setting_key' => 'ai_settings',
            'setting_group' => 'ai',
            'value' => $settings,
        ));
    }

    /**
     * @param int $id
     * @return array
     */
    public function deleteMetadataField($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Field ID is required.');
        }

        if (!$this->tableExists('dms_metadata_fields')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_metadata_fields table missing. Demo delete is disabled.');
        }

        try {
            $this->dmsDb()->table('dms_metadata_fields')->where('id', $id)->delete();
            return array('success' => true, 'message' => 'Metadata field deleted.');
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Failed to delete metadata field.');
        }
    }

    /**
     * @param int $id
     * @return array
     */
    public function deleteAiRule($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Rule ID is required.');
        }

        if (!$this->tableExists('dms_ai_rules')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'Required settings table missing. Demo AI rule delete is disabled.');
        }

        try {
            $this->dmsDb()->table('dms_ai_rules')->where('id', $id)->delete();
            return array('success' => true, 'message' => 'AI rule deleted.');
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Failed to delete AI rule.');
        }
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveFileRule(array $data)
    {
        return $this->saveSetting(array(
            'setting_key' => 'file_rules',
            'setting_group' => 'file_rules',
            'value' => isset($data['rules']) ? $data['rules'] : $data,
        ));
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveApprovalRule(array $data)
    {
        return $this->saveSetting(array(
            'setting_key' => 'approval_rules',
            'setting_group' => 'approval_rules',
            'value' => isset($data['rules']) ? $data['rules'] : $data,
        ));
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveEsignSettings(array $data)
    {
        return $this->saveSetting(array(
            'setting_key' => 'esign_settings',
            'setting_group' => 'esign',
            'value' => isset($data['settings']) ? $data['settings'] : $data,
        ));
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveArchiveSettings(array $data)
    {
        return $this->saveSetting(array(
            'setting_key' => 'archive_settings',
            'setting_group' => 'archive',
            'value' => isset($data['settings']) ? $data['settings'] : $data,
        ));
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveDocumentType(array $data)
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return array('success' => false, 'message' => 'Document type name is required.');
        }

        $typesData = $this->getDocumentTypes();
        $types = isset($typesData['types']) ? $typesData['types'] : array();
        $id = (int) ($data['id'] ?? 0);
        $nextId = 1;
        foreach ($types as $type) {
            $nextId = max($nextId, ((int) ($type['id'] ?? 0)) + 1);
        }

        $dept = trim((string) ($data['dept'] ?? $data['module'] ?? 'Administration'));
        $retention = trim((string) ($data['retention'] ?? ''));
        $years = (int) ($data['retention_years'] ?? 0);
        if ($years <= 0 && preg_match('/(\d+)/', $retention, $m)) {
            $years = (int) $m[1];
        }
        if ($years <= 0) {
            $years = 7;
        }
        if ($retention === '') {
            $retention = $years . ' years';
        }
        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        if ($code === '') {
            $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 6));
        }
        $approval = !empty($data['requires_approval']) || !empty($data['approval']);

        $entry = array(
            'id' => $id > 0 ? $id : $nextId,
            'name' => $name,
            'code' => $code,
            'module' => $dept,
            'dept' => $dept,
            'retention_years' => $years,
            'retention' => $retention,
            'requires_approval' => $approval,
            'approval' => $approval,
            'status' => trim((string) ($data['status'] ?? 'Active')) ?: 'Active',
        );

        $updated = false;
        foreach ($types as $index => $type) {
            if ((int) ($type['id'] ?? 0) === $id && $id > 0) {
                $types[$index] = $entry;
                $updated = true;
                break;
            }
        }
        if (!$updated) {
            $types[] = $entry;
        }

        $result = $this->saveSetting(array(
            'setting_key' => 'document_types',
            'setting_group' => 'document_types',
            'value' => array_values($types),
        ));

        $this->writeAuditLog(array(
            'action' => 'document_type_saved',
            'description' => 'Saved document type: ' . $name,
        ));

        if (!is_array($result)) {
            $result = array('success' => true);
        }
        $result['message'] = isset($result['message']) ? $result['message'] : 'Document type saved.';
        $result['type'] = $entry;
        $result['types'] = array_values($types);
        return $result;
    }

    /**
     * @param int $id
     * @return array
     */
    public function deleteDocumentType($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Document type ID is required.');
        }

        $typesData = $this->getDocumentTypes();
        $types = isset($typesData['types']) ? $typesData['types'] : array();
        $types = array_values(array_filter($types, function ($type) use ($id) {
            return (int) ($type['id'] ?? 0) !== $id;
        }));

        $this->saveSetting(array(
            'setting_key' => 'document_types',
            'setting_group' => 'document_types',
            'value' => $types,
        ));

        $this->writeAuditLog(array(
            'action' => 'document_type_deleted',
            'description' => 'Deleted document type #' . $id,
        ));

        return array('success' => true, 'message' => 'Document type deleted.', 'types' => $types);
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveDocumentCategory(array $data)
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            return array('success' => false, 'message' => 'Category name is required.');
        }

        $catsData = $this->getDocumentCategories();
        $categories = isset($catsData['categories']) ? $catsData['categories'] : array();
        $id = (int) ($data['id'] ?? 0);
        $nextId = 1;
        foreach ($categories as $cat) {
            $nextId = max($nextId, ((int) ($cat['id'] ?? 0)) + 1);
        }

        $dept = trim((string) ($data['dept'] ?? $data['department'] ?? 'Administration'));
        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        if ($code === '') {
            $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 8));
        }
        $approval = !empty($data['approval']) || !empty($data['requires_approval']);
        $entry = array(
            'id' => $id > 0 ? $id : $nextId,
            'name' => $name,
            'code' => $code,
            'dept' => $dept,
            'department' => $dept,
            'approval' => $approval,
            'requires_approval' => $approval,
            'retention' => trim((string) ($data['retention'] ?? '5 years')) ?: '5 years',
            'status' => trim((string) ($data['status'] ?? 'Active')) ?: 'Active',
        );

        $updated = false;
        foreach ($categories as $index => $cat) {
            if ((int) ($cat['id'] ?? 0) === $id && $id > 0) {
                $categories[$index] = $entry;
                $updated = true;
                break;
            }
        }
        if (!$updated) {
            $categories[] = $entry;
        }

        $result = $this->saveSetting(array(
            'setting_key' => 'document_categories',
            'setting_group' => 'document_categories',
            'value' => array_values($categories),
        ));

        $this->writeAuditLog(array(
            'action' => 'document_category_saved',
            'description' => 'Saved document category: ' . $name,
        ));

        if (!is_array($result)) {
            $result = array('success' => true);
        }
        $result['message'] = isset($result['message']) ? $result['message'] : 'Category saved.';
        $result['category'] = $entry;
        $result['categories'] = array_values($categories);
        return $result;
    }

    /**
     * @param int $id
     * @return array
     */
    public function deleteDocumentCategory($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Category ID is required.');
        }

        $catsData = $this->getDocumentCategories();
        $categories = isset($catsData['categories']) ? $catsData['categories'] : array();
        $categories = array_values(array_filter($categories, function ($cat) use ($id) {
            return (int) ($cat['id'] ?? 0) !== $id;
        }));

        $this->saveSetting(array(
            'setting_key' => 'document_categories',
            'setting_group' => 'document_categories',
            'value' => $categories,
        ));

        $this->writeAuditLog(array(
            'action' => 'document_category_deleted',
            'description' => 'Deleted document category #' . $id,
        ));

        return array('success' => true, 'message' => 'Category deleted.', 'categories' => $categories);
    }

    /**
     * @param array $data
     * @return array
     */
    public function upsertApprovalRule(array $data)
    {
        $module = trim((string) ($data['module'] ?? ''));
        $documentType = trim((string) ($data['document_type'] ?? ''));
        if ($module === '' || $documentType === '') {
            return array('success' => false, 'message' => 'Module and document type are required.');
        }

        $rulesData = $this->getApprovalRules();
        $rules = isset($rulesData['rules']) ? $rulesData['rules'] : array();
        $indexToUpdate = isset($data['index']) ? (int) $data['index'] : -1;
        $entry = array(
            'module' => $module,
            'document_type' => $documentType,
            'min_amount' => (int) ($data['min_amount'] ?? 0),
            'approver_role' => trim((string) ($data['approver_role'] ?? 'Approver')),
            'sla_hours' => (int) ($data['sla_hours'] ?? 48),
            'requires_esign' => !empty($data['requires_esign']),
            'status' => trim((string) ($data['status'] ?? 'Active')),
        );

        if ($indexToUpdate >= 0 && isset($rules[$indexToUpdate])) {
            $rules[$indexToUpdate] = $entry;
        } else {
            $rules[] = $entry;
        }

        $result = $this->saveApprovalRule(array('rules' => $rules));
        $this->writeAuditLog(array(
            'action' => 'approval_rule_saved',
            'module_name' => $module,
            'description' => 'Saved approval rule for ' . $documentType,
        ));

        return is_array($result) ? $result : array('success' => true, 'message' => 'Approval rule saved.');
    }

    /**
     * @param array $data
     * @return bool
     */
    public function createAuditLog(array $data)
    {
        return $this->writeAuditLog($data);
    }

    /**
     * @return bool
     */
    private function hasSettingsTables()
    {
        return $this->tableExists('dms_settings');
    }
}
