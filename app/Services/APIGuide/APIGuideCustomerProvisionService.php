<?php

namespace App\Services\APIGuide;

use App\Models\APIGuide\APIGuideUserModel;

/**
 * Admin provisioning of API Guide Customers from existing E-Factor users.
 *
 * Writes only api_guide_db.ag_users. Never modifies ERP, Factor DB module
 * grants, passwords, or other module databases.
 *
 * Identity lookup uses Factor HTTP / identity APIs.
 * Brand and branch options for Add Customer are read from Factor
 * (factor_db2.access / brands / branches) for the selected E-Factor user.
 * They do not use ERP CanonicalBrandId. FactorAuthorizationService is
 * not used or edited. Admin session brand is only a preferred default.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideCustomerProvisionService
{
    /** @var APIGuideUserModel */
    protected $users;

    /** @var APIGuideFactorIdentityService */
    protected $identity;

    /** @var array */
    protected $loadedLinks = array();

    public function __construct()
    {
        $this->users = new APIGuideUserModel();
        $this->identity = new APIGuideFactorIdentityService();
    }

    /**
     * Look up an E-Factor user and return safe create-form payload.
     *
     * @param string $lookup User id or exact email
     * @param array  $adminContext Authenticated Admin API Guide context
     * @return array
     */
    public function findEfactorUser($lookup, array $adminContext)
    {
        $preferredBrandId = strtoupper(trim((string) ($adminContext['brand_id'] ?? '')));

        $factorUser = $this->resolveEfactorUser($lookup);

        if (empty($factorUser)) {
            return $this->fail('not_found', 'User not found.');
        }

        $status = strtolower(trim((string) ($factorUser['status'] ?? ($factorUser['account_status'] ?? ''))));
        if ($status !== '' && $status !== 'active') {
            return $this->fail('inactive', 'User is inactive.');
        }

        $customerFactorId = (int) ($factorUser['id'] ?? ($factorUser['main_user_id'] ?? 0));
        if ($customerFactorId <= 0) {
            return $this->fail('not_found', 'User not found.');
        }

        $brandOptions = $this->authorizedBrandOptions($customerFactorId);
        if (empty($brandOptions)) {
            return $this->fail(
                'unsafe',
                'This user has no active Factor company membership.'
            );
        }

        $selectedBrand = $this->pickBrandOption($brandOptions, $preferredBrandId);
        $selectedBrandId = strtoupper(trim((string) ($selectedBrand['id'] ?? '')));
        $branchOptions = $this->branchOptionsForActor($customerFactorId, $selectedBrandId);

        $existing = $this->users->findByEfactorUserId($customerFactorId);
        $existingStatus = strtolower(trim((string) ($existing['status'] ?? '')));
        $existingRole = strtolower(trim((string) ($existing['role'] ?? '')));

        return array(
            'ok' => true,
            'user' => $this->safeUserPayload($factorUser),
            'brands' => $brandOptions,
            'brand' => $selectedBrand,
            'branches' => $branchOptions,
            'role' => 'Customer',
            'status' => 'Active',
            'existing' => !empty($existing) ? array(
                'api_guide_user_id' => (int) ($existing['id'] ?? 0),
                'role' => $existingRole,
                'status' => $existingStatus,
                'can_reactivate' => (
                    $existingRole === 'customer' &&
                    $existingStatus === 'inactive'
                ),
            ) : null,
        );
    }

    /**
     * Branches for one of the customer's Factor brands (Add Customer brand change).
     *
     * @param int    $efactorUserId
     * @param string $brandId
     * @return array
     */
    public function branchesForCustomerBrand($efactorUserId, $brandId)
    {
        $efactorUserId = (int) $efactorUserId;
        $brandId = strtoupper(trim((string) $brandId));
        if ($efactorUserId <= 0 || $brandId === '') {
            return $this->fail('unsafe', 'Unable to add Customer safely.');
        }

        $factorUser = $this->resolveEfactorUser((string) $efactorUserId);
        if (empty($factorUser)) {
            return $this->fail('not_found', 'User not found.');
        }

        $status = strtolower(trim((string) ($factorUser['status'] ?? ($factorUser['account_status'] ?? ''))));
        if ($status !== '' && $status !== 'active') {
            return $this->fail('inactive', 'User is inactive.');
        }

        if (!$this->customerHasBrand($efactorUserId, $brandId)) {
            return $this->fail('denied', 'Selected brand is not available for this user.');
        }

        return array(
            'ok' => true,
            'brand' => array(
                'id' => $brandId,
                'name' => $this->brandNameFromOptions(
                    $this->authorizedBrandOptions($efactorUserId),
                    $brandId
                ),
            ),
            'branches' => $this->branchOptionsForActor($efactorUserId, $brandId),
        );
    }

    /**
     * Soft-deactivate an API Guide Customer. Never deletes Factor/ERP rows.
     *
     * @param int $apiGuideUserId
     * @return array
     */
    public function deactivateCustomer($apiGuideUserId)
    {
        $apiGuideUserId = (int) $apiGuideUserId;
        if ($apiGuideUserId <= 0) {
            return $this->fail('unsafe', 'Unable to add Customer safely.');
        }

        $lookupBlock = $this->relationshipLookupRefusal();
        if (!empty($lookupBlock)) {
            return $lookupBlock;
        }

        $row = $this->users->findById($apiGuideUserId);
        if (empty($row) || strtolower((string) ($row['role'] ?? '')) !== 'customer') {
            return $this->fail('not_found', 'Customer not found.');
        }

        $linked = $this->linkedEmployeeRefusal($row);
        if (!empty($linked)) {
            return $linked;
        }

        $updated = $this->users->deactivateCustomer($apiGuideUserId);
        if (empty($updated)) {
            return $this->fail('unsafe', 'Unable to add Customer safely.');
        }

        return array(
            'ok' => true,
            'message' => 'Customer deactivated.',
            'api_guide_user_id' => (int) ($updated['id'] ?? $apiGuideUserId),
            'efactor_user_id' => (int) ($updated['efactor_user_id'] ?? 0),
            'brand_id' => (string) ($updated['brand_id'] ?? ''),
            'branch_id' => trim((string) ($updated['branch_id'] ?? '')),
        );
    }

    /**
     * Create a local Customer row for an existing Factor user.
     *
     * @param int    $efactorUserId
     * @param string $brandId Factor brand selected in Add Customer
     * @param string $branchKey
     * @param array  $adminContext
     * @return array
     */
    public function createCustomer($efactorUserId, $brandId, $branchKey, array $adminContext)
    {
        $efactorUserId = (int) $efactorUserId;
        $branchKey = trim((string) $branchKey);
        $brandId = strtoupper(trim((string) $brandId));
        if ($brandId === '') {
            $brandId = strtoupper(trim((string) ($adminContext['brand_id'] ?? '')));
        }

        if ($efactorUserId <= 0 || $brandId === '' || $branchKey === '') {
            return $this->fail(
                'unsafe',
                'Unable to add Customer safely.'
            );
        }

        $lookupBlock = $this->relationshipLookupRefusal();
        if (!empty($lookupBlock)) {
            return $lookupBlock;
        }

        $factorUser = $this->resolveEfactorUser((string) $efactorUserId);

        if (empty($factorUser)) {
            return $this->fail('not_found', 'User not found.');
        }

        $status = strtolower(trim((string) ($factorUser['status'] ?? ($factorUser['account_status'] ?? ''))));
        if ($status !== '' && $status !== 'active') {
            return $this->fail('inactive', 'User is inactive.');
        }

        if (!$this->customerHasBrand($efactorUserId, $brandId)) {
            return $this->fail('denied', 'Selected brand is not available for this user.');
        }

        $branch = $this->resolveActiveBranch($efactorUserId, $brandId, $branchKey);

        if (empty($branch)) {
            return $this->fail('invalid_branch', 'Invalid branch.');
        }

        $storageBranchId = trim((string) ($branch['id'] ?? ''));
        $branchCode = trim((string) ($branch['branch_code'] ?? ''));

        if ($storageBranchId === '') {
            return $this->fail('invalid_branch', 'Invalid branch.');
        }

        $existingByEfactor = $this->users->findByEfactorUserId($efactorUserId);

        if (!empty($existingByEfactor)) {
            return $this->existingIdentityResult($existingByEfactor, $branchCode);
        }

        $email = $this->resolveEmail($factorUser);

        if ($email !== '') {
            $existingByEmail = $this->users->findByEmail($email);

            if (!empty($existingByEmail)) {
                return $this->existingIdentityResult($existingByEmail, $branchCode);
            }
        }

        $profile = array(
            'efactor_user_id' => $efactorUserId,
            'brand_id' => $brandId,
            'branch_id' => $storageBranchId,
            'first_name' => $factorUser['first_name'] ?? null,
            'last_name' => $factorUser['last_name'] ?? null,
            'display_name' => $this->resolveName($factorUser),
            'email' => $email !== '' ? $email : null,
            'mobile' => null,
            'profile_photo_path' => null,
        );

        $db = \Config\APIGuide_Database::ci();
        $db->transStart();

        try {
            $created = $this->users->createCustomer($profile);

            if (empty($created) || (int) ($created['id'] ?? 0) <= 0) {
                $db->transRollback();

                return $this->fail(
                    'unsafe',
                    'Unable to add Customer safely.'
                );
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->fail(
                    'unsafe',
                    'Unable to add Customer safely.'
                );
            }

            return array(
                'ok' => true,
                'message' => 'Customer added successfully.',
                'api_guide_user_id' => (int) ($created['id'] ?? 0),
                'efactor_user_id' => $efactorUserId,
                'brand_id' => $brandId,
                'branch_id' => $storageBranchId,
                'branch_code' => $branchCode,
            );
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'API Guide customer create failed.');

            return $this->fail(
                'unsafe',
                'Unable to add Customer safely.'
            );
        }
    }

    /**
     * @param int    $apiGuideUserId
     * @param string $brandId
     * @param string $branchKey
     * @param array  $adminContext
     * @return array
     */
    public function reactivateCustomer($apiGuideUserId, $brandId, $branchKey, array $adminContext)
    {
        $apiGuideUserId = (int) $apiGuideUserId;
        $branchKey = trim((string) $branchKey);
        $brandId = strtoupper(trim((string) $brandId));
        if ($brandId === '') {
            $brandId = strtoupper(trim((string) ($adminContext['brand_id'] ?? '')));
        }

        if ($apiGuideUserId <= 0) {
            return $this->fail(
                'unsafe',
                'Unable to reactivate Customer safely.'
            );
        }

        $lookupBlock = $this->relationshipLookupRefusal();
        if (!empty($lookupBlock)) {
            return $lookupBlock;
        }

        $row = $this->users->findById($apiGuideUserId);

        if (empty($row)) {
            return $this->fail('not_found', 'Customer not found.');
        }

        if (strtolower((string) ($row['role'] ?? '')) !== 'customer') {
            return $this->fail(
                'denied',
                'Unable to reactivate Customer safely.'
            );
        }

        $linked = $this->linkedEmployeeRefusal($row);
        if (!empty($linked)) {
            return $linked;
        }

        if ((int) ($row['efactor_user_id'] ?? 0) === 177) {
            return $this->fail(
                'denied',
                'Unable to reactivate Customer safely.'
            );
        }

        $customerFactorId = (int) ($row['efactor_user_id'] ?? 0);
        if ($brandId !== '' && $customerFactorId > 0 && !$this->customerHasBrand($customerFactorId, $brandId)) {
            return $this->fail('denied', 'Selected brand is not available for this user.');
        }

        $profile = array();

        if ($brandId !== '') {
            $profile['brand_id'] = $brandId;
        }

        if ($branchKey !== '' && $brandId !== '') {
            $branchActor = $customerFactorId > 0 ? $customerFactorId : (int) ($adminContext['main_user_id'] ?? 0);
            $branch = $this->resolveActiveBranch($branchActor, $brandId, $branchKey);

            if (empty($branch)) {
                return $this->fail('invalid_branch', 'Invalid branch.');
            }

            $storageBranchId = trim((string) ($branch['id'] ?? ''));

            if ($storageBranchId === '') {
                return $this->fail('invalid_branch', 'Invalid branch.');
            }

            $profile['branch_id'] = $storageBranchId;
        }

        $updated = $this->users->reactivateCustomer($apiGuideUserId, $profile);

        if (empty($updated)) {
            return $this->fail(
                'unsafe',
                'Unable to reactivate Customer safely.'
            );
        }

        return array(
            'ok' => true,
            'message' => 'Customer reactivated.',
            'api_guide_user_id' => (int) ($updated['id'] ?? 0),
            'efactor_user_id' => (int) ($updated['efactor_user_id'] ?? 0),
            'brand_id' => (string) ($updated['brand_id'] ?? ''),
            'branch_id' => trim((string) ($updated['branch_id'] ?? '')),
        );
    }

    /**
     * @param array  $existing
     * @param string $branchCode
     * @return array
     */
    protected function existingIdentityResult(array $existing, $branchCode)
    {
        $linked = $this->linkedEmployeeRefusal($existing);
        if (!empty($linked)) {
            return $linked;
        }

        $role = strtolower(trim((string) ($existing['role'] ?? '')));
        $status = strtolower(trim((string) ($existing['status'] ?? '')));

        if ($role === 'customer' && $status === 'inactive') {
            return array(
                'ok' => false,
                'code' => 'inactive_exists',
                'message' => 'This Customer already exists but is inactive.',
                'can_reactivate' => true,
                'api_guide_user_id' => (int) ($existing['id'] ?? 0),
                'efactor_user_id' => (int) ($existing['efactor_user_id'] ?? 0),
                'brand_id' => (string) ($existing['brand_id'] ?? ''),
                'branch_id' => trim((string) ($existing['branch_id'] ?? '')),
                'branch_code' => (string) $branchCode,
            );
        }

        return $this->fail('exists', 'Customer already exists.');
    }

    /**
     * @param array $row
     * @return array
     */
    protected function linkedEmployeeRefusal(array $row)
    {
        $childId = (int) ($row['id'] ?? 0);
        if ($childId <= 0) {
            return array();
        }

        try {
            $team = new \App\Models\APIGuide\APIGuideCustomerTeamModel();
            if ($team->tablesReady() && !empty($team->findByChildUserId($childId))) {
                return $this->fail(
                    'linked_employee',
                    'This account is a linked employee and cannot be managed as an independent Customer.'
                );
            }
        } catch (\Throwable $e) {
            return $this->fail(
                'relationship_unavailable',
                'Employee relationships could not be loaded. Role and account changes are disabled until this check succeeds.'
            );
        }

        return array();
    }

    /**
     * @return array
     */
    protected function relationshipLookupRefusal()
    {
        try {
            $team = new \App\Models\APIGuide\APIGuideCustomerTeamModel();
            if (!$team->tablesReady()) {
                $this->loadedLinks = array();

                return array();
            }
            // Table readiness probe only — per-row checks use findByChildUserId.
            $this->loadedLinks = array();
        } catch (\Throwable $e) {
            $this->loadedLinks = array();

            return $this->fail(
                'relationship_unavailable',
                'Employee relationships could not be loaded. Role and account changes are disabled until this check succeeds.'
            );
        }

        return array();
    }

    /**
     * @param string $lookup
     * @return array
     */
    protected function resolveEfactorUser($lookup)
    {
        $lookup = trim((string) $lookup);

        if ($lookup === '') {
            return array();
        }

        $factorId = 0;
        $email = '';
        if (ctype_digit($lookup)) {
            $factorId = (int) $lookup;
        } elseif (strpos($lookup, '@') !== false) {
            $email = strtolower($lookup);
        } else {
            return array();
        }

        $verify = $this->identity->verify($factorId, $email, '', '');
        if (empty($verify['found']) || empty($verify['user'])) {
            // Fallback: Factor HTTP identity by id.
            if ($factorId > 0) {
                $lookupHttp = (new APIGuideFactorAuthorizationClient())->identityLookup($factorId);
                $data = is_array($lookupHttp['data'] ?? null) ? $lookupHttp['data'] : array();
                if (!empty($data['exists']) || !empty($data['usable']) || !empty($data['is_active'])) {
                    return array(
                        'id' => (int) ($data['main_user_id'] ?? $data['id'] ?? $factorId),
                        'main_user_id' => (int) ($data['main_user_id'] ?? $data['id'] ?? $factorId),
                        'first_name' => (string) ($data['first_name'] ?? ''),
                        'last_name' => (string) ($data['last_name'] ?? ''),
                        'display_name' => (string) ($data['display_name'] ?? ($data['name'] ?? '')),
                        'email' => (string) ($data['email'] ?? ''),
                        'status' => (string) ($data['account_status'] ?? ($data['status'] ?? 'active')),
                        'account_status' => (string) ($data['account_status'] ?? ($data['status'] ?? 'active')),
                    );
                }
            }

            return array();
        }

        $user = is_array($verify['user']) ? $verify['user'] : array();
        $id = (int) ($user['main_user_id'] ?? ($user['id'] ?? $factorId));

        return array(
            'id' => $id,
            'main_user_id' => $id,
            'first_name' => (string) ($user['first_name'] ?? ''),
            'last_name' => (string) ($user['last_name'] ?? ''),
            'display_name' => (string) ($user['display_name'] ?? ($user['full_name'] ?? ($user['name'] ?? ''))),
            'email' => (string) ($user['email'] ?? $email),
            'status' => (string) ($user['account_status'] ?? ($user['status'] ?? 'active')),
            'account_status' => (string) ($user['account_status'] ?? ($user['status'] ?? 'active')),
        );
    }

    /**
     * Factor company memberships for the customer Factor user.
     * Reads factor_db2.access + brands only (no ERP CanonicalBrandId filter).
     *
     * @param int $factorUserId
     * @return array<int,array{id:string,name:string}>
     */
    protected function authorizedBrandOptions($factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return array();
        }

        try {
            $rows = $this->factorFetchAll(
                "SELECT DISTINCT a.brand_id, b.name AS brand_name
                 FROM access a
                 INNER JOIN brands b
                   ON b.brand_id = a.brand_id AND b.status = 'active'
                 WHERE a.user_id = ? AND a.access_status = 'active'
                   AND (a.branch_id = 'All branches' OR EXISTS (
                       SELECT 1 FROM branches br
                       WHERE br.id = a.branch_id AND br.brand_id = a.brand_id
                         AND br.status = 'active'
                   ))
                 ORDER BY b.name ASC, a.brand_id ASC",
                array($factorUserId)
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide Factor brand membership read failed: ' . $e->getMessage()
            );
            return array();
        }

        $out = array();
        $seen = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = strtoupper(trim((string) ($row['brand_id'] ?? '')));
            if ($id === '' || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $name = trim((string) ($row['brand_name'] ?? ''));
            $out[] = array(
                'id' => $id,
                'name' => $name !== '' ? $name : $id,
            );
        }

        return $out;
    }

    /**
     * @param array  $brandOptions
     * @param string $preferredBrandId
     * @return array{id:string,name:string}
     */
    protected function pickBrandOption(array $brandOptions, $preferredBrandId)
    {
        $preferredBrandId = strtoupper(trim((string) $preferredBrandId));
        if ($preferredBrandId !== '') {
            foreach ($brandOptions as $option) {
                if (!is_array($option)) {
                    continue;
                }
                if (strtoupper(trim((string) ($option['id'] ?? ''))) === $preferredBrandId) {
                    return array(
                        'id' => strtoupper(trim((string) ($option['id'] ?? ''))),
                        'name' => (string) ($option['name'] ?? $option['id']),
                    );
                }
            }
        }

        $first = isset($brandOptions[0]) && is_array($brandOptions[0])
            ? $brandOptions[0]
            : array();

        return array(
            'id' => strtoupper(trim((string) ($first['id'] ?? ''))),
            'name' => (string) ($first['name'] ?? 'Brand'),
        );
    }

    /**
     * @param array  $brandOptions
     * @param string $brandId
     * @return string
     */
    protected function brandNameFromOptions(array $brandOptions, $brandId)
    {
        $brandId = strtoupper(trim((string) $brandId));
        foreach ($brandOptions as $option) {
            if (!is_array($option)) {
                continue;
            }
            if (strtoupper(trim((string) ($option['id'] ?? ''))) === $brandId) {
                $name = trim((string) ($option['name'] ?? ''));

                return $name !== '' ? $name : $brandId;
            }
        }

        return $brandId;
    }

    /**
     * @param int    $factorUserId
     * @param string $brandId
     * @return bool
     */
    protected function customerHasBrand($factorUserId, $brandId)
    {
        $brandId = strtoupper(trim((string) $brandId));
        if ($brandId === '') {
            return false;
        }
        foreach ($this->authorizedBrandOptions((int) $factorUserId) as $option) {
            if (!is_array($option)) {
                continue;
            }
            if (strtoupper(trim((string) ($option['id'] ?? ''))) === $brandId) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param int    $actorFactorId
     * @param string $brandId
     * @return array<int,array{id:string,name:string,code:string}>
     */
    protected function branchOptionsForActor($actorFactorId, $brandId)
    {
        $branchOptions = array();
        foreach ($this->activeBranchesForBrand($actorFactorId, $brandId) as $branch) {
            $code = trim((string) ($branch['branch_code'] ?? ''));
            $numericId = trim((string) ($branch['id'] ?? ''));
            $key = $code !== '' ? $code : $numericId;

            $branchOptions[] = array(
                'id' => $key,
                'name' => (string) ($branch['branch_name'] ?? ''),
                'code' => $code,
            );
        }

        return $branchOptions;
    }

    /**
     * Active Factor branches for a member of a brand (Factor tables only).
     *
     * @param int    $actorFactorId
     * @param string $brandId
     * @return array
     */
    protected function activeBranchesForBrand($actorFactorId, $brandId)
    {
        $actorFactorId = (int) $actorFactorId;
        $brandId = strtoupper(trim((string) $brandId));
        if ($actorFactorId <= 0 || $brandId === '') {
            return array();
        }

        try {
            $memberships = $this->factorFetchAll(
                'SELECT branch_id, access_status
                 FROM access
                 WHERE user_id = ? AND brand_id = ?
                 ORDER BY id ASC',
                array($actorFactorId, $brandId)
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide Factor membership read failed: ' . $e->getMessage()
            );
            return array();
        }

        $companyWide = false;
        $allowedIds = array();
        foreach ($memberships as $membership) {
            if (!is_array($membership)) {
                continue;
            }
            if (strtolower(trim((string) ($membership['access_status'] ?? ''))) !== 'active') {
                continue;
            }
            $scope = trim((string) ($membership['branch_id'] ?? ''));
            if (strcasecmp($scope, 'All branches') === 0) {
                $companyWide = true;
                continue;
            }
            if ($scope !== '') {
                $allowedIds[$scope] = true;
            }
        }

        if (!$companyWide && !$allowedIds) {
            return array();
        }

        try {
            $rows = $this->factorFetchAll(
                "SELECT id, brand_id, branch_code, branch_name, status, is_head_office
                 FROM branches
                 WHERE brand_id = ? AND status = 'active'
                 ORDER BY is_head_office DESC, branch_name ASC",
                array($brandId)
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide Factor branch read failed: ' . $e->getMessage()
            );
            return array();
        }

        $out = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = trim((string) ($row['id'] ?? ''));
            if ($id === '') {
                continue;
            }
            if (!$companyWide && empty($allowedIds[$id])) {
                continue;
            }
            $out[] = array(
                'id' => $id,
                'brand_id' => (string) ($row['brand_id'] ?? $brandId),
                'branch_code' => (string) ($row['branch_code'] ?? ''),
                'branch_name' => (string) ($row['branch_name'] ?? ''),
                'status' => (string) ($row['status'] ?? 'active'),
            );
        }

        return $out;
    }

    /**
     * @param int    $actorFactorId
     * @param string $brandId
     * @param string $branchKey
     * @return array
     */
    protected function resolveActiveBranch($actorFactorId, $brandId, $branchKey)
    {
        $branchKey = trim((string) $branchKey);
        foreach ($this->activeBranchesForBrand($actorFactorId, $brandId) as $branch) {
            $id = trim((string) ($branch['id'] ?? ''));
            $code = trim((string) ($branch['branch_code'] ?? ''));
            if ($branchKey !== '' && ($branchKey === $id || strcasecmp($branchKey, $code) === 0)) {
                return $branch;
            }
        }

        // Accept an active Factor branch on this brand (company-wide membership).
        $brandId = strtoupper(trim((string) $brandId));
        if ($branchKey === '' || $brandId === '') {
            return array();
        }

        try {
            $rows = $this->factorFetchAll(
                "SELECT id, brand_id, branch_code, branch_name, status
                 FROM branches
                 WHERE brand_id = ? AND status = 'active'
                   AND (id = ? OR branch_code = ?)
                 LIMIT 1",
                array($brandId, $branchKey, $branchKey)
            );
        } catch (\Throwable $e) {
            return array();
        }

        $row = isset($rows[0]) && is_array($rows[0]) ? $rows[0] : null;
        if (empty($row)) {
            return array();
        }

        return array(
            'id' => (string) ($row['id'] ?? $branchKey),
            'brand_id' => (string) ($row['brand_id'] ?? $brandId),
            'branch_code' => (string) ($row['branch_code'] ?? $branchKey),
            'branch_name' => (string) ($row['branch_name'] ?? $branchKey),
            'status' => (string) ($row['status'] ?? 'active'),
        );
    }

    /**
     * Read-only Factor DB helper for Add Customer membership discovery.
     * Uses CodeIgniter's default connection (factor_db2). Avoids MysqliStatementRows
     * autoload issues under app/Database.
     *
     * @param string $sql
     * @param array  $params
     * @return array<int,array<string,mixed>>
     */
    protected function factorFetchAll($sql, array $params = array())
    {
        $db = \Config\Database::connect();
        if (method_exists($db, 'initialize')) {
            $db->initialize();
        }

        $query = $db->query($sql, $params);
        if ($query === false) {
            $error = method_exists($db, 'error') ? $db->error() : array();
            $message = is_array($error) ? (string) ($error['message'] ?? '') : '';
            throw new \RuntimeException(
                $message !== '' ? $message : 'Factor membership query failed.'
            );
        }

        $rows = $query->getResultArray();

        return is_array($rows) ? $rows : array();
    }

    /**
     * @param array $factorUser
     * @return array
     */
    protected function safeUserPayload(array $factorUser)
    {
        return array(
            'id' => (int) ($factorUser['id'] ?? ($factorUser['main_user_id'] ?? 0)),
            'name' => $this->resolveName($factorUser),
            'email' => $this->resolveEmail($factorUser),
            'status' => ucfirst(
                strtolower(trim((string) ($factorUser['status'] ?? ($factorUser['account_status'] ?? 'active'))))
            ),
        );
    }

    /**
     * @param array $factorUser
     * @return string
     */
    protected function resolveName(array $factorUser)
    {
        $display = trim((string) ($factorUser['display_name'] ?? ''));

        if ($display !== '') {
            return $display;
        }

        $name = trim(
            (string) ($factorUser['first_name'] ?? '') . ' ' .
            (string) ($factorUser['last_name'] ?? '')
        );

        return $name !== '' ? $name : 'E-Factor User';
    }

    /**
     * @param array $factorUser
     * @return string
     */
    protected function resolveEmail(array $factorUser)
    {
        $email = trim((string) ($factorUser['email'] ?? ''));

        if ($email !== '') {
            return $email;
        }

        return trim((string) ($factorUser['external_email'] ?? ''));
    }

    /**
     * @param string $code
     * @param string $message
     * @return array
     */
    protected function fail($code, $message)
    {
        return array(
            'ok' => false,
            'code' => (string) $code,
            'message' => (string) $message,
        );
    }
}
