<?php

namespace Api\V1\Factor;

use App\Controllers\Security_Controller;
use App\Services\Factor\FactorBrandProfileService;

/**
 * GET /api/v1/factor/brand-profile?brand_id=
 * Read-only brand profile for a module the signed-in user already belongs to.
 * PHP 7.4 compatible.
 */
class FactorBrandApiController extends Security_Controller
{
    use FactorApiAuthTrait;

    public function __construct()
    {
        parent::__construct(false);
    }

    public function show()
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = array();
        }
        $posted = $this->request->getPost();
        if (is_array($posted)) {
            $payload = array_merge($posted, $payload);
        }
        $brandId = strtoupper(trim((string) ($this->request->getGet('brand_id') ?? ($payload['brand_id'] ?? ''))));
        if ($this->hasApiKey()) {
            $identityPayload = array_merge($this->request->getGet() ?: array(), $payload);
            $subject = $this->resolveRequestSubject($identityPayload);
            if (empty($subject['ok'])) {
                return $this->identityFailure($subject);
            }
            $actorId = (int) $subject['user_id'];
        } else {
            $actorId = isset($this->login_user) && !empty($this->login_user->id) ? (int) $this->login_user->id : 0;
        }
        if ($actorId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(array(
                'success' => false,
                'message' => 'Sign in is required.',
                'source' => 'factor_api',
            ));
        }
        if (\App\Services\Factor\FactorGridIdentity::clean(\App\Services\Factor\FactorActorGrid::forUserId($actorId)) === '') {
            return $this->identityFailure(\App\Services\Factor\FactorRequestIdentity::fail('GRID_REQUIRED', 'This account has no GRID ID. Access is blocked.'));
        }
        $result = (new FactorBrandProfileService())->forUser($actorId, $brandId);
        if (empty($result['ok'])) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => (string) ($result['message'] ?? 'Factor brand is not available.'),
                'source' => 'factor_api',
            ));
        }
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Factor brand loaded.',
            'data' => $result['brand'],
            'source' => 'factor_api',
        ));
    }

    public function saveLogo()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $actor = \App\Services\Factor\FactorRequestIdentity::resolveActorFromProof(
            (string) $this->request->getHeaderLine('X-Factor-Actor-Proof')
        );
        if (empty($actor['ok'])) {
            return $this->identityFailure($actor);
        }
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = array();
        }
        $posted = $this->request->getPost();
        if (is_array($posted)) {
            $payload = array_merge($posted, $payload);
        }
        $brandId = strtoupper(trim((string) ($payload['brand_id'] ?? '')));
        $path = trim((string) ($payload['logo_path'] ?? ''));
        $result = (new FactorBrandProfileService())->updateLogo((int) $actor['user_id'], $brandId, $path);
        if (empty($result['ok'])) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => (string) ($result['message'] ?? 'Factor brand logo was not saved.'),
                'source' => 'factor_api',
            ));
        }
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Factor brand logo saved.',
            'data' => array('logo_path' => (string) ($result['logo_path'] ?? '')),
            'source' => 'factor_api',
        ));
    }
}
