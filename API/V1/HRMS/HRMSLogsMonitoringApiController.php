<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSAttendanceModel;
use App\Models\HRMS\HRMSLogsMonitoringModel;
use Throwable;

/**
 * Logs & Monitoring pages: device health, face logs, activity logs.
 */
class HRMSLogsMonitoringApiController extends HRMSBaseController
{
    /** @var HRMSLogsMonitoringModel */
    protected $logsModel;

    /** @var HRMSAttendanceModel|null */
    protected $attendanceModel;

    public function __construct()
    {
        parent::__construct();
        $this->logsModel = new HRMSLogsMonitoringModel();
    }

    protected function attendanceModel(): HRMSAttendanceModel
    {
        if ($this->attendanceModel === null) {
            $this->attendanceModel = new HRMSAttendanceModel();
        }

        return $this->attendanceModel;
    }

    public function face_logs()
    {
        return $this->renderLogsPage('face-logs', 'face_logs.view', 'logs.face.view', 'Unable to load face logs.');
    }

    public function device_logs()
    {
        return $this->renderLogsPage('device-logs', 'device_logs.view', 'logs.device.view', 'Unable to load device logs.');
    }

    public function activity_logs()
    {
        return $this->renderLogsPage('activity-logs', 'activity_logs.view', 'logs.activity.view', 'Unable to load activity logs.');
    }

    public function sync_runs()
    {
        return $this->renderLogsPage('sync-runs', 'logs.sync_runs.view', 'sync_runs.view', 'Unable to load sync runs.');
    }

    public function face_logs_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        if ($denied = $this->requireLogsPermission(['face_logs.view', 'logs.face.view'])) {
            return $denied;
        }

        try {
            return $this->hrmsJsonSuccess(
                $this->logsModel->getFaceLogsPageData($this->getHrmsBrandId(), $this->faceFiltersFromRequest()),
                'Face logs loaded.'
            );
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 500);
        }
    }

    public function face_log_detail($logId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        if ($denied = $this->requireLogsPermission(['face_logs.view', 'logs.face.view'])) {
            return $denied;
        }

        try {
            $logId = (int) ($logId ?? $this->request->getGet('id') ?? $this->request->getPost('id') ?? 0);
            if ($logId <= 0) {
                return $this->hrmsJsonError('Face log id is required.', 422);
            }

            return $this->hrmsJsonSuccess(
                $this->logsModel->getFaceLogDetailData($this->getHrmsBrandId(), $logId),
                'Face log detail loaded.'
            );
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 500);
        }
    }

    public function approve_face_log($logId = null)
    {
        return $this->reviewFaceLogAction((int) $logId, 'approve');
    }

    public function reject_face_log($logId = null)
    {
        return $this->reviewFaceLogAction((int) $logId, 'reject');
    }

    protected function reviewFaceLogAction(int $logId, string $action)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        if ($denied = $this->requireLogsPermission(['face_logs.view', 'logs.face.view', 'logs.face.review', 'face_logs.review', 'attendance.daily.manage', 'attendance.daily.edit'])) {
            return $denied;
        }

        try {
            $logId = (int) ($logId ?: ($this->request->getPost('id') ?? $this->request->getGet('id') ?? 0));
            if ($logId <= 0) {
                return $this->hrmsJsonError('Face log id is required.', 422);
            }

            $notes = trim((string) ($this->request->getPost('notes') ?? $this->request->getGet('notes') ?? ''));
            $result = $this->logsModel->reviewFaceLog(
                $this->getHrmsBrandId(),
                $logId,
                $action,
                $notes,
                $this->getHrmsUserId()
            );

            if (empty($result['success'])) {
                return $this->hrmsJsonError($result['message'] ?? 'Face log review failed.', 422, $result['data'] ?? []);
            }

            return $this->hrmsJsonSuccess($result['data'] ?? [], $result['message'] ?? 'Face log updated.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 500);
        }
    }

    public function device_logs_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        if ($denied = $this->requireLogsPermission(['device_logs.view', 'logs.device.view'])) {
            return $denied;
        }

        try {
            return $this->hrmsJsonSuccess(
                $this->logsModel->getDeviceLogsPageData($this->getHrmsBrandId(), $this->deviceFiltersFromRequest()),
                'Device logs loaded.'
            );
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 500);
        }
    }

    public function device_log_detail($deviceId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        if ($denied = $this->requireLogsPermission(['device_logs.view', 'logs.device.view'])) {
            return $denied;
        }

        try {
            $deviceId = trim((string) ($deviceId ?? $this->request->getGet('device_id') ?? $this->request->getPost('device_id') ?? ''));
            if ($deviceId === '') {
                return $this->hrmsJsonError('Device id is required.', 422);
            }

            return $this->hrmsJsonSuccess(
                $this->logsModel->getDeviceLogDetailData($this->getHrmsBrandId(), urldecode($deviceId)),
                'Device detail loaded.'
            );
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 500);
        }
    }

    public function sync_runs_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        if ($denied = $this->requireLogsPermission(['logs.sync_runs.view', 'sync_runs.view', 'logs.device.view', 'device_logs.view'])) {
            return $denied;
        }

        try {
            return $this->hrmsJsonSuccess(
                $this->logsModel->getSyncRunsPageData($this->getHrmsBrandId(), $this->syncRunFiltersFromRequest()),
                'Sync runs loaded.'
            );
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 500);
        }
    }

    public function sync_run_detail($runId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        if ($denied = $this->requireLogsPermission(['logs.sync_runs.view', 'sync_runs.view', 'logs.device.view', 'device_logs.view'])) {
            return $denied;
        }

        try {
            $runId = (int) ($runId ?? $this->request->getGet('run_id') ?? $this->request->getPost('run_id') ?? 0);
            if ($runId <= 0) {
                return $this->hrmsJsonError('Sync run id is required.', 422);
            }

            return $this->hrmsJsonSuccess(
                $this->logsModel->getSyncRunDetailData($this->getHrmsBrandId(), $runId),
                'Sync run detail loaded.'
            );
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 500);
        }
    }

    public function activity_logs_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        if ($denied = $this->requireLogsPermission(['activity_logs.view', 'user_activity_logs.view', 'logs.activity.view'])) {
            return $denied;
        }

        try {
            return $this->hrmsJsonSuccess(
                $this->logsModel->getActivityLogsPageData($this->getHrmsBrandId(), $this->activityFiltersFromRequest()),
                'Activity logs loaded.'
            );
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 500);
        }
    }

    public function activity_log_detail($logId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        if ($denied = $this->requireLogsPermission(['activity_logs.view', 'user_activity_logs.view', 'logs.activity.view'])) {
            return $denied;
        }

        try {
            $logId = (int) ($logId ?? $this->request->getGet('id') ?? $this->request->getPost('id') ?? 0);
            if ($logId <= 0) {
                return $this->hrmsJsonError('Activity log id is required.', 422);
            }

            return $this->hrmsJsonSuccess(
                $this->logsModel->getActivityLogDetailData($this->getHrmsBrandId(), $logId),
                'Activity log detail loaded.'
            );
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 500);
        }
    }

    public function sync_face_attendance()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        if ($denied = $this->requireLogsPermission(['face_logs.view', 'logs.face.view', 'attendance.daily.manage', 'attendance.daily.edit'])) {
            return $denied;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
                return $this->hrmsJsonError('Invalid brand selected for face attendance sync.', 422);
            }

            $result = $this->attendanceModel()->syncFaceRecognitionAttendance($brandId, [
                'employee_id' => trim((string) ($this->request->getGetPost('employee_id') ?? '')),
                'sync_mode' => trim((string) ($this->request->getGetPost('sync_mode') ?? 'manual')) ?: 'manual',
                'update_employee_master' => (int) ($this->request->getGetPost('update_employee_master') ?? 1),
            ]);

            if (empty($result['success'])) {
                return $this->hrmsJsonError($result['message'] ?? 'Face attendance sync failed.', 422, $result['data'] ?? []);
            }

            return $this->hrmsJsonSuccess($result['data'] ?? [], $result['message'] ?? 'Face attendance synced.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 500);
        }
    }

    protected function renderLogsPage(string $view, string $permA, string $permB, string $errorTitle)
    {
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }

        if ($denied = $this->requireLogsPermission([$permA, $permB])) {
            return $denied;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $data = $this->pageDataForView($view, $brandId);
            $data['endpoints'] = $this->endpointsForView($view);

            return $this->renderHrmsPartial($view, $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException($errorTitle, $e, 500);
        }
    }

    protected function pageDataForView(string $view, $brandId): array
    {
        /*
         * Device / face / sync-runs pages are AJAX-first operational pages.
         * Keep the partial render lightweight so /hrms/admin/page/<slug> never fails
         * because of a data/table issue. The real data is loaded through the JSON
         * endpoints after the shell is visible.
         */
        if ($view === 'device-logs') {
            return [
                'devices' => [],
                'alerts' => [],
                'latest_sync' => [],
                'filters' => $this->deviceFiltersFromRequest(),
                'filter_branches' => [],
                'filter_types' => [],
                'filter_sources' => [],
                'tables_ready' => true,
                'total_devices' => 0,
                'online_devices' => 0,
                'offline_devices' => 0,
                'warning_devices' => 0,
                'failed_syncs' => 0,
                'total_logs' => 0,
                'avg_health' => 0,
                'generated_label' => date('M j, Y g:i A'),
            ];
        }

        if ($view === 'face-logs') {
            return [
                'logs' => [],
                'rows' => [],
                'filters' => $this->faceFiltersFromRequest(),
                'filter_options' => ['sources' => []],
                'tables_ready' => true,
                'total_attempts' => 0,
                'matched' => 0,
                'low_confidence' => 0,
                'manual_review' => 0,
                'failed_rejected' => 0,
                'generated_label' => date('M j, Y g:i A'),
            ];
        }

        if ($view === 'sync-runs') {
            return [
                'sync_runs' => [],
                'latest_sync' => [],
                'filters' => $this->syncRunFiltersFromRequest(),
                'filter_sources' => [],
                'filter_modes' => [],
                'tables_ready' => true,
                'total_runs' => 0,
                'successful_runs' => 0,
                'failed_runs' => 0,
                'running_runs' => 0,
                'partial_runs' => 0,
                'total_imported' => 0,
                'total_updated' => 0,
                'total_unmatched' => 0,
                'total_failed_records' => 0,
                'avg_duration' => '-',
                'generated_label' => date('M j, Y g:i A'),
            ];
        }

        if ($view === 'activity-logs') {
            return [
                'activity_logs' => [],
                'activityLogs' => [],
                'filters' => $this->activityFiltersFromRequest(),
                'filter_options' => ['modules' => [], 'users' => [], 'actions' => [], 'roles' => []],
                'tables_ready' => true,
                'total_logs' => 0,
                'generated_label' => date('M j, Y g:i A'),
            ];
        }

        return [];
    }

    protected function endpointsForView(string $view): array
    {
        if ($view === 'face-logs') {
            return [
                'data' => site_url('hrms/admin/logs/face/data'),
                'detail' => site_url('hrms/admin/logs/face/detail'),
                'approve' => site_url('hrms/admin/logs/face/approve'),
                'reject' => site_url('hrms/admin/logs/face/reject'),
                'sync' => site_url('hrms/admin/logs/face/sync'),
            ];
        }

        if ($view === 'device-logs') {
            return [
                'data' => site_url('hrms/admin/logs/device/data'),
                'sync' => site_url('hrms/admin/attendance/demo-device-sync'),
                'detail' => site_url('hrms/admin/logs/device/detail'),
            ];
        }

        if ($view === 'sync-runs') {
            return [
                'data' => site_url('hrms/admin/logs/sync-runs/data'),
                'detail' => site_url('hrms/admin/logs/sync-runs/detail'),
                'sync' => site_url('hrms/admin/attendance/demo-device-sync'),
            ];
        }

        return [
            'data' => site_url('hrms/admin/logs/activity/data'),
            'detail' => site_url('hrms/admin/logs/activity/detail'),
        ];
    }

    protected function requireLogsPermission(array $permissionKeys)
    {
        if ($this->hasAnyHrmsPermission($permissionKeys)) {
            return null;
        }

        return $this->requireAnyHrmsPermission($permissionKeys, 'Forbidden: your HRMS role cannot view this logs page.');
    }

    protected function faceFiltersFromRequest(): array
    {
        return [
            'date' => trim((string) ($this->request->getGet('date') ?? $this->request->getPost('date') ?? '')),
            'status' => trim((string) ($this->request->getGet('status') ?? $this->request->getPost('status') ?? '')),
            'result' => trim((string) ($this->request->getGet('result') ?? $this->request->getPost('result') ?? 'all')),
            'confidence' => trim((string) ($this->request->getGet('confidence') ?? $this->request->getPost('confidence') ?? 'all')),
            'branch' => trim((string) ($this->request->getGet('branch') ?? $this->request->getPost('branch') ?? 'all')),
            'department' => trim((string) ($this->request->getGet('department') ?? $this->request->getPost('department') ?? 'all')),
            'employee' => trim((string) ($this->request->getGet('employee') ?? $this->request->getPost('employee') ?? 'all')),
            'source_code' => trim((string) ($this->request->getGet('source_code') ?? $this->request->getPost('source_code') ?? 'all')),
            'search' => trim((string) ($this->request->getGet('search') ?? $this->request->getPost('search') ?? '')),
            'limit' => (int) ($this->request->getGet('limit') ?? $this->request->getPost('limit') ?? 100),
        ];
    }

    protected function deviceFiltersFromRequest(): array
    {
        return [
            'date' => trim((string) ($this->request->getGet('date') ?? $this->request->getPost('date') ?? '')),
            'status' => trim((string) ($this->request->getGet('status') ?? $this->request->getPost('status') ?? 'all')),
            'branch' => trim((string) ($this->request->getGet('branch') ?? $this->request->getPost('branch') ?? 'all')),
            'type' => trim((string) ($this->request->getGet('type') ?? $this->request->getPost('type') ?? 'all')),
            'source_code' => trim((string) ($this->request->getGet('source_code') ?? $this->request->getPost('source_code') ?? 'all')),
            'search' => trim((string) ($this->request->getGet('search') ?? $this->request->getPost('search') ?? '')),
            'limit' => (int) ($this->request->getGet('limit') ?? $this->request->getPost('limit') ?? 500),
        ];
    }

    protected function syncRunFiltersFromRequest(): array
    {
        return [
            'date' => trim((string) ($this->request->getGet('date') ?? $this->request->getPost('date') ?? '')),
            'date_from' => trim((string) ($this->request->getGet('date_from') ?? $this->request->getPost('date_from') ?? '')),
            'date_to' => trim((string) ($this->request->getGet('date_to') ?? $this->request->getPost('date_to') ?? '')),
            'status' => trim((string) ($this->request->getGet('status') ?? $this->request->getPost('status') ?? 'all')),
            'sync_mode' => trim((string) ($this->request->getGet('sync_mode') ?? $this->request->getPost('sync_mode') ?? 'all')),
            'source_code' => trim((string) ($this->request->getGet('source_code') ?? $this->request->getPost('source_code') ?? 'all')),
            'search' => trim((string) ($this->request->getGet('search') ?? $this->request->getPost('search') ?? '')),
            'limit' => (int) ($this->request->getGet('limit') ?? $this->request->getPost('limit') ?? 100),
        ];
    }

    protected function activityFiltersFromRequest(): array
    {
        return [
            'module' => trim((string) ($this->request->getGet('module') ?? $this->request->getPost('module') ?? '')),
            'search' => trim((string) ($this->request->getGet('search') ?? $this->request->getPost('search') ?? '')),
            'limit' => (int) ($this->request->getGet('limit') ?? $this->request->getPost('limit') ?? 50),
        ];
    }
}
