<?php

namespace App\Services\APIGuide;

use App\Models\APIGuide\APIGuideUserModel;
use App\Models\APIGuide\APIGuideCatalogModel;
use App\Models\APIGuide\APIGuideDeveloperRoleModel;
use App\Models\APIGuide\APIGuideDeveloperModuleAccessModel;
use App\Models\APIGuide\APIGuideAdminTeamModel;

/**
 * Builds the real API Guide access context.
 *
 * Authentication remains the existing trusted E-Factor session/handoff.
 * Module entry authorization order (Factor HTTP APIs):
 *   1) Factor identity  2) brand membership  3) branch scope
 *   4) active user_module_access grant for module_key=api_guide
 *   5) local ag_users role/permissions for dashboard selection
 *
 * Factor is the authority for identity, membership, ownership and module grants.
 * api_guide_db stores local roles, employee workflow and operational data.
 * ERP is not used for API Guide entry, identity, membership or module grants.
 *
 * Final visibility rule:
 * - API Guide audiences are Customer, Developer and Admin only
 * - Users = common/platform API group (catalogue content, not an audience)
 * - Customer Owner and Customer Developer require an active Control Center
 *   software subscription, loaded by API Guide through the existing
 *   check-module-entitlement HTTP API
 * - Admin, Lead Developer and Junior Developer read the published
 *   api_guide_db catalogue and do not call that subscription API
 * - A subscription never replaces a Factor grant; a grant never replaces a subscription
 * - Platform Admin catalogue management stays local-role based
 * - Company Owner is not a free pass for unsubscribed software
 * - business API execution permissions remain independent
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideAccessService
{
    protected $users;
    protected $catalog;
    /** @var APIGuideDeveloperRoleModel */
    protected $developerRoles;
    /** @var APIGuideDeveloperModuleAccessModel */
    protected $developerModuleAccess;
    /** @var APIGuideSoftwareHierarchy|null */
    protected $hierarchy;
    /** @var APIGuideSubscriptionVisibilityService|null */
    protected $subscriptionVisibility;

    /** Shown when catalogue software is outside the caller's effective assignment. */
    const DOCUMENTATION_DENIED_MESSAGE = 'This API is not included in your assigned API Guide software access.';

    /** Final assignable Developer Role dropdown keys. */
    const ASSIGNABLE_DEVELOPER_ROLE_KEYS = array(
        'lead_developer',
        'junior_developer',
    );

    /**
     * Historical keys that keep Lead-style all-software Manage Catalogue
     * until Admin reassigns to Lead/Junior. Not shown in the dropdown.
     */
    const LEGACY_LEAD_DEVELOPER_ROLE_KEYS = array(
        'technical_lead',
        'senior_developer',
        'api_developer',
    );

    public function __construct()
    {
        $this->users = new APIGuideUserModel();
        $this->catalog = new APIGuideCatalogModel();
        $this->developerRoles = new APIGuideDeveloperRoleModel();
        $this->developerModuleAccess = new APIGuideDeveloperModuleAccessModel();
        $this->hierarchy = null;
        $this->subscriptionVisibility = null;
    }

    /**
     * Documentation modules assigned on the Admin team record.
     * Used when the junior assignment table has not been filled yet.
     *
     * @param int $childUserId
     * @return int[]
     */
    protected function adminTeamDocumentationIds($childUserId)
    {
        $childUserId = (int) $childUserId;
        if ($childUserId <= 0) {
            return array();
        }

        $team = new APIGuideAdminTeamModel();
        $member = $team->findByChildUserId($childUserId);
        if (empty($member['id'])) {
            return array();
        }

        $ids = array();
        foreach ($team->softwareAssignments((int) $member['id']) as $row) {
            $moduleId = (int) ($row['module_id'] ?? 0);
            if ($moduleId > 0) {
                $ids[$moduleId] = $moduleId;
            }
        }

        return array_values($ids);
    }

    protected function hierarchy()
    {
        if (!$this->hierarchy instanceof APIGuideSoftwareHierarchy) {
            $this->hierarchy = new APIGuideSoftwareHierarchy();
        }

        return $this->hierarchy;
    }

    /**
     * @return APIGuideSubscriptionVisibilityService
     */
    protected function subscriptionVisibility()
    {
        if (!$this->subscriptionVisibility instanceof APIGuideSubscriptionVisibilityService) {
            $this->subscriptionVisibility = new APIGuideSubscriptionVisibilityService();
        }

        return $this->subscriptionVisibility;
    }

    /**
     * Test/harness hook: inject subscription visibility (e.g. mock provider).
     *
     * @param APIGuideSubscriptionVisibilityService $service
     * @return void
     */
    public function setSubscriptionVisibilityService(APIGuideSubscriptionVisibilityService $service)
    {
        $this->subscriptionVisibility = $service;
    }

    public function buildContext($mainUserId, $email, $brandHintId, $branchHintId, array $loginProfile = array(), $explicitBrand = false)
    {
        $mainUserId = (int) $mainUserId;
        $email = trim((string) $email);
        $brandHintId = trim((string) $brandHintId);
        $branchHintId = trim((string) $branchHintId);

        $context = array(
            'authenticated' => false,
            'can_access_api_guide' => false,
            'can_manage_api_guide' => false,
            'is_api_guide_editor' => false,
            'main_user_id' => $mainUserId,
            'erp_user_id' => 0,
            'api_guide_user_id' => 0,
            'api_guide_user' => array(),
            'brand_id' => '',
            'branch_id' => '',
            'brand_name' => '',
            'brand_code' => '',
            'display_name' => 'E-Factor User',
            'email' => $email,
            'mobile' => '',
            'profile_photo_path' => '',
            'portal_access' => array(),
            'portal_permissions' => array(),
            'active_module_keys' => array(),
            'subscription_state' => array(),
            'customer_subscription_keys' => array(),
            'subscription_provider_ok' => false,
            'subscription_level' => APIGuideSubscriptionVisibilityService::LEVEL_UNKNOWN,
            'subscription_granular_enabled' => false,
            'subscription_submodule_map' => array(),
            'subscription_message' => '',
            'customer_module_access' => array(),
            'customer_module_access_configured' => false,
            'developer_module_ids' => array(),
            'developer_catalogue_scope' => 'none',
            'api_guide_access_type' => '',
            'is_company_owner' => false,
            'is_erp_owner' => false,
            'factor_access_level' => '',
            'permissions' => array(),
            'message' => '',
        );

        if ($mainUserId <= 0) {
            $context['message'] = 'Missing E-Factor authenticated user.';
            return $context;
        }

        /*
         * The server session user id is the only login identity.
         * An email address is not used to select a different account.
         */
        $context['authenticated'] = true;
        $context['erp_user_id'] = $mainUserId;

        $identity = $this->confirmSessionFactorIdentity($mainUserId);
        if ($identity['state'] !== 'ok') {
            $context['can_access_api_guide'] = false;
            $context['message'] = $this->factorIdentityDenialMessage($identity['state']);
            return $context;
        }

        $profileSource = is_array($identity['user'] ?? null) ? $identity['user'] : array();

        $factorAuth = new APIGuideFactorAuthorizationClient();
        $grantList = $factorAuth->listActiveApiGuideGrants($mainUserId);
        if (!empty($grantList['unavailable'])) {
            $context['can_access_api_guide'] = false;
            $context['message'] = 'API Guide cannot confirm Factor module access right now.';
            return $context;
        }

        $authCorrelationId = $this->newAuthCorrelationId($mainUserId);
        $brandRows = is_array($grantList['grants'] ?? null) ? $grantList['grants'] : array();
        $selected = array();
        $companyDenied = '';
        if (!empty($brandRows)) {
            $selected = $this->selectAuthorizedBrandRow(
                $brandRows,
                $brandHintId,
                $branchHintId,
                (bool) $explicitBrand
            );
            $brandId = trim((string) ($selected['brand_id'] ?? ''));
            $branchId = trim((string) ($selected['branch_id'] ?? ''));
            if ($brandId === '' && ($brandHintId !== '' || $branchHintId !== '')) {
                $companyDenied = 'The selected company or branch is not authorized for this account.';
            } elseif ($brandId === '') {
                $companyDenied = 'This account has no authorized Factor api_guide grant.';
            }
        } else {
            $brandId = '';
            $branchId = '';
            // Do not invent company scope from a stale session hint when Factor
            // returned no api_guide grant rows. Hint-only fallback caused false
            // "membership missing" denials against the wrong brand.
            $companyDenied = 'Factor has not granted this account access to API Guide.';
        }

        // Factor membership/module-access reject literal brand-wide tokens as
        // branch IDs. Keep grant scope for selection, send '' on Factor calls.
        $grantBranchRaw = $branchId;
        $factorBranchId = $this->factorBranchIdForApi($branchId);

        $context['brand_id'] = $brandId;
        $context['branch_id'] = $factorBranchId;
        $context['brand_name'] = (string) ($selected['brand_name'] ?? '');
        $context['brand_code'] = (string) ($selected['brand_code'] ?? $brandId);
        $context['factor_access_level'] = strtolower(trim((string) ($selected['access_level'] ?? '')));

        $context['display_name'] = $this->displayName($profileSource);
        $context['email'] = $this->email($profileSource);
        $context['mobile'] = trim((string) ($profileSource['mobile'] ?? ($profileSource['phone'] ?? '')));
        $context['profile_photo_path'] = (string) ($profileSource['profile_photo_path'] ?? '');

        /*
         * Factor user_module_access (via HTTP module-access/check) is required
         * before local ag_users profile sync or local role permissions.
         */
        if ($brandId === '') {
            $context['message'] = $companyDenied !== ''
                ? $companyDenied
                : 'This account has no authorized Factor api_guide grant.';
            $this->logAuthDecision($authCorrelationId, $mainUserId, $brandHintId, $branchHintId, array(
                'identity' => 'ok',
                'grants' => count($brandRows),
                'membership' => 'skipped',
                'module_access' => 'skipped',
                'local_user' => 'skipped',
                'denial' => $context['message'],
                'http_status' => 403,
            ));
            return $context;
        }

        $membershipStarted = microtime(true);
        $membership = $factorAuth->membershipCheck($mainUserId, $brandId, $factorBranchId);
        $membershipMs = (int) round((microtime(true) - $membershipStarted) * 1000);
        if (empty($membership['http_ok']) && empty($membership['api_available'])) {
            $context['message'] = 'API Guide cannot confirm Factor brand membership right now.';
            $this->logAuthDecision($authCorrelationId, $mainUserId, $brandId, $factorBranchId, array(
                'identity' => 'ok',
                'grants' => count($brandRows),
                'membership' => 'unavailable',
                'membership_ms' => $membershipMs,
                'module_access' => 'skipped',
                'local_user' => 'skipped',
                'denial' => $context['message'],
                'http_status' => 403,
            ));
            return $context;
        }
        $membershipData = is_array($membership['data'] ?? null) ? $membership['data'] : array();
        if (empty($membershipData['belongs'])) {
            $rel = strtolower(trim((string) ($membershipData['relationship'] ?? 'none')));
            if ($factorBranchId !== '' && $rel !== 'none') {
                $context['message'] = 'Factor branch authorization mismatch for the selected company.';
            } else {
                $context['message'] = 'Factor brand membership is missing for this account.';
            }
            $this->logAuthDecision($authCorrelationId, $mainUserId, $brandId, $factorBranchId, array(
                'identity' => 'ok',
                'grants' => count($brandRows),
                'membership' => 'denied:' . $rel,
                'membership_ms' => $membershipMs,
                'module_access' => 'skipped',
                'local_user' => 'skipped',
                'grant_branch' => $grantBranchRaw,
                'denial' => $context['message'],
                'http_status' => 403,
            ));
            return $context;
        }
        if (!empty($membershipData['brand_id'])) {
            $brandId = strtoupper(trim((string) $membershipData['brand_id']));
            $context['brand_id'] = $brandId;
            $context['brand_code'] = $brandId;
        }
        if (!empty($membershipData['branch']['id'])) {
            $factorBranchId = trim((string) $membershipData['branch']['id']);
            $branchId = $factorBranchId;
            $context['branch_id'] = $factorBranchId;
        } elseif ($factorBranchId !== '' && empty($membershipData['branch']['id'])) {
            $context['message'] = 'Factor branch authorization mismatch for the selected company.';
            $this->logAuthDecision($authCorrelationId, $mainUserId, $brandId, $factorBranchId, array(
                'identity' => 'ok',
                'grants' => count($brandRows),
                'membership' => 'branch_mismatch',
                'membership_ms' => $membershipMs,
                'module_access' => 'skipped',
                'local_user' => 'skipped',
                'denial' => $context['message'],
                'http_status' => 403,
            ));
            return $context;
        } else {
            // Brand-wide / blank grant: do not invent a branch id.
            $branchId = '';
            $context['branch_id'] = '';
        }

        // Module check runs after membership so branch remapping is applied.
        $moduleStarted = microtime(true);
        $moduleCheck = $factorAuth->moduleAccessCheck($mainUserId, $brandId, $factorBranchId, 'api_guide');
        $moduleMs = (int) round((microtime(true) - $moduleStarted) * 1000);
        if (empty($moduleCheck['http_ok']) && empty($moduleCheck['api_available'])) {
            $context['message'] = 'API Guide cannot confirm Factor module access right now.';
            $this->logAuthDecision($authCorrelationId, $mainUserId, $brandId, $factorBranchId, array(
                'identity' => 'ok',
                'grants' => count($brandRows),
                'membership' => 'ok',
                'membership_ms' => $membershipMs,
                'module_access' => 'unavailable',
                'module_ms' => $moduleMs,
                'local_user' => 'skipped',
                'denial' => $context['message'],
                'http_status' => 403,
            ));
            return $context;
        }
        $moduleData = is_array($moduleCheck['data'] ?? null) ? $moduleCheck['data'] : array();
        if (empty($moduleData['allowed'])) {
            $reason = strtolower(trim((string) ($moduleData['denial_reason'] ?? '')));
            $msg = trim((string) ($moduleData['message'] ?? ''));
            if ($reason === 'access_denied_factor_branch_mismatch' || $reason === 'access_denied_module_branch_mismatch') {
                $context['message'] = $msg !== ''
                    ? $msg
                    : 'Factor branch scope does not match the api_guide grant.';
            } elseif ($reason === 'access_denied_module_grant_inactive') {
                $context['message'] = 'The Factor api_guide grant is inactive.';
            } elseif ($reason === 'access_denied_module_grant_missing') {
                $context['message'] = 'Factor has not granted this account access to API Guide for the selected company/branch.';
            } elseif ($reason === 'access_denied_brand_entitlement_missing') {
                $context['message'] = $msg !== ''
                    ? $msg
                    : 'The selected company is not entitled to API Guide.';
            } else {
                $context['message'] = $msg !== ''
                    ? $msg
                    : 'Factor has not granted this account access to API Guide for the selected company/branch.';
            }
            $this->logAuthDecision($authCorrelationId, $mainUserId, $brandId, $factorBranchId, array(
                'identity' => 'ok',
                'grants' => count($brandRows),
                'membership' => 'ok',
                'membership_ms' => $membershipMs,
                'module_access' => 'denied:' . ($reason !== '' ? $reason : 'unknown'),
                'module_ms' => $moduleMs,
                'grant_branch' => $grantBranchRaw,
                'local_user' => 'skipped',
                'denial' => $context['message'],
                'http_status' => 403,
            ));
            return $context;
        }

        if (!empty($moduleData['branch_id']) && !$this->isFactorBrandWideBranch($moduleData['branch_id'])) {
            $branchId = trim((string) $moduleData['branch_id']);
            $factorBranchId = $branchId;
            $context['branch_id'] = $branchId;
        }
        if (!empty($moduleData['access']['access_level'])) {
            $context['factor_access_level'] = strtolower(trim((string) $moduleData['access']['access_level']));
        }

        $moduleKeys = array('api_guide');
        foreach ((array) ($membershipData['modules'] ?? array()) as $moduleKey) {
            $moduleKey = strtolower(trim((string) $moduleKey));
            if ($moduleKey !== '' && !in_array($moduleKey, $moduleKeys, true)) {
                $moduleKeys[] = $moduleKey;
            }
        }
        $context['active_module_keys'] = $moduleKeys;
        $context['portal_access'] = is_array($moduleData['access'] ?? null) ? $moduleData['access'] : array();
        $context['portal_permissions'] = array();
        $permissionLookupFailed = false;

        $ownership = $factorAuth->ownershipCheck($mainUserId, $brandId);
        $ownershipData = is_array($ownership['data'] ?? null) ? $ownership['data'] : array();
        $isCompanyOwner = !empty($ownershipData['is_current_owner']);
        $context['is_company_owner'] = $isCompanyOwner;
        // Platform Admin role is unchanged. Owner authority is Factor ownership
        // and/or Factor grant access_level=owner for company management UI.
        $context['is_erp_owner'] = $isCompanyOwner
            || $context['factor_access_level'] === 'owner';

        $localProfile = array(
            'persist_company' => $brandId !== '',
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'first_name' => $profileSource['first_name'] ?? ($loginProfile['first_name'] ?? null),
            'last_name' => $profileSource['last_name'] ?? ($loginProfile['last_name'] ?? null),
            'display_name' => $context['display_name'],
            'email' => $context['email'],
            'mobile' => $context['mobile'],
            'profile_photo_path' => $context['profile_photo_path'],
        );

        try {
            $apiGuideUser = $this->users->syncLoggedInUser(
                $mainUserId,
                $localProfile
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide user profile sync failed: ' . $e->getMessage());
            $context['message'] = 'API Guide user profile table is not ready. Apply the ag_users database patch.';
            return $context;
        }

        if (empty($apiGuideUser)) {
            $context['message'] = 'API Guide user profile could not be resolved.';
            return $context;
        }

        if (strtolower((string) ($apiGuideUser['status'] ?? 'active')) !== 'active') {
            $context['message'] = 'API Guide access is inactive for this user.';
            return $context;
        }

        $role = strtolower(trim((string) ($apiGuideUser['role'] ?? 'customer')));
        if (!in_array($role, array('customer', 'developer', 'admin'), true)) {
            $role = 'customer';
        }

        $isTeamChild = false;
        $teamMember = array();
        $teamModel = new \App\Models\APIGuide\APIGuideCustomerTeamModel();
        if ($teamModel->tablesReady()) {
            $teamMember = $teamModel->findByChildUserId((int) ($apiGuideUser['id'] ?? 0));
            $isTeamChild = !empty($teamMember);
        }

        if (
            $isTeamChild
            && strtolower(trim((string) ($teamMember['status'] ?? ''))) !== 'active'
        ) {
            $context['can_access_api_guide'] = false;
            $context['message'] = 'This employee assignment is no longer active.';
            return $context;
        }

        // Local employee directory rows without a linked Factor identity never enter.
        if ($isTeamChild) {
            $linkedFactorId = (int) ($apiGuideUser['efactor_user_id'] ?? 0);
            $profile = $teamModel->profileByUser((int) ($apiGuideUser['id'] ?? 0));
            $identityStatus = strtolower(trim((string) ($profile['identity_status'] ?? '')));
            $pendingFactor = (int) ($profile['pending_factor_user_id'] ?? 0);
            if ($linkedFactorId <= 0 || $linkedFactorId !== $mainUserId) {
                $context['can_access_api_guide'] = false;
                $context['message'] = 'This employee must be verified in Factor before API Guide access is allowed.';
                return $context;
            }
            if ($pendingFactor > 0 && $linkedFactorId === $pendingFactor && $identityStatus !== 'verified') {
                $context['can_access_api_guide'] = false;
                $context['message'] = 'A provisional Factor identity is not sufficient for API Guide access.';
                return $context;
            }
            if (!in_array($identityStatus, array('verified', 'api_guide_access_pending'), true)) {
                $context['can_access_api_guide'] = false;
                $context['message'] = 'This employee is not verified for API Guide access yet.';
                return $context;
            }
            // api_guide_access_pending means confirmed locally but Factor grant
            // was not completed — Factor module-access/check above must already
            // have allowed; if we reached here with that status, require grant.
            if ($identityStatus === 'api_guide_access_pending') {
                $context['can_access_api_guide'] = false;
                $context['message'] = 'Software Access is Pending until Factor module access is assigned.';
                return $context;
            }
        }

        if ($role === 'customer' && !$isTeamChild && $brandId === '') {
            $context['can_access_api_guide'] = false;
            $context['message'] = $companyDenied !== ''
                ? $companyDenied
                : 'This account has no authorized company membership.';
            return $context;
        }

        if ($role === 'customer' && !empty($permissionLookupFailed)) {
            $context['can_access_api_guide'] = false;
            $context['message'] = 'API Guide cannot confirm permissions right now.';
            return $context;
        }

        // Preserve platform Admin / Developer / Customer roles. Company Owner
        // is Factor ownership + grant level — never replace admin with customer.
        $this->ensureCataloguePermissionsRegistered();
        $permissions = $this->permissionsForUser($role, $apiGuideUser);
        if (!empty($context['is_company_owner']) || $context['factor_access_level'] === 'owner') {
            $permissions = $this->applyCompanyOwnerPermissions($permissions, $role);
        }

        $context['api_guide_user_id'] = (int) ($apiGuideUser['id'] ?? 0);
        $context['api_guide_user'] = $apiGuideUser;
        $context['api_guide_access_type'] = $role;
        $context['permissions'] = $permissions;
        $context['can_access_api_guide'] = !empty($permissions['view_docs']);
        $context['can_manage_api_guide'] = !empty($permissions['manage_catalogue']);
        $context['is_api_guide_editor'] = !empty($permissions['manage_catalogue']);
        $context['developer_catalogue_scope'] = $this->developerCatalogueScope(
            $role,
            $apiGuideUser
        );
        $context['developer_module_ids'] = array();
        if ($role === 'developer') {
            $context['developer_module_ids'] = $this->developerModuleAccess
                ->getActiveModuleIdsForUser((int) ($apiGuideUser['id'] ?? 0));
            if (
                $context['developer_catalogue_scope'] === 'assigned'
                && empty($context['developer_module_ids'])
            ) {
                $context['developer_module_ids'] = $this->adminTeamDocumentationIds(
                    (int) ($apiGuideUser['id'] ?? 0)
                );
            }
        }

        /*
         * Control Center subscriptions apply only to Customer Owner and
         * Customer Developer. Admin, Lead Developer, and Junior Developer
         * read the published api_guide_db catalogue. A failed customer
         * list does not revoke the Factor api_guide entry grant.
         */
        if ($role === 'customer') {
            if ($brandId !== '') {
                try {
                    $context = $this->attachControlCenterSubscriptions(
                        $context,
                        $brandId,
                        $branchId
                    );
                } catch (\Throwable $e) {
                    log_message('error', 'API Guide Control Center subscription load failed.');
                    $context = $this->subscriptionVisibility()->applyProviderFailure(
                        $context,
                        'API Guide cannot confirm software subscriptions right now.'
                    );
                    $context['entitlement_state'] = 'unavailable';
                    $context['entitlement_discovery_complete'] = false;
                }
            } else {
                $context = $this->subscriptionVisibility()->applyProviderFailure(
                    $context,
                    'No brand scope for subscription checks.'
                );
                $context['entitlement_state'] = 'unavailable';
                $context['entitlement_discovery_complete'] = false;
            }
        } else {
            $context = $this->markStaffCatalogueIndependent($context);
        }

        // Local CMA projection is not Control Center authority. Keep fields
        // empty unless a future authorized CC submodule API fills them.
        $context['customer_module_access'] = array();
        $context['customer_module_access_configured'] = false;

        if (!empty($isTeamChild)) {
            $this->applyCustomerEmployeeScope($context, $apiGuideUser);
        }

        $context['message'] = 'OK';
        $this->logAuthDecision(
            isset($authCorrelationId) ? $authCorrelationId : $this->newAuthCorrelationId($mainUserId),
            $mainUserId,
            $brandId,
            isset($factorBranchId) ? $factorBranchId : $branchId,
            array(
                'identity' => 'ok',
                'grants' => isset($brandRows) ? count($brandRows) : 0,
                'membership' => 'ok',
                'membership_ms' => isset($membershipMs) ? $membershipMs : 0,
                'module_access' => 'allowed',
                'module_ms' => isset($moduleMs) ? $moduleMs : 0,
                'local_user' => (string) ((int) ($apiGuideUser['id'] ?? 0)) . ':' . $role,
                'denial' => '',
                'http_status' => 200,
            )
        );

        return $context;
    }

    /**
     * Confirm the session Factor id like Procurement/Sales: in-process Factor
     * first (no dms-secrets / HTTP identity key required). HTTP identity is a
     * secondary probe only when local Factor cannot answer.
     * A missing, different, inactive, or unconfirmed account is denied.
     * There is no ERP-active fallback when the provider is down.
     */
    protected function confirmSessionFactorIdentity($mainUserId)
    {
        $mainUserId = (int) $mainUserId;

        $local = $this->confirmSessionFactorIdentityLocal($mainUserId);
        if ($local['state'] === 'ok' || $local['state'] === 'inactive') {
            return $local;
        }

        try {
            $api = new APIGuideEfactorIdentityApiService();
            $lookup = $api->lookupUser('', $mainUserId, 0, '', '', '');
        } catch (\Throwable $e) {
            log_message('error', 'API Guide Factor identity lookup failed.');
            $lookup = array('api_available' => false);
        }

        if (!is_array($lookup)) {
            $lookup = array('api_available' => false);
        }

        $classified = $this->classifyFactorIdentity($mainUserId, $lookup);
        if ($classified['state'] === 'ok' || $classified['state'] === 'inactive') {
            return $classified;
        }

        if ($local['state'] === 'missing' || $classified['state'] === 'missing') {
            return $local['state'] === 'missing' ? $local : $classified;
        }

        log_message('error', 'API Guide Factor identity provider unavailable.');

        return $local['state'] !== 'unavailable' ? $local : $classified;
    }

    /**
     * Same-server Factor identity when the HTTP identity API key is missing.
     *
     * @param int $mainUserId
     * @return array{state:string,user:array}
     */
    protected function confirmSessionFactorIdentityLocal($mainUserId)
    {
        $mainUserId = (int) $mainUserId;
        if ($mainUserId <= 0) {
            return array('state' => 'missing', 'user' => array());
        }

        try {
            $gate = \App\Services\Factor\FactorModuleGate::lookup($mainUserId, '');
        } catch (\Throwable $e) {
            return array('state' => 'unavailable', 'user' => array());
        }

        if (empty($gate['api_available'])) {
            return array('state' => 'unavailable', 'user' => array());
        }

        $data = isset($gate['data']) && is_array($gate['data']) ? $gate['data'] : array();
        $lookup = array(
            'success' => !empty($gate['success']),
            'api_available' => true,
            'status_code' => 200,
            'message' => (string) ($gate['message'] ?? ''),
            'data' => $data,
            'source' => 'factor_identity_service',
        );

        return $this->classifyFactorIdentity($mainUserId, $lookup);
    }

    /**
     * Read the identity API and Main User API shapes without assuming status.
     *
     * Identity lookup data uses exists, account_exists, main_user_id and
     * account_status. The user API returns data.id and data.status.
     * A missing status is not treated as active.
     */
    protected function classifyFactorIdentity($sessionUserId, array $lookup)
    {
        $sessionUserId = (int) $sessionUserId;
        $empty = array('state' => 'unavailable', 'user' => array());

        if ($sessionUserId <= 0) {
            return array('state' => 'missing', 'user' => array());
        }

        if (array_key_exists('api_available', $lookup) && empty($lookup['api_available'])) {
            return $empty;
        }

        $statusCode = (int) ($lookup['status_code'] ?? 0);
        $message = strtolower(trim((string) ($lookup['message'] ?? '')));
        $data = isset($lookup['data']) && is_array($lookup['data'])
            ? $lookup['data']
            : array();

        if ($this->factorPayloadSaysMissing($data, $statusCode, $message)) {
            return array('state' => 'missing', 'user' => array());
        }

        $record = $this->factorUserRecord($lookup, $data);
        $returnedId = $this->factorRecordId($record);
        if ($returnedId <= 0) {
            if ($statusCode >= 500 || empty($lookup['success'])) {
                return $empty;
            }

            return array('state' => 'missing', 'user' => array());
        }

        if ($returnedId !== $sessionUserId) {
            return array('state' => 'mismatch', 'user' => array());
        }

        $user = array(
            'id' => $returnedId,
            'full_name' => trim((string) (
                $record['full_name']
                ?? $record['name']
                ?? $record['display_name']
                ?? ''
            )),
            'email' => trim((string) ($record['email'] ?? '')),
            'phone' => trim((string) (
                $record['phone']
                ?? $record['mobile']
                ?? ''
            )),
        );

        if (!$this->factorRecordIsActive($record)) {
            return array('state' => 'inactive', 'user' => $user);
        }

        return array('state' => 'ok', 'user' => $user);
    }

    protected function factorPayloadSaysMissing(array $data, $statusCode, $message)
    {
        if (array_key_exists('exists', $data) || array_key_exists('account_exists', $data)) {
            $exists = !empty($data['exists']) || !empty($data['account_exists']);
            if (!$exists) {
                return true;
            }
        }

        if ((int) $statusCode === 404) {
            return true;
        }

        if (strpos($message, 'not found') !== false || strpos($message, 'no efactor account') !== false) {
            return true;
        }

        return false;
    }

    protected function factorUserRecord(array $lookup, array $data)
    {
        if (isset($lookup['user']) && is_array($lookup['user']) && $this->factorRecordId($lookup['user']) > 0) {
            return $lookup['user'];
        }

        foreach (array('user', 'account', 'profile') as $key) {
            if (isset($data[$key]) && is_array($data[$key]) && $this->factorRecordId($data[$key]) > 0) {
                return $data[$key];
            }
        }

        return $data;
    }

    protected function factorRecordId(array $record)
    {
        foreach (array('main_user_id', 'id', 'user_id', 'factor_id') as $key) {
            if (!array_key_exists($key, $record)) {
                continue;
            }
            $id = (int) $record[$key];
            if ($id > 0) {
                return $id;
            }
        }

        return 0;
    }

    protected function factorRecordIsActive(array $record)
    {
        if (array_key_exists('deleted', $record) && !empty($record['deleted']) && (string) $record['deleted'] !== '0') {
            return false;
        }

        if (array_key_exists('disable_login', $record) && !empty($record['disable_login']) && (string) $record['disable_login'] !== '0') {
            return false;
        }

        $status = null;
        if (array_key_exists('account_status', $record)) {
            $status = strtolower(trim((string) $record['account_status']));
        } elseif (array_key_exists('status', $record)) {
            $status = strtolower(trim((string) $record['status']));
        }

        return $status === 'active';
    }

    protected function factorIdentityDenialMessage($state)
    {
        if ($state === 'mismatch') {
            return 'The signed-in Factor identity does not match this account.';
        }
        if ($state === 'inactive') {
            return 'This E-Factor account is inactive.';
        }
        if ($state === 'missing') {
            return 'No E-Factor account was found for this sign-in.';
        }

        return 'API Guide cannot confirm the Factor identity right now.';
    }

    /**
     * ERP id, identity source and external user id must all name this Factor user.
     */
    protected function erpUserMatchesFactorIdentity(array $erpUser, $factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        $erpId = (int) ($erpUser['id'] ?? 0);
        $status = strtolower(trim((string) ($erpUser['status'] ?? '')));

        // New ERP schema has no external_user_id or identity_source.
        // For its canonical-id records, require exact verified Factor ID
        // plus active ERP status; buildContext also matches the Factor API email.
        // Differing ERP IDs require an authoritative mapping API, not guessing.
        return $factorUserId > 0
            && $erpId === $factorUserId
            && $status === 'active';
    }

    protected function employeeCompanyIsAuthorized(array $parentContext, array $member)
    {
        $brandId = trim((string) ($member['brand_id'] ?? ''));
        $branchId = trim((string) ($member['branch_id'] ?? ''));
        if ($brandId === '' || $brandId !== trim((string) ($parentContext['brand_id'] ?? ''))) {
            return false;
        }
        if ($branchId !== '' && $branchId !== '0'
            && $branchId !== trim((string) ($parentContext['branch_id'] ?? ''))) {
            return false;
        }
        return true;
    }

    protected function overlayFactorProfile(array $erpUser, array $factorUser)
    {
        $name = trim((string) (
            $factorUser['full_name']
            ?? $factorUser['name']
            ?? ''
        ));
        if ($name !== '') {
            $erpUser['first_name'] = $name;
            $erpUser['last_name'] = '';
        }

        $email = trim((string) ($factorUser['email'] ?? ''));
        if ($email !== '') {
            $erpUser['email'] = $email;
        }

        $mobile = trim((string) (
            $factorUser['phone']
            ?? $factorUser['mobile']
            ?? ''
        ));
        if ($mobile !== '') {
            $erpUser['mobile'] = $mobile;
            $erpUser['phone'] = $mobile;
        }

        return $erpUser;
    }

    public function permissionsForRole($role)
    {
        $role = strtolower(trim((string) $role));

        $permissions = array(
            'view_docs' => true,
            'use_api_tester' => true,
            'manage_catalogue' => false,
            'view_history' => false,
            'add_software' => false,
            'add_module' => false,
            'edit_module' => false,
            'add_api' => false,
            'import_api' => false,
            'archive_api' => false,
            'archive_module' => false,
            'restore_module' => false,
            'delete_api' => false,
            'delete_module' => false,
            'delete_software' => false,
            'manage_roles_permissions' => false,
            'use_preview' => false,
        );

        if ($role === 'developer' || $role === 'admin') {
            $permissions['manage_catalogue'] = true;
            $permissions['view_history'] = true;
            $permissions['add_software'] = true;
            $permissions['add_module'] = true;
            $permissions['edit_module'] = true;
            $permissions['add_api'] = true;
            $permissions['import_api'] = true;
            $permissions['delete_api'] = true;
            // Legacy Developer (no sub-role key) previously could delete software via catalogue scope.
            $permissions['delete_software'] = true;
        }

        if ($role === 'admin') {
            $permissions['archive_api'] = true;
            $permissions['archive_module'] = true;
            $permissions['restore_module'] = true;
            $permissions['delete_module'] = true;
            $permissions['delete_software'] = true;
            $permissions['manage_roles_permissions'] = true;
            $permissions['use_preview'] = true;
        }

        return $permissions;
    }

    /**
     * Permission definitions used by the Admin Roles & Permissions screen.
     * Preview As is intentionally omitted: it remains an Admin-only system
     * capability and is never assignable through per-user overrides.
     */
    public function permissionDefinitions()
    {
        return array(
            'view_docs' => array('label' => 'View API documentation', 'group' => 'Documentation'),
            'use_api_tester' => array('label' => 'Use API demo tester', 'group' => 'Documentation'),
            'manage_catalogue' => array('label' => 'Manage Catalogue', 'group' => 'Catalogue Management'),
            'add_software' => array('label' => 'Add Software ZIP', 'group' => 'Catalogue Management'),
            'add_module' => array('label' => 'Add Module ZIP', 'group' => 'Catalogue Management'),
            'add_api' => array('label' => 'Add API ZIP', 'group' => 'Catalogue Management'),
            'import_api' => array('label' => 'Import API ZIPs', 'group' => 'Catalogue Management'),
            // edit_module retired from assignable UI (Edit Software metadata removed).
            // Edit API reuses add_api (no separate key — avoid duplicate functional permissions).
            'archive_module' => array('label' => 'Archive Module', 'group' => 'Catalogue Management'),
            'restore_module' => array('label' => 'Restore Module', 'group' => 'Catalogue Management'),
            'delete_api' => array('label' => 'Delete API', 'group' => 'Catalogue Management'),
            'delete_module' => array('label' => 'Delete Module', 'group' => 'Catalogue Management'),
            'delete_software' => array('label' => 'Delete Software', 'group' => 'Catalogue Management'),
            'view_history' => array('label' => 'View History', 'group' => 'Catalogue Management'),
            // archive_api retired from assignable UI.
            'manage_roles_permissions' => array('label' => 'Manage Roles & Permissions', 'group' => 'Administration'),
        );
    }

    /**
     * Resolve baseline permissions for one API Guide user.
     *
     * Developer with developer_role_key uses sub-role defaults.
     * Developer with NULL key keeps legacy Developer defaults.
     *
     * @param string $role
     * @param array  $apiGuideUser
     * @return array
     */
    public function basePermissionsForUser($role, array $apiGuideUser)
    {
        $role = strtolower(trim((string) $role));
        if (!in_array($role, array('customer', 'developer', 'admin'), true)) {
            $role = 'developer';
        }

        if ($role !== 'developer') {
            return $this->permissionsForRole($role);
        }

        $developerRoleKey = strtolower(trim((string) ($apiGuideUser['developer_role_key'] ?? '')));

        if ($developerRoleKey === '') {
            return $this->permissionsForRole('developer');
        }

        $roleMap = $this->developerRoles->getPermissionMapByKey($developerRoleKey);

        if (empty($roleMap)) {
            // Invalid/inactive key falls back to legacy Developer defaults.
            return $this->permissionsForRole('developer');
        }

        $permissions = $this->permissionsForRole('customer');

        foreach ($this->permissionDefinitions() as $key => $definition) {
            if ($key === 'use_preview') {
                continue;
            }

            $permissions[$key] = !empty($roleMap[$key]);
        }

        $permissions['use_preview'] = false;

        return $permissions;
    }

    public function permissionsForUser($role, array $apiGuideUser)
    {
        $role = strtolower(trim((string) $role));
        if (!in_array($role, array('customer', 'developer', 'admin'), true)) {
            $role = 'customer';
        }

        $localUserId = (int) ($apiGuideUser['id'] ?? 0);

        $permissions = $this->basePermissionsForUser($role, $apiGuideUser);

        if ($localUserId > 0) {
            try {
                $overrides = $this->users->getPermissionOverrides($localUserId);
            } catch (\Throwable $e) {
                log_message('error', 'API Guide permission override load failed.');
                if ($role === 'customer') {
                    $permissions['view_docs'] = false;
                    return $permissions;
                }
                $overrides = array();
            }

            /*
             * Effective permission:
             * user override if present, otherwise role / developer-role default.
             * allowed = 1 enables; allowed = 0 disables for this user only.
             */
            foreach ($overrides as $key => $allowed) {
                $key = trim((string) $key);
                if ($key === '' || $key === 'use_preview') {
                    continue;
                }

                $permissions[$key] = !empty($allowed);
            }
        }

        /*
         * Preview As is never grantable through overrides.
         * Only a real Admin role keeps the system capability.
         */
        if ($role !== 'admin') {
            $permissions['use_preview'] = false;
        }

        /*
         * Roles & Permissions:
         * - Admin: full access
         * - Lead Developer: Junior Developer management only (enforced in operations)
         * - Junior / Customer: never, including via overrides
         */
        if ($role === 'admin') {
            $permissions['manage_roles_permissions'] = true;
        } elseif ($role === 'developer' && $this->isLeadDeveloperUser($apiGuideUser)) {
            $permissions['manage_roles_permissions'] = true;
        } else {
            $permissions['manage_roles_permissions'] = false;
        }

        return $permissions;
    }

    public function permissionsForUserRow(array $apiGuideUser)
    {
        $role = strtolower(trim((string) ($apiGuideUser['role'] ?? 'developer')));
        if (!in_array($role, array('customer', 'developer', 'admin'), true)) {
            $role = 'developer';
        }

        return $this->permissionsForUser($role, $apiGuideUser);
    }

    /**
     * Active developer sub-roles for Admin UI (Lead + Junior only).
     *
     * @return array
     */
    public function activeDeveloperRoles()
    {
        return $this->assignableDeveloperRoles();
    }

    /**
     * Final Developer Role dropdown options: Lead Developer, Junior Developer.
     *
     * @return array
     */
    public function assignableDeveloperRoles()
    {
        $roles = $this->developerRoles->getActiveRoles();
        $out = array();

        foreach ($roles as $role) {
            if (!is_array($role)) {
                continue;
            }
            $key = strtolower(trim((string) ($role['role_key'] ?? '')));
            if (!in_array($key, self::ASSIGNABLE_DEVELOPER_ROLE_KEYS, true)) {
                continue;
            }
            $out[] = $role;
        }

        // Stable order: Lead then Junior.
        usort(
            $out,
            static function ($left, $right) {
                $order = array(
                    'lead_developer' => 0,
                    'junior_developer' => 1,
                );
                $l = strtolower(trim((string) ($left['role_key'] ?? '')));
                $r = strtolower(trim((string) ($right['role_key'] ?? '')));
                $lo = isset($order[$l]) ? $order[$l] : 99;
                $ro = isset($order[$r]) ? $order[$r] : 99;

                return $lo - $ro;
            }
        );

        return $out;
    }

    /**
     * Active developer role permission sets keyed by role_key (assignable only).
     *
     * @return array
     */
    public function activeDeveloperRolePermissionSets()
    {
        $sets = array();
        foreach (self::ASSIGNABLE_DEVELOPER_ROLE_KEYS as $key) {
            $map = $this->developerRoles->getPermissionMapByKey($key);
            if (!empty($map)) {
                $sets[$key] = $map;
            }
        }

        return $sets;
    }

    /**
     * Validate an assignable developer role key (Lead / Junior only).
     *
     * @param string $roleKey
     * @return bool
     */
    public function isActiveDeveloperRoleKey($roleKey)
    {
        $roleKey = strtolower(trim((string) $roleKey));

        if (!in_array($roleKey, self::ASSIGNABLE_DEVELOPER_ROLE_KEYS, true)) {
            return false;
        }

        return !empty($this->developerRoles->findActiveByKey($roleKey));
    }

    public function can(array $context, $permission)
    {
        $permission = trim((string) $permission);
        $permissions = isset($context['permissions']) && is_array($context['permissions'])
            ? $context['permissions']
            : array();

        return $permission !== '' && !empty($permissions[$permission]);
    }

    /**
     * Manage Catalogue software scope mode.
     *
     * @param string $role
     * @param array  $apiGuideUser
     * @return string all|assigned|none
     */
    /**
     * Junior software-management gate. Account status is separate.
     * Missing column defaults to active (backward compatible).
     *
     * @param array $apiGuideUser
     * @return bool
     */
    public function juniorSoftwareAccessIsActive(array $apiGuideUser)
    {
        if (!$this->isJuniorDeveloperUser($apiGuideUser)) {
            return true;
        }

        if (!$this->users->softwareAccessStatusColumnReady()) {
            return true;
        }

        $status = strtolower(trim((string) ($apiGuideUser['software_access_status'] ?? 'active')));

        return $status !== 'inactive';
    }

    public function developerCatalogueScope($role, array $apiGuideUser)
    {
        $role = strtolower(trim((string) $role));

        if ($role === 'admin') {
            return 'all';
        }

        if ($role !== 'developer') {
            return 'none';
        }

        $key = strtolower(trim((string) ($apiGuideUser['developer_role_key'] ?? '')));

        if ($key === 'junior_developer') {
            if (!$this->juniorSoftwareAccessIsActive($apiGuideUser)) {
                return 'none';
            }

            return 'assigned';
        }

        if ($key === 'lead_developer' || $key === '') {
            return 'all';
        }

        if (in_array($key, self::LEGACY_LEAD_DEVELOPER_ROLE_KEYS, true)) {
            return 'all';
        }

        // Other historical sub-roles: fail closed to assigned (often empty).
        return 'assigned';
    }

    /**
     * True when user may create top-level Software (ag_modules) / Add Software ZIP.
     * Requires add_software (falls back to add_module only when add_software is unset).
     * Admin, Lead (scope all), or Junior with assigned scope.
     *
     * @param array $context
     * @return bool
     */
    public function canCreateSoftware(array $context)
    {
        $permissions = isset($context['permissions']) && is_array($context['permissions'])
            ? $context['permissions']
            : array();
        $hasSoftwareKey = array_key_exists('add_software', $permissions);
        if ($hasSoftwareKey) {
            if (!$this->can($context, 'add_software')) {
                return false;
            }
        } elseif (!$this->can($context, 'add_module')) {
            // Backward compatible until add_software rows are registered.
            return false;
        }

        $role = strtolower(trim((string) ($context['api_guide_access_type'] ?? '')));
        if ($role === 'admin') {
            return true;
        }

        if ($role !== 'developer') {
            return false;
        }

        $apiGuideUser = isset($context['api_guide_user']) && is_array($context['api_guide_user'])
            ? $context['api_guide_user']
            : array();

        if (
            $this->isJuniorDeveloperUser($apiGuideUser)
            && !$this->juniorSoftwareAccessIsActive($apiGuideUser)
        ) {
            return false;
        }

        $scope = $this->developerCatalogueScope($role, $apiGuideUser);

        return $scope === 'all' || $scope === 'assigned';
    }

    /**
     * True when the API Guide user row is an active Lead Developer.
     *
     * @param array $apiGuideUser
     * @return bool
     */
    public function isLeadDeveloperUser(array $apiGuideUser)
    {
        $role = strtolower(trim((string) ($apiGuideUser['role'] ?? '')));
        if ($role !== 'developer') {
            return false;
        }

        $key = strtolower(trim((string) ($apiGuideUser['developer_role_key'] ?? '')));
        if ($key === 'lead_developer' || $key === '') {
            return true;
        }

        return in_array($key, self::LEGACY_LEAD_DEVELOPER_ROLE_KEYS, true);
    }

    /**
     * True when the API Guide user row is a Junior Developer.
     *
     * @param array $apiGuideUser
     * @return bool
     */
    public function isJuniorDeveloperUser(array $apiGuideUser)
    {
        $role = strtolower(trim((string) ($apiGuideUser['role'] ?? '')));
        if ($role !== 'developer') {
            return false;
        }

        $key = strtolower(trim((string) ($apiGuideUser['developer_role_key'] ?? '')));

        return $key === 'junior_developer';
    }

    /**
     * True when the signed-in context is Lead Developer (not Admin).
     *
     * @param array $context
     * @return bool
     */
    public function isLeadDeveloperContext(array $context)
    {
        $role = strtolower(trim((string) ($context['api_guide_access_type'] ?? '')));
        if ($role !== 'developer') {
            return false;
        }

        $user = isset($context['api_guide_user']) && is_array($context['api_guide_user'])
            ? $context['api_guide_user']
            : array();

        return $this->isLeadDeveloperUser($user);
    }

    /**
     * Lead may manage Junior Developers only. Admin may manage everyone.
     *
     * @param array $actorContext
     * @param array $targetUser
     * @return bool
     */
    public function canManageRolesTarget(array $actorContext, array $targetUser)
    {
        if (!$this->can($actorContext, 'manage_roles_permissions')) {
            return false;
        }

        $actorRole = strtolower(trim((string) ($actorContext['api_guide_access_type'] ?? '')));
        if ($actorRole === 'admin') {
            return true;
        }

        if (!$this->isLeadDeveloperContext($actorContext)) {
            return false;
        }

        $actorId = (int) ($actorContext['api_guide_user_id'] ?? 0);
        $targetId = (int) ($targetUser['id'] ?? 0);
        if ($actorId > 0 && $targetId > 0 && $actorId === $targetId) {
            return false;
        }

        return $this->isJuniorDeveloperUser($targetUser);
    }

    /**
     * Permission keys a Lead may grant or revoke on a Junior Developer.
     *
     * @return string[]
     */
    public function leadManageableJuniorPermissionKeys()
    {
        return array(
            'view_docs',
            'use_api_tester',
            'manage_catalogue',
            'view_history',
            'add_software',
            'add_module',
            'edit_module',
            'add_api',
            'import_api',
            'archive_module',
            'restore_module',
            'delete_api',
            'delete_module',
            'delete_software',
        );
    }

    /**
     * When a Junior creates software, assign it to their Manage Catalogue scope.
     *
     * @param array $context
     * @param int   $moduleId
     * @return bool
     */
    public function assignCreatedSoftwareToActor(array $context, $moduleId)
    {
        $moduleId = (int) $moduleId;
        if ($moduleId <= 0 || !$this->developerModuleAccessTableReady()) {
            return false;
        }

        $role = strtolower(trim((string) ($context['api_guide_access_type'] ?? '')));
        if ($role !== 'developer') {
            return true;
        }

        $user = isset($context['api_guide_user']) && is_array($context['api_guide_user'])
            ? $context['api_guide_user']
            : array();
        if (!$this->isJuniorDeveloperUser($user)) {
            return true;
        }

        $userId = (int) ($context['api_guide_user_id'] ?? ($user['id'] ?? 0));
        if ($userId <= 0) {
            return false;
        }

        return $this->developerModuleAccess->ensureActiveAssignment($userId, $moduleId);
    }

    /**
     * Permanent Delete Software: requires explicit delete_software.
     * Independent of delete_module / delete_api. Customer never receives it.
     *
     * @param array $context
     * @return bool
     */
    public function canDeleteSoftware(array $context)
    {
        $role = strtolower(trim((string) ($context['api_guide_access_type'] ?? '')));
        if ($role === 'customer' || $role === '') {
            return false;
        }

        return $this->can($context, 'delete_software');
    }

    /**
     * Idempotently register missing catalogue permission rows for active developer
     * roles. Never updates an existing allowed value.
     *
     * @return bool
     */
    public function ensureCataloguePermissionsRegistered()
    {
        static $done = false;
        if ($done) {
            return true;
        }
        $done = true;

        try {
            if (!$this->developerRoles->tablesReady()) {
                return false;
            }

            return $this->developerRoles->ensureMissingPermissionDefaults(
                $this->cataloguePermissionSeedDefaults()
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide catalogue permission registration failed.');
            return false;
        }
    }

    /**
     * Default allowed flags for newly introduced catalogue permission keys.
     * Existing role rows are never overwritten by ensureMissingPermissionDefaults().
     *
     * @return array<string, array<string, int>>
     */
    public function cataloguePermissionSeedDefaults()
    {
        return array(
            'lead_developer' => array(
                'add_software' => 1,
                'delete_api' => 1,
                'delete_software' => 1,
            ),
            'junior_developer' => array(
                'add_software' => 1,
                'delete_api' => 1,
                'delete_software' => 0,
            ),
            'technical_lead' => array(
                'add_software' => 1,
                'delete_api' => 1,
                'delete_software' => 1,
            ),
            'senior_developer' => array(
                'add_software' => 0,
                'delete_api' => 1,
                'delete_software' => 0,
            ),
            'api_developer' => array(
                'add_software' => 0,
                'delete_api' => 1,
                'delete_software' => 0,
            ),
            'integration_developer' => array(
                'add_software' => 0,
                'delete_api' => 0,
                'delete_software' => 0,
            ),
            'api_tester' => array(
                'add_software' => 0,
                'delete_api' => 0,
                'delete_software' => 0,
            ),
        );
    }

    /**
     * Central Manage Catalogue write authorization for one software (ag_modules.id).
     *
     * Admin / Lead: all normal (non-platform) software.
     * Junior: only assigned software.
     * Customer: never.
     *
     * @param array $context
     * @param int   $moduleId
     * @return bool
     */
    public function canManageSoftware(array $context, $moduleId)
    {
        $moduleId = (int) $moduleId;
        if ($moduleId <= 0) {
            return false;
        }

        $role = strtolower(trim((string) ($context['api_guide_access_type'] ?? '')));
        if ($role === 'customer' || $role === '') {
            return false;
        }

        $apiGuideUser = isset($context['api_guide_user']) && is_array($context['api_guide_user'])
            ? $context['api_guide_user']
            : array();

        if (
            $this->isJuniorDeveloperUser($apiGuideUser)
            && !$this->juniorSoftwareAccessIsActive($apiGuideUser)
        ) {
            return false;
        }

        if (!$this->can($context, 'manage_catalogue')) {
            return false;
        }

        $module = $this->catalog->getModuleById($moduleId);
        if (empty($module)) {
            return false;
        }

        if (!empty($module['is_platform'])) {
            return false;
        }

        $slug = strtolower(trim((string) ($module['slug'] ?? '')));
        if ($slug === 'users') {
            return false;
        }

        if ($role === 'admin') {
            return true;
        }

        if ($role !== 'developer') {
            return false;
        }

        $scope = (string) ($context['developer_catalogue_scope'] ?? '');
        if ($scope === '') {
            $scope = $this->developerCatalogueScope(
                $role,
                isset($context['api_guide_user']) && is_array($context['api_guide_user'])
                    ? $context['api_guide_user']
                    : array()
            );
        }

        if ($scope === 'all') {
            return true;
        }

        if ($scope !== 'assigned') {
            return false;
        }

        $assigned = isset($context['developer_module_ids']) && is_array($context['developer_module_ids'])
            ? $context['developer_module_ids']
            : array();

        foreach ($assigned as $assignedId) {
            if ((int) $assignedId === $moduleId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Filter Manage Catalogue software list for the current actor.
     * Junior assigned scope uses the same assignment map as documentation
     * visibility (Dashboard, ERP sidebar, search, endpoint routes).
     *
     * @param array $context
     * @param array $modules
     * @return array
     */
    public function filterManageCatalogueModules(array $context, array $modules)
    {
        $role = strtolower(trim((string) ($context['api_guide_access_type'] ?? '')));

        if ($role === 'admin') {
            return $modules;
        }

        if ($role !== 'developer') {
            return array();
        }

        $scope = (string) ($context['developer_catalogue_scope'] ?? 'none');
        if ($scope === 'all') {
            $out = array();
            foreach ($modules as $module) {
                if (!is_array($module)) {
                    continue;
                }
                if (!empty($module['is_platform'])) {
                    continue;
                }
                $slug = strtolower(trim((string) ($module['slug'] ?? '')));
                if ($slug === 'users') {
                    continue;
                }
                $out[] = $module;
            }

            return $out;
        }

        if ($scope !== 'assigned') {
            return array();
        }

        return $this->filterModulesByDeveloperAssignments($context, $modules);
    }

    /**
     * True when this actor's documentation/catalogue lists are limited to
     * ag_developer_module_access (Junior / assigned-scope developers).
     *
     * @param array $context
     * @return bool
     */
    public function usesAssignedDeveloperCatalogue(array $context)
    {
        $role = strtolower(trim((string) (
            $context['view_access_type']
            ?? $context['api_guide_access_type']
            ?? ''
        )));
        if ($role !== 'developer') {
            return false;
        }

        $apiGuideUser = isset($context['api_guide_user']) && is_array($context['api_guide_user'])
            ? $context['api_guide_user']
            : array();
        $scope = (string) ($context['developer_catalogue_scope'] ?? '');
        if ($scope === '') {
            $scope = $this->developerCatalogueScope($role, $apiGuideUser);
        }

        return $scope === 'assigned';
    }

    /**
     * Empty-state reason for documentation/catalogue surfaces.
     *
     * @param array $context
     * @param array $visibleModules
     * @return string
     */
    public function catalogueEmptyReason(array $context, array $visibleModules = array())
    {
        if (!empty($visibleModules)) {
            return '';
        }

        $entitlementState = strtolower(trim((string) ($context['entitlement_state'] ?? '')));
        if ($entitlementState === 'unavailable') {
            return 'entitlement_unavailable';
        }

        if ($this->usesAssignedDeveloperCatalogue($context)) {
            $assigned = $this->assignedDeveloperModuleIdMap($context);
            if (empty($assigned)) {
                return 'no_software_assigned';
            }

            return 'assigned_software_unavailable';
        }

        return 'no_visible_software';
    }

    /**
     * Human-readable empty catalogue copy.
     *
     * @param string $reason
     * @param array $context
     * @return string
     */
    public function catalogueEmptyMessage($reason, array $context = array())
    {
        $reason = strtolower(trim((string) $reason));
        if ($reason === 'entitlement_unavailable') {
            $message = trim((string) ($context['subscription_message'] ?? ''));

            return $message !== ''
                ? $message
                : 'Software entitlements could not be loaded from Control Center.';
        }
        if ($reason === 'no_software_assigned') {
            return 'No software assigned';
        }
        if ($reason === 'assigned_software_unavailable') {
            if (strtolower(trim((string) ($context['entitlement_state'] ?? ''))) === 'not_applicable') {
                return 'Assigned software is not in the published API Guide catalogue.';
            }

            return 'Assigned software is not in the current Control Center entitlements.';
        }
        if ($reason === 'no_visible_software') {
            if (strtolower(trim((string) ($context['entitlement_state'] ?? ''))) === 'not_applicable') {
                return 'The published API Guide catalogue has no software yet.';
            }

            return 'No active software entitlements for this company and branch.';
        }

        return 'No ERP application APIs are available for your current access.';
    }

    /**
     * @param array $context
     * @return array<int,bool>
     */
    protected function assignedDeveloperModuleIdMap(array $context)
    {
        $allowed = array();
        foreach ((array) ($context['developer_module_ids'] ?? array()) as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $allowed[$id] = true;
            }
        }

        return $allowed;
    }

    /**
     * Restrict catalogue software rows to ag_developer_module_access IDs.
     * Empty assignment list → empty result (never fall open to full catalogue).
     *
     * @param array $context
     * @param array $modules
     * @return array
     */
    protected function filterModulesByDeveloperAssignments(array $context, array $modules)
    {
        $allowed = $this->assignedDeveloperModuleIdMap($context);
        if (empty($allowed)) {
            return array();
        }

        $out = array();
        foreach ($modules as $module) {
            if (!is_array($module)) {
                continue;
            }
            if (!empty($module['is_platform'])) {
                continue;
            }
            $slug = strtolower(trim((string) ($module['slug'] ?? '')));
            if ($slug === '' || $slug === 'users') {
                continue;
            }
            $moduleId = (int) ($module['id'] ?? 0);
            if ($moduleId <= 0 || empty($allowed[$moduleId])) {
                continue;
            }
            $out[] = $module;
        }

        return $out;
    }

    /**
     * True when an endpoint belongs to software in the Junior assignment map.
     *
     * @param array $context
     * @param array $endpoint
     * @return bool
     */
    protected function endpointInDeveloperAssignmentScope(array $context, array $endpoint)
    {
        $allowed = $this->assignedDeveloperModuleIdMap($context);
        if (empty($allowed)) {
            return false;
        }

        $moduleId = (int) ($endpoint['module_id'] ?? 0);
        if ($moduleId > 0) {
            return !empty($allowed[$moduleId]);
        }

        $moduleSlug = strtolower(trim((string) ($endpoint['module_slug'] ?? '')));
        if ($moduleSlug === '' || $moduleSlug === 'users') {
            return false;
        }

        try {
            $module = $this->catalog->getModuleBySlug($moduleSlug);
        } catch (\Throwable $e) {
            $module = array();
        }
        if (!is_array($module) || empty($module)) {
            return false;
        }

        return !empty($allowed[(int) ($module['id'] ?? 0)]);
    }

    /**
     * @return APIGuideDeveloperModuleAccessModel
     */
    public function developerModuleAccessModel()
    {
        return $this->developerModuleAccess;
    }

    /**
     * @return bool
     */
    public function developerModuleAccessTableReady()
    {
        return $this->developerModuleAccess->tableReady();
    }

    /**
     * True when the current company has at least one active ERP module
     * subscription. This affects documentation visibility only.
     */
    public function isSubscriptionCustomer(array $context)
    {
        $keys = is_array($context['customer_subscription_keys'] ?? null)
            ? $context['customer_subscription_keys']
            : array();

        return !empty($keys);
    }

    /**
     * Documentation visibility hierarchy:
     *
     * ERP -> Software -> Module -> APIs
     *
     * ag_modules   = software (Finance, HRMS, CRM, ...)
     * ag_groups    = modules inside software (Users, Payroll, ...)
     * ag_endpoints = APIs inside those modules
     *
     * Admin: full authorised catalogue.
     * Lead Developer: subscription ∩ Factor software grants (catalogue scope all).
     * Junior Developer: ag_developer_module_access ∩ company subscription only.
     * Customer: subscription-authorized software (and team projections).
     */
    public function filterVisibleModules(array $context, array $catalogModules)
    {
        $viewType = strtolower(
            trim(
                (string) (
                    $context['view_access_type']
                    ?? $context['api_guide_access_type']
                    ?? ''
                )
            )
        );

        if (!in_array($viewType, array('customer', 'developer', 'admin'), true)) {
            return array();
        }

        if (!empty($context['is_customer_team_member'])) {
            if (empty($context['entitlement_discovery_complete'])) {
                return array();
            }

            return $this->filterSubscribedCatalogSoftware(
                $context,
                $this->filterModulesForCustomerTeam($context, $catalogModules)
            );
        }

        if ($this->seesFullCatalogue($context)) {
            return $catalogModules;
        }

        /*
         * Developer catalogue does not consult Control Center subscriptions.
         * Lead / full scope is already returned by seesFullCatalogue().
         * Junior / assigned scope is the local assignment map only.
         */
        if ($viewType === 'developer') {
            if ($this->usesAssignedDeveloperCatalogue($context)) {
                return $this->filterModulesByDeveloperAssignments($context, $catalogModules);
            }

            return array();
        }

        /*
         * Customer documentation follows the live Control Center
         * subscription list for this brand and branch.
         */
        if ($viewType === 'customer') {
            if (empty($context['entitlement_discovery_complete'])) {
                return array();
            }

            return $this->filterSubscribedCatalogSoftware($context, $catalogModules);
        }

        $subscriptionKeys = array();
        foreach ((array) ($context['customer_subscription_keys'] ?? array()) as $key) {
            $key = strtolower(trim((string) $key));
            if ($key !== '') {
                $subscriptionKeys[$key] = true;
            }
        }

        $granular = !empty($context['customer_module_access_configured']);
        $visible = array();

        foreach ($catalogModules as $module) {
            if (!is_array($module)) {
                continue;
            }

            $slug = strtolower(trim((string) ($module['slug'] ?? '')));

            // API Guide-local Test APIs remain available to every audience.
            if ($slug === 'users') {
                $visible[] = $module;
                continue;
            }

            $softwareKey = strtolower(
                trim((string) ($module['access_module_key'] ?? ''))
            );

            // Software subscription remains the first gate.
            if ($softwareKey === '' || empty($subscriptionKeys[$softwareKey])) {
                continue;
            }

            // Backward-compatible until this customer is granularly configured.
            if (!$granular) {
                $visible[] = $module;
                continue;
            }

            if (!$this->hasAnyAllowedChildModule($context, $softwareKey)) {
                continue;
            }

            $moduleId = (int) ($module['id'] ?? 0);
            $endpoints = $moduleId > 0
                ? $this->catalog->getEndpointsForModule($moduleId)
                : array();
            $visibleEndpoints = $this->filterVisibleEndpoints(
                $context,
                is_array($endpoints) ? $endpoints : array()
            );

            if (empty($visibleEndpoints)) {
                continue;
            }

            // Used by sidebar/dashboard; CatalogService preserves this count.
            $module['endpoint_count'] = count($visibleEndpoints);
            $visible[] = $module;
        }

        return $visible;
    }

    /**
     * Endpoint visibility uses the same child-module gate for module pages and
     * direct endpoint URLs. A Customer cannot bypass the filter by typing a
     * hidden endpoint URL manually.
     */
    public function filterVisibleEndpoints(array $context, array $endpoints)
    {
        $visible = array();

        $viewType = strtolower(
            trim(
                (string) (
                    $context['view_access_type']
                    ?? $context['api_guide_access_type']
                    ?? ''
                )
            )
        );

        if (!in_array($viewType, array('customer', 'developer', 'admin'), true)) {
            return $visible;
        }

        if (!empty($context['is_customer_team_member'])) {
            return $this->filterEndpointsForCustomerTeam($context, $endpoints);
        }

        $granular = !empty($context['customer_module_access_configured']);

        foreach ($endpoints as $endpoint) {
            if (!is_array($endpoint)) {
                continue;
            }

            $status = strtolower(
                trim((string) ($endpoint['status'] ?? 'active'))
            );

            if ($status === 'archived') {
                continue;
            }

            if ($this->seesFullCatalogue($context)) {
                $visible[] = $endpoint;
                continue;
            }

            /*
             * Developer/Customer endpoints: software grant + subscription,
             * then Junior assignment map, then granular submodule map.
             */
            if ($viewType === 'developer' || $viewType === 'customer') {
                $moduleSlug = strtolower(trim((string) ($endpoint['module_slug'] ?? '')));
                $accessKey = strtolower(
                    trim((string) ($endpoint['access_module_key'] ?? ''))
                );
                $softwareKey = $this->hierarchy()->softwareAccessKeyForSlug(
                    $moduleSlug,
                    $accessKey
                );
                $childKey = $this->hierarchy()->childAccessKeyForSlug($moduleSlug);
                if ($moduleSlug === 'users') {
                    $visible[] = $endpoint;
                    continue;
                }

                if ($viewType === 'developer' && $this->usesAssignedDeveloperCatalogue($context)) {
                    if (!$this->endpointInDeveloperAssignmentScope($context, $endpoint)) {
                        continue;
                    }
                    $groupSlug = $this->normalizeModuleKey(
                        (string) ($endpoint['group_slug'] ?? '')
                    );
                    // Assignment is software-level by default (all groups).
                    // When Control Center exposes a granular submodule map,
                    // only those groups are visible — siblings stay hidden.
                    if (
                        $groupSlug !== ''
                        && !$this->juniorAssignedGroupIsAllowed(
                            $context,
                            $softwareKey,
                            $groupSlug
                        )
                    ) {
                        continue;
                    }
                    $visible[] = $endpoint;
                    continue;
                }

                if (
                    !$this->isAssignedSoftwareChildAllowed(
                        $context,
                        $softwareKey,
                        $childKey
                    )
                ) {
                    continue;
                }

                $groupSlug = $this->normalizeModuleKey(
                    (string) ($endpoint['group_slug'] ?? '')
                );
                // Software-only subscriptions allow every group. Granular
                // submodule mode must not expose sibling groups.
                if (
                    $groupSlug !== ''
                    && !$this->canViewSoftwareGroup(
                        $context,
                        $softwareKey,
                        $groupSlug
                    )
                ) {
                    continue;
                }
                $visible[] = $endpoint;
                continue;
            }

            $moduleSlug = strtolower(trim((string) ($endpoint['module_slug'] ?? '')));
            if ($moduleSlug === 'users') {
                $visible[] = $endpoint;
                continue;
            }

            $softwareKey = strtolower(
                trim((string) ($endpoint['access_module_key'] ?? ''))
            );

            if (!$this->isSoftwareSubscribed($context, $softwareKey)) {
                continue;
            }

            // Preserve legacy software-level customer visibility until the
            // company has been migrated to granular module access.
            if (!$granular) {
                $visible[] = $endpoint;
                continue;
            }

            $groupSlug = $this->normalizeModuleKey(
                (string) ($endpoint['group_slug'] ?? '')
            );

            if (
                $groupSlug !== ''
                && $this->isChildModuleAllowed($context, $softwareKey, $groupSlug)
            ) {
                $visible[] = $endpoint;
            }
        }

        return $visible;
    }

    protected function buildCustomerModuleAccessMap(array $rows)
    {
        $map = array();
        $seen = array();
        $configured = false;

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $softwareKey = strtolower(trim((string) ($row['software_key'] ?? '')));
            $groupSlug = $this->normalizeModuleKey(
                (string) ($row['group_slug'] ?? '')
            );

            if ($softwareKey === '' || $groupSlug === '') {
                continue;
            }

            $configured = true;
            $pair = $softwareKey . '|' . $groupSlug;

            // Query order makes branch-specific rows authoritative.
            if (isset($seen[$pair])) {
                continue;
            }
            $seen[$pair] = true;

            $status = strtolower(trim((string) ($row['status'] ?? 'active')));
            if ($status !== 'active') {
                continue;
            }

            if (!isset($map[$softwareKey])) {
                $map[$softwareKey] = array();
            }

            $map[$softwareKey][$groupSlug] = true;
        }

        return array(
            'configured' => $configured,
            'map' => $map,
        );
    }

    protected function isSoftwareSubscribed(array $context, $softwareKey)
    {
        return $this->softwareHasActiveSubscription($context, $softwareKey);
    }

    /**
     * True when the authenticated company has an active subscription for
     * this software key (including hierarchy aliases such as sales_crm).
     * Fail closed when the Control Center provider did not answer.
     */
    public function softwareHasActiveSubscription(array $context, $softwareKey)
    {
        return $this->subscriptionVisibility()->softwareIsSubscribed(
            $context,
            $softwareKey
        );
    }

    /**
     * Load Control Center software entitlements for catalogue keys.
     *
     * @param array  $context
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    protected function attachControlCenterSubscriptions(array $context, $brandId, $branchId)
    {
        $context['entitlement_state'] = 'unavailable';
        $context['entitlement_discovery_complete'] = false;
        $context['entitlement_endpoint'] = 'GET /api/v1/control-center/company-module-entitlement';
        $context['entitlement_http_status'] = 0;
        $context['live_entitlements'] = array();

        $keys = array();
        try {
            $modules = $this->catalog->getActiveErpModules();
        } catch (\Throwable $e) {
            log_message('error', 'API Guide catalogue keys could not be loaded for subscription checks.');
            $modules = array();
        }
        foreach ($modules as $module) {
            if (!is_array($module)) {
                continue;
            }
            foreach (array('access_module_key', 'software_key', 'slug') as $field) {
                $key = strtolower(trim((string) ($module[$field] ?? '')));
                if ($key !== '' && $key !== 'users') {
                    $keys[$key] = true;
                }
            }
        }

        try {
            $actorUserId = (int) ($context['main_user_id'] ?? ($context['erp_user_id'] ?? 0));
            $snapshot = $this->subscriptionVisibility()->loadSoftwareEntitlements(
                $brandId,
                $branchId,
                array_keys($keys),
                $actorUserId
            );
        } catch (\Throwable $e) {
            log_message('error', 'API Guide Control Center entitlement probes failed.');
            $snapshot = array(
                'provider_ok' => false,
                'message' => 'Control Center subscription API is unavailable.',
            );
        }

        if (!is_array($snapshot) || empty($snapshot['provider_ok'])) {
            $context['entitlement_state'] = 'unavailable';
            $context['entitlement_discovery_complete'] = false;

            return $this->subscriptionVisibility()->applyProviderFailure(
                $context,
                trim((string) ($snapshot['message'] ?? 'Control Center subscription API is unavailable.'))
            );
        }

        $active = array();
        $state = is_array($snapshot['software_state'] ?? null) ? $snapshot['software_state'] : array();
        foreach ($state as $key => $entitled) {
            $key = strtolower(trim((string) $key));
            if ($key !== '' && !empty($entitled)) {
                $active[$key] = true;
            }
        }

        $context['entitlement_discovery_complete'] = true;
        $context['entitlement_state'] = empty($active) ? 'empty' : 'ok';
        $context['entitlement_http_status'] = 200;

        return $this->subscriptionVisibility()->applySnapshotToContext($context, $snapshot);
    }

    /**
     * Catalogue software products covered by the company's active
     * Control Center / Factor subscriptions. Used by Employee Directory
     * Assign Software (owners must not see the full catalogue).
     *
     * @param array $context
     * @param array $catalogModules
     * @return array
     */
    public function filterSubscribedCatalogSoftware(array $context, array $catalogModules)
    {
        $visible = array();

        foreach ($catalogModules as $module) {
            if (!is_array($module) || !empty($module['is_platform'])) {
                continue;
            }

            $slug = strtolower(trim((string) ($module['slug'] ?? '')));
            if ($slug === '' || $slug === 'users') {
                continue;
            }

            $softwareKey = $this->hierarchy()->softwareAccessKeyForModule($module);
            if (!$this->softwareHasActiveSubscription($context, $softwareKey)) {
                continue;
            }

            $visible[] = $module;
        }

        return $visible;
    }

    protected function hasAnyAllowedChildModule(array $context, $softwareKey)
    {
        $softwareKey = strtolower(trim((string) $softwareKey));
        $map = is_array($context['customer_module_access'] ?? null)
            ? $context['customer_module_access']
            : array();

        return !empty($map[$softwareKey]);
    }

    protected function isChildModuleAllowed(array $context, $softwareKey, $groupSlug)
    {
        $softwareKey = strtolower(trim((string) $softwareKey));
        $groupSlug = $this->normalizeModuleKey($groupSlug);
        $map = is_array($context['customer_module_access'] ?? null)
            ? $context['customer_module_access']
            : array();

        if ($softwareKey === '' || $groupSlug === '') {
            return false;
        }

        $software = is_array($map[$softwareKey] ?? null)
            ? $map[$softwareKey]
            : array();

        return !empty($software['*']) || !empty($software[$groupSlug]);
    }

    protected function normalizeModuleKey($value)
    {
        $value = strtolower(trim((string) $value));

        if ($value === '*') {
            return '*';
        }

        $value = str_replace(array('_', ' '), '-', $value);
        $value = preg_replace('/[^a-z0-9-]+/', '-', $value);
        $value = preg_replace('/-+/', '-', (string) $value);

        return trim((string) $value, '-');
    }

    public function canAccessCatalogEndpoint(array $context, array $endpoint)
    {
        return !empty(
            $this->filterVisibleEndpoints($context, array($endpoint))
        );
    }

    public function canAccessCatalogModule(array $context, array $module)
    {
        $visible = $this->filterVisibleModules(
            $context,
            array($module)
        );

        return !empty($visible);
    }

    /**
     * Can the authenticated user enter the API Guide portal?
     */
    public function canEnterApiGuide(array $context)
    {
        return !empty($context['authenticated'])
            && !empty($context['can_access_api_guide']);
    }

    /**
     * Can the user view documentation for this catalogue software row?
     */
    public function canViewSoftware(array $context, array $module)
    {
        return $this->canAccessCatalogModule($context, $module);
    }

    /**
     * Can the user view a submodule (ag_groups slug) under software?
     */
    public function canViewSubmodule(array $context, $softwareKey, $groupSlug)
    {
        $softwareKey = strtolower(trim((string) $softwareKey));
        if ($softwareKey === '' || !$this->userHasAssignedModule($context, $softwareKey)) {
            return false;
        }

        return $this->canViewSoftwareGroup($context, $softwareKey, $groupSlug);
    }

    /**
     * Can the user view one catalogue endpoint document?
     */
    public function canViewEndpoint(array $context, array $endpoint)
    {
        return $this->canAccessCatalogEndpoint($context, $endpoint);
    }

    /**
     * Can the user run the documentation simulator for this endpoint?
     * Send follows documentation visibility. It does not require use_api_tester.
     */
    public function canUseSimulatorForEndpoint(array $context, array $endpoint)
    {
        return $this->canViewEndpoint($context, $endpoint);
    }

    protected function seesFullCatalogue(array $context)
    {
        // Admin and Lead Developer read the published catalogue.
        // Customer Owner and Customer Developer still require a Control
        // Center subscription. Junior Developer uses local assignments.
        $viewType = strtolower(
            trim(
                (string) (
                    $context['view_access_type']
                    ?? $context['api_guide_access_type']
                    ?? ''
                )
            )
        );

        if ($viewType === 'admin') {
            return true;
        }

        if ($viewType !== 'developer' || !empty($context['is_customer_team_member'])) {
            return false;
        }

        return $this->developerCatalogueScope(
            $viewType,
            isset($context['api_guide_user']) && is_array($context['api_guide_user'])
                ? $context['api_guide_user']
                : array()
        ) === 'all';
    }

    /**
     * Admin, Lead Developer, and Junior Developer do not discover the
     * catalogue through a customer subscription.
     *
     * @param array $context
     * @return array
     */
    protected function markStaffCatalogueIndependent(array $context)
    {
        $context['entitlement_state'] = 'not_applicable';
        $context['entitlement_discovery_complete'] = true;
        $context['entitlement_endpoint'] = '';
        $context['entitlement_http_status'] = 0;
        $context['live_entitlements'] = array();
        $context['subscription_provider_ok'] = true;
        $context['subscription_message'] = '';
        $context['subscription_level'] = 'not_applicable';
        $context['customer_subscription_keys'] = array();
        $context['subscription_state'] = 'not_applicable';

        return $context;
    }

    protected function userHasAssignedModule(array $context, $softwareKey)
    {
        $softwareKey = strtolower(trim((string) $softwareKey));

        if ($softwareKey === '') {
            return false;
        }

        $wanted = array();
        foreach ($this->hierarchy()->equivalentSoftwareKeys($softwareKey) as $alias) {
            $alias = strtolower(trim((string) $alias));
            if ($alias !== '') {
                $wanted[$alias] = true;
            }
        }

        foreach ((array) ($context['active_module_keys'] ?? array()) as $key) {
            $key = strtolower(trim((string) $key));
            if ($key !== '' && isset($wanted[$key])) {
                return true;
            }
        }

        return false;
    }

    /**
     * True when documentation for this software must be hidden because the
     * company is not actively subscribed (or the provider failed closed).
     */
    protected function isSoftwareSubscriptionBlocked(array $context, $softwareKey)
    {
        return !$this->softwareHasActiveSubscription($context, $softwareKey);
    }

    /**
     * Use the requested brand and branch only when that user is authorized
     * for them. A hint that does not match must not fall through to another
     * company's first row. With no hint, ERP default order is kept.
     *
     * @param array $brandRows
     * @param int   $brandHintId
     * @param int   $branchHintId
     * @return array
     */
    protected function selectAuthorizedBrandRow(array $brandRows, $brandHintId, $branchHintId, $explicitBrand = false)
    {
        $brandHintId = strtoupper(trim((string) $brandHintId));
        $branchHintId = trim((string) $branchHintId);
        if (empty($brandRows)) {
            return array();
        }

        if ($brandHintId === '' && $branchHintId === '') {
            return is_array($brandRows[0]) ? $brandRows[0] : array();
        }

        $brandMatched = array();
        foreach ($brandRows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rowBrandId = strtoupper(trim((string) ($row['brand_id'] ?? '')));
            $rowBranchId = trim((string) ($row['branch_id'] ?? ''));
            if ($rowBrandId === '') {
                continue;
            }
            $brandMatches = $brandHintId === '' || $rowBrandId === $brandHintId;
            if (!$brandMatches) {
                continue;
            }
            $brandMatched[] = $row;
            // Exact branch, or Factor brand-wide / blank grant covering the brand.
            // Blank is Factor's stored company scope — not invented by API Guide.
            $branchMatches = $branchHintId === ''
                || $rowBranchId === $branchHintId
                || $this->isFactorBrandWideBranch($rowBranchId);
            if ($branchMatches) {
                return $row;
            }
        }

        // A brand chosen on Applist or in the URL must not open a different company.
        // A stale session hint may still settle on the only authorized brand.
        if ($brandHintId !== '') {
            if ($explicitBrand) {
                return array();
            }
            $uniqueBrands = array();
            foreach ($brandRows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $id = strtoupper(trim((string) ($row['brand_id'] ?? '')));
                if ($id !== '') {
                    $uniqueBrands[$id] = $row;
                }
            }
            if (count($uniqueBrands) === 1) {
                return array_values($uniqueBrands)[0];
            }
            return array();
        }

        if (!empty($brandMatched)) {
            return $brandMatched[0];
        }

        return array();
    }

    /**
     * Factor brand-wide scope tokens (not concrete BH… ids).
     * Empty/NULL is Factor's own company-scope representation for some grants.
     *
     * @param mixed $value
     * @return bool
     */
    protected function isFactorBrandWideBranch($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array(
            $value,
            array('', '0', 'all', 'all_branches', 'all branches', 'company', 'company-wide', 'company_wide'),
            true
        );
    }

    /**
     * Branch id sent to Factor membership / module-access APIs.
     * Never send literal "All branches" — Factor resolves that as a missing branch.
     *
     * @param mixed $branchId
     * @return string
     */
    protected function factorBranchIdForApi($branchId)
    {
        $branchId = trim((string) $branchId);
        if ($this->isFactorBrandWideBranch($branchId)) {
            return '';
        }

        return $branchId;
    }

    /**
     * @param int $mainUserId
     * @return string
     */
    protected function newAuthCorrelationId($mainUserId)
    {
        return sprintf(
            'ag-auth-%d-%s',
            (int) $mainUserId,
            str_replace('.', '', uniqid('', true))
        );
    }

    /**
     * Narrow authorization diagnostics — never logs secrets or full profiles.
     *
     * @param string $correlationId
     * @param int $factorUserId
     * @param string $brandId
     * @param string $branchId
     * @param array $fields
     * @return void
     */
    protected function logAuthDecision($correlationId, $factorUserId, $brandId, $branchId, array $fields)
    {
        $parts = array(
            'corr=' . trim((string) $correlationId),
            'factor_user_id=' . (int) $factorUserId,
            'brand_id=' . strtoupper(trim((string) $brandId)),
            'branch_id=' . trim((string) $branchId),
        );
        foreach ($fields as $key => $value) {
            if (!is_scalar($value) && $value !== null) {
                continue;
            }
            $parts[] = preg_replace('/[^a-z0-9_]/', '', strtolower((string) $key))
                . '='
                . str_replace(array("\r", "\n"), ' ', (string) $value);
        }
        $line = 'API Guide auth: ' . implode(' ', $parts);
        // Logger threshold may be 0 in local AMPPS; keep an API Guide-owned trail.
        $dir = defined('WRITEPATH') ? rtrim(WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'api_guide' : '';
        if ($dir !== '') {
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (is_dir($dir) && is_writable($dir)) {
                @file_put_contents(
                    $dir . DIRECTORY_SEPARATOR . 'auth_decisions.log',
                    date('c') . ' ' . $line . PHP_EOL,
                    FILE_APPEND | LOCK_EX
                );
            }
        }
        log_message('error', $line);
    }

    /**
     * Customer assigned-access gate for a software and optional child module.
     *
     * Sales and CRM catalogue sections share one ERP entitlement.
     * An active sales_crm grant covers both sections. Separate sales or
     * crm grants and subscriptions are not ERP entitlements.
     */
    protected function isAssignedSoftwareChildAllowed(
        array $context,
        $softwareKey,
        $childKey
    ) {
        $softwareKey = strtolower(trim((string) $softwareKey));
        $childKey = strtolower(trim((string) $childKey));

        if ($softwareKey === '') {
            return false;
        }

        if (!$this->userHasAssignedModule($context, $softwareKey)) {
            return false;
        }

        // Factor grant and paid subscription are independent gates.
        if (!$this->softwareHasActiveSubscription($context, $softwareKey)) {
            return false;
        }

        return true;
    }

    /**
     * Customer/Developer group visibility under current or future subscription mode.
     *
     * @param array  $context
     * @param string $softwareKey
     * @param string $groupSlug
     * @return bool
     */
    public function canViewSoftwareGroup(array $context, $softwareKey, $groupSlug)
    {
        return $this->subscriptionVisibility()->groupIsAllowed(
            $context,
            $softwareKey,
            $groupSlug
        );
    }

    /**
     * Junior group visibility under an assigned software row.
     * Software-level assignment → all groups. Granular CC submodule map →
     * only listed groups (siblings denied).
     *
     * @param array  $context
     * @param string $softwareKey
     * @param string $groupSlug
     * @return bool
     */
    protected function juniorAssignedGroupIsAllowed(array $context, $softwareKey, $groupSlug)
    {
        $softwareKey = strtolower(trim((string) $softwareKey));
        $groupSlug = $this->normalizeModuleKey($groupSlug);
        if ($softwareKey === '' || $groupSlug === '') {
            return $groupSlug === '';
        }

        if (empty($context['subscription_granular_enabled'])) {
            return true;
        }

        $map = is_array($context['subscription_submodule_map'] ?? null)
            ? $context['subscription_submodule_map']
            : array();
        $softwareMap = null;
        foreach ($this->hierarchy()->equivalentSoftwareKeys($softwareKey) as $alias) {
            $alias = strtolower(trim((string) $alias));
            if ($alias !== '' && array_key_exists($alias, $map)) {
                $softwareMap = $map[$alias];
                break;
            }
        }
        if ($softwareMap === null && array_key_exists($softwareKey, $map)) {
            $softwareMap = $map[$softwareKey];
        }

        // Granular mode without a map for this software: keep software-level
        // assignment (all groups). Map present with zero groups: deny.
        if (!is_array($softwareMap)) {
            return true;
        }
        if (empty($softwareMap)) {
            return false;
        }

        return !empty($softwareMap['*']) || !empty($softwareMap[$groupSlug]);
    }

    protected function filterModulesByAssignedAccess(array $context, array $catalogModules)
    {
        $visible = array();

        foreach ($catalogModules as $module) {
            if (!is_array($module)) {
                continue;
            }

            $slug = strtolower(trim((string) ($module['slug'] ?? '')));

            if ($slug === 'users') {
                $visible[] = $module;
                continue;
            }

            $softwareKey = $this->hierarchy()->softwareAccessKeyForModule($module);
            $childKey = $this->hierarchy()->childAccessKeyForModule($module);

            if (
                $this->isAssignedSoftwareChildAllowed(
                    $context,
                    $softwareKey,
                    $childKey
                )
            ) {
                $visible[] = $module;
            }
        }

        return $visible;
    }

    /**
     * Customer-created users see only the software ids still inside the
     * inviting customer's current access. An empty list shows nothing.
     */
    protected function filterModulesForCustomerTeam(array $context, array $catalogModules)
    {
        $allowed = $this->customerTeamModuleIdMap($context);
        $visible = array();

        foreach ($catalogModules as $module) {
            if (!is_array($module)) {
                continue;
            }

            if (!empty($module['is_platform']) || strtolower(trim((string) ($module['slug'] ?? ''))) === 'users') {
                continue;
            }

            $moduleId = (int) ($module['id'] ?? 0);

            if ($moduleId > 0 && isset($allowed[$moduleId])) {
                $visible[] = $module;
            }
        }

        return $visible;
    }

    protected function filterEndpointsForCustomerTeam(array $context, array $endpoints)
    {
        $allowed = $this->customerTeamModuleIdMap($context);
        $visible = array();

        foreach ($endpoints as $endpoint) {
            if (!is_array($endpoint)) {
                continue;
            }

            $status = strtolower(trim((string) ($endpoint['status'] ?? 'active')));

            if ($status === 'archived') {
                continue;
            }

            $moduleId = (int) ($endpoint['module_id'] ?? 0);

            if ($moduleId <= 0 || !isset($allowed[$moduleId])) {
                continue;
            }
            if (empty($context['entitlement_discovery_complete'])) {
                continue;
            }
            $softwareKey = strtolower(trim((string) (
                $endpoint['access_module_key']
                ?? ($endpoint['software_key'] ?? ($endpoint['module_slug'] ?? ''))
            )));
            if ($softwareKey === '' || !$this->softwareHasActiveSubscription($context, $softwareKey)) {
                continue;
            }
            $visible[] = $endpoint;
        }

        return $visible;
    }

    protected function customerTeamModuleIdMap(array $context)
    {
        $map = array();
        $ids = isset($context['customer_team_module_ids']) && is_array($context['customer_team_module_ids'])
            ? $context['customer_team_module_ids']
            : array();

        foreach ($ids as $id) {
            $id = (int) $id;

            if ($id > 0) {
                $map[$id] = true;
            }
        }

        return $map;
    }

    /**
     * Effective software is the stored assignment intersected with the
     * inviting customer's current visible software.
     *
     * @param array $assignedIds
     * @param array $parentVisibleIds
     * @return array<int, int>
     */
    public function intersectSoftwareIds(array $assignedIds, array $parentVisibleIds)
    {
        $parent = array();

        foreach ($parentVisibleIds as $id) {
            $id = (int) $id;

            if ($id > 0) {
                $parent[$id] = $id;
            }
        }

        $effective = array();

        foreach ($assignedIds as $id) {
            $id = (int) $id;

            if ($id > 0 && isset($parent[$id])) {
                $effective[$id] = $id;
            }
        }

        return array_values($effective);
    }

    /**
     * The purchasing Customer linked to a real E-Factor user.
     *
     * Invited API Guide-only team members are customers too, but they do not
     * manage company access. Admin and Developer logins are not primary
     * Customers.
     */
    public function isPrimaryCustomer(array $context)
    {
        if (!empty($context['is_customer_team_member'])) {
            return false;
        }

        $type = strtolower(trim((string) ($context['api_guide_access_type'] ?? '')));

        if ($type !== 'customer') {
            return false;
        }

        $user = isset($context['api_guide_user']) && is_array($context['api_guide_user'])
            ? $context['api_guide_user']
            : array();
        $role = strtolower(trim((string) ($user['role'] ?? '')));

        if ($role !== 'customer') {
            return false;
        }

        if (!array_key_exists('efactor_user_id', $user) || $user['efactor_user_id'] === null) {
            return false;
        }

        $efactorUserId = (int) $user['efactor_user_id'];

        if ($efactorUserId <= 0) {
            return false;
        }

        $apiGuideUserId = (int) ($context['api_guide_user_id'] ?? ($user['id'] ?? 0));

        if ($apiGuideUserId <= 0) {
            return false;
        }

        $team = new \App\Models\APIGuide\APIGuideCustomerTeamModel();

        if ($team->tablesReady() && !empty($team->findByChildUserId($apiGuideUserId))) {
            return false;
        }

        return true;
    }

    public function canManageCustomerTeam(array $context)
    {
        return $this->isPrimaryCustomer($context);
    }

    /**
     * Admin Employee Directory managers: real Admin, or Lead Developer with
     * Roles & Permissions capability. Does not grant Customer team management.
     *
     * @param array $context
     * @return bool
     */
    public function canManageAdminTeam(array $context)
    {
        if (empty($context['can_access_api_guide'])) {
            return false;
        }
        $role = strtolower(trim((string) ($context['api_guide_access_type'] ?? '')));
        if ($role === 'admin') {
            return true;
        }
        if ($role === 'developer' && $this->isLeadDeveloperContext($context)) {
            return $this->can($context, 'manage_roles_permissions');
        }

        return false;
    }

    /**
     * Admin team Developer Role dropdown: Lead Developer and Junior Developer.
     * The generic developer role stays in the database as the account category.
     *
     * @return array
     */
    public function adminTeamAssignableDeveloperRoles()
    {
        $wanted = array('lead_developer', 'junior_developer');
        $out = array();
        foreach ($this->developerRoles->getActiveRoles() as $role) {
            if (!is_array($role)) {
                continue;
            }
            $key = strtolower(trim((string) ($role['role_key'] ?? '')));
            if (!in_array($key, $wanted, true)) {
                continue;
            }
            $out[] = $role;
        }
        usort($out, static function ($a, $b) {
            $order = array('lead_developer' => 0, 'junior_developer' => 1);
            $ak = strtolower(trim((string) ($a['role_key'] ?? '')));
            $bk = strtolower(trim((string) ($b['role_key'] ?? '')));
            return (isset($order[$ak]) ? $order[$ak] : 99) - (isset($order[$bk]) ? $order[$bk] : 99);
        });

        return $out;
    }

    /**
     * Roles the current actor may assign in Admin Employee Directory.
     * Lead Developers may assign Junior Developer only.
     *
     * @param array $context
     * @return array
     */
    public function adminTeamAssignableDeveloperRolesForContext(array $context)
    {
        $roles = $this->adminTeamAssignableDeveloperRoles();
        if (!$this->isLeadDeveloperContext($context)) {
            return $roles;
        }

        $out = array();
        foreach ($roles as $role) {
            if (!is_array($role)) {
                continue;
            }
            if (strtolower(trim((string) ($role['role_key'] ?? ''))) === 'junior_developer') {
                $out[] = $role;
            }
        }

        return $out;
    }

    /**
     * Factor grant access_level values for Admin team (Factor contract only).
     *
     * @return array
     */
    public function adminTeamFactorAccessLevels()
    {
        return array(
            array('value' => 'operator', 'label' => 'Operator'),
            array('value' => 'manager', 'label' => 'Manager'),
            array('value' => 'owner', 'label' => 'Owner'),
            array('value' => 'viewer', 'label' => 'Viewer'),
            array('value' => 'restricted', 'label' => 'Restricted'),
        );
    }

    /**
     * Factor access levels the actor may offer when inviting Admin-team employees.
     *
     * Lead Developers never inherit Manager/Owner delegation from their own
     * Factor grant. Those elevated levels are omitted from the Lead UI; every
     * module grant still requires a successful Factor HTTP grant at activation.
     *
     * @param array $context
     * @return array
     */
    public function adminTeamFactorAccessLevelsForContext(array $context)
    {
        $all = $this->adminTeamFactorAccessLevels();
        if (!$this->isLeadDeveloperContext($context)) {
            return $all;
        }

        // Fail closed: Lead may only select non-elevated Factor levels locally.
        // A Lead who is personally Manager/Owner still cannot offer those tiers
        // to Juniors without an independent Factor grant authorization.
        $allowed = array('restricted' => true, 'viewer' => true, 'operator' => true);
        $out = array();
        foreach ($all as $row) {
            $value = strtolower(trim((string) ($row['value'] ?? '')));
            if (!isset($allowed[$value])) {
                continue;
            }
            $out[] = $row;
        }

        return $out;
    }

    /**
     * True when a Lead may store/select the given Factor access level locally.
     * Manager and Owner are always denied for Lead actors; Factor HTTP grant
     * remains the only authority that can activate any level.
     *
     * @param array $context
     * @param string $level
     * @return bool
     */
    public function leadMayAssignFactorAccessLevel(array $context, $level)
    {
        $level = strtolower(trim((string) $level));
        if ($level === 'manager' || $level === 'owner') {
            return false;
        }
        foreach ($this->adminTeamFactorAccessLevelsForContext($context) as $row) {
            if (strtolower(trim((string) ($row['value'] ?? ''))) === $level) {
                return true;
            }
        }

        return false;
    }

    /**
     * Legacy API Guide-only team password sessions are NOT ERP grants.
     * Retain invitations and stored team records, but never allow a child
     * identity with no E-Factor session and no own ERP api_guide grant to
     * enter the portal by borrowing the parent Customer's ERP access.
     *
     * The existing base controller clears ag_team_user_id when this returns
     * an unauthenticated context. Real users must enter through buildContext()
     * with their own signed-in E-Factor user ID and ERP grant.
     */
    public function buildTeamMemberContext($childUserId)
    {
        return array(
            'authenticated' => false,
            'can_access_api_guide' => false,
            'can_manage_api_guide' => false,
            'is_api_guide_editor' => false,
            'main_user_id' => 0,
            'erp_user_id' => 0,
            'api_guide_user_id' => 0,
            'api_guide_user' => array(),
            'brand_id' => '',
            'branch_id' => '',
            'portal_access' => array(),
            'portal_permissions' => array(),
            'permissions' => array(),
            'active_module_keys' => array(),
            'subscription_state' => array(),
            'customer_subscription_keys' => array(),
            'subscription_provider_ok' => false,
            'subscription_level' => APIGuideSubscriptionVisibilityService::LEVEL_UNKNOWN,
            'subscription_granular_enabled' => false,
            'subscription_submodule_map' => array(),
            'subscription_message' => '',
            'api_guide_access_type' => '',
            'message' => 'Sign in through E-Factor with an account authorized for API Guide in ERP.',
        );
    }

    protected function applyCustomerEmployeeScope(array &$context, array $apiGuideUser)
    {
        $childUserId = (int) ($apiGuideUser['id'] ?? 0);
        $team = new \App\Models\APIGuide\APIGuideCustomerTeamModel();
        $member = $team->findByChildUserId($childUserId);
        if (empty($member)) {
            return;
        }

        $context['is_customer_team_member'] = true;
        $context['can_manage_api_guide'] = false;
        $context['is_api_guide_editor'] = false;
        $context['api_guide_access_type'] = 'customer';
        $context['customer_team_company_user_id'] = (int) ($member['company_ag_user_id'] ?? 0);

        $linkedFactorId = (int) ($apiGuideUser['efactor_user_id'] ?? 0);
        $profile = $team->profileByUser($childUserId);
        $identityStatus = strtolower(trim((string) ($profile['identity_status'] ?? '')));
        if ($linkedFactorId <= 0 || $identityStatus !== 'verified') {
            $context['can_access_api_guide'] = false;
            $context['customer_team_module_ids'] = array();
            $context['message'] = 'This employee must be Factor-verified with an active api_guide grant before entry.';
            return;
        }
        // Numeric legacy brand/branch values are not Factor organization IDs.
        $assignedBrandId = trim((string) ($member['brand_id'] ?? ''));
        $assignedBranchId = trim((string) ($member['branch_id'] ?? ''));
        if ($assignedBrandId === '' || preg_match('/^\d+$/', $assignedBrandId)) {
            $context['can_access_api_guide'] = false;
            $context['customer_team_module_ids'] = array();
            $context['message'] = 'This employee assignment has no valid Factor brand scope.';
            return;
        }

        $companyUserId = (int) ($member['company_ag_user_id'] ?? 0);
        $parent = $this->users->findById($companyUserId);
        $parentErpId = (int) ($parent['efactor_user_id'] ?? 0);
        if ($parentErpId <= 0) {
            $context['can_access_api_guide'] = false;
            $context['customer_team_module_ids'] = array();
            $context['message'] = 'This employee assignment has no authorized company.';
            return;
        }

        $parentContext = $this->buildContext(
            $parentErpId,
            '',
            $assignedBrandId,
            $assignedBranchId,
            array(),
            true
        );
        if (
            empty($parentContext['can_access_api_guide'])
            || !$this->employeeCompanyIsAuthorized($parentContext, $member)
        ) {
            $context['can_access_api_guide'] = false;
            $context['customer_team_module_ids'] = array();
            $context['message'] = trim((string) ($parentContext['message'] ?? '')) !== ''
                && empty($parentContext['can_access_api_guide'])
                ? (string) $parentContext['message']
                : 'This employee is not authorized for that company or branch.';
            return;
        }
        foreach (array(
            'entitlement_state',
            'entitlement_discovery_complete',
            'entitlement_endpoint',
            'entitlement_http_status',
            'live_entitlements',
            'subscription_provider_ok',
            'subscription_message',
            'subscription_level',
            'customer_subscription_keys',
            'subscription_state',
        ) as $entitlementField) {
            if (array_key_exists($entitlementField, $parentContext)) {
                $context[$entitlementField] = $parentContext[$entitlementField];
            }
        }

        $catalog = new APIGuideCatalogService();
        $parentVisible = $this->filterVisibleModules($parentContext, $catalog->allModules());
        $parentIds = array();
        foreach ($parentVisible as $module) {
            if (!is_array($module) || !empty($module['is_platform'])) {
                continue;
            }
            if (strtolower(trim((string) ($module['slug'] ?? ''))) === 'users') {
                continue;
            }
            $moduleId = (int) ($module['id'] ?? 0);
            if ($moduleId > 0) {
                $parentIds[] = $moduleId;
            }
        }

        $context['customer_team_module_ids'] = $this->intersectSoftwareIds(
            $team->assignedModuleIds((int) ($member['id'] ?? 0)),
            $parentIds
        );
        $context['brand_name'] = (string) ($parentContext['brand_name'] ?? $context['brand_name']);

        $session = \Config\Services::session();
        $stamp = (int) $session->get('ag_employee_login_stamp');
        if ($stamp !== $childUserId) {
            $team->recordLogin($childUserId);
            $session->set('ag_employee_login_stamp', $childUserId);
        }
        $this->lockCustomerEmployeeViewOnly($context);
    }

    protected function lockCustomerEmployeeViewOnly(array &$context)
    {
        $permissions = $this->permissionsForRole('customer');
        foreach ($permissions as $key => $allowed) {
            $permissions[$key] = ($key === 'view_docs');
        }
        $context['permissions'] = $permissions;
        $context['can_manage_api_guide'] = false;
        $context['is_api_guide_editor'] = false;
        $context['can_access_api_guide'] = true;
    }

    public function isErpOwner($userId, $brandId, $branchId)
    {
        $userId = (int) $userId;
        $brandId = trim((string) $brandId);
        if ($userId <= 0 || $brandId === '') {
            return false;
        }

        try {
            $client = new APIGuideFactorAuthorizationClient();
            $ownership = $client->ownershipCheck($userId, $brandId);
            $data = is_array($ownership['data'] ?? null) ? $ownership['data'] : array();
            if (!empty($data['is_current_owner']) || !empty($data['owner_verified'])) {
                return true;
            }
            $check = $client->moduleAccessCheck($userId, $brandId, trim((string) $branchId), 'api_guide');
            $access = is_array($check['data']['access'] ?? null) ? $check['data']['access'] : array();
            return strtolower(trim((string) ($access['access_level'] ?? ''))) === 'owner';
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Company Owner keeps the platform role (admin/developer/customer) and
     * receives local company-management capabilities when Factor ownership
     * (or Factor grant access_level=owner) is confirmed.
     *
     * @param array $permissions
     * @param string $role
     * @return array
     */
    protected function applyCompanyOwnerPermissions(array $permissions, $role)
    {
        $role = strtolower(trim((string) $role));
        // Admin already has full platform rights.
        if ($role === 'admin') {
            return $permissions;
        }

        $ownerKeys = array(
            'view_docs' => true,
            'use_api_tester' => true,
            'view_history' => true,
            'manage_customer_team' => true,
            'manage_employee_directory' => true,
        );
        foreach ($ownerKeys as $key => $allowed) {
            if ($allowed) {
                $permissions[$key] = true;
            }
        }

        return $permissions;
    }

    protected function displayName(array $user)
    {
        $name = trim((string) ($user['display_name'] ?? ''));

        if ($name !== '') {
            return $name;
        }

        $name = trim(
            (string) ($user['first_name'] ?? '') . ' ' .
            (string) ($user['last_name'] ?? '')
        );

        return $name !== '' ? $name : 'E-Factor User';
    }

    protected function email(array $user)
    {
        $email = trim((string) ($user['email'] ?? ''));

        if ($email !== '') {
            return $email;
        }

        return trim((string) ($user['external_email'] ?? ''));
    }
}
