-- Add rejection_reason column to medicine_requests table
ALTER TABLE medicine_requests 
ADD COLUMN IF NOT EXISTS rejection_reason TEXT NULL AFTER status;

-- Add notification columns for students
ALTER TABLE medicine_requests 
ADD COLUMN IF NOT EXISTS notification_sent TINYINT(1) DEFAULT 0 AFTER rejection_reason,
ADD COLUMN IF NOT EXISTS notification_read TINYINT(1) DEFAULT 0 AFTER notification_sent;
