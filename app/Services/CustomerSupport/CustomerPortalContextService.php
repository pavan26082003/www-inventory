<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\CustomerPortalIdentityModel;

/**
 * CustomerPortalContextService
 *
 * Build 10A explicit-mapping architecture.
 *
 * Authentication answers: "Who is this E-Factor user?"
 * Customer Support answers: "Which customer account(s) may this user access?"
 *
 * The portal NO LONGER depends on brand_id/current_brand_id from the main
 * E-Factor session.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerPortalContextService
{
    /** @var SupportWorkspaceService */
    protected $workspaceService;

    /** @var CustomerPortalIdentityModel */
    protected $identityModel;

    public function __construct()
    {
        $this->workspaceService = new SupportWorkspaceService();
        $this->identityModel = new CustomerPortalIdentityModel();
    }

    /**
     * Resolve the currently selected customer portal account.
     *
     * Rules:
     * - 0 mappings: deny portal access.
     * - 1 mapping: auto-select it.
     * - 2+ mappings: use the Customer Support selected mapping from session;
     *   otherwise require account selection.
     *
     * @param array $identity
     * @return array
     */
    public function resolve(array $identity)
    {
        $factorUserId = $this->requireFactorUserId($identity);
        $workspace = $this->activateSupportWorkspaceForUser($factorUserId);

        $accounts = $this->retainAuthorizedAccounts(
            $this->identityModel->getActiveIdentitiesForUser(
                $this->workspaceScopeId($workspace),
                $factorUserId
            )
        );

        if (empty($accounts)) {
            throw new \RuntimeException(
                'No Customer Support portal access is linked to this E-Factor account.'
            );
        }

        $selected = null;

        if (count($accounts) === 1) {
            $selected = $accounts[0];
        } else {
            $selectedIdentityId = (int) session()->get(
                'cs_customer_portal_identity_id'
            );

            if ($selectedIdentityId > 0) {
                foreach ($accounts as $account) {
                    if ((int) $account['id'] === $selectedIdentityId) {
                        $selected = $account;
                        break;
                    }
                }
            }

            if (!$selected) {
                throw new \RuntimeException(
                    'Choose a customer account before opening Customer Support.'
                );
            }
        }

        return $this->buildContext(
            $selected,
            $workspace,
            $factorUserId
        );
    }

    /**
     * List customer accounts linked to the authenticated E-Factor user.
     */
    public function listAccounts(array $identity)
    {
        $factorUserId = $this->requireFactorUserId($identity);
        $workspace = $this->activateSupportWorkspaceForUser($factorUserId);

        $rows = $this->retainAuthorizedAccounts(
            $this->identityModel->getActiveIdentitiesForUser(
                $this->workspaceScopeId($workspace),
                $factorUserId
            )
        );

        $selectedId = (int) session()->get(
            'cs_customer_portal_identity_id'
        );

        $accounts = array();

        foreach ($rows as $row) {
            $accounts[] = array(
                'identity_id' => (int) $row['id'],
                'customer_id' => (int) $row['customer_id'],
                'customer_company_id' => (int) $row['customer_company_id'],
                'factor_brand_id' => (int) $row['factor_brand_id'],
                'access_scope' => $this->normalizeScope($row['access_scope']),
                'customer_name' => isset($row['customer_name'])
                    ? $row['customer_name']
                    : null,
                'customer_email' => isset($row['customer_email'])
                    ? $row['customer_email']
                    : null,
                'company_name' => isset($row['company_name'])
                    ? $row['company_name']
                    : null,
                'company_code' => isset($row['company_code'])
                    ? $row['company_code']
                    : null,
                'selected' => $selectedId > 0
                    && $selectedId === (int) $row['id']
            );
        }

        return array(
            'accounts' => $accounts,
            'selected_identity_id' => $selectedId > 0
                ? $selectedId
                : null,
            'workspace_name' => isset($workspace['workspace_name'])
                ? $workspace['workspace_name']
                : null
        );
    }

    /**
     * Select one customer account for a user who has multiple mappings.
     */
    public function selectAccount(array $identity, $identityId)
    {
        $factorUserId = $this->requireFactorUserId($identity);
        $identityId = (int) $identityId;

        if ($identityId <= 0) {
            throw new \InvalidArgumentException(
                'A valid customer account is required.'
            );
        }

        $workspace = $this->activateSupportWorkspaceForUser($factorUserId);

        $mapping = $this->identityModel->getActiveIdentityByIdForUser(
            $this->workspaceScopeId($workspace),
            $factorUserId,
            $identityId
        );

        if (!$mapping) {
            throw new \RuntimeException(
                'The selected customer account is not available to this user.'
            );
        }
        $authorized = $this->retainAuthorizedAccounts(array($mapping));
        if (empty($authorized)) {
            throw new \RuntimeException(
                'The selected customer account is not available to this user.'
            );
        }
        $mapping = $authorized[0];

        session()->set(
            'cs_customer_portal_identity_id',
            (int) $mapping['id']
        );

        return $this->buildContext(
            $mapping,
            $workspace,
            $factorUserId
        );
    }

    /**
     * Clear only the selected outside-customer account. E-Factor login remains
     * untouched.
     */
    public function clearSelectedAccount()
    {
        session()->remove('cs_customer_portal_identity_id');
        session()->remove('cs_customer_id');
        session()->remove('cs_customer_company_id');
        session()->remove('cs_customer_factor_user_id');
        session()->remove('cs_customer_factor_brand_id');
        session()->remove('cs_customer_access_scope');
    }

    /**
     * A stored portal identity is not enough. The customer, company, and
     * current E-Factor membership must all still be active.
     *
     * @param array $rows
     * @return array
     */
    protected function retainAuthorizedAccounts(array $rows)
    {
        // Use CS-owned membership client (never invent FactorBrandMembershipService).
        $membership = new EfactorMembershipVerificationClient();
        $kept = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if (strcasecmp((string) (isset($row['customer_status']) ? $row['customer_status'] : ''), 'Active') !== 0) {
                continue;
            }
            if (strcasecmp((string) (isset($row['company_status']) ? $row['company_status'] : ''), 'Active') !== 0) {
                continue;
            }
            try {
                $result = $membership->verify(
                    isset($row['factor_user_id']) ? $row['factor_user_id'] : 0,
                    isset($row['factor_brand_id']) ? $row['factor_brand_id'] : 0
                );
            } catch (\Throwable $e) {
                continue;
            }
            $outcome = isset($result['outcome']) ? strtoupper((string) $result['outcome']) : '';
            $relationship = isset($result['relationship'])
                ? strtoupper((string) $result['relationship'])
                : (isset($result['member_type']) ? strtoupper((string) $result['member_type']) : '');
            $allowedRelationship = ($relationship === ''
                || $relationship === 'OWNER'
                || $relationship === 'MEMBER'
                || $relationship === 'USER');
            if ($outcome === 'VERIFIED' && $allowedRelationship) {
                $kept[] = $row;
            }
        }

        return $kept;
    }

    /**
     * Activate the Factor-authorized Customer Support workspace for portal scope.
     * Prefers BrandContext / session workspace; never uses is_default or numeric support_brand_id.
     */
    protected function activateSupportWorkspace()
    {
        return $this->activateSupportWorkspaceForUser('');
    }

    /**
     * Activate portal workspace for a Factor user.
     * Prefer session/BrandContext desk when it has mappings; otherwise the user's portal identity desk.
     *
     * @param string $factorUserId
     * @return array
     */
    protected function activateSupportWorkspaceForUser($factorUserId)
    {
        $factorUserId = trim((string) $factorUserId);
        $candidates = array();

        $existing = BrandContext::current()->getWorkspace();
        if (is_array($existing) && !empty($existing['id'])) {
            $candidates[] = (int) $existing['id'];
        }

        try {
            if (function_exists('session')) {
                $sessionWorkspaceId = (int) session()->get('cs_workspace_id');
                if ($sessionWorkspaceId > 0) {
                    $candidates[] = $sessionWorkspaceId;
                }
            }
        } catch (\Throwable $ignore) {
        }

        if ($factorUserId !== '') {
            $portalWorkspaceId = $this->identityModel->findActivePortalWorkspaceIdForUser($factorUserId);
            if ($portalWorkspaceId > 0) {
                $candidates[] = $portalWorkspaceId;
            }
        }

        $candidates = array_values(array_unique(array_filter($candidates)));
        foreach ($candidates as $workspaceId) {
            try {
                $workspace = $this->workspaceService->requireWorkspaceById($workspaceId);
            } catch (\Throwable $e) {
                continue;
            }
            $mode = isset($workspace['organization_mode']) ? (string) $workspace['organization_mode'] : '';
            if ($mode === 'fixture') {
                continue;
            }
            if ($factorUserId !== '') {
                $mapped = $this->identityModel->getActiveIdentitiesForUser($workspaceId, $factorUserId);
                if (empty($mapped)) {
                    continue;
                }
            }
            BrandContext::current()->activate($workspace);
            return $workspace;
        }

        // Single verified canonical desk when no portal mapping/session is available.
        $workspace = $this->workspaceService->requireDefaultWorkspace();
        BrandContext::current()->activate($workspace);

        return $workspace;
    }

    /**
     * Active workspace id (cs_support_workspaces.id). Build 52 retired support_brand_id.
     *
     * @param array $workspace
     * @return int
     */
    protected function workspaceScopeId(array $workspace)
    {
        $workspaceId = isset($workspace['id']) ? (int) $workspace['id'] : 0;
        if ($workspaceId <= 0) {
            throw new \RuntimeException(
                'Customer portal requires an active Customer Support workspace id.'
            );
        }

        return $workspaceId;
    }

    /**
     * Mapping workspace id (supports legacy support_brand_id key during dual-read).
     *
     * @param array $mapping
     * @return int
     */
    protected function mappingWorkspaceId(array $mapping)
    {
        if (isset($mapping['workspace_id']) && (int) $mapping['workspace_id'] > 0) {
            return (int) $mapping['workspace_id'];
        }
        if (isset($mapping['support_brand_id']) && (int) $mapping['support_brand_id'] > 0) {
            return (int) $mapping['support_brand_id'];
        }

        return 0;
    }

    /**
     * Build and persist the runtime context from an already-authorized mapping.
     */
    protected function buildContext(
        array $mapping,
        array $workspace,
        $factorUserId
    ) {
        $workspaceId = $this->workspaceScopeId($workspace);
        $mappingWorkspaceId = $this->mappingWorkspaceId($mapping);

        if ($mappingWorkspaceId !== $workspaceId) {
            throw new \RuntimeException(
                'Customer portal identity is not linked to the active support workspace.'
            );
        }

        $scope = $this->normalizeScope(
            isset($mapping['access_scope'])
                ? $mapping['access_scope']
                : 'OWN'
        );
        $assignedRole = isset($mapping['assigned_customer_role'])
            ? (string) $mapping['assigned_customer_role']
            : '';
        $roleService = new CustomerPortalRoleService();
        $effectiveRole = $roleService->effectiveRole(
            $factorUserId,
            isset($mapping['factor_brand_id']) ? $mapping['factor_brand_id'] : 0,
            $assignedRole
        );
        $sharedTickets = (new SettingsService())->get('portal', 'company_tickets', 1);
        $effectiveScope = $roleService->effectiveVisibility($scope, $effectiveRole, $sharedTickets);

        $context = array(
            'identity_mapping_id' => (int) $mapping['id'],
            'customer_id' => (int) $mapping['customer_id'],
            'customer_company_id' => (int) $mapping['customer_company_id'],
            'factor_user_id' => (string) $factorUserId,
            'factor_brand_id' => (int) $mapping['factor_brand_id'],
            'access_scope' => $scope,
            'assigned_customer_role' => $assignedRole === 'COMPANY_ADMIN' ? 'COMPANY_ADMIN' : 'CUSTOMER',
            'effective_role' => $effectiveRole,
            'effective_access_scope' => $effectiveScope,
            'workspace_id' => $workspaceId,
            'support_brand_id' => $workspaceId,
            'customer' => array(
                'id' => (int) $mapping['customer_id'],
                'name' => isset($mapping['customer_name'])
                    ? $mapping['customer_name']
                    : null,
                'email' => isset($mapping['customer_email'])
                    ? $mapping['customer_email']
                    : null,
                'phone' => isset($mapping['customer_phone'])
                    ? $mapping['customer_phone']
                    : null
            ),
            'company' => array(
                'id' => (int) $mapping['customer_company_id'],
                'company_code' => isset($mapping['company_code'])
                    ? $mapping['company_code']
                    : null,
                'name' => isset($mapping['company_name'])
                    ? $mapping['company_name']
                    : null,
                'email' => isset($mapping['company_email'])
                    ? $mapping['company_email']
                    : null,
                'phone' => isset($mapping['company_phone'])
                    ? $mapping['company_phone']
                    : null
            ),
            'workspace' => array(
                'id' => $workspaceId,
                'workspace_key' => isset($workspace['workspace_key'])
                    ? $workspace['workspace_key']
                    : null,
                'workspace_name' => isset($workspace['workspace_name'])
                    ? $workspace['workspace_name']
                    : null,
                'workspace_id' => $workspaceId,
                'support_brand_id' => $workspaceId
            )
        );

        session()->set(
            'cs_customer_portal_identity_id',
            (int) $mapping['id']
        );

        $this->persistSessionContext($context);
        $this->identityModel->touchLastLogin((int) $mapping['id']);

        return $context;
    }

    protected function requireFactorUserId(array $identity)
    {
        $factorUserId = isset($identity['factor_user_id'])
            ? trim((string) $identity['factor_user_id'])
            : '';

        if ($factorUserId === '') {
            throw new \RuntimeException(
                'Authenticated E-Factor user identity is unavailable.'
            );
        }

        return $factorUserId;
    }

    /**
     * Stored portal scope. BRANCH is not treated as COMPANY.
     *
     * portal.company_tickets later controls effective shared-ticket visibility
     * only. It must not rewrite a stored BRANCH or COMPANY identity back to OWN.
     */
    protected function normalizeScope($scope)
    {
        $scope = strtoupper(trim((string) $scope));

        return in_array($scope, array('OWN', 'BRANCH', 'COMPANY'), true)
            ? $scope
            : 'OWN';
    }

    /**
     * Persist server-derived portal context.
     */
    protected function persistSessionContext(array $context)
    {
        session()->set('cs_customer_id', (int) $context['customer_id']);
        session()->set(
            'cs_customer_company_id',
            (int) $context['customer_company_id']
        );
        session()->set(
            'cs_customer_factor_user_id',
            (string) $context['factor_user_id']
        );
        session()->set(
            'cs_customer_factor_brand_id',
            (int) $context['factor_brand_id']
        );
        session()->set(
            'cs_customer_access_scope',
            (string) $context['access_scope']
        );
    }
}
