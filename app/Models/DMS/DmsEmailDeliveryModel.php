<?php

namespace App\Models\Dms;

/**
 * Step 15 SMTP / Email Delivery + External Share Hardening model.
 * PHP 7.4.33 compatible.
 */
class DmsEmailDeliveryModel extends DmsBaseModel
{
    /**
     * @param array $filters
     * @return array
     */
    public function centerData(array $filters = array())
    {
        $settings = $this->emailDeliverySettings();
        return array(
            'email_delivery' => $settings,
            'stats' => $this->deliveryStats($settings),
            'smtp_profiles' => $this->smtpProfiles(),
            'queue' => $settings['enabled'] ? $this->emailQueue($filters, 30) : array(),
            'delivery_logs' => $this->deliveryLogs(30),
            'share_policies' => $settings['enabled'] ? $this->externalSharePolicies() : array(),
            'pending_external_shares' => $settings['enabled'] ? $this->pendingExternalShares(30) : array(),
            'share_access_logs' => $this->shareAccessLogs(30),
        );
    }

    /**
     * @return array
     */
    public function deliveryStats(array $settings = array())
    {
        if (empty($settings)) {
            $settings = $this->emailDeliverySettings();
        }
        $stats = array(
            'email_enabled' => !empty($settings['enabled']) ? 1 : 0,
            'email_status' => (string) ($settings['status'] ?? 'disabled'),
            'queued' => 0,
            'sent_today' => 0,
            'failed' => 0,
            'profiles' => 0,
            'pending_share_approvals' => 0,
            'share_access_today' => 0,
        );

        try {
            if ($this->tableExists('dms_email_queue')) {
                $stats['queued'] = (int) $this->dmsDb()->table('dms_email_queue')->whereIn('status', array('queued', 'retry'))->countAllResults();
                $stats['failed'] = (int) $this->dmsDb()->table('dms_email_queue')->where('status', 'failed')->countAllResults();
                $stats['sent_today'] = (int) $this->dmsDb()->table('dms_email_queue')->where('status', 'sent')->where('sent_at >=', date('Y-m-d 00:00:00'))->countAllResults();
            }
            if ($this->tableExists('dms_smtp_profiles')) {
                $stats['profiles'] = (int) $this->dmsDb()->table('dms_smtp_profiles')->where('status', 'active')->countAllResults();
            }
            if ($this->tableExists('dms_document_shares')) {
                $stats['pending_share_approvals'] = (int) $this->dmsDb()->table('dms_document_shares')->where('external_link_enabled', 1)->where('requires_approval', 1)->where('share_status', 'pending_approval')->countAllResults();
            }
            if ($this->tableExists('dms_external_share_access_logs')) {
                $stats['share_access_today'] = (int) $this->dmsDb()->table('dms_external_share_access_logs')->where('created_at >=', date('Y-m-d 00:00:00'))->countAllResults();
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS delivery stats failed: ' . $e->getMessage());
        }

        return $stats;
    }

    /**
     * @return array
     */
    public function smtpProfiles()
    {
        if (!$this->tableExists('dms_smtp_profiles')) {
            return array();
        }
        try {
            $rows = $this->dmsDb()->table('dms_smtp_profiles')->orderBy('is_default', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray();
            $profiles = array();
            foreach ($rows as $row) {
                $profiles[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'profile_key' => (string) ($row['profile_key'] ?? ''),
                    'profile_name' => (string) ($row['profile_name'] ?? ''),
                    'mailer' => (string) ($row['mailer'] ?? 'smtp'),
                    'smtp_host' => (string) ($row['smtp_host'] ?? ''),
                    'smtp_port' => (int) ($row['smtp_port'] ?? 587),
                    'smtp_encryption' => (string) ($row['smtp_encryption'] ?? 'tls'),
                    'smtp_username' => (string) ($row['smtp_username'] ?? ''),
                    'from_email' => (string) ($row['from_email'] ?? ''),
                    'from_name' => (string) ($row['from_name'] ?? ''),
                    'reply_to_email' => (string) ($row['reply_to_email'] ?? ''),
                    'is_default' => (int) ($row['is_default'] ?? 0),
                    'is_mock_mode' => (int) ($row['is_mock_mode'] ?? 1),
                    'last_test_status' => (string) ($row['last_test_status'] ?? ''),
                    'last_test_message' => (string) ($row['last_test_message'] ?? ''),
                    'last_test_at' => (string) ($row['last_test_at'] ?? ''),
                    'status' => (string) ($row['status'] ?? 'disabled'),
                    'email_delivery_enabled' => $this->isProfileEnabled($row) ? 1 : 0,
                    'optional_mode' => 1,
                );
            }
            return $profiles;
        } catch (\Throwable $e) {
            log_message('error', 'DMS SMTP profiles failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param array $filters
     * @param int $limit
     * @return array
     */
    public function emailQueue(array $filters = array(), $limit = 30)
    {
        if (!$this->tableExists('dms_email_queue')) {
            return array();
        }
        try {
            $builder = $this->dmsDb()->table('dms_email_queue')->orderBy('id', 'DESC')->limit(max(1, (int) $limit));
            if (!empty($filters['status'])) {
                $builder->where('status', (string) $filters['status']);
            }
            $rows = $builder->get()->getResultArray();
            $items = array();
            foreach ($rows as $row) {
                $items[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'queue_no' => (string) ($row['queue_no'] ?? ('MAIL-' . ($row['id'] ?? ''))),
                    'document_id' => isset($row['document_id']) ? (int) $row['document_id'] : null,
                    'recipient_email' => (string) ($row['recipient_email'] ?? ''),
                    'recipient_name' => (string) ($row['recipient_name'] ?? ''),
                    'subject' => (string) ($row['subject'] ?? ''),
                    'event_key' => (string) ($row['event_key'] ?? 'notification'),
                    'priority' => (string) ($row['priority'] ?? 'normal'),
                    'status' => (string) ($row['status'] ?? 'queued'),
                    'attempts' => (int) ($row['attempts'] ?? 0),
                    'max_attempts' => (int) ($row['max_attempts'] ?? 3),
                    'sent_at' => (string) ($row['sent_at'] ?? ''),
                    'failed_at' => (string) ($row['failed_at'] ?? ''),
                    'last_error' => (string) ($row['last_error'] ?? ''),
                    'created_at' => (string) ($row['created_at'] ?? ''),
                );
            }
            return $items;
        } catch (\Throwable $e) {
            log_message('error', 'DMS email queue failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param int $limit
     * @return array
     */
    public function deliveryLogs($limit = 30)
    {
        if (!$this->tableExists('dms_email_delivery_logs')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_email_delivery_logs')->orderBy('id', 'DESC')->limit(max(1, (int) $limit))->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS email logs failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @return array
     */
    public function externalSharePolicies()
    {
        if (!$this->tableExists('dms_external_share_policies')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_external_share_policies')->where('status', 'active')->orderBy('id', 'ASC')->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS external share policies failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param int $limit
     * @return array
     */
    public function pendingExternalShares($limit = 30)
    {
        if (!$this->tableExists('dms_document_shares')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_document_shares s')
                ->select('s.*, d.document_title, d.file_name, d.module_name, d.security_level, d.confidentiality')
                ->join('dms_documents d', 'd.id = s.document_id', 'left')
                ->where('s.external_link_enabled', 1)
                ->where('s.requires_approval', 1)
                ->where('s.share_status', 'pending_approval')
                ->orderBy('s.id', 'DESC')
                ->limit(max(1, (int) $limit))
                ->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS pending external shares failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param int $limit
     * @return array
     */
    public function shareAccessLogs($limit = 30)
    {
        if (!$this->tableExists('dms_external_share_access_logs')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_external_share_access_logs')->orderBy('id', 'DESC')->limit(max(1, (int) $limit))->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS share access logs failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param array $payload
     * @param array $ctx
     * @return array
     */
    public function saveSmtpProfile(array $payload, array $ctx = array())
    {
        if (!$this->tableExists('dms_smtp_profiles')) {
            return array('success' => false, 'message' => 'Import Step 15 SQL first.');
        }
        $profileKey = $this->safeKey((string) ($payload['profile_key'] ?? 'default_smtp'));
        $now = $this->nowDateTime();
        $emailEnabled = !empty($payload['email_delivery_enabled']) || strtolower((string) ($payload['status'] ?? '')) === 'active';
        $row = array(
            'profile_key' => $profileKey,
            'profile_name' => trim((string) ($payload['profile_name'] ?? 'Default DMS SMTP Profile')),
            'mailer' => trim((string) ($payload['mailer'] ?? 'smtp')),
            'smtp_host' => trim((string) ($payload['smtp_host'] ?? '')),
            'smtp_port' => (int) ($payload['smtp_port'] ?? 587),
            'smtp_encryption' => trim((string) ($payload['smtp_encryption'] ?? 'tls')),
            'smtp_username' => trim((string) ($payload['smtp_username'] ?? '')),
            'from_email' => trim((string) ($payload['from_email'] ?? '')),
            'from_name' => trim((string) ($payload['from_name'] ?? 'Document Management System')),
            'reply_to_email' => trim((string) ($payload['reply_to_email'] ?? '')),
            'is_default' => !empty($payload['is_default']) ? 1 : 0,
            'is_mock_mode' => !empty($payload['is_mock_mode']) ? 1 : 0,
            'is_email_enabled' => $emailEnabled ? 1 : 0,
            'status' => $emailEnabled ? 'active' : 'disabled',
            'updated_at' => $now,
        );
        $row = $this->filterExistingColumns('dms_smtp_profiles', $row);
        if (!empty($payload['smtp_password'])) {
            $row['smtp_password_encrypted'] = base64_encode((string) $payload['smtp_password']);
        }

        try {
            $db = $this->dmsDb();
            if (!empty($row['is_default'])) {
                $db->table('dms_smtp_profiles')->update(array('is_default' => 0));
            }
            $existing = $db->table('dms_smtp_profiles')->where('profile_key', $profileKey)->get()->getRowArray();
            if (!empty($existing)) {
                $db->table('dms_smtp_profiles')->where('id', (int) $existing['id'])->update($row);
                $id = (int) $existing['id'];
            } else {
                $row['created_by'] = (int) ($ctx['user_id'] ?? 0);
                $row['created_by_name'] = (string) ($ctx['name'] ?? 'System');
                $row['created_at'] = $now;
                $db->table('dms_smtp_profiles')->insert($row);
                $id = (int) $db->insertID();
            }
            $this->writeAuditLog(array('action' => 'optional_email_settings_saved', 'description' => 'Optional email delivery settings saved: ' . $profileKey . ' (' . ($emailEnabled ? 'enabled' : 'disabled') . ')', 'severity' => 'info'));
            return array('success' => true, 'id' => $id, 'enabled' => $emailEnabled ? 1 : 0, 'message' => $emailEnabled ? 'Optional email delivery enabled and settings saved.' : 'Optional email delivery disabled. DMS will use in-app notifications and audit logs.');
        } catch (\Throwable $e) {
            log_message('error', 'DMS SMTP profile save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save SMTP profile.');
        }
    }

    /**
     * @param array $payload
     * @param array $ctx
     * @return array
     */
    public function testSmtp(array $payload, array $ctx = array())
    {
        if (!$this->isEmailDeliveryEnabled()) {
            return array('success' => true, 'skipped' => 1, 'message' => 'Email delivery is optional and currently disabled. No SMTP test email was sent.');
        }
        $email = trim((string) ($payload['recipient_email'] ?? $payload['email'] ?? ''));
        if ($email === '') {
            return array('success' => false, 'message' => 'Recipient email is required.');
        }
        $queue = $this->queueEmail(array(
            'recipient_email' => $email,
            'recipient_name' => (string) ($payload['recipient_name'] ?? 'DMS Test User'),
            'subject' => 'DMS SMTP test email',
            'body' => 'This is a test email from the optional DMS SMTP delivery center.',
            'html_body' => '<p>This is a test email from the <strong>optional DMS SMTP delivery center</strong>.</p>',
            'event_key' => 'smtp_test',
            'priority' => 'normal',
            'profile_key' => (string) ($payload['profile_key'] ?? 'default_smtp'),
        ));
        if (empty($queue['success'])) {
            return $queue;
        }
        $processed = $this->processQueue(array('limit' => 1, 'only_id' => (int) ($queue['id'] ?? 0)), $ctx);
        return array('success' => true, 'message' => 'Optional SMTP test queued and processed.', 'queue_id' => (int) ($queue['id'] ?? 0), 'processed' => $processed);
    }

    /**
     * @param array $data
     * @return array
     */
    public function queueEmail(array $data)
    {
        if (!$this->isEmailDeliveryEnabled()) {
            return array('success' => true, 'skipped' => 1, 'message' => 'Email delivery is disabled; email was not queued.');
        }
        return parent::queueEmail($data);
    }

    /**
     * @param array $options
     * @param array $ctx
     * @return array
     */
    public function processQueue(array $options = array(), array $ctx = array())
    {
        if (!$this->isEmailDeliveryEnabled()) {
            return array('success' => true, 'checked' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 1, 'message' => 'Email delivery is optional and currently disabled. Queue processing was skipped.');
        }
        if (!$this->tableExists('dms_email_queue')) {
            return array('success' => false, 'message' => 'Email queue table missing. Import Step 15 SQL.');
        }

        $limit = max(1, min(50, (int) ($options['limit'] ?? 10)));
        $now = $this->nowDateTime();
        $result = array('success' => true, 'checked' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'message' => 'Email queue processed.');

        try {
            $builder = $this->dmsDb()->table('dms_email_queue')
                ->groupStart()->whereIn('status', array('queued', 'retry'))->orWhere('status', null)->groupEnd()
                ->groupStart()->where('scheduled_at', null)->orWhere('scheduled_at <=', $now)->groupEnd()
                ->orderBy('priority', 'DESC')
                ->orderBy('id', 'ASC')
                ->limit($limit);
            if (!empty($options['only_id'])) {
                $builder->where('id', (int) $options['only_id']);
            }
            $rows = $builder->get()->getResultArray();
            foreach ($rows as $row) {
                $result['checked']++;
                $send = $this->sendQueuedEmail($row, $ctx);
                if (!empty($send['success'])) {
                    $result['sent']++;
                } else {
                    $result['failed']++;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS email queue process failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to process email queue.');
        }

        return $result;
    }

    /**
     * @param int $queueId
     * @return array
     */
    public function retryFailed($queueId = 0)
    {
        if (!$this->isEmailDeliveryEnabled()) {
            return array('success' => true, 'skipped' => 1, 'message' => 'Email delivery is optional and currently disabled. Retry was skipped.');
        }
        if (!$this->tableExists('dms_email_queue')) {
            return array('success' => false, 'message' => 'Email queue table missing.');
        }
        try {
            $builder = $this->dmsDb()->table('dms_email_queue')->where('status', 'failed');
            if ((int) $queueId > 0) {
                $builder->where('id', (int) $queueId);
            }
            $builder->update(array('status' => 'retry', 'retry_after' => $this->nowDateTime(), 'updated_at' => $this->nowDateTime()));
            return array('success' => true, 'message' => 'Failed emails moved to retry.');
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Failed to retry email queue.');
        }
    }

    /**
     * @param int $shareId
     * @param string $decision
     * @param array $ctx
     * @param string $notes
     * @return array
     */
    public function decideExternalShare($shareId, $decision, array $ctx = array(), $notes = '')
    {
        if (!$this->tableExists('dms_document_shares')) {
            return array('success' => false, 'message' => 'Share table missing.');
        }
        $shareId = (int) $shareId;
        if ($shareId <= 0) {
            return array('success' => false, 'message' => 'Share ID is required.');
        }
        $decision = strtolower(trim((string) $decision));
        $now = $this->nowDateTime();
        try {
            $db = $this->dmsDb();
            $share = $db->table('dms_document_shares')->where('id', $shareId)->get()->getRowArray();
            if (empty($share)) {
                return array('success' => false, 'message' => 'Share not found.');
            }
            if ($decision === 'approve') {
                $update = $this->filterExistingColumns('dms_document_shares', array(
                    'share_status' => 'active',
                    'approved_by' => (int) ($ctx['user_id'] ?? 0),
                    'approved_by_name' => (string) ($ctx['name'] ?? 'System'),
                    'approved_at' => $now,
                    'approval_notes' => (string) $notes,
                    'updated_at' => $now,
                ));
                $db->table('dms_document_shares')->where('id', $shareId)->update($update);
                $this->writeAuditLog(array('document_id' => (int) ($share['document_id'] ?? 0), 'action' => 'external_share_approved', 'description' => 'External share approved.', 'severity' => 'warning'));
                $queued = $this->queueExternalShareEmail($shareId);
                $message = !empty($queued['skipped']) ? 'External share approved. Email delivery is disabled, so no email was queued.' : 'External share approved and email queued.';
                return array('success' => true, 'message' => $message, 'email' => $queued);
            }

            $update = $this->filterExistingColumns('dms_document_shares', array(
                'share_status' => 'rejected',
                'rejected_by' => (int) ($ctx['user_id'] ?? 0),
                'rejected_by_name' => (string) ($ctx['name'] ?? 'System'),
                'rejected_at' => $now,
                'approval_notes' => (string) $notes,
                'updated_at' => $now,
            ));
            $db->table('dms_document_shares')->where('id', $shareId)->update($update);
            $this->writeAuditLog(array('document_id' => (int) ($share['document_id'] ?? 0), 'action' => 'external_share_rejected', 'description' => 'External share rejected.', 'severity' => 'warning'));
            return array('success' => true, 'message' => 'External share rejected.');
        } catch (\Throwable $e) {
            log_message('error', 'DMS external share decision failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to update external share decision.');
        }
    }

    /**
     * @param int    $shareId
     * @param string $plainToken Optional one-time plain token (preferred over DB share_token).
     * @return array
     */
    public function queueExternalShareEmail($shareId, $plainToken = '')
    {
        if (!$this->isEmailDeliveryEnabled()) {
            return array('success' => true, 'skipped' => 1, 'message' => 'Email delivery is disabled; external share email was not queued.');
        }
        if (!$this->tableExists('dms_document_shares')) {
            return array('success' => false, 'message' => 'Share table missing.');
        }
        try {
            $row = $this->dmsDb()->table('dms_document_shares s')
                ->select('s.*, d.document_title, d.file_name, d.module_name')
                ->join('dms_documents d', 'd.id = s.document_id', 'left')
                ->where('s.id', (int) $shareId)
                ->get()->getRowArray();
            if (empty($row)) {
                return array('success' => false, 'message' => 'Share not found.');
            }
            $email = (string) ($row['shared_with_email'] ?? $row['shared_with_name'] ?? '');
            if ($email === '' || strpos($email, '@') === false) {
                return array('success' => false, 'message' => 'Share recipient email is missing.');
            }
            $token = trim((string) $plainToken);
            if ($token === '') {
                $token = (string) ($row['share_token'] ?? '');
            }
            $link = $token !== '' ? base_url('index.php/dms/share/' . rawurlencode($token)) : '';
            $subject = 'DMS document shared: ' . (string) ($row['document_title'] ?? 'Document');
            $html = '<p>A document has been shared with you from DMS.</p>'
                . '<p><strong>' . htmlspecialchars((string) ($row['document_title'] ?? 'Document'), ENT_QUOTES, 'UTF-8') . '</strong></p>'
                . ($link !== '' ? '<p><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">Open secure share link</a></p>' : '')
                . '<p>This link is governed by expiry, password/OTP and access audit rules.</p>';
            $queued = $this->queueEmail(array(
                'document_id' => (int) ($row['document_id'] ?? 0),
                'recipient_email' => $email,
                'recipient_name' => (string) ($row['shared_with_name'] ?? ''),
                'subject' => $subject,
                'body' => strip_tags(str_replace(array('</p>', '<br>', '<br/>'), "\n", $html)),
                'html_body' => $html,
                'event_key' => 'external_share_created',
                'template_key' => 'external_share_link',
                'priority' => !empty($row['is_restricted_share']) ? 'high' : 'normal',
                'metadata_json' => json_encode(array('share_id' => (int) $shareId, 'share_link' => $link)),
            ));
            if (!empty($queued['success'])) {
                $this->dmsDb()->table('dms_document_shares')->where('id', (int) $shareId)->update($this->filterExistingColumns('dms_document_shares', array('notification_email_sent_at' => $this->nowDateTime(), 'updated_at' => $this->nowDateTime())));
            }
            return $queued;
        } catch (\Throwable $e) {
            log_message('error', 'DMS queue external share email failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to queue external share email.');
        }
    }

    /**
     * @param array $row
     * @param array $ctx
     * @return array
     */
    protected function sendQueuedEmail(array $row, array $ctx = array())
    {
        if (!$this->isEmailDeliveryEnabled()) {
            return array('success' => true, 'skipped' => 1, 'message' => 'Email delivery disabled.');
        }
        $queueId = (int) ($row['id'] ?? 0);
        $profile = $this->defaultSmtpProfile((string) ($row['profile_key'] ?? 'default_smtp'));
        $isMock = empty($profile) || !empty($profile['is_mock_mode']);
        if ($isMock) {
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'not_configured',
                'message' => 'SMTP is in mock/unconfigured mode. Mock delivery success is disabled. Configure a real SMTP profile or keep email optional/disabled.',
            );
        }

        // Real transport not yet wired — fail closed rather than pretend success.
        return array(
            'success' => false,
            'disabled' => true,
            'status' => 'adapter_unavailable',
            'queue_id' => $queueId,
            'message' => 'SMTP adapter is not fully wired for production delivery yet. Email remains optional; in-app notifications stay primary.',
        );
    }

    /**
     * @param string $profileKey
     * @return array
     */
    protected function defaultSmtpProfile($profileKey = '')
    {
        if (!$this->tableExists('dms_smtp_profiles')) {
            return array('profile_key' => 'mock', 'is_mock_mode' => 1);
        }
        try {
            if ($profileKey !== '') {
                $row = $this->dmsDb()->table('dms_smtp_profiles')->where('profile_key', $profileKey)->where('status', 'active')->get()->getRowArray();
                if (!empty($row)) {
                    return $row;
                }
            }
            return $this->dmsDb()->table('dms_smtp_profiles')->where('is_default', 1)->where('status', 'active')->orderBy('id', 'ASC')->get()->getRowArray() ?: array('profile_key' => 'mock', 'is_mock_mode' => 1);
        } catch (\Throwable $e) {
            return array('profile_key' => 'mock', 'is_mock_mode' => 1);
        }
    }


    /**
     * Email is optional. Disabled SMTP must never block core DMS notifications.
     * @return array
     */
    protected function emailDeliverySettings()
    {
        $settings = array(
            'enabled' => 0,
            'status' => 'disabled',
            'mode' => 'in_app_primary',
            'message' => 'Email delivery is optional and disabled. DMS uses in-app notifications and audit logs.',
        );
        if (!$this->tableExists('dms_smtp_profiles')) {
            return $settings;
        }
        try {
            $row = $this->dmsDb()->table('dms_smtp_profiles')
                ->where('is_default', 1)
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();
            if (empty($row)) {
                $row = $this->dmsDb()->table('dms_smtp_profiles')->orderBy('id', 'ASC')->get()->getRowArray();
            }
            $enabled = $this->isProfileEnabled($row);
            $settings['enabled'] = $enabled ? 1 : 0;
            $settings['status'] = $enabled ? 'enabled' : 'disabled';
            $settings['profile_key'] = (string) ($row['profile_key'] ?? '');
            $settings['is_mock_mode'] = (int) ($row['is_mock_mode'] ?? 1);
            $settings['message'] = $enabled
                ? 'Optional SMTP/email delivery is enabled.'
                : 'Email delivery is optional and disabled. DMS uses in-app notifications and audit logs.';
        } catch (\Throwable $e) {
            log_message('error', 'DMS optional email settings failed: ' . $e->getMessage());
        }
        return $settings;
    }

    /**
     * @return bool
     */
    protected function isEmailDeliveryEnabled()
    {
        $settings = $this->emailDeliverySettings();
        return !empty($settings['enabled']);
    }

    /**
     * @param array|null $profile
     * @return bool
     */
    protected function isProfileEnabled($profile)
    {
        if (empty($profile) || !is_array($profile)) {
            return false;
        }
        if ($this->columnExists('dms_smtp_profiles', 'is_email_enabled')) {
            return (int) ($profile['is_email_enabled'] ?? 0) === 1 && strtolower((string) ($profile['status'] ?? 'disabled')) === 'active';
        }
        return strtolower((string) ($profile['status'] ?? 'disabled')) === 'active';
    }

    /**
     * @param string $table
     * @param string $column
     * @return bool
     */
    protected function columnExists($table, $column)
    {
        try {
            return $this->tableExists($table) && $this->dmsDb()->fieldExists((string) $column, (string) $table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param string $value
     * @return string
     */
    private function safeKey($value)
    {
        $key = strtolower(trim((string) $value));
        $key = preg_replace('/[^a-z0-9_\.\-]+/', '_', $key);
        return trim($key, '_') ?: 'default_smtp';
    }
}
