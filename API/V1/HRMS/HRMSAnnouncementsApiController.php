<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;

use App\Models\HRMS\HRMSAnnouncementModel;

/**
 * HRMS Announcement API Controller
 *
 * Routes:
 * GET  /hrms/announcements/init
 * GET  /hrms/announcements/list
 * GET  /hrms/announcements/counts
 * GET  /hrms/announcements/scope-data
 * POST /hrms/announcements/create
 * POST /hrms/announcements/mark-read
 *
 * PHP 7.4 compatible.
 */
class HRMSAnnouncementsApiController extends HRMSBaseController
{
    /** @var HRMSAnnouncementModel */
    protected $announcementModel;

    public function __construct()
    {
        parent::__construct();
        $this->announcementModel = new HRMSAnnouncementModel();
    }

    public function init()
    {
        $guard = $this->guardRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $userId  = $this->getHrmsUserId();

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return $this->hrmsJsonError('Unable to resolve user.', 403);
        }

        try {
            return $this->hrmsJsonSuccess(array(
                'announcements' => $this->announcementModel->getAnnouncements($brandId, $userId),
                'counts'        => $this->announcementModel->getCounts($brandId, $userId),
                'scope_data'    => $this->announcementModel->getScopeData($brandId),
            ), 'Announcements loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS announcements init failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load announcements.', 500);
        }
    }

    public function list()
    {
        $guard = $this->guardRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $userId  = $this->getHrmsUserId();

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return $this->hrmsJsonError('Unable to resolve user.', 403);
        }

        try {
            return $this->hrmsJsonSuccess(array(
                'announcements' => $this->announcementModel->getAnnouncements($brandId, $userId),
                'counts'        => $this->announcementModel->getCounts($brandId, $userId),
            ), 'Announcements loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS announcements list failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load announcements.', 500);
        }
    }

    public function counts()
    {
        $guard = $this->guardRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $userId  = $this->getHrmsUserId();

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return $this->hrmsJsonError('Unable to resolve user.', 403);
        }

        try {
            return $this->hrmsJsonSuccess(array(
                'counts' => $this->announcementModel->getCounts($brandId, $userId),
            ), 'Counts loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS announcement counts failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load counts.', 500);
        }
    }

    public function scopeData()
    {
        $guard = $this->guardRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $userId  = $this->getHrmsUserId();

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return $this->hrmsJsonError('Unable to resolve user.', 403);
        }

        try {
            return $this->hrmsJsonSuccess(
                $this->announcementModel->getScopeData($brandId),
                'Scope data loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS announcement scope-data failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load scope data.', 500);
        }
    }

    public function create()
    {
        $loginGuard = $this->requireHrmsAjaxLogin();
        if ($loginGuard !== null) {
            return $loginGuard;
        }
        if (!$this->hasHrmsPermission('*') && !$this->hasHrmsPermission('messages.announcements.manage')) {
            return $this->hrmsJsonError('Forbidden: your HRMS role does not have permission for this action.', 403);
        }

        $brandId = $this->getHrmsBrandId();
        $userId  = $this->getHrmsUserId();

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return $this->hrmsJsonError('Unable to resolve user.', 403);
        }

        $scopeIdsRaw = $this->request->getPost('scope_ids');
        if (is_string($scopeIdsRaw) && $scopeIdsRaw !== '') {
            $decoded = json_decode($scopeIdsRaw, true);
            $scopeIds = is_array($decoded) ? $decoded : array();
        } else {
            $scopeIds = is_array($scopeIdsRaw) ? $scopeIdsRaw : array();
        }

        $data = array(
            'title'      => $this->request->getPost('title'),
            'body'       => $this->request->getPost('body'),
            'scope_type' => $this->request->getPost('scope_type') ?: 'all',
            'scope_ids'  => $scopeIds,
            'is_pinned'  => $this->request->getPost('is_pinned'),
            'expires_at' => $this->request->getPost('expires_at'),
        );

        try {
            $result = $this->announcementModel->createAnnouncement($brandId, $userId, $data);

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to send announcement.'), 400);
            }

            return $this->hrmsJsonSuccess(array(
                'announcement_id' => (int) ($result['announcement_id'] ?? 0),
                'announcements'   => $this->announcementModel->getAnnouncements($brandId, $userId),
                'counts'          => $this->announcementModel->getCounts($brandId, $userId),
            ), 'Announcement sent.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS announcement create failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to send announcement.', 500);
        }
    }

    public function markRead()
    {
        $guard = $this->guardRequest('view');
        if ($guard !== null) {
            return $guard;
        }

        $brandId = $this->getHrmsBrandId();
        $userId  = $this->getHrmsUserId();
        $announcementId = (int) $this->request->getPost('announcement_id');

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0 || $announcementId <= 0) {
            return $this->hrmsJsonError('Invalid request.', 422);
        }

        try {
            $this->announcementModel->markRead($brandId, $userId, $announcementId);

            return $this->hrmsJsonSuccess(array(
                'counts' => $this->announcementModel->getCounts($brandId, $userId),
            ), 'Marked as read.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS announcement mark-read failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to mark as read.', 500);
        }
    }

    protected function guardRequest(string $action)
    {
        $loginGuard = $this->requireHrmsAjaxLogin();
        if ($loginGuard !== null) {
            return $loginGuard;
        }

        return $this->requireHrmsPermission('messages', $action);
    }
}
