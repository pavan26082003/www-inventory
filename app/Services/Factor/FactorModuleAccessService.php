<?php

namespace App\Services\Factor;

use App\Services\Factor\FactorConnection;

/**
 * Universal Factor module door for Inventory, HRMS, and every other module.
 * Entry is a verified Factor user, an active user_module_access row, and an
 * active subscription for that brand and module. This service does not read
 * or write the Factor access membership table.
 * PHP 7.4.33 compatible.
 */
class FactorModuleAccessService
{
    /** @var FactorIdentityVerificationService */
    protected $identity;
    /** @var FactorMembershipVerificationService */
    protected $membership;

    public function __construct(
        FactorIdentityVerificationService $identity = null,
        FactorMembershipVerificationService $membership = null
    ) {
        $this->identity = $identity ?: new FactorIdentityVerificationService();
        $this->membership = $membership ?: new FactorMembershipVerificationService();
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    public function check($userId, $brandId, $branchId, $moduleKey)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $moduleKey = FactorModuleKeys::canonicalize($moduleKey);

        $result = array(
            'allowed' => false,
            'denial_reason' => '',
            'message' => '',
            'user_id' => $userId,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'module_key' => $moduleKey,
            'access' => null,
            'checks' => array(
                'identity' => false,
                'membership' => false,
                'branch' => false,
                'grant' => false,
                'entitlement' => false,
            ),
        );

        if ($userId <= 0 || $brandId === '' || $moduleKey === '') {
            $result['denial_reason'] = 'access_denied_factor_user_not_registered';
            $result['message'] = 'GRID ID, brand_id and module_key are required.';
            return $result;
        }

        $grid = $this->storedGrid($userId);
        if ($grid === '') {
            $result['denial_reason'] = 'access_denied_grid_required';
            $result['message'] = 'This account has no GRID ID. Access is blocked.';
            return $result;
        }
        $result['grid_id'] = $grid;

        $identity = $this->identity->lookup(0, '', $grid);
        $result['user_id'] = (int) ($identity['user_id'] ?? $userId);
        if (empty($identity['exists'])) {
            $result['denial_reason'] = 'access_denied_factor_user_not_registered';
            $result['message'] = (string) ($identity['message'] ?? 'Factor user is not registered.');
            return $result;
        }
        if (empty($identity['usable']) && empty($identity['is_active'])) {
            $result['denial_reason'] = 'access_denied_factor_user_not_verified';
            $result['message'] = 'Factor user is not verified/active.';
            return $result;
        }
        $result['checks']['identity'] = true;
        $result['checks']['membership'] = true;

        if ($branchId !== '' && !$this->isAllBranches($branchId)) {
            if (empty($this->oneBranch($brandId, $branchId))) {
                $result['denial_reason'] = 'access_denied_factor_branch_mismatch';
                $result['message'] = 'Factor branch is not an active branch of this brand.';
                return $result;
            }
        }
        $result['checks']['branch'] = true;

        $grant = $this->matchGrant($grid, $brandId, $moduleKey, $branchId);
        if (empty($grant['id']) || !empty($grant['branch_mismatch'])) {
            $result['denial_reason'] = !empty($grant['branch_mismatch'])
                ? 'access_denied_module_branch_mismatch'
                : 'access_denied_module_grant_missing';
            $result['message'] = !empty($grant['branch_mismatch'])
                ? 'Module grant does not cover this branch.'
                : 'No module grant exists for this user, brand, and module.';
            if (!empty($grant['id'])) {
                $result['access'] = $this->publicGrant($grant);
            }
            return $result;
        }
        $status = strtolower((string) ($grant['access_status'] ?? ''));
        $result['access'] = $this->publicGrant($grant);
        $result['branch_id'] = $branchId !== '' ? $branchId : trim((string) ($grant['branch_id'] ?? ''));
        if ($status !== 'active') {
            $result['denial_reason'] = 'access_denied_module_grant_inactive';
            $result['message'] = 'Module grant is ' . ($status !== '' ? $status : 'inactive') . '.';
            return $result;
        }
        $result['checks']['grant'] = true;

        $coverBranch = $branchId !== '' ? $branchId : '';
        if ($coverBranch === '') {
            $decoded = FactorBranchScope::decodeList($grant['branch_id'] ?? '');
            $coverBranch = isset($decoded[0]) ? (string) $decoded[0] : '';
        }
        if ($coverBranch === '' || !$this->brandEntitled($brandId, $moduleKey, $coverBranch)) {
            $result['denial_reason'] = 'access_denied_brand_entitlement_missing';
            $result['message'] = 'Brand is not entitled to this module.';
            return $result;
        }
        $result['checks']['entitlement'] = true;
        $result['allowed'] = true;
        $result['message'] = 'Module access granted.';
        return $result;
    }

    /**
     * Active grants that pass identity, membership, branch, grant, and entitlement.
     *
     * @param int $userId
     * @return array<int, array<string, mixed>>
     */
    public function listAuthorized($userId)
    {
        $userId = (int) $userId;
        $modules = array();
        if ($userId <= 0) {
            return $modules;
        }
        $grid = $this->storedGrid($userId);
        if ($grid === '') {
            return $modules;
        }
        foreach ($this->fetchGrantRows($grid, '', '') as $row) {
            $brandId = strtoupper(trim((string) ($row['brand_id'] ?? '')));
            $branchId = trim((string) ($row['branch_id'] ?? ''));
            $moduleKey = $this->normalizeKey($row['module_key'] ?? '');
            if ($brandId === '' || $moduleKey === '') {
                continue;
            }
            if (strtolower((string) ($row['access_status'] ?? '')) !== 'active') {
                continue;
            }
            $decision = $this->check($userId, $brandId, $branchId, $moduleKey);
            if (empty($decision['allowed'])) {
                continue;
            }
            $modules[] = array(
                'module_key' => $moduleKey,
                'access_level' => (string) ($row['access_level'] ?? ''),
                'access_status' => 'active',
                'brand_id' => (string) ($decision['brand_id'] ?? $brandId),
                'brand_code' => (string) ($row['brand_code'] ?? $brandId),
                'brand_numeric_id' => (string) ($row['brand_numeric_id'] ?? ''),
                'brand_name' => (string) ($row['brand_name'] ?? ''),
                'branch_id' => (string) ($decision['branch_id'] ?? $branchId),
                'grant_id' => (int) ($row['id'] ?? 0),
            );
        }
        return $modules;
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @return array<int, array<string, mixed>>
     */
    public function listGrants($userId, $brandId = '', $verifiedRead = false)
    {
        $out = array();
        $grid = $this->storedGrid((int) $userId);
        if ($grid === '') {
            return $out;
        }
        foreach ($this->fetchGrantRows($grid, $brandId, '', $verifiedRead) as $row) {
            $out[] = $this->publicGrant($row);
        }
        return $out;
    }

    /**
     * mysqli bind_param needs references. PHP 7.4 compatible.
     *
     * @param \mysqli_stmt $stmt
     * @param string $types
     * @param array $params
     * @return void
     */
    protected function bind($stmt, $types, array $params)
    {
        $refs = array($types);
        foreach ($params as $i => $value) {
            $params[$i] = $value;
            $refs[] = &$params[$i];
        }
        call_user_func_array(array($stmt, 'bind_param'), $refs);
    }

    /**
     * @param string $key
     * @return string
     */
    protected function normalizeKey($key)
    {
        return FactorModuleKeys::canonicalize($key);
    }

    /**
     * @param int $userId
     * @param string $brandId
     * @param string $moduleKey
     * @param string $branchId
     * @return array
     */
    protected function matchGrant($gridId, $brandId, $moduleKey, $branchId)
    {
        $rows = $this->fetchGrantRows($gridId, $brandId, $moduleKey);
        $branchKey = FactorBranchId::normalize($branchId);
        $exact = null;
        $anyActive = null;
        $otherBranch = null;
        foreach ($rows as $row) {
            $stored = $row['branch_id'] ?? '';
            if ($branchKey !== '') {
                if (FactorBranchScope::containsBranch($stored, $branchKey)) {
                    $exact = $this->preferActive($exact, $row);
                    continue;
                }
                if (!empty($row['id'])) {
                    $otherBranch = $row;
                }
                continue;
            }
            $anyActive = $this->preferActive($anyActive, $row);
        }
        if ($branchKey !== '') {
            if (!empty($exact['id'])) {
                return $exact;
            }
            if (!empty($otherBranch['id'])) {
                $otherBranch['branch_mismatch'] = true;
                return $otherBranch;
            }
            return array();
        }
        return is_array($anyActive) ? $anyActive : array();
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
     * @param int $userId
     * @param string $brandId
     * @param string $moduleKey
     * @return array<int, array<string, mixed>>
     */
    protected function fetchGrantRows($gridId, $brandId, $moduleKey, $verifiedRead = false)
    {
        $gridId = FactorGridIdentity::clean($gridId);
        $brandId = strtoupper(trim((string) $brandId));
        $lookupKeys = FactorModuleKeys::grantLookupKeys($moduleKey);
        $rows = array();
        if ($gridId === '') {
            return $rows;
        }
        $db = FactorConnection::mysqli();
        $sql = "SELECT r.id, r.user_id, r.grid_id, r.brand_id, r.branch_id, r.module_key, r.access_status, r.access_level,
                       b.id AS brand_numeric_id, b.brand_id AS brand_code, b.name AS brand_name, b.status AS brand_status
                FROM user_module_access r
                LEFT JOIN brands b ON b.brand_id = r.brand_id
                WHERE r.grid_id = ?";
        $types = 's';
        $params = array($gridId);
        if ($brandId !== '') {
            $sql .= ' AND r.brand_id = ?';
            $types .= 's';
            $params[] = $brandId;
        }
        if ($lookupKeys) {
            $placeholders = implode(',', array_fill(0, count($lookupKeys), '?'));
            $sql .= ' AND r.module_key IN (' . $placeholders . ')';
            foreach ($lookupKeys as $lookupKey) {
                $types .= 's';
                $params[] = $lookupKey;
            }
        }
        $sql .= ' ORDER BY r.id ASC';
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            if ($verifiedRead) { throw new \RuntimeException('Factor grant read unavailable.'); }
            return $rows;
        }
        try {
            $this->bind($stmt, $types, $params);
            if (!$stmt->execute()) {
                if ($verifiedRead) { throw new \RuntimeException('Factor grant read unavailable.'); }
                return $rows;
            }
            $res = $stmt->get_result();
            if (!$res) {
                if ($verifiedRead) { throw new \RuntimeException('Factor grant result unavailable.'); }
                return $rows;
            }
            while (($row = $res->fetch_assoc()) !== null && $row !== false) { $rows[] = $row; }
            if ($verifiedRead && $row === false) { throw new \RuntimeException('Factor grant result incomplete.'); }
            return $rows;
        } finally { $stmt->close(); }
    }

    /**
     * Same rule as ControlCenterModel::findActiveModuleSubscription.
     * subscriptions.module_plan_status lists entitled modules. An empty list
     * does not entitle every module. branch_id "all" covers every branch.
     *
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
        $db = FactorConnection::mysqli();
        $stmt = $db->prepare(
            'SELECT branch_id, expires_at, module_plan_status
             FROM subscriptions
             WHERE brand_id = ?'
        );
        if (!$stmt) {
            return false;
        }
        $this->bind($stmt, 's', array($brandId));
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = array();
        while ($res && ($row = $res->fetch_assoc())) {
            $rows[] = $row;
        }
        $stmt->close();

        $branchEntry = null;
        $branchExpires = '';
        $companyEntry = null;
        $companyExpires = '';
        foreach ($rows as $row) {
            $storedBranch = $row['branch_id'] ?? '';
            if ($branchId !== '' && !FactorBranchScope::subscriptionCoversBranch($storedBranch, $branchId)) {
                continue;
            }
            $companyWide = FactorBranchScope::isLegacyCompanyWideToken($storedBranch);
            $exact = $branchId !== '' && FactorBranchScope::containsBranch($storedBranch, $branchId)
                && !$companyWide;
            if (!$companyWide && $branchId !== '' && !$exact) {
                continue;
            }
            $entry = $this->planEntry($row['module_plan_status'] ?? '', $moduleKey);
            if ($entry === null) {
                continue;
            }
            if ($exact) {
                $branchEntry = $entry;
                $branchExpires = (string) ($row['expires_at'] ?? '');
            } elseif ($companyEntry === null) {
                $companyEntry = $entry;
                $companyExpires = (string) ($row['expires_at'] ?? '');
            }
        }
        if ($branchEntry !== null) {
            return $this->planEntryAllows($branchEntry, $branchExpires);
        }
        if ($companyEntry !== null) {
            return $this->planEntryAllows($companyEntry, $companyExpires);
        }
        return false;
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
     * Create or refresh one Factor grant. The actor must be the brand owner
     * or a Control Center master user. A service key is not an actor.
     *
     * @param int $actorUserId
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @param string $accessLevel
     * @return array
     */
    public function grantModule($actorUserId, $userId, $brandId, $branchId, $moduleKey, $accessLevel = 'viewer')
    {
        $saved = $this->grant($actorUserId, $userId, $brandId, $branchId, $moduleKey, $accessLevel);
        return array(
            'success' => !empty($saved['ok']),
            'message' => (string) ($saved['message'] ?? ''),
            'user_id' => (int) $userId,
            'access_level' => (string) ($saved['access_level'] ?? ''),
        );
    }

    /**
     * @param int $actorUserId
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return array
     */
    public function revokeModule($actorUserId, $userId, $brandId, $branchId, $moduleKey)
    {
        $saved = $this->revoke($actorUserId, $userId, $brandId, $branchId, $moduleKey);
        return array(
            'success' => !empty($saved['ok']),
            'message' => (string) ($saved['message'] ?? ''),
            'updated' => !empty($saved['ok']) ? 1 : 0,
        );
    }

    /**
     * @return array<string,mixed> Empty when this user cannot open the module on the branch.
     */
    public function allow($userId, $brandId, $branchId, $moduleKey)
    {
        $decision = $this->check($userId, $brandId, $branchId, $moduleKey);
        if (empty($decision['allowed'])) {
            return array();
        }
        $access = isset($decision['access']) && is_array($decision['access']) ? $decision['access'] : array();
        return array(
            'allowed' => true,
            'id' => (int) ($access['id'] ?? 0),
            'user_id' => (int) $userId,
            'brand_id' => (string) ($decision['brand_id'] ?? $brandId),
            'branch_id' => (string) ($decision['branch_id'] ?? $branchId),
            'module_key' => $this->normalizeKey($moduleKey),
            'access_status' => 'active',
            'access_level' => (string) ($access['access_level'] ?? 'viewer'),
            'source' => 'user_module_access',
            'reason_code' => 'ACCESS_GRANTED',
            'subscription_status' => 'active',
        );
    }

    /**
     * Brands and branches this user may open for one module.
     *
     * @return array<int,array<string,mixed>>
     */
    public function contexts($userId, $moduleKey)
    {
        $userId = (int) $userId;
        $moduleKey = $this->normalizeKey($moduleKey);
        $grid = $this->storedGrid($userId);
        if ($grid === '' || $moduleKey === '') {
            return array();
        }
        $contexts = array();
        $seen = array();
        foreach ($this->fetchGrantRows($grid, '', $moduleKey) as $row) {
            if (strtolower((string) ($row['access_status'] ?? '')) !== 'active') {
                continue;
            }
            $brandId = strtoupper(trim((string) ($row['brand_id'] ?? '')));
            if ($brandId === '' || strtolower((string) ($row['brand_status'] ?? '')) !== 'active') {
                continue;
            }
            $storedBranch = $row['branch_id'] ?? '';
            $branches = $this->branchesFromStoredScope($brandId, $storedBranch);
            $level = $this->cleanLevel($row['access_level'] ?? '');
            foreach ($branches as $branch) {
                $branchId = trim((string) ($branch['id'] ?? ''));
                if ($branchId === '' || !$this->subscribed($brandId, $branchId, $moduleKey)) {
                    continue;
                }
                $key = $brandId . ':' . $branchId;
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $contexts[] = array(
                    'brand_id' => $brandId,
                    'canonical_brand_id' => $brandId,
                    'branch_id' => $branchId,
                    'brand_name' => (string) ($row['brand_name'] ?? $brandId),
                    'brand_code' => $brandId,
                    'logo_path' => '',
                    'logo_url' => '',
                    'branch_name' => (string) ($branch['branch_name'] ?? $branchId),
                    'branch_code' => (string) ($branch['branch_code'] ?? ''),
                    'access_level' => $level,
                    'access_status' => 'active',
                    'can_access' => 1,
                    'is_default' => empty($contexts) ? 1 : 0,
                    'module_key' => $moduleKey,
                );
            }
        }
        return $contexts;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function usersForBranch($brandId, $branchId, $moduleKey)
    {
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $moduleKey = $this->normalizeKey($moduleKey);
        if ($brandId === '' || $branchId === '' || $moduleKey === '' || !$this->subscribed($brandId, $branchId, $moduleKey)) {
            return array();
        }
        $db = FactorConnection::mysqli();
        $sql = "SELECT DISTINCT u.id,
                       COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,''))), ''), u.email, CONCAT('User #', u.id)) AS display_name,
                       u.email,
                       u.phone,
                       r.branch_id AS grant_branch_scope
                FROM user_module_access r
                INNER JOIN users u ON u.grid_id = r.grid_id
                WHERE r.brand_id = ?
                  AND r.module_key = ?
                  AND r.access_status = 'active'
                  AND r.grid_id IS NOT NULL AND TRIM(r.grid_id) <> ''
                  AND u.status = 'active'
                ORDER BY display_name ASC, u.id ASC";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return array();
        }
        $this->bind($stmt, 'ss', array($brandId, $moduleKey));
        if (!$stmt->execute()) {
            $stmt->close();
            return array();
        }
        $result = $stmt->get_result();
        $rows = array();
        while ($result && ($row = $result->fetch_assoc())) {
            if (!FactorBranchScope::containsBranch($row['grant_branch_scope'] ?? '', $branchId)) {
                continue;
            }
            $row['branch_id'] = $branchId;
            unset($row['grant_branch_scope']);
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }

    /**
     * A branch plan that names the module is final. Otherwise the company-wide plan is used.
     */
    public function subscribed($brandId, $branchId, $moduleKey)
    {
        return $this->brandEntitled($brandId, $moduleKey, $branchId);
    }

    /**
     * @return bool
     */
    public function mayManage($actorId, $brandId, $branchId, $moduleKey)
    {
        $grant = $this->allow($actorId, $brandId, $branchId, $moduleKey);
        if (empty($grant['allowed'])) {
            return false;
        }
        $level = strtolower((string) ($grant['access_level'] ?? ''));
        if (in_array($level, array('owner', 'admin'), true)) {
            return true;
        }
        // HRMS login grants can be made by HR or a Manager who already has this branch.
        // Other modules stay limited to owner and admin.
        if ($this->normalizeKey($moduleKey) !== 'hrms') {
            return false;
        }
        if (in_array($level, array('manager', 'hr'), true)) {
            return true;
        }
        return $this->actorHasHrmsStaffRole($actorId, $brandId, $branchId);
    }

    /**
     * Active HRMS HR or Manager role for this Factor user on the company.
     * A role tied to one branch does not grant another branch.
     */
    protected function actorHasHrmsStaffRole($actorId, $brandId, $branchId)
    {
        $actorId = (int) $actorId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        if ($actorId <= 0 || $brandId === '') {
            return false;
        }
        $db = FactorConnection::mysqli();
        $sql = "SELECT 1
                FROM hrms_db.hrms_users u
                INNER JOIN hrms_db.hrms_user_roles ur
                    ON ur.user_id = u.id AND ur.brand_id = u.brand_id AND ur.status = 'active'
                INNER JOIN hrms_db.hrms_roles r
                    ON r.id = ur.role_id AND r.status = 'active'
                WHERE u.factor_user_id = ? AND UPPER(u.brand_id) = ? AND u.status = 'active'
                  AND LOWER(r.role_key) IN ('hr', 'hr_admin', 'hr_manager', 'human_resources', 'hrms_admin', 'manager')
                  AND (
                        ur.branch_id IS NULL OR TRIM(ur.branch_id) = ''
                     OR ur.branch_id = ?
                     OR LOWER(TRIM(ur.branch_id)) IN ('all', 'all branches', 'all_branches', 'company', 'company-wide', 'company_wide')
                  )
                LIMIT 1";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $this->bind($stmt, 'iss', array($actorId, $brandId, $branchId));
        if (!$stmt->execute()) {
            $stmt->close();
            return false;
        }
        $result = $stmt->get_result();
        $found = $result && $result->fetch_row();
        $stmt->close();
        return !empty($found);
    }

    /**
     * @return array{ok:bool,message:string,access_level:string}
     */
    public function grant($actorId, $userId, $brandId, $branchId, $moduleKey, $level = 'viewer')
    {
        $actorId = (int) $actorId;
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $moduleKey = $this->normalizeKey($moduleKey);
        $level = $this->cleanLevel($level);
        $branchKey = FactorBranchId::normalize($branchId);
        $allBranches = $this->isAllBranches($branchId) || FactorBranchScope::isAllBranchesRequest($branchId);
        if ($actorId <= 0 || $userId <= 0 || $brandId === '' || $moduleKey === '' || (!$allBranches && $branchKey === '')) {
            return array('ok' => false, 'message' => 'Actor, Factor user, brand, branch, and module are required.', 'access_level' => '');
        }
        if ($actorId === $userId) {
            return array('ok' => false, 'message' => 'An administrator cannot grant a module to their own account.', 'access_level' => '');
        }
        if (!$allBranches && empty($this->oneBranch($brandId, $branchKey))) {
            return array('ok' => false, 'message' => 'That branch is not an active branch of this brand.', 'access_level' => '');
        }
        $coverBranch = $allBranches ? $this->headBranchId($brandId) : $branchKey;
        if ($coverBranch === '' || !$this->subscribed($brandId, $coverBranch, $moduleKey)) {
            return array('ok' => false, 'message' => 'This brand does not have an active subscription for this module.', 'access_level' => '');
        }
        $targetGrid = $this->storedGrid($userId);
        $actorGrid = $this->storedGrid($actorId);
        if ($targetGrid === '' || $actorGrid === '') {
            return array('ok' => false, 'message' => 'This account has no GRID ID. Access is blocked.', 'access_level' => '');
        }
        $identity = $this->identity->lookup(0, '', $targetGrid);
        if (empty($identity['exists']) || (empty($identity['usable']) && empty($identity['is_active']))) {
            return array('ok' => false, 'message' => 'That Factor account is not verified.', 'access_level' => '');
        }
        if (!$this->mayManage($actorId, $brandId, $coverBranch, $moduleKey) && !$this->isMaster($actorId)) {
            $message = $moduleKey === 'hrms'
                ? 'Only an owner, administrator, HR, or manager of HRMS on this branch can grant access.'
                : 'Only an owner or administrator of this module on this branch can grant access.';
            return array('ok' => false, 'message' => $message, 'access_level' => '');
        }
        $activeIds = array();
        foreach ($this->activeBranches($brandId) as $b) {
            $id = FactorBranchId::normalize($b['id'] ?? '');
            if ($id !== '') {
                $activeIds[] = $id;
            }
        }
        $db = FactorConnection::mysqli();
        $existing = $this->fetchGrantRows($targetGrid, $brandId, $moduleKey);
        $stored = isset($existing[0]['branch_id']) ? $existing[0]['branch_id'] : '';
        if ($allBranches) {
            $branchStore = FactorBranchScope::encodeList($activeIds);
        } else {
            $branchStore = FactorBranchScope::mergeBranch($stored, $branchKey);
        }
        if ($branchStore === '[]') {
            return array('ok' => false, 'message' => 'Branch scope could not be resolved.', 'access_level' => '');
        }
        if (!$this->persistUmaGrant($db, $actorId, $userId, $brandId, $moduleKey, $branchStore, $level)) {
            return array('ok' => false, 'message' => 'Module access could not be saved.', 'access_level' => '');
        }
        return array('ok' => true, 'message' => 'Module access is active.', 'access_level' => $level);
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function revoke($actorId, $userId, $brandId, $branchId, $moduleKey)
    {
        $actorId = (int) $actorId;
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $moduleKey = $this->normalizeKey($moduleKey);
        $branchKey = FactorBranchId::normalize($branchId);
        $revokeAll = $this->isAllBranches($branchId) || FactorBranchScope::isAllBranchesRequest($branchId);
        if ($actorId <= 0 || $userId <= 0 || $brandId === '' || $moduleKey === '' || (!$revokeAll && $branchKey === '')) {
            return array('ok' => false, 'message' => 'Actor, Factor user, brand, branch, and module are required.');
        }
        $coverBranch = $revokeAll ? $this->headBranchId($brandId) : $branchKey;
        if (!$this->mayManage($actorId, $brandId, $coverBranch, $moduleKey) && !$this->isMaster($actorId)) {
            $message = $moduleKey === 'hrms'
                ? 'Only an owner, administrator, HR, or manager of HRMS on this branch can remove access.'
                : 'Only an owner or administrator of this module on this branch can remove access.';
            return array('ok' => false, 'message' => $message);
        }
        $targetGrid = $this->storedGrid($userId);
        if ($targetGrid === '' || $this->storedGrid($actorId) === '') {
            return array('ok' => false, 'message' => 'This account has no GRID ID. Access is blocked.');
        }
        $rows = $this->fetchGrantRows($targetGrid, $brandId, $moduleKey);
        if (empty($rows[0]['id'])) {
            return array('ok' => false, 'message' => 'Module access could not be removed.');
        }
        $db = FactorConnection::mysqli();
        if ($revokeAll || FactorBranchScope::isLegacyCompanyWideToken($rows[0]['branch_id'] ?? '')) {
            return $this->setUmaStatus($db, $actorId, $userId, $brandId, $moduleKey, 'removed')
                ? array('ok' => true, 'message' => 'Module access removed.')
                : array('ok' => false, 'message' => 'Module access could not be removed.');
        }
        $merged = FactorBranchScope::removeBranch($rows[0]['branch_id'] ?? '', $branchKey);
        if ($merged === '[]' || FactorBranchScope::decodeList($merged) === array()) {
            return $this->setUmaStatus($db, $actorId, $userId, $brandId, $moduleKey, 'removed')
                ? array('ok' => true, 'message' => 'Module access removed.')
                : array('ok' => false, 'message' => 'Module access could not be removed.');
        }
        if (!$this->persistUmaGrant($db, $actorId, $userId, $brandId, $moduleKey, $merged, $this->cleanLevel($rows[0]['access_level'] ?? 'viewer'))) {
            return array('ok' => false, 'message' => 'Module access could not be removed.');
        }
        return array('ok' => true, 'message' => 'Module access removed.');
    }

    /**
     * @param int $actorUserId
     * @param string $brandId
     * @return bool
     */
    /**
     * @param mixed $json
     * @return array<string,mixed>|null
     */
    protected function planEntry($json, $moduleKey)
    {
        $decoded = json_decode((string) $json, true);
        if (!is_array($decoded)) {
            return null;
        }
        foreach ($decoded as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            if ($this->normalizeKey($entry['module_key'] ?? '') === $moduleKey) {
                return $entry;
            }
        }
        return null;
    }

    /**
     * @param array<string,mixed> $entry
     * @param string $expires
     * @return bool
     */
    protected function planEntryAllows(array $entry, $expires)
    {
        $expires = trim((string) $expires);
        if ($expires !== '' && strtotime($expires) !== false && strtotime($expires) < time()) {
            return false;
        }
        $status = strtolower(trim((string) ($entry['status'] ?? '')));
        return in_array($status, array('active', 'trial'), true);
    }

    /**
     * @param mixed $value
     * @return string
     */
    protected function cleanLevel($value)
    {
        $level = strtolower(trim((string) $value));
        if ($level === '') {
            return 'viewer';
        }
        return in_array($level, array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted', 'employee'), true) ? $level : 'viewer';
    }

    /**
     * @param mixed $branchId
     * @return string
     */
    protected function storeBranch($branchId)
    {
        $branchId = trim((string) $branchId);
        if ($this->isAllBranches($branchId)) {
            return 'All branches';
        }
        return $branchId;
    }

    /**
     * @param string $brandId
     * @param string $branchId
     * @return array<int,array<string,mixed>>
     */
    protected function oneBranch($brandId, $branchId)
    {
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        if ($brandId === '' || $branchId === '' || $this->isAllBranches($branchId)) {
            return array();
        }
        $db = FactorConnection::mysqli();
        $stmt = $db->prepare("SELECT id, branch_name, branch_code FROM branches WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1");
        if (!$stmt) {
            return array();
        }
        $this->bind($stmt, 'ss', array($brandId, $branchId));
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return is_array($row) ? array($row) : array();
    }

    /**
     * @param string $brandId
     * @return array<int,array<string,mixed>>
     */
    protected function activeBranches($brandId)
    {
        $brandId = strtoupper(trim((string) $brandId));
        $db = FactorConnection::mysqli();
        $stmt = $db->prepare("SELECT id, branch_name, branch_code, is_head_office FROM branches WHERE brand_id = ? AND status = 'active' ORDER BY is_head_office DESC, branch_name ASC");
        if (!$stmt) {
            return array();
        }
        $this->bind($stmt, 's', array($brandId));
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : array();
        $stmt->close();
        return is_array($rows) ? $rows : array();
    }

    /**
     * Branches this user may open for one module.
     * The source is user_module_access. "All branches" is expanded to the
     * active rows in branches for that brand. A concrete branch is kept only
     * when that same brand has it active.
     *
     * @param int $userId
     * @param string $brandId
     * @param string $moduleKey
     * @return array<int,array<string,mixed>>
     */
    public function listGrantedBranches($userId, $brandId, $moduleKey)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $moduleKey = $this->normalizeKey($moduleKey);
        if ($userId <= 0 || $brandId === '' || $moduleKey === '') {
            return array();
        }
        $grid = $this->storedGrid($userId);
        if ($grid === '') {
            return array();
        }
        $companyWide = false;
        $grantedIds = array();
        foreach ($this->fetchGrantRows($grid, $brandId, $moduleKey) as $row) {
            if (strtolower((string) ($row['access_status'] ?? '')) !== 'active') {
                continue;
            }
            $stored = $row['branch_id'] ?? '';
            if (FactorBranchScope::isLegacyCompanyWideToken($stored)) {
                $companyWide = true;
                continue;
            }
            foreach (FactorBranchScope::decodeList($stored) as $bid) {
                $grantedIds[$bid] = true;
            }
        }
        $out = array();
        foreach ($this->activeBranches($brandId) as $branch) {
            $id = trim((string) ($branch['id'] ?? ''));
            if ($id === '') {
                continue;
            }
            if (!$companyWide && empty($grantedIds[$id])) {
                continue;
            }
            $out[] = array(
                'id' => $id,
                'branch_id' => $id,
                'branch_code' => (string) ($branch['branch_code'] ?? ''),
                'branch_name' => (string) ($branch['branch_name'] ?? $id),
                'is_head_office' => !empty($branch['is_head_office']),
            );
        }
        return $out;
    }

    /**
     * @param string $value
     * @return bool
     */
    protected function isCompanyWideGrant($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, array('all', 'all branches', 'all_branches', 'company', 'company-wide', 'company_wide'), true);
    }

    /**
     * @param string $brandId
     * @return string
     */
    protected function headBranchId($brandId)
    {
        $branches = $this->activeBranches($brandId);
        return isset($branches[0]['id']) ? trim((string) $branches[0]['id']) : '';
    }

    /**
     * @param int $actorUserId
     * @return bool
     */
    protected function isMaster($actorUserId)
    {
        $actorUserId = (int) $actorUserId;
        if ($actorUserId <= 0) {
            return false;
        }
        $raw = getenv('CONTROL_CENTER_MASTER_USER_IDS');
        $masters = array(177);
        if (is_string($raw) && trim($raw) !== '') {
            $masters = array();
            foreach (explode(',', $raw) as $part) {
                $id = (int) trim($part);
                if ($id > 0) {
                    $masters[] = $id;
                }
            }
        }
        if (!in_array($actorUserId, $masters, true)) {
            return false;
        }
        $actor = $this->identity->lookup($actorUserId, '');
        return !empty($actor['exists']) && !empty($actor['usable']) && $this->storedGrid($actorUserId) !== '';
    }

    protected function actorMayGrant($actorUserId, $brandId)
    {
        $actorUserId = (int) $actorUserId;
        if ($actorUserId <= 0) {
            return false;
        }
        $raw = getenv('CONTROL_CENTER_MASTER_USER_IDS');
        $masters = array(177);
        if (is_string($raw) && trim($raw) !== '') {
            $masters = array();
            foreach (explode(',', $raw) as $part) {
                $id = (int) trim($part);
                if ($id > 0) {
                    $masters[] = $id;
                }
            }
        }
        if (in_array($actorUserId, $masters, true)) {
            $actor = $this->identity->lookup($actorUserId, '');
            return !empty($actor['exists']) && !empty($actor['usable']) && $this->storedGrid($actorUserId) !== '';
        }
        return (new FactorOwnershipService())->isCurrentOwner($actorUserId, $brandId);
    }

    /**
     * @param int $userId
     * @return string
     */
    protected function storedGrid($userId)
    {
        $grid = FactorActorGrid::forUserId($userId);
        return FactorGridIdentity::clean($grid);
    }

    /**
     * True only when brands.current_owner_user_id is this user, the brand is
     * active, and the existing module grant already passes check() for this
     * branch. Does not create a grant and does not read brands.user_id.
     *
     * @param int $userId
     * @param string $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @return bool
     */
    /**
     * @return array{ok:bool,message:string}
     */
    public function applyStoredGrant($actorId, $userId, $brandId, $moduleKey, $branchStoreJson, $level = 'viewer')
    {
        $db = FactorConnection::mysqli();
        $branchStore = trim((string) $branchStoreJson);
        if ($branchStore === '' || $branchStore === '[]') {
            return array('ok' => false, 'message' => 'Branch scope could not be resolved.');
        }
        if (!$this->persistUmaGrant($db, (int) $actorId, (int) $userId, strtoupper(trim((string) $brandId)), $this->normalizeKey($moduleKey), $branchStore, $this->cleanLevel($level))) {
            return array('ok' => false, 'message' => 'Module access could not be saved.');
        }
        return array('ok' => true, 'message' => 'Module access is active.');
    }

    public function markModuleGrantRemoved($actorId, $userId, $brandId, $moduleKey)
    {
        $db = FactorConnection::mysqli();
        return $this->setUmaStatus(
            $db,
            (int) $actorId,
            (int) $userId,
            strtoupper(trim((string) $brandId)),
            $this->normalizeKey($moduleKey),
            'removed'
        );
    }

    public function ultimateOwner($userId, $brandId, $branchId, $moduleKey)
    {
        $decision = $this->check($userId, $brandId, $branchId, $moduleKey);
        if (empty($decision['allowed'])) {
            return false;
        }
        return (new FactorOwnershipService())->isCurrentOwner($userId, $brandId);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    protected function branchesFromStoredScope($brandId, $storedBranch)
    {
        if (FactorBranchScope::isLegacyCompanyWideToken($storedBranch)) {
            return $this->activeBranches($brandId);
        }
        $ids = FactorBranchScope::decodeList($storedBranch);
        if (!$ids) {
            return array();
        }
        $active = $this->activeBranches($brandId);
        if (count($ids) >= count($active) && count($active) > 0) {
            return $active;
        }
        $out = array();
        foreach ($ids as $id) {
            foreach ($this->oneBranch($brandId, $id) as $row) {
                $out[] = $row;
            }
        }
        return $out;
    }

    /**
     * @param \mysqli $db
     */
    protected function persistUmaGrant($db, $actorId, $userId, $brandId, $moduleKey, $branchStore, $level)
    {
        $audit = FactorActorGrid::umaAuditColumns($db);
        $actorAudit = $audit['uses_grid'] ? FactorActorGrid::forUserId($actorId) : $actorId;
        $targetGrid = $audit['has_row_grid'] ? FactorActorGrid::forUserId($userId) : null;
        if ($audit['uses_grid'] && $actorAudit === null) {
            $actorAudit = null;
        }
        if ($audit['has_row_grid'] && ($targetGrid === null || $targetGrid === '')) {
            return false;
        }
        if ($audit['uses_grid'] && ($actorAudit === null || $actorAudit === '')) {
            return false;
        }
        $createdCol = $audit['created'];
        $updatedCol = $audit['updated'];
        $gridInsert = $audit['has_row_grid'] ? ', grid_id' : '';
        $gridValues = $audit['has_row_grid'] ? ', ?' : '';
        $gridUpdate = $audit['has_row_grid'] ? ', grid_id = VALUES(grid_id)' : '';
        $sql = "INSERT INTO user_module_access
                    (user_id, brand_id, branch_id, module_key, access_status, access_level, {$createdCol}, {$updatedCol}{$gridInsert}, created_at, updated_at)
                VALUES (?, ?, ?, ?, 'active', ?, ?, ?{$gridValues}, NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    branch_id = VALUES(branch_id),
                    access_status = 'active',
                    access_level = VALUES(access_level),
                    {$updatedCol} = VALUES({$updatedCol}){$gridUpdate},
                    updated_at = NOW()";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $params = array($userId, $brandId, $branchStore, $moduleKey, $level, $actorAudit, $actorAudit);
        // GRID audit columns are strings. The numeric fallback keeps two integer actor ids.
        $types = $audit['uses_grid'] ? 'issssss' : 'issssii';
        if ($audit['has_row_grid']) {
            $params[] = $targetGrid;
            $types .= 's';
        }
        if (!$audit['uses_grid']) {
            $params[5] = (int) $actorId;
            $params[6] = (int) $actorId;
        }
        if (strlen($types) !== count($params)) {
            $stmt->close();
            return false;
        }
        try {
            $this->bind($stmt, $types, $params);
            $ok = $stmt->execute();
        } catch (\Throwable $e) {
            $stmt->close();
            return false;
        }
        $stmt->close();
        return !empty($ok);
    }

    /**
     * @param \mysqli $db
     */
    protected function setUmaStatus($db, $actorId, $userId, $brandId, $moduleKey, $status)
    {
        $audit = FactorActorGrid::umaAuditColumns($db);
        $actorAudit = $audit['uses_grid'] ? FactorActorGrid::forUserId($actorId) : $actorId;
        $updatedCol = $audit['updated'];
        $targetGrid = FactorActorGrid::forUserId($userId);
        if ($targetGrid === null || $targetGrid === '') {
            return false;
        }
        $sql = "UPDATE user_module_access SET access_status = ?, {$updatedCol} = ?, updated_at = NOW()
                WHERE grid_id = ? AND brand_id = ? AND module_key = ?";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return false;
        }
        if ($audit['uses_grid']) {
            $stmt->bind_param('sssss', $status, $actorAudit, $targetGrid, $brandId, $moduleKey);
        } else {
            $stmt->bind_param('sisss', $status, $actorId, $targetGrid, $brandId, $moduleKey);
        }
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
