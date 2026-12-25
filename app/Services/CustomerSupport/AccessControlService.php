<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AuthorizationModel;
use App\Models\CustomerSupport\EfactorEmployeeDirectoryModel;

/**
 * Access Control administration service.
 * PHP 7.4.33 compatible.
 */
class AccessControlService
{
    protected $model;
    protected $authorization;

    public function __construct(AuthorizationService $authorization)
    {
        $this->model = new AuthorizationModel();
        $this->authorization = $authorization;
    }

    
    /**
     * Active Factor-authorized workspace (never a global default desk).
     *
     * @return array
     */
    protected function requireCurrentWorkspace()
    {
        $workspace = BrandContext::current()->getWorkspace();
        $workspaceId = (int) BrandContext::current()->getWorkspaceId();
        if ($workspaceId <= 0 || !is_array($workspace)) {
            throw new \RuntimeException('No Customer Support workspace is currently selected.');
        }
        return $workspace;
    }

    public function getPageData(array $peopleFilters = array(), array $employeeFilters = array())
    {
        $brandId = $this->authorization->getBrandId();

        if ($brandId <= 0) {
            throw new \RuntimeException('No Customer Support workspace is currently selected.');
        }

        $data = $this->model->getAccessControlData($brandId, $peopleFilters);
        $data['authorization'] = $this->authorization->getUiContext();
        $data['employees'] = array();
        $people = isset($data['people']) && is_array($data['people']) ? $data['people'] : array();
        foreach ($people as $person) {
            $data['employees'][] = array(
                'id' => isset($person['id']) ? (int) $person['id'] : 0,
                'display_name' => isset($person['display_name']) ? (string) $person['display_name'] : '',
                'work_email' => isset($person['work_email']) ? (string) $person['work_email'] : '',
                'company_membership' => 'Not verified',
                'factor_user_id' => isset($person['factor_user_id']) ? (string) $person['factor_user_id'] : ''
            );
        }
        $data['employee_filters'] = array('q' => isset($employeeFilters['q']) ? (string) $employeeFilters['q'] : '');
        $data['employee_pagination'] = array('page' => 1, 'per_page' => count($data['employees']), 'total' => count($data['employees']));
        $data['company_directory'] = array(
            'available' => false,
            'missing_capability' => 'The approved employee directory API returns E-Factor users without a company filter. A Factor user id does not prove company membership, so that global list is not shown as this workspace directory.'
        );

        return $data;
    }

    /**
     * Grant Customer Support access to an existing verified Factor employee.
     * Uses Factor HTTP module-access grant. Never writes to factor_db*.
     *
     * @param array $input
     * @return array
     */
    public function grantAccess(array $input)
    {
        return $this->addExistingEmployee($input);
    }

    /**
     * Add a verified existing Factor employee: identity → membership → grant → local activation.
     *
     * @param array $input
     * @return array
     */
    public function addExistingEmployee(array $input)
    {
        $this->requireEmployeePermission(array('employee.grant', 'employee.create', 'role.manage'));

        $brandId = $this->authorization->getBrandId();
        if ($brandId <= 0) {
            throw new \RuntimeException('No Customer Support workspace is currently selected.');
        }

        $workspace = $this->requireCurrentWorkspace();
        $workspaceId = isset($workspace['id']) ? (int) $workspace['id'] : 0;
        $map = isset($workspace['company_map']) && is_array($workspace['company_map'])
            ? $workspace['company_map']
            : null;
        $workspaceModel = new \App\Models\CustomerSupport\SupportWorkspaceModel();
        $brandCode = $workspaceModel->factorBrandCodeFromMap($map);
        $postedBrand = \App\Services\CustomerSupport\OrganizationId::normalizeBrand(
            isset($input['brand_id']) ? $input['brand_id'] : ''
        );
        if ($postedBrand !== '' && $brandCode !== '' && $postedBrand !== $brandCode) {
            throw new \RuntimeException('Enter the brand that is open in this Customer Support workspace before adding an employee.');
        }
        if ($brandCode === '') {
            throw new \RuntimeException(
                'A verified Factor brand code (BR…) is required before granting Customer Support access. Reconcile the company map first.'
            );
        }

        $factorUserId = (int) (isset($input['factor_user_id']) ? $input['factor_user_id'] : 0);
        $email = strtolower(trim((string) (isset($input['email']) ? $input['email'] : '')));
        $roleId = (int) (isset($input['role_id']) ? $input['role_id'] : 0);
        if ($roleId <= 0) {
            throw new \InvalidArgumentException('Select a Customer Support local role before granting module access.');
        }
        // Canonical Factor BH is a string. Do not cast it to int (BH... => 0).
        $rawBranchCode = trim((string) (isset($input['branch_code']) ? $input['branch_code'] : ''));
        $rawBranchId = trim((string) (isset($input['branch_id']) ? $input['branch_id'] : ''));
        $rawBranch = $rawBranchCode !== '' ? $rawBranchCode : $rawBranchId;
        $branchCode = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($rawBranch);
        if ($branchCode === 'all' || strcasecmp($rawBranch, 'all branches') === 0) {
            $branchCode = '';
        }
        if ($rawBranch !== '' && $rawBranch !== '0' && strcasecmp($rawBranch, 'all') !== 0 && strcasecmp($rawBranch, 'all branches') !== 0 && $branchCode === '') {
            throw new \InvalidArgumentException('Select a valid Factor BH branch code; numeric legacy branch ids are no longer supported.');
        }
        if ($rawBranchCode !== '' && $rawBranchId !== '' && $rawBranchId !== '0') {
            $otherBh = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($rawBranchId);
            if ($otherBh !== '' && $otherBh !== 'all' && $otherBh !== $branchCode) {
                throw new \InvalidArgumentException('Conflicting Factor branch IDs were supplied.');
            }
        }
        $accessLevel = strtolower(trim((string) (isset($input['access_level']) ? $input['access_level'] : 'viewer')));
        if (!in_array($accessLevel, array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted'), true)) {
            throw new \InvalidArgumentException('Select a valid Factor module access level.');
        }

        // Check the actor's authorized scope before issuing any remote Factor grant.
        $branchAdmin = new BranchAdministrationService($this->authorization);
        if ($branchCode !== '') {
            $branchAdmin->requireManageBranch($branchCode);
            $branchAdmin->requireFactorBranch($branchCode, $workspaceId);
        } elseif (empty($branchAdmin->actorScope()['company_wide'])) {
            throw new \RuntimeException('Branch administrators may not issue company-wide employee grants.');
        }

        $actorId = (int) $this->authorization->getCurrentActorId();
        if ($actorId <= 0) {
            throw new \RuntimeException('Authenticated Factor identity is required to grant access.');
        }
        if ($factorUserId > 0 && $factorUserId === $actorId) {
            throw new \RuntimeException('An administrator cannot grant Customer Support module access to their own account through this flow.');
        }

        $client = new FactorModuleAuthHttpClient();
        $directory = new EfactorEmployeeDirectoryModel();
        $correlationId = bin2hex(random_bytes(8));
        // Separate audit attempts by Factor scope and requested level; no duplicate Factor row is created.
        $idempotencyKey = 'grant:' . $brandCode . ':' . ($branchCode !== '' ? $branchCode : 'all')
            . ':' . ($factorUserId > 0 ? $factorUserId : $email) . ':' . $accessLevel;

        $directory->recordAccessOperation(array(
            'workspace_id' => $workspaceId,
            'factor_user_id' => $factorUserId > 0 ? $factorUserId : null,
            'actor_factor_user_id' => $actorId,
            'brand_code' => $brandCode,
            'branch_code' => $branchCode !== '' ? $branchCode : 'all',
            'module_key' => \Config\FactorModuleAuthClient::moduleKey(),
            'correlation_id' => $correlationId,
            'operation' => 'grant',
            'idempotency_key' => $idempotencyKey,
            'status' => 'pending_verification',
            'message' => 'Verifying Factor identity for requested level ' . $accessLevel . '.',
            'remote_confirmed' => 0
        ));

        $identity = $client->lookupIdentity($factorUserId, $email);
        if (empty($identity['ok']) || empty($identity['exists'])) {
            $directory->recordAccessOperation(array(
                'workspace_id' => $workspaceId,
                'factor_user_id' => $factorUserId > 0 ? $factorUserId : null,
                'actor_factor_user_id' => $actorId,
                'brand_code' => $brandCode,
                'operation' => 'grant',
                'idempotency_key' => $idempotencyKey,
                'status' => 'failed',
                'message' => isset($identity['message']) ? (string) $identity['message'] : 'Factor identity was not found.',
                'correlation_id' => $correlationId
            ));
            throw new \RuntimeException(
                empty($identity['exists'])
                    ? 'No verified Factor account was found for that employee. Use Invite Employee instead.'
                    : (isset($identity['message']) ? (string) $identity['message'] : 'Factor identity lookup failed.')
            );
        }
        if (empty($identity['verified'])) {
            $directory->recordAccessOperation(array(
                'workspace_id' => $workspaceId,
                'factor_user_id' => isset($identity['user_id']) ? (int) $identity['user_id'] : $factorUserId,
                'actor_factor_user_id' => $actorId,
                'brand_code' => $brandCode,
                'operation' => 'grant',
                'idempotency_key' => $idempotencyKey,
                'status' => 'pending_verification',
                'message' => 'Factor registration verification is incomplete.',
                'correlation_id' => $correlationId
            ));
            throw new \RuntimeException('This Factor account has not completed registration verification. Invite them or wait until verification finishes.');
        }

        $factorUserId = isset($identity['user_id']) ? (int) $identity['user_id'] : $factorUserId;
        $email = isset($identity['email']) && $identity['email'] !== '' ? (string) $identity['email'] : $email;
        if ($factorUserId === $actorId) {
            throw new \RuntimeException('An administrator cannot grant Customer Support module access to their own account through this flow.');
        }

        $membership = $client->checkMembership($factorUserId, $brandCode, $branchCode);
        if (!empty($membership['blocked']) || empty($membership['ok']) || empty($membership['belongs'])) {
            // Sales does not stop here. addToModule creates the branch membership,
            // then writes customer_support on Factor access.module_access.
            $directory->recordAccessOperation(array(
                'workspace_id' => $workspaceId,
                'factor_user_id' => $factorUserId,
                'actor_factor_user_id' => $actorId,
                'brand_code' => $brandCode,
                'branch_code' => $branchCode !== '' ? $branchCode : null,
                'operation' => 'grant',
                'idempotency_key' => $idempotencyKey,
                'status' => 'writing_factor_access',
                'message' => 'Factor membership was not already present. The grant will create it and write customer_support.',
                'correlation_id' => $correlationId
            ));
        }

        // Validate local role before calling the remote grant API; never grant
        // module access first only to discover that the requested local Owner role is invalid.
        if ($roleId > 0) {
            $role = $this->model->getRoleForBrand($roleId, $brandId, true);
            if (!$role) {
                throw new \InvalidArgumentException('Choose an active Customer Support local role.');
            }
            if (strtolower((string) ($role['role_key'] ?? '')) === 'owner') {
                if (!$this->authorization->can('permission.manage')) {
                    throw new \RuntimeException('Only a verified Brand Owner may assign the local Owner role.');
                }
                $ownerCheck = (new ApplicationEntryService())->verifyFactorBrandOwner($factorUserId, $brandCode, 0);
                if (empty($ownerCheck['is_owner'])) {
                    throw new \RuntimeException('Only the current Factor brand owner can receive the local Owner role.');
                }
            }
        }

        // Same allow-access path as Finance: existing Factor onboarding creates the
        // brand/branch membership when needed, then writes the module grant.
        $moduleKey = \Config\FactorModuleAuthClient::moduleKey();
        if ($branchCode === '') {
            throw new \RuntimeException('A Factor branch (BH…) is required before Customer Support access can be saved.');
        }
        $directory->recordAccessOperation(array(
            'workspace_id' => $workspaceId,
            'factor_user_id' => $factorUserId,
            'actor_factor_user_id' => $actorId,
            'brand_code' => $brandCode,
            'branch_code' => $branchCode,
            'module_key' => $moduleKey,
            'operation' => 'grant',
            'idempotency_key' => $idempotencyKey,
            'status' => 'writing_factor_access',
            'message' => 'Writing customer_support module access in Factor for level ' . $accessLevel . '.',
            'correlation_id' => $correlationId,
            'remote_confirmed' => 0
        ));
        $grant = (new \App\Services\Factor\FactorModuleUserOnboardingService())->addToModule(
            $actorId,
            $factorUserId,
            $brandCode,
            $branchCode,
            $moduleKey,
            array(
                'module_admin_local' => true,
                'access_level' => $accessLevel
            )
        );
        if (empty($grant['ok'])) {
            $directory->recordAccessOperation(array(
                'workspace_id' => $workspaceId,
                'factor_user_id' => $factorUserId,
                'actor_factor_user_id' => $actorId,
                'brand_code' => $brandCode,
                'branch_code' => $branchCode,
                'module_key' => $moduleKey,
                'operation' => 'grant',
                'idempotency_key' => $idempotencyKey,
                'status' => 'failed',
                'message' => isset($grant['message']) ? (string) $grant['message'] : 'Factor module write failed.',
                'correlation_id' => $correlationId,
                'remote_confirmed' => 0
            ));
            $this->model->recordAccessAudit($brandId, 'employee.grant_failed', 'person', 0, array(
                'factor_user_id' => $factorUserId,
                'brand_code' => $brandCode,
                'reason_code' => isset($grant['reason_code']) ? (string) $grant['reason_code'] : '',
                'message' => isset($grant['message']) ? (string) $grant['message'] : ''
            ));
            throw new \RuntimeException(
                isset($grant['message']) && $grant['message'] !== ''
                    ? (string) $grant['message']
                    : 'Factor module access could not be saved. Local employee access remains inactive.'
            );
        }

        // Same writer as POST api/v1/factor/module-access/grant. Brand, branch,
        // selected access level, and module key are stored on user_module_access.
        // Called after addToModule so the membership JSON step cannot delete this row.
        $directoryGrant = (new \App\Services\Factor\FactorModuleAccessService())->grantModule(
            $actorId,
            $factorUserId,
            $brandCode,
            $branchCode,
            $moduleKey,
            $accessLevel,
            array(
                'preserve_access_level' => true,
                'require_subscription' => false
            )
        );
        if (empty($directoryGrant['success'])) {
            $directory->recordAccessOperation(array(
                'workspace_id' => $workspaceId,
                'factor_user_id' => $factorUserId,
                'actor_factor_user_id' => $actorId,
                'brand_code' => $brandCode,
                'branch_code' => $branchCode,
                'module_key' => $moduleKey,
                'operation' => 'grant',
                'idempotency_key' => $idempotencyKey,
                'status' => 'failed',
                'message' => isset($directoryGrant['message']) ? (string) $directoryGrant['message'] : 'Factor user module access was not saved.',
                'correlation_id' => $correlationId,
                'remote_confirmed' => 0
            ));
            throw new \RuntimeException(
                isset($directoryGrant['message']) && $directoryGrant['message'] !== ''
                    ? (string) $directoryGrant['message']
                    : 'Factor user module access was not saved. Local employee access remains inactive.'
            );
        }
        $grantIds = isset($directoryGrant['grant_ids']) && is_array($directoryGrant['grant_ids'])
            ? $directoryGrant['grant_ids']
            : array();
        $matchingGrant = array(
            'id' => isset($grantIds[0]) ? (int) $grantIds[0] : 0,
            'access_level' => $accessLevel,
            'access_status' => 'active'
        );

        $directory->recordAccessOperation(array(
            'workspace_id' => $workspaceId,
            'factor_user_id' => $factorUserId,
            'actor_factor_user_id' => $actorId,
            'brand_code' => $brandCode,
            'branch_code' => $branchCode !== '' ? $branchCode : 'all',
            'module_key' => \Config\FactorModuleAuthClient::moduleKey(),
            'operation' => 'grant',
            'idempotency_key' => $idempotencyKey,
            'status' => 'awaiting_local_activation',
            'message' => 'Factor ' . $accessLevel . ' access was written. Activating local employee.',
            'correlation_id' => $correlationId,
            'remote_confirmed' => 1
        ));

        try {
            if ($roleId > 0) {
                $role = $this->model->getRoleForBrand($roleId, $brandId, true);
                if ($role && isset($role['role_key']) && strtolower((string) $role['role_key']) === 'owner') {
                    if (!$this->authorization->can('permission.manage')) {
                        throw new \RuntimeException('Only the verified Brand Owner may assign the Owner role.');
                    }
                    $ownerCheck = (new ApplicationEntryService())->verifyFactorBrandOwner($factorUserId, $brandCode, 0);
                    if (empty($ownerCheck['is_owner'])) {
                        throw new \RuntimeException('The Owner role can only be assigned to the current Factor brand owner.');
                    }
                }
            }

            $person = $this->model->upsertPersonFromEfactorEmployee($brandId, array(
                'factor_user_id' => (string) $factorUserId,
                'display_name' => isset($identity['display_name']) && $identity['display_name'] !== ''
                    ? (string) $identity['display_name']
                    : ('Factor User ' . $factorUserId),
                'work_email' => $email,
                'designation_name' => isset($input['designation_name']) ? (string) $input['designation_name'] : null,
                'department_name' => isset($input['department_name']) ? (string) $input['department_name'] : null
            ), (string) $actorId);

            // Persist the verified BH assignment before a branch-scoped local role.
            // The model only writes Customer Support data; it never grants Factor access.
            if ($branchCode !== '') {
                $branchAccess = new \App\Models\CustomerSupport\PeopleBranchAccessModel();
                if (!$branchAccess->isReady() || !$branchAccess->grantAccess($workspaceId, (int) $person['id'], $branchCode, false)) {
                    throw new \RuntimeException('The verified Factor BH branch assignment could not be saved locally.');
                }
            }

            if ($roleId > 0) {
                $roleResult = $this->assignVerifiedLocalRole((int) $person['id'], $roleId, $branchCode);
                if (!empty($roleResult['needs_change'])) {
                    $this->changeVerifiedLocalRole((int) $person['id'], $roleId, $branchCode);
                }
            }

            $this->model->setPersonDirectoryAccess((int) $person['id'], 1, 'active');

            $directory->recordAccessOperation(array(
                'workspace_id' => $workspaceId,
                'factor_user_id' => $factorUserId,
                'actor_factor_user_id' => $actorId,
                'brand_code' => $brandCode,
                'branch_code' => $branchCode !== '' ? $branchCode : 'all',
                'module_key' => \Config\FactorModuleAuthClient::moduleKey(),
                'operation' => 'grant',
                'idempotency_key' => $idempotencyKey,
                'status' => 'active',
                'message' => 'Employee activated after Factor access was written at level ' . $accessLevel . '.',
                'correlation_id' => $correlationId,
                'remote_confirmed' => 1
            ));
            $this->model->recordAccessAudit($brandId, 'employee.activated', 'person', (int) $person['id'], array(
                'factor_user_id' => $factorUserId,
                'brand_code' => $brandCode,
                'role_id' => $roleId,
                'access_level' => $accessLevel,
                'factor_grant_id' => (int) ($matchingGrant['id'] ?? 0),
                'remote_grant' => 'user_module_access'
            ));

            return array(
                'activated' => true,
                'person' => $person,
                'factor_user_id' => $factorUserId,
                'brand_code' => $brandCode,
                'remote_grant' => 'user_module_access',
                'access_level' => $accessLevel,
                'factor_grant_id' => (int) ($matchingGrant['id'] ?? 0),
                'branch_id' => $branchCode !== '' ? $branchCode : 'All branches',
                'local_status' => 'active',
                'message' => 'Employee activated after Factor access was written at the ' . $accessLevel . ' level.'
            );
        } catch (\Throwable $e) {
            $directory->recordAccessOperation(array(
                'workspace_id' => $workspaceId,
                'factor_user_id' => $factorUserId,
                'actor_factor_user_id' => $actorId,
                'brand_code' => $brandCode,
                'operation' => 'grant',
                'idempotency_key' => $idempotencyKey,
                'status' => 'awaiting_local_activation',
                'message' => 'Factor access was written but local activation failed: ' . $e->getMessage(),
                'correlation_id' => $correlationId,
                'remote_confirmed' => 1
            ));
            $this->model->recordAccessAudit($brandId, 'employee.local_activation_failed', 'person', 0, array(
                'factor_user_id' => $factorUserId,
                'brand_code' => $brandCode,
                'error' => $e->getMessage()
            ));
            throw new \RuntimeException(
                'Factor access was written, but local activation failed. Retry local activation. '
                . $e->getMessage()
            );
        }
    }

    /**
     * Match an ACTIVE Factor grant to the exact requested company/branch scope.
     * The Factor check endpoint alone cannot prove that an existing grant has
     * the newly selected level. This read-only listing does.
     *
     * @param array $grantList
     * @param int $factorUserId
     * @param string $brandCode
     * @param string $branchCode Canonical BH or empty meaning company-wide.
     * @param string $moduleKey
     * @return array|null
     */
    protected function matchingFactorGrant(array $grantList, $factorUserId, $brandCode, $branchCode, $moduleKey)
    {
        $items = isset($grantList['access']) && is_array($grantList['access']) ? $grantList['access'] : array();
        $targetScope = $branchCode === '' ? 'all' : strtoupper(trim((string) $branchCode));
        $match = null;
        foreach ($items as $row) {
            if (!is_array($row)
                || (int) ($row['user_id'] ?? 0) !== (int) $factorUserId
                || strtoupper(trim((string) ($row['brand_id'] ?? ''))) !== $brandCode
                || strtolower(trim((string) ($row['module_key'] ?? ''))) !== strtolower($moduleKey)) {
                continue;
            }
            $rawScope = strtolower(trim((string) ($row['branch_id'] ?? '')));
            $scope = in_array($rawScope, array('', 'all', 'all branches'), true)
                ? 'all' : strtoupper(trim((string) ($row['branch_id'] ?? '')));
            if ($scope !== $targetScope) {
                continue;
            }
            if ($match === null || (
                strtolower((string) ($row['access_status'] ?? '')) === 'active'
                && strtolower((string) ($match['access_status'] ?? '')) !== 'active'
            )) {
                $match = $row;
            }
        }
        return $match;
    }

    /**
     * @param array $keys
     * @return void
     */
    protected function requireEmployeePermission(array $keys)
    {
        foreach ($keys as $key) {
            if ($this->authorization->can($key)) {
                return;
            }
        }
        throw new \RuntimeException('Access denied. Employee Directory permission is required.');
    }

    /**
     * @param array $keys
     * @return bool
     */
    protected function canAnyEmployeePermission(array $keys)
    {
        foreach ($keys as $key) {
            if ($this->authorization->can($key)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Prevent Company Admin self-promotion and non-owner Owner assignment.
     *
     * @param array $person
     * @param string $roleKey
     * @return void
     */
    protected function guardOwnerRoleAssignment(array $person, $roleKey)
    {
        $roleKey = strtolower(trim((string) $roleKey));
        if ($roleKey !== 'owner') {
            return;
        }

        $targetFactorId = isset($person['factor_user_id']) ? trim((string) $person['factor_user_id']) : '';
        $actorFactorId = trim((string) $this->authorization->getCurrentActorId());
        if ($targetFactorId !== '' && $actorFactorId !== '' && $targetFactorId === $actorFactorId) {
            throw new \RuntimeException('Access denied. You cannot assign the Owner role to yourself.');
        }
        if (!$this->authorization->can('permission.manage')) {
            throw new \RuntimeException('Access denied. Only the verified Brand Owner may assign the Owner role.');
        }

        $map = null;
        try {
            $workspace = $this->requireCurrentWorkspace();
            $map = isset($workspace['company_map']) ? $workspace['company_map'] : null;
        } catch (\Throwable $e) {
            $map = null;
        }
        $brandCode = (new \App\Models\CustomerSupport\SupportWorkspaceModel())->factorBrandCodeFromMap($map);
        if ($brandCode !== '' && $targetFactorId !== '' && ctype_digit($targetFactorId)) {
            $ownerCheck = (new ApplicationEntryService())->verifyFactorBrandOwner((int) $targetFactorId, $brandCode, 0);
            if (empty($ownerCheck['is_owner'])) {
                throw new \RuntimeException('The Owner role can only be assigned to the current Factor brand owner.');
            }
        }
    }

    public function bootstrapOwner()
    {
        $this->requireCompanyWideRoleAdmin();
        return $this->authorization->bootstrapCurrentUserAsOwner();
    }

    public function assignRole($personId, $roleId, $branchId = 0)
    {
        return $this->assignVerifiedLocalRole((int) $personId, (int) $roleId, $branchId);
    }

    /**
     * @param int $personId
     * @param int $roleId
     * @return array
     */
    protected function assignRoleUnchecked($personId, $roleId)
    {
        if ((int) $personId <= 0 || (int) $roleId <= 0) {
            throw new \InvalidArgumentException('Select a valid person and role.');
        }

        $brandId = $this->authorization->getBrandId();

        $assignment = $this->model->assignRoleToPerson(
            (int) $personId,
            (int) $roleId,
            $brandId,
            $this->authorization->getCurrentActorId()
        );

        if (
            !is_array($assignment)
            || empty($assignment['id'])
            || empty($assignment['role_name'])
        ) {
            throw new \RuntimeException(
                'The application role could not be confirmed after saving.'
            );
        }

        return $assignment;
    }

    /**
     * Local role only. The person must already have a verified Factor id.
     * This does not grant ERP module access.
     *
     * @param int $personId
     * @param int $roleId
     * @return array
     */
    public function assignVerifiedLocalRole($personId, $roleId, $branchId = 0)
    {
        $brandId = $this->authorization->getBrandId();
        $person = $this->verifiedPerson($brandId, (int) $personId);
        $branchAdmin = new BranchAdministrationService($this->authorization);
        $scope = $branchAdmin->actorScope();
        $role = $this->model->getRoleById((int) $roleId);
        if (!$role) {
            throw new \InvalidArgumentException('Invalid role.');
        }
        $roleKey = isset($role['role_key']) ? strtolower(trim((string) $role['role_key'])) : '';
        $this->guardOwnerRoleAssignment($person, $roleKey);
        if (empty($scope['company_wide'])) {
            $blockedKeys = array('branch_admin', 'owner', 'support_admin');
            if (in_array($roleKey, $blockedKeys, true)) {
                throw new \RuntimeException(
                    'Access denied. Branch Admins cannot appoint Branch Admins or grant Owner/Company Admin access.'
                );
            }
            if ($this->roleHasPermissionKey((int) $roleId, 'permission.manage')) {
                throw new \RuntimeException(
                    'Access denied. That role includes company-wide permission.manage and exceeds Branch Admin authority.'
                );
            }
            $this->assertAssignableWithinAuthority((int) $roleId);
        }

        $branchId = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($branchId);
        if ($branchId === 'all') {
            $branchId = '';
        }
        if ($branchId !== '') {
            $branchAdmin->requireManageBranch($branchId);
            $personBranches = (new \App\Models\CustomerSupport\PeopleBranchAccessModel())
                ->listBranchIdsForPerson((int) $person['id'], $brandId);
            if (!in_array($branchId, $personBranches, true) && empty($scope['company_wide'])) {
                throw new \RuntimeException('Access denied. The person is not assigned to that authorized branch.');
            }
        } elseif (empty($scope['company_wide'])) {
            throw new \RuntimeException('Access denied. Branch Admins must assign roles inside an authorized branch.');
        }

        $visible = $branchAdmin->filterPeople(array($person));
        if (empty($visible)) {
            throw new \RuntimeException('Access denied. That person is outside your Customer Support branch authority.');
        }

        $existingActive = $this->findActiveAssignment((int) $person['id'], (int) $roleId, $branchId, $brandId);
        if ($existingActive) {
            return array(
                'assignment' => $existingActive,
                'changed' => false,
                'idempotent' => true,
                'message' => 'That role is already active in the selected scope.'
            );
        }

        $sameScope = $this->model->listActiveAssignmentsInScope((int) $person['id'], $brandId, $branchId);
        if (!empty($sameScope)) {
            return array(
                'needs_change' => true,
                'changed' => false,
                'current_assignments' => $sameScope,
                'current' => $sameScope[0],
                'message' => 'This person already has an active primary role in that scope. Use Change Role to replace it.'
            );
        }

        $result = $this->model->changePrimaryRoleInScope(
            (int) $person['id'],
            (int) $roleId,
            $brandId,
            $this->authorization->getCurrentActorId(),
            $branchId
        );
        $assignment = isset($result['assignment']) ? $result['assignment'] : array();
        $this->model->recordAccessAudit($brandId, 'role.assigned', 'user_role', isset($assignment['id']) ? (int) $assignment['id'] : 0, array(
            'person_id' => (int) $person['id'],
            'role_id' => (int) $roleId,
            'branch_id' => $branchId !== '' ? $branchId : null,
            'assignment_scope' => $branchId !== '' ? 'branch' : 'company',
            'erp_grant' => 'not_performed'
        ));

        return array(
            'assignment' => $assignment,
            'changed' => true,
            'needs_change' => false,
            'message' => 'Local role assigned. ERP module access was not changed.'
        );
    }

    /**
     * Replace the active primary role for one person in one scope.
     *
     * @param int $personId
     * @param int $roleId
     * @param int $branchId
     * @return array
     */
    public function changeVerifiedLocalRole($personId, $roleId, $branchId = 0)
    {
        $brandId = $this->authorization->getBrandId();
        $person = $this->verifiedPerson($brandId, (int) $personId);
        $branchAdmin = new BranchAdministrationService($this->authorization);
        $scope = $branchAdmin->actorScope();
        $role = $this->model->getRoleById((int) $roleId);
        if (!$role) {
            throw new \InvalidArgumentException('Invalid role.');
        }
        $roleKey = isset($role['role_key']) ? strtolower(trim((string) $role['role_key'])) : '';
        $this->guardOwnerRoleAssignment($person, $roleKey);
        if (empty($scope['company_wide'])) {
            $blockedKeys = array('branch_admin', 'owner', 'support_admin');
            if (in_array($roleKey, $blockedKeys, true)) {
                throw new \RuntimeException(
                    'Access denied. Branch Admins cannot appoint Branch Admins or grant Owner/Company Admin access.'
                );
            }
            if ($this->roleHasPermissionKey((int) $roleId, 'permission.manage')) {
                throw new \RuntimeException(
                    'Access denied. That role includes company-wide permission.manage and exceeds Branch Admin authority.'
                );
            }
            $this->assertAssignableWithinAuthority((int) $roleId);
        }

        $branchId = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($branchId);
        if ($branchId === 'all') {
            $branchId = '';
        }
        if ($branchId !== '') {
            $branchAdmin->requireManageBranch($branchId);
        } elseif (empty($scope['company_wide'])) {
            throw new \RuntimeException('Access denied. Branch Admins must change roles inside an authorized branch.');
        }

        $visible = $branchAdmin->filterPeople(array($person));
        if (empty($visible)) {
            throw new \RuntimeException('Access denied. That person is outside your Customer Support branch authority.');
        }

        $this->assertNotRemovingLastOwner((int) $person['id'], $brandId, (int) $roleId, $branchId);

        $result = $this->model->changePrimaryRoleInScope(
            (int) $person['id'],
            (int) $roleId,
            $brandId,
            $this->authorization->getCurrentActorId(),
            $branchId
        );
        $assignment = isset($result['assignment']) ? $result['assignment'] : array();
        $this->model->recordAccessAudit($brandId, 'role.changed', 'user_role', isset($assignment['id']) ? (int) $assignment['id'] : 0, array(
            'person_id' => (int) $person['id'],
            'role_id' => (int) $roleId,
            'branch_id' => $branchId !== '' ? $branchId : null,
            'assignment_scope' => $branchId !== '' ? 'branch' : 'company',
            'previous' => isset($result['previous']) ? $result['previous'] : array(),
            'erp_grant' => 'not_performed'
        ), array(
            'previous' => isset($result['previous']) ? $result['previous'] : array()
        ));

        return array(
            'assignment' => $assignment,
            'previous' => isset($result['previous']) ? $result['previous'] : array(),
            'changed' => true,
            'message' => 'Local role changed. Previous same-scope assignment was deactivated. ERP module access was not changed.'
        );
    }

    /**
     * Prevent revoking/changing away the last active Owner in the company scope.
     *
     * @param int $personId
     * @param int $brandId
     * @param int $newRoleId
     * @param int $branchId
     * @return void
     */
    protected function assertNotRemovingLastOwner($personId, $brandId, $newRoleId, $branchId)
    {
        $bh = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($branchId);
        if ($bh !== '' && $bh !== 'all') {
            return;
        }
        $current = $this->model->listActiveAssignmentsInScope((int) $personId, (int) $brandId, 0);
        $isOwnerNow = false;
        foreach ($current as $row) {
            if (isset($row['role_key']) && strtolower((string) $row['role_key']) === 'owner') {
                $isOwnerNow = true;
                break;
            }
        }
        if (!$isOwnerNow) {
            return;
        }
        $newRole = $this->model->getRoleById((int) $newRoleId);
        $newKey = $newRole && isset($newRole['role_key']) ? strtolower((string) $newRole['role_key']) : '';
        if ($newKey === 'owner') {
            return;
        }
        $owners = 0;
        $db = \Config\CustomerSupport_Database::ci();
        $rows = $db->table('cs_user_roles ur')
            ->select('ur.person_id')
            ->join('cs_roles r', 'r.id = ur.role_id', 'inner')
            ->where('ur.workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId))
            ->where('ur.status', 'Active')
            ->where('ur.deleted_at IS NULL', null, false)
            ->where('r.status', 'Active')
            ->where('r.deleted_at IS NULL', null, false)
            ->where('r.role_key', 'owner')
            ->groupStart()
            ->where('ur.branch_id IS NULL', null, false)
            ->orWhere('ur.branch_id', 0)
            ->groupEnd()
            ->groupBy('ur.person_id')
            ->get()
            ->getResultArray();
        $owners = count($rows);
        if ($owners <= 1) {
            throw new \RuntimeException(
                'Access denied. The last authorized Owner for this company cannot be removed or demoted.'
            );
        }
    }

    /**
     * @param int $userRoleId
     * @return array
     */
    public function revokeLocalRole($userRoleId)
    {
        $brandId = $this->authorization->getBrandId();
        $branchAdmin = new BranchAdministrationService($this->authorization);
        $scope = $branchAdmin->actorScope();
        $db = \Config\CustomerSupport_Database::ci();
        $row = $db->table('cs_user_roles')
            ->where('id', (int) $userRoleId)
            ->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId))
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();
        if (!$row) {
            throw new \RuntimeException('The role assignment was not found in this workspace.');
        }
        $roleMeta = $this->model->getRoleById((int) $row['role_id']);
        $roleKey = $roleMeta && isset($roleMeta['role_key']) ? strtolower((string) $roleMeta['role_key']) : '';
        if ($roleKey === 'owner') {
            $assignmentBranch = \App\Services\CustomerSupport\OrganizationId::normalizeBranch(
                isset($row['branch_id']) ? $row['branch_id'] : ''
            );
            if ($assignmentBranch === '' || $assignmentBranch === 'all') {
                $this->assertNotRemovingLastOwner((int) $row['person_id'], $brandId, 0, 0);
            }
        }

        if (empty($scope['company_wide'])) {
            $assignmentBranch = \App\Services\CustomerSupport\OrganizationId::normalizeBranch(
                isset($row['branch_id']) ? $row['branch_id'] : ''
            );
            if ($assignmentBranch === '' || $assignmentBranch === 'all' || !$branchAdmin->canManageBranch($assignmentBranch)) {
                throw new \RuntimeException('Access denied. That role assignment is outside your branch authority.');
            }
            $personBranches = (new \App\Models\CustomerSupport\PeopleBranchAccessModel())
                ->listBranchIdsForPerson((int) $row['person_id'], $brandId);
            $overlap = false;
            foreach ($personBranches as $personBranch) {
                if ($branchAdmin->canManageBranch($personBranch)) {
                    $overlap = true;
                    break;
                }
            }
            if (!$overlap) {
                throw new \RuntimeException('Access denied. That person is outside your Customer Support branch authority.');
            }
        }
        $removed = $this->model->removeUserRole(
            (int) $userRoleId,
            $brandId
        );
        $this->model->recordAccessAudit($brandId, 'role.revoked', 'user_role', (int) $userRoleId, array(
            'removed' => (bool) $removed,
            'person_id' => isset($row['person_id']) ? (int) $row['person_id'] : 0,
            'branch_id' => isset($row['branch_id'])
                ? \App\Services\CustomerSupport\OrganizationId::normalizeBranch($row['branch_id'])
                : null,
            'erp_grant' => 'not_performed'
        ));

        return array('removed' => (bool) $removed, 'user_role_id' => (int) $userRoleId);
    }

    /**
     * @param int $brandId
     * @param int $personId
     * @return array
     */
    protected function verifiedPerson($brandId, $personId)
    {
        $data = $this->model->getAccessControlData($brandId, array());
        $people = isset($data['people']) && is_array($data['people']) ? $data['people'] : array();
        foreach ($people as $person) {
            if ((int) $person['id'] !== (int) $personId) {
                continue;
            }
            $factorUserId = isset($person['factor_user_id']) ? trim((string) $person['factor_user_id']) : '';
            if ($factorUserId === '' || !ctype_digit($factorUserId) || (int) $factorUserId <= 0) {
                throw new \RuntimeException('A local role can be assigned only after E-Factor identity is verified. ERP access was not granted.');
            }

            return $person;
        }

        throw new \RuntimeException('The selected person is not in this Customer Support workspace.');
    }

    public function removeRoleAssignment($userRoleId)
    {
        $result = $this->revokeLocalRole((int) $userRoleId);
        return !empty($result['removed']);
    }

    public function saveRolePermissions($roleId, array $permissionIds)
    {
        if ((int) $roleId <= 0) {
            throw new \InvalidArgumentException('Invalid role.');
        }
        $this->requireCompanyWideRoleAdmin();
        if (!$this->authorization->can('permission.manage')) {
            throw new \RuntimeException(
                'Access denied. Missing Customer Support permission: permission.manage.'
            );
        }

        return $this->model->replaceRolePermissions(
            (int) $roleId,
            $permissionIds,
            $this->authorization->getBrandId()
        );
    }

    public function saveRoleTicketScope($roleId, $scopeType, array $selectedTeamIds)
    {
        if ((int) $roleId <= 0) {
            throw new \InvalidArgumentException('Invalid role.');
        }
        $this->requireCompanyWideRoleAdmin();

        return $this->model->replaceRoleTicketScope(
            (int) $roleId,
            $scopeType,
            $selectedTeamIds,
            $this->authorization->getBrandId()
        );
    }


    public function createCustomRole($name, $description)
    {
        $this->requireCompanyWideRoleAdmin();
        $roleId = $this->model->createCustomRole(
            $this->authorization->getBrandId(),
            $name,
            $description,
            $this->authorization->getCurrentActorId()
        );
        $this->model->recordAccessAudit(
            $this->authorization->getBrandId(),
            'role.created',
            'role',
            (int) $roleId,
            array('role_name' => $name)
        );

        return $roleId;
    }

    /**
     * Compact role payload for Roles & Permissions UI refresh.
     *
     * @param int $roleId
     * @return array|null
     */
    public function getRoleByIdForUi($roleId)
    {
        $role = $this->model->getRoleById((int) $roleId);
        if (!$role) {
            return null;
        }

        return array(
            'id' => isset($role['id']) ? (int) $role['id'] : 0,
            'role_name' => isset($role['role_name']) ? (string) $role['role_name'] : '',
            'role_key' => isset($role['role_key']) ? (string) $role['role_key'] : '',
            'description' => isset($role['description']) ? (string) $role['description'] : '',
            'is_system' => !empty($role['is_system']),
            'support_brand_id' => isset($role['workspace_id']) ? (int) $role['workspace_id'] : 0,
            'status' => isset($role['status']) ? (string) $role['status'] : 'Active',
            'permission_count' => 0
        );
    }

    public function updateCustomRole($roleId, $name, $description)
    {
        if ((int) $roleId <= 0) {
            throw new \InvalidArgumentException('Invalid role.');
        }
        $this->requireCompanyWideRoleAdmin();
        $brandId = $this->authorization->getBrandId();
        $role = $this->model->ensureBrandScopedMatrixRole((int) $roleId, $brandId);
        $roleKey = isset($role['role_key']) ? strtolower(trim((string) $role['role_key'])) : '';
        if ($roleKey === 'owner' || $roleKey === 'customer') {
            throw new \RuntimeException('That role cannot be edited from Access Control.');
        }

        $name = trim((string) $name);
        $description = trim((string) $description);
        $actorId = $this->authorization->getCurrentActorId();
        $db = \Config\CustomerSupport_Database::ci();

        if (!empty($role['is_system'])) {
            $ok = (bool) $db->table('cs_roles')
                ->where('id', (int) $role['id'])
                ->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId))
                ->update(array(
                    'description' => $description !== '' ? $description : null,
                    'updated_by_id' => $actorId !== '' ? $actorId : null,
                    'updated_at' => date('Y-m-d H:i:s')
                ));
            $name = isset($role['role_name']) ? (string) $role['role_name'] : $name;
        } else {
            if ($name === '') {
                throw new \InvalidArgumentException('Role name is required.');
            }
            $ok = $this->model->updateCustomRole(
                (int) $role['id'],
                $brandId,
                $name,
                $description,
                $actorId
            );
        }

        $this->model->recordAccessAudit($brandId, 'role.updated', 'role', (int) $role['id'], array(
            'role_name' => $name,
            'description' => $description
        ));

        return array(
            'role' => $this->getRoleByIdForUi((int) $role['id']),
            'saved' => (bool) $ok,
            'message' => 'Role updated for this company.'
        );
    }

    public function deactivateCustomRole($roleId)
    {
        return $this->archiveRole($roleId);
    }

    public function suspendRole($roleId)
    {
        $this->requireCompanyWideRoleAdmin();
        $brandId = $this->authorization->getBrandId();
        $result = $this->model->suspendBrandRole(
            (int) $roleId,
            $brandId,
            $this->authorization->getCurrentActorId()
        );
        $this->model->recordAccessAudit(
            $brandId,
            'role.suspended',
            'role',
            isset($result['role']['id']) ? (int) $result['role']['id'] : (int) $roleId,
            $result
        );

        return $result;
    }

    public function reactivateRole($roleId)
    {
        $this->requireCompanyWideRoleAdmin();
        $brandId = $this->authorization->getBrandId();
        $result = $this->model->reactivateBrandRole(
            (int) $roleId,
            $brandId,
            $this->authorization->getCurrentActorId()
        );
        $this->model->recordAccessAudit(
            $brandId,
            'role.reactivated',
            'role',
            isset($result['role']['id']) ? (int) $result['role']['id'] : (int) $roleId,
            $result
        );

        return $result;
    }

    public function archiveRole($roleId)
    {
        if ((int) $roleId <= 0) {
            throw new \InvalidArgumentException('Invalid role.');
        }
        $this->requireCompanyWideRoleAdmin();
        $brandId = $this->authorization->getBrandId();
        $result = $this->model->archiveBrandRole(
            (int) $roleId,
            $brandId,
            $this->authorization->getCurrentActorId()
        );
        $this->model->recordAccessAudit($brandId, 'role.archived', 'role', (int) $roleId, $result);

        return $result;
    }

    /**
     * Company-wide role definitions and the permission matrix.
     *
     * @return void
     */
    protected function requireCompanyWideRoleAdmin()
    {
        $scope = (new BranchAdministrationService($this->authorization))->actorScope();
        if (empty($scope['company_wide'])) {
            throw new \RuntimeException(
                'Access denied. Company-wide role definitions can only be managed by a Brand Owner or company administrator.'
            );
        }
    }

    /**
     * @param int $roleId
     * @param string $permissionKey
     * @return bool
     */
    protected function roleHasPermissionKey($roleId, $permissionKey)
    {
        $db = \Config\CustomerSupport_Database::ci();
        $row = $db->table('cs_role_permissions rp')
            ->select('rp.permission_id')
            ->join('cs_permissions p', 'p.id = rp.permission_id', 'inner')
            ->where('rp.role_id', (int) $roleId)
            ->where('p.permission_key', (string) $permissionKey)
            ->limit(1)
            ->get()
            ->getRowArray();

        return !empty($row);
    }

    /**
     * @param int $personId
     * @param int $roleId
     * @param int $branchId
     * @param int $brandId
     * @return array|null
     */
    protected function findActiveAssignment($personId, $roleId, $branchId, $brandId)
    {
        $db = \Config\CustomerSupport_Database::ci();
        $builder = $db->table('cs_user_roles ur')
            ->select('ur.*, r.role_name, r.role_key')
            ->join('cs_roles r', 'r.id = ur.role_id', 'left')
            ->where('ur.workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId))
            ->where('ur.person_id', (int) $personId)
            ->where('ur.role_id', (int) $roleId)
            ->where('ur.status', 'Active')
            ->where('ur.deleted_at IS NULL', null, false);
        if ($db->fieldExists('branch_id', 'cs_user_roles')) {
            $bh = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($branchId);
            if ($bh === 'all') {
                $bh = '';
            }
            if ($bh !== '') {
                $builder->where('ur.branch_id', $bh);
            } else {
                $builder->groupStart()
                    ->where('ur.branch_id IS NULL', null, false)
                    ->orWhere('ur.branch_id', '')
                    ->orWhere('ur.branch_id', 0)
                    ->groupEnd();
            }
        }

        $row = $builder->orderBy('ur.id', 'DESC')->limit(1)->get()->getRowArray();
        return $row ?: null;
    }

    public function saveUserSelectedTeams($personId, array $teamIds)
    {
        if ((int) $personId <= 0) {
            throw new \InvalidArgumentException('Invalid person.');
        }

        $brandId = $this->authorization->getBrandId();
        $branchAdmin = new BranchAdministrationService($this->authorization);
        $people = $branchAdmin->filterPeople(array(array('id' => (int) $personId)));
        if (empty($people)) {
            throw new \RuntimeException('Access denied. That person is outside your Customer Support branch authority.');
        }

        $allowedTeams = array();
        foreach ($teamIds as $teamId) {
            $teamId = (int) $teamId;
            if ($teamId <= 0) {
                continue;
            }
            $team = (new \App\Models\CustomerSupport\TeamModel())->getTeamById($teamId, $brandId);
            if (!$team) {
                continue;
            }
            $teamBranch = \App\Services\CustomerSupport\OrganizationId::normalizeBranch(
                isset($team['branch_id']) ? $team['branch_id'] : ''
            );
            if ($teamBranch === 'all') {
                $teamBranch = '';
            }
            if ($teamBranch !== '' && !$branchAdmin->canManageBranch($teamBranch)) {
                throw new \RuntimeException('Access denied. That team is outside your Customer Support branch authority.');
            }
            if ($teamBranch === '') {
                $scope = $branchAdmin->actorScope();
                if (empty($scope['company_wide'])) {
                    throw new \RuntimeException('Access denied. Branch Admins cannot grant company-wide team membership.');
                }
            }
            $allowedTeams[] = $teamId;
        }

        return $this->model->replaceUserSelectedTeams(
            (int) $personId,
            $brandId,
            $allowedTeams,
            $this->authorization->getCurrentActorId()
        );
    }

    /**
     * Branch Admins may only assign roles whose permissions are within their own set.
     *
     * @param int $roleId
     * @return void
     */
    protected function assertAssignableWithinAuthority($roleId)
    {
        $db = \Config\CustomerSupport_Database::ci();
        $targetKeys = array();
        $rows = $db->table('cs_role_permissions rp')
            ->select('p.permission_key')
            ->join('cs_permissions p', 'p.id = rp.permission_id', 'inner')
            ->where('rp.role_id', (int) $roleId)
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $key = isset($row['permission_key']) ? (string) $row['permission_key'] : '';
            if ($key !== '') {
                $targetKeys[$key] = true;
            }
        }
        foreach (array_keys($targetKeys) as $key) {
            if (!$this->authorization->can($key)) {
                throw new \RuntimeException(
                    'Access denied. That role includes permission "' . $key . '" which exceeds your Customer Support authority.'
                );
            }
        }
    }

    /**
     * Workspace employee directory. ERP writes stay blocked until an API exists.
     *
     * @return array
     */
    public function employeeDirectory(array $filters = array())
    {
        $brandId = $this->authorization->getBrandId();
        if ($brandId <= 0) {
            throw new \RuntimeException('No Customer Support workspace is currently selected.');
        }

        $directory = new EfactorEmployeeDirectoryModel();
        $workspace = $this->requireCurrentWorkspace();
        $map = isset($workspace['company_map']) ? $workspace['company_map'] : null;
        $erp = new ErpCustomerSupportAccessClient();
        $access = $this->model->getAccessControlData($brandId, array('per_page' => 100, 'page' => 1));
        $branchAdmin = new BranchAdministrationService($this->authorization);
        $actorScope = $branchAdmin->actorScope();
        $entry = isset($workspace['entry']) && is_array($workspace['entry']) ? $workspace['entry'] : array();
        $loginBrand = \App\Services\CustomerSupport\BrandContext::current()->getFactorBrandCode();
        $loginBranch = \App\Services\CustomerSupport\OrganizationId::normalizeBranch(
            isset($entry['factor_branch_id']) ? $entry['factor_branch_id'] : ''
        );
        if ($loginBranch === 'all') {
            $loginBranch = '';
        }
        $requestedBrand = \App\Services\CustomerSupport\OrganizationId::normalizeBrand(
            isset($filters['brand_id']) ? $filters['brand_id'] : ''
        );
        if ($requestedBrand !== '' && $loginBrand !== '' && $requestedBrand !== $loginBrand) {
            throw new \RuntimeException('That brand is not the Customer Support workspace you opened. Open it from the application list first.');
        }
        $entered = !empty($filters['entered']);
        $roleByPerson = array();
        $userRoles = isset($access['user_roles']) && is_array($access['user_roles']) ? $access['user_roles'] : array();
        $needle = isset($filters['q']) ? strtolower(trim((string) $filters['q'])) : '';
        $filterBranchId = \App\Services\CustomerSupport\OrganizationId::normalizeBranch(
            isset($filters['branch_id']) ? $filters['branch_id'] : ''
        );
        if ($filterBranchId === 'all') {
            $filterBranchId = '';
        }
        if (!$entered) {
            $filterBranchId = '';
        } elseif ($filterBranchId === '') {
            throw new \RuntimeException('Select a branch, then Enter, before loading employees.');
        } elseif (!$branchAdmin->canManageBranch($filterBranchId)) {
            throw new \RuntimeException('Access denied. That branch is outside your Customer Support authority.');
        }
        foreach ($userRoles as $assignment) {
            $personKey = (int) $assignment['person_id'];
            $roleBranch = \App\Services\CustomerSupport\OrganizationId::normalizeBranch(
                isset($assignment['branch_id']) ? $assignment['branch_id'] : ''
            );
            if ($roleBranch === 'all') {
                $roleBranch = '';
            }
            if ($filterBranchId !== '' && $roleBranch !== '' && $roleBranch !== $filterBranchId) {
                continue;
            }
            if (!isset($roleByPerson[$personKey]) || $roleBranch === $filterBranchId) {
                $roleByPerson[$personKey] = $assignment;
            }
        }

        $employees = array();
        $factorUsers = new \App\Models\Factor\FactorUserModel();
        $factorCache = array();
        $people = $branchAdmin->filterPeople(
            isset($access['people']) && is_array($access['people']) ? $access['people'] : array()
        );
        $branchAccessModel = new \App\Models\CustomerSupport\PeopleBranchAccessModel();
        if ($entered) {
        foreach ($people as $person) {
            $personId = isset($person['id']) ? (int) $person['id'] : 0;
            $name = isset($person['display_name']) ? (string) $person['display_name'] : '';
            $email = isset($person['work_email']) ? (string) $person['work_email'] : '';
            $factorUserId = isset($person['factor_user_id']) ? trim((string) $person['factor_user_id']) : '';
            if ($needle !== '' && strpos(strtolower($name . ' ' . $email . ' ' . $factorUserId), $needle) === false) {
                continue;
            }
            $personBranches = $branchAccessModel->listBranchIdsForPerson($personId, $brandId);
            if ($filterBranchId !== '' && !in_array($filterBranchId, $personBranches, true)) {
                continue;
            }
            $assignment = array();
            if ($filterBranchId !== '') {
                foreach ($userRoles as $candidate) {
                    if ((int) (isset($candidate['person_id']) ? $candidate['person_id'] : 0) !== $personId) {
                        continue;
                    }
                    $candidateBranch = \App\Services\CustomerSupport\OrganizationId::normalizeBranch(
                        isset($candidate['branch_id']) ? $candidate['branch_id'] : ''
                    );
                    if ($candidateBranch === 'all') {
                        $candidateBranch = '';
                    }
                    if ($candidateBranch === $filterBranchId) {
                        $assignment = $candidate;
                        break;
                    }
                }
            } else {
                $assignment = isset($roleByPerson[$personId]) ? $roleByPerson[$personId] : array();
            }
            $personStatus = isset($person['status']) ? strtolower((string) $person['status']) : 'active';
            $hasLocalRole = !empty($assignment['role_name']);
            $localActive = $hasLocalRole && $personStatus === 'active';
            $assignmentBranch = \App\Services\CustomerSupport\OrganizationId::normalizeBranch(
                isset($assignment['branch_id']) ? $assignment['branch_id'] : ''
            );
            if ($assignmentBranch === 'all') {
                $assignmentBranch = '';
            }
            $factorRow = array();
            if ($factorUserId !== '' && ctype_digit($factorUserId)) {
                if (!array_key_exists($factorUserId, $factorCache)) {
                    try {
                        $factorCache[$factorUserId] = $factorUsers->findById((int) $factorUserId);
                    } catch (\Throwable $e) {
                        $factorCache[$factorUserId] = array();
                    }
                }
                $factorRow = is_array($factorCache[$factorUserId]) ? $factorCache[$factorUserId] : array();
            }
            $moduleStatus = isset($person['module_access_status'])
                ? strtolower((string) $person['module_access_status'])
                : 'pending';
            $lastLogin = isset($factorRow['last_online']) ? trim((string) $factorRow['last_online']) : '';
            $factorInactive = !empty($factorRow)
                && (
                    !empty($factorRow['disable_login'])
                    || (isset($factorRow['status']) && strtolower((string) $factorRow['status']) !== '' && strtolower((string) $factorRow['status']) !== 'active')
                );
            $factorConfirmed = !empty($factorRow['id'])
                && empty($factorRow['disable_login'])
                && strtolower((string) (isset($factorRow['status']) ? $factorRow['status'] : '')) === 'active';
            if ($factorUserId === '') {
                $efactorStatus = 'Not Registered';
                $identityKey = 'not_registered';
                $loginLabel = '';
                $factorAccess = 'Not granted';
            } elseif ($moduleStatus === 'invited') {
                $efactorStatus = 'Invitation Link Sent';
                $identityKey = 'invitation_sent';
                $loginLabel = '';
                $factorAccess = 'Not granted';
            } elseif (!$factorConfirmed) {
                $efactorStatus = 'Needs to Verify';
                $identityKey = 'needs_verify';
                $loginLabel = empty($factorRow['id']) ? 'Factor account was not confirmed' : 'Factor account is not active';
                $factorAccess = $moduleStatus === 'active' ? 'Not confirmed' : 'Not granted';
            } elseif ($moduleStatus === 'active' && $localActive) {
                $efactorStatus = 'Verified User';
                $identityKey = 'verified';
                $loginLabel = $lastLogin !== '' ? 'Logged in' : 'Never logged in';
                $factorAccess = 'Granted';
            } elseif ($factorInactive) {
                $efactorStatus = 'Inactive';
                $identityKey = 'inactive';
                $loginLabel = '';
                $factorAccess = $moduleStatus === 'removed' ? 'Removed' : 'Not granted';
            } else {
                $efactorStatus = 'Needs to Verify';
                $identityKey = 'needs_verify';
                $loginLabel = $lastLogin !== '' ? 'Logged in' : 'Never logged in';
                $factorAccess = $moduleStatus === 'removed' ? 'Removed' : 'Not granted';
            }
            $employees[] = array(
                'id' => $personId,
                'display_name' => $name,
                'work_email' => $email,
                'factor_user_id' => $factorUserId,
                'branch_ids' => $personBranches,
                'brand_id' => isset($assignment['brand_id']) ? (string) $assignment['brand_id'] : '',
                'workspace_id' => isset($assignment['workspace_id']) ? (int) $assignment['workspace_id'] : $brandId,
                'account_status' => $personStatus === 'suspended' ? 'Suspended' : $efactorStatus,
                'local_status' => $personStatus === 'suspended'
                    ? 'suspended'
                    : ($localActive ? 'active' : 'inactive'),
                'company_membership' => 'Checked at grant/entry time',
                'identity_status' => $efactorStatus,
                'efactor_status' => $efactorStatus,
                'identity_key' => $identityKey,
                'factor_access' => $factorAccess,
                'login_label' => $loginLabel,
                'last_login_at' => $lastLogin,
                'role_key' => isset($assignment['role_key']) ? (string) $assignment['role_key'] : '',
                'phone' => isset($person['mobile']) ? (string) $person['mobile'] : '',
                'department_name' => isset($person['department_name']) ? (string) $person['department_name'] : '',
                'designation_name' => isset($person['designation_name']) ? (string) $person['designation_name'] : '',
                'module_grant_status' => isset($person['module_access_status'])
                    ? (string) $person['module_access_status']
                    : 'pending',
                'can_login' => !empty($person['can_login']) ? 1 : 0,
                'erp_module_access' => 'Not used for human authorization',
                'registration_status' => $factorUserId !== '' ? 'Factor id on file' : 'No Factor id',
                'role_name' => isset($assignment['role_name']) ? (string) $assignment['role_name'] : '',
                'cs_access' => array(
                    'label' => $localActive ? 'Local role active' : 'Not fully activated',
                    'role_name' => isset($assignment['role_name']) ? (string) $assignment['role_name'] : '',
                    'assignment_scope' => isset($assignment['assignment_scope']) ? (string) $assignment['assignment_scope'] : 'company',
                    'branch_id' => $assignmentBranch,
                    'team_name' => ''
                )
            );
        }
        }
        $invitations = $entered
            ? $branchAdmin->filterInvitations(
                $directory->listInvitations(isset($workspace['id']) ? (int) $workspace['id'] : 0)
            )
            : array();
        $knownEmails = array();
        foreach ($employees as $employeeRow) {
            $knownEmail = strtolower(trim((string) (isset($employeeRow['work_email']) ? $employeeRow['work_email'] : '')));
            if ($knownEmail !== '') {
                $knownEmails[$knownEmail] = true;
            }
        }
        foreach ($invitations as $invitation) {
            if (!$entered || $filterBranchId === '') {
                break;
            }
            $invStatus = isset($invitation['status']) ? (string) $invitation['status'] : 'pending';
            if ($invStatus !== 'pending') {
                continue;
            }
            $inviteBranch = \App\Services\CustomerSupport\OrganizationId::normalizeBranch(
                isset($invitation['branch_id']) ? $invitation['branch_id'] : ''
            );
            if ($inviteBranch === 'all' || $inviteBranch !== $filterBranchId) {
                continue;
            }
            $inviteEmail = strtolower(trim((string) (isset($invitation['email']) ? $invitation['email'] : '')));
            if ($inviteEmail !== '' && isset($knownEmails[$inviteEmail])) {
                continue;
            }
            $employees[] = array(
                'id' => 0,
                'invitation_id' => isset($invitation['id']) ? (int) $invitation['id'] : 0,
                'display_name' => isset($invitation['display_name']) ? (string) $invitation['display_name'] : '',
                'work_email' => $inviteEmail,
                'factor_user_id' => '',
                'branch_ids' => !empty($invitation['branch_id']) ? array((string) $invitation['branch_id']) : array(),
                'brand_id' => '',
                'workspace_id' => isset($workspace['id']) ? (int) $workspace['id'] : $brandId,
                'account_status' => 'Invitation Link Sent',
                'local_status' => 'pending',
                'company_membership' => 'Not a Factor member yet',
                'identity_status' => 'Invitation Link Sent',
                'efactor_status' => 'Invitation Link Sent',
                'identity_key' => 'invitation_sent',
                'factor_access' => 'Not granted',
                'login_label' => 'Waiting for app login',
                'last_login_at' => '',
                'role_key' => '',
                'phone' => isset($invitation['phone']) ? (string) $invitation['phone'] : '',
                'department_name' => '',
                'designation_name' => isset($invitation['designation_name']) ? (string) $invitation['designation_name'] : '',
                'module_grant_status' => 'pending',
                'can_login' => 0,
                'erp_module_access' => 'Not used for human authorization',
                'registration_status' => isset($invitation['registration_status']) ? (string) $invitation['registration_status'] : 'pending',
                'role_name' => '',
                'cs_access' => array(
                    'label' => 'Invitation pending',
                    'role_name' => '',
                    'assignment_scope' => '',
                    'branch_id' => isset($invitation['branch_id']) ? (string) $invitation['branch_id'] : '',
                    'team_name' => ''
                )
            );
        }
        if (!$entered) {
            $employees = array();
        }
        $pendingInvites = 0;
        $suspended = 0;
        foreach ($employees as $employeeRow) {
            if (isset($employeeRow['local_status']) && $employeeRow['local_status'] === 'suspended') {
                $suspended++;
            }
        }
        if ($entered && $filterBranchId !== '') {
            foreach ($invitations as $invitation) {
                $invStatus = isset($invitation['status']) ? (string) $invitation['status'] : 'pending';
                $inviteBranch = \App\Services\CustomerSupport\OrganizationId::normalizeBranch(
                    isset($invitation['branch_id']) ? $invitation['branch_id'] : ''
                );
                if ($invStatus === 'pending' && $inviteBranch === $filterBranchId) {
                    $pendingInvites++;
                }
            }
        }
        $activeCount = 0;
        $withRole = 0;
        $verifiedCount = 0;
        $listedIds = array();
        foreach ($employees as $employeeRow) {
            if (isset($employeeRow['local_status']) && $employeeRow['local_status'] === 'active') {
                $activeCount++;
            }
            $listedId = isset($employeeRow['id']) ? (int) $employeeRow['id'] : 0;
            if ($listedId > 0) {
                $listedIds[$listedId] = true;
                if (trim((string) (isset($employeeRow['role_name']) ? $employeeRow['role_name'] : '')) !== '') {
                    $withRole++;
                }
            }
            if (isset($employeeRow['identity_key']) && $employeeRow['identity_key'] === 'verified') {
                $verifiedCount++;
            }
        }
        $activeRoleCount = 0;
        foreach ($userRoles as $assignment) {
            $assignedPerson = isset($assignment['person_id']) ? (int) $assignment['person_id'] : 0;
            if ($assignedPerson > 0 && isset($listedIds[$assignedPerson])) {
                $activeRoleCount++;
            }
        }
        $counts = array(
            'total' => count($employees),
            'active' => $activeCount,
            'with_role' => $withRole,
            'active_roles' => $activeRoleCount,
            'verified' => $verifiedCount,
            'pending' => $pendingInvites,
            'suspended' => $suspended,
            'registered' => $verifiedCount,
            'invited' => $pendingInvites
        );
        $managedBranches = $branchAdmin->listManagedBranches();
        $orgIntegration = (new OrganizationIntegrationService($this->authorization))->status();

        return array(
            'workspace' => array(
                'id' => isset($workspace['id']) ? (int) $workspace['id'] : 0,
                'name' => isset($workspace['workspace_name']) ? (string) $workspace['workspace_name'] : '',
                'support_brand_id' => isset($workspace['support_brand_id']) ? (int) $workspace['support_brand_id'] : 0,
                'factor_brand_code' => (new \App\Models\CustomerSupport\SupportWorkspaceModel())->factorBrandCodeFromMap($map),
                'company_ownership' => is_array($map) && isset($map['ownership_status'])
                    ? (string) $map['ownership_status']
                    : 'unmapped'
            ),
            'employees' => $employees,
            'directory_scope' => array(
                'entered' => $entered,
                'brand_id' => $loginBrand,
                'brand_name' => isset($workspace['workspace_name']) ? (string) $workspace['workspace_name'] : $loginBrand,
                'branch_id' => $entered ? $filterBranchId : $loginBranch,
                'login_brand_id' => $loginBrand,
                'login_branch_id' => $loginBranch,
                'brands' => $loginBrand === '' ? array() : array(array(
                    'id' => $loginBrand,
                    'name' => (isset($workspace['workspace_name']) ? (string) $workspace['workspace_name'] : 'Customer Support') . ' · ' . $loginBrand
                ))
            ),
            'company_directory' => array(
                'available' => false,
                'missing_capability' => 'Company-scoped Factor directory (company-employees) is not available. Employee Directory lists local workspace people and pending invitations only.'
            ),
            'counts' => $counts,
            'filters' => array(
                'q' => $needle,
                'branch_id' => $filterBranchId,
                'role' => isset($filters['role']) ? (string) $filters['role'] : '',
                'status' => isset($filters['status']) ? (string) $filters['status'] : ''
            ),
            'pagination' => array('page' => 1, 'per_page' => count($employees), 'total' => count($employees)),
            'invitations' => $invitations,
            'branches' => isset($managedBranches['branches']) ? $managedBranches['branches'] : array(),
            'branch_source' => isset($managedBranches['source']) ? (string) $managedBranches['source'] : '',
            'branch_missing_capability' => isset($managedBranches['missing_capability'])
                ? (string) $managedBranches['missing_capability']
                : '',
            'organization_integration' => $orgIntegration,
            'actor_scope' => $actorScope,
            'roles' => isset($access['roles']) && is_array($access['roles']) ? $access['roles'] : array(),
            'factor_auth' => (new FactorModuleAuthHttpClient())->contract(),
            'erp_access' => $erp->contract(),
            'erp_entry' => array(
                'note' => 'ERP is not used for human Customer Support authorization.',
                'allowed' => false
            ),
            'capabilities' => array(
                'can_view' => $this->canAnyEmployeePermission(array('employee.view', 'role.view', 'role.manage', 'permission.view')),
                'can_manage' => $this->canAnyEmployeePermission(array('employee.edit', 'employee.manage_roles', 'role.manage')),
                'can_invite' => $this->canAnyEmployeePermission(array('employee.invite', 'role.manage')),
                'can_grant' => $this->canAnyEmployeePermission(array('employee.grant', 'employee.create', 'role.manage')),
                'can_revoke' => $this->canAnyEmployeePermission(array('employee.revoke', 'role.manage')),
                'can_appoint_branch_admin' => !empty($actorScope['company_wide'])
                    && $this->authorization->can('role.manage')
                    && !empty($orgIntegration['capabilities']['can_appoint_branch_admin']),
                'company_wide' => !empty($actorScope['company_wide']),
                'factor_grant_available' => !empty((new FactorModuleAuthHttpClient())->contract()['grant_available']),
                'erp_grant_available' => false,
                'can_reconcile_company_map' => !empty($orgIntegration['can_reconcile']),
                'invitation_email_available' => (new InvitationMailService())->isEnabled(),
                'registration_sync' => (new InvitationMailService())->registrationLookupCapability()
            )
        );
    }

    /**
     * Owner/company-admin reconciliation against the approved ERP company map API.
     *
     * @param int $candidateFactorBrandId
     * @return array
     */
    public function reconcileOrganizationMapping($candidateFactorBrandId = 0)
    {
        if (!$this->authorization->can('permission.manage')) {
            throw new \RuntimeException(
                'Access denied. Only a Brand Owner or company administrator may reconcile company ownership.'
            );
        }

        return (new OrganizationIntegrationService($this->authorization))
            ->attemptReconciliation((int) $candidateFactorBrandId);
    }

    /**
     * Local Customer Support roles, matrix, assignments, and stored audit rows.
     *
     * @param array $filters
     * @return array
     */
    public function rolesPermissions(array $filters = array())
    {
        $brandId = $this->authorization->getBrandId();
        if ($brandId <= 0) {
            throw new \RuntimeException('No Customer Support workspace is currently selected.');
        }

        $data = $this->model->getAccessControlData($brandId, $filters);
        $branchAdmin = new BranchAdministrationService($this->authorization);
        $actorScope = $branchAdmin->actorScope();
        $branchAccessModel = new \App\Models\CustomerSupport\PeopleBranchAccessModel();
        $permissionKeys = array();
        $permissionCatalog = array();
        $grouped = array();
        foreach ($data['permissions'] as $permission) {
            $permissionId = isset($permission['id']) ? (int) $permission['id'] : 0;
            $key = isset($permission['permission_key']) ? (string) $permission['permission_key'] : '';
            if ($permissionId <= 0 || $key === '') {
                continue;
            }
            $permissionKeys[$permissionId] = $key;
            $groupLabel = $this->permissionGroupLabel($key, isset($permission['module_name']) ? (string) $permission['module_name'] : '');
            $item = array(
                'id' => $permissionId,
                'permission_key' => $key,
                'permission_name' => isset($permission['permission_name'])
                    ? (string) $permission['permission_name']
                    : $key,
                'module_name' => isset($permission['module_name'])
                    ? (string) $permission['module_name']
                    : 'CustomerSupport',
                'module_group' => $groupLabel,
                'description' => isset($permission['description'])
                    ? (string) $permission['description']
                    : ''
            );
            $permissionCatalog[] = $item;
            if (!isset($grouped[$groupLabel])) {
                $grouped[$groupLabel] = array(
                    'module_key' => strtolower(preg_replace('/[^a-z0-9]+/i', '_', $groupLabel)),
                    'module_name' => $groupLabel,
                    'items' => array()
                );
            }
            $grouped[$groupLabel]['items'][] = $item;
        }
        ksort($grouped);
        $permissionGroups = array_values($grouped);

        $matrix = array();
        foreach ($data['role_permissions'] as $link) {
            $roleId = isset($link['role_id']) ? (int) $link['role_id'] : 0;
            $permissionId = isset($link['permission_id']) ? (int) $link['permission_id'] : 0;
            if ($roleId <= 0 || !isset($permissionKeys[$permissionId]) || $permissionKeys[$permissionId] === '') {
                continue;
            }
            if (!isset($matrix[$roleId])) {
                $matrix[$roleId] = array();
            }
            $matrix[$roleId][] = $permissionKeys[$permissionId];
        }

        $canManagePermissions = $this->authorization->can('permission.manage')
            && !empty($actorScope['company_wide']);
        $canManageRoles = $this->authorization->can('role.manage');
        $roles = array();
        foreach ($data['roles'] as $role) {
            $roleId = isset($role['id']) ? (int) $role['id'] : 0;
            $roleKey = isset($role['role_key']) ? (string) $role['role_key'] : '';
            $status = isset($role['status']) ? (string) $role['status'] : 'Active';
            $lockedKeys = $this->lockedPermissionKeysForRoleKey($roleKey);
            $assignmentCount = $this->model->countActiveAssignmentsForRole($roleId, $brandId);
            $roles[] = array(
                'id' => $roleId,
                'role_name' => isset($role['role_name']) ? (string) $role['role_name'] : '',
                'role_key' => $roleKey,
                'description' => isset($role['description']) ? (string) $role['description'] : '',
                'is_system' => !empty($role['is_system']),
                'support_brand_id' => isset($role['workspace_id']) ? (int) $role['workspace_id'] : 0,
                'status' => $status,
                'permission_count' => isset($matrix[$roleId]) ? count($matrix[$roleId]) : 0,
                'assignment_count' => $assignmentCount,
                'matrix_editable' => $canManagePermissions
                    && strtolower($roleKey) !== 'customer'
                    && strtolower($status) === 'active',
                'locked_permission_keys' => $lockedKeys,
                'can_edit' => $canManageRoles && !empty($actorScope['company_wide']) && strtolower($roleKey) !== 'owner' && strtolower($roleKey) !== 'customer',
                'can_suspend' => $canManageRoles && !empty($actorScope['company_wide']) && strtolower($roleKey) !== 'owner' && strtolower($roleKey) !== 'customer' && strtolower($status) === 'active',
                'can_reactivate' => $canManageRoles && !empty($actorScope['company_wide']) && strtolower($roleKey) !== 'owner' && strtolower($status) === 'inactive',
                'can_archive' => $canManageRoles && !empty($actorScope['company_wide']) && empty($role['is_system']) && strtolower($roleKey) !== 'owner'
            );
        }

        $visiblePeople = $branchAdmin->filterPeople(
            isset($data['people']) && is_array($data['people']) ? $data['people'] : array()
        );
        $visibleIds = array();
        $people = array();
        foreach ($visiblePeople as $person) {
            $personId = isset($person['id']) ? (int) $person['id'] : 0;
            $visibleIds[$personId] = true;
            $people[] = array(
                'id' => $personId,
                'display_name' => isset($person['display_name']) ? (string) $person['display_name'] : '',
                'work_email' => isset($person['work_email']) ? (string) $person['work_email'] : '',
                'factor_user_id' => isset($person['factor_user_id']) ? (string) $person['factor_user_id'] : '',
                'branch_ids' => $branchAccessModel->listBranchIdsForPerson($personId, $brandId),
                'erp_module_access' => 'Not Yet Verified'
            );
        }

        $assignments = array();
        $scopeBuckets = array();
        foreach ($data['user_roles'] as $assignment) {
            $personId = isset($assignment['person_id']) ? (int) $assignment['person_id'] : 0;
            if (!isset($visibleIds[$personId])) {
                continue;
            }
            $assignmentBranch = \App\Services\CustomerSupport\OrganizationId::normalizeBranch(
                isset($assignment['branch_id']) ? $assignment['branch_id'] : ''
            );
            if ($assignmentBranch === 'all') {
                $assignmentBranch = '';
            }
            if (empty($actorScope['company_wide']) && $assignmentBranch !== '' && !$branchAdmin->canManageBranch($assignmentBranch)) {
                continue;
            }
            $scopeKey = $personId . ':' . ($assignmentBranch !== '' ? 'branch:' . $assignmentBranch : 'company');
            if (!isset($scopeBuckets[$scopeKey])) {
                $scopeBuckets[$scopeKey] = 0;
            }
            $scopeBuckets[$scopeKey]++;
            $assignments[] = array(
                'person_id' => $personId,
                'display_name' => isset($assignment['display_name']) ? (string) $assignment['display_name'] : '',
                'work_email' => isset($assignment['work_email']) ? (string) $assignment['work_email'] : '',
                'role_id' => isset($assignment['role_id']) ? (int) $assignment['role_id'] : 0,
                'role_key' => isset($assignment['role_key']) ? (string) $assignment['role_key'] : '',
                'user_role_id' => isset($assignment['user_role_id'])
                    ? (int) $assignment['user_role_id']
                    : (isset($assignment['id']) ? (int) $assignment['id'] : 0),
                'role_name' => isset($assignment['role_name']) ? (string) $assignment['role_name'] : '',
                'assigned_at' => isset($assignment['assigned_at']) ? (string) $assignment['assigned_at'] : '',
                'assigned_by_id' => isset($assignment['assigned_by_id']) ? (string) $assignment['assigned_by_id'] : '',
                'status' => isset($assignment['status']) ? (string) $assignment['status'] : 'Active',
                'branch_id' => $assignmentBranch,
                'assignment_scope' => isset($assignment['assignment_scope'])
                    ? (string) $assignment['assignment_scope']
                    : ($assignmentBranch !== '' ? 'branch' : 'company'),
                'same_scope_conflict' => false
            );
        }
        foreach ($assignments as $index => $assignment) {
            $scopeKey = $assignment['person_id'] . ':'
                . ($assignment['branch_id'] !== '' ? 'branch:' . $assignment['branch_id'] : 'company');
            $assignments[$index]['same_scope_conflict'] = isset($scopeBuckets[$scopeKey]) && $scopeBuckets[$scopeKey] > 1;
        }

        $audit = $this->filterAuditRows($this->model->listAccessAudit($brandId), $branchAdmin, $actorScope);
        $managedBranches = $branchAdmin->listManagedBranches();
        $orgIntegration = (new OrganizationIntegrationService($this->authorization))->status();

        return array(
            'roles' => $roles,
            'permissions' => array_values($permissionKeys),
            'permission_catalog' => $permissionCatalog,
            'permission_groups' => $permissionGroups,
            'matrix' => $matrix,
            'people' => $people,
            'assignments' => $assignments,
            'audit' => $audit,
            'branches' => isset($managedBranches['branches']) ? $managedBranches['branches'] : array(),
            'branch_source' => isset($managedBranches['source']) ? (string) $managedBranches['source'] : '',
            'branch_missing_capability' => isset($managedBranches['missing_capability'])
                ? (string) $managedBranches['missing_capability']
                : '',
            'organization_integration' => $orgIntegration,
            'actor_scope' => $actorScope,
            'capabilities' => array(
                'can_manage_roles' => $this->authorization->can('role.manage'),
                'can_manage_permissions' => $canManagePermissions,
                'can_appoint_branch_admin' => !empty($actorScope['company_wide'])
                    && $this->authorization->can('role.manage')
                    && !empty($orgIntegration['capabilities']['can_appoint_branch_admin']),
                'company_wide' => !empty($actorScope['company_wide']),
                'erp_grant_available' => !empty($orgIntegration['erp_module_access']['write_available']),
                'can_reconcile_company_map' => !empty($orgIntegration['can_reconcile']),
                'system_roles_matrix_editable' => $canManagePermissions
            )
        );
    }

    /**
     * Owner anti-lockout keys that remain forced on for the Owner role matrix.
     *
     * @param string $roleKey
     * @return array
     */
    protected function lockedPermissionKeysForRoleKey($roleKey)
    {
        $roleKey = strtolower(trim((string) $roleKey));
        if ($roleKey !== 'owner') {
            return array();
        }

        return array(
            'permission.manage',
            'permission.view',
            'role.manage',
            'role.view'
        );
    }

    /**
     * Readable feature group for a Customer Support permission key.
     *
     * @param string $permissionKey
     * @param string $moduleName
     * @return string
     */
    protected function permissionGroupLabel($permissionKey, $moduleName = '')
    {
        $permissionKey = strtolower(trim((string) $permissionKey));
        $prefix = $permissionKey;
        $dot = strpos($permissionKey, '.');
        if ($dot !== false) {
            $prefix = substr($permissionKey, 0, $dot);
        }

        $labels = array(
            'ticket' => 'Tickets',
            'team' => 'Teams',
            'customer' => 'Customers',
            'company' => 'Companies',
            'product' => 'Products',
            'sla' => 'SLA',
            'csat' => 'CSAT / Happiness',
            'kb' => 'Knowledge Base',
            'email' => 'Email Channel',
            'automation' => 'Automation',
            'macro' => 'Macros',
            'analytics' => 'Analytics',
            'notification' => 'Notifications',
            'role' => 'Roles & Access',
            'permission' => 'Roles & Access',
            'admin' => 'Administration',
            'settings' => 'Settings',
            'integration' => 'Integrations',
            'api' => 'Integrations',
            'dashboard' => 'Dashboard',
            'agent_workspace' => 'Agent Workspace',
            'saved_view' => 'Saved Views'
        );

        if (isset($labels[$prefix])) {
            return $labels[$prefix];
        }

        $moduleName = trim((string) $moduleName);
        if ($moduleName !== '' && strcasecmp($moduleName, 'CustomerSupport') !== 0) {
            return $moduleName;
        }

        return ucwords(str_replace('_', ' ', $prefix !== '' ? $prefix : 'General'));
    }

    /**
     * @param array $rows
     * @param BranchAdministrationService $branchAdmin
     * @param array $actorScope
     * @return array
     */
    protected function filterAuditRows(array $rows, BranchAdministrationService $branchAdmin, array $actorScope)
    {
        if (!empty($actorScope['company_wide'])) {
            return $rows;
        }
        $filtered = array();
        foreach ($rows as $row) {
            $branchId = 0;
            $payload = isset($row['new_values_json']) ? json_decode((string) $row['new_values_json'], true) : null;
            if (is_array($payload) && isset($payload['branch_id'])) {
                $branchId = \App\Services\CustomerSupport\OrganizationId::normalizeBranch($payload['branch_id']);
            }
            if ($branchId !== '' && $branchId !== 'all' && $branchAdmin->canManageBranch($branchId)) {
                $filtered[] = $row;
            }
        }

        return $filtered;
    }

    /**
     * Pending invitation only. Does not create a Factor user or grant module access.
     *
     * @param string $name
     * @param string $email
     * @return array
     */
    public function inviteEmployee($name, $email, array $profile = array())
    {
        $this->requireEmployeePermission(array('employee.invite', 'employee.create', 'role.manage'));

        $name = trim((string) $name);
        $email = strtolower(trim((string) $email));
        if ($name === '' || strpos($email, '@') === false) {
            throw new \InvalidArgumentException('Enter the employee name and email.');
        }

        $workspace = $this->requireCurrentWorkspace();
        $workspaceId = isset($workspace['id']) ? (int) $workspace['id'] : 0;
        $brandId = $this->authorization->getBrandId();
        $map = isset($workspace['company_map']) && is_array($workspace['company_map']) ? $workspace['company_map'] : null;
        $brandCode = (new \App\Models\CustomerSupport\SupportWorkspaceModel())->factorBrandCodeFromMap($map);
        $branchAdmin = new BranchAdministrationService($this->authorization);
        $scope = $branchAdmin->actorScope();
        $branchId = \App\Services\CustomerSupport\OrganizationId::normalizeBranch(
            isset($profile['branch_id']) ? $profile['branch_id'] : (isset($profile['branch_code']) ? $profile['branch_code'] : '')
        );
        if ($branchId === 'all') {
            $branchId = '';
        }
        $branchCode = $branchId !== '' ? $branchId : (isset($profile['branch_code']) ? strtoupper(trim((string) $profile['branch_code'])) : '');
        $intendedRoleId = isset($profile['role_id']) ? (int) $profile['role_id'] : 0;
        if ($intendedRoleId > 0) {
            $role = $this->model->getRoleForBrand($intendedRoleId, $brandId, true);
            if ($role && isset($role['role_key']) && strtolower((string) $role['role_key']) === 'owner') {
                throw new \RuntimeException('The Owner role cannot be reserved through an invitation. Owner is synchronized from Factor.');
            }
        }
        if ($branchId === '' && empty($scope['company_wide'])) {
            if (count($scope['branch_ids']) === 1) {
                $branchId = (string) $scope['branch_ids'][0];
            } else {
                throw new \InvalidArgumentException('Select an authorized branch for this employee invitation.');
            }
        }
        $branchId = $branchAdmin->requireInvitationBranch($branchId);
        $directory = new EfactorEmployeeDirectoryModel();
        $existing = $directory->findInvitation($workspaceId, $email);
        if ($existing && (isset($existing['status']) ? $existing['status'] : '') === 'pending') {
            $expiresAt = isset($existing['expires_at']) ? strtotime((string) $existing['expires_at']) : 0;
            if ($expiresAt > 0 && $expiresAt < time()) {
                $directory->updateInvitation((int) $existing['id'], $workspaceId, array(
                    'status' => 'expired'
                ));
            } else {
                $factorUserId = isset($profile['factor_user_id']) ? (int) $profile['factor_user_id'] : 0;
                $updates = array();
                if ($factorUserId > 0) {
                    $updates['factor_user_id'] = $factorUserId;
                    $updates['registration_status'] = 'registered';
                    $updates['display_name'] = $name !== '' ? $name : $existing['display_name'];
                }
                if ($branchId !== '') {
                    $updates['branch_id'] = $branchId;
                }
                if (!empty($updates)) {
                    $directory->updateInvitation((int) $existing['id'], $workspaceId, $updates);
                    foreach ($updates as $key => $value) {
                        $existing[$key] = $value;
                    }
                }
                $mailer = new InvitationMailService();
                return array(
                    'created' => false,
                    'invitation' => $existing,
                    'invitation_id' => isset($existing['id']) ? (int) $existing['id'] : 0,
                    'can_send_invitation' => $mailer->isEnabled(),
                    'invitation_email_available' => $mailer->isEnabled(),
                    'local_status' => 'pending_verification',
                    'message' => 'This employee already has a pending invitation. Access has not been granted.'
                );
            }
        }

        $factorUserId = isset($profile['factor_user_id']) ? (int) $profile['factor_user_id'] : 0;
        $registration = $factorUserId > 0 ? 'registered' : 'pending';
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + (14 * 86400));
        $actorFactorId = (int) $this->authorization->getCurrentActorId();
        $row = $directory->saveInvitation(array(
            'workspace_id' => $workspaceId,
            'branch_id' => $branchId !== '' ? $branchId : null,
            'display_name' => $name,
            'email' => $email,
            'phone' => isset($profile['phone']) ? trim((string) $profile['phone']) : null,
            'department_name' => isset($profile['department_name']) ? trim((string) $profile['department_name']) : null,
            'designation_name' => isset($profile['designation_name']) ? trim((string) $profile['designation_name']) : null,
            'status' => 'pending',
            'registration_status' => $registration,
            'email_status' => 'not_configured',
            'email_attempt_count' => 0,
            'factor_user_id' => $factorUserId > 0 ? $factorUserId : null,
            'erp_user_id' => null,
            'created_by_id' => $this->authorization->getCurrentActorId(),
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'intended_role_id' => $intendedRoleId > 0 ? $intendedRoleId : null,
            'intended_branch_codes' => $branchCode !== '' ? $branchCode : null,
            'invited_by_factor_user_id' => $actorFactorId > 0 ? $actorFactorId : null
        ));
        // Never return the raw token to the browser after this point except one-time mailer use.
        $row['_invitation_token'] = $rawToken;

        $this->model->recordAccessAudit($brandId, 'invitation.created', 'invitation', isset($row['id']) ? (int) $row['id'] : 0, array(
            'email' => $email,
            'branch_id' => $branchId !== '' ? $branchId : null,
            'registration_status' => $registration,
            'factor_grant' => 'pending_verification',
            'expires_at' => $expiresAt
        ));
        $directory->recordAccessOperation(array(
            'workspace_id' => $workspaceId,
            'invitation_id' => isset($row['id']) ? (int) $row['id'] : null,
            'factor_user_id' => $factorUserId > 0 ? $factorUserId : null,
            'actor_factor_user_id' => $actorFactorId > 0 ? $actorFactorId : null,
            'brand_code' => $brandCode !== '' ? $brandCode : null,
            'branch_code' => $branchCode !== '' ? $branchCode : null,
            'module_key' => \Config\FactorModuleAuthClient::moduleKey(),
            'operation' => 'invite',
            'idempotency_key' => 'invite:' . $email,
            'status' => 'pending_verification',
            'message' => 'Invitation created. Factor module grant will not run until registration is verified.',
            'remote_confirmed' => 0
        ));

        $mailer = new InvitationMailService();
        $safeInvitation = $row;
        unset($safeInvitation['_invitation_token']);
        $payload = array(
            'created' => true,
            'invitation' => $safeInvitation,
            'invitation_id' => isset($row['id']) ? (int) $row['id'] : 0,
            'can_send_invitation' => $mailer->isEnabled(),
            'invitation_email_available' => $mailer->isEnabled(),
            'local_status' => 'pending_verification',
            'factor_grant' => 'not_requested',
            'message' => 'The employee was saved as pending verification. No Factor module grant was issued.'
        );
        if (!empty($profile['send_invitation'])) {
            $send = $this->resendInvitation((int) $payload['invitation_id']);
            $payload['email'] = $send;
            $payload['message'] = isset($send['message'])
                ? ('The employee was saved as pending verification. ' . (string) $send['message'])
                : $payload['message'];
        }

        return $payload;
    }

    /**
     * Cancel a pending invitation. Expired/consumed tokens cannot be reused.
     *
     * @param int $invitationId
     * @return array
     */
    public function cancelInvitation($invitationId)
    {
        $this->requireEmployeePermission(array('employee.invite', 'employee.revoke', 'role.manage'));
        $workspace = $this->requireCurrentWorkspace();
        $workspaceId = isset($workspace['id']) ? (int) $workspace['id'] : 0;
        $directory = new EfactorEmployeeDirectoryModel();
        $rows = $directory->listInvitations($workspaceId);
        $invitation = null;
        foreach ($rows as $row) {
            if ((int) $row['id'] === (int) $invitationId) {
                $invitation = $row;
                break;
            }
        }
        if (!$invitation) {
            throw new \RuntimeException('The invitation was not found in this workspace.');
        }
        if ((isset($invitation['status']) ? (string) $invitation['status'] : '') === 'cancelled') {
            return array('cancelled' => true, 'message' => 'Invitation was already cancelled.');
        }
        $directory->updateInvitation((int) $invitationId, $workspaceId, array(
            'status' => 'cancelled',
            'token_hash' => null,
            'token_consumed_at' => date('Y-m-d H:i:s')
        ));
        $this->model->recordAccessAudit(
            $this->authorization->getBrandId(),
            'invitation.cancelled',
            'invitation',
            (int) $invitationId,
            array('email' => isset($invitation['email']) ? (string) $invitation['email'] : '')
        );

        return array('cancelled' => true, 'message' => 'Invitation cancelled. The token can no longer be used.');
    }

    /**
     * @param int $invitationId
     * @return array
     */
    public function resendInvitation($invitationId)
    {
        $workspace = $this->requireCurrentWorkspace();
        $workspaceId = isset($workspace['id']) ? (int) $workspace['id'] : 0;
        $directory = new EfactorEmployeeDirectoryModel();
        $rows = $directory->listInvitations($workspaceId);
        $invitation = null;
        foreach ($rows as $row) {
            if ((int) $row['id'] === (int) $invitationId) {
                $invitation = $row;
                break;
            }
        }
        if (!$invitation) {
            throw new \RuntimeException('The pending invitation was not found in this workspace.');
        }
        $updatedAt = isset($invitation['updated_at']) ? strtotime((string) $invitation['updated_at']) : 0;
        if ((isset($invitation['email_status']) ? (string) $invitation['email_status'] : '') === 'sending' && $updatedAt > time() - 60) {
            return array(
                'saved' => true,
                'attempted' => false,
                'accepted' => false,
                'stage' => 'saved',
                'message' => 'An invitation send is already in progress.'
            );
        }

        $mailer = new InvitationMailService();
        $attempts = isset($invitation['email_attempt_count']) ? ((int) $invitation['email_attempt_count'] + 1) : 1;
        $directory->updateInvitation((int) $invitationId, $workspaceId, array(
            'email_status' => 'sending',
            'email_attempt_count' => $attempts
        ));
        $companyName = isset($workspace['workspace_name']) ? (string) $workspace['workspace_name'] : '';
        $result = $mailer->send($invitation, $companyName);
        $directory->updateInvitation((int) $invitationId, $workspaceId, array(
            'email_status' => isset($result['email_status']) ? (string) $result['email_status'] : 'failed',
            'last_email_error' => !empty($result['accepted']) ? null : (isset($result['message']) ? (string) $result['message'] : 'The invitation was not accepted.')
        ));
        $this->model->recordAccessAudit(
            $this->authorization->getBrandId(),
            !empty($result['accepted']) ? 'invitation.email_accepted' : 'invitation.email_blocked',
            'invitation',
            (int) $invitationId,
            array(
                'stage' => isset($result['stage']) ? (string) $result['stage'] : 'saved',
                'attempt' => $attempts,
                'accepted' => !empty($result['accepted'])
            )
        );

        return array(
            'saved' => true,
            'attempted' => !empty($result['attempted']),
            'accepted' => !empty($result['accepted']),
            'stage' => isset($result['stage']) ? (string) $result['stage'] : 'saved',
            'blocked' => empty($result['accepted']),
            'message' => isset($result['message']) ? (string) $result['message'] : 'The invitation was not sent.'
        );
    }

    /**
     * @param int $invitationId
     * @return array
     */
    public function refreshInvitation($invitationId)
    {
        $workspace = $this->requireCurrentWorkspace();
        $workspaceId = isset($workspace['id']) ? (int) $workspace['id'] : 0;
        $directory = new EfactorEmployeeDirectoryModel();
        $invitation = null;
        foreach ($directory->listInvitations($workspaceId) as $row) {
            if ((int) $row['id'] === (int) $invitationId) {
                $invitation = $row;
                break;
            }
        }
        if (!$invitation) {
            throw new \RuntimeException('The pending invitation was not found in this workspace.');
        }
        $factorUserId = isset($invitation['factor_user_id']) ? (int) $invitation['factor_user_id'] : 0;
        if ($factorUserId <= 0) {
            $lookup = (new InvitationMailService())->registrationLookupCapability();

            return array(
                'registered' => false,
                'automatic' => false,
                'message' => $lookup['missing_capability']
            );
        }
        $employee = $directory->getEligibleEmployeeById($factorUserId);
        if (!$employee) {
            return array(
                'registered' => false,
                'message' => 'The identity API did not confirm this Factor user.'
            );
        }
        $directory->updateInvitation((int) $invitationId, $workspaceId, array(
            'registration_status' => 'registered',
            'display_name' => isset($employee['display_name']) ? (string) $employee['display_name'] : $invitation['display_name']
        ));
        $this->model->recordAccessAudit($this->authorization->getBrandId(), 'invitation.verified', 'invitation', (int) $invitationId, array(
            'factor_user_id' => $factorUserId
        ));

        return array(
            'registered' => true,
            'employee' => $employee,
            'message' => 'E-Factor registration was confirmed. ERP access is still not granted.'
        );
    }

    /**
     * @param int $roleId
     * @param array $permissionKeys
     * @return array
     */
    public function savePermissionMatrix($roleId, array $permissionKeys)
    {
        $this->requireCompanyWideRoleAdmin();
        if (!$this->authorization->can('permission.manage')) {
            throw new \RuntimeException(
                'Access denied. Missing Customer Support permission: permission.manage.'
            );
        }

        $brandId = $this->authorization->getBrandId();
        $targetRole = $this->model->ensureBrandScopedMatrixRole((int) $roleId, $brandId);
        $roleId = isset($targetRole['id']) ? (int) $targetRole['id'] : 0;
        $roleKey = isset($targetRole['role_key']) ? (string) $targetRole['role_key'] : '';
        if (strtolower($roleKey) === 'customer') {
            throw new \RuntimeException(
                'The Customer portal role permission matrix is not editable from company administration.'
            );
        }

        $data = $this->model->getAccessControlData($brandId, array());
        $ids = array();
        $wanted = array();
        foreach ($permissionKeys as $key) {
            $key = trim((string) $key);
            if ($key !== '') {
                $wanted[$key] = true;
            }
        }
        foreach ($this->lockedPermissionKeysForRoleKey($roleKey) as $lockedKey) {
            $wanted[$lockedKey] = true;
        }

        $permissionNames = array();
        $keyToId = array();
        foreach ($data['permissions'] as $permission) {
            $key = isset($permission['permission_key']) ? (string) $permission['permission_key'] : '';
            $permissionId = isset($permission['id']) ? (int) $permission['id'] : 0;
            if ($permissionId > 0 && $key !== '') {
                $permissionNames[$permissionId] = $key;
                $keyToId[$key] = $permissionId;
            }
            if ($key !== '' && isset($wanted[$key])) {
                $ids[] = $permissionId;
            }
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        $beforeKeys = array();
        $links = isset($data['role_permissions']) && is_array($data['role_permissions']) ? $data['role_permissions'] : array();
        foreach ($links as $link) {
            if ((int) $link['role_id'] !== (int) $roleId) {
                continue;
            }
            $permissionId = isset($link['permission_id']) ? (int) $link['permission_id'] : 0;
            if (isset($permissionNames[$permissionId])) {
                $beforeKeys[] = $permissionNames[$permissionId];
            }
        }
        $savedKeys = array();
        foreach ($ids as $permissionId) {
            if (isset($permissionNames[$permissionId])) {
                $savedKeys[] = $permissionNames[$permissionId];
            }
        }

        $saved = $this->model->replaceRolePermissions($roleId, $ids, $brandId);
        $this->model->recordAccessAudit($brandId, 'permission.matrix_saved', 'role', (int) $roleId, array(
            'permission_count' => count($ids),
            'permission_keys' => $savedKeys,
            'role_key' => $roleKey,
            'brand_scoped' => true
        ), array(
            'permission_keys' => $beforeKeys
        ));

        return array(
            'role_id' => (int) $roleId,
            'role_key' => $roleKey,
            'permission_count' => count($ids),
            'permission_keys' => $savedKeys,
            'locked_permission_keys' => $this->lockedPermissionKeysForRoleKey($roleKey),
            'saved' => !empty($saved['saved']) || $saved === true
        );
    }

    /**
     * Save a directory employee locally before Factor module access.
     * Does not write factor_db and does not change local roles.
     *
     * @param array $input
     * @return array
     */
    public function savePendingEmployee(array $input)
    {
        $this->requireEmployeePermission(array('employee.create', 'employee.invite', 'role.manage'));
        $brandId = $this->authorization->getBrandId();
        if ($brandId <= 0) {
            throw new \RuntimeException('No Customer Support workspace is currently selected.');
        }
        $factorUserId = (int) (isset($input['factor_user_id']) ? $input['factor_user_id'] : 0);
        $email = strtolower(trim((string) (isset($input['email']) ? $input['email'] : '')));
        $name = trim((string) (isset($input['display_name']) ? $input['display_name'] : ''));
        if ($factorUserId <= 0 && $email === '') {
            throw new \InvalidArgumentException('A Factor user id or email is required.');
        }
        if ($factorUserId > 0 || $email !== '') {
            $check = (new FactorModuleAuthHttpClient())->lookupIdentity($factorUserId, $email);
            if (empty($check['ok']) || empty($check['exists'])) {
                throw new \RuntimeException('Factor identity was not found. Nothing was saved.');
            }
            if ($factorUserId <= 0 && !empty($check['user_id'])) {
                $factorUserId = (int) $check['user_id'];
            }
            if ($name === '' && !empty($check['display_name'])) {
                $name = (string) $check['display_name'];
            }
            if ($email === '' && !empty($check['email'])) {
                $email = strtolower((string) $check['email']);
            }
        }
        $person = $this->model->upsertPersonFromEfactorEmployee($brandId, array(
            'factor_user_id' => (string) $factorUserId,
            'display_name' => $name !== '' ? $name : ('Factor User ' . $factorUserId),
            'work_email' => $email,
            'department_name' => isset($input['department_name']) ? (string) $input['department_name'] : '',
            'designation_name' => isset($input['designation_name']) ? (string) $input['designation_name'] : ''
        ), (string) $this->authorization->getCurrentActorId());
        $person = $this->model->setPersonDirectoryAccess((int) $person['id'], 0, 'pending');
        $this->model->recordAccessAudit($brandId, 'employee.pending_saved', 'person', (int) $person['id'], array(
            'factor_user_id' => $factorUserId,
            'factor_db_writes' => 0
        ));
        return array(
            'person' => $person,
            'can_login' => 0,
            'module_access_status' => 'pending',
            'factor_db_writes' => 0,
            'message' => 'Employee saved in Customer Support. Factor access was not changed.'
        );
    }

    /**
     * Update directory contact details. Local roles are not changed.
     *
     * @param array $input
     * @return array
     */
    public function updateDirectoryEmployee(array $input)
    {
        $this->requireEmployeePermission(array('employee.create', 'employee.invite', 'role.manage'));
        $personId = (int) (isset($input['person_id']) ? $input['person_id'] : 0);
        if ($personId <= 0) {
            throw new \InvalidArgumentException('Select an employee to update.');
        }
        $brandId = $this->authorization->getBrandId();
        $this->verifiedPerson($brandId, $personId);
        $person = $this->model->updatePersonDirectoryContact($personId, array(
            'display_name' => isset($input['display_name']) ? $input['display_name'] : null,
            'work_email' => isset($input['email']) ? $input['email'] : (isset($input['work_email']) ? $input['work_email'] : null),
            'mobile' => isset($input['phone']) ? $input['phone'] : (isset($input['mobile']) ? $input['mobile'] : null),
            'department_name' => isset($input['department_name']) ? $input['department_name'] : null,
            'designation_name' => isset($input['designation_name']) ? $input['designation_name'] : null
        ));
        if (!$person) {
            throw new \RuntimeException('That employee was not found.');
        }
        $this->model->recordAccessAudit($brandId, 'employee.updated', 'person', $personId, array(
            'factor_db_writes' => 0
        ));
        return array(
            'person' => $person,
            'factor_db_writes' => 0,
            'message' => 'Employee contact details were updated. Roles were not changed.'
        );
    }

    /**
     * Turn local directory access off. Does not write factor_db and does not change role rows.
     *
     * @param int $personId
     * @return array
     */
    public function offboardDirectoryEmployee($personId)
    {
        if (!$this->authorization->can('permission.manage')) {
            throw new \RuntimeException('You do not have permission to delete employees. Owner/Admin access is required.');
        }
        $personId = (int) $personId;
        if ($personId <= 0) {
            throw new \InvalidArgumentException('Select an employee to remove.');
        }
        $brandId = $this->authorization->getBrandId();
        $existing = $this->verifiedPerson($brandId, $personId);
        $actorId = (int) $this->authorization->getCurrentActorId();
        $existingFactorId = isset($existing['factor_user_id']) ? (int) $existing['factor_user_id'] : 0;
        if ($actorId > 0 && $existingFactorId === $actorId) {
            throw new \RuntimeException('You cannot remove your own Customer Support access from this directory.');
        }
        $roles = $this->model->getActiveRolesForPerson($personId, $brandId);
        foreach ($roles as $role) {
            if (isset($role['role_key']) && strtolower((string) $role['role_key']) === 'owner') {
                throw new \RuntimeException('The current Owner cannot be removed from this directory.');
            }
        }
        $person = $this->model->setPersonDirectoryAccess($personId, 0, 'removed');
        if (!$person) {
            throw new \RuntimeException('That employee was not found.');
        }
        $this->model->recordAccessAudit($brandId, 'employee.offboarded', 'person', $personId, array(
            'factor_db_writes' => 0
        ));
        return array(
            'person' => $person,
            'can_login' => 0,
            'module_access_status' => 'removed',
            'factor_db_writes' => 0,
            'message' => 'Employee access was turned off in Customer Support. Factor was not changed.'
        );
    }

    /**
     * Confirm a Factor user id. Email must match that identity exactly.
     *
     * @param int $factorUserId
     * @param string $email
     * @return array
     */
    public function verifyEmployee($factorUserId, $email, $lookupOnly = false)
    {
        $factorUserId = (int) $factorUserId;
        $email = strtolower(trim((string) $email));
        $employee = (new EfactorEmployeeDirectoryModel())->getEligibleEmployeeById($factorUserId);
        if (!$employee) {
            return array(
                'found' => false,
                'message' => 'No registered E-Factor employee was found for that id.'
            );
        }

        $foundEmail = strtolower(trim(isset($employee['work_email']) ? (string) $employee['work_email'] : ''));
        if ($lookupOnly) {
            return array(
                'found' => true,
                'lookup_only' => true,
                'identity_verified' => $foundEmail !== '' && $email !== '' && $foundEmail === $email,
                'employee' => $employee,
                'message' => 'Factor identity was read. No invitation, role, or module grant was saved.'
            );
        }
        if ($foundEmail === '' || $email === '' || $foundEmail !== $email) {
            return array(
                'found' => true,
                'review_required' => true,
                'identity_verified' => false,
                'company_membership_verified' => false,
                'identity_status' => 'Identity Not Confirmed',
                'company_membership_status' => 'Company Membership Unverified',
                'employee' => $employee,
                'message' => 'The identity API result could not be confirmed against the entered email. Nothing was activated.'
            );
        }

        $saved = $this->inviteEmployee(
            isset($employee['display_name']) ? (string) $employee['display_name'] : '',
            $foundEmail,
            array('factor_user_id' => $factorUserId)
        );
        $membership = (new EfactorEmployeeDirectoryApiClient())->companyMembership($factorUserId);

        return array(
            'found' => true,
            'review_required' => false,
            'identity_verified' => true,
            'company_membership_verified' => !empty($membership['verified']),
            'identity_status' => 'Identity Verified',
            'company_membership_status' => !empty($membership['verified'])
                ? 'Company Membership Verified'
                : 'Company Membership Unverified',
            'employee' => $employee,
            'invitation' => isset($saved['invitation']) ? $saved['invitation'] : null,
            'local_role_activated' => false,
            'erp_access' => (new ErpCustomerSupportAccessClient())->grantModuleAccess(),
            'message' => 'Identity Verified. Company Membership Unverified. The account was saved as pending. Local roles and ERP access were not activated.'
        );
    }
}
