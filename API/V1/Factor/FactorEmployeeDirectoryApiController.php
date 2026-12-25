<?php

namespace Api\V1\Factor;

use App\Services\Factor\FactorActorProof;
use App\Services\Factor\FactorEmployeeDirectoryService;
use App\Services\Factor\FactorEntryAuthorizationService;
use CodeIgniter\Controller;

/**
 * HTTP boundary for the shared Factor employee directory page.
 * The page does not call the directory service itself.
 * PHP 7.4.33 compatible.
 */
class FactorEmployeeDirectoryApiController extends Controller
{
    use FactorApiAuthTrait;

    public function handle()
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
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array());
        $postedUser = (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0);
        if ($postedUser > 0 && $postedUser !== $actorUserId) {
            return $this->identityFailure(\App\Services\Factor\FactorRequestIdentity::fail('ACTOR_MISMATCH', 'The caller cannot act as a different user.'));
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
        $appId = strtolower(trim((string) ($payload['app_id'] ?? '')));
        $service = new FactorEmployeeDirectoryService();
        $moduleKey = $service->moduleKey($appId);
        if ($moduleKey === '' || $appId === 'finance') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'This directory is not available for that module.',
                'error_code' => 'INVALID_REQUEST',
                'data' => null,
                'source' => 'factor_api',
            ));
        }
        $brandId = (string) ($payload['brand_id'] ?? '');
        $branchId = (string) ($payload['branch_id'] ?? '');
        $decision = (new FactorEntryAuthorizationService())->decide(
            $actorUserId,
            (string) ($payload['email_actor'] ?? ''),
            $brandId,
            $branchId,
            $moduleKey
        );
        if (empty($decision['allowed'])) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => (string) ($decision['message'] ?? 'Factor access was denied.'),
                'error_code' => (string) ($decision['denial_reason'] ?? 'MODULE_ACCESS_DENIED'),
                'data' => array(
                    'allowed' => false,
                    'brand_id' => (string) ($decision['brand_id'] ?? $brandId),
                    'branch_id' => (string) ($decision['branch_id'] ?? $branchId),
                    'result' => array(),
                ),
                'source' => 'factor_api',
            ));
        }
        $brandId = (string) ($decision['brand_id'] ?? $brandId);
        $branchId = (string) ($decision['auth_branch_id'] ?? $decision['branch_id'] ?? $branchId);
        $action = strtolower(trim((string) ($payload['directory_action'] ?? '')));
        $result = array();
        $message = '';
        if ($action === 'search') {
            $result = $service->search($actorUserId, $brandId, (string) ($payload['query'] ?? ''));
            $message = (string) ($result['message'] ?? '');
        } elseif ($action === 'save') {
            $result = $service->savePending(
                $actorUserId,
                $appId,
                $brandId,
                $branchId,
                (string) ($payload['email'] ?? ''),
                (string) ($payload['display_name'] ?? ''),
                (string) ($payload['role_key'] ?? ''),
                (string) ($payload['grid_id'] ?? '')
            );
            $message = (string) ($result['message'] ?? '');
        } elseif ($action === 'invite') {
            $result = $service->invite($actorUserId, $appId, (int) ($payload['directory_id'] ?? 0));
            $message = (string) ($result['message'] ?? '');
        } elseif ($action === 'activate') {
            $result = $service->activate($actorUserId, $appId, (int) ($payload['directory_id'] ?? 0));
            $message = (string) ($result['message'] ?? '');
        }
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $message,
            'data' => array(
                'allowed' => true,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'message' => $message,
                'result' => $result,
            ),
            'source' => 'factor_api',
        ));
    }
}
