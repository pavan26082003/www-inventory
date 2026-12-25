<?php

namespace Api\V1\customerSupport\Portal;

use Api\V1\customerSupport\CustomerPortalController;

/**
 * Portal session JSON. Each action repeats the existing portal authorization.
 * PHP 7.4.33 compatible.
 */
class PortalDataApiController extends CustomerPortalController
{
    public function dashboard()
    {
        return $this->respond(function () {
            return $this->dashboardPayload();
        });
    }

    public function tickets()
    {
        return $this->respond(function () {
            return $this->ticketsPayload();
        });
    }

    public function createTicket()
    {
        return $this->respond(function () {
            return $this->createTicketPayload();
        });
    }

    public function ticket($ticketId)
    {
        return $this->respond(function () use ($ticketId) {
            $payload = $this->ticketDetailPayload($ticketId);
            if ($payload === null) {
                return $this->fail('Ticket not found.', 404);
            }

            return $this->ok($payload);
        });
    }

    public function companyUsers()
    {
        return $this->respond(function () {
            return $this->companyUsersPayload();
        });
    }

    protected function respond($callback)
    {
        try {
            $result = $callback();
            if (is_object($result) && method_exists($result, 'getStatusCode')) {
                return $result;
            }

            return $this->ok($result);
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            $status = ($message === 'Choose a customer account before opening Customer Support.' || $message === 'Access denied.') ? 403 : 500;
            if ($status === 500) {
                $message = 'Unable to load the customer portal.';
            }

            return $this->fail($message, $status);
        }
    }

    protected function ok($data)
    {
        return $this->response->setJSON(array('success' => true, 'data' => $data));
    }

    protected function fail($message, $status)
    {
        return $this->response->setStatusCode($status)->setJSON(array(
            'success' => false,
            'message' => $message
        ));
    }
}
