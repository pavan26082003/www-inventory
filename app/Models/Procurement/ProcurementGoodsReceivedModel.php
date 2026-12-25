<?php

namespace App\Models\Procurement;

/**
 * Local Goods Received Notes for brands without Inventory (Pro+Fin / Proc-only).
 * GRNs are tagged to the PO (and related invoice when present) and emailed to the vendor.
 */
class ProcurementGoodsReceivedModel extends ProcurementWorkflowBaseModel
{
    private $grnTable = 'proc_pm_goods_receipts';
    private $poTable = 'proc_pm_purchase_orders';
    private $poItemTable = 'proc_pm_purchase_order_items';

    public function isAvailableForUser($user)
    {
        try {
            $caps = (new ProcurementDashboardModel())->moduleCaps($user);
            return empty($caps['has_inventory']);
        } catch (\Throwable $e) {
            return true;
        }
    }

    public function screenData($user)
    {
        $brandId = $this->brandId($user);
        if ($brandId <= 0 || !$this->isAvailableForUser($user)) {
            return array(
                'available' => false,
                'awaiting' => array(),
                'grns' => array(),
                'summary' => array('awaiting' => 0, 'grns' => 0, 'emailed' => 0),
            );
        }

        $this->ensureTables();

        $awaiting = $this->awaitingReceiptRows($brandId);
        $grns = $this->grnRegister($brandId);

        return array(
            'available' => true,
            'awaiting' => $awaiting,
            'grns' => $grns,
            'summary' => array(
                'awaiting' => count($awaiting),
                'grns' => count($grns),
            ),
        );
    }

    /**
     * Internal GRN snapshot for a PO — used by returns/PRN across Inv and Proc brands.
     */
    public function grnContextForPo($brandId, $poId)
    {
        $brandId = (int) $brandId;
        $poId = (int) $poId;
        if ($brandId <= 0 || $poId <= 0) {
            return array();
        }

        $this->ensureTables();
        try {
            $grn = $this->db->table($this->grnTable)
                ->where('brand_id', $brandId)
                ->where('po_id', $poId)
                ->where('status', 'active')
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            if (empty($grn)) {
                return array();
            }
            $items = array();
            try {
                $items = $this->db->table('proc_pm_goods_receipt_items')
                    ->where('grn_id', (int) $grn['id'])
                    ->orderBy('line_no', 'ASC')
                    ->get()
                    ->getResultArray();
            } catch (\Throwable $e) {
            }

            return array(
                'source' => 'procurement',
                'grn_id' => (int) ($grn['id'] ?? 0),
                'grn_no' => (string) ($grn['grn_no'] ?? ''),
                'grn_date' => (string) ($grn['grn_date'] ?? ''),
                'po_id' => $poId,
                'po_no' => (string) ($grn['po_no'] ?? ''),
                'item_count' => (int) ($grn['item_count'] ?? count($items)),
                'received_qty' => (float) ($grn['received_qty'] ?? 0),
                'items' => $items,
            );
        } catch (\Throwable $e) {
            return array();
        }
    }

    public function createGrn($user, $poId, array $input = array())
    {
        if (!$this->isAvailableForUser($user)) {
            return array('success' => false, 'message' => 'Goods Received / GRN is only available when Inventory is not connected.');
        }

        $brandId = $this->brandId($user);
        $poId = (int) $poId;
        if ($brandId <= 0 || $poId <= 0) {
            return array('success' => false, 'message' => 'Brand or purchase order context is missing.');
        }

        $this->ensureTables();

        $po = $this->poContext($poId, $brandId);
        if (empty($po)) {
            return array('success' => false, 'message' => 'Purchase order not found.');
        }

        $accept = strtolower(trim((string) ($po['vendor_accept_status'] ?? '')));
        if ($accept !== 'accepted') {
            return array('success' => false, 'message' => 'Vendor must accept the PO before creating a GRN.');
        }

        $existing = $this->db->table($this->grnTable)
            ->where('brand_id', $brandId)
            ->where('po_id', $poId)
            ->where('status', 'active')
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        if (!empty($existing) && empty($input['force_new'])) {
            return array(
                'success' => true,
                'message' => 'GRN already tagged to this PO: ' . (string) ($existing['grn_no'] ?? ''),
                'data' => array(
                    'grn_id' => (int) ($existing['id'] ?? 0),
                    'grn_no' => (string) ($existing['grn_no'] ?? ''),
                    'already_exists' => true,
                ),
            );
        }

        $items = $this->db->table($this->poItemTable)
            ->where('po_id', $poId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();
        if (empty($items)) {
            return array('success' => false, 'message' => 'Purchase order has no line items to receive.');
        }

        // Always auto-generate GRN number (no user alert / manual entry).
        $grnNo = 'PGRN-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $grnDate = date('Y-m-d');

        $receivedQty = 0.0;
        $lineRows = array();
        $lineNo = 0;
        $receivedByPoItem = array();
        if (isset($input['lines']) && is_array($input['lines'])) {
            foreach ($input['lines'] as $lineInput) {
                if (!is_array($lineInput)) {
                    continue;
                }
                $poItemId = (int) ($lineInput['po_item_id'] ?? 0);
                if ($poItemId <= 0) {
                    continue;
                }
                $receivedByPoItem[$poItemId] = (float) ($lineInput['received_qty'] ?? 0);
            }
        }

        foreach ($items as $item) {
            $lineNo++;
            $ordered = (float) ($item['ordered_qty'] ?? 0);
            $poItemId = (int) ($item['id'] ?? 0);
            $lineReceived = array_key_exists($poItemId, $receivedByPoItem)
                ? (float) $receivedByPoItem[$poItemId]
                : $ordered;
            if ($lineReceived < 0) {
                $lineReceived = 0;
            }
            // Do not allow receiving more than ordered on the PO.
            if ($ordered > 0 && $lineReceived > $ordered) {
                $lineReceived = $ordered;
            }
            $receivedQty += $lineReceived;
            $lineRows[] = array(
                'po_item_id' => $poItemId,
                'line_no' => (int) ($item['line_no'] ?? $lineNo),
                'item_code' => (string) ($item['item_code'] ?? ''),
                'item_name' => (string) ($item['item_name'] ?? ''),
                'uom' => (string) ($item['uom'] ?? 'Nos'),
                'ordered_qty' => $ordered,
                'received_qty' => $lineReceived,
            );
        }
        $itemCount = 0;
        foreach ($lineRows as $line) {
            if ((float) ($line['received_qty'] ?? 0) > 0) {
                $itemCount++;
            }
        }
        if ($receivedQty <= 0 || $itemCount <= 0) {
            return array('success' => false, 'message' => 'Enter received quantity greater than zero for at least one item.');
        }

        $invoiceId = (int) ($input['invoice_id'] ?? 0);
        $invoiceNo = trim((string) ($input['invoice_no'] ?? ''));
        if ($invoiceId <= 0) {
            $invoice = $this->latestInvoiceForPo($brandId, $poId);
            $invoiceId = (int) ($invoice['id'] ?? 0);
            if ($invoiceNo === '') {
                $invoiceNo = (string) ($invoice['invoice_no'] ?? '');
            }
        }

        $now = $this->now();
        $payload = array(
            'brand_id' => $brandId,
            'po_id' => $poId,
            'po_no' => (string) ($po['po_no'] ?? ''),
            'sourcing_request_id' => (int) ($po['sourcing_request_id'] ?? 0) ?: null,
            'request_no' => (string) ($po['request_no'] ?? ''),
            'vendor_id' => (int) ($po['vendor_id'] ?? 0) ?: null,
            'invoice_id' => $invoiceId > 0 ? $invoiceId : null,
            'invoice_no' => $invoiceNo !== '' ? $invoiceNo : null,
            'grn_no' => $grnNo,
            'grn_date' => $grnDate,
            'item_count' => $itemCount,
            'received_qty' => $receivedQty,
            'remarks' => 'Internal goods receipt note (not sent to vendor).',
            'status' => 'active',
            'vendor_email_status' => 'not_required',
            'created_by_user_id' => $this->userId($user),
            'created_at' => $now,
            'updated_at' => $now,
        );

        try {
            $this->db->transStart();
            $this->db->table($this->grnTable)->insert($this->filterPayload($payload));
            $grnId = (int) $this->db->insertID();

            foreach ($lineRows as $line) {
                $this->db->table('proc_pm_goods_receipt_items')->insert(array(
                    'grn_id' => $grnId,
                    'brand_id' => $brandId,
                    'po_id' => $poId,
                    'po_item_id' => $line['po_item_id'],
                    'line_no' => $line['line_no'],
                    'item_code' => $line['item_code'],
                    'item_name' => $line['item_name'],
                    'uom' => $line['uom'],
                    'ordered_qty' => $line['ordered_qty'],
                    'received_qty' => $line['received_qty'],
                    'created_at' => $now,
                ));
            }
            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return array('success' => false, 'message' => 'Unable to store GRN lines.');
            }
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Unable to store GRN: ' . $e->getMessage());
        }

        try {
            $this->db->table($this->poTable)->where('id', $poId)->update(array(
                'po_status' => 'goods_received',
                'inventory_send_status' => 'not_required',
                'updated_at' => $now,
            ));
        } catch (\Throwable $e) {
        }

        $sourcingId = (int) ($po['sourcing_request_id'] ?? 0);
        if ($sourcingId > 0) {
            try {
                $this->db->table('proc_pm_sourcing_requests')
                    ->where('id', $sourcingId)
                    ->update(array(
                        'po_status' => 'goods_received',
                        'updated_at' => $now,
                    ));
            } catch (\Throwable $e) {
            }
        }

        $message = 'GRN ' . $grnNo . ' recorded internally for '
            . $itemCount . ' item' . ($itemCount === 1 ? '' : 's')
            . ' · total qty ' . rtrim(rtrim(number_format($receivedQty, 3, '.', ''), '0'), '.')
            . ' · tagged to PO ' . (string) ($po['po_no'] ?? '') . '.';

        try {
            $this->addActivity(
                $sourcingId,
                'po.grn_created',
                'GRN created',
                $message,
                array(
                    'po_id' => $poId,
                    'grn_id' => $grnId,
                    'grn_no' => $grnNo,
                    'item_count' => $itemCount,
                    'received_qty' => $receivedQty,
                    'invoice_id' => $invoiceId,
                    'internal_only' => true,
                ),
                $this->userId($user)
            );
        } catch (\Throwable $e) {
        }

        return array(
            'success' => true,
            'message' => $message,
            'data' => array(
                'grn_id' => $grnId,
                'grn_no' => $grnNo,
                'po_id' => $poId,
                'po_no' => (string) ($po['po_no'] ?? ''),
                'item_count' => $itemCount,
                'received_qty' => $receivedQty,
                'lines' => $lineRows,
                'invoice_id' => $invoiceId,
                'invoice_no' => $invoiceNo,
                'internal_only' => true,
            ),
        );
    }

    public function resendGrnEmail($user, $grnId)
    {
        return array(
            'success' => false,
            'message' => 'GRN is an internal receipt note and is not emailed to the vendor.',
        );
    }

    private function awaitingReceiptRows($brandId)
    {
        $pos = $this->db->table($this->poTable . ' po')
            ->select('po.id, po.po_no, po.po_date, po.total_amount, po.vendor_accept_status, po.vendor_id, po.sourcing_request_id, po.quotation_id, sr.request_no, sr.title AS sourcing_title, v.vendor_name, v.email AS vendor_email')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = po.vendor_id', 'left')
            ->where('po.brand_id', (int) $brandId)
            ->where('po.vendor_accept_status', 'accepted')
            ->orderBy('po.id', 'DESC')
            ->get()
            ->getResultArray();

        $rows = array();
        foreach ($pos as $po) {
            $poId = (int) ($po['id'] ?? 0);
            $existing = $this->db->table($this->grnTable)
                ->select('id')
                ->where('brand_id', (int) $brandId)
                ->where('po_id', $poId)
                ->where('status', 'active')
                ->get(1)
                ->getRowArray();
            if (!empty($existing)) {
                continue;
            }

            $invoice = $this->latestInvoiceForPo($brandId, $poId);
            $po['invoice_id'] = (int) ($invoice['id'] ?? 0);
            $po['invoice_no'] = (string) ($invoice['invoice_no'] ?? '');
            $po['invoice_total'] = (float) ($invoice['total_amount'] ?? 0);
            $po['items'] = $this->db->table($this->poItemTable)
                ->where('po_id', $poId)
                ->orderBy('line_no', 'ASC')
                ->get()
                ->getResultArray();
            $totalQty = 0.0;
            foreach ($po['items'] as $item) {
                $totalQty += (float) ($item['ordered_qty'] ?? 0);
            }
            $po['item_count'] = count($po['items']);
            $po['total_ordered_qty'] = $totalQty;
            $rows[] = $po;
        }

        return $rows;
    }

    private function grnRegister($brandId)
    {
        $rows = $this->db->table($this->grnTable . ' g')
            ->select('g.*, v.vendor_name, v.email AS vendor_email, sr.request_no AS sourcing_request_no, sr.title AS sourcing_title')
            ->join('proc_vendors v', 'v.id = g.vendor_id', 'left')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = g.sourcing_request_id', 'left')
            ->where('g.brand_id', (int) $brandId)
            ->where('g.status', 'active')
            ->orderBy('g.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as $i => $row) {
            if (empty($rows[$i]['request_no']) && !empty($row['sourcing_request_no'])) {
                $rows[$i]['request_no'] = $row['sourcing_request_no'];
            }
            if (empty($rows[$i]['vendor_email']) && !empty($row['vendor_id'])) {
                try {
                    $vendor = $this->db->table('proc_vendors')
                        ->select('email, primary_contact_email')
                        ->where('id', (int) $row['vendor_id'])
                        ->get(1)
                        ->getRowArray();
                    $email = trim((string) ($vendor['email'] ?? ''));
                    if ($email === '') {
                        $email = trim((string) ($vendor['primary_contact_email'] ?? ''));
                    }
                    $rows[$i]['vendor_email'] = $email;
                } catch (\Throwable $e) {
                }
            }

            try {
                $lines = $this->db->table('proc_pm_goods_receipt_items')
                    ->where('grn_id', (int) ($row['id'] ?? 0))
                    ->orderBy('line_no', 'ASC')
                    ->get()
                    ->getResultArray();
            } catch (\Throwable $e) {
                $lines = array();
            }
            $rows[$i]['items'] = $lines;
            if (empty($rows[$i]['item_count'])) {
                $rows[$i]['item_count'] = count($lines);
            }
        }

        return $rows;
    }

    private function poContext($poId, $brandId)
    {
        return $this->db->table($this->poTable . ' po')
            ->select('po.*, sr.request_no, sr.title AS sourcing_title, v.vendor_name, v.email AS vendor_email, v.primary_contact_email')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = po.vendor_id', 'left')
            ->where('po.id', (int) $poId)
            ->where('po.brand_id', (int) $brandId)
            ->get(1)
            ->getRowArray();
    }

    private function latestInvoiceForPo($brandId, $poId)
    {
        try {
            $row = $this->db->table('proc_pm_vendor_invoices')
                ->where('brand_id', (int) $brandId)
                ->where('po_id', (int) $poId)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function sendGrnEmailToVendor($user, $grnId, $isResend = false)
    {
        $brandId = $this->brandId($user);
        $grnId = (int) $grnId;
        $this->ensureTables();

        $grn = $this->db->table($this->grnTable . ' g')
            ->select('g.*, po.total_amount AS po_total, po.po_date, sr.request_no AS req_no, sr.title AS sourcing_title, v.vendor_name, v.email AS vendor_email, v.primary_contact_email')
            ->join($this->poTable . ' po', 'po.id = g.po_id', 'left')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = g.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = g.vendor_id', 'left')
            ->where('g.id', $grnId)
            ->where('g.brand_id', $brandId)
            ->get(1)
            ->getRowArray();

        if (empty($grn)) {
            return array('success' => false, 'message' => 'GRN not found.');
        }

        $to = trim((string) ($grn['vendor_email'] ?? ''));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $to = trim((string) ($grn['primary_contact_email'] ?? ''));
        }
        if (($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) && !empty($grn['vendor_id'])) {
            try {
                $vendor = $this->db->table('proc_vendors')
                    ->select('email, primary_contact_email')
                    ->where('id', (int) $grn['vendor_id'])
                    ->get(1)
                    ->getRowArray();
                $to = trim((string) ($vendor['email'] ?? ''));
                if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
                    $to = trim((string) ($vendor['primary_contact_email'] ?? ''));
                }
            } catch (\Throwable $e) {
            }
        }

        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->markGrnEmailStatus($grnId, 'failed', 'Vendor email is missing or invalid.');
            return array('success' => false, 'message' => 'Vendor email is missing or invalid.');
        }

        $requestNo = (string) ($grn['request_no'] ?? ($grn['req_no'] ?? ''));
        $poNo = (string) ($grn['po_no'] ?? '');
        $grnNo = (string) ($grn['grn_no'] ?? '');
        $subject = ($isResend ? 'Resent: ' : '') . 'Goods Received Note ' . $grnNo . ' - ' . ($poNo !== '' ? $poNo : 'Purchase Order');

        $items = $this->db->table($this->poItemTable)
            ->where('po_id', (int) ($grn['po_id'] ?? 0))
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();

        $itemRows = '';
        foreach ($items as $item) {
            $itemRows .= '<tr>'
                . '<td style="padding:8px;border-bottom:1px solid #e5e7eb;">' . htmlspecialchars((string) ($item['item_name'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>'
                . '<td style="padding:8px;border-bottom:1px solid #e5e7eb;text-align:right;">' . htmlspecialchars((string) ($item['ordered_qty'] ?? '0'), ENT_QUOTES, 'UTF-8') . '</td>'
                . '<td style="padding:8px;border-bottom:1px solid #e5e7eb;">' . htmlspecialchars((string) ($item['uom'] ?? 'Nos'), ENT_QUOTES, 'UTF-8') . '</td>'
                . '</tr>';
        }
        if ($itemRows === '') {
            $itemRows = '<tr><td colspan="3" style="padding:12px;color:#6b7280;">No line items.</td></tr>';
        }

        $html = '<div style="font-family:Arial,sans-serif;color:#0f172a;line-height:1.5;">'
            . '<h2 style="margin:0 0 12px;">Goods Received Note</h2>'
            . '<p style="margin:0 0 16px;color:#475569;">We confirm goods have been received against your purchase order. This GRN is tagged to the request/PO below.</p>'
            . '<table style="width:100%;border-collapse:collapse;margin:0 0 16px;background:#f8fafc;border:1px solid #e2e8f0;">'
            . '<tr><td style="padding:10px;color:#64748b;width:34%;">GRN No</td><td style="padding:10px;font-weight:700;">' . htmlspecialchars($grnNo, ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:10px;color:#64748b;">GRN Date</td><td style="padding:10px;">' . htmlspecialchars((string) ($grn['grn_date'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:10px;color:#64748b;">Purchase Request</td><td style="padding:10px;">' . htmlspecialchars($requestNo !== '' ? $requestNo : '-', ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:10px;color:#64748b;">PO No</td><td style="padding:10px;">' . htmlspecialchars($poNo !== '' ? $poNo : '-', ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:10px;color:#64748b;">Invoice</td><td style="padding:10px;">' . htmlspecialchars((string) (($grn['invoice_no'] ?? '') !== '' ? $grn['invoice_no'] : '-'), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:10px;color:#64748b;">Received Qty</td><td style="padding:10px;">' . htmlspecialchars((string) ($grn['received_qty'] ?? '0'), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '</table>'
            . '<table style="width:100%;border-collapse:collapse;margin:0 0 16px;">'
            . '<thead><tr style="background:#0f172a;color:#fff;"><th style="padding:8px;text-align:left;">Item</th><th style="padding:8px;text-align:right;">Qty</th><th style="padding:8px;text-align:left;">UOM</th></tr></thead>'
            . '<tbody>' . $itemRows . '</tbody></table>'
            . (!empty($grn['remarks']) ? '<p style="color:#64748b;"><strong>Remarks:</strong> ' . htmlspecialchars((string) $grn['remarks'], ENT_QUOTES, 'UTF-8') . '</p>' : '')
            . '</div>';

        $alt = "Goods Received Note {$grnNo}\nPO: {$poNo}\nRequest: {$requestNo}\nInvoice: " . (string) ($grn['invoice_no'] ?? '-') . "\n";

        try {
            $settings = new ProcurementSettingsModel();
            $identity = $settings->resolvedMailIdentity($brandId);
            $result = $settings->dispatchMail($brandId, $to, $subject, $html, $alt, null, $identity);
            $this->logGrnEmail($grn, $to, $subject, $result);

            if (!empty($result['success'])) {
                $this->markGrnEmailStatus($grnId, 'sent', null);
                return array(
                    'success' => true,
                    'message' => ($isResend ? 'GRN email resent to vendor.' : 'GRN emailed to vendor.') . ' Sent to ' . $to . '.',
                    'data' => array('recipient' => $to, 'grn_no' => $grnNo),
                );
            }

            $msg = (string) ($result['message'] ?? 'Email failed.');
            $this->markGrnEmailStatus($grnId, 'failed', $msg);
            return array('success' => false, 'message' => $msg, 'data' => array('recipient' => $to));
        } catch (\Throwable $e) {
            $this->markGrnEmailStatus($grnId, 'failed', $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    private function markGrnEmailStatus($grnId, $status, $error = null)
    {
        try {
            $payload = array(
                'vendor_email_status' => $status,
                'vendor_email_last_error' => $error,
                'updated_at' => $this->now(),
            );
            if ($status === 'sent') {
                $payload['vendor_email_sent_at'] = $this->now();
            }
            $this->db->table($this->grnTable)->where('id', (int) $grnId)->update($payload);
        } catch (\Throwable $e) {
        }
    }

    private function logGrnEmail(array $grn, $toEmail, $subject, array $sent)
    {
        try {
            $this->db->table('proc_pm_email_logs')->insert(array(
                'brand_id' => (int) ($grn['brand_id'] ?? 0),
                'sourcing_request_id' => (int) ($grn['sourcing_request_id'] ?? 0) ?: null,
                'rfq_id' => null,
                'vendor_id' => (int) ($grn['vendor_id'] ?? 0) ?: null,
                'email_to' => trim((string) $toEmail),
                'subject' => (string) $subject,
                'email_status' => !empty($sent['success']) ? 'sent' : 'failed',
                'error_message' => !empty($sent['success']) ? null : (string) ($sent['message'] ?? 'Email failed.'),
                'created_at' => $this->now(),
            ));
        } catch (\Throwable $e) {
        }
    }

    private function filterPayload(array $payload)
    {
        try {
            $columns = $this->db->getFieldNames($this->grnTable);
        } catch (\Throwable $e) {
            return $payload;
        }
        $clean = array();
        foreach ($payload as $key => $value) {
            if (in_array($key, $columns, true)) {
                $clean[$key] = $value;
            }
        }
        return $clean;
    }

    private function ensureTables()
    {
        static $ready = false;
        if ($ready) {
            return;
        }

        try {
            $this->db->query("CREATE TABLE IF NOT EXISTS `proc_pm_goods_receipts` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `brand_id` bigint UNSIGNED NOT NULL DEFAULT 1,
              `po_id` bigint UNSIGNED NOT NULL,
              `po_no` varchar(80) DEFAULT NULL,
              `sourcing_request_id` bigint UNSIGNED DEFAULT NULL,
              `request_no` varchar(120) DEFAULT NULL,
              `vendor_id` bigint UNSIGNED DEFAULT NULL,
              `invoice_id` bigint UNSIGNED DEFAULT NULL,
              `invoice_no` varchar(120) DEFAULT NULL,
              `grn_no` varchar(80) NOT NULL,
              `grn_date` date DEFAULT NULL,
              `item_count` int UNSIGNED NOT NULL DEFAULT 0,
              `received_qty` decimal(18,3) DEFAULT 0,
              `remarks` text,
              `status` varchar(30) NOT NULL DEFAULT 'active',
              `vendor_email_status` varchar(30) DEFAULT 'pending',
              `vendor_email_last_error` text,
              `vendor_email_sent_at` datetime DEFAULT NULL,
              `created_by_user_id` bigint UNSIGNED DEFAULT NULL,
              `created_at` datetime DEFAULT NULL,
              `updated_at` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_proc_grn_po` (`brand_id`,`po_id`),
              KEY `idx_proc_grn_no` (`brand_id`,`grn_no`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $this->db->query("CREATE TABLE IF NOT EXISTS `proc_pm_goods_receipt_items` (
              `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
              `grn_id` bigint UNSIGNED NOT NULL,
              `brand_id` bigint UNSIGNED NOT NULL DEFAULT 1,
              `po_id` bigint UNSIGNED NOT NULL,
              `po_item_id` bigint UNSIGNED DEFAULT NULL,
              `line_no` int UNSIGNED NOT NULL DEFAULT 1,
              `item_code` varchar(100) DEFAULT NULL,
              `item_name` varchar(255) DEFAULT NULL,
              `uom` varchar(80) DEFAULT 'Nos',
              `ordered_qty` decimal(18,3) NOT NULL DEFAULT 0,
              `received_qty` decimal(18,3) NOT NULL DEFAULT 0,
              `created_at` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_proc_grn_item_grn` (`grn_id`),
              KEY `idx_proc_grn_item_po` (`brand_id`,`po_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $alters = array(
                'sourcing_request_id' => "ALTER TABLE `proc_pm_goods_receipts` ADD COLUMN `sourcing_request_id` bigint UNSIGNED DEFAULT NULL AFTER `po_no`",
                'request_no' => "ALTER TABLE `proc_pm_goods_receipts` ADD COLUMN `request_no` varchar(120) DEFAULT NULL AFTER `sourcing_request_id`",
                'vendor_id' => "ALTER TABLE `proc_pm_goods_receipts` ADD COLUMN `vendor_id` bigint UNSIGNED DEFAULT NULL AFTER `request_no`",
                'invoice_id' => "ALTER TABLE `proc_pm_goods_receipts` ADD COLUMN `invoice_id` bigint UNSIGNED DEFAULT NULL AFTER `vendor_id`",
                'invoice_no' => "ALTER TABLE `proc_pm_goods_receipts` ADD COLUMN `invoice_no` varchar(120) DEFAULT NULL AFTER `invoice_id`",
                'item_count' => "ALTER TABLE `proc_pm_goods_receipts` ADD COLUMN `item_count` int UNSIGNED NOT NULL DEFAULT 0 AFTER `grn_date`",
                'vendor_email_status' => "ALTER TABLE `proc_pm_goods_receipts` ADD COLUMN `vendor_email_status` varchar(30) DEFAULT 'pending' AFTER `status`",
                'vendor_email_last_error' => "ALTER TABLE `proc_pm_goods_receipts` ADD COLUMN `vendor_email_last_error` text AFTER `vendor_email_status`",
                'vendor_email_sent_at' => "ALTER TABLE `proc_pm_goods_receipts` ADD COLUMN `vendor_email_sent_at` datetime DEFAULT NULL AFTER `vendor_email_last_error`",
            );
            $fields = array();
            try {
                $fields = $this->db->getFieldNames($this->grnTable);
            } catch (\Throwable $e) {
            }
            foreach ($alters as $column => $sql) {
                if (!in_array($column, $fields, true)) {
                    try {
                        $this->db->query($sql);
                    } catch (\Throwable $e) {
                    }
                }
            }
            $ready = true;
        } catch (\Throwable $e) {
        }
    }
}
