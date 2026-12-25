<?php

namespace App\Models\HRMS;

use RuntimeException;

/**
 * Employee self-service attendance with location and live-camera evidence.
 *
 * The logged-in HRMS user is resolved by the controller. This model never
 * accepts a target employee id from the browser as an authorization decision.
 * PHP 7.4 compatible.
 */
class HRMSSelfAttendanceModel extends HRMSBaseModel
{
    private const EVIDENCE_TABLE = 'hrms_location_attendance_events';
    private const DAILY_TABLE = 'hrms_daily_attendance';
    private const PUNCH_TABLE = 'hrms_attendance_punches';
    private const PROFILE_TABLE = 'hrms_employee_attendance_profiles';
    private const REQUEST_TABLE = 'hrms_requests';
    private const AUDIT_TABLE = 'hrms_audit_logs';

    public function getContext(int $brandId, int $userId, string $date = ''): array
    {
        $date = $this->normalizeDate($date);
        $base = array(
            'available' => false,
            'eligible' => false,
            'tables_ready' => false,
            'message' => '',
            'date' => $date,
            'mode' => '',
            'mode_label' => '',
            'profile' => array(),
            'wfh_request' => array(),
            'policy' => array(),
            'today' => array(
                'next_action' => '',
                'next_action_label' => '',
                'checked_in' => false,
                'checked_out' => false,
                'check_in_at' => '',
                'check_out_at' => '',
                'check_in_evidence_id' => 0,
                'check_out_evidence_id' => 0,
                'status' => '',
                'approval_status' => '',
                'evidence_status' => '',
            ),
        );

        if ($brandId <= 0 || $userId <= 0) {
            $base['message'] = 'Employee login context is unavailable.';
            return $base;
        }

        if (
            !$this->tableExists(self::EVIDENCE_TABLE)
            || !$this->tableExists(self::DAILY_TABLE)
            || !$this->tableExists(self::PUNCH_TABLE)
            || !$this->tableExists(self::AUDIT_TABLE)
        ) {
            $base['message'] = 'Location attendance is not installed for this HRMS environment.';
            return $base;
        }

        $base['tables_ready'] = true;

        $employee = $this->fetchOne(
            "SELECT id, brand_id, branch_id, department_id, designation_id, employee_code,
                    display_name, work_email, mobile, external_user_id, factor_user_id,
                    status, user_type, can_login
             FROM hrms_users
             WHERE id = ? AND brand_id = ?
             LIMIT 1",
            array($userId, $brandId)
        );

        if (empty($employee) || (string) ($employee['user_type'] ?? '') !== 'employee') {
            $base['message'] = 'A normal employee profile is required for self attendance.';
            return $base;
        }

        if ((string) ($employee['status'] ?? '') !== 'active') {
            $base['message'] = 'Self attendance is unavailable for an inactive employee profile.';
            return $base;
        }

        // Attendance eligibility is determined only by Attendance configuration
        // and approved WFH requests. Field Operations assignments/tracking are
        // intentionally not consulted here.
        $profile = $this->getActiveProfile($brandId, $userId, $date);
        $wfhRequest = $this->getWorkFromHomeRequest($brandId, $userId, $date);
        $profileConfig = is_array($profile['config'] ?? null) ? $profile['config'] : array();
        $profileType = strtolower(trim((string) ($profile['profile_type'] ?? '')));

        $isMobileProfile = in_array($profileType, array('field_work', 'field', 'mobile', 'out_of_office'), true);
        $isRemoteProfile = in_array($profileType, array('remote', 'work_from_home', 'wfh'), true);
        $isHybridProfile = in_array($profileType, array('hybrid', 'flexible'), true);
        $hasApprovedWfh = (string) ($wfhRequest['status'] ?? '') === 'approved';
        $allowRemoteWithoutRequest = !empty($profileConfig['allow_remote_without_request']);

        $mode = '';
        $approvalBasis = '';

        if ($hasApprovedWfh) {
            $mode = $isHybridProfile ? 'hybrid' : 'remote';
            $approvalBasis = 'approved_wfh_request';
        } elseif ($isMobileProfile) {
            $mode = 'field'; // Attendance-only mobile/field mode; no Field Operations dependency.
            $approvalBasis = 'attendance_profile';
        } elseif ($isRemoteProfile) {
            $mode = 'remote';
            $approvalBasis = 'attendance_profile';
        } elseif ($isHybridProfile && $allowRemoteWithoutRequest) {
            $mode = 'hybrid';
            $approvalBasis = 'attendance_profile';
        }

        $maxAccuracy = isset($profileConfig['maximum_accuracy_meters'])
            ? (float) $profileConfig['maximum_accuracy_meters']
            : 150.0;
        if ($maxAccuracy < 20 || $maxAccuracy > 1000) {
            $maxAccuracy = 150.0;
        }

        $photoRequired = !array_key_exists('live_photo_required', $profileConfig)
            || !empty($profileConfig['live_photo_required']);
        $checkInPhotoRequired = !array_key_exists('check_in_photo_required', $profileConfig)
            ? $photoRequired
            : !empty($profileConfig['check_in_photo_required']);
        $checkOutPhotoRequired = !array_key_exists('check_out_photo_required', $profileConfig)
            ? $photoRequired
            : !empty($profileConfig['check_out_photo_required']);
        $requiresManagerReview = !empty($profileConfig['requires_manager_review']);

        $policy = array(
            'location_required' => true,
            'live_photo_required' => $photoRequired,
            'check_in_photo_required' => $checkInPhotoRequired,
            'check_out_photo_required' => $checkOutPhotoRequired,
            'maximum_accuracy_meters' => $maxAccuracy,
            'camera_capture_only' => true,
            'requires_manager_review' => $requiresManagerReview,
            'approval_basis' => $approvalBasis,
        );

        $events = $this->getEventsForDay($brandId, $userId, $date);
        $checkInEvent = array();
        $checkOutEvent = array();
        foreach ($events as $event) {
            if ((string) ($event['action'] ?? '') === 'check_in' && empty($checkInEvent)) {
                $checkInEvent = $event;
            }
            if ((string) ($event['action'] ?? '') === 'check_out' && empty($checkOutEvent)) {
                $checkOutEvent = $event;
            }
        }

        $daily = $this->fetchOne(
            $this->buildDailyContextSelectSql(),
            array($brandId, $userId, $date)
        );

        $checkedIn = !empty($checkInEvent);
        $checkedOut = !empty($checkOutEvent);
        $nextAction = !$checkedIn ? 'check_in' : (!$checkedOut ? 'check_out' : 'completed');

        $base['available'] = true;
        $base['eligible'] = $mode !== '';
        $base['message'] = $this->eligibilityMessage($mode, $profileType, $wfhRequest);
        $base['mode'] = $mode;
        $base['mode_label'] = $this->modeLabel($mode);
        $base['employee'] = array(
            'id' => (int) ($employee['id'] ?? 0),
            'employee_code' => (string) ($employee['employee_code'] ?? ''),
            'display_name' => (string) ($employee['display_name'] ?? ''),
            'factor_user_id' => (int) ($employee['factor_user_id'] ?? 0),
        );
        $base['profile'] = $this->publicProfile($profile);
        $base['wfh_request'] = $this->publicWfhRequest($wfhRequest);
        $base['policy'] = $policy;
        $base['today'] = array(
            'next_action' => $nextAction,
            'next_action_label' => $nextAction === 'check_in'
                ? 'Check In'
                : ($nextAction === 'check_out' ? 'Check Out' : 'Attendance Completed'),
            'checked_in' => $checkedIn,
            'checked_out' => $checkedOut,
            'check_in_at' => (string) ($checkInEvent['captured_at_server'] ?? ($daily['check_in_at'] ?? '')),
            'check_out_at' => (string) ($checkOutEvent['captured_at_server'] ?? ($daily['check_out_at'] ?? '')),
            'check_in_evidence_id' => (int) ($checkInEvent['id'] ?? 0),
            'check_out_evidence_id' => (int) ($checkOutEvent['id'] ?? 0),
            'status' => (string) ($daily['status'] ?? ''),
            'approval_status' => (string) ($daily['approval_status'] ?? ''),
            'evidence_status' => (string) ($daily['evidence_status'] ?? ''),
        );

        return $base;
    }

    public function recordPunch(
        int $brandId,
        int $userId,
        array $input,
        array $photo,
        array $requestMeta = array()
    ): array {
        $action = strtolower(trim((string) ($input['action'] ?? '')));
        if (!in_array($action, array('check_in', 'check_out'), true)) {
            return array('success' => false, 'message' => 'Choose a valid attendance action.');
        }

        $date = date('Y-m-d');
        $context = $this->getContext($brandId, $userId, $date);
        if (empty($context['tables_ready'])) {
            return array('success' => false, 'message' => (string) ($context['message'] ?? 'Location attendance is not installed.'));
        }
        if (empty($context['eligible'])) {
            return array('success' => false, 'message' => (string) ($context['message'] ?? 'This attendance method is not assigned to your profile.'));
        }
        if ((string) ($context['today']['next_action'] ?? '') !== $action) {
            return array(
                'success' => false,
                'message' => (string) ($context['today']['next_action'] ?? '') === 'completed'
                    ? 'Today\'s GPS attendance is already complete.'
                    : 'Attendance state changed. Refresh My Profile and try again.',
            );
        }

        $latitude = $this->nullableFloat($input['latitude'] ?? null);
        $longitude = $this->nullableFloat($input['longitude'] ?? null);
        $accuracy = $this->nullableFloat($input['accuracy_meters'] ?? null);
        $locationError = $this->validateLocation(
            $latitude,
            $longitude,
            $accuracy,
            (float) ($context['policy']['maximum_accuracy_meters'] ?? 150)
        );
        if ($locationError !== '') {
            return array('success' => false, 'message' => $locationError);
        }

        $photoRequiredKey = $action === 'check_in' ? 'check_in_photo_required' : 'check_out_photo_required';
        if (!empty($context['policy'][$photoRequiredKey]) && empty($photo['path'])) {
            return array('success' => false, 'message' => 'A live camera photo is required for this attendance action.');
        }

        $employee = $this->fetchOne(
            "SELECT id, branch_id, department_id, designation_id
             FROM hrms_users
             WHERE id = ? AND brand_id = ? AND user_type = 'employee' AND status = 'active'
             LIMIT 1",
            array($userId, $brandId)
        );
        if (empty($employee)) {
            return array('success' => false, 'message' => 'Employee profile is unavailable.');
        }

        $serverTime = $this->now();
        $deviceTime = $this->normalizeDeviceDateTime($input['captured_at_device'] ?? '');
        $mode = (string) ($context['mode'] ?? '');
        $profileId = (int) ($context['profile']['id'] ?? 0);
        $wfhRequestId = (int) ($context['wfh_request']['id'] ?? 0);
        $ipAddress = trim((string) ($requestMeta['ip_address'] ?? ''));
        $userAgent = trim((string) ($requestMeta['user_agent'] ?? ''));
        $deviceId = trim((string) ($input['device_id'] ?? ''));
        $photoHash = trim((string) ($photo['sha256'] ?? ''));
        $nonce = bin2hex(random_bytes(16));
        $evidenceHash = hash('sha256', implode('|', array(
            $brandId,
            $userId,
            $date,
            $action,
            $serverTime,
            number_format((float) $latitude, 7, '.', ''),
            number_format((float) $longitude, 7, '.', ''),
            number_format((float) $accuracy, 2, '.', ''),
            $photoHash,
            $nonce,
        )));

        $this->db->begin_transaction();

        /*
         * Names the write that failed so the browser diagnostic can point at a
         * stage. Fixed vocabulary only; never carries data or exception text.
         */
        $stage = 'daily-write';

        try {
            $existingEvents = $this->fetchAll(
                "SELECT id, action, captured_at_server
                 FROM " . self::EVIDENCE_TABLE . "
                 WHERE brand_id = ? AND user_id = ? AND attendance_date = ?
                 FOR UPDATE",
                array($brandId, $userId, $date)
            );

            foreach ($existingEvents as $existingEvent) {
                if ((string) ($existingEvent['action'] ?? '') === $action) {
                    throw new RuntimeException(
                        $action === 'check_in'
                            ? 'You are already checked in for today.'
                            : 'You are already checked out for today.'
                    );
                }
            }

            if ($action === 'check_out' && !$this->hasAction($existingEvents, 'check_in')) {
                throw new RuntimeException('A successful GPS check-in is required before checkout.');
            }

            $daily = $this->fetchOne(
                "SELECT *
                 FROM " . self::DAILY_TABLE . "
                 WHERE brand_id = ? AND user_id = ? AND attendance_date = ?
                 LIMIT 1
                 FOR UPDATE",
                array($brandId, $userId, $date)
            );

            $dailyId = $this->saveDailyAttendance(
                $brandId,
                $userId,
                $date,
                $employee,
                $context,
                $daily,
                $action,
                $serverTime
            );
            if ($dailyId <= 0) {
                throw new RuntimeException('Unable to update today\'s attendance record.');
            }

            $stage = 'event-write';
            $eventId = $this->insertRow(self::EVIDENCE_TABLE, array(
                'brand_id' => $brandId,
                'branch_id' => !empty($employee['branch_id']) ? (int) $employee['branch_id'] : null,
                'user_id' => $userId,
                'daily_attendance_id' => $dailyId,
                'attendance_profile_id' => $profileId > 0 ? $profileId : null,
                'attendance_date' => $date,
                'action' => $action,
                'attendance_mode' => $mode,
                'captured_at_server' => $serverTime,
                'captured_at_device' => $deviceTime,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'accuracy_meters' => $accuracy,
                'location_source' => 'browser_gps',
                'live_photo_path' => (string) ($photo['path'] ?? ''),
                'live_photo_original_name' => (string) ($photo['original_name'] ?? ''),
                'live_photo_mime' => (string) ($photo['mime_type'] ?? ''),
                'live_photo_size' => (int) ($photo['size_bytes'] ?? 0),
                'live_photo_sha256' => $photoHash,
                'evidence_hash' => $evidenceHash,
                'proof_status' => !empty($context['policy']['requires_manager_review']) ? 'pending_review' : 'captured',
                'wfh_request_id' => $wfhRequestId > 0 ? $wfhRequestId : null,
                'field_assignment_id' => null,
                'tracking_session_id' => null,
                'device_id' => $deviceId !== '' ? substr($deviceId, 0, 120) : null,
                'ip_address' => $ipAddress !== '' ? substr($ipAddress, 0, 60) : null,
                'user_agent' => $userAgent !== '' ? substr($userAgent, 0, 1000) : null,
                'payload_json' => json_encode(array(
                    'approval_basis' => (string) ($context['policy']['approval_basis'] ?? ''),
                    'profile_type' => (string) ($context['profile']['profile_type'] ?? ''),
                    'server_time_authoritative' => true,
                    'nonce' => $nonce,
                ), JSON_UNESCAPED_SLASHES),
                'created_at' => $serverTime,
            ));

            if ($eventId <= 0) {
                throw new RuntimeException('Unable to save GPS/photo evidence.');
            }

            $stage = 'punch-write';
            $punchId = $this->insertRow(self::PUNCH_TABLE, array(
                'brand_id' => $brandId,
                'branch_id' => !empty($employee['branch_id']) ? (int) $employee['branch_id'] : null,
                'daily_attendance_id' => $dailyId,
                'user_id' => $userId,
                'shift_id' => !empty($daily['shift_id']) ? (int) $daily['shift_id'] : null,
                'attendance_location_id' => null,
                'punch_type' => $action,
                'punch_time' => $serverTime,
                'punch_source' => 'mobile_gps',
                'biometric_code' => null,
                'device_identifier' => $deviceId !== '' ? substr($deviceId, 0, 120) : null,
                'external_punch_id' => 'SELF-GPS-' . $eventId . '-' . strtoupper($action),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'ip_address' => $ipAddress !== '' ? substr($ipAddress, 0, 60) : null,
                'remarks' => 'Live-camera and GPS attendance evidence #' . $eventId . '.',
                'created_by_user_id' => $userId,
                'created_at' => $serverTime,
            ));

            if ($punchId <= 0) {
                throw new RuntimeException('Unable to save the attendance punch. Confirm the database patch was applied.');
            }

            $auditId = $this->insertRow(self::AUDIT_TABLE, array(
                'brand_id' => $brandId,
                'branch_id' => !empty($employee['branch_id']) ? (int) $employee['branch_id'] : null,
                'user_id' => $userId,
                'action_key' => 'attendance.self.' . $action,
                'module_key' => 'attendance',
                'record_table' => self::EVIDENCE_TABLE,
                'record_id' => $eventId,
                'old_data' => null,
                'new_data' => json_encode(array(
                    'daily_attendance_id' => $dailyId,
                    'attendance_mode' => $mode,
                    'evidence_hash' => $evidenceHash,
                    'photo_sha256' => $photoHash,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'accuracy_meters' => $accuracy,
                ), JSON_UNESCAPED_SLASHES),
                'ip_address' => $ipAddress !== '' ? substr($ipAddress, 0, 60) : null,
                'user_agent' => $userAgent !== '' ? substr($userAgent, 0, 1000) : null,
                'created_at' => $serverTime,
            ));
            if ($auditId <= 0) {
                throw new RuntimeException('Unable to save the attendance audit record.');
            }

            $stage = 'commit';
            $this->db->commit();

            /*
             * Keep Monthly Attendance in sync with Field/WFH self attendance.
             * Daily status can be work_from_home; previously Self Attendance
             * committed the daily row but did not refresh hrms_monthly_summaries.
             * Monthly synchronization is deliberately post-commit and fail-soft
             * so a summary problem can never undo a valid GPS/photo punch.
             */
            try {
                $monthlyAttendance = new HRMSAttendanceModel();
                $monthlyAttendance->recalculateMonthlySummaryForUser(
                    $brandId,
                    $userId,
                    $date,
                    $userId
                );
            } catch (\Throwable $monthlyError) {
                log_message(
                    'error',
                    'HRMS Self Attendance monthly summary sync failed: '
                    . $monthlyError->getMessage()
                );
            }

            return array(
                'success' => true,
                'message' => $action === 'check_in'
                    ? 'Checked in with GPS and live photo evidence.'
                    : 'Checked out with GPS and live photo evidence.',
                'data' => array(
                    'event_id' => $eventId,
                    'daily_attendance_id' => $dailyId,
                    'action' => $action,
                    'captured_at' => $serverTime,
                    'evidence_hash' => $evidenceHash,
                    'context' => $this->getContext($brandId, $userId, $date),
                ),
            );
        } catch (\Throwable $e) {
            $this->db->rollback();

            return $this->buildRecordPunchFailure($e, $stage);
        }
    }

    public function getEvidenceRecord(int $brandId, int $eventId): array
    {
        if ($brandId <= 0 || $eventId <= 0 || !$this->tableExists(self::EVIDENCE_TABLE)) {
            return array();
        }

        return $this->fetchOne(
            "SELECT e.*, u.department_id, u.display_name, u.employee_code,
                    ja.reports_to_user_id AS reporting_manager_user_id
             FROM " . self::EVIDENCE_TABLE . " e
             INNER JOIN hrms_users u
               ON u.id = e.user_id
              AND u.brand_id = e.brand_id
             LEFT JOIN hrms_employee_job_assignments ja
               ON ja.id = (
                    SELECT ja2.id
                    FROM hrms_employee_job_assignments ja2
                    WHERE ja2.brand_id = e.brand_id
                      AND ja2.user_id = e.user_id
                      AND ja2.status = 'active'
                      AND ja2.effective_from <= e.attendance_date
                      AND (ja2.effective_to IS NULL OR ja2.effective_to >= e.attendance_date)
                    ORDER BY ja2.effective_from DESC, ja2.id DESC
                    LIMIT 1
               )
             WHERE e.id = ? AND e.brand_id = ?
             LIMIT 1",
            array($eventId, $brandId)
        );
    }

    private function saveDailyAttendance(
        int $brandId,
        int $userId,
        string $date,
        array $employee,
        array $context,
        array $daily,
        string $action,
        string $serverTime
    ): int {
        if (!empty($daily)) {
            $source = (string) ($daily['source'] ?? '');
            $status = (string) ($daily['status'] ?? '');
            $protected = (string) ($daily['approval_status'] ?? '') === 'locked'
                || (int) ($daily['is_manual'] ?? 0) === 1
                || (int) ($daily['is_correction_applied'] ?? 0) === 1
                || in_array($source, array('manual', 'correction'), true)
                || in_array($status, array('on_leave', 'holiday', 'week_off'), true);

            if ($protected) {
                throw new RuntimeException('Today\'s attendance is protected by leave, calendar, manual correction, or payroll lock.');
            }
        }

        $mode = (string) ($context['mode'] ?? '');
        $requiresManagerReview = !empty($context['policy']['requires_manager_review']);
        $attendanceStatus = in_array($mode, array('remote', 'hybrid'), true) ? 'work_from_home' : 'present';
        $approvalStatus = 'draft';
        $evidenceStatus = $requiresManagerReview ? 'pending_review' : 'captured';
        $sourceKey = $mode === 'field'
            ? 'mobile_gps_attendance'
            : ($mode === 'hybrid' ? 'mobile_gps_hybrid' : 'mobile_gps_remote');
        $note = $mode === 'field'
            ? 'Mobile attendance captured with GPS and live photo.'
            : 'Remote attendance captured with GPS and live photo.';
        if ($requiresManagerReview) {
            $note .= ' Attendance policy requires manager review.';
        }

        $checkInAt = (string) ($daily['check_in_at'] ?? '');
        $checkOutAt = (string) ($daily['check_out_at'] ?? '');

        if ($action === 'check_in') {
            if ($checkInAt !== '') {
                throw new RuntimeException('A check-in already exists for today.');
            }
            $checkInAt = $serverTime;
        } else {
            if ($checkInAt === '') {
                throw new RuntimeException('A check-in is required before checkout.');
            }
            if ($checkOutAt !== '') {
                throw new RuntimeException('A checkout already exists for today.');
            }
            $checkOutAt = $serverTime;
            if (!$requiresManagerReview) {
                $approvalStatus = 'confirmed';
                $evidenceStatus = 'verified';
            }
        }

        $workMinutes = 0;
        if ($checkInAt !== '' && $checkOutAt !== '') {
            $startTime = strtotime($checkInAt);
            $endTime = strtotime($checkOutAt);
            if ($startTime !== false && $endTime !== false && $endTime >= $startTime) {
                $workMinutes = (int) floor(($endTime - $startTime) / 60);
            }
        }

        $breakdown = array(
            'resolver' => 'self_location_attendance',
            'mode' => $mode,
            'approval_basis' => (string) ($context['policy']['approval_basis'] ?? ''),
            'location_required' => true,
            'live_photo_required' => true,
            'server_time_authoritative' => true,
            'requires_manager_review' => $requiresManagerReview,
            'wfh_request_id' => (int) ($context['wfh_request']['id'] ?? 0),
        );

        $payload = array(
            'branch_id' => !empty($employee['branch_id']) ? (int) $employee['branch_id'] : null,
            'department_id' => !empty($employee['department_id']) ? (int) $employee['department_id'] : null,
            'designation_id' => !empty($employee['designation_id']) ? (int) $employee['designation_id'] : null,
            'attendance_profile_id' => !empty($context['profile']['id']) ? (int) $context['profile']['id'] : null,
            'check_in_at' => $checkInAt !== '' ? $checkInAt : null,
            'check_out_at' => $checkOutAt !== '' ? $checkOutAt : null,
            'work_minutes' => $workMinutes,
            'status' => $attendanceStatus,
            'approval_status' => $approvalStatus,
            'source' => 'system',
            'attendance_source_key' => $sourceKey,
            'evidence_status' => $evidenceStatus,
            'evidence_resolved_at' => $action === 'check_out' && !$requiresManagerReview ? $serverTime : null,
            'evidence_resolved_by_user_id' => $action === 'check_out' && !$requiresManagerReview ? $userId : null,
            'is_manual' => 0,
            'is_correction_applied' => 0,
            'calculation_breakdown_json' => json_encode($breakdown, JSON_UNESCAPED_SLASHES),
            'notes' => $note,
            'updated_by_user_id' => $userId,
            'updated_at' => $serverTime,
        );
        $payload = $this->filterDailyAttendancePayload($payload);

        if (!empty($daily['id'])) {
            $dailyId = (int) $daily['id'];
            if (!$this->updateRows(self::DAILY_TABLE, $payload, array('id' => $dailyId, 'brand_id' => $brandId))) {
                return 0;
            }
            return $dailyId;
        }

        $payload = array_merge(array(
            'brand_id' => $brandId,
            'user_id' => $userId,
            'attendance_date' => $date,
            'late_minutes' => 0,
            'early_leave_minutes' => 0,
            'overtime_minutes' => 0,
            'created_by_user_id' => $userId,
            'created_at' => $serverTime,
        ), $payload);

        return $this->insertRow(self::DAILY_TABLE, $payload);
    }

    private function getActiveProfile(int $brandId, int $userId, string $date): array
    {
        if (!$this->tableExists(self::PROFILE_TABLE)) {
            return array();
        }

        $profile = $this->fetchOne(
            "SELECT *
             FROM " . self::PROFILE_TABLE . "
             WHERE brand_id = ? AND user_id = ? AND status = 'active'
               AND effective_from <= ?
               AND (effective_to IS NULL OR effective_to >= ?)
             ORDER BY effective_from DESC, id DESC
             LIMIT 1",
            array($brandId, $userId, $date, $date)
        );

        if (!empty($profile)) {
            $decoded = json_decode((string) ($profile['config_json'] ?? '{}'), true);
            $profile['config'] = is_array($decoded) ? $decoded : array();
        }

        return $profile;
    }

    private function getWorkFromHomeRequest(int $brandId, int $userId, string $date): array
    {
        if (!$this->tableExists(self::REQUEST_TABLE)) {
            return array();
        }

        return $this->fetchOne(
            "SELECT id, request_code, title, from_date, to_date, status, reviewed_at, admin_note, request_payload
             FROM " . self::REQUEST_TABLE . "
             WHERE brand_id = ? AND user_id = ? AND request_type = 'work_from_home'
               AND from_date <= ?
               AND COALESCE(to_date, from_date) >= ?
             ORDER BY FIELD(status, 'approved','pending','rejected','cancelled'), id DESC
             LIMIT 1",
            array($brandId, $userId, $date, $date)
        );
    }

    private function getEventsForDay(int $brandId, int $userId, string $date): array
    {
        return $this->fetchAll(
            "SELECT id, action, attendance_mode, captured_at_server, captured_at_device,
                    latitude, longitude, accuracy_meters, proof_status, evidence_hash
             FROM " . self::EVIDENCE_TABLE . "
             WHERE brand_id = ? AND user_id = ? AND attendance_date = ?
             ORDER BY id ASC",
            array($brandId, $userId, $date)
        );
    }

    private function publicProfile(array $profile): array
    {
        if (empty($profile)) {
            return array();
        }
        return array(
            'id' => (int) ($profile['id'] ?? 0),
            'profile_code' => (string) ($profile['profile_code'] ?? ''),
            'profile_name' => (string) ($profile['profile_name'] ?? ''),
            'profile_type' => (string) ($profile['profile_type'] ?? ''),
            'calculation_mode' => (string) ($profile['calculation_mode'] ?? ''),
            'effective_from' => (string) ($profile['effective_from'] ?? ''),
            'effective_to' => (string) ($profile['effective_to'] ?? ''),
        );
    }

    private function publicWfhRequest(array $request): array
    {
        if (empty($request)) {
            return array();
        }
        return array(
            'id' => (int) ($request['id'] ?? 0),
            'request_code' => (string) ($request['request_code'] ?? ''),
            'title' => (string) ($request['title'] ?? ''),
            'from_date' => (string) ($request['from_date'] ?? ''),
            'to_date' => (string) ($request['to_date'] ?? ''),
            'status' => (string) ($request['status'] ?? ''),
        );
    }

    private function eligibilityMessage(string $mode, string $profileType, array $wfhRequest): string
    {
        if ($mode === 'field') {
            return 'Mobile attendance is enabled by your Attendance profile. GPS and a live photo are required.';
        }
        if ($mode === 'remote' || $mode === 'hybrid') {
            return 'Remote attendance is enabled. GPS and a live photo are required.';
        }
        if ((string) ($wfhRequest['status'] ?? '') === 'pending') {
            return 'Your WFH request is waiting for approval. Attendance becomes available after approval.';
        }
        if (in_array($profileType, array('regular', 'office'), true)) {
            return 'Use the attendance method assigned to your office profile.';
        }
        return 'GPS attendance is available only when your Attendance profile allows mobile/remote attendance or today has approved WFH.';
    }

    private function modeLabel(string $mode): string
    {
        if ($mode === 'field') {
            return 'Mobile / Field Attendance';
        }
        if ($mode === 'remote') {
            return 'Work From Home';
        }
        if ($mode === 'hybrid') {
            return 'Hybrid / Remote Day';
        }
        return '';
    }

    private function validateLocation(?float $latitude, ?float $longitude, ?float $accuracy, float $maxAccuracy): string
    {
        if ($latitude === null || $longitude === null || $accuracy === null) {
            return 'GPS coordinates and accuracy are required.';
        }
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return 'The captured GPS coordinates are invalid.';
        }
        if ($latitude == 0.0 && $longitude == 0.0) {
            return 'Zero GPS coordinates are not accepted.';
        }
        if ($accuracy <= 0) {
            return 'GPS accuracy was not reported by this device.';
        }
        if ($accuracy > $maxAccuracy) {
            return 'Location accuracy is too weak (' . round($accuracy) . ' m). Move near a window or enable precise location and retry.';
        }
        return '';
    }

    private function nullableFloat($value): ?float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        return (float) $value;
    }

    private function normalizeDate(string $date): string
    {
        $date = trim($date);
        $timestamp = $date !== '' ? strtotime($date) : false;
        return $timestamp !== false ? date('Y-m-d', $timestamp) : date('Y-m-d');
    }

    private function normalizeDeviceDateTime($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $timestamp = strtotime($value);
        if ($timestamp === false || abs(time() - $timestamp) > 86400) {
            return null;
        }
        return date('Y-m-d H:i:s', $timestamp);
    }

    private function hasAction(array $events, string $action): bool
    {
        foreach ($events as $event) {
            if ((string) ($event['action'] ?? '') === $action) {
                return true;
            }
        }
        return false;
    }

    private function tableExists(string $table): bool
    {
        static $cache = array();
        if (array_key_exists($table, $cache)) {
            return $cache[$table];
        }

        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total
             FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?',
            array($table)
        );
        $cache[$table] = (int) ($row['total'] ?? 0) > 0;
        return $cache[$table];
    }

    private function dailyAttendanceColumnExists(string $columnName): bool
    {
        static $cache = array();
        if (array_key_exists($columnName, $cache)) {
            return $cache[$columnName];
        }

        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = ?
               AND column_name = ?',
            array(self::DAILY_TABLE, $columnName)
        );
        $cache[$columnName] = (int) ($row['total'] ?? 0) > 0;

        return $cache[$columnName];
    }

    private function filterDailyAttendancePayload(array $payload): array
    {
        $optionalColumns = array(
            'attendance_profile_id',
            'attendance_source_key',
            'evidence_status',
            'evidence_resolved_at',
            'evidence_resolved_by_user_id',
            'calculation_breakdown_json',
            'updated_by_user_id',
        );

        foreach ($optionalColumns as $column) {
            if (!array_key_exists($column, $payload)) {
                continue;
            }
            if (!$this->dailyAttendanceColumnExists($column)) {
                unset($payload[$column]);
            }
        }

        return $payload;
    }

    private function buildDailyContextSelectSql(): string
    {
        $sourceKeySelect = $this->dailyAttendanceColumnExists('attendance_source_key')
            ? 'attendance_source_key'
            : "'' AS attendance_source_key";
        $evidenceStatusSelect = $this->dailyAttendanceColumnExists('evidence_status')
            ? 'evidence_status'
            : "'' AS evidence_status";

        return "SELECT id, attendance_date, check_in_at, check_out_at, status, approval_status,
                       {$sourceKeySelect}, {$evidenceStatusSelect}, notes
                FROM " . self::DAILY_TABLE . "
                WHERE brand_id = ? AND user_id = ? AND attendance_date = ?
                LIMIT 1";
    }

    private function buildRecordPunchFailure(\Throwable $e, string $stage = 'daily-write'): array
    {
        $rawMessage = trim($e->getMessage());
        log_message(
            'error',
            'HRMS self attendance failed at stage=' . $stage . ': ' . $rawMessage
            . ' in ' . $e->getFile() . ':' . $e->getLine()
        );

        if ($e instanceof RuntimeException && $this->isSafeAttendanceUserMessage($rawMessage)) {
            return array(
                'success' => false,
                'message' => $rawMessage,
                'error_kind' => 'validation',
                'stage' => $stage,
            );
        }

        return array(
            'success' => false,
            'message' => 'Attendance evidence could not be saved. Please contact HR/admin.',
            'error_kind' => 'internal',
            'stage' => $stage,
        );
    }

    private function isSafeAttendanceUserMessage(string $message): bool
    {
        if ($message === '') {
            return false;
        }

        $unsafePatterns = array(
            '/SQLSTATE/i',
            '/\b(INSERT|UPDATE|DELETE|SELECT)\s+/i',
            '/Unknown column/i',
            "/Table '.*' doesn't exist/i",
            '/mysqli_/i',
            '/\bPDO\b/i',
            '/stack trace/i',
            '/\.php on line \d+/i',
            '/\/var\/www\//i',
            '/C:\\\\Program Files/i',
        );

        foreach ($unsafePatterns as $pattern) {
            if (preg_match($pattern, $message)) {
                return false;
            }
        }

        return true;
    }
}
