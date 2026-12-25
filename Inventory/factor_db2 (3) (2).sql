-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 22, 2026 at 08:23 AM
-- Server version: 8.0.44
-- PHP Version: 8.2.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";



/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `factor_db2`
--

-- --------------------------------------------------------

--
-- Table structure for table `access`
--

CREATE TABLE `access` (
  `id` bigint UNSIGNED NOT NULL,
  `brand_id` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch_id` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL COMMENT 'owner',
  `grid_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `access_status` enum('active','inactive','disabled','suspended','removed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `module_access` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_by` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `access`
--

INSERT INTO `access` (`id`, `brand_id`, `branch_id`, `user_id`, `grid_id`, `access_status`, `module_access`, `created_at`, `created_by`, `updated_by`, `updated_at`) VALUES
(1, 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 177, '23C9409E7C5A08C57E7E', 'active', '[\"api_guide\",\"asset_management\",\"attendance\",\"control_center\",\"customer_support\",\"documents\",\"e_label\",\"efactor_id\",\"efactor_testing\",\"finance\",\"grid\",\"hrms\",\"inventory\",\"manufacturing\",\"procurement\",\"production\",\"project_management\",\"restaurant\",\"sales_crm\",\"taglink\",\"visiting_card\",\"workhive\"]', '2026-10-17 14:05:53', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 11:31:35'),
(2, 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 715, NULL, 'removed', '[]', '2026-11-03 23:00:48', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(3, 'BR26V3LVNDSU', '[\"BH26L6X24VCC\"]', 393, 'D64FCB2FB635FA747E7E', 'active', '[\"efactor_id\"]', '2026-11-04 23:57:04', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 06:42:42'),
(4, 'BR26VDHPCCV7', '[\"BH26ALRVEA76\"]', 743, '7E76989DF716FB897E7E', 'active', '[\"inventory\"]', '2026-11-12 01:11:56', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(5, 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 712, 'ED54F28260D5BD6F7E7E', 'active', '[\"api_guide\",\"asset_management\",\"attendance\",\"control_center\",\"customer_support\",\"documents\",\"e_label\",\"efactor_id\",\"efactor_testing\",\"finance\",\"grid\",\"hrms\",\"inventory\",\"manufacturing\",\"procurement\",\"production\",\"project_management\",\"restaurant\",\"sales_crm\",\"taglink\",\"visiting_card\",\"workhive\"]', '2026-11-16 02:01:12', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(6, 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 715, NULL, 'removed', '[]', '2026-11-18 23:36:40', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(7, 'BR26ZFU67MKD', '[\"BH26J2FFY9ML\"]', 788, '072E915104EA62007E7E', 'active', '[\"hrms\",\"inventory\"]', '2026-11-19 06:34:49', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(8, 'BR26T46A378J', '[\"BH26FFNUCNFD\"]', 794, 'E6685BF042B2A25F7E7E', 'active', '[\"hrms\",\"inventory\"]', '2026-11-21 00:40:53', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(9, 'BR26VDHPCCV7', '[\"BH26ALRVEA76\"]', 797, 'F7930AAC0FC4BD9D7E7E', 'active', '[\"hrms\",\"inventory\"]', '2026-11-23 04:07:30', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(10, 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 177, '23C9409E7C5A08C57E7E', 'active', '[\"api_guide\",\"asset_management\",\"attendance\",\"control_center\",\"customer_support\",\"documents\",\"e_label\",\"efactor_id\",\"efactor_testing\",\"finance\",\"grid\",\"hrms\",\"inventory\",\"manufacturing\",\"procurement\",\"production\",\"project_management\",\"restaurant\",\"sales_crm\",\"taglink\",\"visiting_card\",\"workhive\"]', '2026-11-24 06:41:31', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(11, 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 675, 'F21FDC74AC4A986E7E7E', 'active', '[\"sales_crm\"]', '2026-11-24 23:05:29', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(12, 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 725, 'DFAB2FCEE5DB11797E7E', 'active', '[\"efactor_id\",\"production\"]', '2026-11-27 00:17:40', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(13, 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 689, '6C364F5A086A75847E7E', 'active', '[\"efactor_id\",\"production\"]', '2026-11-27 00:19:29', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(14, 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 815, '17BE599971659C337E7E', 'active', '[\"api_guide\",\"asset_management\",\"attendance\",\"control_center\",\"customer_support\",\"documents\",\"e_label\",\"efactor_id\",\"efactor_testing\",\"finance\",\"grid\",\"hrms\",\"inventory\",\"manufacturing\",\"procurement\",\"production\",\"project_management\",\"restaurant\",\"sales_crm\",\"taglink\",\"visiting_card\",\"workhive\"]', '2026-12-03 05:29:01', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(15, 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 762, '17E09C275A74891E7E7E', 'active', '[\"api_guide\",\"asset_management\",\"attendance\",\"control_center\",\"customer_support\",\"documents\",\"e_label\",\"efactor_id\",\"efactor_testing\",\"finance\",\"grid\",\"hrms\",\"inventory\",\"manufacturing\",\"procurement\",\"production\",\"project_management\",\"restaurant\",\"sales_crm\",\"taglink\",\"visiting_card\",\"workhive\"]', '2026-12-10 03:55:09', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(16, 'BR26HJGMXGDE', '[\"BH26VPXUVDBN\"]', 763, '54CCCE186ADFE29C7E7E', 'active', '[\"finance\"]', '2026-12-10 04:23:50', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 10:35:50'),
(17, 'BR26V3LVNDSU', '[\"BH26L6X24VCC\"]', 393, NULL, 'active', '[\"efactor_id\"]', '2026-12-22 06:41:57', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-22 06:41:57');

-- --------------------------------------------------------

--
-- Table structure for table `branches`
--

CREATE TABLE `branches` (
  `id` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand_id` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch_code` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch_name` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_line1` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'India',
  `pincode` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_head_office` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('active','inactive','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_grid_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_by_grid_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `branches`
--

INSERT INTO `branches` (`id`, `brand_id`, `branch_code`, `branch_name`, `email`, `phone`, `address_line1`, `city`, `state`, `country`, `pincode`, `is_head_office`, `status`, `created_by_grid_id`, `updated_by_grid_id`, `created_at`, `updated_at`) VALUES
('BH2623RY96KD', 'BR26UHMVVXTG', 'PA1', 'Pavan_Offical', NULL, NULL, NULL, NULL, NULL, 'India', NULL, 0, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 15:11:55', '2026-12-22 12:12:42'),
('BH2632W6LLDY', 'BR269RFS4LKP', 'TB01', 'Head Office', NULL, NULL, NULL, NULL, NULL, 'India', NULL, 1, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-04 15:40:40', '2026-12-22 10:25:48'),
('BH268666XV85', 'BR26W3Z5V8AD', 'ARICBH4', 'TM Demo Head Office', 'talent@efactor.demo', '9000000004', 'Demo Industrial Area', 'Hyderabad', 'Telangana', 'India', NULL, 0, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-06-10 11:58:06', '2026-12-22 10:25:48'),
('BH2694RPE5FP', 'BR26W3Z5V8AD', 'ARICBH5', 'Warehouse Branch', 'warehouse@efactor.demo', '9000000002', 'Warehouse Road', 'Hyderabad', 'Telangana', 'India', NULL, 0, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-06-10 11:58:06', '2026-12-22 10:25:48'),
('BH26ALRVEA76', 'BR26VDHPCCV7', 'GSI01', 'Head Office', NULL, NULL, NULL, 'Hyderabad', 'Telangana', 'India', '500019', 1, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-12 12:40:59', '2026-12-22 10:25:48'),
('BH26DLHS95Z5', 'BR26W3Z5V8AD', 'ARICBH2', 'Corporate Office', 'corporate@efactor.demo', '9000000003', 'Business District', 'Hyderabad', 'Telangana', 'India', NULL, 0, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-06-10 11:58:06', '2026-12-22 10:25:48'),
('BH26E6Y2K6KY', 'BR26W3Z5V8AD', 'ARICBH3', 'Manufacturing Unit', 'mfg@infinitykarat.demo', '9000000102', 'Demo Factory Road', 'Hyderabad', 'Telangana', 'India', '500002', 0, 'active', '23C9409E7C5A08C57E7E', NULL, '2026-06-06 12:14:23', '2026-12-22 10:25:48'),
('BH26FFNUCNFD', 'BR26T46A378J', 'MH01', 'Head Office', NULL, NULL, NULL, NULL, NULL, 'India', NULL, 1, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-02 16:19:24', '2026-12-22 10:25:48'),
('BH26J2FFY9ML', 'BR26ZFU67MKD', 'SRM01', 'Head Office', NULL, NULL, '2-2-1109/BK/OL/EWS/MIG,PLOT :12&126 BATHAKAMMAKUNTA, Shivam Rd', 'Hyderabad', 'Telangana', 'India', '500013', 1, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-19 18:04:16', '2026-12-22 10:25:48'),
('BH26KPNRXLE8', 'BR269RFS4LKP', 'TB02', 'sub office', NULL, NULL, NULL, NULL, NULL, 'India', NULL, 0, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-04 16:58:07', '2026-12-22 10:25:48'),
('BH26KWJ3LPMN', 'BR26LVSJJ52K', 'GCB1', 'hyderabad', NULL, NULL, NULL, NULL, NULL, 'India', NULL, 1, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-10-24 16:59:54', '2026-12-22 10:25:48'),
('BH26L6X24VCC', 'BR26V3LVNDSU', 'DHRIBH01', 'Main Factory', NULL, NULL, NULL, NULL, NULL, 'India', NULL, 1, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-05 11:25:40', '2026-12-22 10:25:48'),
('BH26NDX76FG5', 'BR26W3Z5V8AD', 'ARICBH1', 'Main Factory', 'hrms@efactor.demo', '9000000001', 'Industrial Area, Unit 1', 'Hyderabad', 'Telangana', 'India', '500001', 1, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-06-06 12:14:23', '2026-12-22 10:25:48'),
('BH26VPXUVDBN', 'BR26HJGMXGDE', 'SAM', 'sam_offical', NULL, NULL, NULL, NULL, NULL, 'India', NULL, 0, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 15:51:25', '2026-12-22 10:25:48'),
('BH26WUD3ZJAV', 'BR26L9D9PWKR', 'TBC01', 'Main Factory', NULL, NULL, NULL, NULL, NULL, 'India', NULL, 0, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 13:29:32', '2026-12-22 10:25:48'),
('BH26Z47CBPC8', 'BR26KR6NKV9U', 'EF01', 'Head Office', NULL, NULL, NULL, 'Hyderabad', 'Telangana', 'India', '500076', 1, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-24 18:11:03', '2026-12-22 10:25:48');

-- --------------------------------------------------------

--
-- Table structure for table `brands`
--

CREATE TABLE `brands` (
  `id` int NOT NULL,
  `brand_id` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `legal_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `grid_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brandlogo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `img_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website_url` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `industry` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `social_media` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `server_url` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `app_download_links` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `server_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `server_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `server_creation_date` date DEFAULT NULL,
  `server_member_count` int NOT NULL,
  `server_verification_status` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `server_invite_link` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `key_products` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `headquarters_location` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_company` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_email` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `partnerships` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand_category` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `year_established` int DEFAULT NULL,
  `gstin` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_id` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pan` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `aadhaar` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gst_doc_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_person` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `address_line1` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address_line2` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'India',
  `pincode` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `timezone` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Asia/Kolkata',
  `current_owner_user_id` bigint UNSIGNED DEFAULT NULL,
  `current_owner_grid_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `legacy_factor_brand_id` int UNSIGNED DEFAULT NULL,
  `status` enum('active','inactive','suspended','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by_grid_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_by_grid_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `brands`
--

INSERT INTO `brands` (`id`, `brand_id`, `name`, `legal_name`, `user_id`, `grid_id`, `brandlogo`, `img_path`, `website_url`, `industry`, `social_media`, `server_url`, `app_download_links`, `server_name`, `server_type`, `server_creation_date`, `server_member_count`, `server_verification_status`, `server_invite_link`, `brand_description`, `key_products`, `headquarters_location`, `parent_company`, `contact_email`, `phone`, `partnerships`, `brand_category`, `year_established`, `gstin`, `tax_id`, `pan`, `aadhaar`, `gst_doc_path`, `contact_person`, `notes`, `address_line1`, `address_line2`, `city`, `state`, `country`, `pincode`, `timezone`, `current_owner_user_id`, `current_owner_grid_id`, `legacy_factor_brand_id`, `status`, `created_by_grid_id`, `updated_by_grid_id`, `created_at`, `updated_at`) VALUES
(2, NULL, 'infratech', NULL, '221', 'DD2CC160E605E5BA7E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(5, NULL, 'infi234', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(6, NULL, 'infi567', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(19, NULL, 'FACTEF', NULL, '221', 'DD2CC160E605E5BA7E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(25, NULL, 'Light', NULL, '292', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(26, NULL, '\'FACTEF\'', NULL, '\'221\'', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(36, NULL, 'PERFECTe', NULL, '207', 'D74D91B8677A8DAD7E7E', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(38, NULL, 'etrix', NULL, '222', 'BF4ECA61AEAE1F137E7E', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(39, NULL, 'IIOTronics', NULL, '332', '0664C436041DC4047E7E', 'iiotronicsLogo.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(40, NULL, 'KTRONICS', NULL, '352', 'EF88AD6741AF4A7D7E7E', 'kt.jpg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(43, NULL, 'nj ', NULL, '392', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(44, NULL, 'NJ Automations', NULL, '402', NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(49, NULL, 'sudha', NULL, '394', NULL, '68199d43c5c1a.jpg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(50, NULL, 'Invendis', NULL, '449', NULL, '681b1c828a5bb.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(51, NULL, 'sudha', NULL, '467', NULL, '683ee514766e5.jpg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(52, NULL, 'Efactor', NULL, '471', NULL, '6853bdae382f4.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(53, NULL, 'Light', NULL, '471', NULL, '686915ed84dfe.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(61, NULL, 'test', NULL, '476', NULL, '6870d60023a70.jpeg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(68, NULL, 'Test Brand', NULL, '1', 'A06DC592858C3B857E7E', 'test.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(75, NULL, 'skytec', NULL, '404', NULL, 'brand_6a8838b9089003.69216540.jpeg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'fans', 2008, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(79, NULL, 'KUPIS', NULL, '281', 'B9DB0DEB404348DC7E7E', '688ddc02ed2a9.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(80, NULL, 'EfactIOE', NULL, '177', '23C9409E7C5A08C57E7E', '689330bfca8c2.jpg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(81, NULL, 'Associated Eng. Industries', NULL, '476', NULL, '68ad823c7741a.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(82, NULL, 'Associated Eng. Industries', NULL, '476', NULL, '68ad825449eed.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(83, NULL, 'Associated Engineeering Industries', NULL, '476', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(84, NULL, 'Sudha', NULL, '481', NULL, '68c931280ec87.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(85, NULL, 'NSIC', NULL, '492', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(86, NULL, 'Nsic tsc', NULL, '492', NULL, '68ce91337c0e1.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(87, NULL, 'FAN', NULL, '492', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(88, NULL, 'IAS', NULL, '499', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(89, NULL, 'IAS', NULL, '499', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(90, NULL, 'Commander', NULL, '229', '43BABE0580B8381B7E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(91, NULL, 'NSICTSC', NULL, '522', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(92, NULL, 'COMMANDER', NULL, '229', '43BABE0580B8381B7E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(93, NULL, 'ELECTRONICS', NULL, '229', '43BABE0580B8381B7E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(94, NULL, 'ELECTRONIC VOLTAGE STABILIZER', NULL, '229', '43BABE0580B8381B7E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(95, NULL, 'ELECTRONIC VOLTAGE STABILIZER', NULL, '229', '43BABE0580B8381B7E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(96, NULL, 'Commander', NULL, '229', '43BABE0580B8381B7E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(97, NULL, 'Invendis', NULL, '532', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(98, NULL, 'Invendis', NULL, '532', NULL, '691d8efbd2aa8.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(99, NULL, 'Invendis', NULL, '532', NULL, '691d8f040285c.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(100, NULL, 'Invendis', NULL, '532', NULL, '691d8f09a5280.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(101, NULL, 'INVNEDIS2', NULL, '532', NULL, '691d91857ec53.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(102, NULL, 'KIOT', NULL, '177', '23C9409E7C5A08C57E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(103, NULL, 'Karat_IOT', NULL, '177', '23C9409E7C5A08C57E7E', 'brand_6ad99293943d75.67471129.jpeg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'electronic', 2015, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(104, NULL, 'YASH', NULL, '544', NULL, '69675b7ec3f99.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(105, NULL, 'servosteb', NULL, '177', '23C9409E7C5A08C57E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(106, NULL, 'EF-STABILI', NULL, '177', '23C9409E7C5A08C57E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(107, NULL, 'VALKONTEK', NULL, '177', '23C9409E7C5A08C57E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(108, NULL, 'fact123', NULL, '177', '23C9409E7C5A08C57E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(109, NULL, 'DHRIO', NULL, '393', 'D64FCB2FB635FA747E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:27:59'),
(110, NULL, 'Lorem', NULL, '177', '23C9409E7C5A08C57E7E', '6a4f388447f49.jfif', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(111, NULL, 'RR COMMANDER', NULL, '177', '23C9409E7C5A08C57E7E', '6a58a5a0aeab7.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(113, NULL, '12345678', NULL, '177', '23C9409E7C5A08C57E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(114, NULL, 'Karat Infinity', NULL, '338', '79E61DC2956CC7E47E7E', '6a5b4ebf3c0e6.jpeg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(124, NULL, 'EF-IOE', NULL, '679', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(125, NULL, 'sudha efactor', NULL, '679', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(126, NULL, 'Testing Demo', NULL, '177', '23C9409E7C5A08C57E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(127, NULL, 'PAVAN', NULL, '655', NULL, '6a6b1bdc9fa14.jpg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(128, NULL, 'SKYTEC', NULL, '177', '23C9409E7C5A08C57E7E', '6a6c2ac694e18.jpeg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'IOT', 2010, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(137, NULL, 'pavan', NULL, '655', NULL, '6a7af2a2d8687.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(139, NULL, 'sudha efactor', NULL, '393', 'D64FCB2FB635FA747E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:27:59'),
(140, NULL, '12345678', NULL, '393', 'D64FCB2FB635FA747E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:27:59'),
(143, NULL, 'Vinay', NULL, '698', NULL, '6a7ee77bb0bbe.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(145, NULL, 'nike', NULL, '681', NULL, '6a8412cf75e16.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(146, NULL, 'efactor', NULL, '681', NULL, '6a8413e25d3c6.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(147, NULL, 'efacotr', NULL, '681', NULL, '6a84173ae36ae.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(149, NULL, 'efactor', NULL, '681', NULL, '6a841de3ecd8b.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(150, NULL, 'efactor2', NULL, '681', NULL, '6a842cb99c932.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(151, NULL, 'efactor12', NULL, '681', NULL, '6a8433bcb0561.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'fan12', 2012, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(152, NULL, 'efactor12', NULL, '681', NULL, '6a84385b0e62a.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(153, NULL, 'efactor1234', NULL, '681', NULL, '6a8439920f25b.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'fan23', 2021, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(155, NULL, 'pavan', NULL, '696', NULL, '6a8c0e4e091e6.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(156, NULL, 'efactormodal', NULL, '681', NULL, '6a8c308fa550d.webp', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(157, NULL, 'factor1234', NULL, '681', NULL, '6a8d2b5406040.webp', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(162, NULL, 'DHRIO', NULL, '660', NULL, 'brand_6aa91450ec7fb8.88940558.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'electrical', 2026, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(164, NULL, 'Eco', NULL, '707', NULL, '6aa8faa638861.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(166, NULL, 'KIOT', NULL, '660', NULL, 'brand_6aaa81908ceae2.57574411.jpeg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'mechanics', 2029, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(167, NULL, 'APPLE', NULL, '660', NULL, 'brand_6aaa7365b00423.27300653.jpg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'Mechanics', 2027, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(168, NULL, 'efactor', NULL, '681', NULL, '6aacf54b6532f.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(169, NULL, 'efactor', NULL, '681', NULL, '6aacf54da0d9f.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(170, NULL, 'efactor', NULL, '681', NULL, '6aacf553e0e60.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(171, NULL, 'shanox', NULL, '177', '23C9409E7C5A08C57E7E', '6aad12d24c046.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(172, NULL, 'VEDA', NULL, '689', '6C364F5A086A75847E7E', 'brand_6b0923896b3b45.95732251.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'Electronics', 2025, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:27:59'),
(174, NULL, 'navy fans', NULL, '707', NULL, '6ab4ec48053eb.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(175, NULL, 'rice cooker', NULL, '707', NULL, '6ab4ed7a5080d.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(176, NULL, 'brand12345', NULL, '681', NULL, '6aba0e9d72b40.jpg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(178, NULL, 'EFACTOR', NULL, '678', NULL, '6abbe06c34661.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(179, NULL, 'analogics', NULL, '660', NULL, '6abcb027c377e.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(182, NULL, 'efactorbrand25', NULL, '681', NULL, '6abdd6e860c4d.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(183, NULL, 'efacotrbrand', NULL, '681', NULL, '6abddf85d7092.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(184, NULL, 'Jewellexy', NULL, '731', NULL, '6abe458fe927a.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(185, NULL, 'ceat', NULL, '725', 'DFAB2FCEE5DB11797E7E', '6ac324c41c9e6.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:27:59'),
(186, NULL, 'dfsadsadsd', NULL, '655', NULL, '6ac32e9e734b6.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(190, NULL, 'df', NULL, '707', NULL, '6ac343f7b107c.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(191, NULL, 'fan12345', NULL, '707', NULL, '6ac3447db3ebf.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'electroins', 2022, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(192, NULL, 'sdsdsd', NULL, '707', NULL, '6ac3607d04a51.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(195, NULL, 'fan123', NULL, '681', NULL, 'brand_6ac636d6b44858.54300908.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'efactor', 2022, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(197, NULL, 'cooker', NULL, '681', NULL, '6ac639dc47a0f.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(201, NULL, 'versions', NULL, '681', NULL, '6acf0ea4e7039.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(202, NULL, 'Efactor', NULL, '739', NULL, '6ad06042cf9ba.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(203, NULL, 'FAN_7EOOO3FE', NULL, '727', NULL, '6ad1a149bf5c1.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'FAN', 2026, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(207, NULL, 'pavan', NULL, '762', '17E09C275A74891E7E7E', '6ad59bb0c9d2c.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:27:59'),
(211, NULL, 'efactorbrand', NULL, '745', NULL, '6ad8418a9875a.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'dd', 2021, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-10-27 10:37:08'),
(212, NULL, 'efactormdaol1', NULL, '745', NULL, '6ad858de0da60.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(213, NULL, 'Karat_IOT', NULL, '177', '23C9409E7C5A08C57E7E', '6ad992c83dc8c.jpeg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(214, NULL, 'zoing', NULL, '725', 'DFAB2FCEE5DB11797E7E', '6ad9b3630a046.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:27:59'),
(215, NULL, 'Efactor', NULL, '660', NULL, 'brand_6ad9e099be3350.79939631.jpeg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'Electrical', 2025, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', NULL),
(216, NULL, 'akash_defence', NULL, '725', 'DFAB2FCEE5DB11797E7E', '6adae41ec14a0.webp', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:27:59'),
(217, NULL, 'VEDA', NULL, '177', '23C9409E7C5A08C57E7E', 'brand_6adaf755125c18.81351297.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'Electronics', 2025, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(218, NULL, 'connecting.dot', NULL, '177', '23C9409E7C5A08C57E7E', '6adb175cccc1d.jpg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-10-26 11:56:58', '2026-12-22 10:25:48'),
(223, 'BR26LVSJJ52K', 'Golden Core', 'Golden Core Limited', '177', '23C9409E7C5A08C57E7E', 'files/ControlCenter/brands/logos/brand-logo-20261111054329-3ecaefb8.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', 177, '23C9409E7C5A08C57E7E', NULL, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-10-24 16:56:47', '2026-12-22 10:25:48'),
(224, 'BR26W3Z5V8AD', 'Artic Fox', 'Artic Fox Test Crop.', '177', '23C9409E7C5A08C57E7E', 'files/ControlCenter/brands/logos/brand-logo-20261118232544-9a6b1b41.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, 'prafulsshah@yahoo.com', '9391043781', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', 177, '23C9409E7C5A08C57E7E', NULL, 'active', NULL, '23C9409E7C5A08C57E7E', '2026-10-17 14:04:55', '2026-12-22 10:25:48'),
(226, 'BR26ADVAXYBY', 'THE CORE', 'THE CORE LIMITED', '815', '17BE599971659C337E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Hyderabad', 'Telangana', 'India', NULL, 'Asia/Kolkata', 815, '17BE599971659C337E7E', NULL, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-02 11:44:48', '2026-12-22 10:27:59'),
(227, 'BR26T46A378J', 'MH Enterprises', 'MH Enterprises', '794', 'E6685BF042B2A25F7E7E', 'files/ControlCenter/brands/logos/brand-logo-20261121003855-6dfa175f.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, '+91 7416669155', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', 794, 'E6685BF042B2A25F7E7E', NULL, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-02 16:18:41', '2026-12-22 10:27:59'),
(228, 'BR269RFS4LKP', 'The Blue', 'The Blue', '815', '17BE599971659C337E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Hyderabad', 'Telangana', 'India', NULL, 'Asia/Kolkata', 815, '17BE599971659C337E7E', NULL, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-03 16:13:19', '2026-12-22 12:12:42'),
(229, 'BR26V3LVNDSU', 'DHRIO', 'DHRIO', '393', 'D64FCB2FB635FA747E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Hyderabad', 'Telangana', 'India', NULL, 'Asia/Kolkata', 393, 'D64FCB2FB635FA747E7E', NULL, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-05 11:25:09', '2026-12-22 10:27:59'),
(231, NULL, 'KIOT_touch_switch', NULL, '660', NULL, '6aee9e7a36f2c.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-11-07 09:13:54', NULL),
(232, NULL, 'brandefactor', NULL, '745', NULL, '6aeeb4fbb74db.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-11-07 10:49:55', NULL),
(233, NULL, 'sas', NULL, '745', NULL, '6aeeb53850eba.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-11-07 10:50:56', NULL),
(235, NULL, 'apple', NULL, '745', NULL, '6af15f9961d63.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-11-09 11:22:25', NULL),
(236, NULL, 'skytec', NULL, '660', NULL, '6af15fc847d7c.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-11-09 11:23:12', NULL),
(237, NULL, 'DELL', NULL, '177', '23C9409E7C5A08C57E7E', 'brand_6afad5f0a1c5b2.24318628.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'laptops', 2026, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-11-10 14:29:43', '2026-12-22 10:25:48'),
(238, 'BR26VDHPCCV7', 'Gopinath Steel Industries', 'Gopinath Steel Industries LLP', '797', 'F7930AAC0FC4BD9D7E7E', 'files/ControlCenter/brands/logos/brand-logo-20261112010952-fc967064.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Hyderabad', 'Telangana', 'India', NULL, 'Asia/Kolkata', 797, 'F7930AAC0FC4BD9D7E7E', NULL, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-12 12:39:52', '2026-12-22 10:27:59'),
(239, 'BR26L9D9PWKR', 'TEST BRAND CLIENT', 'TEST BRAND CLIENT', '712', 'ED54F28260D5BD6F7E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Hyderbad', 'Telanagana', 'India', '500060', 'Asia/Kolkata', 712, 'ED54F28260D5BD6F7E7E', NULL, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 13:28:42', '2026-12-22 10:27:59'),
(241, NULL, 'SAMSUNG', NULL, '177', '23C9409E7C5A08C57E7E', '6afae1df6a97f.webp', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-11-16 16:28:39', '2026-12-22 10:25:48'),
(242, 'BR26ZFU67MKD', 'Jewellexy', 'SHREE RAJ MARKETING', '788', '072E915104EA62007E7E', 'files/ControlCenter/brands/logos/brand-logo-20261119065247-bb3fb4cc.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2-2-1109/BK/OL/EWS/MIG,PLOT :12&126 BATHAKAMMAKUNTA, Shivam Rd', NULL, 'Hyderabad', 'Telangana', 'India', '500013', 'Asia/Kolkata', 788, '072E915104EA62007E7E', NULL, 'active', '23C9409E7C5A08C57E7E', '072E915104EA62007E7E', '2026-11-19 18:02:34', '2026-12-22 10:28:00'),
(243, NULL, 'apple12', NULL, '660', NULL, '6b03f9bcee1f1.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-11-23 14:00:52', NULL),
(246, NULL, 'Apple', NULL, '765', '2775D21A558F37327E7E', '6b07b11964fae.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-11-26 09:40:01', '2026-12-22 10:27:59'),
(248, NULL, 'EFACTOR', NULL, '177', '23C9409E7C5A08C57E7E', 'brand_6b24bf47082c21.76624373.jpg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'Electronics', 2016, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-11-26 15:56:56', '2026-12-22 10:25:48'),
(249, NULL, 'DHRIO', NULL, '725', 'DFAB2FCEE5DB11797E7E', '6b0921822489b.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-11-27 11:51:54', '2026-12-22 10:27:59'),
(251, NULL, 'hjvj', NULL, '746', '101E6DBA6370A0F17E7E', 'brand_6b093e0025bfb1.23701704.jpg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'fvhn', 2006, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-11-27 13:52:27', '2026-12-22 10:27:59');
INSERT INTO `brands` (`id`, `brand_id`, `name`, `legal_name`, `user_id`, `grid_id`, `brandlogo`, `img_path`, `website_url`, `industry`, `social_media`, `server_url`, `app_download_links`, `server_name`, `server_type`, `server_creation_date`, `server_member_count`, `server_verification_status`, `server_invite_link`, `brand_description`, `key_products`, `headquarters_location`, `parent_company`, `contact_email`, `phone`, `partnerships`, `brand_category`, `year_established`, `gstin`, `tax_id`, `pan`, `aadhaar`, `gst_doc_path`, `contact_person`, `notes`, `address_line1`, `address_line2`, `city`, `state`, `country`, `pincode`, `timezone`, `current_owner_user_id`, `current_owner_grid_id`, `legacy_factor_brand_id`, `status`, `created_by_grid_id`, `updated_by_grid_id`, `created_at`, `updated_at`) VALUES
(256, NULL, 'Tulsi', NULL, '762', '17E09C275A74891E7E7E', '6b0ff148666b9.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-12-02 15:52:00', '2026-12-22 10:27:59'),
(257, NULL, 'SensorX', NULL, '742', '787A7FFBF7E5D5987E7E', 'brand_6b1926f3dc41f7.32543201.webp', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'IoT Sensors', 2026, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-12-09 15:26:02', '2026-12-22 10:27:59'),
(258, 'BR26UHMVVXTG', 'PAVAN', 'Pavan', '762', '17E09C275A74891E7E7E', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Pavan Nagapuri', NULL, 'Bapu Nagar, langar House', 'Hyderabad, Telangana', 'Hyderabad', 'Telangana', 'India', '500008', 'Asia/Kolkata', 762, '17E09C275A74891E7E7E', NULL, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 15:11:16', '2026-12-22 10:27:59'),
(259, 'BR26HJGMXGDE', 'sam', 'sampath', '763', '54CCCE186ADFE29C7E7E', 'files/ControlCenter/brands/logos/brand-logo-20261210042107-ab111e57.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', 763, '54CCCE186ADFE29C7E7E', NULL, 'active', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 15:51:07', '2026-12-22 10:27:59'),
(260, NULL, 'jp', NULL, '177', '23C9409E7C5A08C57E7E', '6b1d319b35f94.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-12-12 17:05:55', '2026-12-22 10:25:48'),
(261, NULL, 'EFR', NULL, '660', NULL, 'brand_6b20c61cbc2b19.10678737.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'Attendance', 2026, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-12-15 09:55:39', '2026-12-15 10:16:20'),
(262, NULL, 'veda', NULL, '177', '23C9409E7C5A08C57E7E', '6b221559e57d2.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-12-16 10:06:41', '2026-12-22 10:25:48'),
(275, NULL, 'Apple', NULL, '789', '5829A87288C1D35B7E7E', '6b222e25c676f.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-12-16 11:52:29', '2026-12-22 10:27:59'),
(276, NULL, 'DHRIO', NULL, '177', '23C9409E7C5A08C57E7E', 'brand_6b24c14fd76662.34812718.jpg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'Electronics', 2020, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', NULL, NULL, NULL, 'active', NULL, NULL, '2026-12-18 10:44:55', '2026-12-22 10:25:48'),
(278, 'BR26KR6NKV9U', 'EFACTOR IOE', 'FACTOR E-NOVATIONS PRIVATE LIMITED', '177', '23C9409E7C5A08C57E7E', 'files/ControlCenter/brands/logos/brand-logo-20261218053731-3044277b.png', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '', NULL, NULL, NULL, NULL, NULL, NULL, 'ERTGYHU', 1808, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'India', NULL, 'Asia/Kolkata', 177, '23C9409E7C5A08C57E7E', NULL, 'active', NULL, '23C9409E7C5A08C57E7E', '2026-12-18 10:45:54', '2026-12-22 10:25:48');

-- --------------------------------------------------------

--
-- Table structure for table `brand_owner_history`
--

CREATE TABLE `brand_owner_history` (
  `id` bigint UNSIGNED NOT NULL,
  `brand_id` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_user_id` bigint UNSIGNED DEFAULT NULL,
  `to_user_id` bigint UNSIGNED NOT NULL,
  `transfer_note` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transferred_by_user_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `brand_owner_history`
--

INSERT INTO `brand_owner_history` (`id`, `brand_id`, `from_user_id`, `to_user_id`, `transfer_note`, `transferred_by_user_id`, `created_at`) VALUES
(103, '191', 707, 2, NULL, 177, '2026-10-29 09:48:17');

-- --------------------------------------------------------

--
-- Table structure for table `software_modules`
--

CREATE TABLE `software_modules` (
  `id` bigint UNSIGNED NOT NULL,
  `module_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `module_name` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `route_url` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive','coming_soon','archived') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `access_provisioning` enum('grant_only','employee_directory') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'grant_only',
  `sort_order` int NOT NULL DEFAULT '0',
  `erp_module_id` bigint UNSIGNED DEFAULT NULL,
  `source` enum('erp','control_center') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'control_center',
  `created_by_user_id` bigint UNSIGNED DEFAULT NULL,
  `updated_by_user_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `logo_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tone` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'blue',
  `category` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'operations',
  `pinned` tinyint(1) NOT NULL DEFAULT '0',
  `is_external` tinyint(1) NOT NULL DEFAULT '0',
  `launch_url_template` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by_grid_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_by_grid_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `software_modules`
--

INSERT INTO `software_modules` (`id`, `module_key`, `module_name`, `description`, `route_url`, `status`, `access_provisioning`, `sort_order`, `erp_module_id`, `source`, `created_by_user_id`, `updated_by_user_id`, `created_at`, `updated_at`, `logo_path`, `tone`, `category`, `pinned`, `is_external`, `launch_url_template`, `created_by_grid_id`, `updated_by_grid_id`) VALUES
(1, 'grid', 'GRID', 'Manage your QR codes and smart links', NULL, 'active', 'grant_only', 1, NULL, 'control_center', 177, 177, '2026-10-26 12:57:56', '2026-12-22 12:12:42', 'files/ControlCenter/modules/logos/module-logo-20261030074520-ec54ecf6.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E'),
(2, 'visiting_card', 'Visiting Card Studio', 'Create and manage digital visiting cards', 'https://efactor.tech/visiting_card_studio.php', 'active', 'grant_only', 2, NULL, 'control_center', 177, 177, '2026-10-26 12:57:56', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030080515-ee2b5a90.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E'),
(3, 'restaurant', 'Restaurant', 'Manage menu, orders, and restaurant settings', 'restaurant-system/main', 'active', 'employee_directory', 3, NULL, 'control_center', 177, 177, '2026-10-26 12:57:56', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030080530-a5bd4374.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E'),
(4, 'hrms', 'HRMS', 'Launch HRMS, employee management, leave tracking and payroll dashboard', 'hrms/admin', 'active', 'employee_directory', 4, 1, 'erp', NULL, 177, '2026-10-14 18:11:47', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030080542-9d5ba52f.png', 'blue', 'operations', 0, 0, NULL, NULL, '23C9409E7C5A08C57E7E'),
(5, 'inventory', 'Inventory Management', 'Manage stock, warehouses, transfers, and inventory reports', 'inventory', 'active', 'employee_directory', 5, 2, 'erp', NULL, 177, '2026-10-14 18:11:47', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030080555-add93fd0.png', 'blue', 'operations', 0, 0, NULL, NULL, '23C9409E7C5A08C57E7E'),
(6, 'procurement', 'Procurement', 'Launch requisitions, approvals, vendors, RFQ, purchase orders and invoices', 'procurement/admin', 'active', 'employee_directory', 6, 3, 'erp', NULL, 177, '2026-10-14 18:11:47', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030080608-2d2465b2.png', 'blue', 'operations', 0, 0, NULL, NULL, '23C9409E7C5A08C57E7E'),
(7, 'sales_crm', 'Sales', 'Manage inquiries, opportunities, quotations, orders and collections', 'sales/admin', 'active', 'employee_directory', 7, 5, 'erp', NULL, 177, '2026-10-14 18:11:47', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030080621-fba0b5f5.png', 'blue', 'operations', 0, 0, NULL, NULL, '23C9409E7C5A08C57E7E'),
(8, 'asset_management', 'Asset Management', 'Manage asset requests, registration, assignments, transfers, maintenance and audits', 'asset-management/admin', 'active', 'employee_directory', 8, 7, 'erp', NULL, 177, '2026-10-14 18:11:47', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030080635-18ed234f.png', 'blue', 'operations', 0, 0, NULL, NULL, '23C9409E7C5A08C57E7E'),
(9, 'finance', 'Accounting & Finance', 'Manage vouchers, ledgers, reports, requests, and finance approvals', 'finance/main', 'active', 'employee_directory', 9, 4, 'erp', NULL, 177, '2026-10-14 18:11:47', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030080731-eb1f231a.png', 'blue', 'operations', 0, 0, NULL, NULL, '23C9409E7C5A08C57E7E'),
(10, 'documents', 'Document Management System', 'Manage documents, versions, approvals, e-signatures, sharing, and audit logs', 'dms', 'active', 'employee_directory', 10, 9, 'erp', NULL, 177, '2026-10-14 18:11:47', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030080821-69b954ba.png', 'blue', 'operations', 0, 0, NULL, NULL, '23C9409E7C5A08C57E7E'),
(11, 'project_management', 'Project Management', 'Plan projects, tasks, milestones, and work progress', 'project-management/admin', 'active', 'employee_directory', 11, 8, 'erp', NULL, 177, '2026-10-14 18:11:47', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030081357-2efee3b4.png', 'blue', 'operations', 0, 0, NULL, NULL, '23C9409E7C5A08C57E7E'),
(12, 'production', 'Production Management', 'Manage brands, products, models, versions, batches and item tracking', 'production-management/production', 'active', 'grant_only', 12, 6, 'erp', NULL, 177, '2026-10-14 18:11:47', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030081417-96a18723.png', 'blue', 'operations', 0, 0, NULL, NULL, '23C9409E7C5A08C57E7E'),
(13, 'manufacturing', 'Manufacturing', 'Planning, BOM, MRP, production orders, shop floor, quality and costing', 'manufacturing', 'active', 'employee_directory', 13, NULL, 'control_center', 177, 177, '2026-10-26 12:57:56', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030081431-581ff4e2.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E'),
(14, 'workhive', 'WorkHive', 'Attendance, work management, tasks, projects and employee productivity', 'work-hive/access', 'active', 'employee_directory', 14, NULL, 'control_center', 177, 177, '2026-10-26 12:57:56', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030081455-fdf5e578.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E'),
(15, 'attendance', 'Attendance', 'Launch attendance, face logs, employees and payroll dashboard', 'attendance/admin', 'active', 'employee_directory', 15, NULL, 'control_center', 177, 177, '2026-10-26 12:57:56', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030081525-51e0cf37.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E'),
(16, 'efactor_id', 'Efactor ID Assignment', 'Assign and manage Efactor IDs for users and modules', 'id-assignment', 'active', 'grant_only', 16, NULL, 'control_center', 177, 177, '2026-10-26 12:57:56', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030081724-96288f1c.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E'),
(17, 'efactor_testing', 'Efactor Testing', 'Open Efactor testing configuration and validation tools', 'items/modal_config', 'active', 'grant_only', 17, NULL, 'control_center', 177, 177, '2026-10-26 12:57:56', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030081738-3b5bac0b.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E'),
(18, 'taglink', 'TagLink', 'Manage smart tags, linked items, QR mapping and tracking connections', 'taglink', 'active', 'grant_only', 18, NULL, 'control_center', 177, 177, '2026-10-26 12:57:56', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030081757-e94e3704.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E'),
(19, 'e_label', 'Display Label', 'Design and manage electronic display labels', 'display-label', 'active', 'grant_only', 19, NULL, 'control_center', 177, 177, '2026-10-26 12:57:56', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030081829-003c2e2f.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E'),
(20, 'control_center', 'Control Center', 'Manage brands, branches, subscriptions, and module access', 'control-center', 'active', 'grant_only', 20, NULL, 'control_center', 177, 177, '2026-10-26 12:57:56', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030081849-912bd348.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E'),
(21, 'api_guide', 'API Guide', 'Open the E-Factor Developer Portal and API documentation', 'api-guide', 'active', 'grant_only', 21, NULL, 'control_center', 177, 177, '2026-10-16 14:22:19', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030081918-c1fc3b81.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E'),
(22, 'customer_support', 'Customer Support', 'Customer Support.', 'customer-support', 'active', 'employee_directory', 22, NULL, 'control_center', 177, 177, '2026-10-16 14:28:59', '2026-12-22 12:10:13', 'files/ControlCenter/modules/logos/module-logo-20261030081935-69694b4b.png', 'blue', 'operations', 0, 0, NULL, '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E');

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` bigint UNSIGNED NOT NULL,
  `brand_id` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch_id` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `module_plan_status` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `brand_id`, `branch_id`, `expires_at`, `created_at`, `updated_at`, `module_plan_status`) VALUES
(1, 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', '2027-10-29 04:28:55', '2026-07-16 15:44:54', '2026-12-22 06:42:42', '[{\"module_key\":\"api_guide\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"asset_management\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"attendance\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"control_center\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"customer_support\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"documents\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"e_label\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"efactor_id\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"efactor_testing\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"finance\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"grid\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"hrms\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"inventory\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"manufacturing\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"procurement\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"production\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"project_management\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"restaurant\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"sales_crm\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"taglink\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"visiting_card\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"workhive\",\"plan\":\"pro\",\"status\":\"active\"}]'),
(3, 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', '2027-11-04 10:31:00', '2026-11-04 10:31:38', '2026-12-22 10:25:48', '[{\"module_key\":\"api_guide\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"asset_management\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"attendance\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"control_center\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"customer_support\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"documents\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"e_label\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"efactor_id\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"efactor_testing\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"finance\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"grid\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"hrms\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"inventory\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"manufacturing\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"procurement\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"production\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"project_management\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"restaurant\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"sales_crm\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"taglink\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"visiting_card\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"workhive\",\"plan\":\"pro\",\"status\":\"active\"}]'),
(5, 'BR26V3LVNDSU', '[\"BH26L6X24VCC\"]', '2027-11-05 11:28:00', '2026-11-05 11:28:07', '2026-12-22 10:25:48', '[{\"module_key\":\"efactor_id\",\"plan\":\"pro\",\"status\":\"active\"}]'),
(6, 'BR26VDHPCCV7', '[\"BH26ALRVEA76\"]', '2027-11-12 12:42:00', '2026-11-12 12:42:31', '2026-12-22 10:25:48', '[{\"module_key\":\"hrms\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"inventory\",\"plan\":\"pro\",\"status\":\"active\"}]'),
(7, 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', '2027-11-16 13:31:00', '2026-11-16 13:31:39', '2026-12-22 10:25:48', '[{\"module_key\":\"api_guide\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"asset_management\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"attendance\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"control_center\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"customer_support\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"documents\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"e_label\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"efactor_id\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"efactor_testing\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"finance\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"grid\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"hrms\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"inventory\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"manufacturing\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"procurement\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"production\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"project_management\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"restaurant\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"sales_crm\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"taglink\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"visiting_card\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"workhive\",\"plan\":\"pro\",\"status\":\"active\"}]'),
(8, 'BR26ZFU67MKD', '[\"BH26J2FFY9ML\"]', '2027-11-19 18:05:00', '2026-11-19 18:06:06', '2026-12-22 10:25:48', '[{\"module_key\":\"hrms\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"inventory\",\"plan\":\"pro\",\"status\":\"active\"}]'),
(9, 'BR26T46A378J', '[\"BH26FFNUCNFD\"]', '2027-11-21 12:12:00', '2026-11-21 12:12:45', '2026-12-22 10:25:48', '[{\"module_key\":\"hrms\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"inventory\",\"plan\":\"pro\",\"status\":\"active\"}]'),
(10, 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', '2027-11-24 18:12:00', '2026-11-24 18:12:57', '2026-12-22 10:25:48', '[{\"module_key\":\"api_guide\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"asset_management\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"attendance\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"control_center\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"customer_support\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"documents\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"e_label\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"efactor_id\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"efactor_testing\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"finance\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"grid\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"hrms\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"inventory\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"manufacturing\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"procurement\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"production\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"project_management\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"restaurant\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"sales_crm\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"taglink\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"visiting_card\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"workhive\",\"plan\":\"pro\",\"status\":\"active\"}]'),
(11, 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', '2027-12-10 15:26:00', '2026-12-10 15:26:38', '2026-12-22 10:25:48', '[{\"module_key\":\"api_guide\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"asset_management\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"attendance\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"control_center\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"customer_support\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"documents\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"e_label\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"efactor_id\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"efactor_testing\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"finance\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"grid\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"hrms\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"inventory\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"manufacturing\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"procurement\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"production\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"project_management\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"restaurant\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"sales_crm\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"taglink\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"visiting_card\",\"plan\":\"pro\",\"status\":\"active\"},{\"module_key\":\"workhive\",\"plan\":\"pro\",\"status\":\"active\"}]'),
(12, 'BR26HJGMXGDE', '[\"BH26VPXUVDBN\"]', '2027-01-09 15:55:00', '2026-12-10 15:55:08', '2026-12-22 10:25:48', '[{\"module_key\":\"finance\",\"plan\":\"free\",\"status\":\"active\"}]');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_plan_settings`
--

CREATE TABLE `subscription_plan_settings` (
  `plan_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `meta` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `duration_days` int NOT NULL DEFAULT '30',
  `permissions_json` text COLLATE utf8mb4_unicode_ci,
  `is_deleted` tinyint NOT NULL DEFAULT '0',
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_plan_settings`
--

INSERT INTO `subscription_plan_settings` (`plan_code`, `label`, `meta`, `duration_days`, `permissions_json`, `is_deleted`, `updated_at`) VALUES
('basic', 'Basic', '90-day basic plan', 90, '{\"read\":1,\"write\":1,\"export\":0,\"api\":0,\"audit\":0}', 0, '2026-12-18 22:26:46'),
('free', 'Free', '30-day free plan', 30, '{\"read\":1,\"write\":0,\"export\":0,\"api\":0,\"audit\":0}', 0, '2026-12-18 22:26:46'),
('pro', 'Pro', '365-day pro plan', 365, '{\"read\":1,\"write\":1,\"export\":1,\"api\":1,\"audit\":1}', 0, '2026-12-18 22:26:46');

-- --------------------------------------------------------

--
-- Table structure for table `user_module_access`
--

CREATE TABLE `user_module_access` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `grid_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand_id` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch_id` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `module_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `access_status` enum('active','inactive','suspended','removed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `access_level` enum('owner','admin','manager','operator','viewer','restricted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'viewer',
  `created_by_grid_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_by_grid_id` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_module_access`
--

INSERT INTO `user_module_access` (`id`, `user_id`, `grid_id`, `brand_id`, `branch_id`, `module_key`, `access_status`, `access_level`, `created_by_grid_id`, `updated_by_grid_id`, `created_at`, `updated_at`) VALUES
(35, 354, NULL, 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'taglink', 'active', 'viewer', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-10-28 09:08:06', '2026-12-22 10:25:48'),
(36, 354, NULL, 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'production', 'active', 'viewer', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-10-28 09:08:06', '2026-12-22 10:25:48'),
(37, 354, NULL, 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'grid', 'active', 'viewer', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-10-28 09:08:06', '2026-12-22 10:25:48'),
(38, 354, NULL, 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'restaurant', 'active', 'viewer', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-10-28 09:08:06', '2026-12-22 10:25:48'),
(68, 393, 'D64FCB2FB635FA747E7E', 'BR26V3LVNDSU', '[\"BH26L6X24VCC\"]', 'efactor_id', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-04 23:58:49', '2026-12-22 06:42:42'),
(71, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'grid', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(72, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'visiting_card', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(73, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'restaurant', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(74, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'hrms', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(75, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'inventory', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(76, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'procurement', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(77, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'sales_crm', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(78, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'asset_management', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(79, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'finance', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(80, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'documents', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(81, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'project_management', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(82, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'production', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(83, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'manufacturing', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(84, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'workhive', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(85, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'attendance', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(86, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'efactor_id', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(87, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'efactor_testing', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(88, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'taglink', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(89, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'e_label', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(90, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'control_center', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(92, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'customer_support', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 03:07:35', '2026-12-22 10:25:48'),
(94, 177, '23C9409E7C5A08C57E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'api_guide', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-11 05:32:58', '2026-12-22 10:25:48'),
(101, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'grid', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(102, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'visiting_card', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(103, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'restaurant', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(104, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'hrms', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(105, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'inventory', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(106, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'procurement', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(107, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'sales_crm', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(108, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'asset_management', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(109, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'finance', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(110, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'documents', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(111, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'project_management', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(112, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'production', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(113, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'manufacturing', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(114, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'workhive', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(115, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'attendance', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(116, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'efactor_id', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(117, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'efactor_testing', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(118, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'taglink', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(119, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'e_label', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(120, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'control_center', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(121, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'api_guide', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(122, 712, 'ED54F28260D5BD6F7E7E', 'BR26L9D9PWKR', '[\"BH26WUD3ZJAV\"]', 'customer_support', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-16 02:02:21', '2026-12-22 10:27:59'),
(123, 675, 'F21FDC74AC4A986E7E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\"]', 'hrms', 'active', '', NULL, NULL, '2026-11-19 11:38:14', '2026-12-22 10:27:59'),
(124, 675, 'F21FDC74AC4A986E7E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-19 11:39:32', '2026-12-22 10:27:59'),
(125, 788, '072E915104EA62007E7E', 'BR26ZFU67MKD', '[\"BH26J2FFY9ML\"]', 'hrms', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-19 06:50:01', '2026-12-22 10:27:59'),
(126, 788, '072E915104EA62007E7E', 'BR26ZFU67MKD', '[\"BH26J2FFY9ML\"]', 'inventory', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-19 06:50:01', '2026-12-22 10:27:59'),
(127, 794, 'E6685BF042B2A25F7E7E', 'BR26T46A378J', '[\"BH26FFNUCNFD\"]', 'hrms', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-21 00:43:22', '2026-12-22 10:27:59'),
(128, 794, 'E6685BF042B2A25F7E7E', 'BR26T46A378J', '[\"BH26FFNUCNFD\"]', 'inventory', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-21 00:43:22', '2026-12-22 10:27:59'),
(129, 776, '60710EDF033393967E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\"]', 'hrms', 'active', '', NULL, NULL, '2026-11-21 13:18:18', '2026-12-22 10:27:59'),
(130, 795, '58476D0E00D2E4E07E7E', 'BR26T46A378J', '[\"BH26FFNUCNFD\"]', 'hrms', 'active', '', 'E6685BF042B2A25F7E7E', 'E6685BF042B2A25F7E7E', '2026-11-21 15:12:01', '2026-12-22 10:27:59'),
(131, 659, '03179AE7E9C70AD77E7E', 'BR26T46A378J', '[\"BH26FFNUCNFD\"]', 'hrms', 'removed', '', 'E6685BF042B2A25F7E7E', 'E6685BF042B2A25F7E7E', '2026-11-21 15:35:14', '2026-12-22 10:27:59'),
(132, 243, 'BB6005A7CB3EB9EA7E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'inventory', 'active', 'operator', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-23 12:09:24', '2026-12-22 10:25:49'),
(133, 797, 'F7930AAC0FC4BD9D7E7E', 'BR26VDHPCCV7', '[\"BH26ALRVEA76\"]', 'hrms', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-23 04:07:30', '2026-12-22 10:27:59'),
(134, 797, 'F7930AAC0FC4BD9D7E7E', 'BR26VDHPCCV7', '[\"BH26ALRVEA76\"]', 'inventory', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-23 04:07:30', '2026-12-22 10:27:59'),
(136, 776, '60710EDF033393967E7E', 'BR26W3Z5V8AD', '[\"BH268666XV85\",\"BH2694RPE5FP\",\"BH26DLHS95Z5\",\"BH26E6Y2K6KY\",\"BH26NDX76FG5\"]', 'api_guide', 'active', 'operator', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-23 17:39:30', '2026-12-22 10:27:59'),
(137, 776, '60710EDF033393967E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'api_guide', 'active', 'viewer', NULL, NULL, '2026-11-23 18:04:41', '2026-12-22 10:27:59'),
(138, 709, 'C4282C5922100EC97E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'api_guide', 'active', 'viewer', NULL, NULL, '2026-11-23 18:17:00', '2026-12-22 10:27:59'),
(140, 303, 'CD695553A4D46FC27E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-24 14:18:35', '2026-12-22 10:25:49'),
(141, 240, 'C29F972B56ED34CC7E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-24 14:19:42', '2026-12-22 10:25:49'),
(142, 743, '7E76989DF716FB897E7E', 'BR26VDHPCCV7', '[\"BH26ALRVEA76\"]', 'hrms', 'active', '', 'F7930AAC0FC4BD9D7E7E', 'F7930AAC0FC4BD9D7E7E', '2026-11-24 14:34:34', '2026-12-22 10:27:59'),
(143, 226, '8EADD7133EC80FEE7E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-24 16:34:00', '2026-12-22 10:25:49'),
(144, 177, '23C9409E7C5A08C57E7E', 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'hrms', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-24 06:43:46', '2026-12-22 10:25:49'),
(145, 675, 'F21FDC74AC4A986E7E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'sales_crm', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-24 23:05:29', '2026-12-22 10:27:59'),
(146, 675, 'F21FDC74AC4A986E7E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'inventory', 'active', 'operator', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-25 11:18:00', '2026-12-22 10:27:59'),
(147, 795, '58476D0E00D2E4E07E7E', 'BR26T46A378J', '[\"BH26FFNUCNFD\"]', 'inventory', 'active', 'admin', 'E6685BF042B2A25F7E7E', 'E6685BF042B2A25F7E7E', '2026-11-25 13:17:18', '2026-12-22 10:27:59'),
(148, 293, '6D992609E94FC4067E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-27 11:06:12', '2026-12-22 10:25:49'),
(149, 725, 'DFAB2FCEE5DB11797E7E', 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'production', 'active', 'viewer', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-27 00:17:40', '2026-12-22 10:27:59'),
(150, 725, 'DFAB2FCEE5DB11797E7E', 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'efactor_id', 'active', 'viewer', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-27 00:17:40', '2026-12-22 10:27:59'),
(151, 689, '6C364F5A086A75847E7E', 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'production', 'active', 'viewer', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-27 00:19:29', '2026-12-22 10:27:59'),
(152, 689, '6C364F5A086A75847E7E', 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'efactor_id', 'active', 'viewer', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-11-27 00:19:29', '2026-12-22 10:27:59'),
(154, 812, NULL, 'BR26ZFU67MKD', '[\"BH26J2FFY9ML\"]', 'hrms', 'active', '', '072E915104EA62007E7E', '072E915104EA62007E7E', '2026-11-28 13:36:51', '2026-12-22 10:27:59'),
(155, 790, '53ECA535951A594D7E7E', 'BR26ZFU67MKD', '[\"BH26J2FFY9ML\"]', 'hrms', 'active', 'operator', '072E915104EA62007E7E', '072E915104EA62007E7E', '2026-11-28 13:46:43', '2026-12-22 10:27:59'),
(156, 812, NULL, 'BR26ZFU67MKD', '[\"BH26J2FFY9ML\"]', 'inventory', 'active', 'admin', '072E915104EA62007E7E', '072E915104EA62007E7E', '2026-11-30 12:54:14', '2026-12-22 10:27:59'),
(157, 675, 'F21FDC74AC4A986E7E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\"]', 'customer_support', 'active', 'operator', NULL, NULL, '2026-11-30 17:18:20', '2026-12-22 10:27:59'),
(158, 813, '598CCCDBA4A782467E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-01 16:14:42', '2026-12-22 10:27:59'),
(159, 766, 'A47BA2B7EEBDFAB37E7E', 'BR26T46A378J', '[\"BH26FFNUCNFD\"]', 'hrms', 'active', '', 'E6685BF042B2A25F7E7E', 'E6685BF042B2A25F7E7E', '2026-12-03 11:42:13', '2026-12-22 10:27:59'),
(160, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'grid', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(161, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'visiting_card', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(162, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'restaurant', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(163, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'hrms', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(164, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'inventory', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(165, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'procurement', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(166, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'sales_crm', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(167, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'asset_management', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(168, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'finance', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(169, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'documents', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(170, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'project_management', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(171, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'production', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(172, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'manufacturing', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(173, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'workhive', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(174, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'attendance', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(175, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'efactor_id', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(176, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'efactor_testing', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(177, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'taglink', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(178, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'e_label', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(179, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'control_center', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(180, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'api_guide', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(181, 815, '17BE599971659C337E7E', 'BR269RFS4LKP', '[\"BH2632W6LLDY\",\"BH26KPNRXLE8\"]', 'customer_support', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-03 05:29:01', '2026-12-22 10:27:59'),
(185, 763, '54CCCE186ADFE29C7E7E', 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-05 16:34:07', '2026-12-22 10:27:59'),
(186, 762, '17E09C275A74891E7E7E', 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-05 16:42:54', '2026-12-22 10:27:59'),
(189, 186, 'B8BA6F011EA7D7F37E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'api_guide', 'active', 'operator', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-08 13:01:28', '2026-12-22 10:25:49'),
(190, 746, '101E6DBA6370A0F17E7E', 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-09 11:43:26', '2026-12-22 10:27:59'),
(191, 178, '978B5396EA27D8387E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'api_guide', 'active', 'operator', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-09 14:08:18', '2026-12-22 10:27:59'),
(192, 781, 'DBA244A1F8F6630B7E7E', 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-09 16:46:07', '2026-12-22 10:27:59'),
(194, 763, '54CCCE186ADFE29C7E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 11:26:42', '2026-12-22 10:27:59'),
(195, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'grid', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(196, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'visiting_card', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(197, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'restaurant', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(198, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'hrms', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(199, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'inventory', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(200, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'procurement', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(201, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'sales_crm', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(202, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'asset_management', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(203, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'finance', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(204, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'documents', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(205, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'project_management', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(206, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'production', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(207, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'manufacturing', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(208, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'workhive', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(209, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'attendance', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(210, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'efactor_id', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(211, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'efactor_testing', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(212, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'taglink', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(213, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'e_label', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(214, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'control_center', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(215, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'api_guide', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(216, 762, '17E09C275A74891E7E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'customer_support', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:03:07', '2026-12-22 10:27:59'),
(217, 815, '17BE599971659C337E7E', 'BR26UHMVVXTG', '[\"BH2623RY96KD\"]', 'sales_crm', 'active', 'manager', '17E09C275A74891E7E7E', '17E09C275A74891E7E7E', '2026-12-10 15:37:37', '2026-12-22 10:27:59'),
(218, 763, '54CCCE186ADFE29C7E7E', 'BR26HJGMXGDE', '[\"BH26VPXUVDBN\"]', 'finance', 'active', 'owner', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-10 04:27:06', '2026-12-22 10:27:59'),
(220, 819, NULL, 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-12 15:22:53', '2026-12-22 10:25:49'),
(221, 762, '17E09C275A74891E7E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-14 12:47:00', '2026-12-22 10:27:59'),
(222, 800, 'A84578413F8F7A0A7E7E', 'BR26T46A378J', '[\"BH26FFNUCNFD\"]', 'hrms', 'active', '', 'E6685BF042B2A25F7E7E', 'E6685BF042B2A25F7E7E', '2026-12-14 15:18:25', '2026-12-22 10:27:59'),
(223, 351, '7A7A96928D234DB67E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-14 16:53:06', '2026-12-22 10:27:59'),
(224, 722, '4475521C221F518F7E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', 'F21FDC74AC4A986E7E7E', 'F21FDC74AC4A986E7E7E', '2026-12-17 11:04:17', '2026-12-22 10:27:59'),
(225, 824, '3351313724B7AF2F7E7E', 'BR26VDHPCCV7', '[\"BH26ALRVEA76\"]', 'hrms', 'active', '', '7E76989DF716FB897E7E', '7E76989DF716FB897E7E', '2026-12-17 12:19:03', '2026-12-22 10:27:59'),
(226, 819, NULL, 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-17 13:02:36', '2026-12-22 10:25:49'),
(227, 827, '130C8B807C071AA77E7E', 'BR26VDHPCCV7', '[\"BH26ALRVEA76\"]', 'hrms', 'active', '', '7E76989DF716FB897E7E', '7E76989DF716FB897E7E', '2026-12-17 16:44:14', '2026-12-22 10:27:59'),
(228, 742, '787A7FFBF7E5D5987E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-19 10:55:36', '2026-12-22 10:27:59'),
(229, 821, NULL, 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-19 10:55:36', '2026-12-22 10:25:49'),
(230, 765, '2775D21A558F37327E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-19 10:55:36', '2026-12-22 10:27:59'),
(231, 828, '0AE4B7B9B11D54267E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-19 10:55:39', '2026-12-22 10:27:59'),
(232, 716, 'BF88E23CBA5BE1B57E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-19 10:55:46', '2026-12-22 10:27:59'),
(233, 830, 'A2A8CEE378A941CE7E7E', 'BR26VDHPCCV7', '[\"BH26ALRVEA76\"]', 'hrms', 'active', '', '7E76989DF716FB897E7E', '7E76989DF716FB897E7E', '2026-12-19 12:59:13', '2026-12-22 10:27:59'),
(234, 821, NULL, 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-19 15:35:53', '2026-12-22 10:25:49'),
(235, 765, '2775D21A558F37327E7E', 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-19 15:40:24', '2026-12-22 10:27:59'),
(236, 716, 'BF88E23CBA5BE1B57E7E', 'BR26KR6NKV9U', '[\"BH26Z47CBPC8\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-19 15:43:05', '2026-12-22 10:27:59'),
(237, 831, '676422CAF9595B227E7E', 'BR26VDHPCCV7', '[\"BH26ALRVEA76\"]', 'hrms', 'active', '', '7E76989DF716FB897E7E', '7E76989DF716FB897E7E', '2026-12-19 16:16:51', '2026-12-22 10:27:59'),
(238, 762, '17E09C275A74891E7E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'inventory', 'active', 'admin', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-21 16:10:44', '2026-12-22 10:27:59'),
(239, 789, '5829A87288C1D35B7E7E', 'BR26W3Z5V8AD', '[\"BH26NDX76FG5\"]', 'hrms', 'active', '', '23C9409E7C5A08C57E7E', '23C9409E7C5A08C57E7E', '2026-12-21 17:15:29', '2026-12-22 10:27:59'),
(240, 832, 'F1A6C837FB5F95E67E7E', 'BR26VDHPCCV7', '[\"BH26ALRVEA76\"]', 'hrms', 'active', '', '7E76989DF716FB897E7E', '7E76989DF716FB897E7E', '2026-12-21 17:38:35', '2026-12-22 10:27:59');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `access`
--
ALTER TABLE `access`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_access_user` (`user_id`),
  ADD KEY `idx_access_status` (`access_status`),
  ADD KEY `idx_access_brand` (`brand_id`),
  ADD KEY `idx_access_user_brand` (`user_id`,`brand_id`),
  ADD KEY `idx_access_grid_brand` (`grid_id`,`brand_id`);

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_branches_brand_code` (`brand_id`,`branch_code`),
  ADD UNIQUE KEY `uk_branches_branch_code` (`branch_code`),
  ADD KEY `idx_branches_status` (`status`),
  ADD KEY `idx_branches_brand` (`brand_id`);

--
-- Indexes for table `brands`
--
ALTER TABLE `brands`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_brands_brand_id` (`brand_id`),
  ADD KEY `idx_brands_status` (`status`),
  ADD KEY `idx_brands_owner` (`current_owner_user_id`),
  ADD KEY `idx_brands_owner_grid` (`current_owner_grid_id`);

--
-- Indexes for table `brand_owner_history`
--
ALTER TABLE `brand_owner_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_brand_owner_history_brand` (`brand_id`),
  ADD KEY `idx_brand_owner_history_to` (`to_user_id`),
  ADD KEY `idx_brand_owner_history_created` (`created_at`);

--
-- Indexes for table `software_modules`
--
ALTER TABLE `software_modules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_software_modules_key` (`module_key`),
  ADD KEY `idx_software_modules_status` (`status`),
  ADD KEY `idx_software_modules_sort` (`sort_order`),
  ADD KEY `idx_software_modules_provisioning` (`access_provisioning`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_subscriptions_expires_at` (`expires_at`),
  ADD KEY `idx_subscriptions_brand` (`brand_id`);

--
-- Indexes for table `subscription_plan_settings`
--
ALTER TABLE `subscription_plan_settings`
  ADD PRIMARY KEY (`plan_code`);

--
-- Indexes for table `user_module_access`
--
ALTER TABLE `user_module_access`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_uma_user_brand_module` (`user_id`,`brand_id`,`module_key`),
  ADD KEY `idx_uma_user` (`user_id`),
  ADD KEY `idx_uma_brand` (`brand_id`),
  ADD KEY `idx_uma_module` (`module_key`),
  ADD KEY `idx_uma_status` (`access_status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `access`
--
ALTER TABLE `access`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `brands`
--
ALTER TABLE `brands`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=279;

--
-- AUTO_INCREMENT for table `brand_owner_history`
--
ALTER TABLE `brand_owner_history`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=104;

--
-- AUTO_INCREMENT for table `software_modules`
--
ALTER TABLE `software_modules`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `user_module_access`
--
ALTER TABLE `user_module_access`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=241;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
