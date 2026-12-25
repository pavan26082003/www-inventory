<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AmsNotificationModel;

class NotificationsController extends AssetManagementBaseController
{
    public function index()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $limit = (int) ($this->request->getGet('limit') ?? 20);
            return $this->ok((new AmsNotificationModel())->feed($this->moduleUser, $limit));
        });
    }

    public function markRead()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $payload = $this->payload();
            return $this->ok((new AmsNotificationModel())->markRead($this->moduleUser, $payload['key'] ?? ''), 'Notification marked as read.');
        });
    }

    public function markAllRead()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            return $this->ok((new AmsNotificationModel())->markAllRead($this->moduleUser), 'All notifications marked as read.');
        });
    }
}
