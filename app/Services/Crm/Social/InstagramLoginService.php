<?php

namespace App\Services\Crm\Social;

/**
 * Instagram API with Instagram Login.
 * OAuth uses the Instagram product App ID and App Secret.
 * Webhook HMAC uses that same Instagram product secret only.
 * META_APP_SECRET is compared by the owner diagnostic and is never accepted.
 * PHP 7.4 compatible.
 */
class InstagramLoginService
{
    /** @var \Config\Instagram */
    protected $config;

    public function __construct()
    {
        $this->config = config('Instagram');
    }

    public function isConfigured(): bool
    {
        return $this->config && $this->config->isConfigured();
    }

    public function appId(): string
    {
        return $this->config ? trim((string) $this->config->appId) : '';
    }

    public function appSecret(): string
    {
        $resolved = $this->resolveInstagramProductSecret();
        return (string) $resolved['secret'];
    }

    /**
     * Instagram Login product App Secret only.
     * The parent Meta App Secret and the webhook verify token are never used for HMAC.
     *
     * @return array{secret:string,source:string}
     */
    public function resolveInstagramProductSecret(): array
    {
        $verify = $this->config ? trim((string) $this->config->webhookVerifyToken) : '';
        $meta = $this->config ? trim((string) $this->config->metaAppSecret) : '';
        if (class_exists(\Config\SalesInstagramConfig::class)) {
            if ($verify === '') {
                $verify = \Config\SalesInstagramConfig::usable(\Config\SalesInstagramConfig::WEBHOOK_VERIFY_TOKEN);
            }
            if ($meta === '') {
                $meta = \Config\SalesInstagramConfig::usable(\Config\SalesInstagramConfig::META_APP_SECRET);
            }
        }
        $loaded = class_exists(\Config\SalesInstagramConfig::class)
            ? \Config\SalesInstagramConfig::usable(\Config\SalesInstagramConfig::APP_SECRET)
            : '';
        if ($this->usableProductSecret($loaded, $verify)) {
            return array('secret' => $loaded, 'source' => 'sales_instagram_config');
        }
        $disk = $this->appSecretFromConfigFile();
        if ($this->usableProductSecret($disk, $verify)) {
            return array('secret' => $disk, 'source' => 'sales_instagram_config_file');
        }
        $property = $this->config ? trim((string) $this->config->appSecret) : '';
        if ($this->usableProductSecret($property, $verify) && !($meta !== '' && hash_equals($meta, $property) && $loaded === '' && $disk === '')) {
            return array('secret' => $property, 'source' => 'config_property');
        }
        $this->refreshInstagramConfigCache();
        return array('secret' => '', 'source' => 'missing');
    }

    public function instagramSecretSource(): string
    {
        $resolved = $this->resolveInstagramProductSecret();
        return (string) $resolved['source'];
    }

    public function metaAppId(): string
    {
        return $this->config ? trim((string) $this->config->metaAppId) : '';
    }

    public function metaAppSecret(): string
    {
        return $this->config ? trim((string) $this->config->metaAppSecret) : '';
    }

    public function webhookVerifyToken(): string
    {
        return $this->config ? trim((string) $this->config->webhookVerifyToken) : '';
    }

    public function redirectUri(): string
    {
        $uri = $this->config ? trim((string) $this->config->redirectUri()) : '';
        return $uri !== '' ? $uri : 'http://localhost/instagram-oauth.php';
    }

    public function scopes(): string
    {
        $scopes = $this->config ? trim((string) $this->config->scopes) : '';
        return $scopes !== '' ? $scopes : 'instagram_business_basic,instagram_business_content_publish,instagram_business_manage_comments,instagram_business_manage_messages';
    }

    public function graphVersion(): string
    {
        $version = $this->config ? trim((string) $this->config->graphVersion) : '';
        return $version !== '' ? $version : 'v21.0';
    }

    public function authorizeUrl(string $redirectUri, string $state): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Instagram App ID and App Secret are not set in app/Config/SalesInstagramConfig.php.');
        }
        return 'https://www.instagram.com/oauth/authorize?'
            . http_build_query(array(
                'client_id' => $this->appId(),
                'redirect_uri' => $redirectUri,
                'response_type' => 'code',
                'scope' => $this->scopes(),
                'state' => $state,
                'force_reauth' => 'true',
            ));
    }

    public function exchangeCode(string $code, string $redirectUri): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Instagram App ID and App Secret are not set in app/Config/SalesInstagramConfig.php.');
        }
        $code = trim($code);
        if ($code === '') {
            throw new \InvalidArgumentException('Instagram did not return an authorization code.');
        }
        $short = $this->request('https://api.instagram.com/oauth/access_token', 'POST', array(
            'client_id' => $this->appId(),
            'client_secret' => $this->appSecret(),
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirectUri,
            'code' => $code,
        ), false);
        $token = $this->extractToken($short);
        if ($token === '') {
            throw new \RuntimeException((string) ($short['error'] ?? 'Instagram did not return an access token.'));
        }
        $userId = $this->extractUserId($short);
        $permissions = $this->extractPermissions($short);
        $long = $this->exchangeLongLived($token);
        if (!empty($long['access_token'])) {
            $token = (string) $long['access_token'];
            $expiresIn = (int) ($long['expires_in'] ?? 0);
        } else {
            $expiresIn = (int) ($short['body']['expires_in'] ?? 0);
        }
        if ($userId === '') {
            $me = $this->me($token);
            $userId = (string) ($me['user_id'] ?? $me['id'] ?? '');
        }
        return array(
            'access_token' => $token,
            'user_id' => $userId,
            'permissions' => $permissions,
            'expires_in' => $expiresIn > 0 ? $expiresIn : 5184000,
            'token_type' => 'ig_user',
        );
    }

    public function exchangeLongLived(string $shortToken): array
    {
        $shortToken = trim($shortToken);
        if ($shortToken === '' || $this->appSecret() === '') {
            return array();
        }
        $res = $this->request('https://graph.instagram.com/access_token?' . http_build_query(array(
            'grant_type' => 'ig_exchange_token',
            'client_secret' => $this->appSecret(),
            'access_token' => $shortToken,
        )), 'GET', null, false);
        if (empty($res['ok']) || empty($res['body']['access_token'])) {
            return array();
        }
        return array(
            'access_token' => (string) $res['body']['access_token'],
            'token_type' => (string) ($res['body']['token_type'] ?? 'bearer'),
            'expires_in' => (int) ($res['body']['expires_in'] ?? 0),
        );
    }

    public function refreshLongLived(string $longToken): array
    {
        $longToken = trim($longToken);
        if ($longToken === '') {
            return array();
        }
        $res = $this->request('https://graph.instagram.com/refresh_access_token?' . http_build_query(array(
            'grant_type' => 'ig_refresh_token',
            'access_token' => $longToken,
        )), 'GET', null, false);
        if (empty($res['ok']) || empty($res['body']['access_token'])) {
            return array();
        }
        return array(
            'access_token' => (string) $res['body']['access_token'],
            'token_type' => (string) ($res['body']['token_type'] ?? 'bearer'),
            'expires_in' => (int) ($res['body']['expires_in'] ?? 0),
        );
    }

    public function me(string $token): array
    {
        $res = $this->graphGet('me', $token, 'id,user_id,username,name,account_type');
        if (empty($res['ok'])) {
            throw new \RuntimeException((string) ($res['error'] ?? 'Instagram rejected the token.'));
        }
        $body = $this->unwrapMe($res['body']);
        $igId = $this->professionalId($body);
        if ($igId !== '') {
            $body['user_id'] = $igId;
            $body['id'] = $igId;
        }
        return $body;
    }

    public function media(string $token, string $igUserId, int $limit = 12): array
    {
        $limit = max(1, min(25, $limit));
        $profile = array();
        try {
            $profile = $this->me($token);
        } catch (\Throwable $e) {
            $profile = array();
        }
        $igUserId = $this->safeId($this->professionalId($profile) !== '' ? $this->professionalId($profile) : $igUserId);
        $fieldSets = array(
            'id,caption,media_type,media_url,permalink,thumbnail_url,timestamp,comments_count',
            'id,caption,media_type,media_url,permalink,thumbnail_url,timestamp',
            'id,caption,media_type,permalink,timestamp',
            '',
        );
        $paths = array('me/media');
        if ($igUserId !== '') {
            $paths[] = $igUserId . '/media';
        }
        $lastError = '';
        foreach ($paths as $path) {
            foreach ($fieldSets as $fields) {
                $res = $this->graphGet($path, $token, $fields, array('limit' => $limit));
                if (!empty($res['ok'])) {
                    return $this->mapMediaRows((isset($res['body']['data']) && is_array($res['body']['data'])) ? $res['body']['data'] : array());
                }
                $lastError = $this->friendlyError((string) ($res['error'] ?? 'Instagram media could not be loaded.'), 'media');
            }
        }
        throw new \RuntimeException($lastError !== '' ? $lastError : 'Instagram media could not be loaded.');
    }

    /**
     * One page of the connected account's media. The cursor is Graph's after value, never a token URL.
     *
     * @return array{items:array<int,array<string,mixed>>,after:string}
     */
    public function listMedia(string $token, string $igUserId, int $limit = 12, string $after = ''): array
    {
        $limit = max(1, min(25, $limit));
        $after = preg_match('/^[A-Za-z0-9_-]{1,250}$/', $after) ? $after : '';
        $profile = array();
        try {
            $profile = $this->me($token);
        } catch (\Throwable $e) {
            $profile = array();
        }
        $igUserId = $this->safeId($this->professionalId($profile) !== '' ? $this->professionalId($profile) : $igUserId);
        $fieldSets = array(
            'id,caption,media_type,media_url,permalink,thumbnail_url,timestamp,comments_count,like_count',
            'id,caption,media_type,media_url,permalink,thumbnail_url,timestamp,comments_count',
            'id,caption,media_type,permalink,timestamp',
        );
        $paths = array('me/media');
        if ($igUserId !== '') {
            $paths[] = $igUserId . '/media';
        }
        $extra = array('limit' => $limit);
        if ($after !== '') {
            $extra['after'] = $after;
        }
        $lastError = '';
        foreach ($paths as $path) {
            foreach ($fieldSets as $fields) {
                $res = $this->graphGet($path, $token, $fields, $extra);
                if (empty($res['ok'])) {
                    $lastError = $this->friendlyError((string) ($res['error'] ?? 'Instagram media could not be loaded.'), 'media');
                    continue;
                }
                $body = isset($res['body']) && is_array($res['body']) ? $res['body'] : array();
                $cursor = '';
                if (!empty($body['paging']['next']) && isset($body['paging']['cursors']['after'])) {
                    $candidate = (string) $body['paging']['cursors']['after'];
                    if (preg_match('/^[A-Za-z0-9_-]{1,250}$/', $candidate)) {
                        $cursor = $candidate;
                    }
                }
                return array(
                    'items' => $this->mapMediaRows(isset($body['data']) && is_array($body['data']) ? $body['data'] : array()),
                    'after' => $cursor,
                    'http_status' => (int) ($res['http_status'] ?? 200),
                );
            }
        }
        throw new \RuntimeException($lastError !== '' ? $lastError : 'Instagram media could not be loaded.');
    }

    public function comments(string $token, string $mediaId): array
    {
        $result = $this->readComments($token, $mediaId);
        return isset($result['items']) && is_array($result['items']) ? $result['items'] : array();
    }

    /**
     * Read one owned media item's comments and keep the Graph result distinct from an empty list.
     *
     * @return array<string,mixed>
     */
    public function readComments(string $token, string $mediaId): array
    {
        $mediaId = $this->safeId($mediaId);
        if ($mediaId === '') {
            return $this->commentResult('invalid_media', array(), null, 0, 0, null, null, '', 'Media id is required.', null);
        }
        $tries = array(
            array($mediaId . '/comments', 'id,text,username,timestamp,like_count,replies.limit(20){id,text,username,timestamp}', array('limit' => 50)),
            array($mediaId . '/comments', 'id,text,username,timestamp', array('limit' => 50)),
            array($mediaId . '/comments', 'id,text', array('limit' => 50)),
            array($mediaId, 'comments.limit(50){id,text,username,timestamp}', array()),
        );
        $lastFailure = null;
        $emptyStatus = 0;
        foreach ($tries as $try) {
            $res = $this->graphGet($try[0], $token, $try[1], $try[2]);
            if (empty($res['ok'])) {
                $lastFailure = $res;
                if ($this->commentFailureIsFinal($res)) {
                    break;
                }
                continue;
            }
            $rows = $this->collectCommentRows($token, $res);
            $items = $this->flattenComments($rows);
            if ($items) {
                $items = $this->withCommentReplies($token, $items);
                $count = $this->mediaCommentCount($token, $mediaId);
                if ($count === null || $count < count($items)) {
                    $count = count($items);
                }
                return $this->commentResult(
                    'loaded',
                    $items,
                    $count,
                    count($items),
                    (int) ($res['http_status'] ?? 200),
                    null,
                    null,
                    '',
                    '',
                    true
                );
            }
            $emptyStatus = (int) ($res['http_status'] ?? 200);
        }
        $count = $this->mediaCommentCount($token, $mediaId);
        if ($emptyStatus > 0) {
            if ($count !== null && $count > 0) {
                return $this->commentResult(
                    'comments_withheld',
                    array(),
                    $count,
                    0,
                    $emptyStatus,
                    null,
                    null,
                    '',
                    'Instagram reports ' . $count . ' comment' . ($count === 1 ? '' : 's') . ' on this post and returned 0 comment objects (HTTP ' . $emptyStatus . ').',
                    true
                );
            }
            return $this->commentResult('empty', array(), $count === null ? 0 : $count, 0, $emptyStatus, null, null, '', '', true);
        }
        return $this->commentFailureResult($lastFailure, $count);
    }

    public function tokenPermissions(string $token): array
    {
        $scopes = array();
        $appId = $this->appId();
        $secret = $this->appSecret();
        if ($appId !== '' && $secret !== '') {
            $hosts = array('https://graph.instagram.com/debug_token', 'https://graph.facebook.com/debug_token');
            foreach ($hosts as $host) {
                $res = $this->request($host . '?' . http_build_query(array(
                    'input_token' => $token,
                    'access_token' => $appId . '|' . $secret,
                )), 'GET', null, false);
                if (empty($res['ok'])) {
                    continue;
                }
                $data = isset($res['body']['data']) && is_array($res['body']['data']) ? $res['body']['data'] : $res['body'];
                $raw = $data['scopes'] ?? ($data['granular_scopes'] ?? array());
                foreach ((array) $raw as $scope) {
                    if (is_array($scope)) {
                        $scope = (string) ($scope['scope'] ?? ($scope['permission'] ?? ''));
                    }
                    $scope = trim((string) $scope);
                    if ($scope !== '') {
                        $scopes[] = $scope;
                    }
                }
                if ($scopes) {
                    break;
                }
            }
        }
        if (!$scopes) {
            $res = $this->graphGet('me/permissions', $token);
            if (!empty($res['ok']) && isset($res['body']['data']) && is_array($res['body']['data'])) {
                foreach ($res['body']['data'] as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $status = strtolower((string) ($row['status'] ?? 'granted'));
                    $perm = trim((string) ($row['permission'] ?? ''));
                    if ($perm !== '' && $status !== 'declined') {
                        $scopes[] = $perm;
                    }
                }
            }
        }
        $scopes = array_values(array_unique($scopes));
        return $scopes;
    }

    public function canReadComments(array $scopes): bool
    {
        foreach ($scopes as $scope) {
            if (stripos((string) $scope, 'manage_comments') !== false) {
                return true;
            }
        }
        return false;
    }

    public function canReadMessages(array $scopes): bool
    {
        foreach ($scopes as $scope) {
            if (stripos((string) $scope, 'manage_messages') !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Instagram Login account subscription. App-dashboard fields do not subscribe the professional account.
     *
     * @return array{ok:bool,fields:array<int,string>,error:string}
     */
    public function webhookSubscription(string $token, string $igUserId): array
    {
        $igUserId = $this->safeId($igUserId);
        $path = $igUserId !== '' ? ($igUserId . '/subscribed_apps') : 'me/subscribed_apps';
        $res = $this->graphGet($path, $token);
        if (empty($res['ok'])) {
            return array('ok' => false, 'fields' => array(), 'error' => (string) ($res['error'] ?? 'Instagram subscription could not be read.'));
        }
        return array('ok' => true, 'fields' => $this->subscribedFields($res['body']), 'error' => '');
    }

    /**
     * @return array{ok:bool,fields:array<int,string>,error:string}
     */
    public function subscribeWebhooks(string $token, string $igUserId): array
    {
        $igUserId = $this->safeId($igUserId);
        if ($igUserId === '' || trim($token) === '') {
            return array('ok' => false, 'fields' => array(), 'error' => 'Instagram account id is required to subscribe webhooks.');
        }
        $res = $this->graphPost($igUserId . '/subscribed_apps', $token, array(
            'subscribed_fields' => 'messages,comments',
        ));
        if (empty($res['ok'])) {
            return array('ok' => false, 'fields' => array(), 'error' => (string) ($res['error'] ?? 'Instagram did not subscribe this account.'));
        }
        $check = $this->webhookSubscription($token, $igUserId);
        return array(
            'ok' => !empty($check['ok']),
            'fields' => $check['fields'],
            'error' => (string) ($check['error'] ?? ''),
        );
    }

    /**
     * Count only. Message text is not returned.
     */
    public function conversationCount(string $token): int
    {
        $res = $this->graphGet('me/conversations', $token, '', array('platform' => 'instagram', 'limit' => 5));
        if (empty($res['ok']) || !isset($res['body']['data']) || !is_array($res['body']['data'])) {
            return -1;
        }
        return count($res['body']['data']);
    }

    /**
     * @param mixed $body
     * @return array<int,string>
     */
    protected function subscribedFields($body): array
    {
        $fields = array();
        $rows = array();
        if (is_array($body) && isset($body['data']) && is_array($body['data'])) {
            $rows = $body['data'];
        }
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $listed = $row['subscribed_fields'] ?? array();
            if (is_string($listed)) {
                $listed = explode(',', $listed);
            }
            foreach ((array) $listed as $field) {
                $field = strtolower(trim((string) $field));
                if ($field !== '' && !in_array($field, $fields, true)) {
                    $fields[] = $field;
                }
            }
        }
        return $fields;
    }

    protected function withCommentReplies(string $token, array $items): array
    {
        $have = array();
        foreach ($items as $row) {
            $have[(string) ($row['id'] ?? '')] = true;
        }
        foreach ($items as $row) {
            $id = $this->safeId($row['id'] ?? '');
            if ($id === '' || !empty($row['parent_id'])) {
                continue;
            }
            $after = '';
            $pages = 0;
            do {
                $extra = $after !== '' ? array('after' => $after) : array();
                $res = $this->graphGet($id . '/replies', $token, 'id,text,username,timestamp', $extra);
                $after = '';
                $pages++;
                if (empty($res['ok']) || empty($res['body']['data']) || !is_array($res['body']['data'])) {
                    break;
                }
                if (!empty($res['body']['paging']['cursors']['after'])) {
                    $after = (string) $res['body']['paging']['cursors']['after'];
                }
                foreach ($this->mapCommentRows($res['body']['data']) as $reply) {
                    if (!empty($have[$reply['id']])) {
                        continue;
                    }
                    $reply['parent_id'] = $id;
                    $items[] = $reply;
                    $have[$reply['id']] = true;
                }
            } while ($after !== '' && $pages < 3);
        }
        return $items;
    }

    public function replyComment(string $token, string $commentId, string $message): array
    {
        $commentId = $this->safeId($commentId);
        $message = trim($message);
        if ($commentId === '' || $message === '') {
            throw new \InvalidArgumentException('Comment id and reply text are required.');
        }
        $res = $this->graphPost($commentId . '/replies', $token, array('message' => $message));
        if (empty($res['ok']) || empty($res['body']['id'])) {
            throw new \RuntimeException((string) ($res['error'] ?? 'Instagram did not accept the reply.'));
        }
        return array('id' => (string) $res['body']['id']);
    }

    public function hideComment(string $token, string $commentId, bool $hide = true): array
    {
        $commentId = $this->safeId($commentId);
        if ($commentId === '') {
            throw new \InvalidArgumentException('Comment id is required.');
        }
        $res = $this->graphPost($commentId, $token, array('hide' => $hide ? 'true' : 'false'));
        if (empty($res['ok'])) {
            throw new \RuntimeException((string) ($res['error'] ?? 'Instagram did not update the comment.'));
        }
        return array('ok' => true);
    }

    public function sendMessage(string $token, string $igUserId, string $recipientId, string $text): array
    {
        $igUserId = $this->safeId($igUserId);
        $recipientId = $this->safeId($recipientId);
        $text = trim($text);
        if ($igUserId === '' || $recipientId === '' || $text === '') {
            throw new \InvalidArgumentException('Recipient and message text are required.');
        }
        $payload = json_encode(array(
            'recipient' => array('id' => $recipientId),
            'message' => array('text' => $text),
        ));
        $res = $this->request($this->graphUrl($igUserId . '/messages') . '?access_token=' . rawurlencode($token), 'POST', $payload, true);
        if (empty($res['ok'])) {
            throw new \RuntimeException((string) ($res['error'] ?? 'Instagram did not send the message.'));
        }
        return array(
            'id' => (string) ($res['body']['id'] ?? ($res['body']['message_id'] ?? '')),
        );
    }

    /**
     * One private reply to a comment. Instagram allows this only inside its messaging window.
     *
     * @return array{ok:bool,id:string,error:string}
     */
    public function privateReplyToComment(string $token, string $igUserId, string $commentId, string $text): array
    {
        $igUserId = $this->safeId($igUserId);
        $commentId = $this->safeId($commentId);
        $text = trim($text);
        if ($igUserId === '' || $commentId === '' || $text === '') {
            return array('ok' => false, 'id' => '', 'error' => 'Comment and reply text are required.');
        }
        $payload = json_encode(array(
            'recipient' => array('comment_id' => $commentId),
            'message' => array('text' => $text),
        ));
        $res = $this->request($this->graphUrl($igUserId . '/messages') . '?access_token=' . rawurlencode($token), 'POST', $payload, true);
        if (empty($res['ok'])) {
            return array('ok' => false, 'id' => '', 'error' => (string) ($res['error'] ?? 'Instagram did not accept the private reply.'));
        }
        return array(
            'ok' => true,
            'id' => (string) ($res['body']['id'] ?? ($res['body']['message_id'] ?? '')),
            'error' => '',
        );
    }

    /**
     * Instagram-scoped user profile. The scoped id is not a public account id.
     *
     * @return array{ok:bool,http_status:int,error_code:int|null,username:string,name:string,profile_pic:string}
     */
    public function messagingProfile(string $token, string $igsid): array
    {
        $empty = array(
            'ok' => false,
            'http_status' => 0,
            'error_code' => null,
            'username' => '',
            'name' => '',
            'profile_pic' => '',
        );
        $igsid = $this->safeId($igsid);
        $token = trim($token);
        if ($igsid === '' || $token === '') {
            return $empty;
        }
        $res = $this->graphGet($igsid, $token, 'name,username,profile_pic', array(), 8);
        $body = isset($res['body']) && is_array($res['body']) ? $res['body'] : array();
        $username = trim((string) ($body['username'] ?? ''));
        $name = trim((string) ($body['name'] ?? ''));
        $pic = trim((string) ($body['profile_pic'] ?? ''));
        if ($username !== '' && preg_match('/^\d+$/', $username)) {
            $username = '';
        }
        if ($name !== '' && preg_match('/^\d+$/', $name)) {
            $name = '';
        }
        if (stripos($pic, 'https://') !== 0 || strlen($pic) > 500) {
            $pic = '';
        }
        return array(
            'ok' => !empty($res['ok']) && ($username !== '' || $name !== '' || $pic !== ''),
            'http_status' => (int) ($res['http_status'] ?? 0),
            'error_code' => isset($res['error_code']) ? $res['error_code'] : null,
            'username' => $username,
            'name' => $name,
            'profile_pic' => $pic,
        );
    }

    /**
     * Optional conversation history. An empty or failed response is not treated as success.
     *
     * @return array<string,mixed>
     */
    public function recentDirectMessages(string $token, string $igUserId, string $customerId): array
    {
        $out = array(
            'ok' => false,
            'http_status' => 0,
            'error_code' => null,
            'username' => '',
            'name' => '',
            'items' => array(),
        );
        $igUserId = $this->safeId($igUserId);
        $customerId = $this->safeId($customerId);
        $token = trim($token);
        if ($igUserId === '' || $customerId === '' || $token === '') {
            return $out;
        }
        $res = $this->graphGet(
            $igUserId . '/conversations',
            $token,
            'participants,messages.limit(15){id,message,from,created_time}',
            array('platform' => 'instagram'),
            8
        );
        $out['http_status'] = (int) ($res['http_status'] ?? 0);
        $out['error_code'] = isset($res['error_code']) ? $res['error_code'] : null;
        $out['ok'] = !empty($res['ok']);
        if (empty($res['ok'])) {
            return $out;
        }
        $conversations = isset($res['body']['data']) && is_array($res['body']['data']) ? $res['body']['data'] : array();
        foreach ($conversations as $conversation) {
            if (!is_array($conversation)) {
                continue;
            }
            $participants = isset($conversation['participants']['data']) && is_array($conversation['participants']['data'])
                ? $conversation['participants']['data'] : array();
            $matched = false;
            foreach ($participants as $person) {
                if (!is_array($person) || (string) ($person['id'] ?? '') !== $customerId) {
                    continue;
                }
                $matched = true;
                $username = trim((string) ($person['username'] ?? ''));
                $name = trim((string) ($person['name'] ?? ''));
                $out['username'] = ($username !== '' && !preg_match('/^\d+$/', $username)) ? $username : '';
                $out['name'] = ($name !== '' && !preg_match('/^\d+$/', $name)) ? $name : '';
            }
            if (!$matched) {
                continue;
            }
            $messages = isset($conversation['messages']['data']) && is_array($conversation['messages']['data'])
                ? $conversation['messages']['data'] : array();
            foreach ($messages as $message) {
                if (!is_array($message)) {
                    continue;
                }
                $text = trim((string) ($message['message'] ?? ''));
                $mid = trim((string) ($message['id'] ?? ''));
                $fromId = isset($message['from']['id']) ? trim((string) $message['from']['id']) : '';
                if ($text === '' || $mid === '' || $fromId === '') {
                    continue;
                }
                $out['items'][] = array(
                    'id' => $mid,
                    'text' => $text,
                    'from_id' => $fromId,
                    'created_time' => trim((string) ($message['created_time'] ?? '')),
                );
            }
            break;
        }
        return $out;
    }

    public function publishImage(string $token, string $igUserId, string $imageUrl, string $caption): array
    {
        $igUserId = $this->safeId($igUserId);
        $imageUrl = trim($imageUrl);
        if ($igUserId === '') {
            throw new \RuntimeException('Instagram user id is missing.');
        }
        if ($imageUrl === '' || stripos($imageUrl, 'https://') !== 0) {
            return array(
                'ok' => false,
                'error' => 'Instagram publishing needs a public HTTPS image URL. Nothing was marked published.',
            );
        }
        $fields = array(
            'image_url' => $imageUrl,
            'caption' => $caption,
        );
        if ($this->looksLikeVideo($imageUrl)) {
            $fields = array(
                'video_url' => $imageUrl,
                'media_type' => 'REELS',
                'caption' => $caption,
            );
        }
        $container = $this->graphPost($igUserId . '/media', $token, $fields);
        if (empty($container['ok']) || empty($container['body']['id'])) {
            return array(
                'ok' => false,
                'error' => (string) ($container['error'] ?? 'Instagram did not create a media container.'),
            );
        }
        $creationId = (string) $container['body']['id'];
        $status = $this->waitForContainer($token, $creationId);
        if ($status !== 'FINISHED' && $status !== 'PUBLISHED') {
            return array(
                'ok' => false,
                'error' => 'Instagram media container status is ' . ($status !== '' ? $status : 'unknown') . '. Nothing was marked published.',
            );
        }
        $published = $this->graphPost($igUserId . '/media_publish', $token, array('creation_id' => $creationId));
        if (empty($published['ok']) || empty($published['body']['id'])) {
            return array(
                'ok' => false,
                'error' => (string) ($published['error'] ?? 'Instagram did not confirm publication.'),
            );
        }
        $mediaId = (string) $published['body']['id'];
        $permalink = '';
        $info = $this->graphGet($mediaId, $token, 'id,permalink');
        if (!empty($info['ok'])) {
            $permalink = trim((string) ($info['body']['permalink'] ?? ''));
        }
        return array(
            'ok' => true,
            'id' => $mediaId,
            'permalink' => $permalink,
            'creation_id' => $creationId,
        );
    }

    /**
     * Instagram Login webhooks are signed with the Instagram product App Secret.
     * The raw body is hashed as received. It is not JSON-decoded or re-encoded.
     * The main Meta app secret is not accepted here.
     */
    public function signatureValid(string $raw, string $header): bool
    {
        return $this->secretMatches($raw, $header, $this->appSecret());
    }

    /**
     * Owner diagnostic only. Booleans and the raw length. No signature, hash, or secret.
     *
     * @return array{instagram_secret_matches:bool,meta_secret_matches:bool,raw_body_length:int,signature_format_valid:bool}
     */
    public function signatureProbe(string $raw, string $header): array
    {
        $format = $this->presentedSignature($header) !== '';
        $resolved = $this->resolveInstagramProductSecret();
        return array(
            'instagram_secret_matches' => $format && $this->secretMatches($raw, $header, (string) $resolved['secret']),
            'meta_secret_matches' => $format && $this->secretMatches($raw, $header, $this->metaAppSecret()),
            'instagram_secret_configured' => (string) $resolved['secret'] !== '',
            'instagram_secret_source' => (string) $resolved['source'],
            'raw_body_length' => strlen($raw),
            'signature_format_valid' => $format,
        );
    }

    /**
     * A product secret is usable when it is present and is not the verify token.
     */
    protected function usableProductSecret($secret, $verifyToken): bool
    {
        $secret = trim((string) $secret);
        if ($secret === '' || preg_match('/^PASTE_.+_HERE$/', $secret)) {
            return false;
        }
        $verifyToken = trim((string) $verifyToken);
        if ($verifyToken !== '' && hash_equals($verifyToken, $secret)) {
            return false;
        }
        return true;
    }

    /**
     * Read APP_SECRET from the config file on disk.
     * OPcache can keep an older empty constant after the file is updated.
     */
    protected function appSecretFromConfigFile(): string
    {
        $path = APPPATH . 'Config/SalesInstagramConfig.php';
        if (!is_file($path) || !is_readable($path)) {
            return '';
        }
        $code = file_get_contents($path);
        if (!is_string($code) || $code === '') {
            return '';
        }
        if (!preg_match('/const\s+APP_SECRET\s*=\s*([\'"])(.*?)\\1\s*;/', $code, $match)) {
            return '';
        }
        $value = (string) $match[2];
        if (class_exists(\Config\SalesInstagramConfig::class)) {
            return \Config\SalesInstagramConfig::usable($value);
        }
        $value = trim($value);
        if ($value === '' || preg_match('/^PASTE_.+_HERE$/', $value)) {
            return '';
        }
        return $value;
    }

    protected function refreshInstagramConfigCache(): void
    {
        if (!function_exists('opcache_invalidate')) {
            return;
        }
        foreach (array('Config/SalesInstagramConfig.php', 'Config/Instagram.php') as $relative) {
            $path = APPPATH . $relative;
            if (is_file($path)) {
                @opcache_invalidate($path, true);
            }
        }
    }

    protected function secretMatches(string $raw, string $header, string $secret): bool
    {
        $presented = $this->presentedSignature($header);
        if ($presented === '' || $secret === '') {
            return false;
        }
        $expected = 'sha256=' . hash_hmac('sha256', $raw, $secret);
        return hash_equals($expected, $presented);
    }

    /**
     * sha256= plus 64 hex characters. Hex case is normalized before hash_equals().
     */
    protected function presentedSignature(string $header): string
    {
        $header = trim($header);
        if (stripos($header, 'sha256=') !== 0) {
            return '';
        }
        $hex = strtolower(trim(substr($header, 7)));
        if (!preg_match('/^[a-f0-9]{64}$/', $hex)) {
            return '';
        }
        return 'sha256=' . $hex;
    }

    public function publicProfile(array $me): array
    {
        $id = $this->professionalId($me);
        return array(
            'id' => $id,
            'username' => (string) ($me['username'] ?? ''),
            'name' => (string) ($me['name'] ?? ''),
            'account_type' => (string) ($me['account_type'] ?? ''),
            'followers_count' => (int) ($me['followers_count'] ?? 0),
            'media_count' => (int) ($me['media_count'] ?? 0),
        );
    }

    protected function waitForContainer(string $token, string $creationId): string
    {
        $status = '';
        for ($i = 0; $i < 12; $i++) {
            $res = $this->graphGet($creationId, $token, 'status_code');
            $status = strtoupper((string) ($res['body']['status_code'] ?? ''));
            if ($status === 'FINISHED' || $status === 'PUBLISHED' || $status === 'ERROR' || $status === 'EXPIRED') {
                return $status;
            }
            usleep(1000000);
        }
        return $status;
    }

    protected function graphGet(string $path, string $token, string $fields = '', array $extra = array(), int $timeout = 20): array
    {
        $query = array('access_token' => $token);
        if ($fields !== '') {
            $query['fields'] = $fields;
        }
        foreach ($extra as $key => $value) {
            $query[$key] = $value;
        }
        return $this->request($this->graphUrl($path) . '?' . http_build_query($query), 'GET', null, false, $timeout);
    }

    protected function graphPost(string $path, string $token, array $fields): array
    {
        $fields['access_token'] = $token;
        return $this->request($this->graphUrl($path), 'POST', $fields, false);
    }

    protected function graphUrl(string $path): string
    {
        $path = ltrim($path, '/');
        return 'https://graph.instagram.com/' . $this->graphVersion() . '/' . $path;
    }

    protected function request(string $url, string $method, $body, bool $asJson, int $timeout = 20): array
    {
        $headers = $asJson
            ? "Content-Type: application/json\r\nAccept: application/json\r\n"
            : "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n";
        $payload = '';
        if ($body !== null) {
            if ($asJson) {
                $payload = is_string($body) ? $body : json_encode($body);
            } else {
                $payload = is_array($body) ? http_build_query($body) : (string) $body;
            }
        }
        $http_response_header = array();
        $ctx = stream_context_create(array(
            'http' => array(
                'method' => strtoupper($method),
                'header' => $headers,
                'content' => $payload,
                'timeout' => $timeout > 0 ? $timeout : 20,
                'ignore_errors' => true,
            ),
        ));
        $raw = @file_get_contents($url, false, $ctx);
        $status = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $match)) {
            $status = (int) $match[1];
        }
        $json = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($json)) {
            return $this->graphResult(false, $status, 'Instagram did not return a readable response.', array(), array('parse' => true));
        }
        if (!empty($json['error'])) {
            $error = is_array($json['error']) ? $json['error'] : array('message' => (string) $json['error']);
            $message = (string) ($error['message'] ?? 'Instagram error');
            return $this->graphResult(false, $status, $this->redact($message), array(), $error);
        }
        if (isset($json['data'][0]) && is_array($json['data'][0]) && isset($json['data'][0]['access_token'])) {
            $json = array_merge($json, $json['data'][0]);
        }
        return $this->graphResult(true, $status, '', $json, array());
    }

    /**
     * @param array<string,mixed> $body
     * @param array<string,mixed> $graphError
     * @return array<string,mixed>
     */
    protected function graphResult(bool $ok, int $status, string $error, array $body, array $graphError): array
    {
        return array(
            'ok' => $ok,
            'error' => $error,
            'body' => $body,
            'http_status' => $status,
            'error_code' => isset($graphError['code']) ? (int) $graphError['code'] : null,
            'error_subcode' => isset($graphError['error_subcode']) ? (int) $graphError['error_subcode'] : null,
            'fbtrace_id' => isset($graphError['fbtrace_id']) ? (string) $graphError['fbtrace_id'] : '',
            'parse_error' => !empty($graphError['parse']),
        );
    }

    /**
     * @param array<string,mixed> $res
     * @return array<int,array<string,mixed>>
     */
    protected function collectCommentRows(string $token, array $res): array
    {
        $rows = $this->commentRowsFromBody(isset($res['body']) && is_array($res['body']) ? $res['body'] : array());
        $next = isset($res['body']['paging']['next']) ? (string) $res['body']['paging']['next'] : '';
        $pages = 0;
        while ($next !== '' && $pages < 2 && strpos($next, 'https://graph.instagram.com/') === 0) {
            $page = $this->request($next, 'GET', null, false);
            if (empty($page['ok'])) {
                break;
            }
            $more = $this->commentRowsFromBody(isset($page['body']) && is_array($page['body']) ? $page['body'] : array());
            foreach ($more as $row) {
                $rows[] = $row;
            }
            $next = isset($page['body']['paging']['next']) ? (string) $page['body']['paging']['next'] : '';
            $pages++;
        }
        return $rows;
    }

    /**
     * @param array<string,mixed> $body
     * @return array<int,array<string,mixed>>
     */
    protected function commentRowsFromBody(array $body): array
    {
        if (isset($body['data']) && is_array($body['data'])) {
            return $body['data'];
        }
        if (isset($body['comments']['data']) && is_array($body['comments']['data'])) {
            return $body['comments']['data'];
        }
        return array();
    }

    protected function mediaCommentCount(string $token, string $mediaId): ?int
    {
        $res = $this->graphGet($mediaId, $token, 'comments_count');
        if (empty($res['ok']) || !isset($res['body']['comments_count'])) {
            return null;
        }
        return (int) $res['body']['comments_count'];
    }

    /**
     * @param array<string,mixed>|null $res
     */
    protected function commentFailureIsFinal(?array $res): bool
    {
        if (!$res) {
            return false;
        }
        $code = (int) ($res['error_code'] ?? 0);
        $message = (string) ($res['error'] ?? '');
        if (!empty($res['parse_error'])) {
            return true;
        }
        if ($code === 10 || $code === 190 || $code === 200 || $this->isAccessBlocked($message)) {
            return true;
        }
        return $code === 100 && $this->isInvalidMedia($message);
    }

    protected function isInvalidMedia(string $message): bool
    {
        $message = strtolower($message);
        return strpos($message, 'does not exist') !== false
            || strpos($message, 'unsupported get request') !== false
            || strpos($message, 'invalid media') !== false;
    }

    /**
     * @param array<string,mixed>|null $res
     * @return array<string,mixed>
     */
    protected function commentFailureResult(?array $res, ?int $count): array
    {
        $res = $res ?: array();
        $code = isset($res['error_code']) ? $res['error_code'] : null;
        $message = (string) ($res['error'] ?? 'Instagram did not return comments.');
        $outcome = 'provider_error';
        $canRead = null;
        if (!empty($res['parse_error'])) {
            $outcome = 'parse_error';
        } elseif ((int) $code === 190 || stripos($message, 'expired') !== false) {
            $outcome = 'expired_token';
        } elseif ((int) $code === 100 && $this->isInvalidMedia($message)) {
            $outcome = 'invalid_media';
        } elseif ((int) $code === 10 || (int) $code === 200 || $this->isAccessBlocked($message)) {
            $outcome = 'permission_denied';
            $canRead = false;
        }
        $detail = $message;
        $status = (int) ($res['http_status'] ?? 0);
        if ($status > 0) {
            $detail .= ' (HTTP ' . $status;
            if ($code !== null && $code !== '') {
                $detail .= ', code ' . $code;
            }
            if (!empty($res['error_subcode'])) {
                $detail .= ', subcode ' . $res['error_subcode'];
            }
            $detail .= ')';
        }
        return $this->commentResult(
            $outcome,
            array(),
            $count,
            0,
            $status,
            $code !== null && $code !== '' ? (int) $code : null,
            isset($res['error_subcode']) ? (int) $res['error_subcode'] : null,
            (string) ($res['fbtrace_id'] ?? ''),
            $detail,
            $canRead
        );
    }

    /**
     * @param array<int,array<string,mixed>> $items
     * @return array<string,mixed>
     */
    protected function commentResult(string $outcome, array $items, ?int $count, int $returned, int $status, ?int $code, ?int $subcode, string $trace, string $error, ?bool $canRead): array
    {
        return array(
            'outcome' => $outcome,
            'items' => $items,
            'comments_count' => $count,
            'returned_count' => $returned,
            'http_status' => $status,
            'error_code' => $code,
            'error_subcode' => $subcode,
            'fbtrace_id' => $trace,
            'error' => $error,
            'can_read_comments' => $canRead,
        );
    }

    protected function extractToken(array $res): string
    {
        $body = isset($res['body']) && is_array($res['body']) ? $res['body'] : array();
        if (!empty($body['access_token'])) {
            return (string) $body['access_token'];
        }
        if (!empty($body['data'][0]['access_token'])) {
            return (string) $body['data'][0]['access_token'];
        }
        return '';
    }

    protected function extractUserId(array $res): string
    {
        $body = isset($res['body']) && is_array($res['body']) ? $this->unwrapMe($res['body']) : array();
        return $this->professionalId($body);
    }

    protected function unwrapMe(array $body): array
    {
        if (isset($body['data'][0]) && is_array($body['data'][0]) && !isset($body['data'][0]['access_token'])) {
            $row = $body['data'][0];
            if (isset($row['user_id']) || isset($row['username']) || isset($row['id'])) {
                $body = array_merge($body, $row);
            }
        }
        return $body;
    }

    protected function professionalId(array $me): string
    {
        $id = $this->safeId($me['user_id'] ?? '');
        if ($id !== '') {
            return $id;
        }
        return $this->safeId($me['id'] ?? '');
    }

    protected function flattenComments(array $rows): array
    {
        $items = array();
        foreach ($this->mapCommentRows($rows) as $row) {
            $items[] = $row;
        }
        foreach ($rows as $row) {
            if (!is_array($row) || empty($row['replies']['data']) || !is_array($row['replies']['data'])) {
                continue;
            }
            $parentId = (string) ($row['id'] ?? '');
            foreach ($this->mapCommentRows($row['replies']['data']) as $reply) {
                $reply['parent_id'] = $parentId;
                $items[] = $reply;
            }
        }
        return $items;
    }

    protected function mapCommentRows(array $rows): array
    {
        $items = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = (string) ($row['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $from = isset($row['from']) && is_array($row['from']) ? $row['from'] : array();
            $user = isset($row['user']) && is_array($row['user']) ? $row['user'] : array();
            $items[] = array(
                'id' => $id,
                'text' => (string) ($row['text'] ?? ''),
                'username' => (string) ($row['username'] ?? ($user['username'] ?? ($from['username'] ?? ''))),
                'from_id' => (string) ($user['id'] ?? ($from['id'] ?? ($row['from']['id'] ?? ''))),
                'timestamp' => (string) ($row['timestamp'] ?? ''),
                'like_count' => (int) ($row['like_count'] ?? 0),
            );
        }
        return $items;
    }

    protected function mapMediaRows(array $rows): array
    {
        $items = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = (string) ($row['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $commentRows = array();
            if (isset($row['comments']['data']) && is_array($row['comments']['data'])) {
                $commentRows = $row['comments']['data'];
            }
            $items[] = array(
                'id' => $id,
                'caption' => (string) ($row['caption'] ?? ''),
                'media_type' => (string) ($row['media_type'] ?? ''),
                'media_url' => (string) ($row['media_url'] ?? ''),
                'permalink' => (string) ($row['permalink'] ?? ''),
                'thumbnail_url' => (string) ($row['thumbnail_url'] ?? ''),
                'timestamp' => (string) ($row['timestamp'] ?? ''),
                'username' => (string) ($row['username'] ?? ''),
                'comments_count' => array_key_exists('comments_count', $row) ? (int) $row['comments_count'] : (count($commentRows) ? count($commentRows) : null),
                'like_count' => array_key_exists('like_count', $row) ? (int) $row['like_count'] : null,
                'comments' => $this->flattenComments($commentRows),
            );
        }
        return $items;
    }

    protected function extractPermissions(array $res): string
    {
        $body = isset($res['body']) && is_array($res['body']) ? $res['body'] : array();
        $raw = $body['permissions'] ?? ($body['data'][0]['permissions'] ?? '');
        if (is_array($raw)) {
            return implode(',', $raw);
        }
        return trim((string) $raw);
    }

    protected function looksLikeVideo(string $url): bool
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        return (bool) preg_match('/\.(mp4|mov|m4v)(\?|$)/', $path);
    }

    protected function safeId($value): string
    {
        $value = trim((string) $value);
        if ($value === '' || !preg_match('/^[0-9]{1,64}$/', $value)) {
            return '';
        }
        return $value;
    }

    protected function isAccessBlocked(string $message): bool
    {
        return stripos($message, 'access blocked') !== false
            || stripos($message, 'does not have permission') !== false
            || stripos($message, '(#10)') !== false
            || stripos($message, '(#200)') !== false;
    }

    protected function friendlyError(string $message, string $kind = 'media'): string
    {
        $message = $this->redact($message);
        if ($this->isAccessBlocked($message)) {
            if ($kind === 'comments') {
                return 'Instagram is not allowing comments on this token. Open Advanced Setup and paste a new token that includes instagram_business_manage_comments.';
            }
            return 'Instagram temporarily blocked this app after a comments request. Click Test, wait a minute, then Load recent media again. If it still fails, paste a new token in Advanced Setup.';
        }
        return $message;
    }

    protected function redact(string $message): string
    {
        $message = preg_replace('/access_token=[^&\s]+/i', 'access_token=redacted', $message);
        $message = preg_replace('/client_secret=[^&\s]+/i', 'client_secret=redacted', $message);
        return mb_substr((string) $message, 0, 480);
    }
}
