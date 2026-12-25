<?php

namespace Api\V1\customerSupport\Integrations;

/**
 * Integration administration data. Does not return newly issued secrets.
 * PHP 7.4.33 compatible.
 */
class IntegrationsDataApiController extends \Api\V1\customerSupport\IntegrationAdminController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canCustomerSupport('integration.view') && !$this->canCustomerSupport('integration.manage')) {
            return $this->fail('You do not have permission to view integrations.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();

            return $this->ok($this->pagePayload());
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support integration data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load integrations.', 500);
        }
    }

    /**
     * Right-panel detail for one workspace integration.
     *
     * @param int|string $id
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function detail($id)
    {
        if (!$this->canCustomerSupport('integration.view') && !$this->canCustomerSupport('integration.manage')) {
            return $this->fail('You do not have permission to view integrations.', 403);
        }

        try {
            $brandId = $this->requireCustomerSupportBrandId();
            $detail = (new \App\Services\CustomerSupport\IntegrationDashboardService())
                ->detail((int) $id, (int) $brandId);
            if (!$detail) {
                return $this->fail('Integration was not found in this workspace.', 404);
            }

            return $this->ok($detail);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support integration detail API failed: ' . $e->getMessage());

            return $this->fail('Unable to load integration details.', 500);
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
