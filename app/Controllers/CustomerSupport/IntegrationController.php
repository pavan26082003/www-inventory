<?php

namespace App\Controllers\CustomerSupport;

/**
 * Integration management page selection. PHP 7.4.33 compatible.
 */
class IntegrationController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        if ($deny = $this->requireIntegrationsAccess()) {
            return $deny;
        }

        if ($this->isCustomerSupportPendingSetup()) {
            return redirect()->to(site_url('customer-support/pending-setup'));
        }

        // SPA shell + JSON hydrate. One-time secrets arrive via flash after
        // create/rotate redirects, or via JSON from the rotate XHR path.
        $endpoint = site_url('customer-support/api/integrations');
        $query = (string) $this->request->getUri()->getQuery();
        if ($query !== '') {
            $endpoint .= '?' . $query;
        }

        return $this->renderCustomerSupportPage('integrations', 'Integrations', array(
            'csJsonEndpoint' => $endpoint,
            'issuedSecret' => (string) (session()->getFlashdata('cs_integration_secret') ?: ''),
            'issuedClientKey' => (string) (session()->getFlashdata('cs_integration_client_key') ?: '')
        ));
    }

    /**
     * Dedicated E-Factor module mapping page.
     *
     * @return mixed
     */
    public function moduleMapping()
    {
        if ($deny = $this->requireIntegrationsAccess()) {
            return $deny;
        }

        return $this->showStaffPage(
            'integrations-module-mapping',
            'E-Factor Module Mapping',
            '',
            array('json' => 'customer-support/api/integrations')
        );
    }

    /**
     * Dedicated recent API requests page.
     *
     * @return mixed
     */
    public function recentRequests()
    {
        if ($deny = $this->requireIntegrationsAccess()) {
            return $deny;
        }

        return $this->showStaffPage(
            'integrations-recent-requests',
            'Recent API Requests',
            '',
            array('json' => 'customer-support/api/integrations')
        );
    }

    /**
     * Backward-compatible combined legacy entry → module mapping.
     *
     * @return mixed
     */
    public function legacy()
    {
        return redirect()->to(site_url('customer-support/integrations/module-mapping'));
    }

    /**
     * Integrations pages share the same permission gate.
     * Unauthorized users get a genuine access-denied response — never Dashboard.
     *
     * @return mixed|null
     */
    protected function requireIntegrationsAccess()
    {
        if ($this->canCustomerSupport('integration.view') || $this->canCustomerSupport('integration.manage')) {
            return null;
        }

        return $this->customerSupportAccessDeniedResponse(
            'INTEGRATION_ACCESS_DENIED',
            'You do not have permission to view Customer Support integrations.'
        );
    }
}
