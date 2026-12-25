<?php

namespace App\Models\ProjectManagement;

use Config\ERP_Database;
use App\Models\ERP\ERPBaseModel;
use App\Models\ProjectManagement\ProjectManagementNotificationModel;
use App\Services\ProjectManagement\ProjectManagementNotificationService;
use mysqli;

/**
 * PMS messaging domain model.
 *
 * Phase 14D1 deliberately keeps messaging focused on:
 * - ERP-backed direct messages
 * - PMS Team channels
 * - PMS Project channels
 * - replies, mentions, attachments and read state
 *
 * Phase 14D2 adds canonical PMS context cards through a separate context model/service.
 * PHP 7.4 compatible.
 */
class ProjectManagementMessagingModel extends ProjectManagementBaseModel
{
    /** Dispatch attempts after which a stale-locked row is parked instead of reclaimed. */
    const MAX_DISPATCH_ATTEMPTS = 3;

    /** @var bool|null */
    private $messagingSchemaReady = null;

    /** @var string */
    private $messagingSchemaIssue = '';

    /** @var array|null */
    private $messagingSchemaStatus = null;

    public function getInitialData(array $context): array
    {
        $this->requireMessagingView($context);

        return array(
            'current_user' => $this->currentUserSummary($context),
            'can_send' => $this->canSend($context) ? 1 : 0,
            'direct_threads' => $this->getDirectThreads($context),
            'team_channels' => $this->getAvailableTeamChannels($context),
            'project_channels' => $this->getAvailableProjectChannels($context),
            'counts' => $this->getSummaryCounts($context),
        );
    }

    /**
     * Return a non-throwing, machine-readable view of the messaging persistence
     * surface. API controllers use this before invoking normal message queries
     * so a partial installation produces a stable 503 contract rather than a
     * leaked SQL failure or an outdated migration instruction.
     */
    public function getMessagingReadiness(bool $refresh = false): array
    {
        if (!$refresh && is_array($this->messagingSchemaStatus)) {
            return $this->messagingSchemaStatus;
        }

        $requirements = $this->messagingSchemaRequirements();
        $tables = array_keys($requirements);
        $placeholders = implode(',', array_fill(0, count($tables), '?'));
        $rows = $this->fetchAll(
            'SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS ' .
            'WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (' . $placeholders . ')',
            $tables
        );

        $found = array();
        foreach ($rows as $row) {
            $table = (string) ($row['TABLE_NAME'] ?? '');
            $column = (string) ($row['COLUMN_NAME'] ?? '');
            if ($table === '' || $column === '') {
                continue;
            }
            if (!isset($found[$table])) {
                $found[$table] = array();
            }
            $found[$table][$column] = true;
        }

        $missing = array();
        $missingKeys = array();
        foreach ($requirements as $table => $columns) {
            if (empty($found[$table])) {
                $missing[] = array(
                    'kind' => 'table',
                    'table' => $table,
                    'column' => null,
                );
                $missingKeys[] = $table;
                continue;
            }
            foreach ($columns as $column) {
                if (!empty($found[$table][$column])) {
                    continue;
                }
                $missing[] = array(
                    'kind' => 'column',
                    'table' => $table,
                    'column' => $column,
                );
                $missingKeys[] = $table . '.' . $column;
            }
        }

        $ready = empty($missing);
        $this->messagingSchemaReady = $ready;
        $this->messagingSchemaIssue = $ready
            ? ''
            : 'PMS messaging schema is incomplete. Missing: ' . implode(', ', array_slice($missingKeys, 0, 12)) . (count($missingKeys) > 12 ? ' +' . (count($missingKeys) - 12) . ' more' : '') . '.';
        $this->messagingSchemaStatus = array(
            'ready' => $ready ? 1 : 0,
            'database' => (string) $this->scalar('SELECT DATABASE() AS database_name', array(), ''),
            'required_table_count' => count($requirements),
            'missing_count' => count($missing),
            'missing' => $missing,
            'missing_keys' => $missingKeys,
        );

        return $this->messagingSchemaStatus;
    }

    public function searchUsers(array $context, string $query = '', int $limit = 30): array
    {
        $this->requireMessagingView($context);
        $brandId = $this->brandId($context);
        $currentUserId = $this->userId($context);
        $query = trim($query);
        $limit = max(1, min(60, $limit));

        $db = $this->erpDb();
        if (!$db || $brandId <= 0 || $currentUserId <= 0) {
            return array();
        }

        $grantBrand = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        if ($grantBrand === '') {
            return array();
        }
        $schema = \App\Services\ERP\FactorSchema::name();
        $sql = "SELECT u.id,
                       COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))), ''), CONCAT('User #', u.id)) AS display_name,
                       COALESCE(NULLIF(TRIM(u.email), ''), '') AS email,
                       COALESCE(u.phone, '') AS phone
                FROM `{$schema}`.access a
                INNER JOIN `{$schema}`.users u ON u.id = a.user_id
                WHERE a.brand_id = ?
                  AND a.access_status = 'active'
                  AND u.status = 'active'
                  AND u.deleted = 0
                  AND u.disable_login = 0
                  AND u.id <> ?
                  AND a.module_access LIKE '%\"project_management\"%'";
        $params = array($grantBrand, $currentUserId);
        $types = 'si';
        if ($query !== '') {
            $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR CONCAT(u.first_name,' ',u.last_name) LIKE ?)";
            $like = '%' . $query . '%';
            for ($i = 0; $i < 4; $i++) {
                $params[] = $like;
                $types .= 's';
            }
        }
        $sql .= ' ORDER BY display_name ASC LIMIT ' . $limit;

        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return array();
        }
        $stmt->bind_param($types, ...$params);
        if (!$stmt->execute()) {
            $stmt->close();
            return array();
        }
        $result = $stmt->get_result();
        $rows = array();
        $factorAuth = new \App\Services\Factor\FactorAuthorizationService();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $factorUserId = (int) ($row['id'] ?? 0);
                if ($factorUserId <= 0) {
                    continue;
                }
                $branchList = $factorAuth->listAuthorizedBranches($factorUserId, $grantBrand);
                $branches = (!empty($branchList['ok']) && is_array($branchList['branches'])) ? $branchList['branches'] : array();
                $authorized = false;
                foreach ($branches as $branchRow) {
                    $branchKey = \App\Services\ERP\FactorBranchId::normalize($branchRow['id'] ?? '');
                    if ($branchKey !== '' && !empty($factorAuth->authorizeAsGrant($factorUserId, $grantBrand, $branchKey, 'project_management'))) {
                        $authorized = true;
                        break;
                    }
                }
                if (!$authorized) {
                    continue;
                }
                $rows[] = array(
                    'user_id' => $factorUserId,
                    'display_name' => (string) ($row['display_name'] ?? 'ERP User'),
                    'email' => (string) ($row['email'] ?? ''),
                    'phone' => (string) ($row['phone'] ?? ''),
                );
            }
        }
        $stmt->close();
        return $rows;
    }

    public function startDirect(array $context, int $targetUserId): array
    {
        $this->requireMessagingSend($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        if ($targetUserId <= 0 || $targetUserId === $userId) {
            return $this->fail('Select another PMS user to start a direct message.');
        }
        $target = $this->erpUserForMessaging($brandId, $targetUserId);
        if (empty($target)) {
            return $this->fail('The selected user does not have active PMS access for this brand.');
        }

        $directKey = $userId < $targetUserId ? ($userId . ':' . $targetUserId) : ($targetUserId . ':' . $userId);
        $existing = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('message_threads') . " WHERE brand_id=? AND thread_type='direct' AND direct_key=? AND status='active' LIMIT 1",
            array($brandId, $directKey)
        );
        $threadId = (int) ($existing['id'] ?? 0);
        if ($threadId <= 0) {
            $now = $this->now();
            $this->beginTransaction();
            try {
                $threadId = $this->insertRow($this->tableName('message_threads'), array(
                    'brand_id' => $brandId,
                    'thread_type' => 'direct',
                    'direct_key' => $directKey,
                    'source_id' => null,
                    'title' => null,
                    'created_by_user_id' => $userId,
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
                if ($threadId <= 0) {
                    throw new \RuntimeException('Unable to create direct conversation.');
                }
                $this->ensureThreadMember($brandId, $threadId, $userId, 'owner');
                $this->ensureThreadMember($brandId, $threadId, $targetUserId, 'member');
                $this->commit();
            } catch (\Throwable $e) {
                $this->rollback();
                return $this->fail($e->getMessage());
            }
        } else {
            $this->ensureThreadMember($brandId, $threadId, $userId, 'member');
            $this->ensureThreadMember($brandId, $threadId, $targetUserId, 'member');
        }

        return $this->ok(array(
            'thread_id' => $threadId,
            'thread' => $this->getThread($context, $threadId),
            'direct_threads' => $this->getDirectThreads($context),
            'counts' => $this->getSummaryCounts($context),
        ), 'Direct conversation ready.');
    }

    /**
     * Eagerly reconcile channel membership after Team/Project membership changes.
     * Access checks already use live source membership; this clears stale unread rows.
     */
    public function syncSourceChannelMembers(array $context, string $channelType, int $sourceId): void
    {
        $channelType = strtolower(trim($channelType));
        if (!in_array($channelType, array('team', 'project'), true) || $sourceId <= 0) {
            return;
        }
        $brandId = $this->brandId($context);
        $thread = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('message_threads') . ' WHERE brand_id=? AND thread_type=? AND source_id=? AND status=\'active\' LIMIT 1',
            array($brandId, $channelType, $sourceId)
        );
        $threadId = (int) ($thread['id'] ?? 0);
        if ($threadId <= 0) {
            return;
        }
        $this->syncChannelMembers($context, $threadId, $channelType, $sourceId);
    }

    public function ensureChannel(array $context, string $channelType, int $sourceId): array
    {
        $this->requireMessagingView($context);
        $channelType = strtolower(trim($channelType));
        if (!in_array($channelType, array('team', 'project'), true) || $sourceId <= 0) {
            return $this->fail('A valid Team or Project channel is required.');
        }
        if (!$this->canAccessChannelSource($context, $channelType, $sourceId)) {
            return $this->fail('You are not a member of this channel.');
        }

        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $source = $this->channelSource($brandId, $channelType, $sourceId);
        if (empty($source)) {
            return $this->fail(ucfirst($channelType) . ' was not found.');
        }

        $thread = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('message_threads') . ' WHERE brand_id=? AND thread_type=? AND source_id=? AND status=\'active\' LIMIT 1',
            array($brandId, $channelType, $sourceId)
        );
        $threadId = (int) ($thread['id'] ?? 0);
        if ($threadId <= 0) {
            $now = $this->now();
            $threadId = $this->insertRow($this->tableName('message_threads'), array(
                'brand_id' => $brandId,
                'thread_type' => $channelType,
                'direct_key' => null,
                'source_id' => $sourceId,
                'title' => (string) ($source['title'] ?? ucfirst($channelType) . ' Channel'),
                'created_by_user_id' => $userId,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($threadId <= 0) {
                return $this->fail('Unable to create the channel.');
            }
        }

        $this->syncChannelMembers($context, $threadId, $channelType, $sourceId);
        $thread = $this->getThread($context, $threadId);
        if (empty($thread)) {
            return $this->fail('Unable to open this channel.');
        }

        return $this->ok(array(
            'thread_id' => $threadId,
            'thread' => $thread,
            'team_channels' => $this->getAvailableTeamChannels($context),
            'project_channels' => $this->getAvailableProjectChannels($context),
            'counts' => $this->getSummaryCounts($context),
        ), ucfirst($channelType) . ' channel ready.');
    }

    public function getThread(array $context, int $threadId, string $search = '', int $focusMessageId = 0): array
    {
        $this->requireMessagingView($context);
        if ($threadId <= 0 || !$this->canAccessThread($context, $threadId)) {
            return array();
        }

        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $thread = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('message_threads') . " WHERE brand_id=? AND id=? AND status='active' LIMIT 1",
            array($brandId, $threadId)
        );
        if (empty($thread)) {
            return array();
        }
        $type = (string) ($thread['thread_type'] ?? 'direct');
        $sourceId = (int) ($thread['source_id'] ?? 0);
        if (in_array($type, array('team', 'project'), true)) {
            $this->syncChannelMembers($context, $threadId, $type, $sourceId);
        }
        $this->ensureThreadMember($brandId, $threadId, $userId, 'member');
        if ($focusMessageId > 0) {
            $focusExists = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? AND id=?',
                array($brandId, $threadId, $focusMessageId),
                0
            );
            if ($focusExists <= 0) {
                $focusMessageId = 0;
            }
        }

        $messages = $this->getMessages($context, $threadId, $search, $focusMessageId);
        $this->markRead($context, $threadId, $focusMessageId);

        $thread = $this->decorateThread($context, $thread);
        $thread['mentionables'] = $this->getMentionables($context, $thread);
        $thread['messages'] = $messages;
        $thread['pinned_messages'] = $this->getPinnedMessagesForThread($context, $threadId);
        $thread['saved_count'] = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('message_saves') . ' WHERE brand_id=? AND user_id=? AND thread_id=?',
            array($brandId, $userId, $threadId),
            0
        );
        return $thread;
    }

    public function sendMessage(array $context, array $input): array
    {
        $this->requireMessagingSend($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $threadId = $this->safeInt($input['thread_id'] ?? 0, 0);
        $body = trim((string) ($input['body'] ?? ''));
        $parentId = $this->safeInt($input['parent_message_id'] ?? 0, 0);
        $attachmentOnly = !empty($input['attachment_only']);

        if ($threadId <= 0 || !$this->canAccessThread($context, $threadId)) {
            return $this->fail('Conversation not found or access denied.');
        }
        if ($body === '' && !$attachmentOnly) {
            return $this->fail('Type a message or attach a file.');
        }
        if ((function_exists('mb_strlen') ? mb_strlen($body) : strlen($body)) > 5000) {
            return $this->fail('Messages cannot exceed 5000 characters.');
        }

        $thread = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('message_threads') . " WHERE brand_id=? AND id=? AND status='active' LIMIT 1",
            array($brandId, $threadId)
        );
        if (empty($thread)) {
            return $this->fail('Conversation not found.');
        }
        if ((string) ($thread['thread_type'] ?? '') === 'direct' && !$this->directThreadHasActivePeer($context, $threadId)) {
            return $this->fail('The other user no longer has active PMS access. Existing message history remains available.');
        }
        if (in_array((string) ($thread['thread_type'] ?? ''), array('team', 'project'), true)) {
            $this->syncChannelMembers($context, $threadId, (string) $thread['thread_type'], (int) ($thread['source_id'] ?? 0));
        }

        if ($parentId > 0) {
            $parent = $this->fetchOne(
                'SELECT id FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
                array($brandId, $threadId, $parentId)
            );
            if (empty($parent)) {
                return $this->fail('The message you are replying to is no longer available.');
            }
        }

        $now = $this->now();
        $messageId = $this->insertRow($this->tableName('messages'), array(
            'brand_id' => $brandId,
            'thread_id' => $threadId,
            'sender_id' => $userId,
            'parent_message_id' => $parentId > 0 ? $parentId : null,
            'message_type' => $body !== '' ? 'text' : 'attachment',
            'body' => $body !== '' ? $body : null,
            'has_attachments' => 0,
            'edited_at' => null,
            'deleted_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($messageId <= 0) {
            return $this->fail('Unable to send the message.');
        }

        $this->saveMentions($context, $thread, $messageId, $body);
        $preview = $body !== '' ? $this->previewText($body) : 'Attachment';
        $this->updateRows($this->tableName('message_threads'), array(
            'last_message_id' => $messageId,
            'last_message_at' => $now,
            'last_message_preview' => $preview,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $threadId));
        $this->incrementUnread($brandId, $threadId, $userId, $messageId);
        $this->markRead($context, $threadId, $messageId);
        try { (new ProjectManagementNotificationService())->notifyMessage($context, $threadId, $messageId); } catch (\Throwable $ignore) {}

        return $this->ok(array(
            'message_id' => $messageId,
            'thread' => $this->getThread($context, $threadId),
            'counts' => $this->getSummaryCounts($context),
        ), 'Message sent.');
    }

    public function sendContextMessage(array $context, int $threadId, string $body = ''): array
    {
        $this->requireMessagingSend($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $threadId = max(0, $threadId);
        $body = trim($body);

        if ($threadId <= 0 || !$this->canAccessThread($context, $threadId)) {
            return $this->fail('Conversation not found or access denied.');
        }
        if ((function_exists('mb_strlen') ? mb_strlen($body) : strlen($body)) > 2000) {
            return $this->fail('A context-share note cannot exceed 2000 characters.');
        }

        $thread = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('message_threads') . " WHERE brand_id=? AND id=? AND status='active' LIMIT 1",
            array($brandId, $threadId)
        );
        if (empty($thread)) {
            return $this->fail('Conversation not found or access denied.');
        }
        $threadType = (string) ($thread['thread_type'] ?? 'direct');
        if ($threadType === 'direct' && !$this->directThreadHasActivePeer($context, $threadId)) {
            return $this->fail('The other user no longer has active PMS access.');
        }
        if (in_array($threadType, array('team', 'project'), true)) {
            $this->syncChannelMembers($context, $threadId, $threadType, (int) ($thread['source_id'] ?? 0));
        }

        $now = $this->now();
        $messageId = $this->insertRow($this->tableName('messages'), array(
            'brand_id' => $brandId,
            'thread_id' => $threadId,
            'sender_id' => $userId,
            'parent_message_id' => null,
            'message_type' => 'context',
            'body' => $body !== '' ? $body : null,
            'has_attachments' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($messageId <= 0) {
            return $this->fail('Unable to share the PMS context.');
        }

        if ($body !== '') {
            $this->saveMentions($context, $thread, $messageId, $body);
        }
        $preview = $body !== '' ? $this->previewText($body) : 'Shared PMS context';
        $this->updateRows($this->tableName('message_threads'), array(
            'last_message_id' => $messageId,
            'last_message_at' => $now,
            'last_message_preview' => $preview,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $threadId));
        $this->incrementUnread($brandId, $threadId, $userId, $messageId);
        $this->markRead($context, $threadId, $messageId);
        try { (new ProjectManagementNotificationService())->notifyMessage($context, $threadId, $messageId); } catch (\Throwable $ignore) {}

        return $this->ok(array(
            'message_id' => $messageId,
            'thread_id' => $threadId,
        ), 'PMS context shared.');
    }

    public function getMessageForCollaboration(array $context, int $messageId): array
    {
        $this->requireMessagingView($context);
        $brandId = $this->brandId($context);
        $messageId = max(0, $messageId);
        if ($messageId <= 0) {
            return array();
        }
        $row = $this->fetchOne(
            'SELECT m.*,t.thread_type,t.source_id FROM ' . $this->tableName('messages') . ' m ' .
            'INNER JOIN ' . $this->tableName('message_threads') . " t ON t.id=m.thread_id AND t.brand_id=m.brand_id AND t.status='active' " .
            'WHERE m.brand_id=? AND m.id=? AND m.deleted_at IS NULL LIMIT 1',
            array($brandId, $messageId)
        );
        if (empty($row) || !$this->canAccessThread($context, (int) ($row['thread_id'] ?? 0))) {
            return array();
        }
        return $row;
    }

    /**
     * Collaboration operations that mutate a message reference require the
     * same server-side send authority as other message mutations in addition
     * to normal conversation access.
     */
    public function getMessageForCollaborationMutation(array $context, int $messageId): array
    {
        $this->requireMessagingSend($context);
        return $this->getMessageForCollaboration($context, $messageId);
    }

    public function updateMessage(array $context, int $messageId, array $input): array
    {
        $this->requireMessagingSend($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $row = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $messageId)
        );
        if (empty($row) || !$this->canAccessThread($context, (int) ($row['thread_id'] ?? 0))) {
            return $this->fail('Message not found or access denied.');
        }
        if ((int) ($row['sender_id'] ?? 0) !== $userId) {
            return $this->fail('You can only edit your own messages.');
        }
        if ((string) ($row['message_type'] ?? 'text') === 'system') {
            return $this->fail('System messages cannot be edited.');
        }
        $body = trim((string) ($input['body'] ?? ''));
        if ($body === '' && empty($row['has_attachments'])) {
            return $this->fail('A message cannot be empty.');
        }
        if ((function_exists('mb_strlen') ? mb_strlen($body) : strlen($body)) > 5000) {
            return $this->fail('Messages cannot exceed 5000 characters.');
        }

        $threadId = (int) $row['thread_id'];
        $thread = $this->fetchOne('SELECT * FROM ' . $this->tableName('message_threads') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $threadId));
        $now = $this->now();
        $this->updateRows($this->tableName('messages'), array(
            'body' => $body !== '' ? $body : null,
            'edited_at' => $now,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $messageId));
        $this->executeStatement('DELETE FROM ' . $this->tableName('message_mentions') . ' WHERE brand_id=? AND message_id=?', array($brandId, $messageId));
        $this->saveMentions($context, $thread, $messageId, $body);
        try { (new ProjectManagementNotificationService())->notifyMessage($context, $threadId, $messageId); } catch (\Throwable $ignore) {}
        $this->refreshThreadSummary($brandId, $threadId);

        return $this->ok(array('thread' => $this->getThread($context, $threadId)), 'Message updated.');
    }

    public function deleteMessage(array $context, int $messageId): array
    {
        $this->requireMessagingSend($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $row = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $messageId)
        );
        if (empty($row) || !$this->canAccessThread($context, (int) ($row['thread_id'] ?? 0))) {
            return $this->fail('Message not found or access denied.');
        }
        if ((int) ($row['sender_id'] ?? 0) !== $userId) {
            return $this->fail('You can only delete your own messages.');
        }
        $now = $this->now();
        $this->updateRows($this->tableName('messages'), array(
            'body' => null,
            'deleted_at' => $now,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $messageId));
        $this->executeStatement('UPDATE ' . $this->tableName('message_attachments') . ' SET deleted_at=? WHERE brand_id=? AND message_id=? AND deleted_at IS NULL', array($now, $brandId, $messageId));
        $this->executeStatement('DELETE FROM ' . $this->tableName('message_mentions') . ' WHERE brand_id=? AND message_id=?', array($brandId, $messageId));
        $this->executeStatement('DELETE FROM ' . $this->tableName('message_reactions') . ' WHERE brand_id=? AND message_id=?', array($brandId, $messageId));
        $this->executeStatement('DELETE FROM ' . $this->tableName('message_saves') . ' WHERE brand_id=? AND message_id=?', array($brandId, $messageId));
        $this->executeStatement('DELETE FROM ' . $this->tableName('message_pins') . ' WHERE brand_id=? AND message_id=?', array($brandId, $messageId));
        $this->executeStatement('DELETE FROM ' . $this->tableName('message_contexts') . ' WHERE brand_id=? AND message_id=?', array($brandId, $messageId));
        $this->executeStatement(
            "UPDATE " . $this->tableName('message_reminders') . " SET status='cancelled',cancelled_at_utc=?,lock_token=NULL,locked_at_utc=NULL,updated_at=? WHERE brand_id=? AND message_id=? AND status IN ('pending','failed')",
            array(gmdate('Y-m-d H:i:s'), $now, $brandId, $messageId)
        );
        $threadId = (int) $row['thread_id'];
        $this->refreshThreadSummary($brandId, $threadId);
        $this->refreshThreadUnreadCounts($brandId, $threadId);

        return $this->ok(array(
            'thread' => $this->getThread($context, $threadId),
            'counts' => $this->getSummaryCounts($context),
        ), 'Message deleted.');
    }

    public function toggleSavedMessage(array $context, int $messageId): array
    {
        $this->requireMessagingView($context);
        $message = $this->messageForEnhancementAction($context, $messageId);
        if (empty($message)) {
            return $this->fail('Message not found or access denied.');
        }

        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $threadId = (int) ($message['thread_id'] ?? 0);
        $existing = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('message_saves') . ' WHERE brand_id=? AND user_id=? AND message_id=? LIMIT 1',
            array($brandId, $userId, $messageId)
        );
        $saved = 0;
        if (!empty($existing['id'])) {
            $this->executeStatement(
                'DELETE FROM ' . $this->tableName('message_saves') . ' WHERE brand_id=? AND user_id=? AND message_id=?',
                array($brandId, $userId, $messageId)
            );
        } else {
            $saved = 1;
            $insertId = $this->insertRow($this->tableName('message_saves'), array(
                'brand_id' => $brandId,
                'user_id' => $userId,
                'thread_id' => $threadId,
                'message_id' => $messageId,
                'created_at' => $this->now(),
            ));
            if ($insertId <= 0) {
                return $this->fail('Unable to save this message.');
            }
        }

        return $this->ok(array(
            'message_id' => $messageId,
            'saved' => $saved,
            'thread' => $this->getThread($context, $threadId),
        ), $saved ? 'Message saved.' : 'Message removed from Saved.');
    }

    public function togglePinnedMessage(array $context, int $messageId): array
    {
        $this->requireMessagingSend($context);
        $message = $this->messageForEnhancementAction($context, $messageId);
        if (empty($message)) {
            return $this->fail('Message not found or access denied.');
        }

        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $threadId = (int) ($message['thread_id'] ?? 0);
        $existing = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('message_pins') . ' WHERE brand_id=? AND thread_id=? AND message_id=? LIMIT 1',
            array($brandId, $threadId, $messageId)
        );
        $pinned = 0;
        if (!empty($existing['id'])) {
            $this->executeStatement(
                'DELETE FROM ' . $this->tableName('message_pins') . ' WHERE brand_id=? AND thread_id=? AND message_id=?',
                array($brandId, $threadId, $messageId)
            );
        } else {
            $pinned = 1;
            $insertId = $this->insertRow($this->tableName('message_pins'), array(
                'brand_id' => $brandId,
                'thread_id' => $threadId,
                'message_id' => $messageId,
                'pinned_by_user_id' => $userId,
                'pinned_at' => $this->now(),
            ));
            if ($insertId <= 0) {
                return $this->fail('Unable to pin this message.');
            }
        }

        return $this->ok(array(
            'message_id' => $messageId,
            'pinned' => $pinned,
            'thread' => $this->getThread($context, $threadId),
        ), $pinned ? 'Message pinned to this conversation.' : 'Message unpinned.');
    }

    public function toggleMessageReaction(array $context, int $messageId, string $reactionKey): array
    {
        $this->requireMessagingSend($context);
        $reactionKey = trim(strtolower($reactionKey));
        $allowed = $this->allowedReactionMap();
        if ($reactionKey === '' || !isset($allowed[$reactionKey])) {
            return $this->fail('Choose a supported reaction.');
        }
        $message = $this->messageForEnhancementAction($context, $messageId);
        if (empty($message)) {
            return $this->fail('Message not found or access denied.');
        }

        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $threadId = (int) ($message['thread_id'] ?? 0);
        $existing = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('message_reactions') . ' WHERE brand_id=? AND message_id=? AND user_id=? AND reaction_key=? LIMIT 1',
            array($brandId, $messageId, $userId, $reactionKey)
        );
        $reacted = 0;
        if (!empty($existing['id'])) {
            $this->executeStatement(
                'DELETE FROM ' . $this->tableName('message_reactions') . ' WHERE brand_id=? AND message_id=? AND user_id=? AND reaction_key=?',
                array($brandId, $messageId, $userId, $reactionKey)
            );
        } else {
            $reacted = 1;
            $insertId = $this->insertRow($this->tableName('message_reactions'), array(
                'brand_id' => $brandId,
                'thread_id' => $threadId,
                'message_id' => $messageId,
                'user_id' => $userId,
                'reaction_key' => $reactionKey,
                'created_at' => $this->now(),
            ));
            if ($insertId <= 0) {
                return $this->fail('Unable to add this reaction.');
            }
        }

        return $this->ok(array(
            'message_id' => $messageId,
            'reaction_key' => $reactionKey,
            'reacted' => $reacted,
            'thread' => $this->getThread($context, $threadId),
        ), $reacted ? 'Reaction added.' : 'Reaction removed.');
    }

    public function getSavedMessages(array $context, int $limit = 80): array
    {
        $this->requireMessagingView($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $limit = max(1, min(150, $limit));
        $rows = $this->fetchAll(
            'SELECT s.message_id,s.thread_id,s.created_at AS saved_at,m.sender_id,m.body,m.message_type,m.has_attachments,m.created_at ' .
            'FROM ' . $this->tableName('message_saves') . ' s ' .
            'INNER JOIN ' . $this->tableName('messages') . ' m ON m.id=s.message_id AND m.brand_id=s.brand_id AND m.deleted_at IS NULL ' .
            'WHERE s.brand_id=? AND s.user_id=? ORDER BY s.created_at DESC,s.id DESC LIMIT ' . $limit,
            array($brandId, $userId)
        );
        if (empty($rows)) {
            return array();
        }

        $senderIds = array();
        foreach ($rows as $row) {
            $senderIds[(int) ($row['sender_id'] ?? 0)] = true;
        }
        $users = $this->erpUsersByIds(array_keys($senderIds));
        $threadCache = array();
        $out = array();
        foreach ($rows as $row) {
            $threadId = (int) ($row['thread_id'] ?? 0);
            if ($threadId <= 0 || !$this->canAccessThread($context, $threadId)) {
                continue;
            }
            if (!isset($threadCache[$threadId])) {
                $thread = $this->fetchOne(
                    'SELECT * FROM ' . $this->tableName('message_threads') . " WHERE brand_id=? AND id=? AND status='active' LIMIT 1",
                    array($brandId, $threadId)
                );
                $threadCache[$threadId] = !empty($thread) ? $this->decorateThread($context, $thread) : array();
            }
            $thread = $threadCache[$threadId];
            if (empty($thread)) {
                continue;
            }
            $senderId = (int) ($row['sender_id'] ?? 0);
            $sender = $users[$senderId] ?? array('display_name' => 'ERP User #' . $senderId);
            $out[] = array(
                'message_id' => (int) ($row['message_id'] ?? 0),
                'thread_id' => $threadId,
                'thread_type' => (string) ($thread['thread_type'] ?? 'direct'),
                'thread_title' => (string) ($thread['title'] ?? 'Conversation'),
                'thread_code' => (string) ($thread['code'] ?? ''),
                'sender_id' => $senderId,
                'sender_name' => (string) ($sender['display_name'] ?? 'ERP User'),
                'body' => (string) ($row['body'] ?? ''),
                'message_type' => (string) ($row['message_type'] ?? 'text'),
                'has_attachments' => !empty($row['has_attachments']) ? 1 : 0,
                'created_at' => $row['created_at'] ?? null,
                'saved_at' => $row['saved_at'] ?? null,
            );
        }
        return $out;
    }

    public function setMessageReminder(array $context, int $messageId, array $input): array
    {
        $this->requireMessagingView($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $messageId = max(0, $messageId);
        if ($messageId <= 0) {
            return $this->fail('Message id is required.');
        }

        $message = $this->fetchOne(
            'SELECT id,thread_id,sender_id,body,has_attachments FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $messageId)
        );
        $threadId = (int) ($message['thread_id'] ?? 0);
        if (empty($message) || $threadId <= 0 || !$this->canAccessThread($context, $threadId)) {
            return $this->fail('Message not found or access denied.');
        }

        $timezone = $this->normalTimezone((string) ($input['timezone'] ?? 'UTC'));
        $remindAtUtc = $this->localDateTimeToUtc((string) ($input['remind_at'] ?? ''), $timezone);
        if ($remindAtUtc === '') {
            return $this->fail('Choose a valid reminder date and time.', 422);
        }
        if (strtotime($remindAtUtc . ' UTC') <= time() + 30) {
            return $this->fail('Reminder time must be in the future.', 422);
        }

        $existing = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('message_reminders') . ' WHERE brand_id=? AND user_id=? AND message_id=? LIMIT 1',
            array($brandId, $userId, $messageId)
        );
        $now = $this->now();
        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            $ok = $this->updateRows($this->tableName('message_reminders'), array(
                'thread_id' => $threadId,
                'remind_at_utc' => $remindAtUtc,
                'timezone_name' => $timezone,
                'status' => 'pending',
                'triggered_at_utc' => null,
                'cancelled_at_utc' => null,
                'lock_token' => null,
                'locked_at_utc' => null,
                'last_error' => null,
                'updated_at' => $now,
            ), array('brand_id' => $brandId, 'user_id' => $userId, 'id' => $id));
            if (!$ok) {
                return $this->fail('Unable to update this follow-up reminder.');
            }
        } else {
            $id = $this->insertRow($this->tableName('message_reminders'), array(
                'brand_id' => $brandId,
                'user_id' => $userId,
                'thread_id' => $threadId,
                'message_id' => $messageId,
                'remind_at_utc' => $remindAtUtc,
                'timezone_name' => $timezone,
                'status' => 'pending',
                'triggered_at_utc' => null,
                'cancelled_at_utc' => null,
                'lock_token' => null,
                'locked_at_utc' => null,
                'last_error' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($id <= 0) {
                return $this->fail('Unable to create this follow-up reminder.');
            }
        }

        return $this->ok(array(
            'reminder_id' => $id,
            'message_id' => $messageId,
            'thread_id' => $threadId,
            'remind_at_utc' => $remindAtUtc,
            'timezone' => $timezone,
        ), 'Follow-up reminder set.');
    }

    public function getMessageReminders(array $context, int $limit = 100): array
    {
        $this->requireMessagingView($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $limit = max(1, min(200, $limit));
        $rows = $this->fetchAll(
            'SELECT r.*,m.sender_id,m.body,m.has_attachments,m.deleted_at AS message_deleted_at ' .
            'FROM ' . $this->tableName('message_reminders') . ' r ' .
            'LEFT JOIN ' . $this->tableName('messages') . ' m ON m.id=r.message_id AND m.brand_id=r.brand_id ' .
            "WHERE r.brand_id=? AND r.user_id=? AND r.status IN ('pending','processing','failed') " .
            'ORDER BY CASE WHEN r.status=\'failed\' THEN 1 ELSE 0 END ASC,r.remind_at_utc ASC,r.id ASC LIMIT ' . $limit,
            array($brandId, $userId)
        );
        if (empty($rows)) {
            return array();
        }

        $senderIds = array();
        foreach ($rows as $row) {
            $senderIds[(int) ($row['sender_id'] ?? 0)] = true;
        }
        $users = $this->erpUsersByIds(array_keys($senderIds));
        $threadCache = array();
        $out = array();
        foreach ($rows as $row) {
            $threadId = (int) ($row['thread_id'] ?? 0);
            $thread = array();
            $accessible = $threadId > 0 && $this->canAccessThread($context, $threadId);
            if ($accessible) {
                if (!isset($threadCache[$threadId])) {
                    $rawThread = $this->fetchOne(
                        'SELECT * FROM ' . $this->tableName('message_threads') . " WHERE brand_id=? AND id=? AND status='active' LIMIT 1",
                        array($brandId, $threadId)
                    );
                    $threadCache[$threadId] = !empty($rawThread) ? $this->decorateThread($context, $rawThread) : array();
                }
                $thread = $threadCache[$threadId];
            }
            $senderId = (int) ($row['sender_id'] ?? 0);
            $out[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'thread_id' => $threadId,
                'message_id' => (int) ($row['message_id'] ?? 0),
                'thread_type' => (string) ($thread['thread_type'] ?? ''),
                'thread_title' => (string) ($thread['title'] ?? 'Conversation unavailable'),
                'thread_code' => (string) ($thread['code'] ?? ''),
                'sender_name' => (string) (($users[$senderId]['display_name'] ?? null) ?: ('ERP User #' . $senderId)),
                'body' => (string) ($row['body'] ?? ''),
                'has_attachments' => !empty($row['has_attachments']) ? 1 : 0,
                'remind_at_utc' => (string) ($row['remind_at_utc'] ?? ''),
                'timezone' => (string) ($row['timezone_name'] ?? 'UTC'),
                'status' => (string) ($row['status'] ?? 'pending'),
                'last_error' => (string) ($row['last_error'] ?? ''),
                'accessible' => $accessible && empty($row['message_deleted_at']) ? 1 : 0,
            );
        }
        return $out;
    }

    public function cancelMessageReminder(array $context, int $reminderId): array
    {
        $this->requireMessagingView($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $reminderId = max(0, $reminderId);
        $row = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('message_reminders') . ' WHERE brand_id=? AND user_id=? AND id=? LIMIT 1',
            array($brandId, $userId, $reminderId)
        );
        if (empty($row)) {
            return $this->fail('Follow-up reminder not found.');
        }
        if ((string) ($row['status'] ?? '') === 'processing') {
            return $this->fail('This reminder is already being delivered and can no longer be cancelled.');
        }
        $this->updateRows($this->tableName('message_reminders'), array(
            'status' => 'cancelled',
            'cancelled_at_utc' => gmdate('Y-m-d H:i:s'),
            'lock_token' => null,
            'locked_at_utc' => null,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'user_id' => $userId, 'id' => $reminderId));
        return $this->ok(array('reminder_id' => $reminderId), 'Follow-up reminder cancelled.');
    }

    public function scheduleMessage(array $context, array $input): array
    {
        $this->requireMessagingSend($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $threadId = $this->safeInt($input['thread_id'] ?? 0, 0);
        $body = trim((string) ($input['body'] ?? ''));
        $parentId = $this->safeInt($input['parent_message_id'] ?? 0, 0);
        if ($threadId <= 0 || !$this->canAccessThread($context, $threadId)) {
            return $this->fail('Conversation not found or access denied.');
        }
        if ($body === '') {
            return $this->fail('Type a message before scheduling it.');
        }
        if ((function_exists('mb_strlen') ? mb_strlen($body) : strlen($body)) > 5000) {
            return $this->fail('Messages cannot exceed 5000 characters.');
        }
        $thread = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('message_threads') . " WHERE brand_id=? AND id=? AND status='active' LIMIT 1",
            array($brandId, $threadId)
        );
        if (empty($thread)) {
            return $this->fail('Conversation not found.');
        }
        if ((string) ($thread['thread_type'] ?? '') === 'direct' && !$this->directThreadHasActivePeer($context, $threadId)) {
            return $this->fail('The other user no longer has active PMS access.');
        }
        if ($parentId > 0) {
            $parent = $this->fetchOne(
                'SELECT id FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
                array($brandId, $threadId, $parentId)
            );
            if (empty($parent)) {
                return $this->fail('The message you are replying to is no longer available.');
            }
        }

        $timezone = $this->normalTimezone((string) ($input['timezone'] ?? 'UTC'));
        $scheduledForUtc = $this->localDateTimeToUtc((string) ($input['scheduled_for'] ?? ''), $timezone);
        if ($scheduledForUtc === '') {
            return $this->fail('Choose a valid delivery date and time.', 422);
        }
        if (strtotime($scheduledForUtc . ' UTC') <= time() + 30) {
            return $this->fail('Scheduled delivery time must be in the future.', 422);
        }

        $now = $this->now();
        $id = $this->insertRow($this->tableName('scheduled_messages'), array(
            'brand_id' => $brandId,
            'thread_id' => $threadId,
            'sender_user_id' => $userId,
            'branch_id' => !empty($context['branch_id']) ? (int) $context['branch_id'] : null,
            'parent_message_id' => $parentId > 0 ? $parentId : null,
            'body' => $body,
            'scheduled_for_utc' => $scheduledForUtc,
            'timezone_name' => $timezone,
            'status' => 'pending',
            'sent_message_id' => null,
            'sent_at_utc' => null,
            'cancelled_at_utc' => null,
            'attempt_count' => 0,
            'last_error' => null,
            'lock_token' => null,
            'locked_at_utc' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($id <= 0) {
            return $this->fail('Unable to schedule this message.');
        }

        return $this->ok(array(
            'scheduled_message_id' => $id,
            'scheduled_for_utc' => $scheduledForUtc,
            'timezone' => $timezone,
        ), 'Message scheduled.');
    }

    public function getScheduledMessages(array $context, int $limit = 100): array
    {
        $this->requireMessagingView($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $limit = max(1, min(200, $limit));
        $rows = $this->fetchAll(
            'SELECT * FROM ' . $this->tableName('scheduled_messages') . " WHERE brand_id=? AND sender_user_id=? AND status IN ('pending','processing','failed') ORDER BY CASE WHEN status='failed' THEN 1 ELSE 0 END ASC,scheduled_for_utc ASC,id ASC LIMIT " . $limit,
            array($brandId, $userId)
        );
        if (empty($rows)) {
            return array();
        }

        $threadCache = array();
        $out = array();
        foreach ($rows as $row) {
            $threadId = (int) ($row['thread_id'] ?? 0);
            $accessible = $threadId > 0 && $this->canAccessThread($context, $threadId);
            $thread = array();
            if ($accessible) {
                if (!isset($threadCache[$threadId])) {
                    $rawThread = $this->fetchOne(
                        'SELECT * FROM ' . $this->tableName('message_threads') . " WHERE brand_id=? AND id=? AND status='active' LIMIT 1",
                        array($brandId, $threadId)
                    );
                    $threadCache[$threadId] = !empty($rawThread) ? $this->decorateThread($context, $rawThread) : array();
                }
                $thread = $threadCache[$threadId];
            }
            $out[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'thread_id' => $threadId,
                'thread_type' => (string) ($thread['thread_type'] ?? ''),
                'thread_title' => (string) ($thread['title'] ?? 'Conversation unavailable'),
                'thread_code' => (string) ($thread['code'] ?? ''),
                'parent_message_id' => !empty($row['parent_message_id']) ? (int) $row['parent_message_id'] : null,
                'body' => (string) ($row['body'] ?? ''),
                'scheduled_for_utc' => (string) ($row['scheduled_for_utc'] ?? ''),
                'timezone' => (string) ($row['timezone_name'] ?? 'UTC'),
                'status' => (string) ($row['status'] ?? 'pending'),
                'last_error' => (string) ($row['last_error'] ?? ''),
                'accessible' => $accessible ? 1 : 0,
            );
        }
        return $out;
    }

    public function updateScheduledMessage(array $context, int $scheduledMessageId, array $input): array
    {
        $this->requireMessagingSend($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $scheduledMessageId = max(0, $scheduledMessageId);
        $row = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('scheduled_messages') . ' WHERE brand_id=? AND sender_user_id=? AND id=? LIMIT 1',
            array($brandId, $userId, $scheduledMessageId)
        );
        if (empty($row)) {
            return $this->fail('Scheduled message not found.');
        }
        if (!in_array((string) ($row['status'] ?? ''), array('pending', 'failed'), true)) {
            return $this->fail('This scheduled message is already being delivered and can no longer be edited.');
        }
        $threadId = (int) ($row['thread_id'] ?? 0);
        if ($threadId <= 0 || !$this->canAccessThread($context, $threadId)) {
            return $this->fail('Conversation not found or access denied.');
        }

        $body = trim((string) ($input['body'] ?? $row['body'] ?? ''));
        if ($body === '') {
            return $this->fail('Scheduled message text cannot be empty.');
        }
        if ((function_exists('mb_strlen') ? mb_strlen($body) : strlen($body)) > 5000) {
            return $this->fail('Messages cannot exceed 5000 characters.');
        }
        $timezone = $this->normalTimezone((string) ($input['timezone'] ?? $row['timezone_name'] ?? 'UTC'));
        $scheduledForInput = trim((string) ($input['scheduled_for'] ?? ''));
        $scheduledForUtc = $scheduledForInput !== ''
            ? $this->localDateTimeToUtc($scheduledForInput, $timezone)
            : (string) ($row['scheduled_for_utc'] ?? '');
        if ($scheduledForUtc === '' || strtotime($scheduledForUtc . ' UTC') <= time() + 30) {
            return $this->fail('Scheduled delivery time must be in the future.', 422);
        }

        // Guard against the worker claiming this row between the status read above
        // and this write. Editing must never clear an active delivery lock.
        $affected = $this->executeAffected(
            'UPDATE ' . $this->tableName('scheduled_messages')
            . " SET body=?,scheduled_for_utc=?,timezone_name=?,status='pending',attempt_count=0,last_error=NULL,lock_token=NULL,locked_at_utc=NULL,cancelled_at_utc=NULL,updated_at=?"
            . " WHERE brand_id=? AND sender_user_id=? AND id=? AND status IN ('pending','failed') AND sent_message_id IS NULL",
            array($body, $scheduledForUtc, $timezone, $this->now(), $brandId, $userId, $scheduledMessageId)
        );
        if ($affected <= 0) {
            return $this->fail('This scheduled message is already being delivered and can no longer be edited.');
        }
        return $this->ok(array('scheduled_message_id' => $scheduledMessageId), 'Scheduled message updated.');
    }

    public function cancelScheduledMessage(array $context, int $scheduledMessageId): array
    {
        $this->requireMessagingView($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $scheduledMessageId = max(0, $scheduledMessageId);
        $row = $this->fetchOne(
            'SELECT status FROM ' . $this->tableName('scheduled_messages') . ' WHERE brand_id=? AND sender_user_id=? AND id=? LIMIT 1',
            array($brandId, $userId, $scheduledMessageId)
        );
        if (empty($row)) {
            return $this->fail('Scheduled message not found.');
        }
        if ((string) ($row['status'] ?? '') === 'processing') {
            return $this->fail('This message is already being delivered and can no longer be cancelled.');
        }
        if ((string) ($row['status'] ?? '') === 'sent') {
            return $this->fail('This message has already been sent.');
        }
        $affected = $this->executeAffected(
            'UPDATE ' . $this->tableName('scheduled_messages')
            . " SET status='cancelled',cancelled_at_utc=?,lock_token=NULL,locked_at_utc=NULL,updated_at=?"
            . " WHERE brand_id=? AND sender_user_id=? AND id=? AND status IN ('pending','failed') AND sent_message_id IS NULL",
            array(gmdate('Y-m-d H:i:s'), $this->now(), $brandId, $userId, $scheduledMessageId)
        );
        if ($affected <= 0) {
            return $this->fail('This message is already being delivered and can no longer be cancelled.');
        }
        return $this->ok(array('scheduled_message_id' => $scheduledMessageId), 'Scheduled message cancelled.');
    }

    /**
     * Server-side worker entry point. Safe for cron/task-scheduler execution.
     * It never trusts a browser session: at delivery time each sender is
     * revalidated against the live ERP user/brand/branch/module access rows and
     * against current thread membership (Team and Project channels re-run their
     * membership SQL, so a revoked member's scheduled message is not delivered).
     * Messaging itself stays a module-level capability, matching the web path.
     */
    public function dispatchDueMessaging(int $limit = 100): array
    {
        $this->requireMessagingSchema();
        $limit = max(1, min(500, $limit));
        return array(
            'scheduled_messages' => $this->dispatchDueScheduledMessages($limit),
            'reminders' => $this->dispatchDueMessageReminders($limit),
        );
    }

    private function dispatchDueScheduledMessages(int $limit): array
    {
        $nowUtc = gmdate('Y-m-d H:i:s');
        $staleUtc = gmdate('Y-m-d H:i:s', time() - 600);
        // A row whose processing repeatedly kills the worker must not be reclaimed
        // forever. Park it as failed once the attempt cap is reached.
        $this->executeStatement(
            'UPDATE ' . $this->tableName('scheduled_messages') . " SET status='failed',last_error='Dispatch attempt limit reached. Review and reschedule.',lock_token=NULL,locked_at_utc=NULL,updated_at=? WHERE status='processing' AND locked_at_utc IS NOT NULL AND locked_at_utc<? AND attempt_count>=" . self::MAX_DISPATCH_ATTEMPTS,
            array($this->now(), $staleUtc)
        );
        $this->executeStatement(
            'UPDATE ' . $this->tableName('scheduled_messages') . " SET status='pending',lock_token=NULL,locked_at_utc=NULL,updated_at=? WHERE status='processing' AND locked_at_utc IS NOT NULL AND locked_at_utc<? AND attempt_count<" . self::MAX_DISPATCH_ATTEMPTS,
            array($this->now(), $staleUtc)
        );
        $candidates = $this->fetchAll(
            'SELECT id FROM ' . $this->tableName('scheduled_messages') . " WHERE status='pending' AND scheduled_for_utc<=? ORDER BY scheduled_for_utc ASC,id ASC LIMIT " . $limit,
            array($nowUtc)
        );
        $stats = array('due' => count($candidates), 'sent' => 0, 'failed' => 0, 'skipped' => 0);
        foreach ($candidates as $candidate) {
            $id = (int) ($candidate['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $token = $this->workerToken();
            // Conditional claim: only the worker that actually changed the row proceeds.
            $claimed = $this->executeAffected(
                'UPDATE ' . $this->tableName('scheduled_messages') . " SET status='processing',lock_token=?,locked_at_utc=?,attempt_count=attempt_count+1,updated_at=? WHERE id=? AND status='pending' AND scheduled_for_utc<=? AND sent_message_id IS NULL",
                array($token, $nowUtc, $this->now(), $id, $nowUtc)
            );
            if ($claimed <= 0) {
                $stats['skipped']++;
                continue;
            }
            $row = $this->fetchOne(
                'SELECT * FROM ' . $this->tableName('scheduled_messages') . " WHERE id=? AND status='processing' AND lock_token=? LIMIT 1",
                array($id, $token)
            );
            if (empty($row)) {
                $stats['skipped']++;
                continue;
            }
            if ((int) ($row['sent_message_id'] ?? 0) > 0) {
                // Already delivered by an earlier run; never send twice.
                $this->updateRows($this->tableName('scheduled_messages'), array(
                    'status' => 'sent',
                    'lock_token' => null,
                    'locked_at_utc' => null,
                    'updated_at' => $this->now(),
                ), array('id' => $id, 'lock_token' => $token));
                $stats['skipped']++;
                continue;
            }

            try {
                $context = $this->buildBackgroundMessagingContext(
                    (int) ($row['brand_id'] ?? 0),
                    (int) ($row['sender_user_id'] ?? 0),
                    (int) ($row['branch_id'] ?? 0)
                );
                if (empty($context)) {
                    throw new \RuntimeException('Sender no longer has active PMS access.');
                }
                // The message insert and the schedule marker must commit together.
                // A crash anywhere in between rolls back both, so a restart can
                // never deliver the same scheduled message twice.
                $this->beginTransaction();
                try {
                    $result = $this->sendMessage($context, array(
                        'thread_id' => (int) ($row['thread_id'] ?? 0),
                        'parent_message_id' => (int) ($row['parent_message_id'] ?? 0),
                        'body' => (string) ($row['body'] ?? ''),
                    ));
                    if (empty($result['success'])) {
                        throw new \RuntimeException((string) ($result['message'] ?? 'Scheduled delivery failed.'));
                    }
                    $sentMessageId = (int) (($result['data']['message_id'] ?? 0));
                    if ($sentMessageId <= 0) {
                        throw new \RuntimeException('Scheduled delivery did not return a message id.');
                    }
                    $this->updateRows($this->tableName('scheduled_messages'), array(
                        'status' => 'sent',
                        'sent_message_id' => $sentMessageId,
                        'sent_at_utc' => gmdate('Y-m-d H:i:s'),
                        'last_error' => null,
                        'lock_token' => null,
                        'locked_at_utc' => null,
                        'updated_at' => $this->now(),
                    ), array('id' => $id, 'lock_token' => $token));
                    $this->commit();
                } catch (\Throwable $inner) {
                    $this->rollback();
                    throw $inner;
                }
                $stats['sent']++;
            } catch (\Throwable $e) {
                $this->updateRows($this->tableName('scheduled_messages'), array(
                    'status' => 'failed',
                    'last_error' => $this->shortWorkerError($e->getMessage()),
                    'lock_token' => null,
                    'locked_at_utc' => null,
                    'updated_at' => $this->now(),
                ), array('id' => $id, 'lock_token' => $token));
                log_message('error', 'PMS scheduled message #' . $id . ' failed: ' . $e->getMessage());
                $stats['failed']++;
            }
        }
        return $stats;
    }

    private function dispatchDueMessageReminders(int $limit): array
    {
        $nowUtc = gmdate('Y-m-d H:i:s');
        $staleUtc = gmdate('Y-m-d H:i:s', time() - 600);
        $this->executeStatement(
            'UPDATE ' . $this->tableName('message_reminders') . " SET status='pending',lock_token=NULL,locked_at_utc=NULL,updated_at=? WHERE status='processing' AND locked_at_utc IS NOT NULL AND locked_at_utc<?",
            array($this->now(), $staleUtc)
        );
        $candidates = $this->fetchAll(
            'SELECT id FROM ' . $this->tableName('message_reminders') . " WHERE status='pending' AND remind_at_utc<=? ORDER BY remind_at_utc ASC,id ASC LIMIT " . $limit,
            array($nowUtc)
        );
        $stats = array('due' => count($candidates), 'triggered' => 0, 'failed' => 0, 'skipped' => 0);
        foreach ($candidates as $candidate) {
            $id = (int) ($candidate['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $token = $this->workerToken();
            $claimed = $this->executeAffected(
                'UPDATE ' . $this->tableName('message_reminders') . " SET status='processing',lock_token=?,locked_at_utc=?,updated_at=? WHERE id=? AND status='pending' AND remind_at_utc<=?",
                array($token, $nowUtc, $this->now(), $id, $nowUtc)
            );
            if ($claimed <= 0) {
                $stats['skipped']++;
                continue;
            }
            $row = $this->fetchOne(
                'SELECT * FROM ' . $this->tableName('message_reminders') . " WHERE id=? AND status='processing' AND lock_token=? LIMIT 1",
                array($id, $token)
            );
            if (empty($row)) {
                $stats['skipped']++;
                continue;
            }

            try {
                $context = $this->buildBackgroundMessagingContext(
                    (int) ($row['brand_id'] ?? 0),
                    (int) ($row['user_id'] ?? 0),
                    0,
                    false
                );
                if (empty($context)) {
                    throw new \RuntimeException('User no longer has active PMS access.');
                }
                $threadId = (int) ($row['thread_id'] ?? 0);
                $messageId = (int) ($row['message_id'] ?? 0);
                if ($threadId <= 0 || $messageId <= 0 || !$this->canAccessThread($context, $threadId)) {
                    throw new \RuntimeException('Original conversation is no longer accessible.');
                }
                $message = $this->fetchOne(
                    'SELECT sender_id,body,has_attachments FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
                    array((int) $row['brand_id'], $threadId, $messageId)
                );
                if (empty($message)) {
                    throw new \RuntimeException('Original message is no longer available.');
                }
                $rawThread = $this->fetchOne(
                    'SELECT * FROM ' . $this->tableName('message_threads') . " WHERE brand_id=? AND id=? AND status='active' LIMIT 1",
                    array((int) $row['brand_id'], $threadId)
                );
                $thread = !empty($rawThread) ? $this->decorateThread($context, $rawThread) : array();
                $sender = $this->erpUsersByIds(array((int) ($message['sender_id'] ?? 0)));
                $senderName = (string) (($sender[(int) ($message['sender_id'] ?? 0)]['display_name'] ?? null) ?: 'ERP User');
                $preview = $this->previewText((string) ($message['body'] ?? ''));
                if ($preview === '' && !empty($message['has_attachments'])) {
                    $preview = 'Attachment';
                }
                $notificationId = (new ProjectManagementNotificationModel())->createNotification(array(
                    'brand_id' => (int) $row['brand_id'],
                    'recipient_user_id' => (int) $row['user_id'],
                    'actor_user_id' => 0,
                    'actor_name' => 'PMS Reminder',
                    'notification_type' => 'message_reminder',
                    'category' => 'messages',
                    'title' => 'Follow up: ' . (string) ($thread['title'] ?? 'Message'),
                    'body' => ($senderName !== '' ? $senderName . ': ' : '') . $preview,
                    'context_type' => 'message_thread',
                    'context_id' => $threadId,
                    'context_sub_id' => $messageId,
                    'target_page' => 'messages',
                    'target_mode' => 'message_thread',
                    'source_key' => 'message_reminder:' . $id . ':' . sha1((string) ($row['remind_at_utc'] ?? '')),
                ));
                if ($notificationId <= 0) {
                    throw new \RuntimeException('PMS notification could not be created.');
                }
                $this->updateRows($this->tableName('message_reminders'), array(
                    'status' => 'sent',
                    'triggered_at_utc' => gmdate('Y-m-d H:i:s'),
                    'last_error' => null,
                    'lock_token' => null,
                    'locked_at_utc' => null,
                    'updated_at' => $this->now(),
                ), array('id' => $id, 'lock_token' => $token));
                $stats['triggered']++;
            } catch (\Throwable $e) {
                $this->updateRows($this->tableName('message_reminders'), array(
                    'status' => 'failed',
                    'last_error' => $this->shortWorkerError($e->getMessage()),
                    'lock_token' => null,
                    'locked_at_utc' => null,
                    'updated_at' => $this->now(),
                ), array('id' => $id, 'lock_token' => $token));
                log_message('error', 'PMS message reminder #' . $id . ' failed: ' . $e->getMessage());
                $stats['failed']++;
            }
        }
        return $stats;
    }

    public function markRead(array $context, int $threadId, int $messageId = 0): array
    {
        $this->requireMessagingView($context);
        if ($threadId <= 0 || !$this->canAccessThread($context, $threadId)) {
            return $this->fail('Conversation not found or access denied.');
        }
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $readAll = $messageId <= 0;
        if ($readAll) {
            $messageId = (int) $this->scalar(
                'SELECT COALESCE(MAX(id),0) FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? AND deleted_at IS NULL',
                array($brandId, $threadId),
                0
            );
        }
        $this->ensureThreadMember($brandId, $threadId, $userId, 'member');
        $now = $this->now();
        $remainingUnread = !$readAll && $messageId > 0 ? (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? AND id>? AND sender_id<>? AND deleted_at IS NULL',
            array($brandId, $threadId, $messageId, $userId),
            0
        ) : 0;
        $this->executeStatement(
            'UPDATE ' . $this->tableName('message_thread_members') . ' SET last_read_message_id=?, last_read_at=?, unread_count=?, updated_at=? WHERE brand_id=? AND thread_id=? AND user_id=?',
            array($messageId > 0 ? $messageId : null, $now, max(0, $remainingUnread), $now, $brandId, $threadId, $userId)
        );
        if ($readAll) {
            $this->executeStatement(
                'UPDATE ' . $this->tableName('message_mentions') . ' SET read_at=? WHERE brand_id=? AND thread_id=? AND recipient_user_id=? AND read_at IS NULL',
                array($now, $brandId, $threadId, $userId)
            );
        } elseif ($messageId > 0) {
            $this->executeStatement(
                'UPDATE ' . $this->tableName('message_mentions') . ' SET read_at=? WHERE brand_id=? AND thread_id=? AND recipient_user_id=? AND message_id<=? AND read_at IS NULL',
                array($now, $brandId, $threadId, $userId, $messageId)
            );
        }
        try {
            (new ProjectManagementNotificationService())->markMessageThreadRead($context, $threadId, $readAll ? 0 : $messageId);
        } catch (\Throwable $ignore) {
            // Messaging read state remains authoritative even if Notifications is unavailable.
        }
        return $this->ok(array('counts' => $this->getSummaryCounts($context)), 'Conversation marked as read.');
    }

    public function validateAttachmentTarget(array $context, int $messageId): array
    {
        $this->requireMessagingSend($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $message = $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $messageId)
        );
        if (empty($message) || !$this->canAccessThread($context, (int) ($message['thread_id'] ?? 0))) {
            return $this->fail('Message not found or access denied.');
        }
        if ((int) ($message['sender_id'] ?? 0) !== $userId) {
            return $this->fail('You can only attach files to your own message.');
        }
        $count = (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('message_attachments') . ' WHERE brand_id=? AND message_id=? AND deleted_at IS NULL',
            array($brandId, $messageId),
            0
        );
        if ($count >= 5) {
            return $this->fail('A message can contain up to 5 active attachments.');
        }
        return $this->ok(array('thread_id' => (int) $message['thread_id'], 'message_id' => $messageId), 'Attachment target validated.');
    }

    public function createAttachment(array $context, int $messageId, array $file): array
    {
        $target = $this->validateAttachmentTarget($context, $messageId);
        if (empty($target['success'])) {
            return $target;
        }
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $threadId = (int) ($target['data']['thread_id'] ?? 0);
        $id = $this->insertRow($this->tableName('message_attachments'), array(
            'brand_id' => $brandId,
            'thread_id' => $threadId,
            'message_id' => $messageId,
            'uploaded_by_user_id' => $userId,
            'storage_reference' => (string) ($file['storage_reference'] ?? ''),
            'file_name' => (string) ($file['file_name'] ?? ''),
            'original_file_name' => (string) ($file['original_file_name'] ?? 'Attachment'),
            'mime_type' => $this->nullIfEmpty($file['mime_type'] ?? ''),
            'extension' => $this->nullIfEmpty($file['extension'] ?? ''),
            'size_bytes' => max(0, (int) ($file['file_size'] ?? 0)),
            'checksum_sha256' => $this->nullIfEmpty($file['checksum_sha256'] ?? ''),
            'created_at' => $this->now(),
            'deleted_at' => null,
        ));
        if ($id <= 0) {
            return $this->fail('Unable to save message attachment.');
        }
        $this->updateRows($this->tableName('messages'), array('has_attachments' => 1, 'updated_at' => $this->now()), array('brand_id' => $brandId, 'id' => $messageId));
        $message = $this->fetchOne('SELECT body FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $messageId));
        if (trim((string) ($message['body'] ?? '')) === '') {
            $this->updateRows($this->tableName('message_threads'), array(
                'last_message_preview' => 'Attachment: ' . (string) ($file['original_file_name'] ?? 'File'),
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => $threadId, 'last_message_id' => $messageId));
        }
        $thread = array();
        try {
            $thread = $this->getThread($context, $threadId);
        } catch (\Throwable $e) {
            log_message('error', 'PMS message attachment thread enrichment failed: ' . $e->getMessage());
        }
        return $this->ok(array('attachment_id' => $id, 'thread' => $thread), 'Attachment added.');
    }

    /** True when a message attachment row already owns this storage key. */
    public function messageAttachmentStorageReferenceExists(string $storageReference): bool
    {
        $storageReference = trim($storageReference);
        if ($storageReference === '' || !$this->tableExists($this->tableName('message_attachments'))) {
            return false;
        }
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('message_attachments') . ' WHERE storage_reference = ? AND deleted_at IS NULL LIMIT 1',
            array($storageReference),
            0
        ) > 0;
    }

    public function getAttachment(array $context, int $attachmentId): array
    {
        $this->requireMessagingView($context);
        $brandId = $this->brandId($context);
        $row = $this->fetchOne(
            'SELECT a.*, m.deleted_at AS message_deleted_at FROM ' . $this->tableName('message_attachments') . ' a ' .
            'INNER JOIN ' . $this->tableName('messages') . ' m ON m.id=a.message_id AND m.brand_id=a.brand_id ' .
            'WHERE a.brand_id=? AND a.id=? AND a.deleted_at IS NULL AND m.deleted_at IS NULL LIMIT 1',
            array($brandId, $attachmentId)
        );
        if (empty($row) || !$this->canAccessThread($context, (int) ($row['thread_id'] ?? 0))) {
            return array();
        }
        return $row;
    }

    public function getSummaryCounts(array $context): array
    {
        if (!$this->canView($context)) {
            return array('unread_threads' => 0, 'unread_messages' => 0, 'unread_mentions' => 0);
        }
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $rows = $this->fetchAll(
            'SELECT tm.thread_id,tm.unread_count,t.thread_type,t.source_id FROM ' . $this->tableName('message_thread_members') . ' tm ' .
            'INNER JOIN ' . $this->tableName('message_threads') . " t ON t.id=tm.thread_id AND t.brand_id=tm.brand_id AND t.status='active' " .
            "WHERE tm.brand_id=? AND tm.user_id=? AND tm.status='active'",
            array($brandId, $userId)
        );
        $unreadThreads = 0;
        $unreadMessages = 0;
        $accessibleThreadIds = array();
        foreach ($rows as $row) {
            if (!$this->threadSourceAccessByRow($context, $row)) {
                continue;
            }
            $threadId = (int) ($row['thread_id'] ?? 0);
            if ($threadId > 0) {
                $accessibleThreadIds[$threadId] = $threadId;
            }
            $count = max(0, (int) ($row['unread_count'] ?? 0));
            $unreadMessages += $count;
            if ($count > 0) {
                $unreadThreads++;
            }
        }
        $unreadMentions = 0;
        if (!empty($accessibleThreadIds)) {
            $threadIds = array_values($accessibleThreadIds);
            $placeholders = implode(',', array_fill(0, count($threadIds), '?'));
            $unreadMentions = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('message_mentions') . ' WHERE brand_id=? AND recipient_user_id=? AND read_at IS NULL AND thread_id IN (' . $placeholders . ')',
                array_merge(array($brandId, $userId), $threadIds),
                0
            );
        }
        return array(
            'unread_threads' => $unreadThreads,
            'unread_messages' => $unreadMessages,
            'unread_mentions' => $unreadMentions,
        );
    }

    private function getDirectThreads(array $context): array
    {
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $rows = $this->fetchAll(
            'SELECT t.*,tm.unread_count,tm.last_read_at FROM ' . $this->tableName('message_thread_members') . ' tm ' .
            'INNER JOIN ' . $this->tableName('message_threads') . " t ON t.id=tm.thread_id AND t.brand_id=tm.brand_id AND t.status='active' AND t.thread_type='direct' " .
            "WHERE tm.brand_id=? AND tm.user_id=? AND tm.status='active' ORDER BY COALESCE(t.last_message_at,t.created_at) DESC,t.id DESC LIMIT 80",
            array($brandId, $userId)
        );
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->decorateThread($context, $row);
        }
        return $out;
    }

    private function getAvailableTeamChannels(array $context): array
    {
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $rows = $this->fetchAll(
            'SELECT DISTINCT t.id,t.team_code,t.team_name,t.lead_user_id FROM ' . $this->tableName('teams') . ' t ' .
            'LEFT JOIN ' . $this->tableName('team_members') . " tm ON tm.team_id=t.id AND tm.brand_id=t.brand_id AND tm.user_id=? AND tm.status='active' " .
            "WHERE t.brand_id=? AND t.status='active' AND (t.lead_user_id=? OR tm.id IS NOT NULL) ORDER BY t.team_name ASC",
            array($userId, $brandId, $userId)
        );
        $out = array();
        foreach ($rows as $row) {
            $thread = $this->fetchOne(
                'SELECT t.id,t.last_message_at,t.last_message_preview,COALESCE(tm.unread_count,0) AS unread_count FROM ' . $this->tableName('message_threads') . ' t ' .
                'LEFT JOIN ' . $this->tableName('message_thread_members') . " tm ON tm.thread_id=t.id AND tm.brand_id=t.brand_id AND tm.user_id=? AND tm.status='active' " .
                "WHERE t.brand_id=? AND t.thread_type='team' AND t.source_id=? AND t.status='active' LIMIT 1",
                array($userId, $brandId, (int) $row['id'])
            );
            $out[] = array(
                'channel_type' => 'team',
                'source_id' => (int) $row['id'],
                'thread_id' => (int) ($thread['id'] ?? 0),
                'code' => (string) ($row['team_code'] ?? ''),
                'title' => (string) ($row['team_name'] ?? 'Team'),
                'last_message_at' => $thread['last_message_at'] ?? null,
                'last_message_preview' => (string) ($thread['last_message_preview'] ?? ''),
                'unread_count' => max(0, (int) ($thread['unread_count'] ?? 0)),
            );
        }
        return $out;
    }

    private function getAvailableProjectChannels(array $context): array
    {
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $rows = $this->fetchAll(
            'SELECT DISTINCT p.id,p.project_code,p.title,p.owner_user_id FROM ' . $this->tableName('projects') . ' p ' .
            'LEFT JOIN ' . $this->tableName('project_members') . " pm ON pm.project_id=p.id AND pm.brand_id=p.brand_id AND pm.user_id=? AND pm.status='active' " .
            "WHERE p.brand_id=? AND p.deleted_at IS NULL AND LOWER(COALESCE(p.status,'')) NOT IN ('archived','cancelled','completed') AND (p.owner_user_id=? OR pm.id IS NOT NULL) ORDER BY p.title ASC",
            array($userId, $brandId, $userId)
        );
        $out = array();
        foreach ($rows as $row) {
            $thread = $this->fetchOne(
                'SELECT t.id,t.last_message_at,t.last_message_preview,COALESCE(tm.unread_count,0) AS unread_count FROM ' . $this->tableName('message_threads') . ' t ' .
                'LEFT JOIN ' . $this->tableName('message_thread_members') . " tm ON tm.thread_id=t.id AND tm.brand_id=t.brand_id AND tm.user_id=? AND tm.status='active' " .
                "WHERE t.brand_id=? AND t.thread_type='project' AND t.source_id=? AND t.status='active' LIMIT 1",
                array($userId, $brandId, (int) $row['id'])
            );
            $out[] = array(
                'channel_type' => 'project',
                'source_id' => (int) $row['id'],
                'thread_id' => (int) ($thread['id'] ?? 0),
                'code' => (string) ($row['project_code'] ?? ''),
                'title' => (string) ($row['title'] ?? 'Project'),
                'last_message_at' => $thread['last_message_at'] ?? null,
                'last_message_preview' => (string) ($thread['last_message_preview'] ?? ''),
                'unread_count' => max(0, (int) ($thread['unread_count'] ?? 0)),
            );
        }
        return $out;
    }

    private function getMessages(array $context, int $threadId, string $search = '', int $focusMessageId = 0): array
    {
        $brandId = $this->brandId($context);
        $search = trim($search);
        $rows = array();

        if ($search !== '') {
            $rows = $this->fetchAll(
                'SELECT * FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? AND body LIKE ? ORDER BY id DESC LIMIT 500',
                array($brandId, $threadId, '%' . $search . '%')
            );
            $rows = array_reverse($rows);
        } elseif ($focusMessageId > 0) {
            $target = $this->fetchOne(
                'SELECT id FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? AND id=? LIMIT 1',
                array($brandId, $threadId, $focusMessageId)
            );
            if (!empty($target)) {
                $before = $this->fetchAll(
                    'SELECT * FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? AND id<=? ORDER BY id DESC LIMIT 250',
                    array($brandId, $threadId, $focusMessageId)
                );
                $after = $this->fetchAll(
                    'SELECT * FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? AND id>? ORDER BY id ASC LIMIT 250',
                    array($brandId, $threadId, $focusMessageId)
                );
                $rows = array_merge(array_reverse($before), $after);
            }
        }

        if ($search !== '' && empty($rows)) {
            return array();
        }
        if (empty($rows)) {
            $rows = $this->fetchAll(
                'SELECT * FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? ORDER BY id DESC LIMIT 500',
                array($brandId, $threadId)
            );
            $rows = array_reverse($rows);
        }
        if (empty($rows)) {
            return array();
        }
        $senderIds = array();
        $messageIds = array();
        foreach ($rows as $row) {
            $senderIds[(int) ($row['sender_id'] ?? 0)] = true;
            $messageIds[] = (int) ($row['id'] ?? 0);
        }
        $users = $this->erpUsersByIds(array_keys($senderIds));
        $attachments = $this->attachmentsByMessageIds($brandId, $threadId, $messageIds);
        $mentions = $this->mentionsByMessageIds($brandId, $messageIds);
        $contextCards = (new ProjectManagementMessageContextModel())->messageContexts($context, $messageIds);
        $saved = $this->savedMessageMap($brandId, $this->userId($context), $messageIds);
        $pinned = $this->pinnedMessageMap($brandId, $threadId, $messageIds);
        $reactions = $this->reactionMap($brandId, $this->userId($context), $messageIds);

        $out = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $senderId = (int) ($row['sender_id'] ?? 0);
            $deleted = !empty($row['deleted_at']);
            $sender = $users[$senderId] ?? array('user_id' => $senderId, 'display_name' => 'ERP User #' . $senderId, 'email' => '');
            $out[] = array(
                'id' => $id,
                'thread_id' => $threadId,
                'sender_id' => $senderId,
                'sender_name' => (string) ($sender['display_name'] ?? 'ERP User'),
                'sender_email' => (string) ($sender['email'] ?? ''),
                'parent_message_id' => !empty($row['parent_message_id']) ? (int) $row['parent_message_id'] : null,
                'message_type' => (string) ($row['message_type'] ?? 'text'),
                'body' => $deleted ? '' : (string) ($row['body'] ?? ''),
                'has_attachments' => !$deleted && !empty($attachments[$id]) ? 1 : 0,
                'attachments' => $deleted ? array() : ($attachments[$id] ?? array()),
                'mentions' => $deleted ? array() : ($mentions[$id] ?? array()),
                'contexts' => $deleted ? array() : ($contextCards[$id] ?? array()),
                'is_saved' => !$deleted && !empty($saved[$id]) ? 1 : 0,
                'is_pinned' => !$deleted && !empty($pinned[$id]) ? 1 : 0,
                'reactions' => $deleted ? array() : ($reactions[$id] ?? array()),
                'is_deleted' => $deleted ? 1 : 0,
                'is_mine' => $senderId === $this->userId($context) ? 1 : 0,
                'edited_at' => $row['edited_at'] ?? null,
                'created_at' => $row['created_at'] ?? null,
                'updated_at' => $row['updated_at'] ?? null,
            );
        }
        return $out;
    }

    private function decorateThread(array $context, array $thread): array
    {
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $threadId = (int) ($thread['id'] ?? 0);
        $type = (string) ($thread['thread_type'] ?? 'direct');
        $title = trim((string) ($thread['title'] ?? ''));
        $subtitle = '';
        $code = '';
        $threadCanSend = true;

        if ($type === 'direct') {
            $memberRows = $this->fetchAll(
                'SELECT user_id FROM ' . $this->tableName('message_thread_members') . " WHERE brand_id=? AND thread_id=? AND status='active' ORDER BY id ASC",
                array($brandId, $threadId)
            );
            $otherId = 0;
            foreach ($memberRows as $member) {
                $candidate = (int) ($member['user_id'] ?? 0);
                if ($candidate > 0 && $candidate !== $userId) {
                    $otherId = $candidate;
                    break;
                }
            }
            $activeOther = $otherId > 0 ? $this->erpUserForMessaging($brandId, $otherId, true) : array();
            $other = !empty($activeOther) ? $activeOther : ($otherId > 0 ? $this->erpUserForMessaging($brandId, $otherId, false) : array());
            $threadCanSend = !empty($activeOther);
            $title = (string) ($other['display_name'] ?? ($title !== '' ? $title : 'Direct Message'));
            $subtitle = !empty($activeOther) ? (string) ($other['email'] ?? 'PMS user') : 'PMS access inactive';
            $thread['other_user_id'] = $otherId;
        } elseif ($type === 'team') {
            $source = $this->channelSource($brandId, 'team', (int) ($thread['source_id'] ?? 0));
            if (!empty($source)) {
                $title = (string) ($source['title'] ?? $title);
                $code = (string) ($source['code'] ?? '');
            }
            $subtitle = 'Team channel';
        } elseif ($type === 'project') {
            $source = $this->channelSource($brandId, 'project', (int) ($thread['source_id'] ?? 0));
            if (!empty($source)) {
                $title = (string) ($source['title'] ?? $title);
                $code = (string) ($source['code'] ?? '');
            }
            $subtitle = 'Project channel';
        }

        $member = $this->fetchOne(
            'SELECT unread_count,last_read_message_id,last_read_at FROM ' . $this->tableName('message_thread_members') . ' WHERE brand_id=? AND thread_id=? AND user_id=? LIMIT 1',
            array($brandId, $threadId, $userId)
        );
        return array(
            'id' => $threadId,
            'thread_type' => $type,
            'source_id' => !empty($thread['source_id']) ? (int) $thread['source_id'] : null,
            'title' => $title !== '' ? $title : 'Conversation',
            'subtitle' => $subtitle,
            'code' => $code,
            'last_message_id' => !empty($thread['last_message_id']) ? (int) $thread['last_message_id'] : null,
            'last_message_at' => $thread['last_message_at'] ?? null,
            'last_message_preview' => (string) ($thread['last_message_preview'] ?? ''),
            'unread_count' => max(0, (int) ($member['unread_count'] ?? ($thread['unread_count'] ?? 0))),
            'last_read_at' => $member['last_read_at'] ?? null,
            'can_send' => ($this->canSend($context) && $threadCanSend) ? 1 : 0,
        ) + (isset($thread['other_user_id']) ? array('other_user_id' => (int) $thread['other_user_id']) : array());
    }

    private function getMentionables(array $context, array $thread): array
    {
        $type = (string) ($thread['thread_type'] ?? 'direct');
        $brandId = $this->brandId($context);
        $threadId = (int) ($thread['id'] ?? 0);
        $sourceId = (int) ($thread['source_id'] ?? 0);
        $userIds = array();
        $teams = array();

        if ($type === 'direct') {
            $rows = $this->fetchAll('SELECT user_id FROM ' . $this->tableName('message_thread_members') . " WHERE brand_id=? AND thread_id=? AND status='active'", array($brandId, $threadId));
            foreach ($rows as $row) {
                $id = (int) ($row['user_id'] ?? 0);
                if ($id > 0) $userIds[$id] = true;
            }
        } elseif ($type === 'team') {
            foreach ($this->channelMemberUserIds($brandId, 'team', $sourceId) as $id) {
                $userIds[$id] = true;
            }
            $source = $this->channelSource($brandId, 'team', $sourceId);
            if (!empty($source)) {
                $teams[] = array('type' => 'team', 'id' => $sourceId, 'name' => (string) ($source['title'] ?? 'Team'), 'detail' => 'Team mention');
            }
        } elseif ($type === 'project') {
            foreach ($this->channelMemberUserIds($brandId, 'project', $sourceId) as $id) {
                $userIds[$id] = true;
            }
            $teamRows = $this->fetchAll(
                'SELECT DISTINCT t.id,t.team_name,t.team_code FROM ' . $this->tableName('project_teams') . ' pt ' .
                'INNER JOIN ' . $this->tableName('teams') . " t ON t.id=pt.team_id AND t.brand_id=pt.brand_id AND t.status='active' " .
                "WHERE pt.brand_id=? AND pt.project_id=? AND pt.status='active' ORDER BY t.team_name ASC",
                array($brandId, $sourceId)
            );
            foreach ($teamRows as $row) {
                $teams[] = array('type' => 'team', 'id' => (int) $row['id'], 'name' => (string) ($row['team_name'] ?? 'Team'), 'detail' => (string) ($row['team_code'] ?? 'Project Team'));
            }
        }

        $usersById = $this->erpUsersByIds(array_keys($userIds));
        $users = array();
        $currentUserId = $this->userId($context);
        foreach ($usersById as $id => $user) {
            if ((int) $id === $currentUserId) {
                continue;
            }
            $users[] = array(
                'type' => 'user',
                'id' => (int) $id,
                'name' => (string) ($user['display_name'] ?? 'ERP User'),
                'detail' => (string) ($user['email'] ?? 'PMS user'),
            );
        }
        usort($users, function ($a, $b) {
            return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });
        return array('users' => $users, 'teams' => $teams);
    }

    private function saveMentions(array $context, array $thread, int $messageId, string $body): void
    {
        if ($body === '' || $messageId <= 0) {
            return;
        }
        preg_match_all('/@\[([^\]]{1,160})\]\((user|team):(\d+)\)/u', $body, $matches, PREG_SET_ORDER);
        if (empty($matches)) {
            return;
        }
        $mentionables = $this->getMentionables($context, $thread);
        $allowedUsers = array();
        foreach ($mentionables['users'] as $user) {
            $allowedUsers[(int) ($user['id'] ?? 0)] = true;
        }
        $allowedTeams = array();
        foreach ($mentionables['teams'] as $team) {
            $allowedTeams[(int) ($team['id'] ?? 0)] = true;
        }
        $brandId = $this->brandId($context);
        $threadId = (int) ($thread['id'] ?? 0);
        $senderId = $this->userId($context);
        $seen = array();
        foreach ($matches as $match) {
            $type = (string) ($match[2] ?? '');
            $entityId = (int) ($match[3] ?? 0);
            if ($entityId <= 0) continue;
            $recipients = array();
            if ($type === 'user' && !empty($allowedUsers[$entityId])) {
                $recipients[] = $entityId;
            } elseif ($type === 'team' && !empty($allowedTeams[$entityId])) {
                $recipients = $this->teamMentionRecipients($brandId, $thread, $entityId);
            }
            foreach ($recipients as $recipientId) {
                $recipientId = (int) $recipientId;
                if ($recipientId <= 0 || $recipientId === $senderId) continue;
                $key = $type . ':' . $entityId . ':' . $recipientId;
                if (isset($seen[$key])) continue;
                $seen[$key] = true;
                $this->insertRow($this->tableName('message_mentions'), array(
                    'brand_id' => $brandId,
                    'thread_id' => $threadId,
                    'message_id' => $messageId,
                    'mention_type' => $type,
                    'mention_entity_id' => $entityId,
                    'recipient_user_id' => $recipientId,
                    'created_at' => $this->now(),
                    'read_at' => null,
                ));
            }
        }
    }

    private function teamMentionRecipients(int $brandId, array $thread, int $teamId): array
    {
        $type = (string) ($thread['thread_type'] ?? 'direct');
        $sourceId = (int) ($thread['source_id'] ?? 0);
        $rows = array();
        if ($type === 'team' && $sourceId === $teamId) {
            return $this->channelMemberUserIds($brandId, 'team', $teamId);
        }
        if ($type === 'project') {
            $rows = $this->fetchAll(
                'SELECT DISTINCT ptm.user_id FROM ' . $this->tableName('project_team_members') . ' ptm ' .
                "WHERE ptm.brand_id=? AND ptm.project_id=? AND ptm.team_id=? AND ptm.status='active'",
                array($brandId, $sourceId, $teamId)
            );
        }
        $ids = array();
        foreach ($rows as $row) {
            $id = (int) ($row['user_id'] ?? 0);
            if ($id > 0) $ids[$id] = $id;
        }
        return array_values($ids);
    }

    private function messageForEnhancementAction(array $context, int $messageId): array
    {
        if ($messageId <= 0) {
            return array();
        }
        $brandId = $this->brandId($context);
        $row = $this->fetchOne(
            'SELECT id,thread_id,sender_id,body,message_type,has_attachments,created_at FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $messageId)
        );
        if (empty($row) || !$this->canAccessThread($context, (int) ($row['thread_id'] ?? 0))) {
            return array();
        }
        return $row;
    }

    private function allowedReactionMap(): array
    {
        return array(
            'like' => '👍',
            'love' => '❤️',
            'done' => '✅',
            'eyes' => '👀',
            'celebrate' => '🎉',
        );
    }

    private function savedMessageMap(int $brandId, int $userId, array $messageIds): array
    {
        $messageIds = array_values(array_unique(array_filter(array_map('intval', $messageIds))));
        if ($brandId <= 0 || $userId <= 0 || empty($messageIds)) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
        $params = array_merge(array($brandId, $userId), $messageIds);
        $rows = $this->fetchAll(
            'SELECT message_id FROM ' . $this->tableName('message_saves') . ' WHERE brand_id=? AND user_id=? AND message_id IN (' . $placeholders . ')',
            $params
        );
        $map = array();
        foreach ($rows as $row) {
            $id = (int) ($row['message_id'] ?? 0);
            if ($id > 0) {
                $map[$id] = true;
            }
        }
        return $map;
    }

    private function pinnedMessageMap(int $brandId, int $threadId, array $messageIds): array
    {
        $messageIds = array_values(array_unique(array_filter(array_map('intval', $messageIds))));
        if ($brandId <= 0 || $threadId <= 0 || empty($messageIds)) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
        $params = array_merge(array($brandId, $threadId), $messageIds);
        $rows = $this->fetchAll(
            'SELECT message_id FROM ' . $this->tableName('message_pins') . ' WHERE brand_id=? AND thread_id=? AND message_id IN (' . $placeholders . ')',
            $params
        );
        $map = array();
        foreach ($rows as $row) {
            $id = (int) ($row['message_id'] ?? 0);
            if ($id > 0) {
                $map[$id] = true;
            }
        }
        return $map;
    }

    private function reactionMap(int $brandId, int $currentUserId, array $messageIds): array
    {
        $messageIds = array_values(array_unique(array_filter(array_map('intval', $messageIds))));
        if ($brandId <= 0 || empty($messageIds)) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
        $params = array_merge(array($brandId), $messageIds);
        $rows = $this->fetchAll(
            'SELECT message_id,reaction_key,user_id FROM ' . $this->tableName('message_reactions') . ' WHERE brand_id=? AND message_id IN (' . $placeholders . ') ORDER BY id ASC',
            $params
        );
        $allowed = $this->allowedReactionMap();
        $grouped = array();
        foreach ($rows as $row) {
            $messageId = (int) ($row['message_id'] ?? 0);
            $key = (string) ($row['reaction_key'] ?? '');
            if ($messageId <= 0 || !isset($allowed[$key])) {
                continue;
            }
            if (!isset($grouped[$messageId])) {
                $grouped[$messageId] = array();
            }
            if (!isset($grouped[$messageId][$key])) {
                $grouped[$messageId][$key] = array(
                    'key' => $key,
                    'emoji' => $allowed[$key],
                    'count' => 0,
                    'reacted_by_me' => 0,
                );
            }
            $grouped[$messageId][$key]['count']++;
            if ((int) ($row['user_id'] ?? 0) === $currentUserId) {
                $grouped[$messageId][$key]['reacted_by_me'] = 1;
            }
        }
        $out = array();
        foreach ($grouped as $messageId => $items) {
            $out[$messageId] = array_values($items);
        }
        return $out;
    }

    private function getPinnedMessagesForThread(array $context, int $threadId): array
    {
        $brandId = $this->brandId($context);
        if ($brandId <= 0 || $threadId <= 0 || !$this->canAccessThread($context, $threadId)) {
            return array();
        }
        $rows = $this->fetchAll(
            'SELECT p.message_id,p.pinned_by_user_id,p.pinned_at,m.sender_id,m.body,m.message_type,m.has_attachments,m.created_at ' .
            'FROM ' . $this->tableName('message_pins') . ' p ' .
            'INNER JOIN ' . $this->tableName('messages') . ' m ON m.id=p.message_id AND m.brand_id=p.brand_id AND m.thread_id=p.thread_id AND m.deleted_at IS NULL ' .
            'WHERE p.brand_id=? AND p.thread_id=? ORDER BY p.pinned_at DESC,p.id DESC LIMIT 50',
            array($brandId, $threadId)
        );
        if (empty($rows)) {
            return array();
        }
        $userIds = array();
        foreach ($rows as $row) {
            $userIds[(int) ($row['sender_id'] ?? 0)] = true;
            $userIds[(int) ($row['pinned_by_user_id'] ?? 0)] = true;
        }
        $users = $this->erpUsersByIds(array_keys($userIds));
        $out = array();
        foreach ($rows as $row) {
            $senderId = (int) ($row['sender_id'] ?? 0);
            $pinnerId = (int) ($row['pinned_by_user_id'] ?? 0);
            $out[] = array(
                'message_id' => (int) ($row['message_id'] ?? 0),
                'sender_id' => $senderId,
                'sender_name' => (string) (($users[$senderId]['display_name'] ?? null) ?: ('ERP User #' . $senderId)),
                'pinned_by_user_id' => $pinnerId,
                'pinned_by_name' => (string) (($users[$pinnerId]['display_name'] ?? null) ?: ('ERP User #' . $pinnerId)),
                'body' => (string) ($row['body'] ?? ''),
                'message_type' => (string) ($row['message_type'] ?? 'text'),
                'has_attachments' => !empty($row['has_attachments']) ? 1 : 0,
                'created_at' => $row['created_at'] ?? null,
                'pinned_at' => $row['pinned_at'] ?? null,
            );
        }
        return $out;
    }

    private function attachmentsByMessageIds(int $brandId, int $threadId, array $messageIds): array
    {
        $messageIds = array_values(array_unique(array_filter(array_map('intval', $messageIds))));
        if (empty($messageIds)) return array();
        $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
        $params = array_merge(array($brandId, $threadId), $messageIds);
        $rows = $this->fetchAll(
            'SELECT * FROM ' . $this->tableName('message_attachments') . ' WHERE brand_id=? AND thread_id=? AND message_id IN (' . $placeholders . ') AND deleted_at IS NULL ORDER BY id ASC',
            $params
        );
        $map = array();
        foreach ($rows as $row) {
            $messageId = (int) ($row['message_id'] ?? 0);
            if (!isset($map[$messageId])) $map[$messageId] = array();
            $map[$messageId][] = array(
                'id' => (int) ($row['id'] ?? 0),
                'original_file_name' => (string) ($row['original_file_name'] ?? 'Attachment'),
                'mime_type' => (string) ($row['mime_type'] ?? ''),
                'extension' => (string) ($row['extension'] ?? ''),
                'size_bytes' => max(0, (int) ($row['size_bytes'] ?? 0)),
            );
        }
        return $map;
    }

    private function mentionsByMessageIds(int $brandId, array $messageIds): array
    {
        $messageIds = array_values(array_unique(array_filter(array_map('intval', $messageIds))));
        if (empty($messageIds)) return array();
        $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
        $params = array_merge(array($brandId), $messageIds);
        $rows = $this->fetchAll(
            'SELECT message_id,mention_type,mention_entity_id,recipient_user_id FROM ' . $this->tableName('message_mentions') . ' WHERE brand_id=? AND message_id IN (' . $placeholders . ') ORDER BY id ASC',
            $params
        );
        $map = array();
        foreach ($rows as $row) {
            $id = (int) ($row['message_id'] ?? 0);
            if (!isset($map[$id])) $map[$id] = array();
            $map[$id][] = array(
                'type' => (string) ($row['mention_type'] ?? 'user'),
                'entity_id' => (int) ($row['mention_entity_id'] ?? 0),
                'recipient_user_id' => (int) ($row['recipient_user_id'] ?? 0),
            );
        }
        return $map;
    }

    private function directThreadHasActivePeer(array $context, int $threadId): bool
    {
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        if ($brandId <= 0 || $userId <= 0 || $threadId <= 0) {
            return false;
        }
        $rows = $this->fetchAll(
            'SELECT user_id FROM ' . $this->tableName('message_thread_members') . " WHERE brand_id=? AND thread_id=? AND status='active' AND user_id<>? ORDER BY id ASC",
            array($brandId, $threadId, $userId)
        );
        foreach ($rows as $row) {
            $peerId = (int) ($row['user_id'] ?? 0);
            if ($peerId > 0 && !empty($this->erpUserForMessaging($brandId, $peerId, true))) {
                return true;
            }
        }
        return false;
    }

    private function canAccessThread(array $context, int $threadId): bool
    {
        if (!$this->canView($context)) return false;
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $thread = $this->fetchOne(
            'SELECT t.*,tm.status AS member_status FROM ' . $this->tableName('message_threads') . ' t ' .
            'LEFT JOIN ' . $this->tableName('message_thread_members') . ' tm ON tm.thread_id=t.id AND tm.brand_id=t.brand_id AND tm.user_id=? ' .
            "WHERE t.brand_id=? AND t.id=? AND t.status='active' LIMIT 1",
            array($userId, $brandId, $threadId)
        );
        if (empty($thread)) return false;
        $type = (string) ($thread['thread_type'] ?? 'direct');
        if ($type === 'direct') {
            return (string) ($thread['member_status'] ?? '') === 'active';
        }
        return $this->canAccessChannelSource($context, $type, (int) ($thread['source_id'] ?? 0));
    }

    private function canAccessChannelSource(array $context, string $type, int $sourceId): bool
    {
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        if ($brandId <= 0 || $userId <= 0 || $sourceId <= 0) return false;
        if ($type === 'team') {
            $count = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('teams') . ' t LEFT JOIN ' . $this->tableName('team_members') . " tm ON tm.team_id=t.id AND tm.brand_id=t.brand_id AND tm.user_id=? AND tm.status='active' WHERE t.brand_id=? AND t.id=? AND t.status='active' AND (t.lead_user_id=? OR tm.id IS NOT NULL)",
                array($userId, $brandId, $sourceId, $userId),
                0
            );
            return $count > 0;
        }
        if ($type === 'project') {
            $count = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('projects') . ' p LEFT JOIN ' . $this->tableName('project_members') . " pm ON pm.project_id=p.id AND pm.brand_id=p.brand_id AND pm.user_id=? AND pm.status='active' WHERE p.brand_id=? AND p.id=? AND p.deleted_at IS NULL AND LOWER(COALESCE(p.status,'')) NOT IN ('archived','cancelled','completed') AND (p.owner_user_id=? OR pm.id IS NOT NULL)",
                array($userId, $brandId, $sourceId, $userId),
                0
            );
            return $count > 0;
        }
        return false;
    }

    private function threadSourceAccessByRow(array $context, array $row): bool
    {
        $type = (string) ($row['thread_type'] ?? 'direct');
        if ($type === 'direct') return true;
        return $this->canAccessChannelSource($context, $type, (int) ($row['source_id'] ?? 0));
    }

    private function syncChannelMembers(array $context, int $threadId, string $type, int $sourceId): void
    {
        $brandId = $this->brandId($context);
        $current = $this->channelMemberUserIds($brandId, $type, $sourceId);
        $currentMap = array_fill_keys($current, true);
        foreach ($current as $memberUserId) {
            $this->ensureThreadMember($brandId, $threadId, (int) $memberUserId, 'member');
        }
        $existing = $this->fetchAll(
            'SELECT id,user_id,status FROM ' . $this->tableName('message_thread_members') . ' WHERE brand_id=? AND thread_id=?',
            array($brandId, $threadId)
        );
        foreach ($existing as $row) {
            $memberUserId = (int) ($row['user_id'] ?? 0);
            if ($memberUserId > 0 && empty($currentMap[$memberUserId]) && (string) ($row['status'] ?? '') === 'active') {
                $this->updateRows($this->tableName('message_thread_members'), array(
                    'status' => 'removed',
                    'unread_count' => 0,
                    'updated_at' => $this->now(),
                ), array('id' => (int) $row['id']));
            }
        }
    }

    private function channelMemberUserIds(int $brandId, string $type, int $sourceId): array
    {
        $ids = array();
        if ($type === 'team') {
            $team = $this->fetchOne('SELECT lead_user_id FROM ' . $this->tableName('teams') . " WHERE brand_id=? AND id=? AND status='active' LIMIT 1", array($brandId, $sourceId));
            $leadId = (int) ($team['lead_user_id'] ?? 0);
            if ($leadId > 0) $ids[$leadId] = $leadId;
            $rows = $this->fetchAll('SELECT user_id FROM ' . $this->tableName('team_members') . " WHERE brand_id=? AND team_id=? AND status='active'", array($brandId, $sourceId));
        } else {
            $project = $this->fetchOne('SELECT owner_user_id FROM ' . $this->tableName('projects') . " WHERE brand_id=? AND id=? AND deleted_at IS NULL AND LOWER(COALESCE(status,'')) NOT IN ('archived','cancelled','completed') LIMIT 1", array($brandId, $sourceId));
            $ownerId = (int) ($project['owner_user_id'] ?? 0);
            if ($ownerId > 0) $ids[$ownerId] = $ownerId;
            $rows = $this->fetchAll('SELECT user_id FROM ' . $this->tableName('project_members') . " WHERE brand_id=? AND project_id=? AND status='active' AND user_id IS NOT NULL", array($brandId, $sourceId));
        }
        foreach ($rows as $row) {
            $id = (int) ($row['user_id'] ?? 0);
            if ($id > 0) $ids[$id] = $id;
        }
        return array_values($ids);
    }

    private function ensureThreadMember(int $brandId, int $threadId, int $userId, string $role = 'member'): void
    {
        if ($brandId <= 0 || $threadId <= 0 || $userId <= 0) return;
        $row = $this->fetchOne(
            'SELECT id,status FROM ' . $this->tableName('message_thread_members') . ' WHERE brand_id=? AND thread_id=? AND user_id=? LIMIT 1',
            array($brandId, $threadId, $userId)
        );
        if (!empty($row['id'])) {
            if ((string) ($row['status'] ?? '') !== 'active') {
                $this->updateRows($this->tableName('message_thread_members'), array(
                    'status' => 'active',
                    'unread_count' => 0,
                    'last_read_at' => $this->now(),
                    'updated_at' => $this->now(),
                ), array('id' => (int) $row['id']));
            }
            return;
        }
        $this->insertRow($this->tableName('message_thread_members'), array(
            'brand_id' => $brandId,
            'thread_id' => $threadId,
            'user_id' => $userId,
            'member_role' => $role === 'owner' ? 'owner' : 'member',
            'last_read_message_id' => null,
            'last_read_at' => null,
            'unread_count' => 0,
            'is_muted' => 0,
            'status' => 'active',
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
    }

    private function incrementUnread(int $brandId, int $threadId, int $senderId, int $messageId): void
    {
        $this->executeStatement(
            'UPDATE ' . $this->tableName('message_thread_members') . ' SET unread_count=unread_count+1,updated_at=? WHERE brand_id=? AND thread_id=? AND user_id<>? AND status=\'active\'',
            array($this->now(), $brandId, $threadId, $senderId)
        );
    }

    private function refreshThreadUnreadCounts(int $brandId, int $threadId): void
    {
        $members = $this->fetchAll(
            'SELECT id,user_id,last_read_message_id FROM ' . $this->tableName('message_thread_members') . " WHERE brand_id=? AND thread_id=? AND status='active'",
            array($brandId, $threadId)
        );
        foreach ($members as $member) {
            $memberId = (int) ($member['id'] ?? 0);
            $memberUserId = (int) ($member['user_id'] ?? 0);
            $lastReadId = max(0, (int) ($member['last_read_message_id'] ?? 0));
            if ($memberId <= 0 || $memberUserId <= 0) {
                continue;
            }
            $count = (int) $this->scalar(
                'SELECT COUNT(*) FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? AND id>? AND sender_id<>? AND deleted_at IS NULL',
                array($brandId, $threadId, $lastReadId, $memberUserId),
                0
            );
            $this->updateRows($this->tableName('message_thread_members'), array(
                'unread_count' => max(0, $count),
                'updated_at' => $this->now(),
            ), array('id' => $memberId));
        }
    }

    private function refreshThreadSummary(int $brandId, int $threadId): void
    {
        $latest = $this->fetchOne(
            'SELECT id,body,message_type,has_attachments,created_at FROM ' . $this->tableName('messages') . ' WHERE brand_id=? AND thread_id=? AND deleted_at IS NULL ORDER BY created_at DESC,id DESC LIMIT 1',
            array($brandId, $threadId)
        );
        if (empty($latest)) {
            $this->updateRows($this->tableName('message_threads'), array(
                'last_message_id' => null,
                'last_message_at' => null,
                'last_message_preview' => null,
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => $threadId));
            return;
        }
        $preview = trim((string) ($latest['body'] ?? ''));
        if ($preview === '' && (string) ($latest['message_type'] ?? '') === 'context') $preview = 'Shared PMS context';
        if ($preview === '' && !empty($latest['has_attachments'])) $preview = 'Attachment';
        $this->updateRows($this->tableName('message_threads'), array(
            'last_message_id' => (int) $latest['id'],
            'last_message_at' => $latest['created_at'] ?? $this->now(),
            'last_message_preview' => $this->previewText($preview),
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $threadId));
    }

    private function channelSource(int $brandId, string $type, int $sourceId): array
    {
        if ($type === 'team') {
            $row = $this->fetchOne('SELECT id,team_code,team_name FROM ' . $this->tableName('teams') . " WHERE brand_id=? AND id=? AND status='active' LIMIT 1", array($brandId, $sourceId));
            if (empty($row)) return array();
            return array('id' => (int) $row['id'], 'code' => (string) ($row['team_code'] ?? ''), 'title' => (string) ($row['team_name'] ?? 'Team'));
        }
        if ($type === 'project') {
            $row = $this->fetchOne('SELECT id,project_code,title FROM ' . $this->tableName('projects') . " WHERE brand_id=? AND id=? AND deleted_at IS NULL AND LOWER(COALESCE(status,'')) NOT IN ('archived','cancelled','completed') LIMIT 1", array($brandId, $sourceId));
            if (empty($row)) return array();
            return array('id' => (int) $row['id'], 'code' => (string) ($row['project_code'] ?? ''), 'title' => (string) ($row['title'] ?? 'Project'));
        }
        return array();
    }

    private function normalTimezone(string $timezone): string
    {
        $timezone = trim($timezone);
        if ($timezone === '') {
            return 'UTC';
        }
        try {
            new \DateTimeZone($timezone);
            return $timezone;
        } catch (\Throwable $e) {
            return 'UTC';
        }
    }

    private function localDateTimeToUtc(string $value, string $timezone): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $timezone = $this->normalTimezone($timezone);
        try {
            $tz = new \DateTimeZone($timezone);
            $utc = new \DateTimeZone('UTC');
            $date = new \DateTimeImmutable($value, $tz);
            return $date->setTimezone($utc)->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function workerToken(): string
    {
        try {
            return bin2hex(random_bytes(16));
        } catch (\Throwable $e) {
            return sha1(uniqid('pms_worker_', true) . microtime(true));
        }
    }

    private function shortWorkerError(string $message): string
    {
        $message = trim(preg_replace('/\s+/u', ' ', $message));
        if ($message === '') {
            $message = 'Unknown dispatch error.';
        }
        return function_exists('mb_substr') ? mb_substr($message, 0, 500) : substr($message, 0, 500);
    }

    private function buildBackgroundMessagingContext(int $brandId, int $userId, int $branchId = 0, bool $requireSend = true): array
    {
        if ($brandId <= 0 || $userId <= 0) {
            return array();
        }
        try {
            $erp = new ERPBaseModel();
            $user = $erp->getUserById($userId);
            if (empty($user)) {
                return array();
            }
            $brandAccessRows = $erp->getUserBrandAccess($userId);
            $brandAccess = array();
            foreach ($brandAccessRows as $candidate) {
                if ((int) ($candidate['brand_id'] ?? 0) !== $brandId) {
                    continue;
                }
                if ($branchId > 0 && (int) ($candidate['branch_id'] ?? 0) === $branchId) {
                    $brandAccess = $candidate;
                    break;
                }
                if (empty($brandAccess)) {
                    $brandAccess = $candidate;
                }
            }
            if (empty($brandAccess)) {
                return array();
            }
            if ($branchId <= 0) {
                $branchId = (int) ($brandAccess['branch_id'] ?? 0);
            }
            $moduleAccess = $erp->getModuleAccess($userId, $brandId, $branchId, 'project_management');
            if (empty($moduleAccess)) {
                return array();
            }
            $permissions = $erp->getUserPermissions($userId, $brandId, $branchId, 'project_management');
            $normal = array();
            foreach ($permissions as $permissionKey) {
                $permissionKey = trim((string) $permissionKey);
                if ($permissionKey === '') {
                    continue;
                }
                $normal[$permissionKey] = true;
                if ($permissionKey === 'pms.access') {
                    $normal['project_management.access'] = true;
                }
                if (strpos($permissionKey, 'pms.') === 0) {
                    $normal['project_management.' . substr($permissionKey, 4)] = true;
                }
            }
            $accessLevel = strtolower(trim((string) ($brandAccess['access_level'] ?? $moduleAccess['access_level'] ?? '')));
            if (in_array($accessLevel, array('owner', 'admin', 'administrator', 'full'), true)) {
                $permissionList = array('*');
            } else {
                $permissionList = array_values(array_keys($normal));
            }
            // Messages are a baseline PMS collaboration capability (canSend() ==
            // hasActivePmsAccess()). An active project_management module gate is
            // sufficient; thread membership still controls which Direct/Team/Project
            // conversations are visible. Reminder dispatch asks for view-only.
            $normal['project_management.access'] = true;
            if (!in_array('*', $permissionList, true)) {
                $baseline = array('project_management.access', 'project_management.messages.view');
                if ($requireSend) {
                    $baseline[] = 'project_management.messages.send';
                }
                $permissionList = array_values(array_unique(array_merge($permissionList, $baseline)));
            }
            $displayName = trim((string) ($user['display_name'] ?? ''));
            if ($displayName === '') {
                $displayName = trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));
            }
            if ($displayName === '') {
                $displayName = 'ERP User #' . $userId;
            }
            $email = trim((string) ($user['email'] ?? ''));
            if ($email === '') {
                $email = trim((string) ($user['external_email'] ?? ''));
            }
            return array(
                'external_user_id' => $userId,
                'main_user_id' => $userId,
                'erp_user_id' => $userId,
                'user_id' => $userId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'display_name' => $displayName,
                'email' => $email,
                'permissions' => $permissionList,
                'access_level' => $accessLevel,
                'can_login' => 1,
                'can_access' => 1,
            );
        } catch (\Throwable $e) {
            log_message('error', 'PMS background messaging ERP context failed: ' . $e->getMessage());
            return array();
        }
    }

    private function erpUserForMessaging(int $brandId, int $userId, bool $requireModuleAccess = true): array
    {
        if ($brandId <= 0 || $userId <= 0) return array();
        $db = $this->erpDb();
        if (!$db) return array();
        $grantBrand = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
        if ($grantBrand === '') {
            return array();
        }
        $schema = \App\Services\ERP\FactorSchema::name();
        $sql = "SELECT u.id,
                       COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))),''),CONCAT('User #',u.id)) AS display_name,
                       COALESCE(NULLIF(TRIM(u.email),'')) AS email
                FROM `{$schema}`.users u
                WHERE u.id = ? AND u.status = 'active' AND u.deleted = 0 AND u.disable_login = 0
                LIMIT 1";
        $stmt = $db->prepare($sql);
        if (!$stmt) return array();
        $stmt->bind_param('i', $userId);
        if (!$stmt->execute()) {
            $stmt->close();
            return array();
        }
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if (!$row) return array();
        if ($requireModuleAccess) {
            $factorAuth = new \App\Services\Factor\FactorAuthorizationService();
            $branchList = $factorAuth->listAuthorizedBranches($userId, $grantBrand);
            $branches = (!empty($branchList['ok']) && is_array($branchList['branches'])) ? $branchList['branches'] : array();
            $authorized = false;
            foreach ($branches as $branchRow) {
                $branchKey = \App\Services\ERP\FactorBranchId::normalize($branchRow['id'] ?? '');
                if ($branchKey !== '' && !empty($factorAuth->authorizeAsGrant($userId, $grantBrand, $branchKey, 'project_management'))) {
                    $authorized = true;
                    break;
                }
            }
            if (!$authorized) {
                return array();
            }
        }
        return array('user_id' => (int) $row['id'], 'display_name' => (string) ($row['display_name'] ?? 'ERP User'), 'email' => (string) ($row['email'] ?? ''));
    }

    private function erpUsersByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) return array();
        $db = $this->erpDb();
        if (!$db) return array();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $schema = \App\Services\ERP\FactorSchema::name();
        $sql = "SELECT id,COALESCE(NULLIF(TRIM(CONCAT(COALESCE(first_name,''),' ',COALESCE(last_name,''))),''),CONCAT('User #',id)) AS display_name,COALESCE(NULLIF(TRIM(email),'')) AS email FROM `{$schema}`.users WHERE id IN ($placeholders)";
        $stmt = $db->prepare($sql);
        if (!$stmt) return array();
        $types = str_repeat('i', count($ids));
        $stmt->bind_param($types, ...$ids);
        if (!$stmt->execute()) {
            $stmt->close();
            return array();
        }
        $result = $stmt->get_result();
        $map = array();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $id = (int) ($row['id'] ?? 0);
                if ($id > 0) {
                    $map[$id] = array('user_id' => $id, 'display_name' => (string) ($row['display_name'] ?? 'ERP User'), 'email' => (string) ($row['email'] ?? ''));
                }
            }
        }
        $stmt->close();
        return $map;
    }

    private function currentUserSummary(array $context): array
    {
        return array(
            'user_id' => $this->userId($context),
            'display_name' => (string) ($context['display_name'] ?? 'ERP User'),
            'email' => (string) ($context['email'] ?? ($context['external_email'] ?? '')),
        );
    }

    private function previewText(string $body): string
    {
        $body = preg_replace('/@\[([^\]]+)\]\((?:user|team):\d+\)/u', '@$1', $body);
        $body = trim(preg_replace('/\s+/u', ' ', (string) $body));
        return function_exists('mb_substr') ? mb_substr($body, 0, 500) : substr($body, 0, 500);
    }

    private function canView(array $context): bool
    {
        return $this->hasActivePmsAccess($context);
    }

    private function canSend(array $context): bool
    {
        return $this->hasActivePmsAccess($context);
    }

    /**
     * Messages are common to every authenticated user with active PMS access.
     * Conversation membership and source membership continue to provide the
     * per-thread security boundary.
     */
    private function hasActivePmsAccess(array $context): bool
    {
        if ($this->brandId($context) <= 0 || $this->userId($context) <= 0) {
            return false;
        }
        if (!empty($context['can_access'])) {
            return true;
        }
        return $this->hasPermission($context, array('project_management.access', 'pms.access', 'project_management.admin', '*'));
    }

    private function requireMessagingView(array $context): void
    {
        if (!$this->canView($context)) {
            throw new \RuntimeException('You do not have permission to view PMS Messages.');
        }
        if ($this->brandId($context) <= 0 || $this->userId($context) <= 0) {
            throw new \RuntimeException('Authenticated ERP user and brand context are required for PMS Messages.');
        }
        $this->requireMessagingSchema();
    }

    /**
     * Phase 14D1/D2 must be installed as one coherent persistence surface.
     *
     * The shared DB helper intentionally returns empty arrays when a SQL prepare
     * fails. Without this guard, a missing Messaging table/column can therefore
     * look like an empty Direct/Team/Project channel list instead of a schema
     * problem. Validate the schema before any normal Messaging query runs.
     */
    private function requireMessagingSchema(): void
    {
        $status = $this->getMessagingReadiness();
        if (empty($status['ready'])) {
            throw new \RuntimeException($this->messagingSchemaIssue !== ''
                ? $this->messagingSchemaIssue
                : 'PMS messaging schema is incomplete.');
        }
    }

    /** @return array<string,array<int,string>> */
    private function messagingSchemaRequirements(): array
    {
        return array(
            $this->tableName('message_threads') => array(
                'id','brand_id','thread_type','direct_key','source_id','title','created_by_user_id',
                'last_message_id','last_message_at','last_message_preview','status','created_at','updated_at',
            ),
            $this->tableName('message_thread_members') => array(
                'id','brand_id','thread_id','user_id','member_role','last_read_message_id','last_read_at',
                'unread_count','is_muted','status','created_at','updated_at',
            ),
            $this->tableName('messages') => array(
                'id','brand_id','thread_id','sender_id','parent_message_id','message_type','body',
                'has_attachments','edited_at','deleted_at','created_at','updated_at',
            ),
            $this->tableName('message_attachments') => array(
                'id','brand_id','thread_id','message_id','uploaded_by_user_id','storage_reference','file_name',
                'original_file_name','mime_type','extension','size_bytes','checksum_sha256','created_at','deleted_at',
            ),
            $this->tableName('message_mentions') => array(
                'id','brand_id','thread_id','message_id','mention_type','mention_entity_id','recipient_user_id',
                'created_at','read_at',
            ),
            $this->tableName('message_contexts') => array(
                'id','brand_id','thread_id','message_id','project_id','context_type','context_id','context_key',
                'relation_type','snapshot_json','created_by_user_id','created_at',
            ),
            $this->tableName('message_reactions') => array(
                'id','brand_id','thread_id','message_id','user_id','reaction_key','created_at',
            ),
            $this->tableName('message_saves') => array(
                'id','brand_id','user_id','thread_id','message_id','created_at',
            ),
            $this->tableName('message_pins') => array(
                'id','brand_id','thread_id','message_id','pinned_by_user_id','pinned_at',
            ),
            $this->tableName('message_reminders') => array(
                'id','brand_id','user_id','thread_id','message_id','remind_at_utc','timezone_name','status',
                'triggered_at_utc','cancelled_at_utc','lock_token','locked_at_utc','last_error','created_at','updated_at',
            ),
            $this->tableName('scheduled_messages') => array(
                'id','brand_id','thread_id','sender_user_id','branch_id','parent_message_id','body','scheduled_for_utc',
                'timezone_name','status','sent_message_id','sent_at_utc','cancelled_at_utc','attempt_count','last_error',
                'lock_token','locked_at_utc','created_at','updated_at',
            ),
        );
    }

    private function requireMessagingSend(array $context): void
    {
        $this->requireMessagingView($context);
        if (!$this->canSend($context)) {
            throw new \RuntimeException('You do not have permission to send PMS messages.');
        }
    }

    private function hasPermission(array $context, array $keys): bool
    {
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        $map = array();
        foreach ($permissions as $permission) {
            if (is_array($permission)) {
                $key = (string) ($permission['permission_key'] ?? ($permission['key'] ?? ''));
            } else {
                $key = (string) $permission;
            }
            $key = trim($key);
            if ($key !== '') $map[$key] = true;
        }
        foreach ($keys as $key) {
            if (!empty($map[$key])) return true;
        }
        return false;
    }

    private function brandId(array $context): int
    {
        return max(0, (int) ($context['brand_id'] ?? 0));
    }

    private function userId(array $context): int
    {
        return max(0, (int) ($context['external_user_id'] ?? ($context['erp_user_id'] ?? 0)));
    }

    private function erpDb(): ?mysqli
    {
        try {
            return ERP_Database::connect();
        } catch (\Throwable $e) {
            log_message('warning', 'PMS messaging ERP user lookup unavailable: ' . $e->getMessage());
            return null;
        }
    }

    private function ok(array $data, string $message): array
    {
        return array('success' => true, 'message' => $message, 'data' => $data);
    }

    private function fail(string $message, int $httpStatus = 0): array
    {
        $data = array();
        if ($httpStatus >= 400 && $httpStatus <= 599) {
            $data['http_status'] = $httpStatus;
        }
        return array('success' => false, 'message' => $message, 'data' => $data);
    }
}
