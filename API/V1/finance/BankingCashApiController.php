<?php

namespace APIs\V1\finance;

/**
 * BankingCashApiController
 * Finance API controller for Banking & Cash.
 *
 * Uses FinanceResourceApiController; no API model is required.
 * Accepts standard Finance JSON payloads and ERP Universal request envelopes
 * where source_module/target_module communication is involved.
 */
class BankingCashApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'bank';
    protected $moduleLabel = 'Banking & Cash';
    protected $defaultResource = 'payment-requests';

    protected $resources = array(
        'payment-requests' => array('table' => 'finance_bank_payment_requests', 'label' => 'Bank Payment Requests'),
        'bank-book' => array('table' => 'finance_bc_bank_book', 'label' => 'Bank Book'),
        'cash-book' => array('table' => 'finance_bc_cash_book', 'label' => 'Cash Book'),
        'fund-transfers' => array('table' => 'finance_bc_fund_transfers', 'label' => 'Fund Transfers'),
        'payment-vouchers' => array('table' => 'finance_bc_payment_vouchers', 'label' => 'Payment Vouchers'),
        'receipt-vouchers' => array('table' => 'finance_bc_receipt_vouchers', 'label' => 'Receipt Vouchers'),
        'reconciliations' => array('table' => 'finance_bc_bank_reconciliations', 'label' => 'Bank Reconciliations'),
        'statement-imports' => array('table' => 'finance_bank_statement_imports', 'label' => 'Bank Statement Imports'),
        'statement-lines' => array('table' => 'finance_bank_statement_lines', 'label' => 'Bank Statement Lines'),
    );
}
