<?php

namespace App\Services\Crm\Social;

use App\Models\Sales\SalesBaseModel;
use App\Services\Crm\CrmCommunicationService;
use App\Services\Sales\SalesAccessService;
use Config\SalesInstagramConfig;

/**
 * Several social accounts per Factor brand. Platform app credentials stay central.
 * PHP 7.4 compatible.
 */
class SocialAccountService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SocialConnectionService */
    protected $connections;
    /** @var SocialTokenVault */
    protected $vault;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->connections = new SocialConnectionService();
        $this->vault = new SocialTokenVault();
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function overview(array $context): array
    {
        $this->ensureColumns();
        $rows = $this->brandRows($context);
        $grouped = array('instagram' => array(), 'facebook' => array(), 'whatsapp' => array());
        foreach ($rows as $row) {
            $key = (string) ($row['provider_key'] ?? '');
            if (!isset($grouped[$key])) {
                continue;
            }
            $grouped[$key][] = $this->card($row);
        }
        $whatsappReady = SalesInstagramConfig::usable(SalesInstagramConfig::WHATSAPP_CONFIG_ID) !== ''
            && $this->metaAppId() !== ''
            && $this->metaSecret() !== '';
        return array(
            'instagram' => array(
                'accounts' => $grouped['instagram'],
                'requirement' => $this->instagram()->isConfigured() ? '' : 'Instagram App ID and App Secret are not set in the central SalesInstagramConfig file.',
            ),
            'facebook' => array(
                'accounts' => $grouped['facebook'],
                'oauth_ready' => $this->metaAppId() !== '' && $this->metaSecret() !== '',
                'requirement' => ($this->metaAppId() !== '' && $this->metaSecret() !== '') ? '' : 'The central Meta app id and app secret are not set. Facebook Pages cannot be connected yet.',
            ),
            'whatsapp' => array(
                'accounts' => $grouped['whatsapp'],
                'embedded_ready' => $whatsappReady,
                'app_id' => $this->metaAppId(),
                'config_id' => SalesInstagramConfig::usable(SalesInstagramConfig::WHATSAPP_CONFIG_ID),
                'requirement' => $whatsappReady ? '' : $this->whatsappRequirement(),
            ),
            'webhooks' => array(
                'instagram' => $this->connections->instagramWebhookUrl(),
                'meta' => $this->connections->metaWebhookUrl(),
            ),
            'token_key' => $this->vault->usesLegacyKey() ? 'legacy' : 'server',
        );
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function beginWhatsApp(array $context): array
    {
        $this->assertOwner($context);
        $ready = SalesInstagramConfig::usable(SalesInstagramConfig::WHATSAPP_CONFIG_ID) !== ''
            && $this->metaAppId() !== ''
            && $this->metaSecret() !== '';
        if (!$ready) {
            return array(
                'mode' => 'setup_pending',
                'status' => 'Setup Pending',
                'message' => $this->whatsappRequirement(),
            );
        }
        return array(
            'mode' => 'embedded_signup',
            'app_id' => $this->metaAppId(),
            'config_id' => SalesInstagramConfig::usable(SalesInstagramConfig::WHATSAPP_CONFIG_ID),
            'graph_version' => SalesInstagramConfig::GRAPH_VERSION,
        );
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function completeWhatsApp(array $context, array $payload): array
    {
        $this->assertOwner($context);
        $this->ensureColumns();
        if ($this->metaAppId() === '' || $this->metaSecret() === '') {
            throw new \RuntimeException('WhatsApp setup is not finished on the Meta app. ' . $this->whatsappRequirement(), 503);
        }
        $code = trim((string) ($payload['code'] ?? ''));
        if ($code === '') {
            throw new \InvalidArgumentException('Meta did not return an authorization code.');
        }
        $tokenUrl = 'https://graph.facebook.com/' . $this->version() . '/oauth/access_token?client_id=' . rawurlencode($this->metaAppId())
            . '&client_secret=' . rawurlencode($this->metaSecret())
            . '&code=' . rawurlencode($code);
        $token = $this->connections->graphGet($tokenUrl);
        if (empty($token['ok']) || empty($token['body']['access_token'])) {
            throw new \RuntimeException((string) ($token['error'] ?? 'Meta did not return a WhatsApp token.'));
        }
        $access = (string) $token['body']['access_token'];
        $waba = preg_replace('/\D+/', '', (string) ($payload['waba_id'] ?? ''));
        $phoneId = preg_replace('/\D+/', '', (string) ($payload['phone_number_id'] ?? ''));
        $checked = $this->verifyWhatsApp($access, $waba, $phoneId);
        $this->assertFree('whatsapp', $checked['phone_number_id'], $context);
        $this->saveAccount($context, 'whatsapp', array(
            'external_account_id' => $checked['phone_number_id'],
            'phone_number_id' => $checked['phone_number_id'],
            'external_business_id' => $checked['waba_id'],
            'account_name' => $checked['name'],
            'account_username' => $checked['display'],
            'access_token' => $access,
            'connection_status' => 'Connected',
            'app_id' => $this->metaAppId(),
        ));
        return array('status' => 'Connected', 'account_name' => $checked['name'], 'phone' => $checked['display']);
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function facebookPages(array $context): array
    {
        $this->assertOwner($context);
        $row = $this->userTokenRow($context);
        if (!$row) {
            return array('items' => array(), 'requirement' => 'Connect Facebook first, then choose a Page.');
        }
        $token = $this->vault->decrypt((string) ($row['encrypted_access_token'] ?? ''));
        if ($token === '') {
            return array('items' => array(), 'requirement' => 'The Facebook login expired. Connect again.');
        }
        $res = $this->connections->graphGet('https://graph.facebook.com/' . $this->version() . '/me/accounts?fields=id,name,access_token&access_token=' . rawurlencode($token));
        if (empty($res['ok'])) {
            $message = (string) ($res['error'] ?? 'Meta did not return Pages.');
            $status = stripos($message, 'permission') !== false ? 'Permission Required' : 'Action Required';
            $this->touch($row, $status, $message);
            return array('items' => array(), 'requirement' => $message, 'status' => $status);
        }
        $items = array();
        $data = isset($res['body']['data']) && is_array($res['body']['data']) ? $res['body']['data'] : array();
        foreach ($data as $page) {
            if (!is_array($page) || empty($page['id'])) {
                continue;
            }
            $items[] = array('id' => (string) $page['id'], 'name' => (string) ($page['name'] ?? 'Facebook Page'));
        }
        if (!$items) {
            return array('items' => array(), 'requirement' => 'This Facebook login has no Pages. Permission pages_show_list is required.');
        }
        return array('items' => $items, 'requirement' => '');
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function selectFacebookPage(array $context, string $pageId): array
    {
        $this->assertOwner($context);
        $this->ensureColumns();
        $pageId = preg_replace('/\D+/', '', $pageId);
        if ($pageId === '') {
            throw new \InvalidArgumentException('Choose a Facebook Page.');
        }
        $row = $this->userTokenRow($context);
        if (!$row) {
            throw new \RuntimeException('Connect Facebook before choosing a Page.', 403);
        }
        $token = $this->vault->decrypt((string) ($row['encrypted_access_token'] ?? ''));
        $res = $this->connections->graphGet('https://graph.facebook.com/' . $this->version() . '/' . rawurlencode($pageId) . '?fields=id,name,access_token&access_token=' . rawurlencode($token));
        if (empty($res['ok']) || empty($res['body']['id'])) {
            $message = (string) ($res['error'] ?? 'Meta did not grant this Page.');
            throw new \RuntimeException($message);
        }
        $pageToken = (string) ($res['body']['access_token'] ?? '');
        if ($pageToken === '') {
            throw new \RuntimeException('Meta did not return a Page token. pages_show_list is required.');
        }
        $this->assertFree('facebook', $pageId, $context);
        $saved = $this->saveAccount($context, 'facebook', array(
            'external_account_id' => $pageId,
            'external_page_id' => $pageId,
            'account_name' => (string) ($res['body']['name'] ?? 'Facebook Page'),
            'access_token' => $pageToken,
            'connection_status' => 'Connected',
            'app_id' => $this->metaAppId(),
        ));
        return $saved;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function disconnect(array $context, int $id): array
    {
        $this->assertOwner($context);
        $row = $this->ownedRow($context, $id);
        $this->model->db()->table('crm_social_connections')->where('id', (int) $row['id'])->update(array(
            'encrypted_access_token' => null,
            'encrypted_refresh_token' => null,
            'connection_status' => 'Disconnected',
            'last_error' => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return array('ok' => true, 'status' => 'Disconnected');
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function protectTokens(array $context): array
    {
        $this->assertOwner($context);
        if ($this->vault->usesLegacyKey()) {
            return array(
                'updated' => 0,
                'message' => 'Set encryption.key or CI_ENCRYPTION_KEY on the server first. Existing tokens stay readable with the original key until then.',
            );
        }
        $rows = $this->brandRows($context);
        $updated = 0;
        foreach ($rows as $row) {
            $stored = (string) ($row['encrypted_access_token'] ?? '');
            if ($stored === '') {
                continue;
            }
            $fresh = $this->vault->protect($stored);
            if ($fresh !== '' && $fresh !== $stored) {
                $this->model->db()->table('crm_social_connections')->where('id', (int) $row['id'])->update(array(
                    'encrypted_access_token' => $fresh,
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
                $updated++;
            }
        }
        return array('updated' => $updated, 'message' => $updated ? 'Stored tokens now use the server key.' : 'Tokens already use the server key.');
    }

    /**
     * @param array<string,mixed> $connection
     * @param array<int,array<string,string>> $messages
     */
    public function recordInbound(array $connection, string $channel, array $messages): void
    {
        if (!$messages || !$this->model->tableExists('crm_communications')) {
            return;
        }
        $context = array(
            'company_id' => (int) ($connection['company_id'] ?? 0),
            'brand_id' => (int) ($connection['brand_id'] ?? 0),
            'factor_brand_id' => (string) ($connection['factor_brand_id'] ?? ''),
            'user_id' => (int) ($connection['connected_by'] ?? 0),
            'is_admin' => true,
            'can_access' => true,
            'permissions' => array('communications.reply', 'communications.view'),
            'access_scope' => 'company',
        );
        $svc = new CrmCommunicationService();
        foreach ($messages as $message) {
            $from = trim((string) ($message['from'] ?? ''));
            $text = trim((string) ($message['text'] ?? ''));
            $mid = trim((string) ($message['id'] ?? ''));
            if ($from === '' || $text === '' || $mid === '') {
                continue;
            }
            if ($this->messageExists($mid)) {
                continue;
            }
            try {
                $svc->createConversation($context, array(
                    'channel' => $channel,
                    'contact_name' => $channel === 'whatsapp' ? $from : ('Facebook user ' . substr($from, -4)),
                    'contact_phone' => $channel === 'whatsapp' ? $from : '',
                    'external_contact_id' => $from,
                    'body' => $text,
                    'direction' => 'Inbound',
                    'external_message_id' => $mid,
                    'brand_shared' => 1,
                ));
            } catch (\Throwable $e) {
                unset($e);
            }
        }
    }

    public function ensureColumns(): void
    {
        if (!$this->model->tableExists('crm_social_connections')) {
            return;
        }
        $db = $this->model->db();
        if (!$db->fieldExists('factor_brand_id', 'crm_social_connections')) {
            $db->query('ALTER TABLE `crm_social_connections` ADD COLUMN `factor_brand_id` VARCHAR(40) NOT NULL DEFAULT \'\' AFTER `brand_id`');
        }
        if (!$db->fieldExists('phone_number_id', 'crm_social_connections')) {
            $db->query('ALTER TABLE `crm_social_connections` ADD COLUMN `phone_number_id` VARCHAR(40) NULL AFTER `external_page_id`');
        }
        $blank = $db->table('crm_social_connections')->where('factor_brand_id', '')->get()->getResultArray();
        foreach ($blank as $row) {
            $brand = $this->model->factorBrandId(array(
                'company_id' => (int) ($row['company_id'] ?? 0),
                'brand_id' => (int) ($row['brand_id'] ?? 0),
            ));
            if ($brand === '') {
                continue;
            }
            $db->table('crm_social_connections')->where('id', (int) $row['id'])->update(array('factor_brand_id' => $brand));
        }
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function saveAccount(array $context, string $provider, array $data): array
    {
        $this->ensureColumns();
        $external = trim((string) ($data['external_account_id'] ?? ''));
        $existing = $external !== '' ? $this->findSame($context, $provider, $external) : null;
        $now = date('Y-m-d H:i:s');
        $save = array(
            'account_name' => mb_substr((string) ($data['account_name'] ?? ''), 0, 160),
            'account_username' => mb_substr((string) ($data['account_username'] ?? ''), 0, 160),
            'external_account_id' => mb_substr($external, 0, 80),
            'external_page_id' => mb_substr((string) ($data['external_page_id'] ?? ''), 0, 80),
            'external_business_id' => mb_substr((string) ($data['external_business_id'] ?? ''), 0, 80),
            'app_id' => mb_substr((string) ($data['app_id'] ?? ''), 0, 80),
            'connection_status' => (string) ($data['connection_status'] ?? 'Action Required'),
            'connected_by' => (int) ($context['user_id'] ?? 0) ?: null,
            'connected_at' => $now,
            'updated_at' => $now,
            'last_error' => null,
        );
        if ($this->model->db()->fieldExists('phone_number_id', 'crm_social_connections')) {
            $save['phone_number_id'] = mb_substr((string) ($data['phone_number_id'] ?? ''), 0, 40);
        }
        $token = trim((string) ($data['access_token'] ?? ''));
        if ($token !== '') {
            $save['encrypted_access_token'] = $this->vault->encrypt($token);
        }
        if ($existing) {
            $this->model->db()->table('crm_social_connections')->where('id', (int) $existing['id'])->update($save);
            $id = (int) $existing['id'];
        } else {
            $save['company_id'] = $this->model->companyId($context);
            $save['brand_id'] = $this->model->brandId($context);
            $save['factor_brand_id'] = $this->model->factorBrandId($context);
            $save['provider_key'] = $provider;
            $save['webhook_verify_token'] = bin2hex(random_bytes(12));
            $save['created_at'] = $now;
            $this->model->db()->table('crm_social_connections')->insert($save);
            $id = (int) $this->model->db()->insertID();
        }
        $row = $this->model->db()->table('crm_social_connections')->where('id', $id)->get()->getRowArray();
        return $this->card($row ?: array());
    }

    /**
     * @param array<string,mixed> $context
     */
    public function assertFree(string $provider, string $externalId, array $context): void
    {
        $this->ensureColumns();
        $externalId = trim($externalId);
        if ($externalId === '' || !$this->model->tableExists('crm_social_connections')) {
            return;
        }
        $rows = $this->model->db()->table('crm_social_connections')
            ->where('provider_key', $provider)
            ->groupStart()
            ->where('external_account_id', $externalId)
            ->orWhere('external_page_id', $externalId)
            ->orWhere('external_business_id', $externalId)
            ->groupEnd()
            ->get()->getResultArray();
        $mine = $this->brandMark($context);
        foreach ($rows as $row) {
            if ((string) ($row['connection_status'] ?? '') === 'Disconnected') {
                continue;
            }
            if ($this->brandMark($row) !== $mine) {
                throw new \RuntimeException('This social account is already connected to another brand. Disconnect it there before connecting it here.', 409);
            }
        }
    }

    /**
     * @return array{phone_number_id:string,waba_id:string,name:string,display:string}
     */
    protected function verifyWhatsApp(string $token, string $waba, string $phoneId): array
    {
        if ($phoneId === '') {
            throw new \InvalidArgumentException('Meta did not return a WhatsApp phone number id.');
        }
        $res = $this->connections->graphGet('https://graph.facebook.com/' . $this->version() . '/' . rawurlencode($phoneId) . '?fields=id,display_phone_number,verified_name&access_token=' . rawurlencode($token));
        if (empty($res['ok']) || (string) ($res['body']['id'] ?? '') === '') {
            throw new \RuntimeException((string) ($res['error'] ?? 'Meta did not confirm this WhatsApp number. The Embedded Signup configuration or whatsapp_business_management permission is missing.'));
        }
        if ($waba !== '') {
            $owned = $this->connections->graphGet('https://graph.facebook.com/' . $this->version() . '/' . rawurlencode($waba) . '/phone_numbers?access_token=' . rawurlencode($token));
            if (empty($owned['ok'])) {
                throw new \RuntimeException((string) ($owned['error'] ?? 'Meta did not confirm the WhatsApp business account.'));
            }
        }
        return array(
            'phone_number_id' => (string) $res['body']['id'],
            'waba_id' => $waba,
            'name' => (string) ($res['body']['verified_name'] ?? 'WhatsApp Business'),
            'display' => (string) ($res['body']['display_phone_number'] ?? ''),
        );
    }

    /**
     * @param array<string,mixed> $context
     * @return array<int,array<string,mixed>>
     */
    protected function brandRows(array $context): array
    {
        if (!$this->model->tableExists('crm_social_connections')) {
            return array();
        }
        $b = $this->model->db()->table('crm_social_connections');
        $this->model->applyTenant($b, $this->model->brandWideContext($context));
        return $b->orderBy('id', 'DESC')->get()->getResultArray();
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>|null
     */
    protected function userTokenRow(array $context): ?array
    {
        foreach ($this->brandRows($context) as $row) {
            if ((string) ($row['provider_key'] ?? '') !== 'facebook') {
                continue;
            }
            if (trim((string) ($row['encrypted_access_token'] ?? '')) === '') {
                continue;
            }
            if ((string) ($row['connection_status'] ?? '') !== 'Connected') {
                return $row;
            }
        }
        foreach ($this->brandRows($context) as $row) {
            if ((string) ($row['provider_key'] ?? '') === 'facebook' && trim((string) ($row['encrypted_access_token'] ?? '')) !== '') {
                return $row;
            }
        }
        return null;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>|null
     */
    protected function findSame(array $context, string $provider, string $external): ?array
    {
        foreach ($this->brandRows($context) as $row) {
            if ((string) ($row['provider_key'] ?? '') !== $provider) {
                continue;
            }
            if ((string) ($row['external_account_id'] ?? '') === $external || (string) ($row['external_page_id'] ?? '') === $external) {
                return $row;
            }
        }
        return null;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    protected function ownedRow(array $context, int $id): array
    {
        foreach ($this->brandRows($context) as $row) {
            if ((int) $row['id'] === $id) {
                return $row;
            }
        }
        throw new \InvalidArgumentException('That social account is not on this brand.');
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    protected function card(array $row): array
    {
        $status = $this->displayStatus($row);
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'provider' => (string) ($row['provider_key'] ?? ''),
            'status' => $status,
            'name' => (string) ($row['account_name'] ?? ''),
            'username' => (string) ($row['account_username'] ?? ''),
            'connected_at' => (string) ($row['connected_at'] ?? ''),
            'requirement' => $status === 'Connected' ? '' : (string) ($row['last_error'] ?? ''),
        );
    }

    /**
     * @param array<string,mixed> $row
     */
    protected function displayStatus(array $row): string
    {
        $status = (string) ($row['connection_status'] ?? '');
        $error = (string) ($row['last_error'] ?? '');
        if ($status !== 'Connected' && stripos($error, 'permission') !== false) {
            return 'Permission Required';
        }
        $map = array(
            'Connected' => 'Connected',
            'Not Connected' => 'Disconnected',
            'Disconnected' => 'Disconnected',
            'Connection Expired' => 'Expired',
            'Needs Attention' => 'Action Required',
            'Action Required' => 'Action Required',
            'Permission Required' => 'Permission Required',
            'Setup Pending' => 'Setup Pending',
        );
        if (isset($map[$status])) {
            return $map[$status];
        }
        return trim((string) ($row['encrypted_access_token'] ?? '')) === '' ? 'Disconnected' : 'Action Required';
    }

    /**
     * @param array<string,mixed> $row
     */
    protected function touch(array $row, string $status, string $error): void
    {
        $this->model->db()->table('crm_social_connections')->where('id', (int) $row['id'])->update(array(
            'connection_status' => $status,
            'last_error' => mb_substr($error, 0, 480),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function messageExists(string $mid): bool
    {
        if (!$this->model->tableExists('crm_communication_messages') || !$this->model->db()->fieldExists('external_message_id', 'crm_communication_messages')) {
            return false;
        }
        return (int) $this->model->db()->table('crm_communication_messages')->where('external_message_id', $mid)->countAllResults() > 0;
    }

    /**
     * @param array<string,mixed> $context
     */
    protected function assertOwner(array $context): void
    {
        $access = new SalesAccessService();
        if (!empty($context['is_admin']) || $access->can($context, 'sales.*') || $access->can($context, 'settings.manage')) {
            return;
        }
        throw new \RuntimeException('Only a brand owner or manager can change social accounts.', 403);
    }

    /**
     * @param array<string,mixed> $row
     */
    protected function brandMark(array $row): string
    {
        $factor = trim((string) ($row['factor_brand_id'] ?? ''));
        if ($factor === '' && isset($row['company_id'])) {
            $factor = $this->model->factorBrandId($row);
        }
        if ($factor !== '') {
            return 'f:' . $factor;
        }
        return 'b:' . (int) ($row['company_id'] ?? $this->model->companyId($row)) . ':' . (int) ($row['brand_id'] ?? $this->model->brandId($row));
    }

    protected function whatsappRequirement(): string
    {
        if ($this->metaAppId() === '' || $this->metaSecret() === '') {
            return 'The central Meta app id and app secret are not set.';
        }
        if (SalesInstagramConfig::usable(SalesInstagramConfig::WHATSAPP_CONFIG_ID) === '') {
            return 'Add the WhatsApp Embedded Signup configuration id from the Meta app to SalesInstagramConfig::WHATSAPP_CONFIG_ID. WhatsApp stays Setup Pending until that id exists.';
        }
        return 'WhatsApp Embedded Signup is not ready.';
    }

    protected function metaAppId(): string
    {
        $id = SalesInstagramConfig::usable(SalesInstagramConfig::META_APP_ID);
        if ($id === '') {
            $id = trim((string) getenv('META_APP_ID'));
        }
        return $id;
    }

    protected function metaSecret(): string
    {
        $secret = SalesInstagramConfig::usable(SalesInstagramConfig::META_APP_SECRET);
        if ($secret === '') {
            $secret = trim((string) getenv('META_APP_SECRET'));
        }
        return $secret;
    }

    protected function version(): string
    {
        $version = trim((string) SalesInstagramConfig::GRAPH_VERSION);
        return $version !== '' ? $version : 'v21.0';
    }

    protected function instagram(): InstagramLoginService
    {
        return new InstagramLoginService();
    }
}
