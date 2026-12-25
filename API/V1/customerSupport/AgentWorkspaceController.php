<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\ProductivityService;

/**
 * Build 17 My Work productivity workspace.
 * Internal only. PHP 7.4.33 compatible.
 */
class AgentWorkspaceController extends CustomerSupportBaseController
{
    public function index()
    {
        if (!$this->canCustomerSupport('agent_workspace.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();
        $payload = $this->workspacePayload();
        if ($payload === null) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Your Customer Support person profile was not found.');
        }

        return $this->customerSupportUiResponse(array_merge(array(
            'page' => 'my-work',
            'pageTitle' => 'My Work'
        ), $payload));
    }

    /**
     * @return array|null
     */
    public function workspacePayload()
    {
        $service = new ProductivityService();
        $person = $service->currentPerson();
        if (!$person || empty($person['id'])) {
            return null;
        }

        return array(
            'workspace' => $service->workspace((int) $person['id']),
            'workspace_person' => $person
        );
    }
}
