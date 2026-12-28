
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

LOCK TABLES `bank_details` WRITE;
/*!40000 ALTER TABLE `bank_details` DISABLE KEYS */;
INSERT INTO `bank_details` VALUES (1,'Green Rays Solar Pvt Ltd','HDFC Bank','50200012345678','HDFC0001234','Iscon Cross Road, Ahmedabad',''),(2,'CWC','UBI','123321233212','123321','NIKOL','');
/*!40000 ALTER TABLE `bank_details` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (8,2,'Solar panel','kW',18.00,1,1),(9,1,'Solar Panel','Nos',0.00,1,1),(10,1,'Inverter','Nos',0.00,2,1),(11,1,'Structure','kW',18.00,3,1),(12,1,'ACDB/DCDB','Set',18.00,4,1),(13,1,'Cable/Wiring','Meter',18.00,5,1),(14,1,'Earthing','Set',18.00,6,1),(15,1,'Installation','kW',18.00,7,1),(16,1,'Battery','Nos',18.00,8,1),(17,1,'EV Charger','Nos',18.00,9,1),(18,1,'Solar Cleaning','Nos',18.00,10,1),(19,1,'Solar Water Pump','Set',0.00,11,1),(20,1,'Street Light','Nos',18.00,12,1);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `company_profile` WRITE;
/*!40000 ALTER TABLE `company_profile` DISABLE KEYS */;
INSERT INTO `company_profile` VALUES (1,'','Powering Homes & Businesses with Clean Energy','+91 98765 43210','info@greenrayssolar.in','www.greenrayssolar.in','Green Rays Solar, 401, Solar Tower, Opp. Iscon Cross Road, S.G. Highway, Ahmedabad, Gujarat - 380015','Branch Office: 12, Shanti Complex, Ring Road, Surat, Gujarat - 395007\nBranch Office: 8, Kalawad Road, Rajkot, Gujarat - 360005','24ABCDE1234F1Z5','','Green Rays Solar is an MNRE-empanelled solar EPC company delivering turnkey rooftop and ground-mount solar power systems across Gujarat and India. With 850+ installations totalling 12 MW+, we handle design, supply, installation, net-metering and O&M under one roof.\n\nWhat we offer: Rooftop on-grid & hybrid systems, commercial & industrial plants, solar water pumps, street lighting, battery storage and AMC services.\n\nSectors served: Residential societies, villas & bungalows, schools & colleges, hospitals, hotels, textile & manufacturing industries and government buildings.'),(2,'uploads/2/logo_1798439307_56b46e41.webp','SOLAR EVERYWHERE','','','https://creativewebcrafters.in','A-505 SHAHJANAD GREEN OPP PRATISHTA BANGLOWS NIKOL','','27AABCS1429B1Z5','uploads/2/sign_1798439307_34668f1d.png','');
/*!40000 ALTER TABLE `company_profile` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `kit_items` WRITE;
/*!40000 ALTER TABLE `kit_items` DISABLE KEYS */;
INSERT INTO `kit_items` VALUES (7,2,NULL,'Solar Panel','Adani 540-555W Mono PERC Bifacial',6.00,'Nos',14500.00,'12 Yrs Mfg / 30 Yrs Performance'),(8,2,NULL,'Inverter','Growatt 3kW On-Grid String Inverter',1.00,'Nos',24500.00,'5 Yrs Warranty'),(9,2,NULL,'Structure','GI Elevated Structure (Residential 3-5kW)',3.00,'kW',4500.00,'10 Yrs Warranty'),(10,2,NULL,'ACDB/DCDB','ACDB-DCDB Set (up to 5kW) IP65',1.00,'Set',6500.00,'5 Yrs Warranty'),(11,2,NULL,'Cable/Wiring','Polycab DC Solar Cable 4 sqmm',60.00,'Meter',120.00,'25 Yrs Warranty'),(12,2,NULL,'Earthing','Copper Bonded Earthing Kit',1.00,'Set',3500.00,'10 Yrs Warranty'),(13,2,NULL,'Installation','Installation & Commissioning (Residential)',3.00,'kW',2500.00,'5 Yrs Workmanship'),(14,3,NULL,'Solar Panel','Waaree 550W Bifacial Dual Glass',9.00,'Nos',14800.00,'12 Yrs Mfg / 30 Yrs Performance'),(15,3,NULL,'Inverter','Sungrow SG5.0RT 5kW String Inverter',1.00,'Nos',34500.00,'5 Yrs Warranty'),(16,3,NULL,'Structure','GI Elevated Structure (Residential 3-5kW)',5.00,'kW',4500.00,'10 Yrs Warranty'),(17,3,NULL,'ACDB/DCDB','Havells ACDB-DCDB Set (up to 10kW)',1.00,'Set',8500.00,'5 Yrs Warranty'),(18,3,NULL,'Cable/Wiring','Polycab DC Solar Cable 4 sqmm',100.00,'Meter',120.00,'25 Yrs Warranty'),(19,3,NULL,'Earthing','Copper Bonded Earthing Kit',1.00,'Set',3500.00,'10 Yrs Warranty'),(20,3,NULL,'Earthing','Lightning Arrester Kit',1.00,'Set',6500.00,'10 Yrs Warranty'),(21,3,NULL,'Installation','Installation & Commissioning (Residential)',5.00,'kW',2500.00,'5 Yrs Workmanship'),(22,4,NULL,'Solar Panel','Waaree 550W Bifacial Dual Glass',91.00,'Nos',14800.00,'12 Yrs Mfg / 30 Yrs Performance'),(23,4,NULL,'Inverter','Sungrow SG50CX 50kW String Inverter',1.00,'Nos',185000.00,'5 Yrs Warranty'),(24,4,NULL,'Structure','GI Elevated Structure (Commercial Hot Dip Galvanized)',50.00,'kW',4000.00,'10 Yrs Warranty'),(25,4,NULL,'ACDB/DCDB','ACDB-DCDB Set (up to 50kW)',1.00,'Set',22000.00,'5 Yrs Warranty'),(26,4,NULL,'Cable/Wiring','Polycab DC Solar Cable 4 sqmm',800.00,'Meter',120.00,'25 Yrs Warranty'),(27,4,NULL,'Cable/Wiring','Polycab AC Cable 6 sqmm 3 Core',120.00,'Meter',150.00,'25 Yrs Warranty'),(28,4,NULL,'Earthing','Copper Bonded Earthing Kit',2.00,'Set',3500.00,'10 Yrs Warranty'),(29,4,NULL,'Earthing','Lightning Arrester Kit',2.00,'Set',6500.00,'10 Yrs Warranty'),(30,4,NULL,'Installation','Installation & Commissioning (Commercial)',50.00,'kW',2000.00,'5 Yrs Workmanship');
/*!40000 ALTER TABLE `kit_items` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `kits` WRITE;
/*!40000 ALTER TABLE `kits` DISABLE KEYS */;
INSERT INTO `kits` VALUES (2,1,'3 kW Residential Kit',1),(3,1,'5 kW Residential Kit',1),(4,1,'50 kW Commercial Kit',1);
/*!40000 ALTER TABLE `kits` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (11,2,8,'VARI','540','Nos',40000.00,18.00,'8 years',1),(12,1,9,'Adani','540-555W Mono PERC Bifacial','Nos',14500.00,0.00,'12 Yrs Mfg / 30 Yrs Performance',1),(13,1,9,'Waaree','550W Bifacial Dual Glass','Nos',14800.00,0.00,'12 Yrs Mfg / 30 Yrs Performance',1),(14,1,9,'Vikram Solar','555W Somera N-Type TopCon','Nos',15200.00,0.00,'12 Yrs Mfg / 30 Yrs Performance',1),(15,1,9,'Renewsys','545W Deserv TopCon','Nos',14100.00,0.00,'12 Yrs Mfg / 30 Yrs Performance',1),(16,1,9,'Avaada','720Wp TopCon','Nos',21500.00,0.00,'30 Yrs Performance',1),(17,1,10,'Growatt','3kW On-Grid String Inverter','Nos',24500.00,0.00,'5 Yrs Warranty',1),(18,1,10,'Growatt','5kW On-Grid String Inverter','Nos',32500.00,0.00,'5 Yrs Warranty',1),(19,1,10,'Sungrow','SG5.0RT 5kW String Inverter','Nos',34500.00,0.00,'5 Yrs Warranty',1),(20,1,10,'Deye','5kW Hybrid SUN-5K-SG04LP1','Nos',42500.00,0.00,'5 Yrs Warranty',1),(21,1,10,'Sungrow','SG50CX 50kW String Inverter','Nos',185000.00,0.00,'5 Yrs Warranty',1),(22,1,10,'VSOLE','1.2kW Micro Inverter','Nos',9450.00,0.00,'10 Yrs Warranty',1),(23,1,11,'GI Elevated Structure','Residential 3-5kW Hot Dip Galvanized','kW',4500.00,18.00,'10 Yrs Warranty',1),(24,1,11,'GI Elevated Structure','Commercial Hot Dip Galvanized','kW',4000.00,18.00,'10 Yrs Warranty',1),(25,1,11,'Aluminium','Rail Mounting Structure','kW',6200.00,18.00,'10 Yrs Warranty',1),(26,1,11,'Elevated GI Shed','Walkway Shed Structure','kW',5500.00,18.00,'10 Yrs Warranty',1),(27,1,12,'Standard','ACDB-DCDB Set (up to 5kW) IP65','Set',6500.00,18.00,'5 Yrs Warranty',1),(28,1,12,'Havells','ACDB-DCDB Set (up to 10kW)','Set',8500.00,18.00,'5 Yrs Warranty',1),(29,1,12,'Standard','ACDB-DCDB Set (up to 50kW)','Set',22000.00,18.00,'5 Yrs Warranty',1),(30,1,13,'Polycab','DC Solar Cable 4 sqmm','Meter',120.00,18.00,'25 Yrs Warranty',1),(31,1,13,'Polycab','AC Cable 6 sqmm 3 Core','Meter',150.00,18.00,'25 Yrs Warranty',1),(32,1,13,'Copper','Earthing Strip 25x3mm','Meter',180.00,18.00,'25 Yrs Warranty',1),(33,1,14,'Standard','Copper Bonded Earthing Kit','Set',3500.00,18.00,'10 Yrs Warranty',1),(34,1,14,'Standard','Lightning Arrester Kit','Set',6500.00,18.00,'10 Yrs Warranty',1),(35,1,15,'Green Rays','Installation & Commissioning (Residential)','kW',2500.00,18.00,'5 Yrs Workmanship',1),(36,1,15,'Green Rays','Installation & Commissioning (Commercial)','kW',2000.00,18.00,'5 Yrs Workmanship',1),(37,1,16,'Exide','150Ah 12V Tubular Battery','Nos',18500.00,18.00,'36 Months Warranty',1),(38,1,16,'Luminous','165Ah 12V Tall Tubular Battery','Nos',19500.00,18.00,'36 Months Warranty',1),(39,1,16,'Standard','LiFePO4 51.2V 100Ah (5kWh)','Nos',38000.00,18.00,'5 Yrs Warranty',1),(40,1,17,'Exicom','7.4kW AC Type-2 EV Charger','Nos',29000.00,18.00,'2 Yrs Warranty',1),(41,1,17,'Delta','11kW AC Type-2 EV Charger','Nos',42000.00,18.00,'3 Yrs Warranty',1),(42,1,18,'Green Rays','Solar Panel Cleaning (per visit)','Nos',40.00,18.00,'',1),(43,1,18,'Green Rays','Quarterly Cleaning AMC (per panel/year)','Nos',160.00,18.00,'1 Yr Service',1),(44,1,18,'Green Rays','Monthly Cleaning AMC (per panel/year)','Nos',480.00,18.00,'1 Yr Service',1),(45,1,19,'CRI','3HP Solar Submersible Pump Set','Set',125000.00,0.00,'5 Yrs Warranty',1),(46,1,19,'CRI','5HP Solar Submersible Pump Set','Set',185000.00,0.00,'5 Yrs Warranty',1),(47,1,20,'Wipro','40W All-in-One Solar Street Light','Nos',6800.00,18.00,'3 Yrs Warranty',1),(48,1,20,'Wipro','60W All-in-One Solar Street Light','Nos',9500.00,18.00,'3 Yrs Warranty',1);
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `project_photos` WRITE;
/*!40000 ALTER TABLE `project_photos` DISABLE KEYS */;
/*!40000 ALTER TABLE `project_photos` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `proposal_settings` WRITE;
/*!40000 ALTER TABLE `proposal_settings` DISABLE KEYS */;
INSERT INTO `proposal_settings` VALUES (1,'GRS',7,'composite_8_9',8.90,1,'40% advance with structure dispatch\n40% on structure & panel installation completion\n20% after net-meter installation & commissioning','Latest Electricity Bill (last 3 months)\nPAN Card of Applicant\nAadhaar Card of Applicant\nCancelled Cheque / Bank Passbook\nPassport Size Photo','1. Prices are exclusive of any additional civil work and are valid for the mentioned validity period.\n2. Central and State subsidy is subject to government approval and direct disbursement to the customer\'s bank account.\n3. Net-metering charges, if any, are payable extra as per DISCOM tariff.\n4. Payment to be made as per the agreed milestone schedule.\n5. Any change in scope or capacity after signing will be treated as a revision.\n6. Force majeure events (weather, government restrictions) may affect project timelines.',1,1,0,1,1,1,1,1,1,1,'Design & engineering of the solar power system\nSupply of modules, inverter, mounting structure, cables, ACDB/DCDB & earthing\nInstallation, testing and commissioning\nLiaison support for DISCOM net-meter application\n5 years workmanship warranty and module/inverter warranty as per datasheet','Provide shadow-free rooftop area and safe site access\nArrange 1-phase/3-phase power supply during installation\nTimely payment as per milestones\nSupport for net-metering documentation & DISCOM visits\nBear any civil work or additional wiring beyond scope','Do\'s:\n• Switch off the main supply before cleaning the panels.\n• Clean panels early morning or late evening with plain water.\n• Keep the inverter area well ventilated and dust-free.\n• Contact us for any abnormal noise or fault indication.\n\nDon\'ts:\n• Do not walk or stand on solar panels.\n• Do not use hard water, detergent or abrasive cloth.\n• Do not block airflow around the inverter.\n• Do not attempt electrical repairs on your own.','\"Installation was completed in just 3 days. Our electricity bill of ₹4,200/month is now only ₹180! Subsidy paperwork was handled by their team.\" — Ramesh Patel, Satellite, Ahmedabad\n\"Very professional team. They installed a 50kW plant at our textile unit. Generation is as promised and payback looks on track.\" — Shreeji Textiles Pvt Ltd, Vatva, Ahmedabad\n\"Great after-sales support. Panel cleaning AMC is worth every rupee. Highly recommended for home solar.\" — Mehur Desai, Gandhinagar',1,'#166534','#eab308','Poppins',1,1,1),(2,'SQ',7,'composite_8_9',8.90,1,'40% on structure dispatch\r\n40% on structure completion\r\n20% after meter installation','Electricity Bill\r\nPAN Card\r\nAadhaar Card\r\nBank Details\r\nPassport Size Photo','Terms & Conditions',1,1,0,1,1,1,1,1,1,1,'Terms & Conditions','Terms & Conditions','Terms & Conditions\r\nTERMSN','Terms & Conditions\r\nTERMSN\r\nTerms & Conditions\r\nTERMSN',0,'#0f766e','#f59e0b','Inter',1,1,1);
/*!40000 ALTER TABLE `proposal_settings` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `quote_items` WRITE;
/*!40000 ALTER TABLE `quote_items` DISABLE KEYS */;
INSERT INTO `quote_items` VALUES (1,1,1,'Solar Panel','540-555W Mono PERC Bifacial',6.00,'Nos','Adani','12 Yrs Mfg / 30 Yrs Performance',14500.00,87000.00),(2,1,2,'Inverter','3kW On-Grid String Inverter',1.00,'Nos','Growatt','5 Yrs Warranty',24500.00,24500.00),(3,1,3,'Structure','Residential 3-5kW Hot Dip Galvanized',3.00,'kW','GI Elevated Structure','10 Yrs Warranty',4500.00,13500.00),(4,1,4,'ACDB/DCDB','ACDB-DCDB Set (up to 5kW) IP65',1.00,'Set','Standard','5 Yrs Warranty',6500.00,6500.00),(5,1,5,'Cable/Wiring','DC Solar Cable 4 sqmm',60.00,'Meter','Polycab','25 Yrs Warranty',120.00,7200.00),(6,1,6,'Earthing','Copper Bonded Earthing Kit',1.00,'Set','Standard','10 Yrs Warranty',3500.00,3500.00),(7,1,7,'Installation','Installation & Commissioning (Residential)',3.00,'kW','Green Rays','5 Yrs Workmanship',2500.00,7500.00),(8,2,1,'Solar Panel','540-555W Mono PERC Bifacial',8.00,'Nos','Adani','12 Yrs Mfg / 30 Yrs Performance',14500.00,116000.00),(9,2,2,'Inverter','5kW On-Grid String Inverter',1.00,'Nos','Growatt','5 Yrs Warranty',32500.00,32500.00),(10,2,3,'Structure','Residential 3-5kW Hot Dip Galvanized',4.00,'kW','GI Elevated Structure','10 Yrs Warranty',4500.00,18000.00),(11,2,4,'ACDB/DCDB','ACDB-DCDB Set (up to 5kW) IP65',1.00,'Set','Standard','5 Yrs Warranty',6500.00,6500.00),(12,2,5,'Cable/Wiring','DC Solar Cable 4 sqmm',80.00,'Meter','Polycab','25 Yrs Warranty',120.00,9600.00),(13,2,6,'Cable/Wiring','AC Cable 6 sqmm 3 Core',20.00,'Meter','Polycab','25 Yrs Warranty',150.00,3000.00),(14,2,7,'Earthing','Copper Bonded Earthing Kit',1.00,'Set','Standard','10 Yrs Warranty',3500.00,3500.00),(15,2,8,'Installation','Installation & Commissioning (Residential)',4.00,'kW','Green Rays','5 Yrs Workmanship',2500.00,10000.00),(16,3,1,'Solar Panel','550W Bifacial Dual Glass',9.00,'Nos','Waaree','12 Yrs Mfg / 30 Yrs Performance',14800.00,133200.00),(17,3,2,'Inverter','5kW Hybrid SUN-5K-SG04LP1',1.00,'Nos','Deye','5 Yrs Warranty',42500.00,42500.00),(18,3,3,'Structure','Rail Mounting Structure',5.00,'kW','Aluminium','10 Yrs Warranty',6200.00,31000.00),(19,3,4,'ACDB/DCDB','ACDB-DCDB Set (up to 10kW)',1.00,'Set','Havells','5 Yrs Warranty',8500.00,8500.00),(20,3,5,'Cable/Wiring','DC Solar Cable 4 sqmm',100.00,'Meter','Polycab','25 Yrs Warranty',120.00,12000.00),(21,3,6,'Cable/Wiring','AC Cable 6 sqmm 3 Core',25.00,'Meter','Polycab','25 Yrs Warranty',150.00,3750.00),(22,3,7,'Earthing','Copper Bonded Earthing Kit',1.00,'Set','Standard','10 Yrs Warranty',3500.00,3500.00),(23,3,8,'Earthing','Lightning Arrester Kit',1.00,'Set','Standard','10 Yrs Warranty',6500.00,6500.00),(24,3,9,'Battery','LiFePO4 51.2V 100Ah (5kWh)',2.00,'Nos','Standard','5 Yrs Warranty',38000.00,76000.00),(25,3,10,'Installation','Installation & Commissioning (Residential)',5.00,'kW','Green Rays','5 Yrs Workmanship',2500.00,12500.00),(26,4,1,'Solar Panel Cleaning AMC (Quarterly)','24 Panels × 4 visits/year',24.00,'Nos','Green Rays','1 Yr Service',160.00,3840.00),(27,5,1,'Solar Panel','550W Bifacial Dual Glass',91.00,'Nos','Waaree','12 Yrs Mfg / 30 Yrs Performance',14800.00,1346800.00),(28,5,2,'Inverter','SG50CX 50kW String Inverter',1.00,'Nos','Sungrow','5 Yrs Warranty',185000.00,185000.00),(29,5,3,'Structure','Commercial Hot Dip Galvanized',50.00,'kW','GI Elevated Structure','10 Yrs Warranty',4000.00,200000.00),(30,5,4,'ACDB/DCDB','ACDB-DCDB Set (up to 50kW)',1.00,'Set','Standard','5 Yrs Warranty',22000.00,22000.00),(31,5,5,'Cable/Wiring','DC Solar Cable 4 sqmm',800.00,'Meter','Polycab','25 Yrs Warranty',120.00,96000.00),(32,5,6,'Cable/Wiring','AC Cable 6 sqmm 3 Core',120.00,'Meter','Polycab','25 Yrs Warranty',150.00,18000.00),(33,5,7,'Earthing','Copper Bonded Earthing Kit',2.00,'Set','Standard','10 Yrs Warranty',3500.00,7000.00),(34,5,8,'Earthing','Lightning Arrester Kit',2.00,'Set','Standard','10 Yrs Warranty',6500.00,13000.00),(35,5,9,'Installation','Installation & Commissioning (Commercial)',50.00,'kW','Green Rays','5 Yrs Workmanship',2000.00,100000.00),(36,6,1,'Solar Panel','550W Bifacial Dual Glass',182.00,'Nos','Waaree','12 Yrs Mfg / 30 Yrs Performance',14800.00,2693600.00),(37,6,2,'Inverter','SG50CX 50kW String Inverter',2.00,'Nos','Sungrow','5 Yrs Warranty',185000.00,370000.00),(38,6,3,'Structure','Commercial Hot Dip Galvanized',100.20,'kW','GI Elevated Structure','10 Yrs Warranty',4000.00,400800.00),(39,6,4,'ACDB/DCDB','ACDB-DCDB Set (up to 50kW)',2.00,'Set','Standard','5 Yrs Warranty',22000.00,44000.00),(40,6,5,'Cable/Wiring','DC Solar Cable 4 sqmm',1500.00,'Meter','Polycab','25 Yrs Warranty',120.00,180000.00),(41,6,6,'Cable/Wiring','AC Cable 6 sqmm 3 Core',250.00,'Meter','Polycab','25 Yrs Warranty',150.00,37500.00),(42,6,7,'Earthing','Copper Bonded Earthing Kit',4.00,'Set','Standard','10 Yrs Warranty',3500.00,14000.00),(43,6,8,'Earthing','Lightning Arrester Kit',3.00,'Set','Standard','10 Yrs Warranty',6500.00,19500.00),(44,6,9,'Installation','Installation & Commissioning (Commercial)',100.20,'kW','Green Rays','5 Yrs Workmanship',2000.00,200400.00),(47,7,1,'Solar Water Pump','5HP Solar Submersible Pump Set',1.00,'Set','CRI','5 Yrs',185000.00,185000.00),(48,7,2,'Street Light','40W All-in-One',10.00,'Nos','Wipro','3 Yrs',6800.00,68000.00);
/*!40000 ALTER TABLE `quote_items` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `quotes` WRITE;
/*!40000 ALTER TABLE `quotes` DISABLE KEYS */;
INSERT INTO `quotes` VALUES (1,1,'GRS/2026-27/01','residential',1,0,'Ramesh Patel','9876500011','Bungalow 12, Satellite, Ahmedabad','GVCL-884512',3.00,6,'',0.00,0.00,0.00,'sent',NULL,'Customer wants installation before Diwali.','2026-11-10',7,'composite_8_9',8.90,1,'extra',5000.00,0.00,1,78000.00,1,18000.00,149700.00,13324.00,5000.00,168024.00,72024.00,1,1,0,1,1,1,1,1,1,1,1,1,'res-1,res-2,res-3,res-4,res-5,res-6','989d3f7b442c90ead748af6dbe1451b1',0,'2026-12-28 12:14:01','2026-12-28 12:14:01','',NULL,NULL,NULL,NULL,NULL,1),(2,1,'GRS/2026-27/02','residential',2,1,'Ramesh Patel','9876500011','Bungalow 12, Satellite, Ahmedabad','GVCL-884512',4.00,8,'',0.00,0.00,0.00,'won',NULL,'Upgraded from 3kW to 4kW. Advance received.','2026-11-14',7,'composite_8_9',8.90,1,'included',0.00,0.00,1,78000.00,1,30000.00,199100.00,17720.00,0.00,216820.00,108820.00,1,1,0,1,1,1,1,1,1,1,1,1,'res-1,res-2,res-3,res-4,res-5,res-6','43b30664d382c43191fa030001f7d762',0,'2026-12-28 12:14:01','2026-12-28 12:14:01','',NULL,NULL,NULL,NULL,NULL,1),(3,1,'GRS/2026-27/03','residential',1,0,'Priya Shah','9825000033','Villa 7, Vesu, Surat','DGVCL-773901',5.00,9,'',0.00,0.00,0.00,'followup','2026-12-30','Wants battery backup for night load. Comparing with another vendor.','2026-11-20',10,'composite_8_9',8.90,1,'included',0.00,0.00,0,0.00,0,0.00,329450.00,29321.00,0.00,358771.00,358771.00,1,1,0,1,1,1,1,1,1,1,1,1,'res-1,res-2,res-3,res-4,res-5,res-6','14f394eaed99ebef4552cdabbd6ff421',0,'2026-12-28 12:14:01','2026-12-28 12:14:01','',NULL,NULL,NULL,NULL,NULL,1),(4,1,'GRS/2026-27/04','cleaning',1,0,'Mehul Desai','9727000044','Row House 4, Sector 11, Gandhinagar','',0.00,24,'Quarterly',160.00,0.00,0.00,'sent',NULL,'Existing 10kW system installed by us in 2023.','2026-12-02',7,'flat_18',18.00,1,'included',0.00,0.00,0,0.00,0,0.00,3840.00,691.00,0.00,4531.00,4531.00,1,1,0,1,0,1,1,1,1,1,1,1,'','e5e57f1b690c096af45b1764cc8356d4',0,'2026-12-28 12:14:01','2026-12-28 12:14:01','',NULL,NULL,NULL,NULL,NULL,1),(5,1,'GRS/2026-27/05','commercial',1,0,'Shreeji Textiles Pvt Ltd','9898000055','Plot 42, GIDC Vatva, Ahmedabad','TORRENT-HT-55021',50.00,91,'',0.00,185000.00,620000.00,'sent',NULL,'Director meeting scheduled for final approval.','2026-12-08',15,'composite_8_9',8.90,1,'extra',25000.00,0.00,0,0.00,0,0.00,1987800.00,176914.00,25000.00,2189714.00,2189714.00,1,1,1,1,1,1,1,1,1,1,1,1,'com-1,com-2,com-3,ind-1,ind-2,ind-3','1e8af2158db39fd0d53a43526ad808e8',0,'2026-12-28 12:14:01','2026-12-28 12:14:01','',NULL,NULL,NULL,NULL,NULL,1),(6,1,'GRS/2026-27/06','commercial',1,0,'Kalp Engineering Works','9909000066','PEB Manufacturing Plant, Changodar, Ahmedabad','UGVCL-HT-90112',100.20,182,'',0.00,420000.00,1350000.00,'won',NULL,'PO received. Work order to be issued after 20% advance.','2026-12-12',15,'composite_8_9',8.90,1,'extra',40000.00,50000.00,0,0.00,0,0.00,3959800.00,352422.00,40000.00,4302222.00,4302222.00,1,1,1,1,1,1,1,1,1,1,1,1,'ind-1,ind-2,ind-3,ind-4,ind-5,ind-6','9e1db98c993d3793e2fd612fee84d966',0,'2026-12-28 12:14:01','2026-12-28 12:14:01','',NULL,NULL,NULL,NULL,NULL,1),(7,1,'GRS/2026-27/07','custom',1,0,'Rajesh Bhai (Saurashtra Agro Agencies)','9824000077','Kalawad Road, Rajkot','',0.00,0,'',0.00,0.00,0.00,'draft',NULL,'','2026-12-28',7,'flat_12',12.00,0,'included',0.00,0.00,0,0.00,0,0.00,253000.00,30360.00,0.00,283360.00,283360.00,1,1,0,1,1,1,1,1,1,1,1,1,'res-1,res-2,res-3,res-4,res-5,res-6','165de7b64b84bec0ee02c6ac411bc2e9',2,'2026-12-28 12:14:01','2026-12-28 12:23:38','24AAGCR1234K1Z9','Supply of 5HP solar pump set\nSupply of 10 solar street lights','Provide unloading space at site','50% advance\n50% on delivery','1. Goods once sold will not be taken back.\n2. Warranty as per manufacturer.','Handle panels with care.',1);
/*!40000 ALTER TABLE `quotes` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `subsidy_rules` WRITE;
/*!40000 ALTER TABLE `subsidy_rules` DISABLE KEYS */;
INSERT INTO `subsidy_rules` VALUES (1,1,78000.00,78000.00,1,'Gujarat','[{\"up_to_kw\":3,\"amount\":18000},{\"up_to_kw\":5,\"amount\":30000},{\"up_to_kw\":10,\"amount\":45000}]','Surya Gujarat Scheme'),(2,1,78000.00,78000.00,1,'gujrat','1|1000','');
/*!40000 ALTER TABLE `subsidy_rules` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `tenants` WRITE;
/*!40000 ALTER TABLE `tenants` DISABLE KEYS */;
INSERT INTO `tenants` VALUES (1,'Green Rays Solar','Rahul Sharma','demo@solar.com','9876543210','active','2027-01-09',101,'active','2026-12-28 11:35:18'),(2,'dwarka solar','kishan patel','kishan7112@gmail.com','9067600673','trial','2026-12-30',10,'active','2026-12-28 11:53:33');
/*!40000 ALTER TABLE `tenants` ENABLE KEYS */;
UNLOCK TABLES;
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

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,NULL,'Super Admin','super@cwc.com','9999999999','$2y$10$wjdXzcR5Yjbws73zQJzwWeK41sl7xDS.SS.zXQYduf0lglOZdc1G2','super',0.00,1,'2026-12-28 12:31:41',NULL,NULL,'2026-12-28 11:35:18'),(2,1,'Rahul Sharma','demo@solar.com','9876543210','$2y$10$3695vI7zcy4/DFvOCVw4iOlnS9RkZhZ2oXscsFrI9U/0d2Zfo.fje','admin',0.00,1,'2026-12-28 13:15:27',NULL,NULL,'2026-12-28 11:35:18'),(4,2,'kishan patel','kishan7112@gmail.com','9067600673','$2y$10$FegHjJOhseW9jnw8uvYuv.FAZWhkJck3rX.B/Ae.JXUrTNh92/61q','admin',0.00,1,'2026-12-28 11:53:58',NULL,NULL,'2026-12-28 11:53:33');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

