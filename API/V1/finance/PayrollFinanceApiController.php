<?php

namespace APIs\V1\finance;

/**
 * PayrollFinanceApiController
 * Finance API controller for Payroll Finance.
 *
 * Uses FinanceResourceApiController; no API model is required.
 * Accepts standard Finance JSON payloads and ERP Universal request envelopes
 * where source_module/target_module communication is involved.
 */
class PayrollFinanceApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'payroll-finance';
    protected $moduleLabel = 'Payroll Finance';
    protected $defaultResource = 'payment-requests';

    protected $resources = array(
        'payment-requests' => array('table' => 'finance_hrms_payroll_payment_requests', 'label' => 'HRMS Payroll Payment Requests'),
        'config-snapshots' => array('table' => 'finance_hrms_payroll_config_snapshots', 'label' => 'Payroll Config Snapshots'),
        'salaries' => array('table' => 'finance_payroll_salaries', 'label' => 'Payroll Salaries'),
        'journals' => array('table' => 'finance_payroll_journals', 'label' => 'Payroll Journals'),
        'disbursements' => array('table' => 'finance_payroll_disbursements', 'label' => 'Payroll Disbursements'),
        'payslips' => array('table' => 'finance_payroll_payslips', 'label' => 'Payroll Payslips'),
        'statutory' => array('table' => 'finance_payroll_statutory', 'label' => 'Payroll Statutory'),
        'syncs' => array('table' => 'finance_payroll_syncs', 'label' => 'Payroll Syncs'),
    );
}
