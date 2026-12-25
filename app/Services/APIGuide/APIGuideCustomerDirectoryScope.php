<?php

namespace App\Services\APIGuide;

/**
 * Customer Employee Directory company scope.
 *
 * The selected brand and branch come from the trusted API Guide context,
 * which is built from the E-Factor session and Factor HTTP checks.
 * This class re-checks that selection against Factor membership and
 * current-owner APIs before any directory read or write.
 *
 * Local display names, query parameters and posted brand fields are not
 * authorization. PHP 7.4.33 compatible.
 */
class APIGuideCustomerDirectoryScope
{
    /** @var array<string,array> */
    protected static $memo = array();

    /**
     * @param array $context
     * @return array
     */
    public function resolve(array $context)
    {
        $actorId = (int) ($context['main_user_id'] ?? ($context['erp_user_id'] ?? 0));
        $brandId = strtoupper(trim((string) ($context['brand_id'] ?? '')));
        $branchRaw = trim((string) ($context['branch_id'] ?? ''));
        $companyUserId = (int) ($context['api_guide_user_id'] ?? 0);
        $wide = $this->isWideBranch($branchRaw);
        $branchId = $wide ? '' : $branchRaw;
        $key = $actorId . '|' . $brandId . '|' . $branchId . '|' . $companyUserId;
        if (isset(self::$memo[$key]) && is_array(self::$memo[$key])) {
            return self::$memo[$key];
        }

        $denied = array(
            'ok' => false,
            'denied' => true,
            'unavailable' => false,
            'message' => 'You are not authorized to manage employees for this company.',
            'actor_user_id' => $actorId,
            'company_user_id' => $companyUserId,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'all_branches' => $wide,
        );

        if ($actorId <= 0 || $companyUserId <= 0 || $brandId === '') {
            $denied['message'] = 'The selected Factor company could not be resolved from this session.';
            self::$memo[$key] = $denied;
            return $denied;
        }

        $accessType = strtolower(trim((string) ($context['api_guide_access_type'] ?? '')));
        if (empty($context['can_access_api_guide']) || $accessType !== 'customer' || !empty($context['is_customer_team_member'])) {
            $denied['message'] = 'Only the Customer Owner can manage employees for the selected company.';
            self::$memo[$key] = $denied;
            return $denied;
        }

        $factor = new APIGuideFactorAuthorizationClient();
        $listed = $factor->membershipList($actorId);
        if (empty($listed['http_ok'])) {
            $denied['denied'] = false;
            $denied['unavailable'] = true;
            $denied['message'] = 'Factor company membership is unavailable. Employee records were not listed.';
            self::$memo[$key] = $denied;
            return $denied;
        }

        $data = is_array($listed['data'] ?? null) ? $listed['data'] : array();
        $memberships = isset($data['memberships']) && is_array($data['memberships']) ? $data['memberships'] : array();
        $brandAuthorized = false;
        foreach ($memberships as $membership) {
            if (!is_array($membership)) {
                continue;
            }
            $memberBrand = strtoupper(trim((string) ($membership['brand_id'] ?? '')));
            if ($memberBrand !== '' && $memberBrand === $brandId) {
                $brandAuthorized = true;
                break;
            }
        }
        if (!$brandAuthorized) {
            $denied['message'] = 'This Factor user is not a member of the selected company.';
            self::$memo[$key] = $denied;
            return $denied;
        }

        $ownership = $factor->ownershipCheck($actorId, $brandId);
        if (empty($ownership['http_ok'])) {
            $denied['denied'] = false;
            $denied['unavailable'] = true;
            $denied['message'] = 'Factor could not confirm Customer Owner authority. Employee records were not changed.';
            self::$memo[$key] = $denied;
            return $denied;
        }
        $ownershipData = is_array($ownership['data'] ?? null) ? $ownership['data'] : array();
        if (empty($ownershipData['is_current_owner'])) {
            $denied['message'] = 'Only the current Customer Owner can manage employees for this company.';
            self::$memo[$key] = $denied;
            return $denied;
        }

        if (!$wide) {
            $branchCheck = $factor->membershipCheck($actorId, $brandId, $branchId);
            if (empty($branchCheck['http_ok'])) {
                $denied['denied'] = false;
                $denied['unavailable'] = true;
                $denied['message'] = 'Factor could not confirm the selected branch. Employee records were not listed.';
                self::$memo[$key] = $denied;
                return $denied;
            }
            $branchData = is_array($branchCheck['data'] ?? null) ? $branchCheck['data'] : array();
            if (empty($branchData['belongs'])) {
                $denied['message'] = 'The selected branch is outside this Customer Owner\'s Factor membership.';
                self::$memo[$key] = $denied;
                return $denied;
            }
        }

        $scope = array(
            'ok' => true,
            'denied' => false,
            'unavailable' => false,
            'message' => '',
            'actor_user_id' => $actorId,
            'company_user_id' => $companyUserId,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'all_branches' => $wide,
        );
        self::$memo[$key] = $scope;

        return $scope;
    }

    /**
     * @param array $context
     * @param int $memberId
     * @return array
     */
    public function authorizeMember(array $context, $memberId)
    {
        $scope = $this->resolve($context);
        if (empty($scope['ok'])) {
            return $scope;
        }

        $memberId = (int) $memberId;
        $member = (new \App\Models\APIGuide\APIGuideCustomerTeamModel())->findMemberById($memberId);
        if (empty($member['id'])) {
            return array(
                'ok' => false,
                'denied' => false,
                'unavailable' => false,
                'not_found' => true,
                'message' => 'Employee not found.',
                'member' => array(),
                'scope' => $scope,
            );
        }
        if (!$this->memberVisible($scope, $member)) {
            return array(
                'ok' => false,
                'denied' => true,
                'unavailable' => false,
                'not_found' => false,
                'message' => 'This employee is outside the selected company or branch.',
                'member' => array(),
                'scope' => $scope,
            );
        }

        return array(
            'ok' => true,
            'denied' => false,
            'unavailable' => false,
            'message' => '',
            'member' => $member,
            'scope' => $scope,
        );
    }

    /**
     * @param array $scope
     * @param array $member
     * @return bool
     */
    public function memberVisible(array $scope, array $member)
    {
        if (empty($scope['ok'])) {
            return false;
        }
        if ((int) ($member['company_ag_user_id'] ?? 0) !== (int) ($scope['company_user_id'] ?? 0)) {
            return false;
        }
        $brandId = strtoupper(trim((string) ($member['brand_id'] ?? '')));
        if ($brandId === '' || $brandId !== (string) ($scope['brand_id'] ?? '')) {
            return false;
        }

        return $this->branchVisible($scope, (string) ($member['branch_id'] ?? ''));
    }

    /**
     * @param array $scope
     * @param string $employeeBranch
     * @return bool
     */
    public function branchVisible(array $scope, $employeeBranch)
    {
        if (!empty($scope['all_branches'])) {
            return true;
        }
        $allowed = trim((string) ($scope['branch_id'] ?? ''));
        $employeeBranch = trim((string) $employeeBranch);

        return $allowed !== '' && strcasecmp($employeeBranch, $allowed) === 0;
    }

    /**
     * Posted brand or branch values cannot move an employee to another scope.
     *
     * @param array $scope
     * @param array $payload
     * @return array|null
     */
    public function rejectInjectedScope(array $scope, array $payload)
    {
        if (empty($scope['ok'])) {
            return array(
                'success' => false,
                'ok' => false,
                'scope_denied' => !empty($scope['denied']),
                'scope_unavailable' => !empty($scope['unavailable']),
                'message' => (string) ($scope['message'] ?? 'Company scope could not be confirmed.'),
            );
        }

        $postedBrand = strtoupper(trim((string) (
            $payload['brand_id'] ?? ($payload['company_id'] ?? ($payload['brand_code'] ?? ''))
        )));
        if ($postedBrand !== '' && $postedBrand !== (string) $scope['brand_id']) {
            return array(
                'success' => false,
                'ok' => false,
                'scope_denied' => true,
                'message' => 'Submitted company does not match the selected Factor company.',
            );
        }

        if (!array_key_exists('branch_id', $payload) && !array_key_exists('branch_code', $payload)) {
            return null;
        }
        $postedBranch = trim((string) ($payload['branch_id'] ?? ($payload['branch_code'] ?? '')));
        if (!empty($scope['all_branches'])) {
            if (!$this->isWideBranch($postedBranch)) {
                return array(
                    'success' => false,
                    'ok' => false,
                    'scope_denied' => true,
                    'message' => 'Submitted branch is outside the selected Factor company scope.',
                );
            }

            return null;
        }
        if (strcasecmp($postedBranch, (string) $scope['branch_id']) !== 0) {
            return array(
                'success' => false,
                'ok' => false,
                'scope_denied' => true,
                'message' => 'Submitted branch does not match the selected Factor branch.',
            );
        }

        return null;
    }

    /**
     * @param mixed $value
     * @return bool
     */
    public function isWideBranch($value)
    {
        $value = strtolower(trim((string) $value));

        return in_array(
            $value,
            array('', '0', 'all', 'all_branches', 'all branches', 'company', 'company-wide', 'company_wide'),
            true
        );
    }

    /**
     * @param array $scope
     * @return array
     */
    public function failure(array $scope)
    {
        return array(
            'success' => false,
            'ok' => false,
            'scope_denied' => !empty($scope['denied']),
            'scope_unavailable' => !empty($scope['unavailable']),
            'message' => (string) ($scope['message'] ?? 'You cannot manage that employee.'),
        );
    }
}
