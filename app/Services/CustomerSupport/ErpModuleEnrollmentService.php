<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\IntegrationProductMappingModel;
use App\Models\CustomerSupport\ProductModel;
use Config\CustomerSupportIntegrationModules;
use Config\CustomerSupport_Database;

/**
 * Administrator enrollment of a verified ERP module into an existing support product.
 * The registry client is the only ERP boundary. Tickets cannot register products.
 * PHP 7.4.33 compatible.
 */
class ErpModuleEnrollmentService
{
    /** @var ErpModuleRegistryClient */
    protected $client;

    /**
     * @param ErpModuleRegistryClient|null $client
     */
    public function __construct($client = null)
    {
        $this->client = $client instanceof ErpModuleRegistryClient
            ? $client
            : new ErpModuleRegistryClient();
    }

    /**
     * @return array
     */
    public function enrollmentAvailable()
    {
        $probe = $this->client->listModules('active');
        if (empty($probe['ok'])) {
            return array(
                'ok' => false,
                'code' => 'ERP_MODULE_REGISTRY_UNAVAILABLE',
                'message' => 'Customer Support cannot verify a software module because the ERP module registry is unavailable.'
            );
        }

        return array(
            'ok' => true,
            'code' => '',
            'message' => ''
        );
    }

    /**
     * @param array $payload
     * @return array
     */
    public function rejectTicketRegistration(array $payload)
    {
        unset($payload);

        return array(
            'ok' => false,
            'code' => 'PRODUCT_REGISTRATION_REJECTED',
            'message' => 'A support ticket cannot register or activate a product.'
        );
    }

    /**
     * Browser-posted module ids and registry_proof are not accepted as proof.
     * The source module is verified through the registry client.
     *
     * @param array $verifiedModule
     * @return array
     */
    public function registerVerifiedModule(array $verifiedModule)
    {
        unset($verifiedModule['erp_module_id'], $verifiedModule['registry_proof'], $verifiedModule['product_name'], $verifiedModule['description']);

        return $this->enroll($verifiedModule);
    }

    /**
     * Link, create, or refresh one support product for a bound source module.
     *
     * @param array $request
     * @return array
     */
    public function enroll(array $request)
    {
        $brandId = isset($request['support_brand_id']) ? (int) $request['support_brand_id'] : 0;
        $source = CustomerSupportIntegrationModules::normalize(isset($request['source_module']) ? $request['source_module'] : '');
        $action = isset($request['action']) ? strtolower(trim((string) $request['action'])) : 'link';
        $actorId = isset($request['actor_id']) ? (string) $request['actor_id'] : '';
        $createMapping = !empty($request['create_mapping']);

        if ($brandId <= 0) {
            return $this->failure(422, 'WORKSPACE_REQUIRED', 'A Customer Support workspace is required.');
        }
        if (!in_array($action, array('link', 'create', 'refresh'), true)) {
            return $this->failure(422, 'INVALID_ENROLLMENT', 'Enrollment action is not valid.');
        }
        if (!CustomerSupportIntegrationModules::isKnown($source)) {
            return $this->failure(422, 'UNSUPPORTED_MODULE', 'This source module is not a Customer Support module.');
        }

        $erpKey = CustomerSupportIntegrationModules::erpModuleKey($source);
        if ($erpKey === '') {
            return $this->failure(422, 'SOURCE_MODULE_UNBOUND', 'This source module is not bound to an ERP module.');
        }

        $verified = $this->verifyRegistryModule($erpKey);
        if (empty($verified['ok'])) {
            return $verified;
        }
        $module = $verified['module'];
        if (!$this->statusAllows($action, (string) $module['status'])) {
            return $this->failure(422, 'ERP_MODULE_NOT_ENROLLABLE', 'This ERP module status does not allow that enrollment action.');
        }

        if ($action === 'refresh') {
            return $this->refresh($brandId, $source, $module);
        }

        return $this->write($brandId, $source, $action, $actorId, $createMapping, $module);
    }

    /**
     * @param string $erpKey
     * @return array
     */
    protected function verifyRegistryModule($erpKey)
    {
        $result = $this->client->findByKey($erpKey);
        if (empty($result['ok'])) {
            $code = isset($result['code']) ? (string) $result['code'] : 'PROVIDER_UNAVAILABLE';
            if ($code === 'MODULE_NOT_FOUND') {
                return $this->failure(404, 'ERP_MODULE_NOT_FOUND', 'The ERP module registry has no module with this key.');
            }
            if ($code === 'MALFORMED_RESPONSE') {
                return $this->failure(502, 'ERP_MODULE_REGISTRY_INVALID', 'The ERP module registry returned an invalid response.');
            }
            if ($code === 'UNAUTHORIZED' || $code === 'FORBIDDEN') {
                return $this->failure(503, 'ERP_MODULE_REGISTRY_UNAVAILABLE', 'The ERP module registry rejected the server credential.');
            }

            return $this->failure(503, 'ERP_MODULE_REGISTRY_UNAVAILABLE', 'The ERP module registry is unavailable.');
        }

        $module = isset($result['modules'][0]) && is_array($result['modules'][0]) ? $result['modules'][0] : array();
        $moduleId = isset($module['id']) ? (int) $module['id'] : 0;
        $moduleKey = isset($module['module_key']) ? (string) $module['module_key'] : '';
        $status = isset($module['status']) ? (string) $module['status'] : '';
        if ($moduleId <= 0 || $moduleKey !== $erpKey || !in_array($status, array('active', 'coming_soon', 'inactive', 'archived'), true)) {
            return $this->failure(422, 'ERP_MODULE_KEY_MISMATCH', 'The ERP module identity does not match the requested source module.');
        }

        return array(
            'ok' => true,
            'module' => $module
        );
    }

    /**
     * @param string $action
     * @param string $status
     * @return bool
     */
    protected function statusAllows($action, $status)
    {
        if ($action === 'refresh') {
            return true;
        }
        if ($status === 'inactive' || $status === 'archived') {
            return false;
        }
        if ($action === 'create' && $status !== 'active') {
            return false;
        }

        return $status === 'active' || $status === 'coming_soon';
    }

    /**
     * @param int $brandId
     * @param string $source
     * @param array $module
     * @return array
     */
    protected function refresh($brandId, $source, array $module)
    {
        $product = (new ProductModel())->getProductByCode($source, $brandId, false);
        $linkedId = $product && isset($product['erp_module_id']) ? (int) $product['erp_module_id'] : 0;
        $verifiedId = (int) $module['id'];
        if (!$product) {
            return $this->failure(422, 'PRODUCT_NOT_FOUND', 'No support product in this workspace is ready to refresh.');
        }
        if ($linkedId > 0 && $linkedId !== $verifiedId) {
            return $this->failure(409, 'ERP_MODULE_LINK_CONFLICT', 'This product is linked to a different ERP module.');
        }

        return $this->success($product, $module, false, $linkedId === $verifiedId, 'ERP module ' . $module['module_key'] . ' is ' . $module['status'] . '. Support settings were not changed.');
    }

    /**
     * @param int $brandId
     * @param string $source
     * @param string $action
     * @param string $actorId
     * @param bool $createMapping
     * @param array $module
     * @return array
     */
    protected function write($brandId, $source, $action, $actorId, $createMapping, array $module)
    {
        $db = CustomerSupport_Database::ci();
        $lockName = 'cs_enroll_' . $brandId . '_' . $source;
        $locked = $db->query('SELECT GET_LOCK(?, 8) AS locked', array($lockName))->getRowArray();
        if (!$locked || (int) $locked['locked'] !== 1) {
            return $this->failure(409, 'ERP_ENROLLMENT_BUSY', 'Another enrollment for this module is in progress.');
        }

        $db->transBegin();
        try {
            $product = $db->query(
                'SELECT id, brand_id, product_code, product_name, description, product_type, status, erp_module_id
                 FROM cs_products
                 WHERE brand_id = ? AND product_code = ? AND deleted_at IS NULL
                 LIMIT 1 FOR UPDATE',
                array($brandId, $source)
            )->getRowArray();

            if ($action === 'create' && !$product) {
                $productId = (new ProductModel())->createProduct(array(
                    'support_brand_id' => $brandId,
                    'erp_module_id' => (int) $module['id'],
                    'product_code' => $source,
                    'product_name' => (string) $module['module_name'],
                    'description' => isset($module['description']) ? $module['description'] : null,
                    'product_type' => 'Module',
                    'status' => 'Inactive',
                    'created_by_id' => $actorId,
                    'updated_by_id' => $actorId
                ));
                $product = $db->query(
                    'SELECT id, brand_id, product_code, product_name, description, product_type, status, erp_module_id
                     FROM cs_products WHERE id = ? AND brand_id = ? LIMIT 1',
                    array($productId, $brandId)
                )->getRowArray();
                $this->maybeCreateMapping($db, $brandId, $source, $productId, $actorId, $createMapping);
                $db->transCommit();
                $this->releaseLock($db, $lockName);

                return $this->success($product, $module, true, false, 'Support product created without activating support.');
            }

            if (!$product) {
                $db->transRollback();
                $this->releaseLock($db, $lockName);

                return $this->failure(422, 'PRODUCT_NOT_FOUND', 'No existing support product is available for this source module.');
            }

            $currentId = isset($product['erp_module_id']) ? (int) $product['erp_module_id'] : 0;
            $verifiedId = (int) $module['id'];
            if ($currentId > 0 && $currentId !== $verifiedId) {
                $db->transRollback();
                $this->releaseLock($db, $lockName);

                return $this->failure(409, 'ERP_MODULE_LINK_CONFLICT', 'This product is linked to a different ERP module.');
            }

            $created = false;
            if ($currentId === 0) {
                $db->table('cs_products')
                    ->where('id', (int) $product['id'])
                    ->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId))
                    ->where('deleted_at', null)
                    ->update(array(
                        'erp_module_id' => $verifiedId,
                        'updated_by_id' => $actorId,
                        'updated_at' => CustomerSupport_Database::now()
                    ));
                $product['erp_module_id'] = $verifiedId;
            }
            $this->maybeCreateMapping($db, $brandId, $source, (int) $product['id'], $actorId, $createMapping);
            $db->transCommit();
            $this->releaseLock($db, $lockName);

            return $this->success(
                $product,
                $module,
                $created,
                $currentId === $verifiedId,
                $currentId === $verifiedId
                    ? 'This support product is already linked to the verified ERP module.'
                    : 'The existing support product now references the verified ERP module. Support settings were not changed.'
            );
        } catch (\Throwable $e) {
            $db->transRollback();
            $this->releaseLock($db, $lockName);
            $existing = (new ProductModel())->getProductByCode($source, $brandId, false);
            if ($existing && (int) $existing['erp_module_id'] === (int) $module['id']) {
                return $this->success($existing, $module, false, true, 'This support product is already linked to the verified ERP module.');
            }

            return $this->failure(409, 'ERP_ENROLLMENT_CONFLICT', 'The support product could not be enrolled without creating a duplicate.');
        }
    }

    /**
     * An existing mapping is left unchanged. A new default mapping is inserted only when requested.
     *
     * @param object $db
     * @param int $brandId
     * @param string $source
     * @param int $productId
     * @param string $actorId
     * @param bool $createMapping
     * @return void
     */
    protected function maybeCreateMapping($db, $brandId, $source, $productId, $actorId, $createMapping)
    {
        if (!$createMapping) {
            return;
        }
        $existing = (new IntegrationProductMappingModel())->findScope($brandId, $source, '');
        if ($existing) {
            return;
        }

        $now = CustomerSupport_Database::now();
        $db->table('cs_integration_product_mappings')->insert(array(
            'support_brand_id' => (int) $brandId,
            'module_code' => $source,
            'record_type' => '',
            'product_id' => (int) $productId,
            'status' => 'Active',
            'created_by_id' => $actorId,
            'updated_by_id' => $actorId,
            'created_at' => $now,
            'updated_at' => $now
        ));
    }

    /**
     * @param object $db
     * @param string $lockName
     * @return void
     */
    protected function releaseLock($db, $lockName)
    {
        $db->query('SELECT RELEASE_LOCK(?)', array($lockName));
    }

    /**
     * @param array|null $product
     * @param array $module
     * @param bool $created
     * @param bool $idempotent
     * @param string $message
     * @return array
     */
    protected function success($product, array $module, $created, $idempotent, $message)
    {
        return array(
            'ok' => true,
            'http' => 200,
            'code' => '',
            'message' => $message,
            'product_id' => $product ? (int) $product['id'] : 0,
            'erp_module_id' => (int) $module['id'],
            'erp_module_key' => (string) $module['module_key'],
            'erp_module_name' => (string) $module['module_name'],
            'erp_status' => (string) $module['status'],
            'support_status' => $product && isset($product['status']) ? (string) $product['status'] : '',
            'created' => (bool) $created,
            'idempotent' => (bool) $idempotent
        );
    }

    /**
     * @param int $http
     * @param string $code
     * @param string $message
     * @return array
     */
    protected function failure($http, $code, $message)
    {
        return array(
            'ok' => false,
            'http' => (int) $http,
            'code' => $code,
            'message' => $message,
            'product_id' => 0,
            'erp_module_id' => 0,
            'created' => false,
            'idempotent' => false
        );
    }
}
