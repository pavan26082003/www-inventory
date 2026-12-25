<?php

namespace Api\V1\Factor;

use App\Services\Factor\FactorOwnershipService;
use CodeIgniter\Controller;

/**
 * Current brand-owner check. Service API key required.
 * Does not read brands.user_id and does not create grants.
 * PHP 7.4.33 compatible.
 */
class FactorOwnershipApiController extends Controller
{
    use FactorApiAuthTrait;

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
        if (trim($brandId) === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'grid_id and brand_id are required.',
                'source' => 'factor_api',
            ));
        }
        $data = (new FactorOwnershipService())->decide($userId, $brandId);
        $data['user_id'] = $userId;
        $data['grid_id'] = $subject['grid_id'];
        return $this->response->setJSON(array(
            'success' => true,
            'message' => !empty($data['is_current_owner']) ? 'Current brand owner confirmed.' : 'This user is not the current brand owner.',
            'data' => $data,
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
