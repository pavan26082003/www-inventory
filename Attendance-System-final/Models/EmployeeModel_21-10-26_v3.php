<?php
require_once dirname(__DIR__) . '/config/database.php';

class EmployeeCodeConflictException extends RuntimeException
{
    private array $existingEmployee;

    public function __construct(string $message, array $existingEmployee)
    {
        parent::__construct($message, 409);
        $this->existingEmployee = $existingEmployee;
    }

    public function getExistingEmployee(): array
    {
        return $this->existingEmployee;
    }
}

class ExternalUserIdConflictException extends RuntimeException
{
    private array $existingEmployee;

    public function __construct(string $message, array $existingEmployee)
    {
        parent::__construct($message, 409);
        $this->existingEmployee = $existingEmployee;
    }

    public function getExistingEmployee(): array
    {
        return $this->existingEmployee;
    }
}

class EmployeeModel
{
    private mysqli $conn;

    public function __construct()
    {
        $this->conn = getDBConnection();
    }

    public function close(): void
    {
        $this->conn->close();
    }

    public function listEmployees(?string $q = null): array
    {
        $select = "SELECT u.id, u.employee_code, u.external_user_id, u.name, u.display_name, u.first_name, u.last_name,
                          u.email, u.phone, u.department, u.designation, u.employement_type, u.brand_id, u.branch_id,
                          u.user_type, u.status, u.created_at,
                          EXISTS(SELECT 1 FROM face_data fd WHERE fd.user_id=u.id AND fd.is_primary=1) AS face_registered
                   FROM users u";
        if ($q !== null && trim($q) !== '') {
            $like = '%' . trim($q) . '%';
            $stmt = $this->conn->prepare(
                $select . " WHERE u.name LIKE ? OR u.email LIKE ? OR u.employee_code LIKE ? OR u.display_name LIKE ? ORDER BY u.id DESC"
            );
            $stmt->bind_param('ssss', $like, $like, $like, $like);
        } else {
            $stmt = $this->conn->prepare($select . " ORDER BY u.id DESC");
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getById(int $userId): ?array
    {
        // Never return the password field to browser/API clients.
        $stmt = $this->conn->prepare(
            "SELECT id, employee_code, external_user_id, name, display_name, first_name, last_name, email, phone,
                    department, designation, employement_type, profile_photo_path, brand_id, branch_id,
                    user_type, status, joined_at, notes, created_at, updated_at
             FROM users WHERE id=? LIMIT 1"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
        return $row;
    }

    public function createEmployee(array $data): array
    {
        $name = trim((string)($data['name'] ?? ''));
        $displayName = $name; // Same value shown in the face-registration and employee lists.
        $firstName = trim((string)($data['first_name'] ?? ''));
        $lastName = trim((string)($data['last_name'] ?? ''));
        $email = trim((string)($data['email'] ?? ''));
        $phone = trim((string)($data['phone'] ?? ''));
        $department = trim((string)($data['department'] ?? ''));
        $designation = trim((string)($data['designation'] ?? ''));
        $employementType = trim((string)($data['employement_type'] ?? ''));
        if (strlen($employementType) > 80) throw new InvalidArgumentException('Employment Type must be 80 characters or fewer.');
        $userType = trim((string)($data['user_type'] ?? 'employee'));
        $status = trim((string)($data['status'] ?? 'active'));
        $password = (string)($data['password'] ?? '');
        $brandIdRaw = $data['brand_id'] ?? null;
        $branchIdRaw = $data['branch_id'] ?? null;
        $brandId = ($brandIdRaw === '' || $brandIdRaw === null) ? 0 : (int)$brandIdRaw;
        $branchId = ($branchIdRaw === '' || $branchIdRaw === null) ? 0 : (int)$branchIdRaw;
        $profilePhotoPath = trim((string)($data['profile_photo_path'] ?? ''));
        $notes = trim((string)($data['notes'] ?? ''));
        $employeeCode = strtoupper(trim((string)($data['employee_code'] ?? '')));
        $efactorId = trim((string)($data['efactor_id'] ?? ''));

        if ($efactorId !== '' && (!ctype_digit($efactorId) || strlen($efactorId) > 20 || preg_match('/^0+$/', $efactorId))) {
            throw new InvalidArgumentException('eFactor ID must be a positive numeric value.');
        }

        // Employee codes are reserved for attendance employees and other non-login identities.
        // Owner/administrator accounts are login identities and never reserve an employee code.
        $isPrivilegedAccount = in_array($userType, ['owner', 'admin'], true);
        if (!$isPrivilegedAccount && $employeeCode === '') {
            throw new InvalidArgumentException('Employee Code is required for employee and other non-admin accounts.');
        }
        if ($isPrivilegedAccount) {
            $employeeCode = null;
        }

        if ($name === '') {
            throw new InvalidArgumentException('Name is required.');
        }
        if ($brandId <= 0 || $branchId <= 0) {
            throw new InvalidArgumentException('Brand and Branch are required for every employee.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address.');
        }

        if ($email === '' && in_array($userType, ['owner','admin'], true)) {
            throw new InvalidArgumentException('Email is required for owner/admin login accounts.');
        }
        $allowedTypes = ['owner','admin','employee','vendor','customer','external','system'];
        if (!in_array($userType, $allowedTypes, true)) {
            throw new InvalidArgumentException('Invalid user type.');
        }
        $allowedStatus = ['active','inactive','suspended','archived'];
        if (!in_array($status, $allowedStatus, true)) {
            throw new InvalidArgumentException('Invalid user status.');
        }

        if (in_array($userType, ['owner','admin'], true) && $password === '') {
            throw new InvalidArgumentException('Password is required for owner/admin users.');
        }
        if (!in_array($userType, ['owner','admin'], true)) {
            $password = null;
        }

        $this->conn->begin_transaction();
        try {
            // NULL employee_code is valid only for owner/admin and never occupies a code.
            $existingCodeOwner = null;
            if ($employeeCode !== null) {
                $stmt = $this->conn->prepare(
                    "SELECT id, employee_code, name, email FROM users WHERE employee_code=? LIMIT 1 FOR UPDATE"
                );
                $stmt->bind_param('s', $employeeCode);
                $stmt->execute();
                $existingCodeOwner = $stmt->get_result()->fetch_assoc() ?: null;
                $stmt->close();
            }

            if ($existingCodeOwner) {
                throw new EmployeeCodeConflictException(
                    'Employee code ' . $employeeCode . ' is already registered to another user. Please enter a different employee code.',
                    [
                        'id' => (int)$existingCodeOwner['id'],
                        'employee_code' => $existingCodeOwner['employee_code'],
                        'name' => $existingCodeOwner['name'],
                        'email' => $existingCodeOwner['email'],
                    ]
                );
            }

            // eFactor ID is optional. When provided, it must be unique for the attendance-system identity source.
            if ($efactorId !== '') {
                $stmt = $this->conn->prepare(
                    "SELECT id, employee_code, name, email, external_user_id
                     FROM users
                     WHERE identity_source='attendance_system' AND external_user_id=?
                     LIMIT 1 FOR UPDATE"
                );
                $stmt->bind_param('s', $efactorId);
                $stmt->execute();
                $existingEfactorOwner = $stmt->get_result()->fetch_assoc() ?: null;
                $stmt->close();

                if ($existingEfactorOwner) {
                    throw new ExternalUserIdConflictException(
                        'eFactor ID ' . $efactorId . ' is already registered to another user. Please enter a different eFactor ID.',
                        [
                            'id' => (int)$existingEfactorOwner['id'],
                            'employee_code' => $existingEfactorOwner['employee_code'],
                            'name' => $existingEfactorOwner['name'],
                            'email' => $existingEfactorOwner['email'],
                            'efactor_id' => (string)$existingEfactorOwner['external_user_id'],
                        ]
                    );
                }
            }

            // Validate the selected brand and branch against the application masters.
            $stmt = $this->conn->prepare("SELECT id FROM brands WHERE id=? AND status='active' LIMIT 1");
            $stmt->bind_param('i', $brandId);
            $stmt->execute();
            $brandExists = (bool)$stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$brandExists) {
                throw new InvalidArgumentException('Selected brand does not exist or is inactive.');
            }

            $stmt = $this->conn->prepare("SELECT id FROM branches WHERE id=? AND brand_id=? AND status='active' LIMIT 1");
            $stmt->bind_param('ii', $branchId, $brandId);
            $stmt->execute();
            $branchExists = (bool)$stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$branchExists) {
                throw new InvalidArgumentException('Selected branch does not exist, is inactive, or does not belong to the selected brand.');
            }

            $stmt = $this->conn->prepare(
                "INSERT INTO users
                 (employee_code, external_user_id, name, display_name, first_name, last_name, email, phone, department, designation,
                  employement_type, brand_id, branch_id, user_type, status, password, profile_photo_path, joined_at, notes)
                 VALUES (?, NULLIF(?, ''), ?, ?, ?, ?, NULLIF(?, ''), ?, ?, ?, NULLIF(?, ''), ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $joinedAt = null;
            $stmt->bind_param(
                'sssssssssssiissssss',
$employeeCode,$efactorId,$name,$displayName,$firstName,$lastName,$email,$phone,$department,$designation,
$employementType,$brandId,$branchId,$userType,$status,$password,$profilePhotoPath,$joinedAt,$notes
            );
            $stmt->execute();
            $id = (int)$this->conn->insert_id;
            $stmt->close();
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }

        return [
            'id' => $id,
            'employee_code' => $employeeCode,
            'efactor_id' => $efactorId !== '' ? $efactorId : null,
            'user_type' => $userType,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
        ];
    }

    public function updateEmployee(int $userId, array $data): array
    {
        $current = $this->getById($userId);
        if (!$current) {
            throw new RuntimeException('Employee not found.');
        }

        $name = trim((string)($data['name'] ?? $current['name']));
        $displayName = $name; // Same value shown in the face-registration and employee lists.
        $firstName = trim((string)($data['first_name'] ?? $current['first_name'] ?? ''));
        $lastName = trim((string)($data['last_name'] ?? $current['last_name'] ?? ''));
        $email = trim((string)($data['email'] ?? $current['email']));
        $phone = trim((string)($data['phone'] ?? $current['phone'] ?? ''));
        $department = trim((string)($data['department'] ?? $current['department'] ?? ''));
        $designation = trim((string)($data['designation'] ?? $current['designation'] ?? ''));
        $employementType = trim((string)($data['employement_type'] ?? $current['employement_type'] ?? ''));
        if (strlen($employementType) > 80) throw new InvalidArgumentException('Employment Type must be 80 characters or fewer.');
        $userType = trim((string)($data['user_type'] ?? $current['user_type']));
        $status = trim((string)($data['status'] ?? $current['status']));
        $brandId = (int)($data['brand_id'] ?? $current['brand_id']);
        $branchId = (int)($data['branch_id'] ?? $current['branch_id']);
        if (array_key_exists('efactor_id', $data)) {
            $efactorId = trim((string)$data['efactor_id']);
        } else {
            $efactorId = ($current['external_user_id'] ?? null) === null ? '' : trim((string)$current['external_user_id']);
        }
        $employeeCode = strtoupper(trim((string)($data['employee_code'] ?? $current['employee_code'] ?? '')));
        $passwordProvided = array_key_exists('password', $data) && (string)$data['password'] !== '';
        $password = $passwordProvided ? (string)$data['password'] : null;

        // Employee codes are reserved for attendance employees and other non-login identities.
        // Owner/administrator accounts are login identities and never reserve an employee code.
        $isPrivilegedAccount = in_array($userType, ['owner', 'admin'], true);
        if (!$isPrivilegedAccount && $employeeCode === '') {
            throw new InvalidArgumentException('Employee Code is required for employee and other non-admin accounts.');
        }
        if ($isPrivilegedAccount) {
            $employeeCode = null;
        }
        if ($efactorId !== '' && (!ctype_digit($efactorId) || strlen($efactorId) > 20 || preg_match('/^0+$/', $efactorId))) {
            throw new InvalidArgumentException('eFactor ID must be a positive numeric value.');
        }
        if ($name === '') {
            throw new InvalidArgumentException('Name is required.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address.');
        }
        if ($brandId <= 0 || $branchId <= 0) {
            throw new InvalidArgumentException('Brand and Branch are required for every employee.');
        }

        if ($email === '' && in_array($userType, ['owner','admin'], true)) {
            throw new InvalidArgumentException('Email is required for owner/admin login accounts.');
        }
        $allowedTypes = ['owner','admin','employee','vendor','customer','external','system'];
        if (!in_array($userType, $allowedTypes, true)) {
            throw new InvalidArgumentException('Invalid user type.');
        }
        $allowedStatus = ['active','inactive','suspended','archived'];
        if (!in_array($status, $allowedStatus, true)) {
            throw new InvalidArgumentException('Invalid user status.');
        }
        if (in_array($userType, ['owner','admin'], true) && $passwordProvided === false && trim((string)$current['user_type']) !== $userType) {
            throw new InvalidArgumentException('Password is required when changing a user to owner/admin.');
        }

        $this->conn->begin_transaction();
        try {
            // Only non-admin accounts hold employee codes; privileged codes are always NULL.
            $existingCodeOwner = null;
            if ($employeeCode !== null) {
                $stmt = $this->conn->prepare(
                    "SELECT id, employee_code, name, email FROM users WHERE employee_code=? AND id<>? LIMIT 1 FOR UPDATE"
                );
                $stmt->bind_param('si', $employeeCode, $userId);
                $stmt->execute();
                $existingCodeOwner = $stmt->get_result()->fetch_assoc() ?: null;
                $stmt->close();
            }

            if ($existingCodeOwner) {
                throw new EmployeeCodeConflictException(
                    'Employee code ' . $employeeCode . ' is already registered to another user. Please enter a different employee code.',
                    [
                        'id' => (int)$existingCodeOwner['id'],
                        'employee_code' => $existingCodeOwner['employee_code'],
                        'name' => $existingCodeOwner['name'],
                        'email' => $existingCodeOwner['email'],
                    ]
                );
            }

            if ($efactorId !== '') {
                $stmt = $this->conn->prepare(
                    "SELECT id, employee_code, name, email, external_user_id
                     FROM users
                     WHERE identity_source='attendance_system' AND external_user_id=? AND id<>?
                     LIMIT 1 FOR UPDATE"
                );
                $stmt->bind_param('si', $efactorId, $userId);
                $stmt->execute();
                $existingEfactorOwner = $stmt->get_result()->fetch_assoc() ?: null;
                $stmt->close();

                if ($existingEfactorOwner) {
                    throw new ExternalUserIdConflictException(
                        'eFactor ID ' . $efactorId . ' is already registered to another user. Please enter a different eFactor ID.',
                        [
                            'id' => (int)$existingEfactorOwner['id'],
                            'employee_code' => $existingEfactorOwner['employee_code'],
                            'name' => $existingEfactorOwner['name'],
                            'email' => $existingEfactorOwner['email'],
                            'efactor_id' => (string)$existingEfactorOwner['external_user_id'],
                        ]
                    );
                }
            }

            $stmt = $this->conn->prepare("SELECT id FROM brands WHERE id=? AND status='active' LIMIT 1");
            $stmt->bind_param('i', $brandId);
            $stmt->execute();
            $brandExists = (bool)$stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$brandExists) {
                throw new InvalidArgumentException('Selected brand does not exist or is inactive.');
            }

            $stmt = $this->conn->prepare("SELECT id FROM branches WHERE id=? AND brand_id=? AND status='active' LIMIT 1");
            $stmt->bind_param('ii', $branchId, $brandId);
            $stmt->execute();
            $branchExists = (bool)$stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$branchExists) {
                throw new InvalidArgumentException('Selected branch does not exist, is inactive, or does not belong to the selected brand.');
            }

            if ($passwordProvided) {
                $stmt = $this->conn->prepare(
                    "UPDATE users SET employee_code=?, external_user_id=NULLIF(?, ''), name=?, display_name=?, first_name=?, last_name=?, email=NULLIF(?, ''), phone=?, department=?, designation=?, employement_type=NULLIF(?, ''), brand_id=?, branch_id=?, user_type=?, status=?, password=? WHERE id=?"
                );
                $stmt->bind_param('sssssssssssiisssi',$employeeCode,$efactorId,$name,$displayName,$firstName,$lastName,$email,$phone,$department,$designation,$employementType,$brandId,$branchId,$userType,$status,$password,$userId);
            } else {
                $stmt = $this->conn->prepare(
                    "UPDATE users SET employee_code=?, external_user_id=NULLIF(?, ''), name=?, display_name=?, first_name=?, last_name=?, email=NULLIF(?, ''), phone=?, department=?, designation=?, employement_type=NULLIF(?, ''), brand_id=?, branch_id=?, user_type=?, status=? WHERE id=?"
                );
                $stmt->bind_param('sssssssssssiissi',$employeeCode,$efactorId,$name,$displayName,$firstName,$lastName,$email,$phone,$department,$designation,$employementType,$brandId,$branchId,$userType,$status,$userId);
            }
            $stmt->execute();
            $stmt->close();
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }

        return $this->getById($userId) ?? [];
    }

    public function deleteFaceData(int $userId): array
    {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare("SELECT id FROM users WHERE id=? LIMIT 1 FOR UPDATE");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $userExists = (bool)$stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$userExists) {
                throw new RuntimeException('Employee not found.');
            }

            $stmt = $this->conn->prepare("DELETE FROM face_data WHERE user_id=?");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $deletedRecords = $stmt->affected_rows;
            $stmt->close();
            $this->conn->commit();

            return [
                'success' => true,
                'user_id' => $userId,
                'deleted_records' => $deletedRecords,
                'face_registered' => false,
                'message' => $deletedRecords > 0 ? 'All face data deleted.' : 'No face data was registered.'
            ];
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    public function registerOrUpdateFace(int $userId, array $descriptor, ?string $imageData, float $confidence, bool $replace = true): array
    {
        if (count($descriptor) !== 128) {
            throw new InvalidArgumentException('Invalid face descriptor.');
        }

        $user = $this->getById($userId);
        if (!$user) throw new RuntimeException('Employee not found.');

        $duplicates = $this->findDuplicateFace($descriptor, $userId);
        if ($duplicates) {
            return [
                'success' => false,
                'message' => 'This face is already registered to ' . $duplicates['name'],
                'existing_user' => $duplicates,
                'reason' => 'duplicate_face',
                'similarity' => $duplicates['similarity'],
            ];
        }

        $this->conn->begin_transaction();
        try {
            $hadPrimary = false;
            $stmt = $this->conn->prepare("SELECT id FROM face_data WHERE user_id=? AND is_primary=1 ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $hadPrimary = (bool)$stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($replace) {
                $stmt = $this->conn->prepare("UPDATE face_data SET is_primary=0, updated_at=CURRENT_TIMESTAMP WHERE user_id=? AND is_primary=1");
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $stmt->close();
            }

            // Every face registration/update creates a new face_data record.
            // The latest captured face image is always stored as pure Base64
            // in image_data, including on face updates. The previous record
            // remains in history with is_primary=0.
            if ($imageData === null || $imageData === '') {
                throw new InvalidArgumentException('Captured face image is required.');
            }

            $descriptorJson = json_encode(array_values($descriptor), JSON_THROW_ON_ERROR);

            $stmt = $this->conn->prepare(
                "INSERT INTO face_data
                 (user_id, descriptor, image_data, face_confidence, is_primary, created_at, updated_at)
                 VALUES (?, ?, ?, ?, 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)"
            );
            $stmt->bind_param('issd', $userId, $descriptorJson, $imageData, $confidence);
            $stmt->execute();
            $faceId = (int)$this->conn->insert_id;
            $stmt->close();
            $this->conn->commit();

            return [
                'success' => true,
                'face_id' => $faceId,
                'user_id' => $userId,
                'operation' => $hadPrimary ? 'updated' : 'registered',
                'message' => $hadPrimary ? 'Face updated successfully.' : 'Face registered successfully.'
            ];
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    private function findDuplicateFace(array $descriptor, int $excludeUserId): ?array
    {
        $result = $this->conn->query(
            "SELECT u.id, u.name, u.email, fd.descriptor
             FROM users u
             JOIN face_data fd ON fd.user_id=u.id
             WHERE fd.is_primary=1 AND u.id <> " . (int)$excludeUserId
        );

        $newNorm = 0.0;
        foreach ($descriptor as $value) $newNorm += $value * $value;
        $newNorm = sqrt($newNorm);
        if ($newNorm <= 0) return null;

        while ($row = $result->fetch_assoc()) {
            $stored = json_decode($row['descriptor'], true);
            if (!is_array($stored) || count($stored) !== 128) continue;
            $dot = 0.0;
            $norm2 = 0.0;
            for ($i = 0; $i < 128; $i++) {
                $dot += $descriptor[$i] * $stored[$i];
                $norm2 += $stored[$i] * $stored[$i];
            }
            $norm2 = sqrt($norm2);
            if ($norm2 <= 0) continue;
            $cosine = max(-1.0, min(1.0, $dot / ($newNorm * $norm2)));
            $similarity = round(($cosine + 1) / 2 * 100, 2);
            if ($similarity >= 97.0) {
                return [
                    'id' => (int)$row['id'],
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'similarity' => $similarity,
                ];
            }
        }
        return null;
    }
}
