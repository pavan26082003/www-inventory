<?php

namespace App\Controllers\CustomerSupport;

/**
 * Email channel page selection. PHP 7.4.33 compatible.
 */
class EmailController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        return $this->showStaffPage('email-channel', 'Email', 'email.view', array(
            'json' => 'customer-support/api/email'
        ));
    }
}
