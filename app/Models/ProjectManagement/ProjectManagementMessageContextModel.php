<?php

namespace App\Models\ProjectManagement;

/**
 * Canonical PMS context references attached to Messages.
 *
 * This model owns cross-context lookup and access validation so Messaging does
 * not depend on the legacy all-in-one ProjectManagementModel merely to display
 * a context card. Project/work/comment mutation rules remain in their domain
 * model and are orchestrated by ProjectManagementCollaborationService.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementMessageContextModel extends ProjectManagementBaseModel
{
    private const SUPPORTED_TYPES = array(
        'project', 'work_item', 'milestone', 'meeting', 'meeting_action',
        'sprint', 'release', 'document', 'timesheet', 'comment'
    );

    /** @var ProjectManagementModel|null */
    private $projectAccessModel = null;

    public function resolveContext(array $context, string $contextType, int $contextId): array
    {
        $contextType = strtolower(trim($contextType));
        $contextId = max(0, $contextId);
        if ($contextId <= 0 || !in_array($contextType, self::SUPPORTED_TYPES, true)) {
            return array();
        }
        if ($contextType === 'comment') {
            return $this->resolveCommentContext($context, $contextId);
        }

        $brandId = $this->brandId($context);
        $projectId = $this->resolveProjectId($brandId, $contextType, $contextId);
        if ($projectId <= 0
            || !$this->canAccessProject($context, $projectId)
            || !$this->canAccessContextType($context, $contextType, $projectId)) {
            return array();
        }
        $project = $this->fetchOne(
            'SELECT id,project_code,title FROM ' . $this->tableName('projects') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $projectId)
        );
        if (empty($project)) {
            return array();
        }

        $title = '';
        $code = '';
        $subtitle = '';
        $page = 'projects';

        if ($contextType === 'project') {
            $title = (string) ($project['title'] ?? 'Project');
            $code = (string) ($project['project_code'] ?? '');
        } elseif ($contextType === 'work_item') {
            $row = $this->fetchOne('SELECT item_code,title,status FROM ' . $this->tableName('work_items') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1', array($brandId, $contextId));
            $title = (string) ($row['title'] ?? 'Work Item');
            $code = (string) ($row['item_code'] ?? '');
            $subtitle = $this->label((string) ($row['status'] ?? ''));
            $page = 'work-items';
        } elseif ($contextType === 'milestone') {
            $row = $this->fetchOne('SELECT title,due_date,status FROM ' . $this->tableName('milestones') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $contextId));
            $title = (string) ($row['title'] ?? 'Milestone');
            $subtitle = !empty($row['due_date']) ? 'Due ' . (string) $row['due_date'] : $this->label((string) ($row['status'] ?? ''));
            $page = 'milestones';
        } elseif ($contextType === 'meeting') {
            $row = $this->fetchOne('SELECT title,meeting_type,scheduled_at FROM ' . $this->tableName('meetings') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $contextId));
            $title = (string) ($row['title'] ?? 'Meeting');
            $subtitle = trim((string) ($row['meeting_type'] ?? 'Project Meeting') . (!empty($row['scheduled_at']) ? ' · ' . (string) $row['scheduled_at'] : ''));
            $page = 'meetings';
        } elseif ($contextType === 'meeting_action') {
            $row = $this->fetchOne('SELECT title,status FROM ' . $this->tableName('meeting_actions') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $contextId));
            $title = (string) ($row['title'] ?? 'Meeting Action');
            $subtitle = 'Action · ' . ($this->label((string) ($row['status'] ?? '')) ?: 'Open');
            $page = 'meetings';
        } elseif ($contextType === 'sprint') {
            $row = $this->fetchOne('SELECT sprint_code,sprint_name,status FROM ' . $this->tableName('sprints') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $contextId));
            $title = (string) ($row['sprint_name'] ?? 'Sprint');
            $code = (string) ($row['sprint_code'] ?? '');
            $subtitle = 'Agile Sprint · ' . ($this->label((string) ($row['status'] ?? '')) ?: 'Planned');
            $page = 'projects';
        } elseif ($contextType === 'release') {
            $row = $this->fetchOne('SELECT release_code,release_name,version_label,status FROM ' . $this->tableName('releases') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $contextId));
            $title = (string) ($row['release_name'] ?? 'Release');
            $code = (string) ($row['version_label'] ?? ($row['release_code'] ?? ''));
            $subtitle = 'Release · ' . ($this->label((string) ($row['status'] ?? '')) ?: 'Planned');
            $page = 'projects';
        } elseif ($contextType === 'document') {
            $row = $this->fetchOne('SELECT document_title,document_type,version_no,status FROM ' . $this->tableName('documents') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $contextId));
            $title = (string) ($row['document_title'] ?? 'Document');
            $subtitle = trim((string) ($row['document_type'] ?? 'Document') . (!empty($row['version_no']) ? ' · v' . (string) $row['version_no'] : ''));
            $page = 'documents';
        } elseif ($contextType === 'timesheet') {
            $row = $this->fetchOne('SELECT display_name,work_date,minutes,status FROM ' . $this->tableName('timesheets') . ' WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $contextId));
            $title = (string) ($row['display_name'] ?? 'Timesheet') . ' · ' . (string) ($row['work_date'] ?? 'Time Entry');
            $subtitle = 'Timesheet Entry · ' . ($this->label((string) ($row['status'] ?? '')) ?: 'Draft');
            $page = 'timesheets';
        }

        if (trim($title) === '') {
            return array();
        }

        return array(
            'context_type' => $contextType,
            'context_id' => $contextId,
            'context_key' => $contextType . ':' . $contextId,
            'project_id' => $projectId,
            'project_code' => (string) ($project['project_code'] ?? ''),
            'project_title' => (string) ($project['title'] ?? 'Project'),
            'title' => $title,
            'code' => $code,
            'subtitle' => $subtitle,
            'target_page' => $page,
            'source_type' => $contextType,
            'source_id' => $contextId,
            'comment_id' => null,
            'deep_link' => array(
                'page' => $page,
                'context_type' => $contextType,
                'context_id' => $contextId,
                'project_id' => $projectId,
            ),
        );
    }

    public function attachToMessage(array $context, int $threadId, int $messageId, array $resolved, string $relationType = 'shared'): array
    {
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        $threadId = max(0, $threadId);
        $messageId = max(0, $messageId);
        $relationType = strtolower(trim($relationType));
        if (!in_array($relationType, array('shared', 'linked_work_item', 'converted_work_item', 'comment_created'), true)) {
            $relationType = 'shared';
        }
        if ($brandId <= 0 || $userId <= 0 || $threadId <= 0 || $messageId <= 0 || empty($resolved)) {
            return $this->fail('A valid message and PMS context are required.');
        }

        $contextType = strtolower((string) ($resolved['context_type'] ?? ''));
        $contextId = (int) ($resolved['context_id'] ?? 0);
        $contextKey = trim((string) ($resolved['context_key'] ?? ''));
        if ($contextKey === '' && $contextType !== '' && $contextId > 0) {
            $contextKey = $contextType . ':' . $contextId;
        }
        if ($contextKey === '' || !in_array($contextType, self::SUPPORTED_TYPES, true) || $contextId <= 0) {
            return $this->fail('The PMS context reference is invalid.');
        }

        $existing = $this->fetchOne(
            'SELECT id FROM ' . $this->tableName('message_contexts') . ' WHERE brand_id=? AND message_id=? AND relation_type=? AND context_key=? LIMIT 1',
            array($brandId, $messageId, $relationType, $contextKey)
        );
        if (!empty($existing['id'])) {
            return $this->ok(array('context_reference_id' => (int) $existing['id']), 'PMS context already linked.');
        }

        $snapshot = array(
            'project_code' => (string) ($resolved['project_code'] ?? ''),
            'project_title' => (string) ($resolved['project_title'] ?? ''),
            'title' => (string) ($resolved['title'] ?? ''),
            'code' => (string) ($resolved['code'] ?? ''),
            'subtitle' => (string) ($resolved['subtitle'] ?? ''),
            'target_page' => (string) ($resolved['target_page'] ?? 'projects'),
            'source_type' => (string) ($resolved['source_type'] ?? $contextType),
            'source_id' => (int) ($resolved['source_id'] ?? $contextId),
            'comment_id' => !empty($resolved['comment_id']) ? (int) $resolved['comment_id'] : null,
        );

        $id = $this->insertRow($this->tableName('message_contexts'), array(
            'brand_id' => $brandId,
            'thread_id' => $threadId,
            'message_id' => $messageId,
            'project_id' => !empty($resolved['project_id']) ? (int) $resolved['project_id'] : null,
            'context_type' => $contextType,
            'context_id' => $contextId,
            'context_key' => $contextKey,
            'relation_type' => $relationType,
            'snapshot_json' => $this->jsonEncode($snapshot),
            'created_by_user_id' => $userId,
            'created_at' => $this->now(),
        ));

        if ($id <= 0) {
            return $this->fail('Unable to store the PMS context reference.');
        }
        return $this->ok(array('context_reference_id' => $id), 'PMS context linked.');
    }

    public function messageContexts(array $context, array $messageIds): array
    {
        $brandId = $this->brandId($context);
        $messageIds = array_values(array_unique(array_filter(array_map('intval', $messageIds))));
        if ($brandId <= 0 || empty($messageIds) || !$this->tableExists($this->tableName('message_contexts'))) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($messageIds), '?'));
        $rows = $this->fetchAll(
            'SELECT * FROM ' . $this->tableName('message_contexts') . ' WHERE brand_id=? AND message_id IN (' . $placeholders . ') ORDER BY id ASC',
            array_merge(array($brandId), $messageIds)
        );

        $map = array();
        foreach ($rows as $row) {
            $messageId = (int) ($row['message_id'] ?? 0);
            if ($messageId <= 0) {
                continue;
            }
            $current = $this->resolveContext($context, (string) ($row['context_type'] ?? ''), (int) ($row['context_id'] ?? 0));
            if (empty($current)) {
                $card = array(
                    'reference_id' => (int) ($row['id'] ?? 0),
                    'relation_type' => (string) ($row['relation_type'] ?? 'shared'),
                    'restricted' => 1,
                    'title' => 'Restricted PMS context',
                    'subtitle' => 'You do not currently have access to the original record.',
                );
            } else {
                $card = $current;
                $card['reference_id'] = (int) ($row['id'] ?? 0);
                $card['relation_type'] = (string) ($row['relation_type'] ?? 'shared');
                $card['restricted'] = 0;
            }
            if (!isset($map[$messageId])) {
                $map[$messageId] = array();
            }
            $map[$messageId][] = $card;
        }
        return $map;
    }

    public function relationExists(array $context, int $messageId, string $relationType): bool
    {
        $brandId = $this->brandId($context);
        if ($brandId <= 0 || $messageId <= 0 || !$this->tableExists($this->tableName('message_contexts'))) {
            return false;
        }
        return (int) $this->scalar(
            'SELECT COUNT(*) FROM ' . $this->tableName('message_contexts') . ' WHERE brand_id=? AND message_id=? AND relation_type=?',
            array($brandId, $messageId, $relationType),
            0
        ) > 0;
    }

    private function resolveCommentContext(array $context, int $commentId): array
    {
        if (!$this->hasPermission($context, array('*', 'project_management.admin', 'project_management.discussions.view'))) {
            return array();
        }
        $brandId = $this->brandId($context);
        $comment = $this->fetchOne(
            'SELECT id,project_id,object_type,object_id,body,created_by_name FROM ' . $this->tableName('comments') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1',
            array($brandId, $commentId)
        );
        if (empty($comment)) {
            return array();
        }
        $sourceType = strtolower((string) ($comment['object_type'] ?? 'project'));
        $sourceId = (int) ($comment['object_id'] ?? 0);
        $source = $this->resolveContext($context, $sourceType, $sourceId);
        if (empty($source)) {
            return array();
        }
        $preview = trim(preg_replace('/\s+/u', ' ', (string) ($comment['body'] ?? '')));
        if ((function_exists('mb_strlen') ? mb_strlen($preview) : strlen($preview)) > 220) {
            $preview = function_exists('mb_substr') ? mb_substr($preview, 0, 217) . '...' : substr($preview, 0, 217) . '...';
        }
        $author = trim((string) ($comment['created_by_name'] ?? 'Project Member'));
        return array(
            'context_type' => 'comment',
            'context_id' => $commentId,
            'context_key' => 'comment:' . $commentId,
            'project_id' => (int) ($source['project_id'] ?? ($comment['project_id'] ?? 0)),
            'project_code' => (string) ($source['project_code'] ?? ''),
            'project_title' => (string) ($source['project_title'] ?? 'Project'),
            'title' => 'Comment by ' . ($author !== '' ? $author : 'Project Member'),
            'code' => '#' . $commentId,
            'subtitle' => $preview,
            'target_page' => (string) ($source['target_page'] ?? 'projects'),
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'comment_id' => $commentId,
            'deep_link' => array(
                'page' => (string) ($source['target_page'] ?? 'projects'),
                'context_type' => $sourceType,
                'context_id' => $sourceId,
                'project_id' => (int) ($source['project_id'] ?? 0),
                'comment_id' => $commentId,
            ),
        );
    }

    private function resolveProjectId(int $brandId, string $type, int $id): int
    {
        if ($type === 'project') {
            return (int) $this->scalar('SELECT id FROM ' . $this->tableName('projects') . ' WHERE brand_id=? AND id=? AND deleted_at IS NULL LIMIT 1', array($brandId, $id), 0);
        }
        $map = array(
            'work_item' => 'work_items',
            'milestone' => 'milestones',
            'meeting' => 'meetings',
            'meeting_action' => 'meeting_actions',
            'sprint' => 'sprints',
            'release' => 'releases',
            'document' => 'documents',
            'timesheet' => 'timesheets',
        );
        $key = $map[$type] ?? '';
        if ($key === '') {
            return 0;
        }
        $deleted = $type === 'work_item' ? ' AND deleted_at IS NULL' : '';
        return (int) $this->scalar('SELECT project_id FROM ' . $this->tableName($key) . ' WHERE brand_id=? AND id=?' . $deleted . ' LIMIT 1', array($brandId, $id), 0);
    }

    private function canAccessContextType(array $context, string $contextType, int $projectId): bool
    {
        if ($this->hasPermission($context, array('*', 'project_management.admin'))) {
            return true;
        }

        if ($contextType === 'project') {
            return $this->projectAccessModel()->canProject($context, $projectId, 'project.view');
        }
        if ($contextType === 'work_item') {
            return $this->projectAccessModel()->canProject($context, $projectId, 'work_items.view');
        }
        if ($contextType === 'sprint') {
            return $this->projectAccessModel()->canProject($context, $projectId, 'agile.view');
        }
        if ($contextType === 'release') {
            return $this->projectAccessModel()->canProject($context, $projectId, 'releases.view');
        }
        if ($contextType === 'milestone') {
            return $this->hasPermission($context, array('project_management.milestones.view', 'project_management.milestones.manage'));
        }
        if ($contextType === 'meeting' || $contextType === 'meeting_action') {
            return $this->hasPermission($context, array('project_management.meetings.view', 'project_management.meetings.manage'));
        }
        if ($contextType === 'document') {
            return $this->hasPermission($context, array('project_management.documents.view', 'project_management.documents.upload'));
        }
        if ($contextType === 'timesheet') {
            return $this->hasPermission($context, array('project_management.timesheets.view', 'project_management.timesheets.review'));
        }
        return false;
    }

    private function projectAccessModel(): ProjectManagementModel
    {
        if ($this->projectAccessModel instanceof ProjectManagementModel) {
            return $this->projectAccessModel;
        }
        $this->projectAccessModel = new ProjectManagementModel($this->db);
        return $this->projectAccessModel;
    }

    private function canAccessProject(array $context, int $projectId): bool
    {
        $brandId = $this->brandId($context);
        $userId = $this->userId($context);
        if ($brandId <= 0 || $projectId <= 0 || $userId <= 0) {
            return false;
        }
        if ($this->hasPermission($context, array('*', 'project_management.admin', 'project_management.projects.manage', 'project_management.settings.manage'))) {
            return true;
        }
        $row = $this->fetchOne(
            'SELECT p.owner_user_id,pm.id AS member_id FROM ' . $this->tableName('projects') . ' p ' .
            'LEFT JOIN ' . $this->tableName('project_members') . " pm ON pm.project_id=p.id AND pm.brand_id=p.brand_id AND pm.user_id=? AND pm.status='active' " .
            'WHERE p.brand_id=? AND p.id=? AND p.deleted_at IS NULL LIMIT 1',
            array($userId, $brandId, $projectId)
        );
        return !empty($row) && ((int) ($row['owner_user_id'] ?? 0) === $userId || !empty($row['member_id']));
    }

    private function hasPermission(array $context, array $keys): bool
    {
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        $map = array();
        foreach ($permissions as $permission) {
            $key = is_array($permission) ? (string) ($permission['permission_key'] ?? ($permission['key'] ?? '')) : (string) $permission;
            $key = trim($key);
            if ($key !== '') {
                $map[$key] = true;
            }
        }
        foreach ($keys as $key) {
            if (!empty($map[$key])) {
                return true;
            }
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

    private function label(string $value): string
    {
        return trim(ucwords(str_replace(array('_', '-'), ' ', $value)));
    }

    private function ok(array $data, string $message): array
    {
        return array('success' => true, 'message' => $message, 'data' => $data);
    }

    private function fail(string $message): array
    {
        return array('success' => false, 'message' => $message, 'data' => array());
    }
}
