<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use App\Models\HRMS\HRMSAttendanceModel;
use App\Models\HRMS\HRMSOrganizationModel;
use Config\Attendance_Database;

/**
 * Rebuilds working sessions from stored punches and publishes Daily Attendance.
 * Raw events stay in attendance_events. Session rows are derived.
 */
final class AttendancePunchLedger
{
    /**
     * @param array<string,mixed> $mapped
     * @return array<string,mixed>
     */
    public function finalize(string $brand, string $branch, array $mapped, string $anchorDate, bool $historical): array
    {
        $userId = (int) ($mapped['attendance_user_id'] ?? 0);
        $hrmsId = (int) ($mapped['hrms_employee_id'] ?? 0);
        if ($userId <= 0 || $hrmsId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $anchorDate)) {
            return array('ok' => false, 'message' => 'Punch scope is incomplete.');
        }
        $db = Attendance_Database::connect();
        $lockName = 'hrms-punch-' . substr(hash('sha256', $brand . '|' . $userId), 0, 40);
        if (!$this->lock($db, $lockName)) {
            return array('ok' => false, 'retryable' => true, 'message' => 'This employee is already being processed.');
        }
        try {
            $currentMapping = (new AttendanceOfflinePunchService())->mapEmployee($brand, $branch, $hrmsId);
            if (isset($currentMapping['error']) || (int) ($currentMapping['attendance_user_id'] ?? 0) !== $userId) { throw new \RuntimeException('Attendance mapping changed.'); }
            $model = new HRMSAttendanceModel();
            $dayResolver = new AttendancePunchDay();
            $rows = $this->loadEvents($db, $userId, $brand, $branch, $anchorDate);
            $policy = $this->policy($brand, $hrmsId, $anchorDate);
            $input = array();
            $kept = array();
            $direct = new AttendancePendingPunchProcessor();
            foreach ($rows as $row) {
                $payload = $this->payload($row);
                $status = (string) ($row['event_status'] ?? '');
                $recover = $direct->recoverableDirect($row, $payload);
                if ($direct->isIdentificationOnly($row)) {
                    continue;
                }
                if ($status === 'duplicate' && ($payload['processing'] ?? '') !== 'repeated_scan') {
                    continue;
                }
                if (!$recover && $status === 'failed' && (empty($payload['derived_direction']) || !empty($payload['error_code']))) {
                    continue;
                }
                if (!$recover && !empty($payload['error_code']) && in_array((string) ($payload['processing'] ?? ''), array('review', 'locked', 'window', 'historical_unknown', 'direct_rejected'), true)) {
                    continue;
                }
                $eventAt = (string) $row['event_at'];
                // The previous version could assign dates across an arbitrary
                // three-day rebuild. Never silently move already published history.
                $storedDate = (string) $row['event_date'];
                $isDerived = !empty($payload['derived_direction']);
                try { $resolvedDate = $dayResolver->dateFor($brand, $hrmsId, $eventAt); } catch (\InvalidArgumentException $e) {
                    if ($direct->isDirect($row, $payload)) { $direct->review($row, 'INVALID_DIRECT_TIMESTAMP'); continue; }
                    throw $e;
                }
                if ($isDerived && $storedDate !== $resolvedDate) {
                    $resolvedDate = $storedDate;
                }
                if ($resolvedDate !== $anchorDate) {
                    continue;
                }
                if ($recover || $direct->isDirect($row, $payload)) {
                    $reason = $direct->validateDirect($row, $hrmsId);
                    if ($reason !== '') {
                        $direct->review($row, $reason, $recover);
                        continue;
                    }
                    $explicit = AttendancePendingPunchProcessor::storedDirection($row, $payload);
                    $payload['original_event_type'] = $payload['original_event_type'] ?? ($row['event_type'] ?? null);
                    $payload['source'] = 'external_device_direct';
                    $payload['direction_source'] = $explicit === '' ? 'auto' : 'explicit';
                    $payload['requested_punch_type'] = $explicit;
                    if ($recover) {
                        $payload['recovered_error_code'] = $payload['error_code'];
                        unset($payload['error_code']);
                        $payload['processing'] = 'stored';
                    }
                    $row['raw_payload'] = json_encode($payload, JSON_UNESCAPED_SLASHES);
                }
                $explicit = AttendancePendingPunchProcessor::storedDirection($row, $payload);
                $input[] = array('id' => (int) $row['id'], 'event_at' => $eventAt, 'explicit' => $explicit, 'attendance_date' => $anchorDate);
                $kept[(int) $row['id']] = $row;
            }
            if ($this->protectedDay($model, $brand, $hrmsId, $anchorDate)) {
                return array('ok' => true, 'protected' => true, 'plan' => array(), 'messages' => array($anchorDate . ' locked'));
            }
            $plan = (new AttendanceSessionInterpreter())->interpret($input, $policy);
            if (!$kept) {
                return array('ok' => true, 'plan' => $plan, 'messages' => array());
            }
            foreach ($kept as $id => $row) {
                $assigned = $plan['assigned'][$id] ?? null;
                if (!$assigned) { throw new \RuntimeException('Invalid stored attendance timestamp.'); }
                $direction = (string) $assigned['direction'];
                $exception = (string) ($assigned['exception'] ?? '');
                $storedUid = trim((string) ($row['source_event_uid'] ?? ''));
                $stableUid = $storedUid !== '' ? $storedUid : ('attendance_device:' . $id);
                $plan['by_date'][$anchorDate]['punches'][] = array(
                    'event_id' => $id,
                    'source_event_uid' => $stableUid,
                    'event_at' => (string) $row['event_at'],
                    'direction' => $direction,
                    'exception' => $exception,
                    'source' => 'external_device_direct',
                );
            }
            // Working sessions are stored in the HRMS daily calculation. Writing
            // attendance_sessions would clear session_id on the external punch
            // through the database foreign key, so this path does not touch them.
            $summary = $plan['by_date'][$anchorDate] ?? array();
            if (!$summary) { throw new \RuntimeException('No attendance calculation was produced.'); }
            $summary['branch_id'] = $branch;
            $events = $this->classifiedEvents($kept, $plan, $anchorDate);
            if ($events) { (new AttendanceEmployeeRegistry())->register($brand, $hrmsId); }
            $applied = $model->publishVerifiedSessionDay($brand, $branch, $hrmsId, $anchorDate, $events, $summary, $historical);
            if (empty($applied['updated']) && empty($applied['protected'])) {
                throw new \RuntimeException('Daily attendance was not updated.');
            }
            if (empty($applied['protected'])) {
                foreach ($kept as $row) {
                    $model->rememberDirectAttendance($row, 'processed', '');
                }
            }
            return array('ok' => true, 'protected' => !empty($applied['protected']), 'plan' => $plan, 'messages' => array());
        } catch (\Throwable $e) {
            log_message('error', 'Attendance rebuild failed: ' . $e->getMessage());
            return array('ok' => false, 'retryable' => true, 'message' => 'Working sessions could not be published. Raw punches remain available for retry.');
        } finally {
            $this->unlock($db, $lockName);
        }
    }

    /** @param array<string,mixed> $mapped */
    public function effectForEvent(array $plan, int $eventId): array
    {
        $assigned = $plan['assigned'][$eventId] ?? null;
        if (!$assigned) {
            return array('direction' => '', 'exception' => '', 'date' => '');
        }
        return array(
            'direction' => (string) ($assigned['direction'] ?? ''),
            'exception' => (string) ($assigned['exception'] ?? ''),
            'date' => (string) ($assigned['attendance_date'] ?? ''),
        );
    }

    /** @return array<string,mixed> */
    public function policy(string $brand, int $hrmsEmployeeId, string $date): array
    {
        $policy = array(
            'repeat_seconds' => 60,
            'max_shift_hours' => 16,
            'full_day_minutes' => 480,
            'half_day_minutes' => 240,
            'paid_break_minutes' => 0,
            'break_method' => 'actual_gaps',
        );
        try {
            $organization = new HRMSOrganizationModel();
            $context = $organization->getAttendanceRuleContext($brand, $hrmsEmployeeId, $date);
            if (empty($context['user'])) { throw new \RuntimeException('Employee policy context unavailable.'); }
            $config = $context['rules_by_type']['attendance_policy']['config'] ?? array();
            if (is_string($config)) {
                $decoded = json_decode($config, true);
                $config = is_array($decoded) ? $decoded : array();
            }
            if (!is_array($config)) {
                return $policy;
            }
            if (isset($config['repeat_punch_seconds'])) {
                $policy['repeat_seconds'] = max(0, (int) $config['repeat_punch_seconds']);
            }
            if (isset($config['minimum_full_day_minutes'])) {
                $policy['full_day_minutes'] = max(1, (int) $config['minimum_full_day_minutes']);
            }
            if (isset($config['minimum_half_day_minutes'])) {
                $policy['half_day_minutes'] = max(0, (int) $config['minimum_half_day_minutes']);
            }
            if (isset($config['paid_break_minutes'])) {
                $policy['paid_break_minutes'] = max(0, (int) $config['paid_break_minutes']);
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException('Unable to resolve the employee attendance policy.', 0, $e);
        }
        return $policy;
    }

    /** @return array<int,array<string,mixed>> */
    private function loadEvents(\mysqli $db, int $userId, string $brand, string $branch, string $date): array
    {
        $from = $date . ' 00:00:00';
        $to = date('Y-m-d', strtotime($date . ' +2 days')) . ' 00:00:00';
        $columns = (new AttendancePendingPunchProcessor())->eventSelect('');
        $stmt = $db->prepare("SELECT {$columns}
            FROM attendance_events WHERE user_id = ? AND brand_id = ? AND branch_id = ?
            AND ((event_at >= ? AND event_at < ?) OR event_date = ?)
            AND event_status IN ('valid','failed','duplicate') ORDER BY event_at, id");
        $stmt->bind_param('isssss', $userId, $brand, $branch, $from, $to, $date);
        if (!$stmt->execute()) { throw new \RuntimeException('Unable to read punch ledger.'); }
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** @return array<string,mixed> */
    private function payload(array $row): array
    {
        $payload = json_decode((string) ($row['raw_payload'] ?? ''), true);
        return is_array($payload) ? $payload : array();
    }

    /**
     * Classified punches for the HRMS mirror. The source event_type and
     * event_status are not required and are not written back.
     *
     * @param array<int,array<string,mixed>> $kept
     * @param array<string,mixed> $plan
     * @return array<int,array<string,mixed>>
     */
    private function classifiedEvents(array $kept, array $plan, string $date): array
    {
        $events = array();
        foreach ($plan['assigned'] as $id => $assigned) {
            $direction = (string) ($assigned['direction'] ?? '');
            if (!in_array($direction, array('check_in', 'check_out'), true)) { continue; }
            if ((string) ($assigned['exception'] ?? '') !== '') { continue; }
            if ((string) ($assigned['attendance_date'] ?? $date) !== $date) { continue; }
            $row = $kept[(int) $id] ?? null;
            if (!$row) { continue; }
            $storedUid = trim((string) ($row['source_event_uid'] ?? ''));
            $events[] = array(
                'event_id' => (int) $id,
                'source_event_uid' => $storedUid !== '' ? $storedUid : ('attendance_device:' . (int) $id),
                'brand_id' => (string) ($row['brand_id'] ?? ''),
                'branch_id' => (string) ($row['branch_id'] ?? ''),
                'factor_user_id' => (int) ($row['user_id'] ?? 0),
                'api_employee_id' => (int) ($row['user_id'] ?? 0),
                'attendance_employee_id' => (int) ($row['user_id'] ?? 0),
                'device_uid' => $row['device_uid'] ?? null,
                'employee_code' => $row['employee_code_snapshot'] ?? null,
                'employee_name' => $row['employee_name_snapshot'] ?? null,
                'event_at' => (string) ($row['event_at'] ?? ''),
                'event_date' => $date,
                'event_type' => $direction,
                'event_status' => 'valid',
                'verification_method' => $row['verification_method'] ?? null,
                'confidence' => $row['confidence'] ?? null,
                'latitude' => $row['latitude'] ?? null,
                'longitude' => $row['longitude'] ?? null,
                'location_name' => $row['location_name'] ?? null,
                'created_at' => $row['created_at'] ?? null,
            );
        }
        usort($events, static function (array $left, array $right): int {
            return strcmp((string) $left['event_at'], (string) $right['event_at']) ?: ((int) $left['event_id'] <=> (int) $right['event_id']);
        });
        return $events;
    }

    private function protectedDay(HRMSAttendanceModel $model, string $brand, int $hrmsId, string $date): bool
    {
        return $model->isVerifiedSessionDayProtected($brand, $hrmsId, $date);
    }

    private function lock(\mysqli $db, string $name): bool
    {
        $stmt = $db->prepare('SELECT GET_LOCK(?, 8)');
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_row();
        $stmt->close();
        return isset($row[0]) && (int) $row[0] === 1;
    }

    private function unlock(\mysqli $db, string $name): void
    {
        $stmt = $db->prepare('SELECT RELEASE_LOCK(?)');
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $stmt->close();
    }
}
