-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: college_library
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
-- Table structure for table `audit_log`
--

DROP TABLE IF EXISTS `audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `audit_user_created` (`user_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_log`
--

LOCK TABLES `audit_log` WRITE;
/*!40000 ALTER TABLE `audit_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `books`
--

DROP TABLE IF EXISTS `books`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `books` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `author` varchar(150) NOT NULL,
  `isbn` varchar(30) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `total_copies` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `isbn` (`isbn`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `books_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `CONSTRAINT_1` CHECK (`total_copies` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `books`
--

LOCK TABLES `books` WRITE;
/*!40000 ALTER TABLE `books` DISABLE KEYS */;
INSERT INTO `books` VALUES (1,'esrfds','dfsdfds','4234ded',7,1,'2026-11-28 20:25:43',1),(3,'Clean Code','Robert C. Martin','9780000000001',7,5,'2026-11-30 00:04:10',1),(4,'The Pragmatic Programmer','Andrew Hunt','9780000000002',7,3,'2026-11-30 00:04:10',1),(5,'Introduction to Algorithms','Thomas H. Cormen','9780000000003',7,4,'2026-11-30 00:04:10',1),(6,'Design Patterns','Erich Gamma','9780000000004',7,2,'2026-11-30 00:04:10',1),(7,'Code Complete','Steve McConnell','9780000000005',7,3,'2026-11-30 00:04:10',1),(8,'The Art of Computer Programming','Donald Knuth','9780000000006',7,2,'2026-11-30 00:04:10',1),(9,'Computer Networking','Andrew S. Tanenbaum','9780000000007',7,4,'2026-11-30 00:04:10',1),(10,'Operating System Concepts','Abraham Silberschatz','9780000000008',7,5,'2026-11-30 00:04:10',1),(11,'Database System Concepts','Henry F. Korth','9780000000009',7,4,'2026-11-30 00:04:10',1),(12,'Computer Organization and Design','David A. Patterson','9780000000010',7,3,'2026-11-30 00:04:10',1),(13,'Learning PHP and MySQL','Michele E. Davis','9780000000011',NULL,4,'2026-11-30 00:04:10',1),(14,'JavaScript: The Definitive Guide','David Flanagan','9780000000012',NULL,3,'2026-11-30 00:04:10',1),(15,'Eloquent JavaScript','Marijn Haverbeke','9780000000013',NULL,5,'2026-11-30 00:04:10',1),(16,'Learning Python','Mark Lutz','9780000000014',NULL,4,'2026-11-30 00:04:10',1),(17,'Fluent Python','Luciano Ramalho','9780000000015',NULL,2,'2026-11-30 00:04:10',1),(18,'Head First Java','Kathy Sierra','9780000000016',NULL,3,'2026-11-30 00:04:10',1),(19,'Effective Java','Joshua Bloch','9780000000017',NULL,4,'2026-11-30 00:04:10',1),(20,'HTML and CSS','Jon Duckett','9780000000018',NULL,5,'2026-11-30 00:04:10',1),(21,'Learning React','Alex Banks','9780000000019',NULL,3,'2026-11-30 00:04:10',1),(22,'Node.js Design Patterns','Mario Casciaro','9780000000020',NULL,2,'2026-11-30 00:04:10',1),(23,'Calculus','James Stewart','9780000000021',3,5,'2026-11-30 00:04:10',1),(24,'Linear Algebra and Its Applications','David C. Lay','9780000000022',3,3,'2026-11-30 00:04:10',1),(25,'Discrete Mathematics','Kenneth H. Rosen','9780000000023',3,4,'2026-11-30 00:04:10',1),(26,'College Algebra','Michael Sullivan','9780000000024',3,2,'2026-11-30 00:04:10',1),(27,'Probability and Statistics','Morris H. DeGroot','9780000000025',3,4,'2026-11-30 00:04:10',1),(28,'Elementary Number Theory','David M. Burton','9780000000026',3,3,'2026-11-30 00:04:10',1),(29,'Differential Equations','Dennis G. Zill','9780000000027',3,5,'2026-11-30 00:04:10',1),(30,'Numerical Analysis','Richard L. Burden','9780000000028',3,2,'2026-11-30 00:04:10',1),(31,'Mathematical Statistics','John E. Freund','9780000000029',3,3,'2026-11-30 00:04:10',1),(32,'Geometry','Harold R. Jacobs','9780000000030',3,4,'2026-11-30 00:04:10',1),(33,'Engineering Mechanics','R. C. Hibbeler','9780000000031',4,4,'2026-11-30 00:04:10',1),(34,'Fundamentals of Electric Circuits','Charles K. Alexander','9780000000032',4,3,'2026-11-30 00:04:10',1),(35,'Digital Design','M. Morris Mano','9780000000033',4,5,'2026-11-30 00:04:10',1),(36,'Electrical Engineering','Allan H. Robbins','9780000000034',4,2,'2026-11-30 00:04:10',1),(37,'Thermodynamics','Yunus A. Cengel','9780000000035',4,4,'2026-11-30 00:04:10',1),(38,'Fluid Mechanics','Frank M. White','9780000000036',4,3,'2026-11-30 00:04:10',1),(39,'Structural Analysis','Russell C. Hibbeler','9780000000037',4,2,'2026-11-30 00:04:10',1),(40,'Engineering Mathematics','K. A. Stroud','9780000000038',4,5,'2026-11-30 00:04:10',1),(41,'Materials Science','William D. Callister','9780000000039',4,3,'2026-11-30 00:04:10',1),(42,'Introduction to Robotics','John J. Craig','9780000000040',4,4,'2026-11-30 00:04:10',1),(43,'The Art of War','Sun Tzu','9780000000041',5,3,'2026-11-30 00:04:10',1),(44,'A Brief History of Time','Stephen Hawking','9780000000042',5,4,'2026-11-30 00:04:10',1),(45,'The Republic','Plato','9780000000043',5,2,'2026-11-30 00:04:10',1),(46,'The Wealth of Nations','Adam Smith','9780000000044',5,3,'2026-11-30 00:04:10',1),(47,'The Origin of Species','Charles Darwin','9780000000045',5,4,'2026-11-30 00:04:10',1),(48,'Sapiens','Yuval Noah Harari','9780000000046',5,5,'2026-11-30 00:04:10',1),(49,'The Psychology Book','Nigel Benson','9780000000047',5,2,'2026-11-30 00:04:10',1),(50,'The Story of Civilization','Will Durant','9780000000048',5,3,'2026-11-30 00:04:10',1),(51,'Thinking, Fast and Slow','Daniel Kahneman','9780000000049',5,4,'2026-11-30 00:04:10',1),(52,'Man’s Search for Meaning','Viktor E. Frankl','9780000000050',5,3,'2026-11-30 00:04:10',1),(53,'Artificial Intelligence: A Modern Approach','Stuart Russell','9780000000051',7,4,'2026-11-30 00:04:10',1),(54,'Computer Vision','Richard Szeliski','9780000000052',7,2,'2026-11-30 00:04:10',1),(55,'Machine Learning','Tom M. Mitchell','9780000000053',7,3,'2026-11-30 00:04:10',1),(56,'Deep Learning','Ian Goodfellow','9780000000054',7,4,'2026-11-30 00:04:10',1),(57,'The Linux Programming Interface','Michael Kerrisk','9780000000055',7,3,'2026-11-30 00:04:10',1),(58,'Computer Security','William Stallings','9780000000056',7,5,'2026-11-30 00:04:10',1),(59,'Theory of Computation','Michael Sipser','9780000000057',7,2,'2026-11-30 00:04:10',1),(60,'Compiler Design','Alfred V. Aho','9780000000058',7,3,'2026-11-30 00:04:10',1),(61,'Software Engineering','Ian Sommerville','9780000000059',7,4,'2026-11-30 00:04:10',1),(62,'Computer Graphics','Donald Hearn','9780000000060',7,2,'2026-11-30 00:04:10',1),(63,'PHP Objects, Patterns, and Practice','Matt Zandstra','9780000000061',NULL,3,'2026-11-30 00:04:10',1),(64,'Modern PHP','Josh Lockhart','9780000000062',NULL,4,'2026-11-30 00:04:10',1),(65,'You Don’t Know JS','Kyle Simpson','9780000000063',NULL,5,'2026-11-30 00:04:10',1),(66,'Programming TypeScript','Boris Cherny','9780000000064',NULL,2,'2026-11-30 00:04:10',1),(67,'Flutter in Action','Eric Windmill','9780000000065',NULL,3,'2026-11-30 00:04:10',1),(68,'Beginning Flutter','Marco L. Napoli','9780000000066',NULL,4,'2026-11-30 00:04:10',1),(69,'Pro Git','Scott Chacon','9780000000067',NULL,3,'2026-11-30 00:04:10',1),(70,'The Web Application Hacker’s Handbook','Dafydd Stuttard','9780000000068',NULL,2,'2026-11-30 00:04:10',1),(71,'Computer Networks','Larry Peterson','9780000000069',NULL,4,'2026-11-30 00:04:10',1),(72,'Database Design for Mere Mortals','Michael J. Hernandez','9780000000070',NULL,5,'2026-11-30 00:04:10',1),(73,'Introduction to Graph Theory','Douglas B. West','9780000000071',3,3,'2026-11-30 00:04:10',1),(74,'The Joy of x','Steven Strogatz','9780000000072',3,4,'2026-11-30 00:04:10',1),(75,'How to Solve It','George Polya','9780000000073',3,2,'2026-11-30 00:04:10',1),(76,'Real Analysis','H. L. Royden','9780000000074',3,3,'2026-11-30 00:04:10',1),(77,'Abstract Algebra','David S. Dummit','9780000000075',3,4,'2026-11-30 00:04:10',1),(78,'Topology','James R. Munkres','9780000000076',3,2,'2026-11-30 00:04:10',1),(79,'Complex Variables','James Ward Brown','9780000000077',3,3,'2026-11-30 00:04:10',1),(80,'Mathematical Methods','Mary L. Boas','9780000000078',3,5,'2026-11-30 00:04:10',1),(81,'Introduction to Optimization','Edwin K. P. Chong','9780000000079',3,2,'2026-11-30 00:04:10',1),(82,'Vector Calculus','Jerrold E. Marsden','9780000000080',3,2,'2026-11-30 00:04:10',1),(83,'Mechanical Engineering Design','Joseph E. Shigley','9780000000081',4,3,'2026-11-30 00:04:10',1),(84,'Power System Analysis','John J. Grainger','9780000000082',4,4,'2026-11-30 00:04:10',1),(85,'Control Systems Engineering','Norman S. Nise','9780000000083',4,2,'2026-11-30 00:04:10',1),(86,'Signals and Systems','Alan V. Oppenheim','9780000000084',4,5,'2026-11-30 00:04:10',1),(87,'Principles of Communication Systems','Herbert Taub','9780000000085',4,3,'2026-11-30 00:04:10',1),(88,'Manufacturing Engineering','Serope Kalpakjian','9780000000086',4,4,'2026-11-30 00:04:10',1),(89,'Civil Engineering Materials','Peter A. Claisse','9780000000087',4,2,'2026-11-30 00:04:10',1),(90,'Renewable Energy Systems','Gilbert M. Masters','9780000000088',4,3,'2026-11-30 00:04:10',1),(91,'Introduction to Aerospace Engineering','John D. Anderson','9780000000089',4,4,'2026-11-30 00:04:10',1),(92,'Chemical Engineering Design','Gavin Towler','9780000000090',4,2,'2026-11-30 00:04:10',1),(93,'The Elements of Style','William Strunk Jr.','9780000000091',5,5,'2026-11-30 00:04:10',1),(94,'The Story of Art','E. H. Gombrich','9780000000092',5,3,'2026-11-30 00:04:10',1),(95,'Cosmos','Carl Sagan','9780000000093',5,4,'2026-11-30 00:04:10',1),(96,'Guns, Germs, and Steel','Jared Diamond','9780000000094',5,2,'2026-11-30 00:04:10',1),(97,'The Selfish Gene','Richard Dawkins','9780000000095',5,3,'2026-11-30 00:04:10',1),(98,'The Design of Everyday Things','Don Norman','9780000000096',5,4,'2026-11-30 00:04:10',1),(99,'Factfulness','Hans Rosling','9780000000097',5,5,'2026-11-30 00:04:10',1),(100,'The Power of Habit','Charles Duhigg','9780000000098',5,2,'2026-11-30 00:04:10',1),(101,'Quiet','Susan Cain','9780000000099',5,3,'2026-11-30 00:04:10',1),(102,'The Knowledge Book','National Geographic','9780000000100',5,4,'2026-11-30 00:04:10',0);
/*!40000 ALTER TABLE `books` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `borrowings`
--

DROP TABLE IF EXISTS `borrowings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `borrowings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `borrowed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `due_at` datetime NOT NULL,
  `returned_at` datetime DEFAULT NULL,
  `status` enum('borrowed','returned') NOT NULL DEFAULT 'borrowed',
  `issued_by` int(11) NOT NULL,
  `returned_by` int(11) DEFAULT NULL,
  `reminder_sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `active_student_id` int(11) GENERATED ALWAYS AS (case when `status` = 'borrowed' then `student_id` else NULL end) STORED,
  PRIMARY KEY (`id`),
  KEY `issued_by` (`issued_by`),
  KEY `returned_by` (`returned_by`),
  KEY `idx_borrowing_status_due` (`status`,`due_at`),
  KEY `idx_borrowing_book` (`book_id`),
  KEY `idx_borrowing_student` (`student_id`),
  CONSTRAINT `borrowings_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  CONSTRAINT `borrowings_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`),
  CONSTRAINT `borrowings_ibfk_3` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`),
  CONSTRAINT `borrowings_ibfk_4` FOREIGN KEY (`returned_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `borrowings`
--

LOCK TABLES `borrowings` WRITE;
/*!40000 ALTER TABLE `borrowings` DISABLE KEYS */;
INSERT INTO `borrowings` VALUES (1,1,1,'2026-11-29 11:50:39','2026-12-06 11:50:39','2026-11-30 02:06:58','returned',2,1,NULL,'2026-11-29 09:50:39',NULL),(2,1,44,'2026-11-30 02:07:23','2026-12-07 02:07:23','2026-11-30 22:20:14','returned',1,2,NULL,'2026-11-30 00:07:23',NULL),(3,1,77,'2026-11-30 23:31:50','2026-12-07 23:31:50','2026-11-30 12:20:56','returned',2,2,NULL,'2026-11-30 21:31:50',NULL),(10,1,44,'2026-12-01 22:57:47','2026-12-08 22:57:47','2026-12-01 22:58:42','returned',2,2,NULL,'2026-12-01 20:57:47',NULL),(11,1,77,'2026-12-01 22:57:57','2026-12-08 22:57:57','2026-12-01 11:29:14','returned',2,2,NULL,'2026-12-01 20:57:57',NULL),(12,1,77,'2026-12-01 22:58:06','2026-12-08 22:58:06','2026-12-01 11:31:20','returned',2,2,NULL,'2026-12-01 20:58:06',NULL),(13,1,77,'2026-12-01 23:12:50','2026-12-08 23:12:50','2026-12-01 11:31:24','returned',2,2,NULL,'2026-12-01 21:12:50',NULL),(14,1,12,'2026-12-01 11:29:30','2026-12-08 11:29:30','2026-12-01 11:31:17','returned',2,2,NULL,'2026-12-01 09:29:30',NULL),(15,4,9,'2026-12-01 11:30:32','2026-12-08 11:30:32',NULL,'borrowed',2,NULL,NULL,'2026-12-01 09:30:32',4),(16,4,71,'2026-12-01 11:30:44','2026-12-08 11:30:44',NULL,'borrowed',2,NULL,NULL,'2026-12-01 09:30:44',4),(17,4,26,'2026-12-01 11:30:53','2026-12-08 11:30:53',NULL,'borrowed',2,NULL,NULL,'2026-12-01 09:30:53',4),(18,5,77,'2026-12-01 11:31:43','2026-12-08 11:31:43','2026-12-01 11:32:23','returned',2,2,NULL,'2026-12-01 09:31:43',NULL);
/*!40000 ALTER TABLE `borrowings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `category_name` (`category_name`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (3,'Mathematics','2026-11-28 09:47:36'),(4,'Engineering','2026-11-28 09:47:36'),(5,'General Knowledge','2026-11-28 09:47:36'),(7,'Computer Science','2026-11-28 20:29:21');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `login_attempt_lookup` (`username`,`ip_address`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `students`
--

DROP TABLE IF EXISTS `students`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(50) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uid` (`uid`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `students`
--

LOCK TABLES `students` WRITE;
/*!40000 ALTER TABLE `students` DISABLE KEYS */;
INSERT INTO `students` VALUES (1,'1215','abdalla','abdallaelgaali2002@gmail.com','2026-11-29 09:50:39'),(4,'1212','محمد عوض','abdallaelgaali2002@gmail.com','2026-12-01 09:30:31'),(5,'1213','محمد عوض','abdallaelgaali2002@gmail.com','2026-12-01 09:31:43');
/*!40000 ALTER TABLE `students` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','librarian') NOT NULL DEFAULT 'librarian',
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'abody','abdalla','admin','abdallaelgaali2002@gmail.com','$2y$10$tRzE28QOu.NvBcbOLRPasuy4yD587E1PxLPYeQUTW0KhPly16OFxS',NULL,'2026-11-28 09:53:58'),(2,'aboody','abdalla','librarian','abdallaelgaaali2002@gmail.com','$2y$10$l5Kr3eUEGk92W8khexO6sug385d8psrkXpuEngA2oanxscyAzmSuq',1,'2026-11-28 10:09:17');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'college_library'
--

--
-- Dumping routines for database 'college_library'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-04  1:21:48
