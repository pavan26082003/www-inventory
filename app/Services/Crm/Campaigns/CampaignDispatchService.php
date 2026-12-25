<?php

namespace App\Services\Crm\Campaigns;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Crm\CrmCampaignModel;
use App\Services\Crm\CrmCampaignService;
use App\Services\Crm\CrmTimelineService;
use App\Services\Crm\Social\CrmInstagramPosterMediaService;
use App\Services\Crm\Social\InstagramLoginService;
use App\Services\Crm\Social\SocialConnectionService;
use App\Services\Sales\SalesMailService;

/**
 * Channel-independent campaign launch. Adapters decide whether a send is real.
 * PHP 7.4 compatible.
 */
class CampaignDispatchService
{
    const SEND_CAP = 300;

    /** @var CrmCampaignModel */
    protected $model;

    /** @var CampaignChannelRegistry */
    protected $channels;

    /** @var CampaignAudienceService */
    protected $audience;

    /** @var array|null */
    protected $instagramSendOnce;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmCampaignSchema();
        $this->model = new CrmCampaignModel();
        $this->channels = new CampaignChannelRegistry();
        $this->audience = new CampaignAudienceService();
    }

    public function board(array $context): array
    {
        $this->dispatchDue($context);
        $counts = array(
            'total' => 0, 'scheduled' => 0, 'running' => 0, 'completed' => 0,
            'recipients' => 0, 'delivered' => 0, 'read' => 0, 'replied' => 0, 'failed' => 0,
        );
        if (!$this->model->tableExists('crm_campaigns')) {
            return $counts;
        }
        $b = $this->model->db()->table('crm_campaigns');
        $this->model->applyTenant($b, $context);
        $b->where('deleted_at', null);
        $rows = $b->select('status, COUNT(*) AS c')->groupBy('status')->get()->getResultArray();
        foreach ($rows as $row) {
            $n = (int) ($row['c'] ?? 0);
            $st = (string) ($row['status'] ?? '');
            $counts['total'] += $n;
            if ($st === 'Scheduled') {
                $counts['scheduled'] += $n;
            } elseif ($st === 'Active' || $st === 'Running') {
                $counts['running'] += $n;
            } elseif ($st === 'Completed') {
                $counts['completed'] += $n;
            }
        }
        if ($this->model->tableExists('crm_campaign_recipients')) {
            $ids = $this->campaignIds($context);
            if ($ids) {
                $rec = $this->model->db()->table('crm_campaign_recipients')
                    ->select('status, COUNT(*) AS c')
                    ->whereIn('campaign_id', $ids)
                    ->groupBy('status')
                    ->get()->getResultArray();
                foreach ($rec as $row) {
                    $n = (int) ($row['c'] ?? 0);
                    $st = strtolower((string) ($row['status'] ?? ''));
                    if (in_array($st, array('sent', 'delivered', 'read', 'opened', 'replied', 'failed', 'pending', 'skipped'), true)) {
                        $counts['recipients'] += $n;
                    }
                    if ($st === 'delivered') {
                        $counts['delivered'] += $n;
                    } elseif ($st === 'read' || $st === 'opened') {
                        $counts['delivered'] += $n;
                        $counts['read'] += $n;
                    } elseif ($st === 'replied') {
                        $counts['delivered'] += $n;
                        $counts['read'] += $n;
                        $counts['replied'] += $n;
                    } elseif ($st === 'failed') {
                        $counts['failed'] += $n;
                    }
                }
            }
        }
        return $counts;
    }

    public function templates(array $context): array
    {
        if (!$this->model->tableExists('crm_message_templates')) {
            return array('items' => array());
        }
        $b = $this->model->db()->table('crm_message_templates');
        $this->model->applyTenant($b, $context);
        $b->orderBy('id', 'DESC')->limit(200);
        $items = array();
        foreach ($b->get()->getResultArray() as $row) {
            $items[] = $this->templateDto($row);
        }
        return array('items' => $items);
    }

    public function saveTemplate(array $context, array $payload): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        $body = trim((string) ($payload['body'] ?? ''));
        if ($name === '' || $body === '') {
            throw new \InvalidArgumentException('Template name and body are required.');
        }
        if (!$this->model->tableExists('crm_message_templates')) {
            throw new \RuntimeException('Templates are not available.');
        }
        $channel = strtolower(trim((string) ($payload['channel'] ?? 'email')));
        if (!in_array($channel, array('email', 'whatsapp', 'sms', 'instagram'), true)) {
            $channel = 'email';
        }
        $buttons = isset($payload['buttons']) && is_array($payload['buttons']) ? $payload['buttons'] : array();
        $approval = $channel === 'whatsapp' ? 'Pending' : 'Approved';
        $row = array(
            'company_id' => $this->model->companyId($context),
            'brand_id' => $this->model->brandId($context),
            'template_no' => 'TPL-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4)),
            'name' => $name,
            'channel' => $channel,
            'category' => trim((string) ($payload['category'] ?? 'General')) ?: 'General',
            'subject' => trim((string) ($payload['subject'] ?? '')),
            'body' => $body,
            'status' => $channel === 'whatsapp' ? 'Pending' : 'Active',
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
        if ($this->model->db()->fieldExists('language', 'crm_message_templates')) {
            $row['language'] = trim((string) ($payload['language'] ?? 'en')) ?: 'en';
        }
        if ($this->model->db()->fieldExists('approval_status', 'crm_message_templates')) {
            $row['approval_status'] = $approval;
        }
        if ($this->model->db()->fieldExists('header_text', 'crm_message_templates')) {
            $row['header_text'] = trim((string) ($payload['header'] ?? ''));
        }
        if ($this->model->db()->fieldExists('footer_text', 'crm_message_templates')) {
            $row['footer_text'] = trim((string) ($payload['footer'] ?? ''));
        }
        if ($this->model->db()->fieldExists('buttons_json', 'crm_message_templates')) {
            $row['buttons_json'] = json_encode(array_values($buttons));
        }
        $this->model->db()->table('crm_message_templates')->insert($row);
        $saved = $this->model->db()->table('crm_message_templates')->where('id', (int) $this->model->db()->insertID())->get()->getRowArray();
        return $this->templateDto($saved ?: $row);
    }

    public function launch(array $context, $id): array
    {
        return $this->run($context, $id, false);
    }

    public function retryFailed(array $context, $id): array
    {
        return $this->run($context, $id, true);
    }

    public function schedule(array $context, $id, array $payload): array
    {
        $campaigns = new CrmCampaignService();
        $row = $campaigns->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        $status = (string) ($row['status'] ?? '');
        if (!in_array($status, array('Draft', 'Scheduled'), true)) {
            throw new \InvalidArgumentException('Only a draft or scheduled campaign can be rescheduled.');
        }
        $when = strtotime((string) ($payload['scheduled_at'] ?? ''));
        if (!$when) {
            throw new \InvalidArgumentException('Choose a schedule time.');
        }
        if ($when <= time()) {
            throw new \InvalidArgumentException('Schedule time must be in the future. Use Send now to deliver immediately.');
        }
        $campaigns->update($context, (int) $row['id'], $payload);
        $row = $campaigns->resolve($context, (int) $row['id']);
        $this->assertReady($context, $row, false);
        $this->model->updateRow($context, (int) $row['id'], array(
            'status' => 'Scheduled',
            'scheduled_at' => date('Y-m-d H:i:s', $when),
            'start_date' => date('Y-m-d', $when),
        ));
        (new CrmTimelineService())->add($context, 'campaign', (int) $row['id'], 'scheduled', 'Scheduled for ' . date('Y-m-d H:i', $when));
        return $campaigns->get($context, (int) $row['id']);
    }

    public function stop(array $context, $id): array
    {
        $campaigns = new CrmCampaignService();
        $row = $campaigns->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        $status = (string) ($row['status'] ?? '');
        if (!in_array($status, array('Active', 'Paused'), true)) {
            throw new \InvalidArgumentException('Only a running campaign can be stopped.');
        }
        if ($this->model->tableExists('crm_campaign_recipients')) {
            $this->model->db()->table('crm_campaign_recipients')
                ->where('campaign_id', (int) $row['id'])
                ->where('status', 'pending')
                ->update(array('status' => 'skipped', 'error_text' => 'Stopped before send'));
        }
        return $campaigns->setStatus($context, (int) $row['id'], 'Cancelled');
    }

    public function recipients(array $context, $id): array
    {
        $row = (new CrmCampaignService())->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        if (!$this->model->tableExists('crm_campaign_recipients')) {
            return array('items' => array(), 'total' => 0);
        }
        $rows = $this->model->db()->table('crm_campaign_recipients')
            ->where('campaign_id', (int) $row['id'])
            ->orderBy('id', 'ASC')
            ->limit(300)
            ->get()->getResultArray();
        $items = array();
        foreach ($rows as $rec) {
            $items[] = array(
                'id' => (int) $rec['id'],
                'source_type' => (string) $rec['source_type'],
                'source_id' => (int) $rec['source_id'],
                'name' => (string) ($rec['name'] ?? ''),
                'company_name' => (string) ($rec['company_name'] ?? ''),
                'email' => (string) ($rec['email'] ?? ''),
                'phone' => (string) ($rec['phone'] ?? ''),
                'status' => (string) ($rec['status'] ?? ''),
                'error' => (string) ($rec['error_text'] ?? ''),
                'sent_at' => (string) ($rec['sent_at'] ?? ''),
            );
        }
        return array('items' => $items, 'total' => count($items));
    }

    public function dispatchDue(array $context): void
    {
        if (!$this->model->tableExists('crm_campaigns') || !$this->model->db()->fieldExists('scheduled_at', 'crm_campaigns')) {
            return;
        }
        $lock = $this->model->db()->query("SELECT GET_LOCK('crm_campaign_dispatch', 0) AS l")->getRowArray();
        if (empty($lock['l'])) {
            return;
        }
        try {
            $b = $this->model->db()->table('crm_campaigns');
            $this->model->applyTenant($b, $context);
            $b->where('deleted_at', null);
            $b->where('status', 'Scheduled');
            $b->where('scheduled_at <=', date('Y-m-d H:i:s'));
            $b->limit(5);
            foreach ($b->get()->getResultArray() as $row) {
                try {
                    $this->run($context, (int) $row['id'], false);
                } catch (\Throwable $e) {
                    $this->model->updateRow($context, (int) $row['id'], array('status' => 'Failed'));
                    $this->rememberError($context, (int) $row['id'], $e->getMessage());
                }
            }
        } finally {
            $this->model->db()->query("SELECT RELEASE_LOCK('crm_campaign_dispatch')");
        }
    }

    protected function run(array $context, $id, bool $retryFailed): array
    {
        $campaigns = new CrmCampaignService();
        $row = $campaigns->resolve($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        $status = (string) ($row['status'] ?? 'Draft');
        if ($retryFailed) {
            if (!in_array($status, array('Failed', 'Completed'), true)) {
                throw new \InvalidArgumentException('Failed recipients can be retried after a campaign has run.');
            }
        } elseif (!in_array($status, array('Draft', 'Scheduled', 'Active'), true)) {
            throw new \InvalidArgumentException('This campaign cannot be sent from its current status.');
        }
        $channel = $this->channels->describe((string) ($row['channel'] ?? ''), $context);
        if (empty($channel['can_send'])) {
            throw new \InvalidArgumentException((string) ($channel['note'] ?? 'This channel is not connected.'));
        }
        $workflow = $this->workflow($row);
        $message = $this->messageFor($context, $row, $workflow);
        if ((string) ($channel['key'] ?? '') === 'instagram') {
            return $this->runInstagram($context, $row, $campaigns, $channel, $message);
        }
        if ($retryFailed) {
            $people = $this->failedPeople($context, (int) $row['id']);
            if (!$people) {
                throw new \InvalidArgumentException('There are no failed recipients to retry.');
            }
        } else {
            $pending = $this->pendingCount((int) $row['id']);
            if ($status === 'Active' && $pending === 0) {
                throw new \InvalidArgumentException('This campaign has already been sent.');
            }
            if ($status === 'Active' && $pending > 0) {
                $people = $this->pendingPeople($context, (int) $row['id']);
            } else {
                $audience = isset($workflow['audience']) && is_array($workflow['audience']) ? $workflow['audience'] : array();
                $people = $this->audience->resolve($context, $audience, self::SEND_CAP + 1);
                if (count($people) > self::SEND_CAP) {
                    throw new \InvalidArgumentException('This audience has more than ' . self::SEND_CAP . ' people. Narrow the filters before sending.');
                }
                if (!$people) {
                    throw new \InvalidArgumentException('No recipients match this audience.');
                }
                $this->replaceRecipients($context, (int) $row['id'], $people);
            }
        }
        $this->model->updateRow($context, (int) $row['id'], array(
            'status' => 'Active',
            'start_date' => $row['start_date'] ?: date('Y-m-d'),
        ));
        $sent = 0;
        $failed = 0;
        $this->instagramSendOnce = null;
        foreach ($people as $person) {
            $result = $this->sendOne($context, $channel, $message, $person, $workflow);
            $this->markRecipient((int) $row['id'], $person, $result);
            if (!empty($result['ok'])) {
                $sent++;
            } else {
                $failed++;
            }
        }
        $stillFailed = $this->countStatus((int) $row['id'], 'failed');
        $final = $sent > 0 && $stillFailed === 0 ? 'Completed' : ($sent > 0 ? 'Completed' : 'Failed');
        if ($sent > 0 && $stillFailed > 0) {
            $final = 'Completed';
        }
        if ($sent === 0) {
            $final = 'Failed';
        }
        $this->model->updateRow($context, (int) $row['id'], array('status' => $final));
        $note = $sent . ' sent, ' . $failed . ' failed';
        if ($final === 'Failed') {
            $failText = strtolower((string) ($channel['key'] ?? '')) === 'email'
                ? ('No messages were accepted by the mailbox. ' . $note)
                : $note;
            $this->rememberError($context, (int) $row['id'], $failText);
        } else {
            $this->rememberError($context, (int) $row['id'], '');
        }
        (new CrmTimelineService())->add($context, 'campaign', (int) $row['id'], 'sent', $note);
        return $campaigns->get($context, (int) $row['id']);
    }

    protected function assertReady(array $context, array $row, bool $requireChannel): void
    {
        $workflow = $this->workflow($row);
        $audience = isset($workflow['audience']) && is_array($workflow['audience']) ? $workflow['audience'] : array();
        if (trim((string) ($audience['source'] ?? '')) === '') {
            throw new \InvalidArgumentException('Choose an audience before scheduling.');
        }
        $channel = $this->channels->describe((string) ($row['channel'] ?? ''), $context);
        if ($requireChannel && empty($channel['can_send'])) {
            throw new \InvalidArgumentException((string) ($channel['note'] ?? 'This channel is not connected.'));
        }
        if (strtolower((string) ($row['channel'] ?? '')) === 'whatsapp') {
            $this->approvedWhatsappTemplate($context, $workflow);
        }
    }

    protected function messageFor(array $context, array $row, array $workflow): array
    {
        $channel = strtolower((string) ($row['channel'] ?? ''));
        $message = isset($workflow['message']) && is_array($workflow['message']) ? $workflow['message'] : array();
        if ($channel === 'whatsapp') {
            $tpl = $this->approvedWhatsappTemplate($context, $workflow);
            return array(
                'subject' => '',
                'header' => (string) ($tpl['header'] ?? ''),
                'body' => (string) ($tpl['body'] ?? ''),
                'footer' => (string) ($tpl['footer'] ?? ''),
                'buttons' => $tpl['buttons'] ?? array(),
            );
        }
        $body = trim((string) ($message['body'] ?? ''));
        $subject = trim((string) ($message['subject'] ?? ''));
        $templateId = (int) ($workflow['template_id'] ?? 0);
        if ($templateId > 0) {
            $tpl = $this->findTemplate($context, $templateId);
            if ($tpl) {
                if ($body === '') {
                    $body = (string) $tpl['body'];
                }
                if ($subject === '') {
                    $subject = (string) $tpl['subject'];
                }
            }
        }
        if ($channel === 'email' && $subject === '') {
            throw new \InvalidArgumentException('Email subject is required. The internal campaign name is not sent to customers.');
        }
        if ($body === '') {
            throw new \InvalidArgumentException('Message body is required.');
        }
        return array(
            'subject' => $subject,
            'header' => (string) ($message['header'] ?? ''),
            'body' => $body,
            'footer' => (string) ($message['footer'] ?? ''),
            'media_url' => (string) ($message['media_url'] ?? ''),
            'buttons' => isset($message['buttons']) && is_array($message['buttons']) ? $message['buttons'] : array(),
        );
    }

    protected function approvedWhatsappTemplate(array $context, array $workflow): array
    {
        $templateId = (int) ($workflow['template_id'] ?? 0);
        if ($templateId <= 0) {
            throw new \InvalidArgumentException('Select an approved WhatsApp template. Arbitrary promotional WhatsApp messages are not sent.');
        }
        $tpl = $this->findTemplate($context, $templateId);
        if (!$tpl || strtolower((string) $tpl['channel']) !== 'whatsapp' || (string) $tpl['approval_status'] !== 'Approved') {
            throw new \InvalidArgumentException('Only an approved WhatsApp template can be used. This template is not approved.');
        }
        return $tpl;
    }

    protected function sendOne(array $context, array $channel, array $message, array $person, array $workflow): array
    {
        $key = (string) ($channel['key'] ?? '');
        if ($key === 'instagram') {
            return $this->sendInstagramOnce($context, $channel, $message);
        }
        if ($key !== 'email' || empty($channel['can_send'])) {
            return array('ok' => false, 'error' => (string) ($channel['note'] ?? 'Channel is not connected.'));
        }
        $email = trim((string) ($person['email'] ?? ''));
        if ($email === '' || strpos($email, '@') === false) {
            return array('ok' => false, 'error' => 'Email address is missing.');
        }
        $variables = isset($workflow['message']['variables']) && is_array($workflow['message']['variables']) ? $workflow['message']['variables'] : array();
        $body = $this->render((string) $message['body'], $person, $variables);
        $subject = $this->render((string) $message['subject'], $person, $variables);
        $html = '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.5">' . nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8')) . '</div>';
        $result = (new SalesMailService())->sendHtml((int) ($context['brand_id'] ?? 0), $email, $subject, $html, $body);
        if (!empty($result['success'])) {
            return array('ok' => true, 'error' => '');
        }
        return array('ok' => false, 'error' => (string) ($result['message'] ?? 'Email was not accepted.'));
    }

    protected function runInstagram(array $context, array $row, CrmCampaignService $campaigns, array $channel, array $message): array
    {
        $campaignId = (int) $row['id'];
        $username = '';
        try {
            $conn = (new SocialConnectionService())->find($context, 'instagram');
            $username = $conn ? trim((string) ($conn['account_username'] ?? '')) : '';
        } catch (\Throwable $e) {
            $conn = null;
        }
        $person = array(
            'source_type' => 'instagram',
            'source_id' => $campaignId,
            'name' => $username !== '' ? ('@' . $username) : 'Instagram',
            'company_name' => 'Instagram',
            'email' => '',
            'phone' => '',
        );
        $media = new CrmInstagramPosterMediaService();
        $existing = $media->publication($row);
        if ($existing['media_id'] !== '') {
            $media->recordPublication($context, $campaignId, $existing);
            $note = 'Instagram media ' . $existing['media_id'] . ' was already published. It was not posted again.';
            (new CrmTimelineService())->add($context, 'campaign', $campaignId, 'sent', $note);
            return $campaigns->get($context, $campaignId);
        }
        $this->replaceRecipients($context, $campaignId, array($person));
        $this->model->updateRow($context, $campaignId, array(
            'status' => 'Active',
            'start_date' => $row['start_date'] ?: date('Y-m-d'),
        ));
        $result = $this->sendInstagramOnce($context, $channel, $message);
        if (empty($result['published']) || trim((string) ($result['media_id'] ?? '')) === '') {
            $note = (string) ($result['error'] ?? 'Instagram did not publish a new post.');
            $media->recordFailure($context, $campaignId, $note);
            (new CrmTimelineService())->add($context, 'campaign', $campaignId, 'sent', $note);
            throw new \InvalidArgumentException($note);
        }
        $media->recordPublication($context, $campaignId, array(
            'media_id' => (string) $result['media_id'],
            'permalink' => (string) ($result['permalink'] ?? ''),
            'image_url' => trim((string) ($message['media_url'] ?? '')),
        ));
        $note = 'Instagram published. Media ' . $result['media_id'];
        if (!empty($result['permalink'])) {
            $note .= ' ' . $result['permalink'];
        }
        try {
            $pack = (new SocialConnectionService())->ingestInstagramFeed($context, null, '', '', 12);
            $synced = 0;
            foreach ((isset($pack['leads']) && is_array($pack['leads'])) ? $pack['leads'] : array() as $lead) {
                if (!empty($lead['created'])) {
                    $synced++;
                }
            }
            if ($synced > 0) {
                $note .= ' Synced ' . $synced . ' new Instagram lead' . ($synced === 1 ? '' : 's') . ' from comments.';
            }
        } catch (\Throwable $e) {
        }
        (new CrmTimelineService())->add($context, 'campaign', $campaignId, 'sent', $note);
        return $campaigns->get($context, $campaignId);
    }

    protected function sendInstagramOnce(array $context, array $channel, array $message): array
    {
        if (is_array($this->instagramSendOnce)) {
            return $this->instagramSendOnce;
        }
        if (empty($channel['can_send'])) {
            $this->instagramSendOnce = array('ok' => false, 'error' => (string) ($channel['note'] ?? 'Instagram is not connected.'));
            return $this->instagramSendOnce;
        }
        $media = trim((string) ($message['media_url'] ?? ''));
        $caption = trim((string) ($message['body'] ?? ''));
        if ($media === '' || stripos($media, 'https://') !== 0 || stripos($media, 'localhost') !== false || strpos($media, '127.0.0.1') !== false) {
            $this->instagramSendOnce = array(
                'ok' => false,
                'published' => false,
                'media_id' => '',
                'permalink' => '',
                'error' => 'Instagram publishing needs the poster as a public HTTPS image. Nothing was marked published.',
            );
            return $this->instagramSendOnce;
        }
        try {
            $svc = new SocialConnectionService();
            $row = $svc->find($context, 'instagram');
            $token = $svc->tokenFor($context, 'instagram');
            $igUserId = (string) ($row['external_account_id'] ?? '');
            $published = (new InstagramLoginService())->publishImage($token, $igUserId, $media, $caption);
        } catch (\Throwable $e) {
            $this->instagramSendOnce = array(
                'ok' => false,
                'published' => false,
                'media_id' => '',
                'permalink' => '',
                'error' => $e->getMessage(),
            );
            return $this->instagramSendOnce;
        }
        if (empty($published['ok']) || empty($published['id'])) {
            $this->instagramSendOnce = array(
                'ok' => false,
                'published' => false,
                'media_id' => '',
                'permalink' => '',
                'error' => (string) ($published['error'] ?? 'Instagram did not publish the post.'),
            );
            return $this->instagramSendOnce;
        }
        $this->instagramSendOnce = array(
            'ok' => true,
            'published' => true,
            'media_id' => (string) $published['id'],
            'permalink' => (string) ($published['permalink'] ?? ''),
            'error' => '',
        );
        return $this->instagramSendOnce;
    }

    public function render(string $text, array $person, array $variables): string
    {
        $values = array(
            'first_name' => (string) ($person['first_name'] ?? ''),
            'last_name' => (string) ($person['last_name'] ?? ''),
            'full_name' => (string) ($person['name'] ?? ''),
            'contact_name' => (string) ($person['name'] ?? ''),
            'company' => (string) ($person['company_name'] ?? ''),
            'company_name' => (string) ($person['company_name'] ?? ''),
            'phone' => (string) ($person['phone'] ?? ''),
            'email' => (string) ($person['email'] ?? ''),
            'lead_source' => (string) ($person['lead_source'] ?? ''),
            'lead_owner' => (string) ($person['owner_name'] ?? ''),
            'product' => (string) ($person['product'] ?? ''),
            'opportunity' => (string) ($person['opportunity'] ?? ''),
            'assigned_employee' => (string) ($person['owner_name'] ?? ''),
        );
        foreach ($variables as $variable) {
            if (!is_array($variable)) {
                continue;
            }
            $token = trim((string) ($variable['key'] ?? ''));
            if ($token === '') {
                continue;
            }
            $values[$token] = $this->variableValue($variable, $person, $values);
        }
        foreach ($values as $token => $value) {
            $text = str_replace('{{' . $token . '}}', (string) $value, $text);
        }
        return $text;
    }

    protected function variableValue(array $variable, array $person, array $values): string
    {
        $source = (string) ($variable['source'] ?? '');
        if ($source === 'static') {
            return (string) ($variable['static'] ?? '');
        }
        if ($source === 'custom') {
            $field = (string) ($variable['custom_field'] ?? '');
            $custom = isset($person['custom']) && is_array($person['custom']) ? $person['custom'] : array();
            return (string) ($custom[$field] ?? '');
        }
        return (string) ($values[$source] ?? '');
    }

    protected function replaceRecipients(array $context, int $campaignId, array $people): void
    {
        if (!$this->model->tableExists('crm_campaign_recipients')) {
            throw new \RuntimeException('Campaign recipients are not available.');
        }
        $this->model->db()->table('crm_campaign_recipients')->where('campaign_id', $campaignId)->delete();
        foreach ($people as $person) {
            $this->model->db()->table('crm_campaign_recipients')->insert(array(
                'company_id' => $this->model->companyId($context),
                'brand_id' => $this->model->brandId($context),
                'campaign_id' => $campaignId,
                'source_type' => (string) ($person['source_type'] ?? ''),
                'source_id' => (int) ($person['source_id'] ?? 0),
                'name' => (string) ($person['name'] ?? ''),
                'company_name' => (string) ($person['company_name'] ?? ''),
                'email' => (string) ($person['email'] ?? ''),
                'phone' => (string) ($person['phone'] ?? ''),
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    protected function markRecipient(int $campaignId, array $person, array $result): void
    {
        $b = $this->model->db()->table('crm_campaign_recipients');
        $b->where('campaign_id', $campaignId);
        $b->where('source_type', (string) ($person['source_type'] ?? ''));
        $b->where('source_id', (int) ($person['source_id'] ?? 0));
        if (!empty($result['published'])) {
            $status = 'delivered';
        } elseif (!empty($result['ok'])) {
            $status = 'sent';
        } else {
            $status = 'failed';
        }
        $b->update(array(
            'status' => $status,
            'error_text' => (string) ($result['error'] ?? ''),
            'sent_at' => $status === 'failed' ? null : date('Y-m-d H:i:s'),
        ));
    }

    protected function failedPeople(array $context, int $campaignId): array
    {
        return $this->peopleWithStatus($context, $campaignId, 'failed');
    }

    protected function pendingPeople(array $context, int $campaignId): array
    {
        return $this->peopleWithStatus($context, $campaignId, 'pending');
    }

    protected function peopleWithStatus(array $context, int $campaignId, string $status): array
    {
        if (!$this->model->tableExists('crm_campaign_recipients')) {
            return array();
        }
        $rows = $this->model->db()->table('crm_campaign_recipients')
            ->where('campaign_id', $campaignId)
            ->where('status', $status)
            ->get()->getResultArray();
        $people = array();
        foreach ($rows as $row) {
            $hydrated = $this->audience->hydrate($context, (string) $row['source_type'], (int) $row['source_id']);
            if ($hydrated) {
                $people[] = $hydrated;
                continue;
            }
            $parts = preg_split('/\s+/', trim((string) ($row['name'] ?? '')), 2);
            $people[] = array(
                'source_type' => (string) $row['source_type'],
                'source_id' => (int) $row['source_id'],
                'name' => (string) ($row['name'] ?? ''),
                'first_name' => $parts ? $parts[0] : '',
                'last_name' => isset($parts[1]) ? $parts[1] : '',
                'company_name' => (string) ($row['company_name'] ?? ''),
                'email' => (string) ($row['email'] ?? ''),
                'phone' => (string) ($row['phone'] ?? ''),
                'lead_source' => '',
                'owner_name' => '',
                'product' => '',
                'opportunity' => '',
                'custom' => array(),
            );
        }
        return $people;
    }

    protected function pendingCount(int $campaignId): int
    {
        return $this->countStatus($campaignId, 'pending');
    }

    protected function countStatus(int $campaignId, string $status): int
    {
        if (!$this->model->tableExists('crm_campaign_recipients')) {
            return 0;
        }
        return (int) $this->model->db()->table('crm_campaign_recipients')
            ->where('campaign_id', $campaignId)
            ->where('status', $status)
            ->countAllResults();
    }

    protected function rememberError(array $context, int $id, string $message): void
    {
        $row = $this->model->findById($context, $id);
        if (!$row) {
            return;
        }
        $workflow = $this->workflow($row);
        $workflow['last_error'] = $message;
        $this->model->updateRow($context, $id, array('meta_json' => json_encode($workflow)));
    }

    protected function workflow(array $row): array
    {
        $decoded = json_decode((string) ($row['meta_json'] ?? ''), true);
        return is_array($decoded) ? $decoded : array();
    }

    protected function findTemplate(array $context, int $id): ?array
    {
        if ($id <= 0 || !$this->model->tableExists('crm_message_templates')) {
            return null;
        }
        $b = $this->model->db()->table('crm_message_templates');
        $this->model->applyTenant($b, $context);
        $row = $b->where('id', $id)->get()->getRowArray();
        return $row ? $this->templateDto($row) : null;
    }

    protected function templateDto(array $row): array
    {
        $buttons = array();
        if (!empty($row['buttons_json'])) {
            $decoded = json_decode((string) $row['buttons_json'], true);
            if (is_array($decoded)) {
                $buttons = $decoded;
            }
        }
        $channel = strtolower((string) ($row['channel'] ?? 'email'));
        $approval = (string) ($row['approval_status'] ?? '');
        if ($approval === '' && in_array($channel, array('email', 'manual'), true)) {
            $approval = 'Approved';
        }
        if ($approval === '' && $channel === 'whatsapp') {
            $approval = 'Pending';
        }
        $body = (string) ($row['body'] ?? '');
        $selectable = false;
        if (in_array($channel, array('email', 'manual'), true) && in_array($approval, array('Approved', 'Active'), true)) {
            $selectable = true;
        }
        if ($channel === 'whatsapp' && $approval === 'Approved') {
            $selectable = true;
        }
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'channel' => $channel === 'manual' ? 'email' : $channel,
            'category' => (string) ($row['category'] ?? ''),
            'language' => (string) ($row['language'] ?? 'en'),
            'status' => (string) ($row['status'] ?? ''),
            'approval_status' => $approval,
            'subject' => (string) ($row['subject'] ?? ''),
            'header' => (string) ($row['header_text'] ?? ''),
            'body' => $body,
            'footer' => (string) ($row['footer_text'] ?? ''),
            'buttons' => $buttons,
            'preview' => substr(trim(preg_replace('/\s+/', ' ', $body)), 0, 140),
            'selectable' => $selectable,
        );
    }

    protected function campaignIds(array $context): array
    {
        $b = $this->model->db()->table('crm_campaigns');
        $this->model->applyTenant($b, $context);
        $b->where('deleted_at', null);
        $b->select('id');
        $ids = array();
        foreach ($b->get()->getResultArray() as $row) {
            $ids[] = (int) $row['id'];
        }
        return $ids;
    }
}
