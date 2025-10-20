-- =====================================================
-- DATABASE MIGRATION: student_tbl to user_tbl
-- This script migrates the system from student-only to multi-role users
-- IMPORTANT: BACKUP YOUR DATABASE BEFORE RUNNING THIS!
-- =====================================================

-- Step 1: Add 'role' column to student_tbl (before renaming)
ALTER TABLE `student_tbl` 
ADD COLUMN `role` VARCHAR(50) NOT NULL DEFAULT 'student' 
AFTER `department`;

-- Step 2: Set all existing records to 'student' role
UPDATE `student_tbl` SET `role` = 'student';

-- Step 3: Rename student_tbl to user_tbl
RENAME TABLE `student_tbl` TO `user_tbl`;

-- Step 4: Rename student_id column to user_id in user_tbl
ALTER TABLE `user_tbl` 
CHANGE COLUMN `student_id` `user_id` VARCHAR(255) NOT NULL;

-- Step 5: Update foreign key columns in related tables
-- vital_tbl
ALTER TABLE `vital_tbl` 
CHANGE COLUMN `student_id` `user_id` VARCHAR(255) NOT NULL;

-- record_tbl
ALTER TABLE `record_tbl` 
CHANGE COLUMN `student_id` `user_id` VARCHAR(255) NOT NULL;

-- bmi_history
ALTER TABLE `bmi_history` 
CHANGE COLUMN `student_id` `user_id` VARCHAR(255) NOT NULL;

-- Step 6: Update any other tables that reference student_id
-- (Add more ALTER TABLE statements here if you have other tables)

-- =====================================================
-- VERIFICATION QUERIES (Run these after migration)
-- =====================================================
-- Check user_tbl structure
-- DESCRIBE user_tbl;

-- Check all users and their roles
-- SELECT user_id, first_name, last_name, role FROM user_tbl;

-- Check vital_tbl structure
-- DESCRIBE vital_tbl;

-- Check record_tbl structure
-- DESCRIBE record_tbl;

-- Check bmi_history structure
-- DESCRIBE bmi_history;

-- =====================================================
-- ROLLBACK SCRIPT (In case you need to undo)
-- =====================================================
/*
-- Rollback Step 1: Rename back to student_tbl
RENAME TABLE `user_tbl` TO `student_tbl`;

-- Rollback Step 2: Rename user_id back to student_id in student_tbl
ALTER TABLE `student_tbl` 
CHANGE COLUMN `user_id` `student_id` VARCHAR(255) NOT NULL;

-- Rollback Step 3: Rename user_id back to student_id in related tables
ALTER TABLE `vital_tbl` 
CHANGE COLUMN `user_id` `student_id` VARCHAR(255) NOT NULL;

ALTER TABLE `record_tbl` 
CHANGE COLUMN `user_id` `student_id` VARCHAR(255) NOT NULL;

ALTER TABLE `bmi_history` 
CHANGE COLUMN `user_id` `student_id` VARCHAR(255) NOT NULL;

-- Rollback Step 4: Remove role column
ALTER TABLE `student_tbl` DROP COLUMN `role`;
*/
