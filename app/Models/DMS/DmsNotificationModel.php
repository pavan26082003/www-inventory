<?php

namespace App\Models\Dms;

/**
 * DMS notification center model.
 * Keeps Settings -> Notifications, topbar notification icon, in-app inbox,
 * delivery events, and audit trail in one shared data source.
 * PHP 7.4.33 compatible.
 */
class DmsNotificationModel extends DmsBaseModel
{
    public function centerData(array $filters = array())
    {
        $this->syncNotificationEventsFromInbox();

        return array(
            'stats' => $this->notificationStats($filters),
            'notifications' => $this->notificationInbox($filters, 25),
            'rules' => $this->notificationRules(),
            'templates' => $this->notificationTemplates(),
            'escalation_rules' => $this->escalationRules(),
            'recent_events' => $this->notificationEvents(30),
            'recent_runs' => $this->escalationRuns(10),
            'digest_preview' => $this->digestPreview($filters),
            'channels' => $this->channelCatalog(),
        );
    }

    public function notificationStats(array $filters = array())
    {
        $stats = array(
            'unread' => 0,
            'high_priority' => 0,
            'queued_delivery' => 0,
            'failed_delivery' => 0,
            'active_rules' => 0,
            'active_escalations' => 0,
            'events_today' => 0,
            'last_run_status' => 'Not run',
        );

        try {
            if ($this->tableExists('dms_notifications')) {
                $targetUserId = (int) ($filters['target_user_id'] ?? 0);
                $isAdmin = !empty($filters['is_admin']);

                $unread = $this->dmsDb()->table('dms_notifications')->whereNotIn('status', array('read', 'dismissed'));
                $high = $this->dmsDb()->table('dms_notifications')->whereIn('priority', array('high', 'critical'))->whereNotIn('status', array('read', 'dismissed'));
                if ($targetUserId > 0 && $this->columnExists('dms_notifications', 'target_user_id')) {
                    if ($isAdmin) {
                        $unread->groupStart()->where('target_user_id', $targetUserId)->orWhere('target_user_id', null)->groupEnd();
                        $high->groupStart()->where('target_user_id', $targetUserId)->orWhere('target_user_id', null)->groupEnd();
                    } else {
                        $unread->where('target_user_id', $targetUserId);
                        $high->where('target_user_id', $targetUserId);
                    }
                } elseif ($targetUserId <= 0 && !$isAdmin) {
                    return $stats;
                }
                $stats['unread'] = (int) $unread->countAllResults();
                $stats['high_priority'] = (int) $high->countAllResults();

                if ($this->columnExists('dms_notifications', 'delivery_status')) {
                    $queued = $this->dmsDb()->table('dms_notifications')->where('delivery_status', 'queued');
                    $failed = $this->dmsDb()->table('dms_notifications')->where('delivery_status', 'failed');
                    if ($targetUserId > 0 && !$isAdmin) {
                        $queued->where('target_user_id', $targetUserId);
                        $failed->where('target_user_id', $targetUserId);
                    }
                    $stats['queued_delivery'] = (int) $queued->countAllResults();
                    $stats['failed_delivery'] = (int) $failed->countAllResults();
                }
            }

            if ($this->tableExists('dms_notification_rules')) {
                $stats['active_rules'] = (int) $this->dmsDb()->table('dms_notification_rules')->where('status', 'active')->countAllResults();
            }
            if ($this->tableExists('dms_escalation_rules')) {
                $stats['active_escalations'] = (int) $this->dmsDb()->table('dms_escalation_rules')->where('status', 'active')->countAllResults();
            }
            if ($this->tableExists('dms_notification_events')) {
                $stats['events_today'] = (int) $this->dmsDb()->table('dms_notification_events')->where('created_at >=', date('Y-m-d 00:00:00'))->countAllResults();
            }
            if ($this->tableExists('dms_escalation_runs')) {
                $run = $this->dmsDb()->table('dms_escalation_runs')->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();
                if (!empty($run)) {
                    $stats['last_run_status'] = (string) ($run['status'] ?? 'completed') . ' · ' . (string) ($run['created_at'] ?? '');
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS notification stats failed: ' . $e->getMessage());
        }

        return $stats;
    }

    public function notificationInbox(array $filters = array(), $limit = 25)
    {
        if (!$this->tableExists('dms_notifications')) {
            return array('items' => array(), 'unread_count' => 0);
        }

        try {
            $builder = $this->dmsDb()->table('dms_notifications')->orderBy('created_at', 'DESC')->limit(max(1, (int) $limit));
            $targetUserId = (int) ($filters['target_user_id'] ?? 0);
            $isAdmin = !empty($filters['is_admin']);

            if ($this->columnExists('dms_notifications', 'target_user_id')) {
                if ($targetUserId > 0 && !$isAdmin) {
                    $builder->where('target_user_id', $targetUserId);
                } elseif ($targetUserId > 0 && $isAdmin) {
                    $builder->groupStart()->where('target_user_id', $targetUserId)->orWhere('target_user_id', null)->groupEnd();
                } elseif ($targetUserId <= 0 && !$isAdmin) {
                    return array('items' => array(), 'unread_count' => 0);
                }
            }
            if (!empty($filters['priority']) && $this->columnExists('dms_notifications', 'priority')) {
                $builder->where('priority', (string) $filters['priority']);
            }
            if (!empty($filters['status']) && $this->columnExists('dms_notifications', 'status')) {
                $builder->where('status', (string) $filters['status']);
            }

            // Topbar: only show unread/active alerts. Settings center can show history.
            $inboxMode = strtolower((string) ($filters['inbox_mode'] ?? ''));
            if ($inboxMode === 'topbar' && $this->columnExists('dms_notifications', 'status')) {
                $builder->whereNotIn('status', array('read', 'dismissed'));
            }

            $rows = $builder->get()->getResultArray();
            $items = array();
            $unread = 0;

            foreach ($rows as $row) {
                $status = strtolower((string) ($row['status'] ?? 'unread'));
                if ($status === 'dismissed') {
                    continue;
                }
                $isRead = ($status === 'read') || ((string) ($row['is_read'] ?? '') === '1');
                if ($inboxMode === 'topbar' && $isRead) {
                    continue;
                }
                $isUnread = !$isRead;
                if ($isUnread) { $unread++; }

                $actionUrl = trim((string) ($row['action_url'] ?? ''));
                if ($actionUrl === '' || $actionUrl === 'dms' || $actionUrl === '/dms') {
                    $typeHint = strtolower((string) ($row['notification_type'] ?? $row['event_key'] ?? ''));
                    if (strpos($typeHint, 'approv') !== false || strpos($typeHint, 'esign') !== false || strpos($typeHint, 'sign') !== false) {
                        $actionUrl = 'dms#approvals';
                    } else {
                        $actionUrl = 'dms#document-library';
                    }
                }

                $items[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'type' => (string) ($row['notification_type'] ?? $row['event_key'] ?? 'info'),
                    'notification_type' => (string) ($row['notification_type'] ?? $row['event_key'] ?? 'info'),
                    'event_key' => (string) ($row['event_key'] ?? ''),
                    'rule_key' => (string) ($row['rule_key'] ?? ''),
                    'title' => (string) ($row['title'] ?? 'DMS notification'),
                    'message' => (string) ($row['message'] ?? ''),
                    'module' => (string) ($row['module_name'] ?? 'DMS'),
                    'module_name' => (string) ($row['module_name'] ?? 'DMS'),
                    'document_id' => (int) ($row['document_id'] ?? 0),
                    'workflow_task_id' => (int) ($row['workflow_task_id'] ?? 0),
                    'action_url' => $actionUrl,
                    'link' => $actionUrl,
                    'priority' => (string) ($row['priority'] ?? 'normal'),
                    'delivery_channel' => (string) ($row['delivery_channel'] ?? 'in_app'),
                    'delivery_status' => (string) ($row['delivery_status'] ?? 'delivered'),
                    'escalation_level' => (int) ($row['escalation_level'] ?? 0),
                    'due_at' => (string) ($row['due_at'] ?? ''),
                    'created_at' => (string) ($row['created_at'] ?? ''),
                    'is_read' => $isRead ? 1 : 0,
                    'unread' => $isUnread,
                );
            }

            return array('items' => $items, 'unread_count' => $unread);
        } catch (\Throwable $e) {
            log_message('error', 'DMS notification inbox failed: ' . $e->getMessage());
            return array('items' => array(), 'unread_count' => 0);
        }
    }

    public function notificationRules()
    {
        if (!$this->tableExists('dms_notification_rules')) { return $this->fallbackNotificationRules(); }
        try {
            $rows = $this->dmsDb()->table('dms_notification_rules')->orderBy('module_name', 'ASC')->orderBy('event_key', 'ASC')->orderBy('rule_name', 'ASC')->get()->getResultArray();
            return !empty($rows) ? $rows : $this->fallbackNotificationRules();
        } catch (\Throwable $e) {
            return $this->fallbackNotificationRules();
        }
    }

    public function notificationTemplates()
    {
        if (!$this->tableExists('dms_notification_templates')) { return array(); }
        try {
            return $this->dmsDb()->table('dms_notification_templates')->orderBy('template_key', 'ASC')->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    public function escalationRules()
    {
        if (!$this->tableExists('dms_escalation_rules')) { return $this->fallbackEscalationRules(); }
        try {
            $rows = $this->dmsDb()->table('dms_escalation_rules')->orderBy('module_name', 'ASC')->orderBy('escalation_level', 'ASC')->orderBy('after_hours', 'ASC')->get()->getResultArray();
            return !empty($rows) ? $rows : $this->fallbackEscalationRules();
        } catch (\Throwable $e) {
            return $this->fallbackEscalationRules();
        }
    }

    public function notificationEvents($limit = 25)
    {
        try {
            if ($this->tableExists('dms_notification_events')) {
                $rows = $this->dmsDb()->table('dms_notification_events')->orderBy('created_at', 'DESC')->limit(max(1, (int) $limit))->get()->getResultArray();
                if (!empty($rows)) { return $rows; }
            }
            return $this->eventsFromNotifications($limit);
        } catch (\Throwable $e) {
            log_message('error', 'DMS notification events failed: ' . $e->getMessage());
            return array();
        }
    }

    public function escalationRuns($limit = 10)
    {
        if (!$this->tableExists('dms_escalation_runs')) { return array(); }
        try {
            return $this->dmsDb()->table('dms_escalation_runs')->orderBy('id', 'DESC')->limit(max(1, (int) $limit))->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    public function channelCatalog()
    {
        $emailStatus = $this->isOptionalEmailEnabled() ? 'optional_enabled' : 'optional_disabled';
        return array(
            array('key' => 'in_app', 'label' => 'In-app notification', 'status' => 'active'),
            array('key' => 'email', 'label' => 'Email queue (optional)', 'status' => $emailStatus),
            array('key' => 'smtp', 'label' => 'SMTP delivery (optional)', 'status' => $emailStatus),
            array('key' => 'sms', 'label' => 'SMS placeholder', 'status' => 'placeholder'),
            array('key' => 'webhook', 'label' => 'ERP webhook placeholder', 'status' => 'placeholder'),
            array('key' => 'digest', 'label' => 'Daily/weekly digest', 'status' => 'active'),
        );
    }

    public function digestPreview(array $filters = array())
    {
        $stats = $this->notificationStats($filters);
        $items = array();
        if ($stats['unread'] > 0) { $items[] = $stats['unread'] . ' unread in-app notifications'; }
        if ($stats['high_priority'] > 0) { $items[] = $stats['high_priority'] . ' high-priority alerts'; }
        if ($stats['queued_delivery'] > 0) { $items[] = $stats['queued_delivery'] . ' queued deliveries'; }
        if ($stats['active_escalations'] > 0) { $items[] = $stats['active_escalations'] . ' active escalation rules'; }
        if (empty($items)) { $items[] = 'No critical notification items right now.'; }
        return array(
            'subject' => 'DMS daily notification digest',
            'summary' => implode(' · ', $items),
            'generated_at' => $this->nowDateTime(),
        );
    }

    public function saveNotificationRule(array $payload, array $ctx = array())
    {
        if (!$this->tableExists('dms_notification_rules')) {
            return array('success' => false, 'message' => 'Run the notification SQL patch before saving notification rules.');
        }

        $ruleKey = trim((string) ($payload['rule_key'] ?? ''));
        if ($ruleKey === '') {
            $ruleKey = 'custom_' . strtolower(substr(sha1(json_encode($payload) . microtime(true)), 0, 10));
        }

        $now = $this->nowDateTime();
        $row = array(
            'rule_key' => $this->safeKey($ruleKey),
            'rule_name' => trim((string) ($payload['rule_name'] ?? 'Custom notification rule')),
            'event_key' => $this->safeKey((string) ($payload['event_key'] ?? 'custom_event')),
            'module_name' => trim((string) ($payload['module_name'] ?? 'DMS')),
            'recipient_type' => trim((string) ($payload['recipient_type'] ?? 'role')),
            'recipient_role_key' => trim((string) ($payload['recipient_role_key'] ?? 'dms_manager')),
            'delivery_channels' => trim((string) ($payload['delivery_channels'] ?? 'in_app')),
            'priority' => trim((string) ($payload['priority'] ?? 'normal')),
            'lead_time_hours' => (int) ($payload['lead_time_hours'] ?? 0),
            'template_key' => trim((string) ($payload['template_key'] ?? 'approval_requested')),
            'is_escalation_enabled' => !empty($payload['is_escalation_enabled']) ? 1 : 0,
            'status' => trim((string) ($payload['status'] ?? 'active')),
            'updated_by' => (int) ($ctx['user_id'] ?? 0),
            'updated_by_name' => (string) ($ctx['name'] ?? 'System'),
            'updated_at' => $now,
        );

        try {
            $existing = $this->dmsDb()->table('dms_notification_rules')->where('rule_key', $row['rule_key'])->get()->getRowArray();
            if (!empty($existing)) {
                $this->dmsDb()->table('dms_notification_rules')->where('id', (int) $existing['id'])->update($this->filterTablePayload('dms_notification_rules', $row));
                $id = (int) $existing['id'];
                $message = 'Notification rule updated.';
            } else {
                $row['created_by'] = (int) ($ctx['user_id'] ?? 0);
                $row['created_by_name'] = (string) ($ctx['name'] ?? 'System');
                $row['created_at'] = $now;
                $this->dmsDb()->table('dms_notification_rules')->insert($this->filterTablePayload('dms_notification_rules', $row));
                $id = (int) $this->dmsDb()->insertID();
                $message = 'Notification rule created.';
            }

            $this->writeNotificationEvent(array(
                'event_key' => 'notification_rule_saved',
                'event_title' => $message . ' ' . $row['rule_name'],
                'event_source' => 'settings',
                'rule_key' => $row['rule_key'],
                'priority' => $row['priority'],
                'delivery_status' => 'logged',
                'target_user_id' => (int) ($ctx['user_id'] ?? 0),
            ));
            $this->writeAudit('notification_rule_saved', $message . ' Rule: ' . $row['rule_name'] . ' for module ' . $row['module_name'], $existing, $row);

            return array('success' => true, 'id' => $id, 'message' => $message);
        } catch (\Throwable $e) {
            log_message('error', 'DMS notification rule save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Notification rule could not be saved: ' . $e->getMessage());
        }
    }

    public function saveEscalationRule(array $payload, array $ctx = array())
    {
        if (!$this->tableExists('dms_escalation_rules')) {
            return array('success' => false, 'message' => 'Run the notification SQL patch before saving escalation rules.');
        }

        $key = trim((string) ($payload['escalation_key'] ?? ''));
        if ($key === '') {
            $key = 'custom_escalation_' . strtolower(substr(sha1(json_encode($payload) . microtime(true)), 0, 10));
        }

        $now = $this->nowDateTime();
        $row = array(
            'escalation_key' => $this->safeKey($key),
            'escalation_name' => trim((string) ($payload['escalation_name'] ?? 'Custom escalation rule')),
            'trigger_event' => $this->safeKey((string) ($payload['trigger_event'] ?? 'workflow_task_overdue')),
            'applies_to' => trim((string) ($payload['applies_to'] ?? 'workflow_task')),
            'module_name' => trim((string) ($payload['module_name'] ?? 'DMS')),
            'after_hours' => (int) ($payload['after_hours'] ?? 24),
            'escalation_level' => (int) ($payload['escalation_level'] ?? 1),
            'escalate_to_type' => trim((string) ($payload['escalate_to_type'] ?? 'role')),
            'escalate_to_role_key' => trim((string) ($payload['escalate_to_role_key'] ?? 'dms_manager')),
            'notify_original_assignee' => !empty($payload['notify_original_assignee']) ? 1 : 0,
            'priority' => trim((string) ($payload['priority'] ?? 'high')),
            'max_escalations' => (int) ($payload['max_escalations'] ?? 3),
            'status' => trim((string) ($payload['status'] ?? 'active')),
            'updated_by' => (int) ($ctx['user_id'] ?? 0),
            'updated_by_name' => (string) ($ctx['name'] ?? 'System'),
            'updated_at' => $now,
        );

        try {
            $existing = $this->dmsDb()->table('dms_escalation_rules')->where('escalation_key', $row['escalation_key'])->get()->getRowArray();
            if (!empty($existing)) {
                $this->dmsDb()->table('dms_escalation_rules')->where('id', (int) $existing['id'])->update($this->filterTablePayload('dms_escalation_rules', $row));
                $id = (int) $existing['id'];
                $message = 'Escalation rule updated.';
            } else {
                $row['created_by'] = (int) ($ctx['user_id'] ?? 0);
                $row['created_by_name'] = (string) ($ctx['name'] ?? 'System');
                $row['created_at'] = $now;
                $this->dmsDb()->table('dms_escalation_rules')->insert($this->filterTablePayload('dms_escalation_rules', $row));
                $id = (int) $this->dmsDb()->insertID();
                $message = 'Escalation rule created.';
            }

            $this->writeNotificationEvent(array(
                'event_key' => 'escalation_rule_saved',
                'event_title' => $message . ' ' . $row['escalation_name'],
                'event_source' => 'settings',
                'escalation_key' => $row['escalation_key'],
                'priority' => $row['priority'],
                'delivery_status' => 'logged',
                'target_user_id' => (int) ($ctx['user_id'] ?? 0),
            ));
            $this->writeAudit('escalation_rule_saved', $message . ' Rule: ' . $row['escalation_name'] . ' for module ' . $row['module_name'], $existing, $row);

            return array('success' => true, 'id' => $id, 'message' => $message);
        } catch (\Throwable $e) {
            log_message('error', 'DMS escalation rule save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Escalation rule could not be saved: ' . $e->getMessage());
        }
    }

    public function sendTestNotification(array $payload, array $ctx = array())
    {
        $title = trim((string) ($payload['title'] ?? 'DMS test notification'));
        $message = trim((string) ($payload['message'] ?? 'Notification center test from Settings.'));
        $targetUserId = (int) ($payload['target_user_id'] ?? $ctx['user_id'] ?? 0);

        $result = $this->insertNotification(array(
            'module_name' => 'DMS',
            'target_user_id' => $targetUserId > 0 ? $targetUserId : null,
            'notification_type' => 'test_notification',
            'event_key' => 'test_notification',
            'title' => $title,
            'message' => $message,
            'action_url' => 'dms#settings',
            'priority' => (string) ($payload['priority'] ?? 'normal'),
            'status' => 'unread',
            'delivery_channel' => 'in_app',
            'delivery_status' => 'delivered',
        ));

        if (empty($result['success'])) { return $result; }

        $this->writeAudit('test_notification_sent', 'Test notification sent from Settings.', null, array('notification_id' => $result['id'] ?? 0));
        return array('success' => true, 'id' => (int) ($result['id'] ?? 0), 'message' => 'Test notification sent.');
    }

    public function processEscalations(array $ctx = array(), $runType = 'manual')
    {
        $runNo = 'DMS-ESC-' . date('Ymd-His') . '-' . strtoupper(substr(sha1(microtime(true)), 0, 5));
        $checked = 0;
        $created = 0;
        $errors = 0;

        try {
            $rules = $this->escalationRules();
            foreach ($rules as $rule) {
                if (strtolower((string) ($rule['status'] ?? 'active')) !== 'active') { continue; }
                $appliesTo = (string) ($rule['applies_to'] ?? '');
                if ($appliesTo === 'document_expiry') {
                    $result = $this->processDocumentExpiryEscalation($rule, $runNo);
                } elseif ($appliesTo === 'module_exchange' || $appliesTo === 'module_handoff') {
                    $result = $this->processModuleExchangeEscalation($rule, $runNo);
                } else {
                    $result = $this->processWorkflowTaskEscalation($rule, $runNo);
                }
                $checked += (int) ($result['checked'] ?? 0);
                $created += (int) ($result['notifications'] ?? 0);
                $errors += (int) ($result['errors'] ?? 0);
            }

            if ($this->tableExists('dms_escalation_runs')) {
                $row = array(
                    'run_no' => $runNo,
                    'run_type' => (string) $runType,
                    'checked_count' => $checked,
                    'escalated_count' => $created,
                    'notification_count' => $created,
                    'error_count' => $errors,
                    'status' => $errors > 0 ? 'completed_with_errors' : 'completed',
                    'started_at' => $this->nowDateTime(),
                    'completed_at' => $this->nowDateTime(),
                    'created_by' => (int) ($ctx['user_id'] ?? 0),
                    'created_by_name' => (string) ($ctx['name'] ?? 'System'),
                    'created_at' => $this->nowDateTime(),
                );
                $this->dmsDb()->table('dms_escalation_runs')->insert($this->filterTablePayload('dms_escalation_runs', $row));
            }

            $this->writeNotificationEvent(array(
                'event_key' => 'escalation_run_completed',
                'event_title' => 'Escalation run completed. Checked ' . $checked . ', created ' . $created . '.',
                'event_source' => $runNo,
                'priority' => $errors > 0 ? 'high' : 'normal',
                'delivery_status' => 'logged',
                'target_user_id' => (int) ($ctx['user_id'] ?? 0),
            ));
            $this->writeAudit('notification_escalation_run', 'Notification escalation run completed. Checked: ' . $checked . ', notifications: ' . $created, null, array('run_no' => $runNo));

            return array('success' => true, 'run_no' => $runNo, 'checked_count' => $checked, 'escalated_count' => $created, 'notification_count' => $created, 'error_count' => $errors);
        } catch (\Throwable $e) {
            log_message('error', 'DMS escalation run failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Escalation run failed: ' . $e->getMessage());
        }
    }

    private function processDocumentExpiryEscalation(array $rule, $runNo)
    {
        $result = array('checked' => 0, 'notifications' => 0, 'errors' => 0);
        if (!$this->tableExists('dms_documents')) { return $result; }
        if (!$this->columnExists('dms_documents', 'expiry_date')) { return $result; }
        try {
            $days = max(1, (int) ceil(((int) ($rule['after_hours'] ?? 0)) / 24));
            $deadline = date('Y-m-d', strtotime('+' . $days . ' days'));
            $rows = $this->dmsDb()->table('dms_documents')
                ->where('expiry_date IS NOT NULL', null, false)
                ->where('expiry_date <=', $deadline)
                ->whereNotIn('status', array('Deleted', 'Trashed', 'Archived'))
                ->limit(25)
                ->get()->getResultArray();
            foreach ($rows as $doc) {
                $result['checked']++;
                $docId = (int) ($doc['id'] ?? 0);
                if ($this->alreadyLogged('document_expiry_critical', 'expiry_' . $docId, 1)) { continue; }
                $notice = $this->insertNotification(array(
                    'module_name' => (string) ($doc['module_name'] ?? 'DMS'),
                    'document_id' => $docId,
                    'notification_type' => 'document_expiry_critical',
                    'event_key' => 'document_expiry_critical',
                    'title' => 'Document expiry needs attention',
                    'message' => (string) ($doc['document_title'] ?? $doc['title'] ?? 'Document') . ' is near expiry.',
                    'action_url' => 'dms#expiry-retention',
                    'priority' => (string) ($rule['priority'] ?? 'critical'),
                    'recipient_role_key' => (string) ($rule['escalate_to_role_key'] ?? 'dms_admin'),
                    'delivery_channel' => 'in_app',
                    'delivery_status' => 'delivered',
                    'escalation_level' => (int) ($rule['escalation_level'] ?? 1),
                    'event_source' => $runNo,
                ));
                if (!empty($notice['success'])) { $result['notifications']++; }
            }
        } catch (\Throwable $e) {
            $result['errors']++;
            log_message('error', 'DMS expiry escalation failed: ' . $e->getMessage());
        }
        return $result;
    }

    private function processWorkflowTaskEscalation(array $rule, $runNo)
    {
        $result = array('checked' => 0, 'notifications' => 0, 'errors' => 0);
        if (!$this->tableExists('dms_workflow_tasks')) { return $result; }
        try {
            $hours = max(1, (int) ($rule['after_hours'] ?? 24));
            $deadline = date('Y-m-d H:i:s', strtotime('-' . $hours . ' hours'));
            $rows = $this->dmsDb()->table('dms_workflow_tasks')
                ->whereIn('status', array('pending', 'Pending', 'in_review', 'In Review'))
                ->where('created_at <=', $deadline)
                ->limit(25)
                ->get()->getResultArray();
            foreach ($rows as $task) {
                $result['checked']++;
                $taskId = (int) ($task['id'] ?? 0);
                if ($this->alreadyLogged('workflow_task_overdue', 'task_' . $taskId, (int) ($rule['escalation_level'] ?? 1))) { continue; }
                $notice = $this->insertNotification(array(
                    'module_name' => (string) ($rule['module_name'] ?? 'DMS'),
                    'document_id' => (int) ($task['document_id'] ?? 0),
                    'workflow_task_id' => $taskId,
                    'notification_type' => 'workflow_task_overdue',
                    'event_key' => 'workflow_task_overdue',
                    'title' => 'Approval pending escalation',
                    'message' => 'A DMS approval task has been pending for more than ' . $hours . ' hours.',
                    'action_url' => 'dms#approvals',
                    'priority' => (string) ($rule['priority'] ?? 'high'),
                    'recipient_role_key' => (string) ($rule['escalate_to_role_key'] ?? 'dms_manager'),
                    'delivery_channel' => 'in_app',
                    'delivery_status' => 'delivered',
                    'escalation_level' => (int) ($rule['escalation_level'] ?? 1),
                    'event_source' => $runNo,
                ));
                if (!empty($notice['success'])) { $result['notifications']++; }
            }
        } catch (\Throwable $e) {
            $result['errors']++;
            log_message('error', 'DMS workflow escalation failed: ' . $e->getMessage());
        }
        return $result;
    }

    private function processModuleExchangeEscalation(array $rule, $runNo)
    {
        $result = array('checked' => 0, 'notifications' => 0, 'errors' => 0);
        if (!$this->tableExists('dms_module_document_exchange')) { return $result; }
        try {
            $hours = max(1, (int) ($rule['after_hours'] ?? 24));
            $deadline = date('Y-m-d H:i:s', strtotime('-' . $hours . ' hours'));
            $builder = $this->dmsDb()->table('dms_module_document_exchange')->where('created_at <=', $deadline)->limit(25);
            if ($this->columnExists('dms_module_document_exchange', 'transfer_status')) {
                $builder->whereIn('transfer_status', array('registered', 'pending', 'sent', 'waiting'));
            }
            $rows = $builder->get()->getResultArray();
            foreach ($rows as $exchange) {
                $result['checked']++;
                $exchangeId = (int) ($exchange['id'] ?? 0);
                if ($this->alreadyLogged('module_exchange_pending', 'exchange_' . $exchangeId, (int) ($rule['escalation_level'] ?? 1))) { continue; }
                $title = 'Module document handoff pending';
                $source = (string) ($exchange['source_module'] ?? 'Module');
                $target = (string) ($exchange['target_module'] ?? 'Module');
                $notice = $this->insertNotification(array(
                    'module_name' => 'DMS',
                    'document_id' => (int) ($exchange['document_id'] ?? 0),
                    'notification_type' => 'module_exchange_pending',
                    'event_key' => 'module_exchange_pending',
                    'title' => $title,
                    'message' => $source . ' to ' . $target . ' document handoff is still pending.',
                    'action_url' => 'dms#shared-documents',
                    'priority' => (string) ($rule['priority'] ?? 'high'),
                    'recipient_role_key' => (string) ($rule['escalate_to_role_key'] ?? 'dms_admin'),
                    'delivery_channel' => 'in_app',
                    'delivery_status' => 'delivered',
                    'escalation_level' => (int) ($rule['escalation_level'] ?? 1),
                    'event_source' => $runNo,
                ));
                if (!empty($notice['success'])) { $result['notifications']++; }
            }
        } catch (\Throwable $e) {
            $result['errors']++;
            log_message('DMS module exchange escalation failed: ' . $e->getMessage());
        }
        return $result;
    }

    private function insertNotification(array $data)
    {
        if (!$this->tableExists('dms_notifications')) {
            return array('success' => false, 'message' => 'dms_notifications table is missing. Run the notification sync SQL patch.');
        }

        try {
            $now = $this->nowDateTime();
            $row = array(
                'brand_id' => (int) ($data['brand_id'] ?? 0),
                'branch_id' => (int) ($data['branch_id'] ?? 0),
                'module_name' => (string) ($data['module_name'] ?? 'DMS'),
                'target_user_id' => isset($data['target_user_id']) && (int) $data['target_user_id'] > 0 ? (int) $data['target_user_id'] : null,
                'document_id' => isset($data['document_id']) && (int) $data['document_id'] > 0 ? (int) $data['document_id'] : null,
                'notification_type' => (string) ($data['notification_type'] ?? 'info'),
                'event_key' => (string) ($data['event_key'] ?? $data['notification_type'] ?? 'notification'),
                'title' => (string) ($data['title'] ?? 'DMS notification'),
                'message' => (string) ($data['message'] ?? ''),
                'action_url' => (string) ($data['action_url'] ?? 'dms#document-library'),
                'priority' => (string) ($data['priority'] ?? 'normal'),
                'status' => (string) ($data['status'] ?? 'unread'),
                'delivery_channel' => (string) ($data['delivery_channel'] ?? 'in_app'),
                'delivery_status' => (string) ($data['delivery_status'] ?? 'delivered'),
                'created_at' => $now,
                'updated_at' => $now,
            );
            foreach (array('rule_key','recipient_type','recipient_role_key','recipient_email','workflow_task_id','escalation_level','due_at','sent_at','failed_reason','read_at') as $col) {
                if (array_key_exists($col, $data)) { $row[$col] = $data[$col]; }
            }
            $this->dmsDb()->table('dms_notifications')->insert($this->filterTablePayload('dms_notifications', $row));
            $id = (int) $this->dmsDb()->insertID();

            $this->writeNotificationEvent(array(
                'event_key' => (string) ($row['event_key'] ?? $row['notification_type']),
                'event_title' => (string) $row['title'],
                'event_source' => (string) ($data['event_source'] ?? 'notification'),
                'rule_key' => (string) ($row['rule_key'] ?? ''),
                'document_id' => (int) ($row['document_id'] ?? 0),
                'workflow_task_id' => (int) ($row['workflow_task_id'] ?? 0),
                'notification_id' => $id,
                'target_user_id' => (int) ($row['target_user_id'] ?? 0),
                'target_role_key' => (string) ($row['recipient_role_key'] ?? ''),
                'priority' => (string) $row['priority'],
                'delivery_channel' => (string) $row['delivery_channel'],
                'delivery_status' => (string) $row['delivery_status'],
                'event_payload_json' => json_encode($data),
            ));

            return array('success' => true, 'id' => $id);
        } catch (\Throwable $e) {
            log_message('error', 'DMS notification insert failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Notification could not be created: ' . $e->getMessage());
        }
    }

    private function writeNotificationEvent(array $data)
    {
        if (!$this->tableExists('dms_notification_events')) { return false; }
        try {
            $row = array(
                'event_key' => (string) ($data['event_key'] ?? 'notification'),
                'event_title' => (string) ($data['event_title'] ?? 'Notification event'),
                'event_source' => (string) ($data['event_source'] ?? 'system'),
                'rule_key' => !empty($data['rule_key']) ? (string) $data['rule_key'] : null,
                'escalation_key' => !empty($data['escalation_key']) ? (string) $data['escalation_key'] : null,
                'document_id' => isset($data['document_id']) && (int) $data['document_id'] > 0 ? (int) $data['document_id'] : null,
                'workflow_instance_id' => isset($data['workflow_instance_id']) && (int) $data['workflow_instance_id'] > 0 ? (int) $data['workflow_instance_id'] : null,
                'workflow_task_id' => isset($data['workflow_task_id']) && (int) $data['workflow_task_id'] > 0 ? (int) $data['workflow_task_id'] : null,
                'notification_id' => isset($data['notification_id']) && (int) $data['notification_id'] > 0 ? (int) $data['notification_id'] : null,
                'target_user_id' => isset($data['target_user_id']) && (int) $data['target_user_id'] > 0 ? (int) $data['target_user_id'] : null,
                'target_role_key' => !empty($data['target_role_key']) ? (string) $data['target_role_key'] : null,
                'priority' => (string) ($data['priority'] ?? 'normal'),
                'delivery_channel' => (string) ($data['delivery_channel'] ?? 'in_app'),
                'delivery_status' => (string) ($data['delivery_status'] ?? 'logged'),
                'event_payload_json' => (string) ($data['event_payload_json'] ?? json_encode($data)),
                'created_at' => $this->nowDateTime(),
            );
            $this->dmsDb()->table('dms_notification_events')->insert($this->filterTablePayload('dms_notification_events', $row));
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'DMS notification event log failed: ' . $e->getMessage());
            return false;
        }
    }

    private function syncNotificationEventsFromInbox()
    {
        if (!$this->tableExists('dms_notifications') || !$this->tableExists('dms_notification_events')) { return; }
        try {
            $rows = $this->dmsDb()->table('dms_notifications')->orderBy('created_at', 'DESC')->limit(50)->get()->getResultArray();
            foreach ($rows as $n) {
                $id = (int) ($n['id'] ?? 0);
                if ($id <= 0) { continue; }
                $exists = $this->dmsDb()->table('dms_notification_events')->where('notification_id', $id)->countAllResults();
                if ((int) $exists > 0) { continue; }
                $this->writeNotificationEvent(array(
                    'event_key' => (string) ($n['event_key'] ?? $n['notification_type'] ?? 'notification'),
                    'event_title' => (string) ($n['title'] ?? 'Notification'),
                    'event_source' => 'notification_sync',
                    'rule_key' => (string) ($n['rule_key'] ?? ''),
                    'document_id' => (int) ($n['document_id'] ?? 0),
                    'workflow_task_id' => (int) ($n['workflow_task_id'] ?? 0),
                    'notification_id' => $id,
                    'target_user_id' => (int) ($n['target_user_id'] ?? 0),
                    'target_role_key' => (string) ($n['recipient_role_key'] ?? ''),
                    'priority' => (string) ($n['priority'] ?? 'normal'),
                    'delivery_channel' => (string) ($n['delivery_channel'] ?? 'in_app'),
                    'delivery_status' => (string) ($n['delivery_status'] ?? 'delivered'),
                    'event_payload_json' => json_encode($n),
                ));
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS notification event sync failed: ' . $e->getMessage());
        }
    }

    private function eventsFromNotifications($limit = 25)
    {
        if (!$this->tableExists('dms_notifications')) { return array(); }
        try {
            $rows = $this->dmsDb()->table('dms_notifications')->orderBy('created_at', 'DESC')->limit(max(1, (int) $limit))->get()->getResultArray();
            $events = array();
            foreach ($rows as $n) {
                $events[] = array(
                    'id' => (int) ($n['id'] ?? 0),
                    'event_key' => (string) ($n['event_key'] ?? $n['notification_type'] ?? 'notification'),
                    'event_title' => (string) ($n['title'] ?? 'Notification'),
                    'event_source' => 'notification_inbox',
                    'rule_key' => (string) ($n['rule_key'] ?? ''),
                    'document_id' => (int) ($n['document_id'] ?? 0),
                    'workflow_task_id' => (int) ($n['workflow_task_id'] ?? 0),
                    'notification_id' => (int) ($n['id'] ?? 0),
                    'target_user_id' => (int) ($n['target_user_id'] ?? 0),
                    'priority' => (string) ($n['priority'] ?? 'normal'),
                    'delivery_channel' => (string) ($n['delivery_channel'] ?? 'in_app'),
                    'delivery_status' => (string) ($n['delivery_status'] ?? 'delivered'),
                    'created_at' => (string) ($n['created_at'] ?? ''),
                );
            }
            return $events;
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function alreadyLogged($eventKey, $sourceKey, $level)
    {
        if (!$this->tableExists('dms_notification_events')) { return false; }
        try {
            $builder = $this->dmsDb()->table('dms_notification_events')
                ->where('event_key', (string) $eventKey)
                ->where('event_source', (string) $sourceKey)
                ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-1 day')));
            if ($this->columnExists('dms_notification_events', 'event_payload_json')) {
                $builder->like('event_payload_json', '"escalation_level":' . (int) $level);
            }
            return (int) $builder->countAllResults() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function writeAudit($action, $description, $old = null, $new = null)
    {
        try {
            if (method_exists($this, 'writeAuditLog')) {
                $this->writeAuditLog(array(
                    'action' => (string) $action,
                    'description' => (string) $description,
                    'module_name' => 'DMS Settings',
                    'severity' => 'info',
                    'status' => 'Success',
                    'old_value_json' => $old,
                    'new_value_json' => $new,
                ));
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS notification audit failed: ' . $e->getMessage());
        }
    }

    private function filterTablePayload($table, array $payload)
    {
        $filtered = array();
        foreach ($payload as $key => $value) {
            if ($this->columnExists($table, $key)) {
                $filtered[$key] = $value;
            }
        }
        return $filtered;
    }

    private function fallbackNotificationRules()
    {
        $now = $this->nowDateTime();
        return array(
            array('rule_key' => 'approval_requested_in_app', 'rule_name' => 'Approval request in-app notification', 'event_key' => 'approval_requested', 'module_name' => 'DMS', 'recipient_type' => 'assignee', 'recipient_role_key' => 'approver', 'delivery_channels' => 'in_app', 'priority' => 'normal', 'lead_time_hours' => 0, 'template_key' => 'approval_requested', 'is_escalation_enabled' => 1, 'status' => 'active', 'created_at' => $now),
            array('rule_key' => 'document_expiry_30_days', 'rule_name' => '30-day document expiry reminder', 'event_key' => 'document_expiring', 'module_name' => 'Company', 'recipient_type' => 'owner', 'recipient_role_key' => 'dms_manager', 'delivery_channels' => 'in_app', 'priority' => 'high', 'lead_time_hours' => 720, 'template_key' => 'document_expiry', 'is_escalation_enabled' => 1, 'status' => 'active', 'created_at' => $now),
            array('rule_key' => 'restricted_access_denied_alert', 'rule_name' => 'Restricted access denied alert', 'event_key' => 'restricted_access_denied', 'module_name' => 'DMS', 'recipient_type' => 'dms_admin', 'recipient_role_key' => 'dms_admin', 'delivery_channels' => 'in_app', 'priority' => 'critical', 'lead_time_hours' => 0, 'template_key' => 'restricted_access_denied', 'is_escalation_enabled' => 0, 'status' => 'active', 'created_at' => $now),
            array('rule_key' => 'module_exchange_pending', 'rule_name' => 'Module document handoff pending', 'event_key' => 'module_exchange_pending', 'module_name' => 'DMS', 'recipient_type' => 'dms_admin', 'recipient_role_key' => 'dms_admin', 'delivery_channels' => 'in_app', 'priority' => 'high', 'lead_time_hours' => 24, 'template_key' => 'module_exchange_pending', 'is_escalation_enabled' => 1, 'status' => 'active', 'created_at' => $now),
        );
    }

    private function fallbackEscalationRules()
    {
        $now = $this->nowDateTime();
        return array(
            array('escalation_key' => 'expiry_7_days_dms_admin', 'escalation_name' => 'Expiry inside 7 days - DMS Admin', 'trigger_event' => 'document_expiry_critical', 'applies_to' => 'document_expiry', 'module_name' => 'Company', 'after_hours' => 0, 'escalation_level' => 1, 'escalate_to_type' => 'role', 'escalate_to_role_key' => 'dms_admin', 'notify_original_assignee' => 1, 'priority' => 'critical', 'max_escalations' => 3, 'status' => 'active', 'created_at' => $now),
            array('escalation_key' => 'approval_pending_24h_manager', 'escalation_name' => 'Approval pending for 24 hours - Manager', 'trigger_event' => 'workflow_task_overdue', 'applies_to' => 'workflow_task', 'module_name' => 'DMS', 'after_hours' => 24, 'escalation_level' => 1, 'escalate_to_type' => 'role', 'escalate_to_role_key' => 'dms_manager', 'notify_original_assignee' => 1, 'priority' => 'high', 'max_escalations' => 3, 'status' => 'active', 'created_at' => $now),
            array('escalation_key' => 'approval_pending_48h_admin', 'escalation_name' => 'Approval pending for 48 hours - DMS Admin', 'trigger_event' => 'workflow_task_overdue', 'applies_to' => 'workflow_task', 'module_name' => 'DMS', 'after_hours' => 48, 'escalation_level' => 2, 'escalate_to_type' => 'role', 'escalate_to_role_key' => 'dms_admin', 'notify_original_assignee' => 1, 'priority' => 'critical', 'max_escalations' => 3, 'status' => 'active', 'created_at' => $now),
            array('escalation_key' => 'module_exchange_pending_24h_admin', 'escalation_name' => 'Module exchange pending for 24 hours - DMS Admin', 'trigger_event' => 'module_exchange_pending', 'applies_to' => 'module_exchange', 'module_name' => 'DMS', 'after_hours' => 24, 'escalation_level' => 1, 'escalate_to_type' => 'role', 'escalate_to_role_key' => 'dms_admin', 'notify_original_assignee' => 1, 'priority' => 'high', 'max_escalations' => 3, 'status' => 'active', 'created_at' => $now),
        );
    }


    private function isOptionalEmailEnabled()
    {
        if (!$this->tableExists('dms_smtp_profiles')) { return false; }
        try {
            $row = $this->dmsDb()->table('dms_smtp_profiles')
                ->where('is_default', 1)
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();
            if (empty($row)) {
                $row = $this->dmsDb()->table('dms_smtp_profiles')->orderBy('id', 'ASC')->get()->getRowArray();
            }
            if (empty($row)) { return false; }
            if ($this->columnExists('dms_smtp_profiles', 'is_email_enabled')) {
                return (int) ($row['is_email_enabled'] ?? 0) === 1 && strtolower((string) ($row['status'] ?? 'disabled')) === 'active';
            }
            return strtolower((string) ($row['status'] ?? 'disabled')) === 'active';
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function columnExists($table, $column)
    {
        try {
            return $this->tableExists($table) && $this->dmsDb()->fieldExists((string) $column, (string) $table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function safeKey($value)
    {
        $key = strtolower(trim((string) $value));
        $key = preg_replace('/[^a-z0-9_\.\-]+/', '_', $key);
        return trim($key, '_') ?: 'custom_key';
    }
}
