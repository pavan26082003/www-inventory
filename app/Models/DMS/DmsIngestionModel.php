<?php

namespace App\Models\Dms;

/**
 * DMS Step 10 ingestion foundation model.
 * Handles email/scanner/API/mobile intake channels without depending on external providers yet.
 * PHP 7.4.33 compatible.
 */
class DmsIngestionModel extends DmsBaseModel
{
    /**
     * @return array
     */
    public function getBootstrap()
    {
        return array(
            'stats' => $this->getStats(),
            'channels' => $this->getChannels(),
            'recent_batches' => $this->getRecentBatches(8),
            'recent_items' => $this->getRecentItems(12),
            'allowed_source_types' => array('email', 'scanner', 'api', 'mobile', 'erp'),
            'api_endpoint' => 'dms/ingestion/api/document',
            'note' => 'Email and scanner channels are foundation-mode queues. API intake can register metadata, multipart files, or base64 files into DMS.',
        );
    }

    /**
     * @return array
     */
    public function getStats()
    {
        $stats = array(
            'channels_enabled' => 0,
            'batches_today' => 0,
            'pending_review' => 0,
            'documents_created' => 0,
            'failed_items' => 0,
        );

        try {
            if ($this->tableExists('dms_intake_channels')) {
                $stats['channels_enabled'] = (int) $this->dmsDb()->table('dms_intake_channels')->where('is_enabled', 1)->where('status', 'active')->countAllResults();
            }
            if ($this->tableExists('dms_ingestion_batches')) {
                $stats['batches_today'] = (int) $this->dmsDb()->table('dms_ingestion_batches')->where('created_at >=', date('Y-m-d 00:00:00'))->countAllResults();
            }
            if ($this->tableExists('dms_ingestion_items')) {
                $stats['pending_review'] = (int) $this->dmsDb()->table('dms_ingestion_items')->whereIn('item_status', array('queued', 'pending_review', 'needs_mapping'))->countAllResults();
                $stats['documents_created'] = (int) $this->dmsDb()->table('dms_ingestion_items')->where('item_status', 'document_created')->countAllResults();
                $stats['failed_items'] = (int) $this->dmsDb()->table('dms_ingestion_items')->where('item_status', 'failed')->countAllResults();
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS ingestion stats failed: ' . $e->getMessage());
        }

        return $stats;
    }

    /**
     * @return array
     */
    public function getChannels()
    {
        if ($this->tableExists('dms_intake_channels')) {
            try {
                $rows = $this->dmsDb()->table('dms_intake_channels')
                    ->orderBy('is_enabled', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();
                if (!empty($rows)) {
                    foreach ($rows as &$row) {
                        $row['settings'] = $this->decodeJson((string) ($row['settings_json'] ?? ''));
                    }
                    unset($row);
                    return $rows;
                }
            } catch (\Throwable $e) {
                log_message('error', 'DMS ingestion channels failed: ' . $e->getMessage());
            }
        }

        return array(
            array('channel_key' => 'email_inbox', 'channel_name' => 'Email Inbox Intake', 'channel_type' => 'email', 'source_type' => 'email', 'is_enabled' => 1, 'status' => 'active', 'requires_review' => 1, 'auto_create_document' => 0),
            array('channel_key' => 'scanner_folder', 'channel_name' => 'Scanner Folder Intake', 'channel_type' => 'scanner', 'source_type' => 'scanner', 'is_enabled' => 1, 'status' => 'active', 'requires_review' => 1, 'auto_create_document' => 0),
            array('channel_key' => 'api_upload', 'channel_name' => 'Secure API Upload Intake', 'channel_type' => 'api', 'source_type' => 'api', 'is_enabled' => 1, 'status' => 'active', 'requires_review' => 0, 'auto_create_document' => 1),
            array('channel_key' => 'mobile_upload', 'channel_name' => 'Mobile Capture Intake', 'channel_type' => 'mobile', 'source_type' => 'mobile', 'is_enabled' => 1, 'status' => 'active', 'requires_review' => 0, 'auto_create_document' => 1),
        );
    }

    /**
     * @param int $limit
     * @return array
     */
    public function getRecentBatches($limit = 10)
    {
        if (!$this->tableExists('dms_ingestion_batches')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_ingestion_batches')
                ->orderBy('id', 'DESC')
                ->limit((int) $limit)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS recent ingestion batches failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param int $limit
     * @return array
     */
    public function getRecentItems($limit = 10)
    {
        if (!$this->tableExists('dms_ingestion_items')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_ingestion_items')
                ->orderBy('id', 'DESC')
                ->limit((int) $limit)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS recent ingestion items failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Foundation runner for email/scanner/mobile/api channels.
     * Email creates simulated mailbox items; scanner can queue files from configured folder when present.
     *
     * @param string $channelKey
     * @return array
     */
    public function runChannel($channelKey)
    {
        $channelKey = trim((string) $channelKey);
        if ($channelKey === '') {
            return array('success' => false, 'message' => 'Channel key is required.');
        }

        $channel = $this->findChannel($channelKey);
        if (empty($channel)) {
            return array('success' => false, 'message' => 'Intake channel not found. Import Step 10 SQL first.', 'status' => 404);
        }
        if ((int) ($channel['is_enabled'] ?? 0) !== 1 || (string) ($channel['status'] ?? '') !== 'active') {
            return array('success' => false, 'message' => 'Intake channel is disabled.');
        }

        $batch = $this->createBatch($channel, array(
            'notes' => 'Manual foundation run from DMS UI.',
            'source_reference' => 'manual-run-' . date('YmdHis'),
        ));
        if (empty($batch['success'])) {
            return $batch;
        }

        $items = array();
        $channelType = (string) ($channel['channel_type'] ?? $channelKey);
        if ($channelType === 'scanner') {
            $items = $this->queueScannerFolderItems($channel, (int) $batch['batch_id']);
        }
        if (empty($items)) {
            $this->refreshBatchCounts((int) $batch['batch_id']);
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'not_configured',
                'message' => 'No real intake items were found. Mock ingestion queue items are disabled.',
                'batch_id' => (int) $batch['batch_id'],
                'batch_no' => (string) $batch['batch_no'],
                'queued_items' => 0,
            );
        }

        $this->refreshBatchCounts((int) $batch['batch_id']);
        $this->updateChannelRunStatus($channelKey, true, '');
        $this->writeIngestionEvent(array(
            'batch_id' => (int) $batch['batch_id'],
            'channel_key' => $channelKey,
            'event_type' => 'intake_channel_run',
            'event_description' => 'Intake channel run completed with ' . count($items) . ' queued item(s).',
        ));

        return array(
            'success' => true,
            'message' => 'Intake channel run completed.',
            'batch_id' => (int) $batch['batch_id'],
            'batch_no' => (string) $batch['batch_no'],
            'queued_items' => count($items),
            'items' => $items,
        );
    }

    /**
     * @param array $payload
     * @param object|null $file
     * @return array
     */
    public function ingestApiDocument(array $payload, $file = null)
    {
        $channelKey = trim((string) ($payload['channel_key'] ?? 'api_upload'));
        $channel = $this->findChannel($channelKey);
        if (empty($channel)) {
            return array('success' => false, 'message' => 'API intake channel is not configured. Import Step 10 SQL first.', 'status' => 503);
        }

        if (!$this->validateApiToken($payload, $channelKey)) {
            return array('success' => false, 'message' => 'Invalid or missing ingestion token.', 'status' => 401);
        }

        $title = trim((string) ($payload['title'] ?? $payload['document_title'] ?? ''));
        $fileName = trim((string) ($payload['file_name'] ?? $payload['original_file_name'] ?? ''));
        if ($title === '' && $fileName !== '') {
            $title = preg_replace('/\.[^.]+$/', '', $fileName);
        }
        if ($title === '') {
            return array('success' => false, 'message' => 'Document title or file name is required.');
        }
        if ($fileName === '') {
            $fileName = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $title) . '.pdf';
        }

        $batch = $this->createBatch($channel, array(
            'received_from' => (string) ($payload['source_system'] ?? $payload['module_name'] ?? 'api'),
            'source_reference' => (string) ($payload['source_reference'] ?? $payload['external_reference'] ?? ''),
            'notes' => 'API document intake.',
            'request_payload_json' => json_encode($this->redactLargePayload($payload)),
        ));
        if (empty($batch['success'])) {
            return $batch;
        }

        $preparedFile = $this->prepareApiFilePayload($payload, $file, $fileName, $channelKey);
        if (empty($preparedFile['success'])) {
            return $preparedFile;
        }

        $itemData = array(
            'batch_id' => (int) $batch['batch_id'],
            'channel_key' => $channelKey,
            'channel_type' => (string) ($channel['channel_type'] ?? 'api'),
            'source_type' => (string) ($channel['source_type'] ?? 'api'),
            'item_status' => 'processing',
            'source_reference' => (string) ($payload['source_reference'] ?? $payload['external_reference'] ?? ''),
            'source_message_id' => (string) ($payload['message_id'] ?? ''),
            'source_sender' => (string) ($payload['source_sender'] ?? $payload['source_system'] ?? ''),
            'source_subject' => (string) ($payload['source_subject'] ?? ''),
            'original_file_name' => (string) ($preparedFile['original_file_name'] ?? $fileName),
            'safe_file_name' => (string) ($preparedFile['safe_file_name'] ?? ''),
            'file_path' => (string) ($preparedFile['file_path'] ?? ''),
            'file_size' => (int) ($preparedFile['file_size'] ?? 0),
            'mime_type' => (string) ($preparedFile['mime_type'] ?? ''),
            'file_hash' => (string) ($preparedFile['file_hash'] ?? ''),
            'module_name' => (string) ($payload['module_name'] ?? $channel['default_module_name'] ?? 'Admin'),
            'record_type' => (string) ($payload['record_type'] ?? $payload['related_record_type'] ?? $channel['default_record_type'] ?? 'API Intake'),
            'record_no' => (string) ($payload['record_no'] ?? $payload['related_record_no'] ?? $payload['linked_record_id'] ?? ''),
            'document_title' => $title,
            'document_type' => (string) ($payload['document_type'] ?? $channel['default_document_type'] ?? 'General'),
            'confidence_score' => 85.00,
            'extracted_payload_json' => json_encode($this->redactLargePayload($payload)),
            'created_at' => $this->nowDateTime(),
            'updated_at' => $this->nowDateTime(),
        );

        $itemId = $this->insertIngestionItem($itemData);
        if ($itemId <= 0) {
            return array('success' => false, 'message' => 'Unable to create ingestion item.');
        }

        $docData = array_merge($payload, array(
            'title' => $title,
            'document_title' => $title,
            'file_name' => $fileName,
            'module_name' => (string) ($itemData['module_name'] ?? 'Admin'),
            'related_record_type' => (string) ($itemData['record_type'] ?? 'API Intake'),
            'related_record_no' => (string) ($itemData['record_no'] ?? ''),
            'linked_record_id' => (string) ($itemData['record_no'] ?? ''),
            'document_type' => (string) ($itemData['document_type'] ?? 'General'),
            'document_scope' => (string) ($payload['document_scope'] ?? $channel['default_document_scope'] ?? 'erp_record'),
            'source_type' => (string) ($channel['source_type'] ?? 'api'),
            'security_level' => (string) ($payload['security_level'] ?? $channel['default_security_level'] ?? 'internal'),
            'confidentiality' => (string) ($payload['confidentiality'] ?? 'Internal'),
            'request_ocr' => !empty($payload['request_ocr']) || !empty($channel['auto_queue_ocr']) ? '1' : '0',
            'send_approval' => !empty($payload['send_approval']) || !empty($channel['auto_start_workflow']) ? '1' : '0',
            'intake_channel' => $channelKey,
            'intake_batch_id' => (int) $batch['batch_id'],
            'intake_item_id' => $itemId,
            'intake_source_reference' => (string) ($itemData['source_reference'] ?? ''),
            'intake_received_at' => $this->nowDateTime(),
            'ingestion_status' => 'document_created',
        ));

        if (!empty($preparedFile['file_object'])) {
            $docData['file'] = $preparedFile['file_object'];
        } else {
            $docData = array_merge($docData, $preparedFile);
        }

        $upload = new UploadDocumentsModel();
        $result = $upload->saveUploadedDocument($docData);
        if (empty($result['success'])) {
            $this->markItemFailed($itemId, (string) ($result['message'] ?? 'Document registration failed.'));
            $this->refreshBatchCounts((int) $batch['batch_id']);
            return $result;
        }

        $documentId = (int) ($result['document_id'] ?? 0);
        $this->dmsDb()->table('dms_ingestion_items')->where('id', $itemId)->update($this->filterExistingColumns('dms_ingestion_items', array(
            'item_status' => 'document_created',
            'document_id' => $documentId,
            'reviewed_by' => $this->currentUserId(),
            'reviewed_by_name' => $this->currentUserName(),
            'reviewed_at' => $this->nowDateTime(),
            'updated_at' => $this->nowDateTime(),
        )));

        $this->writeIngestionEvent(array(
            'batch_id' => (int) $batch['batch_id'],
            'item_id' => $itemId,
            'document_id' => $documentId,
            'channel_key' => $channelKey,
            'event_type' => 'api_document_ingested',
            'event_description' => 'API document registered in DMS.',
            'event_payload_json' => json_encode(array('document_id' => $documentId, 'title' => $title)),
        ));
        $this->writeAuditLog(array(
            'document_id' => $documentId,
            'action' => 'document_ingested_api',
            'module_name' => (string) ($itemData['module_name'] ?? 'DMS'),
            'description' => 'Document ingested from API channel ' . $channelKey,
            'created_at' => $this->nowDateTime(),
        ));

        $this->refreshBatchCounts((int) $batch['batch_id']);

        return array(
            'success' => true,
            'message' => 'Document ingested successfully.',
            'document_id' => $documentId,
            'ingestion_item_id' => $itemId,
            'batch_id' => (int) $batch['batch_id'],
            'batch_no' => (string) $batch['batch_no'],
        );
    }

    /**
     * @param int $itemId
     * @return array
     */
    public function retryItem($itemId)
    {
        $itemId = (int) $itemId;
        if ($itemId <= 0 || !$this->tableExists('dms_ingestion_items')) {
            return array('success' => false, 'message' => 'Valid ingestion item is required.');
        }
        try {
            $this->dmsDb()->table('dms_ingestion_items')->where('id', $itemId)->update($this->filterExistingColumns('dms_ingestion_items', array(
                'item_status' => 'pending_review',
                'error_message' => null,
                'updated_at' => $this->nowDateTime(),
            )));
            $this->writeIngestionEvent(array('item_id' => $itemId, 'event_type' => 'ingestion_item_retry', 'event_description' => 'Ingestion item returned to review queue.'));
            return array('success' => true, 'message' => 'Item returned to review queue.', 'item_id' => $itemId);
        } catch (\Throwable $e) {
            log_message('error', 'DMS ingestion retry failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to retry ingestion item.');
        }
    }

    /**
     * @param string $channelKey
     * @return array
     */
    protected function findChannel($channelKey)
    {
        $channelKey = trim((string) $channelKey);
        if ($channelKey === '') {
            return array();
        }

        if ($this->tableExists('dms_intake_channels')) {
            try {
                $row = $this->dmsDb()->table('dms_intake_channels')->where('channel_key', $channelKey)->get()->getRowArray();
                if (!empty($row)) {
                    $row['settings'] = $this->decodeJson((string) ($row['settings_json'] ?? ''));
                    return $row;
                }
            } catch (\Throwable $e) {
                log_message('error', 'DMS find channel failed: ' . $e->getMessage());
            }
        }

        foreach ($this->getChannels() as $channel) {
            if ((string) ($channel['channel_key'] ?? '') === $channelKey) {
                return $channel;
            }
        }
        return array();
    }

    /**
     * @param array $channel
     * @param array $data
     * @return array
     */
    protected function createBatch(array $channel, array $data = array())
    {
        if (!$this->tableExists('dms_ingestion_batches')) {
            return array('success' => false, 'message' => 'Ingestion tables are missing. Import database/dms_email_scanner_api_ingestion_update.sql.', 'status' => 503);
        }
        try {
            $now = $this->nowDateTime();
            $batchNo = 'ING-' . date('Ymd-His') . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 5));
            $payload = $this->filterExistingColumns('dms_ingestion_batches', array(
                'batch_no' => $batchNo,
                'channel_key' => (string) ($channel['channel_key'] ?? 'api_upload'),
                'channel_type' => (string) ($channel['channel_type'] ?? 'api'),
                'source_type' => (string) ($channel['source_type'] ?? 'api'),
                'batch_status' => 'processing',
                'received_from' => (string) ($data['received_from'] ?? ''),
                'source_reference' => (string) ($data['source_reference'] ?? ''),
                'notes' => (string) ($data['notes'] ?? ''),
                'request_payload_json' => (string) ($data['request_payload_json'] ?? ''),
                'started_at' => $now,
                'created_by' => $this->currentUserId(),
                'created_by_name' => $this->currentUserName(),
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $this->dmsDb()->table('dms_ingestion_batches')->insert($payload);
            return array('success' => true, 'batch_id' => (int) $this->dmsDb()->insertID(), 'batch_no' => $batchNo);
        } catch (\Throwable $e) {
            log_message('error', 'DMS create ingestion batch failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to create ingestion batch.');
        }
    }

    /**
     * @param array $channel
     * @param int $batchId
     * @return array
     */
    protected function queueMockItems(array $channel, $batchId)
    {
        $channelKey = (string) ($channel['channel_key'] ?? 'email_inbox');
        $channelType = (string) ($channel['channel_type'] ?? 'email');
        $samples = array();
        if ($channelType === 'email') {
            $samples = array(
                array('subject' => 'Vendor invoice received', 'file' => 'vendor_invoice_' . date('Ym') . '.pdf', 'module' => 'Finance', 'record_type' => 'Vendor Invoice', 'doc_type' => 'Vendor Invoice'),
                array('subject' => 'Insurance renewal policy', 'file' => 'insurance_policy_renewal.pdf', 'module' => 'Company', 'record_type' => 'Insurance', 'doc_type' => 'Insurance Policy'),
            );
        } elseif ($channelType === 'scanner') {
            $samples = array(
                array('subject' => 'Scanned delivery challan', 'file' => 'scan_delivery_challan_' . date('Ymd') . '.pdf', 'module' => 'Inventory', 'record_type' => 'Delivery Challan', 'doc_type' => 'Delivery Challan'),
                array('subject' => 'Scanned employee ID proof', 'file' => 'scan_employee_id_proof.pdf', 'module' => 'HRMS', 'record_type' => 'Employee', 'doc_type' => 'ID Proof'),
            );
        } else {
            $samples = array(
                array('subject' => 'Mobile/API proof upload', 'file' => 'mobile_capture_' . date('Ymd') . '.jpg', 'module' => 'Admin', 'record_type' => 'API Intake', 'doc_type' => 'General'),
            );
        }

        $items = array();
        foreach ($samples as $sample) {
            $item = array(
                'batch_id' => $batchId,
                'channel_key' => $channelKey,
                'channel_type' => $channelType,
                'source_type' => (string) ($channel['source_type'] ?? $channelType),
                'item_status' => 'pending_review',
                'source_reference' => 'foundation-sample-' . strtolower(substr(md5($sample['file'] . microtime(true)), 0, 10)),
                'source_sender' => $channelType === 'email' ? 'documents@vendor.local' : 'scanner-device',
                'source_subject' => $sample['subject'],
                'original_file_name' => $sample['file'],
                'module_name' => $sample['module'],
                'record_type' => $sample['record_type'],
                'document_title' => preg_replace('/\.[^.]+$/', '', $sample['file']),
                'document_type' => $sample['doc_type'],
                'confidence_score' => 72.00,
                'extracted_payload_json' => json_encode(array('source' => 'foundation_sample', 'requires_review' => true)),
                'created_at' => $this->nowDateTime(),
                'updated_at' => $this->nowDateTime(),
            );
            $id = $this->insertIngestionItem($item);
            if ($id > 0) {
                $item['id'] = $id;
                $items[] = $item;
            }
        }
        return $items;
    }

    /**
     * @param array $channel
     * @param int $batchId
     * @return array
     */
    protected function queueScannerFolderItems(array $channel, $batchId)
    {
        $settings = is_array($channel['settings'] ?? null) ? $channel['settings'] : $this->decodeJson((string) ($channel['settings_json'] ?? ''));
        $folderPath = trim((string) ($settings['folder_path'] ?? ''));
        if ($folderPath === '' || !is_dir($folderPath)) {
            return array();
        }

        $allowed = isset($settings['allowed_extensions']) && is_array($settings['allowed_extensions']) ? $settings['allowed_extensions'] : array('pdf', 'png', 'jpg', 'jpeg');
        $items = array();
        $files = @scandir($folderPath);
        if (!is_array($files)) {
            return array();
        }

        foreach ($files as $fileName) {
            if ($fileName === '.' || $fileName === '..') {
                continue;
            }
            $abs = rtrim($folderPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $fileName;
            if (!is_file($abs)) {
                continue;
            }
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                continue;
            }
            $item = array(
                'batch_id' => $batchId,
                'channel_key' => (string) ($channel['channel_key'] ?? 'scanner_folder'),
                'channel_type' => 'scanner',
                'source_type' => 'scanner',
                'item_status' => 'pending_review',
                'source_reference' => $abs,
                'source_sender' => 'scanner-folder',
                'source_subject' => 'Scanned file queued for review',
                'original_file_name' => $fileName,
                'file_size' => filesize($abs),
                'mime_type' => function_exists('mime_content_type') ? (string) @mime_content_type($abs) : '',
                'file_hash' => hash_file('sha256', $abs),
                'module_name' => (string) ($channel['default_module_name'] ?? 'Admin'),
                'record_type' => (string) ($channel['default_record_type'] ?? 'Scanner Intake'),
                'document_title' => preg_replace('/\.[^.]+$/', '', $fileName),
                'document_type' => (string) ($channel['default_document_type'] ?? 'Scanned Document'),
                'confidence_score' => 80.00,
                'extracted_payload_json' => json_encode(array('source' => 'scanner_folder', 'path' => $abs)),
                'created_at' => $this->nowDateTime(),
                'updated_at' => $this->nowDateTime(),
            );
            $id = $this->insertIngestionItem($item);
            if ($id > 0) {
                $item['id'] = $id;
                $items[] = $item;
            }
            if (count($items) >= 25) {
                break;
            }
        }
        return $items;
    }

    /**
     * @param array $item
     * @return int
     */
    protected function insertIngestionItem(array $item)
    {
        if (!$this->tableExists('dms_ingestion_items')) {
            return 0;
        }
        try {
            $this->dmsDb()->table('dms_ingestion_items')->insert($this->filterExistingColumns('dms_ingestion_items', $item));
            $id = (int) $this->dmsDb()->insertID();
            $this->writeIngestionEvent(array(
                'batch_id' => (int) ($item['batch_id'] ?? 0),
                'item_id' => $id,
                'channel_key' => (string) ($item['channel_key'] ?? ''),
                'event_type' => 'ingestion_item_queued',
                'event_description' => 'Ingestion item queued for review.',
            ));
            return $id;
        } catch (\Throwable $e) {
            log_message('error', 'DMS insert ingestion item failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * @param int $batchId
     * @return void
     */
    protected function refreshBatchCounts($batchId)
    {
        if ($batchId <= 0 || !$this->tableExists('dms_ingestion_batches') || !$this->tableExists('dms_ingestion_items')) {
            return;
        }
        try {
            $db = $this->dmsDb();
            $items = $db->table('dms_ingestion_items')->select('item_status, COUNT(*) AS total')->where('batch_id', $batchId)->groupBy('item_status')->get()->getResultArray();
            $itemCount = 0;
            $created = 0;
            $failed = 0;
            $review = 0;
            foreach ($items as $row) {
                $count = (int) ($row['total'] ?? 0);
                $itemCount += $count;
                $status = (string) ($row['item_status'] ?? '');
                if ($status === 'document_created') { $created += $count; }
                if ($status === 'failed') { $failed += $count; }
                if (in_array($status, array('queued', 'pending_review', 'needs_mapping'), true)) { $review += $count; }
            }
            $batchStatus = $failed > 0 && $created === 0 && $review === 0 ? 'failed' : ($review > 0 ? 'review_pending' : 'completed');
            $db->table('dms_ingestion_batches')->where('id', $batchId)->update($this->filterExistingColumns('dms_ingestion_batches', array(
                'batch_status' => $batchStatus,
                'item_count' => $itemCount,
                'document_created_count' => $created,
                'failed_count' => $failed,
                'review_pending_count' => $review,
                'completed_at' => $batchStatus === 'completed' || $batchStatus === 'failed' ? $this->nowDateTime() : null,
                'updated_at' => $this->nowDateTime(),
            )));
        } catch (\Throwable $e) {
            log_message('error', 'DMS refresh ingestion batch failed: ' . $e->getMessage());
        }
    }

    /**
     * @param array $payload
     * @param object|null $file
     * @param string $fileName
     * @param string $channelKey
     * @return array
     */
    protected function prepareApiFilePayload(array $payload, $file, $fileName, $channelKey)
    {
        if ($file && is_object($file) && method_exists($file, 'isValid') && $file->isValid()) {
            return array('success' => true, 'file_object' => $file, 'original_file_name' => (string) $file->getClientName());
        }

        $base64 = (string) ($payload['file_base64'] ?? $payload['base64_file'] ?? '');
        if ($base64 !== '') {
            $base64 = preg_replace('/^data:[^;]+;base64,/', '', $base64);
            $binary = base64_decode($base64, true);
            if ($binary === false) {
                return array('success' => false, 'message' => 'Invalid base64 file payload.');
            }
            $safeName = date('YmdHis') . '_' . preg_replace('/[^a-zA-Z0-9._-]+/', '_', $fileName);
            $brandId = (int) ($this->currentBrandId() ?: 0);
            $userId = max(1, (int) $this->currentUserId());
            $relativePath = 'files/user/' . $userId . '/' . max(1, $brandId) . '/DMS/intake/'
                . $this->sanitizeDmsStorageSegment($channelKey) . '/general/version-1/' . $safeName;
            // Prefer canonical builder when brand context exists.
            try {
                $relativePath = $this->buildDmsStorageRelativePath(array(
                    'module_name' => 'intake',
                    'document_type' => $channelKey,
                    'related_record_type' => $channelKey,
                    'record_no' => $channelKey,
                    'brand_id' => $brandId,
                    'company_id' => $brandId,
                    'owner_user_id' => $userId,
                    'version_no' => '1',
                ), $safeName);
                $relativePath = str_replace('/DMS/docs/', '/DMS/intake/', $relativePath);
            } catch (\Throwable $e) { /* keep fallback */ }
            $dir = $this->ensureDmsStorageDirectory($relativePath);
            $absolute = $dir . DIRECTORY_SEPARATOR . $safeName;
            file_put_contents($absolute, $binary);
            return array(
                'success' => true,
                'file_name' => $fileName,
                'original_file_name' => $fileName,
                'safe_file_name' => $safeName,
                'file_path' => $relativePath,
                'storage_path' => $relativePath,
                'storage_disk' => 'local',
                'file_size' => strlen($binary),
                'mime_type' => (string) ($payload['mime_type'] ?? 'application/octet-stream'),
                'file_type' => (string) ($payload['mime_type'] ?? 'application/octet-stream'),
                'file_hash' => hash('sha256', $binary),
            );
        }

        return array(
            'success' => true,
            'file_name' => $fileName,
            'original_file_name' => (string) ($payload['original_file_name'] ?? $fileName),
            'safe_file_name' => '',
            'file_path' => (string) ($payload['file_path'] ?? $payload['external_file_url'] ?? ''),
            'storage_path' => (string) ($payload['file_path'] ?? $payload['external_file_url'] ?? ''),
            'storage_disk' => (string) ($payload['storage_disk'] ?? 'external'),
            'file_size' => (int) ($payload['file_size'] ?? 0),
            'mime_type' => (string) ($payload['mime_type'] ?? ''),
            'file_type' => (string) ($payload['mime_type'] ?? ''),
            'file_hash' => (string) ($payload['file_hash'] ?? ''),
        );
    }

    /**
     * @param array $payload
     * @param string $channelKey
     * @return bool
     */
    protected function validateApiToken(array $payload, $channelKey)
    {
        $token = trim((string) ($payload['ingestion_token'] ?? $payload['api_token'] ?? ''));
        if ($token === '') {
            try {
                $request = service('request');
                $auth = $request ? (string) $request->getHeaderLine('Authorization') : '';
                if (stripos($auth, 'Bearer ') === 0) {
                    $token = trim(substr($auth, 7));
                }
                if ($token === '') {
                    $token = trim((string) ($request ? $request->getHeaderLine('X-DMS-Ingestion-Token') : ''));
                }
            } catch (\Throwable $e) {
                $token = '';
            }
        }

        if ($token === '') {
            return false;
        }

        if (!$this->tableExists('dms_api_ingestion_tokens')) {
            return false;
        }

        try {
            $hash = hash('sha256', $token);
            $row = $this->dmsDb()->table('dms_api_ingestion_tokens')
                ->where('is_enabled', 1)
                ->where('status', 'active')
                ->groupStart()
                    ->where('token_hash', $hash)
                    ->orWhere('token_key', $token)
                ->groupEnd()
                ->groupStart()
                    ->where('expires_at', null)
                    ->orWhere('expires_at >=', $this->nowDateTime())
                ->groupEnd()
                ->get()
                ->getRowArray();
            if (empty($row)) {
                return false;
            }
            $allowedChannels = $this->decodeJson((string) ($row['allowed_channels_json'] ?? ''));
            if (is_array($allowedChannels) && !empty($allowedChannels) && !in_array($channelKey, $allowedChannels, true)) {
                return false;
            }
            $this->dmsDb()->table('dms_api_ingestion_tokens')->where('id', (int) $row['id'])->update($this->filterExistingColumns('dms_api_ingestion_tokens', array('last_used_at' => $this->nowDateTime())));
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'DMS validate ingestion token failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param int $itemId
     * @param string $message
     * @return void
     */
    protected function markItemFailed($itemId, $message)
    {
        if ($itemId <= 0 || !$this->tableExists('dms_ingestion_items')) {
            return;
        }
        try {
            $this->dmsDb()->table('dms_ingestion_items')->where('id', $itemId)->update($this->filterExistingColumns('dms_ingestion_items', array(
                'item_status' => 'failed',
                'error_message' => $message,
                'updated_at' => $this->nowDateTime(),
            )));
            $this->writeIngestionEvent(array('item_id' => $itemId, 'event_type' => 'ingestion_item_failed', 'event_description' => $message, 'status' => 'failed'));
        } catch (\Throwable $e) {
            log_message('error', 'DMS mark ingestion item failed failed: ' . $e->getMessage());
        }
    }

    /**
     * @param string $channelKey
     * @param bool $success
     * @param string $message
     * @return void
     */
    protected function updateChannelRunStatus($channelKey, $success, $message)
    {
        if (!$this->tableExists('dms_intake_channels')) {
            return;
        }
        try {
            $this->dmsDb()->table('dms_intake_channels')->where('channel_key', $channelKey)->update($this->filterExistingColumns('dms_intake_channels', array(
                'last_run_at' => $this->nowDateTime(),
                'last_success_at' => $success ? $this->nowDateTime() : null,
                'last_error_message' => $success ? null : $message,
                'updated_at' => $this->nowDateTime(),
            )));
        } catch (\Throwable $e) {
            log_message('error', 'DMS update channel run status failed: ' . $e->getMessage());
        }
    }

    /**
     * @param array $data
     * @return void
     */
    protected function writeIngestionEvent(array $data)
    {
        if (!$this->tableExists('dms_ingestion_events')) {
            return;
        }
        try {
            $payload = $this->filterExistingColumns('dms_ingestion_events', array(
                'batch_id' => isset($data['batch_id']) ? (int) $data['batch_id'] : null,
                'item_id' => isset($data['item_id']) ? (int) $data['item_id'] : null,
                'document_id' => isset($data['document_id']) ? (int) $data['document_id'] : null,
                'channel_key' => (string) ($data['channel_key'] ?? ''),
                'event_type' => (string) ($data['event_type'] ?? 'ingestion_event'),
                'event_description' => (string) ($data['event_description'] ?? ''),
                'event_payload_json' => (string) ($data['event_payload_json'] ?? ''),
                'status' => (string) ($data['status'] ?? 'success'),
                'performed_by' => $this->currentUserId(),
                'performed_by_name' => $this->currentUserName(),
                'created_at' => $this->nowDateTime(),
            ));
            $this->dmsDb()->table('dms_ingestion_events')->insert($payload);
        } catch (\Throwable $e) {
            log_message('error', 'DMS write ingestion event failed: ' . $e->getMessage());
        }
    }

    /**
     * @param string $json
     * @return array
     */
    protected function decodeJson($json)
    {
        $decoded = json_decode((string) $json, true);
        return is_array($decoded) ? $decoded : array();
    }

    /**
     * @param array $payload
     * @return array
     */
    protected function redactLargePayload(array $payload)
    {
        $copy = $payload;
        if (isset($copy['file_base64'])) { $copy['file_base64'] = '[base64 omitted]'; }
        if (isset($copy['base64_file'])) { $copy['base64_file'] = '[base64 omitted]'; }
        if (isset($copy['ingestion_token'])) { $copy['ingestion_token'] = '[redacted]'; }
        if (isset($copy['api_token'])) { $copy['api_token'] = '[redacted]'; }
        return $copy;
    }
}
