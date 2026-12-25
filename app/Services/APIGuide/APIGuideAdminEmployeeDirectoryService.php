<?php

namespace App\Services\APIGuide;

use App\Models\APIGuide\APIGuideAdminTeamModel;
use App\Models\APIGuide\APIGuideDeveloperModuleAccessModel;
use App\Models\APIGuide\APIGuideUserModel;

/**
 * API Guide Admin Employee Directory.
 *
 * Ports the Finance directory flow (verify, invite, refresh, confirm)
 * onto api_guide_db. Admin team employees are Developers with a Factor access level.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideAdminEmployeeDirectoryService
{
    const ACCESS_LEVEL = 'viewer';

    const FACTOR_ACCESS_LEVELS = array('operator','manager','owner','viewer','restricted');

    const DEVELOPER_ROLE_KEYS = array('lead_developer','developer','junior_developer');

    /** @var APIGuideAdminTeamModel */
    protected $team;

    /** @var APIGuideAdminTeamSupport */
    protected $directory;

    /** @var APIGuideUserModel */
    protected $users;

    public function __construct()
    {
        $this->team = new APIGuideAdminTeamModel();
        $this->directory = new APIGuideAdminTeamSupport();
        $this->users = new APIGuideUserModel();
    }

    public function pageData(array $context, $refreshIdentity = false)
    {
        $users = $this->loadUsers($context);
        /*
         * A directory reload must not keep a registered Factor account on
         * Pending Verification. Unresolved rows are confirmed with the Factor
         * identity API. Verified rows stay verified when a grant is absent.
         */
        $sync = $this->enrichUsers($context, $users, (bool) $refreshIdentity, !$refreshIdentity);
        $users = $sync['users'];
        $software = $this->directory->assignableSoftware($context);
        $access = new APIGuideAccessService();

        return array(
            'summary' => $this->summary($users),
            'users' => $users,
            'software' => $software,
            'software_state' => (string) ($context['entitlement_state'] ?? ''),
            'software_message' => (string) ($context['entitlement_state'] ?? '') === 'unavailable'
                ? (string) ($context['subscription_message'] ?? 'Software entitlements could not be loaded from Control Center.')
                : '',
            'departments' => array('Administration', 'Engineering', 'IT', 'Operations', 'Product', 'QA', 'Support', 'Other'),
            'developer_roles' => $access->adminTeamAssignableDeveloperRolesForContext($context),
            'factor_access_levels' => $access->adminTeamFactorAccessLevelsForContext($context),
            'can_delete' => 1,
            'apk_url' => (new APIGuideEfactorIdentityApiService())->apkUrl(),
            'identity_sync' => $sync['meta'],
            'access_level' => self::ACCESS_LEVEL,
            'team_scope' => $access->isLeadDeveloperContext($context) ? 'lead' : 'admin',
            'actor_is_lead' => $access->isLeadDeveloperContext($context) ? 1 : 0,
        );
    }

    public function verifyFactorUser($externalUserId, $email, $phone, $name, $companyId = '')
    {
        $identity = new APIGuideEfactorIdentityApiService();
        $lookup = $identity->lookupUser(
            $email,
            (int) $externalUserId,
            trim((string) $companyId),
            '',
            $phone,
            $name
        );
        if (empty($lookup['api_available'])) {
            return array(
                'success' => false,
                'found' => false,
                'unavailable' => true,
                'api_available' => false,
                'message' => 'Unable to verify eFactor identity right now.',
            );
        }

        $data = is_array($lookup['data'] ?? null) ? $lookup['data'] : array();
        $exists = !empty($data['exists']) || !empty($data['account_exists']);
        if (!$exists) {
            return array(
                'success' => true,
                'found' => false,
                'exists' => false,
                'usable' => false,
                'can_invite' => true,
                'wrong_company' => false,
                'identity_status' => 'not_registered',
                'message' => 'No eFactor account found.',
                'user' => array(),
            );
        }

        $mainUserId = (int) ($data['main_user_id'] ?? $data['id'] ?? $data['user_id'] ?? 0);
        $accountStatus = strtolower((string) ($data['account_status'] ?? 'active'));
        $usable = $accountStatus === 'active';
        $wrongCompany = false;
        $companyId = trim((string) $companyId);
        if ($companyId !== '') {
            $returnedBrand = trim((string) (
                $data['brand_id'] ?? $data['company_id'] ?? $data['brand_code'] ?? ''
            ));
            if ($returnedBrand !== '' && strcasecmp($returnedBrand, $companyId) !== 0) {
                $usable = false;
                $wrongCompany = true;
            }
        }
        if ($phone !== '' && !empty($data['phone'])) {
            $stored = preg_replace('/\D+/', '', (string) $data['phone']);
            $want = preg_replace('/\D+/', '', $phone);
            if ($stored !== '' && $want !== '' && substr($stored, -10) !== substr($want, -10)) {
                $usable = false;
            }
        }
        $hasLoggedIn = !empty($data['has_logged_in']);
        $user = array(
            'id' => $mainUserId,
            'external_user_id' => $mainUserId,
            'main_user_id' => $mainUserId,
            'display_name' => (string) ($data['name'] ?? $data['display_name'] ?? ''),
            'full_name' => (string) ($data['name'] ?? $data['display_name'] ?? ''),
            'email' => (string) ($data['email'] ?? $email),
            'phone' => (string) ($data['phone'] ?? $data['mobile'] ?? ''),
            'job_title' => (string) ($data['job_title'] ?? ''),
            'account_status' => $accountStatus !== '' ? $accountStatus : 'active',
            'has_logged_in' => $hasLoggedIn,
            'first_login_at' => $data['first_login_at'] ?? null,
            'last_login_at' => $data['last_login_at'] ?? null,
            'identity_status' => (string) ($data['identity_status'] ?? 'registered'),
            'brand_id' => (string) ($data['brand_id'] ?? $data['company_id'] ?? ''),
        );
        $message = 'eFactor account found.';
        if ($wrongCompany) {
            $message = 'eFactor account found, but it does not belong to this company.';
        } elseif ($hasLoggedIn) {
            $message = 'Employee successfully logged into eFactor.';
        } elseif ($mainUserId > 0) {
            $message = 'Employee has registered but has not logged in.';
        }

        return array(
            'success' => true,
            'found' => true,
            'exists' => true,
            'usable' => $usable,
            'wrong_company' => $wrongCompany,
            'can_invite' => false,
            'confirmed' => false,
            'message' => $usable ? $message : (
                $wrongCompany
                    ? $message
                    : 'eFactor account found but is inactive or does not match.'
            ),
            'user' => $user,
        );
    }

    /**
     * Lookup-only Factor verification. Optionally persists needs_verify on
     * an existing employee. Never confirms identity or assigns software.
     */
    public function verifyEmployee(array $context, array $payload)
    {
        $email = strtolower(trim((string) ($payload['email'] ?? $payload['user_email'] ?? '')));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $name = trim((string) ($payload['name'] ?? $payload['display_name'] ?? $payload['user_name'] ?? ''));
        $externalUserId = (int) ($payload['external_user_id'] ?? $payload['factor_user_id'] ?? 0);
        $brandId = trim((string) ($context['brand_id'] ?? ''));
        $result = $this->verifyFactorUser(
            $externalUserId,
            $email,
            $phone,
            $externalUserId > 0 ? '' : $name,
            $brandId
        );
        if (!empty($result['unavailable']) || empty($result['success'])) {
            return $result;
        }

        $memberId = (int) ($payload['member_id'] ?? $payload['finance_user_id'] ?? 0);
        if ($memberId <= 0) {
            return $result;
        }

        $member = $this->ownedMember($context, $memberId);
        if (empty($member)) {
            return array(
                'success' => false,
                'found' => false,
                'message' => 'You cannot verify that employee.',
            );
        }

        $childId = (int) ($member['child_ag_user_id'] ?? 0);
        $profile = $this->team->profileByUser($childId);
        $current = strtolower((string) ($profile['identity_status'] ?? ''));
        if (!empty($result['wrong_company'])) {
            $this->team->saveIdentity($childId, array(
                'identity_status' => 'needs_verify',
                'pending_factor_user_id' => null,
            ));
            $result['identity_status'] = 'needs_verify';
            $result['identity_label'] = 'Needs to Verify';
            $result['can_invite'] = false;
            return $result;
        }

        if (!empty($result['found']) && !empty($result['usable'])) {
            $user = is_array($result['user'] ?? null) ? $result['user'] : array();
            $factorId = (int) ($user['main_user_id'] ?? 0);
            $employeeEmail = strtolower(trim((string) ($profile['email'] ?? $email)));
            $factorEmail = strtolower(trim((string) ($user['email'] ?? '')));
            $emailOk = $employeeEmail === '' || $factorEmail === '' || $employeeEmail === $factorEmail;
            $status = ($factorId > 0 && $emailOk) ? 'verified' : 'needs_verify';
            if ($status === 'verified' && !$this->team->linkFactorIdentity($childId, $factorId)) {
                $status = 'needs_verify';
            }
            $this->team->saveIdentity($childId, array(
                'identity_status' => $status,
                'pending_factor_user_id' => $status === 'verified' ? null : ($factorId > 0 ? $factorId : null),
                'last_login_at' => $user['last_login_at'] ?? null,
                'first_login_at' => $user['first_login_at'] ?? null,
                'phone' => trim((string) ($user['phone'] ?? $phone)) !== ''
                    ? trim((string) ($user['phone'] ?? $phone))
                    : ($profile['phone'] ?? null),
            ));
            $result['identity_status'] = $status;
            $result['identity_label'] = $status === 'verified' ? 'Verified User' : 'Needs to Verify';
            $result['can_invite'] = false;
            if ($status === 'verified') {
                $access = $this->attachAccessAction($context, array(
                    'identity_status' => 'verified',
                    'efactor_user_id' => $factorId,
                    'main_user_id' => $factorId,
                    'work_email' => $email,
                ));
                $result['access_action'] = (string) ($access['access_action'] ?? '');
                $result['access_action_label'] = (string) ($access['access_action_label'] ?? '');
                $result['can_authorize_access'] = !empty($access['can_authorize_access']);
                $result['message'] = 'Verified User.'
                    . ($result['access_action_label'] !== '' ? ' ' . $result['access_action_label'] . '.' : '');
            }
            return $result;
        }

        $inactive = !empty($result['found']) && empty($result['usable']);
        $this->team->saveIdentity($childId, array(
            'identity_status' => $inactive ? 'account_disabled' : 'not_registered',
            'pending_factor_user_id' => null,
        ));
        $result['identity_status'] = $inactive ? 'account_disabled' : 'not_registered';
        $result['identity_label'] = $inactive ? 'Account Disabled' : 'Not Registered';
        $result['can_invite'] = !$inactive;
        return $result;
    }

    public function saveEmployee(array $context, array $payload)
    {
        $name = trim(strip_tags((string) ($payload['display_name'] ?? $payload['full_name'] ?? $payload['name'] ?? '')));
        $email = strtolower(trim((string) ($payload['email'] ?? $payload['work_email'] ?? '')));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Name and a valid email are required.');
        }

        // Factor identity is confirmed here. The form card is not stored by itself.
        $phone = trim((string) ($payload['phone'] ?? ''));
        $pendingFactorId = (int) ($payload['external_user_id'] ?? $payload['factor_user_id'] ?? 0);
        $resolvedIdentity = $this->identityForSave($context, $email, $phone, $name, $pendingFactorId);
        $identityStatus = (string) ($resolvedIdentity['identity_status'] ?? 'pending_verification');
        $linkedFactorId = (int) ($resolvedIdentity['factor_user_id'] ?? 0);
        if ($identityStatus !== 'verified') {
            $linkedFactorId = 0;
        }

        $access = new APIGuideAccessService();
        $isLead = $access->isLeadDeveloperContext($context)
            && strtolower((string) ($context['api_guide_access_type'] ?? '')) !== 'admin';
        $developerRole = $this->normalizeDeveloperRole($payload['developer_role_key'] ?? '');
        if ($isLead && $developerRole !== '' && $developerRole !== 'junior_developer') {
            return array('success' => false, 'message' => 'Lead Developers may add Junior Developers only.');
        }
        if ($isLead) {
            // Lead actors cannot choose or escalate beyond Junior Developer.
            $developerRole = 'junior_developer';
        }
        $factorAccess = $this->normalizeFactorAccessLevel($payload['factor_access_level'] ?? 'viewer');
        if ($developerRole === '' || $developerRole === 'developer') {
            return array('success' => false, 'message' => 'Select Lead Developer or Junior Developer.');
        }

        $software = $this->softwareSelectionForRole($context, $developerRole, $payload);
        if (empty($software['ok'])) {
            return array(
                'success' => false,
                'message' => (string) ($software['message'] ?? 'Software selection is not allowed.'),
            );
        }
        if ($isLead && $developerRole !== 'junior_developer') {
            return array('success' => false, 'message' => 'Lead Developers may add Junior Developers only.');
        }
        if ($isLead && !$access->leadMayAssignFactorAccessLevel($context, $factorAccess)) {
            return array(
                'success' => false,
                'message' => 'That Factor Access Level is outside your authorized delegation scope.',
            );
        }

        $saved = $this->upsertEmployee($context, array(
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'department' => (string) ($payload['department'] ?? ''),
            'designation' => (string) ($payload['designation'] ?? ''),
            'status' => (string) ($payload['status'] ?? 'active'),
            'identity_status' => $identityStatus,
            'pending_factor_user_id' => $identityStatus === 'verified' ? null : ($pendingFactorId > 0 ? $pendingFactorId : null),
            'efactor_user_id' => $linkedFactorId,
            'last_login_at' => $resolvedIdentity['last_login_at'] ?? null,
            'first_login_at' => $resolvedIdentity['first_login_at'] ?? null,
            'developer_role_key' => $developerRole,
            'factor_access_level' => $factorAccess,
            // Selections stay pending until Confirm Employee activates them.
            'software_ids' => $software['module_ids'],
            'software_access_status' => 'pending',
        ));
        if (empty($saved['success'])) {
            return $saved;
        }

        $pendingCount = count($software['module_ids']);

        return array(
            'success' => true,
            'message' => 'Employee saved successfully.',
            'member_id' => (int) $saved['member_id'],
            'finance_user_id' => (int) $saved['member_id'],
            'child_id' => (int) $saved['child_id'],
            'identity_status' => $identityStatus,
            'identity_label' => $identityStatus === 'verified' ? 'Verified User' : (
                $identityStatus === 'not_registered' ? 'Not Registered' : 'Pending Verification'
            ),
            'can_invite' => $identityStatus !== 'verified' && $identityStatus !== 'account_disabled',
            'software_ids' => $software['module_ids'],
            'software_access_status' => 'pending',
        );
    }

    public function updateEmployee(array $context, array $payload)
    {
        $member = $this->ownedMember($context, (int) ($payload['member_id'] ?? $payload['finance_user_id'] ?? 0));
        if (empty($member)) {
            return array('success' => false, 'message' => 'You cannot manage that employee.');
        }
        $childId = (int) ($member['child_ag_user_id'] ?? 0);
        $child = $this->users->findById($childId);
        if (empty($child) || strtolower((string) ($child['role'] ?? '')) !== 'developer') {
            return array('success' => false, 'message' => 'This account cannot be edited.');
        }

        if (!empty($payload['confirm_identity'])) {
            return array(
                'success' => false,
                'message' => 'Use Confirm Employee to confirm Factor identity. Save Changes updates work details only.',
            );
        }

        $name = trim(strip_tags((string) ($payload['display_name'] ?? $child['display_name'] ?? '')));
        $email = strtolower(trim((string) ($payload['email'] ?? $child['email'] ?? '')));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Name and a valid email are required.');
        }

        $status = strtolower(trim((string) ($payload['status'] ?? $member['status'] ?? 'active')));
        if (!in_array($status, array('active', 'inactive'), true)) {
            $status = 'active';
        }

        $access = new APIGuideAccessService();
        $isLead = $access->isLeadDeveloperContext($context)
            && strtolower((string) ($context['api_guide_access_type'] ?? '')) !== 'admin';
        $profileEarly = $this->team->profileByUser($childId);
        $existingRole = $this->normalizeDeveloperRole(
            ($profileEarly['developer_role_key'] ?? '') !== ''
                ? $profileEarly['developer_role_key']
                : ($child['developer_role_key'] ?? '')
        );
        $postedRole = $this->normalizeDeveloperRole($payload['developer_role_key'] ?? '');
        if ($isLead && $postedRole !== '' && $postedRole !== 'junior_developer') {
            return array('success' => false, 'message' => 'Lead Developers may manage Junior Developers only.');
        }
        if ($isLead) {
            $developerRole = 'junior_developer';
        } elseif ($postedRole === '') {
            $developerRole = $existingRole;
        } elseif ($postedRole === 'developer' && $existingRole !== 'developer') {
            return array('success' => false, 'message' => 'Select Lead Developer or Junior Developer.');
        } else {
            $developerRole = $postedRole;
        }
        $factorAccess = $this->normalizeFactorAccessLevel($payload['factor_access_level'] ?? 'viewer');
        if ($developerRole === '') {
            return array('success' => false, 'message' => 'Select Lead Developer or Junior Developer.');
        }
        if ($isLead && $developerRole !== 'junior_developer') {
            return array('success' => false, 'message' => 'Lead Developers may manage Junior Developers only.');
        }
        if ($isLead && !$access->leadMayAssignFactorAccessLevel($context, $factorAccess)) {
            return array(
                'success' => false,
                'message' => 'That Factor Access Level is outside your authorized delegation scope.',
            );
        }

        $db = \Config\APIGuide_Database::ci();
        $parts = preg_split('/\s+/', $name, 2);
        $db->table('ag_users')->where('id', $childId)->where('role', 'developer')->update(array(
            'display_name' => $name,
            'first_name' => isset($parts[0]) ? $parts[0] : $name,
            'last_name' => isset($parts[1]) ? $parts[1] : null,
            'email' => $email,
            'developer_role_key' => $developerRole,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $this->team->setMemberStatus((int) $member['id'], $status);
        $this->team->saveIdentity($childId, array(
            'phone' => trim((string) ($payload['phone'] ?? '')) !== '' ? trim((string) $payload['phone']) : null,
            'department' => trim((string) ($payload['department'] ?? '')) !== '' ? trim((string) $payload['department']) : null,
            'designation' => trim((string) ($payload['designation'] ?? '')) !== '' ? trim((string) $payload['designation']) : null,
            'access_level' => self::ACCESS_LEVEL,
            'factor_access_level' => $factorAccess,
            'developer_role_key' => $developerRole,
            'api_guide_role_id' => null,
        ));

        $profile = $this->team->profileByUser($childId);
        $identity = strtolower((string) ($profile['identity_status'] ?? ''));
        $linked = (int) ($child['efactor_user_id'] ?? 0);
        $confirmed = ($identity === 'verified' || $identity === 'api_guide_access_pending') && $linked > 0;

        if (array_key_exists('software_ids', $payload) || $developerRole === 'lead_developer') {
            $applied = $this->applyDeveloperSoftware($context, $member, $developerRole, $payload, $confirmed);
            if (empty($applied['success'])) {
                $db->table('ag_users')->where('id', $childId)->where('role', 'developer')->update(array(
                    'developer_role_key' => $existingRole !== '' ? $existingRole : null,
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
                $this->team->saveIdentity($childId, array(
                    'developer_role_key' => $existingRole !== '' ? $existingRole : null,
                ));

                return $applied;
            }

            return array(
                'success' => true,
                'message' => (string) ($applied['message'] ?? 'Employee details saved.'),
                'member_id' => (int) $member['id'],
                'finance_user_id' => (int) $member['id'],
                'software_ids' => isset($applied['software_ids']) ? $applied['software_ids'] : array(),
                'software_access_status' => (string) ($applied['software_access_status'] ?? ''),
            );
        }

        return array(
            'success' => true,
            'message' => 'Employee details saved.',
            'member_id' => (int) $member['id'],
            'finance_user_id' => (int) $member['id'],
        );
    }

    public function confirmEmployee(array $context, array $payload)
    {
        $member = $this->ownedMember($context, (int) ($payload['member_id'] ?? $payload['finance_user_id'] ?? 0));
        if (empty($member)) {
            return array('success' => false, 'message' => 'You cannot manage that employee.');
        }

        $childId = (int) ($member['child_ag_user_id'] ?? 0);
        $child = $this->users->findById($childId);
        if (empty($child) || strtolower((string) ($child['role'] ?? '')) !== 'developer') {
            return array('success' => false, 'message' => 'This account cannot be confirmed.');
        }

        $profile = $this->team->profileByUser($childId);
        $current = strtolower((string) ($profile['identity_status'] ?? ''));
        $linkedFactor = (int) ($child['efactor_user_id'] ?? 0);
        if (in_array($current, array('verified', 'api_guide_access_pending'), true) && $linkedFactor > 0) {
            $this->team->saveIdentity($childId, array('identity_status' => 'verified'));
            $factorAccessLevel = $this->normalizeFactorAccessLevel($profile['factor_access_level'] ?? 'viewer');
            $workflow = new APIGuideEmployeeFactorWorkflowService();
            $auth = $workflow->authorizeForActivation($this->grantContext($context, $member), $linkedFactor, $factorAccessLevel, true, true);
            $message = empty($auth['ready'])
                ? 'Verified User. ' . (string) ($auth['message'] ?? 'API Guide access is not active yet.')
                : 'Verified User. API Guide Access Active.';

            return array(
                'success' => true,
                'message' => $message,
                'member_id' => (int) $member['id'],
                'finance_user_id' => (int) $member['id'],
                'identity_status' => 'verified',
                'identity_label' => 'Verified User',
                'factor_authorization' => $auth,
            );
        }

        $factorId = (int) ($payload['external_user_id'] ?? $payload['factor_user_id'] ?? 0);
        if ($factorId <= 0) {
            $factorId = (int) ($profile['pending_factor_user_id'] ?? $linkedFactor);
        }
        if ($factorId <= 0 || $current !== 'needs_verify') {
            return array(
                'success' => false,
                'message' => 'Confirm Employee requires a successful Verify eFactor result first.',
            );
        }

        $email = strtolower(trim((string) ($child['email'] ?? '')));
        $phone = trim((string) ($profile['phone'] ?? ''));
        $confirmed = $this->confirmIdentity($context, $childId, $email, $phone, $factorId);
        if (empty($confirmed['success'])) {
            return $confirmed;
        }

        $factorAccessLevel = $this->normalizeFactorAccessLevel(
            $profile['factor_access_level'] ?? 'viewer'
        );
        $workflow = new APIGuideEmployeeFactorWorkflowService();
        $auth = $workflow->authorizeForActivation(
            $this->grantContext($context, $member),
            (int) ($confirmed['factor_user_id'] ?? $factorId),
            $factorAccessLevel,
            true,
            true
        );
        if (empty($auth['ready'])) {
            $this->team->saveIdentity($childId, array(
                'identity_status' => 'verified',
                'access_level' => self::ACCESS_LEVEL,
                'factor_access_level' => $factorAccessLevel,
            ));

            return array(
                'success' => true,
                'message' => 'Employee identity linked. '
                    . (string) ($auth['message'] ?? 'Factor authorization remains pending for approved membership/module grant.'),
                'member_id' => (int) $member['id'],
                'finance_user_id' => (int) $member['id'],
                'identity_status' => 'verified',
                'software_pending' => true,
                'factor_authorization' => $auth,
            );
        }

        // Activate previously selected software after Factor confirmation.
        $activated = $this->activatePendingSoftware($context, $member);
        if (empty($activated['success'])) {
            return array(
                'success' => true,
                'message' => 'Employee confirmed. ' . (string) ($activated['message'] ?? 'Selected software remains inactive until Factor entitlement succeeds.'),
                'member_id' => (int) $member['id'],
                'finance_user_id' => (int) $member['id'],
                'identity_status' => 'verified',
                'software_pending' => true,
                'software_activation' => $activated,
                'factor_authorization' => $auth,
            );
        }

        $activeIds = isset($activated['software_ids']) && is_array($activated['software_ids'])
            ? $activated['software_ids']
            : array();
        $message = empty($activeIds)
            ? 'Employee confirmed. No software was selected for activation.'
            : 'Employee confirmed. Selected software access is now Active.';

        return array(
            'success' => true,
            'message' => $message,
            'member_id' => (int) $member['id'],
            'finance_user_id' => (int) $member['id'],
            'identity_status' => 'verified',
            'software_pending' => empty($activeIds),
            'software_ids' => $activeIds,
            'software_access_status' => empty($activeIds) ? 'pending' : 'active',
            'factor_authorization' => $auth,
        );
    }

    public function assignSoftware(array $context, array $payload)
    {
        $member = $this->ownedMember($context, (int) ($payload['member_id'] ?? $payload['finance_user_id'] ?? 0));
        if (empty($member)) {
            return array('success' => false, 'message' => 'You cannot manage that employee.');
        }

        $childId = (int) ($member['child_ag_user_id'] ?? 0);
        $child = $this->users->findById($childId);
        $profile = $this->team->profileByUser($childId);
        $identity = strtolower((string) ($profile['identity_status'] ?? ''));
        $linked = (int) ($child['efactor_user_id'] ?? 0);
        if (($identity !== 'verified' && $identity !== 'api_guide_access_pending') || $linked <= 0) {
            return array(
                'success' => false,
                'message' => 'Assign Software is available only after the employee is confirmed.',
            );
        }

        $brandId = strtoupper(trim((string) ($member['brand_id'] ?? ($context['brand_id'] ?? ''))));
        $branchId = trim((string) ($member['branch_id'] ?? ($context['branch_id'] ?? '')));
        if ($brandId === '' || preg_match('/^\d+$/', $brandId)) {
            return array(
                'success' => false,
                'message' => 'Employee brand/branch must be valid Factor organization IDs before assignment.',
            );
        }

        $software = $this->selectedSoftware($context, $payload);
        if (empty($software['ok'])) {
            return array('success' => false, 'message' => (string) ($software['message'] ?? 'Software selection is not allowed.'));
        }
        if (empty($software['module_ids'])) {
            return array('success' => false, 'message' => 'Select at least one eligible subscribed software.');
        }

        $profileForGrant = $this->team->profileByUser($childId);
        $factorAccessLevel = $this->normalizeFactorAccessLevel(
            $payload['factor_access_level'] ?? ($profileForGrant['factor_access_level'] ?? 'viewer')
        );
        $accessGate = new APIGuideAccessService();
        $isLeadActor = $accessGate->isLeadDeveloperContext($context)
            && strtolower((string) ($context['api_guide_access_type'] ?? '')) !== 'admin';
        if ($isLeadActor && !$accessGate->leadMayAssignFactorAccessLevel($context, $factorAccessLevel)) {
            $this->team->saveIdentity($childId, array(
                'identity_status' => 'verified',
                'access_level' => self::ACCESS_LEVEL,
            ));

            return array(
                'success' => false,
                'message' => 'Factor Access Level is outside your authorized delegation scope. A Lead cannot assign Manager or Owner from their own grant. Software remains inactive.',
                'identity_status' => 'verified',
            );
        }

        $workflow = new APIGuideEmployeeFactorWorkflowService();
        $auth = $workflow->authorizeForActivation(
            array_merge($context, array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
            )),
            $linked,
            $factorAccessLevel,
            true,
            true
        );
        if (empty($auth['ready'])) {
            $this->team->saveIdentity($childId, array(
                'identity_status' => 'verified',
                'access_level' => self::ACCESS_LEVEL,
                'factor_access_level' => $factorAccessLevel,
            ));

            return array(
                'success' => false,
                'message' => (string) ($auth['message'] ?? 'Factor authorization is required before software activation.'),
                'identity_status' => 'verified',
                'factor_authorization' => $auth,
            );
        }

        $this->team->replaceSoftware((int) $member['id'], $software['module_ids'], 'active');
        $this->team->saveIdentity($childId, array(
            'identity_status' => 'verified',
            'access_level' => self::ACCESS_LEVEL,
            'factor_access_level' => $factorAccessLevel,
        ));
        $db = \Config\APIGuide_Database::ci();
        $db->table('ag_users')->where('id', $childId)->update(array(
            'brand_id' => $brandId,
            'branch_id' => $branchId !== '' ? $branchId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ));

        return array(
            'success' => true,
            'message' => 'Software access updated after Factor grant confirmation.',
            'member_id' => (int) $member['id'],
            'finance_user_id' => (int) $member['id'],
            'software_ids' => $software['module_ids'],
            'software_access_status' => 'active',
            'identity_status' => 'verified',
            'factor_authorization' => $auth,
        );
    }

    /**
     * After Confirm Employee: revalidate subscriptions + Factor membership/grant,
     * then mark Pending Access selections Active. Does nothing if none pending.
     *
     * @param array $context
     * @param array $member
     * @return array
     */
    protected function activatePendingSoftware(array $context, array $member)
    {
        $memberId = (int) ($member['id'] ?? 0);
        $assignments = $this->team->softwareAssignments($memberId);
        $pendingIds = array();
        foreach ($assignments as $row) {
            if (($row['access_status'] ?? '') === 'pending') {
                $pendingIds[] = (int) $row['module_id'];
            }
        }
        if (empty($pendingIds)) {
            return array(
                'success' => true,
                'message' => 'No pending software selections.',
                'software_ids' => array(),
            );
        }

        return $this->assignSoftware($context, array(
            'member_id' => $memberId,
            'finance_user_id' => $memberId,
            'software_ids' => $pendingIds,
        ));
    }

    public function deleteEmployee(array $context, array $payload)
    {
        $memberId = (int) ($payload['member_id'] ?? $payload['finance_user_id'] ?? 0);
        $member = $this->ownedMember($context, $memberId);
        if (empty($member)) {
            return array('success' => false, 'message' => 'You cannot manage that employee.');
        }
        $result = $this->directory->deleteEmployee($context, $memberId);
        if (empty($result['ok'])) {
            return array('success' => false, 'message' => (string) ($result['message'] ?? 'Employee could not be deleted.'));
        }

        return array(
            'success' => true,
            'message' => 'Employee removed from API Guide. Their eFactor account was not deleted.',
        );
    }

    /**
     * Legacy Accept Invitation / local password creation is retired.
     * Employees must register or sign in through E-Factor.
     *
     * @param string $token
     * @param string $password
     * @param string $confirm
     * @return array
     */
    public function acceptInvite($token, $password, $confirm)
    {
        return array(
            'ok' => false,
            'message' => 'API Guide no longer creates local passwords. Download the E-Factor app and sign in or register with your invited email.',
        );
    }

    public function sendInvitation(array $context, array $payload, $resend = false)
    {
        $memberId = (int) ($payload['member_id'] ?? $payload['finance_user_id'] ?? 0);
        if ($memberId <= 0) {
            $saved = $this->saveEmployee($context, $payload);
            if (empty($saved['success'])) {
                return $saved;
            }
            $memberId = (int) ($saved['member_id'] ?? 0);
        }
        $member = $this->ownedMember($context, $memberId);
        if (empty($member)) {
            return array('success' => false, 'message' => 'You cannot manage that employee.');
        }
        $childId = (int) $member['child_ag_user_id'];
        $child = $this->users->findById($childId);
        if (empty($child)) {
            return array('success' => false, 'message' => 'Employee not found.');
        }
        $profile = $this->team->profileByUser($childId);
        $identity = strtolower((string) ($profile['identity_status'] ?? ''));
        $inviteStatus = strtolower((string) ($profile['invitation_status'] ?? 'not_sent'));
        if (in_array($identity, array('verified', 'api_guide_access_pending'), true) || $inviteStatus === 'accepted') {
            return array(
                'success' => true,
                'skipped' => true,
                'email_sent' => false,
                'message' => 'Verified employees do not need another invitation.',
                'member_id' => $memberId,
                'finance_user_id' => $memberId,
                'invitation_status' => $inviteStatus === 'accepted' ? 'accepted' : 'accepted',
            );
        }

        // Prevent rapid duplicate sends while still allowing Retry/Resend.
        if (
            $resend
            && in_array($inviteStatus, array('sent', 'pending'), true)
            && !empty($profile['updated_at'])
        ) {
            $lastTs = strtotime((string) $profile['updated_at']);
            if ($lastTs !== false && (time() - $lastTs) < 60) {
                return array(
                    'success' => false,
                    'email_sent' => false,
                    'message' => 'Please wait about a minute before resending this invitation.',
                    'member_id' => $memberId,
                    'finance_user_id' => $memberId,
                    'invitation_status' => $inviteStatus,
                );
            }
        }

        $email = strtolower(trim((string) ($child['email'] ?? '')));
        $name = trim((string) ($child['display_name'] ?? $email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array(
                'success' => false,
                'email_sent' => false,
                'message' => 'A valid employee email is required before sending an invitation.',
                'member_id' => $memberId,
                'finance_user_id' => $memberId,
            );
        }

        $company = trim((string) ($context['brand_name'] ?? ''));
        if ($company === '') {
            $company = 'your company';
        }

        // E-Factor app invite only — no API Guide password / accept-token workflow.
        $mail = $this->invitationEmailPayload($name, $email, $company);
        $sent = (new APIGuideInvitationMailService())->send(
            trim((string) ($context['brand_id'] ?? '')),
            $email,
            $mail['subject'],
            $mail['html'],
            $mail['text']
        );
        $ok = !empty($sent['success']);

        // Never mark "sent" unless the mailer reports delivery acceptance.
        $nextIdentity = $identity === 'needs_verify' ? 'needs_verify' : (
            in_array($identity, array('pending_verification', 'not_registered', ''), true)
                ? ($identity === 'pending_verification' ? 'pending_verification' : 'not_registered')
                : $identity
        );
        $this->team->saveIdentity($childId, array(
            'identity_status' => $nextIdentity !== '' ? $nextIdentity : 'not_registered',
            'invitation_status' => $ok ? 'sent' : 'failed',
            'access_level' => self::ACCESS_LEVEL,
        ));

        if (!$ok) {
            return array(
                'success' => false,
                'email_sent' => false,
                'email_to' => $email,
                'message' => (string) ($sent['message'] ?? 'Invitation email could not be delivered. Use Resend Invitation to try again.'),
                'member_id' => $memberId,
                'finance_user_id' => $memberId,
                'invitation_status' => 'failed',
                'can_resend' => true,
                'mail_source' => (string) ($sent['source'] ?? ''),
            );
        }

        return array(
            'success' => true,
            'email_sent' => true,
            'email_to' => $email,
            'message' => (string) ($sent['message'] ?? ('Invitation sent to ' . $email . '.')),
            'member_id' => $memberId,
            'finance_user_id' => $memberId,
            'invitation_status' => 'sent',
            'can_resend' => true,
            'mail_source' => (string) ($sent['source'] ?? ''),
            'apk_url' => (string) ($mail['apk_url'] ?? (new APIGuideEfactorIdentityApiService())->apkUrl()),
        );
    }

    public function sendBulk(array $context, array $payload)
    {
        $employees = isset($payload['employees']) && is_array($payload['employees']) ? $payload['employees'] : array();
        if (empty($employees)) {
            return array('success' => false, 'message' => 'Select at least one employee.');
        }
        $sent = 0;
        $failed = 0;
        $skipped = 0;
        $resend = !empty($payload['resend']);
        foreach ($employees as $employee) {
            if (!is_array($employee)) {
                continue;
            }
            $one = $this->sendInvitation($context, $employee, $resend);
            if (!empty($one['skipped'])) {
                $skipped++;
            } elseif (!empty($one['email_sent'])) {
                $sent++;
            } else {
                $failed++;
            }
        }
        $message = $sent . ' invitation' . ($sent === 1 ? '' : 's') . ' sent successfully.';
        if ($failed > 0) {
            $message .= ' ' . $failed . ' could not be delivered.';
        }
        if ($skipped > 0) {
            $message .= ' ' . $skipped . ' skipped.';
        }

        // Only report overall success when at least one SMTP delivery was accepted.
        return array(
            'success' => $sent > 0,
            'email_sent' => $sent > 0,
            'message' => $sent > 0
                ? $message
                : ($failed > 0
                    ? ('No invitations were delivered. ' . $failed . ' failed. Use Resend Invitation to retry.')
                    : 'No invitations were sent.'),
            'sent' => $sent,
            'failed' => $failed,
            'skipped' => $skipped,
        );
    }

    public function details(array $context, array $payload)
    {
        $page = $this->pageData($context, false);
        $memberId = (int) ($payload['member_id'] ?? $payload['finance_user_id'] ?? 0);
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        foreach ($page['users'] as $user) {
            if ($memberId > 0 && (int) ($user['member_id'] ?? 0) === $memberId) {
                return array('employee' => $user);
            }
            if ($email !== '' && strtolower((string) ($user['work_email'] ?? '')) === $email) {
                return array('employee' => $user);
            }
        }

        return array('employee' => null);
    }

    protected function confirmIdentity(array $context, $childId, $email, $phone, $factorId)
    {
        $brandId = trim((string) ($context['brand_id'] ?? ''));
        $branchId = trim((string) ($context['branch_id'] ?? ''));
        $verify = $this->verifyFactorUser((int) $factorId, $email, $phone, '', $brandId);
        if (!empty($verify['wrong_company'])) {
            return array('success' => false, 'message' => 'Confirmation blocked: Factor user does not belong to this company.');
        }
        if (empty($verify['found']) || empty($verify['usable'])) {
            return array('success' => false, 'message' => 'Confirmation needs a valid eFactor account. Nothing was linked.');
        }
        $user = is_array($verify['user'] ?? null) ? $verify['user'] : array();
        $linkedId = (int) ($user['main_user_id'] ?? 0);
        if ($linkedId <= 0) {
            return array('success' => false, 'message' => 'Confirmation needs a valid eFactor account. Nothing was linked.');
        }

        $workflow = new APIGuideEmployeeFactorWorkflowService();
        $inspect = $workflow->inspect($linkedId, $brandId, $branchId, APIGuideEmployeeFactorWorkflowService::MODULE_KEY);
        if (($inspect['membership_state'] ?? '') === 'unavailable'
            || ($inspect['reason_code'] ?? '') === 'FACTOR_UNAVAILABLE'
        ) {
            return array(
                'success' => false,
                'message' => 'Factor membership verification is unavailable. Confirmation was not saved.',
                'factor_inspect' => $inspect,
            );
        }

        if (!$this->team->linkFactorIdentity((int) $childId, $linkedId)) {
            return array('success' => false, 'message' => 'This Factor ID is already linked to another account.');
        }

        // Local confirmation only. No ERP identity/membership/module provisioning.
        $fields = array(
            'identity_status' => 'verified',
            'pending_factor_user_id' => null,
            'access_level' => self::ACCESS_LEVEL,
            'api_guide_role_id' => null,
            'last_login_at' => $user['last_login_at'] ?? null,
            'first_login_at' => $user['first_login_at'] ?? null,
        );
        $this->team->saveIdentity((int) $childId, $fields);

        return array(
            'success' => true,
            'factor_user_id' => $linkedId,
            'factor_inspect' => $inspect,
            'identity_status' => $fields['identity_status'],
        );
    }

    protected function upsertEmployee(array $context, array $fields)
    {
        $email = strtolower(trim((string) $fields['email']));
        $existing = $this->team->findUserByEmail($email);
        $companyId = (int) ($context['api_guide_user_id'] ?? 0);
        $brandId = trim((string) ($context['brand_id'] ?? ''));
        $branchId = trim((string) ($context['branch_id'] ?? ''));
        if ($companyId <= 0) {
            return array('success' => false, 'message' => 'Unable to add this employee.');
        }

        if (!empty($existing['id'])) {
            $childId = (int) $existing['id'];
            if ($childId === $companyId) {
                return array('success' => false, 'message' => 'You cannot add yourself as an Admin team employee.');
            }
            $member = $this->team->findByChildUserId($childId);
            if (empty($member) || (int) ($member['admin_ag_user_id'] ?? 0) !== $companyId) {
                return array('success' => false, 'message' => 'This email already has API Guide access.');
            }
            $this->applyEmployeeFields($childId, (int) $member['id'], $fields);
            return array('success' => true, 'child_id' => $childId, 'member_id' => (int) $member['id']);
        }

        $now = date('Y-m-d H:i:s');
        $parts = preg_split('/\s+/', (string) $fields['name'], 2);
        $db = \Config\APIGuide_Database::ci();
        $db->transStart();
        $developerRole = $this->normalizeDeveloperRole($fields['developer_role_key'] ?? '');
        $childId = $this->team->insertInvite(
            array(
                'efactor_user_id' => null,
                'brand_id' => $brandId,
                'branch_id' => $branchId !== '' ? $branchId : null,
                'identity_source' => 'api_guide',
                'first_name' => isset($parts[0]) ? $parts[0] : $fields['name'],
                'last_name' => isset($parts[1]) ? $parts[1] : null,
                'display_name' => $fields['name'],
                'email' => $email,
                'role' => 'developer',
                'developer_role_key' => $developerRole !== '' ? $developerRole : null,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ),
            array(
                'admin_ag_user_id' => $companyId,
                'brand_id' => $brandId,
                'branch_id' => $branchId !== '' ? $branchId : '',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ),
            array(
                'password_hash' => null,
                'invite_token_hash' => null,
                'invite_expires_at' => null,
                'password_set_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ),
            $fields['software_ids']
        );
        if ($childId <= 0 || $db->transStatus() === false) {
            $db->transRollback();
            return array('success' => false, 'message' => 'Unable to add this employee.');
        }
        $db->transComplete();
        $member = $this->team->findByChildUserId($childId);
        $this->applyEmployeeFields($childId, (int) ($member['id'] ?? 0), $fields);

        return array('success' => true, 'child_id' => $childId, 'member_id' => (int) ($member['id'] ?? 0));
    }

    protected function applyEmployeeFields($childId, $memberId, array $fields)
    {
        $status = strtolower((string) ($fields['status'] ?? 'active'));
        if (!in_array($status, array('active', 'inactive'), true)) {
            $status = 'active';
        }
        if ($memberId > 0) {
            $this->team->setMemberStatus($memberId, $status);
            if (array_key_exists('software_ids', $fields)) {
                $softStatus = strtolower(trim((string) ($fields['software_access_status'] ?? 'pending')));
                if ($softStatus !== 'active') {
                    $softStatus = 'pending';
                }
                $this->team->replaceSoftware(
                    $memberId,
                    is_array($fields['software_ids']) ? $fields['software_ids'] : array(),
                    $softStatus
                );
            }
        }
        $name = (string) ($fields['name'] ?? '');
        if ($name !== '') {
            $parts = preg_split('/\s+/', $name, 2);
            $this->usersModelUpdate($childId, array(
                'display_name' => $name,
                'first_name' => isset($parts[0]) ? $parts[0] : $name,
                'last_name' => isset($parts[1]) ? $parts[1] : null,
                'email' => (string) $fields['email'],
            ));
        }
        $profile = $this->team->profileByUser($childId);
        $identity = (string) ($fields['identity_status'] ?? '');
        if (strtolower((string) ($profile['identity_status'] ?? '')) === 'verified' && $identity !== 'verified') {
            $identity = 'verified';
        }
        $linkedFactorId = (int) ($fields['efactor_user_id'] ?? 0);
        if ($identity === 'verified' && $linkedFactorId > 0) {
            if (!$this->team->linkFactorIdentity($childId, $linkedFactorId)) {
                $already = (int) ($this->users->findById($childId)['efactor_user_id'] ?? 0);
                if ($already !== $linkedFactorId) {
                    $identity = 'needs_verify';
                    $linkedFactorId = 0;
                }
            }
        }
        $invitation = array_key_exists('invitation_status', $fields)
            ? (string) $fields['invitation_status']
            : (string) ($profile['invitation_status'] ?? 'not_sent');
        $developerRole = $this->normalizeDeveloperRole($fields['developer_role_key'] ?? ($profile['developer_role_key'] ?? ''));
        $factorAccess = $this->normalizeFactorAccessLevel($fields['factor_access_level'] ?? ($profile['factor_access_level'] ?? 'viewer'));
        $this->team->saveIdentity($childId, array(
            'phone' => trim((string) ($fields['phone'] ?? '')) !== '' ? trim((string) $fields['phone']) : null,
            'department' => trim((string) ($fields['department'] ?? '')) !== '' ? trim((string) $fields['department']) : null,
            'designation' => trim((string) ($fields['designation'] ?? '')) !== '' ? trim((string) $fields['designation']) : null,
            'identity_status' => $identity !== '' ? $identity : (string) ($profile['identity_status'] ?? 'not_registered'),
            'invitation_status' => $invitation !== '' ? $invitation : 'not_sent',
            'pending_factor_user_id' => ($identity === 'verified' || empty($fields['pending_factor_user_id']))
                ? null
                : (int) $fields['pending_factor_user_id'],
            'last_login_at' => $fields['last_login_at'] ?? ($profile['last_login_at'] ?? null),
            'first_login_at' => $fields['first_login_at'] ?? ($profile['first_login_at'] ?? null),
            'access_level' => self::ACCESS_LEVEL,
            'factor_access_level' => $factorAccess,
            'developer_role_key' => $developerRole !== '' ? $developerRole : null,
            'api_guide_role_id' => null,
        ));
        if ($developerRole !== '') {
            \Config\APIGuide_Database::ci()->table('ag_users')
                ->where('id', (int) $childId)
                ->where('role', 'developer')
                ->update(array(
                    'developer_role_key' => $developerRole,
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
        }
        if ($developerRole === 'junior_developer' && array_key_exists('software_ids', $fields)) {
            (new APIGuideDeveloperModuleAccessModel())->replaceAssignments(
                $childId,
                is_array($fields['software_ids']) ? $fields['software_ids'] : array()
            );
        }
    }

    /**
     * Authoritative Factor identity for an Admin or Lead Developer save.
     * A stored Factor ID is not accepted without this lookup.
     * Never Logged In does not keep a registered active account pending.
     *
     * @param array $context
     * @param string $email
     * @param string $phone
     * @param string $name
     * @param int $factorId
     * @return array
     */
    protected function identityForSave(array $context, $email, $phone, $name, $factorId)
    {
        $verify = $this->verifyFactorUser(
            (int) $factorId,
            $email,
            $phone,
            (int) $factorId > 0 ? '' : $name,
            trim((string) ($context['brand_id'] ?? ''))
        );
        $person = is_array($verify['user'] ?? null) ? $verify['user'] : array();
        if (!empty($verify['unavailable']) || empty($verify['success'])) {
            return array(
                'identity_status' => 'pending_verification',
                'factor_user_id' => 0,
                'last_login_at' => null,
                'first_login_at' => null,
            );
        }

        $decision = (new APIGuideEmployeeFactorWorkflowService())->identityDecision($verify, array(
            'work_email' => $email,
            'identity_status' => 'pending_verification',
        ));

        return array(
            'identity_status' => (string) ($decision['identity_status'] ?? 'pending_verification'),
            'factor_user_id' => (int) ($decision['factor_user_id'] ?? 0),
            'last_login_at' => $person['last_login_at'] ?? null,
            'first_login_at' => $person['first_login_at'] ?? null,
        );
    }

    protected function usersModelUpdate($childId, array $fields)
    {
        $fields['updated_at'] = date('Y-m-d H:i:s');
        \Config\APIGuide_Database::ci()->table('ag_users')
            ->where('id', (int) $childId)
            ->where('role', 'developer')
            ->update($fields);
    }

    protected function normalizeDeveloperRole($value)
    {
        $value = strtolower(trim((string) $value));

        return in_array($value, self::DEVELOPER_ROLE_KEYS, true) ? $value : '';
    }

    protected function normalizeFactorAccessLevel($value)
    {
        $value = strtolower(trim((string) $value));

        return in_array($value, self::FACTOR_ACCESS_LEVELS, true) ? $value : 'viewer';
    }

    /**
     * "All branches" is a filter over every branch of the brand, not a branch id.
     *
     * @param mixed $value
     * @return bool
     */
    protected function isCompanyWideBranchScope($value)
    {
        $value = strtolower(trim((string) $value));

        return in_array($value, array('', '0', 'all', 'all_branches', 'all branches', 'company', 'company-wide', 'company_wide'), true);
    }

    /**
     * @param mixed $actorBranch
     * @param mixed $rowBranch
     * @return bool
     */
    protected function branchScopeIncludes($actorBranch, $rowBranch)
    {
        if ($this->isCompanyWideBranchScope($actorBranch) || $this->isCompanyWideBranchScope($rowBranch)) {
            return true;
        }

        return strcasecmp(trim((string) $rowBranch), trim((string) $actorBranch)) === 0;
    }

    protected function loadUsers(array $context)
    {
        $access = new APIGuideAccessService();
        $leadOnly = $access->isLeadDeveloperContext($context)
            && strtolower((string) ($context['api_guide_access_type'] ?? '')) !== 'admin';
        $actorId = (int) ($context['api_guide_user_id'] ?? 0);
        $actorBrand = strtoupper(trim((string) ($context['brand_id'] ?? '')));
        $actorBranch = trim((string) ($context['branch_id'] ?? ''));
        // Admins see the full Admin team roster. Leads see only their own team.
        $rows = $leadOnly
            ? $this->team->listForAdmin($actorId)
            : $this->team->listForAdmin(0);
        $allowed = $this->directory->assignableSoftware($context);
        $names = array();
        foreach ($allowed as $software) {
            $names[(int) $software['id']] = (string) $software['name'];
        }
        $users = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $developerRole = strtolower(trim((string) (
                ($row['profile_developer_role_key'] ?? '') !== ''
                    ? $row['profile_developer_role_key']
                    : ($row['developer_role_key'] ?? '')
            )));
            if ($leadOnly) {
                if ($developerRole !== 'junior_developer') {
                    continue;
                }
                if ($actorId > 0 && (int) ($row['admin_ag_user_id'] ?? 0) !== $actorId) {
                    continue;
                }
                if ($actorId > 0 && (int) ($row['child_ag_user_id'] ?? 0) === $actorId) {
                    continue;
                }
                $rowBrand = strtoupper(trim((string) ($row['brand_id'] ?? '')));
                if ($actorBrand !== '' && $rowBrand !== '' && $rowBrand !== $actorBrand) {
                    continue;
                }
                $rowBranch = trim((string) ($row['branch_id'] ?? ''));
                if (!$this->branchScopeIncludes($actorBranch, $rowBranch)) {
                    continue;
                }
            }
            $assignments = $this->team->softwareAssignments((int) ($row['id'] ?? 0));
            $stored = array();
            $statusById = array();
            foreach ($assignments as $assignment) {
                $mid = (int) ($assignment['module_id'] ?? 0);
                if ($mid <= 0) {
                    continue;
                }
                $stored[] = $mid;
                $statusById[$mid] = (string) ($assignment['access_status'] ?? 'active');
            }
            $effective = $this->directoryAccess()->intersectSoftwareIds($stored, array_keys($names));
            $softwareNames = array();
            $softwareItems = array();
            $hasPendingSoft = false;
            $hasActiveSoft = false;
            foreach ($effective as $moduleId) {
                if (!isset($names[$moduleId])) {
                    continue;
                }
                $softStatus = isset($statusById[$moduleId]) ? $statusById[$moduleId] : 'active';
                if ($softStatus === 'pending') {
                    $hasPendingSoft = true;
                } else {
                    $hasActiveSoft = true;
                }
                $softwareNames[] = $names[$moduleId];
                $softwareItems[] = array(
                    'id' => $moduleId,
                    'name' => $names[$moduleId],
                    'access_status' => $softStatus,
                );
            }
            $column = $this->formatSoftwareColumn($developerRole, $softwareNames);
            $factorId = (int) ($row['efactor_user_id'] ?? 0);
            $pendingId = (int) ($row['pending_factor_user_id'] ?? 0);
            $shownId = $factorId > 0 ? $factorId : $pendingId;
            $user = array(
                'member_id' => (int) ($row['id'] ?? 0),
                'finance_user_id' => (int) ($row['id'] ?? 0),
                'child_id' => (int) ($row['child_ag_user_id'] ?? 0),
                'admin_ag_user_id' => (int) ($row['admin_ag_user_id'] ?? 0),
                'efactor_user_id' => $factorId,
                'pending_factor_user_id' => $pendingId,
                'display_name' => (string) ($row['display_name'] ?? ''),
                'work_email' => (string) ($row['email'] ?? ''),
                'external_email' => (string) ($row['email'] ?? ''),
                'phone' => (string) (($row['phone'] ?? '') !== '' ? $row['phone'] : ($row['mobile'] ?? '')),
                'department' => (string) ($row['department'] ?? ''),
                'designation' => (string) ($row['designation'] ?? ''),
                'status' => (string) ($row['status'] ?? 'active'),
                'identity_status' => (string) ($row['identity_status'] ?? 'not_registered'),
                'invitation_status' => (string) ($row['invitation_status'] ?? 'not_sent'),
                'developer_role_key' => $developerRole,
                'factor_access_level' => $this->normalizeFactorAccessLevel($row['factor_access_level'] ?? 'viewer'),
                'access_level' => self::ACCESS_LEVEL,
                'external_user_id' => $shownId,
                'main_user_id' => $shownId,
                'erp_user_id' => (int) ($row['erp_user_id'] ?? 0),
                'first_login_at' => $row['first_login_at'] ?? null,
                'last_login_at' => $row['last_login_at'] ?? null,
                'software_ids' => $developerRole === 'lead_developer' ? array() : $effective,
                'software_items' => $developerRole === 'lead_developer' ? array() : $softwareItems,
                'software_access_status' => $developerRole === 'lead_developer'
                    ? 'active'
                    : ($hasActiveSoft && !$hasPendingSoft
                        ? 'active'
                        : ($hasPendingSoft ? 'pending' : '')),
                'software_names' => $column['software_names'],
                'software_note' => $column['software_note'],
                'catalogue_access' => $column['catalogue_access'],
                'role_names' => $column['software_names'],
                'has_pending_software' => $hasPendingSoft,
                'has_active_software' => $hasActiveSoft,
            );
            $users[] = $this->decorate($user);
        }

        return $users;
    }

    protected function enrichUsers(array $context, array $users, $forceRefresh, $onlyUnresolved = false)
    {
        $identity = new APIGuideEfactorIdentityApiService();
        $companyId = (int) ($context['api_guide_user_id'] ?? 0);
        $checked = 0;
        $matched = 0;
        $needsVerify = 0;
        $unchanged = 0;
        $errors = 0;
        $available = 0;

        foreach ($users as $i => $user) {
            $memberCompany = (int) ($user['admin_ag_user_id'] ?? $companyId);
            if ($companyId > 0 && $memberCompany > 0 && $memberCompany !== $companyId) {
                $users[$i] = $this->decorate($this->attachAccessAction($context, $user));
                continue;
            }

            $currentStatus = strtolower(trim((string) ($user['identity_status'] ?? '')));
            if ($currentStatus === 'api_guide_access_pending') {
                $currentStatus = 'verified';
            }
            if ($onlyUnresolved && in_array($currentStatus, array('verified', 'account_disabled'), true)) {
                $users[$i] = $this->decorate($this->attachAccessAction($context, $user));
                continue;
            }

            $checked++;
            try {
                $lookup = $this->lookupEmployeeIdentity($identity, $context, $user);
            } catch (\Throwable $e) {
                $errors++;
                $users[$i] = $this->decorate($user);
                continue;
            }

            if (empty($lookup['api_available'])) {
                $errors++;
                $users[$i] = $this->decorate($user);
                continue;
            }
            $available++;

            $data = is_array($lookup['data'] ?? null) ? $lookup['data'] : array();
            $found = !empty($data['exists']) || !empty($data['account_exists']);
            $mainUserId = (int) ($data['main_user_id'] ?? $data['id'] ?? $data['user_id'] ?? 0);
            $workflow = new APIGuideEmployeeFactorWorkflowService();
            $accountStatus = strtolower(trim((string) ($data['account_status'] ?? 'active')));
            $usable = !in_array($accountStatus, array('inactive', 'disabled', 'suspended', 'removed'), true);
            $phone = trim((string) ($user['phone'] ?? ''));
            if ($usable && $phone !== '' && !empty($data['phone'])) {
                $storedPhone = preg_replace('/\D+/', '', (string) $data['phone']);
                $wantPhone = preg_replace('/\D+/', '', $phone);
                if ($storedPhone !== '' && $wantPhone !== '' && substr($storedPhone, -10) !== substr($wantPhone, -10)) {
                    $usable = false;
                }
            }
            $verify = array(
                'api_available' => true,
                'found' => $found && $mainUserId > 0,
                'usable' => $usable,
                'user' => array(
                    'main_user_id' => $mainUserId,
                    'email' => (string) ($data['email'] ?? ''),
                    'account_status' => $accountStatus !== '' ? $accountStatus : 'active',
                    'has_logged_in' => !empty($data['has_logged_in']),
                    'last_login_at' => $data['last_login_at'] ?? null,
                    'first_login_at' => $data['first_login_at'] ?? null,
                ),
            );
            $decision = $workflow->identityDecision($verify, $user);
            $next = (string) ($decision['identity_status'] ?? 'not_registered');
            $current = strtolower((string) ($user['identity_status'] ?? ''));
            if ($current === 'api_guide_access_pending') {
                $current = 'verified';
            }
            $factorId = (int) ($decision['factor_user_id'] ?? 0);
            if ($next === 'verified' && $factorId > 0) {
                if (!$this->team->linkFactorIdentity((int) ($user['child_id'] ?? 0), $factorId)) {
                    $already = (int) ($user['efactor_user_id'] ?? 0);
                    if ($already !== $factorId) {
                        $next = 'needs_verify';
                        $factorId = 0;
                    }
                }
                $matched++;
            } elseif ($next !== $current) {
                $needsVerify++;
            } else {
                $unchanged++;
            }
            $fields = array(
                'identity_status' => $next,
                'access_level' => self::ACCESS_LEVEL,
                'last_login_at' => $verify['user']['last_login_at'] ?? ($user['last_login_at'] ?? null),
                'first_login_at' => $verify['user']['first_login_at'] ?? ($user['first_login_at'] ?? null),
            );
            if ($next === 'verified') {
                $fields['pending_factor_user_id'] = null;
            } elseif ($next === 'needs_verify' && $factorId > 0) {
                $fields['pending_factor_user_id'] = $factorId;
            }
            $user['identity_status'] = $next;
            $user['last_login_at'] = $fields['last_login_at'];
            $user['first_login_at'] = $fields['first_login_at'];
            $user['has_logged_in'] = !empty($verify['user']['has_logged_in']) || !empty($fields['last_login_at']);
            if ($factorId > 0) {
                $user['external_user_id'] = $factorId;
                $user['main_user_id'] = $factorId;
                if ($next === 'verified') {
                    $user['efactor_user_id'] = $factorId;
                    $user['pending_factor_user_id'] = 0;
                }
            } elseif ($next === 'not_registered') {
                $user['external_user_id'] = 0;
                $user['main_user_id'] = 0;
            }
            $this->team->saveIdentity((int) ($user['child_id'] ?? 0), $fields);
            $users[$i] = $this->decorate($this->attachAccessAction($context, $user));
        }

        return array(
            'users' => $users,
            'meta' => array(
                'api_available' => $checked === 0 || $available > 0,
                'refreshed' => (bool) $forceRefresh,
                'checked' => $checked,
                'matched' => $matched,
                'needs_verify' => $needsVerify,
                'unchanged' => $unchanged,
                'errors' => $errors,
            ),
        );
    }

    protected function lookupEmployeeIdentity(APIGuideEfactorIdentityApiService $identity, array $context, array $user)
    {
        $email = trim((string) ($user['work_email'] ?? ''));
        $phone = trim((string) ($user['phone'] ?? ''));
        $name = trim((string) ($user['display_name'] ?? ''));
        $brandId = trim((string) ($context['brand_id'] ?? ''));
        $reference = (string) ($user['member_id'] ?? '');
        $factorId = (int) ($user['pending_factor_user_id'] ?? 0);
        if ($factorId <= 0) {
            $factorId = (int) ($user['efactor_user_id'] ?? 0);
        }

        $attempts = array();
        if ($factorId > 0) {
            $attempts[] = array('', $factorId, $brandId, $reference, '', '');
        }
        if ($email !== '') {
            $attempts[] = array($email, 0, $brandId, $reference, '', '');
        }
        if ($phone !== '') {
            $attempts[] = array('', 0, $brandId, $reference, $phone, '');
        }
        if ($name !== '' && $factorId <= 0 && $email === '' && $phone === '') {
            $attempts[] = array('', 0, $brandId, $reference, '', $name);
        }
        if (empty($attempts)) {
            return array(
                'api_available' => true,
                'data' => array('exists' => false, 'account_exists' => false),
            );
        }

        $last = array(
            'api_available' => true,
            'data' => array('exists' => false, 'account_exists' => false),
        );
        foreach ($attempts as $attempt) {
            $last = $identity->lookupUser($attempt[0], $attempt[1], $attempt[2], $attempt[3], $attempt[4], $attempt[5]);
            if (empty($last['api_available'])) {
                return $last;
            }
            $data = is_array($last['data'] ?? null) ? $last['data'] : array();
            $found = !empty($data['exists']) || !empty($data['account_exists']);
            $mainUserId = (int) ($data['main_user_id'] ?? $data['id'] ?? $data['user_id'] ?? 0);
            if ($found && $mainUserId > 0) {
                return $last;
            }
        }

        return $last;
    }

    /**
     * Live membership and api_guide grant. Does not change identity_status.
     *
     * @param array $context
     * @param array $user
     * @return array
     */
    protected function attachAccessAction(array $context, array $user)
    {
        $identity = strtolower(trim((string) ($user['identity_status'] ?? '')));
        if ($identity !== 'verified' && $identity !== 'api_guide_access_pending') {
            $user['access_action'] = '';
            $user['access_action_label'] = '';
            $user['can_authorize_access'] = false;

            return $user;
        }
        $factorId = (int) ($user['efactor_user_id'] ?? 0);
        if ($factorId <= 0) {
            $factorId = (int) ($user['main_user_id'] ?? 0);
        }
        if ($factorId <= 0) {
            $user['access_action'] = '';
            $user['access_action_label'] = '';
            $user['can_authorize_access'] = false;

            return $user;
        }
        $brandId = trim((string) ($user['brand_id'] ?? ($context['brand_id'] ?? '')));
        $branchId = trim((string) ($user['branch_id'] ?? ($context['branch_id'] ?? '')));
        $workflow = new APIGuideEmployeeFactorWorkflowService();
        $inspect = $workflow->inspect($factorId, $brandId, $branchId, APIGuideEmployeeFactorWorkflowService::MODULE_KEY);
        $action = $workflow->accessActionFromInspect($inspect);
        $user['access_action'] = (string) ($action['access_action'] ?? '');
        $user['access_action_label'] = (string) ($action['access_action_label'] ?? '');
        $user['can_authorize_access'] = !empty($action['can_authorize_access']);
        $user['api_guide_access_state'] = (string) ($action['api_guide_access_state'] ?? '');
        $user['api_guide_access_reason'] = (string) ($action['api_guide_access_reason'] ?? '');
        $user['factor_reverify'] = array(
            'factor_allowed' => !empty($inspect['factor_allowed']),
            'reason_code' => (string) ($inspect['reason_code'] ?? ''),
            'membership_state' => (string) ($inspect['membership_state'] ?? ''),
            'grant_state' => (string) ($inspect['grant_state'] ?? ''),
        );

        return $user;
    }

    protected function decorate(array $user)
    {
        $identity = strtolower((string) ($user['identity_status'] ?? ''));
        $invite = strtolower((string) ($user['invitation_status'] ?? ''));
        $mainUserId = (int) ($user['main_user_id'] ?? $user['external_user_id'] ?? $user['pending_factor_user_id'] ?? 0);
        $hasActiveSoftware = !empty($user['has_active_software']);
        $hasPendingSoftware = !empty($user['has_pending_software']);
        // A missing api_guide grant is not an identity failure.
        if ($identity === 'api_guide_access_pending') {
            $identity = 'verified';
            $user['identity_status'] = 'verified';
        }
        $label = 'Not Registered';
        if ($identity === 'verified') {
            $label = 'Verified User';
        } elseif ($identity === 'needs_verify') {
            $label = 'Needs to Verify';
        } elseif ($identity === 'account_disabled') {
            $label = 'Account Disabled';
        } elseif ($identity === 'not_registered') {
            $label = 'Not Registered';
        } elseif ($invite === 'pending' || $invite === 'sent' || $identity === 'invitation_sent') {
            $label = 'Invitation Link Sent';
        } elseif ($invite === 'expired' || $identity === 'invitation_expired') {
            $label = 'Invitation Expired';
        } elseif ($identity === 'pending_verification' || $identity === '') {
            $label = 'Pending Verification';
        }
        $user['identity_label'] = $label;
        $user['factor_id_display'] = $mainUserId > 0 ? (string) $mainUserId : "\xE2\x80\x94";
        $loggedIn = !empty($user['last_login_at']) && (string) $user['last_login_at'] !== '0000-00-00 00:00:00';
        $user['login_label'] = "\xE2\x80\x94";
        if ($label === 'Needs to Verify') {
            $user['login_label'] = "Logged in \xE2\x80\x94 confirm Factor ID";
        } elseif ($label === 'Verified User' && !$loggedIn) {
            $user['login_label'] = 'Never Logged In';
        } elseif ($label === 'Verified User' || $label === 'Software Access Pending' || $loggedIn) {
            $user['login_label'] = 'Logged In';
        }
        // E-Factor app invitations do not require local accept tokens.
        // Only expire legacy password-invite tokens that still exist.
        $auth = $this->team->findAuthByChildUserId((int) ($user['child_id'] ?? 0));
        $expiresAt = trim((string) ($auth['invite_expires_at'] ?? ''));
        $tokenHash = trim((string) ($auth['invite_token_hash'] ?? ''));
        if (
            $tokenHash !== ''
            && in_array($invite, array('sent', 'pending', 'failed'), true)
            && $expiresAt !== ''
            && $expiresAt !== '0000-00-00 00:00:00'
            && strtotime($expiresAt) !== false
            && strtotime($expiresAt) < time()
        ) {
            $invite = 'expired';
            $user['invitation_status'] = 'expired';
        }
        if ($invite === '' || $invite === 'null') {
            $invite = 'not_sent';
            $user['invitation_status'] = 'not_sent';
        }
        $user['invitation_label'] = $this->invitationLabel($invite);
        $verifiedIdentity = $label === 'Verified User';
        $user['can_resend'] = !$verifiedIdentity
            && $label !== 'Account Disabled'
            && in_array($invite, array('pending', 'sent', 'expired', 'failed'), true);
        $user['can_invite'] = !$verifiedIdentity
            && !$user['can_resend']
            && $label !== 'Account Disabled'
            && $label !== 'Needs to Verify'
            && in_array($invite, array('not_sent', '', 'expired', 'failed'), true)
            && in_array($label, array('Not Registered', 'Pending Verification', 'Invitation Expired'), true);
        $user['can_confirm'] = $label === 'Needs to Verify';
        $user['can_authorize_access'] = $verifiedIdentity && !empty($user['can_authorize_access']);
        $user['can_assign_software'] = $verifiedIdentity;
        $user['can_select_software'] = true;
        $user['has_pending_software'] = $hasPendingSoftware;
        $user['has_active_software'] = $hasActiveSoftware;
        $user['access_level'] = 'Viewer';
        return $user;
    }

    /**
     * @param string $status
     * @return string
     */
    protected function invitationLabel($status)
    {
        $status = strtolower(trim((string) $status));
        $map = array(
            'not_sent' => 'Not Sent',
            'pending' => 'Pending',
            'sent' => 'Sent',
            'accepted' => 'Accepted',
            'failed' => 'Failed',
            'expired' => 'Expired',
        );

        return isset($map[$status]) ? $map[$status] : 'Not Sent';
    }

    protected function summary(array $users)
    {
        $active = 0;
        $verified = 0;
        $needs = 0;
        $software = 0;
        $pending = 0;
        foreach ($users as $user) {
            if (strtolower((string) ($user['status'] ?? '')) === 'active') {
                $active++;
            }
            $label = (string) ($user['identity_label'] ?? '');
            if ($label === 'Verified User') {
                $verified++;
            }
            if ($label === 'Needs to Verify') {
                $needs++;
            }
            $softwareLabel = trim((string) ($user['software_names'] ?? ''));
            if ($softwareLabel !== '' && $softwareLabel !== 'No software assigned') {
                $software++;
            }
            if (in_array($label, array('Not Registered', 'Pending Verification', 'Invitation Link Sent', 'Invitation Expired'), true)) {
                $pending++;
            }
        }

        return array(
            'total_users' => count($users),
            'active_users' => $active,
            'verified_identities' => $verified,
            'needs_verification' => $needs,
            'software_assigned' => $software,
            'pending_invitations' => $pending,
        );
    }

    /**
     * Software column for the Admin team directory.
     * Lead Developer is API Guide catalogue access only.
     *
     * @param string $developerRole
     * @param array $assignedNames
     * @return array
     */
    protected function formatSoftwareColumn($developerRole, array $assignedNames)
    {
        if (strtolower(trim((string) $developerRole)) === 'lead_developer') {
            return array(
                'software_names' => 'API Guide',
                'software_note' => 'Full catalogue access',
                'catalogue_access' => 'full',
            );
        }

        $clean = array();
        foreach ($assignedNames as $name) {
            $name = trim((string) $name);
            if ($name !== '') {
                $clean[] = $name;
            }
        }
        if (!$clean) {
            return array(
                'software_names' => 'No software assigned',
                'software_note' => '',
                'catalogue_access' => 'assigned',
            );
        }

        return array(
            'software_names' => implode(', ', $clean),
            'software_note' => '',
            'catalogue_access' => 'assigned',
        );
    }

    /**
     * @param array $context
     * @param string $developerRole
     * @param array $payload
     * @return array
     */
    protected function softwareSelectionForRole(array $context, $developerRole, array $payload)
    {
        if ($developerRole === 'lead_developer') {
            return array('ok' => true, 'module_ids' => array());
        }

        $software = $this->selectedSoftware($context, $payload);
        if (empty($software['ok'])) {
            return $software;
        }
        if ($developerRole === 'junior_developer' && empty($software['module_ids'])) {
            return array(
                'ok' => false,
                'message' => 'Select at least one software module for this Junior Developer.',
                'module_ids' => array(),
            );
        }

        return $software;
    }

    /**
     * Persist local documentation assignments for a role change.
     * A valid Factor api_guide grant is not revoked when the local role changes.
     *
     * @param array $context
     * @param array $member
     * @param string $developerRole
     * @param array $payload
     * @param bool $confirmed
     * @return array
     */
    protected function applyDeveloperSoftware(array $context, array $member, $developerRole, array $payload, $confirmed)
    {
        $memberId = (int) ($member['id'] ?? 0);
        if ($developerRole === 'lead_developer') {
            if ($confirmed) {
                $childId = (int) ($member['child_ag_user_id'] ?? 0);
                $child = $this->users->findById($childId);
                $linked = (int) ($child['efactor_user_id'] ?? 0);
                $profile = $this->team->profileByUser($childId);
                $level = $this->normalizeFactorAccessLevel($profile['factor_access_level'] ?? 'viewer');
                $brandId = strtoupper(trim((string) ($member['brand_id'] ?? ($context['brand_id'] ?? ''))));
                $branchId = trim((string) ($member['branch_id'] ?? ($context['branch_id'] ?? '')));
                if ($linked > 0 && $brandId !== '') {
                    $workflow = new APIGuideEmployeeFactorWorkflowService();
                    $auth = $workflow->authorizeForActivation(
                        array_merge($context, array(
                            'brand_id' => $brandId,
                            'branch_id' => $branchId,
                        )),
                        $linked,
                        $level,
                        true,
                        true
                    );
                    if (empty($auth['ready'])) {
                        return array(
                            'success' => false,
                            'message' => (string) ($auth['message'] ?? 'Company membership could not be established.'),
                            'software_ids' => array(),
                        );
                    }
                }
            }
            $this->team->replaceSoftware($memberId, array(), 'active');

            return array(
                'success' => true,
                'message' => 'Employee saved. Lead Developer has API Guide catalogue access.',
                'software_ids' => array(),
                'software_access_status' => 'active',
            );
        }

        $software = $this->softwareSelectionForRole($context, $developerRole, $payload);
        if (empty($software['ok'])) {
            return array(
                'success' => false,
                'message' => (string) ($software['message'] ?? 'Software selection is not allowed.'),
            );
        }
        if ($confirmed && $developerRole === 'junior_developer') {
            return $this->assignSoftware($context, array(
                'member_id' => $memberId,
                'software_ids' => $software['module_ids'],
            ));
        }
        $this->team->replaceSoftware($memberId, $software['module_ids'], $confirmed ? 'active' : 'pending');

        return array(
            'success' => true,
            'message' => 'Employee details saved.',
            'software_ids' => $software['module_ids'],
            'software_access_status' => $confirmed ? 'active' : 'pending',
        );
    }

    /**
     * Grant against the employee's own brand and branch.
     *
     * @param array $context
     * @param array $member
     * @return array
     */
    protected function grantContext(array $context, array $member)
    {
        $brand = strtoupper(trim((string) ($member['brand_id'] ?? '')));
        $branch = trim((string) ($member['branch_id'] ?? ''));
        if ($brand !== '') {
            $context['brand_id'] = $brand;
        }
        if ($branch !== '' && !$this->isCompanyWideBranchScope($branch)) {
            $context['branch_id'] = $branch;
        }

        return $context;
    }

    protected function selectedSoftware(array $context, array $payload)
    {
        $posted = $payload['software_ids'] ?? array();
        if (!is_array($posted)) {
            $posted = array();
        }
        if (empty($posted)) {
            return array('ok' => true, 'module_ids' => array());
        }
        $check = $this->directory->validateSoftwareSelection($context, $posted);
        if (empty($check['ok'])) {
            return array('ok' => false, 'message' => (string) ($check['message'] ?? 'Software selection is not allowed.'), 'module_ids' => array());
        }

        return array('ok' => true, 'module_ids' => $check['module_ids']);
    }

    protected function ownedMember(array $context, $memberId)
    {
        $access = new APIGuideAccessService();
        if (!$access->canManageAdminTeam($context)) {
            return array();
        }
        $member = $this->team->findMemberForAdmin((int) $memberId);
        if (empty($member)) {
            return array();
        }
        // Lead Developers may manage Junior Developers on their own team/brand/branch only.
        if ($access->isLeadDeveloperContext($context) && strtolower((string) ($context['api_guide_access_type'] ?? '')) !== 'admin') {
            $actorId = (int) ($context['api_guide_user_id'] ?? 0);
            $childId = (int) ($member['child_ag_user_id'] ?? 0);
            if ($actorId <= 0 || $childId === $actorId) {
                return array();
            }
            if ((int) ($member['admin_ag_user_id'] ?? 0) !== $actorId) {
                return array();
            }
            $actorBrand = strtoupper(trim((string) ($context['brand_id'] ?? '')));
            $memberBrand = strtoupper(trim((string) ($member['brand_id'] ?? '')));
            if ($actorBrand !== '' && $memberBrand !== '' && $memberBrand !== $actorBrand) {
                return array();
            }
            $actorBranch = trim((string) ($context['branch_id'] ?? ''));
            $memberBranch = trim((string) ($member['branch_id'] ?? ''));
            if (!$this->branchScopeIncludes($actorBranch, $memberBranch)) {
                return array();
            }
            $child = $this->users->findById($childId);
            if (!$access->isJuniorDeveloperUser(is_array($child) ? $child : array())) {
                return array();
            }
        }

        return $member;
    }

    protected function directoryAccess()
    {
        return new APIGuideAccessService();
    }

    protected function invitationEmailPayload($name, $email, $companyName, $inviteUrl = '')
    {
        // $inviteUrl retained for call-site compatibility; Accept Invitation links are not emailed.
        return (new APIGuideEmployeeInvitationEmailBuilder())->build($name, $email, $companyName);
    }
}

