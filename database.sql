-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: repair_system
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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

--
-- Table structure for table `car_models`
--

DROP TABLE IF EXISTS `car_models`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `car_models` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `car_models`
--

LOCK TABLES `car_models` WRITE;
/*!40000 ALTER TABLE `car_models` DISABLE KEYS */;
INSERT INTO `car_models` VALUES (2,'BYD ATTO 3'),(3,'BYD DOLPHIN'),(7,'BYD M6'),(1,'BYD SEAL'),(6,'BYD SEAL 5 DM-i'),(8,'BYD SEALION 6 DM-i'),(5,'BYD SEALION 7');
/*!40000 ALTER TABLE `car_models` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_mechanic_logs`
--

DROP TABLE IF EXISTS `job_mechanic_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_mechanic_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_id` int(11) NOT NULL,
  `mechanic_id` int(11) NOT NULL,
  `started_at` datetime NOT NULL,
  `ended_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `job_id` (`job_id`),
  KEY `mechanic_id` (`mechanic_id`)
) ENGINE=InnoDB AUTO_INCREMENT=262 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_mechanic_logs`
--

LOCK TABLES `job_mechanic_logs` WRITE;
/*!40000 ALTER TABLE `job_mechanic_logs` DISABLE KEYS */;
INSERT INTO `job_mechanic_logs` VALUES (1,36,3,'2026-01-12 15:07:09','2026-01-12 15:08:05','2026-01-12 08:07:09'),(2,36,2,'2026-01-12 15:07:17','2026-01-12 15:08:36','2026-01-12 08:07:17'),(3,36,4,'2026-01-12 15:08:11','2026-01-12 16:24:56','2026-01-12 08:08:11'),(4,36,1,'2026-01-12 15:10:09','2026-01-12 16:25:29','2026-01-12 08:10:09'),(5,37,3,'2026-01-12 15:17:49','2026-01-12 15:34:35','2026-01-12 08:17:49'),(6,37,4,'2026-01-12 15:17:49','2026-01-12 15:46:14','2026-01-12 08:17:49'),(7,37,6,'2026-01-12 15:17:49','2026-01-12 15:46:14','2026-01-12 08:17:49'),(8,37,3,'2026-01-12 15:35:14','2026-01-12 15:37:15','2026-01-12 08:35:14'),(9,37,3,'2026-01-12 15:45:19','2026-01-12 15:46:06','2026-01-12 08:45:19'),(10,36,3,'2026-01-12 16:08:12','2026-01-12 16:19:43','2026-01-12 09:08:12'),(11,36,3,'2026-01-12 16:20:39','2026-01-12 16:25:29','2026-01-12 09:20:39'),(12,38,4,'2026-01-12 16:26:45','2026-01-12 16:28:26','2026-01-12 09:26:45'),(13,38,1,'2026-01-12 16:26:45','2026-01-12 16:29:35','2026-01-12 09:26:45'),(14,38,6,'2026-01-12 16:26:45','2026-01-12 16:29:35','2026-01-12 09:26:45'),(15,39,4,'2026-01-12 16:36:02','2026-01-12 16:36:08','2026-01-12 09:36:02'),(16,39,1,'2026-01-12 16:36:02','2026-01-12 16:36:08','2026-01-12 09:36:02'),(17,39,6,'2026-01-12 16:36:02','2026-01-12 16:36:08','2026-01-12 09:36:02'),(18,39,3,'2026-01-12 16:39:08','2026-01-12 16:40:12','2026-01-12 09:39:08'),(19,39,2,'2026-01-12 16:39:29','2026-01-12 16:40:12','2026-01-12 09:39:29'),(20,39,1,'2026-01-12 16:39:44','2026-01-12 16:40:06','2026-01-12 09:39:44'),(21,40,4,'2026-01-12 16:53:45','2026-01-12 16:54:06','2026-01-12 09:53:45'),(22,40,5,'2026-01-12 16:53:45','2026-01-12 16:54:06','2026-01-12 09:53:45'),(23,40,2,'2026-01-12 16:53:45','2026-01-12 16:54:06','2026-01-12 09:53:45'),(24,40,1,'2026-01-12 16:53:45','2026-01-12 16:54:06','2026-01-12 09:53:45'),(25,40,6,'2026-01-12 16:53:45','2026-01-12 16:54:06','2026-01-12 09:53:45'),(26,40,1,'2026-01-12 16:54:47','2026-01-12 16:56:49','2026-01-12 09:54:47'),(27,40,4,'2026-01-12 16:54:47','2026-01-12 16:56:49','2026-01-12 09:54:47'),(28,40,6,'2026-01-12 16:54:47','2026-01-12 16:55:35','2026-01-12 09:54:47'),(29,41,3,'2026-01-12 17:02:10','2026-01-12 17:02:16','2026-01-12 10:02:10'),(30,41,1,'2026-01-12 17:03:31','2026-01-12 17:05:49','2026-01-12 10:03:31'),(31,41,3,'2026-01-12 17:04:40','2026-01-12 17:05:49','2026-01-12 10:04:40'),(32,42,4,'2026-01-13 08:20:02','2026-01-13 08:22:08','2026-01-13 01:20:02'),(33,42,5,'2026-01-13 08:20:02','2026-01-13 08:21:20','2026-01-13 01:20:02'),(34,43,3,'2026-01-13 09:29:37',NULL,'2026-01-13 02:29:37'),(35,44,6,'2026-01-13 09:30:45',NULL,'2026-01-13 02:30:45'),(36,45,5,'2026-01-13 09:32:03','2026-01-13 09:32:09','2026-01-13 02:32:03'),(37,45,3,'2026-01-13 09:32:09',NULL,'2026-01-13 02:32:09'),(38,46,2,'2026-01-13 09:32:40',NULL,'2026-01-13 02:32:40'),(39,47,2,'2026-01-13 09:35:24','2026-01-13 09:35:49','2026-01-13 02:35:24'),(40,48,4,'2026-01-13 09:38:21','2026-01-13 09:38:30','2026-01-13 02:38:21'),(41,41,3,'2026-01-13 09:38:58','2026-01-13 09:39:05','2026-01-13 02:38:58'),(42,49,6,'2026-01-13 09:49:21','2026-01-13 09:51:40','2026-01-13 02:49:21'),(43,49,4,'2026-01-13 09:50:41','2026-01-13 09:51:40','2026-01-13 02:50:41'),(44,49,1,'2026-01-13 09:52:52',NULL,'2026-01-13 02:52:52'),(45,49,3,'2026-01-13 09:52:52',NULL,'2026-01-13 02:52:52'),(46,50,2,'2026-01-13 10:01:29','2026-01-13 10:02:43','2026-01-13 03:01:29'),(47,50,4,'2026-01-13 10:02:01','2026-01-13 10:02:43','2026-01-13 03:02:01'),(56,54,6,'2026-01-13 11:30:21','2026-01-13 11:31:49','2026-01-13 04:30:21'),(57,54,2,'2026-01-13 11:31:16','2026-01-13 11:31:49','2026-01-13 04:31:16'),(62,56,5,'2026-01-13 11:45:32','2026-01-13 11:47:15','2026-01-13 04:45:32'),(74,65,1,'1000-01-01 00:00:00',NULL,'2026-01-13 07:09:17'),(93,71,6,'2026-01-13 15:34:08',NULL,'2026-01-13 08:34:08'),(94,71,2,'2026-01-13 15:34:21',NULL,'2026-01-13 08:34:21'),(104,76,7,'2026-01-14 08:26:28',NULL,'2026-01-14 01:26:28'),(105,76,6,'2026-01-14 08:26:28',NULL,'2026-01-14 01:26:28'),(215,7,2,'1000-01-01 00:00:00',NULL,'2026-01-15 04:10:25'),(216,7,4,'1000-01-01 00:00:00',NULL,'2026-01-15 04:31:26'),(217,8,2,'1000-01-01 00:00:00',NULL,'2026-01-15 04:40:05'),(239,1,4,'2026-01-15 14:56:34','2026-01-15 15:03:58','2026-01-15 07:52:09'),(240,1,4,'2026-01-15 15:04:30','2026-01-15 15:04:37','2026-01-15 08:03:59'),(241,2,7,'2026-01-15 15:50:39','2026-01-15 15:59:23','2026-01-15 08:50:03'),(242,2,6,'2026-01-15 15:50:39','2026-01-15 15:59:23','2026-01-15 08:50:03'),(243,3,3,'2026-01-15 16:11:38','2026-01-16 08:07:54','2026-01-15 09:08:56'),(244,3,1,'2026-01-15 16:11:38','2026-01-16 08:07:54','2026-01-15 09:11:38'),(256,4,5,'2026-01-16 09:33:02','2026-01-16 09:42:50','2026-01-16 02:32:55'),(257,4,7,'2026-01-16 09:33:02','2026-01-16 09:42:50','2026-01-16 02:32:55'),(258,4,6,'2026-01-16 09:33:02','2026-01-16 09:42:50','2026-01-16 02:32:55'),(259,4,5,'2026-01-16 09:44:33','2026-01-16 15:01:47','2026-01-16 02:42:50'),(260,4,7,'2026-01-16 09:44:33','2026-01-16 15:01:47','2026-01-16 02:42:50'),(261,4,6,'2026-01-16 09:44:33','2026-01-16 15:01:47','2026-01-16 02:42:50');
/*!40000 ALTER TABLE `job_mechanic_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_standards`
--

DROP TABLE IF EXISTS `job_standards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_standards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_type` varchar(100) NOT NULL,
  `standard_time` int(11) DEFAULT 0 COMMENT 'Time in minutes',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `job_type` (`job_type`)
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_standards`
--

LOCK TABLES `job_standards` WRITE;
/*!40000 ALTER TABLE `job_standards` DISABLE KEYS */;
INSERT INTO `job_standards` VALUES (1,'Checkup',60,'2026-01-12 05:38:39'),(2,'Repair',120,'2026-01-12 05:38:39'),(3,'Claim',60,'2026-01-12 05:38:39'),(4,'General Repair',90,'2026-01-12 05:38:39'),(5,'Periodic Maintenance',120,'2026-01-12 05:38:39'),(6,'Denting/Painting',240,'2026-01-12 05:38:39'),(7,'Check Up',45,'2026-01-12 05:38:39'),(8,'Wheel Balancing',30,'2026-01-12 06:31:09'),(9,'Wheel Alignment',45,'2026-01-12 05:38:39'),(10,'PDI',60,'2026-01-12 05:38:39');
/*!40000 ALTER TABLE `job_standards` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_technician`
--

DROP TABLE IF EXISTS `job_technician`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_technician` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_id` int(11) NOT NULL,
  `mechanic_id` int(11) NOT NULL,
  `operation_code` varchar(50) DEFAULT NULL COMMENT 'Standard Operation Code',
  `description` varchar(255) DEFAULT NULL,
  `standard_time` decimal(4,2) DEFAULT 0.00 COMMENT 'Hours',
  `actual_time` decimal(4,2) DEFAULT 0.00 COMMENT 'Hours',
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `status` enum('Pending','In Progress','Paused','Completed') DEFAULT 'Pending',
  `result` text DEFAULT NULL COMMENT 'Recall/Fix result',
  `remark` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `job_id` (`job_id`),
  KEY `mechanic_id` (`mechanic_id`),
  CONSTRAINT `job_technician_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `job_technician_ibfk_2` FOREIGN KEY (`mechanic_id`) REFERENCES `technicians` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_technician`
--

LOCK TABLES `job_technician` WRITE;
/*!40000 ALTER TABLE `job_technician` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_technician` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_types`
--

DROP TABLE IF EXISTS `job_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_types`
--

LOCK TABLES `job_types` WRITE;
/*!40000 ALTER TABLE `job_types` DISABLE KEYS */;
INSERT INTO `job_types` VALUES (35,'PDI (ตรวจก่อนส่ง)'),(27,'ซ่อมทั่วไป'),(31,'ตรวจเช็คสภาพ'),(29,'ตั้งศูนย์/ถ่วงล้อ'),(34,'ระบบแอร์'),(33,'ระบบไฟฟ้า'),(32,'เคลมประกัน'),(28,'เช็คระยะ');
/*!40000 ALTER TABLE `job_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `repair_code` varchar(50) DEFAULT NULL,
  `vehicle_id` int(11) NOT NULL,
  `mechanic_id` int(11) DEFAULT NULL,
  `job_type` varchar(100) NOT NULL,
  `symptoms` text DEFAULT NULL,
  `status` enum('Waiting','Fixing','Done','Paused') DEFAULT 'Waiting',
  `man_hours` decimal(10,2) DEFAULT NULL,
  `received_at` datetime DEFAULT current_timestamp(),
  `started_at` datetime DEFAULT NULL,
  `finished_at` datetime DEFAULT NULL,
  `work_duration` int(11) DEFAULT 0,
  `last_session_start` datetime DEFAULT NULL,
  `sa_id` int(11) DEFAULT NULL COMMENT 'Service Advisor ID',
  `open_date` datetime DEFAULT current_timestamp(),
  `close_date` datetime DEFAULT NULL,
  `estimate_time` int(11) DEFAULT 0 COMMENT 'Standard time in minutes',
  `logs` text DEFAULT NULL COMMENT 'For audit logs if needed',
  PRIMARY KEY (`id`),
  KEY `vehicle_id` (`vehicle_id`),
  KEY `mechanic_id` (`mechanic_id`),
  CONSTRAINT `jobs_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`),
  CONSTRAINT `jobs_ibfk_2` FOREIGN KEY (`mechanic_id`) REFERENCES `technicians` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=86 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
INSERT INTO `jobs` VALUES (1,'ํYT456987',34,4,'PDI (ตรวจก่อนส่ง)','ดดดดดด','Done',NULL,'2026-01-15 14:52:09','2026-01-15 14:56:34','2026-01-15 15:04:37',452,NULL,NULL,'2026-01-15 14:52:09',NULL,60,NULL),(2,'ํYT456987',34,6,'PDI (ตรวจก่อนส่ง)','+++','Done',NULL,'2026-01-15 15:50:03','2026-01-15 15:50:39','2026-01-15 15:59:23',524,NULL,NULL,'2026-01-15 15:50:03',NULL,5,NULL),(3,'56565',37,1,'ระบบแอร์','พัง','Done',NULL,'2026-01-15 16:08:56','2026-01-15 16:11:38','2026-01-16 08:07:54',57376,NULL,NULL,'2026-01-15 16:08:56',NULL,120,NULL),(4,'454544',5,5,'เคลมประกัน','เสียหาย','Done',NULL,'2026-01-16 09:32:55','2026-01-16 09:33:02','2026-01-16 15:01:47',19622,NULL,NULL,'2026-01-16 09:32:55',NULL,360,NULL);
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mechanics`
--

DROP TABLE IF EXISTS `mechanics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mechanics` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mechanics`
--

LOCK TABLES `mechanics` WRITE;
/*!40000 ALTER TABLE `mechanics` DISABLE KEYS */;
INSERT INTO `mechanics` VALUES (1,'หัวหน้าช่าง','mechanic_1_1768557609.jpg'),(2,'ช่างหนึ่ง','mechanic_2_1767864958.jpg'),(3,'ช่างสอง','mechanic_3_1767864965.png'),(4,'ช่างสาม','mechanic_4_1767864990.png'),(5,'ช่างสี่','mechanic_5_1768528642.jpg'),(6,'เด็กฝึกงาน1','mechanic_6_1768528876.jpg'),(7,'ช่างใหม่','mechanic_7_1768528712.jpg');
/*!40000 ALTER TABLE `mechanics` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_logs`
--

DROP TABLE IF EXISTS `system_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=283 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_logs`
--

LOCK TABLES `system_logs` WRITE;
/*!40000 ALTER TABLE `system_logs` DISABLE KEYS */;
INSERT INTO `system_logs` VALUES (1,1,'CREATE_JOB','Created job #85 for Vehicle พร2589','::1','2026-01-14 10:48:04'),(2,1,'UPDATE_JOB','Updated job #85 status to Waiting','::1','2026-01-14 10:48:10'),(3,1,'UPDATE_JOB','Updated job #85 status to Fixing','::1','2026-01-14 10:49:34'),(4,1,'DELETE_JOB','Deleted job #84','::1','2026-01-14 10:57:07'),(5,1,'DELETE_JOB','Deleted job #83','::1','2026-01-14 10:57:09'),(6,1,'DELETE_JOB','Deleted job #82','::1','2026-01-14 10:57:10'),(7,1,'DELETE_JOB','Deleted job #81','::1','2026-01-14 10:57:12'),(8,1,'DELETE_JOB','Deleted job #80','::1','2026-01-14 10:57:13'),(9,1,'DELETE_JOB','Deleted job #78','::1','2026-01-14 10:57:15'),(10,1,'DELETE_JOB','Deleted job #77','::1','2026-01-14 10:57:16'),(11,1,'DELETE_JOB','Deleted job #75','::1','2026-01-14 10:57:18'),(12,1,'DELETE_JOB','Deleted job #74','::1','2026-01-14 10:57:19'),(13,1,'DELETE_JOB','Deleted job #68','::1','2026-01-14 10:57:22'),(14,1,'CREATE_JOB','Created job #1 for Vehicle พร2589','::1','2026-01-14 11:00:12'),(15,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-14 11:00:16'),(16,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-14 11:00:30'),(17,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-14 11:02:33'),(18,1,'CREATE_JOB','Created job #1 for Vehicle พร2589','::1','2026-01-14 11:06:20'),(19,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-14 11:06:23'),(20,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-14 11:08:05'),(21,1,'UPDATE_JOB','Updated job #1 status to Done (Completed)','::1','2026-01-14 11:08:32'),(22,1,'CREATE_JOB','Created job #2 for Vehicle พร2589','::1','2026-01-14 11:11:37'),(23,1,'UPDATE_JOB','Updated job #2 status to Waiting','::1','2026-01-14 11:11:40'),(24,1,'UPDATE_JOB','Updated job #2 status to Waiting','::1','2026-01-14 11:12:38'),(25,1,'UPDATE_JOB','Updated job #2 status to Fixing','::1','2026-01-14 11:12:43'),(26,1,'CREATE_JOB','Created job #3 for Vehicle พร2589','::1','2026-01-14 11:13:10'),(27,1,'UPDATE_JOB','Updated job #3 status to Waiting','::1','2026-01-14 11:13:27'),(28,1,'UPDATE_JOB','Updated job #2 status to Done (Completed)','::1','2026-01-14 11:13:54'),(29,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 11:16:20'),(30,1,'CREATE_JOB','Created job #4 for Vehicle พร5478','::1','2026-01-14 11:17:40'),(31,1,'UPDATE_JOB','Updated job #4 status to Waiting','::1','2026-01-14 11:17:45'),(32,1,'UPDATE_JOB','Updated job #3 status to Paused','::1','2026-01-14 11:18:52'),(33,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-14 11:19:13'),(34,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-14 11:20:17'),(35,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 11:22:22'),(36,1,'UPDATE_JOB','Updated job #3 status to Done (Completed)','::1','2026-01-14 11:23:45'),(37,1,'CREATE_JOB','Created job #4 for Vehicle พร5478','::1','2026-01-14 11:24:11'),(38,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-14 11:24:16'),(39,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-14 11:29:43'),(40,1,'UPDATE_JOB','Updated job #4 status to Done (Completed)','::1','2026-01-14 11:30:01'),(41,1,'UPDATE_JOB','Updated job #4 status to Done (Completed)','::1','2026-01-14 11:31:45'),(42,1,'CREATE_JOB','Created job #1 for Vehicle พร5478','::1','2026-01-14 11:36:33'),(43,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-14 11:36:40'),(44,1,'CREATE_JOB','Created job #1 for Vehicle พร5478','::1','2026-01-14 11:42:23'),(45,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-14 11:42:26'),(46,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-14 11:44:00'),(47,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-14 11:45:54'),(48,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-14 11:47:09'),(49,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-14 11:50:14'),(50,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-14 11:50:24'),(51,1,'CREATE_JOB','Created job #1 for Vehicle พร5478','::1','2026-01-14 11:50:47'),(52,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-14 11:50:52'),(53,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-14 11:53:31'),(54,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-14 11:53:54'),(55,1,'CREATE_JOB','Created job #2 for Vehicle พร5478','::1','2026-01-14 11:54:47'),(56,1,'UPDATE_JOB','Updated job #2 status to Waiting','::1','2026-01-14 11:54:51'),(57,1,'UPDATE_JOB','Updated job #2 status to Waiting','::1','2026-01-14 11:55:34'),(58,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-14 11:55:54'),(59,1,'UPDATE_JOB','Updated job #1 status to Done (Completed)','::1','2026-01-14 11:56:04'),(60,1,'CREATE_JOB','Created job #1 for Vehicle พร5478','::1','2026-01-14 12:04:35'),(61,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-14 12:04:39'),(62,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-14 12:04:43'),(63,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-14 12:04:59'),(64,1,'UPDATE_JOB','Updated job #1 status to Done (Completed)','::1','2026-01-14 12:05:17'),(65,1,'CREATE_JOB','Created job #1 for Vehicle พร5478','::1','2026-01-14 12:53:43'),(66,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-14 12:53:46'),(67,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-14 12:53:52'),(68,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-14 12:54:04'),(69,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-14 12:54:13'),(70,1,'UPDATE_JOB','Updated job #1 status to Done (Completed)','::1','2026-01-14 12:54:58'),(71,1,'UPDATE_JOB','Updated job #1 status to Done (Completed)','::1','2026-01-14 12:56:32'),(72,1,'CREATE_JOB','Created job #2 for Vehicle พร5478','::1','2026-01-14 13:01:24'),(73,1,'UPDATE_JOB','Updated job #2 status to Waiting','::1','2026-01-14 13:01:31'),(74,1,'UPDATE_JOB','Updated job #2 status to Fixing','::1','2026-01-14 13:04:35'),(75,1,'UPDATE_JOB','Updated job #2 status to Fixing','::1','2026-01-14 13:07:02'),(76,1,'UPDATE_JOB','Updated job #2 status to Done (Completed)','::1','2026-01-14 13:07:07'),(77,1,'CREATE_JOB','Created job #3 for Vehicle พร5478','::1','2026-01-14 13:07:32'),(78,1,'UPDATE_JOB','Updated job #3 status to Waiting','::1','2026-01-14 13:07:35'),(79,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 13:07:57'),(80,1,'UPDATE_JOB','Updated job #3 status to Done (Completed)','::1','2026-01-14 13:08:05'),(81,1,'CREATE_JOB','Created job #3 for Vehicle พร5478','::1','2026-01-14 13:10:53'),(82,1,'UPDATE_JOB','Updated job #3 status to Waiting','::1','2026-01-14 13:10:55'),(83,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 13:11:01'),(84,1,'UPDATE_JOB','Updated job #3 status to Done (Completed)','::1','2026-01-14 13:11:06'),(85,1,'CREATE_JOB','Created job #3 for Vehicle พร5478','::1','2026-01-14 13:18:11'),(86,1,'UPDATE_JOB','Updated job #3 status to Waiting','::1','2026-01-14 13:18:15'),(87,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 13:18:21'),(88,1,'UPDATE_JOB','Updated job #3 status to Done (Completed)','::1','2026-01-14 13:18:25'),(89,1,'CREATE_JOB','Created job #3 for Vehicle พร5478','::1','2026-01-14 13:21:24'),(90,1,'UPDATE_JOB','Updated job #3 status to Waiting','::1','2026-01-14 13:21:28'),(91,1,'CREATE_MECHANIC','Added mechanic: ช่างห่วย','::1','2026-01-14 13:24:37'),(92,1,'UPDATE_MECHANIC','Updated mechanic ID 8 (ช่างห่วยสุด)','::1','2026-01-14 13:24:51'),(93,1,'DELETE_MECHANIC','Deleted mechanic ID 8','::1','2026-01-14 13:24:55'),(94,1,'CREATE_JOB','Created job #3 for Vehicle พร5478','::1','2026-01-14 13:43:37'),(95,1,'UPDATE_JOB','Updated job #3 status to Waiting','::1','2026-01-14 13:43:44'),(96,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 13:46:45'),(97,1,'UPDATE_JOB','Updated job #3 status to Paused','::1','2026-01-14 13:48:38'),(98,1,'UPDATE_JOB','Updated job #3 status to Paused','::1','2026-01-14 13:48:53'),(99,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 13:49:13'),(100,1,'UPDATE_JOB','Updated job #3 status to Paused','::1','2026-01-14 13:49:33'),(101,1,'UPDATE_JOB','Updated job #3 status to Paused','::1','2026-01-14 13:49:46'),(102,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 13:51:52'),(103,1,'UPDATE_JOB','Updated job #3 status to Paused','::1','2026-01-14 13:52:33'),(104,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 13:57:24'),(105,1,'UPDATE_JOB','Updated job #3 status to Done (Completed)','::1','2026-01-14 13:57:32'),(106,1,'CREATE_JOB','Created job #4 for Vehicle พร5478','::1','2026-01-14 13:58:15'),(107,1,'UPDATE_JOB','Updated job #4 status to Waiting','::1','2026-01-14 13:58:29'),(108,1,'UPDATE_JOB','Updated job #4 status to Waiting','::1','2026-01-14 13:59:09'),(109,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-14 13:59:43'),(110,1,'UPDATE_JOB','Updated job #4 status to Paused','::1','2026-01-14 14:00:56'),(111,1,'UPDATE_JOB','Updated job #4 status to Paused','::1','2026-01-14 14:02:00'),(112,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-14 14:06:08'),(113,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-14 14:06:21'),(114,1,'UPDATE_JOB','Updated job #4 status to Paused','::1','2026-01-14 14:07:00'),(115,1,'UPDATE_JOB','Updated job #4 status to Paused','::1','2026-01-14 14:07:11'),(116,1,'UPDATE_JOB','Updated job #4 status to Paused','::1','2026-01-14 14:11:14'),(117,1,'UPDATE_JOB','Updated job #4 status to Paused','::1','2026-01-14 14:11:24'),(118,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-14 14:11:58'),(119,1,'UPDATE_JOB','Updated job #4 status to Done (Completed)','::1','2026-01-14 14:12:59'),(120,1,'UPDATE_JOB','Updated job #4 status to Done (Completed)','::1','2026-01-14 14:13:23'),(121,1,'UPDATE_JOB','Updated job #4 status to Done (Completed)','::1','2026-01-14 14:13:36'),(122,1,'CREATE_JOB','Created job #3 for Vehicle พร5478','::1','2026-01-14 14:25:02'),(123,1,'UPDATE_JOB','Updated job #3 status to Waiting','::1','2026-01-14 14:25:10'),(124,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 14:26:19'),(125,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 14:27:02'),(126,1,'UPDATE_JOB','Updated job #3 status to Paused','::1','2026-01-14 14:27:24'),(127,1,'UPDATE_JOB','Updated job #3 status to Paused','::1','2026-01-14 14:27:41'),(128,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 14:28:00'),(129,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 14:29:11'),(130,1,'UPDATE_JOB','Updated job #3 status to Paused','::1','2026-01-14 14:29:35'),(131,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-14 14:29:48'),(132,1,'UPDATE_JOB','Updated job #3 status to Done (Completed)','::1','2026-01-14 14:30:07'),(133,1,'CREATE_MECHANIC','Added mechanic: ววย','::1','2026-01-14 14:39:19'),(134,1,'DELETE_MECHANIC','Deleted mechanic ID 8','::1','2026-01-14 14:39:24'),(135,1,'CREATE_JOB','Created job #4 for Vehicle พร5478','::1','2026-01-14 14:40:02'),(136,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-14 14:40:15'),(137,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-14 14:40:24'),(138,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-14 14:40:40'),(139,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-14 14:42:38'),(140,1,'UPDATE_JOB','Updated job #4 status to Done (Completed)','::1','2026-01-14 14:43:15'),(141,1,'CREATE_MECHANIC','Added mechanic: ดเ้ืกเ','::1','2026-01-14 14:52:50'),(142,1,'DELETE_MECHANIC','Deleted mechanic ID 8','::1','2026-01-14 14:52:55'),(143,1,'CREATE_JOB','Created job #5 for Vehicle กด5478','::1','2026-01-14 14:55:39'),(144,1,'UPDATE_JOB','Updated job #5 status to Waiting','::1','2026-01-14 14:55:58'),(145,1,'UPDATE_JOB','Updated job #5 status to Fixing','::1','2026-01-14 14:56:20'),(146,1,'UPDATE_JOB','Updated job #5 status to Done (Completed)','::1','2026-01-14 14:57:42'),(147,1,'CREATE_JOB','Created job #6 for Vehicle กด5478','::1','2026-01-14 15:13:26'),(148,1,'UPDATE_JOB','Updated job #6 status to Fixing','::1','2026-01-14 15:13:59'),(149,1,'UPDATE_JOB','Updated job #6 status to Done (Completed)','::1','2026-01-14 15:14:09'),(150,1,'CREATE_JOB','Created job #6 for Vehicle กด5478','::1','2026-01-14 15:17:19'),(151,1,'UPDATE_JOB','Updated job #6 status to Fixing','::1','2026-01-14 15:17:24'),(152,1,'UPDATE_JOB','Updated job #5 status to Done (Completed)','::1','2026-01-14 15:18:30'),(153,1,'DELETE_JOB','Deleted job #5','::1','2026-01-14 15:18:49'),(154,1,'DELETE_JOB','Deleted job #6','::1','2026-01-14 15:18:53'),(155,1,'CREATE_JOB','Created job #5 for Vehicle กด5478','::1','2026-01-14 15:19:15'),(156,1,'UPDATE_JOB','Updated job #5 status to Fixing','::1','2026-01-14 15:19:20'),(157,1,'LOGIN','User logged in successfully','::1','2026-01-14 20:56:56'),(158,1,'LOGIN','User logged in successfully','::1','2026-01-15 08:12:47'),(159,1,'CREATE_JOB','Created job #5 for Vehicle กก5879','::1','2026-01-15 08:58:56'),(160,1,'UPDATE_JOB','Updated job #5 status to Waiting','::1','2026-01-15 08:59:17'),(161,1,'UPDATE_JOB','Updated job #5 status to Waiting','::1','2026-01-15 08:59:53'),(162,1,'CREATE_JOB','Created job #6 for Vehicle กก5879','::1','2026-01-15 09:02:53'),(163,1,'UPDATE_JOB','Updated job #6 status to Waiting','::1','2026-01-15 09:02:58'),(164,1,'UPDATE_JOB','Updated job #5 status to Fixing','::1','2026-01-15 10:17:30'),(165,1,'CREATE_JOB','Created job #5 for Vehicle กก5879','::1','2026-01-15 10:19:33'),(166,1,'UPDATE_JOB','Updated job #5 status to Fixing','::1','2026-01-15 10:23:21'),(167,1,'UPDATE_JOB','Updated job #5 status to Paused','::1','2026-01-15 10:27:06'),(168,1,'UPDATE_JOB','Updated job #5 status to Fixing','::1','2026-01-15 10:31:49'),(169,1,'UPDATE_JOB','Updated job #5 status to Done (Completed)','::1','2026-01-15 10:33:17'),(170,1,'CREATE_JOB','Created job #6 for Vehicle กก5879','::1','2026-01-15 10:55:18'),(171,1,'UPDATE_JOB','Updated job #6 status to Waiting','::1','2026-01-15 10:56:54'),(172,1,'UPDATE_JOB','Updated job #6 status to Fixing','::1','2026-01-15 11:03:47'),(173,1,'UPDATE_JOB','Updated job #6 status to Fixing','::1','2026-01-15 11:05:33'),(174,1,'UPDATE_JOB','Updated job #6 status to Done (Completed)','::1','2026-01-15 11:09:27'),(175,1,'CREATE_JOB','Created job #7 for Vehicle กก5879','::1','2026-01-15 11:10:25'),(176,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:10:32'),(177,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:12:08'),(178,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:16:17'),(179,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:16:44'),(180,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:20:05'),(181,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:25:45'),(182,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:27:01'),(183,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:27:10'),(184,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:27:27'),(185,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:27:43'),(186,1,'CREATE_JOB','Created job #7 for Vehicle กก5879','::1','2026-01-15 11:31:26'),(187,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:31:32'),(188,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:31:54'),(189,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:33:37'),(190,1,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:34:05'),(191,NULL,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:39:03'),(192,NULL,'CREATE_JOB','Created job #8 for Vehicle TEST-123','::1','2026-01-15 11:40:05'),(193,NULL,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:43:11'),(194,NULL,'UPDATE_JOB','Updated job #7 status to Waiting','::1','2026-01-15 11:44:11'),(195,NULL,'UPDATE_JOB','Updated job #6 status to Done (Completed)','::1','2026-01-15 11:45:49'),(196,NULL,'CREATE_JOB','Created job #1 for Vehicle 112233','::1','2026-01-15 11:46:46'),(197,NULL,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-15 11:47:32'),(198,NULL,'UPDATE_JOB','Updated job #1 status to Done (Completed)','::1','2026-01-15 11:47:42'),(199,NULL,'CREATE_JOB','Created job #2 for Vehicle 1111','::1','2026-01-15 11:48:04'),(200,NULL,'UPDATE_JOB','Updated job #2 status to Waiting','::1','2026-01-15 11:48:15'),(201,NULL,'CREATE_JOB','Created job #3 for Vehicle 112233','::1','2026-01-15 11:48:31'),(202,NULL,'UPDATE_JOB','Updated job #3 status to Waiting','::1','2026-01-15 11:48:59'),(203,1,'CREATE_JOB','Created job #1 for Vehicle กก5879','::1','2026-01-15 11:50:06'),(204,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-15 11:50:28'),(205,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-15 11:50:53'),(206,1,'UPDATE_JOB','Updated job #1 status to Done (Completed)','::1','2026-01-15 11:51:36'),(207,1,'CREATE_JOB','Created job #1 for Vehicle กก5879','::1','2026-01-15 11:53:32'),(208,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-15 13:09:02'),(209,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-15 13:09:13'),(210,1,'CREATE_JOB','Created job #2 for Vehicle ดด.6987','::1','2026-01-15 13:10:59'),(211,1,'UPDATE_JOB','Updated job #2 status to Waiting','::1','2026-01-15 13:11:05'),(212,1,'UPDATE_JOB','Updated job #1 status to Done (Completed)','::1','2026-01-15 13:11:40'),(213,1,'UPDATE_JOB','Updated job #2 status to Fixing','::1','2026-01-15 13:12:14'),(214,1,'UPDATE_JOB','Updated job #2 status to Paused','::1','2026-01-15 13:16:52'),(215,1,'LOGIN','User logged in successfully','::1','2026-01-15 13:21:55'),(216,1,'LOGIN','User logged in successfully','::1','2026-01-15 13:22:00'),(217,1,'UPDATE_JOB','Updated job #2 status to Fixing','::1','2026-01-15 13:22:13'),(218,1,'UPDATE_JOB','Updated job #2 status to Done (Completed)','::1','2026-01-15 13:30:48'),(219,1,'CREATE_JOB','Created job #3 for Vehicle ดด6987','::1','2026-01-15 13:35:13'),(220,1,'UPDATE_JOB','Updated job #3 status to Waiting','::1','2026-01-15 13:35:26'),(221,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-15 13:42:12'),(222,1,'UPDATE_JOB','Updated job #3 status to Done (Completed)','::1','2026-01-15 13:43:05'),(223,1,'CREATE_JOB','Created job #4 for Vehicle พร5478','::1','2026-01-15 13:43:36'),(224,1,'UPDATE_JOB','Updated job #4 status to Waiting','::1','2026-01-15 13:43:41'),(225,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-15 13:45:12'),(226,1,'UPDATE_JOB','Updated job #4 status to Paused','::1','2026-01-15 13:47:55'),(227,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-15 13:50:55'),(228,1,'UPDATE_JOB','Updated job #4 status to Done (Completed)','::1','2026-01-15 13:53:48'),(229,1,'CREATE_JOB','Created job #5 for Vehicle ยน5896','::1','2026-01-15 14:01:49'),(230,1,'UPDATE_JOB','Updated job #5 status to Waiting','::1','2026-01-15 14:01:53'),(231,1,'UPDATE_JOB','Updated job #5 status to Fixing','::1','2026-01-15 14:03:54'),(232,1,'UPDATE_JOB','Updated job #5 status to Fixing','::1','2026-01-15 14:11:49'),(233,1,'CREATE_JOB','Created job #6 for Vehicle นย5879','::1','2026-01-15 14:13:57'),(234,1,'UPDATE_JOB','Updated job #6 status to Waiting','::1','2026-01-15 14:14:01'),(235,1,'UPDATE_JOB','Updated job #6 status to Fixing','::1','2026-01-15 14:14:56'),(236,1,'CREATE_JOB','Created job #1 for Vehicle นย5879','::1','2026-01-15 14:50:53'),(237,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-15 14:51:28'),(238,1,'DELETE_JOB','Deleted job #1','::1','2026-01-15 14:51:55'),(239,1,'CREATE_JOB','Created job #1 for Vehicle นย5879','::1','2026-01-15 14:52:09'),(240,1,'UPDATE_JOB','Updated job #1 status to Waiting','::1','2026-01-15 14:52:16'),(241,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-15 14:56:34'),(242,1,'UPDATE_JOB','Updated job #1 status to Paused','::1','2026-01-15 15:03:59'),(243,1,'UPDATE_JOB','Updated job #1 status to Fixing','::1','2026-01-15 15:04:30'),(244,1,'UPDATE_JOB','Updated job #1 status to Done (Completed)','::1','2026-01-15 15:04:37'),(245,1,'CREATE_JOB','Created job #2 for Vehicle นย5879','::1','2026-01-15 15:50:03'),(246,1,'UPDATE_JOB','Updated job #2 status to Waiting','::1','2026-01-15 15:50:12'),(247,1,'UPDATE_JOB','Updated job #2 status to Fixing','::1','2026-01-15 15:50:39'),(248,1,'UPDATE_JOB','Updated job #2 status to Done (Completed)','::1','2026-01-15 15:59:23'),(249,1,'CREATE_JOB','Created job #3 for Vehicle พร2589','::1','2026-01-15 16:08:56'),(250,1,'UPDATE_JOB','Updated job #3 status to Waiting','::1','2026-01-15 16:09:01'),(251,1,'UPDATE_JOB','Updated job #3 status to Fixing','::1','2026-01-15 16:11:38'),(252,1,'LOGIN','User logged in successfully','::1','2026-01-16 08:07:23'),(253,1,'UPDATE_JOB','Updated job #3 status to Done (Completed)','::1','2026-01-16 08:07:54'),(254,1,'UPDATE_MECHANIC','Updated mechanic ID 5 (ช่างสี่)','::1','2026-01-16 08:57:22'),(255,1,'UPDATE_MECHANIC','Updated mechanic ID 7 (ช่างใหม่)','::1','2026-01-16 08:58:32'),(256,1,'UPDATE_MECHANIC','Updated mechanic ID 6 (เด็กฝึกงาน1)','::1','2026-01-16 09:01:16'),(257,1,'CREATE_JOB','Created job #4 for Vehicle รน4578','::1','2026-01-16 09:06:48'),(258,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-16 09:06:54'),(259,1,'CREATE_JOB','Created job #4 for Vehicle รน4578','::1','2026-01-16 09:08:20'),(260,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-16 09:08:37'),(261,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-16 09:08:50'),(262,1,'UPDATE_JOB','Updated job #4 status to Done (Completed)','::1','2026-01-16 09:12:09'),(263,1,'CREATE_JOB','Created job #4 for Vehicle รน4578','::1','2026-01-16 09:28:05'),(264,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-16 09:28:23'),(265,1,'CREATE_JOB','Created job #4 for Vehicle ยน5896','::1','2026-01-16 09:29:21'),(266,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-16 09:29:28'),(267,1,'CREATE_JOB','Created job #4 for Vehicle ยน5896','::1','2026-01-16 09:32:55'),(268,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-16 09:33:02'),(269,1,'UPDATE_JOB','Updated job #4 status to Paused','::1','2026-01-16 09:42:50'),(270,1,'UPDATE_JOB','Updated job #4 status to Fixing','::1','2026-01-16 09:44:33'),(271,1,'UPDATE_JOB','Updated job #4 status to Done (Completed)','::1','2026-01-16 15:01:47'),(272,1,'UPDATE_MECHANIC','Updated mechanic ID 1 (หัวหน้าช่าง)','::1','2026-01-16 16:56:51'),(273,1,'UPDATE_MECHANIC','Updated mechanic ID 1 (หัวหน้าช่าง)','::1','2026-01-16 16:56:57'),(274,1,'UPDATE_MECHANIC','Updated mechanic ID 1 (หัวหน้าช่าง)','::1','2026-01-16 16:57:22'),(275,1,'UPDATE_MECHANIC','Updated mechanic ID 1 (หัวหน้าช่าง)','::1','2026-01-16 16:57:33'),(276,1,'UPDATE_MECHANIC','Updated mechanic ID 1 (หัวหน้าช่าง)','::1','2026-01-16 16:58:06'),(277,1,'UPDATE_MECHANIC','Updated mechanic ID 1 (หัวหน้าช่าง)','::1','2026-01-16 16:58:31'),(278,1,'UPDATE_MECHANIC','Updated mechanic ID 1 (หัวหน้าช่าง)','::1','2026-01-16 16:58:38'),(279,1,'UPDATE_MECHANIC','Updated mechanic ID 1 (หัวหน้าช่าง)','::1','2026-01-16 16:59:16'),(280,1,'UPDATE_MECHANIC','Updated mechanic ID 1 (หัวหน้าช่าง)','::1','2026-01-16 16:59:31'),(281,1,'UPDATE_MECHANIC','Updated mechanic ID 1 (หัวหน้าช่าง)','::1','2026-01-16 17:00:09'),(282,1,'LOGIN','User logged in successfully','::1','2026-01-17 08:28:28');
/*!40000 ALTER TABLE `system_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `technicians`
--

DROP TABLE IF EXISTS `technicians`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `technicians` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `level` enum('Junior','Senior','Master') DEFAULT 'Junior',
  `department` varchar(50) DEFAULT 'General',
  `user_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_tech_user` (`user_id`),
  CONSTRAINT `fk_tech_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `technicians`
--

LOCK TABLES `technicians` WRITE;
/*!40000 ALTER TABLE `technicians` DISABLE KEYS */;
INSERT INTO `technicians` VALUES (1,'ช่างหนึ่ง','mechanic_1_1767669592.png','Junior','General',NULL),(2,'ช่างสอง','mechanic_2_1767669906.jpg','Junior','General',NULL),(3,'ช่างสาม','mechanic_3_1767670187.png','Junior','General',NULL),(4,'หัวหน้าช่าง','mechanic_4_1767669807.png','Junior','General',NULL),(5,'ช่างสี่',NULL,'Junior','General',NULL),(6,'ช่าง(เด็กฝึกงาน)',NULL,'Junior','General',NULL),(7,'ช่างห้า',NULL,'Junior','General',NULL);
/*!40000 ALTER TABLE `technicians` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_id` varchar(20) DEFAULT NULL,
  `name` varchar(100) NOT NULL DEFAULT 'Admin',
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `emp_id` (`emp_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,NULL,'Admin','admin','$2y$10$SOmJXc13n.Nfwrej85pm9.bvgoe9KhO79Z9jO4XlJ8dM.SUrduVBm','admin','2026-01-05 01:59:58');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vehicles`
--

DROP TABLE IF EXISTS `vehicles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vehicles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `license_plate` varchar(20) NOT NULL,
  `vin` varchar(50) DEFAULT NULL,
  `model_year` varchar(100) DEFAULT NULL,
  `mileage` int(11) DEFAULT NULL,
  `owner_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `license_plate` (`license_plate`)
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vehicles`
--

LOCK TABLES `vehicles` WRITE;
/*!40000 ALTER TABLE `vehicles` DISABLE KEYS */;
INSERT INTO `vehicles` VALUES (1,'กจ2589','GT2369741','BYD atto 3',68999,'วรากร เขียนดี',NULL,'2025-12-22 02:00:10'),(2,'ดพ8999','GH1329901124','BYD atto 3',65000,'สำราณ คานทอง','','2025-12-22 02:34:12'),(3,'รน6974','TY258147','BYD SEALION 7',78900,'ชัยพล งานดี','','2025-12-22 02:43:25'),(4,'สร8523','ืNG458796','BYD M6',89000,'วรรณดี งามพร้อม','123456789','2025-12-22 03:56:54'),(5,'ยน5896','455566','BYD M6',77,'ชนะ พาสิน','089647777','2025-12-23 01:40:36'),(6,'3656','KU852456','BYD SEAL',5000,'จันทร์  อาทิต','','2025-12-23 03:55:26'),(7,'69777','77777777777','BYD SEALION 6 DM-i',66666,'ชัยพล งานดี','','2025-12-23 03:57:23'),(8,'ธณ7894','KU852456','BYD ATTO 3',2000,'นากาตะ สากาอิ','0877799546','2025-12-24 08:38:34'),(9,'กข1515','ET789456','BYD SEAL',20000,'สมบัติ','','2026-01-05 02:32:12'),(10,'ออ1234','พพ5456757572','BYD SEALION 7',7000,'ทรงชัย นาคา','0441234564','2026-01-05 03:07:30'),(13,'ภถ4589','io78965412','BYD ATTO 3',12222,'นางไทย ใจเดียว','0877799546','2026-01-05 09:31:11'),(14,'รน4569','gy78945622','BYD SEAL',20000,'อาทิต ตะวัน','0930125879','2026-01-05 09:48:58'),(15,'พน4589','เเเ454634563','BYD DOLPHIN',NULL,'หำพะเหพำั','7687684','2026-01-05 09:51:29'),(16,'ฟกหเดฟ','่ัพาพัด','กดกฟห',NULL,'้่พะ่กะ','ะก่กำะ','2026-01-06 03:54:33'),(17,'ิอกหิกหิก','แกหอหอ','BYD SEAL',NULL,'กหอฟกหิ','ดกิห้ดิ','2026-01-06 03:57:34'),(18,'ดร4589','หพ456789','BYD ATTO 3',24555,'พนง ','02458963','2026-01-06 04:00:18'),(19,'กหเหกเ','2543453453453453','BYD DOLPHIN',7667543,'ชนะ พาสิน','25737375325','2026-01-08 09:55:44'),(20,'พร5478','KU852456','BYD ATTO 3',55888,'ชนะ พาสิน','0879632546','2026-01-09 01:18:30'),(21,'rr6455','gytftycvyt','BYD SEALION 6',20000,'จันทร์  อาทิต','5646456','2026-01-09 03:19:32'),(22,'กด1234','ER45698745896','BYD SEALION 6',8000,'ดวงใจ  สายใจ','0254789645','2026-01-12 04:16:27'),(23,'พน258','GH65655695959','BYD SEAL',112233,'ด้วยกัน  มันดี','025879899','2026-01-12 04:31:04'),(24,'้ด้ด้','พะัีกะี่ก','ดปืปดื้ปด',5434563,'ะพ้ีหพีห','5436453','2026-01-12 04:56:19'),(25,'พร5477','KU852456','BYD SEALION 6',53255,'จันทร์  อาทิต','0930121453','2026-01-12 05:53:51'),(26,'หเอหกฟิ','89+8+','BYD M6',12222,'ฟหอเดฟ','หเหำพเ้ห','2026-01-12 06:43:20'),(27,'กเหก','3ำก้พกป่ดป่','BYD SEAL 5 DM-i',5343,'ดำฟดำ','0877799546','2026-01-12 08:06:38'),(28,'กด้ิหด','ฟหดอฟหอดเฟห5638683','BYD DOLPHIN',536453,'ชนะ พาสิน','87678678674','2026-01-12 08:17:49'),(29,'พำ้เำพ','io78965412','BYD M6',832875,'จันทร์  อาทิต','2452542','2026-01-13 03:35:03'),(30,'ิดกหิหดิ','เพเำพ','BYD SEAL',553,'จันทร์  อาทิต','2563','2026-01-13 04:51:57'),(31,'กด5897','กดะ8688555133','BYD SEAL',3666,'พาลทอง มาครับ','0369875469','2026-01-13 06:28:00'),(32,'พีร4532453','เ้534354354','BYD DOLPHIN',1212,'นากาตะ สากาอิ','3543473456','2026-01-13 06:30:07'),(33,'dsfg','dghd535353','BYD ATTO 3',58763,'จันทร์  อาทิต','0930121453','2026-01-13 06:31:02'),(34,'นย5879','KU852456','BYD M6',22222,'นากาตะ สากาอิ','0877799546','2026-01-13 06:41:41'),(35,'ผป2587','TY5879','BYD DOLPHIN',3000,'นางไทย ใจเดียว','0877755548','2026-01-13 08:02:36'),(36,'ธณ525','io78965412','BYD DOLPHIN',5555,'นากาตะ สากาอิ','0877799546','2026-01-13 09:02:46'),(37,'พร2589','DF222225','BYD ATTO 3',55556,'ชนะ พาสิน','098745699','2026-01-14 01:26:28'),(38,'กด5478','DF222225','',2111,'อฟกหอฟกิอ','หกิอหกิหก','2026-01-14 07:55:39'),(39,'877744','DF222225','BYD M6',22245,'454564564','0877789658','2026-01-15 01:58:56'),(46,'กก5879_1768451145_7',NULL,'BYD M6',22245,'พะนะ','0877789658','2026-01-15 04:25:45'),(47,'กก5879_1768451221_7',NULL,'BYD M6',22245,'พะนะ','0877789658','2026-01-15 04:27:01'),(48,'888',NULL,'BYD M6',22245,'พะนะ','0877789658','2026-01-15 04:27:10'),(49,'กก5879_1768451263_7',NULL,'BYD M6',22245,'พะนะ','0877789658','2026-01-15 04:27:43'),(50,'TEST-123','','Tesla Model 3',0,'John Doe','0123456789','2026-01-15 04:40:05'),(51,'112233','112233','Tesla Model 3',4564,'กัีมพล','0877789658','2026-01-15 04:46:46'),(52,'1111','112233','BYD SEALION 7',123,'1','121','2026-01-15 04:48:04'),(53,'กก5879','DF222225','BYD M6',22245,'ชนะ พาสิน','0877789658','2026-01-15 04:50:06'),(54,'ดด.6987','KU852456','',36877,'จันทร์  อาทิต','084569745','2026-01-15 06:10:59'),(55,'ดด6987','KU852456','',36877,'นางไทย ใจเดียว','255855555','2026-01-15 06:35:13'),(56,'รน4578','KU852456','BYD M6',25852,'นาโตะ โซยะ','0474445853','2026-01-16 02:06:48');
/*!40000 ALTER TABLE `vehicles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warranty_claims`
--

DROP TABLE IF EXISTS `warranty_claims`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `warranty_claims` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_id` int(11) NOT NULL,
  `fault_code` varchar(50) DEFAULT NULL,
  `cause` text DEFAULT NULL,
  `correction` text DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL COMMENT 'Manager User ID',
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `image_path` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `job_id` (`job_id`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `warranty_claims_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `warranty_claims_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warranty_claims`
--

LOCK TABLES `warranty_claims` WRITE;
/*!40000 ALTER TABLE `warranty_claims` DISABLE KEYS */;
/*!40000 ALTER TABLE `warranty_claims` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-01-17  8:36:08
