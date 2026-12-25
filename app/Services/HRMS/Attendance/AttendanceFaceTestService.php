<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use Config\Attendance_Database;
use Config\HRMS_Database;
use Config\HRMSFaceTest;
use DomainException;

/** Scoped recognition against active encrypted face templates (V3). */
final class AttendanceFaceTestService
{
    private function vector(array $values): array
    {
        if (count($values) !== 128) {
            throw new DomainException('Face descriptor must contain 128 values.');
        }
        $out = array();
        $length = 0.0;
        foreach ($values as $v) {
            if (!is_numeric($v) || is_bool($v)) {
                throw new DomainException('Invalid face descriptor.');
            }
            $f = (float) $v;
            if (!is_finite($f) || abs($f) > 10) {
                throw new DomainException('Invalid face descriptor.');
            }
            $out[] = $f;
            $length += $f * $f;
        }
        if ($length < 0.01) {
            throw new DomainException('Face descriptor is empty.');
        }
        return $out;
    }

    private function distance(array $a, array $b): float
    {
        $sum = 0.0;
        for ($i = 0; $i < 128; $i++) {
            $delta = $a[$i] - $b[$i];
            $sum += $delta * $delta;
        }
        return round(sqrt($sum), 5);
    }

    private function verifiedMappings(string $brand, string $actorBranch): array
    {
        $rows = HRMS_Database::ci()->query(
            "SELECT m.external_employee_id, m.user_id AS hrms_employee_id,
                h.branch_id, h.employee_code, h.first_name, h.last_name, h.display_name, h.status
               FROM hrms_external_employee_mappings m
               JOIN hrms_users h ON h.id = m.user_id AND h.brand_id = m.brand_id
              WHERE m.brand_id = ? AND m.source_code = 'attendance_system' AND m.status = 'active'",
            array($brand)
        )->getResultArray();
        $verified = array();
        $seenHrmsEmployees = array();
        foreach ($rows as $row) {
            $id = (int) ($row['external_employee_id'] ?? 0);
            if ($id <= 0 || (int) $row['hrms_employee_id'] <= 0) {
                continue;
            }
            if (strtolower((string) ($row['status'] ?? '')) !== 'active') {
                continue;
            }
            if ($actorBranch !== '' && (string) $row['branch_id'] !== $actorBranch) {
                continue;
            }
            if (isset($verified[$id]) || isset($seenHrmsEmployees[(int) $row['hrms_employee_id']])) {
                throw new DomainException('Ambiguous HRMS–Attendance employee mapping; reconcile it before testing.');
            }
            $seenHrmsEmployees[(int) $row['hrms_employee_id']] = true;
            $verified[$id] = $row;
        }
        return $verified;
    }

    /** Verify only the authenticated HRMS employee's active encrypted enrollment. */
    public function verifyEmployee(string $brand, int $employeeId, array $descriptor): bool
    {
        if ($brand === '' || $employeeId <= 0) {
            throw new DomainException('Employee attendance identity is unavailable.');
        }
        $probe = $this->vector(array_values($descriptor));
        $mappings = HRMS_Database::ci()->query(
            "SELECT m.external_employee_id, h.branch_id
               FROM hrms_external_employee_mappings m
               JOIN hrms_users h ON h.id = m.user_id AND h.brand_id = m.brand_id
              WHERE m.brand_id = ? AND m.user_id = ? AND m.source_code = 'attendance_system'
                AND m.status = 'active' AND h.status = 'active' AND h.user_type = 'employee'",
            array($brand, $employeeId)
        )->getResultArray();
        if (count($mappings) !== 1 || (int) ($mappings[0]['external_employee_id'] ?? 0) <= 0) {
            throw new DomainException('A verified Attendance registration is required. Contact HR.');
        }
        $attendanceId = (int) $mappings[0]['external_employee_id'];
        $branch = (string) ($mappings[0]['branch_id'] ?? '');
        if ($branch === '') {
            throw new DomainException('An assigned Attendance branch is required. Contact HR.');
        }
        $rows = Attendance_Database::ci()->query(
            "SELECT ft.descriptor_encrypted AS descriptor, fe.id AS enrollment_id
               FROM face_templates ft
               JOIN face_enrollments fe ON fe.id = ft.enrollment_id AND fe.status = 'active'
                 AND fe.user_id = ft.user_id AND fe.brand_id = ft.brand_id
               JOIN users u ON u.id = ft.user_id AND u.brand_id = ft.brand_id
              WHERE u.brand_id = ? AND u.branch_id = ? AND u.id = ? AND u.hrms_employee_id = ?
                AND fe.branch_id = u.branch_id AND u.status = 'active' AND ft.is_active = 1 AND fe.hrms_employee_id = u.hrms_employee_id
                AND ft.descriptor_encrypted <> '[]' AND ft.descriptor_encrypted <> ''",
            array($brand, $branch, $attendanceId, $employeeId)
        )->getResultArray();
        if (!$rows) {
            throw new DomainException('No active face enrollment is available. Contact HR to enroll your face.');
        }
        if (count(array_unique(array_column($rows, 'enrollment_id'))) !== 1) {
            throw new DomainException('Your face enrollment needs review. Contact HR.');
        }
        $crypto = new AttendanceFaceCrypto();
        $best = INF;
        foreach ($rows as $row) {
            $decoded = json_decode($crypto->decrypt((string) $row['descriptor'], $brand, $attendanceId), true);
            if (!is_array($decoded)) continue;
            try {
                $stored = $this->vector(array_values($decoded));
            } catch (DomainException $e) {
                continue;
            }
            $best = min($best, $this->distance($probe, $stored));
        }
        if (!is_finite($best)) {
            throw new DomainException('Your face enrollment is unavailable. Contact HR.');
        }
        return $best <= HRMSFaceTest::MAX_DISTANCE;
    }

    /** Returns no template data to the caller beyond match metadata. */
    public function verify(string $brand, string $actorBranch, array $descriptor): array
    {
        $probe = $this->vector(array_values($descriptor));
        $mapping = $this->verifiedMappings($brand, $actorBranch);
        if (!$mapping) {
            throw new DomainException('No verified active HRMS–Attendance employee mappings are available for this scope.');
        }
        $db = Attendance_Database::ci();
        $rows = $db->query(
            "SELECT ft.descriptor_encrypted AS descriptor, ft.user_id, u.brand_id, u.branch_id, u.status,
                    u.employee_code, u.hrms_employee_id
               FROM face_templates ft
               JOIN face_enrollments fe ON fe.id = ft.enrollment_id AND fe.status = 'active' AND fe.user_id = ft.user_id
               JOIN users u ON u.id = ft.user_id AND u.brand_id = ft.brand_id
              WHERE u.brand_id = ? AND u.status = 'active' AND ft.is_active = 1
                AND fe.hrms_employee_id = u.hrms_employee_id
                AND ft.descriptor_encrypted <> '[]' AND ft.descriptor_encrypted <> ''",
            array($brand)
        )->getResultArray();
        if (count($rows) > HRMSFaceTest::MAX_COMPANY_TEMPLATES) {
            throw new DomainException('This test supports a limited number of enrolled employees. Use the dedicated matching service for larger companies.');
        }
        $crypto = new AttendanceFaceCrypto();
        $ranked = array();
        foreach ($rows as $face) {
            $attendanceId = (int) $face['user_id'];
            if (!isset($mapping[$attendanceId])) {
                continue;
            }
            $employee = $mapping[$attendanceId];
            if ((string) $employee['branch_id'] !== (string) $face['branch_id']) {
                continue;
            }
            if ((int) ($face['hrms_employee_id'] ?? 0) !== (int) $employee['hrms_employee_id']) {
                continue;
            }
            $decoded = json_decode($crypto->decrypt((string) $face['descriptor'], $brand, $attendanceId), true);
            if (!is_array($decoded) || count($decoded) !== 128) {
                continue;
            }
            try {
                $stored = $this->vector(array_values($decoded));
            } catch (DomainException $e) {
                continue;
            }
            $ranked[] = array(
                'distance' => $this->distance($probe, $stored),
                'attendance_user_id' => $attendanceId,
                'employee' => $employee,
            );
        }
        usort($ranked, static function (array $a, array $b): int {
            return $a['distance'] <=> $b['distance'];
        });
        $best = $ranked[0] ?? null;
        if (!$best || $best['distance'] > HRMSFaceTest::MAX_DISTANCE) {
            return array('matched' => false, 'status' => 'unrecognized', 'candidates_compared' => count($ranked));
        }
        if (isset($ranked[1]) && ($ranked[1]['distance'] - $best['distance']) < HRMSFaceTest::MIN_WINNER_MARGIN) {
            return array('matched' => false, 'status' => 'ambiguous', 'candidates_compared' => count($ranked));
        }
        $employee = $best['employee'];
        $name = trim((string) ($employee['display_name'] ?? ''));
        if ($name === '') {
            $name = trim((string) $employee['first_name'] . ' ' . (string) $employee['last_name']);
        }
        return array(
            'matched' => true,
            'status' => 'matched',
            'attendance_user_id' => (int) $best['attendance_user_id'],
            'hrms_employee_id' => (int) $employee['hrms_employee_id'],
            'employee_name' => $name,
            'employee_code' => (string) ($employee['employee_code'] ?? ''),
            'branch_id' => (string) $employee['branch_id'],
            'face_distance' => (float) $best['distance'],
            'candidates_compared' => count($ranked),
            'recognized_at' => date('c'),
        );
    }
}
