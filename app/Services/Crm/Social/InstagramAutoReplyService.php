<?php

namespace App\Services\Crm\Social;

use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesAccessService;

/**
 * Queues and sends Instagram comment and DM auto-replies.
 * A cron worker runs this. The CRM screen does not have to stay open.
 * PHP 7.4 compatible.
 */
class InstagramAutoReplyService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function ensureSchema(): void
    {
        if (!$this->model->tableExists('crm_ig_comments') || !$this->model->tableExists('crm_ig_automation_jobs')) {
            return;
        }
        $db = $this->model->db();
        if (!$db->fieldExists('ingest_source', 'crm_ig_comments')) {
            $db->query("ALTER TABLE `crm_ig_comments` ADD COLUMN `ingest_source` VARCHAR(20) NOT NULL DEFAULT 'sync'");
        }
        if (!$db->fieldExists('connection_id', 'crm_ig_automation_jobs')) {
            $db->query('ALTER TABLE `crm_ig_automation_jobs` ADD COLUMN `connection_id` INT UNSIGNED NOT NULL DEFAULT 0');
        }
        if (!$db->fieldExists('source_kind', 'crm_ig_automation_jobs')) {
            $db->query("ALTER TABLE `crm_ig_automation_jobs` ADD COLUMN `source_kind` VARCHAR(20) NOT NULL DEFAULT 'comment'");
        }
        if (!$db->fieldExists('source_event_id', 'crm_ig_automation_jobs')) {
            $db->query("ALTER TABLE `crm_ig_automation_jobs` ADD COLUMN `source_event_id` VARCHAR(80) NOT NULL DEFAULT ''");
        }
        if (!$db->fieldExists('provider_code', 'crm_ig_automation_jobs')) {
            $db->query("ALTER TABLE `crm_ig_automation_jobs` ADD COLUMN `provider_code` VARCHAR(40) NOT NULL DEFAULT ''");
        }
        if (!$db->fieldExists('processed_at', 'crm_ig_automation_jobs')) {
            $db->query('ALTER TABLE `crm_ig_automation_jobs` ADD COLUMN `processed_at` DATETIME NULL');
        }
        if (!$this->model->tableExists('crm_ig_dm_settings')) {
            $db->query("CREATE TABLE IF NOT EXISTS `crm_ig_dm_settings` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `company_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `brand_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `factor_brand_id` VARCHAR(40) NOT NULL DEFAULT '',
                `connection_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 0,
                `reply_text` TEXT NULL,
                `frequency` VARCHAR(20) NOT NULL DEFAULT 'first',
                `cooldown_seconds` INT UNSIGNED NOT NULL DEFAULT 120,
                `interval_seconds` INT UNSIGNED NOT NULL DEFAULT 86400,
                `pause_on_handoff` TINYINT(1) NOT NULL DEFAULT 1,
                `create_enquiry` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_ig_dm_brand` (`company_id`, `brand_id`, `connection_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    /**
     * @return array{processed:int}
     */
    public function workPending(int $limit = 8): array
    {
        $this->ensureSchema();
        if (!$this->model->tableExists('crm_ig_automation_jobs')) {
            return array('processed' => 0);
        }
        $limit = max(1, min(20, $limit));
        $now = date('Y-m-d H:i:s');
        $jobs = $this->model->db()->table('crm_ig_automation_jobs')
            ->whereIn('status', array('pending', 'queued', 'retrying'))
            ->groupStart()->where('run_after', null)->orWhere('run_after <=', $now)->groupEnd()
            ->orderBy('id', 'ASC')->limit($limit)->get()->getResultArray();
        $processed = 0;
        foreach ($jobs as $job) {
            if (!$this->claim((int) $job['id'], $now)) {
                continue;
            }
            $job['attempts'] = (int) ($job['attempts'] ?? 0) + 1;
            $kind = (string) ($job['source_kind'] ?? 'comment');
            if ($kind === 'dm' || (string) ($job['action'] ?? '') === 'dm_reply') {
                $this->runDmJob($job);
            } else {
                (new InstagramEngagementService())->runClaimedJob($job);
            }
            $processed++;
        }
        return array('processed' => $processed);
    }

    /**
     * @param array<string,mixed> $connection
     * @param array<string,mixed> $message
     */
    public function queueInboundDm(array $connection, array $message): void
    {
        $this->ensureSchema();
        $text = trim((string) ($message['text'] ?? ''));
        $mid = trim((string) ($message['message_id'] ?? ''));
        $contactId = trim((string) ($message['contact_id'] ?? ''));
        $conversationId = (int) ($message['conversation_id'] ?? 0);
        if ($text === '' || $mid === '' || $contactId === '' || $conversationId <= 0) {
            return;
        }
        if (!empty($message['is_echo'])) {
            return;
        }
        $setting = $this->settingForConnection($connection);
        if (!$setting || empty($setting['is_active'])) {
            return;
        }
        $reply = trim((string) ($setting['reply_text'] ?? ''));
        if ($reply === '') {
            return;
        }
        if (!empty($setting['pause_on_handoff']) && $this->conversationPaused($conversationId)) {
            $this->insertDmJob($connection, $setting, $message, 'blocked', 'An employee has taken this conversation.');
            return;
        }
        $reason = $this->frequencyBlock($setting, $connection, $contactId, $conversationId, !empty($message['created']));
        if ($reason !== '') {
            $this->insertDmJob($connection, $setting, $message, 'skipped', $reason);
            return;
        }
        $this->insertDmJob($connection, $setting, $message, 'pending', '');
        $this->workPending(2);
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function screen(array $context): array
    {
        $this->ensureSchema();
        $connection = $this->connection($context);
        $setting = $connection ? $this->settingForConnection($connection) : null;
        return array(
            'account' => $connection ? array(
                'id' => (int) $connection['id'],
                'name' => (string) ($connection['account_name'] ?? ''),
                'username' => (string) ($connection['account_username'] ?? ''),
            ) : null,
            'dm' => $this->settingDto($setting),
            'activity' => $this->activity($context),
        );
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function saveDm(array $context, array $payload): array
    {
        $this->assertOwner($context);
        $this->ensureSchema();
        $connection = $this->connection($context);
        if (!$connection) {
            throw new \RuntimeException('Connect Instagram before saving an automatic reply.', 403);
        }
        $frequency = (string) ($payload['frequency'] ?? 'first');
        if (!in_array($frequency, array('first', 'every', 'interval'), true)) {
            $frequency = 'first';
        }
        $now = date('Y-m-d H:i:s');
        $data = array(
            'reply_text' => trim((string) ($payload['reply_text'] ?? '')),
            'frequency' => $frequency,
            'cooldown_seconds' => max(30, min(86400, (int) ($payload['cooldown_seconds'] ?? 120))),
            'interval_seconds' => max(60, min(2592000, (int) ($payload['interval_seconds'] ?? 86400))),
            'pause_on_handoff' => !empty($payload['pause_on_handoff']) ? 1 : 0,
            'create_enquiry' => !empty($payload['create_enquiry']) ? 1 : 0,
            'is_active' => !empty($payload['is_active']) ? 1 : 0,
            'updated_at' => $now,
        );
        if ($data['is_active'] && $data['reply_text'] === '') {
            throw new \InvalidArgumentException('Enter the reply before enabling it.');
        }
        $existing = $this->settingForConnection($connection);
        if ($existing) {
            $this->model->db()->table('crm_ig_dm_settings')->where('id', (int) $existing['id'])->update($data);
        } else {
            $data['company_id'] = (int) ($connection['company_id'] ?? 0);
            $data['brand_id'] = (int) ($connection['brand_id'] ?? 0);
            $data['factor_brand_id'] = (string) ($connection['factor_brand_id'] ?? $this->model->factorBrandId($context));
            $data['connection_id'] = (int) $connection['id'];
            $data['created_at'] = $now;
            $this->model->db()->table('crm_ig_dm_settings')->insert($data);
        }
        return $this->settingDto($this->settingForConnection($connection));
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function preview(array $context, string $channel, string $sample): array
    {
        $sample = trim($sample);
        if ($channel === 'dm') {
            $connection = $this->connection($context);
            $setting = $connection ? $this->settingForConnection($connection) : null;
            $text = trim((string) ($setting['reply_text'] ?? ''));
            return array(
                'simulated' => true,
                'sent' => false,
                'channel' => 'dm',
                'sample' => $sample,
                'reply' => $text,
                'note' => 'This is a preview. Instagram has not been contacted.',
            );
        }
        return array(
            'simulated' => true,
            'sent' => false,
            'channel' => 'comment',
            'sample' => $sample,
            'reply' => '',
            'note' => 'This is a preview. Instagram has not been contacted. The public reply is the text saved on the enabled comment rule.',
        );
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $conversation
     */
    public function pauseForHandoff(array $context, array $conversation): void
    {
        $this->ensureSchema();
        if (strtolower((string) ($conversation['channel'] ?? '')) !== 'instagram') {
            return;
        }
        $connection = $this->connection($context);
        $setting = $connection ? $this->settingForConnection($connection) : null;
        if (!$setting || empty($setting['pause_on_handoff'])) {
            return;
        }
        $this->stampPaused((int) ($conversation['id'] ?? 0), true);
    }

    /**
     * @param array<string,mixed> $job
     */
    protected function runDmJob(array $job): void
    {
        $id = (int) $job['id'];
        try {
            if ((string) ($job['status'] ?? '') === 'blocked') {
                return;
            }
            $connectionId = (int) ($job['connection_id'] ?? 0);
            $connection = $connectionId > 0
                ? $this->model->db()->table('crm_social_connections')->where('id', $connectionId)->get()->getRowArray()
                : null;
            $setting = $connection ? $this->settingForConnection($connection) : null;
            $text = trim((string) ($setting['reply_text'] ?? ''));
            if (!$connection || !$setting || empty($setting['is_active']) || $text === '') {
                $this->finish($id, 'skipped', 'Automatic DM reply is off.');
                return;
            }
            $conversationId = (int) ($job['comment_row_id'] ?? 0);
            if (!empty($setting['pause_on_handoff']) && $this->conversationPaused($conversationId)) {
                $this->finish($id, 'blocked', 'An employee has taken this conversation.');
                return;
            }
            $contactId = trim((string) ($job['source_event_id'] ?? ''));
            $parts = explode('|', $contactId);
            $customerId = $parts[0];
            if ($customerId === '') {
                $this->finish($id, 'skipped', 'The customer id was not available.');
                return;
            }
            $token = (new SocialTokenVault())->decrypt((string) ($connection['encrypted_access_token'] ?? ''));
            $igUser = trim((string) ($connection['external_account_id'] ?? ''));
            if ($token === '' || $igUser === '') {
                $this->finish($id, 'blocked', 'Instagram is not connected for this brand.');
                return;
            }
            $sent = (new InstagramLoginService())->sendMessage($token, $igUser, $customerId, $text);
            $providerId = (string) ($sent['id'] ?? '');
            if ($providerId === '') {
                $this->finish($id, 'failed', 'Instagram did not confirm the reply.');
                return;
            }
            $this->finish($id, 'sent', '', $providerId);
            $this->logOutbound($connection, $conversationId, $customerId, $text, $providerId);
            if (!empty($setting['create_enquiry'])) {
                $this->markEnquiry($conversationId);
            }
        } catch (\Throwable $e) {
            $attempts = (int) ($job['attempts'] ?? 1);
            $blocked = (bool) preg_match('/permission|window|outside|not eligible/i', $e->getMessage());
            $this->finish($id, $blocked ? 'blocked' : ($attempts >= 3 ? 'failed' : 'retrying'), $e->getMessage());
        }
    }

    protected function claim(int $id, string $now): bool
    {
        $this->model->db()->query(
            "UPDATE `crm_ig_automation_jobs` SET `status` = 'processing', `attempts` = `attempts` + 1, `updated_at` = ? WHERE `id` = ? AND `status` IN ('pending','queued','retrying') AND (`run_after` IS NULL OR `run_after` <= ?)",
            array($now, $id, $now)
        );
        return $this->model->db()->affectedRows() === 1;
    }

    /**
     * @param array<string,mixed> $connection
     * @param array<string,mixed> $setting
     * @param array<string,mixed> $message
     */
    protected function insertDmJob(array $connection, array $setting, array $message, string $status, string $error): void
    {
        $mid = (string) ($message['message_id'] ?? '');
        $key = 'd:' . substr(hash('sha256', (int) $connection['id'] . '|' . $mid . '|dm_reply'), 0, 40);
        if ((int) $this->model->db()->table('crm_ig_automation_jobs')->where('idempotency_key', $key)->countAllResults() > 0) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('crm_ig_automation_jobs')->insert(array(
            'company_id' => (int) ($connection['company_id'] ?? 0),
            'brand_id' => (int) ($connection['brand_id'] ?? 0),
            'factor_brand_id' => (string) ($connection['factor_brand_id'] ?? ''),
            'connection_id' => (int) $connection['id'],
            'comment_row_id' => (int) ($message['conversation_id'] ?? 0) ?: null,
            'rule_id' => (int) ($setting['id'] ?? 0),
            'action' => 'dm_reply',
            'source_kind' => 'dm',
            'source_event_id' => mb_substr((string) ($message['contact_id'] ?? '') . '|' . $mid, 0, 80),
            'idempotency_key' => $key,
            'status' => $status,
            'attempts' => 0,
            'last_error' => mb_substr($error, 0, 480),
            'run_after' => $now,
            'created_at' => $now,
            'processed_at' => $status === 'pending' ? null : $now,
        ));
    }

    /**
     * @param array<string,mixed> $setting
     * @param array<string,mixed> $connection
     */
    protected function frequencyBlock(array $setting, array $connection, string $contactId, int $conversationId, bool $firstThread): string
    {
        $frequency = (string) ($setting['frequency'] ?? 'first');
        if ($frequency === 'first' && !$firstThread) {
            return 'This customer already has a conversation. The setting answers only the first message.';
        }
        $last = $this->lastSentAt((int) $connection['id'], $contactId);
        if ($last <= 0) {
            return '';
        }
        $wait = $frequency === 'interval' ? (int) $setting['interval_seconds'] : (int) $setting['cooldown_seconds'];
        if ($frequency === 'first') {
            return '';
        }
        if ((time() - $last) < max(30, $wait)) {
            return 'A reply was already sent inside the chosen wait time.';
        }
        unset($conversationId);
        return '';
    }

    protected function lastSentAt(int $connectionId, string $contactId): int
    {
        $row = $this->model->db()->table('crm_ig_automation_jobs')
            ->where('connection_id', $connectionId)
            ->where('action', 'dm_reply')
            ->where('status', 'sent')
            ->like('source_event_id', $contactId, 'after')
            ->orderBy('id', 'DESC')->get()->getRowArray();
        if (!$row || empty($row['processed_at'])) {
            return 0;
        }
        $stamp = strtotime((string) $row['processed_at']);
        return $stamp ? $stamp : 0;
    }

    protected function conversationPaused(int $conversationId): bool
    {
        if ($conversationId <= 0 || !$this->model->db()->fieldExists('meta_json', 'crm_communications')) {
            return false;
        }
        $row = $this->model->db()->table('crm_communications')->where('id', $conversationId)->get()->getRowArray();
        if (!$row || empty($row['meta_json'])) {
            return false;
        }
        $decoded = json_decode((string) $row['meta_json'], true);
        return is_array($decoded) && !empty($decoded['instagram']['automation_paused']);
    }

    protected function stampPaused(int $conversationId, bool $paused): void
    {
        if ($conversationId <= 0 || !$this->model->db()->fieldExists('meta_json', 'crm_communications')) {
            return;
        }
        $row = $this->model->db()->table('crm_communications')->where('id', $conversationId)->get()->getRowArray();
        if (!$row) {
            return;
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
        $decoded['instagram']['automation_paused'] = $paused ? 1 : 0;
        $this->model->db()->table('crm_communications')->where('id', $conversationId)->update(array(
            'meta_json' => json_encode($decoded),
        ));
    }

    /**
     * @param array<string,mixed> $connection
     */
    protected function logOutbound(array $connection, int $conversationId, string $customerId, string $text, string $providerId): void
    {
        if ($conversationId <= 0) {
            return;
        }
        try {
            $context = array(
                'company_id' => (int) ($connection['company_id'] ?? 0),
                'brand_id' => (int) ($connection['brand_id'] ?? 0),
                'factor_brand_id' => (string) ($connection['factor_brand_id'] ?? ''),
                'user_id' => 0,
                'is_admin' => true,
                'permissions' => array('communications.reply'),
                'access_scope' => 'company',
            );
            (new \App\Services\Crm\CrmCommunicationService())->addMessage($context, $conversationId, array(
                'direction' => 'Outbound',
                'body' => $text,
                'message_type' => 'Text',
                'channel' => 'instagram',
                'external_message_id' => $providerId,
                'sender_address' => (string) ($connection['external_account_id'] ?? ''),
                'automation' => 1,
            ), false);
        } catch (\Throwable $e) {
            unset($e, $customerId);
        }
    }

    protected function markEnquiry(int $conversationId): void
    {
        if ($conversationId <= 0 || !$this->model->db()->fieldExists('meta_json', 'crm_communications')) {
            return;
        }
        $row = $this->model->db()->table('crm_communications')->where('id', $conversationId)->get()->getRowArray();
        if (!$row) {
            return;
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
        $decoded['instagram']['auto_enquiry'] = 'review';
        $this->model->db()->table('crm_communications')->where('id', $conversationId)->update(array(
            'meta_json' => json_encode($decoded),
        ));
    }

    protected function finish(int $id, string $status, string $error, string $providerCode = ''): void
    {
        $update = array(
            'status' => $status,
            'last_error' => mb_substr($error, 0, 480),
            'updated_at' => date('Y-m-d H:i:s'),
            'processed_at' => $status === 'retrying' ? null : date('Y-m-d H:i:s'),
            'run_after' => $status === 'retrying' ? date('Y-m-d H:i:s', time() + 60) : date('Y-m-d H:i:s'),
        );
        if ($providerCode !== '') {
            $update['provider_code'] = mb_substr($providerCode, 0, 40);
        }
        $this->model->db()->table('crm_ig_automation_jobs')->where('id', $id)->update($update);
    }

    /**
     * @param array<string,mixed> $connection
     * @return array<string,mixed>|null
     */
    protected function settingForConnection(array $connection): ?array
    {
        if (!$this->model->tableExists('crm_ig_dm_settings')) {
            return null;
        }
        $row = $this->model->db()->table('crm_ig_dm_settings')
            ->where('company_id', (int) ($connection['company_id'] ?? 0))
            ->where('brand_id', (int) ($connection['brand_id'] ?? 0))
            ->where('connection_id', (int) ($connection['id'] ?? 0))
            ->orderBy('id', 'DESC')->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * @param array<string,mixed>|null $row
     * @return array<string,mixed>
     */
    protected function settingDto($row): array
    {
        if (!$row) {
            return array(
                'is_active' => false,
                'reply_text' => '',
                'frequency' => 'first',
                'cooldown_seconds' => 120,
                'interval_seconds' => 86400,
                'pause_on_handoff' => true,
                'create_enquiry' => false,
            );
        }
        return array(
            'is_active' => !empty($row['is_active']),
            'reply_text' => (string) ($row['reply_text'] ?? ''),
            'frequency' => (string) ($row['frequency'] ?? 'first'),
            'cooldown_seconds' => (int) ($row['cooldown_seconds'] ?? 120),
            'interval_seconds' => (int) ($row['interval_seconds'] ?? 86400),
            'pause_on_handoff' => !empty($row['pause_on_handoff']),
            'create_enquiry' => !empty($row['create_enquiry']),
        );
    }

    /**
     * @param array<string,mixed> $context
     * @return array<int,array<string,mixed>>
     */
    protected function activity(array $context): array
    {
        if (!$this->model->tableExists('crm_ig_automation_jobs')) {
            return array();
        }
        $b = $this->model->db()->table('crm_ig_automation_jobs');
        $this->model->applyTenant($b, $context);
        $rows = $b->orderBy('id', 'DESC')->limit(30)->get()->getResultArray();
        $labels = array(
            'pending' => 'Pending', 'queued' => 'Pending', 'processing' => 'Processing', 'running' => 'Processing',
            'sent' => 'Sent', 'done' => 'Sent', 'failed' => 'Failed', 'skipped' => 'Skipped',
            'blocked' => 'Blocked', 'retrying' => 'Retrying',
        );
        $out = array();
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            $out[] = array(
                'id' => (int) $row['id'],
                'action' => (string) ($row['action'] ?? ''),
                'status' => isset($labels[$status]) ? $labels[$status] : $status,
                'attempts' => (int) ($row['attempts'] ?? 0),
                'error' => (string) ($row['last_error'] ?? ''),
                'provider_code' => (string) ($row['provider_code'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'processed_at' => (string) ($row['processed_at'] ?? ''),
            );
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>|null
     */
    protected function connection(array $context): ?array
    {
        return (new SocialConnectionService())->find($context, 'instagram');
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
        throw new \RuntimeException('Only an owner or manager can change automatic replies.', 403);
    }
}
