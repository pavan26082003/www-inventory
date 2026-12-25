<?php

namespace App\Services\Crm\Social;

use App\Models\Sales\SalesBaseModel;

/**
 * Prepares social posts and tracking links for an existing campaign.
 * A channel is Published only after the provider API confirms it.
 */
class SocialCampaignService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SocialConnectionService */
    protected $connections;
    /** @var SocialProviderRegistry */
    protected $registry;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->connections = new SocialConnectionService();
        $this->registry = new SocialProviderRegistry();
    }

    public function snapshot(array $context, $campaignRef): array
    {
        $campaign = $this->campaign($context, $campaignRef);
        return array(
            'campaign_id' => (int) $campaign['id'],
            'channels' => $this->channelCards($context, (int) $campaign['id']),
            'providers' => (new SocialConnectionService())->catalog($context),
        );
    }

    public function prepare(array $context, $campaignRef, array $payload, bool $attemptPublish): array
    {
        $campaign = $this->campaign($context, $campaignRef);
        $keys = $this->selectedKeys($payload);
        if (!$keys) {
            throw new \InvalidArgumentException('Select at least one social channel.');
        }
        $caption = trim((string) ($payload['caption'] ?? ''));
        $theme = trim((string) ($payload['theme'] ?? ''));
        $template = trim((string) ($payload['template_name'] ?? ''));
        $media = trim((string) ($payload['media_url'] ?? ''));
        $mode = strtolower((string) ($payload['content_mode'] ?? 'same')) === 'custom' ? 'custom' : 'same';
        $custom = isset($payload['captions']) && is_array($payload['captions']) ? $payload['captions'] : array();
        $now = date('Y-m-d H:i:s');
        $cards = array();
        foreach ($keys as $key) {
            $provider = $this->registry->get($key);
            $text = $mode === 'custom' ? trim((string) ($custom[$key] ?? $caption)) : $caption;
            if ($text === '') {
                throw new \InvalidArgumentException('Write a caption for ' . $provider['label'] . '.');
            }
            $channelId = $this->upsertChannel($context, $campaign, $provider, $text, $theme, $template, $media, $mode, $now);
            $link = $this->ensureLink($context, $campaign, $channelId, $now);
            $url = $this->publicUrl((string) $link['public_code']);
            $this->model->db()->table('crm_campaign_channels')->where('id', $channelId)->update(array(
                'destination_url' => $url,
                'updated_at' => $now,
            ));
            $existingChannel = $this->model->db()->table('crm_campaign_channels')->where('id', $channelId)->get()->getRowArray();
            if (!is_array($existingChannel)) {
                $existingChannel = array();
            }
            if ($attemptPublish && $key === 'instagram' && $existingChannel
                && (string) ($existingChannel['status'] ?? '') === 'Published'
                && trim((string) ($existingChannel['external_post_id'] ?? '')) !== '') {
                $result = array(
                    'status' => 'Published',
                    'error' => '',
                    'external_post_id' => (string) $existingChannel['external_post_id'],
                    'permalink' => (string) ($existingChannel['external_permalink'] ?? ''),
                    'duplicate' => true,
                );
            } else {
                $result = $attemptPublish
                    ? $this->publishOne($context, $provider, $text, $url, $media)
                    : array('status' => 'Connection Required', 'error' => '', 'external_post_id' => '', 'permalink' => '');
            }
            if (!$attemptPublish) {
                if ($existingChannel
                    && (string) ($existingChannel['status'] ?? '') === 'Published'
                    && trim((string) ($existingChannel['external_post_id'] ?? '')) !== '') {
                    $result['status'] = 'Published';
                    $result['external_post_id'] = (string) $existingChannel['external_post_id'];
                    $result['permalink'] = (string) ($existingChannel['external_permalink'] ?? '');
                } else {
                    $conn = $this->connections->find($context, $key);
                    $result['status'] = ($conn && (string) ($conn['connection_status'] ?? '') === 'Connected' && !empty($provider['publishing']))
                        ? 'Ready'
                        : 'Connection Required';
                }
            }
            $keptId = $result['external_post_id'] !== '' ? $result['external_post_id'] : (string) ($existingChannel['external_post_id'] ?? '');
            $keptLink = $result['permalink'] !== '' ? $result['permalink'] : (string) ($existingChannel['external_permalink'] ?? '');
            $this->model->db()->table('crm_campaign_channels')->where('id', $channelId)->update(array(
                'status' => $result['status'],
                'external_post_id' => $keptId !== '' ? $keptId : null,
                'external_permalink' => $keptLink !== '' ? $keptLink : null,
                'published_at' => $result['status'] === 'Published' ? $now : ($existingChannel['published_at'] ?? null),
                'error_message' => $result['error'] !== '' ? mb_substr($result['error'], 0, 480) : null,
                'social_connection_id' => $connId = $this->connectionId($context, $key),
                'updated_at' => $now,
            ));
            if ($key === 'instagram' && $attemptPublish) {
                $posterMedia = new CrmInstagramPosterMediaService();
                if ($result['status'] === 'Published' && $keptId !== '') {
                    $posterMedia->recordPublication($context, (int) $campaign['id'], array(
                        'media_id' => $keptId,
                        'permalink' => $keptLink,
                        'image_url' => $media,
                    ));
                } else {
                    $posterMedia->recordFailure($context, (int) $campaign['id'], (string) ($result['error'] ?: 'Instagram did not publish the post.'));
                }
            }
            $cards[] = array(
                'provider' => $key,
                'label' => $provider['label'],
                'status' => $result['status'],
                'url' => $url,
                'image_url' => $media,
                'error' => $result['error'],
                'external_post_id' => $keptId,
                'permalink' => $keptLink,
            );
        }
        return array(
            'campaign_id' => (int) $campaign['id'],
            'overall' => $this->overall($cards),
            'channels' => $cards,
        );
    }

    protected function publishOne(array $context, array $provider, string $caption, string $url, string $media): array
    {
        $empty = array('status' => 'Connection Required', 'error' => '', 'external_post_id' => '', 'permalink' => '');
        if ($provider['key'] === 'whatsapp' || !$provider['publishing']) {
            $empty['status'] = $provider['key'] === 'whatsapp' ? 'Ready' : 'Connection Required';
            $empty['error'] = $provider['publishing']
                ? ''
                : ($provider['key'] === 'whatsapp'
                    ? 'WhatsApp is a message channel, not a social feed. The tracking link is ready.'
                    : $provider['label'] . ' is not connected for publishing. The tracking link is ready.');
            if ($provider['key'] !== 'whatsapp') {
                $conn = $this->connections->find($context, $provider['key']);
                if (!$conn || (string) ($conn['connection_status'] ?? '') !== 'Connected') {
                    $empty['status'] = 'Connection Required';
                }
            }
            return $empty;
        }
        $conn = $this->connections->find($context, $provider['key']);
        if (!$conn || (string) ($conn['connection_status'] ?? '') !== 'Connected') {
            $empty['error'] = $provider['label'] . ' is not connected.';
            return $empty;
        }
        if ((string) ($conn['token_expires_at'] ?? '') !== '' && strtotime((string) $conn['token_expires_at']) < time()) {
            return array('status' => 'Connection Expired', 'error' => $provider['label'] . ' connection expired. Reconnect.', 'external_post_id' => '', 'permalink' => '');
        }
        $token = $this->connections->tokenFor($context, $provider['key']);
        if ($provider['key'] === 'instagram') {
            return $this->publishInstagram($context, $conn, $token, $caption, $url, $media);
        }
        $pageId = trim((string) ($conn['external_page_id'] ?? ''));
        if ($token === '' || $pageId === '') {
            return array('status' => 'Connection Required', 'error' => 'A page id and token are required before Facebook can publish.', 'external_post_id' => '', 'permalink' => '');
        }
        $post = $this->connections->graphPost('https://graph.facebook.com/v21.0/' . rawurlencode($pageId) . '/feed', array(
            'message' => $caption,
            'link' => $url,
            'access_token' => $token,
        ));
        if (empty($post['ok']) || empty($post['body']['id'])) {
            return array(
                'status' => 'Failed',
                'error' => (string) ($post['error'] ?? 'Facebook did not accept the post.'),
                'external_post_id' => '',
                'permalink' => '',
            );
        }
        return array(
            'status' => 'Published',
            'error' => '',
            'external_post_id' => (string) $post['body']['id'],
            'permalink' => '',
        );
    }

    protected function publishInstagram(array $context, array $conn, string $token, string $caption, string $url, string $media): array
    {
        if ($token === '') {
            return array('status' => 'Connection Required', 'error' => 'Instagram has no usable token.', 'external_post_id' => '', 'permalink' => '');
        }
        $igUserId = trim((string) ($conn['external_account_id'] ?? ''));
        if ($igUserId === '') {
            return array('status' => 'Connection Required', 'error' => 'Instagram user id is missing. Reconnect the account.', 'external_post_id' => '', 'permalink' => '');
        }
        $text = trim($caption);
        if ($url !== '' && strpos($text, $url) === false) {
            $text = $text === '' ? $url : ($text . "\n" . $url);
        }
        $published = (new InstagramLoginService())->publishImage($token, $igUserId, $media, $text);
        if (empty($published['ok']) || empty($published['id'])) {
            return array(
                'status' => 'Failed',
                'error' => (string) ($published['error'] ?? 'Instagram did not confirm publication. The tracking link was saved.'),
                'external_post_id' => '',
                'permalink' => '',
            );
        }
        return array(
            'status' => 'Published',
            'error' => '',
            'external_post_id' => (string) $published['id'],
            'permalink' => (string) ($published['permalink'] ?? ''),
        );
    }

    protected function upsertChannel(array $context, array $campaign, array $provider, string $caption, string $theme, string $template, string $media, string $mode, string $now): int
    {
        $b = $this->model->db()->table('crm_campaign_channels');
        $this->model->applyTenant($b, $context);
        $existing = $b->where('campaign_id', (int) $campaign['id'])->where('provider_key', $provider['key'])->get()->getRowArray();
        $data = array(
            'caption' => $caption,
            'theme' => $theme !== '' ? $theme : null,
            'template_name' => $template !== '' ? $template : null,
            'media_url' => $media !== '' ? $media : null,
            'publish_mode' => $mode,
            'updated_at' => $now,
        );
        if ($existing) {
            $this->model->db()->table('crm_campaign_channels')->where('id', (int) $existing['id'])->update($data);
            return (int) $existing['id'];
        }
        $data['company_id'] = (int) $campaign['company_id'];
        $data['brand_id'] = (int) $campaign['brand_id'];
        $data['campaign_id'] = (int) $campaign['id'];
        $data['provider_key'] = $provider['key'];
        $data['status'] = 'Draft';
        $data['created_at'] = $now;
        $data = $this->model->stampFactorScope($data, $this->scopeFromCampaign($context, $campaign), 'crm_campaign_channels');
        if (!$this->model->db()->fieldExists('factor_brand_id', 'crm_campaign_channels')) {
            unset($data['factor_brand_id']);
        }
        if (!$this->model->db()->fieldExists('factor_branch_id', 'crm_campaign_channels')) {
            unset($data['factor_branch_id']);
        }
        $this->model->db()->table('crm_campaign_channels')->insert($data);
        return (int) $this->model->db()->insertID();
    }

    protected function ensureLink(array $context, array $campaign, int $channelId, string $now): array
    {
        $b = $this->model->db()->table('crm_campaign_tracking_links');
        $this->model->applyTenant($b, $context);
        $existing = $b->where('campaign_channel_id', $channelId)->where('status', 'active')->get()->getRowArray();
        if ($existing) {
            return $existing;
        }
        $code = $this->uniqueCode();
        $scoped = $this->scopeFromCampaign($context, $campaign);
        $row = array(
            'company_id' => (int) $campaign['company_id'],
            'brand_id' => (int) $campaign['brand_id'],
            'campaign_id' => (int) $campaign['id'],
            'campaign_channel_id' => $channelId,
            'public_code' => $code,
            'click_count' => 0,
            'lead_count' => 0,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        );
        $row = $this->model->stampFactorScope($row, $scoped, 'crm_campaign_tracking_links');
        if (!$this->model->db()->fieldExists('factor_brand_id', 'crm_campaign_tracking_links')) {
            unset($row['factor_brand_id']);
        }
        if (!$this->model->db()->fieldExists('factor_branch_id', 'crm_campaign_tracking_links')) {
            unset($row['factor_branch_id']);
        }
        $this->model->db()->table('crm_campaign_tracking_links')->insert($row);
        return $this->model->db()->table('crm_campaign_tracking_links')->where('public_code', $code)->get()->getRowArray();
    }

    /**
     * Tracking links inherit the campaign's saved Factor ownership.
     * Live Applist / All Branches session must never override campaign origin.
     */
    protected function scopeFromCampaign(array $context, array $campaign): array
    {
        $scoped = $context;
        $campBranch = trim((string) ($campaign['factor_branch_id'] ?? ''));
        $campBrand = trim((string) ($campaign['factor_brand_id'] ?? ''));
        if ($campBrand !== '') {
            $scoped['factor_brand_id'] = $campBrand;
        }
        if ($campBranch === '') {
            throw new \InvalidArgumentException(
                'This campaign has no Factor branch ownership. Open the originating branch or set an authorized destination before generating links.'
            );
        }
        $scoped['factor_branch_id'] = $campBranch;
        $scoped['branch_scope'] = 'branch';
        unset($scoped['skip_branch_scope']);
        return $scoped;
    }

    protected function channelCards(array $context, int $campaignId): array
    {
        $b = $this->model->db()->table('crm_campaign_channels');
        $this->model->applyTenant($b, $context);
        $rows = $b->where('campaign_id', $campaignId)->orderBy('id', 'ASC')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $link = $this->model->db()->table('crm_campaign_tracking_links')
                ->where('campaign_channel_id', (int) $row['id'])
                ->where('status', 'active')
                ->get()->getRowArray();
            $provider = $this->registry->get((string) $row['provider_key']);
            $out[] = array(
                'provider' => (string) $row['provider_key'],
                'label' => $provider['label'],
                'status' => (string) ($row['status'] ?? 'Draft'),
                'caption' => (string) ($row['caption'] ?? ''),
                'theme' => (string) ($row['theme'] ?? ''),
                'url' => $link ? $this->publicUrl((string) $link['public_code']) : '',
                'clicks' => $link ? (int) ($link['click_count'] ?? 0) : 0,
                'leads' => $link ? (int) ($link['lead_count'] ?? 0) : 0,
                'error' => (string) ($row['error_message'] ?? ''),
                'external_post_id' => (string) ($row['external_post_id'] ?? ''),
                'permalink' => (string) ($row['external_permalink'] ?? ''),
                'image_url' => (string) ($row['media_url'] ?? ''),
            );
        }
        return $out;
    }

    protected function campaign(array $context, $ref): array
    {
        $b = $this->model->db()->table('crm_campaigns');
        $this->model->applyTenant($b, $context);
        $b->where('deleted_at IS NULL', null, false);
        if (ctype_digit((string) $ref)) {
            $b->where('id', (int) $ref);
        } else {
            $b->where('campaign_no', (string) $ref);
        }
        $row = $b->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        return $row;
    }

    protected function selectedKeys(array $payload): array
    {
        $raw = isset($payload['channels']) && is_array($payload['channels']) ? $payload['channels'] : array();
        $out = array();
        foreach ($raw as $key) {
            $key = strtolower(trim((string) $key));
            if ($key === '' || isset($out[$key])) {
                continue;
            }
            $this->registry->get($key);
            $out[$key] = $key;
        }
        return array_values($out);
    }

    protected function connectionId(array $context, string $key): ?int
    {
        $row = $this->connections->find($context, $key);
        return $row ? (int) $row['id'] : null;
    }

    protected function overall(array $cards): string
    {
        $statuses = array();
        foreach ($cards as $card) {
            $statuses[] = $card['status'];
        }
        if (!$statuses) {
            return 'Draft';
        }
        $published = 0;
        $failed = 0;
        foreach ($statuses as $status) {
            if ($status === 'Published') {
                $published++;
            }
            if ($status === 'Failed' || $status === 'Connection Expired') {
                $failed++;
            }
        }
        if ($published === count($statuses)) {
            return 'Published';
        }
        if ($published > 0) {
            return 'Partially Published';
        }
        if ($failed === count($statuses)) {
            return 'Failed';
        }
        return 'Connection Required';
    }

    public function publicUrl(string $code): string
    {
        $base = rtrim((string) (config('App')->baseURL ?? 'http://localhost/'), '/');
        return $base . '/index.php/l/' . rawurlencode($code);
    }

    protected function uniqueCode(): string
    {
        for ($i = 0; $i < 5; $i++) {
            $code = substr(strtr(rtrim(base64_encode(random_bytes(8)), '='), '+/', 'Ab'), 0, 8);
            $exists = $this->model->db()->table('crm_campaign_tracking_links')->where('public_code', $code)->countAllResults();
            if ($exists === 0) {
                return $code;
            }
        }
        return substr(bin2hex(random_bytes(6)), 0, 10);
    }
}
