<?php

namespace App\Services\Crm\Social;

use App\Models\Sales\SalesBaseModel;
use App\Services\Crm\CrmAttributionService;
use App\Services\Crm\CrmCommunicationService;
use App\Services\Sales\SalesLeadService;

/**
 * Public campaign link. Source comes from the tracking code, never from the form.
 */
class SocialLeadCaptureService
{
    /** @var SalesBaseModel */
    protected $model;

    /** @var array<string,array<string,mixed>> */
    protected $instagramProfileCache = array();

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        (new SocialConnectionService());
    }

    public function view(string $code, string $visitorKey): array
    {
        $pack = $this->resolve($code);
        $this->visit($pack, $visitorKey, null);
        return $this->formPayload($pack);
    }

    public function submit(string $code, array $input, string $visitorKey): array
    {
        $pack = $this->resolve($code);
        $this->guardSpam($pack, $visitorKey);
        $name = trim((string) ($input['name'] ?? ''));
        $phone = preg_replace('/\s+/', '', (string) ($input['phone'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $company = trim((string) ($input['company'] ?? ''));
        $message = trim((string) ($input['message'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Name is required.');
        }
        if (!preg_match('/^[0-9+\-]{8,16}$/', (string) $phone)) {
            throw new \InvalidArgumentException('Enter a valid mobile number.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Enter a valid email address.');
        }
        $context = $this->contextFromPack($pack);
        $provider = (new SocialProviderRegistry())->get((string) $pack['channel']['provider_key']);
        $created = true;
        $ownerId = (int) ($pack['campaign']['owner_user_id'] ?? 0);
        if ($ownerId <= 0) {
            $ownerId = (int) ($pack['campaign']['created_by'] ?? 0);
        }
        $campaignId = (int) $pack['campaign']['id'];
        $campaignName = (string) ($pack['campaign']['name'] ?? '');
        $sourceName = (string) ($provider['source_name'] ?? $provider['label']);
        $payload = array(
            'origin_module' => 'crm',
            'name' => $name,
            'company' => $company !== '' ? $company : $name,
            'phone' => $phone,
            'email' => $email,
            'product_interest' => $message,
            'source' => $sourceName,
            'campaign_id' => $campaignId,
            'campaign' => $campaignName,
            'owner_user_id' => $ownerId,
            'skip_duplicate_check' => true,
        );
        try {
            $dto = (new SalesLeadService())->create($context, $payload);
        } catch (\InvalidArgumentException $e) {
            if (stripos($e->getMessage(), 'campaign') === false) {
                throw $e;
            }
            unset($payload['campaign_id']);
            $dto = (new SalesLeadService())->create($context, $payload);
        }
        $leadId = (int) ($dto['numeric_id'] ?? 0);
        $leadNo = (string) ($dto['id'] ?? '');
        $this->stampLead($leadId, $campaignId, $campaignName, $provider['key'], (string) $pack['link']['public_code'], $name, $phone, $email, $company, $message, $context);
        $this->touchCampaign($context, $leadId, $campaignId, $sourceName);
        $body = $message !== '' ? $message : 'Customer submitted the campaign lead form.';
        try {
            (new CrmCommunicationService())->createConversation($context, array(
                'channel' => $provider['key'],
                'contact_name' => $name,
                'contact_phone' => $phone,
                'contact_email' => $email,
                'subject' => 'Social campaign · ' . (string) ($pack['campaign']['name'] ?? ''),
                'body' => $sourceName . '. Campaign: ' . (string) ($pack['campaign']['name'] ?? '') . '. Lead form submitted. ' . $body,
                'direction' => 'Inbound',
                'linked_entity_type' => 'lead',
                'linked_entity_id' => $leadId,
            ));
        } catch (\Throwable $e) {
        }
        try {
            $this->model->db()->table('crm_campaign_tracking_links')->where('id', (int) $pack['link']['id'])->set('lead_count', 'lead_count+1', false)->update();
        } catch (\Throwable $e) {
        }
        try {
            $this->visit($pack, $visitorKey, $leadId);
        } catch (\Throwable $e) {
        }
        return array(
            'ok' => true,
            'created' => $created,
            'lead_no' => $leadNo,
            'message' => 'Thank you. Our team will contact you shortly.',
        );
    }

    public function fromInstagramInbound(array $context, array $connection, array $item, string $kind = 'comment', array $media = array()): array
    {
        if ($kind === 'message') {
            return $this->recordInstagramMessage($connection, $item);
        }
        $username = trim((string) ($item['username'] ?? ($item['from']['username'] ?? '')));
        $own = strtolower(trim((string) ($connection['account_username'] ?? '')));
        if ($username !== '' && $own !== '' && strtolower($username) === $own) {
            return array('ok' => true, 'skipped' => true, 'reason' => 'own_account');
        }
        $text = trim((string) ($item['text'] ?? ($item['message'] ?? '')));
        $fromId = trim((string) ($item['from_id'] ?? ($item['from']['id'] ?? ($item['sender']['id'] ?? ''))));
        $name = $username !== '' ? $username : ($fromId !== '' ? ('Instagram ' . $fromId) : 'Instagram user');
        $mediaId = trim((string) ($media['id'] ?? ($item['media_id'] ?? '')));
        $lead = $this->findInstagramLead($context, $name, $fromId);
        $created = false;
        if (!$lead) {
            $ownerId = (int) ($connection['connected_by'] ?? ($context['user_id'] ?? 0));
            $payload = array(
                'origin_module' => 'crm',
                'from_social' => 1,
                'name' => $name,
                'company' => $name,
                'phone' => '',
                'email' => '',
                'product_interest' => $text,
                'source' => 'Instagram',
                'owner_user_id' => $ownerId,
                'skip_duplicate_check' => true,
            );
            $lead = (new SalesLeadService())->create($this->ingestContext($context, $connection), $payload);
            $created = true;
            $leadId = (int) ($lead['numeric_id'] ?? 0);
            $this->stampInstagramLead($leadId, $name, $fromId, $mediaId, $kind);
        } else {
            $leadId = (int) ($lead['numeric_id'] ?? $lead['id'] ?? 0);
        }
        $subject = $kind === 'message' ? 'Instagram message' : ('Instagram comment' . ($mediaId !== '' ? (' · ' . $mediaId) : ''));
        $body = $text !== '' ? $text : ('[' . $kind . ']');
        if ($this->hasInstagramThread($context, $name, $body)) {
            return array(
                'ok' => true,
                'created' => $created,
                'lead_id' => $leadId,
                'username' => $name,
            );
        }
        try {
            (new CrmCommunicationService())->createConversation($this->ingestContext($context, $connection), array(
                'channel' => 'instagram',
                'contact_name' => $name,
                'contact_phone' => $fromId,
                'subject' => $subject,
                'body' => $body,
                'direction' => 'Inbound',
                'linked_entity_type' => 'lead',
                'linked_entity_id' => $leadId,
                'lead_id' => $leadId,
                'external_contact_id' => $fromId,
            ));
        } catch (\Throwable $e) {
        }
        return array(
            'ok' => true,
            'created' => $created,
            'lead_id' => $leadId,
            'username' => $name,
        );
    }

    /**
     * A direct message is a brand conversation. It does not require a lead or a campaign branch.
     *
     * @param array<string,mixed> $connection
     * @param array<string,mixed> $item
     * @return array<string,mixed>
     */
    protected function recordInstagramMessage(array $connection, array $item): array
    {
        $senderId = trim((string) ($item['from_id'] ?? ''));
        $recipientId = trim((string) ($item['recipient_id'] ?? ''));
        $businessIds = $this->instagramBusinessIds($connection);
        $senderIsBusiness = $senderId !== '' && isset($businessIds[$senderId]);
        $recipientIsBusiness = $recipientId !== '' && isset($businessIds[$recipientId]);
        $isEcho = !empty($item['is_echo']) || ($senderIsBusiness && $recipientId !== '' && !$recipientIsBusiness);
        $contactId = $this->instagramCustomerId($senderId, $recipientId, $senderIsBusiness, $recipientIsBusiness);
        $text = trim((string) ($item['text'] ?? ''));
        $attachment = strtolower(trim((string) ($item['attachment_type'] ?? '')));
        $mid = trim((string) ($item['message_id'] ?? ''));
        $meta = array(
            'sender_last4' => InstagramDiagnostics::last4($contactId !== '' ? $contactId : $senderId),
            'account_last4' => InstagramDiagnostics::last4((string) ($connection['external_account_id'] ?? '')),
            'sender_present' => $senderId !== '',
            'message_id_present' => $mid !== '',
            'message_id_suffix' => $mid !== '' ? substr($mid, -6) : '',
            'direction' => $isEcho || $senderIsBusiness ? 'out' : 'in',
            'is_echo' => $isEcho,
            'sender_is_business' => $senderIsBusiness,
            'has_text' => $text !== '',
            'text_length' => function_exists('mb_strlen') ? mb_strlen($text) : strlen($text),
            'attachment_type' => $attachment,
        );
        if ($contactId === '') {
            throw new \InvalidArgumentException('Instagram message has no sender.');
        }
        if ($isEcho && $text === '') {
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_SKIPPED_ECHO', 'PASS', $meta + array(
                'reason' => 'echo',
                'dedup' => 'echo_skipped',
            ));
            return array('ok' => true, 'skipped' => true, 'reason' => 'echo');
        }
        if ($text === '' && $attachment === '') {
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_SKIPPED_ECHO', 'PASS', $meta + array(
                'reason' => 'non_message_event',
                'dedup' => 'non_message',
            ));
            return array('ok' => true, 'skipped' => true, 'reason' => 'non_message_event');
        }
        $ctx = $this->instagramBrandContext($connection);
        if ($mid !== '' && $this->instagramExternalMessageExists($ctx, $mid)) {
            $this->rememberInstagramProfile($ctx, $connection, $contactId);
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_SKIPPED_DUPLICATE', 'PASS', $meta + array(
                'dedup' => $isEcho ? 'echo_duplicate' : 'duplicate_mid',
            ));
            return array('ok' => true, 'skipped' => true, 'reason' => 'duplicate');
        }
        $existingId = $this->instagramThreadId($ctx, $contactId);
        if ($isEcho && $existingId > 0 && $text !== '' && $this->instagramOutboundEchoExists($ctx, $existingId, $text)) {
            $this->rememberInstagramProfile($ctx, $connection, $contactId);
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_SKIPPED_ECHO', 'PASS', $meta + array(
                'conversation_id' => $existingId,
                'reason' => 'echo',
                'dedup' => 'echo_body_match',
            ));
            return array('ok' => true, 'skipped' => true, 'reason' => 'echo');
        }
        if ($isEcho && $existingId <= 0) {
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_SKIPPED_ECHO', 'PASS', $meta + array(
                'reason' => 'echo',
                'dedup' => 'echo_without_thread',
            ));
            return array('ok' => true, 'skipped' => true, 'reason' => 'echo');
        }
        $body = $text !== '' ? $text : $this->instagramAttachmentLabel($attachment);
        $direction = $isEcho ? 'Outbound' : 'Inbound';
        $profile = $this->rememberInstagramProfile($ctx, $connection, $contactId);
        $name = $profile['contact_name'] !== '' ? $profile['contact_name'] : $contactId;
        $comms = new CrmCommunicationService();
        if ($existingId > 0) {
            try {
                $saved = $comms->addMessage($ctx, $existingId, array(
                    'direction' => $direction,
                    'body' => $body,
                    'message_type' => $text !== '' ? 'Text' : 'Attachment',
                    'channel' => 'instagram',
                    'external_message_id' => $mid,
                    'sender_address' => $isEcho ? (string) ($connection['external_account_id'] ?? '') : $contactId,
                ), false);
            } catch (\Throwable $e) {
                InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_INSERT_FAILED', 'FAIL', $meta + array(
                    'conversation_id' => $existingId,
                    'reason' => 'message_insert_failed',
                    'dedup' => 'insert_failed',
                ));
                throw $e;
            }
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'CONVERSATION_UPDATED', 'PASS', $meta + array(
                'conversation_id' => $existingId,
                'stored_message_id' => (int) ($saved['id'] ?? 0),
                'dedup' => 'inserted',
                'username_result' => (string) ($profile['username_result'] ?? ''),
            ));
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_SAVED', 'PASS', $meta + array(
                'conversation_id' => $existingId,
                'stored_message_id' => (int) ($saved['id'] ?? 0),
                'dedup' => 'inserted',
                'username_result' => (string) ($profile['username_result'] ?? ''),
            ));
            if (!$isEcho && $text !== '') {
                try {
                    (new InstagramAutoReplyService())->queueInboundDm($connection, array(
                        'conversation_id' => $existingId,
                        'message_id' => $mid,
                        'text' => $text,
                        'contact_id' => $contactId,
                        'created' => false,
                    ));
                } catch (\Throwable $e) {
                    unset($e);
                }
            }
            return array('ok' => true, 'created' => false, 'conversation_id' => $existingId, 'username' => $name);
        }
        try {
            $created = $comms->createConversation($ctx, array(
                'channel' => 'instagram',
                'contact_name' => $name,
                'contact_phone' => $contactId,
                'external_contact_id' => $contactId,
                'subject' => 'Instagram message',
                'body' => $body,
                'direction' => $direction,
                'brand_shared' => true,
                'external_message_id' => $mid,
            ));
        } catch (\Throwable $e) {
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'CONVERSATION_INSERT_FAILED', 'FAIL', $meta + array(
                'reason' => 'conversation_insert_failed',
                'dedup' => 'insert_failed',
            ));
            throw $e;
        }
        $conversationId = (int) ($created['id'] ?? 0);
        if ($conversationId <= 0) {
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'CONVERSATION_INSERT_FAILED', 'FAIL', $meta + array(
                'reason' => 'conversation_id_missing',
                'dedup' => 'insert_failed',
            ));
            throw new \RuntimeException('Instagram conversation did not save.');
        }
        $this->rememberInstagramProfile($ctx, $connection, $contactId, $conversationId);
        InstagramDiagnostics::write(InstagramDiagnostics::current(), 'CONVERSATION_CREATED', 'PASS', $meta + array(
            'conversation_id' => $conversationId,
            'dedup' => 'inserted',
            'username_result' => (string) ($profile['username_result'] ?? ''),
        ));
        InstagramDiagnostics::write(InstagramDiagnostics::current(), 'MESSAGE_SAVED', 'PASS', $meta + array(
            'conversation_id' => $conversationId,
            'dedup' => 'inserted',
            'username_result' => (string) ($profile['username_result'] ?? ''),
        ));
        if (!$isEcho && $text !== '') {
            try {
                (new InstagramAutoReplyService())->queueInboundDm($connection, array(
                    'conversation_id' => $conversationId,
                    'message_id' => $mid,
                    'text' => $text,
                    'contact_id' => $contactId,
                    'created' => true,
                ));
            } catch (\Throwable $e) {
                unset($e);
            }
        }
        return array(
            'ok' => true,
            'created' => true,
            'conversation_id' => $conversationId,
            'username' => $name,
        );
    }

    /**
     * Refresh the display name on an existing Instagram thread. The scoped id is left unchanged.
     *
     * @param array<string,mixed> $context
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    public function refreshInstagramProfile(array $context, array $row)
    {
        $contactId = $this->instagramContactIdFromRow($row);
        if ($contactId === '' || strtolower((string) ($row['channel'] ?? '')) !== 'instagram') {
            return $row;
        }
        $connection = (new SocialConnectionService())->find($context, 'instagram');
        if (!$connection) {
            return $row;
        }
        $ctx = $this->instagramBrandContext($connection);
        $this->rememberInstagramProfile($ctx, $connection, $contactId, (int) ($row['id'] ?? 0));
        $fresh = $this->instagramConversationRow($ctx, (int) ($row['id'] ?? 0));
        return $fresh ?: $row;
    }

    /**
     * Fill messages that already reached the webhook but were not stored, then ask Graph once.
     * Graph history is optional and is ignored when Instagram does not return it.
     *
     * @param array<string,mixed> $context
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    public function refreshInstagramConversation(array $context, array $row)
    {
        $row = $this->refreshInstagramProfile($context, $row);
        $contactId = $this->instagramContactIdFromRow($row);
        if ($contactId === '' || !$this->model->tableExists('crm_social_webhook_events')) {
            return $row;
        }
        $connection = (new SocialConnectionService())->find($context, 'instagram');
        if (!$connection) {
            return $row;
        }
        $ctx = $this->instagramBrandContext($connection);
        $conversationId = (int) ($row['id'] ?? 0);
        $this->replayInstagramWebhookMessages($ctx, $connection, $conversationId, $contactId);
        $this->importInstagramHistory($ctx, $connection, $row, $contactId);
        $fresh = $this->instagramConversationRow($ctx, $conversationId);
        return $fresh ?: $row;
    }

    /**
     * @param array<string,mixed> $connection
     * @return array<string,bool>
     */
    protected function instagramBusinessIds(array $connection)
    {
        $ids = array();
        foreach (array('external_account_id', 'external_page_id', 'external_business_id') as $key) {
            $id = trim((string) ($connection[$key] ?? ''));
            if ($id !== '') {
                $ids[$id] = true;
            }
        }
        return $ids;
    }

    protected function instagramCustomerId($senderId, $recipientId, $senderIsBusiness, $recipientIsBusiness)
    {
        $senderId = trim((string) $senderId);
        $recipientId = trim((string) $recipientId);
        if ($senderIsBusiness && $recipientId !== '' && !$recipientIsBusiness) {
            return $recipientId;
        }
        if (!$senderIsBusiness && $senderId !== '') {
            return $senderId;
        }
        if (!$recipientIsBusiness && $recipientId !== '') {
            return $recipientId;
        }
        return $senderId !== '' ? $senderId : $recipientId;
    }

    protected function instagramAttachmentLabel($type)
    {
        $type = strtolower(trim((string) $type));
        $labels = array(
            'image' => 'Photo',
            'video' => 'Video',
            'audio' => 'Audio',
            'file' => 'File',
            'share' => 'Shared post',
            'story_mention' => 'Story mention',
            'ig_reel' => 'Reel',
        );
        return isset($labels[$type]) ? $labels[$type] : 'Attachment';
    }

    /**
     * @param array<string,mixed> $connection
     * @return array<string,mixed>
     */
    protected function instagramBrandContext(array $connection)
    {
        $brandCtx = array(
            'company_id' => (int) ($connection['company_id'] ?? 0),
            'brand_id' => (int) ($connection['brand_id'] ?? 0),
            'user_id' => (int) ($connection['connected_by'] ?? 0),
        );
        $factorBrand = $this->model->factorBrandId($brandCtx);
        if ($factorBrand === '') {
            throw new \InvalidArgumentException('Unattributed social inbound: the Instagram connection has no Factor brand.');
        }
        return $this->model->brandWideContext(array(
            'company_id' => (int) $brandCtx['company_id'],
            'brand_id' => (int) $brandCtx['brand_id'],
            'user_id' => (int) $brandCtx['user_id'],
            'factor_brand_id' => $factorBrand,
            'can_access' => true,
            'permissions' => array('communications.reply', 'communications.view', 'crm.view', 'leads.view'),
            'access_scope' => 'company',
            'is_admin' => true,
            'include_brand_shared_rows' => 1,
        ));
    }

    /**
     * @param array<string,mixed> $context
     */
    protected function instagramExternalMessageExists(array $context, $mid)
    {
        $mid = trim((string) $mid);
        if ($mid === '' || !$this->model->tableExists('crm_communication_messages')) {
            return false;
        }
        if (!$this->model->db()->fieldExists('external_message_id', 'crm_communication_messages')) {
            return false;
        }
        $b = $this->model->db()->table('crm_communication_messages')->where('external_message_id', $mid);
        $companyId = (int) ($context['company_id'] ?? 0);
        if ($companyId > 0 && $this->model->db()->fieldExists('company_id', 'crm_communication_messages')) {
            $b->where('company_id', $companyId);
        }
        return (int) $b->countAllResults() > 0;
    }

    /**
     * @param array<string,mixed> $context
     */
    protected function instagramOutboundEchoExists(array $context, $conversationId, $body)
    {
        $conversationId = (int) $conversationId;
        $body = trim((string) $body);
        if ($conversationId <= 0 || $body === '' || !$this->model->tableExists('crm_communication_messages')) {
            return false;
        }
        $b = $this->model->db()->table('crm_communication_messages')
            ->where('communication_id', $conversationId)
            ->where('body', $body)
            ->where('sent_at >=', date('Y-m-d H:i:s', time() - 180));
        $b->groupStart()->where('direction', 'out')->orWhere('direction', 'Outbound')->groupEnd();
        $companyId = (int) ($context['company_id'] ?? 0);
        if ($companyId > 0 && $this->model->db()->fieldExists('company_id', 'crm_communication_messages')) {
            $b->where('company_id', $companyId);
        }
        return (int) $b->countAllResults() > 0;
    }

    /**
     * @param array<string,mixed> $row
     */
    protected function instagramContactIdFromRow(array $row)
    {
        foreach (array('external_contact_id', 'contact_phone', 'contact_name') as $key) {
            $value = trim((string) ($row[$key] ?? ''));
            if (preg_match('/^[0-9]{8,}$/', $value)) {
                return $value;
            }
        }
        return '';
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $connection
     * @return array{contact_name:string,username_result:string}
     */
    protected function rememberInstagramProfile(array $context, array $connection, $contactId, $conversationId = 0)
    {
        $contactId = trim((string) $contactId);
        $result = array('contact_name' => $contactId, 'username_result' => 'skipped');
        if ($contactId === '') {
            return $result;
        }
        $conversationId = (int) $conversationId;
        if ($conversationId <= 0) {
            $conversationId = $this->instagramThreadId($context, $contactId);
        }
        $row = $conversationId > 0 ? $this->instagramConversationRow($context, $conversationId) : null;
        $currentName = $row ? trim((string) ($row['contact_name'] ?? '')) : '';
        if ($this->instagramNameIsVerified($currentName)) {
            $result['contact_name'] = $currentName;
            $result['username_result'] = 'skipped';
            return $result;
        }
        $meta = $this->instagramMeta($row);
        $checked = isset($meta['profile_checked_at']) ? strtotime((string) $meta['profile_checked_at']) : false;
        if ($checked !== false && (time() - $checked) < 120 && empty($meta['username'])) {
            return $result;
        }
        if (isset($this->instagramProfileCache[$contactId])) {
            $profile = $this->instagramProfileCache[$contactId];
            if ($row) {
                $this->storeInstagramProfile($context, $row, $contactId, $profile, (string) ($profile['username_result'] ?? 'failed'));
            }
            $username = ltrim(trim((string) ($profile['username'] ?? '')), '@');
            if ($username !== '' && !preg_match('/^\d+$/', $username)) {
                $result['contact_name'] = '@' . $username;
                $result['username_result'] = 'succeeded';
            }
            return $result;
        }
        $token = '';
        try {
            $token = (new SocialConnectionService())->tokenFor($context, 'instagram');
        } catch (\Throwable $e) {
            $token = '';
        }
        $profile = array('ok' => false, 'http_status' => 0, 'error_code' => null, 'username' => '', 'name' => '', 'profile_pic' => '');
        if ($token !== '') {
            try {
                $profile = (new InstagramLoginService())->messagingProfile($token, $contactId);
            } catch (\Throwable $e) {
                $profile['ok'] = false;
            }
        }
        $username = ltrim(trim((string) ($profile['username'] ?? '')), '@');
        $profile['username_result'] = ($username !== '' && !preg_match('/^\d+$/', $username)) ? 'succeeded' : 'failed';
        $this->instagramProfileCache[$contactId] = $profile;
        if ($profile['username_result'] === 'succeeded') {
            $result['contact_name'] = '@' . $username;
            $result['username_result'] = 'succeeded';
        } else {
            $result['username_result'] = 'failed';
        }
        if ($row) {
            $this->storeInstagramProfile($context, $row, $contactId, $profile, (string) $result['username_result']);
            if ($result['username_result'] === 'succeeded') {
                $result['contact_name'] = '@' . $username;
            } elseif ($currentName !== '') {
                $result['contact_name'] = $currentName;
            }
        }
        if (InstagramDiagnostics::current() !== '') {
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'USERNAME_LOOKUP', $result['username_result'] === 'succeeded' ? 'PASS' : 'FAIL', array(
                'sender_last4' => InstagramDiagnostics::last4($contactId),
                'account_last4' => InstagramDiagnostics::last4((string) ($connection['external_account_id'] ?? '')),
                'conversation_id' => $conversationId,
                'username_result' => (string) $result['username_result'],
                'username_attempted' => $token !== '',
                'http_status' => (int) ($profile['http_status'] ?? 0),
                'graph_error_code' => (int) ($profile['error_code'] ?? 0),
                'sender_present' => true,
            ));
        }
        return $result;
    }

    /**
     * @param array<string,mixed>|null $row
     * @return array<string,mixed>
     */
    protected function instagramMeta($row)
    {
        if (!$row || empty($row['meta_json'])) {
            return array();
        }
        $decoded = json_decode((string) $row['meta_json'], true);
        if (!is_array($decoded) || empty($decoded['instagram']) || !is_array($decoded['instagram'])) {
            return array();
        }
        return $decoded['instagram'];
    }

    protected function instagramNameIsVerified($name)
    {
        $name = trim((string) $name);
        return $name !== '' && strpos($name, '@') === 0 && !preg_match('/^@\d+$/', $name);
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $row
     * @param array<string,mixed> $profile
     */
    protected function storeInstagramProfile(array $context, array $row, $contactId, array $profile, $usernameResult)
    {
        $conversationId = (int) ($row['id'] ?? 0);
        if ($conversationId <= 0) {
            return;
        }
        $updates = array();
        $username = ltrim(trim((string) ($profile['username'] ?? '')), '@');
        $current = trim((string) ($row['contact_name'] ?? ''));
        if ($username !== '' && !preg_match('/^\d+$/', $username) && !$this->instagramNameIsVerified($current)) {
            $updates['contact_name'] = '@' . $username;
        }
        if ($this->model->db()->fieldExists('meta_json', 'crm_communications')) {
            $decoded = array();
            if (!empty($row['meta_json'])) {
                $parsed = json_decode((string) $row['meta_json'], true);
                if (is_array($parsed)) {
                    $decoded = $parsed;
                }
            }
            $ig = isset($decoded['instagram']) && is_array($decoded['instagram']) ? $decoded['instagram'] : array();
            $ig['igsid'] = (string) $contactId;
            $ig['profile_checked_at'] = date('c');
            if ($username !== '' && !preg_match('/^\d+$/', $username)) {
                $ig['username'] = $username;
            }
            $display = trim((string) ($profile['name'] ?? ''));
            if ($display !== '' && !preg_match('/^\d+$/', $display)) {
                $ig['name'] = $display;
            }
            $pic = trim((string) ($profile['profile_pic'] ?? ''));
            if (stripos($pic, 'https://') === 0 && strlen($pic) <= 500) {
                $ig['profile_pic'] = $pic;
            }
            $ig['username_result'] = (string) $usernameResult;
            $decoded['instagram'] = $ig;
            $updates['meta_json'] = json_encode($decoded);
        }
        if ($updates) {
            $save = $this->model->db()->table('crm_communications')->where('id', $conversationId);
            $companyId = (int) ($row['company_id'] ?? ($context['company_id'] ?? 0));
            $brandId = (int) ($row['brand_id'] ?? ($context['brand_id'] ?? 0));
            if ($companyId > 0 && $this->model->db()->fieldExists('company_id', 'crm_communications')) {
                $save->where('company_id', $companyId);
            }
            if ($brandId > 0 && $this->model->db()->fieldExists('brand_id', 'crm_communications')) {
                $save->where('brand_id', $brandId);
            }
            $save->update($updates);
        }
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>|null
     */
    protected function instagramConversationRow(array $context, $conversationId)
    {
        $conversationId = (int) $conversationId;
        if ($conversationId <= 0 || !$this->model->tableExists('crm_communications')) {
            return null;
        }
        $b = $this->model->db()->table('crm_communications')->where('id', $conversationId);
        $b->where('deleted_at IS NULL', null, false);
        $companyId = (int) ($context['company_id'] ?? 0);
        $brandId = (int) ($context['brand_id'] ?? 0);
        if ($companyId > 0 && $this->model->db()->fieldExists('company_id', 'crm_communications')) {
            $b->where('company_id', $companyId);
        }
        if ($brandId > 0 && $this->model->db()->fieldExists('brand_id', 'crm_communications')) {
            $b->where('brand_id', $brandId);
        }
        $row = $b->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $connection
     */
    protected function replayInstagramWebhookMessages(array $context, array $connection, $conversationId, $contactId)
    {
        $conversationId = (int) $conversationId;
        $contactId = trim((string) $contactId);
        if ($conversationId <= 0 || $contactId === '' || !$this->model->tableExists('crm_social_webhook_events')) {
            return;
        }
        if (!$this->model->tableExists('crm_communication_messages') || !$this->model->db()->fieldExists('external_message_id', 'crm_communication_messages')) {
            return;
        }
        $b = $this->model->db()->table('crm_social_webhook_events')
            ->where('provider_key', 'instagram')
            ->where('event_type', 'instagram_message')
            ->orderBy('id', 'DESC')
            ->limit(40);
        $companyId = (int) ($connection['company_id'] ?? 0);
        $brandId = (int) ($connection['brand_id'] ?? 0);
        if ($companyId > 0 && $this->model->db()->fieldExists('company_id', 'crm_social_webhook_events')) {
            $b->where('company_id', $companyId);
        }
        if ($brandId > 0 && $this->model->db()->fieldExists('brand_id', 'crm_social_webhook_events')) {
            $b->where('brand_id', $brandId);
        }
        $rows = $b->get()->getResultArray();
        $comms = new CrmCommunicationService();
        foreach ($rows as $event) {
            $payload = json_decode((string) ($event['payload_json'] ?? ''), true);
            if (!is_array($payload)) {
                continue;
            }
            $message = isset($payload['message']) && is_array($payload['message']) ? $payload['message'] : array();
            if (!$message || !empty($message['is_echo']) || !empty($message['is_deleted']) || !empty($message['is_unsupported'])) {
                continue;
            }
            $text = trim((string) ($message['text'] ?? ''));
            $mid = trim((string) ($message['mid'] ?? ''));
            $senderId = isset($payload['sender']['id']) ? trim((string) $payload['sender']['id']) : '';
            if ($text === '' || $mid === '' || $senderId !== $contactId) {
                continue;
            }
            if ($this->instagramExternalMessageExists($context, $mid)) {
                continue;
            }
            try {
                $comms->addMessage($context, $conversationId, array(
                    'direction' => 'Inbound',
                    'body' => $text,
                    'channel' => 'instagram',
                    'external_message_id' => $mid,
                    'sender_address' => $contactId,
                    'sent_at' => (string) ($event['created_at'] ?? ''),
                    'skip_thread_touch' => true,
                ), false);
            } catch (\Throwable $e) {
            }
        }
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $connection
     * @param array<string,mixed> $row
     */
    protected function importInstagramHistory(array $context, array $connection, array $row, $contactId)
    {
        if (!$this->model->tableExists('crm_communication_messages') || !$this->model->db()->fieldExists('external_message_id', 'crm_communication_messages')) {
            return;
        }
        $meta = $this->instagramMeta($row);
        $checked = isset($meta['history_checked_at']) ? strtotime((string) $meta['history_checked_at']) : false;
        if ($checked !== false && (time() - $checked) < 600) {
            return;
        }
        $token = '';
        try {
            $token = (new SocialConnectionService())->tokenFor($context, 'instagram');
        } catch (\Throwable $e) {
            $token = '';
        }
        $http = 0;
        $code = 0;
        $imported = 0;
        $reason = 'history_unavailable';
        if ($token !== '') {
            try {
                $history = (new InstagramLoginService())->recentDirectMessages(
                    $token,
                    (string) ($connection['external_account_id'] ?? ''),
                    (string) $contactId
                );
                $http = (int) ($history['http_status'] ?? 0);
                $code = (int) ($history['error_code'] ?? 0);
                if (empty($history['ok'])) {
                    $reason = 'history_unavailable';
                } elseif (empty($history['items'])) {
                    $reason = 'history_empty';
                } else {
                    $reason = 'history_imported';
                    $businessIds = $this->instagramBusinessIds($connection);
                    $comms = new CrmCommunicationService();
                    foreach ($history['items'] as $message) {
                        if (!is_array($message)) {
                            continue;
                        }
                        $mid = trim((string) ($message['id'] ?? ''));
                        $text = trim((string) ($message['text'] ?? ''));
                        $fromId = trim((string) ($message['from_id'] ?? ''));
                        if ($mid === '' || $text === '' || $this->instagramExternalMessageExists($context, $mid)) {
                            continue;
                        }
                        if ($fromId !== (string) $contactId && !isset($businessIds[$fromId])) {
                            continue;
                        }
                        $comms->addMessage($context, (int) ($row['id'] ?? 0), array(
                            'direction' => isset($businessIds[$fromId]) ? 'Outbound' : 'Inbound',
                            'body' => $text,
                            'channel' => 'instagram',
                            'external_message_id' => $mid,
                            'sender_address' => $fromId,
                            'sent_at' => (string) ($message['created_time'] ?? ''),
                            'skip_thread_touch' => true,
                        ), false);
                        $imported++;
                    }
                    $participantUser = ltrim(trim((string) ($history['username'] ?? '')), '@');
                    if ($participantUser !== '' && !preg_match('/^\d+$/', $participantUser)) {
                        $profile = array(
                            'username' => $participantUser,
                            'name' => (string) ($history['name'] ?? ''),
                            'profile_pic' => '',
                        );
                        $storedRow = $this->instagramConversationRow($context, (int) ($row['id'] ?? 0));
                        $this->storeInstagramProfile($context, $storedRow ?: $row, $contactId, $profile, 'succeeded');
                    }
                }
            } catch (\Throwable $e) {
                $reason = 'history_unavailable';
            }
        }
        $this->stampInstagramHistoryCheck($context, $row);
        if (InstagramDiagnostics::current() !== '') {
            InstagramDiagnostics::write(InstagramDiagnostics::current(), 'HISTORY_SYNC', $imported > 0 ? 'PASS' : 'FAIL', array(
                'conversation_id' => (int) ($row['id'] ?? 0),
                'sender_last4' => InstagramDiagnostics::last4($contactId),
                'http_status' => $http,
                'graph_error_code' => $code,
                'dedup' => $reason,
                'message_count' => $imported,
            ));
        }
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $row
     */
    protected function stampInstagramHistoryCheck(array $context, array $row)
    {
        $conversationId = (int) ($row['id'] ?? 0);
        if ($conversationId <= 0 || !$this->model->db()->fieldExists('meta_json', 'crm_communications')) {
            return;
        }
        $fresh = $this->instagramConversationRow($context, $conversationId);
        if ($fresh) {
            $row = $fresh;
        }
        $decoded = array();
        if (!empty($row['meta_json'])) {
            $parsed = json_decode((string) $row['meta_json'], true);
            if (is_array($parsed)) {
                $decoded = $parsed;
            }
        }
        if (!isset($decoded['instagram']) || !is_array($decoded['instagram'])) {
            $decoded['instagram'] = array();
        }
        $decoded['instagram']['history_checked_at'] = date('c');
        $save = $this->model->db()->table('crm_communications')->where('id', $conversationId);
        $companyId = (int) ($row['company_id'] ?? 0);
        $brandId = (int) ($row['brand_id'] ?? 0);
        if ($companyId > 0 && $this->model->db()->fieldExists('company_id', 'crm_communications')) {
            $save->where('company_id', $companyId);
        }
        if ($brandId > 0 && $this->model->db()->fieldExists('brand_id', 'crm_communications')) {
            $save->where('brand_id', $brandId);
        }
        $save->update(array(
            'meta_json' => json_encode($decoded),
        ));
    }

    protected function instagramThreadId(array $context, string $contactId): int
    {
        if ($contactId === '' || !$this->model->tableExists('crm_communications')) {
            return 0;
        }
        $b = $this->model->db()->table('crm_communications');
        $this->model->applyTenant($b, $context);
        $b->where('channel', 'instagram');
        $b->where('deleted_at IS NULL', null, false);
        if ($this->model->db()->fieldExists('external_contact_id', 'crm_communications')) {
            $b->where('external_contact_id', $contactId);
        } else {
            $b->where('contact_phone', $contactId);
        }
        $row = $b->orderBy('id', 'DESC')->get()->getRowArray();
        return $row ? (int) $row['id'] : 0;
    }

    /**
     * Brand-shared social connections do not identify a Factor branch.
     * Untrusted request/session ownership fields are ignored.
     * Ownership comes only from a server-stored campaign parent, or a staff destination
     * already authorized via SalesFactorOwnershipService (internal flag only).
     */
    protected function ingestContext(array $context, array $connection): array
    {
        // Never treat caller-supplied ownership keys as authority.
        $factorBrand = '';
        $factorBranch = '';
        $parentCampaignId = (int) ($context['campaign_id'] ?? 0);
        if ($parentCampaignId > 0) {
            if (!$this->model->tableExists('crm_campaigns')) {
                throw new \RuntimeException('Campaign schema is not available (crm_campaigns missing).', 503);
            }
            $camp = $this->model->db()->table('crm_campaigns')->where('id', $parentCampaignId)->get()->getRowArray();
            if (!$camp) {
                throw new \InvalidArgumentException('Campaign not found for social inbound attribution.');
            }
            $factorBrand = strtoupper(trim((string) ($camp['factor_brand_id'] ?? '')));
            $factorBranch = strtoupper(trim((string) ($camp['factor_branch_id'] ?? '')));
        } elseif (!empty($context['_staff_destination_authorized']) && is_array($context['_staff_destination_authorized'])) {
            $auth = $context['_staff_destination_authorized'];
            $factorBrand = strtoupper(trim((string) ($auth['factor_brand_id'] ?? '')));
            $factorBranch = strtoupper(trim((string) ($auth['factor_branch_id'] ?? '')));
        }
        if ($factorBrand === '' || $factorBranch === '') {
            throw new \InvalidArgumentException(
                'Unattributed social inbound: no Factor branch ownership. Route through a branch-owned campaign link, or an authorized brand-level attribution queue.'
            );
        }
        return array(
            'user_id' => (int) ($context['user_id'] ?? ($connection['connected_by'] ?? 0)),
            'company_id' => (int) ($context['company_id'] ?? ($connection['company_id'] ?? 1)),
            'brand_id' => (int) ($context['brand_id'] ?? ($connection['brand_id'] ?? 1)),
            'factor_brand_id' => $factorBrand,
            'factor_branch_id' => $factorBranch,
            'branch_scope' => 'branch',
            'can_access' => true,
            'permissions' => array('sales.*', 'crm.*', 'leads.create', 'leads.view', 'communications.view', 'communications.reply', 'crm.view'),
            'access_scope' => 'company',
            'is_admin' => true,
            'modules' => array('crm' => true, 'sales' => true),
        );
    }

    protected function hasInstagramThread(array $context, string $name, string $body): bool
    {
        if (!$this->model->tableExists('crm_communications')) {
            return false;
        }
        $b = $this->model->db()->table('crm_communications');
        $this->model->applyTenant($b, $context);
        $b->where('channel', 'instagram')->where('contact_name', $name);
        if ($body !== '') {
            $b->where('last_message', mb_substr($body, 0, 480));
        }
        return $b->countAllResults() > 0;
    }

    protected function findInstagramLead(array $context, string $name, string $fromId): ?array
    {
        if (!$this->model->tableExists('sales_leads')) {
            return null;
        }
        $b = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($b, $context);
        $b->groupStart()->where('name', $name)->orWhere('company_name', $name)->groupEnd();
        if ($this->model->db()->fieldExists('source_provider', 'sales_leads')) {
            $b->where('source_provider', 'instagram');
        } elseif ($this->model->db()->fieldExists('source', 'sales_leads')) {
            $b->where('source', 'Instagram');
        }
        $b->orderBy('id', 'DESC')->limit(1);
        $row = $b->get()->getRowArray();
        if ($row) {
            $row['numeric_id'] = (int) $row['id'];
        }
        return $row ?: null;
    }

    protected function stampInstagramLead(int $leadId, string $username, string $fromId, string $mediaId, string $kind): void
    {
        if ($leadId <= 0) {
            return;
        }
        $data = array('updated_at' => date('Y-m-d H:i:s'));
        if ($this->model->db()->fieldExists('origin_module', 'sales_leads')) {
            $data['origin_module'] = 'crm';
        }
        if ($this->model->db()->fieldExists('source_type', 'sales_leads')) {
            $data['source_type'] = 'instagram_' . $kind;
        }
        if ($this->model->db()->fieldExists('source_provider', 'sales_leads')) {
            $data['source_provider'] = 'instagram';
        }
        if ($this->model->db()->fieldExists('source', 'sales_leads')) {
            $data['source'] = 'Instagram';
        }
        if ($this->model->db()->fieldExists('custom_json', 'sales_leads')) {
            $data['custom_json'] = json_encode(array(
                'instagram' => array(
                    'username' => $username,
                    'from_id' => $fromId,
                    'media_id' => $mediaId,
                    'kind' => $kind,
                    'at' => date('Y-m-d H:i:s'),
                ),
            ));
        }
        try {
            $this->model->db()->table('sales_leads')->where('id', $leadId)->update($data);
        } catch (\Throwable $e) {
        }
    }

    protected function resolve(string $code): array
    {
        $code = trim($code);
        if (!preg_match('/^[A-Za-z0-9]{6,16}$/', $code)) {
            throw new \InvalidArgumentException('This link is not valid.');
        }
        $link = $this->model->db()->table('crm_campaign_tracking_links')->where('public_code', $code)->where('status', 'active')->get()->getRowArray();
        if (!$link) {
            throw new \InvalidArgumentException('This link is not valid.');
        }
        $channel = $this->model->db()->table('crm_campaign_channels')->where('id', (int) $link['campaign_channel_id'])->get()->getRowArray();
        $campaign = $this->model->db()->table('crm_campaigns')->where('id', (int) $link['campaign_id'])->get()->getRowArray();
        if (!$channel || !$campaign || (int) $channel['company_id'] !== (int) $link['company_id'] || (int) $channel['brand_id'] !== (int) $link['brand_id']) {
            throw new \InvalidArgumentException('This link is not valid.');
        }
        if (!empty($campaign['deleted_at'])) {
            throw new \InvalidArgumentException('This campaign is no longer accepting submissions.');
        }
        $campStatus = strtolower(trim((string) ($campaign['status'] ?? '')));
        if (in_array($campStatus, array('cancelled', 'failed'), true)) {
            throw new \InvalidArgumentException('This campaign is no longer accepting submissions.');
        }
        // Ownership comes only from server-stored link/campaign rows — never from URL params.
        $factorBrand = strtoupper(trim((string) ($link['factor_brand_id'] ?? $campaign['factor_brand_id'] ?? '')));
        $factorBranch = strtoupper(trim((string) ($link['factor_branch_id'] ?? $campaign['factor_branch_id'] ?? '')));
        if ($factorBrand === '' || $factorBranch === '') {
            throw new \InvalidArgumentException('This link is missing Factor branch ownership and cannot accept leads.');
        }
        $linkBrand = strtoupper(trim((string) ($link['factor_brand_id'] ?? '')));
        $campBrand = strtoupper(trim((string) ($campaign['factor_brand_id'] ?? '')));
        $linkBranch = strtoupper(trim((string) ($link['factor_branch_id'] ?? '')));
        $campBranch = strtoupper(trim((string) ($campaign['factor_branch_id'] ?? '')));
        if ($linkBrand !== '' && $campBrand !== '' && strcasecmp($linkBrand, $campBrand) !== 0) {
            throw new \InvalidArgumentException('This link is not valid.');
        }
        if ($linkBranch !== '' && $campBranch !== '' && strcasecmp($linkBranch, $campBranch) !== 0) {
            throw new \InvalidArgumentException('This link is not valid.');
        }
        return array('link' => $link, 'channel' => $channel, 'campaign' => $campaign);
    }

    protected function formPayload(array $pack): array
    {
        $provider = (new SocialProviderRegistry())->get((string) $pack['channel']['provider_key']);
        return array(
            'campaign' => (string) ($pack['campaign']['name'] ?? ''),
            'theme' => (string) ($pack['channel']['theme'] ?? ''),
            'provider_label' => $provider['label'],
            'code' => (string) $pack['link']['public_code'],
        );
    }

    protected function stampLead(int $leadId, int $campaignId, string $campaignName, string $providerKey, string $code, string $name, string $phone, string $email, string $company, string $message, array $context = array()): void
    {
        if ($leadId <= 0) {
            return;
        }
        $data = array();
        if ($this->model->db()->fieldExists('origin_module', 'sales_leads')) {
            $data['origin_module'] = 'crm';
        }
        $factorBranch = trim((string) ($context['factor_branch_id'] ?? ''));
        $factorBrand = trim((string) ($context['factor_brand_id'] ?? ''));
        if ($factorBranch !== '' && $this->model->db()->fieldExists('factor_branch_id', 'sales_leads')) {
            $data['factor_branch_id'] = $factorBranch;
        }
        if ($factorBrand !== '' && $this->model->db()->fieldExists('factor_brand_id', 'sales_leads')) {
            $data['factor_brand_id'] = $factorBrand;
        }
        if ($campaignId > 0 && $this->model->db()->fieldExists('campaign_id', 'sales_leads')) {
            $data['campaign_id'] = $campaignId;
        }
        if ($campaignName !== '' && $this->model->db()->fieldExists('campaign', 'sales_leads')) {
            $data['campaign'] = $campaignName;
        }
        if ($this->model->db()->fieldExists('source_type', 'sales_leads')) {
            $data['source_type'] = 'social_campaign';
        }
        if ($this->model->db()->fieldExists('source_provider', 'sales_leads')) {
            $data['source_provider'] = $providerKey;
        }
        if ($this->model->db()->fieldExists('social_tracking_code', 'sales_leads')) {
            $data['social_tracking_code'] = $code;
        }
        $provider = (new SocialProviderRegistry())->get($providerKey);
        if ($this->model->db()->fieldExists('custom_json', 'sales_leads')) {
            $data['custom_json'] = $this->socialFormJson(array(), $name, $phone, $email, $company, $message, (string) ($provider['source_name'] ?? $provider['label']), $campaignName);
        }
        $data['updated_at'] = date('Y-m-d H:i:s');
        try {
            $this->model->db()->table('sales_leads')->where('id', $leadId)->update($data);
        } catch (\Throwable $e) {
        }
    }

    protected function touchCampaign(array $context, int $leadId, int $campaignId, string $sourceName): void
    {
        if ($leadId <= 0) {
            return;
        }
        try {
            (new CrmAttributionService())->recordTouch($context, $leadId, array(
                'campaign_id' => $campaignId,
                'source_name' => $sourceName,
                'touch_type' => 'campaign_form',
            ));
        } catch (\Throwable $e) {
        }
    }

    protected function socialFormJson(array $prior, string $name, string $phone, string $email, string $company, string $message, string $sourceName, string $campaignName): string
    {
        $prior['social_form'] = array(
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'company' => $company,
            'message' => $message,
            'source' => $sourceName,
            'campaign' => $campaignName,
            'at' => date('Y-m-d H:i:s'),
        );
        return json_encode($prior);
    }

    protected function visit(array $pack, string $visitorKey, ?int $leadId): void
    {
        $this->model->db()->table('crm_campaign_link_visits')->insert(array(
            'tracking_link_id' => (int) $pack['link']['id'],
            'campaign_id' => (int) $pack['campaign']['id'],
            'campaign_channel_id' => (int) $pack['channel']['id'],
            'visitor_key' => $visitorKey !== '' ? $visitorKey : null,
            'lead_id' => $leadId,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        if ($leadId === null) {
            $this->model->db()->table('crm_campaign_tracking_links')->where('id', (int) $pack['link']['id'])->set('click_count', 'click_count+1', false)->update();
        }
    }

    protected function guardSpam(array $pack, string $visitorKey): void
    {
        if ($visitorKey === '') {
            return;
        }
        $since = date('Y-m-d H:i:s', time() - 120);
        $recent = $this->model->db()->table('crm_campaign_link_visits')
            ->where('tracking_link_id', (int) $pack['link']['id'])
            ->where('visitor_key', $visitorKey)
            ->where('lead_id IS NOT NULL', null, false)
            ->where('created_at >=', $since)
            ->countAllResults();
        if ($recent > 0) {
            throw new \InvalidArgumentException('This form was just submitted. Please wait a moment.');
        }
    }

    protected function context(array $campaign): array
    {
        return $this->contextFromPack(array('campaign' => $campaign, 'link' => array()));
    }

    /**
     * Inbound public lead inherits the branch that generated the tracking link /
     * campaign, not the viewer's current Applist branch and not URL query params.
     */
    protected function contextFromPack(array $pack): array
    {
        $campaign = isset($pack['campaign']) && is_array($pack['campaign']) ? $pack['campaign'] : array();
        $link = isset($pack['link']) && is_array($pack['link']) ? $pack['link'] : array();
        $factorBrand = strtoupper(trim((string) ($link['factor_brand_id'] ?? $campaign['factor_brand_id'] ?? '')));
        $factorBranch = strtoupper(trim((string) ($link['factor_branch_id'] ?? $campaign['factor_branch_id'] ?? '')));
        if ($factorBrand === '' || $factorBranch === '') {
            throw new \InvalidArgumentException('This form has no Factor branch ownership and cannot accept leads.');
        }
        return array(
            'user_id' => (int) ($campaign['created_by'] ?? ($campaign['owner_user_id'] ?? 0)),
            'company_id' => (int) ($campaign['company_id'] ?? 1),
            'brand_id' => (int) ($campaign['brand_id'] ?? 1),
            'factor_brand_id' => $factorBrand,
            'factor_branch_id' => $factorBranch,
            'branch_scope' => 'branch',
            'can_access' => true,
            'permissions' => array('sales.*', 'crm.*', 'leads.create', 'leads.view', 'communications.view', 'crm.view'),
            'access_scope' => 'company',
            'is_admin' => true,
            'modules' => array('crm' => true, 'sales' => true),
        );
    }
}
