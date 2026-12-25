<?php

namespace Api\V1\customerSupport\Base;

use Api\V1\customerSupport\CustomerSupportBaseController;

/**
 * Session-authenticated JSON base for Customer Support browser APIs.
 *
 * This is separate from CustomerSupportApiBaseController, which
 * authenticates integration clients. PHP 7.4.33 compatible.
 */
class CustomerSupportApiController extends CustomerSupportBaseController
{
    /**
     * @param array $data
     * @param int $status
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function jsonData(array $data, $status = 200)
    {
        return $this->response->setStatusCode((int) $status)->setJSON(array(
            'success' => true,
            'data' => $this->customerSupportJsonReady($data)
        ));
    }

    /**
     * @param string $message
     * @param int $status
     * @param array $errors
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function jsonFail($message, $status = 400, array $errors = array())
    {
        return $this->response->setStatusCode((int) $status)->setJSON(array(
            'success' => false,
            'message' => (string) $message,
            'errors' => $errors
        ));
    }
}
