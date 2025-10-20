-- Google OAuth Migration for student_tbl
-- Run this SQL to add Google OAuth support to the student table

-- Add Google OAuth columns to student_tbl
ALTER TABLE `student_tbl` 
ADD COLUMN `google_id` VARCHAR(255) NULL DEFAULT NULL AFTER `user_id`,
ADD COLUMN `oauth_provider` VARCHAR(50) NULL DEFAULT NULL AFTER `google_id`,
ADD COLUMN `is_google_user` TINYINT(1) DEFAULT 0 AFTER `oauth_provider`,
ADD UNIQUE KEY `google_id_unique` (`google_id`);

-- Make password field nullable for Google users (they don't need a password)
ALTER TABLE `student_tbl` 
MODIFY COLUMN `password` TEXT NULL;

-- Make some fields nullable for initial Google registration (can be filled later)
ALTER TABLE `student_tbl` 
MODIFY COLUMN `middle_name` VARCHAR(255) NULL,
MODIFY COLUMN `extension` TEXT NULL,
MODIFY COLUMN `birth_place` TEXT NULL,
MODIFY COLUMN `marital_status` TEXT NULL,
MODIFY COLUMN `religion` TEXT NULL,
MODIFY COLUMN `additional_info` TEXT NULL,
MODIFY COLUMN `profile_picture` TEXT NULL,
MODIFY COLUMN `eperson1_name` TEXT NULL,
MODIFY COLUMN `eperson1_phone` BIGINT(20) NULL,
MODIFY COLUMN `eperson1_relationship` TEXT NULL,
MODIFY COLUMN `eperson2_name` TEXT NULL,
MODIFY COLUMN `eperson2_phone` BIGINT(20) NULL,
MODIFY COLUMN `eperson2_relationship` TEXT NULL;

-- Note: After running this migration, Google users will be able to register with minimal info
-- They can complete their profile later through the student dashboard
