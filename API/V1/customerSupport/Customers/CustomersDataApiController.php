<?php

namespace Api\V1\customerSupport\Customers;

/**
 * Customer list data. PHP 7.4.33 compatible.
 */
class CustomersDataApiController extends \Api\V1\customerSupport\CustomerController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canCustomerSupport('customer.view')) {
            return $this->fail('You do not have permission to view customers.', 403);
        }

        try {
            return $this->ok($this->listPayload());
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support customer data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load customers.', 500);
        }
    }

    /**
     * @param int $id
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function show($id)
    {
        if (!$this->canCustomerSupport('customer.view')) {
            return $this->fail('You do not have permission to view this customer.', 403);
        }

        try {
            return $this->ok($this->detailPayload($id));
        } catch (\CodeIgniter\Exceptions\PageNotFoundException $e) {
            return $this->fail('Customer was not found.', 404);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support customer detail data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load this customer.', 500);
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
