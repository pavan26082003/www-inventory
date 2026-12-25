<?php

namespace Api\V1\Factor;

use App\Services\Factor\FactorActorProof;
use App\Services\Factor\FactorModuleAccessService;
use CodeIgniter\Controller;

/**
 * Authenticated Factor module-access checks.
 * API key only — not a Control Center admin browser session.
 * PHP 7.4.33 compatible.
 */
class FactorModuleAccessApiController extends Controller
{
    use FactorApiAuthTrait;

    public function health()
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Factor Module Access API is reachable.',
            'data' => array('api' => 'factor_module_access', 'time' => date('c')),
            'source' => 'factor_api',
        ));
    }

    public function handle()
    {
        $payload = $this->payload();
        $action = strtolower(trim((string) ($payload['action'] ?? '')));
        if ($action === '' || $action === 'check') {
            return $this->check();
        }
        if ($action === 'list' || $action === 'get') {
            return $this->listGrants();
        }
        if ($action === 'grant') {
            return $this->grant();
        }
        if ($action === 'branch-users') {
            return $this->branchUsers();
        }
        if ($action === 'subscribed') {
            return $this->subscribed();
        }
        if ($action === 'health') {
            return $this->health();
        }
        return $this->response->setStatusCode(400)->setJSON(array(
            'success' => false,
            'message' => 'Unsupported module-access action.',
            'source' => 'factor_api',
        ));
    }

    public function check()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = $this->payload();
        $subject = $this->resolveRequestSubject($payload);
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $userId = (int) $subject['user_id'];
        $brandId = (string) ($payload['brand_id'] ?? $payload['brand_code'] ?? '');
        $branchId = (string) ($payload['branch_id'] ?? $payload['branch_code'] ?? '');
        $moduleKey = (string) ($payload['module_key'] ?? $payload['module'] ?? '');
        if (trim($brandId) === '' || trim($moduleKey) === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'grid_id, brand_id and module_key are required.',
                'source' => 'factor_api',
            ));
        }
        $data = (new FactorModuleAccessService())->check($userId, $brandId, $branchId, $moduleKey);
        $data['user_id'] = $userId;
        $data['grid_id'] = $subject['grid_id'];
        return $this->response->setJSON(array(
            'success' => true,
            'message' => (string) ($data['message'] ?? ''),
            'data' => $data,
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    public function branchUsers()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = $this->payload();
        $brandId = (string) ($payload['brand_id'] ?? '');
        $branchId = (string) ($payload['branch_id'] ?? '');
        $moduleKey = (string) ($payload['module_key'] ?? '');
        if (trim($brandId) === '' || trim($branchId) === '' || trim($moduleKey) === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'brand_id, branch_id and module_key are required.',
                'source' => 'factor_api',
            ));
        }
        $users = (new FactorModuleAccessService())->usersForBranch($brandId, $branchId, $moduleKey);
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Branch users loaded.',
            'data' => array('users' => $users, 'count' => count($users)),
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    public function subscribed()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = $this->payload();
        $brandId = (string) ($payload['brand_id'] ?? '');
        $branchId = (string) ($payload['branch_id'] ?? '');
        $moduleKey = (string) ($payload['module_key'] ?? '');
        $ok = (new FactorModuleAccessService())->subscribed($brandId, $branchId, $moduleKey);
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $ok ? 'Module subscription is active.' : 'Module subscription is not active.',
            'data' => array('subscribed' => $ok ? 1 : 0),
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    public function listGrants()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = $this->payload();
        $subject = $this->resolveRequestSubject($payload);
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $userId = (int) $subject['user_id'];
        $brandId = (string) ($payload['brand_id'] ?? $payload['brand_code'] ?? '');
        $service = new FactorModuleAccessService();
        // Opt-in proof of a completed authoritative read. An empty array is
        // meaningful only when the query itself completed successfully.
        $verifiedRead = (string) ($payload['verify_read'] ?? '') === '1';
        try {
            $access = $service->listGrants($userId, $brandId, $verifiedRead);
            $data = array(
                'user_id' => $userId,
                'grid_id' => $subject['grid_id'],
                'brand_id' => strtoupper(trim($brandId)),
                'access' => $access,
                'authorized' => $service->listAuthorized($userId),
            );
            if ($verifiedRead) { $data['access_read_verified'] = true; }
            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'Module grants loaded.',
                'data' => $data,
                'source' => 'factor_api',
                'timestamp' => date('c'),
            ));
        } catch (\Throwable $e) {
            if (!$verifiedRead) { throw $e; }
            log_message('error', 'Factor verified grant read unavailable.');
            return $this->response->setStatusCode(503)->setJSON(array(
                'success' => false, 'message' => 'Factor module grant verification is unavailable.',
                'source' => 'factor_api',
            ));
        }
    }

    /**
     * Create one Factor grant. The actor comes from a session-minted proof, not the request body.
     */
    public function grant()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $proof = (string) ($this->request->getHeaderLine('X-Factor-Actor-Proof') ?? '');
        $actor = \App\Services\Factor\FactorRequestIdentity::resolveActorFromProof($proof);
        if (empty($actor['ok'])) {
            return $this->identityFailure($actor);
        }
        $actorUserId = (int) $actor['user_id'];
        $this->rememberVerifiedGrid($actor);
        $payload = $this->gridFirstPayload($this->payload());
        $targetPayload = array();
        if (array_key_exists('grid_id', $payload)) {
            $targetPayload['grid_id'] = $payload['grid_id'];
        }
        if ((int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0) > 0) {
            $targetPayload['user_id'] = (int) ($payload['user_id'] ?? $payload['factor_user_id']);
        }
        $subject = $this->resolveRequestSubject($targetPayload);
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $userId = (int) $subject['user_id'];
        $brandId = (string) ($payload['brand_id'] ?? '');
        $branchId = (string) ($payload['branch_id'] ?? '');
        $moduleKey = (string) ($payload['module_key'] ?? '');
        $level = (string) ($payload['access_level'] ?? 'viewer');
        if ($userId <= 0 || $userId === $actorUserId) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'An administrator cannot grant this module to their own account through this endpoint.',
                'source' => 'factor_api',
            ));
        }
        $result = (new FactorModuleAccessService())->grantModule($actorUserId, $userId, $brandId, $branchId, $moduleKey, $level);
        $result['user_id'] = $userId;
        $result['grid_id'] = $subject['grid_id'];
        $result['actor_user_id'] = $actorUserId;
        $result['actor_grid_id'] = $actor['grid_id'];
        $code = !empty($result['success']) ? 200 : 403;
        return $this->response->setStatusCode($code)->setJSON(array(
            'success' => !empty($result['success']),
            'message' => (string) ($result['message'] ?? ''),
            'data' => $result,
            'source' => 'factor_api',
        ));
    }

    /**
     * Remove one Factor grant from user_module_access. Does not change the access table.
     */
    public function revoke()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $proof = (string) ($this->request->getHeaderLine('X-Factor-Actor-Proof') ?? '');
        $actor = \App\Services\Factor\FactorRequestIdentity::resolveActorFromProof($proof);
        if (empty($actor['ok'])) {
            return $this->identityFailure($actor);
        }
        $actorUserId = (int) $actor['user_id'];
        $this->rememberVerifiedGrid($actor);
        $payload = $this->gridFirstPayload($this->payload());
        $targetPayload = array();
        if (array_key_exists('grid_id', $payload)) {
            $targetPayload['grid_id'] = $payload['grid_id'];
        }
        if ((int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0) > 0) {
            $targetPayload['user_id'] = (int) ($payload['user_id'] ?? $payload['factor_user_id']);
        }
        $subject = $this->resolveRequestSubject($targetPayload);
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $userId = (int) $subject['user_id'];
        $brandId = (string) ($payload['brand_id'] ?? '');
        $branchId = (string) ($payload['branch_id'] ?? '');
        $moduleKey = (string) ($payload['module_key'] ?? '');
        if ($userId <= 0 || trim($brandId) === '' || trim($moduleKey) === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'grid_id, brand_id and module_key are required.',
                'source' => 'factor_api',
            ));
        }
        $result = (new FactorModuleAccessService())->revokeModule($actorUserId, $userId, $brandId, $branchId, $moduleKey);
        $result['user_id'] = $userId;
        $result['grid_id'] = $subject['grid_id'];
        $result['actor_user_id'] = $actorUserId;
        $result['actor_grid_id'] = $actor['grid_id'];
        $code = !empty($result['success']) ? 200 : 403;
        return $this->response->setStatusCode($code)->setJSON(array(
            'success' => !empty($result['success']),
            'message' => (string) ($result['message'] ?? ''),
            'data' => $result,
            'source' => 'factor_api',
        ));
    }

    /**
     * One entry decision for the signed-in actor. A posted user id cannot select someone else.
     */
    public function authorizeEntry()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $actor = \App\Services\Factor\FactorRequestIdentity::resolveActorFromProof((string) ($this->request->getHeaderLine('X-Factor-Actor-Proof') ?? ''));
        if (empty($actor['ok'])) {
            return $this->identityFailure($actor);
        }
        $actorUserId = (int) $actor['user_id'];
        $this->rememberVerifiedGrid($actor);
        $payload = $this->payload();
        $postedUser = (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0);
        if ($postedUser > 0 && $postedUser !== $actorUserId) {
            return $this->identityFailure(\App\Services\Factor\FactorRequestIdentity::fail('ACTOR_MISMATCH', 'The caller cannot authorize a different user.'));
        }
        if (array_key_exists('grid_id', $payload)) {
            $self = $this->resolveRequestSubject(array(
                'user_id' => $actorUserId,
                'grid_id' => $payload['grid_id'],
            ));
            if (empty($self['ok'])) {
                return $this->identityFailure($self);
            }
        }
        $decision = (new \App\Services\Factor\FactorEntryAuthorizationService())->decide(
            $actorUserId,
            (string) ($payload['email'] ?? ''),
            (string) ($payload['brand_id'] ?? ''),
            (string) ($payload['branch_id'] ?? ''),
            (string) ($payload['module_key'] ?? '')
        );
        $decision['user_id'] = $actorUserId;
        $decision['grid_id'] = $actor['grid_id'];
        $allowed = !empty($decision['allowed']);
        return $this->response->setStatusCode($allowed ? 200 : 403)->setJSON(array(
            'success' => $allowed,
            'message' => (string) ($decision['message'] ?? ''),
            'error_code' => $allowed ? '' : (string) ($decision['denial_reason'] ?? 'MODULE_ACCESS_DENIED'),
            'data' => $decision,
            'source' => 'factor_api',
        ));
    }

    /**
     * Brands and branches opened by an active module grant.
     */
    public function contexts()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = $this->payload();
        $subject = $this->resolveRequestSubject($payload);
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $moduleKey = (string) ($payload['module_key'] ?? $payload['module'] ?? '');
        if (trim($moduleKey) === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'grid_id and module_key are required.',
                'source' => 'factor_api',
            ));
        }
        $contexts = (new FactorModuleAccessService())->contexts((int) $subject['user_id'], $moduleKey);
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Module contexts loaded.',
            'data' => array(
                'user_id' => (int) $subject['user_id'],
                'grid_id' => $subject['grid_id'],
                'module_key' => $moduleKey,
                'contexts' => $contexts,
            ),
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }

    /**
     * @return array
     */
    protected function payload()
    {
        $json = $this->request->getJSON(true);
        if (!is_array($json)) {
            $json = array();
        }
        $get = $this->request->getGet();
        $post = $this->request->getPost();
        if (!is_array($get)) {
            $get = array();
        }
        if (!is_array($post)) {
            $post = array();
        }
        return array_merge($get, $post, $json);
    }
}
