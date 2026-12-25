<?php

namespace App\Models\Procurement;

class ProcurementRfqModel extends ProcurementWorkflowBaseModel
{
    private $columnsCache = array();

    private function tableColumns($table)
    {
        if (isset($this->columnsCache[$table])) {
            return $this->columnsCache[$table];
        }

        try {
            $this->columnsCache[$table] = $this->db->getFieldNames($table);
        } catch (\Throwable $e) {
            $this->columnsCache[$table] = array();
        }

        return $this->columnsCache[$table];
    }

    private function onlyColumns($table, $data)
    {
        $columns = $this->tableColumns($table);
        $clean = array();

        foreach ($data as $key => $value) {
            if (in_array($key, $columns, true)) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    private function text($input, $key, $default = '')
    {
        return trim((string) (isset($input[$key]) ? $input[$key] : $default));
    }

    private function selectedIds($values)
    {
        $ids = array();

        if (!is_array($values)) {
            return $ids;
        }

        foreach ($values as $value) {
            $id = $this->safeInt($value);

            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private function itemQty($item)
    {
        foreach (array('procurement_qty', 'shortage_qty', 'requested_qty', 'required_qty') as $key) {
            if (isset($item[$key]) && is_numeric($item[$key]) && (float) $item[$key] > 0) {
                return (float) $item[$key];
            }
        }

        return 0;
    }

    private function rfqRowRequestNo($row)
    {
        foreach (array('parent_request_no', 'erp_request_no', 'request_no') as $key) {
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') {
                return trim((string) $row[$key]);
            }
        }

        return isset($row['id']) ? 'REQ-' . (int) $row['id'] : 'REQ';
    }

    private function rfqMakeRequestLinkedNo($prefix, $requestNo, $table, $column, $brandId)
    {
        $requestNo = strtoupper(trim((string) $requestNo));
        $requestNo = preg_replace('/[^A-Z0-9\-]+/', '-', $requestNo);
        $requestNo = trim($requestNo, '-');

        if ($requestNo === '') {
            $requestNo = 'REQ';
        }

        if (strlen($requestNo) > 38) {
            $requestNo = substr($requestNo, 0, 38);
            $requestNo = trim($requestNo, '-');
        }

        for ($i = 0; $i < 8; $i++) {
            $number = strtoupper($prefix) . '-' . $requestNo . '-' . date('Ymd-His') . '-' . mt_rand(100, 999);

            try {
                $exists = $this->db->table($table)
                    ->where($column, $number)
                    ->where('brand_id', (int) $brandId)
                    ->countAllResults();

                if ((int) $exists === 0) {
                    return $number;
                }
            } catch (\Throwable $e) {
                return $number;
            }
        }

        return strtoupper($prefix) . '-' . date('Ymd-His') . '-' . mt_rand(1000, 9999);
    }

    private function buyerName($user)
    {
        try {
            $settings = new ProcurementSettingsModel();
            return $settings->buyerName($user);
        } catch (\Throwable $e) {
        }

        if (is_array($user)) {
            foreach (array('full_name', 'name', 'email') as $key) {
                if (!empty($user[$key])) {
                    return trim((string) $user[$key]);
                }
            }
        }

        return 'Procurement Buyer';
    }

    public function rfqs($brandId)
    {
        $srColumns = $this->tableColumns('proc_pm_sourcing_requests');
        $select = 'rfq.*';

        if (in_array('request_no', $srColumns, true)) {
            $select .= ', sr.request_no';
        }

        if (in_array('erp_request_no', $srColumns, true)) {
            $select .= ', sr.erp_request_no';
        }

        if (in_array('parent_request_no', $srColumns, true)) {
            $select .= ', sr.parent_request_no';
        }

        if (in_array('source_payload_json', $srColumns, true)) {
            $select .= ', sr.source_payload_json';
        }

        if (in_array('title', $srColumns, true)) {
            $select .= ', sr.title AS sourcing_title';
        }

        try {
            $rows = $this->db->table('proc_pm_rfqs rfq')
                ->select($select, false)
                ->join('proc_pm_sourcing_requests sr', 'sr.id = rfq.sourcing_request_id', 'left')
                ->where('rfq.brand_id', (int) $brandId)
                ->orderBy('rfq.id', 'DESC')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }

        foreach ($rows as $i => $row) {
            if (!isset($row['request_no']) || trim((string) $row['request_no']) === '') {
                $rows[$i]['request_no'] = $this->rfqRowRequestNo($row);
            }

            if (!isset($row['sourcing_title']) || trim((string) $row['sourcing_title']) === '') {
                $rows[$i]['sourcing_title'] = isset($row['rfq_title']) ? $row['rfq_title'] : 'RFQ';
            }

            $rows[$i]['vendors'] = $this->rfqVendors((int) $row['id']);
            $rows[$i]['items'] = $this->rfqItems((int) $row['id']);
            $rows[$i]['vendor_count'] = count($rows[$i]['vendors']);
        }

        return $rows;
    }

    public function rfqVendors($rfqId)
    {
        $rows = $this->db->table('proc_pm_rfq_vendors rv')
            ->select('rv.id AS rfq_vendor_id, rv.*, v.vendor_name, v.email, v.primary_contact_email, v.phone')
            ->join('proc_vendors v', 'v.id = rv.vendor_id', 'left')
            ->where('rv.rfq_id', (int) $rfqId)
            ->orderBy('rv.id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as $i => $row) {
            // Prefer explicit rfq vendor PK (join columns can shadow rv.id).
            if (!empty($row['rfq_vendor_id'])) {
                $rows[$i]['id'] = (int) $row['rfq_vendor_id'];
            }
            $rows[$i] = \App\Services\procurement\ProcurementVendorContactService::applyResolvedEmail($rows[$i]);
        }

        return $rows;
    }

    public function rfqItems($rfqId)
    {
        return $this->db->table('proc_pm_rfq_items')
            ->where('rfq_id', (int) $rfqId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function activeVendor($vendorId, $brandId)
    {
        $vendor = $this->db->table('proc_vendors')
            ->where('id', (int) $vendorId)
            ->where('brand_id', (int) $brandId)
            ->get(1)
            ->getRowArray();

        if (!$vendor) {
            return array();
        }

        $status = 'active';

        if (isset($vendor['status']) && $vendor['status'] !== '') {
            $status = strtolower((string) $vendor['status']);
        } elseif (isset($vendor['vendor_status']) && $vendor['vendor_status'] !== '') {
            $status = strtolower((string) $vendor['vendor_status']);
        }

        if (in_array($status, array('deleted', 'inactive', 'suspended', 'blocked'), true)) {
            return array();
        }

        return $vendor;
    }

    public function createRfq($user, $input)
    {
        $brandId = $this->brandId($user);
        $userId = $this->userId($user);

        $sourcingId = $this->safeInt(isset($input['sourcing_request_id']) ? $input['sourcing_request_id'] : 0);
        $vendorIds = $this->selectedIds(isset($input['vendor_ids']) ? $input['vendor_ids'] : array());
        $itemIdsProvided = array_key_exists('item_ids', $input);
        $itemIds = $this->selectedIds(isset($input['item_ids']) ? $input['item_ids'] : array());

        $dueDate = $this->text($input, 'due_date');
        $rfqTitle = $this->text($input, 'rfq_title');
        $terms = $this->text($input, 'terms');
        $emailNote = $this->text($input, 'email_note');

        /*
         * Final behavior:
         * One secure submission path only.
         * Vendors receive a unique web link and must fill the structured digital quotation form.
         * File uploads, email replies and document attachments are not accepted for formal quotation intake.
         */
        $submissionMode = 'digital_form';

        if ($sourcingId <= 0) {
            return array('success' => false, 'message' => 'Select sourcing request.');
        }

        if ($itemIdsProvided && empty($itemIds)) {
            return array('success' => false, 'message' => 'Select at least one item.');
        }

        if (empty($vendorIds)) {
            return array('success' => false, 'message' => 'Select at least one vendor.');
        }

        $sourcing = $this->db->table('proc_pm_sourcing_requests')
            ->where('id', $sourcingId)
            ->where('brand_id', $brandId)
            ->where('status', 'active')
            ->get(1)
            ->getRowArray();

        if (!$sourcing) {
            return array('success' => false, 'message' => 'Sourcing request not found.');
        }

        $itemBuilder = $this->db->table('proc_pm_sourcing_items')
            ->where('sourcing_request_id', $sourcingId);

        if (!empty($itemIds)) {
            $itemBuilder->whereIn('id', $itemIds);
        }

        $items = $itemBuilder
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($items)) {
            return array('success' => false, 'message' => 'No selected items found for RFQ.');
        }

        $sourcingModel = new ProcurementSourcingModel();
        $poMaps = $sourcingModel->poOrderedQtyMapsBySourcingIds(array($sourcingId), $brandId);
        $orderedMap = isset($poMaps[$sourcingId]) ? $poMaps[$sourcingId] : array();
        $items = $sourcingModel->annotateItemPoCoverage($items, $orderedMap);
        $items = array_values(array_filter($items, function ($item) {
            return empty($item['po_fully_covered']);
        }));

        if (empty($items)) {
            return array(
                'success' => false,
                'message' => 'All selected items already have purchase orders. RFQ is only available for items without PO coverage.',
            );
        }

        if ($sourcingModel->sourcingAllItemsPoCovered($sourcingModel->annotateItemPoCoverage(
            $sourcingModel->sourcingItems($sourcingId),
            $orderedMap
        ))) {
            return array(
                'success' => false,
                'message' => 'This request is fully covered by purchase orders and cannot be used for a new RFQ.',
            );
        }

        $validVendors = array();

        foreach ($vendorIds as $vendorId) {
            $vendor = $this->activeVendor($vendorId, $brandId);

            if (!empty($vendor)) {
                $validVendors[] = \App\Services\procurement\ProcurementVendorContactService::applyResolvedEmail($vendor);
            }
        }

        if (empty($validVendors)) {
            return array('success' => false, 'message' => 'No active vendors selected.');
        }

        $requestNo = $this->rfqRowRequestNo($sourcing);
        $rfqNo = $this->rfqMakeRequestLinkedNo('RFQ', $requestNo, 'proc_pm_rfqs', 'rfq_no', $brandId);
        $now = $this->now();

        if ($rfqTitle === '') {
            $rfqTitle = 'RFQ for ' . $requestNo;
        }

        $this->db->transStart();

        $rfqInsert = $this->onlyColumns('proc_pm_rfqs', array(
            'brand_id' => $brandId,
            'sourcing_request_id' => $sourcingId,
            'rfq_no' => $rfqNo,
            'rfq_title' => $rfqTitle,
            'due_date' => $dueDate !== '' ? $dueDate : null,
            'terms' => $terms,
            'submission_mode' => $submissionMode,
            'rfq_status' => 'created',
            'created_by_user_id' => $userId,
            'created_at' => $now,
            'updated_at' => $now
        ));

        $this->db->table('proc_pm_rfqs')->insert($rfqInsert);
        $rfqId = (int) $this->db->insertID();

        // Flag-gated: copy/create immutable delivery-address snapshot onto RFQ.
        try {
            $addrService = new \App\Services\procurement\ProcurementAddressSnapshotService();
            if ($addrService->isEnabled($brandId) && $rfqId > 0) {
                $snapshotId = (int) ($sourcing['delivery_address_snapshot_id'] ?? 0);
                if ($snapshotId <= 0) {
                    $address = $addrService->fromSourcingOrPayload($sourcing, is_array($input) ? $input : array());
                    // Allow Proc override fields from RFQ form before send.
                    $snap = $addrService->createSnapshot($brandId, $address, array(
                        'source' => 'procurement',
                        'created_by' => $userId,
                    ));
                    if (!empty($snap['success'])) {
                        $snapshotId = (int) ($snap['data']['id'] ?? 0);
                        if ($snapshotId > 0) {
                            $addrService->attachToEntity($brandId, 'proc_pm_sourcing_requests', $sourcingId, $snapshotId);
                        }
                    }
                } elseif (!empty($input['correct_delivery_address'])) {
                    // Explicit correction request creates a NEW version (immutable).
                    $corrected = $addrService->correctSnapshot(
                        $brandId,
                        $snapshotId,
                        $addrService->fromSourcingOrPayload($sourcing, is_array($input) ? $input : array()),
                        array('source' => 'procurement_correction', 'created_by' => $userId)
                    );
                    if (!empty($corrected['success'])) {
                        $snapshotId = (int) ($corrected['data']['id'] ?? $snapshotId);
                    }
                }
                if ($snapshotId > 0) {
                    $this->db->table('proc_pm_rfqs')
                        ->where('id', $rfqId)
                        ->where('brand_id', $brandId)
                        ->set('delivery_address_snapshot_id', $snapshotId)
                        ->update();
                }
            }
        } catch (\Throwable $e) {
            // Do not fail RFQ creation if address snapshot fails.
        }

        foreach ($items as $item) {
            $uom = 'Nos';

            if (isset($item['uom']) && $item['uom'] !== '') {
                $uom = $item['uom'];
            } elseif (isset($item['unit_name']) && $item['unit_name'] !== '') {
                $uom = $item['unit_name'];
            }

            $itemInsert = $this->onlyColumns('proc_pm_rfq_items', array(
                'rfq_id' => $rfqId,
                'sourcing_item_id' => isset($item['id']) ? (int) $item['id'] : 0,
                'line_no' => isset($item['line_no']) ? (int) $item['line_no'] : 1,
                'item_code' => isset($item['item_code']) ? $item['item_code'] : '',
                'item_name' => isset($item['item_name']) ? $item['item_name'] : '',
                'item_description' => isset($item['item_description']) ? $item['item_description'] : '',
                'uom' => $uom,
                'required_qty' => $this->itemQty($item),
                'created_at' => $now
            ));

            $this->db->table('proc_pm_rfq_items')->insert($itemInsert);
        }

        $rfqVendorRows = array();

        foreach ($validVendors as $vendor) {
            $token = $this->makeToken();
            $publicUrl = $this->publicQuotationUrl($token, $brandId);

            $vendorInsert = $this->onlyColumns('proc_pm_rfq_vendors', array(
                'rfq_id' => $rfqId,
                'vendor_id' => (int) $vendor['id'],
                'public_token' => $token,
                'public_url' => $publicUrl,
                'mail_status' => 'pending',
                'response_status' => 'waiting',
                'token_expires_at' => $dueDate !== '' ? $dueDate . ' 23:59:59' : date('Y-m-d H:i:s', strtotime('+15 days')),
                'created_at' => $now,
                'updated_at' => $now
            ));

            $this->db->table('proc_pm_rfq_vendors')->insert($vendorInsert);

            $rfqVendorRows[] = array(
                'rfq_vendor_id' => (int) $this->db->insertID(),
                'vendor' => $vendor,
                'public_url' => $publicUrl
            );
        }

        $this->db->table('proc_pm_sourcing_requests')
            ->where('id', $sourcingId)
            ->where('brand_id', $brandId)
            ->update(array(
                'sourcing_status' => 'rfq_created',
                'updated_at' => $now
            ));

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return array(
                'success' => false,
                'message' => 'Unable to create RFQ.'
            );
        }

        $sentCount = 0;
        $failedCount = 0;
        $firstError = '';

        foreach ($rfqVendorRows as $row) {
            $sent = $this->sendRfqEmail(
                $row['vendor'],
                $rfqNo,
                $rfqTitle,
                $row['public_url'],
                $dueDate,
                $terms,
                $emailNote,
                $items,
                $sourcing,
                $brandId,
                $this->buyerName($user)
            );

            if ($sent['success']) {
                $sentCount++;
            } else {
                $failedCount++;

                if ($firstError === '') {
                    $firstError = $sent['message'];
                }
            }

            $update = $this->onlyColumns('proc_pm_rfq_vendors', array(
                'mail_status' => $sent['success'] ? 'sent' : 'failed',
                'mail_error' => $sent['success'] ? null : $sent['message'],
                'sent_at' => $now,
                'updated_at' => $now
            ));

            if (!empty($update)) {
                $this->db->table('proc_pm_rfq_vendors')
                    ->where('id', (int) $row['rfq_vendor_id'])
                    ->update($update);
            }

            $this->logEmail(
                $brandId,
                $sourcingId,
                $rfqId,
                (int) $row['vendor']['id'],
                $row['vendor'],
                $rfqNo,
                $sent
            );
        }

        $finalRfqStatus = $sentCount > 0 ? 'sent' : 'email_failed';
        $finalSourcingStatus = $sentCount > 0 ? 'rfq_sent' : 'rfq_created';

        $rfqUpdate = $this->onlyColumns('proc_pm_rfqs', array(
            'rfq_status' => $finalRfqStatus,
            'sent_at' => $sentCount > 0 ? $now : null,
            'updated_at' => $now
        ));

        if (!empty($rfqUpdate)) {
            $this->db->table('proc_pm_rfqs')
                ->where('id', $rfqId)
                ->update($rfqUpdate);
        }

        $this->db->table('proc_pm_sourcing_requests')
            ->where('id', $sourcingId)
            ->where('brand_id', $brandId)
            ->update(array(
                'sourcing_status' => $finalSourcingStatus,
                'updated_at' => $now
            ));

        try {
            $this->addActivity(
                $sourcingId,
                'rfq.created',
                'RFQ created',
                'RFQ created and dispatched to selected vendors.',
                array(
                    'rfq_id' => $rfqId,
                    'rfq_no' => $rfqNo,
                    'tracking_request_no' => $requestNo,
                    'submission_mode' => 'digital_form',
                    'vendor_count' => count($validVendors),
                    'sent_count' => $sentCount,
                    'failed_count' => $failedCount
                ),
                $userId
            );
        } catch (\Throwable $e) {
        }

        $message = 'RFQ created. ' . $sentCount . ' email(s) sent.';

        if ($failedCount > 0) {
            $message = 'RFQ created, but ' . $failedCount . ' email(s) failed to send.';
            if ($sentCount > 0) {
                $message = 'RFQ created. ' . $sentCount . ' email(s) sent, ' . $failedCount . ' failed.';
            } elseif ($firstError !== '') {
                $message .= ' ' . $firstError;
            } else {
                $message .= ' Check SMTP settings under Procurement → Settings → Forms & Email.';
            }
        }

        try {
            if ($sentCount > 0) {
                $settings = new ProcurementSettingsModel();
                $settings->notify(
                    $this->brandId($user),
                    'rfq_sent',
                    'RFQ sent',
                    'RFQ ' . $rfqNo . ' sent to vendors for request ' . $requestNo . '.',
                    array(
                        'link_page' => 'rfq',
                        'reference_type' => 'rfq',
                        'reference_id' => $rfqId,
                        'user_id' => $this->userId($user)
                    )
                );
            }
        } catch (\Throwable $e) {
        }

        return array(
            'success' => true,
            'email_sent' => $sentCount > 0,
            'message' => $message,
            'data' => array(
                'rfq_id' => $rfqId,
                'rfq_no' => $rfqNo,
                'tracking_request_no' => $requestNo,
                'sent_count' => $sentCount,
                'failed_count' => $failedCount,
                'first_error' => $firstError
            )
        );
    }

    private function publicQuotationUrl($token, $brandId = 0)
    {
        try {
            $settings = new ProcurementSettingsModel();
            $base = $settings->publicBaseUrl((int) $brandId);

            if ($base !== '') {
                return rtrim($base, '/') . '/procurement/quotation/public/' . $token;
            }
        } catch (\Throwable $e) {
        }

        try {
            $cfg = new \Config\ProcurementEmail();
            $base = isset($cfg->publicBaseUrl) ? trim((string) $cfg->publicBaseUrl) : '';

            if ($base !== '') {
                return rtrim($base, '/') . '/procurement/quotation/public/' . $token;
            }
        } catch (\Throwable $e) {
        }

        return site_url('procurement/quotation/public/' . $token);
    }

    private function procurementEmailConfig()
    {
        $cfg = new \Config\ProcurementEmail();

        $config = array(
            'protocol' => $cfg->protocol,
            'SMTPHost' => $cfg->SMTPHost,
            'SMTPUser' => $cfg->SMTPUser,
            'SMTPPass' => $cfg->SMTPPass,
            'SMTPPort' => $cfg->SMTPPort,
            'SMTPTimeout' => $cfg->SMTPTimeout,
            'SMTPKeepAlive' => $cfg->SMTPKeepAlive,
            'SMTPCrypto' => $cfg->SMTPCrypto,
            'mailType' => $cfg->mailType,
            'charset' => $cfg->charset,
            'wordWrap' => $cfg->wordWrap,
            'wrapChars' => $cfg->wrapChars,
            'validate' => $cfg->validate,
            'priority' => $cfg->priority,
            'CRLF' => $cfg->CRLF,
            'newline' => $cfg->newline
        );

        if (isset($cfg->BCCBatchMode)) {
            $config['BCCBatchMode'] = $cfg->BCCBatchMode;
        }

        if (isset($cfg->BCCBatchSize)) {
            $config['BCCBatchSize'] = $cfg->BCCBatchSize;
        }

        if (isset($cfg->SMTPOptions) && is_array($cfg->SMTPOptions)) {
            $config['SMTPOptions'] = $cfg->SMTPOptions;
        }

        return $config;
    }

    private function sendRfqEmail($vendor, $rfqNo, $rfqTitle, $publicUrl, $dueDate, $terms, $emailNote, $items, $sourcing, $brandId, $buyerName)
    {
        $to = trim((string) (isset($vendor['email']) ? $vendor['email'] : ''));
        if ($to === '') {
            $to = \App\Services\procurement\ProcurementVendorContactService::resolveEmail($vendor);
        }

        if ($to === '') {
            return array(
                'success' => false,
                'message' => 'Vendor email missing.'
            );
        }

        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return array(
                'success' => false,
                'message' => 'Invalid vendor email: ' . $to
            );
        }

        try {
            $settings = new ProcurementSettingsModel();
            $identity = $settings->resolvedMailIdentity((int) $brandId);
            $identity['company_name'] = trim((string) ($identity['from_name'] ?? 'Procurement'));
            $identity['brand_id'] = (int) $brandId;

            $subject = 'Formal RFQ Submission Required - ' . $rfqNo;
            $html = $this->emailBody(
                $vendor,
                $rfqNo,
                $rfqTitle,
                $publicUrl,
                $dueDate,
                $terms,
                $emailNote,
                $items,
                $sourcing,
                $identity,
                $buyerName
            );
            $alt = "Request for Quotation\n\n" .
                "RFQ No: " . $rfqNo . "\n\n" .
                "Please submit your formal quotation using this secure portal link:\n" .
                $publicUrl . "\n\n" .
                "For compliance and data accuracy, email replies and document attachments are no longer accepted.\n\n" .
                "Please mention the RFQ number in all communication.";

            return $settings->dispatchMail((int) $brandId, $to, $subject, $html, $alt);
        } catch (\Throwable $e) {
            return array(
                'success' => false,
                'message' => $e->getMessage()
            );
        }
    }

    private function emailBody($vendor, $rfqNo, $rfqTitle, $publicUrl, $dueDate, $terms, $emailNote, $items, $sourcing, $identity, $buyerName)
    {
        $vendorName = isset($vendor['vendor_name']) ? $vendor['vendor_name'] : 'Vendor';
        $requestNo = isset($sourcing['request_no']) ? $sourcing['request_no'] : '-';
        $dueText = $dueDate !== '' ? $dueDate : 'Not specified';
        $companyName = isset($identity['company_name']) && $identity['company_name'] !== '' ? $identity['company_name'] : 'Buyer Organization';
            $brandId = isset($identity['brand_id']) ? (int) $identity['brand_id'] : 0;

        $policyText = 'For compliance, auditability and data accuracy, all quotation details must be submitted through the secure online portal. Email replies and document attachments are no longer accepted for formal quotation submission.';

        try {
            $settings = new ProcurementSettingsModel();
            $settingRow = $settings->settings($brandId);
            if (!empty($settingRow['no_attachment_policy'])) {
                $policyText = (string) $settingRow['no_attachment_policy'];
            }
        } catch (\Throwable $e) {
        }

        $itemRows = '';

        foreach ($items as $item) {
            $itemName = isset($item['item_name']) ? $item['item_name'] : '';
            $itemCode = isset($item['item_code']) ? $item['item_code'] : '';
            $itemDesc = isset($item['item_description']) ? $item['item_description'] : '';
            $uom = isset($item['uom']) ? $item['uom'] : 'Nos';
            $qty = $this->itemQty($item);

            $itemRows .= '<tr>';
            $itemRows .= '<td style="padding:11px 10px;border-bottom:1px solid #e5e7eb;">';
            $itemRows .= '<strong style="display:block;color:#0f172a;font-size:13px;">' . htmlspecialchars((string) $itemName, ENT_QUOTES, 'UTF-8') . '</strong>';
            $itemRows .= '<span style="display:block;margin-top:3px;color:#64748b;font-size:12px;line-height:1.4;">' . htmlspecialchars((string) $itemCode, ENT_QUOTES, 'UTF-8') . '</span>';

            if ($itemDesc !== '') {
                $itemRows .= '<span style="display:block;margin-top:3px;color:#64748b;font-size:12px;line-height:1.4;">' . htmlspecialchars((string) $itemDesc, ENT_QUOTES, 'UTF-8') . '</span>';
            }

            $itemRows .= '</td>';
            $itemRows .= '<td style="padding:11px 10px;border-bottom:1px solid #e5e7eb;text-align:right;color:#0f172a;font-size:13px;font-weight:700;">' . htmlspecialchars((string) $qty, ENT_QUOTES, 'UTF-8') . '</td>';
            $itemRows .= '<td style="padding:11px 10px;border-bottom:1px solid #e5e7eb;color:#0f172a;font-size:13px;">' . htmlspecialchars((string) $uom, ENT_QUOTES, 'UTF-8') . '</td>';
            $itemRows .= '</tr>';
        }

        return '
        <div style="margin:0;padding:0;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
            <div style="max-width:760px;margin:0 auto;padding:26px 14px;">
                <div style="background:#ffffff;border:1px solid #e5e7eb;border-radius:18px;overflow:hidden;box-shadow:0 14px 32px rgba(15,23,42,.08);">

                    <div style="background:#1f2a44;color:#ffffff;padding:22px 24px;">
                        <div style="font-size:11px;letter-spacing:.12em;text-transform:uppercase;font-weight:700;opacity:.9;">Request for Quotation</div>
                        <h2 style="margin:8px 0 0;font-size:22px;line-height:1.25;font-weight:800;">' . htmlspecialchars($rfqNo, ENT_QUOTES, 'UTF-8') . '</h2>
                        <p style="margin:7px 0 0;color:#dbeafe;font-size:13px;line-height:1.5;">' . htmlspecialchars($rfqTitle, ENT_QUOTES, 'UTF-8') . '</p>
                    </div>

                    <div style="padding:24px;">
                        <p style="margin:0 0 14px;font-size:14px;line-height:1.6;">Dear <strong>' . htmlspecialchars($vendorName, ENT_QUOTES, 'UTF-8') . '</strong>,</p>

                        <p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#334155;">
                            ' . htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') . ' requests your formal quotation for the procurement requirement below. This RFQ has been issued under Brand ID ' . htmlspecialchars((string) $brandId, ENT_QUOTES, 'UTF-8') . '.
                        </p>

                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:14px 16px;margin-bottom:18px;">
                            <table style="width:100%;border-collapse:collapse;">
                                <tr>
                                    <td style="padding:4px 0;color:#64748b;font-size:12px;width:130px;">RFQ No</td>
                                    <td style="padding:4px 0;color:#0f172a;font-size:13px;font-weight:700;">' . htmlspecialchars($rfqNo, ENT_QUOTES, 'UTF-8') . '</td>
                                </tr>
                                <tr>
                                    <td style="padding:4px 0;color:#64748b;font-size:12px;">Request No</td>
                                    <td style="padding:4px 0;color:#0f172a;font-size:13px;font-weight:700;">' . htmlspecialchars($requestNo, ENT_QUOTES, 'UTF-8') . '</td>
                                </tr>
                                <tr>
                                    <td style="padding:4px 0;color:#64748b;font-size:12px;">Due Date</td>
                                    <td style="padding:4px 0;color:#0f172a;font-size:13px;font-weight:700;">' . htmlspecialchars($dueText, ENT_QUOTES, 'UTF-8') . '</td>
                                </tr>
                            </table>
                        </div>

                        <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:14px;padding:16px;margin:18px 0;">
                            <strong style="display:block;color:#1e3a8a;font-size:14px;margin-bottom:8px;">
                                Secure Digital Quotation Portal
                            </strong>

                            <p style="margin:0 0 14px;color:#1e3a8a;font-size:13px;line-height:1.7;">
                                ' . htmlspecialchars($policyText, ENT_QUOTES, 'UTF-8') . '
                            </p>

                            <a href="' . htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#1f2a44;color:#ffffff;text-decoration:none;padding:12px 16px;border-radius:10px;font-weight:800;font-size:13px;">
                                Submit Formal Quotation
                            </a>
                        </div>

                        <table style="width:100%;border-collapse:collapse;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;margin-bottom:18px;">
                            <thead>
                                <tr style="background:#f8fafc;">
                                    <th align="left" style="padding:10px;border-bottom:1px solid #e5e7eb;color:#64748b;font-size:11px;text-transform:uppercase;letter-spacing:.04em;">Item</th>
                                    <th align="right" style="padding:10px;border-bottom:1px solid #e5e7eb;color:#64748b;font-size:11px;text-transform:uppercase;letter-spacing:.04em;">Qty</th>
                                    <th align="left" style="padding:10px;border-bottom:1px solid #e5e7eb;color:#64748b;font-size:11px;text-transform:uppercase;letter-spacing:.04em;">UOM</th>
                                </tr>
                            </thead>
                            <tbody>' . $itemRows . '</tbody>
                        </table>

                        <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:14px;padding:14px 16px;margin-bottom:18px;">
                            <strong style="display:block;color:#9a3412;font-size:13px;margin-bottom:6px;">Please include in your quotation</strong>
                            <ul style="margin:0;padding-left:18px;color:#7c2d12;font-size:13px;line-height:1.7;">
                                <li>Item-wise unit price and total value, if applicable</li>
                                <li>GST/tax, freight, packing or other charges</li>
                                <li>Delivery lead time and quotation validity</li>
                                <li>Payment terms, warranty and commercial conditions</li>
                                <li>Return or replacement policy, if applicable</li>
                            </ul>
                        </div>

                        ' . ($terms !== '' ? '<div style="margin-bottom:16px;"><strong style="display:block;color:#0f172a;font-size:13px;margin-bottom:5px;">Commercial Terms from Procurement</strong><div style="line-height:1.7;color:#334155;font-size:13px;">' . nl2br(htmlspecialchars($terms, ENT_QUOTES, 'UTF-8')) . '</div></div>' : '') . '

                        ' . ($emailNote !== '' ? '<div style="margin-bottom:16px;"><strong style="display:block;color:#0f172a;font-size:13px;margin-bottom:5px;">Additional Note</strong><div style="line-height:1.7;color:#334155;font-size:13px;">' . nl2br(htmlspecialchars($emailNote, ENT_QUOTES, 'UTF-8')) . '</div></div>' : '') . '

                        <p style="margin:18px 0 0;color:#64748b;font-size:12px;line-height:1.7;">
                            If the button does not work, copy and open this link:<br>
                            <span style="word-break:break-all;color:#1d4ed8;">' . htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') . '</span>
                        </p>

                        <p style="margin:18px 0 0;color:#64748b;font-size:12px;line-height:1.6;">
                            Email replies and quotation document attachments are not accepted. Submitted by: ' . htmlspecialchars($buyerName, ENT_QUOTES, 'UTF-8') . '.
                        </p>
                    </div>
                </div>
            </div>
        </div>';
    }

    private function logEmail($brandId, $sourcingId, $rfqId, $vendorId, $vendor, $rfqNo, $sent)
    {
        try {
            $data = $this->onlyColumns('proc_pm_email_logs', array(
                'brand_id' => $brandId,
                'sourcing_request_id' => $sourcingId,
                'rfq_id' => $rfqId,
                'vendor_id' => $vendorId,
                'email_to' => \App\Services\procurement\ProcurementVendorContactService::resolveEmail($vendor),
                'subject' => 'Formal RFQ Submission Required - ' . $rfqNo,
                'email_status' => $sent['success'] ? 'sent' : 'failed',
                'error_message' => $sent['success'] ? null : $sent['message'],
                'created_at' => $this->now()
            ));

            if (!empty($data)) {
                $this->db->table('proc_pm_email_logs')->insert($data);
            }
        } catch (\Throwable $e) {
        }
    }

    public function resendVendorMail($user, $rfqVendorId)
    {
        $brandId = (int) $this->brandId($user);
        $rfqVendorId = (int) $rfqVendorId;

        // #region agent log
        $this->rfqDebugLog('F', 'ProcurementRfqModel::resendVendorMail', 'resend_start', array(
            'rfq_vendor_id' => $rfqVendorId,
            'brand_id' => $brandId,
        ));
        // #endregion

        if ($rfqVendorId <= 0) {
            return array('success' => false, 'message' => 'Invalid RFQ vendor row.');
        }

        // Load by PK first — do not fail solely because session brand drifted.
        $row = $this->db->table('proc_pm_rfq_vendors rv')
            ->select('rv.*, r.rfq_no, r.rfq_title, r.due_date, r.terms, r.email_note, r.sourcing_request_id, r.brand_id AS rfq_brand_id, v.vendor_name, v.email, v.primary_contact_email, v.phone, sr.request_no, sr.title AS sourcing_title')
            ->join('proc_pm_rfqs r', 'r.id = rv.rfq_id', 'left')
            ->join('proc_vendors v', 'v.id = rv.vendor_id', 'left')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = r.sourcing_request_id', 'left')
            ->where('rv.id', $rfqVendorId)
            ->get(1)
            ->getRowArray();

        if (empty($row)) {
            return array('success' => false, 'message' => 'RFQ vendor row not found.');
        }

        $rfqBrandId = (int) ($row['rfq_brand_id'] ?? ($row['brand_id'] ?? 0));
        if ($brandId > 0 && $rfqBrandId > 0 && $brandId !== $rfqBrandId) {
            return array(
                'success' => false,
                'message' => 'RFQ vendor row not found for the active brand. Reload RFQ with brand_id=' . $rfqBrandId . ' and try Resend again.',
            );
        }

        if ($brandId <= 0 && $rfqBrandId > 0) {
            $brandId = $rfqBrandId;
        }

        $vendor = \App\Services\procurement\ProcurementVendorContactService::applyResolvedEmail(array(
            'id' => (int) ($row['vendor_id'] ?? 0),
            'vendor_name' => (string) ($row['vendor_name'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'primary_contact_email' => (string) ($row['primary_contact_email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
        ));

        $mailStatus = strtolower(trim((string) ($row['mail_status'] ?? '')));
        if ($mailStatus === 'sent') {
            return array('success' => false, 'message' => 'RFQ email already sent to this vendor.');
        }

        $items = $this->rfqItems((int) $row['rfq_id']);
        $sourcing = array(
            'request_no' => (string) ($row['request_no'] ?? ''),
            'title' => (string) ($row['sourcing_title'] ?? ''),
        );
        $publicUrl = trim((string) ($row['public_url'] ?? ''));
        if ($publicUrl === '' && trim((string) ($row['public_token'] ?? '')) !== '') {
            $publicUrl = $this->publicQuotationUrl((string) $row['public_token'], $brandId);
        }

        $sent = $this->sendRfqEmail(
            $vendor,
            (string) ($row['rfq_no'] ?? ''),
            (string) ($row['rfq_title'] ?? ''),
            $publicUrl,
            (string) ($row['due_date'] ?? ''),
            (string) ($row['terms'] ?? ''),
            (string) ($row['email_note'] ?? ''),
            $items,
            $sourcing,
            $brandId,
            $this->buyerName($user)
        );

        // #region agent log
        $this->rfqDebugLog('F', 'ProcurementRfqModel::resendVendorMail', 'resend_result', array(
            'rfq_vendor_id' => $rfqVendorId,
            'vendor_email' => (string) ($vendor['email'] ?? ''),
            'success' => !empty($sent['success']),
            'message' => (string) ($sent['message'] ?? ''),
        ));
        // #endregion

        $now = $this->now();
        $update = $this->onlyColumns('proc_pm_rfq_vendors', array(
            'mail_status' => $sent['success'] ? 'sent' : 'failed',
            'mail_error' => $sent['success'] ? null : $sent['message'],
            'sent_at' => $now,
            'updated_at' => $now,
        ));
        if (!empty($update)) {
            $this->db->table('proc_pm_rfq_vendors')->where('id', $rfqVendorId)->update($update);
        }

        $this->logEmail(
            $brandId,
            (int) ($row['sourcing_request_id'] ?? 0),
            (int) ($row['rfq_id'] ?? 0),
            (int) ($row['vendor_id'] ?? 0),
            $vendor,
            (string) ($row['rfq_no'] ?? ''),
            $sent
        );

        return array_merge($sent, array(
            'mail_status' => $sent['success'] ? 'sent' : 'failed',
            'vendor_email' => $vendor['email'] ?? '',
        ));
    }

    // #region agent log
    private function rfqDebugLog($hypothesisId, $location, $message, array $data = array())
    {
        $payload = array(
            'sessionId' => '784a57',
            'hypothesisId' => (string) $hypothesisId,
            'location' => (string) $location,
            'message' => (string) $message,
            'data' => $data,
            'timestamp' => (int) round(microtime(true) * 1000),
        );
        $line = json_encode($payload) . PHP_EOL;
        $root = defined('FCPATH') ? FCPATH : (dirname(__DIR__, 3) . DIRECTORY_SEPARATOR);
        @file_put_contents($root . 'debug-784a57.log', $line, FILE_APPEND);
        $logDir = $root . 'writable' . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'debug-784a57.log', $line, FILE_APPEND);
    }
    // #endregion
}