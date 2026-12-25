<?php

namespace Api\V1\Factor;

use App\Controllers\Security_Controller;
use App\Services\Factor\FactorAuthorizationService;
use App\Services\Factor\FactorModuleAccessMutator;
use App\Services\Factor\FactorMembershipOnboardingService;

/**
 * Versioned Factor authorization API.
 * /api/v1/factor/*
 *
 * Browser calls use the signed-in session. Never trust user_id from the URL
 * as proof of authentication.
 * PHP 7.4 compatible.
 */
class FactorAuthorizationApiController extends Security_Controller
{
    /** @var FactorAuthorizationService */
    private $auth;

    /** @var FactorModuleAccessMutator */
    private $mutator;

    public function __construct()
    {
        parent::__construct(false);
        $this->auth = new FactorAuthorizationService();
        $this->mutator = new FactorModuleAccessMutator($this->auth);
    }

    /**
     * POST /api/v1/factor/authorize
     * Body: brand_id, branch_id, module_key
     */
    public function authorize()
    {
        $actor = $this->verifiedSessionActor();
        if (empty($actor['ok'])) {
            return $this->error(401, 'authentication_required', 'Sign in is required.');
        }
        $actorId = (int) $actor['user_id'];
        $payload = $this->jsonBody();
        $gridError = $this->rejectActorGrid($actor, $payload);
        if ($gridError !== null) {
            return $gridError;
        }
        $decision = $this->auth->authorizeModule(
            $actorId,
            $payload['brand_id'] ?? '',
            $payload['branch_id'] ?? '',
            $payload['module_key'] ?? ''
        );
        $decision['user_id'] = $actorId;
        $decision['grid_id'] = $actor['grid_id'];
        $status = !empty($decision['allowed']) ? 200 : 403;
        return $this->respond($decision, $status);
    }

    /**
     * GET /api/v1/factor/brands
     * Membership discovery for the authenticated session actor only.
     */
    public function brands()
    {
        $actorId = $this->actorUserId();
        if ($actorId <= 0) {
            return $this->error(401, 'authentication_required', 'Sign in is required.');
        }
        $result = $this->auth->listAuthorizedBrands($actorId);
        $status = !empty($result['ok']) ? 200
            : ((string) ($result['reason_code'] ?? '') === 'FACTOR_UNAVAILABLE' ? 503 : 403);
        return $this->respond($result, $status);
    }

    /**
     * GET /api/v1/factor/modules?brand_id=
     */
    public function modules()
    {
        $actorId = $this->actorUserId();
        if ($actorId <= 0) {
            return $this->error(401, 'authentication_required', 'Sign in is required.');
        }
        $brandId = (string) ($this->request->getGet('brand_id') ?? '');
        $targetId = (int) ($this->request->getGet('user_id') ?? 0);
        // Only self, or CC/owner managing another user through grant endpoints.
        if ($targetId > 0 && $targetId !== $actorId) {
            return $this->error(403, 'forbidden', 'Use an authorized management endpoint to inspect another user.');
        }
        $result = $this->auth->listAssignedModules($actorId, $brandId);
        return $this->respond($result, !empty($result['ok']) ? 200 : 400);
    }

    /**
     * GET /api/v1/factor/branches?brand_id=
     */
    public function branches()
    {
        $actorId = $this->actorUserId();
        if ($actorId <= 0) {
            return $this->error(401, 'authentication_required', 'Sign in is required.');
        }
        $brandId = (string) ($this->request->getGet('brand_id') ?? '');
        $result = $this->auth->listAuthorizedBranches($actorId, $brandId);
        return $this->respond($result, !empty($result['ok']) ? 200 : 400);
    }

    /**
     * POST /api/v1/factor/memberships/ensure
     * Membership onboarding is NOT a module grant. Only current brand Owners
     * or Control Center Super Admins can create a missing branch membership.
     */
    public function ensureMembership()
    {
        $actorId = $this->actorUserId();
        if ($actorId <= 0) {
            return $this->error(401, 'authentication_required', 'Sign in is required.');
        }
        $payload = $this->jsonBody();
        if (($payload['confirm_membership'] ?? '') !== 'onboard_employee_for_company') {
            return $this->error(422, 'confirmation_required', 'Confirm company membership onboarding before continuing.');
        }
        $target = $this->resolveTarget($payload);
        if ($target instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $target;
        }
        $result = (new FactorMembershipOnboardingService($this->auth))->ensureBranchMembership(
            $actorId,
            (int) $target['user_id'],
            (string) ($payload['brand_id'] ?? ''),
            (string) ($payload['branch_id'] ?? '')
        );
        return $this->respond($result, !empty($result['ok']) ? 200 : 403);
    }

    /**
     * POST /api/v1/factor/modules/grant
     * Body: target_user_id, brand_id, module_key, branch_id?, delegated_module?, reinstate_membership?
     */
    public function grantModule()
    {
        $actorId = $this->actorUserId();
        if ($actorId <= 0) {
            return $this->error(401, 'authentication_required', 'Sign in is required.');
        }
        $payload = $this->jsonBody();
        $moduleKey = (string) ($payload['module_key'] ?? '');
        $options = array(
            'delegated_module' => (string) ($payload['delegated_module'] ?? $moduleKey),
            'reinstate_membership' => !empty($payload['reinstate_membership']),
        );
        $target = $this->resolveTarget($payload);
        if ($target instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $target;
        }
        $result = $this->mutator->grantModule(
            $actorId,
            (int) $target['user_id'],
            $payload['brand_id'] ?? '',
            $moduleKey,
            $payload['branch_id'] ?? '',
            $options
        );
        return $this->respond($result, !empty($result['ok']) ? 200 : 403);
    }

    /**
     * POST /api/v1/factor/modules/revoke
     */
    public function revokeModule()
    {
        $actorId = $this->actorUserId();
        if ($actorId <= 0) {
            return $this->error(401, 'authentication_required', 'Sign in is required.');
        }
        $payload = $this->jsonBody();
        $moduleKey = (string) ($payload['module_key'] ?? '');
        $options = array(
            'delegated_module' => (string) ($payload['delegated_module'] ?? $moduleKey),
        );
        $target = $this->resolveTarget($payload);
        if ($target instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $target;
        }
        $result = $this->mutator->revokeModule(
            $actorId,
            (int) $target['user_id'],
            $payload['brand_id'] ?? '',
            $moduleKey,
            $payload['branch_id'] ?? '',
            $options
        );
        return $this->respond($result, !empty($result['ok']) ? 200 : 403);
    }

    /**
     * @return int
     */
    private function actorUserId()
    {
        if (!isset($this->login_user) || empty($this->login_user->id)) {
            return 0;
        }
        return (int) $this->login_user->id;
    }

    /**
     * @return array<string,mixed>
     */
    private function verifiedSessionActor()
    {
        $actorId = $this->actorUserId();
        if ($actorId <= 0) {
            return array('ok' => false, 'user_id' => 0, 'grid_id' => null);
        }
        try {
            $stored = \App\Services\Factor\FactorActorGrid::forUserId($actorId);
            $resolved = (new \App\Services\Factor\FactorGridIdentity())->resolve(0, (string) $stored, 0, null, false);
        } catch (\Throwable $e) {
            $resolved = array('ok' => false);
        }
        if (empty($resolved['ok'])) {
            return array('ok' => false, 'user_id' => 0, 'grid_id' => null);
        }
        try {
            $session = session();
            if ($session) {
                $session->set('factor_grid_id', $resolved['grid_id']);
                $session->set('factor_grid_verified', 1);
            }
        } catch (\Throwable $e) {
        }
        return $resolved;
    }

    /**
     * @param array<string,mixed> $actor
     * @param array<string,mixed> $payload
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    private function rejectActorGrid(array $actor, array $payload)
    {
        if (!array_key_exists('actor_grid_id', $payload) && !array_key_exists('grid_id', $payload)) {
            return null;
        }
        $grid = array_key_exists('actor_grid_id', $payload) ? $payload['actor_grid_id'] : $payload['grid_id'];
        $resolved = (new \App\Services\Factor\FactorGridIdentity())->resolve((int) $actor['user_id'], $grid, (int) $actor['user_id'], null, false);
        if (empty($resolved['ok'])) {
            return $this->error(
                \App\Services\Factor\FactorRequestIdentity::httpStatus((string) ($resolved['error_code'] ?? 'GRID_MISMATCH')),
                (string) ($resolved['error_code'] ?? 'GRID_MISMATCH'),
                (string) ($resolved['message'] ?? 'GRID ID was rejected.')
            );
        }
        return null;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>|\CodeIgniter\HTTP\ResponseInterface
     */
    private function resolveTarget(array $payload)
    {
        $targetGrid = '';
        if (array_key_exists('target_grid_id', $payload)) {
            $targetGrid = trim((string) $payload['target_grid_id']);
        } elseif (array_key_exists('grid_id', $payload)) {
            $targetGrid = trim((string) $payload['grid_id']);
        }
        $target = array();
        if ($targetGrid !== '') {
            $target['grid_id'] = $targetGrid;
        } else {
            return $this->error(403, 'GRID_REQUIRED', 'GRID ID is required. Access is blocked.');
        }
        $resolved = \App\Services\Factor\FactorRequestIdentity::resolveSubject($target);
        if (empty($resolved['ok'])) {
            return $this->error(
                \App\Services\Factor\FactorRequestIdentity::httpStatus((string) ($resolved['error_code'] ?? 'INVALID_REQUEST')),
                (string) ($resolved['error_code'] ?? 'INVALID_REQUEST'),
                (string) ($resolved['message'] ?? 'Target identity was rejected.')
            );
        }
        return $resolved;
    }

    /**
     * @return array<string,mixed>
     */
    private function jsonBody()
    {
        $raw = $this->request->getBody();
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    private function respond(array $payload, $status = 200)
    {
        return $this->response->setStatusCode((int) $status)->setJSON($payload);
    }

    private function error($status, $code, $message)
    {
        return $this->respond(array(
            'ok' => false,
            'allowed' => false,
            'reason_code' => strtoupper((string) $code),
            'message' => (string) $message,
        ), $status);
    }
}
