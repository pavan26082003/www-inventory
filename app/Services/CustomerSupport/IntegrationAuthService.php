<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\IntegrationClientModel;
use App\Models\CustomerSupport\IntegrationClientProductModel;
use App\Models\CustomerSupport\IntegrationRequestModel;
use App\Models\CustomerSupport\ProductModel;
use Config\CustomerSupportIntegrationModules;

/**
 * Build 18 integration authentication.
 *
 * Token-authenticated module calls and optional E-Factor session user calls.
 * PHP 7.4.33 compatible.
 */
class IntegrationAuthService
{
    const RATE_LIMIT_PER_MINUTE = 120;

    /** @var IntegrationClientModel */
    protected $clients;

    /** @var IntegrationRequestModel */
    protected $requests;

    public function __construct()
    {
        $this->clients = new IntegrationClientModel();
        $this->requests = new IntegrationRequestModel();
    }

    /**
     * @param \CodeIgniter\HTTP\IncomingRequest $request
     * @return array
     */
    public function authenticate($request)
    {
        $secret = $this->extractSecret($request);
        if ($secret !== '') {
            return $this->authenticateSecret($secret, $request);
        }

        $this->activateWorkspace();

        $sessionUser = $this->resolveSessionUser();
        if ($sessionUser) {
            return $this->authenticateUser($sessionUser);
        }

        return $this->fail('UNAUTHORIZED', 'Authentication is required.', 401);
    }

    public function hasScope(array $auth, $scope)
    {
        if (empty($auth['ok'])) {
            return false;
        }

        $scopes = isset($auth['scopes']) && is_array($auth['scopes']) ? $auth['scopes'] : array();
        return in_array((string) $scope, $scopes, true);
    }

    public function canAccessModule(array $auth, $moduleCode)
    {
        $moduleCode = IntegrationSourceRegistry::normalizeCode($moduleCode);
        $brandId = (int) BrandContext::current()->getBrandId();
        if ($moduleCode === '' || !IntegrationSourceRegistry::isValidSource($moduleCode, $brandId)) {
            return false;
        }

        if (isset($auth['actor_type']) && $auth['actor_type'] === 'USER') {
            return true;
        }

        $clientModule = IntegrationSourceRegistry::normalizeCode(
            isset($auth['module_code']) ? $auth['module_code'] : ''
        );

        return $clientModule !== '' && $clientModule === $moduleCode;
    }

    /**
     * @return array
     */
    public function createClient(array $input, $actorFactorUserId = '')
    {
        $brandId = (int) BrandContext::current()->getBrandId();
        if ($brandId <= 0) {
            throw new \RuntimeException('A Customer Support workspace is required.');
        }

        $name = trim((string) (isset($input['name']) ? $input['name'] : ''));
        $requestedModule = IntegrationSourceRegistry::normalizeCode(
            isset($input['module_code']) ? $input['module_code'] : ''
        );
        $integrationType = IntegrationSourceRegistry::normalizeIntegrationType(
            isset($input['integration_type']) ? $input['integration_type'] : 'software_module'
        );
        $productIds = $this->normalizeProductIds(
            isset($input['product_ids']) ? $input['product_ids'] : array(),
            $brandId
        );

        $sourceKind = IntegrationSourceRegistry::KIND_CATALOG;
        if ($requestedModule !== '' && CustomerSupportIntegrationModules::isKnown($requestedModule)) {
            $module = $requestedModule;
        } else {
            if ($name === '') {
                throw new \InvalidArgumentException('Integration name is required.');
            }
            if (empty($productIds)) {
                throw new \InvalidArgumentException(
                    'Select at least one product belonging to this company workspace.'
                );
            }
            $module = IntegrationSourceRegistry::allocateApplicationCode($name, $brandId);
            $sourceKind = IntegrationSourceRegistry::KIND_REGISTERED;
        }

        if ($name === '') {
            $name = $module . ' Integration';
        }

        $scopes = $this->normalizeScopes(isset($input['scopes']) ? $input['scopes'] : $this->defaultScopes());
        $secret = $this->generateSecret();
        $keySlug = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $module));
        $keySlug = trim($keySlug, '_');
        if ($keySlug === '') {
            $keySlug = 'app';
        }
        $status = $this->normalizeLifecycleStatus(
            isset($input['status']) ? $input['status'] : 'pending_setup',
            'pending_setup'
        );
        $now = date('Y-m-d H:i:s');
        $description = isset($input['description']) ? trim((string) $input['description']) : '';
        $creationSource = isset($input['creation_source'])
            ? trim((string) $input['creation_source'])
            : (
                $sourceKind === IntegrationSourceRegistry::KIND_REGISTERED
                    ? IntegrationProvisioningService::SOURCE_MANUAL
                    : IntegrationProvisioningService::SOURCE_LEGACY
            );
        $originProductId = isset($input['origin_product_id']) ? (int) $input['origin_product_id'] : 0;

        $row = array(
            'support_brand_id' => $brandId,
            'module_code' => $module,
            'name' => $name,
            'client_key' => 'cs_' . substr($keySlug, 0, 24) . '_' . substr(bin2hex(random_bytes(6)), 0, 12),
            'secret_hash' => hash('sha256', $secret),
            'secret_hint' => substr($secret, -4),
            'status' => $status,
            'scopes_json' => json_encode($scopes),
            'ticket_creation_enabled' => in_array('tickets:create', $scopes, true) ? 1 : 0,
            'reply_enabled' => in_array('tickets:reply', $scopes, true) ? 1 : 0,
            'read_enabled' => in_array('tickets:read', $scopes, true) ? 1 : 0,
            'created_by_factor_user_id' => $actorFactorUserId !== '' ? (string) $actorFactorUserId : null,
            'created_at' => $now,
            'updated_at' => $now
        );

        if ($this->clients->hasUniversalColumns()) {
            $row['integration_type'] = $integrationType;
            $row['source_kind'] = $sourceKind;
        }
        if ($this->clients->hasLifecycleColumns()) {
            $row['creation_source'] = $creationSource !== ''
                ? $creationSource
                : IntegrationProvisioningService::SOURCE_MANUAL;
            $row['origin_product_id'] = $originProductId > 0 ? $originProductId : null;
            if ($this->fieldExistsSafe('description')) {
                $row['description'] = $description !== '' ? substr($description, 0, 500) : null;
            }
            if ($this->fieldExistsSafe('credentials_generated_at')) {
                $row['credentials_generated_at'] = $now;
            }
        }

        $id = $this->clients->insertClient($row);

        if (!empty($productIds)) {
            (new IntegrationClientProductModel())->replaceForClient(
                $id,
                $brandId,
                $productIds,
                $actorFactorUserId
            );
            // Keep legacy module-default mapping in sync for the first allowed product
            // so catalog-style resolvers and older clients remain compatible.
            $firstProductId = (int) reset($productIds);
            if ($firstProductId > 0) {
                try {
                    (new IntegrationProductResolver())->save(
                        $brandId,
                        $module,
                        '',
                        $firstProductId,
                        $actorFactorUserId
                    );
                } catch (\Throwable $ignored) {
                }
            }
        }

        $client = $this->publicClient($this->clients->getById($id, $brandId));
        $client['plain_secret'] = $secret;
        $client['allowed_products'] = $this->allowedProductsForClient($id, $brandId);
        return $client;
    }

    public function setStatus($id, $status)
    {
        $brandId = (int) BrandContext::current()->getBrandId();
        $client = $this->clients->getById($id, $brandId);
        if (!$client) {
            throw new \RuntimeException('Integration client was not found in this workspace.');
        }

        $normalized = $this->normalizeLifecycleStatus($status, 'disabled');
        // Administrators may only force Active or Disabled; pending_setup is automatic.
        if ($normalized === 'pending_setup') {
            $normalized = 'disabled';
        }
        if ($normalized === 'active') {
            $stats = $this->requests->connectionStats((int) $id);
            if (empty($stats['last_success_at']) && empty($client['first_success_at'])) {
                $normalized = 'pending_setup';
            }
        }

        $this->clients->updateClient($id, array(
            'status' => $normalized,
            'updated_at' => date('Y-m-d H:i:s')
        ));
        return $this->publicClient($this->clients->getById($id, $brandId));
    }

    public function rotateSecret($id)
    {
        $brandId = (int) BrandContext::current()->getBrandId();
        $client = $this->clients->getById($id, $brandId);
        if (!$client) {
            throw new \RuntimeException('Integration client was not found in this workspace.');
        }

        $secret = $this->generateSecret();
        $now = date('Y-m-d H:i:s');
        $update = array(
            'secret_hash' => hash('sha256', $secret),
            'secret_hint' => substr($secret, -4),
            'updated_at' => $now
        );
        if ($this->fieldExistsSafe('credentials_rotated_at')) {
            $update['credentials_rotated_at'] = $now;
        }
        if ($this->fieldExistsSafe('credentials_generated_at') && empty($client['credentials_generated_at'])) {
            $update['credentials_generated_at'] = $now;
        }
        $this->clients->updateClient($id, $update);

        $fresh = $this->publicClient($this->clients->getById($id, $brandId));
        $fresh['plain_secret'] = $secret;
        return $fresh;
    }

    /**
     * Update name, type, scopes and allowed products for a workspace client.
     *
     * @param int $id
     * @param array $input
     * @param string $actorFactorUserId
     * @return array
     */
    public function updateClient($id, array $input, $actorFactorUserId = '')
    {
        $brandId = (int) BrandContext::current()->getBrandId();
        $client = $this->clients->getById($id, $brandId);
        if (!$client) {
            throw new \RuntimeException('Integration client was not found in this workspace.');
        }

        $update = array('updated_at' => date('Y-m-d H:i:s'));
        if (isset($input['name'])) {
            $name = trim((string) $input['name']);
            if ($name === '') {
                throw new \InvalidArgumentException('Integration name is required.');
            }
            $update['name'] = $name;
        }
        if (isset($input['integration_type']) && $this->clients->hasUniversalColumns()) {
            $update['integration_type'] = IntegrationSourceRegistry::normalizeIntegrationType(
                $input['integration_type']
            );
        }
        if (isset($input['scopes'])) {
            $scopes = $this->normalizeScopes($input['scopes']);
            $update['scopes_json'] = json_encode($scopes);
            $update['ticket_creation_enabled'] = in_array('tickets:create', $scopes, true) ? 1 : 0;
            $update['reply_enabled'] = in_array('tickets:reply', $scopes, true) ? 1 : 0;
            $update['read_enabled'] = in_array('tickets:read', $scopes, true) ? 1 : 0;
        }
        if (isset($input['status'])) {
            $update['status'] = $this->normalizeLifecycleStatus($input['status'], 'disabled');
            if ($update['status'] === 'pending_setup') {
                // Keep pending only when no successful request yet; else treat as active intent.
                $stats = $this->requests->connectionStats((int) $id);
                if (!empty($stats['last_success_at']) || !empty($client['first_success_at'])) {
                    $update['status'] = 'active';
                }
            }
        }
        if (array_key_exists('description', $input) && $this->fieldExistsSafe('description')) {
            $desc = trim((string) $input['description']);
            $update['description'] = $desc !== '' ? substr($desc, 0, 500) : null;
        }

        $this->clients->updateClient($id, $update);

        if (array_key_exists('product_ids', $input)) {
            $productIds = $this->normalizeProductIds($input['product_ids'], $brandId);
            $sourceKind = isset($client['source_kind'])
                ? (string) $client['source_kind']
                : IntegrationSourceRegistry::KIND_CATALOG;
            if (
                $sourceKind === IntegrationSourceRegistry::KIND_REGISTERED
                && empty($productIds)
            ) {
                throw new \InvalidArgumentException(
                    'Registered integrations require at least one allowed product.'
                );
            }
            (new IntegrationClientProductModel())->replaceForClient(
                (int) $id,
                $brandId,
                $productIds,
                $actorFactorUserId
            );
        }

        return $this->publicClient($this->clients->getById($id, $brandId));
    }

    /**
     * Safe connection probe — no ticket is created.
     *
     * @param int $id
     * @return array
     */
    public function testConnection($id)
    {
        $brandId = (int) BrandContext::current()->getBrandId();
        $client = $this->clients->getById($id, $brandId);
        if (!$client) {
            return array(
                'ok' => false,
                'message' => 'Integration was not found in this workspace.',
                'credential_status' => 'missing'
            );
        }

        $public = $this->publicClient($client);
        $products = $this->allowedProductsForClient((int) $id, $brandId);
        $stats = $this->requests->connectionStats((int) $id);

        $status = isset($client['status']) ? strtolower(trim((string) $client['status'])) : 'disabled';
        $usable = ($status === 'active' || $status === 'pending_setup');
        return array(
            'ok' => $usable,
            'message' => $status === 'active'
                ? 'Credential verified for this workspace.'
                : ($status === 'pending_setup'
                    ? 'Credentials are valid. Awaiting the first successful API request.'
                    : 'Credential is disabled.'),
            'credential_status' => $status,
            'client_key' => isset($public['client_key']) ? $public['client_key'] : '',
            'module_code' => isset($public['module_code']) ? $public['module_code'] : '',
            'integration_type' => isset($public['integration_type']) ? $public['integration_type'] : '',
            'source_kind' => isset($public['source_kind']) ? $public['source_kind'] : '',
            'scopes' => isset($public['scopes']) ? $public['scopes'] : array(),
            'allowed_products' => $products,
            'last_successful_request' => isset($stats['last_success_at']) ? $stats['last_success_at'] : null,
            'last_failed_request' => isset($stats['last_failed_at']) ? $stats['last_failed_at'] : null,
            'latest_error_summary' => isset($stats['latest_error']) ? $stats['latest_error'] : null,
            'workspace_brand_id' => $brandId
        );
    }

    /**
     * @param int $clientId
     * @param int $brandId
     * @return array
     */
    public function allowedProductsForClient($clientId, $brandId)
    {
        $rows = (new IntegrationClientProductModel())->listForClient(
            (int) $clientId,
            (int) $brandId,
            true
        );
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'product_id' => isset($row['product_id']) ? (int) $row['product_id'] : 0,
                'product_code' => isset($row['product_code']) ? (string) $row['product_code'] : '',
                'product_name' => isset($row['product_name']) ? (string) $row['product_name'] : '',
                'status' => isset($row['product_status']) ? (string) $row['product_status'] : ''
            );
        }

        return $out;
    }

    /**
     * @param mixed $raw
     * @param int $brandId
     * @return int[]
     */
    protected function normalizeProductIds($raw, $brandId)
    {
        if (!is_array($raw)) {
            $raw = $raw !== null && $raw !== '' ? array($raw) : array();
        }

        $productModel = new ProductModel();
        $out = array();
        foreach ($raw as $value) {
            $productId = (int) $value;
            if ($productId <= 0 || isset($out[$productId])) {
                continue;
            }
            $product = $productModel->getProductById($productId, (int) $brandId, true);
            if (!$product || (string) (isset($product['status']) ? $product['status'] : '') !== 'Active') {
                throw new \InvalidArgumentException(
                    'Each connected product must be an active product in this company workspace.'
                );
            }
            // Shared/global products (brand_id null) stay readable but company
            // integrations must bind company-owned products only.
            if (!isset($product['workspace_id']) || (int) $product['workspace_id'] !== (int) $brandId) {
                throw new \InvalidArgumentException(
                    'Connected products must belong to this company workspace.'
                );
            }
            $out[$productId] = $productId;
        }

        return array_values($out);
    }

    public function updateScopes($id, $scopes)
    {
        return $this->updateClient($id, array('scopes' => $scopes));
    }

    public function listPublicClients()
    {
        $brandId = (int) BrandContext::current()->getBrandId();
        $out = array();
        foreach ($this->clients->listClients($brandId) as $row) {
            $out[] = $this->publicClient($row);
        }
        return $out;
    }

    public function publicClient($row)
    {
        if (!is_array($row)) {
            return array();
        }

        unset($row['secret_hash']);
        $row['scopes'] = $this->decodeScopes(isset($row['scopes_json']) ? $row['scopes_json'] : '[]');
        unset($row['scopes_json']);
        $clientId = isset($row['id']) ? (int) $row['id'] : 0;
        $brandId = isset($row['workspace_id']) ? (int) $row['workspace_id'] : (int) BrandContext::current()->getBrandId();
        if ($clientId > 0 && $brandId > 0) {
            $row['allowed_products'] = $this->allowedProductsForClient($clientId, $brandId);
        } else {
            $row['allowed_products'] = array();
        }
        if (!isset($row['integration_type'])) {
            $row['integration_type'] = 'software_module';
        }
        if (!isset($row['source_kind'])) {
            $row['source_kind'] = CustomerSupportIntegrationModules::isKnown(
                isset($row['module_code']) ? $row['module_code'] : ''
            )
                ? IntegrationSourceRegistry::KIND_CATALOG
                : IntegrationSourceRegistry::KIND_REGISTERED;
        }

        $status = isset($row['status']) ? strtolower(trim((string) $row['status'])) : 'disabled';
        if (!in_array($status, array('active', 'pending_setup', 'disabled'), true)) {
            $status = $status === '' ? 'disabled' : 'disabled';
        }
        $row['status'] = $status;
        $row['status_label'] = $status === 'pending_setup'
            ? 'Pending'
            : ($status === 'active' ? 'Active' : 'Disabled');

        $creationSource = isset($row['creation_source']) ? (string) $row['creation_source'] : '';
        if ($creationSource === '') {
            $creationSource = isset($row['source_kind']) && $row['source_kind'] === IntegrationSourceRegistry::KIND_REGISTERED
                ? IntegrationProvisioningService::SOURCE_MANUAL
                : IntegrationProvisioningService::SOURCE_LEGACY;
        }
        $row['creation_source'] = $creationSource;
        $row['creation_source_label'] = $this->creationSourceLabel($creationSource);
        $row['is_auto_created'] = ($creationSource === IntegrationProvisioningService::SOURCE_AUTO_PRODUCT);

        $stats = $clientId > 0 ? $this->requests->connectionStats($clientId) : array();
        $row['last_request_at'] = !empty($row['last_request_at'])
            ? (string) $row['last_request_at']
            : (!empty($row['last_used_at']) ? (string) $row['last_used_at'] : null);
        if (empty($row['last_request_at']) && !empty($stats['last_success_at'])) {
            $row['last_request_at'] = (string) $stats['last_success_at'];
        } elseif (empty($row['last_request_at']) && !empty($stats['last_failed_at'])) {
            $row['last_request_at'] = (string) $stats['last_failed_at'];
        }
        $row['last_http_status'] = isset($row['last_http_status']) && $row['last_http_status'] !== null && $row['last_http_status'] !== ''
            ? (int) $row['last_http_status']
            : null;
        $row['connection_stats'] = $stats;
        $row['lifecycle'] = $this->buildLifecycle($row, $stats);

        try {
            $workspace = BrandContext::current()->getWorkspace();
            $row['company_name'] = is_array($workspace) && !empty($workspace['workspace_name'])
                ? (string) $workspace['workspace_name']
                : 'Customer Support workspace';
        } catch (\Throwable $e) {
            $row['company_name'] = 'Customer Support workspace';
        }

        return $row;
    }

    /**
     * @param mixed $status
     * @param string $default
     * @return string
     */
    protected function normalizeLifecycleStatus($status, $default = 'pending_setup')
    {
        $status = strtolower(trim((string) $status));
        if ($status === 'active' || $status === 'enabled') {
            return 'active';
        }
        if ($status === 'pending_setup' || $status === 'pending') {
            return 'pending_setup';
        }
        if ($status === 'disabled' || $status === 'inactive') {
            return 'disabled';
        }

        return $default;
    }

    /**
     * @param string $source
     * @return string
     */
    protected function creationSourceLabel($source)
    {
        if ($source === IntegrationProvisioningService::SOURCE_AUTO_PRODUCT) {
            return 'Auto-created';
        }
        if ($source === IntegrationProvisioningService::SOURCE_MANUAL) {
            return 'Manually added';
        }

        return 'Legacy';
    }

    /**
     * @param array $row
     * @param array $stats
     * @return array
     */
    protected function buildLifecycle(array $row, array $stats)
    {
        $createdAt = !empty($row['created_at']) ? (string) $row['created_at'] : null;
        $credsAt = !empty($row['credentials_generated_at'])
            ? (string) $row['credentials_generated_at']
            : $createdAt;
        $firstSuccess = !empty($row['first_success_at'])
            ? (string) $row['first_success_at']
            : (!empty($stats['last_success_at']) ? (string) $stats['last_success_at'] : null);
        $lastSuccess = !empty($stats['last_success_at']) ? (string) $stats['last_success_at'] : $firstSuccess;

        return array(
            array(
                'key' => 'created',
                'label' => 'Integration Created',
                'completed' => $createdAt !== null,
                'at' => $createdAt
            ),
            array(
                'key' => 'credentials',
                'label' => 'Credentials Generated',
                'completed' => $credsAt !== null,
                'at' => $credsAt
            ),
            array(
                'key' => 'first_request',
                'label' => 'First Request Received',
                'completed' => $firstSuccess !== null,
                'at' => $firstSuccess
            ),
            array(
                'key' => 'last_success',
                'label' => 'Last Request Success',
                'completed' => $lastSuccess !== null,
                'at' => $lastSuccess
            )
        );
    }

    /**
     * Build 44 columns share the same guarded migration gate.
     *
     * @param string $column
     * @return bool
     */
    protected function fieldExistsSafe($column)
    {
        $lifecycle = array(
            'creation_source',
            'origin_product_id',
            'description',
            'credentials_generated_at',
            'credentials_rotated_at',
            'first_success_at',
            'last_request_at',
            'last_http_status'
        );

        return in_array((string) $column, $lifecycle, true)
            && $this->clients->hasLifecycleColumns();
    }

    public function availableScopes()
    {
        return array(
            'tickets:create',
            'tickets:read',
            'tickets:reply',
            'tickets:attachments',
            'tickets:internal_note',
            'tickets:internal_requester',
            'help_links:issue',
            'help_links:revoke'
        );
    }

    protected function defaultScopes()
    {
        return array(
            'tickets:create',
            'tickets:read',
            'tickets:reply',
            'tickets:attachments'
        );
    }

    protected function authenticateSecret($secret, $request)
    {
        $client = $this->clients->findBySecretHash(hash('sha256', $secret));
        $status = $client && isset($client['status'])
            ? strtolower(trim((string) $client['status']))
            : '';
        // pending_setup may authenticate so the first successful request can activate it.
        // disabled / missing credentials are rejected.
        if (!$client || ($status !== 'active' && $status !== 'pending_setup')) {
            return $this->fail('UNAUTHORIZED', 'Invalid integration credentials.', 401);
        }

        if ($this->requests->countSince((int) $client['id'], date('Y-m-d H:i:s', time() - 60)) >= self::RATE_LIMIT_PER_MINUTE) {
            return $this->fail('RATE_LIMITED', 'Too many requests. Try again shortly.', 429);
        }

        $this->clients->touchLastUsed((int) $client['id']);

        $storedBrandId = isset($client['support_brand_id']) ? (int) $client['support_brand_id'] : 0;
        try {
            $workspace = (new SupportWorkspaceService())->requireWorkspaceBySupportBrand($storedBrandId);
            BrandContext::current()->activate($workspace);
        } catch (\Throwable $e) {
            return $this->fail('FORBIDDEN', 'This integration is not authorized for a Customer Support workspace.', 403);
        }

        if (!$this->clientBelongsToWorkspace($client)) {
            return $this->fail('FORBIDDEN', 'This integration is not authorized for the active support workspace.', 403);
        }

        /*
         * The integration secret identifies the calling product backend.
         * X-CS-Actor-User is not a support-user session and is not looked up.
         */
        unset($request);

        $sourceKind = isset($client['source_kind'])
            ? (string) $client['source_kind']
            : (
                CustomerSupportIntegrationModules::isKnown(isset($client['module_code']) ? $client['module_code'] : '')
                    ? IntegrationSourceRegistry::KIND_CATALOG
                    : IntegrationSourceRegistry::KIND_REGISTERED
            );

        return array(
            'ok' => true,
            'actor_type' => 'MODULE',
            'factor_user_id' => '',
            'client_id' => (int) $client['id'],
            'client_key' => (string) $client['client_key'],
            'module_code' => CustomerSupportIntegrationModules::normalize($client['module_code']),
            'source_kind' => $sourceKind,
            'integration_type' => isset($client['integration_type'])
                ? (string) $client['integration_type']
                : 'software_module',
            'scopes' => $this->decodeScopes(isset($client['scopes_json']) ? $client['scopes_json'] : '[]'),
            'client' => $this->publicClient($client)
        );
    }

    protected function authenticateUser($user)
    {
        $identity = array(
            'factor_user_id' => (string) $user->id,
            'erp_user_id' => '',
            'email' => isset($user->email) ? (string) $user->email : '',
            'display_name' => isset($user->name) ? (string) $user->name : ''
        );

        $authorization = new AuthorizationService($identity);
        $scopes = array();
        if ($authorization->can('ticket.create')) {
            $scopes[] = 'tickets:create';
        }
        if ($authorization->can('ticket.view')) {
            $scopes[] = 'tickets:read';
        }
        if ($authorization->can('ticket.reply')) {
            $scopes[] = 'tickets:reply';
            $scopes[] = 'tickets:attachments';
        }
        if ($authorization->can('ticket.view_internal_note') && $authorization->can('ticket.reply')) {
            $scopes[] = 'tickets:internal_note';
        }

        return array(
            'ok' => true,
            'actor_type' => 'USER',
            'factor_user_id' => (string) $user->id,
            'client_id' => 0,
            'client_key' => '',
            'module_code' => '',
            'scopes' => $scopes,
            'authorization' => $authorization,
            'identity' => $identity
        );
    }

    protected function resolveSessionUser()
    {
        try {
            $model = new \App\Models\Users_model();
            $userId = $model->login_user_id();
            if (!$userId) {
                return null;
            }
            $user = $model->get_access_info($userId);
            return $user ? $user : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function extractSecret($request)
    {
        $header = trim((string) $request->getHeaderLine('Authorization'));
        if ($header === '') {
            if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
                $header = trim((string) $_SERVER['HTTP_AUTHORIZATION']);
            } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
                $header = trim((string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
            }
        }
        if (stripos($header, 'Bearer ') === 0) {
            return trim(substr($header, 7));
        }

        $key = trim((string) $request->getHeaderLine('X-CS-Integration-Key'));
        if ($key === '' && !empty($_SERVER['HTTP_X_CS_INTEGRATION_KEY'])) {
            $key = trim((string) $_SERVER['HTTP_X_CS_INTEGRATION_KEY']);
        }
        if ($key !== '') {
            return $key;
        }

        return '';
    }

    /**
     * The client workspace is the stored cs_integration_clients.brand_id.
     * It must be the active Customer Support workspace, not a caller-selected brand.
     *
     * @param array $client
     * @return bool
     */
    public function clientBelongsToWorkspace(array $client)
    {
        $clientBrand = isset($client['support_brand_id']) ? (int) $client['support_brand_id'] : 0;
        $workspaceBrand = (int) BrandContext::current()->getBrandId();

        return $clientBrand > 0 && $workspaceBrand > 0 && $clientBrand === $workspaceBrand;
    }

    protected function activateWorkspace()
    {
        $workspace = (new SupportWorkspaceService())->requireDefaultWorkspace();
        BrandContext::current()->activate($workspace);
    }

    protected function generateSecret()
    {
        return 'cs_' . bin2hex(random_bytes(24));
    }

    protected function decodeScopes($json)
    {
        $decoded = json_decode((string) $json, true);
        return is_array($decoded) ? $this->normalizeScopes($decoded) : array();
    }

    protected function normalizeScopes($scopes)
    {
        if (is_string($scopes)) {
            $scopes = array_map('trim', explode(',', $scopes));
        }
        if (!is_array($scopes)) {
            $scopes = array();
        }

        $allowed = $this->availableScopes();
        $out = array();
        foreach ($scopes as $scope) {
            $scope = trim((string) $scope);
            if (in_array($scope, $allowed, true) && !in_array($scope, $out, true)) {
                $out[] = $scope;
            }
        }

        return $out;
    }

    protected function fail($code, $message, $http)
    {
        return array(
            'ok' => false,
            'error_code' => $code,
            'message' => $message,
            'http' => $http
        );
    }
}
