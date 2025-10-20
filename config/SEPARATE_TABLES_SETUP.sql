-- ============================================================================
-- SEPARATE TABLES SETUP FOR CKCM CLINIC SYSTEM
-- ============================================================================
-- This creates SEPARATE tables for Admin and Nurse accounts
-- Run this entire file in phpMyAdmin to set up your database
-- Last Updated: 2025-10-12
-- ============================================================================

-- ============================================================================
-- STEP 1: Update admin_tbl (For System Administrators)
-- ============================================================================
-- Add email column if it doesn't exist
ALTER TABLE `admin_tbl` 
ADD COLUMN IF NOT EXISTS `email` VARCHAR(150) NULL AFTER `admin_position`;

-- Add additional tracking columns
ALTER TABLE `admin_tbl` 
ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) DEFAULT 1 AFTER `admin_pic`,
ADD COLUMN IF NOT EXISTS `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP AFTER `is_active`,
ADD COLUMN IF NOT EXISTS `last_login` DATETIME NULL AFTER `created_at`;

-- ============================================================================
-- STEP 2: Create nurse_tbl (For School Nurses)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `nurse_tbl` (
  `nurse_id` INT(11) NOT NULL AUTO_INCREMENT,
  `nurse_username` VARCHAR(100) NOT NULL,
  `nurse_password` VARCHAR(255) NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `middle_name` VARCHAR(100) NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NULL,
  `phone` VARCHAR(20) NULL,
  `nurse_position` VARCHAR(100) DEFAULT 'School Nurse',
  `nurse_pic` VARCHAR(255) DEFAULT 'nurse.png',
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `last_login` DATETIME NULL,
  PRIMARY KEY (`nurse_id`),
  UNIQUE KEY `nurse_username` (`nurse_username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================================
-- STEP 3: Create Nurse Account
-- ============================================================================
-- Insert school nurse account
INSERT INTO `nurse_tbl` 
(`nurse_username`, `nurse_password`, `first_name`, `middle_name`, `last_name`, `email`, `phone`, `nurse_position`, `nurse_pic`, `is_active`) 
VALUES 
('admin_nurse', 'admin', 'Scarlet', 'middle name', 'Marinduque', NULL, NULL, 'School Nurse', 'nurse.png', 1)
ON DUPLICATE KEY UPDATE 
`nurse_password` = 'admin',
`is_active` = 1;

-- ============================================================================
-- STEP 4: Create Admin Account
-- ============================================================================
-- Insert system administrator account
INSERT INTO `admin_tbl` 
(`admin_username`, `admin_password`, `first_name`, `middle_name`, `last_name`, `admin_position`, `admin_pic`, `email`, `is_active`) 
VALUES 
('admin', 'admin123', 'System', '', 'Administrator', 'School Administrator', 'admin.png', 'admin@ckcm.edu', 1)
ON DUPLICATE KEY UPDATE 
`admin_password` = 'admin123',
`is_active` = 1;

-- ============================================================================
-- VERIFICATION QUERIES (Optional - Uncomment to run)
-- ============================================================================

-- Check nurse_tbl structure
-- DESCRIBE nurse_tbl;

-- Check admin_tbl structure
-- DESCRIBE admin_tbl;

-- View all nurse accounts
-- SELECT nurse_id, nurse_username, first_name, last_name, email, nurse_position, is_active 
-- FROM nurse_tbl;

-- View all admin accounts
-- SELECT admin_id, admin_username, first_name, last_name, email, admin_position, is_active 
-- FROM admin_tbl;

-- ============================================================================
-- SUMMARY OF CHANGES
-- ============================================================================
-- 1. Updated admin_tbl with email, is_active, created_at, last_login columns
-- 2. Created nurse_tbl with complete structure
-- 3. Created nurse account in nurse_tbl (username: admin_nurse)
-- 4. Created admin account in admin_tbl (username: admin)
--
-- RESULT:
-- - admin_tbl: Contains system administrators
-- - nurse_tbl: Contains school nurses
-- - Clear separation between admin and nurse roles
-- - Each table has its own structure and fields
-- ============================================================================

-- ============================================================================
-- ACCOUNTS CREATED
-- ============================================================================
-- NURSE ACCOUNT (nurse_tbl):
--   Username: admin_nurse
--   Password: admin
--   Table: nurse_tbl
--   Dashboard: /nurse/dashboard.php
--
-- ADMIN ACCOUNT (admin_tbl):
--   Username: admin
--   Password: admin123 (CHANGE THIS!)
--   Table: admin_tbl
--   Dashboard: /admin/dashboard.php
-- ============================================================================

-- ============================================================================
-- POST-INSTALLATION CHECKLIST
-- ============================================================================
-- [ ] Run this SQL file in phpMyAdmin
-- [ ] Verify nurse_tbl was created: SHOW TABLES LIKE 'nurse_tbl';
-- [ ] Verify nurse account exists: SELECT * FROM nurse_tbl;
-- [ ] Verify admin account exists: SELECT * FROM admin_tbl;
-- [ ] Test nurse login: admin_nurse / admin
-- [ ] Test admin login: admin / admin123
-- [ ] Change admin password immediately!
-- [ ] Update nurse email in nurse_settings.php
-- ============================================================================
