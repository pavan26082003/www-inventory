<?php

namespace App\Services\Dms;

use App\Models\Dms\DmsBaseModel;

/**
 * DMS in-app notifications + email queue placeholder.
 * PHP 7.4.33 compatible.
 */
class DmsNotificationService extends DmsBaseModel
{
    /**
     * @param array $data
     * @return int
     */
    public function createNotification(array $data)
    {
        if (!$this->tableExists('dms_notifications')) {
            return 0;
        }

        try {
            $now = $this->nowDateTime();
            $this->dmsDb()->table('dms_notifications')->insert(array(
                'target_user_id' => isset($data['target_user_id']) ? (int) $data['target_user_id'] : null,
                'target_role_key' => (string) ($data['target_role_key'] ?? ''),
                'module_name' => (string) ($data['module_name'] ?? ''),
                'document_id' => isset($data['document_id']) ? (int) $data['document_id'] : null,
                'notification_type' => (string) ($data['notification_type'] ?? 'info'),
                'title' => (string) ($data['title'] ?? 'DMS Notification'),
                'message' => (string) ($data['message'] ?? ''),
                'action_url' => (string) ($data['action_url'] ?? ''),
                'priority' => (string) ($data['priority'] ?? 'normal'),
                'is_read' => 0,
                'created_at' => $now,
            ));

            return (int) $this->dmsDb()->insertID();
        } catch (\Throwable $e) {
            log_message('error', 'DmsNotificationService::createNotification failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * @param array $userContext
     * @param int   $limit
     * @return array
     */
    public function getNotifications(array $userContext = array(), $limit = 20)
    {
        if (empty($userContext)) {
            $perm = new DmsPermissionService();
            $userContext = $perm->getUserContext();
        }

        if (!$this->tableExists('dms_notifications')) {
            return array('source' => 'mock', 'total' => 0, 'items' => array());
        }

        try {
            $builder = $this->dmsDb()->table('dms_notifications')
                ->orderBy('created_at', 'DESC')
                ->limit(max(1, (int) $limit));

            $userId = (int) ($userContext['user_id'] ?? 0);
            $roleKey = (string) ($userContext['role_key'] ?? '');

            $builder->groupStart()
                ->where('target_user_id', $userId)
                ->orWhere('target_user_id', null)
                ->orWhere('target_user_id', 0)
                ->orWhere('target_role_key', $roleKey)
            ->groupEnd();

            $rows = $builder->get()->getResultArray();
            $items = array();
            foreach ($rows as $row) {
                $actionUrl = (string) ($row['action_url'] ?? '');
                $isRead = (int) ($row['is_read'] ?? 0);
                $createdAt = (string) ($row['created_at'] ?? '');
                $items[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'type' => (string) ($row['notification_type'] ?? 'info'),
                    'title' => (string) ($row['title'] ?? ''),
                    'message' => (string) ($row['message'] ?? ''),
                    'module' => (string) ($row['module_name'] ?? ''),
                    'document_id' => (int) ($row['document_id'] ?? 0),
                    'action_url' => $actionUrl,
                    'link' => $actionUrl,
                    'priority' => (string) ($row['priority'] ?? 'normal'),
                    'is_read' => $isRead,
                    'unread' => $isRead !== 1,
                    'created_at' => $createdAt,
                    'time' => $createdAt,
                );
            }

            return array('source' => 'database', 'total' => count($items), 'items' => $items);
        } catch (\Throwable $e) {
            log_message('error', 'DmsNotificationService::getNotifications failed: ' . $e->getMessage());
            return array('source' => 'database', 'total' => 0, 'items' => array());
        }
    }

    /**
     * @param int $notificationId
     * @return bool
     */
    public function markNotificationRead($notificationId)
    {
        if ($notificationId <= 0 || !$this->tableExists('dms_notifications')) {
            return false;
        }

        try {
            $this->dmsDb()->table('dms_notifications')->where('id', (int) $notificationId)->update(array(
                'is_read' => 1,
                'read_at' => $this->nowDateTime(),
            ));
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param array $userContext
     * @return bool
     */
    public function markAllNotificationsRead(array $userContext = array())
    {
        if (!$this->tableExists('dms_notifications')) {
            return false;
        }

        if (empty($userContext)) {
            $perm = new DmsPermissionService();
            $userContext = $perm->getUserContext();
        }

        try {
            $this->dmsDb()->table('dms_notifications')
                ->where('target_user_id', (int) ($userContext['user_id'] ?? 0))
                ->where('is_read', 0)
                ->update(array('is_read' => 1, 'read_at' => $this->nowDateTime()));
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param array $data
     * @return int
     */
    public function queueEmail(array $data)
    {
        if (!$this->tableExists('dms_email_queue')) {
            return 0;
        }

        try {
            $now = $this->nowDateTime();
            $this->dmsDb()->table('dms_email_queue')->insert(array(
                'recipient_email' => (string) ($data['recipient_email'] ?? 'user@company.com'),
                'recipient_name' => (string) ($data['recipient_name'] ?? ''),
                'email_type' => (string) ($data['email_type'] ?? 'general'),
                'subject' => (string) ($data['subject'] ?? 'DMS Notification'),
                'body_html' => (string) ($data['body_html'] ?? ''),
                'related_document_id' => isset($data['related_document_id']) ? (int) $data['related_document_id'] : null,
                'status' => 'pending',
                'attempts' => 0,
                'scheduled_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ));

            return (int) $this->dmsDb()->insertID();
        } catch (\Throwable $e) {
            log_message('error', 'DmsNotificationService::queueEmail failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * @param int $id
     * @return bool
     */
    public function markEmailSent($id)
    {
        if ($id <= 0 || !$this->tableExists('dms_email_queue')) {
            return false;
        }

        $now = $this->nowDateTime();
        $this->dmsDb()->table('dms_email_queue')->where('id', (int) $id)->update(array(
            'status' => 'sent',
            'sent_at' => $now,
            'updated_at' => $now,
        ));

        return true;
    }

    /**
     * @param int    $id
     * @param string $error
     * @return bool
     */
    public function markEmailFailed($id, $error)
    {
        if ($id <= 0 || !$this->tableExists('dms_email_queue')) {
            return false;
        }

        $row = $this->dmsDb()->table('dms_email_queue')->where('id', (int) $id)->get()->getRowArray();
        $attempts = (int) ($row['attempts'] ?? 0) + 1;

        $this->dmsDb()->table('dms_email_queue')->where('id', (int) $id)->update(array(
            'status' => 'failed',
            'attempts' => $attempts,
            'last_error' => (string) $error,
            'updated_at' => $this->nowDateTime(),
        ));

        return true;
    }

    /**
     * @param string $type
     * @param array  $context
     * @return void
     */
    public function notifyWorkflowEvent($type, array $context)
    {
        $documentId = (int) ($context['document_id'] ?? 0);
        $title = (string) ($context['title'] ?? 'Document update');
        $module = (string) ($context['module_name'] ?? $context['module'] ?? '');
        $message = (string) ($context['message'] ?? '');

        $map = array(
            'approval_requested' => array('Approval requested', 'approval_requested'),
            'approval_completed' => array('Approval completed', 'approval_completed'),
            'signature_requested' => array('Signature requested', 'signature_requested'),
            'signature_completed' => array('Document signed', 'signature_completed'),
            'document_shared' => array('Document shared', 'document_shared'),
            'access_requested' => array('Access requested', 'access_requested'),
            'missing_document' => array('Missing document', 'missing_document'),
            'metadata_review_required' => array('Metadata review required', 'metadata_review_required'),
            'low_confidence_ai' => array('Low confidence AI suggestion', 'low_confidence_ai'),
        );

        $meta = isset($map[$type]) ? $map[$type] : array('DMS update', $type);

        $this->createNotification(array(
            'target_user_id' => (int) ($context['target_user_id'] ?? 0) ?: null,
            'target_role_key' => (string) ($context['target_role_key'] ?? 'approver'),
            'module_name' => $module,
            'document_id' => $documentId,
            'notification_type' => $meta[1],
            'title' => $title !== '' ? $title : $meta[0],
            'message' => $message,
            'action_url' => $documentId > 0 ? 'dms#approvals-esign' : '',
            'priority' => (string) ($context['priority'] ?? 'normal'),
        ));

        if (!empty($context['queue_email'])) {
            $this->queueEmail(array(
                'recipient_email' => (string) ($context['recipient_email'] ?? 'approver@company.com'),
                'recipient_name' => (string) ($context['recipient_name'] ?? ''),
                'email_type' => $meta[1],
                'subject' => $title !== '' ? $title : $meta[0],
                'body_html' => '<p>' . htmlspecialchars($message !== '' ? $message : $meta[0]) . '</p>',
                'related_document_id' => $documentId,
            ));
        }
    }
}
