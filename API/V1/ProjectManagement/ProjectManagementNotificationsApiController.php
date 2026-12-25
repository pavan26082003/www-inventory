<?php

namespace Api\V1\ProjectManagement;

use App\Controllers\ProjectManagement\ProjectManagementBaseController;
use App\Models\ProjectManagement\ProjectManagementNotificationModel;

class ProjectManagementNotificationsApiController extends ProjectManagementBaseController
{
    /** @var ProjectManagementNotificationModel|null */
    protected $notificationModel = null;

    public function summary()
    {
        return $this->withNotifications(function (ProjectManagementNotificationModel $model, array $context) {
            return $this->projectManagementJsonSuccess($model->getSummary($context, 6), 'PMS notification summary loaded.');
        });
    }

    public function inbox()
    {
        return $this->withNotifications(function (ProjectManagementNotificationModel $model, array $context) {
            $filters = array(
                'category' => trim((string) $this->request->getGet('category')),
                'unread_only' => (int) $this->request->getGet('unread_only') > 0 ? 1 : 0,
                'page' => max(1, (int) $this->request->getGet('page')),
                'limit' => max(10, (int) $this->request->getGet('limit')),
            );
            return $this->projectManagementJsonSuccess($model->getInbox($context, $filters), 'PMS Inbox loaded.');
        });
    }

    public function markRead($notificationId = null)
    {
        return $this->withNotifications(function (ProjectManagementNotificationModel $model, array $context) use ($notificationId) {
            $id = is_numeric($notificationId) ? (int) $notificationId : 0;
            if ($id <= 0) return $this->projectManagementJsonError('Notification id is required.', 400);
            return $this->resultResponse($model->markRead($context, $id));
        });
    }

    public function markAllRead()
    {
        return $this->withNotifications(function (ProjectManagementNotificationModel $model, array $context) {
            $json = $this->request ? $this->request->getJSON(true) : null;
            $post = $this->request ? $this->request->getPost() : array();
            $input = is_array($json) && !empty($json) ? $json : (is_array($post) ? $post : array());
            return $this->resultResponse($model->markAllRead($context, (string) ($input['category'] ?? 'all')));
        });
    }

    private function withNotifications(callable $callback)
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) return $loginError;
        try {
            return $callback($this->modelService(), $this->getProjectManagementContext());
        } catch (\RuntimeException $e) {
            return $this->projectManagementRuntimeExceptionResponse(
                $e,
                'PMS notification database request failed. Verify the current incremental Notifications patch and application logs.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'PMS Notifications API failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to load PMS notifications.', 500, (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? array('error'=>$e->getMessage()) : array());
        }
    }

    private function resultResponse(array $result)
    {
        return $this->projectManagementResultResponse($result);
    }

    private function modelService(): ProjectManagementNotificationModel
    {
        if ($this->notificationModel instanceof ProjectManagementNotificationModel) return $this->notificationModel;
        $this->notificationModel = new ProjectManagementNotificationModel();
        return $this->notificationModel;
    }
}
