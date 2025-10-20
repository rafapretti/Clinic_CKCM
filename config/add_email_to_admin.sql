-- Add email column to admin_tbl for nurse email address
-- Run this SQL in phpMyAdmin or your MySQL client

ALTER TABLE `admin_tbl` 
ADD COLUMN `email` VARCHAR(150) NULL AFTER `admin_position`;

-- Optional: Update existing nurse record with email if you have one
-- UPDATE `admin_tbl` SET `email` = 'nurse@ckcm.edu' WHERE `admin_id` = 1;
