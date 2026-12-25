<?php

namespace Api\V1\Factor;

use App\Models\Factor\FactorModuleLaunchModel;
use CodeIgniter\Controller;

/**
 * API-key discovery of an authorized brand and branch.
 * The browser applist remains the caller of the session launch check.
 * PHP 7.4.33 compatible.
 */
class FactorModuleLaunchDiscoverApiController extends Controller
{
    use FactorApiAuthTrait;

    public function discover()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getPost() ?: array());
        $subject = $this->resolveRequestSubject($payload);
        if (empty($subject['ok'])) {
            return $this->identityFailure($subject);
        }
        $keys = array();
        if (isset($payload['module_keys']) && is_array($payload['module_keys'])) {
            $keys = $payload['module_keys'];
        } elseif (trim((string) ($payload['module_key'] ?? '')) !== '') {
            $keys = array((string) $payload['module_key']);
        }
        if (!$keys) {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'module_key is required.',
                'source' => 'factor_api',
            ));
        }
        $resolved = (new FactorModuleLaunchModel())->resolveOpen(
            (int) $subject['user_id'],
            $keys,
            (string) ($payload['brand_id'] ?? ''),
            (string) ($payload['branch_id'] ?? '')
        );
        $resolved['user_id'] = (int) $subject['user_id'];
        $resolved['grid_id'] = $subject['grid_id'];
        return $this->response->setJSON(array(
            'success' => true,
            'message' => trim((string) ($resolved['brand_id'] ?? '')) !== '' ? 'Launch scope loaded.' : 'No launch scope is available.',
            'data' => $resolved,
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }
}
