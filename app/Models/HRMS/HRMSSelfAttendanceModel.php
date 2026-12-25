<?php

namespace App\Models\HRMS;

use RuntimeException;
use App\Services\HRMS\Attendance\SelfAttendanceSessionState;

/**
 * Employee self-service attendance with mandatory face recognition + GPS.
 *
 * The logged-in HRMS user is resolved by the controller. This model never
 * accepts a target employee id from the browser as an authorization decision.
 * Face match is verified server-side against the employee's enrollment.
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

    public function getContext($brandId, int $userId, string $date = ''): array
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

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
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
                    display_name, work_email, mobile, factor_user_id,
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

        if ($date === date('Y-m-d')) {
            $date = $this->resolveSessionDate($brandId, $userId, $date);
            $base['date'] = $date;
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
        } elseif ((string) ($employee['status'] ?? '') === 'active') {
            $mode = 'office';
            $approvalBasis = 'self_service';
        }

        $requiresManagerReview = !empty($profileConfig['requires_manager_review']);
        $policy = array_merge(
            \App\Services\HRMS\Attendance\SelfAttendanceEvidencePolicy::resolve($profileConfig),
            array('requires_manager_review' => $requiresManagerReview, 'approval_basis' => $approvalBasis)
        );

        $faceMeta = array('face_enrolled' => false, 'enrollment_status' => 'unavailable');
        try {
            $faceMeta = (new \App\Services\HRMS\Attendance\AttendanceFaceEnrollment())
                ->metadata((string) $brandId, $userId);
        } catch (\Throwable $faceError) {
            log_message('error', 'Self attendance face metadata failed: ' . $faceError->getMessage());
        }

        $events = $this->getEventsForDay($brandId, $userId, $date);
        $multi = $this->multiSessionEnabled($profileConfig, $events);
        $session = SelfAttendanceSessionState::analyze($events);
        $policy['multiple_sessions'] = $multi;
        $checkInEvent = array();
        $checkOutEvent = array();
        foreach ($events as $event) {
            if ((string) ($event['action'] ?? '') === 'check_in' && empty($checkInEvent)) {
                $checkInEvent = $event;
            }
            if ((string) ($event['action'] ?? '') === 'check_out') {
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

        if ($multi) {
            $nextAction = $session['next_action'];
            if (!$this->sessionSchemaReady()) { $nextAction = 'review'; }
            if ($session['open']) { $checkedOut = false; }
        }
        $base['available'] = true;
        $base['eligible'] = $mode !== '';
        $base['message'] = $nextAction === 'review' ? 'Multiple-session attendance requires a database upgrade or HR review.' : $this->eligibilityMessage($mode, $profileType, $wfhRequest);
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
        $base['face'] = array(
            'face_enrolled' => !empty($faceMeta['face_enrolled']),
            'enrollment_status' => (string) ($faceMeta['enrollment_status'] ?? 'not_enrolled'),
            'required' => !empty($policy['face_required']),
        );
        if (!empty($policy['face_required']) && empty($faceMeta['face_enrolled']) && $base['eligible']) {
            $base['message'] = 'Face enrollment is required before self attendance. Contact HR to enroll your face.';
        }
        $base['today'] = array(
            'next_action' => $nextAction,
            'next_action_label' => $nextAction === 'check_in'
                ? ($multi && $session['completed_sessions'] > 0 ? 'Check In Again' : 'Check In')
                : ($nextAction === 'check_out' ? 'Check Out' : ($nextAction === 'review' ? 'Review required' : 'Attendance Completed')),
            'checked_in' => $checkedIn,
            'checked_out' => $checkedOut,
            'check_in_at' => (string) ($checkInEvent['captured_at_server'] ?? ($daily['check_in_at'] ?? '')),
            'check_out_at' => (string) ($checkOutEvent['captured_at_server'] ?? ($daily['check_out_at'] ?? '')),
            'check_in_evidence_id' => (int) ($checkInEvent['id'] ?? 0),
            'check_out_evidence_id' => (int) ($checkOutEvent['id'] ?? 0),
            'work_minutes' => (int) ($daily['work_minutes'] ?? 0),
            'completed_sessions' => $multi ? $session['completed_sessions'] : ($checkedOut ? 1 : 0),
            'last_event_id' => $session['last_event_id'],
            'session_open' => $session['open'],
            'break_minutes' => $multi ? $session['break_minutes'] : null,
            'punches' => $this->publicPunches($events),
            'status' => (string) ($daily['status'] ?? ''),
            'approval_status' => (string) ($daily['approval_status'] ?? ''),
            'evidence_status' => (string) ($daily['evidence_status'] ?? ''),
        );

        return $base;
    }

    public function recordPunch(
        $brandId,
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
        $date = (string) $context['date'];
        $multi = !empty($context['policy']['multiple_sessions']);
        if ($multi && !$this->sessionSchemaReady()) { return array('success'=>false,'message'=>'Multiple sessions require the Update 2B database migration.'); }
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
        $locationRequired = !empty($context['policy']['location_required']);
        $locationSource = 'browser_gps';
        if ($locationRequired) {
            $locationError = $this->validateLocation(
                $latitude,
                $longitude,
                $accuracy,
                (float) ($context['policy']['maximum_accuracy_meters'] ?? 150)
            );
            if ($locationError !== '') {
                return array('success' => false, 'message' => $locationError);
            }
        } else {
            $latitude = 0.0;
            $longitude = 0.0;
            $accuracy = 0.0;
            $locationSource = 'not_captured';
        }

        $photoRequiredKey = $action === 'check_in' ? 'check_in_photo_required' : 'check_out_photo_required';
        if (!empty($context['policy'][$photoRequiredKey]) && empty($photo['path'])) {
            return array('success' => false, 'message' => 'A live camera photo is required for this attendance action.');
        }

        $faceMatched = false;
        if (!empty($context['policy']['face_required'])) {
            $descriptor = $input['face_descriptor'] ?? null;
            if (!is_array($descriptor) || count($descriptor) < 128) {
                return array('success' => false, 'message' => 'Face recognition is required. Capture your face clearly and try again.');
            }
            try {
                $faceMatched = (new \App\Services\HRMS\Attendance\AttendanceFaceTestService())
                    ->verifyEmployee((string) $brandId, $userId, $descriptor);
            } catch (\DomainException $faceError) {
                return array('success' => false, 'message' => $faceError->getMessage());
            } catch (\Throwable $faceError) {
                log_message('error', 'Self attendance face verify failed: ' . $faceError->getMessage());
                return array('success' => false, 'message' => 'Unable to verify your face right now. Try again or contact HR.', 'error_kind' => 'internal');
            }
            if (!$faceMatched) {
                return array('success' => false, 'message' => 'Face was not recognized. Look straight at the camera and try again.');
            }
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

        if (!$this->db->begin_transaction()) { return array('success'=>false,'message'=>'Unable to start attendance transaction.'); }

        /*
         * Names the write that failed so the browser diagnostic can point at a
         * stage. Fixed vocabulary only; never carries data or exception text.
         */
        $stage = 'daily-write';

        try {
            // Serialize even the first punch, when no daily or event row exists.
            $this->setLastSqlError('');
            $lockedEmployee = $this->fetchOne("SELECT id FROM hrms_users WHERE brand_id = ? AND id = ? AND status = 'active' FOR UPDATE", array($brandId,$userId));
            if (empty($lockedEmployee['id']) || $this->lastSqlError() !== '') { throw new RuntimeException('Employee attendance is unavailable.'); }
            $fresh = $this->getContext($brandId,$userId,date('Y-m-d'));
            if (empty($fresh['eligible']) || $fresh['date'] !== $date || $fresh['mode'] !== $mode || (int) ($fresh['profile']['id'] ?? 0) !== $profileId || (int) ($fresh['wfh_request']['id'] ?? 0) !== $wfhRequestId || $fresh['policy'] !== $context['policy'] || ($fresh['today']['next_action'] ?? '') !== $action) {
                throw new RuntimeException('Attendance state changed. Refresh and try again.');
            }
            $this->setLastSqlError('');
            $existingEvents = $this->fetchAll(
                "SELECT id, action, captured_at_server, payload_json, proof_status FROM " . self::EVIDENCE_TABLE . " WHERE brand_id = ? AND user_id = ? AND attendance_date = ? ORDER BY id FOR UPDATE",
                array($brandId, $userId, $date)
            );
            if ($this->lastSqlError() !== '') { throw new RuntimeException('Unable to read attendance events.'); }
            $session = null;
            if ($multi) {
                $expected = filter_var($input['expected_last_event_id'] ?? null, FILTER_VALIDATE_INT, array('options'=>array('min_range'=>0)));
                if ($expected === false || !isset($input['expected_last_event_id']) || (string) ($input['expected_attendance_date'] ?? '') !== $date) { throw new RuntimeException('Refresh attendance before recording a new session.'); }
                $session = SelfAttendanceSessionState::append($existingEvents,$action,$serverTime,(int)$expected);
                if ($session['first_in'] !== '' && strtotime($serverTime) - strtotime($session['first_in']) > 16*3600) { throw new RuntimeException('Attendance exceeds the session window. Contact HR for review.'); }
            } else {
                foreach ($existingEvents as $existingEvent) {
                    if ((string) ($existingEvent['action'] ?? '') === $action) { throw new RuntimeException('This attendance action is already recorded for today.'); }
                }
                if ($action === 'check_out' && !$this->hasAction($existingEvents, 'check_in')) { throw new RuntimeException('A successful GPS check-in is required before checkout.'); }
            }

            $daily = $this->fetchOne(
                "SELECT *
                 FROM " . self::DAILY_TABLE . "
                 WHERE brand_id = ? AND user_id = ? AND attendance_date = ?
                 LIMIT 1
                 FOR UPDATE",
                array($brandId, $userId, $date)
            );

            if ($this->lastSqlError() !== '') { throw new RuntimeException('Unable to verify daily attendance.'); }
            if ($multi && !empty($daily['id'])) {
                $sourceKey = (string) ($daily['attendance_source_key'] ?? '');
                $oldCalculation = json_decode((string) ($daily['calculation_breakdown_json'] ?? ''),true);
                if (($daily['source'] ?? '') === 'bulk_import' || (!empty($daily['evidence_resolved_at']) && (int) ($daily['evidence_resolved_by_user_id'] ?? 0) !== $userId)) { throw new RuntimeException('Attendance is protected by an existing HR decision.'); }
                if (isset($oldCalculation['session_calculation'])) { throw new RuntimeException('Device attendance already exists for this date. Contact HR for review.'); }
                if ((!empty($daily['check_in_at']) || !empty($daily['check_out_at'])) && (strpos($sourceKey, 'mobile_gps_') !== 0 || !$existingEvents)) { throw new RuntimeException('Another attendance source already exists for this date. Contact HR for review.'); }
                if (!empty($daily['leave_request_id']) || !empty($daily['overtime_request_id']) || (float) ($daily['approved_overtime_minutes'] ?? 0) > 0 || (float) ($daily['approved_full_day_overtime'] ?? 0) > 0) { throw new RuntimeException('Attendance is protected by an approved request.'); }
            }
            $attendanceLock = new HRMSAttendanceModel();
            if ($attendanceLock->isMonthlyAttendanceLocked($brandId, $userId, $date)) {
                throw new RuntimeException('Attendance is locked by monthly attendance or payroll.');
            }

            $dailyId = $this->saveDailyAttendance(
                $brandId,
                $userId,
                $date,
                $employee,
                $context,
                $daily,
                $action,
                $serverTime,
                $session
            );
            if ($dailyId <= 0) {
                throw new RuntimeException('Unable to update today\'s attendance record.');
            }

            $stage = 'event-write';
            $eventPayload = array(
                'brand_id' => $brandId,
                'branch_id' => !empty($employee['branch_id']) ? \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? '') : null,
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
                'location_source' => $locationSource,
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
                    'v2_multi_session' => $multi,
                    'face_required' => !empty($context['policy']['face_required']),
                    'face_matched' => $faceMatched,
                    'location_required' => $locationRequired,
                ), JSON_UNESCAPED_SLASHES),
                'created_at' => $serverTime,
            );
            if ($multi) { $eventPayload['session_no'] = $action === 'check_in' ? $session['completed_sessions'] + 1 : $session['completed_sessions']; }
            $eventId = $this->insertRow(self::EVIDENCE_TABLE, $eventPayload);

            if ($eventId <= 0) {
                throw new RuntimeException('Unable to save GPS/photo evidence.');
            }

            $stage = 'punch-write';
            $punchId = $this->insertRow(self::PUNCH_TABLE, array(
                'brand_id' => $brandId,
                'branch_id' => !empty($employee['branch_id']) ? \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? '') : null,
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
                'remarks' => 'Self-attendance event #' . $eventId . '.',
                'created_by_user_id' => $userId,
                'created_at' => $serverTime,
            ));

            if ($punchId <= 0) {
                throw new RuntimeException('Unable to save the attendance punch. Confirm the database patch was applied.');
            }

            $auditId = $this->insertRow(self::AUDIT_TABLE, array(
                'brand_id' => $brandId,
                'branch_id' => !empty($employee['branch_id']) ? \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? '') : null,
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
            if (!$this->db->commit()) { throw new RuntimeException('Unable to commit attendance.'); }

            /*
             * Keep Monthly Attendance in sync with Field/WFH self attendance.
             * Daily status can be work_from_home; previously Self Attendance
             * committed the daily row but did not refresh hrms_monthly_summaries.
             * Monthly synchronization is deliberately post-commit and fail-soft
             * so a summary problem can never undo a valid GPS/photo punch.
             */
            try {
                $monthlyAttendance = new HRMSAttendanceModel();
                if ($multi) { $monthlyAttendance->flagSelfSessionPayrollDraft($brandId,$date); }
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

            $responseContext = null;
            try { $responseContext = $this->getContext($brandId, $userId, date('Y-m-d')); } catch (\Throwable $contextError) { log_message('error','Self attendance committed but context reload failed.'); }
            return array(
                'success' => true,
                'message' => $action === 'check_in'
                    ? 'Attendance check-in recorded.'
                    : 'Attendance checkout recorded.',
                'data' => array(
                    'event_id' => $eventId,
                    'daily_attendance_id' => $dailyId,
                    'action' => $action,
                    'captured_at' => $serverTime,
                    'evidence_hash' => $evidenceHash,
                    'context' => $responseContext,
                ),
            );
        } catch (\Throwable $e) {
            $this->db->rollback();

            return $this->buildRecordPunchFailure($e, $stage);
        }
    }

    public function getEvidenceRecord($brandId, int $eventId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $eventId <= 0 || !$this->tableExists(self::EVIDENCE_TABLE)) {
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
        $brandId,
        int $userId,
        string $date,
        array $employee,
        array $context,
        array $daily,
        string $action,
        string $serverTime,
        ?array $session = null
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
        $approvalStatus = 'draft';
        $evidenceStatus = $requiresManagerReview ? 'pending_review' : 'captured';
        if ($mode === 'field') {
            $sourceKey = 'mobile_gps_attendance';
        } elseif ($mode === 'hybrid') {
            $sourceKey = 'mobile_gps_hybrid';
        } elseif ($mode === 'office') {
            $sourceKey = 'mobile_gps_office';
        } else {
            $sourceKey = 'mobile_gps_remote';
        }
        $note = $mode === 'field'
            ? 'Mobile attendance recorded under the effective evidence policy.'
            : 'Self-attendance recorded under the effective evidence policy.';
        if ($requiresManagerReview) {
            $note .= ' Attendance policy requires manager review.';
        }

        $checkInAt = (string) ($daily['check_in_at'] ?? '');
        $checkOutAt = (string) ($daily['check_out_at'] ?? '');

        if ($session !== null) {
            $checkInAt = $session['first_in'];
            $checkOutAt = $session['open'] ? '' : $session['last_out'];
            if (!$session['open'] && !$requiresManagerReview) { $approvalStatus = 'confirmed'; $evidenceStatus = 'verified'; }
        } elseif ($action === 'check_in') {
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

        $attendance = new HRMSAttendanceModel();
        $evaluated = $attendance->evaluatePunchAttendance(
            $brandId,
            $userId,
            $date,
            $checkInAt !== '' ? $checkInAt : null,
            $checkOutAt !== '' ? $checkOutAt : null,
            $employee,
            $session
        );
        if (empty($evaluated['success'])) {
            throw new RuntimeException((string) ($evaluated['message'] ?? 'Attendance could not be calculated.'));
        }

        $attendanceStatus = (string) ($evaluated['status'] ?? 'missed_punch');
        if ($session !== null && $attendanceStatus === 'missed_punch') { $approvalStatus = 'draft'; $evidenceStatus = 'pending_review'; }
        $approvedWfh = !empty($context['wfh_request']['id']);
        if ($approvedWfh && in_array($attendanceStatus, array('present', 'late'), true)) {
            $attendanceStatus = 'work_from_home';
        }
        $workMinutes = (int) ($evaluated['work_minutes'] ?? 0);

        $breakdown = array(
            'resolver' => 'attendance_punch_rules',
            'mode' => $mode,
            'rule_reason' => (string) ($evaluated['rule_reason'] ?? ''),
            'approval_basis' => (string) ($context['policy']['approval_basis'] ?? ''),
            'location_required' => !empty($context['policy']['location_required']),
            'live_photo_required' => !empty($context['policy'][$action === 'check_in' ? 'check_in_photo_required' : 'check_out_photo_required']),
            'server_time_authoritative' => true,
            'requires_manager_review' => $requiresManagerReview,
            'wfh_request_id' => (int) ($context['wfh_request']['id'] ?? 0),
        );

        if ($session !== null) { unset($session['last_event_id']); $session['full_day_minutes'] = (int) ($evaluated['full_day_minutes'] ?? 0); $session['half_day_minutes'] = (int) ($evaluated['half_day_minutes'] ?? 0); $session['paid_break_minutes'] = (int) ($evaluated['paid_break_minutes'] ?? 0); $session['qualifying_minutes'] = (int) ($evaluated['qualifying_minutes'] ?? $workMinutes); $breakdown['self_session_calculation'] = $session; }
        $payload = array(
            'branch_id' => !empty($employee['branch_id']) ? \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? '') : null,
            'department_id' => !empty($employee['department_id']) ? (int) $employee['department_id'] : null,
            'designation_id' => !empty($employee['designation_id']) ? (int) $employee['designation_id'] : null,
            'attendance_profile_id' => !empty($context['profile']['id']) ? (int) $context['profile']['id'] : null,
            'shift_id' => (int) ($evaluated['shift_id'] ?? 0) > 0 ? (int) $evaluated['shift_id'] : null,
            'scheduled_start_time' => $evaluated['scheduled_start_time'] ?? null,
            'scheduled_end_time' => $evaluated['scheduled_end_time'] ?? null,
            'check_in_at' => $checkInAt !== '' ? $checkInAt : null,
            'check_out_at' => $checkOutAt !== '' ? $checkOutAt : null,
            'work_minutes' => $workMinutes,
            'late_minutes' => (int) ($evaluated['late_minutes'] ?? 0),
            'early_leave_minutes' => (int) ($evaluated['early_leave_minutes'] ?? 0),
            'overtime_minutes' => (int) ($evaluated['overtime_minutes'] ?? 0),
            'status' => $attendanceStatus,
            'approval_status' => $approvalStatus,
            'source' => 'system',
            'attendance_source_key' => $sourceKey,
            'evidence_status' => $evidenceStatus,
            'evidence_resolved_at' => $action === 'check_out' && $approvalStatus === 'confirmed' ? $serverTime : null,
            'evidence_resolved_by_user_id' => $action === 'check_out' && $approvalStatus === 'confirmed' ? $userId : null,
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
            'created_by_user_id' => $userId,
            'created_at' => $serverTime,
        ), $payload);

        return $this->insertRow(self::DAILY_TABLE, $payload);
    }

    private function multiSessionEnabled(array $config, array $events): bool
    {
        // Freeze the mode on the first event. Do not reinterpret historical days.
        if ($events) {
            $payload = json_decode((string) ($events[0]['payload_json'] ?? ''), true);
            return !empty($payload['v2_multi_session']);
        }
        return \App\Services\HRMS\Attendance\SelfAttendanceEvidencePolicy::enabled($config['v2_multiple_sessions'] ?? false);
    }

    private function sessionSchemaReady(): bool
    {
        $row = $this->fetchOne("SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columns_list FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = 'uq_hrms_location_attendance_session' AND NON_UNIQUE = 0", array(self::EVIDENCE_TABLE));
        $old = $this->fetchOne("SELECT COUNT(*) AS n FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = 'uq_hrms_location_attendance_action'", array(self::EVIDENCE_TABLE));
        $mode = $this->fetchOne("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'attendance_mode'",array(self::EVIDENCE_TABLE));
        return strpos((string) ($mode['COLUMN_TYPE'] ?? ''), "'office'") !== false && ($row['columns_list'] ?? '') === 'brand_id,user_id,attendance_date,session_no,action' && isset($old['n']) && (int) $old['n'] === 0;
    }

    private function resolveSessionDate($brandId, int $userId, string $today): string
    {
        $previous = date('Y-m-d', strtotime($today . ' -1 day'));
        $events = $this->getEventsForDay($brandId,$userId,$previous);
        if (!$events || !$this->multiSessionEnabled(array(),$events)) { return $today; }
        $state = SelfAttendanceSessionState::analyze($events);
        if (!$state['valid'] || !$state['open'] || time() - strtotime($state['first_in']) > 16*3600) { return $today; }
        $row = $this->fetchOne("SELECT scheduled_start_time, scheduled_end_time FROM " . self::DAILY_TABLE . " WHERE brand_id = ? AND user_id = ? AND attendance_date = ? LIMIT 1",array($brandId,$userId,$previous));
        if (!empty($row['scheduled_start_time']) && !empty($row['scheduled_end_time']) && $row['scheduled_end_time'] < $row['scheduled_start_time']) { return $previous; }
        return $today;
    }

    private function getActiveProfile($brandId, int $userId, string $date): array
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

    private function getWorkFromHomeRequest($brandId, int $userId, string $date): array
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

    private function getEventsForDay($brandId, int $userId, string $date): array
    {
        $this->setLastSqlError('');
        $events = $this->fetchAll(
            "SELECT id, action, attendance_mode, captured_at_server, captured_at_device,
                    latitude, longitude, accuracy_meters, proof_status, evidence_hash, payload_json
             FROM " . self::EVIDENCE_TABLE . "
             WHERE brand_id = ? AND user_id = ? AND attendance_date = ?
             ORDER BY id ASC",
            array($brandId, $userId, $date)
        );
        if ($this->lastSqlError() !== '') { throw new RuntimeException('Unable to read attendance events.'); }
        return $events;
    }

    private function publicPunches(array $events): array
    {
        $punches = array();
        foreach ($events as $event) {
            $action = (string) ($event['action'] ?? '');
            if ($action !== 'check_in' && $action !== 'check_out') {
                continue;
            }
            $punches[] = array(
                'action' => $action,
                'at' => (string) ($event['captured_at_server'] ?? ''),
            );
        }
        return $punches;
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
            return 'Field attendance is available for today.';
        }
        if ($mode === 'remote' || $mode === 'hybrid') {
            return 'Remote attendance is available for today.';
        }
        if ((string) ($wfhRequest['status'] ?? '') === 'pending') {
            return 'Your WFH request is waiting for approval. Attendance becomes available after approval.';
        }
        if ($mode === 'office') {
            return 'Office / On-site · Attendance for today';
        }
        return 'Self attendance is not available today.';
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
        if ($mode === 'office') {
            return 'Office / On-site';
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
        return is_finite((float) $value) ? (float) $value : null;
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

        $workMinutesSelect = $this->dailyAttendanceColumnExists('work_minutes')
            ? 'work_minutes'
            : '0 AS work_minutes';

        return "SELECT id, attendance_date, check_in_at, check_out_at, status, approval_status,
                       {$workMinutesSelect}, {$sourceKeySelect}, {$evidenceStatusSelect}, notes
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
