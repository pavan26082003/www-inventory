<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use Config\Attendance_Database;
use App\Models\HRMS\HRMSAttendanceModel;
use DateTimeImmutable;
use DateTimeZone;

/** Polls the existing raw ledger. Direct inserts are a trusted-device boundary,
 * not a substitute for the authenticated and signed external APIs. */
final class AttendancePendingPunchProcessor
{
    /** @var array<string,bool> */
    private $columns = array();
    /** @var array<int,bool> */
    private $identityMatches = array();

    public function eventSelect(string $alias = 'e'): string
    {
        $prefix = $alias === '' ? '' : $alias . '.';
        $kind = $this->hasColumn('attendance_events', 'record_kind') ? ', ' . $prefix . 'record_kind' : '';
        return $prefix . 'id, ' . $prefix . 'user_id, ' . $prefix . 'brand_id, ' . $prefix . 'branch_id, ' . $prefix . 'device_uid, ' . $prefix . 'source_event_uid, ' . $prefix . 'event_at, ' . $prefix . 'event_date, ' . $prefix . 'event_type, ' . $prefix . 'event_status, ' . $prefix . 'hrms_import_status, ' . $prefix . 'raw_payload' . $kind;
    }

    /** Face-identification rows are attendance only when a successful employee-identity comparison is stored. */
    public function isIdentificationOnly(array $row): bool
    {
        if (strtolower(trim((string) ($row['record_kind'] ?? 'attendance'))) !== 'face_identification') {
            return false;
        }
        return !$this->hasEmployeeIdentityMatch((int) ($row['id'] ?? 0));
    }

    public function isDirect(array $row, array $payload): bool
    {
        if (!empty($payload['derived_direction'])) { return false; }
        if (($payload['source'] ?? '') === 'external_device_direct') { return true; }
        return !in_array((string) ($payload['source'] ?? ''), array('hrms_offline_bulk', 'hrms_attendance_integration', 'hrms_face_attendance'), true)
            && !in_array((string) ($row['hrms_import_status'] ?? ''), array('processed','skipped'), true);
    }

    public function validateDirect(array $row, int $employeeId): string
    {
        $brand = (string) ($row['brand_id'] ?? '');
        $branch = (string) ($row['branch_id'] ?? '');
        $eventAt = (string) ($row['event_at'] ?? '');
        $when = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $eventAt, new DateTimeZone('Asia/Kolkata'));
        if (!$when || $when->format('Y-m-d H:i:s') !== $eventAt || $when->getTimestamp() > time() + 120) {
            return 'INVALID_DIRECT_TIMESTAMP';
        }
        if (!in_array((string) ($row['event_type'] ?? ''), array('', 'unknown', 'punch', 'check_in', 'check_out', 'break_in', 'break_out'), true)) {
            return 'DIRECT_DIRECTION_MUST_BE_NEUTRAL';
        }
        $uid = trim((string) ($row['source_event_uid'] ?? ''));
        if (strlen($uid) > 120) { return 'DIRECT_EVENT_UID_REQUIRED'; }
        $offline = new AttendanceOfflinePunchService();
        $mapped = $offline->mapEmployee($brand, $branch, $employeeId);
        if (isset($mapped['error']) || (int) ($mapped['attendance_user_id'] ?? 0) !== (int) ($row['user_id'] ?? 0)) {
            return 'DIRECT_EMPLOYEE_SCOPE_INVALID';
        }
        // A direct insert is admitted through the trusted database writer, not
        // the signed HTTP device contract. An omitted device is valid. A device
        // that is registered must still be active and belong to this branch.
        $deviceUid = trim((string) ($row['device_uid'] ?? ''));
        if ($deviceUid !== '') {
            $device = Attendance_Database::ci()->query('SELECT branch_id, status FROM attendance_devices WHERE brand_id = ? AND device_uid = ? LIMIT 1', array($brand, $deviceUid))->getRowArray();
            if ($device && ((string) $device['branch_id'] !== $branch || (string) $device['status'] !== 'active')) { return 'DIRECT_DEVICE_UNAUTHORIZED'; }
        }
        $eligible = $offline->eligibilityAt($brand, $mapped['hrms'], $eventAt);
        if (!in_array($eligible, array('active','historical'), true)) { return 'DIRECT_EMPLOYEE_ELIGIBILITY_' . strtoupper($eligible); }
        if ($uid !== '') {
            $earlier = Attendance_Database::ci()->query('SELECT id FROM attendance_events WHERE brand_id = ? AND source_event_uid = ? AND id < ? LIMIT 1', array($brand, $uid, (int) $row['id']))->getRowArray();
            if ($earlier) { return 'DIRECT_EVENT_UID_ALREADY_USED'; }
        }
        return '';
    }

    public function review(array $row, string $reason, bool $final = false): void
    {
        unset($final);
        // The external punch stays exactly as inserted. The diagnostic lives
        // in HRMS and stops the same rejected row from being retried forever.
        (new HRMSAttendanceModel())->rememberDirectAttendance(
            $row,
            'skipped',
            'Direct attendance punch was not imported: ' . $reason . '.'
        );
    }

    /** Only rows rejected by the previous direct-import compatibility checks.
     * Never revive a failed face verification, void, duplicate or locked event. */
    public function recoverableDirect(array $row, array $payload): bool
    {
        return (string) ($row['event_status'] ?? '') === 'failed'
            && (string) ($row['hrms_import_status'] ?? '') === 'skipped'
            && ($payload['processing'] ?? '') === 'direct_rejected'
            && empty($payload['derived_direction'])
            && !in_array((string) ($payload['source'] ?? ''), array('hrms_offline_bulk', 'hrms_attendance_integration', 'hrms_face_attendance'), true)
            && in_array((string) ($payload['error_code'] ?? ''), array('DIRECT_DIRECTION_MUST_BE_NEUTRAL', 'DIRECT_DEVICE_UNAUTHORIZED', 'DIRECT_EVENT_UID_REQUIRED'), true);
    }

    /** Preserve explicit historical directions; neutral captures are paired by time. */
    public static function storedDirection(array $row, array $payload): string
    {
        if (($payload['direction_source'] ?? '') === 'auto') { return ''; }
        $type = strtolower(trim((string) ($payload['requested_punch_type'] ?? '')));
        if ($type === '') { $type = (string) ($row['event_type'] ?? ''); }
        if ($type === 'break_out') { return 'check_out'; }
        if ($type === 'break_in') { return 'check_in'; }
        return in_array($type, array('check_in','check_out'), true) ? $type : '';
    }

    /** Read the selected period only. Published snapshots avoid rebuilding the
     * same processed day on every refresh. No blanket status reset. */
    private function recoveryGroups(string $brand, string $branch, string $from, string $to, int $limit, int $employee = 0): array
    {
        if ($from === '' || $to === '') { return array(); }
        $db = Attendance_Database::ci();
        $args = array($brand, $from . ' 00:00:00', (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d') . ' 16:00:00');
        $where = "e.brand_id = ? AND e.event_at >= ? AND e.event_at < ? AND ((e.event_status = 'valid' AND e.hrms_import_status IN ('processed','skipped','unmatched')) OR (e.event_status = 'failed' AND e.hrms_import_status = 'skipped'))";
        if ($branch !== '') { $where .= ' AND e.branch_id = ?'; $args[] = $branch; }
        if ($employee > 0) { $where .= ' AND u.hrms_employee_id = ?'; $args[] = $employee; }
        
        $model = new HRMSAttendanceModel(); $resolver = new AttendancePunchDay(); $offline = new AttendanceOfflinePunchService();
        $groups = array(); $snapshots = array(); $mappings = array();
        $cursor = 0;
        do {
        $pageArgs = $args; $pageArgs[] = $cursor;
        $rows = $db->query('SELECT ' . $this->eventSelect('e') . ', u.hrms_employee_id FROM attendance_events e JOIN users u ON u.id = e.user_id WHERE ' . $where . $this->attendanceIntentSql('e') . ' AND e.id > ? ORDER BY e.id LIMIT 500', $pageArgs)->getResultArray();
        foreach ($rows as $row) {
            $cursor = (int) $row['id'];
            $payload = json_decode((string) ($row['raw_payload'] ?? ''), true);
            $payload = is_array($payload) ? $payload : array();
            if ($this->isIdentificationOnly($row)) { continue; }
            $recover = $this->recoverableDirect($row, $payload);
            if ($row['event_status'] !== 'valid' && !$recover) { continue; }
            if (!$recover && !empty($payload['error_code'])) { continue; }
            $id = (int) $row['hrms_employee_id']; $br = (string) $row['branch_id'];
            if ($id <= 0 || $br === '') { continue; }
            try { $date = !empty($payload['derived_direction']) ? (string) $row['event_date'] : $resolver->dateFor($brand, $id, (string) $row['event_at']); }
            catch (\InvalidArgumentException $e) { continue; }
            if ($date < $from || $date > $to) { continue; }
            $key = $brand . '|' . $br . '|' . $id . '|' . $date;
            if (isset($groups[$key])) { continue; }
            if (!array_key_exists($key, $snapshots)) { $snapshots[$key] = $model->verifiedSessionRecoveryState($brand, $id, $date); }
            if ($snapshots[$key]['protected'] || isset($snapshots[$key]['ids'][(int) $row['id']])) { continue; }
            if ($this->settled($model, $row)) { continue; }
            $mappingKey = $br . '|' . $id;
            if (!isset($mappings[$mappingKey])) { $mappings[$mappingKey] = $offline->mapEmployee($brand, $br, $id); }
            $mapped = $mappings[$mappingKey];
            if (isset($mapped['error']) || (int) ($mapped['attendance_user_id'] ?? 0) !== (int) $row['user_id']) { continue; }
            if ($recover || $this->isDirect($row, $payload)) {
                $reason = $this->validateDirect($row, $id);
                if ($reason !== '') {
                    if ($recover) { $this->review($row, $reason, true); }
                    continue;
                }
            }
            $groups[$key] = array('brand' => $brand, 'branch' => $br, 'date' => $date, 'mapped' => $mapped, 'historical' => strtolower((string) ($mapped['hrms']['status'] ?? '')) !== 'active');
            if (count($groups) >= $limit) { return $groups; }
        }
        } while (count($rows) === 500);
        return $groups;
    }

    /** Conservative, bounded, read-only backlog check. A DB failure is not an empty queue. */
    public function hasPending(string $brand, string $branch = '', string $from = '', string $to = '', int $employee = 0): bool
    {
        if ($brand === '') { throw new \InvalidArgumentException('Brand is required for pending punch checks.'); }
        $db = Attendance_Database::ci();
        $where = array('e.brand_id = ?', "(e.hrms_import_status IS NULL OR e.hrms_import_status IN ('pending','failed'))", "e.event_status IN ('valid','duplicate','failed')");
        $intent = $this->attendanceIntentSql('e');
        $args = array($brand);
        if ($branch !== '') { $where[] = 'e.branch_id = ?'; $args[] = $branch; }
        if ($employee > 0) { $where[] = 'e.user_id IN (SELECT id FROM users WHERE brand_id = ? AND hrms_employee_id = ?)'; $args[] = $brand; $args[] = $employee; }
        $select = 'SELECT ' . $this->eventSelect('e') . ', u.hrms_employee_id FROM attendance_events e LEFT JOIN users u ON u.id = e.user_id WHERE ' . implode(' AND ', $where) . $intent;
        if ($from === '' || $to === '') {
            $rows = $db->query($select . ' ORDER BY e.id LIMIT 501', $args)->getResultArray();
            return $this->anyNeedsCalculation($brand, $rows, '', '') || count($rows) >= 501;
        }
        $next = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d');
        // Interior calendar days cannot resolve outside the requested period. Only
        // the first calendar day and the following morning need shift resolution.
        $interior = $args;
        $interior[] = (new DateTimeImmutable($from))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
        $interior[] = $next . ' 00:00:00';
        $interiorRows = $db->query($select . ' AND e.event_at >= ? AND e.event_at < ? ORDER BY e.id LIMIT 501', $interior)->getResultArray();
        if ($this->anyNeedsCalculation($brand, $interiorRows, $from, $to) || count($interiorRows) >= 501) { return true; }
        $args[] = $from . ' 00:00:00'; $args[] = (new DateTimeImmutable($from))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
        $args[] = $next . ' 00:00:00'; $args[] = $next . ' 16:00:00';
        $rows = $db->query($select . ' AND ((e.event_at >= ? AND e.event_at < ?) OR (e.event_at >= ? AND e.event_at < ?)) ORDER BY e.id LIMIT 501', $args)->getResultArray();
        if ($this->anyNeedsCalculation($brand, $rows, $from, $to)) { return true; }
        // Never certify a month clear when the bounded edge scan was exhausted.
        return count($rows) >= 501 || (bool) $this->recoveryGroups($brand, $branch, $from, $to, 1, $employee);
    }

    /** Bounded pending scan; each affected employee/day is rebuilt once per run. */
    public function process(int $limit = 500, string $brand = '', string $branch = '', string $from = '', string $to = '', int $employee = 0): array
    {
        if ($brand === '') { throw new \InvalidArgumentException('Brand is required for punch processing.'); }
        $limit = max(1, min(5000, $limit));
        $summary = array('scanned' => 0, 'imported' => 0, 'protected' => 0, 'failed' => 0, 'review' => 0, 'remaining' => false, 'errors' => array());
        $db = Attendance_Database::ci();
        $where = array("((e.hrms_import_status IS NULL OR e.hrms_import_status IN ('pending','failed')) OR (e.event_status = 'failed' AND e.hrms_import_status = 'skipped' AND e.raw_payload LIKE '%direct_rejected%' AND (e.raw_payload LIKE '%DIRECT_EVENT_UID_REQUIRED%' OR e.raw_payload LIKE '%DIRECT_DEVICE_UNAUTHORIZED%' OR e.raw_payload LIKE '%DIRECT_DIRECTION_MUST_BE_NEUTRAL%')))", "e.event_status IN ('valid','duplicate','failed')");
        $args = array();
        if ($brand !== '') { $where[] = 'e.brand_id = ?'; $args[] = $brand; }
        if ($branch !== '') { $where[] = 'e.branch_id = ?'; $args[] = $branch; }
        if ($employee > 0) { $where[] = 'u.hrms_employee_id = ?'; $args[] = $employee; }
        if ($from !== '') { $where[] = 'e.event_at >= ?'; $args[] = $from . ' 00:00:00'; }
        if ($to !== '') { $where[] = 'e.event_at < ?'; $args[] = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d') . ' 16:00:00'; }
        $rows = $db->query('SELECT ' . $this->eventSelect('e') . ', u.hrms_employee_id FROM attendance_events e LEFT JOIN users u ON u.id = e.user_id WHERE ' . implode(' AND ', $where) . $this->attendanceIntentSql('e') . ' ORDER BY e.event_at, e.id LIMIT ' . $limit, $args)->getResultArray();
        $groups = array();
        $snapshots = array();
        $dayResolver = new AttendancePunchDay();
        $offline = new AttendanceOfflinePunchService();
        $model = new HRMSAttendanceModel();
        foreach ($rows as $row) {
            $summary['scanned']++;
            try {
                $payload = json_decode((string) ($row['raw_payload'] ?? ''), true);
                $payload = is_array($payload) ? $payload : array();
                if ($this->isIdentificationOnly($row)) { continue; }
                if ($this->settled($model, $row)) { continue; }
                // Previously rejected security/eligibility events must not
                // become valid merely because a scheduled job runs.
                if ((string) $row['event_status'] === 'failed' && (empty($payload['derived_direction']) || !empty($payload['error_code'])) && !$this->recoverableDirect($row, $payload)) {
                    $this->review($row, (string) ($payload['error_code'] ?? 'RAW_EVENT_NOT_VALID'));
                    $summary['review']++;
                    continue;
                }
                if ((string) $row['event_status'] === 'duplicate' && ($payload['processing'] ?? '') !== 'repeated_scan') {
                    $this->review($row, 'DUPLICATE_RAW_EVENT');
                    $summary['review']++;
                    continue;
                }
                $b = (string) $row['brand_id']; $br = (string) $row['branch_id'];
                $hrmsId = (int) ($row['hrms_employee_id'] ?? 0);
                $mapped = $hrmsId > 0 ? $offline->mapEmployee($b, $br, $hrmsId) : array('error' => 'EMPLOYEE_MAPPING_INVALID');
                if (isset($mapped['error']) || (int) ($mapped['attendance_user_id'] ?? 0) !== (int) $row['user_id']) {
                    $this->review($row, 'RAW_EMPLOYEE_SCOPE_INVALID'); $summary['review']++; continue;
                }
                $date = !empty($payload['derived_direction']) ? (string) $row['event_date'] : $dayResolver->dateFor($b, $hrmsId, (string) $row['event_at']);
                // A scoped UI refresh may read the next calendar morning only
                // for an overnight shift, not another attendance date.
                if (($from !== '' && $date < $from) || ($to !== '' && $date > $to)) { continue; }
                $key = $b . '|' . $br . '|' . $hrmsId . '|' . $date;
                if (!array_key_exists($key, $snapshots)) { $snapshots[$key] = $model->verifiedSessionRecoveryState($b, $hrmsId, $date); }
                if (!empty($snapshots[$key]['protected']) || isset($snapshots[$key]['ids'][(int) $row['id']])) { continue; }
                $recoverable = $this->recoverableDirect($row, $payload);
                if ($this->isDirect($row, $payload) || $recoverable) {
                    $reason = $this->validateDirect($row, $hrmsId);
                    if ($reason !== '') { $this->review($row, $reason, $recoverable); $summary['review']++; continue; }
                }
                $groups[$key] = array('brand' => $b, 'branch' => $br, 'date' => $date, 'mapped' => $mapped, 'historical' => strtolower((string) ($mapped['hrms']['status'] ?? '')) !== 'active');
            } catch (\Throwable $e) {
                $summary['failed']++; $summary['errors'][] = 'Raw event ' . (int) $row['id'] . ' remains pending.';
                log_message('error', 'Attendance pending validation: ' . $e->getMessage());
            }
        }
        if ($from !== '' && $to !== '') {
            $groups += $this->recoveryGroups($brand, $branch, $from, $to, $limit, $employee);
        }
        $ledger = new AttendancePunchLedger();
        foreach ($groups as $group) {
            try {
                $result = $ledger->finalize($group['brand'], $group['branch'], $group['mapped'], $group['date'], $group['historical']);
                if (empty($result['ok']) || (empty($result['protected']) && empty($result['plan']['by_date'][$group['date']]))) { throw new \RuntimeException((string) ($result['message'] ?? 'Punch rebuild did not produce a day.')); }
                if (!empty($result['protected'])) { $summary['protected']++; }
                else { $summary['imported']++; }
            } catch (\Throwable $e) {
                $summary['failed']++;
                $summary['errors'][] = 'Employee-day ' . (int) $group['mapped']['hrms_employee_id'] . ' / ' . $group['date'] . ' remains pending.';
                log_message('error', 'Attendance pending rebuild: ' . $e->getMessage());
            }
        }
        $summary['remaining'] = $this->hasPending($brand, $branch, $from, $to, $employee);
        return $summary;
    }

    private function settled(HRMSAttendanceModel $model, array $row): bool
    {
        $status = $model->directAttendanceDisposition((string) ($row['brand_id'] ?? ''), (int) ($row['id'] ?? 0));
        return in_array($status, array('processed', 'skipped', 'failed'), true);
    }

    /** @param array<int,array<string,mixed>> $rows */
    private function anyNeedsCalculation(string $brand, array $rows, string $from, string $to): bool
    {
        $model = new HRMSAttendanceModel();
        $resolver = new AttendancePunchDay();
        $snapshots = array();
        foreach ($rows as $row) {
            if ($this->isIdentificationOnly($row)) { continue; }
            if ($this->settled($model, $row)) { continue; }
            $payload = json_decode((string) ($row['raw_payload'] ?? ''), true);
            $payload = is_array($payload) ? $payload : array();
            $hrmsId = (int) ($row['hrms_employee_id'] ?? 0);
            if ($hrmsId <= 0) { return true; }
            try {
                $date = !empty($payload['derived_direction']) ? (string) ($row['event_date'] ?? '') : $resolver->dateFor($brand, $hrmsId, (string) ($row['event_at'] ?? ''));
            } catch (\Throwable $e) {
                return true;
            }
            if ($from !== '' && ($date < $from || $date > $to)) { continue; }
            $key = $brand . '|' . (string) ($row['branch_id'] ?? '') . '|' . $hrmsId . '|' . $date;
            if (!isset($snapshots[$key])) { $snapshots[$key] = $model->verifiedSessionRecoveryState($brand, $hrmsId, $date); }
            if (!empty($snapshots[$key]['protected']) || isset($snapshots[$key]['ids'][(int) ($row['id'] ?? 0)])) { continue; }
            return true;
        }
        return false;
    }

    private function hasColumn(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (isset($this->columns[$key])) { return $this->columns[$key]; }
        if (!preg_match('/^[a-z_]+$/', $table) || !preg_match('/^[a-z_]+$/', $column)) { return false; }
        $row = Attendance_Database::ci()->query(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
            array($table, $column)
        )->getRowArray();
        return $this->columns[$key] = (bool) $row;
    }

    private function hasEmployeeIdentityMatch(int $eventId): bool
    {
        if ($eventId <= 0) { return false; }
        if (isset($this->identityMatches[$eventId])) { return $this->identityMatches[$eventId]; }
        if (!$this->hasColumn('comparison_logs', 'attendance_event_id')) {
            return $this->identityMatches[$eventId] = false;
        }
        $row = Attendance_Database::ci()->query(
            "SELECT id FROM comparison_logs WHERE attendance_event_id = ? AND is_match = 1 AND mode = 'live' AND context = 'employee_identity' LIMIT 1",
            array($eventId)
        )->getRowArray();
        return $this->identityMatches[$eventId] = (bool) $row;
    }

    /** Keep identification-only captures out of the attendance queue. */
    private function attendanceIntentSql(string $alias): string
    {
        if (!$this->hasColumn('attendance_events', 'record_kind') || !$this->hasColumn('comparison_logs', 'attendance_event_id')) {
            return '';
        }
        return " AND ({$alias}.record_kind <> 'face_identification' OR EXISTS (SELECT 1 FROM comparison_logs c WHERE c.attendance_event_id = {$alias}.id AND c.is_match = 1 AND c.mode = 'live' AND c.context = 'employee_identity'))";
    }
}
