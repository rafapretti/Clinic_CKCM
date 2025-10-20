-- =====================================================
-- ROLLBACK: Revert user_tbl back to student_tbl
-- This will restore the original student-only system
-- =====================================================

-- Step 1: Rename user_tbl back to student_tbl
RENAME TABLE `user_tbl` TO `student_tbl`;

-- Step 2: Rename user_id back to student_id in student_tbl
ALTER TABLE `student_tbl` 
CHANGE COLUMN `user_id` `student_id` VARCHAR(255) NOT NULL;

-- Step 3: Rename user_id back to student_id in vital_tbl
ALTER TABLE `vital_tbl` 
CHANGE COLUMN `user_id` `student_id` VARCHAR(255) NOT NULL;

-- Step 4: Rename user_id back to student_id in record_tbl
ALTER TABLE `record_tbl` 
CHANGE COLUMN `user_id` `student_id` VARCHAR(255) NOT NULL;

-- Step 5: Rename user_id back to student_id in bmi_history
ALTER TABLE `bmi_history` 
CHANGE COLUMN `user_id` `student_id` VARCHAR(255) NOT NULL;

-- Step 6: Remove role column from student_tbl
ALTER TABLE `student_tbl` DROP COLUMN `role`;

-- =====================================================
-- DONE! Database reverted to original student_tbl
-- =====================================================
