<?php

namespace Api\V1\Factor;

use App\Services\Factor\FactorActorProof;
use App\Services\Factor\FactorModuleUserOnboardingService;
use CodeIgniter\Controller;

/**
 * One-step Factor employee onboarding: membership, then module grant.
 * The actor comes from a session-minted proof, not the request body.
 * PHP 7.4.33 compatible.
 */
class FactorModuleUserOnboardingApiController extends Controller
{
    use FactorApiAuthTrait;

    public function onboard()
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
        if ($userId <= 0 || trim($brandId) === '' || trim($moduleKey) === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'grid_id, brand_id and module_key are required.',
                'source' => 'factor_api',
            ));
        }
        if ($userId === $actorUserId) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'An administrator cannot onboard their own account through this endpoint.',
                'reason_code' => 'ACTOR_FORBIDDEN',
                'source' => 'factor_api',
            ));
        }

        $result = (new FactorModuleUserOnboardingService())->addToModule(
            $actorUserId,
            $userId,
            $brandId,
            $branchId,
            $moduleKey,
            array(
                'access_level' => $level,
                'module_admin_local' => !empty($payload['module_admin_local']),
            )
        );
        $code = !empty($result['ok']) ? 200 : 403;

        return $this->response->setStatusCode($code)->setJSON(array(
            'success' => !empty($result['ok']),
            'ok' => !empty($result['ok']),
            'message' => (string) ($result['message'] ?? ''),
            'reason_code' => (string) ($result['reason_code'] ?? ''),
            'data' => array_merge($result, array(
                'user_id' => $userId,
                'grid_id' => $subject['grid_id'],
                'actor_user_id' => $actorUserId,
                'actor_grid_id' => $actor['grid_id'],
            )),
            'source' => 'factor_api',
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
