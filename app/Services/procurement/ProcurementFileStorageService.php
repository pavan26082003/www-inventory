<?php

namespace App\Services\procurement;

use Config\Database;
use Config\Procurement;
use Config\Procurement_Database;

/**
 * Centralized Procurement document storage.
 * New files: {BASE}/{user_id}/{brand_id}/procrument/{doc_type}/YYYY/MM/{secure_name}
 * Example: C:\Program Files\Ampps\www\files\users\177\1\procrument\delay_evidence\2026\07\
 * Legacy files under writable/uploads/procurement and files/users/{uid}/procrument remain readable.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementFileStorageService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    /** @var ProcurementBrandCapabilityResolver */
    private $caps;

    private $allowedExt = array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'html', 'htm', 'txt', 'csv');
    private $maxBytes = 10485760;
    private $dangerousExt = array('php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'cgi', 'pl', 'asp', 'aspx', 'jsp');

    private $docTypeFolders = array(
        'purchase_request' => 'purchase_requests',
        'purchase_requests' => 'purchase_requests',
        'rfq' => 'rfq',
        'quotation' => 'quotations',
        'quotations' => 'quotations',
        'purchase_order' => 'purchase_orders',
        'purchase_orders' => 'purchase_orders',
        'invoice' => 'invoices',
        'vendor_invoice' => 'invoices',
        'invoices' => 'invoices',
        'proforma' => 'advance_payments',
        'advance_payment' => 'advance_payments',
        'advance_payments' => 'advance_payments',
        'receipt_voucher' => 'vendor_acknowledgements',
        'vendor_acknowledgement' => 'vendor_acknowledgements',
        'grn' => 'grn',
        'prn' => 'prn',
        'credit_note' => 'credit_notes',
        'delivery_document' => 'delivery_documents',
        'delay_evidence' => 'delay_evidence',
        'supporting' => 'delivery_documents',
        'payment_advice' => 'invoices',
        'prn_rejection_evidence' => 'prn',
        'prn_clarification' => 'prn',
        'credit_notes' => 'credit_notes',
        'vendor_acknowledgements' => 'vendor_acknowledgements',
        'delivery_documents' => 'delivery_documents',
    );

    public function __construct()
    {
        $this->db = Database::connect((new Procurement_Database())->procurement, false);
        $this->caps = new ProcurementBrandCapabilityResolver();
    }

    public function basePath()
    {
        $cfg = config('Procurement');
        if ($cfg instanceof Procurement && !empty($cfg->fileBasePath)) {
            return rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $cfg->fileBasePath), DIRECTORY_SEPARATOR);
        }
        $env = getenv('PROCUREMENT_FILE_BASE_PATH');
        if ($env !== false && trim((string) $env) !== '') {
            return rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, trim((string) $env)), DIRECTORY_SEPARATOR);
        }
        return rtrim(ROOTPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . 'users';
    }

    public function usesNewStorage($brandId)
    {
        return $this->caps->isWorkflowEnabled((int) $brandId, 'wf_new_file_storage_enabled');
    }

    /**
     * Build relative directory parts for new storage (no filename).
     * @return string[]
     */
    public function relativeDirParts($ownerUserId, $brandId, $documentType, $year = null, $month = null)
    {
        $folder = $this->folderForType($documentType);
        $year = $year !== null ? (string) $year : date('Y');
        $month = $month !== null ? sprintf('%02d', (int) $month) : date('m');
        return array(
            (string) max(0, (int) $ownerUserId),
            (string) max(0, (int) $brandId),
            'procrument',
            $folder,
            $year,
            $month,
        );
    }

    /**
     * Ensure directory tree exists without storing a business document.
     * Safe for controlled tests / first-use bootstrap.
     */
    public function ensureDirectoryTree($ownerUserId, $brandId, $documentType)
    {
        $parts = $this->relativeDirParts($ownerUserId, $brandId, $documentType);
        $relativeDir = implode('/', $parts);
        $absoluteDir = $this->basePath() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
        if (!is_dir($absoluteDir)) {
            if (!@mkdir($absoluteDir, 0775, true) && !is_dir($absoluteDir)) {
                return array('success' => false, 'message' => 'Unable to create storage directory.', 'data' => array('relative_dir' => $relativeDir));
            }
        }
        return array(
            'success' => true,
            'message' => 'Directory ready.',
            'data' => array(
                'relative_dir' => $relativeDir,
                'absolute_dir' => $absoluteDir,
            ),
        );
    }

    public function folderForType($documentType)
    {
        $docType = trim((string) $documentType);
        if ($docType === '') {
            $docType = 'supporting';
        }
        return isset($this->docTypeFolders[$docType]) ? $this->docTypeFolders[$docType] : 'delivery_documents';
    }

    /**
     * Store an uploaded CodeIgniter file or a local temp path.
     *
     * @param int $ownerUserId authenticated or owning user folder
     * @param string $documentType
     * @param mixed $file UploadedFile|string path
     * @param array $meta brand_id, vendor_id, source_type, uploaded_by_user_id, entity_type, entity_id, document_no, ...
     */
    public function store($ownerUserId, $documentType, $file, array $meta = array())
    {
        $brandId = (int) ($meta['brand_id'] ?? 0);
        $ownerUserId = (int) $ownerUserId;
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand context required.');
        }
        if ($ownerUserId <= 0) {
            $ownerUserId = (int) ($meta['uploaded_by_user_id'] ?? 0);
        }
        if ($ownerUserId <= 0) {
            $ownerUserId = 0; // system folder
        }

        $original = 'file';
        $tmpPath = null;
        $mime = '';
        $size = 0;

        if (is_object($file) && method_exists($file, 'isValid')) {
            if (!$file->isValid()) {
                return array('success' => false, 'message' => 'Invalid upload.');
            }
            $original = method_exists($file, 'getClientName') ? (string) $file->getClientName() : 'file';
            $mime = method_exists($file, 'getClientMimeType') ? (string) $file->getClientMimeType() : '';
            $size = method_exists($file, 'getSize') ? (int) $file->getSize() : 0;
            $tmpPath = method_exists($file, 'getTempName') ? (string) $file->getTempName() : '';
        } elseif (is_string($file) && is_file($file)) {
            $original = isset($meta['original_name']) ? (string) $meta['original_name'] : basename($file);
            $tmpPath = $file;
            $size = (int) @filesize($file);
            $mime = isset($meta['mime_type']) ? (string) $meta['mime_type'] : (function_exists('mime_content_type') ? (string) @mime_content_type($file) : '');
        } else {
            return array('success' => false, 'message' => 'Invalid upload.');
        }

        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $ext = preg_replace('/[^a-z0-9]/', '', $ext);
        if ($ext === '' || in_array($ext, $this->dangerousExt, true) || !in_array($ext, $this->allowedExt, true)) {
            return array('success' => false, 'message' => 'File type not allowed.');
        }
        if ($size <= 0 || $size > $this->maxBytes) {
            return array('success' => false, 'message' => 'File exceeds size limit.');
        }

        // Server-side MIME sniff when possible
        if ($tmpPath !== '' && is_file($tmpPath) && function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detected = @finfo_file($finfo, $tmpPath);
                @finfo_close($finfo);
                if (is_string($detected) && $detected !== '') {
                    $mime = $detected;
                    if (stripos($detected, 'php') !== false || stripos($detected, 'x-executable') !== false) {
                        return array('success' => false, 'message' => 'Dangerous file content rejected.');
                    }
                }
            }
        }

        $docType = trim((string) $documentType);
        if ($docType === '') {
            $docType = 'supporting';
        }
        $folder = $this->folderForType($docType);
        // Prefer brand-scoped user tree when flag ON; callers may force via meta.force_new_storage.
        $useNew = $this->usesNewStorage($brandId) || !empty($meta['force_new_storage']);

        $recordNo = preg_replace('/[^A-Za-z0-9\-_]/', '', (string) ($meta['document_no'] ?? $meta['record_no'] ?? 'DOC'));
        if ($recordNo === '') {
            $recordNo = 'DOC';
        }
        $token = substr(bin2hex(random_bytes(4)), 0, 8);
        $storedName = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', $docType)) . '_' . $recordNo . '_' . date('YmdHis') . '_' . $token . '.' . $ext;

        $relativePath = '';
        $absolutePath = '';
        $storageRoot = 'legacy';

        if ($useNew) {
            $relParts = $this->relativeDirParts($ownerUserId, $brandId, $docType);
            $relativePath = implode('/', $relParts) . '/' . $storedName;
            $absolutePath = $this->basePath() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            $storageRoot = 'procrument';
        } else {
            $subdir = 'writable/uploads/procurement/' . $folder . '/' . date('Y') . '/' . date('m');
            $relativePath = $subdir . '/' . $storedName;
            $absolutePath = rtrim(ROOTPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            $storageRoot = 'legacy';
        }

        $dir = dirname($absolutePath);
        if (!is_dir($dir)) {
            if (!@mkdir($dir, 0775, true) && !is_dir($dir)) {
                return array('success' => false, 'message' => 'Unable to create storage directory.');
            }
        }

        // Path traversal guard
        $realBase = $useNew ? realpath($this->basePath()) : realpath(rtrim(ROOTPATH, DIRECTORY_SEPARATOR));
        if ($realBase === false) {
            @mkdir($useNew ? $this->basePath() : rtrim(ROOTPATH, DIRECTORY_SEPARATOR), 0775, true);
            $realBase = realpath($useNew ? $this->basePath() : rtrim(ROOTPATH, DIRECTORY_SEPARATOR));
        }

        if (is_object($file) && method_exists($file, 'move')) {
            try {
                $file->move($dir, $storedName, true);
            } catch (\Throwable $e) {
                return array('success' => false, 'message' => 'Upload failed.');
            }
        } else {
            if (!@copy($tmpPath, $absolutePath)) {
                return array('success' => false, 'message' => 'Upload failed.');
            }
        }

        $finalAbs = $dir . DIRECTORY_SEPARATOR . $storedName;
        $realFile = realpath($finalAbs);
        if ($realBase && $realFile && strpos($realFile, $realBase) !== 0) {
            @unlink($finalAbs);
            return array('success' => false, 'message' => 'Path traversal blocked.');
        }

        $hash = is_file($finalAbs) ? @hash_file('sha256', $finalAbs) : null;
        $sourceType = (string) ($meta['source_type'] ?? 'user_upload');
        if (!in_array($sourceType, array('user_upload', 'system_generated', 'vendor_upload', 'integration'), true)) {
            $sourceType = 'user_upload';
        }

        $now = date('Y-m-d H:i:s');
        $uploader = (int) ($meta['uploaded_by_user_id'] ?? $ownerUserId);
        $insert = $this->onlyExisting('proc_pm_documents', array(
            'brand_id' => $brandId,
            'vendor_id' => !empty($meta['vendor_id']) ? (int) $meta['vendor_id'] : null,
            'document_type' => $docType,
            'document_no' => trim((string) ($meta['document_no'] ?? '')),
            'file_name' => $storedName,
            'original_name' => $original,
            'file_path' => $relativePath,
            'mime_type' => $mime,
            'file_size' => $size,
            'file_hash' => $hash,
            'file_ext' => $ext,
            'storage_root' => $storageRoot,
            'relative_path' => $relativePath,
            'version_no' => 1,
            'is_current' => 1,
            'source_module' => (string) ($meta['source_module'] ?? 'procurement'),
            'source_type' => $sourceType,
            'generated_by' => isset($meta['generated_by']) ? (string) $meta['generated_by'] : null,
            'status' => 'active',
            'uploaded_by_user_id' => $uploader > 0 ? $uploader : null,
            'owner_user_id' => $ownerUserId > 0 ? $ownerUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));

        $this->db->table('proc_pm_documents')->insert($insert);
        $docId = (int) $this->db->insertID();
        if ($docId <= 0) {
            @unlink($finalAbs);
            return array('success' => false, 'message' => 'Unable to save document record.');
        }

        $entityType = trim((string) ($meta['entity_type'] ?? ''));
        $entityId = (int) ($meta['entity_id'] ?? 0);
        if ($entityType !== '' && $entityId > 0) {
            $this->db->table('proc_pm_document_links')->insert($this->onlyExisting('proc_pm_document_links', array(
                'document_id' => $docId,
                'brand_id' => $brandId,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'created_at' => $now,
            )));
        }

        return array(
            'success' => true,
            'message' => 'Document stored.',
            'data' => array(
                'document_id' => $docId,
                'original_name' => $original,
                'stored_filename' => $storedName,
                'relative_path' => $relativePath,
                'mime_type' => $mime,
                'file_size' => $size,
                'storage_root' => $storageRoot,
                // Never expose absolute path to API callers — keep internal only when requested
            ),
        );
    }

    /**
     * Resolve absolute path for a document (new storage then legacy).
     * Returns null if not found or outside allowed roots.
     */
    public function resolveAbsolutePath(array $document)
    {
        $rel = '';
        if (!empty($document['relative_path'])) {
            $rel = str_replace('\\', '/', (string) $document['relative_path']);
        } elseif (!empty($document['file_path'])) {
            $rel = str_replace('\\', '/', (string) $document['file_path']);
        }
        if ($rel === '' || strpos($rel, '..') !== false) {
            return null;
        }

        $candidates = array();
        $storageRoot = (string) ($document['storage_root'] ?? '');
        if ($storageRoot === 'procrument' || strpos($rel, '/procrument/') !== false || strpos($rel, 'procrument/') === 0 || preg_match('#^\d+/\d+/procrument/#', $rel)) {
            $candidates[] = $this->basePath() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($rel, '/'));
        }
        // Legacy relative to ROOTPATH and FCPATH
        $candidates[] = rtrim(ROOTPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (defined('FCPATH')) {
            $candidates[] = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        }
        // writable/uploads legacy
        $candidates[] = rtrim(ROOTPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim(preg_replace('#^writable/#', '', $rel), '/'));
        // Also try under files/users when relative already includes user id
        $candidates[] = $this->basePath() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($rel, '/'));

        $allowedRoots = array_filter(array(
            realpath($this->basePath()),
            realpath(rtrim(ROOTPATH, DIRECTORY_SEPARATOR)),
            defined('FCPATH') ? realpath(rtrim(FCPATH, DIRECTORY_SEPARATOR)) : null,
        ));

        foreach ($candidates as $path) {
            if (!is_file($path)) {
                continue;
            }
            $real = realpath($path);
            if ($real === false) {
                continue;
            }
            foreach ($allowedRoots as $root) {
                if ($root && strpos($real, $root) === 0) {
                    return $real;
                }
            }
        }
        return null;
    }

    public function getDocumentForBrand($documentId, $brandId)
    {
        $documentId = (int) $documentId;
        $brandId = (int) $brandId;
        if ($documentId <= 0 || $brandId <= 0) {
            return null;
        }
        try {
            $row = $this->db->table('proc_pm_documents')
                ->where('id', $documentId)
                ->where('brand_id', $brandId)
                ->get(1)
                ->getRowArray();
            return is_array($row) ? $row : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function publicMeta(array $document)
    {
        return array(
            'document_id' => (int) ($document['id'] ?? 0),
            'document_type' => (string) ($document['document_type'] ?? ''),
            'original_name' => (string) ($document['original_name'] ?? ''),
            'stored_filename' => (string) ($document['file_name'] ?? ''),
            'mime_type' => (string) ($document['mime_type'] ?? ''),
            'file_size' => (int) ($document['file_size'] ?? 0),
            'source_type' => (string) ($document['source_type'] ?? 'user_upload'),
            'status' => (string) ($document['status'] ?? ''),
            'created_at' => (string) ($document['created_at'] ?? ''),
        );
    }

    private function onlyExisting($table, array $data)
    {
        static $cache = array();
        if (!isset($cache[$table])) {
            $cache[$table] = array();
            try {
                foreach ($this->db->getFieldNames($table) as $f) {
                    $cache[$table][$f] = true;
                }
            } catch (\Throwable $e) {
            }
        }
        $out = array();
        foreach ($data as $k => $v) {
            if (isset($cache[$table][$k])) {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
