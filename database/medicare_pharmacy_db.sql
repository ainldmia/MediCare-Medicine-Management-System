/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: medicare_pharmacy_db
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB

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
-- Table structure for table `customer`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer` (
  `customer_id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` varchar(30) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone_number` varchar(15) NOT NULL,
  `membership_status` enum('Active') NOT NULL DEFAULT 'Active',
  `registration_date` date NOT NULL DEFAULT curdate(),
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `member_id` (`member_id`),
  UNIQUE KEY `uq_customer_phone` (`phone_number`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer`
--

LOCK TABLES `customer` WRITE;
/*!40000 ALTER TABLE `customer` DISABLE KEYS */;
INSERT INTO `customer` VALUES
(1,'MEM001','Tan Mei Ling','0128839210','Active','2026-01-15'),
(2,'MEM002','Zuhayr Afif bin Ismail','0134567890','Active','2026-02-08'),
(3,'MEM003','Aqilah Syakina binti Mohd Salim','0145678901','Active','2026-03-21'),
(4,'MEM004','Ainul Damia binti Zulkifli','0112345678','Active','2026-04-12'),
(5,'MEM005','Abu Asyraf bin Azman','0167890123','Active','2026-05-05'),
(6,'MEM006','Puteri Nurhusna binti Mohd Aiman','0172345678','Active','2026-06-18'),
(7,'MEM007','Alex Tan','0183456789','Active','2026-07-23'),
(8,'MEM008','Qistina Kamelia binti Danial Tan','0194567890','Active','2026-08-14'),
(9,'MEM009','Ahmad Iman bin Ammar Solihin','0105678901','Active','2026-09-09'),
(10,'MEM010','Adib Daniel bin Faizul','0116789012','Active','2026-10-26');
/*!40000 ALTER TABLE `customer` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `discount_settings`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `discount_settings` (
  `settings_id` tinyint(3) unsigned NOT NULL,
  `member_rate` decimal(5,2) NOT NULL DEFAULT 5.00,
  `staff_rate` decimal(5,2) NOT NULL,
  `revision` int(10) unsigned NOT NULL DEFAULT 1,
  `updated_by` varchar(20) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`settings_id`),
  KEY `fk_discount_updated_by` (`updated_by`),
  CONSTRAINT `fk_discount_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `staff` (`staff_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_discount_single_row` CHECK (`settings_id` = 1),
  CONSTRAINT `chk_discount_member` CHECK (`member_rate` between 0 and 100),
  CONSTRAINT `chk_discount_staff` CHECK (`staff_rate` between 0 and 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `discount_settings`
--

LOCK TABLES `discount_settings` WRITE;
/*!40000 ALTER TABLE `discount_settings` DISABLE KEYS */;
INSERT INTO `discount_settings` VALUES
(1,5.00,10.00,3,'STF001','2026-12-22 14:49:47');
/*!40000 ALTER TABLE `discount_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medicine`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `medicine` (
  `medicine_id` varchar(20) NOT NULL,
  `medicine_name` varchar(150) NOT NULL,
  `dosage` varchar(100) NOT NULL,
  `dosage_form` varchar(50) NOT NULL,
  `category` varchar(100) NOT NULL,
  `brand_name` varchar(150) DEFAULT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `minimum_stock` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`medicine_id`),
  CONSTRAINT `chk_medicine_unit_price` CHECK (`unit_price` >= 0),
  CONSTRAINT `chk_medicine_minimum_stock` CHECK (`minimum_stock` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medicine`
--

LOCK TABLES `medicine` WRITE;
/*!40000 ALTER TABLE `medicine` DISABLE KEYS */;
INSERT INTO `medicine` VALUES
('MED-001','Paracetamol','500 mg','Tablet','Analgesic','Panadol ActiFast',14.50,50),
('MED-002','Gaviscon Double Action','500 mg + 213 mg per 10 mL','Liquid','Gastrointestinal','Gaviscon',21.00,30),
('MED-003','Amoxicillin','500 mg','Capsule','Antibiotic','Amoxil',12.00,50),
('MED-004','Cetirizine','10 mg','Tablet','Antihistamine','Zyrtec',16.50,30),
('MED-005','Omeprazole','20 mg','Capsule','Gastrointestinal','Losec',18.00,30),
('MED-006','Salbutamol','100 mcg per actuation','Inhaler','Respiratory','Ventolin',24.50,20),
('MED-007','Metformin','500 mg','Tablet','Antidiabetic','Glucophage',5.50,50),
('MED-008','Difflam Forte','0.3%','Spray','ENT & Oral Care','Difflam',26.00,20),
('MED-009','Neurobion Forte','B1 100 mg + B6 100 mg + B12 5 mg','Tablet','Vitamins & Supplements','Neurobion',32.00,20),
('MED-010','Betadine Sore Throat','1%','Gargle','ENT & Oral Care','Betadine',17.50,20),
('MED-011','Amlodipine Besylate','5 mg','Tablet','Cardiovascular','Norvasc',16.00,30),
('MED-012','Ibuprofen','400 mg','Tablet','Analgesic','Brufen',9.80,30),
('MED-013','Vitamin C','500 mg','Tablet','Vitamins & Supplements','Redoxon',12.00,30),
('MED-014','Loratadine','10 mg','Tablet','Allergy & Immune','Clarityn',15.00,20),
('MED-015','Cough Syrup','35 mg per 5 mL','Syrup','Respiratory Care','Prospan',18.00,20);
/*!40000 ALTER TABLE `medicine` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `medicine_batch`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `medicine_batch` (
  `batch_id` int(11) NOT NULL AUTO_INCREMENT,
  `medicine_id` varchar(20) NOT NULL,
  `batch_number` varchar(50) NOT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `expiry_date` date NOT NULL,
  `date_received` date NOT NULL,
  PRIMARY KEY (`batch_id`),
  UNIQUE KEY `uq_medicine_batch` (`medicine_id`,`batch_number`),
  KEY `idx_medicine_expiry` (`medicine_id`,`expiry_date`),
  KEY `idx_stock_quantity` (`stock_quantity`),
  CONSTRAINT `medicine_batch_ibfk_1` FOREIGN KEY (`medicine_id`) REFERENCES `medicine` (`medicine_id`),
  CONSTRAINT `chk_batch_stock_quantity` CHECK (`stock_quantity` >= 0),
  CONSTRAINT `chk_batch_expiry_date` CHECK (`expiry_date` > `date_received`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `medicine_batch`
--

LOCK TABLES `medicine_batch` WRITE;
/*!40000 ALTER TABLE `medicine_batch` DISABLE KEYS */;
INSERT INTO `medicine_batch` VALUES
(1,'MED-001','PAN001',70,'2027-05-20','2026-08-01'),
(2,'MED-001','PAN002',42,'2027-08-20','2026-08-05'),
(3,'MED-002','GAV001',59,'2027-02-10','2026-08-03'),
(4,'MED-002','GAV002',57,'2028-01-15','2026-08-10'),
(5,'MED-003','AMX001',38,'2027-06-15','2026-08-02'),
(6,'MED-003','AMX002',20,'2027-09-10','2026-08-15'),
(7,'MED-004','CET001',48,'2027-07-18','2026-08-04'),
(8,'MED-005','OME001',20,'2027-04-25','2026-08-06'),
(9,'MED-006','SAL001',60,'2027-02-25','2026-08-07'),
(10,'MED-006','SAL002',42,'2027-10-12','2026-08-20'),
(11,'MED-007','MET001',5,'2028-03-15','2026-08-08'),
(12,'MED-008','DIF001',60,'2027-01-30','2026-08-09'),
(13,'MED-009','NEU001',28,'2027-11-20','2026-08-11'),
(14,'MED-010','BET001',14,'2027-05-30','2026-08-12'),
(15,'MED-011','AML001',0,'2028-02-18','2026-08-13'),
(16,'MED-012','IBU001',22,'2027-06-22','2026-08-14'),
(17,'MED-012','IBU002',30,'2027-12-15','2026-08-22'),
(18,'MED-013','VTC001',45,'2028-04-10','2026-08-16'),
(19,'MED-014','LOR001',67,'2027-07-25','2026-08-17'),
(20,'MED-015','COU001',33,'2027-09-28','2026-08-18');
/*!40000 ALTER TABLE `medicine_batch` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `receipt`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `receipt` (
  `receipt_id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_id` int(11) NOT NULL,
  `receipt_number` varchar(30) NOT NULL,
  `generate_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`receipt_id`),
  UNIQUE KEY `uq_receipt_transaction` (`transaction_id`),
  UNIQUE KEY `uq_receipt_number` (`receipt_number`),
  CONSTRAINT `receipt_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `sales_transactions` (`transaction_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `receipt`
--

LOCK TABLES `receipt` WRITE;
/*!40000 ALTER TABLE `receipt` DISABLE KEYS */;
INSERT INTO `receipt` VALUES
(1,1,'RCP001','2026-11-20 10:00:00'),
(2,2,'RCP002','2026-11-20 10:15:00'),
(3,3,'RCP003','2026-11-20 11:00:00'),
(4,4,'RCP004','2026-11-21 09:30:00'),
(5,5,'RCP005','2026-11-21 10:45:00'),
(6,6,'RCP006','2026-10-15 12:20:00'),
(7,7,'RCP007','2026-10-22 11:30:00'),
(8,8,'RCP008','2026-09-10 09:15:00'),
(9,9,'RCP009','2026-09-25 15:40:00'),
(10,10,'RCP010','2026-09-22 12:40:00');
/*!40000 ALTER TABLE `receipt` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_transaction_records`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_transaction_records` (
  `transaction_detail_id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_id` int(11) NOT NULL,
  `batch_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`transaction_detail_id`),
  KEY `transaction_id` (`transaction_id`),
  KEY `batch_id` (`batch_id`),
  CONSTRAINT `sales_transaction_records_ibfk_1` FOREIGN KEY (`transaction_id`) REFERENCES `sales_transactions` (`transaction_id`),
  CONSTRAINT `sales_transaction_records_ibfk_2` FOREIGN KEY (`batch_id`) REFERENCES `medicine_batch` (`batch_id`),
  CONSTRAINT `chk_records_quantity` CHECK (`quantity` > 0),
  CONSTRAINT `chk_records_unit_price` CHECK (`unit_price` >= 0),
  CONSTRAINT `chk_records_discount_amount` CHECK (`discount_amount` >= 0),
  CONSTRAINT `chk_records_subtotal` CHECK (`subtotal` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_transaction_records`
--

LOCK TABLES `sales_transaction_records` WRITE;
/*!40000 ALTER TABLE `sales_transaction_records` DISABLE KEYS */;
INSERT INTO `sales_transaction_records` VALUES
(1,1,1,2,14.50,1.45,29.00),
(2,1,18,1,12.00,0.60,12.00),
(3,2,3,1,21.00,1.05,21.00),
(4,3,7,2,16.50,1.65,33.00),
(5,4,7,1,16.50,0.83,16.50),
(6,5,5,2,12.00,1.20,24.00),
(7,5,8,1,18.00,0.90,18.00),
(8,6,1,1,14.50,0.00,14.50),
(9,7,20,1,18.00,1.80,18.00),
(10,7,13,1,32.00,3.20,32.00),
(11,8,12,1,26.00,0.00,26.00),
(12,9,16,1,9.80,0.49,9.80),
(13,10,3,1,21.00,2.10,21.00),
(14,10,7,1,16.50,1.65,16.50),
(15,6,18,1,12.00,0.00,12.00);
/*!40000 ALTER TABLE `sales_transaction_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_transactions`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_transactions` (
  `transaction_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) DEFAULT NULL,
  `staff_id` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `transaction_date` datetime NOT NULL DEFAULT current_timestamp(),
  `customer_type` enum('Member','Walk-in') NOT NULL DEFAULT 'Walk-in',
  `pricing_type` enum('Standard','Customer Membership','Staff') NOT NULL DEFAULT 'Standard',
  `subtotal` decimal(10,2) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `rounding_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` enum('Cash','DuitNow QR','Card') NOT NULL,
  `cash_tendered` decimal(10,2) NOT NULL DEFAULT 0.00,
  `change_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `applied_discount_rate` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`transaction_id`),
  KEY `customer_id` (`customer_id`),
  KEY `staff_id` (`staff_id`),
  KEY `idx_transaction_date` (`transaction_date`),
  CONSTRAINT `sales_transactions_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`),
  CONSTRAINT `sales_transactions_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`),
  CONSTRAINT `chk_sales_subtotal` CHECK (`subtotal` >= 0),
  CONSTRAINT `chk_sales_discount_amount` CHECK (`discount_amount` >= 0),
  CONSTRAINT `chk_sales_tax_amount` CHECK (`tax_amount` >= 0),
  CONSTRAINT `chk_sales_total_amount` CHECK (`total_amount` >= 0),
  CONSTRAINT `chk_sales_cash_tendered` CHECK (`cash_tendered` >= 0),
  CONSTRAINT `chk_sales_change_amount` CHECK (`change_amount` >= 0),
  CONSTRAINT `chk_sales_customer_type` CHECK (`customer_type` = 'Member' and `customer_id` is not null or `customer_type` = 'Walk-in' and `customer_id` is null)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_transactions`
--

LOCK TABLES `sales_transactions` WRITE;
/*!40000 ALTER TABLE `sales_transactions` DISABLE KEYS */;
INSERT INTO `sales_transactions` VALUES
(1,1,'STF001','2026-11-20 10:00:00','Member','Customer Membership',41.00,2.05,0.00,0.00,38.95,'Cash',40.00,1.05,NULL),
(2,2,'STF002','2026-11-20 10:15:00','Member','Customer Membership',21.00,1.05,0.00,0.00,19.95,'DuitNow QR',0.00,0.00,NULL),
(3,3,'STF002','2026-11-20 11:00:00','Member','Customer Membership',33.00,1.65,0.00,0.00,31.35,'Card',0.00,0.00,NULL),
(4,4,'STF001','2026-11-21 09:30:00','Member','Customer Membership',16.50,0.83,0.00,-0.02,15.65,'Cash',20.00,4.35,NULL),
(5,5,'STF003','2026-11-21 10:45:00','Member','Customer Membership',42.00,2.10,0.00,0.00,39.90,'DuitNow QR',0.00,0.00,NULL),
(6,NULL,'STF002','2026-10-15 12:20:00','Walk-in','Standard',26.50,0.00,0.00,0.00,26.50,'Cash',30.00,3.50,NULL),
(7,NULL,'STF004','2026-10-22 11:30:00','Walk-in','Staff',50.00,5.00,0.00,0.00,45.00,'Card',0.00,0.00,NULL),
(8,NULL,'STF003','2026-09-10 09:15:00','Walk-in','Standard',26.00,0.00,0.00,0.00,26.00,'Cash',30.00,4.00,NULL),
(9,9,'STF002','2026-09-25 15:40:00','Member','Customer Membership',9.80,0.49,0.00,0.00,9.31,'DuitNow QR',0.00,0.00,NULL),
(10,NULL,'STF002','2026-09-22 12:40:00','Walk-in','Staff',37.50,3.75,0.00,0.00,33.75,'Cash',40.00,6.25,NULL);
/*!40000 ALTER TABLE `sales_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff` (
  `staff_id` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('Pharmacy Admin','Pharmacy Staff') NOT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`staff_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff`
--

LOCK TABLES `staff` WRITE;
/*!40000 ALTER TABLE `staff` DISABLE KEYS */;
INSERT INTO `staff` VALUES
('STF001','Siti Aminah binti Mohd Yusof','siti.aminah','$2y$12$R4AAqTz4cTJ9re8i3nVRm.xkZLr9T1KrNaa6NMPXL/JCar3WpmK5C','Pharmacy Admin','Active','2023-05-18 10:30:00','2026-11-30 21:22:17'),
('STF002','Ahmad Razali bin Harun','ahmad.razali','$2y$12$qjdrwous9anD8ZbjIy9lt.kceBFtkmNrNJ1wxTfZwBOFqp9VkBuPy','Pharmacy Staff','Active','2026-02-05 10:30:00','2026-11-30 21:22:17'),
('STF003','Nurul Izzah binti Kassim','nurul.izzah','$2y$12$qjdrwous9anD8ZbjIy9lt.kceBFtkmNrNJ1wxTfZwBOFqp9VkBuPy','Pharmacy Staff','Active','2026-03-12 11:15:00','2026-11-30 21:22:17'),
('STF004','Tan Wei Ming','tan.weiming','$2y$12$qjdrwous9anD8ZbjIy9lt.kceBFtkmNrNJ1wxTfZwBOFqp9VkBuPy','Pharmacy Staff','Inactive','2026-04-08 08:45:00','2026-11-30 21:22:17');
/*!40000 ALTER TABLE `staff` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-24 23:06:46
