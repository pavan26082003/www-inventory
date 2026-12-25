<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use Config\Attendance_Database;
use Config\HRMS_Database;
use RuntimeException;

/**
 * HRMS Employee Master -> attendance_db.users integration (V3).
 * Identity matching is explicit only via brand + hrms_employee_id.
 */
final class AttendanceEmployeeRegistry
{
    private const SOURCE = 'attendance_system';

    private function hrmsEmployee(string $brand, int $employeeId): array
    {
        $row = HRMS_Database::ci()->query(
            'SELECT u.id, u.brand_id, u.branch_id, u.factor_user_id, u.employee_code, u.first_name, u.last_name, u.display_name, u.work_email, u.mobile, u.employment_type, u.joining_date, u.status, u.department_id, '
            . 'd.department_name, g.designation_name '
            . 'FROM hrms_users u '
            . 'LEFT JOIN hrms_departments d ON d.id = u.department_id AND d.brand_id = u.brand_id '
            . 'LEFT JOIN hrms_designations g ON g.id = u.designation_id AND g.brand_id = u.brand_id '
            . 'WHERE u.brand_id = ? AND u.id = ? LIMIT 1',
            array($brand, $employeeId)
        )->getRowArray();
        if (!$row) {
            throw new RuntimeException('Employee is not part of the authorized HRMS company.');
        }
        $branch = (string) ($row['branch_id'] ?? '');
        if (!preg_match('/^BH[A-Za-z0-9]{3,58}$/', $branch)) {
            throw new RuntimeException('Employee requires a canonical Factor BH branch before Attendance registration.');
        }
        return $row;
    }

    private function mappedId(string $brand, int $employeeId): int
    {
        $rows = HRMS_Database::ci()->query(
            "SELECT external_employee_id FROM hrms_external_employee_mappings
             WHERE brand_id = ? AND source_code = ? AND user_id = ? AND status = 'active' LIMIT 2",
            array($brand, self::SOURCE, $employeeId)
        )->getResultArray();
        if (count($rows) > 1) {
            throw new RuntimeException('Multiple Attendance employee mappings detected. Reconcile before continuing.');
        }
        $id = (int) ($rows[0]['external_employee_id'] ?? 0);
        if ($rows && $id <= 0) {
            throw new RuntimeException('Invalid Attendance employee mapping.');
        }
        return $id;
    }

    /**
     * Register/Sync only: an active mapping whose Attendance user no longer exists
     * is marked inactive. Attendance users, enrollments, and punches are left in place.
     */
    private function retireOrphanAttendanceMappings(string $brand, int $employeeId): void
    {
        $hr = HRMS_Database::ci();
        $rows = $hr->query(
            "SELECT id, external_employee_id FROM hrms_external_employee_mappings
             WHERE brand_id = ? AND source_code = ? AND user_id = ? AND status = 'active'",
            array($brand, self::SOURCE, $employeeId)
        )->getResultArray();
        if (!$rows) {
            return;
        }

        $attendance = Attendance_Database::ci();
        $live = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $externalId = (int) ($row['external_employee_id'] ?? 0);
            $user = $externalId > 0
                ? $attendance->query('SELECT id FROM users WHERE id = ? LIMIT 1', array($externalId))->getRowArray()
                : null;
            if ($user) {
                $live++;
                continue;
            }
            $hr->table('hrms_external_employee_mappings')
                ->where('id', (int) $row['id'])
                ->where('brand_id', $brand)
                ->where('source_code', self::SOURCE)
                ->where('user_id', $employeeId)
                ->update(array(
                    'status' => 'inactive',
                    'updated_at' => $now,
                ));
        }
        if ($live > 1) {
            throw new RuntimeException('Multiple Attendance employee mappings detected. Reconcile before continuing.');
        }
    }

    /**
     * Drop active mappings that point at a missing attendance user or at a
     * different employee. The other attendance user is left unchanged.
     */
    private function retireUnprovenMappings(string $brand, int $employeeId): void
    {
        $hr = HRMS_Database::ci();
        $rows = $hr->query(
            "SELECT id, external_employee_id FROM hrms_external_employee_mappings
             WHERE brand_id = ? AND source_code = ? AND user_id = ? AND status = 'active'",
            array($brand, self::SOURCE, $employeeId)
        )->getResultArray();
        if (!$rows) {
            return;
        }

        $attendance = Attendance_Database::ci();
        $now = date('Y-m-d H:i:s');
        $proven = 0;
        foreach ($rows as $row) {
            $externalId = (int) ($row['external_employee_id'] ?? 0);
            $user = $externalId > 0
                ? $attendance->query(
                    'SELECT id, brand_id, hrms_employee_id FROM users WHERE id = ? LIMIT 1',
                    array($externalId)
                )->getRowArray()
                : null;
            $ok = $user
                && (string) ($user['brand_id'] ?? '') === $brand
                && (int) ($user['hrms_employee_id'] ?? 0) === $employeeId;
            if ($ok) {
                $proven++;
                continue;
            }
            $hr->table('hrms_external_employee_mappings')
                ->where('id', (int) $row['id'])
                ->where('brand_id', $brand)
                ->where('source_code', self::SOURCE)
                ->where('user_id', $employeeId)
                ->update(array(
                    'status' => 'inactive',
                    'updated_at' => $now,
                ));
        }
        if ($proven > 1) {
            throw new RuntimeException('Multiple Attendance employee mappings detected. Reconcile before continuing.');
        }
    }

    /** Prefer the real HRMS employee_code; fall back only when HRMS has none. */
    private function resolveAttendanceEmployeeCode(array $hr, int $employeeId): string
    {
        $real = trim((string) ($hr['employee_code'] ?? ''));
        if ($real !== '') {
            return substr($real, 0, 80);
        }
        return 'HRMS-' . $employeeId;
    }

    /** Register/Sync only: keep attendance_db.users.employee_code aligned to HRMS. */
    private function alignAttendanceEmployeeCode(string $brand, int $employeeId, string $expected): void
    {
        $expected = substr(trim($expected), 0, 80);
        if ($expected === '') {
            return;
        }
        $db = Attendance_Database::ci();
        $rows = $db->query(
            'SELECT id, employee_code FROM users WHERE brand_id = ? AND hrms_employee_id = ? LIMIT 2',
            array($brand, $employeeId)
        )->getResultArray();
        if (count($rows) !== 1) {
            return;
        }
        if ((string) ($rows[0]['employee_code'] ?? '') === $expected) {
            return;
        }
        $taken = $db->query(
            'SELECT id FROM users WHERE employee_code = ? AND id <> ? LIMIT 1',
            array($expected, (int) $rows[0]['id'])
        )->getRowArray();
        if ($taken) {
            throw new RuntimeException('Attendance employee code is already used by another attendance user. Reconcile before continuing.');
        }
        $db->table('users')->where('id', (int) $rows[0]['id'])->where('brand_id', $brand)->update(array(
            'employee_code' => $expected,
        ));
    }

    private function attendanceRow(string $brand, int $employeeId): ?array
    {
        $db = Attendance_Database::ci();
        $mappedId = $this->mappedId($brand, $employeeId);
        $mapped = $mappedId > 0
            ? $db->query('SELECT * FROM users WHERE id = ? LIMIT 1', array($mappedId))->getRowArray()
            : null;
        $nativeRows = $db->query(
            'SELECT * FROM users WHERE brand_id = ? AND hrms_employee_id = ? LIMIT 2',
            array($brand, $employeeId)
        )->getResultArray();
        if (count($nativeRows) > 1) {
            throw new RuntimeException('Multiple Attendance identities claim this HRMS employee. Reconcile before continuing.');
        }
        $native = $nativeRows[0] ?? null;
        $mappedProven = $mapped
            && (string) ($mapped['brand_id'] ?? '') === $brand
            && (int) ($mapped['hrms_employee_id'] ?? 0) === $employeeId;
        if (!$mappedProven) {
            // A replaced attendance database reuses numeric ids. That row belongs
            // to someone else, so it must not be treated as this employee.
            $mapped = null;
        }
        if ($mapped && $native && (int) $mapped['id'] !== (int) $native['id']) {
            throw new RuntimeException('Conflicting Attendance identities: HRMS mapping requires manual review.');
        }
        if ($mapped || $native) {
            return $mapped ?: $native;
        }
        if ($mappedId > 0 && !$mapped) {
            $exists = $db->query('SELECT id FROM users WHERE id = ? LIMIT 1', array($mappedId))->getRowArray();
            if (!$exists) {
                throw new RuntimeException('Attendance mapping refers to a missing employee. Manual review required.');
            }
        }
        return null;
    }

    public function status(string $brand, int $employeeId): array
    {
        if (!Attendance_Database::enabled()) {
            return array('status' => 'unconfigured', 'registered' => false, 'face_enrolled' => false, 'has_photo' => false);
        }
        try {
            $hr = $this->hrmsEmployee($brand, $employeeId);
        } catch (RuntimeException $e) {
            // Missing Factor branch must not look like a broken Attendance mapping.
            if (stripos($e->getMessage(), 'canonical Factor BH branch') !== false) {
                return array(
                    'status' => 'missing_branch',
                    'registered' => false,
                    'face_enrolled' => false,
                    'has_photo' => false,
                    'message' => 'Assign an active Factor branch on Employment before Attendance registration.',
                );
            }
            throw $e;
        }
        try {
            $row = $this->attendanceRow($brand, $employeeId);
        } catch (RuntimeException $e) {
            // A replaced Attendance database leaves the HRMS mapping pointing at a deleted user.
            // Show "not registered" so Register / Sync can retire that mapping and link the real row.
            if (stripos($e->getMessage(), 'mapping refers to a missing employee') === false) {
                throw $e;
            }
            $row = null;
        }
        if (!$row) {
            return array('status' => 'not_registered', 'registered' => false, 'face_enrolled' => false, 'has_photo' => false);
        }
        $id = (int) $row['id'];
        $face = Attendance_Database::ci()->query(
            "SELECT COUNT(*) AS n
             FROM face_templates ft
             JOIN face_enrollments fe ON fe.id = ft.enrollment_id AND fe.status = 'active' AND fe.hrms_employee_id = ?
             WHERE ft.user_id = ? AND ft.is_active = 1 AND ft.descriptor_encrypted <> '[]'",
            array($employeeId, $id)
        )->getRowArray();
        $photoField = trim((string) ($row['profile_photo_relpath'] ?? ''));
        $hasPhoto = false;
        if ($photoField !== '') {
            try {
                $absolute = AttendanceJpegStorage::absolute($photoField);
                $hasPhoto = is_file($absolute);
            } catch (\Throwable $e) {
                $hasPhoto = false;
            }
        }
        $hrmsCode = $this->resolveAttendanceEmployeeCode($hr, $employeeId);
        $branchAligned = (string) ($row['branch_id'] ?? '') === (string) ($hr['branch_id'] ?? '');
        return array(
            'status' => 'registered',
            'registered' => true,
            'attendance_user_id' => $id,
            'hrms_employee_id' => $employeeId,
            'employee_code' => (string) ($row['employee_code'] ?? ''),
            'hrms_employee_code' => $hrmsCode,
            'code_aligned' => strcasecmp((string) ($row['employee_code'] ?? ''), $hrmsCode) === 0,
            'branch_aligned' => $branchAligned,
            'brand_id' => $brand,
            'branch_id' => (string) $row['branch_id'],
            'hrms_branch_id' => (string) ($hr['branch_id'] ?? ''),
            'attendance_status' => (string) $row['status'],
            'face_enrolled' => ((int) ($face['n'] ?? 0)) > 0,
            'has_photo' => $hasPhoto,
            'profile_photo_relpath' => $hasPhoto ? $photoField : null,
        );
    }

    /** Safe retryable create/update; runs only after the HRMS employee transaction commits. */
    public function register(string $brand, int $employeeId): array
    {
        $hr = $this->hrmsEmployee($brand, $employeeId);
        $db = Attendance_Database::ci();
        $this->retireUnprovenMappings($brand, $employeeId);
        $attendanceCode = $this->resolveAttendanceEmployeeCode($hr, $employeeId);
        $this->alignAttendanceEmployeeCode($brand, $employeeId, $attendanceCode);
        $current = $this->attendanceRow($brand, $employeeId);
        // Proven identity (brand + hrms_employee_id) may sync branch after an HRMS transfer.
        $existingId = $current ? (int) $current['id'] : 0;
        $name = trim((string) ($hr['display_name'] ?? ''));
        if ($name === '') {
            $name = trim((string) $hr['first_name'] . ' ' . (string) $hr['last_name']);
        }
        $active = (string) ($hr['status'] ?? '') === 'active' ? 'active' : 'inactive';
        $changes = array(
            'hrms_employee_id' => $employeeId,
            'employee_code' => $attendanceCode,
            'display_name' => $name,
            'first_name' => (string) ($hr['first_name'] ?? ''),
            'last_name' => (string) ($hr['last_name'] ?? ''),
            'email' => (string) ($hr['work_email'] ?? ''),
            'phone' => (string) ($hr['mobile'] ?? ''),
            'brand_id' => $brand,
            'branch_id' => (string) $hr['branch_id'],
            'department' => (string) ($hr['department_name'] ?? ''),
            'designation' => (string) ($hr['designation_name'] ?? ''),
            'employment_type' => (string) ($hr['employment_type'] ?? ''),
            'joined_at' => (string) ($hr['joining_date'] ?? '') !== '' ? $hr['joining_date'] : null,
            'status' => $active,
            'last_synced_at' => date('Y-m-d H:i:s'),
        );
        if ($existingId === 0) {
            $conflict = $db->query(
                'SELECT id FROM users WHERE employee_code = ? OR (brand_id = ? AND hrms_employee_id = ?) LIMIT 1',
                array($attendanceCode, $brand, $employeeId)
            )->getRowArray();
            if ($conflict) {
                throw new RuntimeException('Attendance already contains a possible employee match. Link/reconcile manually; automatic duplicates were blocked.');
            }
            if (!$db->table('users')->insert($changes)) {
                throw new RuntimeException('Attendance employee could not be created.');
            }
            $existingId = (int) $db->insertID();
            if ($existingId <= 0) {
                throw new RuntimeException('Attendance employee insert failed.');
            }
        } else {
            if (in_array((string) ($current['status'] ?? ''), array('suspended', 'archived'), true)) {
                unset($changes['status']);
            }
            $taken = $db->query(
                'SELECT id FROM users WHERE employee_code = ? AND id <> ? LIMIT 1',
                array($attendanceCode, $existingId)
            )->getRowArray();
            if ($taken) {
                throw new RuntimeException('Attendance employee code is already used by another attendance user. Reconcile before continuing.');
            }
            $updated = $db->table('users')->where('id', $existingId)->where('brand_id', $brand)->update($changes);
            if ($updated === false) {
                $check = $db->query(
                    'SELECT status FROM users WHERE id = ? AND brand_id = ? LIMIT 1',
                    array($existingId, $brand)
                )->getRowArray();
                $statusOk = $check && (!array_key_exists('status', $changes) || (string) $check['status'] === (string) $changes['status']);
                if (!$statusOk) {
                    throw new RuntimeException('Attendance employee could not be synchronized.');
                }
            }
        }
        $hrDb = HRMS_Database::ci();
        $mapped = $hrDb->query(
            'SELECT id, user_id FROM hrms_external_employee_mappings WHERE brand_id = ? AND source_code = ? AND external_employee_id = ? LIMIT 1',
            array($brand, self::SOURCE, (string) $existingId)
        )->getRowArray();
        if ($mapped && (int) $mapped['user_id'] !== $employeeId) {
            throw new RuntimeException('Attendance user is already mapped to another HRMS employee.');
        }
        if (!$mapped) {
            $inserted = $hrDb->table('hrms_external_employee_mappings')->insert(array(
                'brand_id' => $brand,
                'source_code' => self::SOURCE,
                'external_employee_id' => (string) $existingId,
                'user_id' => $employeeId,
                'employee_code_snapshot' => substr($attendanceCode, 0, 50),
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            if (!$inserted) {
                throw new RuntimeException('HRMS Attendance mapping could not be committed; retry to recover the employee link.');
            }
        } else {
            $hrDb->table('hrms_external_employee_mappings')->where('id', (int) $mapped['id'])->update(array(
                'employee_code_snapshot' => substr($attendanceCode, 0, 50),
                'status' => 'active',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
        return $this->status($brand, $employeeId);
    }

    /**
     * Register or re-sync every active HRMS employee for this brand into attendance_db.
     * @return array{total:int,registered:int,synced:int,failed:int,errors:array<int,array{employee_id:int,message:string}>}
     */
    public function syncBrandActiveEmployees(string $brand): array
    {
        if (!Attendance_Database::enabled()) {
            throw new RuntimeException('Attendance database integration is not configured.');
        }
        $rows = HRMS_Database::ci()->query(
            "SELECT id FROM hrms_users
             WHERE brand_id = ? AND user_type = 'employee' AND status = 'active'
             ORDER BY id ASC",
            array($brand)
        )->getResultArray();
        $out = array(
            'total' => count($rows),
            'registered' => 0,
            'synced' => 0,
            'failed' => 0,
            'errors' => array(),
        );
        foreach ($rows as $row) {
            $employeeId = (int) ($row['id'] ?? 0);
            if ($employeeId <= 0) {
                continue;
            }
            try {
                $before = null;
                try {
                    $before = $this->status($brand, $employeeId);
                } catch (\Throwable $e) {
                    $before = null;
                }
                $this->register($brand, $employeeId);
                if (!empty($before['registered'])) {
                    $out['synced']++;
                } else {
                    $out['registered']++;
                }
            } catch (\Throwable $e) {
                $out['failed']++;
                if (count($out['errors']) < 25) {
                    $out['errors'][] = array(
                        'employee_id' => $employeeId,
                        'message' => $e->getMessage(),
                    );
                }
            }
        }
        return $out;
    }

    /** Consolidated employee directory payload (no biometric templates). */
    public function directoryEntry(string $brand, int $employeeId): array
    {
        $hr = $this->hrmsEmployee($brand, $employeeId);
        $status = $this->status($brand, $employeeId);
        $faceMeta = array(
            'face_enrolled' => false,
            'enrollment_status' => 'not_enrolled',
            'enrollment_id' => null,
            'sample_count' => 0,
            'enrolled_at' => null,
            'images' => array(),
        );
        if (!empty($status['registered'])) {
            $faceMeta = (new AttendanceFaceEnrollment())->metadata($brand, $employeeId);
        }
        $name = trim((string) ($hr['display_name'] ?? ''));
        if ($name === '') {
            $name = trim((string) $hr['first_name'] . ' ' . (string) $hr['last_name']);
        }
        return array(
            'hrms_employee_id' => $employeeId,
            'employee_code' => (string) ($hr['employee_code'] ?? ''),
            'display_name' => $name,
            'brand_id' => $brand,
            'branch_id' => (string) ($hr['branch_id'] ?? ''),
            'department' => (string) ($hr['department_name'] ?? ''),
            'designation' => (string) ($hr['designation_name'] ?? ''),
            'status' => (string) ($hr['status'] ?? ''),
            'attendance' => array(
                'registered' => !empty($status['registered']),
                'attendance_user_id' => $status['attendance_user_id'] ?? null,
                'attendance_status' => $status['attendance_status'] ?? null,
                'mapping_source' => self::SOURCE,
            ),
            'photo' => array(
                'has_photo' => !empty($status['has_photo']),
                'relative_path' => $status['profile_photo_relpath'] ?? null,
                'protected_url' => !empty($status['has_photo'])
                    ? site_url('hrms/admin/attendance/employees/' . $employeeId . '/photo')
                    : null,
            ),
            'face_enrollment' => array(
                'enrolled' => !empty($faceMeta['face_enrolled']),
                'status' => (string) ($faceMeta['enrollment_status'] ?? 'not_enrolled'),
                'enrollment_id' => $faceMeta['enrollment_id'] ?? null,
                'sample_count' => (int) ($faceMeta['sample_count'] ?? 0),
                'capture_method' => (string) ($faceMeta['capture_method'] ?? 'none'),
                'enrolled_at' => $faceMeta['enrolled_at'] ?? null,
                'images' => $faceMeta['images'] ?? array(),
            ),
        );
    }

    /**
     * Paginated Attendance employee directory for one authorized Factor brand.
     * Includes employees without Attendance registration. Never returns biometric templates.
     *
     * @param array<string,mixed> $filters
     * @return array{total:int,page:int,limit:int,employees:array<int,array>}
     */
    public function directoryList(string $brand, array $filters = array()): array
    {
        if (!Attendance_Database::enabled()) {
            throw new RuntimeException('Attendance database integration is not configured.');
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $limit = (int) ($filters['limit'] ?? 50);
        if ($limit < 1) {
            $limit = 50;
        }
        if ($limit > 100) {
            $limit = 100;
        }
        $offset = ($page - 1) * $limit;

        $branch = trim((string) ($filters['branch_id'] ?? ''));
        $employeeId = (int) ($filters['employee_id'] ?? 0);
        $employeeCode = trim((string) ($filters['employee_code'] ?? ''));
        $search = trim((string) ($filters['search'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $faceEnrolledRaw = $filters['face_enrolled'] ?? null;
        $faceEnrolled = null;
        if ($faceEnrolledRaw !== null && $faceEnrolledRaw !== '') {
            $faceEnrolled = in_array(strtolower((string) $faceEnrolledRaw), array('1', 'true', 'yes'), true)
                ? 1
                : (in_array(strtolower((string) $faceEnrolledRaw), array('0', 'false', 'no'), true) ? 0 : null);
        }

        $where = array('u.brand_id = ?');
        $params = array($brand);

        if ($branch !== '') {
            $where[] = 'u.branch_id = ?';
            $params[] = $branch;
        }
        if ($employeeId > 0) {
            $where[] = 'u.id = ?';
            $params[] = $employeeId;
        }
        if ($employeeCode !== '') {
            $where[] = 'u.employee_code = ?';
            $params[] = $employeeCode;
        }
        if ($status !== '') {
            $where[] = 'u.status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(u.employee_code LIKE ? OR u.display_name LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR CAST(u.id AS CHAR) LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        // Restrict to face-enrolled / not-enrolled using attendance_db batch ids (cross-db filter).
        if ($faceEnrolled !== null) {
            $enrolledIds = $this->faceEnrolledHrmsIds($brand, $branch);
            if ($faceEnrolled === 1) {
                if (!$enrolledIds) {
                    return array('total' => 0, 'page' => $page, 'limit' => $limit, 'employees' => array());
                }
                $placeholders = implode(',', array_fill(0, count($enrolledIds), '?'));
                $where[] = 'u.id IN (' . $placeholders . ')';
                foreach ($enrolledIds as $id) {
                    $params[] = $id;
                }
            } else {
                if ($enrolledIds) {
                    $placeholders = implode(',', array_fill(0, count($enrolledIds), '?'));
                    $where[] = 'u.id NOT IN (' . $placeholders . ')';
                    foreach ($enrolledIds as $id) {
                        $params[] = $id;
                    }
                }
            }
        }

        $whereSql = implode(' AND ', $where);
        $hrms = HRMS_Database::ci();
        $countRow = $hrms->query(
            'SELECT COUNT(*) AS total FROM hrms_users u WHERE ' . $whereSql,
            $params
        )->getRowArray();
        $total = (int) ($countRow['total'] ?? 0);

        $rows = $hrms->query(
            'SELECT u.id, u.brand_id, u.branch_id, u.employee_code, u.first_name, u.last_name, u.display_name, u.status, '
            . 'd.department_name, g.designation_name '
            . 'FROM hrms_users u '
            . 'LEFT JOIN hrms_departments d ON d.id = u.department_id AND d.brand_id = u.brand_id '
            . 'LEFT JOIN hrms_designations g ON g.id = u.designation_id AND g.brand_id = u.brand_id '
            . 'WHERE ' . $whereSql . ' ORDER BY u.display_name ASC, u.id ASC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
            $params
        )->getResultArray();

        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['id'];
        }
        $attendanceByHrms = $this->batchAttendanceByHrmsIds($brand, $ids);
        $enrollmentsByUser = $this->batchEnrollmentsByAttendanceUsers($brand, $attendanceByHrms);

        $employees = array();
        foreach ($rows as $hr) {
            $hrmsId = (int) $hr['id'];
            $name = trim((string) ($hr['display_name'] ?? ''));
            if ($name === '') {
                $name = trim((string) $hr['first_name'] . ' ' . (string) $hr['last_name']);
            }
            $att = $attendanceByHrms[$hrmsId] ?? null;
            $attendanceUserId = $att ? (int) $att['id'] : null;
            $registered = $att !== null;
            $enrollment = ($registered && $attendanceUserId && isset($enrollmentsByUser[$attendanceUserId]))
                ? $enrollmentsByUser[$attendanceUserId]
                : null;

            $photoRel = $att ? trim((string) ($att['profile_photo_relpath'] ?? '')) : '';
            $hasPhoto = false;
            if ($photoRel !== '') {
                try {
                    $hasPhoto = is_file(AttendanceJpegStorage::absolute($photoRel));
                } catch (\Throwable $e) {
                    $hasPhoto = false;
                }
            }

            $images = array();
            if ($enrollment && !empty($enrollment['images'])) {
                foreach ($enrollment['images'] as $image) {
                    $images[] = array(
                        'sample_index' => (int) $image['sample_index'],
                        'relative_path' => (string) $image['relative_path'],
                        'mime_type' => (string) ($image['mime_type'] ?? 'image/jpeg'),
                        'width' => (int) ($image['width'] ?? 0),
                        'height' => (int) ($image['height'] ?? 0),
                        'byte_size' => (int) ($image['byte_size'] ?? 0),
                        'sha256' => (string) ($image['sha256'] ?? ''),
                        'protected_url' => \App\Services\HRMS\Attendance\AttendanceFaceEnrollment::protectedImageUrl(
                            $hrmsId,
                            (int) $image['sample_index'],
                            (int) $enrollment['id'],
                            (string) ($image['sha256'] ?? '')
                        ),
                    );
                }
            }

            $employees[] = array(
                'hrms_employee_id' => $hrmsId,
                'attendance_user_id' => $attendanceUserId,
                'employee_code' => (string) ($hr['employee_code'] ?? ''),
                'name' => $name,
                'department' => (string) ($hr['department_name'] ?? ''),
                'designation' => (string) ($hr['designation_name'] ?? ''),
                'employment_status' => (string) ($hr['status'] ?? ''),
                'brand_id' => (string) ($hr['brand_id'] ?? $brand),
                'branch_id' => (string) ($hr['branch_id'] ?? ''),
                'attendance_registered' => $registered,
                'attendance_status' => $att ? (string) ($att['status'] ?? '') : null,
                'face_enrolled' => $enrollment !== null,
                'photo' => array(
                    'relative_path' => $hasPhoto ? $photoRel : null,
                    'protected_url' => $hasPhoto
                        ? site_url('hrms/admin/attendance/employees/' . $hrmsId . '/photo')
                        : null,
                ),
                'face' => array(
                    'enrollment_id' => $enrollment ? (int) $enrollment['id'] : null,
                    'sample_count' => $enrollment ? (int) $enrollment['sample_count'] : 0,
                    'capture_method' => !$enrollment ? 'none' : ((int) $enrollment['sample_count'] === 1 ? 'single' : 'legacy_multi'),
                    'enrolled_at' => $enrollment ? (string) $enrollment['enrolled_at'] : null,
                    'images' => $images,
                ),
            );
        }

        return array(
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'employees' => $employees,
        );
    }

    /** @return array<int,int> */
    private function faceEnrolledHrmsIds(string $brand, string $branch): array
    {
        $sql = "SELECT DISTINCT u.hrms_employee_id
                  FROM face_enrollments fe
                  JOIN users u ON u.id = fe.user_id
                 WHERE fe.brand_id = ? AND fe.status = 'active' AND u.brand_id = ? AND u.hrms_employee_id IS NOT NULL";
        $params = array($brand, $brand);
        if ($branch !== '') {
            $sql .= ' AND u.branch_id = ? AND fe.branch_id = ?';
            $params[] = $branch;
            $params[] = $branch;
        }
        $rows = Attendance_Database::ci()->query($sql, $params)->getResultArray();
        $ids = array();
        foreach ($rows as $row) {
            $id = (int) ($row['hrms_employee_id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * @param array<int,int> $hrmsIds
     * @return array<int,array>
     */
    private function batchAttendanceByHrmsIds(string $brand, array $hrmsIds): array
    {
        if (!$hrmsIds) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($hrmsIds), '?'));
        $params = array_merge(array($brand), $hrmsIds);
        $rows = Attendance_Database::ci()->query(
            'SELECT id, hrms_employee_id, employee_code, branch_id, status, profile_photo_relpath
               FROM users WHERE brand_id = ? AND hrms_employee_id IN (' . $placeholders . ')',
            $params
        )->getResultArray();

        $byHrms = array();
        foreach ($rows as $row) {
            $hrmsId = (int) ($row['hrms_employee_id'] ?? 0);
            if ($hrmsId <= 0) {
                continue;
            }
            // brand + hrms_employee_id is the identity; keep the first matching row.
            if (!isset($byHrms[$hrmsId])) {
                $byHrms[$hrmsId] = $row;
            }
        }
        return $byHrms;
    }

    /**
     * @param array<int,array> $attendanceByHrms
     * @return array<int,array>
     */
    private function batchEnrollmentsByAttendanceUsers(string $brand, array $attendanceByHrms): array
    {
        $userIds = array();
        foreach ($attendanceByHrms as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $userIds[] = $id;
            }
        }
        $userIds = array_values(array_unique($userIds));
        if (!$userIds) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $params = array_merge(array($brand), $userIds);
        $enrollments = Attendance_Database::ci()->query(
            "SELECT id, user_id, sample_count, enrolled_at
               FROM face_enrollments
              WHERE brand_id = ? AND status = 'active' AND user_id IN (" . $placeholders . ")
              ORDER BY id DESC",
            $params
        )->getResultArray();

        $byUser = array();
        $enrollmentIds = array();
        foreach ($enrollments as $enrollment) {
            $uid = (int) $enrollment['user_id'];
            if (isset($byUser[$uid])) {
                continue; // latest first
            }
            $enrollment['images'] = array();
            $byUser[$uid] = $enrollment;
            $enrollmentIds[] = (int) $enrollment['id'];
        }

        if ($enrollmentIds) {
            $imgPlaceholders = implode(',', array_fill(0, count($enrollmentIds), '?'));
            $images = Attendance_Database::ci()->query(
                'SELECT enrollment_id, sample_index, relative_path, mime_type, width, height, byte_size, sha256
                   FROM face_images WHERE enrollment_id IN (' . $imgPlaceholders . ')
                   ORDER BY enrollment_id ASC, sample_index ASC',
                $enrollmentIds
            )->getResultArray();
            $imagesByEnrollment = array();
            foreach ($images as $image) {
                $imagesByEnrollment[(int) $image['enrollment_id']][] = $image;
            }
            foreach ($byUser as $uid => $enrollment) {
                $eid = (int) $enrollment['id'];
                $byUser[$uid]['images'] = $imagesByEnrollment[$eid] ?? array();
            }
        }

        return $byUser;
    }

    public function photoPath(string $brand, int $employeeId): string
    {
        $row = $this->attendanceRow($brand, $employeeId);
        if (!$row) {
            throw new RuntimeException('Register the employee in Attendance before managing their photo.');
        }
        $path = trim((string) ($row['profile_photo_relpath'] ?? ''));
        if ($path === '') {
            return '';
        }
        try {
            $absolute = AttendanceJpegStorage::absolute($path);
        } catch (\Throwable $e) {
            return '';
        }
        return is_file($absolute) ? $absolute : '';
    }

    public function savePhoto(string $brand, int $employeeId, string $tmpPath, string $mime): array
    {
        $row = $this->attendanceRow($brand, $employeeId);
        if (!$row) {
            throw new RuntimeException('Register the employee in Attendance first.');
        }
        if (!is_file($tmpPath)) {
            throw new RuntimeException('Only JPG, PNG or WebP employee photographs are accepted.');
        }
        $bytes = (string) file_get_contents($tmpPath);
        if ($bytes === '') {
            throw new RuntimeException('Employee photograph must be at most 2 MB.');
        }
        $storage = new AttendanceJpegStorage();
        $previous = trim((string) ($row['profile_photo_relpath'] ?? ''));
        $stored = $storage->storeJpeg(
            $brand,
            (string) $row['branch_id'],
            $employeeId,
            'profile',
            'photo_' . bin2hex(random_bytes(8)),
            'data:' . $mime . ';base64,' . base64_encode($bytes),
            2097152
        );
        try {
            if (!Attendance_Database::ci()->table('users')->where('id', (int) $row['id'])->where('brand_id', $brand)
                ->update(array('profile_photo_relpath' => $stored['relative_path']))) {
                throw new RuntimeException('Attendance photo metadata could not be saved.');
            }
        } catch (\Throwable $e) {
            $storage->deleteRelative($stored['relative_path']);
            throw $e;
        }
        if ($previous !== '' && $previous !== $stored['relative_path']) {
            $storage->deleteRelative($previous);
        }
        return $this->status($brand, $employeeId);
    }

    public function removePhoto(string $brand, int $employeeId): array
    {
        $row = $this->attendanceRow($brand, $employeeId);
        if (!$row) {
            throw new RuntimeException('Attendance employee is not registered.');
        }
        $previous = trim((string) ($row['profile_photo_relpath'] ?? ''));
        if (!Attendance_Database::ci()->table('users')->where('id', (int) $row['id'])->where('brand_id', $brand)
            ->update(array('profile_photo_relpath' => null))) {
            throw new RuntimeException('Attendance photo metadata could not be removed.');
        }
        if ($previous !== '') {
            (new AttendanceJpegStorage())->deleteRelative($previous);
        }
        return $this->status($brand, $employeeId);
    }
}
