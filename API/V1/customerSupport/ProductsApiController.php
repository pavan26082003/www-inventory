<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class ProductsApiController extends CustomerSupportProductController
{

    public function create()
    {
        if (!$this->canCustomerSupport('product.manage')) {
            return redirect()->to(site_url('customer-support/products'))
                ->with('customer_support_error', 'Access denied.');
        }


        try {

            /*
             * Always create the product under the
             * currently resolved Customer Support brand.
             *
             * Never trust brand_id from POST data.
             */
            $this->requireCustomerSupportBrandId();

            $brandId =
                $this->getCustomerSupportBrandId();


            if (!$brandId) {
                throw new \RuntimeException(
                    'No Customer Support brand is currently selected.'
                );
            }


            $data = array(
                'support_brand_id' =>
                    $brandId,

                'product_code' =>
                    trim(
                        (string)
                        $this->request->getPost(
                            'product_code'
                        )
                    ),

                'product_name' =>
                    trim(
                        (string)
                        $this->request->getPost(
                            'product_name'
                        )
                    ),

                'description' =>
                    trim(
                        (string)
                        $this->request->getPost(
                            'description'
                        )
                    ),

                'product_type' =>
                    trim(
                        (string)
                        $this->request->getPost(
                            'product_type'
                        )
                    ),

                'status' =>
                    trim(
                        (string)
                        $this->request->getPost(
                            'status'
                        )
                    ),

                'created_by_id' =>
                    $this->getCurrentUserId(),

                'updated_by_id' =>
                    $this->getCurrentUserId()
            );


            $this->productService->createProduct(
                $data
            );


            return redirect()
                ->to(
                    site_url(
                        'customer-support/products'
                    )
                )
                ->with(
                    'success',
                    'Product created successfully.'
                );

        } catch (\Throwable $e) {

            log_message(
                'error',
                'Customer Support Product Create Error: '
                . $e->getMessage()
                . ' | File: '
                . $e->getFile()
                . ' | Line: '
                . $e->getLine()
            );

            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    public function update(
        int $id
    ) {
        if (!$this->canCustomerSupport('product.manage')) {
            return redirect()->to(site_url('customer-support/products'))
                ->with('customer_support_error', 'Access denied.');
        }


        try {

            $this->requireCustomerSupportBrandId();

            $brandId =
                $this->getCustomerSupportBrandId();


            if (!$brandId) {
                throw new \RuntimeException(
                    'No Customer Support brand is currently selected.'
                );
            }


            $data = array(
                'support_brand_id' =>
                    $brandId,

                'product_code' =>
                    trim(
                        (string)
                        $this->request->getPost(
                            'product_code'
                        )
                    ),

                'product_name' =>
                    trim(
                        (string)
                        $this->request->getPost(
                            'product_name'
                        )
                    ),

                'description' =>
                    trim(
                        (string)
                        $this->request->getPost(
                            'description'
                        )
                    ),

                'product_type' =>
                    trim(
                        (string)
                        $this->request->getPost(
                            'product_type'
                        )
                    ),

                'status' =>
                    trim(
                        (string)
                        $this->request->getPost(
                            'status'
                        )
                    ),

                'updated_by_id' =>
                    $this->getCurrentUserId()
            );


            $this->productService->updateProduct(
                $id,
                (int) $brandId,
                $data
            );


            return redirect()
                ->to(
                    site_url(
                        'customer-support/products'
                    )
                )
                ->with(
                    'success',
                    'Product updated successfully.'
                );

        } catch (\Throwable $e) {

            log_message(
                'error',
                'Customer Support Product Update Error: '
                . $e->getMessage()
                . ' | File: '
                . $e->getFile()
                . ' | Line: '
                . $e->getLine()
            );

            return redirect()
                ->back()
                ->withInput()
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    public function delete(
        int $id
    ) {
        if (!$this->canCustomerSupport('product.manage')) {
            return redirect()->to(site_url('customer-support/products'))
                ->with('customer_support_error', 'Access denied.');
        }


        try {

            $this->requireCustomerSupportBrandId();
            $brandId = (int) $this->getCustomerSupportBrandId();
            $visible = (new \App\Models\CustomerSupport\ProductModel())->getProductById(
                $id,
                $brandId,
                true
            );
            if (
                is_array($visible)
                && (
                    !isset($visible['support_brand_id'])
                    || $visible['support_brand_id'] === null
                    || $visible['support_brand_id'] === ''
                )
            ) {
                return redirect()
                    ->back()
                    ->with(
                        'error',
                        'A shared product cannot be removed from this workspace.'
                    );
            }

            $this->productService->deleteProduct(
                $id,
                $brandId,
                $this->getCurrentUserId()
            );


            return redirect()
                ->to(
                    site_url(
                        'customer-support/products'
                    )
                )
                ->with(
                    'success',
                    'Product removed successfully.'
                );

        } catch (\Throwable $e) {

            log_message(
                'error',
                'Customer Support Product Delete Error: '
                . $e->getMessage()
                . ' | File: '
                . $e->getFile()
                . ' | Line: '
                . $e->getLine()
            );

            return redirect()
                ->back()
                ->with(
                    'error',
                    $e->getMessage()
                );
        }
    }

    public function sync()
    {
        $wantsJson = $this->wantsEnrollmentJson();
        if (!$this->canCustomerSupport('product.manage')) {
            return $this->enrollmentResponse($wantsJson, 403, array(
                'success' => false,
                'code' => 'ACCESS_DENIED',
                'message' => 'Access denied.'
            ));
        }

        $result = (new \App\Services\CustomerSupport\ErpModuleSyncService())->synchronize();
        $http = isset($result['http']) ? (int) $result['http'] : 503;

        return $this->enrollmentResponse($wantsJson, $http, array(
            'success' => !empty($result['ok']),
            'code' => isset($result['code']) ? $result['code'] : '',
            'message' => isset($result['message']) ? $result['message'] : ''
        ));
    }

    public function enroll()
    {
        $wantsJson = $this->wantsEnrollmentJson();
        if (!$this->canCustomerSupport('product.manage')) {
            return $this->enrollmentResponse($wantsJson, 403, array(
                'success' => false,
                'code' => 'ACCESS_DENIED',
                'message' => 'Access denied.'
            ));
        }

        try {
            $this->requireCustomerSupportBrandId();
            $brandId = (int) $this->getCustomerSupportBrandId();
        } catch (\Throwable $e) {
            $brandId = 0;
        }
        $result = (new \App\Services\CustomerSupport\ErpModuleEnrollmentService())->enroll(array(
            'support_brand_id' => $brandId,
            'source_module' => $this->request->getPost('source_module'),
            'action' => $this->request->getPost('action'),
            'actor_id' => (string) $this->getCurrentUserId(),
            'create_mapping' => $this->request->getPost('create_mapping') === '1'
        ));
        $http = isset($result['http']) ? (int) $result['http'] : 422;

        return $this->enrollmentResponse($wantsJson, $http, array(
            'success' => !empty($result['ok']),
            'code' => isset($result['code']) ? $result['code'] : '',
            'message' => isset($result['message']) ? $result['message'] : '',
            'product_id' => isset($result['product_id']) ? (int) $result['product_id'] : 0,
            'erp_module_id' => isset($result['erp_module_id']) ? (int) $result['erp_module_id'] : 0,
            'erp_status' => isset($result['erp_status']) ? $result['erp_status'] : '',
            'idempotent' => !empty($result['idempotent'])
        ));
    }
}
