<?php

namespace App\Services\CustomerSupport;


/**
 * Customer Support Assignment Service
 *
 * Handles ticket assignment, reassignment,
 * automatic assignment and eligibility checks.
 *
 * Uses the central Customer Support workspace, persisted ticket assignment,
 * persisted assignment audit history and durable round-robin state.
 */
class AssignmentService
{

    /**
     * @var \App\Services\CustomerSupport\TicketService
     */
    protected $ticketService;


    /**
     * @var \App\Services\CustomerSupport\TeamService
     */
    protected $teamService;


    /**
     * AssignmentService constructor.
     */
    public function __construct()
    {

        $this->ticketService =
            new \App\Services\CustomerSupport\TicketService();


        $this->teamService =
            new \App\Services\CustomerSupport\TeamService();

    }


    /**
     * Return supported assignment rules.
     *
     * @return array
     */
    public function getAssignmentRules()
    {

        return array(

            'least_open' =>
                'Least Open Tickets',

            'round_robin' =>
                'Round Robin',

            'expertise' =>
                'Expertise Based'

        );

    }


    /**
     * Manually assign a ticket.
     *
     * @param string $ticketId
     * @param string $teamId
     * @param string $memberId
     * @return array
     */
    public function manualAssignTicket(
        $ticketId,
        $teamId,
        $memberId
    ) {
        return $this->manualAssignTicketInternal(
            $ticketId,
            $teamId,
            $memberId,
            false
        );
    }

    /**
     * Trusted automation manual/agent assignment.
     * Preserves all eligibility rules; brand-bounded ticket load.
     *
     * @param string $ticketId
     * @param string|int $teamId
     * @param string|int $memberId
     * @return array
     */
    public function manualAssignTicketForAutomation(
        $ticketId,
        $teamId,
        $memberId
    ) {
        return $this->manualAssignTicketInternal(
            $ticketId,
            $teamId,
            $memberId,
            true
        );
    }

    /**
     * @param string $ticketId
     * @param string|int $teamId
     * @param string|int $memberId
     * @param bool $forAutomation
     * @return array
     */
    protected function manualAssignTicketInternal(
        $ticketId,
        $teamId,
        $memberId,
        $forAutomation,
        array $options = array()
    ) {
        $ticket = $forAutomation
            ? $this->ticketService->getTicketByIdForSystem($ticketId)
            : $this->ticketService->getTicketById($ticketId);

        if (empty($ticket)) {
            return array(
                'success' => false,
                'message' => 'Ticket not found.'
            );
        }

        $team = $this->teamService->getTeamById(
            $teamId
        );

        if (empty($team)) {
            return array(
                'success' => false,
                'message' => 'Support team not found.'
            );
        }

        if (
            isset($team['status']) &&
            strcasecmp((string) $team['status'], 'Active') !== 0
        ) {
            return array(
                'success' => false,
                'message' => 'This support team is inactive.'
            );
        }

        $members = $this->teamService->getTeamMembers(
            $teamId
        );

        if (!is_array($members) || empty($members)) {
            return array(
                'success' => false,
                'message' => 'This support team has no active members.'
            );
        }

        $selectedMember = null;

        foreach ($members as $member) {
            if (
                isset($member['id']) &&
                (string) $member['id'] === (string) $memberId
            ) {
                $selectedMember = $member;
                break;
            }
        }

        if (empty($selectedMember)) {
            return array(
                'success' => false,
                'message' =>
                    'Selected support agent does not belong to this team.'
            );
        }

        $requiredRole = isset($options['required_role'])
            ? trim((string) $options['required_role'])
            : '';
        if ($requiredRole !== '' && !$this->memberHasSupportFunction($selectedMember, $requiredRole)) {
            return array(
                'success' => false,
                'message' =>
                    'Selected support agent is not at the required next support level.'
            );
        }

        $ticketBranchId = isset($ticket['branch_id']) ? $ticket['branch_id'] : null;
        $teamService = new TeamService();
        $productMatch = $teamService->validateTeamProductMatch(
            $team,
            isset($ticket['product_id']) ? $ticket['product_id'] : null
        );
        if (empty($productMatch['ok'])) {
            return array(
                'success' => false,
                'message' => $productMatch['message']
            );
        }

        $teamMatch = $teamService->validateTeamBranchCoverage($team, $ticketBranchId);
        if (empty($teamMatch['ok'])) {
            return array(
                'success' => false,
                'message' => $teamMatch['message']
            );
        }

        $eligibility = $this->validateMemberEligibility(
            $selectedMember,
            false,
            $ticketBranchId
        );

        if (empty($eligibility['eligible'])) {
            return array(
                'success' => false,
                'message' => $eligibility['message']
            );
        }

        $assignmentType = isset($options['assignment_type'])
            && trim((string) $options['assignment_type']) !== ''
            ? (string) $options['assignment_type']
            : 'Manual';
        $assignmentRule = isset($options['assignment_rule'])
            && trim((string) $options['assignment_rule']) !== ''
            ? (string) $options['assignment_rule']
            : 'manual';

        $success = $forAutomation
            ? $this->ticketService->assignTicketForSystem(
                $ticketId,
                $selectedMember['id'],
                $selectedMember['name'],
                $team['name'],
                $assignmentType,
                $assignmentRule
            )
            : $this->ticketService->assignTicket(
                $ticketId,
                $selectedMember['id'],
                $selectedMember['name'],
                $team['name'],
                $assignmentType,
                $assignmentRule
            );

        if (!$success) {
            return array(
                'success' => false,
                'message' => 'Ticket could not be assigned.'
            );
        }

        return array(
            'success' => true,
            'message' => 'Ticket assigned successfully.',
            'ticket_id' => $ticketId,
            'team_id' => $teamId,
            'team' => $team['name'],
            'member_id' => $selectedMember['id'],
            'agent' => $selectedMember['name'],
            'person_id' => isset($selectedMember['person_id'])
                ? (int) $selectedMember['person_id']
                : 0,
            'assignment_type' => $assignmentType,
            'assignment_rule' => $assignmentRule
        );
    }


    /**
     * Reassign an existing ticket.
     *
     * This uses the same validation as manual
     * assignment but records the operation as
     * a reassignment when a different agent exists.
     *
     * @param string $ticketId
     * @param string $teamId
     * @param string $memberId
     * @return array
     */
    public function reassignTicket(
        $ticketId,
        $teamId,
        $memberId
    ) {

        $ticket =
            $this->ticketService->getTicketById(
                $ticketId
            );


        if (empty($ticket)) {

            return array(

                'success' => false,

                'message' =>
                    'Ticket not found.'

            );

        }


        /*
         * If the selected member is already the
         * current agent and the team is unchanged,
         * don't create a duplicate assignment.
         */
        $currentAssignment =
            $this->ticketService->getTicketAssignment(
                $ticketId
            );


        if (
            !empty($currentAssignment) &&
            isset($currentAssignment['agent_id']) &&
            (string) $currentAssignment['agent_id'] ===
            (string) $memberId &&
            isset($currentAssignment['team'])
        ) {

            $team =
                $this->teamService->getTeamById(
                    $teamId
                );


            if (
                !empty($team) &&
                $currentAssignment['team'] ===
                $team['name']
            ) {

                return array(

                    'success' => false,

                    'message' =>
                        'Ticket is already assigned to this agent.'

                );

            }

        }


        return $this->manualAssignTicket(

            $ticketId,

            $teamId,

            $memberId

        );

    }


    /**
     * Automatically assign a ticket.
     *
     * @param string $ticketId
     * @param string $teamId
     * @param string $assignmentRule
     * @return array
     */
    public function autoAssignTicket(
        $ticketId,
        $teamId,
        $assignmentRule = 'least_open'
    ) {
        return $this->autoAssignTicketInternal(
            $ticketId,
            $teamId,
            $assignmentRule,
            false
        );
    }

    /**
     * Trusted automation auto-assign.
     * Same routing rules as interactive autoAssignTicket();
     * brand-bounded ticket load without portal/employee RBAC scope.
     *
     * @param string $ticketId
     * @param string|int $teamId
     * @param string $assignmentRule
     * @return array
     */
    public function autoAssignTicketForAutomation(
        $ticketId,
        $teamId,
        $assignmentRule = 'least_open'
    ) {
        return $this->autoAssignTicketInternal(
            $ticketId,
            $teamId,
            $assignmentRule,
            true
        );
    }

    /**
     * Constrained L1/L2 escalation assignment (manual).
     * Reuses ordinary eligibility; persists Escalation metadata.
     *
     * @param string $ticketId
     * @param string|int $teamId
     * @param string|int $memberId
     * @param string $requiredRole
     * @return array
     */
    public function escalateManualAssignTicket(
        $ticketId,
        $teamId,
        $memberId,
        $requiredRole
    ) {
        return $this->manualAssignTicketInternal(
            $ticketId,
            $teamId,
            $memberId,
            false,
            array(
                'required_role' => $requiredRole,
                'assignment_type' => 'Escalation',
                'assignment_rule' => 'escalation_manual'
            )
        );
    }

    /**
     * Constrained L1/L2 escalation assignment (auto / expertise).
     *
     * @param string $ticketId
     * @param string|int $teamId
     * @param string $requiredRole
     * @param string $selectRule
     * @return array
     */
    public function escalateAutoAssignTicket(
        $ticketId,
        $teamId,
        $requiredRole,
        $selectRule = 'expertise'
    ) {
        return $this->autoAssignTicketInternal(
            $ticketId,
            $teamId,
            $selectRule,
            false,
            array(
                'required_role' => $requiredRole,
                'assignment_type' => 'Escalation',
                'assignment_rule' => 'escalation_expertise'
            )
        );
    }

    /**
     * Keep members whose team function matches the required support level.
     *
     * @param array $members
     * @param string $functionName
     * @return array
     */
    public function filterMembersBySupportFunction($members, $functionName)
    {
        $filtered = array();
        if (!is_array($members)) {
            return $filtered;
        }

        foreach ($members as $member) {
            if ($this->memberHasSupportFunction($member, $functionName)) {
                $filtered[] = $member;
            }
        }

        return $filtered;
    }

    /**
     * @param array $member
     * @param string $functionName
     * @return bool
     */
    public function memberHasSupportFunction(array $member, $functionName)
    {
        $want = $this->normalizeSupportFunction($functionName);
        if ($want === '') {
            return false;
        }

        $roleName = isset($member['role'])
            ? $this->normalizeSupportFunction($member['role'])
            : '';
        $roleKey = isset($member['role_key'])
            ? $this->normalizeSupportFunction($member['role_key'])
            : '';

        return $roleName === $want || $roleKey === $want
            || $roleKey === str_replace(' ', '_', $want);
    }

    /**
     * @param string $value
     * @return string
     */
    public function normalizeSupportFunction($value)
    {
        $value = strtolower(trim((string) $value));
        $value = str_replace(array('-', '.'), array(' ', ' '), $value);
        $value = preg_replace('/\s+/', ' ', $value);
        $value = str_replace('_', ' ', $value);

        if ($value === 'support agent' || $value === 'agent') {
            return 'support agent';
        }
        if ($value === 'support specialist' || $value === 'specialist') {
            return 'support specialist';
        }
        if ($value === 'product expert' || $value === 'expert') {
            return 'product expert';
        }

        return $value;
    }

    /**
     * @param string $ticketId
     * @param string|int $teamId
     * @param string $assignmentRule
     * @param bool $forAutomation
     * @return array
     */
    protected function autoAssignTicketInternal(
        $ticketId,
        $teamId,
        $assignmentRule,
        $forAutomation,
        array $options = array()
    ) {
        $ticket = $forAutomation
            ? $this->ticketService->getTicketByIdForSystem($ticketId)
            : $this->ticketService->getTicketById($ticketId);

        if (empty($ticket)) {
            return array(
                'success' => false,
                'message' => 'Ticket not found.'
            );
        }

        $team = $this->teamService->getTeamById(
            $teamId
        );

        if (empty($team)) {
            return array(
                'success' => false,
                'message' => 'Support team not found.'
            );
        }

        if (
            isset($team['status']) &&
            strcasecmp((string) $team['status'], 'Active') !== 0
        ) {
            return array(
                'success' => false,
                'message' => 'This support team is inactive.'
            );
        }

        if (empty($team['assignment_enabled'])) {
            return array(
                'success' => false,
                'code' => 'ASSIGNMENT_DISABLED',
                'message' =>
                    'Automatic assignment is disabled for this support team.'
            );
        }

        $ticketBranchId = isset($ticket['branch_id']) ? $ticket['branch_id'] : null;
        $teamService = new TeamService();
        $productMatch = $teamService->validateTeamProductMatch(
            $team,
            isset($ticket['product_id']) ? $ticket['product_id'] : null
        );
        if (empty($productMatch['ok'])) {
            return array(
                'success' => false,
                'message' => $productMatch['message']
            );
        }
        $teamMatch = $teamService->validateTeamBranchCoverage($team, $ticketBranchId);
        if (empty($teamMatch['ok'])) {
            return array(
                'success' => false,
                'message' => $teamMatch['message']
            );
        }

        $rules = $this->getAssignmentRules();

        if (!isset($rules[$assignmentRule])) {
            return array(
                'success' => false,
                'message' => 'Invalid assignment rule.'
            );
        }

        $members = $this->teamService->getTeamMembers(
            $teamId
        );

        $requiredRole = isset($options['required_role'])
            ? trim((string) $options['required_role'])
            : '';
        if ($requiredRole !== '') {
            $members = $this->filterMembersBySupportFunction(
                $members,
                $requiredRole
            );
        }

        $eligibleMembers = $this->getEligibleMembers(
            $members,
            true,
            $ticketBranchId
        );

        if (empty($eligibleMembers)) {
            return array(
                'success' => false,
                'code' => 'NO_ELIGIBLE_AGENT',
                'message' => $requiredRole !== ''
                    ? 'No available and eligible '
                        . $requiredRole
                        . ' can receive this ticket.'
                    : 'No available and eligible support agents can receive this ticket.'
            );
        }

        $selectedMember = null;

        switch ($assignmentRule) {
            case 'round_robin':
                $selectedMember = $this->selectRoundRobinMember(
                    $teamId,
                    $eligibleMembers
                );
                break;

            case 'expertise':
                $selectedMember = $this->selectExpertiseMember(
                    $ticket,
                    $eligibleMembers
                );
                break;

            case 'least_open':
            default:
                $selectedMember = $this->selectLeastOpenMember(
                    $eligibleMembers
                );
                break;
        }

        if (empty($selectedMember)) {
            return array(
                'success' => false,
                'message' =>
                    'Automatic assignment could not select an agent.'
            );
        }

        $persistType = isset($options['assignment_type'])
            && trim((string) $options['assignment_type']) !== ''
            ? (string) $options['assignment_type']
            : 'Automatic';
        $persistRule = isset($options['assignment_rule'])
            && trim((string) $options['assignment_rule']) !== ''
            ? (string) $options['assignment_rule']
            : $assignmentRule;

        $success = $forAutomation
            ? $this->ticketService->assignTicketForSystem(
                $ticketId,
                $selectedMember['id'],
                $selectedMember['name'],
                $team['name'],
                $persistType,
                $persistRule
            )
            : $this->ticketService->assignTicket(
                $ticketId,
                $selectedMember['id'],
                $selectedMember['name'],
                $team['name'],
                $persistType,
                $persistRule
            );

        if (!$success) {
            return array(
                'success' => false,
                'message' =>
                    'Ticket could not be automatically assigned.'
            );
        }

        if ($assignmentRule === 'round_robin') {
            $this->saveRoundRobinPointer(
                $teamId,
                $selectedMember['id']
            );
        }

        return array(
            'success' => true,
            'message' =>
                'Ticket automatically assigned successfully.',
            'ticket_id' => $ticketId,
            'team_id' => $teamId,
            'team' => $team['name'],
            'member_id' => $selectedMember['id'],
            'agent' => $selectedMember['name'],
            'person_id' => isset($selectedMember['person_id'])
                ? (int) $selectedMember['person_id']
                : 0,
            'assignment_type' => $persistType,
            'assignment_rule' => $persistRule
        );
    }


    /**
     * Validate a member for assignment.
     *
     * Build 10E adds presence and hard capacity checks while preserving
     * the Build 10D rule that Busy agents may be assigned manually.
     *
     * Branch eligibility is an additional condition when $ticketBranchId
     * is a positive factor branch id. Null/0 preserves brand-wide behavior.
     *
     * @param array $member
     * @param bool $automatic
     * @param mixed $ticketBranchId
     * @return array
     */
    public function validateMemberEligibility(
        $member,
        $automatic = false,
        $ticketBranchId = null
    ) {
        if (!is_array($member) || empty($member)) {
            return array(
                'eligible' => false,
                'message' => 'Invalid support agent.'
            );
        }

        if (
            isset($member['person_status']) &&
            strcasecmp((string) $member['person_status'], 'Active') !== 0
        ) {
            return array(
                'eligible' => false,
                'message' =>
                    'This E-Factor employee is not active in Customer Support.'
            );
        }

        if (
            isset($member['eligible_for_assignment']) &&
            !$member['eligible_for_assignment']
        ) {
            return array(
                'eligible' => false,
                'message' =>
                    'This support agent is not eligible for assignment.'
            );
        }

        $presence = isset($member['presence_status'])
            ? strtolower(trim((string) $member['presence_status']))
            : (isset($member['status'])
                ? strtolower(trim((string) $member['status']))
                : '');

        if (in_array($presence, array('offline', 'inactive', 'away'), true)) {
            return array(
                'eligible' => false,
                'message' => $presence === 'away'
                    ? 'This support agent is currently away.'
                    : 'This support agent is currently offline.'
            );
        }

        if ($automatic && $presence !== 'available') {
            return array(
                'eligible' => false,
                'message' =>
                    'Automatic assignment only uses available support agents.'
            );
        }

        $maxActive = isset($member['max_active_tickets'])
            ? (int) $member['max_active_tickets']
            : 10;
        $openTickets = isset($member['open_tickets'])
            ? (int) $member['open_tickets']
            : 0;

        if ($maxActive > 0 && $openTickets >= $maxActive) {
            return array(
                'eligible' => false,
                'message' =>
                    'This support agent has reached the active ticket capacity ('
                    . $openTickets . '/' . $maxActive . ').'
            );
        }

        $personId = 0;
        if (isset($member['person_id']) && (int) $member['person_id'] > 0) {
            $personId = (int) $member['person_id'];
        } elseif (isset($member['id']) && (int) $member['id'] > 0) {
            $personId = (int) $member['id'];
        }

        $brandId = 0;
        try {
            $brandId = (int) BrandContext::current()->getBrandId();
        } catch (\Throwable $e) {
            $brandId = 0;
        }

        $branchCheck = (new BranchValidationService())->validatePersonBranchEligibility(
            $personId,
            $brandId,
            $ticketBranchId
        );
        if (empty($branchCheck['eligible'])) {
            return array(
                'eligible' => false,
                'message' => $branchCheck['message']
            );
        }

        return array(
            'eligible' => true,
            'message' => 'Support agent is eligible.'
        );
    }


    /**
     * Return only eligible members (public for constrained workflows).
     *
     * @param array $members
     * @param bool $automatic
     * @param mixed $ticketBranchId
     * @return array
     */
    public function listEligibleMembers(
        $members,
        $automatic = true,
        $ticketBranchId = null
    ) {
        return $this->getEligibleMembers(
            $members,
            $automatic,
            $ticketBranchId
        );
    }


    /**
     * Return only eligible members.
     *
     * @param array $members
     * @param bool $automatic
     * @param mixed $ticketBranchId
     * @return array
     */
    protected function getEligibleMembers(
        $members,
        $automatic = true,
        $ticketBranchId = null
    ) {
        $eligible = array();

        if (!is_array($members)) {
            return $eligible;
        }

        foreach ($members as $member) {
            $result = $this->validateMemberEligibility(
                $member,
                $automatic,
                $ticketBranchId
            );

            if (!empty($result['eligible'])) {
                $eligible[] = $member;
            }
        }

        return $eligible;
    }


    /**
     * Select member with the lowest
     * number of open tickets.
     *
     * @param array $members
     * @return array
     */
    protected function selectLeastOpenMember(
        $members
    ) {
        if (!is_array($members) || empty($members)) {
            return array();
        }

        usort(
            $members,
            function ($a, $b) {
                $aOpen = isset($a['open_tickets'])
                    ? (int) $a['open_tickets']
                    : 0;
                $bOpen = isset($b['open_tickets'])
                    ? (int) $b['open_tickets']
                    : 0;

                if ($aOpen !== $bOpen) {
                    return $aOpen <=> $bOpen;
                }

                $aAssigned = isset($a['assigned_tickets'])
                    ? (int) $a['assigned_tickets']
                    : 0;
                $bAssigned = isset($b['assigned_tickets'])
                    ? (int) $b['assigned_tickets']
                    : 0;

                if ($aAssigned !== $bAssigned) {
                    return $aAssigned <=> $bAssigned;
                }

                return ((int) $a['id']) <=> ((int) $b['id']);
            }
        );

        return isset($members[0])
            ? $members[0]
            : array();
    }


    /**
     * Select member using round robin.
     *
     * @param string $teamId
     * @param array $members
     * @return array
     */
    protected function selectRoundRobinMember(
        $teamId,
        $members
    ) {
        if (!is_array($members) || empty($members)) {
            return array();
        }

        usort(
            $members,
            function ($a, $b) {
                return ((int) $a['id']) <=> ((int) $b['id']);
            }
        );

        $lastMemberId = $this->teamService
            ->getRoundRobinLastMemberId(
                $teamId
            );

        if ($lastMemberId === null) {
            return $members[0];
        }

        foreach ($members as $index => $member) {
            if (
                isset($member['id']) &&
                (int) $member['id'] === (int) $lastMemberId
            ) {
                $nextIndex = $index + 1;

                if ($nextIndex >= count($members)) {
                    $nextIndex = 0;
                }

                return $members[$nextIndex];
            }
        }

        /*
         * The previous member may now be inactive or removed.
         * Restart safely from the first currently eligible member.
         */
        return $members[0];
    }


    /**
     * Select an agent based on ticket product/category/module/issue-type
     * skills. If there is no skill match, preserve Build 10D behavior and
     * fall back to Least Open among otherwise eligible agents.
     */
    protected function selectExpertiseMember(
        $ticket,
        $members
    ) {
        if (!is_array($members) || empty($members)) {
            return array();
        }

        $scored = array();

        foreach ($members as $member) {
            $member['skill_match_score'] =
                $this->scoreMemberSkills($ticket, $member);

            if ($member['skill_match_score'] > 0) {
                $scored[] = $member;
            }
        }

        if (empty($scored)) {
            return $this->selectLeastOpenMember($members);
        }

        usort(
            $scored,
            function ($a, $b) {
                $aScore = isset($a['skill_match_score']) ? (int) $a['skill_match_score'] : 0;
                $bScore = isset($b['skill_match_score']) ? (int) $b['skill_match_score'] : 0;

                if ($aScore !== $bScore) {
                    return $bScore <=> $aScore;
                }

                $aOpen = isset($a['open_tickets']) ? (int) $a['open_tickets'] : 0;
                $bOpen = isset($b['open_tickets']) ? (int) $b['open_tickets'] : 0;

                if ($aOpen !== $bOpen) {
                    return $aOpen <=> $bOpen;
                }

                $aAssigned = isset($a['assigned_tickets']) ? (int) $a['assigned_tickets'] : 0;
                $bAssigned = isset($b['assigned_tickets']) ? (int) $b['assigned_tickets'] : 0;

                if ($aAssigned !== $bAssigned) {
                    return $aAssigned <=> $bAssigned;
                }

                return ((int) $a['id']) <=> ((int) $b['id']);
            }
        );

        return isset($scored[0]) ? $scored[0] : array();
    }


    /**
     * Score one member against the ticket taxonomy.
     */
    protected function scoreMemberSkills($ticket, $member)
    {
        $skills = isset($member['skills']) && is_array($member['skills'])
            ? $member['skills']
            : array();

        if (empty($skills)) {
            return 0;
        }

        $ticketProductId = isset($ticket['product_id']) ? (int) $ticket['product_id'] : 0;
        $ticketProduct = $this->normalizeSkillText(isset($ticket['product']) ? $ticket['product'] : '');
        $ticketProductCode = $this->normalizeSkillText(isset($ticket['product_code']) ? $ticket['product_code'] : '');
        $ticketCategory = $this->normalizeSkillText(isset($ticket['category']) ? $ticket['category'] : '');
        $ticketModule = $this->normalizeSkillText(isset($ticket['subcategory']) ? $ticket['subcategory'] : '');
        $ticketIssueType = $this->normalizeSkillText(isset($ticket['issue_type']) ? $ticket['issue_type'] : '');

        $score = 0;

        foreach ($skills as $skill) {
            $type = isset($skill['type']) ? strtolower(trim((string) $skill['type'])) : '';
            $label = $this->normalizeSkillText(isset($skill['label']) ? $skill['label'] : '');
            $level = isset($skill['level']) ? max(1, min(5, (int) $skill['level'])) : 1;
            $primaryBonus = !empty($skill['primary']) ? 10 : 0;
            $matched = false;
            $weight = 0;

            if ($type === 'product') {
                $skillProductId = !empty($skill['product_id']) ? (int) $skill['product_id'] : 0;
                $matched = ($ticketProductId > 0 && $skillProductId === $ticketProductId)
                    || ($label !== '' && ($label === $ticketProduct || $label === $ticketProductCode));
                $weight = 100;
            } elseif ($type === 'category') {
                $matched = $label !== '' && $ticketCategory !== '' && $label === $ticketCategory;
                $weight = 70;
            } elseif ($type === 'module') {
                $matched = $label !== '' && $ticketModule !== '' && $label === $ticketModule;
                $weight = 60;
            } elseif ($type === 'issue_type') {
                $matched = $label !== '' && $ticketIssueType !== '' && $label === $ticketIssueType;
                $weight = 50;
            }

            if ($matched) {
                $score += ($weight * $level) + $primaryBonus;
            }
        }

        return $score;
    }


    protected function normalizeSkillText($value)
    {
        return strtolower(trim((string) $value));
    }


    /**
     * Save the round-robin pointer.
     *
     * @param string $teamId
     * @param string $memberId
     * @return bool
     */
    protected function saveRoundRobinPointer(
        $teamId,
        $memberId
    ) {
        return $this->teamService
            ->saveRoundRobinLastMemberId(
                $teamId,
                $memberId
            );
    }


    /**
     * Return the current assignment.
     *
     * @param string $ticketId
     * @return array
     */
    public function getTicketAssignment(
        $ticketId
    ) {

        return $this->ticketService
            ->getTicketAssignment(
                $ticketId
            );

    }


    /**
     * Return assignment history.
     *
     * @param string $ticketId
     * @return array
     */
    public function getAssignmentHistory(
        $ticketId
    ) {

        return $this->ticketService
            ->getAssignmentHistory(
                $ticketId
            );

    }


    /**
     * Unassign a ticket.
     *
     * @param string $ticketId
     * @return array
     */
    public function unassignTicket(
        $ticketId
    ) {

        $ticket =
            $this->ticketService->getTicketById(
                $ticketId
            );


        if (empty($ticket)) {

            return array(

                'success' => false,

                'message' =>
                    'Ticket not found.'

            );

        }


        $assignment =
            $this->ticketService->getTicketAssignment(
                $ticketId
            );


        if (empty($assignment)) {

            return array(

                'success' => false,

                'message' =>
                    'Ticket is already unassigned.'

            );

        }


        $success =
            $this->ticketService->unassignTicket(
                $ticketId
            );


        if (!$success) {

            return array(

                'success' => false,

                'message' =>
                    'Ticket could not be unassigned.'

            );

        }


        return array(

            'success' => true,

            'message' =>
                'Ticket unassigned successfully.',

            'ticket_id' =>
                $ticketId

        );

    }


    /**
     * Return eligible members for a team.
     *
     * Useful for future API/AJAX assignment
     * interfaces.
     *
     * @param string $teamId
     * @return array
     */
    public function getEligibleTeamMembers(
        $teamId,
        $ticketBranchId = null
    ) {
        $members = $this->teamService->getTeamMembers(
            $teamId
        );

        return $this->getEligibleMembers(
            $members,
            true,
            $ticketBranchId
        );
    }


    /**
     * Return an automatic assignment preview.
     *
     * This does not modify the ticket.
     *
     * @param string $ticketId
     * @param string $teamId
     * @param string $assignmentRule
     * @return array
     */
    public function previewAutoAssignment(
        $ticketId,
        $teamId,
        $assignmentRule = 'least_open'
    ) {
        $ticket = $this->ticketService->getTicketById(
            $ticketId
        );

        if (empty($ticket)) {
            return array(
                'success' => false,
                'message' => 'Ticket not found.'
            );
        }

        $team = $this->teamService->getTeamById(
            $teamId
        );

        if (empty($team)) {
            return array(
                'success' => false,
                'message' => 'Support team not found.'
            );
        }

        if (
            isset($team['status']) &&
            strcasecmp((string) $team['status'], 'Active') !== 0
        ) {
            return array(
                'success' => false,
                'message' => 'This support team is inactive.'
            );
        }

        if (empty($team['assignment_enabled'])) {
            return array(
                'success' => false,
                'message' =>
                    'Automatic assignment is disabled for this support team.'
            );
        }

        $rules = $this->getAssignmentRules();

        if (!isset($rules[$assignmentRule])) {
            return array(
                'success' => false,
                'message' => 'Invalid assignment rule.'
            );
        }

        $members = $this->getEligibleTeamMembers(
            $teamId
        );

        if (empty($members)) {
            return array(
                'success' => false,
                'message' =>
                    'No available and eligible support agents are available.'
            );
        }

        switch ($assignmentRule) {
            case 'round_robin':
                $selected = $this->selectRoundRobinMember(
                    $teamId,
                    $members
                );
                break;

            case 'expertise':
                $selected = $this->selectExpertiseMember(
                    $ticket,
                    $members
                );
                break;

            case 'least_open':
            default:
                $selected = $this->selectLeastOpenMember(
                    $members
                );
                break;
        }

        if (empty($selected)) {
            return array(
                'success' => false,
                'message' => 'Unable to determine an agent.'
            );
        }

        return array(
            'success' => true,
            'ticket_id' => $ticketId,
            'team_id' => $teamId,
            'team' => $team['name'],
            'agent_id' => $selected['id'],
            'agent' => $selected['name'],
            'role' => isset($selected['role'])
                ? $selected['role']
                : '',
            'open_tickets' => isset($selected['open_tickets'])
                ? (int) $selected['open_tickets']
                : 0,
            'assigned_tickets' => isset($selected['assigned_tickets'])
                ? (int) $selected['assigned_tickets']
                : 0,
            'assignment_rule' => $assignmentRule
        );
    }

}