<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\TicketModel;

/**
 * Central Customer Support Ticket Lifecycle Service.
 *
 * CodeIgniter 4
 * PHP 7.4.33 compatible.
 *
 * This service owns ticket lifecycle business rules.
 * Roles/permissions should be layered above this service later rather than
 * duplicating lifecycle logic in Agent, Manager, Admin or Customer screens.
 */
class TicketLifecycleService
{
    const STATUS_NEW = 'New';
    const STATUS_OPEN = 'Open';
    const STATUS_IN_PROGRESS = 'In Progress';
    const STATUS_PENDING_CUSTOMER = 'Pending Customer';
    const STATUS_RESOLVED = 'Resolved';
    const STATUS_CLOSED = 'Closed';

    /** @var TicketModel */
    protected $ticketModel;

    /** @var TicketSlaService */
    protected $slaService;

    /**
     * Central transition map.
     *
     * The map is intentionally practical rather than overly restrictive.
     * Future role/permission rules can filter these transitions without
     * changing the underlying lifecycle engine.
     *
     * @var array
     */
    protected $transitionMap = array(
        'New' => array(
            'Open',
            'In Progress',
            'Pending Customer',
            'Resolved'
        ),

        'Open' => array(
            'In Progress',
            'Pending Customer',
            'Resolved'
        ),

        'In Progress' => array(
            'Open',
            'Pending Customer',
            'Resolved'
        ),

        'Pending Customer' => array(
            'Open',
            'In Progress',
            'Resolved'
        ),

        'Resolved' => array(
            'Open',
            'Closed'
        ),

        'Closed' => array(
            'Open'
        )
    );

    public function __construct()
    {
        $this->ticketModel = new TicketModel();
        $this->slaService = new TicketSlaService();
    }

    /**
     * Return the canonical status list.
     */
    public function getStatuses()
    {
        return array(
            self::STATUS_NEW,
            self::STATUS_OPEN,
            self::STATUS_IN_PROGRESS,
            self::STATUS_PENDING_CUSTOMER,
            self::STATUS_RESOLVED,
            self::STATUS_CLOSED
        );
    }

    /**
     * Normalize a status to its canonical value.
     */
    public function normalizeStatus($status)
    {
        $status = trim((string) $status);

        if ($status === '') {
            return null;
        }

        foreach ($this->getStatuses() as $canonical) {
            if (strcasecmp($canonical, $status) === 0) {
                return $canonical;
            }
        }

        return null;
    }

    /**
     * Return central transitions allowed from one status.
     */
    public function getAllowedTransitionsForStatus($status)
    {
        $status = $this->normalizeStatus($status);

        if ($status === null) {
            return array();
        }

        return isset($this->transitionMap[$status])
            ? $this->transitionMap[$status]
            : array();
    }

    /**
     * Check a transition against the central lifecycle map.
     */
    public function canTransition($fromStatus, $toStatus)
    {
        $fromStatus = $this->normalizeStatus($fromStatus);
        $toStatus = $this->normalizeStatus($toStatus);

        if (
            $fromStatus === null
            || $toStatus === null
            || $fromStatus === $toStatus
        ) {
            return false;
        }

        return in_array(
            $toStatus,
            $this->getAllowedTransitionsForStatus($fromStatus),
            true
        );
    }

    /**
     * Current lifecycle state for Ticket Detail.
     */
    public function getTicketLifecycle($ticketNumber)
    {
        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);

        if (!$ticket) {
            return array();
        }

        $currentStatus = $this->normalizeStatus(
            isset($ticket['status'])
                ? $ticket['status']
                : self::STATUS_NEW
        );

        if ($currentStatus === null) {
            $currentStatus = self::STATUS_NEW;
        }

        $allowedTransitions =
            $this->getAllowedTransitionsForStatus($currentStatus);

        return array(
            'current_status' => $currentStatus,
            'statuses' => $this->getStatuses(),
            'allowed_transitions' => $allowedTransitions,
            'can_resolve' => in_array(
                self::STATUS_RESOLVED,
                $allowedTransitions,
                true
            ),
            'can_close' => in_array(
                self::STATUS_CLOSED,
                $allowedTransitions,
                true
            ),
            'can_reopen' => (
                in_array(
                    self::STATUS_OPEN,
                    $allowedTransitions,
                    true
                )
                && in_array(
                    $currentStatus,
                    array(
                        self::STATUS_RESOLVED,
                        self::STATUS_CLOSED
                    ),
                    true
                )
            ),
            'is_closed' => $currentStatus === self::STATUS_CLOSED,
            'is_resolved' => $currentStatus === self::STATUS_RESOLVED,
            'resolved_at' => isset($ticket['resolved_at'])
                ? $ticket['resolved_at']
                : null,
            'closed_at' => isset($ticket['closed_at'])
                ? $ticket['closed_at']
                : null,
            'history' => $this->ticketModel->getTicketStatusHistory(
                $ticketNumber
            )
        );
    }

    /**
     * Generic central status transition.
     */
    public function changeStatus(
        $ticketNumber,
        $toStatus,
        $reason = ''
    ) {
        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);

        if (!$ticket) {
            throw new \RuntimeException('Ticket was not found.');
        }

        $this->assertActorBranchForTicketRow($ticket);

        $fromStatus = $this->normalizeStatus(
            isset($ticket['status'])
                ? $ticket['status']
                : self::STATUS_NEW
        );

        $toStatus = $this->normalizeStatus($toStatus);
        $reason = trim((string) $reason);

        if ($fromStatus === null) {
            throw new \RuntimeException(
                'Ticket has an unsupported current status.'
            );
        }

        if ($toStatus === null) {
            throw new \InvalidArgumentException(
                'Please select a valid ticket status.'
            );
        }

        if ($fromStatus === $toStatus) {
            throw new \InvalidArgumentException(
                'Ticket is already in the selected status.'
            );
        }

        if (!$this->canTransition($fromStatus, $toStatus)) {
            throw new \InvalidArgumentException(
                'Ticket cannot move directly from '
                . $fromStatus
                . ' to '
                . $toStatus
                . '.'
            );
        }

        $isReopen = (
            in_array(
                $fromStatus,
                array(
                    self::STATUS_RESOLVED,
                    self::STATUS_CLOSED
                ),
                true
            )
            && $toStatus === self::STATUS_OPEN
        );

        if (
            $toStatus === self::STATUS_RESOLVED
            && $reason === ''
        ) {
            throw new \InvalidArgumentException(
                'A resolution note is required before resolving the ticket.'
            );
        }

        if ($isReopen && $reason === '') {
            throw new \InvalidArgumentException(
                'A reason is required when reopening the ticket.'
            );
        }

        $activityType = 'ticket.status_changed';
        $activityDescription =
            'Ticket status changed from '
            . $fromStatus
            . ' to '
            . $toStatus
            . '.';

        if ($toStatus === self::STATUS_RESOLVED) {
            $activityType = 'ticket.resolved';
            $activityDescription = 'Ticket resolved.';

        } elseif ($toStatus === self::STATUS_CLOSED) {
            $activityType = 'ticket.closed';
            $activityDescription = 'Ticket closed.';

        } elseif ($isReopen) {
            $activityType = 'ticket.reopened';
            $activityDescription =
                'Ticket reopened from '
                . $fromStatus
                . ' to Open.';
        }

        if ($reason !== '') {
            $activityDescription .= ' Reason: ' . $reason;
        }

        $changedById = $this->getCurrentUserId();

        $result = $this->ticketModel->persistTicketStatusChange(
            $ticketNumber,
            $fromStatus,
            $toStatus,
            $reason,
            $changedById,
            $activityType,
            $activityDescription
        );

        if (!$result) {
            throw new \RuntimeException(
                'Ticket status could not be updated.'
            );
        }

        try {
            $this->slaService
                ->handleStatusTransition(
                    $ticketNumber,
                    $fromStatus,
                    $toStatus,
                    isset($result['changed_at'])
                        ? $result['changed_at']
                        : date('Y-m-d H:i:s')
                );
        } catch (\Throwable $slaError) {
            /*
             * Lifecycle remains authoritative. SLA can self-repair on the
             * next ticket load if an SLA side effect temporarily fails.
             */
            log_message(
                'error',
                'Customer Support SLA Lifecycle Error ['
                . $ticketNumber
                . ']: '
                . $slaError->getMessage()
            );
        }

        try {
            (new CsatService())->onTicketStatusChanged(
                (string) $ticketNumber,
                $fromStatus,
                $toStatus
            );
        } catch (\Throwable $csatError) {
            /*
             * Lifecycle remains authoritative. CSAT creation/delivery failure
             * must never roll back a successful resolve, close or reopen.
             */
            log_message(
                'error',
                'Customer Support CSAT Lifecycle Error ['
                . $ticketNumber
                . ']: '
                . $csatError->getMessage()
            );
        }

        AutomationService::dispatch(
            'ticket.status_changed',
            (string) $ticketNumber,
            array(
                'fields' => array('status' => $toStatus),
                'from_status' => $fromStatus,
                'to_status' => $toStatus
            )
        );

        NotificationService::emit(
            'ticket.status_changed',
            (string) $ticketNumber,
            array(
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'message' => 'Ticket ' . $ticketNumber . ' moved from ' . $fromStatus . ' to ' . $toStatus . '.'
            )
        );

        return array(
            'success' => true,
            'message' => $this->successMessage(
                $fromStatus,
                $toStatus
            ),
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'reason' => $reason
        );
    }

    /**
     * Dedicated resolve action.
     */
    public function resolveTicket($ticketNumber, $resolutionNote)
    {
        return $this->changeStatus(
            $ticketNumber,
            self::STATUS_RESOLVED,
            $resolutionNote
        );
    }

    /**
     * Dedicated close action.
     */
    public function closeTicket($ticketNumber, $reason = '')
    {
        return $this->changeStatus(
            $ticketNumber,
            self::STATUS_CLOSED,
            $reason
        );
    }

    /**
     * Dedicated reopen action.
     */
    public function reopenTicket($ticketNumber, $reason)
    {
        return $this->changeStatus(
            $ticketNumber,
            self::STATUS_OPEN,
            $reason
        );
    }

    /**
     * General write guard for operational ticket actions.
     *
     * Closed tickets are read-only until reopened. Lifecycle actions are the
     * exception because Closed -> Open is the supported reopen transition.
     */
    public function assertTicketMutable($ticketNumber, $actionLabel = 'modify this ticket')
    {
        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);

        if (!$ticket) {
            throw new \RuntimeException('Ticket was not found.');
        }

        $status = $this->normalizeStatus(
            isset($ticket['status'])
                ? $ticket['status']
                : self::STATUS_NEW
        );

        if ($status === self::STATUS_CLOSED) {
            throw new \RuntimeException(
                'Closed tickets are read-only. Reopen the ticket before attempting to '
                . trim((string) $actionLabel)
                . '.'
            );
        }

        return true;
    }

    /**
     * Conversation write guard.
     */
    public function assertConversationWritable($ticketNumber)
    {
        return $this->assertTicketMutable(
            $ticketNumber,
            'add a reply, note or attachment'
        );
    }

    /**
     * Human-readable success message.
     */
    protected function successMessage($fromStatus, $toStatus)
    {
        if ($toStatus === self::STATUS_RESOLVED) {
            return 'Ticket resolved successfully.';
        }

        if ($toStatus === self::STATUS_CLOSED) {
            return 'Ticket closed successfully.';
        }

        if (
            in_array(
                $fromStatus,
                array(
                    self::STATUS_RESOLVED,
                    self::STATUS_CLOSED
                ),
                true
            )
            && $toStatus === self::STATUS_OPEN
        ) {
            return 'Ticket reopened successfully.';
        }

        return 'Ticket status changed to '
            . $toStatus
            . ' successfully.';
    }

    /**
     * Current E-Factor user ID for audit history.
     */
    protected function getCurrentUserId()
    {
        $session = session();

        $userId = $session->get('user_id');

        if ($userId === null || $userId === '') {
            $userId = $session->get('factor_user_id');
        }

        if ($userId === null || $userId === '') {
            $userId = $session->get('login_user_id');
        }

        if ($userId === null || $userId === '') {
            return null;
        }

        return (string) $userId;
    }

    /**
     * Branch Admins may only mutate tickets in authorized branches.
     *
     * @param array $ticket
     * @return void
     */
    protected function assertActorBranchForTicketRow(array $ticket)
    {
        try {
            $branchAdmin = new BranchAdministrationService();
            $scope = $branchAdmin->actorScope();
        } catch (\Throwable $e) {
            return;
        }

        if (!empty($scope['company_wide'])) {
            return;
        }

        $ticketBranch = isset($ticket['branch_id']) ? (int) $ticket['branch_id'] : 0;
        if ($ticketBranch <= 0 || !$branchAdmin->canManageBranch($ticketBranch)) {
            throw new \RuntimeException(
                'Access denied. That ticket is outside your Customer Support branch authority.'
            );
        }
    }
}
