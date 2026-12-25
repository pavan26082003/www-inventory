<?php

declare(strict_types=1);

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Services\HRMS\Attendance\AttendanceDeviceAuthService;
use App\Services\HRMS\Attendance\AttendanceEmployeeRegistry;
use App\Services\HRMS\Attendance\AttendanceFacePunchService;
use App\Services\HRMS\Attendance\AttendanceFaceTestService;
use Config\Attendance_Database;
use DomainException;

/**
 * Secure face-attendance device APIs (V3.1).
 * Authenticated by device credentials — not HRMS administrator session cookies.
 */
class AttendanceDeviceApiController extends HRMSBaseController
{
    private function requireHttpsOutsideLocalhost()
    {
        $host = strtolower((string) $this->request->getServer('HTTP_HOST'));
        $hostOnly = preg_replace('/:\d+$/', '', $host);
        $isLocal = in_array($hostOnly, array('localhost', '127.0.0.1', '::1'), true)
            || substr((string) $hostOnly, -6) === '.local'
            || substr((string) $hostOnly, -4) === '.test';
        if ($isLocal) {
            return null;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443)
            || strtolower((string) ($this->request->getHeaderLine('X-Forwarded-Proto') ?: '')) === 'https';
        if (!$https) {
            return $this->hrmsJsonError('Attendance device APIs require HTTPS outside localhost.', 403);
        }
        return null;
    }

    /** @return array|mixed */
    private function authenticateDevice(string $pathHint)
    {
        $https = $this->requireHttpsOutsideLocalhost();
        if ($https) {
            return $https;
        }
        if (!Attendance_Database::enabled()) {
            return $this->hrmsJsonError('Attendance database is not configured.', 503);
        }

        $uid = trim((string) ($this->request->getHeaderLine('X-Attendance-Device-Id')
            ?: $this->request->getGet('device_id')
            ?: ''));
        $key = trim((string) ($this->request->getHeaderLine('X-Attendance-Device-Key') ?: ''));
        $nonce = trim((string) ($this->request->getHeaderLine('X-Attendance-Nonce') ?: ''));
        $timestamp = $this->request->getHeaderLine('X-Attendance-Timestamp');
        if ($timestamp === '') {
            $timestamp = $this->request->getGet('ts');
        }

        try {
            return (new AttendanceDeviceAuthService())->authenticateRequest(
                $uid,
                $key,
                $nonce,
                $timestamp,
                $pathHint
            );
        } catch (DomainException $e) {
            $msg = $e->getMessage();
            $code = (stripos($msg, 'rate limit') !== false) ? 429 : 401;
            return $this->hrmsJsonError($msg, $code);
        } catch (\Throwable $e) {
            log_message('error', 'Attendance device auth: ' . get_class($e) . ': ' . $e->getMessage());
            return $this->hrmsJsonError('Device authentication failed.', 401);
        }
    }

    private function verificationReference(array $match, string $brand, string $branch): string
    {
        $payload = implode('|', array(
            $brand,
            $branch,
            (string) ($match['hrms_employee_id'] ?? ''),
            (string) ($match['attendance_user_id'] ?? ''),
            (string) ($match['recognized_at'] ?? ''),
            (string) ($match['face_distance'] ?? ''),
        ));
        return 'AVR-' . substr(hash('sha256', $payload), 0, 32);
    }

    /** Device-scoped employee sync (no biometric templates). */
    public function employees()
    {
        $auth = $this->authenticateDevice('device/employees');
        if (!is_array($auth) || empty($auth['brand'])) {
            return $auth;
        }

        try {
            $page = max(1, (int) ($this->request->getGet('page') ?: 1));
            $limit = (int) ($this->request->getGet('limit') ?: 50);
            $search = trim((string) ($this->request->getGet('search') ?: ''));
            $faceEnrolled = $this->request->getGet('face_enrolled');

            $list = (new AttendanceEmployeeRegistry())->directoryList($auth['brand'], array(
                'branch_id' => $auth['branch'],
                'search' => $search,
                'face_enrolled' => $faceEnrolled,
                'status' => 'active',
                'page' => $page,
                'limit' => $limit,
            ));

            // Device responses: identity + enrollment metadata only (no admin photo management URLs required).
            $slim = array();
            foreach ($list['employees'] as $employee) {
                $slim[] = array(
                    'hrms_employee_id' => $employee['hrms_employee_id'],
                    'attendance_user_id' => $employee['attendance_user_id'],
                    'employee_code' => $employee['employee_code'],
                    'name' => $employee['name'],
                    'department' => $employee['department'],
                    'designation' => $employee['designation'],
                    'brand_id' => $employee['brand_id'],
                    'branch_id' => $employee['branch_id'],
                    'attendance_registered' => $employee['attendance_registered'],
                    'face_enrolled' => $employee['face_enrolled'],
                    'face' => array(
                        'enrollment_id' => $employee['face']['enrollment_id'] ?? null,
                        'sample_count' => $employee['face']['sample_count'] ?? 0,
                        'enrolled_at' => $employee['face']['enrolled_at'] ?? null,
                    ),
                    'photo' => array(
                        'has_photo' => !empty($employee['photo']['relative_path']),
                        'relative_path' => $employee['photo']['relative_path'] ?? null,
                    ),
                );
            }

            return $this->hrmsJsonSuccess(array(
                'brand_id' => $auth['brand'],
                'branch_id' => $auth['branch'],
                'device_uid' => (string) ($auth['device']['device_uid'] ?? ''),
                'total' => $list['total'],
                'page' => $list['page'],
                'limit' => $list['limit'],
                'employees' => $slim,
                'notes' => array(
                    'biometric_templates' => 'Not included. Send a fresh descriptor to /device/verify for online recognition.',
                    'liveness' => 'Descriptor matching is not full presentation-attack / liveness detection.',
                ),
            ), 'Device attendance employees loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Device employees: ' . get_class($e) . ': ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load device employee directory.', 503);
        }
    }

    /** Fresh server-side face recognition for an authenticated device. */
    public function verify()
    {
        $auth = $this->authenticateDevice('device/verify');
        if (!is_array($auth) || empty($auth['brand'])) {
            return $auth;
        }
        if (strlen((string) $this->request->getBody()) > 16384) {
            return $this->hrmsJsonError('Recognition request is too large.', 413);
        }

        try {
            $input = $this->request->getJSON(true);
            if (!is_array($input) || !isset($input['descriptor']) || !is_array($input['descriptor'])) {
                return $this->hrmsJsonError('Provide a fresh 128-value face descriptor.', 422);
            }
            if (($input['consent_confirmed'] ?? null) !== true) {
                return $this->hrmsJsonError('Confirm the consenting employee capture before recognition.', 422);
            }

            $match = (new AttendanceFaceTestService())->verify(
                $auth['brand'],
                $auth['branch'],
                $input['descriptor']
            );

            $response = array(
                'matched' => !empty($match['matched']),
                'status' => (string) ($match['status'] ?? 'unrecognized'),
                'candidates_compared' => (int) ($match['candidates_compared'] ?? 0),
                'brand_id' => $auth['brand'],
                'branch_id' => $auth['branch'],
                'device_uid' => (string) ($auth['device']['device_uid'] ?? ''),
                'limitations' => array(
                    'descriptor_only' => true,
                    'liveness_claimed' => false,
                    'note' => 'Server matching reuses Attendance face templates. Replay resistance uses device nonce/timestamp; this is not full presentation-attack detection.',
                ),
            );

            if (!empty($match['matched'])) {
                $response['hrms_employee_id'] = (int) $match['hrms_employee_id'];
                $response['attendance_user_id'] = (int) $match['attendance_user_id'];
                $response['employee_code'] = (string) ($match['employee_code'] ?? '');
                $response['employee_name'] = (string) ($match['employee_name'] ?? '');
                $response['face_distance'] = (float) ($match['face_distance'] ?? 0);
                $response['recognized_at'] = (string) ($match['recognized_at'] ?? date('c'));
                $response['verification_reference'] = $this->verificationReference($match, $auth['brand'], $auth['branch']);
            }

            return $this->hrmsJsonSuccess(
                $response,
                !empty($match['matched']) ? 'Face match completed.' : 'No unambiguous employee match was found.'
            );
        } catch (DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'Device verify: ' . get_class($e) . ': ' . $e->getMessage());
            return $this->hrmsJsonError('Recognition failed.', 503);
        }
    }

    /**
     * Check In / Check Out with mandatory fresh server-side recognition.
     * Does not trust client-supplied employee IDs or prior verify responses as identity proof.
     */
    public function punch()
    {
        $auth = $this->authenticateDevice('device/punch');
        if (!is_array($auth) || empty($auth['brand'])) {
            return $auth;
        }
        if (strlen((string) $this->request->getBody()) > 16384) {
            return $this->hrmsJsonError('Attendance punch request is too large.', 413);
        }

        try {
            $input = $this->request->getJSON(true);
            if (!is_array($input) || !isset($input['descriptor']) || !is_array($input['descriptor'])) {
                return $this->hrmsJsonError('Provide a fresh 128-value face descriptor for every punch.', 422);
            }
            if (($input['consent_confirmed'] ?? null) !== true) {
                return $this->hrmsJsonError('Confirm the consenting employee capture before recording attendance.', 422);
            }
            $action = strtolower(trim((string) ($input['punch_type'] ?? ($input['action'] ?? ''))));
            if (!in_array($action, array('check_in', 'check_out'), true)) {
                return $this->hrmsJsonError('Choose check_in or check_out.', 422);
            }
            $eventId = trim((string) ($input['client_event_id'] ?? ($input['idempotency_key'] ?? '')));
            if ($eventId === '' || !preg_match('/^[A-Za-z0-9._:-]{8,120}$/D', $eventId)) {
                return $this->hrmsJsonError('Provide a unique client_event_id (8–120 characters) for idempotent punches.', 422);
            }

            // Reject any client-asserted employee identity.
            if (isset($input['hrms_employee_id']) || isset($input['attendance_user_id']) || isset($input['employee_id'])) {
                return $this->hrmsJsonError('Client-selected employee identity is not accepted. Recognition is server-side only.', 422);
            }

            $recognition = (new AttendanceFaceTestService())->verify(
                $auth['brand'],
                $auth['branch'],
                $input['descriptor']
            );
            if (empty($recognition['matched'])) {
                return $this->hrmsJsonError(
                    'No unambiguous employee match was found. Attendance was not saved.',
                    422,
                    $recognition
                );
            }

            $recorded = (new AttendanceFacePunchService())->record(
                $auth['brand'],
                $auth['branch'],
                0,
                $action,
                $recognition,
                $eventId,
                (string) ($auth['device']['device_uid'] ?? '')
            );

            return $this->hrmsJsonSuccess(array(
                'matched' => true,
                'hrms_employee_id' => (int) $recognition['hrms_employee_id'],
                'attendance_user_id' => (int) $recognition['attendance_user_id'],
                'employee_code' => (string) ($recognition['employee_code'] ?? ''),
                'employee_name' => (string) ($recognition['employee_name'] ?? ''),
                'punch' => $recorded,
                'verification_reference' => $this->verificationReference($recognition, $auth['brand'], $auth['branch']),
            ), (string) ($recorded['message'] ?? 'Attendance saved.'));
        } catch (DomainException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'Device punch: ' . get_class($e) . ': ' . $e->getMessage());
            $raw = (string) $e->getMessage();
            $safe = stripos($raw, 'Daily Attendance') !== false
                || stripos($raw, 'Check In') !== false
                || stripos($raw, 'Check Out') !== false
                || stripos($raw, 'Integration event') !== false
                || stripos($raw, 'device') !== false;
            return $this->hrmsJsonError(
                $safe ? $raw : 'Attendance could not be saved or synchronized.',
                $safe ? 422 : 503
            );
        }
    }

    /** Read-only punch history for the device brand/branch scope. */
    public function punches()
    {
        $auth = $this->authenticateDevice('device/punches');
        if (!is_array($auth) || empty($auth['brand'])) {
            return $auth;
        }

        try {
            $page = max(1, (int) ($this->request->getGet('page') ?: 1));
            $limit = (int) ($this->request->getGet('limit') ?: 50);
            if ($limit < 1) {
                $limit = 50;
            }
            if ($limit > 100) {
                $limit = 100;
            }
            $offset = ($page - 1) * $limit;

            $from = trim((string) ($this->request->getGet('from') ?: ''));
            $to = trim((string) ($this->request->getGet('to') ?: ''));
            $employeeId = (int) ($this->request->getGet('employee_id') ?: 0);
            $eventType = strtolower(trim((string) ($this->request->getGet('event_type') ?: '')));
            $deviceFilter = trim((string) ($this->request->getGet('device_id') ?: ''));

            if ($from !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
                return $this->hrmsJsonError('from must be YYYY-MM-DD.', 422);
            }
            if ($to !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
                return $this->hrmsJsonError('to must be YYYY-MM-DD.', 422);
            }
            if ($eventType !== '' && !in_array($eventType, array('check_in', 'check_out'), true)) {
                return $this->hrmsJsonError('event_type must be check_in or check_out.', 422);
            }

            $where = array('e.brand_id = ?', 'e.branch_id = ?');
            $params = array($auth['brand'], $auth['branch']);
            if ($from !== '') {
                $where[] = 'e.event_date >= ?';
                $params[] = $from;
            }
            if ($to !== '') {
                $where[] = 'e.event_date <= ?';
                $params[] = $to;
            }
            if ($eventType !== '') {
                $where[] = 'e.event_type = ?';
                $params[] = $eventType;
            }
            if ($deviceFilter !== '') {
                $where[] = 'e.device_uid = ?';
                $params[] = $deviceFilter;
            } else {
                // Default: this device's punches only (still brand/branch scoped).
                $where[] = 'e.device_uid = ?';
                $params[] = (string) ($auth['device']['device_uid'] ?? '');
            }
            if ($employeeId > 0) {
                $where[] = 'u.hrms_employee_id = ?';
                $params[] = $employeeId;
            }

            $whereSql = implode(' AND ', $where);
            $db = Attendance_Database::ci();
            $count = $db->query(
                'SELECT COUNT(*) AS total
                   FROM attendance_events e
                   JOIN users u ON u.id = e.user_id
                  WHERE ' . $whereSql,
                $params
            )->getRowArray();
            $total = (int) ($count['total'] ?? 0);

            $rows = $db->query(
                'SELECT e.id, e.event_type, e.event_at, e.event_date, e.device_uid, e.source_event_uid,
                        e.hrms_import_status, u.hrms_employee_id, u.employee_code, u.display_name
                   FROM attendance_events e
                   JOIN users u ON u.id = e.user_id
                  WHERE ' . $whereSql . '
                  ORDER BY e.event_at DESC, e.id DESC
                  LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset,
                $params
            )->getResultArray();

            $punches = array();
            foreach ($rows as $row) {
                $punches[] = array(
                    'event_id' => (int) $row['id'],
                    'event_type' => (string) $row['event_type'],
                    'event_at' => (string) $row['event_at'],
                    'event_date' => (string) $row['event_date'],
                    'device_uid' => (string) $row['device_uid'],
                    'hrms_employee_id' => (int) $row['hrms_employee_id'],
                    'employee_code' => (string) $row['employee_code'],
                    'employee_name' => (string) ($row['display_name'] ?? ''),
                    'hrms_import_status' => (string) ($row['hrms_import_status'] ?? ''),
                );
            }

            return $this->hrmsJsonSuccess(array(
                'brand_id' => $auth['brand'],
                'branch_id' => $auth['branch'],
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'punches' => $punches,
            ), 'Device punch history loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Device punches: ' . get_class($e) . ': ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load punch history.', 503);
        }
    }
}
