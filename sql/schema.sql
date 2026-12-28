
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `bank_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bank_details` (
  `tenant_id` int(11) NOT NULL,
  `ac_holder` varchar(150) DEFAULT '',
  `bank_name` varchar(150) DEFAULT '',
  `ac_no` varchar(60) DEFAULT '',
  `ifsc` varchar(30) DEFAULT '',
  `branch` varchar(150) DEFAULT '',
  `upi_qr` varchar(255) DEFAULT '',
  PRIMARY KEY (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `default_unit` varchar(30) DEFAULT 'Nos',
  `default_gst` decimal(6,2) DEFAULT 0.00,
  `sort` int(11) DEFAULT 0,
  `active` tinyint(4) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `company_profile`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `company_profile` (
  `tenant_id` int(11) NOT NULL,
  `logo` varchar(255) DEFAULT '',
  `tagline` varchar(250) DEFAULT '',
  `phone` varchar(60) DEFAULT '',
  `email` varchar(150) DEFAULT '',
  `website` varchar(150) DEFAULT '',
  `head_office` text DEFAULT NULL,
  `branch_address` text DEFAULT NULL,
  `gstin` varchar(40) DEFAULT '',
  `signature_img` varchar(255) DEFAULT '',
  `intro_text` text DEFAULT NULL,
  PRIMARY KEY (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `kit_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kit_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kit_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `description` varchar(255) DEFAULT '',
  `spec` varchar(200) DEFAULT '',
  `qty` decimal(10,2) DEFAULT 1.00,
  `unit` varchar(30) DEFAULT 'Nos',
  `rate` decimal(12,2) DEFAULT 0.00,
  `warranty` varchar(255) DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `kit_id` (`kit_id`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `kits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `active` tinyint(4) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `brand` varchar(150) DEFAULT '',
  `spec` varchar(200) DEFAULT '',
  `unit` varchar(30) DEFAULT 'Nos',
  `base_price` decimal(12,2) DEFAULT 0.00,
  `gst_pct` decimal(6,2) DEFAULT 0.00,
  `warranty` varchar(255) DEFAULT '',
  `active` tinyint(4) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `category_id` (`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `project_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `project_photos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `image` varchar(255) DEFAULT '',
  `caption` varchar(200) DEFAULT '',
  `sort` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `proposal_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `proposal_settings` (
  `tenant_id` int(11) NOT NULL,
  `prefix` varchar(60) DEFAULT 'SQ',
  `validity_days` int(11) DEFAULT 7,
  `gst_mode` varchar(20) DEFAULT 'composite_8_9',
  `gst_rate` decimal(6,2) DEFAULT 8.90,
  `cgst_split` tinyint(4) DEFAULT 1,
  `milestones` text DEFAULT NULL,
  `req_docs` text DEFAULT NULL,
  `tnc` text DEFAULT NULL,
  `show_intro` tinyint(4) DEFAULT 1,
  `show_tech` tinyint(4) DEFAULT 1,
  `show_depr` tinyint(4) DEFAULT 0,
  `show_photos` tinyint(4) DEFAULT 1,
  `show_reviews` tinyint(4) DEFAULT 1,
  `show_dos` tinyint(4) DEFAULT 1,
  `show_branch` tinyint(4) DEFAULT 1,
  `show_terms` tinyint(4) DEFAULT 1,
  `show_docs` tinyint(4) DEFAULT 1,
  `show_sign` tinyint(4) DEFAULT 1,
  `scope_vendor` text DEFAULT NULL,
  `scope_customer` text DEFAULT NULL,
  `dos_text` text DEFAULT NULL,
  `reviews_text` text DEFAULT NULL,
  `onboarding_done` tinyint(4) DEFAULT 0,
  `theme_color` varchar(9) DEFAULT '#0f766e',
  `theme_accent` varchar(9) DEFAULT '#f59e0b',
  `font_family` varchar(60) DEFAULT 'Inter',
  `show_process` tinyint(4) DEFAULT 1,
  `show_logo` tinyint(4) NOT NULL DEFAULT 1,
  `show_name` tinyint(4) NOT NULL DEFAULT 1,
  PRIMARY KEY (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quote_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quote_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `quote_id` int(11) NOT NULL,
  `sr` int(11) DEFAULT 1,
  `description` varchar(255) DEFAULT '',
  `spec` varchar(200) DEFAULT '',
  `qty` decimal(10,2) DEFAULT 1.00,
  `unit` varchar(30) DEFAULT 'Nos',
  `brand` varchar(150) DEFAULT '',
  `warranty` varchar(255) DEFAULT '',
  `rate` decimal(12,2) DEFAULT 0.00,
  `amount` decimal(12,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `quote_id` (`quote_id`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `quotes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quotes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `offer_no` varchar(80) DEFAULT '',
  `mode` varchar(20) DEFAULT 'residential',
  `version` int(11) DEFAULT 1,
  `parent_id` int(11) DEFAULT 0,
  `customer_name` varchar(150) DEFAULT '',
  `mobile` varchar(30) DEFAULT '',
  `city_site` varchar(200) DEFAULT '',
  `bill_ref` varchar(150) DEFAULT '',
  `system_kw` decimal(10,2) DEFAULT 0.00,
  `panel_count` int(11) DEFAULT 0,
  `cleaning_freq` varchar(30) DEFAULT '',
  `cleaning_rate` decimal(12,2) DEFAULT 0.00,
  `avg_bill` decimal(12,2) DEFAULT 0.00,
  `annual_saving` decimal(12,2) DEFAULT 0.00,
  `status` varchar(20) DEFAULT 'draft',
  `followup_date` date DEFAULT NULL,
  `internal_note` text DEFAULT NULL,
  `quote_date` date DEFAULT NULL,
  `validity_days` int(11) DEFAULT 7,
  `gst_mode` varchar(20) DEFAULT 'composite_8_9',
  `gst_rate` decimal(6,2) DEFAULT 0.00,
  `cgst_split` tinyint(4) DEFAULT 1,
  `meter_mode` varchar(20) DEFAULT 'included',
  `meter_charge` decimal(12,2) DEFAULT 0.00,
  `discount` decimal(12,2) DEFAULT 0.00,
  `central_enabled` tinyint(4) DEFAULT 0,
  `central_amt` decimal(12,2) DEFAULT 0.00,
  `state_enabled` tinyint(4) DEFAULT 0,
  `state_amt` decimal(12,2) DEFAULT 0.00,
  `base_cost` decimal(12,2) DEFAULT 0.00,
  `gst_amt` decimal(12,2) DEFAULT 0.00,
  `other_amt` decimal(12,2) DEFAULT 0.00,
  `grand_total` decimal(12,2) DEFAULT 0.00,
  `net_cost` decimal(12,2) DEFAULT 0.00,
  `chk_intro` tinyint(4) DEFAULT 1,
  `chk_tech` tinyint(4) DEFAULT 1,
  `chk_depr` tinyint(4) DEFAULT 0,
  `chk_photos` tinyint(4) DEFAULT 1,
  `chk_reviews` tinyint(4) DEFAULT 1,
  `chk_dos` tinyint(4) DEFAULT 1,
  `chk_branch` tinyint(4) DEFAULT 1,
  `chk_terms` tinyint(4) DEFAULT 1,
  `chk_docs` tinyint(4) DEFAULT 1,
  `chk_sign` tinyint(4) DEFAULT 1,
  `chk_central` tinyint(4) DEFAULT 1,
  `chk_state` tinyint(4) DEFAULT 1,
  `photo_ids` varchar(500) DEFAULT '',
  `share_token` varchar(40) DEFAULT '',
  `created_by` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `customer_gstin` varchar(40) DEFAULT '',
  `q_scope_vendor` text DEFAULT NULL,
  `q_scope_customer` text DEFAULT NULL,
  `q_milestones` text DEFAULT NULL,
  `q_tnc` text DEFAULT NULL,
  `q_dos` text DEFAULT NULL,
  `chk_process` tinyint(4) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `subsidy_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subsidy_rules` (
  `tenant_id` int(11) NOT NULL,
  `central_enabled` tinyint(4) DEFAULT 1,
  `central_per_kw` decimal(12,2) DEFAULT 78000.00,
  `central_cap` decimal(12,2) DEFAULT 78000.00,
  `state_enabled` tinyint(4) DEFAULT 0,
  `state_name` varchar(100) DEFAULT '',
  `state_slabs` text DEFAULT NULL,
  `state_note` text DEFAULT NULL,
  PRIMARY KEY (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tenants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tenants` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `owner_name` varchar(150) DEFAULT '',
  `email` varchar(150) DEFAULT '',
  `mobile` varchar(30) DEFAULT '',
  `account_type` enum('trial','active') DEFAULT 'trial',
  `trial_expiry` date DEFAULT NULL,
  `quote_limit` int(11) DEFAULT 10,
  `status` enum('active','suspended') DEFAULT 'active',
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) DEFAULT NULL,
  `name` varchar(150) DEFAULT '',
  `email` varchar(150) DEFAULT NULL,
  `mobile` varchar(30) DEFAULT '',
  `password_hash` varchar(255) DEFAULT '',
  `role` enum('super','admin','staff') DEFAULT 'admin',
  `max_discount_pct` decimal(6,2) DEFAULT 0.00,
  `status` tinyint(4) DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_expiry` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

