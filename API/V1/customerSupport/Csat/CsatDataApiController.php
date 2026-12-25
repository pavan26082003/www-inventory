<?php

namespace Api\V1\customerSupport\Csat;

/**
 * Customer Happiness data. PHP 7.4.33 compatible.
 */
class CsatDataApiController extends \Api\V1\customerSupport\CsatController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canViewCsat()) {
            return $this->fail('You do not have permission to view customer satisfaction.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();

            return $this->ok($this->pagePayload());
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support CSAT data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load customer satisfaction.', 500);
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
