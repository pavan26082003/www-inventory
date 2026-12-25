<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\TicketModel;

/**
 * Ticket escalation handoff.
 *
 * Supports:
 *   - Plan B flexible team escalation (configured destination team)
 *   - Legacy constrained L1 → L2 → L3 membership-function escalation
 *
 * Does not restart SLA.
 * PHP 7.4.33 compatible.
 */
class SupportEscalationService
{
    const FUNCTION_L1 = 'Support Agent';
    const FUNCTION_L2 = 'Support Specialist';
    const FUNCTION_L3 = 'Product Expert';

    const LEVEL_L1 = 'L1';
    const LEVEL_L2 = 'L2';
    const LEVEL_L3 = 'L3';

    /** @var TicketService */
    protected $ticketService;

    /** @var TeamService */
    protected $teamService;

    /** @var AssignmentService */
    protected $assignmentService;

    /** @var AuthorizationService */
    protected $authorizationService;

    /** @var TicketLifecycleService */
    protected $lifecycleService;

    /** @var TicketModel */
    protected $ticketModel;

    public function __construct()
    {
        $this->ticketService = new TicketService();
        $this->teamService = new TeamService();
        $this->assignmentService = new AssignmentService();
        $this->authorizationService = new AuthorizationService();
        $this->lifecycleService = new TicketLifecycleService();
        $this->ticketModel = new TicketModel();
    }

    /**
     * UI + server context. Button is shown only when can_escalate is true.
     *
     * @param string $ticketNumber
     * @return array
     */
    public function getEscalationContext($ticketNumber)
    {
        $denied = $this->deniedContext();
        $ticketNumber = trim((string) $ticketNumber);

        if ($ticketNumber === '') {
            return $denied;
        }

        if (!$this->authorizationService->can('ticket.escalate')) {
            return $denied;
        }

        if (!$this->authorizationService->canAccessTicket($ticketNumber)) {
            return $denied;
        }

        $resolution = $this->resolveCurrentLevel($ticketNumber);
        if (empty($resolution['ok'])) {
            $denied['message'] = isset($resolution['message'])
                ? $resolution['message']
                : '';
            return $denied;
        }

        $ticket = $this->ticketService->getTicketById($ticketNumber);
        if (empty($ticket)) {
            return $denied;
        }

        $sourceTeam = isset($resolution['team_row']) && is_array($resolution['team_row'])
            ? $resolution['team_row']
            : array();
        $flexibleEnabled = !empty($sourceTeam['escalation_enabled']);
        $method = isset($sourceTeam['escalation_method'])
            ? strtolower(trim((string) $sourceTeam['escalation_method']))
            : 'both';
        if ($method !== 'manual' && $method !== 'automatic') {
            $method = 'both';
        }

        $productId = isset($ticket['product_id']) ? (int) $ticket['product_id'] : 0;
        if ($productId <= 0) {
            return array_merge($denied, array(
                'current_level' => $resolution['level'],
                'current_function' => $resolution['function'],
                'current_team' => $resolution['team'],
                'current_person' => $resolution['person'],
                'expected_person_id' => $resolution['person_id'],
                'expected_team_id' => $resolution['team_id'],
                'message' => 'Set the ticket product before escalation.'
            ));
        }

        if ($flexibleEnabled && ($method === 'manual' || $method === 'both')) {
            $destinations = $this->listFlexibleDestinationTeams($ticket, $resolution);
            $defaultTeamId = isset($sourceTeam['escalate_to_team_id'])
                ? (int) $sourceTeam['escalate_to_team_id']
                : 0;

            if (empty($destinations)) {
                return array(
                    'can_escalate' => false,
                    'escalation_mode' => 'flexible',
                    'current_level' => isset($sourceTeam['team_level_label'])
                        ? (string) $sourceTeam['team_level_label']
                        : $resolution['level'],
                    'current_function' => $resolution['function'],
                    'current_team' => $resolution['team'],
                    'current_person' => $resolution['person'],
                    'current_email' => $resolution['email'],
                    'next_function' => '',
                    'next_level' => '',
                    'default_team_id' => $defaultTeamId,
                    'destination_teams' => array(),
                    'expected_person_id' => $resolution['person_id'],
                    'expected_team_id' => $resolution['team_id'],
                    'mode_default' => 'auto',
                    'routing_method' => 'least_open',
                    'message' => 'No eligible destination team is available for this ticket.'
                );
            }

            return array(
                'can_escalate' => true,
                'escalation_mode' => 'flexible',
                'current_level' => isset($sourceTeam['team_level_label'])
                    ? (string) $sourceTeam['team_level_label']
                    : $resolution['level'],
                'current_function' => $resolution['function'],
                'current_team' => $resolution['team'],
                'current_person' => $resolution['person'],
                'current_email' => $resolution['email'],
                'next_function' => '',
                'next_level' => '',
                'default_team_id' => $defaultTeamId,
                'destination_teams' => $destinations,
                'expected_person_id' => $resolution['person_id'],
                'expected_team_id' => $resolution['team_id'],
                'mode_default' => 'auto',
                'routing_method' => 'least_open',
                'message' => ''
            );
        }

        $nextFunction = $this->nextSupportFunction($resolution['function']);
        if ($nextFunction === null) {
            $denied['current_team'] = $resolution['team'];
            $denied['current_person'] = $resolution['person'];
            $denied['expected_person_id'] = $resolution['person_id'];
            $denied['expected_team_id'] = $resolution['team_id'];
            $denied['message'] = $flexibleEnabled
                ? 'This team is configured for automatic escalation only.'
                : 'There is no further support level to escalate to. Enable Escalation Settings on the team to choose a destination team.';
            return $denied;
        }

        $destinations = $this->listDestinationTeams(
            $ticket,
            $resolution,
            $nextFunction
        );

        if (empty($destinations)) {
            return array(
                'can_escalate' => false,
                'escalation_mode' => 'legacy',
                'current_level' => $resolution['level'],
                'current_function' => $resolution['function'],
                'current_team' => $resolution['team'],
                'current_person' => $resolution['person'],
                'next_function' => $nextFunction,
                'next_level' => $this->levelForFunction($nextFunction),
                'destination_teams' => array(),
                'expected_person_id' => $resolution['person_id'],
                'expected_team_id' => $resolution['team_id'],
                'message' => 'No eligible '
                    . $nextFunction
                    . ' team is available for this product.'
            );
        }

        return array(
            'can_escalate' => true,
            'escalation_mode' => 'legacy',
            'current_level' => $resolution['level'],
            'current_function' => $resolution['function'],
            'current_team' => $resolution['team'],
            'current_person' => $resolution['person'],
            'current_email' => $resolution['email'],
            'next_function' => $nextFunction,
            'next_level' => $this->levelForFunction($nextFunction),
            'default_team_id' => 0,
            'destination_teams' => $destinations,
            'expected_person_id' => $resolution['person_id'],
            'expected_team_id' => $resolution['team_id'],
            'mode_default' => 'auto',
            'routing_method' => 'expertise',
            'message' => ''
        );
    }

    /**
     * Perform a validated interactive escalation.
     *
     * @param string $ticketNumber
     * @param array $input
     * @return array
     */
    public function escalate($ticketNumber, array $input)
    {
        $ticketNumber = trim((string) $ticketNumber);

        if (!$this->authorizationService->can('ticket.escalate')) {
            return $this->fail('Access denied.');
        }

        if (!$this->authorizationService->canAccessTicket($ticketNumber)) {
            return $this->fail('Access denied.');
        }

        try {
            $this->lifecycleService->assertTicketMutable(
                $ticketNumber,
                'escalate this ticket'
            );
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage());
        }

        $resolution = $this->resolveCurrentLevel($ticketNumber);
        if (empty($resolution['ok'])) {
            return $this->fail(
                isset($resolution['message'])
                    ? $resolution['message']
                    : 'This ticket cannot be escalated.'
            );
        }

        $expectedPersonId = isset($input['expected_person_id'])
            ? (int) $input['expected_person_id']
            : 0;
        $expectedTeamId = isset($input['expected_team_id'])
            ? (int) $input['expected_team_id']
            : 0;

        if (
            $expectedPersonId !== (int) $resolution['person_id']
            || $expectedTeamId !== (int) $resolution['team_id']
        ) {
            return $this->fail(
                'This ticket assignment has changed. Refresh the page and try again.'
            );
        }

        $reason = isset($input['reason']) ? trim((string) $input['reason']) : '';
        if ($reason === '') {
            return $this->fail('Escalation reason is required.');
        }

        $ticket = $this->ticketService->getTicketById($ticketNumber);
        if (empty($ticket)) {
            return $this->fail('Ticket not found.');
        }

        $productId = isset($ticket['product_id']) ? (int) $ticket['product_id'] : 0;
        if ($productId <= 0) {
            return $this->fail('Set the ticket product before escalation.');
        }

        $toTeamId = isset($input['team_id']) ? (int) $input['team_id'] : 0;
        if ($toTeamId <= 0) {
            return $this->fail('Please select a destination team.');
        }

        $sourceTeam = isset($resolution['team_row']) && is_array($resolution['team_row'])
            ? $resolution['team_row']
            : array();
        $flexibleEnabled = !empty($sourceTeam['escalation_enabled']);
        $method = isset($sourceTeam['escalation_method'])
            ? strtolower(trim((string) $sourceTeam['escalation_method']))
            : 'both';
        if ($method !== 'manual' && $method !== 'automatic') {
            $method = 'both';
        }

        $assignMode = isset($input['mode'])
            ? strtolower(trim((string) $input['mode']))
            : 'auto';
        if ($assignMode !== 'manual') {
            $assignMode = 'auto';
        }

        $requiredRole = '';
        $selectedTeam = null;
        $escalationMode = 'flexible';

        if ($flexibleEnabled && ($method === 'manual' || $method === 'both')) {
            $allowed = $this->listFlexibleDestinationTeams($ticket, $resolution);
            foreach ($allowed as $teamRow) {
                if ((int) $teamRow['id'] === $toTeamId) {
                    $selectedTeam = $teamRow;
                    break;
                }
            }
            if ($selectedTeam === null) {
                return $this->fail(
                    'The selected team is not a valid escalation destination for this ticket.'
                );
            }
        } else {
            $escalationMode = 'legacy';
            $nextFunction = $this->nextSupportFunction($resolution['function']);
            if ($nextFunction === null) {
                return $this->fail(
                    'There is no further support level to escalate to.'
                );
            }
            $requiredRole = $nextFunction;
            $allowed = $this->listDestinationTeams($ticket, $resolution, $nextFunction);
            foreach ($allowed as $teamRow) {
                if ((int) $teamRow['id'] === $toTeamId) {
                    $selectedTeam = $teamRow;
                    break;
                }
            }
            if ($selectedTeam === null) {
                return $this->fail(
                    'The selected team is not a valid next-level destination for this ticket.'
                );
            }
        }

        $slaBefore = $this->captureSlaSnapshot($ticketNumber);

        $assign = $this->performHandoff(
            $ticketNumber,
            $toTeamId,
            $assignMode,
            isset($input['member_id']) ? $input['member_id'] : '',
            $requiredRole,
            false
        );

        if (empty($assign['success'])) {
            return $this->fail(
                isset($assign['message'])
                    ? $assign['message']
                    : 'Escalation could not be completed.'
            );
        }

        try {
            $this->ticketService->addInternalNote(
                $ticketNumber,
                $reason,
                array()
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support escalation note failed ['
                . $ticketNumber
                . ']: '
                . $e->getMessage()
            );
        }

        $this->recordEscalationAudit(
            $ticketNumber,
            $resolution,
            $selectedTeam,
            $assign,
            $requiredRole !== '' ? $requiredRole : 'team',
            $assignMode,
            $reason,
            'manual',
            $escalationMode
        );

        $this->notifyEscalation($ticketNumber, $selectedTeam, $reason, 'manual');

        $slaAfter = $this->captureSlaSnapshot($ticketNumber);

        $destName = isset($selectedTeam['name']) ? (string) $selectedTeam['name'] : 'destination team';

        return array(
            'success' => true,
            'message' => 'Ticket escalated to ' . $destName . '.',
            'assignment' => $assign,
            'from_level' => $resolution['level'],
            'to_level' => $requiredRole !== ''
                ? $this->levelForFunction($requiredRole)
                : (isset($selectedTeam['team_level']) ? (string) $selectedTeam['team_level'] : ''),
            'sla_unchanged' => $this->slaSnapshotsMatch($slaBefore, $slaAfter)
        );
    }

    /**
     * System / automation escalation using the same handoff rules.
     *
     * @param string $ticketNumber
     * @param int $toTeamId
     * @param string $reason
     * @return array
     */
    public function escalateForAutomation($ticketNumber, $toTeamId, $reason = '')
    {
        $ticketNumber = trim((string) $ticketNumber);
        $toTeamId = (int) $toTeamId;
        $reason = trim((string) $reason);

        if ($ticketNumber === '' || $toTeamId <= 0) {
            return $this->fail('Escalate to Team requires a ticket and destination team.');
        }

        try {
            $this->lifecycleService->assertTicketMutable(
                $ticketNumber,
                'escalate this ticket'
            );
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage());
        }

        $ticket = $this->ticketService->getTicketByIdForSystem($ticketNumber);
        if (empty($ticket)) {
            return $this->fail('Ticket not found.');
        }

        $currentTeamId = isset($ticket['team_id']) ? (int) $ticket['team_id'] : 0;
        if ($currentTeamId <= 0) {
            try {
                $assignment = $this->ticketService->getTicketAssignment($ticketNumber);
                if (!empty($assignment['team_id'])) {
                    $currentTeamId = (int) $assignment['team_id'];
                }
            } catch (\Throwable $e) {
                $currentTeamId = 0;
            }
        }
        if ($currentTeamId <= 0) {
            try {
                $row = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
                if (!empty($row['team_id'])) {
                    $currentTeamId = (int) $row['team_id'];
                }
            } catch (\Throwable $e) {
                $currentTeamId = 0;
            }
        }
        if ($currentTeamId > 0 && $currentTeamId === $toTeamId) {
            return array(
                'success' => true,
                'message' => 'Ticket is already on the destination team.',
                'skipped' => true
            );
        }

        $sourceTeam = $currentTeamId > 0
            ? $this->teamService->getTeamById($currentTeamId)
            : array();

        if (!empty($sourceTeam)) {
            $method = isset($sourceTeam['escalation_method'])
                ? strtolower(trim((string) $sourceTeam['escalation_method']))
                : 'both';
            if ($method === 'manual') {
                return $this->fail(
                    'Source team escalation method is Manual Only; automatic escalation is blocked.'
                );
            }
        }

        $resolution = array(
            'ok' => true,
            'person_id' => isset($ticket['assigned_person_id'])
                ? (int) $ticket['assigned_person_id']
                : 0,
            'person' => '',
            'email' => '',
            'team_id' => $currentTeamId,
            'team' => isset($sourceTeam['name']) ? (string) $sourceTeam['name'] : '',
            'team_row' => $sourceTeam,
            'function' => '',
            'level' => isset($sourceTeam['team_level_label'])
                ? (string) $sourceTeam['team_level_label']
                : '',
            'member' => array(),
            'assignment' => array()
        );

        try {
            $destinationTeam = $this->teamService->getTeamById($toTeamId);
        } catch (\Throwable $e) {
            return $this->fail('Destination team is not accessible in this workspace.');
        }
        if (empty($destinationTeam)) {
            return $this->fail('Destination team was not found.');
        }
        if (
            isset($destinationTeam['status'])
            && strcasecmp((string) $destinationTeam['status'], 'Active') !== 0
        ) {
            return $this->fail('Destination team is inactive.');
        }
        $productMatch = $this->teamService->validateTeamProductMatch(
            $destinationTeam,
            isset($ticket['product_id']) ? $ticket['product_id'] : null
        );
        if (empty($productMatch['ok'])) {
            return $this->fail(
                isset($productMatch['message'])
                    ? $productMatch['message']
                    : 'Destination team is not eligible for the ticket product.'
            );
        }
        $branchMatch = $this->teamService->validateTeamBranchCoverage(
            $destinationTeam,
            isset($ticket['branch_id']) ? $ticket['branch_id'] : null
        );
        if (empty($branchMatch['ok'])) {
            return $this->fail(
                isset($branchMatch['message'])
                    ? $branchMatch['message']
                    : 'Destination team is not eligible for the ticket branch.'
            );
        }
        $selectedTeam = array(
            'id' => (int) $toTeamId,
            'name' => isset($destinationTeam['name']) ? (string) $destinationTeam['name'] : '',
            'team_level' => isset($destinationTeam['team_level'])
                ? (string) $destinationTeam['team_level']
                : ''
        );

        if ($reason === '') {
            $reason = 'Automatic escalation to '
                . (isset($selectedTeam['name']) ? $selectedTeam['name'] : 'destination team')
                . '.';
        }

        $slaBefore = $this->captureSlaSnapshot($ticketNumber);

        $assign = $this->performHandoff(
            $ticketNumber,
            $toTeamId,
            'auto',
            '',
            '',
            true
        );

        if (empty($assign['success'])) {
            return $this->fail(
                isset($assign['message'])
                    ? $assign['message']
                    : 'Automatic escalation could not be completed.'
            );
        }

        try {
            $this->ticketService->addInternalNoteForSystem($ticketNumber, $reason, array());
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support automation escalation note failed ['
                . $ticketNumber
                . ']: '
                . $e->getMessage()
            );
        }

        $this->recordEscalationAudit(
            $ticketNumber,
            $resolution,
            $selectedTeam,
            $assign,
            'team',
            'auto',
            $reason,
            'automatic',
            'flexible'
        );

        $this->notifyEscalation($ticketNumber, $selectedTeam, $reason, 'automatic');

        $slaAfter = $this->captureSlaSnapshot($ticketNumber);

        return array(
            'success' => true,
            'message' => 'Ticket escalated to '
                . (isset($selectedTeam['name']) ? $selectedTeam['name'] : 'destination team')
                . '.',
            'assignment' => $assign,
            'sla_unchanged' => $this->slaSnapshotsMatch($slaBefore, $slaAfter),
            'skipped' => false
        );
    }

    /**
     * @param string $currentFunction
     * @return string|null
     */
    public function nextSupportFunction($currentFunction)
    {
        $normalized = $this->assignmentService->normalizeSupportFunction($currentFunction);

        if ($normalized === 'support agent') {
            return self::FUNCTION_L2;
        }

        if ($normalized === 'support specialist') {
            return self::FUNCTION_L3;
        }

        return null;
    }

    /**
     * @param string $functionName
     * @return string
     */
    public function levelForFunction($functionName)
    {
        $normalized = $this->assignmentService->normalizeSupportFunction($functionName);

        if ($normalized === 'support agent') {
            return self::LEVEL_L1;
        }
        if ($normalized === 'support specialist') {
            return self::LEVEL_L2;
        }
        if ($normalized === 'product expert') {
            return self::LEVEL_L3;
        }

        return '';
    }

    /**
     * Shared assignment / team-queue handoff.
     *
     * @param string $ticketNumber
     * @param int $toTeamId
     * @param string $assignMode auto|manual
     * @param string|int $memberId
     * @param string $requiredRole
     * @param bool $forAutomation
     * @return array
     */
    protected function performHandoff(
        $ticketNumber,
        $toTeamId,
        $assignMode,
        $memberId,
        $requiredRole,
        $forAutomation
    ) {
        $toTeamId = (int) $toTeamId;
        $requiredRole = trim((string) $requiredRole);
        $memberId = trim((string) $memberId);

        if ($assignMode === 'manual') {
            if ($memberId === '') {
                return $this->fail('Please select a destination agent.');
            }
            if ($requiredRole !== '') {
                return $this->assignmentService->escalateManualAssignTicket(
                    $ticketNumber,
                    $toTeamId,
                    $memberId,
                    $requiredRole
                );
            }
            if ($forAutomation) {
                return $this->assignmentService->manualAssignTicketForAutomation(
                    $ticketNumber,
                    $toTeamId,
                    $memberId
                );
            }
            return $this->assignmentService->manualAssignTicket(
                $ticketNumber,
                $toTeamId,
                $memberId
            );
        }

        if ($requiredRole !== '') {
            $assign = $this->assignmentService->escalateAutoAssignTicket(
                $ticketNumber,
                $toTeamId,
                $requiredRole,
                'expertise'
            );
        } elseif ($forAutomation) {
            $assign = $this->assignmentService->autoAssignTicketForAutomation(
                $ticketNumber,
                $toTeamId,
                'least_open'
            );
        } else {
            $assign = $this->assignmentService->autoAssignTicket(
                $ticketNumber,
                $toTeamId,
                'least_open'
            );
        }

        if (!empty($assign['success'])) {
            return $assign;
        }

        $code = isset($assign['code']) ? (string) $assign['code'] : '';
        if ($code === 'NO_ELIGIBLE_AGENT' || $code === 'ASSIGNMENT_DISABLED') {
            $queued = $this->ticketService->queueTicketForTeam($ticketNumber, $toTeamId);
            if ($queued) {
                $team = $this->teamService->getTeamById($toTeamId);
                return array(
                    'success' => true,
                    'message' => 'Ticket queued to destination team without an individual assignee.',
                    'person_id' => 0,
                    'agent' => '',
                    'team' => isset($team['name']) ? (string) $team['name'] : '',
                    'team_id' => $toTeamId,
                    'assignment_rule' => 'team_queue',
                    'queued_without_agent' => true
                );
            }
        }

        return $assign;
    }

    /**
     * @param string $ticketNumber
     * @return array
     */
    protected function resolveCurrentLevel($ticketNumber)
    {
        $context = $this->authorizationService->getCurrentContext();
        $person = isset($context['person']) && is_array($context['person'])
            ? $context['person']
            : null;

        if (!$person || empty($person['id'])) {
            return array(
                'ok' => false,
                'message' => 'Your Customer Support person record was not found.'
            );
        }

        $personId = (int) $person['id'];
        $assignment = $this->ticketService->getTicketAssignment($ticketNumber);

        if (empty($assignment) || empty($assignment['person_id']) || empty($assignment['team_id'])) {
            return array(
                'ok' => false,
                'message' => 'This ticket has no active assignment to escalate.'
            );
        }

        if ((int) $assignment['person_id'] !== $personId) {
            return array(
                'ok' => false,
                'message' => 'Only the currently assigned agent can escalate this ticket.'
            );
        }

        $teamId = (int) $assignment['team_id'];
        $team = $this->teamService->getTeamById($teamId);
        if (empty($team)) {
            return array(
                'ok' => false,
                'message' => 'The current support team was not found.'
            );
        }

        $members = $this->teamService->getTeamMembers($teamId);
        $membership = null;
        foreach ($members as $member) {
            if (isset($member['person_id']) && (int) $member['person_id'] === $personId) {
                $membership = $member;
                break;
            }
        }

        if ($membership === null) {
            return array(
                'ok' => false,
                'message' =>
                    'You are not an active member of the team currently assigned to this ticket.'
            );
        }

        $functionName = isset($membership['role']) && trim((string) $membership['role']) !== ''
            ? (string) $membership['role']
            : self::FUNCTION_L1;

        return array(
            'ok' => true,
            'person_id' => $personId,
            'person' => isset($person['display_name'])
                ? (string) $person['display_name']
                : (isset($membership['name']) ? (string) $membership['name'] : ''),
            'email' => isset($membership['email'])
                ? (string) $membership['email']
                : (isset($person['work_email']) ? (string) $person['work_email'] : ''),
            'team_id' => $teamId,
            'team' => isset($team['name']) ? (string) $team['name'] : '',
            'team_row' => $team,
            'function' => $functionName,
            'level' => $this->levelForFunction($functionName),
            'member' => $membership,
            'assignment' => $assignment
        );
    }

    /**
     * Eligible teams for flexible escalation (no L1/L2/L3 member-role filter).
     *
     * @param array $ticket
     * @param array $resolution
     * @return array
     */
    protected function listFlexibleDestinationTeams(array $ticket, array $resolution)
    {
        $productId = isset($ticket['product_id']) ? (int) $ticket['product_id'] : 0;
        $currentTeamId = isset($resolution['team_id']) ? (int) $resolution['team_id'] : 0;
        $ticketBranchId = isset($ticket['branch_id']) ? $ticket['branch_id'] : null;
        $teams = $this->teamService->getManagedTeams();
        $destinations = array();

        foreach ($teams as $team) {
            $teamId = isset($team['id']) ? (int) $team['id'] : 0;
            if ($teamId <= 0 || $teamId === $currentTeamId) {
                continue;
            }

            if (
                isset($team['status'])
                && strcasecmp((string) $team['status'], 'Active') !== 0
            ) {
                continue;
            }

            $productMatch = $this->teamService->validateTeamProductMatch($team, $productId);
            if (empty($productMatch['ok'])) {
                continue;
            }

            $teamMatch = $this->teamService->validateTeamBranchCoverage($team, $ticketBranchId);
            if (empty($teamMatch['ok'])) {
                continue;
            }

            $members = $this->teamService->getTeamMembers($teamId);
            $manualEligible = $this->assignmentService->listEligibleMembers(
                $members,
                false,
                $ticketBranchId
            );
            $autoEligible = $this->assignmentService->listEligibleMembers(
                $members,
                true,
                $ticketBranchId
            );

            $agentRows = array();
            foreach ($manualEligible as $member) {
                $agentRows[] = array(
                    'id' => (string) $member['id'],
                    'person_id' => isset($member['person_id'])
                        ? (int) $member['person_id']
                        : 0,
                    'name' => isset($member['name']) ? (string) $member['name'] : '',
                    'email' => isset($member['email']) ? (string) $member['email'] : '',
                    'role' => isset($member['role']) ? (string) $member['role'] : ''
                );
            }

            $destinations[] = array(
                'id' => $teamId,
                'name' => isset($team['name']) ? (string) $team['name'] : '',
                'team_level' => isset($team['team_level']) ? (string) $team['team_level'] : '',
                'product_id' => isset($team['product_id']) ? (int) $team['product_id'] : 0,
                'assignment_enabled' => !empty($team['assignment_enabled']),
                'members' => $agentRows,
                'auto_eligible_count' => count($autoEligible),
                'allows_team_queue' => true
            );
        }

        return $destinations;
    }

    /**
     * Legacy L1→L2→L3 destinations filtered by membership function.
     *
     * @param array $ticket
     * @param array $resolution
     * @param string $nextFunction
     * @return array
     */
    protected function listDestinationTeams(array $ticket, array $resolution, $nextFunction)
    {
        $productId = isset($ticket['product_id']) ? (int) $ticket['product_id'] : 0;
        $currentTeamId = isset($resolution['team_id']) ? (int) $resolution['team_id'] : 0;
        $ticketBranchId = isset($ticket['branch_id']) ? $ticket['branch_id'] : null;
        $teams = $this->teamService->getManagedTeams();
        $destinations = array();

        foreach ($teams as $team) {
            $teamId = isset($team['id']) ? (int) $team['id'] : 0;
            if ($teamId <= 0 || $teamId === $currentTeamId) {
                continue;
            }

            if (
                isset($team['status'])
                && strcasecmp((string) $team['status'], 'Active') !== 0
            ) {
                continue;
            }

            $productMatch = $this->teamService->validateTeamProductMatch($team, $productId);
            if (empty($productMatch['ok'])) {
                continue;
            }

            $teamMatch = $this->teamService->validateTeamBranchCoverage($team, $ticketBranchId);
            if (empty($teamMatch['ok'])) {
                continue;
            }

            $members = $this->teamService->getTeamMembers($teamId);
            $functionMembers = $this->assignmentService->filterMembersBySupportFunction(
                $members,
                $nextFunction
            );

            if (empty($functionMembers)) {
                continue;
            }

            $manualEligible = $this->assignmentService->listEligibleMembers(
                $functionMembers,
                false,
                $ticketBranchId
            );
            $autoEligible = $this->assignmentService->listEligibleMembers(
                $functionMembers,
                true,
                $ticketBranchId
            );

            $agentRows = array();
            foreach ($manualEligible as $member) {
                $agentRows[] = array(
                    'id' => (string) $member['id'],
                    'person_id' => isset($member['person_id'])
                        ? (int) $member['person_id']
                        : 0,
                    'name' => isset($member['name']) ? (string) $member['name'] : '',
                    'email' => isset($member['email']) ? (string) $member['email'] : '',
                    'role' => isset($member['role']) ? (string) $member['role'] : $nextFunction
                );
            }

            if (empty($agentRows) && empty($autoEligible)) {
                continue;
            }

            $destinations[] = array(
                'id' => $teamId,
                'name' => isset($team['name']) ? (string) $team['name'] : '',
                'product_id' => isset($team['product_id']) ? (int) $team['product_id'] : 0,
                'assignment_enabled' => !empty($team['assignment_enabled']),
                'members' => $agentRows,
                'auto_eligible_count' => count($autoEligible)
            );
        }

        return $destinations;
    }

    /**
     * @param string $ticketNumber
     * @param array $from
     * @param array $toTeam
     * @param array $assign
     * @param string $nextFunction
     * @param string $mode
     * @param string $reason
     * @param string $origin manual|automatic
     * @param string $escalationMode flexible|legacy
     * @return void
     */
    protected function recordEscalationAudit(
        $ticketNumber,
        array $from,
        array $toTeam,
        array $assign,
        $nextFunction,
        $mode,
        $reason,
        $origin = 'manual',
        $escalationMode = 'legacy'
    ) {
        $actorId = null;
        try {
            $actorId = $this->authorizationService->getCurrentActorId();
        } catch (\Throwable $e) {
            $actorId = null;
        }

        $toLevel = $nextFunction === 'team'
            ? (isset($toTeam['team_level']) ? (string) $toTeam['team_level'] : '')
            : $this->levelForFunction($nextFunction);

        $metadata = array(
            'from_team_id' => isset($from['team_id']) ? (int) $from['team_id'] : 0,
            'from_team_name' => isset($from['team']) ? $from['team'] : '',
            'from_person_id' => isset($from['person_id']) ? (int) $from['person_id'] : 0,
            'from_level' => isset($from['level']) ? $from['level'] : '',
            'to_team_id' => isset($toTeam['id']) ? (int) $toTeam['id'] : 0,
            'to_team_name' => isset($toTeam['name']) ? $toTeam['name'] : '',
            'to_person_id' => isset($assign['person_id']) ? (int) $assign['person_id'] : 0,
            'to_level' => $toLevel,
            'mode' => strtoupper($mode),
            'origin' => strtolower((string) $origin),
            'escalation_mode' => (string) $escalationMode,
            'assignment_rule' => isset($assign['assignment_rule'])
                ? $assign['assignment_rule']
                : '',
            'performed_by_person_id' => isset($from['person_id'])
                ? (int) $from['person_id']
                : 0,
            'created_at' => date('Y-m-d H:i:s'),
            'has_internal_reason' => $reason !== '',
            'reason' => $reason
        );

        $description = (isset($from['team']) ? $from['team'] : '')
            . ' → '
            . (isset($toTeam['name']) ? $toTeam['name'] : '')
            . (
                !empty($assign['agent'])
                    ? (' / ' . $assign['agent'])
                    : (
                        !empty($assign['queued_without_agent'])
                            ? ' / (queued, no agent)'
                            : ''
                    )
            );

        try {
            $this->ticketModel->recordTicketActivity(
                $ticketNumber,
                'ticket.escalated',
                $description,
                $metadata,
                $actorId
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support escalation audit log failed: ' . $e->getMessage()
            );
        }

        $originLabel = strtolower((string) $origin) === 'automatic'
            ? 'Automatic'
            : 'Manual';

        try {
            $this->ticketModel->recordSupportTimelineEvent(
                $ticketNumber,
                'ticket.escalated',
                $originLabel
                . ' escalation to '
                . (isset($toTeam['name']) ? $toTeam['name'] : 'destination team')
                . '. '
                . $description
                . ($reason !== '' ? (' Reason: ' . $reason) : ''),
                $metadata,
                $actorId
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support escalation timeline failed: ' . $e->getMessage()
            );
        }
    }

    /**
     * @param string $ticketNumber
     * @param array $toTeam
     * @param string $reason
     * @param string $origin
     * @return void
     */
    protected function notifyEscalation($ticketNumber, array $toTeam, $reason, $origin)
    {
        try {
            NotificationService::emit(
                'ticket.escalated',
                $ticketNumber,
                array(
                    'to_team_id' => isset($toTeam['id']) ? (int) $toTeam['id'] : 0,
                    'to_team_name' => isset($toTeam['name']) ? (string) $toTeam['name'] : '',
                    'origin' => $origin,
                    'reason' => $reason,
                    'message' => 'Ticket '
                        . $ticketNumber
                        . ' escalated to '
                        . (isset($toTeam['name']) ? $toTeam['name'] : 'another team')
                        . '.'
                )
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support escalation notification failed: ' . $e->getMessage()
            );
        }
    }

    /**
     * @param string $ticketNumber
     * @return array
     */
    protected function captureSlaSnapshot($ticketNumber)
    {
        $row = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
        if (!$row) {
            return array();
        }

        return array(
            'first_response_due_at' => isset($row['first_response_due_at'])
                ? (string) $row['first_response_due_at']
                : '',
            'first_response_at' => isset($row['first_response_at'])
                ? (string) $row['first_response_at']
                : '',
            'resolution_due_at' => isset($row['resolution_due_at'])
                ? (string) $row['resolution_due_at']
                : '',
            'status' => isset($row['status']) ? (string) $row['status'] : ''
        );
    }

    /**
     * @param array $before
     * @param array $after
     * @return bool
     */
    protected function slaSnapshotsMatch(array $before, array $after)
    {
        return $before === $after;
    }

    /**
     * @return array
     */
    protected function deniedContext()
    {
        return array(
            'can_escalate' => false,
            'escalation_mode' => '',
            'current_level' => '',
            'current_function' => '',
            'current_team' => '',
            'current_person' => '',
            'current_email' => '',
            'next_function' => '',
            'next_level' => '',
            'default_team_id' => 0,
            'destination_teams' => array(),
            'expected_person_id' => 0,
            'expected_team_id' => 0,
            'message' => ''
        );
    }

    /**
     * @param string $message
     * @return array
     */
    protected function fail($message)
    {
        return array(
            'success' => false,
            'message' => $message
        );
    }
}
