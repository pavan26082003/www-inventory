<?php

namespace Api\V1\customerSupport\Settings;

/**
 * Settings section data. PHP 7.4.33 compatible.
 */
class SettingsDataApiController extends \Api\V1\customerSupport\SettingsController
{
    /**
     * @param string $section
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function show($section = 'profile')
    {
        $legacy = $this->legacySectionRedirect($section);
        if ($legacy !== '') {
            return $this->fail('This settings section has moved.', 404);
        }

        try {
            return $this->ok($this->pagePayload($section));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support settings data API failed: ' . $e->getMessage());
            $status = $e->getMessage() === 'Access denied.' ? 403 : 500;
            $message = $status === 403
                ? 'You do not have permission to view these settings.'
                : 'Unable to load settings.';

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
