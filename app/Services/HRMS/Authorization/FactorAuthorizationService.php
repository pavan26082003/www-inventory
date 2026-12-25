<?php

namespace App\Services\HRMS\Authorization;

/**
 * HRMS entry point for Factor authorization.
 *
 * Module entry follows an active user_module_access row.
 * The access table is company membership only.
 * Company-wide membership tokens: all / All branches / *
 *
 * Uses HRMS identity helpers so entry does not depend on missing ERP
 * MysqliStatementRows wiring.
 *
 * PHP 7.4 compatible.
 */
class FactorAuthorizationService extends \App\Services\Factor\FactorAuthorizationService
{
    /**
     * Factor stores company-wide membership as lowercase "all" on this host.
     *
     * @param mixed $value
     */
    public function isCompanyWideBranchScope($value)
    {
        $raw = strtolower(trim((string) $value));
        return $raw === 'all branches' || $raw === 'all' || $raw === '*';
    }

    /**
     * @return array{ok:bool,brands:array<int,array<string,string>>,reason_code:string,message:string}
     */
    public function listAuthorizedBrands($factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return array(
                'ok' => false,
                'brands' => array(),
                'reason_code' => 'AUTHENTICATION_REQUIRED',
                'message' => 'Sign in is required.',
            );
        }

        try {
            $proof = (new ErpFactorIdentityVerifier())->verify($factorUserId);
            if (empty($proof['verified'])) {
                return array(
                    'ok' => false,
                    'brands' => array(),
                    'reason_code' => 'FACTOR_ACCOUNT_INVALID',
                    'message' => 'Factor account cannot sign in.',
                );
            }

            $rows = $this->hrmsFetchAll(
                "SELECT DISTINCT a.brand_id, b.name AS brand_name
                 FROM access a
                 INNER JOIN brands b ON b.brand_id = a.brand_id AND b.status = 'active'
                 WHERE a.user_id = ? AND a.access_status = 'active'
                   AND (
                        LOWER(TRIM(a.branch_id)) IN ('all branches', 'all', '*')
                        OR EXISTS (
                            SELECT 1 FROM branches br
                            WHERE br.id = a.branch_id
                              AND br.brand_id = a.brand_id
                              AND br.status = 'active'
                        )
                   )
                 ORDER BY b.name ASC, a.brand_id ASC",
                'i',
                array($factorUserId)
            );

            $brands = array();
            $seen = array();
            foreach ($rows as $row) {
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

            return array(
                'ok' => true,
                'brands' => $brands,
                'reason_code' => 'ACCESS_GRANTED',
                'message' => 'OK',
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Factor brand discovery unavailable. ' . get_class($e) . ': ' . $e->getMessage());
            return array(
                'ok' => false,
                'brands' => array(),
                'reason_code' => 'FACTOR_UNAVAILABLE',
                'message' => 'Factor company verification is unavailable.',
            );
        }
    }

    /**
     * @return array{ok:bool,branches:array<int,array>,message:string,reason_code?:string}
     */
    public function listAuthorizedBranches($factorUserId, $brandId)
    {
        $factorUserId = (int) $factorUserId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        if ($factorUserId <= 0 || $brandKey === '') {
            return array(
                'ok' => false,
                'branches' => array(),
                'reason_code' => 'INVALID_SCOPE',
                'message' => 'Invalid identity or brand.',
            );
        }

        try {
            $memberships = $this->hrmsFetchAll(
                'SELECT branch_id, access_status FROM access WHERE user_id = ? AND brand_id = ? ORDER BY id ASC',
                'is',
                array($factorUserId, $brandKey)
            );

            $companyWide = false;
            $allowedIds = array();
            foreach ($memberships as $membership) {
                if (strtolower((string) ($membership['access_status'] ?? '')) !== 'active') {
                    continue;
                }
                if ($this->isCompanyWideBranchScope($membership['branch_id'] ?? '')) {
                    $companyWide = true;
                    continue;
                }
                $id = FactorBranchId::normalize($membership['branch_id'] ?? '');
                if ($id !== '') {
                    $allowedIds[$id] = true;
                }
            }

            if (!$companyWide && !$allowedIds) {
                return array(
                    'ok' => false,
                    'branches' => array(),
                    'reason_code' => 'BRAND_ACCESS_DENIED',
                    'message' => 'Active membership required.',
                );
            }

            $rows = $this->hrmsFetchAll(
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

            return array(
                'ok' => true,
                'branches' => $out,
                'reason_code' => 'ACCESS_GRANTED',
                'message' => 'OK',
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Factor branches unavailable. ' . get_class($e) . ': ' . $e->getMessage());
            return array(
                'ok' => false,
                'branches' => array(),
                'reason_code' => 'FACTOR_UNAVAILABLE',
                'message' => 'Factor authorization is unavailable.',
            );
        }
    }

    /**
     * @return array{ok:bool,modules:array<int,string>,access_status:string,branch_id:string,message:string}
     */
    public function listAssignedModules($factorUserId, $brandId)
    {
        $factorUserId = (int) $factorUserId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        if ($factorUserId <= 0 || $brandKey === '') {
            return array(
                'ok' => false,
                'modules' => array(),
                'access_status' => '',
                'branch_id' => '',
                'message' => 'Invalid identity or brand.',
            );
        }

        try {
            $modules = $this->hrmsActiveModuleKeys($factorUserId, $brandKey);
            return array(
                'ok' => true,
                'modules' => $modules,
                'access_status' => empty($modules) ? '' : 'active',
                'branch_id' => '',
                'message' => empty($modules) ? 'No module access.' : 'OK',
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Factor listAssignedModules unavailable: ' . $e->getMessage());
            return array(
                'ok' => false,
                'modules' => array(),
                'access_status' => '',
                'branch_id' => '',
                'message' => 'Factor authorization is unavailable.',
            );
        }
    }

    public function isBrandOwner($factorUserId, $brandId)
    {
        $factorUserId = (int) $factorUserId;
        $brandKey = CanonicalBrandId::grantBrandKey($brandId);
        if ($factorUserId <= 0 || $brandKey === '') {
            return false;
        }
        try {
            $row = $this->hrmsFetchOne(
                'SELECT current_owner_user_id FROM brands
                 WHERE brand_id = ? AND status = \'active\' LIMIT 1',
                's',
                array($brandKey)
            );
            return !empty($row) && (int) ($row['current_owner_user_id'] ?? 0) === $factorUserId;
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Factor brand owner check unavailable: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param mixed $brandId
     * @param mixed $branchId
     * @return array<string,mixed>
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
            $proof = (new ErpFactorIdentityVerifier())->verify($factorUserId);
            if (empty($proof['verified'])) {
                return $deny('FACTOR_ACCOUNT_INVALID', 'Factor account is not verified or cannot sign in.');
            }

            $branchRow = $this->hrmsFetchOne(
                'SELECT id FROM branches
                 WHERE id = ? AND brand_id = ? AND status = \'active\' LIMIT 1',
                'ss',
                array($branchKey, $brandKey)
            );
            if (empty($branchRow)) {
                return $deny('BRANCH_ACCESS_DENIED', 'Selected branch is not an active branch of this brand.');
            }

            $grantStatus = $this->hrmsGrantStatus($factorUserId, $brandKey, $branchKey, $moduleKey);
            if (in_array($grantStatus, array('suspended', 'removed', 'inactive'), true)) {
                return $deny('MODULE_REVOKED_OVERLAY', 'Module assignment is suspended or revoked.');
            }
            if ($grantStatus !== 'active') {
                return $deny('MODULE_NOT_ASSIGNED', 'Module is not assigned in Factor user_module_access.');
            }
            $modules = $this->hrmsActiveModuleKeys($factorUserId, $brandKey, $branchKey);

            $subscription = $this->hrmsResolveSubscription($brandKey, $branchKey, $moduleKey);
            if (empty($subscription['ok'])) {
                return $deny($subscription['reason_code'], $subscription['message']);
            }

            $isOwner = $this->isBrandOwner($factorUserId, $brandKey);
            $level = $isOwner
                ? 'owner'
                : $this->hrmsResolveAccessLevel($factorUserId, $brandKey, $branchKey, $moduleKey);

            return array(
                'allowed' => true,
                'factor_user_id' => $factorUserId,
                'brand_id' => $brandKey,
                'branch_id' => $branchKey,
                'module_key' => $moduleKey,
                'reason_code' => 'ACCESS_GRANTED',
                'access_level' => $level,
                'is_owner' => $isOwner,
                'membership_status' => 'active',
                'modules' => $modules,
                'subscription_status' => (string) ($subscription['subscription_status'] ?? 'active'),
                'message' => 'OK',
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS FactorAuthorizationService unavailable: ' . $e->getMessage());
            return $deny('FACTOR_UNAVAILABLE', 'Factor authorization is unavailable.');
        }
    }

    /**
     * Most specific user_module_access status. Exact branch beats a company-wide row.
     *
     * @return string|null
     */
    private function hrmsGrantStatus($factorUserId, $brandKey, $branchKey, $moduleKey)
    {
        $row = $this->hrmsFetchOne(
            "SELECT access_status FROM user_module_access
             WHERE user_id = ? AND brand_id = ? AND module_key = ?
               AND (
                    branch_id = ?
                    OR LOWER(TRIM(branch_id)) IN ('all branches', 'all', '*')
               )
             ORDER BY CASE WHEN branch_id = ? THEN 0 ELSE 1 END, id DESC
             LIMIT 1",
            'issss',
            array($factorUserId, $brandKey, $moduleKey, $branchKey, $branchKey)
        );
        if (empty($row)) {
            return null;
        }
        $status = strtolower(trim((string) ($row['access_status'] ?? '')));
        return $status === '' ? null : $status;
    }

    /**
     * @return array<int,string>
     */
    private function hrmsActiveModuleKeys($factorUserId, $brandKey, $branchKey = '')
    {
        $rows = $this->hrmsFetchAll(
            "SELECT module_key, branch_id FROM user_module_access
             WHERE user_id = ? AND brand_id = ? AND access_status = 'active'
             ORDER BY module_key ASC, id ASC",
            'is',
            array($factorUserId, $brandKey)
        );
        $keys = array();
        foreach ($rows as $row) {
            $key = $this->normalizeModuleKey($row['module_key'] ?? '');
            if ($key === '' || in_array($key, $keys, true)) {
                continue;
            }
            if ($branchKey !== '') {
                $stored = trim((string) ($row['branch_id'] ?? ''));
                if ($stored !== $branchKey && !$this->isCompanyWideBranchScope($stored)) {
                    continue;
                }
            }
            $keys[] = $key;
        }
        return $keys;
    }

    /**
     * Level from the active user_module_access row. Default operator.
     */
    private function hrmsResolveAccessLevel($factorUserId, $brandKey, $branchKey, $moduleKey)
    {
        $row = $this->hrmsFetchOne(
            "SELECT access_level, access_status FROM user_module_access
             WHERE user_id = ? AND brand_id = ? AND module_key = ?
               AND access_status = 'active'
               AND (
                    branch_id = ?
                    OR LOWER(TRIM(branch_id)) IN ('all branches', 'all', '*')
               )
             ORDER BY CASE WHEN branch_id = ? THEN 0 ELSE 1 END, id DESC
             LIMIT 1",
            'issss',
            array($factorUserId, $brandKey, $moduleKey, $branchKey, $branchKey)
        );
        if (!empty($row)) {
            $level = strtolower(trim((string) ($row['access_level'] ?? 'operator')));
            if (in_array($level, array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted', 'employee', 'hr'), true)) {
                return $level;
            }
        }
        return 'operator';
    }

    /**
     * @return array{ok:bool,reason_code:string,message:string,subscription_status:string}
     */
    private function hrmsResolveSubscription($brandKey, $branchKey, $moduleKey)
    {
        $rows = $this->hrmsFetchAll(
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
            $rawBranch = trim((string) ($row['branch_id'] ?? ''));
            $company = $this->isCompanyWideBranchScope($rawBranch);
            $exact = $rawBranch === $branchKey;
            if (!$company && !$exact) {
                continue;
            }
            $entry = $this->hrmsPlanEntryForModule($row['module_plan_status'] ?? '', $moduleKey);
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

        $entry = $branchEntry !== null ? $branchEntry : $companyEntry;
        $row = $branchEntry !== null ? $branchRow : $companyRow;
        if ($entry === null || !is_array($row)) {
            return array(
                'ok' => false,
                'reason_code' => 'SUBSCRIPTION_INACTIVE',
                'message' => 'No active Factor subscription entitlement exists for this module.',
                'subscription_status' => 'inactive',
            );
        }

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
    private function hrmsPlanEntryForModule($json, $moduleKey)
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

    /**
     * @return \mysqli
     */
    private function hrmsMysqli()
    {
        if (class_exists('\\App\\Services\\Factor\\FactorConnection')) {
            $conn = \App\Services\Factor\FactorConnection::mysqli();
            if ($conn instanceof \mysqli) {
                return $conn;
            }
        }
        $db = \Config\Database::connect();
        if (method_exists($db, 'initialize')) {
            $db->initialize();
        }
        $conn = $db->connID ?? null;
        if (!$conn instanceof \mysqli) {
            throw new \RuntimeException('The default database connection is unavailable.');
        }
        return $conn;
    }

    /**
     * @return array<string,mixed>|null
     */
    private function hrmsFetchOne($sql, $types, array $params)
    {
        $rows = $this->hrmsFetchAll($sql, $types, $params);
        return isset($rows[0]) ? $rows[0] : null;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function hrmsFetchAll($sql, $types, array $params)
    {
        $db = $this->hrmsMysqli();
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            throw new \RuntimeException('HRMS Factor authorization query prepare failed: ' . $db->error);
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
            throw new \RuntimeException('HRMS Factor authorization query failed: ' . $err);
        }
        $rows = MysqliStatementRows::all($stmt);
        $stmt->close();
        return $rows;
    }
}
