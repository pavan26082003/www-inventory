<?php

namespace Api\V1\customerSupport\MyWork;

/**
 * My Work queue data. PHP 7.4.33 compatible.
 */
class MyWorkDataApiController extends \Api\V1\customerSupport\AgentWorkspaceController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canCustomerSupport('agent_workspace.view')) {
            return $this->fail('You do not have permission to view My Work.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();
            $payload = $this->workspacePayload();
            if ($payload === null) {
                return $this->fail('Your Customer Support person profile was not found.', 404);
            }

            return $this->ok($payload);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support My Work data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load My Work.', 500);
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
