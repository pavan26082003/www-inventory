<?php

namespace Api\V1\Messaging;

use App\Controllers\Messaging\MessagingBaseController;

use App\Models\Messaging\MessageModel;
use App\Services\Messaging\MessagingAttachmentService;
use App\Services\Messaging\MessagingStorageService;
use Config\Messaging\Storage;

/**
 * Central Messaging API Controller — Factor identity only.
 *
 * Sender / members / search all use factor_user_id from the authenticated session.
 * Browser-supplied sender IDs are never trusted.
 *
 * PHP 7.4 compatible.
 */
class MessagingApiController extends MessagingBaseController
{
    /** @var MessageModel */
    protected $messageModel;

    public function __construct()
    {
        parent::__construct();
    }

    private function messages(): MessageModel
    {
        if (!$this->messageModel instanceof MessageModel) {
            $this->messageModel = new MessageModel();
        }
        return $this->messageModel;
    }

    public function health()
    {
        try {
            $status = \Config\Messaging\Database::status();
            $actor = $this->resolveMessagingRequestActor();
            return $this->messagingJsonSuccess(array(
                'service' => 'messaging',
                'database' => (string) $status['database'],
                'connected' => true,
                'actor_bound' => $actor !== null,
                'factor_user_id' => $actor !== null ? (int) $actor['factor_user_id'] : 0,
                'brand_id' => $actor !== null ? (int) $actor['brand_id'] : 0,
            ), 'Messaging service is available.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging health check failed.');
            return $this->messagingJsonError('Messaging service unavailable.', 500);
        }
    }

    public function init()
    {
        $guard = $this->guardMessageRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        if ($actor === null) {
            return $this->messagingIdentityError();
        }

        try {
            return $this->messagingJsonSuccess(
                $this->messages()->getInitialData($actor['brand_id'], $actor['factor_user_id']),
                'Messages loaded.'
            );
        } catch (\Throwable $e) {
            return $this->messagingCaughtError('Unable to load messages.', $e);
        }
    }

    public function searchUsers()
    {
        $guard = $this->guardMessageRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $query = trim((string) $this->request->getGet('q'));

        if ($actor === null) {
            return $this->messagingIdentityError();
        }

        try {
            return $this->messagingJsonSuccess(array(
                'users' => $this->messages()->searchUsers(
                    $actor['brand_id'],
                    $actor['factor_user_id'],
                    $query,
                    25
                ),
            ), 'Users loaded.');
        } catch (\Throwable $e) {
            return $this->messagingCaughtError('Unable to search users.', $e);
        }
    }

    public function threads()
    {
        $guard = $this->guardMessageRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $query = trim((string) $this->request->getGet('q'));

        if ($actor === null) {
            return $this->messagingIdentityError();
        }

        $threadOptions = array();
        if ((int) $this->request->getGet('archived') === 1) {
            $threadOptions['archived_only'] = true;
        } elseif ((int) $this->request->getGet('include_archived') === 1) {
            $threadOptions['include_archived'] = true;
        }

        try {
            $threads = $query !== ''
                ? $this->messages()->searchConversations($actor['brand_id'], $actor['factor_user_id'], $query, 60)
                : $this->messages()->getThreads(
                    $actor['brand_id'],
                    $actor['factor_user_id'],
                    '',
                    60,
                    $threadOptions
                );

            return $this->messagingJsonSuccess(array(
                'threads' => $threads,
                'counts' => $this->messages()->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Conversations loaded.');
        } catch (\Throwable $e) {
            return $this->messagingCaughtError('Unable to load conversations.', $e);
        }
    }

    public function thread($threadId = 0)
    {
        $guard = $this->guardMessageRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $threadId;

        if ($actor === null || $threadId <= 0) {
            return $this->messagingJsonError('Invalid conversation request.', 422);
        }

        try {
            $thread = $this->messages()->getThread($actor['brand_id'], $actor['factor_user_id'], $threadId);
            if (empty($thread)) {
                return $this->messagingJsonError('Conversation not found or access denied.', 404);
            }

            $limit = (int) $this->request->getGet('limit');
            if ($limit <= 0) {
                $limit = 50;
            } elseif ($limit > 100) {
                $limit = 100;
            }

            $messageOptions = array('limit' => $limit);
            $beforeMessageId = (int) $this->request->getGet('before_message_id');
            if ($beforeMessageId > 0) {
                $messageOptions['before_message_id'] = $beforeMessageId;
            }

            $messages = $this->messages()->getMessages(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $messageOptions
            );

            $hasMore = count($messages) >= $limit;

            return $this->messagingJsonSuccess(array(
                'thread' => $thread,
                'messages' => $messages,
                'has_more' => $hasMore,
                'counts' => $this->messages()->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Conversation loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging thread load failed: ' . $e->getMessage());
            return $this->messagingCaughtError('Unable to load conversation.', $e);
        }
    }

    public function startDirect()
    {
        $guard = $this->guardMessageRequest('send');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $targetFactorUserId = (int) (
            $this->request->getPost('target_factor_user_id')
            ?: $this->request->getGet('target_factor_user_id')
            ?: $this->request->getPost('target_user_id')
            ?: $this->request->getGet('target_user_id')
        );

        if ($actor === null) {
            return $this->messagingIdentityError();
        }

        if ($targetFactorUserId <= 0) {
            return $this->messagingJsonError('Please select a valid user.', 422);
        }

        if ($targetFactorUserId === $actor['factor_user_id']) {
            return $this->messagingJsonError('You cannot start a conversation with yourself.', 422);
        }

        try {
            $result = $this->messages()->startDirectThread(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $targetFactorUserId
            );
            if (empty($result['success'])) {
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to start conversation.'), 400);
            }

            $threadId = (int) ($result['thread_id'] ?? 0);
            $thread = !empty($result['thread'])
                ? $result['thread']
                : $this->messages()->getThread($actor['brand_id'], $actor['factor_user_id'], $threadId);

            return $this->messagingJsonSuccess(array(
                'thread_id' => $threadId,
                'thread' => $thread,
                'messages' => $threadId > 0
                    ? $this->messages()->getMessages($actor['brand_id'], $actor['factor_user_id'], $threadId)
                    : array(),
                'threads' => $this->messages()->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messages()->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
                'notice_message' => (string) ($result['message'] ?? 'Conversation request sent.'),
            ), 'Conversation ready.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging start direct API failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to start conversation.', 500);
        }
    }

    public function startGroup()
    {
        $guard = $this->guardMessageRequest('send');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $title = trim((string) $this->request->getPost('title'));
        $memberIdsRaw = $this->request->getPost('member_factor_user_ids');
        if ($memberIdsRaw === null || $memberIdsRaw === '') {
            $memberIdsRaw = $this->request->getPost('member_ids');
        }
        $memberIds = array();

        if (is_array($memberIdsRaw)) {
            $memberIds = $memberIdsRaw;
        } elseif (is_string($memberIdsRaw) && trim($memberIdsRaw) !== '') {
            $decoded = json_decode($memberIdsRaw, true);
            if (is_array($decoded)) {
                $memberIds = $decoded;
            } else {
                $memberIds = explode(',', $memberIdsRaw);
            }
        }

        if ($actor === null) {
            return $this->messagingIdentityError();
        }

        try {
            $result = $this->messages()->startGroupThread(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $title,
                $memberIds
            );
            if (empty($result['success'])) {
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to create group chat.'), 400);
            }

            $threadId = (int) ($result['thread_id'] ?? 0);
            $thread = !empty($result['thread'])
                ? $result['thread']
                : $this->messages()->getThread($actor['brand_id'], $actor['factor_user_id'], $threadId);

            return $this->messagingJsonSuccess(array(
                'thread_id' => $threadId,
                'thread' => $thread,
                'members' => !empty($result['members']) ? $result['members'] : array(),
                'messages' => $threadId > 0
                    ? $this->messages()->getMessages($actor['brand_id'], $actor['factor_user_id'], $threadId)
                    : array(),
                'threads' => $this->messages()->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messages()->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
                'notice_message' => (string) ($result['message'] ?? 'Group invitation sent.'),
            ), 'Group chat ready.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging start group API failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to create group chat.', 500);
        }
    }

    public function groupMembers($threadId = 0)
    {
        $guard = $this->guardMessageRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $threadId;

        if ($actor === null || $threadId <= 0) {
            return $this->messagingJsonError('Invalid group members request.', 422);
        }

        try {
            return $this->messagingJsonSuccess(array(
                'members' => $this->messages()->getThreadMembers($actor['brand_id'], $actor['factor_user_id'], $threadId),
            ), 'Group members loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging group members API failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to load group members.', 500);
        }
    }

    public function acceptThread($threadId = 0)
    {
        $guard = $this->guardMessageRequest('send');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $threadId;

        if ($actor === null || $threadId <= 0) {
            return $this->messagingJsonError('Invalid invitation request.', 422);
        }

        try {
            $result = $this->messages()->acceptThreadInvitation($actor['brand_id'], $actor['factor_user_id'], $threadId);
            if (empty($result['success'])) {
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to accept invitation.'), 400);
            }

            return $this->messagingJsonSuccess(array(
                'thread_id' => $threadId,
                'thread' => $this->messages()->getThread($actor['brand_id'], $actor['factor_user_id'], $threadId),
                'messages' => $this->messages()->getMessages($actor['brand_id'], $actor['factor_user_id'], $threadId),
                'threads' => $this->messages()->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messages()->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Conversation accepted.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging accept conversation invitation failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to accept conversation invitation.', 500);
        }
    }

    public function declineThread($threadId = 0)
    {
        $guard = $this->guardMessageRequest('send');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $threadId;

        if ($actor === null || $threadId <= 0) {
            return $this->messagingJsonError('Invalid invitation request.', 422);
        }

        try {
            $result = $this->messages()->declineThreadInvitation($actor['brand_id'], $actor['factor_user_id'], $threadId);
            if (empty($result['success'])) {
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to decline invitation.'), 400);
            }

            return $this->messagingJsonSuccess(array(
                'thread_id' => $threadId,
                'threads' => $this->messages()->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messages()->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Conversation declined.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging decline conversation invitation failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to decline conversation invitation.', 500);
        }
    }

    public function send()
    {
        $guard = $this->guardMessageRequest('send');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $this->request->getPost('thread_id');
        $body = trim((string) $this->request->getPost('body'));
        $replyToMessageId = (int) $this->request->getPost('reply_to_message_id');

        if ($actor === null || $threadId <= 0) {
            return $this->messagingJsonError('Invalid message request.', 422);
        }

        if (!$this->messages()->canAccessThread($actor['brand_id'], $actor['factor_user_id'], $threadId)) {
            return $this->messagingJsonError('Conversation not found.', 404);
        }
        if (!$this->messages()->canSendInThread($actor['brand_id'], $actor['factor_user_id'], $threadId)) {
            return $this->messagingJsonError('You cannot send messages in this conversation.', 403);
        }

        $attachments = array();
        try {
            $attachments = $this->collectUploadedAttachments($actor['brand_id'], $threadId, $actor['factor_user_id']);

            $result = $this->messages()->sendMessage(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $body,
                $attachments,
                $replyToMessageId
            );
            if (empty($result['success'])) {
                $this->removeUploadedAttachments($attachments);
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to send message.'), 400);
            }

            $recipientFactorUserIds = isset($result['recipient_factor_user_ids']) && is_array($result['recipient_factor_user_ids'])
                ? array_values(array_map('intval', $result['recipient_factor_user_ids']))
                : $this->messages()->getActiveRecipientFactorUserIds($actor['brand_id'], $threadId, $actor['factor_user_id']);

            $messageType = !empty($result['has_attachments']) && $body === '' ? 'attachment' : 'text';

            return $this->messagingJsonSuccess(array(
                'message_id' => (int) ($result['message_id'] ?? 0),
                'thread_id' => $threadId,
                'sender_factor_user_id' => $actor['factor_user_id'],
                'recipient_factor_user_ids' => $recipientFactorUserIds,
                'has_attachments' => (int) ($result['has_attachments'] ?? 0),
                'attachments' => isset($result['attachments']) && is_array($result['attachments'])
                    ? $result['attachments']
                    : array(),
                // Client publishes chat/message.send after REST (body for live WS delivery).
                'realtime_notify' => array(
                    'thread_id' => $threadId,
                    'message_id' => (int) ($result['message_id'] ?? 0),
                    'sender_factor_user_id' => $actor['factor_user_id'],
                    'recipient_factor_user_ids' => $recipientFactorUserIds,
                    'message_type' => $messageType,
                    'body' => $body,
                    'reply_to_message_id' => (int) ($result['reply_to_message_id'] ?? 0),
                    'reply_preview' => (string) ($result['reply_preview'] ?? ''),
                    'reply_sender_name' => (string) ($result['reply_sender_name'] ?? ''),
                    'reply_sender_factor_user_id' => (int) ($result['reply_sender_factor_user_id'] ?? 0),
                    'attachments' => isset($result['attachments']) && is_array($result['attachments'])
                        ? $result['attachments']
                        : array(),
                    'event' => 'message.send',
                ),
                'thread' => $this->messages()->getThread($actor['brand_id'], $actor['factor_user_id'], $threadId),
                'messages' => $this->messages()->getMessages($actor['brand_id'], $actor['factor_user_id'], $threadId),
                'threads' => $this->messages()->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messages()->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Message sent.');
        } catch (\Throwable $e) {
            $this->removeUploadedAttachments($attachments);
            log_message('error', 'Messaging send message API failed: ' . $e->getMessage());
            if ($e instanceof \InvalidArgumentException) {
                return $this->messagingJsonError($e->getMessage(), 422);
            }
            return $this->messagingJsonError('Unable to send message.', 500);
        }
    }

    public function markRead()
    {
        $guard = $this->guardMessageRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $this->request->getPost('thread_id');
        $lastMessageId = (int) (
            $this->request->getPost('last_read_message_id')
            ?: $this->request->getPost('last_message_id')
        );

        if ($actor === null || $threadId <= 0) {
            return $this->messagingJsonError('Invalid read request.', 422);
        }

        return $this->performMarkThreadRead($actor, $threadId, $lastMessageId);
    }

    public function threadRead($threadId = 0)
    {
        $guard = $this->guardMessageRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $threadId;
        $lastMessageId = (int) (
            $this->request->getPost('last_read_message_id')
            ?: $this->request->getPost('last_message_id')
        );

        if ($actor === null || $threadId <= 0) {
            return $this->messagingJsonError('Invalid read request.', 422);
        }

        return $this->performMarkThreadRead($actor, $threadId, $lastMessageId);
    }

    public function editMessage($messageId = 0)
    {
        $guard = $this->guardMessageRequest('send');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $messageId = (int) $messageId;
        $body = trim((string) $this->request->getPost('body'));

        if ($actor === null || $messageId <= 0) {
            return $this->messagingJsonError('Invalid edit request.', 422);
        }

        if ($body === '') {
            return $this->messagingJsonError('Message body is required.', 422);
        }

        try {
            $result = $this->messages()->editMessage(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $messageId,
                $body
            );
            if (empty($result['success'])) {
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to edit message.'), 400);
            }

            return $this->messagingJsonSuccess(array(
                'message_id' => (int) ($result['message_id'] ?? $messageId),
                'thread_id' => (int) ($result['thread_id'] ?? 0),
                'body' => (string) ($result['body'] ?? $body),
                'message_row' => !empty($result['message_row']) ? $result['message_row'] : array(),
            ), 'Message updated.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging edit message failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to edit message.', 500);
        }
    }

    public function deleteMessage($messageId = 0)
    {
        $guard = $this->guardMessageRequest('send');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $messageId = (int) $messageId;

        if ($actor === null || $messageId <= 0) {
            return $this->messagingJsonError('Invalid delete request.', 422);
        }

        try {
            $result = $this->messages()->softDeleteMessage(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $messageId
            );
            if (empty($result['success'])) {
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to delete message.'), 400);
            }

            return $this->messagingJsonSuccess(array(
                'message_id' => (int) ($result['message_id'] ?? $messageId),
                'thread_id' => (int) ($result['thread_id'] ?? 0),
            ), 'Message deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging delete message failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to delete message.', 500);
        }
    }

    public function toggleReaction($messageId = 0)
    {
        $guard = $this->guardMessageRequest('send');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $messageId = (int) $messageId;
        $reaction = trim((string) $this->request->getPost('reaction'));

        if ($actor === null || $messageId <= 0) {
            return $this->messagingJsonError('Invalid reaction request.', 422);
        }

        if ($reaction === '') {
            return $this->messagingJsonError('Reaction is required.', 422);
        }

        try {
            $result = $this->messages()->toggleReaction(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $messageId,
                $reaction
            );
            if (empty($result['success'])) {
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to update reaction.'), 400);
            }

            return $this->messagingJsonSuccess(array(
                'message_id' => (int) ($result['message_id'] ?? $messageId),
                'thread_id' => (int) ($result['thread_id'] ?? 0),
                'reaction' => $reaction,
                'toggled' => (string) ($result['toggled'] ?? ''),
                'reactions' => !empty($result['reactions']) ? $result['reactions'] : array(),
            ), 'Reaction updated.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging reaction failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to update reaction.', 500);
        }
    }

    public function updateThreadFlags($threadId = 0)
    {
        $guard = $this->guardMessageRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $threadId;

        if ($actor === null || $threadId <= 0) {
            return $this->messagingJsonError('Invalid conversation flags request.', 422);
        }

        $flags = array();
        if ($this->request->getPost('is_pinned') !== null) {
            $flags['is_pinned'] = (int) $this->request->getPost('is_pinned');
        }
        if ($this->request->getPost('is_muted') !== null) {
            $flags['is_muted'] = (int) $this->request->getPost('is_muted');
        }
        if ($this->request->getPost('is_archived') !== null) {
            $flags['is_archived'] = (int) $this->request->getPost('is_archived');
        }

        if (empty($flags)) {
            return $this->messagingJsonError('Provide at least one flag (is_pinned, is_muted, is_archived).', 422);
        }

        try {
            $result = $this->messages()->updateMemberFlags(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $flags
            );
            if (empty($result['success'])) {
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to update conversation settings.'), 400);
            }

            return $this->messagingJsonSuccess(array(
                'thread_id' => $threadId,
                'thread' => !empty($result['thread']) ? $result['thread'] : array(),
                'threads' => $this->messages()->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messages()->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Conversation settings updated.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging thread flags update failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to update conversation settings.', 500);
        }
    }

    public function renameGroup($threadId = 0)
    {
        $guard = $this->guardMessageRequest('send');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $threadId;
        $title = trim((string) $this->request->getPost('title'));

        if ($actor === null || $threadId <= 0) {
            return $this->messagingJsonError('Invalid rename request.', 422);
        }

        try {
            $result = $this->messages()->renameGroup(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $title
            );
            if (empty($result['success'])) {
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to rename group.'), 400);
            }

            return $this->messagingJsonSuccess(array(
                'thread_id' => $threadId,
                'title' => (string) ($result['title'] ?? $title),
                'thread' => !empty($result['thread']) ? $result['thread'] : array(),
                'threads' => $this->messages()->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
            ), 'Group renamed.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging rename group failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to rename group.', 500);
        }
    }

    public function addGroupMembers($threadId = 0)
    {
        $guard = $this->guardMessageRequest('send');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $threadId;
        $memberIdsRaw = $this->request->getPost('member_factor_user_ids');
        if ($memberIdsRaw === null || $memberIdsRaw === '') {
            $memberIdsRaw = $this->request->getPost('member_ids');
        }
        $memberIds = array();

        if (is_array($memberIdsRaw)) {
            $memberIds = $memberIdsRaw;
        } elseif (is_string($memberIdsRaw) && trim($memberIdsRaw) !== '') {
            $decoded = json_decode($memberIdsRaw, true);
            if (is_array($decoded)) {
                $memberIds = $decoded;
            } else {
                $memberIds = explode(',', $memberIdsRaw);
            }
        }

        if ($actor === null || $threadId <= 0) {
            return $this->messagingJsonError('Invalid add members request.', 422);
        }

        try {
            $result = $this->messages()->addGroupMembers(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $memberIds
            );
            if (empty($result['success'])) {
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to add members.'), 400);
            }

            return $this->messagingJsonSuccess(array(
                'thread_id' => $threadId,
                'added_count' => (int) ($result['added_count'] ?? 0),
                'members' => !empty($result['members']) ? $result['members'] : array(),
            ), 'Members added.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging add group members failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to add members.', 500);
        }
    }

    public function removeGroupMember($threadId = 0)
    {
        $guard = $this->guardMessageRequest('send');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $threadId;
        $targetFactorUserId = (int) (
            $this->request->getPost('target_factor_user_id')
            ?: $this->request->getPost('target_user_id')
        );

        if ($actor === null || $threadId <= 0 || $targetFactorUserId <= 0) {
            return $this->messagingJsonError('Invalid remove member request.', 422);
        }

        try {
            $result = $this->messages()->removeGroupMember(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $targetFactorUserId
            );
            if (empty($result['success'])) {
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to remove member.'), 400);
            }

            return $this->messagingJsonSuccess(array(
                'thread_id' => $threadId,
                'removed_factor_user_id' => (int) ($result['removed_factor_user_id'] ?? $targetFactorUserId),
                'members' => !empty($result['members']) ? $result['members'] : array(),
                'threads' => $this->messages()->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messages()->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Member removed.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging remove group member failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to remove member.', 500);
        }
    }

    public function leaveGroup($threadId = 0)
    {
        $guard = $this->guardMessageRequest('send');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $threadId;

        if ($actor === null || $threadId <= 0) {
            return $this->messagingJsonError('Invalid leave group request.', 422);
        }

        try {
            $result = $this->messages()->leaveGroup(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId
            );
            if (empty($result['success'])) {
                return $this->messagingJsonError((string) ($result['message'] ?? 'Unable to leave group.'), 400);
            }

            return $this->messagingJsonSuccess(array(
                'thread_id' => $threadId,
                'threads' => $this->messages()->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messages()->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'You left the group.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging leave group failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to leave group.', 500);
        }
    }

    public function searchConversations()
    {
        $guard = $this->guardMessageRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $query = trim((string) $this->request->getGet('q'));

        if ($actor === null) {
            return $this->messagingIdentityError();
        }

        if ($query === '') {
            return $this->messagingJsonError('Search query is required.', 422);
        }

        try {
            return $this->messagingJsonSuccess(array(
                'threads' => $this->messages()->searchConversations(
                    $actor['brand_id'],
                    $actor['factor_user_id'],
                    $query,
                    60
                ),
            ), 'Search results loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging conversation search failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to search conversations.', 500);
        }
    }

    public function searchInThread($threadId = 0)
    {
        $guard = $this->guardMessageRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $threadId = (int) $threadId;
        $query = trim((string) $this->request->getGet('q'));
        $beforeMessageId = (int) $this->request->getGet('before_message_id');

        if ($actor === null || $threadId <= 0) {
            return $this->messagingJsonError('Invalid thread search request.', 422);
        }

        if ($query === '') {
            return $this->messagingJsonError('Search query is required.', 422);
        }

        try {
            $messages = $this->messages()->searchInThread(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $query,
                30,
                $beforeMessageId
            );

            return $this->messagingJsonSuccess(array(
                'thread_id' => $threadId,
                'messages' => $messages,
                'has_more' => count($messages) >= 30,
            ), 'Thread search results loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging thread message search failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to search in conversation.', 500);
        }
    }

    public function downloadAttachment($attachmentId = 0)
    {
        $guard = $this->guardMessageRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $actor = $this->resolveMessagingRequestActor();
        $attachmentId = (int) $attachmentId;

        if ($actor === null || $attachmentId <= 0) {
            return $this->messagingHtmlError('Invalid attachment request.', 422);
        }

        try {
            $access = $this->messages()->getAttachmentAccess(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $attachmentId
            );
            if (empty($access['found']) || !empty($access['deleted'])) {
                return $this->messagingHtmlError('Attachment not found.', 404);
            }
            if (empty($access['authorized'])) {
                return $this->messagingHtmlError('You cannot access this attachment.', 403);
            }
            $attachment = (array) ($access['attachment'] ?? array());

            $relativePath = trim((string) ($attachment['file_path'] ?? ''));
            $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
            $storage = new MessagingStorageService();
            $absolutePath = $storage->resolveExistingFile($relativePath);

            if ($relativePath === '' || $absolutePath === '' || !is_file($absolutePath)) {
                return $this->messagingHtmlError('Attachment file is missing on server.', 404);
            }

            $downloadName = basename(str_replace('\\', '/', (string) ($attachment['original_name'] ?? basename($absolutePath))));
            $downloadName = preg_replace('/[\x00-\x1F\x7F]+/u', '', $downloadName);
            if ($downloadName === '') {
                $downloadName = 'attachment.' . (string) ($attachment['extension'] ?? 'bin');
            }
            $attachmentService = new MessagingAttachmentService();
            $inline = (string) $this->request->getGet('inline') === '1';
            if ($inline && $attachmentService->isInlineImage($attachment)) {
                $contents = @file_get_contents($absolutePath);
                if ($contents === false) {
                    return $this->messagingHtmlError('Unable to read attachment.', 500);
                }
                $safeName = str_replace(array("\r", "\n", '"'), '', basename($downloadName));
                return $this->response
                    ->setHeader('Content-Type', (string) $attachment['mime_type'])
                    ->setHeader('Content-Disposition', 'inline; filename="' . $safeName . '"')
                    ->setHeader('X-Content-Type-Options', 'nosniff')
                    ->setHeader('Cache-Control', 'private, no-store')
                    ->setBody($contents);
            }
            return $this->response->download($absolutePath, null)
                ->setFileName($downloadName)
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('Cache-Control', 'private, no-store');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging attachment download failed: ' . $e->getMessage());
            return $this->messagingHtmlError('Unable to download attachment.', 500);
        }
    }

    protected function performMarkThreadRead(array $actor, int $threadId, int $lastMessageId)
    {
        try {
            $marked = $this->messages()->markThreadRead(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $lastMessageId
            );
            if (!$marked) {
                return $this->messagingJsonError('Unable to mark conversation read.', 400);
            }

            return $this->messagingJsonSuccess(array(
                'thread_id' => $threadId,
                'counts' => $this->messages()->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Conversation marked as read.');
        } catch (\Throwable $e) {
            log_message('error', 'Messaging mark read failed: ' . $e->getMessage());
            return $this->messagingJsonError('Unable to mark conversation read.', 500);
        }
    }

    protected function guardMessageRequest(string $action)
    {
        return parent::guardMessageRequest($action);
    }

    protected function collectUploadedAttachments(int $brandId, int $threadId, int $factorUserId): array
    {
        $uploadedFiles = array();
        $files = $this->request->getFiles();

        foreach ($files as $fieldFiles) {
            if (is_array($fieldFiles)) {
                foreach ($fieldFiles as $file) {
                    if (is_array($file)) {
                        foreach ($file as $nestedFile) {
                            $uploadedFiles[] = $nestedFile;
                        }
                    } else {
                        $uploadedFiles[] = $file;
                    }
                }
            } else {
                $uploadedFiles[] = $fieldFiles;
            }
        }

        $attachments = array();
        if (empty($uploadedFiles)) {
            return $attachments;
        }

        if (count($uploadedFiles) > Storage::MAX_ATTACHMENTS) {
            throw new \InvalidArgumentException('Maximum ' . Storage::MAX_ATTACHMENTS . ' attachments are allowed.');
        }

        $attachmentService = new MessagingAttachmentService();
        $validatedFiles = array();
        foreach ($uploadedFiles as $file) {
            if (!is_object($file) || !method_exists($file, 'getError')) {
                throw new \InvalidArgumentException('The uploaded file is invalid.');
            }
            if ((int) $file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $validatedFiles[] = array(
                'file' => $file,
                'metadata' => $attachmentService->validateUpload($file),
            );
        }

        if (empty($validatedFiles)) {
            return array();
        }

        $storage = new MessagingStorageService();
        $storageKeyDir = $storage->userConversationKey($factorUserId, $threadId);
        try {
            $absoluteDir = $storage->ensureDirectory($storageKeyDir);
        } catch (\Throwable $e) {
            throw new \RuntimeException($e->getMessage());
        }

        try {
            foreach ($validatedFiles as $validated) {
                $file = $validated['file'];
                $metadata = $validated['metadata'];
                $storedName = $attachmentService->generateStoredName((string) $metadata['extension']);
                $file->move($absoluteDir, $storedName, true);

                $attachments[] = array(
                    'original_name' => (string) $metadata['original_name'],
                    'stored_name' => $storedName,
                    'file_path' => $storage->storageKey($storageKeyDir . '/' . $storedName),
                    'mime_type' => (string) $metadata['mime_type'],
                    'extension' => (string) $metadata['extension'],
                    'size_bytes' => (int) $metadata['size_bytes'],
                );
            }
        } catch (\Throwable $e) {
            $this->removeUploadedAttachments($attachments);
            throw $e;
        }

        return $attachments;
    }

    protected function removeUploadedAttachments(array $attachments): void
    {
        if (!$attachments) {
            return;
        }
        $storage = new MessagingStorageService();
        foreach ($attachments as $attachment) {
            $path = (string) ($attachment['file_path'] ?? '');
            if ($path !== '') {
                $storage->deleteFile($path);
            }
        }
    }
}
