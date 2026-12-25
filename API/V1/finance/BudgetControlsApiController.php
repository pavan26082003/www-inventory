<?php

namespace APIs\V1\finance;

/**
 * BudgetControlsApiController
 * Finance API controller for Budget Controls.
 *
 * Uses FinanceResourceApiController; no API model is required.
 * Accepts standard Finance JSON payloads and ERP Universal request envelopes
 * where source_module/target_module communication is involved.
 */
class BudgetControlsApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'budget';
    protected $moduleLabel = 'Budget Controls';
    protected $defaultResource = 'controls';

    protected $resources = array(
        'controls' => array('table' => 'finance_budget_controls', 'label' => 'Budget Controls'),
        'departments' => array('table' => 'finance_budget_departments', 'label' => 'Budget Departments'),
        'allotments' => array('table' => 'finance_budget_allotments', 'label' => 'Budget Allotments'),
        'actuals' => array('table' => 'finance_budget_actuals', 'label' => 'Budget Actuals'),
        'approvals' => array('table' => 'finance_budget_approvals', 'label' => 'Budget Approvals'),
        'alerts' => array('table' => 'finance_budget_alerts', 'label' => 'Budget Alerts'),
    );
}
