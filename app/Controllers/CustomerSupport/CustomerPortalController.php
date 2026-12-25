<?php

namespace App\Controllers\CustomerSupport;

/**
 * Customer Portal page shell.
 *
 * Business records are loaded by the portal JSON API.
 * PHP 7.4.33 compatible.
 */
class CustomerPortalController extends \Api\V1\customerSupport\PortalApiController
{
    public function index()
    {
        return $this->dashboard();
    }

    public function dashboard()
    {
        return $this->portalShell('dashboard', 'Support Home', 'customer-support/api/portal/dashboard');
    }

    public function tickets()
    {
        return $this->portalShell('tickets', 'My Tickets', 'customer-support/api/portal/tickets');
    }

    public function createTicketForm()
    {
        return $this->portalShell('create-ticket', 'Create Ticket', 'customer-support/api/portal/tickets/create');
    }

    public function ticketDetail($ticketId)
    {
        return $this->portalShell(
            'ticket-detail',
            'Ticket',
            'customer-support/api/portal/tickets/' . rawurlencode((string) $ticketId)
        );
    }

    public function companyUsers()
    {
        return $this->portalShell('company-users', 'Company Users', 'customer-support/api/portal/company-users');
    }

    protected function portalShell($page, $title, $endpoint)
    {
        try {
            $query = trim((string) $this->request->getServer('QUERY_STRING'));

            return $this->renderPortal($page, $title, array(
                'portalJsonEndpoint' => site_url($endpoint) . ($query !== '' ? '?' . $query : '')
            ));
        } catch (\Throwable $e) {
            if ($e->getMessage() === 'Choose a customer account before opening Customer Support.') {
                return redirect()->to(site_url('customer-support/portal/select-account'));
            }

            // Staff Factor users without a portal identity mapping get a clear deny, not a 500.
            return $this->response
                ->setStatusCode(403)
                ->setBody($e->getMessage());
        }
    }
}
