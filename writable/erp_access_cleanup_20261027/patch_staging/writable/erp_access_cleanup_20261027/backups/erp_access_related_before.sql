-- MySQL dump 10.13  Distrib 8.0.46, for Win64 (x86_64)
--
-- Host: localhost    Database: erp_db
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
-- Table structure for table `erp_user_module_access`
--

DROP TABLE IF EXISTS `erp_user_module_access`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `erp_user_module_access` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `brand_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch_id` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `module_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `access_status` enum('active','inactive','suspended','removed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `access_level` enum('owner','admin','manager','operator','viewer','restricted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'viewer',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_erp_user_module_access` (`user_id`,`brand_id`,`branch_id`,`module_key`),
  KEY `idx_erp_user_module_access_user` (`user_id`),
  KEY `idx_erp_user_module_access_brand` (`brand_id`),
  KEY `idx_erp_user_module_access_module` (`module_key`),
  KEY `idx_erp_user_module_access_status` (`access_status`)
) ENGINE=InnoDB AUTO_INCREMENT=11077 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `erp_user_module_access`
--

LOCK TABLES `erp_user_module_access` WRITE;
/*!40000 ALTER TABLE `erp_user_module_access` DISABLE KEYS */;
INSERT INTO `erp_user_module_access` VALUES (1,177,'BR26W3Z5V8AD','BH26NDX76FG5','inventory','active','owner',177,177,'2026-06-06 12:14:23','2026-10-26 17:00:31'),(2,177,'BR26W3Z5V8AD','BH26NDX76FG5','procurement','active','owner',177,177,'2026-06-06 12:14:23','2026-10-26 17:00:31'),(3,177,'BR26W3Z5V8AD','BH26NDX76FG5','finance','active','owner',177,177,'2026-06-06 12:14:23','2026-10-26 17:00:31'),(4,177,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','owner',177,177,'2026-06-06 12:14:23','2026-10-26 17:00:31'),(15,207,'BR26W3Z5V8AD','BH26E6Y2K6KY','production','active','operator',177,NULL,'2026-06-06 12:14:23','2026-10-26 17:00:31'),(16,207,'BR26W3Z5V8AD','BH26E6Y2K6KY','inventory','active','operator',177,NULL,'2026-06-06 12:14:23','2026-10-26 17:00:31'),(20,2,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','manager',177,2,'2026-06-10 11:37:37','2026-10-26 23:44:38'),(21,6,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','suspended','viewer',177,1,'2026-06-10 11:37:37','2026-10-26 17:00:31'),(22,173,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',177,177,'2026-06-10 11:37:37','2026-10-26 17:00:31'),(23,178,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',177,177,'2026-06-10 11:37:37','2026-10-26 17:00:31'),(25,1002,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',177,177,'2026-06-10 11:37:37','2026-10-26 17:00:31'),(53,184,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',177,1,'2026-06-22 17:59:28','2026-10-26 17:00:31'),(54,280,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',1,177,'2026-06-27 01:56:10','2026-10-26 17:00:31'),(55,219,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',1,177,'2026-06-27 10:33:34','2026-10-26 17:00:31'),(57,240,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',1,177,'2026-07-06 23:24:00','2026-10-26 17:00:31'),(58,9103,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(61,9105,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(63,9107,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(65,9108,'BR26W3Z5V8AD','BH2694RPE5FP','hrms','active','viewer',177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(66,9109,'BR26W3Z5V8AD','BH2694RPE5FP','hrms','active','viewer',177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(73,353,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',1,NULL,'2026-07-24 00:34:25','2026-10-26 17:00:31'),(74,352,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',1,1,'2026-07-24 00:36:09','2026-10-26 17:00:31'),(75,351,'BR26W3Z5V8AD','BH26NDX76FG5','hrms','active','viewer',1,1,'2026-07-24 00:37:40','2026-10-26 17:00:31'),(436,177,'BR26W3Z5V8AD','BH26NDX76FG5','project_management','active','owner',177,177,'2026-08-21 14:04:20','2026-10-26 17:00:31'),(11000,177,'BR26W3Z5V8AD','BH26NDX76FG5','dms','active','owner',NULL,NULL,'2026-07-27 14:37:55','2026-10-26 17:00:31'),(11001,177,'BR26W3Z5V8AD','BH26NDX76FG5','asset_management','active','owner',177,NULL,'2026-08-25 06:25:25','2026-10-26 17:00:31'),(11002,2,'BR26W3Z5V8AD','BH26NDX76FG5','asset_management','active','operator',2,NULL,'2026-08-25 07:19:39','2026-10-26 17:00:31'),(11003,6,'BR26W3Z5V8AD','BH26NDX76FG5','asset_management','active','viewer',6,NULL,'2026-08-25 07:19:40','2026-10-26 17:00:31'),(11022,219,'BR26W3Z5V8AD','BH26NDX76FG5','inventory','active','admin',177,177,'2026-09-21 06:24:45','2026-10-26 17:00:31'),(11023,9108,'BR26W3Z5V8AD','BH26NDX76FG5','inventory','active','viewer',177,177,'2026-09-21 06:24:50','2026-10-26 17:00:31'),(11071,74,'BR26W3Z5V8AD','BH26NDX76FG5','inventory','active','viewer',NULL,NULL,'2026-10-26 06:59:18','2026-10-26 17:00:31'),(11076,2,'BR26W3Z5V8AD','BH26DLHS95Z5','hrms','active','manager',2,2,'2026-10-26 23:43:26','2026-10-26 23:44:38');
/*!40000 ALTER TABLE `erp_user_module_access` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `erp_user_brand_access`
--

DROP TABLE IF EXISTS `erp_user_brand_access`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `erp_user_brand_access` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `brand_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch_id` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `access_status` enum('active','inactive','suspended','removed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_erp_user_brand_access` (`user_id`,`brand_id`,`branch_id`),
  KEY `idx_erp_user_brand_access_user` (`user_id`),
  KEY `idx_erp_user_brand_access_brand` (`brand_id`),
  KEY `idx_erp_user_brand_access_branch` (`branch_id`),
  KEY `idx_erp_user_brand_access_status` (`access_status`)
) ENGINE=InnoDB AUTO_INCREMENT=315 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `erp_user_brand_access`
--

LOCK TABLES `erp_user_brand_access` WRITE;
/*!40000 ALTER TABLE `erp_user_brand_access` DISABLE KEYS */;
INSERT INTO `erp_user_brand_access` VALUES (1,177,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,177,177,'2026-06-06 12:14:23','2026-10-26 17:00:31'),(9,207,'BR26W3Z5V8AD','BH26E6Y2K6KY','active',1,177,NULL,'2026-06-06 12:14:23','2026-10-26 17:00:31'),(13,2,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,177,177,'2026-06-10 11:37:37','2026-10-26 17:00:31'),(14,6,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,177,177,'2026-06-10 11:37:37','2026-10-26 17:00:31'),(15,173,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,177,177,'2026-06-10 11:37:37','2026-10-26 17:00:31'),(16,178,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,177,177,'2026-06-10 11:37:37','2026-10-26 17:00:31'),(18,1002,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,177,177,'2026-06-10 11:37:37','2026-10-26 17:00:31'),(27,9103,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(30,9105,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(32,9107,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(34,9108,'BR26W3Z5V8AD','BH2694RPE5FP','active',1,177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(35,9109,'BR26W3Z5V8AD','BH2694RPE5FP','active',1,177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(41,280,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(42,219,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(44,240,'BR26W3Z5V8AD','BH26E6Y2K6KY','active',0,177,177,'2026-07-08 13:34:19','2026-10-26 17:00:31'),(262,240,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,177,177,'2026-09-29 11:02:52','2026-10-26 17:00:31'),(314,74,'BR26W3Z5V8AD','BH26NDX76FG5','active',1,NULL,NULL,'2026-10-26 06:59:18','2026-10-26 17:00:31');
/*!40000 ALTER TABLE `erp_user_brand_access` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `erp_user_roles`
--

DROP TABLE IF EXISTS `erp_user_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `erp_user_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `brand_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch_id` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `module_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role_id` bigint unsigned NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('active','inactive','removed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `assigned_by_user_id` bigint unsigned DEFAULT NULL,
  `assigned_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_erp_user_roles` (`user_id`,`brand_id`,`branch_id`,`module_key`,`role_id`),
  KEY `idx_erp_user_roles_user` (`user_id`),
  KEY `idx_erp_user_roles_brand` (`brand_id`),
  KEY `idx_erp_user_roles_module` (`module_key`),
  KEY `idx_erp_user_roles_role` (`role_id`)
) ENGINE=InnoDB AUTO_INCREMENT=140 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `erp_user_roles`
--

LOCK TABLES `erp_user_roles` WRITE;
/*!40000 ALTER TABLE `erp_user_roles` DISABLE KEYS */;
INSERT INTO `erp_user_roles` VALUES (1,177,'BR26W3Z5V8AD','BH26NDX76FG5',NULL,1,1,'active',177,'2026-06-06 12:14:23','2026-06-06 12:14:23','2026-10-26 17:00:31'),(9,207,'BR26W3Z5V8AD','BH26E6Y2K6KY','production',9,1,'active',177,'2026-06-06 12:14:23','2026-06-06 12:14:23','2026-10-26 17:00:31'),(12,177,'BR26W3Z5V8AD','BH26NDX76FG5',NULL,1,1,'active',177,'2026-06-06 12:31:05','2026-06-06 12:31:05','2026-10-26 17:00:31'),(15,177,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',12,1,'active',177,'2026-06-10 11:37:37','2026-06-10 11:37:37','2026-10-26 17:00:31'),(16,2,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',14,0,'active',177,'2026-06-10 11:37:37','2026-06-10 11:37:37','2026-10-26 17:00:31'),(18,1002,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',14,1,'active',177,'2026-06-10 11:37:37','2026-06-10 11:37:37','2026-10-26 17:00:31'),(19,177,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',15,1,'active',177,'2026-06-10 12:29:27','2026-06-10 12:29:27','2026-10-26 17:00:31'),(20,2,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,1,'active',177,'2026-10-15 02:49:05','2026-06-10 12:29:27','2026-10-26 17:00:31'),(22,1002,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,1,'active',177,'2026-10-26 00:24:27','2026-06-10 12:29:27','2026-10-26 17:00:31'),(36,184,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,0,'active',177,'2026-10-14 02:38:54','2026-06-22 17:59:28','2026-10-26 17:00:31'),(37,9103,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,1,'active',177,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-10-26 17:00:31'),(40,9105,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,1,'active',177,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-10-26 17:00:31'),(42,9107,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,1,'active',177,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-10-26 17:00:31'),(44,9108,'BR26W3Z5V8AD','BH2694RPE5FP','hrms',19,1,'active',177,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-10-26 17:00:31'),(45,9109,'BR26W3Z5V8AD','BH2694RPE5FP','hrms',19,1,'active',177,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-10-26 17:00:31'),(51,280,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,1,'active',177,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-10-26 17:00:31'),(52,219,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,1,'active',177,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-10-26 17:00:31'),(54,240,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,0,'active',177,'2026-09-29 11:06:08','2026-07-08 13:34:19','2026-10-26 17:00:31'),(55,353,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,1,'active',1,'2026-07-24 00:34:25','2026-07-24 00:34:25','2026-10-26 17:00:31'),(56,352,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,1,'active',1,'2026-07-24 00:36:09','2026-07-24 00:36:09','2026-10-26 17:00:31'),(57,351,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,1,'active',1,'2026-07-24 00:37:41','2026-07-24 00:37:40','2026-10-26 17:00:31'),(76,6,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',19,1,'active',1,'2026-08-10 23:37:01','2026-08-10 23:37:01','2026-10-26 17:00:31'),(77,177,'BR26W3Z5V8AD','BH26NDX76FG5','project_management',30,1,'active',177,'2026-08-24 23:42:35','2026-08-24 23:42:35','2026-10-26 17:00:31'),(86,2,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',16,0,'active',177,'2026-09-11 06:58:03','2026-09-11 06:58:02','2026-10-26 17:00:31'),(87,184,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',16,0,'active',177,'2026-10-14 02:38:59','2026-09-11 06:58:43','2026-10-26 17:00:31'),(101,219,'BR26W3Z5V8AD','BH26NDX76FG5','inventory',2,1,'active',177,'2026-09-21 06:24:45','2026-09-21 06:24:45','2026-10-26 17:00:31'),(102,9108,'BR26W3Z5V8AD','BH26NDX76FG5','inventory',3,1,'active',177,'2026-09-21 06:24:50','2026-09-21 06:24:50','2026-10-26 17:00:31'),(109,240,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',17,1,'active',177,'2026-10-26 00:24:26','2026-10-12 02:08:05','2026-10-26 17:00:31'),(119,184,'BR26W3Z5V8AD','BH26NDX76FG5','hrms',17,1,'active',177,'2026-10-15 02:41:35','2026-10-14 09:49:47','2026-10-26 17:00:31'),(139,74,'BR26W3Z5V8AD','BH26NDX76FG5','inventory',3,1,'active',NULL,'2026-10-26 06:59:18','2026-10-26 06:59:18','2026-10-26 17:00:31');
/*!40000 ALTER TABLE `erp_user_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `erp_users`
--

DROP TABLE IF EXISTS `erp_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `erp_users` (
  `id` bigint unsigned NOT NULL,
  `external_email` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `display_name` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_photo_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_type` enum('owner','admin','employee','vendor','customer','external','system') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'employee',
  `status` enum('active','inactive','suspended','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `last_seen_at` datetime DEFAULT NULL,
  `last_synced_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_erp_users_email` (`email`),
  KEY `idx_erp_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `erp_users`
--

LOCK TABLES `erp_users` WRITE;
/*!40000 ALTER TABLE `erp_users` DISABLE KEYS */;
INSERT INTO `erp_users` VALUES (2,'balasai006@gmail.com','kumar Kumar','kumar','Kumar','balasai006@gmail.com','8919313309',NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-06-10 11:37:37','2026-07-08 13:34:19'),(6,'m.rambabu434@gmail.com','M rambabu','M rambabu','','m.rambabu434@gmail.com','9700900890',NULL,'employee','active',NULL,'2026-08-10 23:37:01','2026-06-10 11:37:37','2026-08-10 23:37:01'),(74,'factor-user-74@efactor-payroll-demo.local','Neha Reddy','Neha','Reddy','factor-user-74@efactor-payroll-demo.local',NULL,NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-07-08 13:34:19'),(173,'dksivvam@gmail.com','D K Sivvam','D K','Sivvam','dksivvam@gmail.com','9133606767',NULL,'employee','active',NULL,'2026-06-10 11:37:37','2026-06-10 11:37:37','2026-06-10 11:37:37'),(177,'prafulsshah@yahoo.com','Praful Shah','Praful','Shah','prafulsshah@yahoo.com','9391043781','uploads/erp_profiles/177/profile_20260829002716_cb30e0b6.jpg','owner','active',NULL,'2026-06-10 11:37:37','2026-06-06 12:14:23','2026-08-29 00:27:16'),(178,'sateeshh@gmail.com','Sateesh H','Sateesh','H','sateeshh@gmail.com','6302502071',NULL,'employee','active',NULL,'2026-06-10 11:37:37','2026-06-10 11:37:37','2026-06-10 11:37:37'),(179,'sskumar.fantechengineers@gmail.com','Josee','','','sskumar.fantechengineers@gmail.com','9059481119',NULL,'employee','active',NULL,'2026-09-09 00:19:58','2026-09-09 00:19:58','2026-09-09 00:19:58'),(184,'venisirika@gmail.com','Violet Evergarden','','','venisirika@gmail.com','7780485433','users/184/pms/settings/184/profile-photo/profile_20260902072806_3208abff58e5.png','employee','active',NULL,'2026-09-02 04:11:54','2026-06-22 17:59:28','2026-09-02 07:28:06'),(185,'ndr@d3t.com','Naveen','','','ndr@d3t.com','9951043338',NULL,'employee','active',NULL,'2026-10-13 01:08:45','2026-10-13 01:08:45','2026-10-13 01:08:45'),(200,'manjeet007dalal@gmail.com','manjeet007dalal@gmail.com','','','manjeet007dalal@gmail.com','',NULL,'owner','active',NULL,'2026-10-21 03:12:23','2026-10-21 03:06:05','2026-10-21 13:42:23'),(207,'production.user@demo.com','Production User','Production','User','production.user@demo.com','9000000207',NULL,'employee','active',NULL,'2026-06-06 12:14:23','2026-06-06 12:14:23','2026-06-06 12:31:05'),(217,'daliraju.ponnana@gmail.com','Kiran','Kiran','','daliraju.ponnana@gmail.com','9640532427',NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-06-27 05:44:14','2026-07-08 13:34:19'),(219,'ikjwala@gmail.com','Hari kumar','Hari','kumar','ikjwala@gmail.com','9246293914',NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-06-27 10:33:34','2026-07-08 13:34:19'),(221,'bharathchandu.ch@gmail.com','Bharath Chandu','Bharath','Chandu','bharathchandu.ch@gmail.com','9014495217',NULL,'employee','active',NULL,'2026-10-13 01:09:52','2026-10-13 01:09:52','2026-10-13 01:09:52'),(226,'achampetamadhu@gmail.com','Employee','','','achampetamadhu@gmail.com','7382549669',NULL,'employee','active',NULL,'2026-10-13 05:24:46','2026-10-13 05:24:46','2026-10-13 05:24:46'),(240,'kittu777.radha@gmail.com','Levi Ackerman','Levi','Ackerman','kittu777.radha@gmail.com','9963696704',NULL,'employee','active',NULL,'2026-09-29 11:06:08','2026-07-06 23:24:00','2026-09-29 11:06:08'),(243,'srivalli345@gmail.com','GoldenCore Owner','','','srivalli345@gmail.com','9000266704',NULL,'owner','active',NULL,'2026-10-21 17:35:18','2026-10-21 17:35:18',NULL),(252,'kirtan.bhavsar@vinayelectricals.com','Employee','','','kirtan.bhavsar@vinayelectricals.com','9825843310',NULL,'employee','active',NULL,'2026-10-13 07:46:56','2026-10-13 07:46:56','2026-10-13 07:46:56'),(280,'ibrahimmohd9505@gmail.com','Test EMP','Test','EMP','ibrahimmohd9505@gmail.com','9177442826',NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-06-27 01:56:10','2026-07-08 13:34:19'),(303,'yramrao.elite@gmail.com','Y Ram Rao','Y Ram','Rao','yramrao.elite@gmail.com','9440685135',NULL,'employee','active',NULL,'2026-09-29 11:06:08','2026-09-29 11:02:52','2026-09-29 11:06:08'),(304,'yalavarthisahithi25@gmail.com','Sahithi Yalavarthi','Sahithi','Yalavarthi','yalavarthisahithi25@gmail.com','8074460249',NULL,'employee','active',NULL,'2026-09-29 11:06:08','2026-09-29 11:02:52','2026-09-29 11:06:08'),(305,'mohitkumargupta81@gmail.com','Mohit Kumar Gupta','Mohit','Kumar Gupta','mohitkumargupta81@gmail.com','9440285167',NULL,'employee','active',NULL,'2026-09-29 11:06:08','2026-09-29 11:02:52','2026-09-29 11:06:08'),(331,'nprasadarao31@gmail.com','N Prasad Rao','N Prasad','Rao','nprasadarao31@gmail.com','8309884573',NULL,'owner','active',NULL,'2026-06-12 10:55:31','2026-06-12 10:24:57','2026-06-12 10:55:31'),(339,'keerthi.mupavarapu88@gmail.com','Keerthi Mupavarapu','Keerthi','Mupavarapu','keerthi.mupavarapu88@gmail.com','9392566341',NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-06-12 10:41:16','2026-07-08 13:34:19'),(340,'iswari.muthu@gmail.com','Iswari Muthu','Iswari','Muthu','iswari.muthu@gmail.com','9884769360',NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-06-12 10:41:16','2026-07-08 13:34:19'),(344,'swapnachikky2017@gmail.com','Swapna Chikky','Swapna','Chikky','swapnachikky2017@gmail.com','9177730150',NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-06-12 10:41:16','2026-07-08 13:34:19'),(347,'achampeta.shruthi@gmail.com','Shruthi Achampeta','Shruthi','Achampeta','achampeta.shruthi@gmail.com','7382549667',NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-06-12 10:41:16','2026-07-08 13:34:19'),(351,'panugatlaadithya@gmail.com','FoundVal','FoundVal','','panugatlaadithya@gmail.com','9553088504',NULL,'employee','active',NULL,'2026-07-24 00:37:41','2026-06-12 10:41:16','2026-07-24 00:37:41'),(352,'maxtronelevators@yahoo.co.in','FoundVal','FoundVal','','maxtronelevators@yahoo.co.in','9849682893',NULL,'employee','active',NULL,'2026-07-24 00:36:09','2026-07-24 00:36:09','2026-07-24 00:36:09'),(353,'powercareamroha@gmail.com','FoundVal Test','FoundVal','Test','powercareamroha@gmail.com','9634810550',NULL,'employee','active',NULL,'2026-07-24 00:34:25','2026-07-24 00:34:25','2026-07-24 00:34:25'),(731,'jewellexysrm.acc@gmail.com','Jewellexy SRM','Jewellexy','SRM','jewellexysrm.acc@gmail.com',NULL,NULL,'owner','active',NULL,'2026-10-07 09:19:48','2026-10-07 09:19:48','2026-10-07 09:19:48'),(1002,'factor-user-1002@efactor-payroll-demo.local','Harish Kumar','Harish','Kumar','factor-user-1002@efactor-payroll-demo.local',NULL,NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-06-10 11:37:37','2026-07-08 13:34:19'),(9102,'factor-user-9102@efactor-payroll-demo.local','Anita Joseph','Anita','Joseph','factor-user-9102@efactor-payroll-demo.local',NULL,NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-07-08 13:34:19'),(9103,'hrms-demo-user-4@efactor-payroll-demo.local','Rahul Kumar','Rahul','Kumar','hrms-demo-user-4@efactor-payroll-demo.local',NULL,NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-07-08 13:34:19'),(9104,'hrms-demo-user-7@efactor-payroll-demo.local','Meena Iyer','Meena','Iyer','hrms-demo-user-7@efactor-payroll-demo.local',NULL,NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-07-08 13:34:19'),(9105,'hrms-demo-user-8@efactor-payroll-demo.local','Arjun Naik','Arjun','Naik','hrms-demo-user-8@efactor-payroll-demo.local',NULL,NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-07-08 13:34:19'),(9106,'hrms-demo-user-9@efactor-payroll-demo.local','Shiva Sai Thota','Shiva','Sai Thota','hrms-demo-user-9@efactor-payroll-demo.local',NULL,NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-07-08 13:34:19'),(9107,'hrms-demo-user-51@efactor-payroll-demo.local','Naveen Worker','Naveen','Worker','hrms-demo-user-51@efactor-payroll-demo.local',NULL,NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-07-08 13:34:19'),(9108,'hrms-demo-user-54@efactor-payroll-demo.local','Anil Kumar','Anil','Kumar','hrms-demo-user-54@efactor-payroll-demo.local',NULL,NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-07-08 13:34:19'),(9109,'hrms-demo-user-55@efactor-payroll-demo.local','Meena Rao','Meena','Rao','hrms-demo-user-55@efactor-payroll-demo.local',NULL,NULL,'employee','active',NULL,'2026-07-08 13:34:19','2026-07-08 13:34:19','2026-07-08 13:34:19');
/*!40000 ALTER TABLE `erp_users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-10-27 11:29:27
