<?php

namespace App\Services\Crm\Social;

use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesLeadService;

/**
 * Stored Instagram comments, owner-defined reply rules, and lead conversion.
 * PHP 7.4 compatible. Brand scope comes from the connected account, not a hardcoded id.
 */
class InstagramEngagementService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function ensureTables(): void
    {
        if ($this->model->tableExists('crm_ig_comments') && $this->model->tableExists('crm_ig_comment_rules') && $this->model->tableExists('crm_ig_automation_jobs')) {
            return;
        }
        $path = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'sales_crm' . DIRECTORY_SEPARATOR . 'migrations' . DIRECTORY_SEPARATOR . '20261127_instagram_engagement.sql';
        $sql = is_file($path) ? (string) file_get_contents($path) : '';
        if (!preg_match_all('/CREATE TABLE IF NOT EXISTS[\s\S]+?;/', $sql, $matches)) {
            throw new \RuntimeException('Instagram engagement tables are not available.');
        }
        foreach ($matches[0] as $statement) {
            $this->model->db()->query($statement);
        }
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $filters
     * @return array<string,mixed>
     */
    public function listComments(array $context, array $filters = array()): array
    {
        $this->ensureTables();
        $page = max(1, (int) ($filters['page'] ?? 1));
        $per = (int) ($filters['per_page'] ?? 25);
        if ($per < 1 || $per > 50) {
            $per = 25;
        }
        $b = $this->model->db()->table('crm_ig_comments');
        $this->model->applyTenant($b, $context);
        $this->applyCommentFilters($b, $filters);
        $total = (int) $b->countAllResults(false);
        $rows = $b->orderBy('commented_at', 'DESC')->orderBy('id', 'DESC')->limit($per, ($page - 1) * $per)->get()->getResultArray();
        $items = array();
        foreach ($rows as $row) {
            $items[] = $this->commentDto($row);
        }
        return array(
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $per,
            'counts' => $this->counts($context),
            'history_note' => 'Only comments returned by Instagram or received by the webhook are stored. One API page is not the full history.',
        );
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function sync(array $context, string $after = ''): array
    {
        $this->ensureTables();
        $pack = (new SocialConnectionService())->instagramSession($context, 'comments');
        $page = $pack['ig']->listMedia($pack['token'], $pack['ig_user_id'], 6, $after);
        $stored = 0;
        $withheld = array();
        foreach ($page['items'] as $media) {
            if (!is_array($media) || empty($media['id'])) {
                continue;
            }
            $read = $pack['ig']->readComments($pack['token'], (string) $media['id']);
            $items = isset($read['items']) && is_array($read['items']) ? $read['items'] : array();
            foreach ($items as $comment) {
                if ($this->upsertFromApi($context, $pack['row'], $media, $comment)) {
                    $stored++;
                }
            }
            $reported = isset($media['comments_count']) ? (int) $media['comments_count'] : null;
            if ($reported !== null && $reported > count($items)) {
                $withheld[] = array(
                    'media_id' => (string) $media['id'],
                    'reported' => $reported,
                    'returned' => count($items),
                );
            }
        }
        $this->processJobs($context, 3);
        return array(
            'stored' => $stored,
            'after' => (string) ($page['after'] ?? ''),
            'partial' => $withheld,
            'note' => $withheld
                ? 'Instagram reported more comments than this page returned. Run Sync Comments again for the next posts, or wait for the webhook.'
                : 'This sync stored the comments Instagram returned on this page.',
        );
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $connection
     * @param array<string,mixed> $item
     */
    public function ingestWebhookComment(array $context, array $connection, array $item): void
    {
        $this->ensureTables();
        (new InstagramAutoReplyService())->ensureSchema();
        $context = $this->contextFromConnection($context, $connection);
        $commentId = trim((string) ($item['comment_id'] ?? ($item['id'] ?? '')));
        if ($commentId === '') {
            return;
        }
        $own = $this->isOwn($connection, (string) ($item['username'] ?? ''), (string) ($item['from_id'] ?? ''));
        $already = $this->model->db()->table('crm_ig_comments')
            ->where('connection_id', (int) ($connection['id'] ?? 0))
            ->where('provider_comment_id', $commentId)
            ->countAllResults();
        $row = $this->saveComment($context, $connection, array(
            'provider_comment_id' => $commentId,
            'parent_comment_id' => (string) ($item['parent_id'] ?? ''),
            'media_id' => (string) ($item['media_id'] ?? ''),
            'username' => (string) ($item['username'] ?? ''),
            'from_id' => (string) ($item['from_id'] ?? ''),
            'body' => (string) ($item['text'] ?? ''),
            'commented_at' => date('Y-m-d H:i:s'),
            'is_own' => $own ? 1 : 0,
            'ingest_source' => 'webhook',
        ));
        $eligible = $row && !$own && (($row['ingest_source'] ?? 'webhook') === 'webhook');
        $waiting = $eligible && (string) ($row['automation_status'] ?? 'none') === 'none' && (string) ($row['reply_status'] ?? 'none') === 'none';
        if ($eligible && ($already < 1 || $waiting)) {
            $this->enqueueMatches($context, $connection, $row);
        }
        $this->processJobs($context, 2);
    }

    /**
     * @param array<string,mixed> $context
     * @return array<int,array<string,mixed>>
     */
    public function listRules(array $context): array
    {
        $this->ensureTables();
        $b = $this->model->db()->table('crm_ig_comment_rules');
        $this->model->applyTenant($b, $context);
        $rows = $b->orderBy('id', 'DESC')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->ruleDto($row);
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function saveRule(array $context, array $payload): array
    {
        $this->ensureTables();
        $connection = $this->connection($context);
        $id = (int) ($payload['id'] ?? 0);
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Rule name is required.');
        }
        $trigger = (string) ($payload['trigger_type'] ?? 'keywords');
        if (!in_array($trigger, array('any', 'keywords', 'exact'), true)) {
            $trigger = 'keywords';
        }
        $scope = (string) ($payload['scope'] ?? 'all');
        if (!in_array($scope, array('all', 'posts', 'campaign'), true)) {
            $scope = 'all';
        }
        $data = array(
            'name' => mb_substr($name, 0, 160),
            'connection_id' => (int) $connection['id'],
            'scope' => $scope,
            'media_ids' => $this->cleanIdList((string) ($payload['media_ids'] ?? '')),
            'campaign_id' => (int) ($payload['campaign_id'] ?? 0) ?: null,
            'trigger_type' => $trigger,
            'keywords' => $this->cleanPhrases((string) ($payload['keywords'] ?? '')),
            'match_mode' => ((string) ($payload['match_mode'] ?? 'any')) === 'all' ? 'all' : 'any',
            'public_reply_enabled' => !empty($payload['public_reply_enabled']) ? 1 : 0,
            'public_reply_text' => trim((string) ($payload['public_reply_text'] ?? '')),
            'private_reply_enabled' => !empty($payload['private_reply_enabled']) ? 1 : 0,
            'private_reply_text' => trim((string) ($payload['private_reply_text'] ?? '')),
            'create_enquiry' => !empty($payload['create_enquiry']) ? 1 : 0,
            'create_lead' => !empty($payload['create_lead']) ? 1 : 0,
            'assign_user_id' => (int) ($payload['assign_user_id'] ?? 0) ?: null,
            'is_active' => !empty($payload['is_active']) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($trigger !== 'any' && $data['keywords'] === '') {
            throw new \InvalidArgumentException('Enter at least one word or phrase, or choose Any Comment.');
        }
        if ($id > 0) {
            $existing = $this->ruleRow($context, $id);
            $this->model->db()->table('crm_ig_comment_rules')->where('id', (int) $existing['id'])->update($data);
            return $this->ruleDto($this->ruleRow($context, $id));
        }
        $data['company_id'] = (int) ($connection['company_id'] ?? 0);
        $data['brand_id'] = (int) ($connection['brand_id'] ?? 0);
        $data['factor_brand_id'] = $this->model->factorBrandId(array(
            'company_id' => (int) $data['company_id'],
            'brand_id' => (int) $data['brand_id'],
        ));
        $data['created_at'] = date('Y-m-d H:i:s');
        if (empty($payload['enable_now'])) {
            $data['is_active'] = 0;
        }
        $this->model->db()->table('crm_ig_comment_rules')->insert($data);
        return $this->ruleDto($this->ruleRow($context, (int) $this->model->db()->insertID()));
    }

    /**
     * @param array<string,mixed> $context
     */
    public function setRuleActive(array $context, int $id, bool $active): array
    {
        $row = $this->ruleRow($context, $id);
        $this->model->db()->table('crm_ig_comment_rules')->where('id', (int) $row['id'])->update(array(
            'is_active' => $active ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return $this->ruleDto($this->ruleRow($context, $id));
    }

    /**
     * @param array<string,mixed> $context
     */
    public function duplicateRule(array $context, int $id): array
    {
        $row = $this->ruleRow($context, $id);
        unset($row['id'], $row['created_at'], $row['updated_at'], $row['deleted_at']);
        $row['name'] = mb_substr('Copy of ' . $row['name'], 0, 160);
        $row['is_active'] = 0;
        $row['created_at'] = date('Y-m-d H:i:s');
        $row['updated_at'] = $row['created_at'];
        $this->model->db()->table('crm_ig_comment_rules')->insert($row);
        return $this->ruleDto($this->ruleRow($context, (int) $this->model->db()->insertID()));
    }

    /**
     * @param array<string,mixed> $context
     */
    public function deleteRule(array $context, int $id): array
    {
        $row = $this->ruleRow($context, $id);
        $this->model->db()->table('crm_ig_comment_rules')->where('id', (int) $row['id'])->update(array(
            'deleted_at' => date('Y-m-d H:i:s'),
            'is_active' => 0,
        ));
        return array('ok' => true);
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function convertComment(array $context, int $id, array $payload): array
    {
        $comment = $this->commentRow($context, $id);
        if (!empty($comment['lead_id'])) {
            return array('already_linked' => true, 'lead_id' => (int) $comment['lead_id'], 'comment' => $this->commentDto($comment));
        }
        $linkId = (int) ($payload['link_lead_id'] ?? 0);
        if ($linkId > 0) {
            return $this->linkCommentLead($context, $comment, $linkId);
        }
        $matches = $this->leadMatches($context, (string) $comment['username']);
        if ($matches && !empty($payload['auto'])) {
            return $this->linkCommentLead($context, $comment, (int) $matches[0]['id']);
        }
        if ($matches && empty($payload['confirm_new'])) {
            return array('needs_review' => true, 'matches' => $matches, 'comment' => $this->commentDto($comment));
        }
        $phone = trim((string) ($payload['phone'] ?? ''));
        $email = trim((string) ($payload['email'] ?? ''));
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            $name = $this->displayName((string) $comment['username']);
        }
        $lead = (new SalesLeadService())->create($context, array(
            'origin_module' => 'crm',
            'from_social' => 1,
            'company' => $name,
            'contact' => $name,
            'email' => $email,
            'phone' => $phone,
            'source' => 'Instagram Comment',
            'product_interest' => trim((string) ($payload['interest'] ?? $comment['body'] ?? '')),
            'owner_user_id' => (int) ($payload['assign_user_id'] ?? $comment['assigned_user_id'] ?? 0),
            'notes' => 'Instagram comment on post ' . (string) $comment['media_id'],
        ));
        $leadId = (int) ($lead['numeric_id'] ?? $lead['id'] ?? 0);
        $this->model->db()->table('crm_ig_comments')->where('id', (int) $comment['id'])->update(array(
            'lead_id' => $leadId,
            'enquiry_status' => 'converted',
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return array('already_linked' => false, 'lead_id' => $leadId, 'lead' => $lead, 'comment' => $this->commentDto($this->commentRow($context, $id)));
    }

    /**
     * @param array<string,mixed> $context
     */
    public function assignComment(array $context, int $id, int $userId): array
    {
        $comment = $this->commentRow($context, $id);
        $this->model->db()->table('crm_ig_comments')->where('id', (int) $comment['id'])->update(array(
            'assigned_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return $this->commentDto($this->commentRow($context, $id));
    }

    /**
     * @param array<string,mixed> $context
     */
    public function processJobs(array $context, int $limit = 3): int
    {
        unset($context);
        $result = (new InstagramAutoReplyService())->workPending($limit);
        return (int) ($result['processed'] ?? 0);
    }

    /**
     * Run one job that the worker has already claimed.
     *
     * @param array<string,mixed> $job
     */
    public function runClaimedJob(array $job): void
    {
        $this->runJob(array(), $job);
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $connection
     * @param array<string,mixed> $media
     * @param array<string,mixed> $comment
     */
    protected function upsertFromApi(array $context, array $connection, array $media, array $comment): bool
    {
        $id = trim((string) ($comment['id'] ?? ''));
        if ($id === '') {
            return false;
        }
        $when = trim((string) ($comment['timestamp'] ?? ''));
        $stamp = $when !== '' ? strtotime($when) : false;
        $this->saveComment($context, $connection, array(
            'provider_comment_id' => $id,
            'parent_comment_id' => (string) ($comment['parent_id'] ?? ''),
            'media_id' => (string) ($media['id'] ?? ''),
            'caption' => mb_substr((string) ($media['caption'] ?? ''), 0, 500),
            'thumbnail_url' => mb_substr((string) ($media['thumbnail_url'] ?? ($media['media_url'] ?? '')), 0, 500),
            'permalink' => mb_substr((string) ($media['permalink'] ?? ''), 0, 500),
            'username' => (string) ($comment['username'] ?? ''),
            'from_id' => (string) ($comment['from_id'] ?? ''),
            'body' => (string) ($comment['text'] ?? ''),
            'commented_at' => $stamp ? date('Y-m-d H:i:s', $stamp) : date('Y-m-d H:i:s'),
            'is_own' => $this->isOwn($connection, (string) ($comment['username'] ?? ''), (string) ($comment['from_id'] ?? '')) ? 1 : 0,
            'ingest_source' => 'sync',
        ));
        return true;
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $connection
     * @param array<string,mixed> $data
     * @return array<string,mixed>|null
     */
    protected function saveComment(array $context, array $connection, array $data)
    {
        unset($context);
        $commentId = trim((string) ($data['provider_comment_id'] ?? ''));
        $connectionId = (int) ($connection['id'] ?? 0);
        if ($commentId === '' || $connectionId <= 0) {
            return null;
        }
        $existing = $this->model->db()->table('crm_ig_comments')
            ->where('connection_id', $connectionId)
            ->where('provider_comment_id', $commentId)
            ->get()->getRowArray();
        $now = date('Y-m-d H:i:s');
        $save = array(
            'parent_comment_id' => mb_substr((string) ($data['parent_comment_id'] ?? ''), 0, 64),
            'media_id' => mb_substr((string) ($data['media_id'] ?? ($existing['media_id'] ?? '')), 0, 64),
            'username' => mb_substr(ltrim((string) ($data['username'] ?? ''), '@'), 0, 160),
            'from_id' => mb_substr((string) ($data['from_id'] ?? ''), 0, 64),
            'body' => (string) ($data['body'] ?? ''),
            'is_own' => !empty($data['is_own']) ? 1 : 0,
            'updated_at' => $now,
        );
        if (!empty($data['caption'])) {
            $save['caption'] = $data['caption'];
        }
        if (!empty($data['thumbnail_url']) && stripos((string) $data['thumbnail_url'], 'https://') === 0) {
            $save['thumbnail_url'] = $data['thumbnail_url'];
        }
        if (!empty($data['permalink']) && stripos((string) $data['permalink'], 'https://') === 0) {
            $save['permalink'] = $data['permalink'];
        }
        if (!empty($data['commented_at'])) {
            $save['commented_at'] = $data['commented_at'];
        }
        if ($existing) {
            if ((string) ($existing['body'] ?? '') !== '' && $save['body'] === '') {
                unset($save['body']);
            }
            $this->model->db()->table('crm_ig_comments')->where('id', (int) $existing['id'])->update($save);
            return $this->model->db()->table('crm_ig_comments')->where('id', (int) $existing['id'])->get()->getRowArray();
        }
        $save['company_id'] = (int) ($connection['company_id'] ?? 0);
        $save['brand_id'] = (int) ($connection['brand_id'] ?? 0);
        $save['factor_brand_id'] = $this->model->factorBrandId(array(
            'company_id' => (int) $save['company_id'],
            'brand_id' => (int) $save['brand_id'],
        ));
        $save['connection_id'] = $connectionId;
        $save['provider_comment_id'] = mb_substr($commentId, 0, 64);
        $save['enquiry_status'] = 'new';
        $save['reply_status'] = 'none';
        $save['private_reply_status'] = 'not_sent';
        $save['automation_status'] = 'none';
        $save['created_at'] = $now;
        if ($this->model->db()->fieldExists('ingest_source', 'crm_ig_comments')) {
            $save['ingest_source'] = (string) ($data['ingest_source'] ?? 'webhook') === 'sync' ? 'sync' : 'webhook';
        }
        $this->model->db()->table('crm_ig_comments')->insert($save);
        return $this->model->db()->table('crm_ig_comments')->where('id', (int) $this->model->db()->insertID())->get()->getRowArray();
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $connection
     * @param array<string,mixed> $comment
     */
    protected function enqueueMatches(array $context, array $connection, array $comment, string $sourceKind = 'comment'): void
    {
        $rules = $this->activeRules($context, (int) ($connection['id'] ?? 0));
        $text = $this->normalize((string) ($comment['body'] ?? ''));
        $matched = null;
        $actions = array();
        foreach ($rules as $rule) {
            if (!$this->ruleMatches($rule, $comment, $text)) {
                continue;
            }
            if ($matched === null) {
                $matched = $rule;
            }
            foreach (array('public_reply', 'private_reply', 'enquiry', 'lead') as $action) {
                if (isset($actions[$action]) || !$this->ruleWants($rule, $action)) {
                    continue;
                }
                $actions[$action] = (int) $rule['id'];
            }
        }
        if ($matched) {
            $this->model->db()->table('crm_ig_comments')->where('id', (int) $comment['id'])->update(array(
                'matched_rule_id' => (int) $matched['id'],
                'automation_status' => 'queued',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
        $connectionId = (int) ($connection['id'] ?? ($comment['connection_id'] ?? 0));
        $providerId = (string) ($comment['provider_comment_id'] ?? '');
        foreach ($actions as $action => $ruleId) {
            $legacy = (int) $comment['id'] . ':' . $action;
            $key = 'c:' . substr(hash('sha256', $connectionId . '|' . $providerId . '|' . $action), 0, 40);
            $exists = $this->model->db()->table('crm_ig_automation_jobs')->where('idempotency_key', $key)->countAllResults();
            if ($exists < 1) {
                $exists = $this->model->db()->table('crm_ig_automation_jobs')->where('idempotency_key', $legacy)->countAllResults();
            }
            if ($exists > 0) {
                if ($sourceKind === 'comment_saved') {
                    $this->model->db()->table('crm_ig_automation_jobs')
                        ->where('comment_row_id', (int) $comment['id'])
                        ->where('action', $action)
                        ->where('status', 'skipped')
                        ->update(array(
                            'status' => 'pending',
                            'run_after' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ));
                }
                continue;
            }
            $insert = array(
                'company_id' => (int) ($comment['company_id'] ?? 0),
                'brand_id' => (int) ($comment['brand_id'] ?? 0),
                'factor_brand_id' => (string) ($comment['factor_brand_id'] ?? ''),
                'comment_row_id' => (int) $comment['id'],
                'rule_id' => $ruleId,
                'action' => $action,
                'idempotency_key' => $key,
                'status' => 'pending',
                'attempts' => 0,
                'run_after' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
            );
            if ($this->model->db()->fieldExists('connection_id', 'crm_ig_automation_jobs')) {
                $insert['connection_id'] = $connectionId;
            }
            if ($this->model->db()->fieldExists('source_kind', 'crm_ig_automation_jobs')) {
                $insert['source_kind'] = $sourceKind === 'comment_saved' ? 'comment_saved' : 'comment';
                $insert['source_event_id'] = mb_substr($providerId, 0, 80);
            }
            $this->model->db()->table('crm_ig_automation_jobs')->insert($insert);
        }
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $job
     */
    protected function runJob(array $context, array $job): void
    {
        $id = (int) $job['id'];
        $attempts = (int) ($job['attempts'] ?? 0);
        try {
            $comment = $this->model->db()->table('crm_ig_comments')->where('id', (int) $job['comment_row_id'])->get()->getRowArray();
            $rule = $this->model->db()->table('crm_ig_comment_rules')->where('id', (int) $job['rule_id'])->get()->getRowArray();
            if ($comment) {
                $context = $this->contextFromConnection($context, $comment);
            }
            if (!$comment || !$rule || !empty($rule['deleted_at']) || empty($rule['is_active']) || !empty($comment['is_own'])) {
                $this->finishJob($id, 'skipped', 'Rule is off, or the comment is from the business account.');
                return;
            }
            if ((string) ($comment['ingest_source'] ?? '') === 'sync' && (string) ($job['source_kind'] ?? 'comment') !== 'comment_saved') {
                $this->finishJob($id, 'skipped', 'Saved comments are not answered unless an owner confirms that review.');
                return;
            }
            $action = (string) $job['action'];
            if ($action === 'public_reply' && (string) ($comment['reply_status'] ?? '') === 'public') {
                $this->finishJob($id, 'sent', 'Instagram already has this public reply.');
                return;
            }
            if ($action === 'private_reply' && (string) ($comment['private_reply_status'] ?? '') === 'sent') {
                $this->finishJob($id, 'sent', 'The private reply was already sent.');
                return;
            }
            if ($action === 'public_reply') {
                $this->sendPublic($context, $comment, $rule);
            } elseif ($action === 'private_reply') {
                $this->sendPrivate($context, $comment, $rule);
            } elseif ($action === 'enquiry') {
                $this->markEnquiry($comment);
            } elseif ($action === 'lead') {
                $context['_instagram_rule_lead'] = 1;
                $this->convertComment($context, (int) $comment['id'], array(
                    'auto' => 1,
                    'assign_user_id' => (int) ($rule['assign_user_id'] ?? 0),
                    'interest' => (string) ($comment['body'] ?? ''),
                ));
            }
            $this->finishJob($id, 'sent', '');
            $this->model->db()->table('crm_ig_comments')->where('id', (int) $comment['id'])->update(array(
                'automation_status' => 'done',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            $blocked = (bool) preg_match('/permission|not eligible|window|outside|only one|already/i', $message);
            $status = $blocked ? 'blocked' : ($attempts >= 3 ? 'failed' : 'retrying');
            $code = 0;
            if (preg_match('/\(#(\d+)\)/', $message, $match)) {
                $code = (int) $match[1];
            }
            $update = array(
                'status' => $status,
                'last_error' => mb_substr($message, 0, 480),
                'run_after' => date('Y-m-d H:i:s', time() + (30 * max(1, $attempts))),
                'updated_at' => date('Y-m-d H:i:s'),
            );
            if ($this->model->db()->fieldExists('provider_code', 'crm_ig_automation_jobs') && $code > 0) {
                $update['provider_code'] = (string) $code;
            }
            $this->model->db()->table('crm_ig_automation_jobs')->where('id', $id)->update($update);
            if ($status === 'failed') {
                $this->model->db()->table('crm_ig_comments')->where('id', (int) ($job['comment_row_id'] ?? 0))->update(array(
                    'automation_status' => 'failed',
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $comment
     * @param array<string,mixed> $rule
     */
    protected function sendPublic(array $context, array $comment, array $rule): void
    {
        $text = trim((string) ($rule['public_reply_text'] ?? ''));
        if ($text === '') {
            throw new \InvalidArgumentException('The public reply text is empty.');
        }
        if ($this->mentionsDm($text)) {
            $private = (string) ($comment['private_reply_status'] ?? '');
            if ($private !== 'sent') {
                throw new \RuntimeException('The public reply mentions a direct message, and the private reply has not succeeded.');
            }
        }
        $pack = (new SocialConnectionService())->instagramSession($context, 'reply');
        $sent = $pack['ig']->replyComment($pack['token'], (string) $comment['provider_comment_id'], $text);
        $this->model->db()->table('crm_ig_comments')->where('id', (int) $comment['id'])->update(array(
            'reply_status' => 'public',
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        unset($sent);
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $comment
     * @param array<string,mixed> $rule
     */
    protected function sendPrivate(array $context, array $comment, array $rule): void
    {
        $text = trim((string) ($rule['private_reply_text'] ?? ''));
        if ($text === '') {
            throw new \InvalidArgumentException('The private reply text is empty.');
        }
        $pack = (new SocialConnectionService())->instagramSession($context, 'message');
        $sent = $pack['ig']->privateReplyToComment($pack['token'], $pack['ig_user_id'], (string) $comment['provider_comment_id'], $text);
        if (empty($sent['ok'])) {
            $this->model->db()->table('crm_ig_comments')->where('id', (int) $comment['id'])->update(array(
                'private_reply_status' => 'failed',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            throw new \RuntimeException((string) ($sent['error'] ?? 'Instagram did not accept the private reply.'));
        }
        $this->model->db()->table('crm_ig_comments')->where('id', (int) $comment['id'])->update(array(
            'private_reply_status' => 'sent',
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    /**
     * @param array<string,mixed> $comment
     */
    protected function markEnquiry(array $comment): void
    {
        if ((string) ($comment['enquiry_status'] ?? '') === 'converted') {
            return;
        }
        $this->model->db()->table('crm_ig_comments')->where('id', (int) $comment['id'])->update(array(
            'enquiry_status' => 'review',
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    /**
     * @param array<string,mixed> $rule
     * @param array<string,mixed> $comment
     */
    protected function ruleMatches(array $rule, array $comment, string $text): bool
    {
        $scope = (string) ($rule['scope'] ?? 'all');
        if ($scope === 'posts') {
            $ids = array_filter(array_map('trim', explode(',', (string) ($rule['media_ids'] ?? ''))));
            if (!in_array((string) $comment['media_id'], $ids, true)) {
                return false;
            }
        }
        if ($scope === 'campaign' && (int) ($rule['campaign_id'] ?? 0) > 0) {
            if (!$this->model->tableExists('crm_campaign_channels')) {
                return false;
            }
            $linked = $this->model->db()->table('crm_campaign_channels')
                ->where('campaign_id', (int) $rule['campaign_id'])
                ->where('provider_key', 'instagram')
                ->where('external_post_id', (string) $comment['media_id'])
                ->countAllResults();
            if ($linked < 1) {
                return false;
            }
        }
        $type = (string) ($rule['trigger_type'] ?? 'keywords');
        if ($type === 'any') {
            return true;
        }
        $phrases = array_filter(array_map(array($this, 'normalize'), preg_split('/\r\n|\r|\n/', (string) ($rule['keywords'] ?? ''))));
        if (!$phrases) {
            return false;
        }
        if ($type === 'exact') {
            foreach ($phrases as $phrase) {
                if ($text === $phrase) {
                    return true;
                }
            }
            return false;
        }
        $hits = 0;
        foreach ($phrases as $phrase) {
            if ($phrase !== '' && strpos($text, $phrase) !== false) {
                $hits++;
            }
        }
        if ((string) ($rule['match_mode'] ?? 'any') === 'all') {
            return $hits === count($phrases);
        }
        return $hits > 0;
    }

    /**
     * @param array<string,mixed> $rule
     */
    protected function ruleWants(array $rule, string $action): bool
    {
        if ($action === 'public_reply') {
            return !empty($rule['public_reply_enabled']);
        }
        if ($action === 'private_reply') {
            return !empty($rule['private_reply_enabled']);
        }
        if ($action === 'enquiry') {
            return !empty($rule['create_enquiry']);
        }
        if ($action === 'lead') {
            return !empty($rule['create_lead']);
        }
        return false;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<int,array<string,mixed>>
     */
    protected function activeRules(array $context, int $connectionId): array
    {
        $companyId = (int) ($context['company_id'] ?? 0);
        $brandId = (int) ($context['brand_id'] ?? 0);
        if ($companyId <= 0 || $brandId <= 0) {
            return array();
        }
        $b = $this->model->db()->table('crm_ig_comment_rules');
        $b->where('company_id', $companyId)->where('brand_id', $brandId)->where('is_active', 1);
        if ($this->model->db()->fieldExists('deleted_at', 'crm_ig_comment_rules')) {
            $b->where('deleted_at', null);
        }
        $rows = $b->orderBy('id', 'ASC')->get()->getResultArray();
        $exact = array();
        $sameAccount = array();
        $accountId = '';
        if ($connectionId > 0) {
            $connection = $this->model->db()->table('crm_social_connections')->where('id', $connectionId)->get()->getRowArray();
            $accountId = trim((string) ($connection['external_account_id'] ?? ''));
        }
        foreach ($rows as $row) {
            $ruleConnection = (int) ($row['connection_id'] ?? 0);
            if ($ruleConnection === $connectionId) {
                $exact[] = $row;
                continue;
            }
            if ($accountId === '' || $ruleConnection <= 0) {
                continue;
            }
            $other = $this->model->db()->table('crm_social_connections')->where('id', $ruleConnection)->get()->getRowArray();
            if ($other && trim((string) ($other['external_account_id'] ?? '')) === $accountId) {
                $sameAccount[] = $row;
            }
        }
        if ($exact) {
            return $exact;
        }
        if ($sameAccount) {
            return $sameAccount;
        }
        return count($rows) === 1 ? $rows : array();
    }

    /**
     * @param array<string,mixed> $connection
     */
    protected function isOwn(array $connection, string $username, string $fromId = ''): bool
    {
        $fromId = trim($fromId);
        $accountId = trim((string) ($connection['external_account_id'] ?? ''));
        if ($fromId !== '' && $accountId !== '' && $fromId === $accountId) {
            return true;
        }
        $username = strtolower(ltrim(trim($username), '@'));
        $own = strtolower(ltrim(trim((string) ($connection['account_username'] ?? '')), '@'));
        return $username !== '' && $own !== '' && $username === $own;
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $connection
     * @return array<string,mixed>
     */
    protected function contextFromConnection(array $context, array $connection): array
    {
        $context['company_id'] = (int) ($connection['company_id'] ?? ($context['company_id'] ?? 0));
        $context['brand_id'] = (int) ($connection['brand_id'] ?? ($context['brand_id'] ?? 0));
        $brand = trim((string) ($connection['factor_brand_id'] ?? ''));
        if ($brand === '') {
            $brand = $this->model->factorBrandId($context);
        }
        if ($brand !== '') {
            $context['factor_brand_id'] = $brand;
        }
        return $context;
    }

    protected function normalize(string $text): string
    {
        $text = strtolower(trim(preg_replace('/\s+/', ' ', $text)));
        return $text;
    }

    protected function mentionsDm(string $text): bool
    {
        return (bool) preg_match('/check your (dm|dms|message|messages|inbox)/i', $text);
    }

    protected function finishJob(int $id, string $status, string $error): void
    {
        $update = array(
            'status' => $status,
            'last_error' => mb_substr($error, 0, 480),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($this->model->db()->fieldExists('processed_at', 'crm_ig_automation_jobs')) {
            $update['processed_at'] = date('Y-m-d H:i:s');
        }
        $this->model->db()->table('crm_ig_automation_jobs')->where('id', $id)->update($update);
    }

    /**
     * Answer comments that were imported before a rule existed. Requires an explicit confirm.
     *
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function queueSavedComments(array $context, $confirm): array
    {
        if (empty($confirm)) {
            throw new \InvalidArgumentException('Confirm before automatic replies are queued for comments already saved.');
        }
        $this->ensureTables();
        (new InstagramAutoReplyService())->ensureSchema();
        $connection = $this->connection($context);
        $b = $this->model->db()->table('crm_ig_comments');
        $this->model->applyTenant($b, $context);
        $b->where('connection_id', (int) $connection['id'])->where('is_own', 0)->where('reply_status', 'none');
        if ($this->model->db()->fieldExists('ingest_source', 'crm_ig_comments')) {
            $b->where('ingest_source', 'sync');
        }
        $rows = $b->orderBy('id', 'ASC')->limit(25)->get()->getResultArray();
        $queued = 0;
        foreach ($rows as $row) {
            $this->enqueueMatches($context, $connection, $row, 'comment_saved');
            $queued++;
        }
        $this->processJobs($context, 3);
        return array('queued' => $queued, 'note' => 'Only saved comments that have not been answered are queued. New comments are handled on their own.');
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    protected function connection(array $context): array
    {
        $row = (new SocialConnectionService())->find($context, 'instagram');
        if (!$row) {
            throw new \RuntimeException('Connect Instagram before saving a comment rule.', 403);
        }
        return $row;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    protected function commentRow(array $context, int $id): array
    {
        $b = $this->model->db()->table('crm_ig_comments');
        $this->model->applyTenant($b, $context);
        $row = $b->where('id', $id)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Comment not found.');
        }
        return $row;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    protected function ruleRow(array $context, int $id): array
    {
        $b = $this->model->db()->table('crm_ig_comment_rules');
        $this->model->applyTenant($b, $context);
        $row = $b->where('id', $id)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Comment rule not found.');
        }
        return $row;
    }

    /**
     * @param object $builder
     * @param array<string,mixed> $filters
     */
    protected function applyCommentFilters($builder, array $filters): void
    {
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $builder->groupStart()->like('username', $q)->orLike('body', $q)->orLike('caption', $q)->groupEnd();
        }
        if (!empty($filters['media_id'])) {
            $builder->where('media_id', (string) $filters['media_id']);
        }
        if (!empty($filters['username'])) {
            $builder->like('username', ltrim((string) $filters['username'], '@'));
        }
        $status = (string) ($filters['status'] ?? '');
        if ($status === 'unreplied') {
            $builder->where('reply_status', 'none')->where('is_own', 0);
        } elseif ($status === 'replied') {
            $builder->where('reply_status', 'public');
        } elseif ($status === 'converted') {
            $builder->where('enquiry_status', 'converted');
        } elseif ($status === 'unconverted') {
            $builder->where('enquiry_status !=', 'converted');
        } elseif ($status === 'matched') {
            $builder->where('matched_rule_id >', 0);
        } elseif ($status === 'new') {
            $builder->where('enquiry_status', 'new')->where('is_own', 0);
        }
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,int>
     */
    protected function counts(array $context): array
    {
        $count = function ($where) use ($context) {
            $b = $this->model->db()->table('crm_ig_comments');
            $this->model->applyTenant($b, $context);
            foreach ($where as $key => $value) {
                $b->where($key, $value);
            }
            return (int) $b->countAllResults();
        };
        return array(
            'total' => $count(array()),
            'new' => $count(array('enquiry_status' => 'new', 'is_own' => 0)),
            'unreplied' => $count(array('reply_status' => 'none', 'is_own' => 0)),
            'matched' => (function () use ($context) {
                $b = $this->model->db()->table('crm_ig_comments');
                $this->model->applyTenant($b, $context);
                return (int) $b->where('matched_rule_id >', 0)->countAllResults();
            })(),
            'enquiries' => $count(array('enquiry_status' => 'review')),
            'converted' => $count(array('enquiry_status' => 'converted')),
        );
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    protected function commentDto(array $row): array
    {
        $username = trim((string) ($row['username'] ?? ''));
        return array(
            'id' => (int) $row['id'],
            'comment_id' => (string) $row['provider_comment_id'],
            'parent_id' => (string) ($row['parent_comment_id'] ?? ''),
            'media_id' => (string) ($row['media_id'] ?? ''),
            'caption' => (string) ($row['caption'] ?? ''),
            'thumbnail_url' => (string) ($row['thumbnail_url'] ?? ''),
            'permalink' => (string) ($row['permalink'] ?? ''),
            'username' => $username !== '' ? ('@' . ltrim($username, '@')) : 'Instagram user',
            'text' => (string) ($row['body'] ?? ''),
            'commented_at' => (string) ($row['commented_at'] ?? ''),
            'is_own' => !empty($row['is_own']),
            'reply_status' => (string) ($row['reply_status'] ?? 'none'),
            'private_reply_status' => (string) ($row['private_reply_status'] ?? 'not_sent'),
            'automation_status' => (string) ($row['automation_status'] ?? 'none'),
            'enquiry_status' => (string) ($row['enquiry_status'] ?? 'new'),
            'lead_id' => (int) ($row['lead_id'] ?? 0) ?: null,
            'assigned_user_id' => (int) ($row['assigned_user_id'] ?? 0) ?: null,
        );
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    protected function ruleDto(array $row): array
    {
        return array(
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'scope' => (string) $row['scope'],
            'media_ids' => (string) ($row['media_ids'] ?? ''),
            'campaign_id' => (int) ($row['campaign_id'] ?? 0) ?: null,
            'trigger_type' => (string) $row['trigger_type'],
            'keywords' => (string) ($row['keywords'] ?? ''),
            'match_mode' => (string) $row['match_mode'],
            'public_reply_enabled' => !empty($row['public_reply_enabled']),
            'public_reply_text' => (string) ($row['public_reply_text'] ?? ''),
            'private_reply_enabled' => !empty($row['private_reply_enabled']),
            'private_reply_text' => (string) ($row['private_reply_text'] ?? ''),
            'create_enquiry' => !empty($row['create_enquiry']),
            'create_lead' => !empty($row['create_lead']),
            'assign_user_id' => (int) ($row['assign_user_id'] ?? 0) ?: null,
            'is_active' => !empty($row['is_active']),
        );
    }

    /**
     * @param array<string,mixed> $context
     * @return array<int,array<string,mixed>>
     */
    protected function leadMatches(array $context, string $username): array
    {
        $username = strtolower(ltrim(trim($username), '@'));
        if ($username === '' || !$this->model->tableExists('sales_leads')) {
            return array();
        }
        $b = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($b, $context);
        $rows = $b->groupStart()
            ->like('name', $username)
            ->orLike('company_name', $username)
            ->groupEnd()
            ->where('deleted_at', null)
            ->limit(5)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'id' => (int) $row['id'],
                'name' => (string) ($row['name'] ?? ''),
                'lead_no' => (string) ($row['lead_no'] ?? ''),
                'source' => (string) ($row['source'] ?? ''),
            );
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $comment
     * @return array<string,mixed>
     */
    protected function linkCommentLead(array $context, array $comment, int $leadId): array
    {
        $lead = (new SalesLeadService())->get($context, $leadId);
        $this->model->db()->table('crm_ig_comments')->where('id', (int) $comment['id'])->update(array(
            'lead_id' => $leadId,
            'enquiry_status' => 'linked',
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return array(
            'already_linked' => true,
            'lead_id' => $leadId,
            'lead' => $lead,
            'comment' => $this->commentDto($this->commentRow($context, (int) $comment['id'])),
        );
    }

    protected function displayName(string $username): string
    {
        $username = ltrim(trim($username), '@');
        return $username !== '' ? ('@' . $username) : 'Instagram user';
    }

    protected function cleanPhrases(string $raw): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $raw);
        $out = array();
        foreach ($lines as $line) {
            $line = trim(preg_replace('/\s+/', ' ', (string) $line));
            if ($line !== '') {
                $out[] = mb_substr($line, 0, 120);
            }
        }
        return implode("\n", $out);
    }

    protected function cleanIdList(string $raw): string
    {
        $parts = preg_split('/[\s,]+/', $raw);
        $out = array();
        foreach ($parts as $part) {
            $part = preg_replace('/\D+/', '', (string) $part);
            if ($part !== '') {
                $out[] = $part;
            }
        }
        return implode(',', array_slice(array_unique($out), 0, 50));
    }
}
