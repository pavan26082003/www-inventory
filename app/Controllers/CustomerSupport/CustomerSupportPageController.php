<?php

namespace App\Controllers\CustomerSupport;

use Api\V1\customerSupport\CustomerSupportBaseController;

/**
 * Customer Support page shell.
 *
 * Opens the HTML layout and tells the browser which authenticated
 * API/V1 endpoint to load. It does not query tickets, customers,
 * products or other business tables.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerSupportPageController extends CustomerSupportBaseController
{
    /**
     * Staff page shell. The URL after customer-support/ selects the API.
     *
     * @return mixed
     */
    public function open()
    {
        $suffix = $this->suffix();
        $nav = $this->navigation($suffix);
        if ($nav['permission'] !== '' && !$this->canCustomerSupport($nav['permission'])) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        $query = (string) $this->request->getUri()->getQuery();
        if ($suffix === 'products') {
            return $this->renderCustomerSupportPage($nav['page'], $nav['title'], array(
                'csJsonEndpoint' => site_url('customer-support/api/products')
            ));
        }

        // Integrations shell pages SSR their views and load JSON data.
        // Do not use the HTML-fragment api/ui transport (unknown subpaths 404 there
        // and must never fall back to Dashboard markup).
        if ($suffix === 'integrations'
            || $suffix === 'integrations/module-mapping'
            || $suffix === 'integrations/recent-requests'
            || $suffix === 'integrations/legacy'
        ) {
            $endpoint = site_url('customer-support/api/integrations');
            if ($query !== '') {
                $endpoint .= '?' . $query;
            }

            return $this->renderCustomerSupportPage($nav['page'], $nav['title'], array(
                'csJsonEndpoint' => $endpoint
            ));
        }

        if ($nav['page'] === 'page-unavailable') {
            return $this->renderCustomerSupportPage($nav['page'], $nav['title'], array());
        }

        $endpoint = site_url('customer-support/api/ui/' . $suffix);
        if ($query !== '') {
            $endpoint .= '?' . $query;
        }

        return $this->renderCustomerSupportPage($nav['page'], $nav['title'], array(
            'csApiEndpoint' => $endpoint
        ));
    }

    /**
     * Module entry. Navigation only: never builds the dashboard dataset.
     *
     * @return mixed
     */
    public function entry()
    {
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
     * @return string
     */
    protected function suffix()
    {
        $path = trim((string) $this->request->getUri()->getPath(), '/');
        $path = preg_replace('#^index\.php/#', '', $path);
        $marker = 'customer-support/';
        $pos = strpos($path, $marker);
        if ($pos === false) {
            return '';
        }

        return trim(substr($path, $pos + strlen($marker)), '/');
    }

    /**
     * @param string $suffix
     * @return array
     */
    protected function navigation($suffix)
    {
        $rules = array(
            array('~^dashboard$~', 'dashboard', 'Dashboard', 'dashboard.view'),
            array('~^my-work$~', 'my-work', 'My Work', 'agent_workspace.view'),
            array('~^tickets$~', 'tickets', 'Tickets', 'ticket.view'),
            array('~^tickets/[^/]+$~', 'ticket-detail', 'Ticket', 'ticket.view'),
            array('~^customers$~', 'customers', 'Customers', 'customer.view'),
            array('~^customers/view/\d+$~', 'customer-detail', 'Customer', 'customer.view'),
            array('~^customer-companies/page$~', 'customer-companies', 'Customer Companies', 'company.view'),
            array('~^customer-companies/view/\d+$~', 'customer-company-detail', 'Customer Company', 'company.view'),
            array('~^teams$~', 'teams', 'Teams', ''),
            array('~^teams/[^/]+/members$~', 'team-members', 'Team Members', ''),
            array('~^teams/[^/]+$~', 'team-detail', 'Team', ''),
            array('~^products$~', 'products', 'Products', 'product.view'),
            array('~^email/templates/new$~', 'email-template-editor', 'Email Template', 'email.view'),
            array('~^email/templates/\d+/edit$~', 'email-template-editor', 'Email Template', 'email.view'),
            array('~^email/templates$~', 'email-templates', 'Email Templates', 'email.view'),
            array('~^email$~', 'email-channel', 'Email', 'email.view'),
            array('~^access-control~', 'access-control', 'Access Control', ''),
            array('~^automation$~', 'automation', 'Automation', ''),
            array('~^sla$~', 'sla-management', 'SLA', ''),
            array('~^knowledge/articles/create$~', 'knowledge-article-edit', 'Knowledge Article', ''),
            array('~^knowledge/articles/\d+/edit$~', 'knowledge-article-edit', 'Knowledge Article', ''),
            array('~^knowledge/articles/\d+/preview$~', 'knowledge-article-preview', 'Knowledge Article', ''),
            array('~^knowledge$~', 'knowledge-base', 'Knowledge Base', ''),
            array('~^happiness$~', 'csat', 'Customer Happiness', ''),
            array('~^analytics$~', 'analytics', 'Analytics', ''),
            array('~^notifications$~', 'notifications', 'Notifications', ''),
            // Specific integration subpaths before the exact integrations root.
            array('~^integrations/module-mapping$~', 'integrations-module-mapping', 'E-Factor Module Mapping', ''),
            array('~^integrations/recent-requests$~', 'integrations-recent-requests', 'Recent API Requests', ''),
            array('~^integrations/legacy$~', 'integrations-module-mapping', 'E-Factor Module Mapping', ''),
            array('~^integrations$~', 'integrations', 'Integrations', ''),
            array('~^administration$~', 'administration', 'Administration', ''),
            array('~^settings~', 'settings', 'Settings', '')
        );

        foreach ($rules as $rule) {
            if (preg_match($rule[0], $suffix)) {
                return array(
                    'page' => $rule[1],
                    'title' => $rule[2],
                    'permission' => $rule[3]
                );
            }
        }

        // Unknown staff paths must not silently become Dashboard.
        return array(
            'page' => 'page-unavailable',
            'title' => 'Page unavailable',
            'permission' => ''
        );
    }
}
