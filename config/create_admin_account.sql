-- Create a separate admin account for system administration
-- This admin will have oversight capabilities, separate from the nurse account

-- First, add a 'role' column to distinguish admin from nurse
ALTER TABLE `admin_tbl` 
ADD COLUMN `role` ENUM('admin', 'nurse') DEFAULT 'nurse' AFTER `email`;

-- Update the existing nurse account to have role='nurse'
UPDATE `admin_tbl` 
SET `role` = 'nurse' 
WHERE `admin_username` = 'admin_nurse';

-- Insert new admin account with username 'admin'
INSERT INTO `admin_tbl` 
(`admin_username`, `admin_password`, `first_name`, `middle_name`, `last_name`, `admin_position`, `admin_pic`, `email`, `role`) 
VALUES 
('admin', 'admin123', 'System', '', 'Administrator', 'School Administrator', 'admin.png', 'admin@ckcm.edu', 'admin');

-- Note: 
-- Username: admin
-- Password: admin123 (change this after first login!)
-- Role: admin (for system oversight)
-- The nurse account remains as: admin_nurse / admin / nurse role
