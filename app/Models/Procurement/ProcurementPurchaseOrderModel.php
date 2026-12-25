<?php
namespace App\Models\Procurement;

class ProcurementPurchaseOrderModel extends ProcurementWorkflowBaseModel
{
    private $poTable = 'proc_pm_purchase_orders';
    private $poItemTable = 'proc_pm_purchase_order_items';

    public function purchaseOrders($brandId)
    {
        $rows = $this->db->table($this->poTable . ' po')
            ->select($this->poRelationSelect())
            ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = po.vendor_id', 'left')
            ->join('proc_pm_quotations q', 'q.id = po.quotation_id', 'left')
            ->where('po.brand_id', (int)$brandId)
            ->groupBy('po.id')
            ->orderBy('po.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as $i => $row) {
            $rows[$i] = $this->applyErpInventorySyncStatus($row);
            $rows[$i]['items'] = $this->poItems((int)$row['id']);
            try {
                $grn = $this->db->table('proc_pm_goods_receipts')
                    ->select('grn_no, grn_date')
                    ->where('brand_id', (int) $brandId)
                    ->where('po_id', (int) $row['id'])
                    ->where('status', 'active')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                $rows[$i]['local_grn_no'] = (string) ($grn['grn_no'] ?? '');
                $rows[$i]['local_grn_date'] = (string) ($grn['grn_date'] ?? '');
            } catch (\Throwable $e) {
                $rows[$i]['local_grn_no'] = '';
                $rows[$i]['local_grn_date'] = '';
            }
        }

        return $rows;
    }

    public function countInventoryPendingFromErp($brandId)
    {
        $pending = 0;

        foreach ($this->poInventorySyncRows((int) $brandId) as $row) {
            if (strtolower((string) ($row['inventory_send_status'] ?? '')) !== 'sent') {
                $pending++;
            }
        }

        return $pending;
    }

    public function countInventorySentFromErp($brandId)
    {
        $sent = 0;

        foreach ($this->poInventorySyncRows((int) $brandId) as $row) {
            if (strtolower((string) ($row['inventory_send_status'] ?? '')) === 'sent') {
                $sent++;
            }
        }

        return $sent;
    }

    private function poInventorySyncRows($brandId)
    {
        $rows = $this->db->table($this->poTable . ' po')
            ->select('po.id, po.inventory_send_status, po.erp_inventory_request_id, po.vendor_accept_status, po.vendor_send_status, sr.erp_request_id AS sourcing_erp_request_id')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
            ->where('po.brand_id', (int) $brandId)
            ->get()
            ->getResultArray();

        foreach ($rows as $i => $row) {
            $rows[$i] = $this->applyErpInventorySyncStatus($row);
        }

        return $rows;
    }

    private function applyErpInventorySyncStatus(array $row)
    {
        $poId = (int) ($row['id'] ?? 0);
        $erpRequestId = (int) ($row['erp_inventory_request_id'] ?? 0);

        if ($erpRequestId <= 0) {
            $erpRequestId = (int) ($row['sourcing_erp_request_id'] ?? 0);
        }

        if ($erpRequestId <= 0) {
            return $row;
        }

        try {
            $erp = $this->erpBridgeRequestRow($erpRequestId);
            $fulfillment = strtolower((string) ($erp['fulfillment_status'] ?? ''));

            if (in_array($fulfillment, array('sent_back_to_inventory', 'inventory_intake_completed', 'completed'), true)) {
                $row['inventory_send_status'] = 'sent';
                $row['erp_inventory_sync_status'] = 'sent';
            }

            $mir = $this->erpBridgeIntegrationRow($erpRequestId, 'procurement', 'inventory', 'proc_pm_purchase_order', $poId);

            if (!empty($mir['request_status'])) {
                $mirStatus = strtolower((string) $mir['request_status']);

                if (in_array($mirStatus, array('completed', 'sent', 'processed', 'accepted'), true)) {
                    $row['inventory_send_status'] = 'sent';
                    $row['erp_inventory_sync_status'] = 'sent';
                } elseif (in_array($mirStatus, array('failed', 'rejected'), true)) {
                    $row['inventory_send_status'] = 'failed';
                    $row['erp_inventory_sync_status'] = 'failed';
                }
            }

            if (!empty($erp['request_status']) && strtolower((string) $erp['request_status']) === 'completed') {
                $row['inventory_send_status'] = 'sent';
                $row['erp_inventory_sync_status'] = 'sent';
            }

            $row['erp_fulfillment_status'] = $fulfillment;
        } catch (\Throwable $e) {
        }

        return $row;
    }

    /**
     * Full printable PO document (same layout family as Purchase Orders → View / Print).
     * Used by document vault viewer and vault snapshots.
     */
    public function printableDocumentHtml($user, $poId)
    {
        $poId = (int) $poId;
        $brandId = $this->brandId($user);
        if ($poId <= 0 || $brandId <= 0) {
            return '';
        }
        $po = $this->poDetails($poId, $brandId);
        if (empty($po)) {
            return '';
        }
        return $this->buildPrintablePoDocumentHtml($po);
    }

    public function printableDocumentHtmlByPoNo($user, $poNo)
    {
        $poNo = trim((string) $poNo);
        $brandId = $this->brandId($user);
        if ($poNo === '' || $brandId <= 0) {
            return '';
        }
        $row = $this->db->table($this->poTable)
            ->select('id')
            ->where('brand_id', $brandId)
            ->where('po_no', $poNo)
            ->get(1)
            ->getRowArray();
        if (empty($row['id'])) {
            return '';
        }
        return $this->printableDocumentHtml($user, (int) $row['id']);
    }

    private function buildPrintablePoDocumentHtml(array $po)
    {
        $rows = '';
        $lineNo = 0;
        foreach (($po['items'] ?? array()) as $item) {
            $lineNo++;
            $rows .= '<tr>'
                . '<td>' . $lineNo . '</td>'
                . '<td>' . $this->esc($item['item_code'] ?? '-') . '</td>'
                . '<td><strong>' . $this->esc($item['item_name'] ?? '-') . '</strong></td>'
                . '<td class="po-num">' . $this->esc($this->formatQty($item['ordered_qty'] ?? 0)) . '</td>'
                . '<td>' . $this->esc($item['uom'] ?? '-') . '</td>'
                . '<td class="po-num">' . $this->esc($this->formatMoney($item['unit_price'] ?? 0)) . '</td>'
                . '<td class="po-num">' . $this->esc($this->formatTaxRate($item['tax_rate'] ?? 0)) . '</td>'
                . '<td class="po-num">' . $this->esc($this->formatMoney($item['tax_amount'] ?? 0)) . '</td>'
                . '<td class="po-num"><strong>' . $this->esc($this->formatMoney($item['line_total'] ?? 0)) . '</strong></td>'
                . '</tr>';
        }
        if ($rows === '') {
            $rows = '<tr class="po-doc-empty"><td colspan="9">No line items available</td></tr>';
        }

        $paymentTerms = $this->poDisplayValue($po['payment_terms'] ?? ($po['quotation_payment_terms'] ?? ''));
        $deliveryTerms = $this->poDisplayValue($po['delivery_terms'] ?? '');
        $deliveryDays = (int) ($po['delivery_days'] ?? 0);
        $deliveryLead = $deliveryDays > 0 ? ($deliveryDays . ' day' . ($deliveryDays > 1 ? 's' : '')) : '-';
        $shipTo = trim((string) ($po['delivery_warehouse_name'] ?? ''));
        if ($shipTo === '') {
            $shipTo = 'Delivery Location';
        }
        $shipAddress = trim((string) ($po['delivery_address'] ?? ''));
        $notes = trim((string) ($po['quotation_notes'] ?? ''));
        $vendorName = $this->poDisplayValue($po['legal_entity_name'] ?? ($po['vendor_name'] ?? 'Vendor'));
        $poNo = $this->poDisplayValue($po['po_no'] ?? 'Purchase Order');
        $statusLabel = ucwords(str_replace('_', ' ', (string) ($po['po_status'] ?? '-')));

        $css = '
:root{--po-card:#fff;--po-text:#0f172a;--po-muted:#64748b;--po-line:#e2e8f0;--po-soft:#f8fafc;--po-doc-top-bg:#111827;--po-doc-top-text:#f8fafc;--po-doc-top-muted:rgba(248,250,252,.72)}
*{box-sizing:border-box}
body{margin:0;font-family:"Segoe UI",Arial,sans-serif;background:#eef2f7;color:var(--po-text)}
.po-toolbar{position:sticky;top:0;z-index:5;display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 16px;background:#fff;border-bottom:1px solid var(--po-line)}
.po-toolbar strong{font-size:14px}
.po-toolbar .po-actions{display:flex;gap:8px}
.po-btn{border:1px solid var(--po-line);background:#fff;color:var(--po-text);min-height:34px;padding:8px 12px;border-radius:6px;font-size:12px;font-weight:650;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center}
.po-btn.primary{background:#25346f;border-color:#25346f;color:#fff}
.po-wrap{padding:16px;max-width:980px;margin:0 auto}
.po-document{border:1px solid var(--po-line);border-radius:8px;overflow:hidden;background:var(--po-card)}
.po-doc-top{display:flex;justify-content:space-between;gap:14px;padding:18px 20px;background:var(--po-doc-top-bg);color:var(--po-doc-top-text)}
.po-doc-top span{display:block;color:var(--po-doc-top-muted);font-size:10px;letter-spacing:.1em;text-transform:uppercase;font-weight:700}
.po-doc-top strong{display:block;margin-top:5px;font-size:22px;font-weight:650;line-height:1.15}
.po-doc-subtitle{margin-top:6px;font-size:13px;color:var(--po-doc-top-muted)}
.po-doc-grand{text-align:right}
.po-doc-section{padding:16px}
.po-doc-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:12px}
.po-doc-party{padding:12px;border:1px solid var(--po-line);border-radius:8px;background:var(--po-soft)}
.po-doc-party label{display:block;font-size:9px;text-transform:uppercase;letter-spacing:.08em;color:var(--po-muted);font-weight:700;margin-bottom:6px}
.po-doc-party strong{display:block;font-size:14px;line-height:1.3}
.po-doc-party p{margin:6px 0 0;font-size:12px;color:var(--po-muted);line-height:1.45}
.po-doc-facts{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:12px}
.po-doc-fact{padding:10px;border:1px solid var(--po-line);border-radius:6px;background:var(--po-soft)}
.po-doc-fact span{display:block;font-size:9px;color:var(--po-muted);text-transform:uppercase;letter-spacing:.05em;font-weight:700}
.po-doc-fact strong{display:block;margin-top:5px;font-size:12px;line-height:1.3}
.po-table{width:100%;border-collapse:separate;border-spacing:0;table-layout:fixed}
.po-table th{padding:10px 11px;text-align:left;font-size:10px;text-transform:uppercase;letter-spacing:.06em;color:var(--po-muted);border-bottom:1px solid var(--po-line);background:var(--po-soft);font-weight:700}
.po-table td{padding:11px;border-bottom:1px solid #eef2f7;vertical-align:middle;font-size:12px;line-height:1.35}
.po-num{text-align:right}
.po-doc-totals{display:flex;justify-content:flex-end;margin-top:16px}
.po-doc-totals-table{width:320px;max-width:100%;border-collapse:collapse;border:1px solid var(--po-line)}
.po-doc-totals-table td{padding:12px 14px}
.po-doc-totals-table .muted{color:var(--po-muted)}
.po-doc-totals-table .total-row td{border-top:1px solid var(--po-line);font-weight:800;background:var(--po-soft)}
.po-doc-terms{margin-top:12px;padding:12px;border:1px solid var(--po-line);border-radius:8px;background:var(--po-soft)}
.po-doc-terms h4{margin:0 0 9px;font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:var(--po-muted)}
.po-doc-terms dl{display:grid;grid-template-columns:150px 1fr;gap:8px 12px;margin:0}
.po-doc-terms dt{font-size:12px;color:var(--po-muted);font-weight:600}
.po-doc-terms dd{margin:0;font-size:12px;font-weight:620}
.po-doc-notes{margin-top:10px;padding:12px;border:1px dashed var(--po-line);border-radius:8px}
.po-doc-notes-label{display:block;margin-bottom:6px;font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:var(--po-muted)}
.po-doc-notes-text{font-size:13px;line-height:1.6}
@media(max-width:760px){.po-doc-grid,.po-doc-facts{grid-template-columns:1fr 1fr}.po-doc-top{flex-direction:column}.po-doc-grand{text-align:left}}
@media(max-width:560px){.po-doc-grid,.po-doc-facts{grid-template-columns:1fr}.po-doc-terms dl{grid-template-columns:1fr}}
@media print{body{background:#fff}.po-toolbar{display:none!important}.po-wrap{padding:0;max-width:none}.po-document{border:0;border-radius:0}}
';

        $body = '<div class="po-document">'
            . '<div class="po-doc-top">'
            . '<div><span>Purchase Order</span><strong>' . $this->esc($poNo) . '</strong>'
            . '<div class="po-doc-subtitle">' . $this->esc($this->poDisplayValue($po['sourcing_title'] ?? '')) . '</div></div>'
            . '<div class="po-doc-grand"><span>Grand Total</span><strong>' . $this->esc($this->formatMoney($po['total_amount'] ?? 0)) . '</strong></div>'
            . '</div>'
            . '<div class="po-doc-section">'
            . '<div class="po-doc-grid">'
            . '<div class="po-doc-party"><label>Vendor</label><strong>' . $this->esc($vendorName) . '</strong>'
            . '<p>Email: ' . $this->esc($this->poDisplayValue($po['email'] ?? '')) . '<br>Phone: ' . $this->esc($this->poDisplayValue($po['phone'] ?? '')) . '<br>GSTIN: ' . $this->esc($this->poDisplayValue($po['gstin'] ?? '')) . '</p></div>'
            . '<div class="po-doc-party"><label>Ship To</label><strong>' . $this->esc($shipTo) . '</strong>'
            . '<p>' . ($shipAddress !== '' ? nl2br($this->esc($shipAddress)) : 'Delivery location not specified') . '</p></div>'
            . '</div>'
            . '<div class="po-doc-facts">'
            . '<div class="po-doc-fact"><span>Request No</span><strong>' . $this->esc($this->poDisplayValue($po['request_no'] ?? '')) . '</strong></div>'
            . '<div class="po-doc-fact"><span>Quotation</span><strong>' . $this->esc($this->poDisplayValue($po['quotation_no'] ?? '')) . '</strong></div>'
            . '<div class="po-doc-fact"><span>PO Date</span><strong>' . $this->esc($this->poDisplayValue($po['po_date'] ?? '')) . '</strong></div>'
            . '<div class="po-doc-fact"><span>Required Date</span><strong>' . $this->esc($this->poDisplayValue($po['required_date'] ?? '')) . '</strong></div>'
            . '<div class="po-doc-fact"><span>Expected Delivery</span><strong>' . $this->esc($this->poDisplayValue($po['expected_delivery_date'] ?? '')) . '</strong></div>'
            . '<div class="po-doc-fact"><span>Delivery Lead</span><strong>' . $this->esc($deliveryLead) . '</strong></div>'
            . '<div class="po-doc-fact"><span>Warranty</span><strong>' . $this->esc($this->formatWarrantyMonths($po['warranty_months'] ?? 0)) . '</strong></div>'
            . '<div class="po-doc-fact"><span>Status</span><strong>' . $this->esc($statusLabel) . '</strong></div>'
            . '</div>'
            . '<div class="po-doc-table-wrap"><table class="po-table"><thead><tr>'
            . '<th>#</th><th>Code</th><th>Description</th><th class="po-num">Qty</th><th>UOM</th><th class="po-num">Rate</th><th class="po-num">Tax %</th><th class="po-num">Tax</th><th class="po-num">Amount</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody></table></div>'
            . '<div class="po-doc-totals"><table class="po-doc-totals-table">'
            . '<tr><td class="muted">Subtotal</td><td class="po-num value">' . $this->esc($this->formatMoney($po['subtotal_amount'] ?? 0)) . '</td></tr>'
            . '<tr><td class="muted">Tax</td><td class="po-num value">' . $this->esc($this->formatMoney($po['tax_amount'] ?? 0)) . '</td></tr>'
            . '<tr class="total-row"><td>Grand Total</td><td class="po-num">' . $this->esc($this->formatMoney($po['total_amount'] ?? 0)) . '</td></tr>'
            . '</table></div>'
            . '<div class="po-doc-terms"><h4>Commercial Terms</h4><dl>'
            . '<dt>Payment Terms</dt><dd>' . $this->esc($paymentTerms) . '</dd>'
            . '<dt>Delivery Terms</dt><dd>' . $this->esc($deliveryTerms) . '</dd>'
            . '<dt>Delivery Lead Time</dt><dd>' . $this->esc($deliveryLead) . '</dd>'
            . '<dt>Expected Delivery</dt><dd>' . $this->esc($this->poDisplayValue($po['expected_delivery_date'] ?? '')) . '</dd>'
            . '<dt>Warranty</dt><dd>' . $this->esc($this->formatWarrantyMonths($po['warranty_months'] ?? 0)) . '</dd>'
            . '</dl></div>'
            . ($notes !== '' ? '<div class="po-doc-notes"><span class="po-doc-notes-label">Special Instructions</span><div class="po-doc-notes-text">' . nl2br($this->esc($notes)) . '</div></div>' : '')
            . '</div></div>';

        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>PO ' . $this->esc($poNo) . '</title><style>' . $css . '</style></head><body>'
            . '<div class="po-toolbar"><strong>' . $this->esc($poNo) . '</strong>'
            . '<div class="po-actions"><button class="po-btn primary" type="button" onclick="window.print()">Print</button></div></div>'
            . '<div class="po-wrap">' . $body . '</div>'
            . '</body></html>';
    }

    public function poItems($poId)
    {
        return $this->db->table($this->poItemTable)
            ->where('po_id', (int)$poId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function generatePo($user, $handoffId)
    {
        $handoffId = (int)$handoffId;
        if ($handoffId <= 0) {
            return array('success' => false, 'message' => 'Invalid finance handoff.');
        }

        $brandId = $this->brandId($user);
        $handoff = $this->financeHandoff($handoffId, $brandId);

        // Recover brand from the handoff itself when user/session brand is missing.
        if (empty($handoff)) {
            try {
                $probe = $this->db->table('proc_pm_finance_handoffs')
                    ->select('brand_id')
                    ->where('id', $handoffId)
                    ->get(1)
                    ->getRowArray();
                $probeBrand = (int) ($probe['brand_id'] ?? 0);
                if ($probeBrand > 0 && $probeBrand !== $brandId) {
                    $brandId = $probeBrand;
                    if (is_array($user)) {
                        $user['brand_id'] = $brandId;
                    }
                    $handoff = $this->financeHandoff($handoffId, $brandId);
                }
            } catch (\Throwable $e) {
            }
        }

        if (empty($handoff)) {
            return array('success' => false, 'message' => 'Finance handoff not found.');
        }

        if (strtolower((string)$handoff['finance_status']) !== 'approved'
            && strtolower((string)$handoff['finance_status']) !== 'manual_approved'
            && strtolower((string)$handoff['finance_status']) !== 'procurement_approved'
            && !$this->integrationService()->isFinanceApprovalSatisfied($this->procurementContext($user), $handoff['finance_status'])) {
            return array('success' => false, 'message' => 'Finance approval is required before PO generation.');
        }

        $existing = $this->existingPoForHandoff($handoffId, $brandId);
        if (!empty($existing)) {
            if (!isset($existing['request_no']) && !empty($handoff['request_no'])) {
                $existing['request_no'] = $handoff['request_no'];
            }

            $poId = (int) ($existing['id'] ?? 0);
            $mailStatus = strtolower(trim((string) ($existing['vendor_send_status'] ?? '')));
            // Same Proc path for every brand: retry vendor mail when not sent, or when no
            // successful email log exists (status can be wrongly sticky after SMTP flaps).
            $needsVendorEmail = $poId > 0 && (
                !in_array($mailStatus, array('sent'), true)
                || !$this->hasSuccessfulPoEmailLog($existing)
            );
            if ($needsVendorEmail) {
                $emailResult = $this->sendPoEmail($poId, true);
                $existing['vendor_send_status'] = !empty($emailResult['success']) ? 'sent' : 'failed';
                $existing['email_result'] = $emailResult;
                $message = 'PO already exists for this approval.';
                if (!empty($emailResult['success'])) {
                    $message .= ' Vendor email sent. ' . (string) ($emailResult['message'] ?? '');
                    $this->safeUpdate('proc_pm_sourcing_requests', array('id' => (int) ($handoff['sourcing_request_id'] ?? 0)), array(
                        'updated_at' => $this->now(),
                    ));
                    try {
                        (new ProcurementSourcingModel())->syncSourcingPoCompletionStatus(
                            (int) ($handoff['sourcing_request_id'] ?? 0),
                            $brandId
                        );
                    } catch (\Throwable $e) {
                    }
                    $this->safeUpdate($this->poTable, array('id' => $poId), array(
                        'po_status' => 'sent_to_vendor',
                        'updated_at' => $this->now(),
                    ));
                } else {
                    $message .= ' Vendor email could not be sent: ' . (string) ($emailResult['message'] ?? 'unknown error');
                }

                return array(
                    'success' => !empty($emailResult['success']),
                    'message' => trim($message),
                    'data' => $existing,
                );
            }

            return array(
                'success' => true,
                'message' => 'PO already exists for this approval. Duplicate PO was not created.',
                'data' => $existing
            );
        }

        $items = $this->quotationItems((int)$handoff['quotation_id']);
        if (empty($items)) {
            return array('success' => false, 'message' => 'Selected quotation does not have line items. PO cannot be generated.');
        }

        $totals = $this->calculateTotals($handoff, $items);
        $poNo = $this->nextPoNo((string) ($handoff['request_no'] ?? ''), $brandId);
        $expectedDeliveryDate = $this->expectedDeliveryDate($handoff);
        $acceptToken = $this->makeToken();
        $base = $this->publicBaseUrl($brandId);
        $acceptUrl = $base . '/procurement/po/vendor/portal/' . $acceptToken;
        $rejectUrl = $base . '/procurement/po/vendor/reject/' . $acceptToken;

        $this->db->transStart();

        $existingInsideTransaction = $this->existingPoForHandoff($handoffId, $brandId);
        if (!empty($existingInsideTransaction)) {
            $this->db->transComplete();
            if (!isset($existingInsideTransaction['request_no']) && !empty($handoff['request_no'])) {
                $existingInsideTransaction['request_no'] = $handoff['request_no'];
            }
            return array(
                'success' => true,
                'message' => 'PO already exists for this approval. Duplicate PO was not created.',
                'data' => $existingInsideTransaction
            );
        }

        $poPayload = array(
            'brand_id' => $brandId,
            'branch_id' => isset($handoff['branch_id']) && (int)$handoff['branch_id'] > 0 ? (int)$handoff['branch_id'] : $this->branchId($user),
            'sourcing_request_id' => (int)$handoff['sourcing_request_id'],
            'finance_handoff_id' => $handoffId,
            'quotation_id' => (int)$handoff['quotation_id'],
            'vendor_id' => (int)$handoff['vendor_id'],
            'po_no' => $poNo,
            'po_date' => date('Y-m-d'),
            'expected_delivery_date' => $expectedDeliveryDate,
            'subtotal_amount' => $totals['subtotal'],
            'tax_amount' => $totals['tax'],
            'total_amount' => $totals['total'],
            'payment_terms' => $this->cleanText($handoff['payment_terms'] ?? ''),
            'delivery_terms' => $this->cleanText($handoff['delivery_terms'] ?? ''),
            'po_status' => 'generated',
            'vendor_send_status' => 'pending',
            'inventory_send_status' => 'pending',
            'vendor_sent_at' => null,
            'inventory_sent_at' => null,
            'vendor_accept_token' => $acceptToken,
            'vendor_accept_url' => $acceptUrl,
            'vendor_accept_status' => 'pending',
            'created_by_user_id' => $this->userId($user),
            'created_at' => $this->now(),
            'updated_at' => $this->now()
        );

        $this->db->table($this->poTable)->insert($this->filterTablePayload($this->poTable, $poPayload));
        $poId = (int)$this->db->insertID();

        foreach ($items as $index => $item) {
            $qty = $this->number($item['quoted_qty'] ?? ($item['qty'] ?? 0));
            $unitPrice = $this->number($item['unit_price'] ?? 0);
            $lineTotal = $this->number($item['line_total'] ?? ($qty * $unitPrice));

            $linePayload = array(
                'po_id' => $poId,
                'quotation_item_id' => (int)($item['id'] ?? 0),
                'sourcing_item_id' => isset($item['sourcing_item_id']) ? (int)$item['sourcing_item_id'] : null,
                'line_no' => isset($item['line_no']) ? (int)$item['line_no'] : ($index + 1),
                'item_code' => $this->cleanText($item['item_code'] ?? ''),
                'item_name' => $this->cleanText($item['item_name'] ?? ''),
                'uom' => $this->cleanText($item['uom'] ?? ''),
                'ordered_qty' => $qty,
                'unit_price' => $unitPrice,
                'tax_rate' => $this->number($item['tax_rate'] ?? 0),
                'tax_amount' => $this->number($item['tax_amount'] ?? 0),
                'line_total' => $lineTotal,
                'created_at' => $this->now(),
                'updated_at' => $this->now()
            );

            $this->db->table($this->poItemTable)->insert($this->filterTablePayload($this->poItemTable, $linePayload));
        }

        $this->safeUpdate('proc_pm_sourcing_requests', array('id' => (int)$handoff['sourcing_request_id']), array(
            'updated_at' => $this->now()
        ));

        try {
            (new ProcurementSourcingModel())->syncSourcingPoCompletionStatus(
                (int) $handoff['sourcing_request_id'],
                $brandId
            );
        } catch (\Throwable $e) {
        }

        $this->safeUpdate('proc_pm_finance_handoffs', array('id' => $handoffId), array(
            'po_id' => $poId,
            'po_no' => $poNo,
            'po_status' => 'generated',
            'updated_at' => $this->now()
        ));

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return array('success' => false, 'message' => 'Unable to generate PO. Please verify quotation and finance approval data.');
        }

        $emailResult = $this->sendPoEmail($poId, false);

        $message = 'PO generated successfully.';
        if (!empty($emailResult['success'])) {
            $message .= ' Email sent to vendor with Accept/Reject links.';
            $this->safeUpdate('proc_pm_sourcing_requests', array('id' => (int)$handoff['sourcing_request_id']), array(
                'updated_at' => $this->now()
            ));
            try {
                (new ProcurementSourcingModel())->syncSourcingPoCompletionStatus(
                    (int) $handoff['sourcing_request_id'],
                    $this->brandId($user)
                );
            } catch (\Throwable $e) {
            }
            $this->safeUpdate($this->poTable, array('id' => $poId), array(
                'po_status' => 'sent_to_vendor',
                'updated_at' => $this->now()
            ));
        } else {
            $message .= ' Vendor email is pending/failed; use Resend Email after email configuration is verified.';
        }

        $hasInventory = false;
        try {
            $hasInventory = !empty((new ProcurementDashboardModel())->moduleCaps($user)['has_inventory']);
        } catch (\Throwable $e) {
        }
        if ($hasInventory) {
            $message .= ' Inventory will be updated after the vendor accepts the PO.';
        }

        $this->addActivity(
            (int)$handoff['sourcing_request_id'],
            'po.generated',
            'Purchase order generated',
            $message,
            array(
                'po_id' => $poId,
                'po_no' => $poNo,
                'request_no' => (string) ($handoff['request_no'] ?? ''),
                'vendor_email_status' => $emailResult,
            ),
            $this->userId($user)
        );

        try {
            $settings = new ProcurementSettingsModel();
            $settings->notify(
                $this->brandId($user),
                'purchase_order_created',
                'Purchase order created',
                'PO ' . $poNo . ' was generated and ' . (!empty($emailResult['success']) ? 'emailed to the vendor' : 'is ready to send') . '.',
                array(
                    'link_page' => 'purchase-orders',
                    'reference_type' => 'purchase_order',
                    'reference_id' => $poId,
                    'user_id' => $this->userId($user)
                )
            );
        } catch (\Throwable $e) {
        }

        try {
            (new ProcurementReturnDocumentModel())->syncPurchaseOrderDocuments($user, $poId);
        } catch (\Throwable $e) {
        }

        $vendorSendStatus = !empty($emailResult['success']) ? 'sent' : 'failed';
        try {
            $poRow = $this->db->table($this->poTable)->select('vendor_send_status')->where('id', $poId)->get(1)->getRowArray();
            if (!empty($poRow['vendor_send_status'])) {
                $vendorSendStatus = (string) $poRow['vendor_send_status'];
            }
        } catch (\Throwable $e) {
        }

        $dmsMeta = array('sync_status' => 'not_applicable');
        try {
            $poForDms = array(
                'id' => $poId,
                'brand_id' => $this->brandId($user),
                'po_no' => $poNo,
                'vendor_name' => (string) ($handoff['vendor_name'] ?? ''),
                'status' => $vendorSendStatus,
            );
            $dmsMeta = (new \App\Services\Dms\ModuleDmsAutoSync())->syncProcurementPo($poForDms, $this->userId($user));
        } catch (\Throwable $e) {
            log_message('error', 'Procurement PO DMS sync skipped: ' . $e->getMessage());
        }

        return array(
            'success' => true,
            'message' => $message,
            'data' => array(
                'id' => $poId,
                'po_id' => $poId,
                'po_no' => $poNo,
                'request_no' => (string) ($handoff['request_no'] ?? ''),
                'vendor_send_status' => $vendorSendStatus,
                'email' => $emailResult,
                'dms_document_id' => (int) ($dmsMeta['document_id'] ?? 0) ?: null,
                'dms_sync_status' => (string) ($dmsMeta['sync_status'] ?? 'not_applicable'),
            ),
        );
    }

    public function resendPoEmail($user, $poId)
    {
        $poId = (int)$poId;
        if ($poId <= 0) {
            return array('success' => false, 'message' => 'Invalid purchase order.');
        }

        $po = $this->poDetails($poId, $this->brandId($user));
        if (empty($po)) {
            return array('success' => false, 'message' => 'Purchase order not found.');
        }

        $result = $this->sendPoEmail($poId, true);
        if (!empty($result['success'])) {
            $this->safeUpdate('proc_pm_sourcing_requests', array('id' => (int)$po['sourcing_request_id']), array(
                'updated_at' => $this->now()
            ));
            try {
                (new ProcurementSourcingModel())->syncSourcingPoCompletionStatus(
                    (int) $po['sourcing_request_id'],
                    (int) ($po['brand_id'] ?? $this->brandId($user))
                );
            } catch (\Throwable $e) {
            }

            $this->addActivity(
                (int)$po['sourcing_request_id'],
                'po.email_resent',
                'PO email resent',
                (string) ($result['message'] ?? 'Purchase order email resent to vendor.'),
                array(
                    'po_id' => $poId,
                    'po_no' => $po['po_no'],
                    'vendor_email' => $po['email'] ?? '',
                    'recipient' => $result['data']['recipient'] ?? ($po['email'] ?? ''),
                    'cc' => $result['data']['cc'] ?? array(),
                ),
                $this->userId($user)
            );
        }

        return $result;
    }

    private function financeHandoff($handoffId, $brandId)
    {
        $row = $this->db->table('proc_pm_finance_handoffs fh')
            ->select('fh.*, q.quotation_no, q.subtotal_amount, q.tax_amount, q.total_amount, q.payment_terms, q.delivery_days, q.warranty_months, q.notes AS quotation_notes, sr.request_no, sr.title AS sourcing_title, sr.erp_request_id, sr.branch_id, sr.delivery_warehouse_name, sr.delivery_address, sr.required_date, v.vendor_name, v.email AS vendor_email, v.phone AS vendor_phone, v.gstin')
            ->join('proc_pm_quotations q', 'q.id = fh.quotation_id', 'left')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = fh.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = fh.vendor_id', 'left')
            ->where('fh.id', (int)$handoffId)
            ->where('fh.brand_id', (int)$brandId)
            ->get(1)
            ->getRowArray();

        if (empty($row)) {
            return array();
        }

        // Local no-Finance approvals must not be overwritten by Inventory MIR / stale
        // Finance bridge rows on the same erp_request_id.
        $localStatus = strtolower(trim((string) ($row['finance_status'] ?? '')));
        if (in_array($localStatus, array('manual_approved', 'procurement_approved', 'approved'), true)) {
            return $row;
        }

        $erpRequestId = (int) ($row['erp_finance_request_id'] ?? 0);

        if ($erpRequestId <= 0) {
            $erpRequestId = (int) ($row['erp_request_id'] ?? 0);
        }

        if ($erpRequestId > 0) {
            try {
                $bridge = $this->erpBridgeFinanceStatus($erpRequestId, 'proc_pm_finance_handoff', (int) $handoffId);

                if (!empty($bridge['finance_status'])) {
                    $row['finance_status'] = $bridge['finance_status'];
                }
            } catch (\Throwable $e) {
            }
        }

        return $row;
    }

    private function existingPoForHandoff($handoffId, $brandId)
    {
        return $this->db->table($this->poTable)
            ->where('finance_handoff_id', (int)$handoffId)
            ->where('brand_id', (int)$brandId)
            ->get(1)
            ->getRowArray();
    }

    private function quotationItems($quotationId)
    {
        try {
            (new ProcurementQuotationModel())->ensureAwardColumns();
        } catch (\Throwable $e) {
        }

        $builder = $this->db->table('proc_pm_quotation_items')
            ->where('quotation_id', (int)$quotationId);

        try {
            $columns = $this->db->getFieldNames('proc_pm_quotation_items');
            if (in_array('awarded_flag', $columns, true)) {
                $awarded = $this->db->table('proc_pm_quotation_items')
                    ->where('quotation_id', (int)$quotationId)
                    ->where('awarded_flag', 1)
                    ->orderBy('line_no', 'ASC')
                    ->get()
                    ->getResultArray();

                if (!empty($awarded)) {
                    return $awarded;
                }
            }
        } catch (\Throwable $e) {
        }

        return $builder
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function poDetails($poId, $brandId = null)
    {
        $builder = $this->db->table($this->poTable . ' po')
            ->select($this->poRelationSelect())
            ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
            ->join('proc_vendors v', 'v.id = po.vendor_id', 'left')
            ->join('proc_pm_quotations q', 'q.id = po.quotation_id', 'left')
            ->where('po.id', (int)$poId);

        if ($brandId !== null) {
            $builder->where('po.brand_id', (int)$brandId);
        }

        $po = $builder->get(1)->getRowArray();
        if (!empty($po)) {
            $po['items'] = $this->poItems((int)$po['id']);
        }

        return $po;
    }

    private function calculateTotals($handoff, $items)
    {
        $subtotal = 0.0;
        $tax = 0.0;

        foreach ($items as $item) {
            $qty = $this->number($item['quoted_qty'] ?? ($item['qty'] ?? 0));
            $unitPrice = $this->number($item['unit_price'] ?? 0);
            $lineTotal = $this->number($item['line_total'] ?? ($qty * $unitPrice));
            $lineTax = $this->number($item['tax_amount'] ?? 0);

            $subtotal += $lineTotal;
            $tax += $lineTax;
        }

        if ($subtotal <= 0 && isset($handoff['subtotal_amount'])) {
            $subtotal = $this->number($handoff['subtotal_amount']);
        }

        if ($tax <= 0 && isset($handoff['tax_amount'])) {
            $tax = $this->number($handoff['tax_amount']);
        }

        $total = $subtotal + $tax;
        if ($total <= 0 && isset($handoff['total_amount'])) {
            $total = $this->number($handoff['total_amount']);
        }

        return array(
            'subtotal' => round($subtotal, 2),
            'tax' => round($tax, 2),
            'total' => round($total, 2)
        );
    }

    private function expectedDeliveryDate($handoff)
    {
        $days = isset($handoff['delivery_days']) ? (int)$handoff['delivery_days'] : 0;
        if ($days <= 0) {
            $days = 7;
        }

        return date('Y-m-d', strtotime('+' . $days . ' days'));
    }

    private function nextPoNo($requestNo = '', $brandId = 0)
    {
        $requestNo = trim((string) $requestNo);
        if ($requestNo !== '') {
            try {
                $linked = $this->makeRequestLinkedNo('PO', $requestNo, $this->poTable, 'po_no', (int) $brandId);
                if (!empty($linked)) {
                    return $linked;
                }
            } catch (\Throwable $e) {
            }
        }

        try {
            $generated = $this->makeNo('PO');
            if (!empty($generated)) {
                return $generated;
            }
        } catch (\Throwable $e) {
        }

        return 'PO-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    }

    private function sendPoToInventory($user, $handoff, $poId, $poNo)
    {
        try {
            $payload = array(
                'po_id' => (int)$poId,
                'po_no' => $poNo,
                'request_no' => $handoff['request_no'] ?? '',
                'vendor_id' => (int)$handoff['vendor_id'],
                'vendor_name' => $handoff['vendor_name'] ?? '',
                'amount' => $this->number($handoff['total_amount'] ?? 0),
                'created_at' => $this->now()
            );

            $jsonPayload = $this->jsonEncode($payload);
            $insertPayload = array(
                'request_id' => isset($handoff['erp_request_id']) ? (int)$handoff['erp_request_id'] : null,
                'brand_id' => $this->brandId($user),
                'branch_id' => isset($handoff['branch_id']) ? (int)$handoff['branch_id'] : $this->branchId($user),
                'source_module' => 'procurement',
                'target_module' => 'inventory',
                'request_key' => 'procurement.po.generated',
                'reference_type' => $this->poTable,
                'reference_id' => (int)$poId,
                'request_status' => 'pending',
                'request_json' => $jsonPayload,
                'payload_json' => $jsonPayload,
                'created_by_user_id' => $this->userId($user),
                'created_at' => $this->now(),
                'updated_at' => $this->now()
            );

            $insertPayload = $this->filterErpTablePayload('erp_module_integration_requests', $insertPayload);
            if (empty($insertPayload)) {
                throw new \RuntimeException('Inventory integration table fields could not be resolved.');
            }

            $this->erpDb->table('erp_module_integration_requests')->insert($insertPayload);

            $this->safeUpdate($this->poTable, array('id' => (int)$poId), array(
                'inventory_send_status' => 'sent',
                'inventory_sent_at' => $this->now(),
                'updated_at' => $this->now()
            ));

            return array('success' => true, 'message' => 'Inventory sync queued.');
        } catch (\Throwable $e) {
            $this->safeUpdate($this->poTable, array('id' => (int)$poId), array(
                'inventory_send_status' => 'pending',
                'updated_at' => $this->now()
            ));

            return array('success' => false, 'message' => 'Inventory sync could not be queued: ' . $e->getMessage());
        }
    }

    private function sendPoEmail($poId, $isResend)
    {
        $po = $this->poDetails((int)$poId);
        if (empty($po)) {
            return array('success' => false, 'message' => 'Purchase order not found.');
        }

        $to = trim((string)($po['email'] ?? ($po['vendor_email'] ?? '')));
        if (($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) && !empty($po['vendor_id'])) {
            try {
                $vendor = $this->db->table('proc_vendors')
                    ->select('email, primary_contact_email')
                    ->where('id', (int) $po['vendor_id'])
                    ->get(1)
                    ->getRowArray();
                if (!empty($vendor)) {
                    $to = trim((string) ($vendor['email'] ?? ''));
                    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
                        $to = trim((string) ($vendor['primary_contact_email'] ?? ''));
                    }
                }
            } catch (\Throwable $e) {
            }
        }
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->markVendorEmailStatus((int)$poId, 'failed', 'Vendor email address is missing or invalid.', $isResend);
            return array('success' => false, 'message' => 'Vendor email address is missing or invalid. Update the vendor profile email, then resend.');
        }

        try {
            $links = $this->ensureVendorAcceptLinks((int)$poId);
            $po = $this->poDetails((int)$poId);
            if (empty($po)) {
                return array('success' => false, 'message' => 'Purchase order not found.');
            }

            $settingsModel = new ProcurementSettingsModel();
            $preflight = $settingsModel->mailPreflight((int)($po['brand_id'] ?? 0));
            if (empty($preflight['success'])) {
                $error = $preflight['message'] ?? 'Procurement email configuration is incomplete.';
                $this->markVendorEmailStatus((int)$poId, 'failed', $error, $isResend);
                return array('success' => false, 'message' => $error);
            }

            $identity = $settingsModel->resolvedMailIdentity((int)($po['brand_id'] ?? 0));

            if (trim((string)$identity['from_email']) === '' || !filter_var(trim((string)$identity['from_email']), FILTER_VALIDATE_EMAIL)) {
                $error = 'Procurement sender email is not configured.';
                $this->markVendorEmailStatus((int)$poId, 'failed', $error, $isResend);
                return array('success' => false, 'message' => $error);
            }

            if (trim((string)$identity['from_name']) === '') {
                $identity['from_name'] = 'Procurement Team';
            }

            $subject = 'Purchase Order ' . ($po['po_no'] ?? '') . ' - ' . ($po['request_no'] ?? 'Procurement Request');
            $html = $this->poEmailHtml($po, $isResend, $links['accept_url'], $links['reject_url']);
            $alt = "Purchase Order " . (string) ($po['po_no'] ?? '') . "\n\n"
                . "Please open the secure portal to review this PO and submit your invoice:\n"
                . (string) ($links['accept_url'] ?? '') . "\n\n"
                . "Reject link:\n"
                . (string) ($links['reject_url'] ?? '');

            // Same transport as RFQ (works for Brand 3): vendor To only — no CC on the primary MIME.
            // Buyer copy is a separate mail so company_email never interferes with vendor delivery.
            $brandId = (int) ($po['brand_id'] ?? 0);
            $result = $settingsModel->dispatchMail($brandId, $to, $subject, $html, $alt, null, $identity);
            $this->logPoEmail($po, $to, $subject, $result);

            if (empty($result['success'])) {
                $publicMessage = isset($result['message']) ? (string) $result['message'] : 'Email failed.';
                $this->markVendorEmailStatus((int) $poId, 'failed', $publicMessage, $isResend);

                return array(
                    'success' => false,
                    'message' => $publicMessage,
                    'data' => array('recipient' => $to),
                );
            }

            $this->markVendorEmailStatus((int) $poId, 'sent', null, $isResend);
            $buyerCopy = $this->notifyBuyerPoSentCopy($settingsModel, $po, $to, $links['accept_url'] ?? '', $identity);

            $message = ($isResend ? 'PO email resent to vendor.' : 'PO email sent to vendor.') . ' Sent to ' . $to . '.';
            if (!empty($buyerCopy['sent_to'])) {
                $message .= ' Buyer copy: ' . $buyerCopy['sent_to'] . '.';
            }
            if (!empty($identity['identity_warning'])) {
                $message .= ' ' . $identity['identity_warning'];
            }

            return array(
                'success' => true,
                'message' => $message,
                'data' => array(
                    'recipient' => $to,
                    'buyer_copy' => $buyerCopy['sent_to'] ?? '',
                    'accept_url' => $links['accept_url'] ?? '',
                ),
            );
        } catch (\Throwable $e) {
            $publicMessage = $this->friendlyEmailError($e->getMessage());
            $this->markVendorEmailStatus((int)$poId, 'failed', $e->getMessage(), $isResend);
            return array('success' => false, 'message' => $publicMessage);
        }
    }

    private function hasSuccessfulPoEmailLog(array $po)
    {
        $poNo = trim((string) ($po['po_no'] ?? ''));
        $brandId = (int) ($po['brand_id'] ?? 0);
        if ($poNo === '' || $brandId <= 0) {
            return false;
        }

        try {
            $row = $this->db->table('proc_pm_email_logs')
                ->where('brand_id', $brandId)
                ->where('email_status', 'sent')
                ->like('subject', $poNo)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            return !empty($row);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function logPoEmail(array $po, $toEmail, $subject, array $sent)
    {
        try {
            $data = array(
                'brand_id' => (int) ($po['brand_id'] ?? 0),
                'sourcing_request_id' => (int) ($po['sourcing_request_id'] ?? 0) ?: null,
                'rfq_id' => null,
                'vendor_id' => (int) ($po['vendor_id'] ?? 0) ?: null,
                'email_to' => trim((string) $toEmail),
                'subject' => (string) $subject,
                'email_status' => !empty($sent['success']) ? 'sent' : 'failed',
                'error_message' => !empty($sent['success']) ? null : (string) ($sent['message'] ?? 'Email failed.'),
                'created_at' => $this->now(),
            );
            $this->db->table('proc_pm_email_logs')->insert($data);
        } catch (\Throwable $e) {
        }
    }

    private function notifyBuyerPoSentCopy(ProcurementSettingsModel $settingsModel, array $po, $vendorEmail, $acceptUrl, array $identity)
    {
        $sentTo = '';
        try {
            $settingsRow = $settingsModel->settings((int) ($po['brand_id'] ?? 0));
            $companyEmail = trim((string) ($settingsRow['company_email'] ?? ''));
            $fromEmail = trim((string) ($identity['from_email'] ?? ''));
            if ($companyEmail === ''
                || !filter_var($companyEmail, FILTER_VALIDATE_EMAIL)
                || strcasecmp($companyEmail, (string) $vendorEmail) === 0
                || strcasecmp($companyEmail, $fromEmail) === 0
            ) {
                return array('sent_to' => '');
            }

            $poNo = (string) ($po['po_no'] ?? '');
            $subject = 'Copy: Purchase Order ' . $poNo . ' emailed to vendor';
            $html = '<p>PO <strong>' . htmlspecialchars($poNo, ENT_QUOTES, 'UTF-8') . '</strong> was emailed to the vendor.</p>'
                . '<p>Vendor: ' . htmlspecialchars((string) ($po['vendor_name'] ?? ''), ENT_QUOTES, 'UTF-8')
                . ' &lt;' . htmlspecialchars((string) $vendorEmail, ENT_QUOTES, 'UTF-8') . '&gt;</p>'
                . '<p>Vendor portal: <a href="' . htmlspecialchars((string) $acceptUrl, ENT_QUOTES, 'UTF-8') . '">'
                . htmlspecialchars((string) $acceptUrl, ENT_QUOTES, 'UTF-8') . '</a></p>';
            $alt = "PO {$poNo} emailed to {$vendorEmail}\nPortal: {$acceptUrl}\n";
            $copy = $settingsModel->dispatchMail((int) ($po['brand_id'] ?? 0), $companyEmail, $subject, $html, $alt, null, $identity);
            if (!empty($copy['success'])) {
                $sentTo = $companyEmail;
                $this->logPoEmail($po, $companyEmail, $subject, $copy);
            }
        } catch (\Throwable $e) {
        }

        return array('sent_to' => $sentTo);
    }

    private function markVendorEmailStatus($poId, $status, $error, $isResend)
    {
        $this->ensurePoEmailStatusColumns();

        $payload = array(
            'vendor_send_status' => $status,
            'vendor_email_last_error' => $error,
            'last_email_error' => $error,
            'email_resend_count' => $isResend ? $this->nextResendCount((int)$poId) : 0,
            'updated_at' => $this->now()
        );

        if ($status === 'sent') {
            $payload['vendor_sent_at'] = $this->now();
            $payload['po_status'] = 'sent_to_vendor';
        }

        $this->safeUpdate($this->poTable, array('id' => (int)$poId), $payload);
    }

    private function ensurePoEmailStatusColumns()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            $columns = $this->db->getFieldNames($this->poTable);
            $alters = array(
                'vendor_email_last_error' => "ALTER TABLE `{$this->poTable}` ADD `vendor_email_last_error` text NULL",
                'last_email_error' => "ALTER TABLE `{$this->poTable}` ADD `last_email_error` text NULL",
                'email_resend_count' => "ALTER TABLE `{$this->poTable}` ADD `email_resend_count` int UNSIGNED NOT NULL DEFAULT 0",
            );
            foreach ($alters as $column => $sql) {
                if (!in_array($column, $columns, true)) {
                    $this->db->query($sql);
                }
            }
        } catch (\Throwable $e) {
        }
    }

    private function nextResendCount($poId)
    {
        try {
            $row = $this->db->table($this->poTable)->select('email_resend_count')->where('id', (int)$poId)->get(1)->getRowArray();
            return isset($row['email_resend_count']) ? ((int)$row['email_resend_count'] + 1) : 1;
        } catch (\Throwable $e) {
            return 1;
        }
    }

    private function publicBaseUrl($brandId = 0)
    {
        $brandId = (int) $brandId;
        try {
            $settings = new ProcurementSettingsModel();
            $base = $settings->publicBaseUrl($brandId > 0 ? $brandId : 0);
            if (trim((string)$base) !== '') {
                return rtrim(trim((string)$base), '/');
            }
        } catch (\Throwable $e) {
        }

        try {
            $cfg = new \Config\ProcurementEmail();
            if (isset($cfg->publicBaseUrl) && trim((string)$cfg->publicBaseUrl) !== '') {
                return rtrim(trim((string)$cfg->publicBaseUrl), '/');
            }
        } catch (\Throwable $e) {
        }

        return rtrim(site_url(), '/');
    }

    private function ensureVendorAcceptLinks($poId)
    {
        $po = $this->db->table($this->poTable)->where('id', (int)$poId)->get(1)->getRowArray();
        if (empty($po)) {
            return array('accept_url' => '', 'reject_url' => '');
        }

        $token = trim((string)($po['vendor_accept_token'] ?? ''));
        if ($token === '') {
            $token = $this->makeToken();
        }

        $base = $this->publicBaseUrl((int) ($po['brand_id'] ?? 0));
        $acceptUrl = $base . '/procurement/po/vendor/portal/' . $token;
        $rejectUrl = $base . '/procurement/po/vendor/reject/' . $token;

        $update = array(
            'vendor_accept_token' => $token,
            'vendor_accept_url' => $acceptUrl,
            'updated_at' => $this->now()
        );

        if (trim((string)($po['vendor_accept_status'] ?? '')) === '') {
            $update['vendor_accept_status'] = 'pending';
        }

        $this->safeUpdate($this->poTable, array('id' => (int)$poId), $update);

        return array(
            'accept_url' => $acceptUrl,
            'reject_url' => $rejectUrl
        );
    }

    private function poRelationSelect()
    {
        return 'po.*, sr.request_no, sr.erp_request_id AS sourcing_erp_request_id, sr.title AS sourcing_title, sr.delivery_warehouse_name, sr.delivery_address, sr.required_date, '
            . 'v.vendor_name, v.legal_entity_name, v.email AS vendor_email, v.email, v.primary_contact_email, v.phone, v.gstin, '
            . 'q.quotation_no, q.payment_terms AS quotation_payment_terms, q.delivery_days, q.warranty_months, q.notes AS quotation_notes';
    }

    private function poEmailCompany($brandId)
    {
        $context = array(
            'company_name' => 'Procurement',
            'company_email' => '',
            'footer_note' => ''
        );

        try {
            $settings = new ProcurementSettingsModel();
            $row = $settings->settings((int)$brandId);
            $context['company_name'] = trim((string)($row['company_name'] ?? 'Procurement'));
            $context['company_email'] = trim((string)($row['company_email'] ?? ''));
            $context['footer_note'] = trim((string)($row['email_footer_note'] ?? ''));
        } catch (\Throwable $e) {
        }

        if ($context['company_name'] === '') {
            $context['company_name'] = 'Procurement';
        }

        return $context;
    }

    private function poDisplayValue($value, $fallback = '-')
    {
        $text = trim((string)$value);
        return $text !== '' ? $text : $fallback;
    }

    private function formatWarrantyMonths($months)
    {
        $months = (int)$months;
        if ($months <= 0) {
            return '-';
        }

        if ($months % 12 === 0) {
            $years = (int)($months / 12);
            return $years . ' year' . ($years > 1 ? 's' : '');
        }

        return $months . ' month' . ($months > 1 ? 's' : '');
    }

    private function formatTaxRate($value)
    {
        $rate = $this->number($value);
        if ($rate <= 0) {
            return '-';
        }

        $formatted = rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.');
        return $formatted . '%';
    }

    private function poEmailHtml($po, $isResend, $acceptUrl = '', $rejectUrl = '')
    {
        $company = $this->poEmailCompany((int)($po['brand_id'] ?? 0));
        $paymentTerms = $this->poDisplayValue($po['payment_terms'] ?? ($po['quotation_payment_terms'] ?? ''));
        $deliveryTerms = $this->poDisplayValue($po['delivery_terms'] ?? '');
        $warranty = $this->formatWarrantyMonths($po['warranty_months'] ?? 0);
        $deliveryDays = (int)($po['delivery_days'] ?? 0);
        $deliveryLead = $deliveryDays > 0 ? $deliveryDays . ' day' . ($deliveryDays > 1 ? 's' : '') : '-';
        $shipToName = trim((string)($po['delivery_warehouse_name'] ?? ''));
        if ($shipToName === '') {
            $shipToName = 'Delivery Location';
        }
        $shipToAddress = trim((string)($po['delivery_address'] ?? ''));
        $vendorLegal = $this->poDisplayValue($po['legal_entity_name'] ?? ($po['vendor_name'] ?? 'Vendor'));
        $quotationNotes = trim((string)($po['quotation_notes'] ?? ''));

        $hasFinance = false;
        $hasInventory = false;
        try {
            $caps = (new ProcurementDashboardModel())->moduleCaps(array(
                'brand_id' => (int) ($po['brand_id'] ?? 0),
            ));
            $hasFinance = !empty($caps['has_finance']);
            $hasInventory = !empty($caps['has_inventory']);
        } catch (\Throwable $e) {
        }
        $approvalLine = $hasFinance
            ? 'Finance has approved the selected quotation. Please review the complete purchase order details below and confirm using the Accept or Reject button.'
            : 'Your quotation has been approved. Please review the complete purchase order details below and confirm using the Accept or Reject button.';

        $itemsHtml = '';
        $lineNo = 0;
        foreach (($po['items'] ?? array()) as $item) {
            $lineNo++;
            $itemsHtml .= '<tr>'
                . '<td class="item-cell" style="padding:10px 8px;border-bottom:1px solid #e5e7eb;font-size:12px;color:#6b7280;text-align:center;">' . $lineNo . '</td>'
                . '<td class="item-cell" style="padding:10px 8px;border-bottom:1px solid #e5e7eb;font-size:12px;">' . $this->esc($item['item_code'] ?? '-') . '</td>'
                . '<td class="item-cell" style="padding:10px 8px;border-bottom:1px solid #e5e7eb;font-size:13px;line-height:1.45;">' . $this->esc($item['item_name'] ?? '-') . '</td>'
                . '<td class="item-cell item-num" style="padding:10px 8px;border-bottom:1px solid #e5e7eb;text-align:right;font-size:13px;white-space:nowrap;">' . $this->formatQty($item['ordered_qty'] ?? 0) . '</td>'
                . '<td class="item-cell hide-mobile" style="padding:10px 8px;border-bottom:1px solid #e5e7eb;font-size:12px;">' . $this->esc($item['uom'] ?? '-') . '</td>'
                . '<td class="item-cell item-num" style="padding:10px 8px;border-bottom:1px solid #e5e7eb;text-align:right;font-size:13px;white-space:nowrap;">' . $this->formatMoney($item['unit_price'] ?? 0) . '</td>'
                . '<td class="item-cell item-num hide-mobile" style="padding:10px 8px;border-bottom:1px solid #e5e7eb;text-align:right;font-size:12px;white-space:nowrap;">' . $this->formatTaxRate($item['tax_rate'] ?? 0) . '</td>'
                . '<td class="item-cell item-num hide-mobile" style="padding:10px 8px;border-bottom:1px solid #e5e7eb;text-align:right;font-size:12px;white-space:nowrap;">' . $this->formatMoney($item['tax_amount'] ?? 0) . '</td>'
                . '<td class="item-cell item-num" style="padding:10px 8px;border-bottom:1px solid #e5e7eb;text-align:right;font-weight:700;font-size:13px;white-space:nowrap;">' . $this->formatMoney($item['line_total'] ?? 0) . '</td>'
                . '</tr>';
        }

        if ($itemsHtml === '') {
            $itemsHtml = '<tr><td colspan="9" style="padding:18px;text-align:center;color:#6b7280;font-size:13px;">No line items available.</td></tr>';
        }

        $note = $isResend
            ? '<div style="margin:0 0 16px;color:#92400e;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:12px 14px;font-size:13px;line-height:1.5;">This is a resent copy of the purchase order.</div>'
            : '';

        $acceptUrl = trim((string)$acceptUrl);
        $rejectUrl = trim((string)$rejectUrl);
        $actionHtml = '';
        if ($acceptUrl !== '') {
            // Same PO email for every brand; only Inv/Fin routing text follows module access.
            if ($hasFinance && $hasInventory) {
                $portalHint = 'Open the secure portal to accept this PO and submit your proforma/advance invoice with payment details. After acceptance, the PO is sent to Inventory and your invoice is routed to Finance.';
            } elseif ($hasFinance) {
                $portalHint = 'Open the secure portal to accept this PO and submit your proforma/advance invoice with payment details. After acceptance, your invoice is routed to Finance.';
            } elseif ($hasInventory) {
                $portalHint = 'Open the secure portal to accept this PO and submit your invoice with payment details. After acceptance, the PO is sent to Inventory.';
            } else {
                $portalHint = 'Open the secure portal to accept this PO and submit your invoice with payment details. Your invoice will be recorded against this purchase order.';
            }
            $actionHtml = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 20px;border-collapse:collapse;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">'
                . '<tr><td style="padding:16px 18px;">'
                . '<div style="font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:#64748b;font-weight:700;margin-bottom:10px;">Vendor Confirmation Required</div>'
                . '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">'
                . '<tr>'
                . '<td class="po-btn-cell" style="padding:0 10px 10px 0;">'
                . '<a href="' . $this->esc($acceptUrl) . '" class="po-btn" style="display:inline-block;background:#16a34a;color:#ffffff;text-decoration:none;padding:14px 24px;border-radius:10px;font-weight:700;font-size:14px;line-height:1.2;min-width:150px;text-align:center;">Review PO &amp; Submit Invoice</a>'
                . '</td>'
                . '<td class="po-btn-cell" style="padding:0 0 10px 0;">'
                . '<a href="' . $this->esc($rejectUrl) . '" class="po-btn" style="display:inline-block;background:#dc2626;color:#ffffff;text-decoration:none;padding:14px 24px;border-radius:10px;font-weight:700;font-size:14px;line-height:1.2;min-width:150px;text-align:center;">Reject PO</a>'
                . '</td>'
                . '</tr></table>'
                . '<div style="color:#64748b;font-size:12px;line-height:1.6;">' . $this->esc($portalHint) . '</div>'
                . '</td></tr></table>';
        }

        $shipToBlock = '';
        if ($shipToName !== '' || $shipToAddress !== '') {
            $shipToBlock = '<td class="party-cell" valign="top" style="width:50%;padding:0 0 12px 0;">'
                . '<div style="border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;background:#f9fafb;height:100%;">'
                . '<div style="font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#6b7280;font-weight:700;margin-bottom:8px;">Ship To</div>'
                . '<div style="font-size:14px;font-weight:700;color:#111827;line-height:1.4;">' . $this->esc($shipToName) . '</div>'
                . ($shipToAddress !== '' ? '<div style="margin-top:6px;font-size:13px;color:#475569;line-height:1.55;">' . nl2br($this->esc($shipToAddress)) . '</div>' : '')
                . '</div></td>';
        }

        $termsHtml = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;margin:18px 0 0;background:#f8fafc;border:1px solid #e5e7eb;border-radius:12px;">'
            . '<tr><td colspan="2" style="padding:12px 16px 0;font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#6b7280;font-weight:700;">Commercial Terms</td></tr>'
            . '<tr><td style="padding:10px 16px;color:#6b7280;font-size:12px;width:34%;vertical-align:top;">Payment Terms</td><td style="padding:10px 16px;font-size:13px;font-weight:600;color:#111827;">' . $this->esc($paymentTerms) . '</td></tr>'
            . '<tr><td style="padding:10px 16px;color:#6b7280;font-size:12px;vertical-align:top;">Delivery Terms</td><td style="padding:10px 16px;font-size:13px;font-weight:600;color:#111827;">' . $this->esc($deliveryTerms) . '</td></tr>'
            . '<tr><td style="padding:10px 16px;color:#6b7280;font-size:12px;vertical-align:top;">Delivery Lead Time</td><td style="padding:10px 16px;font-size:13px;font-weight:600;color:#111827;">' . $this->esc($deliveryLead) . '</td></tr>'
            . '<tr><td style="padding:10px 16px;color:#6b7280;font-size:12px;vertical-align:top;">Expected Delivery Date</td><td style="padding:10px 16px;font-size:13px;font-weight:600;color:#111827;">' . $this->esc($this->poDisplayValue($po['expected_delivery_date'] ?? '')) . '</td></tr>'
            . '<tr><td style="padding:10px 16px 14px;color:#6b7280;font-size:12px;vertical-align:top;">Warranty</td><td style="padding:10px 16px 14px;font-size:13px;font-weight:600;color:#111827;">' . $this->esc($warranty) . '</td></tr>'
            . '</table>';

        $notesHtml = '';
        if ($quotationNotes !== '') {
            $notesHtml = '<div style="margin:16px 0 0;padding:14px 16px;border:1px dashed #d1d5db;border-radius:12px;background:#fff;">'
                . '<div style="font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#6b7280;font-weight:700;margin-bottom:6px;">Special Instructions</div>'
                . '<div style="font-size:13px;color:#374151;line-height:1.6;">' . nl2br($this->esc($quotationNotes)) . '</div>'
                . '</div>';
        }

        $footerNote = $company['footer_note'] !== ''
            ? $company['footer_note']
            : 'This is a system-generated purchase order. Please do not change PO values without written confirmation from the procurement team.';

        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<style type="text/css">'
            . 'body{margin:0;padding:0;width:100%!important;-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;}'
            . 'table{border-collapse:collapse;mso-table-lspace:0;mso-table-rspace:0;}'
            . '@media only screen and (max-width:680px){'
            . '.wrapper{padding:10px!important;}'
            . '.content{padding:16px!important;}'
            . '.hero{padding:18px 16px!important;}'
            . '.hero-grid,.party-row,.meta-grid{display:block!important;width:100%!important;}'
            . '.party-cell,.meta-cell{display:block!important;width:100%!important;padding:0 0 12px 0!important;}'
            . '.hide-mobile{display:none!important;}'
            . '.item-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;}'
            . '.item-table{min-width:680px;}'
            . '.totals-wrap{width:100%!important;}'
            . '.po-btn-cell{display:block!important;width:100%!important;padding:0 0 10px 0!important;}'
            . '.po-btn{display:block!important;width:100%!important;box-sizing:border-box!important;}'
            . '}'
            . '</style></head>'
            . '<body style="margin:0;background:#eef2f7;font-family:Arial,Helvetica,sans-serif;color:#111827;">'
            . '<div class="wrapper" style="max-width:820px;margin:0 auto;padding:18px;">'
            . '<div style="background:#ffffff;border:1px solid #dbe3ee;border-radius:16px;overflow:hidden;box-shadow:0 10px 30px rgba(15,23,42,.06);">'
            . '<div class="hero" style="padding:24px 26px;background:linear-gradient(135deg,#0f172a,#1e293b);color:#ffffff;">'
            . '<table class="hero-grid" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>'
            . '<td valign="top" style="padding:0;">'
            . '<div style="font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:#94a3b8;">' . $this->esc($company['company_name']) . '</div>'
            . '<h1 style="margin:8px 0 0;font-size:28px;line-height:1.2;">Purchase Order</h1>'
            . '<div style="margin-top:6px;font-size:14px;color:#cbd5e1;">' . $this->esc($po['po_no'] ?? '-') . '</div>'
            . '</td>'
            . '<td valign="top" align="right" style="padding:0;">'
            . '<div style="display:inline-block;text-align:right;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);border-radius:12px;padding:12px 14px;min-width:150px;">'
            . '<div style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;color:#94a3b8;">Total Amount</div>'
            . '<div style="margin-top:4px;font-size:24px;font-weight:700;">' . $this->formatMoney($po['total_amount'] ?? 0) . '</div>'
            . '</div></td></tr></table></div>'
            . '<div class="content" style="padding:24px 26px;">'
            . $note
            . '<p style="margin:0 0 18px;color:#334155;line-height:1.65;font-size:14px;">Dear <strong>' . $this->esc($po['vendor_name'] ?? 'Vendor') . '</strong>,<br>' . $this->esc($approvalLine) . '</p>'
            . $actionHtml
            . '<table class="party-row" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 18px;"><tr>'
            . '<td class="party-cell" valign="top" style="width:50%;padding:0 12px 12px 0;">'
            . '<div style="border:1px solid #e5e7eb;border-radius:12px;padding:14px 16px;background:#f9fafb;height:100%;">'
            . '<div style="font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#6b7280;font-weight:700;margin-bottom:8px;">Vendor</div>'
            . '<div style="font-size:14px;font-weight:700;color:#111827;">' . $this->esc($vendorLegal) . '</div>'
            . '<div style="margin-top:8px;font-size:13px;color:#475569;line-height:1.55;">'
            . 'Email: ' . $this->esc($this->poDisplayValue($po['email'] ?? '')) . '<br>'
            . 'Phone: ' . $this->esc($this->poDisplayValue($po['phone'] ?? '')) . '<br>'
            . 'GSTIN: ' . $this->esc($this->poDisplayValue($po['gstin'] ?? ''))
            . '</div></div></td>'
            . $shipToBlock
            . '</tr></table>'
            . '<table class="meta-grid" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;margin:0 0 18px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:12px;">'
            . '<tr><td class="meta-cell" style="padding:12px 14px;width:25%;"><div style="font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.06em;">Request No</div><div style="margin-top:4px;font-size:13px;font-weight:700;">' . $this->esc($this->poDisplayValue($po['request_no'] ?? '')) . '</div></td>'
            . '<td class="meta-cell" style="padding:12px 14px;width:25%;"><div style="font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.06em;">Request Title</div><div style="margin-top:4px;font-size:13px;font-weight:700;">' . $this->esc($this->poDisplayValue($po['sourcing_title'] ?? '')) . '</div></td>'
            . '<td class="meta-cell" style="padding:12px 14px;width:25%;"><div style="font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.06em;">Quotation</div><div style="margin-top:4px;font-size:13px;font-weight:700;">' . $this->esc($this->poDisplayValue($po['quotation_no'] ?? '')) . '</div></td>'
            . '<td class="meta-cell" style="padding:12px 14px;width:25%;"><div style="font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.06em;">PO Date</div><div style="margin-top:4px;font-size:13px;font-weight:700;">' . $this->esc($this->poDisplayValue($po['po_date'] ?? '')) . '</div></td></tr>'
            . '<tr><td class="meta-cell" style="padding:12px 14px;"><div style="font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.06em;">Required Date</div><div style="margin-top:4px;font-size:13px;font-weight:700;">' . $this->esc($this->poDisplayValue($po['required_date'] ?? '')) . '</div></td>'
            . '<td class="meta-cell" style="padding:12px 14px;"><div style="font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.06em;">Expected Delivery</div><div style="margin-top:4px;font-size:13px;font-weight:700;">' . $this->esc($this->poDisplayValue($po['expected_delivery_date'] ?? '')) . '</div></td>'
            . '<td class="meta-cell" style="padding:12px 14px;"><div style="font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.06em;">Delivery Lead</div><div style="margin-top:4px;font-size:13px;font-weight:700;">' . $this->esc($deliveryLead) . '</div></td>'
            . '<td class="meta-cell" style="padding:12px 14px;"><div style="font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.06em;">Warranty</div><div style="margin-top:4px;font-size:13px;font-weight:700;">' . $this->esc($warranty) . '</div></td></tr>'
            . '</table>'
            . '<div style="font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#6b7280;font-weight:700;margin:0 0 10px;">Line Items</div>'
            . '<div class="item-table-wrap" style="width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;border:1px solid #e5e7eb;border-radius:12px;">'
            . '<table class="item-table" role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;min-width:100%;border-collapse:collapse;">'
            . '<thead><tr style="background:#f3f4f6;color:#374151;font-size:11px;text-transform:uppercase;letter-spacing:.04em;">'
            . '<th style="padding:10px 8px;width:34px;">#</th><th align="left" style="padding:10px 8px;">Code</th><th align="left" style="padding:10px 8px;">Description</th><th align="right" style="padding:10px 8px;">Qty</th>'
            . '<th align="left" class="hide-mobile" style="padding:10px 8px;">UOM</th><th align="right" style="padding:10px 8px;">Rate</th>'
            . '<th align="right" class="hide-mobile" style="padding:10px 8px;">Tax %</th><th align="right" class="hide-mobile" style="padding:10px 8px;">Tax</th><th align="right" style="padding:10px 8px;">Amount</th>'
            . '</tr></thead><tbody>' . $itemsHtml . '</tbody></table></div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:18px;"><tr><td align="right">'
            . '<table class="totals-wrap" role="presentation" cellpadding="0" cellspacing="0" border="0" style="width:320px;max-width:100%;border-collapse:collapse;background:#f9fafb;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;">'
            . '<tr><td style="padding:12px 14px;color:#6b7280;font-size:13px;">Subtotal</td><td style="padding:12px 14px;text-align:right;font-weight:600;font-size:13px;">' . $this->formatMoney($po['subtotal_amount'] ?? 0) . '</td></tr>'
            . '<tr><td style="padding:12px 14px;color:#6b7280;font-size:13px;">Tax</td><td style="padding:12px 14px;text-align:right;font-weight:600;font-size:13px;">' . $this->formatMoney($po['tax_amount'] ?? 0) . '</td></tr>'
            . '<tr><td style="padding:14px;border-top:1px solid #d1d5db;font-size:16px;font-weight:700;background:#fff;">Grand Total</td><td style="padding:14px;border-top:1px solid #d1d5db;text-align:right;font-size:16px;font-weight:700;background:#fff;">' . $this->formatMoney($po['total_amount'] ?? 0) . '</td></tr>'
            . '</table></td></tr></table>'
            . $termsHtml
            . $notesHtml
            . '<p style="margin:20px 0 0;color:#64748b;font-size:12px;line-height:1.6;">' . $this->esc($footerNote)
            . ($company['company_email'] !== '' ? '<br>Contact: ' . $this->esc($company['company_email']) : '')
            . '</p>'
            . '</div></div></div></body></html>';
    }

    private function emailDebugText($email)
    {
        try {
            if (is_object($email) && method_exists($email, 'printDebugger')) {
                $debug = (string)$email->printDebugger(array('headers', 'subject', 'body'));
                $debug = strip_tags($debug);
                $debug = preg_replace('/\s+/', ' ', $debug);
                return trim(substr($debug, 0, 900));
            }
        } catch (\Throwable $debugError) {
            return 'Email service returned false and debugger was unavailable.';
        }

        return 'Email service returned false.';
    }

    private function friendlyEmailError($debug)
    {
        $text = strtolower((string)$debug);
        if (strpos($text, 'authenticate') !== false || strpos($text, 'auth') !== false) {
            return 'SMTP authentication failed. Check SMTP username and app password, then resend the PO.';
        }
        if (strpos($text, 'connection refused') !== false || strpos($text, 'failed to connect') !== false || strpos($text, 'timed out') !== false) {
            return 'SMTP connection failed. Check SMTP host, port, encryption, and firewall, then resend the PO.';
        }
        if (strpos($text, 'mail()') !== false || strpos($text, 'sendmail') !== false) {
            return 'Server mail service is not configured. Use SMTP settings, then resend the PO.';
        }
        if (strpos($text, 'from') !== false && strpos($text, 'valid') !== false) {
            return 'Sender email is invalid. Set a valid email.fromEmail / MAIL_FROM_ADDRESS, then resend the PO.';
        }

        return 'Email service failed to send PO. Check SMTP configuration, then use Resend Email.';
    }

    private function filterErpTablePayload($table, array $payload)
    {
        try {
            $fields = $this->erpDb->getFieldNames($table);
            if (empty($fields)) {
                return $payload;
            }

            $allowed = array_flip($fields);
            return array_intersect_key($payload, $allowed);
        } catch (\Throwable $e) {
            return $payload;
        }
    }

    private function filterTablePayload($table, array $payload)
    {
        try {
            $fields = $this->db->getFieldNames($table);
            if (empty($fields)) {
                return $payload;
            }

            $allowed = array_flip($fields);
            return array_intersect_key($payload, $allowed);
        } catch (\Throwable $e) {
            return $payload;
        }
    }

    private function safeUpdate($table, array $where, array $payload)
    {
        $payload = $this->filterTablePayload($table, $payload);
        if (empty($payload)) {
            return true;
        }

        try {
            $builder = $this->db->table($table);
            foreach ($where as $column => $value) {
                $builder->where($column, $value);
            }
            $builder->update($payload);
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function cleanText($value)
    {
        return trim((string)$value);
    }

    private function number($value)
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        return (float)$value;
    }

    private function esc($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    private function formatMoney($value)
    {
        return '₹' . number_format($this->number($value), 2);
    }

    private function formatQty($value)
    {
        $number = $this->number($value);
        return rtrim(rtrim(number_format($number, 3, '.', ''), '0'), '.');
    }

    public function requestAdvancePaymentToFinance($user, $poId, array $input = array())
    {
        $poId = (int) $poId;
        $brandId = $this->brandId($user);

        if ($poId <= 0) {
            return array('success' => false, 'message' => 'Invalid purchase order.');
        }

        $po = $this->poDetails($poId, $brandId);
        if (empty($po)) {
            return array('success' => false, 'message' => 'Purchase order not found.');
        }

        $amount = $this->number($input['amount'] ?? 0);
        if ($amount <= 0) {
            return array('success' => false, 'message' => 'Advance payment amount is required.');
        }

        $erpRequestId = (int) ($po['erp_request_id'] ?? 0);
        if ($erpRequestId <= 0) {
            $erpRequestId = (int) ($po['sourcing_erp_request_id'] ?? 0);
        }

        $payload = array(
            'request_type' => 'procurement_advance_payment_request',
            'request_title' => 'Advance payment for PO ' . (string) ($po['po_no'] ?? $poId),
            'request_no' => (string) ($po['request_no'] ?? ($po['po_no'] ?? '')),
            'tracking_request_no' => (string) ($po['request_no'] ?? ($po['po_no'] ?? '')),
            'po_id' => $poId,
            'po_no' => (string) ($po['po_no'] ?? ''),
            'vendor_id' => (int) ($po['vendor_id'] ?? 0),
            'vendor_name' => (string) ($po['vendor_name'] ?? ''),
            'amount' => $amount,
            'total_amount' => $amount,
            'currency_code' => 'INR',
            'payment_required' => true,
            'bank_required' => true,
            'advance_note' => trim((string) ($input['note'] ?? 'Advance/down payment requested against accepted purchase order.')),
            'amount_summary' => array(
                'amount' => $amount,
                'total_amount' => $amount,
                'currency' => 'INR',
            ),
            'accounting_instruction' => array(
                'payment_required' => true,
                'event_type' => 'procurement_advance_payment',
            ),
        );

        $encodedPayload = $this->jsonEncode($payload);

        try {
            $this->erpDb->table('erp_module_integration_requests')->insert($this->filterErpTablePayload('erp_module_integration_requests', array(
                'request_id' => $erpRequestId > 0 ? $erpRequestId : null,
                'brand_id' => $brandId,
                'branch_id' => isset($po['branch_id']) ? (int) $po['branch_id'] : $this->branchId($user),
                'source_module' => 'procurement',
                'target_module' => 'finance',
                'request_key' => 'procurement.advance_payment.requested',
                'reference_type' => $this->poTable,
                'reference_id' => $poId,
                'request_status' => 'pending',
                'payload_json' => $encodedPayload,
                'request_json' => $encodedPayload,
                'created_by_user_id' => $this->userId($user),
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            )));

            return array(
                'success' => true,
                'message' => 'Advance payment request sent to Finance.',
                'data' => array(
                    'po_id' => $poId,
                    'po_no' => (string) ($po['po_no'] ?? ''),
                    'amount' => $amount,
                    'erp_request_id' => $erpRequestId,
                ),
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Unable to send advance payment request: ' . $e->getMessage());
        }
    }

    public function publicPoContext($token)
    {
        $token = trim((string) $token);
        if ($token === '') {
            return array('success' => false, 'message' => 'Invalid PO link.');
        }

        $row = $this->db->table($this->poTable)
            ->where('vendor_accept_token', $token)
            ->get(1)
            ->getRowArray();

        if (empty($row)) {
            return array('success' => false, 'message' => 'Purchase order link is invalid or expired.');
        }

        $po = $this->poDetails((int) $row['id']);
        if (empty($po)) {
            return array('success' => false, 'message' => 'Purchase order is no longer available.');
        }

        $invoiceModel = new ProcurementInvoiceModel();
        $existingInvoice = $invoiceModel->latestInvoiceForPo((int) $po['id'], (int) $po['brand_id']);

        $hasInventory = false;
        $hasFinance = false;
        try {
            $caps = (new ProcurementDashboardModel())->moduleCaps(array(
                'brand_id' => (int) ($po['brand_id'] ?? 0),
            ));
            $hasInventory = !empty($caps['has_inventory']);
            $hasFinance = !empty($caps['has_finance']);
        } catch (\Throwable $e) {
        }

        $routeNote = 'After submission, the invoice is tagged to this PO';
        if ($hasFinance && $hasInventory) {
            $routeNote .= ' and routed to Finance and Inventory.';
        } elseif ($hasFinance) {
            $routeNote .= ' and routed to Finance.';
        } elseif ($hasInventory) {
            $routeNote .= ' and Inventory is notified.';
        } else {
            $routeNote .= '.';
        }

        return array(
            'success' => true,
            'message' => 'OK',
            'token' => $token,
            'po' => $po,
            'existing_invoice' => $existingInvoice,
            'invoice_type' => $invoiceModel->suggestInvoiceTypeForPoAccept($po),
            'vendor_accept_status' => strtolower(trim((string) ($po['vendor_accept_status'] ?? 'pending'))),
            'has_inventory' => $hasInventory,
            'has_finance' => $hasFinance,
            'invoice_route_note' => $routeNote,
        );
    }

    public function submitVendorPoPortal($token, array $post, $file = null)
    {
        $context = $this->publicPoContext($token);
        if (empty($context['success'])) {
            return $context;
        }

        $decision = strtolower(trim((string) ($post['decision'] ?? 'accept')));
        if ($decision === 'reject') {
            $finance = new ProcurementFinanceModel();
            return $finance->vendorPoDecision($token, 'reject');
        }

        $po = $context['po'];
        $acceptStatus = strtolower(trim((string) ($po['vendor_accept_status'] ?? 'pending')));
        if ($acceptStatus === 'rejected') {
            return array('success' => false, 'message' => 'This purchase order was rejected and cannot be accepted.');
        }

        if (!empty($context['existing_invoice'])) {
            $existing = $context['existing_invoice'];
            return array(
                'success' => true,
                'message' => 'Purchase order is already accepted and invoice ' . (string) ($existing['invoice_no'] ?? '') . ' is linked.',
                'data' => array(
                    'po_no' => (string) ($po['po_no'] ?? ''),
                    'invoice_id' => (int) ($existing['id'] ?? 0),
                    'invoice_no' => (string) ($existing['invoice_no'] ?? ''),
                ),
            );
        }

        $finance = new ProcurementFinanceModel();
        if ($acceptStatus === 'pending') {
            $acceptResult = $finance->vendorPoDecision($token, 'accept');
            if (empty($acceptResult['success'])) {
                return $acceptResult;
            }
            $po = $this->poDetails((int) $po['id']);
            if (empty($po)) {
                return array('success' => false, 'message' => 'Purchase order could not be loaded after acceptance.');
            }
        }

        // Capture vendor-confirmed delivery date into monitoring case (flag-gated inside service).
        try {
            $confirmed = trim((string) ($post['vendor_confirmed_delivery_date'] ?? ($post['confirmed_delivery_date'] ?? '')));
            $monitor = new \App\Services\procurement\ProcurementDeliveryMonitorService();
            $monitor->openCaseForPo((int) $po['id'], array(
                'vendor_confirmed_date' => $confirmed !== '' ? $confirmed : null,
            ));
        } catch (\Throwable $e) {
        }

        $invoiceModel = new ProcurementInvoiceModel();
        $result = $invoiceModel->submitAtPoAcceptPortal($po, $post, $file);
        if (!empty($result['success'])) {
            $result['data'] = array_merge(
                isset($result['data']) && is_array($result['data']) ? $result['data'] : array(),
                array('po_no' => (string) ($po['po_no'] ?? ''))
            );
        }

        return $result;
    }

    /**
     * Record a Goods Received Note in Procurement when Inventory module is not connected.
     * Brand 1 (Inventory connected) continues to receive via Inventory inbound — this path is skipped by UI.
     */
    public function recordLocalGrn($user, $poId, array $input = array())
    {
        try {
            $brandId = $this->brandId($user);
            $poId = (int) $poId;
            $po = $this->db->table($this->poTable)
                ->where('id', $poId)
                ->where('brand_id', $brandId)
                ->get(1)
                ->getRowArray();
            if (!$po) {
                return array('success' => false, 'message' => 'Purchase order not found.');
            }

            $inventoryPolicy = $this->integrationService()->inventoryDispatchPolicy($this->procurementContext($user));
            if (empty($inventoryPolicy['manual_only'])) {
                return array('success' => false, 'message' => 'Inventory module is connected. Receive goods in Inventory, not in Procurement.');
            }

            $this->ensureLocalGrnTable();
            $grnNo = trim((string) ($input['grn_no'] ?? ''));
            if ($grnNo === '') {
                $grnNo = 'PGRN-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            }
            $grnDate = trim((string) ($input['grn_date'] ?? '')) ?: date('Y-m-d');
            $receivedQty = (float) ($input['received_qty'] ?? 0);
            if ($receivedQty <= 0) {
                try {
                    $sum = $this->db->table($this->poItemTable)
                        ->selectSum('qty', 'total_qty')
                        ->where('po_id', $poId)
                        ->get()
                        ->getRowArray();
                    $receivedQty = (float) ($sum['total_qty'] ?? 0);
                } catch (\Throwable $e) {
                    $receivedQty = 0;
                }
            }
            $now = $this->nowValue();
            $this->db->table('proc_pm_goods_receipts')->insert(array(
                'brand_id' => $brandId,
                'po_id' => $poId,
                'po_no' => (string) ($po['po_no'] ?? ''),
                'grn_no' => $grnNo,
                'grn_date' => $grnDate,
                'received_qty' => $receivedQty,
                'remarks' => trim((string) ($input['remarks'] ?? '')),
                'status' => 'active',
                'created_by_user_id' => $this->userId($user),
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $grnId = (int) $this->db->insertID();

            try {
                $this->db->table($this->poTable)->where('id', $poId)->update(array(
                    'inventory_send_status' => 'not_required',
                    'updated_at' => $now,
                ));
            } catch (\Throwable $e) {
            }

            // Refresh delayed-delivery item quantities when workflow enabled.
            try {
                $monitor = new \App\Services\procurement\ProcurementDeliveryMonitorService();
                if ($monitor->isEnabled($brandId)) {
                    $case = $this->db->table('proc_pm_po_delivery_cases')
                        ->where('brand_id', $brandId)
                        ->where('po_id', $poId)
                        ->get(1)
                        ->getRowArray();
                    if (empty($case)) {
                        $monitor->openCaseForPo($poId, array());
                        $case = $this->db->table('proc_pm_po_delivery_cases')
                            ->where('brand_id', $brandId)
                            ->where('po_id', $poId)
                            ->get(1)
                            ->getRowArray();
                    }
                    if (!empty($case['id'])) {
                        $monitor->syncItemStatus($brandId, (int) $case['id'], $poId);
                        $monitor->reevaluateCase((int) $case['id']);
                    }
                }
            } catch (\Throwable $e) {
            }

            return array(
                'success' => true,
                'message' => 'Goods Received Note recorded in Procurement.',
                'data' => array(
                    'grn_id' => $grnId,
                    'grn_no' => $grnNo,
                    'po_id' => $poId,
                    'po_no' => (string) ($po['po_no'] ?? ''),
                ),
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    public function localGrnForPo($user, $poId)
    {
        $brandId = $this->brandId($user);
        $poId = (int) $poId;
        try {
            $this->ensureLocalGrnTable();
            $row = $this->db->table('proc_pm_goods_receipts')
                ->where('brand_id', $brandId)
                ->where('po_id', $poId)
                ->where('status', 'active')
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            return $row ?: array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function ensureLocalGrnTable()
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
}
