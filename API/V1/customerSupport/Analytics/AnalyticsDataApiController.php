<?php

namespace Api\V1\customerSupport\Analytics;

/**
 * Analytics data. PHP 7.4.33 compatible.
 */
class AnalyticsDataApiController extends \Api\V1\customerSupport\AnalyticsController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canViewAnalytics()) {
            return $this->fail('You do not have permission to view analytics.', 403);
        }
        if (!\App\Services\CustomerSupport\FeatureFlagService::enabled('analytics')) {
            return $this->fail('Analytics is disabled.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();
            $data = $this->pagePayload();
            if (!empty($data['analyticsLoadError'])) {
                return $this->fail('Unable to load report.', 500);
            }

            return $this->ok($data);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support analytics data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load analytics.', 500);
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
