<?php

namespace App\Controllers\CustomerSupport;

/**
 * Notifications page selection. PHP 7.4.33 compatible.
 */
class NotificationsController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        if (!$this->canCustomerSupport('notification.view')) {
            return $this->denyInternalCustomerSupportAccess('notifications', 'notification.view');
        }

        return $this->showStaffPage('notifications', 'Notifications', '', array(
            'json' => 'customer-support/api/notifications'
        ));
    }
}
