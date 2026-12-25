<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\SlaEscalationModel;
use App\Models\CustomerSupport\SlaMetricsModel;
use App\Models\CustomerSupport\SlaModel;
use App\Models\CustomerSupport\SlaPolicyModel;

/**
 * Build 13 advanced SLA timers.
 *
 * This class is the Build 13 extension of the existing TicketSlaService, not a
 * second SLA engine. TicketSlaService stays the public facade every existing
 * caller uses; it delegates the advanced work here.
 *
 * Existing components reused as-is:
 *   cs_ticket_sla        Build 08 first-response / resolution timers
 *   cs_sla_events        SLA audit history (no new history system)
 *   cs_ticket_activity   ticket timeline
 *   SlaModel             event + activity persistence
 *   TicketLifecycleService status vocabulary (never redefined here)
 *
 * Build 13 adds cs_ticket_sla_metrics for the concepts the existing schema
 * cannot represent: next-response cycles, SLA state, consumed working time,
 * calendar binding and pause accounting.
 *
 * PHP 7.4.33 compatible.
 */
class TicketSlaAdvancedService
{
    /* cs_sla_events event types. Deliberately distinct from the legacy
       SLA_PAUSED / SLA_RESUMED types so legacy pause detection in
       SlaModel::getOpenPauseEvent() keeps working untouched. */
    const EVENT_POLICY_APPLIED = 'SLA_POLICY_APPLIED';
    const EVENT_AT_RISK = 'SLA_AT_RISK';
    const EVENT_BREACHED = 'SLA_BREACHED';
    const EVENT_NEXT_RESPONSE_STARTED = 'SLA_NEXT_RESPONSE_STARTED';
    const EVENT_NEXT_RESPONSE_MET = 'SLA_NEXT_RESPONSE_MET';
    const EVENT_NEXT_RESPONSE_BREACHED = 'SLA_NEXT_RESPONSE_BREACHED';
    const EVENT_TIMER_PAUSED = 'SLA_TIMER_PAUSED';
    const EVENT_TIMER_RESUMED = 'SLA_TIMER_RESUMED';
    const EVENT_COMPLETED = 'SLA_COMPLETED';
    const EVENT_RECALCULATED = 'SLA_RECALCULATED';

    /** @var SlaMetricsModel */
    protected $metricsModel;

    /** @var SlaPolicyService */
    protected $policyService;

    /** @var BusinessTimeService */
    protected $businessTime;

    /** @var SlaEscalationModel */
    protected $escalationModel;

    /** @var SlaModel */
    protected $slaModel;

    public function __construct()
    {
        $this->metricsModel = new SlaMetricsModel();
        $this->policyService = new SlaPolicyService();
        $this->businessTime = new BusinessTimeService();
        $this->escalationModel = new SlaEscalationModel();
        $this->slaModel = new SlaModel();
    }

    /**
     * Build 13 tables installed?
     */
    public function isReady()
    {
        return $this->metricsModel->isReady() && $this->policyService->isReady();
    }

    /* ==================================================================
     | Lifecycle entry points (called by TicketSlaService)
     |================================================================== */

    /**
     * Create or adopt the advanced metrics row for a ticket.
     *
     * Tickets that already have a Build 08 cs_ticket_sla row are adopted with
     * origin = LEGACY_ADOPTED and keep their existing deadlines, so deploying
     * Build 13 never silently rewrites live SLA targets.
     *
     * A ticket whose cs_ticket_sla row was created in the same request is not
     * an adoption: it is a brand new Build 13 ticket, so pass
     * $adoptExistingDeadlines = false to let the business calendar own its
     * deadlines.
     *
     * @param array $ticket ticket row from TicketModel
     * @param array|null $ticketSla existing cs_ticket_sla row
     * @param bool $adoptExistingDeadlines keep the legacy due dates
     * @return array|null metrics row
     */
    public function ensureMetrics(
        array $ticket,
        $ticketSla = null,
        $adoptExistingDeadlines = true
    ) {
        if (!$this->isReady()) {
            return null;
        }

        $ticketId = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;

        if ($ticketId <= 0) {
            return null;
        }

        $existing = $this->metricsModel->getByTicketId($ticketId);

        if ($existing) {
            return $existing;
        }

        $policy = $this->policyService->matchPolicyForTicket($ticket);

        if (!$policy) {
            return null;
        }

        $calendarId = $this->policyService->calendarId($policy);
        $calendar = $calendarId > 0 ? $this->businessTime->getCalendar($calendarId) : null;

        $createdAt = !empty($ticket['created_at'])
            ? (string) $ticket['created_at']
            : date('Y-m-d H:i:s');

        $firstResponseTarget = $this->policyService->targetMinutes(
            $policy,
            SlaPolicyModel::METRIC_FIRST_RESPONSE
        );
        $nextResponseTarget = $this->policyService->targetMinutes(
            $policy,
            SlaPolicyModel::METRIC_NEXT_RESPONSE
        );
        $resolutionTarget = $this->policyService->targetMinutes(
            $policy,
            SlaPolicyModel::METRIC_RESOLUTION
        );

        $linkedSlaId = is_array($ticketSla) && !empty($ticketSla['id'])
            ? (int) $ticketSla['id']
            : null;

        $adopted = $linkedSlaId !== null && $adoptExistingDeadlines;

        $firstResponseDue = $adopted && !empty($ticketSla['first_response_due_at'])
            ? (string) $ticketSla['first_response_due_at']
            : ($firstResponseTarget > 0
                ? $this->businessTime->calculateDeadline($createdAt, $firstResponseTarget, $calendar)
                : null);

        $resolutionDue = $adopted && !empty($ticketSla['resolution_due_at'])
            ? (string) $ticketSla['resolution_due_at']
            : ($resolutionTarget > 0
                ? $this->businessTime->calculateDeadline($createdAt, $resolutionTarget, $calendar)
                : null);

        $firstResponseCompletedAt = $adopted && !empty($ticketSla['first_response_at'])
            ? (string) $ticketSla['first_response_at']
            : null;
        $resolutionCompletedAt = $adopted && !empty($ticketSla['resolution_at'])
            ? (string) $ticketSla['resolution_at']
            : null;

        $payload = array(
            'ticket_id' => $ticketId,
            'support_brand_id' => !empty($ticket['workspace_id']) ? (int) $ticket['workspace_id'] : null,
            'ticket_sla_id' => $linkedSlaId,
            'sla_policy_id' => (int) $policy['id'],
            'business_calendar_id' => $calendarId > 0 ? $calendarId : null,
            'timing_mode' => $calendarId > 0 ? 'BUSINESS_HOURS' : '24X7',
            'sla_state' => SlaMetricsModel::STATE_ON_TRACK,
            'origin' => $adopted ? 'LEGACY_ADOPTED' : 'BUILD13',
            /*
             * Legacy snapshot of the policy-level default warning only.
             * Per-metric At Risk evaluation uses SlaPolicyService::warningMinutes()
             * for FIRST_RESPONSE / NEXT_RESPONSE / RESOLUTION independently.
             */
            'warning_minutes' => $this->policyDefaultWarningMinutes($policy),
            'first_response_target_minutes' => $firstResponseTarget > 0 ? $firstResponseTarget : null,
            'first_response_due_at' => $firstResponseDue,
            'first_response_state' => SlaMetricsModel::METRIC_PENDING,
            'next_response_target_minutes' => $nextResponseTarget > 0 ? $nextResponseTarget : null,
            'next_response_state' => SlaMetricsModel::METRIC_IDLE,
            'resolution_target_minutes' => $resolutionTarget > 0 ? $resolutionTarget : null,
            'resolution_due_at' => $resolutionDue,
            'resolution_state' => SlaMetricsModel::METRIC_PENDING,
            'sla_started_at' => $createdAt,
            'last_evaluated_at' => date('Y-m-d H:i:s')
        );

        $metricsId = $this->metricsModel->create($payload);

        if ($metricsId <= 0) {
            return null;
        }

        $metrics = $this->metricsModel->getByTicketId($ticketId);

        if (!$metrics) {
            return null;
        }

        $this->recordEvent(
            $ticket,
            $metrics,
            self::EVENT_POLICY_APPLIED,
            'Advanced SLA policy "'
            . (isset($policy['name']) ? $policy['name'] : ('#' . $policy['id']))
            . '" applied.',
            array(
                'policy_id' => (int) $policy['id'],
                'policy_name' => isset($policy['name']) ? $policy['name'] : null,
                'match_score' => isset($policy['match_score']) ? (int) $policy['match_score'] : 0,
                'timing_mode' => $payload['timing_mode'],
                'business_calendar_id' => $calendarId > 0 ? $calendarId : null,
                'origin' => $payload['origin']
            )
        );

        /* Adopted tickets may already have satisfied metrics. */
        if ($firstResponseCompletedAt !== null) {
            $this->completeFirstResponse($ticket, $firstResponseCompletedAt);
            $metrics = $this->metricsModel->getByTicketId($ticketId);
        }

        if ($resolutionCompletedAt !== null) {
            $this->completeResolution($ticket, $resolutionCompletedAt);
            $metrics = $this->metricsModel->getByTicketId($ticketId);
        }

        return $metrics;
    }

    /**
     * First qualifying PUBLIC agent reply. Internal notes never reach here.
     */
    public function completeFirstResponse(array $ticket, $respondedAt = null)
    {
        $metrics = $this->ensureMetrics($ticket);

        if (!$metrics) {
            return false;
        }

        if (!empty($metrics['first_response_completed_at'])) {
            return true;
        }

        $respondedAt = $respondedAt ?: date('Y-m-d H:i:s');
        $calendar = $this->calendarFor($metrics);

        $startedAt = !empty($metrics['sla_started_at'])
            ? (string) $metrics['sla_started_at']
            : (string) $ticket['created_at'];

        $consumed = max(
            0,
            $this->businessTime->calculateWorkingMinutes($startedAt, $respondedAt, $calendar)
                - (int) $metrics['pause_working_minutes']
        );

        $due = !empty($metrics['first_response_due_at'])
            ? strtotime((string) $metrics['first_response_due_at'])
            : false;
        $late = $due && strtotime($respondedAt) > $due;

        $update = array(
            'first_response_completed_at' => $respondedAt,
            'first_response_working_minutes' => $consumed,
            'first_response_state' => $late
                ? SlaMetricsModel::METRIC_BREACHED_MET
                : SlaMetricsModel::METRIC_MET
        );

        if ($late && empty($metrics['first_response_breached_at'])) {
            $update['first_response_breached_at'] = $respondedAt;
        }

        $this->metricsModel->updateMetrics((int) $metrics['id'], $update);

        $metrics = array_merge($metrics, $update);

        $this->refreshState($ticket, $metrics);

        return true;
    }

    /**
     * Customer public reply starts a new Next Response cycle.
     *
     * A cycle only starts once First Response is satisfied, otherwise the
     * first-response timer is the running metric and counting both would
     * double-penalise the same reply.
     */
    public function startNextResponseCycle(array $ticket, $repliedAt = null)
    {
        $metrics = $this->ensureMetrics($ticket);

        if (!$metrics) {
            return false;
        }

        if (empty($metrics['first_response_completed_at'])) {
            return false;
        }

        $target = (int) $metrics['next_response_target_minutes'];

        if ($target <= 0) {
            return false;
        }

        $running = in_array(
            (string) $metrics['next_response_state'],
            array(SlaMetricsModel::METRIC_RUNNING, SlaMetricsModel::METRIC_AT_RISK),
            true
        );

        if ($running) {
            return true;
        }

        $repliedAt = $repliedAt ?: date('Y-m-d H:i:s');
        $calendar = $this->calendarFor($metrics);

        $update = array(
            'next_response_started_at' => $repliedAt,
            'next_response_due_at' => $this->businessTime->calculateDeadline(
                $repliedAt,
                $target,
                $calendar
            ),
            'next_response_completed_at' => null,
            'next_response_working_minutes' => null,
            'next_response_state' => SlaMetricsModel::METRIC_RUNNING,
            'next_response_at_risk_at' => null,
            'next_response_breached_at' => null,
            'next_response_cycles' => (int) $metrics['next_response_cycles'] + 1
        );

        $this->metricsModel->updateMetrics((int) $metrics['id'], $update);

        $metrics = array_merge($metrics, $update);

        $this->recordEvent(
            $ticket,
            $metrics,
            self::EVENT_NEXT_RESPONSE_STARTED,
            'Next response SLA started after a customer reply.',
            array(
                'cycle' => (int) $update['next_response_cycles'],
                'target_minutes' => $target,
                'due_at' => $update['next_response_due_at']
            ),
            $repliedAt
        );

        $this->refreshState($ticket, $metrics);

        return true;
    }

    /**
     * Public agent reply satisfies the running Next Response cycle.
     */
    public function completeNextResponse(array $ticket, $respondedAt = null)
    {
        if (!$this->isReady()) {
            return false;
        }

        $ticketId = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
        $metrics = $ticketId > 0 ? $this->metricsModel->getByTicketId($ticketId) : null;

        if (!$metrics) {
            return false;
        }

        $running = in_array(
            (string) $metrics['next_response_state'],
            array(SlaMetricsModel::METRIC_RUNNING, SlaMetricsModel::METRIC_AT_RISK),
            true
        );

        if (!$running || empty($metrics['next_response_started_at'])) {
            return false;
        }

        $respondedAt = $respondedAt ?: date('Y-m-d H:i:s');
        $calendar = $this->calendarFor($metrics);

        $consumed = $this->businessTime->calculateWorkingMinutes(
            (string) $metrics['next_response_started_at'],
            $respondedAt,
            $calendar
        );

        $due = !empty($metrics['next_response_due_at'])
            ? strtotime((string) $metrics['next_response_due_at'])
            : false;
        $late = $due && strtotime($respondedAt) > $due;

        $update = array(
            'next_response_completed_at' => $respondedAt,
            'next_response_working_minutes' => max(0, $consumed),
            'next_response_state' => $late
                ? SlaMetricsModel::METRIC_BREACHED_MET
                : SlaMetricsModel::METRIC_MET
        );

        if ($late && empty($metrics['next_response_breached_at'])) {
            $update['next_response_breached_at'] = $respondedAt;
            $update['next_response_breach_count'] =
                (int) $metrics['next_response_breach_count'] + 1;
        }

        $this->metricsModel->updateMetrics((int) $metrics['id'], $update);

        $metrics = array_merge($metrics, $update);

        $this->recordEvent(
            $ticket,
            $metrics,
            $late ? self::EVENT_NEXT_RESPONSE_BREACHED : self::EVENT_NEXT_RESPONSE_MET,
            $late
                ? 'Next response SLA was answered after the deadline.'
                : 'Next response SLA was met.',
            array(
                'cycle' => (int) $metrics['next_response_cycles'],
                'due_at' => isset($metrics['next_response_due_at'])
                    ? $metrics['next_response_due_at']
                    : null,
                'working_minutes' => (int) $update['next_response_working_minutes']
            ),
            $respondedAt
        );

        $this->refreshState($ticket, $metrics);

        return true;
    }

    /**
     * Ticket reached the existing resolved lifecycle state.
     */
    public function completeResolution(array $ticket, $resolvedAt = null)
    {
        $metrics = $this->ensureMetrics($ticket);

        if (!$metrics) {
            return false;
        }

        if (!empty($metrics['resolution_completed_at'])) {
            return true;
        }

        $resolvedAt = $resolvedAt ?: date('Y-m-d H:i:s');
        $calendar = $this->calendarFor($metrics);

        $startedAt = !empty($metrics['sla_started_at'])
            ? (string) $metrics['sla_started_at']
            : (string) $ticket['created_at'];

        $consumed = max(
            0,
            $this->businessTime->calculateWorkingMinutes($startedAt, $resolvedAt, $calendar)
                - (int) $metrics['pause_working_minutes']
        );

        $due = !empty($metrics['resolution_due_at'])
            ? strtotime((string) $metrics['resolution_due_at'])
            : false;
        $late = $due && strtotime($resolvedAt) > $due;

        $update = array(
            'resolution_completed_at' => $resolvedAt,
            'resolution_working_minutes' => $consumed,
            'resolution_state' => $late
                ? SlaMetricsModel::METRIC_BREACHED_MET
                : SlaMetricsModel::METRIC_MET
        );

        if ($late && empty($metrics['resolution_breached_at'])) {
            $update['resolution_breached_at'] = $resolvedAt;
        }

        $this->metricsModel->updateMetrics((int) $metrics['id'], $update);

        $metrics = array_merge($metrics, $update);

        $this->refreshState($ticket, $metrics);

        return true;
    }

    /**
     * Mirror the existing reopen behaviour: resolution restarts from the
     * reopen moment. Ticket creation time and the original breach history are
     * intentionally preserved.
     */
    public function restartResolutionAfterReopen(array $ticket, $reopenedAt = null)
    {
        $metrics = $this->ensureMetrics($ticket);

        if (!$metrics) {
            return false;
        }

        $target = (int) $metrics['resolution_target_minutes'];

        if ($target <= 0) {
            return false;
        }

        $reopenedAt = $reopenedAt ?: date('Y-m-d H:i:s');
        $calendar = $this->calendarFor($metrics);

        $update = array(
            'resolution_due_at' => $this->businessTime->calculateDeadline(
                $reopenedAt,
                $target,
                $calendar
            ),
            'resolution_completed_at' => null,
            'resolution_working_minutes' => null,
            'resolution_state' => SlaMetricsModel::METRIC_PENDING,
            'resolution_at_risk_at' => null
        );

        $this->metricsModel->updateMetrics((int) $metrics['id'], $update);

        $metrics = array_merge($metrics, $update);

        $this->refreshState($ticket, $metrics);

        return true;
    }

    /**
     * Pause / resume driven by configured pause rules against EXISTING
     * lifecycle statuses. Build 13 never introduces a new ticket status.
     */
    public function handleStatusTransition(array $ticket, $fromStatus, $toStatus, $changedAt = null)
    {
        $metrics = $this->ensureMetrics($ticket);

        if (!$metrics) {
            return false;
        }

        $changedAt = $changedAt ?: date('Y-m-d H:i:s');
        $toStatus = trim((string) $toStatus);
        $fromStatus = trim((string) $fromStatus);

        $toRule = $this->escalationModel->findPauseRule(
            $toStatus,
            isset($metrics['sla_policy_id']) ? (int) $metrics['sla_policy_id'] : null
        );

        if ($toRule && empty($metrics['paused'])) {
            return $this->pauseTimers($ticket, $metrics, $toRule, $toStatus, $changedAt);
        }

        if (!$toRule && !empty($metrics['paused'])) {
            return $this->resumeTimers($ticket, $metrics, $changedAt);
        }

        /* Same paused status again, or a move between two paused statuses:
           nothing to extend, so the operation stays idempotent. */
        $this->refreshState($ticket, $metrics);

        return true;
    }

    protected function pauseTimers(array $ticket, array $metrics, array $rule, $status, $pausedAt)
    {
        $update = array(
            'paused' => 1,
            'pause_status' => $status,
            'pause_started_at' => $pausedAt,
            'pause_ended_at' => null,
            'pause_cycles' => (int) $metrics['pause_cycles'] + 1,
            'sla_state' => SlaMetricsModel::STATE_PAUSED
        );

        $this->metricsModel->updateMetrics((int) $metrics['id'], $update);

        $metrics = array_merge($metrics, $update);

        $this->recordEvent(
            $ticket,
            $metrics,
            self::EVENT_TIMER_PAUSED,
            'SLA timers paused because the ticket moved to ' . $status . '.',
            array(
                'status' => $status,
                'pause_rule_id' => isset($rule['id']) ? (int) $rule['id'] : null,
                'pause_first_response' => !empty($rule['pause_first_response']) ? 1 : 0,
                'pause_next_response' => !empty($rule['pause_next_response']) ? 1 : 0,
                'pause_resolution' => !empty($rule['pause_resolution']) ? 1 : 0
            ),
            $pausedAt
        );

        $this->emitAutomationEvent('sla.paused', $ticket, $metrics, array('status' => $status));

        return true;
    }

    protected function resumeTimers(array $ticket, array $metrics, $resumedAt)
    {
        $pausedAt = !empty($metrics['pause_started_at'])
            ? (string) $metrics['pause_started_at']
            : null;

        if ($pausedAt === null) {
            $this->metricsModel->updateMetrics((int) $metrics['id'], array(
                'paused' => 0,
                'pause_status' => null
            ));

            return true;
        }

        $calendar = $this->calendarFor($metrics);
        $pausedMinutes = $this->businessTime->calculateWorkingMinutes(
            $pausedAt,
            $resumedAt,
            $calendar
        );

        $rule = $this->escalationModel->findPauseRule(
            (string) $metrics['pause_status'],
            isset($metrics['sla_policy_id']) ? (int) $metrics['sla_policy_id'] : null
        );

        $update = array(
            'paused' => 0,
            'pause_status' => null,
            'pause_ended_at' => $resumedAt,
            'pause_working_minutes' => (int) $metrics['pause_working_minutes'] + max(0, $pausedMinutes)
        );

        if ($pausedMinutes > 0) {
            $pauseFirstResponse = !$rule || !empty($rule['pause_first_response']);
            $pauseNextResponse = !$rule || !empty($rule['pause_next_response']);
            $pauseResolution = !$rule || !empty($rule['pause_resolution']);

            if (
                $pauseFirstResponse
                && empty($metrics['first_response_completed_at'])
                && !empty($metrics['first_response_due_at'])
            ) {
                $update['first_response_due_at'] = $this->businessTime->extendDeadlineByPause(
                    (string) $metrics['first_response_due_at'],
                    $pausedMinutes,
                    $calendar
                );
            }

            if (
                $pauseNextResponse
                && !empty($metrics['next_response_due_at'])
                && in_array(
                    (string) $metrics['next_response_state'],
                    array(SlaMetricsModel::METRIC_RUNNING, SlaMetricsModel::METRIC_AT_RISK),
                    true
                )
            ) {
                $update['next_response_due_at'] = $this->businessTime->extendDeadlineByPause(
                    (string) $metrics['next_response_due_at'],
                    $pausedMinutes,
                    $calendar
                );
            }

            if (
                $pauseResolution
                && empty($metrics['resolution_completed_at'])
                && !empty($metrics['resolution_due_at'])
            ) {
                $update['resolution_due_at'] = $this->businessTime->extendDeadlineByPause(
                    (string) $metrics['resolution_due_at'],
                    $pausedMinutes,
                    $calendar
                );
            }
        }

        $this->metricsModel->updateMetrics((int) $metrics['id'], $update);

        $metrics = array_merge($metrics, $update);

        $this->recordEvent(
            $ticket,
            $metrics,
            self::EVENT_TIMER_RESUMED,
            'SLA timers resumed after ' . max(0, $pausedMinutes) . ' paused working minute(s).',
            array(
                'paused_working_minutes' => max(0, $pausedMinutes),
                'first_response_due_at' => isset($update['first_response_due_at'])
                    ? $update['first_response_due_at']
                    : null,
                'next_response_due_at' => isset($update['next_response_due_at'])
                    ? $update['next_response_due_at']
                    : null,
                'resolution_due_at' => isset($update['resolution_due_at'])
                    ? $update['resolution_due_at']
                    : null
            ),
            $resumedAt
        );

        $this->emitAutomationEvent('sla.resumed', $ticket, $metrics, array(
            'paused_working_minutes' => max(0, $pausedMinutes)
        ));

        $this->refreshState($ticket, $metrics);

        return true;
    }

    /* ==================================================================
     | Evaluation
     |================================================================== */

    /**
     * Evaluate every running timer and apply At Risk / Breached transitions.
     *
     * Each transition is emitted at most once because the transition moment is
     * stored on the metrics row, which makes repeated worker runs idempotent.
     *
     * @return array summary of applied transitions
     */
    public function evaluate(array $ticket, array $metrics = null, $now = null)
    {
        if (!$this->isReady()) {
            return array('evaluated' => false);
        }

        if ($metrics === null) {
            $metrics = $this->ensureMetrics($ticket);
        }

        if (!$metrics) {
            return array('evaluated' => false);
        }

        $now = $now ?: date('Y-m-d H:i:s');
        $nowTs = strtotime($now);
        $calendar = $this->calendarFor($metrics);
        $update = array('last_evaluated_at' => $now);
        $transitions = array();

        if (!empty($metrics['paused'])) {
            $update['sla_state'] = SlaMetricsModel::STATE_PAUSED;
            $this->metricsModel->updateMetrics((int) $metrics['id'], $update);

            return array('evaluated' => true, 'transitions' => $transitions);
        }

        $checks = array(
            SlaPolicyModel::METRIC_FIRST_RESPONSE => array(
                'due' => 'first_response_due_at',
                'state' => 'first_response_state',
                'at_risk' => 'first_response_at_risk_at',
                'breached' => 'first_response_breached_at',
                'completed' => 'first_response_completed_at',
                'running_states' => array(
                    SlaMetricsModel::METRIC_PENDING,
                    SlaMetricsModel::METRIC_AT_RISK
                ),
                'idle_after_clear' => SlaMetricsModel::METRIC_PENDING,
                'event' => 'sla.first_response_breached'
            ),
            SlaPolicyModel::METRIC_NEXT_RESPONSE => array(
                'due' => 'next_response_due_at',
                'state' => 'next_response_state',
                'at_risk' => 'next_response_at_risk_at',
                'breached' => 'next_response_breached_at',
                'completed' => 'next_response_completed_at',
                'running_states' => array(
                    SlaMetricsModel::METRIC_RUNNING,
                    SlaMetricsModel::METRIC_AT_RISK
                ),
                'idle_after_clear' => SlaMetricsModel::METRIC_RUNNING,
                'event' => 'sla.next_response_breached'
            ),
            SlaPolicyModel::METRIC_RESOLUTION => array(
                'due' => 'resolution_due_at',
                'state' => 'resolution_state',
                'at_risk' => 'resolution_at_risk_at',
                'breached' => 'resolution_breached_at',
                'completed' => 'resolution_completed_at',
                'running_states' => array(
                    SlaMetricsModel::METRIC_PENDING,
                    SlaMetricsModel::METRIC_AT_RISK
                ),
                'idle_after_clear' => SlaMetricsModel::METRIC_PENDING,
                'event' => 'sla.resolution_breached'
            )
        );

        /*
         * Per-metric warning thresholds from the brand-scoped policy.
         * Never apply a single metrics.warning_minutes value to all metrics.
         */
        $policy = $this->policyForMetrics($metrics);

        foreach ($checks as $metric => $config) {
            if (!empty($metrics[$config['completed']])) {
                continue;
            }

            if (!in_array((string) $metrics[$config['state']], $config['running_states'], true)) {
                continue;
            }

            if (empty($metrics[$config['due']])) {
                continue;
            }

            $dueTs = strtotime((string) $metrics[$config['due']]);

            if (!$dueTs) {
                continue;
            }

            if ($nowTs >= $dueTs) {
                if (!empty($metrics[$config['breached']])) {
                    continue;
                }

                $update[$config['breached']] = $now;
                $update[$config['state']] = SlaMetricsModel::METRIC_BREACHED;

                if ($metric === SlaPolicyModel::METRIC_NEXT_RESPONSE) {
                    $update['next_response_breach_count'] =
                        (int) $metrics['next_response_breach_count'] + 1;
                }

                $transitions[] = array(
                    'metric' => $metric,
                    'state' => SlaMetricsModel::STATE_BREACHED,
                    'event' => $config['event'],
                    'due_at' => (string) $metrics[$config['due']]
                );

                continue;
            }

            $warning = $this->warningMinutesForMetric(
                $metrics,
                $policy,
                $metric
            );

            $remaining = $this->businessTime->calculateWorkingMinutes(
                $now,
                (string) $metrics[$config['due']],
                $calendar
            );

            /*
             * Stale AT_RISK (e.g. after Recalculate cleared *_at_risk_at, or
             * after correcting an incorrectly shared resolution warning): when
             * remaining is again above this metric's warning, restore the
             * running/pending state without emitting a new event.
             */
            if ($remaining > $warning) {
                if (
                    !empty($metrics[$config['at_risk']])
                    || (string) $metrics[$config['state']] === SlaMetricsModel::METRIC_AT_RISK
                ) {
                    $update[$config['at_risk']] = null;
                    $update[$config['state']] = $config['idle_after_clear'];
                    $metrics[$config['at_risk']] = null;
                    $metrics[$config['state']] = $config['idle_after_clear'];
                }
                continue;
            }

            if (!empty($metrics[$config['at_risk']])) {
                continue;
            }

            $update[$config['at_risk']] = $now;
            $update[$config['state']] = SlaMetricsModel::METRIC_AT_RISK;

            $transitions[] = array(
                'metric' => $metric,
                'state' => SlaMetricsModel::STATE_AT_RISK,
                'event' => 'sla.at_risk',
                'due_at' => (string) $metrics[$config['due']],
                'remaining_minutes' => $remaining
            );
        }

        $merged = array_merge($metrics, $update);
        $update['sla_state'] = $this->deriveState($ticket, $merged);

        $this->metricsModel->updateMetrics((int) $metrics['id'], $update);

        $merged = array_merge($metrics, $update);

        /*
         * SLA state is persisted BEFORE escalation runs. A failing escalation
         * action can never roll back a correct SLA transition.
         */
        foreach ($transitions as $transition) {
            $this->publishTransition($ticket, $merged, $transition, $now);
        }

        $this->maybeAnnounceCompletion($ticket, $merged, $now);

        return array(
            'evaluated' => true,
            'transitions' => $transitions,
            'sla_state' => $update['sla_state']
        );
    }

    /**
     * Recompute the aggregate SLA state without re-running breach detection.
     */
    protected function refreshState(array $ticket, array $metrics)
    {
        $state = $this->deriveState($ticket, $metrics);

        if ((string) $metrics['sla_state'] !== $state) {
            $this->metricsModel->updateMetrics((int) $metrics['id'], array('sla_state' => $state));
            $metrics['sla_state'] = $state;
        }

        $this->maybeAnnounceCompletion($ticket, $metrics, date('Y-m-d H:i:s'));

        return $state;
    }

    protected function deriveState(array $ticket, array $metrics)
    {
        if (!empty($metrics['paused'])) {
            return SlaMetricsModel::STATE_PAUSED;
        }

        if (
            !empty($metrics['first_response_breached_at'])
            || !empty($metrics['resolution_breached_at'])
            || (int) $metrics['next_response_breach_count'] > 0
        ) {
            return SlaMetricsModel::STATE_BREACHED;
        }

        $atRisk = in_array(
            (string) $metrics['first_response_state'],
            array(SlaMetricsModel::METRIC_AT_RISK),
            true
        )
            || (string) $metrics['next_response_state'] === SlaMetricsModel::METRIC_AT_RISK
            || (string) $metrics['resolution_state'] === SlaMetricsModel::METRIC_AT_RISK;

        if ($atRisk) {
            return SlaMetricsModel::STATE_AT_RISK;
        }

        $status = isset($ticket['status']) ? (string) $ticket['status'] : '';
        $terminal = in_array($status, array('Resolved', 'Closed'), true);

        if (!empty($metrics['resolution_completed_at']) || $terminal) {
            $nextRunning = in_array(
                (string) $metrics['next_response_state'],
                array(SlaMetricsModel::METRIC_RUNNING, SlaMetricsModel::METRIC_AT_RISK),
                true
            );

            if (!$nextRunning) {
                return SlaMetricsModel::STATE_COMPLETED;
            }
        }

        return SlaMetricsModel::STATE_ON_TRACK;
    }

    protected function maybeAnnounceCompletion(array $ticket, array $metrics, $now)
    {
        if ((string) $metrics['sla_state'] !== SlaMetricsModel::STATE_COMPLETED) {
            return;
        }

        $ticketId = (int) $ticket['internal_id'];

        if ($this->slaModel->eventExists($ticketId, self::EVENT_COMPLETED)) {
            return;
        }

        $this->recordEvent(
            $ticket,
            $metrics,
            self::EVENT_COMPLETED,
            'Advanced SLA completed for this ticket.',
            array(
                'resolution_completed_at' => isset($metrics['resolution_completed_at'])
                    ? $metrics['resolution_completed_at']
                    : null,
                'resolution_working_minutes' => isset($metrics['resolution_working_minutes'])
                    ? (int) $metrics['resolution_working_minutes']
                    : null
            ),
            $now
        );

        $this->emitAutomationEvent('sla.completed', $ticket, $metrics, array());
    }

    /**
     * Persist the audit trail for one transition, then hand it to escalation.
     */
    protected function publishTransition(array $ticket, array $metrics, array $transition, $now)
    {
        $isBreach = $transition['state'] === SlaMetricsModel::STATE_BREACHED;

        $this->recordEvent(
            $ticket,
            $metrics,
            $isBreach ? self::EVENT_BREACHED : self::EVENT_AT_RISK,
            $isBreach
                ? $this->metricLabel($transition['metric']) . ' SLA was breached.'
                : $this->metricLabel($transition['metric']) . ' SLA is at risk of breaching.',
            array(
                'metric' => $transition['metric'],
                'due_at' => isset($transition['due_at']) ? $transition['due_at'] : null,
                'remaining_minutes' => isset($transition['remaining_minutes'])
                    ? (int) $transition['remaining_minutes']
                    : null
            ),
            $now
        );

        $context = array(
            'metric' => $transition['metric'],
            'due_at' => isset($transition['due_at']) ? $transition['due_at'] : null
        );

        /* Generic event first, then the metric-specific event. */
        $this->emitAutomationEvent(
            $isBreach ? 'sla.breached' : 'sla.at_risk',
            $ticket,
            $metrics,
            $context
        );

        if ($isBreach && !empty($transition['event'])) {
            $this->emitAutomationEvent($transition['event'], $ticket, $metrics, $context);
        }

        try {
            (new SlaEscalationService())->runEscalation(
                $ticket,
                $metrics,
                $isBreach
                    ? SlaEscalationModel::TRIGGER_BREACHED
                    : SlaEscalationModel::TRIGGER_AT_RISK,
                $transition['metric'],
                $context
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support SLA escalation error ['
                . (isset($ticket['ticket_number']) ? $ticket['ticket_number'] : '?')
                . ']: ' . $e->getMessage()
            );
        }
    }

    protected function emitAutomationEvent($eventKey, array $ticket, array $metrics, array $context)
    {
        $ticketNumber = isset($ticket['ticket_number'])
            ? (string) $ticket['ticket_number']
            : '';

        if ($ticketNumber === '') {
            return;
        }

        try {
            AutomationService::dispatch(
                $eventKey,
                $ticketNumber,
                array_merge(
                    array(
                        'sla_state' => isset($metrics['sla_state'])
                            ? (string) $metrics['sla_state']
                            : '',
                        'sla_policy_id' => isset($metrics['sla_policy_id'])
                            ? (int) $metrics['sla_policy_id']
                            : null
                    ),
                    $context
                )
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support SLA automation dispatch error [' . $eventKey . ']: '
                . $e->getMessage()
            );
        }
    }

    /* ==================================================================
     | Presentation + admin operations
     |================================================================== */

    /**
     * Advanced block merged into the existing TicketSlaService summary.
     */
    public function buildSummary(array $ticket, array $metrics = null)
    {
        if (!$this->isReady()) {
            return null;
        }

        $ticketId = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;

        if ($metrics === null) {
            $metrics = $ticketId > 0 ? $this->metricsModel->getByTicketId($ticketId) : null;
        }

        if (!$metrics) {
            return null;
        }

        $calendarId = isset($metrics['business_calendar_id'])
            ? (int) $metrics['business_calendar_id']
            : 0;
        $calendar = $calendarId > 0 ? $this->businessTime->getCalendar($calendarId) : null;

        $policy = null;

        if (!empty($metrics['sla_policy_id'])) {
            try {
                $policy = $this->policyService->getPolicy((int) $metrics['sla_policy_id']);
            } catch (\Throwable $e) {
                $policy = null;
            }
        }

        return array(
            'available' => true,
            'state' => (string) $metrics['sla_state'],
            'state_label' => $this->stateLabel((string) $metrics['sla_state']),
            'policy_id' => isset($metrics['sla_policy_id'])
                ? (int) $metrics['sla_policy_id']
                : null,
            'policy_name' => $policy && isset($policy['name'])
                ? (string) $policy['name']
                : null,
            'timing_mode' => (string) $metrics['timing_mode'],
            'calendar_label' => $this->businessTime->describeCalendar($calendar),
            'origin' => (string) $metrics['origin'],
            'paused' => !empty($metrics['paused']),
            'pause_status' => isset($metrics['pause_status']) ? $metrics['pause_status'] : null,
            'pause_started_at' => isset($metrics['pause_started_at'])
                ? $metrics['pause_started_at']
                : null,
            'pause_working_minutes' => (int) $metrics['pause_working_minutes'],
            'first_response' => $this->summariseMetric($metrics, 'first_response', $calendar),
            'next_response' => $this->summariseMetric($metrics, 'next_response', $calendar),
            'resolution' => $this->summariseMetric($metrics, 'resolution', $calendar)
        );
    }

    protected function summariseMetric(array $metrics, $prefix, $calendar)
    {
        $state = (string) $metrics[$prefix . '_state'];
        $due = !empty($metrics[$prefix . '_due_at'])
            ? (string) $metrics[$prefix . '_due_at']
            : null;
        $completedAt = !empty($metrics[$prefix . '_completed_at'])
            ? (string) $metrics[$prefix . '_completed_at']
            : null;

        $remaining = null;

        if ($completedAt === null && $due !== null && empty($metrics['paused'])) {
            $now = date('Y-m-d H:i:s');

            if (strtotime($due) > strtotime($now)) {
                $remaining = $this->businessTime->calculateWorkingMinutes($now, $due, $calendar);
            } else {
                $remaining = -1 * $this->businessTime->calculateWorkingMinutes($due, $now, $calendar);
            }
        }

        return array(
            'state' => $state,
            'state_label' => $this->metricStateLabel($state),
            'target_minutes' => isset($metrics[$prefix . '_target_minutes'])
                && $metrics[$prefix . '_target_minutes'] !== null
                ? (int) $metrics[$prefix . '_target_minutes']
                : null,
            'due_at' => $due,
            'completed_at' => $completedAt,
            'working_minutes' => isset($metrics[$prefix . '_working_minutes'])
                && $metrics[$prefix . '_working_minutes'] !== null
                ? (int) $metrics[$prefix . '_working_minutes']
                : null,
            'breached_at' => !empty($metrics[$prefix . '_breached_at'])
                ? (string) $metrics[$prefix . '_breached_at']
                : null,
            'remaining_minutes' => $remaining
        );
    }

    /**
     * Explicit, permissioned recalculation. Never triggered automatically so
     * live deadlines are never rewritten behind an administrator's back.
     */
    public function recalculate(array $ticket)
    {
        if (!$this->isReady()) {
            return false;
        }

        $ticketId = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
        $metrics = $ticketId > 0 ? $this->metricsModel->getByTicketId($ticketId) : null;

        if (!$metrics) {
            return (bool) $this->ensureMetrics($ticket);
        }

        $policy = $this->policyService->matchPolicyForTicket($ticket);

        if (!$policy) {
            return false;
        }

        $calendarId = $this->policyService->calendarId($policy);
        $calendar = $calendarId > 0 ? $this->businessTime->getCalendar($calendarId) : null;

        $startedAt = !empty($metrics['sla_started_at'])
            ? (string) $metrics['sla_started_at']
            : (string) $ticket['created_at'];

        $firstResponseTarget = $this->policyService->targetMinutes(
            $policy,
            SlaPolicyModel::METRIC_FIRST_RESPONSE
        );
        $nextResponseTarget = $this->policyService->targetMinutes(
            $policy,
            SlaPolicyModel::METRIC_NEXT_RESPONSE
        );
        $resolutionTarget = $this->policyService->targetMinutes(
            $policy,
            SlaPolicyModel::METRIC_RESOLUTION
        );

        $update = array(
            'sla_policy_id' => (int) $policy['id'],
            'business_calendar_id' => $calendarId > 0 ? $calendarId : null,
            'timing_mode' => $calendarId > 0 ? 'BUSINESS_HOURS' : '24X7',
            'origin' => 'BUILD13',
            /* Legacy snapshot only — evaluate() uses per-metric policy warnings. */
            'warning_minutes' => $this->policyDefaultWarningMinutes($policy),
            'first_response_target_minutes' => $firstResponseTarget > 0 ? $firstResponseTarget : null,
            'next_response_target_minutes' => $nextResponseTarget > 0 ? $nextResponseTarget : null,
            'resolution_target_minutes' => $resolutionTarget > 0 ? $resolutionTarget : null,
            'last_evaluated_at' => date('Y-m-d H:i:s')
        );

        $pauseMinutes = (int) $metrics['pause_working_minutes'];

        if (empty($metrics['first_response_completed_at']) && $firstResponseTarget > 0) {
            $update['first_response_due_at'] = $this->businessTime->extendDeadlineByPause(
                $this->businessTime->calculateDeadline($startedAt, $firstResponseTarget, $calendar),
                $pauseMinutes,
                $calendar
            );
            $update['first_response_at_risk_at'] = null;
            $update['first_response_breached_at'] = null;
            $update['first_response_state'] = SlaMetricsModel::METRIC_PENDING;
        }

        if (empty($metrics['resolution_completed_at']) && $resolutionTarget > 0) {
            $update['resolution_due_at'] = $this->businessTime->extendDeadlineByPause(
                $this->businessTime->calculateDeadline($startedAt, $resolutionTarget, $calendar),
                $pauseMinutes,
                $calendar
            );
            $update['resolution_at_risk_at'] = null;
            $update['resolution_breached_at'] = null;
            $update['resolution_state'] = SlaMetricsModel::METRIC_PENDING;
        }

        if (
            $nextResponseTarget > 0
            && !empty($metrics['next_response_started_at'])
            && in_array(
                (string) $metrics['next_response_state'],
                array(SlaMetricsModel::METRIC_RUNNING, SlaMetricsModel::METRIC_AT_RISK),
                true
            )
        ) {
            $update['next_response_due_at'] = $this->businessTime->calculateDeadline(
                (string) $metrics['next_response_started_at'],
                $nextResponseTarget,
                $calendar
            );
            $update['next_response_at_risk_at'] = null;
            $update['next_response_state'] = SlaMetricsModel::METRIC_RUNNING;
        }

        $this->metricsModel->updateMetrics((int) $metrics['id'], $update);

        $metrics = array_merge($metrics, $update);

        $this->recordEvent(
            $ticket,
            $metrics,
            self::EVENT_RECALCULATED,
            'Advanced SLA deadlines recalculated from the current policy configuration.',
            array(
                'policy_id' => (int) $policy['id'],
                'first_response_due_at' => isset($update['first_response_due_at'])
                    ? $update['first_response_due_at']
                    : null,
                'resolution_due_at' => isset($update['resolution_due_at'])
                    ? $update['resolution_due_at']
                    : null
            )
        );

        $this->evaluate($ticket, $metrics);

        return true;
    }

    /* ==================================================================
     | Helpers
     |================================================================== */

    protected function calendarFor(array $metrics)
    {
        $calendarId = isset($metrics['business_calendar_id'])
            ? (int) $metrics['business_calendar_id']
            : 0;

        if ($calendarId <= 0) {
            return null;
        }

        return $this->businessTime->getCalendar($calendarId);
    }

    /**
     * Legacy fallback when no brand-scoped policy can be loaded.
     *
     * @param array $metrics
     * @return int
     */
    protected function warningMinutesFor(array $metrics)
    {
        return isset($metrics['warning_minutes']) && $metrics['warning_minutes'] !== null
            ? max(0, (int) $metrics['warning_minutes'])
            : 30;
    }

    /**
     * Policy-level default warning (settings), used only as cs_sla_metrics
     * snapshot — not as the evaluation threshold for every metric.
     *
     * @param array $policy
     * @return int
     */
    protected function policyDefaultWarningMinutes(array $policy)
    {
        if (isset($policy['settings']['warning_minutes'])) {
            return max(0, (int) $policy['settings']['warning_minutes']);
        }

        return 30;
    }

    /**
     * Brand-scoped policy for metrics.sla_policy_id, or null.
     *
     * Rejects policies that belong to another brand so evaluation never
     * applies foreign warning thresholds.
     *
     * @param array $metrics
     * @return array|null
     */
    protected function policyForMetrics(array $metrics)
    {
        $policyId = isset($metrics['sla_policy_id'])
            ? (int) $metrics['sla_policy_id']
            : 0;

        if ($policyId <= 0) {
            return null;
        }

        $policy = $this->policyService->getPolicy($policyId);

        if (!is_array($policy) || empty($policy)) {
            return null;
        }

        $currentBrandId = 0;
        try {
            $currentBrandId = (int) BrandContext::current()->getBrandId();
        } catch (\Throwable $e) {
            $currentBrandId = 0;
        }

        $policyBrandId = isset($policy['support_brand_id']) && $policy['support_brand_id'] !== null
            ? (int) $policy['support_brand_id']
            : 0;

        /*
         * Allow current-brand policies and legacy NULL-brand (global) policies.
         * Never use a policy owned by a different positive brand id.
         */
        if (
            $policyBrandId > 0
            && $currentBrandId > 0
            && $policyBrandId !== $currentBrandId
        ) {
            return null;
        }

        return $policy;
    }

    /**
     * Warning threshold for the metric under evaluation.
     *
     * Prefer per-metric / policy-default via SlaPolicyService::warningMinutes().
     * Fall back to metrics.warning_minutes / 30 when the policy cannot be loaded.
     *
     * @param array $metrics
     * @param array|null $policy
     * @param string $metric
     * @return int
     */
    protected function warningMinutesForMetric(array $metrics, $policy, $metric)
    {
        if (is_array($policy) && !empty($policy)) {
            return $this->policyService->warningMinutes($policy, $metric);
        }

        return $this->warningMinutesFor($metrics);
    }

    protected function metricLabel($metric)
    {
        switch ($metric) {
            case SlaPolicyModel::METRIC_FIRST_RESPONSE:
                return 'First response';
            case SlaPolicyModel::METRIC_NEXT_RESPONSE:
                return 'Next response';
            case SlaPolicyModel::METRIC_RESOLUTION:
                return 'Resolution';
            default:
                return 'SLA';
        }
    }

    public function stateLabel($state)
    {
        switch ($state) {
            case SlaMetricsModel::STATE_ON_TRACK:
                return 'On Track';
            case SlaMetricsModel::STATE_AT_RISK:
                return 'At Risk';
            case SlaMetricsModel::STATE_BREACHED:
                return 'Breached';
            case SlaMetricsModel::STATE_PAUSED:
                return 'Paused';
            case SlaMetricsModel::STATE_COMPLETED:
                return 'Completed';
            default:
                return (string) $state;
        }
    }

    protected function metricStateLabel($state)
    {
        switch ($state) {
            case SlaMetricsModel::METRIC_PENDING:
                return 'Pending';
            case SlaMetricsModel::METRIC_IDLE:
                return 'Not started';
            case SlaMetricsModel::METRIC_RUNNING:
                return 'Running';
            case SlaMetricsModel::METRIC_AT_RISK:
                return 'At Risk';
            case SlaMetricsModel::METRIC_BREACHED:
                return 'Breached';
            case SlaMetricsModel::METRIC_MET:
                return 'Met';
            case SlaMetricsModel::METRIC_BREACHED_MET:
                return 'Completed late';
            default:
                return (string) $state;
        }
    }

    /**
     * Reuse the existing SLA history + ticket activity tables.
     */
    protected function recordEvent(
        array $ticket,
        array $metrics,
        $eventType,
        $description,
        array $metadata = array(),
        $eventAt = null
    ) {
        $eventAt = $eventAt ?: date('Y-m-d H:i:s');
        $ticketId = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;

        if ($ticketId <= 0) {
            return;
        }

        try {
            $this->slaModel->insertSlaEvent(
                $ticketId,
                isset($metrics['ticket_sla_id']) && $metrics['ticket_sla_id'] !== null
                    ? (int) $metrics['ticket_sla_id']
                    : null,
                $eventType,
                array_merge(
                    array('build' => 13, 'sla_state' => isset($metrics['sla_state'])
                        ? $metrics['sla_state']
                        : null),
                    $metadata
                ),
                $eventAt
            );

            $this->slaModel->insertTicketActivity(
                $ticketId,
                'ticket.sla_' . strtolower($eventType),
                $description,
                array_merge(array('sla_event_type' => $eventType), $metadata),
                $eventAt
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support advanced SLA audit error [' . $eventType . ']: '
                . $e->getMessage()
            );
        }
    }
}
