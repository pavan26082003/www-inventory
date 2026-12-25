<?php

namespace Api\V1\customerSupport\Automation;

/**
 * Automation rules, macros, and saved views data. PHP 7.4.33 compatible.
 */
class AutomationDataApiController extends \Api\V1\customerSupport\AutomationController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canCustomerSupport('automation.view')
            && !$this->canCustomerSupport('macro.view')
            && !$this->canCustomerSupport('saved_view.view')
        ) {
            return $this->fail('You do not have permission to view automation.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();

            return $this->ok($this->pagePayload());
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support automation data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load automation.', 500);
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
