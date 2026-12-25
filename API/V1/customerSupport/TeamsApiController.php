<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\TeamService;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class TeamsApiController extends CustomerSupportController
{

    public function createTeam()
    {
        try {
            if (!$this->canCustomerSupport('team.manage')) {
                return redirect()->to(site_url('customer-support/teams'))
                    ->with('customer_support_error', 'Access denied.');
            }

            if (!$this->isPostRequest()) {
                return redirect()->to(site_url('customer-support/teams'));
            }

            $this->requireCustomerSupportBrandId();

            $name = $this->postString('name');
            $product = $this->postString('product');
            $description = $this->postString('description');
            $lead = $this->postString('lead');
            $status = $this->postString('status');
            $teamLevel = $this->postString('team_level');
            $productCoverage = $this->postString('product_coverage');
            $branchScope = $this->postString('branch_scope');
            $assignmentEnabled = $this->request->getPost('assignment_enabled') === '1';
            $productIds = $this->request->getPost('product_ids');
            $branchIds = $this->request->getPost('branch_ids');

            if ($name === '') {
                return redirect()
                    ->to(site_url('customer-support/teams'))
                    ->with('customer_support_error', 'Team name is required.');
            }

            if ($status === '') {
                $status = 'Active';
            }
            if ($productCoverage === '') {
                $productCoverage = 'single';
            }
            if ($branchScope === '') {
                $branchScope = 'company';
            }
            if ($productIds === null || $productIds === false) {
                $productIds = array();
            }
            if ($branchIds === null || $branchIds === false) {
                $branchIds = array();
            }

            $teamService = new TeamService();
            $team = $teamService->createTeam(array(
                'name' => $name,
                'product' => $product,
                'product_coverage' => $productCoverage,
                'product_ids' => $productIds,
                'team_level' => $teamLevel !== '' ? $teamLevel : 'general',
                'branch_scope' => $branchScope,
                'branch_ids' => $branchIds,
                'description' => $description,
                'lead' => $lead !== '' ? $lead : null,
                'status' => $status,
                'assignment_enabled' => $assignmentEnabled
            ));

            if (empty($team) || empty($team['id'])) {
                return redirect()
                    ->to(site_url('customer-support/teams'))
                    ->with('customer_support_error', 'Team could not be created.');
            }

            return redirect()
                ->to(site_url('customer-support/teams/' . $team['id']))
                ->with('customer_support_success', 'Team created successfully.');
        } catch (\Throwable $e) {
            $this->logTeamMutationFailure('createTeam', $e);
            $message = $this->safeTeamMutationMessage($e, 'Team could not be created.');
            return redirect()
                ->to(site_url('customer-support/teams'))
                ->with('customer_support_error', $message);
        }
    }

    /**
     * User-facing mutation error: keep validation/auth messages, hide internals.
     *
     * @param \Throwable $e
     * @param string $fallback
     * @return string
     */
    protected function safeTeamMutationMessage($e, $fallback)
    {
        if ($e instanceof \RuntimeException || $e instanceof \InvalidArgumentException) {
            $message = trim((string) $e->getMessage());
            if ($message !== '') {
                return $message;
            }
        }

        return $fallback;
    }

    /**
     * @param string $operation
     * @param \Throwable $e
     * @return void
     */
    protected function logTeamMutationFailure($operation, $e)
    {
        $line = '[' . date('Y-m-d H:i:s') . '] '
            . $operation
            . ' '
            . get_class($e)
            . ': '
            . $e->getMessage()
            . ' at '
            . $e->getFile()
            . ':'
            . $e->getLine()
            . PHP_EOL
            . $e->getTraceAsString()
            . PHP_EOL
            . str_repeat('-', 60)
            . PHP_EOL;
        $path = WRITEPATH . 'logs/cs_teams_errors.log';
        @file_put_contents($path, $line, FILE_APPEND);
        log_message('error', 'Customer Support ' . $operation . ' failed: ' . $e->getMessage());
    }

    public function updateTeam($teamId)
    {
        try {
            if (!$this->canCustomerSupport('team.manage')) {
                return redirect()->to(site_url('customer-support/teams'))
                    ->with('customer_support_error', 'Access denied.');
            }

            if (!$this->isPostRequest()) {
                return redirect()->to(site_url('customer-support/teams/' . $teamId));
            }

            $this->requireCustomerSupportBrandId();

            $teamService = new TeamService();
            $existingTeam = $teamService->getTeamById($teamId);
            if (empty($existingTeam)) {
                return redirect()
                    ->to(site_url('customer-support/teams'))
                    ->with('customer_support_error', 'Team not found.');
            }

            $name = $this->postString('name');
            $product = $this->postString('product');
            $description = $this->postString('description');
            $lead = $this->postString('lead');
            $status = $this->postString('status');
            $teamLevel = $this->postString('team_level');
            $productCoverage = $this->postString('product_coverage');
            $branchScope = $this->postString('branch_scope');
            $assignmentEnabled = $this->request->getPost('assignment_enabled') === '1';
            $escalationEnabled = $this->request->getPost('escalation_enabled') === '1';
            $escalateToTeamId = $this->postString('escalate_to_team_id');
            $escalationMethod = $this->postString('escalation_method');
            $productIds = $this->request->getPost('product_ids');
            $branchIds = $this->request->getPost('branch_ids');

            if ($name === '') {
                return redirect()
                    ->to(site_url('customer-support/teams/' . $teamId))
                    ->with('customer_support_error', 'Team name is required.');
            }

            if ($status === '') {
                $status = isset($existingTeam['status']) ? $existingTeam['status'] : 'Active';
            }
            if ($productCoverage === '') {
                $productCoverage = isset($existingTeam['product_coverage'])
                    ? (string) $existingTeam['product_coverage']
                    : 'single';
            }
            if ($branchScope === '') {
                $branchScope = isset($existingTeam['branch_scope'])
                    ? (string) $existingTeam['branch_scope']
                    : 'company';
            }
            if ($teamLevel === '') {
                $teamLevel = isset($existingTeam['team_level'])
                    ? (string) $existingTeam['team_level']
                    : 'general';
            }
            if ($escalationMethod === '') {
                $escalationMethod = isset($existingTeam['escalation_method'])
                    ? (string) $existingTeam['escalation_method']
                    : 'both';
            }
            if ($productIds === null || $productIds === false) {
                $productIds = array();
            }
            if ($branchIds === null || $branchIds === false) {
                $branchIds = array();
            }

            $updated = $teamService->updateTeam($teamId, array(
                'name' => $name,
                'product' => $product,
                'product_coverage' => $productCoverage,
                'product_ids' => $productIds,
                'team_level' => $teamLevel,
                'branch_scope' => $branchScope,
                'branch_ids' => $branchIds,
                'description' => $description,
                'lead' => $lead !== '' ? $lead : null,
                'status' => $status,
                'assignment_enabled' => $assignmentEnabled,
                'escalation_enabled' => $escalationEnabled,
                'escalate_to_team_id' => $escalateToTeamId !== '' ? $escalateToTeamId : null,
                'escalation_method' => $escalationMethod
            ));

            if (empty($updated)) {
                return redirect()
                    ->to(site_url('customer-support/teams/' . $teamId))
                    ->with('customer_support_error', 'Team could not be updated.');
            }

            return redirect()
                ->to(site_url('customer-support/teams/' . $teamId))
                ->with('customer_support_success', 'Team updated successfully.');
        } catch (\Throwable $e) {
            $this->logTeamMutationFailure('updateTeam', $e);
            return redirect()
                ->to(site_url('customer-support/teams/' . $teamId))
                ->with(
                    'customer_support_error',
                    $this->safeTeamMutationMessage($e, 'Team could not be updated.')
                );
        }
    }

    public function removeTeam($teamId)
    {
        try {
            if (!$this->canCustomerSupport('team.manage')) {
                return redirect()->to(site_url('customer-support/teams'))
                    ->with('customer_support_error', 'Access denied.');
            }

            if (!$this->isPostRequest()) {
                return redirect()->to(
                    site_url('customer-support/teams/' . $teamId)
                );
            }

            $teamService = new TeamService();
            $existingTeam = $teamService->getTeamById($teamId);

            if (empty($existingTeam)) {
                return redirect()
                    ->to(site_url('customer-support/teams'))
                    ->with('customer_support_error', 'Team not found.');
            }

            $actorId = '';
            if (isset($this->login_user) && isset($this->login_user->id)) {
                $actorId = (string) $this->login_user->id;
            }

            $result = $teamService->removeTeam($teamId, $actorId);
            $success = !empty($result['success']);
            $message = isset($result['message']) && trim((string) $result['message']) !== ''
                ? (string) $result['message']
                : ($success
                    ? 'Team removed successfully.'
                    : 'Team could not be removed.');

            if ($success) {
                return redirect()
                    ->to(site_url('customer-support/teams'))
                    ->with('customer_support_success', $message);
            }

            return redirect()
                ->to(site_url('customer-support/teams/' . $teamId))
                ->with('customer_support_error', $message);
        } catch (\Throwable $e) {
            $this->logTeamMutationFailure('removeTeam', $e);
            return redirect()
                ->to(site_url('customer-support/teams'))
                ->with(
                    'customer_support_error',
                    $e->getMessage() !== ''
                        ? $e->getMessage()
                        : 'Team could not be removed.'
                );
        }
    }

    public function addTeamMember($teamId)
    {
        if (!$this->canCustomerSupport('team.member_manage')) {
            return redirect()->to(site_url('customer-support/teams/' . rawurlencode((string) $teamId) . '/members'))
                ->with('customer_support_error', 'Access denied.');
        }


        if (!$this->isPostRequest()) {

            return redirect()->to(
                $this->teamMembersUrl(
                    $teamId
                )
            );
        }

        $teamService =
            new TeamService();

        $team =
            $teamService->getTeamById(
                $teamId
            );

        if (empty($team)) {
            return redirect()
                ->to(site_url('customer-support/teams'))
                ->with('customer_support_error', 'Team not found.');
        }

        $userId =
            $this->postString(
                'user_id'
            );

        $role =
            $this->postString(
                'role'
            );

        $eligible =
            $this->request->getPost(
                'eligible_for_assignment'
            ) === '1';

        $presenceStatus =
            $this->postString(
                'status'
            );

        if ($presenceStatus === '') {
            $presenceStatus = 'Available';
        }

        $maxActiveRaw =
            $this->request->getPost(
                'max_active_tickets'
            );

        $maxActiveTickets =
            ($maxActiveRaw === null || $maxActiveRaw === '')
                ? 10
                : (int) $maxActiveRaw;

        if ($maxActiveTickets < 0 || $maxActiveTickets > 500) {
            return redirect()
                ->to($this->teamMembersUrl($teamId))
                ->with(
                    'customer_support_error',
                    'Capacity must be between 0 and 500 tickets. Use 0 for unlimited.'
                );
        }

        $isPrimaryTeam =
            $this->request->getPost(
                'is_primary_team'
            ) === '1';

        if (
            !in_array(
                $presenceStatus,
                $teamService->getMemberStatuses(),
                true
            )
        ) {
            return redirect()
                ->to($this->teamMembersUrl($teamId))
                ->with(
                    'customer_support_error',
                    'Invalid member presence status.'
                );
        }

        if ($userId === '') {

            return redirect()
                ->to(
                    $this->teamMembersUrl(
                        $teamId
                    )
                )
                ->with(
                    'customer_support_error',
                    'Please select a user to add.'
                );
        }

        if ($role === '') {

            $roles =
                $teamService
                    ->getMemberRoles();

            $role =
                !empty($roles)
                    ? $roles[0]
                    : 'Support Agent';
        }

        $result =
            $teamService->addTeamMember(
                $teamId,
                $userId,
                $role,
                $eligible,
                array(
                    'presence_status' => $presenceStatus,
                    'max_active_tickets' => $maxActiveTickets,
                    'is_primary_team' => $isPrimaryTeam
                )
            );

        if (
            empty(
                $result['success']
            )
        ) {

            return redirect()
                ->to(
                    $this->teamMembersUrl(
                        $teamId
                    )
                )
                ->with(
                    'customer_support_error',
                    isset(
                        $result['message']
                    )
                        ? $result['message']
                        : 'Member could not be added.'
                );
        }

        return redirect()
            ->to(
                $this->teamMembersUrl(
                    $teamId
                )
            )
            ->with(
                'customer_support_success',
                'Team member added successfully.'
            );
    }

    public function updateTeamMember(
        $teamId,
        $memberId
    ) {
        if (!$this->canCustomerSupport('team.member_manage')) {
            return redirect()->to(site_url('customer-support/teams/' . rawurlencode((string) $teamId) . '/members'))
                ->with('customer_support_error', 'Access denied.');
        }


        if (!$this->isPostRequest()) {

            return redirect()->to(
                $this->teamMembersUrl(
                    $teamId
                )
            );
        }

        $teamService =
            new TeamService();

        $team =
            $teamService->getTeamById(
                $teamId
            );

        if (empty($team)) {
            return redirect()
                ->to(site_url('customer-support/teams'))
                ->with('customer_support_error', 'Team not found.');
        }

        $role =
            $this->postString(
                'role'
            );

        $status =
            $this->postString(
                'status'
            );

        $eligible =
            $this->request->getPost(
                'eligible_for_assignment'
            ) === '1';

        $maxActiveTickets =
            (int) $this->request->getPost(
                'max_active_tickets'
            );

        if ($maxActiveTickets < 0 || $maxActiveTickets > 500) {
            return redirect()
                ->to($this->teamMembersUrl($teamId))
                ->with(
                    'customer_support_error',
                    'Capacity must be between 0 and 500 tickets. Use 0 for unlimited.'
                );
        }

        $isPrimaryTeam =
            $this->request->getPost(
                'is_primary_team'
            ) === '1';

        $skillsJson =
            (string) $this->request->getPost(
                'skills_json'
            );

        $skills =
            $this->decodeTeamMemberSkills(
                $skillsJson
            );

        if ($skills === null) {
            return redirect()
                ->to($this->teamMembersUrl($teamId))
                ->with(
                    'customer_support_error',
                    'The skills configuration could not be read. Please edit the member and try again.'
                );
        }

        if (
            $role !== ''
            &&
            !in_array(
                $role,
                $teamService
                    ->getMemberRoles(),
                true
            )
        ) {

            return redirect()
                ->to(
                    $this->teamMembersUrl(
                        $teamId
                    )
                )
                ->with(
                    'customer_support_error',
                    'Invalid member role.'
                );
        }

        if (
            $status !== ''
            &&
            !in_array(
                $status,
                $teamService
                    ->getMemberStatuses(),
                true
            )
        ) {

            return redirect()
                ->to(
                    $this->teamMembersUrl(
                        $teamId
                    )
                )
                ->with(
                    'customer_support_error',
                    'Invalid member status.'
                );
        }

        $payload =
            array(
                'eligible_for_assignment' =>
                    $eligible,

                'max_active_tickets' =>
                    $maxActiveTickets,

                'is_primary_team' =>
                    $isPrimaryTeam,

                'skills' =>
                    $skills
            );

        if ($role !== '') {

            $payload['role'] =
                $role;
        }

        if ($status !== '') {

            $payload['status'] =
                $status;
        }

        $updated =
            $teamService->updateTeamMember(
                $teamId,
                $memberId,
                $payload
            );

        if (empty($updated)) {

            return redirect()
                ->to(
                    $this->teamMembersUrl(
                        $teamId
                    )
                )
                ->with(
                    'customer_support_error',
                    'Team member could not be updated.'
                );
        }

        return redirect()
            ->to(
                $this->teamMembersUrl(
                    $teamId
                )
            )
            ->with(
                'customer_support_success',
                'Team member updated successfully.'
            );
    }

    public function removeTeamMember(
        $teamId,
        $memberId
    ) {
        if (!$this->canCustomerSupport('team.member_manage')) {
            return redirect()->to(site_url('customer-support/teams/' . rawurlencode((string) $teamId) . '/members'))
                ->with('customer_support_error', 'Access denied.');
        }


        if (!$this->isPostRequest()) {

            return redirect()->to(
                $this->teamMembersUrl(
                    $teamId
                )
            );
        }

        $teamService =
            new TeamService();

        $team =
            $teamService->getTeamById(
                $teamId
            );

        if (empty($team)) {
            return redirect()
                ->to(site_url('customer-support/teams'))
                ->with('customer_support_error', 'Team not found.');
        }

        $removed =
            $teamService
                ->removeTeamMember(
                    $teamId,
                    $memberId
                );

        if (!$removed) {

            return redirect()
                ->to(
                    $this->teamMembersUrl(
                        $teamId
                    )
                )
                ->with(
                    'customer_support_error',
                    'Team member could not be removed.'
                );
        }

        return redirect()
            ->to(
                $this->teamMembersUrl(
                    $teamId
                )
            )
            ->with(
                'customer_support_success',
                'Team member removed successfully.'
            );
    }
}
