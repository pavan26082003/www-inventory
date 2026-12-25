<?php

namespace App\Models\ProjectManagement;

/**
 * PMS notification/inbox persistence.
 *
 * Notifications are scoped by ERP brand + ERP user id. The originating
 * business record remains authoritative; notification rows only carry a
 * compact navigation snapshot.
 * PHP 7.4 compatible.
 */
class ProjectManagementNotificationModel extends ProjectManagementBaseModel
{
    /** @var array|null */
    private $notificationSchemaStatusCache = null;

    public function getSummary(array $context, int $recentLimit = 6): array
    {
        $this->requireView($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $recentLimit = max(1, min(12, $recentLimit));

        $counts = $this->fetchOne(
            'SELECT COUNT(*) AS total_unread, ' .
            "SUM(CASE WHEN category='mentions' THEN 1 ELSE 0 END) AS mentions, " .
            "SUM(CASE WHEN category='messages' THEN 1 ELSE 0 END) AS messages, " .
            "SUM(CASE WHEN category='assignments' THEN 1 ELSE 0 END) AS assignments, " .
            "SUM(CASE WHEN category='reviews' THEN 1 ELSE 0 END) AS reviews, " .
            "SUM(CASE WHEN category='updates' THEN 1 ELSE 0 END) AS updates " .
            'FROM ' . $this->tableName('notifications') . ' WHERE brand_id=? AND recipient_user_id=? AND read_at IS NULL AND deleted_at IS NULL',
            array($brandId, $userId)
        );

        $recent = $this->fetchAll(
            'SELECT * FROM ' . $this->tableName('notifications') . ' WHERE brand_id=? AND recipient_user_id=? AND read_at IS NULL AND deleted_at IS NULL ORDER BY created_at DESC,id DESC LIMIT ' . $recentLimit,
            array($brandId, $userId)
        );

        return array(
            'unread' => (int) ($counts['total_unread'] ?? 0),
            'categories' => array(
                'mentions' => (int) ($counts['mentions'] ?? 0),
                'messages' => (int) ($counts['messages'] ?? 0),
                'assignments' => (int) ($counts['assignments'] ?? 0),
                'reviews' => (int) ($counts['reviews'] ?? 0),
                'updates' => (int) ($counts['updates'] ?? 0),
            ),
            'recent' => array_map(array($this, 'decorateRow'), $recent),
        );
    }

    public function getInbox(array $context, array $filters = array()): array
    {
        $this->requireView($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $category = strtolower(trim((string) ($filters['category'] ?? 'all')));
        $unreadOnly = !empty($filters['unread_only']);
        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = max(10, min(100, (int) ($filters['limit'] ?? 40)));
        $offset = ($page - 1) * $limit;

        $where = array('brand_id=?', 'recipient_user_id=?', 'deleted_at IS NULL');
        $params = array($brandId, $userId);
        if ($category !== '' && $category !== 'all') {
            $allowed = array('mentions','messages','assignments','reviews','updates');
            if (in_array($category, $allowed, true)) {
                $where[] = 'category=?';
                $params[] = $category;
            }
        }
        if ($unreadOnly) {
            $where[] = 'read_at IS NULL';
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) $this->scalar('SELECT COUNT(*) FROM ' . $this->tableName('notifications') . ' WHERE ' . $whereSql, $params, 0);
        $rows = $this->fetchAll(
            'SELECT * FROM ' . $this->tableName('notifications') . ' WHERE ' . $whereSql . ' ORDER BY created_at DESC,id DESC LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params
        );

        return array(
            'notifications' => array_map(array($this, 'decorateRow'), $rows),
            'summary' => $this->getSummary($context, 6),
            'pagination' => array(
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'has_more' => ($offset + count($rows)) < $total ? 1 : 0,
            ),
        );
    }


    public function commentEventSnapshot(int $brandId, int $commentId): array
    {
        if ($brandId <= 0 || $commentId <= 0) return array();
        $comment = $this->fetchOne(
            'SELECT c.*,p.project_code,p.title AS project_title FROM ' . $this->tableName('comments') . ' c ' .
            'INNER JOIN ' . $this->tableName('projects') . ' p ON p.id=c.project_id AND p.brand_id=c.brand_id ' .
            'WHERE c.brand_id=? AND c.id=? AND c.deleted_at IS NULL LIMIT 1',
            array($brandId, $commentId)
        );
        if (empty($comment)) return array();
        $rows = $this->fetchAll(
            'SELECT DISTINCT recipient_user_id FROM ' . $this->tableName('comment_mentions') . ' WHERE brand_id=? AND comment_id=?',
            array($brandId, $commentId)
        );
        $recipients = array();
        foreach ($rows as $row) {
            $id = (int) ($row['recipient_user_id'] ?? 0);
            if ($id > 0) $recipients[$id] = $id;
        }
        $replyRecipientId = 0;
        if (!empty($comment['parent_comment_id'])) {
            $parent = $this->fetchOne(
                'SELECT created_by_id FROM ' . $this->tableName('comments') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
                array($brandId, (int) $comment['parent_comment_id'])
            );
            $replyRecipientId = (int) ($parent['created_by_id'] ?? 0);
        }
        return array('comment' => $comment, 'recipient_user_ids' => array_values($recipients), 'reply_recipient_user_id' => $replyRecipientId);
    }

    public function messageEventSnapshot(int $brandId, int $threadId, int $messageId): array
    {
        if ($brandId <= 0 || $threadId <= 0 || $messageId <= 0) return array();
        $message = $this->fetchOne(
            'SELECT m.body,t.thread_type,t.source_id,t.title FROM ' . $this->tableName('messages') . ' m ' .
            'INNER JOIN ' . $this->tableName('message_threads') . ' t ON t.id=m.thread_id AND t.brand_id=m.brand_id ' .
            'WHERE m.brand_id=? AND m.id=? AND m.thread_id=? LIMIT 1',
            array($brandId, $messageId, $threadId)
        );
        if (empty($message)) return array();
        $memberRows = $this->fetchAll(
            'SELECT user_id FROM ' . $this->tableName('message_thread_members') . " WHERE brand_id=? AND thread_id=? AND status='active'",
            array($brandId, $threadId)
        );
        $mentionRows = $this->fetchAll(
            'SELECT DISTINCT recipient_user_id FROM ' . $this->tableName('message_mentions') . ' WHERE brand_id=? AND message_id=?',
            array($brandId, $messageId)
        );
        $members = array();
        foreach ($memberRows as $row) { $id=(int)($row['user_id']??0); if($id>0)$members[$id]=$id; }
        $mentions = array();
        foreach ($mentionRows as $row) { $id=(int)($row['recipient_user_id']??0); if($id>0)$mentions[$id]=$id; }
        return array('message'=>$message,'member_user_ids'=>array_values($members),'mentioned_user_ids'=>array_values($mentions));
    }

    public function projectTeamRecipientIds(int $brandId, int $projectId, int $teamId): array
    {
        if ($brandId <= 0 || $projectId <= 0 || $teamId <= 0) return array();
        $rows = $this->fetchAll(
            'SELECT DISTINCT ptm.user_id FROM ' . $this->tableName('project_teams') . ' pt ' .
            'INNER JOIN ' . $this->tableName('project_team_members') . " ptm ON ptm.project_team_id=pt.id AND ptm.brand_id=pt.brand_id AND ptm.status='active' " .
            "WHERE pt.brand_id=? AND pt.project_id=? AND pt.team_id=? AND pt.status='active'",
            array($brandId, $projectId, $teamId)
        );
        $out=array(); foreach($rows as $row){$id=(int)($row['user_id']??0); if($id>0)$out[$id]=$id;}
        return array_values($out);
    }

    public function projectRecipientIds(int $brandId, int $projectId): array
    {
        if ($brandId <= 0 || $projectId <= 0) return array();
        $rows = $this->fetchAll(
            'SELECT DISTINCT user_id FROM ' . $this->tableName('project_members') . " WHERE brand_id=? AND project_id=? AND status='active' AND user_id IS NOT NULL",
            array($brandId, $projectId)
        );
        $out = array();
        foreach ($rows as $row) {
            $id = (int) ($row['user_id'] ?? 0);
            if ($id > 0) $out[$id] = $id;
        }
        return array_values($out);
    }

    public function timesheetReviewerRecipientIds(int $brandId, int $projectId): array
    {
        if ($brandId <= 0 || $projectId <= 0) return array();

        $rows = $this->fetchAll(
            'SELECT DISTINCT pm.user_id FROM ' . $this->tableName('project_members') . ' pm ' .
            'LEFT JOIN ' . $this->tableName('project_role_permissions') . " prp ON prp.role_id=pm.project_role_id AND prp.permission_key='timesheets.review' AND prp.allowed=1 " .
            "WHERE pm.brand_id=? AND pm.project_id=? AND pm.status='active' AND pm.user_id IS NOT NULL " .
            "AND (prp.id IS NOT NULL OR (pm.project_role_id IS NULL AND (LOWER(TRIM(pm.role_name)) IN ('project owner','project manager','reviewer') OR pm.access_level IN ('full','manage_work','review_only'))))",
            array($brandId, $projectId)
        );

        $out = array();
        foreach ($rows as $row) {
            $id = (int) ($row['user_id'] ?? 0);
            if ($id > 0) $out[$id] = $id;
        }
        return array_values($out);
    }

    public function notificationSchemaStatus(): array
    {
        if (is_array($this->notificationSchemaStatusCache)) {
            return $this->notificationSchemaStatusCache;
        }

        $table = $this->tableName('notifications');
        $required = array(
            'id','brand_id','recipient_user_id','actor_user_id','actor_name',
            'notification_type','category','title','body','project_id',
            'context_type','context_id','context_sub_id','target_page','target_mode',
            'source_key','read_at','created_at','updated_at','deleted_at'
        );

        if (!$this->tableExists($table)) {
            $this->notificationSchemaStatusCache = array(
                'ready' => false,
                'missing' => array($table),
            );
            return $this->notificationSchemaStatusCache;
        }

        $rows = $this->fetchAll(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',
            array($table)
        );
        $found = array();
        foreach ($rows as $row) {
            $column = (string) ($row['COLUMN_NAME'] ?? '');
            if ($column !== '') $found[$column] = true;
        }

        $missing = array();
        foreach ($required as $column) {
            if (empty($found[$column])) $missing[] = $table . '.' . $column;
        }

        $this->notificationSchemaStatusCache = array(
            'ready' => empty($missing),
            'missing' => $missing,
        );
        return $this->notificationSchemaStatusCache;
    }

    /**
     * Keep centralized Inbox state aligned when a user reads a Messages thread.
     * This is called only after Messaging has already enforced thread access.
     */
    public function markMessageThreadRead(array $context, int $threadId, int $messageId = 0): void
    {
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        if ($brandId <= 0 || $userId <= 0 || $threadId <= 0 || !$this->tableExists($this->tableName('notifications'))) {
            return;
        }

        $now = $this->now();
        $sql = 'UPDATE ' . $this->tableName('notifications') .
            " SET read_at=?,updated_at=? WHERE brand_id=? AND recipient_user_id=? AND read_at IS NULL AND deleted_at IS NULL AND context_type='message_thread' AND context_id=?";
        $params = array($now, $now, $brandId, $userId, $threadId);
        if ($messageId > 0) {
            $sql .= ' AND (context_sub_id IS NULL OR context_sub_id<=?)';
            $params[] = $messageId;
        }
        $this->executeStatement($sql, $params);
    }

    public function markRead(array $context, int $notificationId): array
    {
        $this->requireView($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $row = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('notifications') . ' WHERE brand_id=? AND recipient_user_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $userId, $notificationId)
        );
        if (empty($row)) {
            return $this->fail('Notification not found.');
        }
        $this->updateRows($this->tableName('notifications'), array('read_at' => $this->now(), 'updated_at' => $this->now()), array('brand_id' => $brandId, 'recipient_user_id' => $userId, 'id' => $notificationId));
        return $this->ok(array('notification_id' => $notificationId, 'summary' => $this->getSummary($context, 6)), 'Notification marked read.');
    }

    public function markAllRead(array $context, string $category = 'all'): array
    {
        $this->requireView($context);
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $category = strtolower(trim($category));
        $sql = 'UPDATE ' . $this->tableName('notifications') . ' SET read_at=?,updated_at=? WHERE brand_id=? AND recipient_user_id=? AND read_at IS NULL AND deleted_at IS NULL';
        $params = array($this->now(), $this->now(), $brandId, $userId);
        if (in_array($category, array('mentions','messages','assignments','reviews','updates'), true)) {
            $sql .= ' AND category=?';
            $params[] = $category;
        }
        $this->executeStatement($sql, $params);
        return $this->ok(array('summary' => $this->getSummary($context, 6)), 'Notifications marked read.');
    }

    /**
     * Insert one notification. source_key is an idempotency key scoped to the
     * recipient so retries do not produce duplicate inbox rows.
     */
    public function createNotification(array $event): int
    {
        $brandId = max(0, (int) ($event['brand_id'] ?? 0));
        $recipientId = max(0, (int) ($event['recipient_user_id'] ?? 0));
        $schema = $this->notificationSchemaStatus();
        if ($brandId <= 0 || $recipientId <= 0 || empty($schema['ready'])) {
            return 0;
        }
        $sourceKey = trim((string) ($event['source_key'] ?? ''));
        if ($sourceKey === '') {
            $sourceKey = sha1(implode('|', array(
                $brandId,
                $recipientId,
                (string) ($event['notification_type'] ?? 'update'),
                (string) ($event['context_type'] ?? ''),
                (string) ($event['context_id'] ?? ''),
                (string) ($event['context_sub_id'] ?? ''),
                (string) ($event['title'] ?? ''),
            )));
        }
        $existing = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('notifications') . ' WHERE brand_id=? AND recipient_user_id=? AND source_key=? LIMIT 1',
            array($brandId, $recipientId, $sourceKey)
        );
        if (!empty($existing['id'])) {
            return (int) $existing['id'];
        }

        $actorId = max(0, (int) ($event['actor_user_id'] ?? 0));
        $createdAt = trim((string) ($event['created_at'] ?? '')) ?: $this->now();
        return $this->insertRow($this->tableName('notifications'), array(
            'brand_id' => $brandId,
            'recipient_user_id' => $recipientId,
            'actor_user_id' => $actorId > 0 ? $actorId : null,
            'actor_name' => $this->short((string) ($event['actor_name'] ?? ''), 160),
            'notification_type' => $this->short((string) ($event['notification_type'] ?? 'update'), 80),
            'category' => $this->normalCategory((string) ($event['category'] ?? 'updates')),
            'title' => $this->short((string) ($event['title'] ?? 'PMS update'), 190),
            'body' => $this->short((string) ($event['body'] ?? ''), 700),
            'project_id' => !empty($event['project_id']) ? (int) $event['project_id'] : null,
            'context_type' => $this->short((string) ($event['context_type'] ?? ''), 60),
            'context_id' => !empty($event['context_id']) ? (int) $event['context_id'] : null,
            'context_sub_id' => !empty($event['context_sub_id']) ? (int) $event['context_sub_id'] : null,
            'target_page' => $this->short((string) ($event['target_page'] ?? 'dashboard'), 80),
            'target_mode' => $this->short((string) ($event['target_mode'] ?? 'page'), 40),
            'source_key' => $this->short($sourceKey, 190),
            'read_at' => null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
            'deleted_at' => null,
        ));
    }

    private function decorateRow(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'type' => (string) ($row['notification_type'] ?? 'update'),
            'category' => (string) ($row['category'] ?? 'updates'),
            'title' => (string) ($row['title'] ?? 'PMS update'),
            'body' => (string) ($row['body'] ?? ''),
            'actor_user_id' => !empty($row['actor_user_id']) ? (int) $row['actor_user_id'] : null,
            'actor_name' => (string) ($row['actor_name'] ?? ''),
            'project_id' => !empty($row['project_id']) ? (int) $row['project_id'] : null,
            'context_type' => (string) ($row['context_type'] ?? ''),
            'context_id' => !empty($row['context_id']) ? (int) $row['context_id'] : null,
            'context_sub_id' => !empty($row['context_sub_id']) ? (int) $row['context_sub_id'] : null,
            'target_page' => (string) ($row['target_page'] ?? 'dashboard'),
            'target_mode' => (string) ($row['target_mode'] ?? 'page'),
            'is_read' => !empty($row['read_at']) ? 1 : 0,
            'read_at' => $row['read_at'] ?? null,
            'created_at' => $row['created_at'] ?? null,
        );
    }

    private function normalCategory(string $category): string
    {
        $category = strtolower(trim($category));
        return in_array($category, array('mentions','messages','assignments','reviews','updates'), true) ? $category : 'updates';
    }

    private function short(string $value, int $max): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value));
        if ((function_exists('mb_strlen') ? mb_strlen($value) : strlen($value)) <= $max) {
            return $value;
        }
        return function_exists('mb_substr') ? mb_substr($value, 0, $max - 3) . '...' : substr($value, 0, $max - 3) . '...';
    }

    private function brandId(array $context): int
    {
        return max(0, (int) ($context['brand_id'] ?? 0));
    }

    private function userId(array $context): int
    {
        return max(0, (int) ($context['external_user_id'] ?? ($context['user_id'] ?? 0)));
    }

    private function canView(array $context): bool
    {
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        foreach ($permissions as $permission) {
            $key = is_array($permission) ? (string) ($permission['permission_key'] ?? ($permission['key'] ?? '')) : (string) $permission;
            if (in_array(trim($key), array('*','project_management.admin','project_management.notifications.view'), true)) {
                return true;
            }
        }
        return false;
    }

    private function requireView(array $context): void
    {
        if ($this->brandId($context) <= 0 || $this->userId($context) <= 0) {
            throw new \RuntimeException('Authenticated ERP user and brand context are required for PMS notifications.');
        }
        if (!$this->canView($context)) {
            throw new \RuntimeException('You do not have permission to view PMS notifications.');
        }
        $schema = $this->notificationSchemaStatus();
        if (empty($schema['ready'])) {
            $missing = is_array($schema['missing'] ?? null) ? implode(', ', $schema['missing']) : '';
            $suffix = $missing !== '' ? ' Missing: ' . $missing . '.' : '';
            throw new \RuntimeException(
                'PMS notifications schema is not installed or is incomplete. Run Databases/Patches/PMS_Phase14E1_Notifications_Inbox_Completion_Patch.sql.' . $suffix
            );
        }
    }

    private function ok(array $data = array(), string $message = 'Success'): array
    {
        return array('success' => true, 'message' => $message, 'data' => $data);
    }

    private function fail(string $message, array $data = array()): array
    {
        return array('success' => false, 'message' => $message, 'data' => $data);
    }
}
