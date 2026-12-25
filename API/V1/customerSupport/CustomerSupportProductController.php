<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\ProductService;
use Throwable;


/**
 * Customer Support Product Controller
 *
 * Product/module management for Customer Support.
 *
 * IMPORTANT:
 *
 * Products must always use the same resolved Customer Support
 * brand context as tickets, customers and teams.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerSupportProductController
    extends CustomerSupportBaseController
{
    /**
     * @var ProductService
     */
    protected $productService;


    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->productService =
            new ProductService();
    }


    /**
     * ---------------------------------------------------------------
     * Product List
     * ---------------------------------------------------------------
     */
    public function index()
    {
        if (!$this->canCustomerSupport('product.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }


        try {

            /*
             * Resolve the same Customer Support tenant/brand
             * used by the rest of the application.
             */
            $this->requireCustomerSupportBrandId();

            $brandId =
                $this->getCustomerSupportBrandId();


            /*
             * Load products only for the current brand.
             */
            $products =
                $this->productService->getProducts(
                    $brandId
                );

            $erpSync = array('ready' => false, 'unlinked' => array(), 'by_id' => array());
            try {
                $erpSync = (new \App\Services\CustomerSupport\ErpModuleSyncService())->pageState($brandId);
            } catch (Throwable $syncError) {
                log_message('error', 'Customer Support ERP sync status could not be loaded.');
            }


            return $this->customerSupportUiResponse(
                
                array(
                    'page' =>
                        'products',

                    'pageTitle' =>
                        'Products',

                    'products' =>
                        $products,

                    'erpSync' =>
                        $erpSync,

                    'support_brand_id' =>
                        $brandId
                )
            );

        } catch (Throwable $e) {

            log_message(
                'error',
                'Customer Support Product Index Error: '
                . $e->getMessage()
                . ' | File: '
                . $e->getFile()
                . ' | Line: '
                . $e->getLine()
            );

            return $this->response
                ->setStatusCode(500)
                ->setBody(
                    'Unable to load Customer Support products.'
                );
        }
    }


    /**
     * ---------------------------------------------------------------
     * Create Product
     * ---------------------------------------------------------------
     */


    /**
     * ---------------------------------------------------------------
     * Update Product
     * ---------------------------------------------------------------
     */


    /**
     * ---------------------------------------------------------------
     * Delete Product
     * ---------------------------------------------------------------
     */


    /**
     * ---------------------------------------------------------------
     * Current ERP/eFactor User
     * ---------------------------------------------------------------
     */
    protected function getCurrentUserId()
    {
        $session = session();

        $userId =
            $session->get('user_id');

        if (
            $userId === null ||
            $userId === ''
        ) {
            $userId =
                $session->get(
                    'factor_user_id'
                );
        }

        if (
            $userId === null ||
            $userId === ''
        ) {
            $userId =
                $session->get(
                    'login_user_id'
                );
        }

        if (
            $userId === null ||
            $userId === ''
        ) {
            return null;
        }

        return (string) $userId;
    }

    /**
     * Run one verified ERP registry synchronization for an authorized administrator.
     */

    /**
     * Link or refresh one verified ERP module for the current workspace.
     * Posted brand, module id, and product name are not authoritative.
     */

    /**
     * @return bool
     */
    protected function wantsEnrollmentJson()
    {
        $accept = strtolower($this->request->getHeaderLine('Accept'));
        $requested = strtolower($this->request->getHeaderLine('X-Requested-With'));

        return strpos($accept, 'application/json') !== false || $requested === 'xmlhttprequest';
    }

    /**
     * @return bool
     */
    protected function enrollmentCsrfValid()
    {
        $security = config('Security');
        $posted = $this->request->getPost($security->tokenName);
        if (!is_string($posted) || $posted === '') {
            $posted = trim((string) $this->request->getHeaderLine($security->headerName));
        }
        helper('security');
        $expected = csrf_hash();
        if (!is_string($posted) || $posted === '' || !is_string($expected) || $expected === '' || strlen($posted) !== strlen($expected)) {
            return false;
        }

        return hash_equals($expected, $posted);
    }

    /**
     * @param bool $wantsJson
     * @param int $http
     * @param array $body
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function enrollmentResponse($wantsJson, $http, array $body)
    {
        if ($wantsJson) {
            return $this->response->setStatusCode((int) $http)->setJSON($body);
        }

        $message = isset($body['message']) ? (string) $body['message'] : '';
        $redirect = redirect()->to(site_url('customer-support/products'));
        if (!empty($body['success'])) {
            return $redirect->with('success', $message);
        }

        return $redirect->with('error', $message !== '' ? $message : 'The ERP module could not be enrolled.');
    }
}