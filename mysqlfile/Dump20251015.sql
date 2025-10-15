-- MySQL dump 10.13  Distrib 8.0.43, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: bankpbl
-- ------------------------------------------------------
-- Server version	5.5.5-10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin_logs`
--

DROP TABLE IF EXISTS `admin_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_username` varchar(255) NOT NULL,
  `action` varchar(255) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_logs`
--

LOCK TABLES `admin_logs` WRITE;
/*!40000 ALTER TABLE `admin_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `admin_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,'admin','$2y$10$I0a.82.u2T5GmmP9dJGwLOJ2b/wFPJc49fcu/j8Wp8jJdMAb2Jmwe','2025-10-01 13:24:48'),(2,'mohit','$2y$10$4wL0sHnxAAqph0nKAYYyW.uOY257CCPp8VHvcmm7aPjtSDcFtFPgS','2025-10-01 13:34:15');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_number` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `pin` varchar(255) DEFAULT NULL,
  `dob` date NOT NULL,
  `address` text NOT NULL,
  `gender` varchar(20) NOT NULL,
  `id_type` varchar(50) NOT NULL,
  `id_number` varchar(50) NOT NULL,
  `marital_status` varchar(20) NOT NULL,
  `nationality` varchar(50) NOT NULL,
  `balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','blocked','closed') NOT NULL DEFAULT 'active',
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `account_number` (`account_number`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `id_number` (`id_number`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,'2025588452','dcfvgfd','upretimdfohit@gmail.com','082795782806','$2y$10$IiIAfHKAugHNAQ/g5xpine/i0tOw0Y68Nk.BdfDMVC0FTELDZseey','2025-09-29','fdgtsdfgs','Male','Aadhaar Card','435634','Single','Indian',10000.00,'active',NULL,'2025-10-01 13:32:24'),(2,'2025661812','Mohit Upreti','upretimohit@gmail.com','08279512806','$2y$10$V.nkTPfZJ3WixiW6WAVnh..hxqGFjZJd5P5z2oo9mXU1Ywq/Bpy4q','2025-10-21','frdgadsf','Female','Passport','4352342342','Married','Indian',0.00,'active',NULL,'2025-10-01 13:37:46'),(3,'2025651558','hello','upretimohit099@gmail.com','08279512806','$2y$10$SHSH.XVYw9GRTLDVC3zOH.MuQEVkhAbBP3h2MggSsSlCFOCKVZ64a','2025-10-15','rtwsertews','Male','Aadhaar','43543675','Single','Indian',1000.00,'active',NULL,'2025-10-01 13:42:26'),(4,'2025700852','pankaj','pankaj@gmail.com','98324792304','$2y$10$p8HpK2OMfeflywVlOpHOgeBgfx1AGpc/ZTMwiFlqz/kCGzhf7EgyC','2025-10-01','neelkhanth bg 3','Not Specified','N/A','N/A','Single','Indian',0.00,'active',NULL,'2025-10-01 13:45:32'),(5,'2025209313','Pankaj Giri','pg1212@gmail.com','575584040494','$2y$10$QUNBYh0I.q/spOLSB1pBne.NLezAzLGo7vW2E419QuymSpLmol0J2','2001-09-05','haldwani\r\n','Male','Aadhaar','8484494944949495','Single','Indian',98000.00,'active',NULL,'2025-10-01 15:06:15'),(6,'2025359988','Vivek Pandey','vivek12113@gmail.com','9596965489','$2y$10$BNTulwGEyg3lNxvFVSDHruMCUAfKPJcE1TkZAZBSzSJ/dDkH/mnY.','2000-10-14','CHampawat, tiwari hotel','Male','Passport','090909090','Single','Indian',3100.00,'active',NULL,'2025-10-01 15:10:31'),(7,'2025207635','jaydeep','jaydeep@gmail.com','191919191919','$2y$10$93FGfh/ucbUtgkUqKj4/J.pLvUwKDSq17u.Vxq8rHSFZ7vv.5Qe2K','1999-12-12','Nenital ,bhimtal graphic era','Male','Aadhaar','122332435656','Single','Indian',1099900.00,'active',NULL,'2025-10-05 11:29:33');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fraud_logs`
--

DROP TABLE IF EXISTS `fraud_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fraud_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) DEFAULT NULL,
  `transaction_id` int(11) DEFAULT NULL,
  `log_type` varchar(100) NOT NULL,
  `details` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `transaction_id` (`transaction_id`),
  CONSTRAINT `fraud_logs_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fraud_logs_ibfk_2` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fraud_logs`
--

LOCK TABLES `fraud_logs` WRITE;
/*!40000 ALTER TABLE `fraud_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `fraud_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `loans`
--

DROP TABLE IF EXISTS `loans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `loans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `tenure` int(11) NOT NULL COMMENT 'Tenure in months',
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `outstanding_balance` decimal(15,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `disbursed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `loans_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `loans`
--

LOCK TABLES `loans` WRITE;
/*!40000 ALTER TABLE `loans` DISABLE KEYS */;
INSERT INTO `loans` VALUES (1,3,1000.00,12,'Approved',1000.00,'2025-10-01 13:44:14','2025-10-01 19:14:31'),(2,5,1000.00,10,'Pending',NULL,'2025-10-01 15:07:45',NULL),(3,6,50.00,2,'Pending',NULL,'2025-10-01 15:53:27',NULL),(4,6,1000.00,12,'Approved',1000.00,'2025-10-01 15:54:16','2025-10-01 21:24:44'),(5,1,10000.00,1,'Approved',10000.00,'2025-10-01 17:32:54','2025-10-05 17:02:42'),(6,7,1000000.00,10,'Approved',1000000.00,'2025-10-05 11:32:02','2025-10-05 17:02:25');
/*!40000 ALTER TABLE `loans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `setting_key` varchar(255) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('max_withdrawal_limit','25000'),('min_balance','1000'),('savings_interest_rate','2.5');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `support_tickets`
--

DROP TABLE IF EXISTS `support_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `support_tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('Open','Closed') NOT NULL DEFAULT 'Open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `support_tickets_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `support_tickets`
--

LOCK TABLES `support_tickets` WRITE;
/*!40000 ALTER TABLE `support_tickets` DISABLE KEYS */;
/*!40000 ALTER TABLE `support_tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `transaction_type` enum('Deposit','Withdrawal','Transfer','Loan Disbursement') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `details` varchar(255) DEFAULT NULL,
  `is_flagged` tinyint(1) NOT NULL DEFAULT 0,
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transactions`
--

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
INSERT INTO `transactions` VALUES (1,3,'Loan Disbursement',1000.00,'Loan Disbursed (Loan ID: 1)',0,'2025-10-01 13:44:31'),(2,5,'Deposit',100000.00,'Self Deposit',0,'2025-10-01 15:07:26'),(3,5,'Transfer',2000.00,'To: Vivek Pandey (9988)',0,'2025-10-01 15:12:56'),(4,6,'Transfer',2000.00,'From: Pankaj Giri (9313)',0,'2025-10-01 15:12:56'),(5,6,'Deposit',100.00,'Self Deposit',0,'2025-10-01 15:29:48'),(6,6,'Loan Disbursement',1000.00,'Loan Disbursed (Loan ID: 4)',0,'2025-10-01 15:54:44'),(7,7,'Deposit',100000.00,'Self Deposit',0,'2025-10-05 11:30:35'),(8,7,'Withdrawal',100.00,'Self Withdrawal',0,'2025-10-05 11:30:51'),(9,7,'Loan Disbursement',1000000.00,'Loan Disbursed (Loan ID: 6)',0,'2025-10-05 11:32:25'),(10,1,'Loan Disbursement',10000.00,'Loan Disbursed (Loan ID: 5)',0,'2025-10-05 11:32:42');
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-10-15 13:10:21
