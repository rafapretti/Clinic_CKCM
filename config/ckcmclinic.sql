-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 08, 2025 at 12:39 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ckcmclinic_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_year`
--

CREATE TABLE `academic_year` (
  `academic_year_id` int(11) NOT NULL,
  `year_name` varchar(50) NOT NULL COMMENT 'e.g., 2024-2025',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('active','upcoming','ended') NOT NULL DEFAULT 'upcoming',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `academic_year`
--

INSERT INTO `academic_year` (`academic_year_id`, `year_name`, `start_date`, `end_date`, `status`, `created_at`, `updated_at`) VALUES
(2, '2025-2026', '2025-07-28', '2026-05-30', 'active', '2025-10-08 07:50:48', '2025-10-08 07:50:48');

-- --------------------------------------------------------

--
-- Table structure for table `admin_tbl`
--

CREATE TABLE `admin_tbl` (
  `admin_id` int(11) NOT NULL,
  `admin_username` text NOT NULL,
  `admin_password` text NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `middle_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `admin_position` varchar(255) NOT NULL,
  `admin_pic` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_tbl`
--

INSERT INTO `admin_tbl` (`admin_id`, `admin_username`, `admin_password`, `first_name`, `middle_name`, `last_name`, `admin_position`, `admin_pic`) VALUES
(1, 'admin_nurse', 'admin', 'Scarlet', 'middle name', 'Marinduque', 'School Nurse', 'nurse.png');

-- --------------------------------------------------------

--
-- Table structure for table `archived_health_status`
--

CREATE TABLE `archived_health_status` (
  `archive_health_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `health_status_id` int(11) NOT NULL,
  `student_id` int(255) NOT NULL,
  `health_status_name` text NOT NULL,
  `heal_status_status` text NOT NULL,
  `datetime_created` datetime NOT NULL,
  `archived_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `archived_incidents`
--

CREATE TABLE `archived_incidents` (
  `archive_incident_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `incident_id` int(11) NOT NULL,
  `student_id` bigint(255) NOT NULL,
  `incident_date` date NOT NULL,
  `incident_time` time NOT NULL,
  `incident_type` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `action_taken` text DEFAULT NULL,
  `reported_by` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `archived_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `archived_medicine_requests`
--

CREATE TABLE `archived_medicine_requests` (
  `archive_request_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `student_id` int(255) NOT NULL,
  `medicine_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` varchar(32) NOT NULL,
  `requested_at` datetime NOT NULL,
  `archived_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `archived_records`
--

CREATE TABLE `archived_records` (
  `archive_record_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `record_id` int(11) NOT NULL,
  `record_type` text NOT NULL,
  `student_id` bigint(255) NOT NULL,
  `record_date` date NOT NULL,
  `record_time` time NOT NULL,
  `student_name` text NOT NULL,
  `student_department` text NOT NULL,
  `chief_complaint` text NOT NULL,
  `treatment` text NOT NULL,
  `medicine_taken` text NOT NULL,
  `archived_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `archived_students`
--

CREATE TABLE `archived_students` (
  `archive_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `student_id` bigint(255) NOT NULL,
  `password` text NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `middle_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `extension` text NOT NULL,
  `email` text NOT NULL,
  `gender` varchar(50) NOT NULL,
  `birthdate` date NOT NULL,
  `age` int(255) NOT NULL,
  `birth_place` text NOT NULL,
  `marital_status` text NOT NULL,
  `address` text NOT NULL,
  `religion` text NOT NULL,
  `additional_info` text NOT NULL,
  `department` text NOT NULL,
  `year_level` text NOT NULL,
  `profile_picture` text NOT NULL,
  `eperson1_name` text NOT NULL,
  `eperson1_phone` bigint(20) NOT NULL,
  `eperson1_relationship` text NOT NULL,
  `eperson2_name` text NOT NULL,
  `eperson2_phone` bigint(20) NOT NULL,
  `eperson2_relationship` text NOT NULL,
  `datetime_recorded` datetime NOT NULL,
  `archived_at` datetime NOT NULL DEFAULT current_timestamp(),
  `graduation_status` enum('graduated','transferred','dropped','continuing') NOT NULL DEFAULT 'continuing'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `archived_vitals`
--

CREATE TABLE `archived_vitals` (
  `archive_vital_id` int(11) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `vital_id` int(11) NOT NULL,
  `student_id` int(255) NOT NULL,
  `blood_pressure` text NOT NULL,
  `temperature` text NOT NULL,
  `pulse_rate` text NOT NULL,
  `respiratory_rate` text NOT NULL,
  `height` text NOT NULL,
  `weight` text NOT NULL,
  `datetime_created` datetime NOT NULL,
  `vital_status` text NOT NULL,
  `archived_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course_tbl`
--

CREATE TABLE `course_tbl` (
  `course_id` int(11) NOT NULL,
  `course_name` varchar(255) NOT NULL,
  `course_info` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_tbl`
--

INSERT INTO `course_tbl` (`course_id`, `course_name`, `course_info`) VALUES
(1, 'Bachelor of Science in Computer Science', ' Bachelor of Science Major in Computer Science is an undergraduate degree program that focuses on the mathematical and theoretical foundations of computing. It is a four-year program that combines general education with computer science, mathematics, and '),
(2, 'Bachelor of Science in Criminology', 'none'),
(3, 'Bachelor of Arts in English Languages', 'none'),
(4, 'Bachelor of Science in Social Science', 'none'),
(5, 'Bachelor of Science in Education Major in English', 'none'),
(6, 'Bachelor of Science in Secondary  Education Major in Mathematics', 'none'),
(7, 'Bachelor of Science in Eduction Major in Basic Education', 'none');

-- --------------------------------------------------------

--
-- Table structure for table `health_status_tbl`
--

CREATE TABLE `health_status_tbl` (
  `health_status_id` int(11) NOT NULL,
  `student_id` int(255) NOT NULL,
  `health_status_name` text NOT NULL,
  `heal_status_status` text NOT NULL,
  `datetime_created` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `health_status_tbl`
--

INSERT INTO `health_status_tbl` (`health_status_id`, `student_id`, `health_status_name`, `heal_status_status`, `datetime_created`) VALUES
(1, 228719, 'Sick', 'old', '2025-05-18 22:43:29'),
(2, 228719, 'Healthy', 'old', '2025-05-18 22:43:33'),
(3, 228719, 'Sick', 'old', '2025-05-18 23:02:30'),
(4, 228719, 'Healthy', 'old', '2025-05-18 23:02:36'),
(5, 228719, 'Under Observation', 'old', '2025-05-18 23:02:40'),
(6, 228719, 'Unchecked', 'old', '2025-05-18 23:02:47'),
(7, 228719, 'Healthy', 'old', '2025-05-18 23:43:45'),
(8, 228224, 'Sick', 'old', '2025-05-18 23:43:50'),
(9, 228719, 'Sick', 'old', '2025-05-19 00:31:56'),
(10, 228719, 'Healthy', 'old', '2025-05-19 00:32:16'),
(11, 228224, 'Sick', 'old', '2025-05-22 00:37:54'),
(12, 228224, 'Healthy', 'new', '2025-05-22 23:02:23'),
(13, 228719, 'Healthy', 'new', '2025-07-22 22:23:11');

-- --------------------------------------------------------

--
-- Table structure for table `incident_report`
--

CREATE TABLE `incident_report` (
  `incident_id` int(11) NOT NULL,
  `student_id` bigint(20) NOT NULL,
  `incident_date` date NOT NULL,
  `incident_time` time NOT NULL,
  `incident_type` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `action_taken` text DEFAULT NULL,
  `reported_by` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `incident_report`
--

INSERT INTO `incident_report` (`incident_id`, `student_id`, `incident_date`, `incident_time`, `incident_type`, `description`, `action_taken`, `reported_by`, `created_at`) VALUES
(25, 228719, '2025-09-18', '00:00:00', '', 'dwd', 'dwa', 'Scarlet Marinduque', '2025-09-18 18:45:05'),
(26, 228719, '2025-09-19', '00:00:00', '', 'ffes', 'fwef', 'Scarlet Marinduque', '2025-09-19 14:11:54'),
(27, 233434, '2025-09-23', '00:00:00', '', 'cece', 'ecc', 'Scarlet Marinduque', '2025-09-23 15:14:32');

-- --------------------------------------------------------

--
-- Table structure for table `medicines_tbl`
--

CREATE TABLE `medicines_tbl` (
  `medicine_id` int(11) NOT NULL,
  `medicine_name` varchar(255) NOT NULL,
  `medicine_description` text NOT NULL,
  `medicine_pic` text NOT NULL,
  `stocks` int(255) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medicines_tbl`
--

INSERT INTO `medicines_tbl` (`medicine_id`, `medicine_name`, `medicine_description`, `medicine_pic`, `stocks`, `created_at`) VALUES
(6, 'Paracetamol', 'For Fever', 'Screenshot 2024-11-26 181635.png', 3, '2025-09-16 14:54:01'),
(7, 'Loperamide', 'ioiouu', 'Screenshot 2024-12-04 234537.png', 1, '2025-09-16 14:54:20');

-- --------------------------------------------------------

--
-- Table structure for table `medicine_requests`
--

CREATE TABLE `medicine_requests` (
  `request_id` int(11) NOT NULL,
  `student_id` int(255) NOT NULL,
  `medicine_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'pending',
  `requested_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medicine_requests`
--

INSERT INTO `medicine_requests` (`request_id`, `student_id`, `medicine_id`, `quantity`, `reason`, `status`, `requested_at`) VALUES
(25, 228719, 6, 1, 'dwd', 'approved', '2025-09-19 15:02:29'),
(26, 233434, 7, 1, 'fsfrf', 'approved', '2025-09-19 15:15:21'),
(27, 233434, 6, 1, 's', 'approved', '2025-09-22 17:20:37'),
(28, 233434, 7, 1, 'dwedw', 'approved', '2025-09-23 15:19:14'),
(29, 233434, 6, 1, 'wdwedwe', 'approved', '2025-09-26 12:32:59'),
(30, 228719, 6, 1, 'dsds', 'approved', '2025-09-26 12:56:36'),
(31, 231732, 6, 1, 'rwerw', 'approved', '2025-09-26 13:29:54'),
(32, 232546, 7, 1, 'iopiki', 'approved', '2025-09-26 14:50:41'),
(33, 227978, 7, 1, 'e', 'approved', '2025-09-26 14:57:11'),
(34, 227978, 6, 1, 'grg', 'approved', '2025-09-27 18:07:28'),
(35, 228719, 7, 1, 'fe', 'approved', '2025-09-27 18:12:19'),
(36, 233434, 7, 1, 'ds', 'approved', '2025-09-27 18:16:20'),
(37, 228719, 6, 1, 'daadwa', 'approved', '2025-09-28 17:17:24'),
(38, 228719, 6, 1, 'fef', 'approved', '2025-09-29 17:22:51'),
(39, 238245, 6, 1, 'daw', 'approved', '2025-09-30 11:03:02'),
(40, 228719, 6, 1, 'hjhj', 'approved', '2025-09-30 11:14:23');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `record_tbl`
--

CREATE TABLE `record_tbl` (
  `record_id` int(11) NOT NULL,
  `record_type` text NOT NULL,
  `student_id` bigint(255) NOT NULL,
  `record_date` date NOT NULL,
  `record_time` time NOT NULL,
  `student_name` text NOT NULL,
  `student_department` text NOT NULL,
  `chief_complaint` text NOT NULL,
  `treatment` text NOT NULL,
  `medicine_taken` text NOT NULL,
  `record_datetime` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `record_tbl`
--

INSERT INTO `record_tbl` (`record_id`, `record_type`, `student_id`, `record_date`, `record_time`, `student_name`, `student_department`, `chief_complaint`, `treatment`, `medicine_taken`, `record_datetime`) VALUES
(36, 'walk-in', 228719, '2025-09-17', '15:10:41', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'Fever', 'sets', 'Paracetamol', '2025-09-17 15:10:41'),
(37, 'walk-in', 228719, '2025-09-17', '17:36:40', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'Fever', 'fsfs', 'Loperamide', '2025-09-17 17:36:40'),
(38, 'walk-in', 228719, '2025-09-17', '18:02:54', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'hdeud', 'dnwjed', 'Paracetamol', '2025-09-17 18:02:54'),
(39, 'walk-in', 228719, '2025-09-18', '00:30:56', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'fsefs', 'fesf', 'Paracetamol', '2025-09-18 00:30:56'),
(40, 'walk-in', 228719, '2025-09-18', '20:12:23', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'sc', 'csc', '', '2025-09-18 20:12:23'),
(41, 'walk-in', 228719, '2025-09-18', '20:22:56', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'cacsa', 'cassca', 'Loperamide', '2025-09-18 20:22:56'),
(42, 'walk-in', 228719, '2025-09-18', '20:27:58', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'ewff', 'wfef', 'Loperamide', '2025-09-18 20:27:58'),
(43, 'walk-in', 228719, '2025-09-18', '20:34:50', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'dwed', 'wde', 'Paracetamol', '2025-09-18 20:34:50'),
(44, 'walk-in', 228719, '2025-09-18', '20:45:50', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'dqwd', 'dqwd', '', '0000-00-00 00:00:00'),
(45, 'walk-in', 228719, '0000-00-00', '00:00:00', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'fwef', 'fwe', '', '2025-09-19 14:49:28'),
(46, 'walk-in', 228719, '0000-00-00', '00:00:00', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'fewf', 'fwef', '', '2025-09-19 14:51:12'),
(47, 'walk-in', 228719, '0000-00-00', '00:00:00', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'fwfew', 'wff', 'Loperamide', '2025-09-19 14:54:23'),
(48, 'walk-in', 228719, '0000-00-00', '00:00:00', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'fsfs', 'wfeef', 'Paracetamol', '2025-09-23 15:18:36');

-- --------------------------------------------------------

--
-- Table structure for table `reminder_tbl`
--

CREATE TABLE `reminder_tbl` (
  `reminder_id` int(11) NOT NULL,
  `reminder_title` text NOT NULL,
  `reminder_type` text NOT NULL,
  `reminder_description` text NOT NULL,
  `reminder_pic` text NOT NULL,
  `reminder_timedate_sched` datetime NOT NULL,
  `reminder_timedate_expiration` datetime NOT NULL,
  `reminder_status` text NOT NULL,
  `reminder_datetime_created` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_tbl`
--

CREATE TABLE `student_tbl` (
  `user_id` int(11) NOT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `oauth_provider` varchar(50) DEFAULT NULL,
  `is_google_user` tinyint(1) DEFAULT 0,
  `student_id` bigint(255) NOT NULL,
  `password` text DEFAULT NULL,
  `first_name` varchar(255) NOT NULL,
  `middle_name` varchar(255) DEFAULT NULL,
  `last_name` varchar(255) NOT NULL,
  `extension` text DEFAULT NULL,
  `email` text NOT NULL,
  `gender` varchar(50) NOT NULL,
  `birthdate` date NOT NULL,
  `age` int(255) NOT NULL,
  `birth_place` text DEFAULT NULL,
  `marital_status` text DEFAULT NULL,
  `address` text NOT NULL,
  `religion` text DEFAULT NULL,
  `additional_info` text DEFAULT NULL,
  `department` text NOT NULL,
  `year_level` text NOT NULL,
  `profile_picture` text DEFAULT NULL,
  `eperson1_name` text DEFAULT NULL,
  `eperson1_phone` bigint(20) DEFAULT NULL,
  `eperson1_relationship` text DEFAULT NULL,
  `eperson2_name` text DEFAULT NULL,
  `eperson2_phone` bigint(20) DEFAULT NULL,
  `eperson2_relationship` text DEFAULT NULL,
  `datetime_recorded` datetime NOT NULL,
  `academic_year_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_tbl`
--

INSERT INTO `student_tbl` (`user_id`, `google_id`, `oauth_provider`, `is_google_user`, `student_id`, `password`, `first_name`, `middle_name`, `last_name`, `extension`, `email`, `gender`, `birthdate`, `age`, `birth_place`, `marital_status`, `address`, `religion`, `additional_info`, `department`, `year_level`, `profile_picture`, `eperson1_name`, `eperson1_phone`, `eperson1_relationship`, `eperson2_name`, `eperson2_phone`, `eperson2_relationship`, `datetime_recorded`, `academic_year_id`) VALUES
(60, NULL, NULL, 0, 228719, '$2y$10$yTP4XM9u1Ydmt2L6Qzuz0eQSqpW1ZyEz9sV8UP6VDCidKEQVAiPgm', 'John Rafael', 'Tabacon', 'Flores', '', 'johnflores@ckcm.edu.ph', 'male', '2004-06-14', 21, 'Simpak', 'Single', 'Simpak, Lala, Lanao del Norte', 'Roman Catholic', '', 'Bachelor of Science in Computer Science', '4th', '1758069869_Screenshot 2024-12-01 163239.png', 'Grace Flores', 9855177389, 'Mother', '', 0, '', '2025-09-17 08:44:29', 1),
(61, NULL, NULL, 0, 231732, 'kevin1234', 'Kevin Jan', 'Evasco', 'Amatorio', '', 'kevinamatorio@ckcm.edu.ph', 'male', '0000-00-00', 0, '', '', '', '', '', 'Bachelor of Science in Computer science', '3rd', '', '', 0, '', '', 0, '', '2025-09-16 14:45:03', 1),
(62, NULL, NULL, 0, 227978, 'gera1234', 'Gera Mae', 'Quilo-Quilo', 'Ando', '', 'geraando@ckcm.edu.ph', 'female', '0000-00-00', 0, '', '', '', '', '', 'Bachelor of Science in Computer science', '3rd', '', '', 0, '', '', 0, '', '2025-09-16 14:45:03', 1),
(63, NULL, NULL, 0, 233434, 'jessel1234', 'Jessel', 'Padayao', 'Atillo', '', 'jesselatillo@ckcm.edu.ph', 'female', '0000-00-00', 0, '', '', '', '', '', 'Bachelor of Science in Computer science', '3rd', '', '', 0, '', '', 0, '', '2025-09-16 14:45:03', 1),
(64, NULL, NULL, 0, 232546, 'angel1234', 'Angel Mae', 'Nanong', 'Bagaloyos', '', 'angelbagaloyos@ckcm.edu.ph', 'female', '0000-00-00', 0, '', '', '', '', '', 'Bachelor of Science in Computer science', '3rd', '', '', 0, '', '', 0, '', '2025-09-16 14:45:03', 1),
(65, NULL, NULL, 0, 238245, 'jomy1234', 'Jomy Chell', 'Castro', 'Capoy', '', 'jomycapoy@ckcm.edu.ph', 'female', '2003-09-30', 22, 'Abaga', 'Single', 'P-1 Abaga Lala Lanao del Norte', 'Roman Catholic', '', 'Bachelor of Science in Computer Science', '4th', '1759200374_7e399a09-091f-4428-bc14-f3a333f6b515.jpg', 'mama', 9855177389, 'Mother', '', 0, '', '2025-09-30 10:46:14', 1);

-- --------------------------------------------------------

--
-- Table structure for table `bmi_history`
--

CREATE TABLE `bmi_history` (
  `bmi_history_id` int(11) NOT NULL,
  `student_id` varchar(255) NOT NULL,
  `bmi` decimal(5,2) NOT NULL,
  `bmi_status` varchar(50) NOT NULL,
  `date_recorded` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vital_tbl`
--

CREATE TABLE `vital_tbl` (
  `vital_id` int(11) NOT NULL,
  `student_id` int(255) NOT NULL,
  `blood_pressure` text NOT NULL,
  `temperature` text NOT NULL,
  `pulse_rate` text NOT NULL,
  `respiratory_rate` text NOT NULL,
  `height` text NOT NULL,
  `weight` text NOT NULL,
  `datetime_created` datetime NOT NULL,
  `vital_status` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vital_tbl`
--

INSERT INTO `vital_tbl` (`vital_id`, `student_id`, `blood_pressure`, `temperature`, `pulse_rate`, `respiratory_rate`, `height`, `weight`, `datetime_created`, `vital_status`) VALUES
(7, 228719, '80/120', '40', '70', '70', '185', '65', '2025-09-16 15:00:24', 'new');

-- --------------------------------------------------------

--
-- Table structure for table `year_lvl_tbl`
--

CREATE TABLE `year_lvl_tbl` (
  `year_lvl_id` int(11) NOT NULL,
  `year_lvl_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `year_lvl_tbl`
--

INSERT INTO `year_lvl_tbl` (`year_lvl_id`, `year_lvl_name`) VALUES
(1, '1st'),
(2, '2nd'),
(3, '3rd'),
(4, '4th');

-- --------------------------------------------------------

--
-- Table structure for table `year_progression_log`
--

CREATE TABLE `year_progression_log` (
  `log_id` int(11) NOT NULL,
  `student_id` bigint(255) NOT NULL,
  `academic_year_id` int(11) NOT NULL,
  `old_year_level` varchar(50) NOT NULL,
  `new_year_level` varchar(50) NOT NULL,
  `progression_date` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('promoted','graduated','retained') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_year`
--
ALTER TABLE `academic_year`
  ADD PRIMARY KEY (`academic_year_id`),
  ADD UNIQUE KEY `year_name` (`year_name`);

--
-- Indexes for table `admin_tbl`
--
ALTER TABLE `admin_tbl`
  ADD PRIMARY KEY (`admin_id`);

--
-- Indexes for table `archived_health_status`
--
ALTER TABLE `archived_health_status`
  ADD PRIMARY KEY (`archive_health_id`),
  ADD KEY `academic_year_id` (`academic_year_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `archived_incidents`
--
ALTER TABLE `archived_incidents`
  ADD PRIMARY KEY (`archive_incident_id`),
  ADD KEY `academic_year_id` (`academic_year_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `archived_medicine_requests`
--
ALTER TABLE `archived_medicine_requests`
  ADD PRIMARY KEY (`archive_request_id`),
  ADD KEY `academic_year_id` (`academic_year_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `archived_records`
--
ALTER TABLE `archived_records`
  ADD PRIMARY KEY (`archive_record_id`),
  ADD KEY `academic_year_id` (`academic_year_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `archived_students`
--
ALTER TABLE `archived_students`
  ADD PRIMARY KEY (`archive_id`),
  ADD KEY `academic_year_id` (`academic_year_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `archived_vitals`
--
ALTER TABLE `archived_vitals`
  ADD PRIMARY KEY (`archive_vital_id`),
  ADD KEY `academic_year_id` (`academic_year_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `course_tbl`
--
ALTER TABLE `course_tbl`
  ADD PRIMARY KEY (`course_id`);

--
-- Indexes for table `health_status_tbl`
--
ALTER TABLE `health_status_tbl`
  ADD PRIMARY KEY (`health_status_id`);

--
-- Indexes for table `incident_report`
--
ALTER TABLE `incident_report`
  ADD PRIMARY KEY (`incident_id`);

--
-- Indexes for table `medicines_tbl`
--
ALTER TABLE `medicines_tbl`
  ADD PRIMARY KEY (`medicine_id`);

--
-- Indexes for table `medicine_requests`
--
ALTER TABLE `medicine_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `medicine_id` (`medicine_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`),
  ADD KEY `token` (`token`);

--
-- Indexes for table `record_tbl`
--
ALTER TABLE `record_tbl`
  ADD PRIMARY KEY (`record_id`);

--
-- Indexes for table `reminder_tbl`
--
ALTER TABLE `reminder_tbl`
  ADD PRIMARY KEY (`reminder_id`);

--
-- Indexes for table `student_tbl`
--
ALTER TABLE `student_tbl`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `google_id_unique` (`google_id`),
  ADD KEY `academic_year_id` (`academic_year_id`);

--
-- Indexes for table `bmi_history`
--
ALTER TABLE `bmi_history`
  ADD PRIMARY KEY (`bmi_history_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `vital_tbl`
--
ALTER TABLE `vital_tbl`
  ADD PRIMARY KEY (`vital_id`);

--
-- Indexes for table `year_lvl_tbl`
--
ALTER TABLE `year_lvl_tbl`
  ADD PRIMARY KEY (`year_lvl_id`);

--
-- Indexes for table `year_progression_log`
--
ALTER TABLE `year_progression_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `academic_year_id` (`academic_year_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_year`
--
ALTER TABLE `academic_year`
  MODIFY `academic_year_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `admin_tbl`
--
ALTER TABLE `admin_tbl`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `archived_health_status`
--
ALTER TABLE `archived_health_status`
  MODIFY `archive_health_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `archived_incidents`
--
ALTER TABLE `archived_incidents`
  MODIFY `archive_incident_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `archived_medicine_requests`
--
ALTER TABLE `archived_medicine_requests`
  MODIFY `archive_request_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `archived_records`
--
ALTER TABLE `archived_records`
  MODIFY `archive_record_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `archived_students`
--
ALTER TABLE `archived_students`
  MODIFY `archive_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `archived_vitals`
--
ALTER TABLE `archived_vitals`
  MODIFY `archive_vital_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `course_tbl`
--
ALTER TABLE `course_tbl`
  MODIFY `course_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `health_status_tbl`
--
ALTER TABLE `health_status_tbl`
  MODIFY `health_status_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `incident_report`
--
ALTER TABLE `incident_report`
  MODIFY `incident_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `medicines_tbl`
--
ALTER TABLE `medicines_tbl`
  MODIFY `medicine_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `medicine_requests`
--
ALTER TABLE `medicine_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `record_tbl`
--
ALTER TABLE `record_tbl`
  MODIFY `record_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `reminder_tbl`
--
ALTER TABLE `reminder_tbl`
  MODIFY `reminder_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `student_tbl`
--
ALTER TABLE `student_tbl`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `bmi_history`
--
ALTER TABLE `bmi_history`
  MODIFY `bmi_history_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vital_tbl`
--
ALTER TABLE `vital_tbl`
  MODIFY `vital_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `year_progression_log`
--
ALTER TABLE `year_progression_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
