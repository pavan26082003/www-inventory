<?php

namespace App\Services\finance;

use App\Models\finance\FinanceVendorCreditModel;
use App\Models\finance\FinanceVendorRefundModel;
use App\Models\finance\FinanceBankingCashModel;
use App\Models\finance\FinanceVouchersModel;
use Config\ErpIntegration;
use Config\Finance_Database;

/**
 * Finance-owned vendor return settlement engine.
 *
 * Responsibilities (Finance DB only; never opens procurement_db / inventory_db):
 *   - Intake settlement MIRs into finance_vendor_refunds (idempotent)
 *   - Calculate Finance-owned settlement amounts (base / tax / total)
 *   - Detect prior financial effects to prevent double counting
 *   - No-cash-due settlement
 *   - Cash refund: match bank txn + receipt voucher + bank book + reconcile
 *   - Convert refund entitlement to vendor credit (preserve original refund row)
 *   - Partial cash + credit
 *
 * Voucher numbering always goes through FinanceVouchersModel (series FOR UPDATE).
 * Ledger IDs always come from FinanceLedgerResolutionService (canonical COA).
 * Callbacks go out via FinanceVendorSettlementCallbackMirService (API/MIR only).
 * ErpIntegration::apiOnly() — finance_db only; never opens procurement_db / inventory_db.
 *
 * PHP 7.4 compatible.
 */
class FinanceVendorSettlementService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var FinanceVendorRefundModel */
    protected $refunds;

    /** @var FinanceVendorCreditModel */
    protected $credits;

    /** @var FinanceLedgerResolutionService */
    protected $ledgers;

    /** @var FinanceVendorSettlementCallbackMirService */
    protected $callbacks;

    /** @var FinanceAuditService */
    protected $audit;

    /** @var FinancePostingControlService */
    protected $postingControl;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->refunds = new FinanceVendorRefundModel();
        $this->credits = new FinanceVendorCreditModel();
        $this->ledgers = new FinanceLedgerResolutionService($this->db);
        $this->callbacks = new FinanceVendorSettlementCallbackMirService();
        $this->audit = new FinanceAuditService($this->db);
        $this->postingControl = new FinancePostingControlService($this->db);
    }

    /**
     * Consume an inbound settlement request (MIR payload or UI-fed context).
     * Idempotent on erp_request_id + source_reference_id + settlement_id.
     */
    public function intakeSettlementRequest(int $companyId, int $userId, array $payload): array
    {
        $this->refunds->ensureSchema();

        $settlementId = (int) ($payload['settlement_id'] ?? $payload['finance_settlement_id'] ?? 0);
        $erpRequestId = (int) ($payload['erp_request_id'] ?? $payload['request_id'] ?? 0);
        $sourceRefId = (int) ($payload['source_reference_id'] ?? $payload['procurement_return_id'] ?? $payload['reference_id'] ?? 0);
        $sourceRefType = (string) ($payload['source_reference_type'] ?? $payload['reference_type'] ?? 'procurement_vendor_return');
        $sourceReturnNo = trim((string) ($payload['source_return_no'] ?? $payload['return_no'] ?? $payload['prn_no'] ?? ''));
        $vendorId = (int) ($payload['vendor_id'] ?? 0);
        $vendorName = trim((string) ($payload['vendor_name'] ?? ''));
        $currency = strtoupper(trim((string) ($payload['currency_code'] ?? $payload['currency'] ?? 'INR'))) ?: 'INR';
        $upstreamExpected = round((float) ($payload['amount'] ?? $payload['refund_amount'] ?? $payload['credit_note_amount'] ?? $payload['upstream_expected_amount'] ?? 0), 2);

        $idem = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($idem === '') {
            $idem = 'fvr:' . $companyId . ':' . $sourceRefType . ':' . $sourceRefId . ':erp:' . $erpRequestId . ':set:' . $settlementId;
        }

        $calc = $this->calculateSettlementAmount($companyId, $payload);
        $priorEffects = $this->detectPriorFinancialEffects($companyId, $vendorId, $sourceRefId, $erpRequestId, $settlementId);

        $status = FinanceVendorRefundModel::STATUS_PENDING_VALIDATION;
        $failureReason = null;
        if (!empty($priorEffects['blocks_new_entitlement'])) {
            $status = FinanceVendorRefundModel::STATUS_CLARIFICATION_REQUIRED;
            $failureReason = (string) ($priorEffects['message'] ?? 'A prior financial effect already covers this return. Clarification required before creating a new entitlement.');
        }

        $create = $this->refunds->createIfAbsent(array(
            'company_id' => $companyId,
            'settlement_id' => $settlementId > 0 ? $settlementId : null,
            'erp_request_id' => $erpRequestId > 0 ? $erpRequestId : null,
            'mir_id' => isset($payload['mir_id']) ? (int) $payload['mir_id'] : null,
            'source_reference_type' => $sourceRefType,
            'source_reference_id' => $sourceRefId > 0 ? $sourceRefId : null,
            'source_return_no' => $sourceReturnNo !== '' ? $sourceReturnNo : null,
            'vendor_id' => $vendorId > 0 ? $vendorId : null,
            'vendor_name' => $vendorName !== '' ? $vendorName : null,
            'currency_code' => $currency,
            'upstream_expected_amount' => $upstreamExpected,
            'calculated_base_amount' => $calc['base_amount'],
            'calculated_tax_amount' => $calc['tax_amount'],
            'calculated_total_amount' => $calc['total_amount'],
            'variance_amount' => $calc['variance_amount'],
            'calculation_json' => json_encode(array('calc' => $calc, 'prior_effects' => $priorEffects)),
            'refund_mode' => 'pending_decision',
            'status' => $status,
            'failure_reason' => $failureReason,
            'request_payload_json' => json_encode($payload),
            'idempotency_key' => $idem,
            'created_by' => $userId > 0 ? $userId : null,
        ));

        $row = $create['row'];
        if ($settlementId > 0) {
            $this->syncSettlementMirror($companyId, $settlementId, $row);
        }

        if (!empty($create['created'])) {
            $this->audit->log($companyId, 'vendor_refund', (int) $row['id'], 'intake', array(), $row, $userId, 'Vendor refund entitlement intake');
        }

        return array(
            'success' => true,
            'created' => !empty($create['created']),
            'refund' => $row,
            'calculation' => $calc,
            'prior_effects' => $priorEffects,
            'api_only' => ErpIntegration::apiOnly(),
            'message' => !empty($create['created']) ? 'Refund entitlement created.' : 'Refund entitlement already exists (idempotent).',
        );
    }

    /**
     * Finance-owned calculation. Upstream expected amount is advisory only.
     * Prefer explicit base/tax from payload; otherwise treat amount as total with tax=0.
     */
    public function calculateSettlementAmount(int $companyId, array $payload): array
    {
        $upstream = round((float) ($payload['amount'] ?? $payload['refund_amount'] ?? $payload['credit_note_amount'] ?? $payload['upstream_expected_amount'] ?? 0), 2);
        $base = isset($payload['base_amount']) ? round((float) $payload['base_amount'], 2) : null;
        $tax = isset($payload['tax_amount']) ? round((float) $payload['tax_amount'], 2) : null;
        $total = isset($payload['total_amount']) ? round((float) $payload['total_amount'], 2) : null;

        if ($base === null && $tax === null && $total === null) {
            $total = $upstream;
            $base = $upstream;
            $tax = 0.00;
        } elseif ($total === null) {
            $base = $base !== null ? $base : 0.00;
            $tax = $tax !== null ? $tax : 0.00;
            $total = round($base + $tax, 2);
        } elseif ($base === null) {
            $tax = $tax !== null ? $tax : 0.00;
            $base = round(max(0, $total - $tax), 2);
        } else {
            $tax = $tax !== null ? $tax : round(max(0, $total - $base), 2);
        }

        return array(
            'company_id' => $companyId,
            'upstream_expected_amount' => $upstream,
            'base_amount' => round((float) $base, 2),
            'tax_amount' => round((float) $tax, 2),
            'total_amount' => round((float) $total, 2),
            'variance_amount' => round($upstream - (float) $total, 2),
            'currency_code' => strtoupper(trim((string) ($payload['currency_code'] ?? $payload['currency'] ?? 'INR'))) ?: 'INR',
            'calculated_at' => date('Y-m-d H:i:s'),
        );
    }

    /**
     * Detect whether the same financial effect is already posted so we do not
     * double-count refund receivable + vendor credit + PRN adjustment + etc.
     */
    public function detectPriorFinancialEffects(int $companyId, int $vendorId, int $sourceRefId, int $erpRequestId, int $settlementId): array
    {
        $effects = array();
        $blocks = false;
        $message = '';

        // Existing refund entitlement for same settlement / source.
        if ($settlementId > 0) {
            $existing = $this->refunds->findBySettlementId($companyId, $settlementId);
            if (!empty($existing['id']) && !in_array((string) $existing['status'], array(FinanceVendorRefundModel::STATUS_CANCELLED), true)) {
                // Intake will be idempotent; do not block — just report.
                $effects[] = array('type' => 'existing_refund', 'id' => (int) $existing['id'], 'status' => (string) $existing['status']);
            }
        }

        // Existing vendor credit sourced from the same return.
        if ($sourceRefId > 0 && $this->db->tableExists('finance_vendor_credits')) {
            $credit = $this->db->table('finance_vendor_credits')
                ->where('company_id', $companyId)
                ->where('settlement_id', $settlementId > 0 ? $settlementId : -1)
                ->whereNotIn('status', array(FinanceVendorCreditModel::STATUS_CANCELLED))
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            if (!empty($credit['id'])) {
                $effects[] = array('type' => 'existing_vendor_credit', 'id' => (int) $credit['id'], 'status' => (string) $credit['status'], 'balance' => round((float) $credit['total_amount'] - (float) $credit['allocated_amount'], 2));
            }
        }

        // Posted vouchers already referencing this settlement / erp request.
        if ($this->db->tableExists('finance_vouchers') && ($settlementId > 0 || $erpRequestId > 0 || $sourceRefId > 0)) {
            $builder = $this->db->table('finance_vouchers')
                ->where('company_id', $companyId)
                ->where('status', 'posted')
                ->groupStart()
                    ->where('source_module', 'vendor_settlement');
            if ($settlementId > 0) {
                $builder->orGroupStart()->where('source_type', 'settlement')->where('source_id', $settlementId)->groupEnd();
            }
            if ($sourceRefId > 0) {
                $builder->orGroupStart()->where('source_type', 'procurement_vendor_return')->where('source_id', $sourceRefId)->groupEnd();
            }
            $builder->groupEnd();
            $vouchers = $builder->orderBy('id', 'DESC')->limit(10)->get()->getResultArray();
            foreach ($vouchers as $v) {
                $effects[] = array(
                    'type' => 'posted_voucher',
                    'id' => (int) $v['id'],
                    'voucher_no' => (string) ($v['voucher_no'] ?? ''),
                    'voucher_type' => (string) ($v['voucher_type'] ?? ''),
                    'amount' => (float) ($v['amount'] ?? 0),
                );
            }
        }

        // If an existing refund is already settled / converted / received, block a NEW separate effect.
        foreach ($effects as $e) {
            if (($e['type'] ?? '') === 'existing_refund' && in_array((string) ($e['status'] ?? ''), array(
                FinanceVendorRefundModel::STATUS_SETTLED,
                FinanceVendorRefundModel::STATUS_RECEIVED,
                FinanceVendorRefundModel::STATUS_CONVERTED_TO_CREDIT,
                FinanceVendorRefundModel::STATUS_NO_CASH_DUE,
                FinanceVendorRefundModel::STATUS_PARTIALLY_SETTLED,
            ), true)) {
                $blocks = true;
                $message = 'Refund entitlement #' . (int) $e['id'] . ' is already in status "' . $e['status'] . '". Do not create a duplicate financial effect.';
                break;
            }
        }

        return array(
            'effects' => $effects,
            'blocks_new_entitlement' => $blocks,
            'message' => $message,
            'checked_at' => date('Y-m-d H:i:s'),
        );
    }

    /**
     * Maker validates the Finance-owned amount and decides the settlement mode.
     * When maker-checker (approval-first posting mode) is on, the same user
     * cannot also settle/reconcile later steps — that is enforced per action.
     */
    public function validateRefund(int $companyId, int $userId, int $refundId, array $input = array()): array
    {
        $refund = $this->refunds->findForCompany($companyId, $refundId);
        if (empty($refund['id'])) {
            return array('success' => false, 'message' => 'Refund not found.');
        }
        if (in_array((string) $refund['status'], array(
            FinanceVendorRefundModel::STATUS_SETTLED,
            FinanceVendorRefundModel::STATUS_CANCELLED,
            FinanceVendorRefundModel::STATUS_RECEIVED,
            FinanceVendorRefundModel::STATUS_CONVERTED_TO_CREDIT,
            FinanceVendorRefundModel::STATUS_NO_CASH_DUE,
        ), true)) {
            return array('success' => true, 'message' => 'Refund already finalized.', 'refund' => $refund, 'idempotent' => true);
        }

        $mode = strtolower(trim((string) ($input['refund_mode'] ?? 'cash_refund')));
        $allowed = array('no_cash_due', 'cash_refund', 'vendor_credit', 'partial_cash_credit');
        if (!in_array($mode, $allowed, true)) {
            return array('success' => false, 'message' => 'Invalid refund_mode. Allowed: ' . implode(', ', $allowed));
        }

        $total = round((float) ($input['calculated_total_amount'] ?? $refund['calculated_total_amount'] ?? 0), 2);
        if ($total < 0) {
            return array('success' => false, 'message' => 'Calculated total cannot be negative.');
        }

        $cash = 0.0;
        $credit = 0.0;
        if ($mode === 'no_cash_due') {
            $cash = 0.0;
            $credit = 0.0;
        } elseif ($mode === 'cash_refund') {
            $cash = $total;
            $credit = 0.0;
        } elseif ($mode === 'vendor_credit') {
            $cash = 0.0;
            $credit = $total;
        } else {
            $cash = round((float) ($input['cash_amount'] ?? 0), 2);
            $credit = round((float) ($input['credit_amount'] ?? ($total - $cash)), 2);
            if ($cash < 0 || $credit < 0 || abs(($cash + $credit) - $total) > 0.01) {
                return array('success' => false, 'message' => 'Partial cash + credit must sum to the calculated total.');
            }
        }

        $update = array(
            'refund_mode' => $mode,
            'cash_amount' => $cash,
            'credit_amount' => $credit,
            'calculated_total_amount' => $total,
            'status' => FinanceVendorRefundModel::STATUS_VALIDATED,
            'validated_by' => $userId > 0 ? $userId : null,
            'validated_at' => date('Y-m-d H:i:s'),
            'failure_reason' => null,
        );
        if (isset($input['calculated_base_amount'])) {
            $update['calculated_base_amount'] = round((float) $input['calculated_base_amount'], 2);
        }
        if (isset($input['calculated_tax_amount'])) {
            $update['calculated_tax_amount'] = round((float) $input['calculated_tax_amount'], 2);
        }

        // Recognize entitlement (Dr Refund Receivable / Cr Vendor Payable) once,
        // unless mode is no_cash_due with zero amounts (nothing to recognize).
        $voucherResult = array();
        if ($total > 0.009 && empty($refund['recognition_voucher_id'])) {
            $voucherResult = $this->postRecognitionVoucher($companyId, $userId, array_merge($refund, $update));
            if (empty($voucherResult['success'])) {
                return $voucherResult;
            }
            $update['recognition_voucher_id'] = (int) ($voucherResult['voucher_id'] ?? 0);
            $update['recognition_voucher_no'] = (string) ($voucherResult['voucher_no'] ?? '');
            $update['ledger_resolution_json'] = json_encode($voucherResult['ledger_resolution'] ?? array());
        } elseif (!empty($refund['recognition_voucher_id'])) {
            $voucherResult = array(
                'success' => true,
                'voucher_id' => (int) $refund['recognition_voucher_id'],
                'voucher_no' => (string) $refund['recognition_voucher_no'],
                'idempotent' => true,
            );
        }

        $this->refunds->updateRefund($companyId, $refundId, $update);
        $refund = $this->refunds->findForCompany($companyId, $refundId);

        if ($mode === 'no_cash_due' && $total <= 0.009) {
            return $this->markNoCashDue($companyId, $userId, $refundId);
        }

        $this->audit->log($companyId, 'vendor_refund', $refundId, 'validate', array(), $refund, $userId, 'Refund validated as ' . $mode);
        $this->publishCallback('finance.refund.validated', $companyId, $userId, $refund);

        return array(
            'success' => true,
            'message' => 'Refund validated.',
            'refund' => $refund,
            'recognition_voucher' => $voucherResult,
        );
    }

    public function markNoCashDue(int $companyId, int $userId, int $refundId): array
    {
        $refund = $this->refunds->findForCompany($companyId, $refundId);
        if (empty($refund['id'])) {
            return array('success' => false, 'message' => 'Refund not found.');
        }
        if ((string) $refund['status'] === FinanceVendorRefundModel::STATUS_NO_CASH_DUE) {
            return array('success' => true, 'message' => 'Already marked no-cash-due.', 'refund' => $refund, 'idempotent' => true);
        }

        $this->assertMakerChecker($companyId, $userId, $refund, 'validate');

        $this->refunds->updateRefund($companyId, $refundId, array(
            'refund_mode' => 'no_cash_due',
            'cash_amount' => 0,
            'credit_amount' => 0,
            'status' => FinanceVendorRefundModel::STATUS_NO_CASH_DUE,
            'settled_by' => $userId > 0 ? $userId : null,
            'settled_at' => date('Y-m-d H:i:s'),
        ));
        $refund = $this->refunds->findForCompany($companyId, $refundId);
        $this->syncSettlementMirror($companyId, (int) ($refund['settlement_id'] ?? 0), $refund);
        $this->audit->log($companyId, 'vendor_refund', $refundId, 'no_cash_due', array(), $refund, $userId, 'No cash due');
        $this->publishCallback('finance.refund.no_cash_due', $companyId, $userId, $refund);

        return array('success' => true, 'message' => 'Marked no-cash-due.', 'refund' => $refund);
    }

    /**
     * Convert validated refund entitlement (or remaining credit portion) to a
     * vendor credit. Preserves the original refund row and links via vendor_credit_id.
     */
    public function convertToVendorCredit(int $companyId, int $userId, int $refundId, array $input = array()): array
    {
        $refund = $this->refunds->findForCompany($companyId, $refundId);
        if (empty($refund['id'])) {
            return array('success' => false, 'message' => 'Refund not found.');
        }
        if (!empty($refund['vendor_credit_id'])) {
            $existingCredit = $this->credits->findForCompany($companyId, (int) $refund['vendor_credit_id']);
            return array(
                'success' => true,
                'message' => 'Already converted to vendor credit (idempotent).',
                'refund' => $refund,
                'credit' => $existingCredit,
                'idempotent' => true,
            );
        }

        $this->assertMakerChecker($companyId, $userId, $refund, 'convert');

        $creditAmount = round((float) ($input['credit_amount'] ?? $refund['credit_amount'] ?? $refund['calculated_total_amount'] ?? 0), 2);
        if ($creditAmount <= 0) {
            return array('success' => false, 'message' => 'Credit amount must be greater than zero.');
        }

        // Double-count guard: do not create credit if another active credit already covers this refund.
        $prior = $this->credits->findByRefundId($companyId, $refundId);
        if (!empty($prior['id'])) {
            $this->refunds->updateRefund($companyId, $refundId, array(
                'vendor_credit_id' => (int) $prior['id'],
                'credit_amount' => $creditAmount,
                'status' => ((float) ($refund['cash_amount'] ?? 0) > 0.009)
                    ? FinanceVendorRefundModel::STATUS_PARTIALLY_SETTLED
                    : FinanceVendorRefundModel::STATUS_CONVERTED_TO_CREDIT,
            ));
            return array('success' => true, 'message' => 'Linked to existing vendor credit.', 'refund' => $this->refunds->findForCompany($companyId, $refundId), 'credit' => $prior, 'idempotent' => true);
        }

        $idem = 'fvc:from_refund:' . $refundId;
        $base = round((float) ($refund['calculated_base_amount'] ?? $creditAmount), 2);
        $tax = round((float) ($refund['calculated_tax_amount'] ?? 0), 2);
        if (abs(($base + $tax) - $creditAmount) > 0.01) {
            $base = $creditAmount;
            $tax = 0.00;
        }

        $create = $this->credits->createIfAbsent(array(
            'company_id' => $companyId,
            'vendor_id' => (int) ($refund['vendor_id'] ?? 0) ?: null,
            'vendor_name' => (string) ($refund['vendor_name'] ?? ''),
            'currency_code' => (string) ($refund['currency_code'] ?? 'INR'),
            'source_type' => 'vendor_refund_conversion',
            'source_refund_id' => $refundId,
            'settlement_id' => (int) ($refund['settlement_id'] ?? 0) ?: null,
            'erp_request_id' => (int) ($refund['erp_request_id'] ?? 0) ?: null,
            'base_amount' => $base,
            'tax_amount' => $tax,
            'total_amount' => $creditAmount,
            'allocated_amount' => 0,
            'status' => FinanceVendorCreditModel::STATUS_PENDING_APPROVAL,
            'remarks' => trim((string) ($input['remarks'] ?? ('Converted from refund ' . ($refund['refund_no'] ?? ('#' . $refundId))))),
            'idempotency_key' => $idem,
            'created_by' => $userId > 0 ? $userId : null,
            'ledger_resolution_json' => (string) ($refund['ledger_resolution_json'] ?? null),
        ));

        $credit = $create['row'];
        $newStatus = ((float) ($refund['cash_amount'] ?? 0) > 0.009)
            ? FinanceVendorRefundModel::STATUS_PARTIALLY_SETTLED
            : FinanceVendorRefundModel::STATUS_CONVERTED_TO_CREDIT;

        $this->refunds->updateRefund($companyId, $refundId, array(
            'vendor_credit_id' => (int) $credit['id'],
            'credit_amount' => $creditAmount,
            'refund_mode' => ((float) ($refund['cash_amount'] ?? 0) > 0.009) ? 'partial_cash_credit' : 'vendor_credit',
            'status' => $newStatus,
        ));
        $refund = $this->refunds->findForCompany($companyId, $refundId);
        $this->syncSettlementMirror($companyId, (int) ($refund['settlement_id'] ?? 0), $refund);

        $this->audit->log($companyId, 'vendor_refund', $refundId, 'convert_to_credit', array(), array('refund' => $refund, 'credit' => $credit), $userId, 'Converted to vendor credit');
        $this->publishCallback('finance.refund.converted_to_credit', $companyId, $userId, array_merge($refund, array('credit_id' => (int) $credit['id'], 'credit_no' => (string) ($credit['credit_no'] ?? ''))));
        $this->publishCallback('finance.vendor_credit.created', $companyId, $userId, array_merge($refund, array(
            'credit_id' => (int) $credit['id'],
            'credit_no' => (string) ($credit['credit_no'] ?? ''),
            'financial_status' => 'vendor_credit_created',
            'reference_type' => 'finance_vendor_credit',
            'reference_id' => (int) $credit['id'],
        )));

        return array(
            'success' => true,
            'message' => 'Refund converted to vendor credit. Original refund entitlement preserved.',
            'refund' => $refund,
            'credit' => $credit,
            'created' => !empty($create['created']),
        );
    }

    /**
     * Match a stored Finance bank transaction and post the receipt voucher.
     * UTR / screenshots alone are NOT enough — bank_book_entry_id or an
     * explicit bank ledger + bank_txn_ref against finance_bc_bank_book is required.
     */
    public function matchBankReceiptAndPost(int $companyId, int $userId, int $refundId, array $input): array
    {
        $refund = $this->refunds->findForCompany($companyId, $refundId);
        if (empty($refund['id'])) {
            return array('success' => false, 'message' => 'Refund not found.');
        }
        if (!empty($refund['receipt_voucher_id'])) {
            return array(
                'success' => true,
                'message' => 'Receipt voucher already posted (idempotent).',
                'refund' => $refund,
                'idempotent' => true,
            );
        }

        $this->assertMakerChecker($companyId, $userId, $refund, 'match_bank');

        $cashAmount = round((float) ($input['cash_amount'] ?? $refund['cash_amount'] ?? $refund['calculated_total_amount'] ?? 0), 2);
        if ($cashAmount <= 0) {
            return array('success' => false, 'message' => 'Cash amount must be greater than zero for a bank receipt.');
        }

        $bankBookEntryId = (int) ($input['bank_book_entry_id'] ?? 0);
        $bankLedgerId = (int) ($input['bank_ledger_id'] ?? $refund['receiving_bank_ledger_id'] ?? 0);
        $bankAccountName = trim((string) ($input['receive_to_account'] ?? $input['bank_account'] ?? $refund['receiving_bank_account'] ?? ''));
        $bankTxnRef = trim((string) ($input['bank_txn_ref'] ?? $input['payment_reference_no'] ?? ''));
        $receiptDate = trim((string) ($input['receipt_date'] ?? date('Y-m-d')));

        $bankEntry = $this->resolveStoredBankTransaction($companyId, $bankBookEntryId, $bankAccountName, $bankTxnRef, $cashAmount, $input);
        if (empty($bankEntry['success'])) {
            return $bankEntry;
        }
        $bankBookEntryId = (int) ($bankEntry['bank_book_entry_id'] ?? 0);
        $bankAccountName = (string) ($bankEntry['bank_account'] ?? $bankAccountName);
        $bankTxnRef = (string) ($bankEntry['bank_txn_ref'] ?? $bankTxnRef);

        try {
            $resolution = $this->ledgers->resolveForVendorSettlement($companyId, array(
                'vendor_id' => (int) ($refund['vendor_id'] ?? 0),
                'bank_ledger_id' => $bankLedgerId,
                'bank_account_name' => $bankAccountName,
            ));
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }

        // Receipt voucher: Dr Bank / Cr Vendor Refund Receivable
        $voucherModel = new FinanceVouchersModel();
        $idemRef = 'VRF-RCPT-' . $refundId;
        $existingVoucher = $this->findPostedVoucherByReference($companyId, $idemRef);
        if (!empty($existingVoucher['id'])) {
            $voucher = $existingVoucher;
        } else {
            try {
                $voucher = $voucherModel->saveVoucher(array(
                    'company_id' => $companyId,
                    'voucher_type' => 'receipt',
                    'voucher_date' => $receiptDate,
                    'party_id' => (int) ($refund['vendor_id'] ?? 0) ?: null,
                    'party_name' => (string) ($refund['vendor_name'] ?? ''),
                    'reference_no' => $idemRef,
                    'bank_reference' => $bankTxnRef,
                    'amount' => $cashAmount,
                    'debit_account_name' => (string) $resolution['bank']['name'],
                    'debit_account_id' => (int) $resolution['bank']['id'],
                    'credit_account_name' => (string) $resolution['refund_receivable']['name'],
                    'credit_account_id' => (int) $resolution['refund_receivable']['id'],
                    'narration' => 'Vendor refund received for ' . ((string) ($refund['source_return_no'] ?? $refund['refund_no'] ?? ('#' . $refundId))),
                    'status' => 'posted',
                    'source_module' => 'vendor_settlement',
                    'source_type' => 'refund_receipt',
                    'source_id' => $refundId,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                    'posted_by' => $userId,
                ));
            } catch (\Throwable $e) {
                return array('success' => false, 'message' => 'Receipt voucher failed: ' . $e->getMessage());
            }
        }

        $this->refunds->updateRefund($companyId, $refundId, array(
            'cash_amount' => $cashAmount,
            'receipt_voucher_id' => (int) ($voucher['id'] ?? 0),
            'receipt_voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
            'bank_book_entry_id' => $bankBookEntryId > 0 ? $bankBookEntryId : null,
            'bank_txn_ref' => $bankTxnRef !== '' ? $bankTxnRef : null,
            'receiving_bank_ledger_id' => (int) $resolution['bank']['id'],
            'receiving_bank_account' => (string) $resolution['bank']['name'],
            'ledger_resolution_json' => json_encode($resolution),
            'status' => ((float) ($refund['credit_amount'] ?? 0) > 0.009)
                ? FinanceVendorRefundModel::STATUS_PARTIALLY_SETTLED
                : FinanceVendorRefundModel::STATUS_RECEIVED,
            'reconciliation_status' => 'matched',
        ));
        $refund = $this->refunds->findForCompany($companyId, $refundId);
        $this->syncSettlementMirror($companyId, (int) ($refund['settlement_id'] ?? 0), $refund);

        $this->audit->log($companyId, 'vendor_refund', $refundId, 'bank_receipt_posted', array(), $refund, $userId, 'Bank receipt matched and receipt voucher posted');
        $this->publishCallback('finance.refund.received', $companyId, $userId, $refund);
        $this->publishCallback('finance.refund.awaiting_bank_receipt', $companyId, $userId, array_merge($refund, array('financial_status' => 'received')));

        return array(
            'success' => true,
            'message' => 'Bank receipt matched and receipt voucher posted.',
            'refund' => $refund,
            'voucher' => $voucher,
            'bank_book_entry_id' => $bankBookEntryId,
            'ledger_resolution' => $resolution,
        );
    }

    public function reconcileRefund(int $companyId, int $userId, int $refundId): array
    {
        $refund = $this->refunds->findForCompany($companyId, $refundId);
        if (empty($refund['id'])) {
            return array('success' => false, 'message' => 'Refund not found.');
        }
        if ((string) ($refund['reconciliation_status'] ?? '') === 'reconciled' && (string) $refund['status'] === FinanceVendorRefundModel::STATUS_SETTLED) {
            return array('success' => true, 'message' => 'Already reconciled.', 'refund' => $refund, 'idempotent' => true);
        }
        if (empty($refund['receipt_voucher_id']) && (float) ($refund['cash_amount'] ?? 0) > 0.009) {
            return array('success' => false, 'message' => 'Cash portion must have a posted receipt voucher before reconciliation.');
        }

        $this->assertMakerChecker($companyId, $userId, $refund, 'reconcile');

        $this->refunds->updateRefund($companyId, $refundId, array(
            'reconciliation_status' => 'reconciled',
            'reconciled_at' => date('Y-m-d H:i:s'),
            'reconciled_by' => $userId > 0 ? $userId : null,
            'status' => FinanceVendorRefundModel::STATUS_SETTLED,
            'settled_by' => $userId > 0 ? $userId : null,
            'settled_at' => date('Y-m-d H:i:s'),
        ));
        $refund = $this->refunds->findForCompany($companyId, $refundId);
        $this->syncSettlementMirror($companyId, (int) ($refund['settlement_id'] ?? 0), $refund);
        $this->audit->log($companyId, 'vendor_refund', $refundId, 'reconcile', array(), $refund, $userId, 'Refund reconciled');
        $this->publishCallback('finance.refund.settled', $companyId, $userId, $refund);

        return array('success' => true, 'message' => 'Refund reconciled and settled.', 'refund' => $refund);
    }

    public function getRefundStatus(int $companyId, int $refundId): array
    {
        $refund = $this->refunds->findForCompany($companyId, $refundId);
        if (empty($refund['id'])) {
            return array('success' => false, 'message' => 'Refund not found.');
        }
        $credit = array();
        if (!empty($refund['vendor_credit_id'])) {
            $credit = $this->credits->findForCompany($companyId, (int) $refund['vendor_credit_id']);
        }
        return array(
            'success' => true,
            'refund' => $refund,
            'credit' => $credit,
            'api_only' => ErpIntegration::apiOnly(),
            'read_only_status' => $this->callbacks->buildReadOnlyStatusPayload(array_merge($refund, array(
                'credit_id' => (int) ($credit['id'] ?? 0),
                'credit_no' => (string) ($credit['credit_no'] ?? ''),
                'financial_status' => (string) $refund['status'],
            ))),
        );
    }

    // ------------------------------------------------------------------
    // internals
    // ------------------------------------------------------------------

    protected function postRecognitionVoucher(int $companyId, int $userId, array $refund): array
    {
        $amount = round((float) ($refund['calculated_total_amount'] ?? 0), 2);
        if ($amount <= 0) {
            return array('success' => true, 'skipped' => true);
        }

        $idemRef = 'VRF-REC-' . (int) $refund['id'];
        $existing = $this->findPostedVoucherByReference($companyId, $idemRef);
        if (!empty($existing['id'])) {
            return array(
                'success' => true,
                'voucher_id' => (int) $existing['id'],
                'voucher_no' => (string) ($existing['voucher_no'] ?? ''),
                'idempotent' => true,
                'ledger_resolution' => json_decode((string) ($refund['ledger_resolution_json'] ?? ''), true) ?: array(),
            );
        }

        // Recognition only needs vendor control + refund receivable (no bank yet).
        $audit = array();
        try {
            $vendorControl = $this->ledgers->resolveVendorControlLedger($companyId, (int) ($refund['vendor_id'] ?? 0), $audit);
            $refundRecv = $this->ledgers->resolveRefundReceivableLedger($companyId, $audit);
            $resolution = array(
                'coa_source' => 'finance_gl_accounts',
                'vendor_control' => $vendorControl,
                'refund_receivable' => $refundRecv,
                'audit' => $audit,
                'resolved_at' => date('Y-m-d H:i:s'),
            );
        } catch (\Throwable $e2) {
            return array('success' => false, 'message' => 'Ledger resolution failed: ' . $e2->getMessage());
        }

        try {
            $voucherModel = new FinanceVouchersModel();
            $voucher = $voucherModel->saveVoucher(array(
                'company_id' => $companyId,
                'voucher_type' => 'journal',
                'voucher_date' => date('Y-m-d'),
                'party_id' => (int) ($refund['vendor_id'] ?? 0) ?: null,
                'party_name' => (string) ($refund['vendor_name'] ?? ''),
                'reference_no' => $idemRef,
                'amount' => $amount,
                'debit_account_name' => (string) $resolution['refund_receivable']['name'],
                'debit_account_id' => (int) $resolution['refund_receivable']['id'],
                'credit_account_name' => (string) $resolution['vendor_control']['name'],
                'credit_account_id' => (int) $resolution['vendor_control']['id'],
                'narration' => 'Recognize vendor refund entitlement ' . ((string) ($refund['refund_no'] ?? ('#' . $refund['id']))),
                'status' => 'posted',
                'source_module' => 'vendor_settlement',
                'source_type' => 'refund_recognition',
                'source_id' => (int) $refund['id'],
                'created_by' => $userId,
                'updated_by' => $userId,
                'posted_by' => $userId,
            ));
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Recognition voucher failed: ' . $e->getMessage());
        }

        return array(
            'success' => true,
            'voucher_id' => (int) ($voucher['id'] ?? 0),
            'voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
            'ledger_resolution' => $resolution,
        );
    }

    /**
     * Require a stored Finance bank transaction. Creates one only when the
     * caller explicitly opts in with create_bank_book_entry=1 AND supplies a
     * bank account — still a Finance-owned bank book row, never a UTR alone.
     */
    protected function resolveStoredBankTransaction(int $companyId, int $bankBookEntryId, string $bankAccount, string $bankTxnRef, float $amount, array $input): array
    {
        if (!$this->db->tableExists('finance_bc_bank_book')) {
            return array('success' => false, 'message' => 'Finance bank book is not available. Cannot match a bank receipt.');
        }

        if ($bankBookEntryId > 0) {
            $row = $this->db->table('finance_bc_bank_book')
                ->where('company_id', $companyId)
                ->where('id', $bankBookEntryId)
                ->get(1)
                ->getRowArray();
            if (empty($row['id'])) {
                return array('success' => false, 'message' => 'Bank book entry #' . $bankBookEntryId . ' not found.');
            }
            if (!empty($row['deleted_at'])) {
                return array('success' => false, 'message' => 'Bank book entry #' . $bankBookEntryId . ' is deleted.');
            }
            return array(
                'success' => true,
                'bank_book_entry_id' => (int) $row['id'],
                'bank_account' => (string) ($row['bank_account'] ?? $bankAccount),
                'bank_txn_ref' => $bankTxnRef !== '' ? $bankTxnRef : (string) ($row['entry_no'] ?? ''),
                'row' => $row,
            );
        }

        // Look up an existing deposit by UTR/notes + amount + account.
        if ($bankTxnRef !== '' && $bankAccount !== '') {
            $builder = $this->db->table('finance_bc_bank_book')
                ->where('company_id', $companyId)
                ->where('bank_account', $bankAccount)
                ->where('deposit_amount', $amount)
                ->groupStart()
                    ->like('notes', $bankTxnRef)
                    ->orLike('particulars', $bankTxnRef)
                    ->orWhere('entry_no', $bankTxnRef)
                ->groupEnd()
                ->where('deleted_at', null)
                ->orderBy('id', 'DESC');
            $row = $builder->get(1)->getRowArray();
            if (!empty($row['id'])) {
                return array(
                    'success' => true,
                    'bank_book_entry_id' => (int) $row['id'],
                    'bank_account' => (string) ($row['bank_account'] ?? $bankAccount),
                    'bank_txn_ref' => $bankTxnRef,
                    'row' => $row,
                );
            }
        }

        // Controlled create of a Finance bank book deposit (still a stored txn).
        if (!empty($input['create_bank_book_entry']) && $bankAccount !== '') {
            $bankModel = new FinanceBankingCashModel();
            $save = $bankModel->saveRecord($companyId, (int) ($input['user_id'] ?? 0), 'bank', array(
                'entry_date' => (string) ($input['receipt_date'] ?? date('Y-m-d')),
                'bank_account' => $bankAccount,
                'particulars' => (string) ($input['particulars'] ?? ('Vendor refund deposit' . ($bankTxnRef !== '' ? (' UTR ' . $bankTxnRef) : ''))),
                'deposit_amount' => $amount,
                'withdrawal_amount' => 0,
                'balance_amount' => $amount,
                'status' => 'Posted',
                'notes' => 'UTR: ' . $bankTxnRef,
            ));
            if (empty($save['success'])) {
                return array('success' => false, 'message' => (string) ($save['message'] ?? 'Unable to create bank book deposit.'));
            }
            return array(
                'success' => true,
                'bank_book_entry_id' => (int) ($save['id'] ?? 0),
                'bank_account' => $bankAccount,
                'bank_txn_ref' => $bankTxnRef,
                'created' => true,
            );
        }

        return array(
            'success' => false,
            'message' => 'Actual bank receipt requires a stored Finance bank transaction (bank_book_entry_id, or matching bank book deposit, or create_bank_book_entry=1 with receiving bank account). UTR/screenshot alone is not enough.',
        );
    }

    protected function findPostedVoucherByReference(int $companyId, string $referenceNo): array
    {
        if ($referenceNo === '' || !$this->db->tableExists('finance_vouchers')) {
            return array();
        }
        $row = $this->db->table('finance_vouchers')
            ->where('company_id', $companyId)
            ->where('reference_no', $referenceNo)
            ->whereIn('status', array('posted', 'draft', 'approved'))
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        return is_array($row) ? $row : array();
    }

    /**
     * When posting mode is approval-first / draft-then-approve, the validator
     * must differ from the settler / reconciler for SoD.
     */
    protected function assertMakerChecker(int $companyId, int $userId, array $refund, string $action): void
    {
        $mode = strtolower($this->postingControl->getPostingMode($companyId));
        $sodOn = in_array($mode, array('approval first', 'approval_first', 'draft then approve', 'draft_then_approve'), true);
        if (!$sodOn || $userId <= 0) {
            return;
        }

        $validatedBy = (int) ($refund['validated_by'] ?? 0);
        $createdBy = (int) ($refund['created_by'] ?? 0);

        if ($action === 'convert' || $action === 'match_bank' || $action === 'reconcile') {
            if ($validatedBy > 0 && $validatedBy === $userId) {
                throw new \RuntimeException('Segregation of duties: the user who validated this refund cannot also ' . str_replace('_', ' ', $action) . ' it.');
            }
            if ($action === 'reconcile' && $createdBy > 0 && $createdBy === $userId && $validatedBy === 0) {
                throw new \RuntimeException('Segregation of duties: the creator cannot reconcile without a separate validator.');
            }
        }
    }

    protected function syncSettlementMirror(int $companyId, int $settlementId, array $refund): void
    {
        if ($settlementId <= 0 || !$this->db->tableExists('finance_vendor_return_settlements')) {
            return;
        }
        $update = array(
            'finance_refund_id' => (int) ($refund['id'] ?? 0),
            'upstream_expected_amount' => (float) ($refund['upstream_expected_amount'] ?? 0),
            'finance_calculated_amount' => (float) ($refund['calculated_total_amount'] ?? 0),
            'settlement_breakdown_json' => json_encode(array(
                'refund_id' => (int) ($refund['id'] ?? 0),
                'refund_no' => (string) ($refund['refund_no'] ?? ''),
                'refund_mode' => (string) ($refund['refund_mode'] ?? ''),
                'status' => (string) ($refund['status'] ?? ''),
                'cash_amount' => (float) ($refund['cash_amount'] ?? 0),
                'credit_amount' => (float) ($refund['credit_amount'] ?? 0),
                'vendor_credit_id' => (int) ($refund['vendor_credit_id'] ?? 0),
                'receipt_voucher_no' => (string) ($refund['receipt_voucher_no'] ?? ''),
                'recognition_voucher_no' => (string) ($refund['recognition_voucher_no'] ?? ''),
            )),
            'settlement_status' => (string) ($refund['status'] ?? 'pending'),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        $fields = $this->db->getFieldNames('finance_vendor_return_settlements');
        $filtered = array();
        foreach ($update as $k => $v) {
            if (in_array($k, $fields, true)) {
                $filtered[$k] = $v;
            }
        }
        $this->db->table('finance_vendor_return_settlements')
            ->where('id', $settlementId)
            ->where('brand_id', $companyId)
            ->update($filtered);
    }

    protected function publishCallback(string $requestKey, int $companyId, int $userId, array $refund): void
    {
        try {
            $this->callbacks->publish($requestKey, array_merge($refund, array(
                'company_id' => $companyId,
                'brand_id' => $companyId,
                'user_id' => $userId,
                'financial_status' => (string) ($refund['status'] ?? $refund['financial_status'] ?? ''),
                'reference_type' => (string) ($refund['reference_type'] ?? 'finance_vendor_refund'),
                'reference_id' => (int) ($refund['reference_id'] ?? $refund['id'] ?? 0),
                'refund_id' => (int) ($refund['id'] ?? $refund['refund_id'] ?? 0),
            )));
        } catch (\Throwable $e) {
            // API/MIR failure must not silently fall back to cross-DB SQL.
            // Record on the refund as retry_pending so operators can re-publish.
            if (!empty($refund['id'])) {
                $this->refunds->updateRefund($companyId, (int) $refund['id'], array(
                    'status' => FinanceVendorRefundModel::STATUS_RETRY_PENDING,
                    'failure_reason' => 'MIR publish failed: ' . $e->getMessage(),
                ));
            }
            log_message('error', 'Finance settlement MIR publish failed: ' . $e->getMessage());
        }
    }
}
