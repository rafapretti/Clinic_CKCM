-- ============================================================
-- DATA CLEANUP: FIND AND FIX ORPHANED RECORDS (DEPLOYMENT VERSION)
-- Run this BEFORE adding foreign keys to identify data issues
-- ============================================================

-- NOTE: Remove the USE statement below if running in phpMyAdmin
-- (phpMyAdmin automatically selects the database)

-- USE `u379975420_ckcmclinic_db`;  -- Uncomment and update with your actual database name

-- ============================================================
-- STEP 1: IDENTIFY ORPHANED RECORDS
-- ============================================================

-- Check for students with invalid academic_year_id
SELECT 'Students with invalid academic_year_id:' AS check_type;
SELECT s.user_id, s.student_id, s.first_name, s.last_name, s.academic_year_id
FROM student_tbl s
LEFT JOIN academic_year ay ON s.academic_year_id = ay.academic_year_id
WHERE s.academic_year_id IS NOT NULL 
  AND ay.academic_year_id IS NULL;

-- Check for vital records with invalid student_id
SELECT 'Vital records with invalid student_id:' AS check_type;
SELECT v.vital_id, v.student_id
FROM vital_tbl v
LEFT JOIN student_tbl s ON v.student_id = s.student_id
WHERE s.student_id IS NULL;

-- Check for BMI history with invalid student_id
SELECT 'BMI history with invalid student_id:' AS check_type;
SELECT b.bmi_history_id, b.student_id
FROM bmi_history b
LEFT JOIN student_tbl s ON b.student_id = s.student_id
WHERE s.student_id IS NULL;

-- Check for clinic records with invalid student_id
SELECT 'Clinic records with invalid student_id:' AS check_type;
SELECT r.record_id, r.student_id, r.student_name
FROM record_tbl r
LEFT JOIN student_tbl s ON r.student_id = s.student_id
WHERE s.student_id IS NULL;

-- Check for incident reports with invalid student_id
SELECT 'Incident reports with invalid student_id:' AS check_type;
SELECT i.incident_id, i.student_id
FROM incident_report i
LEFT JOIN student_tbl s ON i.student_id = s.student_id
WHERE s.student_id IS NULL;

-- Check for medicine requests with invalid student_id
SELECT 'Medicine requests with invalid student_id:' AS check_type;
SELECT mr.request_id, mr.student_id, mr.medicine_id
FROM medicine_requests mr
LEFT JOIN student_tbl s ON mr.student_id = s.student_id
WHERE s.student_id IS NULL;

-- Check for medicine requests with invalid medicine_id
SELECT 'Medicine requests with invalid medicine_id:' AS check_type;
SELECT mr.request_id, mr.student_id, mr.medicine_id
FROM medicine_requests mr
LEFT JOIN medicines_tbl m ON mr.medicine_id = m.medicine_id
WHERE m.medicine_id IS NULL;

-- Check for health status with invalid student_id
SELECT 'Health status with invalid student_id:' AS check_type;
SELECT hs.health_status_id, hs.student_id
FROM health_status_tbl hs
LEFT JOIN student_tbl s ON hs.student_id = s.student_id
WHERE s.student_id IS NULL;

-- Check for year progression log with invalid student_id
SELECT 'Year progression log with invalid student_id:' AS check_type;
SELECT yp.log_id, yp.student_id, yp.academic_year_id
FROM year_progression_log yp
LEFT JOIN student_tbl s ON yp.student_id = s.student_id
WHERE s.student_id IS NULL;

-- Check for year progression log with invalid academic_year_id
SELECT 'Year progression log with invalid academic_year_id:' AS check_type;
SELECT yp.log_id, yp.student_id, yp.academic_year_id
FROM year_progression_log yp
LEFT JOIN academic_year ay ON yp.academic_year_id = ay.academic_year_id
WHERE ay.academic_year_id IS NULL;

-- ============================================================
-- STEP 2: FIX ORPHANED RECORDS (OPTIONAL)
-- ============================================================

-- Option 1: Set NULL for students with invalid academic_year_id
-- UPDATE student_tbl s
-- LEFT JOIN academic_year ay ON s.academic_year_id = ay.academic_year_id
-- SET s.academic_year_id = NULL
-- WHERE s.academic_year_id IS NOT NULL 
--   AND ay.academic_year_id IS NULL;

-- Option 2: Delete orphaned vital records
-- DELETE v FROM vital_tbl v
-- LEFT JOIN student_tbl s ON v.student_id = s.student_id
-- WHERE s.student_id IS NULL;

-- Option 3: Delete orphaned BMI history
-- DELETE b FROM bmi_history b
-- LEFT JOIN student_tbl s ON b.student_id = s.student_id
-- WHERE s.student_id IS NULL;

-- Option 4: Delete orphaned clinic records
-- DELETE r FROM record_tbl r
-- LEFT JOIN student_tbl s ON r.student_id = s.student_id
-- WHERE s.student_id IS NULL;

-- Option 5: Delete orphaned incident reports
-- DELETE i FROM incident_report i
-- LEFT JOIN student_tbl s ON i.student_id = s.student_id
-- WHERE s.student_id IS NULL;

-- Option 6: Delete orphaned medicine requests
-- DELETE mr FROM medicine_requests mr
-- LEFT JOIN student_tbl s ON mr.student_id = s.student_id
-- WHERE s.student_id IS NULL;

-- Option 7: Delete orphaned health status
-- DELETE hs FROM health_status_tbl hs
-- LEFT JOIN student_tbl s ON hs.student_id = s.student_id
-- WHERE s.student_id IS NULL;

-- Option 8: Delete orphaned year progression log
-- DELETE yp FROM year_progression_log yp
-- LEFT JOIN student_tbl s ON yp.student_id = s.student_id
-- WHERE s.student_id IS NULL;

-- ============================================================
-- STEP 3: VERIFY DATA INTEGRITY
-- ============================================================

SELECT 'Data integrity check complete!' AS status;
SELECT 'Review the results above and uncomment cleanup queries as needed.' AS note;
