<?php

namespace App\Services\finance;

use App\Models\finance\FinanceTenantFactorMapModel;

/**
 * Central Finance entry-context resolver (Factor-first).
 *
 * Order: session identity → Factor identity service → membership service →
 * Factor authorizeModule (access.module_access + All branches; UMA overlay) →
 * subscription entitlement → local finance_users → tenant map.
 *
 * Identity and membership use the same in-process Factor services as Sales.
 * The HTTP Factor API is only a fallback when those services are absent.
 * Does not use ERP users/grants for authentication.
 * PHP 7.4.33 compatible.
 */
class FinanceEntryContextResolver
{
    const MODULE_KEY = 'finance';

    /** @var FinanceFactorHttpClient */
    protected $factor;

    /** @var FinanceOrganizationApiClientService */
    protected $orgApi;

    /** @var FinanceTenantFactorMapModel */
    protected $map;

    public function __construct(
        FinanceFactorHttpClient $factor = null,
        FinanceOrganizationApiClientService $orgApi = null,
        FinanceTenantFactorMapModel $map = null
    ) {
        $this->factor = $factor ?: new FinanceFactorHttpClient();
        $this->orgApi = $orgApi ?: new FinanceOrganizationApiClientService();
        $this->map = $map ?: new FinanceTenantFactorMapModel();
    }

    /**
     * @param int $sessionFactorUserId trusted session Factor user id
     * @param string $email
     * @param string $requestedBrand BR… or empty
     * @param string $requestedBranch BH… / All branches / empty
     * @param array $financeUser local finance_users row when known
     * @return array
     */
    public function resolve($sessionFactorUserId, $email, $requestedBrand, $requestedBranch, array $financeUser = array())
    {
        $correlationId = $this->correlationId();
        $out = array(
            'allowed' => false,
            'denial_reason' => '',
            'deny_message' => '',
            'authorization_stage' => 'init',
            'correlation_id' => $correlationId,
            'factor_user_id' => (int) $sessionFactorUserId,
            'erp_user_id' => 0,
            'factor_brand_id' => '',
            'factor_branch_id' => '',
            'company_id' => 0,
            'brand_id' => 0,
            'branch_id' => 0,
            'access_level' => '',
            'module_key' => self::MODULE_KEY,
            'control_center' => array(),
            'control_center_status' => '',
            'stages' => array(),
        );

        // Step A — authenticated Factor identity from trusted session only.
        $out['authorization_stage'] = 'session';
        $sessionFactorUserId = (int) $sessionFactorUserId;
        if ($sessionFactorUserId <= 0) {
            return $this->deny($out, 'FACTOR_SESSION_MISSING', 'Sign in is required before opening Finance.');
        }

        $out['authorization_stage'] = 'factor_identity';
        $identityResp = $this->factor->lookupIdentity($sessionFactorUserId, $email);
        $out['stages']['factor_identity'] = $this->stageSnapshot($identityResp);
        if (empty($identityResp['api_available'])) {
            return $this->deny($out, 'FACTOR_AUTHORIZATION_SERVICE_UNAVAILABLE', 'Factor identity service is unavailable.');
        }
        $identity = isset($identityResp['data']) && is_array($identityResp['data']) ? $identityResp['data'] : array();
        // Support both flat and nested user payloads from identity.php.
        $userPayload = isset($identity['user']) && is_array($identity['user']) ? $identity['user'] : $identity;
        $resolvedUserId = (int) ($userPayload['user_id'] ?? $userPayload['id'] ?? $userPayload['external_user_id'] ?? $sessionFactorUserId);
        if ($resolvedUserId <= 0) {
            $resolvedUserId = $sessionFactorUserId;
        }
        // URL must never override session identity.
        if ($resolvedUserId !== $sessionFactorUserId && !empty($userPayload['exists'])) {
            // Identity lookup by session id; keep session id authoritative.
            $resolvedUserId = $sessionFactorUserId;
        }
        $out['factor_user_id'] = $resolvedUserId;

        $exists = !empty($userPayload['exists']) || !empty($userPayload['id']) || !empty($userPayload['user_id']);
        $usable = !empty($userPayload['usable'])
            || (!empty($userPayload['is_active']) && empty($userPayload['disable_login']))
            || (strtolower((string) ($userPayload['status'] ?? '')) === 'active' && empty($userPayload['deleted']) && empty($userPayload['disable_login']));
        if (!$exists) {
            return $this->deny($out, 'FACTOR_USER_NOT_VERIFIED', 'Factor user is not registered.');
        }
        if (!$usable) {
            return $this->deny($out, 'FACTOR_USER_NOT_VERIFIED', 'Factor user is not verified or active.');
        }

        $brand = $this->normalizeBrand($requestedBrand);
        $branch = $this->normalizeBranch($requestedBranch);

        // Resolve brand/branch when App List sent All branches or omitted scope.
        if ($brand === '' || $branch === '') {
            $resolved = $this->resolveScopeFromGrants($resolvedUserId, $brand, $branch, $out);
            if (empty($resolved['ok'])) {
                return $this->deny(
                    $out,
                    (string) ($resolved['denial_reason'] ?? 'FINANCE_MODULE_GRANT_MISSING'),
                    (string) ($resolved['message'] ?? 'No authorized Finance brand/branch could be resolved.')
                );
            }
            $brand = (string) $resolved['brand_id'];
            $branch = (string) $resolved['branch_id'];
        }

        $out['factor_brand_id'] = $brand;
        $out['factor_branch_id'] = $branch;

        // Step B — brand membership.
        $out['authorization_stage'] = 'factor_membership';
        $membershipResp = $this->factor->checkMembership($resolvedUserId, $brand, $branch);
        $out['stages']['factor_membership'] = $this->stageSnapshot($membershipResp);
        if (empty($membershipResp['api_available'])) {
            return $this->deny($out, 'FACTOR_AUTHORIZATION_SERVICE_UNAVAILABLE', 'Factor membership service is unavailable.');
        }
        $membership = isset($membershipResp['data']) && is_array($membershipResp['data']) ? $membershipResp['data'] : array();
        if (empty($membership['belongs']) && empty($membership['allowed']) && empty($membership['ok'])) {
            $rel = strtolower((string) ($membership['relationship'] ?? ''));
            if ($branch !== '' && $rel !== '' && $rel !== 'none') {
                return $this->deny($out, 'FACTOR_BRANCH_ACCESS_DENIED', 'Factor branch authorization mismatch.');
            }
            return $this->deny($out, 'FACTOR_BRAND_MEMBERSHIP_MISSING', 'Factor brand membership is missing for this user.');
        }
        $memberBrand = strtoupper(trim((string) ($membership['brand_id'] ?? $brand)));
        if ($memberBrand !== '' && preg_match('/^BR[A-Z0-9]+$/', $memberBrand)) {
            $brand = $memberBrand;
            $out['factor_brand_id'] = $brand;
        }
        $memberBranch = trim((string) ($membership['branch']['id'] ?? $membership['branch_id'] ?? $branch));
        if ($this->normalizeBranch($memberBranch) !== '') {
            // Keep requested concrete branch; membership may return company-wide empty.
            if ($branch === '' && $this->normalizeBranch($memberBranch) !== '') {
                $branch = $this->normalizeBranch($memberBranch);
                $out['factor_branch_id'] = $branch;
            }
        }

        // Step C/D — Finance module grant.
        // Authoritative open-path matches Applist / Factor authorize:
        // access.module_access JSON (incl. company-wide "All branches") with
        // user_module_access used only as suspend/remove overlay.
        // The module-access.php API alone reads user_module_access rows and
        // incorrectly denies company-wide JSON grants for a concrete BH*.
        $out['authorization_stage'] = 'factor_module_grant';
        $grantDecision = $this->authorizeFinanceModule($resolvedUserId, $brand, $branch);
        $out['stages']['factor_module_grant'] = array(
            'api_available' => !empty($grantDecision['api_available']),
            'success' => !empty($grantDecision['allowed']),
            'status_code' => (int) ($grantDecision['status_code'] ?? 0),
            'message' => (string) ($grantDecision['message'] ?? ''),
            'denial_reason' => (string) ($grantDecision['reason_code'] ?? ''),
            'source' => (string) ($grantDecision['source'] ?? ''),
        );
        if (empty($grantDecision['api_available'])) {
            return $this->deny($out, 'FACTOR_AUTHORIZATION_SERVICE_UNAVAILABLE', 'Factor authorization service is unavailable.');
        }
        if (empty($grantDecision['allowed'])) {
            $raw = (string) ($grantDecision['reason_code'] ?? '');
            $code = $this->mapGrantDenial($raw, (string) ($grantDecision['message'] ?? ''));
            return $this->deny($out, $code, (string) ($grantDecision['message'] ?? 'Finance module grant is missing or inactive.'));
        }
        $grantBranch = $this->normalizeBranch($grantDecision['branch_id'] ?? '');
        if ($grantBranch !== '') {
            $branch = $grantBranch;
            $out['factor_branch_id'] = $branch;
        }
        $out['access_level'] = strtolower(trim((string) ($grantDecision['access_level'] ?? 'viewer')));
        if ($out['access_level'] === '') {
            $out['access_level'] = 'viewer';
        }

        // Factor owner for this brand becomes the Finance owner row (BR + BH from Factor, never company/branch 1).
        $out['authorization_stage'] = 'owner_sync';
        $ownerSync = (new FinanceFactorOwnerSync())->ensureOwner($brand, $branch);
        $out['stages']['owner_sync'] = array(
            'success' => !empty($ownerSync['success']),
            'factor_user_id' => (int) ($ownerSync['factor_user_id'] ?? 0),
            'brand_id' => (string) ($ownerSync['brand_id'] ?? ''),
            'branch_id' => (string) ($ownerSync['branch_id'] ?? ''),
            'message' => (string) ($ownerSync['message'] ?? ''),
        );
        if (!empty($ownerSync['branch_id']) && preg_match('/^BH[A-Z0-9]+$/i', (string) $ownerSync['branch_id'])) {
            $branch = (string) $ownerSync['branch_id'];
            $out['factor_branch_id'] = $branch;
        }
        if (empty($financeUser) && (int) ($ownerSync['factor_user_id'] ?? 0) === $resolvedUserId) {
            $financeUser = $this->loadLocalFinanceUser($resolvedUserId, $brand);
        }

        // Step E — subscription entitlement (Control Center API contract).
        $out['authorization_stage'] = 'subscription_entitlement';
        $cc = $this->orgApi->checkFinanceEntitlement($brand, $branch);
        $out['control_center'] = $cc;
        $out['stages']['subscription_entitlement'] = array(
            'checked' => !empty($cc['checked']),
            'allowed' => !empty($cc['allowed']),
            'blocked' => !empty($cc['blocked']),
        );
        if (!empty($cc['blocked'])) {
            $out['control_center_status'] = 'BLOCKED';
            // Do not invent entitlement; continue with Factor grant + local map.
        } elseif (!empty($cc['checked']) && empty($cc['allowed'])) {
            $reason = !empty($cc['subscription_inactive']) ? 'FINANCE_SUBSCRIPTION_INACTIVE' : 'FINANCE_SUBSCRIPTION_INACTIVE';
            return $this->deny($out, $reason, (string) ($cc['message'] ?? 'Finance is not enabled for this brand.'));
        }

        // Step F — local Finance employee restrictions.
        $out['authorization_stage'] = 'local_employee';
        $local = $this->applyLocalEmployeeGate($out, $financeUser, $brand, $branch);
        if (empty($local['allowed'])) {
            return $local;
        }
        $out = $local;

        // Step G — same as Sales: Factor already authorized this brand, so the
        // first open creates the local company map instead of denying entry.
        $out['authorization_stage'] = 'tenant_map';
        $mapRow = $this->map->findByFactorBrand($brand, $branch);
        if (empty($mapRow['id'])) {
            try {
                $linkedCompany = (int) ($financeUser['company_id'] ?? 0);
                if ($linkedCompany > 0) {
                    $mapRow = $this->map->seedIfEmpty($linkedCompany, 0, 0, $brand, $branch, 'Mapped from the authorized Finance employee on first open.');
                } else {
                    $mapRow = $this->map->ensureForAuthorizedFactorBrand($brand, $branch);
                }
            } catch (\Throwable $e) {
                if (function_exists('log_message')) {
                    log_message('error', 'Finance tenant map create failed: ' . $e->getMessage());
                }
                $mapRow = array();
            }
        }
        $companyId = (int) ($mapRow['company_id'] ?? 0);
        if ($companyId <= 0 && !empty($financeUser['company_id'])) {
            $companyId = (int) $financeUser['company_id'];
        }
        $out['company_id'] = $companyId;
        $out['brand_id'] = $companyId;
        $localBranchId = 0;
        if (!empty($mapRow['local_branch_id'])) {
            $localBranchId = (int) $mapRow['local_branch_id'];
        } elseif (!empty($financeUser['branch_id']) && is_numeric($financeUser['branch_id'])) {
            $localBranchId = (int) $financeUser['branch_id'];
        }
        $out['branch_id'] = $localBranchId;
        if ($companyId <= 0) {
            // Mapping missing is a soft workspace issue after Factor allowed entry —
            // surface as mapping failed so Ops can link tenant without inventing ids.
            return $this->deny(
                $out,
                'FINANCE_CONTEXT_MAPPING_FAILED',
                'Finance company mapping is missing for the authorized Factor brand/branch.'
            );
        }

        $out['authorization_stage'] = 'ready';
        $out['allowed'] = true;
        $out['denial_reason'] = '';
        $out['deny_message'] = '';
        $this->logDecision($out, true);
        return $out;
    }

    /**
     * @param int $userId
     * @param string $brand
     * @param string $branch
     * @param array $out
     * @return array
     */
    protected function resolveScopeFromGrants($userId, $brand, $branch, array &$out)
    {
        $userId = (int) $userId;
        $brand = strtoupper(trim((string) $brand));
        $branch = $this->normalizeBranch($branch);

        if (!class_exists('\\App\\Services\\Factor\\FactorAuthorizationService')) {
            return array(
                'ok' => false,
                'denial_reason' => 'FACTOR_AUTHORIZATION_SERVICE_UNAVAILABLE',
                'message' => 'Factor authorization service is unavailable.',
            );
        }

        try {
            $auth = new \App\Services\Factor\FactorAuthorizationService();

            if ($brand === '') {
                $listed = $auth->listAuthorizedBrands($userId);
                $out['stages']['authorized_brands'] = array(
                    'ok' => !empty($listed['ok']),
                    'count' => isset($listed['brands']) && is_array($listed['brands']) ? count($listed['brands']) : 0,
                );
                if (empty($listed['ok']) || empty($listed['brands']) || !is_array($listed['brands'])) {
                    return array(
                        'ok' => false,
                        'denial_reason' => 'FACTOR_BRAND_MEMBERSHIP_MISSING',
                        'message' => 'No Factor brand membership was found for this user.',
                    );
                }
                $financeBrands = array();
                foreach ($listed['brands'] as $b) {
                    $bId = strtoupper(trim((string) ($b['brand_id'] ?? '')));
                    if (!preg_match('/^BR[A-Z0-9]+$/', $bId)) {
                        continue;
                    }
                    $mods = $auth->listAssignedModules($userId, $bId);
                    $modules = isset($mods['modules']) && is_array($mods['modules']) ? $mods['modules'] : array();
                    if (!empty($mods['ok']) && in_array(self::MODULE_KEY, $modules, true)) {
                        $financeBrands[$bId] = true;
                    }
                }
                if (!$financeBrands) {
                    return array(
                        'ok' => false,
                        'denial_reason' => 'FINANCE_MODULE_GRANT_MISSING',
                        'message' => 'No active Finance module assignment was found for this Factor user.',
                    );
                }
                if (count($financeBrands) > 1) {
                    return array(
                        'ok' => false,
                        'denial_reason' => 'FINANCE_CONTEXT_MAPPING_FAILED',
                        'message' => 'Select a brand in Applications before opening Finance.',
                    );
                }
                $brand = (string) array_keys($financeBrands)[0];
            } else {
                $mods = $auth->listAssignedModules($userId, $brand);
                $out['stages']['assigned_modules'] = array(
                    'ok' => !empty($mods['ok']),
                    'modules' => isset($mods['modules']) && is_array($mods['modules']) ? $mods['modules'] : array(),
                    'branch_id' => (string) ($mods['branch_id'] ?? ''),
                );
                $modules = isset($mods['modules']) && is_array($mods['modules']) ? $mods['modules'] : array();
                if (empty($mods['ok']) || !in_array(self::MODULE_KEY, $modules, true)) {
                    return array(
                        'ok' => false,
                        'denial_reason' => 'FINANCE_MODULE_GRANT_MISSING',
                        'message' => 'Finance is not assigned on Factor access.module_access for this brand.',
                    );
                }
            }

            if ($branch === '') {
                $branchList = $auth->listAuthorizedBranches($userId, $brand);
                $out['stages']['authorized_branches'] = array(
                    'ok' => !empty($branchList['ok']),
                    'count' => isset($branchList['branches']) && is_array($branchList['branches']) ? count($branchList['branches']) : 0,
                );
                $candidates = array();
                if (!empty($branchList['branches']) && is_array($branchList['branches'])) {
                    foreach ($branchList['branches'] as $br) {
                        $id = $this->normalizeBranch($br['id'] ?? ($br['branch_id'] ?? ''));
                        if ($id !== '') {
                            $candidates[$id] = true;
                        }
                    }
                }
                if (count($candidates) === 1) {
                    $branch = (string) array_keys($candidates)[0];
                } elseif (count($candidates) > 1) {
                    // Prefer head office when Factor marks one.
                    $head = '';
                    foreach ($branchList['branches'] as $br) {
                        if (!empty($br['is_head_office'])) {
                            $head = $this->normalizeBranch($br['id'] ?? ($br['branch_id'] ?? ''));
                            if ($head !== '') {
                                break;
                            }
                        }
                    }
                    if ($head !== '') {
                        $branch = $head;
                    } else {
                        return array(
                            'ok' => false,
                            'denial_reason' => 'FINANCE_CONTEXT_MAPPING_FAILED',
                            'message' => 'Select a concrete branch in Applications before opening Finance.',
                        );
                    }
                } else {
                    return array(
                        'ok' => false,
                        'denial_reason' => 'FACTOR_BRANCH_ACCESS_DENIED',
                        'message' => 'A concrete Factor branch is required for Finance.',
                    );
                }
            }

            return array('ok' => true, 'brand_id' => $brand, 'branch_id' => $branch);
        } catch (\Throwable $e) {
            if (function_exists('log_message')) {
                log_message('error', 'Finance resolveScopeFromGrants failed: ' . $e->getMessage());
            }
            return array(
                'ok' => false,
                'denial_reason' => 'FACTOR_AUTHORIZATION_SERVICE_UNAVAILABLE',
                'message' => 'Factor authorization service is unavailable.',
            );
        }
    }

    /**
     * @param array $out
     * @param array $financeUser
     * @param string $brand
     * @param string $branch
     * @return array
     */
    protected function applyLocalEmployeeGate(array $out, array $financeUser, $brand, $branch)
    {
        if (empty($financeUser)) {
            return $this->deny($out, 'FINANCE_EMPLOYEE_NOT_PROVISIONED', 'No Finance employee is linked for this Factor user and brand.');
        }
        $linked = (int) ($financeUser['external_user_id'] ?? $financeUser['user_id'] ?? 0);
        if ($linked > 0 && $linked !== (int) $out['factor_user_id']) {
            return $this->deny($out, 'FACTOR_SESSION_MISSING', 'Finance employee Factor User ID does not match the signed-in identity.');
        }
        $fuBrand = strtoupper(trim((string) ($financeUser['factor_brand_id'] ?? $financeUser['brand_id'] ?? '')));
        if ($fuBrand !== '' && preg_match('/^BR[A-Z0-9]+$/', $fuBrand) && $fuBrand !== $brand) {
            return $this->deny($out, 'FACTOR_BRAND_MEMBERSHIP_MISSING', 'Finance employee Factor brand does not match selected brand.');
        }
        $fuBranch = $this->normalizeBranch($financeUser['factor_branch_id'] ?? '');
        if ($fuBranch === '') {
            $rawBranch = trim((string) ($financeUser['branch_id'] ?? ''));
            if (!ctype_digit($rawBranch)) {
                $fuBranch = $this->normalizeBranch($rawBranch);
            }
        }
        if ($fuBranch !== '' && $branch !== '' && strcasecmp($fuBranch, $branch) !== 0) {
            $sessionUserId = (int) ($out['factor_user_id'] ?? 0);
            $isOwner = false;
            if ($sessionUserId > 0 && preg_match('/^BR[A-Z0-9]+$/', $brand)) {
                try {
                    $isOwner = (new \App\Services\Factor\FactorOwnershipService())->isCurrentOwner($sessionUserId, $brand);
                } catch (\Throwable $e) {
                    $isOwner = false;
                }
            }
            if (!$isOwner) {
                return $this->deny($out, 'FACTOR_BRANCH_ACCESS_DENIED', 'Finance employee Factor branch does not match selected branch.');
            }
        }
        $modStatus = strtolower(trim((string) ($financeUser['module_access_status'] ?? 'active')));
        if (in_array($modStatus, array('inactive', 'suspended', 'disabled', 'revoked', 'blocked'), true)) {
            return $this->deny($out, 'FINANCE_EMPLOYEE_LOGIN_DISABLED', 'Finance local module access is inactive for this employee.');
        }
        if ((int) ($financeUser['can_login'] ?? 1) !== 1) {
            return $this->deny($out, 'FINANCE_EMPLOYEE_LOGIN_DISABLED', 'Finance employee login is disabled.');
        }
        if (strtolower((string) ($financeUser['status'] ?? 'active')) !== 'active') {
            return $this->deny($out, 'FINANCE_EMPLOYEE_LOGIN_DISABLED', 'Finance employee is inactive.');
        }
        $out['allowed'] = true;
        return $out;
    }

    protected function normalizeBrand($value)
    {
        $value = strtoupper(trim((string) $value));
        if ($value === '' || preg_match('/^[0-9]+$/', $value)) {
            return '';
        }
        return preg_match('/^BR[A-Z0-9]+$/', $value) ? $value : '';
    }

    protected function normalizeBranch($value)
    {
        $value = trim((string) $value);
        if ($value === ''
            || strcasecmp($value, 'All branches') === 0
            || strcasecmp($value, 'all') === 0
            || strcasecmp($value, 'all_branches') === 0
            || preg_match('/^[0-9]+$/', $value)
        ) {
            return '';
        }
        return preg_match('/^BH[A-Z0-9]+$/i', $value) ? $value : '';
    }

    /**
     * Same Factor identity service Sales uses. HTTP is only the fallback.
     *
     * @param int $userId
     * @param string $email
     * @return array
     */
    protected function lookupIdentity($userId, $email)
    {
        if (class_exists('\\App\\Services\\Factor\\FactorIdentityVerificationService')) {
            try {
                $data = (new \App\Services\Factor\FactorIdentityVerificationService())->lookup((int) $userId, (string) $email);
                return array(
                    'success' => !empty($data['exists']),
                    'api_available' => true,
                    'status_code' => 200,
                    'message' => !empty($data['exists']) ? 'eFactor identity loaded.' : 'No eFactor account found.',
                    'data' => is_array($data) ? $data : array(),
                    'source' => 'factor_identity_service',
                );
            } catch (\Throwable $e) {
                if (function_exists('log_message')) {
                    log_message('error', 'Finance Factor identity service failed: ' . $e->getMessage());
                }
            }
        }
        return $this->factor->lookupIdentity($userId, $email);
    }

    /**
     * Same Factor membership service used by the membership API.
     *
     * @param int $userId
     * @param string $brand
     * @param string $branch
     * @return array
     */
    protected function checkMembership($userId, $brand, $branch)
    {
        if (class_exists('\\App\\Services\\Factor\\FactorMembershipVerificationService')) {
            try {
                $data = (new \App\Services\Factor\FactorMembershipVerificationService())->check((int) $userId, (string) $brand, (string) $branch);
                return array(
                    'success' => !empty($data['belongs']),
                    'api_available' => true,
                    'status_code' => 200,
                    'message' => !empty($data['belongs']) ? 'Membership confirmed.' : 'Membership not confirmed.',
                    'data' => is_array($data) ? $data : array(),
                    'source' => 'factor_membership_service',
                );
            } catch (\Throwable $e) {
                if (function_exists('log_message')) {
                    log_message('error', 'Finance Factor membership service failed: ' . $e->getMessage());
                }
            }
        }
        return $this->factor->checkMembership($userId, $brand, $branch);
    }

    /**
     * Prefer Factor authorizeModule (JSON + All branches). Fall back to
     * module-access HTTP check. Never invent a grant.
     *
     * @param int $userId
     * @param string $brand
     * @param string $branch
     * @return array
     */
    protected function authorizeFinanceModule($userId, $brand, $branch)
    {
        $userId = (int) $userId;
        $brand = strtoupper(trim((string) $brand));
        $branch = trim((string) $branch);
        // Same-app Factor authorization service (same logic as POST /api/v1/factor/authorize).
        // Avoids nested HTTP session lock while matching Applist/Factor open path.
        if (class_exists('\\App\\Services\\Factor\\FactorModuleAccessService')) {
            try {
                $door = new \App\Services\Factor\FactorModuleAccessService();
                $grant = $door->allow($userId, $brand, $branch, self::MODULE_KEY);
                $allowed = !empty($grant['allowed']);
                return array(
                    'api_available' => true,
                    'allowed' => $allowed,
                    'status_code' => $allowed ? 200 : 403,
                    'message' => $allowed
                        ? 'Finance module assignment covers this brand and branch.'
                        : 'Finance is not granted for this brand and branch.',
                    'reason_code' => $allowed ? '' : 'MODULE_GRANT_MISSING',
                    'access_level' => (string) ($grant['access_level'] ?? ''),
                    'branch_id' => $branch,
                    'brand_id' => $brand,
                    'source' => 'user_module_access',
                );
            } catch (\Throwable $e) {
                if (function_exists('log_message')) {
                    log_message('error', 'Finance module assignment check failed: ' . $e->getMessage());
                }
            }
        }

        // Fallback: module-access API (user_module_access). Company-wide JSON-only
        // grants may still fail here; that is why authorizeModule is preferred.
        $grantResp = $this->factor->checkModuleAccess($userId, $brand, self::MODULE_KEY, $branch);
        if (empty($grantResp['api_available'])) {
            return array(
                'api_available' => false,
                'allowed' => false,
                'status_code' => (int) ($grantResp['status_code'] ?? 0),
                'message' => (string) ($grantResp['message'] ?? 'Factor module-access unavailable.'),
                'reason_code' => 'FACTOR_UNAVAILABLE',
                'source' => 'factor_module_access_api',
            );
        }
        $grant = isset($grantResp['data']) && is_array($grantResp['data']) ? $grantResp['data'] : array();
        $access = isset($grant['access']) && is_array($grant['access']) ? $grant['access'] : array();
        return array(
            'api_available' => true,
            'allowed' => !empty($grant['allowed']),
            'status_code' => !empty($grant['allowed']) ? 200 : 403,
            'message' => (string) ($grant['message'] ?? $grantResp['message'] ?? ''),
            'reason_code' => (string) ($grant['denial_reason'] ?? $grantResp['denial_reason'] ?? ''),
            'access_level' => (string) ($access['access_level'] ?? $grant['access_level'] ?? ''),
            'branch_id' => (string) ($grant['branch_id'] ?? $branch),
            'brand_id' => (string) ($grant['brand_id'] ?? $brand),
            'source' => 'factor_module_access_api',
        );
    }

    protected function mapGrantDenial($raw, $message)
    {
        $raw = strtolower(trim((string) $raw));
        $message = strtolower((string) $message);
        if (strpos($raw, 'account_invalid') !== false || strpos($raw, 'not_verified') !== false || strpos($message, 'not verified') !== false || strpos($message, 'cannot sign in') !== false) {
            return 'FACTOR_USER_NOT_VERIFIED';
        }
        if (strpos($raw, 'inactive') !== false || strpos($raw, 'suspended') !== false || strpos($message, 'inactive') !== false) {
            return 'FINANCE_MODULE_GRANT_SUSPENDED';
        }
        if (strpos($raw, 'branch') !== false || strpos($raw, 'branch_access') !== false) {
            return 'FACTOR_BRANCH_ACCESS_DENIED';
        }
        if (strpos($raw, 'membership') !== false || strpos($raw, 'brand') !== false) {
            return 'FACTOR_BRAND_MEMBERSHIP_MISSING';
        }
        if (strpos($raw, 'entitlement') !== false || strpos($raw, 'subscription') !== false) {
            return 'FINANCE_SUBSCRIPTION_INACTIVE';
        }
        if (strpos($raw, 'module') !== false || strpos($raw, 'grant') !== false) {
            return 'FINANCE_MODULE_GRANT_MISSING';
        }
        return 'FINANCE_MODULE_GRANT_MISSING';
    }

    protected function stageSnapshot(array $resp)
    {
        return array(
            'api_available' => !empty($resp['api_available']),
            'success' => !empty($resp['success']),
            'status_code' => (int) ($resp['status_code'] ?? 0),
            'message' => (string) ($resp['message'] ?? ''),
            'denial_reason' => (string) ($resp['denial_reason'] ?? ''),
        );
    }

    /**
     * @param int $factorUserId
     * @param string $brandId
     * @return array
     */
    protected function loadLocalFinanceUser($factorUserId, $brandId)
    {
        $factorUserId = (int) $factorUserId;
        $brandId = strtoupper(trim((string) $brandId));
        if ($factorUserId <= 0) {
            return array();
        }
        try {
            $db = \Config\Finance_Database::ci();
            if (!$db->tableExists('finance_users')) {
                return array();
            }
            $builder = $db->table('finance_users');
            if ($db->fieldExists('user_id', 'finance_users')) {
                $builder->where('user_id', $factorUserId);
            } elseif ($db->fieldExists('external_user_id', 'finance_users')) {
                $builder->where('external_user_id', $factorUserId);
            } else {
                return array();
            }
            if ($brandId !== '' && $db->fieldExists('brand_id', 'finance_users')) {
                $builder->where('brand_id', $brandId);
            }
            $row = $builder->get(1)->getRowArray();
            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function correlationId()
    {
        try {
            return bin2hex(random_bytes(8));
        } catch (\Throwable $e) {
            return substr(sha1(uniqid((string) mt_rand(), true)), 0, 16);
        }
    }

    protected function deny(array $out, $code, $message)
    {
        $out['allowed'] = false;
        $out['denial_reason'] = (string) $code;
        $out['deny_message'] = (string) $message;
        $this->logDecision($out, false);
        return $out;
    }

    protected function logDecision(array $out, $allowed)
    {
        $line = sprintf(
            'FinanceEntryContextResolver corr=%s allowed=%s stage=%s user=%d brand=%s branch=%s reason=%s',
            (string) ($out['correlation_id'] ?? ''),
            $allowed ? '1' : '0',
            (string) ($out['authorization_stage'] ?? ''),
            (int) ($out['factor_user_id'] ?? 0),
            (string) ($out['factor_brand_id'] ?? ''),
            (string) ($out['factor_branch_id'] ?? ''),
            (string) ($out['denial_reason'] ?? '')
        );
        if (function_exists('log_message')) {
            log_message($allowed ? 'info' : 'error', $line);
        }
    }
}
