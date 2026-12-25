<?php

namespace App\Controllers\CustomerSupport;

/**
 * Customer list and detail page selection. PHP 7.4.33 compatible.
 */
class CustomerController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        return $this->showStaffPage('customers', 'Customers', 'customer.view', array(
            'json' => 'customer-support/api/customers'
        ));
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function detail($id)
    {
        return $this->showStaffPage('customer-detail', 'Customer', 'customer.view', array(
            'json' => 'customer-support/api/customers/' . (int) $id
        ));
    }
}
