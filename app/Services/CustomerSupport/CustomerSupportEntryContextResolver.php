<?php

namespace App\Services\CustomerSupport;

/**
 * First open for Customer Support, matching Finance entry order.
 *
 * Session person, then a brand and a concrete branch. A launch note or URL
 * value is kept. When either is missing, Factor access.module_access is read
 * for customer_support. One matching brand is used. All branches becomes the
 * head office, or the only authorized branch. Identity, membership, and the
 * module grant run after that pair exists.
 *
 * Does not edit Factor. Calls the Factor classes that already exist.
 * PHP 7.4.33 compatible.
 */
class CustomerSupportEntryContextResolver
{
    /**
     * @param mixed $factorUserId
     * @param string $email
     * @param string $urlBrand used only when the launch session has no brand
     * @param string $urlBranch used only when the launch session has no branch
     * @return array
     */
    public function resolve($factorUserId, $email, $urlBrand = '', $urlBranch = '')
    {
        $factorUserId = trim((string) $factorUserId);
        $email = strtolower(trim((string) $email));
        if ($factorUserId === '' || !ctype_digit($factorUserId) || (int) $factorUserId <= 0) {
            return $this->deny('AUTH_REQUIRED', 'Sign in is required before opening Customer Support.');
        }

        $scope = $this->scopeFromLaunch((int) $factorUserId, $urlBrand, $urlBranch);
        $brand = $scope['brand_id'];
        $branch = $scope['branch_id'];
        if ($brand === '' || $branch === '') {
            $resolved = $this->resolveScopeFromGrants((int) $factorUserId, $brand, $branch);
            if (empty($resolved['ok'])) {
                return $this->deny(
                    (string) $resolved['code'],
                    (string) $resolved['message']
                );
            }
            $brand = (string) $resolved['brand_id'];
            $branch = (string) $resolved['branch_id'];
        }

        $client = new FactorModuleAuthHttpClient();
        $identity = $client->lookupIdentity((int) $factorUserId, $email);
        if (empty($identity['ok'])) {
            return $this->deny('EXTERNAL_AUTHORIZATION_UNAVAILABLE', 'Factor identity verification could not be completed.');
        }
        if (empty($identity['exists']) || !$this->identityUsable($identity)) {
            return $this->deny('IDENTITY_UNVERIFIED', 'Factor registration verification is incomplete for this account.');
        }

        $membership = $client->checkMembership((int) $factorUserId, $brand, $branch);
        if (empty($membership['ok'])) {
            return $this->deny('EXTERNAL_AUTHORIZATION_UNAVAILABLE', 'Factor membership could not be verified for Customer Support.');
        }
        if (empty($membership['belongs'])) {
            return $this->deny('COMPANY_MEMBERSHIP_MISMATCH', 'Authenticated user is not a Factor member of this brand and branch.');
        }

        $grant = $this->moduleGrant((int) $factorUserId, $brand, $branch);
        if (empty($grant['available'])) {
            return $this->deny('EXTERNAL_AUTHORIZATION_UNAVAILABLE', 'Factor module access could not be verified for Customer Support.');
        }
        if (empty($grant['allowed'])) {
            return $this->deny(
                'FACTOR_MODULE_MISSING',
                isset($grant['message']) && $grant['message'] !== ''
                    ? (string) $grant['message']
                    : 'An active Factor customer_support module grant is required for the selected brand and branch.'
            );
        }

        try {
            $workspace = (new SupportWorkspaceService())->requireCanonicalWorkspaceByFactorBrand($brand);
        } catch (\Throwable $e) {
            return $this->deny('WORKSPACE_RECONCILIATION_REQUIRED', $e->getMessage());
        }

        $isOwner = false;
        if (class_exists('\\App\\Services\\Factor\\FactorAuthorizationService')) {
            $isOwner = (new \App\Services\Factor\FactorAuthorizationService())->isBrandOwner((int) $factorUserId, $brand);
        }

        $entry = array(
            'allowed' => true,
            'pending_setup' => false,
            'ensure_owner' => $isOwner,
            'requires_local_roles' => $isOwner ? false : true,
            'code' => $isOwner ? 'ALLOWED_OWNER' : 'ALLOWED_FACTOR_GRANT',
            'message' => $isOwner
                ? 'Verified Brand Owner entry with active Customer Support module authorization.'
                : 'Factor Customer Support module grant authorized entry.',
            'path' => $isOwner ? 'factor_owner' : 'factor_grant',
            'factor_brand_code' => $brand,
            'factor_brand_id' => 0,
            'factor_branch_id' => $branch,
            'source' => 'customer_support_entry',
            'from_launch' => !empty($scope['from_launch'])
        );

        return array(
            'allowed' => true,
            'message' => $entry['message'],
            'workspace' => $workspace,
            'entry' => $entry
        );
    }

    /**
     * customer_support on Factor access.module_access for this branch.
     * Company-wide "All branches" still counts when the selected branch is authorized.
     *
     * @param int $factorUserId
     * @param string $brand
     * @param string $branch
     * @return array
     */
    public function moduleGrant($factorUserId, $brand, $branch)
    {
        $factorUserId = (int) $factorUserId;
        $brand = OrganizationId::normalizeBrand($brand);
        $branch = OrganizationId::normalizeBranch($branch);
        if ($branch === 'all') {
            $branch = '';
        }
        if ($factorUserId <= 0 || $brand === '' || $branch === '') {
            return array(
                'available' => true,
                'allowed' => false,
                'message' => 'A Factor brand (BR…) and branch (BH…) are required.',
                'reason_code' => 'BRANCH_REQUIRED'
            );
        }
        if (!class_exists('\\App\\Services\\Factor\\FactorAuthorizationService')) {
            return array(
                'available' => false,
                'allowed' => false,
                'message' => 'Factor authorization is unavailable.',
                'reason_code' => 'FACTOR_UNAVAILABLE'
            );
        }

        try {
            $auth = new \App\Services\Factor\FactorAuthorizationService();
            $moduleKey = \Config\FactorModuleAuthClient::moduleKey();
            $listed = $auth->listAssignedModules($factorUserId, $brand);
            $modules = isset($listed['modules']) && is_array($listed['modules']) ? $listed['modules'] : array();
            $hasModule = !empty($listed['ok']) && in_array($moduleKey, $modules, true);
            $branchOk = false;
            if ($hasModule) {
                $branches = $auth->listAuthorizedBranches($factorUserId, $brand);
                $rows = isset($branches['branches']) && is_array($branches['branches']) ? $branches['branches'] : array();
                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $id = OrganizationId::normalizeBranch(isset($row['id']) ? $row['id'] : '');
                    if ($id !== '' && $id === $branch) {
                        $branchOk = true;
                        break;
                    }
                }
            }

            return array(
                'available' => true,
                'allowed' => $hasModule && $branchOk,
                'message' => ($hasModule && $branchOk)
                    ? 'Customer Support module assignment covers this brand and branch.'
                    : ($hasModule
                        ? 'Factor branch is not covered for this brand.'
                        : 'Customer Support is not assigned on Factor access.module_access for this brand.'),
                'reason_code' => ($hasModule && $branchOk) ? '' : ($hasModule ? 'BRANCH_ACCESS_DENIED' : 'MODULE_GRANT_MISSING')
            );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support module assignment check failed: ' . $e->getMessage());
            return array(
                'available' => false,
                'allowed' => false,
                'message' => 'Factor authorization is unavailable.',
                'reason_code' => 'FACTOR_UNAVAILABLE'
            );
        }
    }

    /**
     * Launch session wins. URL brand or branch fills only a missing value.
     *
     * @param int $factorUserId
     * @param string $urlBrand
     * @param string $urlBranch
     * @return array
     */
    protected function scopeFromLaunch($factorUserId, $urlBrand, $urlBranch)
    {
        $brand = '';
        $branch = '';
        $fromLaunch = false;
        if (class_exists('\\App\\Services\\Factor\\FactorModuleLaunchService')) {
            $stored = (new \App\Services\Factor\FactorModuleLaunchService())->read(
                (int) $factorUserId,
                array(\Config\FactorModuleAuthClient::moduleKey())
            );
            if (is_array($stored)) {
                $brand = OrganizationId::normalizeBrand(isset($stored['brand_id']) ? $stored['brand_id'] : '');
                $branch = OrganizationId::normalizeBranch(isset($stored['branch_id']) ? $stored['branch_id'] : '');
                if ($branch === 'all') {
                    $branch = '';
                }
                $fromLaunch = $brand !== '';
            }
        }
        if ($brand === '') {
            $brand = OrganizationId::normalizeBrand($urlBrand);
        }
        if ($branch === '') {
            $branch = OrganizationId::normalizeBranch($urlBranch);
            if ($branch === 'all') {
                $branch = '';
            }
        }

        return array(
            'brand_id' => $brand,
            'branch_id' => $branch,
            'from_launch' => $fromLaunch
        );
    }

    /**
     * Fill a missing brand or branch from Factor access.module_access.
     * A brand or branch already chosen by the launch note is left unchanged.
     * Several Customer Support brands require a choice. Several branches use
     * the head office. Several branches with no head office require a choice.
     *
     * @param int $factorUserId
     * @param string $brand
     * @param string $branch
     * @return array
     */
    protected function resolveScopeFromGrants($factorUserId, $brand, $branch)
    {
        $factorUserId = (int) $factorUserId;
        $brand = OrganizationId::normalizeBrand($brand);
        $branch = OrganizationId::normalizeBranch($branch);
        if ($branch === 'all') {
            $branch = '';
        }
        if (!class_exists('\\App\\Services\\Factor\\FactorAuthorizationService')) {
            return $this->scopeFailure(
                'EXTERNAL_AUTHORIZATION_UNAVAILABLE',
                'Factor authorization is unavailable.'
            );
        }

        try {
            $auth = new \App\Services\Factor\FactorAuthorizationService();
            $moduleKey = \Config\FactorModuleAuthClient::moduleKey();

            if ($brand === '') {
                $supportBrands = array();
                $workspaceRows = (new \App\Models\CustomerSupport\SupportWorkspaceModel())->listActiveWorkspaces();
                foreach ($workspaceRows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $mode = isset($row['organization_mode']) ? (string) $row['organization_mode'] : '';
                    if ($mode !== '' && $mode !== 'canonical') {
                        continue;
                    }
                    $brandId = OrganizationId::normalizeBrand(isset($row['brand_id']) ? $row['brand_id'] : '');
                    if ($brandId === '') {
                        continue;
                    }
                    $mods = $auth->listAssignedModules($factorUserId, $brandId);
                    $modules = isset($mods['modules']) && is_array($mods['modules']) ? $mods['modules'] : array();
                    if (!empty($mods['ok']) && in_array($moduleKey, $modules, true)) {
                        $supportBrands[$brandId] = true;
                    }
                }
                if (!$supportBrands) {
                    return $this->scopeFailure(
                        'FACTOR_MODULE_MISSING',
                        'No active Customer Support module assignment was found for this Factor user.'
                    );
                }
                if (count($supportBrands) > 1) {
                    return $this->scopeFailure(
                        'BRAND_SELECTION_REQUIRED',
                        'Select a brand before opening Customer Support.'
                    );
                }
                $brand = (string) array_keys($supportBrands)[0];
            } else {
                $mods = $auth->listAssignedModules($factorUserId, $brand);
                $modules = isset($mods['modules']) && is_array($mods['modules']) ? $mods['modules'] : array();
                if (empty($mods['ok']) || !in_array($moduleKey, $modules, true)) {
                    return $this->scopeFailure(
                        'FACTOR_MODULE_MISSING',
                        'Customer Support is not assigned on Factor access.module_access for this brand.'
                    );
                }
            }

            if ($branch === '') {
                $branchList = $auth->listAuthorizedBranches($factorUserId, $brand);
                $candidates = array();
                $headOffice = '';
                $rows = isset($branchList['branches']) && is_array($branchList['branches'])
                    ? $branchList['branches']
                    : array();
                foreach ($rows as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $id = OrganizationId::normalizeBranch(isset($row['id']) ? $row['id'] : '');
                    if ($id === '' || $id === 'all') {
                        $id = OrganizationId::normalizeBranch(isset($row['branch_id']) ? $row['branch_id'] : '');
                    }
                    if ($id === '' || $id === 'all') {
                        continue;
                    }
                    $candidates[$id] = true;
                    if ($headOffice === '' && !empty($row['is_head_office'])) {
                        $headOffice = $id;
                    }
                }
                if (count($candidates) === 1) {
                    $branch = (string) array_keys($candidates)[0];
                } elseif ($headOffice !== '') {
                    $branch = $headOffice;
                } elseif (count($candidates) > 1) {
                    return $this->scopeFailure(
                        'BRANCH_SELECTION_REQUIRED',
                        'Select a concrete branch before opening Customer Support.'
                    );
                } else {
                    return $this->scopeFailure(
                        'BRANCH_REQUIRED',
                        'A concrete Factor branch is required for Customer Support.'
                    );
                }
            }

            return array(
                'ok' => true,
                'brand_id' => $brand,
                'branch_id' => $branch,
                'code' => '',
                'message' => ''
            );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support brand and branch discovery failed: ' . $e->getMessage());

            return $this->scopeFailure(
                'EXTERNAL_AUTHORIZATION_UNAVAILABLE',
                'Factor authorization is unavailable.'
            );
        }
    }

    /**
     * @param string $code
     * @param string $message
     * @return array
     */
    protected function scopeFailure($code, $message)
    {
        return array(
            'ok' => false,
            'brand_id' => '',
            'branch_id' => '',
            'code' => (string) $code,
            'message' => (string) $message
        );
    }

    /**
     * @param array $identity
     * @return bool
     */
    protected function identityUsable(array $identity)
    {
        if (!empty($identity['verified'])) {
            return true;
        }
        $data = isset($identity['data']) && is_array($identity['data']) ? $identity['data'] : array();
        if (!empty($data['usable'])) {
            return true;
        }
        $status = strtolower(trim((string) (isset($data['status']) ? $data['status'] : '')));

        return $status === 'active' && empty($data['deleted']) && empty($data['disable_login']);
    }

    /**
     * @param string $code
     * @param string $message
     * @return array
     */
    protected function deny($code, $message)
    {
        return array(
            'allowed' => false,
            'message' => (string) $message,
            'workspace' => null,
            'entry' => array(
                'allowed' => false,
                'pending_setup' => false,
                'ensure_owner' => false,
                'code' => (string) $code,
                'message' => (string) $message,
                'source' => 'customer_support_entry'
            )
        );
    }
}
