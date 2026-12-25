<?php

namespace App\Controllers\CustomerSupport;

/**
 * SLA page selection. PHP 7.4.33 compatible.
 */
class SlaController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        if (!$this->canCustomerSupport('sla.view')
            && !$this->canCustomerSupport('sla.manage')
            && !$this->canCustomerSupport('sla.report')
        ) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        return $this->showStaffPage('sla-management', 'SLA', '', array(
            'json' => 'customer-support/api/sla'
        ));
    }
}
