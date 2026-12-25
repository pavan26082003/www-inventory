<?php

namespace App\Models\Procurement;

/**
 * Shared documents for returns / vendor (one file, many links).
 * PHP 7.4 compatible.
 */
class ProcurementReturnDocumentModel extends ProcurementBaseModel
{
    protected $table = 'proc_pm_documents';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    private $allowedExt = array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'doc', 'docx', 'xls', 'xlsx', 'html', 'htm');
    private $maxBytes = 10485760;

    private function onlyExisting($table, array $data)
    {
        static $cache = array();
        if (!isset($cache[$table])) {
            $cache[$table] = array();
            try {
                $fields = $this->db->getFieldNames($table);
                foreach ($fields as $f) {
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

    protected function userId($user)
    {
        return (int) ($user['id'] ?? ($user['user_id'] ?? ($user['external_user_id'] ?? 0)));
    }

    public function uploadAndLink($user, array $meta, $file)
    {
        $brandId = $this->brandId($user);
        if ($brandId <= 0 && !empty($meta['brand_id'])) {
            $brandId = (int) $meta['brand_id'];
        }
        $userId = $this->userId($user);
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand context required.');
        }
        if (empty($file) || !method_exists($file, 'isValid') || !$file->isValid()) {
            return array('success' => false, 'message' => 'Invalid upload.');
        }
        $original = method_exists($file, 'getClientName') ? (string) $file->getClientName() : 'file';
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedExt, true)) {
            return array('success' => false, 'message' => 'File type not allowed.');
        }
        $size = method_exists($file, 'getSize') ? (int) $file->getSize() : 0;
        if ($size > $this->maxBytes) {
            return array('success' => false, 'message' => 'File exceeds 10 MB limit.');
        }

        $docType = trim((string) ($meta['document_type'] ?? ($meta['doc_type'] ?? 'supporting')));
        $entityType = trim((string) ($meta['entity_type'] ?? 'purchase_return'));
        $entityId = (int) ($meta['entity_id'] ?? 0);
        $vendorId = (int) ($meta['vendor_id'] ?? 0);
        if ($entityId <= 0) {
            return array('success' => false, 'message' => 'Related entity is required.');
        }
        if ($vendorId <= 0 && $entityType === 'purchase_return') {
            try {
                $ret = $this->db->table('proc_pm_purchase_returns')
                    ->select('vendor_id')
                    ->where('id', $entityId)
                    ->where('brand_id', $brandId)
                    ->get(1)
                    ->getRowArray();
                if ($ret) {
                    $vendorId = (int) ($ret['vendor_id'] ?? 0);
                }
            } catch (\Throwable $e) {
            }
        }

        // When brand flag is ON, use centralized storage under files/users/{id}/procrument.
        try {
            $storage = new \App\Services\procurement\ProcurementFileStorageService();
            if ($storage->usesNewStorage($brandId)) {
                return $storage->store($userId, $docType, $file, array(
                    'brand_id' => $brandId,
                    'vendor_id' => $vendorId,
                    'document_type' => $docType,
                    'document_no' => trim((string) ($meta['document_no'] ?? '')),
                    'entity_type' => $entityType,
                    'entity_id' => $entityId,
                    'uploaded_by_user_id' => $userId,
                    'source_type' => (string) ($meta['source_type'] ?? 'user_upload'),
                    'source_module' => 'procurement',
                ));
            }
        } catch (\Throwable $e) {
            // Fall through to legacy path.
        }

        $subdir = 'uploads/procurement/returns/' . date('Y') . '/' . date('m');
        $basePath = defined('FCPATH') ? rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR : rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        // Prefer project root so legacy files are not trapped under /public when FCPATH is public/
        $rootBase = rtrim(ROOTPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $targetDir = $rootBase . str_replace('/', DIRECTORY_SEPARATOR, $subdir);
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }
        $stored = 'doc_' . date('YmdHis') . '_' . substr(bin2hex(random_bytes(4)), 0, 8) . '.' . $ext;
        try {
            $file->move($targetDir, $stored);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Upload failed.');
        }

        $now = date('Y-m-d H:i:s');
        $pathRel = $subdir . '/' . $stored;
        $this->db->table('proc_pm_documents')->insert($this->onlyExisting('proc_pm_documents', array(
            'brand_id' => $brandId,
            'vendor_id' => $vendorId > 0 ? $vendorId : null,
            'document_type' => $docType,
            'document_no' => trim((string) ($meta['document_no'] ?? '')),
            'file_name' => $stored,
            'original_name' => $original,
            'file_path' => $pathRel,
            'mime_type' => method_exists($file, 'getClientMimeType') ? (string) $file->getClientMimeType() : '',
            'file_size' => $size,
            'version_no' => 1,
            'source_module' => 'procurement',
            'source_type' => 'user_upload',
            'storage_root' => 'legacy',
            'relative_path' => $pathRel,
            'status' => 'active',
            'uploaded_by_user_id' => $userId,
            'owner_user_id' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        )));
        $docId = (int) $this->db->insertID();
        if ($docId <= 0) {
            return array('success' => false, 'message' => 'Unable to save document record.');
        }

        $this->db->table('proc_pm_document_links')->insert($this->onlyExisting('proc_pm_document_links', array(
            'document_id' => $docId,
            'brand_id' => $brandId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'created_at' => $now,
        )));

        return array(
            'success' => true,
            'message' => 'Document uploaded.',
            'data' => array('document_id' => $docId, 'file_path' => $pathRel, 'original_name' => $original),
        );
    }

    public function listForEntity($user, $entityType, $entityId)
    {
        $brandId = $this->brandId($user);
        $entityId = (int) $entityId;
        if ($brandId <= 0 || $entityId <= 0) {
            return array();
        }
        try {
            return $this->db->table('proc_pm_document_links l')
                ->select('d.*, l.entity_type, l.entity_id')
                ->join('proc_pm_documents d', 'd.id = l.document_id', 'inner')
                ->where('l.brand_id', $brandId)
                ->where('l.entity_type', (string) $entityType)
                ->where('l.entity_id', $entityId)
                ->where('d.status', 'active')
                ->orderBy('d.id', 'DESC')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    public function listForVendor($user, $vendorId)
    {
        $brandId = $this->brandId($user);
        $vendorId = (int) $vendorId;
        if ($brandId <= 0 || $vendorId <= 0) {
            return array();
        }
        try {
            $rows = $this->db->table('proc_pm_documents')
                ->where('brand_id', $brandId)
                ->where('vendor_id', $vendorId)
                ->where('status', 'active')
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($rows as $i => $row) {
                $rows[$i]['entity_type'] = 'vendor';
                $rows[$i]['entity_label'] = 'Vendor';
                $rows[$i]['entity_ref'] = '';
                try {
                    $link = $this->db->table('proc_pm_document_links')
                        ->where('document_id', (int) ($row['id'] ?? 0))
                        ->where('brand_id', $brandId)
                        ->orderBy('id', 'DESC')
                        ->get(1)
                        ->getRowArray();
                    if ($link) {
                        $etype = (string) ($link['entity_type'] ?? 'vendor');
                        $eid = (int) ($link['entity_id'] ?? 0);
                        $rows[$i]['entity_type'] = $etype;
                        $rows[$i]['entity_label'] = ucwords(str_replace('_', ' ', $etype));
                        $rows[$i]['entity_ref'] = $eid > 0 ? ('#' . $eid) : '';
                        if ($etype === 'purchase_return' && $eid > 0) {
                            $prn = $this->db->table('proc_pm_purchase_returns')
                                ->select('return_no')
                                ->where('id', $eid)
                                ->where('brand_id', $brandId)
                                ->get(1)
                                ->getRowArray();
                            if (!empty($prn['return_no'])) {
                                $rows[$i]['entity_ref'] = (string) $prn['return_no'];
                                $rows[$i]['entity_label'] = 'Purchase Return';
                            }
                        }
                        if ($etype === 'po' && $eid > 0) {
                            $po = $this->db->table('proc_pm_purchase_orders')
                                ->select('po_no')
                                ->where('id', $eid)
                                ->where('brand_id', $brandId)
                                ->get(1)
                                ->getRowArray();
                            $rows[$i]['po_id'] = $eid;
                            $rows[$i]['entity_label'] = 'Purchase Order';
                            if (!empty($po['po_no'])) {
                                $rows[$i]['entity_ref'] = (string) $po['po_no'];
                            }
                        }
                    }
                    if (strtolower((string) ($row['document_type'] ?? '')) === 'purchase_order' && empty($rows[$i]['po_id'])) {
                        $po = $this->db->table('proc_pm_purchase_orders')
                            ->select('id, po_no')
                            ->where('brand_id', $brandId)
                            ->where('po_no', (string) ($row['document_no'] ?? ''))
                            ->get(1)
                            ->getRowArray();
                        if ($po) {
                            $rows[$i]['po_id'] = (int) $po['id'];
                            $rows[$i]['entity_type'] = 'po';
                            $rows[$i]['entity_label'] = 'Purchase Order';
                            $rows[$i]['entity_ref'] = (string) ($po['po_no'] ?? '');
                        }
                    }
                } catch (\Throwable $e) {
                }
            }
            return $rows;
        } catch (\Throwable $e) {
            return array();
        }
    }

    public function getDownloadable($user, $documentId)
    {
        $brandId = $this->brandId($user);
        $documentId = (int) $documentId;
        if ($brandId <= 0 || $documentId <= 0) {
            return null;
        }
        try {
            $row = $this->db->table('proc_pm_documents')
                ->where('id', $documentId)
                ->where('brand_id', $brandId)
                ->where('status', 'active')
                ->get(1)
                ->getRowArray();
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function storageBase()
    {
        return defined('FCPATH')
            ? rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
            : rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    }

    private function ensureLink($brandId, $docId, $entityType, $entityId)
    {
        $brandId = (int) $brandId;
        $docId = (int) $docId;
        $entityId = (int) $entityId;
        if ($docId <= 0 || $entityId <= 0) {
            return;
        }
        try {
            $exists = $this->db->table('proc_pm_document_links')
                ->where('document_id', $docId)
                ->where('brand_id', $brandId)
                ->where('entity_type', (string) $entityType)
                ->where('entity_id', $entityId)
                ->get(1)
                ->getRowArray();
            if ($exists) {
                return;
            }
            $this->db->table('proc_pm_document_links')->insert($this->onlyExisting('proc_pm_document_links', array(
                'document_id' => $docId,
                'brand_id' => $brandId,
                'entity_type' => (string) $entityType,
                'entity_id' => $entityId,
                'created_at' => date('Y-m-d H:i:s'),
            )));
        } catch (\Throwable $e) {
        }
    }

    /**
     * Register an existing relative path (or write new bytes) into the vendor document vault.
     * Avoids duplicates for same brand + vendor + document_type + document_no.
     */
    public function registerAndLink($user, array $meta, $relativePath, $originalName = '', $mime = '')
    {
        $brandId = $this->brandId($user);
        if ($brandId <= 0 && !empty($meta['brand_id'])) {
            $brandId = (int) $meta['brand_id'];
        }
        $userId = $this->userId($user);
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand context required.');
        }
        $relativePath = str_replace('\\', '/', ltrim((string) $relativePath, '/\\'));
        if ($relativePath === '') {
            return array('success' => false, 'message' => 'File path required.');
        }

        $docType = trim((string) ($meta['document_type'] ?? ($meta['doc_type'] ?? 'supporting')));
        $entityType = trim((string) ($meta['entity_type'] ?? 'purchase_return'));
        $entityId = (int) ($meta['entity_id'] ?? 0);
        $vendorId = (int) ($meta['vendor_id'] ?? 0);
        $documentNo = trim((string) ($meta['document_no'] ?? ''));
        $originalName = trim((string) $originalName);
        if ($originalName === '') {
            $originalName = basename($relativePath);
        }
        if ($entityId <= 0) {
            return array('success' => false, 'message' => 'Related entity is required.');
        }

        if ($vendorId <= 0 && $entityType === 'purchase_return') {
            try {
                $ret = $this->db->table('proc_pm_purchase_returns')
                    ->select('vendor_id')
                    ->where('id', $entityId)
                    ->where('brand_id', $brandId)
                    ->get(1)
                    ->getRowArray();
                if ($ret) {
                    $vendorId = (int) ($ret['vendor_id'] ?? 0);
                }
            } catch (\Throwable $e) {
            }
        }

        // Deduplicate by type + document_no when present.
        if ($documentNo !== '' && $vendorId > 0) {
            try {
                $dup = $this->db->table('proc_pm_documents')
                    ->where('brand_id', $brandId)
                    ->where('vendor_id', $vendorId)
                    ->where('document_type', $docType)
                    ->where('document_no', $documentNo)
                    ->where('status', 'active')
                    ->get(1)
                    ->getRowArray();
                if ($dup) {
                    $this->ensureLink($brandId, (int) $dup['id'], $entityType, $entityId);
                    return array(
                        'success' => true,
                        'message' => 'Document already registered.',
                        'data' => array('document_id' => (int) $dup['id'], 'file_path' => $dup['file_path'], 'original_name' => $dup['original_name']),
                    );
                }
            } catch (\Throwable $e) {
            }
        }

        $abs = $this->storageBase() . str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $relativePath);
        $size = is_file($abs) ? (int) @filesize($abs) : 0;
        $now = date('Y-m-d H:i:s');
        $this->db->table('proc_pm_documents')->insert($this->onlyExisting('proc_pm_documents', array(
            'brand_id' => $brandId,
            'vendor_id' => $vendorId > 0 ? $vendorId : null,
            'document_type' => $docType,
            'document_no' => $documentNo,
            'file_name' => basename($relativePath),
            'original_name' => $originalName,
            'file_path' => $relativePath,
            'mime_type' => $mime !== '' ? $mime : $this->guessMime($relativePath),
            'file_size' => $size,
            'version_no' => 1,
            'source_module' => 'procurement',
            'status' => 'active',
            'uploaded_by_user_id' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        )));
        $docId = (int) $this->db->insertID();
        if ($docId <= 0) {
            return array('success' => false, 'message' => 'Unable to save document record.');
        }
        $this->ensureLink($brandId, $docId, $entityType, $entityId);
        return array(
            'success' => true,
            'message' => 'Document registered.',
            'data' => array('document_id' => $docId, 'file_path' => $relativePath, 'original_name' => $originalName),
        );
    }

    public function snapshotHtml($user, array $meta, $html, $suggestedName = 'document.html')
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return array('success' => false, 'message' => 'Empty document.');
        }
        $subdir = 'uploads/procurement/returns/' . date('Y') . '/' . date('m');
        $basePath = $this->storageBase();
        $targetDir = $basePath . str_replace('/', DIRECTORY_SEPARATOR, $subdir);
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }
        $suggestedName = preg_replace('/[^a-zA-Z0-9._-]+/', '_', (string) $suggestedName);
        if ($suggestedName === '') {
            $suggestedName = 'document.html';
        }
        if (!preg_match('/\.html?$/i', $suggestedName)) {
            $suggestedName .= '.html';
        }
        $stored = 'snap_' . date('YmdHis') . '_' . substr(bin2hex(random_bytes(3)), 0, 6) . '_' . $suggestedName;
        $abs = $targetDir . DIRECTORY_SEPARATOR . $stored;
        if (@file_put_contents($abs, $html) === false) {
            return array('success' => false, 'message' => 'Unable to write snapshot.');
        }
        $rel = $subdir . '/' . $stored;
        return $this->registerAndLink($user, $meta, $rel, $suggestedName, 'text/html; charset=UTF-8');
    }

    private function guessMime($path)
    {
        $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
        $map = array(
            'pdf' => 'application/pdf',
            'html' => 'text/html; charset=UTF-8',
            'htm' => 'text/html; charset=UTF-8',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        );
        return isset($map[$ext]) ? $map[$ext] : 'application/octet-stream';
    }

    /**
     * Snapshot PO (+ linked vendor invoices) into the vendor document vault.
     * Called on auto PO generation and whenever an invoice is recorded against the PO.
     */
    public function syncPurchaseOrderDocuments($user, $poId)
    {
        $brandId = $this->brandId($user);
        $poId = (int) $poId;
        if ($brandId <= 0 || $poId <= 0) {
            return array('success' => false, 'message' => 'Invalid purchase order.');
        }

        $po = $this->db->table('proc_pm_purchase_orders')
            ->where('id', $poId)
            ->where('brand_id', $brandId)
            ->get(1)
            ->getRowArray();
        if (!$po) {
            return array('success' => false, 'message' => 'Purchase order not found.');
        }

        $vendorId = (int) ($po['vendor_id'] ?? 0);
        $poNo = (string) ($po['po_no'] ?? ('PO-' . $poId));
        $created = array();

        try {
            $poHtml = $this->buildPoHtml($brandId, $poId);
            if ($poHtml !== '') {
                $res = $this->snapshotHtml($user, array(
                    'document_type' => 'purchase_order',
                    'document_no' => $poNo,
                    'entity_type' => 'po',
                    'entity_id' => $poId,
                    'vendor_id' => $vendorId,
                ), $poHtml, $poNo . '.html');
                if (!empty($res['success'])) {
                    $created[] = 'po';
                }
            }
        } catch (\Throwable $e) {
        }

        try {
            $invoices = $this->db->table('proc_pm_vendor_invoices')
                ->where('brand_id', $brandId)
                ->where('po_id', $poId)
                ->where('status !=', 'deleted')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($invoices as $inv) {
                if (!is_array($inv)) {
                    continue;
                }
                $invoiceId = (int) ($inv['id'] ?? 0);
                if ($invoiceId <= 0) {
                    continue;
                }
                $invNo = (string) ($inv['invoice_no'] ?? ('INV-' . $invoiceId));
                $att = trim((string) ($inv['attachment_path'] ?? ''));
                if ($att !== '') {
                    $res = $this->registerAndLink($user, array(
                        'document_type' => 'vendor_invoice',
                        'document_no' => $invNo,
                        'entity_type' => 'invoice',
                        'entity_id' => $invoiceId,
                        'vendor_id' => $vendorId > 0 ? $vendorId : (int) ($inv['vendor_id'] ?? 0),
                    ), $att, (string) ($inv['attachment_original_name'] ?? basename($att)), (string) ($inv['attachment_mime_type'] ?? ''));
                } else {
                    $res = $this->snapshotHtml($user, array(
                        'document_type' => 'vendor_invoice',
                        'document_no' => $invNo,
                        'entity_type' => 'invoice',
                        'entity_id' => $invoiceId,
                        'vendor_id' => $vendorId > 0 ? $vendorId : (int) ($inv['vendor_id'] ?? 0),
                    ), $this->buildInvoiceHtml($inv, array('po_no' => $poNo, 'return_no' => '')), $invNo . '.html');
                }
                if (!empty($res['success'])) {
                    $this->ensureLink($brandId, (int) ($res['data']['document_id'] ?? 0), 'po', $poId);
                    $created[] = 'invoice';
                }
            }
        } catch (\Throwable $e) {
        }

        return array('success' => true, 'message' => 'Purchase documents synced.', 'data' => array('created' => $created));
    }

    /**
     * Collect / refresh case documents for Vendor Activities vault.
     * Stages: approve | send_vendor | vendor_ack | credit_note | replacement_ack | inventory
     */
    public function syncReturnCaseDocuments($user, $returnId, $stage = 'approve')
    {
        $brandId = $this->brandId($user);
        $returnId = (int) $returnId;
        if ($returnId <= 0) {
            return array('success' => false, 'message' => 'Invalid return.');
        }
        $rowBuilder = $this->db->table('proc_pm_purchase_returns')->where('id', $returnId);
        if ($brandId > 0) {
            $rowBuilder->where('brand_id', $brandId);
        }
        $row = $rowBuilder->get(1)->getRowArray();
        if (!$row) {
            return array('success' => false, 'message' => 'PRN not found.');
        }
        if ($brandId <= 0) {
            $brandId = (int) ($row['brand_id'] ?? 0);
        }
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Invalid return.');
        }
        // Ensure downstream snapshot/register calls have brand when public vendor flow provides only meta.
        if (is_array($user)) {
            $user['brand_id'] = $brandId;
        } else {
            $user = array('brand_id' => $brandId);
        }

        $vendorId = (int) ($row['vendor_id'] ?? 0);
        $poId = (int) ($row['po_id'] ?? 0);
        $invoiceId = (int) ($row['invoice_id'] ?? 0);
        $returnNo = (string) ($row['return_no'] ?? ('PRN-' . $returnId));
        $created = array();
        $caseModel = new ProcurementReturnCaseModel();

        // Always refresh PRN printable snapshot on approve / send.
        if (in_array($stage, array('approve', 'send_vendor', 'vendor_ack'), true)) {
            try {
                $prn = $caseModel->prnHtml($user, $returnId);
                if (!empty($prn['success']) && !empty($prn['data']['html'])) {
                    $res = $this->snapshotHtml($user, array(
                        'document_type' => 'prn',
                        'document_no' => $returnNo,
                        'entity_type' => 'purchase_return',
                        'entity_id' => $returnId,
                        'vendor_id' => $vendorId,
                    ), (string) $prn['data']['html'], $returnNo . '.html');
                    if (!empty($res['success'])) {
                        $created[] = 'prn';
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // Tag PO printable document
        if ($poId > 0 && in_array($stage, array('approve', 'send_vendor'), true)) {
            try {
                $poHtml = $this->buildPoHtml($brandId, $poId);
                if ($poHtml !== '') {
                    $poNo = (string) ($row['po_no'] ?? ('PO-' . $poId));
                    $res = $this->snapshotHtml($user, array(
                        'document_type' => 'purchase_order',
                        'document_no' => $poNo,
                        'entity_type' => 'po',
                        'entity_id' => $poId,
                        'vendor_id' => $vendorId,
                    ), $poHtml, $poNo . '.html');
                    if (!empty($res['success'])) {
                        $this->ensureLink($brandId, (int) ($res['data']['document_id'] ?? 0), 'purchase_return', $returnId);
                        $created[] = 'po';
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // Tag vendor invoice attachment or printable cover
        if ($invoiceId > 0 && in_array($stage, array('approve', 'send_vendor'), true)) {
            try {
                $inv = $this->db->table('proc_pm_vendor_invoices')
                    ->where('id', $invoiceId)
                    ->where('brand_id', $brandId)
                    ->get(1)
                    ->getRowArray();
                if ($inv) {
                    $invNo = (string) ($inv['invoice_no'] ?? ('INV-' . $invoiceId));
                    $att = trim((string) ($inv['attachment_path'] ?? ''));
                    if ($att !== '') {
                        $res = $this->registerAndLink($user, array(
                            'document_type' => 'vendor_invoice',
                            'document_no' => $invNo,
                            'entity_type' => 'invoice',
                            'entity_id' => $invoiceId,
                            'vendor_id' => $vendorId,
                        ), $att, (string) ($inv['attachment_original_name'] ?? basename($att)));
                        if (!empty($res['success'])) {
                            $this->ensureLink($brandId, (int) ($res['data']['document_id'] ?? 0), 'purchase_return', $returnId);
                            $created[] = 'invoice';
                        }
                    } else {
                        $invHtml = $this->buildInvoiceHtml($inv, $row);
                        $res = $this->snapshotHtml($user, array(
                            'document_type' => 'vendor_invoice',
                            'document_no' => $invNo,
                            'entity_type' => 'invoice',
                            'entity_id' => $invoiceId,
                            'vendor_id' => $vendorId,
                        ), $invHtml, $invNo . '.html');
                        if (!empty($res['success'])) {
                            $this->ensureLink($brandId, (int) ($res['data']['document_id'] ?? 0), 'purchase_return', $returnId);
                            $created[] = 'invoice';
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if ($stage === 'vendor_ack' || $stage === 'replacement_ack') {
            try {
                $hasUploadedAck = false;
                $existingAck = $this->db->table('proc_pm_documents d')
                    ->select('d.id, d.mime_type, d.original_name, d.file_name')
                    ->join('proc_pm_document_links l', 'l.document_id = d.id', 'inner')
                    ->where('l.entity_type', 'purchase_return')
                    ->where('l.entity_id', $returnId)
                    ->where('d.brand_id', $brandId)
                    ->where('d.document_type', 'vendor_acknowledgement')
                    ->where('d.status', 'active')
                    ->orderBy('d.id', 'DESC')
                    ->get()
                    ->getResultArray();
                foreach ($existingAck as $ackRow) {
                    $name = strtolower((string) ($ackRow['original_name'] ?? ($ackRow['file_name'] ?? '')));
                    $mime = strtolower((string) ($ackRow['mime_type'] ?? ''));
                    if (strpos($name, '.html') === false && strpos($mime, 'html') === false) {
                        $hasUploadedAck = true;
                        break;
                    }
                }
                if (!$hasUploadedAck) {
                    $ackHtml = $this->buildAckHtml($row);
                    $res = $this->snapshotHtml($user, array(
                        'document_type' => 'vendor_acknowledgement',
                        'document_no' => $returnNo . '-ACK',
                        'entity_type' => 'purchase_return',
                        'entity_id' => $returnId,
                        'vendor_id' => $vendorId,
                    ), $ackHtml, $returnNo . '-acknowledgement.html');
                    if (!empty($res['success'])) {
                        $created[] = 'acknowledgement';
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if ($stage === 'credit_note') {
            try {
                $cn = $this->db->table('proc_pm_return_credit_notes')
                    ->where('brand_id', $brandId)
                    ->where('return_id', $returnId)
                    ->where('status', 'active')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                if ($cn) {
                    $cnNo = (string) ($cn['credit_note_no'] ?? ('CN-' . $cn['id']));
                    $path = trim((string) ($cn['document_path'] ?? ''));
                    if ($path !== '') {
                        $res = $this->registerAndLink($user, array(
                            'document_type' => 'credit_note',
                            'document_no' => $cnNo,
                            'entity_type' => 'credit_note',
                            'entity_id' => (int) $cn['id'],
                            'vendor_id' => $vendorId,
                        ), $path, (string) ($cn['document_original_name'] ?? basename($path)));
                    } else {
                        $res = $this->snapshotHtml($user, array(
                            'document_type' => 'credit_note',
                            'document_no' => $cnNo,
                            'entity_type' => 'credit_note',
                            'entity_id' => (int) $cn['id'],
                            'vendor_id' => $vendorId,
                        ), $this->buildCreditNoteHtml($cn, $row), $cnNo . '.html');
                    }
                    if (!empty($res['success'])) {
                        $this->ensureLink($brandId, (int) ($res['data']['document_id'] ?? 0), 'purchase_return', $returnId);
                        $created[] = 'credit_note';
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return array('success' => true, 'message' => 'Documents synced.', 'data' => array('created' => $created));
    }

    private function buildPoHtml($brandId, $poId)
    {
        try {
            $html = (new ProcurementPurchaseOrderModel())->printableDocumentHtml(array(
                'brand_id' => (int) $brandId,
                'id' => 0,
                'user_id' => 0,
            ), (int) $poId);
            if (trim($html) !== '') {
                return $html;
            }
        } catch (\Throwable $e) {
        }

        $po = $this->db->table('proc_pm_purchase_orders')
            ->where('id', (int) $poId)
            ->where('brand_id', (int) $brandId)
            ->get(1)
            ->getRowArray();
        if (!$po) {
            return '';
        }
        $items = $this->db->table('proc_pm_purchase_order_items')
            ->where('po_id', (int) $poId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();
        $rows = '';
        foreach ($items as $it) {
            $rows .= '<tr><td>' . htmlspecialchars((string) ($it['item_name'] ?? ''), ENT_QUOTES, 'UTF-8')
                . '<br><small>' . htmlspecialchars((string) ($it['item_code'] ?? ''), ENT_QUOTES, 'UTF-8') . '</small></td>'
                . '<td style="text-align:right">' . htmlspecialchars((string) ($it['ordered_qty'] ?? $it['qty'] ?? 0), ENT_QUOTES, 'UTF-8') . '</td>'
                . '<td style="text-align:right">' . number_format((float) ($it['unit_price'] ?? 0), 2) . '</td>'
                . '<td style="text-align:right">' . number_format((float) ($it['line_total'] ?? 0), 2) . '</td></tr>';
        }
        $poNo = htmlspecialchars((string) ($po['po_no'] ?? ''), ENT_QUOTES, 'UTF-8');
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>PO ' . $poNo . '</title>'
            . '<style>body{font-family:Segoe UI,Arial,sans-serif;color:#0f172a;padding:24px}table{width:100%;border-collapse:collapse}th,td{border-bottom:1px solid #e2e8f0;padding:8px;text-align:left}th{font-size:11px;text-transform:uppercase;color:#64748b}</style></head><body>'
            . '<h1>Purchase Order</h1><p><strong>' . $poNo . '</strong> · ' . htmlspecialchars((string) ($po['po_date'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>Status: ' . htmlspecialchars((string) ($po['po_status'] ?? ''), ENT_QUOTES, 'UTF-8') . ' · Total: ₹' . number_format((float) ($po['total_amount'] ?? 0), 2) . '</p>'
            . '<table><thead><tr><th>Item</th><th>Qty</th><th>Rate</th><th>Amount</th></tr></thead><tbody>' . $rows . '</tbody></table>'
            . '<script>/* printable PO snapshot */</script></body></html>';
    }

    private function buildInvoiceHtml(array $inv, array $return)
    {
        try {
            $model = new ProcurementInvoiceModel();
            $user = array('brand_id' => (int) ($inv['brand_id'] ?? ($return['brand_id'] ?? 0)));
            $html = $model->printableDocumentHtml($user, (int) ($inv['id'] ?? 0));
            if ($html !== '') {
                return $html;
            }
        } catch (\Throwable $e) {
        }
        $theme = \App\Services\procurement\ProcurementPoThemeDocumentHtml::class;
        $no = (string) ($inv['invoice_no'] ?? '');
        return $theme::printablePage(array(
            'toolbar_title' => 'Procurement · Vendor Invoice',
            'page_title' => 'Invoice ' . $no,
            'doc_kind' => 'Vendor Invoice',
            'doc_no' => $no,
            'subtitle' => 'Linked PRN ' . ($return['return_no'] ?? '—'),
            'grand_label' => 'Grand Total',
            'grand_amount' => $inv['total_amount'] ?? 0,
            'party_left_label' => 'Invoice',
            'party_left_name' => $no,
            'party_left_lines' => array('Date: ' . ($inv['invoice_date'] ?? '—')),
            'party_right_label' => 'Linked Documents',
            'party_right_name' => (string) ($return['po_no'] ?? 'PO'),
            'party_right_lines' => array('PRN: ' . ($return['return_no'] ?? '—')),
            'facts' => array(
                'Invoice Date' => $inv['invoice_date'] ?? '—',
                'Linked PO' => $return['po_no'] ?? '—',
                'Linked PRN' => $return['return_no'] ?? '—',
                'Amount' => $theme::money($inv['total_amount'] ?? 0),
            ),
            'table_headers' => array('#', 'Description', array('label' => 'Amount', 'num' => true)),
            'table_rows' => array(
                array('1', array('html' => '<strong>Vendor invoice ' . $theme::esc($no) . '</strong>'), array('num' => true, 'html' => '<strong>' . $theme::esc($theme::money($inv['total_amount'] ?? 0)) . '</strong>')),
            ),
            'totals' => array('Grand Total' => (float) ($inv['total_amount'] ?? 0)),
        ));
    }

    private function buildAckHtml(array $row)
    {
        $no = htmlspecialchars((string) ($row['return_no'] ?? ''), ENT_QUOTES, 'UTF-8');
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Acknowledgement ' . $no . '</title>'
            . '<style>body{font-family:Segoe UI,Arial,sans-serif;padding:24px;color:#0f172a}</style></head><body>'
            . '<h1>Vendor Acknowledgement</h1>'
            . '<p><strong>PRN:</strong> ' . $no . '</p>'
            . '<p><strong>Decision:</strong> ' . htmlspecialchars((string) ($row['vendor_accept_status'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p><strong>Resolution:</strong> ' . htmlspecialchars((string) ($row['expected_resolution'] ?? $row['return_type'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p><strong>RMA / Ref:</strong> ' . htmlspecialchars((string) ($row['vendor_rma_no'] ?? $row['vendor_reference_no'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p><strong>Responded:</strong> ' . htmlspecialchars((string) ($row['vendor_responded_at'] ?? $row['vendor_accepted_at'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p><strong>Remarks:</strong> ' . htmlspecialchars((string) ($row['vendor_accept_note'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>'
            . '</body></html>';
    }

    private function buildCreditNoteHtml(array $cn, array $row)
    {
        $no = htmlspecialchars((string) ($cn['credit_note_no'] ?? ''), ENT_QUOTES, 'UTF-8');
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Credit Note ' . $no . '</title>'
            . '<style>body{font-family:Segoe UI,Arial,sans-serif;padding:24px;color:#0f172a}</style></head><body>'
            . '<h1>Vendor Credit Note</h1>'
            . '<p><strong>' . $no . '</strong> · ' . htmlspecialchars((string) ($cn['credit_note_date'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>Amount: ₹' . number_format((float) ($cn['total_credit_amount'] ?? 0), 2) . '</p>'
            . '<p>PRN: ' . htmlspecialchars((string) ($cn['prn_no'] ?? $row['return_no'] ?? ''), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>Verification: ' . htmlspecialchars((string) ($cn['verification_status'] ?? 'pending'), ENT_QUOTES, 'UTF-8') . '</p>'
            . '</body></html>';
    }
}
