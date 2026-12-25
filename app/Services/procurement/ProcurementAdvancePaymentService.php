<?php

namespace App\Services\procurement;

use App\Models\Procurement\ProcurementPurchaseOrderModel;
use Config\Database;
use Config\Procurement_Database;

/**
 * Advance payment tracking with separate entities:
 * proforma, payment transaction, vendor receipt voucher, final tax invoice, adjustment.
 * Proforma is never treated as a payable final invoice.
 * Flag: wf_advance_payment_enabled.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementAdvancePaymentService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    /** @var ProcurementBrandCapabilityResolver */
    private $caps;

    public function __construct()
    {
        $this->db = Database::connect((new Procurement_Database())->procurement, false);
        $this->caps = new ProcurementBrandCapabilityResolver();
    }

    public function isEnabled($brandId)
    {
        return $this->caps->isWorkflowEnabled((int) $brandId, 'wf_advance_payment_enabled');
    }

    /**
     * Create or return existing advance header for a PO.
     */
    public function ensureForPo($user, $poId, array $input = array())
    {
        $poId = (int) $poId;
        $brandId = (int) ($user['brand_id'] ?? 0);
        if ($brandId <= 0 || $poId <= 0) {
            return array('success' => false, 'message' => 'Brand and PO required.');
        }
        if (!$this->isEnabled($brandId) && empty($input['force'])) {
            return array('success' => true, 'skipped' => true, 'message' => 'Advance payment workflow disabled.');
        }

        $existing = $this->db->table('proc_pm_advance_payments')
            ->where('brand_id', $brandId)
            ->where('po_id', $poId)
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        if (!empty($existing)) {
            return array('success' => true, 'data' => $existing, 'created' => false);
        }

        $po = $this->loadPo($brandId, $poId);
        if (empty($po)) {
            return array('success' => false, 'message' => 'Purchase order not found.');
        }

        $poTotal = (float) ($po['grand_total'] ?? ($po['total_amount'] ?? ($po['po_value'] ?? 0)));
        $amount = (float) ($input['amount'] ?? ($input['advance_amount'] ?? 0));
        $pct = isset($input['advance_percentage']) ? (float) $input['advance_percentage'] : null;
        if ($amount <= 0 && $pct !== null && $pct > 0 && $poTotal > 0) {
            $amount = round($poTotal * ($pct / 100), 2);
        }
        if ($amount <= 0 && $poTotal > 0) {
            $amount = round($poTotal * 0.3, 2); // default 30% when unspecified at ensure time
        }

        $now = date('Y-m-d H:i:s');
        $row = array(
            'brand_id' => $brandId,
            'po_id' => $poId,
            'vendor_id' => (int) ($po['vendor_id'] ?? 0) ?: null,
            'advance_required' => isset($input['advance_required']) ? ((int) $input['advance_required'] ? 1 : 0) : 1,
            'advance_percentage' => $pct,
            'advance_amount' => $amount,
            'status' => !empty($input['status']) ? (string) $input['status'] : 'requested',
            'request_date' => $now,
            'remarks' => trim((string) ($input['note'] ?? ($input['remarks'] ?? ''))),
            'created_by' => (int) ($user['id'] ?? 0) ?: null,
            'created_at' => $now,
            'updated_at' => $now,
        );
        if ((int) $row['advance_required'] === 0) {
            $row['status'] = 'not_required';
            $row['advance_amount'] = 0;
        }

        $this->db->table('proc_pm_advance_payments')->insert($row);
        $id = (int) $this->db->insertID();
        $created = $this->db->table('proc_pm_advance_payments')->where('id', $id)->get(1)->getRowArray();
        return array('success' => true, 'data' => $created, 'created' => true);
    }

    /**
     * Primary entry: request advance (flag ON path). Wraps Finance send when connected.
     */
    public function requestAdvance($user, $poId, array $input = array())
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        $poId = (int) $poId;
        if (!$this->isEnabled($brandId)) {
            // Legacy path when workflow disabled.
            return (new ProcurementPurchaseOrderModel())->requestAdvancePaymentToFinance($user, $poId, $input);
        }

        $amount = (float) ($input['amount'] ?? ($input['advance_amount'] ?? 0));
        if ($amount <= 0) {
            return array('success' => false, 'message' => 'Advance payment amount is required.');
        }

        $ensured = $this->ensureForPo($user, $poId, array_merge($input, array('amount' => $amount, 'status' => 'requested')));
        if (empty($ensured['success'])) {
            return $ensured;
        }
        $adv = $ensured['data'];
        $advId = (int) ($adv['id'] ?? 0);

        $now = date('Y-m-d H:i:s');
        $this->db->table('proc_pm_advance_payments')->where('id', $advId)->update(array(
            'advance_amount' => $amount,
            'advance_percentage' => isset($input['advance_percentage']) ? (float) $input['advance_percentage'] : ($adv['advance_percentage'] ?? null),
            'status' => 'requested',
            'request_date' => $now,
            'remarks' => trim((string) ($input['note'] ?? ($input['remarks'] ?? ($adv['remarks'] ?? '')))),
            'updated_by' => (int) ($user['id'] ?? 0) ?: null,
            'updated_at' => $now,
        ));

        return $this->submitForPayment($user, $advId, $input);
    }

    /**
     * Attach proforma (never creates a final payable invoice).
     */
    public function attachProforma($user, $advanceId, array $input = array())
    {
        return $this->withAdvance($user, $advanceId, function ($adv, $brandId) use ($input, $user) {
            $no = trim((string) ($input['proforma_invoice_no'] ?? ($input['proforma_no'] ?? '')));
            if ($no === '') {
                return array('success' => false, 'message' => 'Proforma invoice number is required.');
            }
            $date = trim((string) ($input['proforma_invoice_date'] ?? ($input['proforma_date'] ?? date('Y-m-d'))));
            $docId = !empty($input['proforma_document_id']) ? (int) $input['proforma_document_id'] : null;
            $now = date('Y-m-d H:i:s');
            $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                'proforma_invoice_no' => $no,
                'proforma_invoice_date' => $date !== '' ? $date : null,
                'proforma_document_id' => $docId,
                'status' => 'proforma_received',
                'updated_by' => (int) ($user['id'] ?? 0) ?: null,
                'updated_at' => $now,
            ));
            return array(
                'success' => true,
                'message' => 'Proforma recorded (not a payable final invoice).',
                'data' => array('status' => 'proforma_received', 'proforma_invoice_no' => $no),
            );
        });
    }

    public function markUnderReview($user, $advanceId, array $input = array())
    {
        return $this->withAdvance($user, $advanceId, function ($adv, $brandId) use ($input, $user) {
            $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                'status' => 'under_procurement_review',
                'remarks' => trim((string) ($input['remarks'] ?? ($adv['remarks'] ?? ''))),
                'updated_by' => (int) ($user['id'] ?? 0) ?: null,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            return array('success' => true, 'message' => 'Advance under Procurement review.', 'data' => array('status' => 'under_procurement_review'));
        });
    }

    /**
     * Send to Finance when connected; otherwise mark advance_approved (proc-only).
     */
    public function submitForPayment($user, $advanceId, array $input = array())
    {
        return $this->withAdvance($user, $advanceId, function ($adv, $brandId) use ($input, $user) {
            $amount = (float) ($input['amount'] ?? ($adv['advance_amount'] ?? 0));
            if ($amount <= 0) {
                return array('success' => false, 'message' => 'Advance amount is required.');
            }

            $caps = $this->caps->forBrand($brandId, (int) ($user['branch_id'] ?? 0));
            $now = date('Y-m-d H:i:s');

            if (!empty($caps['has_finance'])) {
                $legacy = (new ProcurementPurchaseOrderModel())->requestAdvancePaymentToFinance($user, (int) $adv['po_id'], array_merge($input, array(
                    'amount' => $amount,
                    'note' => trim((string) ($input['note'] ?? ($input['remarks'] ?? ($adv['remarks'] ?? 'Advance payment')))),
                )));
                if (empty($legacy['success'])) {
                    return $legacy;
                }
                $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                    'advance_amount' => $amount,
                    'status' => 'sent_to_finance',
                    'approval_status' => 'pending_finance',
                    'updated_by' => (int) ($user['id'] ?? 0) ?: null,
                    'updated_at' => $now,
                ));
                return array(
                    'success' => true,
                    'message' => 'Advance sent to Finance.',
                    'data' => array('status' => 'sent_to_finance', 'advance_payment_id' => (int) $adv['id'], 'finance' => $legacy['data'] ?? array()),
                );
            }

            // Proc-only: approve and wait for local payment recording (no duplicate Finance invoice).
            $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                'advance_amount' => $amount,
                'status' => 'advance_approved',
                'approval_status' => 'approved_local',
                'approved_by' => (int) ($user['id'] ?? 0) ?: null,
                'approved_at' => $now,
                'updated_by' => (int) ($user['id'] ?? 0) ?: null,
                'updated_at' => $now,
            ));
            return array(
                'success' => true,
                'message' => 'Advance approved in Procurement (Finance not connected). Record payment when paid.',
                'data' => array('status' => 'advance_approved', 'advance_payment_id' => (int) $adv['id']),
            );
        });
    }

    /**
     * Record money movement (separate transaction entity).
     */
    public function recordPayment($user, $advanceId, array $input = array())
    {
        return $this->withAdvance($user, $advanceId, function ($adv, $brandId) use ($input, $user) {
            $payAmt = (float) ($input['payment_amount'] ?? ($input['amount'] ?? 0));
            if ($payAmt <= 0) {
                return array('success' => false, 'message' => 'Payment amount is required.');
            }
            $now = date('Y-m-d H:i:s');
            $this->db->table('proc_pm_advance_payment_transactions')->insert(array(
                'brand_id' => $brandId,
                'advance_payment_id' => (int) $adv['id'],
                'po_id' => (int) $adv['po_id'],
                'transaction_ref' => trim((string) ($input['transaction_ref'] ?? '')) ?: null,
                'bank_ref' => trim((string) ($input['bank_ref'] ?? '')) ?: null,
                'payment_date' => trim((string) ($input['payment_date'] ?? date('Y-m-d'))) ?: date('Y-m-d'),
                'payment_amount' => $payAmt,
                'payment_proof_document_id' => !empty($input['payment_proof_document_id']) ? (int) $input['payment_proof_document_id'] : null,
                'processed_by_module' => (string) ($input['processed_by_module'] ?? 'procurement'),
                'created_by' => (int) ($user['id'] ?? 0) ?: null,
                'created_at' => $now,
            ));
            $txnId = (int) $this->db->insertID();

            $proofDoc = !empty($input['payment_proof_document_id']) ? (int) $input['payment_proof_document_id'] : ($adv['payment_proof_document_id'] ?? null);
            $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                'status' => 'advance_paid',
                'payment_proof_document_id' => $proofDoc,
                'updated_by' => (int) ($user['id'] ?? 0) ?: null,
                'updated_at' => $now,
            ));

            return array(
                'success' => true,
                'message' => 'Advance payment transaction recorded.',
                'data' => array('status' => 'advance_paid', 'transaction_id' => $txnId),
            );
        });
    }

    public function sendProofToVendor($user, $advanceId, array $input = array())
    {
        return $this->withAdvance($user, $advanceId, function ($adv, $brandId) use ($input, $user) {
            if (($adv['status'] ?? '') !== 'advance_paid' && empty($input['force'])) {
                // Allow from payment_processing too
                if (!in_array((string) ($adv['status'] ?? ''), array('advance_paid', 'payment_processing', 'proof_sent_to_vendor', 'vendor_ack_pending'), true)) {
                    return array('success' => false, 'message' => 'Advance must be paid before sending proof to vendor.');
                }
            }

            $mail = $this->notifyVendorProof($brandId, $adv, $user, !empty($input['force']) || !empty($input['resend']));
            if (empty($mail['success'])) {
                return array(
                    'success' => false,
                    'message' => (string) ($mail['message'] ?? 'Unable to send payment proof email to vendor.'),
                    'data' => array(
                        'status' => (string) ($adv['status'] ?? ''),
                        'mail' => $mail,
                    ),
                );
            }

            $now = date('Y-m-d H:i:s');
            $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                'status' => 'vendor_ack_pending',
                'proof_sent_to_vendor_at' => $now,
                'vendor_ack_status' => 'pending',
                'updated_by' => (int) ($user['id'] ?? 0) ?: null,
                'updated_at' => $now,
            ));

            return array(
                'success' => true,
                'message' => (string) ($mail['message'] ?? 'Payment proof sent; awaiting vendor acknowledgement.'),
                'data' => array(
                    'status' => 'vendor_ack_pending',
                    'mail' => $mail,
                ),
            );
        });
    }

    /**
     * Vendor acknowledges with optional receipt voucher (separate from final tax invoice).
     * Then requests a NEW final tax invoice upload form from the vendor.
     */
    public function vendorAcknowledge($user, $advanceId, array $input = array())
    {
        return $this->withAdvance($user, $advanceId, function ($adv, $brandId) use ($input, $user) {
            $voucherNo = trim((string) ($input['receipt_voucher_no'] ?? ($input['voucher_no'] ?? '')));
            $now = date('Y-m-d H:i:s');
            $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                'status' => 'final_invoice_pending',
                'vendor_ack_status' => 'acknowledged',
                'vendor_ack_at' => $now,
                'receipt_voucher_no' => $voucherNo !== '' ? $voucherNo : ($adv['receipt_voucher_no'] ?? null),
                'receipt_voucher_date' => trim((string) ($input['receipt_voucher_date'] ?? date('Y-m-d'))) ?: null,
                'receipt_voucher_document_id' => !empty($input['receipt_voucher_document_id']) ? (int) $input['receipt_voucher_document_id'] : ($adv['receipt_voucher_document_id'] ?? null),
                'updated_by' => (int) ($user['id'] ?? 0) ?: null,
                'updated_at' => $now,
            ));

            $finalReq = $this->requestFinalTaxInvoiceFromVendor($user, $adv, !empty($input['skip_final_request']));
            $message = 'Vendor acknowledged advance.';
            if (!empty($finalReq['success'])) {
                $message .= ' Final tax invoice upload link emailed to vendor.';
            } elseif (empty($input['skip_final_request'])) {
                $message .= ' Final invoice request pending: ' . (string) ($finalReq['message'] ?? 'send manually.');
            }

            return array(
                'success' => true,
                'message' => $message,
                'data' => array(
                    'status' => 'final_invoice_pending',
                    'receipt_voucher_no' => $voucherNo,
                    'final_invoice_request' => $finalReq,
                ),
            );
        });
    }

    /**
     * Email vendor a public form to upload a NEW final tax invoice (not the proforma).
     */
    public function requestFinalTaxInvoice($user, $advanceId, array $input = array())
    {
        return $this->withAdvance($user, $advanceId, function ($adv, $brandId) use ($user, $input) {
            $ack = strtolower(trim((string) ($adv['vendor_ack_status'] ?? '')));
            $status = strtolower(trim((string) ($adv['status'] ?? '')));
            $allowed = $ack === 'acknowledged'
                || in_array($status, array('vendor_acknowledged', 'final_invoice_pending', 'final_invoice_received', 'vendor_ack_pending', 'advance_paid'), true);
            if (!$allowed && empty($input['force'])) {
                return array('success' => false, 'message' => 'Acknowledge the advance receipt before requesting the final tax invoice.');
            }
            // Ensure lifecycle status is past paid when requesting final.
            if (in_array($status, array('advance_paid', 'vendor_ack_pending', 'vendor_acknowledged'), true)) {
                $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                    'status' => 'final_invoice_pending',
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
                $adv['status'] = 'final_invoice_pending';
            }
            $res = $this->requestFinalTaxInvoiceFromVendor($user, $adv, false);
            if (!empty($res['success'])) {
                $res['data'] = array_merge((array) ($res['data'] ?? array()), array('status' => 'final_invoice_pending'));
            }
            return $res;
        });
    }

    private function requestFinalTaxInvoiceFromVendor($user, array $adv, $skip = false)
    {
        if ($skip) {
            return array('success' => true, 'skipped' => true, 'message' => 'Final invoice request skipped.');
        }
        $poId = (int) ($adv['po_id'] ?? 0);
        $brandId = (int) ($adv['brand_id'] ?? ($user['brand_id'] ?? 0));
        if ($poId <= 0 || $brandId <= 0) {
            return array('success' => false, 'message' => 'PO context missing for final invoice request.');
        }
        try {
            $invoiceModel = new \App\Models\Procurement\ProcurementInvoiceModel();
            $reqUser = is_array($user) ? $user : array();
            if (empty($reqUser['brand_id'])) {
                $reqUser['brand_id'] = $brandId;
            }
            return $invoiceModel->requestInvoiceFromVendor($reqUser, $poId, 'final');
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * When vendor/portal uploads a final tax invoice for the PO, link it to the advance board.
     */
    public function linkFinalInvoiceFromVendorUpload($brandId, $poId, array $invoice, $user = array())
    {
        $brandId = (int) $brandId;
        $poId = (int) $poId;
        $invoiceId = (int) ($invoice['id'] ?? ($invoice['invoice_id'] ?? 0));
        $invoiceNo = trim((string) ($invoice['invoice_no'] ?? ''));
        $invoiceAmt = (float) ($invoice['total_amount'] ?? 0);
        if ($brandId <= 0 || $poId <= 0 || ($invoiceId <= 0 && $invoiceNo === '')) {
            return array('success' => false, 'message' => 'Invoice context required.');
        }

        $adv = $this->db->table('proc_pm_advance_payments')
            ->where('brand_id', $brandId)
            ->where('po_id', $poId)
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        if (empty($adv)) {
            return array('success' => false, 'message' => 'No advance payment found for this PO.');
        }

        $ack = strtolower(trim((string) ($adv['vendor_ack_status'] ?? '')));
        $status = strtolower(trim((string) ($adv['status'] ?? '')));
        $ackDone = $ack === 'acknowledged'
            || in_array($status, array('vendor_acknowledged', 'final_invoice_pending', 'final_invoice_received', 'balance_pending'), true);
        if (!$ackDone) {
            return array('success' => false, 'message' => 'Advance receipt not acknowledged yet; final invoice not linked to advance.');
        }

        $proformaNo = trim((string) ($adv['proforma_invoice_no'] ?? ''));
        if ($proformaNo !== '' && $invoiceNo !== '' && strcasecmp($proformaNo, $invoiceNo) === 0) {
            return array('success' => false, 'message' => 'Uploaded invoice matches the proforma number; final tax invoice must be a new document.');
        }

        $user = is_array($user) ? $user : array();
        if (empty($user['brand_id'])) {
            $user['brand_id'] = $brandId;
        }

        return $this->attachFinalInvoice($user, (int) $adv['id'], array(
            'final_invoice_id' => $invoiceId,
            'final_invoice_no' => $invoiceNo,
            'final_invoice_amount' => $invoiceAmt,
            'final_invoice_date' => (string) ($invoice['invoice_date'] ?? date('Y-m-d')),
        ));
    }

    /**
     * Link final tax invoice (separate entity — not the proforma).
     */
    public function attachFinalInvoice($user, $advanceId, array $input = array())
    {
        return $this->withAdvance($user, $advanceId, function ($adv, $brandId) use ($input, $user) {
            $invId = !empty($input['final_invoice_id']) ? (int) $input['final_invoice_id'] : 0;
            $invNo = trim((string) ($input['final_invoice_no'] ?? ''));
            $invAmt = (float) ($input['final_invoice_amount'] ?? 0);
            if ($invId <= 0 && $invNo === '') {
                return array('success' => false, 'message' => 'Final tax invoice id or number is required.');
            }
            // Guard: refuse to treat proforma number as final
            $proformaNo = trim((string) ($adv['proforma_invoice_no'] ?? ''));
            if ($proformaNo !== '' && $invNo !== '' && strcasecmp($proformaNo, $invNo) === 0) {
                return array('success' => false, 'message' => 'Proforma cannot be used as the final tax invoice.');
            }
            $now = date('Y-m-d H:i:s');
            $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                'final_invoice_id' => $invId > 0 ? $invId : null,
                'final_invoice_no' => $invNo !== '' ? $invNo : null,
                'final_invoice_date' => trim((string) ($input['final_invoice_date'] ?? date('Y-m-d'))) ?: null,
                'final_invoice_amount' => $invAmt > 0 ? $invAmt : null,
                'status' => 'final_invoice_received',
                'updated_by' => (int) ($user['id'] ?? 0) ?: null,
                'updated_at' => $now,
            ));

            $share = $this->shareFinalInvoiceWithFinanceAndInventory($user, $brandId, (int) ($adv['po_id'] ?? 0), $invId, $invNo);

            return array(
                'success' => true,
                'message' => 'Final tax invoice linked. Shared with Finance and Inventory for delivery. Next: Adjust advance.'
                    . (!empty($share['message']) ? (' ' . $share['message']) : ''),
                'data' => array(
                    'status' => 'final_invoice_received',
                    'share' => $share,
                ),
            );
        });
    }

    /**
     * Ensure final invoice is handed to Finance + Inventory (expected inbound / delivery).
     */
    private function shareFinalInvoiceWithFinanceAndInventory($user, $brandId, $poId, $invoiceId, $invoiceNo = '')
    {
        $brandId = (int) $brandId;
        $poId = (int) $poId;
        $invoiceId = (int) $invoiceId;
        $invoiceNo = trim((string) $invoiceNo);
        $out = array('success' => false, 'finance' => false, 'inventory' => false, 'message' => '');

        // Always heal expected inbound for delivery monitoring.
        if ($poId > 0 && $brandId > 0) {
            try {
                $vendorId = 0;
                $branchId = (int) ($user['branch_id'] ?? 0);
                $expectedDate = '';
                try {
                    $po = $this->db->table('proc_pm_purchase_orders')
                        ->select('id, vendor_id, branch_id, expected_delivery_date')
                        ->where('brand_id', $brandId)
                        ->where('id', $poId)
                        ->get(1)
                        ->getRowArray();
                    if (!empty($po)) {
                        $vendorId = (int) ($po['vendor_id'] ?? 0);
                        if (!empty($po['branch_id'])) {
                            $branchId = (int) $po['branch_id'];
                        }
                        $expectedDate = (string) ($po['expected_delivery_date'] ?? '');
                    }
                } catch (\Throwable $e) {
                }
                $logistics = new \App\Models\Inventory\InventoryLogisticsModel();
                $logistics->createExpectedInboundFromPurchaseOrder(array(
                    'po_id' => $poId,
                    'brand_id' => $brandId,
                    'branch_id' => $branchId,
                    'vendor_id' => $vendorId,
                    'expected_delivery_date' => $expectedDate,
                ));
                $out['inventory'] = true;
                $out['message'] = 'Inventory expected inbound ensured for delivery.';
            } catch (\Throwable $e) {
                $out['message'] = 'Inventory inbound note: ' . $e->getMessage();
            }
        }

        if ($invoiceId <= 0 && $invoiceNo !== '' && $this->db->tableExists('proc_pm_vendor_invoices')) {
            try {
                $found = $this->db->table('proc_pm_vendor_invoices')
                    ->where('brand_id', $brandId)
                    ->where('invoice_no', $invoiceNo)
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                if (!empty($found['id'])) {
                    $invoiceId = (int) $found['id'];
                }
            } catch (\Throwable $e) {
            }
        }

        if ($invoiceId > 0) {
            try {
                $invoiceModel = new \App\Models\Procurement\ProcurementInvoiceModel();
                $route = $invoiceModel->sendInvoiceToFinanceAndInventory($user, $invoiceId);
                $out['success'] = !empty($route['success']);
                $out['finance'] = empty($route['data']['finance_blocked']) && !empty($route['data']['integration_id']);
                $out['inventory'] = $out['inventory'] || ((int) ($route['data']['inventory_integration_id'] ?? 0) > 0);
                $out['message'] = (string) ($route['message'] ?? $out['message']);
                $out['route'] = $route;
            } catch (\Throwable $e) {
                $out['message'] = trim($out['message'] . ' Finance/Inventory share: ' . $e->getMessage());
            }
        }

        return $out;
    }

    public function adjustAgainstFinal($user, $advanceId, array $input = array())
    {
        return $this->withAdvance($user, $advanceId, function ($adv, $brandId) use ($input, $user) {
            $finalId = !empty($input['final_invoice_id']) ? (int) $input['final_invoice_id'] : (int) ($adv['final_invoice_id'] ?? 0);
            $finalNo = trim((string) ($input['final_invoice_no'] ?? ($adv['final_invoice_no'] ?? '')));
            if ($finalId <= 0 && $finalNo === '') {
                return array('success' => false, 'message' => 'Attach a final tax invoice before adjusting the advance.');
            }
            $adjusted = (float) ($input['adjusted_amount'] ?? ($adv['advance_amount'] ?? 0));
            if ($adjusted <= 0) {
                return array('success' => false, 'message' => 'Adjusted amount is required.');
            }
            $finalAmt = (float) ($input['final_invoice_amount'] ?? ($adv['final_invoice_amount'] ?? 0));
            $remaining = $finalAmt > 0 ? max(0, round($finalAmt - $adjusted, 2)) : 0;
            $now = date('Y-m-d H:i:s');

            $adjRow = array(
                'brand_id' => $brandId,
                'advance_payment_id' => (int) $adv['id'],
                'final_invoice_id' => $finalId > 0 ? $finalId : 0,
                'adjusted_amount' => $adjusted,
                'remarks' => trim((string) ($input['remarks'] ?? ($finalNo !== '' ? ('Against final invoice ' . $finalNo) : ''))),
                'created_by' => (int) ($user['id'] ?? 0) ?: null,
                'created_at' => $now,
            );
            $this->db->table('proc_pm_advance_adjustments')->insert($adjRow);

            $status = $remaining > 0 ? 'balance_pending' : 'financially_completed';
            $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                'advance_adjusted_amount' => $adjusted,
                'remaining_balance' => $remaining,
                'remaining_payment_status' => $remaining > 0 ? 'pending' : 'cleared',
                'status' => $status === 'financially_completed' ? 'advance_adjusted' : 'balance_pending',
                'updated_by' => (int) ($user['id'] ?? 0) ?: null,
                'updated_at' => $now,
            ));
            if ($remaining <= 0) {
                $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                    'status' => 'financially_completed',
                    'updated_at' => $now,
                ));
                $status = 'financially_completed';
            }

            $share = $this->shareFinalInvoiceWithFinanceAndInventory(
                $user,
                $brandId,
                (int) ($adv['po_id'] ?? 0),
                $finalId,
                $finalNo
            );

            $message = $remaining > 0
                ? 'Advance adjusted. Remaining balance: ' . number_format($remaining, 2) . '. Shared with Finance and Inventory for delivery / balance payment.'
                : 'Advance fully adjusted against final invoice. Shared with Finance and Inventory for delivery.';
            if (!empty($share['message'])) {
                $message .= ' ' . $share['message'];
            }

            return array(
                'success' => true,
                'message' => $message,
                'data' => array(
                    'status' => $status,
                    'advance_adjusted_amount' => $adjusted,
                    'remaining_balance' => $remaining,
                    'share' => $share,
                ),
            );
        });
    }

    public function rejectAdvance($user, $advanceId, array $input = array())
    {
        return $this->withAdvance($user, $advanceId, function ($adv, $brandId) use ($input, $user) {
            $remarks = trim((string) ($input['remarks'] ?? ''));
            if ($remarks === '') {
                return array('success' => false, 'message' => 'Rejection remarks are required.');
            }
            $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                'status' => 'advance_rejected',
                'approval_status' => 'rejected',
                'remarks' => $remarks,
                'updated_by' => (int) ($user['id'] ?? 0) ?: null,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            return array('success' => true, 'message' => 'Advance rejected.', 'data' => array('status' => 'advance_rejected'));
        });
    }

    public function getDetail($brandId, $advanceId)
    {
        $brandId = (int) $brandId;
        $advanceId = (int) $advanceId;
        $adv = $this->db->table('proc_pm_advance_payments')
            ->where('brand_id', $brandId)
            ->where('id', $advanceId)
            ->get(1)
            ->getRowArray();
        if (empty($adv)) {
            return array();
        }

        $poLabel = '';
        $vendorLabel = '';
        try {
            $po = $this->loadPo($brandId, (int) ($adv['po_id'] ?? 0));
            if (!empty($po)) {
                $poLabel = trim((string) ($po['po_no'] ?? ''));
                $adv['po_no'] = $poLabel;
                $adv['po_total_amount'] = (float) ($po['total_amount'] ?? 0);
            }
            $vendorId = (int) ($adv['vendor_id'] ?? 0);
            if ($vendorId > 0 && $this->db->tableExists('proc_vendors')) {
                $vendor = $this->db->table('proc_vendors')->where('id', $vendorId)->get(1)->getRowArray();
                if (!empty($vendor)) {
                    $vendorLabel = trim((string) ($vendor['vendor_name'] ?? ($vendor['legal_entity_name'] ?? '')));
                    $adv['vendor_name'] = $vendorLabel;
                }
            }
        } catch (\Throwable $e) {
        }

        if ($poLabel === '' && !empty($adv['po_id'])) {
            $poLabel = 'PO #' . (int) $adv['po_id'];
        }
        if ($vendorLabel === '' && !empty($adv['vendor_id'])) {
            $vendorLabel = 'Vendor #' . (int) $adv['vendor_id'];
        }

        $status = $this->effectiveLifecycleStatus($adv);
        if ($status !== (string) ($adv['status'] ?? '')) {
            $adv['status'] = $status;
        }
        $adv['po_label'] = $poLabel;
        $adv['vendor_label'] = $vendorLabel !== '' ? $vendorLabel : '—';
        $adv['status_label'] = $this->statusLabel($status);
        $adv['status_tone'] = $this->statusTone($status);
        $adv['next_step'] = $this->nextStepForStatus($status);
        $adv['receipt_url'] = site_url('procurement/advance/receipt/' . $advanceId);

        try {
        $adv['transactions'] = $this->db->table('proc_pm_advance_payment_transactions')
            ->where('advance_payment_id', $advanceId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        } catch (\Throwable $e) {
            $adv['transactions'] = array();
        }
        try {
        $adv['adjustments'] = $this->db->table('proc_pm_advance_adjustments')
            ->where('advance_payment_id', $advanceId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        } catch (\Throwable $e) {
            $adv['adjustments'] = array();
        }
        return $adv;
    }

    public function listForBrand($brandId, array $filters = array())
    {
        $brandId = (int) $brandId;
        try {
            $this->syncFromAdvanceInvoices($brandId);
        } catch (\Throwable $e) {
        }

        $q = $this->db->table('proc_pm_advance_payments ap')
            ->select('ap.*, po.po_no, po.total_amount AS po_grand_total, v.vendor_name, v.legal_entity_name')
            ->join('proc_pm_purchase_orders po', 'po.id = ap.po_id AND po.brand_id = ap.brand_id', 'left')
            ->join('proc_vendors v', 'v.id = ap.vendor_id', 'left')
            ->where('ap.brand_id', $brandId);
        if (!empty($filters['status'])) {
            $q->where('ap.status', (string) $filters['status']);
        }
        if (!empty($filters['po_id'])) {
            $q->where('ap.po_id', (int) $filters['po_id']);
        }
        try {
            $rows = $q->orderBy('ap.id', 'DESC')->get(200)->getResultArray();
        } catch (\Throwable $e) {
            $fallback = $this->db->table('proc_pm_advance_payments')->where('brand_id', $brandId);
            if (!empty($filters['status'])) {
                $fallback->where('status', (string) $filters['status']);
            }
            if (!empty($filters['po_id'])) {
                $fallback->where('po_id', (int) $filters['po_id']);
            }
            $rows = $fallback->orderBy('id', 'DESC')->get(200)->getResultArray();
        }
        foreach ($rows as &$row) {
            $poLabel = trim((string) ($row['po_no'] ?? ''));
            if ($poLabel === '' && !empty($row['po_id'])) {
                $poLabel = 'PO #' . (int) $row['po_id'];
            }
            $row['po_label'] = $poLabel;
            $vendorLabel = trim((string) ($row['vendor_name'] ?? ''));
            if ($vendorLabel === '') {
                $vendorLabel = trim((string) ($row['legal_entity_name'] ?? ''));
            }
            if ($vendorLabel === '' && !empty($row['vendor_id'])) {
                $vendorLabel = 'Vendor #' . (int) $row['vendor_id'];
            }
            $row['vendor_label'] = $vendorLabel !== '' ? $vendorLabel : '—';
            $status = $this->effectiveLifecycleStatus($row);
            if ($status !== (string) ($row['status'] ?? '')) {
                $row['status'] = $status;
            }
            $row['status_label'] = $this->statusLabel($status);
            $row['next_step'] = $this->nextStepForStatus($status);
            $row['status_tone'] = $this->statusTone($status);
        }
        unset($row);
        return $rows;
    }

    /**
     * Normalize display/lifecycle status when ack/final fields are ahead of stored status.
     */
    private function effectiveLifecycleStatus(array $adv)
    {
        $status = strtolower(trim((string) ($adv['status'] ?? '')));
        $ack = strtolower(trim((string) ($adv['vendor_ack_status'] ?? '')));
        $hasFinal = !empty($adv['final_invoice_id']) || trim((string) ($adv['final_invoice_no'] ?? '')) !== '';
        $rank = $this->statusRank($status);

        if ($hasFinal && $rank < $this->statusRank('final_invoice_received')) {
            return 'final_invoice_received';
        }
        if ($ack === 'acknowledged' && !$hasFinal && $rank < $this->statusRank('final_invoice_pending')) {
            return 'final_invoice_pending';
        }
        return $status !== '' ? $status : 'requested';
    }

    /**
     * Pull vendor advance invoices (+ Finance bank paid) into advance payment headers.
     */
    public function syncFromAdvanceInvoices($brandId)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0 || !$this->isEnabled($brandId)) {
            return array('success' => false, 'synced' => 0);
        }
        if (!$this->db->tableExists('proc_pm_vendor_invoices') || !$this->db->tableExists('proc_pm_advance_payments')) {
            return array('success' => false, 'synced' => 0);
        }

        try {
            $invoices = $this->db->table('proc_pm_vendor_invoices')
                ->where('brand_id', $brandId)
                ->where('invoice_type', 'advance')
                ->where('status !=', 'deleted')
                ->orderBy('id', 'DESC')
                ->get(300)
                ->getResultArray();
        } catch (\Throwable $e) {
            return array('success' => false, 'synced' => 0, 'message' => $e->getMessage());
        }

        $synced = 0;
        foreach ($invoices as $inv) {
            $bank = $this->lookupFinanceBankForInvoice($brandId, (int) ($inv['id'] ?? 0));
            $payStatus = strtolower(trim((string) ($inv['finance_payment_status'] ?? '')));
            if (!empty($bank['status']) && strtolower((string) $bank['status']) === 'paid' && $payStatus !== 'paid') {
                try {
                    $this->db->table('proc_pm_vendor_invoices')->where('id', (int) $inv['id'])->update(array(
                        'finance_payment_status' => 'paid',
                        'finance_paid_at' => !empty($bank['paid_at']) ? $bank['paid_at'] : date('Y-m-d H:i:s'),
                        'paid_amount' => isset($bank['amount']) ? (float) $bank['amount'] : (float) ($inv['advance_amount'] ?? $inv['total_amount'] ?? 0),
                        'payment_reference_no' => !empty($bank['bank_reference_no']) ? $bank['bank_reference_no'] : ($inv['payment_reference_no'] ?? null),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
                } catch (\Throwable $e) {
                }
                $inv['finance_payment_status'] = 'paid';
                $payStatus = 'paid';
            }
            if ($this->mirrorAdvanceInvoice($brandId, $inv, $payStatus, $bank)) {
                $synced++;
            }
        }

        return array('success' => true, 'synced' => $synced);
    }

    /**
     * Create/update advance header from a vendor advance invoice row.
     */
    public function mirrorAdvanceInvoice($brandId, array $invoice, $paymentStatus = '', array $bank = array())
    {
        $brandId = (int) $brandId;
        $poId = (int) ($invoice['po_id'] ?? 0);
        $invoiceId = (int) ($invoice['id'] ?? 0);
        if ($brandId <= 0 || $poId <= 0) {
            return false;
        }

        $paymentStatus = strtolower(trim((string) ($paymentStatus !== '' ? $paymentStatus : ($invoice['finance_payment_status'] ?? ''))));
        if (!empty($bank['status']) && strtolower((string) $bank['status']) === 'paid') {
            $paymentStatus = 'paid';
        }

        $amount = (float) ($invoice['advance_amount'] ?? 0);
        if ($amount <= 0 && !empty($bank['amount'])) {
            $amount = (float) $bank['amount'];
        }
        if ($amount <= 0) {
            $amount = (float) ($invoice['total_amount'] ?? 0);
        }

        $proformaNo = trim((string) ($invoice['invoice_no'] ?? ''));
        $mapped = $this->mapInvoicePaymentToAdvanceStatus($invoice, $paymentStatus);
        $now = date('Y-m-d H:i:s');

        $existing = $this->db->table('proc_pm_advance_payments')
            ->where('brand_id', $brandId)
            ->where('po_id', $poId)
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        $financeRequestId = null;
        if (!empty($bank['finance_request_id'])) {
            $financeRequestId = (int) $bank['finance_request_id'];
        }

        $payload = array(
            'vendor_id' => (int) ($invoice['vendor_id'] ?? 0) ?: null,
            'advance_required' => 1,
            'advance_amount' => $amount > 0 ? $amount : null,
            'proforma_invoice_no' => $proformaNo !== '' ? $proformaNo : null,
            'proforma_invoice_date' => !empty($invoice['invoice_date']) ? $invoice['invoice_date'] : null,
            'updated_at' => $now,
        );
        if ($financeRequestId) {
            $payload['finance_request_id'] = $financeRequestId;
        }

        if (empty($existing)) {
            $payload['brand_id'] = $brandId;
            $payload['po_id'] = $poId;
            $payload['status'] = $mapped;
            $payload['request_date'] = !empty($invoice['created_at']) ? $invoice['created_at'] : $now;
            $payload['remarks'] = 'Synced from advance invoice #' . ($invoiceId > 0 ? $invoiceId : $proformaNo);
            $payload['created_at'] = $now;
            $this->db->table('proc_pm_advance_payments')->insert($payload);
            return true;
        }

        $update = $payload;
        $current = (string) ($existing['status'] ?? '');
        $currentRank = $this->statusRank($current);
        $ackDone = strtolower(trim((string) ($existing['vendor_ack_status'] ?? ''))) === 'acknowledged'
            || $currentRank >= $this->statusRank('vendor_acknowledged');
        $hasFinal = !empty($existing['final_invoice_id']) || trim((string) ($existing['final_invoice_no'] ?? '')) !== '';

        // Never regress post-payment lifecycle (ack → final invoice → adjust) back to advance_paid.
        if (!$ackDone && $this->statusRank($mapped) >= $currentRank) {
            $update['status'] = $mapped;
        }
        if (!$ackDone && ($mapped === 'advance_paid' || $paymentStatus === 'paid')) {
            $update['status'] = 'advance_paid';
            $update['approval_status'] = 'paid_by_finance';
        } elseif ($paymentStatus === 'paid') {
            $update['approval_status'] = 'paid_by_finance';
            // Keep lifecycle status; only refresh payment metadata.
            unset($update['status']);
        }
        // Repair: ack recorded but sync left status stuck on Paid.
        if ($ackDone && !$hasFinal && $currentRank < $this->statusRank('final_invoice_pending')) {
            $update['status'] = 'final_invoice_pending';
        } elseif ($ackDone && $hasFinal && $currentRank < $this->statusRank('final_invoice_received')) {
            $update['status'] = 'final_invoice_received';
        }
        if ($proformaNo !== '' && empty($existing['proforma_invoice_no'])) {
            $update['proforma_invoice_no'] = $proformaNo;
        }
        if ($amount > 0 && (float) ($existing['advance_amount'] ?? 0) <= 0) {
            $update['advance_amount'] = $amount;
        }
        // Prefer paid bank amount when Finance paid a partial advance (before ack only).
        if (!$ackDone && $paymentStatus === 'paid' && !empty($bank['amount']) && (float) $bank['amount'] > 0) {
            $update['advance_amount'] = (float) $bank['amount'];
        }

        $this->db->table('proc_pm_advance_payments')->where('id', (int) $existing['id'])->update($update);
        return true;
    }

    private function mapInvoicePaymentToAdvanceStatus(array $invoice, $paymentStatus)
    {
        $paymentStatus = strtolower(trim((string) $paymentStatus));
        $send = strtolower(trim((string) ($invoice['finance_send_status'] ?? '')));
        $verify = strtolower(trim((string) ($invoice['verification_status'] ?? '')));

        if (in_array($paymentStatus, array('paid'), true)) {
            return 'advance_paid';
        }
        if (in_array($paymentStatus, array('sent_to_bank', 'approved_awaiting_bank'), true)) {
            return 'payment_processing';
        }
        if ($send === 'sent' || in_array($paymentStatus, array('pending_finance', 'pending'), true)) {
            return 'sent_to_finance';
        }
        if ($verify === 'verified' || trim((string) ($invoice['invoice_no'] ?? '')) !== '') {
            return 'proforma_received';
        }
        return 'requested';
    }

    private function statusRank($status)
    {
        $order = array(
            'not_required' => 0,
            'requested' => 1,
            'proforma_received' => 2,
            'under_procurement_review' => 3,
            'sent_to_finance' => 4,
            'advance_approved' => 5,
            'payment_processing' => 6,
            'advance_paid' => 7,
            'vendor_ack_pending' => 8,
            'vendor_acknowledged' => 9,
            'final_invoice_pending' => 10,
            'final_invoice_received' => 11,
            'balance_pending' => 12,
            'advance_adjusted' => 13,
            'financially_completed' => 14,
            'adjusted' => 14,
            'closed' => 15,
            'rejected' => 16,
        );
        $key = strtolower(trim((string) $status));
        return isset($order[$key]) ? $order[$key] : 1;
    }

    private function statusLabel($status)
    {
        $map = array(
            'requested' => 'Requested',
            'proforma_received' => 'Proforma received',
            'under_procurement_review' => 'Under review',
            'sent_to_finance' => 'With Finance',
            'advance_approved' => 'Approved',
            'payment_processing' => 'Payment in progress',
            'advance_paid' => 'Paid',
            'vendor_ack_pending' => 'Awaiting vendor ack',
            'vendor_acknowledged' => 'Vendor acknowledged',
            'final_invoice_pending' => 'Awaiting final invoice',
            'final_invoice_received' => 'Final invoice received',
            'adjusted' => 'Adjusted',
            'closed' => 'Closed',
            'rejected' => 'Rejected',
            'not_required' => 'Not required',
        );
        $key = strtolower(trim((string) $status));
        return isset($map[$key]) ? $map[$key] : ucwords(str_replace('_', ' ', $key !== '' ? $key : 'unknown'));
    }

    private function statusTone($status)
    {
        $key = strtolower(trim((string) $status));
        if (in_array($key, array('advance_paid', 'vendor_acknowledged', 'adjusted', 'closed', 'final_invoice_received'), true)) {
            return 'green';
        }
        if (in_array($key, array('sent_to_finance', 'payment_processing', 'vendor_ack_pending', 'final_invoice_pending', 'under_procurement_review', 'proforma_received', 'requested', 'advance_approved'), true)) {
            return 'amber';
        }
        if (in_array($key, array('rejected'), true)) {
            return 'red';
        }
        return 'neutral';
    }

    private function nextStepForStatus($status)
    {
        $key = strtolower(trim((string) $status));
        $map = array(
            'requested' => 'Attach vendor proforma, then send to Finance.',
            'proforma_received' => 'Review proforma → Send / refresh Finance payment.',
            'under_procurement_review' => 'Approve and submit to Finance for payment.',
            'sent_to_finance' => 'Finance pays in Banking & Cash. Refresh here after paid.',
            'advance_approved' => 'Record the bank payment (UTR) here.',
            'payment_processing' => 'Wait for bank paid status, then refresh.',
            'advance_paid' => 'Email receipt to vendor — they click Acknowledge to auto-update status.',
            'vendor_ack_pending' => 'Waiting for vendor to click Acknowledge in the email (or record ack manually).',
            'vendor_acknowledged' => 'Request final tax invoice from vendor (upload form), then adjust advance.',
            'final_invoice_pending' => 'Waiting for vendor final tax invoice → shared with Finance + Inventory (delivery) → then Adjust advance.',
            'final_invoice_received' => 'Adjust advance against final invoice. Finance pays balance; Inventory tracks delivery / GRN.',
            'balance_pending' => 'Finance to pay remaining balance. Inventory continues delivery receiving.',
            'financially_completed' => 'Done.',
            'adjusted' => 'Done — advance settled.',
            'closed' => 'Done.',
            'rejected' => 'Resolve rejection or request a new advance.',
        );
        return isset($map[$key]) ? $map[$key] : 'Open the row to continue.';
    }

    private function lookupFinanceBankForInvoice($brandId, $invoiceId)
    {
        $brandId = (int) $brandId;
        $invoiceId = (int) $invoiceId;
        if ($invoiceId <= 0) {
            return array();
        }
        try {
            return \App\Services\finance\ProcurementFinancePaymentSyncNative::lookupBankPaymentForInvoice($brandId, $invoiceId) ?: array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function withAdvance($user, $advanceId, $callback)
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        $advanceId = (int) $advanceId;
        if ($brandId <= 0 || $advanceId <= 0) {
            return array('success' => false, 'message' => 'Brand and advance id required.');
        }
        if (!$this->isEnabled($brandId)) {
            return array('success' => false, 'message' => 'Advance payment workflow is disabled for this brand.');
        }
        $adv = $this->db->table('proc_pm_advance_payments')
            ->where('id', $advanceId)
            ->where('brand_id', $brandId)
            ->get(1)
            ->getRowArray();
        if (empty($adv)) {
            return array('success' => false, 'message' => 'Advance payment record not found.');
        }
        return $callback($adv, $brandId);
    }

    private function loadPo($brandId, $poId)
    {
        try {
            return $this->db->table('proc_pm_purchase_orders')
                ->where('brand_id', (int) $brandId)
                ->where('id', (int) $poId)
                ->get(1)
                ->getRowArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * Send advance payment proof email to the vendor (real SMTP send).
     *
     * @return array{success:bool,message:string,to?:string}
     */
    private function notifyVendorProof($brandId, array $adv, $user = array(), $forceResend = false)
    {
        $brandId = (int) $brandId;
        $advanceId = (int) ($adv['id'] ?? 0);
        $idempotencyKey = 'advance_proof:' . $brandId . ':' . $advanceId;

        try {
            if (!$forceResend && $this->db->tableExists('proc_pm_notification_dedupe')) {
            $exists = $this->db->table('proc_pm_notification_dedupe')
                ->where('idempotency_key', $idempotencyKey)
                ->get(1)
                ->getRowArray();
                // Only block if a previous attempt was marked sent (no last_error).
                if (!empty($exists) && empty($exists['last_error'])) {
                    return array(
                        'success' => true,
                        'message' => 'Payment proof email was already sent earlier. Use resend if the vendor still needs it.',
                        'already_sent' => true,
                        'to' => '',
                    );
                }
            }
        } catch (\Throwable $e) {
        }

        $po = $this->loadPo($brandId, (int) ($adv['po_id'] ?? 0));
        $poNo = trim((string) ($po['po_no'] ?? ('PO #' . (int) ($adv['po_id'] ?? 0))));
        $vendor = array();
        $vendorId = (int) ($adv['vendor_id'] ?? ($po['vendor_id'] ?? 0));
        if ($vendorId > 0) {
            try {
                $vendor = $this->db->table('proc_vendors')->where('id', $vendorId)->get(1)->getRowArray() ?: array();
            } catch (\Throwable $e) {
                $vendor = array();
            }
        }

        $vendorName = trim((string) ($vendor['vendor_name'] ?? ($vendor['legal_entity_name'] ?? ($po['vendor_name'] ?? 'Vendor'))));
        $vendorEmail = \App\Services\procurement\ProcurementVendorContactService::resolveEmail(array_merge($vendor, array(
            'vendor_email' => (string) ($vendor['email'] ?? ''),
        )));
        if ($vendorEmail === '') {
            return array('success' => false, 'message' => 'Vendor email is missing. Update the vendor contact email, then send proof again.');
        }

        $txn = array();
        try {
            $txn = $this->db->table('proc_pm_advance_payment_transactions')
                ->where('advance_payment_id', $advanceId)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray() ?: array();
        } catch (\Throwable $e) {
        }

        $amount = (float) ($txn['payment_amount'] ?? ($adv['advance_amount'] ?? 0));
        $paymentDate = trim((string) ($txn['payment_date'] ?? date('Y-m-d')));
        $bankRef = trim((string) ($txn['bank_ref'] ?? ($txn['transaction_ref'] ?? '')));
        $financeRef = trim((string) ($adv['finance_request_id'] ?? ''));

        // Enrich from Finance bank payment when linked.
        if ($bankRef === '' && $financeRef !== '') {
            try {
                $fin = \Config\Finance_Database::connect();
                if ($fin && @$fin->ping()) {
                    $frId = (int) $financeRef;
                    $stmt = $fin->prepare('SELECT payment_request_no, bank_reference_no, utr_no, voucher_no, paid_at, amount, status
                        FROM finance_bank_payment_requests
                        WHERE finance_request_id = ?
                        ORDER BY id DESC LIMIT 1');
                    if ($stmt) {
                        $stmt->bind_param('i', $frId);
                        $stmt->execute();
                        $bp = $stmt->get_result()->fetch_assoc() ?: array();
                        $stmt->close();
                        if (!empty($bp)) {
                            if ($bankRef === '') {
                                $bankRef = trim((string) ($bp['utr_no'] ?? ($bp['bank_reference_no'] ?? ($bp['payment_request_no'] ?? ''))));
                            }
                            if ($amount <= 0 && !empty($bp['amount'])) {
                                $amount = (float) $bp['amount'];
                            }
                            if (!empty($bp['paid_at'])) {
                                $paymentDate = substr((string) $bp['paid_at'], 0, 10);
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        try {
            $settings = new \App\Models\Procurement\ProcurementSettingsModel();
            $preflight = $settings->mailPreflight($brandId);
            if (empty($preflight['success'])) {
                return array('success' => false, 'message' => (string) ($preflight['message'] ?? 'SMTP configuration incomplete. Check Procurement Settings â†’ Email & SMTP.'));
            }

            $routing = \App\Services\procurement\ProcurementVendorContactService::resolveOutboundRecipients($vendorEmail);
            $toEmail = trim((string) ($routing['to'] ?? $vendorEmail));
            if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                return array('success' => false, 'message' => 'Vendor email missing or invalid.');
            }

            $identity = $settings->resolvedMailIdentity($brandId);
            $companyName = trim((string) ($identity['from_name'] ?? ($identity['company_name'] ?? 'Procurement')));
            if ($companyName === '') {
                $companyName = 'Procurement';
            }

            $email = \Config\Services::email(null, false);
            $email->initialize($settings->mailTransportConfig($brandId));
            $email->clear(true);
            $email->setFrom($identity['from_email'], $identity['from_name']);
            if (!empty($identity['reply_to_email'])) {
                $email->setReplyTo($identity['reply_to_email'], $identity['reply_to_name'] ?? $identity['from_name']);
            }
            $email->setTo($toEmail);
            if (!empty($routing['cc']) && is_array($routing['cc'])) {
                $email->setCC($routing['cc']);
            }

            $subject = 'Advance payment receipt â€” ' . $poNo;
            $proforma = trim((string) ($adv['proforma_invoice_no'] ?? ''));
            $rawRemarks = trim((string) ($adv['remarks'] ?? ''));
            if ($rawRemarks !== '' && preg_match('/^synced from|fin-req-|backfill/i', $rawRemarks)) {
                $rawRemarks = '';
            }

            $receiptNo = 'APR-' . preg_replace('/[^A-Za-z0-9\-]+/', '', $poNo) . '-' . $advanceId;
            $receiptData = array(
                'company_name' => $companyName,
                'receipt_no' => $receiptNo,
                'vendor_name' => $vendorName,
                'vendor_email' => $vendorEmail,
                'vendor_phone' => trim((string) ($vendor['phone'] ?? '')),
                'vendor_gstin' => trim((string) ($vendor['gstin'] ?? '')),
                'po_id' => (int) ($adv['po_id'] ?? 0),
                'po_no' => $poNo,
                'po_date' => trim((string) ($po['po_date'] ?? '')),
                'po_total' => (float) ($po['total_amount'] ?? 0),
                'amount' => $amount,
                'payment_date' => $paymentDate,
                'bank_ref' => $bankRef,
                'proforma_invoice_no' => $proforma,
                'finance_request_id' => $financeRef,
                'remarks' => $rawRemarks,
                'advance_id' => $advanceId,
                'status' => 'Paid',
            );

            // Printable PO-theme receipt â†’ tag to vendor PO documents.
            $printableHtml = $this->buildAdvanceReceiptPrintableHtml($receiptData);
            $docId = 0;
            $attachAbs = '';
            $attachName = $receiptNo . '.html';
            try {
                $docModel = new \App\Models\Procurement\ProcurementReturnDocumentModel();
                $snapUser = is_array($user) ? $user : array('brand_id' => $brandId);
                if (empty($snapUser['brand_id'])) {
                    $snapUser['brand_id'] = $brandId;
                }
                $snap = $docModel->snapshotHtml($snapUser, array(
                    'document_type' => 'advance_payment_receipt',
                    'document_no' => $receiptNo,
                    'entity_type' => 'po',
                    'entity_id' => (int) ($adv['po_id'] ?? 0),
                    'vendor_id' => $vendorId,
                    'brand_id' => $brandId,
                ), $printableHtml, $attachName);
                if (!empty($snap['success'])) {
                    $docId = (int) ($snap['data']['document_id'] ?? 0);
                    $rel = (string) ($snap['data']['file_path'] ?? '');
                    if ($rel !== '') {
                        $base = defined('FCPATH')
                            ? rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
                            : rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                        $candidate = $base . str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, ltrim($rel, '/\\'));
                        // Refresh stored HTML so resends keep the latest receipt body.
                        if (is_file($candidate) || is_dir(dirname($candidate))) {
                            @file_put_contents($candidate, $printableHtml);
                        }
                        if (is_file($candidate)) {
                            $attachAbs = $candidate;
                        }
                    }
                    // Also tag receipt to the advance payment record.
                    if ($docId > 0) {
                        try {
                            $linkExists = $this->db->table('proc_pm_document_links')
                                ->where('document_id', $docId)
                                ->where('brand_id', $brandId)
                                ->where('entity_type', 'advance_payment')
                                ->where('entity_id', $advanceId)
                                ->get(1)
                                ->getRowArray();
                            if (empty($linkExists)) {
                                $this->db->table('proc_pm_document_links')->insert(array(
                                    'document_id' => $docId,
                                    'brand_id' => $brandId,
                                    'entity_type' => 'advance_payment',
                                    'entity_id' => $advanceId,
                                    'created_at' => date('Y-m-d H:i:s'),
                                ));
                            }
                        } catch (\Throwable $e) {
                        }
                        $this->db->table('proc_pm_advance_payments')->where('id', $advanceId)->update(array(
                            'payment_proof_document_id' => $docId,
                            'updated_at' => date('Y-m-d H:i:s'),
                        ));
                    }
                }
            } catch (\Throwable $e) {
            }

            // Always attach a fresh receipt HTML for this send (even if vault dedupe reused an older path).
            if ($attachAbs === '' || !is_file($attachAbs)) {
                try {
                    $tmpDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'procurement';
                    if (!is_dir($tmpDir)) {
                        @mkdir($tmpDir, 0775, true);
                    }
                    $tmpFile = $tmpDir . DIRECTORY_SEPARATOR . $attachName;
                    if (@file_put_contents($tmpFile, $printableHtml) !== false) {
                        $attachAbs = $tmpFile;
                    }
                } catch (\Throwable $e) {
                }
            }

            $receiptUrl = site_url('procurement/advance/receipt/' . $advanceId);
            $ackToken = $this->issueVendorAckToken($advanceId, $brandId);
            $ackUrl = $ackToken !== '' ? site_url('procurement/advance/vendor/ack/' . rawurlencode($ackToken)) : '';
            $body = $this->paymentProofEmailHtml(array_merge($receiptData, array(
                'receipt_url' => $receiptUrl,
                'ack_url' => $ackUrl,
                'routed_via_test' => !empty($routing['routed_via_test']),
                'vendor_email_original' => (string) ($routing['vendor_email_original'] ?? $vendorEmail),
            )));

            $email->setSubject($subject);
            $email->setMailType('html');
            $email->setMessage($body);

            if ($attachAbs !== '' && is_file($attachAbs)) {
                $email->attach($attachAbs, 'attachment', $attachName);
            } elseif ($docId <= 0) {
                // Fallback: attach any previously stored proof document.
                $legacyDocId = (int) ($adv['payment_proof_document_id'] ?? ($txn['payment_proof_document_id'] ?? 0));
                if ($legacyDocId > 0) {
                    try {
                        $doc = $this->db->table('proc_pm_documents')->where('id', $legacyDocId)->get(1)->getRowArray();
                        if (!empty($doc)) {
                            $rel = trim((string) ($doc['file_path'] ?? ''));
                            $base = defined('FCPATH')
                                ? rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
                                : rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                            $path = $base . str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, ltrim($rel, '/\\'));
                            if (is_file($path)) {
                                $email->attach($path, 'attachment', (string) ($doc['original_name'] ?? basename($path)));
                            }
                        }
                    } catch (\Throwable $e) {
                    }
                }
            }

            if (!$email->send(false)) {
                $debug = strip_tags((string) $email->printDebugger(array('headers', 'subject')));
                $debug = trim(preg_replace('/\s+/', ' ', $debug));
                $err = $debug !== '' ? substr($debug, 0, 700) : 'Email send failed.';
                $this->recordProofDedupe($brandId, $advanceId, $idempotencyKey, $err);
                return array('success' => false, 'message' => $err, 'to' => $toEmail);
            }

            $email->clear(true);
            $this->recordProofDedupe($brandId, $advanceId, $idempotencyKey, null);

            $message = 'Advance receipt emailed to ' . $toEmail . ' with Acknowledge button, tagged to PO ' . $poNo . '.';
            if (!empty($routing['routed_via_test'])) {
                $message = 'Advance receipt sent to test inbox ' . $toEmail
                    . ' (vendor CC: ' . ($routing['vendor_email_original'] ?? $vendorEmail) . ') with Acknowledge button, tagged to PO ' . $poNo . '.';
            }
            if (!empty($identity['identity_warning'])) {
                $message .= ' ' . $identity['identity_warning'];
            }

            return array(
                'success' => true,
                'message' => $message,
                'to' => $toEmail,
                'document_id' => $docId,
                'receipt_url' => $receiptUrl,
                'ack_url' => $ackUrl,
            );
        } catch (\Throwable $e) {
            $this->recordProofDedupe($brandId, $advanceId, $idempotencyKey, $e->getMessage());
            return array('success' => false, 'message' => 'Unable to send proof email: ' . $e->getMessage());
        }
    }

    private function recordProofDedupe($brandId, $advanceId, $idempotencyKey, $error)
    {
        if ($advanceId <= 0) {
                return;
            }
        try {
            if (!$this->db->tableExists('proc_pm_notification_dedupe')) {
                return;
            }
            $now = date('Y-m-d H:i:s');
            $existing = $this->db->table('proc_pm_notification_dedupe')
                ->where('idempotency_key', $idempotencyKey)
                ->get(1)
                ->getRowArray();
            $row = array(
                'brand_id' => (int) $brandId,
                'event_key' => 'advance_payment_proof',
                'entity_type' => 'advance_payment',
                'entity_id' => (int) $advanceId,
                'level_key' => 'proof_sent',
                'anchor_date' => date('Y-m-d'),
                'pending_qty' => null,
                'idempotency_key' => $idempotencyKey,
                'sent_at' => $error === null || $error === '' ? $now : null,
                'retry_count' => !empty($existing) ? ((int) ($existing['retry_count'] ?? 0) + 1) : 0,
                'last_error' => $error !== null && $error !== '' ? substr((string) $error, 0, 500) : null,
                'created_at' => !empty($existing['created_at']) ? $existing['created_at'] : $now,
            );
            if (!empty($existing)) {
                $this->db->table('proc_pm_notification_dedupe')->where('id', (int) $existing['id'])->update($row);
            } else {
                $this->db->table('proc_pm_notification_dedupe')->insert($row);
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * Build receipt payload + printable HTML for an advance (used by print route and email).
     */
    public function getReceiptDocument($brandId, $advanceId)
    {
        $brandId = (int) $brandId;
        $advanceId = (int) $advanceId;
        $adv = $this->db->table('proc_pm_advance_payments')
            ->where('brand_id', $brandId)
            ->where('id', $advanceId)
            ->get(1)
            ->getRowArray();
        if (empty($adv)) {
            return array('success' => false, 'message' => 'Advance payment not found.');
        }

        $po = $this->loadPo($brandId, (int) ($adv['po_id'] ?? 0));
        $vendor = array();
        $vendorId = (int) ($adv['vendor_id'] ?? 0);
        if ($vendorId > 0 && $this->db->tableExists('proc_vendors')) {
            $vendor = $this->db->table('proc_vendors')->where('id', $vendorId)->get(1)->getRowArray() ?: array();
        }

        $txn = array();
        try {
            $txn = $this->db->table('proc_pm_advance_payment_transactions')
                ->where('advance_payment_id', $advanceId)
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray() ?: array();
        } catch (\Throwable $e) {
        }

        $companyName = 'Procurement';
        try {
            $settings = new \App\Models\Procurement\ProcurementSettingsModel();
            $brandSettings = $settings->settings($brandId);
            $companyName = trim((string) ($brandSettings['company_name'] ?? ''));
            if ($companyName === '') {
                $companyName = 'Procurement';
            }
        } catch (\Throwable $e) {
        }

        $poNo = trim((string) ($po['po_no'] ?? ('PO-' . (int) ($adv['po_id'] ?? 0))));
        $vendorName = trim((string) ($vendor['legal_entity_name'] ?? ($vendor['vendor_name'] ?? 'Vendor')));
        $amount = (float) ($txn['payment_amount'] ?? ($adv['advance_amount'] ?? 0));
        $paymentDate = trim((string) ($txn['payment_date'] ?? ($adv['payment_date'] ?? date('Y-m-d'))));
        $bankRef = trim((string) ($txn['transaction_ref'] ?? ($txn['bank_ref'] ?? ($adv['bank_ref'] ?? ''))));
        $proforma = trim((string) ($adv['proforma_invoice_no'] ?? ''));
        $financeRef = trim((string) ($adv['finance_request_id'] ?? ''));
        $rawRemarks = trim((string) ($adv['remarks'] ?? ''));
        if ($rawRemarks !== '' && preg_match('/^synced from|fin-req-|backfill/i', $rawRemarks)) {
            $rawRemarks = '';
        }

        $receiptNo = 'APR-' . preg_replace('/[^A-Za-z0-9\-]+/', '', $poNo) . '-' . $advanceId;
        $data = array(
            'company_name' => $companyName,
            'receipt_no' => $receiptNo,
            'vendor_name' => $vendorName,
            'vendor_email' => trim((string) ($vendor['email'] ?? '')),
            'vendor_phone' => trim((string) ($vendor['phone'] ?? '')),
            'vendor_gstin' => trim((string) ($vendor['gstin'] ?? '')),
            'po_id' => (int) ($adv['po_id'] ?? 0),
            'po_no' => $poNo,
            'po_date' => trim((string) ($po['po_date'] ?? '')),
            'po_total' => (float) ($po['total_amount'] ?? 0),
            'amount' => $amount,
            'payment_date' => $paymentDate !== '' ? $paymentDate : 'â€”',
            'bank_ref' => $bankRef,
            'proforma_invoice_no' => $proforma,
            'finance_request_id' => $financeRef,
            'remarks' => $rawRemarks,
            'advance_id' => $advanceId,
            'status' => 'Paid',
            'receipt_url' => site_url('procurement/advance/receipt/' . $advanceId),
        );

        return array(
            'success' => true,
            'data' => $data,
            'html' => $this->buildAdvanceReceiptPrintableHtml($data),
        );
    }

    private function receiptEsc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    private function receiptMoney($value)
    {
        return 'â‚¹' . number_format((float) $value, 2);
    }

    private function receiptDisplay($value, $fallback = 'â€”')
    {
        $v = trim((string) $value);
        return $v !== '' ? $v : $fallback;
    }


    /**
     * Printable / PDF-like advance receipt (same visual language as PO document).
     */
    private function buildAdvanceReceiptPrintableHtml(array $data)
    {
        $theme = \App\Services\procurement\ProcurementPoThemeDocumentHtml::class;
        $company = $this->receiptDisplay($data['company_name'] ?? 'Procurement', 'Procurement');
        $receiptNo = $this->receiptDisplay($data['receipt_no'] ?? '', 'APR');
        $vendorName = $this->receiptDisplay($data['vendor_name'] ?? 'Vendor', 'Vendor');
        $poNo = $this->receiptDisplay($data['po_no'] ?? '', '—');
        $amount = (float) ($data['amount'] ?? 0);
        $remarks = trim((string) ($data['remarks'] ?? ''));

        return $theme::printablePage(array(
            'toolbar_title' => $company . ' · Advance Receipt',
            'page_title' => 'Advance Receipt ' . $receiptNo,
            'doc_kind' => 'Advance Payment Receipt',
            'doc_no' => $receiptNo,
            'subtitle' => 'Tagged to purchase order ' . $poNo,
            'grand_label' => 'Amount Paid',
            'grand_amount' => $amount,
            'party_left_label' => 'Vendor',
            'party_left_name' => $vendorName,
            'party_left_lines' => array(
                'Email: ' . $this->receiptDisplay($data['vendor_email'] ?? '', '—'),
                'Phone: ' . $this->receiptDisplay($data['vendor_phone'] ?? '', '—'),
                'GSTIN: ' . $this->receiptDisplay($data['vendor_gstin'] ?? '', '—'),
            ),
            'party_right_label' => 'Buyer',
            'party_right_name' => $company,
            'party_right_lines' => array(
                'Document: Advance payment receipt',
                'Linked PO: ' . $poNo,
                'Status: ' . $this->receiptDisplay($data['status'] ?? 'Paid', 'Paid'),
            ),
            'facts' => array(
                'Purchase Order' => $poNo,
                'PO Date' => $this->receiptDisplay($data['po_date'] ?? '', '—'),
                'PO Total' => $theme::money($data['po_total'] ?? 0),
                'Payment Date' => $this->receiptDisplay($data['payment_date'] ?? '', '—'),
                'Proforma' => $this->receiptDisplay($data['proforma_invoice_no'] ?? '', '—'),
                'UTR / Reference' => $this->receiptDisplay($data['bank_ref'] ?? '', '—'),
                'Finance Ref' => $this->receiptDisplay($data['finance_request_id'] ?? '', '—'),
                'Advance ID' => '#' . (int) ($data['advance_id'] ?? 0),
            ),
            'table_headers' => array('#', 'Description', 'Reference', array('label' => 'Amount', 'num' => true)),
            'table_rows' => array(
                array(
                    '1',
                    array('html' => '<strong>Advance payment against ' . $theme::esc($poNo) . '</strong>'),
                    $this->receiptDisplay($data['bank_ref'] ?? '', '—'),
                    array('num' => true, 'html' => '<strong>' . $theme::esc($theme::money($amount)) . '</strong>'),
                ),
            ),
            'totals' => array(
                'PO Grand Total' => (float) ($data['po_total'] ?? 0),
                'Advance Paid' => $amount,
            ),
            'terms' => array(
                'Document type' => 'Advance payment receipt (not a tax invoice)',
                'Linked PO' => $poNo,
                'Status' => $this->receiptDisplay($data['status'] ?? 'Paid', 'Paid'),
            ),
            'notes' => $remarks,
            'notes_label' => 'Remarks',
        ));
    }

    /**
     * Vendor email — Acknowledge CTA (auto-updates status) + printable receipt link.
     */
    private function paymentProofEmailHtml(array $data)
    {
        $theme = \App\Services\procurement\ProcurementPoThemeDocumentHtml::class;
        $company = $this->receiptDisplay($data['company_name'] ?? 'Procurement', 'Procurement');
        $vendorName = $this->receiptDisplay($data['vendor_name'] ?? 'Vendor', 'Vendor');
        $poNo = $this->receiptDisplay($data['po_no'] ?? '', '—');
        $receiptNo = $this->receiptDisplay($data['receipt_no'] ?? '', '—');
        $amount = (float) ($data['amount'] ?? 0);
        $receiptUrl = trim((string) ($data['receipt_url'] ?? ''));
        $ackUrl = trim((string) ($data['ack_url'] ?? ''));
        $remarks = trim((string) ($data['remarks'] ?? ''));

        $banner = '';
        if (!empty($data['routed_via_test'])) {
            $orig = $theme::esc((string) ($data['vendor_email_original'] ?? ''));
            $banner = '<div style="margin:0 0 16px;color:#92400e;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:12px 14px;font-size:13px;line-height:1.5;">'
                . 'Test delivery · vendor ' . $theme::esc($vendorName) . ' &lt;' . $orig . '&gt; is copied.'
                . '</div>';
        }

        $footerNote = 'Click <strong>Acknowledge payment received</strong> to confirm. That updates procurement automatically.'
            . ' This is an advance payment receipt tagged to PO ' . $theme::esc($poNo)
            . ' — not a final tax invoice.';
        if ($remarks !== '') {
            $footerNote .= '<div style="margin-top:12px;padding:12px 14px;border:1px dashed #d1d5db;border-radius:10px;background:#fff;">'
                . '<div style="font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#6b7280;font-weight:700;margin-bottom:6px;">Remarks</div>'
                . '<div style="font-size:13px;color:#374151;line-height:1.6;">' . nl2br($theme::esc($remarks)) . '</div></div>';
        }

        $ctaUrl = $ackUrl !== '' ? $ackUrl : $receiptUrl;
        $ctaHintHtml = '';
        if ($ackUrl !== '' && $receiptUrl !== '') {
            $ctaHintHtml = 'After acknowledging, you can still '
                . '<a href="' . $theme::esc($receiptUrl) . '" style="color:#25346f;font-weight:700;">open the printable receipt</a>'
                . ' (PO format). A copy is also attached to this email.';
        } elseif ($receiptUrl !== '') {
            $ctaHintHtml = 'Open the printable PO-format receipt from the button or the email attachment.';
        }

        return $theme::emailPage(array(
            'company' => $company,
            'title' => 'Advance Payment Receipt',
            'subtitle' => $receiptNo . ' · PO ' . $poNo,
            'amount_label' => 'Amount Paid',
            'amount' => $amount,
            'banner_html' => $banner,
            'intro_html' => '<p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#475569;">Dear '
                . $theme::esc($vendorName) . ', your advance payment has been processed against purchase order '
                . '<strong style="color:#111827;">' . $theme::esc($poNo) . '</strong>. Please acknowledge receipt of payment using the button below.</p>',
            'party_left_label' => 'Vendor',
            'party_left_name' => $vendorName,
            'party_right_label' => 'Linked Purchase Order',
            'party_right_name' => $poNo,
            'party_right_sub' => 'PO total ' . $theme::money($data['po_total'] ?? 0),
            'meta' => array(
                'Payment date' => $this->receiptDisplay($data['payment_date'] ?? '', '—'),
                'Proforma' => $this->receiptDisplay($data['proforma_invoice_no'] ?? '', '—'),
                'UTR / Ref' => $this->receiptDisplay($data['bank_ref'] ?? '', '—'),
                'Finance ref' => $this->receiptDisplay($data['finance_request_id'] ?? '', '—'),
            ),
            'cta_url' => $ctaUrl,
            'cta_bg' => $ackUrl !== '' ? '#16a34a' : '#25346f',
            'cta_heading' => $ackUrl !== '' ? 'Vendor confirmation required' : 'Printable Receipt',
            'cta_label' => $ackUrl !== '' ? 'Acknowledge payment received' : 'Open receipt & print PDF',
            'cta_hint_html' => $ctaHintHtml,
            'footer_note_html' => $footerNote,
            'footer' => $company . ' · Procurement · Advance receipt for ' . $poNo,
        ));
    }

    private function ensureVendorAckTokenColumns()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            if (!$this->db->tableExists('proc_pm_advance_payments')) {
                return;
            }
            $fields = $this->db->getFieldNames('proc_pm_advance_payments');
            if (!in_array('vendor_ack_token', $fields, true)) {
                $this->db->query("ALTER TABLE `proc_pm_advance_payments` ADD COLUMN `vendor_ack_token` varchar(120) NULL DEFAULT NULL AFTER `vendor_ack_at`");
            }
            if (!in_array('vendor_ack_token_expires_at', $fields, true)) {
                $this->db->query("ALTER TABLE `proc_pm_advance_payments` ADD COLUMN `vendor_ack_token_expires_at` datetime NULL DEFAULT NULL AFTER `vendor_ack_token`");
            }
            if (!in_array('vendor_ack_token_used_at', $fields, true)) {
                $this->db->query("ALTER TABLE `proc_pm_advance_payments` ADD COLUMN `vendor_ack_token_used_at` datetime NULL DEFAULT NULL AFTER `vendor_ack_token_expires_at`");
            }
            try {
                $this->db->query("CREATE UNIQUE INDEX `ux_proc_adv_ack_token` ON `proc_pm_advance_payments` (`vendor_ack_token`)");
        } catch (\Throwable $e) {
        }
        } catch (\Throwable $e) {
        }
    }

    private function issueVendorAckToken($advanceId, $brandId)
    {
        $advanceId = (int) $advanceId;
        $brandId = (int) $brandId;
        if ($advanceId <= 0) {
            return '';
        }
        $this->ensureVendorAckTokenColumns();

        try {
            $existing = $this->db->table('proc_pm_advance_payments')
                ->where('id', $advanceId)
                ->where('brand_id', $brandId)
                ->get(1)
                ->getRowArray();
        } catch (\Throwable $e) {
            $existing = array();
        }

        $current = trim((string) ($existing['vendor_ack_token'] ?? ''));
        $expires = trim((string) ($existing['vendor_ack_token_expires_at'] ?? ''));
        $usedAt = trim((string) ($existing['vendor_ack_token_used_at'] ?? ''));
        // Reuse the same link across resends until the vendor has acknowledged.
        if ($current !== '' && $usedAt === '' && ($expires === '' || strtotime($expires) > time())) {
            $extend = date('Y-m-d H:i:s', time() + (60 * 60 * 24 * 30));
            try {
                $this->db->table('proc_pm_advance_payments')
                    ->where('id', $advanceId)
                    ->update(array(
                        'vendor_ack_token_expires_at' => $extend,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ));
            } catch (\Throwable $e) {
            }
            return $current;
        }

        $token = bin2hex(random_bytes(24));
        $expiresAt = date('Y-m-d H:i:s', time() + (60 * 60 * 24 * 30)); // 30 days
        $update = array(
            'vendor_ack_token' => $token,
            'vendor_ack_token_expires_at' => $expiresAt,
            'vendor_ack_token_used_at' => null,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        // Keep previous token working for one rotation (old email still valid).
        if ($current !== '') {
            $fields = array();
            try {
                $fields = $this->db->getFieldNames('proc_pm_advance_payments');
            } catch (\Throwable $e) {
            }
            if (!in_array('vendor_ack_token_prev', $fields, true)) {
                try {
                    $this->db->query("ALTER TABLE `proc_pm_advance_payments` ADD COLUMN `vendor_ack_token_prev` varchar(120) NULL DEFAULT NULL AFTER `vendor_ack_token`");
                } catch (\Throwable $e) {
                }
            }
            $update['vendor_ack_token_prev'] = $current;
        }

        try {
            $this->db->table('proc_pm_advance_payments')
                ->where('id', $advanceId)
                ->where('brand_id', $brandId)
                ->update($update);
            return $token;
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Find advance by current or previous ack token.
     */
    private function findAdvanceByAckToken($token)
    {
        $token = trim((string) $token);
        if ($token === '') {
            return array();
        }
        $this->ensureVendorAckTokenColumns();
        try {
            $adv = $this->db->table('proc_pm_advance_payments')
                ->where('vendor_ack_token', $token)
                ->get(1)
                ->getRowArray();
            if (!empty($adv)) {
                return $adv;
            }
        } catch (\Throwable $e) {
        }
        try {
            $fields = $this->db->getFieldNames('proc_pm_advance_payments');
            if (in_array('vendor_ack_token_prev', $fields, true)) {
                $adv = $this->db->table('proc_pm_advance_payments')
                    ->where('vendor_ack_token_prev', $token)
                    ->get(1)
                    ->getRowArray();
                if (!empty($adv)) {
                    return $adv;
                }
            }
        } catch (\Throwable $e) {
        }
        return array();
    }

    /**
     * Public page context for vendor acknowledge link (no login).
     */
    public function publicAckContext($token)
    {
        $token = trim((string) $token);
        if ($token === '') {
            return array('success' => false, 'message' => 'Invalid acknowledgement link.');
        }
        $adv = $this->findAdvanceByAckToken($token);
        if (empty($adv)) {
            return array(
                'success' => false,
                'message' => 'This acknowledgement link is invalid or outdated. Ask procurement to click “Email receipt + Acknowledge link” again, then use the newest email.',
            );
        }

        $status = strtolower(trim((string) ($adv['status'] ?? '')));
        $already = in_array($status, array('vendor_acknowledged', 'final_invoice_pending', 'final_invoice_received', 'financially_completed', 'advance_adjusted', 'closed'), true)
            || strtolower(trim((string) ($adv['vendor_ack_status'] ?? ''))) === 'acknowledged';

        $expires = trim((string) ($adv['vendor_ack_token_expires_at'] ?? ''));
        if (!$already && $expires !== '' && strtotime($expires) < time()) {
            return array('success' => false, 'message' => 'This acknowledgement link has expired. Ask procurement to resend the receipt email.');
        }

        $brandId = (int) ($adv['brand_id'] ?? 0);
        $po = $this->loadPo($brandId, (int) ($adv['po_id'] ?? 0));
        $vendorName = 'Vendor';
        try {
            $vendorId = (int) ($adv['vendor_id'] ?? 0);
            if ($vendorId > 0) {
                $v = $this->db->table('proc_vendors')->where('id', $vendorId)->get(1)->getRowArray();
                $vendorName = trim((string) ($v['legal_entity_name'] ?? ($v['vendor_name'] ?? 'Vendor')));
            }
        } catch (\Throwable $e) {
        }

        $amount = (float) ($adv['advance_amount'] ?? 0);
        try {
            $txn = $this->db->table('proc_pm_advance_payment_transactions')
                ->where('advance_payment_id', (int) $adv['id'])
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            if (!empty($txn['payment_amount'])) {
                $amount = (float) $txn['payment_amount'];
            }
        } catch (\Throwable $e) {
        }

        $company = 'Procurement';
        try {
            $settings = new \App\Models\Procurement\ProcurementSettingsModel();
            $cfg = $settings->settings($brandId);
            $company = trim((string) ($cfg['company_name'] ?? 'Procurement'));
            if ($company === '') {
                $company = 'Procurement';
            }
        } catch (\Throwable $e) {
        }

        // Prefer canonical current token in submit URL so form posts work even from prev-token links.
        $canonical = trim((string) ($adv['vendor_ack_token'] ?? $token));
        if ($canonical === '') {
            $canonical = $token;
        }

        return array(
            'success' => true,
            'already_acknowledged' => $already,
            'message' => $already ? 'Payment was already acknowledged. Thank you.' : 'Confirm you received this advance payment.',
            'advance' => $adv,
            'po_no' => (string) ($po['po_no'] ?? ('PO #' . (int) ($adv['po_id'] ?? 0))),
            'vendor_name' => $vendorName,
            'company_name' => $company,
            'amount' => $amount,
            'proforma_invoice_no' => (string) ($adv['proforma_invoice_no'] ?? ''),
            'receipt_voucher_no' => (string) ($adv['receipt_voucher_no'] ?? ''),
            'submit_url' => site_url('procurement/advance/vendor/ack/' . rawurlencode($canonical)),
        );
    }

    /**
     * Vendor clicks Acknowledge in email → auto-update advance to acknowledged / final_invoice_pending.
     */
    public function acknowledgeByToken($token, array $input = array())
    {
        $context = $this->publicAckContext($token);
        if (empty($context['success'])) {
            return $context;
        }
        if (!empty($context['already_acknowledged'])) {
            return array(
                'success' => true,
                'already_acknowledged' => true,
                'message' => 'Payment was already acknowledged. Thank you.',
                'data' => array(
                    'po_no' => $context['po_no'],
                    'status' => (string) ($context['advance']['status'] ?? 'vendor_acknowledged'),
                ),
            );
        }

        $adv = $context['advance'];
        $voucherNo = trim((string) ($input['receipt_voucher_no'] ?? ($input['voucher_no'] ?? '')));
        $now = date('Y-m-d H:i:s');
        $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
            'status' => 'final_invoice_pending',
            'vendor_ack_status' => 'acknowledged',
            'vendor_ack_at' => $now,
            'vendor_ack_token_used_at' => $now,
            'receipt_voucher_no' => $voucherNo !== '' ? $voucherNo : ($adv['receipt_voucher_no'] ?? null),
            'receipt_voucher_date' => trim((string) ($input['receipt_voucher_date'] ?? date('Y-m-d'))) ?: date('Y-m-d'),
            'updated_at' => $now,
        ));
        // Best-effort: clear previous token after successful ack.
        try {
            $fields = $this->db->getFieldNames('proc_pm_advance_payments');
            if (in_array('vendor_ack_token_prev', $fields, true)) {
                $this->db->table('proc_pm_advance_payments')->where('id', (int) $adv['id'])->update(array(
                    'vendor_ack_token_prev' => null,
                ));
            }
        } catch (\Throwable $e) {
        }

        $adv['status'] = 'final_invoice_pending';
        $adv['vendor_ack_status'] = 'acknowledged';
        $finalReq = $this->requestFinalTaxInvoiceFromVendor(array(
            'brand_id' => (int) ($adv['brand_id'] ?? 0),
            'id' => 0,
        ), $adv, false);

        $message = 'Thank you. Advance payment acknowledgement recorded for PO ' . $context['po_no'] . '.';
        if (!empty($finalReq['success']) && empty($finalReq['skipped'])) {
            $message .= ' A final tax invoice upload link has been emailed to you.';
        }

        return array(
            'success' => true,
            'message' => $message,
            'data' => array(
                'po_no' => $context['po_no'],
                'status' => 'final_invoice_pending',
                'receipt_voucher_no' => $voucherNo,
                'final_invoice_request' => $finalReq,
            ),
        );
    }
}
