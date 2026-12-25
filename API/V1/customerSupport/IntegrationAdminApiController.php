<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\BrandContext;
use App\Services\CustomerSupport\IntegrationAuthService;
use App\Services\CustomerSupport\IntegrationProductResolver;
use App\Models\CustomerSupport\IntegrationProductMappingModel;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class IntegrationAdminApiController extends IntegrationAdminController
{
    /**
     * @param int $brandId
     * @return array
     */
    public static function activeProducts($brandId)
    {
        return (new \App\Models\CustomerSupport\ProductModel())->getActiveProducts($brandId);
    }

    /**
     * @param int $brandId
     * @return array
     */
    public static function mappingsForBrand($brandId)
    {
        return (new \App\Models\CustomerSupport\IntegrationProductMappingModel())->listForBrand($brandId);
    }

    /**
     * @param int $brandId
     * @param string $code
     * @return array|null
     */
    public static function activeMapping($brandId, $code)
    {
        return (new \App\Models\CustomerSupport\IntegrationProductMappingModel())->findActive((int) $brandId, $code, '');
    }

    /**
     * @param int $productId
     * @param int $brandId
     * @return array|null
     */
    public static function productForBrand($productId, $brandId)
    {
        return (new \App\Models\CustomerSupport\ProductModel())->getProductById((int) $productId, (int) $brandId, true);
    }

    public function create()
    {
        if (!$this->canCustomerSupport('integration.manage') || strtolower((string) $this->request->getMethod()) !== 'post') {
            return redirect()->to(site_url('customer-support/integrations'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();

        try {
            $auth = new IntegrationAuthService();
            $productIds = $this->request->getPost('product_ids');
            if (!is_array($productIds)) {
                $productIds = $productIds !== null && $productIds !== ''
                    ? array($productIds)
                    : array();
            }
            $postedStatus = $this->request->getPost('status');
            $client = $auth->createClient(
                array(
                    'module_code' => $this->request->getPost('module_code'),
                    'name' => $this->request->getPost('name'),
                    'description' => $this->request->getPost('description'),
                    'integration_type' => $this->request->getPost('integration_type'),
                    'product_ids' => $productIds,
                    'scopes' => $this->request->getPost('scopes'),
                    'status' => ($postedStatus !== null && $postedStatus !== '')
                        ? $postedStatus
                        : 'pending_setup',
                    'creation_source' => \App\Services\CustomerSupport\IntegrationProvisioningService::SOURCE_MANUAL
                ),
                isset($this->login_user->id) ? (string) $this->login_user->id : ''
            );

            try {
                $actor = $this->authorizationService->getCurrentContext();
                (new \App\Services\CustomerSupport\SettingsService())->recordSensitiveAction(
                    'integrations',
                    'client_' . (int) $client['id'] . '_created',
                    'Created',
                    array(
                        'factor_user_id' => isset($this->login_user->id) ? (string) $this->login_user->id : '',
                        'person_id' => isset($actor['person']['id']) ? (int) $actor['person']['id'] : 0,
                        'module_code' => isset($client['module_code']) ? $client['module_code'] : ''
                    )
                );
            } catch (\Throwable $ignored) {
            }

            return redirect()->to(site_url('customer-support/integrations'))
                ->with('customer_support_success', 'Integration created. Copy the secret now; it will not be shown again.')
                ->with('cs_integration_secret', isset($client['plain_secret']) ? $client['plain_secret'] : '')
                ->with('cs_integration_client_key', isset($client['client_key']) ? $client['client_key'] : '');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/integrations'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function update($id)
    {
        if (!$this->canCustomerSupport('integration.manage') || strtolower((string) $this->request->getMethod()) !== 'post') {
            return redirect()->to(site_url('customer-support/integrations'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();

        try {
            $productIds = $this->request->getPost('product_ids');
            if (!is_array($productIds)) {
                $productIds = $productIds !== null && $productIds !== ''
                    ? array($productIds)
                    : array();
            }
            (new IntegrationAuthService())->updateClient(
                (int) $id,
                array(
                    'name' => $this->request->getPost('name'),
                    'integration_type' => $this->request->getPost('integration_type'),
                    'product_ids' => $productIds,
                    'scopes' => $this->request->getPost('scopes'),
                    'status' => $this->request->getPost('status')
                ),
                isset($this->login_user->id) ? (string) $this->login_user->id : ''
            );

            return redirect()->to(site_url('customer-support/integrations'))
                ->with('customer_support_success', 'Integration updated.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/integrations'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function testConnection($id)
    {
        if (
            !$this->canCustomerSupport('integration.view')
            && !$this->canCustomerSupport('integration.manage')
        ) {
            return $this->jsonFail('Access denied.', 403);
        }

        $this->requireCustomerSupportBrandId();
        $result = (new IntegrationAuthService())->testConnection((int) $id);

        return $this->response->setJSON(array(
            'success' => !empty($result['ok']),
            'data' => $result,
            'message' => isset($result['message']) ? $result['message'] : ''
        ));
    }

    public function instructions($id)
    {
        if (
            !$this->canCustomerSupport('integration.view')
            && !$this->canCustomerSupport('integration.manage')
        ) {
            return $this->jsonFail('Access denied.', 403);
        }

        $this->requireCustomerSupportBrandId();
        $auth = new IntegrationAuthService();
        $probe = $auth->testConnection((int) $id);
        if (empty($probe['client_key']) && empty($probe['module_code'])) {
            return $this->jsonFail('Integration was not found in this workspace.', 404);
        }

        $base = rtrim(site_url('api/v1/customer-support'), '/');
        $products = isset($probe['allowed_products']) && is_array($probe['allowed_products'])
            ? $probe['allowed_products']
            : array();
        $exampleProductId = !empty($products[0]['product_id']) ? (int) $products[0]['product_id'] : 0;
        $source = isset($probe['module_code']) ? (string) $probe['module_code'] : 'YOUR_SOURCE';

        return $this->response->setJSON(array(
            'success' => true,
            'data' => array(
                'api_base_url' => $base,
                'auth_headers' => array(
                    'Authorization: Bearer <integration_secret>',
                    'X-CS-Integration-Key: <integration_secret>',
                    'Content-Type: application/json',
                    'Idempotency-Key: <unique-request-key>'
                ),
                'allowed_product_ids' => array_map(function ($row) {
                    return isset($row['product_id']) ? (int) $row['product_id'] : 0;
                }, $products),
                'allowed_products' => $products,
                'supported_scopes' => isset($probe['scopes']) ? $probe['scopes'] : array(),
                'create_ticket_endpoint' => $base . '/tickets',
                'example_request' => array(
                    'source_module' => $source,
                    'product_id' => $exampleProductId > 0 ? $exampleProductId : null,
                    'subject' => 'Device fails to connect to Wi-Fi',
                    'description' => 'Customer reports the device cannot join the network.',
                    'priority' => 'Medium',
                    'context' => array(
                        'record_type' => 'DEVICE',
                        'record_id' => 'device-123',
                        'record_reference' => 'Smart Plug #123'
                    ),
                    'customer_id' => null,
                    'factor_user_id' => null,
                    'requester_name' => 'Required for module-asserted identity',
                    'requester_email' => null
                ),
                'example_response' => array(
                    'success' => true,
                    'data' => array(
                        'ticket_number' => 'TKT-YYYY-000000',
                        'status' => 'New'
                    )
                ),
                'errors' => array(
                    'UNAUTHORIZED' => 'Invalid or rotated credentials.',
                    'FORBIDDEN' => 'Credential cannot access that source or workspace.',
                    'PRODUCT_NOT_ALLOWED' => 'product_id is not authorized for this integration.',
                    'PRODUCT_MAPPING_REQUIRED' => 'No product authorization/mapping is configured.',
                    'CUSTOMER_CONTEXT_UNRESOLVED' => 'Customer identity mapping is missing or incomplete.',
                    'VALIDATION_ERROR' => 'Request fields failed validation.'
                ),
                'idempotency' => 'Send Idempotency-Key on create. Repeating the same key with the same body returns the original ticket and does not create a duplicate.',
                'credential_safety' => 'Store the secret only on trusted application backends. Never embed secrets in public mobile apps, firmware, or public URLs. Secrets are shown once at create/rotate and only a hash is stored.',
                'demo_secret_notice' => 'Examples never include a real working secret.'
            )
        ));
    }

    public function requestLogs($id)
    {
        if (!$this->canCustomerSupport('api.integration.audit')
            && !$this->canCustomerSupport('integration.manage')
        ) {
            return $this->jsonFail('Access denied.', 403);
        }

        $this->requireCustomerSupportBrandId();
        $brandId = (int) BrandContext::current()->getBrandId();
        $client = (new IntegrationAuthService())->listPublicClients();
        $found = null;
        foreach ($client as $row) {
            if ((int) $row['id'] === (int) $id) {
                $found = $row;
                break;
            }
        }
        if (!$found) {
            return $this->jsonFail('Integration was not found in this workspace.', 404);
        }

        $logs = (new \App\Models\CustomerSupport\IntegrationRequestModel())->listForClient((int) $id, 50);
        return $this->response->setJSON(array(
            'success' => true,
            'data' => array(
                'client_id' => (int) $id,
                'support_brand_id' => $brandId,
                'requests' => $logs
            )
        ));
    }

    /**
     * @param string $message
     * @param int $status
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function jsonFail($message, $status)
    {
        return $this->response->setStatusCode((int) $status)->setJSON(array(
            'success' => false,
            'message' => (string) $message
        ));
    }

    public function disable($id)
    {
        return $this->setStatus($id, 'disabled');
    }

    public function enable($id)
    {
        return $this->setStatus($id, 'active');
    }

    public function rotate($id)
    {
        $wantsJson = $this->wantsJsonResponse();
        if (!$this->canCustomerSupport('integration.manage') || strtolower((string) $this->request->getMethod()) !== 'post') {
            if ($wantsJson) {
                return $this->jsonFail('Access denied.', 403);
            }

            return redirect()->to(site_url('customer-support/integrations'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $client = (new IntegrationAuthService())->rotateSecret((int) $id);
            try {
                $actor = $this->authorizationService->getCurrentContext();
                (new \App\Services\CustomerSupport\SettingsService())->recordSensitiveAction(
                    'integrations',
                    'client_' . (int) $id . '_secret',
                    'Rotated',
                    array(
                        'factor_user_id' => isset($this->login_user->id) ? (string) $this->login_user->id : '',
                        'person_id' => isset($actor['person']['id']) ? (int) $actor['person']['id'] : 0
                    )
                );
            } catch (\Throwable $ignored) {
            }

            $plainSecret = isset($client['plain_secret']) ? (string) $client['plain_secret'] : '';
            // Never log the plain secret. Audit above records action only.
            if ($wantsJson) {
                $safeClient = $client;
                unset($safeClient['plain_secret']);

                return $this->response
                    ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private')
                    ->setHeader('Pragma', 'no-cache')
                    ->setJSON(array(
                        'success' => true,
                        'message' => 'Credential rotated. Copy the new secret now; it will not be shown again.',
                        'data' => array(
                            'client' => $safeClient,
                            'client_key' => isset($client['client_key']) ? (string) $client['client_key'] : '',
                            'plain_secret' => $plainSecret,
                            'secret_hint' => isset($client['secret_hint']) ? (string) $client['secret_hint'] : '',
                            'credentials_rotated_at' => isset($client['credentials_rotated_at'])
                                ? (string) $client['credentials_rotated_at']
                                : ''
                        ),
                        'csrfHash' => csrf_hash()
                    ));
            }

            return redirect()->to(site_url('customer-support/integrations'))
                ->with('customer_support_success', 'Credential rotated. Copy the new secret now.')
                ->with('cs_integration_secret', $plainSecret)
                ->with('cs_integration_client_key', isset($client['client_key']) ? (string) $client['client_key'] : '');
        } catch (\Throwable $e) {
            if ($wantsJson) {
                return $this->jsonFail($e->getMessage() !== '' ? $e->getMessage() : 'Credential rotation failed.', 422);
            }

            return redirect()->to(site_url('customer-support/integrations'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    /**
     * @return bool
     */
    protected function wantsJsonResponse()
    {
        $requested = strtolower((string) $this->request->getHeaderLine('X-Requested-With'));
        if ($requested === 'xmlhttprequest') {
            return true;
        }
        $accept = strtolower((string) $this->request->getHeaderLine('Accept'));

        return strpos($accept, 'application/json') !== false;
    }

    public function saveProductMapping()
    {
        if (!$this->canCustomerSupport('integration.manage') || strtolower((string) $this->request->getMethod()) !== 'post') {
            return redirect()->to(site_url('customer-support/integrations/module-mapping'))
                ->with('customer_support_error', 'Access denied.');
        }

        $brandId = (int) BrandContext::current()->getBrandId();
        $saved = (new IntegrationProductResolver())->save(
            $brandId,
            $this->request->getPost('module_code'),
            $this->request->getPost('record_type'),
            (int) $this->request->getPost('product_id'),
            isset($this->login_user->id) ? (string) $this->login_user->id : ''
        );
        if (empty($saved['ok'])) {
            return redirect()->to(site_url('customer-support/integrations/module-mapping'))
                ->with('customer_support_error', isset($saved['message']) ? $saved['message'] : 'The product mapping could not be saved.');
        }

        return redirect()->to(site_url('customer-support/integrations/module-mapping'))
            ->with('customer_support_success', 'Product mapping saved.');
    }

    public function disableProductMapping($id)
    {
        if (!$this->canCustomerSupport('integration.manage') || strtolower((string) $this->request->getMethod()) !== 'post') {
            return redirect()->to(site_url('customer-support/integrations/module-mapping'))
                ->with('customer_support_error', 'Access denied.');
        }

        $brandId = (int) BrandContext::current()->getBrandId();
        $actor = isset($this->login_user->id) ? (string) $this->login_user->id : '';
        (new IntegrationProductMappingModel())->disable((int) $id, $brandId, $actor);

        return redirect()->to(site_url('customer-support/integrations/module-mapping'))
            ->with('customer_support_success', 'Product mapping disabled.');
    }
}
