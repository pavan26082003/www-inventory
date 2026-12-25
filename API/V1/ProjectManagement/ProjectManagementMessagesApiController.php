<?php

namespace Api\V1\ProjectManagement;

use App\Controllers\ProjectManagement\ProjectManagementBaseController;
use App\Models\ProjectManagement\ProjectManagementMessagingModel;
use App\Services\ProjectManagement\ProjectManagementStorageService;

/**
 * PMS Messaging API — Phase 14D1.
 *
 * Uses the same authenticated ERP user/brand/module context as the rest of PMS.
 * Messaging data itself is stored only in project_management_db.
 * PHP 7.4 compatible.
 */
class ProjectManagementMessagesApiController extends ProjectManagementBaseController
{
    /** @var ProjectManagementMessagingModel|null */
    protected $messagingModel = null;

    public function messagesInit()
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) {
            $data = $model->getInitialData($context);
            $data['messaging_schema'] = $model->getMessagingReadiness();
            return $this->projectManagementJsonSuccess($data, 'PMS Messages loaded.');
        });
    }

    public function messageUsers()
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) {
            $q = trim((string) $this->request->getGet('q'));
            return $this->projectManagementJsonSuccess(array(
                'users' => $model->searchUsers($context, $q, 30),
            ), 'Users loaded.');
        });
    }

    public function messageThread($threadId = null)
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) use ($threadId) {
            $id = is_numeric($threadId) ? (int) $threadId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Conversation id is required.', 400);
            }
            $q = trim((string) $this->request->getGet('q'));
            $focusMessageId = (int) $this->request->getGet('message_id');
            $thread = $model->getThread($context, $id, $q, $focusMessageId);
            if (empty($thread)) {
                return $this->projectManagementJsonError('Conversation not found or access denied.', 404);
            }
            return $this->projectManagementJsonSuccess(array(
                'thread' => $thread,
                'counts' => $model->getSummaryCounts($context),
            ), 'Conversation loaded.');
        });
    }

    public function startDirectMessage()
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) {
            $input = $this->requestData();
            return $this->resultResponse($model->startDirect($context, (int) ($input['target_user_id'] ?? 0)));
        });
    }

    public function ensureMessageChannel()
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) {
            $input = $this->requestData();
            return $this->resultResponse($model->ensureChannel(
                $context,
                (string) ($input['channel_type'] ?? ''),
                (int) ($input['source_id'] ?? 0)
            ));
        });
    }

    public function sendMessage()
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) {
            return $this->resultResponse($model->sendMessage($context, $this->requestData()));
        });
    }

    public function updateMessage($messageId = null)
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) use ($messageId) {
            $id = is_numeric($messageId) ? (int) $messageId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Message id is required.', 400);
            }
            return $this->resultResponse($model->updateMessage($context, $id, $this->requestData()));
        });
    }

    public function deleteMessage($messageId = null)
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) use ($messageId) {
            $id = is_numeric($messageId) ? (int) $messageId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Message id is required.', 400);
            }
            return $this->resultResponse($model->deleteMessage($context, $id));
        });
    }

    public function markMessageThreadRead()
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) {
            $input = $this->requestData();
            return $this->resultResponse($model->markRead(
                $context,
                (int) ($input['thread_id'] ?? 0),
                (int) ($input['message_id'] ?? 0)
            ));
        });
    }

    public function savedMessages()
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) {
            $limit = (int) $this->request->getGet('limit');
            if ($limit <= 0) {
                $limit = 80;
            }
            return $this->projectManagementJsonSuccess(array(
                'messages' => $model->getSavedMessages($context, $limit),
            ), 'Saved messages loaded.');
        });
    }

    public function toggleSavedMessage($messageId = null)
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) use ($messageId) {
            $id = is_numeric($messageId) ? (int) $messageId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Message id is required.', 400);
            }
            return $this->resultResponse($model->toggleSavedMessage($context, $id));
        });
    }

    public function togglePinnedMessage($messageId = null)
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) use ($messageId) {
            $id = is_numeric($messageId) ? (int) $messageId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Message id is required.', 400);
            }
            return $this->resultResponse($model->togglePinnedMessage($context, $id));
        });
    }

    public function toggleMessageReaction($messageId = null)
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) use ($messageId) {
            $id = is_numeric($messageId) ? (int) $messageId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Message id is required.', 400);
            }
            $input = $this->requestData();
            return $this->resultResponse($model->toggleMessageReaction(
                $context,
                $id,
                (string) ($input['reaction_key'] ?? '')
            ));
        });
    }

    public function messageReminders()
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) {
            $limit = (int) $this->request->getGet('limit');
            if ($limit <= 0) {
                $limit = 100;
            }
            return $this->projectManagementJsonSuccess(array(
                'reminders' => $model->getMessageReminders($context, $limit),
            ), 'Message follow-ups loaded.');
        });
    }

    public function setMessageReminder($messageId = null)
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) use ($messageId) {
            $id = is_numeric($messageId) ? (int) $messageId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Message id is required.', 400);
            }
            return $this->resultResponse($model->setMessageReminder($context, $id, $this->requestData()));
        });
    }

    public function cancelMessageReminder($reminderId = null)
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) use ($reminderId) {
            $id = is_numeric($reminderId) ? (int) $reminderId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Reminder id is required.', 400);
            }
            return $this->resultResponse($model->cancelMessageReminder($context, $id));
        });
    }

    public function scheduledMessages()
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) {
            $limit = (int) $this->request->getGet('limit');
            if ($limit <= 0) {
                $limit = 100;
            }
            return $this->projectManagementJsonSuccess(array(
                'scheduled_messages' => $model->getScheduledMessages($context, $limit),
            ), 'Scheduled messages loaded.');
        });
    }

    public function scheduleMessage()
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) {
            return $this->resultResponse($model->scheduleMessage($context, $this->requestData()));
        });
    }

    public function updateScheduledMessage($scheduledMessageId = null)
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) use ($scheduledMessageId) {
            $id = is_numeric($scheduledMessageId) ? (int) $scheduledMessageId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Scheduled message id is required.', 400);
            }
            return $this->resultResponse($model->updateScheduledMessage($context, $id, $this->requestData()));
        });
    }

    public function cancelScheduledMessage($scheduledMessageId = null)
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) use ($scheduledMessageId) {
            $id = is_numeric($scheduledMessageId) ? (int) $scheduledMessageId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Scheduled message id is required.', 400);
            }
            return $this->resultResponse($model->cancelScheduledMessage($context, $id));
        });
    }

    public function uploadMessageAttachment($messageId = null)
    {
        return $this->withMessaging(function (ProjectManagementMessagingModel $model, array $context) use ($messageId) {
            $id = is_numeric($messageId) ? (int) $messageId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Message id is required.', 400);
            }
            $target = $model->validateAttachmentTarget($context, $id);
            if (empty($target['success'])) {
                return $this->resultResponse($target);
            }
            $threadId = (int) (($target['data']['thread_id'] ?? 0));
            $upload = $this->storeIncomingMessageAttachment($context, $threadId, $id);
            if (empty($upload['success'])) {
                return $this->projectManagementJsonError((string) ($upload['message'] ?? 'Attachment upload failed.'), 400);
            }
            $uploadData = is_array($upload['data'] ?? null) ? $upload['data'] : array();
            try {
                $result = $model->createAttachment($context, $id, $uploadData);
            } catch (\Throwable $e) {
                $this->cleanupUncommittedMessageAttachment($model, $uploadData);
                throw $e;
            }
            if (empty($result['success'])) {
                $this->cleanupUncommittedMessageAttachment($model, $uploadData);
            }
            return $this->resultResponse($result);
        });
    }

    public function downloadMessageAttachment($attachmentId = null)
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $id = is_numeric($attachmentId) ? (int) $attachmentId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Attachment id is required.', 400);
            }
            $model = $this->modelService();
            $readiness = $model->getMessagingReadiness();
            if (empty($readiness['ready'])) {
                return $this->messagingSchemaIncompleteResponse($readiness);
            }
            $context = $this->getProjectManagementContext();
            $attachment = $model->getAttachment($context, $id);
            if (empty($attachment)) {
                return $this->projectManagementJsonError('Message attachment not found or not accessible.', 404);
            }
            $path = $this->resolveStoredMessageAttachmentPath((string) ($attachment['storage_reference'] ?? ''));
            if ($path === '' || !is_file($path)) {
                return $this->projectManagementJsonError('Stored message attachment is missing.', 404);
            }
            $name = $this->projectManagementSafeDownloadName((string) ($attachment['original_file_name'] ?? ''), basename($path));
            $response = $this->response->download($path, null)->setFileName($name);
            $response->setHeader('X-Content-Type-Options', 'nosniff');
            return $response;
        } catch (\RuntimeException $e) {
            return $this->projectManagementRuntimeExceptionResponse(
                $e,
                'PMS messaging backend is temporarily unavailable. Check the application logs and runtime remediation status.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'PMS message attachment download failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to download this message attachment.', 500);
        }
    }

    private function withMessaging(callable $callback)
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $model = $this->modelService();
            $readiness = $model->getMessagingReadiness();
            if (empty($readiness['ready'])) {
                return $this->messagingSchemaIncompleteResponse($readiness);
            }
            return $callback($model, $this->getProjectManagementContext());
        } catch (\RuntimeException $e) {
            return $this->projectManagementRuntimeExceptionResponse(
                $e,
                'PMS messaging backend is temporarily unavailable. Check the application logs and runtime remediation status.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'PMS Messaging API failed: ' . $e->getMessage());
            return $this->projectManagementJsonError(
                'PMS messaging request failed. Check the application logs.',
                500,
                (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? array('error' => $e->getMessage()) : array()
            );
        }
    }

    private function messagingSchemaIncompleteResponse(array $readiness)
    {
        return $this->projectManagementJsonError(
            'PMS messaging schema is incomplete.',
            503,
            array(
                'code' => 'PMS_MESSAGING_SCHEMA_INCOMPLETE',
                'database' => (string) ($readiness['database'] ?? ''),
                'missing_count' => (int) ($readiness['missing_count'] ?? 0),
                'missing' => is_array($readiness['missing'] ?? null) ? $readiness['missing'] : array(),
                'missing_keys' => is_array($readiness['missing_keys'] ?? null) ? $readiness['missing_keys'] : array(),
            )
        );
    }

    private function resultResponse(array $result)
    {
        return $this->projectManagementResultResponse($result);
    }


    private function requestData(): array
    {
        $json = $this->request ? $this->request->getJSON(true) : null;
        if (is_array($json) && !empty($json)) {
            return $json;
        }
        $post = $this->request ? $this->request->getPost() : array();
        return is_array($post) ? $post : array();
    }

    private function modelService(): ProjectManagementMessagingModel
    {
        if ($this->messagingModel instanceof ProjectManagementMessagingModel) {
            return $this->messagingModel;
        }
        $this->messagingModel = new ProjectManagementMessagingModel();
        return $this->messagingModel;
    }

    private function storeIncomingMessageAttachment(array $context, int $threadId, int $messageId): array
    {
        if ($threadId <= 0 || $messageId <= 0) {
            return array('success' => false, 'message' => 'Conversation and message context are required.', 'data' => array());
        }
        $file = $this->request ? $this->request->getFile('file') : null;
        if (!$file || !$file->isValid()) {
            $message = $file ? (string) $file->getErrorString() : 'Choose a file to attach.';
            return array('success' => false, 'message' => $message !== '' ? $message : 'Choose a file to attach.', 'data' => array());
        }

        $size = (int) $file->getSize();
        $maxBytes = 10 * 1024 * 1024;
        if ($size <= 0 || $size > $maxBytes) {
            return array('success' => false, 'message' => 'Message attachments must be larger than 0 bytes and no more than 10 MB.', 'data' => array());
        }

        $extension = strtolower((string) $file->getClientExtension());
        $allowed = $this->projectManagementSafeUploadExtensions();
        if ($extension === '' || !in_array($extension, $allowed, true)) {
            return array('success' => false, 'message' => 'Unsupported message attachment type. Allowed: ' . implode(', ', $allowed) . '.', 'data' => array());
        }
        $inspection = $this->projectManagementInspectUploadedFile($file);
        if (empty($inspection['success'])) {
            return array('success' => false, 'message' => (string) ($inspection['message'] ?? 'Unsafe upload content.'), 'data' => array());
        }

        $factorUserId = $this->verifiedFactorUserId($context);
        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'Verified ERP uploader identity is required for message attachment storage.', 'data' => array());
        }

        try {
            $serverName = bin2hex(random_bytes(18)) . '.' . $extension;
        } catch (\Throwable $e) {
            $serverName = uniqid('pm_message_', true) . '.' . $extension;
        }

        try {
            $stored = (new ProjectManagementStorageService())->storePrivateUploadedFile($file, $factorUserId, 'messages', $threadId, 'attachments', $serverName);
            $fullPath = (string) ($stored['absolute_path'] ?? '');
        } catch (\Throwable $e) {
            log_message('error', 'PMS message attachment storage failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to prepare PMS message attachment storage.', 'data' => array());
        }

        $clientName = $this->projectManagementSafeDownloadName((string) $file->getClientName(), $serverName);
        $mime = (string) ($inspection['mime_type'] ?? '');

        return array(
            'success' => true,
            'message' => 'Message attachment stored.',
            'data' => array(
                'storage_reference' => (string) ($stored['storage_reference'] ?? ''),
                'file_name' => $serverName,
                'original_file_name' => $clientName !== '' ? $clientName : $serverName,
                'mime_type' => $mime,
                'extension' => $extension,
                'file_size' => (int) filesize($fullPath),
                'checksum_sha256' => (string) hash_file('sha256', $fullPath),
            ),
        );
    }

    private function resolveStoredMessageAttachmentPath(string $storageReference): string
    {
        return (new ProjectManagementStorageService())->resolveExistingPath($storageReference);
    }

    private function verifiedFactorUserId(array $context): int
    {
        $id = (int) ($context['main_user_id'] ?? 0);
        if ($id <= 0) $id = (int) ($context['external_user_id'] ?? 0);
        if ($id <= 0) $id = (int) ($context['erp_user_id'] ?? 0);
        return $id;
    }

    private function removeStoredMessageAttachment(array $file): void
    {
        $path = $this->resolveStoredMessageAttachmentPath((string) ($file['storage_reference'] ?? ''));
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
    }

    /** Delete message attachment bytes only when no DB row owns the storage key. */
    private function cleanupUncommittedMessageAttachment(ProjectManagementMessagingModel $model, array $file): void
    {
        $reference = trim((string) ($file['storage_reference'] ?? ''));
        if ($reference === '') {
            return;
        }
        if ($model->messageAttachmentStorageReferenceExists($reference)) {
            return;
        }
        $this->removeStoredMessageAttachment($file);
    }
}
