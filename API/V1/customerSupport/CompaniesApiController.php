<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class CompaniesApiController extends CustomerCompanyController
{
    /**
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public static function tenantCustomers($limit = null, $offset = 0)
    {
        return (new \App\Models\CustomerSupport\CustomerModel())->getTenantCustomers($limit, $offset);
    }

    /**
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public static function tenantCompanies($limit = null, $offset = 0)
    {
        return (new \App\Models\CustomerSupport\CustomerCompanyModel())->getTenantCompanies($limit, $offset);
    }

    public function context()
    {
        if (!$this->canCustomerSupport('company.view')) {
            return $this->jsonResponse(array('success' => false, 'message' => 'Access denied.'), 403);
        }


        try {
            $brandId = $this->requireCustomerSupportBrandId();

            return $this->jsonResponse(
                array(
                    'success' => true,

                    'support_brand_id' =>
                        (int) $brandId
                )
            );
        } catch (\Throwable $e) {

            return $this->jsonResponse(
                array(
                    'success' => false,
                    'message' => $e->getMessage()
                ),
                500
            );
        }
    }

    public function index()
    {
        if (!$this->canCustomerSupport('company.view')) {
            return $this->jsonResponse(array('success' => false, 'message' => 'Access denied.'), 403);
        }


        try {
            $this->requireCustomerSupportBrandId();

            $companies =
                $this->companyModel
                    ->getTenantCompanies();

            return $this->jsonResponse(
                array(
                    'success' => true,


                    'support_brand_id' =>
                        $this->companyModel
                            ->getCurrentBrandId(),

                    'count' =>
                        count($companies),

                    'companies' =>
                        $companies
                )
            );
        } catch (\Throwable $e) {

            return $this->jsonResponse(
                array(
                    'success' => false,
                    'message' => $e->getMessage()
                ),
                500
            );
        }
    }

    public function show($id)
    {
        if (!$this->canCustomerSupport('company.view')) {
            return $this->jsonResponse(array('success' => false, 'message' => 'Access denied.'), 403);
        }


        try {
            $this->requireCustomerSupportBrandId();

            $company =
                $this->companyModel
                    ->getTenantCompanyById($id);

            if (!$company) {
                return $this->jsonResponse(
                    array(
                        'success' => false,


                        'message' =>
                            'Customer company was not found in the current tenant.'
                    ),
                    404
                );
            }

            return $this->jsonResponse(
                array(
                    'success' => true,


                    'support_brand_id' =>
                        $this->companyModel
                            ->getCurrentBrandId(),

                    'company' =>
                        $company
                )
            );
        } catch (\Throwable $e) {

            return $this->jsonResponse(
                array(
                    'success' => false,
                    'message' => $e->getMessage()
                ),
                500
            );
        }
    }

    public function create()
    {
        if (!$this->canCustomerSupport('company.manage')) {
            return $this->jsonResponse(array('success' => false, 'message' => 'Access denied.'), 403);
        }


        try {
            $this->requireCustomerSupportBrandId();

            $data =
                $this->request->getPost();

            /*
             * brand_id is determined server-side from BrandContext.
             * Never accept it from POST data.
             */

            $companyId =
                $this->companyModel
                    ->createCompany($data);

            $company =
                $this->companyModel
                    ->getTenantCompanyById(
                        $companyId
                    );

            return $this->jsonResponse(
                array(
                    'success' => true,

                    'message' =>
                        'Customer company created successfully.',


                    'support_brand_id' =>
                        $this->companyModel
                            ->getCurrentBrandId(),

                    'company_id' =>
                        $companyId,

                    'company' =>
                        $company
                ),
                201
            );
        } catch (\InvalidArgumentException $e) {

            return $this->jsonResponse(
                array(
                    'success' => false,
                    'message' => $e->getMessage()
                ),
                422
            );
        } catch (\Throwable $e) {

            return $this->jsonResponse(
                array(
                    'success' => false,
                    'message' => $e->getMessage()
                ),
                500
            );
        }
    }

    public function update($id)
    {
        if (!$this->canCustomerSupport('company.manage')) {
            return $this->jsonResponse(array('success' => false, 'message' => 'Access denied.'), 403);
        }


        try {
            $this->requireCustomerSupportBrandId();

            $data =
                $this->request->getPost();

            $updated =
                $this->companyModel
                    ->updateCompany(
                        $id,
                        $data
                    );

            if (!$updated) {
                return $this->jsonResponse(
                    array(
                        'success' => false,


                        'message' =>
                            'Customer company was not found in the current tenant or could not be updated.'
                    ),
                    404
                );
            }

            $company =
                $this->companyModel
                    ->getTenantCompanyById($id);

            return $this->jsonResponse(
                array(
                    'success' => true,

                    'message' =>
                        'Customer company updated successfully.',


                    'support_brand_id' =>
                        $this->companyModel
                            ->getCurrentBrandId(),

                    'company' =>
                        $company
                )
            );
        } catch (\InvalidArgumentException $e) {

            return $this->jsonResponse(
                array(
                    'success' => false,
                    'message' => $e->getMessage()
                ),
                422
            );
        } catch (\Throwable $e) {

            return $this->jsonResponse(
                array(
                    'success' => false,
                    'message' => $e->getMessage()
                ),
                500
            );
        }
    }

    public function delete($id)
    {
        if (!$this->canCustomerSupport('company.manage')) {
            return $this->jsonResponse(array('success' => false, 'message' => 'Access denied.'), 403);
        }


        try {
            $this->requireCustomerSupportBrandId();

            $deleted =
                $this->companyModel
                    ->deleteCompany($id);

            if (!$deleted) {
                return $this->jsonResponse(
                    array(
                        'success' => false,


                        'message' =>
                            'Customer company was not found in the current tenant.'
                    ),
                    404
                );
            }

            return $this->jsonResponse(
                array(
                    'success' => true,

                    'message' =>
                        'Customer company deleted successfully.',


                    'company_id' =>
                        (int) $id
                )
            );
        } catch (\RuntimeException $e) {
            return $this->jsonResponse(
                array(
                    'success' => false,
                    'message' => $e->getMessage()
                ),
                422
            );
        } catch (\Throwable $e) {

            return $this->jsonResponse(
                array(
                    'success' => false,
                    'message' => $e->getMessage()
                ),
                500
            );
        }
    }
}
