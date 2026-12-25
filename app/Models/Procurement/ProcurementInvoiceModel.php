<?php

namespace App\Models\Procurement;

class ProcurementInvoiceModel extends ProcurementWorkflowBaseModel
{
    private $invoiceTable = 'proc_pm_vendor_invoices';
    private $itemTable = 'proc_pm_vendor_invoice_items';
    private $tokenTable = 'proc_pm_vendor_invoice_tokens';
    private $emailLogTable = 'proc_pm_vendor_invoice_email_logs';

    private function tableReady($table)
    {
        try {
            return $this->db->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function moduleReady()
    {
        return $this->tableReady($this->invoiceTable)
            && $this->tableReady($this->itemTable)
            && $this->tableReady($this->tokenTable);
    }

    public function vendorInvoices($brandId)
    {
        if (!$this->tableReady($this->invoiceTable)) {
            return array();
        }

        $rows = $this->db->table($this->invoiceTable . ' vi')
            ->select('vi.*, po.po_no, po.po_date, po.expected_delivery_date, po.payment_terms, po.total_amount AS po_total_amount, po.vendor_accept_status, sr.request_no, sr.title AS sourcing_title, v.vendor_name, v.email, v.primary_contact_email, v.phone, v.gstin, v.tax_id')
            ->join('proc_pm_purchase_orders po', 'po.id = vi.po_id', 'left')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = vi.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = vi.vendor_id', 'left')
            ->where('vi.brand_id', (int) $brandId)
            ->where('vi.status !=', 'deleted')
            ->orderBy('vi.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as $i => $row) {
            $rows[$i] = \App\Services\procurement\ProcurementVendorContactService::applyResolvedEmail($row);
            $rows[$i]['items'] = $this->invoiceItems((int) $row['id']);
        }

        return $rows;
    }

    public function invoiceItems($invoiceId)
    {
        if (!$this->tableReady($this->itemTable)) {
            return array();
        }

        return $this->db->table($this->itemTable)
            ->where('invoice_id', (int) $invoiceId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function purchaseOrdersReadyForInvoice($brandId)
    {
        if (!$this->tableReady('proc_pm_purchase_orders')) {
            return array();
        }

        return $this->db->table('proc_pm_purchase_orders po')
            ->select('po.*, sr.request_no, sr.title AS sourcing_title, sr.erp_request_id, v.vendor_name, v.email, v.phone, v.gstin, v.tax_id')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = po.vendor_id', 'left')
            ->where('po.brand_id', (int) $brandId)
            ->where('po.po_status !=', 'cancelled')
            ->orderBy('po.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function requestInvoiceFromVendor($user, $poId, $invoiceType = 'final')
    {
        if (!$this->moduleReady()) {
            return array('success' => false, 'message' => 'Invoice tables are missing. Run database_patches/procurement_vendor_invoice_flow.sql first.');
        }

        $poId = (int) $poId;
        $invoiceType = $this->normalizeInvoiceType($invoiceType);

        if ($poId <= 0) {
            return array('success' => false, 'message' => 'Invalid purchase order.');
        }

        $po = $this->poWithContext($poId, $this->brandId($user));
        if (empty($po)) {
            return array('success' => false, 'message' => 'Purchase order not found.');
        }

        if (empty($po['email']) || !filter_var($po['email'], FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Vendor email is missing or invalid. Update the vendor master first.');
        }

        $token = $this->createInvoiceToken($po, $invoiceType, 'invoice_request', $this->userId($user));
        $url = $this->publicInvoiceUrl($token['token']);
        $mail = $this->sendInvoiceRequestEmail($po, $invoiceType, $url, 'request');

        $this->logInvoiceEmail($po, null, $invoiceType, 'request', $po['email'], $mail);

        $requestedStatus = $invoiceType === 'advance' ? 'advance_invoice_requested' : 'invoice_requested';
        $update = $this->onlyExistingColumns('proc_pm_purchase_orders', array(
            'po_status' => $requestedStatus,
            'invoice_flow_status' => $requestedStatus,
            'last_invoice_requested_at' => $this->now(),
            'updated_at' => $this->now()
        ));
        if (!empty($update)) {
            $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->update($update);
        }

        $this->addActivity(
            (int) $po['sourcing_request_id'],
            'invoice.requested.' . $invoiceType,
            ucfirst($invoiceType) . ' invoice requested',
            'Invoice upload link sent to vendor for PO ' . (string) $po['po_no'],
            array('po_id' => $poId, 'invoice_type' => $invoiceType, 'upload_url' => $url, 'mail' => $mail),
            $this->userId($user)
        );

        if (empty($mail['success'])) {
            return array('success' => false, 'message' => 'Invoice request link created, but email failed: ' . (isset($mail['message']) ? $mail['message'] : 'Mail failed.'), 'data' => array('upload_url' => $url));
        }

        return array('success' => true, 'message' => ucfirst($invoiceType) . ' invoice request email sent to vendor.', 'data' => array('upload_url' => $url));
    }

    public function receiveInvoice($user, $input, $file = null)
    {
        if (!$this->moduleReady()) {
            return array('success' => false, 'message' => 'Invoice tables are missing. Run database_patches/procurement_vendor_invoice_flow.sql first.');
        }

        $poId = $this->safeInt(isset($input['po_id']) ? $input['po_id'] : 0);
        if ($poId <= 0) {
            return array('success' => false, 'message' => 'Select purchase order.');
        }

        $po = $this->poWithContext($poId, $this->brandId($user));
        if (empty($po)) {
            return array('success' => false, 'message' => 'Purchase order not found.');
        }

        $result = $this->storeInvoice($po, $input, $file, 'internal', $this->userId($user));
        if (empty($result['success'])) {
            return $result;
        }

        return $this->finalizeReceivedInvoiceRoute($user, $result, $po);
    }

    public function publicInvoiceContext($token)
    {
        if (!$this->moduleReady()) {
            return array('success' => false, 'message' => 'Invoice upload is not available.');
        }

        $token = trim((string) $token);
        if ($token === '') {
            return array('success' => false, 'message' => 'Invoice upload link is missing.');
        }

        $row = $this->db->table($this->tokenTable)
            ->where('token', $token)
            ->where('status', 'active')
            ->get(1)
            ->getRowArray();

        if (empty($row)) {
            return array('success' => false, 'message' => 'Invoice upload link is invalid or already used.');
        }

        if (!empty($row['expires_at']) && strtotime($row['expires_at']) < time()) {
            $this->db->table($this->tokenTable)->where('id', (int) $row['id'])->update(array('status' => 'expired', 'updated_at' => $this->now()));
            return array('success' => false, 'message' => 'Invoice upload link has expired.');
        }

        $po = $this->poWithContext((int) $row['po_id'], (int) $row['brand_id']);
        if (empty($po)) {
            return array('success' => false, 'message' => 'Purchase order is no longer available.');
        }

        return array('success' => true, 'message' => 'OK', 'token' => $row, 'po' => $po, 'invoice_type' => $this->normalizeInvoiceType($row['invoice_type']));
    }

    public function submitPublicInvoice($token, $input, $file = null)
    {
        $context = $this->publicInvoiceContext($token);
        if (empty($context['success'])) {
            return $context;
        }

        $input['po_id'] = (int) $context['po']['id'];
        $input['invoice_type'] = $context['invoice_type'];
        $result = $this->storeInvoice($context['po'], $input, $file, 'vendor_portal', null);

        if (!empty($result['success'])) {
            $this->db->table($this->tokenTable)->where('id', (int) $context['token']['id'])->update(array(
                'status' => 'used',
                'used_at' => $this->now(),
                'invoice_id' => (int) $result['data']['invoice_id'],
                'updated_at' => $this->now()
            ));
            $systemUser = array(
                'brand_id' => (int) ($context['po']['brand_id'] ?? 0),
                'user_id' => 0,
                'id' => 0,
            );
            return $this->finalizeReceivedInvoiceRoute($systemUser, $result, $context['po']);
        }

        return $result;
    }

    public function sendInvoiceToFinance($user, $invoiceId)
    {
        return $this->sendInvoiceToFinanceAndInventory($user, $invoiceId);
    }

    public function sendInvoiceToFinanceAndInventory($user, $invoiceId)
    {
        $invoiceId = (int) $invoiceId;
        if ($invoiceId <= 0) {
            return array('success' => false, 'message' => 'Invalid invoice.');
        }

        $invoice = $this->invoiceWithContext($invoiceId, $this->brandId($user));
        if (empty($invoice)) {
            return array('success' => false, 'message' => 'Invoice not found.');
        }

        if (in_array(strtolower((string) $invoice['document_quality']), array('unreadable', 'missing_pages'), true)) {
            return array('success' => false, 'message' => 'Invoice document is marked as ' . $invoice['document_quality'] . '. Request a better copy before sending to Finance.');
        }

        if ((string) $invoice['verification_status'] !== 'verified') {
            return array('success' => false, 'message' => 'Verify the invoice before sending it to Finance.');
        }

        if (empty($invoice['attachment_path'])) {
            return array('success' => false, 'message' => 'Upload the vendor invoice soft copy before sending it to Finance.');
        }

        $financePolicy = $this->integrationService()->financeDispatchPolicy($this->procurementContext($user));
        $inventoryPolicy = $this->integrationService()->inventoryDispatchPolicy($this->procurementContext($user));
        $financeManual = !empty($financePolicy['manual_only']);
        $inventoryManual = !empty($inventoryPolicy['manual_only']);

        // When Finance is not connected, keep invoice settled in Procurement.
        // If Inventory IS connected, still notify Inventory (Brand 2: Pro+Inv, no Fin).
        if ($financeManual) {
            $payload = $this->buildInvoiceFinancePayload($invoice, $invoiceId, 'recorded_in_procurement');
            $inventoryMirId = 0;
            if (!$inventoryManual) {
                $inventoryMirId = $this->notifyInventoryInvoiceHandoff($user, $invoice, $payload, 'recorded_in_procurement', 0);
            }
            $invoiceUpdate = $this->onlyExistingColumns($this->invoiceTable, array(
                'finance_send_status' => 'sent',
                'finance_payment_status' => 'recorded_in_procurement',
                'finance_sent_at' => $this->now(),
                'inventory_send_status' => $inventoryManual ? 'not_required' : (($inventoryMirId > 0) ? 'sent' : 'pending'),
                'invoice_status' => 'stored_in_procurement',
                'updated_at' => $this->now(),
            ));
            if (!empty($invoiceUpdate)) {
                $this->db->table($this->invoiceTable)->where('id', $invoiceId)->update($invoiceUpdate);
            }
            $this->updatePurchaseOrderInvoiceStatus((int) ($invoice['po_id'] ?? 0), 'sent_to_finance');
            $this->addActivity(
                (int) ($invoice['sourcing_request_id'] ?? 0),
                'invoice.stored.procurement',
                'Invoice stored in Procurement',
                'Invoice ' . ($invoice['invoice_no'] ?? '') . ' recorded locally (Finance module not connected).',
                array('invoice_id' => $invoiceId, 'inventory_mir_id' => $inventoryMirId),
                $this->userId($user)
            );
            return array(
                'success' => true,
                'message' => !$inventoryManual
                    ? 'Invoice recorded in Procurement (Finance unavailable). Inventory was notified.'
                    : 'Invoice stored in Procurement. Finance and Inventory modules are not connected for this brand.',
                'data' => array(
                    'invoice_id' => $invoiceId,
                    'finance_payment_status' => 'recorded_in_procurement',
                    'local_only' => true,
                    'inventory_mir_id' => $inventoryMirId,
                ),
            );
        }

        $threeWay = $this->validateThreeWayMatchBeforeFinance($invoice, $inventoryManual);

        // Always share final invoices with Inventory for delivery / expected inbound,
        // even when Finance is blocked waiting for GRN three-way match.
        $inventoryMirId = 0;
        $invoiceTypeNorm = $this->normalizeInvoiceType($invoice['invoice_type'] ?? 'final');
        $isAdvanceInvoice = $invoiceTypeNorm === 'advance'
            || strtolower(trim((string) ($invoice['payment_stage'] ?? ''))) === 'before_delivery';
        if (!$inventoryManual && !$isAdvanceInvoice) {
            try {
                $poId = (int) ($invoice['po_id'] ?? 0);
                $brandId = (int) ($invoice['brand_id'] ?? 0);
                if ($poId > 0 && $brandId > 0) {
                    $logistics = new \App\Models\Inventory\InventoryLogisticsModel();
                    $logistics->createExpectedInboundFromPurchaseOrder(array(
                        'po_id' => $poId,
                        'brand_id' => $brandId,
                        'branch_id' => (int) ($invoice['branch_id'] ?? 0),
                        'vendor_id' => (int) ($invoice['vendor_id'] ?? 0),
                        'expected_delivery_date' => (string) ($invoice['expected_delivery_date'] ?? ''),
                    ));
                }
            } catch (\Throwable $e) {
                log_message('warning', 'Invoice send inbound heal failed: ' . $e->getMessage());
            }
            $invPayload = $this->buildInvoiceFinancePayload(
                $invoice,
                $invoiceId,
                empty($threeWay['ok']) ? 'awaiting_goods_receipt' : 'pending_finance'
            );
            $inventoryMirId = $this->notifyInventoryInvoiceHandoff(
                $user,
                $invoice,
                $invPayload,
                empty($threeWay['ok']) ? 'awaiting_goods_receipt' : 'pending_finance',
                0
            );
            if ($inventoryMirId > 0) {
                try {
                    $this->db->table($this->invoiceTable)->where('id', $invoiceId)->update($this->onlyExistingColumns($this->invoiceTable, array(
                        'inventory_send_status' => 'sent',
                        'inventory_integration_id' => $inventoryMirId,
                        'inventory_sent_at' => $this->now(),
                        'updated_at' => $this->now(),
                    )));
                } catch (\Throwable $e) {
                }
            }
        }

        if (empty($threeWay['ok'])) {
            $msg = (string) ($threeWay['message'] ?? 'Invoice cannot be sent to Finance until PO, receiving and invoice quantities are aligned.');
            if ($inventoryMirId > 0) {
                $msg = 'Inventory notified for delivery / expected inbound. Finance still waiting: ' . $msg;
            }
            return array(
                'success' => true,
                'message' => $msg,
                'data' => array(
                    'invoice_id' => $invoiceId,
                    'inventory_integration_id' => $inventoryMirId,
                    'finance_blocked' => true,
                    'finance_block_reason' => (string) ($threeWay['message'] ?? ''),
                ),
            );
        }

        $payload = $this->buildInvoiceFinancePayload($invoice, $invoiceId, 'pending_finance');
        $requestKey = $this->invoiceFinanceRequestKey($payload['invoice_type']);
        $financeMirId = $this->ensureFinanceInvoiceMir($user, $invoice, $invoiceId, $payload, $requestKey);
        if ($financeMirId <= 0) {
            return array(
                'success' => $inventoryMirId > 0,
                'message' => $inventoryMirId > 0
                    ? 'Inventory notified for delivery. Finance handoff failed: could not create the Finance integration request in ERP.'
                    : 'Finance handoff failed: could not create the Finance integration request in ERP.',
                'data' => array(
                    'invoice_id' => $invoiceId,
                    'inventory_integration_id' => $inventoryMirId,
                    'finance_blocked' => true,
                ),
            );
        }

        $alreadySent = (string) $invoice['finance_send_status'] === 'sent'
            && (int) ($invoice['finance_integration_id'] ?? 0) === $financeMirId;
        if ($alreadySent) {
            return array(
                'success' => true,
                'message' => 'Invoice is already sent to Finance.'
                    . ($inventoryMirId > 0 ? ' Inventory also has the delivery handoff.' : ''),
                'data' => array(
                    'integration_id' => $financeMirId,
                    'inventory_integration_id' => $inventoryMirId,
                    'finance_payment_status' => (string) ($invoice['finance_payment_status'] ?? 'pending_finance'),
                ),
            );
        }

        // Refresh Inventory MIR with finance id when available (Brand 3: inventoryManual skips).
        if (!$inventoryManual && !$isAdvanceInvoice) {
            $inventoryMirId = $this->notifyInventoryInvoiceHandoff($user, $invoice, $payload, 'pending_finance', $financeMirId) ?: $inventoryMirId;
        } elseif ($inventoryManual) {
            try {
                $this->db->table($this->invoiceTable)->where('id', $invoiceId)->update($this->onlyExistingColumns($this->invoiceTable, array(
                    'inventory_send_status' => 'not_required',
                    'updated_at' => $this->now(),
                )));
            } catch (\Throwable $e) {
            }
        } else {
            // Advance invoices: optional inventory notify was previously skipped; keep prior later block behavior.
        }
        $this->updateErpRequestInvoicePaymentState(
            !empty($invoice['erp_request_id']) ? (int) $invoice['erp_request_id'] : 0,
            $invoice,
            $payload,
            'pending_finance',
            array('finance_integration_id' => $financeMirId, 'inventory_integration_id' => $inventoryMirId)
        );

        $invoiceUpdate = array(
            'finance_send_status' => 'sent',
            'finance_payment_status' => 'pending_finance',
            'finance_integration_id' => $financeMirId,
            'finance_sent_at' => $this->now(),
            'inventory_send_status' => $inventoryMirId > 0 ? 'sent' : 'pending',
            'inventory_integration_id' => $inventoryMirId > 0 ? $inventoryMirId : null,
            'inventory_sent_at' => $inventoryMirId > 0 ? $this->now() : null,
            'invoice_status' => 'sent_to_finance',
            'updated_at' => $this->now(),
        );
        $invoiceUpdate = $this->onlyExistingColumns($this->invoiceTable, $invoiceUpdate);
        if (!empty($invoiceUpdate)) {
            $this->db->table($this->invoiceTable)->where('id', $invoiceId)->update($invoiceUpdate);
        }

        // Payment lifecycle is owned by Finance; procurement only tracks handoff.
        $this->updatePurchaseOrderInvoiceStatus((int) $invoice['po_id'], 'sent_to_finance');

        $this->addActivity(
            (int) $invoice['sourcing_request_id'],
            'invoice.sent.finance',
            'Invoice sent to Finance',
            'Invoice ' . $invoice['invoice_no'] . ' sent to Finance. Inventory notified.',
            array('invoice_id' => $invoiceId, 'finance_integration_id' => $financeMirId, 'inventory_integration_id' => $inventoryMirId),
            $this->userId($user)
        );

        return array(
            'success' => true,
            'message' => 'Invoice sent to Finance. Inventory request updated.',
            'data' => array(
                'integration_id' => $financeMirId,
                'inventory_integration_id' => $inventoryMirId,
                'finance_payment_status' => 'pending_finance',
            ),
        );
    }

    /**
     * Pull Finance approval / bank payment status back into procurement invoices and Inventory ERP rows.
     */
    public function syncFinancePaymentStatusesFromErp($user = null, $brandId = null)
    {
        if (!$this->tableReady($this->invoiceTable)) {
            return array('success' => false, 'message' => 'Invoice tables are missing.');
        }

        $brandId = $brandId !== null ? (int) $brandId : $this->brandId($user);
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand not found.');
        }

        $rows = $this->db->table($this->invoiceTable)
            ->where('brand_id', $brandId)
            ->where('finance_send_status', 'sent')
            ->whereNotIn('finance_payment_status', array('paid', 'rejected', 'cancelled'))
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $synced = 0;
        $updated = 0;
        $paid = 0;
        $rejected = 0;
        $repaired = 0;

        foreach ($rows as $invoice) {
            $synced++;
            $invoiceId = (int) ($invoice['id'] ?? 0);
            $erpRequestId = (int) ($invoice['erp_request_id'] ?? 0);
            $currentStatus = strtolower(trim((string) ($invoice['finance_payment_status'] ?? '')));

            if ((int) ($invoice['finance_integration_id'] ?? 0) <= 0) {
                $fullInvoice = $this->invoiceWithContext($invoiceId, $brandId);
                if (!empty($fullInvoice)) {
                    $repairMirId = $this->ensureFinanceInvoiceMir($user, $fullInvoice, $invoiceId);
                    if ($repairMirId > 0) {
                        $repairUpdate = $this->onlyExistingColumns($this->invoiceTable, array(
                            'finance_integration_id' => $repairMirId,
                            'updated_at' => $this->now(),
                        ));
                        if ($invoiceId > 0 && !empty($repairUpdate)) {
                            $this->db->table($this->invoiceTable)->where('id', $invoiceId)->update($repairUpdate);
                        }
                        $invoice['finance_integration_id'] = $repairMirId;
                        $repaired++;
                    }
                }
            }

            $financeBridge = $this->erpBridgeFinanceStatus($erpRequestId, 'proc_pm_vendor_invoice', $invoiceId);
            $bankStatus = $this->lookupFinanceBankPaymentStatus($brandId, $invoiceId);
            $resolved = $this->resolveInvoicePaymentStatus($financeBridge, $bankStatus, $currentStatus);

            if ($resolved === '' || $resolved === $currentStatus) {
                continue;
            }

            $fullInvoice = $this->invoiceWithContext($invoiceId, $brandId);
            if (empty($fullInvoice)) {
                continue;
            }

            $payload = $this->buildInvoiceFinancePayload($fullInvoice, $invoiceId, $resolved, array(
                'finance_bridge' => $financeBridge,
                'bank_payment' => $bankStatus,
            ));

            $this->applyInvoicePaymentStatusUpdate($user, $fullInvoice, $resolved, $payload, array(
                'finance_bridge' => $financeBridge,
                'bank_payment' => $bankStatus,
            ));
            $updated++;

            if ($resolved === 'paid') {
                $paid++;
            } elseif ($resolved === 'rejected') {
                $rejected++;
            }
        }

        return array(
            'success' => true,
            'message' => 'Invoice payment statuses synced from Finance.',
            'data' => array(
                'checked' => $synced,
                'updated' => $updated,
                'repaired' => $repaired,
                'paid' => $paid,
                'rejected' => $rejected,
            ),
        );
    }

    /**
     * Targeted payment sync for one vendor invoice (used after Finance bank payment callback).
     */
    public function syncInvoicePaymentStatusFromFinance($invoiceId, $brandId = null, array $bankHint = array())
    {
        if (!$this->tableReady($this->invoiceTable)) {
            return array('success' => false, 'updated' => false, 'message' => 'Invoice tables are missing.');
        }

        $invoiceId = (int) $invoiceId;
        $brandId = $brandId !== null ? (int) $brandId : $this->brandId(null);
        if ($invoiceId <= 0 || $brandId <= 0) {
            return array('success' => false, 'updated' => false, 'message' => 'Invoice id and brand are required.');
        }

        $fullInvoice = $this->invoiceWithContext($invoiceId, $brandId);
        if (empty($fullInvoice)) {
            return array('success' => false, 'updated' => false, 'message' => 'Invoice not found.');
        }

        $currentStatus = strtolower(trim((string) ($fullInvoice['finance_payment_status'] ?? '')));
        if (in_array($currentStatus, array('paid', 'rejected', 'cancelled'), true)) {
            $adviceStatus = strtolower(trim((string) ($fullInvoice['payment_advice_status'] ?? 'not_generated')));
            if ($currentStatus === 'paid' && in_array($adviceStatus, array('', 'not_generated'), true) && strtolower(trim((string) ($bankHint['status'] ?? ''))) === 'paid') {
                \App\Services\procurement\ProcurementPaymentAdviceService::afterFinancePaymentSuccess($invoiceId, $brandId, $bankHint, $this->userId($user), true);
            }
            return array('success' => true, 'updated' => false, 'skipped' => true, 'status' => $currentStatus);
        }

        $erpRequestId = (int) ($fullInvoice['erp_request_id'] ?? 0);
        $financeBridge = $this->erpBridgeFinanceStatus($erpRequestId, 'proc_pm_vendor_invoice', $invoiceId);
        $bankStatus = $this->lookupFinanceBankPaymentStatus($brandId, $invoiceId);
        if (!empty($bankHint)) {
            $bankStatus = array_merge($bankStatus, $bankHint);
            if (!empty($bankHint['status'])) {
                $bankStatus['status'] = strtolower(trim((string) $bankHint['status']));
            }
        }

        $resolved = $this->resolveInvoicePaymentStatus($financeBridge, $bankStatus, $currentStatus);
        if ($resolved === '' || $resolved === $currentStatus) {
            if (strtolower(trim((string) ($bankHint['status'] ?? ''))) === 'paid') {
                $resolved = 'paid';
            } else {
                return array('success' => true, 'updated' => false, 'skipped' => true, 'status' => $currentStatus);
            }
        }

        $payload = $this->buildInvoiceFinancePayload($fullInvoice, $invoiceId, $resolved, array(
            'finance_bridge' => $financeBridge,
            'bank_payment' => $bankStatus,
        ));

        $this->applyInvoicePaymentStatusUpdate(null, $fullInvoice, $resolved, $payload, array(
            'finance_bridge' => $financeBridge,
            'bank_payment' => $bankStatus,
        ));

        try {
            if (strtolower(trim((string) ($fullInvoice['invoice_type'] ?? ''))) === 'advance') {
                (new \App\Services\procurement\ProcurementAdvancePaymentService())
                    ->mirrorAdvanceInvoice($brandId, $fullInvoice, $resolved, $bankStatus);
            }
        } catch (\Throwable $e) {
        }

        return array(
            'success' => true,
            'updated' => true,
            'invoice_id' => $invoiceId,
            'status' => $resolved,
        );
    }

    /**
     * Sync payment status for all sent invoices linked to one PO (Inventory inbound drawer).
     */
    public function syncFinancePaymentStatusesForPo($user, $brandId, $poId)
    {
        $poId = (int) $poId;
        $brandId = (int) $brandId;
        if ($poId <= 0 || $brandId <= 0 || !$this->tableReady($this->invoiceTable)) {
            return array('success' => true, 'checked' => 0, 'updated' => 0);
        }

        $rows = $this->db->table($this->invoiceTable)
            ->where('brand_id', $brandId)
            ->where('po_id', $poId)
            ->where('finance_send_status', 'sent')
            ->whereNotIn('finance_payment_status', array('paid', 'rejected', 'cancelled'))
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $updated = 0;
        foreach ($rows as $invoice) {
            $result = $this->syncInvoicePaymentStatusFromFinance((int) ($invoice['id'] ?? 0), $brandId);
            if (!empty($result['updated'])) {
                $updated++;
            }
        }

        return array('success' => true, 'checked' => count($rows), 'updated' => $updated);
    }

    protected function validateThreeWayMatchBeforeFinance(array $invoice, $inventoryManual = null)
    {
        $poId = (int) ($invoice['po_id'] ?? 0);
        $brandId = (int) ($invoice['brand_id'] ?? 0);
        $invoiceAmount = (float) ($invoice['total_amount'] ?? 0);
        $poAmount = (float) ($invoice['po_total_amount'] ?? 0);
        $invoiceType = $this->normalizeInvoiceType($invoice['invoice_type'] ?? 'final');
        $paymentStage = strtolower(trim((string) ($invoice['payment_stage'] ?? '')));
        $isAdvance = $invoiceType === 'advance' || $paymentStage === 'before_delivery';
        $issues = array();

        if ($inventoryManual === null) {
            try {
                $inventoryManual = !empty($this->integrationService()->inventoryDispatchPolicy(array(
                    'brand_id' => $brandId,
                ))['manual_only']);
            } catch (\Throwable $e) {
                $inventoryManual = false;
            }
        }

        if ($poId <= 0) {
            $issues[] = 'Purchase order is not linked to this invoice.';
        }

        if ($invoiceAmount <= 0) {
            $issues[] = 'Invoice amount must be greater than zero.';
        }

        if ($poAmount > 0 && $invoiceAmount > ($poAmount * 1.05)) {
            $issues[] = 'Invoice amount exceeds PO total by more than 5%.';
        }

        /*
         * Advance/down-payment invoices are intentionally paid before delivery.
         * Final invoices:
         * - Inventory connected → require Inventory inbound / GRN
         * - Inventory local (proc-only / pro+fin) → require Procurement local GRN or invoice GRN reference
         */
        if (!$isAdvance && empty($inventoryManual)) {
            $receivedQty = $this->lookupReceivedQtyForPo($brandId, $poId);
            $grnReference = trim((string) ($invoice['grn_reference'] ?? ''));
            if ($poId > 0 && $receivedQty <= 0 && $grnReference === '') {
                $issues[] = 'No goods have been received in Inventory for this PO yet. Receive inbound delivery / GRN before sending final invoice to Finance.';
            }
        } elseif (!$isAdvance && !empty($inventoryManual)) {
            $grnReference = trim((string) ($invoice['grn_reference'] ?? ''));
            $localGrn = $this->lookupLocalGrnForPo($brandId, $poId);
            if ($poId > 0 && $grnReference === '' && $localGrn === '') {
                $issues[] = 'Record a Goods Received Note in Procurement (or enter GRN reference on the invoice) before sending the final invoice to Finance.';
            }
        }

        if (!empty($issues)) {
            return array(
                'ok' => false,
                'message' => implode(' ', $issues),
                'issues' => $issues,
            );
        }

        return array(
            'ok' => true,
            'message' => $isAdvance
                ? 'Advance invoice check passed. GRN is not required before advance payment.'
                : (!empty($inventoryManual)
                    ? 'Match passed using Procurement local GRN / GRN reference (Inventory module not connected).'
                    : 'Three-way match passed.'),
            'issues' => array(),
        );
    }

    protected function lookupLocalGrnForPo($brandId, $poId)
    {
        $brandId = (int) $brandId;
        $poId = (int) $poId;
        if ($brandId <= 0 || $poId <= 0) {
            return '';
        }
        try {
            $this->ensureLocalGrnTable();
            $row = $this->db->table('proc_pm_goods_receipts')
                ->select('grn_no')
                ->where('brand_id', $brandId)
                ->where('po_id', $poId)
                ->where('status', 'active')
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            return trim((string) ($row['grn_no'] ?? ''));
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function ensureLocalGrnTable()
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
              `grn_no` varchar(80) NOT NULL,
              `grn_date` date DEFAULT NULL,
              `received_qty` decimal(18,3) DEFAULT 0,
              `remarks` text,
              `status` varchar(30) NOT NULL DEFAULT 'active',
              `created_by_user_id` bigint UNSIGNED DEFAULT NULL,
              `created_at` datetime DEFAULT NULL,
              `updated_at` datetime DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_proc_grn_po` (`brand_id`,`po_id`),
              KEY `idx_proc_grn_no` (`brand_id`,`grn_no`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $ready = true;
        } catch (\Throwable $e) {
        }
    }

    protected function lookupReceivedQtyForPo($brandId, $poId)
    {
        $brandId = (int) $brandId;
        $poId = (int) $poId;
        if ($brandId <= 0 || $poId <= 0) {
            return 0.0;
        }

        try {
            $cfg = new \Config\Inventory_Database();
            $db = $cfg::connect();
            $row = $db->query(
                "SELECT COALESCE(SUM(rl.accepted_qty), 0) AS accepted_qty
                 FROM inventory_inbound_deliveries d
                 LEFT JOIN inventory_inbound_receiving_lines rl
                   ON rl.brand_id = d.brand_id AND rl.inbound_delivery_id = d.id
                 WHERE d.brand_id = " . $brandId . "
                   AND d.source_module = 'procurement'
                   AND d.reference_type = 'purchase_order'
                   AND d.reference_id = " . $poId
            );
            if ($row && ($data = $row->fetch_assoc())) {
                return (float) ($data['accepted_qty'] ?? 0);
            }

            $fallback = $db->query(
                "SELECT COUNT(*) AS c FROM inventory_inbound_deliveries
                 WHERE brand_id = " . $brandId . "
                   AND source_module = 'procurement'
                   AND reference_type = 'purchase_order'
                   AND reference_id = " . $poId . "
                   AND inbound_status = 'received'"
            );
            if ($fallback && ($data = $fallback->fetch_assoc()) && (int) ($data['c'] ?? 0) > 0) {
                return 1.0;
            }
        } catch (\Throwable $e) {
        }

        return 0.0;
    }

    protected function findFinanceInvoiceMirId($invoiceId)
    {
        $invoiceId = (int) $invoiceId;
        if ($invoiceId <= 0 || !$this->erpDb) {
            return 0;
        }

        try {
            $row = $this->erpDb->table('erp_module_integration_requests')
                ->select('id')
                ->where('source_module', 'procurement')
                ->where('target_module', 'finance')
                ->where('reference_type', 'proc_pm_vendor_invoice')
                ->where('reference_id', $invoiceId)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();

            return !empty($row['id']) ? (int) $row['id'] : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function createFinanceInvoiceMir($user, array $invoice, $invoiceId, array $payload, $requestKey)
    {
        if (!$this->erpDb) {
            return 0;
        }

        $encoded = $this->jsonEncode($payload);
        $row = $this->onlyExistingColumns('erp_module_integration_requests', array(
            'request_id' => !empty($invoice['erp_request_id']) ? (int) $invoice['erp_request_id'] : null,
            'brand_id' => $this->brandId($user),
            'branch_id' => isset($invoice['branch_id']) ? (int) $invoice['branch_id'] : $this->branchId($user),
            'source_module' => 'procurement',
            'target_module' => 'finance',
            'request_key' => (string) $requestKey,
            'reference_type' => 'proc_pm_vendor_invoice',
            'reference_id' => (int) $invoiceId,
            'request_status' => 'pending',
            'payload_json' => $encoded,
            'request_json' => $encoded,
            'response_json' => null,
            'created_by_user_id' => $this->userId($user),
            'created_at' => $this->now(),
            'processed_at' => null,
            'error_message' => null,
        ), true);

        if (empty($row)) {
            return 0;
        }

        try {
            $this->erpDb->table('erp_module_integration_requests')->insert($row);
            $mirId = (int) $this->erpDb->insertID();
            return $mirId > 0 ? $mirId : 0;
        } catch (\Throwable $e) {
            log_message('error', 'Finance invoice MIR insert failed: ' . $e->getMessage());
            return 0;
        }
    }

    protected function ensureFinanceInvoiceMir($user, array $invoice, $invoiceId, array $payload = null, $requestKey = null)
    {
        $invoiceId = (int) $invoiceId;
        $mirId = $this->findFinanceInvoiceMirId($invoiceId);
        if ($mirId > 0) {
            return $mirId;
        }

        if (!is_array($payload)) {
            $payload = $this->buildInvoiceFinancePayload($invoice, $invoiceId, 'pending_finance');
        }
        if ($requestKey === null || $requestKey === '') {
            $requestKey = $this->invoiceFinanceRequestKey($payload['invoice_type'] ?? 'final');
        }

        return $this->createFinanceInvoiceMir($user, $invoice, $invoiceId, $payload, $requestKey);
    }

    protected function buildInvoiceFinancePayload(array $invoice, $invoiceId, $paymentStatus, array $extra = array())
    {
        $invoiceId = (int) $invoiceId;
        $invoiceType = $this->normalizeInvoiceType($invoice['invoice_type'] ?? 'final');
        $requestType = $invoiceType === 'advance' ? 'procurement_advance_payment_request' : 'vendor_invoice_request';
        $balance = (float) (isset($invoice['balance_amount']) ? $invoice['balance_amount'] : 0);
        if ($balance <= 0) {
            $balance = (float) ($invoice['total_amount'] ?? 0);
        }

        return array(
            'request_type' => $requestType,
            'request_title' => ucfirst($invoiceType) . ' invoice ' . ($invoice['invoice_no'] ?? '') . ' for PO ' . ($invoice['po_no'] ?? ''),
            'request_no' => $invoice['invoice_no'] ?? '',
            'tracking_request_no' => $invoice['request_no'] ?? ($invoice['invoice_no'] ?? ''),
            'invoice_id' => $invoiceId,
            'invoice_no' => $invoice['invoice_no'] ?? '',
            'invoice_date' => $invoice['invoice_date'] ?? null,
            'invoice_type' => $invoiceType,
            'payment_stage' => $invoice['payment_stage'] ?? null,
            'payment_status' => (string) $paymentStatus,
            'finance_payment_status' => (string) $paymentStatus,
            'document_quality' => $invoice['document_quality'] ?? null,
            'verification_status' => $invoice['verification_status'] ?? null,
            'po_id' => (int) ($invoice['po_id'] ?? 0),
            'po_no' => $invoice['po_no'] ?? '',
            'po_total_amount' => (float) ($invoice['po_total_amount'] ?? 0),
            'vendor_id' => (int) ($invoice['vendor_id'] ?? 0),
            'vendor_name' => $invoice['vendor_name'] ?? '',
            'vendor_email' => $invoice['email'] ?? '',
            'vendor_gstin' => isset($invoice['gstin']) ? $invoice['gstin'] : null,
            'subtotal_amount' => (float) ($invoice['subtotal_amount'] ?? 0),
            'tax_amount' => (float) ($invoice['tax_amount'] ?? 0),
            'total_amount' => (float) ($invoice['total_amount'] ?? 0),
            'advance_amount' => (float) ($invoice['advance_amount'] ?? 0),
            'paid_advance_amount' => (float) ($invoice['advance_amount'] ?? 0),
            'balance_amount' => $balance,
            'amount' => $balance,
            'currency_code' => 'INR',
            'payment_required' => true,
            'bank_required' => true,
            'attachment_path' => $invoice['attachment_path'] ?? null,
            'attachment_original_name' => $invoice['attachment_original_name'] ?? null,
            'attachment_mime_type' => $invoice['attachment_mime_type'] ?? null,
            'grn_reference' => $invoice['grn_reference'] ?? null,
            'remarks' => $invoice['remarks'] ?? null,
            'accounting_instruction' => array(
                'payment_required' => true,
                'event_type' => $invoiceType === 'advance' ? 'procurement_advance_invoice' : 'procurement_vendor_invoice',
                'payable_amount' => $balance,
            ),
            'amount_summary' => array(
                'po_amount' => (float) ($invoice['po_total_amount'] ?? 0),
                'invoice_amount' => (float) ($invoice['total_amount'] ?? 0),
                'advance_amount' => (float) ($invoice['advance_amount'] ?? 0),
                'paid_advance_amount' => (float) ($invoice['advance_amount'] ?? 0),
                'balance_amount' => $balance,
                'currency' => 'INR',
            ),
            'bank_payment' => isset($extra['bank_payment']) && is_array($extra['bank_payment']) ? $extra['bank_payment'] : array(),
            'finance_bridge' => isset($extra['finance_bridge']) && is_array($extra['finance_bridge']) ? $extra['finance_bridge'] : array(),
        );
    }

    protected function invoiceFinanceRequestKey($invoiceType)
    {
        return $this->normalizeInvoiceType($invoiceType) === 'advance'
            ? 'procurement.advance_invoice.received'
            : 'procurement.vendor_invoice.received';
    }

    protected function invoiceInventoryRequestKey($invoiceType)
    {
        return $this->invoiceFinanceRequestKey($invoiceType);
    }

    protected function notifyInventoryInvoiceHandoff($user, array $invoice, array $payload, $paymentStatus, $financeMirId = 0)
    {
        if (!$this->erpDb) {
            return 0;
        }

        $erpRequestId = !empty($invoice['erp_request_id']) ? (int) $invoice['erp_request_id'] : 0;
        $invoiceId = (int) ($invoice['id'] ?? ($payload['invoice_id'] ?? 0));
        if ($invoiceId <= 0) {
            return 0;
        }

        $payload['payment_status'] = (string) $paymentStatus;
        $payload['finance_payment_status'] = (string) $paymentStatus;
        $payload['finance_integration_id'] = (int) $financeMirId;
        $payload['inventory_notified_at'] = $this->now();
        $encoded = $this->jsonEncode($payload);
        $requestKey = $this->invoiceInventoryRequestKey($payload['invoice_type'] ?? 'final');

        try {
            $existing = $this->erpDb->table('erp_module_integration_requests')
                ->select('id')
                ->where('source_module', 'procurement')
                ->where('target_module', 'inventory')
                ->where('request_key', $requestKey)
                ->where('reference_type', 'proc_pm_vendor_invoice')
                ->where('reference_id', $invoiceId)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();

            $row = array(
                'request_id' => $erpRequestId > 0 ? $erpRequestId : null,
                'brand_id' => $this->brandId($user),
                'branch_id' => isset($invoice['branch_id']) ? (int) $invoice['branch_id'] : $this->branchId($user),
                'source_module' => 'procurement',
                'target_module' => 'inventory',
                'request_key' => $requestKey,
                'reference_type' => 'proc_pm_vendor_invoice',
                'reference_id' => $invoiceId,
                'request_status' => $paymentStatus === 'paid' ? 'completed' : 'processing',
                'payload_json' => $encoded,
                'response_json' => $encoded,
                'processed_at' => $this->now(),
                'error_message' => null,
            );

            if (!empty($existing['id'])) {
                $update = $row;
                unset($update['created_at'], $update['created_by_user_id']);
                $this->erpDb->table('erp_module_integration_requests')
                    ->where('id', (int) $existing['id'])
                    ->update($update);
                return (int) $existing['id'];
            }

            $row['created_by_user_id'] = $this->userId($user);
            $row['created_at'] = $this->now();
            $this->erpDb->table('erp_module_integration_requests')->insert($row);
            return (int) $this->erpDb->insertID();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function updateErpRequestInvoicePaymentState($erpRequestId, array $invoice, array $payload, $paymentStatus, array $meta = array())
    {
        $erpRequestId = (int) $erpRequestId;
        if ($erpRequestId <= 0 || !$this->erpDb) {
            return false;
        }

        $erpRow = $this->erpBridgeRequestRow($erpRequestId);
        $existingResponse = $this->decodeArrayJson($erpRow['response_payload_json'] ?? '');
        $invoiceBlock = array(
            'invoice_id' => (int) ($invoice['id'] ?? ($payload['invoice_id'] ?? 0)),
            'invoice_no' => (string) ($payload['invoice_no'] ?? ''),
            'invoice_type' => (string) ($payload['invoice_type'] ?? 'final'),
            'po_id' => (int) ($payload['po_id'] ?? 0),
            'po_no' => (string) ($payload['po_no'] ?? ''),
            'total_amount' => (float) ($payload['total_amount'] ?? 0),
            'balance_amount' => (float) ($payload['balance_amount'] ?? 0),
            'payment_status' => (string) $paymentStatus,
            'finance_payment_status' => (string) $paymentStatus,
            'finance_integration_id' => (int) ($meta['finance_integration_id'] ?? 0),
            'inventory_integration_id' => (int) ($meta['inventory_integration_id'] ?? 0),
            'bank_payment_status' => (string) ($payload['bank_payment']['status'] ?? ''),
            'bank_reference_no' => (string) ($payload['bank_payment']['bank_reference_no'] ?? ''),
            'payment_reference' => (string) ($payload['bank_payment']['bank_reference_no'] ?? ($payload['bank_payment']['voucher_no'] ?? '')),
            'payment_reference_no' => (string) ($payload['bank_payment']['bank_reference_no'] ?? ($payload['bank_payment']['voucher_no'] ?? '')),
            'paid_amount' => (float) ($payload['bank_payment']['amount'] ?? ($payload['total_amount'] ?? 0)),
            'paid_at' => (string) ($payload['bank_payment']['paid_at'] ?? ''),
            'payment_date' => (string) ($payload['bank_payment']['paid_at'] ?? ''),
            'updated_at' => $this->now(),
        );

        $existingResponse['invoice_payment'] = $invoiceBlock;
        $existingResponse['procurement_status'] = $this->invoicePaymentProcurementStatus($paymentStatus);
        $existingResponse['procurement_vendor_invoice_no'] = $invoiceBlock['invoice_no'];
        $existingResponse['procurement_vendor_invoice_id'] = $invoiceBlock['invoice_id'];
        $existingResponse['procurement_vendor_invoice_amount'] = $invoiceBlock['total_amount'];
        $existingResponse['procurement_vendor_invoice_payment_status'] = (string) $paymentStatus;

        $update = array(
            'response_payload_json' => $this->jsonEncode($existingResponse),
            'updated_at' => $this->now(),
        );

        if ($paymentStatus === 'paid') {
            $update['fulfillment_status'] = 'vendor_invoice_paid';
        } elseif (in_array($paymentStatus, array('pending_finance', 'approved_awaiting_bank', 'sent_to_bank'), true)) {
            $update['fulfillment_status'] = 'vendor_invoice_with_finance';
        } elseif ($paymentStatus === 'rejected') {
            $update['fulfillment_status'] = 'vendor_invoice_rejected';
        }

        return $this->erpBridgeUpdateRequest($erpRequestId, $update);
    }

    protected function applyInvoicePaymentStatusUpdate($user, array $invoice, $paymentStatus, array $payload, array $meta = array())
    {
        $invoiceId = (int) ($invoice['id'] ?? 0);
        $financeMirId = (int) ($invoice['finance_integration_id'] ?? 0);
        $invoiceStatus = $this->invoiceStatusFromPaymentStatus($paymentStatus);

        $invoiceUpdate = array(
            'finance_payment_status' => (string) $paymentStatus,
            'invoice_status' => $invoiceStatus,
            'updated_at' => $this->now(),
        );

        if ($paymentStatus === 'paid' && !empty($meta['bank_payment']['paid_at'])) {
            $invoiceUpdate['finance_paid_at'] = $meta['bank_payment']['paid_at'];
        }
        if ($paymentStatus === 'paid') {
            if (!empty($meta['bank_payment']['bank_reference_no'])) {
                $invoiceUpdate['payment_reference_no'] = (string) $meta['bank_payment']['bank_reference_no'];
            } elseif (!empty($meta['bank_payment']['voucher_no'])) {
                $invoiceUpdate['payment_reference_no'] = (string) $meta['bank_payment']['voucher_no'];
            }
            if (!empty($meta['bank_payment']['amount'])) {
                $invoiceUpdate['paid_amount'] = round((float) $meta['bank_payment']['amount'], 2);
            }
        }

        $invoiceUpdate = $this->onlyExistingColumns($this->invoiceTable, $invoiceUpdate);
        if ($invoiceId > 0 && !empty($invoiceUpdate)) {
            $this->db->table($this->invoiceTable)->where('id', $invoiceId)->update($invoiceUpdate);
        }

        $this->updateFinanceInvoiceMirStatus($financeMirId, $invoiceId, $paymentStatus, $payload, $meta);

        $inventoryMirId = 0;
        try {
            $inventoryManual = !empty($this->integrationService()->inventoryDispatchPolicy($this->procurementContext($user))['manual_only']);
        } catch (\Throwable $e) {
            $inventoryManual = false;
        }
        if (!$inventoryManual) {
            $inventoryMirId = $this->notifyInventoryInvoiceHandoff($user, $invoice, $payload, $paymentStatus, $financeMirId);
        }
        $this->updateErpRequestInvoicePaymentState(
            !empty($invoice['erp_request_id']) ? (int) $invoice['erp_request_id'] : 0,
            $invoice,
            $payload,
            $paymentStatus,
            array(
                'finance_integration_id' => $financeMirId,
                'inventory_integration_id' => $inventoryMirId,
            )
        );

        if ($paymentStatus === 'paid') {
            $this->updatePurchaseOrderInvoiceStatus((int) ($invoice['po_id'] ?? 0), 'invoice_paid');
            try {
                $fresh = $this->invoiceWithContext($invoiceId, (int) ($invoice['brand_id'] ?? 0));
                \App\Services\procurement\ProcurementPaymentAdviceService::afterFinancePaymentSuccess(
                    $invoiceId,
                    (int) ($invoice['brand_id'] ?? 0),
                    isset($meta['bank_payment']) && is_array($meta['bank_payment']) ? $meta['bank_payment'] : array(),
                    is_array($user) ? $this->userId($user) : (int) $user,
                    true
                );
            } catch (\Throwable $e) {
            }
        } elseif ($paymentStatus === 'rejected') {
            $this->updatePurchaseOrderInvoiceStatus((int) ($invoice['po_id'] ?? 0), 'invoice_payment_rejected');
        } elseif (in_array($paymentStatus, array('approved_awaiting_bank', 'sent_to_bank'), true)) {
            $this->updatePurchaseOrderInvoiceStatus((int) ($invoice['po_id'] ?? 0), 'invoice_payment_approved');
        }

        return true;
    }

    protected function updateFinanceInvoiceMirStatus($financeMirId, $invoiceId, $paymentStatus, array $payload, array $meta = array())
    {
        if (!$this->erpDb) {
            return false;
        }

        $invoiceId = (int) $invoiceId;
        if ($invoiceId <= 0) {
            return false;
        }

        $mirStatus = 'processing';
        if ($paymentStatus === 'paid') {
            $mirStatus = 'completed';
        } elseif ($paymentStatus === 'rejected') {
            $mirStatus = 'rejected';
        } elseif (in_array($paymentStatus, array('approved_awaiting_bank', 'sent_to_bank'), true)) {
            $mirStatus = 'approved';
        }

        $responseJson = array(
            'payment_status' => (string) $paymentStatus,
            'finance_payment_status' => (string) $paymentStatus,
            'bank_reference_no' => (string) ($meta['bank_payment']['bank_reference_no'] ?? ''),
            'payment_reference_no' => (string) ($meta['bank_payment']['bank_reference_no'] ?? ($meta['bank_payment']['voucher_no'] ?? '')),
            'paid_amount' => (float) ($meta['bank_payment']['amount'] ?? ($payload['total_amount'] ?? 0)),
            'paid_at' => (string) ($meta['bank_payment']['paid_at'] ?? ''),
            'payment_advice_status' => (string) ($invoice['payment_advice_status'] ?? ''),
            'vendor_payment_mail_status' => (string) ($invoice['vendor_payment_mail_status'] ?? 'not_sent'),
            'updated_at' => $this->now(),
        );

        try {
            $builder = $this->erpDb->table('erp_module_integration_requests')
                ->where('source_module', 'procurement')
                ->where('target_module', 'finance')
                ->where('reference_type', 'proc_pm_vendor_invoice')
                ->where('reference_id', $invoiceId);

            if ((int) $financeMirId > 0) {
                $builder->where('id', (int) $financeMirId);
            }

            $existing = $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
            if (empty($existing['id'])) {
                return false;
            }

            $this->erpDb->table('erp_module_integration_requests')
                ->where('id', (int) $existing['id'])
                ->update(array(
                    'request_status' => $mirStatus,
                    'response_json' => $this->jsonEncode($responseJson),
                    'processed_at' => $this->now(),
                    'error_message' => null,
                ));

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function resolveInvoicePaymentStatus(array $financeBridge, array $bankPayment, $currentStatus = '')
    {
        $financeStatus = strtolower(trim((string) ($financeBridge['finance_status'] ?? 'pending')));
        $bankStatus = strtolower(trim((string) ($bankPayment['status'] ?? '')));

        if ($bankStatus === 'paid' || $financeStatus === 'paid') {
            return 'paid';
        }
        if ($bankStatus === 'failed') {
            return 'payment_failed';
        }
        if (in_array($bankStatus, array('ready', 'sent_to_bank'), true)) {
            return $bankStatus === 'sent_to_bank' ? 'sent_to_bank' : 'approved_awaiting_bank';
        }
        if ($financeStatus === 'rejected') {
            return 'rejected';
        }
        if ($financeStatus === 'approved') {
            return 'approved_awaiting_bank';
        }

        return $currentStatus !== '' ? $currentStatus : 'pending_finance';
    }

    protected function lookupFinanceBankPaymentStatus($brandId, $invoiceId)
    {
        $invoiceId = (int) $invoiceId;
        $brandId = (int) $brandId;
        if ($invoiceId <= 0) {
            return array();
        }

        try {
            $financeDb = \Config\Finance_Database::connect();
            if (!$financeDb || !@$financeDb->ping()) {
                return array();
            }

            $bridgeSql = "SELECT finance_request_id FROM finance_module_bridge_requests
                WHERE source_module = 'procurement'
                  AND reference_type = 'proc_pm_vendor_invoice'
                  AND reference_id = ?
                  AND (brand_id = ? OR company_id = ? OR brand_id IS NULL)
                ORDER BY id DESC LIMIT 1";
            $stmt = $financeDb->prepare($bridgeSql);
            if (!$stmt) {
                return array();
            }
            $stmt->bind_param('iii', $invoiceId, $brandId, $brandId);
            $stmt->execute();
            $bridgeRes = $stmt->get_result();
            $bridgeRow = $bridgeRes ? $bridgeRes->fetch_assoc() : null;
            $stmt->close();

            $financeRequestId = (int) ($bridgeRow['finance_request_id'] ?? 0);
            if ($financeRequestId <= 0) {
                return array();
            }

            $requestCode = '';
            $reqSql = "SELECT request_code FROM finance_requests WHERE id = ? LIMIT 1";
            $rstmt = $financeDb->prepare($reqSql);
            if ($rstmt) {
                $rstmt->bind_param('i', $financeRequestId);
                $rstmt->execute();
                $reqRes = $rstmt->get_result();
                $reqRow = $reqRes ? $reqRes->fetch_assoc() : null;
                $rstmt->close();
                $requestCode = trim((string) ($reqRow['request_code'] ?? ''));
            }

            $paymentRow = array();
            if ($requestCode !== '') {
                $paymentSql = "SELECT id, payment_request_no, status, bank_reference_no, voucher_no, paid_at, sent_to_bank_at
                    FROM finance_bank_payment_requests
                    WHERE source_ref_no = ?
                    ORDER BY id DESC LIMIT 1";
                $pstmt = $financeDb->prepare($paymentSql);
                if ($pstmt) {
                    $pstmt->bind_param('s', $requestCode);
                    $pstmt->execute();
                    $paymentRes = $pstmt->get_result();
                    $paymentRow = $paymentRes ? ($paymentRes->fetch_assoc() ?: array()) : array();
                    $pstmt->close();
                }
            }

            if (empty($paymentRow)) {
                $colRes = $financeDb->query("SHOW COLUMNS FROM finance_bank_payment_requests LIKE 'finance_request_id'");
                if ($colRes && $colRes->num_rows > 0) {
                    $paymentSql = "SELECT id, payment_request_no, status, bank_reference_no, voucher_no, paid_at, sent_to_bank_at
                        FROM finance_bank_payment_requests
                        WHERE finance_request_id = ?
                        ORDER BY id DESC LIMIT 1";
                    $pstmt = $financeDb->prepare($paymentSql);
                    if ($pstmt) {
                        $pstmt->bind_param('i', $financeRequestId);
                        $pstmt->execute();
                        $paymentRes = $pstmt->get_result();
                        $paymentRow = $paymentRes ? ($paymentRes->fetch_assoc() ?: array()) : array();
                        $pstmt->close();
                    }
                }
            }

            return is_array($paymentRow) && !empty($paymentRow) ? $paymentRow : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function invoiceStatusFromPaymentStatus($paymentStatus)
    {
        $paymentStatus = strtolower(trim((string) $paymentStatus));
        $map = array(
            'pending_finance' => 'sent_to_finance',
            'approved_awaiting_bank' => 'finance_approved',
            'sent_to_bank' => 'sent_to_bank',
            'paid' => 'paid',
            'rejected' => 'finance_rejected',
            'payment_failed' => 'payment_failed',
        );

        return isset($map[$paymentStatus]) ? $map[$paymentStatus] : 'sent_to_finance';
    }

    protected function invoicePaymentProcurementStatus($paymentStatus)
    {
        $paymentStatus = strtolower(trim((string) $paymentStatus));
        if ($paymentStatus === 'paid') {
            return 'vendor_invoice_paid';
        }
        if ($paymentStatus === 'rejected') {
            return 'vendor_invoice_rejected';
        }
        if (in_array($paymentStatus, array('approved_awaiting_bank', 'sent_to_bank'), true)) {
            return 'vendor_invoice_approved_for_payment';
        }

        return 'vendor_invoice_with_finance';
    }

    protected function updatePurchaseOrderInvoiceStatus($poId, $poStatus)
    {
        $poId = (int) $poId;
        if ($poId <= 0 || !$this->tableReady('proc_pm_purchase_orders')) {
            return false;
        }

        $update = $this->onlyExistingColumns('proc_pm_purchase_orders', array(
            'po_status' => (string) $poStatus,
            'invoice_flow_status' => (string) $poStatus,
            'updated_at' => $this->now(),
        ));

        if (empty($update)) {
            return false;
        }

        $this->db->table('proc_pm_purchase_orders')->where('id', $poId)->update($update);
        return true;
    }

    public function verifyInvoice($user, $invoiceId)
    {
        $invoice = $this->invoiceWithContext((int) $invoiceId, $this->brandId($user));
        if (empty($invoice)) {
            return array('success' => false, 'message' => 'Invoice not found.');
        }

        if (in_array(strtolower((string) $invoice['document_quality']), array('unreadable', 'missing_pages'), true)) {
            return array('success' => false, 'message' => 'Cannot verify an unreadable or missing-pages invoice.');
        }

        $this->db->table($this->invoiceTable)->where('id', (int) $invoiceId)->update(array(
            'verification_status' => 'verified',
            'invoice_status' => 'verified',
            'verified_by_user_id' => $this->userId($user),
            'verified_at' => $this->now(),
            'updated_at' => $this->now()
        ));

        return array('success' => true, 'message' => 'Invoice verified. You can send it to Finance now.');
    }

    public function requestCorrection($user, $invoiceId, $reason)
    {
        $invoice = $this->invoiceWithContext((int) $invoiceId, $this->brandId($user));
        if (empty($invoice)) {
            return array('success' => false, 'message' => 'Invoice not found.');
        }

        $reason = trim((string) $reason);
        if ($reason === '') {
            $reason = 'Invoice copy/details need correction.';
        }

        $po = $this->poWithContext((int) $invoice['po_id'], $this->brandId($user));
        if (empty($po)) {
            return array('success' => false, 'message' => 'Purchase order not found.');
        }

        $token = $this->createInvoiceToken($po, $this->normalizeInvoiceType($invoice['invoice_type']), 'correction_request', $this->userId($user), (int) $invoiceId);
        $url = $this->publicInvoiceUrl($token['token']);
        $mail = $this->sendInvoiceRequestEmail($po, $this->normalizeInvoiceType($invoice['invoice_type']), $url, 'correction', $reason);
        $this->logInvoiceEmail($po, (int) $invoiceId, $this->normalizeInvoiceType($invoice['invoice_type']), 'correction', $po['email'], $mail);

        $this->db->table($this->invoiceTable)->where('id', (int) $invoiceId)->update(array(
            'verification_status' => 'correction_required',
            'invoice_status' => 'correction_required',
            'correction_reason' => $reason,
            'updated_at' => $this->now()
        ));

        if (empty($mail['success'])) {
            return array('success' => false, 'message' => 'Correction link created, but email failed: ' . (isset($mail['message']) ? $mail['message'] : 'Mail failed.'), 'data' => array('upload_url' => $url));
        }

        return array('success' => true, 'message' => 'Correction request sent to vendor.', 'data' => array('upload_url' => $url));
    }

    protected function paidAdvanceAmountForPo($poId, $brandId, $excludeInvoiceId = 0)
    {
        $poId = (int) $poId;
        $brandId = (int) $brandId;
        $excludeInvoiceId = (int) $excludeInvoiceId;
        if ($poId <= 0 || $brandId <= 0 || !$this->tableReady($this->invoiceTable)) {
            return 0.0;
        }

        try {
            $builder = $this->db->table($this->invoiceTable)
                ->select('COALESCE(SUM(total_amount), 0) AS paid_advance')
                ->where('brand_id', $brandId)
                ->where('po_id', $poId)
                ->where('invoice_type', 'advance')
                ->where('finance_payment_status', 'paid')
                ->where('status !=', 'deleted');
            if ($excludeInvoiceId > 0) {
                $builder->where('id !=', $excludeInvoiceId);
            }
            $row = $builder->get(1)->getRowArray();
            return (float) ($row['paid_advance'] ?? 0);
        } catch (\Throwable $e) {
            return 0.0;
        }
    }

    private function storeInvoice(array $po, array $input, $file, $source, $userId = null)
    {
        $invoiceNo = trim((string) (isset($input['invoice_no']) ? $input['invoice_no'] : ''));
        $invoiceDate = trim((string) (isset($input['invoice_date']) ? $input['invoice_date'] : ''));
        $invoiceType = $this->normalizeInvoiceType(isset($input['invoice_type']) ? $input['invoice_type'] : 'final');
        $documentQuality = $this->normalizeDocumentQuality(isset($input['document_quality']) ? $input['document_quality'] : 'clear');
        $grnReference = trim((string) (isset($input['grn_reference']) ? $input['grn_reference'] : ''));
        $remarks = trim((string) (isset($input['remarks']) ? $input['remarks'] : ''));

        $subtotal = $this->safeNumber(isset($input['subtotal_amount']) ? $input['subtotal_amount'] : 0);
        $tax = $this->safeNumber(isset($input['tax_amount']) ? $input['tax_amount'] : 0);
        $total = $this->safeNumber(isset($input['total_amount']) ? $input['total_amount'] : 0);
        $advance = $this->safeNumber(isset($input['advance_amount']) ? $input['advance_amount'] : 0);
        $balance = $this->safeNumber(isset($input['balance_amount']) ? $input['balance_amount'] : 0);

        if ($invoiceNo === '') {
            return array('success' => false, 'message' => 'Vendor invoice number is required.');
        }
        if ($invoiceDate === '') {
            $invoiceDate = date('Y-m-d');
        }
        if ($subtotal <= 0) {
            $subtotal = (float) $po['subtotal_amount'];
        }
        if ($total <= 0) {
            $total = $subtotal + $tax;
        }
        if ($total <= 0) {
            $total = (float) $po['total_amount'];
        }
        if ($invoiceType === 'advance') {
            if ($advance <= 0) {
                $advance = $total;
            }
            if ($balance <= 0) {
                $balance = $advance;
            }
        } else {
            if ($advance <= 0) {
                $advance = $this->paidAdvanceAmountForPo((int) $po['id'], (int) $po['brand_id']);
            }
            if ($balance <= 0) {
                $balance = max(0, $total - $advance);
            }
        }

        $duplicate = $this->db->table($this->invoiceTable)
            ->where('brand_id', (int) $po['brand_id'])
            ->where('vendor_id', (int) $po['vendor_id'])
            ->where('invoice_no', $invoiceNo)
            ->where('status !=', 'deleted')
            ->get(1)
            ->getRowArray();
        if (!empty($duplicate)) {
            return array('success' => false, 'message' => 'This vendor invoice number is already recorded.');
        }

        $upload = $this->saveUploadedInvoiceFile($file, $invoiceNo);
        if (empty($upload['success'])) {
            return $upload;
        }

        $verification = in_array($documentQuality, array('unreadable', 'missing_pages'), true) ? 'pending_review' : 'pending_review';
        $status = in_array($documentQuality, array('unreadable', 'missing_pages'), true) ? 'needs_better_copy' : 'received';

        $this->db->transStart();
        $this->db->table($this->invoiceTable)->insert(array(
            'brand_id' => (int) $po['brand_id'],
            'branch_id' => isset($po['branch_id']) ? (int) $po['branch_id'] : null,
            'sourcing_request_id' => (int) $po['sourcing_request_id'],
            'po_id' => (int) $po['id'],
            'vendor_id' => (int) $po['vendor_id'],
            'invoice_no' => $invoiceNo,
            'invoice_date' => $invoiceDate,
            'received_date' => date('Y-m-d'),
            'invoice_type' => $invoiceType,
            'payment_stage' => $invoiceType === 'advance' ? 'before_delivery' : 'after_grn',
            'subtotal_amount' => $subtotal,
            'tax_amount' => $tax,
            'total_amount' => $total,
            'advance_amount' => $advance,
            'balance_amount' => $balance,
            'document_quality' => $documentQuality,
            'verification_status' => $verification,
            'invoice_status' => $status,
            'finance_send_status' => 'pending',
            'finance_payment_status' => 'not_sent',
            'grn_reference' => $grnReference,
            'attachment_path' => isset($upload['path']) ? $upload['path'] : null,
            'attachment_original_name' => isset($upload['original_name']) ? $upload['original_name'] : null,
            'attachment_mime_type' => isset($upload['mime_type']) ? $upload['mime_type'] : null,
            'uploaded_source' => $source,
            'remarks' => $remarks,
            'created_by_user_id' => $userId,
            'created_at' => $this->now(),
            'updated_at' => $this->now()
        ));
        $invoiceId = (int) $this->db->insertID();

        $this->copyPoItemsToInvoice((int) $po['id'], $invoiceId);

        $poStatus = $invoiceType === 'advance' ? 'advance_invoice_received' : 'invoice_received';
        $poUpdate = $this->onlyExistingColumns('proc_pm_purchase_orders', array(
            'po_status' => $poStatus,
            'invoice_flow_status' => $poStatus,
            'updated_at' => $this->now(),
        ));
        if (!empty($poUpdate)) {
            $this->db->table('proc_pm_purchase_orders')->where('id', (int) $po['id'])->update($poUpdate);
        }
        $this->db->table('proc_pm_sourcing_requests')->where('id', (int) $po['sourcing_request_id'])->update(array('sourcing_status' => $poStatus, 'updated_at' => $this->now()));
        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return array('success' => false, 'message' => 'Unable to save vendor invoice.');
        }

        $this->addActivity((int) $po['sourcing_request_id'], 'invoice.received.' . $invoiceType, ucfirst($invoiceType) . ' invoice received', 'Invoice ' . $invoiceNo . ' recorded for PO ' . (string) $po['po_no'], array('invoice_id' => $invoiceId, 'po_id' => (int) $po['id']), $userId);

        try {
            (new ProcurementReturnDocumentModel())->syncPurchaseOrderDocuments(array(
                'brand_id' => (int) ($po['brand_id'] ?? 0),
                'id' => (int) $userId,
                'user_id' => (int) $userId,
            ), (int) $po['id']);
        } catch (\Throwable $e) {
        }

        return array('success' => true, 'message' => 'Vendor invoice recorded.', 'data' => array('invoice_id' => $invoiceId));
    }

    /**
     * After an invoice is received for a PO, auto-verify (when readable) and send to Finance + Inventory.
     */
    protected function finalizeReceivedInvoiceRoute($user, array $storeResult, array $po = array())
    {
        $invoiceId = (int) ($storeResult['data']['invoice_id'] ?? 0);
        if ($invoiceId <= 0) {
            return $storeResult;
        }

        $brandId = $this->brandId($user);
        if ($brandId <= 0) {
            $brandId = (int) ($po['brand_id'] ?? 0);
        }
        if (!is_array($user)) {
            $user = array();
        }
        if ($brandId > 0 && empty($user['brand_id'])) {
            $user['brand_id'] = $brandId;
        }

        $invoice = $this->invoiceWithContext($invoiceId, $brandId);
        if (empty($invoice)) {
            $storeResult['message'] = 'Invoice recorded, but could not be loaded for Finance/Inventory routing.';
            $storeResult['data']['routed'] = false;
            return $storeResult;
        }

        $documentQuality = strtolower(trim((string) ($invoice['document_quality'] ?? 'clear')));
        if (in_array($documentQuality, array('unreadable', 'missing_pages'), true)) {
            $storeResult['message'] = 'Invoice recorded. Document needs review before Finance/Inventory send.';
            $storeResult['data']['routed'] = false;
            return $storeResult;
        }

        $this->db->table($this->invoiceTable)->where('id', $invoiceId)->update(array(
            'verification_status' => 'verified',
            'invoice_status' => 'verified',
            'verified_by_user_id' => $this->userId($user),
            'verified_at' => $this->now(),
            'updated_at' => $this->now(),
        ));

        $route = $this->sendInvoiceToFinanceAndInventory($user, $invoiceId);
        $routeOk = !empty($route['success']);
        if (!$routeOk) {
            $storeResult['message'] = 'Invoice recorded. Automatic Finance/Inventory send pending: '
                . (string) ($route['message'] ?? 'Routing failed.');
            $storeResult['data']['routed'] = false;
            $storeResult['data']['route_message'] = (string) ($route['message'] ?? '');
            $storeResult['data']['inventory_integration_id'] = (int) ($route['data']['inventory_integration_id'] ?? 0);
            $storeResult['data']['finance_blocked'] = !empty($route['data']['finance_blocked']);
        } else {
            try {
                $financeModel = new ProcurementFinanceModel();
                $financeModel->pushPoToFinance((int) ($invoice['po_id'] ?? ($po['id'] ?? 0)), array(
                    'linked_invoice' => array(
                        'invoice_id' => $invoiceId,
                        'invoice_no' => (string) ($invoice['invoice_no'] ?? ''),
                        'invoice_type' => (string) ($invoice['invoice_type'] ?? ''),
                        'total_amount' => (float) ($invoice['total_amount'] ?? 0),
                        'finance_send_status' => 'sent',
                    ),
                ));
            } catch (\Throwable $e) {
            }

            $storeResult['message'] = (string) ($route['message'] ?? 'Invoice recorded and sent to Finance and Inventory.');
            $storeResult['data']['routed'] = empty($route['data']['finance_blocked']);
            $storeResult['data']['finance_integration_id'] = (int) ($route['data']['integration_id'] ?? 0);
            $storeResult['data']['inventory_integration_id'] = (int) ($route['data']['inventory_integration_id'] ?? 0);
            $storeResult['data']['finance_blocked'] = !empty($route['data']['finance_blocked']);
        }

        // Link final tax invoice back to advance board (even if Finance is waiting on GRN).
        $invoiceType = strtolower(trim((string) ($invoice['invoice_type'] ?? '')));
        if ($invoiceType !== 'advance') {
            try {
                $advSvc = new \App\Services\procurement\ProcurementAdvancePaymentService();
                $linked = $advSvc->linkFinalInvoiceFromVendorUpload(
                    $brandId,
                    (int) ($invoice['po_id'] ?? ($po['id'] ?? 0)),
                    $invoice,
                    $user
                );
                $storeResult['data']['advance_link'] = $linked;
                if (!empty($linked['success'])) {
                    $storeResult['message'] .= ' Linked to advance payment for adjustment.';
                }
            } catch (\Throwable $e) {
            }
        }

        return $storeResult;
    }

    private function poWithContext($poId, $brandId)
    {
        return $this->db->table('proc_pm_purchase_orders po')
            ->select('po.*, sr.erp_request_id, sr.request_no, sr.title AS sourcing_title, v.vendor_name, v.email, v.phone, v.gstin, v.tax_id')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = po.vendor_id', 'left')
            ->where('po.id', (int) $poId)
            ->where('po.brand_id', (int) $brandId)
            ->get(1)
            ->getRowArray();
    }

    private function invoiceWithContext($invoiceId, $brandId)
    {
        $row = $this->db->table($this->invoiceTable . ' vi')
            ->select('vi.*, po.po_no, po.po_date, po.expected_delivery_date, po.payment_terms, po.total_amount AS po_total_amount, sr.erp_request_id, sr.request_no, sr.title AS sourcing_title, v.vendor_name, v.email, v.primary_contact_email, v.phone, v.gstin, v.tax_id')
            ->join('proc_pm_purchase_orders po', 'po.id = vi.po_id', 'left')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = vi.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = vi.vendor_id', 'left')
            ->where('vi.id', (int) $invoiceId)
            ->where('vi.brand_id', (int) $brandId)
            ->where('vi.status !=', 'deleted')
            ->get(1)
            ->getRowArray();

        return is_array($row) ? \App\Services\procurement\ProcurementVendorContactService::applyResolvedEmail($row) : array();
    }

    private function copyPoItemsToInvoice($poId, $invoiceId)
    {
        if (!$this->tableReady('proc_pm_purchase_order_items') || !$this->tableReady($this->itemTable)) {
            return;
        }

        $items = $this->db->table('proc_pm_purchase_order_items')->where('po_id', (int) $poId)->orderBy('line_no', 'ASC')->get()->getResultArray();
        foreach ($items as $item) {
            $this->db->table($this->itemTable)->insert(array(
                'invoice_id' => (int) $invoiceId,
                'po_item_id' => isset($item['id']) ? (int) $item['id'] : null,
                'quotation_item_id' => isset($item['quotation_item_id']) ? (int) $item['quotation_item_id'] : null,
                'sourcing_item_id' => isset($item['sourcing_item_id']) ? (int) $item['sourcing_item_id'] : null,
                'line_no' => isset($item['line_no']) ? (int) $item['line_no'] : 0,
                'item_code' => isset($item['item_code']) ? $item['item_code'] : null,
                'item_name' => isset($item['item_name']) ? $item['item_name'] : '',
                'uom' => isset($item['uom']) ? $item['uom'] : 'Nos',
                'invoiced_qty' => isset($item['ordered_qty']) ? (float) $item['ordered_qty'] : 0,
                'unit_price' => isset($item['unit_price']) ? (float) $item['unit_price'] : 0,
                'line_total' => isset($item['line_total']) ? (float) $item['line_total'] : 0,
                'created_at' => $this->now()
            ));
        }
    }

    private function createInvoiceToken(array $po, $invoiceType, $purpose, $userId, $invoiceId = null)
    {
        $token = bin2hex(random_bytes(24));
        $row = array(
            'brand_id' => (int) $po['brand_id'],
            'branch_id' => isset($po['branch_id']) ? (int) $po['branch_id'] : null,
            'po_id' => (int) $po['id'],
            'invoice_id' => $invoiceId,
            'vendor_id' => (int) $po['vendor_id'],
            'invoice_type' => $this->normalizeInvoiceType($invoiceType),
            'purpose' => $purpose,
            'token' => $token,
            'status' => 'active',
            'expires_at' => date('Y-m-d H:i:s', strtotime('+21 days')),
            'created_by_user_id' => $userId,
            'created_at' => $this->now(),
            'updated_at' => $this->now()
        );
        $this->db->table($this->tokenTable)->insert($row);
        $row['id'] = (int) $this->db->insertID();
        return $row;
    }

    private function saveUploadedInvoiceFile($file, $invoiceNo)
    {
        if (empty($file) || !method_exists($file, 'isValid') || !$file->isValid()) {
            return array('success' => false, 'message' => 'Upload the invoice soft copy. PDF, image, Excel file is accepted.');
        }

        if (method_exists($file, 'hasMoved') && $file->hasMoved()) {
            return array('success' => false, 'message' => 'Uploaded file is no longer available.');
        }

        $original = method_exists($file, 'getClientName') ? (string) $file->getClientName() : 'invoice-file';
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $allowed = array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'xls', 'xlsx');
        if (!in_array($ext, $allowed, true)) {
            return array('success' => false, 'message' => 'Unsupported invoice file type. Use PDF, JPG, PNG, WEBP, XLS or XLSX.');
        }

        $size = method_exists($file, 'getSize') ? (int) $file->getSize() : 0;
        if ($size > 10 * 1024 * 1024) {
            return array('success' => false, 'message' => 'Invoice file is too large. Maximum allowed size is 10 MB.');
        }

        $safeInvoiceNo = preg_replace('/[^A-Za-z0-9_\-]/', '-', $invoiceNo);
        $subdir = 'uploads/procurement/invoices/' . date('Y') . '/' . date('m');
        $basePath = defined('FCPATH') ? rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR : rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $targetDir = $basePath . str_replace('/', DIRECTORY_SEPARATOR, $subdir);
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $filename = $safeInvoiceNo . '-' . date('YmdHis') . '-' . substr(bin2hex(random_bytes(4)), 0, 8) . '.' . $ext;
        try {
            $file->move($targetDir, $filename);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Unable to save invoice file: ' . $e->getMessage());
        }

        $mime = method_exists($file, 'getClientMimeType') ? (string) $file->getClientMimeType() : null;
        return array(
            'success' => true,
            'path' => $subdir . '/' . $filename,
            'original_name' => $original,
            'mime_type' => $mime
        );
    }

    private function sendInvoiceRequestEmail(array $po, $invoiceType, $url, $mode, $reason = '')
    {
        try {
            $brandId = (int) ($po['brand_id'] ?? 0);
            $to = trim((string) ($po['email'] ?? ''));
            if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
                return array('success' => false, 'message' => 'Vendor email is missing or invalid.');
            }

            $subjectPrefix = $mode === 'correction' ? 'Invoice correction required' : ucfirst($invoiceType) . ' invoice request';
            $subject = $subjectPrefix . ' - PO ' . (string) $po['po_no'];
            $html = $this->invoiceEmailHtml($po, $invoiceType, $url, $mode, $reason);
            $alt = $subject . "\n\n"
                . ($mode === 'correction'
                    ? 'The invoice copy or details submitted earlier need correction before payment processing.'
                    : 'Please upload your invoice using the secure portal link below.')
                . "\n\n" . $url;

            $settings = new ProcurementSettingsModel();

            return $settings->dispatchMail($brandId, $to, $subject, $html, $alt);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    private function invoiceEmailHtml(array $po, $invoiceType, $url, $mode, $reason)
    {
        $title = $mode === 'correction' ? 'Invoice correction required' : 'Please submit your ' . $invoiceType . ' invoice';
        $intro = $invoiceType === 'advance'
            ? 'As per the agreed payment terms, please upload the advance/proforma invoice for the purchase order below.'
            : 'Please upload the final vendor invoice for the purchase order below.';
        if ($mode === 'correction') {
            $intro = 'The invoice copy or details submitted earlier need correction before payment processing.';
        }

        return '<!doctype html><html><body style="margin:0;background:#f6f7fb;font-family:Arial,Helvetica,sans-serif;color:#111827;">'
            . '<div style="max-width:680px;margin:0 auto;padding:24px;">'
            . '<div style="background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;padding:22px;">'
            . '<h2 style="margin:0 0 10px;font-size:22px;line-height:1.3;">' . $this->esc($title) . '</h2>'
            . '<p style="margin:0 0 18px;color:#4b5563;line-height:1.6;">' . $this->esc($intro) . '</p>'
            . ($reason !== '' ? '<p style="margin:0 0 18px;padding:10px;border-radius:6px;background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;"><strong>Correction reason:</strong> ' . $this->esc($reason) . '</p>' : '')
            . '<table cellpadding="8" cellspacing="0" style="width:100%;border-collapse:collapse;border:1px solid #e5e7eb;margin-bottom:18px;">'
            . '<tr><td style="border:1px solid #e5e7eb;color:#6b7280;">PO No</td><td style="border:1px solid #e5e7eb;font-weight:700;">' . $this->esc($po['po_no']) . '</td></tr>'
            . '<tr><td style="border:1px solid #e5e7eb;color:#6b7280;">Vendor</td><td style="border:1px solid #e5e7eb;">' . $this->esc($po['vendor_name']) . '</td></tr>'
            . '<tr><td style="border:1px solid #e5e7eb;color:#6b7280;">PO Amount</td><td style="border:1px solid #e5e7eb;">₹' . number_format((float) $po['total_amount'], 2) . '</td></tr>'
            . '<tr><td style="border:1px solid #e5e7eb;color:#6b7280;">Invoice Type</td><td style="border:1px solid #e5e7eb;">' . $this->esc(ucfirst($invoiceType)) . '</td></tr>'
            . '</table>'
            . '<p style="margin:0 0 18px;color:#4b5563;line-height:1.6;">Upload a clear PDF/image and enter the invoice number, invoice date, taxable amount, tax amount and total amount.</p>'
            . '<p style="margin:0 0 22px;"><a href="' . $this->esc($url) . '" style="display:inline-block;background:#111827;color:#ffffff;text-decoration:none;padding:12px 18px;border-radius:6px;font-weight:700;">Upload Invoice</a></p>'
            . '<p style="margin:0;color:#6b7280;font-size:12px;line-height:1.6;">This secure link is valid for 21 days. Use a clear copy; unreadable invoices may be rejected or returned for correction.</p>'
            . '</div></div></body></html>';
    }

    private function logInvoiceEmail(array $po, $invoiceId, $invoiceType, $emailType, $recipient, array $result)
    {
        if (!$this->tableReady($this->emailLogTable)) {
            return;
        }
        $this->db->table($this->emailLogTable)->insert(array(
            'brand_id' => (int) $po['brand_id'],
            'po_id' => (int) $po['id'],
            'invoice_id' => $invoiceId,
            'vendor_id' => (int) $po['vendor_id'],
            'invoice_type' => $invoiceType,
            'email_type' => $emailType,
            'recipient_email' => (string) $recipient,
            'send_status' => !empty($result['success']) ? 'sent' : 'failed',
            'error_message' => !empty($result['success']) ? null : (isset($result['message']) ? $result['message'] : 'Email failed.'),
            'created_at' => $this->now()
        ));
    }

    private function publicInvoiceUrl($token)
    {
        $path = 'procurement/invoice/public/' . rawurlencode($token);

        try {
            $cfg = new \Config\ProcurementEmail();
            $base = trim((string) ($cfg->publicBaseUrl ?? ''));

            if ($base !== '') {
                $base = rtrim($base, '/');

                // AMPPS/XAMPP local setups usually need index.php because rewrite is disabled.
                // This prevents emails from generating http://localhost/procurement/... which causes Apache 404.
                $host = (string) parse_url($base, PHP_URL_HOST);
                $basePath = (string) parse_url($base, PHP_URL_PATH);
                if (in_array($host, array('localhost', '127.0.0.1'), true) && strpos($basePath, 'index.php') === false) {
                    $base .= '/index.php';
                }

                return $base . '/' . $path;
            }
        } catch (\Throwable $e) {
        }

        return site_url($path);
    }

    private function normalizeInvoiceType($type)
    {
        $type = strtolower(trim((string) $type));
        if (in_array($type, array('advance', 'final', 'partial', 'balance'), true)) {
            return $type;
        }
        return 'final';
    }

    private function normalizeDocumentQuality($quality)
    {
        $quality = strtolower(trim((string) $quality));
        if (in_array($quality, array('clear', 'partially_readable', 'unreadable', 'missing_pages'), true)) {
            return $quality;
        }
        return 'clear';
    }

    private function friendlyEmailError($debug)
    {
        $debug = trim((string) $debug);
        if ($debug === '') {
            return 'Email service returned false.';
        }
        if (stripos($debug, 'authenticate') !== false || stripos($debug, '535') !== false) {
            return 'SMTP authentication failed. Check Procurement email username/password/app password.';
        }
        if (stripos($debug, 'Connection refused') !== false || stripos($debug, 'timed out') !== false) {
            return 'SMTP connection failed. Check host, port, crypto and firewall.';
        }
        return substr($debug, 0, 400);
    }

    private function esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public function getPaymentReceiptEmailPreview($user, $invoiceId)
    {
        $invoice = $this->invoiceWithContext((int) $invoiceId, $this->brandId($user));
        if (empty($invoice['id'])) {
            return array('success' => false, 'message' => 'Invoice not found.');
        }
        return \App\Services\procurement\ProcurementPaymentAdviceService::buildEmailPreview($invoice);
    }

    public function sendPaymentReceiptToVendor($user, $invoiceId)
    {
        $invoice = $this->invoiceWithContext((int) $invoiceId, $this->brandId($user));
        if (empty($invoice['id'])) {
            return array('success' => false, 'message' => 'Invoice not found.');
        }
        return \App\Services\procurement\ProcurementPaymentAdviceService::sendPaymentAdviceEmail($invoice, 'manual', $this->userId($user));
    }

    public function resendPaymentReceiptToVendor($user, $invoiceId)
    {
        $invoice = $this->invoiceWithContext((int) $invoiceId, $this->brandId($user));
        if (empty($invoice['id'])) {
            return array('success' => false, 'message' => 'Invoice not found.');
        }
        return \App\Services\procurement\ProcurementPaymentAdviceService::sendPaymentAdviceEmail($invoice, 'resend', $this->userId($user));
    }

    public function getPaymentAdviceMailLogs($user, $invoiceId)
    {
        $invoice = $this->invoiceWithContext((int) $invoiceId, $this->brandId($user));
        if (empty($invoice['id'])) {
            return array('success' => false, 'message' => 'Invoice not found.');
        }
        return array(
            'success' => true,
            'data' => \App\Services\procurement\ProcurementPaymentAdviceService::fetchMailLogs((int) $invoiceId),
        );
    }

    public function toggleAutoPaymentAdvice($user, $invoiceId, $enabled)
    {
        $invoiceId = (int) $invoiceId;
        $brandId = $this->brandId($user);
        $invoice = $this->invoiceWithContext($invoiceId, $brandId);
        if (empty($invoice['id'])) {
            return array('success' => false, 'message' => 'Invoice not found.');
        }
        $update = $this->onlyExistingColumns($this->invoiceTable, array(
            'auto_send_payment_advice' => $enabled ? 1 : 0,
            'updated_at' => $this->now(),
        ));
        if (!empty($update)) {
            $this->db->table($this->invoiceTable)->where('id', $invoiceId)->update($update);
        }
        return array('success' => true, 'message' => $enabled ? 'Auto-send enabled for this invoice.' : 'Auto-send disabled for this invoice.');
    }

    public function suggestInvoiceTypeForPoAccept(array $po)
    {
        $terms = strtolower(trim((string) ($po['payment_terms'] ?? ($po['quotation_payment_terms'] ?? ''))));
        if (strpos($terms, 'advance') !== false || strpos($terms, 'proforma') !== false || strpos($terms, 'prepay') !== false || strpos($terms, 'before delivery') !== false) {
            return 'advance';
        }

        return 'advance';
    }

    public function latestInvoiceForPo($poId, $brandId)
    {
        $poId = (int) $poId;
        $brandId = (int) $brandId;
        if ($poId <= 0 || $brandId <= 0 || !$this->tableReady($this->invoiceTable)) {
            return array();
        }

        $row = $this->db->table($this->invoiceTable)
            ->where('brand_id', $brandId)
            ->where('po_id', $poId)
            ->where('status !=', 'deleted')
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        return is_array($row) ? $row : array();
    }

    public function submitAtPoAcceptPortal(array $po, array $input, $file = null)
    {
        if (!$this->moduleReady()) {
            return array('success' => false, 'message' => 'Invoice module is not available.');
        }

        if (empty($input['invoice_type'])) {
            $input['invoice_type'] = $this->suggestInvoiceTypeForPoAccept($po);
        }

        $paymentRef = trim((string) ($input['payment_reference'] ?? ''));
        $paymentNote = trim((string) ($input['payment_terms_note'] ?? ''));
        $extra = array();

        $existing = $this->latestInvoiceForPo((int) ($po['id'] ?? 0), (int) ($po['brand_id'] ?? 0));
        if (!empty($existing)) {
            return array(
                'success' => true,
                'message' => 'Invoice is already linked to this purchase order.',
                'data' => array(
                    'invoice_id' => (int) ($existing['id'] ?? 0),
                    'invoice_no' => (string) ($existing['invoice_no'] ?? ''),
                    'finance_send_status' => (string) ($existing['finance_send_status'] ?? ''),
                ),
            );
        }

        if ($paymentRef !== '') {
            $extra[] = 'Payment ref: ' . $paymentRef;
        }
        if ($paymentNote !== '') {
            $extra[] = 'Payment terms: ' . $paymentNote;
        }
        if (!empty($extra)) {
            $remarks = trim((string) ($input['remarks'] ?? ''));
            $input['remarks'] = trim($remarks . ($remarks !== '' ? "\n" : '') . implode("\n", $extra));
        }

        $stored = $this->storeInvoice($po, $input, $file, 'vendor_po_portal', null);
        if (empty($stored['success'])) {
            return $stored;
        }

        $systemUser = array(
            'brand_id' => (int) ($po['brand_id'] ?? 0),
            'user_id' => 0,
            'id' => 0,
        );
        $routed = $this->finalizeReceivedInvoiceRoute($systemUser, $stored, $po);
        if (!empty($routed['data']['routed'])) {
            $routed['message'] = 'Purchase order accepted. Linked invoice '
                . (string) ($po['po_no'] ?? '')
                . ' invoice was sent to Finance and Inventory.';
            // Prefer invoice number when available.
            $invoice = $this->invoiceWithContext((int) ($routed['data']['invoice_id'] ?? 0), (int) ($po['brand_id'] ?? 0));
            if (!empty($invoice['invoice_no'])) {
                $routed['message'] = 'Purchase order accepted. Linked invoice '
                    . (string) $invoice['invoice_no']
                    . ' and PO '
                    . (string) ($po['po_no'] ?? '')
                    . ' were sent to Finance and Inventory.';
            }
        } elseif (empty($routed['data']['routed']) && strpos((string) ($routed['message'] ?? ''), 'Document needs review') !== false) {
            $routed['message'] = 'PO accepted and invoice received. Procurement will review the document before sending it to Finance.';
        } elseif (empty($routed['data']['routed'])) {
            $routed['message'] = 'PO accepted and invoice recorded, but automatic Finance routing needs procurement review: '
                . (string) ($routed['data']['route_message'] ?? $routed['message'] ?? 'Routing failed.');
        }

        return $routed;
    }

    /**
     * Load a single vendor invoice with PO / vendor / line items for printable PO-theme document.
     */
    public function invoiceDocumentPayload($user, $invoiceId)
    {
        $brandId = $this->brandId($user);
        $invoiceId = (int) $invoiceId;
        if ($brandId <= 0 || $invoiceId <= 0 || !$this->tableReady($this->invoiceTable)) {
            return array();
        }

        try {
            $row = $this->db->table($this->invoiceTable . ' vi')
                ->select('vi.*, po.po_no, po.po_date, po.expected_delivery_date, po.payment_terms, po.total_amount AS po_total_amount, sr.request_no, sr.title AS sourcing_title, sr.delivery_warehouse_name, sr.delivery_address, sr.required_date, v.vendor_name, v.legal_entity_name, v.email, v.primary_contact_email, v.phone, v.gstin, q.delivery_days, q.warranty_months')
                ->join('proc_pm_purchase_orders po', 'po.id = vi.po_id', 'left')
                ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
                ->join('proc_vendors v', 'v.id = vi.vendor_id', 'left')
                ->join('proc_pm_quotations q', 'q.id = po.quotation_id', 'left')
                ->where('vi.brand_id', $brandId)
                ->where('vi.id', $invoiceId)
                ->where('vi.status !=', 'deleted')
                ->get(1)
                ->getRowArray();
        } catch (\Throwable $e) {
            $row = array();
        }

        if (empty($row)) {
            try {
                $row = $this->db->table($this->invoiceTable)
                    ->where('brand_id', $brandId)
                    ->where('id', $invoiceId)
                    ->get(1)
                    ->getRowArray();
                if (!empty($row) && strtolower((string) ($row['status'] ?? '')) === 'deleted') {
                    return array();
                }
                if (!empty($row) && !empty($row['po_id'])) {
                    $po = $this->db->table('proc_pm_purchase_orders po')
                        ->select('po.po_no, po.po_date, po.expected_delivery_date, po.payment_terms, po.total_amount AS po_total_amount, sr.request_no, sr.title AS sourcing_title, sr.delivery_warehouse_name, sr.delivery_address, v.vendor_name, v.legal_entity_name, v.email, v.primary_contact_email, v.phone, v.gstin')
                        ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
                        ->join('proc_vendors v', 'v.id = po.vendor_id', 'left')
                        ->where('po.id', (int) $row['po_id'])
                        ->get(1)
                        ->getRowArray();
                    if (!empty($po)) {
                        $row = array_merge($row, $po);
                    }
                }
            } catch (\Throwable $e2) {
                return array();
            }
        }

        if (empty($row)) {
            return array();
        }

        $row = \App\Services\procurement\ProcurementVendorContactService::applyResolvedEmail($row);
        $row['items'] = $this->invoiceItems($invoiceId);
        $row['delivery_terms'] = $row['delivery_terms'] ?? '';
        return $row;
    }

    /**
     * Printable invoice in the same visual language as Purchase Order documents.
     */
    public function printableDocumentHtml($user, $invoiceId)
    {
        $inv = $this->invoiceDocumentPayload($user, $invoiceId);
        if (empty($inv)) {
            return '';
        }
        return $this->buildPrintableInvoiceDocumentHtml($inv);
    }

    public function printableDocumentHtmlByInvoiceNo($user, $invoiceNo)
    {
        $brandId = $this->brandId($user);
        $invoiceNo = trim((string) $invoiceNo);
        if ($brandId <= 0 || $invoiceNo === '' || !$this->tableReady($this->invoiceTable)) {
            return '';
        }
        $row = $this->db->table($this->invoiceTable)
            ->select('id')
            ->where('brand_id', $brandId)
            ->where('invoice_no', $invoiceNo)
            ->where('status !=', 'deleted')
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        if (empty($row)) {
            return '';
        }
        return $this->printableDocumentHtml($user, (int) $row['id']);
    }

    private function buildPrintableInvoiceDocumentHtml(array $inv)
    {
        $theme = \App\Services\procurement\ProcurementPoThemeDocumentHtml::class;
        $invoiceNo = (string) ($inv['invoice_no'] ?? ('INV-' . (int) ($inv['id'] ?? 0)));
        $invoiceType = strtolower(trim((string) ($inv['invoice_type'] ?? 'final')));
        $kindLabel = $invoiceType === 'advance' ? 'Advance Invoice' : 'Vendor Invoice';
        $payStatus = trim((string) ($inv['finance_payment_status'] ?? ($inv['invoice_status'] ?? '')));
        $statusLabel = $payStatus !== '' ? ucwords(str_replace('_', ' ', $payStatus)) : 'Received';

        $vendorName = trim((string) ($inv['legal_entity_name'] ?? ($inv['vendor_name'] ?? 'Vendor')));
        $shipTo = trim((string) ($inv['delivery_warehouse_name'] ?? ''));
        if ($shipTo === '') {
            $shipTo = 'Delivery Location';
        }
        $shipAddress = trim((string) ($inv['delivery_address'] ?? ''));

        $company = 'Procurement';
        try {
            $settings = new ProcurementSettingsModel();
            $cfg = $settings->settings((int) ($inv['brand_id'] ?? 0));
            $company = trim((string) ($cfg['company_name'] ?? 'Procurement'));
            if ($company === '') {
                $company = 'Procurement';
            }
        } catch (\Throwable $e) {
        }

        $rows = array();
        $lineNo = 0;
        foreach ((array) ($inv['items'] ?? array()) as $item) {
            $lineNo++;
            $qty = (float) ($item['invoiced_qty'] ?? ($item['qty'] ?? 0));
            $rate = (float) ($item['unit_price'] ?? 0);
            $tax = (float) ($item['tax_amount'] ?? 0);
            $taxRate = (float) ($item['tax_rate'] ?? 0);
            $lineTotal = (float) ($item['line_total'] ?? ($qty * $rate));
            $rows[] = array(
                (string) $lineNo,
                $theme::display($item['item_code'] ?? '-', '-'),
                array('html' => '<strong>' . $theme::esc($theme::display($item['item_name'] ?? '-', '-')) . '</strong>'),
                array('num' => true, 'text' => rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.') ?: '0'),
                $theme::display($item['uom'] ?? '-', '-'),
                array('num' => true, 'text' => $theme::money($rate)),
                array('num' => true, 'text' => number_format($taxRate, 2) . '%'),
                array('num' => true, 'text' => $theme::money($tax)),
                array('num' => true, 'html' => '<strong>' . $theme::esc($theme::money($lineTotal)) . '</strong>'),
            );
        }
        if (empty($rows)) {
            $rows[] = array(
                '1',
                '—',
                array('html' => '<strong>' . $theme::esc($kindLabel . ' against ' . ($inv['po_no'] ?? 'PO')) . '</strong>'),
                array('num' => true, 'text' => '1'),
                '—',
                array('num' => true, 'text' => $theme::money($inv['total_amount'] ?? 0)),
                array('num' => true, 'text' => '0.00%'),
                array('num' => true, 'text' => $theme::money($inv['tax_amount'] ?? 0)),
                array('num' => true, 'html' => '<strong>' . $theme::esc($theme::money($inv['total_amount'] ?? 0)) . '</strong>'),
            );
        }

        $deliveryDays = (int) ($inv['delivery_days'] ?? 0);
        $deliveryLead = $deliveryDays > 0 ? ($deliveryDays . ' day' . ($deliveryDays > 1 ? 's' : '')) : '—';

        return $theme::printablePage(array(
            'toolbar_title' => $company . ' · ' . $kindLabel,
            'page_title' => $kindLabel . ' ' . $invoiceNo,
            'doc_kind' => $kindLabel,
            'doc_no' => $invoiceNo,
            'subtitle' => $theme::display($inv['sourcing_title'] ?? '', ''),
            'grand_label' => 'Grand Total',
            'grand_amount' => $inv['total_amount'] ?? 0,
            'party_left_label' => 'Vendor',
            'party_left_name' => $vendorName,
            'party_left_lines' => array(
                'Email: ' . $theme::display($inv['email'] ?? '', '—'),
                'Phone: ' . $theme::display($inv['phone'] ?? '', '—'),
                'GSTIN: ' . $theme::display($inv['gstin'] ?? '', '—'),
            ),
            'party_right_label' => 'Ship To',
            'party_right_name' => $shipTo,
            'party_right_lines' => array(
                $shipAddress !== '' ? $shipAddress : 'Delivery location not specified',
            ),
            'facts' => array(
                'Purchase Order' => $theme::display($inv['po_no'] ?? '', '—'),
                'Request No' => $theme::display($inv['request_no'] ?? '', '—'),
                'Invoice Date' => $theme::display($inv['invoice_date'] ?? '', '—'),
                'PO Date' => $theme::display($inv['po_date'] ?? '', '—'),
                'Invoice Type' => ucfirst($invoiceType),
                'Payment Status' => $statusLabel,
                'Expected Delivery' => $theme::display($inv['expected_delivery_date'] ?? '', '—'),
                'PO Total' => $theme::money($inv['po_total_amount'] ?? 0),
            ),
            'table_headers' => array(
                '#', 'Code', 'Description',
                array('label' => 'Qty', 'num' => true),
                'UOM',
                array('label' => 'Rate', 'num' => true),
                array('label' => 'Tax %', 'num' => true),
                array('label' => 'Tax', 'num' => true),
                array('label' => 'Amount', 'num' => true),
            ),
            'table_rows' => $rows,
            'totals' => array(
                'Subtotal' => (float) ($inv['subtotal_amount'] ?? ($inv['total_amount'] ?? 0)),
                'Tax' => (float) ($inv['tax_amount'] ?? 0),
                'Grand Total' => (float) ($inv['total_amount'] ?? 0),
            ),
            'terms' => array(
                'Payment Terms' => $theme::display($inv['payment_terms'] ?? '', '—'),
                'Delivery Terms' => $theme::display($inv['delivery_terms'] ?? '', '—'),
                'Delivery Lead Time' => $deliveryLead,
                'Linked PO' => $theme::display($inv['po_no'] ?? '', '—'),
            ),
            'notes' => trim((string) ($inv['remarks'] ?? ($inv['notes'] ?? ''))),
            'notes_label' => 'Remarks',
        ));
    }
}
