<?php

namespace App\Models\HRMS;

use Throwable;

/**
 * Logs & Monitoring: face logs, device health, admin activity.
 * PHP 7.4 compatible.
 */
class HRMSLogsMonitoringModel extends HRMSBaseModel
{
    private $sourceCode = 'face_recognition_api';

    /** @var array<string, bool> */
    private $tableExistsCache = [];

    public function getFaceLogsPageData($brandId, array $filters = []): array
    {
        $filters = $this->normaliseFaceFilters($filters);
        $payload = $this->fetchFaceImportRows($brandId, $filters);
        $allFaceLogs = [];

        foreach ($payload['rows'] as $row) {
            $allFaceLogs[] = $this->mapFaceImportRow($row);
        }

        $filterOptions = $this->buildFaceFilterOptions($allFaceLogs);
        $faceLogs = $this->applyFaceUiFilters($allFaceLogs, $filters);
        $stats = $this->buildFaceStats($faceLogs);
        $quality = $this->buildFaceQualityDistribution($faceLogs);

        return [
            'face_logs' => $faceLogs,
            'faceLogs' => $faceLogs,
            'total_attempts' => count($faceLogs),
            'successful' => $stats['successful'],
            'failed' => $stats['failed'],
            'low_confidence' => $stats['low_confidence'],
            'manual_review' => $stats['manual_review'],
            'spoof_alerts' => $stats['spoof_alerts'],
            'review_priority' => $stats['review_priority'],
            'exceptions' => $stats['exceptions'],
            'quality_distribution' => $quality,
            'filter_options' => $filterOptions,
            'filters' => $filters,
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_label' => date('M j, Y g:i A'),
            'tables_ready' => $this->tableExists('hrms_external_attendance_imports'),
        ];
    }

    public function getFaceLogDetailData($brandId, int $logId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $logId <= 0 || !$this->tableExists('hrms_external_attendance_imports')) {
            return [
                'log' => null,
                'raw_payload' => [],
                'linked_punches' => [],
            ];
        }

        $row = $this->fetchOne(
            "
            SELECT
                i.*,
                b.branch_name,
                u.display_name AS hrms_employee_name,
                d.department_name,
                des.designation_name AS designation_title
            FROM hrms_external_attendance_imports i
            LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = i.branch_id
            LEFT JOIN hrms_users u ON u.id = i.user_id
            LEFT JOIN hrms_departments d ON d.id = u.department_id
            LEFT JOIN hrms_designations des ON des.id = u.designation_id
            WHERE i.brand_id = ? AND i.id = ?
            LIMIT 1
            ",
            [$brandId, $logId]
        );

        if (empty($row)) {
            return [
                'log' => null,
                'raw_payload' => [],
                'linked_punches' => [],
            ];
        }

        $log = $this->mapFaceImportRow($row);
        $rawPayload = $this->decodeJsonMap($row['raw_payload'] ?? null);
        $linkedPunches = $this->fetchFaceLinkedPunches($brandId, $row, 8);

        return [
            'log' => $log,
            'raw_payload' => $rawPayload,
            'linked_punches' => $linkedPunches,
        ];
    }

    public function reviewFaceLog($brandId, int $logId, string $action, string $notes = '', int $reviewedByUserId = 0): array
    {
        $action = strtolower(trim($action));
        if (!in_array($action, ['approve', 'reject'], true)) {
            return [
                'success' => false,
                'message' => 'Invalid face log review action.',
            ];
        }

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $logId <= 0 || !$this->tableExists('hrms_external_attendance_imports')) {
            return [
                'success' => false,
                'message' => 'Face import table is not available.',
            ];
        }

        $old = $this->fetchOne(
            "SELECT * FROM hrms_external_attendance_imports WHERE brand_id = ? AND id = ? LIMIT 1",
            [$brandId, $logId]
        );

        if (empty($old)) {
            return [
                'success' => false,
                'message' => 'Face log not found.',
            ];
        }

        $notes = trim($notes);
        $newStatus = $action === 'approve' ? 'processed' : 'skipped';
        $message = $action === 'approve' ? 'Face log approved.' : 'Face log rejected.';
        $errorMessage = $action === 'reject'
            ? ($notes !== '' ? $notes : 'Rejected during manual face log review.')
            : null;

        $this->updateRows('hrms_external_attendance_imports', [
            'import_status' => $newStatus,
            'error_message' => $errorMessage,
            'updated_at' => $this->now(),
        ], [
            'id' => $logId,
            'brand_id' => $brandId,
        ]);

        $new = $this->fetchOne(
            "SELECT * FROM hrms_external_attendance_imports WHERE brand_id = ? AND id = ? LIMIT 1",
            [$brandId, $logId]
        );

        $this->addAuditLog([
            'brand_id' => $brandId,
            'branch_id' => $old['branch_id'] ?? null,
            'user_id' => $reviewedByUserId > 0 ? $reviewedByUserId : null,
            'action_key' => $action === 'approve' ? 'face_log.approved' : 'face_log.rejected',
            'module_key' => 'logs_monitoring',
            'record_table' => 'hrms_external_attendance_imports',
            'record_id' => $logId,
            'old_data' => $old,
            'new_data' => [
                'import_status' => $new['import_status'] ?? $newStatus,
                'error_message' => $new['error_message'] ?? null,
                'review_notes' => $notes,
            ],
        ]);

        return [
            'success' => true,
            'message' => $message,
            'data' => $this->getFaceLogDetailData($brandId, $logId),
        ];
    }

    public function getDeviceLogsPageData($brandId, array $filters = []): array
    {
        $filters = $this->normaliseDeviceFilters($filters);
        $devices = $this->buildDeviceRows($brandId, $filters);
        $alerts = $this->buildDeviceAlerts($devices);
        $latestSync = $this->latestSyncRun($brandId);

        $totalDevices = count($devices);
        $onlineDevices = count(array_filter($devices, static function ($device) {
            return ($device['status'] ?? '') === 'online';
        }));
        $offlineDevices = count(array_filter($devices, static function ($device) {
            return ($device['status'] ?? '') === 'offline';
        }));
        $warningDevices = count(array_filter($devices, static function ($device) {
            return ($device['status'] ?? '') === 'warning';
        }));
        $failedSyncs = array_sum(array_column($devices, 'failed_syncs'));
        $totalLogs = array_sum(array_column($devices, 'logs_today'));
        $avgHealth = $totalDevices > 0
            ? (int) round(array_sum(array_column($devices, 'health')) / $totalDevices)
            : 0;

        $filterSource = $this->buildDeviceRows($brandId, array_merge($filters, [
            'search' => '',
            'status' => 'all',
            'branch' => 'all',
            'type' => 'all',
            'source_code' => 'all',
        ]));

        $branches = [];
        $types = [];
        $sources = [];
        foreach ($filterSource as $device) {
            if (!empty($device['branch'])) {
                $branches[$device['branch']] = $device['branch'];
            }
            if (!empty($device['type'])) {
                $types[$device['type']] = $device['type'];
            }
            if (!empty($device['source_code'])) {
                $sources[$device['source_code']] = $device['source_label'] ?? $this->labelize((string) $device['source_code']);
            }
        }

        sort($branches);
        sort($types);
        asort($sources);

        return [
            'devices' => $devices,
            'alerts' => $alerts,
            'latest_sync' => $latestSync,
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_label' => date('M j, Y g:i A'),
            'total_devices' => $totalDevices,
            'online_devices' => $onlineDevices,
            'offline_devices' => $offlineDevices,
            'warning_devices' => $warningDevices,
            'failed_syncs' => $failedSyncs,
            'total_logs' => $totalLogs,
            'avg_health' => $avgHealth,
            'filter_branches' => array_values($branches),
            'filter_types' => array_values($types),
            'filter_sources' => $sources,
            'filters' => $filters,
            'tables_ready' => $this->tableExists('hrms_external_device_mappings')
                || $this->tableExists('hrms_attendance_punches')
                || $this->tableExists('hrms_external_attendance_imports'),
        ];
    }

    public function getDeviceLogDetailData($brandId, string $deviceId): array
    {
        $deviceId = trim((string) $deviceId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $deviceId === '') {
            return [
                'device' => null,
                'recent_imports' => [],
                'recent_punches' => [],
                'recent_sync_runs' => [],
                'alerts' => [],
            ];
        }

        $page = $this->getDeviceLogsPageData($brandId, ['limit' => 500]);
        $selected = null;
        foreach ($page['devices'] as $device) {
            if ((string) ($device['external_device_id'] ?? '') === $deviceId || (string) ($device['code'] ?? '') === $deviceId) {
                $selected = $device;
                break;
            }
        }

        if ($selected === null) {
            $selected = [
                'external_device_id' => $deviceId,
                'name' => $deviceId,
                'code' => 'DEV-' . strtoupper(substr(preg_replace('/[^a-z0-9]/i', '', $deviceId), 0, 8)),
                'branch' => 'Unassigned',
                'type' => 'Attendance Device',
                'source_code' => 'unknown',
                'source_label' => 'Unknown Source',
                'status' => 'offline',
                'status_label' => 'Unknown',
                'health' => 0,
                'last_ping' => 'never',
                'last_sync' => 'never',
                'logs_today' => 0,
                'failed_syncs' => 0,
            ];
        }

        $recentImports = $this->fetchDeviceRecentImports($brandId, $deviceId, 8);
        $recentPunches = $this->fetchDeviceRecentPunches($brandId, $deviceId, 8);
        $recentSyncRuns = $this->fetchRecentSyncRuns($brandId, (string) ($selected['source_code'] ?? ''), 5);
        $alerts = $this->buildDeviceAlerts([$selected]);

        return [
            'device' => $selected,
            'recent_imports' => $recentImports,
            'recent_punches' => $recentPunches,
            'recent_sync_runs' => $recentSyncRuns,
            'alerts' => $alerts,
        ];
    }


    public function getSyncRunsPageData($brandId, array $filters = []): array
    {
        $filters = $this->normaliseSyncRunFilters($filters);
        $runs = $this->fetchSyncRunRows($brandId, $filters);

        $totalRuns = count($runs);
        $successfulRuns = 0;
        $failedRuns = 0;
        $runningRuns = 0;
        $partialRuns = 0;
        $totalImported = 0;
        $totalUpdated = 0;
        $totalSkipped = 0;
        $totalUnmatched = 0;
        $totalFailedRecords = 0;
        $totalDurationSeconds = 0;
        $durationRows = 0;
        $latestRun = [];
        $sources = [];
        $modes = [];

        foreach ($runs as $run) {
            $status = strtolower((string) ($run['status'] ?? ''));
            if ($status === 'completed') {
                $successfulRuns++;
            } elseif ($status === 'failed') {
                $failedRuns++;
            } elseif ($status === 'running') {
                $runningRuns++;
            }

            if ($status === 'completed' && (((int) ($run['failed_count'] ?? 0)) > 0 || ((int) ($run['unmatched_count'] ?? 0)) > 0)) {
                $partialRuns++;
            }

            $totalImported += (int) ($run['imported_count'] ?? 0);
            $totalUpdated += (int) ($run['updated_count'] ?? 0);
            $totalSkipped += (int) ($run['skipped_count'] ?? 0);
            $totalUnmatched += (int) ($run['unmatched_count'] ?? 0);
            $totalFailedRecords += (int) ($run['failed_count'] ?? 0);

            if (!empty($run['duration_seconds'])) {
                $totalDurationSeconds += (int) $run['duration_seconds'];
                $durationRows++;
            }

            if (empty($latestRun)) {
                $latestRun = $run;
            }

            if (!empty($run['source_code'])) {
                $sources[$run['source_code']] = $run['source_label'] ?? $this->labelize((string) $run['source_code']);
            }
            if (!empty($run['sync_mode_raw'])) {
                $modes[$run['sync_mode_raw']] = $run['sync_mode'] ?? $this->labelize((string) $run['sync_mode_raw']);
            }
        }

        asort($sources);
        asort($modes);

        return [
            'sync_runs' => $runs,
            'syncRuns' => $runs,
            'latest_sync' => $latestRun,
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_label' => date('M j, Y g:i A'),
            'total_runs' => $totalRuns,
            'successful_runs' => $successfulRuns,
            'failed_runs' => $failedRuns,
            'running_runs' => $runningRuns,
            'partial_runs' => $partialRuns,
            'total_imported' => $totalImported,
            'total_updated' => $totalUpdated,
            'total_skipped' => $totalSkipped,
            'total_unmatched' => $totalUnmatched,
            'total_failed_records' => $totalFailedRecords,
            'avg_duration' => $durationRows > 0 ? $this->durationLabel((int) round($totalDurationSeconds / $durationRows)) : '-',
            'filter_sources' => $sources,
            'filter_modes' => $modes,
            'filters' => $filters,
            'tables_ready' => $this->tableExists('hrms_external_attendance_sync_runs'),
        ];
    }

    public function getSyncRunDetailData($brandId, int $runId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $runId <= 0 || !$this->tableExists('hrms_external_attendance_sync_runs')) {
            return [
                'run' => null,
                'summary' => [],
                'related_imports' => [],
                'alerts' => [],
            ];
        }

        $row = $this->fetchOne(
            "
            SELECT *
            FROM hrms_external_attendance_sync_runs
            WHERE brand_id = ? AND id = ?
            LIMIT 1
            ",
            [$brandId, $runId]
        );

        if (empty($row)) {
            return [
                'run' => null,
                'summary' => [],
                'related_imports' => [],
                'alerts' => [],
            ];
        }

        $run = $this->mapSyncRunRow($row);
        $summary = $this->decodeJsonObject($row['summary_json'] ?? null);
        $relatedImports = $this->fetchSyncRunRelatedImports($brandId, (string) ($row['source_code'] ?? ''), (string) ($row['started_at'] ?? ''), (string) ($row['finished_at'] ?? ''), 12);
        $alerts = $this->buildSyncRunAlerts($run);

        return [
            'run' => $run,
            'summary' => $summary,
            'related_imports' => $relatedImports,
            'alerts' => $alerts,
        ];
    }

    public function getActivityLogDetailData($brandId, int $logId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $logId <= 0 || !$this->tableExists('hrms_audit_logs')) {
            return [
                'activity' => null,
                'old_data' => [],
                'new_data' => [],
            ];
        }

        $row = $this->fetchOne(
            "
            SELECT
                a.*,
                u.display_name
            FROM hrms_audit_logs a
            LEFT JOIN hrms_users u ON u.id = a.user_id
            WHERE a.brand_id = ? AND a.id = ?
            LIMIT 1
            ",
            [$brandId, $logId]
        );

        if (empty($row)) {
            return [
                'activity' => null,
                'old_data' => [],
                'new_data' => [],
            ];
        }

        $activity = $this->mapAuditRow($row);

        return [
            'activity' => $activity,
            'old_data' => $activity['old_value'] ?? [],
            'new_data' => $activity['new_value'] ?? [],
        ];
    }

    public function getActivityLogsPageData($brandId, array $filters = []): array
    {
        $filters = $this->normaliseActivityFilters($filters);
        $rows = $this->fetchAuditRows($brandId, $filters);
        $activityLogs = [];

        foreach ($rows as $row) {
            $activityLogs[] = $this->mapAuditRow($row);
        }

        return [
            'activity_logs' => $activityLogs,
            'activityLogs' => $activityLogs,
            'total_logs' => count($activityLogs),
            'filter_options' => $this->buildActivityFilterOptions($activityLogs),
            'filters' => $filters,
            'tables_ready' => $this->tableExists('hrms_audit_logs'),
        ];
    }

    private function fetchFaceImportRows($brandId, array $filters): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_external_attendance_imports')) {
            return ['rows' => []];
        }

        $limit = $this->safeLimit($filters['limit'] ?? 100, 100, 500);
        $where = ['i.brand_id = ?'];
        $params = [$brandId];

        if (!empty($filters['source_code']) && $filters['source_code'] !== 'all') {
            $where[] = 'i.source_code = ?';
            $params[] = $filters['source_code'];
        }

        if (!empty($filters['date'])) {
            $where[] = 'i.attendance_date = ?';
            $params[] = $filters['date'];
        }

        if (!empty($filters['status'])) {
            $where[] = 'i.import_status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['branch']) && $filters['branch'] !== 'all') {
            $where[] = 'b.branch_name = ?';
            $params[] = $filters['branch'];
        }

        if (!empty($filters['department']) && $filters['department'] !== 'all') {
            $where[] = '(d.department_name = ? OR i.external_department = ?)';
            $params[] = $filters['department'];
            $params[] = $filters['department'];
        }

        if (!empty($filters['employee']) && $filters['employee'] !== 'all') {
            $where[] = '(u.display_name = ? OR i.external_employee_name = ?)';
            $params[] = $filters['employee'];
            $params[] = $filters['employee'];
        }

        if (!empty($filters['confidence']) && $filters['confidence'] !== 'all') {
            if ($filters['confidence'] === 'high') {
                $where[] = 'COALESCE(i.confidence, 0) >= 80';
            } elseif ($filters['confidence'] === 'medium') {
                $where[] = 'COALESCE(i.confidence, 0) >= 50 AND COALESCE(i.confidence, 0) < 80';
            } elseif ($filters['confidence'] === 'low') {
                $where[] = 'COALESCE(i.confidence, 0) < 50';
            }
        }

        if (!empty($filters['search'])) {
            $where[] = '(i.external_employee_id LIKE ? OR i.employee_code LIKE ? OR i.external_employee_name LIKE ? OR i.external_device_id LIKE ? OR i.source_code LIKE ? OR i.import_status LIKE ?)';
            $like = '%' . $filters['search'] . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);

        $rows = $this->fetchAll(
            "
            SELECT
                i.*,
                b.branch_name,
                u.display_name AS hrms_employee_name,
                d.department_name,
                des.designation_name AS designation_title
            FROM hrms_external_attendance_imports i
            LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = i.branch_id
            LEFT JOIN hrms_users u ON u.id = i.user_id
            LEFT JOIN hrms_departments d ON d.id = u.department_id
            LEFT JOIN hrms_designations des ON des.id = u.designation_id
            WHERE {$whereSql}
            ORDER BY COALESCE(i.check_in_time, i.check_out_time, i.external_created_at, i.created_at) DESC, i.id DESC
            LIMIT {$limit}
            ",
            $params
        );

        return ['rows' => $rows];
    }

    private function mapFaceImportRow(array $row): array
    {
        $employee = trim((string) ($row['hrms_employee_name'] ?? $row['external_employee_name'] ?? 'Unknown Person'));
        if ($employee === '') {
            $employee = 'Unknown Person';
        }

        $code = trim((string) ($row['employee_code'] ?? $row['external_employee_id'] ?? '-'));
        if ($code === '') {
            $code = '-';
        }

        $confidence = (int) round((float) ($row['confidence'] ?? 0));
        $result = $this->faceResultLabel($row, $confidence);
        $eventTime = $row['check_in_time'] ?? $row['check_out_time'] ?? $row['external_created_at'] ?? $row['created_at'] ?? null;
        $attendance = '-';
        $attendanceTime = '-';

        if (!empty($row['check_in_time'])) {
            $attendance = 'Check-In';
            $attendanceTime = date('g:i A', strtotime((string) $row['check_in_time']));
        } elseif (!empty($row['check_out_time'])) {
            $attendance = 'Check-Out';
            $attendanceTime = date('g:i A', strtotime((string) $row['check_out_time']));
        }

        $avatarSeed = urlencode($employee);
        $photo = 'https://ui-avatars.com/api/?name=' . $avatarSeed . '&background=6366f1&color=fff&size=120';

        return [
            'id' => (int) ($row['id'] ?? 0),
            'time' => $eventTime ? date('M j, Y g:i A', strtotime((string) $eventTime)) : '-',
            'employee' => $employee,
            'code' => $code,
            'role' => trim((string) ($row['designation_title'] ?? 'Employee')) ?: 'Employee',
            'department' => trim((string) ($row['department_name'] ?? $row['external_department'] ?? '-')) ?: '-',
            'branch' => trim((string) ($row['branch_name'] ?? 'Unassigned')) ?: 'Unassigned',
            'device' => trim((string) ($row['external_device_id'] ?? 'Unknown Device')) ?: 'Unknown Device',
            'location' => trim((string) ($row['recognition_mode'] ?? 'Face Terminal')) ?: 'Face Terminal',
            'confidence' => $confidence,
            'result' => $result,
            'attendance' => $attendance,
            'attendance_time' => $attendanceTime,
            'avatar' => $this->initials($employee),
            'photo' => $photo,
            'captured' => $photo,
            'import_status' => (string) ($row['import_status'] ?? ''),
            'error_message' => (string) ($row['error_message'] ?? ''),
            'source_code' => (string) ($row['source_code'] ?? ''),
            'source_label' => $this->labelize((string) ($row['source_code'] ?? 'attendance_import')),
            'external_record_id' => (string) ($row['external_record_id'] ?? ''),
            'external_employee_id' => (string) ($row['external_employee_id'] ?? ''),
            'attendance_date' => (string) ($row['attendance_date'] ?? ''),
            'check_in_time' => (string) ($row['check_in_time'] ?? ''),
            'check_out_time' => (string) ($row['check_out_time'] ?? ''),
            'working_hours' => (string) ($row['working_hours'] ?? ''),
            'working_minutes' => (int) ($row['working_minutes'] ?? 0),
            'created_label' => !empty($row['created_at']) ? date('M j, Y g:i A', strtotime((string) $row['created_at'])) : '-',
            'updated_label' => !empty($row['updated_at']) ? date('M j, Y g:i A', strtotime((string) $row['updated_at'])) : '-',
        ];
    }

    private function matchesFaceResultFilter(array $log, string $resultFilter): bool
    {
        $resultFilter = strtolower(trim($resultFilter));
        if ($resultFilter === '' || $resultFilter === 'all') {
            return true;
        }

        $current = strtolower(str_replace(' ', '_', (string) ($log['result'] ?? '')));
        if ($resultFilter === 'failed_rejected') {
            return in_array($current, ['failed', 'rejected'], true);
        }

        return $current === $resultFilter;
    }

    private function faceResultLabel(array $row, int $confidence): string
    {
        $status = strtolower(trim((string) ($row['import_status'] ?? '')));

        if ($status === 'failed') {
            return 'Failed';
        }

        if ($status === 'unmatched') {
            return 'Manual Review';
        }

        if ($status === 'skipped') {
            return 'Rejected';
        }

        if ($confidence <= 0 && $status !== 'processed') {
            return 'Rejected';
        }

        if ($confidence > 0 && $confidence < 50) {
            return 'Failed';
        }

        if ($confidence >= 50 && $confidence < 80) {
            return 'Low Confidence';
        }

        if ($confidence >= 80 || $status === 'processed' || $status === 'updated') {
            return 'Matched';
        }

        return 'Manual Review';
    }

    private function applyFaceUiFilters(array $faceLogs, array $filters): array
    {
        $result = strtolower(trim((string) ($filters['result'] ?? 'all')));
        $confidence = strtolower(trim((string) ($filters['confidence'] ?? 'all')));
        $branch = trim((string) ($filters['branch'] ?? 'all'));
        $department = trim((string) ($filters['department'] ?? 'all'));
        $employee = trim((string) ($filters['employee'] ?? 'all'));

        return array_values(array_filter($faceLogs, static function ($log) use ($result, $confidence, $branch, $department, $employee) {
            $logResult = strtolower(str_replace(' ', '_', (string) ($log['result'] ?? '')));
            $score = (int) ($log['confidence'] ?? 0);
            $scoreBand = $score >= 80 ? 'high' : ($score >= 50 ? 'medium' : 'low');

            if ($result !== '' && $result !== 'all' && $logResult !== $result) {
                return false;
            }

            if ($confidence !== '' && $confidence !== 'all' && $scoreBand !== $confidence) {
                return false;
            }

            if ($branch !== '' && $branch !== 'all' && (string) ($log['branch'] ?? '') !== $branch) {
                return false;
            }

            if ($department !== '' && $department !== 'all' && (string) ($log['department'] ?? '') !== $department) {
                return false;
            }

            if ($employee !== '' && $employee !== 'all' && (string) ($log['employee'] ?? '') !== $employee) {
                return false;
            }

            return true;
        }));
    }

    private function buildFaceQualityDistribution(array $faceLogs): array
    {
        $total = count($faceLogs);
        $high = 0;
        $medium = 0;
        $low = 0;

        foreach ($faceLogs as $log) {
            $score = (int) ($log['confidence'] ?? 0);
            if ($score >= 80) {
                $high++;
            } elseif ($score >= 50) {
                $medium++;
            } else {
                $low++;
            }
        }

        return [
            'high' => ['count' => $high, 'percentage' => $total > 0 ? round(($high / $total) * 100, 1) : 0],
            'medium' => ['count' => $medium, 'percentage' => $total > 0 ? round(($medium / $total) * 100, 1) : 0],
            'low' => ['count' => $low, 'percentage' => $total > 0 ? round(($low / $total) * 100, 1) : 0],
            'total' => $total,
        ];
    }

    private function fetchFaceLinkedPunches($brandId, array $row, int $limit = 8): array
    {
        if (!$this->tableExists('hrms_attendance_punches')) {
            return [];
        }

        $userId = (int) ($row['user_id'] ?? 0);
        $deviceId = trim((string) ($row['external_device_id'] ?? ''));
        $attendanceDate = trim((string) ($row['attendance_date'] ?? ''));
        $limit = $this->safeLimit($limit, 8, 20);

        if ($userId <= 0 && $deviceId === '') {
            return [];
        }

        $where = ['brand_id = ?'];
        $params = [$brandId];

        if ($userId > 0) {
            $where[] = 'user_id = ?';
            $params[] = $userId;
        }

        if ($deviceId !== '') {
            $where[] = 'device_identifier = ?';
            $params[] = $deviceId;
        }

        if ($attendanceDate !== '') {
            $where[] = 'DATE(punch_time) = ?';
            $params[] = $attendanceDate;
        }

        $whereSql = implode(' AND ', $where);
        $rows = $this->fetchAll(
            "
            SELECT id, punch_type, punch_time, punch_source, biometric_code, device_identifier, external_punch_id, remarks, created_at
            FROM hrms_attendance_punches
            WHERE {$whereSql}
            ORDER BY punch_time DESC, id DESC
            LIMIT {$limit}
            ",
            $params
        );

        return array_map(function ($punch) {
            return [
                'id' => (int) ($punch['id'] ?? 0),
                'punch_type' => $this->labelize((string) ($punch['punch_type'] ?? '')),
                'punch_time' => !empty($punch['punch_time']) ? date('M j, Y g:i A', strtotime((string) $punch['punch_time'])) : '-',
                'punch_source' => $this->labelize((string) ($punch['punch_source'] ?? '')),
                'biometric_code' => (string) ($punch['biometric_code'] ?? ''),
                'device_identifier' => (string) ($punch['device_identifier'] ?? ''),
                'external_punch_id' => (string) ($punch['external_punch_id'] ?? ''),
                'remarks' => (string) ($punch['remarks'] ?? ''),
            ];
        }, $rows);
    }

    private function buildFaceStats(array $faceLogs): array
    {
        $successful = 0;
        $failed = 0;
        $lowConfidence = 0;
        $manualReview = 0;
        $spoofAlerts = 0;
        $exceptions = [];

        foreach ($faceLogs as $log) {
            $result = strtolower((string) ($log['result'] ?? ''));

            if ($result === 'matched') {
                $successful++;
            } elseif ($result === 'failed' || $result === 'rejected') {
                $failed++;
            }

            if ($result === 'low confidence') {
                $lowConfidence++;
            }

            if ($result === 'manual review') {
                $manualReview++;
            }

            if ($result === 'rejected') {
                $spoofAlerts++;
            }

            if (in_array($result, ['low confidence', 'manual review', 'failed', 'rejected'], true) && count($exceptions) < 5) {
                $exceptions[] = [
                    'name' => $log['employee'],
                    'meta' => $log['branch'] . ' · ' . $log['device'],
                    'time' => $log['time'],
                    'status' => $log['result'],
                    'photo' => $log['photo'],
                ];
            }
        }

        return [
            'successful' => $successful,
            'failed' => $failed,
            'low_confidence' => $lowConfidence,
            'manual_review' => $manualReview,
            'spoof_alerts' => $spoofAlerts,
            'review_priority' => [
                ['label' => 'Low Confidence', 'value' => $lowConfidence, 'icon' => 'triangle-alert', 'tone' => 'orange'],
                ['label' => 'Manual Review', 'value' => $manualReview, 'icon' => 'badge-question-mark', 'tone' => 'primary'],
                ['label' => 'Failed Matches', 'value' => $failed, 'icon' => 'x-circle', 'tone' => 'red'],
                ['label' => 'Spoof Alerts', 'value' => $spoofAlerts, 'icon' => 'shield-alert', 'tone' => 'red'],
            ],
            'exceptions' => $exceptions,
        ];
    }

    private function buildFaceFilterOptions(array $faceLogs): array
    {
        $branches = [];
        $departments = [];
        $employees = [];
        $sources = [];

        foreach ($faceLogs as $log) {
            if (!empty($log['branch'])) {
                $branches[$log['branch']] = $log['branch'];
            }
            if (!empty($log['department']) && $log['department'] !== '-') {
                $departments[$log['department']] = $log['department'];
            }
            if (!empty($log['employee']) && $log['employee'] !== 'Unknown Person') {
                $employees[$log['employee']] = $log['employee'];
            }
            if (!empty($log['source_code'])) {
                $sources[$log['source_code']] = $log['source_label'] ?? $this->labelize((string) $log['source_code']);
            }
        }

        sort($branches);
        sort($departments);
        sort($employees);
        asort($sources);

        return [
            'branches' => array_values($branches),
            'departments' => array_values($departments),
            'employees' => array_values($employees),
            'sources' => $sources,
        ];
    }

    private function buildDeviceRows($brandId, array $filters = []): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return [];
        }

        $filters = $this->normaliseDeviceFilters($filters);
        $targetDate = $filters['date'] !== '' ? $filters['date'] : date('Y-m-d');
        $registry = [];
        $mappingTable = 'hrms_external_device_mappings';

        if ($this->tableExists($mappingTable)) {
            $rows = $this->fetchAll(
                "
                SELECT m.*, b.branch_name
                FROM {$mappingTable} m
                LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = m.branch_id
                WHERE m.brand_id = ?
                ORDER BY COALESCE(m.device_name, m.external_device_id) ASC
                ",
                [$brandId]
            );

            foreach ($rows as $row) {
                $deviceId = trim((string) ($row['external_device_id'] ?? ''));
                if ($deviceId === '') {
                    continue;
                }

                $sourceCode = trim((string) ($row['source_code'] ?? 'attendance_device')) ?: 'attendance_device';
                $branch = trim((string) ($row['branch_name'] ?? 'Unassigned')) ?: 'Unassigned';

                $registry[$deviceId] = [
                    'mapping_id' => (int) ($row['id'] ?? 0),
                    'registered' => true,
                    'mapping_status' => trim((string) ($row['status'] ?? 'active')) ?: 'active',
                    'external_company_id' => trim((string) ($row['external_company_id'] ?? '')),
                    'external_device_id' => $deviceId,
                    'name' => trim((string) ($row['device_name'] ?? $deviceId)) ?: $deviceId,
                    'code' => 'DEV-' . strtoupper(substr(preg_replace('/[^a-z0-9]/i', '', $deviceId), 0, 8)),
                    'branch' => $branch,
                    'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? ''),
                    'type' => stripos($sourceCode, 'face') !== false ? 'Face Terminal' : 'Attendance Device',
                    'source_code' => $sourceCode,
                    'source_label' => $this->labelize($sourceCode),
                    'ip' => '-',
                    'firmware' => '-',
                    'location' => $branch,
                ];
            }
        }

        if ($this->tableExists('hrms_external_attendance_imports')) {
            $importDevices = $this->fetchAll(
                "
                SELECT
                    i.external_device_id,
                    MAX(i.source_code) AS source_code,
                    MAX(i.external_company_id) AS external_company_id,
                    MAX(i.branch_id) AS branch_id,
                    MAX(b.branch_name) AS branch_name
                FROM hrms_external_attendance_imports i
                LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = i.branch_id
                WHERE i.brand_id = ?
                  AND i.external_device_id IS NOT NULL
                  AND i.external_device_id <> ''
                GROUP BY i.external_device_id
                ORDER BY i.external_device_id ASC
                ",
                [$brandId]
            );

            foreach ($importDevices as $row) {
                $deviceId = trim((string) ($row['external_device_id'] ?? ''));
                if ($deviceId === '') {
                    continue;
                }

                $sourceCode = trim((string) ($row['source_code'] ?? 'attendance_import')) ?: 'attendance_import';
                if (isset($registry[$deviceId])) {
                    if (empty($registry[$deviceId]['source_code']) || $registry[$deviceId]['source_code'] === 'attendance_device') {
                        $registry[$deviceId]['source_code'] = $sourceCode;
                        $registry[$deviceId]['source_label'] = $this->labelize($sourceCode);
                    }
                    if (($registry[$deviceId]['branch'] ?? 'Unassigned') === 'Unassigned' && !empty($row['branch_name'])) {
                        $registry[$deviceId]['branch'] = trim((string) $row['branch_name']);
                        $registry[$deviceId]['location'] = trim((string) $row['branch_name']);
                    }
                    continue;
                }

                $branch = trim((string) ($row['branch_name'] ?? 'Unassigned')) ?: 'Unassigned';
                $registry[$deviceId] = [
                    'mapping_id' => 0,
                    'registered' => false,
                    'mapping_status' => 'detected',
                    'external_company_id' => trim((string) ($row['external_company_id'] ?? '')),
                    'external_device_id' => $deviceId,
                    'name' => $deviceId,
                    'code' => 'DEV-' . strtoupper(substr(preg_replace('/[^a-z0-9]/i', '', $deviceId), 0, 8)),
                    'branch' => $branch,
                    'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? ''),
                    'type' => stripos($sourceCode, 'face') !== false ? 'Face Terminal' : 'Attendance Device',
                    'source_code' => $sourceCode,
                    'source_label' => $this->labelize($sourceCode),
                    'ip' => '-',
                    'firmware' => '-',
                    'location' => $branch !== 'Unassigned' ? $branch : 'Detected from attendance imports',
                ];
            }
        }

        if ($this->tableExists('hrms_attendance_punches')) {
            $punchDevices = $this->fetchAll(
                "
                SELECT
                    p.device_identifier,
                    MAX(p.branch_id) AS branch_id,
                    MAX(b.branch_name) AS branch_name
                FROM hrms_attendance_punches p
                LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = p.branch_id
                WHERE p.brand_id = ?
                  AND p.device_identifier IS NOT NULL
                  AND p.device_identifier <> ''
                  AND p.device_identifier <> 'MANUAL'
                GROUP BY p.device_identifier
                ORDER BY p.device_identifier ASC
                ",
                [$brandId]
            );

            foreach ($punchDevices as $row) {
                $deviceId = trim((string) ($row['device_identifier'] ?? ''));
                if ($deviceId === '') {
                    continue;
                }

                if (isset($registry[$deviceId])) {
                    if (($registry[$deviceId]['branch'] ?? 'Unassigned') === 'Unassigned' && !empty($row['branch_name'])) {
                        $registry[$deviceId]['branch'] = trim((string) $row['branch_name']);
                        $registry[$deviceId]['location'] = trim((string) $row['branch_name']);
                    }
                    continue;
                }

                $branch = trim((string) ($row['branch_name'] ?? 'Unassigned')) ?: 'Unassigned';
                $registry[$deviceId] = [
                    'mapping_id' => 0,
                    'registered' => false,
                    'mapping_status' => 'detected',
                    'external_company_id' => '',
                    'external_device_id' => $deviceId,
                    'name' => $deviceId,
                    'code' => 'DEV-' . strtoupper(substr(preg_replace('/[^a-z0-9]/i', '', $deviceId), 0, 8)),
                    'branch' => $branch,
                    'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? ''),
                    'type' => 'Attendance Device',
                    'source_code' => 'attendance_punches',
                    'source_label' => 'Attendance Punches',
                    'ip' => '-',
                    'firmware' => '-',
                    'location' => $branch !== 'Unassigned' ? $branch : 'Detected from attendance punches',
                ];
            }
        }

        $punchStats = [];
        if ($this->tableExists('hrms_attendance_punches')) {
            $punchStats = $this->indexRowsByKey($this->fetchAll(
                "
                SELECT
                    device_identifier,
                    SUM(CASE WHEN DATE(punch_time) = ? THEN 1 ELSE 0 END) AS punch_logs_today,
                    SUM(CASE WHEN DATE(punch_time) = ? AND punch_type = 'check_in' THEN 1 ELSE 0 END) AS checkins_today,
                    SUM(CASE WHEN DATE(punch_time) = ? AND punch_type = 'check_out' THEN 1 ELSE 0 END) AS checkouts_today,
                    MAX(punch_time) AS last_punch_at,
                    MAX(CASE WHEN DATE(punch_time) = ? THEN punch_time ELSE NULL END) AS last_punch_today_at
                FROM hrms_attendance_punches
                WHERE brand_id = ?
                  AND device_identifier IS NOT NULL
                  AND device_identifier <> ''
                  AND device_identifier <> 'MANUAL'
                GROUP BY device_identifier
                ",
                [$targetDate, $targetDate, $targetDate, $targetDate, $brandId]
            ), 'device_identifier');
        }

        $importStats = [];
        if ($this->tableExists('hrms_external_attendance_imports')) {
            $importStats = $this->indexRowsByKey($this->fetchAll(
                "
                SELECT
                    i.external_device_id,
                    GROUP_CONCAT(DISTINCT i.source_code ORDER BY i.source_code SEPARATOR ',') AS source_codes,
                    MAX(i.source_code) AS source_code,
                    MAX(i.external_company_id) AS external_company_id,
                    MAX(b.branch_name) AS branch_name,
                    COUNT(*) AS total_imports,
                    SUM(CASE WHEN (i.attendance_date = ? OR DATE(COALESCE(i.check_in_time, i.check_out_time, i.external_created_at, i.created_at)) = ?) THEN 1 ELSE 0 END) AS import_logs_today,
                    SUM(CASE WHEN (i.attendance_date = ? OR DATE(COALESCE(i.check_in_time, i.check_out_time, i.external_created_at, i.created_at)) = ?) AND i.import_status IN ('processed','matched') THEN 1 ELSE 0 END) AS processed_today,
                    SUM(CASE WHEN (i.attendance_date = ? OR DATE(COALESCE(i.check_in_time, i.check_out_time, i.external_created_at, i.created_at)) = ?) AND i.import_status = 'failed' THEN 1 ELSE 0 END) AS failed_today,
                    SUM(CASE WHEN (i.attendance_date = ? OR DATE(COALESCE(i.check_in_time, i.check_out_time, i.external_created_at, i.created_at)) = ?) AND i.import_status = 'unmatched' THEN 1 ELSE 0 END) AS unmatched_today,
                    SUM(CASE WHEN i.import_status = 'failed' THEN 1 ELSE 0 END) AS failed_total,
                    MAX(COALESCE(i.check_out_time, i.check_in_time, i.external_created_at, i.updated_at, i.created_at)) AS last_activity_at,
                    MAX(CASE WHEN (i.attendance_date = ? OR DATE(COALESCE(i.check_in_time, i.check_out_time, i.external_created_at, i.created_at)) = ?) THEN COALESCE(i.check_out_time, i.check_in_time, i.external_created_at, i.updated_at, i.created_at) ELSE NULL END) AS last_activity_today_at
                FROM hrms_external_attendance_imports i
                LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = i.branch_id
                WHERE i.brand_id = ?
                  AND i.external_device_id IS NOT NULL
                  AND i.external_device_id <> ''
                GROUP BY i.external_device_id
                ",
                [$targetDate, $targetDate, $targetDate, $targetDate, $targetDate, $targetDate, $targetDate, $targetDate, $targetDate, $targetDate, $brandId]
            ), 'external_device_id');
        }

        $latestSync = $this->latestSyncRun($brandId);
        $lastCompanySync = $latestSync['finished_at'] ?? null;
        $lastSuccessfulSync = $this->latestSuccessfulSyncAt($brandId);
        $failedSyncRunsToday = $this->failedSyncRunsForDate($brandId, $targetDate);

        $devices = [];
        foreach ($registry as $deviceId => $base) {
            $punch = $punchStats[$deviceId] ?? [];
            $import = $importStats[$deviceId] ?? [];

            if (!empty($import['source_code']) && (($base['source_code'] ?? '') === 'attendance_device' || ($base['source_code'] ?? '') === 'attendance_punches')) {
                $base['source_code'] = (string) $import['source_code'];
                $base['source_label'] = $this->labelize((string) $import['source_code']);
                $base['type'] = stripos((string) $import['source_code'], 'face') !== false ? 'Face Terminal' : 'Attendance Device';
            }
            if (($base['branch'] ?? 'Unassigned') === 'Unassigned' && !empty($import['branch_name'])) {
                $base['branch'] = trim((string) $import['branch_name']);
                $base['location'] = trim((string) $import['branch_name']);
            }

            $importLogsToday = (int) ($import['import_logs_today'] ?? 0);
            $punchLogsToday = (int) ($punch['punch_logs_today'] ?? 0);
            $logsToday = max($importLogsToday, $punchLogsToday);
            $failedToday = (int) ($import['failed_today'] ?? 0);
            $failedCount = $failedToday + $failedSyncRunsToday;
            $lastAttendance = $this->maxDateTime([
                $import['last_activity_at'] ?? null,
                $punch['last_punch_at'] ?? null,
            ]);
            $lastTodayAttendance = $this->maxDateTime([
                $import['last_activity_today_at'] ?? null,
                $punch['last_punch_today_at'] ?? null,
            ]);
            $lastActivityForHealth = $lastTodayAttendance ?: $lastAttendance;
            $healthMeta = $this->deviceHealthMeta(
                $lastActivityForHealth,
                $lastSuccessfulSync,
                $logsToday,
                $failedCount,
                (string) ($base['mapping_status'] ?? 'active'),
                $targetDate
            );

            $device = array_merge($base, [
                'status' => $healthMeta['status'],
                'status_label' => $healthMeta['label'],
                'health_note' => $healthMeta['note'],
                'last_ping' => $this->timeAgoLabel($lastActivityForHealth),
                'last_sync' => $this->timeAgoLabel($lastCompanySync ?: $lastSuccessfulSync),
                'last_attendance_at' => $lastAttendance,
                'last_attendance_label' => $this->dateTimeLabel($lastAttendance),
                'last_attendance_today_at' => $lastTodayAttendance,
                'last_sync_at' => $lastCompanySync,
                'last_successful_sync_at' => $lastSuccessfulSync,
                'last_sync_status' => (string) ($latestSync['status'] ?? 'none'),
                'logs_today' => $logsToday,
                'import_logs_today' => $importLogsToday,
                'punch_logs_today' => $punchLogsToday,
                'processed_today' => (int) ($import['processed_today'] ?? 0),
                'failed_today' => $failedToday,
                'unmatched_today' => (int) ($import['unmatched_today'] ?? 0),
                'failed_syncs' => $failedCount,
                'failed_sync_runs_today' => $failedSyncRunsToday,
                'checkins_today' => (int) ($punch['checkins_today'] ?? 0),
                'checkouts_today' => (int) ($punch['checkouts_today'] ?? 0),
                'total_imports' => (int) ($import['total_imports'] ?? 0),
                'health' => $healthMeta['health'],
                'source_codes' => (string) ($import['source_codes'] ?? ($base['source_code'] ?? '')),
            ]);

            if (!$this->devicePassesFilters($device, $filters)) {
                continue;
            }

            $devices[] = $device;
        }

        usort($devices, static function ($a, $b) {
            $rank = ['offline' => 0, 'warning' => 1, 'online' => 2];
            $ar = $rank[(string) ($a['status'] ?? 'offline')] ?? 3;
            $br = $rank[(string) ($b['status'] ?? 'offline')] ?? 3;
            if ($ar !== $br) {
                return $ar <=> $br;
            }
            return strcmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });

        return $devices;
    }

    private function devicePassesFilters(array $device, array $filters): bool
    {
        $status = strtolower((string) ($filters['status'] ?? 'all'));
        $branch = (string) ($filters['branch'] ?? 'all');
        $type = (string) ($filters['type'] ?? 'all');
        $source = (string) ($filters['source_code'] ?? 'all');
        $search = strtolower(trim((string) ($filters['search'] ?? '')));

        if ($status !== '' && $status !== 'all' && strtolower((string) ($device['status'] ?? '')) !== $status) {
            return false;
        }
        if ($branch !== '' && $branch !== 'all' && (string) ($device['branch'] ?? '') !== $branch) {
            return false;
        }
        if ($type !== '' && $type !== 'all' && (string) ($device['type'] ?? '') !== $type) {
            return false;
        }
        if ($source !== '' && $source !== 'all') {
            $codes = ',' . strtolower((string) ($device['source_codes'] ?? $device['source_code'] ?? '')) . ',';
            if (strpos($codes, ',' . strtolower($source) . ',') === false) {
                return false;
            }
        }
        if ($search !== '') {
            $haystack = strtolower(implode(' ', [
                $device['name'] ?? '',
                $device['code'] ?? '',
                $device['external_device_id'] ?? '',
                $device['branch'] ?? '',
                $device['type'] ?? '',
                $device['source_label'] ?? '',
                $device['status_label'] ?? '',
            ]));
            if (strpos($haystack, $search) === false) {
                return false;
            }
        }

        return true;
    }

    private function buildDeviceAlerts(array $devices): array
    {
        $alerts = [];

        foreach ($devices as $device) {
            $status = (string) ($device['status'] ?? '');
            $label = (string) ($device['status_label'] ?? $status);
            $name = (string) ($device['name'] ?? 'Device');

            if ($status === 'offline') {
                $alerts[] = [
                    'tone' => 'red',
                    'icon' => 'wifi-off',
                    'title' => $name . ' is offline',
                    'message' => ($device['health_note'] ?? 'No attendance data has been received recently.') . ' Last data: ' . ($device['last_ping'] ?? 'never') . '.',
                ];
            } elseif ($status === 'warning') {
                $alerts[] = [
                    'tone' => 'orange',
                    'icon' => 'triangle-alert',
                    'title' => $name . ' needs review',
                    'message' => ($label !== 'Warning' ? $label . '. ' : '') . ($device['health_note'] ?? 'Attendance data is delayed or failed rows exist.'),
                ];
            }

            if (count($alerts) >= 5) {
                break;
            }
        }

        if (empty($alerts)) {
            $alerts[] = [
                'tone' => 'green',
                'icon' => 'check-circle-2',
                'title' => 'All monitored devices look healthy',
                'message' => 'Attendance data is being received for the monitored devices.',
            ];
        }

        return $alerts;
    }

    private function deviceHealthMeta($lastAttendance, $lastSuccessfulSync, int $logsToday, int $failedCount, string $mappingStatus, string $targetDate): array
    {
        $mappingStatus = strtolower(trim($mappingStatus));
        if ($mappingStatus === 'inactive') {
            return [
                'status' => 'offline',
                'label' => 'Inactive',
                'health' => 0,
                'note' => 'Device mapping is inactive.',
            ];
        }

        if ($lastAttendance === null || $lastAttendance === '') {
            return [
                'status' => 'offline',
                'label' => 'Unknown',
                'health' => 0,
                'note' => 'No attendance data has ever been received from this device.',
            ];
        }

        $lastTimestamp = strtotime((string) $lastAttendance);
        if ($lastTimestamp === false) {
            return [
                'status' => 'offline',
                'label' => 'Unknown',
                'health' => 0,
                'note' => 'Last attendance timestamp is invalid.',
            ];
        }

        $lastDate = date('Y-m-d', $lastTimestamp);
        $targetTimestamp = strtotime($targetDate . ' 23:59:59');
        $ageHours = $targetTimestamp ? max(0, (int) floor(($targetTimestamp - $lastTimestamp) / 3600)) : 999;
        $hasTargetDateData = $logsToday > 0 || $lastDate === $targetDate;
        $syncToday = false;
        if ($lastSuccessfulSync !== null && $lastSuccessfulSync !== '') {
            $syncToday = date('Y-m-d', strtotime((string) $lastSuccessfulSync)) === $targetDate;
        }

        if ($hasTargetDateData) {
            $health = 96;
            $status = 'online';
            $label = 'Online';
            $note = 'Attendance data has been received for the selected date.';
        } elseif ($syncToday) {
            $health = 68;
            $status = 'warning';
            $label = 'No Data Today';
            $note = 'Sync ran today, but no attendance records were received for this device.';
        } elseif ($ageHours <= 48) {
            $health = 58;
            $status = 'warning';
            $label = 'Delayed';
            $note = 'Attendance data was received recently, but not for the selected date.';
        } else {
            $health = 24;
            $status = 'offline';
            $label = 'Offline';
            $note = 'No recent attendance data has been received from this device.';
        }

        if ($failedCount > 0) {
            $health = max(0, $health - min(35, $failedCount * 7));
            if ($status === 'online') {
                $status = 'warning';
                $label = 'Data Errors';
                $note = 'Attendance data is arriving, but failed imports or sync failures need review.';
            }
        }

        return [
            'status' => $status,
            'label' => $label,
            'health' => (int) max(0, min(100, $health)),
            'note' => $note,
        ];
    }

    private function latestSyncRun($brandId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_external_attendance_sync_runs')) {
            return [];
        }

        $row = $this->fetchOne(
            "
            SELECT *
            FROM hrms_external_attendance_sync_runs
            WHERE brand_id = ?
            ORDER BY COALESCE(finished_at, started_at) DESC, id DESC
            LIMIT 1
            ",
            [$brandId]
        );

        if (empty($row)) {
            return [];
        }

        return $this->mapSyncRunRow($row);
    }

    private function latestSuccessfulSyncAt($brandId): ?string
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_external_attendance_sync_runs')) {
            return null;
        }

        $row = $this->fetchOne(
            "
            SELECT MAX(finished_at) AS last_sync_at
            FROM hrms_external_attendance_sync_runs
            WHERE brand_id = ?
              AND status = 'completed'
            ",
            [$brandId]
        );

        return !empty($row['last_sync_at']) ? (string) $row['last_sync_at'] : null;
    }

    private function failedSyncRunsForDate($brandId, string $date): int
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_external_attendance_sync_runs')) {
            return 0;
        }

        $row = $this->fetchOne(
            "
            SELECT COALESCE(SUM(failed_count), 0) AS failed_count
            FROM hrms_external_attendance_sync_runs
            WHERE brand_id = ?
              AND DATE(started_at) = ?
              AND status = 'failed'
            ",
            [$brandId, $date]
        );

        return (int) ($row['failed_count'] ?? 0);
    }

    private function fetchDeviceRecentImports($brandId, string $deviceId, int $limit = 8): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $deviceId === '' || !$this->tableExists('hrms_external_attendance_imports')) {
            return [];
        }

        $limit = $this->safeLimit($limit, 8, 20);
        $rows = $this->fetchAll(
            "
            SELECT
                id,
                source_code,
                external_record_id,
                external_employee_id,
                employee_code,
                external_employee_name,
                attendance_date,
                check_in_time,
                check_out_time,
                confidence,
                import_status,
                error_message,
                created_at,
                updated_at
            FROM hrms_external_attendance_imports
            WHERE brand_id = ?
              AND external_device_id = ?
            ORDER BY COALESCE(check_out_time, check_in_time, external_created_at, updated_at, created_at) DESC, id DESC
            LIMIT {$limit}
            ",
            [$brandId, $deviceId]
        );

        $mapped = [];
        foreach ($rows as $row) {
            $time = $this->maxDateTime([$row['check_out_time'] ?? null, $row['check_in_time'] ?? null, $row['updated_at'] ?? null, $row['created_at'] ?? null]);
            $mapped[] = [
                'id' => (int) ($row['id'] ?? 0),
                'employee' => trim((string) ($row['external_employee_name'] ?? $row['employee_code'] ?? $row['external_employee_id'] ?? 'Employee')) ?: 'Employee',
                'employee_code' => trim((string) ($row['employee_code'] ?? $row['external_employee_id'] ?? '-')) ?: '-',
                'source' => $this->labelize((string) ($row['source_code'] ?? 'attendance')),
                'attendance_date' => (string) ($row['attendance_date'] ?? ''),
                'time' => $this->dateTimeLabel($time),
                'status' => (string) ($row['import_status'] ?? ''),
                'confidence' => (float) ($row['confidence'] ?? 0),
                'error_message' => (string) ($row['error_message'] ?? ''),
            ];
        }

        return $mapped;
    }

    private function fetchDeviceRecentPunches($brandId, string $deviceId, int $limit = 8): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $deviceId === '' || !$this->tableExists('hrms_attendance_punches')) {
            return [];
        }

        $limit = $this->safeLimit($limit, 8, 20);
        $rows = $this->fetchAll(
            "
            SELECT
                p.id,
                p.user_id,
                p.punch_type,
                p.punch_time,
                p.biometric_code,
                p.external_punch_id,
                u.display_name,
                u.employee_code
            FROM hrms_attendance_punches p
            LEFT JOIN hrms_users u ON u.id = p.user_id
            WHERE p.brand_id = ?
              AND p.device_identifier = ?
            ORDER BY p.punch_time DESC, p.id DESC
            LIMIT {$limit}
            ",
            [$brandId, $deviceId]
        );

        $mapped = [];
        foreach ($rows as $row) {
            $mapped[] = [
                'id' => (int) ($row['id'] ?? 0),
                'employee' => trim((string) ($row['display_name'] ?? 'Employee')) ?: 'Employee',
                'employee_code' => trim((string) ($row['employee_code'] ?? $row['biometric_code'] ?? '-')) ?: '-',
                'punch_type' => $this->labelize((string) ($row['punch_type'] ?? 'punch')),
                'punch_time' => $this->dateTimeLabel($row['punch_time'] ?? null),
                'external_punch_id' => (string) ($row['external_punch_id'] ?? ''),
            ];
        }

        return $mapped;
    }

    private function fetchRecentSyncRuns($brandId, string $sourceCode = '', int $limit = 5): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_external_attendance_sync_runs')) {
            return [];
        }

        $limit = $this->safeLimit($limit, 5, 20);
        $params = [$brandId];
        $where = 'brand_id = ?';
        $sourceCode = trim($sourceCode);
        if ($sourceCode !== '' && $sourceCode !== 'unknown' && $sourceCode !== 'attendance_punches') {
            $where .= ' AND source_code = ?';
            $params[] = $sourceCode;
        }

        $rows = $this->fetchAll(
            "
            SELECT *
            FROM hrms_external_attendance_sync_runs
            WHERE {$where}
            ORDER BY COALESCE(finished_at, started_at) DESC, id DESC
            LIMIT {$limit}
            ",
            $params
        );

        $mapped = [];
        foreach ($rows as $row) {
            $mapped[] = $this->mapSyncRunRow($row);
        }

        return $mapped;
    }

    private function mapSyncRunRow(array $row): array
    {
        $started = $row['started_at'] ?? null;
        $finished = $row['finished_at'] ?? null;
        $duration = '-';
        if ($started && $finished) {
            $seconds = max(0, strtotime((string) $finished) - strtotime((string) $started));
            $duration = $seconds . ' sec';
        }

        $durationSeconds = 0;
        if ($started && $finished) {
            $durationSeconds = max(0, strtotime((string) $finished) - strtotime((string) $started));
        }

        $status = (string) ($row['status'] ?? '');
        $failed = (int) ($row['failed_count'] ?? 0);
        $unmatched = (int) ($row['unmatched_count'] ?? 0);
        $statusTone = 'slate';
        if ($status === 'completed') {
            $statusTone = ($failed > 0 || $unmatched > 0) ? 'amber' : 'emerald';
        } elseif ($status === 'failed') {
            $statusTone = 'red';
        } elseif ($status === 'running') {
            $statusTone = 'blue';
        } elseif ($status === 'skipped') {
            $statusTone = 'slate';
        }

        return [
            'id' => (int) ($row['id'] ?? 0),
            'run_no' => 'SYNC-' . str_pad((string) ((int) ($row['id'] ?? 0)), 5, '0', STR_PAD_LEFT),
            'source_code' => (string) ($row['source_code'] ?? ''),
            'source' => $this->labelize((string) ($row['source_code'] ?? 'attendance')),
            'source_label' => $this->labelize((string) ($row['source_code'] ?? 'attendance')),
            'external_company_id' => (string) ($row['external_company_id'] ?? ''),
            'sync_mode_raw' => (string) ($row['sync_mode'] ?? 'manual'),
            'sync_mode' => $this->labelize((string) ($row['sync_mode'] ?? 'manual')),
            'requested_employee_id' => (string) ($row['requested_employee_id'] ?? ''),
            'status' => $status,
            'status_label' => $this->labelize($status !== '' ? $status : 'unknown'),
            'status_tone' => $statusTone,
            'started_raw' => $started ? (string) $started : '',
            'finished_raw' => $finished ? (string) $finished : '',
            'started_at' => $this->dateTimeLabel($started),
            'started_label' => $this->dateTimeLabel($started),
            'finished_at' => $finished ? (string) $finished : null,
            'finished_label' => $this->dateTimeLabel($finished),
            'duration' => $duration,
            'duration_seconds' => $durationSeconds,
            'imported_count' => (int) ($row['imported_count'] ?? 0),
            'updated_count' => (int) ($row['updated_count'] ?? 0),
            'skipped_count' => (int) ($row['skipped_count'] ?? 0),
            'unmatched_count' => (int) ($row['unmatched_count'] ?? 0),
            'failed_count' => (int) ($row['failed_count'] ?? 0),
            'total_processed' => (int) ($row['imported_count'] ?? 0) + (int) ($row['updated_count'] ?? 0) + (int) ($row['skipped_count'] ?? 0) + (int) ($row['unmatched_count'] ?? 0) + (int) ($row['failed_count'] ?? 0),
            'error_message' => (string) ($row['error_message'] ?? ''),
            'summary_json' => $this->decodeJsonObject($row['summary_json'] ?? null),
        ];
    }


    private function normaliseSyncRunFilters(array $filters): array
    {
        $status = strtolower(trim((string) ($filters['status'] ?? 'all')));
        $mode = strtolower(trim((string) ($filters['sync_mode'] ?? $filters['mode'] ?? 'all')));
        $source = trim((string) ($filters['source_code'] ?? 'all'));
        $date = trim((string) ($filters['date'] ?? ''));
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));

        if ($date !== '') {
            $dateFrom = $date;
            $dateTo = $date;
        }

        return [
            'date' => $date,
            'date_from' => $this->validDate($dateFrom) ? $dateFrom : '',
            'date_to' => $this->validDate($dateTo) ? $dateTo : '',
            'status' => in_array($status, ['all', 'running', 'completed', 'failed', 'skipped', 'partial'], true) ? $status : 'all',
            'sync_mode' => $mode !== '' ? $mode : 'all',
            'source_code' => $source !== '' ? $source : 'all',
            'source_code' => trim((string) ($filters['source_code'] ?? 'all')) ?: 'all',
            'search' => trim((string) ($filters['search'] ?? '')),
            'limit' => $this->safeLimit($filters['limit'] ?? 100, 100, 500),
        ];
    }

    private function fetchSyncRunRows($brandId, array $filters): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_external_attendance_sync_runs')) {
            return [];
        }

        $limit = $this->safeLimit($filters['limit'] ?? 100, 100, 500);
        $where = ['brand_id = ?'];
        $params = [$brandId];

        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(started_at) >= ?';
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(started_at) <= ?';
            $params[] = $filters['date_to'];
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            if ($filters['status'] === 'partial') {
                $where[] = "status = 'completed' AND (failed_count > 0 OR unmatched_count > 0)";
            } else {
                $where[] = 'status = ?';
                $params[] = $filters['status'];
            }
        }

        if (!empty($filters['source_code']) && $filters['source_code'] !== 'all') {
            $where[] = 'source_code = ?';
            $params[] = $filters['source_code'];
        }

        if (!empty($filters['sync_mode']) && $filters['sync_mode'] !== 'all') {
            $where[] = 'sync_mode = ?';
            $params[] = $filters['sync_mode'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(CAST(id AS CHAR) LIKE ? OR source_code LIKE ? OR external_company_id LIKE ? OR requested_employee_id LIKE ? OR error_message LIKE ?)';
            $like = '%' . $filters['search'] . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $rows = $this->fetchAll(
            "
            SELECT *
            FROM hrms_external_attendance_sync_runs
            WHERE " . implode(' AND ', $where) . "
            ORDER BY COALESCE(finished_at, started_at) DESC, id DESC
            LIMIT {$limit}
            ",
            $params
        );

        $mapped = [];
        foreach ($rows as $row) {
            $mapped[] = $this->mapSyncRunRow($row);
        }

        return $mapped;
    }

    private function fetchSyncRunRelatedImports($brandId, string $sourceCode, string $startedAt, string $finishedAt, int $limit = 12): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_external_attendance_imports')) {
            return [];
        }

        $limit = $this->safeLimit($limit, 12, 30);
        $where = ['brand_id = ?'];
        $params = [$brandId];

        if ($sourceCode !== '') {
            $where[] = 'source_code = ?';
            $params[] = $sourceCode;
        }

        $startValid = strtotime($startedAt) !== false;
        $finishValid = strtotime($finishedAt) !== false;
        if ($startValid && $finishValid) {
            $where[] = 'created_at BETWEEN ? AND ?';
            $params[] = $startedAt;
            $params[] = $finishedAt;
        } elseif ($startValid) {
            $where[] = 'DATE(created_at) = ?';
            $params[] = date('Y-m-d', strtotime($startedAt));
        }

        $rows = $this->fetchAll(
            "
            SELECT id, external_record_id, external_employee_id, external_employee_name, employee_code,
                   external_device_id, attendance_date, check_in_time, check_out_time, import_status,
                   confidence, error_message, created_at, updated_at
            FROM hrms_external_attendance_imports
            WHERE " . implode(' AND ', $where) . "
            ORDER BY id DESC
            LIMIT {$limit}
            ",
            $params
        );

        $mapped = [];
        foreach ($rows as $row) {
            $time = $this->maxDateTime([$row['check_out_time'] ?? null, $row['check_in_time'] ?? null, $row['updated_at'] ?? null, $row['created_at'] ?? null]);
            $mapped[] = [
                'id' => (int) ($row['id'] ?? 0),
                'external_record_id' => (string) ($row['external_record_id'] ?? ''),
                'employee' => trim((string) ($row['external_employee_name'] ?? $row['employee_code'] ?? $row['external_employee_id'] ?? 'Employee')) ?: 'Employee',
                'employee_code' => trim((string) ($row['employee_code'] ?? $row['external_employee_id'] ?? '-')) ?: '-',
                'device_id' => trim((string) ($row['external_device_id'] ?? '-')) ?: '-',
                'attendance_date' => (string) ($row['attendance_date'] ?? ''),
                'time' => $this->dateTimeLabel($time),
                'status' => (string) ($row['import_status'] ?? ''),
                'confidence' => (float) ($row['confidence'] ?? 0),
                'error_message' => (string) ($row['error_message'] ?? ''),
            ];
        }

        return $mapped;
    }

    private function buildSyncRunAlerts(array $run): array
    {
        if (empty($run)) {
            return [];
        }

        $alerts = [];
        $status = strtolower((string) ($run['status'] ?? ''));
        $failed = (int) ($run['failed_count'] ?? 0);
        $unmatched = (int) ($run['unmatched_count'] ?? 0);
        $imported = (int) ($run['imported_count'] ?? 0);

        if ($status === 'failed') {
            $alerts[] = [
                'type' => 'red',
                'title' => 'Sync failed',
                'message' => trim((string) ($run['error_message'] ?? 'The attendance sync failed. Check source API/device connection and retry.')) ?: 'The attendance sync failed. Check source API/device connection and retry.',
            ];
        }

        if ($status === 'completed' && ($failed > 0 || $unmatched > 0)) {
            $alerts[] = [
                'type' => 'amber',
                'title' => 'Completed with review items',
                'message' => $failed . ' failed and ' . $unmatched . ' unmatched records need review.',
            ];
        }

        if ($status === 'completed' && $imported === 0 && $failed === 0 && $unmatched === 0) {
            $alerts[] = [
                'type' => 'blue',
                'title' => 'No attendance data imported',
                'message' => 'Sync completed, but no new attendance records were received from this source.',
            ];
        }

        if ($status === 'running') {
            $alerts[] = [
                'type' => 'cyan',
                'title' => 'Sync is running',
                'message' => 'This sync has started but does not have a finished timestamp yet.',
            ];
        }

        return $alerts;
    }

    private function decodeJsonObject($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function validDate(string $date): bool
    {
        if ($date === '') {
            return false;
        }

        $ts = strtotime($date);
        return $ts !== false && date('Y-m-d', $ts) === $date;
    }

    private function durationLabel(int $seconds): string
    {
        if ($seconds <= 0) {
            return '-';
        }

        if ($seconds < 60) {
            return $seconds . ' sec';
        }

        $minutes = (int) floor($seconds / 60);
        $left = $seconds % 60;
        if ($minutes < 60) {
            return $minutes . 'm' . ($left > 0 ? ' ' . $left . 's' : '');
        }

        $hours = (int) floor($minutes / 60);
        $remaining = $minutes % 60;

        return $hours . 'h' . ($remaining > 0 ? ' ' . $remaining . 'm' : '');
    }

    private function fetchAuditRows($brandId, array $filters): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableExists('hrms_audit_logs')) {
            return [];
        }

        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 200);
        $where = ['a.brand_id = ?'];
        $params = [$brandId];

        if (!empty($filters['module'])) {
            $where[] = 'a.module_key = ?';
            $params[] = $filters['module'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(a.action_key LIKE ? OR a.module_key LIKE ? OR u.display_name LIKE ? OR a.record_table LIKE ?)';
            $like = '%' . $filters['search'] . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);

        return $this->fetchAll(
            "
            SELECT
                a.*,
                u.display_name
            FROM hrms_audit_logs a
            LEFT JOIN hrms_users u ON u.id = a.user_id
            WHERE {$whereSql}
            ORDER BY a.created_at DESC, a.id DESC
            LIMIT {$limit}
            ",
            $params
        );
    }

    private function mapAuditRow(array $row): array
    {
        $user = trim((string) ($row['display_name'] ?? 'System'));
        if ($user === '') {
            $user = 'System';
        }

        $oldData = $this->decodeJsonMap($row['old_data'] ?? null);
        $newData = $this->decodeJsonMap($row['new_data'] ?? null);
        $module = $this->labelize((string) ($row['module_key'] ?? 'system'));
        $action = $this->labelize((string) ($row['action_key'] ?? 'updated'));
        $recordLabel = trim((string) ($row['record_table'] ?? ''));
        $recordId = trim((string) ($row['record_id'] ?? ''));

        $description = $action . ' in ' . $module;
        if ($recordLabel !== '') {
            $description .= ' (' . $this->labelize($recordLabel);
            if ($recordId !== '') {
                $description .= ' #' . $recordId;
            }
            $description .= ')';
        }

        return [
            'id' => 'ACT-' . (int) ($row['id'] ?? 0),
            'numeric_id' => (int) ($row['id'] ?? 0),
            'time' => !empty($row['created_at']) ? date('M j, Y g:i A', strtotime((string) $row['created_at'])) : '-',
            'user' => $user,
            'avatar' => $this->initials($user),
            'role' => trim((string) ($row['role_name'] ?? 'HRMS User')) ?: 'HRMS User',
            'module' => $module,
            'module_key' => (string) ($row['module_key'] ?? ''),
            'action' => $action,
            'action_key' => (string) ($row['action_key'] ?? ''),
            'description' => $description,
            'status' => 'Success',
            'record_table' => (string) ($row['record_table'] ?? ''),
            'record_id' => (string) ($row['record_id'] ?? ''),
            'ip' => trim((string) ($row['ip_address'] ?? '-')) ?: '-',
            'device' => trim((string) ($row['user_agent'] ?? '-')) ?: '-',
            'old_value' => $oldData,
            'new_value' => $newData,
            'reason' => $newData ? 'Audit record captured from HRMS action log.' : 'No after-state stored for this action.',
        ];
    }

    private function buildActivityFilterOptions(array $activityLogs): array
    {
        $modules = [];
        $users = [];
        $actions = [];
        $roles = [];

        foreach ($activityLogs as $log) {
            if (!empty($log['module_key'])) {
                $modules[$log['module_key']] = $log['module'] ?? $this->labelize((string) $log['module_key']);
            } elseif (!empty($log['module'])) {
                $modules[$log['module']] = $log['module'];
            }
            if (!empty($log['user'])) {
                $users[$log['user']] = $log['user'];
            }
            if (!empty($log['action'])) {
                $actions[$log['action']] = $log['action'];
            }
            if (!empty($log['role'])) {
                $roles[$log['role']] = $log['role'];
            }
        }

        asort($modules);
        sort($users);
        sort($actions);
        sort($roles);

        return [
            'modules' => $modules,
            'users' => array_values($users),
            'actions' => array_values($actions),
            'roles' => array_values($roles),
        ];
    }

    private function normaliseFaceFilters(array $filters): array
    {
        $date = trim((string) ($filters['date'] ?? ''));
        if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = '';
        }

        return [
            'date' => $date,
            'status' => trim((string) ($filters['status'] ?? '')),
            'result' => strtolower(trim((string) ($filters['result'] ?? 'all'))) ?: 'all',
            'confidence' => strtolower(trim((string) ($filters['confidence'] ?? 'all'))) ?: 'all',
            'branch' => trim((string) ($filters['branch'] ?? 'all')) ?: 'all',
            'department' => trim((string) ($filters['department'] ?? 'all')) ?: 'all',
            'employee' => trim((string) ($filters['employee'] ?? 'all')) ?: 'all',
            'source_code' => trim((string) ($filters['source_code'] ?? 'all')) ?: 'all',
            'search' => trim((string) ($filters['search'] ?? '')),
            'limit' => $this->safeLimit($filters['limit'] ?? 100, 100, 500),
        ];
    }

    private function normaliseDeviceFilters(array $filters): array
    {
        $date = trim((string) ($filters['date'] ?? ''));
        if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = '';
        }

        return [
            'date' => $date,
            'search' => trim((string) ($filters['search'] ?? '')),
            'status' => strtolower(trim((string) ($filters['status'] ?? 'all'))) ?: 'all',
            'branch' => trim((string) ($filters['branch'] ?? 'all')) ?: 'all',
            'type' => trim((string) ($filters['type'] ?? 'all')) ?: 'all',
            'source_code' => trim((string) ($filters['source_code'] ?? 'all')) ?: 'all',
            'limit' => $this->safeLimit($filters['limit'] ?? 500, 500, 1000),
        ];
    }

    private function normaliseActivityFilters(array $filters): array
    {
        return [
            'module' => trim((string) ($filters['module'] ?? '')),
            'search' => trim((string) ($filters['search'] ?? '')),
            'limit' => $this->safeLimit($filters['limit'] ?? 50, 50, 200),
        ];
    }

    private function decodeJsonMap($value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function indexRowsByKey(array $rows, string $key): array
    {
        $indexed = [];

        foreach ($rows as $row) {
            $indexed[(string) ($row[$key] ?? '')] = $row;
        }

        return $indexed;
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $initials = '';

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $initials .= strtoupper(substr($part, 0, 1));
            if (strlen($initials) >= 2) {
                break;
            }
        }

        return $initials !== '' ? $initials : '?';
    }

    private function labelize(string $value): string
    {
        $value = str_replace(['.', '_', '-'], ' ', strtolower(trim($value)));

        return ucwords($value);
    }

    private function maxDateTime(array $values): ?string
    {
        $best = null;
        $bestTs = 0;

        foreach ($values as $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $ts = strtotime((string) $value);
            if ($ts !== false && $ts > $bestTs) {
                $bestTs = $ts;
                $best = (string) $value;
            }
        }

        return $best;
    }

    private function dateTimeLabel($value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $timestamp = strtotime((string) $value);
        if ($timestamp === false) {
            return '-';
        }

        return date('M j, Y g:i A', $timestamp);
    }

    private function timeAgoLabel($value): string
    {
        if ($value === null || $value === '') {
            return 'never';
        }

        $timestamp = strtotime((string) $value);
        if ($timestamp === false) {
            return 'unknown';
        }

        $seconds = max(0, time() - $timestamp);
        if ($seconds < 60) {
            return $seconds . ' sec ago';
        }

        $minutes = (int) floor($seconds / 60);
        if ($minutes < 60) {
            return $minutes . ' min ago';
        }

        $hours = (int) floor($minutes / 60);
        if ($hours < 24) {
            return $hours . ' hr ago';
        }

        $days = (int) floor($hours / 24);

        return $days . ' day' . ($days === 1 ? '' : 's') . ' ago';
    }

    private function tableExists(string $table): bool
    {
        if (isset($this->tableExistsCache[$table])) {
            return $this->tableExistsCache[$table];
        }

        try {
            $safe = $this->db->real_escape_string($table);
            $result = $this->db->query("SHOW TABLES LIKE '{$safe}'");
            $exists = $result && $result->num_rows > 0;
            if ($result) {
                $result->free();
            }
        } catch (Throwable $e) {
            $exists = false;
        }

        $this->tableExistsCache[$table] = $exists;

        return $exists;
    }
}
