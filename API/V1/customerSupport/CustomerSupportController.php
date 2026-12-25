<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\AssignmentService;
use App\Services\CustomerSupport\DashboardService;
use App\Services\CustomerSupport\TeamService;
use App\Services\CustomerSupport\TicketService;
use App\Services\CustomerSupport\TicketAttachmentService;
use App\Services\CustomerSupport\TicketLifecycleService;
use App\Services\CustomerSupport\BrandContext;

/**
 * Customer Support Controller
 *
 * CodeIgniter 4
 * PHP 7.4.33 compatible.
 */
class CustomerSupportController extends CustomerSupportBaseController
{
    public function index()
    {
        return $this->resolveCustomerSupportEntry();
    }

    /**
     * Choose internal dashboard, tickets, portal, or denial for CS app entry.
     * Internal access always wins over portal identity.
     *
     * @return \CodeIgniter\HTTP\RedirectResponse|\CodeIgniter\HTTP\ResponseInterface|mixed
     */
    protected function resolveCustomerSupportEntry()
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

    public function dashboard()
    {
        if (!$this->canCustomerSupport('dashboard.view')) {
            return $this->denyInternalCustomerSupportAccess('tickets', 'ticket.view');
        }


        $dashboardService = new DashboardService();
        $request = $this->request;

        return $this->customerSupportUiResponse(
           
            array(
                'page' => 'dashboard',
                'pageTitle' => 'Dashboard',
                'dashboard' => $dashboardService->getDashboardData(array(
                    'team' => $request->getGet('team'),
                    'source' => $request->getGet('source'),
                    'status' => $request->getGet('status'),
                    'agent' => $request->getGet('agent'),
                    'range' => $request->getGet('range'),
                    'from' => $request->getGet('from'),
                    'to' => $request->getGet('to')
                ))
            )
        );
    }

    /**
     * Header global search: tickets + customers (JSON).
     * Does not change ticket/customer data — read-only lookup.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */

    /**
     * Ticket queue.
     */
public function tickets()
{
    if (!$this->canCustomerSupport('ticket.view')) {
        return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
    }


    try {

        /*
         * Tickets are database-backed.
         * Resolve tenant before loading ticket,
         * customer or product models.
         */
        $this->requireCustomerSupportBrandId();
        // Transitional view payload only; isolation uses brand_id.


        $ticketService =
            new TicketService();

        $request = $this->request;
        $ticketListQuery = array(
            'q' => trim((string) $request->getGet('q')),
            'status' => trim((string) $request->getGet('status')),
            'priority' => trim((string) $request->getGet('priority')),
            'product' => trim((string) $request->getGet('product')),
            'team' => trim((string) $request->getGet('team')),
            'agent' => trim((string) $request->getGet('agent')),
            'source' => trim((string) $request->getGet('source')),
            'source_module' => trim((string) $request->getGet('source_module')),
            'sort' => trim((string) $request->getGet('sort')),
            'dir' => trim((string) $request->getGet('dir')),
            'page' => (int) $request->getGet('page'),
            'per_page' => (int) $request->getGet('per_page')
        );
        if ($ticketListQuery['per_page'] <= 0) {
            $ticketListQuery['per_page'] = 25;
        }

        $ticketPage = $ticketService->getTicketPage($ticketListQuery);
        $tickets = $ticketPage['tickets'];
        try {
            $contextService = new \App\Services\CustomerSupport\IntegrationContextService();
            if ($contextService->isReady()) {
                $map = $contextService->mapForTickets($tickets);
                foreach ($tickets as $index => $ticket) {
                    $ticketPk = !empty($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
                    if ($ticketPk > 0 && isset($map[$ticketPk])) {
                        $tickets[$index]['source_module'] = isset($map[$ticketPk]['source_module'])
                            ? (string) $map[$ticketPk]['source_module']
                            : '';
                        $tickets[$index]['record_type'] = isset($map[$ticketPk]['record_type'])
                            ? (string) $map[$ticketPk]['record_type']
                            : '';
                    } else {
                        $tickets[$index]['source_module'] = '';
                        $tickets[$index]['record_type'] = '';
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support ticket integration map failed: ' . $e->getMessage());
        }


        return $this->customerSupportUiResponse(
           
            array(

                'page' =>
                    'tickets',

                'pageTitle' =>
                    'Tickets',

                'tickets' =>
                    $tickets,

                'ticketListQuery' =>
                    $ticketListQuery,

                'ticketListMeta' =>
                    array(
                        'total' => $ticketPage['total'],
                        'page' => $ticketPage['page'],
                        'per_page' => $ticketPage['per_page'],
                        'pages' => $ticketPage['pages']
                    ),

                'ticketStatusCounts' =>
                    $ticketPage['status_counts'],

                'ticketFilters' =>
                    $ticketService
                        ->getFilterOptions(),

                'ticketCreateOptions' =>
                    $ticketService
                        ->getCreateOptions(),

                'ticketSetupReady' =>
                    $ticketService
                        ->isReady(),

                'savedViews' =>
                    $this->canCustomerSupport('saved_view.view')
                        ? (new \App\Services\CustomerSupport\SavedViewService())
                            ->listTicketViews(
                                isset($this->login_user->id)
                                    ? (int) $this->login_user->id
                                    : null
                            )
                        : array(),


                'support_brand_id' =>
                    BrandContext::current()->getBrandId(),

                'customer_support_success' =>
                    session()->getFlashdata(
                        'customer_support_success'
                    ),

                'customer_support_error' =>
                    session()->getFlashdata(
                        'customer_support_error'
                    )
,

                'authorization' =>
                    $this->getCustomerSupportAuthorizationContext()
            )
        );

    } catch (\Throwable $e) {

        /*
         * Keep normal CodeIgniter logging.
         */
        log_message(
            'error',
            'Customer Support Tickets Page Error: '
            . $e->getMessage()
            . ' | File: '
            . $e->getFile()
            . ' | Line: '
            . $e->getLine()
        );


        /*
         * TEMPORARY LOCAL DEBUG
         *
         * This displays the exact underlying
         * exception on the Tickets page.
         *
         * Remove this detailed message before
         * production deployment.
         */
        return $this->customerSupportUiResponse(
           
            array(

                'page' =>
                    'tickets',

                'pageTitle' =>
                    'Tickets',

                'tickets' =>
                    array(),

                'ticketFilters' =>
                    array(

                        'products' =>
                            array(),

                        'teams' =>
                            array(),

                        'agents' =>
                            array(
                                'Unassigned'
                            ),

                        'priorities' =>
                            array(
                                'Critical',
                                'High',
                                'Medium',
                                'Low'
                            )
                    ),

                'ticketCreateOptions' =>
                    array(

                        'customers' =>
                            array(),

                        'products' =>
                            array(),

                        'priorities' =>
                            array(
                                'Critical',
                                'High',
                                'Medium',
                                'Low'
                            ),

                        'sources' =>
                            array(
                                'Internal',
                                'Portal',
                                'Email',
                                'Phone',
                                'Chat'
                            )
                    ),

                'ticketSetupReady' =>
                    false,


                'support_brand_id' =>
                    null,

                'customer_support_success' =>
                    null,

                /*
                 * TEMPORARY DEBUG MESSAGE
                 */
                'customer_support_error' =>
                    'DEBUG ERROR: '
                    . $e->getMessage()
                    . ' | FILE: '
                    . $e->getFile()
                    . ' | LINE: '
                    . $e->getLine()
            )
        );
    }
}

    /**
     * Create Ticket.
     */

    /**
     * Ticket Detail.
     */
    public function ticketDetail($ticketId)
    {
        try {
            return $this->customerSupportUiResponse($this->ticketDetailPayload($ticketId));
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            throw $e;
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Ticket Detail Error [' . $ticketId . ']: ' . $e->getMessage());

            return redirect()->to(site_url('customer-support/tickets'))
                ->with('customer_support_error', $e->getMessage() === 'Access denied.'
                    ? 'Access denied. This ticket is outside your data scope.'
                    : 'The requested ticket could not be loaded.');
        }
    }

    public function ticketDetailPayload($ticketId)
{
    if (
        !$this->canCustomerSupport('ticket.view')
        || !$this->authorizationService->canAccessTicket($ticketId)
    ) {
        throw new \RuntimeException('Access denied.');
    }


    try {

        $this->requireCustomerSupportBrandId();


        $ticketService =
            new TicketService();


        /*
         * Load the main ticket.
         */
        $ticket =
            $ticketService->getTicketById(
                $ticketId
            );


        if (empty($ticket)) {

            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Ticket not found.'
            );
        }


        /*
         * Continue with your existing Team /
         * Assignment code below.
         */
        $teamService =
            new TeamService();


        $assignmentCatalog =
            $teamService->getAssignmentCatalog();

        $teams =
            $assignmentCatalog['teams'];

        $teamMembers =
            $assignmentCatalog['members'];


        $assignmentService =
            new AssignmentService();


        /*
         * Central ticket lifecycle state.
         * Roles/permissions will filter these central transitions later.
         */
        $lifecycleService =
            new TicketLifecycleService();


        $lifecycle =
            $lifecycleService
                ->getTicketLifecycle(
                    $ticketId
                );

        $kbSuggestions = array();
        $kbCanUse = $this->canCustomerSupport('kb.view')
            || $this->canCustomerSupport('kb.create')
            || $this->canCustomerSupport('kb.edit');

        if ($kbCanUse) {
            try {
                $suggestionService = new \App\Services\CustomerSupport\KnowledgeSuggestionService();

                if ($suggestionService->isReady()) {
                    $kbSuggestions = $suggestionService->suggestForTicket(
                        $ticket,
                        array(
                            'include_internal' => $this->canCustomerSupport('kb.view'),
                            'limit' => 5
                        )
                    );
                }
            } catch (\Throwable $e) {
                log_message(
                    'error',
                    'Customer Support Ticket Knowledge suggestions error ['
                    . $ticketId
                    . ']: '
                    . $e->getMessage()
                );
            }
        }

        $csatTicket = null;
        if (
            $this->canCustomerSupport('csat.view')
            || $this->canCustomerSupport('csat.report')
            || $this->canCustomerSupport('csat.follow_up')
        ) {
            try {
                $csatService = new \App\Services\CustomerSupport\CsatService();
                if ($csatService->isReady()) {
                    $csatTicket = $csatService->getTicketCsatSummary($ticketId);
                }
            } catch (\Throwable $e) {
                log_message(
                    'error',
                    'Customer Support Ticket CSAT error ['
                    . $ticketId
                    . ']: '
                    . $e->getMessage()
                );
            }
        }


        $isFollowing = false;
        try {
            $productivity = new \App\Services\CustomerSupport\ProductivityService();
            $workspacePerson = $productivity->currentPerson();
            if ($workspacePerson && !empty($workspacePerson['id'])) {
                $isFollowing = $productivity->isFollowing($ticketId, (int) $workspacePerson['id']);
                $productivity->markTicketRead($ticketId, (int) $workspacePerson['id']);
            }
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support ticket productivity hook ['
                . $ticketId
                . ']: '
                . $e->getMessage()
            );
        }

        $data =
            array(

                'page' =>
                    'ticket-detail',

                'pageTitle' =>
                    $ticket['id'],

                'ticket' =>
                    $ticket,

                'teams' =>
                    $teams,

                'teamMembers' =>
                    $teamMembers,

                'assignmentRules' =>
                    $assignmentService
                        ->getAssignmentRules(),

                'assignment' =>
                    $ticketService
                        ->getTicketAssignment(
                            $ticketId
                        ),

                'assignmentHistory' =>
                    $this->canCustomerSupport(
                        'ticket.view_assignment_history'
                    )
                        ? $ticketService
                            ->getAssignmentHistory(
                                $ticketId
                            )
                        : array(),

                'lifecycle' =>
                    $lifecycle,

                'applicableMacros' =>
                    $this->canCustomerSupport('macro.apply')
                        ? (new \App\Services\CustomerSupport\MacroService())
                            ->listMacros(true)
                        : array(),

                'kbSuggestions' =>
                    $kbSuggestions,

                'kbCanUse' =>
                    $kbCanUse,

                'csatTicket' =>
                    $csatTicket,

                'isFollowing' =>
                    $isFollowing,

                'ticketAttachmentPolicy' =>
                    (new \App\Services\CustomerSupport\TicketAttachmentService())->policy(),

                'escalationContext' =>
                    $this->loadTicketEscalationContext($ticketId),

                'ticketIntegrations' =>
                    $this->loadTicketIntegrations($ticket),

                'authorization' =>
                    $this->getCustomerSupportAuthorizationContext(),

                'customer_support_success' =>
                    session()->getFlashdata(
                        'customer_support_success'
                    ),

                'customer_support_error' =>
                    session()->getFlashdata(
                        'customer_support_error'
                    )
            );


        return $data;

    } catch (
        \CodeIgniter\Exceptions\PageNotFoundException $e
    ) {

        throw $e;

    } catch (\Throwable $e) {

        log_message(
            'error',
            'Customer Support Ticket Detail Error ['
            . $ticketId
            . ']: '
            . $e->getMessage()
            . ' | File: '
            . $e->getFile()
            . ' | Line: '
            . $e->getLine()
        );


        throw $e;
    }
}

    /**
     * Assign Ticket.
     */

    /**
     * Auto Assign Ticket.
     */

    /**
     * Reassign Ticket.
     */

    /**
     * Unassign Ticket.
     */

    /**
     * Constrained L1 → L2 → L3 escalate action.
     */


    /**
     * Central Change Status action.
     */

    /**
     * Resolve Ticket.
     */

    /**
     * Close Ticket.
     */

    /**
     * Reopen Ticket.
     */


    /**
     * Add Agent Reply with optional attachments.
     */


    /**
     * Add Internal Note with optional support-only attachments.
     */


    /**
     * Secure inline attachment view for support users.
     */


    /**
     * Secure attachment download for support users.
     */


    /**
     * Build a protected inline/download file response.
     */
    protected function attachmentFileResponse(
        array $attachment,
        $forceDownload
    ) {
        $path =
            isset(
                $attachment['absolute_path']
            )
                ? (string)
                $attachment['absolute_path']
                : '';

        if (
            $path === ''
            ||
            !is_file($path)
        ) {
            throw new \RuntimeException(
                'Attachment file is unavailable.'
            );
        }

        $mimeType =
            !empty(
                $attachment['mime_type']
            )
                ? (string)
                $attachment['mime_type']
                : 'application/octet-stream';

        $fileName =
            !empty(
                $attachment['original_file_name']
            )
                ? (string)
                $attachment['original_file_name']
                : 'attachment';

        $fileName =
            str_replace(
                array(
                    "\r",
                    "\n",
                    '"'
                ),
                '',
                basename($fileName)
            );

        $content =
            file_get_contents(
                $path
            );

        if ($content === false) {
            throw new \RuntimeException(
                'Unable to read attachment file.'
            );
        }

        $disposition =
            $forceDownload
                ? 'attachment'
                : 'inline';

        return $this->response
            ->setHeader(
                'Content-Type',
                $mimeType
            )
            ->setHeader(
                'Content-Length',
                (string)
                filesize($path)
            )
            ->setHeader(
                'Content-Disposition',
                $disposition
                . '; filename="'
                . $fileName
                . '"'
            )
            ->setHeader(
                'X-Content-Type-Options',
                'nosniff'
            )
            ->setHeader(
                'Cache-Control',
                'private, no-store, max-age=0'
            )
            ->setBody(
                $content
            );
    }


    /**
     * Teams.
     */
    public function teams()
    {
        if (!$this->canCustomerSupport('team.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }


        return $this->customerSupportUiResponse(array_merge(array(
            'page' => 'teams',
            'pageTitle' => 'Teams',
            'authorization' => $this->getCustomerSupportAuthorizationContext()
        ), $this->teamsPayload()));
    }

    /**
     * @return array
     */
    public function teamsPayload()
    {
        $teamService = new TeamService();

        return array(
            'teams' => $teamService->getManagedTeams(),
            'teamFilters' => $teamService->getFilterOptions()
        );
    }

    /**
     * Create Team.
     */

    /**
     * Update Team.
     */

    /**
     * Soft-remove a support team (safe deactivate).
     * Blocks removal while the team still owns active tickets.
     *
     * @param int|string $teamId
     * @return \CodeIgniter\HTTP\RedirectResponse
     */

    /**
     * Team Detail.
     */
    public function teamDetail($teamId)
    {
        if (!$this->canCustomerSupport('team.view')) {
            return redirect()->to(site_url('customer-support/teams'))
                ->with('customer_support_error', 'Access denied.');
        }


        $payload = $this->detailPayload($teamId);

        return $this->customerSupportUiResponse(array(
            'page' => 'team-detail',
            'pageTitle' => $payload['team']['name'],
            'team' => $payload['team'],
            'authorization' => $this->getCustomerSupportAuthorizationContext()
        ));
    }

    /**
     * @param int|string $teamId
     * @return array
     */
    public function detailPayload($teamId)
    {
        $team = (new TeamService())->getTeamById($teamId, true);
        if (empty($team)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Team not found.'
            );
        }

        return array(
            'team' => $team
        );
    }

    /**
     * Team Members.
     */
    public function teamMembers($teamId)
    {
        if (!$this->canCustomerSupport('team.view')) {
            return redirect()->to(site_url('customer-support/teams'))
                ->with('customer_support_error', 'Access denied.');
        }


        $payload = $this->membersPayload($teamId);

        return $this->customerSupportUiResponse(array_merge(array(
            'page' => 'team-members',
            'pageTitle' => $payload['team']['name'] . ' Members',
            'authorization' => $this->getCustomerSupportAuthorizationContext()
        ), $payload));
    }

    /**
     * @param int|string $teamId
     * @return array
     */
    public function membersPayload($teamId)
    {
        $teamService = new TeamService();
        $team = $teamService->getTeamById($teamId);
        if (empty($team)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(
                'Team not found.'
            );
        }

        return array(
            'team' => $team,
            'members' => $teamService->getTeamMembers($teamId),
            'memberRoles' => $teamService->getMemberRoles(),
            'memberStatuses' => $teamService->getMemberStatuses(),
            'skillOptions' => $teamService->getSkillOptions(),
            'availableMemberUsers' => $teamService->getAvailableMemberUsers($teamId)
        );
    }

    /**
     * Add Team Member.
     */

    /**
     * Update Team Member.
     */

    /**
     * Remove Team Member.
     */

    /**
     * Escalation UI context. Fail closed without breaking Ticket Detail.
     *
     * @param string $ticketId
     * @return array
     */
    private function loadTicketEscalationContext($ticketId)
    {
        try {
            return (new \App\Services\CustomerSupport\SupportEscalationService())
                ->getEscalationContext($ticketId);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support escalation context failed: ' . $e->getMessage()
            );

            return array(
                'can_escalate' => false,
                'destination_teams' => array()
            );
        }
    }

    /**
     * Build 18 source-context rows for Ticket Detail.
     */
    private function loadTicketIntegrations(array $ticket)
    {
        $ticketPk = !empty($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
        if ($ticketPk <= 0) {
            return array();
        }

        try {
            $service = new \App\Services\CustomerSupport\IntegrationContextService();
            if (!$service->isReady()) {
                return array();
            }

            $rows = $service->listForTicket($ticketPk);
            $out = array();
            foreach ($rows as $row) {
                $out[] = array(
                    'source_module' => isset($row['source_module']) ? (string) $row['source_module'] : '',
                    'record_type' => isset($row['record_type']) ? (string) $row['record_type'] : '',
                    'record_id' => isset($row['record_id']) ? (string) $row['record_id'] : '',
                    'record_reference' => isset($row['record_reference']) ? (string) $row['record_reference'] : '',
                    'deep_link' => isset($row['deep_link']) ? (string) $row['deep_link'] : '',
                    'context' => $service->decodeContext(isset($row['context_json']) ? $row['context_json'] : null)
                );
            }

            return $out;
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support ticket integration load failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Check POST request.
     * Protected so Teams/Tickets action controllers can reuse it.
     */
    protected function isPostRequest()
    {
        return strtolower(
            $this->request->getMethod()
        ) === 'post';
    }

    /**
     * Read trimmed POST value.
     * Protected so Teams/Tickets action controllers can reuse it.
     */
    protected function postString($key)
    {
        return trim(
            (string)
            $this->request->getPost(
                $key
            )
        );
    }

    /**
     * Ticket URL.
     */
    protected function ticketUrl($ticketId)
    {
        return site_url(
            'customer-support/tickets/'
            . (string) $ticketId
        );
    }

    /**
     * Ticket redirect.
     */
    protected function ticketRedirect(
        $ticketId,
        $flashKey,
        $message
    ) {
        return redirect()
            ->to(
                $this->ticketUrl(
                    $ticketId
                )
            )
            ->with(
                $flashKey,
                $message
            );
    }

    /**
     * Common assignment redirect.
     */
    protected function assignmentRedirect(
        $ticketId,
        array $result,
        $defaultSuccess,
        $defaultError
    ) {
        if (
            empty(
                $result['success']
            )
        ) {

            return $this->ticketRedirect(
                $ticketId,
                'customer_support_error',
                isset(
                    $result['message']
                )
                    ? $result['message']
                    : $defaultError
            );
        }

        return $this->ticketRedirect(
            $ticketId,
            'customer_support_success',
            isset(
                $result['message']
            )
                ? $result['message']
                : $defaultSuccess
        );
    }

    /**
     * Decode Build 10E skill editor payload.
     *
     * @return array|null
     */
    protected function decodeTeamMemberSkills($json)
    {
        $json = trim((string) $json);

        if ($json === '') {
            return array();
        }

        $decoded = json_decode($json, true);

        if (!is_array($decoded)) {
            return null;
        }

        return $decoded;
    }

    /**
     * Team Members URL.
     */
    protected function teamMembersUrl($teamId)
    {
        return site_url(
            'customer-support/teams/'
            . (string) $teamId
            . '/members'
        );
    }
}