<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\ProductModel;
use RuntimeException;

/**
 * ProductService
 *
 * Brand-safe Customer Support Product operations.
 *
 * PHP 7.4.33 compatible.
 */
class ProductService
{
    /**
     * @var ProductModel
     */
    protected $productModel;


    public function __construct()
    {
        $this->productModel =
            new ProductModel();
    }


    /**
     * Products visible to brand.
     */
    public function getProducts($brandId)
    {
        $brandId =
            (int) $brandId;


        if ($brandId <= 0) {
            return array();
        }


        return $this->productModel
            ->getProducts(
                $brandId
            );
    }


    /**
     * Active products visible to brand.
     */
    public function getActiveProducts($brandId)
    {
        $brandId =
            (int) $brandId;


        if ($brandId <= 0) {
            return array();
        }


        return $this->productModel
            ->getActiveProducts(
                $brandId
            );
    }


    /**
     * Read product visible to brand.
     */
    public function getProduct(
        $id,
        $brandId
    ) {
        return $this->productModel
            ->getProductById(
                (int) $id,
                (int) $brandId,
                true
            );
    }


    /**
     * Create product.
     */
    public function createProduct(
        array $data
    ) {
        $brandId =
            isset(
                $data['support_brand_id']
            )
                ? (int) $data['support_brand_id']
                : 0;


        $code =
            isset(
                $data['product_code']
            )
                ? trim(
                    (string)
                    $data['product_code']
                )
                : '';


        $name =
            isset(
                $data['product_name']
            )
                ? trim(
                    (string)
                    $data['product_name']
                )
                : '';


        if ($brandId <= 0) {

            throw new RuntimeException(
                'No Customer Support brand is currently selected.'
            );
        }


        if ($code === '') {

            throw new RuntimeException(
                'Product code is required.'
            );
        }


        if ($name === '') {

            throw new RuntimeException(
                'Product name is required.'
            );
        }


        if (
            $this->productModel
                ->productCodeExists(
                    $code,
                    $brandId
                )
        ) {

            throw new RuntimeException(
                'Product code already exists for this brand.'
            );
        }


        $data['workspace_id'] = method_exists($this, 'resolveWorkspaceId') ? $this->resolveWorkspaceId($brandId) : \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId);


        $data['product_code'] =
            $code;


        $data['product_name'] =
            $name;


        if (
            empty(
                $data['product_type']
            )
        ) {

            $data['product_type'] =
                'Module';
        }


        if (
            empty(
                $data['status']
            )
        ) {

            $data['status'] =
                'Active';
        }


        $productId = $this->productModel
            ->createProduct(
                $data
            );

        // Option 1: Product Added → Integration Auto-Created → Credentials Generated.
        // Idempotent. Failures are logged; product creation remains committed.
        try {
            $actor = isset($data['created_by_id']) ? (string) $data['created_by_id'] : '';
            if ($actor === '' && isset($data['created_by_factor_user_id'])) {
                $actor = (string) $data['created_by_factor_user_id'];
            }
            (new IntegrationProvisioningService())->ensureForProduct(
                (int) $productId,
                (int) $brandId,
                $actor
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support auto-integration provisioning failed for product '
                . (int) $productId . ': ' . $e->getMessage()
            );
        }

        return $productId;
    }


    /**
     * Update product owned by current brand.
     */
    public function updateProduct(
        $id,
        $brandId,
        array $data
    ) {
        $id =
            (int) $id;


        $brandId =
            (int) $brandId;


        if (
            $id <= 0
            ||
            $brandId <= 0
        ) {

            throw new RuntimeException(
                'Invalid product or brand.'
            );
        }


        /*
         * Global products and products belonging
         * to another brand cannot be modified here.
         */
        $existing =
            $this->productModel
                ->getProductById(
                    $id,
                    $brandId,
                    false
                );


        if (!$existing) {

            throw new RuntimeException(
                'Product was not found for the current Customer Support brand.'
            );
        }


        $code =
            isset(
                $data['product_code']
            )
                ? trim(
                    (string)
                    $data['product_code']
                )
                : '';


        $name =
            isset(
                $data['product_name']
            )
                ? trim(
                    (string)
                    $data['product_name']
                )
                : '';


        if ($code === '') {

            throw new RuntimeException(
                'Product code is required.'
            );
        }


        if ($name === '') {

            throw new RuntimeException(
                'Product name is required.'
            );
        }


        if (
            $this->productModel
                ->productCodeExists(
                    $code,
                    $brandId,
                    $id
                )
        ) {

            throw new RuntimeException(
                'Product code already exists for this brand.'
            );
        }


        $data['workspace_id'] = method_exists($this, 'resolveWorkspaceId') ? $this->resolveWorkspaceId($brandId) : \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId);


        $data['product_code'] =
            $code;


        $data['product_name'] =
            $name;


        return $this->productModel
            ->updateProduct(
                $id,
                $brandId,
                $data
            );
    }


    /**
     * Delete product owned by current brand.
     */
    public function deleteProduct(
        $id,
        $brandId,
        $deletedBy = null
    ) {
        $id =
            (int) $id;


        $brandId =
            (int) $brandId;


        $existing =
            $this->productModel
                ->getProductById(
                    $id,
                    $brandId,
                    false
                );


        if (!$existing) {

            throw new RuntimeException(
                'Product was not found for the current Customer Support brand.'
            );
        }


        return $this->productModel
            ->deleteProduct(
                $id,
                $brandId,
                $deletedBy
            );
    }
}