<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AuthorizationModel;
use App\Models\CustomerSupport\PeopleBranchAccessModel;

/**
 * Brand Owner and Branch Admin scope for Customer Support people.
 * Stores Factor branch id references in customer_support only.
 * PHP 7.4.33 compatible.
 */
class BranchAdministrationService
{
    /** @var AuthorizationService */
    protected $authorization;

    /** @var AuthorizationModel */
    protected $model;

    /** @var PeopleBranchAccessModel */
    protected $branchAccess;

    public function __construct(AuthorizationService $authorization = null)
    {
        $this->authorization = $authorization ? $authorization : new AuthorizationService();
        $this->model = new AuthorizationModel();
        $this->branchAccess = new PeopleBranchAccessModel();
    }

    /**
     * @return array
     */
    public function actorScope()
    {
        $brandId = $this->authorization->getBrandId();
        $context = $this->authorization->getCurrentContext();
        $person = isset($context['person']) && is_array($context['person']) ? $context['person'] : null;
        $personId = $person && isset($person['id']) ? (int) $person['id'] : 0;
        $roleKeys = array();
        foreach (isset($context['roles']) && is_array($context['roles']) ? $context['roles'] : array() as $role) {
            if (!empty($role['role_key'])) {
                $roleKeys[] = strtolower((string) $role['role_key']);
            }
        }

        $companyWide = in_array('owner', $roleKeys, true)
            || in_array('support_admin', $roleKeys, true)
            || $this->authorization->can('permission.manage')
            || !empty($context['factor_owner_verified']);

        $branchIds = array();
        if ($personId > 0 && $this->branchAccess->isReady()) {
            $branchIds = $this->branchAccess->listBranchIdsForPerson($personId, $brandId);
        }

        return array(
            'support_brand_id' => $brandId,
            'person_id' => $personId,
            'company_wide' => $companyWide ? true : false,
            'branch_ids' => $branchIds,
            'is_branch_admin' => in_array('branch_admin', $roleKeys, true) && !$companyWide,
            'can_manage_roles' => $this->authorization->can('role.manage'),
            'can_manage_permissions' => $this->authorization->can('permission.manage')
        );
    }

    /**
     * Normalize a Factor BH… branch key for authority checks.
     *
     * @param mixed $branchId
     * @return string empty when not a verified Factor branch code
     */
    protected function factorBranchKey($branchId)
    {
        $bh = OrganizationId::normalizeBranch($branchId);
        if ($bh === '' || $bh === 'all') {
            return '';
        }
        return $bh;
    }

    /**
     * @param mixed $branchId Factor BH… code
     * @return bool
     */
    public function canManageBranch($branchId)
    {
        $bh = $this->factorBranchKey($branchId);
        $scope = $this->actorScope();
        if ($bh === '') {
            return !empty($scope['company_wide']);
        }
        if (!empty($scope['company_wide'])) {
            return true;
        }

        return in_array($bh, $scope['branch_ids'], true);
    }

    /**
     * @param mixed $branchId
     * @return void
     */
    public function requireManageBranch($branchId)
    {
        if (!$this->canManageBranch($branchId)) {
            throw new \RuntimeException('Access denied. That branch is outside your Customer Support authority.');
        }
    }

    /**
     * Verify a Factor BH… branch against the Factor catalog for the mapped BR….
     *
     * @param mixed $branchId BH…
     * @param int $brandId local CS workspace id (ignored when map has BR…)
     * @return array
     */
    public function requireFactorBranch($branchId, $brandId)
    {
        $bh = $this->factorBranchKey($branchId);
        if ($bh === '') {
            throw new \InvalidArgumentException('Select a valid Factor branch (BH…) for this brand.');
        }

        $brandCode = BrandContext::current()->getFactorBrandCode();
        if ($brandCode === '') {
            throw new \RuntimeException('A verified Factor BR company context is required for branch assignments.');
        }
        if ((int) $brandId !== (int) BrandContext::current()->getWorkspaceId()) {
            throw new \RuntimeException('Branch assignment workspace does not match the active workspace.');
        }

        $actor = (new FactorModuleAuthHttpClient())->currentFactorUserId();
        if ($actor <= 0) {
            throw new \RuntimeException('A trusted Factor session is required for branch assignment.');
        }
        $grant = (new FactorModuleAuthHttpClient())->checkModuleAccess($actor, $brandCode, $bh, 'customer_support');
        if (empty($grant['ok']) || empty($grant['allowed'])) {
            throw new \RuntimeException('Factor Customer Support access could not be verified for this branch.');
        }
        $branch = (new BranchResolver())->findById($bh);
        if (!is_array($branch) || OrganizationId::normalizeBrand(isset($branch['brand_id']) ? $branch['brand_id'] : '') !== $brandCode) {
            throw new \RuntimeException('The selected BH branch could not be verified for the active Factor BR company.');
        }
        return $branch;
    }

    /**
     * @param int $personId
     * @param int $branchId
     * @param bool $asBranchAdmin
     * @return array
     */
    public function assignPersonBranch($personId, $branchId, $asBranchAdmin = false)
    {
        if (!$this->authorization->can('role.manage')) {
            throw new \RuntimeException('Access denied. Missing Customer Support permission: role.manage.');
        }

        $scope = $this->actorScope();
        $brandId = (int) $scope['support_brand_id'];
        $personId = (int) $personId;
        $branchId = $this->factorBranchKey($branchId);
        $this->requireManageBranch($branchId);
        if (!empty($asBranchAdmin) && empty($scope['company_wide'])) {
            throw new \RuntimeException('Access denied. Only a Brand Owner or company administrator may appoint a Branch Admin.');
        }

        $person = $this->requireWorkspacePerson($brandId, $personId);
        $branch = $this->requireFactorBranch($branchId, $brandId);
        if (!$this->branchAccess->isReady()) {
            throw new \RuntimeException('Branch assignment tables are not installed.');
        }

        $accessId = $this->branchAccess->grantAccess($brandId, $personId, $branchId, true, $branchId);
        if (!$accessId) {
            throw new \RuntimeException('The branch assignment could not be saved.');
        }

        $assignment = null;
        if ($asBranchAdmin) {
            $role = $this->model->getRoleByKey('branch_admin', $brandId);
            if (!$role || empty($role['id'])) {
                throw new \RuntimeException('The Branch Admin role is not installed.');
            }
            $assignment = $this->model->assignRoleToPerson(
                $personId,
                (int) $role['id'],
                $brandId,
                $this->authorization->getCurrentActorId()
            );
            $db = \Config\CustomerSupport_Database::ci();
            if ($db->fieldExists('branch_id', 'cs_user_roles') && !empty($assignment['id'])) {
                $db->table('cs_user_roles')->where('id', (int) $assignment['id'])->update(array(
                    'branch_id' => $branchId,
                    'assignment_scope' => 'branch',
                    'updated_at' => date('Y-m-d H:i:s')
                ));
                $assignment['branch_id'] = $branchId;
                $assignment['assignment_scope'] = 'branch';
            }
        }

        $this->model->recordAccessAudit($brandId, $asBranchAdmin ? 'branch_admin.appointed' : 'employee.branch_assigned', 'person', $personId, array(
            'branch_id' => $branchId,
            'branch_name' => isset($branch['name']) ? (string) $branch['name'] : '',
            'access_id' => (int) $accessId
        ));

        return array(
            'person' => $person,
            'branch' => array(
                'id' => $branchId,
                'name' => isset($branch['name']) ? (string) $branch['name'] : ''
            ),
            'access_id' => (int) $accessId,
            'assignment' => $assignment,
            'message' => $asBranchAdmin
                ? 'Branch Admin responsibility was saved for the authorized branch.'
                : 'The employee was assigned to the authorized branch.'
        );
    }

    /**
     * @param int $personId
     * @param int $branchId
     * @return array
     */
    public function removePersonBranch($personId, $branchId)
    {
        if (!$this->authorization->can('role.manage')) {
            throw new \RuntimeException('Access denied. Missing Customer Support permission: role.manage.');
        }
        $scope = $this->actorScope();
        $brandId = (int) $scope['support_brand_id'];
        $personId = (int) $personId;
        $branchId = $this->factorBranchKey($branchId);
        $this->requireManageBranch($branchId);
        $this->requireWorkspacePerson($brandId, $personId);
        if (!$this->branchAccess->isReady()) {
            throw new \RuntimeException('Branch assignment tables are not installed.');
        }

        $now = date('Y-m-d H:i:s');
        $this->branchAccess->builder()
            ->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId))
            ->where('person_id', $personId)
            ->where('branch_id', $branchId)
            ->update(array(
                'status' => 'inactive',
                'updated_at' => $now
            ));

        $this->model->recordAccessAudit($brandId, 'employee.branch_removed', 'person', $personId, array(
            'branch_id' => $branchId
        ));

        return array(
            'removed' => true,
            'person_id' => $personId,
            'branch_id' => $branchId,
            'message' => 'The branch assignment was removed.'
        );
    }

    /**
     * People visible to the current actor.
     *
     * @param array $people
     * @return array
     */
    public function filterPeople(array $people)
    {
        $scope = $this->actorScope();
        if (!empty($scope['company_wide'])) {
            return $people;
        }
        $allowed = array();
        foreach ($scope['branch_ids'] as $branchId) {
            $key = $this->factorBranchKey($branchId);
            if ($key !== '') {
                $allowed[$key] = true;
            }
        }
        if (empty($allowed)) {
            return array();
        }

        $brandId = (int) $scope['support_brand_id'];
        $visiblePersonIds = array();
        foreach ($people as $person) {
            $personId = isset($person['id']) ? (int) $person['id'] : 0;
            if ($personId <= 0) {
                continue;
            }
            $branches = $this->branchAccess->listBranchIdsForPerson($personId, $brandId);
            foreach ($branches as $branchId) {
                $key = $this->factorBranchKey($branchId);
                if ($key !== '' && isset($allowed[$key])) {
                    $visiblePersonIds[$personId] = true;
                    break;
                }
            }
        }

        $filtered = array();
        foreach ($people as $person) {
            $personId = isset($person['id']) ? (int) $person['id'] : 0;
            if (isset($visiblePersonIds[$personId])) {
                $filtered[] = $person;
            }
        }

        return $filtered;
    }

    /**
     * @param array $invitations
     * @return array
     */
    public function filterInvitations(array $invitations)
    {
        $scope = $this->actorScope();
        if (!empty($scope['company_wide'])) {
            return $invitations;
        }
        $allowed = array();
        foreach ($scope['branch_ids'] as $branchId) {
            $key = $this->factorBranchKey($branchId);
            if ($key !== '') {
                $allowed[$key] = true;
            }
        }
        $filtered = array();
        foreach ($invitations as $invitation) {
            $branchId = $this->factorBranchKey(isset($invitation['branch_id']) ? $invitation['branch_id'] : '');
            if ($branchId !== '' && isset($allowed[$branchId])) {
                $filtered[] = $invitation;
            }
        }

        return $filtered;
    }

    /**
     * Validate a Factor BH… branch for pending invitations.
     *
     * @param mixed $branchId
     * @return string empty string for company-wide invitation
     */
    public function requireInvitationBranch($branchId)
    {
        $branchId = $this->factorBranchKey($branchId);
        $scope = $this->actorScope();
        $brandId = (int) $scope['support_brand_id'];
        if ($branchId === '') {
            if (empty($scope['company_wide'])) {
                throw new \InvalidArgumentException('Select an authorized branch for this employee invitation.');
            }
            return '';
        }

        $this->requireManageBranch($branchId);

        // A local Branch Admin assignment is not sufficient; every invitation
        // must recheck the actor's Factor grant for the requested BH branch.
        // A stored BH is not enough for a new invitation: Factor must verify it.
        $this->requireFactorBranch($branchId, $brandId);
        return $branchId;
    }

    /**
     * List currently verifiable KNOWN BH assignments, not an invented complete
     * Factor branch catalogue. Each result must pass live Factor module access.
     *
     * @return array
     */
    public function listManagedBranches()
    {
        $scope = $this->actorScope();
        $brandCode = BrandContext::current()->getFactorBrandCode();
        $verified = ($brandCode !== '');
        $branches = array();
        $missing = '';
        $actor = (new FactorModuleAuthHttpClient())->currentFactorUserId();
        if ($verified && $actor > 0) {
            $client = new FactorModuleAuthHttpClient();
            foreach ((new BranchResolver())->findByBrandId($brandCode, true) as $branch) {
                $bh = $this->factorBranchKey(isset($branch['id']) ? $branch['id'] : '');
                if ($bh === '' || (empty($scope['company_wide']) && !in_array($bh, $scope['branch_ids'], true))) {
                    continue;
                }
                $grant = $client->checkModuleAccess($actor, $brandCode, $bh, 'customer_support');
                if (empty($grant['ok']) || empty($grant['allowed'])) {
                    continue;
                }
                $branches[] = array(
                    'id' => $bh,
                    'name' => isset($branch['name']) ? (string) $branch['name'] : $bh,
                    'branch_code' => isset($branch['branch_code']) ? (string) $branch['branch_code'] : $bh
                );
            }
            if (!$branches) {
                $missing = 'No Factor-verified, module-authorized known BH branches are available. A complete branch-master list API is not exposed.';
            }
        } else {
            $missing = 'Factor BR context or authenticated session is unavailable; branch listing is denied.';
        }
        return array(
            'branches' => $branches,
            'source' => 'factor_verified_known_candidates',
            'missing_capability' => $missing,
            'organization' => array(
                'verified' => $verified,
                'factor_brand_code' => $brandCode !== '' ? $brandCode : null,
                'can_appoint_branch_admin' => $verified && !empty($scope['company_wide'])
            ),
            'scope' => $scope
        );
    }

    /**
     * @param int $brandId
     * @param int $personId
     * @return array
     */
    protected function requireWorkspacePerson($brandId, $personId)
    {
        $data = $this->model->getAccessControlData($brandId, array());
        foreach (isset($data['people']) && is_array($data['people']) ? $data['people'] : array() as $person) {
            if ((int) $person['id'] === (int) $personId) {
                return $person;
            }
        }
        throw new \RuntimeException('The selected person is not in this Customer Support workspace.');
    }
}
