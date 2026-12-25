<?php

namespace App\Services\HRMS\Authorization;

use App\Services\Factor\FactorActorProof;
use App\Services\Factor\FactorUniversalApiClient;

/**
 * HRMS adapter for the universal Factor HTTP API.
 *
 * Reads use GET with the API key. Grant and revoke use POST with an actor proof.
 * The Factor controllers call the Factor services. This class does not.
 *
 * PHP 7.4 compatible.
 */
class FactorApiV1Client
{
    /** @var FactorUniversalApiClient */
    private $http;

    /** @var array<string,array<int,array<string,mixed>>> */
    private static $contextMemory = array();

    /** @var array<string,array<string,mixed>> */
    private static $readMemory = array();

    /** @var string */
    private static $memoryRequest = '';

    public function __construct($auth = null)
    {
        $this->http = new FactorUniversalApiClient();
    }

    /**
     * Authenticated GET used by module adapters. Does not mint an actor proof.
     *
     * @param string $path
     * @param array<string,mixed> $query
     * @return array<string,mixed>
     */
    public function httpGet($path, array $query = array())
    {
        return $this->http->get($path, $query);
    }

    /**
     * @param int $actorId
     * @return array<string,mixed>
     */
    public function brands($actorId)
    {
        $actorId = (int) $actorId;
        if ($actorId <= 0) {
            return array('ok' => false, 'brands' => array(),
                'reason_code' => 'AUTHENTICATION_REQUIRED', 'message' => 'Sign in is required.');
        }
        try {
            $rows = $this->contexts($actorId, 'hrms');
        } catch (\Throwable $e) {
            return $this->unavailable('brands', array());
        }
        $brands = array();
        $seen = array();
        foreach ($rows as $context) {
            $brandId = strtoupper(trim((string) ($context['brand_id'] ?? '')));
            if ($brandId === '' || isset($seen[$brandId])) {
                continue;
            }
            $seen[$brandId] = true;
            $brands[] = array(
                'brand_id' => $brandId,
                'brand_name' => (string) ($context['brand_name'] ?? ''),
            );
        }
        return array(
            'ok' => true,
            'brands' => $brands,
            'reason_code' => 'ACCESS_GRANTED',
            'message' => 'OK',
        );
    }

    /**
     * HRMS assignment is the module grant. Membership is not changed here.
     *
     * @param mixed $actorId
     * @param mixed $targetId
     * @param mixed $brandId
     * @param mixed $branchId
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    public function ensureMembership($actorId, $targetId, $brandId, $branchId, array $options = array())
    {
        return array(
            'ok' => true,
            'changed' => false,
            'reason_code' => 'ACCESS_GRANTED',
            'message' => 'HRMS assignment is the module grant. Membership was not changed.',
        );
    }

    /**
     * @param mixed $brandId
     * @param mixed $branchId
     * @return array<string,mixed>
     */
    public function branchStatus($brandId, $branchId)
    {
        $response = $this->http->get('membership/branch-status', array(
            'brand_id' => (string) $brandId,
            'branch_id' => (string) $branchId,
        ));
        if (empty($response['ok'])) {
            return array('ok' => false, 'active' => false, 'reason_code' => 'FACTOR_UNAVAILABLE');
        }
        return array('ok' => true, 'active' => !empty($response['data']['active']));
    }

    /**
     * @param mixed $actorId
     * @param mixed $brandId
     * @param string $branchId
     * @param string $moduleKey
     * @param array<string,mixed> $options
     * @return bool
     */
    public function mayOnboardMembership($actorId, $brandId, $branchId = '', $moduleKey = '', array $options = array())
    {
        $moduleKey = trim((string) $moduleKey) !== '' ? $moduleKey : 'hrms';
        $decision = $this->checkAccess((int) $actorId, $brandId, $branchId, $moduleKey);
        $level = strtolower((string) ($decision['access_level'] ?? ''));
        return !empty($decision['allowed']) && in_array($level, array('owner', 'admin'), true);
    }

    /**
     * @param mixed $factorUserId
     * @return array<string,mixed>
     */
    public function identity($factorUserId)
    {
        $factorUserId = (int) $factorUserId;
        $cached = $this->remembered('identity:' . $factorUserId);
        if (is_array($cached)) {
            return $cached;
        }
        $response = $this->http->get('identity/lookup', array('user_id' => $factorUserId));
        if (empty($response['ok'])) {
            $status = (int) ($response['http_status'] ?? 0);
            $code = (string) ($response['error_code'] ?? '');
            $transport = $status === 0 || $status === 303 || $status >= 500 || $status === 401 || $status === 403;
            $result = $transport
                ? array('ok' => false, 'verified' => false, 'factor_user_id' => $factorUserId,
                    'state' => 'unavailable', 'reason_code' => 'FACTOR_UNAVAILABLE')
                : array('ok' => true, 'verified' => false, 'factor_user_id' => $factorUserId,
                    'state' => $code !== '' ? $code : 'not_registered', 'reason_code' => 'FACTOR_ACCOUNT_INVALID');
            $this->remember('identity:' . $factorUserId, $result);
            return $result;
        }
        $data = $response['data'];
        $verified = !empty($data['exists']) && !empty($data['usable']);
        $grid = trim((string) ($data['grid_id'] ?? ''));
        $result = array('ok' => true, 'verified' => $verified,
            'factor_user_id' => (int) ($data['id'] ?? $data['user_id'] ?? 0),
            'grid_id' => $grid === '' ? null : $grid,
            'email' => (string) ($data['email'] ?? ''),
            'first_name' => (string) ($data['first_name'] ?? ''),
            'last_name' => (string) ($data['last_name'] ?? ''),
            'state' => (string) ($data['identity_status'] ?? 'not_registered'),
            'photo' => (string) ($data['photo'] ?? ''),
            'reason_code' => $verified ? 'ACCESS_GRANTED' : 'FACTOR_ACCOUNT_INVALID');
        $this->remember('identity:' . $factorUserId, $result);
        return $result;
    }

    /**
     * @param string $identifier
     * @param string $value
     * @return array<int,array<string,mixed>>
     */
    public function candidates($identifier, $value)
    {
        $response = $this->http->get('identity/candidates', array(
            'identifier' => (string) $identifier,
            'value' => (string) $value,
        ));
        if (empty($response['ok'])) {
            $status = (int) ($response['http_status'] ?? 0);
            $code = (string) ($response['error_code'] ?? '');
            $code = preg_match('/^[A-Z0-9_]{1,80}$/', $code) ? $code : 'FACTOR_LOOKUP_FAILED';
            log_message('error', 'Factor identity candidates HTTP status=' . $status . ' code=' . $code);
            throw new \RuntimeException('Factor identity verification is unavailable.');
        }
        $users = isset($response['data']['users']) && is_array($response['data']['users'])
            ? $response['data']['users'] : array();
        return $users;
    }

    /**
     * @param mixed $targetId
     * @param mixed $brandId
     * @return array<string,mixed>
     */
    public function membership($targetId, $brandId)
    {
        try {
            $grants = $this->listGrants($targetId, $brandId);
        } catch (\Throwable $e) {
            return array('ok' => false, 'modules' => array(), 'access_status' => '',
                'reason_code' => 'FACTOR_UNAVAILABLE',
                'message' => 'Factor membership verification is unavailable.');
        }
        $modules = array();
        foreach ($grants as $grant) {
            if (strtolower((string) ($grant['module_key'] ?? '')) === 'hrms'
                && strtolower((string) ($grant['access_status'] ?? '')) === 'active') {
                $modules[] = 'hrms';
                break;
            }
        }
        return array('ok' => true, 'modules' => $modules,
            'access_status' => 'active', 'branch_id' => '', 'message' => 'OK');
    }

    /**
     * @param mixed $factorUserId
     * @param mixed $brandId
     * @return array<int,array<string,mixed>>
     */
    public function listGrants($factorUserId, $brandId)
    {
        $response = $this->http->get('module-access/list', array(
            'user_id' => (int) $factorUserId,
            'brand_id' => (string) $brandId,
        ));
        if (empty($response['ok'])) {
            throw new \RuntimeException('Factor authorization is unavailable.');
        }
        $access = isset($response['data']['access']) && is_array($response['data']['access'])
            ? $response['data']['access'] : array();
        return $access;
    }

    /**
     * @param mixed $factorUserId
     * @param mixed $brandId
     * @return array<string,mixed>
     */
    public function companyMembership($factorUserId, $brandId)
    {
        $response = $this->http->get('membership/company', array(
            'user_id' => (int) $factorUserId,
            'brand_id' => (string) $brandId,
        ));
        if (empty($response['ok'])) {
            throw new \RuntimeException('Factor authorization is unavailable.');
        }
        return $response['data'];
    }

    /**
     * @param int $userId
     * @param array<int,string> $moduleKeys
     * @param string $brandId
     * @param string $branchId
     * @return array<string,mixed>
     */
    public function discoverLaunch($userId, array $moduleKeys, $brandId, $branchId)
    {
        $query = array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
            'branch_id' => (string) $branchId,
            'module_key' => (string) (isset($moduleKeys[0]) ? $moduleKeys[0] : 'hrms'),
        );
        $response = $this->http->get('module-launch/discover', $query);
        if (empty($response['ok'])) {
            return array('brand_id' => '', 'branch_id' => '');
        }
        return $response['data'];
    }

    /**
     * @param mixed $factorUserId
     * @param mixed $brandId
     * @param mixed $branchId
     * @return array<string,mixed>
     */
    public function membershipBranchStatus($factorUserId, $brandId, $branchId)
    {
        $status = $this->branchStatus($brandId, $branchId);
        if (!empty($status['active'])) {
            return array('ok' => true, 'allowed' => true, 'reason_code' => 'ACCESS_GRANTED');
        }
        return array(
            'ok' => !empty($status['ok']),
            'allowed' => false,
            'reason_code' => empty($status['ok']) ? 'FACTOR_UNAVAILABLE' : 'BRANCH_ACCESS_DENIED',
        );
    }

    /**
     * @param mixed $actorId
     * @param mixed $targetId
     * @param mixed $brandId
     * @param mixed $branchId
     * @param bool $localHrmsAdmin
     * @param mixed $level
     * @return array<string,mixed>
     */
    public function grantHrms($actorId, $targetId, $brandId, $branchId, bool $localHrmsAdmin = false, $level = 'employee', $actorGridId = null)
    {
        return $this->mutate('module-access/grant', $actorId, $targetId, $brandId, $branchId, $level, $actorGridId, 'hrms');
    }

    /**
     * @param mixed $actorId
     * @param mixed $targetId
     * @param mixed $brandId
     * @param mixed $branchId
     * @return array<string,mixed>
     */
    public function revokeHrms($actorId, $targetId, $brandId, $branchId, $actorGridId = null)
    {
        return $this->mutate('module-access/revoke', $actorId, $targetId, $brandId, $branchId, '', $actorGridId, 'hrms');
    }

    /**
     * Module-neutral grant. HRMS callers keep grantHrms(), which always sends module_key hrms.
     *
     * @param mixed $actorId
     * @param mixed $targetId
     * @param mixed $brandId
     * @param mixed $branchId
     * @param string $moduleKey
     * @param mixed $level
     * @param mixed $actorGridId
     * @return array<string,mixed>
     */
    public function grantModule($actorId, $targetId, $brandId, $branchId, $moduleKey, $level = 'viewer', $actorGridId = null)
    {
        return $this->mutate('module-access/grant', $actorId, $targetId, $brandId, $branchId, $level, $actorGridId, $moduleKey);
    }

    /**
     * @param mixed $actorId
     * @param mixed $targetId
     * @param mixed $brandId
     * @param mixed $branchId
     * @param string $moduleKey
     * @param mixed $actorGridId
     * @return array<string,mixed>
     */
    public function revokeModule($actorId, $targetId, $brandId, $branchId, $moduleKey, $actorGridId = null)
    {
        return $this->mutate('module-access/revoke', $actorId, $targetId, $brandId, $branchId, '', $actorGridId, $moduleKey);
    }

    /**
     * @param mixed $actorId
     * @param mixed $brandId
     * @param mixed $branchId
     * @param mixed $moduleKey
     * @return array<string,mixed>
     */
    public function authorize($actorId, $brandId, $branchId, $moduleKey)
    {
        $actorId = (int) $actorId;
        if ($actorId <= 0) {
            return array(
                'allowed' => false,
                'reason_code' => 'AUTHENTICATION_REQUIRED',
                'message' => 'Sign in is required.',
            );
        }
        $checked = $this->checkAccess($actorId, $brandId, $branchId, $moduleKey);
        if (!empty($checked['unavailable'])) {
            return array(
                'allowed' => false,
                'reason_code' => 'FACTOR_UNAVAILABLE',
                'message' => 'Factor authorization is unavailable.',
            );
        }
        if (empty($checked['allowed'])) {
            return array(
                'allowed' => false,
                'reason_code' => $this->hrmsReason((string) ($checked['denial_reason'] ?? '')),
                'message' => (string) ($checked['message'] ?? 'HRMS access was not granted.'),
                'access_level' => '',
            );
        }
        return array(
            'allowed' => true,
            'reason_code' => 'ACCESS_GRANTED',
            'message' => (string) ($checked['message'] ?? 'Module access granted.'),
            'access_level' => (string) ($checked['access_level'] ?? ''),
        );
    }

    /**
     * Same result as FactorModuleAccessService::allow(), loaded through the API.
     *
     * @param mixed $userId
     * @param mixed $brandId
     * @param mixed $branchId
     * @param string $moduleKey
     * @return array<string,mixed>
     */
    public function allow($userId, $brandId, $branchId, $moduleKey = 'hrms')
    {
        $checked = $this->checkAccess($userId, $brandId, $branchId, $moduleKey);
        if (empty($checked['allowed'])) {
            return array();
        }
        return array(
            'allowed' => true,
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
            'branch_id' => (string) ($checked['branch_id'] ?? $branchId),
            'module_key' => (string) $moduleKey,
            'access_status' => 'active',
            'access_level' => (string) ($checked['access_level'] ?? 'viewer'),
            'source' => 'user_module_access',
            'reason_code' => 'ACCESS_GRANTED',
            'subscription_status' => 'active',
        );
    }

    /**
     * @param mixed $actorId
     * @param string $moduleKey
     * @return array<int,array<string,mixed>>
     */
    public function contexts($actorId, $moduleKey)
    {
        $cacheKey = 'contexts:' . (int) $actorId . ':' . strtolower(trim((string) $moduleKey));
        $cached = $this->remembered($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }
        $response = $this->http->get('module-access/contexts', array(
            'user_id' => (int) $actorId,
            'module_key' => (string) $moduleKey,
        ));
        if (empty($response['ok'])) {
            throw new \RuntimeException('Factor authorization is unavailable.');
        }
        $rows = $this->contextsFrom($response);
        $this->remember($cacheKey, $rows);
        return $rows;
    }

    /**
     * @param mixed $actorId
     * @param mixed $brandId
     * @return array<string,mixed>
     */
    public function branches($actorId, $brandId)
    {
        $actorId = (int) $actorId;
        if ($actorId <= 0) {
            return array(
                'ok' => false,
                'branches' => array(),
                'reason_code' => 'AUTHENTICATION_REQUIRED',
                'message' => 'Sign in is required.',
            );
        }
        try {
            $contexts = $this->contexts($actorId, 'hrms');
        } catch (\Throwable $e) {
            return array(
                'ok' => false,
                'branches' => array(),
                'reason_code' => 'FACTOR_UNAVAILABLE',
                'message' => 'Factor authorization is unavailable.',
            );
        }
        $branches = array();
        foreach ($contexts as $context) {
            if (strcasecmp((string) ($context['brand_id'] ?? ''), (string) $brandId) !== 0) {
                continue;
            }
            $branches[] = array(
                'id' => (string) ($context['branch_id'] ?? ''),
                'brand_id' => (string) ($context['brand_id'] ?? ''),
                'branch_code' => (string) ($context['branch_code'] ?? ''),
                'branch_name' => (string) ($context['branch_name'] ?? ''),
                'status' => 'active',
            );
        }
        if (!$branches) {
            return array(
                'ok' => false,
                'branches' => array(),
                'reason_code' => 'BRAND_ACCESS_DENIED',
                'message' => 'No HRMS grant covers this brand.',
            );
        }
        return array(
            'ok' => true,
            'branches' => $branches,
            'reason_code' => 'ACCESS_GRANTED',
            'message' => 'OK',
        );
    }

    /**
     * @param mixed $userId
     * @param mixed $brandId
     * @param mixed $branchId
     * @param mixed $moduleKey
     * @return array<string,mixed>
     */
    private function checkAccess($userId, $brandId, $branchId, $moduleKey)
    {
        $remembered = $this->grantFromRememberedContexts($userId, $brandId, $branchId, $moduleKey);
        if (is_array($remembered)) {
            return array(
                'unavailable' => false,
                'allowed' => !empty($remembered['access_status']),
                'denial_reason' => !empty($remembered['access_status']) ? '' : 'BRAND_ACCESS_DENIED',
                'message' => !empty($remembered['access_status']) ? 'Module access granted.' : (strtolower((string) $moduleKey) === 'hrms' ? 'HRMS access was not granted.' : 'Module access was not granted.'),
                'access_level' => (string) ($remembered['access_level'] ?? ''),
                'branch_id' => (string) ($remembered['branch_id'] ?? $branchId),
            );
        }
        $response = $this->http->get('module-access/check', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
            'branch_id' => (string) $branchId,
            'module_key' => (string) $moduleKey,
        ));
        if (empty($response['ok']) || !is_array($response['data'])) {
            return array('unavailable' => true, 'allowed' => false);
        }
        $data = $response['data'];
        $access = isset($data['access']) && is_array($data['access']) ? $data['access'] : array();
        return array(
            'unavailable' => false,
            'allowed' => !empty($data['allowed']),
            'denial_reason' => (string) ($data['denial_reason'] ?? ''),
            'message' => (string) ($data['message'] ?? ''),
            'access_level' => (string) ($access['access_level'] ?? ''),
            'branch_id' => (string) ($data['branch_id'] ?? $branchId),
        );
    }

    /**
     * @param string $path
     * @param mixed $actorId
     * @param mixed $targetId
     * @param mixed $brandId
     * @param mixed $branchId
     * @param mixed $level
     * @return array<string,mixed>
     */
    private function mutate($path, $actorId, $targetId, $brandId, $branchId, $level, $actorGridId = null, $moduleKey = 'hrms')
    {
        try {
            $proof = FactorActorProof::issue((int) $actorId, $actorGridId);
        } catch (\Throwable $e) {
            log_message('error', 'Factor actor proof was not minted: ' . $e->getMessage());
            return array('ok' => false, 'reason_code' => 'ACTOR_PROOF_UNAVAILABLE',
                'message' => 'Factor access authentication is unavailable. Contact your administrator.');
        }
        if ($proof === '') {
            log_message('error', 'Factor actor proof was empty for actor ' . (int) $actorId . '.');
            return array('ok' => false, 'reason_code' => 'ACTOR_PROOF_UNAVAILABLE',
                'message' => 'Unable to mint Factor actor proof for the grant request.');
        }
        $payload = array(
            'user_id' => (int) $targetId,
            'brand_id' => (string) $brandId,
            'branch_id' => (string) $branchId,
            'module_key' => trim((string) $moduleKey) !== '' ? (string) $moduleKey : 'hrms',
        );
        if ($level !== '') {
            $payload['access_level'] = trim((string) $moduleKey) === 'hrms' || trim((string) $moduleKey) === ''
                ? $this->hrmsFactorLevel($level)
                : $this->moduleLevel($level);
        }
        $response = $this->http->post($path, $payload, array('X-Factor-Actor-Proof: ' . $proof));
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $ok = !empty($response['ok']);
        if ($ok) {
            return array('ok' => true, 'reason_code' => 'ACCESS_GRANTED',
                'message' => (string) ($response['message'] ?: ($data['message'] ?? 'OK')));
        }
        $transport = (int) ($response['http_status'] ?? 0) === 0 || (int) ($response['http_status'] ?? 0) === 303;
        return array(
            'ok' => false,
            'reason_code' => $transport ? 'FACTOR_UNAVAILABLE' : 'FACTOR_GRANT_DENIED',
            'message' => (string) ($response['message'] ?: ($data['message'] ?? (trim((string) $moduleKey) === 'hrms' ? 'Factor HRMS grant not approved.' : 'Factor module grant not approved.'))),
        );
    }

    /**
     * @param array<string,mixed> $response
     * @return array<int,array<string,mixed>>
     */
    private function contextsFrom(array $response)
    {
        $rows = isset($response['data']['contexts']) && is_array($response['data']['contexts'])
            ? $response['data']['contexts'] : array();
        return $rows;
    }

    /**
     * Same-request memory only. A new PHP request starts empty.
     *
     * @param string $key
     * @param array<string,mixed>|array<int,array<string,mixed>> $value
     */
    private function remember($key, array $value)
    {
        $this->rotateMemory();
        self::$readMemory[$key] = $value;
    }

    /**
     * @param string $key
     * @return array<string,mixed>|array<int,array<string,mixed>>|null
     */
    private function remembered($key)
    {
        $this->rotateMemory();
        return isset(self::$readMemory[$key]) ? self::$readMemory[$key] : null;
    }

    /**
     * Reuse one contexts response inside this request.
     * Null means contexts was not loaded, so the caller still asks Factor.
     *
     * @param mixed $userId
     * @param mixed $brandId
     * @param mixed $branchId
     * @param mixed $moduleKey
     * @return array<string,mixed>|null
     */
    private function grantFromRememberedContexts($userId, $brandId, $branchId, $moduleKey)
    {
        $cacheKey = 'contexts:' . (int) $userId . ':' . strtolower(trim((string) $moduleKey));
        $rows = $this->remembered($cacheKey);
        if (!is_array($rows)) {
            return null;
        }
        $brand = strtoupper(trim((string) $brandId));
        $branch = strtoupper(trim((string) $branchId));
        foreach ($rows as $row) {
            if (!is_array($row) || empty($row['can_access'])) {
                continue;
            }
            $rowBrand = strtoupper(trim((string) ($row['brand_id'] ?? '')));
            $rowBranch = strtoupper(trim((string) ($row['branch_id'] ?? '')));
            if ($rowBrand !== $brand || $rowBranch !== $branch) {
                continue;
            }
            $level = (string) ($row['access_level'] ?? 'operator');
            return array(
                'allowed' => true,
                'user_id' => (int) $userId,
                'brand_id' => (string) ($row['brand_id'] ?? $brandId),
                'branch_id' => (string) ($row['branch_id'] ?? $branchId),
                'module_key' => (string) $moduleKey,
                'access_status' => 'active',
                'access_level' => $level,
                'source' => 'factor_contexts',
                'reason_code' => 'ACCESS_GRANTED',
                'subscription_status' => 'active',
            );
        }
        return array();
    }

    private function rotateMemory()
    {
        $token = isset($_SERVER['REQUEST_TIME_FLOAT']) ? (string) $_SERVER['REQUEST_TIME_FLOAT'] : 'cli';
        if (self::$memoryRequest === $token) {
            return;
        }
        self::$memoryRequest = $token;
        self::$readMemory = array();
        self::$contextMemory = array();
    }

    /**
     * @param string $key
     * @param array<int,mixed> $value
     * @return array<string,mixed>
     */
    /**
     * @param mixed $userId
     * @param mixed $brandId
     * @return bool
     */
    public function isBrandOwner($userId, $brandId)
    {
        $response = $this->http->get('authorization/owner', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
        ));
        return !empty($response['ok']) && !empty($response['data']['is_brand_owner']);
    }

    /**
     * @param mixed $userId
     * @return bool
     */
    public function isControlCenterSuperAdmin($userId)
    {
        $response = $this->http->get('authorization/owner', array(
            'user_id' => (int) $userId,
            'brand_id' => '',
        ));
        return !empty($response['ok']) && !empty($response['data']['is_control_center_super_admin']);
    }

    /**
     * @param mixed $userId
     * @param mixed $brandId
     * @return array<string,mixed>
     */
    public function listAssignedModules($userId, $brandId)
    {
        $response = $this->http->get('authorization/modules', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
        ));
        if (empty($response['ok']) || !is_array($response['data'])) {
            return array('ok' => false, 'modules' => array(), 'access_status' => '', 'branch_id' => '', 'message' => 'Factor authorization is unavailable.');
        }
        return $response['data'];
    }

    /**
     * @param mixed $userId
     * @param mixed $brandId
     * @return array<string,mixed>
     */
    public function listAuthorizedBranches($userId, $brandId)
    {
        $response = $this->http->get('authorization/branches', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
        ));
        if (empty($response['ok']) || !is_array($response['data'])) {
            return array('ok' => false, 'branches' => array(), 'message' => 'Factor authorization is unavailable.');
        }
        return $response['data'];
    }

    /**
     * @param mixed $userId
     * @param mixed $brandId
     * @param mixed $branchId
     * @param string $moduleKey
     * @return array<string,mixed>
     */
    public function moduleGrant($userId, $brandId, $branchId, $moduleKey = 'hrms')
    {
        $remembered = $this->grantFromRememberedContexts($userId, $brandId, $branchId, $moduleKey);
        if (is_array($remembered)) {
            return $remembered;
        }
        $response = $this->http->get('authorization/grant', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
            'branch_id' => (string) $branchId,
            'module_key' => (string) $moduleKey,
        ));
        if (empty($response['ok']) || !is_array($response['data']) || empty($response['data']['access_status'])) {
            return array();
        }
        return $response['data'];
    }

    /**
     * @param array<int,mixed> $branchIds
     * @return array<string,string>
     */
    public function branchNamesByIds(array $branchIds)
    {
        $ids = array();
        foreach ($branchIds as $branchId) {
            $id = trim((string) $branchId);
            if ($id !== '') {
                $ids[$id] = $id;
            }
        }
        if (!$ids) {
            return array();
        }
        $response = $this->http->get('authorization/branch-names', array(
            'branch_ids' => implode(',', array_values($ids)),
        ));
        $names = (!empty($response['ok']) && isset($response['data']['names']) && is_array($response['data']['names']))
            ? $response['data']['names'] : array();
        return $names;
    }

    /**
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
        $response = $this->http->get('authorization/identities', array(
            'user_ids' => implode(',', array_values($ids)),
        ));
        if (empty($response['ok']) || !isset($response['data']['users']) || !is_array($response['data']['users'])) {
            return array();
        }
        return $response['data']['users'];
    }

    /**
     * @param mixed $userId
     * @param mixed $brandId
     * @return array<string,mixed>
     */
    public function brandProfile($userId, $brandId)
    {
        $cacheKey = 'brand:' . (int) $userId . ':' . (string) $brandId;
        $cached = $this->remembered($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }
        $response = $this->http->get('brand-profile', array(
            'user_id' => (int) $userId,
            'brand_id' => (string) $brandId,
        ));
        $result = (!empty($response['ok']) && is_array($response['data'])) ? $response['data'] : array();
        $this->remember($cacheKey, $result);
        return $result;
    }

    /**
     * @param mixed $userId
     * @param mixed $brandId
     * @param string $path
     * @return bool
     */
    public function saveBrandLogo($userId, $brandId, $path)
    {
        $userId = (int) $userId;
        $proof = '';
        if ($userId > 0) {
            try {
                $proof = \App\Services\Factor\FactorActorProof::issue($userId);
            } catch (\Throwable $e) {
                $proof = '';
            }
        }
        $headers = $proof !== '' ? array('X-Factor-Actor-Proof: ' . $proof) : array();
        $response = $this->http->post('brand-profile/logo', array(
            'brand_id' => (string) $brandId,
            'logo_path' => (string) $path,
        ), $headers);
        return !empty($response['ok']);
    }

    /**
     * @param string|null $brandId
     * @param string|null $branchId
     * @return array<int,array<string,mixed>>
     */
    public function attendanceScope($brandId = null, $branchId = null)
    {
        $query = array();
        if ($brandId !== null && trim((string) $brandId) !== '') {
            $query['brand_id'] = (string) $brandId;
        }
        if ($branchId !== null && trim((string) $branchId) !== '') {
            $query['branch_id'] = (string) $branchId;
        }
        $response = $this->http->get('attendance/scope', $query);
        if (empty($response['ok']) || !isset($response['data']['pairs']) || !is_array($response['data']['pairs'])) {
            throw new \RuntimeException('Factor attendance scope is unavailable.');
        }
        return $response['data']['pairs'];
    }

    private function unavailable($key, array $value)
    {
        return array(
            'ok' => false,
            $key => $value,
            'reason_code' => 'FACTOR_UNAVAILABLE',
            'message' => 'Factor authorization is unavailable.',
        );
    }

    /**
     * @param string $denial
     * @return string
     */
    private function hrmsReason($denial)
    {
        $denial = strtolower(trim((string) $denial));
        if ($denial === 'access_denied_brand_entitlement_missing') {
            return 'SUBSCRIPTION_INACTIVE';
        }
        if ($denial === 'access_denied_module_grant_missing' || $denial === 'access_denied_module_grant_inactive') {
            return 'MODULE_NOT_ASSIGNED';
        }
        if ($denial === 'access_denied_factor_branch_mismatch' || $denial === 'access_denied_module_branch_mismatch') {
            return 'BRANCH_ACCESS_DENIED';
        }
        if ($denial === 'access_denied_factor_user_not_verified' || $denial === 'access_denied_factor_user_not_registered') {
            return 'FACTOR_ACCOUNT_INVALID';
        }
        return $denial !== '' ? strtoupper($denial) : 'ACCESS_DENIED';
    }

    /**
     * HRMS Employee and HR access are stored as employee on Factor.
     * Manager stays manager. Owner, admin, and operator stay as chosen.
     *
     * @param mixed $level
     * @return string
     */
    private function hrmsFactorLevel($level)
    {
        $level = strtolower(trim((string) $level));
        if ($level === 'manager') {
            return 'manager';
        }
        if (in_array($level, array('owner', 'admin', 'operator', 'restricted'), true)) {
            return $level;
        }
        return 'employee';
    }

    /**
     * Non-HRMS modules keep their own access-level vocabulary.
     *
     * @param mixed $level
     * @return string
     */
    private function moduleLevel($level)
    {
        $level = strtolower(trim((string) $level));
        if (in_array($level, array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted', 'employee'), true)) {
            return $level;
        }
        return 'viewer';
    }
}
