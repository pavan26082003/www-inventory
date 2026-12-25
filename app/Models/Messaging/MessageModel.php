<?php

namespace App\Models\Messaging;

/**
 * Central Messaging model — Factor identity only.
 *
 * Authoritative messaging identity:
 *   factor_user_id (= E-Factor users.id / msg_directory_profiles.factor_user_id)
 *
 * Does NOT store module-local HRMS/PMS/CRM user IDs inside messaging tables.
 * Display metadata comes from msg_directory_profiles and never changes identity authority.
 *
 * GET endpoints are read-only for message fetch; use markThreadRead() explicitly to update read state.
 *
 * PHP 7.4 compatible.
 */
class MessageModel extends MessagingBaseModel
{
    /** @var string[] */
    private $allowedReactionEmojis = array('👍', '❤️', '😂', '🎉', '😮', '😢', '🙏');

    public function __construct()
    {
        parent::__construct();

        $this->messagingTables['message_threads'] = 'msg_conversations';
        $this->messagingTables['message_members'] = 'msg_conversation_members';
        $this->messagingTables['messages'] = 'msg_messages';
        $this->messagingTables['message_attachments'] = 'msg_message_attachments';
        $this->messagingTables['message_reactions'] = 'msg_message_reactions';
        $this->messagingTables['users'] = 'msg_directory_profiles';
    }

    /**
     * Build order-independent Factor direct key: min:max
     */
    public function buildFactorDirectKey(int $factorUserA, int $factorUserB): string
    {
        if ($factorUserA <= 0 || $factorUserB <= 0) {
            return '';
        }

        return min($factorUserA, $factorUserB) . ':' . max($factorUserA, $factorUserB);
    }

    /**
     * Active, login-enabled Messaging user row by Factor id within a brand.
     */
    public function getDirectoryProfileByFactorUserId(int $brandId, int $factorUserId): array
    {
        if ($brandId <= 0 || $factorUserId <= 0) {
            return array();
        }

        return $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('users')
            . " WHERE brand_id = ? AND factor_user_id = ? AND status = 'active' AND can_message = 1 LIMIT 1",
            array($brandId, $factorUserId)
        );
    }

    public function getInitialData(int $brandId, int $factorUserId): array
    {
        $threads = $this->getThreads($brandId, $factorUserId, '', 60);
        $activeThreadId = 0;
        foreach ($threads as $thread) {
            if (empty($thread['requires_acceptance']) && !empty($thread['can_send'])) {
                $activeThreadId = (int) ($thread['id'] ?? 0);
                break;
            }
        }
        if ($activeThreadId <= 0 && !empty($threads[0]['id'])) {
            $activeThreadId = (int) $threads[0]['id'];
        }

        return array(
            'threads' => $threads,
            'active_thread_id' => $activeThreadId,
            'messages' => $activeThreadId > 0 ? $this->getMessages($brandId, $factorUserId, $activeThreadId) : array(),
            'contacts' => $this->searchUsers($brandId, $factorUserId, '', 25),
            'counts' => $this->getThreadSummaryCounts($brandId, $factorUserId),
            'current_user' => array(
                'factor_user_id' => $factorUserId,
            ),
        );
    }

    public function getThreadSummaryCounts(int $brandId, int $factorUserId): array
    {
        if ($brandId <= 0 || $factorUserId <= 0) {
            return array('total' => 0, 'unread' => 0, 'pending_invites' => 0);
        }

        $memberTable = $this->tableName('message_members');
        $threadTable = $this->tableName('message_threads');

        $row = $this->fetchOne(
            "
            SELECT
                COUNT(CASE WHEN m.status = 'active' THEN 1 END) AS total_threads,
                COALESCE(SUM(CASE WHEN m.status = 'active' THEN m.unread_count ELSE 0 END), 0) AS unread_total,
                COUNT(CASE WHEN m.status = 'pending' THEN 1 END) AS pending_invites
            FROM {$memberTable} m
            INNER JOIN {$threadTable} t
                ON t.id = m.thread_id
               AND t.brand_id = m.brand_id
               AND t.status = 'active'
            WHERE m.brand_id = ?
              AND m.factor_user_id = ?
              AND m.status IN ('active', 'pending')
              AND m.is_archived = 0
            ",
            array($brandId, $factorUserId)
        );

        return array(
            'total' => (int) ($row['total_threads'] ?? 0),
            'unread' => (int) ($row['unread_total'] ?? 0),
            'pending_invites' => (int) ($row['pending_invites'] ?? 0),
        );
    }

    public function getThreads(int $brandId, int $factorUserId, string $search = '', int $limit = 60, array $options = array()): array
    {
        if ($brandId <= 0 || $factorUserId <= 0) {
            return array();
        }

        $limit = $this->safeLimit($limit, 60, 100);
        $threadTable = $this->tableName('message_threads');
        $memberTable = $this->tableName('message_members');
        $userTable = $this->tableName('users');

        $archivedOnly = !empty($options['archived_only']);
        $includeArchived = !empty($options['include_archived']);

        $where = "t.brand_id = ? AND t.status = 'active' AND my_m.status IN ('active', 'pending')";
        if ($archivedOnly) {
            $where .= ' AND my_m.is_archived = 1';
        } elseif (!$includeArchived) {
            $where .= ' AND my_m.is_archived = 0';
        }

        $params = array($factorUserId, $brandId);

        $search = trim($search);
        if ($search !== '') {
            $where .= " AND (t.title LIKE ? OR ou.display_name LIKE ? OR ou.work_email LIKE ? OR ou.employee_code LIKE ? OR t.last_message_preview LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "
            SELECT
                t.id,
                t.brand_id,
                t.thread_type,
                t.direct_key,
                t.title,
                t.created_by_factor_user_id,
                t.last_message_id,
                t.last_message_at,
                t.last_message_preview,
                t.status,
                t.created_at,
                my_m.unread_count,
                my_m.last_read_message_id,
                my_m.last_read_at,
                my_m.is_pinned,
                my_m.is_muted,
                my_m.is_archived,
                my_m.member_role AS my_member_role,
                my_m.status AS my_member_status,
                (
                    SELECT COUNT(*)
                    FROM {$memberTable} mc
                    WHERE mc.brand_id = t.brand_id
                      AND mc.thread_id = t.id
                      AND mc.status = 'active'
                ) AS member_count,
                (
                    SELECT COUNT(*)
                    FROM {$memberTable} mc_active
                    WHERE mc_active.brand_id = t.brand_id
                      AND mc_active.thread_id = t.id
                      AND mc_active.status = 'active'
                ) AS active_member_count,
                (
                    SELECT COUNT(*)
                    FROM {$memberTable} mc_pending
                    WHERE mc_pending.brand_id = t.brand_id
                      AND mc_pending.thread_id = t.id
                      AND mc_pending.status = 'pending'
                ) AS pending_member_count,
                ou.factor_user_id AS other_factor_user_id,
                ou.display_name AS other_display_name,
                ou.work_email AS other_work_email,
                ou.employee_code AS other_employee_code,
                ou.user_type AS other_user_type,
                ou.status AS other_status,
                ou.profile_photo_path AS other_profile_photo_path,
                ou.branch_name,
                ou.department_name,
                ou.designation_name
            FROM {$threadTable} t
            INNER JOIN {$memberTable} my_m
                ON my_m.thread_id = t.id
               AND my_m.brand_id = t.brand_id
               AND my_m.factor_user_id = ?
            LEFT JOIN {$memberTable} other_m
                ON other_m.thread_id = t.id
               AND other_m.brand_id = t.brand_id
               AND other_m.factor_user_id <> my_m.factor_user_id
               AND other_m.status IN ('active', 'pending')
               AND t.thread_type = 'direct'
            LEFT JOIN {$userTable} ou
                ON ou.factor_user_id = other_m.factor_user_id
               AND ou.brand_id = t.brand_id
            WHERE {$where}
            ORDER BY my_m.is_pinned DESC, COALESCE(t.last_message_at, t.created_at) DESC, t.id DESC
            LIMIT {$limit}
        ";

        $rows = $this->fetchAll($sql, $params);
        $threads = array();
        foreach ($rows as $row) {
            $threads[] = $this->mapThreadRow($row);
        }

        return $threads;
    }

    public function searchConversations(int $brandId, int $factorUserId, string $query, int $limit = 30): array
    {
        $query = trim($query);
        if ($brandId <= 0 || $factorUserId <= 0 || $query === '') {
            return array();
        }

        return $this->getThreads($brandId, $factorUserId, $query, $this->safeLimit($limit, 30, 80));
    }

    public function getThread(int $brandId, int $factorUserId, int $threadId): array
    {
        if (!$this->canAccessThread($brandId, $factorUserId, $threadId)) {
            return array();
        }

        $threads = $this->getThreads($brandId, $factorUserId, '', 100);
        foreach ($threads as $thread) {
            if ((int) ($thread['id'] ?? 0) === $threadId) {
                return $thread;
            }
        }

        return array();
    }

    public function getMessages(int $brandId, int $factorUserId, int $threadId, array $options = array()): array
    {
        if (!$this->canAccessThread($brandId, $factorUserId, $threadId)) {
            return array();
        }

        if ($this->getThreadMemberStatus($brandId, $factorUserId, $threadId) !== 'active') {
            return array();
        }

        $limit = $this->safeLimit(isset($options['limit']) ? (int) $options['limit'] : 50, 50, 200);
        $beforeMessageId = (int) ($options['before_message_id'] ?? 0);
        $afterMessageId = (int) ($options['after_message_id'] ?? 0);

        $messageTable = $this->tableName('messages');
        $userTable = $this->tableName('users');

        $where = 'm.brand_id = ? AND m.thread_id = ?';
        $params = array($brandId, $threadId);
        $reverseToAsc = false;

        if ($afterMessageId > 0) {
            $where .= ' AND m.id > ?';
            $params[] = $afterMessageId;
            $orderSql = " ORDER BY m.id ASC LIMIT {$limit}";
        } elseif ($beforeMessageId > 0) {
            $where .= ' AND m.id < ?';
            $params[] = $beforeMessageId;
            $orderSql = " ORDER BY m.id DESC LIMIT {$limit}";
            $reverseToAsc = true;
        } else {
            $orderSql = " ORDER BY m.id DESC LIMIT {$limit}";
            $reverseToAsc = true;
        }

        $rows = $this->fetchAll(
            "
            SELECT
                m.id,
                m.brand_id,
                m.thread_id,
                m.sender_factor_user_id,
                m.message_type,
                m.body,
                m.reply_to_message_id,
                m.has_attachments,
                m.is_deleted,
                m.deleted_at,
                m.deleted_by_factor_user_id,
                m.edited_at,
                m.created_at,
                m.updated_at,
                u.display_name AS sender_name,
                u.work_email AS sender_email,
                u.employee_code AS sender_employee_code,
                u.user_type AS sender_user_type,
                u.profile_photo_path AS sender_profile_photo_path,
                reply_m.body AS reply_body,
                reply_m.is_deleted AS reply_is_deleted,
                reply_m.message_type AS reply_message_type,
                reply_m.has_attachments AS reply_has_attachments,
                reply_m.sender_factor_user_id AS reply_sender_factor_user_id,
                reply_u.display_name AS reply_sender_name
            FROM {$messageTable} m
            LEFT JOIN {$userTable} u
                ON u.factor_user_id = m.sender_factor_user_id
               AND u.brand_id = m.brand_id
            LEFT JOIN {$messageTable} reply_m
                ON reply_m.id = m.reply_to_message_id
               AND reply_m.brand_id = m.brand_id
               AND reply_m.thread_id = m.thread_id
            LEFT JOIN {$userTable} reply_u
                ON reply_u.factor_user_id = reply_m.sender_factor_user_id
               AND reply_u.brand_id = reply_m.brand_id
            WHERE {$where}
            {$orderSql}
            ",
            $params
        );

        if ($reverseToAsc && !empty($rows)) {
            $rows = array_reverse($rows);
        }

        $messageIds = array();
        foreach ($rows as $row) {
            $mid = (int) ($row['id'] ?? 0);
            if ($mid > 0) {
                $messageIds[] = $mid;
            }
        }

        $attachments = $this->getAttachmentsForMessageIds($brandId, $threadId, $messageIds);
        $reactions = $this->getReactionsSummaryForMessages($brandId, $messageIds, $factorUserId);
        $readReceipts = $this->getReadReceiptsForMessageRows($brandId, $threadId, $rows);

        $messages = array();
        foreach ($rows as $row) {
            $messageId = (int) ($row['id'] ?? 0);
            $messages[] = $this->mapMessageRow(
                $row,
                $factorUserId,
                $attachments[$messageId] ?? array(),
                $readReceipts[$messageId] ?? array(),
                $reactions[$messageId] ?? array()
            );
        }

        return $messages;
    }

    public function getMessageById(int $brandId, int $factorUserId, int $messageId): array
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $messageId <= 0) {
            return array();
        }

        $messageTable = $this->tableName('messages');
        $row = $this->fetchOne(
            "SELECT thread_id FROM {$messageTable} WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $messageId)
        );
        $threadId = (int) ($row['thread_id'] ?? 0);
        if ($threadId <= 0 || !$this->canAccessThread($brandId, $factorUserId, $threadId)) {
            return array();
        }

        if ($this->getThreadMemberStatus($brandId, $factorUserId, $threadId) !== 'active') {
            return array();
        }

        $userTable = $this->tableName('users');

        $fullRow = $this->fetchOne(
            "
            SELECT
                m.id,
                m.brand_id,
                m.thread_id,
                m.sender_factor_user_id,
                m.message_type,
                m.body,
                m.reply_to_message_id,
                m.has_attachments,
                m.is_deleted,
                m.deleted_at,
                m.deleted_by_factor_user_id,
                m.edited_at,
                m.created_at,
                m.updated_at,
                u.display_name AS sender_name,
                u.work_email AS sender_email,
                u.employee_code AS sender_employee_code,
                u.user_type AS sender_user_type,
                u.profile_photo_path AS sender_profile_photo_path,
                reply_m.body AS reply_body,
                reply_m.is_deleted AS reply_is_deleted,
                reply_m.message_type AS reply_message_type,
                reply_m.has_attachments AS reply_has_attachments,
                reply_m.sender_factor_user_id AS reply_sender_factor_user_id,
                reply_u.display_name AS reply_sender_name
            FROM {$messageTable} m
            LEFT JOIN {$userTable} u
                ON u.factor_user_id = m.sender_factor_user_id
               AND u.brand_id = m.brand_id
            LEFT JOIN {$messageTable} reply_m
                ON reply_m.id = m.reply_to_message_id
               AND reply_m.brand_id = m.brand_id
               AND reply_m.thread_id = m.thread_id
            LEFT JOIN {$userTable} reply_u
                ON reply_u.factor_user_id = reply_m.sender_factor_user_id
               AND reply_u.brand_id = reply_m.brand_id
            WHERE m.brand_id = ?
              AND m.id = ?
            LIMIT 1
            ",
            array($brandId, $messageId)
        );

        if (empty($fullRow)) {
            return array();
        }

        $attachments = $this->getAttachmentsForMessageIds($brandId, $threadId, array($messageId));
        $reactions = $this->getReactionsSummaryForMessages($brandId, array($messageId), $factorUserId);
        $readReceipts = $this->getReadReceiptsForMessageRows($brandId, $threadId, array($fullRow));

        return $this->mapMessageRow(
            $fullRow,
            $factorUserId,
            $attachments[$messageId] ?? array(),
            $readReceipts[$messageId] ?? array(),
            $reactions[$messageId] ?? array()
        );
    }

    public function searchInThread(
        int $brandId,
        int $factorUserId,
        int $threadId,
        string $query,
        int $limit = 30,
        int $beforeMessageId = 0
    ): array {
        $query = trim($query);
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0 || $query === '') {
            return array();
        }

        if (!$this->canAccessThread($brandId, $factorUserId, $threadId)) {
            return array();
        }

        if ($this->getThreadMemberStatus($brandId, $factorUserId, $threadId) !== 'active') {
            return array();
        }

        $limit = $this->safeLimit($limit, 30, 80);
        $messageTable = $this->tableName('messages');
        $attachmentTable = $this->tableName('message_attachments');
        $userTable = $this->tableName('users');
        $like = '%' . $query . '%';

        $where = "m.brand_id = ? AND m.thread_id = ? AND m.is_deleted = 0"
            . " AND (m.body LIKE ? OR EXISTS ("
            . "SELECT 1 FROM {$attachmentTable} search_a "
            . "WHERE search_a.brand_id=m.brand_id AND search_a.thread_id=m.thread_id "
            . "AND search_a.message_id=m.id AND search_a.original_name LIKE ?))";
        $params = array($brandId, $threadId, $like, $like);
        if ($beforeMessageId > 0) {
            $where .= ' AND m.id < ?';
            $params[] = $beforeMessageId;
        }

        $rows = $this->fetchAll(
            "
            SELECT
                m.id,
                m.brand_id,
                m.thread_id,
                m.sender_factor_user_id,
                m.message_type,
                m.body,
                m.reply_to_message_id,
                m.has_attachments,
                m.is_deleted,
                m.deleted_at,
                m.deleted_by_factor_user_id,
                m.edited_at,
                m.created_at,
                m.updated_at,
                u.display_name AS sender_name,
                u.work_email AS sender_email,
                u.employee_code AS sender_employee_code,
                u.user_type AS sender_user_type,
                u.profile_photo_path AS sender_profile_photo_path,
                reply_m.body AS reply_body,
                reply_m.is_deleted AS reply_is_deleted,
                reply_m.message_type AS reply_message_type,
                reply_m.has_attachments AS reply_has_attachments,
                reply_m.sender_factor_user_id AS reply_sender_factor_user_id,
                reply_u.display_name AS reply_sender_name
            FROM {$messageTable} m
            LEFT JOIN {$userTable} u
                ON u.factor_user_id = m.sender_factor_user_id
               AND u.brand_id = m.brand_id
            LEFT JOIN {$messageTable} reply_m
                ON reply_m.id = m.reply_to_message_id
               AND reply_m.brand_id = m.brand_id
               AND reply_m.thread_id = m.thread_id
            LEFT JOIN {$userTable} reply_u
                ON reply_u.factor_user_id = reply_m.sender_factor_user_id
               AND reply_u.brand_id = reply_m.brand_id
            WHERE {$where}
            ORDER BY m.id DESC
            LIMIT {$limit}
            ",
            $params
        );

        if (!empty($rows)) {
            $rows = array_reverse($rows);
        }

        $messageIds = array();
        foreach ($rows as $row) {
            $mid = (int) ($row['id'] ?? 0);
            if ($mid > 0) {
                $messageIds[] = $mid;
            }
        }

        $attachments = $this->getAttachmentsForMessageIds($brandId, $threadId, $messageIds);
        $reactions = $this->getReactionsSummaryForMessages($brandId, $messageIds, $factorUserId);
        $readReceipts = $this->getReadReceiptsForMessageRows($brandId, $threadId, $rows);

        $messages = array();
        foreach ($rows as $row) {
            $messageId = (int) ($row['id'] ?? 0);
            $messages[] = $this->mapMessageRow(
                $row,
                $factorUserId,
                $attachments[$messageId] ?? array(),
                $readReceipts[$messageId] ?? array(),
                $reactions[$messageId] ?? array()
            );
        }

        return $messages;
    }

    public function canAccessThread(int $brandId, int $factorUserId, int $threadId): bool
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0) {
            return false;
        }

        $memberTable = $this->tableName('message_members');
        $threadTable = $this->tableName('message_threads');

        $row = $this->fetchOne(
            "
            SELECT m.id
            FROM {$memberTable} m
            INNER JOIN {$threadTable} t
                ON t.id = m.thread_id
               AND t.brand_id = m.brand_id
               AND t.status = 'active'
            WHERE m.brand_id = ?
              AND m.thread_id = ?
              AND m.factor_user_id = ?
              AND m.status IN ('active', 'pending')
            LIMIT 1
            ",
            array($brandId, $threadId, $factorUserId)
        );

        return !empty($row);
    }

    public function getThreadMemberStatus(int $brandId, int $factorUserId, int $threadId): string
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0) {
            return '';
        }

        $row = $this->fetchOne(
            'SELECT status FROM ' . $this->tableName('message_members')
            . ' WHERE brand_id = ? AND thread_id = ? AND factor_user_id = ? LIMIT 1',
            array($brandId, $threadId, $factorUserId)
        );

        return (string) ($row['status'] ?? '');
    }

    public function canSendInThread(int $brandId, int $factorUserId, int $threadId): bool
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0) {
            return false;
        }

        $threadTable = $this->tableName('message_threads');
        $memberTable = $this->tableName('message_members');

        $row = $this->fetchOne(
            "
            SELECT
                t.thread_type,
                my_m.status AS my_status,
                COUNT(CASE WHEN all_m.status = 'active' THEN 1 END) AS active_count,
                COUNT(CASE WHEN all_m.status = 'pending' THEN 1 END) AS pending_count
            FROM {$threadTable} t
            INNER JOIN {$memberTable} my_m
                ON my_m.thread_id = t.id
               AND my_m.brand_id = t.brand_id
               AND my_m.factor_user_id = ?
            LEFT JOIN {$memberTable} all_m
                ON all_m.thread_id = t.id
               AND all_m.brand_id = t.brand_id
            WHERE t.brand_id = ?
              AND t.id = ?
              AND t.status = 'active'
            GROUP BY t.id, t.thread_type, my_m.status
            LIMIT 1
            ",
            array($factorUserId, $brandId, $threadId)
        );

        if (empty($row) || (string) ($row['my_status'] ?? '') !== 'active') {
            return false;
        }

        $threadType = (string) ($row['thread_type'] ?? 'direct');
        $activeCount = (int) ($row['active_count'] ?? 0);
        $pendingCount = (int) ($row['pending_count'] ?? 0);

        if ($threadType === 'direct') {
            return $activeCount >= 2 && $pendingCount === 0;
        }

        return $activeCount >= 2;
    }

    public function acceptThreadInvitation(int $brandId, int $factorUserId, int $threadId): array
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0) {
            return array('success' => false, 'message' => 'Invalid invitation request.');
        }

        $memberTable = $this->tableName('message_members');
        $row = $this->fetchOne(
            "SELECT id, status FROM {$memberTable} WHERE brand_id = ? AND thread_id = ? AND factor_user_id = ? LIMIT 1",
            array($brandId, $threadId, $factorUserId)
        );

        if (empty($row)) {
            return array('success' => false, 'message' => 'Invitation not found.');
        }

        if ((string) ($row['status'] ?? '') === 'active') {
            return array('success' => true, 'message' => 'Conversation already accepted.', 'thread_id' => $threadId);
        }

        if ((string) ($row['status'] ?? '') !== 'pending') {
            return array('success' => false, 'message' => 'This invitation is no longer available.');
        }

        $updated = $this->executeStatement(
            "
            UPDATE {$memberTable}
            SET status = 'active',
                joined_at = COALESCE(joined_at, ?),
                last_read_at = ?,
                unread_count = 0,
                updated_at = ?
            WHERE id = ?
            ",
            array($this->now(), $this->now(), $this->now(), (int) $row['id'])
        );

        if (!$updated) {
            return array('success' => false, 'message' => 'Unable to accept invitation.');
        }

        return array('success' => true, 'message' => 'Conversation accepted.', 'thread_id' => $threadId);
    }

    public function declineThreadInvitation(int $brandId, int $factorUserId, int $threadId): array
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0) {
            return array('success' => false, 'message' => 'Invalid invitation request.');
        }

        $memberTable = $this->tableName('message_members');
        $row = $this->fetchOne(
            "SELECT id, status FROM {$memberTable} WHERE brand_id = ? AND thread_id = ? AND factor_user_id = ? LIMIT 1",
            array($brandId, $threadId, $factorUserId)
        );

        if (empty($row)) {
            return array('success' => false, 'message' => 'Invitation not found.');
        }

        if ((string) ($row['status'] ?? '') !== 'pending') {
            return array('success' => false, 'message' => 'Only pending invitations can be declined.');
        }

        $updated = $this->executeStatement(
            "
            UPDATE {$memberTable}
            SET status = 'removed',
                unread_count = 0,
                updated_at = ?
            WHERE id = ?
            ",
            array($this->now(), (int) $row['id'])
        );

        if (!$updated) {
            return array('success' => false, 'message' => 'Unable to decline invitation.');
        }

        return array('success' => true, 'message' => 'Conversation declined.', 'thread_id' => $threadId);
    }

    public function startDirectThread(int $brandId, int $currentFactorUserId, int $targetFactorUserId): array
    {
        if ($brandId <= 0 || $currentFactorUserId <= 0 || $targetFactorUserId <= 0) {
            return array('success' => false, 'message' => 'Invalid user selection.');
        }

        if ($currentFactorUserId === $targetFactorUserId) {
            return array('success' => false, 'message' => 'You cannot start a conversation with yourself.');
        }

        $currentUser = $this->getDirectoryProfileByFactorUserId($brandId, $currentFactorUserId);
        if (empty($currentUser)) {
            return array('success' => false, 'message' => 'Your E-Factor identity is not available in the Messaging directory for this company.');
        }

        $target = $this->getDirectoryProfileByFactorUserId($brandId, $targetFactorUserId);
        if (empty($target)) {
            return array('success' => false, 'message' => 'Selected user is not available for messaging in this company.');
        }

        $directKey = $this->buildFactorDirectKey($currentFactorUserId, $targetFactorUserId);
        if ($directKey === '') {
            return array('success' => false, 'message' => 'Unable to build conversation key.');
        }

        $threadTable = $this->tableName('message_threads');
        $existing = $this->fetchOne(
            "SELECT id FROM {$threadTable} WHERE brand_id = ? AND direct_key = ? AND status = 'active' LIMIT 1",
            array($brandId, $directKey)
        );

        if (!empty($existing['id'])) {
            $threadId = (int) $existing['id'];
            $myStatus = $this->getThreadMemberStatus($brandId, $currentFactorUserId, $threadId);
            $targetStatus = $this->getThreadMemberStatus($brandId, $targetFactorUserId, $threadId);

            if ($myStatus === 'pending') {
                return array(
                    'success' => true,
                    'message' => 'This user already requested to chat with you. Please accept the invitation to continue.',
                    'thread_id' => $threadId,
                    'thread' => $this->getThread($brandId, $currentFactorUserId, $threadId),
                    'requires_acceptance' => true,
                );
            }

            if ($targetStatus === 'pending') {
                return array(
                    'success' => true,
                    'message' => 'Conversation request is already waiting for acceptance.',
                    'thread_id' => $threadId,
                    'thread' => $this->getThread($brandId, $currentFactorUserId, $threadId),
                    'requires_acceptance' => true,
                );
            }

            if ($myStatus !== 'active') {
                $this->ensureThreadMember($brandId, $threadId, $currentFactorUserId, 'owner', 'active');
            }
            if ($targetStatus !== 'active') {
                $this->ensureThreadMember($brandId, $threadId, $targetFactorUserId, 'member', 'pending');
            }

            $canSend = $this->canSendInThread($brandId, $currentFactorUserId, $threadId);
            return array(
                'success' => true,
                'message' => $canSend ? 'Conversation already exists.' : 'Conversation request is waiting for acceptance.',
                'thread_id' => $threadId,
                'thread' => $this->getThread($brandId, $currentFactorUserId, $threadId),
                'requires_acceptance' => !$canSend,
            );
        }

        if (!$this->db->begin_transaction()) {
            return array('success' => false, 'message' => 'Unable to start conversation transaction.');
        }

        try {
            $threadId = $this->insertRow($threadTable, array(
                'brand_id' => $brandId,
                'thread_type' => 'direct',
                'direct_key' => $directKey,
                'title' => null,
                'created_by_factor_user_id' => $currentFactorUserId,
                'last_message_id' => null,
                'last_message_at' => null,
                'last_message_preview' => 'Conversation request pending',
                'status' => 'active',
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ));

            if ($threadId <= 0) {
                throw new \RuntimeException('Unable to create conversation request.');
            }

            if (!$this->ensureThreadMember($brandId, $threadId, $currentFactorUserId, 'owner', 'active')) {
                throw new \RuntimeException('Unable to add conversation owner.');
            }
            if (!$this->ensureThreadMember($brandId, $threadId, $targetFactorUserId, 'member', 'pending')) {
                throw new \RuntimeException('Unable to add conversation recipient.');
            }

            if (!$this->db->commit()) {
                throw new \RuntimeException('Unable to commit conversation request.');
            }

            return array(
                'success' => true,
                'message' => 'Conversation request sent. The recipient must accept before messaging starts.',
                'thread_id' => $threadId,
                'thread' => $this->getThread($brandId, $currentFactorUserId, $threadId),
                'requires_acceptance' => true,
            );
        } catch (\Throwable $e) {
            $this->db->rollback();
            log_message('error', 'Messaging start direct thread failed: ' . $e->getMessage());
            // A concurrent request may have won the unique brand/direct_key
            // insert. Resolve to that conversation instead of creating a
            // duplicate or returning an avoidable conflict.
            $raced = $this->fetchOne(
                "SELECT id FROM {$threadTable} WHERE brand_id=? AND direct_key=? AND status='active' LIMIT 1",
                array($brandId, $directKey)
            );
            if (!empty($raced['id'])) {
                return $this->startDirectThread($brandId, $currentFactorUserId, $targetFactorUserId);
            }
            return array('success' => false, 'message' => 'Unable to create conversation request.');
        }
    }

    /**
     * @param array $memberFactorUserIds
     */
    public function startGroupThread(int $brandId, int $currentFactorUserId, string $title, array $memberFactorUserIds = array()): array
    {
        if ($brandId <= 0 || $currentFactorUserId <= 0) {
            return array('success' => false, 'message' => 'Invalid group request. E-Factor messaging identity is required.');
        }

        $currentUser = $this->getDirectoryProfileByFactorUserId($brandId, $currentFactorUserId);
        if (empty($currentUser)) {
            return array('success' => false, 'message' => 'Your E-Factor identity is not available in the Messaging directory for this company.');
        }

        $title = trim(preg_replace('/\s+/', ' ', $title));
        if ($title === '' || mb_strlen($title) < 3) {
            return array('success' => false, 'message' => 'Please enter a group name with at least 3 characters.');
        }
        if (mb_strlen($title) > 180) {
            $title = mb_substr($title, 0, 180);
        }

        $uniqueFactorIds = array();
        foreach ($memberFactorUserIds as $memberFactorId) {
            $memberFactorId = (int) $memberFactorId;
            if ($memberFactorId > 0 && $memberFactorId !== $currentFactorUserId) {
                $uniqueFactorIds[$memberFactorId] = $memberFactorId;
            }
        }

        if (count($uniqueFactorIds) < 1) {
            return array('success' => false, 'message' => 'Select at least one member for the group.');
        }
        if (count($uniqueFactorIds) > 50) {
            return array('success' => false, 'message' => 'A group can include up to 50 members in this version.');
        }

        $validFactorIds = array();
        foreach ($uniqueFactorIds as $memberFactorId) {
            $user = $this->getDirectoryProfileByFactorUserId($brandId, $memberFactorId);
            if (!empty($user) && (int) ($user['factor_user_id'] ?? 0) > 0) {
                $validFactorIds[] = (int) $user['factor_user_id'];
            }
        }

        if (count($validFactorIds) < 1) {
            return array('success' => false, 'message' => 'Selected members must be active Messaging directory users with an E-Factor identity.');
        }

        $threadTable = $this->tableName('message_threads');
        if (!$this->db->begin_transaction()) {
            return array('success' => false, 'message' => 'Unable to start group transaction.');
        }

        try {
            $threadId = $this->insertRow($threadTable, array(
                'brand_id' => $brandId,
                'thread_type' => 'group',
                'direct_key' => null,
                'title' => $title,
                'created_by_factor_user_id' => $currentFactorUserId,
                'last_message_id' => null,
                'last_message_at' => null,
                'last_message_preview' => 'Group invitation pending',
                'status' => 'active',
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ));

            if ($threadId <= 0) {
                throw new \RuntimeException('Unable to create group chat.');
            }

            if (!$this->ensureThreadMember($brandId, $threadId, $currentFactorUserId, 'owner', 'active')) {
                throw new \RuntimeException('Unable to add group owner.');
            }

            foreach ($validFactorIds as $memberFactorId) {
                if (!$this->ensureThreadMember($brandId, $threadId, $memberFactorId, 'member', 'pending')) {
                    throw new \RuntimeException('Unable to add all group members.');
                }
            }

            if (!$this->db->commit()) {
                throw new \RuntimeException('Unable to commit group conversation.');
            }

            return array(
                'success' => true,
                'message' => 'Group invitation sent. Members must accept before joining the chat.',
                'thread_id' => $threadId,
                'thread' => $this->getThread($brandId, $currentFactorUserId, $threadId),
                'members' => $this->getThreadMembers($brandId, $currentFactorUserId, $threadId),
            );
        } catch (\Throwable $e) {
            $this->db->rollback();
            log_message('error', 'Messaging start group thread failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to create group chat.');
        }
    }

    public function getThreadMembers(int $brandId, int $factorUserId, int $threadId): array
    {
        if (!$this->canAccessThread($brandId, $factorUserId, $threadId)) {
            return array();
        }

        $memberTable = $this->tableName('message_members');
        $userTable = $this->tableName('users');

        $rows = $this->fetchAll(
            "
            SELECT
                m.factor_user_id,
                m.member_role,
                m.last_read_message_id,
                m.last_read_at,
                m.status AS member_status,
                u.display_name,
                u.work_email,
                u.employee_code,
                u.user_type,
                u.department_name,
                u.designation_name,
                u.profile_photo_path
            FROM {$memberTable} m
            LEFT JOIN {$userTable} u
                ON u.factor_user_id = m.factor_user_id
               AND u.brand_id = m.brand_id
            WHERE m.brand_id = ?
              AND m.thread_id = ?
              AND m.status IN ('active', 'pending')
            ORDER BY FIELD(m.status, 'active', 'pending'), FIELD(m.member_role, 'owner', 'member'), u.display_name ASC, m.factor_user_id ASC
            ",
            array($brandId, $threadId)
        );

        $members = array();
        foreach ($rows as $row) {
            $fid = (int) ($row['factor_user_id'] ?? 0);
            $members[] = array(
                'id' => $fid,
                'factor_user_id' => $fid,
                'member_role' => (string) ($row['member_role'] ?? 'member'),
                'member_status' => (string) ($row['member_status'] ?? 'active'),
                'display_name' => (string) ($row['display_name'] ?? 'User'),
                'work_email' => (string) ($row['work_email'] ?? ''),
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'user_type' => (string) ($row['user_type'] ?? ''),
                'department_name' => (string) ($row['department_name'] ?? ''),
                'designation_name' => (string) ($row['designation_name'] ?? ''),
                'profile_photo_path' => $this->visibleProfilePhoto((string) ($row['profile_photo_path'] ?? '')),
                'initials' => $this->initials((string) ($row['display_name'] ?? 'User')),
                'last_read_message_id' => (int) ($row['last_read_message_id'] ?? 0),
                'last_read_at' => (string) ($row['last_read_at'] ?? ''),
                'can_message' => $fid > 0,
            );
        }

        return $members;
    }

    public function sendMessage(
        int $brandId,
        int $factorUserId,
        int $threadId,
        string $body,
        array $attachments = array(),
        int $replyToMessageId = 0
    ): array {
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0) {
            return array('success' => false, 'message' => 'E-Factor messaging identity is required to send messages.');
        }

        if (!$this->canAccessThread($brandId, $factorUserId, $threadId)) {
            return array('success' => false, 'message' => 'You cannot access this conversation.');
        }

        if (!$this->canSendInThread($brandId, $factorUserId, $threadId)) {
            return array('success' => false, 'message' => 'This conversation must be accepted before messages can be sent.');
        }

        $body = trim($body);
        $hasAttachments = !empty($attachments) ? 1 : 0;

        if ($body === '' && !$hasAttachments) {
            return array('success' => false, 'message' => 'Type a message or attach a file.');
        }

        $replyToMessageId = (int) $replyToMessageId;
        $replyMeta = array(
            'reply_to_message_id' => 0,
            'reply_preview' => '',
            'reply_sender_name' => '',
            'reply_sender_factor_user_id' => 0,
        );

        if ($replyToMessageId > 0) {
            $replyRow = $this->fetchReplyMessageRow($brandId, $threadId, $replyToMessageId);
            if (empty($replyRow)) {
                return array('success' => false, 'message' => 'The message you are replying to is not available.');
            }
            $replyMeta = $this->buildReplyMetaFromRow($replyRow);
        }

        $messageTable = $this->tableName('messages');
        $attachmentTable = $this->tableName('message_attachments');
        $threadTable = $this->tableName('message_threads');
        $memberTable = $this->tableName('message_members');

        $messageType = $hasAttachments && $body === '' ? 'attachment' : 'text';
        $preview = $body !== '' ? $body : $this->buildAttachmentPreview($attachments);
        $preview = mb_substr($preview, 0, 500);

        if (!$this->db->begin_transaction()) {
            return array('success' => false, 'message' => 'Unable to start message transaction.');
        }

        try {
            $insertData = array(
                'brand_id' => $brandId,
                'thread_id' => $threadId,
                'sender_factor_user_id' => $factorUserId,
                'message_type' => $messageType,
                'body' => $body !== '' ? $body : null,
                'has_attachments' => $hasAttachments,
                'is_deleted' => 0,
                'deleted_at' => null,
                'created_at' => $this->now(),
                'updated_at' => null,
            );
            if ($replyToMessageId > 0) {
                $insertData['reply_to_message_id'] = $replyToMessageId;
            }

            $messageId = $this->insertRow($messageTable, $insertData);

            if ($messageId <= 0) {
                throw new \RuntimeException('Unable to save message.');
            }

            $savedAttachments = array();
            foreach ($attachments as $attachment) {
                $attachmentId = $this->insertRow($attachmentTable, array(
                    'brand_id' => $brandId,
                    'thread_id' => $threadId,
                    'message_id' => $messageId,
                    'uploaded_by_factor_user_id' => $factorUserId,
                    'original_name' => (string) ($attachment['original_name'] ?? ''),
                    'stored_name' => (string) ($attachment['stored_name'] ?? ''),
                    'file_path' => (string) ($attachment['file_path'] ?? ''),
                    'mime_type' => (string) ($attachment['mime_type'] ?? ''),
                    'extension' => (string) ($attachment['extension'] ?? ''),
                    'size_bytes' => (int) ($attachment['size_bytes'] ?? 0),
                    'created_at' => $this->now(),
                ));
                if ($attachmentId <= 0) {
                    throw new \RuntimeException('Unable to save message attachment.');
                }
                $attachment['id'] = $attachmentId;
                $attachment['uploaded_by_factor_user_id'] = $factorUserId;
                $savedAttachments[] = $this->mapAttachmentRow($attachment);
            }

            if (!$this->executeStatement(
                "
                UPDATE {$threadTable}
                SET last_message_id = ?,
                    last_message_at = ?,
                    last_message_preview = ?,
                    updated_at = ?
                WHERE brand_id = ?
                  AND id = ?
                ",
                array($messageId, $this->now(), $preview, $this->now(), $brandId, $threadId)
            )) {
                throw new \RuntimeException('Unable to update conversation metadata.');
            }

            if (!$this->executeStatement(
                "
                UPDATE {$memberTable}
                SET unread_count = unread_count + 1,
                    updated_at = ?
                WHERE brand_id = ?
                  AND thread_id = ?
                  AND factor_user_id <> ?
                  AND status = 'active'
                ",
                array($this->now(), $brandId, $threadId, $factorUserId)
            )) {
                throw new \RuntimeException('Unable to update recipient unread state.');
            }

            if (!$this->executeStatement(
                "
                UPDATE {$memberTable}
                SET last_read_message_id = ?,
                    last_read_at = ?,
                    unread_count = 0,
                    updated_at = ?
                WHERE brand_id = ?
                  AND thread_id = ?
                  AND factor_user_id = ?
                  AND status = 'active'
                ",
                array($messageId, $this->now(), $this->now(), $brandId, $threadId, $factorUserId)
            )) {
                throw new \RuntimeException('Unable to update sender read state.');
            }

            if (!$this->db->commit()) {
                throw new \RuntimeException('Unable to commit message.');
            }

            $recipientFactorUserIds = $this->getActiveRecipientFactorUserIds($brandId, $threadId, $factorUserId);

            return array(
                'success' => true,
                'message' => 'Message sent.',
                'message_id' => $messageId,
                'thread_id' => $threadId,
                'sender_factor_user_id' => $factorUserId,
                'recipient_factor_user_ids' => $recipientFactorUserIds,
                'preview' => $preview,
                'body' => $body,
                'has_attachments' => (int) $hasAttachments,
                'attachments' => $savedAttachments,
                'reply_to_message_id' => (int) ($replyMeta['reply_to_message_id'] ?? 0),
                'reply_preview' => (string) ($replyMeta['reply_preview'] ?? ''),
                'reply_sender_name' => (string) ($replyMeta['reply_sender_name'] ?? ''),
                'reply_sender_factor_user_id' => (int) ($replyMeta['reply_sender_factor_user_id'] ?? 0),
            );
        } catch (\Throwable $e) {
            $this->db->rollback();
            log_message('error', 'Messaging send message DB failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to save message.');
        }
    }

    public function editMessage(int $brandId, int $factorUserId, int $messageId, string $body): array
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $messageId <= 0) {
            return array('success' => false, 'message' => 'Invalid edit request.');
        }

        $body = trim($body);
        if ($body === '') {
            return array('success' => false, 'message' => 'Message cannot be empty.');
        }

        $messageTable = $this->tableName('messages');
        $row = $this->fetchOne(
            "
            SELECT id, thread_id, sender_factor_user_id, message_type, is_deleted
            FROM {$messageTable}
            WHERE brand_id = ? AND id = ?
            LIMIT 1
            ",
            array($brandId, $messageId)
        );

        if (empty($row)) {
            return array('success' => false, 'message' => 'Message not found.');
        }

        $threadId = (int) ($row['thread_id'] ?? 0);
        if (!$this->canAccessThread($brandId, $factorUserId, $threadId)) {
            return array('success' => false, 'message' => 'You cannot edit this message.');
        }

        if ((int) ($row['sender_factor_user_id'] ?? 0) !== $factorUserId) {
            return array('success' => false, 'message' => 'Only the sender can edit this message.');
        }

        if ((int) ($row['is_deleted'] ?? 0) === 1) {
            return array('success' => false, 'message' => 'Deleted messages cannot be edited.');
        }

        if ((string) ($row['message_type'] ?? '') !== 'text') {
            return array('success' => false, 'message' => 'Only text messages can be edited.');
        }

        $updated = $this->executeStatement(
            "
            UPDATE {$messageTable}
            SET body = ?,
                edited_at = ?,
                updated_at = ?
            WHERE brand_id = ?
              AND id = ?
            ",
            array($body, $this->now(), $this->now(), $brandId, $messageId)
        );

        if (!$updated) {
            return array('success' => false, 'message' => 'Unable to update message.');
        }

        return array(
            'success' => true,
            'message' => 'Message updated.',
            'message_id' => $messageId,
            'thread_id' => $threadId,
            'body' => $body,
            'message_row' => $this->getMessageById($brandId, $factorUserId, $messageId),
        );
    }

    public function softDeleteMessage(int $brandId, int $factorUserId, int $messageId): array
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $messageId <= 0) {
            return array('success' => false, 'message' => 'Invalid delete request.');
        }

        $messageTable = $this->tableName('messages');
        $row = $this->fetchOne(
            "
            SELECT id, thread_id, sender_factor_user_id, is_deleted
            FROM {$messageTable}
            WHERE brand_id = ? AND id = ?
            LIMIT 1
            ",
            array($brandId, $messageId)
        );

        if (empty($row)) {
            return array('success' => false, 'message' => 'Message not found.');
        }

        $threadId = (int) ($row['thread_id'] ?? 0);
        if (!$this->canAccessThread($brandId, $factorUserId, $threadId)) {
            return array('success' => false, 'message' => 'You cannot delete this message.');
        }

        if ((int) ($row['sender_factor_user_id'] ?? 0) !== $factorUserId) {
            return array('success' => false, 'message' => 'Only the sender can delete this message.');
        }

        if ((int) ($row['is_deleted'] ?? 0) === 1) {
            return array(
                'success' => true,
                'message' => 'Message already deleted.',
                'message_id' => $messageId,
                'thread_id' => $threadId,
            );
        }

        $updated = $this->executeStatement(
            "
            UPDATE {$messageTable}
            SET is_deleted = 1,
                deleted_at = ?,
                deleted_by_factor_user_id = ?,
                updated_at = ?
            WHERE brand_id = ?
              AND id = ?
            ",
            array($this->now(), $factorUserId, $this->now(), $brandId, $messageId)
        );

        if (!$updated) {
            return array('success' => false, 'message' => 'Unable to delete message.');
        }

        return array(
            'success' => true,
            'message' => 'Message deleted.',
            'message_id' => $messageId,
            'thread_id' => $threadId,
        );
    }

    public function toggleReaction(int $brandId, int $factorUserId, int $messageId, string $reaction): array
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $messageId <= 0) {
            return array('success' => false, 'message' => 'Invalid reaction request.');
        }

        $reaction = trim($reaction);
        if (!$this->isAllowedReaction($reaction)) {
            return array('success' => false, 'message' => 'Reaction is not allowed.');
        }

        $messageTable = $this->tableName('messages');
        $row = $this->fetchOne(
            "SELECT thread_id FROM {$messageTable} WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $messageId)
        );
        $threadId = (int) ($row['thread_id'] ?? 0);
        if ($threadId <= 0 || !$this->canAccessThread($brandId, $factorUserId, $threadId)) {
            return array('success' => false, 'message' => 'Message not found or access denied.');
        }

        if ($this->getThreadMemberStatus($brandId, $factorUserId, $threadId) !== 'active') {
            return array('success' => false, 'message' => 'You cannot react in this conversation.');
        }

        $reactionTable = $this->tableName('message_reactions');
        $existing = $this->fetchOne(
            "
            SELECT id FROM {$reactionTable}
            WHERE brand_id = ?
              AND message_id = ?
              AND factor_user_id = ?
              AND reaction = ?
            LIMIT 1
            ",
            array($brandId, $messageId, $factorUserId, $reaction)
        );

        if (!empty($existing['id'])) {
            $this->executeStatement(
                "DELETE FROM {$reactionTable} WHERE id = ?",
                array((int) $existing['id'])
            );
            $toggled = 'removed';
        } else {
            $inserted = $this->insertRow($reactionTable, array(
                'brand_id' => $brandId,
                'thread_id' => $threadId,
                'message_id' => $messageId,
                'factor_user_id' => $factorUserId,
                'reaction' => $reaction,
                'created_at' => $this->now(),
                'updated_at' => null,
            ));
            if ($inserted <= 0) {
                return array('success' => false, 'message' => 'Unable to save reaction.');
            }
            $toggled = 'added';
        }

        $summary = $this->getReactionsSummaryForMessages($brandId, array($messageId), $factorUserId);

        return array(
            'success' => true,
            'message' => $toggled === 'added' ? 'Reaction added.' : 'Reaction removed.',
            'message_id' => $messageId,
            'thread_id' => $threadId,
            'reaction' => $reaction,
            'toggled' => $toggled,
            'reactions' => $summary[$messageId] ?? array(),
        );
    }

    public function getMessageReactions(int $brandId, int $messageId): array
    {
        if ($brandId <= 0 || $messageId <= 0) {
            return array();
        }

        $messageTable = $this->tableName('messages');
        $exists = $this->fetchOne(
            "SELECT id FROM {$messageTable} WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $messageId)
        );
        if (empty($exists)) {
            return array();
        }

        $summary = $this->getReactionsSummaryForMessages($brandId, array($messageId), 0);

        return $summary[$messageId] ?? array();
    }

    public function updateMemberFlags(int $brandId, int $factorUserId, int $threadId, array $flags): array
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0 || empty($flags)) {
            return array('success' => false, 'message' => 'Invalid member flags request.');
        }

        if (!$this->canAccessThread($brandId, $factorUserId, $threadId)) {
            return array('success' => false, 'message' => 'Conversation not found or access denied.');
        }

        $allowedKeys = array('is_pinned', 'is_muted', 'is_archived');
        $sets = array();
        $params = array();
        foreach ($allowedKeys as $key) {
            if (array_key_exists($key, $flags)) {
                $sets[] = $key . ' = ?';
                $params[] = !empty($flags[$key]) ? 1 : 0;
            }
        }

        if (empty($sets)) {
            return array('success' => false, 'message' => 'No valid flags provided.');
        }

        $sets[] = 'updated_at = ?';
        $params[] = $this->now();
        $params[] = $brandId;
        $params[] = $threadId;
        $params[] = $factorUserId;

        $memberTable = $this->tableName('message_members');
        $updated = $this->executeStatement(
            '
            UPDATE ' . $memberTable . '
            SET ' . implode(', ', $sets) . '
            WHERE brand_id = ?
              AND thread_id = ?
              AND factor_user_id = ?
              AND status IN (\'active\', \'pending\')
            ',
            $params
        );

        if (!$updated) {
            return array('success' => false, 'message' => 'Unable to update conversation settings.');
        }

        return array(
            'success' => true,
            'message' => 'Conversation settings updated.',
            'thread_id' => $threadId,
            'thread' => $this->getThread($brandId, $factorUserId, $threadId),
        );
    }

    public function renameGroup(int $brandId, int $factorUserId, int $threadId, string $title): array
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0) {
            return array('success' => false, 'message' => 'Invalid rename request.');
        }

        if (!$this->isThreadOwner($brandId, $factorUserId, $threadId)) {
            return array('success' => false, 'message' => 'Only the group owner can rename this chat.');
        }

        $threadTable = $this->tableName('message_threads');
        $thread = $this->fetchOne(
            "SELECT thread_type FROM {$threadTable} WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
            array($brandId, $threadId)
        );
        if (empty($thread) || (string) ($thread['thread_type'] ?? '') !== 'group') {
            return array('success' => false, 'message' => 'Only group conversations can be renamed.');
        }

        $title = trim(preg_replace('/\s+/', ' ', $title));
        if ($title === '' || mb_strlen($title) < 3) {
            return array('success' => false, 'message' => 'Please enter a group name with at least 3 characters.');
        }
        if (mb_strlen($title) > 180) {
            $title = mb_substr($title, 0, 180);
        }

        $updated = $this->executeStatement(
            "
            UPDATE {$threadTable}
            SET title = ?,
                updated_at = ?
            WHERE brand_id = ?
              AND id = ?
            ",
            array($title, $this->now(), $brandId, $threadId)
        );

        if (!$updated) {
            return array('success' => false, 'message' => 'Unable to rename group.');
        }

        return array(
            'success' => true,
            'message' => 'Group renamed.',
            'thread_id' => $threadId,
            'title' => $title,
            'thread' => $this->getThread($brandId, $factorUserId, $threadId),
        );
    }

    public function addGroupMembers(int $brandId, int $factorUserId, int $threadId, array $memberFactorIds): array
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0) {
            return array('success' => false, 'message' => 'Invalid add members request.');
        }

        if (!$this->isThreadOwner($brandId, $factorUserId, $threadId)) {
            return array('success' => false, 'message' => 'Only the group owner can add members.');
        }

        if ($this->getThreadMemberStatus($brandId, $factorUserId, $threadId) !== 'active') {
            return array('success' => false, 'message' => 'You must be an active member to add others.');
        }

        $threadTable = $this->tableName('message_threads');
        $thread = $this->fetchOne(
            "SELECT thread_type FROM {$threadTable} WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
            array($brandId, $threadId)
        );
        if (empty($thread) || (string) ($thread['thread_type'] ?? '') !== 'group') {
            return array('success' => false, 'message' => 'Members can only be added to group chats.');
        }

        $uniqueFactorIds = array();
        foreach ($memberFactorIds as $memberFactorId) {
            $memberFactorId = (int) $memberFactorId;
            if ($memberFactorId > 0 && $memberFactorId !== $factorUserId) {
                $uniqueFactorIds[$memberFactorId] = $memberFactorId;
            }
        }

        if (empty($uniqueFactorIds)) {
            return array('success' => false, 'message' => 'Select at least one member to add.');
        }

        $added = 0;
        foreach ($uniqueFactorIds as $memberFactorId) {
            $user = $this->getDirectoryProfileByFactorUserId($brandId, $memberFactorId);
            if (empty($user)) {
                continue;
            }
            if ($this->ensureThreadMember($brandId, $threadId, $memberFactorId, 'member', 'pending')) {
                $added++;
            }
        }

        if ($added <= 0) {
            return array('success' => false, 'message' => 'No eligible members were added.');
        }

        return array(
            'success' => true,
            'message' => $added === 1 ? 'Member invitation sent.' : ($added . ' member invitations sent.'),
            'thread_id' => $threadId,
            'added_count' => $added,
            'members' => $this->getThreadMembers($brandId, $factorUserId, $threadId),
        );
    }

    public function removeGroupMember(int $brandId, int $factorUserId, int $threadId, int $targetFactorUserId): array
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0 || $targetFactorUserId <= 0) {
            return array('success' => false, 'message' => 'Invalid remove member request.');
        }

        if (!$this->canAccessThread($brandId, $factorUserId, $threadId)) {
            return array('success' => false, 'message' => 'Conversation not found or access denied.');
        }

        $threadTable = $this->tableName('message_threads');
        $thread = $this->fetchOne(
            "SELECT thread_type FROM {$threadTable} WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
            array($brandId, $threadId)
        );
        if (empty($thread) || (string) ($thread['thread_type'] ?? '') !== 'group') {
            return array('success' => false, 'message' => 'This action applies to group chats only.');
        }

        if ($targetFactorUserId !== $factorUserId && !$this->isThreadOwner($brandId, $factorUserId, $threadId)) {
            return array('success' => false, 'message' => 'Only the owner can remove other members.');
        }

        $memberTable = $this->tableName('message_members');
        $target = $this->fetchOne(
            "
            SELECT id, status, member_role
            FROM {$memberTable}
            WHERE brand_id = ?
              AND thread_id = ?
              AND factor_user_id = ?
            LIMIT 1
            ",
            array($brandId, $threadId, $targetFactorUserId)
        );

        if (empty($target) || !in_array((string) ($target['status'] ?? ''), array('active', 'pending'), true)) {
            return array('success' => false, 'message' => 'Member not found in this group.');
        }

        if ($targetFactorUserId !== $factorUserId
            && (string) ($target['member_role'] ?? '') === 'owner') {
            return array('success' => false, 'message' => 'The group owner cannot be removed.');
        }

        $updated = $this->executeStatement(
            "
            UPDATE {$memberTable}
            SET status = 'removed',
                unread_count = 0,
                updated_at = ?
            WHERE id = ?
            ",
            array($this->now(), (int) $target['id'])
        );

        if (!$updated) {
            return array('success' => false, 'message' => 'Unable to remove member.');
        }

        return array(
            'success' => true,
            'message' => $targetFactorUserId === $factorUserId ? 'You left the group.' : 'Member removed.',
            'thread_id' => $threadId,
            'removed_factor_user_id' => $targetFactorUserId,
            'members' => $this->getThreadMembers($brandId, $factorUserId, $threadId),
        );
    }

    public function leaveGroup(int $brandId, int $factorUserId, int $threadId): array
    {
        return $this->removeGroupMember($brandId, $factorUserId, $threadId, $factorUserId);
    }

    /**
     * Active member Factor IDs for realtime notify (excludes sender).
     *
     * @return int[]
     */
    public function getActiveRecipientFactorUserIds(int $brandId, int $threadId, int $excludeFactorUserId): array
    {
        if ($brandId <= 0 || $threadId <= 0) {
            return array();
        }

        $rows = $this->fetchAll(
            "
            SELECT factor_user_id
            FROM " . $this->tableName('message_members') . "
            WHERE brand_id = ?
              AND thread_id = ?
              AND status = 'active'
              AND factor_user_id > 0
              AND factor_user_id <> ?
            ORDER BY factor_user_id ASC
            ",
            array($brandId, $threadId, $excludeFactorUserId > 0 ? $excludeFactorUserId : 0)
        );

        $ids = array();
        foreach ($rows as $row) {
            $fid = (int) ($row['factor_user_id'] ?? 0);
            if ($fid > 0 && !in_array($fid, $ids, true)) {
                $ids[] = $fid;
            }
        }

        return $ids;
    }

    public function markThreadRead(int $brandId, int $factorUserId, int $threadId, int $lastMessageId = 0): bool
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0) {
            return false;
        }

        if (!$this->canAccessThread($brandId, $factorUserId, $threadId)) {
            return false;
        }

        if ($lastMessageId <= 0) {
            $row = $this->fetchOne(
                'SELECT MAX(id) AS last_message_id FROM ' . $this->tableName('messages')
                . ' WHERE brand_id = ? AND thread_id = ? AND is_deleted = 0',
                array($brandId, $threadId)
            );
            $lastMessageId = (int) ($row['last_message_id'] ?? 0);
        } else {
            $valid = $this->fetchOne(
                'SELECT id FROM ' . $this->tableName('messages')
                . ' WHERE brand_id = ? AND thread_id = ? AND id = ? LIMIT 1',
                array($brandId, $threadId, $lastMessageId)
            );
            if (empty($valid)) {
                return false;
            }
        }

        return $this->executeStatement(
            "
            UPDATE " . $this->tableName('message_members') . "
            SET last_read_message_id = ?,
                last_read_at = ?,
                unread_count = 0,
                updated_at = ?
            WHERE brand_id = ?
              AND thread_id = ?
              AND factor_user_id = ?
              AND status = 'active'
            ",
            array($lastMessageId > 0 ? $lastMessageId : null, $this->now(), $this->now(), $brandId, $threadId, $factorUserId)
        );
    }

    /**
     * Messaging search — Factor-linked employees only.
     */
    public function searchUsers(int $brandId, int $currentFactorUserId, string $query = '', int $limit = 25): array
    {
        if ($brandId <= 0 || $currentFactorUserId <= 0) {
            return array();
        }

        $limit = $this->safeLimit($limit, 25, 80);
        $userTable = $this->tableName('users');

        $where = "u.brand_id = ?
            AND u.status = 'active'
            AND u.can_message = 1
            AND u.factor_user_id IS NOT NULL
            AND u.factor_user_id > 0
            AND u.factor_user_id <> ?";
        $params = array($brandId, $currentFactorUserId);

        $query = trim($query);
        if ($query !== '') {
            $where .= " AND (
                u.display_name LIKE ?
                OR u.work_email LIKE ?
                OR u.employee_code LIKE ?
                OR u.mobile LIKE ?
                OR CAST(u.factor_user_id AS CHAR) LIKE ?
            )";
            $like = '%' . $query . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $rows = $this->fetchAll(
            "
            SELECT
                u.factor_user_id,
                u.brand_id,
                u.employee_code,
                u.display_name,
                u.work_email,
                u.mobile,
                u.user_type,
                u.can_message,
                u.status,
                u.branch_name,
                u.department_name,
                u.designation_name,
                u.profile_photo_path
            FROM {$userTable} u
            WHERE {$where}
            ORDER BY u.display_name ASC, u.factor_user_id ASC
            LIMIT {$limit}
            ",
            $params
        );

        $users = array();
        foreach ($rows as $row) {
            $users[] = $this->mapUserRow($row);
        }

        return $users;
    }

    public function getAttachment(int $brandId, int $factorUserId, int $attachmentId): array
    {
        $access = $this->getAttachmentAccess($brandId, $factorUserId, $attachmentId);
        return !empty($access['authorized']) && empty($access['deleted'])
            ? (array) ($access['attachment'] ?? array())
            : array();
    }

    /**
     * Resolve existence separately from membership so the API can return 404
     * for an unknown/other-brand ID and 403 for a known same-brand non-member.
     */
    public function getAttachmentAccess(int $brandId, int $factorUserId, int $attachmentId): array
    {
        $result = array('found' => false, 'authorized' => false, 'deleted' => false, 'attachment' => array());
        if ($brandId <= 0 || $factorUserId <= 0 || $attachmentId <= 0) {
            return $result;
        }

        $attachmentTable = $this->tableName('message_attachments');
        $messageTable = $this->tableName('messages');
        $memberTable = $this->tableName('message_members');

        $row = $this->fetchOne(
            "
            SELECT a.*, msg.is_deleted AS message_is_deleted, m.id AS authorized_member_id
            FROM {$attachmentTable} a
            INNER JOIN {$messageTable} msg
                ON msg.brand_id = a.brand_id
               AND msg.thread_id = a.thread_id
               AND msg.id = a.message_id
            LEFT JOIN {$memberTable} m
                ON m.brand_id = a.brand_id
               AND m.thread_id = a.thread_id
               AND m.factor_user_id = ?
               AND m.status = 'active'
            WHERE a.brand_id = ?
              AND a.id = ?
            LIMIT 1
            ",
            array($factorUserId, $brandId, $attachmentId)
        );

        if (empty($row)) {
            return $result;
        }

        $result['found'] = true;
        $result['authorized'] = !empty($row['authorized_member_id']);
        $result['deleted'] = (int) ($row['message_is_deleted'] ?? 0) === 1;
        unset($row['authorized_member_id'], $row['message_is_deleted']);
        $result['attachment'] = $row;
        return $result;
    }

    private function ensureThreadMember(
        int $brandId,
        int $threadId,
        int $factorUserId,
        string $role,
        string $status = 'active'
    ): bool {
        if ($brandId <= 0 || $threadId <= 0 || $factorUserId <= 0) {
            return false;
        }

        $memberTable = $this->tableName('message_members');
        $existing = $this->fetchOne(
            "SELECT id FROM {$memberTable} WHERE brand_id = ? AND thread_id = ? AND factor_user_id = ? LIMIT 1",
            array($brandId, $threadId, $factorUserId)
        );

        $status = $status === 'pending' ? 'pending' : 'active';

        if (!empty($existing['id'])) {
            return $this->executeStatement(
                "UPDATE {$memberTable} SET status = ?, is_archived = 0, updated_at = ?, joined_at = COALESCE(joined_at, ?) WHERE id = ?",
                array($status, $this->now(), $status === 'active' ? $this->now() : null, (int) $existing['id'])
            );
        }

        return $this->insertRow($memberTable, array(
            'brand_id' => $brandId,
            'thread_id' => $threadId,
            'factor_user_id' => $factorUserId,
            'member_role' => $role,
            'last_read_message_id' => null,
            'last_read_at' => $status === 'active' ? $this->now() : null,
            'unread_count' => 0,
            'is_archived' => 0,
            'is_muted' => 0,
            'is_pinned' => 0,
            'status' => $status,
            'joined_at' => $status === 'active' ? $this->now() : null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        )) > 0;
    }

    private function isThreadOwner(int $brandId, int $factorUserId, int $threadId): bool
    {
        if ($brandId <= 0 || $factorUserId <= 0 || $threadId <= 0) {
            return false;
        }

        $row = $this->fetchOne(
            "
            SELECT member_role, status
            FROM " . $this->tableName('message_members') . "
            WHERE brand_id = ?
              AND thread_id = ?
              AND factor_user_id = ?
            LIMIT 1
            ",
            array($brandId, $threadId, $factorUserId)
        );

        return !empty($row)
            && (string) ($row['status'] ?? '') === 'active'
            && (string) ($row['member_role'] ?? '') === 'owner';
    }

    private function isAllowedReaction(string $reaction): bool
    {
        if ($reaction === '' || mb_strlen($reaction) > 16) {
            return false;
        }
        if (in_array($reaction, $this->allowedReactionEmojis, true)) {
            return true;
        }

        return preg_match('/^[\p{So}\p{Sk}\x{200D}\x{FE0F}\x{20E3}\x{1F3FB}-\x{1F3FF}]+$/u', $reaction) === 1;
    }

    private function fetchReplyMessageRow(int $brandId, int $threadId, int $replyToMessageId): array
    {
        if ($brandId <= 0 || $threadId <= 0 || $replyToMessageId <= 0) {
            return array();
        }

        $messageTable = $this->tableName('messages');
        $userTable = $this->tableName('users');

        return $this->fetchOne(
            "
            SELECT
                m.id,
                m.body,
                m.is_deleted,
                m.message_type,
                m.has_attachments,
                m.sender_factor_user_id,
                u.display_name AS sender_name
            FROM {$messageTable} m
            LEFT JOIN {$userTable} u
                ON u.factor_user_id = m.sender_factor_user_id
               AND u.brand_id = m.brand_id
            WHERE m.brand_id = ?
              AND m.thread_id = ?
              AND m.id = ?
            LIMIT 1
            ",
            array($brandId, $threadId, $replyToMessageId)
        );
    }

    private function buildReplyMetaFromRow(array $row): array
    {
        return array(
            'reply_to_message_id' => (int) ($row['id'] ?? 0),
            'reply_preview' => $this->extractReplyPreviewFromRow($row),
            'reply_sender_name' => (string) ($row['sender_name'] ?? 'User'),
            'reply_sender_factor_user_id' => (int) ($row['sender_factor_user_id'] ?? 0),
        );
    }

    private function extractReplyPreviewFromRow(array $row): string
    {
        if ((int) ($row['is_deleted'] ?? 0) === 1) {
            return '';
        }

        $body = trim((string) ($row['body'] ?? ''));
        if ($body !== '') {
            return mb_strlen($body) > 180 ? mb_substr($body, 0, 180) . '…' : $body;
        }

        if ((int) ($row['has_attachments'] ?? 0) === 1
            || (string) ($row['message_type'] ?? '') === 'attachment') {
            return 'Attachment';
        }

        return '';
    }

    private function getAttachmentsForMessageIds(int $brandId, int $threadId, array $messageIds): array
    {
        $messageIds = array_values(array_filter(array_map('intval', $messageIds), static function ($id) {
            return $id > 0;
        }));
        if ($brandId <= 0 || $threadId <= 0 || empty($messageIds)) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
        $params = array_merge(array($brandId, $threadId), $messageIds);

        $rows = $this->fetchAll(
            "
            SELECT *
            FROM " . $this->tableName('message_attachments') . "
            WHERE brand_id = ?
              AND thread_id = ?
              AND message_id IN ({$placeholders})
            ORDER BY id ASC
            ",
            $params
        );

        $attachments = array();
        foreach ($rows as $row) {
            $messageId = (int) ($row['message_id'] ?? 0);
            if (!isset($attachments[$messageId])) {
                $attachments[$messageId] = array();
            }
            $attachments[$messageId][] = $this->mapAttachmentRow($row);
        }

        return $attachments;
    }

    private function getReactionsSummaryForMessages(int $brandId, array $messageIds, int $factorUserId): array
    {
        $messageIds = array_values(array_filter(array_map('intval', $messageIds), static function ($id) {
            return $id > 0;
        }));
        if ($brandId <= 0 || empty($messageIds)) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
        $params = array();
        $reactedByMeSql = '0 AS reacted_by_me';
        if ($factorUserId > 0) {
            $reactedByMeSql = 'MAX(CASE WHEN factor_user_id = ? THEN 1 ELSE 0 END) AS reacted_by_me';
            $params[] = $factorUserId;
        }
        $params[] = $brandId;
        foreach ($messageIds as $messageId) {
            $params[] = $messageId;
        }

        $rows = $this->fetchAll(
            "
            SELECT
                message_id,
                reaction,
                COUNT(*) AS reaction_count,
                {$reactedByMeSql}
            FROM " . $this->tableName('message_reactions') . "
            WHERE brand_id = ?
              AND message_id IN ({$placeholders})
            GROUP BY message_id, reaction
            ORDER BY message_id ASC, reaction ASC
            ",
            $params
        );

        $summary = array();
        foreach ($rows as $row) {
            $messageId = (int) ($row['message_id'] ?? 0);
            if ($messageId <= 0) {
                continue;
            }
            if (!isset($summary[$messageId])) {
                $summary[$messageId] = array();
            }
            $summary[$messageId][] = array(
                'reaction' => (string) ($row['reaction'] ?? ''),
                'count' => (int) ($row['reaction_count'] ?? 0),
                'reacted_by_me' => (int) ($row['reacted_by_me'] ?? 0) === 1,
            );
        }

        return $summary;
    }

    private function getReadReceiptsForMessageRows(int $brandId, int $threadId, array $messageRows): array
    {
        if ($brandId <= 0 || $threadId <= 0 || empty($messageRows)) {
            return array();
        }

        $memberTable = $this->tableName('message_members');
        $userTable = $this->tableName('users');

        $members = $this->fetchAll(
            "
            SELECT
                m.factor_user_id,
                m.last_read_message_id,
                m.last_read_at,
                u.display_name
            FROM {$memberTable} m
            LEFT JOIN {$userTable} u
                ON u.factor_user_id = m.factor_user_id
               AND u.brand_id = m.brand_id
            WHERE m.brand_id = ?
              AND m.thread_id = ?
              AND m.status = 'active'
            ",
            array($brandId, $threadId)
        );

        $receiptMap = array();
        foreach ($messageRows as $message) {
            $messageId = (int) ($message['id'] ?? 0);
            if ($messageId <= 0) {
                continue;
            }

            $senderId = (int) ($message['sender_factor_user_id'] ?? 0);
            $readBy = array();
            $notReadBy = array();
            $totalRecipients = 0;

            foreach ($members as $member) {
                $memberFactorId = (int) ($member['factor_user_id'] ?? 0);
                if ($memberFactorId <= 0 || $memberFactorId === $senderId) {
                    continue;
                }

                $totalRecipients++;
                $name = (string) ($member['display_name'] ?? 'User');
                $lastReadMessageId = (int) ($member['last_read_message_id'] ?? 0);
                $lastReadAt = (string) ($member['last_read_at'] ?? '');

                if ($lastReadMessageId >= $messageId) {
                    $readBy[] = array(
                        'id' => $memberFactorId,
                        'factor_user_id' => $memberFactorId,
                        'display_name' => $name,
                        'read_at' => $lastReadAt,
                    );
                } else {
                    $notReadBy[] = array(
                        'id' => $memberFactorId,
                        'factor_user_id' => $memberFactorId,
                        'display_name' => $name,
                    );
                }
            }

            $readCount = count($readBy);
            $receiptMap[$messageId] = array(
                'total_recipients' => $totalRecipients,
                'read_count' => $readCount,
                'is_read' => $totalRecipients > 0 && $readCount >= $totalRecipients,
                'read_by' => $readBy,
                'not_read_by' => $notReadBy,
                'label' => $totalRecipients <= 1
                    ? ($readCount > 0 ? 'Read' : 'Sent')
                    : ('Seen by ' . $readCount . ' of ' . $totalRecipients),
            );
        }

        return $receiptMap;
    }

    private function getReadReceiptsForThread(int $brandId, int $threadId): array
    {
        if ($brandId <= 0 || $threadId <= 0) {
            return array();
        }

        $messageTable = $this->tableName('messages');
        $messages = $this->fetchAll(
            "
            SELECT id, sender_factor_user_id
            FROM {$messageTable}
            WHERE brand_id = ?
              AND thread_id = ?
              AND is_deleted = 0
            ORDER BY id ASC
            LIMIT 500
            ",
            array($brandId, $threadId)
        );

        if (empty($messages)) {
            return array();
        }

        return $this->getReadReceiptsForMessageRows($brandId, $threadId, $messages);
    }

    private function getAttachmentsForThread(int $brandId, int $threadId): array
    {
        $rows = $this->fetchAll(
            "
            SELECT *
            FROM " . $this->tableName('message_attachments') . "
            WHERE brand_id = ?
              AND thread_id = ?
            ORDER BY id ASC
            ",
            array($brandId, $threadId)
        );

        $attachments = array();
        foreach ($rows as $row) {
            $messageId = (int) ($row['message_id'] ?? 0);
            if (!isset($attachments[$messageId])) {
                $attachments[$messageId] = array();
            }
            $attachments[$messageId][] = $this->mapAttachmentRow($row);
        }

        return $attachments;
    }

    private function mapThreadRow(array $row): array
    {
        $threadType = (string) ($row['thread_type'] ?? 'direct');
        $title = trim((string) ($row['title'] ?? ''));
        if ($title === '') {
            $title = trim((string) ($row['other_display_name'] ?? 'Conversation'));
        }

        $memberCount = (int) ($row['member_count'] ?? 0);
        $activeMemberCount = (int) ($row['active_member_count'] ?? $memberCount);
        $pendingMemberCount = (int) ($row['pending_member_count'] ?? 0);
        $myMemberStatus = (string) ($row['my_member_status'] ?? 'active');
        $lastMessageAt = (string) ($row['last_message_at'] ?? '');
        $requiresAcceptance = $myMemberStatus === 'pending' || $pendingMemberCount > 0;
        $canSend = $myMemberStatus === 'active' && ($threadType === 'direct'
            ? ($activeMemberCount >= 2 && $pendingMemberCount === 0)
            : ($activeMemberCount >= 2));

        $otherFactorId = (int) ($row['other_factor_user_id'] ?? 0);

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'brand_id' => (int) ($row['brand_id'] ?? 0),
            'thread_type' => $threadType,
            'direct_key' => (string) ($row['direct_key'] ?? ''),
            'created_by_factor_user_id' => (int) ($row['created_by_factor_user_id'] ?? 0),
            'title' => $title !== '' ? $title : 'Conversation',
            'last_message_preview' => (string) ($row['last_message_preview'] ?? ''),
            'last_message_at' => $lastMessageAt,
            'last_message_label' => $this->formatRelativeTime($lastMessageAt),
            'unread_count' => (int) ($row['unread_count'] ?? 0),
            'is_pinned' => (int) ($row['is_pinned'] ?? 0),
            'is_muted' => (int) ($row['is_muted'] ?? 0),
            'is_archived' => (int) ($row['is_archived'] ?? 0),
            'member_count' => $memberCount,
            'active_member_count' => $activeMemberCount,
            'pending_member_count' => $pendingMemberCount,
            'my_member_role' => (string) ($row['my_member_role'] ?? 'member'),
            'my_member_status' => $myMemberStatus,
            'is_pending_invite' => $myMemberStatus === 'pending',
            'requires_acceptance' => $requiresAcceptance,
            'can_send' => $canSend,
            'is_group' => $threadType === 'group',
            'other_user' => array(
                'id' => $otherFactorId,
                'factor_user_id' => $otherFactorId,
                'display_name' => (string) ($row['other_display_name'] ?? ''),
                'work_email' => (string) ($row['other_work_email'] ?? ''),
                'employee_code' => (string) ($row['other_employee_code'] ?? ''),
                'user_type' => (string) ($row['other_user_type'] ?? ''),
                'branch_name' => (string) ($row['branch_name'] ?? ''),
                'department_name' => (string) ($row['department_name'] ?? ''),
                'designation_name' => (string) ($row['designation_name'] ?? ''),
                'initials' => $this->initials((string) ($row['other_display_name'] ?? $title)),
                'profile_photo_path' => $this->visibleProfilePhoto((string) ($row['other_profile_photo_path'] ?? '')),
                'can_message' => $otherFactorId > 0,
            ),
        );
    }

    private function mapMessageRow(
        array $row,
        int $currentFactorUserId,
        array $attachments,
        array $readReceipt = array(),
        array $reactions = array()
    ): array {
        $createdAt = (string) ($row['created_at'] ?? '');
        $senderName = (string) ($row['sender_name'] ?? 'User');
        $senderFactorId = (int) ($row['sender_factor_user_id'] ?? 0);
        $isDeleted = (int) ($row['is_deleted'] ?? 0) === 1;
        $editedAt = (string) ($row['edited_at'] ?? '');
        $replyToMessageId = (int) ($row['reply_to_message_id'] ?? 0);
        $replyPreview = '';
        $replySenderName = '';
        $replySenderFactorUserId = 0;

        if ($replyToMessageId > 0) {
            $replySenderFactorUserId = (int) ($row['reply_sender_factor_user_id'] ?? 0);
            $replySenderName = (string) ($row['reply_sender_name'] ?? 'User');
            $replyPreview = $this->extractReplyPreviewFromRow(array(
                'body' => (string) ($row['reply_body'] ?? ''),
                'is_deleted' => (int) ($row['reply_is_deleted'] ?? 0),
                'message_type' => (string) ($row['reply_message_type'] ?? 'text'),
                'has_attachments' => (int) ($row['reply_has_attachments'] ?? 0),
            ));
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'thread_id' => (int) ($row['thread_id'] ?? 0),
            'sender_id' => $senderFactorId,
            'sender_factor_user_id' => $senderFactorId,
            'sender_name' => $senderName,
            'sender_initials' => $this->initials($senderName),
            'sender_profile_photo_path' => $this->visibleProfilePhoto((string) ($row['sender_profile_photo_path'] ?? '')),
            'message_type' => (string) ($row['message_type'] ?? 'text'),
            'body' => $isDeleted ? '' : (string) ($row['body'] ?? ''),
            'reply_to_message_id' => $replyToMessageId,
            'reply_preview' => $replyPreview,
            'reply_sender_name' => $replySenderName,
            'reply_sender_factor_user_id' => $replySenderFactorUserId,
            'has_attachments' => (int) ($row['has_attachments'] ?? 0),
            'attachments' => $isDeleted ? array() : $attachments,
            'edited_at' => $editedAt,
            'is_edited' => $editedAt !== '',
            'is_deleted' => $isDeleted ? 1 : 0,
            'deleted_at' => (string) ($row['deleted_at'] ?? ''),
            'delivery_status' => 'saved',
            'reactions' => $reactions,
            'created_at' => $createdAt,
            'created_label' => $this->formatRelativeTime($createdAt),
            'created_time' => $this->formatClockTime($createdAt),
            'is_mine' => $senderFactorId > 0 && $senderFactorId === $currentFactorUserId,
            'read_receipt' => $readReceipt,
        );
    }

    private function mapAttachmentRow(array $row): array
    {
        $extension = strtolower((string) ($row['extension'] ?? ''));
        $mimeType = (string) ($row['mime_type'] ?? '');
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'original_name' => (string) ($row['original_name'] ?? ''),
            'name' => (string) ($row['original_name'] ?? ''),
            'mime_type' => $mimeType,
            'extension' => $extension,
            'size_bytes' => (int) ($row['size_bytes'] ?? 0),
            'size' => (int) ($row['size_bytes'] ?? 0),
            'size_label' => $this->formatBytes((int) ($row['size_bytes'] ?? 0)),
            'uploaded_by_factor_user_id' => (int) ($row['uploaded_by_factor_user_id'] ?? 0),
            'is_image' => in_array($extension, array('jpg', 'jpeg', 'png', 'webp'), true)
                && strpos(strtolower($mimeType), 'image/') === 0,
            'download_url' => '',
        );
    }

    private function mapUserRow(array $row): array
    {
        $name = (string) ($row['display_name'] ?? 'User');
        $factorUserId = (int) ($row['factor_user_id'] ?? 0);

        return array(
            'id' => $factorUserId,
            'factor_user_id' => $factorUserId,
            'brand_id' => (int) ($row['brand_id'] ?? 0),
            'display_name' => $name,
            'name' => $name,
            'work_email' => (string) ($row['work_email'] ?? ''),
            'employee_code' => (string) ($row['employee_code'] ?? ''),
            'mobile' => (string) ($row['mobile'] ?? ''),
            'user_type' => (string) ($row['user_type'] ?? ''),
            'branch_name' => (string) ($row['branch_name'] ?? ''),
            'department_name' => (string) ($row['department_name'] ?? ''),
            'designation_name' => (string) ($row['designation_name'] ?? ''),
            'initials' => $this->initials($name),
            'profile_photo_path' => $this->visibleProfilePhoto((string) ($row['profile_photo_path'] ?? '')),
            'can_message' => $factorUserId > 0,
        );
    }

    private function buildAttachmentPreview(array $attachments): string
    {
        $count = count($attachments);
        if ($count <= 0) {
            return 'Attachment';
        }
        if ($count === 1) {
            $attachment = (array) $attachments[0];
            $extension = strtolower((string) ($attachment['extension'] ?? ''));
            $mimeType = strtolower((string) ($attachment['mime_type'] ?? ''));
            if (in_array($extension, array('jpg', 'jpeg', 'png', 'webp'), true)
                && strpos($mimeType, 'image/') === 0) {
                return 'Photo: ' . (string) ($attachment['original_name'] ?? 'image');
            }
            return 'Attachment: ' . (string) ($attachment['original_name'] ?? 'file');
        }
        return $count . ' attachments';
    }

    private function initials(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return 'U';
        }

        $parts = preg_split('/\s+/', $name);
        $initials = '';
        foreach ($parts as $part) {
            if ($part !== '') {
                $initials .= mb_strtoupper(mb_substr($part, 0, 1));
            }
            if (mb_strlen($initials) >= 2) {
                break;
            }
        }

        return $initials !== '' ? $initials : 'U';
    }

    private function formatRelativeTime(string $dateTime): string
    {
        if ($dateTime === '') {
            return '';
        }

        $timestamp = strtotime($dateTime);
        if (!$timestamp) {
            return '';
        }

        $diff = time() - $timestamp;
        if ($diff < 60) {
            return 'Just now';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . 'm ago';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . 'h ago';
        }
        if ($diff < 172800) {
            return 'Yesterday';
        }

        return date('M d', $timestamp);
    }

    private function formatClockTime(string $dateTime): string
    {
        $timestamp = strtotime($dateTime);
        return $timestamp ? date('h:i A', $timestamp) : '';
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = array('B', 'KB', 'MB', 'GB');
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);
        $value = $bytes / pow(1024, $power);

        return round($value, $power === 0 ? 0 : 1) . ' ' . $units[$power];
    }

    private function visibleProfilePhoto(string $path): string
    {
        $path = trim($path);
        if ($path === '' || !class_exists('\\App\\Services\\HRMS\\HRMSStorageService')) {
            return '';
        }
        try {
            return (new \App\Services\HRMS\HRMSStorageService())->existingPublicPath($path);
        } catch (\Throwable $e) {
            return '';
        }
    }
}
