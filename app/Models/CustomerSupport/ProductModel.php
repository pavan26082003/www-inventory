<?php

namespace App\Models\CustomerSupport;

/**
 * ProductModel
 *
 * Customer Support product/module master.
 *
 * Database:
 *     customer_support
 *
 * Table:
 *     cs_products
 *
 * PHP 7.4.33 compatible.
 */
class ProductModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_products';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    protected $allowedFields = array(
        'erp_module_id',

        'product_code',
        'product_name',
        'description',
        'product_type',

        'status',

        'created_by_id',
        'updated_by_id',

        'created_at',
        'updated_at',
        'deleted_at'
    );

    protected $useTimestamps = true;

    protected $createdField = 'created_at';

    protected $updatedField = 'updated_at';


    /**
     * Apply Customer Support brand visibility.
     *
     * Brand products:
     *     brand_id = current brand
     *
     * Global products:
     *     brand_id IS NULL
     */
    protected function applyBrandVisibility(
        $builder,
        $brandId,
        $includeGlobal = true
    ) {
        $brandId = (int) $brandId;

        if ($brandId <= 0) {

            /*
             * Never return another brand's
             * data when no valid brand exists.
             */
            $builder->where(
                '1 = 0',
                null,
                false
            );

            return $builder;
        }


        if ($includeGlobal) {

            $builder->groupStart();

            $builder->where('workspace_id',
                $brandId
            );

            $builder->orWhere(
                'workspace_id IS NULL',
                null,
                false
            );

            $builder->groupEnd();

        } else {

            /*
             * Used for update/delete.
             *
             * Only products owned by this
             * exact brand may be modified.
             */
            $builder->where('workspace_id',
                $brandId
            );
        }


        return $builder;
    }


    /**
     * Product 3 is a legacy global ERP row with no ERP module id.
     * Ticket joins require deleted_at IS NULL, so this row stays stored.
     * Management and new-ticket lists omit it.
     *
     * @param mixed $builder
     * @return mixed
     */
    protected function excludeLegacyUnregisteredProduct($builder)
    {
        $builder->where(
            'id !=',
            3
        );

        return $builder;
    }


    /**
     * Products visible to a brand.
     */
    public function getProducts($brandId)
    {
        $brandId = (int) $brandId;

        if ($brandId <= 0) {
            return array();
        }


        $builder = $this->builder();


        $builder->where(
            'deleted_at IS NULL',
            null,
            false
        );


        $this->applyBrandVisibility(
            $builder,
            $brandId,
            true
        );
        $this->excludeLegacyUnregisteredProduct($builder);


        return $builder
            ->orderBy(
                'product_name',
                'ASC'
            )
            ->get()
            ->getResultArray();
    }


    /**
     * Active products visible to a brand.
     *
     * Used by New Ticket.
     */
    public function getActiveProducts($brandId)
    {
        $brandId = (int) $brandId;

        if ($brandId <= 0) {
            return array();
        }


        $builder = $this->builder();


        $builder->where(
            'status',
            'Active'
        );


        $builder->where(
            'deleted_at IS NULL',
            null,
            false
        );


        $this->applyBrandVisibility(
            $builder,
            $brandId,
            true
        );
        $this->excludeLegacyUnregisteredProduct($builder);


        return $builder
            ->orderBy(
                'product_name',
                'ASC'
            )
            ->get()
            ->getResultArray();
    }


    /**
     * Get product by ID.
     *
     * When brandId is supplied:
     *     product is scoped to that brand.
     *
     * includeGlobal=true:
     *     global product may also be returned.
     *
     * includeGlobal=false:
     *     only the exact brand-owned product
     *     can be returned.
     *
     * brandId remains optional only so the
     * existing TicketService remains compatible.
     */
    public function getProductById(
        $id,
        $brandId = null,
        $includeGlobal = true
    ) {
        $id = (int) $id;


        if ($id <= 0) {
            return null;
        }


        $builder = $this->builder();


        $builder->where(
            'id',
            $id
        );


        $builder->where(
            'deleted_at IS NULL',
            null,
            false
        );


        if (
            $brandId !== null
            &&
            (int) $brandId > 0
        ) {

            $this->applyBrandVisibility(
                $builder,
                (int) $brandId,
                $includeGlobal
            );
        }


        $result =
            $builder
                ->get()
                ->getRowArray();


        return $result ?: null;
    }


    /**
     * Get product by code.
     */
    public function getProductByCode(
        $productCode,
        $brandId,
        $includeGlobal = true
    ) {
        $productCode =
            trim(
                (string) $productCode
            );


        $brandId =
            (int) $brandId;


        if (
            $productCode === ''
            ||
            $brandId <= 0
        ) {

            return null;
        }


        $builder = $this->builder();


        $builder->where(
            'product_code',
            $productCode
        );


        $builder->where(
            'deleted_at IS NULL',
            null,
            false
        );


        $this->applyBrandVisibility(
            $builder,
            $brandId,
            $includeGlobal
        );


        $result =
            $builder
                ->get()
                ->getRowArray();


        return $result ?: null;
    }


    /**
     * Check product code for current brand.
     *
     * Global products are included in the
     * duplicate check.
     */
    public function productCodeExists(
        $productCode,
        $brandId,
        $ignoreId = null
    ) {
        $productCode =
            trim(
                (string) $productCode
            );


        $brandId =
            (int) $brandId;


        if (
            $productCode === ''
            ||
            $brandId <= 0
        ) {

            return false;
        }


        $builder = $this->builder();


        $builder->where(
            'product_code',
            $productCode
        );


        $builder->where(
            'deleted_at IS NULL',
            null,
            false
        );


        $this->applyBrandVisibility(
            $builder,
            $brandId,
            true
        );


        if (
            $ignoreId !== null
            &&
            (int) $ignoreId > 0
        ) {

            $builder->where(
                'id !=',
                (int) $ignoreId
            );
        }


        return $builder
            ->countAllResults() > 0;
    }


    /**
     * Create brand-owned product.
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


        if ($brandId <= 0) {

            throw new \InvalidArgumentException(
                'A valid Customer Support brand is required to create a product.'
            );
        }


        $data['workspace_id'] = method_exists($this, 'resolveWorkspaceId') ? $this->resolveWorkspaceId($brandId) : \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId);


        $this->insert(
            $data
        );


        return (int)
            $this->getInsertID();
    }


    /**
     * Update only a product owned
     * by the supplied brand.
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

            return false;
        }


        /*
         * Never allow POST data to move
         * the product to another brand.
         */
        $data['workspace_id'] = method_exists($this, 'resolveWorkspaceId') ? $this->resolveWorkspaceId($brandId) : \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId);


        $data['updated_at'] =
            $this->currentTimestamp();


        return (bool)
            $this->builder()
                ->where(
                    'id',
                    $id
                )
                ->where('workspace_id',
                    $brandId
                )
                ->where(
                    'deleted_at IS NULL',
                    null,
                    false
                )
                ->update(
                    $data
                );
    }


    /**
     * Soft-delete only a product
     * belonging to the supplied brand.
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


        if (
            $id <= 0
            ||
            $brandId <= 0
        ) {

            return false;
        }


        $timestamp =
            $this->currentTimestamp();


        $data =
            array(
                'status' =>
                    'Inactive',

                'deleted_at' =>
                    $timestamp,

                'updated_at' =>
                    $timestamp
            );


        if (
            $deletedBy !== null
            &&
            trim(
                (string) $deletedBy
            ) !== ''
        ) {

            $data['updated_by_id'] =
                trim(
                    (string) $deletedBy
                );
        }


        return (bool)
            $this->builder()
                ->where(
                    'id',
                    $id
                )
                ->where('workspace_id',
                    $brandId
                )
                ->where(
                    'deleted_at IS NULL',
                    null,
                    false
                )
                ->update(
                    $data
                );
    }
}