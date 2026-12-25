<?php

namespace App\Controllers\CustomerSupport;

/**
 * Ticket list and ticket detail page selection.
 * PHP 7.4.33 compatible.
 */
class TicketController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        return $this->showStaffPage('tickets', 'Tickets', 'ticket.view', array(
            'json' => 'customer-support/api/tickets'
        ));
    }

    /**
     * @param string $ticketNumber
     * @return mixed
     */
    public function detail($ticketNumber)
    {
        return $this->showStaffPage('ticket-detail', 'Ticket', 'ticket.view', array(
            'json' => 'customer-support/api/tickets/' . rawurlencode((string) $ticketNumber)
        ));
    }
}
