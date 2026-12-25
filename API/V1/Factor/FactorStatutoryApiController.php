<?php

namespace Api\V1\Factor;

use App\Services\Factor\FactorStatutoryIdentityService;
use CodeIgniter\Controller;

/** Factor person-level statutory identifiers API. PHP 7.4.33. */
class FactorStatutoryApiController extends Controller
{
    use FactorApiAuthTrait;

    public function health()
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Factor Statutory Identity API is reachable.',
            'data' => array('api' => 'factor_statutory', 'time' => date('c')),
            'source' => 'factor_api',
        ));
    }

    public function getIdentifiers()
    {
        return $this->guarded(function (array $payload, FactorStatutoryIdentityService $service) {
            $reveal = !empty($payload['reveal']) || !empty($payload['unmask']);
            return $service->getForUser(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? $payload['brand_code'] ?? ''),
                $reveal
            );
        }, 'Statutory identifiers loaded.');
    }

    public function saveIdentifiers()
    {
        return $this->guarded(function (array $payload, FactorStatutoryIdentityService $service) {
            return $service->saveForUser(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? $payload['brand_code'] ?? ''),
                $payload
            );
        }, 'Statutory identifiers saved.');
    }

    private function guarded(callable $callback, $okMessage)
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge(
            $this->request->getGet() ?: array(),
            $this->request->getJSON(true) ?: array(),
            $this->request->getPost() ?: array()
        );
        $bound = $this->bindGridFirstServiceCall($payload, (string) $this->request->getHeaderLine('X-Factor-Actor-Proof'));
        if (empty($bound['ok'])) {
            return $this->identityFailure($bound);
        }
        if ((int) ($bound['user_id'] ?? 0) > 0) {
            $payload['user_id'] = (int) $bound['user_id'];
            $payload['factor_user_id'] = (int) $bound['user_id'];
            $payload['grid_id'] = $bound['grid_id'];
        }
        if ((int) ($bound['actor_user_id'] ?? 0) > 0) {
            $payload['actor_user_id'] = (int) $bound['actor_user_id'];
            $payload['actor_grid_id'] = $bound['actor_grid_id'];
        }
        $this->openSensitiveFrame($payload, $bound);
        try {
            $result = $callback($payload, new FactorStatutoryIdentityService());
        } finally {
            $this->closeSensitiveFrame();
        }
        if (is_array($result)) {
            $result['grid_id'] = $bound['grid_id'];
            $result['actor_grid_id'] = $bound['actor_grid_id'];
        }
        return $this->finish($result, $okMessage);
    }

    private function finish(array $result, $okMessage)
    {
        if (empty($result['ok'])) {
            $code = (!empty($result['denial_reason']) && $result['denial_reason'] === 'storage_missing') ? 503 : 403;
            return $this->response->setStatusCode($code)->setJSON(array(
                'success' => false,
                'message' => (string) ($result['message'] ?? 'Unauthorized statutory request.'),
                'data' => $result,
                'source' => 'factor_api',
            ));
        }
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $okMessage,
            'data' => $result,
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }
}
