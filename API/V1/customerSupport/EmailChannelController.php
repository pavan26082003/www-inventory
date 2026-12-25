<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\EmailChannelService;

/**
 * Build 11 / 26 Email Support Channel controller.
 * Brand-scoped mailbox onboarding. PHP 7.4.33 compatible.
 */
class EmailChannelController extends CustomerSupportBaseController
{
    protected function service()
    {
        return new EmailChannelService();
    }

    protected function actorId()
    {
        if (isset($this->login_user) && isset($this->login_user->id)) {
            return (string) $this->login_user->id;
        }
        return null;
    }

    public function index()
    {
        if (!$this->canCustomerSupport('email.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();

        try {
            $data = $this->pagePayload();
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Email Page Error: ' . $e->getMessage());

            $data = array(
                'ready' => false,
                'mailboxes' => array(),
                'configuredMailbox' => null,
                'configurationError' => $e->getMessage(),
                'emailStats' => array(),
                'emailMessages' => array(),
                'emailProducts' => array(),
                'emailTeams' => array(),
                'testRecipients' => array(),
                'imapAvailable' => function_exists('imap_open'),
                'mailTransportAvailable' => class_exists('\\Config\\Services'),
                'mailConfigSource' => 'Brand-scoped cs_email_mailboxes',
                'credentialEncryptionReady' => false,
                'providerPresets' => array()
            );
        }

        $flashError = session()->getFlashdata('customer_support_error');
        if (empty($flashError) && !empty($data['configurationError'])) {
            $flashError = $data['configurationError'];
        }

        return $this->customerSupportUiResponse( array_merge($data, array(
            'page' => 'email-channel',
            'pageTitle' => 'Email Channel',
            'authorization' => $this->getCustomerSupportAuthorizationContext(),
            'customer_support_success' => session()->getFlashdata('customer_support_success'),
            'customer_support_error' => $flashError,
            'test_to_email' => session()->getFlashdata('cs_test_to_email'),
            'test_subject' => session()->getFlashdata('cs_test_subject'),
            'manage_mailbox_id' => session()->getFlashdata('cs_manage_mailbox_id'),
            'new_mail_check' => session()->getFlashdata('cs_new_mail_check')
        )));
    }

    /**
     * Brand-scoped mailbox, activity, and connection data for the email page.
     *
     * @return array
     */
    public function pagePayload()
    {
        $request = $this->request;

        return $this->service()->getPageData(array(
            'q' => $request->getGet('q'),
            'mailbox_id' => $request->getGet('mailbox_id'),
            'direction' => $request->getGet('direction'),
            'status' => $request->getGet('status'),
            'from' => $request->getGet('from'),
            'to' => $request->getGet('to'),
            'page' => $request->getGet('page'),
            'per_page' => $request->getGet('per_page')
        ));
    }


    /**
     * Read-only IMAP diagnostic: report UIDs waiting above last_uid.
     * Does not fetch/import mail or mutate mailbox cursor.
     */


    /**
     * Brand-scoped email activity message detail (JSON for drawer).
     *
     * @param int $id
     * @return \CodeIgniter\HTTP\ResponseInterface
     */

    /**
     * Send exactly one outbound activity message (Queued / Failed Retry).
     * Does not process the global outbound queue.
     *
     * @param int $id
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
}
