<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/app.php';

class AttendanceModel
{
    private mysqli $conn;
    private array $config;

    public function __construct()
    {
        $this->conn = getDBConnection();
        $this->config = require dirname(__DIR__) . '/config/app.php';
    }

    public function close(): void { $this->conn->close(); }

    public function getLatestEventType(int $userId, ?string $date = null): ?string
    {
        $date = $date ?: (new DateTimeImmutable('now', new DateTimeZone($this->config['timezone'] ?? 'Asia/Kolkata')))->format('Y-m-d');
        $stmt = $this->conn->prepare(
            "SELECT event_type FROM attendance_events
             WHERE user_id=? AND event_date=? AND event_status='valid'
             ORDER BY event_at DESC, id DESC LIMIT 1"
        );
        $stmt->bind_param('is', $userId, $date);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row['event_type'] ?? null;
    }

    public function getNextAction(int $userId, ?string $date = null): string
    {
        $latest = $this->getLatestEventType($userId, $date);
        return $latest === 'check_in' ? 'check_out' : 'check_in';
    }

    public function recordFaceEvent(
        int $userId,
        float $confidence,
        ?float $latitude,
        ?float $longitude,
        ?string $locationName,
        ?string $imageData = null
    ): array {
        $timezone = $this->config['timezone'] ?? 'Asia/Kolkata';
        $now = new DateTimeImmutable('now', new DateTimeZone($timezone));
        $eventDate = $now->format('Y-m-d');
        $eventAt = $now->format('Y-m-d H:i:s');
        $action = $this->getNextAction($userId, $eventDate);
        $deviceUid = $this->config['device_uid'];
        $deviceUserCode = 'FACE-' . $userId;
        $locationName = $locationName ?: $this->config['location_name'];
        $sourceUid = sprintf('WEB-FACE-%d-%s-%s-%s', $userId, $action, $now->format('YmdHisv'), bin2hex(random_bytes(4)));

        // Each attendance event belongs to the *recognized employee's* stored scope.
        // Never use global device defaults here: brand_id/branch_id are text identifiers.
        $employeeSnapshotStmt = $this->conn->prepare(
            "SELECT employee_code, name, brand_id, branch_id FROM users WHERE id=? LIMIT 1"
        );
        $employeeSnapshotStmt->bind_param('i', $userId);
        $employeeSnapshotStmt->execute();
        $employeeSnapshot = $employeeSnapshotStmt->get_result()->fetch_assoc();
        $employeeSnapshotStmt->close();
        if (!$employeeSnapshot) {
            throw new RuntimeException('Recognized employee no longer exists.');
        }
        $employeeCodeSnapshot = $employeeSnapshot['employee_code'];
        $employeeNameSnapshot = $employeeSnapshot['name'];
        $brandId = trim((string)($employeeSnapshot['brand_id'] ?? ''));
        $branchId = trim((string)($employeeSnapshot['branch_id'] ?? ''));
        if ($brandId === '' || $branchId === '') {
            throw new RuntimeException('Employee Brand ID and Branch ID must be set before recording attendance.');
        }

        $this->conn->begin_transaction();
        try {
            $sessionId = null;
            if ($action === 'check_in') {
                $sessionUid = 'SESSION-' . $userId . '-' . $now->format('YmdHisv') . '-' . bin2hex(random_bytes(3));
                $stmt = $this->conn->prepare(
                    "INSERT INTO attendance_sessions
                     (session_uid,user_id,event_date,check_in_at,status,check_in_latitude,check_in_longitude,check_in_location)
                     VALUES (?,?,?,?,'open',?,?,?)"
                );
                $stmt->bind_param('sissdds', $sessionUid, $userId, $eventDate, $eventAt, $latitude, $longitude, $locationName);
                $stmt->execute();
                $sessionId = (int)$this->conn->insert_id;
                $stmt->close();
            } else {
                $stmt = $this->conn->prepare(
                    "SELECT id, check_in_at FROM attendance_sessions
                     WHERE user_id=? AND event_date=? AND status='open'
                     ORDER BY check_in_at DESC, id DESC LIMIT 1 FOR UPDATE"
                );
                $stmt->bind_param('is', $userId, $eventDate);
                $stmt->execute();
                $session = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if (!$session) {
                    throw new RuntimeException('No open check-in session exists for today.');
                }
                $sessionId = (int)$session['id'];
            }

            $sessionIdForEvent = (int)$sessionId;
            $confidence = round($confidence, 2);
            $latitudeValue = $latitude;
            $longitudeValue = $longitude;
            $rawPayload = json_encode([
                'source' => 'attendance_web_face',
                'image_captured' => $imageData !== null && $imageData !== '',
            ], JSON_UNESCAPED_SLASHES);

            $stmt = $this->conn->prepare(
                "INSERT INTO attendance_events
                 (source_event_uid,brand_id,branch_id,user_id,session_id,device_uid,device_user_code,employee_code_snapshot,employee_name_snapshot,timezone,event_at,event_date,event_type,verification_method,confidence,latitude,longitude,location_name,event_status,hrms_import_status,raw_payload)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, 'valid','pending',?)"
            );
            // mysqli_stmt::bind_param() requires every bound argument to be a variable
            // because it binds by reference. Never pass literals/expressions directly.
            $verificationMethod = 'face';
            $confidenceValue = (float)$confidence;
            $latValue = $latitudeValue !== null ? (float)$latitudeValue : null;
            $lngValue = $longitudeValue !== null ? (float)$longitudeValue : null;
            $eventType = (string)$action;
            $rawPayloadValue = (string)$rawPayload;

            $stmt->bind_param(
                'sssiisssssssssdddss',
                $sourceUid, $brandId, $branchId, $userId, $sessionIdForEvent, $deviceUid, $deviceUserCode,
                $employeeCodeSnapshot, $employeeNameSnapshot, $timezone, $eventAt, $eventDate, $eventType,
                $verificationMethod, $confidenceValue, $latValue, $lngValue, $locationName, $rawPayloadValue
            );
            $stmt->execute();
            $eventId = (int)$this->conn->insert_id;
            $stmt->close();

            if ($action === 'check_out') {
                $stmt = $this->conn->prepare(
                    "UPDATE attendance_sessions
                     SET check_out_at=?, check_out_latitude=?, check_out_longitude=?, check_out_location=?,
                         status='completed', duration_seconds=TIMESTAMPDIFF(SECOND, check_in_at, ?)
                     WHERE id=?"
                );
                $stmt->bind_param('sddssi', $eventAt, $latitudeValue, $longitudeValue, $locationName, $eventAt, $sessionIdForEvent);
                $stmt->execute();
                $stmt->close();
            }

            $this->conn->commit();

            $summary = $this->getDailySummary($userId, $eventDate);
            return [
                'success' => true,
                'event_id' => $eventId,
                'session_id' => $sessionIdForEvent,
                'event_type' => $action,
                'event_at' => $eventAt,
                'next_action' => $action === 'check_in' ? 'check_out' : 'check_in',
                'summary' => $summary,
            ];
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    public function enrichLatestRecognitionLog(int $userId, ?float $latitude, ?float $longitude, ?string $locationName, ?string $imageData, string $context='attendance'): void
    {
        $stmt = $this->conn->prepare("SELECT id FROM comparison_logs WHERE user_id=? ORDER BY compared_at DESC, id DESC LIMIT 1");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) return;

        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt = $this->conn->prepare("UPDATE comparison_logs SET latitude=?, longitude=?, location_name=?, image_data=?, request_ip=?, context=? WHERE id=?");
        $id=(int)$row['id'];
        $stmt->bind_param('ddssssi', $latitude, $longitude, $locationName, $imageData, $ip, $context, $id);
        $stmt->execute();
        $stmt->close();
    }

    public function getDailySummary(int $userId, string $date): array
    {
        $stmt = $this->conn->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN status='completed' THEN duration_seconds ELSE 0 END),0) AS completed_seconds,
                COUNT(*) AS total_sessions,
                SUM(status='completed') AS completed_sessions,
                SUM(status='open') AS open_sessions
             FROM attendance_sessions WHERE user_id=? AND event_date=?"
        );
        $stmt->bind_param('is', $userId, $date);
        $stmt->execute();
        $summary = $stmt->get_result()->fetch_assoc() ?: [];
        $stmt->close();

        $seconds = (int)($summary['completed_seconds'] ?? 0);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return [
            'date' => $date,
            'total_work_seconds' => $seconds,
            'total_work_time' => sprintf('%02d:%02d:%02d', $hours, $minutes, $secs),
            'total_sessions' => (int)($summary['total_sessions'] ?? 0),
            'completed_sessions' => (int)($summary['completed_sessions'] ?? 0),
            'open_sessions' => (int)($summary['open_sessions'] ?? 0),
        ];
    }

    private function attendanceConditions(array $filters): array
    {
        $where = ['1=1'];
        $params = [];
        $types = '';

        $map = [
            'brand_id' => ['column' => 'u.brand_id', 'type' => 's'],
            'branch_id' => ['column' => 'u.branch_id', 'type' => 's'],
            'employee_id' => ['column' => 'e.user_id', 'type' => 'i'],
            'device_uid' => ['column' => 'e.device_uid', 'type' => 's'],
            'device_user_code' => ['column' => 'e.device_user_code', 'type' => 's'],
            'event_type' => ['column' => 'e.event_type', 'type' => 's'],
            'verification_method' => ['column' => 'e.verification_method', 'type' => 's'],
            'event_status' => ['column' => 'e.event_status', 'type' => 's'],
            'hrms_import_status' => ['column' => 'e.hrms_import_status', 'type' => 's'],
            'location_name' => ['column' => 'e.location_name', 'type' => 's'],
        ];
        foreach ($map as $key => $meta) {
            if (isset($filters[$key]) && $filters[$key] !== '') {
                $where[] = $meta['column'] . ' = ?';
                $params[] = $filters[$key];
                $types .= $meta['type'];
            }
        }

        $employeeLike = false;
        if (!empty($filters['employee_code'])) { $where[] = 'u.employee_code LIKE ?'; $params[] = '%' . $filters['employee_code'] . '%'; $types .= 's'; $employeeLike = true; }
        if (!empty($filters['employee_name'])) { $where[] = 'u.name LIKE ?'; $params[] = '%' . $filters['employee_name'] . '%'; $types .= 's'; $employeeLike = true; }
        if (!empty($filters['email'])) { $where[] = 'u.email LIKE ?'; $params[] = '%' . $filters['email'] . '%'; $types .= 's'; $employeeLike = true; }
        if (!empty($filters['employee_status'])) { $where[] = 'u.status = ?'; $params[] = $filters['employee_status']; $types .= 's'; $employeeLike = true; }

        if (!empty($filters['date'])) { $where[] = 'e.event_date = ?'; $params[] = $filters['date']; $types .= 's'; }
        if (!empty($filters['from_date'])) { $where[] = 'e.event_date >= ?'; $params[] = $filters['from_date']; $types .= 's'; }
        if (!empty($filters['to_date'])) { $where[] = 'e.event_date <= ?'; $params[] = $filters['to_date']; $types .= 's'; }
        if (!empty($filters['from_datetime'])) { $where[] = 'e.event_at >= ?'; $params[] = $filters['from_datetime']; $types .= 's'; }
        if (!empty($filters['to_datetime'])) { $where[] = 'e.event_at <= ?'; $params[] = $filters['to_datetime']; $types .= 's'; }
        if (isset($filters['latitude']) && $filters['latitude'] !== '') { $where[] = 'e.latitude = ?'; $params[] = (float)$filters['latitude']; $types .= 'd'; }
        if (isset($filters['longitude']) && $filters['longitude'] !== '') { $where[] = 'e.longitude = ?'; $params[] = (float)$filters['longitude']; $types .= 'd'; }

        return [implode(' AND ', $where), $params, $types];
    }

    public function countAttendance(array $filters): int
    {
        [$where, $params, $types] = $this->attendanceConditions($filters);
        $sql = "SELECT COUNT(*) AS total FROM attendance_events e JOIN users u ON u.id=e.user_id WHERE $where";
        $stmt = $this->conn->prepare($sql);
        $this->bindDynamic($stmt, $types, $params);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int)($row['total'] ?? 0);
    }

    public function countAllAttendanceEvents(): int
    {
        $result = $this->conn->query('SELECT COUNT(*) AS total FROM attendance_events');
        $row = $result->fetch_assoc();
        $result->free();
        return (int)($row['total'] ?? 0);
    }

    public function getAttendance(array $filters, ?int $limit = null, int $offset = 0): array
    {
        [$where, $params, $types] = $this->attendanceConditions($filters);
        $select = $limit === null
            ? 'e.*'
            : 'e.id, e.source_event_uid, e.batch_uid, e.brand_id, e.branch_id, e.user_id, e.device_uid, e.device_user_code, e.timezone, e.event_at, e.event_date, e.event_type, e.verification_method, e.confidence, e.latitude, e.longitude, e.location_name, e.event_status, e.hrms_import_status, e.hrms_synced_at, e.hrms_error_message, e.created_at, e.updated_at';
        $sql = "SELECT $select, u.brand_id AS user_brand_id, u.branch_id AS user_branch_id, u.employee_code, u.name, u.email, u.phone, u.department, u.designation, u.status AS employee_status
                FROM attendance_events e
                JOIN users u ON u.id=e.user_id
                WHERE $where ORDER BY e.event_at DESC, e.id DESC";
        if ($limit !== null) {
            if ($limit < 1 || $offset < 0) {
                throw new InvalidArgumentException('Attendance pagination values are invalid.');
            }
            $sql .= ' LIMIT ? OFFSET ?';
            $params[] = $limit;
            $params[] = $offset;
            $types .= 'ii';
        }

        $stmt = $this->conn->prepare($sql);
        $this->bindDynamic($stmt, $types, $params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }


    private function bindDynamic(mysqli_stmt $stmt, string $types, array &$params): void
    {
        if ($types === '' || !$params) return;
        $refs = [$types];
        foreach ($params as $key => &$value) {
            $refs[] = &$value;
        }
        call_user_func_array([$stmt, 'bind_param'], $refs);
        unset($value);
    }

    private function recognitionLogConditions(array $filters): array
    {
        $where = ['1=1']; $params=[]; $types='';
        if (!empty($filters['employee_id'])) { $where[]='cl.user_id=?'; $params[]=(int)$filters['employee_id']; $types.='i'; }
        if (isset($filters['brand_id']) && $filters['brand_id'] !== '') { $where[]='u.brand_id=?'; $params[]=$filters['brand_id']; $types.='s'; }
        if (isset($filters['branch_id']) && $filters['branch_id'] !== '') { $where[]='u.branch_id=?'; $params[]=$filters['branch_id']; $types.='s'; }
        if (isset($filters['is_match']) && $filters['is_match'] !== '') { $where[]='cl.is_match=?'; $params[]=(int)$filters['is_match']; $types.='i'; }
        if (!empty($filters['mode'])) { $where[]='cl.mode=?'; $params[]=$filters['mode']; $types.='s'; }
        if (!empty($filters['from_datetime'])) { $where[]='cl.compared_at>=?'; $params[]=$filters['from_datetime']; $types.='s'; }
        if (!empty($filters['to_datetime'])) { $where[]='cl.compared_at<=?'; $params[]=$filters['to_datetime']; $types.='s'; }
        if (isset($filters['min_similarity']) && $filters['min_similarity'] !== '') { $where[]='cl.match_percentage>=?'; $params[]=(float)$filters['min_similarity']; $types.='d'; }
        return [implode(' AND ', $where), $params, $types];
    }

    public function countRecognitionLogs(array $filters): int
    {
        [$where, $params, $types] = $this->recognitionLogConditions($filters);
        $sql = "SELECT COUNT(*) AS total FROM comparison_logs cl JOIN users u ON u.id=cl.user_id WHERE $where";
        $stmt = $this->conn->prepare($sql);
        $this->bindDynamic($stmt, $types, $params);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (int)($row['total'] ?? 0);
    }

    public function getRecognitionLogs(array $filters, ?int $limit = null, int $offset = 0): array
    {
        [$where, $params, $types] = $this->recognitionLogConditions($filters);
        $select = $limit === null
            ? 'cl.*'
            : 'cl.id, cl.user_id, cl.match_percentage, cl.is_match, cl.mode, cl.liveness_passed, cl.compared_at, cl.latitude, cl.longitude, cl.location_name, cl.request_ip, cl.context';
        $sql = "SELECT $select, u.employee_code, u.name, u.email, u.brand_id AS user_brand_id, u.branch_id AS user_branch_id FROM comparison_logs cl JOIN users u ON u.id=cl.user_id WHERE $where ORDER BY cl.compared_at DESC, cl.id DESC";
        if ($limit !== null) {
            if ($limit < 1 || $offset < 0) {
                throw new InvalidArgumentException('Recognition log pagination values are invalid.');
            }
            $sql .= ' LIMIT ? OFFSET ?';
            $params[] = $limit;
            $params[] = $offset;
            $types .= 'ii';
        }
        $stmt = $this->conn->prepare($sql);
        $this->bindDynamic($stmt, $types, $params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }
}
