<?php

namespace App\Controllers\CustomerSupport;

/**
 * Customer company list and detail page selection. PHP 7.4.33 compatible.
 */
class CompanyController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        return $this->showStaffPage('customer-companies', 'Customer Companies', 'company.view', array(
            'json' => 'customer-support/api/customer-companies'
        ));
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function detail($id)
    {
        return $this->showStaffPage('customer-company-detail', 'Customer Company', 'company.view', array(
            'json' => 'customer-support/api/customer-companies/' . (int) $id
        ));
    }
}
