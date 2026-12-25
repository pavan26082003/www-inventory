<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;

use App\Models\HRMS\HRMSMessageModel;

/**
 * HRMS Message API Controller — Factor identity only.
 *
 * Sender / members / search all use factor_user_id from the authenticated session.
 * Browser-supplied sender IDs are never trusted.
 *
 * PHP 7.4 compatible.
 */
class HRMSMessagesApiController extends HRMSBaseController
{
    /** @var HRMSMessageModel */
    protected $messageModel;

    /** @var array */
    protected $allowedAttachmentExtensions = array(
        'jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt'
    );

    /** @var int */
    protected $maxAttachmentSizeBytes = 15728640; // 15 MB

    /** @var int */
    protected $maxAttachmentsPerMessage = 8;

    public function __construct()
    {
        parent::__construct();
        $this->messageModel = new HRMSMessageModel();
    }

    /**
     * @return array{brand_id:int,factor_user_id:int}|null
     */
    protected function resolveMessagingRequestActor()
    {
        $brandId = $this->getHrmsBrandId();
        $factorUserId = $this->getHrmsFactorUserId();

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $factorUserId <= 0) {
            return null;
        }

        return array(
            'brand_id' => $brandId,
            'factor_user_id' => $factorUserId,
        );
    }

    protected function messagingIdentityError()
    {
        return $this->hrmsJsonError(
            'Unable to resolve E-Factor messaging identity. Link this employee to an E-Factor user (factor_user_id) before using Messages.',
            403
        );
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
            return $this->hrmsJsonSuccess(
                $this->messageModel->getInitialData($actor['brand_id'], $actor['factor_user_id']),
                'Messages loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS messages init failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load messages.', 500);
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
            return $this->hrmsJsonSuccess(array(
                'users' => $this->messageModel->searchUsers(
                    $actor['brand_id'],
                    $actor['factor_user_id'],
                    $query,
                    25
                ),
            ), 'Users loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS message user search failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to search users.', 500);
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
                ? $this->messageModel->searchConversations($actor['brand_id'], $actor['factor_user_id'], $query, 60)
                : $this->messageModel->getThreads(
                    $actor['brand_id'],
                    $actor['factor_user_id'],
                    '',
                    60,
                    $threadOptions
                );

            return $this->hrmsJsonSuccess(array(
                'threads' => $threads,
                'counts' => $this->messageModel->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Conversations loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS message threads failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load conversations.', 500);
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
            return $this->hrmsJsonError('Invalid conversation request.', 422);
        }

        try {
            $thread = $this->messageModel->getThread($actor['brand_id'], $actor['factor_user_id'], $threadId);
            if (empty($thread)) {
                return $this->hrmsJsonError('Conversation not found or access denied.', 404);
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

            $messages = $this->messageModel->getMessages(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $messageOptions
            );

            $hasMore = count($messages) >= $limit;

            return $this->hrmsJsonSuccess(array(
                'thread' => $thread,
                'messages' => $messages,
                'has_more' => $hasMore,
                'counts' => $this->messageModel->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Conversation loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS message thread load failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load conversation.', 500);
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
            return $this->hrmsJsonError('Please select a valid user.', 422);
        }

        if ($targetFactorUserId === $actor['factor_user_id']) {
            return $this->hrmsJsonError('You cannot start a conversation with yourself.', 422);
        }

        try {
            $result = $this->messageModel->startDirectThread(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $targetFactorUserId
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to start conversation.'), 400);
            }

            $threadId = (int) ($result['thread_id'] ?? 0);
            $thread = !empty($result['thread'])
                ? $result['thread']
                : $this->messageModel->getThread($actor['brand_id'], $actor['factor_user_id'], $threadId);

            return $this->hrmsJsonSuccess(array(
                'thread_id' => $threadId,
                'thread' => $thread,
                'messages' => $threadId > 0
                    ? $this->messageModel->getMessages($actor['brand_id'], $actor['factor_user_id'], $threadId)
                    : array(),
                'threads' => $this->messageModel->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messageModel->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
                'notice_message' => (string) ($result['message'] ?? 'Conversation request sent.'),
            ), 'Conversation ready.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS start direct API failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to start conversation.', 500);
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
            $result = $this->messageModel->startGroupThread(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $title,
                $memberIds
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to create group chat.'), 400);
            }

            $threadId = (int) ($result['thread_id'] ?? 0);
            $thread = !empty($result['thread'])
                ? $result['thread']
                : $this->messageModel->getThread($actor['brand_id'], $actor['factor_user_id'], $threadId);

            return $this->hrmsJsonSuccess(array(
                'thread_id' => $threadId,
                'thread' => $thread,
                'members' => !empty($result['members']) ? $result['members'] : array(),
                'messages' => $threadId > 0
                    ? $this->messageModel->getMessages($actor['brand_id'], $actor['factor_user_id'], $threadId)
                    : array(),
                'threads' => $this->messageModel->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messageModel->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
                'notice_message' => (string) ($result['message'] ?? 'Group invitation sent.'),
            ), 'Group chat ready.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS start group API failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to create group chat.', 500);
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
            return $this->hrmsJsonError('Invalid group members request.', 422);
        }

        try {
            return $this->hrmsJsonSuccess(array(
                'members' => $this->messageModel->getThreadMembers($actor['brand_id'], $actor['factor_user_id'], $threadId),
            ), 'Group members loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS group members API failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load group members.', 500);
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
            return $this->hrmsJsonError('Invalid invitation request.', 422);
        }

        try {
            $result = $this->messageModel->acceptThreadInvitation($actor['brand_id'], $actor['factor_user_id'], $threadId);
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to accept invitation.'), 400);
            }

            return $this->hrmsJsonSuccess(array(
                'thread_id' => $threadId,
                'thread' => $this->messageModel->getThread($actor['brand_id'], $actor['factor_user_id'], $threadId),
                'messages' => $this->messageModel->getMessages($actor['brand_id'], $actor['factor_user_id'], $threadId),
                'threads' => $this->messageModel->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messageModel->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Conversation accepted.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS accept conversation invitation failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to accept conversation invitation.', 500);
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
            return $this->hrmsJsonError('Invalid invitation request.', 422);
        }

        try {
            $result = $this->messageModel->declineThreadInvitation($actor['brand_id'], $actor['factor_user_id'], $threadId);
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to decline invitation.'), 400);
            }

            return $this->hrmsJsonSuccess(array(
                'thread_id' => $threadId,
                'threads' => $this->messageModel->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messageModel->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Conversation declined.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS decline conversation invitation failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to decline conversation invitation.', 500);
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
            return $this->hrmsJsonError('Invalid message request.', 422);
        }

        try {
            $attachments = $this->collectUploadedAttachments($actor['brand_id'], $threadId);

            $result = $this->messageModel->sendMessage(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $body,
                $attachments,
                $replyToMessageId
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to send message.'), 400);
            }

            $recipientFactorUserIds = isset($result['recipient_factor_user_ids']) && is_array($result['recipient_factor_user_ids'])
                ? array_values(array_map('intval', $result['recipient_factor_user_ids']))
                : $this->messageModel->getActiveRecipientFactorUserIds($actor['brand_id'], $threadId, $actor['factor_user_id']);

            $messageType = !empty($result['has_attachments']) && $body === '' ? 'attachment' : 'text';

            return $this->hrmsJsonSuccess(array(
                'message_id' => (int) ($result['message_id'] ?? 0),
                'thread_id' => $threadId,
                'sender_factor_user_id' => $actor['factor_user_id'],
                'recipient_factor_user_ids' => $recipientFactorUserIds,
                'has_attachments' => (int) ($result['has_attachments'] ?? 0),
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
                    'event' => 'message.send',
                ),
                'thread' => $this->messageModel->getThread($actor['brand_id'], $actor['factor_user_id'], $threadId),
                'messages' => $this->messageModel->getMessages($actor['brand_id'], $actor['factor_user_id'], $threadId),
                'threads' => $this->messageModel->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messageModel->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Message sent.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS send message API failed: ' . $e->getMessage());
            return $this->hrmsJsonError($e->getMessage() ?: 'Unable to send message.', 500);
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
            return $this->hrmsJsonError('Invalid read request.', 422);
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
            return $this->hrmsJsonError('Invalid read request.', 422);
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
            return $this->hrmsJsonError('Invalid edit request.', 422);
        }

        if ($body === '') {
            return $this->hrmsJsonError('Message body is required.', 422);
        }

        try {
            $result = $this->messageModel->editMessage(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $messageId,
                $body
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to edit message.'), 400);
            }

            return $this->hrmsJsonSuccess(array(
                'message_id' => (int) ($result['message_id'] ?? $messageId),
                'thread_id' => (int) ($result['thread_id'] ?? 0),
                'body' => (string) ($result['body'] ?? $body),
                'message_row' => !empty($result['message_row']) ? $result['message_row'] : array(),
            ), 'Message updated.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS edit message failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to edit message.', 500);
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
            return $this->hrmsJsonError('Invalid delete request.', 422);
        }

        try {
            $result = $this->messageModel->softDeleteMessage(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $messageId
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to delete message.'), 400);
            }

            return $this->hrmsJsonSuccess(array(
                'message_id' => (int) ($result['message_id'] ?? $messageId),
                'thread_id' => (int) ($result['thread_id'] ?? 0),
            ), 'Message deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS delete message failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to delete message.', 500);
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
            return $this->hrmsJsonError('Invalid reaction request.', 422);
        }

        if ($reaction === '') {
            return $this->hrmsJsonError('Reaction is required.', 422);
        }

        try {
            $result = $this->messageModel->toggleReaction(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $messageId,
                $reaction
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to update reaction.'), 400);
            }

            return $this->hrmsJsonSuccess(array(
                'message_id' => (int) ($result['message_id'] ?? $messageId),
                'thread_id' => (int) ($result['thread_id'] ?? 0),
                'reaction' => $reaction,
                'toggled' => (string) ($result['toggled'] ?? ''),
                'reactions' => !empty($result['reactions']) ? $result['reactions'] : array(),
            ), 'Reaction updated.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS message reaction failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to update reaction.', 500);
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
            return $this->hrmsJsonError('Invalid conversation flags request.', 422);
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
            return $this->hrmsJsonError('Provide at least one flag (is_pinned, is_muted, is_archived).', 422);
        }

        try {
            $result = $this->messageModel->updateMemberFlags(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $flags
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to update conversation settings.'), 400);
            }

            return $this->hrmsJsonSuccess(array(
                'thread_id' => $threadId,
                'thread' => !empty($result['thread']) ? $result['thread'] : array(),
                'threads' => $this->messageModel->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messageModel->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Conversation settings updated.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS thread flags update failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to update conversation settings.', 500);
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
            return $this->hrmsJsonError('Invalid rename request.', 422);
        }

        try {
            $result = $this->messageModel->renameGroup(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $title
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to rename group.'), 400);
            }

            return $this->hrmsJsonSuccess(array(
                'thread_id' => $threadId,
                'title' => (string) ($result['title'] ?? $title),
                'thread' => !empty($result['thread']) ? $result['thread'] : array(),
                'threads' => $this->messageModel->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
            ), 'Group renamed.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS rename group failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to rename group.', 500);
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
            return $this->hrmsJsonError('Invalid add members request.', 422);
        }

        try {
            $result = $this->messageModel->addGroupMembers(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $memberIds
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to add members.'), 400);
            }

            return $this->hrmsJsonSuccess(array(
                'thread_id' => $threadId,
                'added_count' => (int) ($result['added_count'] ?? 0),
                'members' => !empty($result['members']) ? $result['members'] : array(),
            ), 'Members added.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS add group members failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to add members.', 500);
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
            return $this->hrmsJsonError('Invalid remove member request.', 422);
        }

        try {
            $result = $this->messageModel->removeGroupMember(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $targetFactorUserId
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to remove member.'), 400);
            }

            return $this->hrmsJsonSuccess(array(
                'thread_id' => $threadId,
                'removed_factor_user_id' => (int) ($result['removed_factor_user_id'] ?? $targetFactorUserId),
                'members' => !empty($result['members']) ? $result['members'] : array(),
                'threads' => $this->messageModel->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messageModel->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Member removed.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS remove group member failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to remove member.', 500);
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
            return $this->hrmsJsonError('Invalid leave group request.', 422);
        }

        try {
            $result = $this->messageModel->leaveGroup(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to leave group.'), 400);
            }

            return $this->hrmsJsonSuccess(array(
                'thread_id' => $threadId,
                'threads' => $this->messageModel->getThreads($actor['brand_id'], $actor['factor_user_id'], '', 60),
                'counts' => $this->messageModel->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'You left the group.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS leave group failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to leave group.', 500);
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
            return $this->hrmsJsonError('Search query is required.', 422);
        }

        try {
            return $this->hrmsJsonSuccess(array(
                'threads' => $this->messageModel->searchConversations(
                    $actor['brand_id'],
                    $actor['factor_user_id'],
                    $query,
                    60
                ),
            ), 'Search results loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS conversation search failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to search conversations.', 500);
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
            return $this->hrmsJsonError('Invalid thread search request.', 422);
        }

        if ($query === '') {
            return $this->hrmsJsonError('Search query is required.', 422);
        }

        try {
            $messages = $this->messageModel->searchInThread(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $query,
                30,
                $beforeMessageId
            );

            return $this->hrmsJsonSuccess(array(
                'thread_id' => $threadId,
                'messages' => $messages,
                'has_more' => count($messages) >= 30,
            ), 'Thread search results loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS thread message search failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to search in conversation.', 500);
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
            return $this->hrmsHtmlError('Invalid attachment request.', 422);
        }

        try {
            $attachment = $this->messageModel->getAttachment(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $attachmentId
            );
            if (empty($attachment)) {
                return $this->hrmsHtmlError('Attachment not found or access denied.', 404);
            }

            $relativePath = trim((string) ($attachment['file_path'] ?? ''));
            $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
            $storage = new \App\Services\HRMS\HRMSStorageService();
            $absolutePath = $storage->resolveExistingFile($relativePath);
            if ($absolutePath === '') {
                $legacy = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
                    . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
                $absolutePath = is_file($legacy) ? $legacy : '';
            }

            if ($relativePath === '' || $absolutePath === '' || !is_file($absolutePath)) {
                return $this->hrmsHtmlError('Attachment file is missing on server.', 404);
            }

            $downloadName = (string) ($attachment['original_name'] ?? basename($absolutePath));
            return $this->response->download($absolutePath, null)->setFileName($downloadName);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS attachment download failed: ' . $e->getMessage());
            return $this->hrmsHtmlError('Unable to download attachment.', 500);
        }
    }

    protected function performMarkThreadRead(array $actor, int $threadId, int $lastMessageId)
    {
        try {
            $marked = $this->messageModel->markThreadRead(
                $actor['brand_id'],
                $actor['factor_user_id'],
                $threadId,
                $lastMessageId
            );
            if (!$marked) {
                return $this->hrmsJsonError('Unable to mark conversation read.', 400);
            }

            return $this->hrmsJsonSuccess(array(
                'thread_id' => $threadId,
                'counts' => $this->messageModel->getThreadSummaryCounts($actor['brand_id'], $actor['factor_user_id']),
            ), 'Conversation marked as read.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS mark read failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to mark conversation read.', 500);
        }
    }

    protected function guardMessageRequest(string $action)
    {
        $loginGuard = $this->requireHrmsAjaxLogin();
        if ($loginGuard !== null) {
            return $loginGuard;
        }

        return $this->requireHrmsPermission('messages', $action);
    }

    protected function collectUploadedAttachments($brandId, int $threadId): array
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

        if (count($uploadedFiles) > $this->maxAttachmentsPerMessage) {
            throw new \RuntimeException('Maximum ' . $this->maxAttachmentsPerMessage . ' attachments are allowed.');
        }

        $factorUserId = $this->getHrmsFactorUserId();
        if ($factorUserId <= 0) {
            throw new \RuntimeException('Storage requires a linked Factor user.');
        }
        $storage = new \App\Services\HRMS\HRMSStorageService();
        $files = new \App\Services\Storage\FileStorageService();
        $storageKeyDir = $storage->employeeKey($factorUserId, 'messages', 'attachments/' . $threadId);
        try {
            $absoluteDir = $storage->ensureDirectory($storageKeyDir);
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            if (strpos($message, 'Directory not writable') !== false) {
                throw new \RuntimeException('Directory not writable.');
            }
            if (strpos($message, 'Storage unavailable') !== false) {
                throw new \RuntimeException('Storage unavailable.');
            }
            throw new \RuntimeException('Upload failure.');
        }

        foreach ($uploadedFiles as $file) {
            if (!is_object($file) || !method_exists($file, 'isValid')) {
                continue;
            }

            if (!$file->isValid() || $file->hasMoved()) {
                continue;
            }

            $originalName = (string) $file->getClientName();
            try {
                $checked = $files->inspectUpload($file, $this->allowedAttachmentExtensions, $this->maxAttachmentSizeBytes);
            } catch (\RuntimeException $e) {
                if ($e->getMessage() === 'Invalid file type.') {
                throw new \RuntimeException('File type not allowed: ' . $originalName);
            }
                if ($e->getMessage() === 'File exceeds size limit.') {
                throw new \RuntimeException('File is too large: ' . $originalName);
                }
                throw new \RuntimeException('Upload failure.');
            }
            $extension = $checked['extension'];
            $size = (int) $checked['size'];
            $mimeType = (string) $checked['mime'];
            $storedName = $files->uniqueStoredName($absoluteDir, $extension, 'message');
            $files->moveUpload($file, $absoluteDir, $storedName);

            $attachments[] = array(
                'original_name' => $originalName,
                'stored_name' => $storedName,
                'file_path' => $storage->publicUrlPath($storageKeyDir . '/' . $storedName),
                'mime_type' => $mimeType,
                'extension' => $extension,
                'size_bytes' => $size,
            );
        }

        return $attachments;
    }
}
