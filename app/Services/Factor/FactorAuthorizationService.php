<?php

namespace App\Services\Factor;

/**
 * Central Factor authorization decisions for module entry.
 *
 * Module access is an active user_module_access row for the user, brand, branch, and module.
 * The access table is company membership only. access.module_access is not an entry grant.
 * Company-wide scope is the literal branch value "All branches".
 * Empty or NULL branch scope is not company-wide access.
 * Subscription entitlement is subscriptions.module_plan_status.
 * A suspended, removed, or inactive user_module_access row blocks entry.
 *
 * PHP 7.4 compatible. Business modules must call this service (or the Factor API),
 * not Factor tables directly.
 */
class FactorAuthorizationService
{
    /** @var array<string,mixed> */
    private $cache = array();

    /**
     * Evaluate whether a Factor user may open a module for a brand/branch.
     *
     * @param mixed $brandId
     * @param mixed $branchId
     * @return array{
     *   allowed:bool,
     *   factor_user_id:int,
     *   brand_id:string,
     *   branch_id:string,
     *   module_key:string,
     *   reason_code:string,
     *   access_level:string,
     *   is_owner:bool,
     *   membership_status:string,
     *   modules:array<int,string>,
     *   subscription_status:string,
     *   message:string
     * }
     */
    public function authorizeModule($factorUserId, $brandId, $branchId, $moduleKey)
    {
        $factorUserId = (int) $factorUserId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $branchKey = FactorBranchId::normalize($branchId);
        $moduleKey = $this->normalizeModuleKey($moduleKey);

        $deny = function ($code, $message) use ($factorUserId, $brandKey, $branchKey, $moduleKey) {
            return array(
                'allowed' => false,
                'factor_user_id' => $factorUserId,
                'brand_id' => $brandKey,
                'branch_id' => $branchKey,
                'module_key' => $moduleKey,
                'reason_code' => $code,
                'access_level' => '',
                'is_owner' => false,
                'membership_status' => '',
                'modules' => array(),
                'subscription_status' => '',
                'message' => $message,
            );
        };

        if ($factorUserId <= 0) {
            return $deny('AUTHENTICATION_REQUIRED', 'Authenticated Factor identity is required.');
        }
        if ($brandKey === '' || $moduleKey === '') {
            return $deny('INVALID_SCOPE', 'Canonical brand and module key are required.');
        }
        if ($branchKey === '' || $this->isCompanyWideBranchScope($branchId)) {
            return $deny('BRANCH_ACCESS_DENIED', 'A concrete Factor branch id is required.');
        }

        try {
            $proof = (new FactorIdentityProof())->verify($factorUserId);
            if (empty($proof['verified'])) {
                $message = (string) ($proof['message'] ?? '');
                if ($message === '') {
                    $message = 'Factor account is not verified or cannot sign in.';
                }
                return $deny('FACTOR_ACCOUNT_INVALID', $message);
            }

            if (!$this->branchBelongsToBrand($brandKey, $branchKey)) {
                return $deny('BRANCH_ACCESS_DENIED', 'Selected branch is not an active branch of this brand.');
            }

            $membershipStatus = 'active';
            $grantStatus = $this->userModuleGrantStatus($factorUserId, $brandKey, $branchKey, $moduleKey);
            if ($grantStatus === 'suspended' || $grantStatus === 'removed' || $grantStatus === 'inactive') {
                return $deny('MODULE_REVOKED_OVERLAY', 'Module assignment is suspended or revoked.');
            }
            if ($grantStatus !== 'active') {
                return $deny('MODULE_NOT_ASSIGNED', 'Module is not assigned in Factor user_module_access.');
            }
            $modules = $this->activeUserModuleKeys($factorUserId, $brandKey, $branchKey);

            $subscription = $this->resolveSubscription($brandKey, $branchKey, $moduleKey);
            if (empty($subscription['ok'])) {
                return $deny($subscription['reason_code'], $subscription['message']);
            }

            if (!$this->softwareModuleActive($moduleKey)) {
                return $deny('MODULE_CATALOGUE_INACTIVE', 'Module is not active in the Factor software catalogue.');
            }

            $isOwner = $this->isBrandOwner($factorUserId, $brandKey);
            $level = $isOwner ? 'owner' : $this->resolveAccessLevel($factorUserId, $brandKey, $branchKey, $moduleKey);

            return array(
                'allowed' => true,
                'factor_user_id' => $factorUserId,
                'brand_id' => $brandKey,
                'branch_id' => $branchKey,
                'module_key' => $moduleKey,
                'reason_code' => 'ACCESS_GRANTED',
                'access_level' => $level,
                'is_owner' => $isOwner,
                'membership_status' => $membershipStatus,
                'modules' => $modules,
                'subscription_status' => (string) ($subscription['subscription_status'] ?? 'active'),
                'message' => 'OK',
            );
        } catch (\Throwable $e) {
            log_message('error', 'FactorAuthorizationService unavailable: ' . $e->getMessage());
            return $deny('FACTOR_UNAVAILABLE', 'Factor authorization is unavailable.');
        }
    }

    /**
     * Synthetic grant row for callers that historically consumed erp_user_module_access.
     *
     * @return array<string,mixed>
     */
    public function authorizeAsGrant($factorUserId, $brandId, $branchId, $moduleKey)
    {
        $decision = $this->authorizeModule($factorUserId, $brandId, $branchId, $moduleKey);
        if (empty($decision['allowed'])) {
            return array();
        }
        return array(
            'id' => 0,
            'user_id' => (int) $decision['factor_user_id'],
            'brand_id' => (string) $decision['brand_id'],
            'branch_id' => (string) $decision['branch_id'],
            'module_key' => (string) $decision['module_key'],
            'access_status' => 'active',
            'access_level' => (string) $decision['access_level'],
            'source' => 'factor',
            'reason_code' => 'ACCESS_GRANTED',
        );
    }

    /**
     * List Factor modules assigned to the user for a brand from user_module_access.
     *
     * @return array{ok:bool,modules:array<int,string>,access_status:string,branch_id:string,message:string}
     */
    public function listAssignedModules($factorUserId, $brandId)
    {
        $factorUserId = (int) $factorUserId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        if ($factorUserId <= 0 || $brandKey === '') {
            return array('ok' => false, 'modules' => array(), 'access_status' => '', 'branch_id' => '', 'message' => 'Invalid identity or brand.');
        }
        $modules = $this->activeUserModuleKeys($factorUserId, $brandKey, '');
        return array(
            'ok' => true,
            'modules' => $modules,
            'access_status' => empty($modules) ? '' : 'active',
            'branch_id' => '',
            'message' => empty($modules) ? 'No module access.' : 'OK',
        );
    }

    /**
     * Discover the signed-in user's active Factor brand memberships.
     * This is membership discovery, NOT a module/subscription entitlement grant.
     * Only the explicit "All branches" scope or a concrete active Factor branch
     * qualifies. Empty scope cannot grant company-wide access.
     *
     * @return array{ok:bool,brands:array<int,array<string,string>>,reason_code:string,message:string}
     */
    public function listAuthorizedBrands($factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return array('ok' => false, 'brands' => array(),
                'reason_code' => 'AUTHENTICATION_REQUIRED', 'message' => 'Sign in is required.');
        }
        try {
            $proof = (new FactorIdentityProof())->verify($factorUserId);
            if (empty($proof['verified'])) {
                return array('ok' => false, 'brands' => array(),
                    'reason_code' => 'FACTOR_ACCOUNT_INVALID', 'message' => 'Factor account cannot sign in.');
            }
            // Only Factor owns the query; HRMS never looks up Factor membership tables.
            // A branch-specific membership counts only for an active branch of that brand.
            $grid = $this->storedGrid($factorUserId);
            if ($grid === '') {
                return array('ok' => false, 'brands' => array(),
                    'reason_code' => 'GRID_REQUIRED', 'message' => 'This account has no GRID ID. Access is blocked.');
            }
            $rows = $this->fetchAll(
                "SELECT DISTINCT a.brand_id, a.branch_id, b.name AS brand_name
                 FROM access a
                 INNER JOIN brands b ON b.brand_id = a.brand_id AND b.status = 'active'
                 WHERE a.grid_id = ? AND a.access_status = 'active'
                 ORDER BY b.name ASC, a.brand_id ASC",
                's', array($grid)
            );
            $brands = array();
            $seen = array();
            foreach ($rows as $row) {
                $stored = $row['branch_id'] ?? '';
                $decoded = FactorBranchScope::decodeList($stored);
                if (!$decoded && !FactorBranchScope::isLegacyCompanyWideToken($stored)) {
                    continue;
                }
                $brandKey = CanonicalBrandId::grantBrandKey($row['brand_id'] ?? '');
                if ($brandKey === '' || isset($seen[$brandKey])) {
                    continue;
                }
                $seen[$brandKey] = true;
                $brands[] = array(
                    'brand_id' => $brandKey,
                    'brand_name' => (string) ($row['brand_name'] ?? ''),
                );
            }
            return array('ok' => true, 'brands' => $brands,
                'reason_code' => 'ACCESS_GRANTED', 'message' => 'OK');
        } catch (\Throwable $e) {
            log_message('error', 'Factor brand discovery unavailable. ' . get_class($e));
            return array('ok' => false, 'brands' => array(),
                'reason_code' => 'FACTOR_UNAVAILABLE', 'message' => 'Factor company verification is unavailable.');
        }
    }

    /**
     * Brand membership branches from the access table.
     * "All branches" loads every active branch of that brand from the branches table.
     * A concrete branch id is kept only when that brand has the branch active.
     *
     * @return array{ok:bool,branches:array<int,array>,message:string}
     */
    public function listAuthorizedBranches($factorUserId, $brandId)
    {
        $factorUserId = (int) $factorUserId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        if ($factorUserId <= 0 || $brandKey === '') {
            return array('ok' => false, 'branches' => array(), 'message' => 'Invalid identity or brand.');
        }
        $memberships = $this->loadMembershipRows($factorUserId, $brandKey);
        $companyWide = false;
        $allowedIds = array();
        foreach ($memberships as $membership) {
            if (strtolower((string) ($membership['access_status'] ?? '')) !== 'active') {
                continue;
            }
            $stored = $membership['branch_id'] ?? '';
            if (FactorBranchScope::isLegacyCompanyWideToken($stored)) {
                $companyWide = true;
                continue;
            }
            foreach (FactorBranchScope::decodeList($stored) as $id) {
                $allowedIds[$id] = true;
            }
        }
        if (!$companyWide && !$allowedIds) {
            return array('ok' => false, 'branches' => array(), 'message' => 'Active membership required.');
        }
        $rows = $this->fetchAll(
            'SELECT id, brand_id, branch_code, branch_name, status, is_head_office
             FROM branches
             WHERE brand_id = ? AND status = \'active\'
             ORDER BY is_head_office DESC, branch_name ASC',
            's',
            array($brandKey)
        );
        $out = array();
        foreach ($rows as $row) {
            $id = FactorBranchId::normalize($row['id'] ?? '');
            if ($id === '') {
                continue;
            }
            if (!$companyWide && empty($allowedIds[$id])) {
                continue;
            }
            $out[] = $row;
        }
        return array('ok' => true, 'branches' => $out, 'message' => 'OK');
    }

    public function isBrandOwner($factorUserId, $brandId)
    {
        $factorUserId = (int) $factorUserId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        if ($factorUserId <= 0 || $brandKey === '') {
            return false;
        }
        $grid = $this->storedGrid($factorUserId);
        if ($grid === '') {
            return false;
        }
        $row = $this->fetchOne(
            'SELECT current_owner_grid_id FROM brands
             WHERE brand_id = ? AND status = \'active\' LIMIT 1',
            's',
            array($brandKey)
        );
        $ownerGrid = FactorGridIdentity::clean($row['current_owner_grid_id'] ?? '');
        return $ownerGrid !== '' && strcmp($ownerGrid, $grid) === 0;
    }

    /**
     * Actor may manage HRMS module assignments for employees in this brand when:
     * 1) Factor brand owner for the company, or
     * 2) Control Center super-admin allowlist, or
     * 3) Explicit delegated HRMS local administrator proof (hrms_admin_local=true)
     *    AND Factor HRMS authorization on the requested branch with access_level owner|admin.
     *
     * Ordinary company-wide HRMS members MUST NOT manage other employees' access.
     * Empty branch_id never grants unrestricted company-wide admin by itself.
     *
     * @param array<string,mixed> $options
     */
    public function actorMayManageHrmsAccess($actorFactorId, $brandId, $branchId = '', array $options = array())
    {
        $actorFactorId = (int) $actorFactorId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $wanted = FactorBranchId::normalize($branchId);
        if ($actorFactorId <= 0 || $brandKey === '') {
            return false;
        }
        if ($this->isBrandOwner($actorFactorId, $brandKey)) {
            return true;
        }
        if ($this->isControlCenterSuperAdmin($actorFactorId)) {
            return true;
        }

        // Delegated HRMS admin requires explicit local-admin proof from the trusted server path.
        if (empty($options['hrms_admin_local'])) {
            return false;
        }

        if ($wanted === '') {
            // No unrestricted company-wide elevation without an explicit branch scope.
            return false;
        }

        $decision = $this->authorizeModule($actorFactorId, $brandKey, $wanted, 'hrms');
        if (empty($decision['allowed'])) {
            return false;
        }
        return in_array((string) ($decision['access_level'] ?? ''), array('owner', 'admin'), true);
    }

    /**
     * Brand owner, Control Center, or a Factor Inventory owner/admin on this branch.
     * Ordinary Inventory members cannot grant or revoke the module.
     *
     * @param array<string,mixed> $options
     */
    public function actorMayManageInventoryAccess($actorFactorId, $brandId, $branchId = '', array $options = array())
    {
        $actorFactorId = (int) $actorFactorId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $wanted = FactorBranchId::normalize($branchId);
        if ($actorFactorId <= 0 || $brandKey === '') {
            return false;
        }
        if ($this->isBrandOwner($actorFactorId, $brandKey) || $this->isControlCenterSuperAdmin($actorFactorId)) {
            return true;
        }
        if (empty($options['inventory_admin_local']) || $wanted === '') {
            return false;
        }
        $decision = $this->authorizeModule($actorFactorId, $brandKey, $wanted, 'inventory');
        if (empty($decision['allowed'])) {
            return false;
        }
        return in_array((string) ($decision['access_level'] ?? ''), array('owner', 'admin'), true);
    }

    /**
     * Brand owner, Control Center, or a Factor Finance owner/admin on this branch.
     *
     * @param array<string,mixed> $options
     */
    public function actorMayManageFinanceAccess($actorFactorId, $brandId, $branchId = '', array $options = array())
    {
        return $this->actorMayManageDelegatedModuleAccess(
            $actorFactorId,
            $brandId,
            $branchId,
            'finance',
            !empty($options['finance_admin_local']) || !empty($options['module_admin_local'])
        );
    }

    /**
     * Brand owner, Control Center, or a Factor Sales/CRM owner/admin on this branch.
     * Sales and CRM share the sales_crm Factor module key.
     *
     * @param array<string,mixed> $options
     */
    public function actorMayManageSalesCrmAccess($actorFactorId, $brandId, $branchId = '', array $options = array())
    {
        return $this->actorMayManageDelegatedModuleAccess(
            $actorFactorId,
            $brandId,
            $branchId,
            'sales_crm',
            !empty($options['sales_crm_admin_local']) || !empty($options['module_admin_local'])
        );
    }

    /**
     * @param int $actorFactorId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @param bool $adminLocal
     * @return bool
     */
    private function actorMayManageDelegatedModuleAccess($actorFactorId, $brandId, $branchId, $moduleKey, $adminLocal)
    {
        $actorFactorId = (int) $actorFactorId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $wanted = FactorBranchId::normalize($branchId);
        $moduleKey = $this->normalizeModuleKey($moduleKey);
        if ($actorFactorId <= 0 || $brandKey === '' || $moduleKey === '') {
            return false;
        }
        if ($this->isBrandOwner($actorFactorId, $brandKey) || $this->isControlCenterSuperAdmin($actorFactorId)) {
            return true;
        }
        if (!$adminLocal || $wanted === '') {
            return false;
        }
        $decision = $this->authorizeModule($actorFactorId, $brandKey, $wanted, $moduleKey);
        if (empty($decision['allowed'])) {
            return false;
        }
        return in_array((string) ($decision['access_level'] ?? ''), array('owner', 'admin'), true);
    }

    public function isControlCenterSuperAdmin($factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return false;
        }
        if (function_exists('control_center_master_user_ids')) {
            return in_array($factorUserId, control_center_master_user_ids(), true);
        }
        return false;
    }

    private function resolveAccessLevel($factorUserId, $brandKey, $branchKey, $moduleKey)
    {
        // Prefer optional overlay level from user_module_access when active.
        $row = null;
        $grid = $this->storedGrid($factorUserId);
        if ($grid === '') {
            return 'operator';
        }
        foreach ($this->fetchAll(
            'SELECT access_level, access_status, branch_id FROM user_module_access
             WHERE grid_id = ? AND brand_id = ? AND module_key = ? AND access_status = \'active\'
             ORDER BY id DESC',
            'sss',
            array($grid, $brandKey, $moduleKey)
        ) as $candidate) {
            if (FactorBranchScope::containsBranch($candidate['branch_id'] ?? '', $branchKey)) {
                $row = $candidate;
                break;
            }
        }
        if (!empty($row) && strtolower((string) ($row['access_status'] ?? '')) === 'active') {
            $level = strtolower(trim((string) ($row['access_level'] ?? '')));
            if ($level === '') {
                $level = 'viewer';
            }
            if (in_array($level, array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted', 'employee', 'hr'), true)) {
                return $level;
            }
        }
        return 'operator';
    }

    /**
     * Most specific user_module_access status for this branch. Exact branch beats "All branches".
     *
     * @return string|null
     */
    private function userModuleGrantStatus($factorUserId, $brandKey, $branchKey, $moduleKey)
    {
        if (!$this->tableExists('user_module_access')) {
            return null;
        }
        $row = null;
        $grid = $this->storedGrid($factorUserId);
        if ($grid === '') {
            return null;
        }
        foreach ($this->fetchAll(
            'SELECT access_status, branch_id FROM user_module_access
             WHERE grid_id = ? AND brand_id = ? AND module_key = ?
             ORDER BY id DESC',
            'sss',
            array($grid, $brandKey, $moduleKey)
        ) as $candidate) {
            if (FactorBranchScope::containsBranch($candidate['branch_id'] ?? '', $branchKey)) {
                $row = $candidate;
                break;
            }
        }
        if (empty($row)) {
            return null;
        }
        $status = strtolower(trim((string) ($row['access_status'] ?? '')));
        return $status === '' ? null : $status;
    }

    /**
     * Active module keys from user_module_access. An empty branch returns every active key for the brand.
     *
     * @return array<int,string>
     */
    private function activeUserModuleKeys($factorUserId, $brandKey, $branchKey)
    {
        if (!$this->tableExists('user_module_access')) {
            return array();
        }
        $grid = $this->storedGrid($factorUserId);
        if ($grid === '') {
            return array();
        }
        $rows = $this->fetchAll(
            'SELECT module_key, branch_id FROM user_module_access
             WHERE grid_id = ? AND brand_id = ? AND access_status = \'active\'
             ORDER BY module_key ASC, id ASC',
            'ss',
            array($grid, $brandKey)
        );
        $keys = array();
        foreach ($rows as $row) {
            $key = $this->normalizeModuleKey($row['module_key'] ?? '');
            if ($key === '' || in_array($key, $keys, true)) {
                continue;
            }
            if ($branchKey !== '' && !FactorBranchScope::containsBranch($row['branch_id'] ?? '', $branchKey)) {
                continue;
            }
            $keys[] = $key;
        }
        return $keys;
    }

    /**
     * Module entitlement from subscriptions.module_plan_status.
     * A branch row that names the module is authoritative and does not fall through.
     * Otherwise the "All branches" row that names the module is authoritative.
     * A row that does not name the module is ignored.
     *
     * @return array{ok:bool,reason_code:string,message:string,subscription_status:string}
     */
    private function resolveSubscription($brandKey, $branchKey, $moduleKey)
    {
        if (!$this->columnExists('subscriptions', 'module_plan_status')) {
            return array(
                'ok' => false,
                'reason_code' => 'SUBSCRIPTION_INACTIVE',
                'message' => 'Factor subscriptions are missing module_plan_status.',
                'subscription_status' => '',
            );
        }
        $rows = $this->fetchAll(
            'SELECT brand_id, branch_id, expires_at, module_plan_status
             FROM subscriptions
             WHERE brand_id = ?',
            's',
            array($brandKey)
        );

        $branchEntry = null;
        $branchRow = null;
        $companyEntry = null;
        $companyRow = null;
        foreach ($rows as $row) {
            $rawBranch = $row['branch_id'] ?? '';
            if ($branchKey !== '' && !FactorBranchScope::subscriptionCoversBranch($rawBranch, $branchKey)) {
                continue;
            }
            $company = FactorBranchScope::isLegacyCompanyWideToken($rawBranch);
            $exact = $branchKey !== '' && FactorBranchScope::containsBranch($rawBranch, $branchKey) && !$company;
            if ($branchKey !== '' && !$company && !$exact) {
                continue;
            }
            $entry = $this->planEntryForModule($row['module_plan_status'] ?? '', $moduleKey);
            if ($entry === null) {
                continue;
            }
            if ($exact) {
                $branchEntry = $entry;
                $branchRow = $row;
            } elseif ($companyEntry === null) {
                $companyEntry = $entry;
                $companyRow = $row;
            }
        }

        if ($branchEntry !== null) {
            return $this->subscriptionDecision($branchEntry, $branchRow);
        }
        if ($companyEntry !== null) {
            return $this->subscriptionDecision($companyEntry, $companyRow);
        }

        return array(
            'ok' => false,
            'reason_code' => 'SUBSCRIPTION_INACTIVE',
            'message' => 'No active Factor subscription entitlement exists for this module.',
            'subscription_status' => 'inactive',
        );
    }

    /**
     * @param array<string,mixed> $entry
     * @param array<string,mixed> $row
     * @return array{ok:bool,reason_code:string,message:string,subscription_status:string}
     */
    private function subscriptionDecision(array $entry, array $row)
    {
        $expires = trim((string) ($row['expires_at'] ?? ''));
        if ($expires !== '' && strtotime($expires) !== false && strtotime($expires) < time()) {
            return array(
                'ok' => false,
                'reason_code' => 'SUBSCRIPTION_EXPIRED',
                'message' => 'The Factor subscription for this module has expired.',
                'subscription_status' => 'expired',
            );
        }
        $status = strtolower(trim((string) ($entry['status'] ?? '')));
        if ($status === 'expired') {
            return array(
                'ok' => false,
                'reason_code' => 'SUBSCRIPTION_EXPIRED',
                'message' => 'The Factor subscription for this module has expired.',
                'subscription_status' => 'expired',
            );
        }
        if (!in_array($status, array('active', 'trial'), true)) {
            return array(
                'ok' => false,
                'reason_code' => 'SUBSCRIPTION_INACTIVE',
                'message' => 'The Factor subscription for this module is not active.',
                'subscription_status' => $status !== '' ? $status : 'inactive',
            );
        }
        return array(
            'ok' => true,
            'reason_code' => 'OK',
            'message' => 'OK',
            'subscription_status' => $status,
        );
    }

    /**
     * @param mixed $json
     * @return array<string,mixed>|null
     */
    private function planEntryForModule($json, $moduleKey)
    {
        $decoded = json_decode((string) $json, true);
        if (!is_array($decoded)) {
            return null;
        }
        foreach ($decoded as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $key = $this->normalizeModuleKey($entry['module_key'] ?? '');
            if ($key === $moduleKey) {
                return $entry;
            }
        }
        return null;
    }

    private function softwareModuleActive($moduleKey)
    {
        try {
            $row = $this->fetchOne(
                'SELECT status FROM software_modules WHERE module_key = ? LIMIT 1',
                's',
                array($moduleKey)
            );
        } catch (\Throwable $e) {
            log_message('error', 'Factor software catalogue check unavailable: ' . $e->getMessage());
            return true;
        }
        if (empty($row)) {
            return true;
        }
        $status = strtolower((string) ($row['status'] ?? ''));
        return $status === '' || $status === 'active';
    }

    /**
     * Display names for Factor branch ids. HRMS must use this instead of a cross-database join.
     *
     * @param array<int,mixed> $branchIds
     * @return array<string,string> branch id => branch name
     */
    /**
     * Directory fields for Factor user ids. HRMS must use this instead of opening a second database connection.
     *
     * @param array<int,mixed> $userIds
     * @return array<int,array<string,mixed>>
     */
    public function userIdentitiesByIds(array $userIds)
    {
        $ids = array();
        foreach ($userIds as $userId) {
            $id = (int) $userId;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if (!$ids) {
            return array();
        }
        $list = array_values($ids);
        $placeholders = implode(',', array_fill(0, count($list), '?'));
        return $this->fetchAll(
            'SELECT id, email, phone, first_name, last_name, status, deleted, disable_login, job_title
             FROM users WHERE id IN (' . $placeholders . ')',
            str_repeat('i', count($list)),
            $list
        );
    }

    public function branchNamesByIds(array $branchIds)
    {
        $clean = array();
        foreach ($branchIds as $branchId) {
            $id = FactorBranchId::normalize($branchId);
            if ($id !== '') {
                $clean[$id] = $id;
            }
        }
        if (!$clean) {
            return array();
        }
        $ids = array_values($clean);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->fetchAll(
            'SELECT id, branch_name FROM branches WHERE id IN (' . $placeholders . ')',
            str_repeat('s', count($ids)),
            $ids
        );
        $out = array();
        foreach ($rows as $row) {
            $id = FactorBranchId::normalize($row['id'] ?? '');
            if ($id !== '') {
                $out[$id] = (string) ($row['branch_name'] ?? '');
            }
        }
        return $out;
    }

    /**
     * @param mixed $brandId
     * @param mixed $branchId
     */
    public function branchIsActiveInBrand($brandId, $branchId)
    {
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        $branchKey = FactorBranchId::normalize($branchId);
        if ($brandKey === '' || $branchKey === '') {
            return false;
        }
        return $this->branchBelongsToBrand($brandKey, $branchKey);
    }

    private function branchBelongsToBrand($brandKey, $branchKey)
    {
        $row = $this->fetchOne(
            'SELECT id FROM branches
             WHERE id = ? AND brand_id = ? AND status = \'active\' LIMIT 1',
            'ss',
            array($branchKey, $brandKey)
        );
        return !empty($row);
    }

    /**
     * Company-wide scope is only the deliberate token "All branches".
     *
     * @param mixed $value
     */
    public function isCompanyWideBranchScope($value)
    {
        return FactorBranchScope::isLegacyCompanyWideToken($value);
    }

    /**
     * @param mixed $storedBranch
     * @param string $branchKey
     */
    public function membershipCoversBranch($storedBranch, $branchKey)
    {
        return FactorBranchScope::containsBranch($storedBranch, $branchKey);
    }

    /**
     * Membership row a grant or revoke should update.
     * Exact branch row wins. Otherwise the company-wide row.
     * Empty branch scope is not a match.
     *
     * @return array<string,mixed>|null
     */
    public function hasBrandMembership($factorUserId, $brandKey)
    {
        return count($this->loadMembershipRows((int) $factorUserId, (string) $brandKey)) > 0;
    }

    public function selectMembershipRow($factorUserId, $brandKey, $branchKey)
    {
        $exact = null;
        $company = null;
        foreach ($this->loadMembershipRows($factorUserId, $brandKey) as $row) {
            $raw = $row['branch_id'] ?? '';
            if (FactorBranchScope::containsBranch($raw, $branchKey) && !FactorBranchScope::isLegacyCompanyWideToken($raw) && $exact === null) {
                $exact = $row;
            } elseif (FactorBranchScope::isLegacyCompanyWideToken($raw) && $company === null) {
                $company = $row;
            }
        }
        if ($exact !== null) {
            return $exact;
        }
        return $company;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function loadMembershipRows($factorUserId, $brandKey)
    {
        $grid = $this->storedGrid($factorUserId);
        if ($grid === '') {
            return array();
        }
        return $this->fetchAll(
            'SELECT * FROM access WHERE grid_id = ? AND brand_id = ? ORDER BY id ASC',
            'ss',
            array($grid, $brandKey)
        );
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    private function sortMembershipSpecificFirst(array $rows, $branchKey)
    {
        usort($rows, function ($a, $b) use ($branchKey) {
            $aExact = trim((string) ($a['branch_id'] ?? '')) === (string) $branchKey ? 0 : 1;
            $bExact = trim((string) ($b['branch_id'] ?? '')) === (string) $branchKey ? 0 : 1;
            if ($aExact !== $bExact) {
                return $aExact - $bExact;
            }
            return ((int) ($a['id'] ?? 0)) - ((int) ($b['id'] ?? 0));
        });
        return $rows;
    }

    /**
     * @return array<int,string>
     */
    public function decodeModules($json)
    {
        $decoded = json_decode((string) $json, true);
        $out = array();
        if (!is_array($decoded)) {
            return $out;
        }
        foreach ($decoded as $mk) {
            $mk = $this->normalizeModuleKey($mk);
            if ($mk !== '' && !in_array($mk, $out, true)) {
                $out[] = $mk;
            }
        }
        return $out;
    }

    public function normalizeModuleKey($moduleKey)
    {
        return FactorModuleKeys::canonicalize($moduleKey);
    }

    private function columnExists($table, $column)
    {
        $cacheKey = 'column:' . $table . '.' . $column;
        if (array_key_exists($cacheKey, $this->cache)) {
            return (bool) $this->cache[$cacheKey];
        }
        $schema = FactorSchema::name();
        $row = $this->fetchOne(
            'SELECT 1 AS ok FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
            'sss',
            array($schema, $table, $column)
        );
        return $this->cache[$cacheKey] = !empty($row);
    }

    private function tableExists($table)
    {
        $cacheKey = 'table:' . $table;
        if (array_key_exists($cacheKey, $this->cache)) {
            return (bool) $this->cache[$cacheKey];
        }
        $schema = FactorSchema::name();
        $row = $this->fetchOne(
            'SELECT 1 AS ok FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? LIMIT 1',
            'ss',
            array($schema, $table)
        );
        return $this->cache[$cacheKey] = !empty($row);
    }

    /**
     * @return array<string,mixed>|null
     */
    private function defaultMysqli()
    {
        $db = \Config\Database::connect();
        if (method_exists($db, 'initialize')) {
            $db->initialize();
        }
        $conn = $db->connID;
        if (!$conn instanceof \mysqli) {
            throw new \RuntimeException('The default database connection is unavailable.');
        }
        return $conn;
    }

    private function fetchOne($sql, $types, array $params)
    {
        $rows = $this->fetchAll($sql, $types, $params);
        return isset($rows[0]) ? $rows[0] : null;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function fetchAll($sql, $types, array $params)
    {
        $db = $this->defaultMysqli();
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            throw new \RuntimeException('Factor authorization query prepare failed.');
        }
        if ($types !== '' && count($params) > 0) {
            $bind = array($types);
            foreach ($params as $k => $v) {
                $bind[] = &$params[$k];
            }
            call_user_func_array(array($stmt, 'bind_param'), $bind);
        }
        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            throw new \RuntimeException('Factor authorization query failed: ' . $err);
        }
        $rows = FactorStatementRows::all($stmt);
        $stmt->close();
        return $rows;
    }

    /**
     * @param int $factorUserId
     * @return string
     */
    private function storedGrid($factorUserId)
    {
        return FactorGridIdentity::clean(FactorActorGrid::forUserId($factorUserId));
    }
}
