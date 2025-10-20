-- Create audit_logs table for tracking system activities
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `timestamp` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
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
  `details` text DEFAULT NULL,
  PRIMARY KEY (`log_id`),
  KEY `idx_timestamp` (`timestamp`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action_type` (`action_type`),
  KEY `idx_result` (`result`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert sample audit log entries
INSERT INTO `audit_logs` (`timestamp`, `user_id`, `user_name`, `user_type`, `action`, `action_type`, `target`, `target_id`, `result`, `ip_address`) VALUES
(NOW() - INTERVAL 10 MINUTE, '2021-001', 'Scarlet Maimbduque', 'nurse', 'Recorded Clinic Visit', 'create', 'Student: 2021-001', '2021-001', 'success', '127.0.0.1'),
(NOW() - INTERVAL 9 MINUTE, '2021-001', 'Scarlet Maimbduque', 'nurse', 'Updated Medicine Stock', 'update', 'Medicine: Paracetamol', 'MED-001', 'success', '127.0.0.1'),
(NOW() - INTERVAL 8 MINUTE, '2021-001', 'Scarlet Maimbduque', 'nurse', 'Created Incident Report', 'create', 'Student: 2021-045', '2021-045', 'success', '127.0.0.1'),
(NOW() - INTERVAL 7 MINUTE, 'admin', 'System Administrator', 'admin', 'Viewed Analytics', 'view', 'Analytics Dashboard', NULL, 'success', '127.0.0.1'),
(NOW() - INTERVAL 6 MINUTE, '2021-001', 'Scarlet Maimbduque', 'nurse', 'Added New Student', 'create', 'Student: 2025-123', '2025-123', 'success', '127.0.0.1'),
(NOW() - INTERVAL 5 MINUTE, 'admin', 'System Administrator', 'admin', 'Exported Data', 'export', 'Student Data (CSV)', NULL, 'success', '127.0.0.1'),
(NOW() - INTERVAL 4 MINUTE, '2021-001', 'Scarlet Maimbduque', 'nurse', 'Updated Student Info', 'update', 'Student: 2021-089', '2021-089', 'success', '127.0.0.1'),
(NOW() - INTERVAL 3 MINUTE, '2021-001', 'Scarlet Maimbduque', 'nurse', 'Processed Medicine Request', 'update', 'Request ID: 456', 'REQ-456', 'success', '127.0.0.1');
