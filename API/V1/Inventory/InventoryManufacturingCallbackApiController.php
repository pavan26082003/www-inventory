<?php

namespace Api\V1\Inventory;

use App\Models\Inventory\InventoryManufacturingIntegrationModel;
use CodeIgniter\RESTful\ResourceController;

/**
 * Transport endpoint for future Manufacturing -> Inventory callbacks.
 *
 * Security:
 * - Disabled by default.
 * - Requires active integration settings and a shared integration key.
 * - The key is supplied in X-Inventory-Integration-Key.
 * - Only its SHA-256 hash is stored by Inventory.
 *
 * This controller does not post stock. It records and validates callback state.
 * PHP 7.4.33 compatible.
 */
class InventoryManufacturingCallbackApiController extends ResourceController
{
    protected $format = 'json';

    public function receive()
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $post = $this->request->getPost();
            $payload = is_array($post) ? $post : array();
        }

        $key = trim((string) $this->request->getHeaderLine('X-Inventory-Integration-Key'));
        $context = array(
            'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($payload['brand_id'] ?? ''),
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($payload['branch_id'] ?? 0),
            'user_id' => 0,
            'permissions' => array(),
        );

        try {
            $result = (new InventoryManufacturingIntegrationModel())->receiveCallback($context, $payload, $key);
            return $this->respond(array(
                'success' => true,
                'message' => !empty($result['duplicate'])
                    ? 'Manufacturing callback already processed.'
                    : 'Manufacturing callback accepted.',
                'data' => $result,
            ), 200);
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            $status = 422;
            if (stripos($message, 'authentication failed') !== false) {
                $status = 401;
            } elseif (stripos($message, 'callbacks are disabled') !== false) {
                $status = 403;
            } elseif (stripos($message, 'does not belong') !== false || stripos($message, 'not found') !== false || stripos($message, 'no inventory manufacturing handoff') !== false) {
                $status = 404;
            } elseif (stripos($message, 'already used with a different payload') !== false
                || stripos($message, 'already being processed') !== false
                || stripos($message, 'previous manufacturing callback is waiting') !== false) {
                $status = 409;
            } elseif (stripos($message, 'install the manufacturing integration readiness') !== false
                || stripos($message, 'erp synchronization failed') !== false) {
                $status = 503;
            }

            return $this->respond(array(
                'success' => false,
                'message' => $message,
                'data' => array(),
            ), $status);
        }
    }
}
