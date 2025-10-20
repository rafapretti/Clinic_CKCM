-- ============================================================================
-- COMPLETE DATABASE UPDATE FOR CKCM CLINIC SYSTEM
-- ============================================================================
-- Run this entire file in phpMyAdmin to update your database
-- Last Updated: 2025-10-12
-- ============================================================================

-- ============================================================================
-- STEP 1: Add Email Column to admin_tbl
-- ============================================================================
-- Purpose: Allow nurse to store their email address in settings
-- File Reference: add_email_to_admin.sql

ALTER TABLE `admin_tbl` 
ADD COLUMN IF NOT EXISTS `email` VARCHAR(150) NULL AFTER `admin_position`;

-- ============================================================================
-- STEP 2: Add Role Column to admin_tbl
-- ============================================================================
-- Purpose: Distinguish between 'admin' (system oversight) and 'nurse' (clinical staff)
-- File Reference: create_admin_account.sql

ALTER TABLE `admin_tbl` 
ADD COLUMN IF NOT EXISTS `role` ENUM('admin', 'nurse') DEFAULT 'nurse' AFTER `email`;

-- ============================================================================
-- STEP 3: Create Nurse Account
-- ============================================================================
-- Purpose: Create school nurse account
-- Login Credentials:
--   Username: admin_nurse
--   Password: admin
--   Role: nurse

INSERT INTO `admin_tbl` 
(`admin_username`, `admin_password`, `first_name`, `middle_name`, `last_name`, `admin_position`, `admin_pic`, `email`, `role`) 
VALUES 
('admin_nurse', 'admin', 'Scarlet', 'middle name', 'Marinduque', 'School Nurse', 'nurse.png', NULL, 'nurse')
ON DUPLICATE KEY UPDATE 
`role` = 'nurse';

-- ============================================================================
-- STEP 4: Create Admin Account
-- ============================================================================
-- Purpose: Create system administrator account with username 'admin'
-- Login Credentials:
--   Username: admin
--   Password: admin123 (CHANGE THIS AFTER FIRST LOGIN!)
--   Role: admin

INSERT INTO `admin_tbl` 
(`admin_username`, `admin_password`, `first_name`, `middle_name`, `last_name`, `admin_position`, `admin_pic`, `email`, `role`) 
VALUES 
('admin', 'admin123', 'System', '', 'Administrator', 'School Administrator', 'admin.png', 'admin@ckcm.edu', 'admin')
ON DUPLICATE KEY UPDATE 
`admin_password` = 'admin123',
`role` = 'admin';

-- ============================================================================
-- VERIFICATION QUERIES (Optional - Run these to check if updates worked)
-- ============================================================================

-- Check if email column exists
-- SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
-- WHERE TABLE_NAME = 'admin_tbl' AND COLUMN_NAME = 'email';

-- Check if role column exists
-- SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
-- WHERE TABLE_NAME = 'admin_tbl' AND COLUMN_NAME = 'role';

-- View all accounts with their roles
-- SELECT admin_id, admin_username, first_name, last_name, admin_position, email, role 
-- FROM admin_tbl;

-- ============================================================================
-- SUMMARY OF CHANGES
-- ============================================================================
-- 1. Added 'email' column (VARCHAR 150) to admin_tbl
-- 2. Added 'role' column (ENUM: 'admin', 'nurse') to admin_tbl
-- 3. Created nurse account (admin_nurse) with role='nurse'
-- 4. Created admin account (admin) with role='admin'
--
-- RESULT:
-- - Two accounts created: nurse and admin
-- - Nurse can now add email in nurse_settings.php
-- - System can distinguish between admin and nurse roles
-- - Login process redirects based on role:
--   * role='nurse' → /nurse/dashboard.php
--   * role='admin' → /admin/dashboard.php
-- ============================================================================

-- ============================================================================
-- POST-INSTALLATION CHECKLIST
-- ============================================================================
-- [ ] Run this SQL file in phpMyAdmin
-- [ ] Verify both accounts exist: SELECT * FROM admin_tbl;
-- [ ] Test nurse login: admin_nurse / admin
-- [ ] Test admin login: admin / admin123
-- [ ] Change admin password immediately!
-- [ ] Update nurse email in nurse_settings.php
-- ============================================================================
