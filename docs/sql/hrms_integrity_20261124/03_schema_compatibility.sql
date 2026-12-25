-- Schema compatibility for MySQL 5.7.44 and a different Factor schema name.
-- Removes the cross-database foreign key when it exists.
-- Restores fk_hrms_org_rule_audit_profile only when it is missing and no orphans remain.
-- Does not add a foreign key to factor_db1 or factor_db2.
-- Does not rewrite attendance views. Production views that join the local Factor
-- schema must stay as they are; do not replace this database with a local dump.
-- Safe to run more than once.

SET @cross_fk := (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_work_location_settings'
    AND CONSTRAINT_NAME = 'fk_hrms_work_location_settings_branch'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql := IF(
  @cross_fk > 0,
  'ALTER TABLE `hrms_work_location_settings` DROP FOREIGN KEY `fk_hrms_work_location_settings_branch`',
  'SELECT ''work location Factor foreign key already absent'' AS migration_note'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @orphans := (
  SELECT COUNT(*)
  FROM hrms_org_rule_audit_logs a
  LEFT JOIN hrms_employee_attendance_profiles p ON p.id = a.employee_profile_id
  WHERE a.employee_profile_id IS NOT NULL AND p.id IS NULL
);
SET @has_fk := (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'hrms_org_rule_audit_logs'
    AND CONSTRAINT_NAME = 'fk_hrms_org_rule_audit_profile'
    AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @sql := IF(
  @orphans > 0,
  'SELECT ''audit profile foreign key not added; orphan rows remain'' AS migration_note',
  IF(
    @has_fk > 0,
    'SELECT ''audit profile foreign key already present'' AS migration_note',
    'ALTER TABLE `hrms_org_rule_audit_logs` ADD CONSTRAINT `fk_hrms_org_rule_audit_profile` FOREIGN KEY (`employee_profile_id`) REFERENCES `hrms_employee_attendance_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE'
  )
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
