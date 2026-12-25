<?php

namespace App\Services\Crm\Social;

use App\Models\Sales\SalesBaseModel;

/**
 * Private Instagram diagnostic trail for an authorized brand owner.
 * Stores stage metadata only. No message bodies, webhook payloads, tokens, or secrets.
 * PHP 7.4 compatible. No database migration.
 */
class InstagramDiagnostics
{
    const RETENTION_SECONDS = 172800;
    const MAX_EVENTS = 180;
    const HEALTH_TTL = 60;
    const RATE_LIMIT = 40;

    /** @var string */
    protected static $current = '';
    /** @var array<string,float> */
    protected static $started = array();
    /** @var array<string,string> */
    protected static $brands = array();

    public static function enabled()
    {
        return \Config\SalesInstagramConfig::DIAGNOSTICS_ENABLED === true;
    }

    public function open($source)
    {
        unset($source);
        if (!self::enabled()) {
            self::$current = '';
            return '';
        }
        try {
            self::$current = bin2hex(random_bytes(8));
        } catch (\Throwable $e) {
            self::$current = substr(hash('sha256', uniqid('', true)), 0, 16);
        }
        self::$started[self::$current] = microtime(true);
        return self::$current;
    }

    public static function current()
    {
        return self::$current;
    }

    public static function bindBrand($correlationId, $factorBrandId)
    {
        $factorBrandId = strtoupper(trim((string) $factorBrandId));
        if ($correlationId === '' || !preg_match('/^BR[A-Z0-9]{6,}$/', $factorBrandId)) {
            return;
        }
        self::$brands[$correlationId] = $factorBrandId;
    }

    public static function write($correlationId, $stage, $status, array $meta = array())
    {
        try {
            if (!self::enabled()) {
                return;
            }
            $stage = strtoupper(trim((string) $stage));
            $status = strtoupper(trim((string) $status));
            if (!self::allowedStage($stage) || !self::allowedStatus($status)) {
                return;
            }
            $correlationId = trim((string) $correlationId);
            if ($correlationId === '') {
                $correlationId = self::$current;
            }
            if ($correlationId === '' || !preg_match('/^[a-f0-9]{8,32}$/', $correlationId)) {
                return;
            }
            $started = isset(self::$started[$correlationId]) ? self::$started[$correlationId] : microtime(true);
            $event = array(
                'at' => date('c'),
                'correlation_id' => $correlationId,
                'stage' => $stage,
                'status' => $status,
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            );
            $brand = '';
            if (isset($meta['factor_brand_id'])) {
                $brand = strtoupper(trim((string) $meta['factor_brand_id']));
            } elseif (isset(self::$brands[$correlationId])) {
                $brand = self::$brands[$correlationId];
            }
            if (preg_match('/^BR[A-Z0-9]{6,}$/', $brand)) {
                $event['factor_brand_id'] = $brand;
            }
            foreach (array('reason', 'http_method', 'sender_last4', 'account_last4', 'event_suffix', 'instagram_secret_source', 'direction', 'attachment_type', 'dedup', 'username_result', 'message_id_suffix') as $key) {
                if (!isset($meta[$key])) {
                    continue;
                }
                $value = self::scrub($meta[$key]);
                if ($value !== '') {
                    $event[$key] = $value;
                }
            }
            foreach (array(
                'signature_header_present',
                'instagram_secret_matches',
                'meta_secret_matches',
                'instagram_secret_configured',
                'signature_format_valid',
                'is_echo',
                'sender_is_business',
                'has_text',
                'sender_present',
                'message_id_present',
                'username_attempted',
            ) as $key) {
                if (isset($meta[$key])) {
                    $event[$key] = !empty($meta[$key]);
                }
            }
            foreach (array(
                'body_bytes',
                'raw_body_length',
                'entry_count',
                'message_count',
                'comment_count',
                'conversation_id',
                'http_status',
                'text_length',
                'stored_message_id',
                'graph_error_code',
            ) as $key) {
                if (isset($meta[$key])) {
                    $event[$key] = (int) $meta[$key];
                }
            }
            self::append($event);
        } catch (\Throwable $e) {
        }
    }

    public static function last4($value)
    {
        $digits = preg_replace('/\D+/', '', (string) $value);
        if ($digits === '') {
            return '';
        }
        return substr($digits, -4);
    }

    public static function scrub($value)
    {
        $text = trim((string) $value);
        $text = preg_replace('/access_token=[^&\s]+/i', 'access_token=[redacted]', $text);
        $text = preg_replace('/sha256=[A-Za-z0-9]+/i', 'sha256=[redacted]', $text);
        $text = preg_replace('/\b(EAA|IGQ)[A-Za-z0-9_-]{8,}\b/', '[redacted]', $text);
        $text = preg_replace('/(token|secret|signature|authorization|cookie)[=:]\s*\S+/i', '$1=[redacted]', $text);
        if (strlen($text) > 160) {
            $text = substr($text, 0, 160);
        }
        return $text;
    }

    public static function viewerAllowed(array $context)
    {
        if (empty($context['can_access'])) {
            return false;
        }
        $brand = strtoupper(trim((string) ($context['factor_brand_id'] ?? '')));
        if (!preg_match('/^BR[A-Z0-9]{6,}$/', $brand)) {
            return false;
        }
        if (!empty($context['is_admin'])) {
            return true;
        }
        $level = strtolower(trim((string) ($context['access_level'] ?? '')));
        if (in_array($level, array('owner', 'admin'), true)) {
            return true;
        }
        $keys = array_map('strtolower', (array) ($context['role_keys'] ?? array()));
        $keys[] = strtolower((string) ($context['role_key'] ?? ''));
        foreach ($keys as $key) {
            if (in_array($key, array('owner', 'erp_owner', 'admin', 'sales_administrator'), true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<string,mixed> $context Signed-in CRM context. Query-string brand_id is ignored.
     * @return array<string,mixed>
     */
    public function report(array $context, $scope)
    {
        $brand = strtoupper(trim((string) ($context['factor_brand_id'] ?? '')));
        if (!self::viewerAllowed($context)) {
            throw new \RuntimeException('Instagram diagnostics are limited to the brand owner.', 403);
        }
        if (!self::enabled()) {
            return array(
                'enabled' => false,
                'brand' => $brand,
                'summary' => array(
                    'status' => 'NOT TESTED',
                    'stage' => '',
                    'detail' => 'Diagnostics are off. Set DIAGNOSTICS_ENABLED to true in SalesInstagramConfig.php, then reload.',
                ),
            );
        }
        $scope = strtolower(trim((string) $scope)) === 'activity' ? 'activity' : 'full';
        if ($this->rateLimited($context)) {
            throw new \RuntimeException('Instagram diagnostics are temporarily limited. Wait a minute and reload.', 429);
        }
        $events = $this->eventsForBrand($brand);
        $persistence = $this->persistence($context, $brand);
        $health = $scope === 'full' ? $this->health($context, $brand, true) : $this->health($context, $brand, false);
        $processing = self::classify($events, $persistence);
        $summary = $processing;
        if (($persistence['branchless_stored'] ?? 0) > ($persistence['branchless_visible'] ?? 0)) {
            $summary = array(
                'status' => 'FAIL',
                'stage' => 'F',
                'detail' => 'A brand-level Instagram conversation is stored with no branch, and the Communications query does not return it.',
            );
        }
        return array(
            'enabled' => true,
            'brand' => $brand,
            'scope' => $scope,
            'checked_at' => date('c'),
            'newest_event_at' => $events ? (string) ($events[count($events) - 1]['at'] ?? '') : '',
            'pre_controller' => array(
                'observable' => false,
                'status' => 'UNKNOWN',
                'detail' => 'Apache, a firewall, or CSRF can stop a POST before this PHP controller. No diagnostic event is written in that case. An empty list does not prove Meta sent nothing.',
            ),
            'storage' => self::storageStatus(),
            'funnel' => self::funnel($events),
            'configuration' => $health['configuration'],
            'account' => $health['account'],
            'permissions' => $health['permissions'],
            'subscriptions' => $health['subscriptions'],
            'health_cached' => !empty($health['cached']),
            'activity' => $events,
            'signature_comparison' => self::signatureComparison($events),
            'processing' => $processing,
            'persistence' => $persistence,
            'communications' => array(
                'list_source' => 'crm_communications',
                'provider_fetch_messages' => 'not_used_for_inbox',
                'instagram_stored' => (int) ($persistence['instagram_stored'] ?? 0),
                'instagram_visible' => (int) ($persistence['instagram_visible'] ?? 0),
                'branchless_stored' => (int) ($persistence['branchless_stored'] ?? 0),
                'branchless_visible' => (int) ($persistence['branchless_visible'] ?? 0),
                'excluded' => ((int) ($persistence['instagram_stored'] ?? 0)) > ((int) ($persistence['instagram_visible'] ?? 0)),
            ),
            'summary' => $summary,
        );
    }

    /**
     * @param array<int,array<string,mixed>> $events
     * @param array<string,mixed> $persistence
     * @return array{status:string,stage:string,detail:string}
     */
    public static function classify(array $events, array $persistence = array())
    {
        $posts = array();
        foreach ($events as $event) {
            if (($event['stage'] ?? '') === 'WEBHOOK_REQUEST_RECEIVED' && strtoupper((string) ($event['http_method'] ?? '')) === 'POST') {
                $posts[] = (string) ($event['correlation_id'] ?? '');
            }
        }
        if (!$posts) {
            return array(
                'status' => 'UNKNOWN',
                'stage' => 'A',
                'detail' => 'No webhook controller invocation has been recorded. A block before PHP cannot be observed here.',
            );
        }
        $cid = $posts[count($posts) - 1];
        $mine = array();
        foreach ($events as $event) {
            if ((string) ($event['correlation_id'] ?? '') === $cid) {
                $mine[] = $event;
            }
        }
        $fail = self::firstFail($mine);
        if ($fail) {
            return $fail;
        }
        $saved = self::hasStage($mine, 'MESSAGE_SAVED');
        if ($saved && (int) ($persistence['instagram_stored'] ?? 0) > (int) ($persistence['instagram_visible'] ?? 0)) {
            return array(
                'status' => 'FAIL',
                'stage' => 'F',
                'detail' => 'The message was saved, and the Communications query excluded at least one Instagram row for this brand.',
            );
        }
        if ($saved) {
            return array(
                'status' => 'PASS',
                'stage' => '',
                'detail' => 'The latest webhook saved a message. Compare the Communications count with the threads drawn on screen.',
            );
        }
        if (self::hasStage($mine, 'MESSAGE_SKIPPED_DUPLICATE')) {
            return array(
                'status' => 'PASS',
                'stage' => '',
                'detail' => 'The latest webhook was a duplicate and was not inserted again.',
            );
        }
        if (self::hasStage($mine, 'MESSAGE_SKIPPED_ECHO')) {
            $reason = '';
            foreach ($mine as $event) {
                if (($event['stage'] ?? '') === 'MESSAGE_SKIPPED_ECHO' && !empty($event['reason'])) {
                    $reason = (string) $event['reason'];
                }
            }
            $detail = 'The latest webhook was not stored as a new incoming message.';
            if ($reason === 'echo' || $reason === 'echo_duplicate' || $reason === 'echo_body_match') {
                $detail = 'The latest webhook was an echo of an outgoing message and was not stored again.';
            } elseif ($reason === 'non_message_event') {
                $detail = 'The latest webhook was a read, delivery, or reaction event and was not stored as a chat message.';
            }
            return array(
                'status' => 'PASS',
                'stage' => '',
                'detail' => $detail,
            );
        }
        if (self::hasStage($mine, 'SIGNATURE_VALIDATION_SUCCESS') && !self::hasStage($mine, 'MESSAGE_RECEIVED')) {
            $messages = 0;
            foreach ($mine as $event) {
                if (($event['stage'] ?? '') === 'PAYLOAD_PARSED') {
                    $messages = (int) ($event['message_count'] ?? 0);
                }
            }
            if ($messages === 0) {
                return array(
                    'status' => 'FAIL',
                    'stage' => 'D',
                    'detail' => 'The signature was accepted, and the payload contained no direct-message object.',
                );
            }
        }
        return array(
            'status' => 'UNKNOWN',
            'stage' => '',
            'detail' => 'The latest webhook did not finish a message stage.',
        );
    }

    protected static function firstFail(array $events)
    {
        foreach ($events as $event) {
            $stage = (string) ($event['stage'] ?? '');
            $status = (string) ($event['status'] ?? '');
            if ($status !== 'FAIL') {
                continue;
            }
            if ($stage === 'SIGNATURE_HEADER_MISSING' || $stage === 'SIGNATURE_VALIDATION_FAILED') {
                return array_merge(
                    array('status' => 'FAIL', 'stage' => '2-3', 'detail' => 'Webhook reached PHP and signature check failed. Reason: ' . (string) ($event['reason'] ?? 'rejected')),
                    self::comparisonFields($event)
                );
            }
            if ($stage === 'INSTAGRAM_ACCOUNT_NOT_FOUND') {
                return array('status' => 'FAIL', 'stage' => '5', 'detail' => 'Signature was accepted, and the professional account id did not match the saved connection.');
            }
            if ($stage === 'PAYLOAD_PARSED') {
                return array('status' => 'FAIL', 'stage' => '4', 'detail' => 'The webhook body could not be parsed as a message.');
            }
            if ($stage === 'BRAND_RESOLVED') {
                return array('status' => 'FAIL', 'stage' => '6', 'detail' => 'The Instagram account matched, and the CRM brand could not be resolved.');
            }
            if (
                $stage === 'MESSAGE_PROCESSING_FAILED'
                || $stage === 'DATABASE_WRITE_FAILED'
                || $stage === 'CONVERSATION_INSERT_FAILED'
                || $stage === 'MESSAGE_INSERT_FAILED'
            ) {
                return array('status' => 'FAIL', 'stage' => '7-9', 'detail' => 'Message processing or save failed. Reason: ' . (string) ($event['reason'] ?? 'failed'));
            }
            if ($stage === 'FINAL_HTTP_STATUS') {
                return array('status' => 'FAIL', 'stage' => '10', 'detail' => 'Final HTTP status was an error. http=' . (string) ($event['http_status'] ?? ''));
            }
        }
        return null;
    }

    protected static function hasStage(array $events, $stage)
    {
        foreach ($events as $event) {
            if (($event['stage'] ?? '') === $stage) {
                return true;
            }
        }
        return false;
    }

    protected function health(array $context, $brand, $allowRefresh)
    {
        $cached = $this->readHealth($brand);
        if ($cached && (!$allowRefresh || (time() - (int) ($cached['saved_at'] ?? 0)) < self::HEALTH_TTL)) {
            $cached['cached'] = true;
            unset($cached['saved_at']);
            return $cached;
        }
        if (!$allowRefresh) {
            return array(
                'cached' => false,
                'configuration' => $this->configuration(),
                'account' => array('status' => 'NOT TESTED', 'detail' => 'Account checks run when the diagnostics view opens. Polling does not call Meta.'),
                'permissions' => array('status' => 'NOT TESTED', 'messages' => 'NOT TESTED', 'comments' => 'NOT TESTED'),
                'subscriptions' => array('status' => 'NOT TESTED', 'messages' => 'NOT TESTED', 'comments' => 'NOT TESTED'),
            );
        }
        $built = $this->liveHealth($context);
        $built['saved_at'] = time();
        $this->writeHealth($brand, $built);
        unset($built['saved_at']);
        $built['cached'] = false;
        return $built;
    }

    protected function liveHealth(array $context)
    {
        $ig = new InstagramLoginService();
        $config = $this->configuration();
        $account = array(
            'status' => 'FAIL',
            'connected' => false,
            'username' => '',
            'account_last4' => '',
            'token_saved' => false,
            'token_reads_profile' => 'FAIL',
            'detail' => 'No Instagram connection is saved for this brand.',
        );
        $permissions = array('status' => 'BLOCKED', 'messages' => 'BLOCKED', 'comments' => 'BLOCKED', 'detail' => 'No token to check.');
        $subscriptions = array('status' => 'BLOCKED', 'messages' => 'BLOCKED', 'comments' => 'BLOCKED', 'detail' => 'No token to check.');
        try {
            $row = (new SocialConnectionService())->find($context, 'instagram');
        } catch (\Throwable $e) {
            $row = null;
            $account['detail'] = 'The connection could not be read.';
        }
        if (!$row) {
            return array('configuration' => $config, 'account' => $account, 'permissions' => $permissions, 'subscriptions' => $subscriptions);
        }
        $account['connected'] = (string) ($row['connection_status'] ?? '') === 'Connected';
        $account['username'] = ltrim((string) ($row['account_username'] ?? ''), '@');
        $account['account_last4'] = self::last4($row['external_account_id'] ?? '');
        $account['status_label'] = (string) ($row['connection_status'] ?? '');
        $token = '';
        try {
            $token = (new SocialTokenVault())->decrypt((string) ($row['encrypted_access_token'] ?? ''));
        } catch (\Throwable $e) {
            $token = '';
        }
        $account['token_saved'] = $token !== '';
        if ($token === '') {
            $account['status'] = 'FAIL';
            $account['token_reads_profile'] = 'FAIL';
            $account['detail'] = 'A connection row exists and the access token could not be read.';
            return array('configuration' => $config, 'account' => $account, 'permissions' => $permissions, 'subscriptions' => $subscriptions);
        }
        try {
            $me = $ig->me($token);
            $account['token_reads_profile'] = 'PASS';
            $account['status'] = 'PASS';
            $account['username'] = (string) ($me['username'] ?? $account['username']);
            $account['account_last4'] = self::last4($me['user_id'] ?? ($me['id'] ?? $account['account_last4']));
            $storedLast4 = self::last4($row['external_account_id'] ?? '');
            $account['matches_saved_account'] = $storedLast4 !== '' && $storedLast4 === $account['account_last4'];
            $account['detail'] = $account['matches_saved_account']
                ? 'The token reads the saved Instagram professional account.'
                : 'The token reads a profile, and its id suffix does not match the saved connection.';
        } catch (\Throwable $e) {
            $account['token_reads_profile'] = 'FAIL';
            $account['status'] = 'FAIL';
            $account['detail'] = self::scrub($e->getMessage());
            return array('configuration' => $config, 'account' => $account, 'permissions' => $permissions, 'subscriptions' => $subscriptions);
        }
        $scopes = array();
        try {
            $scopes = $ig->tokenPermissions($token);
        } catch (\Throwable $e) {
            $scopes = array();
        }
        if (!$scopes && $ig->appSecret() === '') {
            $permissions = array(
                'status' => 'BLOCKED',
                'messages' => 'BLOCKED',
                'comments' => 'BLOCKED',
                'detail' => 'Scopes cannot be listed until the App Secret in SalesInstagramConfig.php is a real value.',
            );
        } else {
            $messages = $ig->canReadMessages($scopes);
            $comments = $ig->canReadComments($scopes);
            $permissions = array(
                'status' => $messages ? 'PASS' : 'FAIL',
                'messages' => $messages ? 'PASS' : 'FAIL',
                'comments' => $comments ? 'PASS' : 'FAIL',
                'detail' => $messages ? 'The token includes messaging permission.' : 'The token does not include messaging permission.',
            );
        }
        try {
            $sub = $ig->webhookSubscription($token, (string) ($row['external_account_id'] ?? ''));
            $fields = isset($sub['fields']) && is_array($sub['fields']) ? $sub['fields'] : array();
            $hasMessages = in_array('messages', $fields, true);
            $hasComments = in_array('comments', $fields, true);
            $subscriptions = array(
                'status' => !empty($sub['ok']) && $hasMessages ? 'PASS' : 'FAIL',
                'messages' => $hasMessages ? 'PASS' : 'FAIL',
                'comments' => $hasComments ? 'PASS' : 'FAIL',
                'detail' => !empty($sub['ok'])
                    ? ($hasMessages ? 'The professional account is subscribed to messages.' : 'subscribed_apps did not include messages.')
                    : self::scrub($sub['error'] ?? 'Subscription could not be read.'),
            );
        } catch (\Throwable $e) {
            $subscriptions = array(
                'status' => 'FAIL',
                'messages' => 'FAIL',
                'comments' => 'FAIL',
                'detail' => self::scrub($e->getMessage()),
            );
        }
        return array('configuration' => $config, 'account' => $account, 'permissions' => $permissions, 'subscriptions' => $subscriptions);
    }

    protected function configuration()
    {
        $ig = new InstagramLoginService();
        $secret = $ig->appSecret() !== '';
        $metaSecret = $ig->metaAppSecret() !== '';
        $verify = $ig->webhookVerifyToken() !== '';
        $appId = $ig->appId() !== '';
        $ready = $appId && $secret && $verify;
        return array(
            'status' => $ready ? 'PASS' : 'FAIL',
            'instagram_app_id_configured' => $appId ? 'PASS' : 'FAIL',
            'instagram_app_secret_configured' => $secret ? 'PASS' : 'FAIL',
            'meta_app_secret_configured' => $metaSecret ? 'PASS' : 'FAIL',
            'webhook_signing_secret' => 'instagram_product',
            'verify_token_configured' => $verify ? 'PASS' : 'FAIL',
            'diagnostics_enabled' => self::enabled() ? 'PASS' : 'FAIL',
            'graph_version' => (string) \Config\SalesInstagramConfig::GRAPH_VERSION,
            'webhook_callback_url' => (string) \Config\SalesInstagramConfig::WEBHOOK_CALLBACK_URL,
            'detail' => $ready ? 'App id, secret, and verify token are loaded from SalesInstagramConfig.php.' : 'SalesInstagramConfig.php is missing a usable app id, secret, or verify token.',
        );
    }

    protected function persistence(array $context, $brand)
    {
        $empty = array(
            'status' => 'UNKNOWN',
            'instagram_stored' => 0,
            'instagram_visible' => 0,
            'branchless_stored' => 0,
            'branchless_visible' => 0,
            'webhook_events' => array(),
            'detail' => 'Communications storage could not be read.',
        );
        try {
            $model = new SalesBaseModel();
            if (!$model->tableExists('crm_communications')) {
                $empty['detail'] = 'crm_communications is missing.';
                return $empty;
            }
            $companyId = (int) ($context['company_id'] ?? 0);
            $base = $model->db()->table('crm_communications');
            $base->where('channel', 'instagram')->where('deleted_at', null);
            if ($model->db()->fieldExists('factor_brand_id', 'crm_communications')) {
                $base->where('factor_brand_id', $brand);
            }
            if ($companyId > 0) {
                $base->where('company_id', $companyId);
            }
            $stored = (int) (clone $base)->countAllResults();
            $branchless = $model->db()->table('crm_communications');
            $branchless->where('channel', 'instagram')->where('deleted_at', null);
            if ($model->db()->fieldExists('factor_brand_id', 'crm_communications')) {
                $branchless->where('factor_brand_id', $brand);
            }
            if ($companyId > 0) {
                $branchless->where('company_id', $companyId);
            }
            $branchless->groupStart()->where('factor_branch_id', null)->orWhere('factor_branch_id', '')->groupEnd();
            $branchlessStored = (int) $branchless->countAllResults();

            $visibleCtx = $context;
            $visibleCtx['include_brand_shared_rows'] = 1;
            $visible = $model->db()->table('crm_communications');
            $model->applyTenant($visible, $visibleCtx);
            $visible->where('channel', 'instagram')->where('deleted_at', null);
            $visibleCount = (int) (clone $visible)->countAllResults();
            $visibleBranchless = $model->db()->table('crm_communications');
            $model->applyTenant($visibleBranchless, $visibleCtx);
            $visibleBranchless->where('channel', 'instagram')->where('deleted_at', null);
            $visibleBranchless->groupStart()->where('factor_branch_id', null)->orWhere('factor_branch_id', '')->groupEnd();
            $visibleBranchlessCount = (int) $visibleBranchless->countAllResults();

            $webhookRows = array();
            if ($model->tableExists('crm_social_webhook_events')) {
                $wb = $model->db()->table('crm_social_webhook_events');
                $wb->select('id, processing_status, event_type, created_at');
                $wb->where('provider_key', 'instagram');
                $wb->groupStart()->where('company_id', $companyId)->orWhere('company_id', 0)->groupEnd();
                $wb->orderBy('id', 'DESC');
                $wb->limit(8);
                foreach ($wb->get()->getResultArray() as $row) {
                    $webhookRows[] = array(
                        'id' => (int) ($row['id'] ?? 0),
                        'processing_status' => (string) ($row['processing_status'] ?? ''),
                        'event_type' => (string) ($row['event_type'] ?? ''),
                        'created_at' => (string) ($row['created_at'] ?? ''),
                    );
                }
            }
            $excluded = $stored > $visibleCount || $branchlessStored > $visibleBranchlessCount;
            return array(
                'status' => $excluded ? 'FAIL' : 'PASS',
                'instagram_stored' => $stored,
                'instagram_visible' => $visibleCount,
                'branchless_stored' => $branchlessStored,
                'branchless_visible' => $visibleBranchlessCount,
                'webhook_events' => $webhookRows,
                'detail' => $excluded
                    ? 'Stored Instagram rows for this brand are not all returned by the Communications query.'
                    : 'Stored Instagram rows for this brand are visible to the Communications query.',
            );
        } catch (\Throwable $e) {
            return $empty;
        }
    }

    protected function eventsForBrand($brand)
    {
        $data = $this->readStore();
        $events = isset($data['events']) && is_array($data['events']) ? $data['events'] : array();
        $out = array();
        foreach ($events as $event) {
            if (!is_array($event)) {
                continue;
            }
            $eventBrand = strtoupper(trim((string) ($event['factor_brand_id'] ?? '')));
            if ($eventBrand !== '' && $eventBrand !== $brand) {
                continue;
            }
            $out[] = self::publishEvent($event);
        }
        return $out;
    }

    protected function rateLimited(array $context)
    {
        $userId = (int) ($context['user_id'] ?? 0);
        $brand = strtoupper(trim((string) ($context['factor_brand_id'] ?? '')));
        $path = $this->dir() . DIRECTORY_SEPARATOR . 'rate-' . substr(hash('sha256', $userId . '|' . $brand), 0, 20) . '.json';
        $now = time();
        $state = array('window' => $now, 'count' => 0);
        if (is_file($path)) {
            $decoded = json_decode((string) @file_get_contents($path), true);
            if (is_array($decoded)) {
                $state = $decoded;
            }
        }
        if ($now - (int) ($state['window'] ?? 0) >= 60) {
            $state = array('window' => $now, 'count' => 0);
        }
        $state['count'] = (int) ($state['count'] ?? 0) + 1;
        $this->ensureDir();
        @file_put_contents($path, json_encode($state), LOCK_EX);
        return $state['count'] > self::RATE_LIMIT;
    }

    protected function readHealth($brand)
    {
        $path = $this->healthPath($brand);
        if (!is_file($path)) {
            return null;
        }
        $decoded = json_decode((string) @file_get_contents($path), true);
        return is_array($decoded) ? $decoded : null;
    }

    protected function writeHealth($brand, array $payload)
    {
        $this->ensureDir();
        @file_put_contents($this->healthPath($brand), json_encode($payload), LOCK_EX);
    }

    protected function healthPath($brand)
    {
        return $this->dir() . DIRECTORY_SEPARATOR . 'health-' . substr(hash('sha256', $brand), 0, 24) . '.json';
    }

    protected static function append(array $event)
    {
        $dir = self::storageDir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $path = $dir . DIRECTORY_SEPARATOR . 'events.json';
        $fh = @fopen($path, 'c+');
        if (!$fh) {
            if (function_exists('log_message')) {
                log_message('error', 'InstagramDiagnostics append open failed (storage not writable).');
            }
            return;
        }
        try {
            if (!flock($fh, LOCK_EX)) {
                fclose($fh);
                if (function_exists('log_message')) {
                    log_message('error', 'InstagramDiagnostics append lock failed.');
                }
                return;
            }
            $raw = stream_get_contents($fh);
            $data = json_decode((string) $raw, true);
            if (!is_array($data) || !isset($data['events']) || !is_array($data['events'])) {
                $data = array('events' => array());
            }
            $data['events'][] = $event;
            $cutoff = time() - self::RETENTION_SECONDS;
            $kept = array();
            foreach ($data['events'] as $row) {
                $at = isset($row['at']) ? strtotime((string) $row['at']) : false;
                if ($at !== false && $at >= $cutoff) {
                    $kept[] = $row;
                }
            }
            if (count($kept) > self::MAX_EVENTS) {
                $kept = array_slice($kept, -1 * self::MAX_EVENTS);
            }
            $data['events'] = array_values($kept);
            rewind($fh);
            ftruncate($fh, 0);
            fwrite($fh, json_encode($data));
            fflush($fh);
            flock($fh, LOCK_UN);
            fclose($fh);
        } catch (\Throwable $e) {
            @flock($fh, LOCK_UN);
            @fclose($fh);
            if (function_exists('log_message')) {
                log_message('error', 'InstagramDiagnostics append failed.');
            }
        }
    }

    protected function readStore()
    {
        $path = $this->dir() . DIRECTORY_SEPARATOR . 'events.json';
        if (!is_file($path)) {
            return array('events' => array());
        }
        $decoded = json_decode((string) @file_get_contents($path), true);
        return is_array($decoded) ? $decoded : array('events' => array());
    }

    protected function ensureDir()
    {
        $dir = $this->dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
    }

    protected function dir()
    {
        return self::storageDir();
    }

    /**
     * Ten-step funnel for the latest POST correlation (safe metadata only).
     *
     * @param array<int,array<string,mixed>> $events
     * @return array{correlation_id:string,steps:array<int,array<string,mixed>>,first_fail:string}
     */
    public static function funnel(array $events)
    {
        $cid = '';
        foreach ($events as $event) {
            $stage = (string) ($event['stage'] ?? '');
            if (
                ($stage === 'POST_CONTROLLER_REACHED' || $stage === 'WEBHOOK_REQUEST_RECEIVED')
                && strtoupper((string) ($event['http_method'] ?? '')) === 'POST'
            ) {
                $cid = (string) ($event['correlation_id'] ?? '');
            }
        }
        $mine = array();
        if ($cid !== '') {
            foreach ($events as $event) {
                if ((string) ($event['correlation_id'] ?? '') === $cid) {
                    $mine[] = $event;
                }
            }
        }
        $byStage = array();
        foreach ($mine as $event) {
            $byStage[(string) ($event['stage'] ?? '')] = $event;
        }
        $step = function ($n, $label, $passStages, $failStages) use ($byStage, $cid) {
            $status = 'UNKNOWN';
            $detail = $cid === ''
                ? 'No POST reached PHP. If Meta delivered, Apache/WAF/CSRF may have blocked it before the controller.'
                : 'Not observed on the latest POST.';
            foreach ($failStages as $stage) {
                if (isset($byStage[$stage]) && (string) ($byStage[$stage]['status'] ?? '') === 'FAIL') {
                    $status = 'FAIL';
                    $detail = (string) ($byStage[$stage]['reason'] ?? $stage);
                    return array_merge(
                        array('n' => $n, 'label' => $label, 'status' => $status, 'detail' => $detail, 'stage' => $stage),
                        self::comparisonFields($byStage[$stage])
                    );
                }
            }
            foreach ($passStages as $stage) {
                if (isset($byStage[$stage])) {
                    $st = (string) ($byStage[$stage]['status'] ?? 'PASS');
                    $status = $st === 'FAIL' ? 'FAIL' : 'PASS';
                    $extra = array();
                    if (isset($byStage[$stage]['http_status'])) {
                        $extra[] = 'http=' . (int) $byStage[$stage]['http_status'];
                    }
                    if (isset($byStage[$stage]['reason']) && (string) $byStage[$stage]['reason'] !== '') {
                        $extra[] = (string) $byStage[$stage]['reason'];
                    }
                    $detail = $extra ? implode('; ', $extra) : $stage;
                    return array_merge(
                        array('n' => $n, 'label' => $label, 'status' => $status, 'detail' => $detail, 'stage' => $stage),
                        self::comparisonFields($byStage[$stage])
                    );
                }
            }
            return array('n' => $n, 'label' => $label, 'status' => $status, 'detail' => $detail, 'stage' => '');
        };
        $steps = array(
            $step(1, 'POST controller reached', array('POST_CONTROLLER_REACHED', 'WEBHOOK_REQUEST_RECEIVED'), array()),
            $step(2, 'Signature present or missing', array('SIGNATURE_HEADER_PRESENT'), array('SIGNATURE_HEADER_MISSING')),
            $step(3, 'Signature valid or invalid', array('SIGNATURE_VALIDATION_SUCCESS'), array('SIGNATURE_VALIDATION_FAILED')),
            $step(4, 'Payload structure recognized', array('PAYLOAD_PARSED'), array('PAYLOAD_PARSED')),
            $step(5, 'Instagram account matched or unmatched', array('INSTAGRAM_ACCOUNT_MATCHED'), array('INSTAGRAM_ACCOUNT_NOT_FOUND')),
            $step(6, 'Brand resolved', array('BRAND_RESOLVED'), array('BRAND_RESOLVED')),
            $step(7, 'Message processing started', array('MESSAGE_PROCESSING_STARTED', 'MESSAGE_RECEIVED'), array('MESSAGE_PROCESSING_FAILED')),
            $step(8, 'Conversation insert succeeded or failed', array('CONVERSATION_CREATED', 'CONVERSATION_UPDATED'), array('CONVERSATION_INSERT_FAILED')),
            $step(9, 'Message insert succeeded or failed', array('MESSAGE_SAVED'), array('MESSAGE_INSERT_FAILED', 'DATABASE_WRITE_FAILED')),
            $step(10, 'Final HTTP status', array('FINAL_HTTP_STATUS'), array('FINAL_HTTP_STATUS')),
        );
        $firstFail = '';
        foreach ($steps as $row) {
            if (($row['status'] ?? '') === 'FAIL') {
                $firstFail = (string) ($row['label'] ?? '');
                break;
            }
        }
        return array(
            'correlation_id' => $cid,
            'first_fail' => $firstFail,
            'steps' => $steps,
        );
    }

    /**
     * Latest signature stage for the owner console. Nulls mean that event did not record a comparison.
     *
     * @param array<int,array<string,mixed>> $events
     * @return array<string,mixed>
     */
    public static function signatureComparison(array $events)
    {
        $found = null;
        foreach ($events as $event) {
            $stage = (string) ($event['stage'] ?? '');
            if ($stage === 'SIGNATURE_VALIDATION_FAILED' || $stage === 'SIGNATURE_VALIDATION_SUCCESS') {
                $found = $event;
            }
        }
        $empty = array(
            'recorded' => false,
            'correlation_id' => $found ? (string) ($found['correlation_id'] ?? '') : '',
            'instagram_secret_matches' => null,
            'meta_secret_matches' => null,
            'signature_format_valid' => null,
            'raw_body_length' => null,
        );
        if (!$found || !array_key_exists('instagram_secret_matches', $found)) {
            return $empty;
        }
        return array(
            'recorded' => true,
            'correlation_id' => (string) ($found['correlation_id'] ?? ''),
            'instagram_secret_matches' => !empty($found['instagram_secret_matches']),
            'meta_secret_matches' => !empty($found['meta_secret_matches']),
            'signature_format_valid' => !empty($found['signature_format_valid']),
            'raw_body_length' => (int) ($found['raw_body_length'] ?? 0),
        );
    }

    /**
     * @param array<string,mixed> $event
     * @return array<string,mixed>
     */
    protected static function comparisonFields(array $event)
    {
        $out = array();
        foreach (array('instagram_secret_matches', 'meta_secret_matches', 'signature_format_valid') as $key) {
            if (array_key_exists($key, $event)) {
                $out[$key] = (bool) $event[$key];
            }
        }
        if (array_key_exists('raw_body_length', $event)) {
            $out['raw_body_length'] = (int) $event['raw_body_length'];
        }
        return $out;
    }

    /**
     * API allowlist. Comparison booleans are kept. Payloads, signatures, and secrets are not.
     *
     * @param array<string,mixed> $event
     * @return array<string,mixed>
     */
    protected static function publishEvent(array $event)
    {
        $out = array();
        foreach (array('at', 'correlation_id', 'stage', 'status', 'reason', 'http_method', 'sender_last4', 'account_last4', 'event_suffix', 'direction', 'attachment_type', 'dedup', 'username_result', 'message_id_suffix') as $key) {
            if (isset($event[$key]) && $event[$key] !== '') {
                $out[$key] = $event[$key];
            }
        }
        if (isset($event['duration_ms'])) {
            $out['duration_ms'] = (int) $event['duration_ms'];
        }
        foreach (array('signature_header_present', 'instagram_secret_matches', 'meta_secret_matches', 'signature_format_valid', 'is_echo', 'sender_is_business', 'has_text', 'sender_present', 'message_id_present', 'username_attempted') as $key) {
            if (array_key_exists($key, $event)) {
                $out[$key] = (bool) $event[$key];
            }
        }
        foreach (array('body_bytes', 'raw_body_length', 'entry_count', 'message_count', 'comment_count', 'conversation_id', 'http_status', 'text_length', 'stored_message_id', 'graph_error_code') as $key) {
            if (array_key_exists($key, $event)) {
                $out[$key] = (int) $event[$key];
            }
        }
        $stage = (string) ($out['stage'] ?? '');
        if ($stage === 'SIGNATURE_VALIDATION_FAILED' || $stage === 'SIGNATURE_VALIDATION_SUCCESS') {
            foreach (array('instagram_secret_matches', 'meta_secret_matches', 'signature_format_valid') as $key) {
                if (!array_key_exists($key, $out)) {
                    $out[$key] = null;
                }
            }
            if (!array_key_exists('raw_body_length', $out)) {
                $out['raw_body_length'] = null;
            }
        }
        return $out;
    }

    protected static function allowedStage($stage)
    {
        return in_array($stage, array(
            'POST_CONTROLLER_REACHED',
            'WEBHOOK_REQUEST_RECEIVED',
            'WEBHOOK_VERIFY_CHALLENGE',
            'SIGNATURE_HEADER_PRESENT',
            'SIGNATURE_HEADER_MISSING',
            'SIGNATURE_VALIDATION_SUCCESS',
            'SIGNATURE_VALIDATION_FAILED',
            'PAYLOAD_PARSED',
            'INSTAGRAM_ACCOUNT_MATCHED',
            'INSTAGRAM_ACCOUNT_NOT_FOUND',
            'BRAND_RESOLVED',
            'MESSAGE_RECEIVED',
            'MESSAGE_PROCESSING_STARTED',
            'MESSAGE_SKIPPED_DUPLICATE',
            'MESSAGE_SKIPPED_ECHO',
            'MESSAGE_PROCESSING_FAILED',
            'CONVERSATION_CREATED',
            'CONVERSATION_UPDATED',
            'CONVERSATION_INSERT_FAILED',
            'MESSAGE_SAVED',
            'USERNAME_LOOKUP',
            'HISTORY_SYNC',
            'MESSAGE_INSERT_FAILED',
            'DATABASE_WRITE_FAILED',
            'FINAL_HTTP_STATUS',
        ), true);
    }

    /**
     * Safe storage probe for the admin diagnostics report (no secrets/paths beyond basename).
     *
     * @return array{writable:bool,events_file:bool,status:string,detail:string}
     */
    public static function storageStatus()
    {
        $dir = self::storageDir();
        $events = $dir . DIRECTORY_SEPARATOR . 'events.json';
        $writable = is_dir($dir) && is_writable($dir);
        if ($writable && is_file($events) && !is_writable($events)) {
            $writable = false;
        }
        $probe = $dir . DIRECTORY_SEPARATOR . '.write_probe';
        if ($writable) {
            $ok = @file_put_contents($probe, (string) time()) !== false;
            if ($ok) {
                @unlink($probe);
            } else {
                $writable = false;
            }
        }
        return array(
            'writable' => $writable,
            'events_file' => is_file($events),
            'status' => $writable ? 'PASS' : 'FAIL',
            'detail' => $writable
                ? 'Diagnostic events can be written for this host.'
                : 'Diagnostic storage is not writable. Webhook stages will stay UNKNOWN even if the controller runs.',
        );
    }

    protected static function storageDir()
    {
        $candidates = array();
        if (defined('WRITEPATH') && WRITEPATH) {
            $candidates[] = rtrim((string) WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'sales-private' . DIRECTORY_SEPARATOR . 'instagram-diagnostics';
        }
        $www = dirname(__DIR__, 4);
        $candidates[] = $www . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'sales-private' . DIRECTORY_SEPARATOR . 'instagram-diagnostics';
        $candidates[] = rtrim((string) sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'efactor-instagram-diagnostics';
        foreach ($candidates as $dir) {
            if (is_dir($dir) || @mkdir($dir, 0700, true)) {
                return $dir;
            }
        }
        return $candidates[count($candidates) - 1];
    }

    protected static function allowedStatus($status)
    {
        return in_array($status, array('PASS', 'FAIL', 'BLOCKED', 'UNKNOWN', 'NOT TESTED'), true);
    }
}
