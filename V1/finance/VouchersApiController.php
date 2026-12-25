<?php

namespace Api\V1\finance;

/**
 * VouchersApiController
 * Finance API controller for Vouchers.
 *
 * Uses FinanceResourceApiController; no API model is required.
 * Accepts standard Finance JSON payloads and ERP Universal request envelopes
 * where source_module/target_module communication is involved.
 */
class VouchersApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'vouchers';
    protected $moduleLabel = 'Vouchers';
    protected $defaultResource = 'vouchers';

    protected $resources = array(
        'vouchers' => array('table' => 'finance_vouchers', 'label' => 'Voucher Headers'),
        'lines' => array('table' => 'finance_voucher_lines', 'label' => 'Voucher Lines'),
        'accounts' => array('table' => 'finance_voucher_accounts', 'label' => 'Voucher Accounts'),
        'tax-lines' => array('table' => 'finance_voucher_tax_lines', 'label' => 'Voucher Tax Lines'),
        'series' => array('table' => 'finance_voucher_series', 'label' => 'Voucher Series'),
        'imports' => array('table' => 'finance_voucher_imports', 'label' => 'Voucher Imports'),
        'import-rows' => array('table' => 'finance_voucher_import_rows', 'label' => 'Voucher Import Rows'),
    );
}
