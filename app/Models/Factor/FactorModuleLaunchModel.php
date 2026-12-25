<?php

namespace App\Models\Factor;

use App\Services\Factor\FactorBranchScope;
use App\Services\Factor\FactorConnection;
use App\Services\Factor\FactorModuleKeys;
use mysqli;

/**
 * Applist module launch check.
 * Reads Factor through Database.php's default group only.
 * Does not write grants and does not open another database group.
 * PHP 7.4.33 compatible.
 */
class FactorModuleLaunchModel
{
    /** @var mysqli */
    protected $db;

    public function __construct(mysqli $db = null)
    {
        $this->db = $db ?: FactorConnection::mysqli();
    }

    /**
     * @param string $appId
     * @return string[]
     */
    public function authKeys($appId)
    {
        return FactorModuleKeys::authKeysForApp($appId);
    }

    /**
     * @param string $appId
     * @return string
     */
    public function moduleRoute($appId)
    {
        return FactorModuleKeys::routeForApp($appId);
    }

    /**
     * @param int $userId
     * @param string $email
     * @param string $brandId
     * @param string $branchId
     * @param string[] $moduleKeys
     * @return array
     */
    public function decide($userId, $email, $brandId, $branchId, array $moduleKeys)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        if ($this->isAllBranches($branchId)) {
            $branchId = '';
        }
        $canonicalKeys = array();
        foreach ($moduleKeys as $moduleKey) {
            $canonical = FactorModuleKeys::canonicalize($moduleKey);
            if ($canonical !== '' && !in_array($canonical, $canonicalKeys, true)) {
                $canonicalKeys[] = $canonical;
            }
        }
        $moduleKeys = $canonicalKeys;

        // HRMS-style open: signed-in user is enough. Discover brand/branch when omitted.
        if ($userId > 0 && $brandId === '') {
            $resolved = $this->resolveOpen($userId, $moduleKeys, '', $branchId);
            if (!empty($resolved['brand_id'])) {
                $brandId = (string) $resolved['brand_id'];
                if ($branchId === '' && !empty($resolved['branch_id'])) {
                    $branchId = (string) $resolved['branch_id'];
                }
            }
        }

        $last = $this->blank($userId, $brandId, $branchId, (string) ($moduleKeys[0] ?? ''));
        $last['denial_reason'] = 'access_denied_module_grant_missing';
        $last['message'] = 'Factor module grant is not active for this brand.';
        foreach ($moduleKeys as $moduleKey) {
            $decision = $this->check($userId, $email, $brandId, $branchId, $moduleKey);
            if (!empty($decision['allowed'])) {
                return $decision;
            }
            if (!empty($decision['denial_reason'])) {
                $last = $decision;
            }
        }
        return $last;
    }

    /**
     * Discover an operable brand + concrete branch for the module keys.
     * Same idea as HRMS entry when the URL has no brand/branch.
     *
     * @param int $userId
     * @param string[] $moduleKeys
     * @param string $brandHint
     * @param string $branchHint
     * @return array{brand_id:string,branch_id:string,module_key:string,access_level:string}
     */
    public function resolveOpen($userId, array $moduleKeys, $brandHint = '', $branchHint = '')
    {
        $userId = (int) $userId;
        $brandHint = strtoupper(trim((string) $brandHint));
        $branchHint = trim((string) $branchHint);
        if ($this->isAllBranches($branchHint)) {
            $branchHint = '';
        }
        $empty = array('brand_id' => '', 'branch_id' => '', 'module_key' => '', 'access_level' => '');
        if ($userId <= 0 || !$moduleKeys) {
            return $empty;
        }

        foreach ($moduleKeys as $moduleKey) {
            $moduleKey = $this->normalizeKey($moduleKey);
            if ($moduleKey === '') {
                continue;
            }
            $scopes = $this->scopes($userId, $moduleKey, $brandHint);
            if ($branchHint !== '') {
                $matched = array();
                foreach ($scopes as $scope) {
                    if (strcasecmp((string) ($scope['branch_id'] ?? ''), $branchHint) === 0) {
                        $matched[] = $scope;
                    }
                }
                if ($matched) {
                    $scopes = $matched;
                }
            }
            if (!$scopes) {
                continue;
            }
            $scope = $scopes[0];
            return array(
                'brand_id' => (string) ($scope['brand_id'] ?? ''),
                'branch_id' => (string) ($scope['branch_id'] ?? ''),
                'module_key' => (string) ($scope['module_key'] ?? $moduleKey),
                'access_level' => (string) ($scope['access_level'] ?? ''),
            );
        }
        return $empty;
    }

    /**
     * @param int $userId
     * @param string $appId
     * @param string $brandId
     * @return array<int, array<string, string>>
     */
    /**
     * Every authorized module for the signed-in user.
     *
     * @param int $userId
     * @param string $brandId
     * @return array<int, array<string, string>>
     */
    public function authorizedModules($userId, $brandId = '')
    {
        return $this->scopes($userId, '*', $brandId);
    }

    public function scopes($userId, $appId, $brandId = '')
    {
        $userId = (int) $userId;
        $appId = strtolower(trim((string) $appId));
        $keys = $appId === '*' ? array() : $this->authKeys($appId);
        // Allow passing a raw Factor module key (sales_crm, finance, hrms, …).
        if ($appId !== '*' && !$keys) {
            $normalized = $this->normalizeKey($appId);
            if ($normalized !== '') {
                $keys = array($normalized);
            }
        }
        $brandId = strtoupper(trim((string) $brandId));
        $scopes = array();
        if ($userId <= 0 || ($appId !== '*' && !$keys)) {
            return $scopes;
        }
        $grid = $this->storedGrid($userId);
        if ($grid === '') {
            return $scopes;
        }
        $normalizedKeys = array();
        foreach ($keys as $key) {
            $normalized = $this->normalizeKey($key);
            if ($normalized !== '') {
                $normalizedKeys[$normalized] = true;
            }
        }
        if ($appId !== '*' && count($normalizedKeys) === 1) {
            $onlyKey = array_keys($normalizedKeys);
            return $this->grantScopes($userId, $brandId, $onlyKey[0]);
        }
        $allowed = array();
        foreach ($keys as $key) {
            $allowed[$this->normalizeKey($key)] = true;
        }

        // Canonical assignment: access.module_access JSON (same as Control Center grant).
        $memberships = $this->rows(
            "SELECT a.id, a.brand_id, a.branch_id, a.access_status, a.module_access, b.name AS brand_name
             FROM access a
             INNER JOIN brands b ON b.brand_id = a.brand_id AND b.status = 'active'
             WHERE a.grid_id = ? AND a.access_status = 'active'
             ORDER BY b.name ASC, a.id ASC",
            array($grid)
        );
        $seen = array();
        foreach ($memberships as $row) {
            $rowBrand = strtoupper(trim((string) ($row['brand_id'] ?? '')));
            if ($rowBrand === '' || ($brandId !== '' && $rowBrand !== $brandId)) {
                continue;
            }
            $modules = $this->decodeModuleAccess($row['module_access'] ?? '');
            foreach ($modules as $moduleKey) {
                if ($appId !== '*' && empty($allowed[$moduleKey])) {
                    continue;
                }
                if ($this->overlayBlocks($userId, $rowBrand, $moduleKey)) {
                    continue;
                }
                $branchCandidates = $this->concreteBranchesForMembership($rowBrand, $row['branch_id'] ?? '');
                foreach ($branchCandidates as $branch) {
                    $branchKey = trim((string) ($branch['id'] ?? ''));
                    if ($branchKey === '') {
                        continue;
                    }
                    if (!$this->brandEntitled($rowBrand, $moduleKey, $branchKey)) {
                        continue;
                    }
                    $dedupe = $moduleKey . '|' . $rowBrand . '|' . $branchKey;
                    if (isset($seen[$dedupe])) {
                        continue;
                    }
                    $seen[$dedupe] = true;
                    $scopes[] = array(
                        'module_key' => $moduleKey,
                        'brand_id' => $rowBrand,
                        'brand_name' => (string) ($row['brand_name'] ?? $rowBrand),
                        'branch_id' => $branchKey,
                        'branch_name' => (string) ($branch['branch_name'] ?? $this->branchName($rowBrand, $branchKey)),
                        'access_level' => $this->resolveAccessLevel($userId, $rowBrand, $branchKey, $moduleKey),
                        'is_head_office' => !empty($branch['is_head_office']) ? 1 : 0,
                    );
                }
            }
        }

        $moduleGrants = $this->rows(
            "SELECT r.module_key, r.brand_id, r.branch_id, r.access_level, b.name AS brand_name
             FROM user_module_access r
             INNER JOIN brands b ON b.brand_id = r.brand_id AND b.status = 'active'
             WHERE r.grid_id = ? AND r.access_status = 'active'
             ORDER BY b.name ASC, r.id ASC",
            array($grid)
        );
        foreach ($moduleGrants as $row) {
            $moduleKey = $this->normalizeKey($row['module_key'] ?? '');
            $rowBrand = strtoupper(trim((string) ($row['brand_id'] ?? '')));
            if ($moduleKey === '' || $rowBrand === '' || ($brandId !== '' && $rowBrand !== $brandId)) {
                continue;
            }
            if ($appId !== '*' && empty($allowed[$moduleKey])) {
                continue;
            }
            foreach ($this->concreteBranchesForMembership($rowBrand, $row['branch_id'] ?? '') as $branch) {
                $branchKey = trim((string) ($branch['id'] ?? ''));
                if ($branchKey === '' || !$this->brandEntitled($rowBrand, $moduleKey, $branchKey)) {
                    continue;
                }
                $dedupe = $moduleKey . '|' . $rowBrand . '|' . $branchKey;
                if (isset($seen[$dedupe])) {
                    continue;
                }
                $seen[$dedupe] = true;
                $scopes[] = array(
                    'module_key' => $moduleKey,
                    'brand_id' => $rowBrand,
                    'brand_name' => (string) ($row['brand_name'] ?? $rowBrand),
                    'branch_id' => $branchKey,
                    'branch_name' => (string) ($branch['branch_name'] ?? $this->branchName($rowBrand, $branchKey)),
                    'access_level' => strtolower(trim((string) ($row['access_level'] ?? 'viewer'))),
                    'is_head_office' => !empty($branch['is_head_office']) ? 1 : 0,
                );
            }
        }
        return $scopes;
    }

    /**
     * Launch scopes come only from user_module_access plus an active subscription.
     *
     * @param int $userId
     * @param string $brandId
     * @param string $moduleKey
     * @return array<int, array<string, mixed>>
     */
    protected function grantScopes($userId, $brandId, $moduleKey)
    {
        $moduleKey = $this->normalizeKey($moduleKey);
        $grid = $this->storedGrid($userId);
        if ($grid === '') {
            return array();
        }
        $rows = $this->rows(
            "SELECT r.brand_id, r.branch_id, r.access_level, b.name AS brand_name
             FROM user_module_access r
             INNER JOIN brands b ON b.brand_id = r.brand_id AND b.status = 'active'
             WHERE r.grid_id = ? AND r.module_key = ? AND r.access_status = 'active'
             ORDER BY b.name ASC, r.id ASC",
            array($grid, $moduleKey)
        );
        $scopes = array();
        $seen = array();
        foreach ($rows as $row) {
            $rowBrand = strtoupper(trim((string) ($row['brand_id'] ?? '')));
            if ($rowBrand === '' || ($brandId !== '' && $rowBrand !== $brandId)) {
                continue;
            }
            $storedBranch = trim((string) ($row['branch_id'] ?? ''));
            $branches = $this->concreteBranchesForMembership($rowBrand, $storedBranch);
            $grants = new \App\Services\Factor\FactorModuleAccessService();
            foreach ($branches as $branch) {
                $branchKey = trim((string) ($branch['id'] ?? ''));
                if ($branchKey === '' || isset($seen[$rowBrand . '|' . $branchKey]) || !$grants->subscribed($rowBrand, $branchKey, $moduleKey)) {
                    continue;
                }
                $seen[$rowBrand . '|' . $branchKey] = true;
                $scopes[] = array(
                    'module_key' => $moduleKey,
                    'brand_id' => $rowBrand,
                    'brand_name' => (string) ($row['brand_name'] ?? $rowBrand),
                    'branch_id' => $branchKey,
                    'branch_name' => (string) ($branch['branch_name'] ?? $branchKey),
                    'access_level' => strtolower(trim((string) ($row['access_level'] ?? 'viewer'))),
                    'is_head_office' => !empty($branch['is_head_office']) ? 1 : 0,
                );
            }
        }
        return $scopes;
    }

    /**
     * @param int $userId
     * @param string $appId
     * @param string $brandId
     * @param string $branchId
     * @return array
     */
    public function launch($userId, $appId, $brandId = '', $branchId = '')
    {
        $userId = (int) $userId;
        $route = $this->moduleRoute($appId);
        $result = array(
            'allowed' => false,
            'needs_choice' => false,
            'message' => 'This application cannot be launched.',
            'route' => '',
            'module_key' => '',
            'brand_id' => '',
            'branch_id' => '',
            'brand_name' => '',
            'branch_name' => '',
            'access_level' => '',
            'scopes' => array(),
        );
        if ($userId <= 0 || $route === '') {
            return $result;
        }
        $person = $this->person($userId, '');
        if (empty($person['ok'])) {
            $result['message'] = (string) $person['message'];
            return $result;
        }
        $scopes = $this->scopes($userId, $appId, $brandId);
        $branchId = trim((string) $branchId);
        if ($branchId !== '') {
            $matched = array();
            foreach ($scopes as $scope) {
                if (strcasecmp((string) $scope['branch_id'], $branchId) === 0) {
                    $matched[] = $scope;
                }
            }
            $scopes = $matched;
        }
        if (!$scopes) {
            $result['message'] = 'No active Factor grant covers this application for the selected brand and branch.';
            return $result;
        }
        if (count($scopes) > 1) {
            $result['needs_choice'] = true;
            $result['message'] = 'Choose the branch to open.';
            $result['scopes'] = $scopes;
            return $result;
        }
        $scope = $scopes[0];
        $result['allowed'] = true;
        $result['message'] = 'Module access granted.';
        $result['route'] = $route;
        $result['module_key'] = (string) $scope['module_key'];
        $result['brand_id'] = (string) $scope['brand_id'];
        $result['branch_id'] = (string) $scope['branch_id'];
        $result['brand_name'] = (string) $scope['brand_name'];
        $result['branch_name'] = (string) $scope['branch_name'];
        $result['access_level'] = (string) $scope['access_level'];
        $result['scopes'] = array($scope);
        return $result;
    }

    /**
     * @param int $userId
     * @param string $email
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    public function check($userId, $email, $brandId, $branchId, $moduleKey)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        if ($this->isAllBranches($branchId)) {
            $branchId = '';
        }
        $moduleKey = $this->normalizeKey($moduleKey);
        $result = $this->blank($userId, $brandId, $branchId, $moduleKey);

        if ($userId <= 0 || $moduleKey === '') {
            $result['denial_reason'] = 'access_denied_factor_user_not_registered';
            $result['message'] = 'A signed-in Factor user, brand, and module are required.';
            return $result;
        }

        // Static URL open: discover brand/branch like HRMS when the request omits them.
        if ($brandId === '') {
            $resolved = $this->resolveOpen($userId, array($moduleKey), '', $branchId);
            if (empty($resolved['brand_id'])) {
                $result['denial_reason'] = 'access_denied_module_grant_missing';
                $result['message'] = 'No active Factor grant covers this application.';
                return $result;
            }
            $brandId = (string) $resolved['brand_id'];
            if ($branchId === '') {
                $branchId = (string) ($resolved['branch_id'] ?? '');
            }
            $result['brand_id'] = $brandId;
            $result['branch_id'] = $branchId;
        }

        $person = $this->person($userId, $email);
        if (empty($person['ok'])) {
            $result['denial_reason'] = (string) $person['denial_reason'];
            $result['message'] = (string) $person['message'];
            return $result;
        }
        $result['user_id'] = (int) $person['id'];

        $brand = $this->findBrand($brandId);
        if (empty($brand['id'])) {
            $result['denial_reason'] = 'access_denied_factor_brand_membership_missing';
            $result['message'] = 'Factor brand membership missing.';
            return $result;
        }
        $brandCode = strtoupper(trim((string) ($brand['brand_id'] ?? '')));
        if ($brandCode === '') {
            $brandCode = $brandId;
        }
        $result['brand_id'] = $brandCode;
        $result['brand_name'] = (string) ($brand['name'] ?? $brandCode);
        $brandId = $brandCode;

        if ($branchId !== '') {
            $branch = $this->one(
                'SELECT id, branch_name, status FROM branches WHERE brand_id = ? AND (id = ? OR branch_code = ?) LIMIT 1',
                array($brandId, $branchId, $branchId)
            );
            if (empty($branch['id']) || strtolower((string) ($branch['status'] ?? 'active')) === 'inactive') {
                $result['denial_reason'] = 'access_denied_factor_branch_mismatch';
                $result['message'] = 'Factor branch authorization mismatch.';
                return $result;
            }
            $branchId = (string) $branch['id'];
            $result['branch_id'] = $branchId;
        } else {
            // Company-wide membership still needs a concrete operative branch.
            $candidates = $this->concreteBranchesForMembership($brandId, 'all');
            if (!$candidates) {
                $result['denial_reason'] = 'access_denied_factor_branch_mismatch';
                $result['message'] = 'No active Factor branch is available for this brand.';
                return $result;
            }
            $branchId = (string) ($candidates[0]['id'] ?? '');
            $result['branch_id'] = $branchId;
        }

        $grant = (new \App\Services\Factor\FactorModuleAccessService())->check($userId, $brandId, $branchId, $moduleKey);
        if (empty($grant['allowed'])) {
            $result['denial_reason'] = (string) ($grant['denial_reason'] ?? 'access_denied_module_grant_missing');
            $result['message'] = (string) ($grant['message'] ?? 'No module grant exists for this user, brand, and module.');
            if (isset($grant['access']) && is_array($grant['access'])) {
                $result['access'] = $grant['access'];
            }
            return $result;
        }
        $access = isset($grant['access']) && is_array($grant['access']) ? $grant['access'] : array();
        $result['allowed'] = true;
        $result['message'] = (string) ($grant['message'] ?? 'Module access granted.');
        $result['module_key'] = (string) ($grant['module_key'] ?? $moduleKey);
        $result['brand_id'] = (string) ($grant['brand_id'] ?? $brandId);
        $result['branch_id'] = (string) ($grant['branch_id'] ?? $branchId);
        $result['access_level'] = strtolower((string) ($access['access_level'] ?? 'viewer'));
        $result['access'] = $access;
        return $result;
    }

    /**
     * @param int $userId
     * @param string $email
     * @return array
     */
    protected function person($userId, $email)
    {
        $userId = (int) $userId;
        $email = strtolower(trim((string) $email));
        $row = $this->one(
            'SELECT id, email, status, disable_login, deleted FROM users WHERE id = ? AND deleted = 0 LIMIT 1',
            array($userId)
        );
        if (empty($row['id'])) {
            return array(
                'ok' => false,
                'denial_reason' => 'access_denied_factor_user_not_registered',
                'message' => 'Factor user is not registered.',
            );
        }
        if ($email !== '' && strtolower(trim((string) ($row['email'] ?? ''))) !== $email) {
            return array(
                'ok' => false,
                'denial_reason' => 'access_denied_factor_user_not_registered',
                'message' => 'Factor identity does not match the requested user.',
            );
        }
        $active = strtolower(trim((string) ($row['status'] ?? ''))) === 'active' && empty($row['disable_login']);
        if (!$active) {
            return array(
                'ok' => false,
                'denial_reason' => 'access_denied_factor_user_not_verified',
                'message' => 'Factor user is not verified/active.',
            );
        }
        return array('ok' => true, 'id' => (int) $row['id'], 'denial_reason' => '', 'message' => '');
    }

    /**
     * @param string $brandId
     * @return array
     */
    protected function findBrand($brandId)
    {
        $brandId = strtoupper(trim((string) $brandId));
        if ($brandId === '') {
            return array();
        }
        if (ctype_digit($brandId)) {
            return $this->one(
                'SELECT id, brand_id, name, current_owner_user_id, current_owner_grid_id, user_id, status FROM brands WHERE id = ? LIMIT 1',
                array((int) $brandId)
            );
        }
        return $this->one(
            'SELECT id, brand_id, name, current_owner_user_id, current_owner_grid_id, user_id, status FROM brands WHERE brand_id = ? LIMIT 1',
            array($brandId)
        );
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $moduleKey
     * @param string $branchId
     * @return array
     */
    protected function matchGrant($userId, $brandId, $moduleKey, $branchId)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $moduleKey = $this->normalizeKey($moduleKey);
        $branchId = trim((string) $branchId);

        // Overlay may only suspend/remove; it is not the positive grant source.
        if ($this->overlayBlocks($userId, $brandId, $moduleKey)) {
            return array(
                'id' => 0,
                'user_id' => $userId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'module_key' => $moduleKey,
                'access_status' => 'removed',
                'access_level' => '',
            );
        }

        $grid = $this->storedGrid($userId);
        if ($grid === '') {
            return array();
        }
        $rows = $this->rows(
            'SELECT id, user_id, brand_id, branch_id, access_status, module_access
             FROM access
             WHERE grid_id = ? AND brand_id = ?
             ORDER BY id ASC',
            array($grid, $brandId)
        );
        $exact = null;
        $company = null;
        $otherBranch = null;
        foreach ($rows as $row) {
            if (strtolower((string) ($row['access_status'] ?? '')) !== 'active') {
                continue;
            }
            $modules = $this->decodeModuleAccess($row['module_access'] ?? '');
            if (!in_array($moduleKey, $modules, true)) {
                continue;
            }
            $rowBranch = trim((string) ($row['branch_id'] ?? ''));
            $synthetic = array(
                'id' => (int) ($row['id'] ?? 0),
                'user_id' => $userId,
                'brand_id' => $brandId,
                'branch_id' => $rowBranch,
                'module_key' => $moduleKey,
                'access_status' => 'active',
                'access_level' => $this->resolveAccessLevel($userId, $brandId, $branchId !== '' ? $branchId : $rowBranch, $moduleKey),
            );
            if ($branchId !== '' && FactorBranchScope::containsBranch($rowBranch, $branchId)) {
                $exact = $this->preferActive($exact, $synthetic);
                continue;
            }
            if (FactorBranchScope::isLegacyCompanyWideToken($rowBranch)) {
                $company = $this->preferActive($company, $synthetic);
                continue;
            }
            $otherBranch = $synthetic;
        }
        if ($branchId !== '') {
            if (!empty($exact['id'])) {
                return $exact;
            }
            if (!empty($company['id'])) {
                $company['branch_id'] = $branchId;
                return $company;
            }
            if (!empty($otherBranch['id'])) {
                $otherBranch['branch_mismatch'] = true;
                return $otherBranch;
            }
            return array();
        }
        if (!empty($company['id'])) {
            return $company;
        }
        if (!empty($otherBranch['id'])) {
            return $otherBranch;
        }
        return array();
    }

    /**
     * @param mixed $json
     * @return string[]
     */
    protected function decodeModuleAccess($json)
    {
        $decoded = json_decode((string) $json, true);
        $out = array();
        if (!is_array($decoded)) {
            return $out;
        }
        foreach ($decoded as $mk) {
            $mk = FactorModuleKeys::canonicalize($mk);
            if ($mk !== '' && !in_array($mk, $out, true)) {
                $out[] = $mk;
            }
        }
        return $out;
    }

    /**
     * @param mixed $storedBranch
     * @return array<int,array<string,mixed>>
     */
    protected function concreteBranchesForMembership($brandId, $storedBranch)
    {
        $brandId = strtoupper(trim((string) $brandId));
        $storedBranch = trim((string) $storedBranch);
        if ($brandId === '') {
            return array();
        }
        if (FactorBranchScope::isLegacyCompanyWideToken($storedBranch)) {
            return $this->rows(
                "SELECT id, branch_name, status, is_head_office
                 FROM branches
                 WHERE brand_id = ? AND status = 'active'
                 ORDER BY is_head_office DESC, branch_name ASC",
                array($brandId)
            );
        }
        $out = array();
        foreach (FactorBranchScope::decodeList($storedBranch) as $branchId) {
            $row = $this->one(
                "SELECT id, branch_name, status, is_head_office
                 FROM branches
                 WHERE brand_id = ? AND id = ? AND status = 'active'
                 LIMIT 1",
                array($brandId, $branchId)
            );
            if (!empty($row['id'])) {
                $out[] = $row;
            }
        }
        return $out;
    }

    /**
     * @return bool
     */
    protected function overlayBlocks($userId, $brandId, $moduleKey)
    {
        $grid = $this->storedGrid($userId);
        if ($grid === '') {
            return true;
        }
        $row = $this->one(
            "SELECT access_status FROM user_module_access
             WHERE grid_id = ? AND brand_id = ? AND module_key = ?
             ORDER BY
                CASE
                    WHEN LOWER(TRIM(access_status)) IN ('suspended','removed','inactive') THEN 0
                    ELSE 1
                END,
                id DESC
             LIMIT 1",
            array($grid, strtoupper(trim((string) $brandId)), $this->normalizeKey($moduleKey))
        );
        if (empty($row)) {
            return false;
        }
        $status = strtolower(trim((string) ($row['access_status'] ?? '')));
        return in_array($status, array('suspended', 'removed', 'inactive'), true);
    }

    /**
     * @return string
     */
    protected function resolveAccessLevel($userId, $brandId, $branchId, $moduleKey)
    {
        $grid = $this->storedGrid($userId);
        if ($grid === '') {
            return '';
        }
        $brand = $this->findBrand($brandId);
        $ownerGrid = \App\Services\Factor\FactorGridIdentity::clean($brand['current_owner_grid_id'] ?? '');
        if (!empty($brand['id']) && $ownerGrid !== '' && strcmp($ownerGrid, $grid) === 0) {
            return 'owner';
        }
        $branchId = trim((string) $branchId);
        // Prefer exact branch level when present; otherwise any active overlay level.
        $rows = $this->rows(
            "SELECT access_level, branch_id FROM user_module_access
             WHERE grid_id = ? AND brand_id = ? AND module_key = ?
               AND access_status = 'active'
             ORDER BY id DESC",
            array($grid, strtoupper(trim((string) $brandId)), $this->normalizeKey($moduleKey))
        );
        $fallback = '';
        foreach ($rows as $overlay) {
            $level = strtolower(trim((string) ($overlay['access_level'] ?? '')));
            if (!in_array($level, array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted', 'employee'), true)) {
                continue;
            }
            $overlayBranch = trim((string) ($overlay['branch_id'] ?? ''));
            if ($branchId !== '' && FactorBranchScope::containsBranch($overlayBranch, $branchId)) {
                return $level;
            }
            if (FactorBranchScope::isLegacyCompanyWideToken($overlayBranch) && $fallback === '') {
                $fallback = $level;
            }
            if ($fallback === '') {
                $fallback = $level;
            }
        }
        return $fallback !== '' ? $fallback : 'operator';
    }

    /**
     * @param array|null $current
     * @param array $row
     * @return array
     */
    protected function preferActive($current, array $row)
    {
        if (empty($current['id'])) {
            return $row;
        }
        $currentActive = strtolower((string) ($current['access_status'] ?? '')) === 'active';
        $rowActive = strtolower((string) ($row['access_status'] ?? '')) === 'active';
        if (!$currentActive && $rowActive) {
            return $row;
        }
        return $current;
    }

    /**
     * @param string $brandId
     * @param string $moduleKey
     * @param string $branchId
     * @return bool
     */
    protected function brandEntitled($brandId, $moduleKey, $branchId)
    {
        $brandId = strtoupper(trim((string) $brandId));
        $moduleKey = $this->normalizeKey($moduleKey);
        $branchId = trim((string) $branchId);
        if ($brandId === '' || $moduleKey === '') {
            return false;
        }
        $rows = $this->rows(
            'SELECT branch_id, module_plan_status
             FROM subscriptions
             WHERE brand_id = ?
               AND (expires_at IS NULL OR expires_at >= ?)',
            array($brandId, date('Y-m-d H:i:s'))
        );
        $exact = false;
        $brandWide = false;
        foreach ($rows as $row) {
            if (!$this->planHasActiveModule($row['module_plan_status'] ?? '[]', $moduleKey)) {
                continue;
            }
            $rowBranch = $row['branch_id'] ?? '';
            if ($branchId !== '' && !FactorBranchScope::subscriptionCoversBranch($rowBranch, $branchId)) {
                continue;
            }
            if (FactorBranchScope::isLegacyCompanyWideToken($rowBranch)) {
                $brandWide = true;
                continue;
            }
            if ($branchId !== '' && FactorBranchScope::containsBranch($rowBranch, $branchId)) {
                $exact = true;
            }
        }
        if ($branchId !== '' && $exact) {
            return true;
        }
        return $brandWide;
    }

    /**
     * @param mixed $value
     * @return bool
     */
    protected function isAllBranches($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, array('', '0', 'all', 'all_branches', 'all branches', 'company', 'company-wide', 'company_wide'), true);
    }

    /**
     * @param mixed $raw
     * @param string $moduleKey
     * @return bool
     */
    protected function planHasActiveModule($raw, $moduleKey)
    {
        if (is_array($raw)) {
            $entries = $raw;
        } else {
            $text = trim((string) $raw);
            if ($text === '' || $text === 'null') {
                return false;
            }
            $entries = json_decode($text, true);
        }
        if (!is_array($entries) || !$entries) {
            return false;
        }
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $key = $this->normalizeKey($entry['module_key'] ?? '');
            $status = strtolower(trim((string) ($entry['status'] ?? '')));
            if ($key === $moduleKey && in_array($status, array('active', 'trial'), true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param string $brandId
     * @param string $branchId
     * @return string
     */
    protected function branchName($brandId, $branchId)
    {
        $row = $this->one(
            'SELECT branch_name FROM branches WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $branchId)
        );
        return (string) ($row['branch_name'] ?? '');
    }

    /**
     * @param array $row
     * @return array
     */
    protected function publicGrant(array $row)
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'user_id' => (int) ($row['user_id'] ?? 0),
            'brand_id' => (string) ($row['brand_id'] ?? ''),
            'branch_id' => trim((string) ($row['branch_id'] ?? '')),
            'module_key' => $this->normalizeKey($row['module_key'] ?? ''),
            'access_status' => (string) ($row['access_status'] ?? ''),
            'access_level' => (string) ($row['access_level'] ?? ''),
        );
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    protected function blank($userId, $brandId, $branchId, $moduleKey)
    {
        return array(
            'allowed' => false,
            'denial_reason' => '',
            'message' => '',
            'user_id' => (int) $userId,
            'brand_id' => strtoupper(trim((string) $brandId)),
            'branch_id' => trim((string) $branchId),
            'brand_name' => '',
            'access_level' => '',
            'module_key' => $this->normalizeKey($moduleKey),
            'access' => null,
        );
    }

    /**
     * @param string $sql
     * @param array $params
     * @return array<int, array<string, mixed>>
     */
    /**
     * @param int $userId
     * @return string
     */
    protected function storedGrid($userId)
    {
        return \App\Services\Factor\FactorGridIdentity::clean(
            \App\Services\Factor\FactorActorGrid::forUserId($userId)
        );
    }

    protected function rows($sql, array $params)
    {
        $stmt = $this->prepare($sql, $params);
        if (!$stmt) {
            return array();
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = array();
        while ($res && ($row = $res->fetch_assoc())) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    /**
     * @param string $sql
     * @param array $params
     * @return array
     */
    protected function one($sql, array $params)
    {
        $stmt = $this->prepare($sql, $params);
        if (!$stmt) {
            return array();
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
        return is_array($row) ? $row : array();
    }

    /**
     * @param string $sql
     * @param array $params
     * @return \mysqli_stmt|null
     */
    protected function prepare($sql, array $params)
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }
        if (!$params) {
            return $stmt;
        }
        $types = '';
        $refs = array();
        foreach ($params as $i => $value) {
            $types .= is_int($value) ? 'i' : 's';
            $params[$i] = $value;
            $refs[] = &$params[$i];
        }
        array_unshift($refs, $types);
        call_user_func_array(array($stmt, 'bind_param'), $refs);
        return $stmt;
    }

    /**
     * @param string $key
     * @return string
     */
    protected function normalizeKey($key)
    {
        return FactorModuleKeys::canonicalize($key);
    }
}
