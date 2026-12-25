<?php

namespace App\Services\Messaging;

use Config\Messaging\Database;

/**
 * Lightweight display directory for Messaging.
 *
 * factor_user_id remains the identity authority. This table only caches display
 * metadata so the Messaging backend does not need HRMS/PMS/CRM database joins.
 *
 * PHP 7.4 compatible.
 */
class MessagingDirectoryService
{
    /** @var \mysqli */
    private $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function upsertProfile(array $profile): bool
    {
        $brandId = (int) ($profile['brand_id'] ?? 0);
        $factorUserId = (int) ($profile['factor_user_id'] ?? 0);
        if ($brandId <= 0 || $factorUserId <= 0) {
            return false;
        }

        $displayName = trim((string) ($profile['display_name'] ?? ''));
        if ($displayName === '') {
            $displayName = 'User ' . $factorUserId;
        }

        $sql = "
            INSERT INTO msg_directory_profiles
                (brand_id, factor_user_id, display_name, work_email, employee_code, mobile,
                 user_type, branch_name, department_name, designation_name, profile_photo_path,
                 profile_source, status, can_message, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                display_name = VALUES(display_name),
                work_email = CASE WHEN VALUES(work_email) <> '' THEN VALUES(work_email) ELSE work_email END,
                employee_code = CASE WHEN VALUES(employee_code) <> '' THEN VALUES(employee_code) ELSE employee_code END,
                mobile = CASE WHEN VALUES(mobile) <> '' THEN VALUES(mobile) ELSE mobile END,
                user_type = CASE WHEN VALUES(user_type) <> '' THEN VALUES(user_type) ELSE user_type END,
                branch_name = CASE WHEN VALUES(branch_name) <> '' THEN VALUES(branch_name) ELSE branch_name END,
                department_name = CASE WHEN VALUES(department_name) <> '' THEN VALUES(department_name) ELSE department_name END,
                designation_name = CASE WHEN VALUES(designation_name) <> '' THEN VALUES(designation_name) ELSE designation_name END,
                profile_photo_path = CASE WHEN VALUES(profile_photo_path) <> '' THEN VALUES(profile_photo_path) ELSE profile_photo_path END,
                profile_source = VALUES(profile_source),
                status = VALUES(status),
                can_message = VALUES(can_message),
                updated_at = NOW()
        ";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new \RuntimeException('Unable to prepare Messaging directory upsert: ' . $this->db->error);
        }

        $workEmail = trim((string) ($profile['work_email'] ?? ''));
        $employeeCode = trim((string) ($profile['employee_code'] ?? ''));
        $mobile = trim((string) ($profile['mobile'] ?? ''));
        $userType = trim((string) ($profile['user_type'] ?? ''));
        $branchName = trim((string) ($profile['branch_name'] ?? ''));
        $departmentName = trim((string) ($profile['department_name'] ?? ''));
        $designationName = trim((string) ($profile['designation_name'] ?? ''));
        $photo = trim((string) ($profile['profile_photo_path'] ?? ''));
        $source = trim((string) ($profile['profile_source'] ?? 'platform'));
        $status = trim((string) ($profile['status'] ?? 'active'));
        $canMessage = !empty($profile['can_message']) ? 1 : 0;

        $stmt->bind_param(
            'iisssssssssssi',
            $brandId,
            $factorUserId,
            $displayName,
            $workEmail,
            $employeeCode,
            $mobile,
            $userType,
            $branchName,
            $departmentName,
            $designationName,
            $photo,
            $source,
            $status,
            $canMessage
        );

        $ok = $stmt->execute();
        $error = $stmt->error;
        $stmt->close();
        if (!$ok) {
            throw new \RuntimeException('Unable to sync Messaging directory profile: ' . $error);
        }
        return true;
    }

    /**
     * Publish an already-authorized host-module directory snapshot.
     * The central directory stores only display metadata and Factor identity.
     */
    public function upsertProfiles(array $profiles): int
    {
        $saved = 0;
        $this->db->begin_transaction();
        try {
            foreach ($profiles as $profile) {
                if (!is_array($profile)) {
                    continue;
                }
                if ($this->upsertProfile($profile)) {
                    $saved++;
                }
            }
            if (!$this->db->commit()) {
                throw new \RuntimeException('Unable to commit Messaging directory sync.');
            }
            return $saved;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
