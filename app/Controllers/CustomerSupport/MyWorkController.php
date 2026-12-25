<?php

namespace App\Controllers\CustomerSupport;

/**
 * My Work page selection. PHP 7.4.33 compatible.
 */
class MyWorkController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        return $this->showStaffPage('my-work', 'My Work', 'agent_workspace.view', array(
            'json' => 'customer-support/api/my-work'
        ));
    }
}
