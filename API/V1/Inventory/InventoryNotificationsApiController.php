<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryNotificationsModel;

/**
 * InventoryNotificationsApiController
 *
 * Request-aware notifications for the Inventory navbar bell.
 * PHP 7.4.33 compatible.
 */
class InventoryNotificationsApiController extends InventoryBaseController
{
    protected function requireInventoryAccess()
    {
        $context = $this->getInventoryContext();

        if (empty($context['user_id'])) {
            return $this->inventoryJsonError('Inventory access requires a valid user context.', 403);
        }

        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('You do not have access to Inventory.', 403);
        }

        return null;
    }

    protected function model()
    {
        return new InventoryNotificationsModel();
    }

    protected function payload()
    {
        $json = $this->request->getJSON(true);

        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    public function list()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $filters = array(
                'limit' => $this->request->getGet('limit'),
            );

            return $this->inventoryJsonSuccess($this->model()->getNavbarNotifications($this->getInventoryContext(), $filters), 'Notifications loaded.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function markRead()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $payload = $this->payload();
            $notificationId = (int) ($payload['notification_id'] ?? ($payload['id'] ?? 0));

            return $this->inventoryJsonSuccess($this->model()->markRead($this->getInventoryContext(), $notificationId), 'Notification marked as read.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function markAllRead()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->markAllRead($this->getInventoryContext()), 'Notifications marked as read.');
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }
}
