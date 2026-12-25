<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AuthorizationModel;

/**
 * Central Customer Support Authorization Service.
 *
 * Authentication stays in eFactor/ERP.
 * This service resolves the authenticated identity into cs_people,
 * then applies RBAC permissions and ticket data scope.
 *
 * PHP 7.4.33 compatible.
 */
class AuthorizationService
{
    protected $model;
    protected $identity;
    protected $cachedContext;
    protected $cachedTicketScope;

    public function __construct(array $identity = array())
    {
        $this->model = new AuthorizationModel();
        $this->identity = $this->normalizeIdentity($identity);
        $this->cachedContext = null;
        $this->cachedTicketScope = null;
    }

    protected function normalizeIdentity(array $identity)
    {
        $session = session();

        $factorUserId = isset($identity['factor_user_id'])
            ? $identity['factor_user_id']
            : $session->get('factor_user_id');

        if ($factorUserId === null || $factorUserId === '') {
            $factorUserId = $session->get('user_id');
        }

        if ($factorUserId === null || $factorUserId === '') {
            $factorUserId = $session->get('login_user_id');
        }

        $erpUserId = isset($identity['erp_user_id'])
            ? $identity['erp_user_id']
            : $session->get('erp_user_id');

        $email = isset($identity['email'])
            ? $identity['email']
            : $session->get('email');

        if ($email === null || $email === '') {
            $email = $session->get('user_email');
        }

        if ($email === null || $email === '') {
            $email = $session->get('appuser');
        }

        $displayName = isset($identity['display_name'])
            ? $identity['display_name']
            : $session->get('user_name');

        if ($displayName === null || $displayName === '') {
            $displayName = $session->get('name');
        }

        return array(
            'factor_user_id' => trim((string) $factorUserId),
            'erp_user_id' => trim((string) $erpUserId),
            'email' => strtolower(trim((string) $email)),
            'display_name' => trim((string) $displayName)
        );
    }

    public function getIdentity()
    {
        return $this->identity;
    }

    public function getCurrentActorId()
    {
        if ($this->identity['factor_user_id'] !== '') {
            return $this->identity['factor_user_id'];
        }

        if ($this->identity['erp_user_id'] !== '') {
            return $this->identity['erp_user_id'];
        }

        return '';
    }

    public function getBrandId()
    {
        try {
            $brandId = BrandContext::current()->getBrandId();
            if ($brandId > 0) {
                return (int) $brandId;
            }
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support authorization brand resolve failed: ' . $e->getMessage()
            );
        }

        $brandId = BrandContext::current()->getBrandId();
        return $brandId ? (int) $brandId : 0;
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    public function isEnforcementActive()
    {
        if (!$this->isReady()) {
            return false;
        }

        $brandId = $this->getBrandId();

        if ($brandId <= 0) {
            return false;
        }

        return $this->model->hasAnyActiveUserRole($brandId);
    }

    /**
     * Effective Owner privileges require positive Factor brand ownership.
     * An ERP module grant alone never confers Owner.
     * Inconclusive verification fails closed (returns false).
     *
     * @param mixed $factorUserId
     * @param int $factorBrandId Factor brand under verification (never a CS support_brand_id unless a verified map says they are equal)
     * @return bool
     */
    protected function verifyFactorBrandOwner($factorUserId, $factorBrandId = 0)
    {
        $factorUserId = trim((string) $factorUserId);
        if ($factorUserId === '' || !ctype_digit($factorUserId)) {
            return false;
        }
        $brandCode = $this->resolveEntryFactorBrandCode();
        $factorBrandId = (int) $factorBrandId;
        if ($factorBrandId <= 0) {
            $factorBrandId = $this->resolveEntryFactorBrandId();
        }
        if ($brandCode === '' && $factorBrandId <= 0) {
            return false;
        }

        $brandArg = $brandCode !== '' ? $brandCode : $factorBrandId;
        $decision = (new ApplicationEntryService())->verifyFactorBrandOwner((int) $factorUserId, $brandArg, $factorBrandId);
        if (!empty($decision['inconclusive'])) {
            log_message('warning', 'CS Factor Owner check inconclusive: ' . (isset($decision['message']) ? $decision['message'] : ''));
            return false;
        }

        return !empty($decision['is_owner']);
    }

    /**
     * Factor brand id for ownership checks from the active workspace entry/map.
     *
     * @return int
     */
    protected function resolveEntryFactorBrandId()
    {
        try {
            $workspace = BrandContext::current()->getWorkspace();
        } catch (\Throwable $e) {
            $workspace = null;
        }
        if (!is_array($workspace)) {
            return 0;
        }
        if (!empty($workspace['entry']['factor_brand_id'])) {
            return (int) $workspace['entry']['factor_brand_id'];
        }
        $map = isset($workspace['company_map']) && is_array($workspace['company_map'])
            ? $workspace['company_map']
            : null;
        if (is_array($map) && isset($map['factor_brand_id']) && (int) $map['factor_brand_id'] > 0
            && isset($map['ownership_status']) && (string) $map['ownership_status'] === 'verified') {
            return (int) $map['factor_brand_id'];
        }
        // Historical / pending map: support_brand_id is a CS isolation key, not a Factor brand id.
        if (!empty($workspace['resolved_factor_brand_id'])) {
            return (int) $workspace['resolved_factor_brand_id'];
        }

        return 0;
    }

    /**
     * Canonical Factor brand code (BR…) from the active workspace map/entry.
     *
     * @return string
     */
    protected function resolveEntryFactorBrandCode()
    {
        try {
            $workspace = BrandContext::current()->getWorkspace();
        } catch (\Throwable $e) {
            $workspace = null;
        }
        if (!is_array($workspace)) {
            return '';
        }
        if (!empty($workspace['entry']['factor_brand_code'])) {
            $code = strtoupper(trim((string) $workspace['entry']['factor_brand_code']));
            if (preg_match('/^BR[A-Z0-9]+$/', $code)) {
                return $code;
            }
        }
        $map = isset($workspace['company_map']) && is_array($workspace['company_map'])
            ? $workspace['company_map']
            : null;
        $model = new \App\Models\CustomerSupport\SupportWorkspaceModel();

        return $model->factorBrandCodeFromMap($map);
    }

    /**
     * Persist the authenticated Factor Brand Owner as the local CS Owner for this workspace.
     * Idempotent. Never grants Owner from an ERP module row alone.
     *
     * @param int $factorBrandId
     * @return bool
     */
    public function ensureVerifiedFactorOwnerAssociation($factorBrandId = 0)
    {
        $factorId = $this->identity['factor_user_id'];
        if ($factorId === '' || !ctype_digit($factorId)) {
            throw new \RuntimeException('Authenticated Factor identity is required for Owner association.');
        }
        if ($this->model->hasDisabledFactorPerson($this->getBrandId(), $factorId)) {
            throw new \RuntimeException('This Factor identity is disabled for Customer Support.');
        }

        $factorBrandId = (int) $factorBrandId;
        if ($factorBrandId <= 0) {
            $factorBrandId = $this->resolveEntryFactorBrandId();
        }
        $ownerAlreadyConfirmed = false;
        try {
            $confirmedWorkspace = BrandContext::current()->getWorkspace();
            $ownerAlreadyConfirmed = is_array($confirmedWorkspace)
                && !empty($confirmedWorkspace['entry']['ensure_owner'])
                && isset($confirmedWorkspace['entry']['source'])
                && (string) $confirmedWorkspace['entry']['source'] === 'customer_support_entry';
        } catch (\Throwable $e) {
            $ownerAlreadyConfirmed = false;
        }
        if (!$ownerAlreadyConfirmed && !$this->verifyFactorBrandOwner($factorId, $factorBrandId)) {
            throw new \RuntimeException('Factor brand ownership was not verified for Owner association.');
        }

        $brandId = $this->getBrandId();
        if ($brandId <= 0) {
            throw new \RuntimeException('No Customer Support workspace brand is currently resolved.');
        }

        $person = $this->model->createBootstrapPerson(
            $brandId,
            $this->identity,
            $this->getCurrentActorId()
        );
        $person = $this->model->setPersonDirectoryAccess((int) $person['id'], 1, 'active');
        if (!$person) {
            throw new \RuntimeException('Customer Support Owner identity could not be saved for this workspace.');
        }
        $ownerRole = $this->model->getRoleByKey('owner', $brandId);
        if (!$ownerRole || empty($ownerRole['id'])) {
            throw new \RuntimeException('Owner role is not installed for this Customer Support workspace.');
        }
        // Canonical workspaces created without cloning system Owner permissions stay empty.
        $this->model->ensureOwnerRolePermissions((int) $ownerRole['id']);

        $roles = $this->model->getActiveRolesForPerson((int) $person['id'], $brandId);
        $hasOwner = false;
        foreach ($roles as $role) {
            if (isset($role['role_key']) && strtolower((string) $role['role_key']) === 'owner') {
                $hasOwner = true;
                break;
            }
        }
        $branchCode = '';
        try {
            $workspace = BrandContext::current()->getWorkspace();
            if (is_array($workspace) && !empty($workspace['entry']['factor_branch_id'])) {
                $branchCode = OrganizationId::normalizeBranch($workspace['entry']['factor_branch_id']);
                if ($branchCode === 'all') {
                    $branchCode = '';
                }
            }
        } catch (\Throwable $e) {
            $branchCode = '';
        }
        if ($branchCode === '') {
            throw new \RuntimeException('A verified Factor branch (BH…) is required before the Owner role can be saved.');
        }

        $this->model->changePrimaryRoleInScope(
            (int) $person['id'],
            (int) $ownerRole['id'],
            $brandId,
            $this->getCurrentActorId(),
            $branchCode
        );
        $assigned = !$hasOwner;
        $branchGrant = (new \App\Models\CustomerSupport\PeopleBranchAccessModel())->grantAccess(
            $brandId,
            (int) $person['id'],
            $branchCode,
            true,
            $branchCode
        );
        if ($branchGrant === false) {
            throw new \RuntimeException('Customer Support branch access could not be saved for the verified Factor branch.');
        }

        $this->cachedContext = null;
        $this->cachedTicketScope = null;
        // Emit audit only when the Owner assignment actually changed.
        if ($assigned) {
            $this->model->recordAccessAudit($brandId, 'owner.reconcile_assigned', 'person', (int) $person['id'], array(
                'factor_user_id' => $factorId,
                'factor_brand_id' => $factorBrandId,
                'factor_brand_code' => $this->resolveEntryFactorBrandCode()
            ));
        }

        return true;
    }

    /**
     * Remove stale automatic Owner role only when Factor positively confirms
     * the user is NOT the current brand owner for a verified BR… mapping.
     * Never removes Owner on inconclusive checks or historical desks without a brand code.
     * Preserves unrelated explicit roles. Never hardcodes a user id.
     *
     * @return array
     */
    public function reconcileStaleOwnerRole()
    {
        $brandId = $this->getBrandId();
        $factorId = isset($this->identity['factor_user_id']) ? trim((string) $this->identity['factor_user_id']) : '';
        if ($brandId <= 0 || $factorId === '' || !ctype_digit($factorId)) {
            return array('changed' => false, 'message' => 'No authenticated Factor identity to reconcile.');
        }

        $brandCode = $this->resolveEntryFactorBrandCode();
        $factorBrandId = $this->resolveEntryFactorBrandId();
        // Empty / unresolved Factor brand mapping is NEVER proof of ownership transfer.
        // Do not deactivate local Owner on historical / pending maps or API gaps.
        if ($brandCode === '') {
            return array(
                'changed' => false,
                'skipped' => true,
                'message' => 'Owner reconcile skipped: canonical Factor brand_id (BR…) is unresolved for this workspace.'
            );
        }

        $person = $this->model->resolvePerson($brandId, $factorId, '', '');
        if (!$person || empty($person['id'])) {
            return array('changed' => false, 'message' => 'No local person record for Owner reconcile.');
        }

        $brandArg = $brandCode !== '' ? $brandCode : $factorBrandId;
        $decision = (new ApplicationEntryService())->verifyFactorBrandOwner((int) $factorId, $brandArg, $factorBrandId);
        if (!empty($decision['inconclusive'])) {
            return array(
                'changed' => false,
                'skipped' => true,
                'inconclusive' => true,
                'message' => 'Owner reconcile skipped: Factor ownership could not be confirmed or denied.',
                'detail' => isset($decision['message']) ? (string) $decision['message'] : ''
            );
        }

        if (!empty($decision['is_owner'])) {
            $this->ensureVerifiedFactorOwnerAssociation($factorBrandId);
            return array('changed' => false, 'message' => 'Current Factor Brand Owner association confirmed.', 'is_owner' => true);
        }

        // Positive non-owner only — safe to remove automatic Owner privileges.
        $removed = $this->model->deactivateRoleKeyForPerson((int) $person['id'], $brandId, 'owner', $this->getCurrentActorId());
        if ($removed) {
            $this->model->recordAccessAudit($brandId, 'owner.reconcile_removed', 'person', (int) $person['id'], array(
                'factor_user_id' => $factorId,
                'factor_brand_code' => $brandCode,
                'reason' => 'not_current_factor_brand_owner'
            ));
            $this->cachedContext = null;
            $this->cachedTicketScope = null;
        }

        return array(
            'changed' => (bool) $removed,
            'message' => $removed
                ? 'Stale local Owner role removed after Factor ownership transfer.'
                : 'No local Owner role required removal.',
            'is_owner' => false
        );
    }

    public function getCurrentContext($refresh = false)
    {
        if (!$refresh && is_array($this->cachedContext)) {
            return $this->cachedContext;
        }

        $brandId = $this->getBrandId();
        $ready = $this->isReady();
        $enforcement = $ready && $brandId > 0
            ? $this->model->hasAnyActiveUserRole($brandId) : false;

        $context = array(
            'ready' => $ready,
            'enforcement_active' => $enforcement,
            'compatibility_mode' => $ready && $brandId > 0 && !$enforcement,
            'support_brand_id' => $brandId,
            'identity' => $this->identity,
            'person' => null,
            'roles' => array(),
            'role_ids' => array(),
            'permissions' => array(),
            'permission_map' => array(),
            'erp_owner_verified' => false
        );
        if (!$ready || $brandId <= 0) {
            $this->cachedContext = $context;
            return $context;
        }

        $person = $this->model->resolvePerson(
            $brandId,
            $this->identity['factor_user_id'],
            $this->identity['erp_user_id'],
            $this->identity['email']
        );
        $context['person'] = $person;

        $factorId = $this->identity['factor_user_id'];
        if ($factorId !== ''
            && !$this->model->hasDisabledFactorPerson($brandId, $factorId)
            && $this->verifyFactorBrandOwner($factorId)) {
            $ownerRole = $this->model->getRoleByKey('owner', $brandId);
            if ($ownerRole && !empty($ownerRole['id'])) {
                if (!$person) {
                    $person = $this->model->createBootstrapPerson(
                        $brandId,
                        $this->identity,
                        $this->getCurrentActorId()
                    );
                    $context['person'] = $person;
                }
                if ($person && !empty($person['id'])) {
                    $context['factor_owner_verified'] = true;
                    $context['erp_owner_verified'] = true; // legacy UI key
                    $context['effective_erp_owner_role'] = $ownerRole;
                }
            }
        }

        if ($person) {
            $roles = $this->model->getActiveRolesForPerson((int) $person['id'], $brandId);
            $roleIds = array();
            foreach ($roles as $role) {
                if (!empty($role['role_id'])) {
                    $roleIds[] = (int) $role['role_id'];
                }
            }

            if (!empty($context['erp_owner_verified'])) {
                $role = $context['effective_erp_owner_role'];
                $roleIds[] = (int) $role['id'];
                $roles[] = array(
                    'user_role_id' => null,
                    'assignment_brand_id' => $brandId,
                    'person_id' => (int) $person['id'],
                    'role_id' => (int) $role['id'],
                    'assignment_status' => 'Verified ERP Owner (request-scoped)',
                    'role_key' => 'owner',
                    'role_name' => 'Owner',
                    'description' => 'Effective permissions from verified ERP Owner',
                    'is_system' => 1,
                    'role_brand_id' => isset($role['workspace_id']) ? $role['workspace_id'] : null
                );
            }

            $roleIds = array_values(array_unique($roleIds));
            $permissions = $this->model->getPermissionsForRoleIds($roleIds);
            $permissionMap = array();
            foreach ($permissions as $permission) {
                if (!empty($permission['permission_key'])) {
                    $permissionMap[(string) $permission['permission_key']] = true;
                }
            }
            $context['roles'] = $roles;
            $context['role_ids'] = $roleIds;
            $context['permissions'] = $permissions;
            $context['permission_map'] = $permissionMap;
        }

        $this->cachedContext = $context;
        return $context;
    }

    public function can($permissionKey)
    {
        $permissionKey = trim((string) $permissionKey);

        if ($permissionKey === '') {
            return false;
        }

        $context = $this->getCurrentContext();

        /*
         * One-time compatibility/bootstrap mode.
         * As soon as the first active user-role assignment exists,
         * permission enforcement becomes strict.
         */
        if (!empty($context['compatibility_mode'])) {
            return true;
        }

        return isset($context['permission_map'][$permissionKey]);
    }

    public function requirePermission($permissionKey)
    {
        if (!$this->can($permissionKey)) {
            throw new \RuntimeException(
                'Access denied. Missing Customer Support permission: '
                . trim((string) $permissionKey)
                . '.'
            );
        }

        return true;
    }

    public function getPermissionMap()
    {
        $context = $this->getCurrentContext();

        if (!empty($context['compatibility_mode'])) {
            return array('__all__' => true);
        }

        return isset($context['permission_map']) && is_array($context['permission_map'])
            ? $context['permission_map']
            : array();
    }

    public function getTicketScopeContext()
    {
        if (is_array($this->cachedTicketScope)) {
            return $this->cachedTicketScope;
        }

        $context = $this->getCurrentContext();

        if (!empty($context['compatibility_mode'])) {
            $this->cachedTicketScope = array(
                'unrestricted_brand' => true,
                'person_id' => isset($context['person']['id']) ? (int) $context['person']['id'] : 0,
                'factor_user_id' => $this->getCurrentActorId(),
                'team_ids' => array(),
                'scope_types' => array('BRAND')
            );
            return $this->cachedTicketScope;
        }

        if (empty($context['person']) || empty($context['role_ids'])) {
            $this->cachedTicketScope = array(
                'unrestricted_brand' => false,
                'person_id' => 0,
                'factor_user_id' => $this->getCurrentActorId(),
                'team_ids' => array(),
                'scope_types' => array()
            );
            return $this->cachedTicketScope;
        }

        $personId = (int) $context['person']['id'];
        $brandId = (int) $context['support_brand_id'];

        $rows = $this->model->getRoleDataScopes($context['role_ids'], 'ticket');
        $grants = $this->model->getUserScopeGrants($personId, $brandId, 'ticket');

        $scopeTypes = array();
        $selectedTeamIds = array();

        foreach (array_merge($rows, $grants) as $row) {
            $scopeType = strtoupper(trim((string) (isset($row['scope_type']) ? $row['scope_type'] : '')));

            if ($scopeType === '') {
                continue;
            }

            $scopeTypes[] = $scopeType;

            if ($scopeType === 'SELECTED_TEAM' && !empty($row['scope_reference_id'])) {
                $selectedTeamIds[] = (int) $row['scope_reference_id'];
            }
        }

        $scopeTypes = array_values(array_unique($scopeTypes));

        /*
         * Build 09 hardening:
         * authorization is always tenant/brand bounded. Legacy ALL grants
         * therefore normalize to BRAND instead of implying cross-brand access.
         */
        if (in_array('ALL', $scopeTypes, true)) {
            $scopeTypes = array_values(
                array_unique(
                    array_merge(
                        array_diff($scopeTypes, array('ALL')),
                        array('BRAND')
                    )
                )
            );
        }

        $teamIds = array();

        if (in_array('TEAM', $scopeTypes, true)) {
            $teamIds = $this->model->getTeamIdsForPerson($personId, $brandId);
        }

        $teamIds = array_values(array_unique(array_merge($teamIds, $selectedTeamIds)));

        $this->cachedTicketScope = array(
            'unrestricted_brand' => in_array('BRAND', $scopeTypes, true),
            'person_id' => $personId,
            'factor_user_id' => $this->getCurrentActorId(),
            'team_ids' => $teamIds,
            'scope_types' => $scopeTypes
        );

        return $this->cachedTicketScope;
    }

    public function canAccessTicket($ticketNumber)
    {
        if (!$this->can('ticket.view')) {
            return false;
        }

        $brandId = $this->getBrandId();

        if ($brandId <= 0) {
            return false;
        }

        $row = $this->model->getTicketAccessRow($ticketNumber, $brandId);

        if (!$row) {
            return false;
        }

        $scope = $this->getTicketScopeContext();

        if (!empty($scope['unrestricted_brand'])) {
            return true;
        }

        $scopeTypes = isset($scope['scope_types']) ? $scope['scope_types'] : array();
        $personId = isset($scope['person_id']) ? (int) $scope['person_id'] : 0;
        $factorUserId = isset($scope['factor_user_id']) ? trim((string) $scope['factor_user_id']) : '';
        $teamIds = isset($scope['team_ids']) && is_array($scope['team_ids']) ? $scope['team_ids'] : array();

        if (
            in_array('ASSIGNED', $scopeTypes, true)
            && $personId > 0
            && (int) $row['assigned_person_id'] === $personId
        ) {
            return true;
        }

        if (
            in_array('OWN', $scopeTypes, true)
            && $factorUserId !== ''
            && (string) $row['created_by_id'] === $factorUserId
        ) {
            return true;
        }

        if (
            !empty($teamIds)
            && !empty($row['team_id'])
            && in_array((int) $row['team_id'], array_map('intval', $teamIds), true)
        ) {
            return true;
        }

        return false;
    }

    public function bootstrapCurrentUserAsOwner()
    {
        if ($this->isEnforcementActive()) {
            throw new \RuntimeException(
                'Authorization is already active. Bootstrap Owner can only be used before the first user-role assignment.'
            );
        }

        $brandId = $this->getBrandId();

        if ($brandId <= 0) {
            throw new \RuntimeException('No Customer Support brand is currently resolved.');
        }

        if (
            $this->identity['factor_user_id'] === ''
            && $this->identity['erp_user_id'] === ''
            && $this->identity['email'] === ''
        ) {
            throw new \RuntimeException('The current authenticated identity could not be resolved for bootstrap.');
        }

        $person = $this->model->createBootstrapPerson(
            $brandId,
            $this->identity,
            $this->getCurrentActorId()
        );

        $ownerRole = $this->model->getRoleByKey('owner', $brandId);

        if (!$ownerRole) {
            throw new \RuntimeException('Owner role is not installed. Run the Build 09 authorization SQL first.');
        }

        $this->model->assignRoleToPerson(
            (int) $person['id'],
            (int) $ownerRole['id'],
            $brandId,
            $this->getCurrentActorId()
        );

        $this->cachedContext = null;

        return true;
    }

    public function getUiContext()
    {
        $context = $this->getCurrentContext();

        return array(
            'ready' => !empty($context['ready']),
            'enforcement_active' => !empty($context['enforcement_active']),
            'compatibility_mode' => !empty($context['compatibility_mode']),
            'person' => isset($context['person']) ? $context['person'] : null,
            'roles' => isset($context['roles']) ? $context['roles'] : array(),
            'permissions' => $this->getPermissionMap(),
            'ticket_scope' => $this->getTicketScopeContext(),
            'identity' => $this->identity,
            'erp_owner_verified' => !empty($context['erp_owner_verified'])
        );
    }
}
