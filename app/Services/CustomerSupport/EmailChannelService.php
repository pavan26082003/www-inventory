<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\EmailChannelModel;
use App\Models\CustomerSupport\CustomerModel;
use App\Models\CustomerSupport\CustomerCompanyModel;
use App\Models\CustomerSupport\ProductModel;
use App\Models\CustomerSupport\TeamModel;
use App\Models\CustomerSupport\TicketModel;
use App\Models\CustomerSupport\ProcessingClaimModel;

/**
 * Build 11 Email Support Channel.
 *
 * Responsibilities:
 * - mailbox configuration
 * - IMAP polling (when PHP IMAP is available)
 * - inbound message idempotency + threading
 * - customer matching / optional provisional customer creation
 * - ticket creation / customer reply append
 * - inbound attachment storage
 * - outbound email queue and SMTP delivery through CodeIgniter Email
 *
 * PHP 7.4.33 compatible.
 */
class EmailChannelService
{
    /** @var EmailChannelModel */
    protected $model;

    /** @var CustomerModel */
    protected $customerModel;

    /** @var ProductModel */
    protected $productModel;

    /** @var TeamModel */
    protected $teamModel;

    /** @var TicketModel */
    protected $ticketModel;

    /** @var TicketService */
    protected $ticketService;

    /** @var AssignmentService */
    protected $assignmentService;

    /** @var TicketAttachmentService */
    protected $attachmentService;

    /** @var ProcessingClaimModel */
    protected $claimModel;

    /** @var object|null Existing application mail configuration */
    protected $contactEmail;

    /** @var string */
    protected $mailConfigSource = 'Config\Email';

    /** @var string */
    protected $contactEmailLoadError = '';

    public function __construct()
    {
        $this->model = new EmailChannelModel();
        $this->customerModel = new CustomerModel();
        $this->productModel = new ProductModel();
        $this->teamModel = new TeamModel();
        $this->ticketModel = new TicketModel();
        $this->ticketService = null;
        $this->assignmentService = null;
        $this->attachmentService = new TicketAttachmentService();
        $this->claimModel = new ProcessingClaimModel();
        /*
         * Customer Support uses exactly one company outbound identity:
         * app/Config/ContactEmail.php. No Settings > Email fallback.
         */
        $this->contactEmail = $this->loadCompanySupportMailConfig();
    }

    /**
     * Load the single company support SMTP identity used for acknowledgements,
     * agent replies, and test sends.
     *
     * @return object|null
     */
    protected function loadCompanySupportMailConfig()
    {
        $configFile = defined('APPPATH')
            ? rtrim((string) APPPATH, '/\\') . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'ContactEmail.php'
            : '';

        $this->mailConfigSource = 'Config\\ContactEmail';

        if ($configFile === '' || !is_file($configFile)) {
            $this->contactEmailLoadError =
                'Company support mail config is missing. Create app/Config/ContactEmail.php with the company SMTP identity.';
            return null;
        }

        try {
            require_once $configFile;
        } catch (\Throwable $e) {
            $this->contactEmailLoadError = 'Unable to load Config\\ContactEmail: ' . $e->getMessage();
            return null;
        }

        if (!class_exists('\\Config\\ContactEmail', false)) {
            $this->contactEmailLoadError = 'app/Config/ContactEmail.php does not declare Config\\ContactEmail.';
            return null;
        }

        try {
            $config = new \Config\ContactEmail();
        } catch (\Throwable $e) {
            $this->contactEmailLoadError = 'Config\\ContactEmail could not be constructed: ' . $e->getMessage();
            return null;
        }

        if (!$this->isUsableMailConfig($config)) {
            $user = isset($config->SMTPUser) ? trim((string) $config->SMTPUser) : 'the company Gmail account';
            $this->contactEmailLoadError =
                'Company support mail (' . $user . ') is configured, but the SMTP App Password is missing. '
                . 'Create writable/contact_email_smtp.pass with one line containing a Google App Password for that account, '
                . 'or set public $SMTPPass in app/Config/ContactEmail.php, then refresh this page.';
            return null;
        }

        $this->contactEmailLoadError = '';
        $this->mailConfigSource = 'Config\\ContactEmail (company support mail)';
        return $config;
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    public function getMailboxes()
    {
        if (!$this->isReady()) {
            return array();
        }

        $rows = $this->model->getMailboxes();

        $enriched = array();
        foreach ($rows as $row) {
            $enriched[] = $this->enrichMailboxForUi($row);
        }
        return $enriched;
    }

    /**
     * System-wide eligible inbound mailboxes for CLI/background workers.
     * Not limited to the current BrandContext brand.
     *
     * @return array
     */
    public function getEligibleInboundMailboxesForWorker()
    {
        if (!$this->isReady()) {
            return array();
        }

        $rows = $this->model->getEligibleInboundMailboxes();
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->enrichMailboxForUi($row);
        }
        return $out;
    }

    public function getPageData(array $activityFilters = array())
    {
        $brandId = (int) BrandContext::current()->getBrandId();
        $configurationError = '';
        $emailProducts = array();
        $emailTeams = array();
        $testRecipients = array();
        $mailboxes = array();

        try {
            $mailboxes = $this->getMailboxes();
        } catch (\Throwable $e) {
            $configurationError = $e->getMessage();
            log_message('error', 'Customer Support Email Configuration Error: ' . $e->getMessage());
        }

        $defaultMailbox = null;
        foreach ($mailboxes as $row) {
            if (!empty($row['is_default']) && (!isset($row['status']) || $row['status'] === 'Active')) {
                $defaultMailbox = $row;
                break;
            }
        }
        if ($defaultMailbox === null && !empty($mailboxes)) {
            $defaultMailbox = $mailboxes[0];
        }

        if ($brandId > 0) {
            try {
                $emailProducts = $this->productModel->getActiveProducts($brandId);
            } catch (\Throwable $e) {
                log_message('error', 'Customer Support Email Products Error: ' . $e->getMessage());
            }

            try {
                $emailTeams = $this->teamModel->getTeams($brandId);
            } catch (\Throwable $e) {
                log_message('error', 'Customer Support Email Teams Error: ' . $e->getMessage());
            }
        }

        try {
            $testRecipients = $this->getTestRecipientOptions();
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Email Test Recipients Error: ' . $e->getMessage());
        }

        $credentialService = new MailboxCredentialService();
        $emailWorker = array('status' => 'Unknown', 'detail' => 'Email worker status was not loaded.');
        try {
            $health = new WorkerHealthService();
            foreach ($health->statuses() as $worker) {
                if (isset($worker['key']) && $worker['key'] === 'email') {
                    $emailWorker = $worker;
                    break;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Email Worker Status Error: ' . $e->getMessage());
        }

        $activity = $this->activityPage($activityFilters);

        return array(
            'ready' => $this->isReady(),
            'mailboxes' => $mailboxes,
            'configuredMailbox' => $defaultMailbox,
            'configurationError' => $configurationError,
            'emailStats' => $this->model->getStats(),
            'emailActivity' => $activity,
            'emailMessages' => $activity['rows'],
            'emailProducts' => is_array($emailProducts) ? $emailProducts : array(),
            'emailTeams' => is_array($emailTeams) ? $emailTeams : array(),
            'testRecipients' => is_array($testRecipients) ? $testRecipients : array(),
            'imapAvailable' => function_exists('imap_open'),
            'mailTransportAvailable' => class_exists('\\Config\\Services'),
            'mailConfigSource' => 'Brand-scoped cs_email_mailboxes',
            'credentialEncryptionReady' => $credentialService->isAvailable(),
            'emailWorker' => $emailWorker,
            'providerPresets' => array(
                'gmail' => $this->model->providerPreset('gmail'),
                'microsoft365' => $this->model->providerPreset('microsoft365'),
                'custom' => $this->model->providerPreset('custom')
            )
        );
    }

    /**
     * @param array $filters
     * @return array
     */
    protected function activityPage(array $filters)
    {
        $perPage = isset($filters['per_page']) ? (int) $filters['per_page'] : 25;
        if (!in_array($perPage, array(10, 25, 50, 100), true)) {
            $perPage = 25;
        }
        $page = isset($filters['page']) ? (int) $filters['page'] : 1;
        if ($page < 1) {
            $page = 1;
        }
        $clean = array(
            'q' => isset($filters['q']) ? trim((string) $filters['q']) : '',
            'mailbox_id' => isset($filters['mailbox_id']) ? (int) $filters['mailbox_id'] : 0,
            'direction' => isset($filters['direction']) ? (string) $filters['direction'] : '',
            'status' => isset($filters['status']) ? (string) $filters['status'] : '',
            'from' => isset($filters['from']) ? (string) $filters['from'] : '',
            'to' => isset($filters['to']) ? (string) $filters['to'] : ''
        );
        $total = $this->model->countMessages($clean);
        $pages = $perPage > 0 ? (int) ceil($total / $perPage) : 1;
        if ($pages < 1) {
            $pages = 1;
        }
        if ($page > $pages) {
            $page = $pages;
        }

        return array(
            'rows' => $this->model->listMessages($clean, $perPage, ($page - 1) * $perPage),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
            'filters' => $clean
        );
    }

    /**
     * Brand-scoped email activity detail for the UI drawer.
     * Never includes mailbox credentials or secrets.
     *
     * @param int $messageId
     * @return array|null
     */
    public function getMessageDetailForUi($messageId)
    {
        $row = $this->model->getMessageById((int) $messageId);
        if (!$row) {
            return null;
        }

        $bodyHtml = isset($row['body_html']) ? trim((string) $row['body_html']) : '';
        $bodyText = isset($row['body_text']) ? (string) $row['body_text'] : '';
        $legacyHtmlInText = $bodyHtml === '' && $this->looksLikeHtmlEmail($bodyText);

        if ($bodyHtml === '' && $legacyHtmlInText) {
            $bodyHtml = $bodyText;
            $bodyText = $this->htmlToReadablePlainText($bodyText);
        }

        $hasHtml = $bodyHtml !== '';
        $ticketNumber = !empty($row['ticket_number']) ? trim((string) $row['ticket_number']) : '';
        $status = isset($row['status']) ? (string) $row['status'] : '';
        $deliveryError = '';
        if (strcasecmp($status, 'Failed') === 0) {
            $deliveryError = $this->sanitizeDeliveryError(
                isset($row['error_message']) ? $row['error_message'] : ''
            );
        }

        $ticketUrl = '';
        if ($ticketNumber !== '' && function_exists('site_url')) {
            $ticketUrl = site_url('customer-support/tickets/' . rawurlencode($ticketNumber));
        }

        $direction = isset($row['direction']) ? (string) $row['direction'] : '';
        $canSend = (
            strcasecmp($direction, 'Outbound') === 0
            && in_array($status, array('Queued', 'Failed', 'Retry'), true)
        );
        $sendActionLabel = '';
        if ($canSend) {
            $sendActionLabel = (strcasecmp($status, 'Failed') === 0) ? 'Retry' : 'Send Now';
        }

        return array(
            'id' => (int) $row['id'],
            'direction' => $direction,
            'status' => $status,
            'from_email' => isset($row['from_email']) ? (string) $row['from_email'] : '',
            'from_name' => isset($row['from_name']) ? (string) $row['from_name'] : '',
            'to_email' => isset($row['to_email']) ? (string) $row['to_email'] : '',
            'cc_email' => isset($row['cc_email']) ? trim((string) $row['cc_email']) : '',
            'subject' => isset($row['subject']) ? (string) $row['subject'] : '',
            'ticket_number' => $ticketNumber,
            'ticket_url' => $ticketUrl,
            'mailbox_email' => isset($row['mailbox_email']) ? (string) $row['mailbox_email'] : '',
            'mailbox_display_name' => isset($row['mailbox_display_name']) ? (string) $row['mailbox_display_name'] : '',
            'received_at' => !empty($row['received_at']) ? (string) $row['received_at'] : '',
            'sent_at' => !empty($row['sent_at']) ? (string) $row['sent_at'] : '',
            'created_at' => !empty($row['created_at']) ? (string) $row['created_at'] : '',
            'has_html' => $hasHtml,
            'body_html' => $hasHtml ? $bodyHtml : '',
            'body_text' => $bodyText,
            'delivery_error' => $deliveryError,
            'can_send' => $canSend,
            'send_action_label' => $sendActionLabel
        );
    }

    /**
     * Send exactly one outbound activity message by id.
     * Does not process the global outbound queue.
     *
     * @param int $messageId
     * @return array
     */
    public function sendOutboundMessageById($messageId)
    {
        $messageId = (int) $messageId;
        if ($messageId <= 0) {
            throw new \RuntimeException('Email message not found.');
        }

        $existing = $this->model->getOutboundMessageForSend($messageId);
        if (!$existing) {
            throw new \RuntimeException('Email message not found.');
        }

        $direction = isset($existing['direction']) ? (string) $existing['direction'] : '';
        $status = isset($existing['status']) ? (string) $existing['status'] : '';

        if (strcasecmp($direction, 'Outbound') !== 0) {
            throw new \RuntimeException('Only outbound emails can be sent.');
        }

        if (strcasecmp($status, 'Sent') === 0) {
            throw new \RuntimeException('Email has already been sent.');
        }

        if (strcasecmp($status, 'Sending') === 0) {
            throw new \RuntimeException('Email is already being sent.');
        }

        if (strcasecmp($status, 'Processed') === 0) {
            throw new \RuntimeException('This email cannot be sent.');
        }

        if (!in_array($status, array('Queued', 'Failed', 'Retry'), true)) {
            throw new \RuntimeException('This email cannot be sent.');
        }

        if (!$this->model->claimOutboundMessageForSend($messageId)) {
            $again = $this->model->getOutboundMessageForSend($messageId);
            $againStatus = $again && isset($again['status']) ? (string) $again['status'] : '';
            if (strcasecmp($againStatus, 'Sent') === 0) {
                throw new \RuntimeException('Email has already been sent.');
            }
            if (strcasecmp($againStatus, 'Sending') === 0) {
                throw new \RuntimeException('Email is already being sent.');
            }
            throw new \RuntimeException('This email is no longer eligible to send.');
        }

        $row = $this->model->getOutboundMessageForSend($messageId);
        if (!$row) {
            throw new \RuntimeException('Email message not found.');
        }

        try {
            if (empty($row['mailbox_id'])) {
                throw new \RuntimeException('Outbound mailbox is missing for this email.');
            }

            $mailboxStatus = isset($row['mailbox_status']) ? (string) $row['mailbox_status'] : '';
            if ($mailboxStatus !== '' && $mailboxStatus !== 'Active') {
                throw new \RuntimeException('The support mailbox for this email is inactive.');
            }

            if (isset($row['mailbox_outbound_enabled']) && empty($row['mailbox_outbound_enabled'])) {
                throw new \RuntimeException('Outbound email is disabled for the support mailbox.');
            }

            $this->sendOutboundRow($row);
            $this->model->markOutbound($messageId, 'Sent');

            $detail = $this->getMessageDetailForUi($messageId);
            return array(
                'success' => true,
                'message' => 'Email sent successfully.',
                'email' => $detail
            );
        } catch (\Throwable $e) {
            $safeError = $this->sanitizeDeliveryError($e->getMessage());
            if ($safeError === '') {
                $safeError = 'SMTP send failed.';
            }

            try {
                $this->model->markOutbound($messageId, 'Failed', $safeError);
            } catch (\Throwable $markError) {
                log_message(
                    'error',
                    'Customer Support single-message mark Failed error [' . $messageId . ']: ' . $markError->getMessage()
                );
            }

            log_message(
                'error',
                'Customer Support single-message send error [' . $messageId . ']: ' . $e->getMessage()
            );

            throw new \RuntimeException($safeError);
        }
    }

    /**
     * Sanitize outbound delivery errors for agent UI.
     * Strips credentials, tokens, and stack traces.
     *
     * @param string $message
     * @return string
     */
    protected function sanitizeDeliveryError($message)
    {
        $message = trim((string) $message);
        if ($message === '') {
            return '';
        }

        $message = preg_replace('/\R.*/s', '', $message);
        $message = preg_replace(
            '/(?i)(password|passwd|pwd|secret|token|api[_-]?key|authorization|credential|smtp_pass|imap_pass)\s*[:=]\s*\S+/',
            '$1=[redacted]',
            $message
        );
        $message = preg_replace('/(?i)\b(bearer|basic)\s+[A-Za-z0-9\+\/=._-]{8,}/', '$1 [redacted]', $message);
        $message = preg_replace('/(?i)(app\s*password|oauth)\s*[:=]?\s*\S+/', '$1 [redacted]', $message);
        $message = preg_replace('/\s+/', ' ', $message);
        $message = trim((string) $message);

        if (function_exists('mb_substr')) {
            if (mb_strlen($message, 'UTF-8') > 400) {
                $message = rtrim(mb_substr($message, 0, 397, 'UTF-8')) . '...';
            }
        } elseif (strlen($message) > 400) {
            $message = rtrim(substr($message, 0, 397)) . '...';
        }

        return $message;
    }

    /**
     * Optional helper list for the test-email UI.
     * Registered companies/customers with emails remain selectable,
     * but testers can also type any address manually.
     *
     * @return array
     */
    public function getTestRecipientOptions()
    {
        $options = array();
        $seen = array();

        try {
            $companyModel = new CustomerCompanyModel();
            $companies = $companyModel->getTenantCompanies(100, 0);
            if (is_array($companies)) {
                foreach ($companies as $company) {
                    $email = isset($company['email'])
                        ? strtolower(trim((string) $company['email']))
                        : '';
                    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        continue;
                    }
                    if (isset($seen[$email])) {
                        continue;
                    }
                    $seen[$email] = true;
                    $options[] = array(
                        'type' => 'company',
                        'label' => (isset($company['name']) ? (string) $company['name'] : 'Company')
                            . ' · ' . $email,
                        'email' => $email
                    );
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Email Company Recipients Error: ' . $e->getMessage());
        }

        try {
            $customers = $this->customerModel->getTenantCustomers(100, 0);
            if (is_array($customers)) {
                foreach ($customers as $customer) {
                    $email = isset($customer['email'])
                        ? strtolower(trim((string) $customer['email']))
                        : '';
                    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        continue;
                    }
                    if (isset($seen[$email])) {
                        continue;
                    }
                    $seen[$email] = true;
                    $options[] = array(
                        'type' => 'customer',
                        'label' => (isset($customer['name']) ? (string) $customer['name'] : 'Customer')
                            . ' · ' . $email,
                        'email' => $email
                    );
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Email Customer Recipients Error: ' . $e->getMessage());
        }

        return $options;
    }

    /**
     * Keep the existing save entry-point for route/controller compatibility,
     * but only persist operational routing + acknowledgement settings.
     */
    public function saveMailbox(array $data, $actorId = null, $mailboxId = null)
    {
        $mailboxId = (int) $mailboxId;
        if ($mailboxId <= 0) {
            $primary = $this->model->getPrimaryOutboundMailbox();
            if (!$primary) {
                throw new \RuntimeException('No default mailbox configured.');
            }
            $mailboxId = (int) $primary['id'];
        }

        $mailbox = $this->model->getMailbox($mailboxId);
        if (!$mailbox) {
            throw new \RuntimeException('Mailbox was not found.');
        }

        return $this->model->saveOperationalSettings($mailboxId, $data, $actorId);
    }

    /**
     * Connect or update a brand-scoped support mailbox with optional credentials.
     *
     * @param array $data
     * @param string|null $actorId
     * @param int|null $mailboxId
     * @return array
     */
    public function connectSupportMailbox(array $data, $actorId = null, $mailboxId = null)
    {
        $this->assertSafeMailHost(isset($data['smtp_host']) ? $data['smtp_host'] : '');
        $this->assertSafeMailHost(isset($data['imap_host']) ? $data['imap_host'] : '');

        $credentialService = new MailboxCredentialService();
        if (!$credentialService->isAvailable()) {
            throw new \RuntimeException(
                'Secure mailbox credential encryption is unavailable (OpenSSL AES-256-GCM required).'
            );
        }

        $mailbox = $this->model->connectMailbox($data, $actorId, $mailboxId);
        $mailboxId = (int) $mailbox['id'];

        $password = isset($data['mail_password']) ? (string) $data['mail_password'] : '';
        $smtpPassword = isset($data['smtp_password']) ? (string) $data['smtp_password'] : $password;
        $imapPassword = isset($data['imap_password']) ? (string) $data['imap_password'] : $password;
        $sameCredential = !isset($data['same_credential']) || !empty($data['same_credential']);
        $replaceCredential = !empty($data['replace_credential']) || $password !== '' || $smtpPassword !== '' || $imapPassword !== '';

        if ($replaceCredential) {
            if ($sameCredential) {
                $smtpPassword = $password !== '' ? $password : $smtpPassword;
                $imapPassword = $smtpPassword;
            }

            if (trim($smtpPassword) === '' && trim($imapPassword) === '') {
                if (!$this->model->hasStoredCredential($mailboxId) && !$this->canUseLegacyContactEmailPassword($mailbox)) {
                    throw new \InvalidArgumentException('App Password / Mail Password is required.');
                }
            } else {
                if ($sameCredential || trim($imapPassword) === '') {
                    $imapPassword = $smtpPassword;
                }
                if (stripos((string) $mailbox['smtp_host'], 'gmail') !== false) {
                    $smtpPassword = (string) preg_replace('/\s+/', '', $smtpPassword);
                    $imapPassword = (string) preg_replace('/\s+/', '', $imapPassword);
                }

                $this->model->saveCredentialSecrets($mailboxId, array(
                    'auth_type' => 'app_password',
                    'same_credential' => $sameCredential ? 1 : 0,
                    'smtp_secret_encrypted' => $credentialService->encrypt($smtpPassword),
                    'imap_secret_encrypted' => $credentialService->encrypt($imapPassword)
                ), $actorId);
            }
        } elseif (!$this->model->hasStoredCredential($mailboxId) && !$this->canUseLegacyContactEmailPassword($mailbox)) {
            throw new \InvalidArgumentException('App Password / Mail Password is required.');
        }

        return $this->enrichMailboxForUi($this->model->getMailbox($mailboxId));
    }

    public function deactivateSupportMailbox($mailboxId, $actorId = null)
    {
        return $this->enrichMailboxForUi($this->model->deactivateMailbox((int) $mailboxId, $actorId));
    }

    public function activateSupportMailbox($mailboxId, $actorId = null)
    {
        return $this->enrichMailboxForUi($this->model->activateMailbox((int) $mailboxId, $actorId));
    }

    public function setDefaultSupportMailbox($mailboxId, $actorId = null)
    {
        return $this->enrichMailboxForUi($this->model->setDefaultMailbox((int) $mailboxId, $actorId));
    }

    /**
     * Mark current highest IMAP UID as the inbox baseline without importing mail.
     *
     * @param int $mailboxId
     * @param string|null $actorId
     * @return array
     */
    public function initializeInboxBaseline($mailboxId, $actorId = null)
    {
        $mailbox = $this->requireBrandMailbox($mailboxId);
        if (empty($mailbox['inbound_enabled'])) {
            throw new \RuntimeException('Enable inbound email before initializing the inbox baseline.');
        }
        if (!function_exists('imap_open')) {
            throw new \RuntimeException('PHP IMAP extension is not installed on this server.');
        }

        $password = $this->resolveMailboxPassword($mailbox, 'imap');
        if ($password === '') {
            throw new \RuntimeException('IMAP authentication failed. Configure a mailbox credential first.');
        }

        $stream = @imap_open(
            $this->buildImapMailboxString($mailbox),
            isset($mailbox['imap_username']) ? (string) $mailbox['imap_username'] : '',
            $password
        );
        if (!$stream) {
            throw new \RuntimeException($this->sanitizeMailError('IMAP authentication failed: ' . $this->lastImapError()));
        }

        try {
            $check = @imap_check($stream);
            $highestUid = 0;
            if ($check && !empty($check->Nmsgs)) {
                $highestUid = (int) @imap_uid($stream, (int) $check->Nmsgs);
            }
            if ($highestUid <= 0) {
                $uids = @imap_search($stream, 'ALL', SE_UID);
                if (is_array($uids) && !empty($uids)) {
                    $highestUid = (int) max($uids);
                }
            }
        } finally {
            @imap_close($stream);
        }

        $updated = $this->model->markBaselineInitialized((int) $mailbox['id'], $highestUid, $actorId);
        return array(
            'success' => true,
            'mailbox' => $this->enrichMailboxForUi($updated),
            'highest_uid' => $highestUid,
            'message' => 'Current highest UID: ' . $highestUid
                . '. Mailbox baseline initialized. Existing messages will not be imported.'
        );
    }

    /**
     * Read-only IMAP diagnostic: count UIDs above last_uid without importing.
     * Does not mutate mailbox state, tickets, customers, or outbound queues.
     *
     * @param int $mailboxId
     * @param string|null $actorId
     * @return array
     */
    public function checkForNewMail($mailboxId, $actorId = null)
    {
        $mailbox = $this->requireBrandMailbox($mailboxId);

        if (isset($mailbox['status']) && $mailbox['status'] !== 'Active') {
            throw new \RuntimeException('Mailbox not active');
        }
        if (empty($mailbox['inbound_enabled'])) {
            throw new \RuntimeException('Inbound email is disabled');
        }
        if (empty($mailbox['baseline_initialized'])) {
            throw new \RuntimeException('Inbox baseline is not initialized');
        }
        if (!function_exists('imap_open')) {
            throw new \RuntimeException('PHP IMAP extension is not installed on this server.');
        }

        $baselineUid = isset($mailbox['last_uid']) ? (int) $mailbox['last_uid'] : 0;
        $password = $this->resolveMailboxPassword($mailbox, 'imap');
        if ($password === '') {
            throw new \RuntimeException('IMAP authentication failed');
        }

        $stream = @imap_open(
            $this->buildImapMailboxString($mailbox),
            isset($mailbox['imap_username']) ? (string) $mailbox['imap_username'] : '',
            $password
        );
        if (!$stream) {
            throw new \RuntimeException($this->sanitizeMailError('IMAP authentication failed: ' . $this->lastImapError()));
        }

        $highestUid = $baselineUid;
        $newCount = 0;

        try {
            $uidInfo = $this->getPendingImapUids($stream, $baselineUid);
            $newCount = (int) $uidInfo['pending_count'];
            $highestUid = (int) $uidInfo['highest_uid'];

            $check = @imap_check($stream);
            if ($check && !empty($check->Nmsgs)) {
                $checkHighest = (int) @imap_uid($stream, (int) $check->Nmsgs);
                if ($checkHighest > $highestUid) {
                    $highestUid = $checkHighest;
                }
            }

            if ($highestUid < $baselineUid) {
                $highestUid = $baselineUid;
            }
        } finally {
            @imap_close($stream);
        }

        $result = array(
            'success' => true,
            'mailbox_id' => (int) $mailbox['id'],
            'baseline_uid' => $baselineUid,
            'highest_uid' => (int) $highestUid,
            'new_message_count' => $newCount,
            'imported' => false,
            'has_new_mail' => $newCount > 0,
            'title' => $newCount > 0 ? 'New mail detected' : 'No new mail detected',
            'message' => ($newCount > 0 ? 'New mail detected' : 'No new mail detected')
                . '. Baseline UID: ' . $baselineUid
                . '. Current highest UID: ' . (int) $highestUid
                . '. New messages waiting: ' . $newCount
                . '. No messages were imported.'
        );

        try {
            $this->model->recordMailboxEvent(
                (int) $mailbox['id'],
                'new_mail_check',
                'baseline_uid=' . $baselineUid
                . '; highest_uid=' . (int) $highestUid
                . '; new_message_count=' . $newCount,
                $actorId
            );
        } catch (\Throwable $ignore) {
            // Optional audit must never fail the diagnostic.
        }

        return $result;
    }

    public function testMailbox($mailboxId)
    {
        $mailbox = $this->requireBrandMailbox($mailboxId);

        $result = array(
            'imap' => array('success' => false, 'message' => 'Inbound is disabled.'),
            'smtp' => array('success' => false, 'message' => 'Outbound is disabled.')
        );

        if (!empty($mailbox['inbound_enabled'])) {
            if (!function_exists('imap_open')) {
                $result['imap']['message'] = 'PHP IMAP extension is not installed on this server.';
            } else {
                try {
                    $password = $this->resolveMailboxPassword($mailbox, 'imap');
                    if ($password === '') {
                        $result['imap']['message'] = 'IMAP authentication failed';
                    } else {
                        $stream = @imap_open(
                            $this->buildImapMailboxString($mailbox),
                            isset($mailbox['imap_username']) ? (string) $mailbox['imap_username'] : '',
                            $password
                        );
                        if ($stream) {
                            $folder = isset($mailbox['imap_folder']) ? (string) $mailbox['imap_folder'] : 'INBOX';
                            $result['imap'] = array('success' => true, 'message' => 'IMAP Connected (' . $folder . ').');
                            @imap_close($stream);
                        } else {
                            $result['imap']['message'] = $this->sanitizeMailError('IMAP authentication failed: ' . $this->lastImapError());
                        }
                    }
                } catch (\Throwable $e) {
                    $result['imap']['message'] = $this->sanitizeMailError($e->getMessage());
                }
            }
        }

        if (!empty($mailbox['outbound_enabled'])) {
            try {
                $this->createMailer($mailbox);
                $result['smtp'] = array(
                    'success' => true,
                    'message' => 'SMTP Configured. A live send is not performed by the connection test.'
                );
            } catch (\Throwable $e) {
                $result['smtp']['message'] = $this->sanitizeMailError($e->getMessage());
            }
        }

        if (!empty($result['imap']['success']) || !empty($result['smtp']['success'])) {
            $this->model->markConnectionVerified((int) $mailbox['id']);
            $this->model->recordMailboxEvent(
                (int) $mailbox['id'],
                'connection_tested',
                'Connection test run. IMAP: ' . $result['imap']['message'] . ' SMTP: ' . $result['smtp']['message']
            );
        }

        return $result;
    }

    /**
     * Poll one mailbox through IMAP and process new UIDs.
     */
    public function pollMailbox($mailboxId, $limit = 25)
    {
        $mailbox = $this->requireBrandMailbox($mailboxId);

        if (empty($mailbox['inbound_enabled'])) {
            throw new \RuntimeException('Inbound email is disabled for this mailbox.');
        }

        if (isset($mailbox['status']) && $mailbox['status'] !== 'Active') {
            throw new \RuntimeException('Deactivated mailbox cannot be polled.');
        }

        if (empty($mailbox['baseline_initialized'])) {
            throw new \RuntimeException('Inbound baseline not initialized. Initialize Inbox Baseline before Fetch Now.');
        }

        if (!function_exists('imap_open')) {
            throw new \RuntimeException('PHP IMAP extension is not installed on this server.');
        }

        $password = $this->resolveMailboxPassword($mailbox, 'imap');
        if ($password === '') {
            throw new \RuntimeException('IMAP authentication failed.');
        }

        $stream = @imap_open(
            $this->buildImapMailboxString($mailbox),
            isset($mailbox['imap_username']) ? (string) $mailbox['imap_username'] : '',
            $password
        );

        if (!$stream) {
            throw new \RuntimeException($this->sanitizeMailError('Unable to open IMAP mailbox: ' . $this->lastImapError()));
        }

        $processed = 0;
        $duplicates = 0;
        $failed = 0;
        $lastUid = isset($mailbox['last_uid']) ? (int) $mailbox['last_uid'] : 0;
        $checkpointUid = $lastUid;
        $advanceStopped = false;
        $pendingFound = 0;

        try {
            /*
             * Shared with checkForNewMail(): ALL + SE_UID, then UID > last_uid.
             * This PHP IMAP build rejects "UID n:*" / "n:*".
             */
            $uidInfo = $this->getPendingImapUids($stream, $lastUid);
            $uids = isset($uidInfo['pending_uids']) && is_array($uidInfo['pending_uids'])
                ? $uidInfo['pending_uids']
                : array();
            $pendingFound = (int) $uidInfo['pending_count'];
            $uids = array_slice($uids, 0, max(1, min(100, (int) $limit)));

            foreach ($uids as $uid) {
                $uid = (int) $uid;
                if ($uid <= $lastUid) {
                    continue;
                }

                $workerToken = bin2hex(random_bytes(16));
                $uidClaimKey = ProcessingClaimModel::inboundUidKey((int) $mailbox['id'], $uid);
                $brandId = (int) (isset($mailbox['support_brand_id']) ? $mailbox['support_brand_id'] : BrandContext::current()->getBrandId());
                $uidClaim = null;

                try {
                    /*
                     * Claim the IMAP UID BEFORE fetch/parse/ticket creation so
                     * two workers cannot both create a ticket from the same UID.
                     */
                    if ($this->claimModel->isReady()) {
                        $uidClaim = $this->claimModel->tryClaim(
                            $brandId,
                            ProcessingClaimModel::TYPE_INBOUND_UID,
                            $uidClaimKey,
                            $workerToken,
                            ProcessingClaimModel::DEFAULT_LEASE_SECONDS
                        );
                        if ($uidClaim === null) {
                            $existingClaim = $this->claimModel->findByResource(
                                ProcessingClaimModel::TYPE_INBOUND_UID,
                                $uidClaimKey
                            );
                            if ($existingClaim
                                && isset($existingClaim['status'])
                                && $existingClaim['status'] === ProcessingClaimModel::STATUS_COMPLETED
                            ) {
                                $duplicates++;
                                if (!$advanceStopped) {
                                    $checkpointUid = $uid;
                                }
                                continue;
                            }

                            /* Another worker holds an active lease — do not advance past it. */
                            $advanceStopped = true;
                            continue;
                        }
                    }

                    $payload = $this->readImapMessage($stream, $uid, $mailbox);
                    $payload['imap_uid'] = $uid;
                    $payload['worker_token'] = $workerToken;
                    $result = $this->processInbound($mailbox, $payload);

                    if (!empty($result['duplicate'])) {
                        $duplicates++;
                    } else {
                        $processed++;
                    }

                    if ($uidClaim !== null) {
                        $ticketId = null;
                        if (!empty($result['ticket_number'])) {
                            $ticketRow = $this->ticketModel->getTenantTicketByNumber(
                                (string) $result['ticket_number'],
                                null
                            );
                            $ticketId = $ticketRow && !empty($ticketRow['internal_id'])
                                ? (int) $ticketRow['internal_id']
                                : null;
                        }
                        $this->claimModel->completeClaim(
                            ProcessingClaimModel::TYPE_INBOUND_UID,
                            $uidClaimKey,
                            $workerToken,
                            $ticketId
                        );
                    }

                    if (!$advanceStopped) {
                        $checkpointUid = $uid;
                    }
                } catch (\Throwable $e) {
                    $failed++;
                    $advanceStopped = true;
                    if ($uidClaim !== null) {
                        $this->claimModel->failClaim(
                            ProcessingClaimModel::TYPE_INBOUND_UID,
                            $uidClaimKey,
                            $workerToken,
                            $e->getMessage()
                        );
                    }
                    log_message('error', 'Customer Support Email Inbound Error [UID ' . $uid . ']: ' . $e->getMessage());
                }
            }

            if ($checkpointUid > $lastUid) {
                $this->model->updateLastUid((int) $mailbox['id'], $checkpointUid);
            }
        } finally {
            @imap_close($stream);
        }

        return array(
            'success' => true,
            'processed' => $processed,
            'duplicates' => $duplicates,
            'failed' => $failed,
            'pending_found' => $pendingFound,
            'last_uid' => $checkpointUid
        );
    }

    /**
     * Shared IMAP UID discovery used by Check for New Mail and pollMailbox.
     *
     * Uses imap_search(..., 'ALL', SE_UID) then filters UID > last_uid.
     * Never uses unsupported "UID n:*" / "n:*" criteria on this PHP build.
     *
     * @param resource $stream
     * @param int $lastUid
     * @return array{pending_uids:array,highest_uid:int,pending_count:int}
     */
    protected function getPendingImapUids($stream, $lastUid)
    {
        $lastUid = max(0, (int) $lastUid);
        $found = @imap_search($stream, 'ALL', SE_UID);
        if (!is_array($found)) {
            $found = array();
        }

        $pending = array();
        $highest = $lastUid;

        foreach ($found as $value) {
            $uid = (int) $value;
            if ($uid > $highest) {
                $highest = $uid;
            }
            if ($uid > $lastUid) {
                $pending[$uid] = $uid;
            }
        }

        $pendingList = array_values($pending);
        sort($pendingList, SORT_NUMERIC);

        return array(
            'pending_uids' => $pendingList,
            'highest_uid' => $highest,
            'pending_count' => count($pendingList)
        );
    }

    /**
     * Process one normalized inbound email.
     * Exposed separately so the same path can later be used by provider webhooks.
     */
    public function processInbound(array $mailbox, array $payload)
    {
        $imapUid = isset($payload['imap_uid']) ? (int) $payload['imap_uid'] : 0;
        $providerMessageId = trim((string) (isset($payload['message_id']) ? $payload['message_id'] : ''));
        if ($providerMessageId === '') {
            if ($imapUid > 0) {
                $providerMessageId = '<imap-' . (int) $mailbox['id'] . '-uid-' . $imapUid . '@efactor.local>';
            } else {
                $providerMessageId = '<imap-' . (int) $mailbox['id'] . '-' . md5(json_encode($payload)) . '@efactor.local>';
            }
        }

        if ($this->model->messageExists((int) $mailbox['id'], $providerMessageId)) {
            return array('success' => true, 'duplicate' => true);
        }

        $claimPayload = array(
            'mailbox_id' => (int) $mailbox['id'],
            'provider_message_id' => $providerMessageId,
            'in_reply_to' => isset($payload['in_reply_to']) ? $payload['in_reply_to'] : '',
            'references_text' => isset($payload['references']) ? $payload['references'] : '',
            'from_email' => isset($payload['from_email']) ? $payload['from_email'] : '',
            'from_name' => isset($payload['from_name']) ? $payload['from_name'] : '',
            'to_email' => isset($payload['to_email']) ? $payload['to_email'] : '',
            'cc_email' => isset($payload['cc_email']) ? $payload['cc_email'] : '',
            'subject' => isset($payload['subject']) ? $payload['subject'] : '',
            'body_text' => isset($payload['body_text']) ? $payload['body_text'] : '',
            'received_at' => isset($payload['received_at']) ? $payload['received_at'] : date('Y-m-d H:i:s')
        );
        if ($imapUid > 0) {
            $claimPayload['imap_uid'] = $imapUid;
        }
        if (!empty($payload['worker_token'])) {
            $claimPayload['worker_token'] = (string) $payload['worker_token'];
        }

        $claim = $this->model->claimInboundMessage($claimPayload);
        if (!empty($claim['duplicate'])) {
            return array('success' => true, 'duplicate' => true);
        }

        try {
            return $this->finishInboundClaim($mailbox, $payload, $providerMessageId, (int) $claim['id']);
        } catch (\Throwable $e) {
            $this->model->releaseInboundClaim((int) $claim['id']);
            throw $e;
        }
    }

    /**
     * Finish a claimed inbound message. The claim is the unique provider row.
     *
     * @return array
     */
    protected function finishInboundClaim(array $mailbox, array $payload, $providerMessageId, $claimId)
    {
        $fromEmail = strtolower(trim((string) (isset($payload['from_email']) ? $payload['from_email'] : '')));
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Inbound email sender address is invalid.');
        }

        if (!empty($mailbox['email_address']) && strcasecmp($fromEmail, (string) $mailbox['email_address']) === 0) {
            throw new \RuntimeException('Inbound loop protection rejected a message sent by the support mailbox itself.');
        }

        $subject = trim((string) (isset($payload['subject']) ? $payload['subject'] : ''));
        $body = trim((string) (isset($payload['body_text']) ? $payload['body_text'] : ''));
        if ($body === '') {
            $body = '[Email contained no plain-text body.]';
        }

        $ticketNumber = $this->extractTicketNumber($subject);
        if ($ticketNumber === null) {
            $ticketNumber = $this->model->findTicketNumberByHeaderReferences(
                (int) $mailbox['id'],
                isset($payload['in_reply_to']) ? $payload['in_reply_to'] : '',
                isset($payload['references']) ? $payload['references'] : ''
            );
        }

        $matches = $this->customerModel->findActiveCustomersByEmail($fromEmail);
        if (count($matches) > 1) {
            $this->model->finalizeInboundClaim($claimId, array(
                'status' => 'Rejected',
                'error_message' => 'Ambiguous sender.',
                'body_text' => $body,
                'from_email' => $fromEmail,
                'subject' => $subject
            ));

            return array(
                'success' => false,
                'rejected' => true,
                'message' => 'Ambiguous sender needs review.'
            );
        }

        if (count($matches) === 1) {
            $customer = $matches[0];
        } elseif (isset($mailbox['unknown_sender_policy']) && $mailbox['unknown_sender_policy'] === 'Reject') {
            $this->model->finalizeInboundClaim($claimId, array(
                'status' => 'Rejected',
                'error_message' => 'Unknown sender.',
                'body_text' => $body,
                'from_email' => $fromEmail,
                'subject' => $subject
            ));

            return array('success' => false, 'rejected' => true, 'message' => 'Unknown sender rejected.');
        } else {
            $customer = $this->createEmailCustomer(
                $fromEmail,
                isset($payload['from_name']) ? $payload['from_name'] : ''
            );
        }

        $ticketRow = null;
        if ($ticketNumber !== null) {
            $ticketRow = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
        }

        if ($this->ticketService === null) {
            $this->ticketService = new TicketService();
        }

        $ticketMessageId = null;
        $createdNewTicket = false;

        if ($ticketRow) {
            if ((int) $ticketRow['customer_id'] !== (int) $customer['id']) {
                throw new \RuntimeException('Email thread customer does not match the ticket customer.');
            }

            $reply = $this->ticketService->addEmailCustomerReply($ticketNumber, (int) $customer['id'], $body);
            $ticketMessageId = isset($reply['message_id']) ? (int) $reply['message_id'] : null;
            $ticketNumber = (string) $ticketRow['ticket_number'];
        } else {
            $defaultProductId = !empty($mailbox['default_product_id']) ? (int) $mailbox['default_product_id'] : 0;
            if ($defaultProductId <= 0) {
                throw new \RuntimeException('This mailbox has no default product configured for new email tickets.');
            }

            $create = $this->ticketService->createTicket(array(
                'customer_id' => (int) $customer['id'],
                'product_id' => $defaultProductId,
                'subject' => $subject !== '' ? $this->stripTicketPrefix($subject) : 'Email support request',
                'description' => $body,
                'priority' => !empty($mailbox['default_priority'])
                    ? $mailbox['default_priority']
                    : (new SettingsService())->get('tickets', 'default_priority', 'Medium'),
                'source' => 'Email',
                'created_by_id' => 'EMAIL:' . $fromEmail
            ));

            if (empty($create['success'])) {
                throw new \RuntimeException(isset($create['message']) ? $create['message'] : 'Unable to create email ticket.');
            }

            $ticketNumber = (string) $create['ticket_number'];
            $createdNewTicket = true;
            $ticketRow = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);

            // Attachment anchor without duplicating the ticket description in the conversation.
            if (!empty($payload['attachments'])) {
                $ticketMessageId = $this->ticketModel->createTicketMessage(
                    $ticketNumber,
                    '',
                    false,
                    null,
                    'Customer',
                    true,
                    'Email'
                );
            }

            if (!empty($mailbox['default_team_id'])) {
                if ($this->assignmentService === null) {
                    $this->assignmentService = new AssignmentService();
                }

                $assignment = $this->assignmentService->autoAssignTicket(
                    $ticketNumber,
                    (int) $mailbox['default_team_id'],
                    !empty($mailbox['assignment_rule']) ? $mailbox['assignment_rule'] : 'least_open'
                );

                if (empty($assignment['success'])) {
                    $this->ticketModel->persistTeamOnly(
                        $ticketNumber,
                        (int) $mailbox['default_team_id'],
                        'EMAIL'
                    );

                    log_message(
                        'info',
                        'Customer Support Email ticket ' . $ticketNumber
                        . ' routed to its default team without an agent: '
                        . (isset($assignment['message']) ? $assignment['message'] : 'No eligible agent.')
                    );
                }
            }

            // Acknowledgement is sent inside TicketService::createTicket for every new ticket.
        }

        if ($ticketMessageId && !empty($payload['attachments'])) {
            $this->attachmentService->storeRawForMessage(
                $ticketNumber,
                $ticketMessageId,
                $payload['attachments'],
                'EMAIL:' . $fromEmail
            );
        }

        $ticketRow = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
        $this->model->finalizeInboundClaim($claimId, array(
            'ticket_id' => $ticketRow && !empty($ticketRow['internal_id']) ? (int) $ticketRow['internal_id'] : null,
            'ticket_number' => $ticketNumber,
            'ticket_message_id' => $ticketMessageId,
            'status' => 'Processed',
            'body_text' => $body,
            'from_email' => $fromEmail,
            'subject' => $subject
        ));

        return array(
            'success' => true,
            'duplicate' => false,
            'created_ticket' => $createdNewTicket,
            'ticket_number' => $ticketNumber,
            'customer_id' => (int) $customer['id']
        );
    }

    /**
     * Queue email delivery for an agent public reply.
     * This method intentionally never changes the ticket/message if mail delivery fails.
     */
    public function queueAgentReply($ticketNumber, $ticketMessageId, $message)
    {
        if (!$this->isReady()) {
            return null;
        }

        $mailbox = $this->model->getPrimaryOutboundMailbox();
        if (!$mailbox) {
            return null;
        }

        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
        if (!$ticket || empty($ticket['customer_email']) || !filter_var($ticket['customer_email'], FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $subject = '[#' . $ticketNumber . '] ' . (isset($ticket['subject']) ? $ticket['subject'] : 'Support ticket');
        $replyToProviderId = $this->getLatestProviderMessageIdForTicket((int) $mailbox['id'], $ticketNumber);

        $message = (string) $message;
        $payload = array(
            'mailbox_id' => (int) $mailbox['id'],
            'ticket_id' => !empty($ticket['internal_id']) ? (int) $ticket['internal_id'] : null,
            'ticket_number' => $ticketNumber,
            'ticket_message_id' => (int) $ticketMessageId,
            'in_reply_to' => $replyToProviderId,
            'references_text' => $replyToProviderId,
            'from_email' => (string) $mailbox['email_address'],
            'from_name' => isset($mailbox['display_name']) ? $mailbox['display_name'] : 'E-Factor Support',
            'to_email' => (string) $ticket['customer_email'],
            'subject' => $subject
        );

        if ($this->looksLikeHtmlEmail($message)) {
            $payload['body_html'] = $message;
            $payload['body_text'] = $this->htmlToReadablePlainText($message);
        } else {
            $payload['body_text'] = $message;
        }

        return $this->model->queueOutbound($payload);
    }

    /**
     * Send one direct test message through a configured support mailbox.
     *
     * This exists only to validate outbound SMTP configuration. It intentionally
     * does not create/update a customer, ticket, ticket message, acknowledgement,
     * SLA, assignment, or portal record. The delivery attempt is recorded in the
     * normal email activity log with no ticket number.
     *
     * @param int $mailboxId
     * @param string $toEmail
     * @param string $subject
     * @return array
     */
    public function deliverRenderedMessage($toEmail, $subject, $htmlBody, $textBody, $mailboxId = 0)
    {
        $toEmail = strtolower(trim((string) $toEmail));
        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Enter a valid test recipient.');
        }
        $mailbox = null;
        if ((int) $mailboxId > 0) {
            $mailbox = $this->requireBrandMailbox((int) $mailboxId);
        }
        if (!$mailbox) {
            $mailbox = $this->model->getPrimaryOutboundMailbox();
        }
        if (!$mailbox) {
            throw new \RuntimeException('No default mailbox is configured.');
        }
        $this->sendUsingMailbox(
            $mailbox,
            $toEmail,
            (string) $subject,
            (string) $htmlBody,
            (string) $textBody
        );
    }

    public function sendTestEmail($mailboxId, $toEmail, $subject = '')
    {
        $mailboxId = (int) $mailboxId;
        $toEmail = strtolower(trim((string) $toEmail));
        $subject = trim((string) $subject);

        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Enter a valid customer test email address.');
        }

        $mailbox = null;
        if ($mailboxId > 0) {
            $mailbox = $this->requireBrandMailbox($mailboxId);
        }
        if (!$mailbox) {
            $mailbox = $this->model->getPrimaryOutboundMailbox();
        }
        if (!$mailbox) {
            throw new \RuntimeException('No default mailbox configured.');
        }

        if (isset($mailbox['status']) && $mailbox['status'] !== 'Active') {
            throw new \RuntimeException('The selected support mailbox is inactive.');
        }

        if (empty($mailbox['outbound_enabled'])) {
            throw new \RuntimeException('Outbound email is disabled for the selected support mailbox.');
        }

        $fromEmail = strtolower(trim((string) (isset($mailbox['email_address']) ? $mailbox['email_address'] : '')));
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('The support mailbox From email address is invalid.');
        }

        $fromName = trim((string) (isset($mailbox['display_name']) ? $mailbox['display_name'] : ''));
        if ($fromName === '') {
            $fromName = 'E-Factor Support';
        }

        if ($subject === '') {
            $subject = 'E-Factor Support SMTP Test';
        }

        $providerMessageId = '<cs-test-' . bin2hex(random_bytes(12)) . '@efactor.local>';
        $sentAt = date('Y-m-d H:i:s');
        $htmlBody = $this->buildSmtpTestHtmlEmail(array(
            'from_name' => $fromName,
            'from_email' => $fromEmail,
            'to_email' => $toEmail,
            'sent_at' => $sentAt,
            'subject' => $subject
        ));
        $textBody = $this->buildSmtpTestPlainText(array(
            'from_name' => $fromName,
            'from_email' => $fromEmail,
            'to_email' => $toEmail,
            'sent_at' => $sentAt,
            'subject' => $subject
        ));

        $logData = array(
            'mailbox_id' => (int) $mailbox['id'],
            'direction' => 'Outbound',
            'provider_message_id' => $providerMessageId,
            'from_email' => $fromEmail,
            'from_name' => $fromName,
            'to_email' => $toEmail,
            'subject' => $subject,
            'body_text' => $textBody,
            'body_html' => $htmlBody
        );

        $sendRow = array_merge($logData, array(
            'mailbox_email' => $fromEmail,
            'mailbox_display_name' => $fromName,
            'smtp_host' => isset($mailbox['smtp_host']) ? $mailbox['smtp_host'] : '',
            'smtp_port' => isset($mailbox['smtp_port']) ? $mailbox['smtp_port'] : 587,
            'smtp_encryption' => isset($mailbox['smtp_encryption']) ? $mailbox['smtp_encryption'] : 'tls',
            'smtp_username' => isset($mailbox['smtp_username']) ? $mailbox['smtp_username'] : '',
            'smtp_password_env' => isset($mailbox['smtp_password_env']) ? $mailbox['smtp_password_env'] : '',
            'ticket_number' => null,
            'ticket_message_id' => null
        ));

        try {
            $this->sendUsingMailbox($mailbox, $toEmail, $subject, $htmlBody, $textBody, $sendRow);

            $logData['status'] = 'Sent';
            $logData['sent_at'] = date('Y-m-d H:i:s');
            $this->model->recordMessage($logData);
        } catch (\Throwable $e) {
            $logData['status'] = 'Failed';
            $logData['error_message'] = $e->getMessage();
            try {
                $this->model->recordMessage($logData);
            } catch (\Throwable $logError) {
                log_message('error', 'Customer Support Test Email Log Error: ' . $logError->getMessage());
            }

            throw new \RuntimeException('Test email failed: ' . $e->getMessage());
        }

        return array(
            'success' => true,
            'from_email' => $fromEmail,
            'to_email' => $toEmail,
            'subject' => $subject
        );
    }

    public function processOutboundQueue($limit = 25)
    {
        $rows = $this->model->getPendingOutbound($limit);
        $sent = 0;
        $failed = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $messageId = (int) $row['id'];
            if (!$this->model->claimOutboundMessageForSend($messageId)) {
                $skipped++;
                continue;
            }

            $claimed = $this->model->getOutboundMessageForSend($messageId);
            if (!$claimed) {
                $skipped++;
                continue;
            }

            try {
                $this->sendOutboundRow($claimed);
                $this->model->markOutbound($messageId, 'Sent');
                $sent++;
            } catch (\Throwable $e) {
                $attempts = isset($claimed['attempt_count']) ? (int) $claimed['attempt_count'] : 1;
                $safeError = $this->safeOutboundError($e->getMessage());
                $this->model->markOutbound($messageId, $attempts >= 3 ? 'Failed' : 'Retry', $safeError);
                $failed++;
                log_message('error', 'Customer Support Email Outbound Error [' . $messageId . ']: ' . $safeError);
            }
        }

        return array(
            'success' => true,
            'sent' => $sent,
            'failed' => $failed,
            'skipped' => $skipped,
            'processed' => count($rows)
        );
    }

    /**
     * Pending outbound rows for worker/dry-run inspection.
     * Does not send mail.
     *
     * @param int $limit
     * @return array
     */
    public function getPendingOutboundForWorker($limit = 25)
    {
        return $this->model->getPendingOutbound($limit);
    }

    protected function createEmailCustomer($email, $name)
    {
        $displayName = trim((string) $name);
        if ($displayName === '') {
            $displayName = $email;
        }

        $code = 'EMAIL-' . strtoupper(substr(hash('sha256', strtolower($email)), 0, 10));
        $existing = $this->customerModel->findByCustomerCode($code);
        if ($existing) {
            return $existing;
        }

        $id = $this->customerModel->createCustomer(array(
            'customer_code' => $code,
            'name' => $displayName,
            'email' => $email,
            'status' => 'Active',
            'source' => 'Email'
        ));

        $customer = $this->customerModel->getTenantCustomerById($id);
        if (!$customer) {
            throw new \RuntimeException('Unable to load the email-created customer.');
        }

        return $customer;
    }

    /**
     * Send the company acknowledgement immediately when a real ticket is created.
     * Used by Portal, Email, Phone, Chat and Internal ticket creation.
     *
     * @param string $ticketNumber
     * @param array $options Optional customer/subject/description overrides
     * @return array
     */
    public function sendNewTicketAcknowledgement($ticketNumber, array $options = array())
    {
        $ticketNumber = trim((string) $ticketNumber);
        if ($ticketNumber === '') {
            return array(
                'success' => false,
                'message' => 'Ticket number is required for acknowledgement.'
            );
        }

        if (!$this->isReady()) {
            return array(
                'success' => false,
                'message' => 'Email channel tables are not ready.'
            );
        }

        try {
            $mailbox = $this->model->getPrimaryOutboundMailbox();
        } catch (\Throwable $e) {
            return array(
                'success' => false,
                'message' => $e->getMessage()
            );
        }

        if (!$mailbox) {
            return array(
                'success' => false,
                'message' => 'No default mailbox configured.'
            );
        }

        if ($this->resolveMailboxPassword($mailbox, 'smtp') === '') {
            return array(
                'success' => false,
                'message' => 'SMTP authentication failed. Configure a credential for the default support mailbox.'
            );
        }

        if (empty($mailbox['send_acknowledgement'])) {
            return array(
                'success' => false,
                'skipped' => true,
                'message' => 'Acknowledgement is disabled for the company support mailbox.'
            );
        }

        if (empty($mailbox['outbound_enabled']) || (isset($mailbox['status']) && $mailbox['status'] !== 'Active')) {
            return array(
                'success' => false,
                'message' => 'Company support mailbox outbound mail is inactive.'
            );
        }

        $ticketRow = null;
        try {
            $ticketRow = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Ack Ticket Load Error: ' . $e->getMessage());
        }

        $customer = isset($options['customer']) && is_array($options['customer'])
            ? $options['customer']
            : array();

        if (empty($customer['email']) && is_array($ticketRow) && !empty($ticketRow['customer_email'])) {
            $customer['email'] = (string) $ticketRow['customer_email'];
        }
        if (empty($customer['name']) && is_array($ticketRow) && !empty($ticketRow['customer_name'])) {
            $customer['name'] = (string) $ticketRow['customer_name'];
        }
        if (empty($customer['company_name']) && is_array($ticketRow) && !empty($ticketRow['company_name'])) {
            $customer['company_name'] = (string) $ticketRow['company_name'];
        }

        $customerEmail = isset($customer['email']) ? strtolower(trim((string) $customer['email'])) : '';
        if ($customerEmail === '' || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            return array(
                'success' => false,
                'skipped' => true,
                'message' => 'Customer has no valid email address for acknowledgement.'
            );
        }
        $customer['email'] = $customerEmail;

        $subject = isset($options['subject']) ? trim((string) $options['subject']) : '';
        if ($subject === '' && is_array($ticketRow) && !empty($ticketRow['subject'])) {
            $subject = (string) $ticketRow['subject'];
        }

        $description = isset($options['description']) ? trim((string) $options['description']) : '';
        if ($description === '' && is_array($ticketRow)) {
            if (!empty($ticketRow['description'])) {
                $description = (string) $ticketRow['description'];
            } elseif (!empty($ticketRow['details'])) {
                $description = (string) $ticketRow['details'];
            }
        }

        $queuedId = null;

        try {
            $queuedId = $this->queueAcknowledgement(
                $mailbox,
                $ticketNumber,
                $customer,
                $subject,
                $description,
                $ticketRow
            );

            if (!$queuedId) {
                return array(
                    'success' => false,
                    'message' => 'Acknowledgement could not be queued.'
                );
            }

            $pending = $this->model->getPendingOutbound(50);
            $sendRow = null;
            if (is_array($pending)) {
                foreach ($pending as $row) {
                    if ((int) $row['id'] === (int) $queuedId) {
                        $sendRow = $row;
                        break;
                    }
                }
            }

            if (!$sendRow) {
                return array(
                    'success' => false,
                    'message' => 'Acknowledgement was queued but could not be loaded for sending. Use Process Outbound Queue.'
                );
            }

            $this->sendOutboundRow($sendRow);
            $this->model->markOutbound((int) $queuedId, 'Sent');

            return array(
                'success' => true,
                'message' => 'Acknowledgement sent to ' . $customerEmail,
                'to_email' => $customerEmail,
                'ticket_number' => $ticketNumber,
                'message_id' => (int) $queuedId
            );
        } catch (\Throwable $e) {
            if (!empty($queuedId)) {
                try {
                    $this->model->markOutbound((int) $queuedId, 'Failed', $e->getMessage());
                } catch (\Throwable $markError) {
                    log_message('error', 'Customer Support Ack Mark Failed Error: ' . $markError->getMessage());
                }
            }

            log_message(
                'error',
                'Customer Support Acknowledgement Send Error [' . $ticketNumber . ']: ' . $e->getMessage()
            );

            return array(
                'success' => false,
                'message' => $e->getMessage()
            );
        }
    }

    protected function queueAcknowledgement(
        array $mailbox,
        $ticketNumber,
        array $customer,
        $originalSubject,
        $originalBody = '',
        $ticketRow = null
    ) {
        if (empty($customer['email'])) {
            return null;
        }

        if (!is_array($ticketRow) || empty($ticketRow)) {
            try {
                $ticketRow = $this->ticketModel->getTenantTicketByNumber((string) $ticketNumber, null);
            } catch (\Throwable $e) {
                $ticketRow = null;
                log_message('error', 'Customer Support Ack Ticket Lookup Error: ' . $e->getMessage());
            }
        }

        $ticketIssue = $this->stripTicketPrefix((string) $originalSubject);
        if ($ticketIssue === '' && is_array($ticketRow) && !empty($ticketRow['subject'])) {
            $ticketIssue = $this->stripTicketPrefix((string) $ticketRow['subject']);
        }
        if ($ticketIssue === '' && is_array($ticketRow) && !empty($ticketRow['title'])) {
            $ticketIssue = trim((string) $ticketRow['title']);
        }
        if ($ticketIssue === '') {
            $ticketIssue = 'Support request';
        }

        $ticketDetails = trim((string) $originalBody);
        if ($ticketDetails === '' && is_array($ticketRow)) {
            if (!empty($ticketRow['description'])) {
                $ticketDetails = trim((string) $ticketRow['description']);
            } elseif (!empty($ticketRow['details'])) {
                $ticketDetails = trim((string) $ticketRow['details']);
            } elseif (!empty($ticketRow['body'])) {
                $ticketDetails = trim((string) $ticketRow['body']);
            }
        }
        if ($ticketDetails === '') {
            $ticketDetails = 'No additional details were provided with this request.';
        }
        $ticketDetails = $this->truncateAckText($ticketDetails, 2500);

        $raisedAt = '';
        if (is_array($ticketRow)) {
            foreach (array('created_at', 'raised_at', 'opened_at', 'created_on') as $dateKey) {
                if (!empty($ticketRow[$dateKey])) {
                    $raisedAt = (string) $ticketRow[$dateKey];
                    break;
                }
            }
        }
        if ($raisedAt === '') {
            $raisedAt = date('Y-m-d H:i:s');
        }
        $raisedTs = strtotime($raisedAt);
        $raisedDisplay = $raisedTs ? date('d M Y, h:i A', $raisedTs) : $raisedAt;

        $priority = 'Medium';
        if (is_array($ticketRow) && !empty($ticketRow['priority'])) {
            $priority = (string) $ticketRow['priority'];
        } elseif (!empty($mailbox['default_priority'])) {
            $priority = (string) $mailbox['default_priority'];
        }

        $status = 'Open';
        if (is_array($ticketRow) && !empty($ticketRow['status'])) {
            $status = (string) $ticketRow['status'];
        }

        $supportEmail = '';
        if (!empty($mailbox['email_address'])) {
            $supportEmail = (string) $mailbox['email_address'];
        } else {
            try {
                $transport = $this->getConfiguredTransport();
                $supportEmail = !empty($transport['email_address'])
                    ? (string) $transport['email_address']
                    : '';
            } catch (\Throwable $e) {
                $supportEmail = '';
            }
        }

        $variables = array(
            '{{customer_name}}' => !empty($customer['name']) ? (string) $customer['name'] : (string) $customer['email'],
            '{{company_name}}' => !empty($customer['company_name']) ? (string) $customer['company_name'] : '—',
            '{{ticket_number}}' => (string) $ticketNumber,
            '{{ticket_subject}}' => $ticketIssue,
            '{{ticket_issue}}' => $ticketIssue,
            '{{ticket_details}}' => $ticketDetails,
            '{{ticket_priority}}' => $priority,
            '{{ticket_status}}' => $status,
            '{{ticket_raised_date}}' => $raisedDisplay,
            '{{support_email}}' => $supportEmail
        );

        $templateRender = null;
        try {
            $templateRender = (new EmailTemplateService())->renderPublishedDefault('ticket.created', array(
                'customer_name' => $variables['{{customer_name}}'],
                'customer_email' => (string) $customer['email'],
                'company_name' => $variables['{{company_name}}'],
                'ticket_number' => $variables['{{ticket_number}}'],
                'ticket_subject' => $variables['{{ticket_subject}}'],
                'ticket_status' => $variables['{{ticket_status}}'],
                'ticket_priority' => $variables['{{ticket_priority}}'],
                'ticket_details' => $variables['{{ticket_details}}'],
                'ticket_link' => site_url('customer-support/portal/tickets/' . rawurlencode((string) $ticketNumber)),
                'assigned_agent' => (is_array($ticketRow) && !empty($ticketRow['assigned_person_name'])) ? (string) $ticketRow['assigned_person_name'] : '',
                'support_team' => (is_array($ticketRow) && !empty($ticketRow['team_name'])) ? (string) $ticketRow['team_name'] : '',
                'support_email' => $supportEmail,
                'customer_portal_link' => site_url('customer-support/portal'),
                'current_date' => date('d M Y'),
                'ticket_created_date' => $raisedDisplay,
                'ticket_resolved_date' => (is_array($ticketRow) && !empty($ticketRow['resolved_at'])) ? (string) $ticketRow['resolved_at'] : ''
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support acknowledgement template fallback: ' . $e->getMessage());
            $templateRender = null;
        }

        if (is_array($templateRender) && !empty($templateRender['html'])) {
            return $this->model->queueOutbound(array(
                'mailbox_id' => (int) $mailbox['id'],
                'ticket_number' => $ticketNumber,
                'from_email' => $supportEmail !== '' ? $supportEmail : (string) $mailbox['email_address'],
                'from_name' => isset($mailbox['display_name']) && trim((string) $mailbox['display_name']) !== ''
                    ? (string) $mailbox['display_name']
                    : (!empty($templateRender['subject']) ? 'Support' : 'Support'),
                'to_email' => (string) $customer['email'],
                'subject' => $templateRender['subject'] !== '' ? $templateRender['subject'] : ('Ticket ' . $ticketNumber),
                'body_text' => $templateRender['text'],
                'body_html' => $templateRender['html']
            ));
        }

        $subjectTemplate = isset($mailbox['ack_subject_template']) && trim((string) $mailbox['ack_subject_template']) !== ''
            ? (string) $mailbox['ack_subject_template']
            : EmailChannelModel::defaultAckSubjectTemplate();

        $bodyTemplate = isset($mailbox['ack_body_template']) && trim((string) $mailbox['ack_body_template']) !== ''
            ? (string) $mailbox['ack_body_template']
            : EmailChannelModel::defaultAckBodyTemplate();

        $signatureTemplate = isset($mailbox['ack_signature_template']) && trim((string) $mailbox['ack_signature_template']) !== ''
            ? (string) $mailbox['ack_signature_template']
            : EmailChannelModel::defaultAckSignatureTemplate();

        $subject = trim(strtr($subjectTemplate, $variables));
        $subject = trim(str_replace(array("\r", "\n"), ' ', $subject));
        $plainBody = trim(strtr($bodyTemplate, $variables));
        $signature = trim(strtr($signatureTemplate, $variables));

        if ($signature !== '') {
            $plainBody .= "\n\n" . $signature;
        }

        $htmlBody = $this->buildAcknowledgementHtmlEmail(array(
            'customer_name' => $variables['{{customer_name}}'],
            'company_name' => $variables['{{company_name}}'],
            'ticket_number' => $variables['{{ticket_number}}'],
            'ticket_issue' => $variables['{{ticket_issue}}'],
            'ticket_details' => $variables['{{ticket_details}}'],
            'ticket_priority' => $variables['{{ticket_priority}}'],
            'ticket_status' => $variables['{{ticket_status}}'],
            'ticket_raised_date' => $variables['{{ticket_raised_date}}'],
            'support_email' => $variables['{{support_email}}'],
            'intro_text' => $plainBody,
            'signature_text' => $signature
        ));

        $textBody = $this->buildAcknowledgementPlainText(array(
            'customer_name' => $variables['{{customer_name}}'],
            'company_name' => $variables['{{company_name}}'],
            'ticket_number' => $variables['{{ticket_number}}'],
            'ticket_issue' => $variables['{{ticket_issue}}'],
            'ticket_details' => $variables['{{ticket_details}}'],
            'ticket_priority' => $variables['{{ticket_priority}}'],
            'ticket_status' => $variables['{{ticket_status}}'],
            'ticket_raised_date' => $variables['{{ticket_raised_date}}'],
            'support_email' => $variables['{{support_email}}']
        ));

        $fromEmail = $supportEmail !== ''
            ? $supportEmail
            : (string) $mailbox['email_address'];
        $fromName = isset($mailbox['display_name']) && trim((string) $mailbox['display_name']) !== ''
            ? (string) $mailbox['display_name']
            : 'E-Factor Support';

        return $this->model->queueOutbound(array(
            'mailbox_id' => (int) $mailbox['id'],
            'ticket_number' => $ticketNumber,
            'from_email' => $fromEmail,
            'from_name' => $fromName,
            'to_email' => (string) $customer['email'],
            'subject' => $subject,
            'body_text' => $textBody,
            'body_html' => $htmlBody
        ));
    }

    /**
     * Premium card-based HTML for the SMTP test email.
     * Black / white / natural neutrals; table + inline CSS for Gmail/Outlook.
     *
     * @param array $data
     * @return string
     */
    protected function buildSmtpTestHtmlEmail(array $data)
    {
        $brand = $this->resolveCustomerFacingBrandLink();

        return (string) view('CustomerSupport/emails/smtp-test', array(
            'fromName' => isset($data['from_name']) ? $data['from_name'] : 'E-Factor Support',
            'fromEmail' => isset($data['from_email']) ? $data['from_email'] : '',
            'toEmail' => isset($data['to_email']) ? $data['to_email'] : '',
            'sentAt' => isset($data['sent_at']) ? $data['sent_at'] : date('Y-m-d H:i:s'),
            'subject' => isset($data['subject']) ? $data['subject'] : 'E-Factor Support SMTP Test',
            'websiteUrl' => $brand['url'],
            'websiteLabel' => $brand['label'],
            'helpUrl' => $brand['help_url'],
            'brandLinkable' => $brand['linkable'],
            'year' => date('Y')
        ));
    }

    /**
     * Readable plain-text companion for the SMTP test email.
     *
     * @param array $data
     * @return string
     */
    protected function buildSmtpTestPlainText(array $data)
    {
        $fromName = isset($data['from_name']) ? trim((string) $data['from_name']) : 'E-Factor Support';
        $fromEmail = isset($data['from_email']) ? trim((string) $data['from_email']) : '';
        $toEmail = isset($data['to_email']) ? trim((string) $data['to_email']) : '';
        $sentAt = isset($data['sent_at']) ? trim((string) $data['sent_at']) : date('Y-m-d H:i:s');
        $subject = isset($data['subject']) ? trim((string) $data['subject']) : 'E-Factor Support SMTP Test';

        $lines = array(
            'E-Factor Support SMTP Test',
            '',
            'This message confirms outbound SMTP delivery from your connected support mailbox.',
            '',
            'From: ' . $fromName . ($fromEmail !== '' ? ' <' . $fromEmail . '>' : ''),
            'To: ' . $toEmail,
            'Subject: ' . $subject,
            'Sent At: ' . $sentAt,
            '',
            'Regards,',
            'E-Factor Support'
        );

        return implode("\n", $lines);
    }

    /**
     * Responsive HTML acknowledgement. Table + inline CSS for email clients.
     * Black / white / charcoal / warm stone. No purple/teal gradients.
     *
     * @param array $data
     * @return string
     */
    protected function buildAcknowledgementHtmlEmail(array $data)
    {
        $e = function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };

        $detailsRaw = isset($data['ticket_details']) ? (string) $data['ticket_details'] : '';
        $brand = $this->resolveCustomerFacingBrandLink();

        return (string) view('CustomerSupport/emails/acknowledgement', array(
            'customerName' => isset($data['customer_name']) ? $data['customer_name'] : 'Customer',
            'companyName' => isset($data['company_name']) ? $data['company_name'] : '—',
            'ticketNumber' => isset($data['ticket_number']) ? $data['ticket_number'] : '',
            'ticketIssue' => isset($data['ticket_issue']) ? $data['ticket_issue'] : 'Support request',
            'ticketDetailsHtml' => nl2br($e($detailsRaw)),
            'ticketPriority' => isset($data['ticket_priority']) ? $data['ticket_priority'] : 'Medium',
            'ticketStatus' => isset($data['ticket_status']) ? $data['ticket_status'] : 'Open',
            'raisedDate' => isset($data['ticket_raised_date']) ? $data['ticket_raised_date'] : '',
            'supportEmail' => isset($data['support_email']) ? $data['support_email'] : '',
            'brandLabel' => $brand['label'],
            'brandUrl' => $brand['url'],
            'brandLinkable' => $brand['linkable'],
            'year' => date('Y')
        ));
    }

    /**
     * Readable plain-text acknowledgement (multipart/alternative fallback).
     *
     * @param array $data
     * @return string
     */
    protected function buildAcknowledgementPlainText(array $data)
    {
        $customerName = isset($data['customer_name']) ? trim((string) $data['customer_name']) : 'Customer';
        $companyName = isset($data['company_name']) ? trim((string) $data['company_name']) : '—';
        $ticketNumber = isset($data['ticket_number']) ? trim((string) $data['ticket_number']) : '';
        $ticketIssue = isset($data['ticket_issue']) ? trim((string) $data['ticket_issue']) : 'Support request';
        $ticketDetails = isset($data['ticket_details']) ? trim((string) $data['ticket_details']) : '';
        $ticketPriority = isset($data['ticket_priority']) ? trim((string) $data['ticket_priority']) : 'Medium';
        $ticketStatus = isset($data['ticket_status']) ? trim((string) $data['ticket_status']) : 'Open';
        $raisedDate = isset($data['ticket_raised_date']) ? trim((string) $data['ticket_raised_date']) : '';
        $supportEmail = isset($data['support_email']) ? trim((string) $data['support_email']) : '';

        $lines = array(
            'Dear ' . $customerName . ',',
            '',
            'Thank you for reaching out.',
            'Your support ticket has been created successfully and our team will review it shortly.',
            '',
            'Ticket Number: ' . $ticketNumber,
            'Raised On: ' . $raisedDate,
            'Priority: ' . $ticketPriority,
            'Status: ' . $ticketStatus,
            'Issue: ' . $ticketIssue,
            'Customer: ' . $customerName,
            'Company: ' . $companyName,
            '',
            'Ticket Details:',
            $ticketDetails !== '' ? $ticketDetails : 'No additional details were provided with this request.',
            '',
            'You can reply to this email to add more information to the same ticket.',
            '',
            'Regards,',
            'E-Factor Support'
        );

        if ($supportEmail !== '') {
            $lines[] = $supportEmail;
        }

        return implode("\n", $lines);
    }

    /**
     * Resolve a customer-facing public URL for email footers.
     * Never emit localhost / private development links to customers.
     *
     * @return array{url:string,label:string,help_url:string,linkable:bool}
     */
    protected function resolveCustomerFacingBrandLink()
    {
        $candidates = array();

        foreach (array('CS_PUBLIC_BASE_URL', 'APP_PUBLIC_BASE_URL', 'public.baseURL') as $envKey) {
            $value = '';
            try {
                if (function_exists('env')) {
                    $value = trim((string) env($envKey, ''));
                }
            } catch (\Throwable $ignore) {
                $value = '';
            }
            if ($value === '' && !empty($_ENV[$envKey])) {
                $value = trim((string) $_ENV[$envKey]);
            }
            if ($value === '' && !empty($_SERVER[$envKey])) {
                $value = trim((string) $_SERVER[$envKey]);
            }
            if ($value !== '') {
                $candidates[] = $value;
            }
        }

        try {
            if (function_exists('site_url')) {
                $base = rtrim((string) site_url(), '/');
                if ($base !== '') {
                    $candidates[] = $base;
                }
            }
        } catch (\Throwable $ignore) {
            // Ignore unavailable site_url in CLI contexts.
        }

        foreach ($candidates as $candidate) {
            $normalized = $this->normalizePublicBaseUrl($candidate);
            if ($normalized === null) {
                continue;
            }

            $label = preg_replace('#^https?://#i', '', $normalized);
            $label = preg_replace('#/index\.php/?$#i', '', (string) $label);
            $label = rtrim((string) $label, '/');
            if ($label === '') {
                $label = 'E-Factor';
            }

            $help = rtrim($normalized, '/');
            if (stripos($help, 'index.php') === false) {
                $help .= '/index.php/portal/help';
            } else {
                $help = preg_replace('#/index\.php/?$#i', '/index.php/portal/help', $help);
            }

            return array(
                'url' => $normalized,
                'label' => $label,
                'help_url' => $help,
                'linkable' => true
            );
        }

        return array(
            'url' => '',
            'label' => 'E-Factor',
            'help_url' => '',
            'linkable' => false
        );
    }

    /**
     * @param string $url
     * @return string|null
     */
    protected function normalizePublicBaseUrl($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (!preg_match('#^https?://#i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }

        $parts = @parse_url($url);
        if (!is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $host = strtolower((string) $parts['host']);
        if (
            $host === 'localhost'
            || $host === '127.0.0.1'
            || $host === '::1'
            || substr($host, -6) === '.local'
            || preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $host)
        ) {
            return null;
        }

        return rtrim($url, '/');
    }

    /**
     * Keep acknowledgement bodies readable for long inbound emails.
     *
     * @param string $text
     * @param int $maxLength
     * @return string
     */
    protected function truncateAckText($text, $maxLength = 2500)
    {
        $text = trim(preg_replace("/[ \t]+/", ' ', str_replace(array("\r\n", "\r"), "\n", (string) $text)));
        $maxLength = max(200, (int) $maxLength);

        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            if (mb_strlen($text, 'UTF-8') <= $maxLength) {
                return $text;
            }
            return rtrim(mb_substr($text, 0, $maxLength - 3, 'UTF-8')) . '...';
        }

        if (strlen($text) <= $maxLength) {
            return $text;
        }

        return rtrim(substr($text, 0, $maxLength - 3)) . '...';
    }

    /**
     * Detect full HTML documents and common rich-reply fragments.
     *
     * @param string $content
     * @return bool
     */
    protected function looksLikeHtmlEmail($content)
    {
        $content = ltrim((string) $content);
        if ($content === '') {
            return false;
        }

        if (preg_match('/^(<!doctype\s+html|<html[\s>]|<body[\s>]|<table[\s>])/i', $content)) {
            return true;
        }

        return (bool) preg_match(
            '/<(?:p|div|br\s*\/?|span|strong|em|b|i|ul|ol|li|a|h[1-6]|table|tr|td)[\s>\/]/i',
            $content
        );
    }

    /**
     * Convert trusted HTML into a readable plain-text alternative.
     * Prefer structured line breaks over raw strip_tags concatenation.
     *
     * @param string $html
     * @return string
     */
    protected function htmlToReadablePlainText($html)
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }

        $html = preg_replace('/<\s*(script|style)[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $html);
        $html = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $html);
        $html = preg_replace('/<\s*\/\s*p\s*>/i', "\n\n", $html);
        $html = preg_replace('/<\s*\/\s*(div|h[1-6]|li|tr)\s*>/i', "\n", $html);
        $html = preg_replace('/<\s*li[^>]*>/i', '- ', $html);
        $html = preg_replace('/<\s*\/\s*td\s*>/i', "\t", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        $text = preg_replace("/[ \t]+\n/", "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);
        $text = preg_replace('/[ \t]{2,}/', ' ', $text);

        return trim((string) $text);
    }

    /**
     * Shared outbound send entry for HTML + plain bodies through a brand mailbox.
     *
     * @param array $mailbox
     * @param string $recipient
     * @param string $subject
     * @param string $htmlBody
     * @param string $textBody
     * @param array $extra
     * @return void
     */
    protected function sendUsingMailbox(
        array $mailbox,
        $recipient,
        $subject,
        $htmlBody,
        $textBody,
        array $extra = array()
    ) {
        $fromEmail = strtolower(trim((string) (isset($mailbox['email_address']) ? $mailbox['email_address'] : '')));
        $fromName = trim((string) (isset($mailbox['display_name']) ? $mailbox['display_name'] : 'E-Factor Support'));
        if ($fromName === '') {
            $fromName = 'E-Factor Support';
        }

        $row = array_merge(array(
            'mailbox_id' => isset($mailbox['id']) ? (int) $mailbox['id'] : 0,
            'mailbox_email' => $fromEmail,
            'mailbox_display_name' => $fromName,
            'from_email' => $fromEmail,
            'from_name' => $fromName,
            'to_email' => strtolower(trim((string) $recipient)),
            'subject' => (string) $subject,
            'body_html' => (string) $htmlBody,
            'body_text' => (string) $textBody,
            'smtp_host' => isset($mailbox['smtp_host']) ? $mailbox['smtp_host'] : '',
            'smtp_port' => isset($mailbox['smtp_port']) ? $mailbox['smtp_port'] : 587,
            'smtp_encryption' => isset($mailbox['smtp_encryption']) ? $mailbox['smtp_encryption'] : 'tls',
            'smtp_username' => isset($mailbox['smtp_username']) ? $mailbox['smtp_username'] : '',
            'smtp_password_env' => isset($mailbox['smtp_password_env']) ? $mailbox['smtp_password_env'] : '',
            'smtp_loopback_sink' => !empty($mailbox['smtp_loopback_sink'])
        ), $extra);

        $this->sendOutboundRow($row);
    }

    protected function getLatestProviderMessageIdForTicket($mailboxId, $ticketNumber)
    {
        $db = $this->model->customerSupportDb();
        $row = $db->table('cs_email_messages')
            ->select('provider_message_id')
            ->where('mailbox_id', (int) $mailboxId)
            ->where('ticket_number', (string) $ticketNumber)
            ->where('provider_message_id !=', '')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return $row && !empty($row['provider_message_id']) ? (string) $row['provider_message_id'] : '';
    }

    /**
     * Store a short category without credentials or raw SMTP transcripts.
     *
     * @param string $message
     * @return string
     */
    protected function safeOutboundError($message)
    {
        $text = trim((string) $message);
        $lower = strtolower($text);
        $category = 'delivery';
        if (strpos($lower, 'recipient') !== false || strpos($lower, 'invalid') !== false) {
            $category = 'recipient';
        } elseif (strpos($lower, 'auth') !== false || strpos($lower, 'password') !== false || strpos($lower, 'credential') !== false) {
            $category = 'authentication';
        } elseif (strpos($lower, 'connect') !== false || strpos($lower, 'timed out') !== false || strpos($lower, 'host') !== false) {
            $category = 'connection';
        }

        $text = preg_replace('/(password|passwd|secret|token)\s*[=:]\s*\S+/i', '$1=[redacted]', $text);
        if (strlen($text) > 240) {
            $text = substr($text, 0, 240);
        }

        return $category . ' at ' . date('Y-m-d H:i:s') . ': ' . $text;
    }

    protected function sendOutboundRow(array $row)
    {
        if (empty($row['to_email']) || !filter_var($row['to_email'], FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Outbound recipient email is invalid.');
        }

        /*
         * Outbound message rows expose em.id as id (message PK). Always resolve
         * SMTP transport from mailbox_id so acknowledgements / agent replies use
         * the same brand mailbox + credentials as Send Test Email.
         */
        $transportMailbox = $this->resolveOutboundMailboxTransport($row);
        $mailer = $this->createMailer($transportMailbox);
        $mailer->clear(true);

        $fromEmail = strtolower(trim((string) (isset($row['from_email']) ? $row['from_email'] : '')));
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $fromEmail = strtolower(trim((string) (isset($row['mailbox_email']) ? $row['mailbox_email'] : '')));
        }
        $fromName = trim((string) (isset($row['from_name']) ? $row['from_name'] : ''));
        if ($fromName === '') {
            $fromName = trim((string) (isset($row['mailbox_display_name']) ? $row['mailbox_display_name'] : 'E-Factor Support'));
        }
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Outbound From email is invalid.');
        }

        $mailer->setFrom($fromEmail, $fromName !== '' ? $fromName : 'E-Factor Support');

        $replyTo = $fromEmail;
        if (!empty($row['mailbox_id'])) {
            try {
                $mb = $this->model->getMailbox((int) $row['mailbox_id']);
                if ($mb && !empty($mb['email_address'])) {
                    $replyTo = strtolower(trim((string) $mb['email_address']));
                }
            } catch (\Throwable $ignore) {
                $replyTo = $fromEmail;
            }
        }

        if (method_exists($mailer, 'setReplyTo') && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $mailer->setReplyTo($replyTo, $fromName !== '' ? $fromName : 'E-Factor Support');
        }

        $mailer->setTo((string) $row['to_email']);
        $mailer->setSubject((string) $row['subject']);

        $bodies = $this->resolveOutboundBodies($row);
        if ($bodies['is_html']) {
            $bodies['html'] = $this->attachTemplateImages($mailer, $bodies['html']);
            if (method_exists($mailer, 'setMailType')) {
                $mailer->setMailType('html');
            }
            /* Trusted assembled templates / HTML replies — never htmlspecialchars the whole document. */
            $mailer->setMessage($bodies['html']);
            if ($bodies['text'] !== '' && method_exists($mailer, 'setAltMessage')) {
                $mailer->setAltMessage($bodies['text']);
            }
        } else {
            if (method_exists($mailer, 'setMailType')) {
                $mailer->setMailType('text');
            }
            $mailer->setMessage($bodies['text']);
        }

        if (method_exists($mailer, 'setHeader')) {
            if (!empty($row['in_reply_to'])) {
                $mailer->setHeader('In-Reply-To', (string) $row['in_reply_to']);
                $mailer->setHeader('References', (string) $row['in_reply_to']);
            }
            if (!empty($row['provider_message_id'])) {
                $mailer->setHeader('Message-ID', (string) $row['provider_message_id']);
            }
            if (!empty($row['ticket_number'])) {
                $mailer->setHeader('X-EFactor-Ticket', (string) $row['ticket_number']);
            }
        }

        /*
         * Preserve Build 06 public-reply attachments in outbound email.
         * Internal Note attachments are never queued by queueAgentReply().
         */
        if (!empty($row['ticket_number']) && !empty($row['ticket_message_id'])) {
            $grouped = $this->attachmentService->getGroupedForTicket(
                (string) $row['ticket_number'],
                true,
                'support'
            );

            $messageAttachments = isset($grouped[(int) $row['ticket_message_id']])
                ? $grouped[(int) $row['ticket_message_id']]
                : array();

            foreach ($messageAttachments as $attachment) {
                if (empty($attachment['id'])) {
                    continue;
                }

                $authorized = $this->attachmentService->getAuthorizedAttachment(
                    (string) $row['ticket_number'],
                    (int) $attachment['id'],
                    true
                );

                if (!$authorized || empty($authorized['absolute_path'])) {
                    continue;
                }

                $mailer->attach(
                    $authorized['absolute_path'],
                    'attachment',
                    isset($authorized['original_file_name'])
                        ? $authorized['original_file_name']
                        : null,
                    isset($authorized['mime_type'])
                        ? $authorized['mime_type']
                        : null
                );
            }
        }

        $outboundHtml = isset($bodies['html']) ? (string) $bodies['html'] : '';
        if ($outboundHtml !== '' && preg_match('/<!--cs-pdfs:([0-9,]+)-->/', $outboundHtml, $pdfMatch)) {
            try {
                $templateFiles = new EmailTemplateService();
                foreach (explode(',', $pdfMatch[1]) as $pdfId) {
                    $pdf = $templateFiles->authorizedFile((int) $pdfId);
                    if (!$pdf || $pdf['kind'] !== 'pdf') {
                        continue;
                    }
                    $mailer->attach(
                        $pdf['absolute_path'],
                        'attachment',
                        $pdf['original_name'],
                        $pdf['mime_type']
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'Customer Support template PDF attach: ' . $e->getMessage());
            }
        }

        if (!$mailer->send(false)) {
            $debug = method_exists($mailer, 'printDebugger') ? $mailer->printDebugger(array('headers')) : '';
            $debugText = trim(preg_replace('/\s+/', ' ', strip_tags((string) $debug)));
            log_message('error', 'Customer Support SMTP Send Error: ' . $debugText);

            $smtpUser = isset($transportMailbox['smtp_username'])
                ? (string) $transportMailbox['smtp_username']
                : $fromEmail;

            if (
                stripos($debugText, 'Username and Password not accepted') !== false
                || stripos($debugText, 'Failed to authenticate password') !== false
                || preg_match('/\b535[\s-]+5\.7\.8\b/i', $debugText)
            ) {
                throw new \RuntimeException(
                    'Gmail rejected the SMTP username or app password. '
                    . 'Generate a new Google App Password for '
                    . $smtpUser
                    . ', then save it in E-Factor Settings > Email and try again.'
                );
            }

            if (
                stripos($debugText, 'Connection timed out') !== false
                || stripos($debugText, 'Unable to connect') !== false
            ) {
                throw new \RuntimeException(
                    'Could not connect to the SMTP server. Check the SMTP host, port, encryption, firewall and internet connection.'
                );
            }

            throw new \RuntimeException(
                'SMTP send failed. Check E-Factor Settings > Email and the application log for the provider response.'
            );
        }
    }

    /**
     * Resolve HTML + plain bodies for outbound SMTP without escaping trusted markup.
     *
     * @param array $row
     * @return array{is_html:bool,html:string,text:string}
     */
    protected function attachTemplateImages($mailer, $html)
    {
        $html = (string) $html;
        try {
            $images = (new EmailTemplateService())->inlineImagesForHtml($html);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support inline image lookup: ' . $e->getMessage());
            return $html;
        }
        foreach ($images as $image) {
            if (empty($image['path']) || !is_file($image['path'])) {
                continue;
            }
            if (!$mailer->attach($image['path'], 'inline', $image['name'])) {
                continue;
            }
            if (!method_exists($mailer, 'setAttachmentCID')) {
                continue;
            }
            $cid = $mailer->setAttachmentCID($image['path']);
            if (is_string($cid) && $cid !== '') {
                $html = str_replace('cid:csasset' . (int) $image['id'], 'cid:' . $cid, $html);
            }
        }
        return $html;
    }

    protected function resolveOutboundBodies(array $row)
    {
        $bodyHtml = isset($row['body_html']) ? trim((string) $row['body_html']) : '';
        $bodyText = isset($row['body_text']) ? (string) $row['body_text'] : '';

        if (!empty($row['force_text_mail'])) {
            return array(
                'is_html' => false,
                'html' => '',
                'text' => $bodyText !== '' ? $bodyText : $this->htmlToReadablePlainText($bodyHtml)
            );
        }

        if ($bodyHtml !== '') {
            $text = trim($bodyText);
            if ($text === '' || $this->looksLikeHtmlEmail($text)) {
                $text = $this->htmlToReadablePlainText($bodyHtml);
            }
            return array(
                'is_html' => true,
                'html' => $bodyHtml,
                'text' => $text
            );
        }

        if (!empty($row['force_html_mail']) || $this->looksLikeHtmlEmail($bodyText)) {
            $html = $bodyText;
            return array(
                'is_html' => true,
                'html' => $html,
                'text' => $this->htmlToReadablePlainText($html)
            );
        }

        return array(
            'is_html' => false,
            'html' => '',
            'text' => $bodyText
        );
    }

    /**
     * Primary mail configuration source: the E-Factor application settings
     * (Settings > Email), which is where send_app_mail() reads SMTP identity
     * from. app/Config/Email.php ships without credentials in this
     * installation, so it is only used as a fallback.
     *
     * @return object|null
     */
    protected function loadApplicationMailSettings()
    {
        if (!function_exists('get_setting')) {
            try {
                helper('general');
            } catch (\Throwable $e) {
                log_message('error', 'Customer Support Email: general helper could not be loaded. ' . $e->getMessage());
            }
        }

        if (!function_exists('get_setting')) {
            return null;
        }

        try {
            $protocol = strtolower(trim((string) get_setting('email_protocol')));
            $host = trim((string) get_setting('email_smtp_host'));
            $user = trim((string) get_setting('email_smtp_user'));
            $storedPassword = (string) get_setting('email_smtp_pass');
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Email Settings Error: ' . $e->getMessage());
            return null;
        }

        if ($protocol !== 'smtp' || $host === '' || $user === '' || $storedPassword === '') {
            return null;
        }

        $password = $storedPassword;
        if (function_exists('decode_password')) {
            try {
                $decoded = decode_password($storedPassword, 'email_smtp_pass');
                if (is_string($decoded) && $decoded !== '') {
                    $password = $decoded;
                }
            } catch (\Throwable $e) {
                log_message('error', 'Customer Support Email Password Decode Error: ' . $e->getMessage());
            }
        }

        if (trim($password) === '') {
            return null;
        }

        $crypto = strtolower(trim((string) get_setting('email_smtp_security_type')));
        if ($crypto === '') {
            $crypto = 'tls';
        } elseif ($crypto === 'none') {
            $crypto = '';
        }

        $port = (int) get_setting('email_smtp_port');
        if ($port <= 0) {
            $port = $crypto === 'ssl' ? 465 : 587;
        }

        $fromEmail = trim((string) get_setting('email_sent_from_address'));
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $fromEmail = $user;
        }

        $isGmail = strpos(strtolower($host), 'gmail.') !== false;

        // Google displays app passwords in four groups. Pasting that display
        // value with spaces must produce the same 16-character credential.
        if ($isGmail) {
            $password = (string) preg_replace('/\s+/', '', $password);
        }

        // Gmail refuses a From header that is not the authenticated account or
        // one of its verified aliases, so the SMTP user wins there.
        if ($isGmail && strcasecmp($fromEmail, $user) !== 0) {
            $fromEmail = $user;
        }

        $fromName = trim((string) get_setting('email_sent_from_name'));
        if ($fromName === '') {
            $fromName = 'E-Factor Support';
        }

        $imapHost = $isGmail ? 'imap.gmail.com' : preg_replace('/^smtp[.-]/i', 'imap.', $host);

        $config = new \stdClass();
        $config->SMTPHost = $host;
        $config->SMTPPort = $port;
        $config->SMTPUser = $user;
        $config->SMTPPass = $password;
        $config->SMTPCrypto = $crypto;
        $config->SMTPTimeout = 30;
        $config->SMTPKeepAlive = false;
        $config->mailType = 'html';
        $config->charset = 'UTF-8';
        $config->wordWrap = true;
        $config->wrapChars = 76;
        $config->validate = false;
        $config->priority = 3;
        $config->CRLF = "\r\n";
        $config->newline = "\r\n";
        $config->BCCBatchMode = false;
        $config->BCCBatchSize = 200;
        $config->fromEmail = $fromEmail;
        $config->fromName = $fromName;
        $config->IMAPHost = (string) $imapHost;
        $config->IMAPPort = 993;
        $config->IMAPEncryption = 'ssl';
        $config->IMAPUser = $user;
        $config->IMAPPass = $password;
        $config->IMAPFolder = 'INBOX';

        $this->mailConfigSource = 'E-Factor mail settings (Settings > Email)';
        $this->contactEmailLoadError = '';

        return $config;
    }

    /**
     * Resolve the existing E-Factor mail configuration.
     *
     * The current installation keeps the SMTP configuration in
     * app/Config/Email.php. Older Customer Support builds expected a
     * Config\\ContactEmail class, so this loader supports both without
     * requiring the working application mail configuration to be moved.
     */
    protected function loadContactEmailConfig()
    {
        $errors = array();
        $configFiles = $this->getMailConfigFileCandidates();
        $existingFiles = array();

        /*
         * First use an explicitly known mail config class only when it is
         * already loaded and usable. Never enumerate or instantiate unrelated
         * Config classes: Customer Support has configs with private
         * constructors (for example CustomerSupport_Database), and those must
         * never participate in email configuration discovery.
         */
        foreach (array('Config\\ContactEmail', 'Config\\Email') as $className) {
            if (!class_exists($className, false)) {
                continue;
            }

            try {
                $candidate = $this->instantiateMailConfigClass($className);
                if ($this->isUsableMailConfig($candidate)) {
                    $this->mailConfigSource = $className;
                    return $candidate;
                }
            } catch (\Throwable $e) {
                $errors[] = $className . ': ' . $e->getMessage();
            }
        }

        foreach ($configFiles as $configFile) {
            if (!is_file($configFile)) {
                continue;
            }

            $existingFiles[] = $configFile;

            /*
             * Fast/safe path for the current E-Factor Email.php: read public
             * scalar config values directly. This does not execute arbitrary
             * application classes and never exposes SMTPPass.
             */
            try {
                $parsed = $this->parseMailConfigFile($configFile);
                if ($this->isUsableMailConfig($parsed)) {
                    $this->mailConfigSource = $configFile;
                    return $parsed;
                }
            } catch (\Throwable $e) {
                $errors[] = $configFile . ' [property reader]: ' . $e->getMessage();
            }

            /*
             * If values are expressions rather than simple literals, inspect
             * the source to determine exactly which class THIS file declares,
             * include it once, and instantiate only those classes. Do not scan
             * get_declared_classes(), because unrelated Config classes may have
             * private constructors.
             */
            $declaredByFile = $this->getConfigClassNamesDeclaredInFile($configFile);

            try {
                require_once $configFile;
            } catch (\Throwable $e) {
                $errors[] = $configFile . ' [include]: ' . $e->getMessage();
                continue;
            }

            foreach ($declaredByFile as $className) {
                if (!class_exists($className, false)) {
                    continue;
                }

                try {
                    $candidate = $this->instantiateMailConfigClass($className);
                    if ($this->isUsableMailConfig($candidate)) {
                        $this->mailConfigSource = $className . ' (' . $configFile . ')';
                        return $candidate;
                    }

                    $errors[] = $className . ': SMTPHost/SMTPUser/SMTPPass are not all configured.';
                } catch (\Throwable $e) {
                    $errors[] = $className . ': ' . $e->getMessage();
                }
            }

            if (empty($declaredByFile)) {
                $errors[] = $configFile . ': no Config class declaration was detected.';
            }
        }

        /*
         * Keep normal CodeIgniter resolution only as a final compatibility
         * path. It is limited to the two mail config names and never scans
         * unrelated Config classes.
         */
        foreach (array('ContactEmail', 'Email') as $configName) {
            try {
                $candidate = config($configName);
                if ($candidate && $this->isUsableMailConfig($candidate)) {
                    $this->mailConfigSource = 'Config\\' . $configName;
                    return $candidate;
                }
            } catch (\Throwable $e) {
                $errors[] = 'config(' . $configName . '): ' . $e->getMessage();
            }
        }

        $message = 'Support mail configuration could not be resolved from app/Config/Email.php.';

        if (empty($existingFiles)) {
            $message .= ' No matching Email.php/ContactEmail.php file was found.';
        } else {
            $message .= ' Found: ' . implode(', ', array_values(array_unique($existingFiles))) . '.';
        }

        if (!empty($errors)) {
            $message .= ' Loader errors: ' . implode(' | ', array_values(array_unique($errors)));
        }

        $this->contactEmailLoadError = $message;
        return null;
    }

    /**
     * Return only Config classes physically declared by one config file.
     *
     * token_get_all is used instead of regex/class enumeration so comments,
     * ::class usage, and unrelated already-loaded classes cannot pollute the
     * result. Compatible with PHP 7.4.
     */
    protected function getConfigClassNamesDeclaredInFile($configFile)
    {
        $source = @file_get_contents($configFile);
        if ($source === false || $source === '') {
            return array();
        }

        $tokens = token_get_all($source);
        $namespace = '';
        $classes = array();
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];

            if (is_array($token) && $token[0] === T_NAMESPACE) {
                $namespace = '';

                for ($j = $i + 1; $j < $count; $j++) {
                    $part = $tokens[$j];

                    if ($part === ';' || $part === '{') {
                        $i = $j;
                        break;
                    }

                    if (is_array($part)) {
                        if ($part[0] === T_STRING || $part[0] === T_NS_SEPARATOR) {
                            $namespace .= $part[1];
                        }
                    }
                }

                continue;
            }

            if (!is_array($token) || $token[0] !== T_CLASS) {
                continue;
            }

            /* Ignore anonymous classes: "new class { ... }". */
            $previousMeaningful = null;
            for ($p = $i - 1; $p >= 0; $p--) {
                $previous = $tokens[$p];
                if (is_array($previous)
                    && in_array($previous[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true)) {
                    continue;
                }
                $previousMeaningful = $previous;
                break;
            }

            if (is_array($previousMeaningful) && $previousMeaningful[0] === T_NEW) {
                continue;
            }

            for ($j = $i + 1; $j < $count; $j++) {
                $next = $tokens[$j];

                if (is_array($next)
                    && in_array($next[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true)) {
                    continue;
                }

                if (is_array($next) && $next[0] === T_STRING) {
                    $className = ($namespace !== '' ? $namespace . '\\' : '') . $next[1];
                    if (strpos($className, 'Config\\') === 0) {
                        $classes[] = $className;
                    }
                }

                break;
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * Instantiate one explicitly selected mail configuration class safely.
     */
    protected function instantiateMailConfigClass($className)
    {
        if (!class_exists($className, false)) {
            return null;
        }

        $reflection = new \ReflectionClass($className);
        if (!$reflection->isInstantiable()) {
            return null;
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null || $constructor->isPublic()) {
            return $reflection->newInstance();
        }

        /*
         * Config classes normally define their values as property defaults.
         * If a mail config happens to have a non-public constructor, reading
         * those defaults without invoking the constructor is sufficient for
         * SMTP/IMAP configuration and avoids access errors.
         */
        return $reflection->newInstanceWithoutConstructor();
    }

    /**
     * Return possible locations for the existing application email config.
     */
    protected function getMailConfigFileCandidates()
    {
        $files = array();

        if (defined('APPPATH')) {
            $appPath = rtrim((string) APPPATH, '/\\');
            $files[] = $appPath . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Email.php';
            $files[] = $appPath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'email.php';
            $files[] = $appPath . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'ContactEmail.php';
            $files[] = $appPath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'contactemail.php';
        }

        if (defined('ROOTPATH')) {
            $rootPath = rtrim((string) ROOTPATH, '/\\');
            $files[] = $rootPath . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Email.php';
            $files[] = $rootPath . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'email.php';
            $files[] = $rootPath . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'ContactEmail.php';
            $files[] = $rootPath . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'contactemail.php';
        }

        return array_values(array_unique($files));
    }

    /**
     * Read the simple public scalar properties used by the existing E-Factor
     * mail configuration without relying on the PHP class name matching the
     * Email.php filename. No value is logged or rendered by this method.
     */
    protected function parseMailConfigFile($configFile)
    {
        $source = @file_get_contents($configFile);
        if ($source === false || $source === '') {
            return null;
        }

        $wanted = array(
            'fromEmail', 'fromName', 'protocol',
            'SMTPHost', 'SMTPUser', 'SMTPPass', 'SMTPPort', 'SMTPTimeout',
            'SMTPKeepAlive', 'SMTPCrypto', 'mailType', 'charset', 'wordWrap',
            'wrapChars', 'validate', 'priority', 'CRLF', 'newline',
            'BCCBatchMode', 'BCCBatchSize',
            'IMAPHost', 'IMAPUser', 'IMAPPass', 'IMAPPort',
            'IMAPEncryption', 'IMAPFolder'
        );

        $values = array();

        /*
         * Supports both untyped PHP 7.4 properties and typed config
         * properties. Array-valued properties are intentionally ignored.
         */
        if (preg_match_all(
            '/public\\s+(?:(?:\\??[A-Za-z_\\\\][A-Za-z0-9_\\\\|?]*)\\s+)?\\$([A-Za-z_][A-Za-z0-9_]*)\\s*=\\s*(.*?);/s',
            $source,
            $matches,
            PREG_SET_ORDER
        )) {
            foreach ($matches as $match) {
                $name = isset($match[1]) ? (string) $match[1] : '';
                if ($name === '' || !in_array($name, $wanted, true)) {
                    continue;
                }

                $decoded = $this->decodeSimplePhpLiteral(isset($match[2]) ? $match[2] : '');
                if ($decoded['supported']) {
                    $values[$name] = $decoded['value'];
                }
            }
        }

        if (empty($values)) {
            return null;
        }

        $config = new \stdClass();
        foreach ($values as $name => $value) {
            $config->{$name} = $value;
        }

        return $config;
    }

    /**
     * Decode only simple literals. Never eval application configuration.
     */
    protected function decodeSimplePhpLiteral($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return array('supported' => false, 'value' => null);
        }

        $length = strlen($raw);
        if ($length >= 2 && $raw[0] === "'" && $raw[$length - 1] === "'") {
            $value = substr($raw, 1, -1);
            $value = str_replace(array('\\\\', "\\'"), array('\\', "'"), $value);
            return array('supported' => true, 'value' => $value);
        }

        if ($length >= 2 && $raw[0] === '"' && $raw[$length - 1] === '"') {
            return array('supported' => true, 'value' => stripcslashes(substr($raw, 1, -1)));
        }

        $lower = strtolower($raw);
        if ($lower === 'true') {
            return array('supported' => true, 'value' => true);
        }
        if ($lower === 'false') {
            return array('supported' => true, 'value' => false);
        }
        if ($lower === 'null') {
            return array('supported' => true, 'value' => null);
        }
        if (preg_match('/^-?\\d+$/', $raw)) {
            return array('supported' => true, 'value' => (int) $raw);
        }
        if (preg_match('/^-?(?:\\d+\\.\\d+|\\d+e[+-]?\\d+)$/i', $raw)) {
            return array('supported' => true, 'value' => (float) $raw);
        }

        return array('supported' => false, 'value' => null);
    }

    protected function isUsableMailConfig($config)
    {
        if (!is_object($config)) {
            return false;
        }

        $host = isset($config->SMTPHost) ? trim((string) $config->SMTPHost) : '';
        $user = isset($config->SMTPUser) ? trim((string) $config->SMTPUser) : '';
        $password = isset($config->SMTPPass) ? (string) $config->SMTPPass : '';

        return $host !== '' && $user !== '' && $password !== '';
    }

    protected function createMailer(array $mailbox)
    {
        $mailbox = $this->normalizeMailboxTransportInput($mailbox);

        $host = trim((string) (isset($mailbox['smtp_host']) ? $mailbox['smtp_host'] : ''));
        $user = trim((string) (isset($mailbox['smtp_username']) ? $mailbox['smtp_username'] : ''));
        if ($user === '') {
            $user = trim((string) (isset($mailbox['email_address']) ? $mailbox['email_address'] : ''));
        }
        $password = $this->resolveMailboxPassword($mailbox, 'smtp');

        $loopbackSink = !empty($mailbox['smtp_loopback_sink'])
            && ($host === '127.0.0.1' || strtolower($host) === 'localhost');
        if ($host === '' || $user === '' || ($password === '' && !$loopbackSink)) {
            throw new \RuntimeException('SMTP authentication failed. Configure SMTP host, username, and credential for this mailbox.');
        }
        if ($loopbackSink && $password === '') {
            $password = 'loopback-sink';
        }

        $crypto = strtolower(trim((string) (isset($mailbox['smtp_encryption']) ? $mailbox['smtp_encryption'] : 'tls')));
        if ($crypto === 'none') {
            $crypto = '';
        }

        $config = array(
            'protocol' => 'smtp',
            'SMTPHost' => $host,
            'SMTPUser' => $user,
            'SMTPPass' => $password,
            'SMTPPort' => isset($mailbox['smtp_port']) ? (int) $mailbox['smtp_port'] : 587,
            'SMTPTimeout' => 30,
            'SMTPKeepAlive' => false,
            'SMTPCrypto' => $crypto,
            'mailType' => 'html',
            'charset' => 'UTF-8',
            'wordWrap' => true,
            'wrapChars' => 76,
            'validate' => false,
            'priority' => 3,
            'CRLF' => "\r\n",
            'newline' => "\r\n",
            'BCCBatchMode' => false,
            'BCCBatchSize' => 200,
            'SMTPOptions' => array(
                'ssl' => array(
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                ),
            )
        );

        if ($loopbackSink) {
            $config['SMTPCrypto'] = '';
            $config['SMTPOptions'] = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ),
            );
        }

        $mailer = \Config\Services::email();
        $mailer->initialize($config);
        return $mailer;
    }

    /**
     * Send one already-rendered message. Returns only after the transport accepts it.
     *
     * @param array $mailbox
     * @param string $toEmail
     * @param string $subject
     * @param string $htmlBody
     * @param string $textBody
     * @return bool
     */
    public function deliverComposedMessage(array $mailbox, $toEmail, $subject, $htmlBody, $textBody)
    {
        $this->sendUsingMailbox($mailbox, $toEmail, (string) $subject, (string) $htmlBody, (string) $textBody);

        return true;
    }

    protected function buildImapMailboxString(array $mailbox)
    {
        $host = trim((string) (isset($mailbox['imap_host']) ? $mailbox['imap_host'] : ''));
        if ($host === '') {
            throw new \RuntimeException('IMAP host is required.');
        }

        $port = !empty($mailbox['imap_port']) ? (int) $mailbox['imap_port'] : 993;
        $encryption = strtolower(trim((string) (isset($mailbox['imap_encryption']) ? $mailbox['imap_encryption'] : 'ssl')));
        $folder = trim((string) (isset($mailbox['imap_folder']) ? $mailbox['imap_folder'] : 'INBOX'));
        if ($folder === '') {
            $folder = 'INBOX';
        }

        $flags = '/imap';
        if ($encryption === 'ssl') {
            $flags .= '/ssl';
        } elseif ($encryption === 'tls') {
            $flags .= '/tls';
        } else {
            $flags .= '/notls';
        }

        return '{' . $host . ':' . $port . $flags . '}' . $folder;
    }

    protected function getSystemMailbox($actorId = null)
    {
        return $this->bootstrapLegacyMailboxFromContactEmail($actorId);
    }

    protected function getSystemMailboxById($mailboxId)
    {
        return $this->model->getMailbox((int) $mailboxId);
    }

    protected function requireBrandMailbox($mailboxId)
    {
        $mailbox = $this->model->getMailbox((int) $mailboxId);
        if (!$mailbox) {
            throw new \RuntimeException('Mailbox was not found for the current support brand.');
        }
        return $mailbox;
    }

    /**
     * Resolve the brand-scoped mailbox used for SMTP transport.
     *
     * Outbound queue/ack rows store the message primary key in `id` and the
     * real mailbox key in `mailbox_id`. Send Test Email may pass a mailbox row
     * or a merged transport array.
     *
     * @param array $row
     * @return array
     */
    protected function resolveOutboundMailboxTransport(array $row)
    {
        $mailboxId = 0;
        if (!empty($row['mailbox_id'])) {
            $mailboxId = (int) $row['mailbox_id'];
        } elseif ($this->rowLooksLikeMailbox($row) && !empty($row['id'])) {
            $mailboxId = (int) $row['id'];
        }

        if ($mailboxId > 0) {
            $mailbox = $this->model->getMailbox($mailboxId);
            if ($mailbox) {
                return $mailbox;
            }
        }

        return $this->normalizeMailboxTransportInput($row);
    }

    /**
     * @param array $row
     * @return bool
     */
    protected function rowLooksLikeMailbox(array $row)
    {
        if (!empty($row['direction']) || !empty($row['to_email'])) {
            return false;
        }

        return isset($row['email_address'])
            || isset($row['imap_host'])
            || isset($row['imap_folder'])
            || isset($row['inbound_enabled'])
            || isset($row['outbound_enabled']);
    }

    /**
     * Normalize merged Send Test / queue rows into a mailbox-shaped transport array.
     *
     * @param array $row
     * @return array
     */
    protected function normalizeMailboxTransportInput(array $row)
    {
        if (empty($row['email_address'])) {
            if (!empty($row['mailbox_email'])) {
                $row['email_address'] = $row['mailbox_email'];
            } elseif (!empty($row['from_email'])) {
                $row['email_address'] = $row['from_email'];
            }
        }

        if (empty($row['display_name']) && !empty($row['mailbox_display_name'])) {
            $row['display_name'] = $row['mailbox_display_name'];
        }

        if ((empty($row['id']) || !$this->rowLooksLikeMailbox($row)) && !empty($row['mailbox_id'])) {
            $row['id'] = (int) $row['mailbox_id'];
        }

        return $row;
    }

    protected function resolveMailboxPassword(array $mailbox, $type = 'smtp')
    {
        $type = $type === 'imap' ? 'imap' : 'smtp';

        /*
         * Prefer mailbox_id. Message rows from getPendingOutbound expose em.id
         * as the message primary key — never treat that as the mailbox id.
         */
        $mailboxId = 0;
        if (!empty($mailbox['mailbox_id'])) {
            $mailboxId = (int) $mailbox['mailbox_id'];
        } elseif ($this->rowLooksLikeMailbox($mailbox) && !empty($mailbox['id'])) {
            $mailboxId = (int) $mailbox['id'];
        }

        try {
            $credentialService = new MailboxCredentialService();
            $row = $mailboxId > 0 ? $this->model->getCredentialRow($mailboxId) : null;
            if ($row) {
                $field = $type === 'imap' ? 'imap_secret_encrypted' : 'smtp_secret_encrypted';
                $encrypted = isset($row[$field]) ? (string) $row[$field] : '';
                if ($encrypted === '' && !empty($row['same_credential'])) {
                    $encrypted = isset($row['smtp_secret_encrypted'])
                        ? (string) $row['smtp_secret_encrypted']
                        : (isset($row['imap_secret_encrypted']) ? (string) $row['imap_secret_encrypted'] : '');
                }
                if ($encrypted !== '') {
                    $plain = $credentialService->decrypt($encrypted);
                    if ($plain !== '') {
                        $host = isset($mailbox['smtp_host']) ? (string) $mailbox['smtp_host'] : '';
                        if ($host !== '' && stripos($host, 'gmail') !== false) {
                            $plain = (string) preg_replace('/\s+/', '', $plain);
                        }
                        return $plain;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Mailbox Credential Resolve Error: ' . $e->getMessage());
        }

        $probe = $mailbox;
        if ($mailboxId > 0) {
            $full = $this->model->getMailbox($mailboxId);
            if ($full) {
                $probe = $full;
            }
        }

        if ($this->canUseLegacyContactEmailPassword($probe)) {
            return $this->getConfiguredImapPassword();
        }

        return '';
    }

    protected function assertSafeMailHost($host)
    {
        $host = strtolower(trim((string) $host));
        if ($host === '') {
            return;
        }
        if ($host === 'localhost' || substr($host, -6) === '.local' || $host === 'metadata.google.internal') {
            throw new \InvalidArgumentException('Mail server must be a public hostname.');
        }
        if (filter_var($host, FILTER_VALIDATE_IP)
            && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)
        ) {
            throw new \InvalidArgumentException('Mail server must be a public hostname.');
        }
    }

    protected function canUseLegacyContactEmailPassword(array $mailbox)
    {
        if (!$this->contactEmail) {
            return false;
        }

        $mailboxEmail = strtolower(trim((string) (isset($mailbox['email_address']) ? $mailbox['email_address'] : '')));
        $contactUser = strtolower(trim((string) (isset($this->contactEmail->SMTPUser) ? $this->contactEmail->SMTPUser : '')));
        if ($mailboxEmail === '' || $contactUser === '') {
            return false;
        }

        return strcasecmp($mailboxEmail, $contactUser) === 0;
    }

    protected function bootstrapLegacyMailboxFromContactEmail($actorId = null)
    {
        if (!$this->isReady() || !$this->contactEmail) {
            return null;
        }

        $existing = $this->model->getMailboxes();
        if (!empty($existing)) {
            return $existing[0];
        }

        return $this->model->ensureConfiguredMailbox(
            $this->getConfiguredTransport(),
            $actorId
        );
    }

    protected function enrichMailboxForUi(array $mailbox)
    {
        $mailbox['credential_configured'] = $this->model->hasStoredCredential((int) $mailbox['id'])
            || $this->canUseLegacyContactEmailPassword($mailbox);
        $mailbox['baseline_initialized'] = !empty($mailbox['baseline_initialized']) ? 1 : 0;
        $mailbox['provider'] = isset($mailbox['provider']) && $mailbox['provider'] !== ''
            ? $mailbox['provider']
            : 'custom';
        return $mailbox;
    }

    protected function sanitizeMailError($message)
    {
        $message = trim((string) $message);
        $message = preg_replace('/\b[A-Za-z0-9]{16}\b/', '[redacted]', $message);
        $message = preg_replace('/password[=:\s]+\S+/i', 'password=[redacted]', $message);
        $message = preg_replace('/pass[=:\s]+\S+/i', 'pass=[redacted]', $message);

        $lower = strtolower($message);
        if (strpos($lower, 'authentication') !== false || strpos($lower, 'login') !== false || strpos($lower, 'credentials') !== false) {
            return 'Authentication failed';
        }
        if (strpos($lower, 'timed out') !== false || strpos($lower, 'timeout') !== false) {
            return 'Connection timeout';
        }
        if (strpos($lower, 'tls') !== false || strpos($lower, 'ssl') !== false || strpos($lower, 'certificate') !== false) {
            return 'TLS/SSL error';
        }
        if (strpos($lower, 'folder') !== false || strpos($lower, 'mailbox') !== false) {
            return 'Cannot open mailbox folder';
        }

        if (strlen($message) > 180) {
            $message = substr($message, 0, 177) . '...';
        }
        return $message !== '' ? $message : 'Mail connection failed';
    }

    protected function getConfiguredTransport()
    {
        $cfg = $this->contactEmail;
        if (!$cfg) {
            throw new \RuntimeException(
                $this->contactEmailLoadError !== ''
                    ? $this->contactEmailLoadError
                    : 'Company support mail (Config\\ContactEmail) is not available.'
            );
        }

        $smtpHost = trim((string) (isset($cfg->SMTPHost) ? $cfg->SMTPHost : ''));
        $smtpUser = trim((string) (isset($cfg->SMTPUser) ? $cfg->SMTPUser : ''));
        $fromEmail = trim((string) (isset($cfg->fromEmail) ? $cfg->fromEmail : $smtpUser));
        $fromName = trim((string) (isset($cfg->fromName) ? $cfg->fromName : 'E-Factor Support'));

        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $fromEmail = $smtpUser;
        }
        if ($fromName === '') {
            $fromName = 'E-Factor Support';
        }

        $isGmail = $smtpHost !== '' && stripos($smtpHost, 'gmail.') !== false;
        if ($isGmail && strcasecmp($fromEmail, $smtpUser) !== 0) {
            $fromEmail = $smtpUser;
        }

        $imapHost = isset($cfg->IMAPHost) ? trim((string) $cfg->IMAPHost) : '';
        if ($imapHost === '' && $isGmail) {
            $imapHost = 'imap.gmail.com';
        }
        if ($imapHost === '') {
            $imapHost = 'imap.gmail.com';
        }

        $replyTo = isset($cfg->replyToEmail) ? trim((string) $cfg->replyToEmail) : '';
        if ($replyTo === '' || !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $replyTo = $fromEmail;
        }

        return array(
            'email_address' => strtolower($fromEmail),
            'display_name' => $fromName,
            'reply_to_email' => strtolower($replyTo),
            'smtp_host' => $smtpHost,
            'smtp_port' => isset($cfg->SMTPPort) ? (int) $cfg->SMTPPort : 587,
            'smtp_encryption' => isset($cfg->SMTPCrypto) ? (string) $cfg->SMTPCrypto : 'tls',
            'smtp_username' => $smtpUser,
            'imap_host' => $imapHost,
            'imap_port' => isset($cfg->IMAPPort) ? (int) $cfg->IMAPPort : 993,
            'imap_encryption' => isset($cfg->IMAPEncryption) ? (string) $cfg->IMAPEncryption : 'ssl',
            'imap_username' => isset($cfg->IMAPUser) && trim((string) $cfg->IMAPUser) !== ''
                ? trim((string) $cfg->IMAPUser)
                : $smtpUser,
            'imap_folder' => isset($cfg->IMAPFolder) && trim((string) $cfg->IMAPFolder) !== ''
                ? trim((string) $cfg->IMAPFolder)
                : 'INBOX'
        );
    }

    protected function getConfiguredImapPassword()
    {
        $cfg = $this->contactEmail;
        if (!$cfg) {
            return '';
        }

        if (isset($cfg->IMAPPass) && (string) $cfg->IMAPPass !== '') {
            return (string) $cfg->IMAPPass;
        }

        return isset($cfg->SMTPPass) ? (string) $cfg->SMTPPass : '';
    }
    protected function resolveSecret($environmentKey)
    {
        $environmentKey = trim((string) $environmentKey);
        if ($environmentKey === '') {
            return '';
        }

        $value = getenv($environmentKey);
        if ($value === false && isset($_ENV[$environmentKey])) {
            $value = $_ENV[$environmentKey];
        }
        if (($value === false || $value === null || $value === '') && isset($_SERVER[$environmentKey])) {
            $value = $_SERVER[$environmentKey];
        }

        return $value === false || $value === null ? '' : (string) $value;
    }

    protected function extractTicketNumber($subject)
    {
        if (preg_match($this->ticketNumberPattern(), (string) $subject, $matches)) {
            return strtoupper($matches[1]);
        }
        return null;
    }

    protected function stripTicketPrefix($subject)
    {
        $subject = preg_replace('/^\s*(re|fw|fwd)\s*:\s*/i', '', (string) $subject);
        $subject = preg_replace('/\[#?' . $this->ticketNumberBody() . '\]\s*/i', '', $subject);
        return trim((string) $subject);
    }

    /**
     * Legacy numeric tickets and Base36 tickets (TKT-YYYY-A plus at least 11 Base36 characters).
     * The match must be a whole reference, not a longer token or a truncated prefix.
     *
     * @return string
     */
    protected function ticketNumberPattern()
    {
        return '/(?<![A-Za-z0-9])(' . $this->ticketNumberBody() . ')(?![A-Za-z0-9-])/i';
    }

    /**
     * @return string
     */
    protected function ticketNumberBody()
    {
        return 'TKT-\d{4}-(?:A[0-9A-Z]{11,}|[0-9]+)';
    }

    protected function readImapMessage($stream, $uid, array $mailbox)
    {
        $sequence = imap_msgno($stream, (int) $uid);
        if ($sequence <= 0) {
            throw new \RuntimeException('Unable to resolve IMAP UID.');
        }

        $overviewRows = @imap_fetch_overview($stream, (string) $uid, FT_UID);
        $overview = is_array($overviewRows) && !empty($overviewRows) ? $overviewRows[0] : null;
        $header = @imap_headerinfo($stream, $sequence);
        $structure = @imap_fetchstructure($stream, $sequence);

        $fromEmail = '';
        $fromName = '';
        if ($header && !empty($header->from) && isset($header->from[0])) {
            $from = $header->from[0];
            $fromEmail = strtolower((isset($from->mailbox) ? $from->mailbox : '') . '@' . (isset($from->host) ? $from->host : ''));
            $fromName = isset($from->personal) ? $this->decodeMimeText($from->personal) : '';
        }

        $toEmail = '';
        if ($header && !empty($header->to) && isset($header->to[0])) {
            $to = $header->to[0];
            $toEmail = strtolower((isset($to->mailbox) ? $to->mailbox : '') . '@' . (isset($to->host) ? $to->host : ''));
        }

        $parts = array('text' => '', 'html' => '', 'attachments' => array());
        if ($structure) {
            $this->walkImapParts($stream, $sequence, $structure, '', $parts);
        }

        $text = trim($parts['text']);
        if ($text === '' && $parts['html'] !== '') {
            $text = trim(html_entity_decode(strip_tags($parts['html']), ENT_QUOTES, 'UTF-8'));
        }
        $text = $this->stripQuotedReply($text);

        $messageId = $overview && isset($overview->message_id) ? trim((string) $overview->message_id) : '';
        $inReplyTo = $overview && isset($overview->in_reply_to) ? trim((string) $overview->in_reply_to) : '';
        $references = '';
        if ($header && isset($header->references)) {
            $references = trim((string) $header->references);
        }

        return array(
            'message_id' => $messageId,
            'in_reply_to' => $inReplyTo,
            'references' => $references,
            'from_email' => $fromEmail,
            'from_name' => $fromName,
            'to_email' => $toEmail !== '' ? $toEmail : (isset($mailbox['email_address']) ? $mailbox['email_address'] : ''),
            'cc_email' => '',
            'subject' => $overview && isset($overview->subject) ? $this->decodeMimeText($overview->subject) : '',
            'body_text' => $text,
            'attachments' => $parts['attachments'],
            'received_at' => $overview && isset($overview->date) ? date('Y-m-d H:i:s', strtotime((string) $overview->date)) : date('Y-m-d H:i:s')
        );
    }

    protected function walkImapParts($stream, $sequence, $structure, $partNumber, array &$result)
    {
        if (isset($structure->parts) && is_array($structure->parts) && !empty($structure->parts)) {
            foreach ($structure->parts as $index => $part) {
                $child = $partNumber === '' ? (string) ($index + 1) : $partNumber . '.' . ($index + 1);
                $this->walkImapParts($stream, $sequence, $part, $child, $result);
            }
            return;
        }

        $fetchPart = $partNumber !== '' ? $partNumber : '1';
        $body = @imap_fetchbody($stream, $sequence, $fetchPart);
        if ($body === false && $partNumber === '') {
            $body = @imap_body($stream, $sequence);
        }
        $body = $this->decodePartBody((string) $body, isset($structure->encoding) ? (int) $structure->encoding : 0);

        $parameters = array();
        foreach (array('parameters', 'dparameters') as $property) {
            if (isset($structure->{$property}) && is_array($structure->{$property})) {
                foreach ($structure->{$property} as $param) {
                    if (isset($param->attribute) && isset($param->value)) {
                        $parameters[strtolower((string) $param->attribute)] = $this->decodeMimeText((string) $param->value);
                    }
                }
            }
        }

        $filename = '';
        if (!empty($parameters['filename'])) {
            $filename = $parameters['filename'];
        } elseif (!empty($parameters['name'])) {
            $filename = $parameters['name'];
        }

        $disposition = isset($structure->disposition) ? strtolower((string) $structure->disposition) : '';
        $isAttachment = $filename !== '' || $disposition === 'attachment';

        if ($isAttachment) {
            if ($filename === '') {
                $filename = 'email-attachment.bin';
            }
            $result['attachments'][] = array(
                'name' => $filename,
                'mime_type' => $this->mimeFromStructure($structure),
                'content' => $body
            );
            return;
        }

        $subtype = isset($structure->subtype) ? strtolower((string) $structure->subtype) : '';
        if ((int) $structure->type === 0 && $subtype === 'plain') {
            if ($result['text'] !== '') {
                $result['text'] .= "\n\n";
            }
            $result['text'] .= $this->convertPartCharset($body, $parameters);
        } elseif ((int) $structure->type === 0 && $subtype === 'html') {
            $result['html'] .= $this->convertPartCharset($body, $parameters);
        }
    }

    protected function decodePartBody($body, $encoding)
    {
        if ($encoding === 3) {
            return (string) base64_decode($body);
        }
        if ($encoding === 4) {
            return quoted_printable_decode($body);
        }
        return $body;
    }

    protected function convertPartCharset($body, array $parameters)
    {
        $charset = isset($parameters['charset']) ? strtoupper(trim((string) $parameters['charset'])) : 'UTF-8';
        if ($charset !== '' && $charset !== 'UTF-8' && function_exists('mb_convert_encoding')) {
            return mb_convert_encoding($body, 'UTF-8', $charset);
        }
        return $body;
    }

    protected function mimeFromStructure($structure)
    {
        $primary = array('text', 'multipart', 'message', 'application', 'audio', 'image', 'video', 'other');
        $type = isset($primary[(int) $structure->type]) ? $primary[(int) $structure->type] : 'application';
        $subtype = isset($structure->subtype) ? strtolower((string) $structure->subtype) : 'octet-stream';
        return $type . '/' . $subtype;
    }

    protected function decodeMimeText($text)
    {
        if (function_exists('iconv_mime_decode')) {
            $decoded = @iconv_mime_decode((string) $text, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
            if ($decoded !== false) {
                return $decoded;
            }
        }
        return (string) $text;
    }

    protected function stripQuotedReply($text)
    {
        $text = str_replace("\r\n", "\n", (string) $text);
        $patterns = array(
            '/\nOn .+wrote:\n/s',
            '/\nFrom:\s.+\nSent:\s.+\n/s',
            '/\n-----Original Message-----\n/s'
        );
        foreach ($patterns as $pattern) {
            $parts = preg_split($pattern, $text, 2);
            if (is_array($parts) && !empty($parts[0])) {
                $text = $parts[0];
            }
        }
        return trim($text);
    }

    /**
     * Queue a CSAT survey email through the existing outbound mailbox.
     *
     * Failures are returned, never thrown to the caller, so ticket resolution
     * and survey creation stay successful when SMTP/mail config is unavailable.
     *
     * @param string $ticketNumber
     * @param string $toEmail
     * @param string $subject
     * @param string $bodyText
     * @return array
     */
    /**
     * Build 17 internal notification email. Reuses the existing outbound queue.
     * Failure must never roll back the calling ticket/SLA/CSAT action.
     */
    public function queueInternalNotificationEmail($toEmail, $subject, $bodyText, $ticketNumber = '')
    {
        try {
            if (!$this->isReady()) {
                return array('success' => false, 'message' => 'Email channel is not ready.');
            }

            $toEmail = strtolower(trim((string) $toEmail));
            if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                return array('success' => false, 'message' => 'Recipient has no valid email.');
            }

            $mailbox = $this->model->getPrimaryOutboundMailbox();
            if (!$mailbox) {
                return array('success' => false, 'message' => 'No support mailbox is configured.');
            }

            $ticket = null;
            $ticketNumber = trim((string) $ticketNumber);
            if ($ticketNumber !== '') {
                $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
            }

            $messageId = $this->model->queueOutbound(array(
                'mailbox_id' => (int) $mailbox['id'],
                'ticket_id' => $ticket && !empty($ticket['internal_id']) ? (int) $ticket['internal_id'] : null,
                'ticket_number' => $ticketNumber !== '' ? $ticketNumber : null,
                'ticket_message_id' => null,
                'from_email' => (string) $mailbox['email_address'],
                'from_name' => isset($mailbox['display_name']) ? $mailbox['display_name'] : 'E-Factor Support',
                'to_email' => $toEmail,
                'subject' => '[Support] ' . trim((string) $subject),
                'body_text' => (string) $bodyText
            ));

            if ($messageId <= 0) {
                return array('success' => false, 'message' => 'Notification email could not be queued.');
            }

            return array(
                'success' => true,
                'email_message_id' => $messageId
            );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support notification outbound queue error: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Notification email could not be queued.');
        }
    }

    public function queueCsatSurveyEmail($ticketNumber, $toEmail, $subject, $bodyText)
    {
        try {
            if (!$this->isReady()) {
                return array('success' => false, 'message' => 'Email channel is not ready.');
            }

            $toEmail = strtolower(trim((string) $toEmail));
            if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                return array('success' => false, 'message' => 'Ticket has no valid customer email.');
            }

            $mailbox = $this->model->getPrimaryOutboundMailbox();
            if (!$mailbox) {
                return array('success' => false, 'message' => 'No support mailbox is configured.');
            }

            $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
            $messageId = $this->model->queueOutbound(array(
                'mailbox_id' => (int) $mailbox['id'],
                'ticket_id' => $ticket && !empty($ticket['internal_id']) ? (int) $ticket['internal_id'] : null,
                'ticket_number' => (string) $ticketNumber,
                'ticket_message_id' => null,
                'from_email' => (string) $mailbox['email_address'],
                'from_name' => isset($mailbox['display_name']) ? $mailbox['display_name'] : 'E-Factor Support',
                'to_email' => $toEmail,
                'subject' => trim((string) $subject),
                'body_text' => (string) $bodyText
            ));

            if ($messageId <= 0) {
                return array('success' => false, 'message' => 'CSAT email could not be queued.');
            }

            return array(
                'success' => true,
                'email_message_id' => $messageId
            );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support CSAT outbound queue error: ' . $e->getMessage());
            return array('success' => false, 'message' => 'CSAT email could not be queued.');
        }
    }

    protected function lastImapError()
    {
        if (!function_exists('imap_last_error')) {
            return 'Unknown IMAP error.';
        }
        $error = imap_last_error();
        return $error ? (string) $error : 'Unknown IMAP error.';
    }
}
