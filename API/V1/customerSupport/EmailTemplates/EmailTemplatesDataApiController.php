<?php

namespace Api\V1\customerSupport\EmailTemplates;

/**
 * Email template library data. PHP 7.4.33 compatible.
 */
class EmailTemplatesDataApiController extends \Api\V1\customerSupport\EmailTemplateController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canCustomerSupport('email.view')) {
            return $this->fail('You do not have permission to view email templates.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();
            $filters = array(
                'q' => trim((string) $this->request->getGet('q')),
                'event_key' => trim((string) $this->request->getGet('event_key')),
                'status' => trim((string) $this->request->getGet('status')),
                'category' => trim((string) $this->request->getGet('category'))
            );
            if ($filters['category'] === '') {
                $filters['category'] = 'all';
            }

            return $this->ok($this->libraryPayload($filters));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support email template data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load email templates.', 500);
        }
    }

    /**
     * Editor configuration for a new template or one existing template.
     *
     * @param int $id
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function editor($id = 0)
    {
        if (!$this->canCustomerSupport('email.view')) {
            return $this->fail('You do not have permission to view email templates.', 403);
        }

        try {
            $studio = $this->editorPayload((int) $id);
            if ($studio === null) {
                return $this->fail('Email template was not found.', 404);
            }

            return $this->ok($studio);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support email template editor API failed: ' . $e->getMessage());

            return $this->fail('Unable to load the email template editor.', 500);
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
