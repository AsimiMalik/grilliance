-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jun 23, 2026 at 09:22 PM
-- Server version: 8.2.0
-- PHP Version: 8.2.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `brilliance`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_audit`
--

DROP TABLE IF EXISTS `admin_audit`;
CREATE TABLE IF NOT EXISTS `admin_audit` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_user_id` int NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_user_id` int DEFAULT NULL,
  `details` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin_user` (`admin_user_id`),
  KEY `idx_target_user` (`target_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin_audit`
--

INSERT INTO `admin_audit` (`id`, `admin_user_id`, `action`, `target_user_id`, `details`, `created_at`) VALUES
(1, 2002, 'verify_tutor', 11, NULL, '2026-06-15 12:00:27'),
(2, 2002, 'toggle_active', 2002, '{\"new\":0}', '2026-06-15 12:56:33'),
(3, 2002, 'toggle_active', 13, '{\"new\":0}', '2026-06-15 12:56:36'),
(4, 2002, 'toggle_active', 11, '{\"new\":0}', '2026-06-15 12:56:41'),
(5, 2002, 'toggle_active', 2002, '{\"new\":1}', '2026-06-15 12:56:49'),
(6, 2002, 'toggle_active', 13, '{\"new\":1}', '2026-06-15 12:57:00'),
(7, 2002, 'toggle_active', 11, '{\"new\":1}', '2026-06-15 12:57:08'),
(8, 2002, 'verify_tutor', 11, NULL, '2026-06-15 13:43:47'),
(9, 2002, 'verify_tutor', 11, NULL, '2026-06-15 13:46:44'),
(10, 2002, 'verify_tutor', 11, NULL, '2026-06-15 13:49:26'),
(11, 2002, 'verify_tutor', 11, NULL, '2026-06-15 13:51:23'),
(12, 2002, 'toggle_active', 11, '{\"new\":0}', '2026-06-15 13:53:53'),
(13, 2002, 'toggle_active', 2002, '{\"new\":0}', '2026-06-15 13:57:03'),
(14, 2002, 'toggle_active', 2002, '{\"new\":1}', '2026-06-15 13:57:22'),
(15, 2002, 'toggle_active', 11, '{\"new\":1}', '2026-06-15 13:57:29'),
(16, 2002, 'change_role', 13, '{\"role\":\"parent\"}', '2026-06-15 13:57:40'),
(17, 2002, 'change_role', 13, '{\"role\":\"parent\"}', '2026-06-15 13:57:46'),
(18, 2002, 'change_role', 11, '{\"role\":\"admin\"}', '2026-06-15 13:57:57'),
(19, 11, 'change_role', 11, '{\"role\":\"tutor\"}', '2026-06-15 13:58:42'),
(20, 2002, 'send_admin_message', NULL, '{\"role\":\"tutor\",\"subject\":\"mathematiCS\"}', '2026-06-15 14:21:57'),
(21, 2002, 'send_admin_message', 11, '{\"role\":\"tutor\",\"subject\":\"\"}', '2026-06-15 14:28:07'),
(22, 2002, 'send_admin_message', 11, '{\"role\":\"tutor\",\"subject\":\"WARNING!!!!!\"}', '2026-06-15 14:33:56'),
(23, 2002, 'send_admin_message', 11, '{\"role\":\"tutor\",\"subject\":\"music\"}', '2026-06-15 14:46:01'),
(24, 2002, 'send_admin_message', 11, '{\"role\":\"tutor\",\"subject\":\"kudos message\"}', '2026-06-15 14:52:33'),
(25, 2002, 'send_admin_message', 11, '{\"role\":\"tutor\",\"subject\":\"mathematiCS\",\"message_id\":\"6\"}', '2026-06-15 14:57:12'),
(26, 2002, 'send_admin_message', 11, '{\"role\":\"tutor\",\"subject\":\"last warning\",\"message_id\":\"7\"}', '2026-06-15 15:09:59'),
(27, 2002, 'send_admin_message', 13, '{\"role\":null,\"subject\":\"WARNING!!!!!\",\"message_id\":\"8\"}', '2026-06-15 15:23:47'),
(28, 2002, 'send_admin_message', 11, '{\"role\":null,\"subject\":\"kudos message\",\"message_id\":\"9\"}', '2026-06-15 15:34:01'),
(29, 2002, 'send_admin_message', 13, '{\"role\":null,\"subject\":\"mathematios\",\"message_id\":\"10\"}', '2026-06-15 16:04:05'),
(30, 2002, 'verify_tutor', 2004, NULL, '2026-06-17 11:26:55'),
(31, 2002, 'verify_tutor', 2003, NULL, '2026-06-17 11:27:04'),
(32, 2002, 'delete_tutor', 2003, NULL, '2026-06-17 11:27:15'),
(33, 2002, 'send_admin_message', 2004, '{\"role\":\"\",\"subject\":\"WARNING!!!!!\",\"message_id\":null}', '2026-06-17 11:28:47'),
(34, 2002, 'toggle_active', 11, '{\"new\":0}', '2026-06-17 15:05:12'),
(35, 2002, 'toggle_active', 2004, '{\"new\":0}', '2026-06-17 15:07:54'),
(36, 2002, 'toggle_active', 2004, '{\"new\":1}', '2026-06-18 10:09:20'),
(37, 2002, 'toggle_active', 2004, '{\"new\":0}', '2026-06-18 10:09:27'),
(38, 2002, 'toggle_active', 2004, '{\"new\":1}', '2026-06-18 10:20:49'),
(39, 2002, 'toggle_active', 2004, '{\"new\":0}', '2026-06-18 10:20:58'),
(40, 2002, 'toggle_active', 2004, '{\"new\":1}', '2026-06-18 10:32:44'),
(41, 2002, 'toggle_active', 11, '{\"new\":1}', '2026-06-18 10:32:48'),
(42, 2002, 'toggle_active', 11, '{\"new\":0}', '2026-06-18 10:37:23'),
(43, 2002, 'toggle_active', 11, '{\"new\":1}', '2026-06-18 10:45:15'),
(44, 2002, 'toggle_active', 2004, '{\"new\":0}', '2026-06-18 11:36:34'),
(45, 2002, 'toggle_active', 2006, '{\"new\":0}', '2026-06-18 20:21:36'),
(46, 2002, 'toggle_active', 2005, '{\"new\":0}', '2026-06-18 20:21:54'),
(47, 2002, 'toggle_active', 2004, '{\"new\":1}', '2026-06-18 20:22:05'),
(48, 2002, 'toggle_active', 2005, '{\"new\":1}', '2026-06-18 20:22:08'),
(49, 2002, 'toggle_active', 2006, '{\"new\":1}', '2026-06-18 20:22:11'),
(50, 2002, 'toggle_active', 2008, '{\"new\":0}', '2026-06-19 12:04:19'),
(51, 2002, 'toggle_active', 2008, '{\"new\":1}', '2026-06-19 12:06:10'),
(52, 2002, 'delete_tutor', 2006, NULL, '2026-06-19 12:07:38'),
(53, 2002, 'verify_tutor', 2007, NULL, '2026-06-19 12:07:46'),
(54, 2002, 'toggle_active', 2007, '{\"new\":0}', '2026-06-19 12:07:54'),
(55, 2002, 'toggle_active', 2007, '{\"new\":1}', '2026-06-19 12:11:54'),
(56, 2002, 'send_admin_message', 2008, '{\"role\":\"\",\"subject\":\"welcome\",\"message_id\":null}', '2026-06-19 12:19:57'),
(57, 2002, 'toggle_active', 2009, '{\"new\":0}', '2026-06-19 16:22:29'),
(58, 2002, 'toggle_active', 2009, '{\"new\":1}', '2026-06-19 16:22:44'),
(59, 2002, 'send_admin_message', 11, '{\"role\":\"\",\"subject\":\"idoma\",\"message_id\":null}', '2026-06-19 17:31:42'),
(60, 2002, 'toggle_active', 2007, '{\"new\":0}', '2026-06-23 19:53:40'),
(61, 2002, 'toggle_active', 2007, '{\"new\":1}', '2026-06-23 19:53:50'),
(62, 2002, 'send_admin_message', 11, '{\"role\":\"\",\"subject\":\"mathematiCS\",\"message_id\":null}', '2026-06-23 19:54:47');

-- --------------------------------------------------------

--
-- Table structure for table `admin_messages`
--

DROP TABLE IF EXISTS `admin_messages`;
CREATE TABLE IF NOT EXISTS `admin_messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `admin_user_id` int NOT NULL,
  `recipient_user_id` int DEFAULT NULL,
  `recipient_role` varchar(32) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `body` text NOT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin` (`admin_user_id`),
  KEY `idx_recipient` (`recipient_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin_messages`
--

INSERT INTO `admin_messages` (`id`, `admin_user_id`, `recipient_user_id`, `recipient_role`, `subject`, `body`, `is_read`, `created_at`) VALUES
(1, 2002, 2004, NULL, 'WARNING!!!!!', 'you are doing a terrible job', 0, '2026-06-17 11:28:47'),
(2, 2002, 2008, NULL, 'welcome', 'thank you for onboarding our website', 0, '2026-06-19 12:19:56'),
(3, 2002, 11, NULL, 'idoma', 'you are been so rude to your students why is that so ?', 0, '2026-06-19 17:31:40'),
(4, 2002, 11, NULL, 'mathematiCS', 'well done wok', 0, '2026-06-23 19:54:46');

-- --------------------------------------------------------

--
-- Table structure for table `alerts`
--

DROP TABLE IF EXISTS `alerts`;
CREATE TABLE IF NOT EXISTS `alerts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `message` text NOT NULL,
  `status` enum('Unread','Read','Resolved') DEFAULT 'Unread',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `parent_id` int NOT NULL,
  `tutor_id` int NOT NULL,
  `subject_id` int NOT NULL,
  `session_date` datetime NOT NULL,
  `status` enum('pending','accepted','declined','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tutor_id` (`tutor_id`),
  KEY `subject_id` (`subject_id`),
  KEY `fk_bookings_parent` (`parent_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `parent_id`, `tutor_id`, `subject_id`, `session_date`, `status`, `created_at`) VALUES
(1, 13, 11, 1, '2026-06-26 05:50:00', 'completed', '2026-06-11 13:50:47'),
(2, 13, 11, 3, '2026-06-28 03:52:00', 'cancelled', '2026-06-12 11:52:38'),
(3, 13, 11, 3, '2026-06-23 04:10:00', 'cancelled', '2026-06-12 12:10:49'),
(4, 13, 11, 3, '2026-06-28 04:13:00', 'completed', '2026-06-12 12:13:56'),
(5, 13, 12, 2, '2001-04-12 00:00:00', 'pending', '2026-06-12 13:04:53'),
(6, 13, 12, 2, '2001-04-12 00:00:00', 'pending', '2026-06-12 13:05:13'),
(7, 13, 11, 64, '2010-02-21 05:30:00', 'completed', '2026-06-12 22:19:08'),
(8, 13, 12, 71, '2001-06-05 00:00:00', 'pending', '2026-06-13 18:02:55'),
(9, 13, 11, 63, '2001-08-07 09:08:00', 'completed', '2026-06-13 18:04:07');

-- --------------------------------------------------------

--
-- Table structure for table `booking_status_history`
--

DROP TABLE IF EXISTS `booking_status_history`;
CREATE TABLE IF NOT EXISTS `booking_status_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) DEFAULT NULL,
  `changed_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

DROP TABLE IF EXISTS `conversations`;
CREATE TABLE IF NOT EXISTS `conversations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `participant_1_id` int NOT NULL,
  `participant_2_id` int NOT NULL,
  `booking_id` int DEFAULT NULL,
  `last_message_id` int DEFAULT NULL,
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_pair` (`participant_1_id`,`participant_2_id`),
  KEY `idx_participants` (`participant_1_id`,`participant_2_id`),
  KEY `idx_booking` (`booking_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`id`, `participant_1_id`, `participant_2_id`, `booking_id`, `last_message_id`, `last_message_at`, `created_at`) VALUES
(1, 13, 2003, NULL, 1, '2026-06-17 09:40:58', '2026-06-17 09:40:57'),
(2, 13, 2004, NULL, 7, '2026-06-18 11:47:23', '2026-06-17 11:23:08'),
(3, 11, 13, NULL, 10, '2026-06-23 19:57:55', '2026-06-23 19:56:17');

-- --------------------------------------------------------

--
-- Table structure for table `goals`
--

DROP TABLE IF EXISTS `goals`;
CREATE TABLE IF NOT EXISTS `goals` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `subject_id` int DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `target` varchar(255) NOT NULL,
  `target_date` date DEFAULT NULL,
  `status` enum('active','achieved','missed') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL,
  `tutor_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `goals`
--

INSERT INTO `goals` (`id`, `student_id`, `subject_id`, `subject`, `target`, `target_date`, `status`, `created_at`, `updated_at`, `tutor_id`) VALUES
(1, 13, 1, NULL, '75', '2026-12-04', 'active', '2026-06-18 11:14:13', NULL, 11);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
CREATE TABLE IF NOT EXISTS `messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `conversation_id` int NOT NULL,
  `sender_id` int NOT NULL,
  `body` text NOT NULL,
  `message_type` enum('text','image','file','system') DEFAULT 'text',
  `is_read` tinyint(1) DEFAULT '0',
  `deleted_at_sender` tinyint(1) DEFAULT '0',
  `deleted_at_receiver` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_conversation_time` (`conversation_id`,`created_at`),
  KEY `idx_sender` (`sender_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `conversation_id`, `sender_id`, `body`, `message_type`, `is_read`, `deleted_at_sender`, `deleted_at_receiver`, `created_at`) VALUES
(1, 1, 13, 'hi can you teach my child?', 'text', 0, 0, 0, '2026-06-17 09:40:58'),
(2, 2, 2004, 'u are gone', 'text', 1, 0, 0, '2026-06-17 11:23:09'),
(3, 2, 13, 'you must be a fool', 'text', 1, 0, 0, '2026-06-17 11:24:43'),
(4, 2, 2004, 'yes i am a fool forgive my insolence', 'text', 1, 0, 0, '2026-06-17 11:32:40'),
(5, 2, 2004, 'yes i am a fool forgive my insolence', 'text', 1, 0, 0, '2026-06-17 11:32:41'),
(6, 2, 13, 'hi', 'text', 0, 0, 0, '2026-06-18 11:39:14'),
(7, 2, 13, 'hello niggi', 'text', 0, 0, 0, '2026-06-18 11:47:23'),
(8, 3, 11, 'i love your atiance', 'text', 1, 0, 0, '2026-06-23 19:56:17'),
(9, 3, 13, 'hoo thanks', 'text', 1, 0, 0, '2026-06-23 19:57:05'),
(10, 3, 11, 'ok', 'text', 0, 0, 0, '2026-06-23 19:57:55');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `related_id` int DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `title`, `message`, `related_id`, `is_read`, `created_at`) VALUES
(1, 2004, 'admin_message', 'WARNING!!!!!', 'you are doing a terrible job', NULL, 1, '2026-06-17 11:28:47'),
(5, 2008, 'admin_message', 'welcome', 'thank you for onboarding our website', NULL, 1, '2026-06-19 12:19:57');

-- --------------------------------------------------------

--
-- Table structure for table `parent_profile`
--

DROP TABLE IF EXISTS `parent_profile`;
CREATE TABLE IF NOT EXISTS `parent_profile` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `bio` text,
  `location` varchar(255) DEFAULT NULL,
  `profile_pic` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `parent_profile`
--

INSERT INTO `parent_profile` (`id`, `user_id`, `bio`, `location`, `profile_pic`, `created_at`, `updated_at`) VALUES
(10, 13, 'seriousness in tutor', 'ASA 1 OTUKPO BENUW STATE', '1781373709_35e9a79c-098c-48ef-878f-799289d77e0c.jpg', '2026-06-12 11:51:11', '2026-06-13 18:01:50'),
(11, 2008, '', '', NULL, '2026-06-19 11:36:11', '2026-06-19 11:36:11');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int DEFAULT NULL,
  `reviewer_id` int NOT NULL,
  `reviewee_id` int NOT NULL,
  `rating` tinyint NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `body` text,
  `visibility` enum('pending','visible','hidden') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_booking_reviewer` (`booking_id`,`reviewer_id`),
  KEY `idx_reviewer` (`reviewer_id`),
  KEY `idx_reviewee` (`reviewee_id`),
  KEY `idx_booking` (`booking_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `booking_id`, `reviewer_id`, `reviewee_id`, `rating`, `title`, `body`, `visibility`, `created_at`, `updated_at`) VALUES
(1, NULL, 13, 11, 5, 'A Perfectly done Job', 'Your discipline and talent in handling situations is perfect', 'visible', '2026-06-12 14:17:56', '2026-06-12 14:17:56'),
(2, NULL, 13, 11, 4, '', 'well done jod', 'visible', '2026-06-12 22:16:49', '2026-06-12 22:16:49'),
(3, NULL, 13, 11, 5, '', 'good job', 'visible', '2026-06-15 08:31:08', '2026-06-15 08:31:08');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `tutor_id` int NOT NULL,
  `booking_id` int DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `topic` varchar(255) DEFAULT NULL,
  `lesson_date` date NOT NULL,
  `summary` text,
  `homework` text,
  `attendance` enum('Completed','Missed','Cancelled','Rescheduled') DEFAULT 'Completed',
  `understanding_level` tinyint UNSIGNED NOT NULL DEFAULT '3',
  `status` varchar(50) DEFAULT 'Completed',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  KEY `tutor_id` (`tutor_id`),
  KEY `booking_id` (`booking_id`),
  KEY `lesson_date` (`lesson_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `session_reports`
--

DROP TABLE IF EXISTS `session_reports`;
CREATE TABLE IF NOT EXISTS `session_reports` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int DEFAULT NULL,
  `tutor_id` int NOT NULL,
  `parent_id` int NOT NULL,
  `topics` text,
  `duration_minutes` int DEFAULT '0',
  `attendance` enum('present','late','absent') DEFAULT 'present',
  `understanding_level` tinyint UNSIGNED DEFAULT NULL,
  `homework` text,
  `rating` tinyint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tutor_id` (`tutor_id`),
  KEY `parent_id` (`parent_id`),
  KEY `booking_id` (`booking_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `session_reports`
--

INSERT INTO `session_reports` (`id`, `booking_id`, `tutor_id`, `parent_id`, `topics`, `duration_minutes`, `attendance`, `understanding_level`, `homework`, `rating`, `created_at`) VALUES
(1, 1, 11, 13, 'mathematics', 60, 'present', 3, 'homwwork', 2, '2026-06-18 10:50:56');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

DROP TABLE IF EXISTS `subjects`;
CREATE TABLE IF NOT EXISTS `subjects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=81 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `name`) VALUES
(68, 'Accounting'),
(77, 'Agricultural Science'),
(79, 'Art and Design'),
(65, 'Biology'),
(69, 'Business Studies'),
(64, 'Chemistry'),
(72, 'Civic Education'),
(66, 'Computer Science'),
(67, 'Economics'),
(2, 'English'),
(63, 'English Language'),
(74, 'French'),
(71, 'Geography'),
(76, 'Government'),
(70, 'History'),
(73, 'Literature'),
(1, 'Mathematics'),
(78, 'Music'),
(80, 'Physical Education'),
(3, 'Physics'),
(75, 'Spanish');

-- --------------------------------------------------------

--
-- Table structure for table `tutor_availability`
--

DROP TABLE IF EXISTS `tutor_availability`;
CREATE TABLE IF NOT EXISTS `tutor_availability` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tutor_id` int NOT NULL,
  `day_of_week` tinyint NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  PRIMARY KEY (`id`),
  KEY `tutor_id` (`tutor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tutor_profile`
--

DROP TABLE IF EXISTS `tutor_profile`;
CREATE TABLE IF NOT EXISTS `tutor_profile` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `bio` text,
  `qualification` text,
  `qualification_file` varchar(255) DEFAULT NULL,
  `experience` text,
  `location` varchar(255) DEFAULT NULL,
  `hourly_rate` decimal(10,2) DEFAULT '0.00',
  `profile_pic` varchar(255) DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT '0',
  `rating_avg` decimal(4,2) DEFAULT '0.00',
  `total_reviews` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_id` (`user_id`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tutor_profile`
--

INSERT INTO `tutor_profile` (`id`, `user_id`, `bio`, `qualification`, `qualification_file`, `experience`, `location`, `hourly_rate`, `profile_pic`, `is_verified`, `rating_avg`, `total_reviews`, `created_at`, `updated_at`) VALUES
(1, 11, 'Determined, Focused and Disciplined', 'HND, PHD, and MASTERS in SOFTWARE ENGINEERING', '11_1781783875_qual_30x40mm-original-2024-10-28-115129_transcpr.jpg', '15yrs +', 'Texas US', 100000.00, '11_1781521244_hezzytutor.jpg', 1, 4.75, 4, '2026-06-12 13:51:05', '2026-06-18 11:57:55'),
(4, 2004, '', '', '2004_1781695295_qual_6203.jpg', '', '', 0.00, '2004_1781695295_183.jpg', 1, 2.00, 1, '2026-06-17 11:21:35', '2026-06-18 11:38:44'),
(5, 2005, 'looking forward to every child success', 'MASTERS IN HDN AND PND', '2005_1781801898_qual_1c0bd678-4e10-4ff5-a422-77ae0da83b55.jpg', 'AM MORE SOCIALIZED IN ECONOMICS ', 'ASA 1 OTUKPO BENUE STATE', 15.00, '2005_1781801898_038dc6ea-470d-4cd2-bb98-82a9182b202c.jpg', 0, 0.00, 0, '2026-06-18 16:58:18', '2026-06-18 16:58:19'),
(6, 2007, 'im pretty', 'oooooo', '2007_1781868536_qual_3 BEDROOMS FLAT NASARAWA - view 2.pdf', '', 'ooooo', 88888.00, NULL, 1, 0.00, 0, '2026-06-19 11:28:51', '2026-06-19 12:07:46'),
(7, 2009, '', '', NULL, '', 'lagos', 8000.00, NULL, 0, 0.00, 0, '2026-06-19 12:16:53', '2026-06-19 12:16:53');

-- --------------------------------------------------------

--
-- Table structure for table `tutor_subjects`
--

DROP TABLE IF EXISTS `tutor_subjects`;
CREATE TABLE IF NOT EXISTS `tutor_subjects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tutor_id` int NOT NULL,
  `subject_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tutor_subject` (`tutor_id`,`subject_id`),
  KEY `idx_tutor_id` (`tutor_id`),
  KEY `idx_subject_id` (`subject_id`)
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tutor_subjects`
--

INSERT INTO `tutor_subjects` (`id`, `tutor_id`, `subject_id`, `created_at`) VALUES
(37, 2004, 70, '2026-06-17 11:21:37'),
(38, 2004, 73, '2026-06-17 11:21:38'),
(39, 11, 66, '2026-06-18 11:58:02'),
(40, 11, 1, '2026-06-18 11:58:04'),
(41, 11, 78, '2026-06-18 11:58:04'),
(42, 11, 3, '2026-06-18 11:58:04'),
(43, 2005, 67, '2026-06-18 16:58:20'),
(44, 2005, 2, '2026-06-18 16:58:20'),
(45, 2005, 63, '2026-06-18 16:58:20'),
(46, 2005, 74, '2026-06-18 16:58:20'),
(47, 2005, 78, '2026-06-18 16:58:20'),
(48, 2005, 80, '2026-06-18 16:58:20'),
(50, 2007, 66, '2026-06-19 11:28:57'),
(51, 2009, 65, '2026-06-19 12:16:53'),
(52, 2009, 64, '2026-06-19 12:16:53'),
(53, 2009, 3, '2026-06-19 12:16:53');

-- --------------------------------------------------------

--
-- Table structure for table `tutor_verifications`
--

DROP TABLE IF EXISTS `tutor_verifications`;
CREATE TABLE IF NOT EXISTS `tutor_verifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tutor_id` int NOT NULL,
  `certificate_file` varchar(255) DEFAULT NULL,
  `verification_status` enum('pending','approved','rejected') DEFAULT 'pending',
  `reviewed_by` int DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fullname` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('parent','tutor','admin') NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2010 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `password`, `role`, `created_at`, `is_active`) VALUES
(11, 'Hezzy Johnson', 'hezzyj1410@gmail.com', '$2y$10$g8dR2zDARR4.OVX3Lx6l6upqwazUuA9wa8hVNGReTk7HCbuTypQwG', 'tutor', '2026-06-11 11:52:09', 1),
(13, 'kolade', 'kolade@gmail.com', '$2y$10$pLkAb0dTwfpBtf3iVmUa/u9O4/bbER6OBqclxueFYqORQT0NolqY6', 'parent', '2026-06-11 13:37:51', 1),
(2002, 'ASIMI MALIK', 'asimiabdulmalik935@gmail.com', '$2y$10$bOnFqfKzTQ9dhbVahzXhMON7VccOpFkgDAtOdgGn87gaFHjnskrAa', 'admin', '2026-06-15 11:40:50', 1),
(2004, 'Temsi Jewel', 'temi11@gmail.com', '$2y$10$BZPcIpjfNYgZl.1nNmCA7O3.pDeHuW2Ph5ijN6kTDlWbdkvwZTGtm', 'tutor', '2026-06-17 11:15:09', 1),
(2005, 'asimi', 'asimimalik@gmail.com', '$2y$10$hxGo5VRQ/MKcw..AjRG7m.URQtACkz2WBkNMHRaerUNDlOeXdi94m', 'tutor', '2026-06-18 16:53:45', 1),
(2007, 'Mika', 'mika123@gmail.com', '$2y$10$3L1OI0Dd9/liSwI6cEhDGuOdjEa0NPUT0h9smOk5ZI6CtGwSAKfLe', 'tutor', '2026-06-19 11:24:37', 1),
(2008, 'dean', 'dean456@gmail.com', '$2y$10$sZg1cytYnLFKjPc8q73lXe0J7yzjQosbf70F9GrqHLCgFvGFG2GW2', 'parent', '2026-06-19 11:35:12', 1),
(2009, 'jewel shola', 'jewel182011@gmail.com', '$2y$10$4Gvjm0zx5YPor/I3vPw4m.5t9PgC8WysC8.IVAiIm4ya89Q893TBm', 'tutor', '2026-06-19 12:15:12', 1);

-- --------------------------------------------------------

--
-- Table structure for table `weaknesses`
--

DROP TABLE IF EXISTS `weaknesses`;
CREATE TABLE IF NOT EXISTS `weaknesses` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `tutor_id` int NOT NULL,
  `subject_id` int DEFAULT NULL,
  `session_report_id` int DEFAULT NULL,
  `topic` varchar(255) NOT NULL,
  `status` enum('active','improving','resolved') DEFAULT 'active',
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  KEY `tutor_id` (`tutor_id`),
  KEY `subject_id` (`subject_id`),
  KEY `session_report_id` (`session_report_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `weaknesses`
--

INSERT INTO `weaknesses` (`id`, `student_id`, `tutor_id`, `subject_id`, `session_report_id`, `topic`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 13, 11, 1, NULL, 'hjbjgvf', 'active', '', '2026-06-18 10:49:43', '2026-06-18 10:49:43');

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alerts`
--
ALTER TABLE `alerts`
  ADD CONSTRAINT `fk_alerts_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_parent` FOREIGN KEY (`parent_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `goals`
--
ALTER TABLE `goals`
  ADD CONSTRAINT `fk_goals_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `parent_profile`
--
ALTER TABLE `parent_profile`
  ADD CONSTRAINT `fk_parent_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `parent_profile_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reviews_reviewee` FOREIGN KEY (`reviewee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sessions`
--
ALTER TABLE `sessions`
  ADD CONSTRAINT `fk_sessions_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sessions_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_sessions_tutor` FOREIGN KEY (`tutor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tutor_profile`
--
ALTER TABLE `tutor_profile`
  ADD CONSTRAINT `fk_tutor_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tutor_subjects`
--
ALTER TABLE `tutor_subjects`
  ADD CONSTRAINT `fk_tutor_subjects_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tutor_subjects_tutor` FOREIGN KEY (`tutor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `weaknesses`
--
ALTER TABLE `weaknesses`
  ADD CONSTRAINT `weaknesses_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `weaknesses_ibfk_2` FOREIGN KEY (`tutor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `weaknesses_ibfk_3` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `weaknesses_ibfk_4` FOREIGN KEY (`session_report_id`) REFERENCES `session_reports` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
