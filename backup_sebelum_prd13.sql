-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: spp_sma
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
-- Table structure for table `academic_years`
--

DROP TABLE IF EXISTS `academic_years`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `academic_years` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `semester` enum('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `academic_years_name_semester_unique` (`name`,`semester`),
  KEY `academic_years_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `academic_years`
--

LOCK TABLES `academic_years` WRITE;
/*!40000 ALTER TABLE `academic_years` DISABLE KEYS */;
INSERT INTO `academic_years` VALUES (1,'2026/2027','Ganjil','2026-07-01','2026-12-31',1,'2026-11-23 04:33:36','2026-11-23 04:33:36');
/*!40000 ALTER TABLE `academic_years` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `activity` varchar(255) NOT NULL,
  `subject_type` varchar(255) DEFAULT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_index` (`user_id`),
  KEY `activity_logs_activity_index` (`activity`),
  KEY `activity_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `activity_logs_created_at_index` (`created_at`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=106 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,1,'create_invoice','Invoice',1,'Membuat tagihan INV-202611-0001 untuk Andi Saputra (2026-07).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(2,1,'create_invoice','Invoice',2,'Membuat tagihan INV-202611-0002 untuk Andi Saputra (2026-08).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(3,1,'create_invoice','Invoice',3,'Membuat tagihan INV-202611-0003 untuk Andi Saputra (2026-09).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(4,1,'create_invoice','Invoice',4,'Membuat tagihan INV-202611-0004 untuk Andi Saputra (2026-10).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(5,1,'create_invoice','Invoice',5,'Membuat tagihan INV-202611-0005 untuk Andi Saputra (2026-11).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(6,1,'create_invoice','Invoice',6,'Membuat tagihan INV-202611-0006 untuk Andi Saputra (Ganjil 2026/2027).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(7,1,'create_invoice','Invoice',7,'Membuat tagihan INV-202611-0007 untuk Bunga Citra (2026-07).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(8,1,'create_invoice','Invoice',8,'Membuat tagihan INV-202611-0008 untuk Bunga Citra (2026-08).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(9,1,'create_invoice','Invoice',9,'Membuat tagihan INV-202611-0009 untuk Bunga Citra (2026-09).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(10,1,'create_invoice','Invoice',10,'Membuat tagihan INV-202611-0010 untuk Bunga Citra (2026-10).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(11,1,'create_invoice','Invoice',11,'Membuat tagihan INV-202611-0011 untuk Bunga Citra (2026-11).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(12,1,'create_invoice','Invoice',12,'Membuat tagihan INV-202611-0012 untuk Bunga Citra (Ganjil 2026/2027).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(13,1,'create_invoice','Invoice',13,'Membuat tagihan INV-202611-0013 untuk Candra Wijaya (2026-07).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(14,1,'create_invoice','Invoice',14,'Membuat tagihan INV-202611-0014 untuk Candra Wijaya (2026-08).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(15,1,'create_invoice','Invoice',15,'Membuat tagihan INV-202611-0015 untuk Candra Wijaya (2026-09).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(16,1,'create_invoice','Invoice',16,'Membuat tagihan INV-202611-0016 untuk Candra Wijaya (2026-10).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(17,1,'create_invoice','Invoice',17,'Membuat tagihan INV-202611-0017 untuk Candra Wijaya (2026-11).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(18,1,'create_invoice','Invoice',18,'Membuat tagihan INV-202611-0018 untuk Candra Wijaya (Ganjil 2026/2027).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(19,1,'create_invoice','Invoice',19,'Membuat tagihan INV-202611-0019 untuk Dina Permata (2026-07).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(20,1,'create_invoice','Invoice',20,'Membuat tagihan INV-202611-0020 untuk Dina Permata (2026-08).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(21,1,'create_invoice','Invoice',21,'Membuat tagihan INV-202611-0021 untuk Dina Permata (2026-09).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(22,1,'create_invoice','Invoice',22,'Membuat tagihan INV-202611-0022 untuk Dina Permata (2026-10).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(23,1,'create_invoice','Invoice',23,'Membuat tagihan INV-202611-0023 untuk Dina Permata (2026-11).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(24,1,'create_invoice','Invoice',24,'Membuat tagihan INV-202611-0024 untuk Dina Permata (Ganjil 2026/2027).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(25,1,'create_invoice','Invoice',25,'Membuat tagihan INV-202611-0025 untuk Eka Nugraha (2026-07).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(26,1,'create_invoice','Invoice',26,'Membuat tagihan INV-202611-0026 untuk Eka Nugraha (2026-08).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(27,1,'create_invoice','Invoice',27,'Membuat tagihan INV-202611-0027 untuk Eka Nugraha (2026-09).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(28,1,'create_invoice','Invoice',28,'Membuat tagihan INV-202611-0028 untuk Eka Nugraha (2026-10).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(29,1,'create_invoice','Invoice',29,'Membuat tagihan INV-202611-0029 untuk Eka Nugraha (2026-11).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(30,1,'create_invoice','Invoice',30,'Membuat tagihan INV-202611-0030 untuk Eka Nugraha (Ganjil 2026/2027).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(31,1,'create_invoice','Invoice',31,'Membuat tagihan INV-202611-0031 untuk Fani Maharani (2026-07).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(32,1,'create_invoice','Invoice',32,'Membuat tagihan INV-202611-0032 untuk Fani Maharani (2026-08).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(33,1,'create_invoice','Invoice',33,'Membuat tagihan INV-202611-0033 untuk Fani Maharani (2026-09).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(34,1,'create_invoice','Invoice',34,'Membuat tagihan INV-202611-0034 untuk Fani Maharani (2026-10).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(35,1,'create_invoice','Invoice',35,'Membuat tagihan INV-202611-0035 untuk Fani Maharani (2026-11).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(36,1,'create_invoice','Invoice',36,'Membuat tagihan INV-202611-0036 untuk Fani Maharani (Ganjil 2026/2027).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(37,1,'create_invoice','Invoice',37,'Membuat tagihan INV-202611-0037 untuk Galang Pratama (2026-07).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(38,1,'create_invoice','Invoice',38,'Membuat tagihan INV-202611-0038 untuk Galang Pratama (2026-08).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(39,1,'create_invoice','Invoice',39,'Membuat tagihan INV-202611-0039 untuk Galang Pratama (2026-09).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(40,1,'create_invoice','Invoice',40,'Membuat tagihan INV-202611-0040 untuk Galang Pratama (2026-10).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(41,1,'create_invoice','Invoice',41,'Membuat tagihan INV-202611-0041 untuk Galang Pratama (2026-11).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(42,1,'create_invoice','Invoice',42,'Membuat tagihan INV-202611-0042 untuk Galang Pratama (Ganjil 2026/2027).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(43,1,'create_invoice','Invoice',43,'Membuat tagihan INV-202611-0043 untuk Hana Kirana (2026-07).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(44,1,'create_invoice','Invoice',44,'Membuat tagihan INV-202611-0044 untuk Hana Kirana (2026-08).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(45,1,'create_invoice','Invoice',45,'Membuat tagihan INV-202611-0045 untuk Hana Kirana (2026-09).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(46,1,'create_invoice','Invoice',46,'Membuat tagihan INV-202611-0046 untuk Hana Kirana (2026-10).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(47,1,'create_invoice','Invoice',47,'Membuat tagihan INV-202611-0047 untuk Hana Kirana (2026-11).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(48,1,'create_invoice','Invoice',48,'Membuat tagihan INV-202611-0048 untuk Hana Kirana (Ganjil 2026/2027).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(49,1,'create_invoice','Invoice',49,'Membuat tagihan INV-202611-0049 untuk Irfan Maulana (2026-07).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(50,1,'create_invoice','Invoice',50,'Membuat tagihan INV-202611-0050 untuk Irfan Maulana (2026-08).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(51,1,'create_invoice','Invoice',51,'Membuat tagihan INV-202611-0051 untuk Irfan Maulana (2026-09).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(52,1,'create_invoice','Invoice',52,'Membuat tagihan INV-202611-0052 untuk Irfan Maulana (2026-10).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(53,1,'create_invoice','Invoice',53,'Membuat tagihan INV-202611-0053 untuk Irfan Maulana (2026-11).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(54,1,'create_invoice','Invoice',54,'Membuat tagihan INV-202611-0054 untuk Irfan Maulana (Ganjil 2026/2027).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(55,1,'create_invoice','Invoice',55,'Membuat tagihan INV-202611-0055 untuk Jihan Salsabila (2026-07).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(56,1,'create_invoice','Invoice',56,'Membuat tagihan INV-202611-0056 untuk Jihan Salsabila (2026-08).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(57,1,'create_invoice','Invoice',57,'Membuat tagihan INV-202611-0057 untuk Jihan Salsabila (2026-09).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(58,1,'create_invoice','Invoice',58,'Membuat tagihan INV-202611-0058 untuk Jihan Salsabila (2026-10).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(59,1,'create_invoice','Invoice',59,'Membuat tagihan INV-202611-0059 untuk Jihan Salsabila (2026-11).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(60,1,'create_invoice','Invoice',60,'Membuat tagihan INV-202611-0060 untuk Jihan Salsabila (Ganjil 2026/2027).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(61,1,'create_invoice','Invoice',61,'Membuat tagihan INV-202611-0061 untuk Krisna Adi (2026-07).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(62,1,'create_invoice','Invoice',62,'Membuat tagihan INV-202611-0062 untuk Krisna Adi (2026-08).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(63,1,'create_invoice','Invoice',63,'Membuat tagihan INV-202611-0063 untuk Krisna Adi (2026-09).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(64,1,'create_invoice','Invoice',64,'Membuat tagihan INV-202611-0064 untuk Krisna Adi (2026-10).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(65,1,'create_invoice','Invoice',65,'Membuat tagihan INV-202611-0065 untuk Krisna Adi (2026-11).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(66,1,'create_invoice','Invoice',66,'Membuat tagihan INV-202611-0066 untuk Krisna Adi (Ganjil 2026/2027).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(67,1,'create_invoice','Invoice',67,'Membuat tagihan INV-202611-0067 untuk Laras Wulan (2026-07).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(68,1,'create_invoice','Invoice',68,'Membuat tagihan INV-202611-0068 untuk Laras Wulan (2026-08).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(69,1,'create_invoice','Invoice',69,'Membuat tagihan INV-202611-0069 untuk Laras Wulan (2026-09).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(70,1,'create_invoice','Invoice',70,'Membuat tagihan INV-202611-0070 untuk Laras Wulan (2026-10).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(71,1,'create_invoice','Invoice',71,'Membuat tagihan INV-202611-0071 untuk Laras Wulan (2026-11).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(72,1,'create_invoice','Invoice',72,'Membuat tagihan INV-202611-0072 untuk Laras Wulan (Ganjil 2026/2027).','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(73,1,'record_cash_payment','Payment',1,'Mencatat pembayaran tunai TRX-202611-000001 sebesar 250.000 untuk tagihan INV-202611-0001.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(74,1,'record_cash_payment','Payment',2,'Mencatat pembayaran tunai TRX-202611-000002 sebesar 250.000 untuk tagihan INV-202611-0002.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(75,1,'record_cash_payment','Payment',3,'Mencatat pembayaran tunai TRX-202611-000003 sebesar 250.000 untuk tagihan INV-202611-0003.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(76,1,'record_cash_payment','Payment',4,'Mencatat pembayaran tunai TRX-202611-000004 sebesar 250.000 untuk tagihan INV-202611-0004.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(77,1,'record_cash_payment','Payment',5,'Mencatat pembayaran tunai TRX-202611-000005 sebesar 500.000 untuk tagihan INV-202611-0006.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(78,1,'record_cash_payment','Payment',6,'Mencatat pembayaran tunai TRX-202611-000006 sebesar 250.000 untuk tagihan INV-202611-0007.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(79,1,'record_cash_payment','Payment',7,'Mencatat pembayaran tunai TRX-202611-000007 sebesar 250.000 untuk tagihan INV-202611-0008.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(80,1,'record_cash_payment','Payment',8,'Mencatat pembayaran tunai TRX-202611-000008 sebesar 250.000 untuk tagihan INV-202611-0009.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(81,1,'record_cash_payment','Payment',9,'Mencatat pembayaran tunai TRX-202611-000009 sebesar 250.000 untuk tagihan INV-202611-0010.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(82,1,'record_cash_payment','Payment',10,'Mencatat pembayaran tunai TRX-202611-000010 sebesar 500.000 untuk tagihan INV-202611-0012.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(83,1,'record_cash_payment','Payment',11,'Mencatat pembayaran tunai TRX-202611-000011 sebesar 250.000 untuk tagihan INV-202611-0013.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(84,1,'record_cash_payment','Payment',12,'Mencatat pembayaran tunai TRX-202611-000012 sebesar 250.000 untuk tagihan INV-202611-0014.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(85,1,'record_cash_payment','Payment',13,'Mencatat pembayaran tunai TRX-202611-000013 sebesar 250.000 untuk tagihan INV-202611-0015.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(86,1,'record_cash_payment','Payment',14,'Mencatat pembayaran tunai TRX-202611-000014 sebesar 250.000 untuk tagihan INV-202611-0016.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(87,1,'record_cash_payment','Payment',15,'Mencatat pembayaran tunai TRX-202611-000015 sebesar 500.000 untuk tagihan INV-202611-0018.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(88,1,'record_cash_payment','Payment',16,'Mencatat pembayaran tunai TRX-202611-000016 sebesar 250.000 untuk tagihan INV-202611-0019.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(89,1,'record_cash_payment','Payment',17,'Mencatat pembayaran tunai TRX-202611-000017 sebesar 250.000 untuk tagihan INV-202611-0020.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(90,1,'record_cash_payment','Payment',18,'Mencatat pembayaran tunai TRX-202611-000018 sebesar 250.000 untuk tagihan INV-202611-0021.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(91,1,'record_cash_payment','Payment',19,'Mencatat pembayaran tunai TRX-202611-000019 sebesar 250.000 untuk tagihan INV-202611-0022.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(92,1,'record_cash_payment','Payment',20,'Mencatat pembayaran tunai TRX-202611-000020 sebesar 500.000 untuk tagihan INV-202611-0024.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(93,1,'record_cash_payment','Payment',21,'Mencatat pembayaran tunai TRX-202611-000021 sebesar 250.000 untuk tagihan INV-202611-0025.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(94,1,'record_cash_payment','Payment',22,'Mencatat pembayaran tunai TRX-202611-000022 sebesar 100.000 untuk tagihan INV-202611-0026.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(95,1,'record_cash_payment','Payment',23,'Mencatat pembayaran tunai TRX-202611-000023 sebesar 500.000 untuk tagihan INV-202611-0030.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(96,1,'record_cash_payment','Payment',24,'Mencatat pembayaran tunai TRX-202611-000024 sebesar 250.000 untuk tagihan INV-202611-0031.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(97,1,'record_cash_payment','Payment',25,'Mencatat pembayaran tunai TRX-202611-000025 sebesar 100.000 untuk tagihan INV-202611-0032.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(98,1,'record_cash_payment','Payment',26,'Mencatat pembayaran tunai TRX-202611-000026 sebesar 500.000 untuk tagihan INV-202611-0036.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(99,1,'record_cash_payment','Payment',27,'Mencatat pembayaran tunai TRX-202611-000027 sebesar 250.000 untuk tagihan INV-202611-0037.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(100,1,'record_cash_payment','Payment',28,'Mencatat pembayaran tunai TRX-202611-000028 sebesar 100.000 untuk tagihan INV-202611-0038.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(101,1,'record_cash_payment','Payment',29,'Mencatat pembayaran tunai TRX-202611-000029 sebesar 250.000 untuk tagihan INV-202611-0043.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(102,1,'record_cash_payment','Payment',30,'Mencatat pembayaran tunai TRX-202611-000030 sebesar 100.000 untuk tagihan INV-202611-0044.','127.0.0.1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(103,1,'login',NULL,NULL,'Login berhasil','127.0.0.1','2026-11-23 18:51:10','2026-11-23 18:51:10'),(104,1,'login',NULL,NULL,'Login berhasil','127.0.0.1','2026-11-23 23:04:54','2026-11-23 23:04:54'),(105,1,'login',NULL,NULL,'Login berhasil','127.0.0.1','2026-11-23 23:27:17','2026-11-23 23:27:17');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `classes`
--

DROP TABLE IF EXISTS `classes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `classes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `grade` varchar(255) NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `classes_academic_year_id_grade_index` (`academic_year_id`,`grade`),
  KEY `classes_is_active_index` (`is_active`),
  CONSTRAINT `classes_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `classes`
--

LOCK TABLES `classes` WRITE;
/*!40000 ALTER TABLE `classes` DISABLE KEYS */;
INSERT INTO `classes` VALUES (1,'X IPA 1','X',1,1,'2026-11-23 04:33:36','2026-11-23 04:33:36'),(2,'XI IPA 1','XI',1,1,'2026-11-23 04:33:36','2026-11-23 04:33:36'),(3,'XII IPA 1','XII',1,1,'2026-11-23 04:33:36','2026-11-23 04:33:36');
/*!40000 ALTER TABLE `classes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `guardian_student`
--

DROP TABLE IF EXISTS `guardian_student`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `guardian_student` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `guardian_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `relationship` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `guardian_student_guardian_id_student_id_unique` (`guardian_id`,`student_id`),
  KEY `guardian_student_student_id_index` (`student_id`),
  CONSTRAINT `guardian_student_guardian_id_foreign` FOREIGN KEY (`guardian_id`) REFERENCES `guardians` (`id`) ON DELETE CASCADE,
  CONSTRAINT `guardian_student_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `guardian_student`
--

LOCK TABLES `guardian_student` WRITE;
/*!40000 ALTER TABLE `guardian_student` DISABLE KEYS */;
INSERT INTO `guardian_student` VALUES (1,1,1,'Ayah','2026-11-23 04:33:37','2026-11-23 04:33:37'),(2,1,2,'Ibu','2026-11-23 04:33:37','2026-11-23 04:33:37'),(3,2,3,'Ayah','2026-11-23 04:33:37','2026-11-23 04:33:37'),(4,2,4,'Ibu','2026-11-23 04:33:37','2026-11-23 04:33:37'),(5,3,5,'Ayah','2026-11-23 04:33:37','2026-11-23 04:33:37'),(6,3,6,'Ibu','2026-11-23 04:33:37','2026-11-23 04:33:37'),(7,4,7,'Ayah','2026-11-23 04:33:37','2026-11-23 04:33:37'),(8,4,8,'Ibu','2026-11-23 04:33:37','2026-11-23 04:33:37'),(9,5,9,'Ayah','2026-11-23 04:33:37','2026-11-23 04:33:37'),(10,5,10,'Ibu','2026-11-23 04:33:37','2026-11-23 04:33:37'),(11,6,11,'Ayah','2026-11-23 04:33:37','2026-11-23 04:33:37'),(12,6,12,'Ibu','2026-11-23 04:33:37','2026-11-23 04:33:37');
/*!40000 ALTER TABLE `guardian_student` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `guardians`
--

DROP TABLE IF EXISTS `guardians`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `guardians` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `guardians_user_id_unique` (`user_id`),
  CONSTRAINT `guardians_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `guardians`
--

LOCK TABLES `guardians` WRITE;
/*!40000 ALTER TABLE `guardians` DISABLE KEYS */;
INSERT INTO `guardians` VALUES (1,3,'087600339197','Jl. Melati No. 1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(2,4,'088900698674','Jl. Anggrek No. 12','2026-11-23 04:33:37','2026-11-23 04:33:37'),(3,5,'085800969868','Jl. Melati No. 1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(4,6,'086800775039','Jl. Anggrek No. 12','2026-11-23 04:33:37','2026-11-23 04:33:37'),(5,7,'086300615762','Jl. Melati No. 1','2026-11-23 04:33:37','2026-11-23 04:33:37'),(6,8,'083400302550','Jl. Anggrek No. 12','2026-11-23 04:33:37','2026-11-23 04:33:37');
/*!40000 ALTER TABLE `guardians` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(255) NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `payment_type_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `period` varchar(255) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `due_date` date NOT NULL,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `remaining_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('unpaid','partial','paid','overdue') NOT NULL DEFAULT 'unpaid',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_invoice_student_type_period` (`student_id`,`payment_type_id`,`period`),
  UNIQUE KEY `invoices_invoice_number_unique` (`invoice_number`),
  KEY `invoices_payment_type_id_foreign` (`payment_type_id`),
  KEY `invoices_created_by_foreign` (`created_by`),
  KEY `invoices_status_index` (`status`),
  KEY `invoices_academic_year_id_index` (`academic_year_id`),
  KEY `invoices_due_date_index` (`due_date`),
  KEY `invoices_period_index` (`period`),
  CONSTRAINT `invoices_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`),
  CONSTRAINT `invoices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `invoices_payment_type_id_foreign` FOREIGN KEY (`payment_type_id`) REFERENCES `payment_types` (`id`),
  CONSTRAINT `invoices_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=73 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,'INV-202611-0001',1,1,1,'2026-07',250000.00,'2026-08-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(2,'INV-202611-0002',1,1,1,'2026-08',250000.00,'2026-09-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(3,'INV-202611-0003',1,1,1,'2026-09',250000.00,'2026-10-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(4,'INV-202611-0004',1,1,1,'2026-10',250000.00,'2026-11-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(5,'INV-202611-0005',1,1,1,'2026-11',250000.00,'2026-12-05',0.00,250000.00,'unpaid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(6,'INV-202611-0006',1,2,1,'Ganjil 2026/2027',500000.00,'2026-08-30',500000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(7,'INV-202611-0007',2,1,1,'2026-07',250000.00,'2026-08-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(8,'INV-202611-0008',2,1,1,'2026-08',250000.00,'2026-09-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(9,'INV-202611-0009',2,1,1,'2026-09',250000.00,'2026-10-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(10,'INV-202611-0010',2,1,1,'2026-10',250000.00,'2026-11-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(11,'INV-202611-0011',2,1,1,'2026-11',250000.00,'2026-12-05',0.00,250000.00,'unpaid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(12,'INV-202611-0012',2,2,1,'Ganjil 2026/2027',500000.00,'2026-08-30',500000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(13,'INV-202611-0013',3,1,1,'2026-07',250000.00,'2026-08-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(14,'INV-202611-0014',3,1,1,'2026-08',250000.00,'2026-09-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(15,'INV-202611-0015',3,1,1,'2026-09',250000.00,'2026-10-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(16,'INV-202611-0016',3,1,1,'2026-10',250000.00,'2026-11-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(17,'INV-202611-0017',3,1,1,'2026-11',250000.00,'2026-12-05',0.00,250000.00,'unpaid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(18,'INV-202611-0018',3,2,1,'Ganjil 2026/2027',500000.00,'2026-08-30',500000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(19,'INV-202611-0019',4,1,1,'2026-07',250000.00,'2026-08-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(20,'INV-202611-0020',4,1,1,'2026-08',250000.00,'2026-09-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(21,'INV-202611-0021',4,1,1,'2026-09',250000.00,'2026-10-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(22,'INV-202611-0022',4,1,1,'2026-10',250000.00,'2026-11-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(23,'INV-202611-0023',4,1,1,'2026-11',250000.00,'2026-12-05',0.00,250000.00,'unpaid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(24,'INV-202611-0024',4,2,1,'Ganjil 2026/2027',500000.00,'2026-08-30',500000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(25,'INV-202611-0025',5,1,1,'2026-07',250000.00,'2026-08-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(26,'INV-202611-0026',5,1,1,'2026-08',250000.00,'2026-09-05',100000.00,150000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(27,'INV-202611-0027',5,1,1,'2026-09',250000.00,'2026-10-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(28,'INV-202611-0028',5,1,1,'2026-10',250000.00,'2026-11-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(29,'INV-202611-0029',5,1,1,'2026-11',250000.00,'2026-12-05',0.00,250000.00,'unpaid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(30,'INV-202611-0030',5,2,1,'Ganjil 2026/2027',500000.00,'2026-08-30',500000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(31,'INV-202611-0031',6,1,1,'2026-07',250000.00,'2026-08-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(32,'INV-202611-0032',6,1,1,'2026-08',250000.00,'2026-09-05',100000.00,150000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(33,'INV-202611-0033',6,1,1,'2026-09',250000.00,'2026-10-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(34,'INV-202611-0034',6,1,1,'2026-10',250000.00,'2026-11-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(35,'INV-202611-0035',6,1,1,'2026-11',250000.00,'2026-12-05',0.00,250000.00,'unpaid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(36,'INV-202611-0036',6,2,1,'Ganjil 2026/2027',500000.00,'2026-08-30',500000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(37,'INV-202611-0037',7,1,1,'2026-07',250000.00,'2026-08-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(38,'INV-202611-0038',7,1,1,'2026-08',250000.00,'2026-09-05',100000.00,150000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(39,'INV-202611-0039',7,1,1,'2026-09',250000.00,'2026-10-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(40,'INV-202611-0040',7,1,1,'2026-10',250000.00,'2026-11-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(41,'INV-202611-0041',7,1,1,'2026-11',250000.00,'2026-12-05',0.00,250000.00,'unpaid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(42,'INV-202611-0042',7,2,1,'Ganjil 2026/2027',500000.00,'2026-08-30',0.00,500000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(43,'INV-202611-0043',8,1,1,'2026-07',250000.00,'2026-08-05',250000.00,0.00,'paid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(44,'INV-202611-0044',8,1,1,'2026-08',250000.00,'2026-09-05',100000.00,150000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(45,'INV-202611-0045',8,1,1,'2026-09',250000.00,'2026-10-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(46,'INV-202611-0046',8,1,1,'2026-10',250000.00,'2026-11-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(47,'INV-202611-0047',8,1,1,'2026-11',250000.00,'2026-12-05',0.00,250000.00,'unpaid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(48,'INV-202611-0048',8,2,1,'Ganjil 2026/2027',500000.00,'2026-08-30',0.00,500000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(49,'INV-202611-0049',9,1,1,'2026-07',250000.00,'2026-08-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(50,'INV-202611-0050',9,1,1,'2026-08',250000.00,'2026-09-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(51,'INV-202611-0051',9,1,1,'2026-09',250000.00,'2026-10-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(52,'INV-202611-0052',9,1,1,'2026-10',250000.00,'2026-11-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(53,'INV-202611-0053',9,1,1,'2026-11',250000.00,'2026-12-05',0.00,250000.00,'unpaid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(54,'INV-202611-0054',9,2,1,'Ganjil 2026/2027',500000.00,'2026-08-30',0.00,500000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(55,'INV-202611-0055',10,1,1,'2026-07',250000.00,'2026-08-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(56,'INV-202611-0056',10,1,1,'2026-08',250000.00,'2026-09-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(57,'INV-202611-0057',10,1,1,'2026-09',250000.00,'2026-10-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(58,'INV-202611-0058',10,1,1,'2026-10',250000.00,'2026-11-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(59,'INV-202611-0059',10,1,1,'2026-11',250000.00,'2026-12-05',0.00,250000.00,'unpaid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(60,'INV-202611-0060',10,2,1,'Ganjil 2026/2027',500000.00,'2026-08-30',0.00,500000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(61,'INV-202611-0061',11,1,1,'2026-07',250000.00,'2026-08-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(62,'INV-202611-0062',11,1,1,'2026-08',250000.00,'2026-09-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(63,'INV-202611-0063',11,1,1,'2026-09',250000.00,'2026-10-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(64,'INV-202611-0064',11,1,1,'2026-10',250000.00,'2026-11-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(65,'INV-202611-0065',11,1,1,'2026-11',250000.00,'2026-12-05',0.00,250000.00,'unpaid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(66,'INV-202611-0066',11,2,1,'Ganjil 2026/2027',500000.00,'2026-08-30',0.00,500000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(67,'INV-202611-0067',12,1,1,'2026-07',250000.00,'2026-08-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(68,'INV-202611-0068',12,1,1,'2026-08',250000.00,'2026-09-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(69,'INV-202611-0069',12,1,1,'2026-09',250000.00,'2026-10-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(70,'INV-202611-0070',12,1,1,'2026-10',250000.00,'2026-11-05',0.00,250000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(71,'INV-202611-0071',12,1,1,'2026-11',250000.00,'2026-12-05',0.00,250000.00,'unpaid',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(72,'INV-202611-0072',12,2,1,'Ganjil 2026/2027',500000.00,'2026-08-30',0.00,500000.00,'overdue',NULL,1,'2026-11-23 04:33:37','2026-11-23 04:33:37');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'0001_01_01_000003_create_academic_years_table',1),(5,'0001_01_01_000004_create_classes_table',1),(6,'0001_01_01_000005_create_payment_types_table',1),(7,'0001_01_01_000006_create_payment_rates_table',1),(8,'0001_01_01_000007_create_guardians_table',1),(9,'0001_01_01_000008_create_students_table',1),(10,'0001_01_01_000009_create_guardian_student_table',1),(11,'0001_01_01_000010_create_invoices_table',1),(12,'0001_01_01_000011_create_payments_table',1),(13,'0001_01_01_000012_create_payment_verifications_table',1),(14,'0001_01_01_000013_create_activity_logs_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payment_rates`
--

DROP TABLE IF EXISTS `payment_rates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_rates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_type_id` bigint(20) unsigned NOT NULL,
  `academic_year_id` bigint(20) unsigned NOT NULL,
  `class_id` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `effective_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payment_rates_academic_year_id_foreign` (`academic_year_id`),
  KEY `payment_rates_class_id_foreign` (`class_id`),
  KEY `payment_rates_payment_type_id_academic_year_id_class_id_index` (`payment_type_id`,`academic_year_id`,`class_id`),
  KEY `payment_rates_effective_date_index` (`effective_date`),
  KEY `payment_rates_is_active_index` (`is_active`),
  CONSTRAINT `payment_rates_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payment_rates_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payment_rates_payment_type_id_foreign` FOREIGN KEY (`payment_type_id`) REFERENCES `payment_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_rates`
--

LOCK TABLES `payment_rates` WRITE;
/*!40000 ALTER TABLE `payment_rates` DISABLE KEYS */;
INSERT INTO `payment_rates` VALUES (1,1,1,NULL,250000.00,'2026-07-01',NULL,1,'2026-11-23 04:33:36','2026-11-23 04:33:36'),(2,2,1,NULL,500000.00,'2026-07-01',NULL,1,'2026-11-23 04:33:36','2026-11-23 04:33:36');
/*!40000 ALTER TABLE `payment_rates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payment_types`
--

DROP TABLE IF EXISTS `payment_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payment_types_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_types`
--

LOCK TABLES `payment_types` WRITE;
/*!40000 ALTER TABLE `payment_types` DISABLE KEYS */;
INSERT INTO `payment_types` VALUES (1,'SPP Bulanan','Sumbangan Pengembangan Pendidikan bulanan',1,'2026-11-23 04:33:36','2026-11-23 04:33:36'),(2,'Uang Kegiatan','Uang kegiatan semester ganjil',1,'2026-11-23 04:33:36','2026-11-23 04:33:36');
/*!40000 ALTER TABLE `payment_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payment_verifications`
--

DROP TABLE IF EXISTS `payment_verifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_verifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` bigint(20) unsigned NOT NULL,
  `verified_by` bigint(20) unsigned NOT NULL,
  `status` enum('verified','rejected') NOT NULL,
  `rejection_reason` text DEFAULT NULL,
  `verified_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payment_verifications_verified_by_foreign` (`verified_by`),
  KEY `payment_verifications_payment_id_index` (`payment_id`),
  KEY `payment_verifications_status_index` (`status`),
  CONSTRAINT `payment_verifications_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payment_verifications_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_verifications`
--

LOCK TABLES `payment_verifications` WRITE;
/*!40000 ALTER TABLE `payment_verifications` DISABLE KEYS */;
INSERT INTO `payment_verifications` VALUES (1,1,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(2,2,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(3,3,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(4,4,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(5,5,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(6,6,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(7,7,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(8,8,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(9,9,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(10,10,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(11,11,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(12,12,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(13,13,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(14,14,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(15,15,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(16,16,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(17,17,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(18,18,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(19,19,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(20,20,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(21,21,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(22,22,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(23,23,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(24,24,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(25,25,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(26,26,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(27,27,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(28,28,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(29,29,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(30,30,1,'verified',NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37'),(31,34,1,'rejected','Bukti transfer tidak jelas dan nominal tidak sesuai. Mohon unggah ulang bukti yang dapat dibaca.','2026-11-23 04:33:37','2026-11-23 04:33:37','2026-11-23 04:33:37');
/*!40000 ALTER TABLE `payment_verifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `transaction_number` varchar(255) NOT NULL,
  `invoice_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` enum('tunai','transfer') NOT NULL,
  `status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `payment_date` date NOT NULL,
  `proof_path` varchar(255) DEFAULT NULL,
  `submitted_by` bigint(20) unsigned NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_transaction_number_unique` (`transaction_number`),
  KEY `payments_submitted_by_foreign` (`submitted_by`),
  KEY `payments_invoice_id_index` (`invoice_id`),
  KEY `payments_status_index` (`status`),
  KEY `payments_payment_date_index` (`payment_date`),
  KEY `payments_payment_method_index` (`payment_method`),
  CONSTRAINT `payments_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,'TRX-202611-000001',1,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(2,'TRX-202611-000002',2,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(3,'TRX-202611-000003',3,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(4,'TRX-202611-000004',4,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(5,'TRX-202611-000005',6,500000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(6,'TRX-202611-000006',7,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(7,'TRX-202611-000007',8,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(8,'TRX-202611-000008',9,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(9,'TRX-202611-000009',10,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(10,'TRX-202611-000010',12,500000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(11,'TRX-202611-000011',13,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(12,'TRX-202611-000012',14,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(13,'TRX-202611-000013',15,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(14,'TRX-202611-000014',16,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(15,'TRX-202611-000015',18,500000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(16,'TRX-202611-000016',19,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(17,'TRX-202611-000017',20,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(18,'TRX-202611-000018',21,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(19,'TRX-202611-000019',22,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(20,'TRX-202611-000020',24,500000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(21,'TRX-202611-000021',25,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(22,'TRX-202611-000022',26,100000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(23,'TRX-202611-000023',30,500000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(24,'TRX-202611-000024',31,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(25,'TRX-202611-000025',32,100000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(26,'TRX-202611-000026',36,500000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(27,'TRX-202611-000027',37,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(28,'TRX-202611-000028',38,100000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(29,'TRX-202611-000029',43,250000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(30,'TRX-202611-000030',44,100000.00,'tunai','verified','2026-11-23',NULL,1,NULL,'2026-11-23 04:33:37','2026-11-23 04:33:37'),(31,'TRX-DEMO-0030',27,250000.00,'transfer','pending','2026-11-15','proofs/proof-6b042491acf71.png',5,'Transfer bank via ATM','2026-11-23 04:33:37','2026-11-23 04:33:37'),(32,'TRX-DEMO-0031',5,250000.00,'transfer','pending','2026-11-17','proofs/proof-6b042491b1549.png',3,'Transfer bank via ATM','2026-11-23 04:33:37','2026-11-23 04:33:37'),(33,'TRX-DEMO-0032',49,250000.00,'transfer','pending','2026-11-13','proofs/proof-6b042491b517b.png',7,'Transfer bank via ATM','2026-11-23 04:33:37','2026-11-23 04:33:37'),(34,'TRX-DEMO-0033',33,250000.00,'transfer','rejected','2026-11-19','proofs/proof-6b042491b8baa.png',5,'Transfer bank via ATM','2026-11-23 04:33:37','2026-11-23 04:33:37');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('3hwjMHgFSemUSjbitO9z8MBgtJM9908qWJU2Deqk',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiUWVjNUtWUXZSaEthTE5VNkxTSW1UbmI1RWg1NmNwTUxiZnU2WEk4bCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1796110477),('cvaUZm2HdMMwxPEjbaMDZqlNKimcq6nZeYrDrX52',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiNWdXMWxZb1VBaEI4SWVWM2JvUW5Ib25WTVdQcWh2YkpTUjlkdVdzRiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9iZW5kYWhhcmEvZGFzaGJvYXJkIjtzOjU6InJvdXRlIjtzOjE5OiJkYXNoYm9hcmQuYmVuZGFoYXJhIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiOTgwZWZiMGU2MmRlMjgwMTBiNjUwNzJiMTQ2YmVhMWU5Zjk1OGExMWIwM2Y4MmM4M2M2M2UwMmRjMGJmYjkyNCI7fQ==',1795500406),('wMVWMYf0xIYcZVkKYLJjUklNDqEySxI1cPMLABcO',NULL,'127.0.0.1','curl/8.22.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiZzUyNzJyMGVqN3BJdHNFWldDWjFQWFROUWNiOERibFNoTmVyWU1MaSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1795499814),('XAa60TGHrLXoslVoVlUsHoVszwqyxFQCcUNbFJqE',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','YTo1OntzOjY6Il90b2tlbiI7czo0MDoia0dNVUJKRXd3b3VaUGM2TkFkUm9iaWxCdVlsV3Q2TE1oSHRTRXEySCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9iZW5kYWhhcmEvZGFzaGJvYXJkIjtzOjU6InJvdXRlIjtzOjE5OiJkYXNoYm9hcmQuYmVuZGFoYXJhIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiOTgwZWZiMGU2MmRlMjgwMTBiNjUwNzJiMTQ2YmVhMWU5Zjk1OGExMWIwM2Y4MmM4M2M2M2UwMmRjMGJmYjkyNCI7fQ==',1795501705);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `students`
--

DROP TABLE IF EXISTS `students`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `students` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nis` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `gender` enum('L','P') NOT NULL,
  `class_id` bigint(20) unsigned DEFAULT NULL,
  `academic_year_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('aktif','nonaktif','lulus') NOT NULL DEFAULT 'aktif',
  `address` text DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `students_nis_unique` (`nis`),
  KEY `students_class_id_index` (`class_id`),
  KEY `students_academic_year_id_index` (`academic_year_id`),
  KEY `students_status_index` (`status`),
  CONSTRAINT `students_academic_year_id_foreign` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `students_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `students`
--

LOCK TABLES `students` WRITE;
/*!40000 ALTER TABLE `students` DISABLE KEYS */;
INSERT INTO `students` VALUES (1,'20260001','Andi Saputra','L',1,1,'aktif','Jl. Melati No. 1','088800219366','2026-11-23 04:33:36','2026-11-23 04:33:36'),(2,'20260002','Bunga Citra','P',1,1,'aktif','Jl. Mawar No. 5','083600273381','2026-11-23 04:33:36','2026-11-23 04:33:36'),(3,'20260003','Candra Wijaya','L',1,1,'aktif','Jl. Anggrek No. 12','088800173182','2026-11-23 04:33:36','2026-11-23 04:33:36'),(4,'20260004','Dina Permata','P',1,1,'aktif','Jl. Kenanga No. 8','083100186158','2026-11-23 04:33:36','2026-11-23 04:33:36'),(5,'20260005','Eka Nugraha','L',2,1,'aktif','Jl. Melati No. 1','088700495546','2026-11-23 04:33:36','2026-11-23 04:33:36'),(6,'20260006','Fani Maharani','P',2,1,'aktif','Jl. Mawar No. 5','082900162085','2026-11-23 04:33:36','2026-11-23 04:33:36'),(7,'20260007','Galang Pratama','L',2,1,'aktif','Jl. Anggrek No. 12','087400285249','2026-11-23 04:33:36','2026-11-23 04:33:36'),(8,'20260008','Hana Kirana','P',2,1,'aktif','Jl. Kenanga No. 8','085500115939','2026-11-23 04:33:36','2026-11-23 04:33:36'),(9,'20260009','Irfan Maulana','L',3,1,'aktif','Jl. Melati No. 1','088800953403','2026-11-23 04:33:36','2026-11-23 04:33:36'),(10,'20260010','Jihan Salsabila','P',3,1,'aktif','Jl. Mawar No. 5','087600887295','2026-11-23 04:33:36','2026-11-23 04:33:36'),(11,'20260011','Krisna Adi','L',3,1,'aktif','Jl. Anggrek No. 12','084700361735','2026-11-23 04:33:36','2026-11-23 04:33:36'),(12,'20260012','Laras Wulan','P',3,1,'aktif','Jl. Kenanga No. 8','085700264846','2026-11-23 04:33:36','2026-11-23 04:33:36');
/*!40000 ALTER TABLE `students` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_index` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Ibu Siti Rahmawati','bendahara@smait.sch.id','2026-11-23 04:33:34','$2y$12$NtsdgBm49adJxt/Se4VAZukayUp6kmBhVMU2O/7NhBpC7EWcKxG2W','bendahara',NULL,'2026-11-23 04:33:34','2026-11-23 04:33:34'),(2,'Bapak Drs. H. Ahmad Fauzi, M.Pd','kepala@smait.sch.id','2026-11-23 04:33:35','$2y$12$Lg7nbPB1axFFdIAl49vY2e5vtczWSDL9WPdR8pqIxopj9YAeAN89.','kepala_sekolah',NULL,'2026-11-23 04:33:35','2026-11-23 04:33:35'),(3,'Bapak Budi Santoso','wali1@smait.sch.id','2026-11-23 04:33:35','$2y$12$ZNzLOehkVIZX8Wl1LaGqAepXLiD3QDDKZDt1acH4rN.5hgmeagxKi','wali',NULL,'2026-11-23 04:33:35','2026-11-23 04:33:35'),(4,'Ibu Dewi Lestari','wali2@smait.sch.id','2026-11-23 04:33:35','$2y$12$xF9lw.drkIlRS8CI5lgWZuf5uEwWwpz2Fpoj6yZ.mQqH6sAlT/uYi','wali',NULL,'2026-11-23 04:33:35','2026-11-23 04:33:35'),(5,'Bapak Eko Prasetyo','wali3@smait.sch.id','2026-11-23 04:33:36','$2y$12$KqfV52yKK.HHxci.yxkBVOS1Ekp3aTCI5fztDZhqtugcBJ.FHaO6G','wali',NULL,'2026-11-23 04:33:36','2026-11-23 04:33:36'),(6,'Ibu Fitri Handayani','wali4@smait.sch.id','2026-11-23 04:33:36','$2y$12$7Se/SylH4G5AMFknHVokXOs/TshFhyzeRTc6t7vjCK3..QdsQiuB6','wali',NULL,'2026-11-23 04:33:36','2026-11-23 04:33:36'),(7,'Bapak Gunawan Wibowo','wali5@smait.sch.id','2026-11-23 04:33:36','$2y$12$Gzqo9pTjtVfxpa9XM0s7SeSYRNsagPx3u5Ff3BSrcdEem/bS3z/Nm','wali',NULL,'2026-11-23 04:33:36','2026-11-23 04:33:36'),(8,'Ibu Hartini Sari','wali6@smait.sch.id','2026-11-23 04:33:36','$2y$12$gdESn4lbc.sJeEa5Evka0ehXdh7er5/2QagiPrjbNI0s6tu/uIhW2','wali',NULL,'2026-11-23 04:33:36','2026-11-23 04:33:36');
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

-- Dump completed on 2026-12-01 15:24:58
