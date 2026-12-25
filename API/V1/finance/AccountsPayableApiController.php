<?php

namespace APIs\V1\finance;

/**
 * AccountsPayableApiController
 * Finance API controller for Accounts Payable.
 *
 * Uses FinanceResourceApiController; no API model is required.
 * Accepts standard Finance JSON payloads and ERP Universal request envelopes
 * where source_module/target_module communication is involved.
 */
class AccountsPayableApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'ap';
    protected $moduleLabel = 'Accounts Payable';
    protected $defaultResource = 'payables';

    protected $resources = array(
        'payables' => array('table' => 'finance_ap_payables', 'label' => 'AP Payables'),
        'purchase-invoices' => array('table' => 'finance_ap_purchase_invoices', 'label' => 'Purchase Invoices'),
        'purchase-orders' => array('table' => 'finance_ap_purchase_orders', 'label' => 'Purchase Orders'),
        'vendor-payments' => array('table' => 'finance_ap_vendor_payments', 'label' => 'Vendor Payments'),
        'parties' => array('table' => 'finance_parties', 'label' => 'Parties'),
    );
}
