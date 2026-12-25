<?php

namespace Api\V1\customerSupport\Products;

use Api\V1\customerSupport\Base\CustomerSupportApiController;
use App\Services\CustomerSupport\ErpModuleSyncService;
use App\Services\CustomerSupport\ProductService;
use Config\CustomerSupportIntegrationModules;

/**
 * Structured product list for the existing Products page.
 * Mutations stay on the existing product action routes.
 * PHP 7.4.33 compatible.
 */
class ProductsDataApiController extends CustomerSupportApiController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canCustomerSupport('product.view')) {
            return $this->jsonFail('You do not have permission to view products.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();
            $brandId = $this->getCustomerSupportBrandId();
            $products = (new ProductService())->getProducts($brandId);
            $erpSync = array(
                'ready' => false,
                'unlinked' => array(),
                'by_id' => array(),
                'last_result' => 'never',
                'last_success_at' => '',
                'last_error_code' => '',
                'interval_minutes' => 30
            );
            try {
                $erpSync = (new ErpModuleSyncService())->pageState($brandId);
            } catch (\Throwable $syncError) {
                log_message('error', 'Customer Support product API could not load ERP sync status.');
            }

            $byId = isset($erpSync['by_id']) && is_array($erpSync['by_id']) ? $erpSync['by_id'] : array();
            $items = array();
            foreach ($products as $product) {
                if (!is_array($product)) {
                    continue;
                }
                $code = strtoupper(trim((string) (isset($product['product_code']) ? $product['product_code'] : '')));
                $moduleId = !empty($product['erp_module_id']) ? (int) $product['erp_module_id'] : 0;
                $registry = $moduleId > 0 && isset($byId[$moduleId]) ? $byId[$moduleId] : null;
                $brand = isset($product['support_brand_id']) ? $product['support_brand_id'] : null;
                $isGlobal = $brand === null || $brand === '';
                $items[] = array(
                    'id' => isset($product['id']) ? (int) $product['id'] : 0,
                    'product_code' => isset($product['product_code']) ? (string) $product['product_code'] : '',
                    'product_name' => isset($product['product_name']) ? (string) $product['product_name'] : '',
                    'description' => isset($product['description']) ? (string) $product['description'] : '',
                    'product_type' => isset($product['product_type']) ? (string) $product['product_type'] : '',
                    'status' => isset($product['status']) ? (string) $product['status'] : '',
                    'erp_module_id' => $moduleId > 0 ? $moduleId : null,
                    'support_brand_id' => $isGlobal ? null : (int) $brand,
                    'is_global' => $isGlobal,
                    'linked' => $moduleId > 0,
                    'erp_key' => (!$isGlobal && (int) $brand > 0) ? (string) CustomerSupportIntegrationModules::erpModuleKey($code) : '',
                    'erp_status' => $registry && isset($registry['erp_status']) ? (string) $registry['erp_status'] : 'Not synchronized'
                );
            }

            $unlinked = array();
            if (!empty($erpSync['unlinked']) && is_array($erpSync['unlinked'])) {
                foreach ($erpSync['unlinked'] as $module) {
                    if (!is_array($module)) {
                        continue;
                    }
                    $unlinked[] = array(
                        'module_name' => isset($module['module_name']) ? (string) $module['module_name'] : '',
                        'module_key' => isset($module['module_key']) ? (string) $module['module_key'] : '',
                        'erp_status' => isset($module['erp_status']) ? (string) $module['erp_status'] : ''
                    );
                }
            }

            return $this->jsonData(array(
                'products' => $items,
                'erp' => array(
                    'ready' => !empty($erpSync['ready']),
                    'last_result' => isset($erpSync['last_result']) ? (string) $erpSync['last_result'] : 'never',
                    'last_success_at' => isset($erpSync['last_success_at']) ? (string) $erpSync['last_success_at'] : '',
                    'last_error_code' => isset($erpSync['last_error_code']) ? (string) $erpSync['last_error_code'] : '',
                    'interval_minutes' => isset($erpSync['interval_minutes']) ? (int) $erpSync['interval_minutes'] : 30,
                    'unlinked' => $unlinked
                )
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support product data API failed: ' . $e->getMessage());

            return $this->jsonFail('Unable to load products.', 500);
        }
    }
}
