-- MySQL dump 10.13  Distrib 8.0.46, for Win64 (x86_64)
--
-- Host: localhost    Database: hrms_db
-- ------------------------------------------------------
-- Server version	8.0.46

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `backup_demo_hrms_attendance_punches`
--

DROP TABLE IF EXISTS `backup_demo_hrms_attendance_punches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_demo_hrms_attendance_punches` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `daily_attendance_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `shift_id` bigint unsigned DEFAULT NULL,
  `attendance_location_id` bigint unsigned DEFAULT NULL,
  `punch_type` enum('check_in','check_out','break_in','break_out') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `punch_time` datetime NOT NULL,
  `punch_source` enum('device','manual','bulk_import','correction') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'device',
  `biometric_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `device_identifier` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_punch_id` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `ip_address` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_demo_hrms_daily_attendance`
--

DROP TABLE IF EXISTS `backup_demo_hrms_daily_attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_demo_hrms_daily_attendance` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `shift_id` bigint unsigned DEFAULT NULL,
  `attendance_location_id` bigint unsigned DEFAULT NULL,
  `org_rule_set_id` bigint unsigned DEFAULT NULL,
  `org_rule_ids_json` json DEFAULT NULL,
  `attendance_profile_id` bigint unsigned DEFAULT NULL,
  `calendar_event_id` bigint unsigned DEFAULT NULL,
  `rule_snapshot_json` json DEFAULT NULL,
  `calculation_breakdown_json` json DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `scheduled_start_time` time DEFAULT NULL,
  `scheduled_end_time` time DEFAULT NULL,
  `check_in_at` datetime DEFAULT NULL,
  `check_out_at` datetime DEFAULT NULL,
  `work_minutes` int unsigned NOT NULL DEFAULT '0',
  `late_minutes` int unsigned NOT NULL DEFAULT '0',
  `early_leave_minutes` int unsigned NOT NULL DEFAULT '0',
  `overtime_minutes` int unsigned NOT NULL DEFAULT '0',
  `status` enum('present','late','absent','half_day','on_leave','week_off','holiday','work_from_home','missed_punch') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'absent',
  `approval_status` enum('draft','confirmed','locked') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmed',
  `source` enum('device','manual','bulk_import','correction','system') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
  `attendance_source_key` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `evidence_status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `evidence_resolved_at` datetime DEFAULT NULL,
  `evidence_resolved_by_user_id` bigint unsigned DEFAULT NULL,
  `is_manual` tinyint(1) NOT NULL DEFAULT '0',
  `is_correction_applied` tinyint(1) NOT NULL DEFAULT '0',
  `manual_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_demo_hrms_external_attendance_imports`
--

DROP TABLE IF EXISTS `backup_demo_hrms_external_attendance_imports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_demo_hrms_external_attendance_imports` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `source_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'face_recognition_api',
  `external_record_id` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_company_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_employee_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_device_id` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `employee_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attendance_date` date DEFAULT NULL,
  `check_in_time` datetime DEFAULT NULL,
  `check_out_time` datetime DEFAULT NULL,
  `working_hours` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `working_minutes` int unsigned NOT NULL DEFAULT '0',
  `confidence` decimal(6,2) DEFAULT NULL,
  `location_lat` decimal(12,8) DEFAULT NULL,
  `location_lng` decimal(12,8) DEFAULT NULL,
  `recognition_mode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_employee_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_department` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_employee_status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_created_at` datetime DEFAULT NULL,
  `import_status` enum('pending','matched','processed','unmatched','failed','skipped') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `raw_payload` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_demo_hrms_external_attendance_sync_runs`
--

DROP TABLE IF EXISTS `backup_demo_hrms_external_attendance_sync_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_demo_hrms_external_attendance_sync_runs` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `source_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'face_recognition_api',
  `brand_id` bigint unsigned NOT NULL,
  `external_company_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sync_mode` enum('manual','peak','normal','reconciliation','employee') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `requested_employee_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('running','completed','failed','skipped') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'running',
  `started_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `finished_at` datetime DEFAULT NULL,
  `imported_count` int unsigned NOT NULL DEFAULT '0',
  `updated_count` int unsigned NOT NULL DEFAULT '0',
  `skipped_count` int unsigned NOT NULL DEFAULT '0',
  `unmatched_count` int unsigned NOT NULL DEFAULT '0',
  `failed_count` int unsigned NOT NULL DEFAULT '0',
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `summary_json` json DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_demo_hrms_external_device_mappings`
--

DROP TABLE IF EXISTS `backup_demo_hrms_external_device_mappings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_demo_hrms_external_device_mappings` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `source_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'face_recognition_api',
  `external_company_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_device_id` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `attendance_location_id` bigint unsigned DEFAULT NULL,
  `device_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_em_visible_v2_hrms_departments`
--

DROP TABLE IF EXISTS `backup_em_visible_v2_hrms_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_em_visible_v2_hrms_departments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `department_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `manager_user_id` bigint unsigned DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_departments_brand_code` (`brand_id`,`department_code`),
  KEY `idx_hrms_departments_brand_id` (`brand_id`),
  KEY `idx_hrms_departments_branch_id` (`branch_id`),
  KEY `idx_hrms_departments_manager_user_id` (`manager_user_id`),
  KEY `idx_hrms_departments_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_em_visible_v2_hrms_designations`
--

DROP TABLE IF EXISTS `backup_em_visible_v2_hrms_designations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_em_visible_v2_hrms_designations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned NOT NULL,
  `designation_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `designation_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `pay_grade` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reports_to_designation_id` bigint unsigned DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_designations_brand_code` (`brand_id`,`designation_code`),
  KEY `idx_hrms_designations_brand_id` (`brand_id`),
  KEY `idx_hrms_designations_department_id` (`department_id`),
  KEY `idx_hrms_designations_reports_to` (`reports_to_designation_id`),
  KEY `idx_hrms_designations_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_em_visible_v2_hrms_org_units`
--

DROP TABLE IF EXISTS `backup_em_visible_v2_hrms_org_units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_em_visible_v2_hrms_org_units` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `unit_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'department',
  `code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `legacy_department_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `head_employee_id` bigint unsigned DEFAULT NULL,
  `status` enum('active','inactive','planned') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `sort_order` int NOT NULL DEFAULT '0',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_org_units_brand_code` (`brand_id`,`code`),
  UNIQUE KEY `uq_hrms_org_units_brand_legacy_dept` (`brand_id`,`legacy_department_id`),
  KEY `idx_hrms_org_units_brand` (`brand_id`),
  KEY `idx_hrms_org_units_parent` (`parent_id`),
  KEY `idx_hrms_org_units_type` (`unit_type`),
  KEY `idx_hrms_org_units_status` (`status`),
  KEY `idx_hrms_org_units_branch` (`branch_id`),
  KEY `idx_hrms_org_units_head` (`head_employee_id`),
  KEY `fk_hrms_org_units_legacy_dept` (`legacy_department_id`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_em_visible_v2_hrms_position_seats`
--

DROP TABLE IF EXISTS `backup_em_visible_v2_hrms_position_seats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_em_visible_v2_hrms_position_seats` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `position_id` bigint unsigned NOT NULL,
  `seat_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `control_status` enum('active','frozen','future','abolished') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_position_seats_brand_code` (`brand_id`,`seat_code`),
  KEY `idx_hrms_position_seats_brand` (`brand_id`),
  KEY `idx_hrms_position_seats_position` (`position_id`),
  KEY `idx_hrms_position_seats_status` (`control_status`)
) ENGINE=InnoDB AUTO_INCREMENT=128 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_em_visible_v2_hrms_positions`
--

DROP TABLE IF EXISTS `backup_em_visible_v2_hrms_positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_em_visible_v2_hrms_positions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `org_unit_id` bigint unsigned NOT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `position_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `reports_to_position_id` bigint unsigned DEFAULT NULL,
  `employment_type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level_name` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pay_grade` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_headcount` int unsigned NOT NULL DEFAULT '0',
  `minimum_headcount` int unsigned DEFAULT NULL,
  `status` enum('active','frozen','inactive','abolished') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_positions_brand_code` (`brand_id`,`position_code`),
  KEY `idx_hrms_positions_brand` (`brand_id`),
  KEY `idx_hrms_positions_org_unit` (`org_unit_id`),
  KEY `idx_hrms_positions_designation` (`designation_id`),
  KEY `idx_hrms_positions_branch` (`branch_id`),
  KEY `idx_hrms_positions_reports_to` (`reports_to_position_id`),
  KEY `idx_hrms_positions_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_em_visible_v2_hrms_users`
--

DROP TABLE IF EXISTS `backup_em_visible_v2_hrms_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_em_visible_v2_hrms_users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `external_user_id` bigint unsigned DEFAULT NULL,
  `factor_user_id` bigint unsigned DEFAULT NULL,
  `external_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employee_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `biometric_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `display_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `work_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `personal_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_type` enum('brand_admin','employee','contractor','system') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employee',
  `can_login` tinyint(1) NOT NULL DEFAULT '0',
  `joining_date` date DEFAULT NULL,
  `employment_type` enum('full_time','part_time','contract','intern','consultant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `employment_stage` enum('onboarding','intern','trainee','probation','confirmed','contract_active','notice_period','exited') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'probation',
  `probation_start_date` date DEFAULT NULL,
  `probation_end_date` date DEFAULT NULL,
  `confirmation_date` date DEFAULT NULL,
  `contract_start_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `exit_date` date DEFAULT NULL,
  `recruited_from_candidate_id` bigint unsigned DEFAULT NULL,
  `current_employment_period_id` bigint unsigned DEFAULT NULL,
  `main_user_sync_status` enum('pending','synced','failed','duplicate') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `main_user_sync_error` text COLLATE utf8mb4_unicode_ci,
  `main_user_synced_at` datetime DEFAULT NULL,
  `factor_verified_at` datetime DEFAULT NULL,
  `status` enum('active','inactive','blocked','resigned') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_users_brand_employee_code` (`brand_id`,`employee_code`),
  UNIQUE KEY `uq_hrms_users_brand_external_user` (`brand_id`,`external_user_id`),
  UNIQUE KEY `uq_hrms_users_brand_biometric_code` (`brand_id`,`biometric_code`),
  KEY `idx_hrms_users_brand_id` (`brand_id`),
  KEY `idx_hrms_users_branch_id` (`branch_id`),
  KEY `idx_hrms_users_department_id` (`department_id`),
  KEY `idx_hrms_users_designation_id` (`designation_id`),
  KEY `idx_hrms_users_external_user_id` (`external_user_id`),
  KEY `idx_hrms_users_can_login` (`can_login`),
  KEY `idx_hrms_users_status` (`status`),
  KEY `idx_hrms_users_employment_stage` (`employment_stage`),
  KEY `idx_hrms_users_main_user_sync_status` (`main_user_sync_status`),
  KEY `idx_hrms_users_recruited_from_candidate_id` (`recruited_from_candidate_id`),
  KEY `idx_hrms_users_factor_user` (`brand_id`,`factor_user_id`),
  KEY `idx_hrms_users_external_user` (`brand_id`,`external_user_id`),
  KEY `idx_hrms_users_factor_user_id` (`factor_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=319 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_em_visible_v2_hrms_workforce_exceptions`
--

DROP TABLE IF EXISTS `backup_em_visible_v2_hrms_workforce_exceptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_em_visible_v2_hrms_workforce_exceptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `exception_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unmapped_employee',
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','revoked') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `revoked_by_user_id` bigint unsigned DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_wf_exc_brand_emp_type` (`brand_id`,`employee_id`,`exception_type`),
  KEY `idx_hrms_wf_exc_brand` (`brand_id`),
  KEY `idx_hrms_wf_exc_employee` (`employee_id`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_emv1_hrms_departments`
--

DROP TABLE IF EXISTS `backup_emv1_hrms_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_emv1_hrms_departments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `department_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `manager_user_id` bigint unsigned DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_departments_brand_code` (`brand_id`,`department_code`),
  KEY `idx_hrms_departments_brand_id` (`brand_id`),
  KEY `idx_hrms_departments_branch_id` (`branch_id`),
  KEY `idx_hrms_departments_manager_user_id` (`manager_user_id`),
  KEY `idx_hrms_departments_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_emv1_hrms_designations`
--

DROP TABLE IF EXISTS `backup_emv1_hrms_designations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_emv1_hrms_designations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned NOT NULL,
  `designation_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `designation_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `pay_grade` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reports_to_designation_id` bigint unsigned DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_designations_brand_code` (`brand_id`,`designation_code`),
  KEY `idx_hrms_designations_brand_id` (`brand_id`),
  KEY `idx_hrms_designations_department_id` (`department_id`),
  KEY `idx_hrms_designations_reports_to` (`reports_to_designation_id`),
  KEY `idx_hrms_designations_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_emv1_hrms_org_units`
--

DROP TABLE IF EXISTS `backup_emv1_hrms_org_units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_emv1_hrms_org_units` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `unit_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'department',
  `code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `legacy_department_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `head_employee_id` bigint unsigned DEFAULT NULL,
  `status` enum('active','inactive','planned') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `sort_order` int NOT NULL DEFAULT '0',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_org_units_brand_code` (`brand_id`,`code`),
  UNIQUE KEY `uq_hrms_org_units_brand_legacy_dept` (`brand_id`,`legacy_department_id`),
  KEY `idx_hrms_org_units_brand` (`brand_id`),
  KEY `idx_hrms_org_units_parent` (`parent_id`),
  KEY `idx_hrms_org_units_type` (`unit_type`),
  KEY `idx_hrms_org_units_status` (`status`),
  KEY `idx_hrms_org_units_branch` (`branch_id`),
  KEY `idx_hrms_org_units_head` (`head_employee_id`),
  KEY `fk_hrms_org_units_legacy_dept` (`legacy_department_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_emv1_hrms_position_seats`
--

DROP TABLE IF EXISTS `backup_emv1_hrms_position_seats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_emv1_hrms_position_seats` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `position_id` bigint unsigned NOT NULL,
  `seat_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `control_status` enum('active','frozen','future','abolished') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_position_seats_brand_code` (`brand_id`,`seat_code`),
  KEY `idx_hrms_position_seats_brand` (`brand_id`),
  KEY `idx_hrms_position_seats_position` (`position_id`),
  KEY `idx_hrms_position_seats_status` (`control_status`)
) ENGINE=InnoDB AUTO_INCREMENT=124 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_emv1_hrms_positions`
--

DROP TABLE IF EXISTS `backup_emv1_hrms_positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_emv1_hrms_positions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `org_unit_id` bigint unsigned NOT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `position_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `reports_to_position_id` bigint unsigned DEFAULT NULL,
  `employment_type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level_name` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pay_grade` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_headcount` int unsigned NOT NULL DEFAULT '0',
  `minimum_headcount` int unsigned DEFAULT NULL,
  `status` enum('active','frozen','inactive','abolished') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_positions_brand_code` (`brand_id`,`position_code`),
  KEY `idx_hrms_positions_brand` (`brand_id`),
  KEY `idx_hrms_positions_org_unit` (`org_unit_id`),
  KEY `idx_hrms_positions_designation` (`designation_id`),
  KEY `idx_hrms_positions_branch` (`branch_id`),
  KEY `idx_hrms_positions_reports_to` (`reports_to_position_id`),
  KEY `idx_hrms_positions_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `backup_emv1_hrms_users`
--

DROP TABLE IF EXISTS `backup_emv1_hrms_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_emv1_hrms_users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `external_user_id` bigint unsigned DEFAULT NULL,
  `factor_user_id` bigint unsigned DEFAULT NULL,
  `external_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employee_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `biometric_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `display_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `work_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `personal_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_type` enum('brand_admin','employee','contractor','system') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employee',
  `can_login` tinyint(1) NOT NULL DEFAULT '0',
  `joining_date` date DEFAULT NULL,
  `employment_type` enum('full_time','part_time','contract','intern','consultant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `employment_stage` enum('onboarding','intern','trainee','probation','confirmed','contract_active','notice_period','exited') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'probation',
  `probation_start_date` date DEFAULT NULL,
  `probation_end_date` date DEFAULT NULL,
  `confirmation_date` date DEFAULT NULL,
  `contract_start_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `exit_date` date DEFAULT NULL,
  `recruited_from_candidate_id` bigint unsigned DEFAULT NULL,
  `current_employment_period_id` bigint unsigned DEFAULT NULL,
  `main_user_sync_status` enum('pending','synced','failed','duplicate') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `main_user_sync_error` text COLLATE utf8mb4_unicode_ci,
  `main_user_synced_at` datetime DEFAULT NULL,
  `factor_verified_at` datetime DEFAULT NULL,
  `status` enum('active','inactive','blocked','resigned') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_users_brand_employee_code` (`brand_id`,`employee_code`),
  UNIQUE KEY `uq_hrms_users_brand_external_user` (`brand_id`,`external_user_id`),
  UNIQUE KEY `uq_hrms_users_brand_biometric_code` (`brand_id`,`biometric_code`),
  KEY `idx_hrms_users_brand_id` (`brand_id`),
  KEY `idx_hrms_users_branch_id` (`branch_id`),
  KEY `idx_hrms_users_department_id` (`department_id`),
  KEY `idx_hrms_users_designation_id` (`designation_id`),
  KEY `idx_hrms_users_external_user_id` (`external_user_id`),
  KEY `idx_hrms_users_can_login` (`can_login`),
  KEY `idx_hrms_users_status` (`status`),
  KEY `idx_hrms_users_employment_stage` (`employment_stage`),
  KEY `idx_hrms_users_main_user_sync_status` (`main_user_sync_status`),
  KEY `idx_hrms_users_recruited_from_candidate_id` (`recruited_from_candidate_id`),
  KEY `idx_hrms_users_factor_user` (`brand_id`,`factor_user_id`),
  KEY `idx_hrms_users_external_user` (`brand_id`,`external_user_id`),
  KEY `idx_hrms_users_factor_user_id` (`factor_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=319 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr_20260725_133334_hrms_departments`
--

DROP TABLE IF EXISTS `bk_ldr_20260725_133334_hrms_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr_20260725_133334_hrms_departments` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `department_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `manager_user_id` bigint unsigned DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr_20260725_133334_hrms_designations`
--

DROP TABLE IF EXISTS `bk_ldr_20260725_133334_hrms_designations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr_20260725_133334_hrms_designations` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned NOT NULL,
  `designation_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `designation_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `pay_grade` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reports_to_designation_id` bigint unsigned DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr_20260725_133334_hrms_employee_job_assignments`
--

DROP TABLE IF EXISTS `bk_ldr_20260725_133334_hrms_employee_job_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr_20260725_133334_hrms_employee_job_assignments` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `reports_to_user_id` bigint unsigned DEFAULT NULL,
  `job_level` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pay_grade` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `change_type` enum('hire','promotion','transfer','demotion','correction','migration') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'migration',
  `source_module` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hrms',
  `source_reference_id` bigint unsigned DEFAULT NULL,
  `change_note` varchar(1500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive','archived','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr_20260725_133334_hrms_employee_position_assignments`
--

DROP TABLE IF EXISTS `bk_ldr_20260725_133334_hrms_employee_position_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr_20260725_133334_hrms_employee_position_assignments` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `position_id` bigint unsigned NOT NULL,
  `seat_id` bigint unsigned NOT NULL,
  `assignment_type` enum('hire','transfer','promotion','position_change','temporary','acting','legacy_migration') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hire',
  `is_primary` tinyint(1) NOT NULL DEFAULT '1',
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `status` enum('active','scheduled','ended','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `source_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr_20260725_133334_hrms_headcount_plans`
--

DROP TABLE IF EXISTS `bk_ldr_20260725_133334_hrms_headcount_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr_20260725_133334_hrms_headcount_plans` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned NOT NULL,
  `designation_id` bigint unsigned NOT NULL,
  `employment_type` enum('full_time','part_time','contract','intern','consultant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `required_headcount` int unsigned NOT NULL DEFAULT '0',
  `minimum_headcount` int unsigned NOT NULL DEFAULT '0',
  `planned_headcount` int unsigned NOT NULL DEFAULT '0',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr_20260725_133334_hrms_org_units`
--

DROP TABLE IF EXISTS `bk_ldr_20260725_133334_hrms_org_units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr_20260725_133334_hrms_org_units` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `unit_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'department',
  `code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `legacy_department_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `head_employee_id` bigint unsigned DEFAULT NULL,
  `status` enum('active','inactive','planned') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `sort_order` int NOT NULL DEFAULT '0',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr_20260725_133334_hrms_position_seats`
--

DROP TABLE IF EXISTS `bk_ldr_20260725_133334_hrms_position_seats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr_20260725_133334_hrms_position_seats` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `position_id` bigint unsigned NOT NULL,
  `seat_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `control_status` enum('active','frozen','future','abolished') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr_20260725_133334_hrms_positions`
--

DROP TABLE IF EXISTS `bk_ldr_20260725_133334_hrms_positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr_20260725_133334_hrms_positions` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `org_unit_id` bigint unsigned NOT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `position_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `position_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reports_to_position_id` bigint unsigned DEFAULT NULL,
  `employment_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level_name` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pay_grade` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_headcount` int unsigned NOT NULL DEFAULT '0',
  `minimum_headcount` int unsigned DEFAULT NULL,
  `status` enum('active','frozen','inactive','abolished') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr_20260725_133334_hrms_users`
--

DROP TABLE IF EXISTS `bk_ldr_20260725_133334_hrms_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr_20260725_133334_hrms_users` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `external_user_id` bigint unsigned DEFAULT NULL,
  `factor_user_id` bigint unsigned DEFAULT NULL,
  `external_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employee_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `biometric_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `display_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `work_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `personal_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_type` enum('brand_admin','employee','contractor','system') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employee',
  `can_login` tinyint(1) NOT NULL DEFAULT '0',
  `joining_date` date DEFAULT NULL,
  `employment_type` enum('full_time','part_time','contract','intern','consultant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `employment_stage` enum('onboarding','intern','trainee','probation','confirmed','contract_active','notice_period','exited') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'probation',
  `probation_start_date` date DEFAULT NULL,
  `probation_end_date` date DEFAULT NULL,
  `confirmation_date` date DEFAULT NULL,
  `contract_start_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `exit_date` date DEFAULT NULL,
  `recruited_from_candidate_id` bigint unsigned DEFAULT NULL,
  `current_employment_period_id` bigint unsigned DEFAULT NULL,
  `main_user_sync_status` enum('pending','synced','failed','duplicate') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `main_user_sync_error` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `main_user_synced_at` datetime DEFAULT NULL,
  `factor_verified_at` datetime DEFAULT NULL,
  `status` enum('active','inactive','blocked','resigned') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr_20260725_133334_hrms_workforce_authority`
--

DROP TABLE IF EXISTS `bk_ldr_20260725_133334_hrms_workforce_authority`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr_20260725_133334_hrms_workforce_authority` (
  `brand_id` bigint unsigned NOT NULL,
  `authority_source` enum('legacy_headcount','positions') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'legacy_headcount',
  `activated_at` datetime DEFAULT NULL,
  `activated_by_user_id` bigint unsigned DEFAULT NULL,
  `activation_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `rolled_back_at` datetime DEFAULT NULL,
  `rolled_back_by_user_id` bigint unsigned DEFAULT NULL,
  `rollback_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr_20260725_133334_hrms_workforce_exceptions`
--

DROP TABLE IF EXISTS `bk_ldr_20260725_133334_hrms_workforce_exceptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr_20260725_133334_hrms_workforce_exceptions` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `exception_type` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unmapped_employee',
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','revoked') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `revoked_by_user_id` bigint unsigned DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr________________20260725_hrms_departments`
--

DROP TABLE IF EXISTS `bk_ldr________________20260725_hrms_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr________________20260725_hrms_departments` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `department_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `manager_user_id` bigint unsigned DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr________________20260725_hrms_designations`
--

DROP TABLE IF EXISTS `bk_ldr________________20260725_hrms_designations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr________________20260725_hrms_designations` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned NOT NULL,
  `designation_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `designation_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `pay_grade` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reports_to_designation_id` bigint unsigned DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr________________20260725_hrms_employee_job_assignments`
--

DROP TABLE IF EXISTS `bk_ldr________________20260725_hrms_employee_job_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr________________20260725_hrms_employee_job_assignments` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `reports_to_user_id` bigint unsigned DEFAULT NULL,
  `job_level` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pay_grade` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `change_type` enum('hire','promotion','transfer','demotion','correction','migration') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'migration',
  `source_module` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hrms',
  `source_reference_id` bigint unsigned DEFAULT NULL,
  `change_note` varchar(1500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive','archived','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr________________20260725_hrms_employee_position_assignment`
--

DROP TABLE IF EXISTS `bk_ldr________________20260725_hrms_employee_position_assignment`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr________________20260725_hrms_employee_position_assignment` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `position_id` bigint unsigned NOT NULL,
  `seat_id` bigint unsigned NOT NULL,
  `assignment_type` enum('hire','transfer','promotion','position_change','temporary','acting','legacy_migration') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hire',
  `is_primary` tinyint(1) NOT NULL DEFAULT '1',
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `status` enum('active','scheduled','ended','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `source_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr________________20260725_hrms_headcount_plans`
--

DROP TABLE IF EXISTS `bk_ldr________________20260725_hrms_headcount_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr________________20260725_hrms_headcount_plans` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned NOT NULL,
  `designation_id` bigint unsigned NOT NULL,
  `employment_type` enum('full_time','part_time','contract','intern','consultant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `required_headcount` int unsigned NOT NULL DEFAULT '0',
  `minimum_headcount` int unsigned NOT NULL DEFAULT '0',
  `planned_headcount` int unsigned NOT NULL DEFAULT '0',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr________________20260725_hrms_org_units`
--

DROP TABLE IF EXISTS `bk_ldr________________20260725_hrms_org_units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr________________20260725_hrms_org_units` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `unit_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'department',
  `code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `legacy_department_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `head_employee_id` bigint unsigned DEFAULT NULL,
  `status` enum('active','inactive','planned') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `sort_order` int NOT NULL DEFAULT '0',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr________________20260725_hrms_position_seats`
--

DROP TABLE IF EXISTS `bk_ldr________________20260725_hrms_position_seats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr________________20260725_hrms_position_seats` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `position_id` bigint unsigned NOT NULL,
  `seat_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `control_status` enum('active','frozen','future','abolished') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr________________20260725_hrms_positions`
--

DROP TABLE IF EXISTS `bk_ldr________________20260725_hrms_positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr________________20260725_hrms_positions` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `org_unit_id` bigint unsigned NOT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `position_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `position_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reports_to_position_id` bigint unsigned DEFAULT NULL,
  `employment_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level_name` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pay_grade` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_headcount` int unsigned NOT NULL DEFAULT '0',
  `minimum_headcount` int unsigned DEFAULT NULL,
  `status` enum('active','frozen','inactive','abolished') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr________________20260725_hrms_users`
--

DROP TABLE IF EXISTS `bk_ldr________________20260725_hrms_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr________________20260725_hrms_users` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `external_user_id` bigint unsigned DEFAULT NULL,
  `factor_user_id` bigint unsigned DEFAULT NULL,
  `external_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employee_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `biometric_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `display_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `work_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `personal_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_type` enum('brand_admin','employee','contractor','system') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employee',
  `can_login` tinyint(1) NOT NULL DEFAULT '0',
  `joining_date` date DEFAULT NULL,
  `employment_type` enum('full_time','part_time','contract','intern','consultant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `employment_stage` enum('onboarding','intern','trainee','probation','confirmed','contract_active','notice_period','exited') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'probation',
  `probation_start_date` date DEFAULT NULL,
  `probation_end_date` date DEFAULT NULL,
  `confirmation_date` date DEFAULT NULL,
  `contract_start_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `exit_date` date DEFAULT NULL,
  `recruited_from_candidate_id` bigint unsigned DEFAULT NULL,
  `current_employment_period_id` bigint unsigned DEFAULT NULL,
  `main_user_sync_status` enum('pending','synced','failed','duplicate') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `main_user_sync_error` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `main_user_synced_at` datetime DEFAULT NULL,
  `factor_verified_at` datetime DEFAULT NULL,
  `status` enum('active','inactive','blocked','resigned') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr________________20260725_hrms_workforce_authority`
--

DROP TABLE IF EXISTS `bk_ldr________________20260725_hrms_workforce_authority`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr________________20260725_hrms_workforce_authority` (
  `brand_id` bigint unsigned NOT NULL,
  `authority_source` enum('legacy_headcount','positions') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'legacy_headcount',
  `activated_at` datetime DEFAULT NULL,
  `activated_by_user_id` bigint unsigned DEFAULT NULL,
  `activation_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `rolled_back_at` datetime DEFAULT NULL,
  `rolled_back_by_user_id` bigint unsigned DEFAULT NULL,
  `rollback_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bk_ldr________________20260725_hrms_workforce_exceptions`
--

DROP TABLE IF EXISTS `bk_ldr________________20260725_hrms_workforce_exceptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_ldr________________20260725_hrms_workforce_exceptions` (
  `id` bigint unsigned NOT NULL DEFAULT '0',
  `brand_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `exception_type` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unmapped_employee',
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','revoked') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `revoked_by_user_id` bigint unsigned DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `dms_document_links`
--

DROP TABLE IF EXISTS `dms_document_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dms_document_links` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `document_id` int unsigned NOT NULL,
  `linked_module` varchar(40) NOT NULL,
  `reference_type` varchar(80) NOT NULL,
  `reference_id` int unsigned NOT NULL,
  `relation_type` varchar(80) NOT NULL DEFAULT 'attachment',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_dms_link_ref` (`linked_module`,`reference_type`,`reference_id`),
  KEY `idx_dms_link_document` (`document_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `dms_document_types`
--

DROP TABLE IF EXISTS `dms_document_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dms_document_types` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int unsigned NOT NULL DEFAULT '0',
  `module_key` varchar(40) DEFAULT NULL,
  `document_code` varchar(80) NOT NULL,
  `document_name` varchar(180) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `allowed_extensions` varchar(120) NOT NULL DEFAULT 'pdf,jpg,jpeg,png',
  `max_file_size_mb` int unsigned NOT NULL DEFAULT '5',
  `needs_document_number` tinyint(1) NOT NULL DEFAULT '0',
  `needs_expiry_date` tinyint(1) NOT NULL DEFAULT '0',
  `needs_verification` tinyint(1) NOT NULL DEFAULT '1',
  `is_confidential` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dms_doc_type_brand_code` (`brand_id`,`document_code`),
  KEY `idx_dms_doc_type_module` (`module_key`),
  KEY `idx_dms_doc_type_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `dms_document_versions`
--

DROP TABLE IF EXISTS `dms_document_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dms_document_versions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `document_id` int unsigned NOT NULL,
  `version_no` int unsigned NOT NULL DEFAULT '1',
  `file_original_name` varchar(255) NOT NULL,
  `file_stored_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_mime` varchar(120) DEFAULT NULL,
  `file_size` bigint unsigned NOT NULL DEFAULT '0',
  `file_hash` varchar(128) DEFAULT NULL,
  `uploaded_by_user_id` int unsigned DEFAULT NULL,
  `uploaded_at` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_dms_version_document` (`document_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `dms_documents`
--

DROP TABLE IF EXISTS `dms_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dms_documents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int unsigned NOT NULL,
  `branch_id` int unsigned DEFAULT NULL,
  `document_uid` varchar(80) NOT NULL,
  `document_type_id` int unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `source_module` varchar(40) NOT NULL,
  `document_category` varchar(80) DEFAULT NULL,
  `subject_user_id` int unsigned DEFAULT NULL,
  `owner_user_id` int unsigned DEFAULT NULL,
  `uploaded_by_user_id` int unsigned DEFAULT NULL,
  `document_number` varchar(120) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `verification_status` varchar(30) NOT NULL DEFAULT 'pending',
  `verified_by_user_id` int unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `rejected_reason` varchar(500) DEFAULT NULL,
  `confidentiality_level` varchar(30) NOT NULL DEFAULT 'internal',
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `current_version_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dms_document_uid` (`document_uid`),
  KEY `idx_dms_doc_subject_user` (`subject_user_id`),
  KEY `idx_dms_doc_source_module` (`source_module`),
  KEY `idx_dms_doc_type` (`document_type_id`),
  KEY `idx_dms_doc_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_announcement_reads`
--

DROP TABLE IF EXISTS `hrms_announcement_reads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_announcement_reads` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `announcement_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL COMMENT 'References hrms_users.id logically only',
  `read_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_announcement` (`brand_id`,`announcement_id`,`user_id`),
  KEY `idx_ar_announcement` (`announcement_id`),
  KEY `idx_ar_user_brand` (`brand_id`,`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_announcements`
--

DROP TABLE IF EXISTS `hrms_announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_announcements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope_type` enum('all','department','designation','branch') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `scope_ids` json DEFAULT NULL COMMENT 'JSON array of IDs when scope_type is not all',
  `created_by_user_id` bigint unsigned NOT NULL COMMENT 'References hrms_users.id logically only',
  `is_pinned` tinyint(1) NOT NULL DEFAULT '0',
  `expires_at` datetime DEFAULT NULL COMMENT 'NULL means never expires',
  `total_recipients` int unsigned NOT NULL DEFAULT '0',
  `read_count` int unsigned NOT NULL DEFAULT '0',
  `status` enum('active','archived','deleted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ann_brand_status` (`brand_id`,`status`),
  KEY `idx_ann_brand_created` (`brand_id`,`created_at`),
  KEY `idx_ann_brand_pinned` (`brand_id`,`is_pinned`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_acknowledgements`
--

DROP TABLE IF EXISTS `hrms_appraisal_acknowledgements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_acknowledgements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `final_result_id` bigint unsigned NOT NULL,
  `employee_user_id` bigint unsigned NOT NULL,
  `acknowledgement_status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'acknowledged',
  `acknowledgement_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `acknowledged_by_user_id` bigint unsigned DEFAULT NULL,
  `acknowledged_at` datetime DEFAULT NULL,
  `ip_address` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `workflow_revision` int unsigned NOT NULL DEFAULT '1',
  `revision_no` int unsigned NOT NULL DEFAULT '1',
  `supersedes_id` int unsigned DEFAULT NULL,
  `superseded_by_id` int unsigned DEFAULT NULL,
  `superseded_at` datetime DEFAULT NULL,
  `superseded_by_user_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_hrms_appraisal_ack_result_employee` (`brand_id`,`final_result_id`,`employee_user_id`),
  KEY `idx_hrms_appraisal_ack_assignment` (`brand_id`,`assignment_id`),
  KEY `idx_hrms_appraisal_ack_cycle` (`brand_id`,`cycle_id`),
  KEY `idx_hrms_appraisal_ack_employee` (`brand_id`,`employee_user_id`,`acknowledgement_status`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_action_requests`
--

DROP TABLE IF EXISTS `hrms_appraisal_action_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_action_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `final_result_id` bigint unsigned NOT NULL,
  `employee_user_id` bigint unsigned NOT NULL,
  `recommendation_id` bigint unsigned DEFAULT NULL,
  `action_type` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_module` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hrms',
  `action_title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `action_status` enum('pending','in_progress','completed','cancelled','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `effective_date` date DEFAULT NULL,
  `source_payload_json` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `request_payload_json` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','archived','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `completed_by_user_id` bigint unsigned DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `completion_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `workflow_revision` int unsigned NOT NULL DEFAULT '1',
  `revision_no` int unsigned NOT NULL DEFAULT '1',
  `supersedes_id` int unsigned DEFAULT NULL,
  `superseded_by_id` int unsigned DEFAULT NULL,
  `superseded_at` datetime DEFAULT NULL,
  `superseded_by_user_id` int unsigned DEFAULT NULL,
  `erp_request_no` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `claimed_at` datetime DEFAULT NULL,
  `claimed_by_user_id` int unsigned DEFAULT NULL,
  `target_status` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_reconciled_at` datetime DEFAULT NULL,
  `correlation_id` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idempotency_key` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_request_id` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attempt_count` int unsigned NOT NULL DEFAULT '0',
  `last_error` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_hrms_appraisal_action_type` (`brand_id`,`final_result_id`,`action_type`),
  UNIQUE KEY `idx_appr_action_idempotency` (`brand_id`,`idempotency_key`),
  KEY `idx_hrms_appraisal_action_assignment` (`brand_id`,`assignment_id`),
  KEY `idx_hrms_appraisal_action_cycle` (`brand_id`,`cycle_id`),
  KEY `idx_hrms_appraisal_action_employee` (`brand_id`,`employee_user_id`,`action_status`),
  KEY `idx_hrms_appraisal_action_target` (`brand_id`,`target_module`,`action_status`),
  KEY `idx_hrms_appraisal_action_recommendation` (`brand_id`,`recommendation_id`),
  KEY `idx_appr_action_status` (`brand_id`,`action_status`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_approval_steps`
--

DROP TABLE IF EXISTS `hrms_appraisal_approval_steps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_approval_steps` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `employee_user_id` bigint unsigned NOT NULL,
  `approval_level` int unsigned NOT NULL DEFAULT '1',
  `step_key` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `step_label` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `approver_user_id` bigint unsigned DEFAULT NULL,
  `approver_role` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','approved','rejected','sent_back','skipped','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `remarks` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `send_back_to` enum('employee','manager') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acted_by_user_id` bigint unsigned DEFAULT NULL,
  `acted_at` datetime DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `workflow_revision` int unsigned NOT NULL DEFAULT '1',
  `revision_no` int unsigned NOT NULL DEFAULT '1',
  `supersedes_id` int unsigned DEFAULT NULL,
  `superseded_by_id` int unsigned DEFAULT NULL,
  `superseded_at` datetime DEFAULT NULL,
  `superseded_by_user_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_appr_steps_brand_assignment` (`brand_id`,`assignment_id`),
  KEY `idx_hrms_appr_steps_cycle` (`brand_id`,`cycle_id`),
  KEY `idx_hrms_appr_steps_status` (`brand_id`,`status`),
  KEY `idx_hrms_appr_steps_step` (`brand_id`,`step_key`,`status`),
  KEY `idx_app_approval_send_back` (`brand_id`,`send_back_to`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_assignments`
--

DROP TABLE IF EXISTS `hrms_appraisal_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `employee_user_id` bigint unsigned NOT NULL,
  `reviewer_user_id` bigint unsigned DEFAULT NULL,
  `hr_owner_user_id` bigint unsigned DEFAULT NULL,
  `status` enum('not_started','self_draft','self_submitted','manager_draft','sent_back_to_employee','manager_submitted','hr_calibration','finalized','published','archived','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_started',
  `self_submitted_at` datetime DEFAULT NULL,
  `manager_submitted_at` datetime DEFAULT NULL,
  `finalized_at` datetime DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `workflow_revision` int unsigned NOT NULL DEFAULT '1',
  `revision_no` int unsigned NOT NULL DEFAULT '1',
  `supersedes_id` int unsigned DEFAULT NULL,
  `superseded_by_id` int unsigned DEFAULT NULL,
  `superseded_at` datetime DEFAULT NULL,
  `superseded_by_user_id` int unsigned DEFAULT NULL,
  `reopen_reason` varchar(1500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_assignment_employee` (`brand_id`,`cycle_id`,`employee_user_id`),
  KEY `idx_hrms_appraisal_assignments_reviewer` (`brand_id`,`reviewer_user_id`,`status`),
  KEY `idx_hrms_appraisal_assignments_employee` (`brand_id`,`employee_user_id`,`status`),
  KEY `idx_hrms_appraisal_assignments_cycle_status` (`cycle_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=168 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_audit_logs`
--

DROP TABLE IF EXISTS `hrms_appraisal_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned DEFAULT NULL,
  `assignment_id` bigint unsigned DEFAULT NULL,
  `actor_user_id` bigint unsigned DEFAULT NULL,
  `action_key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_value` json DEFAULT NULL,
  `new_value` json DEFAULT NULL,
  `ip_address` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_appraisal_audit_brand_created` (`brand_id`,`created_at`),
  KEY `idx_hrms_appraisal_audit_cycle` (`cycle_id`),
  KEY `idx_hrms_appraisal_audit_assignment` (`assignment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=754 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_calibration_adjustments`
--

DROP TABLE IF EXISTS `hrms_appraisal_calibration_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_calibration_adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `calibration_id` bigint unsigned NOT NULL,
  `weighted_score` decimal(7,2) NOT NULL DEFAULT '0.00',
  `proposed_score` decimal(7,2) NOT NULL DEFAULT '0.00',
  `difference_pct` decimal(7,2) NOT NULL DEFAULT '0.00',
  `reason` varchar(1500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('proposed','applied','superseded','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'proposed',
  `proposed_by_user_id` bigint unsigned DEFAULT NULL,
  `proposed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `applied_by_user_id` bigint unsigned DEFAULT NULL,
  `applied_at` datetime DEFAULT NULL,
  `superseded_by_adjustment_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_app_cal_adj_assignment` (`brand_id`,`assignment_id`,`status`),
  KEY `idx_app_cal_adj_calibration` (`brand_id`,`calibration_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_calibrations`
--

DROP TABLE IF EXISTS `hrms_appraisal_calibrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_calibrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `employee_user_id` bigint unsigned NOT NULL,
  `manager_rating` decimal(7,2) DEFAULT NULL,
  `hr_final_rating` decimal(7,2) DEFAULT NULL,
  `final_grade` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `calibration_note` text COLLATE utf8mb4_unicode_ci,
  `promotion_recommendation` enum('none','recommended','defer') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `pip_recommendation` enum('none','recommended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `calibrated_by_user_id` bigint unsigned DEFAULT NULL,
  `calibrated_at` datetime DEFAULT NULL,
  `status` enum('pending','calibrated','finalized') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `workflow_revision` int unsigned NOT NULL DEFAULT '1',
  `revision_no` int unsigned NOT NULL DEFAULT '1',
  `supersedes_id` int unsigned DEFAULT NULL,
  `superseded_by_id` int unsigned DEFAULT NULL,
  `superseded_at` datetime DEFAULT NULL,
  `superseded_by_user_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_calibration_assignment` (`assignment_id`),
  KEY `idx_hrms_appraisal_calibrations_cycle_status` (`cycle_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_cycles`
--

DROP TABLE IF EXISTS `hrms_appraisal_cycles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_cycles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `cycle_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cycle_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cycle_type` enum('monthly','quarterly','half_yearly','yearly','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'yearly',
  `review_period_start` date NOT NULL,
  `review_period_end` date NOT NULL,
  `self_review_start` date DEFAULT NULL,
  `self_review_due` date DEFAULT NULL,
  `manager_review_start` date DEFAULT NULL,
  `manager_review_due` date DEFAULT NULL,
  `calibration_due` date DEFAULT NULL,
  `result_publish_date` date DEFAULT NULL,
  `template_id` bigint unsigned DEFAULT NULL,
  `rating_scale_id` bigint unsigned DEFAULT NULL,
  `weight_profile_id` bigint unsigned DEFAULT NULL,
  `attendance_weight_pct` decimal(7,2) NOT NULL DEFAULT '10.00',
  `reviewer_mode` enum('manual','legacy_auto') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `assignment_scope_json` json DEFAULT NULL,
  `config_snapshot_json` json DEFAULT NULL,
  `status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `published_by_user_id` bigint unsigned DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_cycles_code` (`brand_id`,`cycle_code`),
  KEY `idx_hrms_appraisal_cycles_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_appraisal_cycles_template` (`template_id`),
  KEY `idx_app_cycle_rating_scale` (`brand_id`,`rating_scale_id`),
  KEY `idx_app_cycle_weight_profile` (`brand_id`,`weight_profile_id`),
  KEY `idx_app_cycle_reviewer_mode` (`brand_id`,`reviewer_mode`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_evidence_files`
--

DROP TABLE IF EXISTS `hrms_appraisal_evidence_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_evidence_files` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `review_id` bigint unsigned DEFAULT NULL,
  `employee_user_id` bigint unsigned NOT NULL,
  `factor_user_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `file_uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_url` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extension` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size_bytes` bigint unsigned DEFAULT NULL,
  `file_hash` varchar(128) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `storage_driver` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'local',
  `uploaded_by_user_id` bigint unsigned DEFAULT NULL,
  `uploaded_at` datetime NOT NULL,
  `status` enum('active','archived','deleted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_evidence_uuid` (`file_uuid`),
  KEY `idx_hrms_appraisal_evidence_assignment` (`brand_id`,`assignment_id`,`question_id`,`status`,`deleted`),
  KEY `idx_hrms_appraisal_evidence_review` (`brand_id`,`review_id`),
  KEY `idx_hrms_appraisal_evidence_user` (`brand_id`,`employee_user_id`,`factor_user_id`),
  KEY `idx_hrms_appraisal_evidence_cycle` (`brand_id`,`cycle_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_final_results`
--

DROP TABLE IF EXISTS `hrms_appraisal_final_results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_final_results` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `employee_user_id` bigint unsigned NOT NULL,
  `reviewer_user_id` bigint unsigned DEFAULT NULL,
  `final_rating` decimal(7,2) DEFAULT NULL,
  `final_score` decimal(7,2) DEFAULT NULL,
  `final_grade` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `result_summary` text COLLATE utf8mb4_unicode_ci,
  `manager_comments` text COLLATE utf8mb4_unicode_ci,
  `hr_comments` text COLLATE utf8mb4_unicode_ci,
  `result_json` json DEFAULT NULL,
  `status` enum('draft','finalized','published','locked','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `published_by_user_id` bigint unsigned DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `locked_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `workflow_revision` int unsigned NOT NULL DEFAULT '1',
  `revision_no` int unsigned NOT NULL DEFAULT '1',
  `supersedes_id` int unsigned DEFAULT NULL,
  `superseded_by_id` int unsigned DEFAULT NULL,
  `superseded_at` datetime DEFAULT NULL,
  `superseded_by_user_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_result_assignment` (`assignment_id`),
  KEY `idx_hrms_appraisal_results_employee` (`brand_id`,`employee_user_id`,`status`),
  KEY `idx_hrms_appraisal_results_cycle_status` (`cycle_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_kra_library`
--

DROP TABLE IF EXISTS `hrms_appraisal_kra_library`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_kra_library` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `kra_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `kra_name` varchar(220) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'kra_goals',
  `target_label` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `measurement_unit` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `default_target_value` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `default_weight_pct` decimal(7,2) NOT NULL DEFAULT '0.00',
  `audience` enum('employee','manager','hr','all') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employee',
  `department_ids_json` json DEFAULT NULL,
  `designation_ids_json` json DEFAULT NULL,
  `employee_types_json` json DEFAULT NULL,
  `evidence_required` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_kra_library_key` (`brand_id`,`kra_key`),
  KEY `idx_hrms_appraisal_kra_library_filter` (`brand_id`,`status`,`section_type`,`audience`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_leaderboard_settings`
--

DROP TABLE IF EXISTS `hrms_appraisal_leaderboard_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_leaderboard_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `snapshot_day` enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'monday',
  `snapshot_time` time NOT NULL DEFAULT '06:00:00',
  `default_period_type` enum('weekly','monthly','quarterly','half_yearly','yearly','custom') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'weekly',
  `score_weights_json` json DEFAULT NULL,
  `badge_rules_json` json DEFAULT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_settings_brand` (`brand_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_leaderboard_snapshots`
--

DROP TABLE IF EXISTS `hrms_appraisal_leaderboard_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_leaderboard_snapshots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `period_type` enum('weekly','monthly','quarterly','half_yearly','yearly','custom') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'weekly',
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `generated_on` date DEFAULT NULL,
  `rank_no` int unsigned NOT NULL DEFAULT '0',
  `performance_score` decimal(7,2) NOT NULL DEFAULT '0.00',
  `attendance_score` decimal(7,2) NOT NULL DEFAULT '0.00',
  `punctuality_score` decimal(7,2) NOT NULL DEFAULT '0.00',
  `absence_score` decimal(7,2) NOT NULL DEFAULT '0.00',
  `leave_score` decimal(7,2) NOT NULL DEFAULT '0.00',
  `overtime_score` decimal(7,2) NOT NULL DEFAULT '0.00',
  `weekly_off_score` decimal(7,2) NOT NULL DEFAULT '0.00',
  `punch_accuracy_score` decimal(7,2) NOT NULL DEFAULT '0.00',
  `correction_score` decimal(7,2) NOT NULL DEFAULT '0.00',
  `badge_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `badge_label` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `working_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `present_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `late_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `absent_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `leave_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `cl_used_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `week_off_work_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `holiday_work_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `missed_punch_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `manual_entry_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `correction_count` int unsigned NOT NULL DEFAULT '0',
  `total_work_minutes` int unsigned NOT NULL DEFAULT '0',
  `total_overtime_minutes` int unsigned NOT NULL DEFAULT '0',
  `score_breakdown_json` json DEFAULT NULL,
  `status` enum('draft','published','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'published',
  `is_current` tinyint(1) NOT NULL DEFAULT '1',
  `generated_by_user_id` bigint unsigned DEFAULT NULL,
  `generated_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_snapshot_user_period` (`brand_id`,`user_id`,`period_type`,`period_start`,`period_end`),
  KEY `idx_hrms_appraisal_snapshot_brand_period` (`brand_id`,`period_type`,`period_start`,`period_end`),
  KEY `idx_hrms_appraisal_snapshot_dept` (`department_id`,`period_type`,`period_start`),
  KEY `idx_hrms_appraisal_snapshot_rank` (`brand_id`,`period_type`,`period_start`,`rank_no`),
  KEY `idx_hrms_appraisal_snapshot_score` (`brand_id`,`period_type`,`period_start`,`performance_score`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_letters`
--

DROP TABLE IF EXISTS `hrms_appraisal_letters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_letters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `final_result_id` bigint unsigned NOT NULL,
  `employee_user_id` bigint unsigned NOT NULL,
  `letter_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'appraisal',
  `letter_title` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `letter_no` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `relative_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `storage_disk` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'public_files_users',
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'generated',
  `generated_by_user_id` bigint unsigned DEFAULT NULL,
  `generated_at` datetime DEFAULT NULL,
  `acknowledged_at` datetime DEFAULT NULL,
  `metadata_json` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `workflow_revision` int unsigned NOT NULL DEFAULT '1',
  `revision_no` int unsigned NOT NULL DEFAULT '1',
  `supersedes_id` int unsigned DEFAULT NULL,
  `superseded_by_id` int unsigned DEFAULT NULL,
  `superseded_by_user_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_hrms_appraisal_letter_type` (`brand_id`,`final_result_id`,`letter_type`),
  KEY `idx_hrms_appraisal_letters_employee` (`brand_id`,`employee_user_id`,`status`),
  KEY `idx_hrms_appraisal_letters_assignment` (`brand_id`,`assignment_id`),
  KEY `idx_hrms_appraisal_letters_cycle` (`brand_id`,`cycle_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_notifications`
--

DROP TABLE IF EXISTS `hrms_appraisal_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned DEFAULT NULL,
  `assignment_id` bigint unsigned DEFAULT NULL,
  `final_result_id` bigint unsigned DEFAULT NULL,
  `recipient_user_id` bigint unsigned DEFAULT NULL,
  `actor_user_id` bigint unsigned DEFAULT NULL,
  `notification_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'workflow',
  `title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `action_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payload_json` json DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_appraisal_notifications_brand_recipient` (`brand_id`,`recipient_user_id`,`read_at`,`created_at`),
  KEY `idx_hrms_appraisal_notifications_result` (`brand_id`,`final_result_id`),
  KEY `idx_hrms_appraisal_notifications_assignment` (`brand_id`,`assignment_id`),
  KEY `idx_hrms_appraisal_notifications_type` (`brand_id`,`notification_type`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=68 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_outcome_events`
--

DROP TABLE IF EXISTS `hrms_appraisal_outcome_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_outcome_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `package_id` bigint unsigned NOT NULL,
  `item_id` bigint unsigned DEFAULT NULL,
  `actor_user_id` bigint unsigned DEFAULT NULL,
  `event_key` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_label` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `event_payload_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_appraisal_outcome_event_package` (`brand_id`,`package_id`,`created_at`),
  KEY `idx_appraisal_outcome_event_item` (`brand_id`,`item_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_outcome_items`
--

DROP TABLE IF EXISTS `hrms_appraisal_outcome_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_outcome_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `package_id` bigint unsigned NOT NULL,
  `recommendation_id` bigint unsigned DEFAULT NULL,
  `action_type` enum('salary_increment','promotion','confirmation','transfer','pip','training') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_module` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hrms',
  `decision_status` enum('approved','deferred','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'approved',
  `execution_status` enum('pending','preparing','ready','scheduled','applied','failed','cancelled','blocked') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `effective_date` date DEFAULT NULL,
  `recommended_payload_json` json DEFAULT NULL,
  `approved_payload_json` json DEFAULT NULL,
  `execution_payload_json` json DEFAULT NULL,
  `before_snapshot_json` json DEFAULT NULL,
  `after_snapshot_json` json DEFAULT NULL,
  `override_required` tinyint(1) NOT NULL DEFAULT '0',
  `override_reason` varchar(1500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prepared_by_user_id` bigint unsigned DEFAULT NULL,
  `prepared_at` datetime DEFAULT NULL,
  `applied_by_user_id` bigint unsigned DEFAULT NULL,
  `applied_at` datetime DEFAULT NULL,
  `failure_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `failure_message` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','archived','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_appraisal_outcome_item_type` (`brand_id`,`package_id`,`action_type`),
  KEY `idx_appraisal_outcome_item_status` (`brand_id`,`execution_status`,`effective_date`),
  KEY `idx_appraisal_outcome_item_recommendation` (`brand_id`,`recommendation_id`),
  KEY `idx_appraisal_outcome_item_package` (`brand_id`,`package_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_outcome_packages`
--

DROP TABLE IF EXISTS `hrms_appraisal_outcome_packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_outcome_packages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `final_result_id` bigint unsigned DEFAULT NULL,
  `employee_user_id` bigint unsigned NOT NULL,
  `package_status` enum('pending_hr','in_preparation','ready','scheduled','partially_applied','applied','blocked','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_hr',
  `owner_user_id` bigint unsigned DEFAULT NULL,
  `prepared_at` datetime DEFAULT NULL,
  `ready_at` datetime DEFAULT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `status` enum('active','archived','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_appraisal_outcome_package_assignment` (`brand_id`,`assignment_id`),
  KEY `idx_appraisal_outcome_package_cycle` (`brand_id`,`cycle_id`,`package_status`),
  KEY `idx_appraisal_outcome_package_employee` (`brand_id`,`employee_user_id`,`package_status`),
  KEY `idx_appraisal_outcome_package_result` (`brand_id`,`final_result_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_question_bank`
--

DROP TABLE IF EXISTS `hrms_appraisal_question_bank`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_question_bank` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `bank_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `category` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audience` enum('employee','manager','hr','all') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `question_text` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `question_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `default_weight_pct` decimal(7,2) NOT NULL DEFAULT '0.00',
  `rating_anchor` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `evidence_required` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `help_text` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `options_json` json DEFAULT NULL,
  `applicability_json` json DEFAULT NULL,
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_question_bank_key` (`brand_id`,`bank_key`),
  KEY `idx_hrms_appraisal_question_bank_filter` (`brand_id`,`status`,`section_type`,`audience`),
  KEY `idx_hrms_appraisal_question_bank_type` (`brand_id`,`question_type`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_questions`
--

DROP TABLE IF EXISTS `hrms_appraisal_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `question_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `question_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `question_type` enum('rating_5','rating_10','text','yes_no','dropdown','kra','goal','competency','numeric','evidence','attendance','behavior','leadership','manager_only','hr_only') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `options_json` json DEFAULT NULL,
  `status` enum('active','inactive','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_questions_key` (`brand_id`,`question_key`),
  KEY `idx_hrms_appraisal_questions_brand_status` (`brand_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_rating_scales`
--

DROP TABLE IF EXISTS `hrms_appraisal_rating_scales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_rating_scales` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `scale_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scale_name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `version_no` int unsigned NOT NULL DEFAULT '1',
  `cloned_from_scale_id` bigint unsigned DEFAULT NULL,
  `configuration_json` json NOT NULL,
  `status` enum('draft','active','inactive','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `is_locked` tinyint(1) NOT NULL DEFAULT '0',
  `locked_at` datetime DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_app_rating_scale_code` (`brand_id`,`scale_code`),
  KEY `idx_app_rating_scale_status` (`brand_id`,`status`,`is_locked`),
  KEY `idx_app_rating_scale_clone` (`brand_id`,`cloned_from_scale_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_recommendations`
--

DROP TABLE IF EXISTS `hrms_appraisal_recommendations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_recommendations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `employee_user_id` bigint unsigned NOT NULL,
  `source_key` enum('manager','hr','management','system') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manager',
  `recommendation_type` enum('salary_increment','promotion','confirmation','transfer','pip','training','no_change') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'no_change',
  `recommendation_status` enum('recommended','approved','deferred','rejected','not_required') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'recommended',
  `recommendation_payload` json DEFAULT NULL,
  `recommended_by_user_id` bigint unsigned DEFAULT NULL,
  `approved_by_user_id` bigint unsigned DEFAULT NULL,
  `effective_date` date DEFAULT NULL,
  `status` enum('active','archived','deleted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `workflow_revision` int unsigned NOT NULL DEFAULT '1',
  `revision_no` int unsigned NOT NULL DEFAULT '1',
  `supersedes_id` int unsigned DEFAULT NULL,
  `superseded_by_id` int unsigned DEFAULT NULL,
  `superseded_at` datetime DEFAULT NULL,
  `superseded_by_user_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_appr_reco_assignment` (`brand_id`,`assignment_id`),
  KEY `idx_hrms_appr_reco_cycle` (`brand_id`,`cycle_id`),
  KEY `idx_hrms_appr_reco_employee` (`brand_id`,`employee_user_id`),
  KEY `idx_hrms_appr_reco_type` (`brand_id`,`recommendation_type`,`recommendation_status`),
  KEY `idx_hrms_appr_reco_source` (`brand_id`,`source_key`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_review_answers`
--

DROP TABLE IF EXISTS `hrms_appraisal_review_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_review_answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `review_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `rating_value` decimal(7,2) DEFAULT NULL,
  `answer_text` text COLLATE utf8mb4_unicode_ci,
  `answer_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_answer_question` (`review_id`,`question_id`),
  KEY `idx_hrms_appraisal_answers_assignment` (`assignment_id`),
  KEY `idx_hrms_appraisal_answers_question` (`question_id`)
) ENGINE=InnoDB AUTO_INCREMENT=344 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_reviewer_overrides`
--

DROP TABLE IF EXISTS `hrms_appraisal_reviewer_overrides`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_reviewer_overrides` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `employee_user_id` bigint unsigned NOT NULL,
  `reviewer_user_id` bigint unsigned NOT NULL,
  `source_type` enum('manual_override','department_manager','reporting_manager','project_lead','hr_owner') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual_override',
  `reason` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_appraisal_reviewer_override` (`brand_id`,`cycle_id`,`employee_user_id`),
  KEY `idx_appraisal_reviewer_override_cycle` (`brand_id`,`cycle_id`,`is_active`),
  KEY `idx_appraisal_reviewer_override_reviewer` (`brand_id`,`reviewer_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=285 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_reviews`
--

DROP TABLE IF EXISTS `hrms_appraisal_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `cycle_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `review_type` enum('self','manager','hr') COLLATE utf8mb4_unicode_ci NOT NULL,
  `reviewer_user_id` bigint unsigned DEFAULT NULL,
  `overall_rating` decimal(7,2) DEFAULT NULL,
  `overall_score` decimal(7,2) DEFAULT NULL,
  `strengths` text COLLATE utf8mb4_unicode_ci,
  `improvement_areas` text COLLATE utf8mb4_unicode_ci,
  `comments` text COLLATE utf8mb4_unicode_ci,
  `recommendation_json` json DEFAULT NULL,
  `status` enum('draft','submitted','sent_back','finalized','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `submitted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `workflow_revision` int unsigned NOT NULL DEFAULT '1',
  `revision_no` int unsigned NOT NULL DEFAULT '1',
  `supersedes_id` int unsigned DEFAULT NULL,
  `superseded_by_id` int unsigned DEFAULT NULL,
  `superseded_at` datetime DEFAULT NULL,
  `superseded_by_user_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_reviews_type` (`assignment_id`,`review_type`),
  UNIQUE KEY `uq_appr_review_assign_type_rev` (`brand_id`,`assignment_id`,`review_type`,`revision_no`),
  KEY `idx_hrms_appraisal_reviews_cycle_type` (`cycle_id`,`review_type`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_settings`
--

DROP TABLE IF EXISTS `hrms_appraisal_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `rating_scale_json` json DEFAULT NULL,
  `weightage_json` json DEFAULT NULL,
  `grade_mapping_json` json DEFAULT NULL,
  `visibility_rules_json` json DEFAULT NULL,
  `reminder_rules_json` json DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_settings_brand` (`brand_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_template_questions`
--

DROP TABLE IF EXISTS `hrms_appraisal_template_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_template_questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `template_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `section_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'General',
  `audience` enum('employee','manager','hr','all') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `weight_pct` decimal(7,2) NOT NULL DEFAULT '0.00',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_appraisal_template_questions_template` (`template_id`,`sort_order`),
  KEY `idx_hrms_appraisal_template_questions_question` (`question_id`)
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_template_sections`
--

DROP TABLE IF EXISTS `hrms_appraisal_template_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_template_sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `template_id` bigint unsigned NOT NULL,
  `section_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `audience` enum('employee','manager','hr','all') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `weight_pct` decimal(7,2) NOT NULL DEFAULT '0.00',
  `scoring_mode` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'rating',
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_template_section` (`brand_id`,`template_id`,`section_key`),
  KEY `idx_hrms_appraisal_template_sections_template` (`brand_id`,`template_id`,`status`,`sort_order`),
  KEY `idx_hrms_appraisal_template_sections_type` (`brand_id`,`section_type`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_templates`
--

DROP TABLE IF EXISTS `hrms_appraisal_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cloned_from_template_id` bigint unsigned DEFAULT NULL,
  `brand_id` bigint unsigned NOT NULL,
  `template_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `version_no` int unsigned NOT NULL DEFAULT '1',
  `template_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `applies_to_json` json DEFAULT NULL,
  `rating_scale_json` json DEFAULT NULL,
  `default_weight_json` json DEFAULT NULL,
  `status` enum('draft','active','inactive','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `is_locked` tinyint(1) NOT NULL DEFAULT '0',
  `locked_by_cycle_id` bigint unsigned DEFAULT NULL,
  `locked_at` datetime DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_appraisal_templates_code` (`brand_id`,`template_code`),
  KEY `idx_hrms_appraisal_templates_brand_status` (`brand_id`,`status`),
  KEY `idx_app_tpl_clone` (`brand_id`,`cloned_from_template_id`),
  KEY `idx_app_tpl_locked` (`brand_id`,`is_locked`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_appraisal_weight_profiles`
--

DROP TABLE IF EXISTS `hrms_appraisal_weight_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_appraisal_weight_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `profile_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `profile_name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `version_no` int unsigned NOT NULL DEFAULT '1',
  `cloned_from_profile_id` bigint unsigned DEFAULT NULL,
  `configuration_json` json NOT NULL,
  `status` enum('draft','active','inactive','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `is_locked` tinyint(1) NOT NULL DEFAULT '0',
  `locked_at` datetime DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_app_weight_profile_code` (`brand_id`,`profile_code`),
  KEY `idx_app_weight_profile_status` (`brand_id`,`status`,`is_locked`),
  KEY `idx_app_weight_profile_clone` (`brand_id`,`cloned_from_profile_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_attendance_correction_notes`
--

DROP TABLE IF EXISTS `hrms_attendance_correction_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_attendance_correction_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `correction_id` bigint unsigned NOT NULL,
  `brand_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `note_type` enum('system','employee','admin') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
  `note_text` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_attendance_correction_notes_correction_id` (`correction_id`),
  KEY `idx_hrms_attendance_correction_notes_brand_id` (`brand_id`),
  KEY `idx_hrms_attendance_correction_notes_user_id` (`user_id`),
  CONSTRAINT `fk_hrms_attendance_correction_notes_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_correction_notes_correction` FOREIGN KEY (`correction_id`) REFERENCES `hrms_attendance_corrections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_correction_notes_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_attendance_corrections`
--

DROP TABLE IF EXISTS `hrms_attendance_corrections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_attendance_corrections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `daily_attendance_id` bigint unsigned DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `correction_type` enum('check_in','check_out','both','status','shift','full_day') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `before_check_in_at` datetime DEFAULT NULL,
  `before_check_out_at` datetime DEFAULT NULL,
  `before_status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `before_shift_id` bigint unsigned DEFAULT NULL,
  `after_check_in_at` datetime DEFAULT NULL,
  `after_check_out_at` datetime DEFAULT NULL,
  `after_status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `after_shift_id` bigint unsigned DEFAULT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `employee_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `admin_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','approved','rejected','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `requested_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_attendance_corrections_brand_date` (`brand_id`,`attendance_date`),
  KEY `idx_hrms_attendance_corrections_user_id` (`user_id`),
  KEY `idx_hrms_attendance_corrections_daily_id` (`daily_attendance_id`),
  KEY `idx_hrms_attendance_corrections_status` (`status`),
  KEY `idx_hrms_attendance_corrections_requested_by` (`requested_by_user_id`),
  KEY `idx_hrms_attendance_corrections_reviewed_by` (`reviewed_by_user_id`),
  KEY `fk_hrms_attendance_corrections_branch` (`branch_id`),
  KEY `fk_hrms_attendance_corrections_before_shift` (`before_shift_id`),
  KEY `fk_hrms_attendance_corrections_after_shift` (`after_shift_id`),
  CONSTRAINT `fk_hrms_attendance_corrections_after_shift` FOREIGN KEY (`after_shift_id`) REFERENCES `hrms_shifts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_corrections_before_shift` FOREIGN KEY (`before_shift_id`) REFERENCES `hrms_shifts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_corrections_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_corrections_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_corrections_daily` FOREIGN KEY (`daily_attendance_id`) REFERENCES `hrms_daily_attendance` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_corrections_requested_by` FOREIGN KEY (`requested_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_corrections_reviewed_by` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_corrections_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_attendance_daily_rollups`
--

DROP TABLE IF EXISTS `hrms_attendance_daily_rollups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_attendance_daily_rollups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `scope_type` enum('brand','branch','department') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'brand',
  `scope_id` bigint unsigned NOT NULL DEFAULT '0',
  `attendance_date` date NOT NULL,
  `total_staff` int unsigned NOT NULL DEFAULT '0',
  `present_count` int unsigned NOT NULL DEFAULT '0',
  `late_count` int unsigned NOT NULL DEFAULT '0',
  `absent_count` int unsigned NOT NULL DEFAULT '0',
  `leave_count` int unsigned NOT NULL DEFAULT '0',
  `week_off_count` int unsigned NOT NULL DEFAULT '0',
  `holiday_count` int unsigned NOT NULL DEFAULT '0',
  `attendance_percentage` decimal(7,2) NOT NULL DEFAULT '0.00',
  `generated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_attendance_daily_rollups_scope_date` (`brand_id`,`scope_type`,`scope_id`,`attendance_date`),
  KEY `idx_hrms_attendance_daily_rollups_brand_date` (`brand_id`,`attendance_date`),
  KEY `idx_hrms_attendance_daily_rollups_scope` (`scope_type`,`scope_id`),
  CONSTRAINT `fk_hrms_attendance_daily_rollups_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_attendance_day_resolutions`
--

DROP TABLE IF EXISTS `hrms_attendance_day_resolutions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_attendance_day_resolutions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `attendance_date` date NOT NULL,
  `expected_mode` enum('office','field','hybrid','remote','manual','unknown') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unknown',
  `resolved_mode` enum('office','field','hybrid','remote','manual','unknown') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unknown',
  `has_biometric_punch` tinyint(1) NOT NULL DEFAULT '0',
  `has_face_punch` tinyint(1) NOT NULL DEFAULT '0',
  `has_rfid_punch` tinyint(1) NOT NULL DEFAULT '0',
  `has_mobile_punch` tinyint(1) NOT NULL DEFAULT '0',
  `has_qr_punch` tinyint(1) NOT NULL DEFAULT '0',
  `has_field_assignment` tinyint(1) NOT NULL DEFAULT '0',
  `has_tracking_session` tinyint(1) NOT NULL DEFAULT '0',
  `has_task_proof` tinyint(1) NOT NULL DEFAULT '0',
  `field_assignment_id` bigint unsigned DEFAULT NULL,
  `tracking_session_id` bigint unsigned DEFAULT NULL,
  `final_attendance_id` bigint unsigned DEFAULT NULL,
  `first_punch_at` datetime DEFAULT NULL,
  `last_punch_at` datetime DEFAULT NULL,
  `biometric_first_punch_at` datetime DEFAULT NULL,
  `biometric_last_punch_at` datetime DEFAULT NULL,
  `mobile_first_punch_at` datetime DEFAULT NULL,
  `mobile_last_punch_at` datetime DEFAULT NULL,
  `requires_manager_review` tinyint(1) NOT NULL DEFAULT '0',
  `manager_review_status` enum('not_required','pending','approved','rejected','sent_back') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_required',
  `manager_reviewed_by` bigint unsigned DEFAULT NULL,
  `manager_reviewed_at` datetime DEFAULT NULL,
  `manager_review_note` text COLLATE utf8mb4_unicode_ci,
  `resolution_status` enum('draft','resolved','pending_review','approved','rejected','locked') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `resolution_note` text COLLATE utf8mb4_unicode_ci,
  `source_summary_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_attendance_day_resolution_user_date` (`brand_id`,`user_id`,`attendance_date`),
  KEY `idx_hrms_attendance_day_resolution_date` (`brand_id`,`attendance_date`),
  KEY `idx_hrms_attendance_day_resolution_branch_date` (`brand_id`,`branch_id`,`attendance_date`),
  KEY `idx_hrms_attendance_day_resolution_mode` (`brand_id`,`resolved_mode`,`attendance_date`),
  KEY `idx_hrms_attendance_day_resolution_review` (`brand_id`,`manager_review_status`,`attendance_date`),
  KEY `idx_hrms_attendance_day_resolution_final_attendance` (`final_attendance_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_attendance_evidence_segments`
--

DROP TABLE IF EXISTS `hrms_attendance_evidence_segments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_attendance_evidence_segments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `attendance_date` date NOT NULL,
  `daily_attendance_id` bigint unsigned DEFAULT NULL,
  `segment_key` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'device|field_work|manual|correction|system',
  `source_key` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'device_in|device_out|field_assignment|hybrid_resolver',
  `source_reference_table` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_reference_id` bigint unsigned DEFAULT NULL,
  `source_status` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verification_status` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'derived' COMMENT 'verified|manager_approved|pending_review|exception|derived',
  `start_at` datetime DEFAULT NULL,
  `end_at` datetime DEFAULT NULL,
  `work_minutes` int unsigned NOT NULL DEFAULT '0',
  `is_countable` tinyint(1) NOT NULL DEFAULT '1',
  `requires_review` tinyint(1) NOT NULL DEFAULT '0',
  `confidence_score` decimal(6,2) DEFAULT NULL,
  `note` varchar(700) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payload_json` json DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_att_evidence_segment` (`brand_id`,`user_id`,`attendance_date`,`segment_key`),
  KEY `idx_hrms_att_evidence_day` (`brand_id`,`attendance_date`,`user_id`),
  KEY `idx_hrms_att_evidence_daily` (`daily_attendance_id`),
  KEY `idx_hrms_att_evidence_source` (`source_type`,`source_reference_id`),
  KEY `idx_hrms_att_evidence_review` (`brand_id`,`attendance_date`,`verification_status`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_attendance_locations`
--

DROP TABLE IF EXISTS `hrms_attendance_locations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_attendance_locations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `location_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `location_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `radius_meters` int unsigned DEFAULT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_attendance_locations_brand_code` (`brand_id`,`location_code`),
  KEY `idx_hrms_attendance_locations_brand_id` (`brand_id`),
  KEY `idx_hrms_attendance_locations_branch_id` (`branch_id`),
  KEY `idx_hrms_attendance_locations_status` (`status`),
  CONSTRAINT `fk_hrms_attendance_locations_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_locations_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_attendance_punches`
--

DROP TABLE IF EXISTS `hrms_attendance_punches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_attendance_punches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `daily_attendance_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `shift_id` bigint unsigned DEFAULT NULL,
  `attendance_location_id` bigint unsigned DEFAULT NULL,
  `punch_type` enum('check_in','check_out','break_in','break_out') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `punch_time` datetime NOT NULL,
  `punch_source` enum('device','manual','bulk_import','correction','mobile_gps') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'device',
  `biometric_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `device_identifier` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_punch_id` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `ip_address` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_attendance_punch_external` (`brand_id`,`external_punch_id`),
  KEY `idx_hrms_attendance_punches_brand_time` (`brand_id`,`punch_time`),
  KEY `idx_hrms_attendance_punches_user_time` (`user_id`,`punch_time`),
  KEY `idx_hrms_attendance_punches_daily_id` (`daily_attendance_id`),
  KEY `idx_hrms_attendance_punches_source` (`punch_source`),
  KEY `fk_hrms_attendance_punches_branch` (`branch_id`),
  KEY `fk_hrms_attendance_punches_shift` (`shift_id`),
  KEY `fk_hrms_attendance_punches_location` (`attendance_location_id`),
  KEY `fk_hrms_attendance_punches_created_by` (`created_by_user_id`),
  CONSTRAINT `fk_hrms_attendance_punches_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_punches_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_punches_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_punches_daily` FOREIGN KEY (`daily_attendance_id`) REFERENCES `hrms_daily_attendance` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_punches_location` FOREIGN KEY (`attendance_location_id`) REFERENCES `hrms_attendance_locations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_punches_shift` FOREIGN KEY (`shift_id`) REFERENCES `hrms_shifts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_punches_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=139 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_attendance_report_exports`
--

DROP TABLE IF EXISTS `hrms_attendance_report_exports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_attendance_report_exports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `report_type` enum('monthly_attendance','department_wise','late_early','absenteeism','custom') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `report_month` date DEFAULT NULL,
  `file_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_type` enum('pdf','xlsx','csv') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'xlsx',
  `generated_by_user_id` bigint unsigned DEFAULT NULL,
  `generated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_attendance_report_exports_brand_month` (`brand_id`,`report_month`),
  KEY `idx_hrms_attendance_report_exports_type` (`report_type`),
  KEY `idx_hrms_attendance_report_exports_generated_by` (`generated_by_user_id`),
  KEY `fk_hrms_attendance_report_exports_branch` (`branch_id`),
  CONSTRAINT `fk_hrms_attendance_report_exports_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_report_exports_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_attendance_report_exports_generated_by` FOREIGN KEY (`generated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_audit_logs`
--

DROP TABLE IF EXISTS `hrms_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `action_key` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `module_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `record_table` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `record_id` bigint unsigned DEFAULT NULL,
  `old_data` json DEFAULT NULL,
  `new_data` json DEFAULT NULL,
  `ip_address` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_audit_brand_id` (`brand_id`),
  KEY `idx_hrms_audit_branch_id` (`branch_id`),
  KEY `idx_hrms_audit_user_id` (`user_id`),
  KEY `idx_hrms_audit_module_key` (`module_key`),
  KEY `idx_hrms_audit_action_key` (`action_key`),
  KEY `idx_hrms_audit_created_at` (`created_at`),
  CONSTRAINT `fk_hrms_audit_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_audit_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_audit_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=885 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_branches`
--

DROP TABLE IF EXISTS `hrms_branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_branches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `city` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'India',
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_branches_brand_code` (`brand_id`,`branch_code`),
  KEY `idx_hrms_branches_brand_id` (`brand_id`),
  KEY `idx_hrms_branches_status` (`status`),
  CONSTRAINT `fk_hrms_branches_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_brand_settings`
--

DROP TABLE IF EXISTS `hrms_brand_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_brand_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `website` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `industry` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_size` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `logo_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_mime_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_size_bytes` bigint unsigned DEFAULT NULL,
  `theme_mode` enum('light','dark') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'light',
  `notifications_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `email_notifications_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `system_notifications_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `weekly_reports_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `sound_alerts_enabled` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '1 = sound alerts on, 0 = muted',
  `sound_theme` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default' COMMENT 'Sound theme key: default | soft | chime | click | none',
  `language_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en-US',
  `language_label` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'English (US)',
  `timezone` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Asia/Kolkata',
  `date_format` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'MMM DD, YYYY',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_brand_settings_brand_id` (`brand_id`),
  KEY `idx_hrms_brand_settings_theme_mode` (`theme_mode`),
  KEY `idx_hrms_brand_settings_timezone` (`timezone`),
  KEY `idx_hrms_brand_settings_updated_by` (`updated_by_user_id`),
  KEY `fk_hrms_brand_settings_created_by` (`created_by_user_id`),
  KEY `idx_hrms_brand_settings_brand_id` (`brand_id`),
  CONSTRAINT `fk_hrms_brand_settings_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_brand_settings_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_brand_settings_updated_by` FOREIGN KEY (`updated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_brands`
--

DROP TABLE IF EXISTS `hrms_brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_brands` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `legal_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_brands_brand_code` (`brand_code`),
  KEY `idx_hrms_brands_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_candidate_form_template_fields`
--

DROP TABLE IF EXISTS `hrms_candidate_form_template_fields`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_candidate_form_template_fields` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `template_id` bigint unsigned NOT NULL,
  `field_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `field_label` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `field_type` enum('text','email','number','date','textarea','select','file','checkbox','url') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `is_required` tinyint(1) NOT NULL DEFAULT '0',
  `options_json` json DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '10',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_candidate_form_field` (`brand_id`,`template_id`,`field_key`),
  KEY `idx_hrms_candidate_form_fields` (`brand_id`,`template_id`,`status`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_candidate_form_templates`
--

DROP TABLE IF EXISTS `hrms_candidate_form_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_candidate_form_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `template_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_candidate_form_template` (`brand_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_daily_attendance`
--

DROP TABLE IF EXISTS `hrms_daily_attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_daily_attendance` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `shift_id` bigint unsigned DEFAULT NULL,
  `attendance_location_id` bigint unsigned DEFAULT NULL,
  `org_rule_set_id` bigint unsigned DEFAULT NULL,
  `org_rule_ids_json` json DEFAULT NULL,
  `attendance_profile_id` bigint unsigned DEFAULT NULL,
  `calendar_event_id` bigint unsigned DEFAULT NULL,
  `rule_snapshot_json` json DEFAULT NULL,
  `calculation_breakdown_json` json DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `scheduled_start_time` time DEFAULT NULL,
  `scheduled_end_time` time DEFAULT NULL,
  `check_in_at` datetime DEFAULT NULL,
  `check_out_at` datetime DEFAULT NULL,
  `work_minutes` int unsigned NOT NULL DEFAULT '0',
  `late_minutes` int unsigned NOT NULL DEFAULT '0',
  `early_leave_minutes` int unsigned NOT NULL DEFAULT '0',
  `overtime_minutes` int unsigned NOT NULL DEFAULT '0',
  `status` enum('present','late','absent','half_day','on_leave','week_off','holiday','work_from_home','missed_punch') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'absent',
  `approval_status` enum('draft','confirmed','locked') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmed',
  `source` enum('device','manual','bulk_import','correction','system') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
  `attendance_source_key` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `evidence_status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `evidence_resolved_at` datetime DEFAULT NULL,
  `evidence_resolved_by_user_id` bigint unsigned DEFAULT NULL,
  `is_manual` tinyint(1) NOT NULL DEFAULT '0',
  `is_correction_applied` tinyint(1) NOT NULL DEFAULT '0',
  `manual_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_daily_attendance_user_date` (`brand_id`,`user_id`,`attendance_date`),
  KEY `idx_hrms_daily_attendance_brand_date` (`brand_id`,`attendance_date`),
  KEY `idx_hrms_daily_attendance_branch_date` (`branch_id`,`attendance_date`),
  KEY `idx_hrms_daily_attendance_department_date` (`department_id`,`attendance_date`),
  KEY `idx_hrms_daily_attendance_shift_date` (`shift_id`,`attendance_date`),
  KEY `idx_hrms_daily_attendance_status` (`status`),
  KEY `idx_hrms_daily_attendance_user_id` (`user_id`),
  KEY `fk_hrms_daily_attendance_designation` (`designation_id`),
  KEY `fk_hrms_daily_attendance_location` (`attendance_location_id`),
  KEY `fk_hrms_daily_attendance_created_by` (`created_by_user_id`),
  KEY `fk_hrms_daily_attendance_updated_by` (`updated_by_user_id`),
  KEY `idx_hrms_daily_rule_set` (`brand_id`,`org_rule_set_id`),
  KEY `idx_hrms_daily_profile` (`brand_id`,`attendance_profile_id`),
  KEY `idx_hrms_daily_calendar_event` (`brand_id`,`calendar_event_id`),
  KEY `idx_hrms_daily_att_source_key` (`brand_id`,`attendance_date`,`attendance_source_key`),
  KEY `idx_hrms_daily_att_evidence_status` (`brand_id`,`attendance_date`,`evidence_status`),
  CONSTRAINT `fk_hrms_daily_attendance_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_daily_attendance_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_daily_attendance_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_daily_attendance_department` FOREIGN KEY (`department_id`) REFERENCES `hrms_departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_daily_attendance_designation` FOREIGN KEY (`designation_id`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_daily_attendance_location` FOREIGN KEY (`attendance_location_id`) REFERENCES `hrms_attendance_locations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_daily_attendance_shift` FOREIGN KEY (`shift_id`) REFERENCES `hrms_shifts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_daily_attendance_updated_by` FOREIGN KEY (`updated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_daily_attendance_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=492 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_departments`
--

DROP TABLE IF EXISTS `hrms_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_departments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `department_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `manager_user_id` bigint unsigned DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_departments_brand_code` (`brand_id`,`department_code`),
  KEY `idx_hrms_departments_brand_id` (`brand_id`),
  KEY `idx_hrms_departments_branch_id` (`branch_id`),
  KEY `idx_hrms_departments_manager_user_id` (`manager_user_id`),
  KEY `idx_hrms_departments_status` (`status`),
  CONSTRAINT `fk_hrms_departments_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_departments_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_departments_manager_user` FOREIGN KEY (`manager_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_designations`
--

DROP TABLE IF EXISTS `hrms_designations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_designations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned NOT NULL,
  `designation_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `designation_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `pay_grade` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reports_to_designation_id` bigint unsigned DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_designations_brand_code` (`brand_id`,`designation_code`),
  KEY `idx_hrms_designations_brand_id` (`brand_id`),
  KEY `idx_hrms_designations_department_id` (`department_id`),
  KEY `idx_hrms_designations_reports_to` (`reports_to_designation_id`),
  KEY `idx_hrms_designations_status` (`status`),
  CONSTRAINT `fk_hrms_designations_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_designations_department` FOREIGN KEY (`department_id`) REFERENCES `hrms_departments` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_designations_reports_to` FOREIGN KEY (`reports_to_designation_id`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=104 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_documents`
--

DROP TABLE IF EXISTS `hrms_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `owner_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_id` bigint unsigned NOT NULL,
  `document_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size_bytes` bigint unsigned DEFAULT NULL,
  `status` enum('active','archived','deleted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `uploaded_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_documents_owner` (`owner_type`,`owner_id`),
  KEY `idx_hrms_documents_brand_type` (`brand_id`,`document_type`),
  KEY `idx_hrms_documents_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_employee_attendance_profiles`
--

DROP TABLE IF EXISTS `hrms_employee_attendance_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_employee_attendance_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `profile_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `profile_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `profile_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'regular',
  `calculation_mode` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'standard_shift',
  `config_json` json NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_emp_att_profiles_brand_user_code` (`brand_id`,`user_id`,`profile_code`),
  KEY `idx_hrms_emp_att_profiles_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_emp_att_profiles_user_status` (`user_id`,`status`),
  KEY `idx_hrms_emp_att_profiles_type` (`brand_id`,`profile_type`,`calculation_mode`),
  KEY `fk_hrms_emp_att_profiles_created_by` (`created_by_user_id`),
  KEY `fk_hrms_emp_att_profiles_updated_by` (`updated_by_user_id`),
  CONSTRAINT `fk_hrms_emp_att_profiles_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_emp_att_profiles_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_emp_att_profiles_updated_by` FOREIGN KEY (`updated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_emp_att_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_employee_employment_periods`
--

DROP TABLE IF EXISTS `hrms_employee_employment_periods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_employee_employment_periods` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `period_no` int unsigned NOT NULL DEFAULT '1',
  `employee_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `joining_date` date NOT NULL,
  `exit_date` date DEFAULT NULL,
  `employment_type` enum('full_time','part_time','contract','intern','consultant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `employment_stage` enum('onboarding','intern','trainee','probation','confirmed','contract_active','notice_period','exited') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'probation',
  `source_type` enum('direct_add','candidate_hired','rehire','migration') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'direct_add',
  `source_id` bigint unsigned DEFAULT NULL,
  `status` enum('active','closed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_employee_period` (`brand_id`,`user_id`,`period_no`),
  KEY `idx_hrms_employee_period_user` (`user_id`),
  KEY `idx_hrms_employee_period_brand_status` (`brand_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_employee_job_assignments`
--

DROP TABLE IF EXISTS `hrms_employee_job_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_employee_job_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `reports_to_user_id` bigint unsigned DEFAULT NULL,
  `job_level` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pay_grade` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `change_type` enum('hire','promotion','transfer','demotion','correction','migration') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'migration',
  `source_module` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hrms',
  `source_reference_id` bigint unsigned DEFAULT NULL,
  `change_note` varchar(1500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive','archived','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_job_assignment_effective` (`brand_id`,`user_id`,`effective_from`),
  KEY `idx_hrms_job_assignment_current` (`brand_id`,`user_id`,`status`,`effective_to`),
  KEY `idx_hrms_job_assignment_designation` (`brand_id`,`designation_id`,`effective_from`),
  KEY `idx_hrms_job_assignment_department` (`brand_id`,`department_id`,`effective_from`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_employee_position_assignments`
--

DROP TABLE IF EXISTS `hrms_employee_position_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_employee_position_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `position_id` bigint unsigned NOT NULL,
  `seat_id` bigint unsigned NOT NULL,
  `assignment_type` enum('hire','transfer','promotion','position_change','temporary','acting','legacy_migration') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hire',
  `is_primary` tinyint(1) NOT NULL DEFAULT '1',
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `status` enum('active','scheduled','ended','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `source_type` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_epa_brand` (`brand_id`),
  KEY `idx_hrms_epa_employee` (`employee_id`),
  KEY `idx_hrms_epa_position` (`position_id`),
  KEY `idx_hrms_epa_seat` (`seat_id`),
  KEY `idx_hrms_epa_status` (`status`),
  KEY `idx_hrms_epa_primary` (`employee_id`,`is_primary`,`status`),
  CONSTRAINT `fk_hrms_epa_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_epa_employee` FOREIGN KEY (`employee_id`) REFERENCES `hrms_users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_epa_position` FOREIGN KEY (`position_id`) REFERENCES `hrms_positions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_epa_seat` FOREIGN KEY (`seat_id`) REFERENCES `hrms_position_seats` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_employee_salary_components`
--

DROP TABLE IF EXISTS `hrms_employee_salary_components`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_employee_salary_components` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `salary_structure_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `component_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `component_name` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `component_type` enum('earning','deduction','employer_contribution','reimbursement','information') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'earning',
  `calculation_type` enum('fixed','percentage','formula','manual') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fixed',
  `calculation_base` enum('gross','basic','basic_da','ctc','payable_days','custom') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gross',
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `percentage_value` decimal(9,4) NOT NULL DEFAULT '0.0000',
  `is_taxable` tinyint(1) NOT NULL DEFAULT '1',
  `affects_net_pay` tinyint(1) NOT NULL DEFAULT '1',
  `is_statutory` tinyint(1) NOT NULL DEFAULT '0',
  `is_employer_side` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int unsigned NOT NULL DEFAULT '100',
  `config_json` json DEFAULT NULL,
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_emp_salary_comp_key` (`salary_structure_id`,`component_key`),
  KEY `idx_hrms_emp_salary_comp_brand` (`brand_id`),
  KEY `idx_hrms_emp_salary_comp_user` (`user_id`),
  CONSTRAINT `fk_hrms_emp_salary_comp_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_emp_salary_comp_structure` FOREIGN KEY (`salary_structure_id`) REFERENCES `hrms_employee_salary_structures` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_emp_salary_comp_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=189 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_employee_salary_structures`
--

DROP TABLE IF EXISTS `hrms_employee_salary_structures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_employee_salary_structures` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `salary_template_id` bigint unsigned DEFAULT NULL,
  `employee_code_snapshot` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employee_name_snapshot` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `structure_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `monthly_ctc` decimal(12,2) NOT NULL DEFAULT '0.00',
  `monthly_gross` decimal(12,2) NOT NULL DEFAULT '0.00',
  `basic_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `hra_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `allowance_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `other_earnings_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `pf_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `esi_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `professional_tax_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `tds_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `bonus_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `overtime_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `unused_cl_reward_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `statutory_config_json` json DEFAULT NULL,
  `component_config_json` json DEFAULT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `status` enum('draft','active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `payroll_bank_account_id` bigint unsigned DEFAULT NULL,
  `payroll_payment_mode` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bank_transfer',
  `bank_verification_required` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_emp_salary_user_effective` (`brand_id`,`user_id`,`effective_from`),
  KEY `idx_hrms_emp_salary_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_emp_salary_user_status` (`user_id`,`status`),
  KEY `idx_hrms_emp_salary_effective` (`brand_id`,`effective_from`,`effective_to`),
  KEY `fk_hrms_emp_salary_template` (`salary_template_id`),
  KEY `fk_hrms_emp_salary_created_by` (`created_by_user_id`),
  KEY `fk_hrms_emp_salary_updated_by` (`updated_by_user_id`),
  CONSTRAINT `fk_hrms_emp_salary_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_emp_salary_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_emp_salary_template` FOREIGN KEY (`salary_template_id`) REFERENCES `hrms_salary_templates` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_emp_salary_updated_by` FOREIGN KEY (`updated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_emp_salary_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_exit_checklist_items`
--

DROP TABLE IF EXISTS `hrms_exit_checklist_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_exit_checklist_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `exit_record_id` bigint unsigned NOT NULL,
  `item_title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_type` enum('handover','asset_return','document','attendance','leave','payroll','system_access','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `item_key` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assigned_to_user_id` bigint unsigned DEFAULT NULL,
  `status` enum('pending','in_progress','completed','waived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `due_date` date DEFAULT NULL,
  `completed_by_user_id` bigint unsigned DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_exit_checklist_exit` (`exit_record_id`),
  KEY `idx_hrms_exit_checklist_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_exit_checklist_assigned_to` (`assigned_to_user_id`),
  KEY `idx_hrms_exit_chk_item_key` (`brand_id`,`exit_record_id`,`item_key`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_exit_checklist_requirements`
--

DROP TABLE IF EXISTS `hrms_exit_checklist_requirements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_exit_checklist_requirements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int unsigned NOT NULL,
  `branch_id` int unsigned DEFAULT NULL,
  `department_id` int unsigned DEFAULT NULL,
  `item_key` varchar(80) DEFAULT NULL,
  `item_title` varchar(255) NOT NULL,
  `item_type` varchar(40) NOT NULL DEFAULT 'general',
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_exit_chk_req_brand` (`brand_id`),
  KEY `idx_hrms_exit_chk_req_scope` (`brand_id`,`branch_id`,`department_id`),
  KEY `idx_hrms_exit_chk_req_key` (`brand_id`,`item_key`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_exit_records`
--

DROP TABLE IF EXISTS `hrms_exit_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_exit_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_request_id` bigint unsigned DEFAULT NULL,
  `brand_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `exit_type` enum('resignation','termination','contract_end','internship_end','retirement','absconding','mutual_separation','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'resignation',
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `requested_last_working_date` date DEFAULT NULL,
  `approved_last_working_date` date DEFAULT NULL,
  `notice_start_date` date DEFAULT NULL,
  `notice_end_date` date DEFAULT NULL,
  `rehire_eligibility` enum('eligible','not_eligible','review_required') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'review_required',
  `rehire_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `replacement_required` tinyint(1) NOT NULL DEFAULT '0',
  `replacement_hiring_request_id` bigint unsigned DEFAULT NULL,
  `status` enum('draft','submitted','under_review','approved','notice_period','clearance_pending','final_settlement_pending','ready_to_exit','completed','rejected','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `requested_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `completed_by_user_id` bigint unsigned DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_exit_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_exit_user` (`user_id`),
  KEY `idx_hrms_exit_rehire` (`rehire_eligibility`),
  KEY `idx_hrms_exit_replacement_request` (`replacement_hiring_request_id`),
  KEY `idx_hrms_exit_source_request` (`brand_id`,`source_request_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_external_attendance_imports`
--

DROP TABLE IF EXISTS `hrms_external_attendance_imports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_external_attendance_imports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'face_recognition_api',
  `external_record_id` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_company_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_employee_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_device_id` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `employee_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attendance_date` date DEFAULT NULL,
  `check_in_time` datetime DEFAULT NULL,
  `check_out_time` datetime DEFAULT NULL,
  `working_hours` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `working_minutes` int unsigned NOT NULL DEFAULT '0',
  `confidence` decimal(6,2) DEFAULT NULL,
  `location_lat` decimal(12,8) DEFAULT NULL,
  `location_lng` decimal(12,8) DEFAULT NULL,
  `recognition_mode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_employee_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_department` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_employee_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_created_at` datetime DEFAULT NULL,
  `import_status` enum('pending','matched','processed','unmatched','failed','skipped') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `raw_payload` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_ext_att_record` (`source_code`,`external_company_id`,`external_record_id`),
  KEY `idx_hrms_ext_att_brand_date` (`brand_id`,`attendance_date`),
  KEY `idx_hrms_ext_att_user_date` (`user_id`,`attendance_date`),
  KEY `idx_hrms_ext_att_status` (`import_status`),
  KEY `idx_hrms_ext_att_employee` (`source_code`,`external_company_id`,`external_employee_id`),
  KEY `fk_hrms_ext_att_branch` (`branch_id`),
  CONSTRAINT `fk_hrms_ext_att_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_ext_att_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_ext_att_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=97 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_external_attendance_sync_runs`
--

DROP TABLE IF EXISTS `hrms_external_attendance_sync_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_external_attendance_sync_runs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'face_recognition_api',
  `brand_id` bigint unsigned NOT NULL,
  `external_company_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sync_mode` enum('manual','peak','normal','reconciliation','employee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `requested_employee_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('running','completed','failed','skipped') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'running',
  `started_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `finished_at` datetime DEFAULT NULL,
  `imported_count` int unsigned NOT NULL DEFAULT '0',
  `updated_count` int unsigned NOT NULL DEFAULT '0',
  `skipped_count` int unsigned NOT NULL DEFAULT '0',
  `unmatched_count` int unsigned NOT NULL DEFAULT '0',
  `failed_count` int unsigned NOT NULL DEFAULT '0',
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `summary_json` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_ext_sync_brand_status` (`brand_id`,`source_code`,`status`),
  KEY `idx_hrms_ext_sync_started` (`started_at`),
  CONSTRAINT `fk_hrms_ext_sync_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_external_company_mappings`
--

DROP TABLE IF EXISTS `hrms_external_company_mappings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_external_company_mappings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'face_recognition_api',
  `external_company_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand_id` bigint unsigned NOT NULL,
  `default_branch_id` bigint unsigned DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_ext_company_source_company` (`source_code`,`external_company_id`),
  KEY `idx_hrms_ext_company_brand` (`brand_id`),
  KEY `idx_hrms_ext_company_branch` (`default_branch_id`),
  CONSTRAINT `fk_hrms_ext_company_branch` FOREIGN KEY (`default_branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_ext_company_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_external_device_mappings`
--

DROP TABLE IF EXISTS `hrms_external_device_mappings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_external_device_mappings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'face_recognition_api',
  `external_company_id` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `external_device_id` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `attendance_location_id` bigint unsigned DEFAULT NULL,
  `device_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_ext_device_source_device` (`source_code`,`external_company_id`,`external_device_id`),
  KEY `idx_hrms_ext_device_brand_branch` (`brand_id`,`branch_id`),
  KEY `idx_hrms_ext_device_location` (`attendance_location_id`),
  KEY `fk_hrms_ext_device_branch` (`branch_id`),
  CONSTRAINT `fk_hrms_ext_device_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_ext_device_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_ext_device_location` FOREIGN KEY (`attendance_location_id`) REFERENCES `hrms_attendance_locations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_external_employee_mappings`
--

DROP TABLE IF EXISTS `hrms_external_employee_mappings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_external_employee_mappings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int unsigned NOT NULL,
  `source_code` varchar(50) NOT NULL DEFAULT 'work_hive_api',
  `external_employee_id` varchar(100) NOT NULL,
  `user_id` int unsigned NOT NULL,
  `employee_code_snapshot` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ext_emp_map` (`brand_id`,`source_code`,`external_employee_id`),
  KEY `idx_ext_emp_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_field_assignment_days`
--

DROP TABLE IF EXISTS `hrms_field_assignment_days`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_field_assignment_days` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `employee_user_id` bigint unsigned NOT NULL,
  `manager_user_id` bigint unsigned DEFAULT NULL,
  `assignment_date` date NOT NULL,
  `tracking_session_id` bigint unsigned DEFAULT NULL,
  `session_no` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `stopped_at` datetime DEFAULT NULL,
  `day_action` enum('continue_tomorrow','final_submit') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'continue_tomorrow',
  `final_day_flag` tinyint(1) NOT NULL DEFAULT '0',
  `day_status` enum('planned','tracking_active','submitted','auto_resolved','manager_review','approved','rejected','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `evidence_status` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recommended_attendance_status` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tracking_summary_json` json DEFAULT NULL,
  `employee_input_json` json DEFAULT NULL,
  `exception_summary_json` json DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_hrms_field_assignment_day` (`assignment_id`,`assignment_date`),
  KEY `idx_hrms_field_days_brand_date` (`brand_id`,`assignment_date`),
  KEY `idx_hrms_field_days_employee_date` (`employee_user_id`,`assignment_date`),
  KEY `idx_hrms_field_days_manager_status` (`manager_user_id`,`day_status`),
  KEY `idx_hrms_field_days_trip_lookup` (`brand_id`,`assignment_id`,`assignment_date`,`day_status`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_field_assignment_events`
--

DROP TABLE IF EXISTS `hrms_field_assignment_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_field_assignment_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `event_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_message` varchar(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actor_user_id` bigint unsigned DEFAULT NULL,
  `payload_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_field_events_assignment` (`assignment_id`,`created_at`),
  KEY `idx_hrms_field_events_brand` (`brand_id`,`event_type`)
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_field_assignment_exceptions`
--

DROP TABLE IF EXISTS `hrms_field_assignment_exceptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_field_assignment_exceptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `assignment_day_id` bigint unsigned DEFAULT NULL,
  `tracking_session_id` bigint unsigned DEFAULT NULL,
  `exception_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `severity` enum('info','warning','critical') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'warning',
  `exception_message` varchar(700) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_module` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hrms',
  `status` enum('open','resolved','ignored') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `payload_json` json DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `resolved_by_user_id` bigint unsigned DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_field_ex_brand_status` (`brand_id`,`status`,`severity`),
  KEY `idx_hrms_field_ex_assignment` (`assignment_id`,`status`),
  KEY `idx_hrms_field_ex_session` (`tracking_session_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_field_assignment_reviews`
--

DROP TABLE IF EXISTS `hrms_field_assignment_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_field_assignment_reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `assignment_id` bigint unsigned NOT NULL,
  `assignment_day_id` bigint unsigned DEFAULT NULL,
  `decision` enum('approved','rejected','manager_review','needs_clarification') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'approved',
  `recommended_attendance_status` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `review_notes` text COLLATE utf8mb4_unicode_ci,
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `tracking_summary_json` json DEFAULT NULL,
  `employee_input_json` json DEFAULT NULL,
  `attendance_recommendation_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_field_reviews_brand` (`brand_id`,`created_at`),
  KEY `idx_hrms_field_reviews_assignment` (`assignment_id`,`created_at`),
  KEY `idx_hrms_field_reviews_reviewer` (`reviewed_by_user_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_field_assignments`
--

DROP TABLE IF EXISTS `hrms_field_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_field_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `employee_user_id` bigint unsigned NOT NULL COMMENT 'References hrms_users.id logically',
  `manager_user_id` bigint unsigned DEFAULT NULL COMMENT 'References hrms_users.id logically',
  `work_type_id` bigint unsigned DEFAULT NULL,
  `assignment_no` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `assignment_date` date NOT NULL,
  `assignment_start_date` date DEFAULT NULL,
  `assignment_end_date` date DEFAULT NULL,
  `multi_day_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `trip_status` enum('open','in_progress','final_submitted','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `final_submitted_at` datetime DEFAULT NULL,
  `title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `site_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `client_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `destination_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `destination_lat` decimal(11,8) DEFAULT NULL,
  `destination_lng` decimal(11,8) DEFAULT NULL,
  `destination_radius_meters` decimal(10,2) DEFAULT '100.00',
  `expected_start_at` datetime DEFAULT NULL,
  `expected_end_at` datetime DEFAULT NULL,
  `tracking_required` tinyint(1) NOT NULL DEFAULT '1',
  `proof_required` tinyint(1) NOT NULL DEFAULT '1',
  `geofence_required` tinyint(1) NOT NULL DEFAULT '1',
  `manager_review_required` tinyint(1) NOT NULL DEFAULT '1',
  `priority` enum('low','normal','high','urgent') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `status` enum('draft','assigned','accepted','tracking_active','reached','work_completed','submitted','manager_review','approved','rejected','cancelled','completed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'assigned',
  `tracking_session_id` bigint unsigned DEFAULT NULL,
  `tracking_session_no` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tracking_started_at` datetime DEFAULT NULL,
  `tracking_stopped_at` datetime DEFAULT NULL,
  `proof_count` int unsigned NOT NULL DEFAULT '0',
  `checklist_json` json DEFAULT NULL,
  `instructions` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `submitted_at` datetime DEFAULT NULL,
  `attendance_recommendation_status` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'ready|manager_review|exception|review_required',
  `recommended_attendance_status` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'present|half_day|absent|field_work_review',
  `recommendation_reason` varchar(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attendance_rule_snapshot_json` json DEFAULT NULL,
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `archived_at` datetime DEFAULT NULL,
  `archived_by_user_id` bigint unsigned DEFAULT NULL,
  `archive_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_hrms_field_assignment_no` (`brand_id`,`assignment_no`),
  KEY `idx_hrms_field_assignments_brand_date` (`brand_id`,`assignment_date`),
  KEY `idx_hrms_field_assignments_employee_date` (`employee_user_id`,`assignment_date`),
  KEY `idx_hrms_field_assignments_status` (`brand_id`,`status`),
  KEY `idx_hrms_field_assignments_tracking` (`tracking_session_id`),
  KEY `idx_hrms_field_assignments_archive_lookup` (`brand_id`,`archived_at`,`status`,`assignment_date`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_field_policy_profiles`
--

DROP TABLE IF EXISTS `hrms_field_policy_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_field_policy_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `policy_name` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Default Field Work Policy',
  `is_default` tinyint(1) NOT NULL DEFAULT '1',
  `auto_resolve_clean_visits` tinyint(1) NOT NULL DEFAULT '1',
  `min_work_minutes` int unsigned NOT NULL DEFAULT '0',
  `gps_gap_grace_minutes` int unsigned NOT NULL DEFAULT '30',
  `delay_grace_minutes` int unsigned NOT NULL DEFAULT '0',
  `destination_required` tinyint(1) NOT NULL DEFAULT '1',
  `proof_required` tinyint(1) NOT NULL DEFAULT '1',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_field_policy_brand_status` (`brand_id`,`status`,`is_default`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_field_work_types`
--

DROP TABLE IF EXISTS `hrms_field_work_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_field_work_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `type_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_name` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `default_tracking_required` tinyint(1) NOT NULL DEFAULT '1',
  `default_proof_required` tinyint(1) NOT NULL DEFAULT '1',
  `default_geofence_required` tinyint(1) NOT NULL DEFAULT '1',
  `default_manager_review_required` tinyint(1) NOT NULL DEFAULT '1',
  `default_radius_meters` decimal(10,2) DEFAULT '100.00',
  `default_duration_minutes` int unsigned DEFAULT NULL,
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_hrms_field_work_type_code` (`brand_id`,`type_code`),
  KEY `idx_hrms_field_work_types_brand_status` (`brand_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_headcount_plans`
--

DROP TABLE IF EXISTS `hrms_headcount_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_headcount_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned NOT NULL,
  `designation_id` bigint unsigned NOT NULL,
  `employment_type` enum('full_time','part_time','contract','intern','consultant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `required_headcount` int unsigned NOT NULL DEFAULT '0',
  `minimum_headcount` int unsigned NOT NULL DEFAULT '0',
  `planned_headcount` int unsigned NOT NULL DEFAULT '0',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hcp_brand_status` (`brand_id`,`status`),
  KEY `idx_hcp_scope` (`brand_id`,`branch_id`,`department_id`,`designation_id`,`employment_type`),
  KEY `idx_hcp_department` (`brand_id`,`department_id`),
  KEY `idx_hcp_designation` (`brand_id`,`designation_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_hiring_requests`
--

DROP TABLE IF EXISTS `hrms_hiring_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_hiring_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_request_id` bigint unsigned DEFAULT NULL,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `requested_by_user_id` bigint unsigned NOT NULL,
  `request_title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `vacancies` int unsigned NOT NULL DEFAULT '1',
  `hiring_type` enum('new_position','replacement','temporary','internship') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new_position',
  `replacement_for_user_id` bigint unsigned DEFAULT NULL,
  `employment_type` enum('full_time','part_time','contract','intern','consultant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `required_by_date` date DEFAULT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `skills_required` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `experience_required` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `salary_range_min` decimal(12,2) DEFAULT NULL,
  `salary_range_max` decimal(12,2) DEFAULT NULL,
  `status` enum('draft','submitted','under_review','approved','rejected','cancelled','converted_to_job') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `returned_by_user_id` bigint unsigned DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `return_reason` text COLLATE utf8mb4_unicode_ci,
  `return_history_json` longtext COLLATE utf8mb4_unicode_ci,
  `is_plan_exception` tinyint(1) NOT NULL DEFAULT '0',
  `exception_vacancies` int unsigned NOT NULL DEFAULT '0',
  `exception_justification` text COLLATE utf8mb4_unicode_ci,
  `exception_type` enum('hiring_exception','plan_increase') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `exception_approved` tinyint(1) NOT NULL DEFAULT '0',
  `hiring_manager_user_id` bigint unsigned DEFAULT NULL,
  `recruiter_user_id` bigint unsigned DEFAULT NULL,
  `target_hire_date` date DEFAULT NULL,
  `intake_json` longtext COLLATE utf8mb4_unicode_ci,
  `intake_completed_at` datetime DEFAULT NULL,
  `intake_completed_by_user_id` bigint unsigned DEFAULT NULL,
  `converted_by_user_id` bigint unsigned DEFAULT NULL,
  `converted_at` datetime DEFAULT NULL,
  `replacement_scope_justification` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_hiring_request_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_hiring_request_department` (`department_id`),
  KEY `idx_hrms_hiring_request_requested_by` (`requested_by_user_id`),
  KEY `idx_hrms_hiring_request_replacement_for` (`replacement_for_user_id`),
  KEY `idx_hrms_hiring_source_request` (`brand_id`,`source_request_id`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_leave_balances`
--

DROP TABLE IF EXISTS `hrms_leave_balances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_leave_balances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `leave_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'casual_leave',
  `balance_year` int unsigned NOT NULL,
  `opening_balance` decimal(7,2) NOT NULL DEFAULT '0.00',
  `earned_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `used_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `adjusted_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `carry_forward_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `available_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `rewarded_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `status` enum('active','locked','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_leave_balance_user_year_type` (`brand_id`,`user_id`,`balance_year`,`leave_type`),
  KEY `idx_hrms_leave_balances_brand_year` (`brand_id`,`balance_year`),
  KEY `idx_hrms_leave_balances_status` (`brand_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_leave_transactions`
--

DROP TABLE IF EXISTS `hrms_leave_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_leave_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `leave_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'casual_leave',
  `transaction_date` date NOT NULL,
  `transaction_type` enum('earned','used','reversed','adjustment','carry_forward','rewarded') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `balance_after` decimal(7,2) NOT NULL DEFAULT '0.00',
  `source_module` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_record_id` bigint unsigned DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_leave_transactions_user` (`brand_id`,`user_id`,`transaction_date`),
  KEY `idx_hrms_leave_transactions_type` (`brand_id`,`leave_type`,`transaction_type`),
  KEY `idx_hrms_leave_transactions_source` (`source_module`,`source_record_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_location_attendance_events`
--

DROP TABLE IF EXISTS `hrms_location_attendance_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_location_attendance_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `daily_attendance_id` bigint unsigned NOT NULL,
  `attendance_profile_id` bigint unsigned DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `action` enum('check_in','check_out') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attendance_mode` enum('field','remote','hybrid') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `captured_at_server` datetime NOT NULL,
  `captured_at_device` datetime DEFAULT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `accuracy_meters` decimal(10,2) NOT NULL,
  `location_source` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'browser_gps',
  `live_photo_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `live_photo_original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `live_photo_mime` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `live_photo_size` int unsigned NOT NULL DEFAULT '0',
  `live_photo_sha256` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `evidence_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `proof_status` enum('captured','pending_review','verified','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'captured',
  `wfh_request_id` bigint unsigned DEFAULT NULL,
  `field_assignment_id` bigint unsigned DEFAULT NULL,
  `tracking_session_id` bigint unsigned DEFAULT NULL,
  `device_id` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_location_attendance_action` (`brand_id`,`user_id`,`attendance_date`,`action`),
  KEY `idx_hrms_location_attendance_daily` (`daily_attendance_id`),
  KEY `idx_hrms_location_attendance_profile` (`attendance_profile_id`),
  KEY `idx_hrms_location_attendance_wfh` (`wfh_request_id`),
  KEY `idx_hrms_location_attendance_field` (`field_assignment_id`),
  KEY `idx_hrms_location_attendance_tracking` (`tracking_session_id`),
  KEY `idx_hrms_location_attendance_review` (`brand_id`,`proof_status`,`attendance_date`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_main_user_sync_logs`
--

DROP TABLE IF EXISTS `hrms_main_user_sync_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_main_user_sync_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `hrms_user_id` bigint unsigned DEFAULT NULL,
  `candidate_id` bigint unsigned DEFAULT NULL,
  `sync_action` enum('create_main_user','link_existing_main_user','update_main_user','disable_main_user') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `main_user_id` bigint unsigned DEFAULT NULL,
  `status` enum('pending','success','failed','duplicate') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `request_json` json DEFAULT NULL,
  `response_json` json DEFAULT NULL,
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_main_sync_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_main_sync_user` (`hrms_user_id`),
  KEY `idx_hrms_main_sync_candidate` (`candidate_id`),
  KEY `idx_hrms_main_sync_main_user` (`main_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_manual_attendance_batches`
--

DROP TABLE IF EXISTS `hrms_manual_attendance_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_manual_attendance_batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `batch_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `entry_mode` enum('single','bulk_import') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'single',
  `attendance_date` date DEFAULT NULL,
  `original_file_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stored_file_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_rows` int unsigned NOT NULL DEFAULT '0',
  `processed_rows` int unsigned NOT NULL DEFAULT '0',
  `success_rows` int unsigned NOT NULL DEFAULT '0',
  `failed_rows` int unsigned NOT NULL DEFAULT '0',
  `status` enum('draft','processing','completed','failed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `remarks` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_manual_attendance_batch_code` (`brand_id`,`batch_code`),
  KEY `idx_hrms_manual_attendance_batches_brand_id` (`brand_id`),
  KEY `idx_hrms_manual_attendance_batches_branch_id` (`branch_id`),
  KEY `idx_hrms_manual_attendance_batches_date` (`attendance_date`),
  KEY `idx_hrms_manual_attendance_batches_status` (`status`),
  KEY `fk_hrms_manual_attendance_batches_created_by` (`created_by_user_id`),
  CONSTRAINT `fk_hrms_manual_attendance_batches_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_manual_attendance_batches_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_manual_attendance_batches_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_manual_attendance_items`
--

DROP TABLE IF EXISTS `hrms_manual_attendance_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_manual_attendance_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `batch_id` bigint unsigned NOT NULL,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `employee_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `shift_id` bigint unsigned DEFAULT NULL,
  `attendance_status` enum('present','late','absent','half_day','on_leave','week_off','holiday','work_from_home','missed_punch') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `check_in_at` datetime DEFAULT NULL,
  `check_out_at` datetime DEFAULT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `import_row_number` int unsigned DEFAULT NULL,
  `row_payload` json DEFAULT NULL,
  `validation_status` enum('pending','valid','invalid','applied','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `validation_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `daily_attendance_id` bigint unsigned DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `applied_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_manual_attendance_items_batch_id` (`batch_id`),
  KEY `idx_hrms_manual_attendance_items_brand_date` (`brand_id`,`attendance_date`),
  KEY `idx_hrms_manual_attendance_items_user_id` (`user_id`),
  KEY `idx_hrms_manual_attendance_items_status` (`validation_status`),
  KEY `fk_hrms_manual_attendance_items_branch` (`branch_id`),
  KEY `fk_hrms_manual_attendance_items_shift` (`shift_id`),
  KEY `fk_hrms_manual_attendance_items_daily` (`daily_attendance_id`),
  KEY `fk_hrms_manual_attendance_items_created_by` (`created_by_user_id`),
  CONSTRAINT `fk_hrms_manual_attendance_items_batch` FOREIGN KEY (`batch_id`) REFERENCES `hrms_manual_attendance_batches` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_manual_attendance_items_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_manual_attendance_items_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_manual_attendance_items_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_manual_attendance_items_daily` FOREIGN KEY (`daily_attendance_id`) REFERENCES `hrms_daily_attendance` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_manual_attendance_items_shift` FOREIGN KEY (`shift_id`) REFERENCES `hrms_shifts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_manual_attendance_items_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_message_attachments`
--

DROP TABLE IF EXISTS `hrms_message_attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_message_attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `thread_id` bigint unsigned NOT NULL,
  `message_id` bigint unsigned NOT NULL,
  `uploaded_by_user_id` bigint unsigned NOT NULL COMMENT 'References hrms_users.id',
  `original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `stored_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(600) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extension` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size_bytes` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_msg_attach_brand` (`brand_id`),
  KEY `idx_hrms_msg_attach_thread` (`thread_id`),
  KEY `idx_hrms_msg_attach_message` (`message_id`),
  KEY `idx_hrms_msg_attach_uploaded_by` (`uploaded_by_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_message_thread_members`
--

DROP TABLE IF EXISTS `hrms_message_thread_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_message_thread_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `thread_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL COMMENT 'References hrms_users.id',
  `member_role` enum('owner','member') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'member',
  `last_read_message_id` bigint unsigned DEFAULT NULL,
  `last_read_at` datetime DEFAULT NULL,
  `unread_count` int unsigned NOT NULL DEFAULT '0',
  `is_archived` tinyint(1) NOT NULL DEFAULT '0',
  `is_muted` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('pending','active','left','removed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_msg_member` (`thread_id`,`user_id`),
  KEY `idx_hrms_msg_member_brand` (`brand_id`),
  KEY `idx_hrms_msg_member_thread` (`thread_id`),
  KEY `idx_hrms_msg_member_user` (`user_id`),
  KEY `idx_hrms_msg_member_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_message_threads`
--

DROP TABLE IF EXISTS `hrms_message_threads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_message_threads` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `thread_type` enum('direct','group') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'direct',
  `direct_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'For direct chat uniqueness. Example: 1:2',
  `title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by_user_id` bigint unsigned NOT NULL,
  `last_message_id` bigint unsigned DEFAULT NULL,
  `last_message_at` datetime DEFAULT NULL,
  `last_message_preview` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','archived','deleted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_message_direct_thread` (`brand_id`,`direct_key`),
  KEY `idx_hrms_msg_threads_brand` (`brand_id`),
  KEY `idx_hrms_msg_threads_type` (`thread_type`),
  KEY `idx_hrms_msg_threads_status` (`status`),
  KEY `idx_hrms_msg_threads_last` (`brand_id`,`last_message_at`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_messages`
--

DROP TABLE IF EXISTS `hrms_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `thread_id` bigint unsigned NOT NULL,
  `sender_id` bigint unsigned NOT NULL COMMENT 'References hrms_users.id',
  `message_type` enum('text','attachment','system') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `has_attachments` tinyint(1) NOT NULL DEFAULT '0',
  `is_deleted` tinyint(1) NOT NULL DEFAULT '0',
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_messages_brand` (`brand_id`),
  KEY `idx_hrms_messages_thread` (`thread_id`),
  KEY `idx_hrms_messages_sender` (`sender_id`),
  KEY `idx_hrms_messages_created` (`thread_id`,`created_at`),
  KEY `idx_hrms_messages_deleted` (`is_deleted`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_monthly_attendance_summaries`
--

DROP TABLE IF EXISTS `hrms_monthly_attendance_summaries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_monthly_attendance_summaries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `org_rule_set_id` bigint unsigned DEFAULT NULL,
  `rule_snapshot_json` json DEFAULT NULL,
  `calculation_snapshot_json` json DEFAULT NULL,
  `attendance_month` date NOT NULL,
  `calendar_days` int unsigned NOT NULL DEFAULT '0',
  `working_days` int unsigned NOT NULL DEFAULT '0',
  `present_days` decimal(6,2) NOT NULL DEFAULT '0.00',
  `late_days` decimal(6,2) NOT NULL DEFAULT '0.00',
  `absent_days` decimal(6,2) NOT NULL DEFAULT '0.00',
  `leave_days` decimal(6,2) NOT NULL DEFAULT '0.00',
  `week_off_days` decimal(6,2) NOT NULL DEFAULT '0.00',
  `holiday_days` decimal(6,2) NOT NULL DEFAULT '0.00',
  `half_days` decimal(6,2) NOT NULL DEFAULT '0.00',
  `payable_days` decimal(6,2) NOT NULL DEFAULT '0.00',
  `total_work_minutes` int unsigned NOT NULL DEFAULT '0',
  `total_late_minutes` int unsigned NOT NULL DEFAULT '0',
  `total_overtime_minutes` int unsigned NOT NULL DEFAULT '0',
  `attendance_percentage` decimal(7,2) NOT NULL DEFAULT '0.00',
  `status` enum('draft','calculated','locked') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `calculated_by_user_id` bigint unsigned DEFAULT NULL,
  `calculated_at` datetime DEFAULT NULL,
  `locked_by_user_id` bigint unsigned DEFAULT NULL,
  `locked_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_monthly_attendance_user_month` (`brand_id`,`user_id`,`attendance_month`),
  KEY `idx_hrms_monthly_attendance_brand_month` (`brand_id`,`attendance_month`),
  KEY `idx_hrms_monthly_attendance_branch_month` (`branch_id`,`attendance_month`),
  KEY `idx_hrms_monthly_attendance_department_month` (`department_id`,`attendance_month`),
  KEY `idx_hrms_monthly_attendance_status` (`status`),
  KEY `fk_hrms_monthly_attendance_user` (`user_id`),
  KEY `fk_hrms_monthly_attendance_designation` (`designation_id`),
  KEY `fk_hrms_monthly_attendance_calculated_by` (`calculated_by_user_id`),
  KEY `fk_hrms_monthly_attendance_locked_by` (`locked_by_user_id`),
  KEY `idx_hrms_monthly_rule_set` (`brand_id`,`org_rule_set_id`),
  CONSTRAINT `fk_hrms_monthly_attendance_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_monthly_attendance_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_monthly_attendance_calculated_by` FOREIGN KEY (`calculated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_monthly_attendance_department` FOREIGN KEY (`department_id`) REFERENCES `hrms_departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_monthly_attendance_designation` FOREIGN KEY (`designation_id`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_monthly_attendance_locked_by` FOREIGN KEY (`locked_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_monthly_attendance_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_offer_letter_templates`
--

DROP TABLE IF EXISTS `hrms_offer_letter_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_offer_letter_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `template_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_type` enum('full_time','intern','contract','probation','consultant','general') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `template_html` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_offer_templates_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_offer_templates_type` (`template_type`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_onboarding_ack_templates`
--

DROP TABLE IF EXISTS `hrms_onboarding_ack_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_onboarding_ack_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL DEFAULT '0',
  `template_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `subject` varchar(220) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body_html` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `sort_order` int unsigned NOT NULL DEFAULT '100',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_onb_ack_tpl_brand_key` (`brand_id`,`template_key`),
  KEY `idx_hrms_onb_ack_tpl_status` (`brand_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_onboarding_acknowledgements`
--

DROP TABLE IF EXISTS `hrms_onboarding_acknowledgements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_onboarding_acknowledgements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `onboarding_id` bigint unsigned NOT NULL,
  `candidate_id` bigint unsigned DEFAULT NULL,
  `employee_user_id` bigint unsigned DEFAULT NULL,
  `template_id` bigint unsigned DEFAULT NULL,
  `ack_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `title` varchar(220) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body_html` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `pdf_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signed_file_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'generated',
  `sent_at` datetime DEFAULT NULL,
  `accepted_at` datetime DEFAULT NULL,
  `accepted_by_name` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accepted_ip` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_onb_ack_brand_onboarding` (`brand_id`,`onboarding_id`),
  KEY `idx_hrms_onb_ack_status` (`brand_id`,`status`),
  KEY `idx_hrms_onb_ack_template` (`template_id`),
  KEY `idx_hrms_onb_ack_candidate` (`candidate_id`),
  KEY `idx_hrms_onb_ack_employee` (`employee_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_onboarding_asset_handovers`
--

DROP TABLE IF EXISTS `hrms_onboarding_asset_handovers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_onboarding_asset_handovers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `onboarding_id` bigint unsigned NOT NULL,
  `candidate_id` bigint unsigned DEFAULT NULL,
  `employee_user_id` bigint unsigned DEFAULT NULL,
  `asset_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'equipment',
  `asset_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `asset_code` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `serial_number` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `condition_status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'good',
  `issue_status` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `issued_by_user_id` bigint unsigned DEFAULT NULL,
  `issued_at` datetime DEFAULT NULL,
  `return_required` tinyint(1) NOT NULL DEFAULT '0',
  `acknowledgement_id` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `attachment_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_onb_asset_brand_onboarding` (`brand_id`,`onboarding_id`),
  KEY `idx_hrms_onb_asset_status` (`brand_id`,`issue_status`),
  KEY `idx_hrms_onb_asset_candidate` (`candidate_id`),
  KEY `idx_hrms_onb_asset_employee` (`employee_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_onboarding_document_checklist`
--

DROP TABLE IF EXISTS `hrms_onboarding_document_checklist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_onboarding_document_checklist` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `onboarding_id` int unsigned NOT NULL,
  `candidate_id` int unsigned DEFAULT NULL,
  `subject_user_id` int unsigned DEFAULT NULL,
  `document_type_id` int unsigned NOT NULL,
  `dms_document_id` int unsigned DEFAULT NULL,
  `requirement_status` varchar(40) NOT NULL DEFAULT 'missing',
  `verification_status` varchar(40) NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_onb_chk_onboarding` (`onboarding_id`),
  KEY `idx_hrms_onb_chk_candidate` (`candidate_id`),
  KEY `idx_hrms_onb_chk_subject` (`subject_user_id`),
  KEY `idx_hrms_onb_chk_dms` (`dms_document_id`),
  KEY `idx_hrms_onb_chk_type` (`document_type_id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_onboarding_document_requirements`
--

DROP TABLE IF EXISTS `hrms_onboarding_document_requirements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_onboarding_document_requirements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int unsigned NOT NULL,
  `branch_id` int unsigned DEFAULT NULL,
  `department_id` int unsigned DEFAULT NULL,
  `designation_id` int unsigned DEFAULT NULL,
  `employment_type` varchar(40) DEFAULT NULL,
  `document_type_id` int unsigned NOT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_onb_doc_req_brand` (`brand_id`),
  KEY `idx_hrms_onb_doc_req_scope` (`brand_id`,`branch_id`,`department_id`,`designation_id`),
  KEY `idx_hrms_onb_doc_req_type` (`document_type_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_onboarding_records`
--

DROP TABLE IF EXISTS `hrms_onboarding_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_onboarding_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `candidate_id` bigint unsigned DEFAULT NULL,
  `application_id` bigint unsigned DEFAULT NULL,
  `offer_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `onboarding_type` enum('candidate_joining','employee_verification','rehire') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'candidate_joining',
  `onboarding_status` enum('not_started','in_progress','documents_pending','verification_pending','ready_to_join','completed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_started',
  `joining_date` date DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `converted_user_id` bigint unsigned DEFAULT NULL,
  `main_user_id` bigint unsigned DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_onboarding_brand_status` (`brand_id`,`onboarding_status`),
  KEY `idx_hrms_onboarding_candidate` (`candidate_id`),
  KEY `idx_hrms_onboarding_user` (`user_id`),
  KEY `idx_hrms_onboarding_offer` (`offer_id`),
  KEY `idx_hrms_onboarding_main_user` (`main_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_onboarding_task_requirements`
--

DROP TABLE IF EXISTS `hrms_onboarding_task_requirements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_onboarding_task_requirements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int unsigned NOT NULL,
  `branch_id` int unsigned DEFAULT NULL,
  `department_id` int unsigned DEFAULT NULL,
  `designation_id` int unsigned DEFAULT NULL,
  `employment_type` varchar(40) DEFAULT NULL,
  `task_key` varchar(80) DEFAULT NULL,
  `task_title` varchar(255) NOT NULL,
  `task_type` varchar(40) NOT NULL DEFAULT 'general',
  `default_due_days` int NOT NULL DEFAULT '0',
  `help_text` text,
  `is_required` tinyint(1) NOT NULL DEFAULT '1',
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_onb_task_req_brand` (`brand_id`),
  KEY `idx_hrms_onb_task_req_scope` (`brand_id`,`branch_id`,`department_id`,`designation_id`),
  KEY `idx_hrms_onb_task_req_key` (`brand_id`,`task_key`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_onboarding_tasks`
--

DROP TABLE IF EXISTS `hrms_onboarding_tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_onboarding_tasks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `onboarding_id` bigint unsigned NOT NULL,
  `task_title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `task_type` enum('document','verification','asset','account','training','salary','shift','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `task_key` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','in_progress','completed','skipped') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `assigned_to_user_id` bigint unsigned DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `completed_by_user_id` bigint unsigned DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_onboarding_tasks_onboarding` (`onboarding_id`),
  KEY `idx_hrms_onboarding_tasks_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_onboarding_tasks_assigned_to` (`assigned_to_user_id`),
  KEY `idx_hrms_onb_task_key` (`brand_id`,`onboarding_id`,`task_key`)
) ENGINE=InnoDB AUTO_INCREMENT=102 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_org_calendar_events`
--

DROP TABLE IF EXISTS `hrms_org_calendar_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_org_calendar_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `event_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_type` enum('holiday','optional_holiday','weekly_off','company_event','restricted_holiday') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'holiday',
  `event_date` date NOT NULL,
  `recurring_type` enum('none','yearly','monthly') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `is_paid` tinyint(1) NOT NULL DEFAULT '1',
  `visibility` enum('company','branch','department','hr_admin') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'company',
  `color_label` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_calendar_events_brand_code` (`brand_id`,`event_code`),
  KEY `idx_hrms_calendar_events_brand_date` (`brand_id`,`event_date`),
  KEY `idx_hrms_calendar_events_type_status` (`brand_id`,`event_type`,`status`),
  KEY `idx_hrms_calendar_events_branch` (`branch_id`),
  KEY `idx_hrms_calendar_events_department` (`department_id`),
  KEY `fk_hrms_calendar_events_created_by` (`created_by_user_id`),
  KEY `fk_hrms_calendar_events_updated_by` (`updated_by_user_id`),
  CONSTRAINT `fk_hrms_calendar_events_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_calendar_events_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_calendar_events_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_calendar_events_department` FOREIGN KEY (`department_id`) REFERENCES `hrms_departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_calendar_events_updated_by` FOREIGN KEY (`updated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_org_rule_audit_logs`
--

DROP TABLE IF EXISTS `hrms_org_rule_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_org_rule_audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `rule_set_id` bigint unsigned DEFAULT NULL,
  `rule_id` bigint unsigned DEFAULT NULL,
  `calendar_event_id` bigint unsigned DEFAULT NULL,
  `employee_profile_id` bigint unsigned DEFAULT NULL,
  `action_type` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_data_json` json DEFAULT NULL,
  `new_data_json` json DEFAULT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `changed_by_user_id` bigint unsigned DEFAULT NULL,
  `changed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_org_rule_audit_brand_date` (`brand_id`,`changed_at`),
  KEY `idx_hrms_org_rule_audit_rule_set` (`rule_set_id`),
  KEY `idx_hrms_org_rule_audit_rule` (`rule_id`),
  KEY `idx_hrms_org_rule_audit_calendar` (`calendar_event_id`),
  KEY `idx_hrms_org_rule_audit_profile` (`employee_profile_id`),
  KEY `fk_hrms_org_rule_audit_changed_by` (`changed_by_user_id`),
  CONSTRAINT `fk_hrms_org_rule_audit_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rule_audit_calendar` FOREIGN KEY (`calendar_event_id`) REFERENCES `hrms_org_calendar_events` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rule_audit_changed_by` FOREIGN KEY (`changed_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rule_audit_profile` FOREIGN KEY (`employee_profile_id`) REFERENCES `hrms_employee_attendance_profiles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rule_audit_rule` FOREIGN KEY (`rule_id`) REFERENCES `hrms_org_rules` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rule_audit_rule_set` FOREIGN KEY (`rule_set_id`) REFERENCES `hrms_org_rule_sets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_org_rule_sets`
--

DROP TABLE IF EXISTS `hrms_org_rule_sets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_org_rule_sets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `rule_set_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `rule_set_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope_type` enum('company','branch','department','designation','employee') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'company',
  `priority` int NOT NULL DEFAULT '10' COMMENT 'Higher number wins when multiple rules match. Company=10, Branch=30, Department=50, Designation=70, Employee=100.',
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `status` enum('draft','active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_org_rule_sets_brand_code` (`brand_id`,`rule_set_code`),
  KEY `idx_hrms_org_rule_sets_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_org_rule_sets_scope` (`brand_id`,`scope_type`,`status`),
  KEY `idx_hrms_org_rule_sets_effective` (`brand_id`,`effective_from`,`effective_to`),
  KEY `idx_hrms_org_rule_sets_branch` (`branch_id`),
  KEY `idx_hrms_org_rule_sets_department` (`department_id`),
  KEY `idx_hrms_org_rule_sets_designation` (`designation_id`),
  KEY `idx_hrms_org_rule_sets_user` (`user_id`),
  KEY `fk_hrms_org_rule_sets_created_by` (`created_by_user_id`),
  KEY `fk_hrms_org_rule_sets_updated_by` (`updated_by_user_id`),
  CONSTRAINT `fk_hrms_org_rule_sets_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rule_sets_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rule_sets_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rule_sets_department` FOREIGN KEY (`department_id`) REFERENCES `hrms_departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rule_sets_designation` FOREIGN KEY (`designation_id`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rule_sets_updated_by` FOREIGN KEY (`updated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rule_sets_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_org_rules`
--

DROP TABLE IF EXISTS `hrms_org_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_org_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `rule_set_id` bigint unsigned NOT NULL,
  `rule_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'company_policy, shift_policy, attendance_policy, late_penalty, half_day_policy, absent_policy, overtime_policy, leave_cl_policy, weekly_off_policy, payroll_policy, approval_policy, attendance_mode_policy',
  `rule_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `rule_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `config_json` json NOT NULL,
  `status` enum('draft','active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_org_rules_brand_set_type_code` (`brand_id`,`rule_set_id`,`rule_type`,`rule_code`),
  KEY `idx_hrms_org_rules_brand_type_status` (`brand_id`,`rule_type`,`status`),
  KEY `idx_hrms_org_rules_rule_set` (`rule_set_id`),
  KEY `fk_hrms_org_rules_created_by` (`created_by_user_id`),
  KEY `fk_hrms_org_rules_updated_by` (`updated_by_user_id`),
  KEY `idx_hrms_org_rules_payroll_lookup` (`brand_id`,`rule_type`,`status`,`rule_set_id`),
  CONSTRAINT `fk_hrms_org_rules_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rules_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rules_rule_set` FOREIGN KEY (`rule_set_id`) REFERENCES `hrms_org_rule_sets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_rules_updated_by` FOREIGN KEY (`updated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_org_units`
--

DROP TABLE IF EXISTS `hrms_org_units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_org_units` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `unit_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'department',
  `code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `legacy_department_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `head_employee_id` bigint unsigned DEFAULT NULL,
  `status` enum('active','inactive','planned') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `sort_order` int NOT NULL DEFAULT '0',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_org_units_brand_code` (`brand_id`,`code`),
  UNIQUE KEY `uq_hrms_org_units_brand_legacy_dept` (`brand_id`,`legacy_department_id`),
  KEY `idx_hrms_org_units_brand` (`brand_id`),
  KEY `idx_hrms_org_units_parent` (`parent_id`),
  KEY `idx_hrms_org_units_type` (`unit_type`),
  KEY `idx_hrms_org_units_status` (`status`),
  KEY `idx_hrms_org_units_branch` (`branch_id`),
  KEY `idx_hrms_org_units_head` (`head_employee_id`),
  KEY `fk_hrms_org_units_legacy_dept` (`legacy_department_id`),
  CONSTRAINT `fk_hrms_org_units_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_units_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_units_head` FOREIGN KEY (`head_employee_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_units_legacy_dept` FOREIGN KEY (`legacy_department_id`) REFERENCES `hrms_departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_org_units_parent` FOREIGN KEY (`parent_id`) REFERENCES `hrms_org_units` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_payroll_adjustments`
--

DROP TABLE IF EXISTS `hrms_payroll_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_payroll_adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `payroll_month` date NOT NULL,
  `adjustment_type` enum('addition','deduction','bonus','reward','reimbursement','penalty') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `adjustment_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `source_module` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_record_id` bigint unsigned DEFAULT NULL,
  `status` enum('draft','active','applied','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `applied_payroll_run_id` bigint unsigned DEFAULT NULL,
  `applied_payroll_run_item_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_payroll_adjustments_month` (`brand_id`,`payroll_month`),
  KEY `idx_hrms_payroll_adjustments_user` (`brand_id`,`user_id`,`payroll_month`),
  KEY `idx_hrms_payroll_adjustments_scope` (`brand_id`,`branch_id`,`department_id`,`designation_id`),
  KEY `idx_hrms_payroll_adjustments_status` (`brand_id`,`status`),
  KEY `idx_hrms_payroll_adjustments_applied_run` (`applied_payroll_run_id`,`applied_payroll_run_item_id`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_payroll_audit_logs`
--

DROP TABLE IF EXISTS `hrms_payroll_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_payroll_audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `payroll_run_id` bigint unsigned DEFAULT NULL,
  `payroll_run_item_id` bigint unsigned DEFAULT NULL,
  `payslip_id` bigint unsigned DEFAULT NULL,
  `erp_export_id` bigint unsigned DEFAULT NULL,
  `action_type` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `old_data_json` json DEFAULT NULL,
  `new_data_json` json DEFAULT NULL,
  `changed_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_payroll_audit_brand` (`brand_id`,`created_at`),
  KEY `idx_hrms_payroll_audit_run` (`payroll_run_id`),
  KEY `idx_hrms_payroll_audit_action` (`action_type`),
  KEY `fk_hrms_payroll_audit_item` (`payroll_run_item_id`),
  KEY `fk_hrms_payroll_audit_payslip` (`payslip_id`),
  KEY `fk_hrms_payroll_audit_erp` (`erp_export_id`),
  KEY `fk_hrms_payroll_audit_changed_by` (`changed_by_user_id`),
  CONSTRAINT `fk_hrms_payroll_audit_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_audit_changed_by` FOREIGN KEY (`changed_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_audit_erp` FOREIGN KEY (`erp_export_id`) REFERENCES `hrms_payroll_erp_exports` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_audit_item` FOREIGN KEY (`payroll_run_item_id`) REFERENCES `hrms_payroll_run_items` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_audit_payslip` FOREIGN KEY (`payslip_id`) REFERENCES `hrms_payslips` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_audit_run` FOREIGN KEY (`payroll_run_id`) REFERENCES `hrms_payroll_runs` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_payroll_erp_export_items`
--

DROP TABLE IF EXISTS `hrms_payroll_erp_export_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_payroll_erp_export_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `erp_export_id` bigint unsigned NOT NULL,
  `payroll_run_id` bigint unsigned NOT NULL,
  `payroll_run_item_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `employee_code_snapshot` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employee_name_snapshot` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `net_payable` decimal(12,2) NOT NULL DEFAULT '0.00',
  `erp_final_net_payable` decimal(12,2) DEFAULT NULL,
  `status` enum('queued','sent','accepted','processing','paid','failed','skipped','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `erp_reference_no` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `erp_payment_reference_no` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `erp_paid_at` datetime DEFAULT NULL,
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `response_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_erp_export_item` (`erp_export_id`,`payroll_run_item_id`),
  KEY `idx_hrms_erp_export_item_status` (`brand_id`,`status`),
  KEY `fk_hrms_erp_export_item_run` (`payroll_run_id`),
  KEY `fk_hrms_erp_export_item_run_item` (`payroll_run_item_id`),
  KEY `fk_hrms_erp_export_item_user` (`user_id`),
  KEY `idx_hrms_erp_export_item_paid_at` (`brand_id`,`erp_paid_at`),
  KEY `idx_hrms_erp_export_item_payment_ref` (`erp_payment_reference_no`),
  CONSTRAINT `fk_hrms_erp_export_item_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_erp_export_item_export` FOREIGN KEY (`erp_export_id`) REFERENCES `hrms_payroll_erp_exports` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_erp_export_item_run` FOREIGN KEY (`payroll_run_id`) REFERENCES `hrms_payroll_runs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_erp_export_item_run_item` FOREIGN KEY (`payroll_run_item_id`) REFERENCES `hrms_payroll_run_items` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_erp_export_item_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_payroll_erp_exports`
--

DROP TABLE IF EXISTS `hrms_payroll_erp_exports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_payroll_erp_exports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `payroll_run_id` bigint unsigned NOT NULL,
  `export_code` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `export_type` enum('json','csv','api') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'json',
  `erp_system` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'main_erp',
  `status` enum('draft','queued','sent','accepted','processing','partially_paid','paid','failed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `payload_json` json DEFAULT NULL,
  `response_json` json DEFAULT NULL,
  `erp_reference_no` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `error_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `retry_count` int unsigned NOT NULL DEFAULT '0',
  `sent_by_user_id` bigint unsigned DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_erp_export_code` (`brand_id`,`export_code`),
  KEY `idx_hrms_erp_export_run` (`payroll_run_id`),
  KEY `idx_hrms_erp_export_status` (`brand_id`,`status`),
  KEY `fk_hrms_erp_export_sent_by` (`sent_by_user_id`),
  CONSTRAINT `fk_hrms_erp_export_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_erp_export_run` FOREIGN KEY (`payroll_run_id`) REFERENCES `hrms_payroll_runs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_erp_export_sent_by` FOREIGN KEY (`sent_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_payroll_finance_exports`
--

DROP TABLE IF EXISTS `hrms_payroll_finance_exports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_payroll_finance_exports` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int unsigned NOT NULL,
  `payroll_run_id` int unsigned NOT NULL,
  `payroll_run_no` varchar(120) DEFAULT NULL,
  `request_no` varchar(120) NOT NULL,
  `config_snapshot_id` varchar(120) DEFAULT NULL,
  `finance_request_id` int unsigned DEFAULT NULL,
  `finance_request_no` varchar(120) DEFAULT NULL,
  `callback_reference` varchar(120) DEFAULT NULL,
  `finance_status` varchar(40) NOT NULL DEFAULT 'pending',
  `payment_status` varchar(40) NOT NULL DEFAULT 'pending',
  `payload_json` longtext,
  `response_json` longtext,
  `callback_json` longtext,
  `sent_by_user_id` int unsigned DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `failed_at` datetime DEFAULT NULL,
  `error_message` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_fin_payroll_run` (`brand_id`,`payroll_run_id`),
  UNIQUE KEY `uq_hrms_fin_request_no` (`brand_id`,`request_no`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_payroll_run_item_components`
--

DROP TABLE IF EXISTS `hrms_payroll_run_item_components`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_payroll_run_item_components` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `payroll_run_id` bigint unsigned NOT NULL,
  `payroll_run_item_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `component_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `component_name` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `component_type` enum('earning','deduction','employer_contribution','reimbursement','information') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `is_statutory` tinyint(1) NOT NULL DEFAULT '0',
  `is_employer_side` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int unsigned NOT NULL DEFAULT '100',
  `calculation_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_payroll_comp_item_key` (`payroll_run_item_id`,`component_key`),
  KEY `idx_hrms_payroll_comp_run` (`payroll_run_id`),
  KEY `idx_hrms_payroll_comp_type` (`component_type`),
  KEY `fk_hrms_payroll_comp_brand` (`brand_id`),
  KEY `fk_hrms_payroll_comp_user` (`user_id`),
  CONSTRAINT `fk_hrms_payroll_comp_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_comp_item` FOREIGN KEY (`payroll_run_item_id`) REFERENCES `hrms_payroll_run_items` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_comp_run` FOREIGN KEY (`payroll_run_id`) REFERENCES `hrms_payroll_runs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_comp_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=929 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_payroll_run_items`
--

DROP TABLE IF EXISTS `hrms_payroll_run_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_payroll_run_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `payroll_run_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `salary_structure_id` bigint unsigned DEFAULT NULL,
  `employee_code_snapshot` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employee_name_snapshot` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `attendance_month` date NOT NULL,
  `working_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `present_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `late_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `absent_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `leave_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `week_off_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `holiday_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `half_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `payable_days` decimal(7,2) NOT NULL DEFAULT '0.00',
  `total_late_minutes` int unsigned NOT NULL DEFAULT '0',
  `total_overtime_minutes` int unsigned NOT NULL DEFAULT '0',
  `monthly_gross` decimal(12,2) NOT NULL DEFAULT '0.00',
  `basic_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `gross_earnings` decimal(12,2) NOT NULL DEFAULT '0.00',
  `employee_deduction_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `employer_contribution_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `bonus_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `overtime_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `lop_deduction` decimal(12,2) NOT NULL DEFAULT '0.00',
  `late_deduction` decimal(12,2) NOT NULL DEFAULT '0.00',
  `employee_pf_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `employer_pf_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `employee_esi_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `employer_esi_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `professional_tax_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tds_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `net_payable` decimal(12,2) NOT NULL DEFAULT '0.00',
  `hrms_payable_input` decimal(12,2) NOT NULL DEFAULT '0.00',
  `erp_final_net_payable` decimal(12,2) DEFAULT NULL,
  `erp_statutory_deduction_total` decimal(12,2) DEFAULT NULL,
  `erp_tax_deduction_total` decimal(12,2) DEFAULT NULL,
  `calculation_json` json DEFAULT NULL,
  `status` enum('draft','calculated','approved','locked','excluded','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `payment_status` enum('not_started','queued','sent','processing','paid','failed','skipped','on_hold') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_started',
  `erp_status` enum('not_sent','queued','sent','accepted','processing','paid','failed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_sent',
  `erp_reference_no` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `erp_payment_reference_no` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `erp_paid_at` datetime DEFAULT NULL,
  `erp_response_json` json DEFAULT NULL,
  `failure_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `payroll_bank_account_id` bigint unsigned DEFAULT NULL,
  `payment_mode` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bank_transfer',
  `beneficiary_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_branch_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ifsc_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_account_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `account_number_masked` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `account_number_last4` char(4) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_verification_status` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `bank_snapshot_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_payroll_item_run_user` (`payroll_run_id`,`user_id`),
  KEY `idx_hrms_payroll_item_brand` (`brand_id`),
  KEY `idx_hrms_payroll_item_user` (`user_id`),
  KEY `idx_hrms_payroll_item_payment_status` (`payment_status`),
  KEY `idx_hrms_payroll_item_erp_status` (`erp_status`),
  KEY `fk_hrms_payroll_item_salary_structure` (`salary_structure_id`),
  KEY `fk_hrms_payroll_item_branch` (`branch_id`),
  KEY `fk_hrms_payroll_item_department` (`department_id`),
  KEY `fk_hrms_payroll_item_designation` (`designation_id`),
  KEY `idx_hrms_payroll_item_erp_payment_ref` (`erp_payment_reference_no`),
  KEY `idx_hrms_payroll_item_erp_paid_at` (`brand_id`,`erp_paid_at`),
  CONSTRAINT `fk_hrms_payroll_item_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_item_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_item_department` FOREIGN KEY (`department_id`) REFERENCES `hrms_departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_item_designation` FOREIGN KEY (`designation_id`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_item_run` FOREIGN KEY (`payroll_run_id`) REFERENCES `hrms_payroll_runs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_item_salary_structure` FOREIGN KEY (`salary_structure_id`) REFERENCES `hrms_employee_salary_structures` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_item_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=137 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_payroll_runs`
--

DROP TABLE IF EXISTS `hrms_payroll_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_payroll_runs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `rule_set_id` bigint unsigned DEFAULT NULL,
  `payroll_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payroll_month` date NOT NULL,
  `cycle_start_date` date NOT NULL,
  `cycle_end_date` date NOT NULL,
  `processing_date` date DEFAULT NULL,
  `salary_date` date DEFAULT NULL,
  `status` enum('draft','calculated','pending_approval','approved','locked','sent_to_erp','erp_processing','erp_confirmed','partially_paid','paid','failed','cancelled','reopened') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `approval_status` enum('not_required','pending','approved','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_required',
  `erp_status` enum('not_sent','queued','sent','accepted','processing','partially_paid','paid','failed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_sent',
  `payment_status` enum('pending','processing','paid','partially_paid','failed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `total_employees` int unsigned NOT NULL DEFAULT '0',
  `gross_total` decimal(14,2) NOT NULL DEFAULT '0.00',
  `earning_total` decimal(14,2) NOT NULL DEFAULT '0.00',
  `deduction_total` decimal(14,2) NOT NULL DEFAULT '0.00',
  `employer_contribution_total` decimal(14,2) NOT NULL DEFAULT '0.00',
  `bonus_total` decimal(14,2) NOT NULL DEFAULT '0.00',
  `overtime_total` decimal(14,2) NOT NULL DEFAULT '0.00',
  `net_payable_total` decimal(14,2) NOT NULL DEFAULT '0.00',
  `calculation_snapshot_json` json DEFAULT NULL,
  `rules_snapshot_json` json DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `calculated_by_user_id` bigint unsigned DEFAULT NULL,
  `calculated_at` datetime DEFAULT NULL,
  `approved_by_user_id` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `locked_by_user_id` bigint unsigned DEFAULT NULL,
  `locked_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `finance_request_id` bigint unsigned DEFAULT NULL,
  `finance_request_no` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `finance_integration_request_id` bigint unsigned DEFAULT NULL,
  `finance_callback_reference` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_credit_total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `bank_verified_count` int unsigned NOT NULL DEFAULT '0',
  `bank_missing_count` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_payroll_runs_brand_month` (`brand_id`,`payroll_month`),
  UNIQUE KEY `uq_hrms_payroll_runs_code` (`brand_id`,`payroll_code`),
  KEY `idx_hrms_payroll_runs_status` (`brand_id`,`status`),
  KEY `idx_hrms_payroll_runs_erp` (`brand_id`,`erp_status`),
  KEY `idx_hrms_payroll_runs_dates` (`brand_id`,`processing_date`,`salary_date`),
  KEY `fk_hrms_payroll_runs_rule_set` (`rule_set_id`),
  KEY `fk_hrms_payroll_runs_created_by` (`created_by_user_id`),
  KEY `fk_hrms_payroll_runs_calculated_by` (`calculated_by_user_id`),
  KEY `fk_hrms_payroll_runs_approved_by` (`approved_by_user_id`),
  KEY `fk_hrms_payroll_runs_locked_by` (`locked_by_user_id`),
  KEY `idx_hrms_payroll_runs_approval` (`brand_id`,`approval_status`),
  CONSTRAINT `fk_hrms_payroll_runs_approved_by` FOREIGN KEY (`approved_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_runs_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_runs_calculated_by` FOREIGN KEY (`calculated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_runs_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_runs_locked_by` FOREIGN KEY (`locked_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_runs_rule_set` FOREIGN KEY (`rule_set_id`) REFERENCES `hrms_org_rule_sets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_payroll_statutory_settings`
--

DROP TABLE IF EXISTS `hrms_payroll_statutory_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_payroll_statutory_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `setting_name` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `pf_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `pf_employee_percent` decimal(7,2) NOT NULL DEFAULT '12.00',
  `pf_employer_percent` decimal(7,2) NOT NULL DEFAULT '12.00',
  `pf_base` enum('basic','basic_da','gross','custom') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'basic',
  `pf_ceiling_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `pf_ceiling_amount` decimal(12,2) NOT NULL DEFAULT '15000.00',
  `esi_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `esi_employee_percent` decimal(7,2) NOT NULL DEFAULT '0.75',
  `esi_employer_percent` decimal(7,2) NOT NULL DEFAULT '3.25',
  `esi_base` enum('gross','esi_wage','custom') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gross',
  `esi_wage_limit` decimal(12,2) NOT NULL DEFAULT '21000.00',
  `professional_tax_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `tds_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `config_json` json DEFAULT NULL,
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_payroll_stat_brand_name_effective` (`brand_id`,`setting_name`,`effective_from`),
  KEY `idx_hrms_payroll_stat_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_payroll_stat_effective` (`brand_id`,`effective_from`,`effective_to`),
  KEY `fk_hrms_payroll_stat_created_by` (`created_by_user_id`),
  KEY `fk_hrms_payroll_stat_updated_by` (`updated_by_user_id`),
  CONSTRAINT `fk_hrms_payroll_stat_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_stat_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payroll_stat_updated_by` FOREIGN KEY (`updated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_payslips`
--

DROP TABLE IF EXISTS `hrms_payslips`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_payslips` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `payroll_run_id` bigint unsigned NOT NULL,
  `payroll_run_item_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `payslip_number` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payslip_month` date NOT NULL,
  `html_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `pdf_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','generated','released','void') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `generated_by_user_id` bigint unsigned DEFAULT NULL,
  `generated_at` datetime DEFAULT NULL,
  `released_by_user_id` bigint unsigned DEFAULT NULL,
  `released_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_payslip_number` (`brand_id`,`payslip_number`),
  UNIQUE KEY `uq_hrms_payslip_run_item` (`payroll_run_item_id`),
  KEY `idx_hrms_payslip_user_month` (`user_id`,`payslip_month`),
  KEY `idx_hrms_payslip_status` (`brand_id`,`status`),
  KEY `fk_hrms_payslip_run` (`payroll_run_id`),
  KEY `fk_hrms_payslip_generated_by` (`generated_by_user_id`),
  KEY `fk_hrms_payslip_released_by` (`released_by_user_id`),
  CONSTRAINT `fk_hrms_payslip_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payslip_generated_by` FOREIGN KEY (`generated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payslip_item` FOREIGN KEY (`payroll_run_item_id`) REFERENCES `hrms_payroll_run_items` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payslip_released_by` FOREIGN KEY (`released_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payslip_run` FOREIGN KEY (`payroll_run_id`) REFERENCES `hrms_payroll_runs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_payslip_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=68 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_performance_rules`
--

DROP TABLE IF EXISTS `hrms_performance_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_performance_rules` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int unsigned NOT NULL,
  `work_weight` decimal(5,4) NOT NULL DEFAULT '0.6000',
  `attendance_weight` decimal(5,4) NOT NULL DEFAULT '0.4000',
  `intern_conversion_min_combined` decimal(5,2) NOT NULL DEFAULT '70.00',
  `probation_confirm_min_combined` decimal(5,2) NOT NULL DEFAULT '65.00',
  `probation_extend_below` decimal(5,2) NOT NULL DEFAULT '55.00',
  `promotion_min_combined` decimal(5,2) NOT NULL DEFAULT '80.00',
  `probation_due_days` int unsigned NOT NULL DEFAULT '14',
  `intern_min_months` int unsigned NOT NULL DEFAULT '3',
  `default_appraisal_period_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'monthly',
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_performance_rules_brand` (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_permission_audit_logs`
--

DROP TABLE IF EXISTS `hrms_permission_audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_permission_audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `actor_user_id` bigint unsigned DEFAULT NULL,
  `target_user_id` bigint unsigned DEFAULT NULL,
  `target_role_id` bigint unsigned DEFAULT NULL,
  `permission_id` bigint unsigned DEFAULT NULL,
  `entity_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'permission',
  `action_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `new_value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `note` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_perm_audit_brand_time` (`brand_id`,`created_at`),
  KEY `idx_hrms_perm_audit_actor` (`actor_user_id`),
  KEY `idx_hrms_perm_audit_target_user` (`target_user_id`),
  KEY `idx_hrms_perm_audit_target_role` (`target_role_id`),
  KEY `idx_hrms_perm_audit_action` (`action_key`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_permissions`
--

DROP TABLE IF EXISTS `hrms_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `permission_key` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `permission_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `module_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_permissions_key` (`permission_key`),
  KEY `idx_hrms_permissions_module` (`module_key`),
  KEY `idx_hrms_permissions_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=169 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_position_bootstrap_reviews`
--

DROP TABLE IF EXISTS `hrms_position_bootstrap_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_position_bootstrap_reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `classification` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `employee_id` bigint unsigned DEFAULT NULL,
  `position_id` bigint unsigned DEFAULT NULL,
  `seat_id` bigint unsigned DEFAULT NULL,
  `assignment_id` bigint unsigned DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci,
  `payload_json` json DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_pbr_brand` (`brand_id`),
  KEY `idx_hrms_pbr_class` (`classification`),
  KEY `idx_hrms_pbr_source` (`source_type`,`source_id`)
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_position_seats`
--

DROP TABLE IF EXISTS `hrms_position_seats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_position_seats` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `position_id` bigint unsigned NOT NULL,
  `seat_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `control_status` enum('active','frozen','future','abolished') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_position_seats_brand_code` (`brand_id`,`seat_code`),
  KEY `idx_hrms_position_seats_brand` (`brand_id`),
  KEY `idx_hrms_position_seats_position` (`position_id`),
  KEY `idx_hrms_position_seats_status` (`control_status`),
  CONSTRAINT `fk_hrms_position_seats_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_position_seats_position` FOREIGN KEY (`position_id`) REFERENCES `hrms_positions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=176 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_positions`
--

DROP TABLE IF EXISTS `hrms_positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_positions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `org_unit_id` bigint unsigned NOT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `position_code` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `reports_to_position_id` bigint unsigned DEFAULT NULL,
  `employment_type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level_name` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pay_grade` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_headcount` int unsigned NOT NULL DEFAULT '0',
  `minimum_headcount` int unsigned DEFAULT NULL,
  `status` enum('active','frozen','inactive','abolished') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_positions_brand_code` (`brand_id`,`position_code`),
  KEY `idx_hrms_positions_brand` (`brand_id`),
  KEY `idx_hrms_positions_org_unit` (`org_unit_id`),
  KEY `idx_hrms_positions_designation` (`designation_id`),
  KEY `idx_hrms_positions_branch` (`branch_id`),
  KEY `idx_hrms_positions_reports_to` (`reports_to_position_id`),
  KEY `idx_hrms_positions_status` (`status`),
  CONSTRAINT `fk_hrms_positions_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_positions_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_positions_designation` FOREIGN KEY (`designation_id`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_positions_org_unit` FOREIGN KEY (`org_unit_id`) REFERENCES `hrms_org_units` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_positions_reports_to` FOREIGN KEY (`reports_to_position_id`) REFERENCES `hrms_positions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_public_form_email_invites`
--

DROP TABLE IF EXISTS `hrms_public_form_email_invites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_public_form_email_invites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `form_link_id` bigint unsigned NOT NULL,
  `submission_id` bigint unsigned DEFAULT NULL,
  `candidate_id` bigint unsigned DEFAULT NULL,
  `job_id` bigint unsigned DEFAULT NULL,
  `reference_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `recipient_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recipient_email` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient_mobile` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `from_email` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reply_to_email` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_subject` varchar(220) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_body_html` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `public_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mail_status` enum('pending','queued','sent','failed','reminded','submitted','expired','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `mail_error` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `transport_source` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `smtp_debug` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `last_send_message` varchar(600) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_debug_at` datetime DEFAULT NULL,
  `send_attempts` int unsigned NOT NULL DEFAULT '0',
  `sent_at` datetime DEFAULT NULL,
  `opened_at` datetime DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_pf_invites_brand_status` (`brand_id`,`mail_status`),
  KEY `idx_hrms_pf_invites_form_link` (`form_link_id`),
  KEY `idx_hrms_pf_invites_submission` (`submission_id`),
  KEY `idx_hrms_pf_invites_job` (`job_id`),
  KEY `idx_hrms_pf_invites_email` (`recipient_email`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_public_form_links`
--

DROP TABLE IF EXISTS `hrms_public_form_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_public_form_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `form_type` enum('candidate_application','employee_intake','employee_profile_sync','onboarding_details','exit_details') COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `form_title` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `form_description` text COLLATE utf8mb4_unicode_ci,
  `form_schema_json` json DEFAULT NULL,
  `is_reusable` tinyint(1) NOT NULL DEFAULT '1',
  `max_submissions` int unsigned DEFAULT NULL,
  `token` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','submitted','expired','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `expires_at` datetime DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_public_form_token` (`token`),
  KEY `idx_hrms_public_form_brand_type` (`brand_id`,`form_type`),
  KEY `idx_hrms_public_form_reference` (`reference_type`,`reference_id`),
  KEY `idx_hrms_public_form_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_public_form_submissions`
--

DROP TABLE IF EXISTS `hrms_public_form_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_public_form_submissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `form_link_id` bigint unsigned NOT NULL,
  `form_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `source_link_id` bigint unsigned DEFAULT NULL,
  `source_channel` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_campaign` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `landing_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `factor_user_id` bigint unsigned DEFAULT NULL,
  `erp_user_id` bigint unsigned DEFAULT NULL,
  `employee_id` bigint unsigned DEFAULT NULL,
  `efactor_check_status` enum('not_checked','existing_found','registration_required','registration_pending','registered','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_checked',
  `conversion_status` enum('submitted','ready_to_convert','converted','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `converted_by_user_id` bigint unsigned DEFAULT NULL,
  `converted_at` datetime DEFAULT NULL,
  `submitted_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `submitted_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `submitted_mobile` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `submission_json` json NOT NULL,
  `status` enum('submitted','under_review','approved','rejected','converted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_public_submission_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_public_submission_form_link` (`form_link_id`),
  KEY `idx_hrms_public_submission_email_mobile` (`submitted_email`,`submitted_mobile`),
  KEY `idx_hrms_public_submission_reference` (`reference_type`,`reference_id`),
  KEY `idx_hrms_pfs_conversion` (`brand_id`,`form_type`,`conversion_status`),
  KEY `idx_hrms_pfs_factor_user` (`brand_id`,`factor_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_applications`
--

DROP TABLE IF EXISTS `hrms_recruitment_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `job_id` bigint unsigned NOT NULL,
  `candidate_id` bigint unsigned NOT NULL,
  `application_status` enum('applied','screening','shortlisted','assessment','interview_scheduled','interview_completed','final_review','selected','rejected','on_hold','offered','offer_accepted','onboarding','hired','withdrawn') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'applied',
  `inbox_status` enum('new','accepted','held','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `source_channel` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_link_id` bigint unsigned DEFAULT NULL,
  `source_campaign` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `resume_document_id` bigint unsigned DEFAULT NULL,
  `assigned_recruiter_user_id` bigint unsigned DEFAULT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `stage_changed_at` datetime DEFAULT NULL,
  `stage_changed_by_user_id` bigint unsigned DEFAULT NULL,
  `selected_at` datetime DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejection_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `hold_reason` text COLLATE utf8mb4_unicode_ci,
  `outcome_classification` enum('selected','strong_finalist','finalist','potential_fit','not_proceeding','none') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `disposition_reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_candidate_job` (`brand_id`,`job_id`,`candidate_id`),
  KEY `idx_hrms_application_brand_status` (`brand_id`,`application_status`),
  KEY `idx_hrms_application_job` (`job_id`),
  KEY `idx_hrms_application_candidate` (`candidate_id`),
  KEY `idx_hrms_application_inbox` (`brand_id`,`inbox_status`,`applied_at`),
  KEY `idx_hrms_application_stage_changed` (`brand_id`,`application_status`,`stage_changed_at`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_candidates`
--

DROP TABLE IF EXISTS `hrms_recruitment_candidates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_candidates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `first_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `display_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `current_company` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `current_designation` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_experience_years` decimal(5,2) DEFAULT NULL,
  `current_ctc` decimal(12,2) DEFAULT NULL,
  `expected_ctc` decimal(12,2) DEFAULT NULL,
  `notice_period_days` int unsigned DEFAULT NULL,
  `source` enum('public_form','manual','import','referral','walk_in','consultancy','other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `source_channel` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_link_id` bigint unsigned DEFAULT NULL,
  `source_campaign` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `candidate_status` enum('new','screening','shortlisted','interview','selected','offered','offer_accepted','onboarding','hired','rejected','withdrawn') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `candidate_lifecycle_status` enum('active','talent_pool','hired','withdrawn','do_not_reengage') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `talent_priority` enum('A','B','C','none','do_not_reengage') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `talent_pool_added_at` datetime DEFAULT NULL,
  `talent_pool_added_by_user_id` bigint unsigned DEFAULT NULL,
  `do_not_reengage_reason` text COLLATE utf8mb4_unicode_ci,
  `duplicate_of_candidate_id` bigint unsigned DEFAULT NULL,
  `duplicate_resolution_note` text COLLATE utf8mb4_unicode_ci,
  `is_former_employee` tinyint(1) NOT NULL DEFAULT '0',
  `matched_hrms_user_id` bigint unsigned DEFAULT NULL,
  `matched_exit_record_id` bigint unsigned DEFAULT NULL,
  `rehire_eligibility` enum('eligible','not_eligible','review_required','unknown') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unknown',
  `resume_document_id` bigint unsigned DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_candidates_brand_status` (`brand_id`,`candidate_status`),
  KEY `idx_hrms_candidates_email_mobile` (`email`,`mobile`),
  KEY `idx_hrms_candidates_former_employee` (`is_former_employee`),
  KEY `idx_hrms_candidates_matched_user` (`matched_hrms_user_id`),
  KEY `idx_hrms_candidates_rehire` (`rehire_eligibility`),
  KEY `idx_hrms_candidates_talent_priority` (`brand_id`,`talent_priority`),
  KEY `idx_hrms_candidates_lifecycle` (`brand_id`,`candidate_lifecycle_status`),
  KEY `idx_hrms_candidates_duplicate_of` (`brand_id`,`duplicate_of_candidate_id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_communication_templates`
--

DROP TABLE IF EXISTS `hrms_recruitment_communication_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_communication_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `template_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(240) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body_html` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_recruitment_comm` (`brand_id`,`event_key`,`status`,`is_default`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_handoffs`
--

DROP TABLE IF EXISTS `hrms_recruitment_handoffs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_handoffs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `offer_id` bigint unsigned NOT NULL,
  `application_id` bigint unsigned NOT NULL,
  `candidate_id` bigint unsigned NOT NULL,
  `job_id` bigint unsigned NOT NULL,
  `status` enum('pending','acknowledged','imported','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `joining_date` date DEFAULT NULL,
  `handoff_note` text COLLATE utf8mb4_unicode_ci,
  `acknowledged_by_user_id` bigint unsigned DEFAULT NULL,
  `acknowledged_at` datetime DEFAULT NULL,
  `downstream_reference_id` bigint unsigned DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_recruitment_handoff_offer` (`brand_id`,`offer_id`),
  KEY `idx_hrms_recruitment_handoff_status` (`brand_id`,`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_interview_kits`
--

DROP TABLE IF EXISTS `hrms_recruitment_interview_kits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_interview_kits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `kit_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `criteria_json` json NOT NULL,
  `status` enum('active','inactive','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_recruitment_interview_kit` (`brand_id`,`status`,`is_default`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_interview_panelists`
--

DROP TABLE IF EXISTS `hrms_recruitment_interview_panelists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_interview_panelists` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `interview_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `panel_role` enum('lead','member') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'member',
  `status` enum('assigned','submitted','declined','removed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'assigned',
  `assigned_by_user_id` bigint unsigned DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_interview_panelist` (`brand_id`,`interview_id`,`user_id`),
  KEY `idx_hrms_interview_panelist_user` (`brand_id`,`user_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_interview_scorecards`
--

DROP TABLE IF EXISTS `hrms_recruitment_interview_scorecards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_interview_scorecards` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `interview_id` bigint unsigned NOT NULL,
  `panelist_user_id` bigint unsigned NOT NULL,
  `overall_rating` decimal(4,2) NOT NULL,
  `recommendation` enum('strong_yes','yes','hold','no','strong_no') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hold',
  `strengths` text COLLATE utf8mb4_unicode_ci,
  `concerns` text COLLATE utf8mb4_unicode_ci,
  `comments` text COLLATE utf8mb4_unicode_ci,
  `competency_scores_json` json DEFAULT NULL,
  `status` enum('draft','submitted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `submitted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_interview_scorecard_panelist` (`brand_id`,`interview_id`,`panelist_user_id`),
  KEY `idx_hrms_interview_scorecard_interview` (`brand_id`,`interview_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_interviews`
--

DROP TABLE IF EXISTS `hrms_recruitment_interviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_interviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `application_id` bigint unsigned NOT NULL,
  `candidate_id` bigint unsigned NOT NULL,
  `job_id` bigint unsigned NOT NULL,
  `round_name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `round_order` int unsigned NOT NULL DEFAULT '1',
  `interview_at` datetime NOT NULL,
  `scorecard_due_at` datetime DEFAULT NULL,
  `interviewer_user_id` bigint unsigned DEFAULT NULL,
  `mode` enum('phone','online','offline') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'online',
  `meeting_link` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `location` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('scheduled','completed','cancelled','rescheduled','no_show') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `completed_at` datetime DEFAULT NULL,
  `cancel_reason` text COLLATE utf8mb4_unicode_ci,
  `rating` decimal(4,2) DEFAULT NULL,
  `feedback` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `result` enum('pending','selected','rejected','hold','next_round') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_interviews_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_interviews_application` (`application_id`),
  KEY `idx_hrms_interviews_candidate` (`candidate_id`),
  KEY `idx_hrms_interviews_job` (`job_id`),
  KEY `idx_hrms_interviews_interviewer` (`interviewer_user_id`),
  KEY `idx_hrms_interviews_at` (`interview_at`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_jobs`
--

DROP TABLE IF EXISTS `hrms_recruitment_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `hiring_request_id` bigint unsigned DEFAULT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `job_title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `job_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `openings` int unsigned NOT NULL DEFAULT '1',
  `hired_count` int unsigned NOT NULL DEFAULT '0',
  `employment_type` enum('full_time','part_time','contract','intern','consultant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `min_experience_years` decimal(5,2) DEFAULT NULL,
  `max_experience_years` decimal(5,2) DEFAULT NULL,
  `min_salary` decimal(12,2) DEFAULT NULL,
  `max_salary` decimal(12,2) DEFAULT NULL,
  `job_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `requirements` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_public` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('draft','open','paused','closed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `approved_by_user_id` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `hiring_manager_user_id` bigint unsigned DEFAULT NULL,
  `recruiter_user_id` bigint unsigned DEFAULT NULL,
  `target_hire_date` date DEFAULT NULL,
  `is_unplanned` tinyint(1) NOT NULL DEFAULT '0',
  `unplanned_reason` text COLLATE utf8mb4_unicode_ci,
  `material_change_note` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_recruitment_job_request` (`brand_id`,`hiring_request_id`),
  KEY `idx_hrms_recruitment_jobs_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_recruitment_jobs_hiring_request` (`hiring_request_id`),
  KEY `idx_hrms_recruitment_jobs_department` (`department_id`),
  KEY `idx_hrms_recruitment_jobs_public` (`is_public`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_offers`
--

DROP TABLE IF EXISTS `hrms_recruitment_offers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_offers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `application_id` bigint unsigned NOT NULL,
  `candidate_id` bigint unsigned NOT NULL,
  `job_id` bigint unsigned NOT NULL,
  `offered_branch_id` bigint unsigned DEFAULT NULL,
  `offered_department_id` bigint unsigned DEFAULT NULL,
  `offered_designation_id` bigint unsigned DEFAULT NULL,
  `offered_ctc` decimal(12,2) DEFAULT NULL,
  `joining_date` date DEFAULT NULL,
  `expires_on` date DEFAULT NULL,
  `employment_type` enum('full_time','part_time','contract','intern','consultant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `initial_employment_stage` enum('intern','trainee','probation','confirmed','contract_active') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'probation',
  `probation_months` int unsigned DEFAULT NULL,
  `contract_months` int unsigned DEFAULT NULL,
  `offer_status` enum('draft','sent','accepted','rejected','expired','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `approval_status` enum('not_requested','pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_requested',
  `approval_requested_by_user_id` bigint unsigned DEFAULT NULL,
  `approval_requested_at` datetime DEFAULT NULL,
  `approved_by_user_id` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `approval_reason` text COLLATE utf8mb4_unicode_ci,
  `offer_letter_document_id` bigint unsigned DEFAULT NULL,
  `offer_template_id` bigint unsigned DEFAULT NULL,
  `offer_letter_html` longtext COLLATE utf8mb4_unicode_ci,
  `offer_letter_generated_at` datetime DEFAULT NULL,
  `offer_sent_at` datetime DEFAULT NULL,
  `last_sent_to` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sent_by_user_id` bigint unsigned DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `accepted_at` datetime DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `response_reason` text COLLATE utf8mb4_unicode_ci,
  `direct_hire_override` tinyint(1) NOT NULL DEFAULT '0',
  `direct_hire_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_offers_brand_status` (`brand_id`,`offer_status`),
  KEY `idx_hrms_offers_application` (`application_id`),
  KEY `idx_hrms_offers_candidate` (`candidate_id`),
  KEY `idx_hrms_offers_job` (`job_id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_referral_links`
--

DROP TABLE IF EXISTS `hrms_recruitment_referral_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_referral_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `referrer_user_id` bigint unsigned NOT NULL,
  `referrer_employee_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `job_id` bigint unsigned DEFAULT NULL,
  `link_type` enum('careers','job') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'careers',
  `link_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(96) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive','expired') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `click_count` int unsigned NOT NULL DEFAULT '0',
  `conversion_count` int unsigned NOT NULL DEFAULT '0',
  `last_clicked_at` datetime DEFAULT NULL,
  `last_converted_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rec_referral_link_token` (`brand_id`,`token`),
  UNIQUE KEY `uq_rec_referral_link_owner_key` (`brand_id`,`referrer_user_id`,`link_key`),
  KEY `idx_rec_referral_link_referrer` (`brand_id`,`referrer_user_id`,`status`),
  KEY `idx_rec_referral_link_job` (`brand_id`,`job_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_referrals`
--

DROP TABLE IF EXISTS `hrms_recruitment_referrals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_referrals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `referral_link_id` bigint unsigned NOT NULL,
  `referrer_user_id` bigint unsigned NOT NULL,
  `referrer_employee_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `public_submission_id` bigint unsigned DEFAULT NULL,
  `candidate_id` bigint unsigned DEFAULT NULL,
  `application_id` bigint unsigned DEFAULT NULL,
  `job_id` bigint unsigned DEFAULT NULL,
  `candidate_name_snapshot` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `candidate_email_snapshot` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `candidate_mobile_snapshot` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referral_status` enum('application_received','in_process','offer_stage','hired','closed','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'application_received',
  `eligibility_status` enum('eligible','ineligible','review_required') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'review_required',
  `eligibility_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reward_status` enum('not_applicable','pending','eligible','paid','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_applicable',
  `referred_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `application_submitted_at` datetime DEFAULT NULL,
  `hired_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rec_referral_submission` (`brand_id`,`public_submission_id`),
  UNIQUE KEY `uq_rec_referral_application` (`brand_id`,`application_id`),
  KEY `idx_rec_referral_referrer` (`brand_id`,`referrer_user_id`,`created_at`),
  KEY `idx_rec_referral_candidate` (`brand_id`,`candidate_id`),
  KEY `idx_rec_referral_job` (`brand_id`,`job_id`),
  KEY `idx_rec_referral_status` (`brand_id`,`referral_status`,`eligibility_status`),
  KEY `idx_rec_referral_link` (`referral_link_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_selection_decisions`
--

DROP TABLE IF EXISTS `hrms_recruitment_selection_decisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_selection_decisions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `application_id` bigint unsigned NOT NULL,
  `candidate_id` bigint unsigned NOT NULL,
  `job_id` bigint unsigned NOT NULL,
  `decision_status` enum('pending','select','reject','hold') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `outcome_classification` enum('selected','strong_finalist','finalist','potential_fit','not_proceeding','none') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `decision_reason` text COLLATE utf8mb4_unicode_ci,
  `debrief_notes` text COLLATE utf8mb4_unicode_ci,
  `compensation_notes` text COLLATE utf8mb4_unicode_ci,
  `decided_by_user_id` bigint unsigned DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_selection_decision_application` (`brand_id`,`application_id`),
  KEY `idx_hrms_selection_decision_job` (`brand_id`,`job_id`,`decision_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_settings`
--

DROP TABLE IF EXISTS `hrms_recruitment_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `setting_group` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value_json` json DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_recruitment_setting` (`brand_id`,`setting_group`,`setting_key`),
  KEY `idx_hrms_recruitment_setting_group` (`brand_id`,`setting_group`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_sla_rules`
--

DROP TABLE IF EXISTS `hrms_recruitment_sla_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_sla_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `stage_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stage_label` varchar(140) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_hours` int unsigned NOT NULL DEFAULT '72',
  `warning_hours` int unsigned NOT NULL DEFAULT '48',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_recruitment_sla` (`brand_id`,`stage_key`),
  KEY `idx_hrms_recruitment_sla_status` (`brand_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_sources`
--

DROP TABLE IF EXISTS `hrms_recruitment_sources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_sources` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `source_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_label` varchar(140) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_type` enum('owned','job_board','referral','agency','social','direct','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_recruitment_source` (`brand_id`,`source_key`),
  KEY `idx_hrms_recruitment_source_status` (`brand_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_recruitment_workflow_templates`
--

DROP TABLE IF EXISTS `hrms_recruitment_workflow_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_recruitment_workflow_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `template_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `stages_json` json NOT NULL,
  `status` enum('active','inactive','archived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_recruitment_workflow` (`brand_id`,`status`,`is_default`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_request_notes`
--

DROP TABLE IF EXISTS `hrms_request_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_request_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `request_id` bigint unsigned NOT NULL,
  `brand_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `note_type` enum('system','employee','admin') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
  `note_text` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_request_notes_request` (`request_id`),
  KEY `idx_hrms_request_notes_brand` (`brand_id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_requests`
--

DROP TABLE IF EXISTS `hrms_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `request_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `request_code` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `from_date` date DEFAULT NULL,
  `to_date` date DEFAULT NULL,
  `request_payload` json DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `requested_by_user_id` bigint unsigned DEFAULT NULL,
  `assigned_to_type` enum('hr','admin','department_manager') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hr',
  `assigned_to_user_id` bigint unsigned DEFAULT NULL,
  `assigned_to_role_key` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `admin_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `linked_module` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `linked_record_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_requests_brand_status` (`brand_id`,`status`),
  KEY `idx_hrms_requests_user_status` (`user_id`,`status`),
  KEY `idx_hrms_requests_type_status` (`request_type`,`status`),
  KEY `idx_hrms_requests_created` (`created_at`),
  KEY `idx_hrms_requests_assigned_user` (`assigned_to_user_id`),
  KEY `idx_hrms_requests_assigned_role` (`assigned_to_role_key`),
  KEY `idx_hrms_requests_linked` (`brand_id`,`linked_module`,`linked_record_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_role_permissions`
--

DROP TABLE IF EXISTS `hrms_role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_role_permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint unsigned NOT NULL,
  `permission_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_role_permissions` (`role_id`,`permission_id`),
  KEY `idx_hrms_role_permissions_role_id` (`role_id`),
  KEY `idx_hrms_role_permissions_permission_id` (`permission_id`),
  CONSTRAINT `fk_hrms_role_permissions_permission` FOREIGN KEY (`permission_id`) REFERENCES `hrms_permissions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_role_permissions_role` FOREIGN KEY (`role_id`) REFERENCES `hrms_roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=665 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_roles`
--

DROP TABLE IF EXISTS `hrms_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `role_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_system` tinyint(1) NOT NULL DEFAULT '1',
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_roles_role_key` (`role_key`),
  KEY `idx_hrms_roles_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_salary_template_components`
--

DROP TABLE IF EXISTS `hrms_salary_template_components`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_salary_template_components` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `salary_template_id` bigint unsigned NOT NULL,
  `component_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `component_name` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `component_type` enum('earning','deduction','employer_contribution','reimbursement','information') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'earning',
  `calculation_type` enum('fixed','percentage','formula','manual') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fixed',
  `calculation_base` enum('gross','basic','basic_da','ctc','payable_days','custom') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gross',
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `percentage_value` decimal(9,4) NOT NULL DEFAULT '0.0000',
  `is_taxable` tinyint(1) NOT NULL DEFAULT '1',
  `affects_net_pay` tinyint(1) NOT NULL DEFAULT '1',
  `is_statutory` tinyint(1) NOT NULL DEFAULT '0',
  `is_employer_side` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int unsigned NOT NULL DEFAULT '100',
  `config_json` json DEFAULT NULL,
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_salary_tpl_comp_key` (`salary_template_id`,`component_key`),
  KEY `idx_hrms_salary_tpl_comp_brand` (`brand_id`),
  KEY `idx_hrms_salary_tpl_comp_type` (`component_type`,`status`),
  CONSTRAINT `fk_hrms_salary_tpl_comp_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_salary_tpl_comp_template` FOREIGN KEY (`salary_template_id`) REFERENCES `hrms_salary_templates` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_salary_templates`
--

DROP TABLE IF EXISTS `hrms_salary_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_salary_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `template_name` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `monthly_gross` decimal(12,2) NOT NULL DEFAULT '0.00',
  `currency_code` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_salary_templates_brand_code` (`brand_id`,`template_code`),
  KEY `idx_hrms_salary_templates_brand_status` (`brand_id`,`status`),
  KEY `fk_hrms_salary_templates_created_by` (`created_by_user_id`),
  KEY `fk_hrms_salary_templates_updated_by` (`updated_by_user_id`),
  CONSTRAINT `fk_hrms_salary_templates_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_salary_templates_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_salary_templates_updated_by` FOREIGN KEY (`updated_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_shifts`
--

DROP TABLE IF EXISTS `hrms_shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_shifts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `shift_name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `shift_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `grace_minutes` int unsigned NOT NULL DEFAULT '0',
  `half_day_after_minutes` int unsigned DEFAULT NULL,
  `absent_after_minutes` int unsigned DEFAULT NULL,
  `min_work_minutes` int unsigned NOT NULL DEFAULT '480',
  `is_overnight` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_shifts_brand_code` (`brand_id`,`shift_code`),
  KEY `idx_hrms_shifts_brand_id` (`brand_id`),
  KEY `idx_hrms_shifts_branch_id` (`branch_id`),
  KEY `idx_hrms_shifts_status` (`status`),
  CONSTRAINT `fk_hrms_shifts_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_shifts_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_talent_activity_timeline`
--

DROP TABLE IF EXISTS `hrms_talent_activity_timeline`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_talent_activity_timeline` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `entity_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned NOT NULL,
  `action_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `old_value` json DEFAULT NULL,
  `new_value` json DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_talent_timeline_entity` (`entity_type`,`entity_id`),
  KEY `idx_hrms_talent_timeline_brand_created` (`brand_id`,`created_at`),
  KEY `idx_hrms_talent_timeline_action` (`action_key`)
) ENGINE=InnoDB AUTO_INCREMENT=221 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_talent_email_logs`
--

DROP TABLE IF EXISTS `hrms_talent_email_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_talent_email_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `invite_id` bigint unsigned DEFAULT NULL,
  `reference_type` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `recipient_email` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_subject` varchar(220) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `send_status` enum('success','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'failed',
  `send_message` varchar(600) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `smtp_debug` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `context_json` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `from_email` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reply_to_email` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transport_source` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_brand_created` (`brand_id`,`created_at`),
  KEY `idx_invite_id` (`invite_id`),
  KEY `idx_recipient_email` (`recipient_email`),
  KEY `idx_reference` (`reference_type`,`reference_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_talent_job_source_clicks`
--

DROP TABLE IF EXISTS `hrms_talent_job_source_clicks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_talent_job_source_clicks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `source_link_id` bigint unsigned NOT NULL,
  `job_id` bigint unsigned NOT NULL,
  `source_channel` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hrms_talent_source_click_link` (`brand_id`,`source_link_id`),
  KEY `idx_hrms_talent_source_click_job` (`brand_id`,`job_id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_talent_job_source_links`
--

DROP TABLE IF EXISTS `hrms_talent_job_source_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_talent_job_source_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `job_id` bigint unsigned NOT NULL,
  `form_link_id` bigint unsigned DEFAULT NULL,
  `source_channel` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_label` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_token` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `campaign_name` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','paused','deleted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_talent_source_token` (`source_token`),
  UNIQUE KEY `uq_hrms_talent_job_channel` (`brand_id`,`job_id`,`source_channel`),
  KEY `idx_hrms_talent_job_source_job` (`brand_id`,`job_id`),
  KEY `idx_hrms_talent_job_source_form` (`brand_id`,`form_link_id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_user_permission_overrides`
--

DROP TABLE IF EXISTS `hrms_user_permission_overrides`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_user_permission_overrides` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `permission_id` bigint unsigned NOT NULL,
  `allowed` tinyint unsigned NOT NULL DEFAULT '1',
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_user_permission_override` (`brand_id`,`user_id`,`permission_id`),
  KEY `idx_hrms_user_permission_brand_user` (`brand_id`,`user_id`),
  KEY `idx_hrms_user_permission_permission` (`permission_id`),
  KEY `idx_hrms_user_permission_allowed` (`allowed`)
) ENGINE=InnoDB AUTO_INCREMENT=98 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_user_roles`
--

DROP TABLE IF EXISTS `hrms_user_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_user_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '1',
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_user_roles_scope` (`brand_id`,`branch_id`,`user_id`,`role_id`),
  KEY `idx_hrms_user_roles_brand_id` (`brand_id`),
  KEY `idx_hrms_user_roles_branch_id` (`branch_id`),
  KEY `idx_hrms_user_roles_user_id` (`user_id`),
  KEY `idx_hrms_user_roles_role_id` (`role_id`),
  KEY `idx_hrms_user_roles_status` (`status`),
  CONSTRAINT `fk_hrms_user_roles_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_user_roles_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `hrms_roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=238 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_user_settings`
--

DROP TABLE IF EXISTS `hrms_user_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_user_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `brand_id` bigint unsigned NOT NULL,
  `profile_photo_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_photo_original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_photo_mime_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_photo_size_bytes` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_user_settings_user_id` (`user_id`),
  KEY `idx_hrms_user_settings_brand_id` (`brand_id`),
  KEY `idx_hrms_user_settings_brand_user` (`brand_id`,`user_id`),
  CONSTRAINT `fk_hrms_user_settings_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_user_settings_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_user_shift_assignments`
--

DROP TABLE IF EXISTS `hrms_user_shift_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_user_shift_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `shift_id` bigint unsigned NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT '1',
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_user_shift_current` (`brand_id`,`user_id`,`is_current`),
  KEY `idx_hrms_user_shift_user_id` (`user_id`),
  KEY `idx_hrms_user_shift_shift_id` (`shift_id`),
  KEY `idx_hrms_user_shift_brand_id` (`brand_id`),
  KEY `fk_hrms_user_shift_branch` (`branch_id`),
  KEY `fk_hrms_user_shift_created_by` (`created_by_user_id`),
  CONSTRAINT `fk_hrms_user_shift_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_user_shift_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_user_shift_created_by` FOREIGN KEY (`created_by_user_id`) REFERENCES `hrms_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_user_shift_shift` FOREIGN KEY (`shift_id`) REFERENCES `hrms_shifts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_user_shift_user` FOREIGN KEY (`user_id`) REFERENCES `hrms_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_users`
--

DROP TABLE IF EXISTS `hrms_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `branch_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `external_user_id` bigint unsigned DEFAULT NULL,
  `factor_user_id` bigint unsigned DEFAULT NULL,
  `external_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employee_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `biometric_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `display_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `work_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `personal_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_type` enum('brand_admin','employee','contractor','system') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employee',
  `can_login` tinyint(1) NOT NULL DEFAULT '0',
  `joining_date` date DEFAULT NULL,
  `employment_type` enum('full_time','part_time','contract','intern','consultant') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `employment_stage` enum('onboarding','intern','trainee','probation','confirmed','contract_active','notice_period','exited') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'probation',
  `probation_start_date` date DEFAULT NULL,
  `probation_end_date` date DEFAULT NULL,
  `confirmation_date` date DEFAULT NULL,
  `contract_start_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `exit_date` date DEFAULT NULL,
  `recruited_from_candidate_id` bigint unsigned DEFAULT NULL,
  `current_employment_period_id` bigint unsigned DEFAULT NULL,
  `main_user_sync_status` enum('pending','synced','failed','duplicate') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `main_user_sync_error` text COLLATE utf8mb4_unicode_ci,
  `main_user_synced_at` datetime DEFAULT NULL,
  `factor_verified_at` datetime DEFAULT NULL,
  `status` enum('active','inactive','blocked','resigned') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_users_brand_employee_code` (`brand_id`,`employee_code`),
  UNIQUE KEY `uq_hrms_users_brand_external_user` (`brand_id`,`external_user_id`),
  UNIQUE KEY `uq_hrms_users_brand_biometric_code` (`brand_id`,`biometric_code`),
  KEY `idx_hrms_users_brand_id` (`brand_id`),
  KEY `idx_hrms_users_branch_id` (`branch_id`),
  KEY `idx_hrms_users_department_id` (`department_id`),
  KEY `idx_hrms_users_designation_id` (`designation_id`),
  KEY `idx_hrms_users_external_user_id` (`external_user_id`),
  KEY `idx_hrms_users_can_login` (`can_login`),
  KEY `idx_hrms_users_status` (`status`),
  KEY `idx_hrms_users_employment_stage` (`employment_stage`),
  KEY `idx_hrms_users_main_user_sync_status` (`main_user_sync_status`),
  KEY `idx_hrms_users_recruited_from_candidate_id` (`recruited_from_candidate_id`),
  KEY `idx_hrms_users_factor_user` (`brand_id`,`factor_user_id`),
  KEY `idx_hrms_users_external_user` (`brand_id`,`external_user_id`),
  KEY `idx_hrms_users_factor_user_id` (`factor_user_id`),
  CONSTRAINT `fk_hrms_users_branch` FOREIGN KEY (`branch_id`) REFERENCES `hrms_branches` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_users_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_users_department` FOREIGN KEY (`department_id`) REFERENCES `hrms_departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_users_designation` FOREIGN KEY (`designation_id`) REFERENCES `hrms_designations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=369 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Temporary view structure for view `hrms_v_attendance_corrections`
--

DROP TABLE IF EXISTS `hrms_v_attendance_corrections`;
/*!50001 DROP VIEW IF EXISTS `hrms_v_attendance_corrections`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `hrms_v_attendance_corrections` AS SELECT 
 1 AS `id`,
 1 AS `brand_id`,
 1 AS `branch_id`,
 1 AS `branch_name`,
 1 AS `user_id`,
 1 AS `employee_code`,
 1 AS `display_name`,
 1 AS `department_id`,
 1 AS `department_name`,
 1 AS `designation_id`,
 1 AS `designation_name`,
 1 AS `daily_attendance_id`,
 1 AS `attendance_date`,
 1 AS `correction_type`,
 1 AS `before_check_in_at`,
 1 AS `before_check_out_at`,
 1 AS `before_status`,
 1 AS `before_shift_id`,
 1 AS `before_shift_name`,
 1 AS `after_check_in_at`,
 1 AS `after_check_out_at`,
 1 AS `after_status`,
 1 AS `after_shift_id`,
 1 AS `after_shift_name`,
 1 AS `reason`,
 1 AS `employee_note`,
 1 AS `admin_note`,
 1 AS `status`,
 1 AS `requested_by_user_id`,
 1 AS `requested_by_name`,
 1 AS `reviewed_by_user_id`,
 1 AS `reviewed_by_name`,
 1 AS `reviewed_at`,
 1 AS `created_at`,
 1 AS `updated_at`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `hrms_v_daily_attendance`
--

DROP TABLE IF EXISTS `hrms_v_daily_attendance`;
/*!50001 DROP VIEW IF EXISTS `hrms_v_daily_attendance`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `hrms_v_daily_attendance` AS SELECT 
 1 AS `id`,
 1 AS `brand_id`,
 1 AS `branch_id`,
 1 AS `branch_name`,
 1 AS `user_id`,
 1 AS `employee_code`,
 1 AS `biometric_code`,
 1 AS `display_name`,
 1 AS `work_email`,
 1 AS `mobile`,
 1 AS `department_id`,
 1 AS `department_name`,
 1 AS `designation_id`,
 1 AS `designation_name`,
 1 AS `shift_id`,
 1 AS `shift_name`,
 1 AS `shift_code`,
 1 AS `attendance_location_id`,
 1 AS `location_name`,
 1 AS `attendance_date`,
 1 AS `scheduled_start_time`,
 1 AS `scheduled_end_time`,
 1 AS `check_in_at`,
 1 AS `check_out_at`,
 1 AS `check_in_display`,
 1 AS `check_out_display`,
 1 AS `work_minutes`,
 1 AS `late_minutes`,
 1 AS `early_leave_minutes`,
 1 AS `overtime_minutes`,
 1 AS `status`,
 1 AS `approval_status`,
 1 AS `source`,
 1 AS `is_manual`,
 1 AS `is_correction_applied`,
 1 AS `manual_reason`,
 1 AS `notes`,
 1 AS `created_at`,
 1 AS `updated_at`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `hrms_v_manual_attendance_items`
--

DROP TABLE IF EXISTS `hrms_v_manual_attendance_items`;
/*!50001 DROP VIEW IF EXISTS `hrms_v_manual_attendance_items`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `hrms_v_manual_attendance_items` AS SELECT 
 1 AS `id`,
 1 AS `batch_id`,
 1 AS `batch_code`,
 1 AS `entry_mode`,
 1 AS `batch_status`,
 1 AS `brand_id`,
 1 AS `branch_id`,
 1 AS `branch_name`,
 1 AS `user_id`,
 1 AS `employee_code`,
 1 AS `display_name`,
 1 AS `department_id`,
 1 AS `department_name`,
 1 AS `designation_id`,
 1 AS `designation_name`,
 1 AS `attendance_date`,
 1 AS `shift_id`,
 1 AS `shift_name`,
 1 AS `attendance_status`,
 1 AS `check_in_at`,
 1 AS `check_out_at`,
 1 AS `reason`,
 1 AS `import_row_number`,
 1 AS `validation_status`,
 1 AS `validation_message`,
 1 AS `daily_attendance_id`,
 1 AS `created_by_user_id`,
 1 AS `created_by_name`,
 1 AS `applied_at`,
 1 AS `created_at`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `hrms_v_monthly_attendance_summaries`
--

DROP TABLE IF EXISTS `hrms_v_monthly_attendance_summaries`;
/*!50001 DROP VIEW IF EXISTS `hrms_v_monthly_attendance_summaries`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `hrms_v_monthly_attendance_summaries` AS SELECT 
 1 AS `id`,
 1 AS `brand_id`,
 1 AS `branch_id`,
 1 AS `branch_name`,
 1 AS `user_id`,
 1 AS `employee_code`,
 1 AS `display_name`,
 1 AS `department_id`,
 1 AS `department_name`,
 1 AS `designation_id`,
 1 AS `designation_name`,
 1 AS `attendance_month`,
 1 AS `calendar_days`,
 1 AS `working_days`,
 1 AS `present_days`,
 1 AS `late_days`,
 1 AS `absent_days`,
 1 AS `leave_days`,
 1 AS `week_off_days`,
 1 AS `holiday_days`,
 1 AS `half_days`,
 1 AS `payable_days`,
 1 AS `total_work_minutes`,
 1 AS `total_late_minutes`,
 1 AS `total_overtime_minutes`,
 1 AS `attendance_percentage`,
 1 AS `status`,
 1 AS `calculated_by_user_id`,
 1 AS `calculated_by_name`,
 1 AS `calculated_at`,
 1 AS `locked_by_user_id`,
 1 AS `locked_by_name`,
 1 AS `locked_at`,
 1 AS `created_at`,
 1 AS `updated_at`*/;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `hrms_work_progress_snapshots`
--

DROP TABLE IF EXISTS `hrms_work_progress_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_work_progress_snapshots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `employee_code` varchar(50) DEFAULT NULL,
  `period_key` varchar(20) NOT NULL,
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `work_score` decimal(6,2) NOT NULL DEFAULT '0.00',
  `attendance_score` decimal(6,2) NOT NULL DEFAULT '0.00',
  `combined_score` decimal(6,2) NOT NULL DEFAULT '0.00',
  `tasks_assigned` int unsigned NOT NULL DEFAULT '0',
  `tasks_completed` int unsigned NOT NULL DEFAULT '0',
  `tasks_overdue` int unsigned NOT NULL DEFAULT '0',
  `tickets_assigned` int unsigned NOT NULL DEFAULT '0',
  `tickets_closed` int unsigned NOT NULL DEFAULT '0',
  `tickets_sla_breaches` int unsigned NOT NULL DEFAULT '0',
  `manager_rating` decimal(4,2) DEFAULT NULL,
  `quality_score` decimal(6,2) DEFAULT NULL,
  `source_code` varchar(50) NOT NULL DEFAULT 'work_hive_api',
  `external_employee_id` varchar(100) DEFAULT NULL,
  `payload_json` longtext,
  `synced_at` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wh_progress_brand_user_period` (`brand_id`,`user_id`,`period_key`),
  KEY `idx_wh_progress_brand_period` (`brand_id`,`period_key`),
  KEY `idx_wh_progress_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_work_sync_logs`
--

DROP TABLE IF EXISTS `hrms_work_sync_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_work_sync_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int unsigned NOT NULL,
  `period_key` varchar(20) NOT NULL,
  `source_code` varchar(50) NOT NULL DEFAULT 'work_hive_api',
  `api_action` varchar(80) NOT NULL,
  `employees_fetched` int unsigned NOT NULL DEFAULT '0',
  `snapshots_saved` int unsigned NOT NULL DEFAULT '0',
  `queue_created` int unsigned NOT NULL DEFAULT '0',
  `status` enum('success','partial','failed') NOT NULL DEFAULT 'success',
  `message` text,
  `payload_json` longtext,
  `synced_by_user_id` int unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_wh_sync_brand_date` (`brand_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_work_transition_queue`
--

DROP TABLE IF EXISTS `hrms_work_transition_queue`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_work_transition_queue` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `transition_type` enum('intern_to_fulltime','probation_confirm','probation_extend','promotion','appraisal_snapshot') NOT NULL,
  `status` enum('pending','approved','rejected','applied','cancelled') NOT NULL DEFAULT 'pending',
  `priority` tinyint unsigned NOT NULL DEFAULT '50',
  `work_score` decimal(6,2) NOT NULL DEFAULT '0.00',
  `attendance_score` decimal(6,2) NOT NULL DEFAULT '0.00',
  `combined_score` decimal(6,2) NOT NULL DEFAULT '0.00',
  `due_date` date DEFAULT NULL,
  `reason_text` varchar(500) DEFAULT NULL,
  `rule_code` varchar(80) DEFAULT NULL,
  `payload_json` longtext,
  `reviewed_by_user_id` int unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_notes` text,
  `applied_at` datetime DEFAULT NULL,
  `applied_by_user_id` int unsigned DEFAULT NULL,
  `lifecycle_event_id` bigint unsigned DEFAULT NULL,
  `progress_snapshot_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_wh_queue_brand_status` (`brand_id`,`status`,`transition_type`),
  KEY `idx_wh_queue_user` (`user_id`),
  KEY `idx_wh_queue_due` (`brand_id`,`due_date`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_workforce_authority`
--

DROP TABLE IF EXISTS `hrms_workforce_authority`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_workforce_authority` (
  `brand_id` bigint unsigned NOT NULL,
  `authority_source` enum('legacy_headcount','positions') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'legacy_headcount',
  `activated_at` datetime DEFAULT NULL,
  `activated_by_user_id` bigint unsigned DEFAULT NULL,
  `activation_reason` text COLLATE utf8mb4_unicode_ci,
  `rolled_back_at` datetime DEFAULT NULL,
  `rolled_back_by_user_id` bigint unsigned DEFAULT NULL,
  `rollback_reason` text COLLATE utf8mb4_unicode_ci,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`brand_id`),
  CONSTRAINT `fk_hrms_workforce_authority_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hrms_workforce_exceptions`
--

DROP TABLE IF EXISTS `hrms_workforce_exceptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hrms_workforce_exceptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint unsigned NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `exception_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unmapped_employee',
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','revoked') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `revoked_by_user_id` bigint unsigned DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hrms_wf_exc_brand_emp_type` (`brand_id`,`employee_id`,`exception_type`),
  KEY `idx_hrms_wf_exc_brand` (`brand_id`),
  KEY `idx_hrms_wf_exc_employee` (`employee_id`),
  CONSTRAINT `fk_hrms_wf_exc_brand` FOREIGN KEY (`brand_id`) REFERENCES `hrms_brands` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hrms_wf_exc_employee` FOREIGN KEY (`employee_id`) REFERENCES `hrms_users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Final view structure for view `hrms_v_attendance_corrections`
--

/*!50001 DROP VIEW IF EXISTS `hrms_v_attendance_corrections`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `hrms_v_attendance_corrections` AS select `ac`.`id` AS `id`,`ac`.`brand_id` AS `brand_id`,`ac`.`branch_id` AS `branch_id`,`b`.`branch_name` AS `branch_name`,`ac`.`user_id` AS `user_id`,`u`.`employee_code` AS `employee_code`,`u`.`display_name` AS `display_name`,`u`.`department_id` AS `department_id`,`d`.`department_name` AS `department_name`,`u`.`designation_id` AS `designation_id`,`des`.`designation_name` AS `designation_name`,`ac`.`daily_attendance_id` AS `daily_attendance_id`,`ac`.`attendance_date` AS `attendance_date`,`ac`.`correction_type` AS `correction_type`,`ac`.`before_check_in_at` AS `before_check_in_at`,`ac`.`before_check_out_at` AS `before_check_out_at`,`ac`.`before_status` AS `before_status`,`ac`.`before_shift_id` AS `before_shift_id`,`bs`.`shift_name` AS `before_shift_name`,`ac`.`after_check_in_at` AS `after_check_in_at`,`ac`.`after_check_out_at` AS `after_check_out_at`,`ac`.`after_status` AS `after_status`,`ac`.`after_shift_id` AS `after_shift_id`,`afs`.`shift_name` AS `after_shift_name`,`ac`.`reason` AS `reason`,`ac`.`employee_note` AS `employee_note`,`ac`.`admin_note` AS `admin_note`,`ac`.`status` AS `status`,`ac`.`requested_by_user_id` AS `requested_by_user_id`,`req`.`display_name` AS `requested_by_name`,`ac`.`reviewed_by_user_id` AS `reviewed_by_user_id`,`rev`.`display_name` AS `reviewed_by_name`,`ac`.`reviewed_at` AS `reviewed_at`,`ac`.`created_at` AS `created_at`,`ac`.`updated_at` AS `updated_at` from ((((((((`hrms_attendance_corrections` `ac` join `hrms_users` `u` on((`u`.`id` = `ac`.`user_id`))) left join `hrms_branches` `b` on((`b`.`id` = `ac`.`branch_id`))) left join `hrms_departments` `d` on((`d`.`id` = `u`.`department_id`))) left join `hrms_designations` `des` on((`des`.`id` = `u`.`designation_id`))) left join `hrms_shifts` `bs` on((`bs`.`id` = `ac`.`before_shift_id`))) left join `hrms_shifts` `afs` on((`afs`.`id` = `ac`.`after_shift_id`))) left join `hrms_users` `req` on((`req`.`id` = `ac`.`requested_by_user_id`))) left join `hrms_users` `rev` on((`rev`.`id` = `ac`.`reviewed_by_user_id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `hrms_v_daily_attendance`
--

/*!50001 DROP VIEW IF EXISTS `hrms_v_daily_attendance`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `hrms_v_daily_attendance` AS select `da`.`id` AS `id`,`da`.`brand_id` AS `brand_id`,`da`.`branch_id` AS `branch_id`,`b`.`branch_name` AS `branch_name`,`da`.`user_id` AS `user_id`,`u`.`employee_code` AS `employee_code`,`u`.`biometric_code` AS `biometric_code`,`u`.`display_name` AS `display_name`,`u`.`work_email` AS `work_email`,`u`.`mobile` AS `mobile`,`da`.`department_id` AS `department_id`,`d`.`department_name` AS `department_name`,`da`.`designation_id` AS `designation_id`,`des`.`designation_name` AS `designation_name`,`da`.`shift_id` AS `shift_id`,`s`.`shift_name` AS `shift_name`,`s`.`shift_code` AS `shift_code`,`da`.`attendance_location_id` AS `attendance_location_id`,`al`.`location_name` AS `location_name`,`da`.`attendance_date` AS `attendance_date`,`da`.`scheduled_start_time` AS `scheduled_start_time`,`da`.`scheduled_end_time` AS `scheduled_end_time`,`da`.`check_in_at` AS `check_in_at`,`da`.`check_out_at` AS `check_out_at`,time_format(`da`.`check_in_at`,'%h:%i %p') AS `check_in_display`,time_format(`da`.`check_out_at`,'%h:%i %p') AS `check_out_display`,`da`.`work_minutes` AS `work_minutes`,`da`.`late_minutes` AS `late_minutes`,`da`.`early_leave_minutes` AS `early_leave_minutes`,`da`.`overtime_minutes` AS `overtime_minutes`,`da`.`status` AS `status`,`da`.`approval_status` AS `approval_status`,`da`.`source` AS `source`,`da`.`is_manual` AS `is_manual`,`da`.`is_correction_applied` AS `is_correction_applied`,`da`.`manual_reason` AS `manual_reason`,`da`.`notes` AS `notes`,`da`.`created_at` AS `created_at`,`da`.`updated_at` AS `updated_at` from ((((((`hrms_daily_attendance` `da` join `hrms_users` `u` on((`u`.`id` = `da`.`user_id`))) left join `hrms_branches` `b` on((`b`.`id` = `da`.`branch_id`))) left join `hrms_departments` `d` on((`d`.`id` = `da`.`department_id`))) left join `hrms_designations` `des` on((`des`.`id` = `da`.`designation_id`))) left join `hrms_shifts` `s` on((`s`.`id` = `da`.`shift_id`))) left join `hrms_attendance_locations` `al` on((`al`.`id` = `da`.`attendance_location_id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `hrms_v_manual_attendance_items`
--

/*!50001 DROP VIEW IF EXISTS `hrms_v_manual_attendance_items`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `hrms_v_manual_attendance_items` AS select `mai`.`id` AS `id`,`mai`.`batch_id` AS `batch_id`,`mab`.`batch_code` AS `batch_code`,`mab`.`entry_mode` AS `entry_mode`,`mab`.`status` AS `batch_status`,`mai`.`brand_id` AS `brand_id`,`mai`.`branch_id` AS `branch_id`,`b`.`branch_name` AS `branch_name`,`mai`.`user_id` AS `user_id`,`u`.`employee_code` AS `employee_code`,`u`.`display_name` AS `display_name`,`u`.`department_id` AS `department_id`,`d`.`department_name` AS `department_name`,`u`.`designation_id` AS `designation_id`,`des`.`designation_name` AS `designation_name`,`mai`.`attendance_date` AS `attendance_date`,`mai`.`shift_id` AS `shift_id`,`s`.`shift_name` AS `shift_name`,`mai`.`attendance_status` AS `attendance_status`,`mai`.`check_in_at` AS `check_in_at`,`mai`.`check_out_at` AS `check_out_at`,`mai`.`reason` AS `reason`,`mai`.`import_row_number` AS `import_row_number`,`mai`.`validation_status` AS `validation_status`,`mai`.`validation_message` AS `validation_message`,`mai`.`daily_attendance_id` AS `daily_attendance_id`,`mai`.`created_by_user_id` AS `created_by_user_id`,`cb`.`display_name` AS `created_by_name`,`mai`.`applied_at` AS `applied_at`,`mai`.`created_at` AS `created_at` from (((((((`hrms_manual_attendance_items` `mai` join `hrms_manual_attendance_batches` `mab` on((`mab`.`id` = `mai`.`batch_id`))) left join `hrms_users` `u` on((`u`.`id` = `mai`.`user_id`))) left join `hrms_branches` `b` on((`b`.`id` = `mai`.`branch_id`))) left join `hrms_departments` `d` on((`d`.`id` = `u`.`department_id`))) left join `hrms_designations` `des` on((`des`.`id` = `u`.`designation_id`))) left join `hrms_shifts` `s` on((`s`.`id` = `mai`.`shift_id`))) left join `hrms_users` `cb` on((`cb`.`id` = `mai`.`created_by_user_id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `hrms_v_monthly_attendance_summaries`
--

/*!50001 DROP VIEW IF EXISTS `hrms_v_monthly_attendance_summaries`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `hrms_v_monthly_attendance_summaries` AS select `mas`.`id` AS `id`,`mas`.`brand_id` AS `brand_id`,`mas`.`branch_id` AS `branch_id`,`b`.`branch_name` AS `branch_name`,`mas`.`user_id` AS `user_id`,`u`.`employee_code` AS `employee_code`,`u`.`display_name` AS `display_name`,`mas`.`department_id` AS `department_id`,`d`.`department_name` AS `department_name`,`mas`.`designation_id` AS `designation_id`,`des`.`designation_name` AS `designation_name`,`mas`.`attendance_month` AS `attendance_month`,`mas`.`calendar_days` AS `calendar_days`,`mas`.`working_days` AS `working_days`,`mas`.`present_days` AS `present_days`,`mas`.`late_days` AS `late_days`,`mas`.`absent_days` AS `absent_days`,`mas`.`leave_days` AS `leave_days`,`mas`.`week_off_days` AS `week_off_days`,`mas`.`holiday_days` AS `holiday_days`,`mas`.`half_days` AS `half_days`,`mas`.`payable_days` AS `payable_days`,`mas`.`total_work_minutes` AS `total_work_minutes`,`mas`.`total_late_minutes` AS `total_late_minutes`,`mas`.`total_overtime_minutes` AS `total_overtime_minutes`,`mas`.`attendance_percentage` AS `attendance_percentage`,`mas`.`status` AS `status`,`mas`.`calculated_by_user_id` AS `calculated_by_user_id`,`calc`.`display_name` AS `calculated_by_name`,`mas`.`calculated_at` AS `calculated_at`,`mas`.`locked_by_user_id` AS `locked_by_user_id`,`locku`.`display_name` AS `locked_by_name`,`mas`.`locked_at` AS `locked_at`,`mas`.`created_at` AS `created_at`,`mas`.`updated_at` AS `updated_at` from ((((((`hrms_monthly_attendance_summaries` `mas` join `hrms_users` `u` on((`u`.`id` = `mas`.`user_id`))) left join `hrms_branches` `b` on((`b`.`id` = `mas`.`branch_id`))) left join `hrms_departments` `d` on((`d`.`id` = `mas`.`department_id`))) left join `hrms_designations` `des` on((`des`.`id` = `mas`.`designation_id`))) left join `hrms_users` `calc` on((`calc`.`id` = `mas`.`calculated_by_user_id`))) left join `hrms_users` `locku` on((`locku`.`id` = `mas`.`locked_by_user_id`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-07-26 20:20:37
