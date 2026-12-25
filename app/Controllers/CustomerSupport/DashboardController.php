<?php

namespace App\Controllers\CustomerSupport;

/**
 * Dashboard page access and view selection.
 * Metrics are loaded by DashboardDataApiController. PHP 7.4.33 compatible.
 */
class DashboardController extends CustomerSupportBaseController
{
    /**
     * Module entry. Chooses a landing page and does not build dashboard data.
     *
     * @return mixed
     */
    public function entry()
    {
        if ($this->isCustomerSupportPendingSetup()) {
            return redirect()->to(site_url('customer-support/pending-setup'));
        }

        $landing = '';
        try {
            $context = $this->authorizationService->getCurrentContext();
            $person = isset($context['person']) && is_array($context['person']) ? $context['person'] : null;
            if ($person && !empty($person['id'])) {
                $prefs = (new \App\Services\CustomerSupport\PersonalSettingsService())->all((int) $person['id']);
                $landing = isset($prefs['work.landing']) ? (string) $prefs['work.landing'] : '';
            }
        } catch (\Throwable $e) {
            $landing = '';
        }

        if ($landing === 'my-work' && $this->canCustomerSupport('agent_workspace.view')) {
            return redirect()->to(site_url('customer-support/my-work'));
        }
        if ($landing === 'tickets' && $this->canCustomerSupport('ticket.view')) {
            return redirect()->to(site_url('customer-support/tickets'));
        }
        if ($this->canCustomerSupport('dashboard.view')) {
            return redirect()->to(site_url('customer-support/dashboard'));
        }
        if ($this->canCustomerSupport('ticket.view')) {
            return redirect()->to(site_url('customer-support/tickets'));
        }
        if ($this->hasActiveCustomerPortalIdentity()) {
            return redirect()->to(site_url('customer-support/portal'));
        }

        return $this->customerSupportAccessDeniedResponse();
    }

    /**
     * @return mixed
     */
    public function index()
    {
        if ($this->isCustomerSupportPendingSetup()) {
            return redirect()->to(site_url('customer-support/pending-setup'));
        }

        return $this->showStaffPage('dashboard', 'Dashboard', 'dashboard.view', array(
            'json' => 'customer-support/api/dashboard'
        ));
    }

    /**
     * Restricted Access Configuration Required screen.
     * No tickets, employees, branches, or company operational data.
     *
     * @return mixed
     */
    public function pendingSetup()
    {
        try {
            $this->ensureTenant();
        } catch (\Throwable $e) {
            $this->customerSupportPermissionFailure = $e;
            return $this->customerSupportAccessDeniedResponse();
        }

        if (!$this->isCustomerSupportPendingSetup()) {
            return redirect()->to(site_url('customer-support/'));
        }

        return $this->customerSupportPendingSetupResponse();
    }
}
