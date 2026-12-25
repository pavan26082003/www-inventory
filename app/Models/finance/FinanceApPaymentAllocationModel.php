<?php

namespace App\Models\finance;

use CodeIgniter\Model;

class FinanceApPaymentAllocationModel extends Model
{
    protected $table = 'finance_ap_payment_allocations';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = array(
        'company_id', 'payment_batch_id', 'invoice_id', 'invoice_number', 'invoice_total',
        'invoice_balance_before', 'balance_before', 'cash_allocation', 'cash_allocated_amount',
        'advance_allocation', 'advance_allocated_amount', 'credit_allocation', 'credit_allocated_amount',
        'debit_note_allocation', 'debit_note_allocated_amount', 'tds_allocation', 'tds_allocated_amount',
        'retention_allocation', 'retention_allocated_amount', 'rounding_allocated_amount',
        'total_settlement_amount', 'invoice_balance_after', 'po_id', 'po_schedule_line_id',
        'allocation_status', 'applied_at', 'reversed_at', 'reversal_at', 'created_by',
        'created_at', 'updated_at',
    );
}
