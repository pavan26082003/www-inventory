<?php

namespace Api\V1\customerSupport;

/**
 * Canonical ticket endpoints for E-Factor module integrations.
 * Delegates to CustomerSupportApiService / TicketService.
 * PHP 7.4.33 compatible.
 */
class TicketsApiController extends CustomerSupportApiBaseController
{
    public function index()
    {
        $denied = $this->requireAuth('tickets:read');
        if ($denied) {
            return $denied;
        }

        $page = (int) $this->request->getGet('page');
        $perPage = (int) $this->request->getGet('per_page');

        $result = $this->apiService->listTickets(
            $this->auth,
            array(
                'status' => $this->request->getGet('status'),
                'priority' => $this->request->getGet('priority'),
                'source_module' => $this->request->getGet('source_module'),
                'record_type' => $this->request->getGet('record_type'),
                'product_id' => $this->request->getGet('product_id')
            ),
            $page > 0 ? $page : 1,
            $perPage > 0 ? $perPage : 25
        );

        return $this->finish('tickets.list', $result);
    }

    public function create()
    {
        $denied = $this->requireAuth('tickets:create');
        if ($denied) {
            return $denied;
        }

        $payload = $this->jsonBody();
        $idempotencyKey = $this->idempotencyKey();
        if ($idempotencyKey === '' && isset($payload['idempotency_key'])) {
            $idempotencyKey = trim((string) $payload['idempotency_key']);
        }
        $result = $this->apiService->createTicket($payload, $this->auth, $idempotencyKey);

        return $this->finish(
            'tickets.create',
            $result,
            array(
                'ticket_number' => isset($result['data']['ticket_number']) ? $result['data']['ticket_number'] : ''
            )
        );
    }

    public function show($ticketRef)
    {
        $denied = $this->requireAuth('tickets:read');
        if ($denied) {
            return $denied;
        }

        $result = $this->apiService->getTicket($ticketRef, $this->auth, false);
        return $this->finish('tickets.show', $result, array(
            'ticket_number' => (string) $ticketRef
        ));
    }

    public function summary($ticketRef)
    {
        $denied = $this->requireAuth('tickets:read');
        if ($denied) {
            return $denied;
        }

        $result = $this->apiService->getSummary($ticketRef, $this->auth);
        return $this->finish('tickets.summary', $result, array(
            'ticket_number' => (string) $ticketRef
        ));
    }

    public function conversation($ticketRef)
    {
        $denied = $this->requireAuth('tickets:read');
        if ($denied) {
            return $denied;
        }

        $result = $this->apiService->getConversation($ticketRef, $this->auth);
        return $this->finish('tickets.conversation', $result, array(
            'ticket_number' => (string) $ticketRef
        ));
    }

    public function activity($ticketRef)
    {
        $denied = $this->requireAuth('tickets:read');
        if ($denied) {
            return $denied;
        }

        $result = $this->apiService->getActivity($ticketRef, $this->auth);
        return $this->finish('tickets.activity', $result, array(
            'ticket_number' => (string) $ticketRef
        ));
    }

    public function reply($ticketRef)
    {
        $denied = $this->requireAuth('tickets:reply');
        if ($denied) {
            return $denied;
        }

        $files = $this->uploadedFiles();
        if ($this->hasRealUploads($files)) {
            $denied = $this->requireScope('tickets:attachments');
            if ($denied) {
                return $denied;
            }
        }

        $payload = $this->jsonBody();
        $message = isset($payload['message']) ? $payload['message'] : $this->request->getPost('message');
        $result = $this->apiService->addPublicReply($ticketRef, $message, $files, $this->auth, false);
        return $this->finish('tickets.reply', $result, array(
            'ticket_number' => (string) $ticketRef
        ));
    }

    public function attach($ticketRef)
    {
        $denied = $this->requireAuth('tickets:attachments');
        if ($denied) {
            return $denied;
        }

        $payload = $this->jsonBody();
        $message = isset($payload['message']) ? $payload['message'] : $this->request->getPost('message');
        $result = $this->apiService->addPublicReply($ticketRef, $message, $this->uploadedFiles(), $this->auth, true);
        return $this->finish('tickets.attach', $result, array(
            'ticket_number' => (string) $ticketRef
        ));
    }

    /**
     * Compatibility only. Not part of the standard module contract.
     * Requires tickets:internal_note.
     */
    public function internalNote($ticketRef)
    {
        $denied = $this->requireAuth('tickets:internal_note');
        if ($denied) {
            return $denied;
        }

        $payload = $this->jsonBody();
        $message = isset($payload['message']) ? $payload['message'] : $this->request->getPost('message');
        $result = $this->apiService->addInternalNote($ticketRef, $message, $this->uploadedFiles(), $this->auth);
        return $this->finish('tickets.internal_note', $result, array(
            'ticket_number' => (string) $ticketRef
        ));
    }
}
