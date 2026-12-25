<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Models\Sales\SalesEntityService;

class SalesNotificationsApiController extends SalesBaseController
{
    protected function service(): SalesEntityService
    {
        return new SalesEntityService();
    }

    public function list()
    {
        try {
            return $this->salesJsonSuccess($this->service()->listNotifications());
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function markRead()
    {
        try {
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost();
            }
            $id = isset($payload['id']) ? (int) $payload['id'] : (isset($payload['notification_id']) ? (int) $payload['notification_id'] : 0);
            return $this->salesJsonSuccess($this->service()->markNotificationRead($id, false), 'Notification marked read.');
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function markAllRead()
    {
        try {
            return $this->salesJsonSuccess($this->service()->markNotificationRead(null, true), 'All notifications marked read.');
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }
}
