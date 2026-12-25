<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use App\Models\HRMS\HRMSAttendanceModel;
use Config\Attendance_Database;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use RuntimeException;

/**
 * Records an authorized face punch in Attendance and imports evidence into HRMS Daily Attendance.
 */
final class AttendanceFacePunchService
{
    /**
     * @param array<string,mixed> $match Verified result from AttendanceFaceTestService.
     * @return array<string,mixed>
     */
    public function record(
        string $brand,
        string $branch,
        int $actorId,
        string $action,
        array $match,
        string $externalEventId = '',
        string $externalDeviceUid = '',
        string $captureTime = ''
    ): array {
        if ($action === '' || $action === 'auto') {
            $action = 'punch';
        }
        if (!in_array($action, array('check_in', 'check_out', 'punch'), true)) {
            throw new DomainException('Choose Check In, Check Out, or send a neutral punch.');
        }

        $attendanceUserId = (int) ($match['attendance_user_id'] ?? 0);
        $hrmsEmployeeId = (int) ($match['hrms_employee_id'] ?? 0);
        if ($attendanceUserId <= 0 || $hrmsEmployeeId <= 0) {
            throw new DomainException('The recognized employee is not mapped for attendance.');
        }

        // Reject stale recognition payloads (replay window).
        if (!empty($match['recognized_at'])) {
            try {
                $recognizedAt = new DateTimeImmutable((string) $match['recognized_at']);
                $age = (new DateTimeImmutable('now'))->getTimestamp() - $recognizedAt->getTimestamp();
                if ($age < 0 || $age > 90) {
                    throw new DomainException('Recognition evidence expired. Capture the face again.');
                }
            } catch (DomainException $e) {
                throw $e;
            } catch (\Throwable $e) {
                throw new DomainException('Recognition evidence is invalid.');
            }
        }

        $db = Attendance_Database::connect();
        $employee = $this->attendanceEmployee($db, $attendanceUserId);
        if (!$employee
            || (string) ($employee['brand_id'] ?? '') !== $brand
            || (string) ($employee['branch_id'] ?? '') !== $branch
            || (string) ($employee['status'] ?? '') !== 'active'
            || (int) ($employee['hrms_employee_id'] ?? 0) !== $hrmsEmployeeId
        ) {
            throw new DomainException('The recognized attendance identity is no longer eligible in this HRMS branch.');
        }

        if ($externalDeviceUid !== '') {
            if (!preg_match('/^[A-Za-z0-9._:-]{1,120}$/D', $externalDeviceUid)) {
                throw new DomainException('Invalid integration device identifier.');
            }
            $deviceUid = $externalDeviceUid;
        } else {
            $deviceUid = $this->ensureBuiltinFaceDevice($db, $brand, $branch);
        }
        $this->assertDeviceAuthorized($db, $brand, $branch, $deviceUid);

        $clock = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
        if ($captureTime !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', $captureTime)) {
                throw new DomainException('recognition_time must be an ISO-8601 timestamp with timezone.');
            }
            try { $capture = new DateTimeImmutable($captureTime); } catch (\Throwable $e) { throw new DomainException('Invalid recognition_time.'); }
            $parseErrors = DateTimeImmutable::getLastErrors();
            if (is_array($parseErrors) && ($parseErrors['warning_count'] || $parseErrors['error_count'])) { throw new DomainException('Invalid recognition_time.'); }
            if (abs($clock->getTimestamp() - $capture->getTimestamp()) > 90) { throw new DomainException('Online recognition_time is outside the 90-second freshness window. Use signed offline bulk sync for older punches.'); }
            $clock = $capture->setTimezone(new DateTimeZone('Asia/Kolkata'));
        }
        $eventDate = $clock->format('Y-m-d');
        $eventAt = $clock->format('Y-m-d H:i:s');
        $created = false;
        $replayUnprocessed = false;
        $sourceUid = $externalEventId !== ''
            ? 'HRMS-INT-' . substr(hash('sha256', $brand . '|' . $externalEventId), 0, 48)
            : '';
        if ($externalEventId !== '' && !preg_match('/^[A-Za-z0-9._:-]{1,120}$/D', $externalEventId)) {
            throw new DomainException('Invalid integration event identifier.');
        }

        $db->begin_transaction();
        try {
            $employeeLock = $db->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
            if (!$employeeLock) {
                throw new RuntimeException('Unable to lock attendance employee.');
            }
            $employeeLock->bind_param('i', $attendanceUserId);
            if (!$employeeLock->execute()) {
                throw new RuntimeException('Unable to lock attendance employee.');
            }
            $employeeLock->close();

            if ($sourceUid !== '') {
                $sourceRow = $db->prepare(
                    'SELECT id, user_id, event_type, event_at, event_date, hrms_import_status, raw_payload
                     FROM attendance_events WHERE brand_id = ? AND source_event_uid = ? LIMIT 1'
                );
                if (!$sourceRow) {
                    throw new RuntimeException('Unable to check integration event.');
                }
                $sourceRow->bind_param('ss', $brand, $sourceUid);
                $sourceRow->execute();
                $sourceRow->bind_result($existingId, $existingUserId, $existingType, $existingAt, $existingDate, $existingImportStatus, $existingPayload);
                $foundSource = $sourceRow->fetch();
                $sourceRow->close();
                if ($foundSource) {
                    $storedPayload = json_decode((string) $existingPayload, true);
                    $storedRequest = is_array($storedPayload) ? strtolower(trim((string) ($storedPayload['requested_punch_type'] ?? ''))) : '';
                    $storedSource = is_array($storedPayload) ? (string) ($storedPayload['direction_source'] ?? '') : '';
                    $sameAction = $action === 'punch'
                        ? ($storedSource === 'auto' || $storedRequest === '' || $externalEventId !== '')
                        : ($storedRequest === $action || ($storedRequest === '' && (string) $existingType === $action));
                    if ((int) $existingUserId !== $attendanceUserId || !$sameAction || ($captureTime !== '' && (string) $existingAt !== $eventAt)) {
                        throw new DomainException('Integration event_id was already used for a different employee or action.');
                    }
                    $eventId = (int) $existingId;
                    $eventAt = (string) $existingAt;
                    $eventDate = (string) $existingDate;
                    $created = false;
                    if ((string) $existingImportStatus === 'processed') {
                        $db->commit();
                        return array(
                            'saved' => true,
                            'created' => false,
                            'duplicate' => true,
                            'event_id' => $eventId,
                            'event_type' => (string) $existingType,
                            'event_at' => $eventAt,
                            'attendance_date' => $eventDate,
                            'daily_updated' => true,
                            'message' => 'Duplicate integration event_id: existing attendance event returned.',
                        );
                    }
                    $replayUnprocessed = true;
                }
            }

            if (empty($replayUnprocessed)) {
                if ($sourceUid === '') {
                    $sourceUid = sprintf(
                        'HRMS-FACE-%d-%s-%s-%s',
                        $attendanceUserId,
                        strtoupper($action),
                        $clock->format('YmdHis'),
                        bin2hex(random_bytes(6))
                    );
                }
                $distance = (float) ($match['face_distance'] ?? 1.0);
                $confidence = round(max(0.0, min(100.0, (1.0 - $distance) * 100.0)), 2);
                $storedType = $action === 'punch' ? 'unknown' : $action;
                $rawPayload = json_encode(array(
                    'source' => $externalEventId !== '' ? 'hrms_attendance_integration' : 'hrms_face_attendance',
                    'actor_hrms_user_id' => $actorId,
                    'hrms_employee_id' => $hrmsEmployeeId,
                    'external_event_id' => $externalEventId !== '' ? $externalEventId : null,
                    'descriptor_stored' => false,
                    'schema' => 'attendance_v3',
                    'requested_punch_type' => $action === 'punch' ? '' : $action,
                    'direction_source' => $action === 'punch' ? 'auto' : 'explicit',
                ), JSON_UNESCAPED_SLASHES);

                $stmt = $db->prepare(
                    "INSERT INTO attendance_events
                    (source_event_uid, brand_id, branch_id, user_id, device_uid,
                     device_user_code, employee_code_snapshot, employee_name_snapshot, timezone,
                     event_at, event_date, event_type, verification_method, confidence,
                     location_name, event_status, hrms_import_status, raw_payload)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Asia/Kolkata', ?, ?, ?, 'face', ?,
                            'HRMS Face Attendance', 'valid', 'pending', ?)"
                );
                if (!$stmt) {
                    throw new RuntimeException('Unable to prepare the attendance event.');
                }
                $deviceUserCode = 'HRMS-FACE-' . $attendanceUserId;
                $employeeCode = (string) ($employee['employee_code'] ?? '');
                $employeeName = (string) ($employee['display_name'] ?? '');
                $stmt->bind_param(
                    'sssisssssssds',
                    $sourceUid,
                    $brand,
                    $branch,
                    $attendanceUserId,
                    $deviceUid,
                    $deviceUserCode,
                    $employeeCode,
                    $employeeName,
                    $eventAt,
                    $eventDate,
                    $storedType,
                    $confidence,
                    $rawPayload
                );
                if (!$stmt->execute()) {
                    $stmt->close();
                    throw new RuntimeException('Unable to save the attendance event.');
                }
                $eventId = (int) $db->insert_id;
                $stmt->close();
                $created = true;
            }

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }

        $eventDate = (new AttendancePunchDay())->dateFor($brand, $hrmsEmployeeId, $eventAt);
        $final = (new AttendancePunchLedger())->finalize($brand, $branch, array(
            'attendance_user_id' => $attendanceUserId,
            'hrms_employee_id' => $hrmsEmployeeId,
        ), $eventDate, false);
        if (empty($final['ok'])) {
            throw new DomainException((string) ($final['message'] ?? 'Attendance was saved, but working sessions could not be updated.'));
        }
        if (!empty($final['protected'])) {
            return array('saved' => true, 'created' => $created, 'event_id' => $eventId, 'event_at' => $eventAt, 'attendance_date' => $eventDate, 'processing_status' => 'review', 'daily_updated' => false, 'message' => 'Raw attendance saved; protected attendance was not overwritten.');
        }
        $effect = (new AttendancePunchLedger())->effectForEvent(is_array($final['plan'] ?? null) ? $final['plan'] : array(), (int) $eventId);
        $direction = (string) ($effect['direction'] ?? $action);
        $exception = (string) ($effect['exception'] ?? '');
        $attendanceDate = (string) ($effect['date'] ?? $eventDate);
        $summary = is_array($final['plan']['by_date'][$attendanceDate] ?? null) ? $final['plan']['by_date'][$attendanceDate] : array();
        if ($direction === '' || $attendanceDate === '' || !$summary) { throw new DomainException('Raw attendance saved but classification is pending; retry the same event ID.'); }
        $explicit = $action === 'check_in' || $action === 'check_out';
        if ($explicit && $action === 'check_out' && $exception === 'missing_check_in' && $created) {
            $this->discardUnpairedCheckOut($db, (int) $eventId, $brand);
            throw new DomainException('Check In must be recorded before Check Out.');
        }
        $reportedType = $explicit ? $action : ($direction !== '' ? $direction : $action);
        $alreadyRecorded = !$created || ($explicit && ($direction === 'repeated' || $exception === 'overlapping_check_in'));
        $processing = $direction === 'repeated' ? 'repeated' : ($exception !== '' || !empty($summary['exception']) ? 'review' : 'daily_updated');
        if (!$explicit && $exception === '' && !empty($summary['open']) && ($summary['exceptions'] ?? array()) === array('missing_check_out') && $attendanceDate === (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d')) { $processing = 'open_session'; }
        if ($explicit && $alreadyRecorded && $exception !== 'missing_check_in') {
            $processing = 'daily_updated';
        }
        $label = $action === 'check_out' ? 'Check Out' : ($action === 'check_in' ? 'Check In' : ($direction === 'check_out' ? 'Check Out' : ($direction === 'check_in' ? 'Check In' : 'Punch')));

        return array(
            'saved' => true,
            'created' => $created && !$alreadyRecorded,
            'duplicate' => $alreadyRecorded,
            'event_id' => $eventId,
            'event_type' => $reportedType,
            'punch_direction' => $direction !== '' ? $direction : $action,
            'processing_status' => $processing,
            'event_at' => $eventAt,
            'attendance_date' => $attendanceDate !== '' ? $attendanceDate : $eventDate,
            'daily_updated' => in_array($processing, array('daily_updated', 'open_session'), true),
            'daily' => $summary,
            'message' => $alreadyRecorded
                ? ($label . ' was already saved; Daily Attendance was refreshed.')
                : ($label . ($processing === 'review' ? ' saved for attendance review.' : ($processing === 'open_session' ? ' saved; working session is open.' : ' saved and Daily Attendance updated.'))),
        );
    }

    private function discardUnpairedCheckOut(\mysqli $db, int $eventId, string $brand): void
    {
        if ($eventId <= 0) {
            return;
        }
        $stmt = $db->prepare(
            "DELETE FROM attendance_events
              WHERE id = ? AND brand_id = ? AND event_type = 'check_out'
                AND hrms_import_status IN ('skipped', 'pending', 'failed')
              LIMIT 1"
        );
        if (!$stmt) {
            return;
        }
        $stmt->bind_param('is', $eventId, $brand);
        $stmt->execute();
        $stmt->close();
    }

    /**
     * The HRMS face page uses one built-in terminal per brand and branch.
     * The first punch creates it. A provisioned integration device is never created here.
     */
    private function ensureBuiltinFaceDevice(\mysqli $db, string $brand, string $branch): string
    {
        $canonical = 'hrms-face-attendance';
        $existing = $this->fetchDevice($db, $brand, $canonical);
        if ($existing && (string) ($existing['branch_id'] ?? '') === $branch) {
            if ((string) ($existing['status'] ?? '') !== 'active') {
                throw new DomainException('This attendance device is not authorized for the selected brand and branch.');
            }
            return $canonical;
        }

        $uid = $existing ? ('hrms-face-' . $branch) : $canonical;
        if (!preg_match('/^[A-Za-z0-9._:-]{3,120}$/D', $uid)) {
            throw new DomainException('This attendance device is not authorized for the selected brand and branch.');
        }
        $row = $uid === $canonical ? $existing : $this->fetchDevice($db, $brand, $uid);
        if ($row) {
            if ((string) ($row['branch_id'] ?? '') === $branch && (string) ($row['status'] ?? '') === 'active') {
                return $uid;
            }
            throw new DomainException('This attendance device is not authorized for the selected brand and branch.');
        }

        $this->insertBuiltinFaceDevice($db, $brand, $branch, $uid);
        $created = $this->fetchDevice($db, $brand, $uid);
        if ((string) ($created['branch_id'] ?? '') === $branch && (string) ($created['status'] ?? '') === 'active') {
            return $uid;
        }
        throw new DomainException('This attendance device is not authorized for the selected brand and branch.');
    }

    /** @return array<string,mixed> */
    private function fetchDevice(\mysqli $db, string $brand, string $deviceUid): array
    {
        $stmt = $db->prepare(
            'SELECT id, branch_id, status FROM attendance_devices WHERE brand_id = ? AND device_uid = ? LIMIT 1'
        );
        if (!$stmt) {
            throw new RuntimeException('Unable to validate attendance device.');
        }
        $stmt->bind_param('ss', $brand, $deviceUid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return is_array($row) ? $row : array();
    }

    private function insertBuiltinFaceDevice(\mysqli $db, string $brand, string $branch, string $deviceUid): void
    {
        $name = 'HRMS Face Attendance Web';
        $type = 'face_web';
        $source = 'hrms';
        $location = 'HRMS Face Attendance';
        $timezone = 'Asia/Kolkata';
        $status = 'active';
        $stmt = $db->prepare(
            'INSERT INTO attendance_devices
                (brand_id, branch_id, device_uid, device_name, device_type, source_system, location_name, timezone, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        if (!$stmt) {
            throw new RuntimeException('Unable to prepare the HRMS face attendance device.');
        }
        $stmt->bind_param('sssssssss', $brand, $branch, $deviceUid, $name, $type, $source, $location, $timezone, $status);
        $ok = $stmt->execute();
        $errno = (int) $stmt->errno;
        $stmt->close();
        if ($ok || $errno === 1062) {
            return;
        }
        throw new RuntimeException('Unable to prepare the HRMS face attendance device.');
    }

    private function assertDeviceAuthorized(\mysqli $db, string $brand, string $branch, string $deviceUid): void
    {
        $stmt = $db->prepare(
            "SELECT id FROM attendance_devices
              WHERE brand_id = ? AND branch_id = ? AND device_uid = ? AND status = 'active' LIMIT 1"
        );
        if (!$stmt) {
            throw new RuntimeException('Unable to validate attendance device.');
        }
        $stmt->bind_param('sss', $brand, $branch, $deviceUid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) {
            throw new DomainException('This attendance device is not authorized for the selected brand and branch.');
        }
    }

    private function attendanceEmployee(\mysqli $db, int $userId): array
    {
        $stmt = $db->prepare(
            'SELECT id, employee_code, hrms_employee_id, display_name, brand_id, branch_id, status
               FROM users WHERE id = ? LIMIT 1'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return is_array($row) ? $row : array();
    }

    private function lockedDayEvents(\mysqli $db, int $userId, string $date): array
    {
        $stmt = $db->prepare(
            "SELECT id, source_event_uid, session_id, event_at, event_type
               FROM attendance_events
              WHERE user_id = ? AND event_date = ? AND event_status = 'valid'
              ORDER BY event_at ASC, id ASC FOR UPDATE"
        );
        $stmt->bind_param('is', $userId, $date);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    private function createSession(
        \mysqli $db,
        int $userId,
        string $brand,
        string $branch,
        string $date,
        string $eventAt
    ): int {
        $sessionUid = 'HRMS-FACE-SESSION-' . $userId . '-' . str_replace(array('-', ':', ' '), '', $eventAt) . '-' . bin2hex(random_bytes(5));
        $location = 'HRMS Face Attendance';
        $stmt = $db->prepare(
            "INSERT INTO attendance_sessions
             (session_uid, user_id, brand_id, branch_id, event_date, check_in_at, check_in_location, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'open')"
        );
        $stmt->bind_param('sisssss', $sessionUid, $userId, $brand, $branch, $date, $eventAt, $location);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Unable to start the attendance session.');
        }
        $id = (int) $db->insert_id;
        $stmt->close();
        return $id;
    }

    private function openSessionId(\mysqli $db, int $userId, string $date): int
    {
        $stmt = $db->prepare(
            "SELECT id FROM attendance_sessions
              WHERE user_id = ? AND event_date = ? AND status = 'open'
              ORDER BY check_in_at DESC, id DESC LIMIT 1 FOR UPDATE"
        );
        $stmt->bind_param('is', $userId, $date);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int) ($row['id'] ?? 0);
    }

    private function completeSession(\mysqli $db, int $sessionId, string $eventAt): void
    {
        $location = 'HRMS Face Attendance';
        $stmt = $db->prepare(
            "UPDATE attendance_sessions
                SET check_out_at = ?, check_out_location = ?, status = 'completed',
                    duration_seconds = GREATEST(0, TIMESTAMPDIFF(SECOND, check_in_at, ?))
              WHERE id = ? AND status = 'open'"
        );
        $stmt->bind_param('sssi', $eventAt, $location, $eventAt, $sessionId);
        if (!$stmt->execute() || $stmt->affected_rows !== 1) {
            $stmt->close();
            throw new RuntimeException('Unable to complete the attendance session.');
        }
        $stmt->close();
    }

    /** @return array<int,array<string,mixed>> */
    private function dayEvents(\mysqli $db, int $userId, string $date): array
    {
        $sql = "SELECT id AS event_id, source_event_uid, brand_id, branch_id, user_id AS factor_user_id,
                    user_id AS api_employee_id, user_id AS attendance_employee_id, device_uid, device_user_code,
                    employee_code_snapshot AS employee_code, employee_name_snapshot AS employee_name,
                    timezone, event_at, event_date, event_type, verification_method, confidence,
                    latitude, longitude, location_name, event_status, created_at
               FROM attendance_events
              WHERE user_id = ? AND event_date = ? AND event_status = 'valid'
              ORDER BY event_at ASC, id ASC";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            $sql = "SELECT id AS event_id, source_event_uid, brand_id, branch_id, user_id AS factor_user_id,
                        user_id AS api_employee_id, user_id AS attendance_employee_id, device_uid, device_user_code,
                        employee_code_snapshot AS employee_code, employee_name_snapshot AS employee_name,
                        timezone, event_at, event_date, event_type, verification_method, confidence,
                        location_name, event_status, created_at
                   FROM attendance_events
                  WHERE user_id = ? AND event_date = ? AND event_status = 'valid'
                  ORDER BY event_at ASC, id ASC";
            $stmt = $db->prepare($sql);
        }
        if (!$stmt) {
            throw new RuntimeException('Unable to read the saved attendance events.');
        }
        $stmt->bind_param('is', $userId, $date);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /**
     * Copy already-saved face punches from the attendance database into HRMS daily attendance.
     *
     * @return array{imported:int,failed:int,errors:array<int,string>}
     */
    public function importStoredEvents(string $brand, string $dateFrom, string $dateTo, string $branch = ''): array
    {
        $summary = array('imported' => 0, 'failed' => 0, 'errors' => array());
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $summary['errors'][] = 'Face attendance copy needs a valid date.';
            return $summary;
        }
        if ($dateTo < $dateFrom) {
            $dateTo = $dateFrom;
        }

        // Both page refresh and processing notifications must use the same ledger.
        return (new AttendancePendingPunchProcessor())->process(500, $brand, $branch, $dateFrom, $dateTo);
    }

    private function markImportState(\mysqli $db, array $events, string $status, ?string $message): void
    {
        $ids = array();
        foreach ($events as $event) {
            $id = (int) ($event['event_id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        if (!$ids) {
            return;
        }
        $idList = implode(',', array_map('intval', array_unique($ids)));
        $safeStatus = in_array($status, array('processed', 'failed'), true) ? $status : 'failed';
        $escapedMessage = $message === null ? 'NULL' : "'" . $db->real_escape_string($message) . "'";
        $db->query(
            "UPDATE attendance_events
                SET hrms_import_status = '" . $safeStatus . "',
                    hrms_synced_at = " . ($safeStatus === 'processed' ? 'NOW()' : 'NULL') . ",
                    hrms_error_message = " . $escapedMessage . "
              WHERE id IN (" . $idList . ')'
        );
    }
}
