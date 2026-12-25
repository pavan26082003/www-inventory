<?php

namespace App\Models\finance;

/**
 * FinanceRequestsModel
 * DB-only wrapper for central Finance Requests + notification bell.
 * PHP 7.4.33 compatible.
 */
class FinanceRequestsModel
{
    protected $db;
    protected $erpDb = null;

    public function __construct()
    {
        /*
         * IMPORTANT:
         * Use the dedicated Finance_Database connection first.
         * Your phpMyAdmin data is inside finance_db, so using the default
         * CodeIgniter DB group can read the wrong database and return 0 rows.
         */
        try {
            if (class_exists('\\Config\\Finance_Database')) {
                $this->db = \Config\Finance_Database::ci();
                return;
            }
        } catch (\Throwable $e) {
            // Fall through to CI DB groups.
        }

        try {
            $this->db = \Config\Database::connect('finance');
        } catch (\Throwable $e) {
            $this->db = \Config\Database::connect();
        }
    }

    public function getRequests($companyId, $filters)
    {
        $this->assertRequestTables();
        $this->syncErpFinanceTargetPayrollRequests($companyId, 0);
        // Keep approve-only purchase approvals out of bank/external scope (safe heal).
        try {
            $this->fixErpImportedRequestScopes($companyId);
        } catch (\Throwable $e) {
        }

        $filters = is_array($filters) ? $filters : array();

        $scope = isset($filters['scope']) ? trim((string) $filters['scope']) : '';
        $status = isset($filters['status']) ? trim((string) $filters['status']) : '';
        $source = isset($filters['source']) ? trim((string) $filters['source']) : '';
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';

        $builder = $this->db->table('finance_requests')
            ->where('company_id', (int) $companyId);

        if ($scope !== '' && $scope !== 'all') {
            $scope = $scope === 'external' ? 'external' : 'internal';
            $builder->where('request_scope', $scope);
        }

        if ($status !== '' && $status !== 'all') {
            $builder->where('status', $this->normalizeStatus($status));
        }

        if ($source !== '' && $source !== 'all') {
            $builder->where('source_module', $source);
        }

        if ($search !== '') {
            $builder->groupStart()
                ->like('request_code', $search)
                ->orLike('title', $search)
                ->orLike('description', $search)
                ->orLike('reference_id', $search)
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $rows = $this->attachLinkedFinanceRequestPaymentStatus($companyId, $this->attachLinkedFinanceRequestVouchers($companyId, $rows));
        return $this->attachRequestReviewContext($companyId, $rows);
    }

    /**
     * Attach lightweight review context (what the request is about) from bridge payload.
     */
    public function attachRequestReviewContext($companyId, array $rows)
    {
        if (empty($rows)) {
            return $rows;
        }

        try {
            $bridge = new FinanceModuleBridgeModel();
            $bridge->ensureTables();
        } catch (\Throwable $e) {
            return $rows;
        }

        foreach ($rows as $index => $row) {
            $requestId = (int) ($row['id'] ?? 0);
            $requestType = strtolower(trim((string) ($row['request_type'] ?? '')));
            $isApproveOnly = (
                $requestType === 'procurement_finance_approval'
                || strpos($requestType, 'finance_approval') !== false
                || strpos($requestType, 'purchase_approval') !== false
            );

            $rows[$index]['workflow_key'] = $isApproveOnly ? 'approve_only' : (
                !empty($row['bank_required']) || !empty($row['payment_required']) ? 'pay' : 'observe'
            );
            $rows[$index]['workflow_label'] = $isApproveOnly
                ? 'Purchase finance approval (approve/reject only)'
                : (!empty($row['bank_required']) ? 'Payment request' : 'Finance request');
            $rows[$index]['review_summary'] = trim((string) ($row['description'] ?? $row['title'] ?? ''));
            $rows[$index]['review_vendor'] = (string) ($row['beneficiary_name'] ?? '');
            $rows[$index]['review_refs'] = array();

            if ($requestId <= 0) {
                continue;
            }

            try {
                $bridgeRow = $bridge->findByFinanceRequestId((int) $companyId, $requestId);
            } catch (\Throwable $e) {
                $bridgeRow = null;
            }
            if (!is_array($bridgeRow) || empty($bridgeRow)) {
                continue;
            }

            $payload = array();
            try {
                $payload = json_decode((string) ($bridgeRow['payload_json'] ?? ''), true);
                if (!is_array($payload)) {
                    $payload = array();
                }
            } catch (\Throwable $e) {
                $payload = array();
            }

            $workflow = isset($payload['finance_workflow']) && is_array($payload['finance_workflow'])
                ? $payload['finance_workflow']
                : array();
            if (!empty($workflow['workflow'])) {
                $rows[$index]['workflow_key'] = (string) $workflow['workflow'];
            }
            if (!empty($workflow['label'])) {
                $rows[$index]['workflow_label'] = (string) $workflow['label'];
            }

            $refs = array();
            foreach (array(
                'request_no' => 'Request',
                'quotation_no' => 'Quotation',
                'po_no' => 'PO',
                'invoice_no' => 'Invoice',
                'handoff_no' => 'Handoff',
            ) as $key => $label) {
                $val = trim((string) ($payload[$key] ?? ($bridgeRow[$key] ?? '')));
                if ($val !== '') {
                    $refs[] = array('label' => $label, 'value' => $val);
                }
            }
            $rows[$index]['review_refs'] = $refs;
            $rows[$index]['review_vendor'] = trim((string) (
                $payload['vendor_name'] ?? ($payload['vendor'] ?? ($row['beneficiary_name'] ?? ''))
            ));
            $rows[$index]['erp_request_id'] = (int) ($bridgeRow['erp_request_id'] ?? ($payload['erp_request_id'] ?? 0));
            $rows[$index]['item_count'] = isset($payload['items']) && is_array($payload['items'])
                ? count($payload['items'])
                : 0;

            $summaryParts = array();
            if (!empty($workflow['label'])) {
                $summaryParts[] = (string) $workflow['label'];
            } elseif ($isApproveOnly) {
                $summaryParts[] = 'Purchase finance approval';
            }
            if ($rows[$index]['review_vendor'] !== '') {
                $summaryParts[] = 'Vendor: ' . $rows[$index]['review_vendor'];
            }
            foreach ($refs as $ref) {
                $summaryParts[] = $ref['label'] . ' ' . $ref['value'];
            }
            if (!empty($rows[$index]['item_count'])) {
                $summaryParts[] = (int) $rows[$index]['item_count'] . ' line(s)';
            }
            if (!empty($summaryParts)) {
                $rows[$index]['review_summary'] = implode(' | ', $summaryParts);
            }
        }

        return $rows;
    }

    public function getRequestReviewDetail($companyId, $id)
    {
        $row = $this->getRequest($companyId, $id);
        if (!$row) {
            return null;
        }

        $rows = $this->attachRequestReviewContext($companyId, array($row));
        $row = isset($rows[0]) ? $rows[0] : $row;

        $payload = array();
        $items = array();
        $bridgeRow = null;
        try {
            $bridge = new FinanceModuleBridgeModel();
            $bridgeRow = $bridge->findByFinanceRequestId((int) $companyId, (int) $id);
            if (is_array($bridgeRow) && !empty($bridgeRow['payload_json'])) {
                $payload = json_decode((string) ($bridgeRow['payload_json'] ?? ''), true);
                if (!is_array($payload)) {
                    $payload = array();
                }
                if (!empty($payload['items']) && is_array($payload['items'])) {
                    $items = $payload['items'];
                }
                $row['bridge_request_type'] = (string) ($bridgeRow['request_type'] ?? '');
                $row['bridge_request_key'] = (string) ($bridgeRow['request_key'] ?? '');
                $row['bridge_request_no'] = (string) ($bridgeRow['request_no'] ?? '');
                $row['erp_request_id'] = (int) ($bridgeRow['erp_request_id'] ?? ($row['erp_request_id'] ?? 0));
            }
        } catch (\Throwable $e) {
        }

        // Backfill receipt / asset / vendor from shared ERP request (+ AMS ticket).
        $payload = $this->enrichAmsLifecyclePayloadFromErp($companyId, $row, $payload, $bridgeRow);

        $row['payload'] = array(
            'request_type' => (string) ($payload['request_type'] ?? ($row['request_type'] ?? '')),
            'quotation_no' => (string) ($payload['quotation_no'] ?? ''),
            'po_no' => (string) ($payload['po_no'] ?? ''),
            'invoice_no' => (string) ($payload['invoice_no'] ?? ''),
            'request_no' => (string) ($payload['request_no'] ?? ($row['bridge_request_no'] ?? '')),
            'vendor_name' => (string) ($payload['vendor_name'] ?? ($payload['vendor'] ?? ($row['beneficiary_name'] ?? ''))),
            'amount' => (float) ($payload['amount'] ?? ($row['amount'] ?? 0)),
            'currency_code' => (string) ($payload['currency_code'] ?? ($payload['currency'] ?? 'INR')),
            'asset_id' => (string) ($payload['asset_id'] ?? ''),
            'asset_name' => (string) ($payload['asset_name'] ?? ''),
            'operational_request_no' => (string) ($payload['operational_request_no'] ?? ($payload['handoff_no'] ?? '')),
            'has_payment_receipt' => !empty($payload['has_payment_receipt'])
                || !empty($payload['payment_receipt_name'])
                || !empty($payload['payment_receipt_path'])
                || !empty($payload['payment_receipt_base64'])
                || !empty($payload['payment_receipt_dms_document_id'])
                || !empty($payload['payment_receipt_finance_path']),
            'payment_receipt_name' => (string) ($payload['payment_receipt_name'] ?? ''),
            'payment_receipt_path' => (string) ($payload['payment_receipt_path'] ?? ''),
            'payment_receipt_finance_path' => (string) ($payload['payment_receipt_finance_path'] ?? ''),
            'payment_receipt_dms_document_id' => (int) ($payload['payment_receipt_dms_document_id'] ?? 0),
            'payment_receipt_dms_document_no' => (string) ($payload['payment_receipt_dms_document_no'] ?? ''),
            'payment_receipt_document_storage' => (string) ($payload['payment_receipt_document_storage'] ?? ''),
            'finance_workflow' => isset($payload['finance_workflow']) && is_array($payload['finance_workflow'])
                ? $payload['finance_workflow']
                : array(),
            'commercials' => isset($payload['commercials']) && is_array($payload['commercials'])
                ? $payload['commercials']
                : array(),
        );
        $row['items'] = array_slice($items, 0, 50);

        if (trim((string) ($row['review_vendor'] ?? '')) === '' && $row['payload']['vendor_name'] !== '') {
            $row['review_vendor'] = $row['payload']['vendor_name'];
        }

        if (!empty($row['payload']['has_payment_receipt'])
            && strpos(strtolower((string) ($row['request_type'] ?? '')), 'finance_approval') !== false
        ) {
            $src = strtolower((string) ($payload['source'] ?? ''));
            if ($src === 'repair' || strpos((string) ($row['request_type'] ?? ''), 'repair') !== false) {
                $row['workflow_label'] = 'Repair payment evidence review';
            } elseif ($row['workflow_label'] === '' || stripos((string) ($row['workflow_label'] ?? ''), 'Asset Management finance approval') !== false) {
                $row['workflow_label'] = 'AMS payment evidence review';
            }
        }

        $receiptName = (string) ($row['payload']['payment_receipt_name'] ?? '');
        if ($receiptName === '' && !empty($row['payload']['has_payment_receipt'])) {
            $receiptName = 'Payment receipt.pdf';
        }
        $dmsId = (int) ($row['payload']['payment_receipt_dms_document_id'] ?? 0);
        $downloadUrl = '';
        if ($dmsId > 0) {
            $downloadUrl = site_url('dms/module-documents/download/' . $dmsId);
        } elseif (!empty($row['payload']['has_payment_receipt'])) {
            $downloadUrl = site_url('finance/requests/receipt/' . (int) $id);
        }

        $row['payment_receipt'] = array(
            'available' => !empty($row['payload']['has_payment_receipt']),
            'file_name' => $receiptName,
            'dms_document_id' => $dmsId,
            'dms_document_no' => (string) ($row['payload']['payment_receipt_dms_document_no'] ?? ''),
            'finance_path' => (string) ($row['payload']['payment_receipt_finance_path'] ?? ''),
            'ams_path' => (string) ($row['payload']['payment_receipt_path'] ?? ''),
            'download_url' => $downloadUrl,
        );

        return $row;
    }

    /**
     * Merge AMS handoff receipt/asset fields from erp_requests (+ ops ticket fallback).
     */
    protected function enrichAmsLifecyclePayloadFromErp($companyId, array $row, array $payload, $bridgeRow = null)
    {
        if (!is_array($payload)) {
            $payload = array();
        }

        $erpRequestId = (int) ($row['erp_request_id'] ?? ($bridgeRow['erp_request_id'] ?? ($payload['erp_request_id'] ?? ($payload['original_erp_request_id'] ?? 0))));
        try {
            if ($erpRequestId > 0) {
                $erp = \App\Models\AssetManagement\AmsErpConnection::connect();
                $erpRequest = $erp->table('erp_requests')->where('id', $erpRequestId)->get(1)->getRowArray();
                if ($erpRequest) {
                    $reqPayload = json_decode((string) ($erpRequest['request_payload_json'] ?? ''), true);
                    $meta = json_decode((string) ($erpRequest['meta_json'] ?? ''), true);
                    $handoff = null;
                    if (is_array($reqPayload) && isset($reqPayload['ams_finance_handoff']) && is_array($reqPayload['ams_finance_handoff'])) {
                        $handoff = $reqPayload['ams_finance_handoff'];
                        $payload = array_merge($reqPayload, $payload);
                    } elseif (is_array($reqPayload)) {
                        $payload = array_merge($reqPayload, $payload);
                    }
                    if (!is_array($handoff) && is_array($meta) && isset($meta['ams_finance_handoff']) && is_array($meta['ams_finance_handoff'])) {
                        $handoff = $meta['ams_finance_handoff'];
                    }
                    if (is_array($handoff)) {
                        $payload['ams_finance_handoff'] = $handoff;
                        foreach ($handoff as $hk => $hv) {
                            if ((!isset($payload[$hk]) || $payload[$hk] === '' || $payload[$hk] === null)
                                && $hv !== '' && $hv !== null
                            ) {
                                $payload[$hk] = $hv;
                            }
                        }
                    }
                    if (empty($payload['request_no']) && !empty($erpRequest['request_no'])) {
                        $payload['request_no'] = (string) $erpRequest['request_no'];
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        $needsReceipt = empty($payload['payment_receipt_path'])
            && empty($payload['payment_receipt_base64'])
            && empty($payload['payment_receipt_dms_document_id'])
            && empty($payload['payment_receipt_finance_path']);
        if ($needsReceipt) {
            try {
                $sourceRefId = (int) ($bridgeRow['reference_id'] ?? ($payload['handoff_id'] ?? 0));
                if ($sourceRefId <= 0 && isset($payload['parent_ticket']) && is_array($payload['parent_ticket'])) {
                    $sourceRefId = (int) ($payload['parent_ticket']['id'] ?? 0);
                }
                $handoffNo = trim((string) ($payload['handoff_no'] ?? ($payload['operational_request_no'] ?? ($bridgeRow['handoff_no'] ?? ''))));
                $amsCfg = new \Config\AssetManagement_Database();
                $amsDb = \Config\Database::connect($amsCfg->asset_management, false);
                $ticket = null;
                if ($sourceRefId > 0 && $amsDb->tableExists('amserp_ops_tickets')) {
                    $ticket = $amsDb->table('amserp_ops_tickets')
                        ->where('id', $sourceRefId)
                        ->where('brand_id', (int) $companyId)
                        ->where('deleted', 0)
                        ->get(1)->getRowArray();
                }
                if (!$ticket && $handoffNo !== '' && $amsDb->tableExists('amserp_ops_tickets')) {
                    $ticket = $amsDb->table('amserp_ops_tickets')
                        ->where('ticket_no', $handoffNo)
                        ->where('brand_id', (int) $companyId)
                        ->where('deleted', 0)
                        ->orderBy('id', 'DESC')
                        ->get(1)->getRowArray();
                }
                if ($ticket) {
                    $details = json_decode((string) ($ticket['details_json'] ?? ''), true);
                    if (!is_array($details)) {
                        $details = array();
                    }
                    if (empty($payload['asset_id'])) {
                        $payload['asset_id'] = (string) ($ticket['asset_id'] ?? '');
                    }
                    if (empty($payload['asset_name'])) {
                        $payload['asset_name'] = (string) ($ticket['asset_name'] ?? '');
                    }
                    if (empty($payload['vendor']) && empty($payload['vendor_name'])) {
                        $payload['vendor'] = (string) ($details['vendor'] ?? '');
                        $payload['vendor_name'] = (string) ($details['vendor'] ?? '');
                    }
                    if (empty($payload['operational_request_no'])) {
                        $payload['operational_request_no'] = (string) ($ticket['ticket_no'] ?? '');
                    }
                    if (empty($payload['source'])) {
                        $payload['source'] = 'repair';
                    }
                    if (!empty($details['payment_receipt_path'])) {
                        $payload['payment_receipt_path'] = (string) $details['payment_receipt_path'];
                        $payload['payment_receipt_name'] = (string) ($details['payment_receipt_name'] ?? 'Payment receipt.pdf');
                        $payload['has_payment_receipt'] = 1;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if (!empty($payload['payment_receipt_path'])
            || !empty($payload['payment_receipt_base64'])
            || !empty($payload['payment_receipt_dms_document_id'])
            || !empty($payload['payment_receipt_finance_path'])
        ) {
            $payload['has_payment_receipt'] = 1;
        }

        try {
            if (empty($payload['payment_receipt_dms_document_id']) && class_exists('\\App\\Models\\Erp\\ModuleDocumentRefModel')) {
                $refs = new \App\Models\Erp\ModuleDocumentRefModel();
                $assetId = trim((string) ($payload['asset_id'] ?? ''));
                $found = null;
                if ($assetId !== '') {
                    $found = $refs->findBySource((int) $companyId, 'FINANCE', 'Asset', $assetId, 'Payment Receipt');
                }
                if (!$found && (int) ($row['id'] ?? 0) > 0) {
                    $found = $refs->findBySource((int) $companyId, 'FINANCE', 'Finance Request', (string) (int) $row['id'], 'Payment Receipt');
                }
                if (is_array($found)) {
                    if (!empty($found['dms_document_id'])) {
                        $payload['payment_receipt_dms_document_id'] = (int) $found['dms_document_id'];
                        $payload['payment_receipt_dms_document_no'] = (string) ($found['dms_document_no'] ?? '');
                    }
                    if (!empty($found['local_file_path'])) {
                        $payload['payment_receipt_finance_path'] = (string) $found['local_file_path'];
                    }
                    if (empty($payload['payment_receipt_name']) && !empty($found['local_file_path'])) {
                        $payload['payment_receipt_name'] = basename((string) $found['local_file_path']);
                    }
                    $payload['has_payment_receipt'] = 1;
                }
            }
        } catch (\Throwable $e) {
        }

        return $payload;
    }

    /**
     * Resolve the payment receipt file for download (Finance path, AMS path, or temp from base64).
     */
    public function resolvePaymentReceiptFile($companyId, $requestId)
    {
        $detail = $this->getRequestReviewDetail((int) $companyId, (int) $requestId);
        if (!$detail) {
            return null;
        }
        $payload = isset($detail['payload']) && is_array($detail['payload']) ? $detail['payload'] : array();
        $name = trim((string) ($payload['payment_receipt_name'] ?? 'payment-receipt.pdf'));
        if ($name === '') {
            $name = 'payment-receipt.pdf';
        }

        $financePath = trim((string) ($payload['payment_receipt_finance_path'] ?? ''));
        if ($financePath !== '') {
            $candidates = array(
                $financePath,
                rtrim(WRITEPATH, '\\/') . '/' . ltrim($financePath, '/\\'),
                rtrim(ROOTPATH, '\\/') . '/' . ltrim($financePath, '/\\'),
                rtrim(FCPATH, '\\/') . '/' . ltrim($financePath, '/\\'),
            );
            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    return array(
                        'absolute_path' => realpath($candidate) ?: $candidate,
                        'file_name' => $name,
                        'mime' => $this->guessReceiptMime($candidate, $name),
                    );
                }
            }
        }

        $amsPath = trim((string) ($payload['payment_receipt_path'] ?? ''));
        if ($amsPath !== '') {
            $abs = \App\Libraries\AssetManagement\AmsFileStorage::absolutePath($amsPath);
            if ($abs && is_file($abs)) {
                return array(
                    'absolute_path' => $abs,
                    'file_name' => $name,
                    'mime' => $this->guessReceiptMime($abs, $name),
                );
            }
        }

        // Last resort: materialize base64 from ERP handoff if present.
        try {
            $bridge = new FinanceModuleBridgeModel();
            $bridgeRow = $bridge->findByFinanceRequestId((int) $companyId, (int) $requestId);
            $payloadFull = array();
            if ($bridgeRow) {
                $payloadFull = json_decode((string) ($bridgeRow['payload_json'] ?? ''), true);
                if (!is_array($payloadFull)) {
                    $payloadFull = array();
                }
                $payloadFull = $this->enrichAmsLifecyclePayloadFromErp($companyId, array(
                    'id' => (int) $requestId,
                    'erp_request_id' => (int) ($bridgeRow['erp_request_id'] ?? 0),
                ), $payloadFull, $bridgeRow);
            }
            $b64 = (string) ($payloadFull['payment_receipt_base64'] ?? '');
            if ($b64 !== '') {
                if (preg_match('/^data:([^;]+);base64,(.*)$/', $b64, $m)) {
                    $b64 = (string) $m[2];
                }
                $bytes = base64_decode($b64, true);
                if ($bytes !== false && $bytes !== '') {
                    $tmp = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'fin-receipt-' . (int) $requestId . '-' . bin2hex(random_bytes(4)) . '.pdf';
                    file_put_contents($tmp, $bytes);
                    return array(
                        'absolute_path' => $tmp,
                        'file_name' => $name,
                        'mime' => 'application/pdf',
                    );
                }
            }
        } catch (\Throwable $e) {
        }

        return null;
    }

    protected function guessReceiptMime($path, $name)
    {
        $ext = strtolower((string) pathinfo($name !== '' ? $name : $path, PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            return 'application/pdf';
        }
        if (in_array($ext, array('png', 'jpg', 'jpeg', 'webp'), true)) {
            return $ext === 'jpg' ? 'image/jpeg' : ('image/' . $ext);
        }
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($path);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }
        return 'application/octet-stream';
    }

    public function getStats($companyId, $filters)
    {
        $this->assertRequestTables();
        $this->syncErpFinanceTargetPayrollRequests($companyId, 0);

        $filters = is_array($filters) ? $filters : array();
        $status = isset($filters['status']) ? trim((string) $filters['status']) : '';
        $source = isset($filters['source']) ? trim((string) $filters['source']) : '';
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';

        $builder = $this->db->table('finance_requests')
            ->where('company_id', (int) $companyId);

        /*
         * Do not apply request_scope here. The summary cards should show
         * total internal/external counts even when one tab is selected.
         */
        if ($status !== '' && $status !== 'all') {
            $builder->where('status', $this->normalizeStatus($status));
        }

        if ($source !== '' && $source !== 'all') {
            $builder->where('source_module', $source);
        }

        if ($search !== '') {
            $builder->groupStart()
                ->like('request_code', $search)
                ->orLike('title', $search)
                ->orLike('description', $search)
                ->orLike('reference_id', $search)
                ->groupEnd();
        }

        $rows = $builder->get()->getResultArray();

        return $this->getStatsFromRows($rows);
    }

    public function getStatsFromRows($rows)
    {
        $stats = array(
            'total' => 0,
            'internal' => 0,
            'external' => 0,
            'pending' => 0,
            'in_review' => 0,
            'approved' => 0,
            'rejected' => 0,
            'completed' => 0,
            'urgent' => 0
        );

        if (!is_array($rows)) {
            return $stats;
        }

        foreach ($rows as $row) {
            $stats['total']++;

            $scope = isset($row['request_scope']) && $row['request_scope'] === 'external' ? 'external' : 'internal';
            $stats[$scope]++;

            $status = isset($row['status']) ? (string) $row['status'] : 'pending';
            $priority = isset($row['priority']) ? (string) $row['priority'] : 'normal';

            if (isset($stats[$status])) {
                $stats[$status]++;
            }

            if ($priority === 'urgent') {
                $stats['urgent']++;
            }
        }

        return $stats;
    }

    public function getNotifications($companyId, $userId)
    {
        $this->assertNotificationTable();
        $this->syncErpFinanceTargetPayrollRequests($companyId, $userId);

        return $this->db->table('finance_notifications')
            ->where('company_id', (int) $companyId)
            ->where('is_dismissed', 0)
            ->groupStart()
                ->where('target_user_id', 0)
                ->orWhere('target_user_id', (int) $userId)
                ->orWhere('target_user_id', null)
            ->groupEnd()
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(12)
            ->get()
            ->getResultArray();
    }


    /**
     * Pull HRMS -> Finance payroll payment requests from erp_db into finance_db.finance_requests.
     *
     * Why this exists:
     * - HRMS writes the universal request correctly into erp_db.
     * - Finance Payroll can read that bridge request directly.
     * - The Finance Requests page, however, renders finance_db.finance_requests only.
     *
     * This lightweight sync creates/updates the local Finance request row so the same payroll
     * request becomes visible in Finance Requests without changing the ERP schema or deleting data.
     */
    public function syncErpFinanceTargetPayrollRequests($companyId, $userId = 0)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;

        if ($companyId <= 0) {
            return array('synced' => 0, 'updated' => 0, 'skipped' => true, 'reason' => 'invalid_company');
        }

        try {
            if (!$this->db->tableExists('finance_requests')) {
                return array('synced' => 0, 'updated' => 0, 'skipped' => true, 'reason' => 'finance_requests_missing');
            }
        } catch (\Throwable $e) {
            return array('synced' => 0, 'updated' => 0, 'skipped' => true, 'reason' => 'finance_table_check_failed');
        }

        $erpDb = $this->getErpDb();
        if (!$erpDb) {
            return array('synced' => 0, 'updated' => 0, 'skipped' => true, 'reason' => 'erp_connection_missing');
        }

        try {
            if (!$erpDb->tableExists('erp_requests')) {
                return array('synced' => 0, 'updated' => 0, 'skipped' => true, 'reason' => 'erp_requests_missing');
            }
        } catch (\Throwable $e) {
            return array('synced' => 0, 'updated' => 0, 'skipped' => true, 'reason' => 'erp_table_check_failed');
        }

        $hasLinks = false;
        try {
            $hasLinks = $erpDb->tableExists('erp_request_module_links');
        } catch (\Throwable $e) {
            $hasLinks = false;
        }

        $joinSql = $hasLinks
            ? "LEFT JOIN erp_request_module_links l\n                   ON l.request_id = r.id\n                  AND l.module_key = 'finance'\n                  AND l.link_type = 'target'\n                  AND l.status = 'active'"
            : '';

        $linkCondition = $hasLinks ? "OR l.id IS NOT NULL" : '';

        $sql = "
            SELECT r.*
            FROM erp_requests r
            {$joinSql}
            WHERE r.status = 'active'
              AND r.source_module = 'hrms'
              AND (r.target_module = 'finance' {$linkCondition})
              AND (
                    r.request_type = 'payroll_payment'
                 OR r.request_key = 'hrms.finance.payroll_payment.requested'
                 OR r.request_no LIKE 'ERP-REQ-HRMS-PAY%'
              )
            ORDER BY r.id DESC
            LIMIT 100
        ";

        try {
            $erpRows = $erpDb->query($sql)->getResultArray();
        } catch (\Throwable $e) {
            return array('synced' => 0, 'updated' => 0, 'skipped' => true, 'reason' => 'erp_query_failed', 'message' => $e->getMessage());
        }

        if (empty($erpRows)) {
            return array('synced' => 0, 'updated' => 0, 'skipped' => false);
        }

        $inserted = 0;
        $updated = 0;

        foreach ($erpRows as $erpRow) {
            $result = $this->upsertFinanceRequestFromErpPayrollRow($companyId, $userId, $erpRow);
            if (!empty($result['inserted'])) {
                $inserted++;
            } elseif (!empty($result['updated'])) {
                $updated++;
            }
        }

        return array('synced' => $inserted, 'updated' => $updated, 'skipped' => false);
    }

    protected function upsertFinanceRequestFromErpPayrollRow($companyId, $userId, array $erpRow)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $erpRequestId = isset($erpRow['id']) ? (int) $erpRow['id'] : 0;
        $erpRequestNo = $this->cleanText(isset($erpRow['request_no']) ? $erpRow['request_no'] : '', 80);

        if ($erpRequestId <= 0 || $erpRequestNo === '') {
            return array('skipped' => true);
        }

        $existing = $this->findFinanceRequestForErpRequest($companyId, $erpRequestId, $erpRequestNo);
        $mappedStatus = $this->mapErpPayrollStatusToFinanceRequestStatus($erpRow);
        $bankStatus = $this->mapErpPayrollPaymentStatusToBankStatus($erpRow);
        $now = date('Y-m-d H:i:s');

        $title = $this->cleanText(isset($erpRow['request_title']) ? $erpRow['request_title'] : '', 180);
        if ($title === '') {
            $payrollNo = isset($erpRow['source_reference_no']) ? trim((string) $erpRow['source_reference_no']) : '';
            $title = 'Payroll Payment Request' . ($payrollNo !== '' ? ' - ' . $payrollNo : '');
        }

        $description = isset($erpRow['request_description']) ? trim((string) $erpRow['request_description']) : '';
        if ($description === '') {
            $description = 'HRMS payroll payment request imported from ERP bridge request ' . $erpRequestNo . '.';
        }

        $amount = isset($erpRow['total_estimated_amount']) ? (float) $erpRow['total_estimated_amount'] : 0.00;
        $requestedBy = isset($erpRow['requested_by_user_id']) ? (int) $erpRow['requested_by_user_id'] : 0;
        if ($requestedBy <= 0 && isset($erpRow['created_by_user_id'])) {
            $requestedBy = (int) $erpRow['created_by_user_id'];
        }
        if ($requestedBy <= 0) {
            $requestedBy = $userId;
        }

        if ($existing) {
            $currentStatus = isset($existing['status']) ? strtolower((string) $existing['status']) : '';
            $nextStatus = $this->resolveFinanceRequestStatusForPayrollSync($currentStatus, $mappedStatus);
            $bankStatus = $this->resolveFinanceRequestBankStatusForPayrollSync(
                isset($existing['bank_payment_status']) ? strtolower((string) $existing['bank_payment_status']) : '',
                $bankStatus
            );

            $update = array(
                'source_module' => 'hrms',
                'request_type' => 'payroll_payment',
                'request_scope' => 'external',
                'title' => $title,
                'description' => $description,
                'amount' => round($amount, 2),
                'payment_required' => 1,
                'bank_required' => 1,
                'priority' => $this->normalizePriority(isset($erpRow['priority']) ? $erpRow['priority'] : 'normal'),
                'status' => $nextStatus,
                'bank_payment_status' => $bankStatus,
                'reference_type' => 'erp_request',
                'reference_id' => (string) $erpRequestId,
                'requested_by' => $requestedBy,
                'due_date' => isset($erpRow['required_date']) && trim((string) $erpRow['required_date']) !== '' ? trim((string) $erpRow['required_date']) : null,
                'beneficiary_name' => 'HRMS Payroll Batch',
                'updated_at' => $now,
            );

            $this->db->table('finance_requests')
                ->where('company_id', $companyId)
                ->where('id', (int) $existing['id'])
                ->update($this->filterTableData('finance_requests', $update));

            return array('updated' => true, 'id' => (int) $existing['id']);
        }

        $insert = array(
            'company_id' => $companyId,
            'branch_id' => isset($erpRow['branch_id']) && $erpRow['branch_id'] !== '' ? (int) $erpRow['branch_id'] : null,
            'request_code' => $erpRequestNo,
            'source_module' => 'hrms',
            'request_type' => 'payroll_payment',
            'request_scope' => 'external',
            'title' => $title,
            'description' => $description,
            'amount' => round($amount, 2),
            'payment_required' => 1,
            'bank_required' => 1,
            'priority' => $this->normalizePriority(isset($erpRow['priority']) ? $erpRow['priority'] : 'normal'),
            'status' => $mappedStatus,
            'bank_payment_status' => $bankStatus,
            'reference_type' => 'erp_request',
            'reference_id' => (string) $erpRequestId,
            'requested_by' => $requestedBy,
            'assigned_to' => $userId > 0 ? $userId : 0,
            'decision_note' => 'Imported from ERP bridge request ' . $erpRequestNo . ' for Finance Requests visibility.',
            'due_date' => isset($erpRow['required_date']) && trim((string) $erpRow['required_date']) !== '' ? trim((string) $erpRow['required_date']) : null,
            'beneficiary_name' => 'HRMS Payroll Batch',
            'bank_account_ref' => 'Payroll bank details are available in ERP request items.',
            'created_at' => isset($erpRow['created_at']) && trim((string) $erpRow['created_at']) !== '' ? trim((string) $erpRow['created_at']) : $now,
            'updated_at' => $now,
        );

        $this->db->table('finance_requests')->insert($this->filterTableData('finance_requests', $insert));
        $financeRequestId = (int) $this->db->insertID();

        if ($financeRequestId > 0) {
            $this->insertNotification(array(
                'company_id' => $companyId,
                'request_id' => $financeRequestId,
                'target_user_id' => 0,
                'title' => $title,
                'message' => 'New payroll payment request from HRMS for ₹' . number_format($amount, 2) . '.',
                'source_module' => 'hrms',
                'created_at' => $now,
            ));
        }

        return array('inserted' => true, 'id' => $financeRequestId);
    }

    protected function findFinanceRequestForErpRequest($companyId, $erpRequestId, $erpRequestNo)
    {
        try {
            return $this->db->query(
                "SELECT *
                   FROM finance_requests
                  WHERE company_id = ?
                    AND (
                         request_code = ?
                      OR (reference_type = 'erp_request' AND reference_id = ?)
                      OR reference_id = ?
                    )
                  ORDER BY id DESC
                  LIMIT 1",
                array((int) $companyId, (string) $erpRequestNo, (string) $erpRequestId, (string) $erpRequestNo)
            )->getRowArray();
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function mapErpPayrollStatusToFinanceRequestStatus(array $erpRow)
    {
        $requestStatus = strtolower((string) (isset($erpRow['request_status']) ? $erpRow['request_status'] : ''));
        $approvalStatus = strtolower((string) (isset($erpRow['approval_status']) ? $erpRow['approval_status'] : ''));
        $fulfillmentStatus = strtolower((string) (isset($erpRow['fulfillment_status']) ? $erpRow['fulfillment_status'] : ''));
        $paymentStatus = strtolower((string) (isset($erpRow['payment_status']) ? $erpRow['payment_status'] : ''));

        if (in_array($paymentStatus, array('paid', 'completed'), true) || in_array($fulfillmentStatus, array('completed', 'closed'), true)) {
            return 'completed';
        }

        if (in_array($requestStatus, array('rejected', 'cancelled', 'deleted'), true) || $approvalStatus === 'rejected') {
            return 'rejected';
        }

        /*
         * Important payroll flow rule:
         * ERP approval_status = not_required only means HRMS/ERP approval is not needed.
         * It must NOT become Finance Requests status = approved, because that skips the
         * Finance review step that creates the voucher draft from the Requests page.
         */
        if ($approvalStatus === 'approved') {
            return 'approved';
        }

        if (in_array($requestStatus, array('processing', 'in_review', 'under_review'), true)) {
            return 'in_review';
        }

        return 'pending';
    }

    protected function resolveFinanceRequestStatusForPayrollSync($currentStatus, $mappedStatus)
    {
        $currentStatus = strtolower(trim((string) $currentStatus));
        $mappedStatus = strtolower(trim((string) $mappedStatus));

        if (in_array($mappedStatus, array('completed', 'rejected'), true)) {
            return $mappedStatus;
        }

        if (in_array($currentStatus, array('in_review', 'approved', 'completed', 'rejected'), true)) {
            return $currentStatus;
        }

        return $mappedStatus !== '' ? $mappedStatus : 'pending';
    }

    protected function resolveFinanceRequestBankStatusForPayrollSync($currentBankStatus, $mappedBankStatus)
    {
        $currentBankStatus = strtolower(trim((string) $currentBankStatus));
        $mappedBankStatus = strtolower(trim((string) $mappedBankStatus));

        if (in_array($mappedBankStatus, array('paid', 'completed', 'failed', 'rejected', 'cancelled'), true)) {
            return $mappedBankStatus;
        }

        if (in_array($currentBankStatus, array('ready', 'queued', 'sent_to_bank', 'processing', 'paid', 'failed', 'rejected'), true)) {
            return $currentBankStatus;
        }

        return $mappedBankStatus !== '' ? $mappedBankStatus : 'pending';
    }

    protected function mapErpPayrollPaymentStatusToBankStatus(array $erpRow)
    {
        $paymentStatus = strtolower((string) (isset($erpRow['payment_status']) ? $erpRow['payment_status'] : 'pending'));

        if (in_array($paymentStatus, array('paid', 'processing', 'failed', 'rejected', 'cancelled'), true)) {
            return $paymentStatus;
        }

        if (in_array($paymentStatus, array('queued', 'ready', 'sent_to_bank'), true)) {
            return $paymentStatus;
        }

        return 'pending';
    }

    protected function filterTableData($table, array $data)
    {
        try {
            $fields = $this->db->getFieldNames($table);
        } catch (\Throwable $e) {
            return $data;
        }

        $clean = array();
        foreach ($data as $key => $value) {
            if (in_array($key, $fields, true)) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    protected function getErpDb()
    {
        if ($this->erpDb) {
            return $this->erpDb;
        }

        try {
            if (class_exists('\\Config\\ERP_Database')) {
                $this->erpDb = \Config\ERP_Database::ci();
                return $this->erpDb;
            }
        } catch (\Throwable $e) {
            // Try configured CI database groups below.
        }

        foreach (array('erp', 'erp_db', 'default') as $group) {
            try {
                $candidate = \Config\Database::connect($group);
                if ($candidate && $candidate->tableExists('erp_requests')) {
                    $this->erpDb = $candidate;
                    return $this->erpDb;
                }
            } catch (\Throwable $e) {
                // Continue trying the next group.
            }
        }

        return null;
    }

    public function createRequest($companyId, $userId, $data)
    {
        $this->assertRequestTables();

        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $now = date('Y-m-d H:i:s');

        $sourceModule = $this->cleanText(isset($data['source_module']) ? $data['source_module'] : 'finance', 80);
        $requestType = $this->cleanText(isset($data['request_type']) ? $data['request_type'] : 'general', 80);
        $requestScope = isset($data['request_scope']) && $data['request_scope'] === 'external' ? 'external' : 'internal';
        $title = $this->cleanText(isset($data['title']) ? $data['title'] : '', 180);
        $description = isset($data['description']) ? trim((string) $data['description']) : '';
        $amount = isset($data['amount']) ? (float) $data['amount'] : 0;
        $priority = $this->normalizePriority(isset($data['priority']) ? $data['priority'] : 'normal');
        $status = $this->normalizeStatus(isset($data['status']) ? $data['status'] : 'pending');
        $referenceType = $this->cleanText(isset($data['reference_type']) ? $data['reference_type'] : '', 80);
        $referenceId = $this->cleanText(isset($data['reference_id']) ? $data['reference_id'] : '', 80);
        $assignedTo = isset($data['assigned_to']) && $data['assigned_to'] !== '' ? (int) $data['assigned_to'] : 0;

        // Type drives payment vs approval so standalone Finance forms stay consistent.
        $isPaymentType = $this->isPaymentRequestType($requestType);
        if ($isPaymentType) {
            $requestScope = 'external';
            $paymentRequired = 1;
            $bankRequired = 1;
        } else {
            $requestScope = 'internal';
            $paymentRequired = 0;
            $bankRequired = 0;
        }

        if (isset($data['payment_required'])) {
            $paymentRequired = $this->toBool($data['payment_required']) ? 1 : 0;
        }
        if (isset($data['bank_required'])) {
            $bankRequired = $this->toBool($data['bank_required']) ? 1 : 0;
        }
        // Keep scope aligned with final bank flag for existing tab filters.
        if ($bankRequired === 1 || $paymentRequired === 1) {
            $requestScope = 'external';
        }

        if ($sourceModule === '') {
            $sourceModule = 'finance';
        }

        if ($requestType === '') {
            $requestType = 'general';
        }

        if ($title === '') {
            throw new \RuntimeException('Request title is required.');
        }

        $requestCode = $this->generateRequestCode($companyId);
        $bankStatus = $bankRequired ? 'pending' : 'not_required';

        $insert = array(
            'company_id' => $companyId,
            'branch_id' => isset($data['branch_id']) && $data['branch_id'] !== '' ? (int) $data['branch_id'] : null,
            'request_code' => $requestCode,
            'source_module' => $sourceModule,
            'request_type' => $requestType,
            'request_scope' => $requestScope,
            'title' => $title,
            'description' => $description,
            'amount' => round($amount, 2),
            'payment_required' => $paymentRequired,
            'bank_required' => $bankRequired,
            'priority' => $priority,
            'status' => $status,
            'bank_payment_status' => $bankStatus,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'requested_by' => $userId,
            'assigned_to' => $assignedTo,
            'decision_note' => isset($data['decision_note']) ? trim((string) $data['decision_note']) : null,
            'due_date' => isset($data['due_date']) && trim((string) $data['due_date']) !== '' ? trim((string) $data['due_date']) : null,
            'beneficiary_name' => isset($data['beneficiary_name']) ? $this->cleanText($data['beneficiary_name'], 160) : null,
            'bank_account_ref' => isset($data['bank_account_ref']) ? $this->cleanText($data['bank_account_ref'], 120) : null,
            'created_at' => $now,
            'updated_at' => $now
        );

        $this->db->transStart();

        $this->db->table('finance_requests')->insert($insert);
        $requestId = (int) $this->db->insertID();

        $this->insertNotification(array(
            'company_id' => $companyId,
            'request_id' => $requestId,
            'target_user_id' => $assignedTo > 0 ? $assignedTo : 0,
            'title' => $title,
            'message' => $this->notificationMessage($sourceModule, $requestType, $amount),
            'source_module' => $sourceModule,
            'created_at' => $now
        ));

        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            throw new \RuntimeException('Unable to create finance request.');
        }

        return $this->getRequest($companyId, $requestId);
    }

    public function fixProcurementFinanceApprovalScope($companyId)
    {
        return $this->fixErpImportedRequestScopes($companyId);
    }

    public function fixErpImportedRequestScopes($companyId)
    {
        $this->assertRequestTables();

        $companyId = (int) $companyId;
        if ($companyId <= 0) {
            return 0;
        }

        // Approve-only types must never sit in external/bank queues.
        $this->db->query(
            "UPDATE finance_requests
                SET request_scope = 'internal',
                    payment_required = 0,
                    bank_required = 0,
                    bank_payment_status = 'not_required',
                    updated_at = ?
              WHERE company_id = ?
                AND (
                    request_type = 'procurement_finance_approval'
                    OR request_type LIKE '%finance_approval%'
                    OR request_type LIKE '%purchase_approval%'
                )
                AND (
                    request_scope = 'external'
                    OR payment_required = 1
                    OR bank_required = 1
                    OR IFNULL(bank_payment_status, '') NOT IN ('not_required', '')
                )",
            array(date('Y-m-d H:i:s'), $companyId)
        );

        return (int) $this->db->affectedRows();
    }

    public function updateStatus($companyId, $userId, $id, $status, $note)
    {
        $this->assertRequestTables();

        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $id = (int) $id;
        $status = $this->normalizeStatus($status);
        $note = trim((string) $note);
        $now = date('Y-m-d H:i:s');

        $request = $this->getRequest($companyId, $id);

        if (!$request) {
            throw new \RuntimeException('Request not found.');
        }

        $requestType = strtolower(trim((string) ($request['request_type'] ?? '')));
        $isApproveOnly = (
            $requestType === 'procurement_finance_approval'
            || strpos($requestType, 'finance_approval') !== false
            || strpos($requestType, 'purchase_approval') !== false
        );

        $update = array(
            'status' => $status,
            'decision_note' => $note,
            'assigned_to' => $userId,
            'updated_at' => $now
        );

        if ($isApproveOnly) {
            $update['request_scope'] = 'internal';
            $update['payment_required'] = 0;
            $update['bank_required'] = 0;
            $update['bank_payment_status'] = 'not_required';
        } elseif (isset($request['request_scope']) && $request['request_scope'] === 'external' && $status === 'completed') {
            $update['bank_payment_status'] = 'sent_to_bank';
        }

        $this->db->transStart();

        $this->db->table('finance_requests')
            ->where('company_id', $companyId)
            ->where('id', $id)
            ->update($update);

        $this->insertNotification(array(
            'company_id' => $companyId,
            'request_id' => $id,
            'target_user_id' => isset($request['requested_by']) ? (int) $request['requested_by'] : 0,
            'title' => 'Request ' . str_replace('_', ' ', $status),
            'message' => isset($request['request_code']) ? $request['request_code'] . ' status changed to ' . str_replace('_', ' ', $status) : 'Request status updated',
            'source_module' => 'finance',
            'created_at' => $now
        ));

        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            throw new \RuntimeException('Unable to update request status.');
        }

        return $this->getRequest($companyId, $id);
    }

    public function dismissNotification($companyId, $userId, $notificationId)
    {
        $this->assertNotificationTable();

        $this->db->table('finance_notifications')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $notificationId)
            ->groupStart()
                ->where('target_user_id', 0)
                ->orWhere('target_user_id', (int) $userId)
                ->orWhere('target_user_id', null)
            ->groupEnd()
            ->update(array(
                'is_dismissed' => 1,
                'dismissed_at' => date('Y-m-d H:i:s')
            ));

        return true;
    }

    protected function getRequest($companyId, $id)
    {
        $this->assertRequestTables();

        $row = $this->db->table('finance_requests')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $id)
            ->get()
            ->getRowArray();

        if (!$row) {
            return null;
        }

        $rows = $this->attachLinkedFinanceRequestPaymentStatus((int) $companyId, $this->attachLinkedFinanceRequestVouchers((int) $companyId, array($row)));
        return isset($rows[0]) ? $rows[0] : $row;
    }

    protected function attachLinkedFinanceRequestVouchers($companyId, array $rows)
    {
        if (empty($rows)) {
            return $rows;
        }

        try {
            if (!$this->db->tableExists('finance_vouchers')) {
                return $rows;
            }
            if (!$this->db->fieldExists('source_type', 'finance_vouchers') || !$this->db->fieldExists('source_id', 'finance_vouchers')) {
                return $rows;
            }
        } catch (\Throwable $e) {
            return $rows;
        }

        $ids = array();
        foreach ($rows as $row) {
            $id = isset($row['id']) ? (int) $row['id'] : 0;
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        $ids = array_values(array_unique($ids));
        if (empty($ids)) {
            return $rows;
        }

        try {
            $builder = $this->db->table('finance_vouchers')
                ->select('id, voucher_no, voucher_type, status, source_id, created_at')
                ->where('company_id', (int) $companyId)
                ->where('source_type', 'finance_request')
                ->whereIn('source_id', $ids)
                ->where('status !=', 'cancelled')
                ->orderBy('id', 'DESC');

            if ($this->db->fieldExists('deleted_at', 'finance_vouchers')) {
                $builder->where('deleted_at', null);
            }

            $voucherRows = $builder->get()->getResultArray();
            $bySourceId = array();
            foreach ($voucherRows as $voucher) {
                $sourceId = isset($voucher['source_id']) ? (int) $voucher['source_id'] : 0;
                if ($sourceId > 0 && !isset($bySourceId[$sourceId])) {
                    $bySourceId[$sourceId] = $voucher;
                }
            }

            foreach ($rows as $index => $row) {
                $rowId = isset($row['id']) ? (int) $row['id'] : 0;
                if ($rowId > 0 && isset($bySourceId[$rowId])) {
                    $voucher = $bySourceId[$rowId];
                    $rows[$index]['voucher_id'] = (int) ($voucher['id'] ?? 0);
                    $rows[$index]['voucher_no'] = (string) ($voucher['voucher_no'] ?? '');
                    $rows[$index]['voucher_type'] = (string) ($voucher['voucher_type'] ?? '');
                    $rows[$index]['voucher_status'] = (string) ($voucher['status'] ?? '');
                    $rows[$index]['voucher_created_at'] = (string) ($voucher['created_at'] ?? '');
                }
            }
        } catch (\Throwable $e) {
            return $rows;
        }

        return $rows;
    }


    /**
     * Attach latest bank payment + receipt details to Finance Request rows.
     * This makes the Requests page show: Payment Paid, UTR, Receipt No and Payment Voucher.
     */
    protected function attachLinkedFinanceRequestPaymentStatus($companyId, array $rows)
    {
        if (empty($rows)) {
            return $rows;
        }

        try {
            if (!$this->db->tableExists('finance_bank_payment_requests')) {
                return $rows;
            }
        } catch (\Throwable $e) {
            return $rows;
        }

        $ids = array();
        $codes = array();
        foreach ($rows as $row) {
            $id = isset($row['id']) ? (int) $row['id'] : 0;
            if ($id > 0) { $ids[] = $id; }
            $code = isset($row['request_code']) ? trim((string) $row['request_code']) : '';
            if ($code !== '') { $codes[] = $code; }
        }
        $ids = array_values(array_unique($ids));
        $codes = array_values(array_unique($codes));

        if (empty($ids) && empty($codes)) {
            return $rows;
        }

        try {
            $fields = $this->db->getFieldNames('finance_bank_payment_requests');
            $builder = $this->db->table('finance_bank_payment_requests')->where('company_id', (int) $companyId);

            $builder->groupStart();
            $hasCondition = false;
            if (!empty($ids) && in_array('finance_request_id', $fields, true)) {
                $builder->whereIn('finance_request_id', $ids);
                $hasCondition = true;
            }
            if (!empty($codes) && in_array('source_ref_no', $fields, true)) {
                if ($hasCondition) { $builder->orWhereIn('source_ref_no', $codes); }
                else { $builder->whereIn('source_ref_no', $codes); }
                $hasCondition = true;
            }
            $builder->groupEnd();

            if (!$hasCondition) {
                return $rows;
            }

            $paymentRows = $builder->orderBy('id', 'DESC')->get()->getResultArray();
            if (empty($paymentRows)) {
                return $rows;
            }

            $byId = array();
            $byCode = array();
            foreach ($paymentRows as $payment) {
                $requestId = isset($payment['finance_request_id']) ? (int) $payment['finance_request_id'] : 0;
                if ($requestId > 0 && !isset($byId[$requestId])) {
                    $byId[$requestId] = $payment;
                }
                $sourceRef = isset($payment['source_ref_no']) ? trim((string) $payment['source_ref_no']) : '';
                if ($sourceRef !== '' && !isset($byCode[$sourceRef])) {
                    $byCode[$sourceRef] = $payment;
                }
            }

            $receiptsByPaymentId = array();
            if ($this->db->tableExists('finance_payment_receipts')) {
                $paymentIds = array();
                foreach ($paymentRows as $payment) {
                    if (!empty($payment['id'])) { $paymentIds[] = (int) $payment['id']; }
                }
                $paymentIds = array_values(array_unique($paymentIds));
                if (!empty($paymentIds)) {
                    $receiptRows = $this->db->table('finance_payment_receipts')
                        ->where('company_id', (int) $companyId)
                        ->whereIn('payment_request_id', $paymentIds)
                        ->orderBy('id', 'DESC')
                        ->get()
                        ->getResultArray();
                    foreach ($receiptRows as $receipt) {
                        $pid = isset($receipt['payment_request_id']) ? (int) $receipt['payment_request_id'] : 0;
                        if ($pid > 0 && !isset($receiptsByPaymentId[$pid])) {
                            $receiptsByPaymentId[$pid] = $receipt;
                        }
                    }
                }
            }

            foreach ($rows as $index => $row) {
                $requestId = isset($row['id']) ? (int) $row['id'] : 0;
                $requestCode = isset($row['request_code']) ? trim((string) $row['request_code']) : '';
                $payment = null;
                if ($requestId > 0 && isset($byId[$requestId])) { $payment = $byId[$requestId]; }
                elseif ($requestCode !== '' && isset($byCode[$requestCode])) { $payment = $byCode[$requestCode]; }

                if (!$payment) { continue; }

                $receipt = !empty($payment['id']) && isset($receiptsByPaymentId[(int)$payment['id']]) ? $receiptsByPaymentId[(int)$payment['id']] : array();
                $rows[$index]['bank_payment_id'] = (int)($payment['id'] ?? 0);
                $rows[$index]['bank_payment_request_no'] = (string)($payment['payment_request_no'] ?? '');
                $rows[$index]['bank_payment_status'] = (string)($payment['status'] ?? ($row['bank_payment_status'] ?? ''));
                $rows[$index]['bank_reference_no'] = (string)($payment['bank_reference_no'] ?? '');
                $rows[$index]['utr_no'] = (string)($payment['utr_no'] ?? '');
                $rows[$index]['paid_amount'] = isset($payment['amount']) ? (float)$payment['amount'] : (float)($row['paid_amount'] ?? 0);
                $rows[$index]['paid_at'] = (string)($payment['paid_at'] ?? '');
                $rows[$index]['payment_voucher_id'] = !empty($payment['payment_voucher_id']) ? (int)$payment['payment_voucher_id'] : (!empty($payment['voucher_id']) ? (int)$payment['voucher_id'] : 0);
                $rows[$index]['payment_voucher_no'] = (string)($payment['payment_voucher_no'] ?? $payment['voucher_no'] ?? '');
                $rows[$index]['payment_receipt_no'] = (string)($receipt['receipt_no'] ?? $payment['receipt_no'] ?? '');
                $rows[$index]['receipt_no'] = $rows[$index]['payment_receipt_no'];
                if (strtolower((string)($payment['status'] ?? '')) === 'paid') {
                    $rows[$index]['payment_status'] = 'paid';
                }
            }
        } catch (\Throwable $e) {
            return $rows;
        }

        return $rows;
    }

    protected function insertNotification($data)
    {
        if (!$this->db->tableExists('finance_notifications')) {
            return false;
        }

        $this->db->table('finance_notifications')->insert(array(
            'company_id' => isset($data['company_id']) ? (int) $data['company_id'] : 1,
            'request_id' => isset($data['request_id']) ? (int) $data['request_id'] : 0,
            'target_user_id' => isset($data['target_user_id']) ? (int) $data['target_user_id'] : 0,
            'title' => isset($data['title']) ? $this->cleanText($data['title'], 180) : 'Finance request',
            'message' => isset($data['message']) ? trim((string) $data['message']) : '',
            'source_module' => isset($data['source_module']) ? $this->cleanText($data['source_module'], 80) : 'finance',
            'is_read' => 0,
            'is_dismissed' => 0,
            'created_at' => isset($data['created_at']) ? $data['created_at'] : date('Y-m-d H:i:s')
        ));

        return true;
    }

    protected function generateRequestCode($companyId)
    {
        $prefix = 'FIN-REQ-' . date('Ymd') . '-';

        $count = $this->db->table('finance_requests')
            ->where('company_id', (int) $companyId)
            ->like('request_code', $prefix, 'after')
            ->countAllResults();

        return $prefix . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
    }

    protected function notificationMessage($sourceModule, $requestType, $amount)
    {
        $message = 'New ' . str_replace('_', ' ', $requestType) . ' request from ' . ucfirst(str_replace('_', ' ', $sourceModule));

        if ((float) $amount > 0) {
            $message .= ' for ₹' . number_format((float) $amount, 2);
        }

        return $message;
    }

    protected function normalizeStatus($status)
    {
        $status = strtolower(trim((string) $status));
        $status = str_replace('-', '_', $status);

        if (!in_array($status, array('pending', 'in_review', 'approved', 'rejected', 'completed'), true)) {
            return 'pending';
        }

        return $status;
    }

    protected function normalizePriority($priority)
    {
        $priority = strtolower(trim((string) $priority));

        if (!in_array($priority, array('low', 'normal', 'high', 'urgent'), true)) {
            return 'normal';
        }

        return $priority;
    }

    protected function cleanText($value, $maxLength)
    {
        $value = trim((string) $value);

        if ($maxLength > 0 && strlen($value) > $maxLength) {
            $value = substr($value, 0, $maxLength);
        }

        return $value;
    }

    protected function isPaymentRequestType($requestType)
    {
        $type = strtolower(trim((string) $requestType));
        $paymentTypes = array(
            'bank_payment',
            'vendor_payment',
            'payroll_payment',
            'tax_payment',
            'customer_refund',
            'asset_purchase_payment',
            'employee_reimbursement',
            'loan_emi_payment',
            'fund_transfer',
        );

        return in_array($type, $paymentTypes, true);
    }

    protected function toBool($value)
    {
        return $value === true || $value === 1 || $value === '1' || $value === 'true' || $value === 'on' || $value === 'yes';
    }

    protected function assertRequestTables()
    {
        if (!$this->db->tableExists('finance_requests') || !$this->db->tableExists('finance_notifications')) {
            throw new \RuntimeException('Finance request tables are missing in finance_db. Please run the Finance Requests SQL first.');
        }
    }

    protected function assertNotificationTable()
    {
        if (!$this->db->tableExists('finance_notifications')) {
            throw new \RuntimeException('Finance notifications table is missing in finance_db.');
        }
    }
}
