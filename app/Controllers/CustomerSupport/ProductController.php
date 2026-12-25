<?php

namespace App\Controllers\CustomerSupport;

/**
 * Products page. The product table is filled by the Products data API.
 * PHP 7.4.33 compatible.
 */
class ProductController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        return $this->showStaffPage('products', 'Products', 'product.view', array(
            'json' => 'customer-support/api/products'
        ));
    }
}
