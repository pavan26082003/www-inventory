<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * EmailChannelModel
 *
 * Persistence for Build 11 Email Support Channel.
 * PHP 7.4.33 compatible.
 */
class EmailChannelModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_email_mailboxes';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    public function __construct()
    {
        parent::__construct();
    }

    protected function requireBrandId()
    {
        $brandId = BrandContext::current()->getBrandId();
        if ($brandId <= 0) {
            $brandId = (int) BrandContext::current()->getBrandId();
        }
        if ($brandId <= 0) {
            throw new \RuntimeException('No Customer Support brand is currently selected.');
        }
        return (int) $brandId;
    }

    public function isReady()
    {
        foreach (array('cs_email_mailboxes', 'cs_email_messages') as $table) {
            if (!$this->db->tableExists($table)) {
                return false;
            }
        }
        return true;
    }

    public function getMailboxes()
    {
        if (!$this->isReady()) {
            return array();
        }

        return $this->db
            ->table('cs_email_mailboxes')
            ->where('workspace_id', $this->requireWorkspaceId())
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * System-wide inbound worker discovery (CLI / background).
     * Not filtered by BrandContext; each row retains its own brand_id.
     *
     * @return array
     */
    public function getEligibleInboundMailboxes()
    {
        if (!$this->isReady()) {
            return array();
        }

        return $this->db
            ->table('cs_email_mailboxes')
            ->where('status', 'Active')
            ->where('inbound_enabled', 1)
            ->where('baseline_initialized', 1)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('workspace_id', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getMailbox($mailboxId)
    {
        $mailboxId = (int) $mailboxId;
        if ($mailboxId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db
            ->table('cs_email_mailboxes')
            ->where('id', $mailboxId)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function getPrimaryOutboundMailbox()
    {
        if (!$this->isReady()) {
            return null;
        }

        $row = $this->db
            ->table('cs_email_mailboxes')
            ->where('workspace_id', $this->requireWorkspaceId())
            ->where('status', 'Active')
            ->where('outbound_enabled', 1)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('is_default', 'DESC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Ensure the single E-Factor support mailbox row exists for the current
     * workspace. Transport credentials come from the existing application mail config; the DB
     * row keeps routing defaults, polling state and acknowledgement templates.
     * Existing operational settings are preserved.
     */
    public function ensureConfiguredMailbox(array $transport, $actorId = null)
    {
        if (!$this->isReady()) {
            return null;
        }

        $brandId = $this->requireBrandId();
        $emailAddress = strtolower(trim((string) (isset($transport['email_address']) ? $transport['email_address'] : '')));

        if ($emailAddress === '' || !filter_var($emailAddress, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('The existing application mail configuration must contain a valid support From email address.');
        }

        $builder = $this->db
            ->table('cs_email_mailboxes')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('deleted_at IS NULL', null, false);

        $existing = $builder
            ->groupStart()
                ->where('email_address', $emailAddress)
                ->orWhere('is_default', 1)
            ->groupEnd()
            ->orderBy('is_default', 'DESC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        $now = date('Y-m-d H:i:s');
        $payload = array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),
            'name' => !empty($existing['name']) ? $existing['name'] : 'E-Factor Support',
            'email_address' => $emailAddress,
            'display_name' => trim((string) (isset($transport['display_name']) ? $transport['display_name'] : 'E-Factor Support')),
            'status' => 'Active',
            'is_default' => 1,
            'inbound_enabled' => 1,
            'outbound_enabled' => 1,
            'imap_host' => trim((string) (isset($transport['imap_host']) ? $transport['imap_host'] : '')),
            'imap_port' => max(1, (int) (isset($transport['imap_port']) ? $transport['imap_port'] : 993)),
            'imap_encryption' => $this->normalizeEncryption(isset($transport['imap_encryption']) ? $transport['imap_encryption'] : 'ssl'),
            'imap_username' => trim((string) (isset($transport['imap_username']) ? $transport['imap_username'] : $emailAddress)),
            'imap_password_env' => '',
            'imap_folder' => trim((string) (isset($transport['imap_folder']) ? $transport['imap_folder'] : 'INBOX')),
            'smtp_host' => trim((string) (isset($transport['smtp_host']) ? $transport['smtp_host'] : '')),
            'smtp_port' => max(1, (int) (isset($transport['smtp_port']) ? $transport['smtp_port'] : 587)),
            'smtp_encryption' => $this->normalizeEncryption(isset($transport['smtp_encryption']) ? $transport['smtp_encryption'] : 'tls'),
            'smtp_username' => trim((string) (isset($transport['smtp_username']) ? $transport['smtp_username'] : $emailAddress)),
            'smtp_password_env' => '',
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        if ($payload['display_name'] === '') {
            $payload['display_name'] = 'E-Factor Support';
        }
        if ($payload['imap_folder'] === '') {
            $payload['imap_folder'] = 'INBOX';
        }

        // Keep exactly one default mailbox without deleting historical rows.
        $this->db
            ->table('cs_email_mailboxes')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->set(array('is_default' => 0, 'updated_at' => $now))
            ->update();

        if ($existing && !empty($existing['id'])) {
            /*
             * Sync transport host/user identity only. Do not clobber routing,
             * acknowledgement templates, baseline cursor, or enablement flags.
             */
            $sync = array(
                'email_address' => $payload['email_address'],
                'display_name' => $payload['display_name'],
                'imap_host' => $payload['imap_host'],
                'imap_port' => $payload['imap_port'],
                'imap_encryption' => $payload['imap_encryption'],
                'imap_username' => $payload['imap_username'],
                'imap_folder' => $payload['imap_folder'],
                'smtp_host' => $payload['smtp_host'],
                'smtp_port' => $payload['smtp_port'],
                'smtp_encryption' => $payload['smtp_encryption'],
                'smtp_username' => $payload['smtp_username'],
                'is_default' => 1,
                'updated_by_id' => $payload['updated_by_id'],
                'updated_at' => $now
            );

            $this->db
                ->table('cs_email_mailboxes')
                ->where('id', (int) $existing['id'])
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->update($sync);

            return $this->getMailbox((int) $existing['id']);
        }

        $payload['default_product_id'] = null;
        $payload['default_team_id'] = null;
        $payload['default_priority'] = 'Medium';
        $payload['assignment_rule'] = 'least_open';
        $payload['unknown_sender_policy'] = 'CreateCustomer';
        $payload['send_acknowledgement'] = 1;
        $payload['ack_subject_template'] = self::defaultAckSubjectTemplate();
        $payload['ack_body_template'] = self::defaultAckBodyTemplate();
        $payload['ack_signature_template'] = self::defaultAckSignatureTemplate();
        $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
        $payload['created_at'] = $now;

        $this->db->table('cs_email_mailboxes')->insert($payload);
        return $this->getMailbox((int) $this->db->insertID());
    }

    /**
     * Update only routing/acknowledgement settings. SMTP/IMAP identity and
     * credentials remain owned by the existing application mail configuration.
     */
    public function saveOperationalSettings($mailboxId, array $data, $actorId = null)
    {
        $mailboxId = (int) $mailboxId;
        $existing = $this->getMailbox($mailboxId);
        if (!$existing) {
            throw new \RuntimeException('Support mailbox was not found.');
        }

        $payload = array(
            'default_product_id' => !empty($data['default_product_id']) ? (int) $data['default_product_id'] : null,
            'default_team_id' => !empty($data['default_team_id']) ? (int) $data['default_team_id'] : null,
            'default_priority' => $this->normalizePriority(isset($data['default_priority']) ? $data['default_priority'] : 'Medium'),
            'assignment_rule' => $this->normalizeAssignmentRule(isset($data['assignment_rule']) ? $data['assignment_rule'] : 'least_open'),
            'unknown_sender_policy' => isset($data['unknown_sender_policy']) && $data['unknown_sender_policy'] === 'Reject'
                ? 'Reject'
                : 'CreateCustomer',
            'send_acknowledgement' => !empty($data['send_acknowledgement']) ? 1 : 0,
            'ack_subject_template' => $this->normalizeAckSubject(isset($data['ack_subject_template']) ? $data['ack_subject_template'] : ''),
            'ack_body_template' => $this->normalizeAckBody(isset($data['ack_body_template']) ? $data['ack_body_template'] : ''),
            'ack_signature_template' => $this->normalizeAckSignature(isset($data['ack_signature_template']) ? $data['ack_signature_template'] : ''),
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => date('Y-m-d H:i:s')
        );

        $this->db
            ->table('cs_email_mailboxes')
            ->where('id', $mailboxId)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->update($payload);

        return $this->getMailbox($mailboxId);
    }

    public function saveMailbox(array $data, $actorId = null, $mailboxId = null)
    {
        $now = date('Y-m-d H:i:s');
        $mailboxId = (int) $mailboxId;

        $payload = array(
            'workspace_id' => $this->requireWorkspaceId(),
            'name' => isset($data['name']) ? trim((string) $data['name']) : 'Support Mailbox',
            'email_address' => strtolower(trim((string) (isset($data['email_address']) ? $data['email_address'] : ''))),
            'display_name' => trim((string) (isset($data['display_name']) ? $data['display_name'] : 'E-Factor Support')),
            'status' => isset($data['status']) && $data['status'] === 'Inactive' ? 'Inactive' : 'Active',
            'is_default' => !empty($data['is_default']) ? 1 : 0,
            'inbound_enabled' => !empty($data['inbound_enabled']) ? 1 : 0,
            'outbound_enabled' => !empty($data['outbound_enabled']) ? 1 : 0,
            'imap_host' => trim((string) (isset($data['imap_host']) ? $data['imap_host'] : '')),
            'imap_port' => max(1, (int) (isset($data['imap_port']) ? $data['imap_port'] : 993)),
            'imap_encryption' => $this->normalizeEncryption(isset($data['imap_encryption']) ? $data['imap_encryption'] : 'ssl'),
            'imap_username' => trim((string) (isset($data['imap_username']) ? $data['imap_username'] : '')),
            'imap_password_env' => trim((string) (isset($data['imap_password_env']) ? $data['imap_password_env'] : 'CUSTOMER_SUPPORT_EMAIL_IMAP_PASSWORD')),
            'imap_folder' => trim((string) (isset($data['imap_folder']) ? $data['imap_folder'] : 'INBOX')),
            'smtp_host' => trim((string) (isset($data['smtp_host']) ? $data['smtp_host'] : '')),
            'smtp_port' => max(1, (int) (isset($data['smtp_port']) ? $data['smtp_port'] : 587)),
            'smtp_encryption' => $this->normalizeEncryption(isset($data['smtp_encryption']) ? $data['smtp_encryption'] : 'tls'),
            'smtp_username' => trim((string) (isset($data['smtp_username']) ? $data['smtp_username'] : '')),
            'smtp_password_env' => trim((string) (isset($data['smtp_password_env']) ? $data['smtp_password_env'] : 'CUSTOMER_SUPPORT_EMAIL_SMTP_PASSWORD')),
            'default_product_id' => !empty($data['default_product_id']) ? (int) $data['default_product_id'] : null,
            'default_team_id' => !empty($data['default_team_id']) ? (int) $data['default_team_id'] : null,
            'default_priority' => $this->normalizePriority(isset($data['default_priority']) ? $data['default_priority'] : 'Medium'),
            'assignment_rule' => $this->normalizeAssignmentRule(isset($data['assignment_rule']) ? $data['assignment_rule'] : 'least_open'),
            'unknown_sender_policy' => isset($data['unknown_sender_policy']) && $data['unknown_sender_policy'] === 'Reject'
                ? 'Reject'
                : 'CreateCustomer',
            'send_acknowledgement' => !empty($data['send_acknowledgement']) ? 1 : 0,
            'ack_subject_template' => $this->normalizeAckSubject(isset($data['ack_subject_template']) ? $data['ack_subject_template'] : ''),
            'ack_body_template' => $this->normalizeAckBody(isset($data['ack_body_template']) ? $data['ack_body_template'] : ''),
            'ack_signature_template' => $this->normalizeAckSignature(isset($data['ack_signature_template']) ? $data['ack_signature_template'] : ''),
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        if ($payload['email_address'] === '' || !filter_var($payload['email_address'], FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('A valid support mailbox email address is required.');
        }

        if ($payload['name'] === '') {
            throw new \InvalidArgumentException('Mailbox name is required.');
        }

        if ($payload['is_default']) {
            $this->db
                ->table('cs_email_mailboxes')
                ->where('workspace_id', $payload['workspace_id'])
                ->set(array('is_default' => 0, 'updated_at' => $now))
                ->update();
        }

        if ($mailboxId > 0) {
            $existing = $this->getMailbox($mailboxId);
            if (!$existing) {
                throw new \RuntimeException('Mailbox was not found.');
            }

            $this->db
                ->table('cs_email_mailboxes')
                ->where('id', $mailboxId)
                ->where('workspace_id', $payload['workspace_id'])
                ->update($payload);

            return $mailboxId;
        }

        $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
        $payload['created_at'] = $now;

        $this->db->table('cs_email_mailboxes')->insert($payload);
        return (int) $this->db->insertID();
    }

    protected function normalizeAckSubject($value)
    {
        $value = trim(str_replace(array("\r", "\n"), ' ', (string) $value));
        if ($value === '') {
            $value = self::defaultAckSubjectTemplate();
        }
        return function_exists('mb_substr') ? mb_substr($value, 0, 500, 'UTF-8') : substr($value, 0, 500);
    }

    protected function normalizeAckBody($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            $value = self::defaultAckBodyTemplate();
        }
        return $value;
    }

    protected function normalizeAckSignature($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            $value = self::defaultAckSignatureTemplate();
        }
        return $value;
    }

    /**
     * Company-wide acknowledgement subject used for every new email ticket.
     */
    public static function defaultAckSubjectTemplate()
    {
        return '[#{{ticket_number}}] We received your support request — {{ticket_issue}}';
    }

    /**
     * Company-wide acknowledgement body used for every customer.
     * Placeholders: customer_name, company_name, ticket_number, ticket_issue,
     * ticket_details, ticket_priority, ticket_status, ticket_raised_date, support_email.
     */
    public static function defaultAckBodyTemplate()
    {
        return "Dear {{customer_name}},\n\n"
            . "Thank you for contacting E-Factor Support.\n\n"
            . "We have received your request and created a support ticket. "
            . "Our team will review the details below and get back to you as soon as possible.\n\n"
            . "----------------------------------------\n"
            . "Ticket Summary\n"
            . "----------------------------------------\n"
            . "Ticket Number : {{ticket_number}}\n"
            . "Issue         : {{ticket_issue}}\n"
            . "Priority      : {{ticket_priority}}\n"
            . "Status        : {{ticket_status}}\n"
            . "Raised On     : {{ticket_raised_date}}\n"
            . "Customer      : {{customer_name}}\n"
            . "Company       : {{company_name}}\n\n"
            . "Ticket Details\n"
            . "----------------------------------------\n"
            . "{{ticket_details}}\n\n"
            . "----------------------------------------\n\n"
            . "Please keep this ticket number for your records. "
            . "You can reply directly to this email and your response will be added to the same ticket.\n\n"
            . "Thank you for choosing E-Factor.";
    }

    /**
     * Company-wide acknowledgement signature.
     */
    public static function defaultAckSignatureTemplate()
    {
        return "Warm regards,\nE-Factor Support\n{{support_email}}";
    }

    public function updateLastUid($mailboxId, $uid)
    {
        $this->db
            ->table('cs_email_mailboxes')
            ->where('id', (int) $mailboxId)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->update(array(
                'last_uid' => max(0, (int) $uid),
                'last_polled_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ));
    }

    public function messageExists($mailboxId, $providerMessageId)
    {
        $providerMessageId = trim((string) $providerMessageId);
        if ($providerMessageId === '') {
            return false;
        }

        return $this->db
            ->table('cs_email_messages')
            ->where('workspace_id', $this->requireWorkspaceId())
            ->where('mailbox_id', (int) $mailboxId)
            ->where('provider_message_id', $providerMessageId)
            ->countAllResults() > 0;
    }

    public function findTicketNumberByHeaderReferences($mailboxId, $inReplyTo, $references)
    {
        $ids = array();
        foreach (array($inReplyTo, $references) as $value) {
            if (preg_match_all('/<[^>]+>/', (string) $value, $matches)) {
                foreach ($matches[0] as $match) {
                    $ids[] = trim($match);
                }
            }
        }

        $ids = array_values(array_unique(array_filter($ids)));
        if (empty($ids)) {
            return null;
        }

        $row = $this->db
            ->table('cs_email_messages')
            ->select('ticket_number')
            ->where('workspace_id', $this->requireWorkspaceId())
            ->where('mailbox_id', (int) $mailboxId)
            ->whereIn('provider_message_id', $ids)
            ->where('ticket_number IS NOT NULL', null, false)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return $row && !empty($row['ticket_number']) ? (string) $row['ticket_number'] : null;
    }

    /**
     * Insert the inbound row before any ticket side effect.
     * A duplicate provider key returns the existing completed row.
     * A fresh in-flight claim is not treated as a completed duplicate.
     * Processing claims carry a lease so crashed workers can be reclaimed.
     *
     * @return array
     */
    public function claimInboundMessage(array $data)
    {
        $leaseSeconds = isset($data['lease_seconds']) ? max(30, (int) $data['lease_seconds']) : 300;
        $workerToken = isset($data['worker_token']) && trim((string) $data['worker_token']) !== ''
            ? trim((string) $data['worker_token'])
            : bin2hex(random_bytes(16));
        $now = date('Y-m-d H:i:s');
        $leaseExpires = date('Y-m-d H:i:s', time() + $leaseSeconds);

        $attempt = 0;
        while ($attempt < 2) {
            $attempt++;
            $payload = $data;
            $payload['direction'] = 'Inbound';
            $payload['status'] = 'Processing';
            $payload['ticket_id'] = null;
            $payload['ticket_number'] = null;
            $payload['ticket_message_id'] = null;
            $payload['error_message'] = null;
            $payload['worker_token'] = $workerToken;
            $payload['claimed_at'] = $now;
            $payload['lease_expires_at'] = $leaseExpires;
            $payload['attempt_count'] = 1;

            try {
                $id = $this->recordMessage($payload);
                return array(
                    'duplicate' => false,
                    'id' => (int) $id,
                    'worker_token' => $workerToken
                );
            } catch (\Throwable $e) {
                if (!$this->isDuplicateProviderMessageError($e)) {
                    throw $e;
                }

                $existing = $this->findMessageByProviderId(
                    isset($data['mailbox_id']) ? (int) $data['mailbox_id'] : 0,
                    isset($data['provider_message_id']) ? (string) $data['provider_message_id'] : ''
                );
                if (!$existing) {
                    throw $e;
                }

                if (isset($existing['status']) && $existing['status'] === 'Processing') {
                    $leaseExpired = false;
                    if (!empty($existing['lease_expires_at'])) {
                        $leaseExpired = strtotime((string) $existing['lease_expires_at']) < time();
                    } else {
                        $updatedAt = isset($existing['updated_at']) ? strtotime((string) $existing['updated_at']) : false;
                        $age = $updatedAt ? (time() - (int) $updatedAt) : 0;
                        $leaseExpired = $age >= $leaseSeconds;
                    }

                    if ($leaseExpired && $attempt === 1) {
                        $this->reclaimExpiredInboundClaim((int) $existing['id'], $workerToken, $leaseSeconds);
                        if ($this->db->affectedRows() > 0) {
                            return array(
                                'duplicate' => false,
                                'id' => (int) $existing['id'],
                                'worker_token' => $workerToken,
                                'reclaimed' => true
                            );
                        }
                        continue;
                    }

                    throw new \RuntimeException('Inbound email is already being processed.');
                }

                return array(
                    'duplicate' => true,
                    'id' => (int) $existing['id']
                );
            }
        }

        throw new \RuntimeException('Inbound email is already being processed.');
    }

    /**
     * Atomically reclaim an expired inbound Processing row.
     *
     * @param int $messageId
     * @param string $workerToken
     * @param int $leaseSeconds
     * @return void
     */
    protected function reclaimExpiredInboundClaim($messageId, $workerToken, $leaseSeconds)
    {
        $now = date('Y-m-d H:i:s');
        $leaseExpires = date('Y-m-d H:i:s', time() + max(30, (int) $leaseSeconds));

        $sql = 'UPDATE `cs_email_messages`
                SET `worker_token` = ?,
                    `claimed_at` = ?,
                    `lease_expires_at` = ?,
                    `attempt_count` = `attempt_count` + 1,
                    `error_message` = NULL,
                    `updated_at` = ?
                WHERE `id` = ?
                  AND `workspace_id` = ?
                  AND `status` = ?
                  AND (
                        `lease_expires_at` IS NULL
                     OR `lease_expires_at` < ?
                  )';

        $this->db->query($sql, array(
            $workerToken,
            $now,
            $leaseExpires,
            $now,
            (int) $messageId,
            $this->requireBrandId(),
            'Processing',
            $now
        ));
    }

    public function finalizeInboundClaim($messageId, array $data)
    {
        $status = isset($data['status']) ? (string) $data['status'] : 'Processed';
        $payload = array(
            'ticket_id' => !empty($data['ticket_id']) ? (int) $data['ticket_id'] : null,
            'ticket_number' => !empty($data['ticket_number']) ? (string) $data['ticket_number'] : null,
            'ticket_message_id' => !empty($data['ticket_message_id']) ? (int) $data['ticket_message_id'] : null,
            'status' => $status,
            'error_message' => isset($data['error_message']) ? (string) $data['error_message'] : null,
            'from_email' => isset($data['from_email'])
                ? strtolower(trim((string) $data['from_email']))
                : '',
            'subject' => isset($data['subject']) ? trim((string) $data['subject']) : '',
            'body_text' => isset($data['body_text']) ? (string) $data['body_text'] : '',
            'updated_at' => date('Y-m-d H:i:s')
        );
        if ($this->hasEmailMessageLeaseColumns()) {
            $payload['lease_expires_at'] = null;
            if ($status === 'Processed' || $status === 'Rejected') {
                $payload['worker_token'] = null;
            }
        }

        $updated = $this->db
            ->table('cs_email_messages')
            ->where('id', (int) $messageId)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->where('status', 'Processing')
            ->update($payload);

        if ($updated === false) {
            throw new \RuntimeException('Unable to finish the inbound email record.');
        }

        $affected = $this->db->affectedRows();
        if ($affected < 1) {
            throw new \RuntimeException('Inbound email claim was no longer open.');
        }

        return true;
    }

    public function releaseInboundClaim($messageId)
    {
        $this->db
            ->table('cs_email_messages')
            ->where('id', (int) $messageId)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->where('status', 'Processing')
            ->delete();
    }

    public function findMessageByProviderId($mailboxId, $providerMessageId)
    {
        $providerMessageId = trim((string) $providerMessageId);
        if ($providerMessageId === '') {
            return null;
        }

        $row = $this->db
            ->table('cs_email_messages')
            ->where('workspace_id', $this->requireWorkspaceId())
            ->where('mailbox_id', (int) $mailboxId)
            ->where('provider_message_id', $providerMessageId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    protected function isDuplicateProviderMessageError($error)
    {
        $codes = array();
        $messages = array();
        $current = $error;
        while ($current instanceof \Throwable) {
            $codes[] = (int) $current->getCode();
            $messages[] = (string) $current->getMessage();
            $current = $current->getPrevious();
        }

        $text = implode(' ', $messages);
        $isDuplicate = in_array(1062, $codes, true) || stripos($text, 'Duplicate entry') !== false;

        return $isDuplicate && stripos($text, 'uq_cs_email_message_provider') !== false;
    }

    public function recordMessage(array $data)
    {
        $payload = array(
            'workspace_id' => $this->requireWorkspaceId(),
            'mailbox_id' => (int) $data['mailbox_id'],
            'ticket_id' => !empty($data['ticket_id']) ? (int) $data['ticket_id'] : null,
            'ticket_number' => !empty($data['ticket_number']) ? (string) $data['ticket_number'] : null,
            'ticket_message_id' => !empty($data['ticket_message_id']) ? (int) $data['ticket_message_id'] : null,
            'direction' => isset($data['direction']) && $data['direction'] === 'Outbound' ? 'Outbound' : 'Inbound',
            'provider_message_id' => trim((string) (isset($data['provider_message_id']) ? $data['provider_message_id'] : '')),
            'in_reply_to' => trim((string) (isset($data['in_reply_to']) ? $data['in_reply_to'] : '')),
            'references_text' => trim((string) (isset($data['references_text']) ? $data['references_text'] : '')),
            'from_email' => strtolower(trim((string) (isset($data['from_email']) ? $data['from_email'] : ''))),
            'from_name' => trim((string) (isset($data['from_name']) ? $data['from_name'] : '')),
            'to_email' => strtolower(trim((string) (isset($data['to_email']) ? $data['to_email'] : ''))),
            'cc_email' => trim((string) (isset($data['cc_email']) ? $data['cc_email'] : '')),
            'subject' => trim((string) (isset($data['subject']) ? $data['subject'] : '')),
            'body_text' => isset($data['body_text']) ? (string) $data['body_text'] : '',
            'status' => isset($data['status']) ? (string) $data['status'] : 'Processed',
            'error_message' => isset($data['error_message']) ? (string) $data['error_message'] : null,
            'received_at' => !empty($data['received_at']) ? (string) $data['received_at'] : null,
            'sent_at' => !empty($data['sent_at']) ? (string) $data['sent_at'] : null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        );

        if (array_key_exists('imap_uid', $data) && $this->hasEmailMessageLeaseColumns()) {
            $payload['imap_uid'] = $data['imap_uid'] !== null && $data['imap_uid'] !== ''
                ? (int) $data['imap_uid']
                : null;
        }
        if (array_key_exists('worker_token', $data) && $this->hasEmailMessageLeaseColumns()) {
            $payload['worker_token'] = $data['worker_token'] !== null && $data['worker_token'] !== ''
                ? (string) $data['worker_token']
                : null;
        }
        if (array_key_exists('claimed_at', $data) && $this->hasEmailMessageLeaseColumns()) {
            $payload['claimed_at'] = !empty($data['claimed_at']) ? (string) $data['claimed_at'] : null;
        }
        if (array_key_exists('lease_expires_at', $data) && $this->hasEmailMessageLeaseColumns()) {
            $payload['lease_expires_at'] = !empty($data['lease_expires_at']) ? (string) $data['lease_expires_at'] : null;
        }
        if (array_key_exists('attempt_count', $data) && $this->hasEmailMessageLeaseColumns()) {
            $payload['attempt_count'] = max(0, (int) $data['attempt_count']);
        }

        /* Additive Build 27 column. Preserve historical rows that only have body_text. */
        if (array_key_exists('body_html', $data) && $this->hasEmailMessageBodyHtmlColumn()) {
            $payload['body_html'] = $data['body_html'] !== null && $data['body_html'] !== ''
                ? (string) $data['body_html']
                : null;
        }

        $inserted = $this->db->table('cs_email_messages')->insert($payload);
        $error = $this->db->error();
        $code = isset($error['code']) ? (int) $error['code'] : 0;
        if ($inserted === false || $code !== 0) {
            $message = isset($error['message']) && $error['message'] !== ''
                ? (string) $error['message']
                : 'Unable to store the email message.';
            throw new \RuntimeException($message, $code);
        }

        return (int) $this->db->insertID();
    }

    public function queueOutbound(array $data)
    {
        $data['direction'] = 'Outbound';
        $data['status'] = 'Queued';
        if (empty($data['provider_message_id'])) {
            $data['provider_message_id'] = '<cs-' . bin2hex(random_bytes(12)) . '@efactor.local>';
        }
        return $this->recordMessage($data);
    }

    public function getPendingOutbound($limit = 25)
    {
        return $this->db
            ->table('cs_email_messages em')
            ->select('em.*, mb.email_address AS mailbox_email, mb.display_name AS mailbox_display_name, mb.smtp_host, mb.smtp_port, mb.smtp_encryption, mb.smtp_username, mb.smtp_password_env')
            ->join('cs_email_mailboxes mb', 'mb.id = em.mailbox_id AND mb.deleted_at IS NULL', 'inner')
            ->where('em.workspace_id', $this->requireWorkspaceId())
            ->where('em.direction', 'Outbound')
            ->groupStart()
                ->where('em.status', 'Queued')
                ->orGroupStart()
                    ->where('em.status', 'Retry')
                    ->where('em.updated_at <= DATE_SUB(NOW(), INTERVAL (CASE WHEN em.attempt_count <= 1 THEN 5 WHEN em.attempt_count = 2 THEN 15 ELSE 60 END) MINUTE)', null, false)
                ->groupEnd()
            ->groupEnd()
            ->orderBy('em.id', 'ASC')
            ->limit(max(1, min(100, (int) $limit)))
            ->get()
            ->getResultArray();
    }

    public function markOutbound($id, $status, $errorMessage = null)
    {
        $payload = array(
            'status' => (string) $status,
            'updated_at' => date('Y-m-d H:i:s')
        );

        if ($status === 'Sent') {
            $payload['sent_at'] = date('Y-m-d H:i:s');
            $payload['error_message'] = null;
        } else {
            $payload['error_message'] = $errorMessage !== null ? (string) $errorMessage : null;
            if ($status === 'Failed' || $status === 'Queued' || $status === 'Retry' || $status === 'Sending') {
                /* Keep prior sent_at only for historical Sent rows; clear for failed/retrying. */
                if ($status === 'Failed' || $status === 'Queued' || $status === 'Retry') {
                    $payload['sent_at'] = null;
                }
            }
        }

        $this->db
            ->table('cs_email_messages')
            ->where('id', (int) $id)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->update($payload);
    }

    /**
     * Atomically claim one outbound message for Send Now / Retry / queue worker.
     * Returns true only when this request won the claim.
     * Also reclaims expired Sending leases from crashed workers.
     *
     * @param int $messageId
     * @param int $leaseSeconds
     * @return bool
     */
    public function claimOutboundMessageForSend($messageId, $leaseSeconds = 300)
    {
        $messageId = (int) $messageId;
        if ($messageId <= 0 || !$this->isReady()) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $leaseExpires = date('Y-m-d H:i:s', time() + max(30, (int) $leaseSeconds));
        $token = bin2hex(random_bytes(16));
        $brandId = $this->requireBrandId();

        $builder = $this->db
            ->table('cs_email_messages')
            ->set('status', 'Sending')
            ->set('error_message', null)
            ->set('updated_at', $now)
            ->set('attempt_count', 'attempt_count + 1', false);
        if ($this->hasEmailMessageLeaseColumns()) {
            $builder
                ->set('worker_token', $token)
                ->set('claimed_at', $now)
                ->set('lease_expires_at', $leaseExpires);
        }

        $builder
            ->where('id', $messageId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('direction', 'Outbound')
            ->whereIn('status', array('Queued', 'Failed', 'Retry'))
            ->update();

        if ($this->db->affectedRows() > 0) {
            return true;
        }

        if (!$this->hasEmailMessageLeaseColumns()) {
            return false;
        }

        /* Reclaim stuck Sending rows whose lease has expired. */
        $sql = 'UPDATE `cs_email_messages`
                SET `status` = ?,
                    `worker_token` = ?,
                    `claimed_at` = ?,
                    `lease_expires_at` = ?,
                    `attempt_count` = `attempt_count` + 1,
                    `error_message` = NULL,
                    `updated_at` = ?
                WHERE `id` = ?
                  AND `workspace_id` = ?
                  AND `direction` = ?
                  AND `status` = ?
                  AND `lease_expires_at` IS NOT NULL
                  AND `lease_expires_at` < ?';

        $this->db->query($sql, array(
            'Sending',
            $token,
            $now,
            $leaseExpires,
            $now,
            $messageId,
            $brandId,
            'Outbound',
            'Sending',
            $now
        ));

        return $this->db->affectedRows() > 0;
    }

    /**
     * @return bool
     */
    protected function hasEmailMessageLeaseColumns()
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        try {
            $cached = $this->db->fieldExists('worker_token', 'cs_email_messages')
                && $this->db->fieldExists('lease_expires_at', 'cs_email_messages');
        } catch (\Throwable $e) {
            $cached = false;
        }

        return $cached;
    }

    /**
     * Load one outbound message with mailbox SMTP transport fields for sending.
     *
     * @param int $messageId
     * @return array|null
     */
    public function getOutboundMessageForSend($messageId)
    {
        $messageId = (int) $messageId;
        if ($messageId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db
            ->table('cs_email_messages em')
            ->select(
                'em.*, mb.email_address AS mailbox_email, mb.display_name AS mailbox_display_name, '
                . 'mb.smtp_host, mb.smtp_port, mb.smtp_encryption, mb.smtp_username, mb.smtp_password_env, '
                . 'mb.status AS mailbox_status, mb.outbound_enabled AS mailbox_outbound_enabled'
            )
            ->join('cs_email_mailboxes mb', 'mb.id = em.mailbox_id AND mb.deleted_at IS NULL', 'left')
            ->where('em.id', $messageId)
            ->where('em.workspace_id', $this->requireWorkspaceId())
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function getRecentMessages($limit = 50)
    {
        return $this->listMessages(array(), $limit, 0);
    }

    /**
     * Brand-scoped activity page. Does not load message bodies beyond the selected columns.
     *
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function listMessages(array $filters, $limit = 25, $offset = 0)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db
            ->table('cs_email_messages em')
            ->select(
                'em.id, em.mailbox_id, em.ticket_number, em.direction, em.from_email, em.to_email, '
                . 'em.subject, em.status, em.error_message, em.attempt_count, em.created_at, mb.name AS mailbox_name'
            )
            ->join('cs_email_mailboxes mb', 'mb.id = em.mailbox_id', 'left')
            ->where('em.workspace_id', $this->requireWorkspaceId());
        $this->applyActivityFilters($builder, $filters);
        $builder->orderBy('em.id', 'DESC');
        $builder->limit(max(1, min(100, (int) $limit)), max(0, (int) $offset));

        return $builder->get()->getResultArray();
    }

    /**
     * @param array $filters
     * @return int
     */
    public function countMessages(array $filters)
    {
        if (!$this->isReady()) {
            return 0;
        }

        $builder = $this->db
            ->table('cs_email_messages em')
            ->where('em.workspace_id', $this->requireWorkspaceId());
        $this->applyActivityFilters($builder, $filters);

        return (int) $builder->countAllResults();
    }

    /**
     * @param object $builder
     * @param array $filters
     */
    protected function applyActivityFilters($builder, array $filters)
    {
        $direction = isset($filters['direction']) ? (string) $filters['direction'] : '';
        if (in_array($direction, array('Inbound', 'Outbound'), true)) {
            $builder->where('em.direction', $direction);
        }

        $status = isset($filters['status']) ? (string) $filters['status'] : '';
        if (in_array($status, array('Processed', 'Sent', 'Failed', 'Queued', 'Retry', 'Processing'), true)) {
            $builder->where('em.status', $status);
        }

        $mailboxId = isset($filters['mailbox_id']) ? (int) $filters['mailbox_id'] : 0;
        if ($mailboxId > 0) {
            $builder->where('em.mailbox_id', $mailboxId);
        }

        $from = isset($filters['from']) ? trim((string) $filters['from']) : '';
        if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $builder->where('em.created_at >=', $from . ' 00:00:00');
        }
        $to = isset($filters['to']) ? trim((string) $filters['to']) : '';
        if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $builder->where('em.created_at <=', $to . ' 23:59:59');
        }

        $q = isset($filters['q']) ? trim((string) $filters['q']) : '';
        if ($q !== '') {
            $builder->groupStart()
                ->like('em.subject', $q)
                ->orLike('em.ticket_number', $q)
                ->orLike('em.from_email', $q)
                ->orLike('em.to_email', $q)
                ->groupEnd();
        }
    }

    /**
     * Brand-scoped email activity message lookup.
     *
     * @param int $messageId
     * @return array|null
     */
    public function getMessageById($messageId)
    {
        $messageId = (int) $messageId;
        if ($messageId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db
            ->table('cs_email_messages em')
            ->select(
                'em.id, em.workspace_id, em.mailbox_id, em.ticket_id, em.ticket_number, em.ticket_message_id, '
                . 'em.direction, em.provider_message_id, em.in_reply_to, em.from_email, em.from_name, '
                . 'em.to_email, em.cc_email, em.subject, em.body_text, em.body_html, em.status, '
                . 'em.error_message, em.received_at, em.sent_at, em.created_at, em.updated_at, '
                . 'mb.name AS mailbox_name, mb.email_address AS mailbox_email, mb.display_name AS mailbox_display_name'
            )
            ->join('cs_email_mailboxes mb', 'mb.id = em.mailbox_id', 'left')
            ->where('em.id', $messageId)
            ->where('em.workspace_id', $this->requireWorkspaceId())
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function getStats()
    {
        if (!$this->isReady()) {
            return array('mailboxes' => 0, 'queued' => 0, 'failed' => 0, 'inbound_today' => 0);
        }

        $brandId = $this->requireBrandId();

        $base = function () use ($brandId) {
            return $this->db
                ->table('cs_email_messages')
                ->where('workspace_id', $this->resolveWorkspaceId($brandId));
        };

        $mailboxes = $this->db
            ->table('cs_email_mailboxes')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('status', 'Active')
            ->where('deleted_at IS NULL', null, false)
            ->countAllResults();

        $since = date('Y-m-d H:i:s', strtotime('-7 days'));
        $inbound7 = $base()->where('direction', 'Inbound')->where('created_at >=', $since)->countAllResults();
        $outbound7 = $base()->where('direction', 'Outbound')->where('created_at >=', $since)->countAllResults();
        $queuedRow = $this->db
            ->table('cs_email_messages')
            ->select('COUNT(*) AS queued_count, MIN(created_at) AS oldest_queued, SUM(CASE WHEN attempt_count = 0 THEN 1 ELSE 0 END) AS unattempted', false)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('direction', 'Outbound')
            ->whereIn('status', array('Queued', 'Retry'))
            ->get()
            ->getRowArray();
        $sent7 = $base()->where('direction', 'Outbound')->where('status', 'Sent')->where('created_at >=', $since)->countAllResults();
        $failed7 = $base()->where('direction', 'Outbound')->where('status', 'Failed')->where('created_at >=', $since)->countAllResults();
        $pending7 = $base()->where('direction', 'Outbound')->whereIn('status', array('Queued', 'Retry', 'Processing'))->where('created_at >=', $since)->countAllResults();
        $settled = $sent7 + $failed7;

        return array(
            'mailboxes' => $mailboxes,
            'queued' => $base()->where('direction', 'Outbound')->whereIn('status', array('Queued', 'Retry'))->countAllResults(),
            'failed' => $base()->where('status', 'Failed')->countAllResults(),
            'inbound_today' => $base()->where('direction', 'Inbound')->where('created_at >=', date('Y-m-d 00:00:00'))->countAllResults(),
            'inbound_7d' => $inbound7,
            'outbound_7d' => $outbound7,
            'outbound_sent_7d' => $sent7,
            'outbound_failed_7d' => $failed7,
            'outbound_pending_7d' => $pending7,
            'queued_oldest' => $queuedRow && !empty($queuedRow['oldest_queued']) ? $queuedRow['oldest_queued'] : '',
            'queued_unattempted' => $queuedRow && isset($queuedRow['unattempted']) ? (int) $queuedRow['unattempted'] : 0,
            'delivery_success' => $settled > 0 ? round(($sent7 / $settled) * 100, 1) : null
        );
    }

    protected function normalizeEncryption($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, array('ssl', 'tls', 'none'), true) ? $value : 'none';
    }

    protected function normalizePriority($value)
    {
        $value = ucfirst(strtolower(trim((string) $value)));
        return in_array($value, array('Critical', 'High', 'Medium', 'Low'), true) ? $value : 'Medium';
    }

    protected function normalizeAssignmentRule($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, array('least_open', 'round_robin', 'expertise'), true) ? $value : 'least_open';
    }

    public function normalizeProvider($value)
    {
        $value = strtolower(trim((string) $value));
        if ($value === 'microsoft' || $value === 'o365' || $value === 'office365') {
            $value = 'microsoft365';
        }
        return in_array($value, array('gmail', 'microsoft365', 'custom'), true) ? $value : 'custom';
    }

    /**
     * Provider SMTP/IMAP presets. Microsoft 365 uses basic/app-password host values;
     * OAuth is future work and is not claimed as supported here.
     *
     * @param string $provider
     * @return array
     */
    public function providerPreset($provider)
    {
        $provider = $this->normalizeProvider($provider);
        if ($provider === 'gmail') {
            return array(
                'provider' => 'gmail',
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
                'smtp_encryption' => 'tls',
                'imap_host' => 'imap.gmail.com',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'imap_folder' => 'INBOX'
            );
        }
        if ($provider === 'microsoft365') {
            return array(
                'provider' => 'microsoft365',
                'smtp_host' => 'smtp.office365.com',
                'smtp_port' => 587,
                'smtp_encryption' => 'tls',
                'imap_host' => 'outlook.office365.com',
                'imap_port' => 993,
                'imap_encryption' => 'ssl',
                'imap_folder' => 'INBOX',
                'auth_note' => 'Microsoft 365 may require OAuth in many tenants. App-password / basic auth is only used when your Microsoft tenant still allows it.'
            );
        }
        return array(
            'provider' => 'custom',
            'smtp_host' => '',
            'smtp_port' => 587,
            'smtp_encryption' => 'tls',
            'imap_host' => '',
            'imap_port' => 993,
            'imap_encryption' => 'ssl',
            'imap_folder' => 'INBOX'
        );
    }

    public function credentialsTableReady()
    {
        return $this->db->tableExists('cs_email_mailbox_credentials');
    }

    public function eventsTableReady()
    {
        return $this->db->tableExists('cs_email_mailbox_events');
    }

    public function getCredentialRow($mailboxId)
    {
        if (!$this->credentialsTableReady()) {
            return null;
        }

        $mailboxId = (int) $mailboxId;
        if ($mailboxId <= 0) {
            return null;
        }

        $row = $this->db
            ->table('cs_email_mailbox_credentials')
            ->where('mailbox_id', $mailboxId)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function saveCredentialSecrets($mailboxId, array $secrets, $actorId = null)
    {
        if (!$this->credentialsTableReady()) {
            throw new \RuntimeException('Mailbox credential storage is not installed. Run build_26_brand_mailbox_onboarding.sql.');
        }

        $mailbox = $this->getMailbox($mailboxId);
        if (!$mailbox) {
            throw new \RuntimeException('Mailbox was not found.');
        }

        $now = date('Y-m-d H:i:s');
        $existing = $this->getCredentialRow($mailboxId);
        $payload = array(
            'mailbox_id' => (int) $mailboxId,
            'workspace_id' => $this->requireWorkspaceId(),
            'auth_type' => isset($secrets['auth_type']) ? trim((string) $secrets['auth_type']) : 'app_password',
            'same_credential' => !empty($secrets['same_credential']) ? 1 : 0,
            'updated_at' => $now
        );

        if (array_key_exists('smtp_secret_encrypted', $secrets)) {
            $payload['smtp_secret_encrypted'] = $secrets['smtp_secret_encrypted'];
        }
        if (array_key_exists('imap_secret_encrypted', $secrets)) {
            $payload['imap_secret_encrypted'] = $secrets['imap_secret_encrypted'];
        }

        if ($existing) {
            $this->db
                ->table('cs_email_mailbox_credentials')
                ->where('id', (int) $existing['id'])
                ->where('workspace_id', $this->requireWorkspaceId())
                ->update($payload);
        } else {
            $payload['created_at'] = $now;
            if (!isset($payload['smtp_secret_encrypted'])) {
                $payload['smtp_secret_encrypted'] = null;
            }
            if (!isset($payload['imap_secret_encrypted'])) {
                $payload['imap_secret_encrypted'] = null;
            }
            $this->db->table('cs_email_mailbox_credentials')->insert($payload);
        }

        return $this->getCredentialRow($mailboxId);
    }

    public function hasStoredCredential($mailboxId)
    {
        $row = $this->getCredentialRow($mailboxId);
        if (!$row) {
            return false;
        }
        $smtp = isset($row['smtp_secret_encrypted']) ? trim((string) $row['smtp_secret_encrypted']) : '';
        $imap = isset($row['imap_secret_encrypted']) ? trim((string) $row['imap_secret_encrypted']) : '';
        return $smtp !== '' || $imap !== '';
    }

    public function recordMailboxEvent($mailboxId, $eventType, $message, $actorId = null)
    {
        if (!$this->eventsTableReady()) {
            return;
        }

        $mailbox = $this->getMailbox($mailboxId);
        if (!$mailbox) {
            return;
        }

        $this->db->table('cs_email_mailbox_events')->insert(array(
            'workspace_id' => $this->requireWorkspaceId(),
            'mailbox_id' => (int) $mailboxId,
            'event_type' => substr(trim((string) $eventType), 0, 64),
            'actor_id' => $actorId !== null ? (string) $actorId : null,
            'message' => substr(trim((string) $message), 0, 500),
            'created_at' => date('Y-m-d H:i:s')
        ));
    }

    public function setDefaultMailbox($mailboxId, $actorId = null)
    {
        $mailbox = $this->getMailbox($mailboxId);
        if (!$mailbox) {
            throw new \RuntimeException('Mailbox was not found.');
        }
        if (isset($mailbox['status']) && $mailbox['status'] !== 'Active') {
            throw new \RuntimeException('Only an Active mailbox can be set as default.');
        }

        $brandId = $this->requireBrandId();
        $now = date('Y-m-d H:i:s');

        $this->db->transStart();
        $this->db
            ->table('cs_email_mailboxes')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('deleted_at IS NULL', null, false)
            ->set(array('is_default' => 0, 'updated_at' => $now))
            ->update();

        $this->db
            ->table('cs_email_mailboxes')
            ->where('id', (int) $mailboxId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->update(array(
                'is_default' => 1,
                'updated_by_id' => $actorId !== null ? (string) $actorId : null,
                'updated_at' => $now
            ));
        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            throw new \RuntimeException('Unable to update the default mailbox.');
        }

        $this->recordMailboxEvent($mailboxId, 'default_changed', 'Default support mailbox changed.', $actorId);
        return $this->getMailbox($mailboxId);
    }

    public function deactivateMailbox($mailboxId, $actorId = null)
    {
        $mailbox = $this->getMailbox($mailboxId);
        if (!$mailbox) {
            throw new \RuntimeException('Mailbox was not found.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db
            ->table('cs_email_mailboxes')
            ->where('id', (int) $mailboxId)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->update(array(
                'status' => 'Inactive',
                'inbound_enabled' => 0,
                'outbound_enabled' => 0,
                'is_default' => 0,
                'updated_by_id' => $actorId !== null ? (string) $actorId : null,
                'updated_at' => $now
            ));

        $this->recordMailboxEvent($mailboxId, 'deactivated', 'Support mailbox deactivated.', $actorId);
        return $this->getMailbox($mailboxId);
    }

    public function activateMailbox($mailboxId, $actorId = null)
    {
        $mailbox = $this->getMailbox($mailboxId);
        if (!$mailbox) {
            throw new \RuntimeException('Mailbox was not found.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db
            ->table('cs_email_mailboxes')
            ->where('id', (int) $mailboxId)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->update(array(
                'status' => 'Active',
                'inbound_enabled' => 1,
                'outbound_enabled' => 1,
                'updated_by_id' => $actorId !== null ? (string) $actorId : null,
                'updated_at' => $now
            ));

        $this->recordMailboxEvent($mailboxId, 'activated', 'Support mailbox activated. Inbox baseline was not changed.', $actorId);
        return $this->getMailbox($mailboxId);
    }

    public function markBaselineInitialized($mailboxId, $uid, $actorId = null)
    {
        $mailbox = $this->getMailbox($mailboxId);
        if (!$mailbox) {
            throw new \RuntimeException('Mailbox was not found.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db
            ->table('cs_email_mailboxes')
            ->where('id', (int) $mailboxId)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->update(array(
                'last_uid' => max(0, (int) $uid),
                'baseline_initialized' => 1,
                'baseline_initialized_at' => $now,
                'last_polled_at' => $now,
                'updated_by_id' => $actorId !== null ? (string) $actorId : null,
                'updated_at' => $now
            ));

        $this->recordMailboxEvent(
            $mailboxId,
            'baseline_initialized',
            'Inbox baseline initialized at UID ' . (int) $uid . '.',
            $actorId
        );

        return $this->getMailbox($mailboxId);
    }

    public function markConnectionVerified($mailboxId, $actorId = null)
    {
        $mailbox = $this->getMailbox($mailboxId);
        if (!$mailbox) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $this->db
            ->table('cs_email_mailboxes')
            ->where('id', (int) $mailboxId)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->update(array(
                'connection_verified_at' => $now,
                'updated_at' => $now,
                'updated_by_id' => $actorId !== null ? (string) $actorId : null
            ));

        return $this->getMailbox($mailboxId);
    }

    /**
     * Connect or update a brand-scoped support mailbox (transport + enablement).
     * Passwords are stored separately via saveCredentialSecrets().
     *
     * @param array $data
     * @param string|null $actorId
     * @param int|null $mailboxId
     * @return array
     */
    public function connectMailbox(array $data, $actorId = null, $mailboxId = null)
    {
        $brandId = $this->requireBrandId();
        $now = date('Y-m-d H:i:s');
        $mailboxId = (int) $mailboxId;
        $provider = $this->normalizeProvider(isset($data['provider']) ? $data['provider'] : 'custom');
        $preset = $this->providerPreset($provider);

        $email = strtolower(trim((string) (isset($data['email_address']) ? $data['email_address'] : '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Invalid email address.');
        }

        $displayName = trim((string) (isset($data['display_name']) ? $data['display_name'] : ''));
        if ($displayName === '') {
            $displayName = 'Support';
        }

        $name = trim((string) (isset($data['name']) ? $data['name'] : $displayName));
        if ($name === '') {
            $name = $displayName;
        }

        $duplicate = $this->db
            ->table('cs_email_mailboxes')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('email_address', $email)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if ($duplicate && (int) $duplicate['id'] !== $mailboxId) {
            throw new \RuntimeException('Mailbox already exists for this support brand.');
        }

        $smtpHost = trim((string) (isset($data['smtp_host']) ? $data['smtp_host'] : $preset['smtp_host']));
        $imapHost = trim((string) (isset($data['imap_host']) ? $data['imap_host'] : $preset['imap_host']));
        if ($provider !== 'custom') {
            $smtpHost = $preset['smtp_host'];
            $imapHost = $preset['imap_host'];
        }
        if ($smtpHost === '' || $imapHost === '') {
            throw new \InvalidArgumentException('SMTP host and IMAP host are required.');
        }

        $payload = array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),
            'name' => $name,
            'email_address' => $email,
            'display_name' => $displayName,
            'provider' => $provider,
            'status' => 'Active',
            'inbound_enabled' => !empty($data['inbound_enabled']) ? 1 : 0,
            'outbound_enabled' => !empty($data['outbound_enabled']) ? 1 : 0,
            'send_acknowledgement' => !empty($data['send_acknowledgement']) ? 1 : 0,
            'imap_host' => $imapHost,
            'imap_port' => max(1, (int) (isset($data['imap_port']) ? $data['imap_port'] : $preset['imap_port'])),
            'imap_encryption' => $this->normalizeEncryption(isset($data['imap_encryption']) ? $data['imap_encryption'] : $preset['imap_encryption']),
            'imap_username' => trim((string) (isset($data['imap_username']) && trim((string) $data['imap_username']) !== ''
                ? $data['imap_username']
                : $email)),
            'imap_folder' => trim((string) (isset($data['imap_folder']) && trim((string) $data['imap_folder']) !== ''
                ? $data['imap_folder']
                : $preset['imap_folder'])),
            'smtp_host' => $smtpHost,
            'smtp_port' => max(1, (int) (isset($data['smtp_port']) ? $data['smtp_port'] : $preset['smtp_port'])),
            'smtp_encryption' => $this->normalizeEncryption(isset($data['smtp_encryption']) ? $data['smtp_encryption'] : $preset['smtp_encryption']),
            'smtp_username' => trim((string) (isset($data['smtp_username']) && trim((string) $data['smtp_username']) !== ''
                ? $data['smtp_username']
                : $email)),
            'imap_password_env' => '',
            'smtp_password_env' => '',
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        if ($provider !== 'custom') {
            $payload['imap_port'] = (int) $preset['imap_port'];
            $payload['imap_encryption'] = $preset['imap_encryption'];
            $payload['smtp_port'] = (int) $preset['smtp_port'];
            $payload['smtp_encryption'] = $preset['smtp_encryption'];
            $payload['imap_folder'] = $preset['imap_folder'];
        }

        $makeDefault = !empty($data['is_default']) || $mailboxId <= 0;
        if ($makeDefault) {
            $this->db
                ->table('cs_email_mailboxes')
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->where('deleted_at IS NULL', null, false)
                ->set(array('is_default' => 0, 'updated_at' => $now))
                ->update();
            $payload['is_default'] = 1;
        } elseif (isset($data['is_default'])) {
            $payload['is_default'] = !empty($data['is_default']) ? 1 : 0;
        }

        if ($mailboxId > 0) {
            $existing = $this->getMailbox($mailboxId);
            if (!$existing) {
                throw new \RuntimeException('Mailbox was not found.');
            }

            $this->db
                ->table('cs_email_mailboxes')
                ->where('id', $mailboxId)
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->update($payload);

            $this->recordMailboxEvent($mailboxId, 'updated', 'Support mailbox configuration updated.', $actorId);
            return $this->getMailbox($mailboxId);
        }

        $payload['default_product_id'] = !empty($data['default_product_id']) ? (int) $data['default_product_id'] : null;
        $payload['default_team_id'] = !empty($data['default_team_id']) ? (int) $data['default_team_id'] : null;
        $payload['default_priority'] = $this->normalizePriority(isset($data['default_priority']) ? $data['default_priority'] : 'Medium');
        $payload['assignment_rule'] = $this->normalizeAssignmentRule(isset($data['assignment_rule']) ? $data['assignment_rule'] : 'least_open');
        $payload['unknown_sender_policy'] = isset($data['unknown_sender_policy']) && $data['unknown_sender_policy'] === 'Reject'
            ? 'Reject'
            : 'CreateCustomer';
        $payload['ack_subject_template'] = self::defaultAckSubjectTemplate();
        $payload['ack_body_template'] = self::defaultAckBodyTemplate();
        $payload['ack_signature_template'] = self::defaultAckSignatureTemplate();
        $payload['last_uid'] = 0;
        $payload['baseline_initialized'] = 0;
        $payload['baseline_initialized_at'] = null;
        $payload['connection_verified_at'] = null;
        $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
        $payload['created_at'] = $now;
        if (!isset($payload['is_default'])) {
            $payload['is_default'] = 1;
        }

        $this->db->table('cs_email_mailboxes')->insert($payload);
        $newId = (int) $this->db->insertID();
        $this->recordMailboxEvent($newId, 'connected', 'Support mailbox connected.', $actorId);
        return $this->getMailbox($newId);
    }

    /**
     * Build 27 additive body_html column detection (cached per request).
     *
     * @return bool
     */
    protected function hasEmailMessageBodyHtmlColumn()
    {
        static $hasColumn = null;
        if ($hasColumn !== null) {
            return (bool) $hasColumn;
        }

        try {
            $fields = $this->db->getFieldNames('cs_email_messages');
            $hasColumn = is_array($fields) && in_array('body_html', $fields, true);
        } catch (\Throwable $e) {
            $hasColumn = false;
        }

        return (bool) $hasColumn;
    }
}
