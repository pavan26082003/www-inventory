<?php

namespace App\Controllers\CustomerSupport;

/**
 * Automation page selection. PHP 7.4.33 compatible.
 */
class AutomationController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        if (!$this->canCustomerSupport('automation.view')
            && !$this->canCustomerSupport('macro.view')
            && !$this->canCustomerSupport('saved_view.view')
        ) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        return $this->showStaffPage('automation', 'Automation', '', array(
            'json' => 'customer-support/api/automation'
        ));
    }
}
