<?php

namespace App\Models\finance;

use CodeIgniter\Model;

class FinanceApPaymentBatchModel extends Model
{
    protected $table = 'finance_ap_payment_batches';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = array(
        'company_id', 'branch_id', 'batch_no', 'finance_party_id', 'party_id', 'procurement_vendor_id',
        'vendor_name', 'currency_code', 'currency', 'selected_invoice_total', 'advance_adjustment',
        'vendor_credit_adjustment', 'credit_adjustment', 'debit_note_adjustment', 'tds_amount',
        'retention_amount', 'rounding_adjustment', 'bank_payment_amount', 'proposed_payment_date',
        'payment_method', 'bank_ledger_id', 'priority', 'remarks', 'status', 'prepared_by',
        'submitted_by', 'submitted_at', 'approved_by', 'approved_at', 'rejected_by', 'rejected_at',
        'rejection_reason', 'banking_request_id', 'bank_payment_request_id', 'voucher_id',
        'bank_reference', 'bank_utr', 'bank_paid_at', 'bank_paid_amount', 'hold_reason',
        'cancelled_by', 'cancelled_at', 'cancellation_reason', 'reversed_by', 'reversed_at',
        'reversal_reason', 'locked_at', 'idempotency_key', 'correlation_id', 'created_at', 'updated_at',
    );
}
