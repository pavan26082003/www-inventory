<?php

namespace App\Services\HRMS\Messaging;

use App\Services\Messaging\MessagingDirectoryService;
use Config\Database;
use Config\HRMS_Database;

/**
 * HRMS host adapter for the module-neutral Messaging directory.
 *
 * HRMS publishes eligible Factor-linked display profiles. The central
 * Messaging controller/models never query HRMS and persist only factor_user_id.
 * PHP 7.4 compatible.
 */
class HrmsMessagingDirectoryPublisher
{
    public function publishBrand($brandId): int
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return 0;
        }

        $db = HRMS_Database::ci();
        $rows = $db->query(
            "SELECT u.factor_user_id,u.employee_code,u.display_name,u.work_email,u.mobile,u.user_type,
                    b.branch_name,d.department_name,des.designation_name,us.profile_photo_path
             FROM hrms_users u
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=u.branch_id AND b.brand_id=u.brand_id
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=u.brand_id
             LEFT JOIN hrms_user_settings us ON us.user_id=u.id AND us.brand_id=u.brand_id
             WHERE u.brand_id=? AND u.user_type='employee' AND u.status='active'
               AND u.can_login=1 AND u.factor_user_id IS NOT NULL AND u.factor_user_id>0
             ORDER BY u.id ASC",
            array($brandId)
        )->getResultArray();

        $factorIds = array();
        foreach ($rows as $row) {
            $factorId = (int) ($row['factor_user_id'] ?? 0);
            if ($factorId > 0) { $factorIds[$factorId] = $factorId; }
        }
        if (!$factorIds) {
            return 0;
        }
        $placeholders = implode(',', array_fill(0, count($factorIds), '?'));
        $factorRows = Database::connect('default', false)->query(
            "SELECT id FROM users WHERE id IN ({$placeholders}) AND status='active' AND deleted=0 AND disable_login=0",
            array_values($factorIds)
        )->getResultArray();
        $validFactorIds = array();
        foreach ($factorRows as $factorRow) {
            $validFactorIds[(int) $factorRow['id']] = true;
        }

        $profiles = array();
        foreach ($rows as $row) {
            $factorId = (int) ($row['factor_user_id'] ?? 0);
            if ($factorId <= 0 || empty($validFactorIds[$factorId])) {
                continue;
            }
            $profiles[] = array(
                'brand_id' => $brandId,
                'factor_user_id' => $factorId,
                'display_name' => (string) ($row['display_name'] ?? ''),
                'work_email' => (string) ($row['work_email'] ?? ''),
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'mobile' => (string) ($row['mobile'] ?? ''),
                'user_type' => (string) ($row['user_type'] ?? 'employee'),
                'branch_name' => (string) ($row['branch_name'] ?? ''),
                'department_name' => (string) ($row['department_name'] ?? ''),
                'designation_name' => (string) ($row['designation_name'] ?? ''),
                'profile_photo_path' => $this->visiblePhoto((string) ($row['profile_photo_path'] ?? '')),
                'profile_source' => 'hrms',
                'status' => 'active',
                'can_message' => 1,
            );
        }

        return (new MessagingDirectoryService())->upsertProfiles($profiles);
    }

    private function visiblePhoto(string $path): string
    {
        try {
            return (new \App\Services\HRMS\HRMSStorageService())->existingPublicPath($path);
        } catch (\Throwable $e) {
            return '';
        }
    }
}
