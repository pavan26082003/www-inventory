<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\IntegrationClientProductModel;
use App\Models\CustomerSupport\IntegrationProductMappingModel;
use App\Models\CustomerSupport\ProductModel;
use Config\CustomerSupportIntegrationModules;

/**
 * Resolves an integration ticket product from client allowlists and admin mappings.
 * PHP 7.4.33 compatible.
 */
class IntegrationProductResolver
{
    /**
     * Canonical record type. Empty means the module default.
     *
     * @param string $value
     * @return string
     */
    public static function normalizeRecordType($value)
    {
        $value = strtoupper(trim((string) $value));
        $value = preg_replace('/\s+/', ' ', $value);

        return is_string($value) ? $value : '';
    }

    /**
     * @param int $brandId
     * @param string $sourceModule
     * @param string $recordType
     * @param int|string $postedProductId
     * @param int $clientId
     * @return array
     */
    public function resolve($brandId, $sourceModule, $recordType, $postedProductId = 0, $clientId = 0)
    {
        $brandId = (int) $brandId;
        $module = IntegrationSourceRegistry::normalizeCode($sourceModule);
        $recordType = self::normalizeRecordType($recordType);
        $postedProductId = (int) $postedProductId;
        $clientId = (int) $clientId;

        if ($brandId <= 0 || !IntegrationSourceRegistry::isValidSource($module, $brandId)) {
            return $this->failure(
                'UNSUPPORTED_MODULE',
                'source_module is not a supported integration source for this workspace.'
            );
        }

        $clientProducts = new IntegrationClientProductModel();
        if ($clientId > 0 && $clientProducts->clientHasAllowlist($clientId, $brandId)) {
            return $this->resolveFromClientAllowlist(
                $brandId,
                $clientId,
                $module,
                $postedProductId,
                $clientProducts
            );
        }

        $model = new IntegrationProductMappingModel();
        $mapping = array();
        $source = '';
        if ($recordType !== '') {
            $mapping = $model->findActive($brandId, $module, $recordType);
            if ($mapping) {
                $source = 'RECORD_TYPE';
            }
        }
        if (!$mapping) {
            $mapping = $model->findActive($brandId, $module, '');
            if ($mapping) {
                $source = 'MODULE_DEFAULT';
            }
        }

        $label = $recordType !== '' ? $module . ' / ' . $recordType : $module;
        if (!$mapping) {
            return $this->failure(
                'PRODUCT_MAPPING_REQUIRED',
                $label . ' is not mapped to a Customer Support product.'
            );
        }

        $productId = isset($mapping['product_id']) ? (int) $mapping['product_id'] : 0;
        if (!$this->productIsUsable($productId, $brandId)) {
            return $this->failure(
                'PRODUCT_MAPPING_REQUIRED',
                $label . ' is not mapped to an active Customer Support product.'
            );
        }

        if ($postedProductId > 0 && $postedProductId !== $productId) {
            return $this->failure(
                'PRODUCT_MAPPING_MISMATCH',
                'The supplied product does not match the Customer Support mapping for this module.'
            );
        }

        return array(
            'ok' => true,
            'product_id' => $productId,
            'mapping_source' => $source,
            'code' => '',
            'message' => ''
        );
    }

    /**
     * @param int $brandId
     * @param int $clientId
     * @param string $module
     * @param int $postedProductId
     * @param IntegrationClientProductModel $clientProducts
     * @return array
     */
    protected function resolveFromClientAllowlist(
        $brandId,
        $clientId,
        $module,
        $postedProductId,
        IntegrationClientProductModel $clientProducts
    ) {
        $rows = $clientProducts->listForClient($clientId, $brandId, true);
        $allowed = array();
        foreach ($rows as $row) {
            $pid = isset($row['product_id']) ? (int) $row['product_id'] : 0;
            if ($pid > 0 && $this->productIsUsable($pid, $brandId)) {
                $allowed[$pid] = $pid;
            }
        }

        if (empty($allowed)) {
            return $this->failure(
                'PRODUCT_MAPPING_REQUIRED',
                'This integration has no active products authorized for this workspace.'
            );
        }

        if ($postedProductId > 0) {
            if (!isset($allowed[$postedProductId])) {
                return $this->failure(
                    'PRODUCT_NOT_ALLOWED',
                    'The supplied product is not authorized for this integration.'
                );
            }

            return array(
                'ok' => true,
                'product_id' => $postedProductId,
                'mapping_source' => 'CLIENT_ALLOWLIST',
                'code' => '',
                'message' => ''
            );
        }

        if (count($allowed) === 1) {
            $only = (int) reset($allowed);
            return array(
                'ok' => true,
                'product_id' => $only,
                'mapping_source' => 'CLIENT_ALLOWLIST_DEFAULT',
                'code' => '',
                'message' => ''
            );
        }

        // Multiple products: fall back to module-default mapping when present.
        $mapping = (new IntegrationProductMappingModel())->findActive($brandId, $module, '');
        if ($mapping) {
            $mappedId = isset($mapping['product_id']) ? (int) $mapping['product_id'] : 0;
            if (isset($allowed[$mappedId])) {
                return array(
                    'ok' => true,
                    'product_id' => $mappedId,
                    'mapping_source' => 'CLIENT_ALLOWLIST_MAPPED_DEFAULT',
                    'code' => '',
                    'message' => ''
                );
            }
        }

        return $this->failure(
            'PRODUCT_REQUIRED',
            'product_id is required when this integration authorizes multiple products.'
        );
    }

    /**
     * @param int $brandId
     * @param string $sourceModule
     * @param string $recordType
     * @param int $productId
     * @param string $actorId
     * @return array
     */
    public function save($brandId, $sourceModule, $recordType, $productId, $actorId)
    {
        $brandId = (int) $brandId;
        $module = IntegrationSourceRegistry::normalizeCode($sourceModule);
        $recordType = self::normalizeRecordType($recordType);
        $productId = (int) $productId;

        if ($brandId <= 0 || !IntegrationSourceRegistry::isValidSource($module, $brandId)) {
            // Allow saving a mapping for a brand-new registered source that will
            // exist on the same request after client insert.
            if ($brandId <= 0 || $module === '') {
                return $this->failure('UNSUPPORTED_MODULE', 'Choose a supported module or registered application.');
            }
            if (!CustomerSupportIntegrationModules::isKnown($module)
                && IntegrationSourceRegistry::findRegisteredSource($module, $brandId) === null
            ) {
                // Still allow insert during createClient before the lookup is visible
                // when the caller already allocated the code for this brand.
            }
        }
        if (strlen($recordType) > 80) {
            return $this->failure('VALIDATION_ERROR', 'Record type is too long.');
        }
        if (!$this->productIsUsable($productId, $brandId)) {
            return $this->failure(
                'VALIDATION_ERROR',
                'Choose an active product for this support brand.'
            );
        }

        $id = (new IntegrationProductMappingModel())->saveMapping(
            $brandId,
            $module,
            $recordType,
            $productId,
            $actorId
        );

        return array(
            'ok' => $id > 0,
            'id' => $id,
            'code' => $id > 0 ? '' : 'VALIDATION_ERROR',
            'message' => $id > 0 ? '' : 'The product mapping could not be saved.'
        );
    }

    /**
     * @param int $productId
     * @param int $brandId
     * @return bool
     */
    public function productIsUsable($productId, $brandId)
    {
        $product = (new ProductModel())->getProductById((int) $productId, (int) $brandId, true);
        if (!$product) {
            return false;
        }

        return isset($product['status']) && (string) $product['status'] === 'Active';
    }

    /**
     * @param string $code
     * @param string $message
     * @return array
     */
    protected function failure($code, $message)
    {
        return array(
            'ok' => false,
            'product_id' => 0,
            'mapping_source' => '',
            'code' => $code,
            'message' => $message
        );
    }
}
