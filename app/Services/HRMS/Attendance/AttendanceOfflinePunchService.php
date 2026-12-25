<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use App\Models\HRMS\HRMSAttendanceModel;
use Config\Attendance_Database;
use Config\AttendanceExternalApi;
use Config\HRMS_Database;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use Throwable;

/**
 * Stores device-recognized offline punches and imports them through the
 * existing Daily Attendance calculation. Online punch verification is untouched.
 */
final class AttendanceOfflinePunchService
{
    /**
     * @param array<string,mixed> $scope
     * @param array<string,mixed> $body
     * @return array<string,mixed>
     */
    public function submit(array $scope, array $body, string $signingKey): array
    {
        if ($signingKey === '') {
            throw new AttendanceOfflineBatchException('Offline signing key is not configured.', 503, 'SIGNING_KEY_UNCONFIGURED');
        }
        $brand = (string) ($scope['brand_id'] ?? '');
        $branch = (string) ($scope['branch_id'] ?? '');
        $deviceUid = trim((string) ($scope['punch_device_uid'] ?? ''));
        if ($brand === '' || $branch === '' || $deviceUid === '') {
            throw new AttendanceOfflineBatchException('Punch device is not configured for this API token.', 503, 'PUNCH_DEVICE_UNCONFIGURED');
        }
        $batchId = trim((string) ($body['batch_id'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9._:-]{8,80}$/D', $batchId)) {
            throw new AttendanceOfflineBatchException('batch_id must be 8–80 characters.', 422, 'BATCH_ID_INVALID');
        }
        $records = $body['records'] ?? null;
        if (!is_array($records) || $records === array()) {
            throw new AttendanceOfflineBatchException('records must contain at least one attendance event.', 422, 'RECORDS_REQUIRED');
        }
        $limits = $this->limits();
        if (count($records) > (int) $limits['max_records']) {
            throw new AttendanceOfflineBatchException('A bulk request can contain at most ' . (int) $limits['max_records'] . ' records.', 422, 'BATCH_TOO_LARGE');
        }
        if (!$this->deviceAuthorized($brand, $branch, $deviceUid)) {
            throw new AttendanceOfflineBatchException('This attendance device is not authorized for the brand and branch.', 403, 'DEVICE_UNAUTHORIZED');
        }

        $results = array();
        $groups = array();
        foreach ($records as $record) {
            $eventId = is_array($record) ? trim((string) ($record['event_id'] ?? '')) : '';
            try {
                $results[] = is_array($record)
                    ? $this->processOne($brand, $branch, $deviceUid, $batchId, $record, $signingKey, $limits)
                    : $this->outcome($eventId, 'rejected', 'RECORD_INVALID', false, 'Each record must be an object.');
            } catch (AttendanceOfflineBatchException $e) {
                throw $e;
            } catch (Throwable $e) {
                log_message('error', 'Offline attendance record failed: ' . get_class($e) . ' ' . $e->getMessage());
                $results[] = $this->outcome($eventId, 'retryable', 'PROCESSING_FAILED', true, 'The record could not be stored. Submit the same event id again.');
            }
        }

        // Store every authorized raw event first. A mixed/out-of-order batch
        // is then calculated once per employee/day using the complete snapshot.
        $groups = self::groupPending($results);
        $finalByRow = array();
        $ledger = new AttendancePunchLedger();
        foreach ($groups as $indices) {
            $first = $results[$indices[0]];
            $historical = false;
            foreach ($indices as $index) { $historical = $historical || !empty($results[$index]['historical']); }
            try {
                $final = $ledger->finalize($first['brand'], $first['branch'], $first['mapped'], $first['import_date'], $historical);
            } catch (Throwable $e) {
                log_message('error', 'Offline attendance group failed: ' . $e->getMessage());
                $final = array('ok' => false, 'message' => 'Daily Attendance update failed.');
            }
            if (!empty($final['ok']) && empty($final['protected'])) {
                foreach ((array) ($final['plan']['assigned'] ?? array()) as $id => $effect) { $finalByRow[(int) $id] = $effect; }
            }
            $seen = array();
            foreach ($indices as $index) {
                $pending = $results[$index];
                $outcome = $this->finalizeOutcome($pending, $final, $ledger);
                $rowId = (int) $pending['import_event_id'];
                if (isset($seen[$rowId]) && ($outcome['status'] ?? '') === 'accepted') {
                    $outcome = $this->outcome($pending['event_id'], 'duplicate', 'DUPLICATE_EVENT', false, 'The same event was already stored in this batch.', $rowId, (string) ($outcome['attendance_date'] ?? $pending['import_date']), (string) ($outcome['punch_type'] ?? ''), (string) ($outcome['processing_status'] ?? 'stored'));
                }
                $seen[$rowId] = true;
                $results[$index] = $outcome;
            }
        }

        // A retry of an older event may have appeared before a new event in
        // this batch. Refresh its response from the final chronological plan.
        foreach ($results as &$result) {
            $id = (int) ($result['attendance_event_id'] ?? 0);
            if (!isset($finalByRow[$id]) || !in_array((string) ($result['status'] ?? ''), array('duplicate','accepted'), true)) { continue; }
            $effect = $finalByRow[$id];
            $result['punch_type'] = (string) ($effect['direction'] ?? '');
            $result['attendance_date'] = (string) ($effect['attendance_date'] ?? '');
            if ($result['punch_type'] === 'repeated') {
                $result['error_code'] = 'REPEATED_PUNCH'; $result['processing_status'] = 'repeated';
            } elseif (!empty($effect['exception'])) {
                $result['status'] = 'review_required'; $result['error_code'] = strtoupper((string) $effect['exception']); $result['processing_status'] = 'review';
            } elseif (($result['error_code'] ?? '') === 'REPEATED_PUNCH') {
                $result['status'] = 'duplicate'; $result['error_code'] = 'DUPLICATE_EVENT'; $result['processing_status'] = 'daily_updated';
                $result['message'] = 'Previously stored event was reclassified using the complete batch.';
            }
        }
        unset($result);
        return array(
            'batch_id' => $batchId,
            'received' => count($results),
            'results' => $results,
        );
    }

    /** Preserve response order while grouping work by authorized employee-day. */
    public static function groupPending(array $results): array
    {
        $groups = array();
        foreach ($results as $index => $pending) {
            if (empty($pending['_pending'])) { continue; }
            $key = $pending['brand'] . '|' . $pending['branch'] . '|' . (int) $pending['mapped']['attendance_user_id'] . '|' . $pending['import_date'];
            $groups[$key][] = $index;
        }
        return $groups;
    }

    /**
     * Canonical signed text. The device signs this exact string with HMAC-SHA256.
     * Empty punch_type, enrollment_id, or template_version are empty lines, not the word null.
     */
    public static function canonical(
        string $brand,
        string $branch,
        string $deviceUid,
        string $eventId,
        string $employeeId,
        string $punchType,
        string $recognitionTime,
        string $recognitionTimeMs,
        string $enrollmentId,
        string $templateVersion
    ): string {
        return implode("\n", array(
            'offline-attendance-v1',
            $brand,
            $branch,
            $deviceUid,
            $eventId,
            $employeeId,
            $punchType,
            $recognitionTime,
            $recognitionTimeMs,
            $enrollmentId,
            $templateVersion,
        ));
    }

    /**
     * @param array<string,mixed> $record
     * @param array<string,int> $limits
     * @return array<string,mixed>
     */
    private function processOne(
        string $brand,
        string $branch,
        string $deviceUid,
        string $batchId,
        array $record,
        string $signingKey,
        array $limits
    ): array {
        $eventId = trim((string) ($record['event_id'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9._:-]{8,120}$/D', $eventId)) {
            return $this->outcome($eventId, 'rejected', 'EVENT_ID_INVALID', false, 'event_id must be 8–120 characters and is generated before the first submission.');
        }
        $recordBrand = trim((string) ($record['brand_id'] ?? ''));
        $recordBranch = trim((string) ($record['branch_id'] ?? ''));
        if (($recordBrand !== '' && $recordBrand !== $brand) || ($recordBranch !== '' && $recordBranch !== $branch)) {
            return $this->outcome($eventId, 'rejected', 'OUT_OF_SCOPE', false, 'The record brand or branch is outside this API token scope.');
        }
        $claimedDevice = trim((string) ($record['device_uid'] ?? ($record['device_id'] ?? '')));
        if ($claimedDevice !== '' && $claimedDevice !== $deviceUid) {
            return $this->outcome($eventId, 'rejected', 'DEVICE_UNTRUSTED', false, 'The device identity in the record is not the authorized punch device.');
        }
        $integrity = $this->integrityFailure($brand, $branch, $deviceUid, $eventId, $record, $signingKey);
        if ($integrity !== '') {
            return $this->outcome($eventId, 'rejected', $integrity, false, 'Offline event integrity could not be verified. recognition_status is not authorization.');
        }

        $mode = strtolower(trim((string) ($record['verification_mode'] ?? '')));
        if ($mode !== 'offline_face') {
            return $this->outcome($eventId, 'rejected', 'VERIFICATION_MODE_REQUIRED', false, 'verification_mode must be offline_face.');
        }
        $explicitType = strtolower(trim((string) ($record['punch_type'] ?? '')));
        if ($explicitType !== '' && !in_array($explicitType, array('check_in', 'check_out', 'punch', 'auto'), true)) {
            return $this->outcome($eventId, 'rejected', 'PUNCH_TYPE_INVALID', false, 'punch_type can be omitted, null, punch, auto, check_in or check_out.');
        }
        $parsed = $this->parseTime($record, (int) $limits['timestamp_tolerance_ms']);
        if (isset($parsed['error'])) {
            return $this->outcome($eventId, 'rejected', (string) $parsed['error'], false, (string) $parsed['message']);
        }
        $eventAt = $parsed['event_at'];
        $eventDate = $parsed['event_date'];
        $recognitionMs = (string) $parsed['recognition_time_ms'];
        $age = time() - (int) $parsed['unix'];
        if ($age < -1 * (int) $limits['future_skew_seconds']) {
            return $this->outcome($eventId, 'rejected', 'TIMESTAMP_IN_FUTURE', false, 'recognition_time is ahead of the server clock.');
        }

        $employeeIdRaw = trim((string) ($record['employee_id'] ?? ''));
        if (!preg_match('/^[1-9][0-9]{0,9}$/D', $employeeIdRaw)) {
            return $this->outcome($eventId, 'rejected', 'EMPLOYEE_ID_INVALID', false, 'employee_id must be the HRMS employee id.');
        }
        $mapped = $this->mapEmployee($brand, $branch, (int) $employeeIdRaw);
        if (isset($mapped['error'])) {
            return $this->outcome($eventId, 'rejected', (string) $mapped['error'], false, (string) $mapped['message']);
        }
        $eventDate = (new AttendancePunchDay())->dateFor($brand, (int) $mapped['hrms_employee_id'], $eventAt);
        $enrollmentIdRaw = trim((string) ($record['enrollment_id'] ?? ''));
        $templateRaw = trim((string) ($record['template_version'] ?? ''));
        if ($templateRaw === '') {
            $templateRaw = trim((string) ($record['template_id'] ?? ''));
        }
        $enrollment = $this->enrollmentAt($brand, $branch, (int) $mapped['hrms_employee_id'], $enrollmentIdRaw, $templateRaw, $eventAt);
        if (isset($enrollment['error'])) {
            return $this->outcome($eventId, 'rejected', (string) $enrollment['error'], false, (string) $enrollment['message']);
        }
        $eligibility = $this->eligibilityAt($brand, $mapped['hrms'], $eventAt);
        if ($eligibility === 'inactive') {
            return $this->outcome($eventId, 'rejected', 'EMPLOYEE_INACTIVE_AT_PUNCH', false, 'The employee was not active at the original punch time.');
        }
        if ($eligibility === 'not_employed') {
            return $this->outcome($eventId, 'rejected', 'EMPLOYEE_NOT_EMPLOYED', false, 'The punch is before the employee joined.');
        }

        $windowExceeded = $age > ((int) $limits['max_age_days'] * 86400);
        $reviewCode = '';
        $reviewMessage = '';
        if ($eligibility === 'unknown') {
            $reviewCode = 'HISTORICAL_ELIGIBILITY_UNKNOWN';
            $reviewMessage = 'Employee status at the original punch time could not be established.';
        } elseif ($windowExceeded) {
            $reviewCode = 'OFFLINE_WINDOW_EXCEEDED';
            $reviewMessage = 'The punch is older than the authorized offline validity window.';
        } elseif ($this->periodLocked($brand, (int) $mapped['hrms_employee_id'], $eventDate)) {
            $reviewCode = 'ATTENDANCE_PERIOD_LOCKED';
            $reviewMessage = 'This attendance or payroll period is finalized. The punch was kept for review and was not applied.';
        }

        $sourceUid = 'HRMS-INT-' . substr(hash('sha256', $brand . '|' . $eventId), 0, 48);
        $db = Attendance_Database::connect();
        $userLock = $this->acquire($db, 'hrms-off-user-' . substr(hash('sha256', $brand . '|' . (int) $mapped['attendance_user_id']), 0, 40));
        $eventLock = $this->acquire($db, 'hrms-off-event-' . substr(hash('sha256', $sourceUid), 0, 40));
        if (!$userLock || !$eventLock) {
            $this->release($db, $eventLock, $userLock);
            return $this->outcome($eventId, 'retryable', 'LOCK_TIMEOUT', true, 'This event is being processed. Submit the same event id again.');
        }

        $result = null;
        $importDate = '';
        $importType = $explicitType;
        $importEventId = 0;
        $fresh = false;
        try {
            $db->begin_transaction();
            $existing = $this->existingEvent($db, $brand, $sourceUid);
            if ($existing) {
                $comparison = $this->compareExisting($existing, $mapped, $explicitType, $deviceUid, $branch, $eventAt, $recognitionMs, (int) $enrollment['enrollment_id']);
                if ($comparison === 'conflict') {
                    $result = $this->outcome($eventId, 'rejected', 'EVENT_CONFLICT', false, 'This event id was already stored with different employee, direction, device, branch, or timestamp.', (int) $existing['id']);
                } else {
                    $replay = $this->replayExisting($db, $existing, $mapped, $brand, $eventId, (int) $limits['max_shift_hours']);
                    $result = $replay['result'];
                    $importDate = (string) $replay['import_date'];
                    $importType = (string) $replay['punch_type'];
                    $importEventId = (int) $replay['event_row_id'];
                }
                $db->commit();
            } else {
                $fresh = true;
                $stored = $this->storeNewEvent($db, $brand, $branch, $deviceUid, $batchId, $eventId, $sourceUid, $mapped, $record, $recognitionMs, $enrollment, $explicitType, $eventAt, $eventDate, $reviewCode, $reviewMessage, (int) $limits['max_shift_hours']);
                $result = $stored['result'];
                $importDate = (string) $stored['import_date'];
                $importType = (string) $stored['punch_type'];
                $importEventId = (int) $stored['event_row_id'];
                $db->commit();
            }
        } catch (Throwable $e) {
            $db->rollback();
            $this->release($db, $eventLock, $userLock);
            throw $e;
        }
        $this->release($db, $eventLock, $userLock);

        if ($importDate === '') {
            return is_array($result) ? $result : $this->outcome($eventId, 'retryable', 'PROCESSING_FAILED', true, 'The record could not be stored. Submit the same event id again.');
        }
        return array('_pending' => true, 'brand' => $brand, 'branch' => $branch, 'mapped' => $mapped,
            'import_date' => $importDate, 'import_type' => $importType, 'import_event_id' => $importEventId,
            'event_id' => $eventId, 'historical' => $eligibility === 'historical', 'fresh' => $fresh);
    }

    private function finalizeOutcome(array $pending, array $final, AttendancePunchLedger $ledger): array
    {
        $eventId = (string) $pending['event_id'];
        $importDate = (string) $pending['import_date'];
        $importType = (string) $pending['import_type'];
        $importEventId = (int) $pending['import_event_id'];
        $fresh = !empty($pending['fresh']);
        if (!empty($final['protected'])) {
            return $this->outcome($eventId, 'review_required', 'ATTENDANCE_PERIOD_PROTECTED', false, 'Raw attendance was kept; protected attendance was not overwritten.', $importEventId, $importDate, '', 'review');
        }
        if (empty($final['ok'])) {
            $detail = trim((string) ($final['message'] ?? ''));
            return $this->outcome($eventId, 'pending_processing', 'IMPORT_PENDING', true, 'Raw attendance is stored. Daily Attendance was not updated and will be retried with the same event id.' . ($detail !== '' ? ' ' . $detail : ''), $importEventId, $importDate, $importType, 'import_pending');
        }
        $plan = is_array($final['plan'] ?? null) ? $final['plan'] : array();
        $effect = $ledger->effectForEvent($plan, $importEventId);
        $direction = (string) ($effect['direction'] ?? $importType);
        $exception = (string) ($effect['exception'] ?? '');
        $effectDate = (string) ($effect['date'] ?? $importDate);
        $summary = is_array($plan['by_date'][$effectDate] ?? null) ? $plan['by_date'][$effectDate] : array();
        if ($direction === '' || $effectDate === '' || !$summary) {
            return $this->outcome($eventId, 'pending_processing', 'IMPORT_PENDING', true, 'Raw attendance is stored but could not be classified.', $importEventId, $importDate, '', 'import_pending');
        }
        if ($direction === 'repeated') {
            return $this->outcome($eventId, 'accepted', 'REPEATED_PUNCH', false, 'This scan is inside the repeated-punch interval. The earlier punch stands and this event was not used as a new Check In or Check Out.', $importEventId, $effectDate, 'repeated', 'repeated');
        }
        if ($exception !== '') {
            return $this->outcome($eventId, 'review_required', strtoupper($exception), false, 'The punch is stored and flagged for Attendance Workbench review.', $importEventId, $effectDate, $direction, 'review');
        }
        $open = !empty($summary['exception']);
        if (!empty($summary['open']) && ($summary['exceptions'] ?? array()) === array('missing_check_out') && $effectDate === (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d')) {
            return $this->outcome($eventId, 'accepted', '', false, 'Punch stored; the current working session is open. Daily attendance remains provisional.', $importEventId, $effectDate, $direction, 'open_session');
        }
        $message = $fresh
            ? 'Raw attendance is stored and the working session was updated.'
            : 'Stored attendance was rebuilt into Daily Attendance.';
        if ($open) {
            $message = 'The punch is stored. This attendance date still has an open or incomplete session and is waiting for review.';
        }
        return $this->outcome($eventId, $open ? 'review_required' : 'accepted', $open ? 'INCOMPLETE_SESSION' : '', false, $message, $importEventId, $effectDate, $direction, $open ? 'review' : 'daily_updated');
    }

    /**
     * @param array<string,mixed> $mapped
     * @param array<string,mixed> $record
     * @param array<string,mixed> $enrollment
     * @return array{result:array<string,mixed>|null,import_date:string,punch_type:string,event_row_id:int}
     */
    private function storeNewEvent(
        \mysqli $db,
        string $brand,
        string $branch,
        string $deviceUid,
        string $batchId,
        string $eventId,
        string $sourceUid,
        array $mapped,
        array $record,
        string $recognitionMs,
        array $enrollment,
        string $explicitType,
        string $eventAt,
        string $eventDate,
        string $reviewCode,
        string $reviewMessage,
        int $maxShiftHours
    ): array {
        $none = array('result' => null, 'import_date' => '', 'punch_type' => '', 'event_row_id' => 0);
        $direction = ''; // All NEW external punches are neutral, even legacy explicit clients.
        $coords = $this->coordinates($record);
        $payload = $this->payload($record, $batchId, $eventId, $recognitionMs, (int) $enrollment['enrollment_id'], (int) $enrollment['template_id'], $direction, $reviewCode);
        $payload['client_punch_type'] = $explicitType;
        if ($reviewCode !== '') {
            $eventRowId = $this->insertEvent($db, $sourceUid, $batchId, $brand, $branch, $mapped, $deviceUid, null, $eventAt, $eventDate, 'unknown', $coords, 'failed', 'skipped', $payload);
            $none['result'] = $this->outcome($eventId, 'review_required', $reviewCode, false, $reviewMessage, $eventRowId, $eventDate, 'unknown', 'review');
            $none['event_row_id'] = $eventRowId;
            return $none;
        }

        $storedType = in_array($direction, array('check_in', 'check_out'), true) ? $direction : 'unknown';
        $payload['processing'] = 'stored';
        $eventRowId = $this->insertEvent($db, $sourceUid, $batchId, $brand, $branch, $mapped, $deviceUid, null, $eventAt, $eventDate, $storedType, $coords, 'valid', 'pending', $payload);
        $none['import_date'] = $eventDate;
        $none['punch_type'] = $storedType === 'unknown' ? 'punch' : $storedType;
        $none['event_row_id'] = $eventRowId;
        return $none;
    }

    /**
     * @param array<string,mixed> $existing
     * @param array<string,mixed> $mapped
     * @return array{result:array<string,mixed>|null,import_date:string,punch_type:string,event_row_id:int}
     */
    private function replayExisting(\mysqli $db, array $existing, array $mapped, string $brand, string $eventId, int $maxShiftHours): array
    {
        $payload = is_array($existing['payload'] ?? null) ? $existing['payload'] : array();
        $processing = (string) ($payload['processing'] ?? '');
        $storedCode = (string) ($payload['error_code'] ?? '');
        $empty = array('result' => null, 'import_date' => '', 'punch_type' => (string) ($existing['event_type'] ?? ''), 'event_row_id' => (int) $existing['id']);
        if ((string) ($existing['hrms_import_status'] ?? '') === 'pending' && !empty($payload['derived_direction']) && empty($payload['error_code'])) {
            $empty['import_date'] = (string) $existing['event_date'];
            return $empty;
        }
        if ($processing === 'repeated_scan' || (string) ($payload['derived_direction'] ?? '') === 'repeated') {
            $empty['result'] = $this->outcome($eventId, 'accepted', 'REPEATED_PUNCH', false, 'This event id is already stored as a repeated scan. The earlier punch stands.', (int) $existing['id'], (string) $existing['event_date'], 'repeated', 'repeated');
            return $empty;
        }
        if ($processing === 'same_action' || $storedCode === 'SAME_ACTION_ALREADY_RECORDED') {
            $empty['result'] = $this->outcome($eventId, 'rejected', 'SAME_ACTION_ALREADY_RECORDED', false, 'This event id was already acknowledged. Daily Attendance was not changed.', (int) $existing['id'], (string) $existing['event_date'], (string) $existing['event_type'], 'not_imported');
            return $empty;
        }
        if (in_array($processing, array('review', 'ambiguous', 'historical_unknown', 'window', 'locked'), true) || ((string) $existing['hrms_import_status'] === 'skipped' && (string) $existing['event_status'] !== 'valid')) {
            $code = $storedCode !== '' ? $storedCode : 'REVIEW_REQUIRED';
            $empty['result'] = $this->outcome($eventId, 'review_required', $code, false, 'This event id is already in exception review.', (int) $existing['id'], (string) $existing['event_date'], (string) $existing['event_type'], 'review');
            return $empty;
        }
        if ($processing === 'awaiting_check_in' || ((string) $existing['event_type'] === 'check_out' && (string) $existing['event_status'] === 'failed' && (string) $existing['hrms_import_status'] === 'pending')) {
            $paired = $this->pairThisCheckout($db, $existing, (int) $mapped['attendance_user_id'], $brand, $maxShiftHours);
            if (!$paired) {
                $empty['result'] = $this->outcome($eventId, 'pending_processing', 'AWAITING_CHECK_IN', true, 'Check Out is still waiting for its Check In.', (int) $existing['id'], (string) $existing['event_date'], 'check_out', 'awaiting_check_in');
                return $empty;
            }
            $existing = $this->existingEvent($db, $brand, (string) $existing['source_event_uid']);
            $empty['event_row_id'] = (int) ($existing['id'] ?? 0);
            $empty['punch_type'] = 'check_out';
        }
        if (is_array($existing) && (string) ($existing['event_status'] ?? '') === 'valid' && (string) ($existing['hrms_import_status'] ?? '') !== 'processed') {
            $empty['import_date'] = (string) ($existing['event_date'] ?? '');
            $empty['punch_type'] = (string) ($existing['event_type'] ?? '');
            return $empty;
        }
        $empty['result'] = $this->outcome($eventId, 'duplicate', 'DUPLICATE_EVENT', false, 'This event id is already stored.', (int) ($existing['id'] ?? 0), (string) ($existing['event_date'] ?? ''), (string) ($existing['event_type'] ?? ''), (string) ($existing['hrms_import_status'] ?? '') === 'processed' ? 'daily_updated' : 'stored');
        return $empty;
    }

    /** @param array<string,mixed> $record @return array<string,mixed> */
    private function parseTime(array $record, int $toleranceMs): array
    {
        $raw = trim((string) ($record['recognition_time'] ?? ''));
        $msRaw = $record['recognition_time_ms'] ?? null;
        if ($raw === '' || !is_numeric($msRaw)) {
            return array('error' => 'TIMESTAMP_REQUIRED', 'message' => 'recognition_time and recognition_time_ms are required.');
        }
        try {
            $when = new DateTimeImmutable($raw, new DateTimeZone('Asia/Kolkata'));
        } catch (Throwable $e) {
            return array('error' => 'TIMESTAMP_INVALID', 'message' => 'recognition_time is not a valid timestamp.');
        }
        $parseErrors = DateTimeImmutable::getLastErrors();
        if (is_array($parseErrors) && ($parseErrors['warning_count'] || $parseErrors['error_count'])) {
            return array('error' => 'TIMESTAMP_INVALID', 'message' => 'recognition_time is not a valid timestamp.');
        }
        $zone = new DateTimeZone('Asia/Kolkata');
        $local = $when->setTimezone($zone);
        $unixMs = (int) round(((float) $when->format('U.u')) * 1000);
        $givenMs = (int) round((float) $msRaw);
        if (abs($unixMs - $givenMs) > $toleranceMs) {
            return array('error' => 'TIMESTAMP_MISMATCH', 'message' => 'recognition_time_ms does not match recognition_time within ' . $toleranceMs . ' milliseconds.');
        }
        return array(
            'event_at' => $local->format('Y-m-d H:i:s'),
            'event_date' => $local->format('Y-m-d'),
            'unix' => $when->getTimestamp(),
            'recognition_time_ms' => (string) $givenMs,
        );
    }

    /** @param array<string,mixed> $record */
    private function integrityFailure(string $brand, string $branch, string $deviceUid, string $eventId, array $record, string $signingKey): string
    {
        $presented = strtolower(trim((string) ($record['integrity'] ?? '')));
        if (!preg_match('/^[a-f0-9]{64}$/D', $presented)) {
            return 'INTEGRITY_REQUIRED';
        }
        $punchType = strtolower(trim((string) ($record['punch_type'] ?? '')));
        $canonical = self::canonical(
            $brand,
            $branch,
            $deviceUid,
            $eventId,
            trim((string) ($record['employee_id'] ?? '')),
            $punchType,
            trim((string) ($record['recognition_time'] ?? '')),
            trim((string) ($record['recognition_time_ms'] ?? '')),
            trim((string) ($record['enrollment_id'] ?? '')),
            trim((string) (($record['template_version'] ?? '') !== '' && $record['template_version'] !== null ? $record['template_version'] : ($record['template_id'] ?? '')))
        );
        $expected = hash_hmac('sha256', $canonical, $signingKey);
        if (!hash_equals($expected, $presented)) {
            return 'INTEGRITY_INVALID';
        }
        return '';
    }

    /** @return array<string,mixed> */
    public function mapEmployee(string $brand, string $branch, int $hrmsEmployeeId): array
    {
        $hrms = HRMS_Database::ci()->query(
            "SELECT id, brand_id, branch_id, status, display_name, employee_code, user_type, joining_date AS joined_at, exit_date
               FROM hrms_users
              WHERE id = ? AND brand_id = ? AND user_type = 'employee'
              LIMIT 1",
            array($hrmsEmployeeId, $brand)
        )->getRowArray();
        if (!is_array($hrms) || (int) ($hrms['id'] ?? 0) !== $hrmsEmployeeId) {
            return array('error' => 'EMPLOYEE_MAPPING_INVALID', 'message' => 'employee_id is not an employee in this HRMS brand. Factor and Attendance ids are not accepted here.');
        }
        if ((string) ($hrms['branch_id'] ?? '') !== $branch) {
            return array('error' => 'OUT_OF_SCOPE', 'message' => 'The employee is not assigned to the authorized branch.');
        }
        $rows = Attendance_Database::ci()->query(
            'SELECT id, hrms_employee_id, brand_id, branch_id, status, employee_code, display_name
               FROM users
              WHERE brand_id = ? AND hrms_employee_id = ?
              LIMIT 2',
            array($brand, $hrmsEmployeeId)
        )->getResultArray();
        if (count($rows) !== 1) {
            return array('error' => 'EMPLOYEE_MAPPING_INVALID', 'message' => 'The HRMS employee does not have one Attendance identity in this brand.');
        }
        $attendance = $rows[0];
        if ((string) ($attendance['branch_id'] ?? '') !== $branch) {
            return array('error' => 'OUT_OF_SCOPE', 'message' => 'The Attendance identity is outside the authorized branch.');
        }
        if (in_array((string) ($attendance['status'] ?? ''), array('suspended', 'archived'), true)) {
            return array('error' => 'ATTENDANCE_IDENTITY_UNAVAILABLE', 'message' => 'The Attendance identity is suspended or archived.');
        }
        return array(
            'hrms_employee_id' => $hrmsEmployeeId,
            'attendance_user_id' => (int) $attendance['id'],
            'employee_code' => (string) ($hrms['employee_code'] ?? ''),
            'display_name' => (string) ($hrms['display_name'] ?? ''),
            'hrms' => $hrms,
            'attendance_status' => (string) ($attendance['status'] ?? ''),
        );
    }

    /** @return array<string,mixed> */
    private function enrollmentAt(string $brand, string $branch, int $hrmsEmployeeId, string $enrollmentIdRaw, string $templateRaw, string $eventAt): array
    {
        if (!preg_match('/^[1-9][0-9]{0,9}$/D', $enrollmentIdRaw)) {
            return array('error' => 'ENROLLMENT_REQUIRED', 'message' => 'enrollment_id is the face enrollment used at recognition.');
        }
        $row = Attendance_Database::ci()->query(
            'SELECT fe.id, fe.status, fe.consent_reference, fe.enrolled_at, fe.revoked_at, fe.updated_at,
                    fe.hrms_employee_id, fe.branch_id, ft.id AS template_id, ft.is_active, ft.created_at AS template_created_at
               FROM face_enrollments fe
               LEFT JOIN face_templates ft ON ft.enrollment_id = fe.id
              WHERE fe.id = ? AND fe.brand_id = ?
              LIMIT 1',
            array((int) $enrollmentIdRaw, $brand)
        )->getRowArray();
        if (!is_array($row) || (int) ($row['hrms_employee_id'] ?? 0) !== $hrmsEmployeeId || (string) ($row['branch_id'] ?? '') !== $branch) {
            return array('error' => 'ENROLLMENT_MISMATCH', 'message' => 'The enrollment does not belong to this employee, brand, and branch.');
        }
        if (trim((string) ($row['consent_reference'] ?? '')) === '') {
            return array('error' => 'CONSENT_MISSING', 'message' => 'The enrollment has no biometric consent reference.');
        }
        if ((string) ($row['enrolled_at'] ?? '') === '' || (string) $row['enrolled_at'] > $eventAt) {
            return array('error' => 'ENROLLMENT_NOT_YET_VALID', 'message' => 'The enrollment was created after this punch.');
        }
        if ((int) ($row['template_id'] ?? 0) <= 0 || (string) ($row['template_created_at'] ?? '') > $eventAt) {
            return array('error' => 'TEMPLATE_NOT_VALID', 'message' => 'The face template was not valid at the original punch time.');
        }
        if ($templateRaw !== '' && (string) (int) $templateRaw !== (string) (int) $row['template_id']) {
            return array('error' => 'TEMPLATE_VERSION_MISMATCH', 'message' => 'template_version does not match the enrollment template.');
        }
        $ended = (string) ($row['revoked_at'] ?? '');
        if ($ended === '' && (string) ($row['status'] ?? '') !== 'active') {
            $ended = (string) ($row['updated_at'] ?? '');
        }
        if ($ended !== '' && $ended <= $eventAt) {
            $code = (string) ($row['status'] ?? '') === 'replaced' ? 'TEMPLATE_SUPERSEDED' : 'ENROLLMENT_REVOKED';
            return array('error' => $code, 'message' => 'The face enrollment was revoked or replaced before this punch.');
        }
        if ((string) ($row['status'] ?? '') === 'active' && (int) ($row['is_active'] ?? 0) !== 1 && $ended === '') {
            return array('error' => 'TEMPLATE_NOT_VALID', 'message' => 'The face template is not active.');
        }
        return array('enrollment_id' => (int) $row['id'], 'template_id' => (int) $row['template_id']);
    }

    /** @param array<string,mixed> $hrms */
    public function eligibilityAt(string $brand, array $hrms, string $eventAt): string
    {
        $joined = trim((string) ($hrms['joined_at'] ?? ''));
        if ($joined !== '' && $joined > substr($eventAt, 0, 10)) {
            return 'not_employed';
        }
        $exit = trim((string) ($hrms['exit_date'] ?? ''));
        if ($exit !== '' && substr($exit, 0, 10) < substr($eventAt, 0, 10)) { return 'not_employed'; }
        $rows = HRMS_Database::ci()->query(
            "SELECT created_at, action_key, new_data
               FROM hrms_audit_logs
              WHERE brand_id = ? AND record_table = 'hrms_users' AND record_id = ?
                AND action_key IN ('employee.updated', 'department.employee.deactivated', 'employee.lifecycle.updated')
              ORDER BY created_at ASC, id ASC",
            array($brand, (int) $hrms['id'])
        )->getResultArray();
        $stateAtPunch = '';
        foreach ($rows as $row) {
            if ((string) ($row['created_at'] ?? '') > $eventAt) {
                continue;
            }
            $decoded = json_decode((string) ($row['new_data'] ?? ''), true);
            if (!is_array($decoded)) {
                continue;
            }
            $status = strtolower(trim((string) ($decoded['status'] ?? ($decoded['new_status'] ?? ''))));
            if ($status !== '') {
                $stateAtPunch = $status;
            }
        }
        $current = strtolower((string) ($hrms['status'] ?? ''));
        if ($stateAtPunch !== '' && $stateAtPunch !== 'active') {
            return 'inactive';
        }
        if ($current === 'active') {
            return 'active';
        }
        if ($stateAtPunch === 'active') {
            return 'historical';
        }
        return 'unknown';
    }

    private function periodLocked(string $brand, int $hrmsEmployeeId, string $eventDate): bool
    {
        $model = new HRMSAttendanceModel();
        if ($model->isMonthlyAttendanceLocked($brand, $hrmsEmployeeId, $eventDate)) {
            return true;
        }
        $daily = HRMS_Database::ci()->query(
            'SELECT approval_status FROM hrms_daily_attendance WHERE brand_id = ? AND user_id = ? AND attendance_date = ? LIMIT 1',
            array($brand, $hrmsEmployeeId, $eventDate)
        )->getRowArray();
        return is_array($daily) && strtolower((string) ($daily['approval_status'] ?? '')) === 'locked';
    }

    public function deviceAuthorized(string $brand, string $branch, string $deviceUid): bool
    {
        $row = Attendance_Database::ci()->query(
            'SELECT branch_id, status FROM attendance_devices WHERE brand_id = ? AND device_uid = ? LIMIT 1',
            array($brand, $deviceUid)
        )->getRowArray();
        return is_array($row) && (string) ($row['branch_id'] ?? '') === $branch && (string) ($row['status'] ?? '') === 'active';
    }

    private function inferDirection(\mysqli $db, int $attendanceUserId, string $brand, string $eventAt, int $maxShiftHours): string
    {
        $session = $this->openSession($db, $attendanceUserId, $brand, $eventAt, $maxShiftHours);
        return $session ? 'check_out' : '';
    }

    /** @return array<string,mixed>|null */
    private function openSession(\mysqli $db, int $attendanceUserId, string $brand, string $eventAt, int $maxShiftHours): ?array
    {
        $from = $this->shift($eventAt, -1 * $maxShiftHours);
        $sql = "SELECT id, event_date, check_in_at, brand_id
                  FROM attendance_sessions
                 WHERE user_id = ? AND status = 'open' AND check_in_at <= ? AND check_in_at >= ?";
        if ($brand !== '') {
            $sql .= ' AND brand_id = ?';
        }
        $sql .= ' ORDER BY check_in_at DESC, id DESC LIMIT 1 FOR UPDATE';
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            throw new DomainException('Unable to read the attendance session.');
        }
        if ($brand !== '') {
            $stmt->bind_param('isss', $attendanceUserId, $eventAt, $from, $brand);
        } else {
            $stmt->bind_param('iss', $attendanceUserId, $eventAt, $from);
        }
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return is_array($row) ? $row : null;
    }

    private function validActionExists(\mysqli $db, int $attendanceUserId, string $brand, string $action, string $eventDate): bool
    {
        $stmt = $db->prepare(
            "SELECT id FROM attendance_events
              WHERE user_id = ? AND brand_id = ? AND event_type = ? AND event_date = ? AND event_status = 'valid'
              LIMIT 1"
        );
        $stmt->bind_param('isss', $attendanceUserId, $brand, $action, $eventDate);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return is_array($row);
    }

    private function createSession(\mysqli $db, int $attendanceUserId, string $brand, string $branch, string $date, string $eventAt): int
    {
        $uid = 'HRMS-OFF-SESSION-' . $attendanceUserId . '-' . str_replace(array('-', ':', ' '), '', $eventAt) . '-' . bin2hex(random_bytes(4));
        $location = 'Offline face attendance';
        $stmt = $db->prepare(
            "INSERT INTO attendance_sessions
             (session_uid, user_id, brand_id, branch_id, event_date, check_in_at, check_in_location, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'open')"
        );
        $stmt->bind_param('sisssss', $uid, $attendanceUserId, $brand, $branch, $date, $eventAt, $location);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new DomainException('Unable to start the attendance session.');
        }
        $id = (int) $db->insert_id;
        $stmt->close();
        return $id;
    }

    private function completeSession(\mysqli $db, int $sessionId, string $eventAt): void
    {
        $location = 'Offline face attendance';
        $stmt = $db->prepare(
            "UPDATE attendance_sessions
                SET check_out_at = ?, check_out_location = ?, status = 'completed',
                    duration_seconds = GREATEST(0, TIMESTAMPDIFF(SECOND, check_in_at, ?))
              WHERE id = ? AND status = 'open'"
        );
        $stmt->bind_param('sssi', $eventAt, $location, $eventAt, $sessionId);
        if (!$stmt->execute() || $stmt->affected_rows !== 1) {
            $stmt->close();
            throw new DomainException('Unable to complete the attendance session.');
        }
        $stmt->close();
    }

    private function pairWaitingCheckout(\mysqli $db, int $attendanceUserId, string $brand, int $sessionId, string $attendanceDate, string $checkInAt, int $maxShiftHours): void
    {
        $until = $this->shift($checkInAt, $maxShiftHours);
        $stmt = $db->prepare(
            "SELECT id, event_at, raw_payload
               FROM attendance_events
              WHERE user_id = ? AND brand_id = ? AND event_type = 'check_out' AND event_status = 'failed'
                AND hrms_import_status = 'pending' AND event_at > ? AND event_at <= ?
              ORDER BY event_at ASC, id ASC
              LIMIT 1 FOR UPDATE"
        );
        $stmt->bind_param('isss', $attendanceUserId, $brand, $checkInAt, $until);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!is_array($row)) {
            return;
        }
        if ($this->validActionExists($db, $attendanceUserId, $brand, 'check_out', $attendanceDate)) {
            return;
        }
        $payload = json_decode((string) ($row['raw_payload'] ?? ''), true);
        if (!is_array($payload)) {
            $payload = array();
        }
        $payload['processing'] = 'stored';
        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $id = (int) $row['id'];
        $update = $db->prepare(
            "UPDATE attendance_events
                SET session_id = ?, event_date = ?, event_status = 'valid', hrms_import_status = 'pending', raw_payload = ?
              WHERE id = ?"
        );
        $update->bind_param('issi', $sessionId, $attendanceDate, $encoded, $id);
        if (!$update->execute()) {
            $update->close();
            throw new DomainException('Unable to pair the stored Check Out.');
        }
        $update->close();
        $this->completeSession($db, $sessionId, (string) $row['event_at']);
    }

    /** @param array<string,mixed> $existing */
    private function pairThisCheckout(\mysqli $db, array $existing, int $attendanceUserId, string $brand, int $maxShiftHours): bool
    {
        $session = $this->openSession($db, $attendanceUserId, $brand, (string) $existing['event_at'], $maxShiftHours);
        if (!$session) {
            return false;
        }
        $date = (string) $session['event_date'];
        if ($this->validActionExists($db, $attendanceUserId, $brand, 'check_out', $date)) {
            return false;
        }
        $payload = is_array($existing['payload'] ?? null) ? $existing['payload'] : array();
        $payload['processing'] = 'stored';
        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $sessionId = (int) $session['id'];
        $id = (int) $existing['id'];
        $update = $db->prepare(
            "UPDATE attendance_events
                SET session_id = ?, event_date = ?, event_status = 'valid', hrms_import_status = 'pending', raw_payload = ?
              WHERE id = ? AND event_status = 'failed'"
        );
        $update->bind_param('issi', $sessionId, $date, $encoded, $id);
        if (!$update->execute() || $update->affected_rows !== 1) {
            $update->close();
            return false;
        }
        $update->close();
        $this->completeSession($db, $sessionId, (string) $existing['event_at']);
        return true;
    }

    /**
     * @param array<string,mixed> $mapped
     * @param array<string,mixed> $coords
     * @param array<string,mixed> $payload
     */
    private function insertEvent(
        \mysqli $db,
        string $sourceUid,
        string $batchId,
        string $brand,
        string $branch,
        array $mapped,
        string $deviceUid,
        ?int $sessionId,
        string $eventAt,
        string $eventDate,
        string $eventType,
        array $coords,
        string $eventStatus,
        string $importStatus,
        array $payload
    ): int {
        $encoded = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $deviceUser = 'HRMS-OFF-' . (int) $mapped['attendance_user_id'];
        $code = (string) $mapped['employee_code'];
        $name = (string) $mapped['display_name'];
        $userId = (int) $mapped['attendance_user_id'];
        $lat = (string) ($coords['latitude'] ?? '');
        $lng = (string) ($coords['longitude'] ?? '');
        $sessionSql = $sessionId === null ? 'NULL' : (string) (int) $sessionId;
        $sql = "INSERT INTO attendance_events
            (source_event_uid, batch_uid, brand_id, branch_id, user_id, session_id, device_uid,
             device_user_code, employee_code_snapshot, employee_name_snapshot, timezone,
             event_at, event_date, event_type, verification_method, confidence,
             latitude, longitude, location_name, event_status, hrms_import_status, raw_payload)
            VALUES (?, ?, ?, ?, ?, {$sessionSql}, ?, ?, ?, ?, 'Asia/Kolkata', ?, ?, ?, 'face', NULL,
                    NULLIF(?, ''), NULLIF(?, ''), 'Offline face attendance', ?, ?, ?)";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            throw new DomainException('Unable to prepare the offline attendance event.');
        }
        $stmt->bind_param(
            'ssssissssssssssss',
            $sourceUid,
            $batchId,
            $brand,
            $branch,
            $userId,
            $deviceUid,
            $deviceUser,
            $code,
            $name,
            $eventAt,
            $eventDate,
            $eventType,
            $lat,
            $lng,
            $eventStatus,
            $importStatus,
            $encoded
        );
        if (!$stmt->execute()) {
            $stmt->close();
            throw new DomainException('Unable to store the offline attendance event.');
        }
        $id = (int) $db->insert_id;
        $stmt->close();
        return $id;
    }

    /** @param array<string,mixed> $mapped @return array{ok:bool,message:string} */
    private function importDay(\mysqli $db, string $brand, string $branch, array $mapped, string $eventDate, bool $historical): array
    {
        $events = $this->dayEvents($db, (int) $mapped['attendance_user_id'], $eventDate);
        if (!$events) {
            return array('ok' => false, 'message' => 'No valid events are ready to import.');
        }
        try {
            (new AttendanceEmployeeRegistry())->register($brand, (int) $mapped['hrms_employee_id']);
        } catch (Throwable $e) {
            log_message('error', 'Offline attendance registry sync failed: ' . get_class($e));
            $this->markImport($db, $events, 'failed', 'Attendance identity could not be synchronized.');
            return array('ok' => false, 'message' => 'Attendance identity could not be synchronized.');
        }
        try {
            $options = $historical ? array('historical_eligibility_verified' => true) : array();
            $import = (new HRMSAttendanceModel())->importAuthorizedFaceAttendanceEvents(
                $brand,
                $branch,
                (int) $mapped['hrms_employee_id'],
                $events,
                $options
            );
        } catch (Throwable $e) {
            log_message('error', 'Offline attendance import failed: ' . get_class($e));
            $this->markImport($db, $events, 'failed', 'Daily Attendance import failed.');
            return array('ok' => false, 'message' => 'Daily Attendance import failed.');
        }
        $ok = !empty($import['success']) && !empty($import['daily_updated']);
        $message = trim((string) ($import['message'] ?? ''));
        $this->markImport($db, $events, $ok ? 'processed' : 'failed', $ok ? '' : ($message !== '' ? $message : 'Daily Attendance was not updated.'));
        return array('ok' => $ok, 'message' => $message);
    }

    /** @param array<int,array<string,mixed>> $events */
    private function markImport(\mysqli $db, array $events, string $status, string $message): void
    {
        $stmt = $db->prepare(
            "UPDATE attendance_events
                SET hrms_import_status = ?, hrms_synced_at = NOW(), hrms_error_message = NULLIF(?, '')
              WHERE id = ?"
        );
        foreach ($events as $event) {
            $id = (int) ($event['event_id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $stmt->bind_param('ssi', $status, $message, $id);
            $stmt->execute();
        }
        $stmt->close();
    }

    /** @return array<int,array<string,mixed>> */
    private function dayEvents(\mysqli $db, int $attendanceUserId, string $date): array
    {
        $stmt = $db->prepare(
            "SELECT id AS event_id, source_event_uid, brand_id, branch_id, user_id AS factor_user_id,
                    user_id AS api_employee_id, user_id AS attendance_employee_id, device_uid, device_user_code,
                    employee_code_snapshot AS employee_code, employee_name_snapshot AS employee_name,
                    timezone, event_at, event_date, event_type, verification_method, confidence,
                    latitude, longitude, location_name, event_status, created_at
               FROM attendance_events
              WHERE user_id = ? AND event_date = ? AND event_status = 'valid'
              ORDER BY event_at ASC, id ASC"
        );
        $stmt->bind_param('is', $attendanceUserId, $date);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return is_array($rows) ? $rows : array();
    }

    /** @return array<string,mixed>|null */
    private function existingEvent(\mysqli $db, string $brand, string $sourceUid): ?array
    {
        $stmt = $db->prepare(
            'SELECT id, source_event_uid, user_id, branch_id, device_uid, event_at, event_date, event_type,
                    event_status, hrms_import_status, raw_payload
               FROM attendance_events
              WHERE brand_id = ? AND source_event_uid = ?
              LIMIT 1 FOR UPDATE'
        );
        $stmt->bind_param('ss', $brand, $sourceUid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!is_array($row)) {
            return null;
        }
        $payload = json_decode((string) ($row['raw_payload'] ?? ''), true);
        $row['payload'] = is_array($payload) ? $payload : array();
        $row['client_event_id'] = (string) ($row['payload']['event_id'] ?? '');
        return $row;
    }

    /** @param array<string,mixed> $existing @param array<string,mixed> $mapped */
    private function compareExisting(array $existing, array $mapped, string $explicitType, string $deviceUid, string $branch, string $eventAt, string $recognitionMs, int $enrollmentId): string
    {
        if ((int) ($existing['user_id'] ?? 0) !== (int) $mapped['attendance_user_id']) {
            return 'conflict';
        }
        if ((string) ($existing['branch_id'] ?? '') !== $branch || (string) ($existing['device_uid'] ?? '') !== $deviceUid) {
            return 'conflict';
        }
        $payload = is_array($existing['payload'] ?? null) ? $existing['payload'] : array();
        // Compare immutable submitted intent, not a derived direction that may
        // change when an earlier offline punch arrives.
        if (array_key_exists('client_punch_type', $payload) && (string) $payload['client_punch_type'] !== $explicitType) {
            return 'conflict';
        }
        if (!array_key_exists('client_punch_type', $payload) && !empty($payload['requested_punch_type']) && $explicitType !== '' && $explicitType !== (string) $payload['requested_punch_type']) {
            return 'conflict';
        }
        if ($enrollmentId > 0 && (int) ($payload['enrollment_id'] ?? 0) > 0 && (int) $payload['enrollment_id'] !== $enrollmentId) {
            return 'conflict';
        }
        $storedMs = (int) ($payload['recognition_time_ms'] ?? 0);
        if ($storedMs > 0 && abs($storedMs - (int) $recognitionMs) > (int) $this->limits()['timestamp_tolerance_ms']) {
            return 'conflict';
        }
        $storedAt = strtotime((string) ($existing['event_at'] ?? ''));
        $newAt = strtotime($eventAt);
        $delta = $storedAt !== false && $newAt !== false ? abs($storedAt - $newAt) : 999999;
        $online = (string) ($payload['source'] ?? '') === 'hrms_attendance_integration';
        $allowed = $online ? 90 : 1;
        if ($delta > $allowed) {
            return 'conflict';
        }
        return 'duplicate';
    }

    /** @param array<string,mixed> $record @return array{latitude:string,longitude:string} */
    private function coordinates(array $record): array
    {
        $lat = $record['latitude'] ?? null;
        $lng = $record['longitude'] ?? null;
        if (!is_numeric($lat) || !is_numeric($lng)) {
            return array('latitude' => '', 'longitude' => '');
        }
        $latValue = (float) $lat;
        $lngValue = (float) $lng;
        if ($latValue < -90 || $latValue > 90 || $lngValue < -180 || $lngValue > 180) {
            return array('latitude' => '', 'longitude' => '');
        }
        return array('latitude' => (string) $latValue, 'longitude' => (string) $lngValue);
    }

    /** @param array<string,mixed> $record @return array<string,mixed> */
    private function payload(array $record, string $batchId, string $eventId, string $recognitionMs, int $enrollmentId, int $templateId, string $direction, string $reviewCode): array
    {
        $processing = 'stored';
        if ($reviewCode === 'AMBIGUOUS_DIRECTION') {
            $processing = 'ambiguous';
        } elseif ($reviewCode === 'HISTORICAL_ELIGIBILITY_UNKNOWN') {
            $processing = 'historical_unknown';
        } elseif ($reviewCode === 'OFFLINE_WINDOW_EXCEEDED') {
            $processing = 'window';
        } elseif ($reviewCode === 'ATTENDANCE_PERIOD_LOCKED') {
            $processing = 'locked';
        } elseif ($reviewCode !== '') {
            $processing = 'review';
        }
        return array(
            'source' => 'hrms_offline_bulk',
            'schema' => 'offline_attendance_v1',
            'event_id' => $eventId,
            'batch_id' => $batchId,
            'recognition_time' => trim((string) ($record['recognition_time'] ?? '')),
            'recognition_time_ms' => (int) $recognitionMs,
            'verification_mode' => 'offline_face',
            'enrollment_id' => $enrollmentId,
            'template_version' => $templateId,
            'punch_type' => $direction,
            'requested_punch_type' => in_array($direction, array('check_in', 'check_out'), true) ? $direction : '',
            'direction_source' => in_array($direction, array('check_in', 'check_out'), true) ? 'explicit' : 'auto',
            'integrity' => 'verified',
            'processing' => $processing,
            'error_code' => $reviewCode,
            'location_provider' => $this->info($record, 'location_provider'),
            'location_accuracy' => is_numeric($record['location_accuracy'] ?? null) ? (float) $record['location_accuracy'] : null,
            'location_time_ms' => is_numeric($record['location_time_ms'] ?? null) ? (int) $record['location_time_ms'] : null,
            'prior_api_status' => $this->info($record, 'api_status'),
            'prior_failure_reason' => $this->info($record, 'failure_reason'),
            'retry_count' => is_numeric($record['retry_count'] ?? null) ? (int) $record['retry_count'] : 0,
            'client_employee_name' => $this->info($record, 'employee_name'),
        );
    }

    /** @param array<string,mixed> $record */
    private function info(array $record, string $key): string
    {
        $value = trim((string) ($record[$key] ?? ''));
        if (strlen($value) > 180) {
            $value = substr($value, 0, 180);
        }
        return $value;
    }

    /** @return array<string,mixed> */
    private function outcome(string $eventId, string $status, string $code, bool $retryable, string $message, int $attendanceEventId = 0, string $attendanceDate = '', string $punchType = '', string $processing = ''): array
    {
        return array(
            'event_id' => $eventId,
            'status' => $status,
            'attendance_event_id' => $attendanceEventId > 0 ? $attendanceEventId : null,
            'error_code' => $code !== '' ? $code : null,
            'processing_status' => $processing !== '' ? $processing : $status,
            'retryable' => $retryable,
            'attendance_date' => $attendanceDate !== '' ? $attendanceDate : null,
            'punch_type' => $punchType !== '' ? $punchType : null,
            'message' => $message,
        );
    }

    /** @return array<string,int> */
    private function limits(): array
    {
        $config = config(AttendanceExternalApi::class);
        $raw = ($config instanceof AttendanceExternalApi && isset($config->offlineBulk) && is_array($config->offlineBulk)) ? $config->offlineBulk : array();
        return array(
            'max_records' => max(1, (int) ($raw['max_records'] ?? 100)),
            'max_body_bytes' => max(1024, (int) ($raw['max_body_bytes'] ?? 1048576)),
            'max_age_days' => max(1, (int) ($raw['max_age_days'] ?? 14)),
            'future_skew_seconds' => max(0, (int) ($raw['future_skew_seconds'] ?? 120)),
            'timestamp_tolerance_ms' => max(1, (int) ($raw['timestamp_tolerance_ms'] ?? 1000)),
            'max_shift_hours' => max(1, (int) ($raw['max_shift_hours'] ?? 16)),
        );
    }

    private function shift(string $eventAt, int $hours): string
    {
        $when = new DateTimeImmutable($eventAt, new DateTimeZone('Asia/Kolkata'));
        return $when->modify(($hours >= 0 ? '+' : '') . $hours . ' hours')->format('Y-m-d H:i:s');
    }

    /** @return string|false */
    private function acquire(\mysqli $db, string $name)
    {
        $stmt = $db->prepare('SELECT GET_LOCK(?, 8)');
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_row();
        $stmt->close();
        return (isset($row[0]) && (int) $row[0] === 1) ? $name : false;
    }

    /** @param string|false $eventLock @param string|false $userLock */
    private function release(\mysqli $db, $eventLock, $userLock): void
    {
        foreach (array($eventLock, $userLock) as $name) {
            if (!is_string($name) || $name === '') {
                continue;
            }
            $stmt = $db->prepare('SELECT RELEASE_LOCK(?)');
            $stmt->bind_param('s', $name);
            $stmt->execute();
            $stmt->close();
        }
    }
}

final class AttendanceOfflineBatchException extends DomainException
{
    /** @var int */
    private $statusCode;

    /** @var string */
    private $errorCode;

    public function __construct(string $message, int $statusCode, string $errorCode)
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
        $this->errorCode = $errorCode;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }
}
