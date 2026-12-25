<?php

namespace App\Services\HRMS\Authorization;

/**
 * Two-layer HRMS entry result.
 *
 * Factor API V1 (POST /api/v1/factor/authorize) remains the central authority.
 * This class does not query Factor tables and does not rename Factor codes.
 * It keeps the original Factor reason and adds an HRMS-local reason after
 * Factor has returned ACCESS_GRANTED.
 *
 * PHP 7.4 compatible.
 */
class HrmsAccessDecision
{
    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public static function build(array $input)
    {
        $factorAllowed = !empty($input['factor_allowed']);
        $factorReason = strtoupper(trim((string) ($input['factor_reason'] ?? '')));
        if ($factorAllowed && $factorReason === '') {
            $factorReason = 'ACCESS_GRANTED';
        }
        $sessionAuthenticated = !empty($input['session_authenticated']);
        $sessionCookie = !empty($input['session_cookie']);
        $localAllowed = !empty($input['local_allowed']);

        if (!$sessionAuthenticated && empty($input['allow_without_session'])) {
            $code = $sessionCookie ? 'SESSION_EXPIRED' : 'AUTHENTICATION_REQUIRED';
            return self::envelope(false, 'authentication', $code, array(
                'allowed' => false,
                'reason_code' => $code,
            ), array(
                'allowed' => false,
                'reason_code' => 'NOT_REACHED',
            ));
        }

        if (!$factorAllowed) {
            $normalized = self::normalizeFactorReason($factorReason);
            $layer = self::layerForFactorCode($normalized);
            return self::envelope(false, $layer, $normalized, array(
                'allowed' => false,
                'reason_code' => $factorReason !== '' ? $factorReason : $normalized,
            ), array(
                'allowed' => false,
                'reason_code' => 'NOT_REACHED',
            ));
        }

        if (!$localAllowed) {
            $localCode = self::localReason($input);
            return self::envelope(false, 'hrms', $localCode, array(
                'allowed' => true,
                'reason_code' => 'ACCESS_GRANTED',
            ), array(
                'allowed' => false,
                'reason_code' => $localCode,
            ));
        }

        return self::envelope(true, '', 'ACCESS_GRANTED', array(
            'allowed' => true,
            'reason_code' => 'ACCESS_GRANTED',
        ), array(
            'allowed' => true,
            'reason_code' => 'HRMS_LOCAL_GRANTED',
        ));
    }

    /**
     * @param array<string,mixed> $factor
     * @param array<string,mixed> $local
     * @return array<string,mixed>
     */
    private static function envelope($allowed, $layer, $reason, array $factor, array $local)
    {
        return array(
            'allowed' => (bool) $allowed,
            'failure_layer' => (string) $layer,
            'reason_code' => (string) $reason,
            'factor' => $factor,
            'local' => $local,
        );
    }

    /**
     * @param array<string,mixed> $input
     */
    private static function localReason(array $input)
    {
        $stage = (string) ($input['local_stage'] ?? '');
        $userFound = !empty($input['local_user_found']);
        $userType = strtolower((string) ($input['user_type'] ?? ''));
        $status = strtolower((string) ($input['user_status'] ?? ''));
        $canLogin = !empty($input['hrms_can_login']);
        $branchAssigned = !empty($input['branch_assigned']);

        if ($stage === 'hrms_db_unavailable' || $stage === 'lookup_failed') {
            return 'HRMS_AUTHORIZATION_ERROR';
        }
        if ($stage === 'brand_mismatch' || !$branchAssigned) {
            return 'HRMS_BRANCH_NOT_ASSIGNED';
        }
        if (!$userFound) {
            return !empty($input['owner_provision_failed'])
                ? 'HRMS_AUTHORIZATION_ERROR'
                : 'HRMS_EMPLOYEE_NOT_LINKED';
        }
        if ($status === 'blocked') {
            return 'HRMS_LOGIN_DISABLED';
        }
        if ($status !== '' && $status !== 'active') {
            return 'HRMS_EMPLOYEE_INACTIVE';
        }
        if (!$canLogin && $userType !== 'system') {
            return 'HRMS_LOGIN_DISABLED';
        }
        return 'HRMS_ROLE_RESTRICTED';
    }

    /**
     * Employee login uses can_login. Legacy owner provisioning stores
     * user_type system with can_login=0 and must not be treated as that
     * employee switch. Any non-active status, including blocked, is an
     * explicit local restriction for every account, including admin rows.
     * Entry does not clear that status. Recovery is a separate HRMS status change.
     *
     * Important: an active local system row is NOT Factor ownership.
     * Company Owner authority comes only from Factor (brands.current_owner_user_id
     * / authorize access_level=owner). Inactive historical Owner shadows must
     * never regain local login via this helper alone.
     *
     * @param array<string,mixed> $user
     */
    public static function localLoginAllowed(array $user)
    {
        $id = (int) ($user['hrms_user_id'] ?? ($user['id'] ?? 0));
        if ($id <= 0) {
            return false;
        }
        $status = strtolower(trim((string) ($user['status'] ?? '')));
        if ($status !== 'active') {
            return false;
        }
        if (strtolower(trim((string) ($user['user_type'] ?? ''))) === 'system') {
            return true;
        }
        return (int) ($user['can_login'] ?? 0) === 1;
    }

    /**
     * True only when Factor already classified this session as brand Owner.
     * Local user_type=system / display_name=Owner never imply ownership.
     *
     * @param array<string,mixed> $context
     */
    public static function isFactorConfirmedOwner(array $context)
    {
        $level = strtolower(trim((string) ($context['erp_access_level'] ?? '')));
        if ($level === 'owner') {
            return true;
        }
        return !empty($context['is_factor_owner']) || !empty($context['is_owner']);
    }

    /**
     * Historical Factor Owner shadow rows (user_type=system) that are not active
     * must be hidden from active Owner / admin actor lists.
     *
     * @param array<string,mixed> $user
     */
    public static function isInactiveHistoricalSystemActor(array $user)
    {
        $type = strtolower(trim((string) ($user['user_type'] ?? '')));
        if ($type !== 'system') {
            return false;
        }
        $status = strtolower(trim((string) ($user['status'] ?? '')));
        return $status !== 'active';
    }

    public static function normalizeFactorReason($reason)
    {
        $reason = strtoupper(trim((string) $reason));
        $map = array(
            'AUTHENTICATION_REQUIRED' => 'AUTHENTICATION_REQUIRED',
            'UNAUTHENTICATED' => 'AUTHENTICATION_REQUIRED',
            'SESSION_EXPIRED' => 'SESSION_EXPIRED',
            'BRAND_ACCESS_DENIED' => 'BRAND_ACCESS_DENIED',
            'BRAND_SCOPE_UNRESOLVED' => 'BRAND_ACCESS_DENIED',
            'FACTOR_BRAND_MISMATCH' => 'BRAND_ACCESS_DENIED',
            'MEMBERSHIP_MISSING' => 'BRAND_ACCESS_DENIED',
            'BRANCH_ACCESS_DENIED' => 'BRANCH_ACCESS_DENIED',
            'BRANCH_REQUIRED' => 'BRANCH_ACCESS_DENIED',
            'BRANCH_NOT_IN_BRAND' => 'BRANCH_ACCESS_DENIED',
            'BRANCH_SCOPE_DENIED' => 'BRANCH_ACCESS_DENIED',
            'FACTOR_BRANCH_MISMATCH' => 'BRANCH_ACCESS_DENIED',
            'MODULE_NOT_ASSIGNED' => 'MODULE_NOT_ASSIGNED',
            'MODULE_REVOKED_OVERLAY' => 'MODULE_NOT_ASSIGNED',
            'MODULE_CATALOGUE_INACTIVE' => 'MODULE_NOT_ASSIGNED',
            'SUBSCRIPTION_INACTIVE' => 'SUBSCRIPTION_INACTIVE',
            'SUBSCRIPTION_MISSING' => 'SUBSCRIPTION_INACTIVE',
            'SUBSCRIPTION_EXPIRED' => 'SUBSCRIPTION_EXPIRED',
            'MEMBERSHIP_REQUIRED' => 'MEMBERSHIP_SUSPENDED',
            'MEMBERSHIP_SUSPENDED' => 'MEMBERSHIP_SUSPENDED',
            'MEMBERSHIP_INACTIVE' => 'MEMBERSHIP_SUSPENDED',
            'FACTOR_UNAVAILABLE' => 'AUTHORIZATION_SERVICE_UNAVAILABLE',
            'ERP_CONTEXT_RUNTIME_FAILURE' => 'AUTHORIZATION_SERVICE_UNAVAILABLE',
        );
        if (isset($map[$reason])) {
            return $map[$reason];
        }
        return $reason !== '' ? $reason : 'AUTHORIZATION_SERVICE_UNAVAILABLE';
    }

    public static function layerForFactorCode($code)
    {
        if (in_array($code, array('AUTHENTICATION_REQUIRED', 'SESSION_EXPIRED'), true)) {
            return 'authentication';
        }
        if (in_array($code, array('AUTHORIZATION_SERVICE_UNAVAILABLE', 'HRMS_AUTHORIZATION_ERROR'), true)) {
            return 'system';
        }
        if (strpos((string) $code, 'HRMS_') === 0) {
            return 'hrms';
        }
        return 'factor';
    }

    /**
     * @return array{icon:string,title:string,description:string,action:string,action_label:string}
     */
    public static function presentation($reasonCode)
    {
        $reasonCode = (string) $reasonCode;
        $pages = array(
            'AUTHENTICATION_REQUIRED' => array(
                'icon' => 'log-in',
                'title' => 'Sign in to continue',
                'description' => 'Open HRMS from your signed-in E-Factor account.',
                'action' => 'signin',
                'action_label' => 'Sign In',
            ),
            'SESSION_EXPIRED' => array(
                'icon' => 'clock',
                'title' => 'Your session has expired',
                'description' => 'Sign in again to continue to HRMS.',
                'action' => 'signin',
                'action_label' => 'Sign In',
            ),
            'BRAND_ACCESS_DENIED' => array(
                'icon' => 'building-2',
                'title' => "You don't have access to this company",
                'description' => "Your E-Factor account isn't authorized for the selected company.",
                'action' => 'companies',
                'action_label' => 'Change Company',
            ),
            'BRANCH_ACCESS_DENIED' => array(
                'icon' => 'map-pin',
                'title' => "You don't have access to this branch",
                'description' => 'Your E-Factor account is not authorized for the selected branch.',
                'action' => 'home',
                'action_label' => 'Back to E-Factor',
            ),
            'MODULE_NOT_ASSIGNED' => array(
                'icon' => 'layout-grid',
                'title' => "HRMS isn't enabled for your account",
                'description' => "You have company access, but HRMS hasn't been assigned to your account.",
                'action' => 'home',
                'action_label' => 'Back to E-Factor',
            ),
            'SUBSCRIPTION_INACTIVE' => array(
                'icon' => 'badge-alert',
                'title' => 'HRMS subscription is not active',
                'description' => 'This company does not have an active HRMS subscription.',
                'action' => 'home',
                'action_label' => 'Back to E-Factor',
            ),
            'SUBSCRIPTION_EXPIRED' => array(
                'icon' => 'calendar-x',
                'title' => 'HRMS subscription has expired',
                'description' => 'The HRMS subscription for this company has expired.',
                'action' => 'home',
                'action_label' => 'Back to E-Factor',
            ),
            'MEMBERSHIP_SUSPENDED' => array(
                'icon' => 'shield-off',
                'title' => 'Your company access is suspended',
                'description' => 'Your E-Factor membership for this company is not active.',
                'action' => 'home',
                'action_label' => 'Back to E-Factor',
            ),
            'HRMS_EMPLOYEE_NOT_LINKED' => array(
                'icon' => 'user-round',
                'title' => "Your HRMS account isn't set up yet",
                'description' => 'Your E-Factor account has HRMS access, but your employee profile has not been linked. Contact your HR administrator.',
                'action' => 'home',
                'action_label' => 'Back to E-Factor',
            ),
            'HRMS_LOGIN_DISABLED' => array(
                'icon' => 'lock',
                'title' => 'Your HRMS login has been disabled',
                'description' => 'Your company access is active, but your HRMS login has been restricted. Contact your HR administrator.',
                'action' => 'home',
                'action_label' => 'Back to E-Factor',
            ),
            'HRMS_EMPLOYEE_INACTIVE' => array(
                'icon' => 'user-x',
                'title' => 'Your HRMS profile is not active',
                'description' => 'Your E-Factor access is active, but your HRMS profile is not active. Contact your HR administrator.',
                'action' => 'home',
                'action_label' => 'Back to E-Factor',
            ),
            'HRMS_ROLE_RESTRICTED' => array(
                'icon' => 'shield',
                'title' => "You can't open this HRMS page",
                'description' => 'Your HRMS role does not include this action.',
                'action' => 'retry',
                'action_label' => 'Back to HRMS',
            ),
            'HRMS_BRANCH_NOT_ASSIGNED' => array(
                'icon' => 'map-pin',
                'title' => 'Your HRMS branch is not assigned',
                'description' => 'Your E-Factor access is active, but your HRMS profile is not assigned to this branch.',
                'action' => 'home',
                'action_label' => 'Back to E-Factor',
            ),
            'AUTHORIZATION_SERVICE_UNAVAILABLE' => array(
                'icon' => 'cloud-off',
                'title' => "We're unable to verify access right now",
                'description' => 'E-Factor authorization could not be reached. Try again in a moment.',
                'action' => 'retry',
                'action_label' => 'Try Again',
            ),
            'HRMS_AUTHORIZATION_ERROR' => array(
                'icon' => 'server-off',
                'title' => "We're unable to open HRMS right now",
                'description' => 'HRMS could not complete the local access check. This is not a company-access denial.',
                'action' => 'retry',
                'action_label' => 'Try Again',
            ),
        );
        if (isset($pages[$reasonCode])) {
            return $pages[$reasonCode];
        }
        return array(
            'icon' => 'shield-alert',
            'title' => "We couldn't confirm your E-Factor access",
            'description' => 'Access was not granted. This is not an HRMS employee restriction.',
            'action' => 'home',
            'action_label' => 'Back to E-Factor',
        );
    }
}
