<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\SlaModel;
use App\Models\CustomerSupport\TicketModel;

/**
 * Central Ticket SLA Engine.
 *
 * Build 08 baseline uses 24x7 elapsed time on cs_ticket_sla, which remains
 * authoritative for the first-response and resolution timers.
 *
 * Build 13 extends this same engine through TicketSlaAdvancedService, which
 * adds business calendars, next-response cycles, SLA state, pause rules and
 * escalation on top of the values written here. This class stays the single
 * public SLA facade: every existing caller keeps working unchanged, and the
 * advanced layer is best-effort so an advanced failure can never break a
 * ticket operation.
 *
 * PHP 7.4.33 compatible.
 */
class TicketSlaService
{
    const EVENT_STARTED = 'SLA_STARTED';
    const EVENT_FIRST_RESPONSE_MET = 'FIRST_RESPONSE_MET';
    const EVENT_FIRST_RESPONSE_BREACHED = 'FIRST_RESPONSE_BREACHED';
    const EVENT_RESOLUTION_MET = 'RESOLUTION_MET';
    const EVENT_RESOLUTION_BREACHED = 'RESOLUTION_BREACHED';
    const EVENT_PAUSED = 'SLA_PAUSED';
    const EVENT_RESUMED = 'SLA_RESUMED';
    const EVENT_ESCALATION_DUE = 'ESCALATION_DUE';
    const EVENT_REOPENED = 'SLA_REOPENED';

    /** @var TicketModel */
    protected $ticketModel;

    /** @var SlaModel */
    protected $slaModel;

    /** @var TicketSlaAdvancedService|null Build 13 extension */
    protected $advanced = null;

    public function __construct()
    {
        $this->ticketModel = new TicketModel();
        $this->slaModel = new SlaModel();
    }

    /**
     * Build 13 extension, loaded lazily and only when its tables exist.
     * Returns null when Build 13 has not been installed, in which case this
     * service behaves exactly as it did before Build 13.
     */
    protected function advanced()
    {
        if ($this->advanced === null) {
            try {
                $service = new TicketSlaAdvancedService();
                $this->advanced = $service->isReady() ? $service : false;
            } catch (\Throwable $e) {
                log_message(
                    'error',
                    'Customer Support advanced SLA unavailable: ' . $e->getMessage()
                );
                $this->advanced = false;
            }
        }

        return $this->advanced === false ? null : $this->advanced;
    }

    /**
     * Every advanced call is isolated. A Build 13 problem must never roll back
     * or block the Build 08 SLA behaviour or the surrounding ticket operation.
     */
    protected function runAdvanced($operation, callable $callback)
    {
        $advanced = $this->advanced();

        if ($advanced === null) {
            return null;
        }

        try {
            return $callback($advanced);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support advanced SLA error [' . $operation . ']: '
                . $e->getMessage()
            );

            return null;
        }
    }

    /**
     * Ensure a ticket has an SLA instance and return its current summary.
     */
    /**
     * Read-only SLA labels for a page of tickets.
     * Does not create, repair, or refresh SLA rows.
     *
     * @param array $tickets mapped ticket rows with internal_id
     * @return array
     */
    public function summarizeQueue(array $tickets)
    {
        $ids = array();
        foreach ($tickets as $ticket) {
            $id = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        $ids = array_values(array_unique($ids));
        if (empty($ids)) {
            return array();
        }

        $rows = array();
        foreach ($this->slaModel->getTicketSlaForTicketIds($ids) as $row) {
            $rows[(int) $row['ticket_id']] = $row;
        }

        $paused = $this->slaModel->getOpenPauseTicketIds($ids);

        $summaries = array();
        foreach ($ids as $id) {
            if (!isset($rows[$id])) {
                $summaries[$id] = $this->notConfiguredSummary(
                    'No active SLA policy matches this ticket priority.'
                );
                continue;
            }
            $sla = $rows[$id];
            $ticket = array(
                'internal_id' => $id,
                'status' => ''
            );
            foreach ($tickets as $candidate) {
                if ((int) $candidate['internal_id'] === $id) {
                    $ticket['status'] = isset($candidate['status']) ? $candidate['status'] : '';
                    break;
                }
            }
            $isPaused = !empty($paused[$id]);
            $firstBreached = !empty($sla['first_response_breached']);
            $resolutionBreached = !empty($sla['resolution_breached']);
            $isTerminal = in_array($ticket['status'], array('Resolved', 'Closed'), true);
            if ($isPaused) {
                $status = 'Paused';
            } elseif ($firstBreached || $resolutionBreached) {
                $status = 'Breached';
            } elseif ($isTerminal && !empty($sla['resolution_at'])) {
                $status = 'Met';
            } elseif ($this->isDueSoon($sla)) {
                $status = 'Due Soon';
            } else {
                $status = 'On Track';
            }
            $summaries[$id] = array(
                'configured' => true,
                'status' => $status,
                'remaining' => $this->buildRemainingText($sla, $isPaused),
                'read_only' => true
            );
        }

        return $summaries;
    }


    public function getTicketSlaSummary($ticketNumber)
    {
        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);

        if (!$ticket) {
            return $this->notConfiguredSummary('Ticket was not found.');
        }

        $ticketSla = $this->ensureTicketSla($ticket);

        if (!$ticketSla) {
            return $this->notConfiguredSummary(
                'No active SLA policy matches this ticket priority.'
            );
        }

        $this->repairFromExistingTicketData($ticket, $ticketSla);
        $this->refreshTicketSla($ticketNumber);

        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);
        $ticketSla = $this->slaModel->getTicketSlaByTicketId(
            isset($ticket['internal_id']) ? $ticket['internal_id'] : 0
        );

        if (!$ticket || !$ticketSla) {
            return $this->notConfiguredSummary(
                'Ticket SLA could not be loaded.'
            );
        }

        return $this->buildSummary($ticket, $ticketSla);
    }

    /**
     * Initialize SLA for a newly created or existing ticket.
     */
    public function initializeTicket($ticketNumber)
    {
        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);

        if (!$ticket) {
            throw new \RuntimeException('Ticket was not found.');
        }

        $ticketSla = $this->ensureTicketSla($ticket);

        if (!$ticketSla) {
            return $this->notConfiguredSummary(
                'No active SLA policy matches this ticket priority.'
            );
        }

        $this->repairFromExistingTicketData($ticket, $ticketSla);
        $this->refreshTicketSla($ticketNumber);

        return $this->getTicketSlaSummary($ticketNumber);
    }

    /**
     * First public Agent reply satisfies First Response SLA.
     */
    public function markFirstResponse($ticketNumber, $responseAt = null)
    {
        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);

        if (!$ticket) {
            throw new \RuntimeException('Ticket was not found.');
        }

        $ticketSla = $this->ensureTicketSla($ticket);

        if (!$ticketSla) {
            return false;
        }

        if (!empty($ticketSla['first_response_at'])) {
            $this->runAdvanced(
                'first-response',
                function ($advanced) use ($ticket, $ticketSla) {
                    return $advanced->completeFirstResponse(
                        $ticket,
                        (string) $ticketSla['first_response_at']
                    );
                }
            );

            return true;
        }

        $responseAt = $responseAt ?: date('Y-m-d H:i:s');
        $responseTs = strtotime($responseAt);
        $dueTs = !empty($ticketSla['first_response_due_at'])
            ? strtotime((string) $ticketSla['first_response_due_at'])
            : false;

        $wasAlreadyBreached = !empty($ticketSla['first_response_breached']);
        $breached = ($dueTs && $responseTs && $responseTs > $dueTs) ? 1 : 0;

        $this->slaModel->updateTicketSla(
            $ticketSla['id'],
            array(
                'first_response_at' => $responseAt,
                'first_response_breached' => $breached,
                'updated_at' => date('Y-m-d H:i:s')
            )
        );

        $this->slaModel->updateTicketSlaFields(
            $ticket['internal_id'],
            array(
                'first_response_at' => $responseAt,
                'updated_at' => date('Y-m-d H:i:s')
            )
        );

        $eventType = $breached
            ? self::EVENT_FIRST_RESPONSE_BREACHED
            : self::EVENT_FIRST_RESPONSE_MET;

        $description = $breached
            ? 'First response SLA was breached.'
            : 'First response SLA was met.';

        $metadata = array(
            'first_response_at' => $responseAt,
            'first_response_due_at' => $ticketSla['first_response_due_at'],
            'breached' => $breached
        );

        if (!($breached && $wasAlreadyBreached)) {
            $this->recordEventAndActivity(
                $ticket,
                $ticketSla,
                $eventType,
                $description,
                $metadata,
                $responseAt
            );
        }

        $this->runAdvanced(
            'first-response',
            function ($advanced) use ($ticket, $responseAt) {
                return $advanced->completeFirstResponse($ticket, $responseAt);
            }
        );

        return true;
    }

    /**
     * Build 13 entry point for a public Agent reply.
     *
     * First response is satisfied through the existing markFirstResponse path,
     * then any running Next Response cycle is closed.
     */
    public function markAgentPublicReply($ticketNumber, $responseAt = null)
    {
        $responseAt = $responseAt ?: date('Y-m-d H:i:s');

        $this->markFirstResponse($ticketNumber, $responseAt);

        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);

        if (!$ticket) {
            return false;
        }

        $this->runAdvanced(
            'next-response-complete',
            function ($advanced) use ($ticket, $responseAt) {
                return $advanced->completeNextResponse($ticket, $responseAt);
            }
        );

        return true;
    }

    /**
     * Build 13 entry point for a public Customer reply. Starts a new Next
     * Response cycle on the SAME ticket; no second ticket is ever created.
     */
    public function markCustomerPublicReply($ticketNumber, $repliedAt = null)
    {
        if ($this->advanced() === null) {
            return false;
        }

        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);

        if (!$ticket) {
            return false;
        }

        $repliedAt = $repliedAt ?: date('Y-m-d H:i:s');

        $this->runAdvanced(
            'next-response-start',
            function ($advanced) use ($ticket, $repliedAt) {
                return $advanced->startNextResponseCycle($ticket, $repliedAt);
            }
        );

        return true;
    }

    /**
     * Build 13 explicit recalculation for one ticket. Only ever called from a
     * permissioned administrator action.
     */
    public function recalculateTicket($ticketNumber)
    {
        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);

        if (!$ticket) {
            return false;
        }

        $this->ensureTicketSla($ticket);

        $result = $this->runAdvanced(
            'recalculate',
            function ($advanced) use ($ticket) {
                return $advanced->recalculate($ticket);
            }
        );

        return (bool) $result;
    }

    /**
     * Called after a successful central lifecycle transition.
     */
    public function handleStatusTransition(
        $ticketNumber,
        $fromStatus,
        $toStatus,
        $changedAt = null
    ) {
        $changedAt = $changedAt ?: date('Y-m-d H:i:s');

        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);

        if (!$ticket) {
            return false;
        }

        $ticketSla = $this->ensureTicketSla($ticket);

        if (!$ticketSla) {
            return false;
        }

        $fromStatus = trim((string) $fromStatus);
        $toStatus = trim((string) $toStatus);

        if (
            $toStatus === 'Pending Customer'
            && $fromStatus !== 'Pending Customer'
        ) {
            $this->pauseTicket($ticket, $ticketSla, $changedAt);
        }

        if (
            $fromStatus === 'Pending Customer'
            && $toStatus !== 'Pending Customer'
        ) {
            $this->resumeTicket($ticket, $ticketSla, $changedAt);

            $ticketSla = $this->slaModel->getTicketSlaByTicketId(
                $ticket['internal_id']
            );
        }

        if ($toStatus === 'Resolved') {
            $this->markResolution($ticketNumber, $changedAt);
        }

        if (
            in_array($fromStatus, array('Resolved', 'Closed'), true)
            && $toStatus === 'Open'
        ) {
            $this->restartResolutionAfterReopen(
                $ticket,
                $ticketSla,
                $changedAt
            );

            $this->runAdvanced(
                'reopen',
                function ($advanced) use ($ticket, $changedAt) {
                    return $advanced->restartResolutionAfterReopen($ticket, $changedAt);
                }
            );
        }

        /*
         * Build 13 pause rules run against the EXISTING lifecycle statuses.
         * No new ticket status is introduced by the SLA layer.
         */
        $this->runAdvanced(
            'status-transition',
            function ($advanced) use ($ticket, $fromStatus, $toStatus, $changedAt) {
                return $advanced->handleStatusTransition(
                    $ticket,
                    $fromStatus,
                    $toStatus,
                    $changedAt
                );
            }
        );

        $this->refreshTicketSla($ticketNumber);

        return true;
    }

    /**
     * Evaluate due dates and record breach/escalation events when needed.
     */
    public function refreshTicketSla($ticketNumber)
    {
        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);

        if (!$ticket) {
            return false;
        }

        $ticketSla = $this->slaModel->getTicketSlaByTicketId(
            $ticket['internal_id']
        );

        if (!$ticketSla) {
            $ticketSla = $this->ensureTicketSla($ticket);
        }

        if (!$ticketSla) {
            return false;
        }

        if ($this->slaModel->getOpenPauseEvent($ticket['internal_id'])) {
            return true;
        }

        $now = time();

        if (
            empty($ticketSla['first_response_at'])
            && empty($ticketSla['first_response_breached'])
            && !empty($ticketSla['first_response_due_at'])
            && $now > strtotime((string) $ticketSla['first_response_due_at'])
        ) {
            $this->slaModel->updateTicketSla(
                $ticketSla['id'],
                array(
                    'first_response_breached' => 1,
                    'updated_at' => date('Y-m-d H:i:s')
                )
            );

            $this->recordEventAndActivity(
                $ticket,
                $ticketSla,
                self::EVENT_FIRST_RESPONSE_BREACHED,
                'First response SLA breached before an Agent reply was sent.',
                array(
                    'first_response_due_at' => $ticketSla['first_response_due_at']
                )
            );

            $ticketSla['first_response_breached'] = 1;
        }

        $terminal = in_array(
            isset($ticket['status']) ? $ticket['status'] : '',
            array('Resolved', 'Closed'),
            true
        );

        if (
            !$terminal
            && empty($ticketSla['resolution_at'])
            && empty($ticketSla['resolution_breached'])
            && !empty($ticketSla['resolution_due_at'])
            && $now > strtotime((string) $ticketSla['resolution_due_at'])
        ) {
            $this->slaModel->updateTicketSla(
                $ticketSla['id'],
                array(
                    'resolution_breached' => 1,
                    'updated_at' => date('Y-m-d H:i:s')
                )
            );

            $this->recordEventAndActivity(
                $ticket,
                $ticketSla,
                self::EVENT_RESOLUTION_BREACHED,
                'Resolution SLA was breached.',
                array(
                    'resolution_due_at' => $ticketSla['resolution_due_at']
                )
            );

            $ticketSla['resolution_breached'] = 1;
        }

        $this->checkEscalationThreshold($ticket, $ticketSla, $now);

        /*
         * Build 13 evaluates its own At Risk / Breached transitions against
         * business calendars. Each transition is emitted once, so calling this
         * on every page view stays idempotent.
         */
        $this->runAdvanced(
            'evaluate',
            function ($advanced) use ($ticket) {
                return $advanced->evaluate($ticket);
            }
        );

        return true;
    }

    protected function ensureTicketSla(array $ticket)
    {
        $ticketId = isset($ticket['internal_id'])
            ? (int) $ticket['internal_id']
            : 0;

        if ($ticketId <= 0) {
            return null;
        }

        $existing = $this->slaModel->getTicketSlaByTicketId($ticketId);

        if ($existing) {
            $this->runAdvanced(
                'ensure-metrics',
                function ($advanced) use ($ticket, $existing) {
                    return $advanced->ensureMetrics($ticket, $existing);
                }
            );

            return $existing;
        }

        $priority = isset($ticket['priority'])
            ? (string) $ticket['priority']
            : 'Medium';

        $policy = $this->slaModel->getActivePolicyForPriority($priority);

        /*
         * Build 13: a policy may be scoped by product, customer, company or
         * team instead of priority alone. The priority lookup above stays the
         * primary path, so pre-Build-13 behaviour is unchanged; the Build 13
         * matcher only fills the gap where priority alone found nothing.
         */
        if (!$policy) {
            $policy = $this->runAdvanced(
                'match-policy',
                function ($advanced) use ($ticket) {
                    return (new SlaPolicyService())->matchPolicyForTicket($ticket);
                }
            );
        }

        if (!$policy) {
            return null;
        }

        $createdAt = !empty($ticket['created_at'])
            ? (string) $ticket['created_at']
            : date('Y-m-d H:i:s');

        $firstResponseDueAt = $this->addMinutes(
            $createdAt,
            isset($policy['first_response_minutes'])
                ? (int) $policy['first_response_minutes']
                : 0
        );

        $resolutionDueAt = $this->addMinutes(
            $createdAt,
            isset($policy['resolution_minutes'])
                ? (int) $policy['resolution_minutes']
                : 0
        );

        $ticketSlaId = $this->slaModel->createTicketSla(
            array(
                'support_brand_id' => isset($ticket['workspace_id'])
                    ? $ticket['workspace_id']
                    : $this->slaModel->getCurrentBrandId(),
                'ticket_id' => $ticketId,
                'sla_policy_id' => (int) $policy['id'],
                'first_response_due_at' => $firstResponseDueAt,
                'resolution_due_at' => $resolutionDueAt,
                'first_response_at' => null,
                'resolution_at' => null,
                'first_response_breached' => 0,
                'resolution_breached' => 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            )
        );

        $this->slaModel->updateTicketSlaFields(
            $ticketId,
            array(
                'sla_policy_id' => (int) $policy['id'],
                'first_response_due_at' => $firstResponseDueAt,
                'resolution_due_at' => $resolutionDueAt,
                'updated_at' => date('Y-m-d H:i:s')
            )
        );

        $ticketSla = $this->slaModel->getTicketSlaByTicketId($ticketId);

        if ($ticketSla) {
            $this->recordEventAndActivity(
                $ticket,
                $ticketSla,
                self::EVENT_STARTED,
                'SLA started using policy '
                . (isset($policy['name']) ? $policy['name'] : ('#' . $policy['id']))
                . '.',
                array(
                    'policy_id' => (int) $policy['id'],
                    'policy_name' => isset($policy['name']) ? $policy['name'] : null,
                    'priority' => $priority,
                    'first_response_due_at' => $firstResponseDueAt,
                    'resolution_due_at' => $resolutionDueAt,
                    'timing_mode' => '24x7'
                )
            );
        }

        if ($ticketSla) {
            /*
             * The legacy row was created a few lines above, so this is a new
             * ticket, not a Build 13 adoption. Build 13 owns its deadlines
             * here and calculates them from the policy business calendar.
             */
            $this->runAdvanced(
                'ensure-metrics',
                function ($advanced) use ($ticket, $ticketSla) {
                    return $advanced->ensureMetrics($ticket, $ticketSla, false);
                }
            );
        }

        return $ticketSla;
    }

    /**
     * Backfill first response/resolution for tickets that existed before Build 08.
     */
    protected function repairFromExistingTicketData(array $ticket, array $ticketSla)
    {
        if (empty($ticketSla['first_response_at'])) {
            $reply = $this->slaModel->getEarliestPublicAgentReply(
                $ticket['internal_id']
            );

            if ($reply && !empty($reply['created_at'])) {
                $this->markFirstResponse(
                    $ticket['ticket_number'],
                    $reply['created_at']
                );
            }
        }

        if (
            empty($ticketSla['resolution_at'])
            && !empty($ticket['resolved_at'])
        ) {
            $this->markResolution(
                $ticket['ticket_number'],
                $ticket['resolved_at']
            );
        }

        if (
            isset($ticket['status'])
            && $ticket['status'] === 'Pending Customer'
            && !$this->slaModel->getOpenPauseEvent($ticket['internal_id'])
        ) {
            $ticketSla = $this->slaModel->getTicketSlaByTicketId(
                $ticket['internal_id']
            );

            if ($ticketSla) {
                $this->pauseTicket(
                    $ticket,
                    $ticketSla,
                    date('Y-m-d H:i:s')
                );
            }
        }
    }

    protected function markResolution($ticketNumber, $resolvedAt = null)
    {
        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber);

        if (!$ticket) {
            return false;
        }

        $ticketSla = $this->ensureTicketSla($ticket);

        if (!$ticketSla) {
            return false;
        }

        if (!empty($ticketSla['resolution_at'])) {
            $this->runAdvanced(
                'resolution',
                function ($advanced) use ($ticket, $ticketSla) {
                    return $advanced->completeResolution(
                        $ticket,
                        (string) $ticketSla['resolution_at']
                    );
                }
            );

            return true;
        }

        $resolvedAt = $resolvedAt ?: date('Y-m-d H:i:s');
        $resolvedTs = strtotime($resolvedAt);
        $dueTs = !empty($ticketSla['resolution_due_at'])
            ? strtotime((string) $ticketSla['resolution_due_at'])
            : false;

        $wasAlreadyBreached = !empty($ticketSla['resolution_breached']);
        $breached = ($dueTs && $resolvedTs && $resolvedTs > $dueTs) ? 1 : 0;

        $this->slaModel->updateTicketSla(
            $ticketSla['id'],
            array(
                'resolution_at' => $resolvedAt,
                'resolution_breached' => $breached,
                'updated_at' => date('Y-m-d H:i:s')
            )
        );

        $eventType = $breached
            ? self::EVENT_RESOLUTION_BREACHED
            : self::EVENT_RESOLUTION_MET;

        $description = $breached
            ? 'Resolution SLA was breached.'
            : 'Resolution SLA was met.';

        if (!($breached && $wasAlreadyBreached)) {
            $this->recordEventAndActivity(
                $ticket,
                $ticketSla,
                $eventType,
                $description,
                array(
                    'resolution_at' => $resolvedAt,
                    'resolution_due_at' => $ticketSla['resolution_due_at'],
                    'breached' => $breached
                ),
                $resolvedAt
            );
        }

        $this->runAdvanced(
            'resolution',
            function ($advanced) use ($ticket, $resolvedAt) {
                return $advanced->completeResolution($ticket, $resolvedAt);
            }
        );

        return true;
    }

    protected function pauseTicket(array $ticket, array $ticketSla, $pausedAt)
    {
        if ($this->slaModel->getOpenPauseEvent($ticket['internal_id'])) {
            return true;
        }

        $this->recordEventAndActivity(
            $ticket,
            $ticketSla,
            self::EVENT_PAUSED,
            'SLA timers paused while waiting for the customer.',
            array(
                'paused_at' => $pausedAt,
                'status' => 'Pending Customer'
            ),
            $pausedAt
        );

        return true;
    }

    protected function resumeTicket(array $ticket, array $ticketSla, $resumedAt)
    {
        $pauseEvent = $this->slaModel->getOpenPauseEvent($ticket['internal_id']);

        if (!$pauseEvent || empty($pauseEvent['event_at'])) {
            return true;
        }

        $pausedTs = strtotime((string) $pauseEvent['event_at']);
        $resumedTs = strtotime($resumedAt);

        if (!$pausedTs || !$resumedTs || $resumedTs <= $pausedTs) {
            return true;
        }

        $pauseSeconds = $resumedTs - $pausedTs;
        $update = array(
            'updated_at' => date('Y-m-d H:i:s')
        );
        $ticketUpdate = array(
            'updated_at' => date('Y-m-d H:i:s')
        );

        if (
            empty($ticketSla['first_response_at'])
            && !empty($ticketSla['first_response_due_at'])
        ) {
            $newDue = $this->addSeconds(
                $ticketSla['first_response_due_at'],
                $pauseSeconds
            );
            $update['first_response_due_at'] = $newDue;
            $ticketUpdate['first_response_due_at'] = $newDue;
        }

        if (
            empty($ticketSla['resolution_at'])
            && !empty($ticketSla['resolution_due_at'])
        ) {
            $newDue = $this->addSeconds(
                $ticketSla['resolution_due_at'],
                $pauseSeconds
            );
            $update['resolution_due_at'] = $newDue;
            $ticketUpdate['resolution_due_at'] = $newDue;
        }

        $this->slaModel->updateTicketSla($ticketSla['id'], $update);
        $this->slaModel->updateTicketSlaFields($ticket['internal_id'], $ticketUpdate);

        $this->recordEventAndActivity(
            $ticket,
            $ticketSla,
            self::EVENT_RESUMED,
            'SLA timers resumed. Deadlines were extended by '
            . $this->formatDuration($pauseSeconds)
            . '.',
            array(
                'resumed_at' => $resumedAt,
                'pause_seconds' => $pauseSeconds
            ),
            $resumedAt
        );

        return true;
    }

    /**
     * Reopened tickets receive a fresh resolution target from the reopen time.
     * First-response SLA remains historical and is not restarted.
     */
    protected function restartResolutionAfterReopen(
        array $ticket,
        array $ticketSla,
        $reopenedAt
    ) {
        $minutes = isset($ticketSla['resolution_minutes'])
            ? (int) $ticketSla['resolution_minutes']
            : 0;

        if ($minutes <= 0) {
            return false;
        }

        $newDue = $this->addMinutes($reopenedAt, $minutes);

        $this->slaModel->updateTicketSla(
            $ticketSla['id'],
            array(
                'resolution_due_at' => $newDue,
                'resolution_at' => null,
                'resolution_breached' => 0,
                'updated_at' => date('Y-m-d H:i:s')
            )
        );

        $this->slaModel->updateTicketSlaFields(
            $ticket['internal_id'],
            array(
                'resolution_due_at' => $newDue,
                'updated_at' => date('Y-m-d H:i:s')
            )
        );

        $this->recordEventAndActivity(
            $ticket,
            $ticketSla,
            self::EVENT_REOPENED,
            'Resolution SLA restarted after the ticket was reopened.',
            array(
                'reopened_at' => $reopenedAt,
                'resolution_due_at' => $newDue
            ),
            $reopenedAt
        );

        return true;
    }

    protected function checkEscalationThreshold(array $ticket, array $ticketSla, $now)
    {
        if (
            empty($ticketSla['escalation_minutes'])
            || $this->slaModel->eventExists(
                $ticket['internal_id'],
                self::EVENT_ESCALATION_DUE
            )
            || in_array(
                isset($ticket['status']) ? $ticket['status'] : '',
                array('Resolved', 'Closed'),
                true
            )
        ) {
            return;
        }

        $createdTs = !empty($ticket['created_at'])
            ? strtotime((string) $ticket['created_at'])
            : false;

        if (!$createdTs) {
            return;
        }

        $completedPauseSeconds = $this->slaModel->getCompletedPauseSeconds(
            $ticket['internal_id']
        );

        $escalationTs = $createdTs
            + ((int) $ticketSla['escalation_minutes'] * 60)
            + $completedPauseSeconds;

        if ($now <= $escalationTs) {
            return;
        }

        $escalationAt = date('Y-m-d H:i:s', $escalationTs);

        $this->recordEventAndActivity(
            $ticket,
            $ticketSla,
            self::EVENT_ESCALATION_DUE,
            'SLA escalation threshold reached. Notification/escalation action will be connected in the Notifications build.',
            array(
                'escalation_due_at' => $escalationAt,
                'escalation_minutes' => (int) $ticketSla['escalation_minutes']
            )
        );
    }

    protected function buildSummary(array $ticket, array $ticketSla)
    {
        $paused = (bool) $this->slaModel->getOpenPauseEvent(
            $ticket['internal_id']
        );

        $firstBreached = !empty($ticketSla['first_response_breached']);
        $resolutionBreached = !empty($ticketSla['resolution_breached']);
        $isTerminal = in_array(
            isset($ticket['status']) ? $ticket['status'] : '',
            array('Resolved', 'Closed'),
            true
        );

        if ($paused) {
            $status = 'Paused';
        } elseif ($firstBreached || $resolutionBreached) {
            $status = 'Breached';
        } elseif ($isTerminal && !empty($ticketSla['resolution_at'])) {
            $status = 'Met';
        } elseif ($this->isDueSoon($ticketSla)) {
            $status = 'Due Soon';
        } else {
            $status = 'On Track';
        }

        $remaining = $this->buildRemainingText($ticketSla, $paused);

        $completedPauseSeconds = $this->slaModel->getCompletedPauseSeconds(
            $ticket['internal_id']
        );

        $createdTs = !empty($ticket['created_at'])
            ? strtotime((string) $ticket['created_at'])
            : false;

        $escalationDueAt = null;

        if (
            $createdTs
            && !empty($ticketSla['escalation_minutes'])
        ) {
            $escalationDueAt = date(
                'Y-m-d H:i:s',
                $createdTs
                + ((int) $ticketSla['escalation_minutes'] * 60)
                + $completedPauseSeconds
            );
        }

        $advancedSummary = $this->runAdvanced(
            'summary',
            function ($advanced) use ($ticket) {
                return $advanced->buildSummary($ticket);
            }
        );

        /*
         * Build 13 owns the richer SLA state vocabulary. When it is available
         * the headline status uses it, while every existing summary key keeps
         * its original meaning for existing callers.
         */
        if (is_array($advancedSummary) && !empty($advancedSummary['available'])) {
            $status = $advancedSummary['state_label'];
            $paused = !empty($advancedSummary['paused']);
            $remaining = $this->buildAdvancedRemainingText($advancedSummary, $remaining);
        }

        return array(
            'configured' => true,
            'status' => $status,
            'remaining' => $remaining,
            'advanced' => is_array($advancedSummary) ? $advancedSummary : null,
            'policy_id' => isset($ticketSla['sla_policy_id'])
                ? (int) $ticketSla['sla_policy_id']
                : null,
            'policy_name' => isset($ticketSla['policy_name'])
                ? $ticketSla['policy_name']
                : 'SLA Policy',
            'priority' => isset($ticketSla['policy_priority'])
                ? $ticketSla['policy_priority']
                : (isset($ticket['priority']) ? $ticket['priority'] : ''),
            'timing_mode' => is_array($advancedSummary)
                && !empty($advancedSummary['available'])
                && (string) $advancedSummary['timing_mode'] === 'BUSINESS_HOURS'
                    ? 'business_hours'
                    : '24x7',
            'paused' => $paused,
            'first_response' => array(
                'due_at' => isset($ticketSla['first_response_due_at'])
                    ? $ticketSla['first_response_due_at']
                    : null,
                'at' => isset($ticketSla['first_response_at'])
                    ? $ticketSla['first_response_at']
                    : null,
                'breached' => $firstBreached,
                'target_minutes' => isset($ticketSla['first_response_minutes'])
                    ? (int) $ticketSla['first_response_minutes']
                    : null
            ),
            'resolution' => array(
                'due_at' => isset($ticketSla['resolution_due_at'])
                    ? $ticketSla['resolution_due_at']
                    : null,
                'at' => isset($ticketSla['resolution_at'])
                    ? $ticketSla['resolution_at']
                    : null,
                'breached' => $resolutionBreached,
                'target_minutes' => isset($ticketSla['resolution_minutes'])
                    ? (int) $ticketSla['resolution_minutes']
                    : null
            ),
            'escalation' => array(
                'due_at' => $escalationDueAt,
                'target_minutes' => isset($ticketSla['escalation_minutes'])
                    ? (int) $ticketSla['escalation_minutes']
                    : null,
                'reached' => $this->slaModel->eventExists(
                    $ticket['internal_id'],
                    self::EVENT_ESCALATION_DUE
                )
            )
        );
    }

    /**
     * Headline sentence for the Build 13 SLA card. Falls back to the Build 08
     * text when no advanced timer is running.
     */
    protected function buildAdvancedRemainingText(array $advanced, $fallback)
    {
        if (!empty($advanced['paused'])) {
            $status = !empty($advanced['pause_status'])
                ? (string) $advanced['pause_status']
                : 'a pause status';

            return 'SLA paused while the ticket is in ' . $status . '.';
        }

        $order = array(
            'first_response' => 'First response',
            'next_response' => 'Next response',
            'resolution' => 'Resolution'
        );

        foreach ($order as $key => $label) {
            if (
                !isset($advanced[$key]['remaining_minutes'])
                || $advanced[$key]['remaining_minutes'] === null
            ) {
                continue;
            }

            $remaining = (int) $advanced[$key]['remaining_minutes'];

            if ($remaining < 0) {
                return $label . ' breached by '
                    . $this->formatDuration(abs($remaining) * 60) . '.';
            }

            return $label . ' due in ' . $this->formatDuration($remaining * 60)
                . ' of working time.';
        }

        if (!empty($advanced['resolution']['completed_at'])) {
            return !empty($advanced['resolution']['breached_at'])
                ? 'Resolved after the SLA deadline.'
                : 'Resolution SLA met.';
        }

        return $fallback;
    }

    protected function isDueSoon(array $ticketSla)
    {
        $now = time();
        $checks = array();

        if (
            empty($ticketSla['first_response_at'])
            && !empty($ticketSla['first_response_due_at'])
        ) {
            $target = max(
                300,
                (int) round(
                    ((int) $ticketSla['first_response_minutes'] * 60) * 0.25
                )
            );

            $checks[] = array(
                'due' => strtotime((string) $ticketSla['first_response_due_at']),
                'threshold' => $target
            );
        }

        if (
            empty($ticketSla['resolution_at'])
            && !empty($ticketSla['resolution_due_at'])
        ) {
            $target = max(
                900,
                (int) round(
                    ((int) $ticketSla['resolution_minutes'] * 60) * 0.25
                )
            );

            $checks[] = array(
                'due' => strtotime((string) $ticketSla['resolution_due_at']),
                'threshold' => $target
            );
        }

        foreach ($checks as $check) {
            if (
                $check['due']
                && $check['due'] >= $now
                && ($check['due'] - $now) <= $check['threshold']
            ) {
                return true;
            }
        }

        return false;
    }

    protected function buildRemainingText(array $ticketSla, $paused)
    {
        $now = time();

        if ($paused) {
            return 'Paused while waiting for customer.';
        }

        if (empty($ticketSla['first_response_at'])) {
            $due = !empty($ticketSla['first_response_due_at'])
                ? strtotime((string) $ticketSla['first_response_due_at'])
                : false;

            if ($due) {
                if ($due < $now) {
                    return 'First response breached by '
                        . $this->formatDuration($now - $due)
                        . '.';
                }

                return 'First response due in '
                    . $this->formatDuration($due - $now)
                    . '.';
            }
        }

        if (empty($ticketSla['resolution_at'])) {
            $due = !empty($ticketSla['resolution_due_at'])
                ? strtotime((string) $ticketSla['resolution_due_at'])
                : false;

            if ($due) {
                if ($due < $now) {
                    return 'Resolution breached by '
                        . $this->formatDuration($now - $due)
                        . '.';
                }

                return 'Resolution due in '
                    . $this->formatDuration($due - $now)
                    . '.';
            }
        }

        if (!empty($ticketSla['resolution_at'])) {
            return !empty($ticketSla['resolution_breached'])
                ? 'Resolved after the SLA deadline.'
                : 'Resolution SLA met.';
        }

        return '-';
    }

    protected function recordEventAndActivity(
        array $ticket,
        array $ticketSla,
        $eventType,
        $description,
        array $metadata = array(),
        $eventAt = null
    ) {
        $eventAt = $eventAt ?: date('Y-m-d H:i:s');

        $this->slaModel->insertSlaEvent(
            $ticket['internal_id'],
            isset($ticketSla['id']) ? $ticketSla['id'] : null,
            $eventType,
            $metadata,
            $eventAt
        );

        $this->slaModel->insertTicketActivity(
            $ticket['internal_id'],
            'ticket.sla_' . strtolower($eventType),
            $description,
            array_merge(
                array('sla_event_type' => $eventType),
                $metadata
            ),
            $eventAt
        );
    }

    protected function notConfiguredSummary($reason)
    {
        return array(
            'configured' => false,
            'status' => 'Not configured',
            'remaining' => $reason,
            'policy_id' => null,
            'policy_name' => null,
            'priority' => null,
            'timing_mode' => '24x7',
            'paused' => false,
            'advanced' => null,
            'first_response' => array(),
            'resolution' => array(),
            'escalation' => array()
        );
    }

    protected function addMinutes($dateTime, $minutes)
    {
        $timestamp = strtotime((string) $dateTime);

        if (!$timestamp) {
            $timestamp = time();
        }

        return date(
            'Y-m-d H:i:s',
            $timestamp + (max(0, (int) $minutes) * 60)
        );
    }

    protected function addSeconds($dateTime, $seconds)
    {
        $timestamp = strtotime((string) $dateTime);

        if (!$timestamp) {
            $timestamp = time();
        }

        return date(
            'Y-m-d H:i:s',
            $timestamp + max(0, (int) $seconds)
        );
    }

    protected function formatDuration($seconds)
    {
        $seconds = max(0, (int) $seconds);

        if ($seconds < 60) {
            return $seconds . ' sec';
        }

        $minutes = (int) floor($seconds / 60);

        if ($minutes < 60) {
            return $minutes . ' min';
        }

        $hours = (int) floor($minutes / 60);
        $remainingMinutes = $minutes % 60;

        if ($hours < 24) {
            return $hours . ' hr'
                . ($hours === 1 ? '' : 's')
                . ($remainingMinutes > 0 ? ' ' . $remainingMinutes . ' min' : '');
        }

        $days = (int) floor($hours / 24);
        $remainingHours = $hours % 24;

        return $days . ' day'
            . ($days === 1 ? '' : 's')
            . ($remainingHours > 0 ? ' ' . $remainingHours . ' hr' : '');
    }
}
