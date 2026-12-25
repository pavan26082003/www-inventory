<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class EmailChannelsApiController extends EmailChannelController
{

    public function connectMailbox($mailboxId = null)
    {
        if (!$this->canCustomerSupport('email.manage')) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $payload = array(
                'name' => $this->request->getPost('name'),
                'display_name' => $this->request->getPost('display_name'),
                'email_address' => $this->request->getPost('email_address'),
                'provider' => $this->request->getPost('provider'),
                'inbound_enabled' => $this->request->getPost('inbound_enabled'),
                'outbound_enabled' => $this->request->getPost('outbound_enabled'),
                'send_acknowledgement' => $this->request->getPost('send_acknowledgement'),
                'is_default' => $this->request->getPost('is_default'),
                'smtp_host' => $this->request->getPost('smtp_host'),
                'smtp_port' => $this->request->getPost('smtp_port'),
                'smtp_encryption' => $this->request->getPost('smtp_encryption'),
                'smtp_username' => $this->request->getPost('smtp_username'),
                'imap_host' => $this->request->getPost('imap_host'),
                'imap_port' => $this->request->getPost('imap_port'),
                'imap_encryption' => $this->request->getPost('imap_encryption'),
                'imap_username' => $this->request->getPost('imap_username'),
                'imap_folder' => $this->request->getPost('imap_folder'),
                'mail_password' => $this->request->getPost('mail_password'),
                'smtp_password' => $this->request->getPost('smtp_password'),
                'imap_password' => $this->request->getPost('imap_password'),
                'same_credential' => $this->request->getPost('same_credential'),
                'replace_credential' => $this->request->getPost('replace_credential')
            );

            $mailbox = $this->service()->connectSupportMailbox(
                $payload,
                $this->actorId(),
                $mailboxId !== null ? (int) $mailboxId : null
            );

            return redirect()->to(site_url('customer-support/email'))
                ->with(
                    'customer_support_success',
                    'Support mailbox saved for ' . (isset($mailbox['email_address']) ? $mailbox['email_address'] : 'this brand') . '.'
                );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Connect Mailbox Error: ' . $e->getMessage());
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function saveMailbox($mailboxId = null)
    {
        if (!$this->canCustomerSupport('email.manage')) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $payload = array(
                'default_product_id' => $this->request->getPost('default_product_id'),
                'default_team_id' => $this->request->getPost('default_team_id'),
                'default_priority' => $this->request->getPost('default_priority'),
                'assignment_rule' => $this->request->getPost('assignment_rule'),
                'unknown_sender_policy' => $this->request->getPost('unknown_sender_policy'),
                'send_acknowledgement' => $this->request->getPost('send_acknowledgement'),
                'ack_subject_template' => $this->request->getPost('ack_subject_template'),
                'ack_body_template' => $this->request->getPost('ack_body_template'),
                'ack_signature_template' => $this->request->getPost('ack_signature_template')
            );

            $this->service()->saveMailbox(
                $payload,
                $this->actorId(),
                $mailboxId !== null ? (int) $mailboxId : null
            );

            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_success', 'Email routing and acknowledgement settings saved.');
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Email Mailbox Save Error: ' . $e->getMessage());
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function setDefaultMailbox($mailboxId)
    {
        if (!$this->canCustomerSupport('email.manage')) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $this->service()->setDefaultSupportMailbox((int) $mailboxId, $this->actorId());
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_success', 'Default support mailbox updated.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function activateMailbox($mailboxId)
    {
        if (!$this->canCustomerSupport('email.manage')) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $this->service()->activateSupportMailbox((int) $mailboxId, $this->actorId());
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_success', 'Support mailbox activated. The inbox baseline was not changed.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function deactivateMailbox($mailboxId)
    {
        if (!$this->canCustomerSupport('email.manage')) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $this->service()->deactivateSupportMailbox((int) $mailboxId, $this->actorId());
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_success', 'Support mailbox deactivated. Email history was preserved.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function initializeBaseline($mailboxId)
    {
        if (!$this->canCustomerSupport('email.manage')) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $result = $this->service()->initializeInboxBaseline((int) $mailboxId, $this->actorId());
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_success', $result['message']);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Baseline Init Error: ' . $e->getMessage());
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function testMailbox($mailboxId)
    {
        if (!$this->canCustomerSupport('email.manage')) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $result = $this->service()->testMailbox((int) $mailboxId);
            $messages = array();
            $messages[] = 'IMAP: ' . $result['imap']['message'];
            $messages[] = 'SMTP: ' . $result['smtp']['message'];

            $allGood = (!empty($result['imap']['success']) || strpos($result['imap']['message'], 'disabled') !== false)
                && (!empty($result['smtp']['success']) || strpos($result['smtp']['message'], 'disabled') !== false);

            return redirect()->to(site_url('customer-support/email'))
                ->with($allGood ? 'customer_support_success' : 'customer_support_error', implode(' | ', $messages));
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function checkNewMail($mailboxId)
    {
        if (!$this->canCustomerSupport('email.manage')) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $result = $this->service()->checkForNewMail((int) $mailboxId, $this->actorId());

            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_success', $result['message'])
                ->with('cs_new_mail_check', $result);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Check New Mail Error: ' . $e->getMessage());
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function fetchMailbox($mailboxId)
    {
        if (!$this->canCustomerSupport('email.process')) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $result = $this->service()->pollMailbox((int) $mailboxId, 25);
            $message = 'Email fetch completed: '
                . (int) $result['processed'] . ' processed, '
                . (int) $result['duplicates'] . ' duplicates, '
                . (int) $result['failed'] . ' failed.';

            return redirect()->to(site_url('customer-support/email'))
                ->with($result['failed'] > 0 ? 'customer_support_error' : 'customer_support_success', $message);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Email Fetch Error: ' . $e->getMessage());
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function sendTestEmail()
    {
        if (!$this->canCustomerSupport('email.process')) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', 'Access denied.');
        }

        $mailboxId = (int) $this->request->getPost('mailbox_id');
        $toEmail = trim((string) $this->request->getPost('to_email'));
        $selectedRecipient = trim((string) $this->request->getPost('recipient_email'));
        $subject = trim((string) $this->request->getPost('subject'));

        if ($toEmail === '' && $selectedRecipient !== '') {
            $toEmail = $selectedRecipient;
        }

        try {
            $this->requireCustomerSupportBrandId();

            $result = $this->service()->sendTestEmail(
                $mailboxId,
                $toEmail,
                $subject
            );

            return redirect()->to(site_url('customer-support/email'))
                ->with(
                    'customer_support_success',
                    'Test email sent from ' . $result['from_email'] . ' to ' . $result['to_email'] . '. No customer or ticket was changed.'
                );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Test Email Error: ' . $e->getMessage());

            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', $e->getMessage())
                ->with('cs_test_to_email', $toEmail)
                ->with('cs_test_subject', $subject);
        }
    }

    public function processQueue()
    {
        if (!$this->canCustomerSupport('email.process')) {
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $result = $this->service()->processOutboundQueue(25);
            $message = 'Outbound queue processed: '
                . (int) $result['sent'] . ' sent, '
                . (int) $result['failed'] . ' failed.';

            return redirect()->to(site_url('customer-support/email'))
                ->with($result['failed'] > 0 ? 'customer_support_error' : 'customer_support_success', $message);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Email Queue Error: ' . $e->getMessage());
            return redirect()->to(site_url('customer-support/email'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function messageDetail($id)
    {
        if (!$this->canCustomerSupport('email.view')) {
            return $this->response
                ->setStatusCode(403)
                ->setContentType('application/json')
                ->setJSON(array(
                    'success' => false,
                    'message' => 'Access denied.'
                ));
        }

        try {
            $this->requireCustomerSupportBrandId();
            $detail = $this->service()->getMessageDetailForUi((int) $id);
            if (!$detail) {
                return $this->response
                    ->setStatusCode(404)
                    ->setContentType('application/json')
                    ->setJSON(array(
                        'success' => false,
                        'message' => 'Email message not found.'
                    ));
            }

            return $this->response
                ->setContentType('application/json')
                ->setJSON(array(
                    'success' => true,
                    'message' => $detail
                ));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Email Message Detail Error: ' . $e->getMessage());

            return $this->response
                ->setStatusCode(500)
                ->setContentType('application/json')
                ->setJSON(array(
                    'success' => false,
                    'message' => 'Unable to load email message details.'
                ));
        }
    }

    public function sendMessage($id)
    {
        if (!$this->canCustomerSupport('email.process')) {
            return $this->response
                ->setStatusCode(403)
                ->setContentType('application/json')
                ->setJSON(array(
                    'success' => false,
                    'message' => 'Access denied.'
                ));
        }

        try {
            $this->requireCustomerSupportBrandId();
            $result = $this->service()->sendOutboundMessageById((int) $id);

            return $this->response
                ->setContentType('application/json')
                ->setJSON($result);
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            $statusCode = 400;

            if (stripos($message, 'not found') !== false) {
                $statusCode = 404;
            } elseif (stripos($message, 'already been sent') !== false) {
                $statusCode = 409;
            } elseif (stripos($message, 'already being sent') !== false) {
                $statusCode = 409;
            }

            log_message('error', 'Customer Support Email Send Now Error: ' . $message);

            return $this->response
                ->setStatusCode($statusCode)
                ->setContentType('application/json')
                ->setJSON(array(
                    'success' => false,
                    'message' => $message !== '' ? $message : 'Unable to send email.'
                ));
        }
    }
}
