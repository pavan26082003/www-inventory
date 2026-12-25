<?php

namespace App\Models\HRMS;

use Config\Tracking_Database;
use Throwable;

/**
 * HRMS Work Presence — availability/location while HRMS is open.
 *
 * Independent of Attendance punches and of Field Operations assignment evidence.
 * PHP 7.4 compatible.
 */
class HRMSWorkPresenceModel extends HRMSBaseModel
{
    public function isFieldAgentEnabled($brandId, int $hrmsUserId): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $hrmsUserId <= 0 || !$this->safeTableExistsLocal('hrms_field_employee_profiles')) {
            return false;
        }
        $row = $this->fetchOne(
            "SELECT id FROM hrms_field_employee_profiles
             WHERE brand_id = ? AND user_id = ? AND status = 'active'
             LIMIT 1",
            array($brandId, $hrmsUserId)
        );
        return !empty($row);
    }

    /**
     * Resolve Work Presence policy for the authenticated employee only.
     * Never uses client-supplied identity.
     */
    public function resolvePolicy($brandId, int $hrmsUserId, array $context = array()): array
    {
        $empty = array(
            'eligible' => false,
            'mode' => 'none',
            'purpose' => '',
            'presence_enabled' => false,
            'gps_required' => false,
            'continuous_gps' => false,
            'heartbeat_interval_seconds' => 60,
            'location_interval_seconds' => 30,
            'stale_after_seconds' => 180,
            'offline_after_seconds' => 300,
            'remote_revalidate_seconds' => 1800,
            'message' => 'Work Presence is not enabled for this account.',
        );

        $userType = strtolower(trim((string) ($context['user_type'] ?? '')));
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $hrmsUserId <= 0) {
            return $empty;
        }
        if (in_array($userType, array('brand_admin', 'admin', 'owner', 'system'), true) && $userType !== 'employee') {
            $empty['message'] = 'Work Presence is only for authenticated employees.';
            return $empty;
        }

        $users = $this->tableName('users');
        $employee = $this->fetchOne(
            "SELECT id, brand_id, user_type, status, employee_code, display_name
             FROM {$users}
             WHERE id = ? AND brand_id = ?
             LIMIT 1",
            array($hrmsUserId, $brandId)
        );
        if (empty($employee) || (string) ($employee['user_type'] ?? '') !== 'employee' || (string) ($employee['status'] ?? '') !== 'active') {
            $empty['message'] = 'Work Presence requires an active Employee Master record.';
            return $empty;
        }

        $isFieldAgent = $this->isFieldAgentEnabled($brandId, $hrmsUserId);
        $isRemote = $this->isRemoteWorkProfile($brandId, $hrmsUserId);

        if ($isFieldAgent) {
            $assignmentActive = $this->hasActiveAssignmentTracking($brandId, $hrmsUserId);
            $openPresence = $this->findOpenPresenceSession($brandId, $hrmsUserId);
            return array(
                'eligible' => true,
                'mode' => 'field',
                'purpose' => 'field_presence',
                'presence_enabled' => true,
                'gps_required' => true,
                'continuous_gps' => !$assignmentActive,
                'heartbeat_interval_seconds' => 45,
                'location_interval_seconds' => 20,
                'stale_after_seconds' => 120,
                'offline_after_seconds' => 180,
                'remote_revalidate_seconds' => 0,
                'assignment_tracking_active' => $assignmentActive,
                'open_presence' => $openPresence,
                'reference_type' => 'hrms_work_presence',
                'reference_id' => (string) $hrmsUserId,
                'source_module' => 'hrms',
                'message' => $assignmentActive
                    ? 'Field work tracking is active. Presence GPS is paused until End Work.'
                    : 'Field Presence is active while HRMS is open.',
            );
        }

        if ($isRemote) {
            $openPresence = $this->findOpenPresenceSession($brandId, $hrmsUserId);
            return array(
                'eligible' => true,
                'mode' => 'remote',
                'purpose' => 'remote_presence',
                'presence_enabled' => true,
                'gps_required' => true,
                'continuous_gps' => false,
                'heartbeat_interval_seconds' => 90,
                'location_interval_seconds' => 1800,
                'stale_after_seconds' => 240,
                'offline_after_seconds' => 360,
                'remote_revalidate_seconds' => 1800,
                'assignment_tracking_active' => false,
                'open_presence' => $openPresence,
                'reference_type' => 'hrms_work_presence',
                'reference_id' => (string) $hrmsUserId,
                'source_module' => 'hrms',
                'message' => 'Remote Presence uses heartbeat plus occasional location verification.',
            );
        }

        $empty['mode'] = 'office';
        $empty['message'] = 'Office work profile does not use browser Work Presence.';
        return $empty;
    }

    /**
     * Authoritative remote/hybrid classification from Attendance special profiles
     * and approved WFH requests. Does not create or read attendance punches.
     */
    public function isRemoteWorkProfile($brandId, int $hrmsUserId): bool
    {
        $profiles = 'hrms_employee_attendance_profiles';
        if ($this->safeTableExistsLocal($profiles)) {
            $row = $this->fetchOne(
                "SELECT profile_type FROM {$profiles}
                 WHERE brand_id = ? AND user_id = ? AND status = 'active'
                   AND profile_type IN ('remote','work_from_home','wfh','hybrid','flexible')
                 LIMIT 1",
                array($brandId, $hrmsUserId)
            );
            if (!empty($row)) {
                return true;
            }
        }

        $requests = 'hrms_requests';
        $today = date('Y-m-d');
        if ($this->safeTableExistsLocal($requests)) {
            $req = $this->fetchOne(
                "SELECT id FROM {$requests}
                 WHERE brand_id = ? AND user_id = ? AND request_type = 'work_from_home'
                   AND status = 'approved'
                   AND from_date <= ?
                   AND COALESCE(to_date, from_date) >= ?
                 LIMIT 1",
                array($brandId, $hrmsUserId, $today, $today)
            );
            if (!empty($req)) {
                return true;
            }
        }

        return false;
    }

    public function findOpenPresenceSession($brandId, int $hrmsUserId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $hrmsUserId <= 0) {
            return array();
        }
        $row = $this->trackingFetchOne(
            "SELECT id, session_no, status, purpose, last_lat, last_lng, last_seen_at, last_heartbeat_at,
                    TIMESTAMPDIFF(SECOND, COALESCE(last_heartbeat_at, last_seen_at, started_at), NOW()) AS heartbeat_age_seconds,
                    TIMESTAMPDIFF(SECOND, COALESCE(last_seen_at, last_heartbeat_at, started_at), NOW()) AS location_age_seconds
             FROM tracking_sessions
             WHERE brand_id = ?
               AND hrms_user_id = ?
               AND source_module = 'hrms'
               AND reference_type = 'hrms_work_presence'
               AND status IN ('active','paused')
             ORDER BY id DESC
             LIMIT 1",
            array($brandId, $hrmsUserId)
        );
        return is_array($row) ? $row : array();
    }

    public function pauseOpenPresence($brandId, int $hrmsUserId): bool
    {
        $session = $this->findOpenPresenceSession($brandId, $hrmsUserId);
        $id = (int) ($session['id'] ?? 0);
        if ($id <= 0) {
            return false;
        }
        return $this->trackingUpdateSession($id, array('status' => 'paused'));
    }

    public function resumeOpenPresence($brandId, int $hrmsUserId): array
    {
        $session = $this->findOpenPresenceSession($brandId, $hrmsUserId);
        $id = (int) ($session['id'] ?? 0);
        if ($id <= 0) {
            return array();
        }
        $this->trackingUpdateSession($id, array(
            'status' => 'active',
            'last_heartbeat_at' => $this->istNow(),
        ));
        $session['status'] = 'active';
        return $session;
    }

    public function endOpenPresence($brandId, int $hrmsUserId): bool
    {
        $session = $this->findOpenPresenceSession($brandId, $hrmsUserId);
        $id = (int) ($session['id'] ?? 0);
        if ($id <= 0) {
            return false;
        }
        return $this->trackingUpdateSession($id, array(
            'status' => 'completed',
            'ended_at' => $this->istNow(),
        ));
    }

    public function presenceSnapshotForEmployee($brandId, int $hrmsUserId): array
    {
        $session = $this->findOpenPresenceSession($brandId, $hrmsUserId);
        return $this->normalizePresenceSession($session);
    }

    /**
     * @param int[] $hrmsUserIds
     * @return array<int,array>
     */
    public function presenceSnapshotsForEmployees($brandId, array $hrmsUserIds): array
    {
        $ids = array();
        foreach ($hrmsUserIds as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || empty($ids)) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge(array($brandId), $ids);
        $rows = $this->trackingFetchAll(
            "SELECT id, hrms_user_id, session_no, status, purpose, last_lat, last_lng, last_seen_at, last_heartbeat_at,
                    TIMESTAMPDIFF(SECOND, COALESCE(last_heartbeat_at, last_seen_at, started_at), NOW()) AS heartbeat_age_seconds,
                    TIMESTAMPDIFF(SECOND, COALESCE(last_seen_at, last_heartbeat_at, started_at), NOW()) AS location_age_seconds
             FROM tracking_sessions
             WHERE brand_id = ?
               AND source_module = 'hrms'
               AND reference_type = 'hrms_work_presence'
               AND status IN ('active','paused')
               AND hrms_user_id IN ({$placeholders})
             ORDER BY id DESC",
            $params
        );
        $out = array();
        foreach ($rows as $row) {
            $uid = (int) ($row['hrms_user_id'] ?? 0);
            if ($uid > 0 && !isset($out[$uid])) {
                $out[$uid] = $this->normalizePresenceSession($row);
            }
        }
        return $out;
    }

    public function normalizePresenceSession(array $session): array
    {
        if (empty($session)) {
            return array();
        }
        $hbAge = (int) ($session['heartbeat_age_seconds'] ?? 999999);
        $locAge = (int) ($session['location_age_seconds'] ?? 999999);
        if ($hbAge < 0 || $hbAge > 172800) {
            $hbAge = 999999;
        }
        if ($locAge < 0 || $locAge > 172800) {
            $locAge = 999999;
        }
        $hasGps = $session['last_lat'] !== null && $session['last_lat'] !== '' && $session['last_lng'] !== null && $session['last_lng'] !== '';
        $status = (string) ($session['status'] ?? '');
        $offlineAfter = 180;
        $freshness = $this->freshnessFromAge($hasGps ? $locAge : $hbAge);
        $liveStatus = 'offline';
        if ($status === 'paused') {
            $liveStatus = 'paused';
        } elseif ($hbAge <= $offlineAfter) {
            $liveStatus = $hasGps ? 'live' : 'location_unavailable';
        } elseif ($hbAge <= 300) {
            $liveStatus = 'stale';
        }
        return array(
            'session_id' => (int) ($session['id'] ?? 0),
            'purpose' => (string) ($session['purpose'] ?? 'field_presence'),
            'session_status' => $status,
            'last_lat' => $hasGps ? $session['last_lat'] : null,
            'last_lng' => $hasGps ? $session['last_lng'] : null,
            'last_seen_at' => (string) ($session['last_seen_at'] ?? ''),
            'last_heartbeat_at' => (string) ($session['last_heartbeat_at'] ?? ''),
            'heartbeat_age_seconds' => $hbAge,
            'location_age_seconds' => $locAge,
            'has_gps' => $hasGps,
            'freshness_label' => $freshness,
            'location_source' => 'field_presence',
            'live_status' => $liveStatus,
        );
    }

    public function freshnessFromAge(int $ageSeconds): string
    {
        if ($ageSeconds < 0 || $ageSeconds > 86400 * 2) {
            return 'Unknown';
        }
        if ($ageSeconds <= 20) {
            return 'Live';
        }
        if ($ageSeconds < 60) {
            return 'Updated ' . $ageSeconds . ' sec ago';
        }
        $mins = (int) floor($ageSeconds / 60);
        if ($mins <= 5) {
            return 'Updated ' . $mins . ' min ago';
        }
        if ($mins <= 15) {
            return 'Stale · ' . $mins . ' min ago';
        }
        return 'Offline';
    }

    public function hasActiveAssignmentTracking($brandId, int $hrmsUserId): bool
    {
        $row = $this->fetchOne(
            "SELECT id FROM hrms_field_assignments
             WHERE brand_id = ? AND employee_user_id = ? AND status = 'tracking_active'
               AND tracking_session_id IS NOT NULL AND tracking_session_id > 0
             LIMIT 1",
            array($brandId, $hrmsUserId)
        );
        return !empty($row);
    }

    protected function trackingFetchOne(string $sql, array $params = array()): array
    {
        $rows = $this->trackingFetchAll($sql, $params);
        return $rows[0] ?? array();
    }

    protected function trackingFetchAll(string $sql, array $params = array()): array
    {
        try {
            if (!class_exists(Tracking_Database::class)) {
                return array();
            }
            $db = Tracking_Database::connect();
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                return array();
            }
            if (!empty($params)) {
                $types = '';
                foreach ($params as $param) {
                    $types .= is_int($param) ? 'i' : (is_float($param) ? 'd' : 's');
                }
                $stmt->bind_param($types, ...$params);
            }
            if (!$stmt->execute()) {
                $stmt->close();
                return array();
            }
            $result = $stmt->get_result();
            $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : array();
            $stmt->close();
            return is_array($rows) ? $rows : array();
        } catch (Throwable $e) {
            return array();
        }
    }

    protected function trackingUpdateSession(int $sessionId, array $data): bool
    {
        if ($sessionId <= 0 || empty($data)) {
            return false;
        }
        try {
            $db = Tracking_Database::connect();
            $sets = array();
            $params = array();
            foreach ($data as $col => $val) {
                $sets[] = '`' . str_replace('`', '', (string) $col) . '` = ?';
                $params[] = $val;
            }
            $sets[] = '`updated_at` = ?';
            $params[] = $this->istNow();
            $params[] = $sessionId;
            $sql = 'UPDATE tracking_sessions SET ' . implode(', ', $sets) . ' WHERE id = ? LIMIT 1';
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                return false;
            }
            $types = '';
            foreach ($params as $param) {
                $types .= is_int($param) ? 'i' : (is_float($param) ? 'd' : 's');
            }
            $stmt->bind_param($types, ...$params);
            $ok = $stmt->execute();
            $stmt->close();
            return $ok;
        } catch (Throwable $e) {
            return false;
        }
    }

    protected function istNow(): string
    {
        try {
            $dt = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
            return $dt->format('Y-m-d H:i:s');
        } catch (Throwable $e) {
            return date('Y-m-d H:i:s');
        }
    }

    protected function safeTableExistsLocal(string $tableName): bool
    {
        if ($tableName === '') {
            return false;
        }
        $row = $this->fetchOne(
            "SELECT TABLE_NAME AS table_name
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
             LIMIT 1",
            array($tableName)
        );
        return !empty($row);
    }
}
