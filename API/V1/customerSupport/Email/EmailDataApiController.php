<?php

namespace Api\V1\customerSupport\Email;

/**
 * Email channel data. PHP 7.4.33 compatible.
 */
class EmailDataApiController extends \Api\V1\customerSupport\EmailChannelController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function index()
    {
        if (!$this->canCustomerSupport('email.view')) {
            return $this->fail('You do not have permission to view the email channel.', 403);
        }

        try {
            $this->requireCustomerSupportBrandId();
            $data = $this->pagePayload();
            $unavailable = !empty($data['configurationError']);
            $data['configurationError'] = '';
            $data['configuration_unavailable'] = $unavailable;
            $data = $this->redactSecrets($data);

            return $this->ok($data);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support email channel data API failed: ' . $e->getMessage());

            return $this->fail('Unable to load the email channel.', 500);
        }
    }

    /**
     * @param array $data
     * @return array
     */
    protected function redactSecrets(array $data)
    {
        if (isset($data['mailboxes']) && is_array($data['mailboxes'])) {
            $mailboxes = array();
            foreach ($data['mailboxes'] as $mailbox) {
                $mailboxes[] = $this->redactMailbox($mailbox);
            }
            $data['mailboxes'] = $mailboxes;
        }
        if (isset($data['configuredMailbox'])) {
            $data['configuredMailbox'] = $this->redactMailbox($data['configuredMailbox']);
        }

        return $data;
    }

    /**
     * @param mixed $mailbox
     * @return mixed
     */
    protected function redactMailbox($mailbox)
    {
        if (!is_array($mailbox)) {
            return $mailbox;
        }
        $hidden = array(
            'smtp_secret_encrypted',
            'imap_secret_encrypted',
            'mail_password',
            'smtp_password',
            'imap_password',
            'smtp_password_env',
            'imap_password_env'
        );
        foreach ($hidden as $key) {
            unset($mailbox[$key]);
        }

        return $mailbox;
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
