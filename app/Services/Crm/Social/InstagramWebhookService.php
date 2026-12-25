<?php

namespace App\Services\Crm\Social;

use App\Models\Sales\SalesBaseModel;

/**
 * Instagram Login webhook ingest. Facebook/Meta events stay on the Facebook path.
 */
class InstagramWebhookService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var InstagramLoginService */
    protected $instagram;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->instagram = new InstagramLoginService();
    }

    /**
     * Fail closed when webhook storage is absent. No silent schema install / backfill.
     */
    protected function assertWebhookSchema(): void
    {
        if (!$this->model->tableExists('crm_social_webhook_events')) {
            throw new \RuntimeException(
                'Social webhook schema is not available (crm_social_webhook_events missing).',
                503
            );
        }
    }

    public function verifyChallenge(string $mode, string $token, string $challenge)
    {
        if ($mode !== 'subscribe' || $token === '' || $challenge === '') {
            return null;
        }
        $envToken = $this->instagram->webhookVerifyToken();
        if ($envToken !== '' && hash_equals($envToken, $token)) {
            return $challenge;
        }
        if (!$this->model->tableExists('crm_social_connections')) {
            return null;
        }
        $row = $this->model->db()->table('crm_social_connections')
            ->where('provider_key', 'instagram')
            ->where('webhook_verify_token', $token)
            ->get()->getRowArray();
        return $row ? $challenge : null;
    }

    public function ingest(string $raw, string $signatureHeader): array
    {
        $cid = InstagramDiagnostics::current();
        $probe = $this->instagram->signatureProbe($raw, $signatureHeader);
        if (!$this->instagram->signatureValid($raw, $signatureHeader)) {
            $reason = 'signature_mismatch';
            if ($this->instagram->appSecret() === '') {
                $reason = 'app_secret_not_configured';
            } elseif (empty($probe['signature_format_valid'])) {
                $reason = trim($signatureHeader) === '' ? 'signature_header_missing' : 'signature_header_malformed';
            } elseif (!empty($probe['meta_secret_matches']) && empty($probe['instagram_secret_matches'])) {
                $reason = 'meta_app_secret_matches_instagram_secret_does_not';
            }
            InstagramDiagnostics::write($cid, 'SIGNATURE_VALIDATION_FAILED', 'FAIL', array_merge(array(
                'reason' => $reason,
                'http_status' => 403,
            ), $probe));
            throw new \RuntimeException('Invalid Instagram webhook signature.', 403);
        }
        InstagramDiagnostics::write($cid, 'SIGNATURE_VALIDATION_SUCCESS', 'PASS', $probe);
        $this->assertWebhookSchema();
        $json = json_decode($raw, true);
        if (!is_array($json)) {
            InstagramDiagnostics::write($cid, 'PAYLOAD_PARSED', 'FAIL', array('reason' => 'body_not_json'));
            throw new \InvalidArgumentException('Instagram webhook body is not JSON.');
        }
        $entries = isset($json['entry']) && is_array($json['entry']) ? $json['entry'] : array();
        $messageCount = 0;
        $commentCount = 0;
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            foreach ($this->pieces($entry) as $piece) {
                if (($piece['kind'] ?? '') === 'message') {
                    $messageCount++;
                } elseif (($piece['kind'] ?? '') === 'comment') {
                    $commentCount++;
                }
            }
        }
        InstagramDiagnostics::write($cid, 'PAYLOAD_PARSED', 'PASS', array(
            'entry_count' => count($entries),
            'message_count' => $messageCount,
            'comment_count' => $commentCount,
        ));
        $stored = 0;
        $skipped = 0;
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $igUserId = (string) ($entry['id'] ?? '');
            $connection = $this->connectionForAccount($igUserId);
            if ($connection) {
                $factorBrand = $this->model->factorBrandId(array(
                    'company_id' => (int) ($connection['company_id'] ?? 0),
                    'brand_id' => (int) ($connection['brand_id'] ?? 0),
                ));
                InstagramDiagnostics::bindBrand($cid, $factorBrand);
                InstagramDiagnostics::write($cid, 'INSTAGRAM_ACCOUNT_MATCHED', 'PASS', array(
                    'account_last4' => InstagramDiagnostics::last4($igUserId),
                    'factor_brand_id' => $factorBrand,
                ));
                if ($factorBrand !== '') {
                    InstagramDiagnostics::write($cid, 'BRAND_RESOLVED', 'PASS', array('factor_brand_id' => $factorBrand));
                } else {
                    InstagramDiagnostics::write($cid, 'BRAND_RESOLVED', 'FAIL', array('reason' => 'no_factor_brand'));
                }
            } else {
                InstagramDiagnostics::write($cid, 'INSTAGRAM_ACCOUNT_NOT_FOUND', 'FAIL', array(
                    'account_last4' => InstagramDiagnostics::last4($igUserId),
                    'reason' => 'account_not_matched',
                ));
            }
            $pieces = $this->pieces($entry);
            if (!$pieces) {
                $pieces[] = array(
                    'event_id' => $this->fallbackEventId($entry, $raw),
                    'event_type' => 'instagram_event',
                    'kind' => 'other',
                    'payload' => $entry,
                );
            }
            foreach ($pieces as $piece) {
                $existingEvent = $this->findStoredEvent($piece['event_id']);
                if ($existingEvent) {
                    if (($piece['kind'] ?? '') === 'message' && $connection && $this->messageNeedsReplay($connection, $piece)) {
                        $this->handleSupported($connection, $piece, (int) ($existingEvent['id'] ?? 0));
                        continue;
                    }
                    if (($piece['kind'] ?? '') === 'comment' && $connection) {
                        try {
                            (new InstagramEngagementService())->ingestWebhookComment($this->commentContext($connection), $connection, $this->commentItem($piece));
                        } catch (\Throwable $e) {
                            unset($e);
                        }
                    }
                    if (($piece['kind'] ?? '') === 'message') {
                        InstagramDiagnostics::write($cid, 'MESSAGE_SKIPPED_DUPLICATE', 'PASS', array(
                            'event_suffix' => substr((string) ($piece['event_id'] ?? ''), -6),
                            'dedup' => 'duplicate_event',
                            'message_id_present' => true,
                        ));
                    }
                    // Idempotent recovery: unattributed events missing from the queue are retried.
                    if ($connection && $this->needsUnattributedEnqueueRecovery($existingEvent, $connection, $piece)) {
                        $this->recoverUnattributedEnqueue($connection, $piece, (int) ($existingEvent['id'] ?? 0));
                    }
                    $skipped++;
                    continue;
                }
                $companyId = $connection ? (int) $connection['company_id'] : 0;
                $brandId = $connection ? (int) $connection['brand_id'] : 0;
                $status = $connection ? 'logged' : 'unmatched';
                try {
                    $this->model->db()->table('crm_social_webhook_events')->insert(array(
                        'company_id' => $companyId,
                        'brand_id' => $brandId,
                        'provider_key' => 'instagram',
                        'external_event_id' => mb_substr($piece['event_id'], 0, 120),
                        'event_type' => mb_substr($piece['event_type'], 0, 80),
                        'payload_json' => mb_substr(json_encode($piece['payload']), 0, 20000),
                        'processing_status' => $status,
                        'processed_at' => date('Y-m-d H:i:s'),
                        'created_at' => date('Y-m-d H:i:s'),
                    ));
                } catch (\Throwable $e) {
                    InstagramDiagnostics::write($cid, 'DATABASE_WRITE_FAILED', 'FAIL', array('reason' => 'webhook_event_insert_failed'));
                    throw $e;
                }
                $webhookEventId = (int) $this->model->db()->insertID();
                $stored++;
                if ($connection) {
                    $this->handleSupported($connection, $piece, $webhookEventId);
                }
            }
        }
        return array('ok' => true, 'stored' => $stored, 'skipped' => $skipped);
    }

    protected function handleSupported(array $connection, array $piece, int $webhookEventId = 0): void
    {
        $kind = (string) ($piece['kind'] ?? '');
        if ($kind === 'notice') {
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_SKIPPED_ECHO', 'PASS', array(
                'reason' => 'non_message_event',
                'direction' => 'none',
                'is_echo' => false,
                'has_text' => false,
                'text_length' => 0,
                'dedup' => 'non_message',
            ));
            return;
        }
        if ($kind !== 'message' && $kind !== 'comment') {
            return;
        }
        $context = array(
            'company_id' => (int) $connection['company_id'],
            'brand_id' => (int) $connection['brand_id'],
            'user_id' => (int) ($connection['connected_by'] ?? 0),
            'can_access' => true,
            'permissions' => array('communications.reply', 'communications.view', 'crm.view', 'leads.view'),
            'access_scope' => 'company',
            'is_admin' => true,
        );
        $payload = $piece['payload'];
        $name = 'Instagram';
        $body = '';
        $parsedMessage = null;
        if ($kind === 'message') {
            $parsedMessage = $this->messageFields($payload);
            if ($parsedMessage === null) {
                InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_SKIPPED_ECHO', 'PASS', array(
                    'reason' => 'non_message_event',
                    'direction' => 'none',
                    'has_text' => false,
                    'text_length' => 0,
                    'dedup' => 'non_message',
                ));
                return;
            }
            $name = $parsedMessage['sender_id'] !== '' ? $parsedMessage['sender_id'] : 'Instagram user';
            $body = $parsedMessage['text'];
        } else {
            $value = isset($payload['value']) && is_array($payload['value']) ? $payload['value'] : $payload;
            $name = (string) ($value['from']['username'] ?? ($value['username'] ?? ''));
            $body = trim((string) ($value['text'] ?? ($value['message'] ?? '')));
        }
        $item = array();
        if ($kind === 'message') {
            $senderId = $parsedMessage['sender_id'];
            $recipientId = $parsedMessage['recipient_id'];
            $messageMeta = array(
                'sender_last4' => InstagramDiagnostics::last4($senderId),
                'account_last4' => InstagramDiagnostics::last4($recipientId),
                'sender_present' => $senderId !== '',
                'message_id_present' => $parsedMessage['message_id'] !== '',
                'message_id_suffix' => $parsedMessage['message_id'] !== '' ? substr($parsedMessage['message_id'], -6) : '',
                'direction' => !empty($parsedMessage['is_echo']) ? 'out' : 'in',
                'is_echo' => !empty($parsedMessage['is_echo']),
                'sender_is_business' => false,
                'has_text' => $parsedMessage['text'] !== '',
                'text_length' => function_exists('mb_strlen') ? mb_strlen($parsedMessage['text']) : strlen($parsedMessage['text']),
                'attachment_type' => $parsedMessage['attachment_type'],
            );
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_PROCESSING_STARTED', 'PASS', $messageMeta);
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_RECEIVED', 'PASS', $messageMeta);
        }
        try {
            $item = $kind === 'message'
                ? array(
                    'username' => $name,
                    'text' => $parsedMessage['text'],
                    'from_id' => $parsedMessage['sender_id'],
                    'recipient_id' => $parsedMessage['recipient_id'],
                    'message_id' => $parsedMessage['message_id'],
                    'is_echo' => !empty($parsedMessage['is_echo']),
                    'attachment_type' => $parsedMessage['attachment_type'],
                    'sender' => $payload['sender'] ?? array(),
                )
                : array(
                    'username' => $name,
                    'text' => $body,
                    'from_id' => (string) ($value['from']['id'] ?? ''),
                    'from' => $value['from'] ?? array(),
                    'media_id' => (string) ($value['media']['id'] ?? ($value['media_id'] ?? '')),
                );
            // Shared Instagram connection is brand-level; do not invent a branch.
            // Webhook context must not carry destination/ownership from the HTTP body.
            unset(
                $context['factor_brand_id'],
                $context['factor_branch_id'],
                $context['destination_branch_id'],
                $context['branch_id'],
                $context['branch_code'],
                $context['campaign_id'],
                $context['_staff_destination_authorized']
            );
            if ($kind === 'comment') {
                $item['comment_id'] = (string) ($value['id'] ?? ($value['comment_id'] ?? ''));
                $item['parent_id'] = (string) ($value['parent_id'] ?? '');
                (new InstagramEngagementService())->ingestWebhookComment($context, $connection, $item);
            } else {
                (new SocialLeadCaptureService())->fromInstagramInbound($context, $connection, $item, $kind, array(
                    'id' => (string) ($item['media_id'] ?? ''),
                ));
            }
            $this->model->db()->table('crm_social_webhook_events')
                ->where('provider_key', 'instagram')
                ->where('external_event_id', $piece['event_id'])
                ->update(array(
                    'processing_status' => 'processed',
                    'processed_at' => date('Y-m-d H:i:s'),
                ));
        } catch (\InvalidArgumentException $e) {
            if ($kind === 'message') {
                InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_PROCESSING_FAILED', 'FAIL', array(
                    'reason' => $this->diagnosticReason($e),
                ));
            }
            $msg = strtolower($e->getMessage());
            $status = (strpos($msg, 'unattributed') !== false || strpos($msg, 'branch ownership') !== false)
                ? 'unattributed'
                : 'logged';
            $this->model->db()->table('crm_social_webhook_events')
                ->where('provider_key', 'instagram')
                ->where('external_event_id', $piece['event_id'])
                ->update(array(
                    'processing_status' => $status,
                    'processed_at' => date('Y-m-d H:i:s'),
                ));
            if ($status === 'unattributed') {
                $this->enqueueUnattributedOrReport($connection, $piece, array(
                    'name' => $name,
                    'handle' => $name,
                    'username' => $name,
                    'from_id' => (string) ($item['from_id'] ?? ''),
                    'text' => $body,
                    'snippet' => $body,
                ), $webhookEventId);
            }
        } catch (\Throwable $e) {
            if ($kind === 'message') {
                $reason = stripos($e->getMessage(), 'database') !== false || stripos($e->getMessage(), 'SQL') !== false
                    ? 'database_error'
                    : 'processing_error';
                $stage = $reason === 'database_error' ? 'DATABASE_WRITE_FAILED' : 'MESSAGE_PROCESSING_FAILED';
                InstagramDiagnostics::write(InstagramDiagnostics::current(), $stage, 'FAIL', array('reason' => $reason));
            }
            if (function_exists('log_message')) {
                log_message('error', 'InstagramWebhookService handleSupported failed: ' . $e->getMessage());
            }
            $this->model->db()->table('crm_social_webhook_events')
                ->where('provider_key', 'instagram')
                ->where('external_event_id', $piece['event_id'])
                ->update(array(
                    'processing_status' => 'logged',
                    'processed_at' => date('Y-m-d H:i:s'),
                ));
        }
    }

    /**
     * Enqueue verified unattributed enquiry. On failure keep status recoverable (unattributed).
     */
    protected function enqueueUnattributedOrReport(array $connection, array $piece, array $contact, int $webhookEventId): void
    {
        try {
            $row = (new CrmInboundAttributionService())->enqueueFromWebhook($connection, $piece, $contact, $webhookEventId);
            if (!$row) {
                throw new \RuntimeException('Unattributed enqueue returned empty result.');
            }
        } catch (\Throwable $e) {
            if (function_exists('log_message')) {
                log_message(
                    'error',
                    'Instagram unattributed enqueue failed event=' . (string) ($piece['event_id'] ?? '')
                    . ' err=' . $e->getMessage()
                );
            }
            // Keep processing_status=unattributed so duplicate deliveries can recover.
            if ($webhookEventId > 0) {
                $this->model->db()->table('crm_social_webhook_events')->where('id', $webhookEventId)->update(array(
                    'processing_status' => 'unattributed',
                    'processed_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
    }

    protected function needsUnattributedEnqueueRecovery(array $existingEvent, array $connection, array $piece): bool
    {
        $status = strtolower(trim((string) ($existingEvent['processing_status'] ?? '')));
        if ($status !== 'unattributed') {
            return false;
        }
        $kind = strtolower(trim((string) ($piece['kind'] ?? '')));
        if ($kind !== 'message' && $kind !== 'comment') {
            return false;
        }
        $connectionId = (int) ($connection['id'] ?? 0);
        $eventId = trim((string) ($piece['event_id'] ?? ''));
        if ($connectionId <= 0 || $eventId === '') {
            return false;
        }
        try {
            $factorBrand = $this->model->factorBrandId(array(
                'company_id' => (int) ($connection['company_id'] ?? 0),
                'brand_id' => (int) ($connection['brand_id'] ?? 0),
            ));
            if ($factorBrand === '' || !$this->model->tableExists('crm_inbound_attribution_queue')) {
                return false;
            }
            $exists = $this->model->db()->table('crm_inbound_attribution_queue')
                ->where('factor_brand_id', strtoupper($factorBrand))
                ->where('social_connection_id', $connectionId)
                ->where('external_event_id', mb_substr($eventId, 0, 120))
                ->countAllResults() > 0;
            return !$exists;
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function recoverUnattributedEnqueue(array $connection, array $piece, int $webhookEventId): void
    {
        $payload = isset($piece['payload']) && is_array($piece['payload']) ? $piece['payload'] : array();
        $kind = (string) ($piece['kind'] ?? '');
        $name = 'Instagram';
        $body = '';
        $fromId = '';
        if ($kind === 'message') {
            $name = (string) ($payload['sender']['id'] ?? 'Instagram user');
            $body = (string) ($payload['message']['text'] ?? '[Instagram message]');
            $fromId = (string) ($payload['sender']['id'] ?? '');
        } else {
            $value = isset($payload['value']) && is_array($payload['value']) ? $payload['value'] : $payload;
            $name = (string) ($value['from']['username'] ?? ($value['username'] ?? 'Instagram comment'));
            $body = (string) ($value['text'] ?? '[Instagram comment]');
            $fromId = (string) ($value['from']['id'] ?? '');
        }
        $this->enqueueUnattributedOrReport($connection, $piece, array(
            'name' => $name,
            'handle' => $name,
            'username' => $name,
            'from_id' => $fromId,
            'text' => $body,
            'snippet' => $body,
        ), $webhookEventId);
    }

    protected function findStoredEvent(string $eventId): ?array
    {
        if (!$this->model->tableExists('crm_social_webhook_events') || $eventId === '') {
            return null;
        }
        $row = $this->model->db()->table('crm_social_webhook_events')
            ->where('provider_key', 'instagram')
            ->where('external_event_id', mb_substr($eventId, 0, 120))
            ->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * @param array<string,mixed> $connection
     * @return array<string,mixed>
     */
    protected function commentContext(array $connection): array
    {
        return array(
            'company_id' => (int) ($connection['company_id'] ?? 0),
            'brand_id' => (int) ($connection['brand_id'] ?? 0),
            'factor_brand_id' => (string) ($connection['factor_brand_id'] ?? ''),
            'user_id' => (int) ($connection['connected_by'] ?? 0),
        );
    }

    /**
     * @param array<string,mixed> $piece
     * @return array<string,mixed>
     */
    protected function commentItem(array $piece): array
    {
        $payload = isset($piece['payload']) && is_array($piece['payload']) ? $piece['payload'] : array();
        $value = isset($payload['value']) && is_array($payload['value']) ? $payload['value'] : $payload;
        $from = isset($value['from']) && is_array($value['from']) ? $value['from'] : array();
        return array(
            'comment_id' => (string) ($value['id'] ?? ($value['comment_id'] ?? '')),
            'parent_id' => (string) ($value['parent_id'] ?? ''),
            'media_id' => (string) ($value['media']['id'] ?? ($value['media_id'] ?? '')),
            'username' => (string) ($from['username'] ?? ($value['username'] ?? '')),
            'from_id' => (string) ($from['id'] ?? ''),
            'text' => trim((string) ($value['text'] ?? ($value['message'] ?? ''))),
        );
    }

    protected function pieces(array $entry): array
    {
        $out = array();
        if (empty($entry['changes']) && !empty($entry['field'])) {
            $entry['changes'] = array(array(
                'field' => $entry['field'],
                'value' => isset($entry['value']) && is_array($entry['value']) ? $entry['value'] : array(),
            ));
        }
        if (!empty($entry['messaging']) && is_array($entry['messaging'])) {
            foreach ($entry['messaging'] as $message) {
                if (!is_array($message)) {
                    continue;
                }
                $parsed = $this->messageFields($message);
                if ($parsed === null) {
                    $notice = $this->noticePiece($message);
                    if ($notice) {
                        $out[] = $notice;
                    }
                    continue;
                }
                $eventId = $parsed['message_id'] !== '' ? ('igm_' . $parsed['message_id']) : ('igm_' . hash('sha256', json_encode($message)));
                $out[] = array(
                    'event_id' => $eventId,
                    'event_type' => 'instagram_message',
                    'kind' => 'message',
                    'payload' => $message,
                );
            }
        }
        if (!empty($entry['changes']) && is_array($entry['changes'])) {
            foreach ($entry['changes'] as $change) {
                if (!is_array($change)) {
                    continue;
                }
                $field = strtolower((string) ($change['field'] ?? ''));
                $value = isset($change['value']) && is_array($change['value']) ? $change['value'] : array();
                if ($field === 'messages' || $field === 'message' || $field === 'messaging') {
                    $parsed = $this->messageFields($value);
                    if ($parsed === null) {
                        $notice = $this->noticePiece($value);
                        if ($notice) {
                            $out[] = $notice;
                        }
                        continue;
                    }
                    $eventId = $parsed['message_id'] !== '' ? ('igm_' . $parsed['message_id']) : ('igm_' . hash('sha256', json_encode($change)));
                    $out[] = array(
                        'event_id' => $eventId,
                        'event_type' => 'instagram_message',
                        'kind' => 'message',
                        'payload' => $value,
                    );
                    continue;
                }
                $cid = (string) ($value['id'] ?? '');
                $eventId = $cid !== '' ? ('igc_' . $cid) : ('igc_' . hash('sha256', json_encode($change)));
                $kind = ($field === 'comments' || $field === 'live_comments') ? 'comment' : 'change';
                $out[] = array(
                    'event_id' => $eventId,
                    'event_type' => 'instagram_' . ($field !== '' ? $field : 'change'),
                    'kind' => $kind,
                    'payload' => $change,
                );
            }
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>|null
     */
    protected function messageFields(array $payload)
    {
        if ($this->isNonMessageEvent($payload)) {
            return null;
        }
        $message = array();
        if (isset($payload['message']) && is_array($payload['message'])) {
            $message = $payload['message'];
        } elseif (isset($payload['mid']) || array_key_exists('text', $payload)) {
            $message = $payload;
        }
        if (!$message || !empty($message['is_deleted']) || !empty($message['is_unsupported'])) {
            return null;
        }
        $text = trim((string) ($message['text'] ?? ''));
        $attachment = '';
        if (!empty($message['attachments']) && is_array($message['attachments'])) {
            $first = isset($message['attachments'][0]) && is_array($message['attachments'][0]) ? $message['attachments'][0] : array();
            $attachment = strtolower(trim((string) ($first['type'] ?? '')));
        }
        $isEcho = !empty($message['is_echo']);
        if ($text === '' && $attachment === '' && !$isEcho) {
            return null;
        }
        return array(
            'sender_id' => isset($payload['sender']['id']) ? trim((string) $payload['sender']['id']) : '',
            'recipient_id' => isset($payload['recipient']['id']) ? trim((string) $payload['recipient']['id']) : '',
            'message_id' => trim((string) ($message['mid'] ?? ($message['id'] ?? ''))),
            'text' => $text,
            'is_echo' => $isEcho,
            'attachment_type' => preg_replace('/[^a-z0-9_]/', '', $attachment),
        );
    }

    /**
     * @param array<string,mixed> $payload
     */
    protected function isNonMessageEvent(array $payload)
    {
        foreach (array('read', 'delivery', 'reaction', 'postback', 'referral', 'optin', 'policy-enforcement') as $key) {
            if (isset($payload[$key]) && (empty($payload['message']) || !is_array($payload['message']))) {
                return true;
            }
        }
        $message = isset($payload['message']) && is_array($payload['message']) ? $payload['message'] : array();
        return !empty($message['is_deleted']) || !empty($message['is_unsupported']);
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>|null
     */
    protected function noticePiece(array $payload)
    {
        if (!$this->isNonMessageEvent($payload)) {
            return null;
        }
        $mid = '';
        if (!empty($payload['delivery']['mids'][0])) {
            $mid = (string) $payload['delivery']['mids'][0];
        } elseif (!empty($payload['read']['mid'])) {
            $mid = (string) $payload['read']['mid'];
        } elseif (!empty($payload['reaction']['mid'])) {
            $mid = (string) $payload['reaction']['mid'];
        }
        $eventId = $mid !== '' ? ('ign_' . substr($mid, 0, 80)) : ('ign_' . substr(hash('sha256', json_encode($payload)), 0, 24));
        return array(
            'event_id' => $eventId,
            'event_type' => 'instagram_notice',
            'kind' => 'notice',
            'payload' => array('notice' => true),
        );
    }

    /**
     * @param array<string,mixed> $connection
     * @param array<string,mixed> $piece
     */
    protected function messageNeedsReplay(array $connection, array $piece)
    {
        $payload = isset($piece['payload']) && is_array($piece['payload']) ? $piece['payload'] : array();
        $parsed = $this->messageFields($payload);
        if ($parsed === null || $parsed['text'] === '' || !empty($parsed['is_echo']) || $parsed['message_id'] === '') {
            return false;
        }
        if (!$this->model->tableExists('crm_communication_messages') || !$this->model->db()->fieldExists('external_message_id', 'crm_communication_messages')) {
            return false;
        }
        $b = $this->model->db()->table('crm_communication_messages')->where('external_message_id', $parsed['message_id']);
        $companyId = (int) ($connection['company_id'] ?? 0);
        if ($companyId > 0 && $this->model->db()->fieldExists('company_id', 'crm_communication_messages')) {
            $b->where('company_id', $companyId);
        }
        return (int) $b->countAllResults() === 0;
    }

    protected function fallbackEventId(array $entry, string $raw): string
    {
        $id = (string) ($entry['id'] ?? '');
        $time = (string) ($entry['time'] ?? '');
        $basis = $id . '|' . $time . '|' . substr($raw, 0, 400);
        return 'ige_' . substr(hash('sha256', $basis), 0, 40);
    }

    protected function alreadyStored(string $eventId): bool
    {
        return $this->findStoredEvent($eventId) !== null;
    }

    protected function diagnosticReason(\Throwable $e)
    {
        $msg = trim($e->getMessage());
        $allowed = array(
            'Unattributed social inbound',
            'Instagram message has no sender',
            'Select an authorized branch',
            'the Instagram connection has no Factor brand',
        );
        foreach ($allowed as $prefix) {
            if (stripos($msg, $prefix) !== false) {
                return $prefix;
            }
        }
        return 'processing_error';
    }

    protected function connectionForAccount(string $igUserId): ?array
    {
        $igUserId = trim($igUserId);
        if ($igUserId === '' || !$this->model->tableExists('crm_social_connections')) {
            return null;
        }
        // Match the Instagram professional account id from the webhook entry.
        // Scope stays on that connection's company_id/brand_id only (no cross-company fallback).
        $match = (new SocialWebhookRouter())->match('instagram', array($igUserId));
        if (($match['status'] ?? '') === 'ambiguous') {
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'INSTAGRAM_ACCOUNT_NOT_FOUND', 'FAIL', array(
                'account_last4' => InstagramDiagnostics::last4($igUserId),
                'reason' => 'account_ambiguous',
            ));
            return null;
        }
        return isset($match['connection']) && is_array($match['connection']) ? $match['connection'] : null;
    }
}
