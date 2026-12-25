<?php

namespace App\Controllers\CustomerSupport;

/**
 * Email template library and editor page selection. PHP 7.4.33 compatible.
 */
class EmailTemplateController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        return $this->showStaffPage('email-templates', 'Email Templates', 'email.view', array(
            'json' => 'customer-support/api/email-templates'
        ));
    }

    /**
     * @return mixed
     */
    public function create()
    {
        return $this->showStaffPage('email-template-editor', 'Email Template', 'email.view', array(
            'json' => 'customer-support/api/email-templates/new'
        ));
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function edit($id)
    {
        return $this->showStaffPage('email-template-editor', 'Email Template', 'email.view', array(
            'json' => 'customer-support/api/email-templates/' . (int) $id . '/editor'
        ));
    }
}
