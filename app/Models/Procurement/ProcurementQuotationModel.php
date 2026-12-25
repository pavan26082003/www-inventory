<?php

namespace App\Models\Procurement;

class ProcurementQuotationModel extends ProcurementWorkflowBaseModel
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

    private function num($value)
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function intValSafe($value)
    {
        return is_numeric($value) ? (int) $value : 0;
    }

    private function makeAttachmentUrl($path)
    {
        $path = trim((string) $path);

        if ($path === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return base_url($path);
    }

    public function quotations($brandId)
    {
        $this->ensureAwardColumns();

        $rows = $this->db->table('proc_pm_quotations q')
            ->select('q.*, sr.request_no, sr.title AS sourcing_title, sr.sourcing_status, rfq.rfq_no, rfq.rfq_title, v.vendor_name, v.email, v.phone')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = q.sourcing_request_id', 'left')
            ->join('proc_pm_rfqs rfq', 'rfq.id = q.rfq_id', 'left')
            ->join('proc_vendors v', 'v.id = q.vendor_id', 'left')
            ->where('q.brand_id', (int) $brandId)
            ->orderBy('q.sourcing_request_id', 'DESC')
            ->orderBy('q.selected_flag', 'DESC')
            ->orderBy('q.comparison_score', 'DESC')
            ->orderBy('q.id', 'DESC')
            ->get()
            ->getResultArray();

        // Auto-score items per request by comparing the same line across all vendor quotations.
        $sourcingIds = array();
        foreach ($rows as $row) {
            $sid = isset($row['sourcing_request_id']) ? (int) $row['sourcing_request_id'] : 0;
            if ($sid > 0) {
                $sourcingIds[$sid] = true;
            }
        }

        foreach (array_keys($sourcingIds) as $sourcingId) {
            try {
                $this->refreshItemScores((int) $sourcingId);
            } catch (\Throwable $e) {
            }
        }

        foreach ($rows as $i => $row) {
            $rows[$i]['items'] = $this->quotationItems((int) $row['id']);

            $attachmentPath = isset($row['attachment_path']) ? $row['attachment_path'] : '';
            $rows[$i]['attachment_url'] = $this->makeAttachmentUrl($attachmentPath);

            if (empty($rows[$i]['submission_type'])) {
                $rows[$i]['submission_type'] = $attachmentPath !== '' ? 'vendor_upload' : 'form';
            }
        }

        return $rows;
    }

    public function quotationItems($quotationId)
    {
        $this->ensureAwardColumns();

        return $this->db->table('proc_pm_quotation_items')
            ->where('quotation_id', (int) $quotationId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function ensureAwardColumns()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            $columns = $this->tableColumns('proc_pm_quotation_items');
            if (!in_array('awarded_flag', $columns, true)) {
                $this->db->query('ALTER TABLE `proc_pm_quotation_items` ADD `awarded_flag` tinyint(1) NOT NULL DEFAULT 0');
                unset($this->columnsCache['proc_pm_quotation_items']);
            }
            if (!in_array('awarded_at', $this->tableColumns('proc_pm_quotation_items'), true)) {
                $this->db->query('ALTER TABLE `proc_pm_quotation_items` ADD `awarded_at` datetime DEFAULT NULL');
                unset($this->columnsCache['proc_pm_quotation_items']);
            }
            if (!in_array('awarded_by_user_id', $this->tableColumns('proc_pm_quotation_items'), true)) {
                $this->db->query('ALTER TABLE `proc_pm_quotation_items` ADD `awarded_by_user_id` int(11) DEFAULT NULL');
                unset($this->columnsCache['proc_pm_quotation_items']);
            }
            if (!in_array('line_comparison_score', $this->tableColumns('proc_pm_quotation_items'), true)) {
                $this->db->query('ALTER TABLE `proc_pm_quotation_items` ADD `line_comparison_score` decimal(10,2) NOT NULL DEFAULT 0');
                unset($this->columnsCache['proc_pm_quotation_items']);
            }
            if (!in_array('line_recommended_flag', $this->tableColumns('proc_pm_quotation_items'), true)) {
                $this->db->query('ALTER TABLE `proc_pm_quotation_items` ADD `line_recommended_flag` tinyint(1) NOT NULL DEFAULT 0');
                unset($this->columnsCache['proc_pm_quotation_items']);
            }
        } catch (\Throwable $e) {
        }
    }

    private function sourcingItemIds($sourcingRequestId)
    {
        $rows = $this->db->table('proc_pm_sourcing_items')
            ->select('id')
            ->where('sourcing_request_id', (int) $sourcingRequestId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $ids = array();
        foreach ($rows as $row) {
            $id = isset($row['id']) ? (int) $row['id'] : 0;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    private function clearAwardsForSourcing($sourcingRequestId, $now)
    {
        $this->ensureAwardColumns();
        $quoteIds = $this->db->table('proc_pm_quotations')
            ->select('id')
            ->where('sourcing_request_id', (int) $sourcingRequestId)
            ->get()
            ->getResultArray();

        $ids = array();
        foreach ($quoteIds as $row) {
            $id = isset($row['id']) ? (int) $row['id'] : 0;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        if (empty($ids)) {
            return;
        }

        $clear = $this->onlyColumns('proc_pm_quotation_items', array(
            'awarded_flag' => 0,
            'awarded_at' => null,
            'awarded_by_user_id' => null,
        ));

        if (!empty($clear)) {
            $this->db->table('proc_pm_quotation_items')
                ->whereIn('quotation_id', $ids)
                ->update($clear);
        }

        $this->db->table('proc_pm_quotations')
            ->where('sourcing_request_id', (int) $sourcingRequestId)
            ->update($this->onlyColumns('proc_pm_quotations', array(
                'selected_flag' => 0,
                'quotation_status' => 'received',
                'selection_note' => null,
                'selected_by_user_id' => null,
                'selected_at' => null,
                'updated_at' => $now
            )));
    }

    /**
     * Award quotation lines across one or more vendors for a sourcing request.
     * Input awards: array of {sourcing_item_id, quotation_item_id} covering every sourcing line exactly once.
     */
    public function awardQuotationLines($user, $input)
    {
        $this->ensureAwardColumns();

        $sourcingId = $this->intValSafe(isset($input['sourcing_request_id']) ? $input['sourcing_request_id'] : 0);
        $note = trim((string) (isset($input['selection_note']) ? $input['selection_note'] : ''));
        $awards = isset($input['awards']) ? $input['awards'] : array();

        if (is_string($awards)) {
            $decoded = json_decode($awards, true);
            if (is_array($decoded)) {
                $awards = $decoded;
            }
        }

        if (!is_array($awards) || empty($awards)) {
            return array('success' => false, 'message' => 'Select an award for each request item.');
        }

        if ($sourcingId <= 0 && !empty($awards[0]['quotation_item_id'])) {
            $probe = $this->db->table('proc_pm_quotation_items qi')
                ->select('q.sourcing_request_id')
                ->join('proc_pm_quotations q', 'q.id = qi.quotation_id', 'inner')
                ->where('qi.id', (int) $awards[0]['quotation_item_id'])
                ->get(1)
                ->getRowArray();
            $sourcingId = isset($probe['sourcing_request_id']) ? (int) $probe['sourcing_request_id'] : 0;
        }

        if ($sourcingId <= 0) {
            return array('success' => false, 'message' => 'Sourcing request is required.');
        }

        $sourcing = $this->db->table('proc_pm_sourcing_requests')
            ->where('id', $sourcingId)
            ->where('brand_id', $this->brandId($user))
            ->get(1)
            ->getRowArray();

        if (empty($sourcing)) {
            return array('success' => false, 'message' => 'Sourcing request not found.');
        }

        $requiredItemIds = $this->sourcingItemIds($sourcingId);
        if (empty($requiredItemIds)) {
            return array('success' => false, 'message' => 'No sourcing items found for this request.');
        }

        $requiredLookup = array_fill_keys($requiredItemIds, true);
        $awardBySourcingItem = array();

        foreach ($awards as $award) {
            $sourcingItemId = $this->intValSafe(isset($award['sourcing_item_id']) ? $award['sourcing_item_id'] : 0);
            $quotationItemId = $this->intValSafe(isset($award['quotation_item_id']) ? $award['quotation_item_id'] : 0);

            if ($sourcingItemId <= 0 || $quotationItemId <= 0) {
                continue;
            }

            if (!isset($requiredLookup[$sourcingItemId])) {
                return array('success' => false, 'message' => 'Award includes an item that is not part of this request.');
            }

            if (isset($awardBySourcingItem[$sourcingItemId])) {
                return array('success' => false, 'message' => 'Each request item can be awarded to only one vendor line.');
            }

            $quoteItem = $this->db->table('proc_pm_quotation_items qi')
                ->select('qi.*, q.id AS quotation_id, q.vendor_id, q.brand_id, q.sourcing_request_id')
                ->join('proc_pm_quotations q', 'q.id = qi.quotation_id', 'inner')
                ->where('qi.id', $quotationItemId)
                ->where('q.brand_id', $this->brandId($user))
                ->get(1)
                ->getRowArray();

            if (empty($quoteItem)) {
                return array('success' => false, 'message' => 'One of the selected quotation lines was not found.');
            }

            if ((int) $quoteItem['sourcing_request_id'] !== $sourcingId) {
                return array('success' => false, 'message' => 'Quotation lines must belong to the same request.');
            }

            $itemSourcingId = isset($quoteItem['sourcing_item_id']) ? (int) $quoteItem['sourcing_item_id'] : 0;
            if ($itemSourcingId > 0 && $itemSourcingId !== $sourcingItemId) {
                return array('success' => false, 'message' => 'Selected quotation line does not match the request item.');
            }

            $qty = $this->num(isset($quoteItem['quoted_qty']) ? $quoteItem['quoted_qty'] : 0);
            $rate = $this->num(isset($quoteItem['unit_price']) ? $quoteItem['unit_price'] : 0);
            if ($qty <= 0 || $rate <= 0) {
                return array('success' => false, 'message' => 'Awarded lines must have quantity and unit price.');
            }

            $awardBySourcingItem[$sourcingItemId] = $quoteItem;
        }

        if (count($awardBySourcingItem) !== count($requiredItemIds)) {
            return array(
                'success' => false,
                'message' => 'Award every request item before saving. Covered '
                    . count($awardBySourcingItem) . ' of ' . count($requiredItemIds) . ' items.'
            );
        }

        $now = $this->now();
        $userId = $this->userId($user);
        $vendorQuoteIds = array();

        $this->db->transStart();
        $this->clearAwardsForSourcing($sourcingId, $now);

        foreach ($awardBySourcingItem as $quoteItem) {
            $qid = (int) $quoteItem['quotation_id'];
            $vendorQuoteIds[$qid] = true;

            $this->db->table('proc_pm_quotation_items')
                ->where('id', (int) $quoteItem['id'])
                ->update($this->onlyColumns('proc_pm_quotation_items', array(
                    'awarded_flag' => 1,
                    'awarded_at' => $now,
                    'awarded_by_user_id' => $userId,
                )));
        }

        $awardedQuoteIds = array_keys($vendorQuoteIds);
        $primaryQuoteId = !empty($awardedQuoteIds) ? (int) $awardedQuoteIds[0] : 0;
        $isSplit = count($awardedQuoteIds) > 1;
        $statusNote = $note !== '' ? $note : ($isSplit
            ? 'Line awards split across ' . count($awardedQuoteIds) . ' vendors.'
            : 'All lines awarded to one quotation.');

        foreach ($awardedQuoteIds as $qid) {
            $quoteItems = $this->quotationItems($qid);
            $awardedCount = 0;
            foreach ($quoteItems as $qi) {
                if (!empty($qi['awarded_flag']) && (int) $qi['awarded_flag'] === 1) {
                    $awardedCount++;
                }
            }
            // Re-read after update in same transaction — use our award set instead
            $awardedOnThisQuote = 0;
            foreach ($awardBySourcingItem as $awardedItem) {
                if ((int) $awardedItem['quotation_id'] === (int) $qid) {
                    $awardedOnThisQuote++;
                }
            }

            $allOnQuote = $awardedOnThisQuote >= count($quoteItems) && count($quoteItems) > 0;
            $qStatus = ($isSplit && !$allOnQuote) ? 'partially_selected' : 'selected';

            $this->db->table('proc_pm_quotations')
                ->where('id', (int) $qid)
                ->update($this->onlyColumns('proc_pm_quotations', array(
                    'selected_flag' => 1,
                    'quotation_status' => $qStatus,
                    'selection_note' => $statusNote,
                    'selected_by_user_id' => $userId,
                    'selected_at' => $now,
                    'updated_at' => $now
                )));
        }

        $this->db->table('proc_pm_sourcing_requests')
            ->where('id', $sourcingId)
            ->update(array(
                'sourcing_status' => 'quotation_selected',
                'selected_quotation_id' => $isSplit ? null : $primaryQuoteId,
                'updated_at' => $now
            ));

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return array('success' => false, 'message' => 'Unable to save line awards.');
        }

        try {
            $this->addActivity(
                $sourcingId,
                'quotation.line_awarded',
                'Quotation lines awarded',
                $statusNote,
                array(
                    'quotation_ids' => $awardedQuoteIds,
                    'award_count' => count($awardBySourcingItem),
                    'split' => $isSplit
                ),
                $userId
            );
        } catch (\Throwable $e) {
        }

        $hasFinance = false;
        try {
            $hasFinance = !empty((new ProcurementDashboardModel())->moduleCaps($user)['has_finance']);
        } catch (\Throwable $e) {
        }

        $data = array(
            'sourcing_request_id' => $sourcingId,
            'quotation_ids' => $awardedQuoteIds,
            'split' => $isSplit,
            'award_count' => count($awardBySourcingItem),
            'po_created' => false,
            'has_finance' => $hasFinance,
        );

        // No Finance (Pro+Inv / Proc-only): awarding the quotation creates the PO and emails the vendor.
        // Brands with Finance still use Send to Finance → ERP approval → PO.
        if (!$hasFinance) {
            try {
                $auto = (new ProcurementFinanceModel())->sendAwardedToFinance($user, $sourcingId);
                if (!empty($auto['success'])) {
                    if (isset($auto['data']) && is_array($auto['data'])) {
                        $data = array_merge($data, $auto['data']);
                    }
                    $data['po_created'] = true;
                    $data['auto_po'] = true;

                    return array(
                        'success' => true,
                        'message' => !empty($auto['message'])
                            ? (string) $auto['message']
                            : 'Quotation awarded. Purchase order generated and emailed to the vendor.',
                        'data' => $data,
                    );
                }

                return array(
                    'success' => true,
                    'message' => ($isSplit
                        ? 'Line awards saved across ' . count($awardedQuoteIds) . ' vendors.'
                        : 'Quotation lines awarded.')
                        . ' Purchase order was not created automatically: '
                        . (string) (!empty($auto['message']) ? $auto['message'] : 'use Approve Award to retry.'),
                    'data' => $data,
                );
            } catch (\Throwable $e) {
                return array(
                    'success' => true,
                    'message' => ($isSplit
                        ? 'Line awards saved across ' . count($awardedQuoteIds) . ' vendors.'
                        : 'Quotation lines awarded.')
                        . ' Purchase order was not created automatically: ' . $e->getMessage(),
                    'data' => $data,
                );
            }
        }

        return array(
            'success' => true,
            'message' => $isSplit
                ? 'Line awards saved across ' . count($awardedQuoteIds) . ' vendors. You can send to Finance now.'
                : 'Quotation lines awarded. You can send to Finance now.',
            'data' => $data,
        );
    }

    public function awardedQuotationIdsForSourcing($sourcingRequestId, $brandId = null)
    {
        $this->ensureAwardColumns();

        $builder = $this->db->table('proc_pm_quotation_items qi')
            ->select('q.id')
            ->join('proc_pm_quotations q', 'q.id = qi.quotation_id', 'inner')
            ->where('q.sourcing_request_id', (int) $sourcingRequestId)
            ->where('qi.awarded_flag', 1)
            ->groupBy('q.id');

        if ($brandId !== null) {
            $builder->where('q.brand_id', (int) $brandId);
        }

        $rows = $builder->get()->getResultArray();
        $ids = array();
        foreach ($rows as $row) {
            $id = isset($row['id']) ? (int) $row['id'] : 0;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    public function publicQuotationData($token)
    {
        $token = trim((string) $token);

        if ($token === '') {
            return array();
        }

        try {
            (new ProcurementVendorModel())->ensureVendorTagColumns();
        } catch (\Throwable $e) {
        }

        $row = $this->db->table('proc_pm_rfq_vendors rv')
            ->select('rv.*, rfq.brand_id, rfq.sourcing_request_id, rfq.rfq_no, rfq.rfq_title, rfq.due_date, rfq.terms, sr.request_no, sr.title AS sourcing_title, sr.delivery_warehouse_id, sr.delivery_warehouse_name, sr.delivery_address, v.id AS master_vendor_id, v.vendor_code, v.vendor_name, v.legal_entity_name, v.email, v.phone, v.gstin, v.gst_registration_type, v.pan_no, v.tax_id, v.msme_udyam_no, v.cin_no, v.trade_license_no, v.payment_terms AS vendor_payment_terms, v.vendor_tag_uid, v.tag_link_mode, v.tag_entity_type, v.city, v.state, v.country, v.address, v.bank_name, v.account_holder_name, v.account_number, v.account_type, v.ifsc_code, v.upi_id, v.bank_branch')
            ->join('proc_pm_rfqs rfq', 'rfq.id = rv.rfq_id', 'left')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = rfq.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = rv.vendor_id', 'left')
            ->where('rv.public_token', $token)
            ->get(1)
            ->getRowArray();

        if (empty($row)) {
            return array();
        }

        if (isset($row['response_status']) && strtolower((string) $row['response_status']) === 'submitted') {
            return array();
        }

        if (!empty($row['token_expires_at']) && strtotime($row['token_expires_at']) < time()) {
            return array();
        }

        if (!empty($row['due_date']) && strtotime($row['due_date'] . ' 23:59:59') < time()) {
            return array();
        }

        $deliveryWarehouseName = trim((string) ($row['delivery_warehouse_name'] ?? ''));
        $deliveryAddress = trim((string) ($row['delivery_address'] ?? ''));
        $snapshotId = 0;

        try {
            if ($this->db->fieldExists('delivery_address_snapshot_id', 'proc_pm_rfqs')) {
                $snapRow = $this->db->table('proc_pm_rfqs')
                    ->select('delivery_address_snapshot_id')
                    ->where('id', (int) ($row['rfq_id'] ?? 0))
                    ->get(1)
                    ->getRowArray();
                $snapshotId = (int) ($snapRow['delivery_address_snapshot_id'] ?? 0);
            }
            if ($snapshotId <= 0 && $this->db->fieldExists('delivery_address_snapshot_id', 'proc_pm_sourcing_requests')) {
                $snapRow = $this->db->table('proc_pm_sourcing_requests')
                    ->select('delivery_address_snapshot_id')
                    ->where('id', (int) ($row['sourcing_request_id'] ?? 0))
                    ->get(1)
                    ->getRowArray();
                $snapshotId = (int) ($snapRow['delivery_address_snapshot_id'] ?? 0);
            }
        } catch (\Throwable $e) {
            $snapshotId = 0;
        }

        if ($snapshotId > 0) {
            try {
                $snapService = new \App\Services\procurement\ProcurementAddressSnapshotService();
                $snapshot = $snapService->getById((int) ($row['brand_id'] ?? 0), $snapshotId);
                if (is_array($snapshot) && !empty($snapshot)) {
                    $safe = $snapService->vendorSafeView($snapshot);
                    if ($deliveryWarehouseName === '' && !empty($safe['location_name'])) {
                        $deliveryWarehouseName = trim((string) $safe['location_name']);
                    }
                    $full = trim((string) ($safe['full_address_text'] ?? ''));
                    if ($full === '') {
                        $parts = array();
                        foreach (array('address_line1', 'address_line2', 'area_locality', 'city', 'district', 'state', 'postal_code', 'country') as $key) {
                            $val = trim((string) ($safe[$key] ?? ''));
                            if ($val !== '') {
                                $parts[] = $val;
                            }
                        }
                        $full = implode(', ', $parts);
                    }
                    if ($deliveryAddress === '' && $full !== '') {
                        $deliveryAddress = $full;
                    }
                    $row['delivery_location'] = $safe;
                }
            } catch (\Throwable $e) {
            }
        }

        // Fallback: if sourcing header has no address, lift unanimous item-level delivery fields.
        if ($deliveryAddress === '' || $deliveryWarehouseName === '') {
            try {
                $sourcingId = (int) ($row['sourcing_request_id'] ?? 0);
                if ($sourcingId > 0 && $this->db->tableExists('proc_pm_sourcing_items')) {
                    $itemRows = $this->db->table('proc_pm_sourcing_items')
                        ->select('delivery_warehouse_name, delivery_address')
                        ->where('sourcing_request_id', $sourcingId)
                        ->get()
                        ->getResultArray();
                    $names = array();
                    $addrs = array();
                    foreach ($itemRows as $it) {
                        $n = trim((string) ($it['delivery_warehouse_name'] ?? ''));
                        $a = trim((string) ($it['delivery_address'] ?? ''));
                        if ($n !== '') {
                            $names[$n] = true;
                        }
                        if ($a !== '') {
                            $addrs[$a] = true;
                        }
                    }
                    if ($deliveryWarehouseName === '' && count($names) === 1) {
                        $nameKeys = array_keys($names);
                        $deliveryWarehouseName = (string) $nameKeys[0];
                    }
                    if ($deliveryAddress === '' && count($addrs) === 1) {
                        $addrKeys = array_keys($addrs);
                        $deliveryAddress = (string) $addrKeys[0];
                    }
                }
            } catch (\Throwable $e) {
                // Keep form usable even if item fallback fails.
            }
        }

        $row['delivery_warehouse_name'] = $deliveryWarehouseName;
        $row['delivery_address'] = $deliveryAddress;
        $row['warehouse_address'] = $deliveryAddress;

        $row['items'] = $this->db->table('proc_pm_rfq_items')
            ->where('rfq_id', (int) $row['rfq_id'])
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();

        return $row;
    }

    private function saveQuotationAttachment($file)
    {
        if (!$file || !method_exists($file, 'isValid') || !$file->isValid()) {
            return array('success' => false, 'message' => 'Please choose a quotation PDF or image file.');
        }

        if ($file->hasMoved()) {
            return array('success' => false, 'message' => 'Uploaded file was already moved. Please upload again.');
        }

        $allowedExtensions = array('pdf', 'jpg', 'jpeg', 'png');
        $extension = strtolower((string) $file->getExtension());

        if (!in_array($extension, $allowedExtensions, true)) {
            return array('success' => false, 'message' => 'Only PDF, JPG, JPEG, or PNG files are allowed.');
        }

        $uploadDir = FCPATH . 'uploads/procurement/quotations';

        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
            return array('success' => false, 'message' => 'Quotation upload folder is not writable.');
        }

        $clientName = $file->getClientName();
        $newName = 'vendor-quotation-' . date('YmdHis') . '-' . $file->getRandomName();

        $file->move($uploadDir, $newName);

        return array(
            'success' => true,
            'path' => 'uploads/procurement/quotations/' . $newName,
            'name' => $clientName
        );
    }

    public function submitPublicQuotation($token, $input, $file = null)
    {
        $data = $this->publicQuotationData($token);

        if (empty($data)) {
            return array('success' => false, 'message' => 'Quotation link is invalid, expired, or already submitted.');
        }

        $requestedMethod = strtolower(trim((string) (isset($input['submit_method']) ? $input['submit_method'] : 'form')));

        if ($requestedMethod !== '' && $requestedMethod !== 'form') {
            return array(
                'success' => false,
                'message' => 'Only secure digital quotation form submission is accepted. Email replies and file uploads are not accepted.'
            );
        }

        $method = 'form';

        $items = isset($input['items']) && is_array($input['items']) ? $input['items'] : array();
        $rfqItemMap = array();

        if (isset($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $serverItem) {
                $rfqItemMap[(int) $serverItem['id']] = $serverItem;
            }
        }

        $attachmentPath = null;
        $attachmentName = null;
        $subtotal = 0;
        $tax = 0;
        $total = 0;

        if ($method === 'form') {
            $deliveryDays = $this->intValSafe(isset($input['delivery_days']) ? $input['delivery_days'] : 0);

            if ($deliveryDays <= 0) {
                return array('success' => false, 'message' => 'Delivery days is required.');
            }

            if (empty($items)) {
                return array('success' => false, 'message' => 'Item-wise quotation details are required.');
            }

            foreach ($items as $it) {
                $rfqItemId = isset($it['rfq_item_id']) ? (int) $it['rfq_item_id'] : 0;

                if ($rfqItemId <= 0 || !isset($rfqItemMap[$rfqItemId])) {
                    continue;
                }

                $qty = $this->num(isset($it['quoted_qty']) ? $it['quoted_qty'] : 0);
                $rate = $this->num(isset($it['unit_price']) ? $it['unit_price'] : 0);

                if ($qty > 0 && $rate > 0) {
                    $subtotal += $qty * $rate;
                }
            }

            if ($subtotal <= 0) {
                return array('success' => false, 'message' => 'Please enter at least one item unit price.');
            }

            $tax = $this->num(isset($input['tax_amount']) ? $input['tax_amount'] : 0);
            $total = $subtotal + $tax;
        }

        $quoteNo = trim((string) (isset($input['quotation_no']) ? $input['quotation_no'] : ''));

        if ($quoteNo === '') {
            $quoteNo = $this->makeNo('VQ');
        }

        $now = $this->now();

        $this->db->transStart();

        $quotationInsert = $this->onlyColumns('proc_pm_quotations', array(
            'brand_id' => isset($data['brand_id']) ? (int) $data['brand_id'] : $this->brandId(null),
            'sourcing_request_id' => (int) $data['sourcing_request_id'],
            'rfq_id' => (int) $data['rfq_id'],
            'rfq_vendor_id' => (int) $data['id'],
            'vendor_id' => (int) $data['vendor_id'],
            'quotation_no' => $quoteNo,
            'valid_until' => !empty($input['valid_until']) ? $input['valid_until'] : null,
            'delivery_days' => $this->intValSafe(isset($input['delivery_days']) ? $input['delivery_days'] : 0),
            'quality_grade' => trim((string) (isset($input['quality_grade']) ? $input['quality_grade'] : 'B')),
            'warranty_months' => $this->intValSafe(isset($input['warranty_months']) ? $input['warranty_months'] : 0),
            'payment_terms' => trim((string) (isset($input['payment_terms']) ? $input['payment_terms'] : (isset($data['vendor_payment_terms']) ? $data['vendor_payment_terms'] : ''))),
            'return_policy' => trim((string) (isset($input['return_policy']) ? $input['return_policy'] : '')),
            'subtotal_amount' => $subtotal,
            'tax_amount' => $tax,
            'total_amount' => $total,
            'comparison_score' => 0,
            'recommended_flag' => 0,
            'selected_flag' => 0,
            'quotation_status' => 'received',
            'submission_type' => 'form',
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'notes' => trim((string) (isset($input['notes']) ? $input['notes'] : '')),
            'submitted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now
        ));

        $this->db->table('proc_pm_quotations')->insert($quotationInsert);
        $quoteId = (int) $this->db->insertID();

        foreach ($items as $it) {
                $rfqItemId = isset($it['rfq_item_id']) ? (int) $it['rfq_item_id'] : 0;

                if ($rfqItemId <= 0 || !isset($rfqItemMap[$rfqItemId])) {
                    continue;
                }

                $serverItem = $rfqItemMap[$rfqItemId];
                $qty = $this->num(isset($it['quoted_qty']) ? $it['quoted_qty'] : 0);
                $rate = $this->num(isset($it['unit_price']) ? $it['unit_price'] : 0);

                if ($qty <= 0 || $rate <= 0) {
                    continue;
                }

                $itemInsert = $this->onlyColumns('proc_pm_quotation_items', array(
                    'quotation_id' => $quoteId,
                    'rfq_item_id' => $rfqItemId,
                    'sourcing_item_id' => isset($serverItem['sourcing_item_id']) ? (int) $serverItem['sourcing_item_id'] : null,
                    'line_no' => isset($serverItem['line_no']) ? (int) $serverItem['line_no'] : 1,
                    'item_code' => isset($serverItem['item_code']) ? $serverItem['item_code'] : null,
                    'item_name' => isset($serverItem['item_name']) ? $serverItem['item_name'] : '',
                    'uom' => isset($serverItem['uom']) ? $serverItem['uom'] : 'Nos',
                    'quoted_qty' => $qty,
                    'unit_price' => $rate,
                    'line_total' => $qty * $rate,
                    'remarks' => isset($it['remarks']) ? $it['remarks'] : null,
                    'created_at' => $now
                ));

                if (!empty($itemInsert)) {
                    $this->db->table('proc_pm_quotation_items')->insert($itemInsert);
                }
            }

        $this->db->table('proc_pm_rfq_vendors')
            ->where('id', (int) $data['id'])
            ->update(array(
                'response_status' => 'submitted',
                'submitted_at' => $now,
                'updated_at' => $now
            ));

        $this->db->table('proc_pm_sourcing_requests')
            ->where('id', (int) $data['sourcing_request_id'])
            ->update(array(
                'sourcing_status' => 'quotation_received',
                'updated_at' => $now
            ));

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return array('success' => false, 'message' => 'Unable to submit quotation.');
        }

        try {
            $this->refreshComparison((int) $data['sourcing_request_id']);
        } catch (\Throwable $e) {
        }

        try {
            $this->addActivity(
                (int) $data['sourcing_request_id'],
                'quotation.received',
                'Vendor quotation received',
                'Vendor submitted structured quotation through the secure digital portal.',
                array(
                    'quotation_id' => $quoteId,
                    'submission_type' => 'form',
                    'attachment_path' => $attachmentPath,
                    'attachment_name' => $attachmentName
                ),
                null
            );
        } catch (\Throwable $e) {
        }

        try {
            $vendorName = trim((string) (isset($data['vendor_name']) ? $data['vendor_name'] : 'Vendor'));
            $requestNo = trim((string) (isset($data['request_no']) ? $data['request_no'] : ''));
            $brandId = isset($data['brand_id']) ? (int) $data['brand_id'] : $this->brandId(null);
            $settings = new ProcurementSettingsModel();
            $settings->notify(
                $brandId,
                'quotation_received',
                'Quotation received',
                $vendorName . ' submitted quotation' . ($quoteNo !== '' ? ' ' . $quoteNo : '') . ($requestNo !== '' ? ' for ' . $requestNo : '') . '.',
                array(
                    'link_page' => 'quotations',
                    'reference_type' => 'quotation',
                    'reference_id' => $quoteId
                )
            );
        } catch (\Throwable $e) {
        }

        return array(
            'success' => true,
            'message' => 'Quotation submitted successfully.',
            'data' => array(
                'quotation_id' => $quoteId,
                'submission_type' => 'form',
                'attachment_path' => $attachmentPath
            )
        );
    }

    public function refreshComparison($sourcingId)
    {
        $this->ensureAwardColumns();

        $sourcingId = (int) $sourcingId;

        if ($sourcingId <= 0) {
            return array('success' => false, 'message' => 'Select sourcing request.');
        }

        $quotes = $this->db->table('proc_pm_quotations q')
            ->select('q.*, v.quality_rating, v.delivery_rating, v.price_rating, v.overall_rating')
            ->join('proc_vendors v', 'v.id = q.vendor_id', 'left')
            ->where('q.sourcing_request_id', $sourcingId)
            ->where('q.quotation_status !=', 'cancelled')
            ->get()
            ->getResultArray();

        if (empty($quotes)) {
            return array('success' => false, 'message' => 'No quotations received yet.');
        }

        $quoteById = array();
        $minAmount = null;
        $minDelivery = null;

        foreach ($quotes as $q) {
            $quoteById[(int) $q['id']] = $q;
            $submissionType = isset($q['submission_type']) ? strtolower((string) $q['submission_type']) : 'form';

            if ($submissionType === 'vendor_upload') {
                continue;
            }

            $amount = (float) $q['total_amount'];
            $delivery = (int) $q['delivery_days'];

            if ($amount > 0 && ($minAmount === null || $amount < $minAmount)) {
                $minAmount = $amount;
            }

            if ($delivery > 0 && ($minDelivery === null || $delivery < $minDelivery)) {
                $minDelivery = $delivery;
            }
        }

        $bestId = 0;
        $bestScore = -1;

        foreach ($quotes as $q) {
            $submissionType = isset($q['submission_type']) ? strtolower((string) $q['submission_type']) : 'form';
            $score = 0;

            if ($submissionType !== 'vendor_upload') {
                $score = $this->scoreQuotationRow($q, $minAmount, $minDelivery);

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestId = (int) $q['id'];
                }
            }

            $this->db->table('proc_pm_quotations')
                ->where('id', (int) $q['id'])
                ->update($this->onlyColumns('proc_pm_quotations', array(
                    'comparison_score' => $score,
                    'recommended_flag' => 0,
                    'updated_at' => $this->now()
                )));
        }

        if ($bestId > 0) {
            $this->db->table('proc_pm_quotations')
                ->where('id', $bestId)
                ->update($this->onlyColumns('proc_pm_quotations', array(
                    'recommended_flag' => 1,
                    'updated_at' => $this->now()
                )));
        }

        $lineScoreResult = $this->refreshItemScores($sourcingId);

        $this->db->table('proc_pm_sourcing_requests')
            ->where('id', $sourcingId)
            ->update(array(
                'sourcing_status' => 'quotation_compared',
                'updated_at' => $this->now()
            ));

        return array(
            'success' => true,
            'message' => $bestId > 0
                ? 'Quotation and item-level comparison refreshed.'
                : 'No structured quotation is available for automatic recommendation.',
            'data' => array(
                'recommended_quotation_id' => $bestId,
                'score' => $bestScore,
                'recommended_item_count' => isset($lineScoreResult['recommended_item_count']) ? $lineScoreResult['recommended_item_count'] : 0
            )
        );
    }

    private function scoreQuotationRow($q, $minAmount, $minDelivery)
    {
        $amount = max((float) $q['total_amount'], 0.01);
        $delivery = max((int) $q['delivery_days'], 1);
        $qualityRating = max((float) (isset($q['quality_rating']) ? $q['quality_rating'] : 3), 0);
        $deliveryRating = max((float) (isset($q['delivery_rating']) ? $q['delivery_rating'] : 3), 0);
        $priceRating = max((float) (isset($q['price_rating']) ? $q['price_rating'] : 3), 0);
        $overallRating = max((float) (isset($q['overall_rating']) ? $q['overall_rating'] : 3), 0);

        $priceScore = $minAmount ? min(40, ($minAmount / $amount) * 40) : 0;
        $deliveryScore = $minDelivery ? min(20, ($minDelivery / $delivery) * 20) : 0;
        $ratingScore = min(20, (($qualityRating + $deliveryRating + $priceRating + $overallRating) / 20) * 20);
        $grade = strtoupper((string) (isset($q['quality_grade']) ? $q['quality_grade'] : ''));
        $qualityScore = $grade === 'A' ? 10 : ($grade === 'B' ? 7 : 4);
        $warrantyScore = min(10, ((int) (isset($q['warranty_months']) ? $q['warranty_months'] : 0) / 12) * 10);

        return round($priceScore + $deliveryScore + $ratingScore + $qualityScore + $warrantyScore, 2);
    }

    /**
     * Compare the same request item across all vendor quotations and store line scores.
     * Group key: sourcing_item_id, with fallback to item_code / item_name.
     */
    public function refreshItemScores($sourcingId)
    {
        $this->ensureAwardColumns();
        $sourcingId = (int) $sourcingId;

        if ($sourcingId <= 0) {
            return array('recommended_item_count' => 0);
        }

        $quotes = $this->db->table('proc_pm_quotations q')
            ->select('q.id, q.delivery_days, q.quality_grade, q.warranty_months, q.submission_type, q.vendor_id')
            ->where('q.sourcing_request_id', $sourcingId)
            ->where('q.quotation_status !=', 'cancelled')
            ->get()
            ->getResultArray();

        if (empty($quotes)) {
            return array('recommended_item_count' => 0);
        }

        $quoteIds = array();
        $minDelivery = null;
        foreach ($quotes as $q) {
            $quoteIds[] = (int) $q['id'];
            $delivery = (int) (isset($q['delivery_days']) ? $q['delivery_days'] : 0);
            if ($delivery > 0 && ($minDelivery === null || $delivery < $minDelivery)) {
                $minDelivery = $delivery;
            }
        }

        $items = $this->db->table('proc_pm_quotation_items qi')
            ->select('qi.*, q.delivery_days, q.quality_grade, q.warranty_months, q.submission_type, q.vendor_id, v.quality_rating, v.delivery_rating, v.price_rating, v.overall_rating, v.vendor_name')
            ->join('proc_pm_quotations q', 'q.id = qi.quotation_id', 'inner')
            ->join('proc_vendors v', 'v.id = q.vendor_id', 'left')
            ->where('q.sourcing_request_id', $sourcingId)
            ->where('q.quotation_status !=', 'cancelled')
            ->whereIn('qi.quotation_id', $quoteIds)
            ->orderBy('qi.id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($items)) {
            return array('recommended_item_count' => 0);
        }

        $byItemKey = array();
        foreach ($items as $item) {
            $submissionType = isset($item['submission_type']) ? strtolower((string) $item['submission_type']) : 'form';
            if ($submissionType === 'vendor_upload') {
                continue;
            }

            $unitPrice = $this->num(isset($item['unit_price']) ? $item['unit_price'] : 0);
            $qty = $this->num(isset($item['quoted_qty']) ? $item['quoted_qty'] : 0);
            if ($unitPrice <= 0 || $qty <= 0) {
                continue;
            }

            $sid = isset($item['sourcing_item_id']) ? (int) $item['sourcing_item_id'] : 0;
            $code = strtolower(trim((string) (isset($item['item_code']) ? $item['item_code'] : '')));
            $name = strtolower(trim((string) (isset($item['item_name']) ? $item['item_name'] : '')));

            if ($sid > 0) {
                $key = 'sid:' . $sid;
            } elseif ($code !== '') {
                $key = 'code:' . $code;
            } elseif ($name !== '') {
                $key = 'name:' . $name;
            } else {
                continue;
            }

            if (!isset($byItemKey[$key])) {
                $byItemKey[$key] = array();
            }
            $byItemKey[$key][] = $item;
        }

        // Reset scores for this request's quote items
        $this->db->table('proc_pm_quotation_items')
            ->whereIn('quotation_id', $quoteIds)
            ->update($this->onlyColumns('proc_pm_quotation_items', array(
                'line_comparison_score' => 0,
                'line_recommended_flag' => 0
            )));

        $recommendedCount = 0;

        foreach ($byItemKey as $lineOptions) {
            $minUnitPrice = null;
            foreach ($lineOptions as $opt) {
                $price = $this->num(isset($opt['unit_price']) ? $opt['unit_price'] : 0);
                if ($price > 0 && ($minUnitPrice === null || $price < $minUnitPrice)) {
                    $minUnitPrice = $price;
                }
            }

            $bestLineId = 0;
            $bestLineScore = -1;
            $scores = array();

            foreach ($lineOptions as $opt) {
                $unitPrice = max($this->num(isset($opt['unit_price']) ? $opt['unit_price'] : 0), 0.01);
                $delivery = max((int) (isset($opt['delivery_days']) ? $opt['delivery_days'] : 0), 1);
                $qualityRating = max((float) (isset($opt['quality_rating']) ? $opt['quality_rating'] : 3), 0);
                $deliveryRating = max((float) (isset($opt['delivery_rating']) ? $opt['delivery_rating'] : 3), 0);
                $priceRating = max((float) (isset($opt['price_rating']) ? $opt['price_rating'] : 3), 0);
                $overallRating = max((float) (isset($opt['overall_rating']) ? $opt['overall_rating'] : 3), 0);

                $priceScore = $minUnitPrice ? min(40, ($minUnitPrice / $unitPrice) * 40) : 0;
                $deliveryScore = $minDelivery ? min(20, ($minDelivery / $delivery) * 20) : 0;
                $ratingScore = min(20, (($qualityRating + $deliveryRating + $priceRating + $overallRating) / 20) * 20);
                $grade = strtoupper((string) (isset($opt['quality_grade']) ? $opt['quality_grade'] : ''));
                $qualityScore = $grade === 'A' ? 10 : ($grade === 'B' ? 7 : 4);
                $warrantyScore = min(10, ((int) (isset($opt['warranty_months']) ? $opt['warranty_months'] : 0) / 12) * 10);
                $score = round($priceScore + $deliveryScore + $ratingScore + $qualityScore + $warrantyScore, 2);

                $scores[(int) $opt['id']] = $score;

                if ($score > $bestLineScore) {
                    $bestLineScore = $score;
                    $bestLineId = (int) $opt['id'];
                }
            }

            foreach ($scores as $itemId => $score) {
                $payload = $this->onlyColumns('proc_pm_quotation_items', array(
                    'line_comparison_score' => $score,
                    'line_recommended_flag' => ((int) $itemId === $bestLineId) ? 1 : 0
                ));

                if (!empty($payload)) {
                    $this->db->table('proc_pm_quotation_items')
                        ->where('id', (int) $itemId)
                        ->update($payload);
                }
            }

            if ($bestLineId > 0) {
                $recommendedCount++;
            }
        }

        return array('recommended_item_count' => $recommendedCount);
    }

    public function autoChooseBestQuotation($user, $sourcingId)
    {
        $this->refreshComparison((int) $sourcingId);

        $quote = $this->db->table('proc_pm_quotations')
            ->where('sourcing_request_id', (int) $sourcingId)
            ->where('quotation_status !=', 'cancelled')
            ->groupStart()
                ->where('submission_type !=', 'vendor_upload')
                ->orWhere('submission_type IS NULL', null, false)
            ->groupEnd()
            ->orderBy('comparison_score', 'DESC')
            ->orderBy('total_amount', 'ASC')
            ->get(1)
            ->getRowArray();

        if (!$quote) {
            return array('success' => false, 'message' => 'No structured quotation is available for auto selection.');
        }

        return $this->chooseQuotation($user, array(
            'quotation_id' => (int) $quote['id'],
            'selection_note' => 'Auto selected based on comparison score.'
        ));
    }

    public function chooseQuotation($user, $input)
    {
        $this->ensureAwardColumns();

        $quoteId = $this->intValSafe(isset($input['quotation_id']) ? $input['quotation_id'] : 0);
        $note = trim((string) (isset($input['selection_note']) ? $input['selection_note'] : ''));

        if ($quoteId <= 0) {
            return array('success' => false, 'message' => 'Select quotation.');
        }

        $quote = $this->db->table('proc_pm_quotations')
            ->where('id', $quoteId)
            ->where('brand_id', $this->brandId($user))
            ->get(1)
            ->getRowArray();

        if (empty($quote)) {
            return array('success' => false, 'message' => 'Quotation not found.');
        }

        $sourcingId = (int) $quote['sourcing_request_id'];
        $requiredItemIds = $this->sourcingItemIds($sourcingId);
        $quoteItems = $this->quotationItems($quoteId);
        $awards = array();
        $covered = array();

        foreach ($quoteItems as $qi) {
            $sourcingItemId = isset($qi['sourcing_item_id']) ? (int) $qi['sourcing_item_id'] : 0;
            $qty = $this->num(isset($qi['quoted_qty']) ? $qi['quoted_qty'] : 0);
            $rate = $this->num(isset($qi['unit_price']) ? $qi['unit_price'] : 0);

            if ($sourcingItemId <= 0 || $qty <= 0 || $rate <= 0) {
                continue;
            }

            $awards[] = array(
                'sourcing_item_id' => $sourcingItemId,
                'quotation_item_id' => (int) $qi['id']
            );
            $covered[$sourcingItemId] = true;
        }

        if (!empty($requiredItemIds) && count($covered) < count($requiredItemIds)) {
            return array(
                'success' => false,
                'message' => 'This quotation covers only ' . count($covered) . ' of ' . count($requiredItemIds)
                    . ' items. Use line awards to select vendors per item, or pick a quotation that covers all lines.'
            );
        }

        if (empty($awards)) {
            return array('success' => false, 'message' => 'Quotation has no priced item lines to award.');
        }

        return $this->awardQuotationLines($user, array(
            'sourcing_request_id' => $sourcingId,
            'selection_note' => $note !== '' ? $note : 'Selected entire quotation.',
            'awards' => $awards
        ));
    }
}
