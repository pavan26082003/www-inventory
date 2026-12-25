<?php

namespace APIs\V1\finance;

/**
 * AccountsReceivableApiController
 * Finance API controller for Accounts Receivable.
 *
 * Uses FinanceResourceApiController; no API model is required.
 * Accepts standard Finance JSON payloads and ERP Universal request envelopes
 * where source_module/target_module communication is involved.
 */
class AccountsReceivableApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'ar';
    protected $moduleLabel = 'Accounts Receivable';
    protected $defaultResource = 'receivables';

    protected $resources = array(
        'receivables' => array('table' => 'finance_ar_receivables', 'label' => 'AR Receivables'),
        'invoices' => array('table' => 'finance_ar_invoices', 'label' => 'AR Invoices'),
        'sales-orders' => array('table' => 'finance_ar_sales_orders', 'label' => 'Sales Orders'),
        'customer-receipts' => array('table' => 'finance_ar_customer_receipts', 'label' => 'Customer Receipts'),
        'parties' => array('table' => 'finance_parties', 'label' => 'Parties'),
    );
}
