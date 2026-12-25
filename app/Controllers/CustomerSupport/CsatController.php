<?php

namespace App\Controllers\CustomerSupport;

/**
 * Customer Happiness page selection. PHP 7.4.33 compatible.
 */
class CsatController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        if (!$this->canCustomerSupport('csat.view')
            && !$this->canCustomerSupport('csat.manage')
            && !$this->canCustomerSupport('csat.report')
            && !$this->canCustomerSupport('csat.follow_up')
        ) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        return $this->showStaffPage('csat', 'Customer Happiness', '', array(
            'json' => 'customer-support/api/happiness'
        ));
    }
}
