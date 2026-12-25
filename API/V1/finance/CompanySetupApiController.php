<?php

namespace APIs\V1\finance;

/**
 * CompanySetupApiController
 * Finance API controller for Company Setup.
 *
 * Uses FinanceResourceApiController; no API model is required.
 * Accepts standard Finance JSON payloads and ERP Universal request envelopes
 * where source_module/target_module communication is involved.
 */
class CompanySetupApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'company-setup';
    protected $moduleLabel = 'Company Setup';
    protected $defaultResource = 'companies';

    protected $resources = array(
        'companies' => array('table' => 'finance_companies', 'label' => 'Companies'),
        'branches' => array('table' => 'finance_branches', 'label' => 'Branches'),
        'departments' => array('table' => 'finance_departments', 'label' => 'Departments'),
        'fiscal-periods' => array('table' => 'finance_fiscal_periods', 'label' => 'Fiscal Periods'),
        'settings' => array('table' => 'finance_company_settings', 'label' => 'Company Settings'),
        'users' => array('table' => 'finance_users', 'label' => 'Finance Users'),
    );
}
