<?php

namespace App\Controllers\CustomerSupport;

/**
 * Analytics page selection. PHP 7.4.33 compatible.
 */
class AnalyticsController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        if (!$this->canCustomerSupport('analytics.view')
            && !$this->canCustomerSupport('analytics.report')
            && !$this->canCustomerSupport('analytics.export')
            && !$this->canCustomerSupport('analytics.custom_report')
            && !$this->canCustomerSupport('analytics.admin')
        ) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }
        if (!\App\Services\CustomerSupport\FeatureFlagService::enabled('analytics')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Analytics is disabled.');
        }

        return $this->showStaffPage('analytics', 'Analytics', '', array(
            'json' => 'customer-support/api/analytics'
        ));
    }
}
