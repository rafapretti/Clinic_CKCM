-- ============================================================
-- CLEANUP ORPHANED RECORDS - IMMEDIATE ACTION
-- This script deletes the orphaned records found in your database
-- Run this BEFORE adding foreign keys
-- ============================================================

-- ============================================================
-- DELETE ORPHANED HEALTH STATUS RECORDS
-- ============================================================

-- Delete health_status records for student_id 228224 (doesn't exist)
DELETE FROM health_status_tbl 
WHERE student_id = 228224;

-- Verify deletion
SELECT 'Orphaned health_status records deleted' AS status;
SELECT COUNT(*) AS remaining_orphaned_health_status
FROM health_status_tbl hs
LEFT JOIN student_tbl s ON hs.student_id = s.student_id
WHERE s.student_id IS NULL;

-- ============================================================
-- DELETE ORPHANED MEDICINE REQUEST RECORDS
-- ============================================================

-- Delete medicine requests for non-existent students
DELETE FROM medicine_requests 
WHERE student_id IN (233434, 238245, 2147483647);

-- Verify deletion
SELECT 'Orphaned medicine_requests deleted' AS status;
SELECT COUNT(*) AS remaining_orphaned_medicine_requests
FROM medicine_requests mr
LEFT JOIN student_tbl s ON mr.student_id = s.student_id
WHERE s.student_id IS NULL;

-- ============================================================
-- FINAL VERIFICATION
-- ============================================================

-- Check if any orphaned records remain
SELECT 'Final verification - checking all tables' AS status;

-- Check health_status_tbl
SELECT 'Health Status Check:' AS check_type, COUNT(*) AS orphaned_count
FROM health_status_tbl hs
LEFT JOIN student_tbl s ON hs.student_id = s.student_id
WHERE s.student_id IS NULL;

-- Check medicine_requests
SELECT 'Medicine Requests Check:' AS check_type, COUNT(*) AS orphaned_count
FROM medicine_requests mr
LEFT JOIN student_tbl s ON mr.student_id = s.student_id
WHERE s.student_id IS NULL;

-- ============================================================
-- SUCCESS MESSAGE
-- ============================================================

SELECT 'Cleanup complete! All orphaned records removed.' AS status;
SELECT 'You can now proceed to add foreign keys.' AS next_step;
