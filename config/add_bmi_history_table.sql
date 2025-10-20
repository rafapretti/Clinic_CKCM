-- SQL script to add the missing bmi_history table
-- Run this on your deployed database

-- Create bmi_history table
CREATE TABLE IF NOT EXISTS `bmi_history` (
  `bmi_history_id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` varchar(255) NOT NULL,
  `bmi` decimal(5,2) NOT NULL,
  `bmi_status` varchar(50) NOT NULL,
  `date_recorded` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`bmi_history_id`),
  KEY `student_id` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
