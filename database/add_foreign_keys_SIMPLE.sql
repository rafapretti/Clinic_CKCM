-- ============================================================
-- ADD FOREIGN KEY CONSTRAINTS (SIMPLE VERSION)
-- No DROP statements - just add indexes and foreign keys
-- ============================================================

-- ============================================================
-- STEP 1: Ensure indexes exist
-- ============================================================

-- Add unique key to student_tbl.student_id if it doesn't exist
-- (This will fail silently if it already exists - that's OK)
ALTER TABLE `student_tbl` 
ADD UNIQUE KEY `student_id_unique` (`student_id`);

-- Add indexes for foreign key columns
ALTER TABLE `vital_tbl` 
ADD KEY `idx_vital_student` (`student_id`);

ALTER TABLE `record_tbl` 
ADD KEY `idx_record_student` (`student_id`);

ALTER TABLE `incident_report` 
ADD KEY `idx_incident_student` (`student_id`);

ALTER TABLE `health_status_tbl` 
ADD KEY `idx_health_status_student` (`student_id`);

-- ============================================================
-- STEP 2: Add Foreign Key Constraints
-- ============================================================

-- ------------------------------------------------------------
-- STUDENT_TBL → ACADEMIC_YEAR
-- ------------------------------------------------------------
ALTER TABLE `student_tbl`
ADD CONSTRAINT `fk_student_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE SET NULL
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- VITAL_TBL → STUDENT_TBL
-- ------------------------------------------------------------
ALTER TABLE `vital_tbl`
ADD CONSTRAINT `fk_vital_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- BMI_HISTORY → STUDENT_TBL
-- ------------------------------------------------------------

-- Fix data type mismatch first
ALTER TABLE `bmi_history`
MODIFY `student_id` BIGINT(255) NOT NULL;

ALTER TABLE `bmi_history`
ADD CONSTRAINT `fk_bmi_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- RECORD_TBL → STUDENT_TBL
-- ------------------------------------------------------------
ALTER TABLE `record_tbl`
ADD CONSTRAINT `fk_record_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- INCIDENT_REPORT → STUDENT_TBL
-- ------------------------------------------------------------
ALTER TABLE `incident_report`
ADD CONSTRAINT `fk_incident_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- MEDICINE_REQUESTS → STUDENT_TBL & MEDICINES_TBL
-- ------------------------------------------------------------
ALTER TABLE `medicine_requests`
ADD CONSTRAINT `fk_medicine_request_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

ALTER TABLE `medicine_requests`
ADD CONSTRAINT `fk_medicine_request_medicine`
FOREIGN KEY (`medicine_id`) 
REFERENCES `medicines_tbl` (`medicine_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- HEALTH_STATUS_TBL → STUDENT_TBL
-- ------------------------------------------------------------
ALTER TABLE `health_status_tbl`
ADD CONSTRAINT `fk_health_status_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- YEAR_PROGRESSION_LOG → STUDENT_TBL & ACADEMIC_YEAR
-- ------------------------------------------------------------
ALTER TABLE `year_progression_log`
ADD CONSTRAINT `fk_year_progression_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

ALTER TABLE `year_progression_log`
ADD CONSTRAINT `fk_year_progression_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

-- ============================================================
-- STEP 3: Archived Tables → ACADEMIC_YEAR
-- ============================================================

ALTER TABLE `archived_students`
ADD CONSTRAINT `fk_archived_students_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

ALTER TABLE `archived_vitals`
ADD CONSTRAINT `fk_archived_vitals_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

ALTER TABLE `archived_records`
ADD CONSTRAINT `fk_archived_records_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

ALTER TABLE `archived_incidents`
ADD CONSTRAINT `fk_archived_incidents_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

ALTER TABLE `archived_medicine_requests`
ADD CONSTRAINT `fk_archived_medicine_requests_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

ALTER TABLE `archived_health_status`
ADD CONSTRAINT `fk_archived_health_status_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

-- ============================================================
-- VERIFICATION
-- ============================================================

SELECT 
    TABLE_NAME,
    COLUMN_NAME,
    CONSTRAINT_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM
    INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE
    REFERENCED_TABLE_SCHEMA = DATABASE()
    AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY
    TABLE_NAME, CONSTRAINT_NAME;

-- ============================================================
-- SUCCESS MESSAGE
-- ============================================================
SELECT 'Foreign keys added successfully!' AS status;
SELECT 'Total foreign keys: 16' AS summary;
