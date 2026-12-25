<?php

namespace App\Models\HRMS;

use RuntimeException;
use App\Models\HRMS\HRMSOrganizationModel;
use App\Services\HRMS\Attendance\AttendanceApiClient;

class HRMSAttendanceModel extends HRMSBaseModel
{
    private ?HRMSOrganizationModel $organizationModel = null;
    private ?AttendanceApiClient $attendanceApiClient = null;

    protected array $attendanceTables = [
        'daily_attendance'       => 'hrms_daily_attendance',
        'attendance_punches'     => 'hrms_attendance_punches',
        'corrections'            => 'hrms_attendance_corrections',
        'correction_notes'       => 'hrms_attendance_correction_notes',
        'daily_rollups'          => 'hrms_attendance_daily_rollups',
        'locations'              => 'hrms_attendance_locations',
        'manual_batches'         => 'hrms_manual_attendance_batches',
        'manual_items'           => 'hrms_manual_attendance_items',
        'monthly_summaries'      => 'hrms_monthly_attendance_summaries',
        'shifts'                 => 'hrms_shifts',
        'shift_assignments'      => 'hrms_user_shift_assignments',
        'v_daily'                => 'hrms_v_daily_attendance',
        'v_manual_items'         => 'hrms_v_manual_attendance_items',
        'v_corrections'          => 'hrms_v_attendance_corrections',
        'v_monthly_summaries'    => 'hrms_v_monthly_attendance_summaries',
        'external_company_mappings'  => 'hrms_external_company_mappings',
        'external_device_mappings'   => 'hrms_external_device_mappings',
        'external_employee_mappings' => 'hrms_external_employee_mappings',
        'external_imports'           => 'hrms_external_attendance_imports',
        'external_sync_runs'         => 'hrms_external_attendance_sync_runs',
        'evidence_segments'          => 'hrms_attendance_evidence_segments',
    ];

    protected array $attendanceStatuses = [
        'present',
        'late',
        'absent',
        'half_day',
        'on_leave',
        'week_off',
        'holiday',
        'work_from_home',
        'missed_punch',
    ];

    protected array $correctionStatuses = [
        'pending',
        'approved',
        'rejected',
        'cancelled',
    ];
    protected array $correctionTypes = [

        'check_in',
        'check_out',
        'both',
        'status',
        'shift',
        'full_day',
    ];

    protected function attendanceTable(string $key): string
    {
        if (!isset($this->attendanceTables[$key])) {
            throw new RuntimeException("Unknown HRMS attendance table key: {$key}");
        }

        return $this->attendanceTables[$key];
    }


    /* -------------------------------------------------------------------------
     * External attendance sync via the configured AttendanceApiClient.
     * Legacy public method names remain compatibility entry points only.
     * ---------------------------------------------------------------------- */

    /**
     * Legacy method name retained for deployed clients and scheduled callers.
     * HTTP is the only device-event transport; never fall back to a device DB.
     */
    public function syncDeviceDatabaseAttendance(int $brandId, array $options = []): array
    {
        $result = $this->syncAttendanceApiEvents($brandId, $options);
        // Preserve the legacy summary key alongside the HTTP API result fields.
        if (isset($result['data']) && is_array($result['data'])) {
            $branchId = $this->positiveInt($options['branch_id'] ?? null);
            $result['data']['branch_id'] = $branchId > 0 ? $branchId : null;
        }
        return $result;
    }

    /**
     * HTTP Attendance API sync.
     *
     * This is the new transport boundary for hardware attendance. The external
     * Attendance system supplies raw punch events only. HRMS keeps ownership of
     * employee mapping, shift/rule calculation and daily/monthly attendance.
     *
     * The source_code intentionally remains `attendance_device_db` during the
     * transition so existing import/punch idempotency keys continue to match
     * records imported previously through the direct DB connector.
     */
    public function syncAttendanceApiEvents(int $brandId, array $options = []): array
    {
        $brandId = $this->positiveInt($brandId);
        $sourceCode = 'attendance_device_db';
        $syncMode = $this->safeString($options['sync_mode'] ?? 'manual');
        $syncMode = in_array($syncMode, ['manual', 'peak', 'normal', 'reconciliation', 'employee'], true) ? $syncMode : 'manual';
        $factorUserFilter = $this->positiveInt($options['factor_user_id'] ?? ($options['employee_id'] ?? null));
        $branchFilter = $this->positiveInt($options['branch_id'] ?? null);
        $dateFrom = $this->normalDate($options['date_from'] ?? ($options['from_date'] ?? ($options['date'] ?? null)), date('Y-m-d'));
        $dateTo = $this->normalDate($options['date_to'] ?? ($options['to_date'] ?? ($options['date'] ?? null)), $dateFrom);
        $afterId = $this->positiveInt($options['after_id'] ?? ($options['cursor'] ?? null));
        $client = $this->attendanceApiClient();
        $limit = $this->safeLimit(
            $options['limit'] ?? $client->getBatchSize(),
            $client->getBatchSize(),
            5000
        );

        if ($brandId <= 0) {
            return $this->failResult('Invalid brand selected for Attendance API sync.');
        }
        if (!$client->isConfigured()) {
            return $this->failResult('Attendance API is not configured. Set ATTENDANCE_API_BASE_URL.');
        }
        if (strtotime($dateTo) < strtotime($dateFrom)) {
            $dateTo = $dateFrom;
        }

        $companyMappings = $this->getDeviceDbCompanyMappings($brandId, $sourceCode);
        if (empty($companyMappings)) {
            return $this->failResult('No active attendance company mapping found for this brand.');
        }

        $summary = array(
            'transport' => 'http_api',
            'source_code' => $sourceCode,
            'sync_mode' => $syncMode,
            'brand_id' => $brandId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'after_id' => $afterId > 0 ? $afterId : null,
            'companies' => array(),
            'rows_received' => 0,
            'rows_valid' => 0,
            'invalid_count' => 0,
            'imported_count' => 0,
            'updated_count' => 0,
            'skipped_count' => 0,
            'unmatched_count' => 0,
            'failed_count' => 0,
            'devices_synced' => 0,
            'acknowledged_count' => 0,
            'acknowledgement_failed' => false,
            'next_cursor' => null,
            'has_more' => false,
            'message' => '',
        );

        foreach ($companyMappings as $mapping) {
            $externalCompanyId = $this->safeString($mapping['external_company_id'] ?? '');
            if ($externalCompanyId === '') {
                continue;
            }

            $lock = $this->startFaceSyncRun(
                $brandId,
                $sourceCode,
                $externalCompanyId,
                $syncMode,
                $factorUserFilter > 0 ? (string) $factorUserFilter : ''
            );

            if (empty($lock['started'])) {
                $summary['skipped_count']++;
                $summary['companies'][] = array(
                    'external_company_id' => $externalCompanyId,
                    'status' => 'skipped',
                    'message' => $lock['message'] ?? 'Another attendance sync is already running.',
                );
                continue;
            }

            $runId = (int) ($lock['run_id'] ?? 0);
            $companySummary = array(
                'external_company_id' => $externalCompanyId,
                'status' => 'running',
                'rows_received' => 0,
                'rows_valid' => 0,
                'invalid_count' => 0,
                'imported_count' => 0,
                'updated_count' => 0,
                'skipped_count' => 0,
                'unmatched_count' => 0,
                'failed_count' => 0,
                'devices_synced' => 0,
                'acknowledged_count' => 0,
                'acknowledgement_failed' => false,
                'next_cursor' => null,
                'has_more' => false,
                'errors' => array(),
            );

            try {
                $currentAfterId = $afterId;
                $pageNumber = 0;
                $maxPages = 100;
                $hasMore = false;

                do {
                    $pageNumber++;
                    $query = array(
                        'brand_id' => $externalCompanyId,
                        'branch_id' => $branchFilter > 0 ? $branchFilter : null,
                        'factor_user_id' => $factorUserFilter > 0 ? $factorUserFilter : null,
                        'after_id' => $currentAfterId > 0 ? $currentAfterId : null,
                        'limit' => $limit,
                    );

                    if ($dateFrom === $dateTo) {
                        $query['date'] = $dateFrom;
                    } else {
                        $query['from'] = $dateFrom;
                        $query['to'] = $dateTo;
                    }

                    $apiResult = $client->getEvents($query);
                    $rawEvents = is_array($apiResult['events'] ?? null) ? $apiResult['events'] : array();
                    $companySummary['rows_received'] += count($rawEvents);
                    $summary['rows_received'] += count($rawEvents);

                    $normalized = $this->normalizeAttendanceApiEvents($rawEvents, $externalCompanyId);
                    $events = $normalized['events'];
                    $acknowledgements = $normalized['acknowledgements'];
                    $companySummary['rows_valid'] += count($events);
                    $companySummary['invalid_count'] += (int) $normalized['invalid_count'];
                    $companySummary['failed_count'] += (int) $normalized['invalid_count'];
                    $companySummary['errors'] = array_merge($companySummary['errors'], $normalized['errors']);
                    $summary['rows_valid'] += count($events);
                    $summary['invalid_count'] += (int) $normalized['invalid_count'];
                    $summary['failed_count'] += (int) $normalized['invalid_count'];

                    $devicesSynced = $this->syncAttendanceApiDeviceMappings($brandId, $mapping, $events, $sourceCode);
                    $companySummary['devices_synced'] += $devicesSynced;
                    $summary['devices_synced'] += $devicesSynced;

                    $groups = $this->groupDeviceDbEventsByUserDate($events);
                    foreach ($groups as $groupRows) {
                        $result = $this->importAttendanceApiGroup($brandId, $mapping, $groupRows, $sourceCode);
                        foreach (array('imported_count', 'updated_count', 'skipped_count', 'unmatched_count', 'failed_count') as $key) {
                            $value = (int) ($result[$key] ?? 0);
                            $companySummary[$key] += $value;
                            $summary[$key] += $value;
                        }
                        if (!empty($result['errors']) && is_array($result['errors'])) {
                            $companySummary['errors'] = array_merge($companySummary['errors'], $result['errors']);
                        }
                        if (!empty($result['acknowledgements']) && is_array($result['acknowledgements'])) {
                            $acknowledgements = array_merge($acknowledgements, $result['acknowledgements']);
                        }
                    }

                    $acknowledgements = $this->deduplicateAttendanceAcknowledgements($acknowledgements);
                    if (!empty($acknowledgements)) {
                        try {
                            $ackResult = $client->acknowledgeEvents($acknowledgements);
                            $acknowledged = !empty($ackResult['success']) ? count($acknowledgements) : 0;
                            $companySummary['acknowledged_count'] += $acknowledged;
                            $summary['acknowledged_count'] += $acknowledged;
                        } catch (\Throwable $ackError) {
                            $companySummary['acknowledgement_failed'] = true;
                            $summary['acknowledgement_failed'] = true;
                            $companySummary['errors'][] = 'Attendance API acknowledgement failed: ' . $ackError->getMessage();
                        }
                    }

                    $pagination = is_array($apiResult['pagination'] ?? null) ? $apiResult['pagination'] : array();
                    $nextCursor = $this->positiveInt($pagination['next_cursor'] ?? null);
                    $hasMore = !empty($pagination['has_more']);
                    $companySummary['next_cursor'] = $nextCursor > 0 ? $nextCursor : null;
                    $companySummary['has_more'] = $hasMore;

                    if ($nextCursor > 0) {
                        $summary['next_cursor'] = max((int) ($summary['next_cursor'] ?? 0), $nextCursor);
                    }

                    if (!$hasMore) {
                        break;
                    }

                    if ($nextCursor <= 0 || $nextCursor <= $currentAfterId) {
                        $companySummary['errors'][] = 'Attendance API returned has_more=true without an advancing next_cursor; pagination stopped safely.';
                        $companySummary['has_more'] = true;
                        $summary['has_more'] = true;
                        break;
                    }

                    $currentAfterId = $nextCursor;
                } while ($pageNumber < $maxPages);

                if ($hasMore && $pageNumber >= $maxPages) {
                    $companySummary['errors'][] = 'Attendance API pagination stopped at the safety limit of ' . $maxPages . ' pages.';
                    $companySummary['has_more'] = true;
                    $summary['has_more'] = true;
                }

                if (!empty($companySummary['has_more'])) {
                    $summary['has_more'] = true;
                }

                $companySummary['status'] = 'completed';
                $this->finishFaceSyncRun($runId, 'completed', $companySummary);
            } catch (\Throwable $e) {
                $companySummary['status'] = 'failed';
                $companySummary['failed_count']++;
                $companySummary['errors'][] = $e->getMessage();
                $summary['failed_count']++;
                $this->finishFaceSyncRun($runId, 'failed', $companySummary, $e->getMessage());
            }

            $summary['companies'][] = $companySummary;
        }

        $completedCompanies = 0;
        $failedCompanies = 0;
        $skippedCompanies = 0;
        foreach ($summary['companies'] as $company) {
            $status = strtolower(trim((string) ($company['status'] ?? '')));
            if ($status === 'completed') {
                $completedCompanies++;
            } elseif ($status === 'failed') {
                $failedCompanies++;
            } elseif ($status === 'skipped') {
                $skippedCompanies++;
            }
        }

        $summary['company_completed_count'] = $completedCompanies;
        $summary['company_failed_count'] = $failedCompanies;
        $summary['company_skipped_count'] = $skippedCompanies;
        $summary['partial_failure'] = $failedCompanies > 0
            || (int) $summary['failed_count'] > 0
            || !empty($summary['acknowledgement_failed'])
            || !empty($summary['has_more']);

        $summary['message'] = 'Attendance API sync completed. Received ' . (int) $summary['rows_received']
            . ', valid ' . (int) $summary['rows_valid']
            . ', imported ' . (int) $summary['imported_count']
            . ', updated ' . (int) $summary['updated_count']
            . ', unmatched ' . (int) $summary['unmatched_count']
            . ', failed ' . (int) $summary['failed_count'] . '.';

        // After raw punches are persisted, ensure HRMS population daily rows exist
        // for the synced dates (Absent / Leave / Holiday / Weekly Off with no punch).
        $summary['daily_rows_ensured'] = 0;
        if ($completedCompanies > 0) {
            $cursor = strtotime($dateFrom);
            $endTs = strtotime($dateTo);
            while ($cursor !== false && $endTs !== false && $cursor <= $endTs) {
                $day = date('Y-m-d', $cursor);
                $ensured = $this->ensurePopulationDailyAttendanceForDate($brandId, $day);
                $summary['daily_rows_ensured'] += (int) ($ensured['created_or_updated'] ?? 0);
                $cursor = strtotime('+1 day', $cursor);
            }
        }

        if ($failedCompanies > 0) {
            $summary['message'] .= ' ' . $failedCompanies . ' company sync'
                . ($failedCompanies === 1 ? '' : 's') . ' failed.';
        }
        if (!empty($summary['acknowledgement_failed'])) {
            $summary['message'] .= ' Local processing completed, but at least one acknowledgement call failed.';
        }
        if ($completedCompanies === 0 && $failedCompanies > 0) {
            return array(
                'success' => false,
                'message' => 'Attendance API sync failed for all attempted company mappings.',
                'data' => $summary,
            );
        }
        if (empty($summary['companies'])) {
            return array(
                'success' => false,
                'message' => 'No usable attendance company mapping was available for sync.',
                'data' => $summary,
            );
        }

        return array(
            'success' => true,
            'message' => $summary['message'],
            'data' => $summary,
        );
    }

    public function getAttendanceApiHealth(): array
    {
        try {
            $client = $this->attendanceApiClient();
            $diagnostics = \App\Services\HRMS\Attendance\AttendanceApiRuntime::diagnostics();

            if (!$client->isConfigured()) {
                $payload = array('configured' => false);
                if (\App\Services\HRMS\Attendance\AttendanceApiRuntime::shouldExposeDiagnostics()) {
                    $payload['runtime'] = $diagnostics;
                }

                return $this->failResult(
                    'Attendance API is not configured. Set ATTENDANCE_API_BASE_URL '
                    . 'or host attendance-filter-api at ATTENDANCE_API_BASE_PATH '
                    . '(' . \App\Services\HRMS\Attendance\AttendanceApiRuntime::DEFAULT_BASE_PATH . ').',
                    $payload
                );
            }

            $health = $client->health();
            $remote = is_array($health['data'] ?? null) ? $health['data'] : array();
            $data = array(
                'configured' => true,
                'reachable' => !empty($remote['reachable']) || !empty($health['success']),
                'response_valid' => array_key_exists('response_valid', $remote)
                    ? !empty($remote['response_valid'])
                    : is_array($health['data'] ?? null),
                'http_status' => (int) ($health['http_status'] ?? 0),
                'resolved_base_url' => $client->getBaseUrl(),
                'resolved_source' => method_exists($client, 'getResolvedSource')
                    ? $client->getResolvedSource()
                    : (string) ($diagnostics['resolved_source'] ?? ''),
                'contract' => method_exists($client, 'getContract') ? $client->getContract() : '',
                'using_local_dev_fallback' => $client->isUsingLocalDevFallback(),
                'remote' => $remote,
                'last_successful_sync' => $this->getLastSuccessfulAttendanceApiSync(0),
                'error_category' => empty($health['success']) ? 'api_health_failed' : null,
            );

            if (\App\Services\HRMS\Attendance\AttendanceApiRuntime::shouldExposeDiagnostics()) {
                $data['runtime'] = $diagnostics;
            }

            return array(
                'success' => !empty($health['success']),
                'message' => $health['message'] !== '' ? $health['message'] : 'Attendance API health check completed.',
                'data' => $data,
            );
        } catch (\Throwable $e) {
            $payload = array();
            if (\App\Services\HRMS\Attendance\AttendanceApiRuntime::shouldExposeDiagnostics()) {
                $payload['runtime'] = \App\Services\HRMS\Attendance\AttendanceApiRuntime::diagnostics();
            }

            return $this->failResult('Attendance API health check failed: ' . $e->getMessage(), $payload);
        }
    }

    private function attendanceApiClient(): AttendanceApiClient
    {
        if ($this->attendanceApiClient === null) {
            $this->attendanceApiClient = new AttendanceApiClient();
        }

        return $this->attendanceApiClient;
    }

    /**
     * Last completed Attendance API sync for diagnostics (no secrets).
     */
    private function getLastSuccessfulAttendanceApiSync(int $brandId = 0): ?array
    {
        $table = $this->attendanceTable('external_sync_runs');
        if (!$this->tableExists($table)) {
            return null;
        }

        $params = array('attendance_device_db', 'completed');
        $brandSql = '';
        if ($brandId > 0) {
            $brandSql = ' AND brand_id = ? ';
            $params[] = $brandId;
        }

        $row = $this->fetchOne(
            "
            SELECT brand_id, external_company_id, sync_mode, started_at, finished_at, status
            FROM {$table}
            WHERE source_code = ?
              AND status = ?
              {$brandSql}
            ORDER BY id DESC
            LIMIT 1
            ",
            $params
        );

        if (empty($row)) {
            return null;
        }

        return array(
            'brand_id' => (int) ($row['brand_id'] ?? 0),
            'external_company_id' => (string) ($row['external_company_id'] ?? ''),
            'sync_mode' => (string) ($row['sync_mode'] ?? ''),
            'started_at' => (string) ($row['started_at'] ?? ''),
            'finished_at' => (string) ($row['finished_at'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
        );
    }

    /**
     * Whether HRMS-side demo attendance generation is enabled.
     * Always false — temporary demo attendance is retired.
     */
    public function isAttendanceDemoModeEnabled(): bool
    {
        return false;
    }

    /**
     * @deprecated Demo attendance generation is removed. No-op stub.
     * @return array<string,mixed>
     */
    public function applyDemoAttendanceForDate(int $brandId, string $date): array
    {
        return array(
            'success' => false,
            'disabled' => true,
            'message' => 'HRMS demo attendance generation has been removed. Use the production Attendance Filter API sync.',
            'created' => 0,
            'updated' => 0,
        );
    }

    /**
     * @deprecated Demo attendance generation is removed. No-op stub.
     * @return array<string,mixed>
     */
    public function applyDemoAttendanceForDateRange(int $brandId, string $dateFrom, string $dateTo): array
    {
        return array(
            'success' => false,
            'disabled' => true,
            'message' => 'HRMS demo attendance generation has been removed. Use the production Attendance Filter API sync.',
            'created' => 0,
            'updated' => 0,
        );
    }

    /**
     * @deprecated Demo punches are no longer created.
     * @param array<string,mixed> $payload
     */
    public function insertDemoAttendancePunch(array $payload): string
    {
        return 'skipped';
    }

    /**
     * @deprecated Demo daily rows are no longer written.
     * @param array<string,mixed> $employee
     */
    public function applyDemoDailyAttendanceRow(
        int $brandId,
        array $employee,
        string $date,
        ?string $checkInAt,
        ?string $checkOutAt,
        string $inputStatus,
        string $notes
    ): int {
        return 0;
    }

    /**
     * Soft sync used by Daily Attendance page loads.
     * Historical dates sync when that date has not yet been synchronized.
     * Today may refresh within a short freshness window.
     */
    public function maybeSyncAttendanceApiForDailyPage(int $brandId, string $date, bool $force = false): array
    {
        $brandId = $this->positiveInt($brandId);
        $date = $this->normalDate($date, date('Y-m-d'));
        $today = date('Y-m-d');
        $unavailableWarning = 'Attendance source synchronization is temporarily unavailable. Showing the latest synchronized HRMS attendance.';

        $result = array(
            'attempted' => false,
            'skipped' => true,
            'success' => true,
            'warning' => null,
            'message' => 'Sync not required.',
            'data' => array(),
        );

        if ($brandId <= 0) {
            $result['success'] = false;
            $result['message'] = 'Invalid brand for attendance sync.';
            return $result;
        }

        $client = $this->attendanceApiClient();
        if (!$client->isConfigured()) {
            $result['message'] = 'Attendance API is not configured.';
            $result['warning'] = $unavailableWarning;
            return $result;
        }

        if (!$force) {
            if ($date === $today) {
                if ($this->hasRecentSuccessfulAttendanceApiSync($brandId, 5)) {
                    $result['message'] = 'Attendance API sync is still fresh.';
                    return $result;
                }
            } elseif ($this->hasAttendanceApiCoverageForDate($brandId, $date)) {
                $result['message'] = 'Selected date already has synchronized Attendance API coverage.';
                return $result;
            }
        }

        $result['attempted'] = true;
        $result['skipped'] = false;

        try {
            $sync = $this->syncAttendanceApiEvents($brandId, array(
                'date' => $date,
                'date_from' => $date,
                'date_to' => $date,
                'sync_mode' => $force ? 'manual' : 'normal',
            ));

            $result['success'] = !empty($sync['success']);
            $result['message'] = (string) ($sync['message'] ?? '');
            $result['data'] = is_array($sync['data'] ?? null) ? $sync['data'] : array();

            if (!$result['success']) {
                $result['warning'] = $unavailableWarning;
            }

            return $result;
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Daily Attendance soft sync failed: ' . $e->getMessage());
            $result['success'] = false;
            $result['message'] = 'Attendance API sync failed.';
            $result['warning'] = $unavailableWarning;
            return $result;
        }
    }

    /**
     * True when HRMS already holds Attendance API punches or a completed sync
     * covering the selected business date.
     */
    private function hasAttendanceApiCoverageForDate(int $brandId, string $date): bool
    {
        $punchTable = $this->attendanceTable('attendance_punches');
        if ($this->tableExists($punchTable)) {
            $row = $this->fetchOne(
                "
                SELECT id
                FROM {$punchTable}
                WHERE brand_id = ?
                  AND DATE(punch_time) = ?
                  AND punch_source = 'device'
                  AND external_punch_id IS NOT NULL
                  AND external_punch_id NOT LIKE 'demo:%'
                LIMIT 1
                ",
                array($brandId, $date)
            );
            if (!empty($row['id'])) {
                return true;
            }
        }

        $importTable = $this->attendanceTable('external_imports');
        if ($this->tableExists($importTable)) {
            $row = $this->fetchOne(
                "
                SELECT id
                FROM {$importTable}
                WHERE brand_id = ?
                  AND source_code = 'attendance_device_db'
                  AND attendance_date = ?
                LIMIT 1
                ",
                array($brandId, $date)
            );
            if (!empty($row['id'])) {
                return true;
            }
        }

        return false;
    }

    private function hasRecentSuccessfulAttendanceApiSync(int $brandId, int $withinMinutes): bool
    {
        $table = $this->attendanceTable('external_sync_runs');
        if (!$this->tableExists($table) || $brandId <= 0 || $withinMinutes <= 0) {
            return false;
        }

        $row = $this->fetchOne(
            "
            SELECT id
            FROM {$table}
            WHERE brand_id = ?
              AND source_code = 'attendance_device_db'
              AND status = 'completed'
              AND finished_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
            ORDER BY id DESC
            LIMIT 1
            ",
            array($brandId, $withinMinutes)
        );

        return !empty($row['id']);
    }

    private function normalizeAttendanceApiEvents(array $rows, string $expectedBrandId): array
    {
        $events = array();
        $errors = array();
        $acknowledgements = array();
        $invalidCount = 0;

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                $invalidCount++;
                $errors[] = 'Attendance API event at index ' . $index . ' is not an object.';
                continue;
            }

            $eventId = $this->positiveInt($row['event_id'] ?? ($row['id'] ?? null));
            $eventUid = $this->safeString($row['event_uid'] ?? ($row['source_event_uid'] ?? ''));
            // Stable namespaced id when upstream omits source_event_uid.
            if ($eventUid === '' && $eventId > 0) {
                $eventUid = 'attendance_device:' . $eventId;
            }
            $factorUserId = $this->positiveInt(
                $row['factor_user_id'] ?? ($row['employee_id'] ?? ($row['user_id'] ?? null))
            );
            $factorBrandId = $this->safeString($row['factor_brand_id'] ?? ($row['brand_id'] ?? ''));
            $deviceUid = $this->safeString($row['device_uid'] ?? '');
            if ($deviceUid === '') {
                $deviceUid = 'unknown';
            }
            $eventAt = $this->normalizeAttendanceApiDateTime($row['event_at'] ?? null);

            $problems = array();
            if ($eventId <= 0) {
                $problems[] = 'event_id';
            }
            if ($eventUid === '') {
                $problems[] = 'event_uid';
            }
            if ($factorUserId <= 0) {
                $problems[] = 'factor_user_id';
            }
            if ($factorBrandId === '') {
                $problems[] = 'factor_brand_id';
            }
            if ($eventAt === null) {
                $problems[] = 'event_at';
            }
            if ($factorBrandId !== '' && $expectedBrandId !== '' && (string) $factorBrandId !== (string) $expectedBrandId) {
                $problems[] = 'factor_brand_id_mismatch';
            }

            if (!empty($problems)) {
                $invalidCount++;
                $message = 'Invalid Attendance API event ' . ($eventUid !== '' ? $eventUid : ('#' . $index))
                    . ': ' . implode(', ', $problems) . '.';
                $errors[] = $message;
                if ($eventUid !== '' || $eventId > 0) {
                    $acknowledgements[] = array(
                        'event_id' => $eventId > 0 ? $eventId : null,
                        'event_uid' => $eventUid !== '' ? $eventUid : null,
                        'status' => 'failed',
                        'message' => $message,
                    );
                }
                continue;
            }

            $eventType = strtolower(trim((string) ($row['event_type'] ?? 'punch')));
            $eventType = str_replace(array('-', ' '), '_', $eventType);
            if (!in_array($eventType, array('check_in', 'check_out', 'break_in', 'break_out', 'punch', 'unknown'), true)) {
                $eventType = 'unknown';
            }

            $eventStatus = strtolower(trim((string) ($row['event_status'] ?? 'valid')));
            if ($eventStatus === '') {
                $eventStatus = 'valid';
            }
            // Do not import invalid upstream events as real attendance punches.
            if (in_array($eventStatus, array('duplicate', 'voided', 'failed'), true)) {
                $invalidCount++;
                $errors[] = 'Skipped Attendance API event '
                    . ($eventUid !== '' ? $eventUid : ('#' . $index))
                    . ' with event_status=' . $eventStatus . '.';
                continue;
            }
            if ($eventType === 'unknown') {
                $invalidCount++;
                $errors[] = 'Skipped Attendance API event '
                    . ($eventUid !== '' ? $eventUid : ('#' . $index))
                    . ' with unknown event_type.';
                continue;
            }

            $eventDate = $this->safeString($row['event_date'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate)) {
                $rawEventAt = $this->safeString($row['event_at'] ?? '');
                $eventDate = preg_match('/^\d{4}-\d{2}-\d{2}/', $rawEventAt)
                    ? substr($rawEventAt, 0, 10)
                    : date('Y-m-d', strtotime($eventAt));
            }

            $events[] = array(
                'id' => $eventId,
                'source_event_uid' => $eventUid,
                'batch_uid' => $this->nullIfEmpty($row['batch_uid'] ?? null),
                'factor_brand_id' => $factorBrandId,
                'factor_branch_id' => $this->positiveInt($row['factor_branch_id'] ?? ($row['branch_id'] ?? null)) ?: null,
                'factor_user_id' => $factorUserId,
                'api_employee_id' => $this->positiveInt($row['api_employee_id'] ?? ($row['attendance_employee_id'] ?? $factorUserId)) ?: $factorUserId,
                'device_uid' => $deviceUid,
                'device_name' => $this->nullIfEmpty($row['device_name'] ?? null),
                'device_user_code' => $this->nullIfEmpty($row['device_user_code'] ?? null),
                'employee_code_snapshot' => $this->nullIfEmpty($row['employee_code'] ?? ($row['employee_code_snapshot'] ?? null)),
                'employee_name_snapshot' => $this->nullIfEmpty($row['employee_name'] ?? ($row['employee_name_snapshot'] ?? null)),
                'employee_email' => $this->nullIfEmpty($row['employee_email'] ?? null),
                'identity_source' => $this->nullIfEmpty($row['identity_source'] ?? null),
                'event_at' => $eventAt,
                'event_date' => $eventDate,
                'timezone' => $this->nullIfEmpty($row['timezone'] ?? null),
                'event_type' => $eventType,
                'verification_method' => $this->nullIfEmpty($row['verification_method'] ?? null),
                'confidence' => $this->decimalOrNull($row['confidence'] ?? null),
                'latitude' => $this->decimalOrNull($row['latitude'] ?? null),
                'longitude' => $this->decimalOrNull($row['longitude'] ?? null),
                'location_name' => $this->nullIfEmpty($row['location_name'] ?? null),
                'event_status' => $eventStatus,
                'raw_payload' => json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'created_at' => $this->normalizeAttendanceApiDateTime($row['created_at'] ?? null) ?: $eventAt,
            );
        }

        return array(
            'events' => $events,
            'errors' => $errors,
            'acknowledgements' => $acknowledgements,
            'invalid_count' => $invalidCount,
        );
    }

    private function syncAttendanceApiDeviceMappings(int $brandId, array $companyMapping, array $events, string $sourceCode): int
    {
        if (empty($events)) {
            return 0;
        }

        $externalCompanyId = $this->safeString($companyMapping['external_company_id'] ?? '');
        $defaultBranchId = $this->positiveInt($companyMapping['default_branch_id'] ?? null);
        $table = $this->attendanceTable('external_device_mappings');
        $seen = array();
        $synced = 0;

        foreach ($events as $event) {
            $deviceUid = $this->safeString($event['device_uid'] ?? '');
            if ($deviceUid === '' || isset($seen[$deviceUid])) {
                continue;
            }
            $seen[$deviceUid] = true;

            $branchId = $this->resolveHrmsBranchId(
                $brandId,
                $this->positiveInt($event['factor_branch_id'] ?? null),
                $defaultBranchId
            );
            $deviceName = $this->safeString($event['device_name'] ?? ($event['location_name'] ?? $deviceUid));
            if ($deviceName === '') {
                $deviceName = $deviceUid;
            }

            $this->executeStatement(
                "\n                INSERT INTO {$table}\n                (source_code, external_company_id, external_device_id, brand_id, branch_id, attendance_location_id, device_name, status, created_at, updated_at)\n                VALUES (?, ?, ?, ?, ?, NULL, ?, 'active', ?, ?)\n                ON DUPLICATE KEY UPDATE\n                    brand_id = VALUES(brand_id),\n                    branch_id = VALUES(branch_id),\n                    device_name = VALUES(device_name),\n                    status = 'active',\n                    updated_at = VALUES(updated_at)\n                ",
                array(
                    $sourceCode,
                    $externalCompanyId,
                    $deviceUid,
                    $brandId,
                    $branchId > 0 ? $branchId : null,
                    $deviceName,
                    $this->now(),
                    $this->now(),
                )
            );
            $synced++;
        }

        return $synced;
    }

    private function importAttendanceApiGroup(int $brandId, array $companyMapping, array $events, string $sourceCode): array
    {
        $summary = array(
            'imported_count' => 0,
            'updated_count' => 0,
            'skipped_count' => 0,
            'unmatched_count' => 0,
            'failed_count' => 0,
            'errors' => array(),
            'acknowledgements' => array(),
        );

        if (empty($events)) {
            return $summary;
        }

        $first = $events[0];
        $apiEmployeeId = (int) ($first['api_employee_id'] ?? ($first['factor_user_id'] ?? 0));
        $date = $this->normalDate($first['event_date'] ?? ($first['event_at'] ?? null), date('Y-m-d'));
        $resolved = $this->resolveAttendanceApiEmployee($brandId, $first);
        $employee = is_array($resolved['employee'] ?? null) ? $resolved['employee'] : array();

        if (empty($employee['id'])) {
            $reason = (string) ($resolved['reason'] ?? 'unmapped');
            foreach ($events as $event) {
                $message = 'Attendance API employee could not be mapped to HRMS ('
                    . $reason
                    . '). api_employee_id=' . $apiEmployeeId
                    . ' employee_code=' . $this->safeString($event['employee_code_snapshot'] ?? '')
                    . '.';
                $this->saveDeviceDbExternalImport($sourceCode, $event, $companyMapping, array(
                    'brand_id' => $brandId,
                    'branch_id' => null,
                    'user_id' => null,
                    'attendance_date' => $this->normalDate($event['event_date'] ?? ($event['event_at'] ?? null), $date),
                    'import_status' => 'unmatched',
                    'error_message' => $message,
                ));
                $summary['acknowledgements'][] = $this->attendanceAcknowledgement($event, 'unmatched', $message);
                $summary['unmatched_count']++;
            }
            return $summary;
        }

        $userId = (int) $employee['id'];
        $branchId = $this->resolveHrmsBranchId(
            $brandId,
            $this->positiveInt($first['factor_branch_id'] ?? null),
            $this->positiveInt($employee['branch_id'] ?? ($companyMapping['default_branch_id'] ?? null))
        );

        $resolvedEvents = array();
        $checkInAt = null;
        $checkOutAt = null;
        $total = count($events);
        foreach ($events as $index => $event) {
            $punchType = $this->resolveDeviceDbPunchType((string) ($event['event_type'] ?? 'punch'), $index, $total);
            $punchAt = $this->normalizeDateTime($event['event_at'] ?? null);
            $resolvedEvents[] = array('event' => $event, 'punch_type' => $punchType, 'punch_at' => $punchAt);

            if ($punchAt === null) {
                continue;
            }
            if ($punchType === 'check_in' && $checkInAt === null) {
                $checkInAt = $punchAt;
            }
            if ($punchType === 'check_out') {
                $checkOutAt = $punchAt;
            }
        }

        $shift = $this->getUserShiftForDate($brandId, $userId, $date);
        $dailyStatus = ($checkInAt !== null && $checkOutAt !== null) ? 'present' : 'missed_punch';

        $dailyId = $this->upsertDailyAttendance(array(
            'brand_id' => $brandId,
            'branch_id' => $branchId > 0 ? $branchId : ($this->positiveInt($employee['branch_id'] ?? null) ?: null),
            'user_id' => $userId,
            'department_id' => $this->positiveInt($employee['department_id'] ?? null) ?: null,
            'designation_id' => $this->positiveInt($employee['designation_id'] ?? null) ?: null,
            'shift_id' => $this->positiveInt($shift['id'] ?? null) ?: null,
            'attendance_date' => $date,
            'scheduled_start_time' => $shift['start_time'] ?? null,
            'scheduled_end_time' => $shift['end_time'] ?? null,
            'check_in_at' => $checkInAt,
            'check_out_at' => $checkOutAt,
            'status' => $dailyStatus,
            'approval_status' => 'confirmed',
            'source' => 'device',
            'is_manual' => 0,
            'is_correction_applied' => 0,
            'notes' => 'Calculated from external Attendance API raw events. Events: ' . count($events) . '.',
            'created_by_user_id' => null,
            'updated_by_user_id' => null,
        ));

        if ($dailyId <= 0) {
            foreach ($events as $event) {
                $message = 'Unable to create or update HRMS daily attendance.';
                $this->saveDeviceDbExternalImport($sourceCode, $event, $companyMapping, array(
                    'brand_id' => $brandId,
                    'branch_id' => $branchId > 0 ? $branchId : null,
                    'user_id' => $userId,
                    'attendance_date' => $date,
                    'import_status' => 'failed',
                    'error_message' => $message,
                ));
                $summary['acknowledgements'][] = $this->attendanceAcknowledgement($event, 'failed', $message);
                $summary['failed_count']++;
            }
            $summary['errors'][] = 'Unable to create or update HRMS daily attendance for api_employee_id ' . $apiEmployeeId . ' on ' . $date . '.';
            return $summary;
        }

        foreach ($resolvedEvents as $resolved) {
            $event = $resolved['event'];
            $punchType = (string) $resolved['punch_type'];
            $punchAt = $resolved['punch_at'];
            $punchResult = $this->upsertDeviceDbPunch($brandId, $branchId, $dailyId, $employee, $event, $punchType, $sourceCode);

            if ($punchResult === 'inserted') {
                $summary['imported_count']++;
            } elseif ($punchResult === 'updated') {
                $summary['updated_count']++;
            } else {
                $summary['skipped_count']++;
            }

            $this->saveDeviceDbExternalImport($sourceCode, $event, $companyMapping, array(
                'brand_id' => $brandId,
                'branch_id' => $branchId > 0 ? $branchId : null,
                'user_id' => $userId,
                'employee_code' => $employee['employee_code'] ?? ($event['employee_code_snapshot'] ?? null),
                'attendance_date' => $this->normalDate($event['event_date'] ?? ($event['event_at'] ?? null), $date),
                'check_in_time' => $punchType === 'check_in' ? $punchAt : null,
                'check_out_time' => $punchType === 'check_out' ? $punchAt : null,
                'import_status' => 'processed',
                'error_message' => null,
            ));

            $summary['acknowledgements'][] = $this->attendanceAcknowledgement($event, 'processed', null);
        }

        $this->recalculateMonthlySummaryForUser($brandId, $userId, $date, null);

        return $summary;
    }

    private function attendanceAcknowledgement(array $event, string $status, ?string $message): array
    {
        return array(
            'event_id' => $this->positiveInt($event['id'] ?? null) ?: null,
            'event_uid' => $this->nullIfEmpty($event['source_event_uid'] ?? null),
            'status' => in_array($status, array('processed', 'unmatched', 'failed', 'skipped'), true) ? $status : 'processed',
            'message' => $message,
        );
    }

    private function deduplicateAttendanceAcknowledgements(array $rows): array
    {
        $deduplicated = array();

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $eventUid = $this->safeString($row['event_uid'] ?? '');
            $eventId = $this->positiveInt($row['event_id'] ?? null);
            if ($eventUid === '' && $eventId <= 0) {
                continue;
            }

            $key = $eventUid !== '' ? ('uid:' . $eventUid) : ('id:' . $eventId);
            $deduplicated[$key] = array(
                'event_id' => $eventId > 0 ? $eventId : null,
                'event_uid' => $eventUid !== '' ? $eventUid : null,
                'status' => $this->safeString($row['status'] ?? 'processed'),
                'message' => $this->nullIfEmpty($row['message'] ?? null),
            );
        }

        return array_values($deduplicated);
    }




    private function getDeviceDbCompanyMappings(int $brandId, string $sourceCode): array
    {
        $table = $this->attendanceTable('external_company_mappings');
        $rows = $this->fetchAll(
            "
            SELECT *
            FROM {$table}
            WHERE brand_id = ?
              AND source_code = ?
              AND status = 'active'
            ORDER BY id ASC
            ",
            [$brandId, $sourceCode]
        );

        if (!empty($rows)) {
            return $rows;
        }

        /*
         * Safe fallback for first local install: assumes factor_brand_id and
         * hrms brand_id are the same. For production, insert a real row in
         * hrms_external_company_mappings with source_code = attendance_device_db.
         */
        return [[
            'source_code' => $sourceCode,
            'external_company_id' => (string) $brandId,
            'brand_id' => $brandId,
            'default_branch_id' => null,
            'status' => 'active',
        ]];
    }



    private function groupDeviceDbEventsByUserDate(array $events): array
    {
        $groups = [];
        foreach ($events as $event) {
            $factorUserId = (int) ($event['factor_user_id'] ?? 0);
            $date = $this->normalDate($event['event_date'] ?? ($event['event_at'] ?? null), '');
            if ($factorUserId <= 0 || $date === '') {
                continue;
            }
            $key = $factorUserId . '|' . $date;
            if (!isset($groups[$key])) {
                $groups[$key] = [];
            }
            $groups[$key][] = $event;
        }

        foreach ($groups as &$rows) {
            usort($rows, static function ($a, $b) {
                $at = strtotime((string) ($a['event_at'] ?? '')) ?: 0;
                $bt = strtotime((string) ($b['event_at'] ?? '')) ?: 0;
                if ($at === $bt) {
                    return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
                }
                return $at <=> $bt;
            });
        }
        unset($rows);

        return $groups;
    }


    /**
     * Map Attendance Filter API employee identity to HRMS user.
     *
     * Deterministic order (no fuzzy names, no unsafe OR across namespaces):
     * 1) Verified hrms_external_employee_mappings for attendance sources
     * 2) Unique exact email match within brand
     * 3) factor_user_id / external_user_id ONLY when identity_source proves
     *    E-Factor namespace (not attendance_system-only IDs)
     *
     * @param array<string,mixed> $event
     * @return array{employee:array,stage:string,reason:string}
     */
    private function resolveAttendanceApiEmployee(int $brandId, array $event): array
    {
        $apiEmployeeId = $this->positiveInt($event['api_employee_id'] ?? ($event['factor_user_id'] ?? null));
        $employeeCode = $this->safeString($event['employee_code_snapshot'] ?? ($event['employee_code'] ?? ''));
        $email = strtolower(trim($this->safeString($event['employee_email'] ?? '')));
        $identitySource = strtolower($this->safeString($event['identity_source'] ?? ''));

        if ($brandId <= 0) {
            return array('employee' => array(), 'stage' => 'brand', 'reason' => 'invalid_brand');
        }

        // 1) Explicit verified mapping (preferred for attendance_system IDs).
        if ($apiEmployeeId > 0) {
            $mapped = $this->findAttendanceExternalEmployeeMapping($brandId, (string) $apiEmployeeId);
            if (!empty($mapped['id'])) {
                return array(
                    'employee' => $mapped,
                    'stage' => 'external_employee_mapping',
                    'reason' => 'mapped',
                );
            }
        }

        // 2) Unique email bridge.
        if ($email !== '') {
            $byEmail = $this->findHrmsUserByExactEmail($brandId, $email);
            if (!empty($byEmail['id'])) {
                return array(
                    'employee' => $byEmail,
                    'stage' => 'email',
                    'reason' => 'mapped',
                );
            }
        }

        // 3) factor_user_id / external_user_id only when identity is E-Factor-like.
        $treatAsFactorId = ($identitySource === '' || $identitySource === 'erp' || $identitySource === 'efactor'
            || $identitySource === 'factor' || $identitySource === 'main');
        if ($treatAsFactorId && $apiEmployeeId > 0) {
            $byFactor = $this->findHrmsUserByFactorUserId($brandId, $apiEmployeeId);
            if (!empty($byFactor['id'])) {
                return array(
                    'employee' => $byFactor,
                    'stage' => 'factor_user_id',
                    'reason' => 'mapped',
                );
            }
        }

        // employee_code is intentionally NOT used as a silent bridge: local data
        // proved API EMP002 ≠ HRMS EMP002 (different people).

        return array(
            'employee' => array(),
            'stage' => 'unmapped',
            'reason' => 'no_verified_mapping'
                . ($apiEmployeeId > 0 ? (';api_employee_id=' . $apiEmployeeId) : '')
                . ($employeeCode !== '' ? (';employee_code=' . $employeeCode) : '')
                . ($identitySource !== '' ? (';identity_source=' . $identitySource) : ''),
        );
    }

    private function findAttendanceExternalEmployeeMapping(int $brandId, string $externalEmployeeId): array
    {
        $table = $this->attendanceTable('external_employee_mappings');
        if (!$this->tableExists($table) || $brandId <= 0 || $externalEmployeeId === '') {
            return array();
        }

        $row = $this->fetchOne(
            "
            SELECT m.user_id
            FROM {$table} m
            WHERE m.brand_id = ?
              AND m.external_employee_id = ?
              AND m.status = 'active'
              AND m.source_code IN ('attendance_device_db', 'attendance_filter_api', 'attendance_api')
            ORDER BY m.id ASC
            LIMIT 1
            ",
            array($brandId, $externalEmployeeId)
        );
        $userId = $this->positiveInt($row['user_id'] ?? null);
        if ($userId <= 0) {
            return array();
        }

        $usersTable = $this->tableName('users');
        return $this->fetchOne(
            "
            SELECT *
            FROM {$usersTable}
            WHERE brand_id = ?
              AND id = ?
              AND status = 'active'
            LIMIT 1
            ",
            array($brandId, $userId)
        ) ?: array();
    }

    private function findHrmsUserByExactEmail(int $brandId, string $email): array
    {
        $email = strtolower(trim($email));
        if ($brandId <= 0 || $email === '') {
            return array();
        }

        $usersTable = $this->tableName('users');
        $rows = $this->fetchAll(
            "
            SELECT *
            FROM {$usersTable}
            WHERE brand_id = ?
              AND status = 'active'
              AND (
                    LOWER(TRIM(COALESCE(work_email, ''))) = ?
                 OR LOWER(TRIM(COALESCE(personal_email, ''))) = ?
                 OR LOWER(TRIM(COALESCE(external_email, ''))) = ?
              )
            ORDER BY id ASC
            LIMIT 2
            ",
            array($brandId, $email, $email, $email)
        );

        if (count($rows) !== 1) {
            return array();
        }

        return $rows[0];
    }

    /**
     * Map external attendance identity (erp_users.id / API factor_user_id) to HRMS user.
     *
     * Deterministic order:
     * 1) hrms_users.factor_user_id = id
     * 2) hrms_users.external_user_id = id
     *
     * Never OR-match the two columns in one query — different namespaces can collide.
     */
    private function findHrmsUserByFactorUserId(int $brandId, int $factorUserId): array
    {
        if ($brandId <= 0 || $factorUserId <= 0) {
            return [];
        }

        $usersTable = $this->tableName('users');

        $byFactor = $this->fetchOne(
            "
            SELECT *
            FROM {$usersTable}
            WHERE brand_id = ?
              AND factor_user_id = ?
              AND status = 'active'
            ORDER BY id ASC
            LIMIT 1
            ",
            [$brandId, $factorUserId]
        );

        if (!empty($byFactor['id'])) {
            return $byFactor;
        }

        return $this->fetchOne(
            "
            SELECT *
            FROM {$usersTable}
            WHERE brand_id = ?
              AND external_user_id = ?
              AND status = 'active'
            ORDER BY id ASC
            LIMIT 1
            ",
            [$brandId, $factorUserId]
        ) ?: [];
    }

    private function resolveHrmsBranchId(int $brandId, int $candidateBranchId, int $fallbackBranchId = 0): int
    {
        $branchesTable = $this->tableName('branches');
        foreach ([$candidateBranchId, $fallbackBranchId] as $branchId) {
            $branchId = $this->positiveInt($branchId);
            if ($branchId <= 0) {
                continue;
            }
            $row = $this->fetchOne(
                "SELECT id FROM {$branchesTable} WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
                [$brandId, $branchId]
            );
            if (!empty($row['id'])) {
                return (int) $row['id'];
            }
        }

        return 0;
    }

    private function resolveDeviceDbPunchType(string $eventType, int $index, int $total): string
    {
        $eventType = strtolower(trim($eventType));
        if (in_array($eventType, ['check_in', 'check_out', 'break_in', 'break_out'], true)) {
            return $eventType;
        }

        if ($total <= 1) {
            return 'check_in';
        }
        if ($index === 0) {
            return 'check_in';
        }
        if ($index === $total - 1) {
            return 'check_out';
        }

        return ($index % 2) === 1 ? 'break_out' : 'break_in';
    }

    private function upsertDeviceDbPunch(int $brandId, int $branchId, int $dailyId, array $employee, array $event, string $punchType, string $sourceCode): string
    {
        $table = $this->attendanceTable('attendance_punches');
        $sourceEventUid = $this->safeString($event['source_event_uid'] ?? ($event['id'] ?? ''));
        if ($sourceEventUid === '') {
            return 'skipped';
        }

        $externalPunchId = $sourceCode . '_' . $sourceEventUid;
        $punchTime = $this->normalizeDateTime($event['event_at'] ?? null);
        if (!$punchTime) {
            return 'skipped';
        }

        $existing = $this->fetchOne(
            "SELECT id FROM {$table} WHERE brand_id = ? AND external_punch_id = ? LIMIT 1",
            [$brandId, $externalPunchId]
        );

        $payload = [
            'branch_id' => $branchId > 0 ? $branchId : ($this->positiveInt($employee['branch_id'] ?? null) ?: null),
            'daily_attendance_id' => $dailyId > 0 ? $dailyId : null,
            'user_id' => (int) $employee['id'],
            'shift_id' => null,
            'attendance_location_id' => null,
            'punch_type' => $punchType,
            'punch_time' => $punchTime,
            'punch_source' => 'device',
            'biometric_code' => $this->nullIfEmpty($event['device_user_code'] ?? ($event['employee_code_snapshot'] ?? null)),
            'device_identifier' => $this->nullIfEmpty($event['device_uid'] ?? null),
            'external_punch_id' => $externalPunchId,
            'latitude' => $this->decimalOrNull($event['latitude'] ?? null),
            'longitude' => $this->decimalOrNull($event['longitude'] ?? null),
            'ip_address' => null,
            'remarks' => 'Imported from attendance_device_db. Method: ' . $this->safeString($event['verification_method'] ?? 'unknown') . '.',
            'created_by_user_id' => null,
        ];

        if (!empty($existing['id'])) {
            $update = $payload;
            unset($update['external_punch_id']);
            $this->updateRows($table, $update, ['id' => (int) $existing['id']]);
            return 'updated';
        }

        $payload['brand_id'] = $brandId;
        $payload['created_at'] = $this->now();
        $this->insertRow($table, $payload);

        return 'inserted';
    }

    private function saveDeviceDbExternalImport(string $sourceCode, array $event, array $companyMapping, array $mapped): void
    {
        $table = $this->attendanceTable('external_imports');
        $externalCompanyId = $this->safeString($companyMapping['external_company_id'] ?? ($event['factor_brand_id'] ?? ''));
        $sourceEventUid = $this->safeString($event['source_event_uid'] ?? ($event['id'] ?? ''));
        if ($externalCompanyId === '' || $sourceEventUid === '') {
            return;
        }

        $factorUserId = $this->safeString($event['factor_user_id'] ?? '');
        $eventTime = $this->normalizeDateTime($event['event_at'] ?? null);
        $attendanceDate = $this->normalDate($mapped['attendance_date'] ?? ($event['event_date'] ?? $eventTime), date('Y-m-d'));
        $rawPayload = $event;
        if (!empty($event['raw_payload']) && is_string($event['raw_payload'])) {
            $decoded = json_decode($event['raw_payload'], true);
            if (is_array($decoded)) {
                $rawPayload['raw_payload_decoded'] = $decoded;
            }
        }

        $payload = [
            'source_code' => $sourceCode,
            'external_record_id' => $sourceEventUid,
            'external_company_id' => $externalCompanyId,
            'external_employee_id' => $factorUserId,
            'external_device_id' => $this->nullIfEmpty($event['device_uid'] ?? null),
            'brand_id' => $this->positiveInt($mapped['brand_id'] ?? null) ?: null,
            'branch_id' => $this->positiveInt($mapped['branch_id'] ?? null) ?: null,
            'user_id' => $this->positiveInt($mapped['user_id'] ?? null) ?: null,
            'employee_code' => $this->nullIfEmpty($mapped['employee_code'] ?? ($event['employee_code_snapshot'] ?? null)),
            'attendance_date' => $attendanceDate,
            'check_in_time' => $this->normalizeDateTime($mapped['check_in_time'] ?? null),
            'check_out_time' => $this->normalizeDateTime($mapped['check_out_time'] ?? null),
            'working_hours' => null,
            'working_minutes' => 0,
            'confidence' => $this->decimalOrNull($event['confidence'] ?? null),
            'location_lat' => $this->decimalOrNull($event['latitude'] ?? null),
            'location_lng' => $this->decimalOrNull($event['longitude'] ?? null),
            'recognition_mode' => $this->nullIfEmpty($event['verification_method'] ?? null),
            'external_employee_name' => $this->nullIfEmpty($event['employee_name_snapshot'] ?? null),
            'external_department' => null,
            'external_employee_status' => null,
            'external_created_at' => $this->normalizeDateTime($event['created_at'] ?? $eventTime),
            'import_status' => $mapped['import_status'] ?? 'pending',
            'error_message' => $mapped['error_message'] ?? null,
            'raw_payload' => json_encode($rawPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'updated_at' => $this->now(),
        ];

        $sql = "
            INSERT INTO {$table}
            (`" . implode('`, `', array_keys($payload)) . "`, `created_at`)
            VALUES (" . implode(', ', array_fill(0, count($payload), '?')) . ", ?)
            ON DUPLICATE KEY UPDATE
                external_device_id = VALUES(external_device_id),
                brand_id = VALUES(brand_id),
                branch_id = VALUES(branch_id),
                user_id = VALUES(user_id),
                employee_code = VALUES(employee_code),
                attendance_date = VALUES(attendance_date),
                check_in_time = VALUES(check_in_time),
                check_out_time = VALUES(check_out_time),
                confidence = VALUES(confidence),
                location_lat = VALUES(location_lat),
                location_lng = VALUES(location_lng),
                recognition_mode = VALUES(recognition_mode),
                external_employee_name = VALUES(external_employee_name),
                import_status = VALUES(import_status),
                error_message = VALUES(error_message),
                raw_payload = VALUES(raw_payload),
                updated_at = VALUES(updated_at)
        ";

        $values = array_values($payload);
        $values[] = $this->now();
        $this->executeStatement($sql, $values);
    }



    /**
     * Backward-compatible method name.
     * Old UI/routes may still call face sync; all use the HTTP Attendance API.
     * The legacy adapter preserves summary keys without a direct DB fallback.
     */
    public function syncFaceRecognitionAttendance(int $brandId, array $options = []): array
    {
        return $this->syncDeviceDatabaseAttendance($brandId, $options);
    }

    public function getFaceAttendanceImportLogs(array $filters): array
    {
        $brandId = $this->positiveInt($filters['brand_id'] ?? null);
        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 200);
        $status = $this->safeString($filters['status'] ?? '');
        $date = $this->safeString($filters['date'] ?? '');
        $search = $this->safeString($filters['search'] ?? '');

        $table = $this->attendanceTable('external_imports');
        $where = ['brand_id = ?'];
        $params = [$brandId];

        if ($status !== '') {
            $where[] = 'import_status = ?';
            $params[] = $status;
        }

        if ($date !== '') {
            $where[] = 'attendance_date = ?';
            $params[] = $date;
        }

        if ($search !== '') {
            $where[] = '(external_employee_id LIKE ? OR employee_code LIKE ? OR external_employee_name LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);

        $rows = $this->fetchAll(
            "
            SELECT *
            FROM {$table}
            WHERE {$whereSql}
            ORDER BY COALESCE(check_in_time, external_created_at, created_at) DESC, id DESC
            LIMIT {$limit}
            ",
            $params
        );

        $stats = $this->fetchOne(
            "
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN import_status = 'processed' THEN 1 ELSE 0 END) AS processed,
                SUM(CASE WHEN import_status = 'unmatched' THEN 1 ELSE 0 END) AS unmatched,
                SUM(CASE WHEN import_status = 'failed' THEN 1 ELSE 0 END) AS failed,
                SUM(CASE WHEN import_status = 'skipped' THEN 1 ELSE 0 END) AS skipped
            FROM {$table}
            WHERE brand_id = ?
            ",
            [$brandId]
        );

        return [
            'rows' => $rows,
            'stats' => $stats,
            'filters' => [
                'brand_id' => $brandId,
                'status' => $status,
                'date' => $date,
                'search' => $search,
                'limit' => $limit,
            ],
        ];
    }

    private function getFaceCompanyMappings(int $brandId, string $sourceCode): array
    {
        return $this->fetchAll(
            "
            SELECT *
            FROM {$this->attendanceTable('external_company_mappings')}
            WHERE brand_id = ?
              AND source_code = ?
              AND status = 'active'
            ORDER BY id ASC
            ",
            [$brandId, $sourceCode]
        );
    }

    private function fetchFaceAttendanceApiRows(string $externalCompanyId, string $employeeId = ''): array
    {
        $baseUrl = 'https://efactor.tech/face_recognition_api/api/get_attendance.php';
        $query = [
            'company_id' => $externalCompanyId,
        ];

        if ($employeeId !== '') {
            $query['employee_id'] = $employeeId;
        }

        $allRows = [];
        $page = 1;
        $totalPages = 1;
        $maxPages = 20;

        do {
            $query['page'] = $page;
            $url = $baseUrl . '?' . http_build_query($query);
            $payload = $this->faceApiGetJson($url);

            $rows = isset($payload['data']) && is_array($payload['data']) ? $payload['data'] : [];
            foreach ($rows as $row) {
                if (is_array($row)) {
                    $allRows[] = $row;
                }
            }

            $pagination = isset($payload['pagination']) && is_array($payload['pagination']) ? $payload['pagination'] : [];
            $totalPages = max(1, (int) ($pagination['total_pages'] ?? 1));
            $page++;
        } while ($page <= $totalPages && $page <= $maxPages);

        return $allRows;
    }

    private function faceApiGetJson(string $url): array
    {
        $body = '';

        if (function_exists('curl_init')) {
            $verifySsl = $this->shouldVerifyFaceApiSsl();
            $caBundlePath = $this->getFaceApiCaBundlePath();

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verifySsl);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $verifySsl ? 2 : 0);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
            curl_setopt($ch, CURLOPT_USERAGENT, 'HRMS-Face-Attendance-Sync/1.0');

            if ($verifySsl && $caBundlePath !== '') {
                curl_setopt($ch, CURLOPT_CAINFO, $caBundlePath);
            }

            $curlResult = curl_exec($ch);
            $error = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($curlResult === false || $curlResult === '' || $status >= 400) {
                $sslHint = '';
                if ($verifySsl && stripos($error, 'certificate') !== false) {
                    $sslHint = ' Set HRMS_FACE_API_CA_BUNDLE to a valid cacert.pem path, or set HRMS_FACE_API_SSL_VERIFY=false for local demo only.';
                }

                throw new RuntimeException('Face attendance API request failed. HTTP ' . $status . ($error !== '' ? ': ' . $error : '') . $sslHint);
            }

            $body = (string) $curlResult;
        } else {
            $body = (string) @file_get_contents($url);
            if ($body === '') {
                throw new RuntimeException('Face attendance API request failed. cURL is not available and file_get_contents returned empty response.');
            }
        }

        $json = json_decode($body, true);
        if (!is_array($json) || empty($json['success'])) {
            throw new RuntimeException('Face attendance API returned invalid JSON response.');
        }

        return $json;
    }

    private function shouldVerifyFaceApiSsl(): bool
    {
        /*
         * LOCAL DEMO ONLY:
         * SSL verification is disabled because local AMPPS/PHP cURL may not
         * have a CA bundle configured. Before production, change this back
         * to true and configure cacert.pem in php.ini.
         */
        return false;
    }

    private function getFaceApiCaBundlePath(): string
    {
        $path = getenv('HRMS_FACE_API_CA_BUNDLE');

        if ($path === false || trim((string) $path) === '') {
            return '';
        }

        $path = trim((string) $path);

        return is_file($path) ? $path : '';
    }

    private function importFaceAttendanceRow(array $row, array $companyMapping, array $options): array
    {
        $sourceCode = (string) ($options['source_code'] ?? 'face_recognition_api');
        $updateEmployeeMaster = (bool) ($options['update_employee_master'] ?? true);
        $externalCompanyId = $this->safeString($row['company_id'] ?? ($companyMapping['external_company_id'] ?? ''));
        $externalEmployeeId = $this->safeString($row['employee_id'] ?? '');
        $externalDeviceId = $this->safeString($row['device_id'] ?? '');
        $externalRecordId = $this->safeString($row['id'] ?? '');

        if ($externalRecordId === '') {
            $externalRecordId = md5($externalCompanyId . '|' . $externalEmployeeId . '|' . ($row['check_in_time'] ?? '') . '|' . ($row['check_out_time'] ?? ''));
        }

        $brandId = $this->positiveInt($companyMapping['brand_id'] ?? null);
        $branchId = $this->positiveInt($companyMapping['default_branch_id'] ?? null);
        $deviceMap = $this->getFaceDeviceMapping($sourceCode, $externalCompanyId, $externalDeviceId);
        if (!empty($deviceMap)) {
            $branchId = $this->positiveInt($deviceMap['branch_id'] ?? null) ?: $branchId;
        }

        $checkIn = $this->normalizeDateTime($row['check_in_time'] ?? null);
        $checkOut = $this->normalizeDateTime($row['check_out_time'] ?? null);
        $attendanceDate = $checkIn ? date('Y-m-d', strtotime($checkIn)) : ($checkOut ? date('Y-m-d', strtotime($checkOut)) : null);
        $workingMinutes = $this->timeToMinutes($row['working_hours'] ?? null);

        if ($brandId <= 0 || $externalCompanyId === '' || $externalEmployeeId === '' || !$attendanceDate) {
            $this->saveFaceExternalImport($sourceCode, $externalRecordId, $row, [
                'brand_id' => $brandId ?: null,
                'branch_id' => $branchId ?: null,
                'import_status' => 'failed',
                'error_message' => 'Missing brand/company/employee/date in external attendance row.',
            ]);
            return ['status' => 'failed', 'message' => 'Missing brand/company/employee/date in external attendance row.'];
        }

        $employee = $this->findOrCreateFaceEmployee($brandId, $branchId, $externalEmployeeId, $row, $updateEmployeeMaster);
        if (empty($employee['id'])) {
            $this->saveFaceExternalImport($sourceCode, $externalRecordId, $row, [
                'brand_id' => $brandId,
                'branch_id' => $branchId ?: null,
                'employee_code' => $externalEmployeeId,
                'attendance_date' => $attendanceDate,
                'check_in_time' => $checkIn,
                'check_out_time' => $checkOut,
                'working_minutes' => $workingMinutes,
                'import_status' => 'unmatched',
                'error_message' => 'Employee could not be created or matched.',
            ]);
            return ['status' => 'unmatched', 'message' => 'Employee could not be created or matched: ' . $externalEmployeeId];
        }

        $userId = (int) $employee['id'];
        $dailyId = $this->upsertDailyAttendance([
            'brand_id' => $brandId,
            'branch_id' => $branchId ?: ($this->positiveInt($employee['branch_id'] ?? null) ?: null),
            'user_id' => $userId,
            'department_id' => $this->positiveInt($employee['department_id'] ?? null) ?: null,
            'designation_id' => $this->positiveInt($employee['designation_id'] ?? null) ?: null,
            'shift_id' => $this->positiveInt($this->getUserShiftForDate($brandId, $userId, $attendanceDate)['id'] ?? null) ?: null,
            'attendance_date' => $attendanceDate,
            'check_in_at' => $checkIn,
            'check_out_at' => $checkOut,
            'status' => $checkOut ? 'present' : 'missed_punch',
            'source' => 'device',
            'is_manual' => 0,
            'notes' => 'Imported from face recognition API. Device: ' . ($externalDeviceId !== '' ? $externalDeviceId : 'unknown') . '.',
            'created_by_user_id' => null,
            'updated_by_user_id' => null,
        ]);

        $insertedPunches = 0;
        if ($checkIn) {
            $insertedPunches += $this->insertFacePunchIfMissing($brandId, $branchId, $dailyId, $employee, $row, 'check_in', $checkIn, $sourceCode, $externalRecordId . '_in');
        }
        if ($checkOut) {
            $insertedPunches += $this->insertFacePunchIfMissing($brandId, $branchId, $dailyId, $employee, $row, 'check_out', $checkOut, $sourceCode, $externalRecordId . '_out');
        }

        $importStatus = $insertedPunches > 0 ? 'processed' : 'skipped';
        $this->saveFaceExternalImport($sourceCode, $externalRecordId, $row, [
            'brand_id' => $brandId,
            'branch_id' => $branchId ?: null,
            'user_id' => $userId,
            'employee_code' => $externalEmployeeId,
            'attendance_date' => $attendanceDate,
            'check_in_time' => $checkIn,
            'check_out_time' => $checkOut,
            'working_minutes' => $workingMinutes,
            'import_status' => $importStatus,
            'error_message' => null,
        ]);

        return [
            'status' => $insertedPunches > 0 ? 'processed' : 'updated',
            'daily_attendance_id' => $dailyId,
            'user_id' => $userId,
            'inserted_punches' => $insertedPunches,
        ];
    }

    private function getFaceDeviceMapping(string $sourceCode, string $externalCompanyId, string $externalDeviceId): array
    {
        if ($externalDeviceId === '') {
            return [];
        }

        return $this->fetchOne(
            "
            SELECT *
            FROM {$this->attendanceTable('external_device_mappings')}
            WHERE source_code = ?
              AND external_company_id = ?
              AND external_device_id = ?
              AND status = 'active'
            LIMIT 1
            ",
            [$sourceCode, $externalCompanyId, $externalDeviceId]
        );
    }

    private function findOrCreateFaceEmployee(int $brandId, int $branchId, string $employeeCode, array $row, bool $updateMaster): array
    {
        $usersTable = $this->tableName('users');
        $employee = $this->fetchOne(
            "SELECT * FROM {$usersTable} WHERE brand_id = ? AND employee_code = ? LIMIT 1",
            [$brandId, $employeeCode]
        );

        $name = $this->safeString($row['employee_name'] ?? $employeeCode);
        $names = $this->splitName($name);
        $departmentId = $this->ensureFaceDepartment($brandId, $branchId, $row['department'] ?? '');
        $status = ((string) ($row['employee_status'] ?? '1') === '1') ? 'active' : 'inactive';

        if (!empty($employee['id'])) {
            $payload = [
                'branch_id' => $branchId ?: ($this->positiveInt($employee['branch_id'] ?? null) ?: null),
                'biometric_code' => $employeeCode,
                'status' => $status,
                'updated_at' => $this->now(),
            ];

            if ($updateMaster) {
                $payload['first_name'] = $names['first_name'];
                $payload['last_name'] = $names['last_name'];
                $payload['display_name'] = $name !== '' ? $name : $employeeCode;
                if ($departmentId > 0) {
                    $payload['department_id'] = $departmentId;
                }
            }

            $this->updateRows($usersTable, $payload, ['id' => (int) $employee['id']]);

            return $this->fetchOne(
                "SELECT * FROM {$usersTable} WHERE id = ? LIMIT 1",
                [(int) $employee['id']]
            );
        }

        $insertId = $this->insertRow($usersTable, [
            'brand_id' => $brandId,
            'branch_id' => $branchId ?: null,
            'department_id' => $departmentId > 0 ? $departmentId : null,
            'designation_id' => null,
            'external_user_id' => null,
            'external_email' => null,
            'employee_code' => $employeeCode,
            'biometric_code' => $employeeCode,
            'first_name' => $names['first_name'],
            'last_name' => $names['last_name'],
            'display_name' => $name !== '' ? $name : $employeeCode,
            'work_email' => null,
            'personal_email' => null,
            'mobile' => null,
            'user_type' => 'employee',
            'can_login' => 0,
            'joining_date' => date('Y-m-d'),
            'employment_type' => 'full_time',
            'employment_stage' => 'confirmed',
            'main_user_sync_status' => 'pending',
            'status' => $status,
            'created_at' => $this->now(),
        ]);

        if ($insertId <= 0) {
            return [];
        }

        $this->ensureDefaultShiftAssignment($brandId, $branchId, $insertId);

        return $this->fetchOne(
            "SELECT * FROM {$usersTable} WHERE id = ? LIMIT 1",
            [$insertId]
        );
    }

    private function ensureFaceDepartment(int $brandId, int $branchId, $departmentName): int
    {
        $departmentName = $this->safeString($departmentName);
        if ($departmentName === '') {
            return 0;
        }

        $code = $this->departmentCodeFromName($departmentName);
        $table = $this->tableName('departments');
        $existing = $this->fetchOne(
            "SELECT id FROM {$table} WHERE brand_id = ? AND department_code = ? LIMIT 1",
            [$brandId, $code]
        );

        if (!empty($existing['id'])) {
            $this->updateRows($table, [
                'branch_id' => $branchId ?: null,
                'department_name' => $departmentName,
                'status' => 'active',
                'updated_at' => $this->now(),
            ], ['id' => (int) $existing['id']]);
            return (int) $existing['id'];
        }

        return $this->insertRow($table, [
            'brand_id' => $brandId,
            'branch_id' => $branchId ?: null,
            'department_name' => $departmentName,
            'department_code' => $code,
            'manager_user_id' => null,
            'description' => 'Imported from face attendance API.',
            'status' => 'active',
            'created_at' => $this->now(),
        ]);
    }

    private function ensureDefaultShiftAssignment(int $brandId, int $branchId, int $userId): void
    {
        $shiftTable = $this->attendanceTable('shifts');
        $assignTable = $this->attendanceTable('shift_assignments');
        $shift = $this->fetchOne(
            "SELECT id FROM {$shiftTable} WHERE brand_id = ? AND status = 'active' ORDER BY id ASC LIMIT 1",
            [$brandId]
        );

        if (empty($shift['id'])) {
            return;
        }

        $this->executeStatement(
            "
            INSERT INTO {$assignTable}
            (brand_id, branch_id, user_id, shift_id, effective_from, effective_to, is_current, status, created_at)
            VALUES (?, ?, ?, ?, ?, NULL, 1, 'active', ?)
            ON DUPLICATE KEY UPDATE
                branch_id = VALUES(branch_id),
                shift_id = VALUES(shift_id),
                status = 'active',
                updated_at = VALUES(created_at)
            ",
            [$brandId, $branchId ?: null, $userId, (int) $shift['id'], date('Y-m-d'), $this->now()]
        );
    }

    private function saveFaceExternalImport(string $sourceCode, string $externalRecordId, array $row, array $mapped): void
    {
        $table = $this->attendanceTable('external_imports');
        $externalCompanyId = $this->safeString($row['company_id'] ?? '');
        $externalEmployeeId = $this->safeString($row['employee_id'] ?? '');
        $externalDeviceId = $this->safeString($row['device_id'] ?? '');
        $payload = [
            'source_code' => $sourceCode,
            'external_record_id' => $externalRecordId,
            'external_company_id' => $externalCompanyId,
            'external_employee_id' => $externalEmployeeId,
            'external_device_id' => $externalDeviceId !== '' ? $externalDeviceId : null,
            'brand_id' => $this->positiveInt($mapped['brand_id'] ?? null) ?: null,
            'branch_id' => $this->positiveInt($mapped['branch_id'] ?? null) ?: null,
            'user_id' => $this->positiveInt($mapped['user_id'] ?? null) ?: null,
            'employee_code' => $this->nullIfEmpty($mapped['employee_code'] ?? $externalEmployeeId),
            'attendance_date' => $this->nullIfEmpty($mapped['attendance_date'] ?? null),
            'check_in_time' => $this->normalizeDateTime($mapped['check_in_time'] ?? ($row['check_in_time'] ?? null)),
            'check_out_time' => $this->normalizeDateTime($mapped['check_out_time'] ?? ($row['check_out_time'] ?? null)),
            'working_hours' => $this->nullIfEmpty($row['working_hours'] ?? null),
            'working_minutes' => (int) ($mapped['working_minutes'] ?? $this->timeToMinutes($row['working_hours'] ?? null)),
            'confidence' => $this->decimalOrNull($row['confidence'] ?? null),
            'location_lat' => $this->decimalOrNull($row['location_lat'] ?? null),
            'location_lng' => $this->decimalOrNull($row['location_lng'] ?? null),
            'recognition_mode' => $this->nullIfEmpty($row['recognition_mode'] ?? null),
            'external_employee_name' => $this->nullIfEmpty($row['employee_name'] ?? null),
            'external_department' => $this->nullIfEmpty($row['department'] ?? null),
            'external_employee_status' => $this->nullIfEmpty($row['employee_status'] ?? null),
            'external_created_at' => $this->normalizeDateTime($row['created_at'] ?? null),
            'import_status' => $mapped['import_status'] ?? 'pending',
            'error_message' => $mapped['error_message'] ?? null,
            'raw_payload' => json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'updated_at' => $this->now(),
        ];

        $sql = "
            INSERT INTO {$table}
            (`" . implode('`, `', array_keys($payload)) . "`, `created_at`)
            VALUES (" . implode(', ', array_fill(0, count($payload), '?')) . ", ?)
            ON DUPLICATE KEY UPDATE
                external_device_id = VALUES(external_device_id),
                brand_id = VALUES(brand_id),
                branch_id = VALUES(branch_id),
                user_id = VALUES(user_id),
                employee_code = VALUES(employee_code),
                attendance_date = VALUES(attendance_date),
                check_in_time = VALUES(check_in_time),
                check_out_time = VALUES(check_out_time),
                working_hours = VALUES(working_hours),
                working_minutes = VALUES(working_minutes),
                confidence = VALUES(confidence),
                location_lat = VALUES(location_lat),
                location_lng = VALUES(location_lng),
                recognition_mode = VALUES(recognition_mode),
                external_employee_name = VALUES(external_employee_name),
                external_department = VALUES(external_department),
                external_employee_status = VALUES(external_employee_status),
                external_created_at = VALUES(external_created_at),
                import_status = VALUES(import_status),
                error_message = VALUES(error_message),
                raw_payload = VALUES(raw_payload),
                updated_at = VALUES(updated_at)
        ";

        $values = array_values($payload);
        $values[] = $this->now();
        $this->executeStatement($sql, $values);
    }

    private function insertFacePunchIfMissing(int $brandId, int $branchId, int $dailyId, array $employee, array $row, string $punchType, string $punchTime, string $sourceCode, string $externalPunchId): int
    {
        $table = $this->attendanceTable('attendance_punches');
        $externalPunchId = $sourceCode . '_' . $externalPunchId;
        $existing = $this->fetchOne(
            "SELECT id FROM {$table} WHERE brand_id = ? AND external_punch_id = ? LIMIT 1",
            [$brandId, $externalPunchId]
        );

        if (!empty($existing['id'])) {
            return 0;
        }

        $this->insertRow($table, [
            'brand_id' => $brandId,
            'branch_id' => $branchId ?: null,
            'daily_attendance_id' => $dailyId > 0 ? $dailyId : null,
            'user_id' => (int) $employee['id'],
            'shift_id' => null,
            'attendance_location_id' => null,
            'punch_type' => $punchType,
            'punch_time' => $punchTime,
            'punch_source' => 'device',
            'biometric_code' => $this->nullIfEmpty($row['employee_id'] ?? null),
            'device_identifier' => $this->nullIfEmpty($row['device_id'] ?? null),
            'external_punch_id' => $externalPunchId,
            'latitude' => $this->decimalOrNull($row['location_lat'] ?? null),
            'longitude' => $this->decimalOrNull($row['location_lng'] ?? null),
            'ip_address' => null,
            'remarks' => 'Imported from face recognition API. Confidence: ' . $this->safeString($row['confidence'] ?? 'N/A') . ', mode: ' . $this->safeString($row['recognition_mode'] ?? 'unknown') . '.',
            'created_by_user_id' => null,
            'created_at' => $this->now(),
        ]);

        return 1;
    }

    private function startFaceSyncRun(int $brandId, string $sourceCode, string $externalCompanyId, string $syncMode, string $employeeId = ''): array
    {
        $table = $this->attendanceTable('external_sync_runs');
        $running = $this->fetchOne(
            "
            SELECT id, started_at
            FROM {$table}
            WHERE brand_id = ?
              AND source_code = ?
              AND external_company_id = ?
              AND status = 'running'
              AND started_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
            ORDER BY id DESC
            LIMIT 1
            ",
            [$brandId, $sourceCode, $externalCompanyId]
        );

        if (!empty($running['id'])) {
            return [
                'started' => false,
                'message' => 'Attendance sync is already running from ' . ($running['started_at'] ?? 'recently') . '.',
            ];
        }

        $runId = $this->insertRow($table, [
            'source_code' => $sourceCode,
            'brand_id' => $brandId,
            'external_company_id' => $externalCompanyId,
            'sync_mode' => $syncMode,
            'requested_employee_id' => $employeeId !== '' ? $employeeId : null,
            'status' => 'running',
            'started_at' => $this->now(),
        ]);

        return ['started' => true, 'run_id' => $runId];
    }

    private function finishFaceSyncRun(int $runId, string $status, array $summary, string $errorMessage = ''): void
    {
        if ($runId <= 0) {
            return;
        }

        $this->updateRows($this->attendanceTable('external_sync_runs'), [
            'status' => in_array($status, ['completed', 'failed', 'skipped'], true) ? $status : 'completed',
            'finished_at' => $this->now(),
            'imported_count' => (int) ($summary['imported_count'] ?? 0),
            'updated_count' => (int) ($summary['updated_count'] ?? 0),
            'skipped_count' => (int) ($summary['skipped_count'] ?? 0),
            'unmatched_count' => (int) ($summary['unmatched_count'] ?? 0),
            'failed_count' => (int) ($summary['failed_count'] ?? 0),
            'error_message' => $errorMessage !== '' ? $errorMessage : null,
            'summary_json' => json_encode($summary, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ], ['id' => $runId]);
    }

    /**
     * Normalize Attendance API event timestamps into HRMS local wall-clock time.
     *
     * External events arrive as ISO-8601 with offsets (e.g. 2026-08-25T09:15:00+05:30).
     * PHP CLI often defaults to UTC, so a plain strtotime()+date() would store 03:45:00
     * and break shift/late/OT calculations that use local shift times.
     */
    private function normalizeAttendanceApiDateTime($value): ?string
    {
        $value = $this->safeString($value);
        if ($value === '' || strtolower($value) === 'null') {
            return null;
        }

        $timezoneName = $this->attendanceApiTimezoneName();

        try {
            /*
             * Device/filter API event_at values are wall-clock local times without
             * an offset. Interpreting them as UTC then converting to Asia/Kolkata
             * incorrectly shifts punches by +05:30 and breaks Daily calculation.
             *
             * - Explicit Z / offset → convert into attendance timezone
             * - Naive datetime → treat as already in attendance timezone
             */
            $hasExplicitZone = (bool) preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $value);
            if ($hasExplicitZone) {
                $dateTime = new \DateTimeImmutable($value);
                $dateTime = $dateTime->setTimezone(new \DateTimeZone($timezoneName));
            } else {
                $dateTime = new \DateTimeImmutable($value, new \DateTimeZone($timezoneName));
            }

            return $dateTime->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            $time = strtotime($value);
            return $time ? date('Y-m-d H:i:s', $time) : null;
        }
    }

    private function attendanceApiTimezoneName(): string
    {
        $configured = getenv('HRMS_DB_TIMEZONE');
        if (is_string($configured) && trim($configured) !== '') {
            $configured = trim($configured);
            // Accept "+05:30" style offsets from HRMS DB config.
            if (preg_match('/^[+-]\d{2}:\d{2}$/', $configured)) {
                return $configured;
            }
            try {
                new \DateTimeZone($configured);
                return $configured;
            } catch (\Throwable $e) {
                // fall through
            }
        }

        return 'Asia/Kolkata';
    }

    private function normalizeDateTime($value): ?string
    {
        $value = $this->safeString($value);
        if ($value === '' || strtolower($value) === 'null') {
            return null;
        }

        $time = strtotime($value);
        return $time ? date('Y-m-d H:i:s', $time) : null;
    }

    private function timeToMinutes($time): int
    {
        $time = $this->safeString($time);
        if ($time === '') {
            return 0;
        }

        $parts = explode(':', $time);
        $hours = (int) ($parts[0] ?? 0);
        $minutes = (int) ($parts[1] ?? 0);
        $seconds = (int) ($parts[2] ?? 0);
        $total = ($hours * 60) + $minutes;
        return $seconds >= 30 ? $total + 1 : $total;
    }

    private function decimalOrNull($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        return is_numeric($value) ? (float) $value : null;
    }

    private function splitName(string $name): array
    {
        $name = trim($name);
        if ($name === '') {
            return ['first_name' => 'Employee', 'last_name' => null];
        }
        $parts = preg_split('/\s+/', $name);
        $first = array_shift($parts);
        $last = !empty($parts) ? implode(' ', $parts) : null;
        return ['first_name' => $first ?: $name, 'last_name' => $last];
    }

    private function departmentCodeFromName(string $name): string
    {
        $name = strtoupper(trim($name));
        if ($name === 'HUMAN RESOURCES') {
            return 'HR';
        }
        if ($name === 'ENGINEERING') {
            return 'ENG';
        }

        $code = preg_replace('/[^A-Z0-9]+/', '_', $name);
        $code = trim((string) $code, '_');
        return substr($code !== '' ? $code : 'DEPT', 0, 50);
    }

    /**
     * Shared filter dropdown data for Daily, Monthly, Manual and Correction pages.
     */
    public function getFiltersData(int $brandId, ?int $branchId = null): array
    {
        $brandId = $this->positiveInt($brandId);

        if ($brandId <= 0) {
            return [
                'branches'     => [],
                'departments'  => [],
                'designations' => [],
                'shifts'       => [],
                'locations'    => [],
            ];
        }

        $branchesTable     = $this->tableName('branches');
        $departmentsTable  = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $shiftsTable       = $this->attendanceTable('shifts');
        $locationsTable    = $this->attendanceTable('locations');

        $branchWhere = '';
        $binds = [$brandId];

        if ($branchId !== null && $this->positiveInt($branchId) > 0) {
            $branchWhere = ' AND branch_id = ? ';
            $binds[] = $this->positiveInt($branchId);
        }

        return [
            'branches' => $this->fetchAll(
                "
                SELECT id, branch_name, branch_code
                FROM {$branchesTable}
                WHERE brand_id = ?
                  AND status = 'active'
                ORDER BY branch_name ASC
                ",
                [$brandId]
            ),

            'departments' => $this->fetchAll(
                "
                SELECT id, branch_id, department_name, department_code
                FROM {$departmentsTable}
                WHERE brand_id = ?
                  {$branchWhere}
                  AND status = 'active'
                ORDER BY department_name ASC
                ",
                $binds
            ),

            'designations' => $this->fetchAll(
                "
                SELECT
                    des.id,
                    des.department_id,
                    d.branch_id,
                    des.designation_name,
                    des.designation_code,
                    des.pay_grade,
                    des.level_name
                FROM {$designationsTable} des
                INNER JOIN {$departmentsTable} d
                    ON d.id = des.department_id
                WHERE des.brand_id = ?
                  {$branchWhere}
                  AND des.status = 'active'
                  AND d.status = 'active'
                ORDER BY des.designation_name ASC
                ",
                $binds
            ),

            'shifts' => $this->fetchAll(
                "
                SELECT id, branch_id, shift_name, shift_code, start_time, end_time, grace_minutes, is_overnight
                FROM {$shiftsTable}
                WHERE brand_id = ?
                  {$branchWhere}
                  AND status = 'active'
                ORDER BY start_time ASC, shift_name ASC
                ",
                $binds
            ),

            'locations' => $this->fetchAll(
                "
                SELECT id, branch_id, location_name, location_code
                FROM {$locationsTable}
                WHERE brand_id = ?
                  {$branchWhere}
                  AND status = 'active'
                ORDER BY location_name ASC
                ",
                $binds
            ),
        ];
    }

    /**
     * Daily Attendance page: cards + employee table.
     */
    public function getDailyAttendanceData(array $filters): array
    {
        $date = $this->normalDate($filters['date'] ?? null, date('Y-m-d'));
        $limit = $this->safeLimit($filters['limit'] ?? 20, 20, 500);
        $offset = max(0, (int) ($filters['offset'] ?? 0));

        $filters['date'] = $date;
        $filters['limit'] = $limit;
        $filters['offset'] = $offset;

        $stats = $this->getDailyAttendanceStats($filters);
        $rows  = $this->getDailyAttendanceRows($filters);
        $filteredTotal = $this->countDailyAttendanceRows($filters);

        $rowSource = 'enriched';
        $countSource = 'enriched';
        $statsSource = 'enriched';

        /*
         * The enriched Daily Attendance query intentionally joins several
         * attendance tables. During a rolling deployment, one missing/older
         * column can make HRMSBaseModel fail-soft to an empty result rather
         * than throw. Daily Attendance must never turn that into a blank page.
         *
         * If the enriched row query returns no rows, run a schema-aware reader
         * regardless of the enriched count. This also covers the case where the
         * count query itself failed because the shift-assignment schema differs.
         */
        if (empty($rows)) {
            $fallbackRows = $this->getDailyAttendanceRowsSchemaSafe($filters);

            if (!empty($fallbackRows)) {
                $rows = $fallbackRows;
                $rowSource = 'schema_safe_fallback';

                $safeTotal = $this->countDailyAttendanceRowsSchemaSafe($filters);
                if ($safeTotal > 0) {
                    $filteredTotal = $safeTotal;
                    $countSource = 'schema_safe_fallback';
                } elseif ($filteredTotal <= 0) {
                    // Last-resort truthful lower bound; never report 0 while
                    // actual rows are on screen.
                    $filteredTotal = $offset + count($rows);
                    $countSource = 'row_lower_bound';
                }

                log_message(
                    'warning',
                    'HRMS Daily Attendance used schema-safe row fallback for brand '
                    . (int) ($filters['brand_id'] ?? 0)
                    . ' date=' . $date
                    . ' rows=' . count($rows)
                    . ' total=' . $filteredTotal
                );
            }
        }

        /*
         * Stats use the same attendance/shift joins as the enriched list. If
         * they came back empty/zero while the page has a real employee
         * population, rebuild the KPI counts with the same schema-aware guards.
         */
        $populationTotal = (int) ($stats['total_employees'] ?? 0);
        if ($populationTotal <= 0 && ($filteredTotal > 0 || !empty($rows))) {
            $safeStats = $this->getDailyAttendanceStatsSchemaSafe($filters);

            if ((int) ($safeStats['total_employees'] ?? 0) > 0) {
                $stats = $safeStats;
                $populationTotal = (int) $safeStats['total_employees'];
                $statsSource = 'schema_safe_fallback';
            }
        }

        if ($populationTotal <= 0) {
            $populationTotal = $filteredTotal;
        }

        return [
            'date'                    => $date,
            'stats'                   => $stats,
            'rows'                    => $rows,
            'total'                   => $filteredTotal,
            'total_employees'         => $populationTotal,
            'filtered_employee_count' => $filteredTotal,
            'row_source'              => $rowSource,
            'count_source'            => $countSource,
            'stats_source'            => $statsSource,
            'filters'                 => $filters,
        ];
    }

    public function getDailyAttendanceStats(array $filters): array
    {
        $usersTable       = $this->tableName('users');
        $dailyTable       = $this->attendanceTable('daily_attendance');
        $assignmentsTable = $this->attendanceTable('shift_assignments');

        $date = $this->normalDate($filters['date'] ?? null, date('Y-m-d'));
        $params = [$date, $date, $date];
        $where = $this->buildDailyEmployeeWhere($filters, $params, false);

        $row = $this->fetchOne(
            "
            SELECT
                COUNT(DISTINCT u.id) AS total_employees,
                SUM(CASE WHEN da.id IS NOT NULL AND da.status = 'present' THEN 1 ELSE 0 END) AS present_count,
                SUM(CASE WHEN da.id IS NOT NULL AND da.status = 'late' THEN 1 ELSE 0 END) AS late_count,
                SUM(CASE WHEN da.id IS NOT NULL AND da.status = 'absent' THEN 1 ELSE 0 END) AS absent_count,
                SUM(CASE WHEN da.id IS NOT NULL AND da.status = 'on_leave' THEN 1 ELSE 0 END) AS leave_count,
                SUM(CASE WHEN da.id IS NOT NULL AND da.status = 'week_off' THEN 1 ELSE 0 END) AS week_off_count,
                SUM(CASE WHEN da.id IS NOT NULL AND da.status = 'holiday' THEN 1 ELSE 0 END) AS holiday_count,
                SUM(CASE WHEN da.id IS NOT NULL AND da.status = 'half_day' THEN 1 ELSE 0 END) AS half_day_count,
                SUM(CASE WHEN da.id IS NOT NULL AND da.status = 'missed_punch' THEN 1 ELSE 0 END) AS missed_punch_count,
                SUM(CASE WHEN da.id IS NOT NULL AND da.status = 'work_from_home' THEN 1 ELSE 0 END) AS work_from_home_count,
                SUM(CASE WHEN da.id IS NULL OR da.status IS NULL OR da.status = '' OR da.status IN ('pending', 'not_marked', 'unconfirmed') THEN 1 ELSE 0 END) AS pending_count
            FROM {$usersTable} u
            LEFT JOIN {$dailyTable} da
                ON da.brand_id = u.brand_id
               AND da.user_id = u.id
               AND da.attendance_date = ?
            LEFT JOIN {$assignmentsTable} usa
                ON usa.brand_id = u.brand_id
               AND usa.user_id = u.id
               AND usa.status = 'active'
               AND usa.is_current = 1
               AND usa.effective_from <= ?
               AND (usa.effective_to IS NULL OR usa.effective_to >= ?)
            WHERE {$where}
            ",
            $params
        );

        $total = (int) ($row['total_employees'] ?? 0);
        $present = (int) ($row['present_count'] ?? 0);
        $late = (int) ($row['late_count'] ?? 0);
        $absent = (int) ($row['absent_count'] ?? 0);
        $leave = (int) ($row['leave_count'] ?? 0);
        $weekOff = (int) ($row['week_off_count'] ?? 0);
        $pending = (int) ($row['pending_count'] ?? 0);

        return [
            'total_employees'   => $total,
            'present_count'     => $present,
            'late_count'        => $late,
            'absent_count'      => $absent,
            'leave_count'       => $leave,
            'on_leave_count'    => $leave,
            'week_off_count'    => $weekOff,
            'holiday_count'     => (int) ($row['holiday_count'] ?? 0),
            'half_day_count'    => (int) ($row['half_day_count'] ?? 0),
            'missed_punch_count' => (int) ($row['missed_punch_count'] ?? 0),
            'work_from_home_count' => (int) ($row['work_from_home_count'] ?? 0),
            'pending_count'     => $pending,
            'present_percent'   => $this->percentage($present, $total),
            'late_percent'      => $this->percentage($late, $total),
            'absent_percent'    => $this->percentage($absent, $total),
            'leave_percent'     => $this->percentage($leave, $total),
            'week_off_percent'  => $this->percentage($weekOff, $total),
            'pending_percent'   => $this->percentage($pending, $total),
        ];
    }

    public function getDailyAttendanceRows(array $filters): array
    {
        $usersTable        = $this->tableName('users');
        $branchesTable     = $this->tableName('branches');
        $departmentsTable  = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $dailyTable        = $this->attendanceTable('daily_attendance');
        $shiftsTable       = $this->attendanceTable('shifts');
        $locationsTable    = $this->attendanceTable('locations');
        $assignmentsTable  = $this->attendanceTable('shift_assignments');

        $date = $this->normalDate($filters['date'] ?? null, date('Y-m-d'));
        $limit = $this->safeLimit($filters['limit'] ?? 20, 20, 500);
        $offset = max(0, (int) ($filters['offset'] ?? 0));

        $params = [$date, $date, $date, $date];

        $sourceKeySelect = $this->dailyAttendanceColumnExists('attendance_source_key')
            ? "COALESCE(da.attendance_source_key, da.source, 'pending') AS attendance_source_key,"
            : "COALESCE(da.source, 'pending') AS attendance_source_key,";
        $evidenceStatusSelect = $this->dailyAttendanceColumnExists('evidence_status')
            ? "COALESCE(da.evidence_status, '') AS evidence_status,"
            : "'' AS evidence_status,";
        $breakdownSelect = $this->dailyAttendanceColumnExists('calculation_breakdown_json')
            ? "da.calculation_breakdown_json,"
            : "NULL AS calculation_breakdown_json,";

        $where = $this->buildDailyEmployeeWhere($filters, $params, true);

        $params[] = $limit;
        $params[] = $offset;

        return $this->fetchAll(
            "
            SELECT
                u.id AS user_id,
                u.employee_code,
                u.display_name,
                u.mobile,
                u.work_email,
                u.branch_id AS user_branch_id,
                b.branch_name,
                u.department_id,
                d.department_name,
                u.designation_id,
                des.designation_name,
                da.id AS daily_attendance_id,
                COALESCE(da.shift_id, usa.shift_id) AS shift_id,
                s.shift_name,
                s.shift_code,
                da.attendance_location_id,
                al.location_name,
                ? AS attendance_date,
                da.scheduled_start_time,
                da.scheduled_end_time,
                da.check_in_at,
                da.check_out_at,
                CASE WHEN da.check_in_at IS NULL THEN '-' ELSE DATE_FORMAT(da.check_in_at, '%h:%i %p') END AS check_in_display,
                CASE WHEN da.check_out_at IS NULL THEN '-' ELSE DATE_FORMAT(da.check_out_at, '%h:%i %p') END AS check_out_display,
                da.work_minutes,
                da.late_minutes,
                da.early_leave_minutes,
                da.overtime_minutes,
                CASE WHEN da.id IS NULL OR da.status IS NULL OR da.status = '' THEN 'pending' ELSE da.status END AS status,
                da.approval_status,
                COALESCE(da.source, 'pending') AS source,
                {$sourceKeySelect}
                {$evidenceStatusSelect}
                {$breakdownSelect}
                COALESCE(da.is_manual, 0) AS is_manual,
                da.manual_reason,
                da.notes
            FROM {$usersTable} u
            LEFT JOIN {$dailyTable} da
                ON da.brand_id = u.brand_id
               AND da.user_id = u.id
               AND da.attendance_date = ?
            LEFT JOIN {$assignmentsTable} usa
                ON usa.brand_id = u.brand_id
               AND usa.user_id = u.id
               AND usa.status = 'active'
               AND usa.is_current = 1
               AND usa.effective_from <= ?
               AND (usa.effective_to IS NULL OR usa.effective_to >= ?)
            LEFT JOIN {$branchesTable} b
                ON b.id = COALESCE(da.branch_id, u.branch_id)
            LEFT JOIN {$departmentsTable} d
                ON d.id = u.department_id
            LEFT JOIN {$designationsTable} des
                ON des.id = u.designation_id
            LEFT JOIN {$shiftsTable} s
                ON s.id = COALESCE(da.shift_id, usa.shift_id)
            LEFT JOIN {$locationsTable} al
                ON al.id = da.attendance_location_id
            WHERE {$where}
            ORDER BY u.display_name ASC
            LIMIT ? OFFSET ?
            ",
            $params
        );
    }

    /**
     * Compatibility reader for Daily Attendance.
     *
     * The normal reader intentionally exposes rich attendance details. During a
     * rolling deployment an older database may not yet have every optional
     * detail column. mysqli prepare/execute failures are fail-soft in the HRMS
     * base model, which historically appeared as a completely blank grid.
     *
     * This reader builds the SELECT from information_schema and therefore never
     * requires optional Daily Attendance columns/tables merely to list people.
     */
    /**
     * Schema-safe Daily Attendance filtered count.
     *
     * Mirrors the list filters but only joins attendance/shift tables when the
     * minimum required columns exist. This prevents "0 of N" or a blank page
     * when an older attendance schema makes the enriched count query fail.
     */
    private function countDailyAttendanceRowsSchemaSafe(array $filters): int
    {
        $usersTable       = $this->tableName('users');
        $dailyTable       = $this->attendanceTable('daily_attendance');
        $assignmentsTable = $this->attendanceTable('shift_assignments');

        $date = $this->normalDate($filters['date'] ?? null, date('Y-m-d'));

        $hasDaily = $this->tableExists($dailyTable)
            && $this->tableColumnExists($dailyTable, 'brand_id')
            && $this->tableColumnExists($dailyTable, 'user_id')
            && $this->tableColumnExists($dailyTable, 'attendance_date');

        $hasAssignments = $this->tableExists($assignmentsTable)
            && $this->tableColumnExists($assignmentsTable, 'brand_id')
            && $this->tableColumnExists($assignmentsTable, 'user_id')
            && $this->tableColumnExists($assignmentsTable, 'shift_id')
            && $this->tableColumnExists($assignmentsTable, 'effective_from');

        $dailyShift = $hasDaily && $this->tableColumnExists($dailyTable, 'shift_id')
            ? 'da.shift_id'
            : 'NULL';
        $assignmentShift = $hasAssignments ? 'usa.shift_id' : 'NULL';

        if ($dailyShift !== 'NULL' && $assignmentShift !== 'NULL') {
            $shiftExpression = 'COALESCE(' . $dailyShift . ', ' . $assignmentShift . ')';
        } elseif ($dailyShift !== 'NULL') {
            $shiftExpression = $dailyShift;
        } else {
            $shiftExpression = $assignmentShift;
        }

        $joinParams = array();
        $joins = '';

        if ($hasDaily) {
            $joins .= "
            LEFT JOIN {$dailyTable} da
                ON da.brand_id = u.brand_id
               AND da.user_id = u.id
               AND da.attendance_date = ?";
            $joinParams[] = $date;
        }

        if ($hasAssignments) {
            $joins .= "
            LEFT JOIN {$assignmentsTable} usa
                ON usa.brand_id = u.brand_id
               AND usa.user_id = u.id";

            if ($this->tableColumnExists($assignmentsTable, 'status')) {
                $joins .= "
               AND usa.status = 'active'";
            }
            if ($this->tableColumnExists($assignmentsTable, 'is_current')) {
                $joins .= "
               AND usa.is_current = 1";
            }

            $joins .= "
               AND usa.effective_from <= ?";
            $joinParams[] = $date;

            if ($this->tableColumnExists($assignmentsTable, 'effective_to')) {
                $joins .= "
               AND (usa.effective_to IS NULL OR usa.effective_to >= ?)";
                $joinParams[] = $date;
            }
        }

        $whereParams = array();
        $where = $this->buildActiveUserWhere($filters, $whereParams);

        $shiftId = $this->positiveInt($filters['shift_id'] ?? null);
        if ($shiftId > 0) {
            if ($shiftExpression === 'NULL') {
                $where .= ' AND 1 = 0 ';
            } else {
                $where .= ' AND ' . $shiftExpression . ' = ? ';
                $whereParams[] = $shiftId;
            }
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        $status = str_replace(array('-', ' '), '_', $status);

        if ($status !== '') {
            $hasStatus = $hasDaily && $this->tableColumnExists($dailyTable, 'status');

            if (!$hasStatus) {
                if (!in_array($status, array('pending', 'not_marked', 'unconfirmed'), true)) {
                    $where .= ' AND 1 = 0 ';
                }
            } elseif (in_array($status, array('pending', 'not_marked', 'unconfirmed'), true)) {
                $where .= " AND (
                    da.id IS NULL
                    OR da.status IS NULL
                    OR da.status = ''
                    OR da.status IN ('pending', 'not_marked', 'unconfirmed')
                ) ";
            } elseif (in_array($status, $this->attendanceStatuses, true)) {
                $where .= ' AND da.status = ? ';
                $whereParams[] = $status;
            }
        }

        $search = $this->nullIfEmpty($filters['search'] ?? null);
        if ($search !== null) {
            $searchParts = array(
                'u.display_name LIKE ?',
                'u.employee_code LIKE ?',
            );
            $keyword = '%' . $search . '%';
            $whereParams[] = $keyword;
            $whereParams[] = $keyword;

            if ($this->tableColumnExists($usersTable, 'mobile')) {
                $searchParts[] = 'u.mobile LIKE ?';
                $whereParams[] = $keyword;
            }
            if ($this->tableColumnExists($usersTable, 'work_email')) {
                $searchParts[] = 'u.work_email LIKE ?';
                $whereParams[] = $keyword;
            }

            $where .= ' AND (' . implode(' OR ', $searchParts) . ') ';
        }

        $row = $this->fetchOne(
            "
            SELECT COUNT(DISTINCT u.id) AS total
            FROM {$usersTable} u
            {$joins}
            WHERE {$where}
            ",
            array_merge($joinParams, $whereParams)
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Schema-safe KPI population for Daily Attendance.
     *
     * Search/status are intentionally excluded just like the normal
     * getDailyAttendanceStats() implementation; organization and shift filters
     * still apply. DISTINCT user counting avoids duplicate shift rows inflating
     * the cards.
     */
    private function getDailyAttendanceStatsSchemaSafe(array $filters): array
    {
        $usersTable       = $this->tableName('users');
        $dailyTable       = $this->attendanceTable('daily_attendance');
        $assignmentsTable = $this->attendanceTable('shift_assignments');

        $date = $this->normalDate($filters['date'] ?? null, date('Y-m-d'));

        $hasDaily = $this->tableExists($dailyTable)
            && $this->tableColumnExists($dailyTable, 'brand_id')
            && $this->tableColumnExists($dailyTable, 'user_id')
            && $this->tableColumnExists($dailyTable, 'attendance_date');

        $hasStatus = $hasDaily
            && $this->tableColumnExists($dailyTable, 'id')
            && $this->tableColumnExists($dailyTable, 'status');

        $hasAssignments = $this->tableExists($assignmentsTable)
            && $this->tableColumnExists($assignmentsTable, 'brand_id')
            && $this->tableColumnExists($assignmentsTable, 'user_id')
            && $this->tableColumnExists($assignmentsTable, 'shift_id')
            && $this->tableColumnExists($assignmentsTable, 'effective_from');

        $dailyShift = $hasDaily && $this->tableColumnExists($dailyTable, 'shift_id')
            ? 'da.shift_id'
            : 'NULL';
        $assignmentShift = $hasAssignments ? 'usa.shift_id' : 'NULL';

        if ($dailyShift !== 'NULL' && $assignmentShift !== 'NULL') {
            $shiftExpression = 'COALESCE(' . $dailyShift . ', ' . $assignmentShift . ')';
        } elseif ($dailyShift !== 'NULL') {
            $shiftExpression = $dailyShift;
        } else {
            $shiftExpression = $assignmentShift;
        }

        $joinParams = array();
        $joins = '';

        if ($hasDaily) {
            $joins .= "
            LEFT JOIN {$dailyTable} da
                ON da.brand_id = u.brand_id
               AND da.user_id = u.id
               AND da.attendance_date = ?";
            $joinParams[] = $date;
        }

        if ($hasAssignments) {
            $joins .= "
            LEFT JOIN {$assignmentsTable} usa
                ON usa.brand_id = u.brand_id
               AND usa.user_id = u.id";

            if ($this->tableColumnExists($assignmentsTable, 'status')) {
                $joins .= "
               AND usa.status = 'active'";
            }
            if ($this->tableColumnExists($assignmentsTable, 'is_current')) {
                $joins .= "
               AND usa.is_current = 1";
            }

            $joins .= "
               AND usa.effective_from <= ?";
            $joinParams[] = $date;

            if ($this->tableColumnExists($assignmentsTable, 'effective_to')) {
                $joins .= "
               AND (usa.effective_to IS NULL OR usa.effective_to >= ?)";
                $joinParams[] = $date;
            }
        }

        $whereParams = array();
        $where = $this->buildActiveUserWhere($filters, $whereParams);

        $shiftId = $this->positiveInt($filters['shift_id'] ?? null);
        if ($shiftId > 0) {
            if ($shiftExpression === 'NULL') {
                $where .= ' AND 1 = 0 ';
            } else {
                $where .= ' AND ' . $shiftExpression . ' = ? ';
                $whereParams[] = $shiftId;
            }
        }

        if ($hasStatus) {
            $presentExpr = "COUNT(DISTINCT CASE WHEN da.status = 'present' THEN u.id END)";
            $lateExpr = "COUNT(DISTINCT CASE WHEN da.status = 'late' THEN u.id END)";
            $absentExpr = "COUNT(DISTINCT CASE WHEN da.status = 'absent' THEN u.id END)";
            $leaveExpr = "COUNT(DISTINCT CASE WHEN da.status = 'on_leave' THEN u.id END)";
            $weekOffExpr = "COUNT(DISTINCT CASE WHEN da.status = 'week_off' THEN u.id END)";
            $holidayExpr = "COUNT(DISTINCT CASE WHEN da.status = 'holiday' THEN u.id END)";
            $halfDayExpr = "COUNT(DISTINCT CASE WHEN da.status = 'half_day' THEN u.id END)";
            $missedExpr = "COUNT(DISTINCT CASE WHEN da.status = 'missed_punch' THEN u.id END)";
            $wfhExpr = "COUNT(DISTINCT CASE WHEN da.status = 'work_from_home' THEN u.id END)";
            $pendingExpr = "COUNT(DISTINCT CASE WHEN
                da.id IS NULL
                OR da.status IS NULL
                OR da.status = ''
                OR da.status IN ('pending', 'not_marked', 'unconfirmed')
                THEN u.id END)";
        } else {
            $presentExpr = '0';
            $lateExpr = '0';
            $absentExpr = '0';
            $leaveExpr = '0';
            $weekOffExpr = '0';
            $holidayExpr = '0';
            $halfDayExpr = '0';
            $missedExpr = '0';
            $wfhExpr = '0';
            $pendingExpr = 'COUNT(DISTINCT u.id)';
        }

        $row = $this->fetchOne(
            "
            SELECT
                COUNT(DISTINCT u.id) AS total_employees,
                {$presentExpr} AS present_count,
                {$lateExpr} AS late_count,
                {$absentExpr} AS absent_count,
                {$leaveExpr} AS leave_count,
                {$weekOffExpr} AS week_off_count,
                {$holidayExpr} AS holiday_count,
                {$halfDayExpr} AS half_day_count,
                {$missedExpr} AS missed_punch_count,
                {$wfhExpr} AS work_from_home_count,
                {$pendingExpr} AS pending_count
            FROM {$usersTable} u
            {$joins}
            WHERE {$where}
            ",
            array_merge($joinParams, $whereParams)
        );

        $total = (int) ($row['total_employees'] ?? 0);
        $present = (int) ($row['present_count'] ?? 0);
        $late = (int) ($row['late_count'] ?? 0);
        $absent = (int) ($row['absent_count'] ?? 0);
        $leave = (int) ($row['leave_count'] ?? 0);
        $weekOff = (int) ($row['week_off_count'] ?? 0);
        $pending = (int) ($row['pending_count'] ?? 0);

        return array(
            'total_employees' => $total,
            'present_count' => $present,
            'late_count' => $late,
            'absent_count' => $absent,
            'leave_count' => $leave,
            'on_leave_count' => $leave,
            'week_off_count' => $weekOff,
            'holiday_count' => (int) ($row['holiday_count'] ?? 0),
            'half_day_count' => (int) ($row['half_day_count'] ?? 0),
            'missed_punch_count' => (int) ($row['missed_punch_count'] ?? 0),
            'work_from_home_count' => (int) ($row['work_from_home_count'] ?? 0),
            'pending_count' => $pending,
            'present_percent' => $this->percentage($present, $total),
            'late_percent' => $this->percentage($late, $total),
            'absent_percent' => $this->percentage($absent, $total),
            'leave_percent' => $this->percentage($leave, $total),
            'week_off_percent' => $this->percentage($weekOff, $total),
            'pending_percent' => $this->percentage($pending, $total),
        );
    }

    private function getDailyAttendanceRowsSchemaSafe(array $filters): array
    {
        $usersTable        = $this->tableName('users');
        $branchesTable     = $this->tableName('branches');
        $departmentsTable  = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $dailyTable        = $this->attendanceTable('daily_attendance');
        $assignmentsTable  = $this->attendanceTable('shift_assignments');
        $shiftsTable       = $this->attendanceTable('shifts');
        $locationsTable    = $this->attendanceTable('locations');

        $date = $this->normalDate($filters['date'] ?? null, date('Y-m-d'));
        $limit = $this->safeLimit($filters['limit'] ?? 20, 20, 500);
        $offset = max(0, (int) ($filters['offset'] ?? 0));

        $hasDaily = $this->tableExists($dailyTable)
            && $this->tableColumnExists($dailyTable, 'brand_id')
            && $this->tableColumnExists($dailyTable, 'user_id')
            && $this->tableColumnExists($dailyTable, 'attendance_date');

        $hasAssignments = $this->tableExists($assignmentsTable)
            && $this->tableColumnExists($assignmentsTable, 'brand_id')
            && $this->tableColumnExists($assignmentsTable, 'user_id')
            && $this->tableColumnExists($assignmentsTable, 'shift_id')
            && $this->tableColumnExists($assignmentsTable, 'effective_from');

        $daily = function (string $column, string $fallback = 'NULL') use ($dailyTable, $hasDaily): string {
            return $hasDaily && $this->tableColumnExists($dailyTable, $column)
                ? 'da.`' . $column . '`'
                : $fallback;
        };

        $assignmentShift = $hasAssignments ? 'usa.shift_id' : 'NULL';
        $dailyShift = $daily('shift_id');

        if ($dailyShift !== 'NULL' && $assignmentShift !== 'NULL') {
            $shiftExpression = 'COALESCE(' . $dailyShift . ', ' . $assignmentShift . ')';
        } elseif ($dailyShift !== 'NULL') {
            $shiftExpression = $dailyShift;
        } else {
            $shiftExpression = $assignmentShift;
        }

        $dailyBranch = $daily('branch_id');
        $branchExpression = $dailyBranch !== 'NULL'
            ? 'COALESCE(' . $dailyBranch . ', u.branch_id)'
            : 'u.branch_id';

        $attendanceLocationExpression = $daily('attendance_location_id');

        $select = array(
            'u.id AS user_id',
            'u.employee_code',
            'u.display_name',
            $this->tableColumnExists($usersTable, 'mobile') ? 'u.mobile' : "'' AS mobile",
            $this->tableColumnExists($usersTable, 'work_email') ? 'u.work_email' : "'' AS work_email",
            'u.branch_id AS user_branch_id',
            $this->tableExists($branchesTable) ? 'b.branch_name' : "'' AS branch_name",
            'u.department_id',
            $this->tableExists($departmentsTable) ? 'd.department_name' : "'' AS department_name",
            'u.designation_id',
            $this->tableExists($designationsTable) ? 'des.designation_name' : "'' AS designation_name",
            $daily('id') . ' AS daily_attendance_id',
            $shiftExpression . ' AS shift_id',
            "? AS attendance_date",
            $daily('scheduled_start_time') . ' AS scheduled_start_time',
            $daily('scheduled_end_time') . ' AS scheduled_end_time',
            $daily('check_in_at') . ' AS check_in_at',
            $daily('check_out_at') . ' AS check_out_at',
            $daily('work_minutes', '0') . ' AS work_minutes',
            $daily('late_minutes', '0') . ' AS late_minutes',
            $daily('early_leave_minutes', '0') . ' AS early_leave_minutes',
            $daily('overtime_minutes', '0') . ' AS overtime_minutes',
            $daily('approval_status', "''") . ' AS approval_status',
            $daily('source', "'pending'") . ' AS source',
            $daily('is_manual', '0') . ' AS is_manual',
            $daily('manual_reason') . ' AS manual_reason',
            $daily('notes') . ' AS notes',
        );

        if ($hasDaily && $this->tableColumnExists($dailyTable, 'check_in_at')) {
            $select[] = "CASE WHEN da.check_in_at IS NULL THEN '-' ELSE DATE_FORMAT(da.check_in_at, '%h:%i %p') END AS check_in_display";
        } else {
            $select[] = "'-' AS check_in_display";
        }

        if ($hasDaily && $this->tableColumnExists($dailyTable, 'check_out_at')) {
            $select[] = "CASE WHEN da.check_out_at IS NULL THEN '-' ELSE DATE_FORMAT(da.check_out_at, '%h:%i %p') END AS check_out_display";
        } else {
            $select[] = "'-' AS check_out_display";
        }

        if ($hasDaily && $this->tableColumnExists($dailyTable, 'status')) {
            $select[] = "CASE WHEN da.id IS NULL OR da.status IS NULL OR da.status = '' THEN 'pending' ELSE da.status END AS status";
        } else {
            $select[] = "'pending' AS status";
        }

        $select[] = $daily('attendance_source_key', "'pending'") . ' AS attendance_source_key';
        $select[] = $daily('evidence_status', "''") . ' AS evidence_status';
        $select[] = $daily('calculation_breakdown_json') . ' AS calculation_breakdown_json';
        $select[] = $attendanceLocationExpression . ' AS attendance_location_id';

        $params = array($date);
        $joins = '';

        if ($hasDaily) {
            $joins .= "\n            LEFT JOIN {$dailyTable} da\n"
                . "                ON da.brand_id = u.brand_id\n"
                . "               AND da.user_id = u.id\n"
                . "               AND da.attendance_date = ?";
            $params[] = $date;
        }

        if ($hasAssignments) {
            $joins .= "\n            LEFT JOIN {$assignmentsTable} usa\n"
                . "                ON usa.brand_id = u.brand_id\n"
                . "               AND usa.user_id = u.id\n";

            if ($this->tableColumnExists($assignmentsTable, 'status')) {
                $joins .= "               AND usa.status = 'active'\n";
            }
            if ($this->tableColumnExists($assignmentsTable, 'is_current')) {
                $joins .= "               AND usa.is_current = 1\n";
            }

            $joins .= "               AND usa.effective_from <= ?\n";
            $params[] = $date;

            if ($this->tableColumnExists($assignmentsTable, 'effective_to')) {
                $joins .= "               AND (usa.effective_to IS NULL OR usa.effective_to >= ?)";
                $params[] = $date;
            }
        }

        if ($this->tableExists($branchesTable)) {
            $joins .= "\n            LEFT JOIN {$branchesTable} b ON b.id = {$branchExpression}";
        }
        if ($this->tableExists($departmentsTable)) {
            $joins .= "\n            LEFT JOIN {$departmentsTable} d ON d.id = u.department_id";
        }
        if ($this->tableExists($designationsTable)) {
            $joins .= "\n            LEFT JOIN {$designationsTable} des ON des.id = u.designation_id";
        }

        $hasShiftLookup = $shiftExpression !== 'NULL'
            && $this->tableExists($shiftsTable)
            && $this->tableColumnExists($shiftsTable, 'id');

        if ($hasShiftLookup) {
            $joins .= "\n            LEFT JOIN {$shiftsTable} s ON s.id = {$shiftExpression}";
            $select[] = $this->tableColumnExists($shiftsTable, 'shift_name') ? 's.shift_name' : "'' AS shift_name";
            $select[] = $this->tableColumnExists($shiftsTable, 'shift_code') ? 's.shift_code' : "'' AS shift_code";
        } else {
            $select[] = "'' AS shift_name";
            $select[] = "'' AS shift_code";
        }

        $hasLocationLookup = $attendanceLocationExpression !== 'NULL'
            && $this->tableExists($locationsTable)
            && $this->tableColumnExists($locationsTable, 'id');

        if ($hasLocationLookup) {
            $joins .= "\n            LEFT JOIN {$locationsTable} al ON al.id = {$attendanceLocationExpression}";
            $select[] = $this->tableColumnExists($locationsTable, 'location_name') ? 'al.location_name' : "'' AS location_name";
        } else {
            $select[] = "'' AS location_name";
        }

        $whereParams = array();
        $where = $this->buildActiveUserWhere($filters, $whereParams);

        $shiftId = $this->positiveInt($filters['shift_id'] ?? null);
        if ($shiftId > 0) {
            if ($shiftExpression === 'NULL') {
                $where .= ' AND 1 = 0 ';
            } else {
                $where .= ' AND ' . $shiftExpression . ' = ? ';
                $whereParams[] = $shiftId;
            }
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        $status = str_replace(array('-', ' '), '_', $status);
        if ($status !== '') {
            if (!$hasDaily || !$this->tableColumnExists($dailyTable, 'status')) {
                if (!in_array($status, array('pending', 'not_marked', 'unconfirmed'), true)) {
                    $where .= ' AND 1 = 0 ';
                }
            } elseif (in_array($status, array('pending', 'not_marked', 'unconfirmed'), true)) {
                $where .= " AND (da.id IS NULL OR da.status IS NULL OR da.status = '' OR da.status IN ('pending', 'not_marked', 'unconfirmed')) ";
            } elseif (in_array($status, $this->attendanceStatuses, true)) {
                $where .= ' AND da.status = ? ';
                $whereParams[] = $status;
            }
        }

        $search = $this->nullIfEmpty($filters['search'] ?? null);
        if ($search !== null) {
            $searchParts = array('u.display_name LIKE ?', 'u.employee_code LIKE ?');
            $keyword = '%' . $search . '%';
            $whereParams[] = $keyword;
            $whereParams[] = $keyword;

            if ($this->tableColumnExists($usersTable, 'mobile')) {
                $searchParts[] = 'u.mobile LIKE ?';
                $whereParams[] = $keyword;
            }
            if ($this->tableColumnExists($usersTable, 'work_email')) {
                $searchParts[] = 'u.work_email LIKE ?';
                $whereParams[] = $keyword;
            }
            $where .= ' AND (' . implode(' OR ', $searchParts) . ') ';
        }

        $params = array_merge($params, $whereParams, array($limit, $offset));

        return $this->fetchAll(
            "SELECT\n                " . implode(",\n                ", $select) . "\n"
            . "            FROM {$usersTable} u"
            . $joins
            . "\n            WHERE {$where}\n"
            . "            ORDER BY u.display_name ASC\n"
            . "            LIMIT ? OFFSET ?",
            $params
        );
    }

    public function countDailyAttendanceRows(array $filters): int
    {
        $usersTable       = $this->tableName('users');
        $dailyTable       = $this->attendanceTable('daily_attendance');
        $assignmentsTable = $this->attendanceTable('shift_assignments');

        $date = $this->normalDate($filters['date'] ?? null, date('Y-m-d'));
        $params = [$date, $date, $date];
        $where = $this->buildDailyEmployeeWhere($filters, $params, true);

        $row = $this->fetchOne(
            "
            SELECT COUNT(DISTINCT u.id) AS total
            FROM {$usersTable} u
            LEFT JOIN {$dailyTable} da
                ON da.brand_id = u.brand_id
               AND da.user_id = u.id
               AND da.attendance_date = ?
            LEFT JOIN {$assignmentsTable} usa
                ON usa.brand_id = u.brand_id
               AND usa.user_id = u.id
               AND usa.status = 'active'
               AND usa.is_current = 1
               AND usa.effective_from <= ?
               AND (usa.effective_to IS NULL OR usa.effective_to >= ?)
            WHERE {$where}
            ",
            $params
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Canonical employee attendance summary for an arbitrary date range.
     * This reuses the same HRMS attendance status semantics as monthly attendance
     * and is intended for cross-module consumers such as Performance Appraisals.
     */
    public function getEmployeeAttendancePeriodSummary(int $brandId, int $userId, string $dateFrom, string $dateTo): array
    {
        $brandId = $this->positiveInt($brandId);
        $userId = $this->positiveInt($userId);
        $dateFrom = $this->normalDate($dateFrom, date('Y-m-01'));
        $dateTo = $this->normalDate($dateTo, date('Y-m-d'));
        if ($brandId <= 0 || $userId <= 0 || $dateTo < $dateFrom) {
            return array('has_data'=>false,'attendance_percentage'=>null,'date_from'=>$dateFrom,'date_to'=>$dateTo);
        }
        $dailyTable = $this->attendanceTable('daily_attendance');
        if (!$this->tableExists($dailyTable)) {
            return array('has_data'=>false,'attendance_percentage'=>null,'date_from'=>$dateFrom,'date_to'=>$dateTo,'message'=>'Attendance data is not available.');
        }
        $row = $this->fetchOne(
            "SELECT
                COUNT(*) AS calendar_rows,
                SUM(CASE WHEN status NOT IN ('week_off','holiday') THEN 1 ELSE 0 END) AS working_days,
                SUM(CASE WHEN status IN ('present','late','work_from_home') THEN 1 ELSE 0 END) AS present_days,
                SUM(CASE WHEN status='late' THEN 1 ELSE 0 END) AS late_days,
                SUM(CASE WHEN status='absent' THEN 1 ELSE 0 END) AS absent_days,
                SUM(CASE WHEN status='on_leave' THEN 1 ELSE 0 END) AS leave_days,
                SUM(CASE WHEN status='week_off' THEN 1 ELSE 0 END) AS week_off_days,
                SUM(CASE WHEN status='holiday' THEN 1 ELSE 0 END) AS holiday_days,
                SUM(CASE WHEN status='half_day' THEN 1 ELSE 0 END) AS half_days,
                SUM(work_minutes) AS total_work_minutes,
                SUM(late_minutes) AS total_late_minutes,
                SUM(overtime_minutes) AS total_overtime_minutes
             FROM {$dailyTable}
             WHERE brand_id=? AND user_id=? AND attendance_date BETWEEN ? AND ?",
            array($brandId,$userId,$dateFrom,$dateTo)
        );
        $workingDays = (float)($row['working_days'] ?? 0);
        $presentDays = (float)($row['present_days'] ?? 0);
        $halfDays = (float)($row['half_days'] ?? 0);
        $leaveDays = (float)($row['leave_days'] ?? 0);
        $attendancePercentage = $workingDays > 0 ? $this->percentage($presentDays,$workingDays) : null;
        return array(
            'has_data'=>((int)($row['calendar_rows'] ?? 0))>0,
            'date_from'=>$dateFrom,'date_to'=>$dateTo,
            'working_days'=>(int)$workingDays,'present_days'=>$presentDays,'late_days'=>(float)($row['late_days'] ?? 0),
            'absent_days'=>(float)($row['absent_days'] ?? 0),'leave_days'=>$leaveDays,'week_off_days'=>(float)($row['week_off_days'] ?? 0),
            'holiday_days'=>(float)($row['holiday_days'] ?? 0),'half_days'=>$halfDays,
            'payable_days'=>$presentDays+($halfDays*0.5)+$leaveDays,
            'total_work_minutes'=>(int)($row['total_work_minutes'] ?? 0),'total_late_minutes'=>(int)($row['total_late_minutes'] ?? 0),
            'total_overtime_minutes'=>(int)($row['total_overtime_minutes'] ?? 0),
            'attendance_percentage'=>$attendancePercentage,
        );
    }

    /**
     * Monthly Attendance page: cards + heatmap + employee summaries.
     */
    public function getMonthlyAttendanceData(array $filters): array
    {
        $monthStart = $this->normalMonthStart($filters['month'] ?? null);
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        $limit = $this->safeLimit($filters['limit'] ?? 100, 100, 5000);
        $offset = max(0, (int) ($filters['offset'] ?? 0));

        $filters['month'] = $monthStart;
        $filters['date_from'] = $monthStart;
        $filters['date_to'] = $monthEnd;
        $filters['limit'] = $limit;
        $filters['offset'] = $offset;

        // Monthly summaries are derived from HRMS daily rows — never from the device API.
        $this->ensureMonthlySummariesFromDaily($filters);

        $rows = $this->getMonthlySummaryRows($filters);
        $filteredTotal = $this->countMonthlySummaryRows($filters);
        $metrics = $this->getMonthlySummaryMetrics($filters);

        return [
            'month'                    => $monthStart,
            'month_end'                => $monthEnd,
            'overview'                 => $this->getMonthlyOverview($filters),
            'metrics'                  => $metrics,
            'heatmap'                  => $this->getMonthlyHeatmap($filters),
            'rows'                     => $rows,
            'total'                    => $filteredTotal,
            'filtered_employee_count'  => $filteredTotal,
            'total_employees'          => (int) ($metrics['employee_count'] ?? $filteredTotal),
            'payroll_readiness'        => $this->getMonthlyPayrollReadiness($this->requiredBrandId($filters), $monthStart),
            'filters'                  => $filters,
        ];
    }

    /**
     * Ensure every eligible HRMS employee has a Daily Attendance row for $date.
     * Employees without punches are classified by calendar/leave/policy (not the device API).
     */
    public function ensurePopulationDailyAttendanceForDate(int $brandId, string $date): array
    {
        $brandId = $this->positiveInt($brandId);
        $date = $this->normalDate($date, date('Y-m-d'));
        if ($brandId <= 0) {
            return array('created_or_updated' => 0, 'processed' => 0);
        }

        $usersTable = $this->tableName('users');
        $users = $this->fetchAll(
            "
            SELECT *
            FROM {$usersTable} u
            WHERE u.brand_id = ?
              AND u.status = 'active'
              AND (u.joining_date IS NULL OR u.joining_date <= ?)
              AND (u.exit_date IS NULL OR u.exit_date >= ?)
            ORDER BY u.id ASC
            LIMIT 5000
            ",
            array($brandId, $date, $date)
        );

        $processed = 0;
        $createdOrUpdated = 0;

        foreach ($users as $user) {
            $processed++;
            $userId = (int) ($user['id'] ?? 0);
            if ($userId <= 0) {
                continue;
            }

            $existing = $this->findDailyAttendance($brandId, $userId, $date);
            $hasPunchTimes = !empty($existing['check_in_at']) || !empty($existing['check_out_at']);
            if ($hasPunchTimes) {
                // Punch-backed rows are owned by sync/import; leave them alone here.
                continue;
            }

            $existingStatus = strtolower(trim((string) ($existing['status'] ?? '')));
            $protectedStatuses = array('on_leave', 'holiday', 'week_off');
            if (
                in_array($existingStatus, $protectedStatuses, true)
                || (int) ($existing['is_manual'] ?? 0) === 1
                || (int) ($existing['is_correction_applied'] ?? 0) === 1
                || in_array(strtolower(trim((string) ($existing['source'] ?? ''))), array('manual', 'correction'), true)
            ) {
                continue;
            }

            $shift = !empty($existing['shift_id'])
                ? $this->getShiftById($brandId, (int) $existing['shift_id'])
                : $this->getUserShiftForDate($brandId, $userId, $date);

            $dailyId = $this->upsertDailyAttendance(array(
                'brand_id' => $brandId,
                'branch_id' => $this->positiveInt($user['branch_id'] ?? null) ?: null,
                'user_id' => $userId,
                'department_id' => $this->positiveInt($user['department_id'] ?? null) ?: null,
                'designation_id' => $this->positiveInt($user['designation_id'] ?? null) ?: null,
                'shift_id' => $this->positiveInt($existing['shift_id'] ?? ($shift['id'] ?? null)) ?: null,
                'attendance_date' => $date,
                'scheduled_start_time' => $existing['scheduled_start_time'] ?? ($shift['start_time'] ?? null),
                'scheduled_end_time' => $existing['scheduled_end_time'] ?? ($shift['end_time'] ?? null),
                'check_in_at' => null,
                'check_out_at' => null,
                'status' => 'absent',
                'approval_status' => 'confirmed',
                'source' => !empty($existing['source']) ? $existing['source'] : 'system',
                'is_manual' => (int) ($existing['is_manual'] ?? 0),
                'is_correction_applied' => (int) ($existing['is_correction_applied'] ?? 0),
                'notes' => $existing['notes'] ?? 'Auto-classified without device punches.',
                'created_by_user_id' => null,
                'updated_by_user_id' => null,
            ));

            if ($dailyId > 0) {
                $createdOrUpdated++;
                $this->recalculateMonthlySummaryForUser($brandId, $userId, $date, null);
            }
        }

        return array(
            'processed' => $processed,
            'created_or_updated' => $createdOrUpdated,
            'date' => $date,
        );
    }

    /**
     * Rebuild monthly summary rows from hrms_daily_attendance for employees who
     * have daily activity in the month (or already have a summary row).
     */
    public function ensureMonthlySummariesFromDaily(array $filters): array
    {
        $brandId = $this->requiredBrandId($filters);
        $monthStart = $this->normalMonthStart($filters['month'] ?? null);
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        $dailyTable = $this->attendanceTable('daily_attendance');
        $summaryTable = $this->attendanceTable('monthly_summaries');

        if (!$this->tableExists($dailyTable) || !$this->tableExists($summaryTable)) {
            return array(
                'attempted' => false,
                'recalculated' => 0,
                'message' => 'Monthly summary tables are not available.',
            );
        }

        $userIds = array();
        $fromDaily = $this->fetchAll(
            "
            SELECT DISTINCT user_id
            FROM {$dailyTable}
            WHERE brand_id = ?
              AND attendance_date BETWEEN ? AND ?
            ",
            array($brandId, $monthStart, $monthEnd)
        );
        foreach ($fromDaily as $row) {
            $userId = (int) ($row['user_id'] ?? 0);
            if ($userId > 0) {
                $userIds[$userId] = $userId;
            }
        }

        $fromSummary = $this->fetchAll(
            "
            SELECT DISTINCT user_id
            FROM {$summaryTable}
            WHERE brand_id = ?
              AND attendance_month = ?
            ",
            array($brandId, $monthStart)
        );
        foreach ($fromSummary as $row) {
            $userId = (int) ($row['user_id'] ?? 0);
            if ($userId > 0) {
                $userIds[$userId] = $userId;
            }
        }

        $recalculated = 0;
        foreach ($userIds as $userId) {
            if ($this->recalculateMonthlySummaryForUser($brandId, $userId, $monthStart, null) > 0) {
                $recalculated++;
            }
        }

        return array(
            'attempted' => true,
            'recalculated' => $recalculated,
            'user_count' => count($userIds),
            'month' => $monthStart,
        );
    }

    public function getMonthlyOverview(array $filters): array
    {
        $usersTable = $this->tableName('users');
        $dailyTable = $this->attendanceTable('daily_attendance');

        $brandId = $this->requiredBrandId($filters);
        $monthStart = $this->normalMonthStart($filters['month'] ?? null);
        $monthEnd = date('Y-m-t', strtotime($monthStart));

        $populationFilters = $filters;
        $populationFilters['search'] = '';
        $populationFilters['status'] = '';

        $userParams = [];
        $userWhere = $this->buildMonthlyEmployeeWhere($populationFilters, $userParams, false, false);

        $attendanceParams = [$brandId, $monthStart, $monthEnd];
        $attendanceWhere = $this->buildAttendanceFilterWhere($populationFilters, $attendanceParams, 'da', 'u');

        $staffRow = $this->fetchOne(
            "SELECT COUNT(DISTINCT u.id) AS total_staff FROM {$usersTable} u WHERE {$userWhere}",
            $userParams
        );

        $row = $this->fetchOne(
            "
            SELECT
                COUNT(da.id) AS total_attendance_rows,
                SUM(CASE WHEN da.status IN ('present', 'late', 'work_from_home') THEN 1 ELSE 0 END) AS present_days,
                SUM(CASE WHEN da.status = 'late' THEN 1 ELSE 0 END) AS late_days,
                SUM(CASE WHEN da.status = 'absent' THEN 1 ELSE 0 END) AS absent_days,
                SUM(CASE WHEN da.status = 'on_leave' THEN 1 ELSE 0 END) AS leave_days,
                SUM(CASE WHEN da.status = 'week_off' THEN 1 ELSE 0 END) AS week_off_days,
                SUM(CASE WHEN da.status = 'holiday' THEN 1 ELSE 0 END) AS holiday_days,
                SUM(CASE WHEN da.status = 'half_day' THEN 1 ELSE 0 END) AS half_days,
                SUM(da.work_minutes) AS total_work_minutes,
                SUM(da.late_minutes) AS total_late_minutes,
                SUM(da.overtime_minutes) AS total_overtime_minutes
            FROM {$dailyTable} da
            INNER JOIN {$usersTable} u
                ON u.id = da.user_id
            WHERE da.brand_id = ?
              AND da.attendance_date BETWEEN ? AND ?
              {$attendanceWhere}
            ",
            $attendanceParams
        );

        $totalStaff = (int) ($staffRow['total_staff'] ?? 0);
        $presentDays = (float) ($row['present_days'] ?? 0);
        $absentDays = (float) ($row['absent_days'] ?? 0);
        $leaveDays = (float) ($row['leave_days'] ?? 0);
        $workingBase = $presentDays + $absentDays + $leaveDays + (float) ($row['half_days'] ?? 0);

        return [
            'total_staff'             => $totalStaff,
            'present_days'            => $presentDays,
            'late_days'               => (float) ($row['late_days'] ?? 0),
            'absent_days'             => $absentDays,
            'leave_days'              => $leaveDays,
            'week_off_days'           => (float) ($row['week_off_days'] ?? 0),
            'holiday_days'            => (float) ($row['holiday_days'] ?? 0),
            'half_days'               => (float) ($row['half_days'] ?? 0),
            'total_work_minutes'      => (int) ($row['total_work_minutes'] ?? 0),
            'total_late_minutes'      => (int) ($row['total_late_minutes'] ?? 0),
            'total_overtime_minutes'  => (int) ($row['total_overtime_minutes'] ?? 0),
            'attendance_percentage'   => $this->percentage($presentDays, $workingBase),
        ];
    }

    public function getMonthlySummaryRows(array $filters): array
    {
        $usersTable        = $this->tableName('users');
        $branchesTable     = $this->tableName('branches');
        $departmentsTable  = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $summaryTable      = $this->attendanceTable('monthly_summaries');

        $monthStart = $this->normalMonthStart($filters['month'] ?? null);
        $limit = $this->safeLimit($filters['limit'] ?? 100, 100, 5000);
        $offset = max(0, (int) ($filters['offset'] ?? 0));

        $whereParams = [];
        $where = $this->buildMonthlyEmployeeWhere($filters, $whereParams, true, true);

        $params = array_merge(
            [$monthStart, $monthStart],
            $whereParams,
            [$limit, $offset]
        );

        return $this->fetchAll(
            "
            SELECT
                u.id AS user_id,
                u.employee_code,
                u.display_name,
                u.branch_id,
                b.branch_name,
                u.department_id,
                d.department_name,
                u.designation_id,
                des.designation_name,

                COALESCE(ms.attendance_month, ?) AS attendance_month,
                COALESCE(ms.calendar_days, 0) AS calendar_days,
                COALESCE(ms.working_days, 0) AS working_days,
                COALESCE(ms.present_days, 0) AS present_days,
                COALESCE(ms.late_days, 0) AS late_days,
                COALESCE(ms.absent_days, 0) AS absent_days,
                COALESCE(ms.leave_days, 0) AS leave_days,
                COALESCE(ms.paid_leave_days, 0) AS paid_leave_days,
                COALESCE(ms.unpaid_leave_days, 0) AS unpaid_leave_days,
                COALESCE(ms.lop_days, 0) AS lop_days,
                COALESCE(ms.week_off_days, 0) AS week_off_days,
                COALESCE(ms.holiday_days, 0) AS holiday_days,
                COALESCE(ms.half_days, 0) AS half_days,
                COALESCE(ms.payable_days, 0) AS payable_days,
                COALESCE(ms.total_work_minutes, 0) AS total_work_minutes,
                COALESCE(ms.total_late_minutes, 0) AS total_late_minutes,
                COALESCE(ms.total_overtime_minutes, 0) AS total_overtime_minutes,
                COALESCE(ms.approved_overtime_minutes, 0) AS approved_overtime_minutes,
                COALESCE(ms.full_day_overtime_days, 0) AS full_day_overtime_days,
                COALESCE(ms.attendance_percentage, 0) AS attendance_percentage,
                COALESCE(ms.status, 'not_calculated') AS status,
                ms.calculated_by_user_id,
                calc.display_name AS calculated_by_name,
                ms.calculated_at,
                ms.locked_by_user_id,
                locku.display_name AS locked_by_name,
                ms.locked_at,
                ms.updated_at
            FROM {$usersTable} u
            LEFT JOIN {$summaryTable} ms
                ON ms.brand_id = u.brand_id
               AND ms.user_id = u.id
               AND ms.attendance_month = ?
            LEFT JOIN {$branchesTable} b
                ON b.id = u.branch_id
            LEFT JOIN {$departmentsTable} d
                ON d.id = u.department_id
            LEFT JOIN {$designationsTable} des
                ON des.id = u.designation_id
            LEFT JOIN {$usersTable} calc
                ON calc.id = ms.calculated_by_user_id
            LEFT JOIN {$usersTable} locku
                ON locku.id = ms.locked_by_user_id
            WHERE {$where}
            ORDER BY u.display_name ASC
            LIMIT ? OFFSET ?
            ",
            $params
        );
    }

    public function countMonthlySummaryRows(array $filters): int
    {
        $usersTable   = $this->tableName('users');
        $summaryTable = $this->attendanceTable('monthly_summaries');
        $monthStart = $this->normalMonthStart($filters['month'] ?? null);

        $params = [$monthStart];
        $whereParams = [];
        $where = $this->buildMonthlyEmployeeWhere($filters, $whereParams, true, true);
        $params = array_merge($params, $whereParams);

        $row = $this->fetchOne(
            "
            SELECT COUNT(DISTINCT u.id) AS total
            FROM {$usersTable} u
            LEFT JOIN {$summaryTable} ms
                ON ms.brand_id = u.brand_id
               AND ms.user_id = u.id
               AND ms.attendance_month = ?
            WHERE {$where}
            ",
            $params
        );

        return (int) ($row['total'] ?? 0);
    }

    public function getMonthlySummaryMetrics(array $filters): array
    {
        $usersTable   = $this->tableName('users');
        $summaryTable = $this->attendanceTable('monthly_summaries');
        $monthStart = $this->normalMonthStart($filters['month'] ?? null);

        $populationFilters = $filters;
        $populationFilters['search'] = '';
        $populationFilters['status'] = '';

        $whereParams = [];
        $where = $this->buildMonthlyEmployeeWhere($populationFilters, $whereParams, false, false);
        $params = array_merge([$monthStart], $whereParams);

        $row = $this->fetchOne(
            "
            SELECT
                COUNT(DISTINCT u.id) AS employee_count,
                SUM(CASE WHEN ms.status IN ('calculated', 'locked') THEN 1 ELSE 0 END) AS calculated_count,
                SUM(CASE WHEN ms.id IS NULL OR ms.status = 'draft' THEN 1 ELSE 0 END) AS not_calculated_count,
                AVG(CASE WHEN ms.status IN ('calculated', 'locked') THEN ms.attendance_percentage ELSE NULL END) AS average_attendance_percentage,
                SUM(COALESCE(ms.payable_days, 0)) AS payable_days,
                SUM(COALESCE(ms.total_work_minutes, 0)) AS total_work_minutes,
                SUM(COALESCE(ms.total_late_minutes, 0)) AS total_late_minutes,
                SUM(COALESCE(ms.total_overtime_minutes, 0)) AS detected_overtime_minutes,
                SUM(COALESCE(ms.approved_overtime_minutes, 0)) AS approved_overtime_minutes,
                SUM(COALESCE(ms.approved_overtime_minutes, 0)) AS total_overtime_minutes,
                SUM(COALESCE(ms.lop_days, 0)) AS lop_days,
                SUM(COALESCE(ms.paid_leave_days, 0)) AS paid_leave_days,
                SUM(COALESCE(ms.full_day_overtime_days, 0)) AS full_day_overtime_days,
                SUM(
                    CASE
                        WHEN ms.id IS NULL
                          OR ms.status = 'draft'
                          OR COALESCE(ms.attendance_percentage, 0) < 85
                          OR COALESCE(ms.late_days, 0) >= 3
                          OR COALESCE(ms.absent_days, 0) >= 2
                        THEN 1 ELSE 0
                    END
                ) AS needs_review_count
            FROM {$usersTable} u
            LEFT JOIN {$summaryTable} ms
                ON ms.brand_id = u.brand_id
               AND ms.user_id = u.id
               AND ms.attendance_month = ?
            WHERE {$where}
            ",
            $params
        );

        return [
            'employee_count'                 => (int) ($row['employee_count'] ?? 0),
            'calculated_count'               => (int) ($row['calculated_count'] ?? 0),
            'not_calculated_count'           => (int) ($row['not_calculated_count'] ?? 0),
            'average_attendance_percentage'  => round((float) ($row['average_attendance_percentage'] ?? 0), 2),
            'payable_days'                   => round((float) ($row['payable_days'] ?? 0), 2),
            'total_work_minutes'             => (int) ($row['total_work_minutes'] ?? 0),
            'total_late_minutes'             => (int) ($row['total_late_minutes'] ?? 0),
            // Headline OT KPI is approved/payable hourly OT, not raw detection.
            'total_overtime_minutes'         => (int) ($row['total_overtime_minutes'] ?? ($row['approved_overtime_minutes'] ?? 0)),
            'approved_overtime_minutes'      => (int) ($row['approved_overtime_minutes'] ?? ($row['total_overtime_minutes'] ?? 0)),
            'detected_overtime_minutes'      => (int) ($row['detected_overtime_minutes'] ?? 0),
            'lop_days'                       => round((float) ($row['lop_days'] ?? 0), 2),
            'paid_leave_days'                => round((float) ($row['paid_leave_days'] ?? 0), 2),
            'full_day_overtime_days'         => round((float) ($row['full_day_overtime_days'] ?? 0), 2),
            'needs_review_count'             => (int) ($row['needs_review_count'] ?? 0),
        ];
    }

    public function getMonthlyAttendanceDetail(array $filters): array
    {
        $brandId = $this->requiredBrandId($filters);
        $userId = $this->positiveInt($filters['user_id'] ?? null);
        $monthStart = $this->normalMonthStart($filters['month'] ?? null);
        $monthEnd = date('Y-m-t', strtotime($monthStart));

        if ($userId <= 0) {
            throw new \InvalidArgumentException('A valid employee is required.');
        }

        $usersTable        = $this->tableName('users');
        $branchesTable     = $this->tableName('branches');
        $departmentsTable  = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $summaryTable      = $this->attendanceTable('monthly_summaries');
        $dailyTable        = $this->attendanceTable('daily_attendance');
        $shiftsTable       = $this->attendanceTable('shifts');

        $employee = $this->fetchOne(
            "
            SELECT
                u.id AS user_id,
                u.employee_code,
                u.display_name,
                u.work_email,
                u.branch_id,
                b.branch_name,
                u.department_id,
                d.department_name,
                u.designation_id,
                des.designation_name,
                u.status AS employee_status,
                u.joining_date,
                u.exit_date
            FROM {$usersTable} u
            LEFT JOIN {$branchesTable} b ON b.id = u.branch_id
            LEFT JOIN {$departmentsTable} d ON d.id = u.department_id
            LEFT JOIN {$designationsTable} des ON des.id = u.designation_id
            WHERE u.brand_id = ?
              AND u.id = ?
            LIMIT 1
            ",
            [$brandId, $userId]
        );

        if (empty($employee)) {
            throw new \RuntimeException('Employee was not found in the current HRMS brand.');
        }

        $summary = $this->fetchOne(
            "
            SELECT
                ms.*,
                calc.display_name AS calculated_by_name,
                locku.display_name AS locked_by_name
            FROM {$summaryTable} ms
            LEFT JOIN {$usersTable} calc ON calc.id = ms.calculated_by_user_id
            LEFT JOIN {$usersTable} locku ON locku.id = ms.locked_by_user_id
            WHERE ms.brand_id = ?
              AND ms.user_id = ?
              AND ms.attendance_month = ?
            LIMIT 1
            ",
            [$brandId, $userId, $monthStart]
        );

        $dailyRows = $this->fetchAll(
            "
            SELECT
                da.id,
                da.attendance_date,
                da.shift_id,
                s.shift_name,
                da.scheduled_start_time,
                da.scheduled_end_time,
                da.check_in_at,
                da.check_out_at,
                da.work_minutes,
                da.late_minutes,
                da.early_leave_minutes,
                da.overtime_minutes,
                da.status,
                da.approval_status,
                da.source,
                da.is_manual,
                da.is_correction_applied,
                da.notes
            FROM {$dailyTable} da
            LEFT JOIN {$shiftsTable} s
                ON s.id = da.shift_id
            WHERE da.brand_id = ?
              AND da.user_id = ?
              AND da.attendance_date BETWEEN ? AND ?
            ORDER BY da.attendance_date ASC
            ",
            [$brandId, $userId, $monthStart, $monthEnd]
        );

        $byDate = [];
        foreach ($dailyRows as $row) {
            $date = (string) ($row['attendance_date'] ?? '');
            if ($date !== '') {
                $byDate[$date] = $row;
            }
        }

        $calendar = [];
        $daysInMonth = (int) date('t', strtotime($monthStart));
        $today = date('Y-m-d');
        $joiningDate = trim((string) ($employee['joining_date'] ?? ''));
        $exitDate = trim((string) ($employee['exit_date'] ?? ''));

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = date('Y-m-d', strtotime($monthStart . ' +' . ($day - 1) . ' days'));
            $outsideEmployment = ($joiningDate !== '' && $date < $joiningDate)
                || ($exitDate !== '' && $date > $exitDate);
            $futureDate = $date > $today;

            $defaultStatus = $outsideEmployment
                ? 'not_applicable'
                : ($futureDate ? 'future' : 'not_marked');

            $row = $byDate[$date] ?? [
                'id' => null,
                'attendance_date' => $date,
                'shift_id' => null,
                'shift_name' => null,
                'scheduled_start_time' => null,
                'scheduled_end_time' => null,
                'check_in_at' => null,
                'check_out_at' => null,
                'work_minutes' => 0,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'overtime_minutes' => 0,
                'status' => $defaultStatus,
                'approval_status' => null,
                'source' => null,
                'is_manual' => 0,
                'is_correction_applied' => 0,
                'notes' => null,
            ];
            $row['weekday'] = date('D', strtotime($date));
            $row['is_future'] = $futureDate && empty($row['id']);
            $row['is_employment_day'] = !$outsideEmployment;
            $calendar[] = $row;
        }

        return [
            'month' => $monthStart,
            'month_end' => $monthEnd,
            'employee' => $employee,
            'summary' => $summary,
            'days' => $calendar,
        ];
    }

    public function getMonthlyHeatmap(array $filters): array
    {
        $dailyTable = $this->attendanceTable('daily_attendance');
        $usersTable = $this->tableName('users');

        $brandId = $this->requiredBrandId($filters);
        $monthStart = $this->normalMonthStart($filters['month'] ?? null);
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        $today = date('Y-m-d');

        $populationFilters = $filters;
        $populationFilters['search'] = '';
        $populationFilters['status'] = '';

        $staffParams = [];
        $staffWhere = $this->buildMonthlyEmployeeWhere($populationFilters, $staffParams, false, false);
        $staffRows = $this->fetchAll(
            "SELECT u.id, u.joining_date, u.exit_date
             FROM {$usersTable} u
             WHERE {$staffWhere}",
            $staffParams
        );

        $shiftAssignmentsByUser = [];
        $shiftId = $this->positiveInt($populationFilters['shift_id'] ?? null);
        if ($shiftId > 0 && !empty($staffRows)) {
            $assignmentsTable = $this->attendanceTable('shift_assignments');
            $assignmentRows = $this->fetchAll(
                "
                SELECT user_id, effective_from, effective_to
                FROM {$assignmentsTable}
                WHERE brand_id = ?
                  AND shift_id = ?
                  AND status = 'active'
                  AND effective_from <= ?
                  AND (effective_to IS NULL OR effective_to >= ?)
                ",
                [$brandId, $shiftId, $monthEnd, $monthStart]
            );

            foreach ($assignmentRows as $assignment) {
                $userId = (int) ($assignment['user_id'] ?? 0);
                if ($userId > 0) {
                    if (!isset($shiftAssignmentsByUser[$userId])) {
                        $shiftAssignmentsByUser[$userId] = [];
                    }
                    $shiftAssignmentsByUser[$userId][] = $assignment;
                }
            }
        }

        $params = [$brandId, $monthStart, $monthEnd];
        $where = $this->buildAttendanceFilterWhere($populationFilters, $params, 'da', 'u');

        $rows = $this->fetchAll(
            "
            SELECT
                da.attendance_date,
                COUNT(da.id) AS total_rows,
                SUM(CASE WHEN da.status IN ('present', 'late', 'work_from_home') THEN 1 ELSE 0 END) AS attended_rows,
                SUM(CASE WHEN da.status = 'absent' THEN 1 ELSE 0 END) AS absent_rows,
                SUM(CASE WHEN da.status = 'on_leave' THEN 1 ELSE 0 END) AS leave_rows,
                SUM(CASE WHEN da.status = 'week_off' THEN 1 ELSE 0 END) AS week_off_rows,
                SUM(CASE WHEN da.status = 'holiday' THEN 1 ELSE 0 END) AS holiday_rows,
                SUM(CASE WHEN da.status = 'half_day' THEN 1 ELSE 0 END) AS half_day_rows
            FROM {$dailyTable} da
            INNER JOIN {$usersTable} u
                ON u.id = da.user_id
            WHERE da.brand_id = ?
              AND da.attendance_date BETWEEN ? AND ?
              {$where}
            GROUP BY da.attendance_date
            ORDER BY da.attendance_date ASC
            ",
            $params
        );

        $rawByDate = [];
        foreach ($rows as $row) {
            $date = (string) ($row['attendance_date'] ?? '');
            if ($date !== '') {
                $rawByDate[$date] = $row;
            }
        }

        $calendar = [];
        $daysInMonth = (int) date('t', strtotime($monthStart));

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = date('Y-m-d', strtotime($monthStart . ' +' . ($day - 1) . ' days'));
            $expectedStaff = 0;

            foreach ($staffRows as $staff) {
                $userId = (int) ($staff['id'] ?? 0);
                $joiningDate = trim((string) ($staff['joining_date'] ?? ''));
                $exitDate = trim((string) ($staff['exit_date'] ?? ''));

                if ($joiningDate !== '' && $date < $joiningDate) {
                    continue;
                }
                if ($exitDate !== '' && $date > $exitDate) {
                    continue;
                }

                if ($shiftId > 0) {
                    $hasShift = false;
                    foreach (($shiftAssignmentsByUser[$userId] ?? []) as $assignment) {
                        $effectiveFrom = (string) ($assignment['effective_from'] ?? '');
                        $effectiveTo = (string) ($assignment['effective_to'] ?? '');
                        if (($effectiveFrom === '' || $effectiveFrom <= $date)
                            && ($effectiveTo === '' || $effectiveTo >= $date)) {
                            $hasShift = true;
                            break;
                        }
                    }
                    if (!$hasShift) {
                        continue;
                    }
                }

                $expectedStaff++;
            }

            $raw = $rawByDate[$date] ?? [];
            $recorded = (int) ($raw['total_rows'] ?? 0);
            $attended = (int) ($raw['attended_rows'] ?? 0);
            $futureDate = $date > $today;

            $attendancePercentage = $futureDate ? 0.0 : $this->percentage($attended, $expectedStaff);
            $coveragePercentage = $futureDate ? 0.0 : $this->percentage($recorded, $expectedStaff);

            $item = [
                'date'                   => $date,
                'day'                    => $day,
                'weekday'                => date('D', strtotime($date)),
                'percentage'             => $attendancePercentage,
                'attendance_percentage'  => $attendancePercentage,
                'coverage_percentage'    => $coveragePercentage,
                'staff_total'            => $expectedStaff,
                'total'                  => $recorded,
                'attended'               => $attended,
                'absent'                 => (int) ($raw['absent_rows'] ?? 0),
                'leave'                  => (int) ($raw['leave_rows'] ?? 0),
                'week_off'               => (int) ($raw['week_off_rows'] ?? 0),
                'holiday'                => (int) ($raw['holiday_rows'] ?? 0),
                'half_day'               => (int) ($raw['half_day_rows'] ?? 0),
                'is_future'              => $futureDate,
            ];

            $item['tone'] = $futureDate
                ? 'future'
                : $this->attendancePercentageTone((float) $coveragePercentage);

            $calendar[] = $item;
        }

        return $calendar;
    }

    /**
     * Manual Attendance page: selectable employee list + recent manual entries.
     */
    public function getManualAttendanceData(array $filters): array
    {
        $date = $this->normalDate($filters['date'] ?? null, date('Y-m-d'));
        $filters['date'] = $date;
        $filters['limit'] = $this->safeLimit($filters['limit'] ?? 500, 500, 5000);
        $filters['offset'] = max(0, (int) ($filters['offset'] ?? 0));

        $employees = $this->getManualAttendanceEmployees($filters);
        $filteredTotal = $this->countManualAttendanceEmployees($filters);

        return [
            'date'                    => $date,
            'employees'               => $employees,
            'recent_entries'          => $this->getRecentManualEntries($filters),
            'metrics'                 => $this->getManualAttendanceMetrics($filters),
            'total'                   => $filteredTotal,
            'filtered_employee_count' => $filteredTotal,
            'filters'                 => $filters,
        ];
    }

    public function getManualAttendanceEmployees(array $filters): array
    {
        $usersTable        = $this->tableName('users');
        $branchesTable     = $this->tableName('branches');
        $departmentsTable  = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $assignmentsTable  = $this->attendanceTable('shift_assignments');
        $shiftsTable       = $this->attendanceTable('shifts');
        $dailyTable        = $this->attendanceTable('daily_attendance');

        $date = $this->normalDate($filters['date'] ?? null, date('Y-m-d'));
        $limit = $this->safeLimit($filters['limit'] ?? 500, 500, 5000);
        $offset = max(0, (int) ($filters['offset'] ?? 0));

        $params = [$date, $date, $date];
        $where = $this->buildManualEmployeeWhere($filters, $params);
        $params[] = $limit;
        $params[] = $offset;

        return $this->fetchAll(
            "
            SELECT
                u.id AS user_id,
                u.employee_code,
                u.display_name,
                u.work_email,
                u.branch_id,
                b.branch_name,
                u.department_id,
                d.department_name,
                u.designation_id,
                des.designation_name,
                u.joining_date,
                u.exit_date,
                COALESCE(da.shift_id, usa.shift_id) AS shift_id,
                s.shift_name,
                s.start_time AS shift_start_time,
                s.end_time AS shift_end_time,
                CASE
                    WHEN s.start_time IS NOT NULL
                     AND s.end_time IS NOT NULL
                     AND s.end_time <= s.start_time
                    THEN 1 ELSE 0
                END AS shift_overnight,
                COALESCE(da.status, 'not_marked') AS current_status,
                da.check_in_at,
                da.check_out_at,
                da.id AS daily_attendance_id,
                da.source AS current_source,
                COALESCE(da.is_manual, 0) AS current_is_manual,
                da.manual_reason AS current_manual_reason,
                da.approval_status AS current_approval_status
            FROM {$usersTable} u
            LEFT JOIN {$dailyTable} da
                ON da.brand_id = u.brand_id
               AND da.user_id = u.id
               AND da.attendance_date = ?
            LEFT JOIN {$assignmentsTable} usa
                ON usa.id = (
                    SELECT usa2.id
                    FROM {$assignmentsTable} usa2
                    WHERE usa2.brand_id = u.brand_id
                      AND usa2.user_id = u.id
                      AND usa2.status = 'active'
                      AND usa2.effective_from <= ?
                      AND (usa2.effective_to IS NULL OR usa2.effective_to >= ?)
                    ORDER BY usa2.effective_from DESC, usa2.id DESC
                    LIMIT 1
                )
            LEFT JOIN {$shiftsTable} s
                ON s.id = COALESCE(da.shift_id, usa.shift_id)
            LEFT JOIN {$branchesTable} b ON b.id = u.branch_id
            LEFT JOIN {$departmentsTable} d ON d.id = u.department_id
            LEFT JOIN {$designationsTable} des ON des.id = u.designation_id
            WHERE {$where}
            ORDER BY u.display_name ASC
            LIMIT ? OFFSET ?
            ",
            $params
        );
    }

    public function countManualAttendanceEmployees(array $filters): int
    {
        $usersTable       = $this->tableName('users');
        $assignmentsTable = $this->attendanceTable('shift_assignments');
        $dailyTable       = $this->attendanceTable('daily_attendance');
        $date = $this->normalDate($filters['date'] ?? null, date('Y-m-d'));

        $params = [$date, $date, $date];
        $where = $this->buildManualEmployeeWhere($filters, $params);

        $row = $this->fetchOne(
            "
            SELECT COUNT(DISTINCT u.id) AS total
            FROM {$usersTable} u
            LEFT JOIN {$dailyTable} da
                ON da.brand_id = u.brand_id
               AND da.user_id = u.id
               AND da.attendance_date = ?
            LEFT JOIN {$assignmentsTable} usa
                ON usa.id = (
                    SELECT usa2.id
                    FROM {$assignmentsTable} usa2
                    WHERE usa2.brand_id = u.brand_id
                      AND usa2.user_id = u.id
                      AND usa2.status = 'active'
                      AND usa2.effective_from <= ?
                      AND (usa2.effective_to IS NULL OR usa2.effective_to >= ?)
                    ORDER BY usa2.effective_from DESC, usa2.id DESC
                    LIMIT 1
                )
            WHERE {$where}
            ",
            $params
        );

        return (int) ($row['total'] ?? 0);
    }

    public function getManualAttendanceMetrics(array $filters): array
    {
        $usersTable       = $this->tableName('users');
        $assignmentsTable = $this->attendanceTable('shift_assignments');
        $dailyTable       = $this->attendanceTable('daily_attendance');

        $populationFilters = $filters;
        $populationFilters['search'] = '';
        $populationFilters['status'] = '';
        $date = $this->normalDate($populationFilters['date'] ?? null, date('Y-m-d'));

        $params = [$date, $date, $date];
        $where = $this->buildManualEmployeeWhere($populationFilters, $params);

        $row = $this->fetchOne(
            "
            SELECT
                COUNT(DISTINCT u.id) AS employee_count,
                SUM(CASE WHEN da.id IS NULL THEN 1 ELSE 0 END) AS not_marked_count,
                SUM(CASE WHEN da.id IS NOT NULL THEN 1 ELSE 0 END) AS existing_record_count,
                SUM(CASE WHEN da.id IS NOT NULL AND COALESCE(da.is_manual, 0) = 1 THEN 1 ELSE 0 END) AS manual_record_count
            FROM {$usersTable} u
            LEFT JOIN {$dailyTable} da
                ON da.brand_id = u.brand_id
               AND da.user_id = u.id
               AND da.attendance_date = ?
            LEFT JOIN {$assignmentsTable} usa
                ON usa.id = (
                    SELECT usa2.id
                    FROM {$assignmentsTable} usa2
                    WHERE usa2.brand_id = u.brand_id
                      AND usa2.user_id = u.id
                      AND usa2.status = 'active'
                      AND usa2.effective_from <= ?
                      AND (usa2.effective_to IS NULL OR usa2.effective_to >= ?)
                    ORDER BY usa2.effective_from DESC, usa2.id DESC
                    LIMIT 1
                )
            WHERE {$where}
            ",
            $params
        );

        return [
            'employee_count'        => (int) ($row['employee_count'] ?? 0),
            'not_marked_count'      => (int) ($row['not_marked_count'] ?? 0),
            'existing_record_count' => (int) ($row['existing_record_count'] ?? 0),
            'manual_record_count'   => (int) ($row['manual_record_count'] ?? 0),
        ];
    }

    public function getRecentManualEntries(array $filters): array
    {
        $viewTable = $this->attendanceTable('v_manual_items');
        $limit = $this->safeLimit($filters['recent_limit'] ?? 10, 10, 100);

        $params = [$this->requiredBrandId($filters)];
        $where = '';

        if ($this->positiveInt($filters['branch_id'] ?? null) > 0) {
            $where .= ' AND branch_id = ? ';
            $params[] = $this->positiveInt($filters['branch_id']);
        }

        if ($this->positiveInt($filters['department_id'] ?? null) > 0) {
            $where .= ' AND department_id = ? ';
            $params[] = $this->positiveInt($filters['department_id']);
        }

        if ($this->positiveInt($filters['designation_id'] ?? null) > 0) {
            $where .= ' AND designation_id = ? ';
            $params[] = $this->positiveInt($filters['designation_id']);
        }

        if (!empty($filters['date'])) {
            $where .= ' AND attendance_date = ? ';
            $params[] = $this->normalDate($filters['date'], date('Y-m-d'));
        }

        $status = $this->nullIfEmpty($filters['status'] ?? null);
        if ($status !== null) {
            $where .= ' AND attendance_status = ? ';
            $params[] = $status;
        }

        $params[] = $limit;

        return $this->fetchAll(
            "
            SELECT *
            FROM {$viewTable}
            WHERE brand_id = ?
              {$where}
            ORDER BY created_at DESC, id DESC
            LIMIT ?
            ",
            $params
        );
    }

    /**
     * Save one manual attendance item and apply it to daily attendance.
     */
    public function saveManualAttendance(array $data): array
    {
        $brandId = $this->requiredBrandId($data);
        $adminUserId = $this->positiveInt($data['admin_user_id'] ?? $data['created_by_user_id'] ?? null);
        $date = $this->normalDate($data['attendance_date'] ?? $data['date'] ?? null, date('Y-m-d'));
        $userId = $this->positiveInt($data['user_id'] ?? null);

        if ($userId <= 0) {
            return $this->failResult('Employee is required.');
        }
        if ($this->isMonthlyAttendanceLocked($brandId, $userId, $date)) {
            return $this->failResult('This attendance month is finalized for payroll. Reopen the month before adding manual attendance.');
        }

        $user = $this->getAttendanceUserForDate($brandId, $userId, $date);
        if (empty($user)) {
            return $this->failResult('Employee was not employed in this brand on the selected attendance date.');
        }

        $this->db->begin_transaction();

        try {
            $batchId = $this->createManualAttendanceBatch([
                'brand_id'           => $brandId,
                'branch_id'          => $this->positiveInt($user['branch_id'] ?? null),
                'entry_mode'         => 'single',
                'attendance_date'    => $date,
                'total_rows'         => 1,
                'processed_rows'     => 1,
                'success_rows'       => 0,
                'failed_rows'        => 0,
                'status'             => 'processing',
                'remarks'            => $data['reason'] ?? $data['manual_reason'] ?? 'Manual attendance entry',
                'created_by_user_id' => $adminUserId > 0 ? $adminUserId : null,
            ]);

            if ($batchId <= 0) {
                throw new RuntimeException('Unable to create manual attendance batch.');
            }

            $result = $this->applyManualAttendanceItem($batchId, $user, $data, $date, $adminUserId, 'manual');

            $this->updateRows($this->attendanceTable('manual_batches'), [
                'success_rows'   => $result['success'] ? 1 : 0,
                'failed_rows'    => $result['success'] ? 0 : 1,
                'status'         => $result['success'] ? 'completed' : 'failed',
                'processed_at'   => $this->now(),
                'updated_at'     => $this->now(),
            ], ['id' => $batchId]);

            if (!$result['success']) {
                throw new RuntimeException($result['message']);
            }

            $this->addAuditLog([
                'brand_id'     => $brandId,
                'branch_id'    => $this->positiveInt($user['branch_id'] ?? null),
                'user_id'      => $adminUserId > 0 ? $adminUserId : null,
                'action_key'   => 'attendance.manual.save',
                'module_key'   => 'attendance',
                'record_table' => $this->attendanceTable('daily_attendance'),
                'record_id'    => $result['daily_attendance_id'],
                'new_data'     => $data,
            ]);

            $this->db->commit();

            return $result;
        } catch (\Throwable $e) {
            $this->db->rollback();
            return $this->failResult($e->getMessage());
        }
    }

    /**
     * Save many manual attendance items. Expected $items: [{user_id,status,check_in_time,check_out_time,reason,shift_id}, ...]
     */
    public function bulkSaveManualAttendance(int $brandId, array $items, array $meta = []): array
    {
        $brandId = $this->positiveInt($brandId);
        $adminUserId = $this->positiveInt($meta['admin_user_id'] ?? $meta['created_by_user_id'] ?? null);
        $date = $this->normalDate($meta['attendance_date'] ?? $meta['date'] ?? null, date('Y-m-d'));

        if ($brandId <= 0) {
            return $this->failResult('Brand is required.');
        }

        if (empty($items)) {
            return $this->failResult('No attendance rows were selected.');
        }

        $this->db->begin_transaction();

        try {
            $batchId = $this->createManualAttendanceBatch([
                'brand_id'           => $brandId,
                'branch_id'          => $this->positiveInt($meta['branch_id'] ?? null) ?: null,
                'entry_mode'         => in_array(($meta['entry_mode'] ?? 'single'), ['single', 'bulk', 'bulk_import'], true)
                    ? ($meta['entry_mode'] ?? 'single') : 'single',
                'attendance_date'    => $date,
                'total_rows'         => count($items),
                'processed_rows'     => 0,
                'success_rows'       => 0,
                'failed_rows'        => 0,
                'status'             => 'processing',
                'original_file_name' => $meta['original_file_name'] ?? null,
                'stored_file_path'   => $meta['stored_file_path'] ?? null,
                'remarks'            => $meta['remarks'] ?? 'Bulk manual attendance update',
                'created_by_user_id' => $adminUserId > 0 ? $adminUserId : null,
            ]);

            if ($batchId <= 0) {
                throw new RuntimeException('Unable to create manual attendance batch.');
            }

            $success = 0;
            $failed = 0;
            $results = [];

            foreach ($items as $index => $item) {
                $itemDate = !empty($item['attendance_date'])
                    ? $this->normalDate($item['attendance_date'], $date)
                    : $date;

                $userId = $this->positiveInt($item['user_id'] ?? null);
                $employeeCode = trim((string) ($item['employee_code'] ?? ''));

                if ($userId > 0) {
                    $user = $this->getAttendanceUserForDate($brandId, $userId, $itemDate);
                } elseif ($employeeCode !== '') {
                    $user = $this->getAttendanceUserByEmployeeCodeForDate($brandId, $employeeCode, $itemDate);
                } else {
                    $user = [];
                }

                if (empty($user)) {
                    $failed++;
                    $results[] = [
                        'success'       => false,
                        'row'           => $index + 1,
                        'user_id'       => $userId,
                        'employee_code' => $employeeCode,
                        'message'       => 'Employee was not found or was not employed on the attendance date.',
                    ];
                    continue;
                }
                if ($this->isMonthlyAttendanceLocked($brandId, (int) ($user['id'] ?? 0), $itemDate)) {
                    $failed++;
                    $results[] = [
                        'success'       => false,
                        'row'           => $index + 1,
                        'user_id'       => (int) ($user['id'] ?? 0),
                        'employee_code' => $employeeCode,
                        'message'       => 'Attendance month is finalized for payroll. Reopen the month before manual changes.',
                    ];
                    continue;
                }

                $item['attendance_date'] = $itemDate;
                $item['import_row_number'] = $index + 1;

                $result = $this->applyManualAttendanceItem($batchId, $user, $item, $itemDate, $adminUserId, $meta['source'] ?? 'manual');
                $results[] = $result;

                if ($result['success']) {
                    $success++;
                } else {
                    $failed++;
                }
            }

            $this->updateRows($this->attendanceTable('manual_batches'), [
                'processed_rows' => count($items),
                'success_rows'   => $success,
                'failed_rows'    => $failed,
                'status'         => $failed === 0 ? 'completed' : ($success > 0 ? 'completed' : 'failed'),
                'processed_at'   => $this->now(),
                'updated_at'     => $this->now(),
            ], ['id' => $batchId]);

            $this->addAuditLog([
                'brand_id'     => $brandId,
                'branch_id'    => $this->positiveInt($meta['branch_id'] ?? null) ?: null,
                'user_id'      => $adminUserId > 0 ? $adminUserId : null,
                'action_key'   => 'attendance.manual.bulk_save',
                'module_key'   => 'attendance',
                'record_table' => $this->attendanceTable('manual_batches'),
                'record_id'    => $batchId,
                'new_data'     => ['items' => count($items), 'success' => $success, 'failed' => $failed],
            ]);

            $this->db->commit();

            $partialFailure = $success > 0 && $failed > 0;
            $allFailed = $success === 0 && $failed > 0;

            return [
                'success'         => !$allFailed,
                'partial_failure' => $partialFailure,
                'message'         => $allFailed
                    ? 'No manual attendance rows were applied.'
                    : ($partialFailure
                        ? 'Manual attendance was partially applied. Review failed rows.'
                        : 'Manual attendance processed.'),
                'batch_id'        => $batchId,
                'total_rows'      => count($items),
                'success_rows'    => $success,
                'failed_rows'     => $failed,
                'results'         => $results,
            ];
        } catch (\Throwable $e) {
            $this->db->rollback();
            return $this->failResult($e->getMessage());
        }
    }

    public function createManualAttendanceBatch(array $data): int
    {
        return $this->insertRow($this->attendanceTable('manual_batches'), [
            'brand_id'           => $this->positiveInt($data['brand_id'] ?? null),
            'branch_id'          => $this->positiveInt($data['branch_id'] ?? null) ?: null,
            'batch_code'         => $data['batch_code'] ?? $this->generateBatchCode(),
            'entry_mode'         => in_array(($data['entry_mode'] ?? 'single'), ['single', 'bulk', 'bulk_import'], true)
                ? ($data['entry_mode'] ?? 'single') : 'single',
            'attendance_date'    => $this->normalDate($data['attendance_date'] ?? null, date('Y-m-d')),
            'original_file_name' => $data['original_file_name'] ?? null,
            'stored_file_path'   => $data['stored_file_path'] ?? null,
            'total_rows'         => (int) ($data['total_rows'] ?? 0),
            'processed_rows'     => (int) ($data['processed_rows'] ?? 0),
            'success_rows'       => (int) ($data['success_rows'] ?? 0),
            'failed_rows'        => (int) ($data['failed_rows'] ?? 0),
            'status'             => $data['status'] ?? 'draft',
            'remarks'            => $this->nullIfEmpty($data['remarks'] ?? null),
            'created_by_user_id' => $this->positiveInt($data['created_by_user_id'] ?? null) ?: null,
            'processed_at'       => $data['processed_at'] ?? null,
            'created_at'         => $this->now(),
        ]);
    }

    /**
     * Attendance correction page data.
     *
     * The Corrections workspace is an independent operational inbox. Before reading
     * the queue it reconciles any open Request Center attendance-correction requests
     * that have not yet received their attendance lifecycle row.
     */
    public function getCorrectionsData(array $filters): array
    {
        $this->requiredBrandId($filters);

        /*
         * Read methods must remain read-only. Request Center synchronization
         * is initiated by the controller only for attendance-corrections
         * managers, never for a view-only user opening the queue.
         */
        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 500);
        $offset = max(0, (int) ($filters['offset'] ?? 0));
        $filters['limit'] = $limit;
        $filters['offset'] = $offset;

        $statsFilters = $filters;
        unset(
            $statsFilters['correction_id'],
            $statsFilters['source_request_id'],
            $statsFilters['request_id'],
            $statsFilters['status'],
            $statsFilters['correction_status'],
            $statsFilters['view']
        );

        return [
            'rows'    => $this->getCorrectionRows($filters),
            'total'   => $this->countCorrectionRows($filters),
            'stats'   => $this->getCorrectionStats($statsFilters),
            'filters' => $filters,
        ];
    }

    public function getCorrectionRows(array $filters): array
    {
        $correctionsTable = $this->attendanceTable('corrections');
        $usersTable = $this->tableName('users');
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $shiftsTable = $this->attendanceTable('shifts');
        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 500);
        $offset = max(0, (int) ($filters['offset'] ?? 0));

        $params = [$this->requiredBrandId($filters)];
        $where = $this->buildCorrectionWhere($filters, $params);
        $params[] = $limit;
        $params[] = $offset;

        return $this->fetchAll(
            "
            SELECT
                c.*,
                b.branch_name,
                u.employee_code,
                u.display_name,
                u.department_id,
                d.department_name,
                u.designation_id,
                des.designation_name,
                bs.shift_name AS before_shift_name,
                afs.shift_name AS after_shift_name,
                req.display_name AS requested_by_name,
                rev.display_name AS reviewed_by_name,
                rq.request_code,
                rq.title AS request_title,
                rq.description AS request_description,
                rq.request_payload,
                rq.status AS request_status
            FROM {$correctionsTable} c
            INNER JOIN {$usersTable} u
                ON u.id = c.user_id
               AND u.brand_id = c.brand_id
            LEFT JOIN {$branchesTable} b
                ON b.id = c.branch_id
               AND b.brand_id = c.brand_id
            LEFT JOIN {$departmentsTable} d
                ON d.id = u.department_id
               AND d.brand_id = u.brand_id
            LEFT JOIN {$designationsTable} des
                ON des.id = u.designation_id
               AND des.brand_id = u.brand_id
            LEFT JOIN {$shiftsTable} bs
                ON bs.id = c.before_shift_id
               AND bs.brand_id = c.brand_id
            LEFT JOIN {$shiftsTable} afs
                ON afs.id = c.after_shift_id
               AND afs.brand_id = c.brand_id
            LEFT JOIN {$usersTable} req
                ON req.id = c.requested_by_user_id
               AND req.brand_id = c.brand_id
            LEFT JOIN {$usersTable} rev
                ON rev.id = c.reviewed_by_user_id
               AND rev.brand_id = c.brand_id
            LEFT JOIN hrms_requests rq
                ON rq.id = c.source_request_id
               AND rq.brand_id = c.brand_id
            WHERE c.brand_id = ?
              {$where}
            ORDER BY CASE WHEN c.status = 'pending' THEN 0 ELSE 1 END,
                     c.created_at DESC,
                     c.id DESC
            LIMIT ? OFFSET ?
            ",
            $params
        );
    }

    public function countCorrectionRows(array $filters): int
    {
        $correctionsTable = $this->attendanceTable('corrections');
        $usersTable = $this->tableName('users');
        $params = [$this->requiredBrandId($filters)];
        $where = $this->buildCorrectionWhere($filters, $params);

        $row = $this->fetchOne(
            "
            SELECT COUNT(*) AS total
            FROM {$correctionsTable} c
            INNER JOIN {$usersTable} u
                ON u.id = c.user_id
               AND u.brand_id = c.brand_id
            WHERE c.brand_id = ?
              {$where}
            ",
            $params
        );

        return (int) ($row['total'] ?? 0);
    }

    public function getCorrectionStats(array $filters): array
    {
        $correctionsTable = $this->attendanceTable('corrections');
        $usersTable = $this->tableName('users');
        $params = [$this->requiredBrandId($filters)];
        $where = $this->buildCorrectionWhere($filters, $params, false);

        $row = $this->fetchOne(
            "
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN c.status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN c.status = 'approved' THEN 1 ELSE 0 END) AS approved,
                SUM(CASE WHEN c.status = 'rejected' THEN 1 ELSE 0 END) AS rejected,
                SUM(CASE WHEN c.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled
            FROM {$correctionsTable} c
            INNER JOIN {$usersTable} u
                ON u.id = c.user_id
               AND u.brand_id = c.brand_id
            WHERE c.brand_id = ?
              {$where}
            ",
            $params
        );

        return [
            'total'     => (int) ($row['total'] ?? 0),
            'pending'   => (int) ($row['pending'] ?? 0),
            'approved'  => (int) ($row['approved'] ?? 0),
            'rejected'  => (int) ($row['rejected'] ?? 0),
            'cancelled' => (int) ($row['cancelled'] ?? 0),
        ];
    }

    public function getCorrectionById(int $brandId, int $correctionId): array
    {
        if ($brandId <= 0 || $correctionId <= 0) {
            return [];
        }

        $correctionsTable = $this->attendanceTable('corrections');
        $usersTable = $this->tableName('users');
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $shiftsTable = $this->attendanceTable('shifts');

        return $this->fetchOne(
            "
            SELECT
                c.*,
                b.branch_name,
                u.employee_code,
                u.display_name,
                u.department_id,
                d.department_name,
                u.designation_id,
                des.designation_name,
                bs.shift_name AS before_shift_name,
                afs.shift_name AS after_shift_name,
                req.display_name AS requested_by_name,
                rev.display_name AS reviewed_by_name,
                rq.request_code,
                rq.title AS request_title,
                rq.description AS request_description,
                rq.request_payload,
                rq.status AS request_status
            FROM {$correctionsTable} c
            INNER JOIN {$usersTable} u
                ON u.id = c.user_id
               AND u.brand_id = c.brand_id
            LEFT JOIN {$branchesTable} b ON b.id = c.branch_id AND b.brand_id = c.brand_id
            LEFT JOIN {$departmentsTable} d ON d.id = u.department_id AND d.brand_id = u.brand_id
            LEFT JOIN {$designationsTable} des ON des.id = u.designation_id AND des.brand_id = u.brand_id
            LEFT JOIN {$shiftsTable} bs ON bs.id = c.before_shift_id AND bs.brand_id = c.brand_id
            LEFT JOIN {$shiftsTable} afs ON afs.id = c.after_shift_id AND afs.brand_id = c.brand_id
            LEFT JOIN {$usersTable} req ON req.id = c.requested_by_user_id AND req.brand_id = c.brand_id
            LEFT JOIN {$usersTable} rev ON rev.id = c.reviewed_by_user_id AND rev.brand_id = c.brand_id
            LEFT JOIN hrms_requests rq ON rq.id = c.source_request_id AND rq.brand_id = c.brand_id
            WHERE c.brand_id = ? AND c.id = ?
            LIMIT 1
            ",
            [$brandId, $correctionId]
        );
    }

    public function getCorrectionNotes(int $brandId, int $correctionId): array
    {
        $notesTable = $this->attendanceTable('correction_notes');
        $usersTable = $this->tableName('users');

        return $this->fetchAll(
            "
            SELECT
                n.*,
                u.display_name AS user_name
            FROM {$notesTable} n
            LEFT JOIN {$usersTable} u
                ON u.id = n.user_id
            WHERE n.brand_id = ?
              AND n.correction_id = ?
            ORDER BY n.created_at ASC, n.id ASC
            ",
            [$brandId, $correctionId]
        );
    }

    public function createCorrectionFromRequestCenter(int $brandId, int $requestId): array
    {
        $brandId = $this->positiveInt($brandId);
        $requestId = $this->positiveInt($requestId);
        if ($brandId <= 0 || $requestId <= 0) {
            return $this->failResult('Invalid attendance correction request reference.');
        }

        $requestRow = $this->fetchOne(
            "SELECT id, brand_id, branch_id, department_id, user_id, request_type, request_code,
                    title, description, from_date, request_payload, status, requested_by_user_id,
                    linked_module, linked_record_id
             FROM hrms_requests
             WHERE id = ? AND brand_id = ? AND request_type = 'attendance_correction'
             LIMIT 1",
            [$requestId, $brandId]
        );
        if (empty($requestRow)) {
            return $this->failResult('Attendance correction request was not found in Request Center.');
        }

        $existing = $this->fetchOne(
            "SELECT id, status FROM {$this->attendanceTable('corrections')}
             WHERE brand_id = ? AND source_request_id = ? LIMIT 1",
            [$brandId, $requestId]
        );
        if (!empty($existing['id'])) {
            $this->linkRequestToCorrection($brandId, $requestId, (int) $existing['id']);
            return [
                'success' => true,
                'message' => 'Attendance correction already linked.',
                'correction_id' => (int) $existing['id'],
                'existing' => true,
            ];
        }

        $payload = [];
        $rawPayload = trim((string) ($requestRow['request_payload'] ?? ''));
        if ($rawPayload !== '') {
            $decoded = json_decode($rawPayload, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        $date = $this->normalDate(
            $payload['attendance_date'] ?? $requestRow['from_date'] ?? null,
            date('Y-m-d')
        );
        $requestedType = strtolower(trim((string) ($payload['correction_type'] ?? 'full_day')));
        $typeMap = [
            'missed_check_in' => 'check_in',
            'missed_check_out' => 'check_out',
            'wrong_time' => 'both',
            'status_change' => 'status',
            'check_in' => 'check_in',
            'check_out' => 'check_out',
            'both' => 'both',
            'status' => 'status',
            'shift' => 'shift',
            'full_day' => 'full_day',
        ];
        $correctionType = $typeMap[$requestedType] ?? 'full_day';

        $result = $this->storeCorrectionRequest([
            'brand_id' => $brandId,
            'user_id' => (int) ($requestRow['user_id'] ?? 0),
            'attendance_date' => $date,
            'correction_type' => $correctionType,
            'after_check_in_at' => $payload['requested_check_in'] ?? null,
            'after_check_out_at' => $payload['requested_check_out'] ?? null,
            'after_status' => $payload['requested_status'] ?? null,
            'reason' => (string) ($requestRow['description'] ?? 'Attendance correction request'),
            'employee_note' => (string) ($requestRow['description'] ?? ''),
            'requested_by_user_id' => (int) ($requestRow['requested_by_user_id'] ?? $requestRow['user_id'] ?? 0),
            'source_request_id' => $requestId,
        ]);

        if (!empty($result['success']) && !empty($result['correction_id'])) {
            $this->linkRequestToCorrection($brandId, $requestId, (int) $result['correction_id']);
        }

        return $result;
    }

    public function synchronizeCorrectionRequestsFromRequestCenter(int $brandId): array
    {
        $brandId = $this->positiveInt($brandId);
        if ($brandId <= 0) {
            return ['created' => 0, 'existing' => 0, 'failed' => 0];
        }

        $requests = $this->fetchAll(
            "SELECT id
             FROM hrms_requests
             WHERE brand_id = ?
               AND request_type = 'attendance_correction'
               AND status IN ('pending', 'under_intake_review', 'returned_for_information')
             ORDER BY id ASC",
            [$brandId]
        );

        $summary = ['created' => 0, 'existing' => 0, 'failed' => 0];
        foreach ($requests as $row) {
            $result = $this->createCorrectionFromRequestCenter($brandId, (int) ($row['id'] ?? 0));
            if (!empty($result['success'])) {
                if (!empty($result['existing'])) {
                    $summary['existing']++;
                } else {
                    $summary['created']++;
                }
            } else {
                $summary['failed']++;
            }
        }

        return $summary;
    }

    public function storeCorrectionRequest(array $data): array
    {
        $brandId = $this->requiredBrandId($data);
        $userId = $this->positiveInt($data['user_id'] ?? null);
        $requestedBy = $this->positiveInt($data['requested_by_user_id'] ?? $data['admin_user_id'] ?? null);
        $sourceRequestId = $this->positiveInt($data['source_request_id'] ?? null);
        $date = $this->normalDate($data['attendance_date'] ?? null, date('Y-m-d'));
        $type = $this->allowedValue($data['correction_type'] ?? 'full_day', $this->correctionTypes, 'full_day');

        if ($userId <= 0) {
            return $this->failResult('Employee is required.');
        }

        $windowStart = date('Y-m-01', strtotime('first day of last month'));
        $windowEnd = date('Y-m-d');
        if ($date < $windowStart || $date > $windowEnd) {
            return $this->failResult('Corrections are only allowed for the current and previous calendar month.');
        }

        if ($sourceRequestId > 0) {
            $existingLinked = $this->fetchOne(
                "SELECT id FROM {$this->attendanceTable('corrections')}
                 WHERE brand_id = ? AND source_request_id = ? LIMIT 1",
                [$brandId, $sourceRequestId]
            );
            if (!empty($existingLinked['id'])) {
                return [
                    'success' => true,
                    'message' => 'Correction request already exists.',
                    'correction_id' => (int) $existingLinked['id'],
                    'existing' => true,
                ];
            }
        }

        $openDuplicate = $this->fetchOne(
            "SELECT id, source_request_id
             FROM {$this->attendanceTable('corrections')}
             WHERE brand_id = ? AND user_id = ? AND attendance_date = ? AND status = 'pending'
             LIMIT 1",
            [$brandId, $userId, $date]
        );
        if (!empty($openDuplicate['id'])) {
            return $this->failResult('A pending attendance correction already exists for this employee and date.');
        }

        $user = $this->getAttendanceUserForDate($brandId, $userId, $date);
        if (empty($user)) {
            return $this->failResult('Employee was not employed in this brand on the selected attendance date.');
        }

        $daily = $this->findDailyAttendance($brandId, $userId, $date);
        $afterStatus = $this->allowedValue(
            $data['after_status'] ?? $data['status'] ?? ($daily['status'] ?? 'present'),
            $this->attendanceStatuses,
            (string) ($daily['status'] ?? 'present')
        );
        $afterShiftId = $this->positiveInt($data['after_shift_id'] ?? $data['shift_id'] ?? ($daily['shift_id'] ?? null)) ?: null;
        $shift = $afterShiftId > 0
            ? $this->getShiftByIdForAttendanceDate($brandId, $afterShiftId)
            : $this->getUserShiftForDate($brandId, $userId, $date);

        $afterCheckInAt = $this->buildDateTime($date, $data['after_check_in_at'] ?? $data['check_in_at'] ?? null);
        $afterCheckOutAt = $this->buildDateTime($date, $data['after_check_out_at'] ?? $data['check_out_at'] ?? null);

        // A correction may change only one field. Preserve the original value for
        // fields the employee did not request to change.
        if ($afterCheckInAt === null && !in_array($type, ['check_in', 'both', 'full_day'], true)) {
            $afterCheckInAt = $daily['check_in_at'] ?? null;
        }
        if ($afterCheckOutAt === null && !in_array($type, ['check_out', 'both', 'full_day'], true)) {
            $afterCheckOutAt = $daily['check_out_at'] ?? null;
        }
        if ($afterCheckInAt === null && $type === 'check_out') {
            $afterCheckInAt = $daily['check_in_at'] ?? null;
        }
        if ($afterCheckOutAt === null && $type === 'check_in') {
            $afterCheckOutAt = $daily['check_out_at'] ?? null;
        }

        if ($afterCheckInAt && $afterCheckOutAt && strtotime($afterCheckOutAt) <= strtotime($afterCheckInAt)) {
            $isOvernight = !empty($shift['start_time'])
                && !empty($shift['end_time'])
                && (string) $shift['end_time'] <= (string) $shift['start_time'];
            if ($isOvernight) {
                $afterCheckOutAt = date('Y-m-d H:i:s', strtotime($afterCheckOutAt . ' +1 day'));
            } else {
                return $this->failResult('Requested check-out must be later than check-in for a non-overnight shift.');
            }
        }

        $reason = trim((string) ($data['reason'] ?? ''));
        if (strlen($reason) < 5) {
            return $this->failResult('Please provide a meaningful attendance correction reason.');
        }

        $correctionId = $this->insertRow($this->attendanceTable('corrections'), [
            'brand_id'             => $brandId,
            'branch_id'            => $this->positiveInt($user['branch_id'] ?? null) ?: null,
            'user_id'              => $userId,
            'daily_attendance_id'  => $this->positiveInt($daily['id'] ?? null) ?: null,
            'source_request_id'    => $sourceRequestId > 0 ? $sourceRequestId : null,
            'attendance_date'      => $date,
            'correction_type'      => $type,
            'before_check_in_at'   => $daily['check_in_at'] ?? null,
            'before_check_out_at'  => $daily['check_out_at'] ?? null,
            'before_status'        => $daily['status'] ?? null,
            'before_shift_id'      => $this->positiveInt($daily['shift_id'] ?? null) ?: null,
            'after_check_in_at'    => $afterCheckInAt,
            'after_check_out_at'   => $afterCheckOutAt,
            'after_status'         => $afterStatus,
            'after_shift_id'       => $afterShiftId,
            'reason'               => $reason,
            'employee_note'        => $this->nullIfEmpty($data['employee_note'] ?? null),
            'admin_note'           => $this->nullIfEmpty($data['admin_note'] ?? null),
            'status'               => 'pending',
            'requested_by_user_id' => $requestedBy > 0 ? $requestedBy : $userId,
            'created_at'           => $this->now(),
        ]);

        if ($correctionId <= 0) {
            return $this->failResult('Unable to create correction request. Run the attendance correction request-link database patch if it has not been installed.');
        }

        $this->addCorrectionNote(
            $brandId,
            $correctionId,
            $requestedBy > 0 ? $requestedBy : $userId,
            'employee',
            $sourceRequestId > 0 ? 'Attendance correction submitted from Request Center.' : 'Correction request submitted.'
        );

        if ($sourceRequestId > 0) {
            $this->linkRequestToCorrection($brandId, $sourceRequestId, $correctionId);
        }

        return [
            'success'       => true,
            'message'       => 'Correction request created.',
            'correction_id' => $correctionId,
        ];
    }

    public function approveCorrection(int $brandId, int $correctionId, int $reviewedByUserId, ?string $adminNote = null): array
    {
        $brandId = $this->positiveInt($brandId);
        $correctionId = $this->positiveInt($correctionId);
        $reviewedByUserId = $this->positiveInt($reviewedByUserId);

        $correction = $this->getCorrectionById($brandId, $correctionId);
        if (empty($correction)) {
            return $this->failResult('Correction request was not found.');
        }

        if (($correction['status'] ?? '') !== 'pending') {
            return $this->failResult('Only pending correction requests can be approved.');
        }
        $correctionDate = $this->normalDate($correction['attendance_date'] ?? null, date('Y-m-d'));
        if ($this->isMonthlyAttendanceLocked($brandId, (int) ($correction['user_id'] ?? 0), $correctionDate)) {
            return $this->failResult('This attendance month is finalized for payroll. Reopen the month before approving a correction.');
        }

        $this->db->begin_transaction();

        try {
            $lockedCorrection = $this->fetchOne(
                'SELECT id, status FROM ' . $this->attendanceTable('corrections') . ' WHERE brand_id = ? AND id = ? FOR UPDATE',
                [$brandId, $correctionId]
            );
            if (empty($lockedCorrection) || (string) ($lockedCorrection['status'] ?? '') !== 'pending') {
                throw new RuntimeException('This correction request has already been processed or is no longer pending.');
            }
            $date = $this->normalDate($correction['attendance_date'] ?? null, date('Y-m-d'));
            $user = $this->getAttendanceUserForDate($brandId, (int) $correction['user_id'], $date);
            if (empty($user)) {
                throw new RuntimeException('Employee was not found for this correction.');
            }

            $status = $this->allowedValue($correction['after_status'] ?? $correction['before_status'] ?? 'present', $this->attendanceStatuses, 'present');
            $shiftId = $this->positiveInt($correction['after_shift_id'] ?? $correction['before_shift_id'] ?? null) ?: null;
            $shift = $shiftId ? $this->getShiftById($brandId, $shiftId) : $this->getUserShiftForDate($brandId, (int) $user['id'], $date);

            $dailyId = $this->upsertDailyAttendance([
                'brand_id'                => $brandId,
                'branch_id'               => $this->positiveInt($user['branch_id'] ?? null) ?: null,
                'user_id'                 => (int) $user['id'],
                'department_id'           => $this->positiveInt($user['department_id'] ?? null) ?: null,
                'designation_id'          => $this->positiveInt($user['designation_id'] ?? null) ?: null,
                'shift_id'                => $this->positiveInt($shift['id'] ?? $shiftId) ?: null,
                'attendance_location_id'  => null,
                'attendance_date'         => $date,
                'scheduled_start_time'    => $shift['start_time'] ?? null,
                'scheduled_end_time'      => $shift['end_time'] ?? null,
                'check_in_at'             => $correction['after_check_in_at'] ?? ($correction['before_check_in_at'] ?? null),
                'check_out_at'            => $correction['after_check_out_at'] ?? ($correction['before_check_out_at'] ?? null),
                'status'                  => $status,
                'source'                  => 'correction',
                'is_manual'               => 1,
                'is_correction_applied'   => 1,
                'manual_reason'           => $correction['reason'] ?? null,
                'notes'                   => $adminNote ?: ($correction['admin_note'] ?? null),
                'created_by_user_id'      => $reviewedByUserId > 0 ? $reviewedByUserId : null,
                'updated_by_user_id'      => $reviewedByUserId > 0 ? $reviewedByUserId : null,
            ]);

            if ($dailyId <= 0) {
                throw new RuntimeException('Unable to apply correction to daily attendance.');
            }

            $this->updateRows($this->attendanceTable('corrections'), [
                'daily_attendance_id' => $dailyId,
                'admin_note'          => $this->nullIfEmpty($adminNote) ?: ($correction['admin_note'] ?? null),
                'status'              => 'approved',
                'reviewed_by_user_id' => $reviewedByUserId > 0 ? $reviewedByUserId : null,
                'reviewed_at'         => $this->now(),
                'updated_at'          => $this->now(),
            ], ['id' => $correctionId, 'brand_id' => $brandId]);

            $this->addCorrectionNote($brandId, $correctionId, $reviewedByUserId, 'admin', $adminNote ?: 'Correction request approved.');
            $this->recalculateMonthlySummaryForUser($brandId, (int) $user['id'], $date, $reviewedByUserId > 0 ? $reviewedByUserId : null);
            $this->syncRequestCenterFromCorrection($brandId, $correctionId, 'approved', $reviewedByUserId, $adminNote ?: 'Attendance correction approved and applied.');

            $this->addAuditLog([
                'brand_id'     => $brandId,
                'branch_id'    => $this->positiveInt($user['branch_id'] ?? null) ?: null,
                'user_id'      => $reviewedByUserId > 0 ? $reviewedByUserId : null,
                'action_key'   => 'attendance.correction.approve',
                'module_key'   => 'attendance',
                'record_table' => $this->attendanceTable('corrections'),
                'record_id'    => $correctionId,
                'old_data'     => $correction,
                'new_data'     => ['daily_attendance_id' => $dailyId, 'admin_note' => $adminNote],
            ]);

            $this->db->commit();

            return [
                'success'             => true,
                'message'             => 'Correction approved and applied.',
                'correction_id'       => $correctionId,
                'daily_attendance_id' => $dailyId,
            ];
        } catch (\Throwable $e) {
            $this->db->rollback();
            return $this->failResult($e->getMessage());
        }
    }

    public function rejectCorrection(int $brandId, int $correctionId, int $reviewedByUserId, ?string $adminNote = null): array
    {
        $brandId = $this->positiveInt($brandId);
        $correctionId = $this->positiveInt($correctionId);
        $reviewedByUserId = $this->positiveInt($reviewedByUserId);

        $correction = $this->getCorrectionById($brandId, $correctionId);
        if (empty($correction)) {
            return $this->failResult('Correction request was not found.');
        }

        if (($correction['status'] ?? '') !== 'pending') {
            return $this->failResult('Only pending correction requests can be rejected.');
        }

        $this->db->begin_transaction();
        try {
            $lockedCorrection = $this->fetchOne(
                'SELECT id, status FROM ' . $this->attendanceTable('corrections') . ' WHERE brand_id = ? AND id = ? FOR UPDATE',
                [$brandId, $correctionId]
            );
            if (empty($lockedCorrection) || (string) ($lockedCorrection['status'] ?? '') !== 'pending') {
                throw new RuntimeException('This correction request has already been processed or is no longer pending.');
            }

            $ok = $this->updateRows($this->attendanceTable('corrections'), [
                'admin_note'          => $this->nullIfEmpty($adminNote) ?: ($correction['admin_note'] ?? null),
                'status'              => 'rejected',
                'reviewed_by_user_id' => $reviewedByUserId > 0 ? $reviewedByUserId : null,
                'reviewed_at'         => $this->now(),
                'updated_at'          => $this->now(),
            ], ['id' => $correctionId, 'brand_id' => $brandId]);

            if (!$ok) {
                throw new RuntimeException('Unable to reject correction request.');
            }

            $this->addCorrectionNote($brandId, $correctionId, $reviewedByUserId, 'admin', $adminNote ?: 'Correction request rejected.');
            $this->syncRequestCenterFromCorrection($brandId, $correctionId, 'rejected', $reviewedByUserId, $adminNote ?: 'Attendance correction rejected.');

            $this->addAuditLog([
                'brand_id'     => $brandId,
                'branch_id'    => $this->positiveInt($correction['branch_id'] ?? null) ?: null,
                'user_id'      => $reviewedByUserId > 0 ? $reviewedByUserId : null,
                'action_key'   => 'attendance.correction.reject',
                'module_key'   => 'attendance',
                'record_table' => $this->attendanceTable('corrections'),
                'record_id'    => $correctionId,
                'old_data'     => $correction,
                'new_data'     => ['admin_note' => $adminNote],
            ]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            return $this->failResult($e->getMessage());
        }

        return [
            'success'       => true,
            'message'       => 'Correction rejected.',
            'correction_id' => $correctionId,
        ];
    }

    public function saveCorrectionNote(int $brandId, int $correctionId, int $userId, string $noteText): array
    {
        $brandId = $this->positiveInt($brandId);
        $correctionId = $this->positiveInt($correctionId);
        $userId = $this->positiveInt($userId);
        $noteText = $this->safeString($noteText);

        if ($brandId <= 0 || $correctionId <= 0 || $noteText === '') {
            return $this->failResult('Note text is required.');
        }

        $id = $this->addCorrectionNote($brandId, $correctionId, $userId, 'admin', $noteText);

        if ($id <= 0) {
            return $this->failResult('Unable to save note.');
        }

        return [
            'success' => true,
            'message' => 'Note saved.',
            'note_id' => $id,
        ];
    }

    public function addCorrectionNote(int $brandId, int $correctionId, ?int $userId, string $noteType, string $noteText): int
    {
        return $this->insertRow($this->attendanceTable('correction_notes'), [
            'correction_id' => $correctionId,
            'brand_id'      => $brandId,
            'user_id'       => $this->positiveInt($userId) ?: null,
            'note_type'     => $this->allowedValue($noteType, ['system', 'employee', 'admin'], 'system'),
            'note_text'     => $noteText,
            'created_at'    => $this->now(),
        ]);
    }

    /**
     * Apply one approved leave day from Attendance Workbench.
     * Keeps the raw/request workflow outside the daily attendance table while
     * persisting payroll treatment metadata when the additive schema is present.
     */
    public function applyWorkbenchLeaveDay(
        int $brandId,
        int $userId,
        string $date,
        string $leaveType,
        string $payrollTreatment,
        int $requestId,
        int $actorId = 0,
        string $note = '',
        string $leaveSession = 'full_day',
        float $leaveDayUnits = 1.0
    ): array
    {
        $brandId = $this->positiveInt($brandId);
        $userId = $this->positiveInt($userId);
        $requestId = $this->positiveInt($requestId);
        $date = $this->normalDate($date, date('Y-m-d'));
        $payrollTreatment = in_array($payrollTreatment, array('paid', 'lop'), true) ? $payrollTreatment : 'paid';
        $leaveType = strtolower(trim($leaveType));
        $leaveSession = strtolower(trim($leaveSession));
        if (!in_array($leaveSession, array('full_day', 'first_half', 'second_half'), true)) {
            $leaveSession = 'full_day';
        }
        $leaveDayUnits = $leaveSession === 'full_day' ? 1.0 : 0.5;
        if ($leaveDayUnits <= 0) {
            $leaveDayUnits = 1.0;
        }

        if ($brandId <= 0 || $userId <= 0 || $requestId <= 0) {
            return $this->failResult('Invalid Attendance Workbench leave reference.');
        }
        if ($this->isMonthlyAttendanceLocked($brandId, $userId, $date)) {
            return $this->failResult('This attendance month is finalized for payroll. Reopen the month before applying leave.');
        }

        $user = $this->getAttendanceUserForDate($brandId, $userId, $date);
        if (empty($user)) {
            return $this->failResult('Employee was not employed on the selected leave date.');
        }

        $existing = $this->findDailyAttendance($brandId, $userId, $date);
        if (!empty($existing)) {
            $worked = (int) ($existing['work_minutes'] ?? 0) > 0 || !empty($existing['check_in_at']) || !empty($existing['check_out_at']);
            if ($worked && in_array((string) ($existing['status'] ?? ''), array('present', 'late', 'work_from_home'), true)) {
                return $this->failResult('Attendance already contains worked time for this leave date. Resolve the conflict before approval.');
            }
        }

        $shift = !empty($existing['shift_id'])
            ? $this->getShiftById($brandId, (int) $existing['shift_id'])
            : $this->getUserShiftForDate($brandId, $userId, $date);

        $dailyId = $this->upsertDailyAttendance(array(
            'brand_id' => $brandId,
            'branch_id' => $this->positiveInt($user['branch_id'] ?? null) ?: null,
            'user_id' => $userId,
            'department_id' => $this->positiveInt($user['department_id'] ?? null) ?: null,
            'designation_id' => $this->positiveInt($user['designation_id'] ?? null) ?: null,
            'shift_id' => $this->positiveInt($existing['shift_id'] ?? ($shift['id'] ?? null)) ?: null,
            'attendance_date' => $date,
            'scheduled_start_time' => $existing['scheduled_start_time'] ?? ($shift['start_time'] ?? null),
            'scheduled_end_time' => $existing['scheduled_end_time'] ?? ($shift['end_time'] ?? null),
            'check_in_at' => null,
            'check_out_at' => null,
            'status' => 'on_leave',
            'approval_status' => 'confirmed',
            // hrms_daily_attendance.source is a governed ENUM. Workbench leave
            // is an HR/manual classification; provenance remains explicit in
            // leave_request_id, manual_reason and the audit log.
            'source' => 'manual',
            'is_manual' => 1,
            'is_correction_applied' => (int) ($existing['is_correction_applied'] ?? 0),
            'manual_reason' => $note !== '' ? $note : 'Approved leave from Attendance Workbench',
            'notes' => $note !== '' ? $note : 'Approved leave from Attendance Workbench',
            'created_by_user_id' => $actorId > 0 ? $actorId : null,
            'updated_by_user_id' => $actorId > 0 ? $actorId : null,
        ));

        if ($dailyId <= 0) {
            return $this->failResult('Unable to apply approved leave to daily attendance.');
        }

        $meta = array();
        if ($this->columnExists($this->attendanceTable('daily_attendance'), 'leave_type')) {
            $meta['leave_type'] = $leaveType !== '' ? $leaveType : null;
        }
        if ($this->columnExists($this->attendanceTable('daily_attendance'), 'payroll_treatment')) {
            $meta['payroll_treatment'] = $payrollTreatment;
        }
        if ($this->columnExists($this->attendanceTable('daily_attendance'), 'leave_request_id')) {
            $meta['leave_request_id'] = $requestId;
        }
        if ($this->columnExists($this->attendanceTable('daily_attendance'), 'leave_session')) {
            $meta['leave_session'] = $leaveSession;
        }
        if ($this->columnExists($this->attendanceTable('daily_attendance'), 'leave_day_units')) {
            $meta['leave_day_units'] = $leaveDayUnits;
        }
        if (!empty($meta)) {
            $meta['updated_at'] = $this->now();
            $this->updateRows($this->attendanceTable('daily_attendance'), $meta, array('id' => $dailyId, 'brand_id' => $brandId));
        }

        $this->recalculateMonthlySummaryForUser($brandId, $userId, $date, $actorId > 0 ? $actorId : null);

        return array(
            'success' => true,
            'message' => 'Approved leave applied.',
            'daily_attendance_id' => $dailyId,
            'date' => $date,
            'payroll_treatment' => $payrollTreatment,
        );
    }

    /**
     * Persist manager/HR-approved payable overtime separately from raw detected OT.
     */
    public function applyWorkbenchOvertime(int $brandId, int $userId, string $date, int $approvedMinutes, float $approvedFullDay, int $requestId, int $actorId = 0, string $note = '', float $hourlyMultiplier = 1.5, float $fullDayMultiplier = 1.5): array
    {
        $brandId = $this->positiveInt($brandId);
        $userId = $this->positiveInt($userId);
        $requestId = $this->positiveInt($requestId);
        $date = $this->normalDate($date, date('Y-m-d'));
        $approvedMinutes = max(0, $approvedMinutes);
        $approvedFullDay = max(0.0, min(1.0, $approvedFullDay));
        $hourlyMultiplier = max(1.0, $hourlyMultiplier);
        $fullDayMultiplier = max(1.0, $fullDayMultiplier);

        if ($brandId <= 0 || $userId <= 0 || $requestId <= 0) {
            return $this->failResult('Invalid Attendance Workbench overtime reference.');
        }
        if ($this->isMonthlyAttendanceLocked($brandId, $userId, $date)) {
            return $this->failResult('This attendance month is finalized for payroll. Reopen the month before finalizing overtime.');
        }
        if (!$this->columnExists($this->attendanceTable('daily_attendance'), 'approved_overtime_minutes')
            || !$this->columnExists($this->attendanceTable('daily_attendance'), 'approved_full_day_overtime')
            || !$this->columnExists($this->attendanceTable('daily_attendance'), 'overtime_request_id')) {
            return $this->failResult('Attendance Workbench overtime schema is not installed.');
        }

        $daily = $this->findDailyAttendance($brandId, $userId, $date);
        if (empty($daily['id'])) {
            return $this->failResult('Attendance evidence is required before overtime can become payable.');
        }
        if ($this->columnExists($this->attendanceTable('daily_attendance'), 'overtime_request_id')) {
            $existingOvertimeRequestId = (int) ($daily['overtime_request_id'] ?? 0);
            if ($existingOvertimeRequestId > 0 && $existingOvertimeRequestId !== $requestId) {
                return $this->failResult('Another overtime request is already finalized for this attendance date.');
            }
        }
        $worked = (int) ($daily['work_minutes'] ?? 0) > 0 || !empty($daily['check_in_at']) || !empty($daily['check_out_at']);
        if (!$worked) {
            return $this->failResult('No worked-time evidence exists for this overtime date.');
        }
        if ($approvedMinutes <= 0 && $approvedFullDay <= 0) {
            return $this->failResult('No payable overtime was produced by the policy.');
        }

        $data = array(
            'approved_overtime_minutes' => $approvedMinutes,
            'approved_full_day_overtime' => $approvedFullDay,
            'overtime_request_id' => $requestId,
            'updated_by_user_id' => $actorId > 0 ? $actorId : null,
            'updated_at' => $this->now(),
        );
        if ($this->columnExists($this->attendanceTable('daily_attendance'), 'approved_overtime_multiplier')) {
            $data['approved_overtime_multiplier'] = $hourlyMultiplier;
        }
        if ($this->columnExists($this->attendanceTable('daily_attendance'), 'approved_full_day_overtime_multiplier')) {
            $data['approved_full_day_overtime_multiplier'] = $fullDayMultiplier;
        }
        if ($this->columnExists($this->attendanceTable('daily_attendance'), 'overtime_approval_note')) {
            $data['overtime_approval_note'] = $this->nullIfEmpty($note);
        }

        if (!$this->updateRows($this->attendanceTable('daily_attendance'), $data, array('id' => (int) $daily['id'], 'brand_id' => $brandId))) {
            return $this->failResult('Unable to persist approved overtime.');
        }

        $this->recalculateMonthlySummaryForUser($brandId, $userId, $date, $actorId > 0 ? $actorId : null);

        return array(
            'success' => true,
            'message' => 'Approved overtime applied.',
            'daily_attendance_id' => (int) $daily['id'],
            'approved_overtime_minutes' => $approvedMinutes,
            'approved_full_day_overtime' => $approvedFullDay,
            'hourly_multiplier' => $hourlyMultiplier,
            'full_day_multiplier' => $fullDayMultiplier,
        );
    }

    /**
     * Recalculate one user's monthly summary from daily attendance rows.
     */
    public function recalculateMonthlySummaryForUser(int $brandId, int $userId, string $month, ?int $calculatedByUserId = null): int
    {
        $brandId = $this->positiveInt($brandId);
        $userId = $this->positiveInt($userId);
        $monthStart = $this->normalMonthStart($month);
        $monthEnd = date('Y-m-t', strtotime($monthStart));

        if ($brandId <= 0 || $userId <= 0) {
            return 0;
        }

        $dailyTable = $this->attendanceTable('daily_attendance');
        $monthlyTable = $this->attendanceTable('monthly_summaries');
        $user = $this->getAttendanceUser($brandId, $userId);

        if (empty($user)) {
            return 0;
        }

        $existingLocked = $this->fetchOne(
            "SELECT id, status FROM {$monthlyTable} WHERE brand_id = ? AND user_id = ? AND attendance_month = ? LIMIT 1",
            [$brandId, $userId, $monthStart]
        );
        if (!empty($existingLocked['id']) && (string) ($existingLocked['status'] ?? '') === 'locked') {
            return (int) $existingLocked['id'];
        }

        $hasPayrollTreatment = $this->columnExists($dailyTable, 'payroll_treatment');
        $hasLeaveUnits = $this->columnExists($dailyTable, 'leave_day_units');
        $hasApprovedOt = $this->columnExists($dailyTable, 'approved_overtime_minutes');
        $hasFullDayOt = $this->columnExists($dailyTable, 'approved_full_day_overtime');
        $hasHourlyMultiplier = $this->columnExists($dailyTable, 'approved_overtime_multiplier');
        $hasFullDayMultiplier = $this->columnExists($dailyTable, 'approved_full_day_overtime_multiplier');
        $leaveUnitsExpr = $hasLeaveUnits ? 'COALESCE(leave_day_units, 1)' : '1';
        $paidLeaveExpr = $hasPayrollTreatment
            ? "SUM(CASE WHEN status = 'on_leave' AND payroll_treatment = 'paid' THEN {$leaveUnitsExpr} ELSE 0 END)"
            : "SUM(CASE WHEN status = 'on_leave' THEN {$leaveUnitsExpr} ELSE 0 END)";
        $unpaidLeaveExpr = $hasPayrollTreatment
            ? "SUM(CASE WHEN status = 'on_leave' AND payroll_treatment = 'lop' THEN {$leaveUnitsExpr} ELSE 0 END)"
            : "0";
        $leaveDaysExpr = "SUM(CASE WHEN status = 'on_leave' THEN {$leaveUnitsExpr} ELSE 0 END)";
        $approvedOtExpr = $hasApprovedOt ? "SUM(approved_overtime_minutes)" : "0";
        $fullDayOtExpr = $hasFullDayOt ? "SUM(approved_full_day_overtime)" : "0";
        $weightedOtExpr = ($hasApprovedOt && $hasHourlyMultiplier)
            ? "SUM(approved_overtime_minutes * GREATEST(1, approved_overtime_multiplier))"
            : $approvedOtExpr;
        $weightedFullDayExpr = ($hasFullDayOt && $hasFullDayMultiplier)
            ? "SUM(approved_full_day_overtime * GREATEST(1, approved_full_day_overtime_multiplier))"
            : $fullDayOtExpr;

        $row = $this->fetchOne(
            "
            SELECT
                COUNT(*) AS calendar_rows,
                SUM(CASE WHEN status NOT IN ('week_off', 'holiday') THEN 1 ELSE 0 END) AS working_days,
                SUM(CASE WHEN status IN ('present', 'late', 'work_from_home') THEN 1 ELSE 0 END) AS present_days,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late_days,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_days,
                SUM(CASE WHEN status = 'on_leave' THEN 1 ELSE 0 END) AS leave_days_rows,
                {$leaveDaysExpr} AS leave_days,
                {$paidLeaveExpr} AS paid_leave_days,
                {$unpaidLeaveExpr} AS unpaid_leave_days,
                SUM(CASE WHEN status = 'week_off' THEN 1 ELSE 0 END) AS week_off_days,
                SUM(CASE WHEN status = 'holiday' THEN 1 ELSE 0 END) AS holiday_days,
                SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) AS half_days,
                SUM(work_minutes) AS total_work_minutes,
                SUM(late_minutes) AS total_late_minutes,
                SUM(overtime_minutes) AS total_overtime_minutes,
                {$approvedOtExpr} AS approved_overtime_minutes,
                {$fullDayOtExpr} AS full_day_overtime_days,
                {$weightedOtExpr} AS weighted_overtime_minutes,
                {$weightedFullDayExpr} AS weighted_full_day_overtime_days
            FROM {$dailyTable}
            WHERE brand_id = ?
              AND user_id = ?
              AND attendance_date BETWEEN ? AND ?
            ",
            [$brandId, $userId, $monthStart, $monthEnd]
        );

        $workingDays = (float) ($row['working_days'] ?? 0);
        $presentDays = (float) ($row['present_days'] ?? 0);
        $halfDays = (float) ($row['half_days'] ?? 0);
        $paidLeaveDays = (float) ($row['paid_leave_days'] ?? ($row['leave_days'] ?? 0));
        $unpaidLeaveDays = (float) ($row['unpaid_leave_days'] ?? 0);
        // Paid leave remains payable; unpaid leave/LOP must not inflate payable days.
        // Payroll already consumes this monthly payable_days value, so approved
        // unpaid leave produces the expected proration without treating all
        // on_leave days as paid.
        $payableDays = $presentDays + ($halfDays * 0.5) + $paidLeaveDays;
        $lopDays = (float) ($row['absent_days'] ?? 0) + ($halfDays * 0.5) + $unpaidLeaveDays;

        $data = [
            'brand_id'                => $brandId,
            'branch_id'               => $this->positiveInt($user['branch_id'] ?? null) ?: null,
            'user_id'                 => $userId,
            'department_id'           => $this->positiveInt($user['department_id'] ?? null) ?: null,
            'designation_id'          => $this->positiveInt($user['designation_id'] ?? null) ?: null,
            'attendance_month'        => $monthStart,
            'calendar_days'           => (int) date('t', strtotime($monthStart)),
            'working_days'            => (int) $workingDays,
            'present_days'            => $presentDays,
            'late_days'               => (float) ($row['late_days'] ?? 0),
            'absent_days'             => (float) ($row['absent_days'] ?? 0),
            'leave_days'              => (float) ($row['leave_days'] ?? 0),
            'week_off_days'           => (float) ($row['week_off_days'] ?? 0),
            'holiday_days'            => (float) ($row['holiday_days'] ?? 0),
            'half_days'               => $halfDays,
            'payable_days'            => $payableDays,
            'total_work_minutes'      => (int) ($row['total_work_minutes'] ?? 0),
            'total_late_minutes'      => (int) ($row['total_late_minutes'] ?? 0),
            'total_overtime_minutes'  => (int) ($row['total_overtime_minutes'] ?? 0),
            'attendance_percentage'   => $this->percentage($presentDays, $workingDays),
            'status'                  => 'calculated',
            'calculated_by_user_id'   => $this->positiveInt($calculatedByUserId) ?: null,
            'calculated_at'           => $this->now(),
            'updated_at'              => $this->now(),
        ];

        if ($this->columnExists($monthlyTable, 'paid_leave_days')) {
            $data['paid_leave_days'] = $paidLeaveDays;
        }
        if ($this->columnExists($monthlyTable, 'unpaid_leave_days')) {
            $data['unpaid_leave_days'] = $unpaidLeaveDays;
        }
        if ($this->columnExists($monthlyTable, 'lop_days')) {
            $data['lop_days'] = $lopDays;
        }
        if ($this->columnExists($monthlyTable, 'approved_overtime_minutes')) {
            $data['approved_overtime_minutes'] = (int) ($row['approved_overtime_minutes'] ?? 0);
        }
        if ($this->columnExists($monthlyTable, 'full_day_overtime_days')) {
            $data['full_day_overtime_days'] = (float) ($row['full_day_overtime_days'] ?? 0);
        }
        if ($this->columnExists($monthlyTable, 'weighted_overtime_minutes')) {
            $data['weighted_overtime_minutes'] = (float) ($row['weighted_overtime_minutes'] ?? 0);
        }
        if ($this->columnExists($monthlyTable, 'weighted_full_day_overtime_days')) {
            $data['weighted_full_day_overtime_days'] = (float) ($row['weighted_full_day_overtime_days'] ?? 0);
        }

        $existing = $this->fetchOne(
            "SELECT id FROM {$monthlyTable} WHERE brand_id = ? AND user_id = ? AND attendance_month = ? LIMIT 1",
            [$brandId, $userId, $monthStart]
        );

        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            $this->updateRows($monthlyTable, $data, ['id' => $id]);
            return $id;
        }

        $data['created_at'] = $this->now();
        return $this->insertRow($monthlyTable, $data);
    }

    public function isMonthlyAttendanceLocked(int $brandId, int $userId, string $dateOrMonth): bool
    {
        $brandId = $this->positiveInt($brandId);
        $userId = $this->positiveInt($userId);
        if ($brandId <= 0 || $userId <= 0) {
            return false;
        }
        $monthStart = $this->normalMonthStart($dateOrMonth);
        $table = $this->attendanceTable('monthly_summaries');
        $row = $this->fetchOne(
            "SELECT status FROM {$table} WHERE brand_id = ? AND user_id = ? AND attendance_month = ? ORDER BY id DESC LIMIT 1",
            [$brandId, $userId, $monthStart]
        );
        return (string) ($row['status'] ?? '') === 'locked';
    }

    public function getMonthlyPayrollReadiness(int $brandId, string $month): array
    {
        $brandId = $this->positiveInt($brandId);
        $monthStart = $this->normalMonthStart($month);
        $monthEnd = date('Y-m-t', strtotime($monthStart));
        if ($brandId <= 0) {
            return array('ready' => false, 'locked' => false, 'message' => 'Invalid brand.');
        }

        $summaryTable = $this->attendanceTable('monthly_summaries');
        $usersTable = $this->tableName('users');
        $summary = $this->fetchOne(
            "SELECT COUNT(*) AS total, SUM(status = 'locked') AS locked_count FROM {$summaryTable} WHERE brand_id = ? AND attendance_month = ?",
            [$brandId, $monthStart]
        );
        $population = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM {$usersTable}
             WHERE brand_id = ? AND status = 'active' AND user_type = 'employee'
               AND (joining_date IS NULL OR joining_date <= ?)
               AND (exit_date IS NULL OR exit_date >= ?)",
            [$brandId, $monthEnd, $monthStart]
        );
        $pendingCorrections = 0;
        if ($this->tableExists($this->attendanceTable('corrections'))) {
            $r = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM " . $this->attendanceTable('corrections') . " WHERE brand_id = ? AND status = 'pending' AND attendance_date BETWEEN ? AND ?",
                [$brandId, $monthStart, $monthEnd]
            );
            $pendingCorrections = (int) ($r['total'] ?? 0);
        }
        $pendingRequests = 0;
        $pendingApprovedOt = 0;
        if ($this->tableExists('hrms_requests')) {
            $r = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM hrms_requests
                 WHERE brand_id = ? AND request_type IN ('leave','overtime')
                   AND status IN ('pending','under_intake_review','returned_for_information')
                   AND COALESCE(from_date, created_at) <= ?
                   AND COALESCE(to_date, from_date, created_at) >= ?",
                [$brandId, $monthEnd, $monthStart]
            );
            $pendingRequests = (int) ($r['total'] ?? 0);

            if ($this->columnExists($this->attendanceTable('daily_attendance'), 'overtime_request_id')) {
                $dailyTable = $this->attendanceTable('daily_attendance');
                $r = $this->fetchOne(
                    "SELECT COUNT(*) AS total
                     FROM hrms_requests req
                     LEFT JOIN {$dailyTable} da
                       ON da.brand_id = req.brand_id
                      AND da.user_id = req.user_id
                      AND da.attendance_date = req.from_date
                      AND da.overtime_request_id = req.id
                     WHERE req.brand_id = ? AND req.request_type = 'overtime' AND req.status = 'approved'
                       AND req.from_date BETWEEN ? AND ?
                       AND da.id IS NULL",
                    [$brandId, $monthStart, $monthEnd]
                );
                $pendingApprovedOt = (int) ($r['total'] ?? 0);
            }
        }

        $activeEmployees = (int) ($population['total'] ?? 0);
        $summaryCount = (int) ($summary['total'] ?? 0);
        $lockedCount = (int) ($summary['locked_count'] ?? 0);
        $missingSummaries = max(0, $activeEmployees - $summaryCount);
        $unresolved = $pendingCorrections + $pendingRequests + $pendingApprovedOt;
        $locked = $summaryCount > 0 && $missingSummaries === 0 && $lockedCount === $summaryCount;
        $ready = !$locked && $unresolved === 0 && $missingSummaries === 0 && $summaryCount > 0;

        return array(
            'month' => $monthStart,
            'ready' => $ready,
            'locked' => $locked,
            'active_employees' => $activeEmployees,
            'summary_count' => $summaryCount,
            'missing_summaries' => $missingSummaries,
            'pending_corrections' => $pendingCorrections,
            'pending_leave_ot_requests' => $pendingRequests,
            'authorized_ot_awaiting_finalization' => $pendingApprovedOt,
            'unresolved_items' => $unresolved,
            'message' => $locked
                ? 'Attendance is finalized for payroll.'
                : ($ready ? 'Attendance is ready to finalize for payroll.' : 'Resolve pending attendance items and missing monthly summaries before payroll finalization.'),
        );
    }

    public function lockMonthlyAttendance(int $brandId, string $month, int $actorId): array
    {
        $brandId = $this->positiveInt($brandId);
        $monthStart = $this->normalMonthStart($month);
        if ($brandId <= 0) {
            return $this->failResult('Invalid attendance month.');
        }
        $this->ensureMonthlySummariesFromDaily(array('brand_id' => $brandId, 'month' => $monthStart));
        $readiness = $this->getMonthlyPayrollReadiness($brandId, $monthStart);
        if (!empty($readiness['locked'])) {
            return array('success' => true, 'message' => 'Attendance is already finalized for payroll.', 'readiness' => $readiness);
        }
        if (empty($readiness['ready'])) {
            return $this->failResult((string) ($readiness['message'] ?? 'Attendance is not ready for payroll finalization.'), array('readiness' => $readiness));
        }

        $table = $this->attendanceTable('monthly_summaries');
        $data = array('status' => 'locked', 'updated_at' => $this->now());
        if ($this->columnExists($table, 'locked_by_user_id')) {
            $data['locked_by_user_id'] = $actorId > 0 ? $actorId : null;
        }
        if ($this->columnExists($table, 'locked_at')) {
            $data['locked_at'] = $this->now();
        }
        $this->updateRows($table, $data, array('brand_id' => $brandId, 'attendance_month' => $monthStart));
        $this->addAuditLog(array(
            'brand_id' => $brandId,
            'user_id' => $actorId > 0 ? $actorId : null,
            'action_key' => 'attendance.month.finalize',
            'module_key' => 'attendance',
            'record_table' => $table,
            'record_id' => null,
            'new_data' => array('attendance_month' => $monthStart, 'status' => 'locked'),
        ));
        $readiness = $this->getMonthlyPayrollReadiness($brandId, $monthStart);
        return array('success' => true, 'message' => 'Attendance finalized and locked for payroll.', 'readiness' => $readiness);
    }

    public function unlockMonthlyAttendance(int $brandId, string $month, int $actorId): array
    {
        $brandId = $this->positiveInt($brandId);
        $monthStart = $this->normalMonthStart($month);
        if ($brandId <= 0) {
            return $this->failResult('Invalid attendance month.');
        }

        // Block reopen beneath protected Payroll (approved/locked/sent/paid/…).
        try {
            if ($this->tableExists('hrms_payroll_runs')) {
                $run = $this->fetchOne(
                    'SELECT id, status FROM hrms_payroll_runs WHERE brand_id = ? AND payroll_month = ? LIMIT 1',
                    array($brandId, $monthStart)
                );
                if (!empty($run['id'])) {
                    $status = (string) ($run['status'] ?? '');
                    if (\App\Services\HRMS\ExitManagementV2\ExitPayrollEligibility::isProtectedPayrollStatus($status)) {
                        return $this->failResult(
                            'Payroll for this month is already finalized/protected. '
                            . 'Reopen the Payroll period before reopening Attendance.'
                        );
                    }
                    // Draft/calculated: allow unlock and mark payroll recalculation required.
                    if ($this->columnExists('hrms_payroll_runs', 'recalculation_required')
                        && in_array(strtolower($status), array('draft', 'calculated', 'reopened', 'failed'), true)
                    ) {
                        $this->updateRows('hrms_payroll_runs', array(
                            'recalculation_required' => 1,
                            'recalculation_reason' => 'Attendance month reopened — regenerate Payroll draft.',
                            'updated_at' => $this->now(),
                        ), array('id' => (int) $run['id'], 'brand_id' => $brandId));
                    }
                }
            }
        } catch (\Throwable $ignored) {
        }

        $table = $this->attendanceTable('monthly_summaries');
        $data = array('status' => 'calculated', 'updated_at' => $this->now());
        if ($this->columnExists($table, 'locked_by_user_id')) {
            $data['locked_by_user_id'] = null;
        }
        if ($this->columnExists($table, 'locked_at')) {
            $data['locked_at'] = null;
        }
        $this->updateRows($table, $data, array('brand_id' => $brandId, 'attendance_month' => $monthStart));
        $this->addAuditLog(array(
            'brand_id' => $brandId,
            'user_id' => $actorId > 0 ? $actorId : null,
            'action_key' => 'attendance.month.reopen',
            'module_key' => 'attendance',
            'record_table' => $table,
            'record_id' => null,
            'new_data' => array('attendance_month' => $monthStart, 'status' => 'calculated'),
        ));
        return array('success' => true, 'message' => 'Attendance month reopened. Recalculate and finalize again before payroll.', 'readiness' => $this->getMonthlyPayrollReadiness($brandId, $monthStart));
    }

    /**
     * Explicit rule-based recalculation for one attendance date.
     * Use this from a button/cron/scheduler, not automatically on page load.
     */
    public function recalculateDailyAttendanceForDate(int $brandId, string $date, int $adminUserId = 0, array $filters = []): array
    {
        $brandId = $this->positiveInt($brandId);
        $date = $this->normalDate($date, date('Y-m-d'));

        if ($brandId <= 0) {
            return $this->failResult('Brand is required.');
        }

        $filters['brand_id'] = $brandId;
        $filters['date'] = $date;
        $filters['limit'] = 5000;
        $filters['offset'] = 0;

        $usersTable = $this->tableName('users');
        $params = [];
        $where = $this->buildActiveUserWhere($filters, $params);

        $users = $this->fetchAll(
            "
            SELECT *
            FROM {$usersTable} u
            WHERE {$where}
            ORDER BY u.display_name ASC
            LIMIT 5000
            ",
            $params
        );

        $processed = 0;
        $createdOrUpdated = 0;
        $failed = 0;
        $results = [];

        foreach ($users as $user) {
            $processed++;
            $userId = (int) ($user['id'] ?? 0);

            if ($userId <= 0) {
                $failed++;
                continue;
            }

            $existing = $this->findDailyAttendance($brandId, $userId, $date);
            $shift = !empty($existing['shift_id'])
                ? $this->getShiftById($brandId, (int) $existing['shift_id'])
                : $this->getUserShiftForDate($brandId, $userId, $date);

            $dailyId = $this->upsertDailyAttendance([
                'brand_id'               => $brandId,
                'branch_id'              => $this->positiveInt($user['branch_id'] ?? null) ?: null,
                'user_id'                => $userId,
                'department_id'          => $this->positiveInt($user['department_id'] ?? null) ?: null,
                'designation_id'         => $this->positiveInt($user['designation_id'] ?? null) ?: null,
                'shift_id'               => $this->positiveInt($existing['shift_id'] ?? ($shift['id'] ?? null)) ?: null,
                'attendance_location_id' => $this->positiveInt($existing['attendance_location_id'] ?? null) ?: null,
                'attendance_date'        => $date,
                'scheduled_start_time'   => $existing['scheduled_start_time'] ?? ($shift['start_time'] ?? null),
                'scheduled_end_time'     => $existing['scheduled_end_time'] ?? ($shift['end_time'] ?? null),
                'check_in_at'            => $existing['check_in_at'] ?? null,
                'check_out_at'           => $existing['check_out_at'] ?? null,
                'status'                 => $existing['status'] ?? 'present',
                'approval_status'        => $existing['approval_status'] ?? 'confirmed',
                'source'                 => !empty($existing) ? ($existing['source'] ?? 'system') : 'system',
                'is_manual'              => (int) ($existing['is_manual'] ?? 0),
                'is_correction_applied'  => (int) ($existing['is_correction_applied'] ?? 0),
                'manual_reason'          => $existing['manual_reason'] ?? null,
                'notes'                  => $existing['notes'] ?? null,
                'created_by_user_id'     => $adminUserId > 0 ? $adminUserId : null,
                'updated_by_user_id'     => $adminUserId > 0 ? $adminUserId : null,
            ]);

            if ($dailyId > 0) {
                $createdOrUpdated++;
                $this->recalculateMonthlySummaryForUser($brandId, $userId, $date, $adminUserId > 0 ? $adminUserId : null);
                $results[] = ['user_id' => $userId, 'daily_attendance_id' => $dailyId, 'success' => true];
            } else {
                $failed++;
                $results[] = ['user_id' => $userId, 'success' => false];
            }
        }

        return [
            'success' => $failed === 0,
            'message' => $failed === 0 ? 'Attendance recalculated using organization rules.' : 'Attendance recalculated with some failed rows.',
            'date' => $date,
            'processed' => $processed,
            'updated' => $createdOrUpdated,
            'failed' => $failed,
            'results' => $results,
        ];
    }

    public function debugAttendanceDatabase(int $brandId = 1): array
    {
        $dailyTable = $this->attendanceTable('daily_attendance');
        $punchTable = $this->attendanceTable('attendance_punches');
        $correctionTable = $this->attendanceTable('corrections');
        $manualBatchTable = $this->attendanceTable('manual_batches');
        $shiftsTable = $this->attendanceTable('shifts');

        $database = null;
        $result = $this->db->query('SELECT DATABASE() AS db');
        if ($result) {
            $row = $result->fetch_assoc();
            $database = $row['db'] ?? null;
        }

        return [
            'connected'          => $this->db->ping(),
            'database'           => $database,
            'brand_id'           => $brandId,
            'daily_total'        => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$dailyTable} WHERE brand_id = ?", [$brandId])['total'] ?? 0),
            'punch_total'        => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$punchTable} WHERE brand_id = ?", [$brandId])['total'] ?? 0),
            'correction_total'   => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$correctionTable} WHERE brand_id = ?", [$brandId])['total'] ?? 0),
            'manual_batch_total' => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$manualBatchTable} WHERE brand_id = ?", [$brandId])['total'] ?? 0),
            'shift_total'        => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$shiftsTable} WHERE brand_id = ?", [$brandId])['total'] ?? 0),
            'sample_daily'       => $this->fetchAll("SELECT * FROM {$dailyTable} WHERE brand_id = ? ORDER BY attendance_date DESC, id DESC LIMIT 5", [$brandId]),
        ];
    }

    private function applyManualAttendanceItem(int $batchId, array $user, array $data, string $date, int $adminUserId, string $source): array
    {
        $brandId = (int) $user['brand_id'];
        $userId = (int) $user['id'];
        $status = $this->allowedValue(
            $data['status'] ?? $data['attendance_status'] ?? 'present',
            $this->attendanceStatuses,
            'present'
        );

        $reason = trim((string) ($data['reason'] ?? $data['manual_reason'] ?? ''));
        if (strlen($reason) < 5) {
            return ['success' => false, 'user_id' => $userId, 'message' => 'A meaningful manual attendance reason is required.'];
        }

        $existing = $this->fetchOne(
            "
            SELECT id, status, source, is_manual, check_in_at, check_out_at
            FROM {$this->attendanceTable('daily_attendance')}
            WHERE brand_id = ?
              AND user_id = ?
              AND attendance_date = ?
            LIMIT 1
            ",
            [$brandId, $userId, $date]
        );

        if (!empty($existing['id'])) {
            return [
                'success'             => false,
                'user_id'             => $userId,
                'requires_correction' => true,
                'daily_attendance_id' => (int) $existing['id'],
                'existing_status'     => $existing['status'] ?? null,
                'existing_source'     => $existing['source'] ?? null,
                'message'             => 'Attendance already exists for this employee and date. Use Corrections & Regularization.',
            ];
        }

        $shiftId = $this->positiveInt($data['shift_id'] ?? null);
        $shift = $shiftId > 0
            ? $this->getShiftByIdForAttendanceDate($brandId, $shiftId)
            : $this->getUserShiftForDate($brandId, $userId, $date);

        if (empty($shift) && $shiftId > 0) {
            return ['success' => false, 'user_id' => $userId, 'message' => 'Selected shift was not found.'];
        }

        $rawCheckIn = trim((string) ($data['check_in_time'] ?? ''));
        $rawCheckOut = trim((string) ($data['check_out_time'] ?? ''));

        foreach (['check in' => $rawCheckIn, 'check out' => $rawCheckOut] as $clockLabel => $clockValue) {
            if ($clockValue === '') {
                continue;
            }
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $clockValue)) {
                return ['success' => false, 'user_id' => $userId, 'message' => 'Invalid ' . $clockLabel . ' time. Use HH:MM in 24-hour format.'];
            }
        }

        $noPunchStatuses = ['absent', 'on_leave', 'week_off', 'holiday'];
        $fullPunchStatuses = ['present', 'late', 'half_day', 'work_from_home'];

        if (in_array($status, $fullPunchStatuses, true) && ($rawCheckIn === '' || $rawCheckOut === '')) {
            return ['success' => false, 'user_id' => $userId, 'message' => 'Check in and check out are required for ' . str_replace('_', ' ', $status) . '.'];
        }

        if ($status === 'missed_punch' && $rawCheckIn === '' && $rawCheckOut === '') {
            return ['success' => false, 'user_id' => $userId, 'message' => 'A missed punch entry must include at least one known punch time.'];
        }

        $checkInAt = $rawCheckIn !== '' ? $this->buildDateTime($date, $rawCheckIn) : null;
        $checkOutAt = $rawCheckOut !== '' ? $this->buildDateTime($date, $rawCheckOut) : null;

        if (in_array($status, $noPunchStatuses, true)) {
            $checkInAt = null;
            $checkOutAt = null;
        }

        if ($checkInAt !== null && $checkOutAt !== null && strtotime($checkOutAt) <= strtotime($checkInAt)) {
            $isOvernightShift = !empty($shift['start_time'])
                && !empty($shift['end_time'])
                && (string) $shift['end_time'] <= (string) $shift['start_time'];

            if ($isOvernightShift) {
                $checkOutAt = date('Y-m-d H:i:s', strtotime($checkOutAt . ' +1 day'));
            } else {
                return ['success' => false, 'user_id' => $userId, 'message' => 'Check out must be later than check in for a non-overnight shift.'];
            }
        }

        $normalizedData = $data;
        $normalizedData['check_in_at'] = $checkInAt;
        $normalizedData['check_out_at'] = $checkOutAt;
        $normalizedData['reason'] = $reason;
        $normalizedData['manual_reason'] = $reason;
        $normalizedData['shift_id'] = $this->positiveInt($shift['id'] ?? $shiftId) ?: null;
        $normalizedData['admin_user_id'] = $adminUserId > 0 ? $adminUserId : null;
        $normalizedData['created_by_user_id'] = $adminUserId > 0 ? $adminUserId : null;

        $dailyId = $this->upsertDailyAttendance([
            'brand_id'               => $brandId,
            'branch_id'              => $this->positiveInt($user['branch_id'] ?? null) ?: null,
            'user_id'                => $userId,
            'department_id'          => $this->positiveInt($user['department_id'] ?? null) ?: null,
            'designation_id'         => $this->positiveInt($user['designation_id'] ?? null) ?: null,
            'shift_id'               => $this->positiveInt($shift['id'] ?? null) ?: null,
            'attendance_location_id' => $this->positiveInt($data['attendance_location_id'] ?? null) ?: null,
            'attendance_date'        => $date,
            'scheduled_start_time'   => $shift['start_time'] ?? null,
            'scheduled_end_time'     => $shift['end_time'] ?? null,
            'check_in_at'            => $checkInAt,
            'check_out_at'           => $checkOutAt,
            'status'                 => $status,
            'source'                 => $source === 'bulk_import' ? 'bulk_import' : 'manual',
            'is_manual'              => 1,
            'is_correction_applied'  => 0,
            'manual_reason'          => $reason,
            'notes'                  => $this->nullIfEmpty($data['notes'] ?? null),
            'created_by_user_id'     => $adminUserId > 0 ? $adminUserId : null,
            'updated_by_user_id'     => $adminUserId > 0 ? $adminUserId : null,
        ]);

        if ($dailyId <= 0) {
            $this->insertManualItem($batchId, $user, $date, $normalizedData, null, 'failed', 'Unable to create daily attendance.');
            return $this->failResult('Unable to create daily attendance.');
        }

        $manualItemId = $this->insertManualItem($batchId, $user, $date, $normalizedData, $dailyId, 'applied', null);
        $this->recalculateMonthlySummaryForUser($brandId, $userId, $date, $adminUserId > 0 ? $adminUserId : null);

        return [
            'success'             => true,
            'message'             => 'Manual attendance saved.',
            'manual_item_id'      => $manualItemId,
            'daily_attendance_id' => $dailyId,
            'user_id'             => $userId,
            'status'              => $status,
            'check_in_at'         => $checkInAt,
            'check_out_at'        => $checkOutAt,
        ];
    }

    private function insertManualItem(int $batchId, array $user, string $date, array $data, ?int $dailyId, string $validationStatus, ?string $validationMessage): int
    {
        return $this->insertRow($this->attendanceTable('manual_items'), [
            'batch_id'             => $batchId,
            'brand_id'             => (int) $user['brand_id'],
            'branch_id'            => $this->positiveInt($user['branch_id'] ?? null) ?: null,
            'user_id'              => (int) $user['id'],
            'employee_code'        => $user['employee_code'] ?? null,
            'attendance_date'      => $date,
            'shift_id'             => $this->positiveInt($data['shift_id'] ?? null) ?: null,
            'attendance_status'    => $this->allowedValue($data['status'] ?? $data['attendance_status'] ?? 'present', $this->attendanceStatuses, 'present'),
            'check_in_at'          => $this->buildDateTime($date, $data['check_in_at'] ?? $data['check_in_time'] ?? null),
            'check_out_at'         => $this->buildDateTime($date, $data['check_out_at'] ?? $data['check_out_time'] ?? null),
            'reason'               => $this->nullIfEmpty($data['reason'] ?? $data['manual_reason'] ?? null),
            'import_row_number'    => $this->positiveInt($data['import_row_number'] ?? null) ?: null,
            'row_payload'          => json_encode($data),
            'validation_status'    => $validationStatus,
            'validation_message'   => $validationMessage,
            'daily_attendance_id'  => $dailyId,
            'created_by_user_id'   => $this->positiveInt($data['admin_user_id'] ?? $data['created_by_user_id'] ?? null) ?: null,
            'applied_at'           => $dailyId ? $this->now() : null,
            'created_at'           => $this->now(),
        ]);
    }

    private function upsertDailyAttendance(array $data): int
    {
        $table = $this->attendanceTable('daily_attendance');

        $brandId = $this->positiveInt($data['brand_id'] ?? null);
        $userId = $this->positiveInt($data['user_id'] ?? null);
        $date = $this->normalDate($data['attendance_date'] ?? null, date('Y-m-d'));

        if ($brandId <= 0 || $userId <= 0) {
            return 0;
        }

        // Finalized attendance is immutable. Raw punches may still be ingested,
        // but daily classification cannot change until HR reopens the month.
        if ($this->isMonthlyAttendanceLocked($brandId, $userId, $date)) {
            $frozen = $this->fetchOne(
                "SELECT id FROM {$table} WHERE brand_id = ? AND user_id = ? AND attendance_date = ? LIMIT 1",
                [$brandId, $userId, $date]
            );
            return (int) ($frozen['id'] ?? 0);
        }

        $legacyShift = [];
        if ($this->positiveInt($data['shift_id'] ?? null) > 0) {
            $legacyShift = $this->getShiftById($brandId, (int) $data['shift_id']);
        }

        $ruleContext = $this->organizationRules()->getAttendanceRuleContext($brandId, $userId, $date, [
            'id'             => $userId,
            'brand_id'       => $brandId,
            'branch_id'      => $this->positiveInt($data['branch_id'] ?? null),
            'department_id'  => $this->positiveInt($data['department_id'] ?? null),
            'designation_id' => $this->positiveInt($data['designation_id'] ?? null),
        ]);

        $effectiveShift = $this->buildEffectiveShiftForRules($data, $legacyShift, $ruleContext);
        $checkInAt = $data['check_in_at'] ?? null;
        $checkOutAt = $data['check_out_at'] ?? null;
        $inputStatus = $this->allowedValue($data['status'] ?? 'present', $this->attendanceStatuses, 'present');
        $ruleResult = $this->calculateRuleBasedAttendance($date, $checkInAt, $checkOutAt, $effectiveShift, $inputStatus, $ruleContext);
        $status = $ruleResult['status'];

        $payload = [
            'branch_id'              => $this->positiveInt($data['branch_id'] ?? null) ?: null,
            'department_id'          => $this->positiveInt($data['department_id'] ?? null) ?: null,
            'designation_id'         => $this->positiveInt($data['designation_id'] ?? null) ?: null,
            'shift_id'               => $this->positiveInt($data['shift_id'] ?? null) ?: null,
            'attendance_location_id' => $this->positiveInt($data['attendance_location_id'] ?? null) ?: null,
            'scheduled_start_time'   => $ruleResult['scheduled_start_time'],
            'scheduled_end_time'     => $ruleResult['scheduled_end_time'],
            'check_in_at'            => $ruleResult['check_in_at'],
            'check_out_at'           => $ruleResult['check_out_at'],
            'work_minutes'           => $ruleResult['work_minutes'],
            'late_minutes'           => $ruleResult['late_minutes'],
            'early_leave_minutes'    => $ruleResult['early_leave_minutes'],
            'overtime_minutes'       => $ruleResult['overtime_minutes'],
            'status'                 => $status,
            'approval_status'        => $data['approval_status'] ?? 'confirmed',
            'source'                 => $data['source'] ?? 'manual',
            'is_manual'              => (int) ($data['is_manual'] ?? 1),
            'is_correction_applied'  => (int) ($data['is_correction_applied'] ?? 0),
            'manual_reason'          => $this->nullIfEmpty($data['manual_reason'] ?? null),
            'notes'                  => $this->buildRuleAwareNotes($data['notes'] ?? null, $ruleResult),
            'updated_by_user_id'     => $this->positiveInt($data['updated_by_user_id'] ?? null) ?: null,
            'updated_at'             => $this->now(),
        ];

        $existing = $this->fetchOne(
            "SELECT id FROM {$table} WHERE brand_id = ? AND user_id = ? AND attendance_date = ? LIMIT 1",
            [$brandId, $userId, $date]
        );

        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            $this->updateRows($table, $payload, ['id' => $id]);
            return $id;
        }

        $payload = array_merge([
            'brand_id'           => $brandId,
            'user_id'            => $userId,
            'attendance_date'    => $date,
            'created_by_user_id' => $this->positiveInt($data['created_by_user_id'] ?? null) ?: null,
            'created_at'         => $this->now(),
        ], $payload);

        return $this->insertRow($table, $payload);
    }


    /**
     * Resolve one employee/day from Attendance-owned punch evidence only.
     *
     * Field Operations and Tracking are intentionally excluded. A field-work
     * assignment, route, proof or tracking session can never create or change
     * attendance through this resolver.
     */
    public function resolveAttendanceEvidenceForUserDay(int $brandId, int $userId, string $date, int $resolvedByUserId = 0, array $options = []): array
    {
        $brandId = $this->positiveInt($brandId);
        $userId = $this->positiveInt($userId);
        $date = $this->normalDate($date, date('Y-m-d'));
        $force = !empty($options['force']);
        $respectManual = array_key_exists('respect_manual', $options) ? (bool) $options['respect_manual'] : true;

        if ($brandId <= 0 || $userId <= 0) {
            return array('success' => false, 'message' => 'Invalid employee selected for attendance evidence resolution.');
        }

        $user = $this->getAttendanceUser($brandId, $userId);
        if (empty($user)) {
            return array('success' => false, 'message' => 'Employee not found or inactive.');
        }

        if (!$this->tableExists($this->attendanceTable('evidence_segments'))) {
            return array(
                'success' => false,
                'message' => 'Attendance evidence table is not installed. Run the Attendance evidence database patch first.',
            );
        }

        $existing = $this->findDailyAttendance($brandId, $userId, $date);
        if (!empty($existing) && !$force) {
            if ((string) ($existing['approval_status'] ?? '') === 'locked') {
                return array(
                    'success' => true,
                    'skipped' => true,
                    'message' => 'Attendance is locked and was not changed.',
                    'daily_attendance_id' => (int) ($existing['id'] ?? 0),
                );
            }
            $existingSource = (string) ($existing['source'] ?? '');
            $isManualProtected = $respectManual && (
                (int) ($existing['is_manual'] ?? 0) === 1
                || (int) ($existing['is_correction_applied'] ?? 0) === 1
                || in_array($existingSource, array('manual', 'correction'), true)
            );
            if ($isManualProtected) {
                return array(
                    'success' => true,
                    'skipped' => true,
                    'message' => 'Manual/correction attendance exists and was not overwritten.',
                    'daily_attendance_id' => (int) ($existing['id'] ?? 0),
                );
            }
        }

        $segments = $this->collectDeviceEvidenceSegments($brandId, $userId, $date, $existing);
        if (empty($segments)) {
            $this->refreshEvidenceSegments($brandId, $userId, $date, 0, array(), $resolvedByUserId);
            return array(
                'success' => true,
                'skipped' => true,
                'message' => 'No Attendance punch evidence was found for this day.',
                'segments' => array(),
            );
        }

        $starts = array();
        $ends = array();
        foreach ($segments as $segment) {
            if (empty($segment['is_countable'])) {
                continue;
            }
            $startAt = $this->nullableDateTimeValue($segment['start_at'] ?? null);
            $endAt = $this->nullableDateTimeValue($segment['end_at'] ?? null);
            if ($startAt !== null) {
                $starts[] = $startAt;
            }
            if ($endAt !== null) {
                $ends[] = $endAt;
            }
        }

        sort($starts);
        sort($ends);
        $firstStart = $starts[0] ?? null;
        $lastEnd = !empty($ends) ? $ends[count($ends) - 1] : null;

        if ($firstStart === null) {
            return array('success' => true, 'skipped' => true, 'message' => 'No valid Attendance check-in evidence was found.', 'segments' => $segments);
        }

        $sourceKey = $lastEnd ? 'attendance_punches' : 'attendance_punch_incomplete';
        $evidenceStatus = $lastEnd ? 'verified' : 'exception';
        $status = $lastEnd ? 'present' : 'missed_punch';
        $reason = $lastEnd
            ? 'Attendance check-in and check-out punches were resolved.'
            : 'Attendance check-in exists but check-out is missing.';

        $breakdown = array(
            'resolver' => 'attendance_punch_resolver',
            'attendance_source_key' => $sourceKey,
            'evidence_status' => $evidenceStatus,
            'segments' => $segments,
            'first_attendance_at' => $firstStart,
            'last_attendance_at' => $lastEnd,
            'reason' => $reason,
            'resolved_at' => $this->now(),
            'resolved_by_user_id' => $resolvedByUserId > 0 ? $resolvedByUserId : null,
        );

        $dailyId = $this->upsertDailyAttendance(array(
            'brand_id' => $brandId,
            'branch_id' => $this->positiveInt($user['branch_id'] ?? null) ?: null,
            'user_id' => $userId,
            'department_id' => $this->positiveInt($user['department_id'] ?? null) ?: null,
            'designation_id' => $this->positiveInt($user['designation_id'] ?? null) ?: null,
            'shift_id' => $this->positiveInt($this->getUserShiftForDate($brandId, $userId, $date)['id'] ?? null) ?: null,
            'attendance_date' => $date,
            'check_in_at' => $firstStart,
            'check_out_at' => $lastEnd,
            'status' => $status,
            'source' => 'device',
            'is_manual' => 0,
            'notes' => $reason,
            'created_by_user_id' => $resolvedByUserId > 0 ? $resolvedByUserId : null,
            'updated_by_user_id' => $resolvedByUserId > 0 ? $resolvedByUserId : null,
        ));

        if ($dailyId <= 0) {
            return array('success' => false, 'message' => 'Unable to save resolved daily attendance.');
        }

        $this->updateDailyAttendanceEvidenceColumns($dailyId, $sourceKey, $evidenceStatus, $breakdown, $resolvedByUserId);
        $this->refreshEvidenceSegments($brandId, $userId, $date, $dailyId, $segments, $resolvedByUserId);

        return array(
            'success' => true,
            'message' => 'Attendance evidence resolved.',
            'daily_attendance_id' => $dailyId,
            'daily_attendance' => $this->findDailyAttendance($brandId, $userId, $date),
            'attendance_source_key' => $sourceKey,
            'evidence_status' => $evidenceStatus,
            'segments' => $segments,
            'breakdown' => $breakdown,
        );
    }

    public function getAttendanceEvidenceSegments(int $brandId, int $userId, string $date): array
    {
        $brandId = $this->positiveInt($brandId);
        $userId = $this->positiveInt($userId);
        $date = $this->normalDate($date, date('Y-m-d'));
        $table = $this->attendanceTable('evidence_segments');

        if ($brandId <= 0 || $userId <= 0 || !$this->tableExists($table)) {
            return array();
        }

        $rows = $this->fetchAll(
            "SELECT *
             FROM {$table}
             WHERE brand_id = ? AND user_id = ? AND attendance_date = ?
             ORDER BY COALESCE(start_at, created_at) ASC, id ASC",
            array($brandId, $userId, $date)
        );

        foreach ($rows as $index => $row) {
            $payload = json_decode((string) ($row['payload_json'] ?? '{}'), true);
            $rows[$index]['payload'] = is_array($payload) ? $payload : array();
        }

        return $rows;
    }

    private function collectDeviceEvidenceSegments(int $brandId, int $userId, string $date, array $existingDaily = array()): array
    {
        $punches = $this->attendanceTable('attendance_punches');
        $startOfDay = $date . ' 00:00:00';
        $endOfDay = $date . ' 23:59:59';

        $row = $this->fetchOne(
            "SELECT
                MIN(CASE WHEN punch_type = 'check_in' THEN punch_time ELSE NULL END) AS first_in,
                MAX(CASE WHEN punch_type = 'check_out' THEN punch_time ELSE NULL END) AS last_out,
                COUNT(*) AS punch_count,
                SUM(CASE WHEN punch_source = 'device' THEN 1 ELSE 0 END) AS device_count,
                GROUP_CONCAT(DISTINCT punch_source ORDER BY punch_source SEPARATOR ',') AS punch_sources
             FROM {$punches}
             WHERE brand_id = ?
               AND user_id = ?
               AND punch_time BETWEEN ? AND ?",
            array($brandId, $userId, $startOfDay, $endOfDay)
        );

        $firstIn = $this->nullIfEmpty($row['first_in'] ?? null);
        $lastOut = $this->nullIfEmpty($row['last_out'] ?? null);
        $punchCount = (int) ($row['punch_count'] ?? 0);

        if (!$firstIn && !empty($existingDaily['check_in_at'])) {
            $firstIn = (string) $existingDaily['check_in_at'];
        }
        if (!$lastOut && !empty($existingDaily['check_out_at'])) {
            $lastOut = (string) $existingDaily['check_out_at'];
        }

        if (!$firstIn && !$lastOut && $punchCount <= 0) {
            return array();
        }

        $minutes = ($firstIn && $lastOut) ? $this->minutesBetween($firstIn, $lastOut) : 0;
        $verification = $lastOut ? 'verified' : 'pending_review';
        $note = $lastOut ? 'Device punch-in and punch-out evidence.' : 'Device punch-in found, checkout is missing.';

        return array(array(
            'segment_key' => 'device_day',
            'source_type' => 'device',
            'source_key' => $lastOut ? 'device_in_out' : 'device_in_missing_out',
            'source_reference_table' => 'hrms_attendance_punches',
            'source_reference_id' => null,
            'source_status' => $lastOut ? 'complete' : 'missing_checkout',
            'verification_status' => $verification,
            'start_at' => $firstIn,
            'end_at' => $lastOut,
            'work_minutes' => $minutes,
            'is_countable' => 1,
            'requires_review' => $lastOut ? 0 : 1,
            'note' => $note,
            'payload' => array(
                'punch_count' => $punchCount,
                'device_count' => (int) ($row['device_count'] ?? 0),
                'punch_sources' => (string) ($row['punch_sources'] ?? ''),
                'existing_daily_id' => (int) ($existingDaily['id'] ?? 0),
            ),
        ));
    }

    private function refreshEvidenceSegments(int $brandId, int $userId, string $date, int $dailyId, array $segments, int $createdByUserId = 0): void
    {
        $table = $this->attendanceTable('evidence_segments');
        if (!$this->tableExists($table)) {
            return;
        }

        $this->executeStatement(
            "DELETE FROM {$table} WHERE brand_id = ? AND user_id = ? AND attendance_date = ?",
            array($brandId, $userId, $date)
        );

        foreach ($segments as $segment) {
            $this->insertEvidenceSegment($brandId, $userId, $date, $dailyId, $segment, $createdByUserId);
        }
    }

    private function insertEvidenceSegment(int $brandId, int $userId, string $date, int $dailyId, array $segment, int $createdByUserId = 0): int
    {
        $table = $this->attendanceTable('evidence_segments');
        $payload = is_array($segment['payload'] ?? null) ? $segment['payload'] : array();

        return $this->insertRow($table, array(
            'brand_id' => $brandId,
            'branch_id' => null,
            'user_id' => $userId,
            'attendance_date' => $date,
            'daily_attendance_id' => $dailyId > 0 ? $dailyId : null,
            'segment_key' => (string) ($segment['segment_key'] ?? uniqid('segment_', true)),
            'source_type' => (string) ($segment['source_type'] ?? 'system'),
            'source_key' => $this->nullIfEmpty($segment['source_key'] ?? null),
            'source_reference_table' => $this->nullIfEmpty($segment['source_reference_table'] ?? null),
            'source_reference_id' => $this->positiveInt($segment['source_reference_id'] ?? null) ?: null,
            'source_status' => $this->nullIfEmpty($segment['source_status'] ?? null),
            'verification_status' => $this->nullIfEmpty($segment['verification_status'] ?? 'derived') ?: 'derived',
            'start_at' => $this->nullableDateTimeValue($segment['start_at'] ?? null),
            'end_at' => $this->nullableDateTimeValue($segment['end_at'] ?? null),
            'work_minutes' => max(0, (int) ($segment['work_minutes'] ?? 0)),
            'is_countable' => !empty($segment['is_countable']) ? 1 : 0,
            'requires_review' => !empty($segment['requires_review']) ? 1 : 0,
            'confidence_score' => isset($segment['confidence_score']) && $segment['confidence_score'] !== '' ? (float) $segment['confidence_score'] : null,
            'note' => $this->nullIfEmpty($segment['note'] ?? null),
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_by_user_id' => $createdByUserId > 0 ? $createdByUserId : null,
            'created_at' => $this->now(),
        ));
    }

    private function updateDailyAttendanceEvidenceColumns(int $dailyId, string $sourceKey, string $evidenceStatus, array $breakdown, int $resolvedByUserId = 0): void
    {
        $table = $this->attendanceTable('daily_attendance');
        $payload = array();

        if ($this->dailyAttendanceColumnExists('attendance_source_key')) {
            $payload['attendance_source_key'] = $sourceKey;
        }
        if ($this->dailyAttendanceColumnExists('evidence_status')) {
            $payload['evidence_status'] = $evidenceStatus;
        }
        if ($this->dailyAttendanceColumnExists('evidence_resolved_at')) {
            $payload['evidence_resolved_at'] = $this->now();
        }
        if ($this->dailyAttendanceColumnExists('evidence_resolved_by_user_id')) {
            $payload['evidence_resolved_by_user_id'] = $resolvedByUserId > 0 ? $resolvedByUserId : null;
        }
        if ($this->dailyAttendanceColumnExists('calculation_breakdown_json')) {
            $payload['calculation_breakdown_json'] = json_encode($breakdown, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (!empty($payload)) {
            $this->updateRows($table, $payload, array('id' => $dailyId));
        }
    }

    private function columnExists(string $tableName, string $columnName): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?",
            [$tableName, $columnName]
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    private function tableExists(string $tableName): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
            array($tableName)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    private function tableColumnExists(string $tableName, string $columnName): bool
    {
        static $cache = array();
        $key = $tableName . '|' . $columnName;

        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }

        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = ?
               AND column_name = ?",
            array($tableName, $columnName)
        );

        $cache[$key] = (int) ($row['total'] ?? 0) > 0;
        return $cache[$key];
    }

    private function dailyAttendanceColumnExists(string $columnName): bool
    {
        return $this->tableColumnExists(
            $this->attendanceTable('daily_attendance'),
            $columnName
        );
    }

    private function firstDateTimeValue(array $values): ?string
    {
        foreach ($values as $value) {
            $normalized = $this->nullableDateTimeValue($value);
            if ($normalized !== null) {
                return $normalized;
            }
        }
        return null;
    }

    private function nullableDateTimeValue($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
    }

    private function minutesBetween(string $startAt, string $endAt): int
    {
        $start = strtotime($startAt);
        $end = strtotime($endAt);
        if (!$start || !$end || $end <= $start) {
            return 0;
        }
        return (int) floor(($end - $start) / 60);
    }

    private function organizationRules(): HRMSOrganizationModel
    {
        if ($this->organizationModel === null) {
            $this->organizationModel = new HRMSOrganizationModel();
        }

        return $this->organizationModel;
    }

    private function buildEffectiveShiftForRules(array $data, array $legacyShift, array $ruleContext): array
    {
        $companyPolicy = $this->ruleConfig($ruleContext, 'company_policy');
        $shiftPolicy = $this->ruleConfig($ruleContext, 'shift_policy');
        $attendancePolicy = $this->ruleConfig($ruleContext, 'attendance_policy');

        $start = $this->firstNonEmpty([
            $data['scheduled_start_time'] ?? null,
            $legacyShift['start_time'] ?? null,
            $shiftPolicy['start_time'] ?? null,
            $companyPolicy['default_check_in'] ?? null,
        ]);

        $end = $this->firstNonEmpty([
            $data['scheduled_end_time'] ?? null,
            $legacyShift['end_time'] ?? null,
            $shiftPolicy['end_time'] ?? null,
            $companyPolicy['default_check_out'] ?? null,
        ]);

        $grace = $this->firstPositiveInt([
            $attendancePolicy['grace_minutes'] ?? null,
            $shiftPolicy['grace_minutes'] ?? null,
            $shiftPolicy['grace_in_minutes'] ?? null,
            $legacyShift['grace_minutes'] ?? null,
            $companyPolicy['grace_minutes'] ?? null,
        ], 0);

        $normalizedStart = $this->normalizeTimeValue($start);
        $normalizedEnd = $this->normalizeTimeValue($end);
        $inferredOvernight = $normalizedStart !== null && $normalizedEnd !== null && $normalizedEnd <= $normalizedStart;

        return array_merge($legacyShift, [
            'start_time' => $normalizedStart,
            'end_time' => $normalizedEnd,
            'grace_minutes' => $grace,
            'break_minutes' => $this->firstPositiveInt([
                $shiftPolicy['break_minutes'] ?? null,
                $companyPolicy['default_break_minutes'] ?? null,
                $legacyShift['break_minutes'] ?? null,
            ], 0),
            'minimum_full_day_minutes' => $this->firstPositiveInt([
                $attendancePolicy['minimum_full_day_minutes'] ?? null,
                $shiftPolicy['minimum_full_day_minutes'] ?? null,
                $companyPolicy['full_day_minimum_minutes'] ?? null,
            ], 480),
            'minimum_half_day_minutes' => $this->firstPositiveInt([
                $attendancePolicy['minimum_half_day_minutes'] ?? null,
                $shiftPolicy['minimum_half_day_minutes'] ?? null,
                $companyPolicy['half_day_minimum_minutes'] ?? null,
            ], 270),
            'is_overnight' => !empty($legacyShift['is_overnight']) || !empty($shiftPolicy['is_night_shift']) || $inferredOvernight,
        ]);
    }

    private function calculateRuleBasedAttendance(string $date, ?string $checkInAt, ?string $checkOutAt, array $shift, string $inputStatus, array $ruleContext): array
    {
        $nonWorkingStatuses = ['absent', 'on_leave', 'week_off', 'holiday'];
        $calendar = $ruleContext['calendar'] ?? ['status' => 'working_day'];
        $calendarStatus = (string) ($calendar['status'] ?? 'working_day');
        $profile = $ruleContext['profile'] ?? [];
        $profileConfig = is_array($profile['config'] ?? null) ? $profile['config'] : [];
        $attendancePolicy = $this->ruleConfig($ruleContext, 'attendance_policy');
        $companyPolicy = $this->ruleConfig($ruleContext, 'company_policy');
        $latePolicy = $this->ruleConfig($ruleContext, 'late_penalty');
        $overtimePolicy = $this->ruleConfig($ruleContext, 'overtime_policy');

        if (in_array($inputStatus, $nonWorkingStatuses, true)) {
            return $this->attendanceRuleResult($inputStatus, null, null, $shift, ['rule_reason' => 'manual_non_working_status']);
        }

        if (in_array($calendarStatus, ['holiday', 'week_off'], true) && !$checkInAt && !$checkOutAt) {
            return $this->attendanceRuleResult($calendarStatus, null, null, $shift, ['rule_reason' => $calendar['source'] ?? 'calendar']);
        }

        if (!$checkInAt && !$checkOutAt) {
            $autoMarkAbsent = array_key_exists('auto_mark_absent', $attendancePolicy)
                ? (bool) $attendancePolicy['auto_mark_absent']
                : (bool) ($companyPolicy['auto_mark_absent'] ?? true);

            return $this->attendanceRuleResult($autoMarkAbsent ? 'absent' : 'missed_punch', null, null, $shift, ['rule_reason' => 'no_punch']);
        }

        if (!$checkInAt || !$checkOutAt) {
            return $this->attendanceRuleResult('missed_punch', $checkInAt, $checkOutAt, $shift, ['rule_reason' => 'missing_in_or_out']);
        }

        $minutes = $this->calculateAttendanceMinutes($date, $checkInAt, $checkOutAt, $shift, $inputStatus);
        $workMinutes = (int) ($minutes['work_minutes'] ?? 0);
        $lateMinutes = (int) ($minutes['late_minutes'] ?? 0);
        $earlyLeaveMinutes = (int) ($minutes['early_leave_minutes'] ?? 0);
        $overtimeMinutes = (int) ($minutes['overtime_minutes'] ?? 0);

        if (isset($profileConfig['late_penalty_applicable']) && !$profileConfig['late_penalty_applicable']) {
            $lateMinutes = 0;
        }

        // Holiday / week-off with punches: keep calendar classification for
        // monthly metrics, but preserve worked evidence + raw OT for Full-Day /
        // Hourly OT authorization. Do not reclassify as ordinary Present.
        if (in_array($calendarStatus, ['holiday', 'week_off'], true)) {
            if (isset($profileConfig['overtime_applicable']) && !$profileConfig['overtime_applicable']) {
                $overtimeMinutes = 0;
            } else {
                $overtimeMinutes = $this->calculateOvertimeByPolicy($workMinutes, $overtimeMinutes, $overtimePolicy);
            }
            return $this->attendanceRuleResult($calendarStatus, $checkInAt, $checkOutAt, $shift, [
                'work_minutes' => $workMinutes,
                'late_minutes' => 0,
                'early_leave_minutes' => $earlyLeaveMinutes,
                'overtime_minutes' => $overtimeMinutes,
                'rule_reason' => 'calendar_worked_' . $calendarStatus,
            ]);
        }

        $halfDayMinutes = $this->firstPositiveInt([
            $profileConfig['minimum_span_minutes_for_half_day'] ?? null,
            $shift['minimum_half_day_minutes'] ?? null,
        ], 270);

        $fullDayMinutes = $this->firstPositiveInt([
            $profileConfig['minimum_span_minutes_for_present'] ?? null,
            $shift['minimum_full_day_minutes'] ?? null,
        ], 480);

        $status = 'present';

        if ($workMinutes < $halfDayMinutes) {
            $status = 'absent';
        } elseif ($workMinutes < $fullDayMinutes) {
            $status = 'half_day';
        } elseif ($lateMinutes > 0) {
            $status = $this->statusFromLatePolicy($lateMinutes, $latePolicy, 'late');
        }

        if (isset($profileConfig['overtime_applicable']) && !$profileConfig['overtime_applicable']) {
            $overtimeMinutes = 0;
        } else {
            $overtimeMinutes = $this->calculateOvertimeByPolicy($workMinutes, $overtimeMinutes, $overtimePolicy);
        }

        return $this->attendanceRuleResult($status, $checkInAt, $checkOutAt, $shift, [
            'work_minutes' => $workMinutes,
            'late_minutes' => $lateMinutes,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'overtime_minutes' => $overtimeMinutes,
            'rule_reason' => 'rules_applied',
        ]);
    }

    private function attendanceRuleResult(string $status, ?string $checkInAt, ?string $checkOutAt, array $shift, array $extra = []): array
    {
        $zeroStatuses = ['absent', 'on_leave', 'week_off', 'holiday'];
        $workMinutes = (int) ($extra['work_minutes'] ?? 0);
        $lateMinutes = (int) ($extra['late_minutes'] ?? 0);
        $earlyLeaveMinutes = (int) ($extra['early_leave_minutes'] ?? 0);
        $overtimeMinutes = (int) ($extra['overtime_minutes'] ?? 0);

        if (in_array($status, $zeroStatuses, true)) {
            /*
             * Keep punch times when absent is derived from short worked duration
             * (rules_applied). Only clear clocks for true no-punch / calendar /
             * leave-style non-working outcomes.
             *
             * calendar_worked_holiday / calendar_worked_week_off: keep punches +
             * work/OT evidence while status remains holiday/week_off.
             */
            $reason = (string) ($extra['rule_reason'] ?? '');
            if (strpos($reason, 'calendar_worked_') === 0) {
                // Preserve evidence under calendar status.
            } else {
                $clearTimes = ($reason === 'no_punch'
                    || $reason === 'manual_non_working_status'
                    || $reason === 'calendar'
                    || strpos($reason, 'calendar') === 0
                    || $reason === '');

                if ($clearTimes) {
                    $checkInAt = null;
                    $checkOutAt = null;
                    $workMinutes = 0;
                    $lateMinutes = 0;
                    $earlyLeaveMinutes = 0;
                    $overtimeMinutes = 0;
                } elseif ($reason !== 'rules_applied') {
                    // Non-duration absences still zero metrics.
                    $workMinutes = 0;
                    $lateMinutes = 0;
                    $earlyLeaveMinutes = 0;
                    $overtimeMinutes = 0;
                }
            }
            // rules_applied short-day absent: keep timed work metrics for UI.
        }

        return [
            'status' => $this->allowedValue($status, $this->attendanceStatuses, 'absent'),
            'check_in_at' => $checkInAt,
            'check_out_at' => $checkOutAt,
            'scheduled_start_time' => $this->normalizeTimeValue($shift['start_time'] ?? null),
            'scheduled_end_time' => $this->normalizeTimeValue($shift['end_time'] ?? null),
            'work_minutes' => max(0, $workMinutes),
            'late_minutes' => max(0, $lateMinutes),
            'early_leave_minutes' => max(0, $earlyLeaveMinutes),
            'overtime_minutes' => max(0, $overtimeMinutes),
            'rule_reason' => $extra['rule_reason'] ?? null,
        ];
    }

    private function statusFromLatePolicy(int $lateMinutes, array $latePolicy, string $fallback): string
    {
        $slabs = $latePolicy['slabs'] ?? [];

        if (is_array($slabs)) {
            foreach ($slabs as $slab) {
                if (!is_array($slab)) {
                    continue;
                }

                $from = (int) ($slab['from_minutes'] ?? 0);
                $to = (int) ($slab['to_minutes'] ?? 999999);

                if ($lateMinutes >= $from && $lateMinutes <= $to) {
                    $action = (string) ($slab['action'] ?? 'late');
                    if ($action === 'half_day') {
                        return 'half_day';
                    }
                    if ($action === 'absent') {
                        return 'absent';
                    }
                    return 'late';
                }
            }
        }

        return $fallback;
    }

    private function calculateOvertimeByPolicy(int $workMinutes, int $existingOvertimeMinutes, array $policy): int
    {
        $policy = \App\Models\HRMS\HRMSOrganizationModel::normalizeOvertimePolicyConfig($policy);
        $enabled = array_key_exists('overtime_enabled', $policy)
            ? !empty($policy['overtime_enabled'])
            : (array_key_exists('enabled', $policy) ? !empty($policy['enabled']) : true);
        if (!$enabled) {
            return 0;
        }

        $threshold = (int) ($policy['overtime_after_minutes'] ?? 0);
        $overtime = $existingOvertimeMinutes;

        if ($threshold > 0 && $workMinutes > $threshold) {
            $overtime = max($overtime, $workMinutes - $threshold);
        }

        // Canonical Attendance Settings keys (legacy aliases normalized above).
        $minimum = max(0, (int) ($policy['minimum_overtime_minutes'] ?? ($policy['minimum_ot_minutes'] ?? 0)));
        if ($minimum > 0 && $overtime < $minimum) {
            return 0;
        }

        $maxPerDay = max(0, (int) ($policy['max_overtime_minutes_per_day'] ?? 0));
        if ($maxPerDay > 0 && $overtime > $maxPerDay) {
            $overtime = $maxPerDay;
        }

        $interval = max(0, (int) ($policy['rounding_interval_minutes'] ?? ($policy['rounding_minutes'] ?? 0)));
        if ($interval > 0 && $overtime > 0) {
            $method = strtolower((string) ($policy['rounding_method'] ?? 'down'));
            $units = $overtime / $interval;
            if ($method === 'up') {
                $units = ceil($units);
            } elseif ($method === 'nearest') {
                $units = round($units);
            } else {
                $units = floor($units);
            }
            $overtime = (int) ($units * $interval);
        }

        return max(0, $overtime);
    }

    private function ruleConfig(array $ruleContext, string $type): array
    {
        $rules = $ruleContext['rules_by_type'] ?? [];

        if (!isset($rules[$type]) || !is_array($rules[$type])) {
            return [];
        }

        return is_array($rules[$type]['config'] ?? null) ? $rules[$type]['config'] : [];
    }

    private function firstNonEmpty(array $values)
    {
        foreach ($values as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return $value;
            }
        }

        return null;
    }

    private function firstPositiveInt(array $values, int $fallback): int
    {
        foreach ($values as $value) {
            $value = (int) $value;
            if ($value > 0) {
                return $value;
            }
        }

        return $fallback;
    }

    private function normalizeTimeValue($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $timestamp = strtotime($value);
        return $timestamp ? date('H:i:s', $timestamp) : null;
    }

    private function buildRuleAwareNotes($notes, array $ruleResult): ?string
    {
        $notes = $this->nullIfEmpty($notes);
        $reason = $this->nullIfEmpty($ruleResult['rule_reason'] ?? null);

        if ($reason === null || $reason === 'rules_applied') {
            return $notes;
        }

        $tag = 'Rule: ' . str_replace('_', ' ', $reason);
        return $notes ? ($notes . ' | ' . $tag) : $tag;
    }

    private function findDailyAttendance(int $brandId, int $userId, string $date): array
    {
        $table = $this->attendanceTable('daily_attendance');

        return $this->fetchOne(
            "SELECT * FROM {$table} WHERE brand_id = ? AND user_id = ? AND attendance_date = ? LIMIT 1",
            [$brandId, $userId, $date]
        );
    }

    private function getAttendanceUserForDate(int $brandId, int $userId, string $date): array
    {
        $usersTable = $this->tableName('users');

        return $this->fetchOne(
            "
            SELECT *
            FROM {$usersTable}
            WHERE brand_id = ?
              AND id = ?
              AND (status IS NULL OR status = '' OR LOWER(status) NOT IN ('deleted', 'archived'))
              AND (joining_date IS NULL OR joining_date <= ?)
              AND (exit_date IS NULL OR exit_date >= ?)
            LIMIT 1
            ",
            [$brandId, $userId, $date, $date]
        );
    }

    private function getAttendanceUserByEmployeeCodeForDate(int $brandId, string $employeeCode, string $date): array
    {
        $usersTable = $this->tableName('users');
        $employeeCode = trim($employeeCode);

        if ($brandId <= 0 || $employeeCode === '') {
            return [];
        }

        return $this->fetchOne(
            "
            SELECT *
            FROM {$usersTable}
            WHERE brand_id = ?
              AND employee_code = ?
              AND (status IS NULL OR status = '' OR LOWER(status) NOT IN ('deleted', 'archived'))
              AND (joining_date IS NULL OR joining_date <= ?)
              AND (exit_date IS NULL OR exit_date >= ?)
            LIMIT 1
            ",
            [$brandId, $employeeCode, $date, $date]
        );
    }

    private function getShiftByIdForAttendanceDate(int $brandId, int $shiftId): array
    {
        if ($brandId <= 0 || $shiftId <= 0) {
            return [];
        }

        $table = $this->attendanceTable('shifts');

        return $this->fetchOne(
            "SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1",
            [$brandId, $shiftId]
        );
    }

    private function getAttendanceUser(int $brandId, int $userId): array
    {
        $usersTable = $this->tableName('users');

        return $this->fetchOne(
            "
            SELECT *
            FROM {$usersTable}
            WHERE brand_id = ?
              AND id = ?
              AND status = 'active'
            LIMIT 1
            ",
            [$brandId, $userId]
        );
    }

    private function getShiftById(int $brandId, int $shiftId): array
    {
        if ($brandId <= 0 || $shiftId <= 0) {
            return [];
        }

        $table = $this->attendanceTable('shifts');

        return $this->fetchOne(
            "SELECT * FROM {$table} WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
            [$brandId, $shiftId]
        );
    }

    private function getUserShiftForDate(int $brandId, int $userId, string $date): array
    {
        $assignmentsTable = $this->attendanceTable('shift_assignments');
        $shiftsTable = $this->attendanceTable('shifts');

        return $this->fetchOne(
            "
            SELECT s.*
            FROM {$assignmentsTable} usa
            INNER JOIN {$shiftsTable} s
                ON s.id = usa.shift_id
            WHERE usa.brand_id = ?
              AND usa.user_id = ?
              AND usa.status = 'active'
              AND s.status = 'active'
              AND usa.effective_from <= ?
              AND (usa.effective_to IS NULL OR usa.effective_to >= ?)
            ORDER BY usa.is_current DESC, usa.effective_from DESC
            LIMIT 1
            ",
            [$brandId, $userId, $date, $date]
        );
    }

    private function buildMonthlyEmployeeWhere(
        array $filters,
        array &$params,
        bool $includeSearch = true,
        bool $includeReviewStatus = true
    ): string {
        $brandId = $this->requiredBrandId($filters);
        $monthStart = $this->normalMonthStart($filters['month'] ?? null);
        $monthEnd = date('Y-m-t', strtotime($monthStart));

        // Monthly attendance is historical/effective-dated. Include employees whose
        // employment overlaps the selected month even if they are exited today.
        $where = "u.brand_id = ?
            AND (u.status IS NULL OR u.status = '' OR LOWER(u.status) NOT IN ('deleted', 'archived'))
            AND (u.joining_date IS NULL OR u.joining_date <= ?)
            AND (u.exit_date IS NULL OR u.exit_date >= ?)";
        $params[] = $brandId;
        $params[] = $monthEnd;
        $params[] = $monthStart;

        if ($this->positiveInt($filters['branch_id'] ?? null) > 0) {
            $where .= ' AND u.branch_id = ? ';
            $params[] = $this->positiveInt($filters['branch_id']);
        }

        if ($this->positiveInt($filters['department_id'] ?? null) > 0) {
            $where .= ' AND u.department_id = ? ';
            $params[] = $this->positiveInt($filters['department_id']);
        }

        if ($this->positiveInt($filters['designation_id'] ?? null) > 0) {
            $where .= ' AND u.designation_id = ? ';
            $params[] = $this->positiveInt($filters['designation_id']);
        }

        $shiftId = $this->positiveInt($filters['shift_id'] ?? null);
        if ($shiftId > 0) {
            $assignmentsTable = $this->attendanceTable('shift_assignments');
            $monthStart = $this->normalMonthStart($filters['month'] ?? null);
            $monthEnd = date('Y-m-t', strtotime($monthStart));

            $where .= "
                AND EXISTS (
                    SELECT 1
                    FROM {$assignmentsTable} musa
                    WHERE musa.brand_id = u.brand_id
                      AND musa.user_id = u.id
                      AND musa.shift_id = ?
                      AND musa.status = 'active'
                      AND musa.effective_from <= ?
                      AND (musa.effective_to IS NULL OR musa.effective_to >= ?)
                )
            ";
            $params[] = $shiftId;
            $params[] = $monthEnd;
            $params[] = $monthStart;
        }

        if ($includeSearch) {
            $search = $this->nullIfEmpty($filters['search'] ?? null);
            if ($search !== null) {
                $where .= ' AND (u.display_name LIKE ? OR u.employee_code LIKE ? OR u.mobile LIKE ? OR u.work_email LIKE ?) ';
                $keyword = '%' . $search . '%';
                $params[] = $keyword;
                $params[] = $keyword;
                $params[] = $keyword;
                $params[] = $keyword;
            }
        }

        if ($includeReviewStatus) {
            $status = strtolower(trim((string) ($filters['status'] ?? '')));
            if ($status !== '') {
                if ($status === 'low_attendance') {
                    $where .= ' AND COALESCE(ms.attendance_percentage, 0) > 0 AND COALESCE(ms.attendance_percentage, 0) < 75 ';
                } elseif ($status === 'high_late') {
                    $where .= ' AND COALESCE(ms.late_days, 0) >= 3 ';
                } elseif ($status === 'payroll_review') {
                    $where .= " AND (
                        ms.id IS NULL
                        OR COALESCE(ms.attendance_percentage, 0) < 85
                        OR COALESCE(ms.late_days, 0) >= 3
                        OR COALESCE(ms.absent_days, 0) >= 2
                        OR COALESCE(ms.status, 'not_calculated') = 'draft'
                    ) ";
                } elseif ($status === 'not_calculated') {
                    $where .= " AND (ms.id IS NULL OR COALESCE(ms.status, 'not_calculated') = 'not_calculated' OR ms.status = 'draft') ";
                } elseif (in_array($status, array('draft', 'calculated', 'locked'), true)) {
                    $where .= ' AND ms.status = ? ';
                    $params[] = $status;
                }
            }
        }

        return $where;
    }

    private function buildDailyEmployeeWhere(array $filters, array &$params, bool $includeSearch): string
    {
        $where = $this->buildActiveUserWhere($filters, $params);

        if ($this->positiveInt($filters['shift_id'] ?? null) > 0) {
            $where .= ' AND COALESCE(da.shift_id, usa.shift_id) = ? ';
            $params[] = $this->positiveInt($filters['shift_id']);
        }

        /*
         * Search and status are list-level filters. Stats call this helper with
         * $includeSearch=false so KPI cards continue to describe the selected
         * organizational population while the table can be narrowed independently.
         */
        if ($includeSearch) {
            $status = strtolower(trim((string) ($filters['status'] ?? '')));
            $status = str_replace(array('-', ' '), '_', $status);

            if ($status !== '') {
                if (in_array($status, array('pending', 'not_marked', 'unconfirmed'), true)) {
                    $where .= " AND (da.id IS NULL OR da.status IS NULL OR da.status = '' OR da.status IN ('pending', 'not_marked', 'unconfirmed')) ";
                } elseif (in_array($status, $this->attendanceStatuses, true)) {
                    $where .= ' AND da.status = ? ';
                    $params[] = $status;
                }
            }

            $search = $this->nullIfEmpty($filters['search'] ?? null);
            if ($search !== null) {
                $where .= ' AND (u.display_name LIKE ? OR u.employee_code LIKE ? OR u.mobile LIKE ? OR u.work_email LIKE ?) ';
                $keyword = '%' . $search . '%';
                $params[] = $keyword;
                $params[] = $keyword;
                $params[] = $keyword;
                $params[] = $keyword;
            }
        }

        return $where;
    }

    private function buildManualEmployeeWhere(array $filters, array &$params): string
    {
        $brandId = $this->requiredBrandId($filters);
        $date = $this->normalDate($filters['date'] ?? null, date('Y-m-d'));

        $where = "u.brand_id = ?
            AND (u.status IS NULL OR u.status = '' OR LOWER(u.status) NOT IN ('deleted', 'archived'))
            AND (u.joining_date IS NULL OR u.joining_date <= ?)
            AND (u.exit_date IS NULL OR u.exit_date >= ?)";
        $params[] = $brandId;
        $params[] = $date;
        $params[] = $date;

        if ($this->positiveInt($filters['branch_id'] ?? null) > 0) {
            $where .= ' AND u.branch_id = ? ';
            $params[] = $this->positiveInt($filters['branch_id']);
        }
        if ($this->positiveInt($filters['department_id'] ?? null) > 0) {
            $where .= ' AND u.department_id = ? ';
            $params[] = $this->positiveInt($filters['department_id']);
        }
        if ($this->positiveInt($filters['designation_id'] ?? null) > 0) {
            $where .= ' AND u.designation_id = ? ';
            $params[] = $this->positiveInt($filters['designation_id']);
        }
        if ($this->positiveInt($filters['shift_id'] ?? null) > 0) {
            $where .= ' AND COALESCE(da.shift_id, usa.shift_id) = ? ';
            $params[] = $this->positiveInt($filters['shift_id']);
        }

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '') {
            if ($status === 'not_marked') {
                $where .= ' AND da.id IS NULL ';
            } elseif ($status === 'existing') {
                $where .= ' AND da.id IS NOT NULL ';
            } elseif (in_array($status, $this->attendanceStatuses, true)) {
                $where .= ' AND da.status = ? ';
                $params[] = $status;
            }
        }

        $search = $this->nullIfEmpty($filters['search'] ?? null);
        if ($search !== null) {
            $where .= ' AND (u.display_name LIKE ? OR u.employee_code LIKE ? OR u.mobile LIKE ? OR u.work_email LIKE ?) ';
            $keyword = '%' . $search . '%';
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
            $params[] = $keyword;
        }

        return $where;
    }

    private function buildActiveUserWhere(array $filters, array &$params): string
    {
        $brandId = $this->requiredBrandId($filters);

        /*
         * Daily Attendance must start from the HRMS user/employee master table.
         * Do not start from attendance rows/views, otherwise pending staff are missed.
         *
         * Important: many installations assign app-access roles like HR/manager/admin
         * to employee records. A strict user_type IN ('employee','contractor') filter
         * can under-count real staff. We therefore include all non-deleted active
         * HRMS people for the selected brand and let Branch/Department/Designation
         * filters narrow the employee set.
         */
        $where = "u.brand_id = ? AND (u.status IS NULL OR u.status = '' OR LOWER(u.status) NOT IN ('deleted', 'archived', 'terminated', 'resigned'))";
        $params[] = $brandId;

        if ($this->positiveInt($filters['branch_id'] ?? null) > 0) {
            $where .= ' AND u.branch_id = ? ';
            $params[] = $this->positiveInt($filters['branch_id']);
        }

        if ($this->positiveInt($filters['department_id'] ?? null) > 0) {
            $where .= ' AND u.department_id = ? ';
            $params[] = $this->positiveInt($filters['department_id']);
        }

        if ($this->positiveInt($filters['designation_id'] ?? null) > 0) {
            $where .= ' AND u.designation_id = ? ';
            $params[] = $this->positiveInt($filters['designation_id']);
        }

        return $where;
    }

    private function buildAttendanceFilterWhere(array $filters, array &$params, string $attendanceAlias, string $userAlias): string
    {
        $where = '';

        if ($this->positiveInt($filters['branch_id'] ?? null) > 0) {
            $where .= " AND {$attendanceAlias}.branch_id = ? ";
            $params[] = $this->positiveInt($filters['branch_id']);
        }

        if ($this->positiveInt($filters['department_id'] ?? null) > 0) {
            $where .= " AND {$attendanceAlias}.department_id = ? ";
            $params[] = $this->positiveInt($filters['department_id']);
        }

        if ($this->positiveInt($filters['designation_id'] ?? null) > 0) {
            $where .= " AND {$attendanceAlias}.designation_id = ? ";
            $params[] = $this->positiveInt($filters['designation_id']);
        }

        if ($this->positiveInt($filters['shift_id'] ?? null) > 0) {
            $where .= " AND {$attendanceAlias}.shift_id = ? ";
            $params[] = $this->positiveInt($filters['shift_id']);
        }

        $search = $this->nullIfEmpty($filters['search'] ?? null);
        if ($search !== null) {
            $where .= " AND ({$userAlias}.display_name LIKE ? OR {$userAlias}.employee_code LIKE ?) ";
            $keyword = '%' . $search . '%';
            $params[] = $keyword;
            $params[] = $keyword;
        }

        return $where;
    }

    private function buildMonthlySummaryWhere(array $filters, array &$params): string
    {
        $where = '';

        if ($this->positiveInt($filters['branch_id'] ?? null) > 0) {
            $where .= ' AND branch_id = ? ';
            $params[] = $this->positiveInt($filters['branch_id']);
        }

        if ($this->positiveInt($filters['department_id'] ?? null) > 0) {
            $where .= ' AND department_id = ? ';
            $params[] = $this->positiveInt($filters['department_id']);
        }

        if ($this->positiveInt($filters['designation_id'] ?? null) > 0) {
            $where .= ' AND designation_id = ? ';
            $params[] = $this->positiveInt($filters['designation_id']);
        }

        $search = $this->nullIfEmpty($filters['search'] ?? null);
        if ($search !== null) {
            $where .= ' AND (display_name LIKE ? OR employee_code LIKE ?) ';
            $keyword = '%' . $search . '%';
            $params[] = $keyword;
            $params[] = $keyword;
        }

        return $where;
    }

    private function linkRequestToCorrection(int $brandId, int $requestId, int $correctionId): void
    {
        if ($brandId <= 0 || $requestId <= 0 || $correctionId <= 0) {
            return;
        }
        $this->executeStatement(
            "UPDATE hrms_requests
             SET linked_module = 'attendance_corrections', linked_record_id = ?, updated_at = ?
             WHERE id = ? AND brand_id = ? AND request_type = 'attendance_correction'",
            [$correctionId, $this->now(), $requestId, $brandId]
        );
    }

    private function syncRequestCenterFromCorrection(int $brandId, int $correctionId, string $status, int $actorUserId, string $note): void
    {
        $row = $this->fetchOne(
            "SELECT source_request_id FROM {$this->attendanceTable('corrections')}
             WHERE id = ? AND brand_id = ? LIMIT 1",
            [$correctionId, $brandId]
        );
        $requestId = (int) ($row['source_request_id'] ?? 0);
        if ($requestId <= 0) {
            return;
        }

        $this->executeStatement(
            "UPDATE hrms_requests
             SET status = ?, reviewed_by_user_id = ?, reviewed_at = ?, admin_note = ?,
                 linked_module = 'attendance_corrections', linked_record_id = ?, updated_at = ?
             WHERE id = ? AND brand_id = ? AND request_type = 'attendance_correction'",
            [
                $status,
                $actorUserId > 0 ? $actorUserId : null,
                $this->now(),
                $this->nullIfEmpty($note),
                $correctionId,
                $this->now(),
                $requestId,
                $brandId,
            ]
        );

        if (trim($note) !== '') {
            $this->insertRow('hrms_request_notes', [
                'request_id' => $requestId,
                'brand_id' => $brandId,
                'user_id' => $actorUserId > 0 ? $actorUserId : null,
                'note_type' => 'admin',
                'note_text' => trim($note),
                'created_at' => $this->now(),
            ]);
        }
    }

    private function buildCorrectionWhere(array $filters, array &$params, bool $includeSearch = true): string
    {
        $where = '';

        $status = $this->nullIfEmpty($filters['status'] ?? ($filters['correction_status'] ?? null));
        $view = strtolower(trim((string) ($filters['view'] ?? '')));
        $hasDirectTarget = $this->positiveInt($filters['correction_id'] ?? null) > 0
            || $this->positiveInt($filters['source_request_id'] ?? ($filters['request_id'] ?? null)) > 0;
        if ($status !== null && in_array($status, $this->correctionStatuses, true)) {
            $where .= ' AND c.status = ? ';
            $params[] = $status;
        } elseif (!$hasDirectTarget && $view === 'queue') {
            $where .= " AND c.status = 'pending' ";
        } elseif (!$hasDirectTarget && $view === 'history') {
            $where .= " AND c.status <> 'pending' ";
        }

        $correctionType = $this->nullIfEmpty($filters['correction_type'] ?? null);
        if ($correctionType !== null && in_array($correctionType, $this->correctionTypes, true)) {
            $where .= ' AND c.correction_type = ? ';
            $params[] = $correctionType;
        }

        if ($this->positiveInt($filters['branch_id'] ?? null) > 0) {
            $where .= ' AND c.branch_id = ? ';
            $params[] = $this->positiveInt($filters['branch_id']);
        }

        if ($this->positiveInt($filters['department_id'] ?? null) > 0) {
            $where .= ' AND u.department_id = ? ';
            $params[] = $this->positiveInt($filters['department_id']);
        }

        if ($this->positiveInt($filters['designation_id'] ?? null) > 0) {
            $where .= ' AND u.designation_id = ? ';
            $params[] = $this->positiveInt($filters['designation_id']);
        }

        if ($this->positiveInt($filters['source_request_id'] ?? ($filters['request_id'] ?? null)) > 0) {
            $where .= ' AND c.source_request_id = ? ';
            $params[] = $this->positiveInt($filters['source_request_id'] ?? $filters['request_id']);
        }

        if ($this->positiveInt($filters['correction_id'] ?? null) > 0) {
            $where .= ' AND c.id = ? ';
            $params[] = $this->positiveInt($filters['correction_id']);
        }

        if (!empty($filters['date_from'])) {
            $where .= ' AND c.attendance_date >= ? ';
            $params[] = $this->normalDate($filters['date_from'], date('Y-m-01'));
        }

        if (!empty($filters['date_to'])) {
            $where .= ' AND c.attendance_date <= ? ';
            $params[] = $this->normalDate($filters['date_to'], date('Y-m-d'));
        }

        if ($includeSearch) {
            $search = $this->nullIfEmpty($filters['search'] ?? null);
            if ($search !== null) {
                $where .= " AND (
                    u.display_name LIKE ?
                    OR u.employee_code LIKE ?
                    OR c.reason LIKE ?
                    OR EXISTS (
                        SELECT 1
                        FROM hrms_requests srq
                        WHERE srq.id = c.source_request_id
                          AND srq.brand_id = c.brand_id
                          AND srq.request_code LIKE ?
                    )
                ) ";
                $keyword = '%' . $search . '%';
                $params[] = $keyword;
                $params[] = $keyword;
                $params[] = $keyword;
                $params[] = $keyword;
            }
        }

        return $where;
    }

    private function calculateAttendanceMinutes(string $date, ?string $checkInAt, ?string $checkOutAt, array $shift, string $status): array
    {
        $workMinutes = 0;
        $lateMinutes = 0;
        $earlyLeaveMinutes = 0;
        $overtimeMinutes = 0;

        if ($checkInAt && $checkOutAt) {
            $in = strtotime($checkInAt);
            $out = strtotime($checkOutAt);

            if ($in && $out && $out > $in) {
                $workMinutes = (int) floor(($out - $in) / 60);
            }
        }

        if ($checkInAt && !empty($shift['start_time'])) {
            $grace = (int) ($shift['grace_minutes'] ?? 0);
            $scheduledIn = strtotime($date . ' ' . $shift['start_time']) + ($grace * 60);
            $actualIn = strtotime($checkInAt);

            if ($actualIn && $scheduledIn && $actualIn > $scheduledIn) {
                $lateMinutes = (int) floor(($actualIn - $scheduledIn) / 60);
            }
        }

        if ($checkOutAt && !empty($shift['end_time'])) {
            $scheduledOut = strtotime($date . ' ' . $shift['end_time']);
            $actualOut = strtotime($checkOutAt);

            if (!empty($shift['is_overnight']) && $scheduledOut && $actualOut && $scheduledOut < strtotime($date . ' 12:00:00')) {
                $scheduledOut = strtotime($date . ' ' . $shift['end_time'] . ' +1 day');
            }

            if ($actualOut && $scheduledOut) {
                if ($actualOut < $scheduledOut) {
                    $earlyLeaveMinutes = (int) floor(($scheduledOut - $actualOut) / 60);
                } elseif ($actualOut > $scheduledOut) {
                    $overtimeMinutes = (int) floor(($actualOut - $scheduledOut) / 60);
                }
            }
        }

        if (in_array($status, ['absent', 'on_leave', 'week_off', 'holiday'], true)) {
            $workMinutes = 0;
            $lateMinutes = 0;
            $earlyLeaveMinutes = 0;
            $overtimeMinutes = 0;
        }

        return [
            'work_minutes'        => $workMinutes,
            'late_minutes'        => $lateMinutes,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'overtime_minutes'    => $overtimeMinutes,
        ];
    }

    private function buildDateTime(string $date, $timeOrDateTime): ?string
    {
        $value = $this->nullIfEmpty($timeOrDateTime);
        if ($value === null) {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}/', $value)) {
            $timestamp = strtotime($value);
            return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
        }

        if (preg_match('/^\d{2}:\d{2}/', $value)) {
            $timestamp = strtotime($date . ' ' . $value);
            return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
        }

        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
    }

    private function normalDate($value, string $fallback): string
    {
        $value = $this->nullIfEmpty($value);
        $timestamp = $value !== null ? strtotime($value) : false;

        return $timestamp ? date('Y-m-d', $timestamp) : $fallback;
    }

    private function normalMonthStart($value): string
    {
        $value = $this->nullIfEmpty($value);
        $timestamp = $value !== null ? strtotime($value) : false;

        return $timestamp ? date('Y-m-01', $timestamp) : date('Y-m-01');
    }

    private function positiveInt($value): int
    {
        $value = (int) $value;
        return $value > 0 ? $value : 0;
    }

    private function requiredBrandId(array $data): int
    {
        $brandId = $this->positiveInt($data['brand_id'] ?? null);

        if ($brandId <= 0) {
            throw new RuntimeException('Brand ID is required for attendance operations.');
        }

        return $brandId;
    }

    private function allowedValue($value, array $allowed, string $fallback): string
    {
        $value = trim((string) $value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function percentage($part, $total): float
    {
        $part = (float) $part;
        $total = (float) $total;

        if ($total <= 0) {
            return 0.0;
        }

        return round(($part / $total) * 100, 2);
    }

    private function attendancePercentageTone(float $percentage): string
    {
        if ($percentage >= 90) {
            return 'excellent';
        }

        if ($percentage >= 80) {
            return 'good';
        }

        if ($percentage >= 70) {
            return 'average';
        }

        if ($percentage >= 60) {
            return 'warning';
        }

        return 'danger';
    }

    private function generateBatchCode(): string
    {
        return 'MAN-' . date('Ymd-His') . '-' . random_int(1000, 9999);
    }

    private function failResult(string $message, array $data = array()): array
    {
        $result = array(
            'success' => false,
            'message' => $message,
        );

        if (!empty($data)) {
            $result['data'] = $data;
        }

        return $result;
    }
}
