<?php
require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
$db = Config\HRMS_Database::connect();

$sql = <<<'SQL'
CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `hrms_v_daily_attendance` AS
SELECT
  `da`.`id` AS `id`,
  `da`.`brand_id` AS `brand_id`,
  `da`.`branch_id` AS `branch_id`,
  `b`.`branch_name` AS `branch_name`,
  `da`.`user_id` AS `user_id`,
  `u`.`employee_code` AS `employee_code`,
  `u`.`biometric_code` AS `biometric_code`,
  `u`.`display_name` AS `display_name`,
  `u`.`work_email` AS `work_email`,
  `u`.`mobile` AS `mobile`,
  `da`.`department_id` AS `department_id`,
  `d`.`department_name` AS `department_name`,
  `da`.`designation_id` AS `designation_id`,
  `des`.`designation_name` AS `designation_name`,
  `da`.`shift_id` AS `shift_id`,
  `s`.`shift_name` AS `shift_name`,
  `s`.`shift_code` AS `shift_code`,
  `da`.`attendance_location_id` AS `attendance_location_id`,
  `al`.`location_name` AS `location_name`,
  `da`.`attendance_date` AS `attendance_date`,
  `da`.`scheduled_start_time` AS `scheduled_start_time`,
  `da`.`scheduled_end_time` AS `scheduled_end_time`,
  `da`.`check_in_at` AS `check_in_at`,
  `da`.`check_out_at` AS `check_out_at`,
  CAST(TIME_FORMAT(`da`.`check_in_at`, '%h:%i %p') AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci AS `check_in_display`,
  CAST(TIME_FORMAT(`da`.`check_out_at`, '%h:%i %p') AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci AS `check_out_display`,
  `da`.`work_minutes` AS `work_minutes`,
  `da`.`late_minutes` AS `late_minutes`,
  `da`.`early_leave_minutes` AS `early_leave_minutes`,
  `da`.`overtime_minutes` AS `overtime_minutes`,
  `da`.`status` AS `status`,
  `da`.`approval_status` AS `approval_status`,
  `da`.`source` AS `source`,
  `da`.`is_manual` AS `is_manual`,
  `da`.`is_correction_applied` AS `is_correction_applied`,
  `da`.`manual_reason` AS `manual_reason`,
  `da`.`notes` AS `notes`,
  `da`.`created_at` AS `created_at`,
  `da`.`updated_at` AS `updated_at`
FROM `hrms_daily_attendance` `da`
JOIN `hrms_users` `u` ON `u`.`id` = `da`.`user_id`
LEFT JOIN `hrms_branches` `b` ON `b`.`id` = `da`.`branch_id`
LEFT JOIN `hrms_departments` `d` ON `d`.`id` = `da`.`department_id`
LEFT JOIN `hrms_designations` `des` ON `des`.`id` = `da`.`designation_id`
LEFT JOIN `hrms_shifts` `s` ON `s`.`id` = `da`.`shift_id`
LEFT JOIN `hrms_attendance_locations` `al` ON `al`.`id` = `da`.`attendance_location_id`
SQL;

if (!$db->query($sql)) {
    fwrite(STDERR, 'View recreate failed: ' . $db->error . PHP_EOL);
    exit(1);
}
echo "hrms_v_daily_attendance recreated with utf8mb4_general_ci display columns.\n";
