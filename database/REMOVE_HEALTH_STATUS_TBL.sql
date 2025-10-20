-- ============================================================
-- REMOVE health_status_tbl FROM SYSTEM
-- ============================================================
-- This script removes the health_status_tbl table which is no longer used
-- The BMI status cards use bmi_history and vital_tbl instead
-- Created: 2025-01-19
-- ============================================================

-- Step 1: Drop foreign key constraint
ALTER TABLE `health_status_tbl` DROP FOREIGN KEY IF EXISTS `fk_health_status_student`;

-- Step 2: Drop the table
DROP TABLE IF EXISTS `health_status_tbl`;

-- Step 3: Drop archived health status table (if exists)
DROP TABLE IF EXISTS `archived_health_status`;

-- ============================================================
-- VERIFICATION
-- ============================================================
-- Check if table was successfully removed
SELECT 
    CASE 
        WHEN COUNT(*) = 0 THEN 'SUCCESS: health_status_tbl removed'
        ELSE 'ERROR: health_status_tbl still exists'
    END AS status
FROM information_schema.tables 
WHERE table_schema = DATABASE() 
AND table_name = 'health_status_tbl';

-- ============================================================
-- NOTES
-- ============================================================
-- This table was used for tracking general health status (Sick/Healthy)
-- but was never displayed in any UI
-- BMI status tracking is handled by bmi_history and vital_tbl tables
-- ============================================================
