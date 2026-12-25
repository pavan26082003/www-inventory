<?php

namespace App\Services\Crm\Social;

use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesFactorOwnershipService;

/**
 * Stores one social connection per brand and provider. Secrets stay encrypted.
 */
class SocialConnectionService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SocialProviderRegistry */
    protected $registry;
    /** @var SocialTokenVault */
    protected $vault;
    /** @var InstagramLoginService|null */
    protected $instagram;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->registry = new SocialProviderRegistry();
        $this->vault = new SocialTokenVault();
    }

    /**
     * Fail closed when social capture tables are absent. No silent schema install.
     */
    protected function assertSocialSchema(string $table = 'crm_social_connections'): void
    {
        if (!$this->model->tableExists($table)) {
            throw new \RuntimeException(
                'Social capture schema is not available (' . $table . ' missing). Deploy the supported Sales/CRM schema before using this feature.',
                503
            );
        }
    }

    protected function instagram(): InstagramLoginService
    {
        if (!$this->instagram) {
            $this->instagram = new InstagramLoginService();
        }
        return $this->instagram;
    }

    public function catalog(array $context): array
    {
        $this->assertSocialSchema('crm_social_connections');
        try {
            $this->ensureInstagramPlaceholder($context);
        } catch (\Throwable $e) {
        }
        $saved = array();
        $grouped = array();
        foreach ($this->rows($context) as $row) {
            $grouped[$row['provider_key']][] = $row;
        }
        foreach ($grouped as $key => $list) {
            $saved[$key] = $this->preferConnected($list);
        }
        $items = array();
        foreach ($this->registry->all() as $provider) {
            $row = isset($saved[$provider['key']]) ? $saved[$provider['key']] : null;
            $items[] = $this->publicCard($provider, $row);
        }
        return array('items' => $items);
    }

    public function saveAdvanced(array $context, string $providerKey, array $payload): array
    {
        $this->assertSocialSchema('crm_social_connections');
        $this->assertManage($context);
        $provider = $this->registry->get($providerKey);
        $accountId = (string) ($payload['account_id'] ?? ($payload['instagram_user_id'] ?? ($payload['user_id'] ?? '')));
        $existing = $this->resolveSaveTarget($context, $provider['key'], $accountId);
        if (trim($accountId) !== '') {
            (new SocialAccountService())->assertFree($provider['key'], $accountId, $context);
        }
        if ($accountId === '' && $existing) {
            $accountId = (string) ($existing['external_account_id'] ?? '');
        }
        $now = date('Y-m-d H:i:s');
        $pageId = $provider['key'] === 'instagram'
            ? ($existing['external_page_id'] ?? '')
            : ($payload['page_id'] ?? ($existing['external_page_id'] ?? ''));
        $appId = $provider['key'] === 'instagram'
            ? ($this->instagram()->appId() ?: ($payload['app_id'] ?? ($existing['app_id'] ?? '')))
            : ($payload['app_id'] ?? ($existing['app_id'] ?? ''));
        $data = array(
            'company_id' => $this->model->companyId($context),
            'brand_id' => $this->model->brandId($context),
            'provider_key' => $provider['key'],
            'external_account_id' => $this->clip($accountId),
            'external_business_id' => $this->clip($payload['business_id'] ?? ($existing['external_business_id'] ?? '')),
            'external_page_id' => $this->clip($pageId),
            'account_name' => $this->clip($payload['account_name'] ?? ($existing['account_name'] ?? '')),
            'account_username' => $this->clip($payload['account_username'] ?? ($existing['account_username'] ?? '')),
            'app_id' => $this->clip($appId),
            'updated_at' => $now,
        );
        if ($this->model->db()->fieldExists('factor_brand_id', 'crm_social_connections')) {
            $data['factor_brand_id'] = $this->model->factorBrandId($context);
        }
        $token = preg_replace('/\s+/', '', trim((string) ($payload['access_token'] ?? '')));
        if ($provider['key'] === 'instagram' && $token !== '') {
            $long = $this->instagram()->exchangeLongLived($token);
            if (!empty($long['access_token'])) {
                $token = (string) $long['access_token'];
                $payload['expires_in'] = (int) ($long['expires_in'] ?? 0);
            }
        }
        if ($token !== '') {
            $data['encrypted_access_token'] = $this->vault->encrypt($token);
        }
        $refresh = trim((string) ($payload['refresh_token'] ?? ''));
        if ($refresh !== '') {
            $data['encrypted_refresh_token'] = $this->vault->encrypt($refresh);
        }
        $secret = trim((string) ($payload['app_secret'] ?? ''));
        if ($secret !== '') {
            $data['encrypted_app_secret'] = $this->vault->encrypt($secret);
        }
        if ($existing && empty($existing['webhook_verify_token'])) {
            $data['webhook_verify_token'] = bin2hex(random_bytes(12));
        }
        if (!$existing) {
            $data['webhook_verify_token'] = bin2hex(random_bytes(12));
            $data['created_at'] = $now;
            $data['connection_status'] = $token !== '' ? 'Needs Attention' : 'Not Connected';
            $this->model->db()->table('crm_social_connections')->insert($data);
        } else {
            if ($token !== '') {
                $data['connection_status'] = 'Needs Attention';
                $data['connected_by'] = (int) ($context['user_id'] ?? 0);
                $data['connected_at'] = $now;
            }
            $this->model->db()->table('crm_social_connections')->where('id', (int) $existing['id'])->update($data);
        }
        $saved = $this->find($context, $provider['key']);
        if ($provider['key'] === 'instagram' && $token !== '' && $saved) {
            $this->writeTokenMeta($saved, $payload);
            try {
                $this->test($context, 'instagram');
            } catch (\Throwable $e) {
            }
        }
        return $this->publicCard($provider, $this->find($context, $provider['key']));
    }

    public function disconnect(array $context, string $providerKey): array
    {
        $this->assertManage($context);
        $provider = $this->registry->get($providerKey);
        $row = $this->find($context, $provider['key']);
        if ($row) {
            $this->model->db()->table('crm_social_connections')->where('id', (int) $row['id'])->update(array(
                'encrypted_access_token' => null,
                'encrypted_refresh_token' => null,
                'connection_status' => 'Not Connected',
                'last_error' => null,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
        return $this->publicCard($provider, $this->find($context, $provider['key']));
    }

    public function test(array $context, string $providerKey): array
    {
        $this->assertManage($context);
        $provider = $this->registry->get($providerKey);
        $row = $this->find($context, $provider['key']);
        $now = date('Y-m-d H:i:s');
        if (!$row || trim((string) ($row['encrypted_access_token'] ?? '')) === '') {
            return array('ok' => false, 'status' => 'Not Connected', 'message' => $provider['label'] . ' has no saved token.');
        }
        $token = $this->vault->decrypt((string) $row['encrypted_access_token']);
        if ($token === '') {
            $this->touch($row, 'Connection Expired', 'Saved token could not be read.');
            return array('ok' => false, 'status' => 'Connection Expired', 'message' => 'Reconnect this account.');
        }
        if ($provider['key'] === 'instagram') {
            return $this->testInstagram($context, $row, $token);
        }
        if ($provider['family'] !== 'meta') {
            $this->touch($row, 'Needs Attention', 'This provider has no live test yet.');
            return array('ok' => false, 'status' => 'Needs Attention', 'message' => 'Credentials are stored. Live publish for ' . $provider['label'] . ' is not available until that provider app is approved.');
        }
        $check = $this->graphGet('https://graph.facebook.com/v21.0/me?fields=id,name&access_token=' . rawurlencode($token));
        if (empty($check['ok'])) {
            $message = (string) ($check['error'] ?? 'Meta rejected the token.');
            $status = stripos($message, 'expired') !== false ? 'Connection Expired' : 'Needs Attention';
            $this->touch($row, $status, $message);
            return array('ok' => false, 'status' => $status, 'message' => $message);
        }
        $name = (string) ($check['body']['name'] ?? ($row['account_name'] ?? ''));
        $this->model->db()->table('crm_social_connections')->where('id', (int) $row['id'])->update(array(
            'connection_status' => 'Connected',
            'account_name' => $name !== '' ? $name : $row['account_name'],
            'external_account_id' => (string) ($check['body']['id'] ?? $row['external_account_id']),
            'last_error' => null,
            'last_tested_at' => $now,
            'last_sync_at' => $now,
            'updated_at' => $now,
        ));
        return array('ok' => true, 'status' => 'Connected', 'message' => 'Meta accepted the token.', 'account_name' => $name);
    }

    public function beginOAuth(array $context, string $providerKey): array
    {
        $this->assertManage($context);
        $provider = $this->registry->get($providerKey);
        if ($provider['key'] === 'instagram') {
            return $this->beginInstagramOAuth($context, $provider);
        }
        if ($provider['key'] === 'whatsapp') {
            return (new SocialAccountService())->beginWhatsApp($context);
        }
        $appId = $this->metaAppId();
        if ($provider['family'] !== 'meta' || $appId === '') {
            return array(
                'mode' => 'guide',
                'message' => 'OAuth starts after the provider app id is configured. Use the setup guide, then Advanced Setup.',
                'guide' => $this->registry->guide($provider['key']),
            );
        }
        $state = bin2hex(random_bytes(16));
        $this->model->db()->table('crm_social_oauth_states')->insert(array(
            'company_id' => $this->model->companyId($context),
            'brand_id' => $this->model->brandId($context),
            'user_id' => (int) ($context['user_id'] ?? 0),
            'provider_key' => $provider['key'],
            'state_code' => $state,
            'expires_at' => date('Y-m-d H:i:s', time() + 900),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $redirect = $this->callbackUrl($provider['key']);
        $scope = $provider['key'] === 'facebook'
            ? 'pages_show_list,pages_read_engagement,pages_manage_metadata,pages_messaging'
            : '';
        $url = 'https://www.facebook.com/v21.0/dialog/oauth?client_id=' . rawurlencode($appId)
            . '&redirect_uri=' . rawurlencode($redirect)
            . '&state=' . rawurlencode($state)
            . '&response_type=code'
            . ($scope !== '' ? '&scope=' . rawurlencode($scope) : '');
        return array('mode' => 'redirect', 'url' => $url);
    }

    public function finishOAuth(string $providerKey, string $code, string $state): array
    {
        $provider = $this->registry->get($providerKey);
        if ($provider['key'] === 'instagram') {
            return $this->finishInstagramOAuth($code, $state);
        }
        $stateRow = $this->model->db()->table('crm_social_oauth_states')->where('state_code', $state)->get()->getRowArray();
        if (!$stateRow || strtotime((string) $stateRow['expires_at']) < time() || (string) $stateRow['provider_key'] !== $provider['key']) {
            throw new \InvalidArgumentException('This connection request expired. Start Connect again.');
        }
        $this->model->db()->table('crm_social_oauth_states')->where('id', (int) $stateRow['id'])->delete();
        $context = array(
            'company_id' => (int) $stateRow['company_id'],
            'brand_id' => (int) $stateRow['brand_id'],
            'user_id' => (int) $stateRow['user_id'],
            'can_access' => true,
            'permissions' => array('settings.manage'),
            'access_scope' => 'company',
        );
        $appId = $this->metaAppId();
        $secret = $this->metaAppSecret();
        if ($appId === '' || $secret === '') {
            throw new \RuntimeException('The central Meta app id and app secret are not configured.');
        }
        $redirect = $this->callbackUrl($provider['key']);
        $tokenUrl = 'https://graph.facebook.com/v21.0/oauth/access_token?client_id=' . rawurlencode($appId)
            . '&redirect_uri=' . rawurlencode($redirect)
            . '&client_secret=' . rawurlencode($secret)
            . '&code=' . rawurlencode($code);
        $token = $this->graphGet($tokenUrl);
        if (empty($token['ok']) || empty($token['body']['access_token'])) {
            throw new \RuntimeException((string) ($token['error'] ?? 'Meta did not return a token.'));
        }
        $this->saveAdvanced($context, $provider['key'], array(
            'access_token' => (string) $token['body']['access_token'],
            'app_id' => $appId,
        ));
        if ($provider['key'] === 'facebook') {
            $saved = $this->find($context, 'facebook');
            if ($saved && (string) ($saved['connection_status'] ?? '') !== 'Connected') {
                $this->touch($saved, 'Action Required', 'Select the Facebook Page to connect.');
            }
            return array('ok' => true, 'provider' => 'facebook', 'next' => 'select_page');
        }
        $this->test($context, $provider['key']);
        return array('ok' => true, 'provider' => $provider['key']);
    }

    public function tokenFor(array $context, string $providerKey): string
    {
        $row = $this->find($context, $providerKey);
        if (!$row) {
            return '';
        }
        if ($providerKey === 'instagram') {
            $row = $this->refreshInstagramIfNeeded($row);
        }
        return $this->vault->decrypt((string) ($row['encrypted_access_token'] ?? ''));
    }

    public function instagramWorkspace(array $context, string $action, array $payload = array()): array
    {
        $this->assertSocialSchema('crm_social_connections');
        $this->assertInstagramAccess($context, $action);
        $row = $this->find($context, 'instagram');
        if (!$row || (string) ($row['connection_status'] ?? '') !== 'Connected') {
            throw new \RuntimeException('Connect Instagram before using this action.', 403);
        }
        $token = $this->tokenFor($context, 'instagram');
        if ($token === '') {
            throw new \RuntimeException('Instagram has no usable token. Reconnect the account.');
        }
        $igUserId = (string) ($row['external_account_id'] ?? '');
        $ig = $this->instagram();
        if ($action === 'media') {
            return $this->ingestInstagramFeed($context, $row, $token, $igUserId, (int) ($payload['limit'] ?? 12));
        }
        if ($action === 'comments') {
            $read = $ig->readComments($token, (string) ($payload['media_id'] ?? ''));
            $items = isset($read['items']) && is_array($read['items']) ? $read['items'] : array();
            $leads = array();
            // Brand-shared connection: campaign mapping or Factor-authorized staff destination only.
            $ingestCtx = $context;
            unset(
                $ingestCtx['factor_branch_id'],
                $ingestCtx['factor_brand_id'],
                $ingestCtx['destination_branch_id'],
                $ingestCtx['branch_id'],
                $ingestCtx['branch_code']
            );
            $campId = (int) ($payload['campaign_id'] ?? 0);
            $dest = (new SalesFactorOwnershipService())->destinationFromPayload($payload);
            if ($campId > 0) {
                $ingestCtx['campaign_id'] = $campId;
            } elseif ($dest !== '') {
                $resolved = (new SalesFactorOwnershipService())->authorizeExplicitDestination($context, $dest);
                $ingestCtx['_staff_destination_authorized'] = array(
                    'factor_brand_id' => $resolved['factor_brand_id'],
                    'factor_branch_id' => $resolved['factor_branch_id'],
                );
            }
            if (($read['outcome'] ?? '') === 'loaded') {
                foreach ($items as $comment) {
                    try {
                        $leads[] = (new SocialLeadCaptureService())->fromInstagramInbound($ingestCtx, $row, $comment, 'comment', array(
                            'id' => (string) ($payload['media_id'] ?? ''),
                        ));
                    } catch (\Throwable $e) {
                    }
                }
            }
            $savedScopes = trim((string) ($row['granted_scopes'] ?? ''));
            return array(
                'items' => $items,
                'leads' => $leads,
                'outcome' => (string) ($read['outcome'] ?? 'provider_error'),
                'comments_count' => $read['comments_count'],
                'returned_count' => (int) ($read['returned_count'] ?? count($items)),
                'http_status' => (int) ($read['http_status'] ?? 0),
                'error_code' => $read['error_code'],
                'error_subcode' => $read['error_subcode'],
                'fbtrace_id' => (string) ($read['fbtrace_id'] ?? ''),
                'granted_scopes' => $savedScopes === '' ? array() : array_values(array_filter(array_map('trim', explode(',', $savedScopes)))),
                'can_read_comments' => $read['can_read_comments'],
                'error' => (string) ($read['error'] ?? ''),
            );
        }
        if ($action === 'reply') {
            return $ig->replyComment($token, (string) ($payload['comment_id'] ?? ''), (string) ($payload['message'] ?? ''));
        }
        if ($action === 'hide') {
            return $ig->hideComment($token, (string) ($payload['comment_id'] ?? ''), true);
        }
        if ($action === 'message') {
            throw new \RuntimeException('Send Instagram replies from Communications, on a conversation that already has the customer sender id.', 403);
        }
        throw new \InvalidArgumentException('Unknown Instagram action.');
    }

    public function ingestInstagramFeed(array $context, ?array $row = null, string $token = '', string $igUserId = '', int $limit = 12): array
    {
        $row = $row ?: $this->find($context, 'instagram');
        if (!$row || (string) ($row['connection_status'] ?? '') !== 'Connected') {
            throw new \RuntimeException('Connect Instagram before using this action.', 403);
        }
        $token = $token !== '' ? $token : $this->tokenFor($context, 'instagram');
        if ($token === '') {
            throw new \RuntimeException('Instagram has no usable token. Reconnect the account.');
        }
        $igUserId = $igUserId !== '' ? $igUserId : (string) ($row['external_account_id'] ?? '');
        $ig = $this->instagram();
        $items = $ig->media($token, $igUserId, $limit);
        return array('items' => $items, 'leads' => array(), 'account' => array(
            'id' => $igUserId,
            'username' => (string) ($row['account_username'] ?? ''),
            'name' => (string) ($row['account_name'] ?? ''),
        ));
    }

    public function find(array $context, string $providerKey): ?array
    {
        $this->readySocialColumns();
        if (!$this->model->tableExists('crm_social_connections')) {
            return null;
        }
        // Integrations are brand-shared across Applist branches.
        $b = $this->model->db()->table('crm_social_connections');
        $this->model->applyTenant($b, $this->model->brandWideContext($context));
        $b->where('provider_key', strtolower(trim($providerKey)));
        $b->orderBy('id', 'DESC');
        return $this->preferConnected($b->get()->getResultArray());
    }

    /**
     * Keep the live account when a brand has more than one row for a provider.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<string,mixed>|null
     */
    protected function preferConnected(array $rows): ?array
    {
        foreach ($rows as $row) {
            if ((string) ($row['connection_status'] ?? '') === 'Connected' && trim((string) ($row['encrypted_access_token'] ?? '')) !== '') {
                return $row;
            }
        }
        return isset($rows[0]) ? $rows[0] : null;
    }

    /**
     * Update the same account. A different external id becomes a new row.
     *
     * @param array<string,mixed> $context
     * @return array<string,mixed>|null
     */
    protected function resolveSaveTarget(array $context, string $providerKey, string $accountId): ?array
    {
        $accountId = trim($accountId);
        $primary = $this->find($context, $providerKey);
        if ($accountId === '') {
            if ($primary && trim((string) ($primary['external_account_id'] ?? '')) !== '' && (string) ($primary['connection_status'] ?? '') === 'Connected') {
                return null;
            }
            return $primary;
        }
        $rows = $this->rows($context);
        foreach ($rows as $row) {
            if ((string) ($row['provider_key'] ?? '') !== $providerKey) {
                continue;
            }
            if ((string) ($row['external_account_id'] ?? '') === $accountId || (string) ($row['external_page_id'] ?? '') === $accountId) {
                return $row;
            }
        }
        if ($primary && trim((string) ($primary['external_account_id'] ?? '')) === '') {
            return $primary;
        }
        return null;
    }

    public function callbackUrl(string $providerKey): string
    {
        if ($providerKey === 'instagram') {
            return $this->instagram()->redirectUri();
        }
        $base = rtrim((string) (config('App')->baseURL ?? 'http://localhost/'), '/');
        return $base . '/index.php/crm/social/' . rawurlencode($providerKey) . '/callback';
    }

    public function graphGet(string $url): array
    {
        $body = $this->http($url, 'GET', '');
        return $body;
    }

    public function graphPost(string $url, array $fields): array
    {
        return $this->http($url, 'POST', http_build_query($fields));
    }

    protected function http(string $url, string $method, string $body): array
    {
        $headers = "Content-Type: application/x-www-form-urlencoded\r\n";
        $ctx = stream_context_create(array(
            'http' => array(
                'method' => $method,
                'header' => $headers,
                'content' => $body,
                'timeout' => 12,
                'ignore_errors' => true,
            ),
        ));
        $raw = @file_get_contents($url, false, $ctx);
        $json = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($json)) {
            return array('ok' => false, 'error' => 'The provider did not return a readable response.', 'body' => array());
        }
        if (!empty($json['error'])) {
            $message = is_array($json['error']) ? (string) ($json['error']['message'] ?? 'Provider error') : (string) $json['error'];
            return array('ok' => false, 'error' => $message, 'body' => $json);
        }
        return array('ok' => true, 'error' => '', 'body' => $json);
    }

    protected function rows(array $context): array
    {
        $this->readySocialColumns();
        if (!$this->model->tableExists('crm_social_connections')) {
            return array();
        }
        // Integrations are brand-shared across Applist branches.
        $b = $this->model->db()->table('crm_social_connections');
        $this->model->applyTenant($b, $this->model->brandWideContext($context));
        return $b->get()->getResultArray();
    }

    protected function publicCard(array $provider, ?array $row): array
    {
        $status = $row ? (string) ($row['connection_status'] ?? 'Not Connected') : 'Not Connected';
        $badges = array('Lead capture');
        if (!empty($provider['publishing'])) {
            $badges[] = 'Publishing';
        }
        if (!empty($provider['messaging'])) {
            $badges[] = 'Messaging';
        }
        if (!empty($provider['webhooks'])) {
            $badges[] = 'Webhook';
        }
        $granted = $row ? trim((string) ($row['granted_scopes'] ?? '')) : '';
        $canReadComments = null;
        if ($provider['key'] === 'instagram' && $granted !== '') {
            $canReadComments = stripos($granted, 'manage_comments') !== false;
        }
        return array(
            'key' => $provider['key'],
            'label' => $provider['label'],
            'category' => $provider['category'],
            'family' => $provider['family'],
            'status' => $status,
            'account_name' => $row ? (string) ($row['account_name'] ?? '') : '',
            'account_username' => $row ? (string) ($row['account_username'] ?? '') : '',
            'page_id' => $row ? (string) ($row['external_page_id'] ?? '') : '',
            'last_tested_at' => $row ? (string) ($row['last_tested_at'] ?? '') : '',
            'last_error' => $row ? (string) ($row['last_error'] ?? '') : '',
            'granted_scopes' => $granted,
            'can_read_comments' => $canReadComments,
            'webhook_verify_token' => $row ? (string) ($row['webhook_verify_token'] ?? '') : '',
            'capabilities' => array(
                'publishing' => !empty($provider['publishing']),
                'messaging' => !empty($provider['messaging']),
                'lead_capture' => true,
                'comments' => !empty($provider['comments']),
                'analytics' => false,
                'webhooks' => !empty($provider['webhooks']),
            ),
            'badges' => $badges,
            'has_token' => $row && trim((string) ($row['encrypted_access_token'] ?? '')) !== '',
            'callback_url' => $this->callbackUrl($provider['key']),
            'webhook_url' => $provider['key'] === 'instagram' ? $this->instagramWebhookUrl() : $this->metaWebhookUrl(),
            'oauth_configured' => $provider['key'] === 'instagram' ? $this->instagram()->isConfigured() : ($this->metaAppId() !== '' && $this->metaAppSecret() !== ''),
            'auth_mode' => $provider['key'] === 'instagram' ? 'instagram_login' : ($provider['family'] === 'meta' ? 'facebook_login' : 'manual'),
            'requires_page_id' => $provider['key'] !== 'instagram' && $provider['family'] === 'meta',
            'guide' => $this->registry->guide($provider['key']),
        );
    }

    protected function beginInstagramOAuth(array $context, array $provider): array
    {
        $this->ensureInstagramPlaceholder($context);
        if (!$this->instagram()->isConfigured()) {
            return array(
                'mode' => 'guide',
                'message' => 'Set the Instagram App ID and App Secret in app/Config/SalesInstagramConfig.php, then click Connect again. Advanced Setup can store an Instagram user token without a Facebook Page id.',
                'guide' => $this->registry->guide('instagram'),
            );
        }
        $state = $this->storeOauthState($context, 'instagram');
        $url = $this->instagram()->authorizeUrl($this->callbackUrl('instagram'), $state);
        return array('mode' => 'redirect', 'url' => $url);
    }

    protected function finishInstagramOAuth(string $code, string $state): array
    {
        $stateRow = $this->consumeOauthState($state, 'instagram');
        $context = array(
            'company_id' => (int) $stateRow['company_id'],
            'brand_id' => (int) $stateRow['brand_id'],
            'user_id' => (int) $stateRow['user_id'],
            'can_access' => true,
            'permissions' => array('settings.manage'),
            'access_scope' => 'company',
        );
        $pack = $this->instagram()->exchangeCode($code, $this->callbackUrl('instagram'));
        $this->saveAdvanced($context, 'instagram', array(
            'access_token' => (string) $pack['access_token'],
            'instagram_user_id' => (string) ($pack['user_id'] ?? ''),
            'app_id' => $this->instagram()->appId(),
            'expires_in' => (int) ($pack['expires_in'] ?? 0),
            'granted_scopes' => (string) ($pack['permissions'] ?? ''),
            'token_type' => 'ig_user',
        ));
        $this->test($context, 'instagram');
        return array('ok' => true, 'provider' => 'instagram');
    }

    protected function testInstagram(array $context, array $row, string $token): array
    {
        $row = $this->refreshInstagramIfNeeded($row);
        $token = $this->vault->decrypt((string) ($row['encrypted_access_token'] ?? ''));
        try {
            $me = $this->instagram()->me($token);
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            $status = stripos($message, 'expired') !== false ? 'Connection Expired' : 'Needs Attention';
            $this->touch($row, $status, $message);
            return array('ok' => false, 'status' => $status, 'message' => $message);
        }
        $profile = $this->instagram()->publicProfile($me);
        $now = date('Y-m-d H:i:s');
        $scopes = $this->instagram()->tokenPermissions($token);
        $scopeStr = implode(',', $scopes);
        $canRead = $this->instagram()->canReadComments($scopes);
        $update = array(
            'connection_status' => 'Connected',
            'account_name' => $profile['name'] !== '' ? $profile['name'] : ($profile['username'] !== '' ? $profile['username'] : $row['account_name']),
            'account_username' => $profile['username'] !== '' ? $profile['username'] : $row['account_username'],
            'external_account_id' => $profile['id'] !== '' ? $profile['id'] : $row['external_account_id'],
            'last_error' => null,
            'last_tested_at' => $now,
            'last_sync_at' => $now,
            'updated_at' => $now,
        );
        if ($this->model->db()->fieldExists('token_type', 'crm_social_connections')) {
            $update['token_type'] = 'ig_user';
        }
        if ($this->model->db()->fieldExists('granted_scopes', 'crm_social_connections') && $scopeStr !== '') {
            $update['granted_scopes'] = mb_substr($scopeStr, 0, 500);
        }
        $this->model->db()->table('crm_social_connections')->where('id', (int) $row['id'])->update($update);
        $message = 'Instagram accepted the user token.';
        if ($scopeStr !== '') {
            $message .= ' Permissions: ' . $scopeStr . '.';
        }
        if (!$canRead) {
            $message .= ' This token cannot read comments. Enable instagram_business_manage_comments on the Instagram Login product, generate a new token, then click Save token.';
        }
        $canMessages = $this->instagram()->canReadMessages($scopes);
        if ($scopes && !$canMessages) {
            $message .= ' This token cannot receive DMs. Reconnect after enabling instagram_business_manage_messages.';
        }
        $igUserId = (string) ($update['external_account_id'] ?? '');
        $sub = array('ok' => false, 'fields' => array(), 'error' => '');
        if ($igUserId !== '') {
            $sub = $this->instagram()->subscribeWebhooks($token, $igUserId);
            if (!empty($sub['ok']) && in_array('messages', $sub['fields'], true)) {
                $message .= ' Live message webhooks are subscribed for this Instagram account.';
            } elseif (!empty($sub['error'])) {
                $message .= ' Account webhook subscription was not confirmed.';
            }
        }
        $conversationCount = $this->instagram()->conversationCount($token);
        $fields = isset($sub['fields']) && is_array($sub['fields']) ? $sub['fields'] : array();
        $debug = array(
            'config_app_id' => $this->instagram()->appId() !== '',
            'config_app_secret' => $this->instagram()->appSecret() !== '',
            'config_verify_token' => $this->instagram()->webhookVerifyToken() !== '',
            'token_saved' => true,
            'token_reads_profile' => true,
            'messages_permission' => $canMessages,
            'comments_permission' => $canRead,
            'messages_subscribed' => in_array('messages', $fields, true),
            'comments_subscribed' => in_array('comments', $fields, true),
            'conversations_api' => $conversationCount >= 0,
            'conversations_found' => $conversationCount > 0,
        );
        if (function_exists('log_message')) {
            log_message('info', 'Instagram debug ' . json_encode($debug));
        }
        return array(
            'ok' => true,
            'status' => 'Connected',
            'message' => $message,
            'account_name' => $update['account_name'],
            'account_username' => $update['account_username'],
            'granted_scopes' => $scopeStr,
            'can_read_comments' => $canRead,
            'debug' => $debug,
        );
    }

    protected function refreshInstagramIfNeeded(array $row): array
    {
        $expires = (string) ($row['token_expires_at'] ?? '');
        $token = $this->vault->decrypt((string) ($row['encrypted_access_token'] ?? ''));
        if ($token === '') {
            return $row;
        }
        $due = $expires === '' || strtotime($expires) < (time() + 7 * 86400);
        if (!$due) {
            return $row;
        }
        $fresh = $this->instagram()->refreshLongLived($token);
        if (empty($fresh['access_token'])) {
            if ($expires !== '' && strtotime($expires) < time()) {
                $this->touch($row, 'Connection Expired', 'The Instagram token expired. Reconnect the account.');
            }
            return $row;
        }
        $now = date('Y-m-d H:i:s');
        $expiresAt = !empty($fresh['expires_in']) ? date('Y-m-d H:i:s', time() + (int) $fresh['expires_in']) : $expires;
        $data = array(
            'encrypted_access_token' => $this->vault->encrypt((string) $fresh['access_token']),
            'token_expires_at' => $expiresAt,
            'updated_at' => $now,
        );
        if ($this->model->db()->fieldExists('last_refreshed_at', 'crm_social_connections')) {
            $data['last_refreshed_at'] = $now;
        }
        $this->model->db()->table('crm_social_connections')->where('id', (int) $row['id'])->update($data);
        $row['encrypted_access_token'] = $data['encrypted_access_token'];
        $row['token_expires_at'] = $expiresAt;
        return $row;
    }

    protected function writeTokenMeta(array $row, array $payload): void
    {
        $data = array('updated_at' => date('Y-m-d H:i:s'));
        $expiresIn = (int) ($payload['expires_in'] ?? 0);
        if ($expiresIn > 0) {
            $data['token_expires_at'] = date('Y-m-d H:i:s', time() + $expiresIn);
        }
        if ($this->model->db()->fieldExists('granted_scopes', 'crm_social_connections') && isset($payload['granted_scopes'])) {
            $data['granted_scopes'] = mb_substr((string) $payload['granted_scopes'], 0, 500);
        }
        if ($this->model->db()->fieldExists('token_type', 'crm_social_connections')) {
            $data['token_type'] = (string) ($payload['token_type'] ?? 'ig_user');
        }
        $this->model->db()->table('crm_social_connections')->where('id', (int) $row['id'])->update($data);
    }

    protected function storeOauthState(array $context, string $providerKey): string
    {
        $state = bin2hex(random_bytes(16));
        $this->model->db()->table('crm_social_oauth_states')->insert(array(
            'company_id' => $this->model->companyId($context),
            'brand_id' => $this->model->brandId($context),
            'user_id' => (int) ($context['user_id'] ?? 0),
            'provider_key' => $providerKey,
            'state_code' => $state,
            'expires_at' => date('Y-m-d H:i:s', time() + 900),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return $state;
    }

    protected function consumeOauthState(string $state, string $providerKey): array
    {
        $stateRow = $this->model->db()->table('crm_social_oauth_states')->where('state_code', $state)->get()->getRowArray();
        if (!$stateRow || strtotime((string) $stateRow['expires_at']) < time() || (string) $stateRow['provider_key'] !== $providerKey) {
            throw new \InvalidArgumentException('This connection request expired. Start Connect again.');
        }
        $this->model->db()->table('crm_social_oauth_states')->where('id', (int) $stateRow['id'])->delete();
        return $stateRow;
    }

    protected function ensureInstagramPlaceholder(array $context): void
    {
        if ($this->find($context, 'instagram')) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('crm_social_connections')->insert(array(
            'company_id' => $this->model->companyId($context),
            'brand_id' => $this->model->brandId($context),
            'provider_key' => 'instagram',
            'app_id' => $this->instagram()->appId(),
            'connection_status' => 'Not Connected',
            'webhook_verify_token' => bin2hex(random_bytes(12)),
            'created_at' => $now,
            'updated_at' => $now,
        ));
    }

    public function instagramWebhookUrl(): string
    {
        return $this->publicWebhookBase() . '/index.php/crm/webhooks/instagram';
    }

    public function metaWebhookUrl(): string
    {
        return $this->publicWebhookBase() . '/index.php/crm/webhooks/meta';
    }

    /**
     * Public host for webhook callback display.
     * Production Meta URL stays https://efactor.tech; local AMPPS keeps localhost.
     * OAuth redirect stays on SalesInstagramConfig::OAUTH_REDIRECT_URI.
     */
    protected function readySocialColumns(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            (new SocialAccountService())->ensureColumns();
        } catch (\Throwable $e) {
        }
    }

    public function metaAppId(): string
    {
        $id = \Config\SalesInstagramConfig::usable(\Config\SalesInstagramConfig::META_APP_ID);
        if ($id === '') {
            $id = trim((string) getenv('META_APP_ID'));
        }
        return $id;
    }

    public function metaAppSecret(): string
    {
        $secret = \Config\SalesInstagramConfig::usable(\Config\SalesInstagramConfig::META_APP_SECRET);
        if ($secret === '') {
            $secret = trim((string) getenv('META_APP_SECRET'));
        }
        return $secret;
    }

    protected function publicWebhookBase(): string
    {
        $override = \Config\SalesInstagramConfig::usable(\Config\SalesInstagramConfig::WEBHOOK_PUBLIC_BASE);
        if ($override !== '') {
            return rtrim($override, '/');
        }

        $host = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string) $_SERVER['HTTP_HOST'])) : '';
        $host = preg_replace('/:\d+$/', '', $host);
        if ($host === 'efactor.tech' || $host === 'www.efactor.tech') {
            return 'https://efactor.tech';
        }

        $base = rtrim((string) (config('App')->baseURL ?? 'http://localhost/'), '/');
        return $base !== '' ? $base : 'http://localhost';
    }

    protected function touch(array $row, string $status, string $error): void
    {
        $this->model->db()->table('crm_social_connections')->where('id', (int) $row['id'])->update(array(
            'connection_status' => $status,
            'last_error' => mb_substr($error, 0, 480),
            'last_tested_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    public function instagramPosts(array $context, array $payload = array()): array
    {
        $pack = $this->connectedInstagram($context, 'media');
        $limit = (int) ($payload['limit'] ?? 12);
        $page = $pack['ig']->listMedia($pack['token'], $pack['ig_user_id'], $limit > 0 ? $limit : 12, (string) ($payload['after'] ?? ''));
        $links = $this->instagramCampaignLinks($context);
        $items = array();
        foreach ($page['items'] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = (string) ($item['id'] ?? '');
            $link = isset($links[$id]) ? $links[$id] : null;
            $items[] = array(
                'id' => $id,
                'caption' => (string) ($item['caption'] ?? ''),
                'media_type' => (string) ($item['media_type'] ?? ''),
                'media_url' => (string) ($item['media_url'] ?? ''),
                'thumbnail_url' => (string) ($item['thumbnail_url'] ?? ''),
                'permalink' => (string) ($item['permalink'] ?? ''),
                'timestamp' => (string) ($item['timestamp'] ?? ''),
                'comments_count' => $item['comments_count'],
                'like_count' => $item['like_count'],
                'campaign_id' => $link ? (int) $link['campaign_id'] : null,
                'campaign_name' => $link ? (string) $link['campaign_name'] : '',
                'sync_status' => 'Live',
                'state' => 'published',
            );
        }
        return array(
            'account' => array(
                'username' => (string) ($pack['row']['account_username'] ?? ''),
                'name' => (string) ($pack['row']['account_name'] ?? ''),
                'status' => 'Connected',
            ),
            'items' => $items,
            'drafts' => $this->instagramDrafts($context),
            'after' => (string) ($page['after'] ?? ''),
            'http_status' => (int) ($page['http_status'] ?? 200),
            'scheduling' => 'unavailable',
        );
    }

    public function instagramCommentInbox(array $context): array
    {
        $pack = $this->connectedInstagram($context, 'comments');
        $page = $pack['ig']->listMedia($pack['token'], $pack['ig_user_id'], 4, '');
        $posts = array();
        foreach ($page['items'] as $item) {
            if (!is_array($item) || empty($item['id'])) {
                continue;
            }
            $read = $pack['ig']->readComments($pack['token'], (string) $item['id']);
            $posts[] = array(
                'id' => (string) $item['id'],
                'caption' => (string) ($item['caption'] ?? ''),
                'media_type' => (string) ($item['media_type'] ?? ''),
                'thumbnail_url' => (string) ($item['thumbnail_url'] ?? ($item['media_url'] ?? '')),
                'permalink' => (string) ($item['permalink'] ?? ''),
                'timestamp' => (string) ($item['timestamp'] ?? ''),
                'comments_count' => $item['comments_count'],
                'outcome' => (string) ($read['outcome'] ?? ''),
                'returned_count' => (int) ($read['returned_count'] ?? 0),
                'http_status' => (int) ($read['http_status'] ?? 0),
                'error_code' => $read['error_code'] ?? null,
                'error_subcode' => $read['error_subcode'] ?? null,
                'fbtrace_id' => (string) ($read['fbtrace_id'] ?? ''),
                'error' => (string) ($read['error'] ?? ''),
                'can_read_comments' => $read['can_read_comments'] ?? null,
                'items' => isset($read['items']) && is_array($read['items']) ? $read['items'] : array(),
            );
        }
        return array(
            'account' => array(
                'username' => (string) ($pack['row']['account_username'] ?? ''),
                'status' => 'Connected',
            ),
            'posts' => $posts,
        );
    }

    public function linkInstagramPost(array $context, string $mediaId, $campaignRef): array
    {
        $this->assertInstagramAccess($context, 'link');
        $this->assertSocialSchema('crm_campaign_channels');
        $mediaId = preg_replace('/\D+/', '', $mediaId);
        if ($mediaId === '' || !preg_match('/^[0-9]{5,64}$/', $mediaId)) {
            throw new \InvalidArgumentException('Instagram media id is required.');
        }
        $campaignRef = trim((string) $campaignRef);
        if ($campaignRef === '' || $campaignRef === '0') {
            throw new \InvalidArgumentException('Choose a CRM campaign to link. Unlinked Instagram posts stay visible without one.');
        }
        $campaign = $this->ownedCampaign($context, $campaignRef);
        $existingForMedia = $this->instagramCampaignLinks($context);
        if (isset($existingForMedia[$mediaId]) && (int) $existingForMedia[$mediaId]['campaign_id'] !== (int) $campaign['id']) {
            throw new \RuntimeException('This Instagram post is already linked to ' . $existingForMedia[$mediaId]['campaign_name'] . '.', 409);
        }
        $b = $this->model->db()->table('crm_campaign_channels');
        $this->model->applyTenant($b, $context);
        $channel = $b->where('campaign_id', (int) $campaign['id'])->where('provider_key', 'instagram')->get()->getRowArray();
        if ($channel && trim((string) ($channel['external_post_id'] ?? '')) !== '' && (string) $channel['external_post_id'] !== $mediaId) {
            throw new \RuntimeException('This campaign is already linked to a different Instagram post.', 409);
        }
        $now = date('Y-m-d H:i:s');
        if ($channel) {
            $this->model->db()->table('crm_campaign_channels')->where('id', (int) $channel['id'])->update(array(
                'external_post_id' => $mediaId,
                'status' => (string) ($channel['status'] ?? '') === 'Published' ? 'Published' : 'Linked',
                'updated_at' => $now,
            ));
            return array('ok' => true, 'campaign_id' => (int) $campaign['id'], 'media_id' => $mediaId);
        }
        $connection = $this->find($context, 'instagram');
        $data = array(
            'company_id' => (int) ($campaign['company_id'] ?? 0),
            'brand_id' => (int) ($campaign['brand_id'] ?? 0),
            'campaign_id' => (int) $campaign['id'],
            'provider_key' => 'instagram',
            'social_connection_id' => $connection ? (int) $connection['id'] : null,
            'status' => 'Linked',
            'external_post_id' => $mediaId,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $branch = trim((string) ($campaign['factor_branch_id'] ?? ''));
        if ($branch === '') {
            throw new \InvalidArgumentException('This campaign has no Factor branch ownership, so the Instagram post was not linked.');
        }
        $scoped = $context;
        $scoped['factor_brand_id'] = trim((string) ($campaign['factor_brand_id'] ?? ''));
        $scoped['factor_branch_id'] = $branch;
        $scoped['branch_scope'] = 'branch';
        $data = $this->model->stampFactorScope($data, $scoped, 'crm_campaign_channels');
        if (!$this->model->db()->fieldExists('factor_brand_id', 'crm_campaign_channels')) {
            unset($data['factor_brand_id']);
        }
        if (!$this->model->db()->fieldExists('factor_branch_id', 'crm_campaign_channels')) {
            unset($data['factor_branch_id']);
        }
        if (!$this->model->db()->fieldExists('social_connection_id', 'crm_campaign_channels')) {
            unset($data['social_connection_id']);
        }
        $this->model->db()->table('crm_campaign_channels')->insert($data);
        return array('ok' => true, 'campaign_id' => (int) $campaign['id'], 'media_id' => $mediaId);
    }

    /**
     * @return array{row:array<string,mixed>,token:string,ig_user_id:string,ig:InstagramLoginService}
     */
    public function instagramSession(array $context, string $action): array
    {
        return $this->connectedInstagram($context, $action);
    }

    /**
     * @return array{row:array<string,mixed>,token:string,ig_user_id:string,ig:InstagramLoginService}
     */
    protected function connectedInstagram(array $context, string $action): array
    {
        $this->assertSocialSchema('crm_social_connections');
        $this->assertInstagramAccess($context, $action);
        $row = $this->find($context, 'instagram');
        if (!$row || (string) ($row['connection_status'] ?? '') !== 'Connected') {
            throw new \RuntimeException('Connect Instagram before using this action.', 403);
        }
        $token = $this->tokenFor($context, 'instagram');
        if ($token === '') {
            throw new \RuntimeException('Instagram has no usable token. Reconnect the account.');
        }
        return array(
            'row' => $row,
            'token' => $token,
            'ig_user_id' => (string) ($row['external_account_id'] ?? ''),
            'ig' => $this->instagram(),
        );
    }

    /**
     * @return array<string,array{campaign_id:int,campaign_name:string}>
     */
    protected function instagramCampaignLinks(array $context): array
    {
        if (!$this->model->tableExists('crm_campaign_channels')) {
            return array();
        }
        $b = $this->model->db()->table('crm_campaign_channels');
        $this->model->applyTenant($b, $this->model->brandWideContext($context));
        $rows = $b->where('provider_key', 'instagram')->get()->getResultArray();
        $ids = array();
        foreach ($rows as $row) {
            $mediaId = trim((string) ($row['external_post_id'] ?? ''));
            $campaignId = (int) ($row['campaign_id'] ?? 0);
            if ($mediaId !== '' && $campaignId > 0) {
                $ids[$mediaId] = $campaignId;
            }
        }
        if (!$ids || !$this->model->tableExists('crm_campaigns')) {
            return array();
        }
        $c = $this->model->db()->table('crm_campaigns');
        $this->model->applyTenant($c, $this->model->brandWideContext($context));
        $c->whereIn('id', array_values(array_unique($ids)));
        $c->where('deleted_at IS NULL', null, false);
        $names = array();
        foreach ($c->get()->getResultArray() as $campaign) {
            $names[(int) $campaign['id']] = (string) ($campaign['name'] ?? $campaign['campaign_no'] ?? '');
        }
        $out = array();
        foreach ($ids as $mediaId => $campaignId) {
            if (!isset($names[$campaignId])) {
                continue;
            }
            $out[$mediaId] = array('campaign_id' => $campaignId, 'campaign_name' => $names[$campaignId]);
        }
        return $out;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    protected function instagramDrafts(array $context): array
    {
        if (!$this->model->tableExists('crm_campaign_channels') || !$this->model->tableExists('crm_campaigns')) {
            return array();
        }
        $b = $this->model->db()->table('crm_campaign_channels');
        $this->model->applyTenant($b, $this->model->brandWideContext($context));
        $rows = $b->where('provider_key', 'instagram')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            if (trim((string) ($row['external_post_id'] ?? '')) !== '') {
                continue;
            }
            $status = (string) ($row['status'] ?? '');
            if (!in_array($status, array('Draft', 'Scheduled', 'Connection Required'), true)) {
                continue;
            }
            $campaignQuery = $this->model->db()->table('crm_campaigns');
            $this->model->applyTenant($campaignQuery, $this->model->brandWideContext($context));
            $campaign = $campaignQuery->where('id', (int) $row['campaign_id'])->where('deleted_at IS NULL', null, false)->get()->getRowArray();
            $out[] = array(
                'id' => 'draft-' . (int) $row['id'],
                'caption' => (string) ($row['caption'] ?? ''),
                'media_type' => 'DRAFT',
                'media_url' => (string) ($row['media_url'] ?? ''),
                'thumbnail_url' => '',
                'permalink' => '',
                'timestamp' => (string) ($row['updated_at'] ?? ''),
                'comments_count' => null,
                'like_count' => null,
                'campaign_id' => (int) ($row['campaign_id'] ?? 0) ?: null,
                'campaign_name' => $campaign ? (string) ($campaign['name'] ?? '') : '',
                'sync_status' => $status,
                'state' => strtolower($status) === 'scheduled' ? 'scheduled' : 'draft',
            );
        }
        return $out;
    }

    /**
     * @return array<string,mixed>
     */
    protected function ownedCampaign(array $context, string $ref): array
    {
        $b = $this->model->db()->table('crm_campaigns');
        $this->model->applyTenant($b, $context);
        $b->where('deleted_at IS NULL', null, false);
        if (ctype_digit($ref)) {
            $b->where('id', (int) $ref);
        } else {
            $b->where('campaign_no', $ref);
        }
        $row = $b->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found for this brand.');
        }
        return $row;
    }

    protected function assertInstagramAccess(array $context, string $action): void
    {
        $access = new \App\Services\Sales\SalesAccessService();
        if (!empty($context['is_admin']) || $access->can($context, 'sales.*') || $access->can($context, 'settings.manage')) {
            return;
        }
        if ($action === 'reply' || $action === 'hide' || $action === 'link') {
            if ($access->can($context, 'communications.reply')) {
                return;
            }
            throw new \RuntimeException('Not allowed to reply on Instagram.', 403);
        }
        if ($access->can($context, 'communications.view') || $access->can($context, 'crm.view') || $access->can($context, 'leads.view')) {
            return;
        }
        throw new \RuntimeException('Not allowed to view Instagram content.', 403);
    }

    protected function assertManage(array $context): void
    {
        $access = new \App\Services\Sales\SalesAccessService();
        if ($access->can($context, 'settings.manage') || $access->can($context, 'sales.*') || !empty($context['is_admin'])) {
            return;
        }
        throw new \RuntimeException('Not allowed to connect social accounts.', 403);
    }

    protected function clip($value): string
    {
        return mb_substr(trim((string) $value), 0, 160);
    }
}
