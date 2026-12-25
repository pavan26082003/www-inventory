<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementNotificationModel;
use App\Models\Procurement\ProcurementSettingsModel;

class ProcurementNotificationController extends ProcurementBaseController
{
    public function feed()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $user = $this->loadProcurementUser();
        $settingsModel = new ProcurementSettingsModel();
        $brandId = $settingsModel->brandId($user);
        $settings = $settingsModel->settings($brandId);
        $model = new ProcurementNotificationModel();
        $model->syncIncomingNotifications($brandId);

        return $this->jsonResult(array(
            'success' => true,
            'data' => array(
                'enabled' => (int)($settings['notification_app_enabled'] ?? 1) === 1,
                'sound_enabled' => (int)($settings['notification_sound_enabled'] ?? 0) === 1,
                'unread_count' => $model->unreadCount($brandId),
                'items' => $model->feed($brandId, 5)
            )
        ));
    }

    public function markRead($notificationId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $user = $this->loadProcurementUser();
        $brandId = (new ProcurementSettingsModel())->brandId($user);
        $model = new ProcurementNotificationModel();
        $model->markRead($brandId, (int)$notificationId);

        return $this->jsonResult(array(
            'success' => true,
            'data' => array('unread_count' => $model->unreadCount($brandId))
        ));
    }

    public function markAllRead()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $user = $this->loadProcurementUser();
        $brandId = (new ProcurementSettingsModel())->brandId($user);
        $model = new ProcurementNotificationModel();
        $model->markAllRead($brandId);

        return $this->jsonResult(array(
            'success' => true,
            'data' => array('unread_count' => 0)
        ));
    }
}
