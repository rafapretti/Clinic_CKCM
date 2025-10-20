-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 18, 2025 at 02:01 PM
-- Server version: 11.8.3-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u379975420_ckcmclinic`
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
  `email` varchar(150) DEFAULT NULL,
  `admin_pic` text NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_tbl`
--

INSERT INTO `admin_tbl` (`admin_id`, `admin_username`, `admin_password`, `first_name`, `middle_name`, `last_name`, `admin_position`, `email`, `admin_pic`, `is_active`, `created_at`, `last_login`) VALUES
(2, 'admin', 'admin123', 'System', '', 'Administrator', 'School Administrator', 'admin@ckcm.edu', 'admin.png', 1, '2025-10-12 09:34:05', '2025-10-15 05:48:35');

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
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL,
  `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
  `user_id` varchar(50) DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `user_type` enum('admin','nurse','student','system') DEFAULT 'system',
  `action` varchar(100) NOT NULL,
  `action_type` enum('create','read','update','delete','login','logout','export','view','other') DEFAULT 'other',
  `target` varchar(255) DEFAULT NULL,
  `target_id` varchar(50) DEFAULT NULL,
  `result` enum('success','failed','error') DEFAULT 'success',
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `details` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `timestamp`, `user_id`, `user_name`, `user_type`, `action`, `action_type`, `target`, `target_id`, `result`, `ip_address`, `user_agent`, `details`) VALUES
(1, '2025-10-12 12:52:47', '2021-001', 'Scarlet Maimbduque', 'nurse', 'Recorded Clinic Visit', 'create', 'Student: 2021-001', '2021-001', 'success', '127.0.0.1', NULL, NULL),
(2, '2025-10-12 12:53:47', '2021-001', 'Scarlet Maimbduque', 'nurse', 'Updated Medicine Stock', 'update', 'Medicine: Paracetamol', 'MED-001', 'success', '127.0.0.1', NULL, NULL),
(3, '2025-10-12 12:54:47', '2021-001', 'Scarlet Maimbduque', 'nurse', 'Created Incident Report', 'create', 'Student: 2021-045', '2021-045', 'success', '127.0.0.1', NULL, NULL),
(4, '2025-10-12 12:55:47', 'admin', 'System Administrator', 'admin', 'Viewed Analytics', 'view', 'Analytics Dashboard', NULL, 'success', '127.0.0.1', NULL, NULL),
(5, '2025-10-12 12:56:47', '2021-001', 'Scarlet Maimbduque', 'nurse', 'Added New Student', 'create', 'Student: 2025-123', '2025-123', 'success', '127.0.0.1', NULL, NULL),
(6, '2025-10-12 12:57:47', 'admin', 'System Administrator', 'admin', 'Exported Data', 'export', 'Student Data (CSV)', NULL, 'success', '127.0.0.1', NULL, NULL),
(7, '2025-10-12 12:58:47', '2021-001', 'Scarlet Maimbduque', 'nurse', 'Updated Student Info', 'update', 'Student: 2021-089', '2021-089', 'success', '127.0.0.1', NULL, NULL),
(8, '2025-10-12 12:59:47', '2021-001', 'Scarlet Maimbduque', 'nurse', 'Processed Medicine Request', 'update', 'Request ID: 456', 'REQ-456', 'success', '127.0.0.1', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `bmi_history`
--

CREATE TABLE `bmi_history` (
  `bmi_history_id` int(11) NOT NULL,
  `student_id` bigint(255) NOT NULL,
  `bmi` decimal(5,2) NOT NULL,
  `bmi_status` varchar(50) NOT NULL,
  `date_recorded` datetime NOT NULL DEFAULT current_timestamp()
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
(4, 'Bachelor of Science in Social Work', 'none'),
(5, 'Bachelor of Science in Education Major in English', 'none'),
(6, 'Bachelor of Science in Secondary  Education Major in Mathematics', 'none'),
(7, 'Bachelor of Science in Education Major in Basic Education', 'none'),
(12, 'Bachelor of Science in Business Administration', 'none');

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
(9, 228719, 'Sick', 'old', '2025-05-19 00:31:56'),
(10, 228719, 'Healthy', 'old', '2025-05-19 00:32:16'),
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
(27, 233434, '2025-09-23', '00:00:00', '', 'cece', 'ecc', 'Scarlet Marinduque', '2025-09-23 15:14:32'),
(28, 222365, '2025-10-14', '00:00:00', '', 'rwrare', 'rqrqrgrw', 'Scarlet Marinduque', '2025-10-14 20:59:15'),
(29, 222365, '2025-10-14', '00:00:00', '', 'rwrw', 'rwr3', 'Scarlet Marinduque', '2025-10-14 21:46:52'),
(30, 228375, '2025-10-15', '00:00:00', '', 'Physical Injury', 'Treating Wounds', 'Scarlet Marinduque', '2025-10-15 14:30:32'),
(33, 222365, '2025-10-16', '00:00:00', '', 'errw', 'wreer', 'Scarlet Marinduque', '2025-10-16 22:32:51');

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
(6, 'Paracetamol', 'For Fever', 'Screenshot 2024-11-26 181635.png', 1, '2025-09-16 14:54:01'),
(7, 'Loperamide', 'ioiouu', 'Screenshot 2024-12-04 234537.png', 4, '2025-09-16 14:54:20'),
(8, 'Ibuprofine', 'none', 'Screenshot 2024-10-22 140834.png', 9, '2025-10-15 06:28:54');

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
  `rejection_reason` text DEFAULT NULL,
  `notification_sent` tinyint(1) DEFAULT 0,
  `notification_read` tinyint(1) DEFAULT 0,
  `requested_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medicine_requests`
--

INSERT INTO `medicine_requests` (`request_id`, `student_id`, `medicine_id`, `quantity`, `reason`, `status`, `rejection_reason`, `notification_sent`, `notification_read`, `requested_at`) VALUES
(25, 228719, 6, 1, 'dwd', 'approved', NULL, 0, 0, '2025-09-19 15:02:29'),
(30, 228719, 6, 1, 'dsds', 'approved', NULL, 0, 0, '2025-09-26 12:56:36'),
(31, 231732, 6, 1, 'rwerw', 'approved', NULL, 0, 0, '2025-09-26 13:29:54'),
(32, 232546, 7, 1, 'iopiki', 'approved', NULL, 0, 0, '2025-09-26 14:50:41'),
(33, 227978, 7, 1, 'e', 'approved', NULL, 0, 0, '2025-09-26 14:57:11'),
(34, 227978, 6, 1, 'grg', 'approved', NULL, 0, 0, '2025-09-27 18:07:28'),
(35, 228719, 7, 1, 'fe', 'approved', NULL, 0, 0, '2025-09-27 18:12:19'),
(37, 228719, 6, 1, 'daadwa', 'approved', NULL, 0, 0, '2025-09-28 17:17:24'),
(38, 228719, 6, 1, 'fef', 'approved', NULL, 0, 0, '2025-09-29 17:22:51'),
(40, 228719, 6, 1, 'hjhj', 'approved', NULL, 0, 0, '2025-09-30 11:14:23'),
(41, 222365, 6, 1, 'Labad akong tiyan', 'rejected', NULL, 0, 0, '2025-10-10 13:54:06'),
(42, 232627, 6, 1, 'headache', 'approved', NULL, 0, 0, '2025-10-10 21:30:11'),
(43, 224088, 6, 1, 'H', 'approved', NULL, 0, 0, '2025-10-10 21:37:10'),
(45, 228375, 7, 1, 'tiyan sakit', 'approved', NULL, 1, 1, '2025-10-13 09:42:16'),
(46, 228719, 6, 1, 'paosksjs', 'approved', NULL, 1, 1, '2025-10-13 09:48:00'),
(47, 224252, 6, 1, 'fgd', 'approved', NULL, 1, 1, '2025-10-13 13:21:38'),
(48, 259721, 6, 1, 'Fever', 'approved', NULL, 1, 1, '2025-10-14 11:03:52'),
(49, 253767, 6, 1, 'Gggg', 'approved', NULL, 1, 0, '2025-10-14 11:13:13'),
(50, 228719, 7, 1, 'lpppkjh', 'approved', NULL, 1, 1, '2025-10-14 11:16:02'),
(51, 235038, 7, 1, 'for testing the functions', 'rejected', 'jhjhkjhhljllkjl', 1, 1, '2025-10-14 11:17:08'),
(52, 226980, 6, 1, 'Hdhshs', 'approved', NULL, 1, 0, '2025-10-14 11:20:09'),
(53, 228375, 7, 1, 'ndnsks', 'approved', NULL, 1, 1, '2025-10-14 11:46:14'),
(54, 234147, 7, 1, 'Eiieke', 'approved', NULL, 1, 1, '2025-10-14 15:21:16'),
(55, 222365, 6, 1, 'na lovesick', 'approved', NULL, 1, 1, '2025-10-14 21:14:55'),
(56, 228719, 7, 1, 'ythe', 'approved', NULL, 1, 1, '2025-10-15 13:51:56'),
(57, 228375, 6, 1, 'I have fever', 'approved', NULL, 1, 1, '2025-10-15 14:23:10'),
(58, 228719, 8, 1, 'jsjsjs', 'approved', NULL, 1, 1, '2025-10-16 22:54:44'),
(59, 228375, 8, 1, 'tiil sakit', 'approved', NULL, 1, 1, '2025-10-16 22:58:43'),
(60, 228719, 8, 1, 'papapa', 'approved', NULL, 1, 1, '2025-10-17 12:55:53');

-- --------------------------------------------------------

--
-- Table structure for table `nurse_tbl`
--

CREATE TABLE `nurse_tbl` (
  `nurse_id` int(11) NOT NULL,
  `nurse_username` varchar(100) NOT NULL,
  `nurse_password` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `nurse_position` varchar(100) DEFAULT 'School Nurse',
  `nurse_pic` varchar(255) DEFAULT 'nurse.png',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nurse_tbl`
--

INSERT INTO `nurse_tbl` (`nurse_id`, `nurse_username`, `nurse_password`, `first_name`, `middle_name`, `last_name`, `email`, `phone`, `nurse_position`, `nurse_pic`, `is_active`, `created_at`, `last_login`) VALUES
(1, 'admin_nurse', 'admin', 'Scarlet', 'middle name', 'Marinduque', '', '', 'School Nurse', 'nurse.png', 1, '2025-10-12 09:34:05', '2025-10-17 04:30:55');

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

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `token`, `expires_at`, `created_at`) VALUES
(7, 'johnflores@ckcm.edu.ph', '125e7483a653252db783814bea9a56daa7702b619fab754c50998ffa6c924b54', '2025-10-15 14:12:56', '2025-10-15 05:12:56');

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
(40, 'walk-in', 228719, '2025-09-18', '20:12:23', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'sc', 'csc', '', '2025-09-18 20:12:23'),
(41, 'walk-in', 228719, '2025-09-18', '20:22:56', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'cacsa', 'cassca', 'Loperamide', '2025-09-18 20:22:56'),
(42, 'walk-in', 228719, '2025-09-18', '20:27:58', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'ewff', 'wfef', 'Loperamide', '2025-09-18 20:27:58'),
(43, 'walk-in', 228719, '2025-09-18', '20:34:50', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'dwed', 'wde', 'Paracetamol', '2025-09-18 20:34:50'),
(44, 'walk-in', 228719, '2025-09-18', '20:45:50', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'dqwd', 'dqwd', '', '0000-00-00 00:00:00'),
(45, 'walk-in', 228719, '0000-00-00', '00:00:00', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'fwef', 'fwe', '', '2025-09-19 14:49:28'),
(46, 'walk-in', 228719, '0000-00-00', '00:00:00', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'fewf', 'fwef', '', '2025-09-19 14:51:12'),
(47, 'walk-in', 228719, '0000-00-00', '00:00:00', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'fwfew', 'wff', 'Loperamide', '2025-09-19 14:54:23'),
(48, 'walk-in', 228719, '0000-00-00', '00:00:00', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'fsfs', 'wfeef', 'Paracetamol', '2025-09-23 15:18:36'),
(51, 'walk-in', 222365, '0000-00-00', '00:00:00', 'Jerson Labarejos Catadman', 'Bachelor of Science in Computer Science', 'Fever', 'dssf', 'Paracetamol', '2025-10-14 12:05:41'),
(52, 'walk-in', 234147, '0000-00-00', '00:00:00', 'Honey Jane Baga Aplaca', 'Bachelor of Science in Social Science', 'Headache', 'ihhb', 'Paracetamol', '2025-10-14 15:24:52'),
(54, 'walk-in', 228375, '0000-00-00', '00:00:00', 'Kc Villajuan Marcel', 'Bachelor of Science in Computer Science', 'Headache', 'Given medicine', 'Paracetamol', '2025-10-15 14:27:45'),
(55, 'walk-in', 228719, '0000-00-00', '00:00:00', 'John Rafael Tabacon Flores', 'Bachelor of Science in Computer Science', 'fever', 'ijeifw', 'Paracetamol', '2025-10-17 13:11:18');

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

--
-- Dumping data for table `reminder_tbl`
--

INSERT INTO `reminder_tbl` (`reminder_id`, `reminder_title`, `reminder_type`, `reminder_description`, `reminder_pic`, `reminder_timedate_sched`, `reminder_timedate_expiration`, `reminder_status`, `reminder_datetime_created`) VALUES
(19, 'NO CLINIC TRANSACTION', 'Announcement', 'No Clinic Transaction', '', '2025-10-15 14:25:24', '2025-10-16 12:00:00', 'archive', '2025-10-15 14:26:02');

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
  `role` varchar(50) NOT NULL DEFAULT 'student',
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

INSERT INTO `student_tbl` (`user_id`, `google_id`, `oauth_provider`, `is_google_user`, `student_id`, `password`, `first_name`, `middle_name`, `last_name`, `extension`, `email`, `gender`, `birthdate`, `age`, `birth_place`, `marital_status`, `address`, `religion`, `additional_info`, `department`, `role`, `year_level`, `profile_picture`, `eperson1_name`, `eperson1_phone`, `eperson1_relationship`, `eperson2_name`, `eperson2_phone`, `eperson2_relationship`, `datetime_recorded`, `academic_year_id`) VALUES
(61, NULL, NULL, 0, 231732, 'kevin1234', 'Kevin Jan', 'Evasco', 'Amatorio', '', 'kevinamatorio@ckcm.edu.ph', 'male', '0000-00-00', 0, '', '', '', '', '', 'Bachelor of Science in Computer science', 'student', '3rd', '', '', 0, '', '', 0, '', '2025-09-16 14:45:03', 1),
(62, NULL, NULL, 0, 227978, 'gera1234', 'Gera Mae', 'Quilo-Quilo', 'Ando', '', 'geraando@ckcm.edu.ph', 'female', '0000-00-00', 0, '', '', '', '', '', 'Bachelor of Science in Computer science', 'student', '3rd', '', '', 0, '', '', 0, '', '2025-09-16 14:45:03', 1),
(64, NULL, NULL, 0, 232546, 'angel1234', 'Angel Mae', 'Nanong', 'Bagaloyos', '', 'angelbagaloyos@ckcm.edu.ph', 'female', '0000-00-00', 0, '', '', '', '', '', 'Bachelor of Science in Computer science', 'student', '3rd', '', '', 0, '', '', 0, '', '2025-09-16 14:45:03', 1),
(76, '105806810355015972237', 'google', 1, 222365, 'jerson1234', 'Jerson', 'Labarejos', 'Catadman', '', 'jersoncatadman@ckcm.edu.ph', 'male', '2003-09-08', 22, '0', 'Single', 'Purok 1 Abaga', 'Roman Catholic', '', 'Bachelor of Science in Computer Science', 'student', '4th', '', 'Daisy', 9664155960, 'Mother', '', 0, '', '2025-10-14 12:38:44', NULL),
(77, '104443584177165678263', 'google', 1, 223456, 'arnila1234', 'Arnila Jane', 'Ramos', 'Cajelo', '', 'arnilacajelo@ckcm.edu.ph', 'female', '2004-03-07', 21, '0', 'Single', 'Purok 2 Simpak,Lala,Lanao Del Norte', 'Roman Catholic', '', 'Bachelor of Science in Computer Science', 'student', '4th', '', 'Rodereza Cajelo', 9855177389, 'Mother', '', 0, '', '2025-10-10 16:25:37', NULL),
(79, '113346082532350798537', 'google', 1, 232627, 'christin', 'Christine Nicole', 'pequiro', 'Suerte', '', 'christinesuerte@ckcm.edu.ph', 'female', '2003-12-13', 21, '0', 'Single', 'Missamis Occidental', 'Roman Catholic', '', 'Bachelor of Science in Computer Science', 'student', '4th', '', 'Herlyn', 9519458829, 'mother', 'Evelyn', 9519458829, 'aunt', '2025-10-10 21:29:33', NULL),
(80, '117873379254263377876', 'google', 1, 224088, 'precy123', 'Precy', 'Reyes', 'Bachiller', '', 'precybachiller@ckcm.edu.ph', 'female', '2003-05-31', 22, '0', 'Single', 'Lala', 'Born Again', '', 'Bachelor of Science in Computer Science', 'student', '4th', '', 'Maria Bachiller', 9755229276, 'Mother', '', 0, '', '2025-10-11 02:47:44', NULL),
(82, '109320364875251834630', 'google', 1, 224912, 'reyma123', 'Reyma Klaire', 'ARNADO', 'Sembrano', 'none', 'reymasembrano@ckcm.edu.ph', 'female', '2003-09-19', 22, '0', 'Single', 'LAPINIG KAPATAGAN LANAO DEL NORTE', 'Roman Catholic', NULL, 'Bachelor of Science in Education Major in Basic Education', 'student', '3rd', '', 'WILMA SEMBRNAO', 9944559026, 'MOTHER', 'JEFFREY SEMBRANO', 9128493227, 'FATHER', '2025-10-10 21:52:34', NULL),
(84, '116763023528414680821', 'google', 1, 2225014214, 'julian123456', 'Julian Marcos', '', 'Duhig', '', 'julianduhig@ckcm.edu.ph', 'male', '1359-06-05', 666, '18', 'Single', '1st Level, Hell', 'Others', 'Forever Skinny', 'Bachelor of Science in Computer Science', 'student', '4th', '', 'Julian Marcos Duhig', 9261054300, 'Self', '', 0, '', '2025-10-13 09:23:24', NULL),
(86, '114061769827470736301', 'google', 1, 228375, 'kc12', 'Kc', 'Villajuan', 'Marcel', '', 'kcmarcel@ckcm.edu.ph', 'female', '2004-05-04', 21, '0', 'Married', 'Ilaya', 'Seventh Day Adventist', '', 'Bachelor of Science in Computer Science', 'student', '4th', '', 'mama', 9061344382, 'mom', '', 0, '', '2025-10-14 07:40:28', NULL),
(87, '116325418638927860453', 'google', 1, 224252, 'jomy1234', 'Jomy Chell', '', 'Capoy', '', 'jomycapoy@ckcm.edu.ph', 'female', '2003-09-30', 22, '0', 'Single', 'Lanipao Lala Lanao del Norte', 'Roman Catholic', '', 'Bachelor of Science in Computer Science', 'student', '4th', '', 'Maria Lazara Capoy', 9677759315, 'Mother', '', 0, '', '2025-10-13 13:20:30', NULL),
(88, '104258123947011657800', 'google', 1, 259721, 'maria12345', 'Maria Roxy Jean', 'Elma', 'Caruana', '', 'mariacaruana@ckcm.edu.ph', 'female', '2006-12-16', 18, '0', 'Single', 'Purok-4 De-asis Kapatagan Lanao Del Norte', 'Roman Catholic', '', 'Bachelor of Science in Computer Science', 'student', '1st', 'google_104258123947011657800_1760410744.jpg', 'Herlani C. Elma', 9750211470, 'Mother', '', 0, '', '2025-10-14 11:03:11', NULL),
(89, '110265368128948906873', 'google', 1, 253767, 'ron123', 'Ron Gabriel', 'Labtan', 'Segovia', '', 'ronsegovia@ckcm.edu.ph', 'male', '2007-01-23', 18, '0', 'Single', 'Purok 16 poblacion kapatagan lanao del norte', 'Roman Catholic', '', 'Bachelor of Science in Computer Science', 'student', '1st', 'google_110265368128948906873_1760411437.jpg', 'Ronald P Segovia', 9093626321, 'Father', '', 0, '', '2025-10-14 11:12:55', NULL),
(90, '108035494797867294904', 'google', 1, 235038, 'francisnel1234567891', 'Francisnel', 'Beatingo', 'Bondaug', '', 'francisnelbondaug@ckcm.edu.ph', 'male', '2005-03-28', 20, '0', 'Single', 'Purok 14 Sapad Lanao del Norte', 'Roman Catholic', '', 'Bachelor of Science in Computer Science', 'student', '3rd', '', 'Rocel', 9168805471, 'Mother', '', 0, '', '2025-10-14 11:13:35', NULL),
(91, '116146652717295196265', 'google', 1, 226980, 'mary1234', 'Mary Joy', '', 'Andrade', '', 'maryandrade@ckcm.edu.ph', 'female', '2002-12-23', 22, '0', 'Single', 'Poblacion, Baroy Lanao del Norte', 'Roman Catholic', '', 'Bachelor of Science in Computer Science', 'student', '4th', '', 'Susana C. Andrade', 9754950656, 'Guardian', '', 0, '', '2025-10-14 11:19:28', NULL),
(92, '106183337775770623857', 'google', 1, 234147, 'honey12345', 'Honey Jane', 'Baga', 'Aplaca', '', 'honeyaplaca@ckcm.edu.ph', 'female', '2004-10-06', 21, '0', 'Single', 'Tubod, pigcarangan lanao del Norte', 'Bible baptist', NULL, 'Bachelor of Science in Social Work', 'student', '3rd', 'google_106183337775770623857_1760426051.jpg', 'Gretchen Aplaca', 9072433779, 'Sister', '', 0, '', '2025-10-14 15:18:33', NULL),
(93, '108397109814326498214', 'google', 1, 228719, 'john1234', 'John Rafael', 'Tabacon', 'Flores', '', 'johnflores@ckcm.edu.ph', 'male', '2004-06-14', 21, '0', 'Single', 'Simpak, Lala, Lanao del Norte', 'Roman Catholic', '', 'Bachelor of Science in Computer Science', 'student', '4th', '', 'Grace Flores', 9855177389, 'Mother', '', 0, '', '2025-10-15 06:20:28', NULL),
(94, '106446143352463317532', 'google', 1, 123456, 'denise123456', 'Denise Brylle', 'Suerto', 'Suerto', 'N/A', 'denisesuerto@ckcm.edu.ph', 'male', '2001-12-04', 23, '0', 'Single', 'Maranding', 'Baptist', 'sdfgsdgfsdfg', 'Bachelor of Science in Computer Science', 'student', '4th', '', 'asdasda', 908594793, 'adssadf', 'asdfasdf', 9345938945, 'sfgsgf', '2025-10-14 23:47:53', NULL);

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
(7, 228719, '80/120', '40', '70', '70', '185', '65', '2025-09-16 15:00:24', 'new'),
(8, 227978, '80/120', '37', '80', '40', '185', '57', '2025-10-10 03:41:11', 'new'),
(9, 234147, '80/120', '37', '60', '60', '185', '50', '2025-10-14 07:25:38', 'new'),
(10, 222365, '80/120', '32', '60', '40', '185', '57', '2025-10-14 12:40:54', 'old'),
(11, 222365, '80/120', '45', '80', '40', '190', '87', '2025-10-14 16:46:54', 'new'),
(12, 123456, '80/120', '37', '60', '40', '160', '57', '2025-10-15 06:18:57', 'new');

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
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_timestamp` (`timestamp`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_action_type` (`action_type`),
  ADD KEY `idx_result` (`result`);

--
-- Indexes for table `bmi_history`
--
ALTER TABLE `bmi_history`
  ADD PRIMARY KEY (`bmi_history_id`),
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
  ADD PRIMARY KEY (`health_status_id`),
  ADD KEY `fk_health_status_student` (`student_id`);

--
-- Indexes for table `incident_report`
--
ALTER TABLE `incident_report`
  ADD PRIMARY KEY (`incident_id`),
  ADD KEY `fk_incident_student` (`student_id`);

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
-- Indexes for table `nurse_tbl`
--
ALTER TABLE `nurse_tbl`
  ADD PRIMARY KEY (`nurse_id`),
  ADD UNIQUE KEY `nurse_username` (`nurse_username`);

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
  ADD PRIMARY KEY (`record_id`),
  ADD KEY `fk_record_student` (`student_id`);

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
  ADD UNIQUE KEY `student_id_unique` (`student_id`),
  ADD UNIQUE KEY `google_id_unique` (`google_id`),
  ADD KEY `academic_year_id` (`academic_year_id`);

--
-- Indexes for table `vital_tbl`
--
ALTER TABLE `vital_tbl`
  ADD PRIMARY KEY (`vital_id`),
  ADD KEY `fk_vital_student` (`student_id`);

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
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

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
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `bmi_history`
--
ALTER TABLE `bmi_history`
  MODIFY `bmi_history_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `course_tbl`
--
ALTER TABLE `course_tbl`
  MODIFY `course_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `health_status_tbl`
--
ALTER TABLE `health_status_tbl`
  MODIFY `health_status_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `incident_report`
--
ALTER TABLE `incident_report`
  MODIFY `incident_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `medicines_tbl`
--
ALTER TABLE `medicines_tbl`
  MODIFY `medicine_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `medicine_requests`
--
ALTER TABLE `medicine_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `nurse_tbl`
--
ALTER TABLE `nurse_tbl`
  MODIFY `nurse_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `record_tbl`
--
ALTER TABLE `record_tbl`
  MODIFY `record_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `reminder_tbl`
--
ALTER TABLE `reminder_tbl`
  MODIFY `reminder_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `student_tbl`
--
ALTER TABLE `student_tbl`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=95;

--
-- AUTO_INCREMENT for table `vital_tbl`
--
ALTER TABLE `vital_tbl`
  MODIFY `vital_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `year_progression_log`
--
ALTER TABLE `year_progression_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `student_tbl`
--
ALTER TABLE `student_tbl`
  ADD CONSTRAINT `fk_student_academic_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_year` (`academic_year_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `vital_tbl`
--
ALTER TABLE `vital_tbl`
  ADD CONSTRAINT `fk_vital_student` FOREIGN KEY (`student_id`) REFERENCES `student_tbl` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `bmi_history`
--
ALTER TABLE `bmi_history`
  ADD CONSTRAINT `fk_bmi_student` FOREIGN KEY (`student_id`) REFERENCES `student_tbl` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `record_tbl`
--
ALTER TABLE `record_tbl`
  ADD CONSTRAINT `fk_record_student` FOREIGN KEY (`student_id`) REFERENCES `student_tbl` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `incident_report`
--
ALTER TABLE `incident_report`
  ADD CONSTRAINT `fk_incident_student` FOREIGN KEY (`student_id`) REFERENCES `student_tbl` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `medicine_requests`
--
ALTER TABLE `medicine_requests`
  ADD CONSTRAINT `fk_medicine_request_student` FOREIGN KEY (`student_id`) REFERENCES `student_tbl` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_medicine_request_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `medicines_tbl` (`medicine_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `health_status_tbl`
--
ALTER TABLE `health_status_tbl`
  ADD CONSTRAINT `fk_health_status_student` FOREIGN KEY (`student_id`) REFERENCES `student_tbl` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `year_progression_log`
--
ALTER TABLE `year_progression_log`
  ADD CONSTRAINT `fk_year_progression_student` FOREIGN KEY (`student_id`) REFERENCES `student_tbl` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_year_progression_academic_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_year` (`academic_year_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `archived_students`
--
ALTER TABLE `archived_students`
  ADD CONSTRAINT `fk_archived_students_academic_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_year` (`academic_year_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `archived_vitals`
--
ALTER TABLE `archived_vitals`
  ADD CONSTRAINT `fk_archived_vitals_academic_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_year` (`academic_year_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `archived_records`
--
ALTER TABLE `archived_records`
  ADD CONSTRAINT `fk_archived_records_academic_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_year` (`academic_year_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `archived_incidents`
--
ALTER TABLE `archived_incidents`
  ADD CONSTRAINT `fk_archived_incidents_academic_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_year` (`academic_year_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `archived_medicine_requests`
--
ALTER TABLE `archived_medicine_requests`
  ADD CONSTRAINT `fk_archived_medicine_requests_academic_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_year` (`academic_year_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `archived_health_status`
--
ALTER TABLE `archived_health_status`
  ADD CONSTRAINT `fk_archived_health_status_academic_year` FOREIGN KEY (`academic_year_id`) REFERENCES `academic_year` (`academic_year_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
