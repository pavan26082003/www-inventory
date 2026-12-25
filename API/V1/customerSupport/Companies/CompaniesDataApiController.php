<?php

namespace Api\V1\customerSupport\Companies;

/**
 * Customer company list data. PHP 7.4.33 compatible.
 */
class CompaniesDataApiController extends \Api\V1\customerSupport\CustomerCompanyController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canCustomerSupport('company.view')) {
            return $this->fail('You do not have permission to view customer companies.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();

            return $this->ok($this->pagePayload());
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support company data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load customer companies.', 500);
        }
    }

    /**
     * @param int $id
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function show($id)
    {
        if (!$this->canCustomerSupport('company.view')) {
            return $this->fail('You do not have permission to view this customer company.', 403);
        }

        try {
            return $this->ok($this->detailPayload($id));
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            return $this->fail('Customer company was not found.', 404);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support company detail data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load this customer company.', 500);
        }
    }

    /**
     * @param array $data
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function ok(array $data)
    {
        return $this->response->setJSON(array(
            'success' => true,
            'data' => $data
        ));
    }

    /**
     * @param string $message
     * @param int $status
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function fail($message, $status)
    {
        return $this->response->setStatusCode((int) $status)->setJSON(array(
            'success' => false,
            'message' => (string) $message
        ));
    }
}
