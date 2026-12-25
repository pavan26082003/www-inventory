<?php

namespace Api\V1\customerSupport\Admin;

/**
 * Administration data. Does not run workers. PHP 7.4.33 compatible.
 */
class AdminDataApiController extends \Api\V1\customerSupport\AdminController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        try {
            return $this->ok($this->pagePayload());
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support administration data API failed: ' . $e->getMessage());
            $status = $e->getMessage() === 'Access denied.' ? 403 : 500;
            $message = $status === 403
                ? 'You do not have permission to view administration.'
                : 'Unable to load administration.';

            return $this->fail($message, $status);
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
