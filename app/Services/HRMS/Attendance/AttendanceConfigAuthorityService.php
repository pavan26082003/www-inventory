<?php

namespace App\Services\HRMS\Attendance;

use App\Services\HRMS\Authorization\FactorApiV1Client;
use App\Services\HRMS\Authorization\FactorBranchId;
use App\Services\HRMS\FactorOrganizationKey;

/**
 * Single decision point for who may change COMPANY-LEVEL Attendance Settings.
 *
 * The branch a user happens to be browsing is navigation context. It is never
 * proof of authority, so nothing here reads it. Authority comes from:
 *   1. a verified Factor identity with active HRMS membership of the company,
 *   2. the effective organization_rules.manage permission, and
 *   3. a verified company-wide Factor authority (company owner / control-centre
 *      administrator, or an active company-wide "All branches" HRMS grant).
 *
 * A branch-restricted administrator holds (1) and (2) for their own branch only.
 * Because (3) is read from Factor and not from the selected branch, switching
 * branches or forging request fields cannot widen their write scope.
 *
 * PHP 7.4 compatible.
 */
class AttendanceConfigAuthorityService
{
    /** Factor's literal company-wide branch token. */
    const ALL_BRANCHES = 'all branches';

    /** @var array<string,array<string,mixed>> */
    private static $memo = array();

    /** @var FactorApiV1Client|null */
    private $factor;

    public function __construct($factor = null)
    {
        $this->factor = $factor;
    }

    /**
     * @param array<string,mixed> $context   HRMS context from HRMSBaseController::getHrmsContext()
     * @return array<string,mixed> {
     *   can_view:bool, can_manage:bool, company_wide:bool, level:string, source:string, reason:string, message:string
     * }
     */
    public function decide(array $context): array
    {
        $factorUserId = (int) ($context['erp_user_id'] ?? ($context['factor_user_id'] ?? ($context['main_user_id'] ?? 0)));
        $brandId = FactorOrganizationKey::id($context['brand_id'] ?? ($context['erp_brand_id'] ?? ''));
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        $contextLevel = strtolower((string) ($context['erp_access_level'] ?? ($context['access_level'] ?? '')));

        $memoKey = $factorUserId . '|' . $brandId . '|' . $contextLevel . '|' . md5(implode(',', $permissions));
        if (isset(self::$memo[$memoKey])) {
            return self::$memo[$memoKey];
        }

        $result = $this->evaluate($context, $factorUserId, $brandId, $permissions, $contextLevel);
        self::$memo[$memoKey] = $result;
        return $result;
    }

    /** Test hook: forget memoised decisions. */
    public static function forgetMemo(): void
    {
        self::$memo = array();
    }

    /**
     * @param array<string,mixed> $context
     * @param array<int,string> $permissions
     * @return array<string,mixed>
     */
    private function evaluate(array $context, int $factorUserId, string $brandId, array $permissions, string $contextLevel): array
    {
        $canView = $this->has($permissions, 'organization_rules.view');
        $deny = function (string $reason, string $message) use ($canView) {
            return array(
                'can_view' => $canView,
                'can_manage' => false,
                'company_wide' => false,
                'level' => '',
                'source' => '',
                'reason' => $reason,
                'message' => $message,
            );
        };

        // 1. Verified Factor identity, active company membership and HRMS access.
        if ($factorUserId <= 0 || $brandId === '') {
            return $deny('identity_unverified', 'Your identity or company could not be verified.');
        }
        if (empty($context['erp_can_access']) || empty($context['can_login'])) {
            return $deny('hrms_access_denied', 'HRMS access is not active for your account in this company.');
        }
        if ((string) ($context['status'] ?? 'active') !== 'active') {
            return $deny('account_inactive', 'Your HRMS account is not active.');
        }

        // 2. Effective manage permission (role matrix, Factor level, user overrides).
        if (!$this->has($permissions, 'organization_rules.manage')) {
            return $deny('permission_missing', 'You can view Attendance Settings but do not have permission to change them.');
        }

        // 3. Company-wide authority, verified against Factor - never the selected branch.
        try {
            $factor = $this->factor ?: new FactorApiV1Client();
            if ($factor->isBrandOwner($factorUserId, $brandId) || $factor->isControlCenterSuperAdmin($factorUserId)) {
                return array(
                    'can_view' => true, 'can_manage' => true, 'company_wide' => true,
                    'level' => 'owner', 'source' => 'factor_company_owner', 'reason' => 'allowed', 'message' => '',
                );
            }
            $grants = $factor->listGrants($factorUserId, $brandId);
        } catch (\Throwable $e) {
            error_log('[HRMS][attendance-authority] factor_unavailable user=' . $factorUserId . ' brand=' . $brandId . ' ' . get_class($e));
            return $deny('factor_unavailable', 'Company authority could not be verified. Try again shortly.');
        }

        $companyLevel = '';
        $rank = array('restricted' => 1, 'employee' => 1, 'viewer' => 2, 'operator' => 3, 'manager' => 4, 'admin' => 5, 'owner' => 6);
        foreach ((array) $grants as $grant) {
            if (!is_array($grant)) {
                continue;
            }
            if (strtolower((string) ($grant['module_key'] ?? '')) !== 'hrms'
                || strtolower((string) ($grant['access_status'] ?? '')) !== 'active') {
                continue;
            }
            $grantBrand = FactorOrganizationKey::id($grant['brand_id'] ?? $brandId);
            if ($grantBrand !== '' && strcasecmp($grantBrand, $brandId) !== 0) {
                continue;
            }
            $branch = strtolower(trim((string) ($grant['branch_id'] ?? '')));
            $companyWide = $branch === '' || $branch === self::ALL_BRANCHES || FactorBranchId::normalize($branch) === '';
            if (!$companyWide) {
                continue;
            }
            $level = strtolower((string) ($grant['access_level'] ?? ''));
            if (($rank[$level] ?? 0) > ($rank[$companyLevel] ?? 0)) {
                $companyLevel = $level;
            }
        }

        if ($companyLevel === '') {
            return $deny('branch_restricted', 'Your access is limited to specific branches. Company-wide configuration requires company-wide access.');
        }
        if (in_array($companyLevel, array('owner', 'admin'), true)) {
            return array(
                'can_view' => true, 'can_manage' => true, 'company_wide' => true,
                'level' => $companyLevel, 'source' => 'factor_company_wide_grant', 'reason' => 'allowed', 'message' => '',
            );
        }

        // Company-wide manager/operator (for example an HR administrator): the manage
        // permission must come from the HRMS role matrix or an explicit override for that
        // person - not from an owner/admin grant on whichever branch is selected.
        if (in_array($companyLevel, array('manager', 'operator'), true)
            && !in_array($contextLevel, array('owner', 'admin'), true)) {
            return array(
                'can_view' => true, 'can_manage' => true, 'company_wide' => true,
                'level' => $companyLevel, 'source' => 'hrms_role_with_company_wide_grant', 'reason' => 'allowed', 'message' => '',
            );
        }

        return $deny('company_wide_level_insufficient', 'Your company-wide access level does not allow changing company configuration.');
    }

    /** @param array<int,string> $permissions */
    private function has(array $permissions, string $key): bool
    {
        return in_array('*', $permissions, true) || in_array($key, $permissions, true);
    }
}
