<?php

namespace App\Controllers\CustomerSupport;

/**
 * Administration page selection. PHP 7.4.33 compatible.
 */
class AdministrationController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        if (!$this->canOpenAdmin()) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        $requested = trim((string) $this->request->getGet('section'));
        if ($requested === 'general') {
            return redirect()->to(site_url('customer-support/settings'));
        }
        if ($requested === 'tickets') {
            return redirect()->to(site_url('customer-support/settings/tickets'));
        }

        $moduleRedirects = array(
            'email' => 'customer-support/email',
            'sla' => 'customer-support/sla',
            'automation' => 'customer-support/automation',
            'knowledge' => 'customer-support/knowledge',
            'csat' => 'customer-support/happiness',
            'integrations' => 'customer-support/integrations'
        );
        if (isset($moduleRedirects[$requested])) {
            return redirect()->to(site_url($moduleRedirects[$requested]));
        }

        return $this->showStaffPage('administration', 'Administration', '', array(
            'json' => 'customer-support/api/administration'
        ));
    }

    /**
     * @return bool
     */
    protected function canOpenAdmin()
    {
        return $this->canCustomerSupport('admin.settings.view')
            || $this->canCustomerSupport('admin.health.view')
            || $this->canCustomerSupport('admin.audit.view')
            || $this->canCustomerSupport('admin.settings.manage')
            || $this->canCustomerSupport('admin.maintenance')
            || $this->canCustomerSupport('notification.admin');
    }
}
