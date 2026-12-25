<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use Config\Attendance_Database;
use DomainException;

/** HRMS-controlled biometric enrollment with JPEG evidence and encrypted templates. */
final class AttendanceFaceEnrollment
{
    /**
     * Cosine similarity on the 0–100 scale. 97 is about Euclidean 0.35 for a
     * unit-length face-api descriptor, which is stricter than the attendance
     * verification ceiling of 0.48. Do not raise this to hide false positives.
     */
    private const DUPLICATE_THRESHOLD = 97.0;

    /** Same Euclidean ceiling used by attendance verification (HRMSFaceTest::MAX_DISTANCE). */
    private const VERIFICATION_DISTANCE = 0.48;

    private function employee(string $brand, int $employeeId): array
    {
        $status = (new AttendanceEmployeeRegistry())->status($brand, $employeeId);
        if (empty($status['registered']) || (int) ($status['attendance_user_id'] ?? 0) <= 0) {
            throw new DomainException('Register the HRMS employee in Attendance before enrolling a face.');
        }
        if (($status['attendance_status'] ?? '') !== 'active') {
            throw new DomainException('Face enrollment is limited to active Attendance employees.');
        }
        $db = Attendance_Database::ci();
        $row = $db->query(
            "SELECT id, brand_id, branch_id, hrms_employee_id, employee_code, status
             FROM users
             WHERE id = ? AND brand_id = ? AND hrms_employee_id = ?
             LIMIT 1",
            array((int) $status['attendance_user_id'], $brand, $employeeId)
        )->getRowArray();
        if (!$row || $row['status'] !== 'active') {
            throw new DomainException('The verified HRMS Attendance employee identity is unavailable.');
        }
        $hrms = \Config\HRMS_Database::ci()->query(
            'SELECT branch_id FROM hrms_users WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brand, $employeeId)
        )->getRowArray();
        if (!$hrms || (string) $hrms['branch_id'] !== (string) $row['branch_id']) {
            throw new DomainException('Employee branch identifiers do not match across HRMS and Attendance. Reconcile the identity first.');
        }
        return $row;
    }

    private function validate(array $values): array
    {
        if (count($values) !== 128) {
            throw new DomainException('Face capture must provide 128 descriptor values.');
        }
        $out = array();
        $norm = 0.0;
        foreach ($values as $value) {
            if (!is_int($value) && !is_float($value) && !is_numeric($value)) {
                throw new DomainException('Invalid biometric descriptor values.');
            }
            $v = (float) $value;
            if (!is_finite($v) || abs($v) > 10) {
                throw new DomainException('Invalid biometric descriptor values.');
            }
            $norm += $v * $v;
            $out[] = $v;
        }
        if ($norm < 0.01) {
            throw new DomainException('Face descriptor contains no usable data.');
        }
        return $out;
    }

    private function similarity(array $one, array $two): float
    {
        $dot = 0.0;
        $n1 = 0.0;
        $n2 = 0.0;
        for ($i = 0; $i < 128; $i++) {
            $dot += $one[$i] * $two[$i];
            $n1 += $one[$i] * $one[$i];
            $n2 += $two[$i] * $two[$i];
        }
        if ($n1 <= 0.0 || $n2 <= 0.0) {
            return 0.0;
        }
        return round((max(-1.0, min(1.0, $dot / sqrt($n1 * $n2))) + 1.0) * 50.0, 2);
    }

    /** Euclidean distance, the same comparison attendance verification uses. */
    private function euclidean(array $one, array $two): float
    {
        $sum = 0.0;
        for ($i = 0; $i < 128; $i++) {
            $delta = $one[$i] - $two[$i];
            $sum += $delta * $delta;
        }
        return sqrt($sum);
    }

    /**
     * A duplicate requires both the existing cosine bar and a verification-style
     * Euclidean match. A high cosine between different-length vectors is not enough.
     */
    private function isDuplicate(array $probe, array $stored): bool
    {
        if ($this->similarity($probe, $stored) < self::DUPLICATE_THRESHOLD) {
            return false;
        }
        return $this->euclidean($probe, $stored) <= self::VERIFICATION_DISTANCE;
    }

    public static function protectedImageUrl(int $employeeId, int $sampleIndex, int $enrollmentId, string $sha256): string
    {
        $version = substr((string) preg_replace('/[^a-f0-9]/i', '', $sha256), 0, 16);
        if ($version === '') {
            $version = (string) max(1, $enrollmentId);
        }
        return site_url(
            'hrms/admin/attendance/employees/' . $employeeId . '/face-image/' . $sampleIndex
        ) . '?enrollment=' . $enrollmentId . '&v=' . $version;
    }

    private function audit(array $data): void
    {
        if (!Attendance_Database::ci()->table('hrms_face_enrollment_audit')->insert($data)) {
            throw new DomainException('Biometric audit record could not be saved.');
        }
    }

    public function metadata(string $brand, int $employeeId): array
    {
        $row = $this->employee($brand, $employeeId);
        $db = Attendance_Database::ci();
        $enrollment = $db->query(
            "SELECT id, enrolled_at, sample_count, status
             FROM face_enrollments
             WHERE user_id = ? AND brand_id = ? AND hrms_employee_id = ? AND status = 'active'
             ORDER BY id DESC LIMIT 1",
            array((int) $row['id'], $brand, $employeeId)
        )->getRowArray();
        $images = array();
        if ($enrollment) {
            $imageRows = $db->query(
                'SELECT sample_index, relative_path, mime_type, width, height, byte_size, sha256
                 FROM face_images WHERE enrollment_id = ? ORDER BY sample_index ASC',
                array((int) $enrollment['id'])
            )->getResultArray();
            $enrollmentId = (int) $enrollment['id'];
            foreach ($imageRows as $image) {
                $images[] = array(
                    'sample_index' => (int) $image['sample_index'],
                    'relative_path' => (string) $image['relative_path'],
                    'mime_type' => (string) $image['mime_type'],
                    'width' => (int) ($image['width'] ?? 0),
                    'height' => (int) ($image['height'] ?? 0),
                    'byte_size' => (int) ($image['byte_size'] ?? 0),
                    'sha256' => (string) $image['sha256'],
                    'protected_url' => self::protectedImageUrl(
                        $employeeId,
                        (int) $image['sample_index'],
                        $enrollmentId,
                        (string) $image['sha256']
                    ),
                );
            }
        }
        return array(
            'face_enrolled' => (bool) $enrollment,
            'enrollment_id' => $enrollment ? (int) $enrollment['id'] : null,
            'face_id' => $enrollment ? (int) $enrollment['id'] : null,
            'enrolled_at' => $enrollment ? (string) $enrollment['enrolled_at'] : null,
            'sample_count' => $enrollment ? (int) $enrollment['sample_count'] : 0,
            'capture_method' => $enrollment ? $this->captureMethod((int) $enrollment['sample_count']) : 'none',
            'enrollment_status' => $enrollment ? 'enrolled' : 'not_enrolled',
            'images' => $images,
        );
    }

    public function enroll(string $brand, int $employeeId, int $actorId, array $input, array $authority = array()): array
    {
        $channel = (string) ($authority['channel'] ?? 'hrms');
        if ($channel !== 'external') {
            $channel = 'hrms';
        }
        unset($input['review_authority'], $input['token_scoped'], $input['reviewer_hrms_user_id']);
        if ($channel === 'external') {
            if (empty($authority['token_scoped']) || $actorId !== 0) {
                throw new DomainException('External enrollment requires an authorized attendance token. It cannot impersonate an HRMS reviewer.');
            }
        } elseif ($actorId <= 0) {
            throw new DomainException('An authorized HRMS user must submit this enrollment.');
        }
        if (empty($input['consent_confirmed']) || $input['consent_confirmed'] !== true) {
            throw new DomainException('Authorized staff must attest that the employee was informed and agreed to biometric enrollment.');
        }
        $reference = 'HRMS-STAFF-ATTESTATION-' . bin2hex(random_bytes(12));
        $samples = $input['samples'] ?? null;
        if (!is_array($samples) || (count($samples) !== 1 && count($samples) !== 3)) {
            throw new DomainException('Capture one face photograph. A legacy client may send three consistent samples.');
        }
        $sampleCount = count($samples);

        $descriptors = array();
        $imagePayloads = array();
        foreach ($samples as $sample) {
            if (!is_array($sample)) {
                throw new DomainException('Invalid face capture.');
            }
            if (isset($sample['descriptor']) && is_array($sample['descriptor'])) {
                $descriptorValues = array_values($sample['descriptor']);
            } elseif ($this->isListOfNumbers($sample)) {
                $descriptorValues = array_values($sample);
            } else {
                throw new DomainException('The capture must include a 128-value face descriptor.');
            }
            $descriptors[] = $this->validate($descriptorValues);
            $image = $sample['image'] ?? ($sample['image_jpeg_base64'] ?? ($sample['jpeg'] ?? null));
            if (!is_string($image) || trim($image) === '') {
                throw new DomainException('The enrollment photograph is required.');
            }
            $this->assertPhotographQuality($image);
            $imagePayloads[] = $image;
        }

        if ($sampleCount === 3) {
            if ($this->similarity($descriptors[0], $descriptors[1]) < 96.0
                || $this->similarity($descriptors[0], $descriptors[2]) < 96.0) {
                throw new DomainException('The three legacy samples were inconsistent. Capture one clear photograph instead.');
            }
        }
        // New templates store the captured descriptor. Averaging is not used.
        // A legacy three-sample request stores the first validated descriptor and all three photographs.
        $storedDescriptor = $descriptors[0];
        $capture = $this->captureSeal($descriptors, $imagePayloads);
        $sampleHash = (string) $capture['descriptor_sha256'];

        $row = $this->employee($brand, $employeeId);
        $userId = (int) $row['id'];
        $branch = (string) $row['branch_id'];
        $db = Attendance_Database::ci();
        $crypto = new AttendanceFaceCrypto();
        $encrypted = $crypto->encrypt((string) json_encode($storedDescriptor, JSON_THROW_ON_ERROR), $brand, $userId);
        $storage = new AttendanceJpegStorage();
        $lock = $this->acquireBrandLock($db, $brand);

        $writtenFiles = array();
        $oldImagePaths = array();
        $hadCurrent = false;
        $committed = false;
        $payload = null;
        $enrollmentId = 0;
        $clearanceId = 0;
        $clearanceClaimed = false;
        try {
            $this->retireStaleTemplates($db, $brand);
            $db->transBegin();
            $current = $db->query(
                "SELECT id FROM face_enrollments
                 WHERE user_id = ? AND brand_id = ? AND hrms_employee_id = ? AND status = 'active'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE",
                array($userId, $brand, $employeeId)
            )->getRowArray();
            if ($current && empty($input['replace'])) {
                throw new DomainException('This employee is already enrolled. Select Replace Face to re-enroll.');
            }
            $hadCurrent = (bool) $current;
            $replacedId = $current ? (int) $current['id'] : 0;

            $scan = $this->duplicateScan($db, $crypto, $brand, $employeeId, $storedDescriptor);
            if (!empty($scan['integrity'])) {
                $this->writeHrmsAudit($brand, $branch, $actorId, $employeeId, 'attendance.face.template_integrity', array(
                    'failure_count' => count($scan['integrity']),
                    'failures' => $this->publicIntegrity($scan['integrity']),
                ));
                $integrity = new AttendanceFaceIntegrityException(
                    'A stored face template could not be checked. Enrollment was not saved, and this was not treated as a completed duplicate check.'
                );
                $integrity->failures = $scan['integrity'];
                throw $integrity;
            }
            $conflictVersions = $scan['conflicts'];
            $clearanceId = 0;
            if ($conflictVersions) {
                $requestedReview = (int) ($input['duplicate_review_id'] ?? 0);
                $clearanceId = $this->claimClearance(
                    $brand,
                    $employeeId,
                    $actorId,
                    $requestedReview,
                    $capture,
                    $conflictVersions
                );
                if ($clearanceId <= 0) {
                    $reviewId = $this->writeHrmsAudit($brand, $branch, $actorId, $employeeId, 'attendance.face.duplicate_suspected', array(
                        'decision' => 'pending',
                        'channel' => $channel,
                        'captured_by_hrms_user_id' => $actorId,
                        'sample_sha256' => $sampleHash,
                        'capture' => $capture,
                        'conflicts' => $this->versionKey($conflictVersions),
                    ));
                    if ($requestedReview > 0) {
                        $message = 'The previous duplicate clearance was rejected because the capture, reviewer, permission, or conflicting enrollment no longer matches. Manual review is required again.';
                    } elseif ($channel === 'external') {
                        $message = 'Possible duplicate biometric enrollment detected within this company. An authorized HRMS reviewer must resolve this review, then the same photograph and descriptor must be submitted with that clearance. This request cannot impersonate the reviewer.';
                    } else {
                        $message = 'Possible duplicate biometric enrollment detected within this company. Manual review is required.';
                    }
                    if ($hadCurrent) {
                        $message .= ' The previous enrollment remains active.';
                    }
                    $duplicate = new AttendanceFaceDuplicateException($message);
                    $duplicate->reviewId = $reviewId;
                    $duplicate->replacementPreserved = $hadCurrent;
                    throw $duplicate;
                }
                $clearanceClaimed = true;
            }

            if ($current) {
                $oldImages = $db->query(
                    'SELECT relative_path FROM face_images WHERE enrollment_id = ?',
                    array($replacedId)
                )->getResultArray();
                foreach ($oldImages as $oldImage) {
                    $oldImagePaths[] = (string) $oldImage['relative_path'];
                }
                $db->table('face_templates')->where('user_id', $userId)->where('brand_id', $brand)->update(array(
                    'is_active' => 0,
                    'descriptor_encrypted' => '[]',
                ));
                $db->table('face_data')->where('user_id', $userId)->update(array(
                    'is_primary' => 0,
                    'descriptor' => '[]',
                ));
                $db->table('face_enrollments')->where('id', $replacedId)->update(array(
                    'status' => 'replaced',
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
            }

            if (!$db->table('face_enrollments')->insert(array(
                'user_id' => $userId,
                'brand_id' => $brand,
                'branch_id' => $branch,
                'hrms_employee_id' => $employeeId,
                'status' => 'active',
                'consent_reference' => $reference,
                'sample_count' => $sampleCount,
                'enrolled_by_hrms_user_id' => $actorId,
                'enrolled_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
            ))) {
                throw new DomainException('Face enrollment could not be saved.');
            }
            $enrollmentId = (int) $db->insertID();
            if ($enrollmentId <= 0) {
                throw new DomainException('Face enrollment insert failed.');
            }
            if ($replacedId > 0) {
                $db->table('face_enrollments')->where('id', $replacedId)->update(array(
                    'replaced_by_enrollment_id' => $enrollmentId,
                ));
            }

            for ($i = 0; $i < $sampleCount; $i++) {
                $stored = $storage->storeJpeg(
                    $brand,
                    $branch,
                    $employeeId,
                    'enroll/' . $enrollmentId,
                    's' . ($i + 1),
                    $imagePayloads[$i],
                    900000,
                    0, // Store without a fixed-width frame.
                    0,
                    AttendanceJpegStorage::ENROLLMENT_MAX_SIDE
                );
                $writtenFiles[] = $stored['relative_path'];
                if (!$db->table('face_images')->insert(array(
                    'enrollment_id' => $enrollmentId,
                    'user_id' => $userId,
                    'brand_id' => $brand,
                    'branch_id' => $branch,
                    'hrms_employee_id' => $employeeId,
                    'sample_index' => $i + 1,
                    'relative_path' => $stored['relative_path'],
                    'mime_type' => $stored['mime_type'],
                    'width' => $stored['width'],
                    'height' => $stored['height'],
                    'byte_size' => $stored['byte_size'],
                    'sha256' => $stored['sha256'],
                    'created_at' => date('Y-m-d H:i:s'),
                ))) {
                    throw new DomainException('Enrollment image metadata could not be saved.');
                }
            }

            if (!$db->table('face_templates')->insert(array(
                'enrollment_id' => $enrollmentId,
                'user_id' => $userId,
                'brand_id' => $brand,
                'descriptor_encrypted' => $encrypted,
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ))) {
                throw new DomainException('Encrypted face template could not be saved.');
            }
            if (!$db->table('face_data')->insert(array(
                'user_id' => $userId,
                'enrollment_id' => $enrollmentId,
                'descriptor' => $encrypted,
                'face_confidence' => null,
                'is_primary' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ))) {
                throw new DomainException('Face enrollment projection could not be saved.');
            }
            $faceId = (int) $db->insertID();

            $activeCount = $db->query(
                "SELECT COUNT(*) AS n FROM face_enrollments
                 WHERE user_id = ? AND brand_id = ? AND hrms_employee_id = ? AND status = 'active'",
                array($userId, $brand, $employeeId)
            )->getRowArray();
            if ((int) ($activeCount['n'] ?? 0) !== 1) {
                throw new DomainException('Face enrollment did not leave exactly one current enrollment.');
            }

            $this->audit(array(
                'brand_id' => $brand,
                'branch_id' => $branch,
                'attendance_user_id' => $userId,
                'hrms_employee_id' => $employeeId,
                'actor_hrms_user_id' => $actorId,
                'action' => $replacedId > 0 ? 'replaced' : 'enrolled',
                'enrollment_id' => $enrollmentId,
                'face_id' => $faceId,
                'consent_reference' => $reference,
                'reason' => $clearanceId > 0 ? ('duplicate_review:' . $clearanceId) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ));

            if ($db->transStatus() === false || $db->transCommit() === false) {
                throw new DomainException($hadCurrent
                    ? 'Face replacement failed. The previous enrollment remains active.'
                    : 'Biometric enrollment transaction failed.');
            }
            $committed = true;
            if ($clearanceId > 0) {
                $this->finalizeClearance($clearanceId, $brand, $enrollmentId);
                $clearanceClaimed = false;
            }
            try {
                $this->assertCommittedEnrollment($db, $userId, $brand, $employeeId, $enrollmentId, $replacedId);
                $payload = $this->metadata($brand, $employeeId);
            } catch (\Throwable $followUp) {
                log_message('error', 'Face enrollment committed; follow-up read failed for enrollment ' . $enrollmentId . ': ' . get_class($followUp));
                $payload = null;
            }
            if (!is_array($payload) || (int) ($payload['enrollment_id'] ?? 0) !== $enrollmentId) {
                $payload = $this->committedFallback($brand, $employeeId, $enrollmentId, $sampleCount);
            }
            $kept = array();
            foreach ((array) ($payload['images'] ?? array()) as $image) {
                if (is_array($image) && !empty($image['relative_path'])) {
                    $kept[] = (string) $image['relative_path'];
                }
            }
            foreach ($oldImagePaths as $path) {
                if (!in_array($path, $kept, true)) {
                    try {
                        $storage->deleteRelative($path);
                    } catch (\Throwable $cleanup) {
                        log_message('error', 'Superseded face image cleanup failed after commit for enrollment ' . $enrollmentId);
                    }
                }
            }
        } catch (\Throwable $e) {
            if (!$committed) {
                $db->transRollback();
                foreach ($writtenFiles as $path) {
                    $storage->deleteRelative($path);
                }
                if ($clearanceClaimed && $clearanceId > 0) {
                    $this->releaseClearance($clearanceId, $brand, $actorId);
                }
            }
            if ($committed) {
                log_message('error', 'Face enrollment committed; later step failed for enrollment ' . $enrollmentId . ': ' . get_class($e));
                if (!is_array($payload) || (int) ($payload['enrollment_id'] ?? 0) !== $enrollmentId) {
                    $payload = $this->committedFallback($brand, $employeeId, $enrollmentId, $sampleCount);
                }
            } elseif ($e instanceof AttendanceFaceDuplicateException || $e instanceof AttendanceFaceIntegrityException || !$hadCurrent) {
                throw $e;
            } else {
            $text = trim($e->getMessage());
            if ($text === '') {
                $text = 'Face replacement failed';
            }
            if (stripos($text, 'previous enrollment remains active') === false) {
                $text = rtrim($text, '.') . '. The previous enrollment remains active.';
            }
            throw new DomainException($text);
            }
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', array($lock));
        }

        return is_array($payload) ? $payload : $this->metadata($brand, $employeeId);
    }

    /**
     * Conflict metadata for a reviewer. Names are omitted when the branch is outside scope.
     *
     * @return array<string,mixed>
     */
    public function reviewConflictSummary(string $brand, int $employeeId, int $actorId, int $reviewId, callable $mayOpen, bool $reviewAuthorized): array
    {
        $authority = $this->reviewerAuthority($brand, $actorId);
        if (!$reviewAuthorized || empty($authority['allowed']) || !$authority['may_open']) {
            throw new DomainException('Duplicate-review permission is required. Enrollment permission does not authorize this.');
        }
        $mayOpen = $this->intersectScope($authority['may_open'], $mayOpen);
        $suspected = $this->lockedSuspected($brand, $employeeId, $reviewId);
        $payload = $this->decodeAudit($suspected['new_data'] ?? null);
        $versions = $this->versionKey((array) ($payload['conflicts'] ?? array()));
        if (!$versions) {
            throw new DomainException('That duplicate review has no conflicting enrollment.');
        }
        $cards = array();
        $outside = 0;
        foreach ($versions as $version) {
            $person = $this->hrmsPerson($brand, (int) $version['hrms_employee_id']);
            $branchId = $person ? (string) $person['branch_id'] : '';
            if (!$person || !$mayOpen($branchId)) {
                $outside++;
                continue;
            }
            $cards[] = array(
                'hrms_employee_id' => (int) $person['id'],
                'name' => $this->personName($person),
                'branch_id' => $branchId,
                'status' => (string) $person['status'],
                'enrollment_id' => (int) $version['enrollment_id'],
                'template_id' => (int) $version['template_id'],
                'enrolled_at' => $this->enrollmentTimestamp($brand, (int) $version['enrollment_id']),
            );
        }
        return array(
            'review_id' => $reviewId,
            'target_hrms_employee_id' => $employeeId,
            'conflicts' => $cards,
            'outside_scope_count' => $outside,
            'can_decide' => $outside === 0 && count($cards) === count($versions),
            'identity_prompt' => 'Type the employee code from the employee record. The code is not shown here.',
        );
    }

    /**
     * Records an authorized decision. It never creates or activates a template.
     *
     * @param array<int,array<string,mixed>> $verifiedConflicts
     * @return array<string,mixed>
     */
    public function reviewDuplicate(
        string $brand,
        int $employeeId,
        int $actorId,
        int $reviewId,
        string $decision,
        string $reason,
        string $targetEmployeeCode,
        array $verifiedConflicts,
        bool $identityVerified,
        callable $mayOpen,
        bool $reviewAuthorized
    ): array {
        $authority = $this->reviewerAuthority($brand, $actorId);
        if (!$reviewAuthorized || empty($authority['allowed']) || !$authority['may_open']) {
            throw new DomainException('Duplicate-review permission is required. Enrollment permission does not authorize this.');
        }
        $mayOpen = $this->intersectScope($authority['may_open'], $mayOpen);
        $decision = strtolower(trim($decision));
        if ($decision !== 'distinct' && $decision !== 'conflict') {
            throw new DomainException('Choose either a distinct-person review or a confirmed conflict.');
        }
        $reason = trim($reason);
        if (strlen($reason) < 8 || strlen($reason) > 250 || preg_match('/[\x00-\x1f\x7f]/', $reason)) {
            throw new DomainException('Provide a review reason (8–250 characters).');
        }
        $row = $this->employee($brand, $employeeId);
        if (!$mayOpen((string) $row['branch_id'])) {
            throw new DomainException('This employee is outside your authorized branch.');
        }
        $lock = $this->acquireReviewLock($reviewId);
        $db = \Config\HRMS_Database::ci();
        try {
            $suspected = $this->lockedSuspected($brand, $employeeId, $reviewId);
            $payload = $this->decodeAudit($suspected['new_data'] ?? null);
            if (!empty($payload['resolved_at'])) {
                throw new DomainException('That duplicate review is already resolved.');
            }
            $versions = $this->versionKey((array) ($payload['conflicts'] ?? array()));
            $capture = $this->storedCapture($payload);
            if (!$versions || $capture === null) {
                throw new DomainException('That duplicate review is incomplete.');
            }
            $this->assertConflictsInScope($brand, $versions, $mayOpen);
            $identityChecks = array();
            if ($decision === 'distinct') {
                if (!$identityVerified) {
                    throw new DomainException('Confirm that you verified the employee identity independently of this camera capture.');
                }
                $this->assertTargetIdentity($brand, $employeeId, $targetEmployeeCode);
                $this->assertIdentityCodes($brand, $versions, $verifiedConflicts);
                $identityChecks[] = array(
                    'hrms_employee_id' => $employeeId,
                    'role' => 'target',
                    'code_matched' => true,
                );
                foreach ($versions as $version) {
                    $identityChecks[] = array(
                        'hrms_employee_id' => (int) $version['hrms_employee_id'],
                        'role' => 'conflict',
                        'code_matched' => true,
                    );
                }
            }
            $action = $decision === 'distinct'
                ? 'attendance.face.duplicate_cleared'
                : 'attendance.face.duplicate_confirmed';
            $id = $this->writeHrmsAudit($brand, (string) $row['branch_id'], $actorId, $employeeId, $action, array(
                'suspected_review_id' => $reviewId,
                'decision' => $decision,
                'reason' => $reason,
                'sample_sha256' => (string) $capture['descriptor_sha256'],
                'capture' => $capture,
                'conflicts' => $versions,
                'reviewer_hrms_user_id' => $actorId,
                'reviewer_is_company_owner' => !empty($authority['owner']),
                'captured_by_hrms_user_id' => (int) ($payload['captured_by_hrms_user_id'] ?? 0),
                'channel' => (string) ($payload['channel'] ?? 'hrms'),
                'target_hrms_employee_id' => $employeeId,
                'brand_id' => $brand,
                'identity_verified' => $decision === 'distinct',
                'identity_checks' => $identityChecks,
                'decided_at' => date('Y-m-d H:i:s'),
            ));
            if ($id <= 0) {
                throw new DomainException('The duplicate review decision could not be saved.');
            }
            $resolved = $db->query(
                "UPDATE hrms_audit_logs
                 SET new_data = JSON_SET(COALESCE(new_data, JSON_OBJECT()), '$.resolved_at', ?, '$.resolution_id', ?)
                 WHERE id = ? AND brand_id = ? AND action_key = 'attendance.face.duplicate_suspected'
                   AND JSON_EXTRACT(new_data, '$.resolved_at') IS NULL",
                array(date('Y-m-d H:i:s'), $id, $reviewId, $brand)
            );
            if ($resolved === false || $db->affectedRows() !== 1) {
                $db->query(
                    'DELETE FROM hrms_audit_logs WHERE id = ? AND brand_id = ? AND action_key = ? LIMIT 1',
                    array($id, $brand, $action)
                );
                throw new DomainException('That duplicate review was already decided by another reviewer.');
            }
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', array($lock));
        }
        if ($decision === 'conflict') {
            return array(
                'review_id' => $reviewId,
                'clearance_id' => null,
                'decision' => 'conflict',
                'enrollment_changed' => false,
                'message' => 'Conflict confirmed. No template was approved and the existing enrollment was not changed.',
            );
        }
        return array(
            'review_id' => $reviewId,
            'clearance_id' => $id,
            'decision' => 'distinct',
            'enrollment_changed' => false,
            'message' => 'Distinct-person review recorded for this photograph only. The person who captured it can submit that same photograph with this clearance. The reviewer does not need to enroll it, and the other template was not approved.',
        );
    }

    public function revoke(string $brand, int $employeeId, int $actorId, string $reason): array
    {
        $reason = trim($reason);
        if (strlen($reason) < 8 || strlen($reason) > 250 || preg_match('/[\x00-\x1f\x7f]/', $reason)) {
            throw new DomainException('Provide a revocation reason (8–250 characters).');
        }
        $row = $this->employee($brand, $employeeId);
        $db = Attendance_Database::ci();
        $userId = (int) $row['id'];
        $storage = new AttendanceJpegStorage();
        $imagePaths = array();
        $lock = $this->acquireBrandLock($db, $brand);
        $committed = false;

        try {
            $db->transBegin();
            $enrollment = $db->query(
                "SELECT id FROM face_enrollments
                 WHERE user_id = ? AND brand_id = ? AND hrms_employee_id = ? AND status = 'active'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE",
                array($userId, $brand, $employeeId)
            )->getRowArray();
            if (!$enrollment) {
                throw new DomainException('No active face enrollment to revoke.');
            }
            $enrollmentId = (int) $enrollment['id'];
            $images = $db->query(
                'SELECT relative_path FROM face_images WHERE enrollment_id = ?',
                array($enrollmentId)
            )->getResultArray();
            foreach ($images as $image) {
                $imagePaths[] = (string) $image['relative_path'];
            }

            $db->table('face_templates')->where('user_id', $userId)->where('brand_id', $brand)->update(array(
                'is_active' => 0,
                'descriptor_encrypted' => '[]',
            ));
            $db->table('face_data')->where('user_id', $userId)->update(array(
                'descriptor' => '[]',
                'is_primary' => 0,
            ));
            $db->table('face_enrollments')->where('id', $enrollmentId)->update(array(
                'status' => 'revoked',
                'revoked_at' => date('Y-m-d H:i:s'),
                'revoke_reason' => $reason,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            $this->audit(array(
                'brand_id' => $brand,
                'branch_id' => (string) $row['branch_id'],
                'attendance_user_id' => $userId,
                'hrms_employee_id' => $employeeId,
                'actor_hrms_user_id' => $actorId,
                'action' => 'revoked',
                'enrollment_id' => $enrollmentId,
                'face_id' => $enrollmentId,
                'consent_reference' => null,
                'reason' => $reason,
                'created_at' => date('Y-m-d H:i:s'),
            ));
            if ($db->transStatus() === false || $db->transCommit() === false) {
                throw new DomainException('Biometric revocation transaction failed. The previous enrollment remains active.');
            }
            $committed = true;
            $still = $db->query(
                "SELECT id FROM face_enrollments
                 WHERE user_id = ? AND brand_id = ? AND hrms_employee_id = ? AND status = 'active' LIMIT 1",
                array($userId, $brand, $employeeId)
            )->getRowArray();
            $revoked = $db->query(
                "SELECT status FROM face_enrollments WHERE id = ? LIMIT 1",
                array($enrollmentId)
            )->getRowArray();
            if ($still || !$revoked || (string) ($revoked['status'] ?? '') !== 'revoked') {
                throw new DomainException('Revocation commit could not be verified. Enrollment files were kept.');
            }
            foreach ($imagePaths as $path) {
                $storage->deleteRelative($path);
            }
        } catch (\Throwable $e) {
            if (!$committed) {
                $db->transRollback();
            }
            throw $e;
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', array($lock));
        }

        return array(
            'face_enrolled' => false,
            'enrollment_id' => null,
            'face_id' => null,
            'enrolled_at' => null,
            'sample_count' => 0,
            'enrollment_status' => 'not_enrolled',
            'images' => array(),
        );
    }

    public function faceImagePath(string $brand, int $employeeId, int $sampleIndex, int $enrollmentId = 0): string
    {
        if ($sampleIndex < 1 || $sampleIndex > 3) {
            throw new DomainException('Face sample index must be 1, 2 or 3.');
        }
        $row = $this->employee($brand, $employeeId);
        $db = Attendance_Database::ci();
        $image = $db->query(
            "SELECT fi.relative_path
             FROM face_images fi
             JOIN face_enrollments fe ON fe.id = fi.enrollment_id
             WHERE fe.user_id = ? AND fe.brand_id = ? AND fe.hrms_employee_id = ?
               AND fe.status = 'active' AND fi.sample_index = ?
               AND (? = 0 OR fe.id = ?)
             ORDER BY fe.id DESC
             LIMIT 1",
            array((int) $row['id'], $brand, $employeeId, $sampleIndex, $enrollmentId, $enrollmentId)
        )->getRowArray();
        if (!$image) {
            return '';
        }
        try {
            $absolute = AttendanceJpegStorage::absolute((string) $image['relative_path']);
        } catch (\Throwable $e) {
            return '';
        }
        return is_file($absolute) ? $absolute : '';
    }

    /**
     * Current eligible encrypted templates, plus superseded ids devices must drop.
     * Plaintext descriptors are never returned.
     *
     * @return array{templates:array<int,array<string,mixed>>,superseded:array<int,array<string,mixed>>}
     */
    public function templateSync(string $brand, string $branch = ''): array
    {
        return array(
            'templates' => $this->encryptedTemplatesForBrand($brand, $branch),
            'superseded' => $this->supersededEnrollmentsForBrand($brand, $branch),
        );
    }

    /**
     * Trusted-client sync of encrypted templates only (never plaintext descriptors).
     *
     * @return array<int,array<string,mixed>>
     */
    public function encryptedTemplatesForBrand(string $brand, string $branch = ''): array
    {
        $params = array($brand, $brand);
        $branchSql = '';
        if ($branch !== '') {
            $branchSql = ' AND u.branch_id = ? AND fe.branch_id = ?';
            $params[] = $branch;
            $params[] = $branch;
        }
        $rows = Attendance_Database::ci()->query(
            "SELECT ft.id AS template_id, ft.enrollment_id, ft.user_id AS attendance_user_id,
                    u.hrms_employee_id, u.employee_code, u.brand_id, u.branch_id, u.display_name,
                    ft.descriptor_encrypted, ft.created_at
             FROM face_templates ft
             JOIN face_enrollments fe ON fe.id = ft.enrollment_id AND fe.status = 'active' AND fe.user_id = ft.user_id
             JOIN users u ON u.id = ft.user_id AND u.brand_id = ft.brand_id
             WHERE ft.is_active = 1 AND ft.brand_id = ? AND u.brand_id = ? AND u.status = 'active'
               AND u.hrms_employee_id IS NOT NULL AND u.hrms_employee_id > 0
               AND fe.hrms_employee_id = u.hrms_employee_id
               AND ft.descriptor_encrypted <> '[]' AND ft.descriptor_encrypted <> ''" . $branchSql . '
             ORDER BY fe.id DESC',
            $params
        )->getResultArray();
        $out = array();
        $seen = array();
        foreach ($rows as $row) {
            $hrmsId = (int) $row['hrms_employee_id'];
            if (isset($seen[$hrmsId])) {
                continue;
            }
            $seen[$hrmsId] = true;
            $out[] = array(
                'template_id' => (int) $row['template_id'],
                'enrollment_id' => (int) $row['enrollment_id'],
                'attendance_user_id' => (int) $row['attendance_user_id'],
                'hrms_employee_id' => $hrmsId,
                'employee_code' => (string) $row['employee_code'],
                'display_name' => (string) $row['display_name'],
                'brand_id' => (string) $row['brand_id'],
                'branch_id' => (string) $row['branch_id'],
                'descriptor_encrypted' => (string) $row['descriptor_encrypted'],
                'created_at' => (string) $row['created_at'],
            );
        }
        return $out;
    }

    /**
     * Replaced and revoked enrollments. Devices drop these cached templates.
     * No descriptors or image bytes are included.
     *
     * @return array<int,array<string,mixed>>
     */
    public function supersededEnrollmentsForBrand(string $brand, string $branch = ''): array
    {
        $params = array($brand, $brand);
        $branchSql = '';
        if ($branch !== '') {
            $branchSql = ' AND u.branch_id = ? AND fe.branch_id = ?';
            $params[] = $branch;
            $params[] = $branch;
        }
        $rows = Attendance_Database::ci()->query(
            "SELECT fe.id AS enrollment_id, ft.id AS template_id, fe.hrms_employee_id, fe.status,
                    fe.replaced_by_enrollment_id, u.branch_id, fe.updated_at
             FROM face_enrollments fe
             JOIN users u ON u.id = fe.user_id AND u.brand_id = fe.brand_id
             LEFT JOIN face_templates ft ON ft.enrollment_id = fe.id
             WHERE fe.brand_id = ? AND u.brand_id = ? AND fe.status IN ('replaced', 'revoked')" . $branchSql . '
             ORDER BY fe.id DESC',
            $params
        )->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'enrollment_id' => (int) $row['enrollment_id'],
                'template_id' => $row['template_id'] !== null ? (int) $row['template_id'] : null,
                'hrms_employee_id' => (int) $row['hrms_employee_id'],
                'status' => (string) $row['status'],
                'replaced_by_enrollment_id' => $row['replaced_by_enrollment_id'] !== null
                    ? (int) $row['replaced_by_enrollment_id'] : null,
                'branch_id' => (string) $row['branch_id'],
                'updated_at' => (string) ($row['updated_at'] ?? ''),
            );
        }
        return $out;
    }

    private function isListOfNumbers(array $sample): bool
    {
        if (count($sample) !== 128) {
            return false;
        }
        foreach ($sample as $value) {
            if (!is_int($value) && !is_float($value) && !is_numeric($value)) {
                return false;
            }
        }
        return true;
    }

    /** @param \CodeIgniter\Database\BaseConnection $db */
    private function acquireBrandLock($db, string $brand): string
    {
        $lock = 'hrms-face-' . substr(hash('sha256', $brand), 0, 32);
        $lockRow = $db->query('SELECT GET_LOCK(?, 5) AS lock_acquired', array($lock))->getRowArray();
        if ((int) ($lockRow['lock_acquired'] ?? 0) !== 1) {
            throw new DomainException('Another enrollment is in progress for this company. Retry shortly.');
        }
        return $lock;
    }

    /** @param \CodeIgniter\Database\BaseConnection $db */
    private function retireStaleTemplates($db, string $brand): void
    {
        $now = date('Y-m-d H:i:s');
        $db->query(
            "UPDATE face_templates ft
             JOIN face_enrollments fe ON fe.id = ft.enrollment_id
             SET ft.is_active = 0, ft.descriptor_encrypted = '[]', ft.updated_at = ?
             WHERE ft.brand_id = ? AND ft.is_active = 1 AND fe.status <> 'active'",
            array($now, $brand)
        );
        $db->query(
            "UPDATE face_data fd
             JOIN face_enrollments fe ON fe.id = fd.enrollment_id
             SET fd.is_primary = 0, fd.descriptor = '[]'
             WHERE fe.brand_id = ? AND fe.status <> 'active' AND fd.is_primary = 1",
            array($brand)
        );
    }

    /**
     * Other employees' current active templates only. The same HRMS employee is excluded.
     * Unreadable templates are integrity failures, not successful non-matches.
     *
     * @param \CodeIgniter\Database\BaseConnection $db
     * @return array{conflicts:array<int,array<string,int|string>>,integrity:array<int,array<string,mixed>>}
     */
    private function duplicateScan($db, AttendanceFaceCrypto $crypto, string $brand, int $employeeId, array $mean): array
    {
        $others = $db->query(
            "SELECT ft.id AS template_id, ft.user_id, ft.enrollment_id, ft.descriptor_encrypted AS descriptor,
                    u.hrms_employee_id, u.branch_id
             FROM face_templates ft
             JOIN face_enrollments fe ON fe.id = ft.enrollment_id AND fe.user_id = ft.user_id AND fe.status = 'active'
             JOIN users u ON u.id = ft.user_id AND u.brand_id = ft.brand_id
             WHERE ft.brand_id = ? AND ft.is_active = 1
               AND u.brand_id = ? AND u.status = 'active'
               AND u.hrms_employee_id IS NOT NULL AND u.hrms_employee_id > 0
               AND u.hrms_employee_id <> ?
               AND fe.hrms_employee_id = u.hrms_employee_id
               AND fe.brand_id = ?
             ORDER BY fe.id DESC",
            array($brand, $brand, $employeeId, $brand)
        )->getResultArray();
        $conflicts = array();
        $integrity = array();
        $seenConflict = array();
        foreach ($others as $other) {
            $otherEmployee = (int) $other['hrms_employee_id'];
            $raw = trim((string) ($other['descriptor'] ?? ''));
            if ($raw === '' || $raw === '[]' || $raw === 'null' || $raw === '{}') {
                $integrity[] = $this->integrityRow($other, 'empty_template');
                continue;
            }
            try {
                $prior = json_decode(
                    $crypto->decrypt($raw, $brand, (int) $other['user_id']),
                    true
                );
            } catch (\Throwable $e) {
                $integrity[] = $this->integrityRow($other, 'unreadable_template');
                continue;
            }
            if (!is_array($prior) || count($prior) !== 128) {
                $integrity[] = $this->integrityRow($other, 'invalid_template');
                continue;
            }
            try {
                $old = $this->validate(array_values($prior));
            } catch (\Throwable $e) {
                $integrity[] = $this->integrityRow($other, 'invalid_template');
                continue;
            }
            $person = $this->hrmsPerson($brand, $otherEmployee);
            if (!$person) {
                $integrity[] = $this->integrityRow($other, 'mapping_missing');
                continue;
            }
            if ((string) $person['status'] !== 'active') {
                continue;
            }
            if ((string) $person['branch_id'] !== (string) $other['branch_id']) {
                $integrity[] = $this->integrityRow($other, 'branch_mismatch');
                continue;
            }
            if (isset($seenConflict[$otherEmployee])) {
                continue;
            }
            if ($this->isDuplicate($mean, $old)) {
                $seenConflict[$otherEmployee] = true;
                $conflicts[] = array(
                    'hrms_employee_id' => $otherEmployee,
                    'enrollment_id' => (int) $other['enrollment_id'],
                    'template_id' => (int) $other['template_id'],
                    'branch_id' => (string) $other['branch_id'],
                );
            }
        }
        return array('conflicts' => $conflicts, 'integrity' => $integrity);
    }

    /** @param \CodeIgniter\Database\BaseConnection $db */
    private function assertCommittedEnrollment($db, int $userId, string $brand, int $employeeId, int $enrollmentId, int $replacedId): void
    {
        $active = $db->query(
            "SELECT id FROM face_enrollments
             WHERE user_id = ? AND brand_id = ? AND hrms_employee_id = ? AND status = 'active'",
            array($userId, $brand, $employeeId)
        )->getResultArray();
        if (count($active) !== 1 || (int) $active[0]['id'] !== $enrollmentId) {
            throw new DomainException('Enrollment commit could not be verified. Previous image files were kept.');
        }
        $template = $db->query(
            "SELECT ft.id FROM face_templates ft
             JOIN face_enrollments fe ON fe.id = ft.enrollment_id AND fe.status = 'active'
             WHERE ft.enrollment_id = ? AND ft.is_active = 1 AND ft.user_id = ? AND ft.brand_id = ?",
            array($enrollmentId, $userId, $brand)
        )->getRowArray();
        if (!$template) {
            throw new DomainException('Enrollment commit could not be verified. Previous image files were kept.');
        }
        if ($replacedId > 0) {
            $old = $db->query(
                'SELECT status, replaced_by_enrollment_id FROM face_enrollments WHERE id = ? LIMIT 1',
                array($replacedId)
            )->getRowArray();
            if (!$old || (string) ($old['status'] ?? '') !== 'replaced'
                || (int) ($old['replaced_by_enrollment_id'] ?? 0) !== $enrollmentId) {
                throw new DomainException('Enrollment commit could not be verified. Previous image files were kept.');
            }
            $oldTemplate = $db->query(
                'SELECT is_active FROM face_templates WHERE enrollment_id = ? LIMIT 1',
                array($replacedId)
            )->getRowArray();
            if ($oldTemplate && (int) ($oldTemplate['is_active'] ?? 0) !== 0) {
                throw new DomainException('Enrollment commit could not be verified. Previous image files were kept.');
            }
        }
    }

    /** @param array<string,mixed> $payload @return array<int,int> */
    private function conflictIds(array $payload): array
    {
        $ids = array();
        foreach ((array) ($payload['conflicting_hrms_employee_ids'] ?? array()) as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);
        sort($ids);
        return $ids;
    }

    /** @param mixed $raw @return array<string,mixed> */
    private function decodeAudit($raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (!is_string($raw) || $raw === '') {
            return array();
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : array();
    }

    /** @return array<string,mixed>|null */
    private function auditRow(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $row = \Config\HRMS_Database::ci()->query(
            'SELECT id, brand_id, action_key, record_id, new_data, created_at FROM hrms_audit_logs WHERE id = ? LIMIT 1',
            array($id)
        )->getRowArray();
        return $row ?: null;
    }

    /** @param array<string,mixed> $payload */
    private function writeHrmsAudit(string $brand, string $branch, int $actorId, int $employeeId, string $action, array $payload): int
    {
        return (new \App\Models\HRMS\HRMSBaseModel())->addAuditLog(array(
            'brand_id' => $brand,
            'branch_id' => $branch,
            'user_id' => $actorId > 0 ? $actorId : null,
            'action_key' => $action,
            'module_key' => 'attendance',
            'record_table' => 'face_enrollments',
            'record_id' => $employeeId,
            'new_data' => $payload,
        ));
    }

    /** @param array<int,array<string,mixed>> $descriptors */
    private function sampleHash(array $descriptors): string
    {
        $normalized = array();
        foreach ($descriptors as $sample) {
            $row = array();
            foreach ($sample as $value) {
                $row[] = round((float) $value, 8);
            }
            $normalized[] = $row;
        }
        return hash('sha256', (string) json_encode($normalized));
    }

    /**
     * Descriptor hash plus one hash per captured image. Descriptors are not stored.
     *
     * @param array<int,array<int,float>> $descriptors
     * @param array<int,string> $imagePayloads
     * @return array{descriptor_sha256:string,image_sha256:array<int,string>}
     */
    private function captureSeal(array $descriptors, array $imagePayloads): array
    {
        $images = array();
        foreach ($imagePayloads as $payload) {
            if (!is_string($payload)) {
                throw new DomainException('Each enrollment sample must include a captured JPEG/PNG/WebP image.');
            }
            $images[] = $this->imageHash($payload);
        }
        $count = count($descriptors);
        if (($count !== 1 && $count !== 3) || count($images) !== $count) {
            throw new DomainException('Capture one face photograph. A legacy client may send three consistent samples.');
        }
        return array(
            'descriptor_sha256' => $this->sampleHash($descriptors),
            'image_sha256' => $images,
        );
    }

    private function imageHash(string $payload): string
    {
        $payload = trim($payload);
        if (preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $payload, $match)) {
            $bytes = base64_decode(substr($payload, strlen($match[0])), true);
            if ($bytes === false || $bytes === '') {
                throw new DomainException('Invalid enrollment image encoding.');
            }
            return hash('sha256', $bytes);
        }
        $decoded = base64_decode($payload, true);
        if ($decoded !== false && $decoded !== '') {
            return hash('sha256', $decoded);
        }
        if ($payload === '') {
            throw new DomainException('Enrollment image is required for each sample.');
        }
        return hash('sha256', $payload);
    }

    /** Lighting and sharpness of the captured photograph. Face count is checked in the browser on this same frame. */
    private function assertPhotographQuality(string $payload): void
    {
        $bytes = $this->imageBytes($payload);
        $image = @imagecreatefromstring($bytes);
        if (!$image) {
            throw new DomainException('The enrollment photograph could not be read. Capture the face again.');
        }
        $width = imagesx($image);
        $height = imagesy($image);
        if ($width < 64 || $height < 64) {
            imagedestroy($image);
            throw new DomainException('Move closer so the face fills more of the photograph.');
        }
        $sum = 0.0;
        $energy = 0.0;
        $count = 0;
        $stepX = max(1, (int) floor($width / 48));
        $stepY = max(1, (int) floor($height / 48));
        for ($y = 0; $y < $height; $y += $stepY) {
            $previous = null;
            for ($x = 0; $x < $width; $x += $stepX) {
                $rgb = imagecolorat($image, $x, $y);
                $luminance = (($rgb >> 16) & 255) * 0.299 + (($rgb >> 8) & 255) * 0.587 + ($rgb & 255) * 0.114;
                $sum += $luminance;
                $count++;
                if ($previous !== null) {
                    $energy += abs($luminance - $previous);
                }
                $previous = $luminance;
            }
        }
        imagedestroy($image);
        if ($count < 16) {
            throw new DomainException('The enrollment photograph could not be checked. Capture the face again.');
        }
        $mean = $sum / $count;
        if ($mean < 42.0 || $mean > 215.0) {
            throw new DomainException('The photograph is too dark or too bright. Improve the lighting and capture again.');
        }
        if (($energy / $count) < 3.5) {
            throw new DomainException('The photograph is not sharp enough. Hold still and capture the face again.');
        }
    }

    private function imageBytes(string $payload): string
    {
        $payload = trim($payload);
        if (preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $payload, $match)) {
            $bytes = base64_decode(substr($payload, strlen($match[0])), true);
            if ($bytes === false || $bytes === '') {
                throw new DomainException('Invalid enrollment image encoding.');
            }
            return $bytes;
        }
        $decoded = base64_decode($payload, true);
        if ($decoded !== false && $decoded !== '') {
            return $decoded;
        }
        if ($payload === '') {
            throw new DomainException('The enrollment photograph is required.');
        }
        return $payload;
    }

    private function captureMethod(int $sampleCount): string
    {
        if ($sampleCount === 1) {
            return 'single';
        }
        if ($sampleCount > 1) {
            return 'legacy_multi';
        }
        return 'none';
    }

    /** @param array<string,mixed> $payload @return array{descriptor_sha256:string,image_sha256:array<int,string>}|null */
    private function storedCapture(array $payload): ?array
    {
        $capture = is_array($payload['capture'] ?? null) ? $payload['capture'] : array();
        $descriptor = (string) ($capture['descriptor_sha256'] ?? ($payload['sample_sha256'] ?? ''));
        $images = array();
        foreach ((array) ($capture['image_sha256'] ?? array()) as $hash) {
            $hash = strtolower(trim((string) $hash));
            if (strlen($hash) !== 64 || !ctype_xdigit($hash)) {
                return null;
            }
            $images[] = $hash;
        }
        if (strlen($descriptor) !== 64 || !ctype_xdigit($descriptor) || (count($images) !== 1 && count($images) !== 3)) {
            return null;
        }
        return array(
            'descriptor_sha256' => strtolower($descriptor),
            'image_sha256' => $images,
        );
    }

    /** @param array{descriptor_sha256:string,image_sha256:array<int,string>} $left @param array{descriptor_sha256:string,image_sha256:array<int,string>} $right */
    private function sameCapture(array $left, array $right): bool
    {
        if (!hash_equals((string) $left['descriptor_sha256'], (string) $right['descriptor_sha256'])) {
            return false;
        }
        $rightImages = array_values($right['image_sha256']);
        $leftImages = array_values($left['image_sha256']);
        if ((count($leftImages) !== 1 && count($leftImages) !== 3) || count($leftImages) !== count($rightImages)) {
            return false;
        }
        foreach ($leftImages as $index => $hash) {
            if (!hash_equals((string) $hash, (string) $rightImages[$index])) {
                return false;
            }
        }
        return true;
    }

    /** @param array<int,mixed> $rows @return array<int,array<string,int>> */
    private function versionKey(array $rows): array
    {
        $out = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $employeeId = (int) ($row['hrms_employee_id'] ?? 0);
            $enrollmentId = (int) ($row['enrollment_id'] ?? 0);
            $templateId = (int) ($row['template_id'] ?? 0);
            if ($employeeId <= 0 || $enrollmentId <= 0 || $templateId <= 0) {
                continue;
            }
            $out[] = array(
                'hrms_employee_id' => $employeeId,
                'enrollment_id' => $enrollmentId,
                'template_id' => $templateId,
            );
        }
        usort($out, static function (array $a, array $b): int {
            if ($a['hrms_employee_id'] === $b['hrms_employee_id']) {
                return $a['enrollment_id'] <=> $b['enrollment_id'];
            }
            return $a['hrms_employee_id'] <=> $b['hrms_employee_id'];
        });
        return $out;
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private function integrityRow(array $row, string $reason): array
    {
        return array(
            'hrms_employee_id' => (int) ($row['hrms_employee_id'] ?? 0),
            'enrollment_id' => (int) ($row['enrollment_id'] ?? 0),
            'template_id' => (int) ($row['template_id'] ?? 0),
            'branch_id' => (string) ($row['branch_id'] ?? ''),
            'reason' => $reason,
        );
    }

    /** @param array<int,array<string,mixed>> $rows @return array<int,array<string,mixed>> */
    private function publicIntegrity(array $rows): array
    {
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'enrollment_id' => (int) ($row['enrollment_id'] ?? 0),
                'template_id' => (int) ($row['template_id'] ?? 0),
                'reason' => (string) ($row['reason'] ?? 'unreadable_template'),
            );
        }
        return $out;
    }

    /** @return array<string,mixed>|null */
    private function hrmsPerson(string $brand, int $employeeId): ?array
    {
        if ($employeeId <= 0) {
            return null;
        }
        $row = \Config\HRMS_Database::ci()->query(
            'SELECT id, brand_id, branch_id, employee_code, first_name, last_name, display_name, status
             FROM hrms_users WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brand, $employeeId)
        )->getRowArray();
        return $row ?: null;
    }

    /** @param array<string,mixed> $person */
    private function personName(array $person): string
    {
        $name = trim((string) ($person['display_name'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($person['first_name'] ?? '') . ' ' . (string) ($person['last_name'] ?? ''));
        }
        return $name;
    }

    private function enrollmentTimestamp(string $brand, int $enrollmentId): string
    {
        $row = Attendance_Database::ci()->query(
            'SELECT enrolled_at FROM face_enrollments WHERE id = ? AND brand_id = ? LIMIT 1',
            array($enrollmentId, $brand)
        )->getRowArray();
        return $row ? (string) $row['enrolled_at'] : '';
    }

    /** @return array<string,mixed> */
    private function lockedSuspected(string $brand, int $employeeId, int $reviewId): array
    {
        $suspected = $this->auditRow($reviewId);
        if (!$suspected
            || (string) ($suspected['action_key'] ?? '') !== 'attendance.face.duplicate_suspected'
            || (string) ($suspected['brand_id'] ?? '') !== $brand
            || (int) ($suspected['record_id'] ?? 0) !== $employeeId) {
            throw new DomainException('That duplicate review was not found for this employee.');
        }
        return $suspected;
    }

    /** @param array<int,array<string,int>> $versions */
    private function assertConflictsInScope(string $brand, array $versions, callable $mayOpen): void
    {
        foreach ($versions as $version) {
            $person = $this->hrmsPerson($brand, (int) $version['hrms_employee_id']);
            if (!$person || !$mayOpen((string) $person['branch_id'])) {
                throw new DomainException('A conflicting enrollment is outside your authorized branch. No employee details were released, and clearance was not recorded.');
            }
        }
    }

    private function assertTargetIdentity(string $brand, int $employeeId, string $givenCode): void
    {
        $person = $this->hrmsPerson($brand, $employeeId);
        $expected = $person ? trim((string) ($person['employee_code'] ?? '')) : '';
        $given = trim($givenCode);
        if ($expected === '' || strcasecmp($given, $expected) !== 0) {
            throw new DomainException('Employee identity was not verified. Enter the employee code of the person being enrolled from the employee record.');
        }
    }

    /** @param array<int,array<string,int>> $versions @param array<int,array<string,mixed>> $submitted */
    private function assertIdentityCodes(string $brand, array $versions, array $submitted): void
    {
        $codes = array();
        foreach ($submitted as $row) {
            if (!is_array($row)) {
                continue;
            }
            $codes[(int) ($row['hrms_employee_id'] ?? 0)] = trim((string) ($row['employee_code'] ?? ''));
        }
        foreach ($versions as $version) {
            $person = $this->hrmsPerson($brand, (int) $version['hrms_employee_id']);
            $expected = $person ? trim((string) ($person['employee_code'] ?? '')) : '';
            $given = $codes[(int) $version['hrms_employee_id']] ?? '';
            if ($expected === '' || strcasecmp($given, $expected) !== 0) {
                throw new DomainException('Employee identity was not verified. Enter the employee code from the employee record.');
            }
        }
    }

    private function acquireReviewLock(int $reviewId): string
    {
        $lock = 'hrms-face-review-' . $reviewId;
        $db = \Config\HRMS_Database::ci();
        $row = $db->query('SELECT GET_LOCK(?, 5) AS lock_acquired', array($lock))->getRowArray();
        if ((int) ($row['lock_acquired'] ?? 0) !== 1) {
            throw new DomainException('Another reviewer is deciding this duplicate enrollment. Retry shortly.');
        }
        return $lock;
    }

    /**
     * Current duplicate-review authority. A company Owner qualifies without the
     * role key. A wildcard or enrollment permission does not.
     *
     * @return array{allowed:bool,owner:bool,reason:string}
     */
    public function reviewerDecision(string $brand, int $actorId): array
    {
        $authority = $this->reviewerAuthority($brand, $actorId);
        return array(
            'allowed' => !empty($authority['allowed']),
            'owner' => !empty($authority['owner']),
            'reason' => (string) ($authority['reason'] ?? ''),
        );
    }

    /** @return array{allowed:bool,owner:bool,reason:string,may_open:callable|null} */
    private function reviewerAuthority(string $brand, int $reviewerId): array
    {
        $denied = array('allowed' => false, 'owner' => false, 'reason' => 'permission_revoked', 'may_open' => null);
        if ($reviewerId <= 0) {
            $denied['reason'] = 'reviewer_missing';
            return $denied;
        }
        $person = $this->hrmsPerson($brand, $reviewerId);
        if (!$person || (string) ($person['status'] ?? '') !== 'active') {
            $denied['reason'] = 'reviewer_inactive';
            return $denied;
        }
        $scope = new \App\Services\HRMS\Employees\EmployeeAssignmentScopeService();
        $assignment = $scope->resolve($brand, $reviewerId, (string) ($person['branch_id'] ?? ''));
        if (empty($assignment['ok'])) {
            $denied['reason'] = 'factor_unauthorized';
            return $denied;
        }
        $owner = !empty($assignment['is_company_owner']);
        $exact = $this->exactReviewGrant($brand, $reviewerId, (string) ($person['branch_id'] ?? ''));
        if (!$owner && !$exact) {
            $denied['reason'] = 'permission_revoked';
            return $denied;
        }
        $sessionBranch = (string) ($assignment['default_branch_id'] ?? ($person['branch_id'] ?? ''));
        $mayOpen = static function ($branchId) use ($scope, $brand, $reviewerId, $sessionBranch) {
            return $scope->actorMayOpenEmployee($brand, $reviewerId, $sessionBranch, $branchId);
        };
        return array(
            'allowed' => true,
            'owner' => $owner,
            'reason' => $owner ? 'company_owner' : 'duplicate_review',
            'may_open' => $mayOpen,
        );
    }

    private function exactReviewGrant(string $brand, int $userId, string $branchId): bool
    {
        $permissions = (new \App\Models\HRMS\HRMSBaseModel())->getHrmsUserPermissions($userId, $brand, $branchId);
        $granted = in_array('attendance.face.duplicate_review', $permissions, true);
        $override = \Config\HRMS_Database::ci()->query(
            "SELECT upo.allowed
             FROM hrms_user_permission_overrides upo
             INNER JOIN hrms_permissions p ON p.id = upo.permission_id AND p.status = 'active'
             WHERE upo.brand_id = ? AND upo.user_id = ? AND p.permission_key = 'attendance.face.duplicate_review'
             ORDER BY upo.id DESC LIMIT 1",
            array($brand, $userId)
        )->getRowArray();
        if ($override) {
            return (int) $override['allowed'] === 1;
        }
        return $granted;
    }

    private function intersectScope(callable $authorityScope, callable $callerScope): callable
    {
        return static function ($branchId) use ($authorityScope, $callerScope) {
            return $authorityScope($branchId) && $callerScope($branchId);
        };
    }

    /** @param array<string,int|string> $version */
    private function conflictStillEligible(string $brand, array $version, callable $mayOpen): string
    {
        $person = $this->hrmsPerson($brand, (int) $version['hrms_employee_id']);
        if (!$person || (string) ($person['status'] ?? '') !== 'active') {
            return 'conflict_ineligible';
        }
        if (!$mayOpen((string) $person['branch_id'])) {
            return 'outside_scope';
        }
        $row = Attendance_Database::ci()->query(
            "SELECT fe.status, fe.branch_id, ft.is_active, u.status AS user_status, u.hrms_employee_id
             FROM face_enrollments fe
             JOIN users u ON u.id = fe.user_id AND u.brand_id = fe.brand_id
             JOIN face_templates ft ON ft.enrollment_id = fe.id AND ft.user_id = fe.user_id AND ft.id = ?
             WHERE fe.id = ? AND fe.brand_id = ? AND fe.hrms_employee_id = ?
             LIMIT 1",
            array(
                (int) $version['template_id'],
                (int) $version['enrollment_id'],
                $brand,
                (int) $version['hrms_employee_id'],
            )
        )->getRowArray();
        if (!$row
            || (string) ($row['status'] ?? '') !== 'active'
            || (int) ($row['is_active'] ?? 0) !== 1
            || (string) ($row['user_status'] ?? '') !== 'active'
            || (int) ($row['hrms_employee_id'] ?? 0) !== (int) $version['hrms_employee_id']
            || (string) ($row['branch_id'] ?? '') !== (string) $person['branch_id']) {
            return 'conflict_ineligible';
        }
        return '';
    }

    private function invalidateClearance(int $reviewId, string $brand, string $reason): void
    {
        \Config\HRMS_Database::ci()->query(
            "UPDATE hrms_audit_logs
             SET new_data = JSON_SET(COALESCE(new_data, JSON_OBJECT()), '$.invalidated_at', ?, '$.invalid_reason', ?)
             WHERE id = ? AND brand_id = ? AND action_key = 'attendance.face.duplicate_cleared'
               AND JSON_EXTRACT(new_data, '$.consumed_at') IS NULL
               AND JSON_EXTRACT(new_data, '$.invalidated_at') IS NULL",
            array(date('Y-m-d H:i:s'), $reason, $reviewId, $brand)
        );
    }

    /** @param array{descriptor_sha256:string,image_sha256:array<int,string>} $capture @param array<int,array<string,int|string>> $liveVersions */
    private function claimClearance(string $brand, int $employeeId, int $actorId, int $reviewId, array $capture, array $liveVersions): int
    {
        if ($reviewId <= 0) {
            return 0;
        }
        $row = $this->auditRow($reviewId);
        if (!$row
            || (string) ($row['action_key'] ?? '') !== 'attendance.face.duplicate_cleared'
            || (string) ($row['brand_id'] ?? '') !== $brand
            || (int) ($row['record_id'] ?? 0) !== $employeeId) {
            return 0;
        }
        $payload = $this->decodeAudit($row['new_data'] ?? null);
        if (!empty($payload['consumed_at']) || !empty($payload['invalidated_at']) || empty($payload['identity_verified'])) {
            return 0;
        }
        $reviewerId = (int) ($payload['reviewer_hrms_user_id'] ?? 0);
        $stored = $this->storedCapture($payload);
        $reason = '';
        $invalidate = false;
        $created = strtotime((string) ($row['created_at'] ?? ''));
        if ($created === false || $created < (time() - 1800)) {
            $reason = 'expired';
            $invalidate = true;
        } elseif ((int) ($payload['target_hrms_employee_id'] ?? 0) !== $employeeId || (string) ($payload['brand_id'] ?? '') !== $brand) {
            $reason = 'conflict_ineligible';
            $invalidate = true;
        } elseif ($stored === null || !$this->sameCapture($stored, $capture)) {
            $reason = 'capture_mismatch';
        } elseif ($this->versionKey((array) ($payload['conflicts'] ?? array())) !== $this->versionKey($liveVersions)) {
            $reason = 'conflict_ineligible';
            $invalidate = true;
        } else {
            $authority = $this->reviewerAuthority($brand, $reviewerId);
            if (empty($authority['allowed']) || !$authority['may_open']) {
                $reason = (string) ($authority['reason'] ?? 'permission_revoked');
                if (!in_array($reason, array('permission_revoked', 'factor_unauthorized', 'reviewer_inactive', 'reviewer_missing'), true)) {
                    $reason = 'permission_revoked';
                }
                $invalidate = true;
            } else {
                $target = $this->hrmsPerson($brand, $employeeId);
                if (!$target || (string) ($target['status'] ?? '') !== 'active' || !$authority['may_open']((string) $target['branch_id'])) {
                    $reason = 'outside_scope';
                    $invalidate = true;
                }
                foreach ($this->versionKey((array) ($payload['conflicts'] ?? array())) as $version) {
                    if ($reason !== '') {
                        break;
                    }
                    $eligibility = $this->conflictStillEligible($brand, $version, $authority['may_open']);
                    if ($eligibility !== '') {
                        $reason = $eligibility;
                        $invalidate = true;
                    }
                }
            }
        }
        if ($reason !== '') {
            if ($invalidate) {
                $this->invalidateClearance($reviewId, $brand, $reason);
            }
            $this->writeHrmsAudit($brand, (string) ($row['branch_id'] ?? ''), $actorId, $employeeId, 'attendance.face.duplicate_clearance_rejected', array(
                'clearance_id' => $reviewId,
                'reason' => $reason,
                'invalidated' => $invalidate,
                'reviewer_hrms_user_id' => $reviewerId,
                'submitted_by_hrms_user_id' => $actorId,
            ));
            return 0;
        }
        $db = \Config\HRMS_Database::ci();
        $claimed = $db->query(
            "UPDATE hrms_audit_logs
             SET new_data = JSON_SET(COALESCE(new_data, JSON_OBJECT()), '$.consumed_at', ?, '$.claimed_by', ?)
             WHERE id = ? AND brand_id = ? AND action_key = 'attendance.face.duplicate_cleared'
               AND JSON_EXTRACT(new_data, '$.consumed_at') IS NULL
               AND JSON_EXTRACT(new_data, '$.invalidated_at') IS NULL
               AND CAST(JSON_UNQUOTE(JSON_EXTRACT(new_data, '$.reviewer_hrms_user_id')) AS UNSIGNED) = ?",
            array(date('Y-m-d H:i:s'), $actorId, $reviewId, $brand, $reviewerId)
        );
        if ($claimed === false || $db->affectedRows() !== 1) {
            return 0;
        }
        return $reviewId;
    }

    private function releaseClearance(int $reviewId, string $brand, int $actorId): void
    {
        \Config\HRMS_Database::ci()->query(
            "UPDATE hrms_audit_logs
             SET new_data = JSON_REMOVE(new_data, '$.consumed_at', '$.claimed_by')
             WHERE id = ? AND brand_id = ? AND action_key = 'attendance.face.duplicate_cleared'
               AND JSON_EXTRACT(new_data, '$.enrollment_id') IS NULL
               AND JSON_EXTRACT(new_data, '$.claimed_by') IS NOT NULL
               AND CAST(JSON_UNQUOTE(JSON_EXTRACT(new_data, '$.claimed_by')) AS UNSIGNED) = ?",
            array($reviewId, $brand, $actorId)
        );
    }

    private function finalizeClearance(int $reviewId, string $brand, int $enrollmentId): void
    {
        \Config\HRMS_Database::ci()->query(
            "UPDATE hrms_audit_logs
             SET new_data = JSON_SET(COALESCE(new_data, JSON_OBJECT()), '$.enrollment_id', ?)
             WHERE id = ? AND brand_id = ? AND action_key = 'attendance.face.duplicate_cleared'",
            array($enrollmentId, $reviewId, $brand)
        );
    }

    /** @return array<string,mixed> */
    private function committedFallback(string $brand, int $employeeId, int $enrollmentId, int $sampleCount = 1): array
    {
        try {
            $payload = $this->metadata($brand, $employeeId);
            if ((int) ($payload['enrollment_id'] ?? 0) === $enrollmentId) {
                return $payload;
            }
        } catch (\Throwable $e) {
            log_message('error', 'Committed face enrollment metadata retry failed for enrollment ' . $enrollmentId);
        }
        return array(
            'face_enrolled' => true,
            'enrollment_id' => $enrollmentId,
            'face_id' => $enrollmentId,
            'enrolled_at' => date('Y-m-d H:i:s'),
            'sample_count' => $sampleCount > 0 ? $sampleCount : 1,
            'capture_method' => $this->captureMethod($sampleCount > 0 ? $sampleCount : 1),
            'enrollment_status' => 'enrolled',
            'images' => array(),
        );
    }
}
