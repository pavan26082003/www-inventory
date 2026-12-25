<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\IntegrationClientModel;
use App\Models\CustomerSupport\IntegrationClientProductModel;
use App\Models\CustomerSupport\ProductModel;

/**
 * Product → Integration → Credentials provisioning (Option 1).
 *
 * Idempotent: one auto-created integration per product per workspace.
 * Never rotates credentials on product edit / retry.
 * PHP 7.4.33 compatible.
 */
class IntegrationProvisioningService
{
    const SOURCE_AUTO_PRODUCT = 'auto_created_from_product';
    const SOURCE_MANUAL = 'manually_created';
    const SOURCE_LEGACY = 'legacy_catalog';

    /** @var IntegrationAuthService */
    protected $auth;

    /** @var IntegrationClientModel */
    protected $clients;

    /** @var ProductModel */
    protected $products;

    public function __construct()
    {
        $this->auth = new IntegrationAuthService();
        $this->clients = new IntegrationClientModel();
        $this->products = new ProductModel();
    }

    /**
     * Ensure a product has a linked registered integration with credentials.
     *
     * @param int $productId
     * @param int $brandId
     * @param string $actorFactorUserId
     * @return array{created:bool,reused:bool,client:array,plain_secret:?string}
     */
    public function ensureForProduct($productId, $brandId, $actorFactorUserId = '')
    {
        $productId = (int) $productId;
        $brandId = (int) $brandId;
        if ($productId <= 0 || $brandId <= 0) {
            throw new \InvalidArgumentException('A workspace product is required to provision an integration.');
        }

        $product = $this->products->getProductById($productId, $brandId, true);
        if (!$product || (int) (isset($product['workspace_id']) ? $product['workspace_id'] : 0) !== $brandId) {
            throw new \RuntimeException('Product was not found in the active Customer Support workspace.');
        }

        $existing = $this->findExistingForProduct($productId, $brandId);
        if ($existing) {
            $public = $this->auth->publicClient($existing);
            return array(
                'created' => false,
                'reused' => true,
                'client' => $public,
                'plain_secret' => null
            );
        }

        $productName = trim((string) (isset($product['product_name']) ? $product['product_name'] : 'Product'));
        $integrationName = $productName . ' Backend';
        $description = 'API integration for ' . $productName . '. Auto-created when the product was registered.';

        $client = $this->auth->createClient(
            array(
                'name' => $integrationName,
                'description' => $description,
                'integration_type' => 'software_module',
                'product_ids' => array($productId),
                'status' => 'pending_setup',
                'creation_source' => self::SOURCE_AUTO_PRODUCT,
                'origin_product_id' => $productId,
                'scopes' => array(
                    'tickets:create',
                    'tickets:read',
                    'tickets:reply',
                    'tickets:attachments'
                )
            ),
            $actorFactorUserId
        );

        return array(
            'created' => true,
            'reused' => false,
            'client' => $client,
            'plain_secret' => isset($client['plain_secret']) ? (string) $client['plain_secret'] : null
        );
    }

    /**
     * Guarded backfill for products missing an auto integration.
     *
     * @param int $brandId
     * @param string $actorFactorUserId
     * @return array{provisioned:int,reused:int,skipped:int,errors:array}
     */
    public function reconcileWorkspaceProducts($brandId, $actorFactorUserId = '')
    {
        $brandId = (int) $brandId;
        $report = array(
            'provisioned' => 0,
            'reused' => 0,
            'skipped' => 0,
            'errors' => array()
        );
        if ($brandId <= 0) {
            return $report;
        }

        $products = $this->products->getActiveProducts($brandId);
        foreach ($products as $product) {
            if (!isset($product['workspace_id']) || (int) $product['workspace_id'] !== $brandId) {
                $report['skipped']++;
                continue;
            }
            $productId = isset($product['id']) ? (int) $product['id'] : 0;
            if ($productId <= 0) {
                $report['skipped']++;
                continue;
            }
            try {
                $result = $this->ensureForProduct($productId, $brandId, $actorFactorUserId);
                if (!empty($result['created'])) {
                    $report['provisioned']++;
                } else {
                    $report['reused']++;
                }
            } catch (\Throwable $e) {
                $report['errors'][] = array(
                    'product_id' => $productId,
                    'message' => $e->getMessage()
                );
            }
        }

        return $report;
    }

    /**
     * @param int $productId
     * @param int $brandId
     * @return array|null
     */
    public function findExistingForProduct($productId, $brandId)
    {
        $productId = (int) $productId;
        $brandId = (int) $brandId;
        if ($productId <= 0 || $brandId <= 0 || !$this->clients->isReady()) {
            return null;
        }

        if ($this->clients->hasLifecycleColumns()) {
            $byOrigin = $this->clients->findByOriginProduct($productId, $brandId);
            if ($byOrigin) {
                return $byOrigin;
            }
        }

        // Reliable association via active product allowlist (single client preferred).
        $links = (new IntegrationClientProductModel())->listClientIdsForProduct($productId, $brandId);
        if (count($links) === 1) {
            return $this->clients->getById((int) $links[0], $brandId);
        }
        if (count($links) > 1) {
            // Ambiguous legacy: do not invent which client owns the product.
            return null;
        }

        return null;
    }
}
