<?php

namespace App\Services\ProjectManagement;

use App\Models\ProjectManagement\ProjectManagementMessageContextModel;
use App\Models\ProjectManagement\ProjectManagementMessagingModel;
use App\Models\ProjectManagement\ProjectManagementModel;

/**
 * Cross-domain collaboration coordinator.
 *
 * The service intentionally owns orchestration only. Messaging CRUD remains in
 * ProjectManagementMessagingModel, canonical entity references remain in
 * ProjectManagementMessageContextModel, and project/work/comment rules remain
 * in ProjectManagementModel.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementCollaborationService
{
    /** @var ProjectManagementMessagingModel */
    private $messaging;
    /** @var ProjectManagementMessageContextModel */
    private $contexts;
    /** @var ProjectManagementModel */
    private $projects;

    public function __construct()
    {
        $this->messaging = new ProjectManagementMessagingModel();
        $this->contexts = new ProjectManagementMessageContextModel();
        $this->projects = new ProjectManagementModel();
    }

    public function messagingReadiness(bool $refresh = false): array
    {
        return $this->messaging->getMessagingReadiness($refresh);
    }

    public function shareOptions(array $context): array
    {
        $init = $this->messaging->getInitialData($context);
        return array(
            'users' => $this->messaging->searchUsers($context, '', 60),
            'direct_threads' => is_array($init['direct_threads'] ?? null) ? $init['direct_threads'] : array(),
            'team_channels' => is_array($init['team_channels'] ?? null) ? $init['team_channels'] : array(),
            'project_channels' => is_array($init['project_channels'] ?? null) ? $init['project_channels'] : array(),
        );
    }

    public function resolveContext(array $context, string $contextType, int $contextId): array
    {
        $resolved = $this->contexts->resolveContext($context, $contextType, $contextId);
        if (empty($resolved)) {
            return $this->fail('PMS context not found or access denied.');
        }
        return $this->ok(array('context' => $resolved), 'PMS context resolved.');
    }

    public function shareContext(array $context, array $input): array
    {
        $contextType = strtolower(trim((string) ($input['context_type'] ?? '')));
        $contextId = (int) ($input['context_id'] ?? 0);
        $destinationType = strtolower(trim((string) ($input['destination_type'] ?? '')));
        $destinationId = (int) ($input['destination_id'] ?? 0);
        $note = trim((string) ($input['note'] ?? ''));

        $resolved = $this->contexts->resolveContext($context, $contextType, $contextId);
        if (empty($resolved)) {
            return $this->fail('PMS context not found or access denied.');
        }
        if ($destinationId <= 0) {
            return $this->fail('Choose a Direct Message, Team channel or Project channel.');
        }

        $threadId = 0;
        if ($destinationType === 'direct_user') {
            $target = $this->messaging->startDirect($context, $destinationId);
            if (empty($target['success'])) {
                return $target;
            }
            $threadId = (int) ($target['data']['thread_id'] ?? 0);
        } elseif ($destinationType === 'team' || $destinationType === 'project') {
            $target = $this->messaging->ensureChannel($context, $destinationType, $destinationId);
            if (empty($target['success'])) {
                return $target;
            }
            $threadId = (int) ($target['data']['thread_id'] ?? 0);
        } elseif ($destinationType === 'thread') {
            $threadId = $destinationId;
        } else {
            return $this->fail('Choose a valid message destination.');
        }

        $sent = $this->messaging->sendContextMessage($context, $threadId, $note);
        if (empty($sent['success'])) {
            return $sent;
        }
        $messageId = (int) ($sent['data']['message_id'] ?? 0);
        $attached = $this->contexts->attachToMessage($context, $threadId, $messageId, $resolved, 'shared');
        if (empty($attached['success'])) {
            return $attached;
        }

        return $this->ok(array(
            'thread_id' => $threadId,
            'message_id' => $messageId,
            'thread' => $this->messaging->getThread($context, $threadId),
            'context' => $resolved,
        ), 'PMS context shared to Messages.');
    }

    public function linkMessageToWorkItem(array $context, int $messageId, int $workItemId): array
    {
        $message = $this->messaging->getMessageForCollaborationMutation($context, $messageId);
        if (empty($message)) {
            return $this->fail('Message not found or access denied.');
        }
        $work = $this->contexts->resolveContext($context, 'work_item', $workItemId);
        if (empty($work)) {
            return $this->fail('Work item not found or access denied.');
        }
        $linked = $this->contexts->attachToMessage(
            $context,
            (int) ($message['thread_id'] ?? 0),
            $messageId,
            $work,
            'linked_work_item'
        );
        if (empty($linked['success'])) {
            return $linked;
        }
        return $this->ok(array(
            'thread' => $this->messaging->getThread($context, (int) ($message['thread_id'] ?? 0)),
            'work_item' => $work,
        ), 'Message linked to Work Item.');
    }

    public function convertMessageToWorkItem(array $context, int $messageId, array $input): array
    {
        if ($this->contexts->relationExists($context, $messageId, 'converted_work_item')) {
            return $this->fail('This message has already been converted to a Work Item.');
        }
        $message = $this->messaging->getMessageForCollaboration($context, $messageId);
        if (empty($message)) {
            return $this->fail('Message not found or access denied.');
        }

        $projectId = (int) ($input['project_id'] ?? 0);
        if ($projectId <= 0 && (string) ($message['thread_type'] ?? '') === 'project') {
            $projectId = (int) ($message['source_id'] ?? 0);
        }
        if ($projectId <= 0) {
            return $this->fail('Choose the Project that should own the new Work Item.');
        }

        $plainBody = $this->plainMessageBody((string) ($message['body'] ?? ''));
        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            $title = $plainBody !== '' ? $plainBody : ('Follow up from PMS message #' . $messageId);
            if ((function_exists('mb_strlen') ? mb_strlen($title) : strlen($title)) > 180) {
                $title = function_exists('mb_substr') ? mb_substr($title, 0, 177) . '...' : substr($title, 0, 177) . '...';
            }
        }
        $description = trim((string) ($input['description'] ?? ''));
        if ($description === '') {
            $description = ($plainBody !== '' ? $plainBody . "\n\n" : '') . 'Created from PMS message #' . $messageId . '.';
        }

        $workInput = array(
            'project_id' => $projectId,
            'title' => $title,
            'description' => $description,
            'work_type' => trim((string) ($input['work_type'] ?? 'Task')) ?: 'Task',
            'priority' => trim((string) ($input['priority'] ?? 'Normal')) ?: 'Normal',
        );
        foreach (array('owner_user_id', 'assigned_team_id', 'due_date', 'start_date', 'estimate_text') as $key) {
            if (array_key_exists($key, $input) && $input[$key] !== '' && $input[$key] !== null) {
                $workInput[$key] = $input[$key];
            }
        }

        $created = $this->projects->createWorkItem($context, $workInput);
        if (empty($created['success'])) {
            return $created;
        }
        $workItemId = (int) ($created['data']['work_item']['id'] ?? 0);
        if ($workItemId <= 0) {
            return $this->fail('The Work Item was created but its identifier could not be resolved.');
        }
        $work = $this->contexts->resolveContext($context, 'work_item', $workItemId);
        if (!empty($work)) {
            $this->contexts->attachToMessage(
                $context,
                (int) ($message['thread_id'] ?? 0),
                $messageId,
                $work,
                'converted_work_item'
            );
        }

        return $this->ok(array(
            'work_item' => $created['data'],
            'thread' => $this->messaging->getThread($context, (int) ($message['thread_id'] ?? 0)),
        ), 'Message converted to Work Item.');
    }

    public function addMessageAsComment(array $context, int $messageId, array $input): array
    {
        $message = $this->messaging->getMessageForCollaboration($context, $messageId);
        if (empty($message)) {
            return $this->fail('Message not found or access denied.');
        }
        $body = trim((string) ($input['body'] ?? ''));
        if ($body === '') {
            $body = $this->plainMessageBody((string) ($message['body'] ?? ''));
        }
        if ($body === '') {
            return $this->fail('This message has no text to add as a contextual comment.');
        }

        $objectType = strtolower(trim((string) ($input['object_type'] ?? '')));
        $objectId = (int) ($input['object_id'] ?? 0);
        $parentCommentId = 0;
        if ($objectType === 'comment') {
            $commentContext = $this->contexts->resolveContext($context, 'comment', $objectId);
            if (empty($commentContext)) {
                return $this->fail('Target comment not found or access denied.');
            }
            $parentCommentId = $objectId;
            $objectType = (string) ($commentContext['source_type'] ?? 'project');
            $objectId = (int) ($commentContext['source_id'] ?? 0);
        }
        if ($objectType === '' || $objectId <= 0) {
            return $this->fail('Choose the PMS record that should receive this comment.');
        }

        $comment = $this->projects->createComment($context, array(
            'object_type' => $objectType,
            'object_id' => $objectId,
            'parent_comment_id' => $parentCommentId,
            'comment_type' => trim((string) ($input['comment_type'] ?? 'comment')) ?: 'comment',
            'body' => $body,
            'mentions' => array(),
        ));
        if (empty($comment['success'])) {
            return $comment;
        }
        $commentId = (int) ($comment['data']['comment_id'] ?? 0);
        if ($commentId > 0) {
            $resolved = $this->contexts->resolveContext($context, 'comment', $commentId);
            if (!empty($resolved)) {
                $this->contexts->attachToMessage(
                    $context,
                    (int) ($message['thread_id'] ?? 0),
                    $messageId,
                    $resolved,
                    'comment_created'
                );
            }
        }

        return $this->ok(array(
            'comment_id' => $commentId,
            'thread' => $this->messaging->getThread($context, (int) ($message['thread_id'] ?? 0)),
            'comment_result' => $comment['data'] ?? array(),
        ), 'Message added to contextual discussion.');
    }

    private function plainMessageBody(string $body): string
    {
        $body = preg_replace('/@\[([^\]]+)\]\((?:user|team):\d+\)/u', '@$1', $body);
        return trim((string) $body);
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
