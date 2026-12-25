<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsNotificationModel;

/** DMS notification and escalation center endpoints. */
class NotificationsController extends DmsBaseController
{
    private function notificationModel()
    {
        return new DmsNotificationModel();
    }

    private function requireNotificationAdmin($actionLabel)
    {
        $ctx = $this->userContext();
        $role = strtolower((string) ($ctx['role'] ?? ''));
        if ($this->isDmsAdminRole($role)) {
            return null;
        }
        $this->logAccessDenied((string) $actionLabel, 0, $ctx);
        return $this->jsonError('Only Admin / DMS Admin can manage notification and escalation settings.', 403);
    }

    /** Topbar notification icon + dropdown. Must always use the same inbox as Settings -> Notifications. */
    public function index()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.notifications.view', 'notifications_view');
            if ($denied !== null) { return $denied; }
            $ctx = $this->userContext();
            $filters = array(
                'target_user_id' => (int) ($ctx['user_id'] ?? 0),
                'is_admin' => (!empty($ctx['is_admin']) || $this->isDmsAdminRole((string) ($ctx['role_key'] ?? ''))) ? 1 : 0,
                // Topbar inbox: only active alerts (hide read/dismissed).
                'inbox_mode' => 'topbar',
            );
            return $this->jsonSuccess($this->notificationModel()->notificationInbox($filters, 20), 200, 'Notifications loaded.');
        });
    }

    /** Settings -> Notifications data source. */
    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.notifications.view', 'notifications_center_view');
            if ($denied !== null) { return $denied; }
            $ctx = $this->userContext();
            $filters = array(
                'target_user_id' => (int) ($ctx['user_id'] ?? 0),
                'is_admin' => (!empty($ctx['is_admin']) || $this->isDmsAdminRole((string) ($ctx['role_key'] ?? ''))) ? 1 : 0,
            );
            return $this->jsonSuccess($this->notificationModel()->centerData($filters), 200, 'Notification center loaded.');
        });
    }

    public function rules()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.settings.view', 'notification_rules_view');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess(array('items' => $this->notificationModel()->notificationRules()), 200, 'Notification rules loaded.');
        });
    }

    public function escalationRules()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.settings.view', 'notification_escalations_view');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess(array('items' => $this->notificationModel()->escalationRules()), 200, 'Escalation rules loaded.');
        });
    }

    public function events()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.settings.view', 'notification_events_view');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess(array('items' => $this->notificationModel()->notificationEvents(50)), 200, 'Notification events loaded.');
        });
    }

    public function digestPreview()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.notifications.view', 'notifications_digest_view');
            if ($denied !== null) { return $denied; }
            $ctx = $this->userContext();
            return $this->jsonSuccess($this->notificationModel()->digestPreview(array('target_user_id' => (int) ($ctx['user_id'] ?? 0))), 200, 'Digest preview loaded.');
        });
    }

    public function saveRule()
    {
        return $this->safeJson(function () {
            $guard = $this->requireNotificationAdmin('Manage notification rules');
            if ($guard) { return $guard; }
            $result = $this->notificationModel()->saveNotificationRule($this->collectPayload(), $this->userContext());
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Notification rule could not be saved.'), 400);
            }
            return $this->jsonSuccess($result, 200, (string) ($result['message'] ?? 'Notification rule saved.'));
        });
    }

    public function saveEscalationRule()
    {
        return $this->safeJson(function () {
            $guard = $this->requireNotificationAdmin('Manage escalation rules');
            if ($guard) { return $guard; }
            $result = $this->notificationModel()->saveEscalationRule($this->collectPayload(), $this->userContext());
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Escalation rule could not be saved.'), 400);
            }
            return $this->jsonSuccess($result, 200, (string) ($result['message'] ?? 'Escalation rule saved.'));
        });
    }

    public function sendTest()
    {
        return $this->safeJson(function () {
            $guard = $this->requireNotificationAdmin('Send test notification');
            if ($guard) { return $guard; }
            $result = $this->notificationModel()->sendTestNotification($this->collectPayload(), $this->userContext());
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Test notification failed.'), 400);
            }
            return $this->jsonSuccess($result, 200, 'Test notification sent.');
        });
    }

    public function processEscalations()
    {
        return $this->safeJson(function () {
            $guard = $this->requireNotificationAdmin('Run notification escalations');
            if ($guard) { return $guard; }
            $payload = $this->collectPayload();
            $result = $this->notificationModel()->processEscalations($this->userContext(), (string) ($payload['run_type'] ?? 'manual'));
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Escalation run failed.'), 400);
            }
            return $this->jsonSuccess($result, 200, 'Escalation run completed.');
        });
    }

    public function markRead()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.notifications.view', 'notifications_mark_read');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPayload();
            return $this->jsonSuccess($this->markNotificationRead((int) ($payload['id'] ?? 0)), 200, 'Notification marked read.');
        });
    }

    public function markAllRead()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.notifications.view', 'notifications_mark_all_read');
            if ($denied !== null) { return $denied; }
            $ctx = $this->userContext();
            return $this->jsonSuccess($this->markAllNotificationsRead((int) ($ctx['user_id'] ?? 0)), 200, 'All notifications marked read.');
        });
    }

    public function dismiss()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.notifications.view', 'notifications_dismiss');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPayload();
            return $this->jsonSuccess($this->dismissNotification((int) ($payload['id'] ?? 0)), 200, 'Notification dismissed.');
        });
    }
}
