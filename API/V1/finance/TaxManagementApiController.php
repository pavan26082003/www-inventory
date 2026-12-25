<?php

namespace APIs\V1\finance;

/**
 * TaxManagementApiController
 * Finance API controller for Tax Management.
 *
 * Uses FinanceResourceApiController; no API model is required.
 * Accepts standard Finance JSON payloads and ERP Universal request envelopes
 * where source_module/target_module communication is involved.
 */
class TaxManagementApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'tax';
    protected $moduleLabel = 'Tax Management';
    protected $defaultResource = 'statutory-rules';

    protected $resources = array(
        'statutory-rules' => array('table' => 'finance_tax_statutory_rules', 'label' => 'Statutory Rules'),
        'gst-input' => array('table' => 'finance_tax_gst_input', 'label' => 'GST Input'),
        'gst-output' => array('table' => 'finance_tax_gst_output', 'label' => 'GST Output'),
        'returns' => array('table' => 'finance_tax_returns', 'label' => 'Tax Returns'),
        'payments' => array('table' => 'finance_tax_payments', 'label' => 'Tax Payments'),
        'tds-tcs' => array('table' => 'finance_tax_tds_tcs', 'label' => 'TDS/TCS'),
        'compliance-calendar' => array('table' => 'finance_tax_compliance_calendar', 'label' => 'Compliance Calendar'),
    );
}
