<?php

namespace App\Services\APIGuide;

/**
 * HRMS-aligned Employee Directory Factor workflow for API Guide.
 *
 * Conceptual reuse from HRMS (not copied dependencies):
 * - EmployeeProfileService::verifyEfactorUser / linkEfactorIdentity
 * - EmployeeDigitalAccessService::setAccess (membership → grant → local enable)
 * - EmployeeAccessReverificationService::inspect
 * - FactorMembershipOnboardingService permission model (HTTP-only equivalent)
 *
 * Factor remains authoritative for identity, membership and module grants.
 * API Guide stores local employee state only. No Factor DB writes.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideEmployeeFactorWorkflowService
{
    const MODULE_KEY = 'api_guide';

    /** @var APIGuideFactorAuthorizationClient */
    protected $factor;

    public function __construct(APIGuideFactorAuthorizationClient $factor = null)
    {
        $this->factor = $factor ?: new APIGuideFactorAuthorizationClient();
    }

    /**
     * Read-only Factor access inspection (HRMS reverification equivalent).
     *
     * @param int $factorUserId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    public function inspect($factorUserId, $brandId, $branchId = '', $moduleKey = self::MODULE_KEY, $fresh = false)
    {
        $factorUserId = (int) $factorUserId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        if ($moduleKey === '') {
            $moduleKey = self::MODULE_KEY;
        }

        $result = array(
            'ok' => false,
            'identity_ok' => false,
            'membership_state' => 'not_checked',
            'grant_state' => 'not_checked',
            'factor_allowed' => false,
            'reason_code' => 'IDENTITY_NOT_LINKED',
            'message' => 'Link an E-Factor account first.',
            'membership' => array(),
            'module' => array(),
            'identity' => array(),
            'can_attempt_onboard' => false,
            'onboard_api_available' => null,
        );

        if ($factorUserId <= 0 || $brandId === '') {
            return $result;
        }

        $identity = $this->factor->identityLookup($factorUserId);
        $identityData = is_array($identity['data'] ?? null) ? $identity['data'] : array();
        $result['identity'] = $identity;
        if (empty($identity['http_ok'])) {
            $result['reason_code'] = 'FACTOR_UNAVAILABLE';
            $result['message'] = 'Factor identity verification is unavailable.';
            $result['membership_state'] = 'unavailable';
            $result['grant_state'] = 'unavailable';

            return $result;
        }
        $identityOk = !empty($identityData['exists'])
            && (!empty($identityData['usable']) || !empty($identityData['is_active']));
        $result['identity_ok'] = $identityOk;
        if (!$identityOk) {
            $result['reason_code'] = 'FACTOR_ACCOUNT_INVALID';
            $result['message'] = 'The linked Factor account is not active.';
            $result['membership_state'] = 'not_checked';

            return $result;
        }

        $bundle = $this->factor->membershipAndModuleCheck($factorUserId, $brandId, $branchId, $moduleKey, !$fresh);
        $membership = is_array($bundle['membership'] ?? null) ? $bundle['membership'] : array();
        $module = is_array($bundle['module'] ?? null) ? $bundle['module'] : array();
        $result['membership'] = $membership;
        $result['module'] = $module;

        $memberData = is_array($membership['data'] ?? null) ? $membership['data'] : array();
        $belongs = !empty($memberData['belongs']) || !empty($memberData['allowed']) || !empty($memberData['ok']);
        if (empty($membership['http_ok'])) {
            $result['membership_state'] = 'unavailable';
            $result['grant_state'] = 'unavailable';
            $result['reason_code'] = 'FACTOR_UNAVAILABLE';
            $result['message'] = 'Factor membership verification is unavailable.';

            return $result;
        }
        if (!$belongs) {
            $result['membership_state'] = 'missing';
            $result['grant_state'] = 'not_checked';
            $result['reason_code'] = 'MEMBERSHIP_REQUIRED';
            $result['message'] = 'Company membership is not yet established.';
            $result['can_attempt_onboard'] = true;
            $probe = $this->factor->membershipEnsureProbe();
            $result['onboard_api_available'] = !empty($probe['available']);

            return $result;
        }

        $accessStatus = strtolower(trim((string) ($memberData['access_status'] ?? 'active')));
        if (in_array($accessStatus, array('inactive', 'suspended', 'disabled', 'removed'), true)) {
            $result['membership_state'] = $accessStatus === 'removed' ? 'removed' : 'suspended';
            $result['reason_code'] = $accessStatus === 'removed' ? 'MEMBERSHIP_REMOVED' : 'MEMBERSHIP_SUSPENDED';
            $result['message'] = 'Membership requires Control Center review.';

            return $result;
        }

        $result['membership_state'] = 'active';
        $moduleData = is_array($module['data'] ?? null) ? $module['data'] : array();
        $allowed = !empty($moduleData['allowed']) || !empty($module['allowed']);
        $reason = strtoupper(trim((string) (
            $moduleData['reason_code'] ?? $module['reason_code'] ?? ''
        )));
        if (empty($module['http_ok'])) {
            $result['grant_state'] = 'unavailable';
            $result['reason_code'] = 'FACTOR_UNAVAILABLE';
            $result['message'] = 'Factor module authorization is unavailable.';

            return $result;
        }
        if ($allowed) {
            $result['ok'] = true;
            $result['factor_allowed'] = true;
            $result['grant_state'] = 'active';
            $result['reason_code'] = 'ACCESS_GRANTED';
            $result['message'] = 'Factor API Guide authorization is active.';

            return $result;
        }

        if ($reason === 'MODULE_NOT_ASSIGNED' || $reason === '' || $reason === 'AUTHORIZATION_FAILED') {
            $result['grant_state'] = 'missing';
            $result['reason_code'] = $reason !== '' ? $reason : 'MODULE_NOT_ASSIGNED';
            $result['message'] = 'API Guide module assignment is not yet active.';

            return $result;
        }

        $result['grant_state'] = 'denied';
        $result['reason_code'] = $reason !== '' ? $reason : 'AUTHORIZATION_FAILED';
        $result['message'] = 'Factor API Guide authorization: ' . $result['reason_code'];

        return $result;
    }

    /**
     * Attempt Factor membership onboarding via HTTP only.
     * If Factor exposes no ensure API, keep employee pending for authorized approval.
     *
     * @param int $actorFactorId
     * @param int $targetFactorId
     * @param string $brandId
     * @param string $branchId
     * @param array $options
     * @return array
     */
    public function ensureMembership($actorFactorId, $targetFactorId, $brandId, $branchId, array $options = array())
    {
        $actorFactorId = (int) $actorFactorId;
        $targetFactorId = (int) $targetFactorId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);

        if ($actorFactorId <= 0 || $targetFactorId <= 0 || $brandId === '' || $branchId === '') {
            return array(
                'ok' => false,
                'changed' => false,
                'reason_code' => 'INVALID_INPUT',
                'message' => 'Actor, Factor user, brand, and branch are required for membership onboarding.',
                'api_available' => null,
            );
        }
        if ($actorFactorId === $targetFactorId) {
            return array(
                'ok' => false,
                'changed' => false,
                'reason_code' => 'ACTOR_FORBIDDEN',
                'message' => 'An administrator cannot onboard their own Factor account.',
                'api_available' => true,
            );
        }

        // Permission-controlled preflight: actor must already have api_guide on this brand/branch,
        // or be brand owner (ownership/check).
        $actorAuth = $this->factor->moduleAccessCheck($actorFactorId, $brandId, $branchId, self::MODULE_KEY);
        $actorData = is_array($actorAuth['data'] ?? null) ? $actorAuth['data'] : array();
        $actorAllowed = !empty($actorData['allowed']);
        if (!$actorAllowed) {
            $owner = $this->factor->ownershipCheck($actorFactorId, $brandId);
            $ownerData = is_array($owner['data'] ?? null) ? $owner['data'] : array();
            $actorAllowed = !empty($ownerData['is_owner']) || !empty($ownerData['owner']) || !empty($ownerData['allowed']);
        }
        if (!$actorAllowed) {
            return array(
                'ok' => false,
                'changed' => false,
                'reason_code' => 'ACTOR_FORBIDDEN',
                'message' => 'Only the brand owner or an authorized API Guide administrator can onboard membership.',
                'api_available' => true,
            );
        }

        $onboard = $this->factor->membershipEnsure(
            $actorFactorId,
            $targetFactorId,
            $brandId,
            $branchId,
            array_merge($options, array(
                'module_key' => self::MODULE_KEY,
                'module_admin_local' => !empty($options['module_admin_local']),
            ))
        );
        if (!empty($onboard['api_missing'])) {
            return array(
                'ok' => false,
                'changed' => false,
                'reason_code' => 'MEMBERSHIP_ONBOARD_API_MISSING',
                'message' => 'Factor membership onboarding HTTP API is not available. Keep the employee pending for authorized Control Center / Owner approval.',
                'api_available' => false,
                'http' => $onboard,
            );
        }
        if (!empty($onboard['ok']) || !empty($onboard['success'])) {
            return array(
                'ok' => true,
                'changed' => !empty($onboard['changed']),
                'reason_code' => (string) ($onboard['reason_code'] ?? 'MEMBERSHIP_CREATED'),
                'message' => (string) ($onboard['message'] ?? 'Factor brand membership was created for this branch.'),
                'api_available' => true,
                'http' => $onboard,
            );
        }

        return array(
            'ok' => false,
            'changed' => false,
            'reason_code' => (string) ($onboard['reason_code'] ?? 'MEMBERSHIP_ONBOARD_DENIED'),
            'message' => (string) ($onboard['message'] ?? 'Company membership onboarding was denied.'),
            'api_available' => true,
            'http' => $onboard,
        );
    }

    /**
     * Request Factor api_guide module grant then re-check.
     *
     * @param int $actorFactorId
     * @param int $targetFactorId
     * @param string $brandId
     * @param string $branchId
     * @param string $accessLevel
     * @return array
     */
    public function grantApiGuideModule($actorFactorId, $targetFactorId, $brandId, $branchId, $accessLevel = 'viewer')
    {
        $actorFactorId = (int) $actorFactorId;
        $targetFactorId = (int) $targetFactorId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $accessLevel = strtolower(trim((string) $accessLevel));
        if ($accessLevel === '') {
            $accessLevel = 'viewer';
        }
        if ($actorFactorId <= 0 || $targetFactorId <= 0 || $brandId === '') {
            return array(
                'ok' => false,
                'reason_code' => 'INVALID_INPUT',
                'message' => 'Actor, target Factor user and brand are required for module grant.',
            );
        }
        if ($actorFactorId === $targetFactorId) {
            return array(
                'ok' => false,
                'reason_code' => 'ACTOR_FORBIDDEN',
                'message' => 'A trusted Factor actor is required to grant module access.',
            );
        }

        $grant = $this->factor->moduleAccessGrant(
            $actorFactorId,
            $targetFactorId,
            $brandId,
            $branchId,
            self::MODULE_KEY,
            $accessLevel
        );
        if (empty($grant['success'])) {
            return array(
                'ok' => false,
                'reason_code' => 'FACTOR_GRANT_DENIED',
                'message' => trim((string) ($grant['message'] ?? '')) !== ''
                    ? (string) $grant['message']
                    : 'Factor API Guide grant failed.',
                'grant' => $grant,
            );
        }

        $confirm = $this->factor->moduleAccessCheck($targetFactorId, $brandId, $branchId, self::MODULE_KEY);
        $confirmData = is_array($confirm['data'] ?? null) ? $confirm['data'] : array();
        if (empty($confirmData['allowed'])) {
            return array(
                'ok' => false,
                'reason_code' => (string) ($confirmData['reason_code'] ?? 'GRANT_NOT_CONFIRMED'),
                'message' => 'Factor grant was not confirmed as active.',
                'grant' => $grant,
                'check' => $confirm,
            );
        }

        return array(
            'ok' => true,
            'reason_code' => 'ACCESS_GRANTED',
            'message' => 'Factor API Guide module grant is active.',
            'grant' => $grant,
            'check' => $confirm,
            'access_level' => $accessLevel,
        );
    }

    /**
     * Full post-identity pipeline: membership → grant → local activation readiness.
     *
     * @param array $context
     * @param int $targetFactorId
     * @param string $accessLevel
     * @param bool $attemptOnboard
     * @param bool $attemptGrant
     * @return array
     */
    public function authorizeForActivation(array $context, $targetFactorId, $accessLevel = 'viewer', $attemptOnboard = true, $attemptGrant = true)
    {
        $targetFactorId = (int) $targetFactorId;
        $brandId = strtoupper(trim((string) ($context['brand_id'] ?? '')));
        $branchId = trim((string) ($context['branch_id'] ?? ''));
        $actorFactorId = (int) ($context['main_user_id'] ?? ($context['erp_user_id'] ?? 0));
        $accessLevel = strtolower(trim((string) $accessLevel));
        if ($accessLevel === '') {
            $accessLevel = 'viewer';
        }

        $inspect = $this->inspect($targetFactorId, $brandId, $branchId, self::MODULE_KEY);
        if (!empty($inspect['factor_allowed'])) {
            return array(
                'ok' => true,
                'ready' => true,
                'identity_status' => 'verified',
                'inspect' => $inspect,
                'message' => 'API Guide Access Active',
            );
        }
        if (!$attemptOnboard && !$attemptGrant) {
            return array(
                'ok' => false,
                'ready' => false,
                'identity_status' => 'verified',
                'pending_reason' => (string) ($inspect['reason_code'] ?? 'AUTHORIZATION_FAILED'),
                'inspect' => $inspect,
                'message' => (string) ($inspect['message'] ?? 'API Guide access is not active yet.'),
            );
        }
        if (($inspect['reason_code'] ?? '') === 'FACTOR_ACCOUNT_INVALID') {
            return array(
                'ok' => false,
                'ready' => false,
                'identity_status' => 'account_disabled',
                'pending_reason' => 'FACTOR_ACCOUNT_INVALID',
                'inspect' => $inspect,
                'message' => 'This Factor account is disabled. API Guide access was not granted.',
            );
        }

        $onboard = $this->factor->onboardModuleUser(
            $actorFactorId,
            $targetFactorId,
            $brandId,
            $branchId,
            self::MODULE_KEY,
            $accessLevel
        );
        $onboardData = is_array($onboard['data'] ?? null) ? $onboard['data'] : array();
        $onboardOk = !empty($onboard['success']) || !empty($onboard['ok']) || !empty($onboardData['ok']);
        if (!$onboardOk) {
            $detail = trim((string) ($onboard['message'] ?? ($onboardData['message'] ?? '')));
            $reason = (string) ($onboard['reason_code'] ?? ($onboardData['reason_code'] ?? 'AUTHORIZATION_FAILED'));
            $prefix = (stripos($detail, 'membership') !== false) ? '' : 'API Guide access was not granted. ';

            return array(
                'ok' => false,
                'ready' => false,
                'identity_status' => 'verified',
                'pending_reason' => $reason,
                'inspect' => $inspect,
                'onboard' => $onboard,
                'message' => $prefix . ($detail !== '' ? $detail : 'Factor onboarding did not complete.'),
            );
        }

        $inspect = $this->inspect($targetFactorId, $brandId, $branchId, self::MODULE_KEY, true);
        if (!empty($inspect['factor_allowed'])) {
            return array(
                'ok' => true,
                'ready' => true,
                'identity_status' => 'verified',
                'inspect' => $inspect,
                'onboard' => $onboard,
                'message' => 'API Guide Access Active',
            );
        }

        return array(
            'ok' => false,
            'ready' => false,
            'identity_status' => 'verified',
            'pending_reason' => (string) ($inspect['reason_code'] ?? 'GRANT_NOT_CONFIRMED'),
            'inspect' => $inspect,
            'onboard' => $onboard,
            'message' => 'Factor onboarding returned success, but the api_guide grant was not confirmed.',
        );
    }

    /**
     * Map inspect result into local identity_status without granting access.
     *
     * @param array $inspect
     * @param string $current
     * @return string
     */
    public function identityStatusFromInspect(array $inspect, $current = '')
    {
        $current = strtolower(trim((string) $current));
        // Module grant and membership never change the identity badge.
        if (in_array($current, array('verified', 'api_guide_access_pending'), true)) {
            return 'verified';
        }
        if (!empty($inspect['identity_ok']) || !empty($inspect['factor_allowed'])) {
            return 'verified';
        }
        if (empty($inspect['identity_ok']) && ($inspect['reason_code'] ?? '') === 'FACTOR_ACCOUNT_INVALID') {
            return 'account_disabled';
        }

        return $current !== '' ? $current : 'pending_verification';
    }

    /**
     * Finance verifyFactorUser criteria: a registered active Factor identity.
     * A stored local Factor user id is not enough. Module grant is not consulted.
     *
     * @param array $verify verifyFactorUser() result
     * @param array $employee local directory row
     * @return array{persist:bool,identity_status:string,factor_user_id:int}
     */
    public function identityDecision(array $verify, array $employee)
    {
        $current = strtolower(trim((string) ($employee['identity_status'] ?? '')));
        if (!empty($verify['unavailable']) || (array_key_exists('api_available', $verify) && empty($verify['api_available']))) {
            return array(
                'persist' => false,
                'identity_status' => $current,
                'factor_user_id' => 0,
            );
        }
        if (empty($verify['found'])) {
            return array(
                'persist' => true,
                'identity_status' => 'not_registered',
                'factor_user_id' => 0,
            );
        }

        $person = is_array($verify['user'] ?? null) ? $verify['user'] : array();
        $factorId = (int) ($person['main_user_id'] ?? $person['id'] ?? 0);
        $employeeEmail = strtolower(trim((string) ($employee['work_email'] ?? ($employee['email'] ?? ''))));
        $factorEmail = strtolower(trim((string) ($person['email'] ?? '')));
        $emailOk = $employeeEmail === '' || $factorEmail === '' || $employeeEmail === $factorEmail;
        $accountStatus = strtolower(trim((string) ($person['account_status'] ?? 'active')));
        if ($factorId <= 0 || !$emailOk) {
            return array(
                'persist' => true,
                'identity_status' => 'not_registered',
                'factor_user_id' => 0,
            );
        }
        if (empty($verify['usable']) || in_array($accountStatus, array('inactive', 'disabled', 'suspended', 'removed'), true)) {
            $disabled = in_array($accountStatus, array('inactive', 'disabled', 'suspended', 'removed'), true);

            return array(
                'persist' => true,
                'identity_status' => $disabled ? 'account_disabled' : 'needs_verify',
                'factor_user_id' => $factorId,
            );
        }

        return array(
            'persist' => true,
            'identity_status' => 'verified',
            'factor_user_id' => $factorId,
        );
    }

    /**
     * Membership and user_module_access are an access action, not the identity badge.
     *
     * @param array $inspect
     * @return array{access_action:string,access_action_label:string,can_authorize_access:bool}
     */
    public function accessActionFromInspect(array $inspect)
    {
        if (!empty($inspect['factor_allowed']) || ($inspect['grant_state'] ?? '') === 'active') {
            return array(
                'access_action' => 'active',
                'access_action_label' => '',
                'can_authorize_access' => false,
                'api_guide_access_state' => 'Active',
                'api_guide_access_reason' => '',
            );
        }
        if (($inspect['reason_code'] ?? '') === 'FACTOR_UNAVAILABLE'
            || ($inspect['membership_state'] ?? '') === 'unavailable'
            || ($inspect['grant_state'] ?? '') === 'unavailable'
        ) {
            return array(
                'access_action' => 'unavailable',
                'access_action_label' => '',
                'can_authorize_access' => false,
                'api_guide_access_state' => 'Pending',
                'api_guide_access_reason' => 'Factor authorization is unavailable.',
            );
        }
        if (($inspect['membership_state'] ?? '') === 'missing'
            || ($inspect['grant_state'] ?? '') === 'missing'
            || ($inspect['grant_state'] ?? '') === 'denied'
        ) {
            $reason = ($inspect['membership_state'] ?? '') === 'missing'
                ? 'API Guide access is pending.'
                : 'API Guide module assignment is not yet active.';

            return array(
                'access_action' => 'grant',
                'access_action_label' => 'Grant API Guide Access',
                'can_authorize_access' => true,
                'api_guide_access_state' => 'Pending',
                'api_guide_access_reason' => $reason,
            );
        }
        if (in_array((string) ($inspect['membership_state'] ?? ''), array('suspended', 'removed'), true)) {
            return array(
                'access_action' => 'blocked',
                'access_action_label' => '',
                'can_authorize_access' => false,
                'api_guide_access_state' => 'Pending',
                'api_guide_access_reason' => 'Membership requires Control Center review.',
            );
        }

        return array(
            'access_action' => 'grant',
            'access_action_label' => 'Grant API Guide Access',
            'can_authorize_access' => true,
            'api_guide_access_state' => 'Pending',
            'api_guide_access_reason' => 'API Guide access is pending.',
        );
    }
}
