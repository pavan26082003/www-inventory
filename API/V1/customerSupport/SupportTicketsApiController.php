<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\TeamService;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class SupportTicketsApiController extends CustomerSupportController
{

    public function quickSearch()
    {
        $canTickets = $this->canCustomerSupport('ticket.view');
        $canCustomers = $this->canCustomerSupport('customer.view');
        if (!$canTickets && !$canCustomers) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'ok' => false,
                'message' => 'Search is not permitted for this role.'
            ));
        }

        $q = trim((string) $this->request->getGet('q'));
        if (strlen($q) < 2) {
            return $this->response->setJSON(array(
                'ok' => true,
                'q' => $q,
                'tickets' => array(),
                'customers' => array()
            ));
        }

        try {
            $this->requireCustomerSupportBrandId();
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'ok' => false,
                'message' => 'Brand context is required for search.'
            ));
        }

        $brandId = (int) \App\Services\CustomerSupport\BrandContext::current()->getBrandId();
        $like = '%' . $q . '%';
        $tickets = array();
        $customers = array();

        if ($canTickets) {
            try {
                $ticketModel = new \App\Models\CustomerSupport\TicketModel();
                $scope = (new \App\Services\CustomerSupport\AuthorizationService())
                    ->getTicketScopeContext();
                $searchBranch = null;
                try {
                    $searchBranch = \App\Services\CustomerSupport\BranchScopeContext::current()->getBranchId();
                } catch (\Throwable $e) {
                    $searchBranch = null;
                }
                $rows = $ticketModel->searchHeaderTickets($brandId, $q, $scope, $searchBranch, 8);

                foreach ($rows as $row) {
                    $number = isset($row['ticket_number']) ? (string) $row['ticket_number'] : '';
                    if ($number === '') {
                        continue;
                    }
                    $tickets[] = array(
                        'type' => 'ticket',
                        'label' => $number,
                        'detail' => trim(
                            (isset($row['subject']) ? (string) $row['subject'] : '')
                            . ' · '
                            . (isset($row['status']) ? (string) $row['status'] : '')
                        ),
                        'url' => site_url('customer-support/tickets/' . rawurlencode($number))
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'Customer Support quickSearch tickets: ' . $e->getMessage());
            }
        }

        if ($canCustomers) {
            try {
                $rows = (new \App\Models\CustomerSupport\CustomerModel())
                    ->searchHeaderCustomers($brandId, $q, 8);

                foreach ($rows as $row) {
                    $id = isset($row['id']) ? (int) $row['id'] : 0;
                    if ($id <= 0) {
                        continue;
                    }
                    $customers[] = array(
                        'type' => 'customer',
                        'label' => isset($row['name']) ? (string) $row['name'] : ('Customer #' . $id),
                        'detail' => trim(
                            (isset($row['customer_code']) ? (string) $row['customer_code'] : '')
                            . (isset($row['email']) && $row['email'] !== '' ? ' · ' . $row['email'] : '')
                        ),
                        'url' => site_url('customer-support/customers/' . $id)
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'Customer Support quickSearch customers: ' . $e->getMessage());
            }
        }

        return $this->response->setJSON(array(
            'ok' => true,
            'q' => $q,
            'tickets' => $tickets,
            'customers' => $customers
        ));
    }

    public function createTicket()
    {
        if (!$this->canCustomerSupport('ticket.create')) {
            return redirect()->to(site_url('customer-support/tickets'))
                ->with('customer_support_error', 'Access denied.');
        }


        if (!$this->isPostRequest()) {

            return redirect()->to(
                site_url(
                    'customer-support/tickets'
                )
            );
        }

        try {

            $this->requireCustomerSupportBrandId();

            $ticketService =
                new TicketService();

            $result =
                $ticketService->createTicket(
                    array(
                        'customer_id' =>
                            $this->request->getPost(
                                'customer_id'
                            ),

                        'product_id' =>
                            $this->request->getPost(
                                'product_id'
                            ),

                        'subject' =>
                            $this->request->getPost(
                                'subject'
                            ),

                        'description' =>
                            $this->request->getPost(
                                'description'
                            ),

                        'priority' =>
                            $this->request->getPost(
                                'priority'
                            ),

                        'source' =>
                            $this->request->getPost(
                                'source'
                            )
                    )
                );

            if (
                empty(
                    $result['success']
                )
            ) {

                return redirect()
                    ->to(
                        site_url(
                            'customer-support/tickets'
                        )
                    )
                    ->with(
                        'customer_support_error',
                        isset(
                            $result['message']
                        )
                            ? $result['message']
                            : 'Ticket could not be created.'
                    );
            }

            if (
                empty(
                    $result['ticket_number']
                )
            ) {

                return redirect()
                    ->to(
                        site_url(
                            'customer-support/tickets'
                        )
                    )
                    ->with(
                        'customer_support_error',
                        'Ticket was created but no ticket number was returned.'
                    );
            }

            return redirect()
                ->to(
                    site_url(
                        'customer-support/tickets/'
                        . $result[
                            'ticket_number'
                        ]
                    )
                )
                ->with(
                    'customer_support_success',
                    isset(
                        $result['message']
                    )
                        ? $result['message']
                        : 'Ticket created successfully.'
                );

        } catch (\Throwable $e) {

            log_message(
                'error',
                'Customer Support Create Ticket Error: '
                . $e->getMessage()
                . ' | File: '
                . $e->getFile()
                . ' | Line: '
                . $e->getLine()
            );

            return redirect()
                ->to(
                    site_url(
                        'customer-support/tickets'
                    )
                )
                ->with(
                    'customer_support_error',
                    'Ticket could not be created because the Customer Support context or database is unavailable.'
                );
        }
    }

    public function assignTicket($ticketId)
    {
        if (
            !$this->canCustomerSupport('ticket.assign')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }


        if (!$this->isPostRequest()) {

            return redirect()->to(
                $this->ticketUrl(
                    $ticketId
                )
            );
        }

        $teamId =
            $this->postString(
                'team_id'
            );

        $memberId =
            $this->postString(
                'member_id'
            );

        if (
            $teamId === ''
            ||
            $memberId === ''
        ) {

            return $this->ticketRedirect(
                $ticketId,
                'customer_support_error',
                'Please select a support team and agent.'
            );
        }

        $assignmentService =
            new AssignmentService();

        $result =
            $assignmentService
                ->manualAssignTicket(
                    $ticketId,
                    $teamId,
                    $memberId
                );

        return $this->assignmentRedirect(
            $ticketId,
            $result,
            'Ticket assigned successfully.',
            'Ticket could not be assigned.'
        );
    }

    public function autoAssignTicket($ticketId)
    {
        if (
            !$this->canCustomerSupport('ticket.auto_assign')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }


        if (!$this->isPostRequest()) {

            return redirect()->to(
                $this->ticketUrl(
                    $ticketId
                )
            );
        }

        $teamId =
            $this->postString(
                'team_id'
            );

        $assignmentRule =
            $this->postString(
                'assignment_rule'
            );

        if ($assignmentRule === '') {

            $assignmentRule =
                'least_open';
        }

        /*
         * Try ticket's existing team
         * when no team was explicitly posted.
         */
        if ($teamId === '') {

            try {

                $this->requireCustomerSupportBrandId();

                $ticketService =
                    new TicketService();

                $ticket =
                    $ticketService->getTicketById(
                        $ticketId
                    );

                if (
                    !empty(
                        $ticket['team']
                    )
                    &&
                    $ticket['team']
                        !== 'Unassigned'
                ) {

                    $teamService =
                        new TeamService();

                    $availableTeams =
                        $teamService
                            ->getAssignmentCatalog();
                    $availableTeams =
                        isset($availableTeams['teams'])
                            ? $availableTeams['teams']
                            : array();

                    foreach (
                        $availableTeams
                        as $team
                    ) {

                        if (
                            isset(
                                $team['name'],
                                $team['id']
                            )
                            &&
                            $team['name']
                                === $ticket['team']
                        ) {

                            $teamId =
                                (string)
                                $team['id'];

                            break;
                        }
                    }
                }

            } catch (\Throwable $e) {

                log_message(
                    'error',
                    'Customer Support Auto Assignment Context Error: '
                    . $e->getMessage()
                );
            }
        }

        if ($teamId === '') {

            return $this->ticketRedirect(
                $ticketId,
                'customer_support_error',
                'A support team is required for automatic assignment.'
            );
        }

        $assignmentService =
            new AssignmentService();

        $result =
            $assignmentService
                ->autoAssignTicket(
                    $ticketId,
                    $teamId,
                    $assignmentRule
                );

        return $this->assignmentRedirect(
            $ticketId,
            $result,
            'Ticket automatically assigned successfully.',
            'Automatic assignment failed.'
        );
    }

    public function reassignTicket($ticketId)
    {
        if (
            !$this->canCustomerSupport('ticket.reassign')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }


        if (!$this->isPostRequest()) {

            return redirect()->to(
                $this->ticketUrl(
                    $ticketId
                )
            );
        }

        $teamId =
            $this->postString(
                'team_id'
            );

        $memberId =
            $this->postString(
                'member_id'
            );

        if (
            $teamId === ''
            ||
            $memberId === ''
        ) {

            return $this->ticketRedirect(
                $ticketId,
                'customer_support_error',
                'Please select a support team and agent.'
            );
        }

        $assignmentService =
            new AssignmentService();

        $result =
            $assignmentService
                ->reassignTicket(
                    $ticketId,
                    $teamId,
                    $memberId
                );

        return $this->assignmentRedirect(
            $ticketId,
            $result,
            'Ticket reassigned successfully.',
            'Ticket could not be reassigned.'
        );
    }

    public function unassignTicket($ticketId)
    {
        if (
            !$this->canCustomerSupport('ticket.unassign')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }


        if (!$this->isPostRequest()) {

            return redirect()->to(
                $this->ticketUrl(
                    $ticketId
                )
            );
        }

        $assignmentService =
            new AssignmentService();

        $result =
            $assignmentService
                ->unassignTicket(
                    $ticketId
                );

        return $this->assignmentRedirect(
            $ticketId,
            $result,
            'Ticket unassigned successfully.',
            'Ticket could not be unassigned.'
        );
    }

    public function escalateTicket($ticketId)
    {
        if (
            !$this->canCustomerSupport('ticket.escalate')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }

        if (!$this->isPostRequest()) {
            return redirect()->to(
                $this->ticketUrl($ticketId)
            );
        }

        $this->requireCustomerSupportBrandId();

        $result = (new \App\Services\CustomerSupport\SupportEscalationService())
            ->escalate(
                $ticketId,
                array(
                    'team_id' => $this->postString('team_id'),
                    'member_id' => $this->postString('member_id'),
                    'mode' => $this->postString('mode'),
                    'reason' => $this->postString('reason'),
                    'expected_person_id' => $this->postString('expected_person_id'),
                    'expected_team_id' => $this->postString('expected_team_id')
                )
            );

        return $this->assignmentRedirect(
            $ticketId,
            $result,
            'Ticket escalated successfully.',
            'Ticket could not be escalated.'
        );
    }

    public function changeTicketStatus($ticketId)
    {
        if (
            !$this->canCustomerSupport('ticket.change_status')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }


        if (!$this->isPostRequest()) {
            return redirect()->to(
                $this->ticketUrl($ticketId)
            );
        }

        try {
            $this->requireCustomerSupportBrandId();

            $toStatus = $this->postString('to_status');
            $reason = $this->postString('reason');

            $lifecycleService = new TicketLifecycleService();

            $result = $lifecycleService->changeStatus(
                $ticketId,
                $toStatus,
                $reason
            );

            return $this->ticketRedirect(
                $ticketId,
                'customer_support_success',
                isset($result['message'])
                    ? $result['message']
                    : 'Ticket status updated successfully.'
            );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Ticket Status Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
                . ' | File: '
                . $e->getFile()
                . ' | Line: '
                . $e->getLine()
            );

            return $this->ticketRedirect(
                $ticketId,
                'customer_support_error',
                $e->getMessage()
            );
        }
    }

    public function resolveTicket($ticketId)
    {
        if (
            !$this->canCustomerSupport('ticket.resolve')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }


        if (!$this->isPostRequest()) {
            return redirect()->to(
                $this->ticketUrl($ticketId)
            );
        }

        try {
            $this->requireCustomerSupportBrandId();

            $resolutionNote = $this->postString('reason');

            $lifecycleService = new TicketLifecycleService();

            $result = $lifecycleService->resolveTicket(
                $ticketId,
                $resolutionNote
            );

            return $this->ticketRedirect(
                $ticketId,
                'customer_support_success',
                isset($result['message'])
                    ? $result['message']
                    : 'Ticket resolved successfully.'
            );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Resolve Ticket Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
            );

            return $this->ticketRedirect(
                $ticketId,
                'customer_support_error',
                $e->getMessage()
            );
        }
    }

    public function closeTicket($ticketId)
    {
        if (
            !$this->canCustomerSupport('ticket.close')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }


        if (!$this->isPostRequest()) {
            return redirect()->to(
                $this->ticketUrl($ticketId)
            );
        }

        try {
            $this->requireCustomerSupportBrandId();

            $reason = $this->postString('reason');

            $lifecycleService = new TicketLifecycleService();

            $result = $lifecycleService->closeTicket(
                $ticketId,
                $reason
            );

            return $this->ticketRedirect(
                $ticketId,
                'customer_support_success',
                isset($result['message'])
                    ? $result['message']
                    : 'Ticket closed successfully.'
            );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Close Ticket Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
            );

            return $this->ticketRedirect(
                $ticketId,
                'customer_support_error',
                $e->getMessage()
            );
        }
    }

    public function reopenTicket($ticketId)
    {
        if (
            !$this->canCustomerSupport('ticket.reopen')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }


        if (!$this->isPostRequest()) {
            return redirect()->to(
                $this->ticketUrl($ticketId)
            );
        }

        try {
            $this->requireCustomerSupportBrandId();

            $reason = $this->postString('reason');

            $lifecycleService = new TicketLifecycleService();

            $result = $lifecycleService->reopenTicket(
                $ticketId,
                $reason
            );

            return $this->ticketRedirect(
                $ticketId,
                'customer_support_success',
                isset($result['message'])
                    ? $result['message']
                    : 'Ticket reopened successfully.'
            );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Reopen Ticket Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
            );

            return $this->ticketRedirect(
                $ticketId,
                'customer_support_error',
                $e->getMessage()
            );
        }
    }

    public function replyTicket($ticketId)
    {
        if (
            !$this->canCustomerSupport('ticket.reply')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }


        if (
            strtolower(
                $this->request
                    ->getMethod()
            ) !== 'post'
        ) {
            return redirect()->to(
                site_url(
                    'customer-support/tickets/'
                    . $ticketId
                )
            );
        }

        try {
            $this->requireCustomerSupportBrandId();

            $message =
                trim(
                    (string)
                    $this->request
                        ->getPost(
                            'message'
                        )
                );

            $files =
                $this->request
                    ->getFiles();

            $attachments =
                isset(
                    $files['attachments']
                )
                    ? $files['attachments']
                    : array();

            if (!$this->canCustomerSupport('ticket.attach')) {
                $attachmentChecker =
                    new TicketAttachmentService();

                if (!empty($attachmentChecker->normalizeFiles($attachments))) {
                    return $this->ticketRedirect(
                        $ticketId,
                        'customer_support_error',
                        'Access denied. Your role cannot upload ticket attachments.'
                    );
                }
            }

            $ticketService =
                new TicketService();

            $result =
                $ticketService
                    ->addReply(
                        $ticketId,
                        $message,
                        $attachments
                    );

            $attachmentCount =
                (
                    isset(
                        $result['attachments']
                    )
                    &&
                    is_array(
                        $result['attachments']
                    )
                )
                    ? count(
                        $result['attachments']
                    )
                    : 0;

            $successMessage =
                $attachmentCount > 0
                    ? (
                        'Reply added successfully with '
                        . $attachmentCount
                        . ' attachment'
                        . (
                            $attachmentCount === 1
                                ? '.'
                                : 's.'
                        )
                    )
                    : 'Reply added successfully.';

            return redirect()
                ->to(
                    site_url(
                        'customer-support/tickets/'
                        . $ticketId
                    )
                )
                ->with(
                    'customer_support_success',
                    $successMessage
                );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Reply Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
                . ' | File: '
                . $e->getFile()
                . ' | Line: '
                . $e->getLine()
            );

            return redirect()
                ->to(
                    site_url(
                        'customer-support/tickets/'
                        . $ticketId
                    )
                )
                ->with(
                    'customer_support_error',
                    $e->getMessage()
                );
        }
    }

    public function addInternalNote($ticketId)
    {
        if (
            !$this->canCustomerSupport('ticket.internal_note')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }


        if (
            strtolower(
                $this->request
                    ->getMethod()
            ) !== 'post'
        ) {
            return redirect()->to(
                site_url(
                    'customer-support/tickets/'
                    . $ticketId
                )
            );
        }

        try {
            $this->requireCustomerSupportBrandId();

            $message =
                trim(
                    (string)
                    $this->request
                        ->getPost(
                            'message'
                        )
                );

            $files =
                $this->request
                    ->getFiles();

            $attachments =
                isset(
                    $files['attachments']
                )
                    ? $files['attachments']
                    : array();

            if (!$this->canCustomerSupport('ticket.attach')) {
                $attachmentChecker =
                    new TicketAttachmentService();

                if (!empty($attachmentChecker->normalizeFiles($attachments))) {
                    return $this->ticketRedirect(
                        $ticketId,
                        'customer_support_error',
                        'Access denied. Your role cannot upload ticket attachments.'
                    );
                }
            }

            $ticketService =
                new TicketService();

            $result =
                $ticketService
                    ->addInternalNote(
                        $ticketId,
                        $message,
                        $attachments
                    );

            $attachmentCount =
                (
                    isset(
                        $result['attachments']
                    )
                    &&
                    is_array(
                        $result['attachments']
                    )
                )
                    ? count(
                        $result['attachments']
                    )
                    : 0;

            $successMessage =
                $attachmentCount > 0
                    ? (
                        'Internal note added successfully with '
                        . $attachmentCount
                        . ' support-only attachment'
                        . (
                            $attachmentCount === 1
                                ? '.'
                                : 's.'
                        )
                    )
                    : 'Internal note added successfully.';

            return redirect()
                ->to(
                    site_url(
                        'customer-support/tickets/'
                        . $ticketId
                    )
                )
                ->with(
                    'customer_support_success',
                    $successMessage
                );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Internal Note Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
                . ' | File: '
                . $e->getFile()
                . ' | Line: '
                . $e->getLine()
            );

            return redirect()
                ->to(
                    site_url(
                        'customer-support/tickets/'
                        . $ticketId
                    )
                )
                ->with(
                    'customer_support_error',
                    $e->getMessage()
                );
        }
    }

    public function viewTicketAttachment(
        $ticketId,
        $attachmentId
    ) {
        if (
            !$this->canCustomerSupport('ticket.view')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }


        try {
            $this->requireCustomerSupportBrandId();

            $attachmentService =
                new TicketAttachmentService();

            $attachment =
                $attachmentService
                    ->getAuthorizedAttachment(
                        $ticketId,
                        $attachmentId,
                        true
                    );

            if (!$attachment) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                    'Attachment not found.'
                );
            }

            if (
                !empty($attachment['is_internal'])
                && !$this->canCustomerSupport('ticket.view_internal_note')
            ) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                    'Attachment not found.'
                );
            }

            return $this->attachmentFileResponse(
                $attachment,
                false
            );

        } catch (
            \CodeIgniter\Exceptions\PageNotFoundException $e
        ) {
            throw $e;

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Attachment View Error ['
                . $ticketId
                . ' / '
                . $attachmentId
                . ']: '
                . $e->getMessage()
            );

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Attachment not found.'
            );
        }
    }

    public function downloadTicketAttachment(
        $ticketId,
        $attachmentId
    ) {
        if (
            !$this->canCustomerSupport('ticket.view')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return $this->ticketRedirect($ticketId, 'customer_support_error', 'Access denied.');
        }


        try {
            $this->requireCustomerSupportBrandId();

            $attachmentService =
                new TicketAttachmentService();

            $attachment =
                $attachmentService
                    ->getAuthorizedAttachment(
                        $ticketId,
                        $attachmentId,
                        true
                    );

            if (!$attachment) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                    'Attachment not found.'
                );
            }

            if (
                !empty($attachment['is_internal'])
                && !$this->canCustomerSupport('ticket.view_internal_note')
            ) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                    'Attachment not found.'
                );
            }

            return $this->attachmentFileResponse(
                $attachment,
                true
            );

        } catch (
            \CodeIgniter\Exceptions\PageNotFoundException $e
        ) {
            throw $e;

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Attachment Download Error ['
                . $ticketId
                . ' / '
                . $attachmentId
                . ']: '
                . $e->getMessage()
            );

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Attachment not found.'
            );
        }
    }
}
