<?php

namespace App\Models\Procurement;

class ProcurementFinanceModel extends ProcurementWorkflowBaseModel
{
    private $columnsCache = array();

    private function tableColumns($table, $erp = false)
    {
        $key = ($erp ? 'erp:' : 'proc:') . $table;

        if (isset($this->columnsCache[$key])) {
            return $this->columnsCache[$key];
        }

        try {
            $db = $erp ? $this->erpDb : $this->db;
            $this->columnsCache[$key] = $db->getFieldNames($table);
        } catch (\Throwable $e) {
            $this->columnsCache[$key] = array();
        }

        return $this->columnsCache[$key];
    }

    private function onlyColumns($table, $data, $erp = false)
    {
        $columns = $this->tableColumns($table, $erp);
        $clean = array();

        foreach ($data as $key => $value) {
            if (in_array($key, $columns, true)) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    private function numberValue($value)
    {
        return is_numeric($value) ? (float)$value : 0;
    }

    private function intValue($value)
    {
        return is_numeric($value) ? (int)$value : 0;
    }

    private function decodeJson($json)
    {
        $json = trim((string)$json);

        if ($json === '') {
            return array();
        }

        $data = json_decode($json, true);
        return is_array($data) ? $data : array();
    }

    private function attachmentUrl($path)
    {
        $path = trim((string)$path);

        if ($path === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return base_url($path);
    }

    private function settingsConfig($brandId)
    {
        try {
            $settings = new ProcurementSettingsModel();
            return $settings->financeConfig((int)$brandId);
        } catch (\Throwable $e) {
        }

        return array(
            'company_name' => 'Your Company',
            'brand_id' => (int)$brandId,
            'currency_code' => 'INR',
            'target_module' => 'finance',
            'approval_category' => 'purchase_approval',
            'submission_policy' => 'Secure portal form submission only.'
        );
    }

    private function quotationItemsForPayload($quotationId, $awardedOnly = false)
    {
        try {
            $builder = $this->db->table('proc_pm_quotation_items')
                ->where('quotation_id', (int)$quotationId);

            if ($awardedOnly) {
                $columns = $this->tableColumns('proc_pm_quotation_items');
                if (in_array('awarded_flag', $columns, true)) {
                    $builder->where('awarded_flag', 1);
                }
            }

            return $builder
                ->orderBy('line_no', 'ASC')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function quotationHasAwards($quotationId)
    {
        try {
            $columns = $this->tableColumns('proc_pm_quotation_items');
            if (!in_array('awarded_flag', $columns, true)) {
                return false;
            }

            $row = $this->db->table('proc_pm_quotation_items')
                ->select('id')
                ->where('quotation_id', (int)$quotationId)
                ->where('awarded_flag', 1)
                ->get(1)
                ->getRowArray();

            return !empty($row);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function awardedAmountForQuotation($quotationId)
    {
        $items = $this->quotationItemsForPayload($quotationId, true);
        $total = 0.0;
        $tax = 0.0;

        foreach ($items as $item) {
            $total += $this->numberValue(isset($item['line_total']) ? $item['line_total'] : 0);
            $tax += $this->numberValue(isset($item['tax_amount']) ? $item['tax_amount'] : 0);
        }

        return array(
            'items' => $items,
            'subtotal' => round($total, 2),
            'tax' => round($tax, 2),
            'total' => round($total + $tax, 2)
        );
    }

    private function publicBaseUrl()
    {
        try {
            $cfg = new \Config\ProcurementEmail();
            if (isset($cfg->publicBaseUrl) && trim((string)$cfg->publicBaseUrl) !== '') {
                return rtrim(trim((string)$cfg->publicBaseUrl), '/');
            }
        } catch (\Throwable $e) {
        }

        return rtrim(site_url(), '/');
    }

    public function financeHandoffs($brandId)
    {
        $brandId = (int)$brandId;

        // Keep Procurement in sync with Finance decisions stored only in erp_db.
        try {
            $this->syncFinanceStatusesFromErp(array('brand_id' => $brandId), $brandId);
        } catch (\Throwable $e) {
        }

        $poColumns = $this->tableColumns('proc_pm_purchase_orders');
        $select = array(
            'fh.*',
            'q.quotation_no',
            'q.total_amount AS quotation_total_amount',
            'q.subtotal_amount AS quotation_subtotal_amount',
            'q.tax_amount AS quotation_tax_amount',
            'q.submission_type',
            'q.attachment_path',
            'q.attachment_name',
            'q.payment_terms',
            'q.delivery_days',
            'sr.request_no',
            'sr.title AS sourcing_title',
            'v.vendor_name',
            'v.email AS vendor_email',
            'p.id AS po_id',
            'p.po_no',
            'p.po_status',
            'p.total_amount AS po_total_amount',
            'p.vendor_send_status',
            'p.inventory_send_status',
            'p.vendor_sent_at',
            'p.inventory_sent_at'
        );

        if (in_array('vendor_accept_status', $poColumns, true)) {
            $select[] = 'p.vendor_accept_status AS po_vendor_accept_status';
        }
        if (in_array('vendor_accept_note', $poColumns, true)) {
            $select[] = 'p.vendor_accept_note AS po_vendor_accept_note';
        }
        if (in_array('vendor_accepted_at', $poColumns, true)) {
            $select[] = 'p.vendor_accepted_at AS po_vendor_accepted_at';
        }
        if (in_array('erp_inventory_request_id', $poColumns, true)) {
            $select[] = 'p.erp_inventory_request_id AS po_erp_inventory_request_id';
        }

        $rows = $this->db->table('proc_pm_finance_handoffs fh')
            ->select(implode(', ', $select))
            ->join('proc_pm_quotations q', 'q.id = fh.quotation_id', 'left')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = fh.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = fh.vendor_id', 'left')
            ->join('proc_pm_purchase_orders p', 'p.finance_handoff_id = fh.id', 'left')
            ->where('fh.brand_id', $brandId)
            ->orderBy('fh.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as $i => $row) {
            $rows[$i]['quotation_attachment_url'] = $this->attachmentUrl(isset($row['attachment_path']) ? $row['attachment_path'] : '');

            $erpRequestId = (int) (isset($row['erp_finance_request_id']) ? $row['erp_finance_request_id'] : 0);
            $rows[$i]['erp_status'] = $this->erpRequestStatus($erpRequestId);

            if ($erpRequestId > 0) {
                try {
                    $bridge = $this->erpBridgeFinanceStatus($erpRequestId, 'proc_pm_finance_handoff', (int) (isset($row['id']) ? $row['id'] : 0));

                    if (!empty($bridge['finance_status'])) {
                        $rows[$i]['finance_status'] = $bridge['finance_status'];
                    }

                    if (!empty($bridge['erp'])) {
                        $rows[$i]['erp_status'] = $bridge['erp'];
                    }

                    $rows[$i]['erp_finance_bridge'] = $bridge;
                } catch (\Throwable $e) {
                }
            }

            $rows[$i]['finance_payload'] = $this->financePayloadForHandoffRow($rows[$i]);
        }

        return $rows;
    }

    private function financePayloadForHandoffRow(array $row)
    {
        $payload = array();
        $bridge = isset($row['erp_finance_bridge']) && is_array($row['erp_finance_bridge']) ? $row['erp_finance_bridge'] : array();

        foreach (array('outbound_mir', 'inbound_mir') as $mirKey) {
            if (empty($bridge[$mirKey]['payload_json'])) {
                continue;
            }

            $decoded = $this->decodeArrayJson($bridge[$mirKey]['payload_json']);
            if (!empty($decoded)) {
                $payload = $decoded;
                break;
            }
        }

        $hasPricedItems = false;
        if (!empty($payload['items']) && is_array($payload['items'])) {
            foreach ($payload['items'] as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $unitPrice = isset($item['unit_price']) ? (float) $item['unit_price'] : 0;
                $lineTotal = isset($item['line_total']) ? (float) $item['line_total'] : 0;
                if ($unitPrice > 0 || $lineTotal > 0) {
                    $hasPricedItems = true;
                    break;
                }
            }
        }

        if (!$hasPricedItems && (int) ($row['quotation_id'] ?? 0) > 0) {
            $quote = array(
                'id' => (int) $row['quotation_id'],
                'brand_id' => (int) ($row['brand_id'] ?? 0),
                'sourcing_request_id' => (int) ($row['sourcing_request_id'] ?? 0),
                'vendor_id' => (int) ($row['vendor_id'] ?? 0),
                'vendor_name' => isset($row['vendor_name']) ? $row['vendor_name'] : '',
                'email' => isset($row['vendor_email']) ? $row['vendor_email'] : '',
                'quotation_no' => isset($row['quotation_no']) ? $row['quotation_no'] : '',
                'total_amount' => isset($row['quotation_total_amount']) ? $row['quotation_total_amount'] : ($row['amount'] ?? 0),
                'subtotal_amount' => isset($row['quotation_subtotal_amount']) ? $row['quotation_subtotal_amount'] : 0,
                'tax_amount' => isset($row['quotation_tax_amount']) ? $row['quotation_tax_amount'] : 0,
                'payment_terms' => isset($row['payment_terms']) ? $row['payment_terms'] : '',
                'request_no' => isset($row['request_no']) ? $row['request_no'] : '',
                'sourcing_title' => isset($row['sourcing_title']) ? $row['sourcing_title'] : '',
                'submission_type' => isset($row['submission_type']) ? $row['submission_type'] : 'form',
            );

            $payload = $this->quotePayload(
                $quote,
                (int) ($row['id'] ?? 0),
                isset($row['handoff_no']) ? (string) $row['handoff_no'] : ''
            );
        }

        if (!isset($payload['amount']) || (float) $payload['amount'] <= 0) {
            $payload['amount'] = isset($row['amount']) ? (float) $row['amount'] : 0;
        }

        if ((!isset($payload['payment_terms']) || trim((string) $payload['payment_terms']) === '')
            && isset($payload['commercials']['payment_terms'])
            && trim((string) $payload['commercials']['payment_terms']) !== '') {
            $payload['payment_terms'] = $payload['commercials']['payment_terms'];
        }

        if ((!isset($payload['tax_amount']) || (float) $payload['tax_amount'] <= 0)
            && isset($payload['commercials']['tax_amount'])) {
            $payload['tax_amount'] = (float) $payload['commercials']['tax_amount'];
        }

        return is_array($payload) ? $payload : array();
    }

    public function countByStatus($brandId, $status)
    {
        $status = strtolower(trim((string) $status));
        $count = 0;

        foreach ($this->financeHandoffs((int) $brandId) as $row) {
            $rowStatus = strtolower(trim((string) (isset($row['finance_status']) ? $row['finance_status'] : 'pending')));

            if ($rowStatus === $status) {
                $count++;
            }
        }

        return $count;
    }

    private function erpRequestStatus($erpRequestId)
    {
        $erpRequestId = (int)$erpRequestId;

        if ($erpRequestId <= 0) {
            return array();
        }

        try {
            $row = $this->erpDb->table('erp_requests')
                ->select('id, request_no, request_status, approval_status, fulfillment_status, response_payload_json, updated_at')
                ->where('id', $erpRequestId)
                ->get(1)
                ->getRowArray();

            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function enrichQuoteVendorTags(array $quote)
    {
        $vendorId = isset($quote['vendor_id']) ? (int) $quote['vendor_id'] : 0;
        if ($vendorId <= 0) {
            return $quote;
        }

        try {
            $vendor = $this->db->table('proc_vendors')->where('id', $vendorId)->get(1)->getRowArray();
            if (!empty($vendor)) {
                $quote['vendor_tag_uid'] = isset($vendor['vendor_tag_uid']) ? $vendor['vendor_tag_uid'] : null;
                $quote['tag_link_mode'] = isset($vendor['tag_link_mode']) ? $vendor['tag_link_mode'] : 'standalone';
                $quote['tag_entity_type'] = isset($vendor['tag_entity_type']) ? $vendor['tag_entity_type'] : null;
            }
        } catch (\Throwable $e) {
        }

        return $quote;
    }

    private function applyManualFinanceApproval($handoffId, $now)
    {
        $update = $this->onlyColumns('proc_pm_finance_handoffs', array(
            'finance_status' => 'manual_approved',
            'finance_note' => 'Procurement local approval (Finance module not connected).',
            'updated_at' => $now,
        ));

        if (!empty($update) && (int) $handoffId > 0) {
            $this->db->table('proc_pm_finance_handoffs')->where('id', (int) $handoffId)->update($update);
        }
    }

    private function financeDispatchPolicyForUser($user)
    {
        return $this->integrationService()->financeDispatchPolicy($this->procurementContext($user));
    }

    private function quotePayload($quote, $handoffId, $handoffNo)
    {
        $quote = $this->enrichQuoteVendorTags($quote);
        $attachmentPath = isset($quote['attachment_path']) ? (string)$quote['attachment_path'] : '';
        $attachmentName = isset($quote['attachment_name']) ? (string)$quote['attachment_name'] : '';
        $submissionType = isset($quote['submission_type']) ? (string)$quote['submission_type'] : 'form';
        $brandId = isset($quote['brand_id']) ? (int)$quote['brand_id'] : 0;
        $settings = $this->settingsConfig($brandId);
        $quotationId = isset($quote['id']) ? (int)$quote['id'] : 0;
        $useAwards = $this->quotationHasAwards($quotationId);
        $items = $this->quotationItemsForPayload($quotationId, $useAwards);
        $awardedTotals = $useAwards ? $this->awardedAmountForQuotation($quotationId) : null;

        $structuredItems = array();
        foreach ($items as $item) {
            $structuredItems[] = array(
                'quotation_item_id' => isset($item['id']) ? (int)$item['id'] : 0,
                'rfq_item_id' => isset($item['rfq_item_id']) ? (int)$item['rfq_item_id'] : 0,
                'sourcing_item_id' => isset($item['sourcing_item_id']) ? (int)$item['sourcing_item_id'] : 0,
                'line_no' => isset($item['line_no']) ? (int)$item['line_no'] : 1,
                'item_code' => isset($item['item_code']) ? $item['item_code'] : null,
                'item_name' => isset($item['item_name']) ? $item['item_name'] : '',
                'uom' => isset($item['uom']) ? $item['uom'] : 'Nos',
                'quoted_qty' => isset($item['quoted_qty']) ? (float)$item['quoted_qty'] : 0,
                'unit_price' => isset($item['unit_price']) ? (float)$item['unit_price'] : 0,
                'line_total' => isset($item['line_total']) ? (float)$item['line_total'] : 0,
                'remarks' => isset($item['remarks']) ? $item['remarks'] : null,
                'awarded' => !empty($item['awarded_flag'])
            );
        }

        $amount = $awardedTotals !== null
            ? (float)$awardedTotals['total']
            : (float)(isset($quote['total_amount']) ? $quote['total_amount'] : 0);
        $subtotal = $awardedTotals !== null
            ? (float)$awardedTotals['subtotal']
            : (isset($quote['subtotal_amount']) ? (float)$quote['subtotal_amount'] : 0);
        $taxAmount = $awardedTotals !== null
            ? (float)$awardedTotals['tax']
            : (isset($quote['tax_amount']) ? (float)$quote['tax_amount'] : 0);

        return array(
            'source_module' => 'procurement',
            'target_module' => isset($settings['target_module']) ? $settings['target_module'] : 'finance',
            'request_type' => 'procurement_finance_approval',
            'finance_category' => isset($settings['approval_category']) ? $settings['approval_category'] : 'purchase_approval',
            'handoff_id' => (int)$handoffId,
            'handoff_no' => $handoffNo,
            'brand_id' => $brandId,
            'sender_company_name' => isset($settings['company_name']) ? $settings['company_name'] : 'Your Company',
            'sourcing_request_id' => (int)$quote['sourcing_request_id'],
            'request_no' => isset($quote['request_no']) ? $quote['request_no'] : null,
            'request_title' => isset($quote['sourcing_title']) ? $quote['sourcing_title'] : null,
            'quotation_id' => (int)$quote['id'],
            'quotation_no' => isset($quote['quotation_no']) ? $quote['quotation_no'] : null,
            'vendor_id' => (int)$quote['vendor_id'],
            'vendor_name' => isset($quote['vendor_name']) ? $quote['vendor_name'] : null,
            'vendor_email' => isset($quote['vendor_email']) ? $quote['vendor_email'] : (isset($quote['email']) ? $quote['email'] : null),
            'vendor_tag_uid' => isset($quote['vendor_tag_uid']) ? $quote['vendor_tag_uid'] : null,
            'vendor_tag_link_mode' => isset($quote['tag_link_mode']) ? $quote['tag_link_mode'] : null,
            'amount' => $amount,
            'currency_code' => isset($settings['currency_code']) ? $settings['currency_code'] : 'INR',
            'submission_type' => $submissionType,
            'submission_channel' => 'SECURE_DIGITAL_RFQ_PORTAL',
            'submission_policy' => isset($settings['submission_policy']) ? $settings['submission_policy'] : '',
            'award_mode' => $useAwards ? 'line_awarded' : 'full_quotation',
            'quote_intake_rule' => array(
                'accepted_channel' => 'secure_online_form',
                'email_replies_accepted' => false,
                'document_attachments_accepted' => false,
                'manual_file_upload_enabled' => false
            ),
            'quotation_document' => array(
                'available' => false,
                'path' => '',
                'url' => '',
                'name' => '',
                'legacy_path' => $attachmentPath,
                'legacy_name' => $attachmentName,
                'legacy_url' => $this->attachmentUrl($attachmentPath)
            ),
            'commercials' => array(
                'subtotal_amount' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $amount,
                'delivery_days' => isset($quote['delivery_days']) ? (int)$quote['delivery_days'] : 0,
                'quality_grade' => isset($quote['quality_grade']) ? $quote['quality_grade'] : null,
                'warranty_months' => isset($quote['warranty_months']) ? (int)$quote['warranty_months'] : 0,
                'payment_terms' => isset($quote['payment_terms']) ? $quote['payment_terms'] : null,
                'return_policy' => isset($quote['return_policy']) ? $quote['return_policy'] : null,
                'notes' => isset($quote['notes']) ? $quote['notes'] : null
            ),
            'items' => $structuredItems
        );
    }


    private function financeQuoteRow($user, $quotationId)
    {
        $srColumns = $this->tableColumns('proc_pm_sourcing_requests');
        $vendorColumns = $this->tableColumns('proc_vendors');

        $select = array('q.*');

        if (in_array('request_no', $srColumns, true)) {
            $select[] = 'sr.request_no AS request_no';
        }
        if (in_array('title', $srColumns, true)) {
            $select[] = 'sr.title AS sourcing_title';
        }
        if (in_array('erp_request_id', $srColumns, true)) {
            $select[] = 'sr.erp_request_id AS erp_request_id';
        }
        if (in_array('branch_id', $srColumns, true)) {
            $select[] = 'sr.branch_id AS branch_id';
        }
        if (in_array('department_id', $srColumns, true)) {
            $select[] = 'sr.department_id AS department_id';
        }
        if (in_array('required_date', $srColumns, true)) {
            $select[] = 'sr.required_date AS required_date';
        }
        if (in_array('vendor_name', $vendorColumns, true)) {
            $select[] = 'v.vendor_name AS vendor_name';
        }
        if (in_array('email', $vendorColumns, true)) {
            $select[] = 'v.email AS vendor_email';
        }

        return $this->db->table('proc_pm_quotations q')
            ->select(implode(', ', $select))
            ->join('proc_pm_sourcing_requests sr', 'sr.id = q.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = q.vendor_id', 'left')
            ->where('q.id', (int)$quotationId)
            ->where('q.brand_id', $this->brandId($user))
            ->get(1)
            ->getRowArray();
    }

    private function businessRequestNo($row)
    {
        if (!is_array($row)) {
            return '';
        }

        foreach (array('parent_request_no', 'request_no', 'source_reference_no', 'inventory_request_no') as $key) {
            if (!empty($row[$key])) {
                return trim((string)$row[$key]);
            }
        }

        foreach (array('source_payload_json', 'request_payload_json') as $jsonKey) {
            if (!empty($row[$jsonKey])) {
                $payload = json_decode((string)$row[$jsonKey], true);
                if (is_array($payload)) {
                    foreach (array('parent_request_no', 'request_no', 'source_request_no', 'inventory_request_no') as $key) {
                        if (!empty($payload[$key])) {
                            return trim((string)$payload[$key]);
                        }
                    }
                }
            }
        }

        return '';
    }

    private function originalErpRequestId($user, $row, $requestNo = '')
    {
        if (is_array($row) && !empty($row['erp_request_id'])) {
            return (int)$row['erp_request_id'];
        }

        // Fallback: sourcing request may already be linked after Create Request / prior send.
        if (is_array($row) && !empty($row['sourcing_request_id'])) {
            try {
                $sr = $this->db->table('proc_pm_sourcing_requests')
                    ->select('erp_request_id')
                    ->where('id', (int) $row['sourcing_request_id'])
                    ->get(1)
                    ->getRowArray();
                if (!empty($sr['erp_request_id'])) {
                    return (int) $sr['erp_request_id'];
                }
            } catch (\Throwable $e) {
            }
        }

        $requestNo = trim((string)$requestNo);
        if ($requestNo === '') {
            $requestNo = $this->businessRequestNo($row);
        }

        if ($requestNo === '') {
            return 0;
        }

        try {
            $found = $this->erpDb->table('erp_requests')
                ->select('id')
                ->where('brand_id', $this->brandId($user))
                ->where('request_no', $requestNo)
                ->get(1)
                ->getRowArray();

            return !empty($found['id']) ? (int)$found['id'] : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function markSourcingFinancePending($sourcingId, $now)
    {
        $sourcingId = (int)$sourcingId;

        if ($sourcingId <= 0) {
            return;
        }

        $update = $this->onlyColumns('proc_pm_sourcing_requests', array(
            'sourcing_status' => 'finance_pending',
            'finance_status' => 'pending',
            'updated_at' => $now
        ));

        if (empty($update)) {
            return;
        }

        try {
            $this->db->table('proc_pm_sourcing_requests')
                ->where('id', $sourcingId)
                ->update($update);
        } catch (\Throwable $e) {
        }
    }

    /**
     * No-Finance tenants: after local award approval, unlock PO generation
     * (do not leave sourcing stuck on finance_pending).
     */
    private function markSourcingLocallyApproved($sourcingId, $now)
    {
        $sourcingId = (int)$sourcingId;

        if ($sourcingId <= 0) {
            return;
        }

        $update = $this->onlyColumns('proc_pm_sourcing_requests', array(
            'sourcing_status' => 'finance_approved',
            'finance_status' => 'approved',
            'updated_at' => $now
        ));

        if (empty($update)) {
            return;
        }

        try {
            $this->db->table('proc_pm_sourcing_requests')
                ->where('id', $sourcingId)
                ->update($update);
        } catch (\Throwable $e) {
        }
    }

    public function sendAwardedToFinance($user, $sourcingRequestId)
    {
        $sourcingRequestId = (int)$sourcingRequestId;
        if ($sourcingRequestId <= 0) {
            return array('success' => false, 'message' => 'Sourcing request is required.');
        }

        try {
            (new ProcurementQuotationModel())->ensureAwardColumns();
        } catch (\Throwable $e) {
        }

        $quoteModel = new ProcurementQuotationModel();
        $quoteIds = $quoteModel->awardedQuotationIdsForSourcing($sourcingRequestId, $this->brandId($user));

        if (empty($quoteIds)) {
            // Fall back to selected quotations without award flags (legacy)
            $selected = $this->db->table('proc_pm_quotations')
                ->select('id')
                ->where('sourcing_request_id', $sourcingRequestId)
                ->where('brand_id', $this->brandId($user))
                ->groupStart()
                    ->where('selected_flag', 1)
                    ->orWhere('quotation_status', 'selected')
                    ->orWhere('quotation_status', 'partially_selected')
                ->groupEnd()
                ->get()
                ->getResultArray();

            foreach ($selected as $row) {
                $id = isset($row['id']) ? (int)$row['id'] : 0;
                if ($id > 0) {
                    $quoteIds[] = $id;
                }
            }
        }

        if (empty($quoteIds)) {
            $financePolicy = $this->financeDispatchPolicyForUser($user);
            return array(
                'success' => false,
                'message' => !empty($financePolicy['manual_only'])
                    ? 'Award quotation lines before approving.'
                    : 'Award quotation lines before sending to Finance.',
            );
        }

        $results = array();
        $errors = array();
        $successCount = 0;

        foreach ($quoteIds as $quotationId) {
            $result = $this->sendToFinance($user, (int)$quotationId);
            $results[] = array(
                'quotation_id' => (int)$quotationId,
                'result' => $result
            );

            if (!empty($result['success'])) {
                $successCount++;
            } else {
                $errors[] = isset($result['message']) ? $result['message'] : 'Failed for quotation ' . $quotationId;
            }
        }

        if ($successCount <= 0) {
            $financePolicy = $this->financeDispatchPolicyForUser($user);
            $failLabel = !empty($financePolicy['manual_only'])
                ? 'Unable to approve awarded quotation(s).'
                : 'Unable to send awarded quotations to Finance.';
            return array(
                'success' => false,
                'message' => !empty($errors) ? $errors[0] : $failLabel,
                'data' => array('results' => $results)
            );
        }

        $financePolicy = $this->financeDispatchPolicyForUser($user);
        if (!empty($financePolicy['manual_only'])) {
            $poNos = array();
            $poMessages = array();
            foreach ($results as $entry) {
                $inner = isset($entry['result']) && is_array($entry['result']) ? $entry['result'] : array();
                if (empty($inner['success'])) {
                    continue;
                }
                if (!empty($inner['message'])) {
                    $poMessages[] = (string) $inner['message'];
                }
                $poNo = '';
                if (!empty($inner['data']['po_no'])) {
                    $poNo = (string) $inner['data']['po_no'];
                }
                if ($poNo !== '') {
                    $poNos[] = $poNo;
                }
            }
            if (count($poMessages) === 1) {
                $message = $poMessages[0];
            } elseif (!empty($poNos)) {
                $message = $successCount . ' purchase order(s) generated: ' . implode(', ', $poNos) . '.';
            } else {
                $message = $successCount === 1
                    ? 'Award approved and purchase order processed.'
                    : $successCount . ' awards approved and purchase orders processed.';
            }
        } else {
            $message = $successCount === 1
                ? 'Selected quotation sent to Finance.'
                : $successCount . ' vendor packages sent to Finance (one handoff per awarded vendor).';
        }

        if (!empty($errors)) {
            $message .= ' Some packages failed: ' . implode(' ', $errors);
        }

        return array(
            'success' => true,
            'message' => $message,
            'data' => array(
                'sourcing_request_id' => $sourcingRequestId,
                'sent_count' => $successCount,
                'quotation_ids' => $quoteIds,
                'results' => $results
            )
        );
    }

    public function sendToFinance($user, $quotationId)
    {
        $quotationId = (int)$quotationId;

        if ($quotationId <= 0) {
            return array('success' => false, 'message' => 'Select quotation.');
        }

        try {
            (new ProcurementQuotationModel())->ensureAwardColumns();
        } catch (\Throwable $e) {
        }

        try {
            $quote = $this->financeQuoteRow($user, $quotationId);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Unable to read quotation details for Finance handoff.');
        }

        if (empty($quote)) {
            return array('success' => false, 'message' => 'Quotation not found.');
        }

        $hasAwards = $this->quotationHasAwards($quotationId);
        $isSelected = false;
        if (isset($quote['selected_flag']) && (int)$quote['selected_flag'] === 1) {
            $isSelected = true;
        }
        if (isset($quote['quotation_status'])) {
            $qStatus = strtolower((string)$quote['quotation_status']);
            if ($qStatus === 'selected' || $qStatus === 'partially_selected') {
                $isSelected = true;
            }
        }
        if ($hasAwards) {
            $isSelected = true;
        }

        if (!$isSelected) {
            return array('success' => false, 'message' => 'Select / award the quotation before sending to Finance.');
        }

        $awardedTotals = $hasAwards ? $this->awardedAmountForQuotation($quotationId) : null;
        $handoffAmount = $awardedTotals !== null
            ? (float)$awardedTotals['total']
            : (float)(isset($quote['total_amount']) ? $quote['total_amount'] : 0);

        if ($handoffAmount <= 0) {
            return array('success' => false, 'message' => 'Awarded quotation amount must be greater than zero.');
        }

        // Stash awarded amount onto quote so createFinanceErpRequest / payload stay consistent
        $quote['total_amount'] = $handoffAmount;
        if ($awardedTotals !== null) {
            $quote['subtotal_amount'] = $awardedTotals['subtotal'];
            $quote['tax_amount'] = $awardedTotals['tax'];
        }

        $now = $this->now();
        $financePolicy = $this->financeDispatchPolicyForUser($user);
        $manualOnly = !empty($financePolicy['manual_only']);
        $sourcingRequestId = isset($quote['sourcing_request_id']) ? (int) $quote['sourcing_request_id'] : 0;

        try {
            $existing = $this->db->table('proc_pm_finance_handoffs')
                ->where('quotation_id', $quotationId)
                ->get(1)
                ->getRowArray();
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Finance handoff table is not available.');
        }

        if (!empty($existing)) {
            $handoffId = isset($existing['id']) ? (int)$existing['id'] : 0;
            $trackingRequestNo = $this->businessRequestNo($quote);
            $handoffNo = $trackingRequestNo !== '' ? $trackingRequestNo : (!empty($existing['handoff_no']) ? (string)$existing['handoff_no'] : $this->makeNo('REQ'));
            $erpRequestId = isset($existing['erp_finance_request_id']) ? (int)$existing['erp_finance_request_id'] : 0;

            if ($handoffId > 0 && $handoffAmount > 0) {
                try {
                    $this->db->table('proc_pm_finance_handoffs')
                        ->where('id', $handoffId)
                        ->update($this->onlyColumns('proc_pm_finance_handoffs', array(
                            'amount' => $handoffAmount,
                            'updated_at' => $now
                        )));
                } catch (\Throwable $e) {
                }
            }

            // No Finance subscription: never wait on ERP Finance. Locally approve + create PO now.
            // (Inventory MIR may already have an erp_requests id — that must NOT divert this path.)
            if ($manualOnly && $handoffId > 0) {
                return $this->approveLocallyAndCreatePo($user, $handoffId, $quotationId, $sourcingRequestId, $now);
            }

            if ($erpRequestId <= 0 && $handoffId > 0) {
                $erpRequestId = $this->createFinanceErpRequest($user, $quote, $handoffId, $handoffNo);

                if ($erpRequestId > 0) {
                    $retryUpdate = $this->onlyColumns('proc_pm_finance_handoffs', array(
                        'handoff_no' => $handoffNo,
                        'erp_finance_request_id' => $erpRequestId,
                        'finance_status' => 'pending',
                        'updated_at' => $now
                    ));

                    if (!empty($retryUpdate)) {
                        try {
                            $this->db->table('proc_pm_finance_handoffs')
                                ->where('id', $handoffId)
                                ->update($retryUpdate);
                        } catch (\Throwable $e) {
                        }
                    }
                }
            }

            if ($erpRequestId <= 0) {
                return array(
                    'success' => false,
                    'message' => 'Finance handoff exists, but the common ERP Finance request could not be created. Check the ERP database connection and tables.',
                    'data' => $existing
                );
            }

            $this->markSourcingFinancePending($sourcingRequestId, $now);

            return array(
                'success' => true,
                'message' => 'Selected quotation already sent to Finance.',
                'data' => array(
                    'finance_handoff_id' => $handoffId,
                    'erp_request_id' => $erpRequestId,
                    'sourcing_request_id' => $sourcingRequestId,
                    'quotation_id' => $quotationId
                )
            );
        }

        $handoffNo = $this->businessRequestNo($quote);
        if ($handoffNo === '') {
            $handoffNo = $this->makeNo('REQ');
        }

        // Distinguish multi-vendor packages sharing the same business request no
        if ($hasAwards) {
            $vendorSuffix = isset($quote['vendor_name']) ? preg_replace('/[^A-Za-z0-9]+/', '', (string)$quote['vendor_name']) : '';
            $vendorSuffix = strtoupper(substr($vendorSuffix !== '' ? $vendorSuffix : ('V' . (int)$quote['vendor_id']), 0, 8));
            if ($vendorSuffix !== '') {
                $handoffNo = $handoffNo . '-' . $vendorSuffix;
            }
        }

        $handoffInsert = $this->onlyColumns('proc_pm_finance_handoffs', array(
            'brand_id' => $this->brandId($user),
            'branch_id' => isset($quote['branch_id']) ? (int)$quote['branch_id'] : $this->branchId($user),
            'sourcing_request_id' => $sourcingRequestId,
            'quotation_id' => $quotationId,
            'vendor_id' => isset($quote['vendor_id']) ? (int)$quote['vendor_id'] : 0,
            'handoff_no' => $handoffNo,
            'amount' => $handoffAmount,
            'finance_status' => 'pending',
            'finance_note' => null,
            'sent_by_user_id' => $this->userId($user),
            'sent_at' => $now,
            'created_at' => $now,
            'updated_at' => $now
        ));

        if (empty($handoffInsert)) {
            return array('success' => false, 'message' => 'Finance handoff columns are not available.');
        }

        try {
            $inserted = $this->db->table('proc_pm_finance_handoffs')->insert($handoffInsert);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Unable to create Finance handoff record.');
        }

        if (!$inserted) {
            return array('success' => false, 'message' => 'Unable to create Finance handoff record.');
        }

        $handoffId = (int)$this->db->insertID();

        if ($handoffId <= 0) {
            return array('success' => false, 'message' => 'Finance handoff record was not created.');
        }

        // No Finance: skip ERP Finance entirely → local approve + PO + vendor email.
        if ($manualOnly) {
            return $this->approveLocallyAndCreatePo($user, $handoffId, $quotationId, $sourcingRequestId, $now);
        }

        $erpRequestId = $this->createFinanceErpRequest($user, $quote, $handoffId, $handoffNo);

        if ($erpRequestId <= 0) {
            return array(
                'success' => false,
                'message' => 'Finance handoff was saved, but the common ERP Finance request could not be created. Check the ERP database connection and tables.',
                'data' => array(
                    'finance_handoff_id' => $handoffId,
                    'erp_request_id' => 0
                )
            );
        }

        $update = $this->onlyColumns('proc_pm_finance_handoffs', array(
            'erp_finance_request_id' => $erpRequestId,
            'updated_at' => $now
        ));

        if (!empty($update)) {
            try {
                $this->db->table('proc_pm_finance_handoffs')->where('id', $handoffId)->update($update);
            } catch (\Throwable $e) {
            }
        }

        $this->markSourcingFinancePending($sourcingRequestId, $now);

        try {
            $payload = $this->quotePayload($quote, $handoffId, $handoffNo);
            $this->addActivity(
                $sourcingRequestId,
                'finance.sent',
                'Sent to Finance',
                'Selected / awarded quotation lines sent to Finance software through common ERP request table.',
                array(
                    'handoff_id' => $handoffId,
                    'erp_request_id' => $erpRequestId,
                    'quotation_document' => $payload['quotation_document']
                ),
                $this->userId($user)
            );
        } catch (\Throwable $e) {
        }

        try {
            $settings = new ProcurementSettingsModel();
            $settings->notify(
                $this->brandId($user),
                'finance_handoff',
                'Sent to Finance',
                'Quotation for ' . $handoffNo . ' was sent to Finance.',
                array(
                    'link_page' => 'finance-handoff',
                    'reference_type' => 'finance_handoff',
                    'reference_id' => $handoffId,
                    'user_id' => $this->userId($user)
                )
            );
        } catch (\Throwable $e) {
        }

        return array(
            'success' => true,
            'message' => 'Selected quotation sent to Finance.',
            'data' => array(
                'finance_handoff_id' => $handoffId,
                'erp_request_id' => $erpRequestId,
                'sourcing_request_id' => $sourcingRequestId,
                'quotation_id' => $quotationId
            )
        );
    }

    /**
     * Brands without Finance: local award approval + generate PO + email vendor.
     * Do not create/attach ERP Finance requests (Inventory MIR erp ids must not divert this).
     */
    private function approveLocallyAndCreatePo($user, $handoffId, $quotationId, $sourcingRequestId, $now)
    {
        $handoffId = (int) $handoffId;
        $quotationId = (int) $quotationId;
        $sourcingRequestId = (int) $sourcingRequestId;

        $this->applyManualFinanceApproval($handoffId, $now);
        $this->markSourcingLocallyApproved($sourcingRequestId, $now);

        // Ensure generatePo has brand context (session/user can omit brand_id on AJAX).
        if (!is_array($user)) {
            $user = array();
        }
        if ((int) ($user['brand_id'] ?? 0) <= 0) {
            try {
                $hb = $this->db->table('proc_pm_finance_handoffs')
                    ->select('brand_id, branch_id')
                    ->where('id', $handoffId)
                    ->get(1)
                    ->getRowArray();
                if (!empty($hb['brand_id'])) {
                    $user['brand_id'] = (int) $hb['brand_id'];
                }
                if ((int) ($user['branch_id'] ?? 0) <= 0 && !empty($hb['branch_id'])) {
                    $user['branch_id'] = (int) $hb['branch_id'];
                }
            } catch (\Throwable $e) {
            }
        }

        $poResult = $this->createPurchaseOrderFromApprovedFinance($handoffId, array(), $user);

        try {
            $poNo = '';
            if (is_array($poResult) && !empty($poResult['data']['po_no'])) {
                $poNo = (string) $poResult['data']['po_no'];
            }
            $settings = new ProcurementSettingsModel();
            if (!empty($poResult['success']) && $poNo !== '') {
                $settings->notify(
                    $this->brandId($user),
                    'purchase_order',
                    'Purchase order created',
                    'Purchase order ' . $poNo . ' was generated and sent to the vendor (no Finance step).',
                    array(
                        'link_page' => 'purchase-orders',
                        'reference_type' => 'purchase_order',
                        'reference_id' => (int) ($poResult['data']['po_id'] ?? ($poResult['data']['id'] ?? 0)),
                        'user_id' => $this->userId($user)
                    )
                );
            }
        } catch (\Throwable $e) {
        }

        return $this->manualApprovalWithPoResult($handoffId, $quotationId, $sourcingRequestId, $poResult);
    }

    private function createFinanceErpRequest($user, $quote, $handoffId, $handoffNo)
    {
        try {
            // Brands without Finance never write Finance ERP handoffs.
            $financePolicy = $this->financeDispatchPolicyForUser($user);
            if (!empty($financePolicy['manual_only'])) {
                return 0;
            }

            if (empty($this->erpDb)) {
                return 0;
            }

            $requestNo = $this->businessRequestNo($quote);
            if ($requestNo === '') {
                $requestNo = trim((string)$handoffNo);
            }
            if ($requestNo === '') {
                return 0;
            }

            $brandId = $this->brandId($user);
            $erpId = $this->originalErpRequestId($user, $quote, $requestNo);

            // Pro+Fin / Create Request flow: no Inventory MIR exists yet.
            // Use the shared erp_requests table (do not invent new tables).
            if ($erpId <= 0) {
                $erpId = $this->ensureProcurementFinanceErpRequest($user, $quote, $requestNo, $handoffId, $handoffNo);
            }

            if ($erpId <= 0) {
                return 0;
            }

            $payload = $this->quotePayload($quote, $handoffId, $requestNo);
            $payload['request_no'] = $requestNo;
            $payload['tracking_request_no'] = $requestNo;
            $payload['original_erp_request_id'] = $erpId;
            $payload['finance_handoff_policy'] = 'use_common_erp_requests_table';

            /*
             * Keep / update the shared erp_requests row. For inventory-originated
             * requests this is the original MIR identity; for Create Request
             * (Pro+Fin) this is the procurement-owned common request row.
             */
            $progressUpdate = $this->onlyColumns('erp_requests', array(
                'request_status' => 'processing',
                'approval_status' => 'pending',
                'fulfillment_status' => 'finance_review_pending',
                'target_module' => 'finance',
                'total_estimated_amount' => isset($quote['total_amount']) ? (float)$quote['total_amount'] : null,
                'updated_by_user_id' => $this->userId($user),
                'updated_at' => $this->now()
            ), true);

            if (!empty($progressUpdate)) {
                $this->erpDb->table('erp_requests')
                    ->where('id', $erpId)
                    ->where('brand_id', $brandId)
                    ->update($progressUpdate);
            }

            $integrationData = $this->onlyColumns('erp_module_integration_requests', array(
                'request_id' => $erpId,
                'brand_id' => $brandId,
                'branch_id' => isset($quote['branch_id']) ? (int)$quote['branch_id'] : $this->branchId($user),
                'source_module' => 'procurement',
                'target_module' => isset($payload['target_module']) ? $payload['target_module'] : 'finance',
                'request_key' => 'procurement.finance_approval.requested',
                'reference_type' => 'proc_pm_finance_handoff',
                'reference_id' => (int)$handoffId,
                'request_status' => 'pending',
                'payload_json' => $this->jsonEncode($payload),
                'request_json' => $this->jsonEncode($payload),
                'response_json' => null,
                'created_by_user_id' => $this->userId($user),
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
                'processed_at' => null,
                'error_message' => null
            ), true);

            if (!empty($integrationData)) {
                $existingIntegration = $this->erpDb->table('erp_module_integration_requests')
                    ->select('id')
                    ->where('request_id', $erpId)
                    ->where('source_module', 'procurement')
                    ->where('target_module', isset($payload['target_module']) ? $payload['target_module'] : 'finance')
                    ->where('reference_type', 'proc_pm_finance_handoff')
                    ->where('reference_id', (int)$handoffId)
                    ->get(1)
                    ->getRowArray();

                if (!empty($existingIntegration['id'])) {
                    $updateIntegration = $integrationData;
                    unset($updateIntegration['created_at'], $updateIntegration['created_by_user_id']);
                    if (!empty($updateIntegration)) {
                        $this->erpDb->table('erp_module_integration_requests')
                            ->where('id', (int)$existingIntegration['id'])
                            ->update($updateIntegration);
                    }
                } else {
                    $this->erpDb->table('erp_module_integration_requests')->insert($integrationData);
                }
            }

            return $erpId;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Ensure a shared erp_requests row exists for procurement finance approval.
     * Used when Create Request (no Inventory) left sourcing.erp_request_id empty.
     * Writes only to existing erp_db tables — never creates new schema.
     */
    private function ensureProcurementFinanceErpRequest($user, $quote, $requestNo, $handoffId, $handoffNo)
    {
        $brandId = $this->brandId($user);
        $requestNo = trim((string) $requestNo);
        if ($brandId <= 0 || $requestNo === '' || empty($this->erpDb)) {
            return 0;
        }

        try {
            $found = $this->erpDb->table('erp_requests')
                ->select('id')
                ->where('brand_id', $brandId)
                ->where('request_no', $requestNo)
                ->get(1)
                ->getRowArray();
            if (!empty($found['id'])) {
                $erpId = (int) $found['id'];
                $this->linkSourcingErpRequestId($quote, $erpId);
                return $erpId;
            }
        } catch (\Throwable $e) {
        }

        $now = $this->now();
        $userId = $this->userId($user);
        $title = trim((string) ($quote['sourcing_title'] ?? ($quote['rfq_title'] ?? '')));
        if ($title === '') {
            $title = 'Purchase approval ' . $requestNo;
        }

        $payload = array(
            'source' => 'procurement_create_request',
            'request_no' => $requestNo,
            'handoff_id' => (int) $handoffId,
            'handoff_no' => (string) $handoffNo,
            'sourcing_request_id' => (int) ($quote['sourcing_request_id'] ?? 0),
            'quotation_id' => (int) ($quote['id'] ?? 0),
            'quotation_no' => (string) ($quote['quotation_no'] ?? ''),
            'vendor_id' => (int) ($quote['vendor_id'] ?? 0),
            'vendor_name' => (string) ($quote['vendor_name'] ?? ''),
            'amount' => (float) ($quote['total_amount'] ?? 0),
        );

        $insert = $this->onlyColumns('erp_requests', array(
            'brand_id' => $brandId,
            'branch_id' => isset($quote['branch_id']) ? (int) $quote['branch_id'] : $this->branchId($user),
            'request_no' => $requestNo,
            'request_title' => $title,
            'request_description' => 'Procurement purchase approval request for Finance.',
            'request_type' => 'procurement_finance_approval',
            'request_category' => 'purchase_approval',
            'source_module' => 'procurement',
            'source_reference_type' => 'proc_pm_finance_handoff',
            'source_reference_id' => (int) $handoffId,
            'source_reference_no' => $requestNo,
            'target_module' => 'finance',
            'target_reference_type' => 'finance_approval',
            'target_reference_no' => (string) $handoffNo,
            'requested_by_user_id' => $userId,
            'priority' => 'normal',
            'request_status' => 'submitted',
            'approval_status' => 'pending',
            'fulfillment_status' => 'finance_review_pending',
            'total_estimated_amount' => (float) ($quote['total_amount'] ?? 0),
            'currency_code' => 'INR',
            'request_payload_json' => $this->jsonEncode($payload),
            'status' => 'active',
            'created_by_user_id' => $userId,
            'updated_by_user_id' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
            'submitted_at' => $now,
        ), true);

        if (empty($insert)) {
            return 0;
        }

        try {
            $this->erpDb->table('erp_requests')->insert($insert);
            $erpId = (int) $this->erpDb->insertID();
        } catch (\Throwable $e) {
            return 0;
        }

        if ($erpId > 0) {
            $this->linkSourcingErpRequestId($quote, $erpId);
        }

        return $erpId;
    }

    private function linkSourcingErpRequestId($quote, $erpId)
    {
        $sourcingId = (int) ($quote['sourcing_request_id'] ?? 0);
        $erpId = (int) $erpId;
        if ($sourcingId <= 0 || $erpId <= 0) {
            return;
        }

        try {
            $update = $this->onlyColumns('proc_pm_sourcing_requests', array(
                'erp_request_id' => $erpId,
                'updated_at' => $this->now(),
            ));
            if (!empty($update)) {
                $this->db->table('proc_pm_sourcing_requests')
                    ->where('id', $sourcingId)
                    ->update($update);
            }
        } catch (\Throwable $e) {
        }
    }

    public function syncFinanceStatusesFromErp($user = null, $brandId = null)
    {
        $brandId = $brandId !== null ? (int)$brandId : $this->brandId($user);

        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand not found.');
        }

        $rows = $this->db->table('proc_pm_finance_handoffs')
            ->where('brand_id', $brandId)
            ->whereIn('finance_status', array('pending', 'submitted', 'sent'))
            ->where('erp_finance_request_id IS NOT NULL', null, false)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $synced = 0;
        $approved = 0;
        $rejected = 0;
        $poCreated = 0;

        foreach ($rows as $handoff) {
            $bridgeStatus = $this->erpBridgeFinanceStatus(
                isset($handoff['erp_finance_request_id']) ? (int)$handoff['erp_finance_request_id'] : 0,
                'proc_pm_finance_handoff',
                (int)$handoff['id']
            );

            if (empty($bridgeStatus)) {
                continue;
            }

            $financeStatus = strtolower((string)(isset($bridgeStatus['finance_status']) ? $bridgeStatus['finance_status'] : 'pending'));
            $isApproved = $financeStatus === 'approved';
            $isRejected = $financeStatus === 'rejected';
            $response = isset($bridgeStatus['response']) && is_array($bridgeStatus['response']) ? $bridgeStatus['response'] : array();

            if (!$isApproved && !$isRejected) {
                continue;
            }

            $note = '';

            if (isset($response['finance_note'])) {
                $note = $response['finance_note'];
            } elseif (isset($response['decision_note'])) {
                $note = $response['decision_note'];
            } elseif (isset($response['note'])) {
                $note = $response['note'];
            } elseif (isset($response['remarks'])) {
                $note = $response['remarks'];
            } elseif (isset($response['payload']) && is_array($response['payload']) && isset($response['payload']['decision_note'])) {
                $note = $response['payload']['decision_note'];
            } elseif (isset($response['payload']) && is_array($response['payload']) && isset($response['payload']['finance_note'])) {
                $note = $response['payload']['finance_note'];
            }

            $newStatus = $isApproved ? 'approved' : 'rejected';
            $now = $this->now();
            $oldStatus = strtolower(trim((string)($handoff['finance_status'] ?? '')));

            $handoffUpdate = $this->onlyColumns('proc_pm_finance_handoffs', array(
                'finance_status' => $newStatus,
                'finance_note' => $note,
                'reviewed_at' => $now,
                'updated_at' => $now
            ));

            if (!empty($handoffUpdate)) {
                $this->db->table('proc_pm_finance_handoffs')
                    ->where('id', (int)$handoff['id'])
                    ->update($handoffUpdate);
            }

            $this->db->table('proc_pm_sourcing_requests')
                ->where('id', (int)$handoff['sourcing_request_id'])
                ->update(array(
                    'finance_status' => $newStatus,
                    'sourcing_status' => $isApproved ? 'finance_approved' : 'finance_rejected',
                    'updated_at' => $now
                ));

            $synced++;

            if ($isApproved) {
                $approved++;
                if (!in_array($oldStatus, array('approved'), true)) {
                    try {
                        $handoffNo = trim((string)($handoff['handoff_no'] ?? ''));
                        $settings = new ProcurementSettingsModel();
                        $settings->notify(
                            $brandId,
                            'finance_approval',
                            'Finance approved',
                            'Finance approved request' . ($handoffNo !== '' ? ' ' . $handoffNo : '') . '.',
                            array(
                                'link_page' => 'finance-handoff',
                                'reference_type' => 'finance_handoff',
                                'reference_id' => (int)$handoff['id']
                            )
                        );
                    } catch (\Throwable $e) {
                    }
                }
                $po = $this->createPurchaseOrderFromApprovedFinance((int)$handoff['id'], $response, $user);
                if (!empty($po['success'])) {
                    $poCreated++;
                }
            } else {
                $rejected++;
            }
        }

        return array(
            'success' => true,
            'message' => 'Finance status sync completed.',
            'data' => array(
                'synced' => $synced,
                'approved' => $approved,
                'rejected' => $rejected,
                'po_created' => $poCreated
            )
        );
    }

    private function createPurchaseOrderFromApprovedFinance($handoffId, $financeResponse = array(), $user = null)
    {
        $handoffId = (int)$handoffId;
        if ($handoffId <= 0) {
            return array('success' => false, 'message' => 'Invalid finance handoff.');
        }

        if (!is_array($user) || empty($user)) {
            $handoff = $this->db->table('proc_pm_finance_handoffs')
                ->select('brand_id, branch_id')
                ->where('id', $handoffId)
                ->get(1)
                ->getRowArray();

            $user = array(
                'brand_id' => isset($handoff['brand_id']) ? (int)$handoff['brand_id'] : 0,
                'branch_id' => isset($handoff['branch_id']) ? (int)$handoff['branch_id'] : 0
            );
        }

        try {
            $poModel = new ProcurementPurchaseOrderModel();
            return $poModel->generatePo($user, $handoffId);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * No-Finance path: after local award approval, create PO and email vendor.
     */
    private function manualApprovalWithPoResult($handoffId, $quotationId, $sourcingRequestId, $poResult)
    {
        $data = array(
            'finance_handoff_id' => (int) $handoffId,
            'erp_request_id' => 0,
            'finance_status' => 'manual_approved',
            'sourcing_request_id' => (int) $sourcingRequestId,
            'quotation_id' => (int) $quotationId,
            'po_auto_generated' => !empty($poResult['success']) ? 1 : 0,
        );

        if (is_array($poResult)) {
            if (!empty($poResult['data']) && is_array($poResult['data'])) {
                $data['po_id'] = (int) ($poResult['data']['id'] ?? ($poResult['data']['po_id'] ?? 0));
                $data['po_no'] = (string) ($poResult['data']['po_no'] ?? '');
                $data['request_no'] = (string) ($poResult['data']['request_no'] ?? '');
                $data['vendor_send_status'] = (string) ($poResult['data']['vendor_send_status'] ?? '');
            }
            if (!empty($poResult['message'])) {
                $data['po_message'] = (string) $poResult['message'];
            }
        }

        $poOk = !empty($poResult['success']);
        $poNo = !empty($data['po_no']) ? $data['po_no'] : '';
        $sent = strtolower((string) ($data['vendor_send_status'] ?? '')) === 'sent'
            || strtolower((string) ($data['vendor_send_status'] ?? '')) === 'sent_to_vendor';

        if ($poOk && $poNo !== '' && $sent) {
            $message = 'Award approved. Purchase order ' . $poNo . ' generated and emailed to the vendor.';
        } elseif ($poOk && $poNo !== '') {
            $message = 'Award approved. Purchase order ' . $poNo . ' generated. Vendor email needs attention — use Resend Email on Purchase Orders.';
        } elseif ($poOk) {
            $message = 'Award approved and purchase order generated.';
        } else {
            $message = 'Award approved locally. Purchase order could not be generated automatically'
                . (!empty($data['po_message']) ? (': ' . $data['po_message']) : '.')
                . ' Open Purchase Orders to retry.';
        }

        return array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        );
    }

    public function vendorPoDecision($token, $decision)
    {
        $token = trim((string)$token);
        $decision = $decision === 'reject' ? 'reject' : 'accept';

        if ($token === '') {
            return array('success' => false, 'message' => 'Invalid PO link.');
        }

        $po = $this->db->table('proc_pm_purchase_orders po')
            ->select('po.*, sr.request_no, sr.title AS sourcing_title')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
            ->where('po.vendor_accept_token', $token)
            ->get(1)
            ->getRowArray();

        if (empty($po)) {
            return array('success' => false, 'message' => 'Purchase order link is invalid.');
        }

        $currentStatus = strtolower(trim((string)($po['vendor_accept_status'] ?? 'pending')));
        if (in_array($currentStatus, array('accepted', 'rejected'), true)) {
            // Idempotent heal: if already accepted, still ensure Inventory inbound exists.
            if ($currentStatus === 'accepted') {
                try {
                    $this->ensurePoDispatchColumns();
                    $this->pushPoToInventory((int) $po['id']);
                } catch (\Throwable $e) {
                    log_message('warning', 'PO inbound heal on re-accept failed: ' . $e->getMessage());
                }
            }
            return array(
                'success' => true,
                'message' => 'Purchase order was already ' . $currentStatus . '.',
                'data' => array('po_no' => isset($po['po_no']) ? $po['po_no'] : '')
            );
        }

        $status = $decision === 'accept' ? 'accepted' : 'rejected';
        $poStatus = $decision === 'accept' ? 'vendor_accepted' : 'vendor_rejected';
        $now = $this->now();

        $update = $this->onlyColumns('proc_pm_purchase_orders', array(
            'po_status' => $poStatus,
            'vendor_accept_status' => $status,
            'vendor_accept_note' => $decision === 'accept' ? 'Accepted by vendor from public link.' : 'Rejected by vendor from public link.',
            'vendor_accepted_at' => $now,
            'updated_at' => $now
        ));

        if (!empty($update)) {
            $this->db->table('proc_pm_purchase_orders')
                ->where('id', (int)$po['id'])
                ->update($update);
        }

        try {
            (new ProcurementSourcingModel())->syncSourcingPoCompletionStatus(
                (int) $po['sourcing_request_id'],
                (int) (isset($po['brand_id']) ? $po['brand_id'] : 0)
            );
        } catch (\Throwable $e) {
        }

        if ($decision === 'accept') {
            $this->ensurePoDispatchColumns();
            $this->pushPoToInventory((int)$po['id']);
            $this->pushPoToFinance((int)$po['id']);

            // Phase 3: open delivery monitoring case when brand flag enabled.
            try {
                $monitor = new \App\Services\procurement\ProcurementDeliveryMonitorService();
                $monitor->openCaseForPo((int) $po['id'], array());
            } catch (\Throwable $e) {
                log_message('warning', 'Delivery case open failed for PO ' . (int) $po['id'] . ': ' . $e->getMessage());
            }
        }

        try {
            $poNo = trim((string)($po['po_no'] ?? ''));
            $brandId = isset($po['brand_id']) ? (int)$po['brand_id'] : 0;
            $settings = new ProcurementSettingsModel();
            $verb = $decision === 'accept' ? 'accepted' : 'rejected';
            $settings->notify(
                $brandId,
                'vendor_response',
                'Vendor ' . $verb . ' PO',
                'Vendor ' . $verb . ' purchase order' . ($poNo !== '' ? ' ' . $poNo : '') . '.',
                array(
                    'link_page' => 'purchase-orders',
                    'reference_type' => 'purchase_order',
                    'reference_id' => (int)($po['id'] ?? 0)
                )
            );
        } catch (\Throwable $e) {
        }

        return array(
            'success' => true,
            'message' => $decision === 'accept' ? 'Purchase order accepted successfully.' : 'Purchase order rejected successfully.',
            'data' => array('po_no' => isset($po['po_no']) ? $po['po_no'] : '')
        );
    }

    private function purchaseOrderPayload($poId)
    {
        $po = $this->db->table('proc_pm_purchase_orders po')
            ->select('po.*, sr.request_no, sr.parent_request_no, sr.source_payload_json, sr.erp_request_id, sr.title AS sourcing_title, sr.delivery_warehouse_id, sr.delivery_warehouse_name, sr.delivery_address, v.vendor_name, v.email AS vendor_email, v.vendor_tag_uid, v.tag_link_mode, v.tag_entity_type, q.quotation_no, q.attachment_path, q.attachment_name, q.submission_type')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = po.vendor_id', 'left')
            ->join('proc_pm_quotations q', 'q.id = po.quotation_id', 'left')
            ->where('po.id', (int)$poId)
            ->get(1)
            ->getRowArray();

        if (empty($po)) {
            return array();
        }

        $items = $this->db->table('proc_pm_purchase_order_items')
            ->where('po_id', (int)$poId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();

        $linkedInvoice = array();
        try {
            $invoiceRow = $this->db->table('proc_pm_vendor_invoices')
                ->where('po_id', (int) $poId)
                ->where('status !=', 'deleted')
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            if (!empty($invoiceRow)) {
                $linkedInvoice = array(
                    'invoice_id' => (int) ($invoiceRow['id'] ?? 0),
                    'invoice_no' => (string) ($invoiceRow['invoice_no'] ?? ''),
                    'invoice_type' => (string) ($invoiceRow['invoice_type'] ?? ''),
                    'invoice_status' => (string) ($invoiceRow['invoice_status'] ?? ''),
                    'verification_status' => (string) ($invoiceRow['verification_status'] ?? ''),
                    'finance_send_status' => (string) ($invoiceRow['finance_send_status'] ?? ''),
                    'total_amount' => (float) ($invoiceRow['total_amount'] ?? 0),
                );
            }
        } catch (\Throwable $e) {
        }

        $erpRequestId = isset($po['erp_request_id']) ? (int) $po['erp_request_id'] : 0;
        $references = array(
            'sourcing_request_id' => (int) ($po['sourcing_request_id'] ?? 0),
            'request_no' => isset($po['request_no']) ? $po['request_no'] : null,
            'parent_request_no' => isset($po['parent_request_no']) ? $po['parent_request_no'] : null,
            'erp_request_id' => $erpRequestId,
            'finance_handoff_id' => isset($po['finance_handoff_id']) ? (int) $po['finance_handoff_id'] : 0,
            'quotation_id' => (int) ($po['quotation_id'] ?? 0),
            'quotation_no' => isset($po['quotation_no']) ? $po['quotation_no'] : null,
            'po_id' => (int) $po['id'],
            'po_no' => $po['po_no'],
            'invoice_id' => (int) ($linkedInvoice['invoice_id'] ?? 0),
            'invoice_no' => isset($linkedInvoice['invoice_no']) ? $linkedInvoice['invoice_no'] : null,
        );

        return array(
            'source_module' => 'procurement',
            'target_module' => 'inventory',
            'request_type' => 'procurement_purchase_order_inventory_intake',
            'po_id' => (int)$po['id'],
            'po_no' => $po['po_no'],
            'sourcing_request_id' => (int)$po['sourcing_request_id'],
            'request_no' => isset($po['request_no']) ? $po['request_no'] : null,
            'tracking_request_no' => isset($po['request_no']) ? $po['request_no'] : null,
            'parent_request_no' => isset($po['parent_request_no']) ? $po['parent_request_no'] : null,
            'original_erp_request_id' => $erpRequestId,
            'finance_handoff_id' => isset($po['finance_handoff_id']) ? (int) $po['finance_handoff_id'] : 0,
            'vendor_id' => (int)$po['vendor_id'],
            'vendor_name' => isset($po['vendor_name']) ? $po['vendor_name'] : null,
            'vendor_email' => isset($po['vendor_email']) ? $po['vendor_email'] : null,
            'vendor_tag_uid' => isset($po['vendor_tag_uid']) ? $po['vendor_tag_uid'] : null,
            'vendor_tag_link_mode' => isset($po['tag_link_mode']) ? $po['tag_link_mode'] : null,
            'quotation_id' => (int)$po['quotation_id'],
            'quotation_no' => isset($po['quotation_no']) ? $po['quotation_no'] : null,
            'po_date' => $po['po_date'],
            'expected_delivery_date' => isset($po['expected_delivery_date']) ? $po['expected_delivery_date'] : null,
            'total_amount' => (float)$po['total_amount'],
            'delivery_warehouse_id' => isset($po['delivery_warehouse_id']) ? $po['delivery_warehouse_id'] : null,
            'delivery_warehouse_name' => isset($po['delivery_warehouse_name']) ? $po['delivery_warehouse_name'] : null,
            'delivery_address' => isset($po['delivery_address']) ? $po['delivery_address'] : null,
            'linked_invoice' => $linkedInvoice,
            'references' => $references,
            'quotation_document' => array(
                'available' => !empty($po['attachment_path']),
                'path' => isset($po['attachment_path']) ? $po['attachment_path'] : '',
                'url' => $this->attachmentUrl(isset($po['attachment_path']) ? $po['attachment_path'] : ''),
                'name' => isset($po['attachment_name']) ? $po['attachment_name'] : ''
            ),
            'items' => $items
        );
    }

    private function pushPoToInventory($poId)
    {
        $poId = (int)$poId;
        $payload = $this->purchaseOrderPayload($poId);

        if (empty($payload)) {
            return false;
        }

        $po = $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->get(1)->getRowArray();
        if (empty($po)) {
            return false;
        }

        $ctx = array(
            'brand_id' => isset($po['brand_id']) ? (int) $po['brand_id'] : 0,
            'branch_id' => isset($po['branch_id']) ? (int) $po['branch_id'] : 0,
            'user_id' => isset($po['created_by_user_id']) ? (int) $po['created_by_user_id'] : 0,
        );
        $inventoryPolicy = $this->integrationService()->inventoryDispatchPolicy($ctx);

        if (!empty($inventoryPolicy['manual_only'])) {
            $poUpdate = $this->onlyColumns('proc_pm_purchase_orders', array(
                'inventory_send_status' => 'not_required',
                'updated_at' => $this->now(),
            ));
            if (!empty($poUpdate)) {
                $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->update($poUpdate);
            }

            return true;
        }

        $originalErpRequestId = isset($payload['original_erp_request_id']) ? (int)$payload['original_erp_request_id'] : 0;
        if ($originalErpRequestId <= 0 && !empty($payload['request_no'])) {
            try {
                $found = $this->erpDb->table('erp_requests')
                    ->select('id')
                    ->where('brand_id', isset($po['brand_id']) ? (int)$po['brand_id'] : 0)
                    ->where('request_no', (string)$payload['request_no'])
                    ->get(1)
                    ->getRowArray();
                $originalErpRequestId = !empty($found['id']) ? (int)$found['id'] : 0;
            } catch (\Throwable $e) {
                $originalErpRequestId = 0;
            }
        }

        $payload['inventory_update_policy'] = $originalErpRequestId > 0
            ? 'update_original_inventory_request_no_new_erp_request'
            : 'standalone_procurement_po_inventory_intake';
        $payload['updated_original_erp_request_id'] = $originalErpRequestId > 0 ? $originalErpRequestId : null;
        $payload['vendor_accept_status'] = 'accepted';
        $payload['sent_back_to_inventory_at'] = $this->now();
        $payload['brand_id'] = isset($po['brand_id']) ? (int) $po['brand_id'] : 0;
        $payload['branch_id'] = isset($po['branch_id']) ? (int) $po['branch_id'] : 0;

        $payload['target_module'] = 'inventory';
        $payload['references'] = isset($payload['references']) && is_array($payload['references'])
            ? $payload['references']
            : array();
        $payload['references']['dispatch_target'] = 'inventory';
        $payload['package'] = array(
            'purchase_order' => array(
                'po_id' => $poId,
                'po_no' => isset($payload['po_no']) ? $payload['po_no'] : null,
                'sourcing_request_id' => isset($payload['sourcing_request_id']) ? $payload['sourcing_request_id'] : null,
                'request_no' => isset($payload['request_no']) ? $payload['request_no'] : null,
                'erp_request_id' => isset($payload['original_erp_request_id']) ? $payload['original_erp_request_id'] : null,
                'finance_handoff_id' => isset($payload['finance_handoff_id']) ? $payload['finance_handoff_id'] : null,
                'quotation_id' => isset($payload['quotation_id']) ? $payload['quotation_id'] : null,
            ),
            'invoice' => isset($payload['linked_invoice']) ? $payload['linked_invoice'] : array(),
            'dispatch_targets' => array('inventory'),
        );

        $inboundOk = false;
        $inboundError = '';
        try {
            $logistics = new \App\Models\Inventory\InventoryLogisticsModel();
            $inbound = $logistics->createExpectedInboundFromPurchaseOrder($payload);
            if (!empty($inbound['id'])) {
                $payload['inbound_delivery_id'] = (int) $inbound['id'];
                $payload['inbound_delivery_no'] = (string) ($inbound['delivery_no'] ?? '');
                $payload['inbound_status'] = (string) ($inbound['inbound_status'] ?? 'expected');
                $inboundOk = true;
            } else {
                $inboundError = 'Inbound create returned empty id.';
            }
        } catch (\Throwable $e) {
            $inboundError = $e->getMessage();
            log_message('error', 'pushPoToInventory inbound create failed po=' . $poId . ': ' . $inboundError);
        }

        // Never mark MIR completed when inbound was not created — Inventory list heal can retry.
        $mirStatus = $inboundOk ? 'completed' : 'pending';

        if ($originalErpRequestId <= 0) {
            $dispatch = $this->integrationService()->dispatchOutbound($ctx, 'inventory', array(
                'request_id' => null,
                'brand_id' => $ctx['brand_id'],
                'branch_id' => $ctx['branch_id'],
                'request_key' => 'procurement.purchase_order.vendor_accepted',
                'reference_type' => 'proc_pm_purchase_order',
                'reference_id' => $poId,
                'request_status' => $mirStatus,
                'payload_json' => $this->jsonEncode($payload),
                'response_json' => $inboundOk ? $this->jsonEncode($payload) : null,
                'error_message' => $inboundOk ? null : ('Inbound not created: ' . $inboundError),
                'created_by_user_id' => $ctx['user_id'] > 0 ? $ctx['user_id'] : null,
                'created_at' => $this->now(),
                'processed_at' => $inboundOk ? $this->now() : null,
            ));

            if (!empty($dispatch['success'])) {
                $status = $inboundOk ? 'sent' : (!empty($dispatch['dispatched']) ? 'pending' : 'manual_queue');
                $poUpdate = $this->onlyColumns('proc_pm_purchase_orders', array(
                    'inventory_send_status' => $status,
                    'inventory_sent_at' => $inboundOk ? $this->now() : null,
                    'po_status' => $inboundOk ? 'sent_to_inventory' : (isset($po['po_status']) ? $po['po_status'] : 'vendor_accepted'),
                    'updated_at' => $this->now(),
                ));
                if (!empty($poUpdate)) {
                    $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->update($poUpdate);
                }

                return $inboundOk || !empty($dispatch['dispatched']);
            }

            $poUpdate = $this->onlyColumns('proc_pm_purchase_orders', array(
                'inventory_send_status' => 'failed',
                'updated_at' => $this->now(),
            ));
            if (!empty($poUpdate)) {
                $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->update($poUpdate);
            }

            return false;
        }

        try {
            $erpUpdate = $this->onlyColumns('erp_requests', array(
                'request_status' => 'processing',
                'fulfillment_status' => 'po_sent_to_inventory',
                'response_payload_json' => $this->jsonEncode(array(
                    'procurement_status' => 'po_sent_to_inventory',
                    'po_id' => $poId,
                    'po_no' => $payload['po_no'],
                    'vendor_accept_status' => 'accepted',
                    'inventory_payload' => $payload,
                    'updated_at' => $this->now()
                )),
                'updated_at' => $this->now()
            ), true);

            if (!empty($erpUpdate)) {
                $this->erpDb->table('erp_requests')
                    ->where('id', $originalErpRequestId)
                    ->update($erpUpdate);
            }

            $inventoryHandoffData = $this->onlyColumns('erp_module_integration_requests', array(
                'request_id' => $originalErpRequestId,
                'brand_id' => isset($po['brand_id']) ? (int)$po['brand_id'] : null,
                'branch_id' => isset($po['branch_id']) ? (int)$po['branch_id'] : null,
                'source_module' => 'procurement',
                'target_module' => 'inventory',
                'request_key' => 'procurement.purchase_order.vendor_accepted',
                'reference_type' => 'proc_pm_purchase_order',
                'reference_id' => $poId,
                'request_status' => $mirStatus,
                'payload_json' => $this->jsonEncode($payload),
                'response_json' => $inboundOk ? $this->jsonEncode($payload) : null,
                'created_by_user_id' => isset($po['created_by_user_id']) ? (int)$po['created_by_user_id'] : null,
                'created_at' => $this->now(),
                'processed_at' => $inboundOk ? $this->now() : null,
                'error_message' => $inboundOk ? null : ('Inbound not created: ' . $inboundError)
            ), true);

            if (!empty($inventoryHandoffData)) {
                $existingInventoryHandoff = $this->erpDb->table('erp_module_integration_requests')
                    ->select('id')
                    ->where('request_id', $originalErpRequestId)
                    ->where('source_module', 'procurement')
                    ->where('target_module', 'inventory')
                    ->where('reference_type', 'proc_pm_purchase_order')
                    ->where('reference_id', $poId)
                    ->get(1)
                    ->getRowArray();

                if (!empty($existingInventoryHandoff['id'])) {
                    $updateInventoryHandoff = $inventoryHandoffData;
                    unset($updateInventoryHandoff['created_at'], $updateInventoryHandoff['created_by_user_id']);
                    $this->erpDb->table('erp_module_integration_requests')
                        ->where('id', (int)$existingInventoryHandoff['id'])
                        ->update($updateInventoryHandoff);
                } else {
                    $this->erpDb->table('erp_module_integration_requests')->insert($inventoryHandoffData);
                }
            }

            $inventoryMirUpdate = $this->onlyColumns('erp_module_integration_requests', array(
                'request_status' => 'completed',
                'response_json' => $this->jsonEncode($payload),
                'processed_at' => $this->now(),
                'error_message' => null
            ), true);

            if (!empty($inventoryMirUpdate)) {
                $this->erpDb->table('erp_module_integration_requests')
                    ->where('request_id', $originalErpRequestId)
                    ->where('source_module', 'inventory')
                    ->where('target_module', 'procurement')
                    ->update($inventoryMirUpdate);
            }

            $poUpdate = $this->onlyColumns('proc_pm_purchase_orders', array(
                'inventory_send_status' => $inboundOk ? 'sent' : 'pending',
                'inventory_sent_at' => $inboundOk ? $this->now() : null,
                'erp_inventory_request_id' => $originalErpRequestId,
                'po_status' => $inboundOk ? 'sent_to_inventory' : (isset($po['po_status']) ? $po['po_status'] : 'vendor_accepted'),
                'updated_at' => $this->now()
            ));

            if (!empty($poUpdate)) {
                $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->update($poUpdate);
            }

            if ($inboundOk) {
                $this->db->table('proc_pm_sourcing_requests')
                    ->where('id', (int)$po['sourcing_request_id'])
                    ->update(array(
                        'po_status' => 'sent_to_inventory',
                        'sourcing_status' => 'po_sent_to_inventory',
                        'updated_at' => $this->now()
                    ));
            }

            return $inboundOk;
        } catch (\Throwable $e) {
            $poUpdate = $this->onlyColumns('proc_pm_purchase_orders', array(
                'inventory_send_status' => 'failed',
                'updated_at' => $this->now()
            ));

            if (!empty($poUpdate)) {
                $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->update($poUpdate);
            }

            return false;
        }
    }

    private function ensurePoDispatchColumns()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            $columns = $this->tableColumns('proc_pm_purchase_orders');
            if (!in_array('finance_send_status', $columns, true)) {
                $this->db->query("ALTER TABLE `proc_pm_purchase_orders` ADD `finance_send_status` varchar(80) NOT NULL DEFAULT 'pending' AFTER `inventory_send_status`");
                unset($this->columnsCache['proc:proc_pm_purchase_orders'], $this->columnsCache['proc_pm_purchase_orders']);
            }
            if (!in_array('finance_sent_at', $this->tableColumns('proc_pm_purchase_orders'), true)) {
                $this->db->query("ALTER TABLE `proc_pm_purchase_orders` ADD `finance_sent_at` datetime DEFAULT NULL AFTER `finance_send_status`");
                unset($this->columnsCache['proc:proc_pm_purchase_orders'], $this->columnsCache['proc_pm_purchase_orders']);
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * Send accepted PO (with linked invoice summary when present) to Finance.
     * Inventory already receives the same PO via pushPoToInventory.
     */
    public function pushPoToFinance($poId, array $extra = array())
    {
        $this->ensurePoDispatchColumns();
        $poId = (int) $poId;
        $payload = $this->purchaseOrderPayload($poId);

        if (empty($payload)) {
            return false;
        }

        $po = $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->get(1)->getRowArray();
        if (empty($po)) {
            return false;
        }

        $ctx = array(
            'brand_id' => isset($po['brand_id']) ? (int) $po['brand_id'] : 0,
            'branch_id' => isset($po['branch_id']) ? (int) $po['branch_id'] : 0,
            'user_id' => isset($po['created_by_user_id']) ? (int) $po['created_by_user_id'] : 0,
        );

        $financePolicy = $this->integrationService()->financeDispatchPolicy($ctx);
        if (!empty($financePolicy['manual_only'])) {
            $poUpdate = $this->onlyColumns('proc_pm_purchase_orders', array(
                'finance_send_status' => 'not_required',
                'updated_at' => $this->now(),
            ));
            if (!empty($poUpdate)) {
                $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->update($poUpdate);
            }
            return true;
        }

        $linkedInvoice = array();
        try {
            $invoiceRow = $this->db->table('proc_pm_vendor_invoices')
                ->where('po_id', $poId)
                ->where('status !=', 'deleted')
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            if (!empty($invoiceRow)) {
                $linkedInvoice = array(
                    'invoice_id' => (int) ($invoiceRow['id'] ?? 0),
                    'invoice_no' => (string) ($invoiceRow['invoice_no'] ?? ''),
                    'invoice_type' => (string) ($invoiceRow['invoice_type'] ?? ''),
                    'invoice_status' => (string) ($invoiceRow['invoice_status'] ?? ''),
                    'verification_status' => (string) ($invoiceRow['verification_status'] ?? ''),
                    'finance_send_status' => (string) ($invoiceRow['finance_send_status'] ?? ''),
                    'total_amount' => (float) ($invoiceRow['total_amount'] ?? 0),
                );
            }
        } catch (\Throwable $e) {
        }

        if (!empty($extra['linked_invoice']) && is_array($extra['linked_invoice'])) {
            $linkedInvoice = array_merge($linkedInvoice, $extra['linked_invoice']);
        }

        $originalErpRequestId = isset($payload['original_erp_request_id']) ? (int) $payload['original_erp_request_id'] : 0;
        if ($originalErpRequestId <= 0 && !empty($payload['request_no'])) {
            try {
                $found = $this->erpDb->table('erp_requests')
                    ->select('id')
                    ->where('brand_id', $ctx['brand_id'])
                    ->where('request_no', (string) $payload['request_no'])
                    ->get(1)
                    ->getRowArray();
                $originalErpRequestId = !empty($found['id']) ? (int) $found['id'] : 0;
            } catch (\Throwable $e) {
                $originalErpRequestId = 0;
            }
        }

        $payload['target_module'] = 'finance';
        $payload['request_type'] = 'procurement_purchase_order_finance_handoff';
        $payload['vendor_accept_status'] = 'accepted';
        $payload['sent_to_finance_at'] = $this->now();
        $payload['brand_id'] = $ctx['brand_id'];
        $payload['branch_id'] = $ctx['branch_id'];
        $payload['linked_invoice'] = $linkedInvoice;
        if (!isset($payload['references']) || !is_array($payload['references'])) {
            $payload['references'] = array();
        }
        $payload['references']['dispatch_target'] = 'finance';
        $payload['references']['invoice_id'] = (int) ($linkedInvoice['invoice_id'] ?? 0);
        $payload['references']['invoice_no'] = isset($linkedInvoice['invoice_no']) ? $linkedInvoice['invoice_no'] : null;
        $payload['package'] = array(
            'purchase_order' => array(
                'po_id' => $poId,
                'po_no' => isset($payload['po_no']) ? $payload['po_no'] : null,
                'sourcing_request_id' => isset($payload['sourcing_request_id']) ? $payload['sourcing_request_id'] : null,
                'request_no' => isset($payload['request_no']) ? $payload['request_no'] : null,
                'erp_request_id' => $originalErpRequestId > 0 ? $originalErpRequestId : null,
                'finance_handoff_id' => isset($payload['finance_handoff_id']) ? $payload['finance_handoff_id'] : null,
                'quotation_id' => isset($payload['quotation_id']) ? $payload['quotation_id'] : null,
                'total_amount' => isset($payload['total_amount']) ? $payload['total_amount'] : null,
            ),
            'invoice' => $linkedInvoice,
            'dispatch_targets' => array('finance', 'inventory'),
        );

        $encoded = $this->jsonEncode($payload);
        $handoffData = $this->onlyColumns('erp_module_integration_requests', array(
            'request_id' => $originalErpRequestId > 0 ? $originalErpRequestId : null,
            'brand_id' => $ctx['brand_id'] > 0 ? $ctx['brand_id'] : null,
            'branch_id' => $ctx['branch_id'] > 0 ? $ctx['branch_id'] : null,
            'source_module' => 'procurement',
            'target_module' => 'finance',
            'request_key' => 'procurement.purchase_order.vendor_accepted',
            'reference_type' => 'proc_pm_purchase_order',
            'reference_id' => $poId,
            'request_status' => 'pending',
            'payload_json' => $encoded,
            'request_json' => $encoded,
            'created_by_user_id' => $ctx['user_id'] > 0 ? $ctx['user_id'] : null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
            'error_message' => null,
        ), true);

        if (empty($handoffData)) {
            return false;
        }

        try {
            $existing = null;
            if ($originalErpRequestId > 0) {
                $existing = $this->erpDb->table('erp_module_integration_requests')
                    ->select('id')
                    ->where('request_id', $originalErpRequestId)
                    ->where('source_module', 'procurement')
                    ->where('target_module', 'finance')
                    ->where('reference_type', 'proc_pm_purchase_order')
                    ->where('reference_id', $poId)
                    ->get(1)
                    ->getRowArray();
            } else {
                $existing = $this->erpDb->table('erp_module_integration_requests')
                    ->select('id')
                    ->where('source_module', 'procurement')
                    ->where('target_module', 'finance')
                    ->where('reference_type', 'proc_pm_purchase_order')
                    ->where('reference_id', $poId)
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
            }

            if (!empty($existing['id'])) {
                $updateData = $handoffData;
                unset($updateData['created_at'], $updateData['created_by_user_id']);
                $this->erpDb->table('erp_module_integration_requests')
                    ->where('id', (int) $existing['id'])
                    ->update($updateData);
            } else {
                $dispatch = $this->integrationService()->dispatchOutbound($ctx, 'finance', $handoffData);
                if (empty($dispatch['success'])) {
                    // Fall back to direct insert if dispatcher returns manual mode without insert.
                    try {
                        $this->erpDb->table('erp_module_integration_requests')->insert($handoffData);
                    } catch (\Throwable $e) {
                        $poUpdate = $this->onlyColumns('proc_pm_purchase_orders', array(
                            'finance_send_status' => 'failed',
                            'updated_at' => $this->now(),
                        ));
                        if (!empty($poUpdate)) {
                            $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->update($poUpdate);
                        }
                        return false;
                    }
                }
            }

            $poUpdate = $this->onlyColumns('proc_pm_purchase_orders', array(
                'finance_send_status' => 'sent',
                'finance_sent_at' => $this->now(),
                'updated_at' => $this->now(),
            ));
            if (!empty($poUpdate)) {
                $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->update($poUpdate);
            }

            return true;
        } catch (\Throwable $e) {
            $poUpdate = $this->onlyColumns('proc_pm_purchase_orders', array(
                'finance_send_status' => 'failed',
                'updated_at' => $this->now(),
            ));
            if (!empty($poUpdate)) {
                $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->update($poUpdate);
            }
            return false;
        }
    }

    public function financeDecision($user, $handoffId, $action, $note)
    {
        $handoffId = (int) $handoffId;
        $action = strtolower(trim((string) $action));
        $note = trim((string) $note);
        if ($handoffId <= 0) {
            return array('success' => false, 'message' => 'Invalid finance handoff.');
        }
        if (!in_array($action, array('approve', 'reject'), true)) {
            return array('success' => false, 'message' => 'Choose approve or reject.');
        }

        $brandId = $this->brandId($user);
        $handoff = $this->db->table('proc_pm_finance_handoffs fh')
            ->select('fh.*')
            ->where('fh.id', $handoffId)
            ->where('fh.brand_id', $brandId)
            ->get(1)
            ->getRowArray();

        if (empty($handoff)) {
            return array('success' => false, 'message' => 'Finance handoff not found.');
        }

        $now = $this->now();
        $policy = $this->financeDispatchPolicyForUser($user);
        $manualOnly = !empty($policy['manual_only']);

        // Connected Finance: write the decision only into common erp_db tables,
        // then pull status back into Procurement workflow via sync.
        if (!$manualOnly) {
            $erpRequestId = (int) ($handoff['erp_finance_request_id'] ?? 0);
            if ($erpRequestId <= 0) {
                return array(
                    'success' => false,
                    'message' => 'No ERP finance request is linked yet. Send to Finance first so the decision can be recorded in common erp_requests tables.',
                );
            }

            $recorded = $this->recordFinanceDecisionInErp(
                $user,
                $handoff,
                $erpRequestId,
                $action === 'approve' ? 'approved' : 'rejected',
                $note !== '' ? $note : ($action === 'approve' ? 'Accepted from Finance.' : 'Rejected from Finance.')
            );
            if (empty($recorded['success'])) {
                return $recorded;
            }

            $sync = $this->syncFinanceStatusesFromErp($user, $brandId);
            $poNo = '';
            $poId = 0;
            try {
                $po = $this->db->table('proc_pm_purchase_orders')
                    ->select('id, po_no')
                    ->where('finance_handoff_id', $handoffId)
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                if (!empty($po)) {
                    $poId = (int) ($po['id'] ?? 0);
                    $poNo = (string) ($po['po_no'] ?? '');
                }
            } catch (\Throwable $e) {
            }

            $status = $action === 'approve' ? 'approved' : 'rejected';
            $message = $action === 'approve' ? 'Finance approved via ERP.' : 'Finance rejected via ERP.';
            if ($action === 'approve' && $poNo !== '') {
                $message = 'Finance approved via ERP. Purchase order ' . $poNo . ' is ready.';
            }

            return array(
                'success' => true,
                'message' => $message,
                'data' => array(
                    'handoff_id' => $handoffId,
                    'finance_status' => $status,
                    'erp_request_id' => $erpRequestId,
                    'po_id' => $poId,
                    'po_no' => $poNo,
                    'sync' => $sync,
                ),
            );
        }

        if ($action === 'approve') {
            $status = 'manual_approved';
            $defaultNote = 'Approved inside Procurement (Finance module not connected).';
            $update = $this->onlyColumns('proc_pm_finance_handoffs', array(
                'finance_status' => $status,
                'finance_note' => $note !== '' ? $note : $defaultNote,
                'approved_at' => $now,
                'reviewed_at' => $now,
                'approved_by_user_id' => $this->userId($user),
                'updated_at' => $now,
            ));
            if (!empty($update)) {
                $this->db->table('proc_pm_finance_handoffs')->where('id', $handoffId)->update($update);
            }
            if (!empty($handoff['sourcing_request_id'])) {
                $this->db->table('proc_pm_sourcing_requests')->where('id', (int) $handoff['sourcing_request_id'])->update($this->onlyColumns('proc_pm_sourcing_requests', array(
                    'finance_status' => 'approved',
                    'sourcing_status' => 'finance_approved',
                    'po_status' => 'generating',
                    'updated_at' => $now,
                )));
            }

            $poResult = $this->createPurchaseOrderFromApprovedFinance($handoffId, array(), $user);
            $poOk = !empty($poResult['success']);
            $poNo = '';
            $poId = 0;
            if ($poOk && !empty($poResult['data']) && is_array($poResult['data'])) {
                $poNo = (string) ($poResult['data']['po_no'] ?? '');
                $poId = (int) ($poResult['data']['id'] ?? ($poResult['data']['po_id'] ?? 0));
            }
            if (!empty($handoff['sourcing_request_id'])) {
                $this->db->table('proc_pm_sourcing_requests')->where('id', (int) $handoff['sourcing_request_id'])->update($this->onlyColumns('proc_pm_sourcing_requests', array(
                    'po_status' => ($poOk && $poNo !== '') ? 'created' : 'not_started',
                    'updated_at' => $this->now(),
                )));
            }

            $message = 'Finance approved.';
            if ($poOk && $poNo !== '') {
                $message = 'Finance approved. Purchase order ' . $poNo . ' generated automatically.';
            } elseif ($poOk) {
                $message = 'Finance approved. Purchase order is ready.';
            } elseif (!empty($poResult['message'])) {
                $message = 'Finance approved, but PO was not created: ' . $poResult['message'];
            }

            return array(
                'success' => true,
                'message' => $message,
                'data' => array(
                    'handoff_id' => $handoffId,
                    'finance_status' => $status,
                    'po_auto_generated' => ($poOk && $poNo !== '') ? 1 : 0,
                    'po_id' => $poId,
                    'po_no' => $poNo,
                    'po_result' => $poResult,
                ),
            );
        }

        $update = $this->onlyColumns('proc_pm_finance_handoffs', array(
            'finance_status' => 'rejected',
            'finance_note' => $note !== '' ? $note : 'Rejected inside Procurement.',
            'updated_at' => $now,
        ));
        if (!empty($update)) {
            $this->db->table('proc_pm_finance_handoffs')->where('id', $handoffId)->update($update);
        }
        return array('success' => true, 'message' => 'Handoff rejected in Procurement.', 'data' => array('handoff_id' => $handoffId));
    }

    /**
     * Persist Finance approve/reject into shared erp_db tables only
     * (erp_requests + erp_module_integration_requests). No new procurement tables.
     */
    private function recordFinanceDecisionInErp($user, array $handoff, $erpRequestId, $decision, $note)
    {
        if (empty($this->erpDb) || (int) $erpRequestId <= 0) {
            return array('success' => false, 'message' => 'ERP database is not available.');
        }

        $brandId = $this->brandId($user);
        $handoffId = (int) ($handoff['id'] ?? 0);
        $decision = strtolower(trim((string) $decision));
        $isApproved = $decision === 'approved';
        $now = $this->now();
        $note = trim((string) $note);

        $response = array(
            'finance_status' => $isApproved ? 'approved' : 'rejected',
            'decision' => $isApproved ? 'approved' : 'rejected',
            'finance_note' => $note,
            'decision_note' => $note,
            'approved_at' => $isApproved ? $now : null,
            'rejected_at' => $isApproved ? null : $now,
            'handoff_id' => $handoffId,
            'handoff_no' => (string) ($handoff['handoff_no'] ?? ''),
            'source' => 'finance_module',
        );

        try {
            $erpUpdate = $this->onlyColumns('erp_requests', array(
                'request_status' => $isApproved ? 'approved' : 'rejected',
                'approval_status' => $isApproved ? 'approved' : 'rejected',
                'fulfillment_status' => $isApproved ? 'finance_approved' : 'finance_rejected',
                'approved_at' => $isApproved ? $now : null,
                'rejected_at' => $isApproved ? null : $now,
                'response_payload_json' => $this->jsonEncode($response),
                'updated_by_user_id' => $this->userId($user),
                'updated_at' => $now,
            ), true);

            if (!empty($erpUpdate)) {
                $this->erpDb->table('erp_requests')
                    ->where('id', (int) $erpRequestId)
                    ->where('brand_id', $brandId)
                    ->update($erpUpdate);
            }

            $outbound = $this->erpDb->table('erp_module_integration_requests')
                ->select('id')
                ->where('request_id', (int) $erpRequestId)
                ->where('source_module', 'procurement')
                ->where('target_module', 'finance')
                ->where('reference_type', 'proc_pm_finance_handoff')
                ->where('reference_id', $handoffId)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();

            $outboundUpdate = $this->onlyColumns('erp_module_integration_requests', array(
                'request_status' => $isApproved ? 'completed' : 'rejected',
                'response_json' => $this->jsonEncode($response),
                'processed_at' => $now,
                'updated_at' => $now,
                'error_message' => null,
            ), true);

            if (!empty($outbound['id']) && !empty($outboundUpdate)) {
                $this->erpDb->table('erp_module_integration_requests')
                    ->where('id', (int) $outbound['id'])
                    ->update($outboundUpdate);
            }

            $inboundExisting = $this->erpDb->table('erp_module_integration_requests')
                ->select('id')
                ->where('request_id', (int) $erpRequestId)
                ->where('source_module', 'finance')
                ->where('target_module', 'procurement')
                ->where('reference_type', 'proc_pm_finance_handoff')
                ->where('reference_id', $handoffId)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();

            $inboundData = $this->onlyColumns('erp_module_integration_requests', array(
                'request_id' => (int) $erpRequestId,
                'brand_id' => $brandId,
                'branch_id' => isset($handoff['branch_id']) ? (int) $handoff['branch_id'] : $this->branchId($user),
                'source_module' => 'finance',
                'target_module' => 'procurement',
                'request_key' => $isApproved ? 'finance.purchase_approval.approved' : 'finance.purchase_approval.rejected',
                'reference_type' => 'proc_pm_finance_handoff',
                'reference_id' => $handoffId,
                'request_status' => $isApproved ? 'completed' : 'rejected',
                'payload_json' => $this->jsonEncode($response),
                'request_json' => $this->jsonEncode($response),
                'response_json' => $this->jsonEncode($response),
                'created_by_user_id' => $this->userId($user),
                'created_at' => $now,
                'updated_at' => $now,
                'processed_at' => $now,
                'error_message' => null,
            ), true);

            if (!empty($inboundExisting['id'])) {
                $inboundUpdate = $inboundData;
                unset($inboundUpdate['created_at'], $inboundUpdate['created_by_user_id']);
                if (!empty($inboundUpdate)) {
                    $this->erpDb->table('erp_module_integration_requests')
                        ->where('id', (int) $inboundExisting['id'])
                        ->update($inboundUpdate);
                }
            } elseif (!empty($inboundData)) {
                $this->erpDb->table('erp_module_integration_requests')->insert($inboundData);
            }

            return array('success' => true, 'message' => 'Finance decision stored in ERP common tables.');
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Unable to store Finance decision in ERP: ' . $e->getMessage());
        }
    }
}
