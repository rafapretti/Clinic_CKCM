-- =====================================================
-- CRITICAL: RUN THIS SQL FIRST!
-- This adds the 'role' column and labels existing users
-- =====================================================

-- Step 1: Add 'role' column to user_tbl (if it doesn't exist)
ALTER TABLE `user_tbl` 
ADD COLUMN IF NOT EXISTS `role` VARCHAR(50) NOT NULL DEFAULT 'student' 
AFTER `department`;

-- Step 2: Set all existing records to 'student' role
UPDATE `user_tbl` SET `role` = 'student' WHERE `role` IS NULL OR `role` = '';

-- =====================================================
-- DONE! Your database is now ready.
-- Refresh the monitoring.php page and it should work!
-- =====================================================
