<?php

namespace App\Models\Dms;

use CodeIgniter\Model;

/**
 * Thin database helpers for DMS page models.
 * No page business logic here.
 */
class DmsBaseModel extends Model
{

    /**
     * @return \CodeIgniter\Database\BaseConnection
     */
    protected function dmsDb()
    {
        try {
            if (class_exists('\\Config\\DmsDatabase')) {
                $db = \Config\DmsDatabase::ci();
            } else {
                $db = \Config\Database::connect();
            }

            if (method_exists($db, 'initialize')) {
                $db->initialize();
            }

            return $db;
        } catch (\Throwable $e) {
            log_message('error', 'DMS database connection failed: ' . $e->getMessage());
            throw new \RuntimeException(
                'DMS database is unavailable. Start AMPPS MySQL and verify DMS_DB_DATABASE / dms_db exists.'
            );
        }
    }

    /**
     * @return string
     */
    protected function nowDateTime()
    {
        return date('Y-m-d H:i:s');
    }

    /**
     * @param string $table
     * @return bool
     */
    public function tableExists($table)
    {
        try {
            return $this->dmsDb()->tableExists($table);
        } catch (\Throwable $e) {
            log_message('error', 'DMS table check failed for ' . $table . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param string $table
     * @return bool
     */
    public function isTableEmpty($table)
    {
        if (!$this->tableExists($table)) {
            return true;
        }

        try {
            $row = $this->dmsDb()->table($table)->select('id')->limit(1)->get()->getRowArray();
            return empty($row);
        } catch (\Throwable $e) {
            log_message('error', 'DMS table empty check failed for ' . $table . ': ' . $e->getMessage());
            return true;
        }
    }

    /**
     * @return int
     */
    protected function currentUserId()
    {
        try {
            if (isset($this->Users_model) && method_exists($this->Users_model, 'login_user_id')) {
                return (int) $this->Users_model->login_user_id();
            }
        } catch (\Throwable $e) {
            /* ignore */
        }

        $session = session();
        if ($session) {
            $ctx = $session->get('dms_context');
            if (is_array($ctx) && !empty($ctx['can_login'])) {
                return (int) ($ctx['factor_user_id'] ?? $ctx['user_id'] ?? 0);
            }
            return (int) ($session->get('dms_factor_user_id') ?: $session->get('dms_user_id') ?: 0);
        }

        return 0;
    }

    /**
     * @return string
     */
    protected function currentUserName()
    {
        $session = session();
        if ($session) {
            $ctx = $session->get('dms_context');
            if (is_array($ctx) && !empty($ctx['can_login'])) {
                $name = trim((string) ($ctx['display_name'] ?? $ctx['name'] ?? ''));
                if ($name !== '') { return $name; }
            }
        }

        return 'Website User';
    }

    /**
     * Resolved DMS identity context. User IDs in DMS records are factor_db IDs.
     *
     * @return array
     */
    protected function currentDmsContext()
    {
        try {
            $session = session();
            $ctx = $session ? $session->get('dms_context') : null;
            return is_array($ctx) ? $ctx : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @param array $row
     * @return string
     */
    protected function documentTitle(array $row)
    {
        return (string) ($row['document_title'] ?? $row['title'] ?? $row['file_name'] ?? 'Untitled');
    }

    /**
     * @param array $row
     * @return array
     */
    protected function parseMetadataJson(array $row)
    {
        if (empty($row['metadata_json'])) {
            return array();
        }

        $decoded = json_decode((string) $row['metadata_json'], true);

        return is_array($decoded) ? $decoded : array();
    }

    /**
     * @param array  $row
     * @param string $key
     * @param string $default
     * @return string
     */
    protected function metadataValue(array $row, $key, $default = '')
    {
        $meta = $this->parseMetadataJson($row);

        return isset($meta[$key]) ? (string) $meta[$key] : $default;
    }

    /**
     * @param array $data
     * @return bool
     */
    protected function writeAuditLog(array $data)
    {
        if (!$this->isAuditLoggingEnabled()) {
            return false;
        }

        if (!$this->tableExists('dms_audit_logs')) {
            return false;
        }

        try {
            $now = (string) ($data['created_at'] ?? $this->nowDateTime());
            $previousHash = '';
            try {
                $last = $this->dmsDb()->table('dms_audit_logs')
                    ->select('event_hash')
                    ->orderBy('id', 'DESC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();
                $previousHash = (string) ($last['event_hash'] ?? '');
            } catch (\Throwable $e) {
                /* ignore */
            }

            $payload = array(
                'document_id' => isset($data['document_id']) ? (int) $data['document_id'] : null,
                'user_id' => isset($data['user_id']) ? (int) $data['user_id'] : $this->currentUserId(),
                'user_name' => (string) ($data['user_name'] ?? $this->currentUserName()),
                'action' => (string) ($data['action'] ?? 'Activity'),
                'description' => (string) ($data['description'] ?? ''),
                'module_name' => (string) ($data['module_name'] ?? ''),
                'ip_address' => (string) ($data['ip_address'] ?? $this->requestIpAddress()),
                'device_info' => (string) ($data['device_info'] ?? $this->requestUserAgent()),
                'status' => (string) ($data['status'] ?? 'Success'),
                'created_at' => $now,
            );

            if (isset($data['old_value_json'])) {
                $payload['old_value_json'] = is_string($data['old_value_json'])
                    ? $data['old_value_json']
                    : json_encode($data['old_value_json']);
            }
            if (isset($data['new_value_json'])) {
                $payload['new_value_json'] = is_string($data['new_value_json'])
                    ? $data['new_value_json']
                    : json_encode($data['new_value_json']);
            }
            if (!empty($data['action_reason'])) {
                $payload['action_reason'] = (string) $data['action_reason'];
            }
            if (!empty($data['severity'])) {
                $payload['severity'] = (string) $data['severity'];
            }

            $hashInput = json_encode($payload) . $previousHash;
            $payload['event_hash'] = hash('sha256', $hashInput);
            $payload['previous_event_hash'] = $previousHash !== '' ? $previousHash : null;

            $this->dmsDb()->table('dms_audit_logs')->insert($payload);

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'DMS audit log write failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @return string
     */
    protected function requestIpAddress()
    {
        if (function_exists('service')) {
            try {
                return (string) service('request')->getIPAddress();
            } catch (\Throwable $e) {
                /* ignore */
            }
        }

        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    /**
     * @return string
     */
    protected function requestUserAgent()
    {
        return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }

    /**
     * @param string $absolutePath
     * @return bool
     */
    protected function isSecureDmsStoragePath($absolutePath)
    {
        $absolutePath = str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, (string) $absolutePath);
        if ($absolutePath === '' || !is_file($absolutePath)) {
            return false;
        }

        $real = realpath($absolutePath);
        if ($real === false) {
            return false;
        }

        $candidateRoots = array(
            FCPATH . 'files',
            FCPATH . 'file' . DIRECTORY_SEPARATOR . 'dms',
            FCPATH . 'files' . DIRECTORY_SEPARATOR . 'Dms',
            FCPATH . 'files' . DIRECTORY_SEPARATOR . 'users',
            FCPATH . 'files' . DIRECTORY_SEPARATOR . 'user',
            FCPATH . 'files' . DIRECTORY_SEPARATOR . 'companies',
            FCPATH . 'Document',
            FCPATH . 'Documents',
            FCPATH . 'public' . DIRECTORY_SEPARATOR . 'files',
            FCPATH . 'public' . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'Dms',
            FCPATH . 'public' . DIRECTORY_SEPARATOR . 'Document',
            ROOTPATH . 'public' . DIRECTORY_SEPARATOR . 'files',
            ROOTPATH . 'public' . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'Dms',
            ROOTPATH . 'public' . DIRECTORY_SEPARATOR . 'Document',
            ROOTPATH . 'file' . DIRECTORY_SEPARATOR . 'dms',
            ROOTPATH . 'files',
            ROOTPATH . 'files' . DIRECTORY_SEPARATOR . 'Dms',
            WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'dms',
            WRITEPATH . 'dms',
        );

        foreach ($candidateRoots as $rootPath) {
            $root = realpath($rootPath);
            if ($root !== false && strpos($real, $root) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Sanitize a folder segment for DMS public storage paths.
     *
     * @param string $segment
     * @return string
     */
    protected function sanitizeDmsStorageSegment($segment)
    {
        $segment = strtolower(trim((string) $segment));
        $segment = preg_replace('/[^a-z0-9_-]+/', '-', $segment);
        $segment = trim($segment, '-');

        return $segment !== '' ? $segment : 'general';
    }

    /**
     * Build relative storage path (canonical DMS layout only):
     *   files/user/{userId}/{brandId}/DMS/docs/{module}/{type}/{record}/version-N/{file}
     *
     * Legacy files/users/... and files/companies/... paths remain readable via resolveDmsAbsolutePath().
     *
     * @param array  $data
     * @param string $storedFileName
     * @return string
     */
    protected function buildDmsStorageRelativePath(array $data, $storedFileName)
    {
        $userId = (int) ($data['owner_user_id'] ?? $data['uploaded_by_user_id'] ?? $data['generated_by'] ?? $data['actor_user_id'] ?? $data['user_id'] ?? $this->currentUserId());
        if ($userId <= 0) {
            throw new \RuntimeException('DMS storage path requires an authenticated owner user ID. Hardcoded identity fallbacks are disabled.');
        }

        $companyId = (int) ($data['company_id'] ?? $data['brand_id'] ?? 0);
        if ($companyId <= 0) {
            try {
                $ctx = $this->currentDmsContext();
                $companyId = (int) ($ctx['brand_id'] ?? $ctx['company_id'] ?? 0);
            } catch (\Throwable $e) {
                $companyId = 0;
            }
        }
        if ($companyId <= 0) {
            throw new \RuntimeException('DMS storage path requires a valid brand/company ID under files/user/{userId}/{brand}/DMS/docs/...');
        }

        $module = $this->sanitizeDmsStorageSegment($data['module_name'] ?? $data['source_module'] ?? $data['module'] ?? 'general');
        $recordType = $this->sanitizeDmsStorageSegment($data['related_record_type'] ?? $data['record_type'] ?? $data['document_type'] ?? 'docs');
        $recordKey = $this->sanitizeDmsStorageSegment(
            $data['related_record_no'] ?? $data['record_no'] ?? $data['source_record_number'] ?? $data['related_record_id'] ?? $data['record_id'] ?? ''
        );
        if ($recordKey === '' || $recordKey === 'general') {
            // Keep a stable segment when the source record is not yet known.
            $fallbackRecord = trim((string) ($data['document_type'] ?? ''));
            $recordKey = $this->sanitizeDmsStorageSegment($fallbackRecord !== '' ? $fallbackRecord : ('doc-' . date('Ymd')));
        }

        $versionFolder = trim((string) ($data['storage_version_folder'] ?? $data['version_folder'] ?? ''));
        if ($versionFolder === '' && !empty($data['version_no'])) {
            $ver = preg_replace('/[^0-9]+/', '', (string) $data['version_no']);
            if ($ver === '') {
                $ver = '1';
            }
            $versionFolder = 'version-' . $ver;
        }
        if ($versionFolder === '') {
            $versionFolder = 'version-1';
        }
        $versionFolder = $this->sanitizeDmsStorageSegment($versionFolder);
        $fileName = ltrim((string) $storedFileName, '/');

        return 'files/user/' . $userId . '/' . $companyId . '/DMS/docs/'
            . $module . '/' . $recordType . '/' . $recordKey . '/' . $versionFolder . '/' . $fileName;
    }

    /**
     * Build relative path for signatures / e-sign artifacts under the same user/brand DMS tree:
     *   files/user/{userId}/{brandId}/DMS/{category}/{file}
     *
     * @param string $category  signatures|esign/signed|certificates
     * @param string $storedFileName
     * @param array  $data
     * @return string
     */
    protected function buildDmsArtifactRelativePath($category, $storedFileName, array $data = array())
    {
        $userId = (int) ($data['owner_user_id'] ?? $data['user_id'] ?? $this->currentUserId());
        if ($userId <= 0) {
            throw new \RuntimeException('DMS artifact path requires an authenticated owner user ID. Hardcoded identity fallbacks are disabled.');
        }
        $companyId = (int) ($data['company_id'] ?? $data['brand_id'] ?? 0);
        if ($companyId <= 0) {
            try {
                $ctx = $this->currentDmsContext();
                $companyId = (int) ($ctx['brand_id'] ?? $ctx['company_id'] ?? 0);
            } catch (\Throwable $e) {
                $companyId = 0;
            }
        }
        if ($companyId <= 0) {
            throw new \RuntimeException('DMS artifact path requires a valid brand/company ID.');
        }

        $category = trim(str_replace('\\', '/', (string) $category), '/');
        $fileName = ltrim((string) $storedFileName, '/');

        return 'files/user/' . $userId . '/' . $companyId . '/DMS/' . $category . '/' . $fileName;
    }

    /**
     * Ensure parent directory exists for a relative DMS file path.
     *
     * @param string $relativePath
     * @return string Absolute directory path
     */
    protected function ensureDmsStorageDirectory($relativePath)
    {
        $relativeDir = dirname(str_replace('\\', '/', (string) $relativePath));
        $absoluteDir = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
        if (!is_dir($absoluteDir)) {
            mkdir($absoluteDir, 0755, true);
        }

        return $absoluteDir;
    }

    /**
     * Resolve a stored relative path to an absolute filesystem path.
     *
     * @param string $filePath
     * @return string
     */
    protected function resolveDmsAbsolutePath($filePath)
    {
        $filePath = trim((string) $filePath);
        if ($filePath === '') {
            return '';
        }

        $normalized = str_replace('\\', '/', $filePath);
        $normalized = ltrim($normalized, '/');
        if (strpos($normalized, 'www/') === 0) {
            $normalized = substr($normalized, 4);
        }

        $candidates = array();
        if (is_file($filePath)) {
            $candidates[] = $filePath;
        }

        if (strpos($normalized, 'files/Dms/') === 0 || strpos($normalized, 'Document/') === 0 || strpos($normalized, 'Documents/') === 0) {
            $candidates[] = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = FCPATH . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = ROOTPATH . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        }

        // Canonical path: files/user/{uid}/{brand}/DMS/...
        if (strpos($normalized, 'files/user/') === 0) {
            $candidates[] = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = ROOTPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = FCPATH . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        }

        // Legacy enterprise path: files/users/{uid}/DMS/... or files/users/{uid}/{companyId}/DMS/...
        if (strpos($normalized, 'files/users/') === 0) {
            $candidates[] = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = ROOTPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = FCPATH . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        }

        // Legacy company-owned storage.
        if (strpos($normalized, 'files/companies/') === 0) {
            $candidates[] = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = ROOTPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = FCPATH . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        }

        if (strpos($normalized, 'file/dms/') === 0) {
            $candidates[] = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = ROOTPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = FCPATH . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            // Legacy disk layout used files/Dms/... while DB stored file/dms/...
            $legacyMapped = 'files/Dms/' . substr($normalized, strlen('file/dms/'));
            $candidates[] = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $legacyMapped);
            $candidates[] = ROOTPATH . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $legacyMapped);
        }

        if (strpos($normalized, 'files/DMS/') === 0 || strpos($normalized, 'files/dms/') === 0 || strpos($normalized, 'File/Dms/') === 0) {
            $candidates[] = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = ROOTPATH . 'public' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        }

        if (strpos($normalized, 'dms/') === 0) {
            $candidates[] = WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = FCPATH . 'file' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, substr($normalized, 4));
        }

        if (strpos($normalized, 'uploads/dms/') === 0) {
            $basename = basename($normalized);
            $candidates[] = FCPATH . 'file' . DIRECTORY_SEPARATOR . 'dms' . DIRECTORY_SEPARATOR . $basename;
            $candidates[] = WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        }

        if (strpos($normalized, 'public/files/Dms/') === 0 || strpos($normalized, 'public/Document/') === 0) {
            $withoutPublic = substr($normalized, 7);
            $candidates[] = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $withoutPublic);
            $candidates[] = ROOTPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        }

        if (strpos($normalized, 'writable/') === 0) {
            $candidates[] = WRITEPATH . str_replace('writable/', '', str_replace('/', DIRECTORY_SEPARATOR, $normalized));
        }

        if (strpos($normalized, 'uploads/dms/') === 0) {
            $candidates[] = WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $candidates[] = FCPATH . 'files' . DIRECTORY_SEPARATOR . 'Dms' . DIRECTORY_SEPARATOR . basename($normalized);
        } elseif (strpos($normalized, 'uploads/') === 0) {
            $candidates[] = WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        }

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * Public URL for files stored under files/Dms (browser-native PDF viewer).
     *
     * @param string $filePath
     * @return string
     */
    protected function resolveDmsPublicUrl($filePath)
    {
        $normalized = str_replace('\\', '/', trim((string) $filePath));
        $normalized = ltrim($normalized, '/');
        if ($normalized === '') {
            return '';
        }
        if (strpos($normalized, 'www/') === 0) {
            $normalized = substr($normalized, 4);
        }
        if (strpos($normalized, 'public/') === 0) {
            $normalized = substr($normalized, 7);
        }

        if (strpos($normalized, 'files/Dms/') !== 0
            && strpos($normalized, 'files/DMS/') !== 0
            && strpos($normalized, 'files/user/') !== 0
            && strpos($normalized, 'files/users/') !== 0
            && strpos($normalized, 'files/companies/') !== 0
            && strpos($normalized, 'Document/') !== 0
            && strpos($normalized, 'Documents/') !== 0
            && strpos($normalized, 'file/dms/') !== 0) {
            return '';
        }

        // Never expose raw storage for file/dms — prefer controlled preview endpoints.
        // Public URL only for files/ paths that sit under the web root.
        if (strpos($normalized, 'file/dms/') === 0) {
            $legacyMapped = 'files/Dms/' . substr($normalized, strlen('file/dms/'));
            if (is_file(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $legacyMapped))) {
                $normalized = $legacyMapped;
            } else {
                return '';
            }
        }

        return function_exists('base_url') ? base_url($normalized) : '/' . $normalized;
    }

    /**
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    protected function getSettingValue($key, $default = null)
    {
        if (!$this->tableExists('dms_settings')) {
            return $default;
        }

        try {
            $row = $this->dmsDb()->table('dms_settings')
                ->where('setting_key', (string) $key)
                ->get()
                ->getRowArray();

            if (empty($row)) {
                return $default;
            }

            $value = $row['setting_value'] ?? $default;
            $decoded = json_decode((string) $value, true);

            return json_last_error() === JSON_ERROR_NONE && is_array($decoded) ? $decoded : $value;
        } catch (\Throwable $e) {
            log_message('error', 'DMS setting read failed for ' . $key . ': ' . $e->getMessage());
            return $default;
        }
    }

    /**
     * ERP context extracted from a document row.
     *
     * @param array $row
     * @return array
     */
    protected function buildErpContext(array $row)
    {
        return array(
            'module_name' => (string) ($row['module_name'] ?? ''),
            'related_record_type' => (string) ($row['related_record_type'] ?? ''),
            'related_record_id' => (string) ($row['related_record_id'] ?? ''),
            'related_record_no' => (string) ($row['related_record_no'] ?? ''),
            'owner_name' => (string) ($row['owner_name'] ?? ''),
            'department' => (string) ($row['department'] ?? ''),
            'branch' => (string) ($row['branch'] ?? ''),
            'display_label' => (string) ($row['related_record_no'] ?? $row['related_record_id'] ?? ''),
        );
    }

    /**
     * Visual ERP document chain for passport UI.
     *
     * @param array $row
     * @return array
     */
    protected function buildErpChain(array $row)
    {
        $module = (string) ($row['module_name'] ?? '');
        $type = (string) ($row['document_type'] ?? '');
        $recordNo = (string) ($row['related_record_no'] ?? '');

        $chains = array(
            'Finance' => array(
                'Invoice' => array('Vendor Invoice', 'Procurement PO', 'Finance Payment'),
                'default' => array($type !== '' ? $type : 'Finance Document', 'ERP Voucher', 'Posted Ledger'),
            ),
            'Procurement' => array(
                'Purchase Order' => array('Purchase Order', 'GRN', 'Vendor Invoice'),
                'default' => array('Procurement Document', 'Vendor Master', 'Approval Trail'),
            ),
            'HRMS' => array(
                'Policy' => array('Offer Letter', 'HRMS Employee', 'Policy Acknowledgement'),
                'default' => array('Employee Document', 'HRMS Employee', 'Employee File'),
            ),
            'Inventory' => array(
                'GRN' => array('GRN', 'Purchase Order', 'Delivery Challan'),
                'default' => array('Receiving Document', 'Inventory Record', 'Stock Update'),
            ),
            'Assets' => array(
                'default' => array('Asset Document', 'Asset Register', 'Warranty / AMC'),
            ),
            'Sales' => array(
                'Customer Contract' => array('Sales Quotation', 'Customer Contract', 'Customer PO'),
                'Quotation' => array('Sales Quotation', 'Customer Approval', 'Sales Order'),
                'default' => array('Sales Document', 'Customer Record', 'Contract File'),
            ),
        );

        if (isset($chains[$module])) {
            $moduleChains = $chains[$module];
            if ($type !== '' && isset($moduleChains[$type])) {
                return $this->formatErpChainNodes($moduleChains[$type], $recordNo);
            }
            return $this->formatErpChainNodes($moduleChains['default'], $recordNo);
        }

        return $this->formatErpChainNodes(array($type !== '' ? $type : 'Document', $module !== '' ? $module . ' Record' : 'ERP Record'), $recordNo);
    }

    /**
     * @param array  $labels
     * @param string $recordNo
     * @return array
     */
    protected function formatErpChainNodes(array $labels, $recordNo)
    {
        $nodes = array();
        foreach ($labels as $index => $label) {
            $nodes[] = array(
                'step' => $index + 1,
                'label' => (string) $label,
                'record_no' => $index === 0 ? (string) $recordNo : '',
                'is_current' => $index === 0,
            );
        }

        return $nodes;
    }

    /**
     * Required documents per ERP record context.
     *
     * @param string $module
     * @param string $recordType
     * @return array
     */
    protected function getRequiredDocumentsForRecord($module, $recordType)
    {
        if ($this->tableExists('dms_required_document_rules')) {
            try {
                $svc = $this;
                $wrap = $svc->getRequiredDocumentRules((string) $module, (string) $recordType);
                $rules = isset($wrap['rules']) ? $wrap['rules'] : array();
                if (!empty($rules)) {
                    $labels = array();
                    foreach ($rules as $rule) {
                        if (empty($rule['is_required'])) {
                            continue;
                        }
                        $labels[] = (string) ($rule['document_label'] ?? $rule['document_type'] ?? '');
                    }
                    if (!empty($labels)) {
                        return $labels;
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'DmsBaseModel::getRequiredDocumentsForRecord DB lookup failed: ' . $e->getMessage());
            }
        }

        $map = array(
            'Procurement' => array(
                'Purchase Order' => array('Purchase Order', 'GRN', 'Vendor Invoice', 'Delivery Challan'),
                'Vendor Contract' => array('Vendor Contract', 'Vendor Agreement', 'NDA'),
                'default' => array('Supporting Document', 'Approval', 'Contract'),
            ),
            'HRMS' => array(
                'Employee' => array('Offer Letter', 'ID Proof', 'Appointment Letter', 'Policy Acknowledgement'),
                'HR Policy' => array('Policy Document', 'Policy Acknowledgement'),
                'default' => array('Employee Document', 'ID Proof'),
            ),
            'Finance' => array(
                'Vendor Invoice' => array('Vendor Invoice', 'Purchase Order', 'Payment Voucher', 'Payment Proof'),
                'default' => array('Invoice', 'Approval', 'Payment Proof'),
            ),
            'Inventory' => array(
                'GRN' => array('GRN', 'Delivery Challan', 'Purchase Order'),
                'default' => array('GRN', 'Receiving Note'),
            ),
            'Assets' => array(
                'default' => array('Purchase Invoice', 'Warranty', 'Asset Handover Form'),
            ),
            'Sales' => array(
                'Customer Contract' => array('Sales Quotation', 'Customer Contract', 'Customer PO'),
                'Quotation' => array('Sales Quotation', 'Customer PO'),
                'default' => array('Quotation', 'Contract'),
            ),
        );

        if (!isset($map[$module])) {
            return array('General Document');
        }

        $moduleMap = $map[$module];
        if ($recordType !== '' && isset($moduleMap[$recordType])) {
            return $moduleMap[$recordType];
        }

        return $moduleMap['default'];
    }

    /**
     * @param array $row
     * @param array $foundTypes
     * @return array
     */
    protected function calculateRecordCompleteness(array $row, array $foundTypes = array())
    {
        $module = (string) ($row['module_name'] ?? '');
        $recordType = (string) ($row['related_record_type'] ?? $row['document_type'] ?? '');
        $recordNo = (string) ($row['related_record_no'] ?? $row['related_record_id'] ?? '');

        if ($recordNo !== '' && $this->tableExists('dms_required_document_rules')) {
            try {
                $svc = $this;
                $checklist = $svc->getRecordDocumentChecklist($module, $recordType, $recordNo);
                $comp = isset($checklist['completeness']) ? $checklist['completeness'] : array();
                $items = isset($checklist['items']) ? $checklist['items'] : array();
                $found = array();
                $missing = array();
                foreach ($items as $item) {
                    if (empty($item['is_required'])) {
                        continue;
                    }
                    $label = (string) ($item['document_label'] ?? $item['document_type'] ?? '');
                    if ((string) ($item['status'] ?? '') === 'missing') {
                        $missing[] = $label;
                    } else {
                        $found[] = $label;
                    }
                }
                $fileLabel = $recordNo !== '' ? $recordNo . ' File' : ($module !== '' ? $module . ' File' : 'ERP File');

                return array(
                    'record_label' => $fileLabel,
                    'module' => $module,
                    'record_no' => $recordNo,
                    'record_type' => $recordType,
                    'score' => (int) ($comp['score'] ?? 0),
                    'found' => $found,
                    'missing' => !empty($comp['missing']) ? $comp['missing'] : $missing,
                    'required_total' => (int) ($comp['required'] ?? count($found) + count($missing)),
                    'checklist' => $items,
                );
            } catch (\Throwable $e) {
                log_message('error', 'DmsBaseModel::calculateRecordCompleteness service failed: ' . $e->getMessage());
            }
        }

        $required = $this->getRequiredDocumentsForRecord($module, $recordType);
        $found = array();
        $missing = array();

        foreach ($required as $reqType) {
            $has = false;
            foreach ($foundTypes as $foundType) {
                if (stripos((string) $foundType, (string) $reqType) !== false) {
                    $has = true;
                    break;
                }
            }
            if ($has) {
                $found[] = $reqType;
            } else {
                $missing[] = $reqType;
            }
        }

        $total = count($required);
        $score = $total > 0 ? (int) round((count($found) / $total) * 100) : 0;

        $fileLabel = $recordNo !== '' ? $recordNo . ' File' : ($module !== '' ? $module . ' File' : 'ERP File');

        return array(
            'record_label' => $fileLabel,
            'module' => $module,
            'record_no' => $recordNo,
            'score' => $score,
            'found' => $found,
            'missing' => $missing,
            'required_total' => $total,
        );
    }

    /**
     * @param array $doc
     * @return array
     */
    protected function resolveSmartNextAction(array $doc)
    {
        if (!empty($doc['smart_next_action'])) {
            $text = (string) $doc['smart_next_action'];
            $mapped = $this->resolveActionTypeFromText($text);

            return array(
                'action' => (string) ($mapped['action'] ?? 'custom'),
                'label' => (string) ($mapped['label'] ?? 'Smart Next Action'),
                'description' => $text,
                'button' => (string) ($mapped['button'] ?? 'Take Action'),
            );
        }

        $status = strtolower((string) ($doc['status'] ?? ''));
        $type = strtolower((string) ($doc['document_type'] ?? ''));
        $approval = strtolower((string) ($doc['approval_status'] ?? ''));
        $esign = strtolower((string) ($doc['esign_status'] ?? ''));

        $recordNo = (string) ($doc['related_record_no'] ?? '');
        $module = (string) ($doc['module_name'] ?? '');
        $recordType = (string) ($doc['related_record_type'] ?? '');
        if ($recordNo !== '' && $module !== '' && $this->tableExists('dms_required_document_rules')) {
            try {
                $svc = $this;
                $checklist = $svc->getRecordDocumentChecklist($module, $recordType, $recordNo);
                foreach (($checklist['items'] ?? array()) as $item) {
                    if ((string) ($item['status'] ?? '') === 'missing' && !empty($item['is_required'])) {
                        return array(
                            'action' => 'upload_missing',
                            'label' => 'Upload Missing Document',
                            'description' => 'Required: ' . (string) ($item['document_label'] ?? $item['document_type'] ?? 'document') . ' for ' . $recordNo,
                            'button' => 'Upload Document',
                        );
                    }
                }
            } catch (\Throwable $e) {
                /* ignore */
            }
        }

        if (strpos($type, 'invoice') !== false && $status === 'draft') {
            return array('action' => 'send_finance', 'label' => 'Send to Finance', 'description' => 'Vendor invoice uploaded — route to Finance for approval and payment.', 'button' => 'Send to Finance');
        }
        if (strpos($type, 'offer') !== false || strpos($type, 'appointment') !== false) {
            return array('action' => 'send_esign', 'label' => 'Send for E-Sign', 'description' => 'HR letter generated — send to employee for electronic signature.', 'button' => 'Send for E-Sign');
        }
        if (strpos($type, 'purchase order') !== false && strpos($approval, 'approv') !== false) {
            return array('action' => 'share_vendor', 'label' => 'Share with Vendor', 'description' => 'Purchase order approved — share final copy with vendor.', 'button' => 'Share with Vendor');
        }
        if (strpos($type, 'warranty') !== false || strpos($type, 'asset') !== false) {
            return array('action' => 'notify_assets', 'label' => 'Notify Assets Team', 'description' => 'Asset warranty expiring — notify Assets team for renewal.', 'button' => 'Notify Team');
        }
        if ($approval === 'pending approval' || $approval === 'in review' || strpos($status, 'pending') !== false) {
            return array('action' => 'review_approval', 'label' => 'Review Approval', 'description' => 'Document is waiting for approval action.', 'button' => 'Open Approvals');
        }
        if ($esign === 'pending' || strpos($esign, 'awaiting') !== false) {
            return array('action' => 'send_esign', 'label' => 'Complete E-Sign', 'description' => 'Document approved — pending electronic signature.', 'button' => 'Open E-Sign');
        }
        if ($status === 'signed' || $approval === 'approved') {
            return array('action' => 'lock_version', 'label' => 'Lock Final Version', 'description' => 'Approved and signed — lock the final document version.', 'button' => 'Lock Document');
        }
        if ($status === 'draft') {
            return array('action' => 'send_approval', 'label' => 'Submit for Approval', 'description' => 'Document is in draft — submit for review.', 'button' => 'Submit');
        }

        return array(
            'action' => 'view',
            'label' => 'Review Document',
            'description' => 'Review linked ERP context and complete the document file.',
            'button' => 'Review',
        );
    }

    /**
     * Document templates — DMS fills ERP data only; no business calculations.
     *
     * @return array
     */
    protected function getDocumentTemplateCatalog()
    {
        return array(
            array('key' => 'offer_letter', 'name' => 'Offer Letter', 'module' => 'HRMS', 'record_type' => 'Employee', 'erp_source' => 'HRMS employee/candidate data'),
            array('key' => 'appointment_letter', 'name' => 'Appointment Letter', 'module' => 'HRMS', 'record_type' => 'Employee', 'erp_source' => 'HRMS joining data'),
            array('key' => 'purchase_order', 'name' => 'Purchase Order', 'module' => 'Procurement', 'record_type' => 'Purchase Order', 'erp_source' => 'Procurement PO data'),
            array('key' => 'vendor_agreement', 'name' => 'Vendor Agreement', 'module' => 'Procurement', 'record_type' => 'Vendor Contract', 'erp_source' => 'Procurement vendor data'),
            array('key' => 'sales_quotation', 'name' => 'Sales Quotation', 'module' => 'Sales', 'record_type' => 'Quotation', 'erp_source' => 'Sales quotation data'),
            array('key' => 'invoice_copy', 'name' => 'Invoice Copy', 'module' => 'Finance', 'record_type' => 'Vendor Invoice', 'erp_source' => 'Finance/Sales invoice data'),
            array('key' => 'payment_voucher', 'name' => 'Payment Voucher Copy', 'module' => 'Finance', 'record_type' => 'Payment Voucher', 'erp_source' => 'Finance voucher data'),
            array('key' => 'asset_handover', 'name' => 'Asset Handover Form', 'module' => 'Assets', 'record_type' => 'Asset Register', 'erp_source' => 'Assets assignment data'),
            array('key' => 'policy_ack', 'name' => 'Policy Acknowledgement', 'module' => 'HRMS', 'record_type' => 'HR Policy', 'erp_source' => 'Admin/HR policy data'),
        );
    }

    /**
     * Standard document types for AI classification.
     *
     * @return array
     */
    protected function getDocumentTypeCatalog()
    {
        return array(
            'Vendor Invoice', 'Purchase Order', 'Vendor Quotation', 'Offer Letter',
            'Appointment Letter', 'Employee ID Proof', 'Salary Slip', 'Asset Warranty',
            'GRN', 'Delivery Challan', 'Sales Quotation', 'Customer Contract',
            'Payment Voucher', 'Policy Document',
        );
    }

    /**
     * Metadata field schema per document type (mock/rule-based).
     *
     * @param string $documentType
     * @return array
     */
    protected function getMetadataFieldSchema($documentType)
    {
        $documentType = trim((string) $documentType);
        $schemas = array(
            'Vendor Invoice' => array(
                array('field_key' => 'invoice_no', 'field_label' => 'Invoice Number', 'field_type' => 'text', 'module_name' => 'Finance'),
                array('field_key' => 'vendor_name', 'field_label' => 'Vendor Name', 'field_type' => 'text', 'module_name' => 'Finance'),
                array('field_key' => 'invoice_date', 'field_label' => 'Invoice Date', 'field_type' => 'date', 'module_name' => 'Finance'),
                array('field_key' => 'amount', 'field_label' => 'Amount', 'field_type' => 'currency', 'module_name' => 'Finance'),
                array('field_key' => 'gst_amount', 'field_label' => 'GST Amount', 'field_type' => 'currency', 'module_name' => 'Finance'),
                array('field_key' => 'po_no', 'field_label' => 'PO Number', 'field_type' => 'text', 'module_name' => 'Finance'),
                array('field_key' => 'due_date', 'field_label' => 'Due Date', 'field_type' => 'date', 'module_name' => 'Finance'),
            ),
            'Offer Letter' => array(
                array('field_key' => 'employee_name', 'field_label' => 'Employee Name', 'field_type' => 'text', 'module_name' => 'HRMS'),
                array('field_key' => 'employee_code', 'field_label' => 'Employee Code', 'field_type' => 'text', 'module_name' => 'HRMS'),
                array('field_key' => 'designation', 'field_label' => 'Designation', 'field_type' => 'text', 'module_name' => 'HRMS'),
                array('field_key' => 'joining_date', 'field_label' => 'Joining Date', 'field_type' => 'date', 'module_name' => 'HRMS'),
                array('field_key' => 'department', 'field_label' => 'Department', 'field_type' => 'text', 'module_name' => 'HRMS'),
                array('field_key' => 'salary', 'field_label' => 'Salary', 'field_type' => 'text', 'module_name' => 'HRMS'),
                array('field_key' => 'signature_required', 'field_label' => 'Signature Required', 'field_type' => 'text', 'module_name' => 'HRMS'),
            ),
            'Purchase Order' => array(
                array('field_key' => 'rfq_number', 'field_label' => 'RFQ Number', 'field_type' => 'text', 'module_name' => 'Procurement'),
                array('field_key' => 'po_number', 'field_label' => 'PO Number', 'field_type' => 'text', 'module_name' => 'Procurement'),
                array('field_key' => 'vendor_name', 'field_label' => 'Vendor Name', 'field_type' => 'text', 'module_name' => 'Procurement'),
                array('field_key' => 'quotation_number', 'field_label' => 'Quotation Number', 'field_type' => 'text', 'module_name' => 'Procurement'),
                array('field_key' => 'delivery_date', 'field_label' => 'Delivery Date', 'field_type' => 'date', 'module_name' => 'Procurement'),
                array('field_key' => 'payment_terms', 'field_label' => 'Payment Terms', 'field_type' => 'text', 'module_name' => 'Procurement'),
            ),
            'GRN' => array(
                array('field_key' => 'grn_number', 'field_label' => 'GRN Number', 'field_type' => 'text', 'module_name' => 'Inventory'),
                array('field_key' => 'po_number', 'field_label' => 'PO Number', 'field_type' => 'text', 'module_name' => 'Inventory'),
                array('field_key' => 'warehouse', 'field_label' => 'Warehouse', 'field_type' => 'text', 'module_name' => 'Inventory'),
                array('field_key' => 'item_code', 'field_label' => 'Item Code', 'field_type' => 'text', 'module_name' => 'Inventory'),
                array('field_key' => 'received_quantity', 'field_label' => 'Received Quantity', 'field_type' => 'number', 'module_name' => 'Inventory'),
                array('field_key' => 'delivery_challan_no', 'field_label' => 'Delivery Challan Number', 'field_type' => 'text', 'module_name' => 'Inventory'),
            ),
            'Sales Quotation' => array(
                array('field_key' => 'customer_name', 'field_label' => 'Customer Name', 'field_type' => 'text', 'module_name' => 'Sales'),
                array('field_key' => 'quotation_number', 'field_label' => 'Quotation Number', 'field_type' => 'text', 'module_name' => 'Sales'),
                array('field_key' => 'sales_order_no', 'field_label' => 'Sales Order Number', 'field_type' => 'text', 'module_name' => 'Sales'),
                array('field_key' => 'invoice_number', 'field_label' => 'Invoice Number', 'field_type' => 'text', 'module_name' => 'Sales'),
                array('field_key' => 'contract_value', 'field_label' => 'Contract Value', 'field_type' => 'currency', 'module_name' => 'Sales'),
                array('field_key' => 'expiry_date', 'field_label' => 'Expiry Date', 'field_type' => 'date', 'module_name' => 'Sales'),
            ),
            'Asset Warranty' => array(
                array('field_key' => 'asset_code', 'field_label' => 'Asset Code', 'field_type' => 'text', 'module_name' => 'Assets'),
                array('field_key' => 'asset_name', 'field_label' => 'Asset Name', 'field_type' => 'text', 'module_name' => 'Assets'),
                array('field_key' => 'serial_number', 'field_label' => 'Serial Number', 'field_type' => 'text', 'module_name' => 'Assets'),
                array('field_key' => 'warranty_expiry', 'field_label' => 'Warranty Expiry', 'field_type' => 'date', 'module_name' => 'Assets'),
                array('field_key' => 'amc_vendor', 'field_label' => 'AMC Vendor', 'field_type' => 'text', 'module_name' => 'Assets'),
                array('field_key' => 'assigned_employee', 'field_label' => 'Assigned Employee', 'field_type' => 'text', 'module_name' => 'Assets'),
            ),
        );

        return isset($schemas[$documentType]) ? $schemas[$documentType] : array();
    }

    /**
     * Rule-based document classification from filename.
     *
     * @param string      $fileName
     * @param string|null $moduleName
     * @return array
     */
    protected function classifyDocumentFromFileName($fileName, $moduleName = null)
    {
        $fileName = (string) $fileName;
        $moduleName = $moduleName !== null ? trim((string) $moduleName) : '';
        $lower = strtolower($fileName);

        $rules = array(
            array('type' => 'Vendor Invoice', 'module' => 'Finance', 'keywords' => array('invoice', 'inv-', 'inv '), 'confidence' => 94),
            array('type' => 'Purchase Order', 'module' => 'Procurement', 'keywords' => array('po-', 'purchase order', 'purchase_order'), 'confidence' => 91),
            array('type' => 'Vendor Quotation', 'module' => 'Procurement', 'keywords' => array('vendor quotation', 'vq-', 'vendor quote'), 'confidence' => 88),
            array('type' => 'Offer Letter', 'module' => 'HRMS', 'keywords' => array('offer letter', 'offer-', 'offer_'), 'confidence' => 89),
            array('type' => 'Appointment Letter', 'module' => 'HRMS', 'keywords' => array('appointment', 'joining letter'), 'confidence' => 87),
            array('type' => 'Employee ID Proof', 'module' => 'HRMS', 'keywords' => array('id proof', 'aadhar', 'passport', 'id_proof'), 'confidence' => 86),
            array('type' => 'Salary Slip', 'module' => 'HRMS', 'keywords' => array('salary', 'payslip', 'pay slip'), 'confidence' => 85),
            array('type' => 'Asset Warranty', 'module' => 'Assets', 'keywords' => array('warranty', 'amc'), 'confidence' => 86),
            array('type' => 'GRN', 'module' => 'Inventory', 'keywords' => array('grn', 'goods receipt'), 'confidence' => 88),
            array('type' => 'Delivery Challan', 'module' => 'Inventory', 'keywords' => array('challan', 'delivery challan'), 'confidence' => 87),
            array('type' => 'Sales Quotation', 'module' => 'Sales', 'keywords' => array('quotation', 'sq-', 'sales quote'), 'confidence' => 85),
            array('type' => 'Customer Contract', 'module' => 'Sales', 'keywords' => array('customer contract', 'contract', 'agreement'), 'confidence' => 84),
            array('type' => 'Payment Voucher', 'module' => 'Finance', 'keywords' => array('payment voucher', 'voucher', 'pv-'), 'confidence' => 83),
            array('type' => 'Policy Document', 'module' => 'HRMS', 'keywords' => array('policy', 'handbook'), 'confidence' => 82),
        );

        $matched = array('document_type' => 'Policy Document', 'module_name' => $moduleName !== '' ? $moduleName : 'Admin', 'confidence' => 65);
        foreach ($rules as $rule) {
            foreach ($rule['keywords'] as $kw) {
                if (strpos($lower, $kw) !== false) {
                    $matched = array(
                        'document_type' => $rule['type'],
                        'module_name' => $moduleName !== '' ? $moduleName : $rule['module'],
                        'confidence' => $rule['confidence'],
                    );
                    break 2;
                }
            }
        }

        if (preg_match('/\bINV[- ]?([0-9]+)\b/i', $fileName, $m)) {
            $matched['invoice_no'] = 'INV-' . $m[1];
        }
        if (preg_match('/\bPO[- ]?([0-9]{4}[- ]?[0-9]+)\b/i', $fileName, $m)) {
            $matched['linked_record_no'] = 'PO-' . str_replace(' ', '-', $m[1]);
        }
        if (preg_match('/\bEMP([0-9]+)\b/i', $fileName, $m)) {
            $matched['employee_code'] = 'EMP' . $m[1];
        }

        return $matched;
    }

    /**
     * @param string $documentType
     * @param string $fileName
     * @return array
     */
    protected function mockExtractedFieldValues($documentType, $fileName)
    {
        $documentType = (string) $documentType;
        $fileName = (string) $fileName;
        $schema = $this->getMetadataFieldSchema($documentType);
        $fields = array();

        $mockValues = array(
            'Vendor Invoice' => array(
                'invoice_no' => 'INV-0425', 'vendor_name' => 'ABC Traders', 'invoice_date' => '2026-06-01',
                'amount' => '45000', 'gst_amount' => '8100', 'po_no' => 'PO-2026-0008', 'due_date' => '2026-07-15',
            ),
            'Offer Letter' => array(
                'employee_name' => 'Rahul Sharma', 'employee_code' => 'EMP001', 'designation' => 'Software Engineer',
                'joining_date' => '2026-07-01', 'department' => 'IT', 'salary' => 'From ERP', 'signature_required' => 'Yes',
            ),
            'Asset Warranty' => array(
                'asset_name' => 'Generator', 'asset_code' => 'AST-GEN-001', 'warranty_expiry' => '2027-06-30',
                'serial_number' => 'SN-88421', 'amc_vendor' => 'Service Co Ltd',
            ),
            'Purchase Order' => array(
                'po_number' => 'PO-2025-1456', 'vendor_name' => 'ABC Ltd', 'delivery_date' => '2026-07-20', 'payment_terms' => 'Net 30',
            ),
            'GRN' => array(
                'grn_number' => 'GRN-2025-0425', 'po_number' => 'PO-2025-1456', 'warehouse' => 'Main Store', 'received_quantity' => '120',
            ),
            'Sales Quotation' => array(
                'customer_name' => 'Acme Corp', 'quotation_number' => 'SQ-2025-118', 'expiry_date' => '2026-08-15',
            ),
        );

        $values = isset($mockValues[$documentType]) ? $mockValues[$documentType] : array();
        $confidenceBase = 88;

        foreach ($schema as $index => $def) {
            $key = $def['field_key'];
            $val = isset($values[$key]) ? $values[$key] : '';
            if ($val === '' && preg_match('/' . preg_quote($key, '/') . '/i', $fileName)) {
                $val = 'Detected from filename';
            }
            $fields[] = array(
                'field_key' => $key,
                'field_label' => $def['field_label'],
                'field_type' => $def['field_type'],
                'suggested_value' => $val,
                'confidence_score' => max(70, $confidenceBase - ($index * 2) - rand(0, 3)),
                'source' => 'ai_suggestion',
                'is_ai_suggested' => true,
                'is_user_confirmed' => false,
            );
        }

        return $fields;
    }

    /**
     * Mock OCR placeholder fields when OCR toggle is enabled in settings.
     *
     * @param string $documentType
     * @param string $fileName
     * @return array
     */
    protected function mockOcrPlaceholderFields($documentType, $fileName)
    {
        $documentType = (string) $documentType;
        $fields = array(
            array(
                'field_key' => 'ocr_page_count',
                'field_label' => 'OCR Page Count',
                'field_type' => 'number',
                'suggested_value' => '1',
                'confidence_score' => 72,
                'source' => 'ocr_placeholder',
                'is_ai_suggested' => true,
                'is_user_confirmed' => false,
            ),
            array(
                'field_key' => 'ocr_text_quality',
                'field_label' => 'OCR Text Quality',
                'field_type' => 'text',
                'suggested_value' => 'Good',
                'confidence_score' => 68,
                'source' => 'ocr_placeholder',
                'is_ai_suggested' => true,
                'is_user_confirmed' => false,
            ),
        );

        if (stripos($documentType, 'invoice') !== false || stripos($fileName, 'inv') !== false) {
            $fields[] = array(
                'field_key' => 'ocr_detected_invoice_block',
                'field_label' => 'OCR Invoice Block',
                'field_type' => 'text',
                'suggested_value' => 'Header + line items detected (placeholder)',
                'confidence_score' => 65,
                'source' => 'ocr_placeholder',
                'is_ai_suggested' => true,
                'is_user_confirmed' => false,
            );
        }

        return $fields;
    }

    /**
     * @return array
     */
    public function getDmsHealthStatus()
    {
        $required = array(
            'dms_documents',
            'dms_document_versions',
            'dms_approvals',
            'dms_esign_requests',
            'dms_document_shares',
            'dms_access_requests',
            'dms_audit_logs',
            'dms_settings',
            'dms_metadata_fields',
            'dms_document_metadata',
            'dms_ai_extractions',
            'dms_ai_rules',
            'dms_permission_rules',
            'dms_document_access',
            'dms_security_events',
            'dms_notifications',
            'dms_email_queue',
            'dms_smtp_profiles',
            'dms_email_delivery_logs',
            'dms_external_share_policies',
            'dms_external_share_access_logs',
            'dms_required_document_rules',
            'dms_required_document_status',
            'dms_workflows',
            'dms_workflow_steps',
            'dms_workflow_instances',
            'dms_workflow_tasks',
            'dms_document_checkouts',
            'dms_version_compare_sessions',
        );

        $missing = array();
        $present = array();
        foreach ($required as $table) {
            if (!$this->tableExists($table)) {
                $missing[] = $table;
            } else {
                $present[] = $table;
            }
        }

        $counts = array();
        if (empty($missing)) {
            $countTables = array(
                'documents' => 'dms_documents',
                'approvals' => 'dms_approvals',
                'esign' => 'dms_esign_requests',
                'shares' => 'dms_document_shares',
                'metadata_fields' => 'dms_metadata_fields',
                'ai_rules' => 'dms_ai_rules',
                'required_rules' => 'dms_required_document_rules',
                'notifications' => 'dms_notifications',
                'settings' => 'dms_settings',
                'workflows' => 'dms_workflows',
                'workflow_tasks' => 'dms_workflow_tasks',
            );
            foreach ($countTables as $key => $table) {
                try {
                    $counts[$key] = (int) $this->dmsDb()->table($table)->countAllResults();
                } catch (\Throwable $e) {
                    $counts[$key] = 0;
                }
            }
        }

        return array(
            'ready' => empty($missing),
            'missing_tables' => $missing,
            'present_tables' => $present,
            'seed_counts' => $counts,
            'message' => empty($missing)
                ? 'DMS database is ready.'
                : 'Import database/dms_tables.sql and database/dms_phase6_security.sql.',
            'sql_files' => array('database/dms_tables.sql', 'database/dms_phase6_security.sql'),
            'sql_file' => 'database/dms_tables.sql',
        );
    }

    /**
     * @param string $documentType
     * @return string
     */
    protected function defaultSmartNextActionForType($documentType)
    {
        $map = array(
            'Vendor Invoice' => 'Send to Finance',
            'Offer Letter' => 'Send for E-Sign',
            'Appointment Letter' => 'Send for E-Sign',
            'Purchase Order' => 'Share with Vendor',
            'Asset Warranty' => 'Notify Asset Team Before Expiry',
            'GRN' => 'Link Delivery Challan',
            'Employee ID Proof' => 'Request Missing Document',
            'Customer Contract' => 'Send for E-Sign',
            'Payment Voucher' => 'Send to Finance',
        );

        return isset($map[$documentType]) ? $map[$documentType] : 'Submit for Approval';
    }

    /**
     * @return bool
     */
    protected function isAuditLoggingEnabled()
    {
        $general = $this->getSettingValue('general_settings');
        if (is_array($general) && array_key_exists('audit_logs_enabled', $general)) {
            return (bool) $general['audit_logs_enabled'];
        }

        $flag = $this->getSettingValue('audit_logs_enabled', '1');

        return (string) $flag === '1' || $flag === true || $flag === 1;
    }

    /**
     * @return array
     */
    protected function getUploadFileRules()
    {
        $security = $this->getSettingValue('security_file_rules');
        if (is_array($security) && !empty($security)) {
            $allowed = isset($security['allowed_file_types']) ? $security['allowed_file_types'] : '';
            $blocked = isset($security['blocked_file_types']) ? $security['blocked_file_types'] : '';
            return array(
                'max_file_size_mb' => max(1, min(100, (int) ($security['max_file_size_mb'] ?? 25))),
                'allowed_extensions' => $this->parseExtensionList($allowed, array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'txt', 'csv')),
                'blocked_extensions' => $this->parseExtensionList($blocked, array('php', 'php3', 'php4', 'php5', 'phtml', 'exe', 'bat', 'cmd', 'sh', 'js', 'jar', 'msi', 'com', 'scr', 'html', 'htm', 'svg')),
                'scan_uploads_placeholder' => !empty($security['scan_uploads_placeholder']),
                'preserve_original_filename' => !empty($security['preserve_original_filename']),
                'generate_safe_filename' => !isset($security['generate_safe_filename']) || !empty($security['generate_safe_filename']),
                'duplicate_detection' => true,
            );
        }

        $stored = $this->getSettingValue('file_rules');
        if (is_array($stored) && !empty($stored)) {
            if (!isset($stored['blocked_extensions'])) {
                $stored['blocked_extensions'] = array('php', 'php3', 'php4', 'php5', 'phtml', 'exe', 'bat', 'cmd', 'sh', 'js', 'jar', 'msi', 'com', 'scr');
            }
            return $stored;
        }

        $maxSize = (int) $this->getSettingValue('max_file_size_mb', 25);
        $allowed = $this->getSettingValue('allowed_file_types', 'pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg,txt,csv');
        $extensions = is_string($allowed)
            ? array_values(array_filter(array_map('trim', explode(',', strtolower($allowed)))))
            : array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'png', 'jpg', 'jpeg', 'txt', 'csv');

        return array(
            'max_file_size_mb' => $maxSize > 0 ? $maxSize : 25,
            'allowed_extensions' => $extensions,
            'blocked_extensions' => array('php', 'php3', 'php4', 'php5', 'phtml', 'exe', 'bat', 'cmd', 'sh', 'js', 'jar', 'msi', 'com', 'scr'),
            'scan_uploads_placeholder' => false,
            'preserve_original_filename' => false,
            'generate_safe_filename' => true,
            'duplicate_detection' => true,
        );
    }

    /**
     * @param mixed $value
     * @param array $fallback
     * @return array
     */
    protected function parseExtensionList($value, array $fallback = array())
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map('strtolower', array_map('trim', $value))));
        }
        if (is_string($value) && trim($value) !== '') {
            return array_values(array_filter(array_map('trim', explode(',', strtolower($value)))));
        }

        return $fallback;
    }

    /**
     * @return array
     */
    protected function getAiSettingsConfig()
    {
        $stored = $this->getSettingValue('ai_settings');
        if (is_array($stored) && !empty($stored)) {
            return $stored;
        }

        return array(
            'enable_smart_metadata' => true,
            'enable_ocr_placeholder' => false,
            'require_human_review' => true,
            'auto_apply_high_confidence' => false,
            'confidence_threshold' => 75,
            'ai_provider' => 'Internal Rule Engine',
        );
    }

    /**
     * @param string $text
     * @return array
     */
    protected function resolveActionTypeFromText($text)
    {
        $lower = strtolower(trim((string) $text));
        $map = array(
            'send to finance' => array('action' => 'send_finance', 'label' => 'Send to Finance', 'button' => 'Send to Finance'),
            'send for e-sign' => array('action' => 'send_esign', 'label' => 'Send for E-Sign', 'button' => 'Send for E-Sign'),
            'share with vendor' => array('action' => 'share_vendor', 'label' => 'Share with Vendor', 'button' => 'Share with Vendor'),
            'notify assets' => array('action' => 'notify_assets', 'label' => 'Notify Assets Team', 'button' => 'Notify Team'),
            'notify asset team' => array('action' => 'notify_assets', 'label' => 'Notify Assets Team', 'button' => 'Notify Team'),
            'lock final version' => array('action' => 'lock_version', 'label' => 'Lock Final Version', 'button' => 'Lock Document'),
            'submit for approval' => array('action' => 'send_approval', 'label' => 'Submit for Approval', 'button' => 'Submit'),
            'request missing document' => array('action' => 'link_related', 'label' => 'Request Missing Document', 'button' => 'Upload Missing'),
            'attach delivery challan' => array('action' => 'link_related', 'label' => 'Attach Delivery Challan', 'button' => 'Upload Document'),
            'link delivery challan' => array('action' => 'link_related', 'label' => 'Link Delivery Challan', 'button' => 'Upload Document'),
            'open approvals' => array('action' => 'review_approval', 'label' => 'Review Approval', 'button' => 'Open Approvals'),
        );

        foreach ($map as $needle => $action) {
            if (strpos($lower, $needle) !== false) {
                return $action;
            }
        }

        if (strpos($lower, 'finance') !== false) {
            return array('action' => 'send_finance', 'label' => 'Send to Finance', 'button' => 'Send to Finance');
        }
        if (strpos($lower, 'e-sign') !== false || strpos($lower, 'esign') !== false) {
            return array('action' => 'send_esign', 'label' => 'Send for E-Sign', 'button' => 'Send for E-Sign');
        }
        if (strpos($lower, 'vendor') !== false) {
            return array('action' => 'share_vendor', 'label' => 'Share with Vendor', 'button' => 'Share with Vendor');
        }
        if (strpos($lower, 'lock') !== false) {
            return array('action' => 'lock_version', 'label' => 'Lock Final Version', 'button' => 'Lock Document');
        }

        return array('action' => 'custom', 'label' => 'Smart Next Action', 'button' => 'Take Action');
    }

    /**
     * ERP record summary — values come from ERP context, not calculated by DMS.
     *
     * @param string $moduleName
     * @param string $recordNo
     * @param string $recordType
     * @return array
     */
    protected function buildErpRecordSummary($moduleName, $recordNo, $recordType = '')
    {
        return $this->getRecordSummary($moduleName, $recordNo, $recordType);
    }

    /**
     * @param string $recordNo
     * @param string $moduleName
     * @return string
     */
    protected function guessRecordTypeFromNo($recordNo, $moduleName)
    {
        $recordNo = strtoupper((string) $recordNo);
        if (strpos($recordNo, 'PO-') === 0) {
            return 'Purchase Order';
        }
        if (strpos($recordNo, 'EMP') === 0) {
            return 'Employee';
        }
        if (strpos($recordNo, 'GRN') === 0) {
            return 'GRN';
        }
        if (strpos($recordNo, 'INV') === 0) {
            return 'Vendor Invoice';
        }
        if (strpos($recordNo, 'AST') === 0) {
            return 'Asset Register';
        }
        if (strpos($recordNo, 'SQ-') === 0) {
            return 'Quotation';
        }

        $defaults = array(
            'HRMS' => 'Employee',
            'Finance' => 'Vendor Invoice',
            'Procurement' => 'Purchase Order',
            'Inventory' => 'GRN',
            'Assets' => 'Asset Register',
            'Sales' => 'Quotation',
        );

        return isset($defaults[$moduleName]) ? $defaults[$moduleName] : 'General';
    }


    /** Controller-free model helper: create a DMS notification from page models. */
    protected function createNotification(array $data)
    {
        if (!$this->tableExists('dms_notifications')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_notifications table missing. Demo notification success is disabled.'); }
        try {
            $now = $this->nowDateTime();
            $row = array(
                'brand_id' => (int) ($data['brand_id'] ?? 0),
                'branch_id' => (int) ($data['branch_id'] ?? 0),
                'module_name' => (string) ($data['module_name'] ?? $data['module_key'] ?? 'DMS'),
                'target_user_id' => isset($data['target_user_id']) ? (int) $data['target_user_id'] : null,
                'document_id' => isset($data['document_id']) ? (int) $data['document_id'] : null,
                'notification_type' => (string) ($data['notification_type'] ?? $data['type'] ?? 'info'),
                'title' => (string) ($data['title'] ?? 'DMS notification'),
                'message' => (string) ($data['message'] ?? ''),
                'action_url' => (string) ($data['action_url'] ?? 'dms'),
                'priority' => (string) ($data['priority'] ?? 'normal'),
                'status' => (string) ($data['status'] ?? 'unread'),
                'created_at' => $now,
                'updated_at' => $now,
            );
            $this->dmsDb()->table('dms_notifications')->insert($row);
            return array('success' => true, 'id' => (int) $this->dmsDb()->insertID());
        } catch (\Throwable $e) { log_message('error', 'DMS model notification failed: ' . $e->getMessage()); return array('success' => false, 'message' => 'Notification could not be created.'); }
    }

    protected function notifyWorkflowEvent($event, array $data)
    {
        $typeMap = array('approval_requested'=>'approval','approval_completed'=>'approval','signature_requested'=>'esign','signature_completed'=>'esign','metadata_review_required'=>'metadata','document_locked'=>'lock','document_shared'=>'share','low_confidence_ai'=>'metadata');
        $data['notification_type'] = $data['notification_type'] ?? ($typeMap[$event] ?? (string) $event);
        $result = $this->createNotification($data);
        if (!empty($data['queue_email'])) {
            $this->queueEmail(array('document_id'=>$data['document_id'] ?? null,'recipient_email'=>$data['recipient_email'] ?? '','recipient_name'=>$data['recipient_name'] ?? '','subject'=>$data['title'] ?? 'DMS workflow update','body'=>$data['message'] ?? '','event_key'=>(string) $event));
        }
        return $result;
    }

    protected function queueEmail(array $data)
    {
        if (!$this->tableExists('dms_email_queue')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_email_queue table missing. Demo email-queue success is disabled.'); }
        try {
            $now = $this->nowDateTime();
            $queueNo = (string) ($data['queue_no'] ?? ('DMS-MAIL-' . date('Ymd-His') . '-' . strtoupper(substr(sha1(microtime(true) . json_encode($data)), 0, 5))));
            $row = array(
                'queue_no' => $queueNo,
                'document_id' => isset($data['document_id']) ? (int) $data['document_id'] : null,
                'profile_key' => (string) ($data['profile_key'] ?? 'default_smtp'),
                'sender_email' => (string) ($data['sender_email'] ?? ''),
                'sender_name' => (string) ($data['sender_name'] ?? ''),
                'reply_to_email' => (string) ($data['reply_to_email'] ?? ''),
                'recipient_email' => (string) ($data['recipient_email'] ?? ''),
                'recipient_name' => (string) ($data['recipient_name'] ?? ''),
                'cc_emails' => (string) ($data['cc_emails'] ?? ''),
                'bcc_emails' => (string) ($data['bcc_emails'] ?? ''),
                'subject' => (string) ($data['subject'] ?? 'DMS update'),
                'body' => (string) ($data['body'] ?? ''),
                'html_body' => (string) ($data['html_body'] ?? $data['body'] ?? ''),
                'event_key' => (string) ($data['event_key'] ?? 'notification'),
                'template_key' => (string) ($data['template_key'] ?? ''),
                'priority' => (string) ($data['priority'] ?? 'normal'),
                'scheduled_at' => !empty($data['scheduled_at']) ? (string) $data['scheduled_at'] : null,
                'attempts' => 0,
                'max_attempts' => isset($data['max_attempts']) ? (int) $data['max_attempts'] : 3,
                'status' => 'queued',
                'metadata_json' => !empty($data['metadata_json']) ? (string) $data['metadata_json'] : null,
                'created_at' => $now,
                'updated_at' => $now,
            );
            $row = $this->filterExistingColumns('dms_email_queue', $row);
            if (empty($row['recipient_email'])) { return array('success'=>false,'message'=>'Recipient email is required.'); }
            $this->dmsDb()->table('dms_email_queue')->insert($row);
            return array('success'=>true,'id'=>(int)$this->dmsDb()->insertID(), 'queue_no'=>$queueNo);
        } catch (\Throwable $e) { log_message('error', 'DMS model email queue failed: ' . $e->getMessage()); return array('success'=>false,'message'=>'Email could not be queued.'); }
    }

    protected function getNotifications(array $filters = array(), $limit = 15)
    {
        if (!$this->tableExists('dms_notifications')) { return array('items'=>array(), 'unread_count'=>0); }
        try {
            $builder = $this->dmsDb()->table('dms_notifications')->orderBy('created_at', 'DESC')->limit(max(1, (int) $limit));
            if (!empty($filters['target_user_id'])) { $builder->where('target_user_id', (int) $filters['target_user_id']); }
            $rows = $builder->get()->getResultArray(); $items = array(); $unread = 0;
            foreach ($rows as $row) { $isUnread = strtolower((string)($row['status'] ?? 'unread')) !== 'read'; if ($isUnread) { $unread++; } $actionUrl = (string)($row['action_url'] ?? ''); $createdAt = (string)($row['created_at'] ?? ''); $items[] = array('id'=>(int)($row['id'] ?? 0),'type'=>(string)($row['notification_type'] ?? 'info'),'title'=>(string)($row['title'] ?? ''),'message'=>(string)($row['message'] ?? ''),'module'=>(string)($row['module_name'] ?? 'DMS'),'document_id'=>(int)($row['document_id'] ?? 0),'action_url'=>$actionUrl,'link'=>$actionUrl,'priority'=>(string)($row['priority'] ?? 'normal'),'created_at'=>$createdAt,'time'=>$createdAt,'is_read'=>$isUnread ? 0 : 1,'unread'=>$isUnread); }
            return array('items'=>$items, 'unread_count'=>$unread);
        } catch (\Throwable $e) { log_message('error', 'DMS model notifications fetch failed: ' . $e->getMessage()); return array('items'=>array(), 'unread_count'=>0); }
    }

    protected function updateRequiredDocumentStatus(array $ctx)
    {
        if (!$this->tableExists('dms_required_document_status')) { return array('success'=>true, 'mock'=>true); }
        try {
            $module = (string)($ctx['module_name'] ?? '');
            $recordNo = (string)($ctx['record_no'] ?? $ctx['related_record_no'] ?? '');
            if ($module === '' || $recordNo === '') { return array('success'=>false, 'message'=>'Module and record are required.'); }
            $documents = 0;
            if ($this->tableExists('dms_documents')) { $documents = $this->dmsDb()->table('dms_documents')->where('module_name', $module)->where('related_record_no', $recordNo)->where('deleted_at', null)->countAllResults(); }
            $now = $this->nowDateTime();
            $exists = $this->dmsDb()->table('dms_required_document_status')->where('module_name', $module)->where('record_no', $recordNo)->get()->getRowArray();
            $row = array('module_name'=>$module,'record_type'=>(string)($ctx['record_type'] ?? ''),'record_no'=>$recordNo,'record_id'=>(string)($ctx['record_id'] ?? ''),'available_count'=>$documents,'completion_status'=>$documents > 0 ? 'Available' : 'Missing','updated_at'=>$now);
            if ($exists) { $this->dmsDb()->table('dms_required_document_status')->where('id', (int)$exists['id'])->update($row); } else { $row['created_at'] = $now; $this->dmsDb()->table('dms_required_document_status')->insert($row); }
            return array('success'=>true, 'available_count'=>$documents);
        } catch (\Throwable $e) { log_message('error', 'DMS required status failed: ' . $e->getMessage()); return array('success'=>false, 'message'=>'Required document status could not be updated.'); }
    }

    protected function getMissingRadar(array $filters = array())
    {
        if (!$this->tableExists('dms_required_document_status')) { return array('items'=>array()); }
        try { return array('items'=>$this->dmsDb()->table('dms_required_document_status')->where('completion_status !=', 'Available')->limit(50)->get()->getResultArray()); }
        catch (\Throwable $e) { return array('items'=>array()); }
    }

    protected function getCompletenessScores(array $filters = array())
    {
        if (!$this->tableExists('dms_required_document_status')) { return array('items'=>array()); }
        try { $rows = $this->dmsDb()->table('dms_required_document_status')->select('module_name, completion_status')->get()->getResultArray(); $bucket = array(); foreach ($rows as $r) { $m = (string)($r['module_name'] ?? 'DMS'); if (!isset($bucket[$m])) { $bucket[$m] = array('total'=>0,'done'=>0); } $bucket[$m]['total']++; if ((string)($r['completion_status'] ?? '') === 'Available') { $bucket[$m]['done']++; } } $items = array(); foreach ($bucket as $m=>$v) { $items[] = array('module'=>$m, 'score'=>$v['total'] > 0 ? round(($v['done'] / $v['total']) * 100, 2) : 0, 'available'=>$v['done'], 'total'=>$v['total']); } return array('items'=>$items); } catch (\Throwable $e) { return array('items'=>array()); }
    }

    protected function getRequiredDocumentRules($module = '', $recordType = '')
    {
        if (!$this->tableExists('dms_required_document_rules')) { return array('rules'=>array()); }
        try { $b = $this->dmsDb()->table('dms_required_document_rules'); if ($module !== '') { $b->where('module_name', (string)$module); } if ($recordType !== '') { $b->groupStart()->where('record_type', (string)$recordType)->orWhere('record_type', '')->groupEnd(); } return array('rules'=>$b->orderBy('sort_order','ASC')->get()->getResultArray()); } catch (\Throwable $e) { return array('rules'=>array()); }
    }

    protected function getRecordDocumentChecklist($module, $recordType, $recordNo)
    {
        $rules = $this->getRequiredDocumentRules($module, $recordType); $items = array(); $required = 0; $found = 0;
        foreach (($rules['rules'] ?? array()) as $rule) { if (empty($rule['is_required'])) { continue; } $required++; $label = (string)($rule['document_label'] ?? $rule['document_type'] ?? 'Document'); $exists = false; try { if ($this->tableExists('dms_documents')) { $exists = (bool)$this->dmsDb()->table('dms_documents')->where('module_name', (string)$module)->where('related_record_no', (string)$recordNo)->like('document_type', (string)($rule['document_type'] ?? $label))->countAllResults(); } } catch (\Throwable $e) { $exists = false; } if ($exists) { $found++; } $items[] = array('document_label'=>$label,'document_type'=>(string)($rule['document_type'] ?? $label),'is_required'=>1,'status'=>$exists ? 'available' : 'missing'); }
        return array('items'=>$items, 'completeness'=>array('score'=>$required > 0 ? (int)round(($found/$required)*100) : 0, 'required'=>$required, 'available'=>$found, 'missing'=>max(0, $required-$found)));
    }

    protected function captureSignatureEvidence($documentId, array $data = array())
    {
        $documentId = (int)$documentId; if ($documentId <= 0) { return array('success'=>false); }
        try { $db = $this->dmsDb(); $doc = $this->tableExists('dms_documents') ? ($db->table('dms_documents')->where('id', $documentId)->get()->getRowArray() ?: array()) : array(); $hashBefore = (string)($doc['file_hash'] ?? ''); $evidenceHash = hash('sha256', json_encode(array('document_id'=>$documentId,'doc_hash'=>$hashBefore,'user'=>$this->currentUserId(),'ip'=>$this->requestIpAddress(),'at'=>date('c')), JSON_UNESCAPED_SLASHES)); $now = $this->nowDateTime(); if ($this->tableExists('dms_esign_events')) { $db->table('dms_esign_events')->insert(array('document_id'=>$documentId,'esign_request_id'=>isset($data['esign_id']) ? (int)$data['esign_id'] : null,'signer_user_id'=>$this->currentUserId(),'signer_name'=>(string)($data['signer_name'] ?? $this->currentUserName()),'signer_email'=>(string)($data['signer_email'] ?? ''),'action'=>(string)($data['action'] ?? 'signed'),'ip_address'=>$this->requestIpAddress(),'user_agent'=>$this->requestUserAgent(),'otp_verified'=>!empty($data['otp_verified']) ? 1 : 0,'document_hash_before'=>$hashBefore,'document_hash_after'=>$evidenceHash,'created_at'=>$now)); } if ($this->tableExists('dms_document_hashes')) { $db->table('dms_document_hashes')->insert(array('document_id'=>$documentId,'hash_type'=>'esign_evidence_sha256','hash_value'=>$evidenceHash,'created_by'=>$this->currentUserId(),'created_at'=>$now)); } if ($this->tableExists('dms_esign_certificates')) { $db->table('dms_esign_certificates')->insert(array('document_id'=>$documentId,'esign_request_id'=>isset($data['esign_id']) ? (int)$data['esign_id'] : null,'certificate_no'=>'CERT-'.date('Ymd').'-'.str_pad((string)$documentId,5,'0',STR_PAD_LEFT),'certificate_hash'=>$evidenceHash,'signer_name'=>(string)($data['signer_name'] ?? $this->currentUserName()),'signer_email'=>(string)($data['signer_email'] ?? ''),'signed_at'=>$now,'ip_address'=>$this->requestIpAddress(),'user_agent'=>$this->requestUserAgent(),'created_at'=>$now)); } return array('success'=>true, 'hash'=>$evidenceHash); } catch (\Throwable $e) { log_message('error', 'DMS e-sign evidence failed: ' . $e->getMessage()); return array('success'=>false); }
    }

    /**
     * @return \App\Services\Dms\DmsErpRecordService
     */
    protected function erpRecordService()
    {
        static $service = null;
        if ($service === null) {
            $service = new \App\Services\Dms\DmsErpRecordService();
        }

        return $service;
    }

    protected function getRecordSummary($moduleName, $recordNo, $recordType = '')
    {
        $moduleName = trim((string) $moduleName);
        $recordNo = trim((string) $recordNo);
        if ($moduleName === '' || $recordNo === '') {
            return array('found' => false, 'source' => 'invalid', 'module' => $moduleName, 'record_no' => $recordNo);
        }

        try {
            $summary = $this->erpRecordService()->getRecordSummary($moduleName, $recordNo, $recordType);
        } catch (\Throwable $e) {
            log_message('error', 'DmsBaseModel::getRecordSummary ERP lookup failed: ' . $e->getMessage());
            $summary = array('found' => false);
        }

        if (empty($summary['found'])) {
            return array(
                'found' => false,
                'source' => (string) ($summary['source'] ?? 'not_found'),
                'module' => $moduleName,
                'record_no' => $recordNo,
                'record_type' => (string) ($summary['record_type'] ?? $recordType),
                'title' => $moduleName . ' ' . $recordNo,
                'status' => 'Draft',
            );
        }

        $erpFields = isset($summary['fields']) && is_array($summary['fields']) ? $summary['fields'] : array();
        $employeeName = (string) ($erpFields['employee'] ?? $erpFields['employee_name'] ?? $summary['display_label'] ?? '');
        $employeeCode = (string) ($erpFields['employee_code'] ?? $erpFields['employee_id'] ?? $recordNo);

        return array_merge($summary, $erpFields, array(
            'employee_name' => $employeeName,
            'employee_id' => $employeeCode,
            'employee_code' => $employeeCode,
            'designation' => (string) ($erpFields['designation'] ?? $summary['designation'] ?? ''),
            'department' => (string) ($erpFields['department'] ?? $summary['department'] ?? ''),
            'joining_date' => (string) ($erpFields['joining_date'] ?? date('d M Y', strtotime('+30 days'))),
            'vendor_name' => (string) ($erpFields['vendor'] ?? $erpFields['vendor_name'] ?? $summary['party_name'] ?? ''),
            'po_number' => (string) ($erpFields['po_no'] ?? $erpFields['po_number'] ?? $recordNo),
            'invoice_number' => (string) ($erpFields['invoice_no'] ?? $recordNo),
            'asset_code' => (string) ($erpFields['asset_code'] ?? $recordNo),
        ));
    }

    protected function getTemplateFields($templateKey, $recordId, $moduleName = '')
    {
        $templateKey = (string) $templateKey;
        $recordId = (string) $recordId;
        $moduleName = trim((string) $moduleName);

        foreach ($this->getDocumentTemplateCatalog() as $item) {
            if ($item['key'] === $templateKey && $moduleName === '') {
                $moduleName = (string) ($item['module'] ?? '');
                break;
            }
        }

        if ($moduleName === '') {
            $moduleName = (stripos($templateKey, 'offer') !== false || stripos($templateKey, 'appointment') !== false) ? 'HRMS' : 'DMS';
        }

        $summary = $recordId !== '' ? $this->getRecordSummary($moduleName, $recordId, $templateKey) : array('found' => false);
        $companyName = getenv('DMS_COMPANY_NAME') ?: 'Acme Corp';
        $currentDate = date('d M Y');

        $fields = array(
            'company_name' => $companyName,
            'current_date' => $currentDate,
            'document_date' => $currentDate,
            'record_no' => (string) ($summary['record_no'] ?? $recordId),
            'module_name' => (string) ($summary['module'] ?? $moduleName),
            'record_type' => (string) ($summary['record_type'] ?? $templateKey),
            'status' => (string) ($summary['status'] ?? 'Draft'),
        );

        $key = strtolower($templateKey);
        if (strpos($key, 'offer') !== false || strpos($key, 'appointment') !== false) {
            $fields += array(
                'employee_name' => (string) ($summary['employee_name'] ?? '{{employee_name}}'),
                'employee_id' => (string) ($summary['employee_id'] ?? $summary['employee_code'] ?? '{{employee_id}}'),
                'employee_code' => (string) ($summary['employee_code'] ?? $summary['employee_id'] ?? '{{employee_id}}'),
                'designation' => (string) ($summary['designation'] ?? '{{designation}}'),
                'department' => (string) ($summary['department'] ?? '{{department}}'),
                'joining_date' => (string) ($summary['joining_date'] ?? '{{joining_date}}'),
                'salary_ctc' => (string) ($summary['salary_ctc'] ?? 'As per HRMS record'),
                'hr_signatory_name' => (string) ($summary['hr_signatory_name'] ?? 'HR Manager'),
            );
        } elseif (strpos($key, 'invoice') !== false || strpos($key, 'voucher') !== false) {
            $fields += array(
                'vendor_name' => (string) ($summary['vendor_name'] ?? '{{vendor_name}}'),
                'invoice_number' => (string) ($summary['invoice_number'] ?? '{{invoice_number}}'),
                'amount' => (string) ($summary['amount'] ?? '0.00'),
                'tax_amount' => (string) ($summary['tax_amount'] ?? '0.00'),
                'payment_terms' => (string) ($summary['payment_terms'] ?? 'As agreed'),
            );
        } elseif (strpos($key, 'po') !== false || strpos($key, 'purchase') !== false) {
            $fields += array(
                'vendor_name' => (string) ($summary['vendor_name'] ?? '{{vendor_name}}'),
                'po_number' => (string) ($summary['po_number'] ?? $recordId ?: '{{po_number}}'),
                'amount' => (string) ($summary['amount'] ?? '0.00'),
                'payment_terms' => (string) ($summary['payment_terms'] ?? 'As agreed'),
            );
        } elseif (strpos($key, 'asset') !== false) {
            $fields += array(
                'asset_code' => (string) ($summary['asset_code'] ?? '{{asset_code}}'),
                'asset_name' => (string) ($summary['asset'] ?? $summary['asset_name'] ?? '{{asset_name}}'),
            );
        }

        return array(
            'fields' => $fields,
            'fields_filled_from_erp' => $fields,
            'record_summary' => $summary,
            'source' => (string) ($summary['source'] ?? ($recordId !== '' ? 'erp' : 'template')),
        );
    }


    /**
     * Lightweight field cache so Step 1 lifecycle code does not break before SQL is imported.
     *
     * @var array<string,array<string,bool>>
     */
    protected static $dmsFieldCache = array();

    /**
     * @param string $table
     * @param string $column
     * @return bool
     */
    protected function tableHasColumn($table, $column)
    {
        $table = (string) $table;
        $column = (string) $column;
        if ($table === '' || $column === '' || !$this->tableExists($table)) {
            return false;
        }

        if (!isset(self::$dmsFieldCache[$table])) {
            self::$dmsFieldCache[$table] = array();
            try {
                foreach ($this->dmsDb()->getFieldNames($table) as $fieldName) {
                    self::$dmsFieldCache[$table][(string) $fieldName] = true;
                }
            } catch (\Throwable $e) {
                log_message('error', 'DMS field cache failed for ' . $table . ': ' . $e->getMessage());
            }
        }

        return isset(self::$dmsFieldCache[$table][$column]);
    }

    /**
     * @param string $table
     * @param array  $data
     * @return array
     */
    protected function filterExistingColumns($table, array $data)
    {
        if (!$this->tableExists($table)) {
            return $data;
        }

        if (!isset(self::$dmsFieldCache[$table])) {
            $this->tableHasColumn($table, '__init__');
        }

        if (empty(self::$dmsFieldCache[$table])) {
            return $data;
        }

        $filtered = array();
        foreach ($data as $key => $value) {
            if (isset(self::$dmsFieldCache[$table][(string) $key])) {
                $filtered[$key] = $value;
            }
        }

        return $filtered;
    }

    /**
     * @return array
     */
    protected function lifecycleCatalog()
    {
        return array(
            'document_scope' => array('erp_record', 'company_general', 'confidential', 'template_generated'),
            'source_type' => array('manual_upload', 'generated_template', 'scanner', 'mobile', 'email', 'api', 'erp', 'hrms', 'procurement', 'finance', 'inventory', 'asset', 'microsoft_office', 'google_workspace'),
            'lifecycle_status' => array('draft', 'uploaded', 'ocr_processing', 'metadata_review', 'classified', 'workflow_assigned', 'under_review', 'changes_requested', 'approved', 'published', 'checked_out', 'version_updated', 'shared', 'archived', 'retention_due', 'legal_hold', 'disposal_pending', 'disposed', 'locked'),
            'workflow_status' => array('not_started', 'assigned', 'in_progress', 'completed', 'rejected', 'cancelled', 'escalated'),
            'approval_status' => array('not_required', 'pending', 'approved', 'rejected', 'changes_requested', 'overdue', 'escalated'),
            'esign_status' => array('not_required', 'pending', 'sent', 'signed', 'declined', 'expired'),
            'version_status' => array('draft', 'current', 'checked_out', 'superseded', 'restored', 'locked'),
            'retention_status' => array('active', 'semi_active', 'archive_due', 'archived', 'legal_hold', 'disposal_due', 'disposal_pending', 'disposed'),
            'security_level' => array('public_internal', 'internal', 'confidential', 'restricted'),
        );
    }

    /**
     * @return array
     */
    public function getLifecycleBootstrap()
    {
        $catalog = $this->lifecycleCatalog();
        return array(
            'document_scopes' => $this->catalogOptions($catalog['document_scope']),
            'source_types' => $this->catalogOptions($catalog['source_type']),
            'lifecycle_statuses' => $this->catalogOptions($catalog['lifecycle_status']),
            'workflow_statuses' => $this->catalogOptions($catalog['workflow_status']),
            'approval_statuses' => $this->catalogOptions($catalog['approval_status']),
            'esign_statuses' => $this->catalogOptions($catalog['esign_status']),
            'version_statuses' => $this->catalogOptions($catalog['version_status']),
            'retention_statuses' => $this->catalogOptions($catalog['retention_status']),
            'security_levels' => $this->catalogOptions($catalog['security_level']),
        );
    }

    /**
     * Company-wide document type catalog used by upload, vault, dashboard, and settings.
     * This static fallback keeps Step 2 functional before the SQL seed is imported.
     *
     * @return array
     */
    public function getCompanyDocumentTypeCatalog()
    {
        $fallback = array(
            array('type_key' => 'gst_certificate', 'type_label' => 'GST Certificate', 'category' => 'Registration & Tax', 'compliance_area' => 'Tax Compliance', 'default_department' => 'Finance', 'default_security_level' => 'internal', 'requires_expiry' => 0, 'requires_renewal' => 0, 'renewal_reminder_days' => 30, 'criticality' => 'high', 'is_mandatory' => 1, 'sort_order' => 10),
            array('type_key' => 'pan_card', 'type_label' => 'Company PAN', 'category' => 'Registration & Tax', 'compliance_area' => 'Tax Compliance', 'default_department' => 'Finance', 'default_security_level' => 'internal', 'requires_expiry' => 0, 'requires_renewal' => 0, 'renewal_reminder_days' => 30, 'criticality' => 'high', 'is_mandatory' => 1, 'sort_order' => 20),
            array('type_key' => 'trade_license', 'type_label' => 'Trade License', 'category' => 'License', 'compliance_area' => 'Statutory Compliance', 'default_department' => 'Administration', 'default_security_level' => 'confidential', 'requires_expiry' => 1, 'requires_renewal' => 1, 'renewal_reminder_days' => 45, 'criticality' => 'high', 'is_mandatory' => 1, 'sort_order' => 30),
            array('type_key' => 'factory_license', 'type_label' => 'Factory License', 'category' => 'License', 'compliance_area' => 'Factory Compliance', 'default_department' => 'Administration', 'default_security_level' => 'confidential', 'requires_expiry' => 1, 'requires_renewal' => 1, 'renewal_reminder_days' => 60, 'criticality' => 'critical', 'is_mandatory' => 1, 'sort_order' => 40),
            array('type_key' => 'fire_safety_license', 'type_label' => 'Fire Safety License', 'category' => 'License', 'compliance_area' => 'Safety Compliance', 'default_department' => 'Administration', 'default_security_level' => 'confidential', 'requires_expiry' => 1, 'requires_renewal' => 1, 'renewal_reminder_days' => 60, 'criticality' => 'critical', 'is_mandatory' => 1, 'sort_order' => 50),
            array('type_key' => 'pollution_control_certificate', 'type_label' => 'Pollution Control Certificate', 'category' => 'Certificate', 'compliance_area' => 'Environmental Compliance', 'default_department' => 'Administration', 'default_security_level' => 'confidential', 'requires_expiry' => 1, 'requires_renewal' => 1, 'renewal_reminder_days' => 60, 'criticality' => 'critical', 'is_mandatory' => 0, 'sort_order' => 60),
            array('type_key' => 'iso_certificate', 'type_label' => 'ISO Certificate', 'category' => 'Certificate', 'compliance_area' => 'Quality Compliance', 'default_department' => 'Operations', 'default_security_level' => 'internal', 'requires_expiry' => 1, 'requires_renewal' => 1, 'renewal_reminder_days' => 60, 'criticality' => 'high', 'is_mandatory' => 0, 'sort_order' => 70),
            array('type_key' => 'insurance_policy', 'type_label' => 'Insurance Policy', 'category' => 'Insurance', 'compliance_area' => 'Risk & Insurance', 'default_department' => 'Finance', 'default_security_level' => 'confidential', 'requires_expiry' => 1, 'requires_renewal' => 1, 'renewal_reminder_days' => 45, 'criticality' => 'high', 'is_mandatory' => 1, 'sort_order' => 80),
            array('type_key' => 'rent_agreement', 'type_label' => 'Rent Agreement', 'category' => 'Agreement', 'compliance_area' => 'Legal Compliance', 'default_department' => 'Legal', 'default_security_level' => 'restricted', 'requires_expiry' => 1, 'requires_renewal' => 1, 'renewal_reminder_days' => 60, 'criticality' => 'high', 'is_mandatory' => 0, 'sort_order' => 90),
            array('type_key' => 'board_resolution', 'type_label' => 'Board Resolution', 'category' => 'Corporate Records', 'compliance_area' => 'Corporate Governance', 'default_department' => 'Legal', 'default_security_level' => 'restricted', 'requires_expiry' => 0, 'requires_renewal' => 0, 'renewal_reminder_days' => 30, 'criticality' => 'high', 'is_mandatory' => 0, 'sort_order' => 100),
            array('type_key' => 'software_license', 'type_label' => 'Software License', 'category' => 'IT License', 'compliance_area' => 'IT Compliance', 'default_department' => 'IT', 'default_security_level' => 'internal', 'requires_expiry' => 1, 'requires_renewal' => 1, 'renewal_reminder_days' => 30, 'criticality' => 'medium', 'is_mandatory' => 0, 'sort_order' => 110),
            array('type_key' => 'ssl_certificate', 'type_label' => 'SSL Certificate', 'category' => 'IT Certificate', 'compliance_area' => 'IT Security', 'default_department' => 'IT', 'default_security_level' => 'confidential', 'requires_expiry' => 1, 'requires_renewal' => 1, 'renewal_reminder_days' => 30, 'criticality' => 'high', 'is_mandatory' => 0, 'sort_order' => 120),
            array('type_key' => 'import_export_code', 'type_label' => 'Import Export Code', 'category' => 'Registration & Tax', 'compliance_area' => 'Trade Compliance', 'default_department' => 'Finance', 'default_security_level' => 'internal', 'requires_expiry' => 0, 'requires_renewal' => 0, 'renewal_reminder_days' => 30, 'criticality' => 'high', 'is_mandatory' => 0, 'sort_order' => 130),
            array('type_key' => 'fssai_license', 'type_label' => 'FSSAI License', 'category' => 'License', 'compliance_area' => 'Food Safety Compliance', 'default_department' => 'Administration', 'default_security_level' => 'confidential', 'requires_expiry' => 1, 'requires_renewal' => 1, 'renewal_reminder_days' => 60, 'criticality' => 'high', 'is_mandatory' => 0, 'sort_order' => 140),
            array('type_key' => 'legal_agreement', 'type_label' => 'Legal Agreement', 'category' => 'Agreement', 'compliance_area' => 'Legal Compliance', 'default_department' => 'Legal', 'default_security_level' => 'restricted', 'requires_expiry' => 1, 'requires_renewal' => 1, 'renewal_reminder_days' => 60, 'criticality' => 'high', 'is_mandatory' => 0, 'sort_order' => 150),
            array('type_key' => 'company_policy', 'type_label' => 'Company Policy', 'category' => 'Policy', 'compliance_area' => 'Internal Governance', 'default_department' => 'HRMS', 'default_security_level' => 'internal', 'requires_expiry' => 0, 'requires_renewal' => 0, 'renewal_reminder_days' => 30, 'criticality' => 'medium', 'is_mandatory' => 0, 'sort_order' => 160),
        );

        if ($this->tableExists('dms_company_document_types') && !$this->isTableEmpty('dms_company_document_types')) {
            try {
                $rows = $this->dmsDb()->table('dms_company_document_types')
                    ->where('status', 'Active')
                    ->orderBy('sort_order', 'ASC')
                    ->get()
                    ->getResultArray();
                if (!empty($rows)) {
                    return $rows;
                }
            } catch (\Throwable $e) {
                log_message('warning', 'DMS company document catalog fallback used: ' . $e->getMessage());
            }
        }

        return $fallback;
    }

    /**
     * @return array
     */
    public function getCompanyDocumentBootstrap()
    {
        $types = $this->getCompanyDocumentTypeCatalog();
        $categories = array();
        $areas = array();
        $criticalities = array('low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical');
        $options = array();

        foreach ($types as $row) {
            $key = (string) ($row['type_key'] ?? '');
            if ($key === '') {
                continue;
            }
            $label = (string) ($row['type_label'] ?? $this->humanizeLifecycleKey($key));
            $category = (string) ($row['category'] ?? 'Company Document');
            $area = (string) ($row['compliance_area'] ?? 'General Compliance');
            $categories[$category] = $category;
            $areas[$area] = $area;
            $options[] = array(
                'value' => $key,
                'label' => $label,
                'category' => $category,
                'compliance_area' => $area,
                'default_department' => (string) ($row['default_department'] ?? 'Administration'),
                'default_security_level' => (string) ($row['default_security_level'] ?? 'internal'),
                'requires_expiry' => (int) ($row['requires_expiry'] ?? 0),
                'requires_renewal' => (int) ($row['requires_renewal'] ?? 0),
                'renewal_reminder_days' => (int) ($row['renewal_reminder_days'] ?? 30),
                'criticality' => (string) ($row['criticality'] ?? 'medium'),
                'is_mandatory' => (int) ($row['is_mandatory'] ?? 0),
            );
        }

        return array(
            'types' => $options,
            'categories' => array_values($categories),
            'compliance_areas' => array_values($areas),
            'criticalities' => $criticalities,
            'renewal_statuses' => array(
                array('value' => 'not_due', 'label' => 'Not Due'),
                array('value' => 'due_soon', 'label' => 'Due Soon'),
                array('value' => 'expired', 'label' => 'Expired'),
                array('value' => 'renewal_in_progress', 'label' => 'Renewal In Progress'),
                array('value' => 'renewed', 'label' => 'Renewed'),
                array('value' => 'not_applicable', 'label' => 'Not Applicable'),
            ),
        );
    }

    /**
     * @param string $value
     * @return string
     */
    protected function normalizeCompanyDocumentTypeKey($value)
    {
        $value = strtolower(trim((string) $value));
        $value = str_replace(array(' ', '-', '/', '.', '&'), '_', $value);
        $value = preg_replace('/[^a-z0-9_]+/', '', $value);
        $value = preg_replace('/_+/', '_', $value);
        return trim((string) $value, '_');
    }

    /**
     * @param string $typeKey
     * @return array
     */
    protected function resolveCompanyDocumentDefaults($typeKey)
    {
        $typeKey = $this->normalizeCompanyDocumentTypeKey($typeKey);
        foreach ($this->getCompanyDocumentTypeCatalog() as $row) {
            if ($this->normalizeCompanyDocumentTypeKey($row['type_key'] ?? '') === $typeKey) {
                return $row;
            }
        }
        return array(
            'type_key' => $typeKey !== '' ? $typeKey : 'company_document',
            'type_label' => $typeKey !== '' ? $this->humanizeLifecycleKey($typeKey) : 'Company Document',
            'category' => 'Company Document',
            'compliance_area' => 'General Compliance',
            'default_department' => 'Administration',
            'default_security_level' => 'internal',
            'requires_expiry' => 0,
            'requires_renewal' => 0,
            'renewal_reminder_days' => 30,
            'criticality' => 'medium',
            'is_mandatory' => 0,
        );
    }

    /**
     * @param array $data
     * @return array
     */
    protected function companyDocumentMetadataPayload(array $data)
    {
        $typeKey = $this->normalizeCompanyDocumentTypeKey($data['company_document_type'] ?? $data['document_type'] ?? 'company_document');
        $defaults = $this->resolveCompanyDocumentDefaults($typeKey);
        $number = (string) ($data['company_document_no'] ?? $data['registration_no'] ?? $data['license_no'] ?? $data['policy_no'] ?? $data['external_document_no'] ?? $data['related_record_no'] ?? $data['linked_record_id'] ?? '');
        return array(
            'company_document_type' => (string) ($defaults['type_key'] ?? $typeKey),
            'company_document_type_label' => (string) ($defaults['type_label'] ?? $this->humanizeLifecycleKey($typeKey)),
            'company_document_category' => (string) ($data['company_document_category'] ?? $data['category'] ?? $defaults['category'] ?? 'Company Document'),
            'compliance_area' => (string) ($data['compliance_area'] ?? $defaults['compliance_area'] ?? 'General Compliance'),
            'issuing_authority' => (string) ($data['issuing_authority'] ?? ''),
            'company_document_no' => $number,
            'registration_no' => (string) ($data['registration_no'] ?? ''),
            'license_no' => (string) ($data['license_no'] ?? ''),
            'policy_no' => (string) ($data['policy_no'] ?? ''),
            'external_document_no' => (string) ($data['external_document_no'] ?? $number),
            'valid_from' => (string) ($data['valid_from'] ?? ''),
            'valid_to' => (string) ($data['valid_to'] ?? $data['expiry_date'] ?? ''),
            'renewal_owner_user_id' => (string) ($data['renewal_owner_user_id'] ?? ''),
            'renewal_owner_name' => (string) ($data['renewal_owner_name'] ?? ''),
            'renewal_status' => (string) ($data['renewal_status'] ?? 'not_due'),
            'renewal_reminder_days' => (int) ($data['renewal_reminder_days'] ?? $defaults['renewal_reminder_days'] ?? 30),
            'criticality' => (string) ($data['criticality'] ?? $defaults['criticality'] ?? 'medium'),
            'notes' => (string) ($data['company_document_notes'] ?? ''),
        );
    }

    /**
     * @param array $data
     * @return array
     */
    protected function prepareCompanyDocumentFields(array $data)
    {
        $scope = strtolower(trim((string) ($data['document_scope'] ?? '')));
        if ($scope !== 'company_general') {
            return array();
        }

        $meta = $this->companyDocumentMetadataPayload($data);
        $fields = array(
            'document_scope' => 'company_general',
            'module_name' => 'Company',
            'company_document_type' => $meta['company_document_type'],
            'company_document_category' => $meta['company_document_category'],
            'compliance_area' => $meta['compliance_area'],
            'issuing_authority' => $meta['issuing_authority'] !== '' ? $meta['issuing_authority'] : null,
            'registration_no' => $meta['registration_no'] !== '' ? $meta['registration_no'] : null,
            'license_no' => $meta['license_no'] !== '' ? $meta['license_no'] : null,
            'policy_no' => $meta['policy_no'] !== '' ? $meta['policy_no'] : null,
            'external_document_no' => $meta['external_document_no'] !== '' ? $meta['external_document_no'] : null,
            'valid_from' => $meta['valid_from'] !== '' ? $meta['valid_from'] : null,
            'valid_to' => $meta['valid_to'] !== '' ? $meta['valid_to'] : null,
            'renewal_owner_user_id' => ctype_digit((string) $meta['renewal_owner_user_id']) ? (int) $meta['renewal_owner_user_id'] : null,
            'renewal_owner_name' => $meta['renewal_owner_name'] !== '' ? $meta['renewal_owner_name'] : null,
            'renewal_status' => $meta['renewal_status'] !== '' ? $meta['renewal_status'] : 'not_due',
            'criticality' => $meta['criticality'] !== '' ? $meta['criticality'] : 'medium',
            'company_document_notes' => $meta['notes'] !== '' ? $meta['notes'] : null,
        );

        return $this->filterExistingColumns('dms_documents', $fields);
    }

    /**
     * @param array $document
     * @return array
     */
    protected function normalizeCompanyDocumentFields(array $document)
    {
        $meta = $this->parseMetadataJson($document);
        $companyMeta = isset($meta['company_document']) && is_array($meta['company_document']) ? $meta['company_document'] : array();
        $typeKey = (string) ($document['company_document_type'] ?? $companyMeta['company_document_type'] ?? $companyMeta['type_key'] ?? '');
        $defaults = $this->resolveCompanyDocumentDefaults($typeKey);
        $validTo = (string) ($document['valid_to'] ?? $companyMeta['valid_to'] ?? $document['expiry_date'] ?? $meta['expiry_date'] ?? '');
        $today = strtotime(date('Y-m-d'));
        $expiryTs = $validTo !== '' ? strtotime($validTo) : false;
        $daysToExpiry = null;
        if ($expiryTs !== false) {
            $daysToExpiry = (int) floor(($expiryTs - $today) / 86400);
        }
        $renewalStatus = (string) ($document['renewal_status'] ?? $companyMeta['renewal_status'] ?? 'not_due');
        if ($daysToExpiry !== null) {
            $reminderDays = (int) ($document['renewal_reminder_days'] ?? $companyMeta['renewal_reminder_days'] ?? $defaults['renewal_reminder_days'] ?? 30);
            if ($daysToExpiry < 0) {
                $renewalStatus = 'expired';
            } elseif ($daysToExpiry <= $reminderDays && !in_array($renewalStatus, array('renewed', 'not_applicable'), true)) {
                $renewalStatus = 'due_soon';
            }
        }

        $document['company_document_type'] = (string) ($defaults['type_key'] ?? $typeKey);
        $document['company_document_type_label'] = (string) ($defaults['type_label'] ?? $this->humanizeLifecycleKey($typeKey));
        $document['company_document_category'] = (string) ($document['company_document_category'] ?? $companyMeta['company_document_category'] ?? $defaults['category'] ?? 'Company Document');
        $document['compliance_area'] = (string) ($document['compliance_area'] ?? $companyMeta['compliance_area'] ?? $defaults['compliance_area'] ?? 'General Compliance');
        $document['issuing_authority'] = (string) ($document['issuing_authority'] ?? $companyMeta['issuing_authority'] ?? '');
        $document['registration_no'] = (string) ($document['registration_no'] ?? $companyMeta['registration_no'] ?? '');
        $document['license_no'] = (string) ($document['license_no'] ?? $companyMeta['license_no'] ?? '');
        $document['policy_no'] = (string) ($document['policy_no'] ?? $companyMeta['policy_no'] ?? '');
        $document['external_document_no'] = (string) ($document['external_document_no'] ?? $companyMeta['external_document_no'] ?? $companyMeta['company_document_no'] ?? '');
        $document['valid_from'] = (string) ($document['valid_from'] ?? $companyMeta['valid_from'] ?? '');
        $document['valid_to'] = $validTo;
        $document['expiry_date'] = (string) ($document['expiry_date'] ?? $validTo);
        $document['renewal_owner_name'] = (string) ($document['renewal_owner_name'] ?? $companyMeta['renewal_owner_name'] ?? '');
        $document['renewal_status'] = $renewalStatus;
        $document['renewal_status_label'] = $this->humanizeLifecycleKey($renewalStatus);
        $document['renewal_reminder_days'] = (int) ($document['renewal_reminder_days'] ?? $companyMeta['renewal_reminder_days'] ?? $defaults['renewal_reminder_days'] ?? 30);
        $document['criticality'] = (string) ($document['criticality'] ?? $companyMeta['criticality'] ?? $defaults['criticality'] ?? 'medium');
        $document['criticality_label'] = $this->humanizeLifecycleKey($document['criticality']);
        $document['days_to_expiry'] = $daysToExpiry;
        $document['is_company_document'] = (($document['document_scope'] ?? '') === 'company_general') ? 1 : 0;
        return $document;
    }

    /**
     * @param array $keys
     * @return array
     */
    protected function catalogOptions(array $keys)
    {
        $items = array();
        foreach ($keys as $key) {
            $items[] = array('value' => $key, 'label' => $this->humanizeLifecycleKey($key));
        }
        return $items;
    }

    /**
     * @param string $key
     * @return string
     */
    protected function humanizeLifecycleKey($key)
    {
        $key = trim((string) $key);
        if ($key === '') {
            return '—';
        }
        return ucwords(str_replace('_', ' ', $key));
    }

    /**
     * @param string $field
     * @param mixed  $value
     * @param string $default
     * @return string
     */
    protected function normalizeLifecycleValue($field, $value, $default)
    {
        $field = (string) $field;
        $value = strtolower(trim(str_replace(array(' ', '-'), '_', (string) $value)));
        $default = (string) $default;
        $catalog = $this->lifecycleCatalog();

        $aliases = array(
            'approval_status' => array(
                'pending_approval' => 'pending',
                'in_review' => 'pending',
                'not_required' => 'not_required',
            ),
            'esign_status' => array(
                'pending_approval' => 'pending',
                'awaiting_signature' => 'pending',
                'rejected' => 'declined',
            ),
            'lifecycle_status' => array(
                'in_review' => 'under_review',
                'pending_approval' => 'under_review',
                'signed' => 'published',
                'deleted' => 'disposed',
            ),
            'retention_status' => array(
                'archive' => 'archived',
            ),
            'security_level' => array(
                'public' => 'public_internal',
            ),
        );

        if (isset($aliases[$field][$value])) {
            $value = $aliases[$field][$value];
        }

        if (!isset($catalog[$field]) || !in_array($value, $catalog[$field], true)) {
            return $default;
        }

        return $value;
    }

    /**
     * @param array $document
     * @return array
     */
    public function normalizeDocumentLifecycle(array $document)
    {
        $status = strtolower(trim((string) ($document['status'] ?? '')));
        $approval = (string) ($document['approval_status'] ?? '');
        $esign = (string) ($document['esign_status'] ?? '');
        $confidentiality = (string) ($document['confidentiality'] ?? $document['classification'] ?? 'Internal');

        $defaultLifecycle = 'uploaded';
        if ($status === 'draft') {
            $defaultLifecycle = 'draft';
        } elseif (in_array($status, array('in review', 'pending approval'), true)) {
            $defaultLifecycle = 'under_review';
        } elseif ($status === 'approved') {
            $defaultLifecycle = 'approved';
        } elseif ($status === 'signed') {
            $defaultLifecycle = 'published';
        } elseif ($status === 'archived') {
            $defaultLifecycle = 'archived';
        } elseif ($status === 'locked') {
            $defaultLifecycle = 'locked';
        } elseif ($status === 'rejected') {
            $defaultLifecycle = 'changes_requested';
        }

        $security = $this->deriveSecurityLevel($confidentiality);

        $document['document_scope'] = $this->normalizeLifecycleValue('document_scope', $document['document_scope'] ?? '', 'erp_record');
        $document['source_type'] = $this->normalizeLifecycleValue('source_type', $document['source_type'] ?? '', 'manual_upload');
        $document['lifecycle_status'] = $this->normalizeLifecycleValue('lifecycle_status', $document['lifecycle_status'] ?? '', $defaultLifecycle);
        $document['workflow_status'] = $this->normalizeLifecycleValue('workflow_status', $document['workflow_status'] ?? '', $defaultLifecycle === 'under_review' ? 'in_progress' : 'not_started');
        $document['approval_status'] = $this->normalizeLifecycleValue('approval_status', $approval, $approval !== '' ? 'pending' : 'not_required');
        $document['esign_status'] = $this->normalizeLifecycleValue('esign_status', $esign, $esign !== '' ? 'pending' : 'not_required');
        $document['version_status'] = $this->normalizeLifecycleValue('version_status', $document['version_status'] ?? '', $defaultLifecycle === 'locked' ? 'locked' : 'current');
        $document['retention_status'] = $this->normalizeLifecycleValue('retention_status', $document['retention_status'] ?? '', $defaultLifecycle === 'archived' ? 'archived' : 'active');
        $document['security_level'] = $this->normalizeLifecycleValue('security_level', $document['security_level'] ?? '', $security);
        if ($document['document_scope'] === 'confidential' && $document['security_level'] === 'internal') {
            $document['security_level'] = 'confidential';
        }
        if (in_array($document['security_level'], array('confidential', 'restricted'), true) && $document['document_scope'] === 'erp_record') {
            $document['document_scope'] = 'confidential';
        }
        $document['visibility'] = (string) ($document['visibility'] ?? $confidentiality ?: 'Internal');

        return $document;
    }

    /**
     * @param string $confidentiality
     * @return string
     */
    protected function deriveSecurityLevel($confidentiality)
    {
        $c = strtolower(trim((string) $confidentiality));
        if ($c === 'restricted') {
            return 'restricted';
        }
        if ($c === 'confidential') {
            return 'confidential';
        }
        if ($c === 'public' || $c === 'public internal' || $c === 'public_internal') {
            return 'public_internal';
        }
        return 'internal';
    }

    /**
     * @param array  $data
     * @param string $mode upload|template
     * @return array
     */
    protected function prepareLifecycleFieldsForDocument(array $data, $mode = 'upload')
    {
        $mode = (string) $mode;
        $approvalRequired = !empty($data['send_approval']) || !empty($data['approval_required']);
        $esignRequired = !empty($data['request_esign']) || !empty($data['esign_required']);
        $classification = (string) ($data['classification'] ?? $data['confidentiality'] ?? 'Internal');
        $securityInput = strtolower(trim((string) ($data['security_level'] ?? '')));
        if ($securityInput === 'restricted') {
            $classification = 'Restricted';
        } elseif ($securityInput === 'confidential') {
            $classification = 'Confidential';
        }
        $scope = (string) ($data['document_scope'] ?? '');
        if ($scope === '') {
            $scope = $mode === 'template' ? 'template_generated' : 'erp_record';
        }
        $classificationLower = strtolower(trim($classification));
        if ($scope === 'erp_record' && in_array($securityInput, array('restricted', 'confidential'), true)) {
            $scope = 'confidential';
        }
        if ($scope === 'erp_record' && in_array($classificationLower, array('restricted', 'confidential'), true)) {
            $scope = 'confidential';
        }
        $companyDefaults = array();
        if ($scope === 'company_general') {
            $companyDefaults = $this->resolveCompanyDocumentDefaults((string) ($data['company_document_type'] ?? $data['document_type'] ?? 'company_document'));
            if (empty($data['security_level']) && !empty($companyDefaults['default_security_level'])) {
                $classification = $this->humanizeLifecycleKey((string) $companyDefaults['default_security_level']);
            }
        }
        if (strtolower($classification) === 'restricted' && $scope === 'erp_record' && !empty($data['force_confidential_scope'])) {
            $scope = 'confidential';
        }

        $sourceDefault = $mode === 'template' ? 'generated_template' : 'manual_upload';
        if ($scope === 'company_general' && empty($data['source_type'])) {
            $sourceDefault = 'manual_upload';
        }

        $fields = array(
            'document_scope' => $scope,
            'source_type' => (string) ($data['source_type'] ?? $sourceDefault),
            'lifecycle_status' => (string) ($data['lifecycle_status'] ?? ($mode === 'template' ? 'draft' : 'uploaded')),
            'workflow_status' => (string) ($data['workflow_status'] ?? 'not_started'),
            'approval_status' => (string) ($data['approval_status'] ?? ($approvalRequired ? 'pending' : 'not_required')),
            'esign_status' => (string) ($data['esign_status'] ?? ($esignRequired ? 'pending' : 'not_required')),
            'version_status' => (string) ($data['version_status'] ?? ($mode === 'template' ? 'draft' : 'current')),
            'retention_status' => (string) ($data['retention_status'] ?? 'active'),
            'security_level' => (string) ($data['security_level'] ?? ($companyDefaults['default_security_level'] ?? $this->deriveSecurityLevel($classification))),
            'visibility' => (string) ($data['visibility'] ?? $classification),
            'renewal_reminder_days' => isset($data['renewal_reminder_days']) && $data['renewal_reminder_days'] !== '' ? (int) $data['renewal_reminder_days'] : ($scope === 'company_general' ? (int) ($companyDefaults['renewal_reminder_days'] ?? 30) : null),
            'preview_path' => (string) ($data['preview_path'] ?? ''),
            'generated_html_path' => (string) ($data['generated_html_path'] ?? ''),
            'generated_pdf_path' => (string) ($data['generated_pdf_path'] ?? ''),
            'is_generated' => $mode === 'template' || !empty($data['is_generated']) ? 1 : 0,
            'template_key' => (string) ($data['template_key'] ?? ''),
            'restricted_access_policy' => (string) ($data['restricted_access_policy'] ?? ''),
            'restricted_reason' => (string) ($data['restricted_reason'] ?? ''),
            'restricted_owner_user_id' => isset($data['restricted_owner_user_id']) && $data['restricted_owner_user_id'] !== '' ? (int) $data['restricted_owner_user_id'] : null,
            'restricted_owner_name' => (string) ($data['restricted_owner_name'] ?? ''),
            'is_external_share_allowed' => isset($data['is_external_share_allowed']) ? (int) !empty($data['is_external_share_allowed']) : 1,
            'is_download_allowed' => isset($data['is_download_allowed']) ? (int) !empty($data['is_download_allowed']) : 1,
            'is_print_allowed' => isset($data['is_print_allowed']) ? (int) !empty($data['is_print_allowed']) : 0,
            'require_access_reason' => isset($data['require_access_reason']) ? (int) !empty($data['require_access_reason']) : 0,
            'watermark_required' => isset($data['watermark_required']) ? (int) !empty($data['watermark_required']) : 0,
            'last_restricted_at' => null,
            'restricted_by' => null,
        );

        $normalized = $this->normalizeDocumentLifecycle($fields + array('confidentiality' => $classification));
        foreach (array('preview_path', 'generated_html_path', 'generated_pdf_path', 'template_key') as $nullable) {
            if ($fields[$nullable] === '') {
                $normalized[$nullable] = null;
            } else {
                $normalized[$nullable] = $fields[$nullable];
            }
        }
        $normalized['renewal_reminder_days'] = $fields['renewal_reminder_days'];
        $normalized['is_generated'] = $fields['is_generated'];
        $securityFinal = strtolower((string) ($normalized['security_level'] ?? 'internal'));
        if (in_array($securityFinal, array('confidential', 'restricted'), true) || ($normalized['document_scope'] ?? '') === 'confidential') {
            $normalized['restricted_access_policy'] = $fields['restricted_access_policy'] !== '' ? $fields['restricted_access_policy'] : ($securityFinal === 'restricted' ? 'restricted_explicit_only' : 'confidential_standard');
            $normalized['restricted_reason'] = $fields['restricted_reason'] !== '' ? $fields['restricted_reason'] : null;
            $normalized['restricted_owner_user_id'] = $fields['restricted_owner_user_id'] ?: $this->currentUserId();
            $normalized['restricted_owner_name'] = $fields['restricted_owner_name'] !== '' ? $fields['restricted_owner_name'] : $this->currentUserName();
            $normalized['is_external_share_allowed'] = 0;
            $normalized['is_download_allowed'] = $securityFinal === 'restricted' ? 0 : (int) $fields['is_download_allowed'];
            $normalized['is_print_allowed'] = 0;
            $normalized['require_access_reason'] = 1;
            $normalized['watermark_required'] = 1;
            $normalized['last_restricted_at'] = $this->nowDateTime();
            $normalized['restricted_by'] = $this->currentUserId();
            $normalized['confidentiality'] = $securityFinal === 'restricted' ? 'Restricted' : 'Confidential';
            $normalized['confidentiality_level'] = $securityFinal === 'restricted' ? 'Restricted' : 'Confidential';
            $normalized['visibility'] = $securityFinal === 'restricted' ? 'Restricted' : 'Confidential';
        }

        return $this->filterExistingColumns('dms_documents', $normalized);
    }

    /**
     * @param array $doc
     * @return bool
     */
    public function isConfidentialOrRestrictedDocument(array $doc)
    {
        $life = $this->normalizeDocumentLifecycle($doc);
        $scope = strtolower((string) ($life['document_scope'] ?? ''));
        $security = strtolower((string) ($life['security_level'] ?? ''));
        $conf = strtolower((string) ($doc['confidentiality'] ?? $doc['confidentiality_level'] ?? ''));
        return $scope === 'confidential'
            || in_array($security, array('confidential', 'restricted'), true)
            || in_array($conf, array('confidential', 'restricted'), true);
    }

    /**
     * @param array $doc
     * @return bool
     */
    public function isRestrictedDocument(array $doc)
    {
        $life = $this->normalizeDocumentLifecycle($doc);
        $security = strtolower((string) ($life['security_level'] ?? ''));
        $conf = strtolower((string) ($doc['confidentiality'] ?? $doc['confidentiality_level'] ?? ''));
        return $security === 'restricted' || $conf === 'restricted';
    }

    /**
     * @param array $doc
     * @return array
     */
    public function getDocumentSecurityPolicy(array $doc)
    {
        $life = $this->normalizeDocumentLifecycle($doc);
        $security = strtolower((string) ($life['security_level'] ?? 'internal'));
        $restricted = $security === 'restricted';
        $confidential = $security === 'confidential' || $restricted || (($life['document_scope'] ?? '') === 'confidential');
        $policyKey = (string) ($doc['restricted_access_policy'] ?? ($restricted ? 'restricted_explicit_only' : ($confidential ? 'confidential_standard' : 'internal_default')));
        $policyRow = array();
        if ($policyKey !== '' && $this->tableExists('dms_confidential_access_policies')) {
            try {
                $policyRow = $this->dmsDb()->table('dms_confidential_access_policies')
                    ->where('policy_key', $policyKey)
                    ->where('status', 'active')
                    ->get()
                    ->getRowArray() ?: array();
            } catch (\Throwable $e) {
                $policyRow = array();
            }
        }

        $previewDefault = isset($policyRow['can_preview_default']) ? (int) $policyRow['can_preview_default'] : (!$restricted || ((int) ($doc['allow_preview'] ?? 1) === 1) ? 1 : 0);
        $downloadDefault = isset($policyRow['can_download_default']) ? (int) $policyRow['can_download_default'] : (!$confidential && ((int) ($doc['is_download_allowed'] ?? 1) === 1) ? 1 : 0);
        $externalDefault = isset($policyRow['can_external_share_default']) ? (int) $policyRow['can_external_share_default'] : (!$confidential && ((int) ($doc['is_external_share_allowed'] ?? 1) === 1) ? 1 : 0);

        return array(
            'document_scope' => (string) ($life['document_scope'] ?? 'erp_record'),
            'security_level' => $security,
            'is_confidential' => $confidential,
            'is_restricted' => $restricted,
            'policy_key' => $policyKey,
            'can_preview_default' => $previewDefault === 1,
            'can_download_default' => $downloadDefault === 1 && ((int) ($doc['is_download_allowed'] ?? 1) === 1),
            'can_external_share_default' => $externalDefault === 1 && ((int) ($doc['is_external_share_allowed'] ?? 1) === 1),
            'require_access_reason' => $confidential || !empty($doc['require_access_reason']) || (!empty($policyRow) && (int) ($policyRow['require_access_reason'] ?? 0) === 1),
            'require_explicit_permission' => $restricted || (!empty($policyRow) && (int) ($policyRow['require_explicit_permission'] ?? 0) === 1),
            'watermark_required' => $confidential || !empty($doc['watermark_required']) || (!empty($policyRow) && (int) ($policyRow['watermark_required'] ?? 0) === 1),
        );
    }

    /**
     * @param int    $documentId
     * @param string $eventType
     * @param string $title
     * @param string $severity
     * @param string $status
     * @param array  $extra
     * @return bool
     */
    public function logDocumentSecurityEvent($documentId, $eventType, $title, $severity = 'info', $status = 'logged', array $extra = array())
    {
        $now = $this->nowDateTime();
        if ($this->tableExists('dms_security_events')) {
            try {
                $payload = array(
                    'document_id' => (int) $documentId > 0 ? (int) $documentId : null,
                    'user_id' => $this->currentUserId(),
                    'user_name' => $this->currentUserName(),
                    'event_type' => (string) $eventType,
                    'event_title' => (string) $title,
                    'event_description' => (string) ($extra['description'] ?? $title),
                    'severity' => (string) $severity,
                    'ip_address' => $this->requestIpAddress(),
                    'device_info' => $this->requestUserAgent(),
                    'status' => (string) $status,
                    'created_at' => $now,
                );
                $this->dmsDb()->table('dms_security_events')->insert($this->filterExistingColumns('dms_security_events', $payload));
            } catch (\Throwable $e) {
                log_message('error', 'DMS security event write failed: ' . $e->getMessage());
            }
        }

        if ($this->tableExists('dms_confidential_access_audit')) {
            try {
                $doc = array();
                if ((int) $documentId > 0 && $this->tableExists('dms_documents')) {
                    $doc = $this->dmsDb()->table('dms_documents')->where('id', (int) $documentId)->get()->getRowArray() ?: array();
                }
                $life = $this->normalizeDocumentLifecycle($doc);
                $ctx = array(
                    'document_id' => (int) $documentId > 0 ? (int) $documentId : null,
                    'user_id' => $this->currentUserId(),
                    'user_name' => $this->currentUserName(),
                    'user_role' => (string) ($extra['user_role'] ?? ''),
                    'permission_key' => (string) ($extra['permission_key'] ?? $eventType),
                    'decision' => (string) ($extra['decision'] ?? $status),
                    'reason' => (string) ($extra['reason'] ?? $title),
                    'security_level' => (string) ($life['security_level'] ?? ''),
                    'document_scope' => (string) ($life['document_scope'] ?? ''),
                    'ip_address' => $this->requestIpAddress(),
                    'device_info' => $this->requestUserAgent(),
                    'created_at' => $now,
                );
                $this->dmsDb()->table('dms_confidential_access_audit')->insert($this->filterExistingColumns('dms_confidential_access_audit', $ctx));
            } catch (\Throwable $e) {
                log_message('error', 'DMS confidential access audit failed: ' . $e->getMessage());
            }
        }

        return true;
    }

    /**
     * @param int    $documentId
     * @param string $permission
     * @param string $reason
     * @return array
     */
    public function createConfidentialAccessRequest($documentId, $permission, $reason = '')
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_confidential_access_requests')) {
            return array('success' => false, 'message' => 'Access request table is not available.');
        }
        try {
            $now = $this->nowDateTime();
            $payload = array(
                'document_id' => $documentId,
                'requester_user_id' => $this->currentUserId(),
                'requester_name' => $this->currentUserName(),
                'requester_role' => '',
                'requested_permission' => (string) $permission,
                'access_reason' => (string) $reason,
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            );
            $this->dmsDb()->table('dms_confidential_access_requests')->insert($this->filterExistingColumns('dms_confidential_access_requests', $payload));
            $id = (int) $this->dmsDb()->insertID();
            $this->logDocumentSecurityEvent($documentId, 'confidential_access_requested', 'Confidential document access requested', 'warning', 'pending', array(
                'permission_key' => $permission,
                'decision' => 'pending',
                'reason' => $reason,
            ));
            return array('success' => true, 'message' => 'Access request submitted.', 'request_id' => $id);
        } catch (\Throwable $e) {
            log_message('error', 'DMS confidential access request failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to submit access request.');
        }
    }

    /**
     * @param string $status
     * @return array
     */
    public function getLifecycleBadge($status)
    {
        $status = $this->normalizeLifecycleValue('lifecycle_status', $status, 'uploaded');
        $tone = 'info';
        if (in_array($status, array('approved', 'published', 'locked'), true)) {
            $tone = 'success';
        } elseif (in_array($status, array('under_review', 'metadata_review', 'retention_due', 'changes_requested'), true)) {
            $tone = 'warning';
        } elseif (in_array($status, array('disposed', 'disposal_pending'), true)) {
            $tone = 'danger';
        } elseif ($status === 'draft') {
            $tone = 'muted';
        }
        return array('value' => $status, 'label' => $this->humanizeLifecycleKey($status), 'tone' => $tone);
    }

    /**
     * @param string $documentScope
     * @return string
     */
    public function getScopeLabel($documentScope)
    {
        $scope = $this->normalizeLifecycleValue('document_scope', $documentScope, 'erp_record');
        if ($scope === 'erp_record') {
            return 'ERP Record Document';
        }
        if ($scope === 'company_general') {
            return 'Company / General Document';
        }
        if ($scope === 'confidential') {
            return 'Confidential Document';
        }
        if ($scope === 'template_generated') {
            return 'Template Generated';
        }
        return $this->humanizeLifecycleKey($scope);
    }

    /**
     * @param string $sourceType
     * @return string
     */
    public function getSourceTypeLabel($sourceType)
    {
        return $this->humanizeLifecycleKey($this->normalizeLifecycleValue('source_type', $sourceType, 'manual_upload'));
    }

    /**
     * @param int    $documentId
     * @param array  $updates
     * @param string $reason
     * @return array
     */
    protected function updateDocumentLifecycleFields($documentId, array $updates, $reason = '')
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'Document not found.');
        }

        $allowedFields = array('lifecycle_status', 'workflow_status', 'approval_status', 'esign_status', 'version_status', 'retention_status', 'security_level', 'document_scope', 'source_type', 'restricted_access_policy', 'restricted_reason', 'is_external_share_allowed', 'is_download_allowed', 'is_print_allowed', 'require_access_reason', 'watermark_required');
        $payload = array();
        foreach ($updates as $field => $value) {
            if (!in_array($field, $allowedFields, true)) {
                continue;
            }
            $payload[$field] = $this->normalizeLifecycleValue($field, $value, (string) $value);
        }

        $payload = $this->filterExistingColumns('dms_documents', $payload);
        if (empty($payload)) {
            return array('success' => true, 'message' => 'Lifecycle fields not installed yet.', 'skipped' => true);
        }

        try {
            $db = $this->dmsDb();
            $old = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($old)) {
                return array('success' => false, 'message' => 'Document not found.');
            }
            $payload['updated_at'] = $this->nowDateTime();
            $db->table('dms_documents')->where('id', $documentId)->update($payload);

            foreach ($payload as $field => $newValue) {
                if ($field === 'updated_at') {
                    continue;
                }
                $oldValue = (string) ($old[$field] ?? '');
                if ($oldValue === (string) $newValue) {
                    continue;
                }
                if ($this->tableExists('dms_lifecycle_status_history')) {
                    $db->table('dms_lifecycle_status_history')->insert(array(
                        'document_id' => $documentId,
                        'status_field' => $field,
                        'old_status' => $oldValue !== '' ? $oldValue : null,
                        'new_status' => (string) $newValue,
                        'reason' => $reason !== '' ? (string) $reason : null,
                        'changed_by' => $this->currentUserId(),
                        'changed_by_name' => $this->currentUserName(),
                        'created_at' => $payload['updated_at'],
                    ));
                }
                $this->writeAuditLog(array(
                    'document_id' => $documentId,
                    'action' => $field . '_changed',
                    'description' => $this->humanizeLifecycleKey($field) . ' changed from ' . ($oldValue !== '' ? $oldValue : 'empty') . ' to ' . (string) $newValue,
                    'old_value_json' => array($field => $oldValue),
                    'new_value_json' => array($field => $newValue),
                    'action_reason' => $reason,
                    'created_at' => $payload['updated_at'],
                ));
            }

            return array('success' => true, 'message' => 'Lifecycle updated.', 'updates' => $payload);
        } catch (\Throwable $e) {
            log_message('error', 'DMS lifecycle update failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to update lifecycle.');
        }
    }

    public function updateLifecycleStatus($documentId, $status, $reason = null)
    {
        return $this->updateDocumentLifecycleFields($documentId, array('lifecycle_status' => $status), (string) $reason);
    }

    public function updateWorkflowStatus($documentId, $status, $reason = null)
    {
        return $this->updateDocumentLifecycleFields($documentId, array('workflow_status' => $status), (string) $reason);
    }

    public function updateApprovalLifecycleStatus($documentId, $status, $reason = null)
    {
        return $this->updateDocumentLifecycleFields($documentId, array('approval_status' => $status), (string) $reason);
    }

    public function updateEsignLifecycleStatus($documentId, $status, $reason = null)
    {
        return $this->updateDocumentLifecycleFields($documentId, array('esign_status' => $status), (string) $reason);
    }

    public function updateVersionStatus($documentId, $status, $reason = null)
    {
        return $this->updateDocumentLifecycleFields($documentId, array('version_status' => $status), (string) $reason);
    }

    public function updateRetentionStatus($documentId, $status, $reason = null)
    {
        return $this->updateDocumentLifecycleFields($documentId, array('retention_status' => $status), (string) $reason);
    }

    /**
     * @return array
     */
    public function getLifecycleCounts()
    {
        $empty = array(
            'uploaded' => 0,
            'metadata_review' => 0,
            'under_review' => 0,
            'approved' => 0,
            'published' => 0,
            'archived' => 0,
            'retention_due' => 0,
            'locked' => 0,
            'restricted' => 0,
        );

        if (!$this->tableExists('dms_documents') || $this->isTableEmpty('dms_documents')) {
            return $empty;
        }

        try {
            $db = $this->dmsDb();
            if ($this->tableHasColumn('dms_documents', 'lifecycle_status')) {
                $rows = $db->table('dms_documents')
                    ->select('lifecycle_status, COUNT(*) AS total')
                    ->groupBy('lifecycle_status')
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $key = $this->normalizeLifecycleValue('lifecycle_status', $row['lifecycle_status'] ?? '', 'uploaded');
                    if (isset($empty[$key])) {
                        $empty[$key] += (int) ($row['total'] ?? 0);
                    }
                }
            }
            if ($this->tableHasColumn('dms_documents', 'security_level')) {
                $empty['restricted'] = (int) $db->table('dms_documents')
                    ->where('security_level', 'restricted')
                    ->countAllResults();
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS lifecycle counts failed: ' . $e->getMessage());
        }

        return $empty;
    }

    /**
     * Step 5 workflow engine: true when the workflow definition/instance/task tables exist.
     *
     * @return bool
     */
    protected function workflowEngineReady()
    {
        return $this->tableExists('dms_workflows')
            && $this->tableExists('dms_workflow_steps')
            && $this->tableExists('dms_workflow_instances')
            && $this->tableExists('dms_workflow_tasks');
    }

    /**
     * @param string $value
     * @return string
     */
    protected function normalizeWorkflowStatusText($value)
    {
        $value = strtolower(trim((string) $value));
        $value = str_replace(array(' ', '-'), '_', $value);
        if ($value === '') {
            return 'pending';
        }
        return $value;
    }

    /**
     * Resolve best workflow definition for a document using scope, security, module and document type.
     *
     * @param array $document
     * @return array|null
     */
    protected function resolveWorkflowForDocument(array $document)
    {
        if (!$this->tableExists('dms_workflows')) {
            return null;
        }

        try {
            $rows = $this->dmsDb()->table('dms_workflows')->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS workflow resolve failed: ' . $e->getMessage());
            return null;
        }

        $docModule = strtolower(trim((string) ($document['module_name'] ?? '')));
        $docType = strtolower(trim((string) ($document['document_type'] ?? '')));
        $docScope = strtolower(trim((string) ($document['document_scope'] ?? '')));
        $docSecurity = strtolower(trim((string) ($document['security_level'] ?? '')));

        $best = null;
        $bestScore = -1;
        foreach ($rows as $row) {
            $status = strtolower(trim((string) ($row['status'] ?? $row['workflow_status'] ?? 'active')));
            $wfStatus = strtolower(trim((string) ($row['workflow_status'] ?? $row['status'] ?? 'active')));
            if (in_array($status, array('inactive', 'disabled', 'archived'), true) || in_array($wfStatus, array('inactive', 'disabled', 'archived'), true)) {
                continue;
            }

            $score = 0;
            $module = strtolower(trim((string) ($row['module_name'] ?? '')));
            $type = strtolower(trim((string) ($row['document_type'] ?? '')));
            $scope = strtolower(trim((string) ($row['document_scope'] ?? '')));
            $security = strtolower(trim((string) ($row['security_level'] ?? '')));

            if ($module !== '') {
                if ($docModule === '' || $module !== $docModule) { continue; }
                $score += 30;
            }
            if ($type !== '') {
                if ($docType === '' || $type !== $docType) { continue; }
                $score += 50;
            }
            if ($scope !== '') {
                if ($docScope === '' || $scope !== $docScope) { continue; }
                $score += 20;
            }
            if ($security !== '') {
                if ($docSecurity === '' || $security !== $docSecurity) { continue; }
                $score += 25;
            }
            if (!empty($row['is_default'])) {
                $score += 1;
            }
            if ($score > $bestScore) {
                $best = $row;
                $bestScore = $score;
            }
        }

        return is_array($best) ? $best : null;
    }

    /**
     * @param int $workflowId
     * @return array
     */
    protected function getWorkflowStepsForWorkflow($workflowId)
    {
        $workflowId = (int) $workflowId;
        if ($workflowId <= 0 || !$this->tableExists('dms_workflow_steps')) {
            return array();
        }

        try {
            $rows = $this->dmsDb()->table('dms_workflow_steps')
                ->where('workflow_id', $workflowId)
                ->where('status', 'active')
                ->orderBy('step_no', 'ASC')
                ->get()
                ->getResultArray();
            if (!empty($rows)) {
                return $rows;
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS workflow steps read failed: ' . $e->getMessage());
        }

        return array();
    }

    /**
     * Start a workflow instance for a document and mirror the steps into the legacy approval queue.
     *
     * @param int    $documentId
     * @param string $triggerSource
     * @param string $reason
     * @return array
     */
    public function startDocumentWorkflow($documentId, $triggerSource = 'manual', $reason = '')
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->workflowEngineReady() || !$this->tableExists('dms_documents')) {
            return array('success' => false, 'skipped' => true, 'message' => 'Workflow engine is not installed.');
        }

        try {
            $db = $this->dmsDb();
            $document = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($document)) {
                return array('success' => false, 'message' => 'Document not found.');
            }

            $existing = $db->table('dms_workflow_instances')
                ->where('document_id', $documentId)
                ->whereIn('instance_status', array('pending', 'in_progress'))
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();
            if (!empty($existing)) {
                return array('success' => true, 'message' => 'Workflow already active.', 'instance_id' => (int) $existing['id'], 'already_active' => true);
            }

            $workflow = $this->resolveWorkflowForDocument($document);
            if (empty($workflow)) {
                return array('success' => false, 'skipped' => true, 'message' => 'No active workflow rule matched this document.');
            }
            $workflowId = (int) ($workflow['id'] ?? 0);
            $steps = $this->getWorkflowStepsForWorkflow($workflowId);
            if (empty($steps)) {
                $steps = array(array(
                    'id' => null,
                    'step_no' => 1,
                    'step_name' => 'Default Review',
                    'step_type' => 'approval',
                    'approver_role' => 'Approver',
                    'approver_user_id' => null,
                    'approver_name' => 'Approver',
                    'sla_hours' => 24,
                    'is_required' => 1,
                ));
            }

            $now = $this->nowDateTime();
            $maxSla = 24;
            foreach ($steps as $step) {
                $maxSla = max($maxSla, (int) ($step['sla_hours'] ?? 24));
            }
            $instanceNo = 'WF-' . date('Y') . '-' . str_pad((string) $documentId, 5, '0', STR_PAD_LEFT) . '-' . strtoupper(substr(md5((string) microtime(true)), 0, 5));
            $instancePayload = $this->filterExistingColumns('dms_workflow_instances', array(
                'workflow_id' => $workflowId,
                'document_id' => $documentId,
                'instance_no' => $instanceNo,
                'current_step_no' => 1,
                'instance_status' => 'in_progress',
                'trigger_source' => (string) $triggerSource,
                'started_by' => $this->currentUserId(),
                'started_by_name' => $this->currentUserName(),
                'started_at' => $now,
                'due_at' => date('Y-m-d H:i:s', strtotime('+' . $maxSla . ' hours')),
                'context_json' => json_encode(array(
                    'reason' => (string) $reason,
                    'module_name' => (string) ($document['module_name'] ?? ''),
                    'document_type' => (string) ($document['document_type'] ?? ''),
                    'document_scope' => (string) ($document['document_scope'] ?? ''),
                    'security_level' => (string) ($document['security_level'] ?? ''),
                )),
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $db->table('dms_workflow_instances')->insert($instancePayload);
            $instanceId = (int) $db->insertID();

            $createdTasks = array();
            foreach ($steps as $index => $step) {
                $stepNo = (int) ($step['step_no'] ?? ($index + 1));
                $slaHours = (int) ($step['sla_hours'] ?? 24);
                $taskStatus = $stepNo === 1 ? 'in_progress' : 'pending';
                $taskPayload = $this->filterExistingColumns('dms_workflow_tasks', array(
                    'instance_id' => $instanceId,
                    'workflow_id' => $workflowId,
                    'step_id' => isset($step['id']) ? (int) $step['id'] : null,
                    'document_id' => $documentId,
                    'step_no' => $stepNo,
                    'task_type' => (string) ($step['step_type'] ?? 'approval'),
                    'task_name' => (string) ($step['step_name'] ?? 'Approval Step'),
                    'assigned_to_user_id' => !empty($step['approver_user_id']) ? (int) $step['approver_user_id'] : null,
                    'assigned_to_name' => (string) ($step['approver_name'] ?? $step['approver_role'] ?? 'Approver'),
                    'assigned_to_role' => (string) ($step['approver_role'] ?? ''),
                    'task_status' => $taskStatus,
                    'due_at' => date('Y-m-d H:i:s', strtotime('+' . $slaHours . ' hours')),
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
                $db->table('dms_workflow_tasks')->insert($taskPayload);
                $taskId = (int) $db->insertID();
                $createdTasks[] = $taskId;

                $stepType = strtolower((string) ($step['step_type'] ?? 'approval'));
                if ($this->tableExists('dms_approvals') && in_array($stepType, array('review', 'approval', 'final_approval', 'compliance'), true)) {
                    $approvalPayload = $this->filterExistingColumns('dms_approvals', array(
                        'document_id' => $documentId,
                        'workflow_instance_id' => $instanceId,
                        'workflow_task_id' => $taskId,
                        'step_no' => $stepNo,
                        'step_type' => $stepType,
                        'approval_no' => 'APR-' . date('Y') . '-' . str_pad((string) $documentId, 5, '0', STR_PAD_LEFT) . '-' . $stepNo,
                        'approval_stage' => (string) ($step['step_name'] ?? 'Approval Step'),
                        'approver_user_id' => !empty($step['approver_user_id']) ? (int) $step['approver_user_id'] : null,
                        'approver_name' => (string) ($step['approver_name'] ?? $step['approver_role'] ?? 'Approver'),
                        'approver_role' => (string) ($step['approver_role'] ?? ''),
                        'approval_status' => 'Pending Approval',
                        'sla_due_at' => date('Y-m-d H:i:s', strtotime('+' . $slaHours . ' hours')),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ));
                    $db->table('dms_approvals')->insert($approvalPayload);
                }
            }

            $this->updateDocumentLifecycleFields($documentId, array(
                'lifecycle_status' => 'under_review',
                'workflow_status' => 'in_progress',
                'approval_status' => 'pending',
            ), $reason !== '' ? $reason : 'Workflow instance started');
            $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', array(
                'status' => 'In Review',
                'updated_at' => $now,
            )));

            $this->recordWorkflowEvent($instanceId, 0, $workflowId, $documentId, 'workflow_instance_started', 'Workflow started: ' . (string) ($workflow['workflow_name'] ?? 'Workflow'), array('tasks' => $createdTasks));
            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'workflow_instance_started',
                'description' => 'Workflow started: ' . (string) ($workflow['workflow_name'] ?? 'Workflow'),
                'action_reason' => $reason,
                'created_at' => $now,
            ));

            return array(
                'success' => true,
                'message' => 'Workflow started.',
                'workflow_id' => $workflowId,
                'workflow_name' => (string) ($workflow['workflow_name'] ?? ''),
                'instance_id' => $instanceId,
                'task_ids' => $createdTasks,
            );
        } catch (\Throwable $e) {
            log_message('error', 'DMS startDocumentWorkflow failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to start workflow.');
        }
    }

    /**
     * @param int    $instanceId
     * @param int    $taskId
     * @param int    $workflowId
     * @param int    $documentId
     * @param string $eventKey
     * @param string $description
     * @param array  $payload
     * @return void
     */
    protected function recordWorkflowEvent($instanceId, $taskId, $workflowId, $documentId, $eventKey, $description, array $payload = array())
    {
        if (!$this->tableExists('dms_workflow_events')) {
            return;
        }
        try {
            $this->dmsDb()->table('dms_workflow_events')->insert($this->filterExistingColumns('dms_workflow_events', array(
                'instance_id' => $instanceId > 0 ? (int) $instanceId : null,
                'task_id' => $taskId > 0 ? (int) $taskId : null,
                'workflow_id' => $workflowId > 0 ? (int) $workflowId : null,
                'document_id' => $documentId > 0 ? (int) $documentId : null,
                'event_key' => (string) $eventKey,
                'event_description' => (string) $description,
                'event_payload_json' => json_encode($payload),
                'created_by' => $this->currentUserId(),
                'created_by_name' => $this->currentUserName(),
                'created_at' => $this->nowDateTime(),
            )));
        } catch (\Throwable $e) {
            log_message('error', 'DMS workflow event write failed: ' . $e->getMessage());
        }
    }

    /**
     * Apply an approval action to the active workflow task and advance/close the workflow.
     *
     * @param int    $documentId
     * @param string $action
     * @param string $comments
     * @param int    $approvalId
     * @param int    $taskId
     * @return array
     */
    public function applyWorkflowApprovalAction($documentId, $action, $comments = '', $approvalId = 0, $taskId = 0)
    {
        $documentId = (int) $documentId;
        $approvalId = (int) $approvalId;
        $taskId = (int) $taskId;
        $action = strtolower(trim((string) $action));
        if ($documentId <= 0 || $action === '' || !$this->workflowEngineReady()) {
            return array('success' => false, 'skipped' => true, 'message' => 'Workflow engine is not active.');
        }

        try {
            $db = $this->dmsDb();
            $instance = $db->table('dms_workflow_instances')
                ->where('document_id', $documentId)
                ->whereIn('instance_status', array('pending', 'in_progress'))
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();
            if (empty($instance)) {
                return array('success' => false, 'skipped' => true, 'message' => 'No active workflow instance.');
            }
            $instanceId = (int) ($instance['id'] ?? 0);
            $workflowId = (int) ($instance['workflow_id'] ?? 0);

            if ($taskId <= 0 && $approvalId > 0 && $this->tableExists('dms_approvals') && $this->tableHasColumn('dms_approvals', 'workflow_task_id')) {
                $approval = $db->table('dms_approvals')->where('id', $approvalId)->get()->getRowArray();
                $taskId = (int) ($approval['workflow_task_id'] ?? 0);
            }

            if ($taskId > 0) {
                $task = $db->table('dms_workflow_tasks')->where('id', $taskId)->where('document_id', $documentId)->get()->getRowArray();
            } else {
                $task = $db->table('dms_workflow_tasks')
                    ->where('instance_id', $instanceId)
                    ->where('document_id', $documentId)
                    ->whereIn('task_status', array('pending', 'in_progress'))
                    ->orderBy('step_no', 'ASC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();
            }
            if (empty($task)) {
                return array('success' => false, 'skipped' => true, 'message' => 'No pending workflow task.');
            }

            $now = $this->nowDateTime();
            $newTaskStatus = 'completed';
            $approvalStatus = 'Approved';
            $documentUpdate = array();
            if (in_array($action, array('reject', 'rejected', 'decline'), true)) {
                $newTaskStatus = 'rejected';
                $approvalStatus = 'Rejected';
                $documentUpdate = array('status' => 'Rejected', 'lifecycle_status' => 'changes_requested', 'workflow_status' => 'rejected', 'approval_status' => 'rejected');
            } elseif (in_array($action, array('request_changes', 'changes_requested', 'review'), true)) {
                $newTaskStatus = 'changes_requested';
                $approvalStatus = 'In Review';
                $documentUpdate = array('status' => 'In Review', 'lifecycle_status' => 'changes_requested', 'workflow_status' => 'in_progress', 'approval_status' => 'changes_requested');
            }

            $db->table('dms_workflow_tasks')->where('id', (int) $task['id'])->update($this->filterExistingColumns('dms_workflow_tasks', array(
                'task_status' => $newTaskStatus,
                'completed_at' => $now,
                'acted_by' => $this->currentUserId(),
                'acted_by_name' => $this->currentUserName(),
                'comments' => (string) $comments,
                'updated_at' => $now,
            )));

            if ($this->tableExists('dms_approvals')) {
                $approvalUpdate = $this->filterExistingColumns('dms_approvals', array(
                    'approval_status' => $approvalStatus,
                    'comments' => (string) $comments,
                    'approved_at' => $approvalStatus === 'Approved' ? $now : null,
                    'updated_at' => $now,
                ));
                if ($approvalId > 0) {
                    $db->table('dms_approvals')->where('id', $approvalId)->update($approvalUpdate);
                } elseif ($this->tableHasColumn('dms_approvals', 'workflow_task_id')) {
                    $db->table('dms_approvals')->where('workflow_task_id', (int) $task['id'])->update($approvalUpdate);
                }
            }

            if ($newTaskStatus === 'completed') {
                $remaining = $db->table('dms_workflow_tasks')
                    ->where('instance_id', $instanceId)
                    ->where('document_id', $documentId)
                    ->whereIn('task_type', array('review', 'approval', 'final_approval', 'compliance'))
                    ->whereIn('task_status', array('pending', 'in_progress'))
                    ->countAllResults();

                if ($remaining <= 0) {
                    $db->table('dms_workflow_instances')->where('id', $instanceId)->update($this->filterExistingColumns('dms_workflow_instances', array(
                        'instance_status' => 'completed',
                        'completed_at' => $now,
                        'updated_at' => $now,
                    )));
                    $documentUpdate = array('status' => 'Approved', 'lifecycle_status' => 'approved', 'workflow_status' => 'completed', 'approval_status' => 'approved');
                } else {
                    $next = $db->table('dms_workflow_tasks')
                        ->where('instance_id', $instanceId)
                        ->where('document_id', $documentId)
                        ->whereIn('task_status', array('pending', 'in_progress'))
                        ->orderBy('step_no', 'ASC')
                        ->limit(1)
                        ->get()
                        ->getRowArray();
                    if (!empty($next)) {
                        $db->table('dms_workflow_tasks')->where('id', (int) $next['id'])->update($this->filterExistingColumns('dms_workflow_tasks', array('task_status' => 'in_progress', 'updated_at' => $now)));
                        $db->table('dms_workflow_instances')->where('id', $instanceId)->update($this->filterExistingColumns('dms_workflow_instances', array('current_step_no' => (int) ($next['step_no'] ?? 1), 'updated_at' => $now)));
                    }
                    $documentUpdate = array('status' => 'In Review', 'lifecycle_status' => 'under_review', 'workflow_status' => 'in_progress', 'approval_status' => 'pending');
                }
            } else {
                $instanceStatus = $newTaskStatus === 'rejected' ? 'rejected' : 'in_progress';
                $db->table('dms_workflow_instances')->where('id', $instanceId)->update($this->filterExistingColumns('dms_workflow_instances', array(
                    'instance_status' => $instanceStatus,
                    'completed_at' => $newTaskStatus === 'rejected' ? $now : null,
                    'updated_at' => $now,
                )));
            }

            if (!empty($documentUpdate)) {
                $documentUpdate['updated_at'] = $now;
                $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $documentUpdate));
                $lifeFields = array_intersect_key($documentUpdate, array_flip(array('lifecycle_status', 'workflow_status', 'approval_status')));
                if (!empty($lifeFields)) {
                    $this->updateDocumentLifecycleFields($documentId, $lifeFields, 'Workflow task action: ' . $action);
                }
            }

            $this->recordWorkflowEvent($instanceId, (int) $task['id'], $workflowId, $documentId, 'workflow_task_' . $newTaskStatus, 'Workflow task ' . $newTaskStatus, array('action' => $action, 'comments' => $comments));
            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'workflow_task_' . $newTaskStatus,
                'description' => 'Workflow task ' . $newTaskStatus . ': ' . (string) ($task['task_name'] ?? ''),
                'action_reason' => $comments,
                'created_at' => $now,
            ));

            return array('success' => true, 'message' => 'Workflow task updated.', 'task_status' => $newTaskStatus, 'document_update' => $documentUpdate, 'instance_id' => $instanceId);
        } catch (\Throwable $e) {
            log_message('error', 'DMS applyWorkflowApprovalAction failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to apply workflow action.');
        }
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function getWorkflowTimelineForDocument($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->workflowEngineReady()) {
            return array();
        }
        try {
            $instance = $this->dmsDb()->table('dms_workflow_instances i')
                ->select('i.*, w.workflow_name')
                ->join('dms_workflows w', 'w.id = i.workflow_id', 'left')
                ->where('i.document_id', $documentId)
                ->orderBy('i.id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();
            if (empty($instance)) {
                return array();
            }
            $tasks = $this->dmsDb()->table('dms_workflow_tasks')
                ->where('instance_id', (int) $instance['id'])
                ->orderBy('step_no', 'ASC')
                ->get()
                ->getResultArray();
            $timeline = array();
            foreach ($tasks as $task) {
                $status = $this->normalizeWorkflowStatusText((string) ($task['task_status'] ?? 'pending'));
                $timeline[] = array(
                    'step' => (string) ($task['task_name'] ?? 'Workflow Step'),
                    'status' => in_array($status, array('completed'), true) ? 'completed' : ($status === 'in_progress' ? 'current' : ($status === 'rejected' ? 'rejected' : 'pending')),
                    'task_status' => $status,
                    'step_no' => (int) ($task['step_no'] ?? 0),
                    'assigned_to' => (string) ($task['assigned_to_name'] ?? $task['assigned_to_role'] ?? ''),
                    'due_at' => (string) ($task['due_at'] ?? ''),
                    'completed_at' => (string) ($task['completed_at'] ?? ''),
                    'comments' => (string) ($task['comments'] ?? ''),
                );
            }
            return array('workflow' => $instance, 'tasks' => $tasks, 'timeline' => $timeline);
        } catch (\Throwable $e) {
            log_message('error', 'DMS workflow timeline read failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param array $filters
     * @return array
     */
    public function getWorkflowTaskQueue(array $filters = array())
    {
        if (!$this->workflowEngineReady()) {
            return array('source' => 'missing', 'queue' => array(), 'total' => 0);
        }
        try {
            $builder = $this->dmsDb()->table('dms_workflow_tasks t')
                ->select('t.*, i.instance_no, i.instance_status, w.workflow_name, d.document_title, d.file_name, d.module_name, d.document_type, d.status AS doc_status, d.approval_status AS doc_approval_status, d.esign_status AS doc_esign_status')
                ->join('dms_workflow_instances i', 'i.id = t.instance_id', 'left')
                ->join('dms_workflows w', 'w.id = t.workflow_id', 'left')
                ->join('dms_documents d', 'd.id = t.document_id', 'left')
                ->whereIn('t.task_status', array('pending', 'in_progress'))
                ->whereIn('t.task_type', array('review', 'approval', 'final_approval', 'compliance'))
                ->orderBy('t.due_at', 'ASC')
                ->limit(100);
            if (!empty($filters['module'])) {
                $builder->where('d.module_name', (string) $filters['module']);
            }
            if (!empty($filters['search'])) {
                $search = (string) $filters['search'];
                $builder->groupStart()->like('d.document_title', $search)->orLike('d.file_name', $search)->orLike('w.workflow_name', $search)->groupEnd();
            }
            $rows = $builder->get()->getResultArray();
            $queue = array();
            foreach ($rows as $row) {
                $queue[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'workflow_task_id' => (int) ($row['id'] ?? 0),
                    'workflow_instance_id' => (int) ($row['instance_id'] ?? 0),
                    'document_id' => (int) ($row['document_id'] ?? 0),
                    'title' => $this->documentTitle($row),
                    'module' => (string) ($row['module_name'] ?? 'Admin'),
                    'document_type' => (string) ($row['document_type'] ?? 'General'),
                    'workflow_name' => (string) ($row['workflow_name'] ?? ''),
                    'step_no' => (int) ($row['step_no'] ?? 0),
                    'approval_stage' => (string) ($row['task_name'] ?? ''),
                    'approver_name' => (string) ($row['assigned_to_name'] ?? $row['assigned_to_role'] ?? 'Approver'),
                    'approver_role' => (string) ($row['assigned_to_role'] ?? ''),
                    'status' => (string) ($row['task_status'] === 'in_progress' ? 'In Review' : 'Pending Approval'),
                    'workflow_stage' => (string) ($row['task_status'] ?? 'pending'),
                    'queue_tab' => 'approval',
                    'requested_at' => (string) ($row['created_at'] ?? ''),
                    'sla_due_at' => (string) ($row['due_at'] ?? ''),
                    'comments' => (string) ($row['comments'] ?? ''),
                );
            }
            return array('source' => 'workflow_engine', 'queue' => $queue, 'total' => count($queue));
        } catch (\Throwable $e) {
            log_message('error', 'DMS workflow task queue failed: ' . $e->getMessage());
            return array('source' => 'error', 'queue' => array(), 'total' => 0);
        }
    }

    /**
     * @return array
     */
    public function getWorkflowEngineCounts()
    {
        $stats = array('active_instances' => 0, 'pending_tasks' => 0, 'overdue_tasks' => 0, 'completed_instances' => 0, 'rejected_instances' => 0);
        if (!$this->workflowEngineReady()) {
            return $stats;
        }
        try {
            $db = $this->dmsDb();
            $stats['active_instances'] = (int) $db->table('dms_workflow_instances')->whereIn('instance_status', array('pending', 'in_progress'))->countAllResults();
            $stats['completed_instances'] = (int) $db->table('dms_workflow_instances')->where('instance_status', 'completed')->countAllResults();
            $stats['rejected_instances'] = (int) $db->table('dms_workflow_instances')->where('instance_status', 'rejected')->countAllResults();
            $stats['pending_tasks'] = (int) $db->table('dms_workflow_tasks')->whereIn('task_status', array('pending', 'in_progress'))->countAllResults();
            $stats['overdue_tasks'] = (int) $db->table('dms_workflow_tasks')->whereIn('task_status', array('pending', 'in_progress'))->where('due_at <', $this->nowDateTime())->countAllResults();
        } catch (\Throwable $e) {
            log_message('error', 'DMS workflow counts failed: ' . $e->getMessage());
        }
        return $stats;
    }


    /**
     * Step 7: retention rule catalog with DB + safe fallback.
     *
     * @return array
     */
    public function getRetentionRulesList()
    {
        $fallback = array(
            array('id' => 0, 'rule_key' => 'default_erp_7_years', 'rule_name' => 'Default ERP Record Retention - 7 Years', 'document_scope' => 'erp_record', 'module_name' => '', 'document_type' => '', 'company_document_type' => '', 'retention_period_months' => 84, 'archive_after_months' => 60, 'disposal_after_months' => 84, 'retention_trigger' => 'created_at', 'requires_archive_approval' => 0, 'requires_disposal_approval' => 1, 'allow_legal_hold' => 1, 'certificate_required' => 1, 'is_default' => 1, 'status' => 'active'),
            array('id' => 0, 'rule_key' => 'company_compliance_10_years', 'rule_name' => 'Company Compliance Documents - 10 Years', 'document_scope' => 'company_general', 'module_name' => 'Company', 'document_type' => '', 'company_document_type' => '', 'retention_period_months' => 120, 'archive_after_months' => 84, 'disposal_after_months' => 120, 'retention_trigger' => 'valid_to', 'requires_archive_approval' => 1, 'requires_disposal_approval' => 1, 'allow_legal_hold' => 1, 'certificate_required' => 1, 'is_default' => 0, 'status' => 'active'),
            array('id' => 0, 'rule_key' => 'hrms_employee_docs_8_years', 'rule_name' => 'HRMS Employee Documents - 8 Years', 'document_scope' => 'erp_record', 'module_name' => 'HRMS', 'document_type' => '', 'company_document_type' => '', 'retention_period_months' => 96, 'archive_after_months' => 72, 'disposal_after_months' => 96, 'retention_trigger' => 'created_at', 'requires_archive_approval' => 0, 'requires_disposal_approval' => 1, 'allow_legal_hold' => 1, 'certificate_required' => 1, 'is_default' => 0, 'status' => 'active'),
            array('id' => 0, 'rule_key' => 'finance_tax_docs_8_years', 'rule_name' => 'Finance / Tax Documents - 8 Years', 'document_scope' => 'erp_record', 'module_name' => 'Finance', 'document_type' => '', 'company_document_type' => '', 'retention_period_months' => 96, 'archive_after_months' => 72, 'disposal_after_months' => 96, 'retention_trigger' => 'created_at', 'requires_archive_approval' => 1, 'requires_disposal_approval' => 1, 'allow_legal_hold' => 1, 'certificate_required' => 1, 'is_default' => 0, 'status' => 'active'),
        );

        if (!$this->tableExists('dms_retention_rules')) {
            return $fallback;
        }

        try {
            $rows = $this->dmsDb()->table('dms_retention_rules')
                ->where('status', 'active')
                ->orderBy('is_default', 'DESC')
                ->orderBy('rule_name', 'ASC')
                ->get()
                ->getResultArray();
            return !empty($rows) ? $rows : $fallback;
        } catch (\Throwable $e) {
            log_message('error', 'DMS retention rules read failed: ' . $e->getMessage());
            return $fallback;
        }
    }

    /**
     * @param array $document
     * @return array
     */
    protected function resolveRetentionRuleForDocument(array $document)
    {
        $rules = $this->getRetentionRulesList();
        if (empty($rules)) {
            return array();
        }

        $scope = strtolower((string) ($document['document_scope'] ?? 'erp_record'));
        $module = strtolower((string) ($document['module_name'] ?? $document['module'] ?? ''));
        $type = strtolower((string) ($document['document_type'] ?? ''));
        $companyType = strtolower((string) ($document['company_document_type'] ?? ''));
        $default = $rules[0];

        foreach ($rules as $rule) {
            if (!empty($rule['is_default'])) {
                $default = $rule;
            }
            $ruleScope = strtolower((string) ($rule['document_scope'] ?? ''));
            $ruleModule = strtolower((string) ($rule['module_name'] ?? ''));
            $ruleType = strtolower((string) ($rule['document_type'] ?? ''));
            $ruleCompanyType = strtolower((string) ($rule['company_document_type'] ?? ''));

            if ($ruleScope !== '' && $ruleScope !== $scope) {
                continue;
            }
            if ($ruleModule !== '' && $module !== '' && $ruleModule !== $module) {
                continue;
            }
            if ($ruleType !== '' && $type !== '' && $ruleType !== $type) {
                continue;
            }
            if ($ruleCompanyType !== '' && $companyType !== '' && $ruleCompanyType !== $companyType) {
                continue;
            }
            return $rule;
        }

        return $default;
    }

    /**
     * @param array $document
     * @param array $rule
     * @return array
     */
    protected function calculateRetentionDates(array $document, array $rule)
    {
        $trigger = strtolower((string) ($rule['retention_trigger'] ?? 'created_at'));
        $start = '';
        if ($trigger === 'valid_to') {
            $start = (string) ($document['valid_to'] ?? $document['expiry_date'] ?? '');
        } elseif ($trigger === 'approved_at') {
            $start = (string) ($document['approved_at'] ?? $document['updated_at'] ?? '');
        } else {
            $start = (string) ($document['created_at'] ?? '');
        }
        if ($start === '' || strtotime($start) === false) {
            $start = date('Y-m-d');
        }
        $startDate = date('Y-m-d', strtotime($start));
        $retentionMonths = max(1, (int) ($rule['retention_period_months'] ?? 84));
        $archiveMonths = (int) ($rule['archive_after_months'] ?? 0);
        $disposalMonths = (int) ($rule['disposal_after_months'] ?? 0);
        if ($archiveMonths <= 0) { $archiveMonths = max(1, $retentionMonths - 24); }
        if ($disposalMonths <= 0) { $disposalMonths = $retentionMonths; }

        return array(
            'retention_start_date' => $startDate,
            'archive_due_date' => date('Y-m-d', strtotime($startDate . ' +' . $archiveMonths . ' months')),
            'retention_due_date' => date('Y-m-d', strtotime($startDate . ' +' . $retentionMonths . ' months')),
            'purge_after_date' => date('Y-m-d', strtotime($startDate . ' +' . $disposalMonths . ' months')),
            'retention_period_months' => $retentionMonths,
        );
    }

    /**
     * @param int         $documentId
     * @param string      $eventType
     * @param string|null $oldStatus
     * @param string|null $newStatus
     * @param string      $reason
     * @param array       $payload
     * @param int|null    $ruleId
     * @return bool
     */
    protected function logRetentionEvent($documentId, $eventType, $oldStatus = null, $newStatus = null, $reason = '', array $payload = array(), $ruleId = null)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return false; }

        try {
            if ($this->tableExists('dms_retention_events')) {
                $this->dmsDb()->table('dms_retention_events')->insert($this->filterExistingColumns('dms_retention_events', array(
                    'document_id' => $documentId,
                    'rule_id' => $ruleId !== null ? (int) $ruleId : null,
                    'event_type' => (string) $eventType,
                    'old_status' => $oldStatus !== null ? (string) $oldStatus : null,
                    'new_status' => $newStatus !== null ? (string) $newStatus : null,
                    'event_reason' => $reason !== '' ? (string) $reason : null,
                    'event_payload_json' => !empty($payload) ? json_encode($payload) : null,
                    'performed_by' => $this->currentUserId(),
                    'performed_by_name' => $this->currentUserName(),
                    'created_at' => $this->nowDateTime(),
                )));
            }
            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => (string) $eventType,
                'description' => $reason !== '' ? $reason : ('Retention event: ' . (string) $eventType),
                'new_value_json' => $payload,
                'severity' => in_array($eventType, array('legal_hold_placed', 'disposal_requested', 'document_disposed'), true) ? 'warning' : 'info',
            ));
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'DMS retention event failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param array $document
     * @return bool
     */
    protected function isDocumentUnderLegalHold(array $document)
    {
        $flag = isset($document['legal_hold_flag']) ? (int) $document['legal_hold_flag'] : 0;
        $retention = strtolower((string) ($document['retention_status'] ?? ''));
        $lifecycle = strtolower((string) ($document['lifecycle_status'] ?? ''));
        return $flag === 1 || $retention === 'legal_hold' || $lifecycle === 'legal_hold';
    }

    /**
     * @param int $documentId
     * @return array
     */
    protected function getRawDocumentRow($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_documents')) {
            return array();
        }
        try {
            $row = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            return !empty($row) ? $row : array();
        } catch (\Throwable $e) {
            log_message('error', 'DMS raw document read failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param int    $documentId
     * @param int    $ruleId
     * @param string $reason
     * @return array
     */
    public function applyRetentionRuleToDocument($documentId, $ruleId = 0, $reason = '')
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        if (!$this->tableExists('dms_documents')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table is missing. Demo retention success is disabled.'); }

        try {
            $document = $this->getRawDocumentRow($documentId);
            if (empty($document)) { return array('success' => false, 'message' => 'Document not found.'); }
            $rule = array();
            if ($ruleId > 0 && $this->tableExists('dms_retention_rules')) {
                $rule = $this->dmsDb()->table('dms_retention_rules')->where('id', $ruleId)->get()->getRowArray();
            }
            if (empty($rule)) { $rule = $this->resolveRetentionRuleForDocument($document); }
            if (empty($rule)) { return array('success' => false, 'message' => 'No retention rule available.'); }

            $dates = $this->calculateRetentionDates($document, $rule);
            $oldStatus = (string) ($document['retention_status'] ?? 'active');
            $update = array(
                'retention_rule_id' => (int) ($rule['id'] ?? 0) ?: null,
                'retention_policy_name' => (string) ($rule['rule_name'] ?? 'Retention Rule'),
                'retention_period_months' => (int) ($dates['retention_period_months'] ?? 84),
                'retention_start_date' => (string) ($dates['retention_start_date'] ?? date('Y-m-d')),
                'archive_due_date' => (string) ($dates['archive_due_date'] ?? ''),
                'retention_due_date' => (string) ($dates['retention_due_date'] ?? ''),
                'purge_after_date' => (string) ($dates['purge_after_date'] ?? ''),
                'retention_status' => $oldStatus === 'legal_hold' ? 'legal_hold' : 'active',
                'updated_at' => $this->nowDateTime(),
            );
            $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $update));
            $this->logRetentionEvent($documentId, 'retention_rule_applied', $oldStatus, (string) $update['retention_status'], $reason !== '' ? $reason : 'Retention rule applied', $update, isset($rule['id']) ? (int) $rule['id'] : null);
            return array('success' => true, 'message' => 'Retention rule applied.', 'document_id' => $documentId, 'rule' => $rule, 'dates' => $dates);
        } catch (\Throwable $e) {
            log_message('error', 'Apply retention rule failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to apply retention rule.');
        }
    }

    /**
     * @param int    $documentId
     * @param string $reason
     * @return array
     */
    public function archiveDocumentForRetention($documentId, $reason = '')
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        if (!$this->tableExists('dms_documents')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table is missing. Demo archive success is disabled.'); }

        try {
            $document = $this->getRawDocumentRow($documentId);
            if (empty($document)) { return array('success' => false, 'message' => 'Document not found.'); }
            if ($this->isDocumentUnderLegalHold($document)) {
                return array('success' => false, 'message' => 'Document is under legal hold and cannot be archived.', 'status' => 409);
            }
            $oldStatus = (string) ($document['retention_status'] ?? 'active');
            $now = $this->nowDateTime();
            $update = array(
                'status' => 'Archived',
                'lifecycle_status' => 'archived',
                'retention_status' => 'archived',
                'archived_at' => $now,
                'archived_by' => $this->currentUserId(),
                'archived_by_name' => $this->currentUserName(),
                'archive_reason' => $reason !== '' ? (string) $reason : 'Archived for retention',
                'updated_at' => $now,
            );
            if (empty($document['original_status'])) { $update['original_status'] = (string) ($document['status'] ?? 'Active'); }
            $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $update));
            $this->logRetentionEvent($documentId, 'document_archived', $oldStatus, 'archived', (string) $update['archive_reason'], $update);
            return array('success' => true, 'message' => 'Document archived.', 'document_id' => $documentId);
        } catch (\Throwable $e) {
            log_message('error', 'Archive for retention failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to archive document.');
        }
    }

    /**
     * @param int    $documentId
     * @param string $reason
     * @return array
     */
    public function restoreDocumentFromArchive($documentId, $reason = '')
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        if (!$this->tableExists('dms_documents')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table is missing. Demo restore success is disabled.'); }
        try {
            $document = $this->getRawDocumentRow($documentId);
            if (empty($document)) { return array('success' => false, 'message' => 'Document not found.'); }
            $now = $this->nowDateTime();
            $restoreStatus = (string) ($document['original_status'] ?? 'Active');
            if ($restoreStatus === '' || strtolower($restoreStatus) === 'deleted') { $restoreStatus = 'Active'; }
            $update = array(
                'status' => $restoreStatus,
                'lifecycle_status' => 'published',
                'retention_status' => 'active',
                'deleted_at' => null,
                // A restored document must no longer satisfy the Archive query.
                // The previous implementation left archived_at populated, causing
                // restored rows to reappear in Archive after refresh.
                'archived_at' => null,
                'archived_by' => null,
                'archived_by_name' => null,
                'archive_reason' => null,
                'updated_at' => $now,
            );
            $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $update));
            $this->logRetentionEvent($documentId, 'document_restored', (string) ($document['retention_status'] ?? ''), 'active', $reason !== '' ? $reason : 'Document restored from archive/trash', $update);
            return array('success' => true, 'message' => 'Document restored.', 'document_id' => $documentId);
        } catch (\Throwable $e) {
            log_message('error', 'Restore from archive failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to restore document.');
        }
    }

    /**
     * @param int    $documentId
     * @param string $reason
     * @return array
     */
    public function placeDocumentLegalHold($documentId, $reason = '')
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        if (!$this->tableExists('dms_documents')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table is missing. Demo legal-hold success is disabled.'); }
        if (trim((string) $reason) === '') { $reason = 'Legal/compliance hold'; }
        try {
            $document = $this->getRawDocumentRow($documentId);
            if (empty($document)) { return array('success' => false, 'message' => 'Document not found.'); }
            $oldStatus = (string) ($document['retention_status'] ?? 'active');
            $now = $this->nowDateTime();
            $update = array(
                'legal_hold_flag' => 1,
                'legal_hold_reason' => (string) $reason,
                'legal_hold_by' => $this->currentUserId(),
                'legal_hold_by_name' => $this->currentUserName(),
                'legal_hold_at' => $now,
                'legal_hold_released_at' => null,
                'legal_hold_release_reason' => null,
                'lifecycle_status' => 'legal_hold',
                'retention_status' => 'legal_hold',
                'updated_at' => $now,
            );
            $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $update));
            $this->logRetentionEvent($documentId, 'legal_hold_placed', $oldStatus, 'legal_hold', (string) $reason, $update);
            return array('success' => true, 'message' => 'Legal hold placed.', 'document_id' => $documentId);
        } catch (\Throwable $e) {
            log_message('error', 'Place legal hold failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to place legal hold.');
        }
    }

    /**
     * @param int    $documentId
     * @param string $reason
     * @return array
     */
    public function releaseDocumentLegalHold($documentId, $reason = '')
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        if (!$this->tableExists('dms_documents')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table is missing. Demo legal-hold release success is disabled.'); }
        try {
            $document = $this->getRawDocumentRow($documentId);
            if (empty($document)) { return array('success' => false, 'message' => 'Document not found.'); }
            $now = $this->nowDateTime();
            $update = array(
                'legal_hold_flag' => 0,
                'legal_hold_released_at' => $now,
                'legal_hold_release_reason' => $reason !== '' ? (string) $reason : 'Legal hold released',
                'lifecycle_status' => 'published',
                'retention_status' => 'active',
                'updated_at' => $now,
            );
            $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $update));
            $this->logRetentionEvent($documentId, 'legal_hold_released', (string) ($document['retention_status'] ?? ''), 'active', (string) $update['legal_hold_release_reason'], $update);
            return array('success' => true, 'message' => 'Legal hold released.', 'document_id' => $documentId);
        } catch (\Throwable $e) {
            log_message('error', 'Release legal hold failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to release legal hold.');
        }
    }

    /**
     * @param int   $documentId
     * @param array $data
     * @return array
     */
    public function requestDocumentDisposal($documentId, array $data = array())
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        if (!$this->tableExists('dms_documents')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table is missing. Demo disposal success is disabled.'); }
        try {
            $document = $this->getRawDocumentRow($documentId);
            if (empty($document)) { return array('success' => false, 'message' => 'Document not found.'); }
            if ($this->isDocumentUnderLegalHold($document)) {
                return array('success' => false, 'message' => 'Document is under legal hold and cannot be disposed.', 'status' => 409);
            }
            $now = $this->nowDateTime();
            $method = (string) ($data['disposal_method'] ?? $data['method'] ?? 'secure_delete');
            $reason = (string) ($data['reason'] ?? $data['disposal_reason'] ?? 'Retention period completed');
            $requestId = 0;
            $disposalNo = 'DSP-' . date('Ymd') . '-' . str_pad((string) $documentId, 5, '0', STR_PAD_LEFT);

            if ($this->tableExists('dms_disposal_requests')) {
                $existing = $this->dmsDb()->table('dms_disposal_requests')
                    ->where('document_id', $documentId)
                    ->whereIn('request_status', array('pending', 'approved'))
                    ->orderBy('id', 'DESC')
                    ->get()->getRowArray();
                if (!empty($existing)) {
                    $requestId = (int) ($existing['id'] ?? 0);
                    $disposalNo = (string) ($existing['disposal_no'] ?? $disposalNo);
                } else {
                    $this->dmsDb()->table('dms_disposal_requests')->insert($this->filterExistingColumns('dms_disposal_requests', array(
                        'disposal_no' => $disposalNo,
                        'document_id' => $documentId,
                        'request_status' => 'pending',
                        'disposal_method' => $method,
                        'disposal_reason' => $reason,
                        'requested_by' => $this->currentUserId(),
                        'requested_by_name' => $this->currentUserName(),
                        'requested_at' => $now,
                        'legal_hold_checked' => 1,
                        'certificate_required' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    )));
                    $requestId = (int) $this->dmsDb()->insertID();
                    if ($this->tableExists('dms_disposal_approvals')) {
                        $this->dmsDb()->table('dms_disposal_approvals')->insert($this->filterExistingColumns('dms_disposal_approvals', array(
                            'disposal_request_id' => $requestId,
                            'document_id' => $documentId,
                            'approval_step' => 'Disposal Approval',
                            'approver_name' => 'DMS Admin',
                            'approval_status' => 'pending',
                            'created_at' => $now,
                            'updated_at' => $now,
                        )));
                    }
                }
            }

            $update = array(
                'status' => 'Disposal Pending',
                'lifecycle_status' => 'disposal_pending',
                'retention_status' => 'disposal_pending',
                'disposal_requested_at' => $now,
                'disposal_requested_by' => $this->currentUserId(),
                'disposal_requested_by_name' => $this->currentUserName(),
                'disposal_reason' => $reason,
                'disposal_method' => $method,
                'disposal_approval_status' => 'pending',
                'updated_at' => $now,
            );
            if (empty($document['original_status'])) { $update['original_status'] = (string) ($document['status'] ?? 'Active'); }
            $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $update));
            $this->logRetentionEvent($documentId, 'disposal_requested', (string) ($document['retention_status'] ?? ''), 'disposal_pending', $reason, array('disposal_request_id' => $requestId, 'disposal_no' => $disposalNo, 'method' => $method));
            return array('success' => true, 'message' => 'Disposal request submitted.', 'document_id' => $documentId, 'disposal_request_id' => $requestId, 'disposal_no' => $disposalNo);
        } catch (\Throwable $e) {
            log_message('error', 'Request disposal failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to request disposal.');
        }
    }

    /**
     * @param int    $documentId
     * @param int    $requestId
     * @param string $comments
     * @return array
     */
    public function approveDocumentDisposal($documentId, $requestId = 0, $comments = '')
    {
        return $this->reviewDocumentDisposal($documentId, $requestId, 'approved', $comments);
    }

    /**
     * @param int    $documentId
     * @param int    $requestId
     * @param string $comments
     * @return array
     */
    public function rejectDocumentDisposal($documentId, $requestId = 0, $comments = '')
    {
        return $this->reviewDocumentDisposal($documentId, $requestId, 'rejected', $comments);
    }

    /**
     * @param int    $documentId
     * @param int    $requestId
     * @param string $decision
     * @param string $comments
     * @return array
     */
    protected function reviewDocumentDisposal($documentId, $requestId, $decision, $comments = '')
    {
        $documentId = (int) $documentId;
        $requestId = (int) $requestId;
        $decision = strtolower((string) $decision) === 'approved' ? 'approved' : 'rejected';
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        if (!$this->tableExists('dms_documents')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table is missing. Demo disposal decision success is disabled.'); }
        try {
            $document = $this->getRawDocumentRow($documentId);
            if (empty($document)) { return array('success' => false, 'message' => 'Document not found.'); }
            $now = $this->nowDateTime();
            if ($requestId <= 0 && $this->tableExists('dms_disposal_requests')) {
                $req = $this->dmsDb()->table('dms_disposal_requests')->where('document_id', $documentId)->orderBy('id', 'DESC')->get()->getRowArray();
                $requestId = !empty($req) ? (int) ($req['id'] ?? 0) : 0;
            }
            if ($requestId > 0 && $this->tableExists('dms_disposal_requests')) {
                $this->dmsDb()->table('dms_disposal_requests')->where('id', $requestId)->update($this->filterExistingColumns('dms_disposal_requests', array(
                    'request_status' => $decision,
                    'reviewed_by' => $this->currentUserId(),
                    'reviewed_by_name' => $this->currentUserName(),
                    'reviewed_at' => $now,
                    'review_comments' => $comments,
                    'updated_at' => $now,
                )));
            }
            if ($requestId > 0 && $this->tableExists('dms_disposal_approvals')) {
                $this->dmsDb()->table('dms_disposal_approvals')->where('disposal_request_id', $requestId)->update($this->filterExistingColumns('dms_disposal_approvals', array(
                    'approval_status' => $decision,
                    'approver_user_id' => $this->currentUserId(),
                    'approver_name' => $this->currentUserName(),
                    'approval_comments' => $comments,
                    'approved_at' => $decision === 'approved' ? $now : null,
                    'updated_at' => $now,
                )));
            }
            $update = array(
                'disposal_approval_status' => $decision,
                'disposal_approved_at' => $decision === 'approved' ? $now : null,
                'disposal_approved_by' => $decision === 'approved' ? $this->currentUserId() : null,
                'disposal_approved_by_name' => $decision === 'approved' ? $this->currentUserName() : null,
                'retention_status' => $decision === 'approved' ? 'disposal_pending' : 'active',
                'lifecycle_status' => $decision === 'approved' ? 'disposal_pending' : 'published',
                'status' => $decision === 'approved' ? 'Disposal Approved' : (string) ($document['original_status'] ?? 'Active'),
                'updated_at' => $now,
            );
            $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $update));
            $event = $decision === 'approved' ? 'disposal_approved' : 'disposal_rejected';
            $this->logRetentionEvent($documentId, $event, (string) ($document['disposal_approval_status'] ?? ''), $decision, $comments !== '' ? $comments : ('Disposal ' . $decision), array('disposal_request_id' => $requestId));
            return array('success' => true, 'message' => 'Disposal ' . $decision . '.', 'document_id' => $documentId, 'disposal_request_id' => $requestId);
        } catch (\Throwable $e) {
            log_message('error', 'Review disposal failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to review disposal.');
        }
    }

    /**
     * @param int   $documentId
     * @param array $data
     * @return array
     */
    public function completeDocumentDisposal($documentId, array $data = array())
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        if (!$this->tableExists('dms_documents')) { return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table is missing. Demo dispose success is disabled.'); }
        try {
            $document = $this->getRawDocumentRow($documentId);
            if (empty($document)) { return array('success' => false, 'message' => 'Document not found.'); }
            if ($this->isDocumentUnderLegalHold($document)) {
                return array('success' => false, 'message' => 'Document is under legal hold and cannot be disposed.', 'status' => 409);
            }
            if (strtolower((string) ($document['disposal_approval_status'] ?? '')) !== 'approved') {
                return array('success' => false, 'message' => 'Disposal must be approved before final disposal.', 'status' => 409);
            }
            $now = $this->nowDateTime();
            $method = (string) ($data['disposal_method'] ?? $document['disposal_method'] ?? 'secure_delete');
            $summary = (string) ($data['summary'] ?? $data['reason'] ?? 'Document disposed after approved retention workflow');
            $requestId = 0;
            if ($this->tableExists('dms_disposal_requests')) {
                $req = $this->dmsDb()->table('dms_disposal_requests')->where('document_id', $documentId)->orderBy('id', 'DESC')->get()->getRowArray();
                $requestId = !empty($req) ? (int) ($req['id'] ?? 0) : 0;
                if ($requestId > 0) {
                    $this->dmsDb()->table('dms_disposal_requests')->where('id', $requestId)->update($this->filterExistingColumns('dms_disposal_requests', array('request_status' => 'completed', 'updated_at' => $now)));
                }
            }
            $certificateNo = 'CERT-DSP-' . date('Ymd') . '-' . str_pad((string) $documentId, 5, '0', STR_PAD_LEFT);
            if ($this->tableExists('dms_disposal_certificates')) {
                $exists = $this->dmsDb()->table('dms_disposal_certificates')->where('document_id', $documentId)->get()->getRowArray();
                if (!empty($exists)) {
                    $certificateNo = (string) ($exists['certificate_no'] ?? $certificateNo);
                } else {
                    $this->dmsDb()->table('dms_disposal_certificates')->insert($this->filterExistingColumns('dms_disposal_certificates', array(
                        'certificate_no' => $certificateNo,
                        'disposal_request_id' => $requestId > 0 ? $requestId : null,
                        'document_id' => $documentId,
                        'disposal_method' => $method,
                        'disposal_summary' => $summary,
                        'issued_by' => $this->currentUserId(),
                        'issued_by_name' => $this->currentUserName(),
                        'issued_at' => $now,
                        'created_at' => $now,
                    )));
                }
            }
            $update = array(
                'status' => 'Disposed',
                'lifecycle_status' => 'disposed',
                'retention_status' => 'disposed',
                'disposed_at' => $now,
                'disposed_by' => $this->currentUserId(),
                'disposed_by_name' => $this->currentUserName(),
                'disposal_method' => $method,
                'disposal_certificate_no' => $certificateNo,
                'deleted_at' => $now,
                'updated_at' => $now,
            );
            $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $update));
            $this->logRetentionEvent($documentId, 'document_disposed', (string) ($document['retention_status'] ?? ''), 'disposed', $summary, array('certificate_no' => $certificateNo, 'disposal_request_id' => $requestId, 'method' => $method));
            return array('success' => true, 'message' => 'Document disposed and certificate recorded.', 'document_id' => $documentId, 'certificate_no' => $certificateNo);
        } catch (\Throwable $e) {
            log_message('error', 'Complete disposal failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to dispose document.');
        }
    }

    /**
     * @return array
     */
    public function getRetentionDisposalCounters()
    {
        $stats = array('archive_due' => 0, 'retention_due' => 0, 'legal_hold' => 0, 'disposal_pending' => 0, 'disposed' => 0, 'certificates' => 0);
        if (!$this->tableExists('dms_documents')) { return $stats; }
        try {
            $db = $this->dmsDb();
            if ($this->tableHasColumn('dms_documents', 'archive_due_date')) {
                $stats['archive_due'] = (int) $db->table('dms_documents')->where('archive_due_date <=', date('Y-m-d'))->whereNotIn('retention_status', array('archived', 'disposed', 'legal_hold'))->countAllResults();
            }
            if ($this->tableHasColumn('dms_documents', 'retention_due_date')) {
                $stats['retention_due'] = (int) $db->table('dms_documents')->where('retention_due_date <=', date('Y-m-d'))->whereNotIn('retention_status', array('disposed', 'legal_hold'))->countAllResults();
            }
            if ($this->tableHasColumn('dms_documents', 'legal_hold_flag')) {
                $stats['legal_hold'] = (int) $db->table('dms_documents')->where('legal_hold_flag', 1)->countAllResults();
            }
            if ($this->tableHasColumn('dms_documents', 'retention_status')) {
                $stats['disposal_pending'] = (int) $db->table('dms_documents')->whereIn('retention_status', array('disposal_due', 'disposal_pending'))->countAllResults();
                $stats['disposed'] = (int) $db->table('dms_documents')->where('retention_status', 'disposed')->countAllResults();
            }
            if ($this->tableExists('dms_disposal_certificates')) {
                $stats['certificates'] = (int) $db->table('dms_disposal_certificates')->countAllResults();
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS retention counters failed: ' . $e->getMessage());
        }
        return $stats;
    }

}
