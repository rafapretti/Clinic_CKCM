-- ============================================================
-- ADD FOREIGN KEY CONSTRAINTS (CLEAN VERSION)
-- This version removes existing constraints first
-- ============================================================

-- ============================================================
-- STEP 0: Remove existing foreign key constraints (if any)
-- ============================================================

-- Drop existing foreign keys (ignore errors if they don't exist)
ALTER TABLE `student_tbl` DROP FOREIGN KEY `fk_student_academic_year`;
ALTER TABLE `vital_tbl` DROP FOREIGN KEY `fk_vital_student`;
ALTER TABLE `bmi_history` DROP FOREIGN KEY `fk_bmi_student`;
ALTER TABLE `record_tbl` DROP FOREIGN KEY `fk_record_student`;
ALTER TABLE `incident_report` DROP FOREIGN KEY `fk_incident_student`;
ALTER TABLE `medicine_requests` DROP FOREIGN KEY `fk_medicine_request_student`;
ALTER TABLE `medicine_requests` DROP FOREIGN KEY `fk_medicine_request_medicine`;
ALTER TABLE `health_status_tbl` DROP FOREIGN KEY `fk_health_status_student`;
ALTER TABLE `year_progression_log` DROP FOREIGN KEY `fk_year_progression_student`;
ALTER TABLE `year_progression_log` DROP FOREIGN KEY `fk_year_progression_academic_year`;
ALTER TABLE `archived_students` DROP FOREIGN KEY `fk_archived_students_academic_year`;
ALTER TABLE `archived_vitals` DROP FOREIGN KEY `fk_archived_vitals_academic_year`;
ALTER TABLE `archived_records` DROP FOREIGN KEY `fk_archived_records_academic_year`;
ALTER TABLE `archived_incidents` DROP FOREIGN KEY `fk_archived_incidents_academic_year`;
ALTER TABLE `archived_medicine_requests` DROP FOREIGN KEY `fk_archived_medicine_requests_academic_year`;
ALTER TABLE `archived_health_status` DROP FOREIGN KEY `fk_archived_health_status_academic_year`;

-- ============================================================
-- STEP 1: Drop and recreate indexes
-- ============================================================

-- Drop existing unique key if it exists
ALTER TABLE `student_tbl` DROP INDEX `student_id_unique`;

-- Add the unique key
ALTER TABLE `student_tbl` 
ADD UNIQUE KEY `student_id_unique` (`student_id`);

-- Drop and recreate indexes for foreign key columns
ALTER TABLE `vital_tbl` DROP INDEX `fk_vital_student`;
ALTER TABLE `vital_tbl` ADD KEY `fk_vital_student` (`student_id`);

ALTER TABLE `record_tbl` DROP INDEX `fk_record_student`;
ALTER TABLE `record_tbl` ADD KEY `fk_record_student` (`student_id`);

ALTER TABLE `incident_report` DROP INDEX `fk_incident_student`;
ALTER TABLE `incident_report` ADD KEY `fk_incident_student` (`student_id`);

ALTER TABLE `health_status_tbl` DROP INDEX `fk_health_status_student`;
ALTER TABLE `health_status_tbl` ADD KEY `fk_health_status_student` (`student_id`);

-- ============================================================
-- STEP 2: Add Foreign Key Constraints
-- ============================================================

-- ------------------------------------------------------------
-- STUDENT_TBL RELATIONSHIPS
-- ------------------------------------------------------------

-- Link student_tbl to academic_year
ALTER TABLE `student_tbl`
ADD CONSTRAINT `fk_student_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE SET NULL
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- VITAL_TBL RELATIONSHIPS
-- ------------------------------------------------------------

-- Link vital_tbl to student_tbl
ALTER TABLE `vital_tbl`
ADD CONSTRAINT `fk_vital_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- BMI_HISTORY RELATIONSHIPS
-- ------------------------------------------------------------

-- Fix data type mismatch first
ALTER TABLE `bmi_history`
MODIFY `student_id` BIGINT(255) NOT NULL;

-- Link bmi_history to student_tbl
ALTER TABLE `bmi_history`
ADD CONSTRAINT `fk_bmi_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- RECORD_TBL RELATIONSHIPS
-- ------------------------------------------------------------

-- Link record_tbl to student_tbl
ALTER TABLE `record_tbl`
ADD CONSTRAINT `fk_record_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- INCIDENT_REPORT RELATIONSHIPS
-- ------------------------------------------------------------

-- Link incident_report to student_tbl
ALTER TABLE `incident_report`
ADD CONSTRAINT `fk_incident_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- MEDICINE_REQUESTS RELATIONSHIPS
-- ------------------------------------------------------------

-- Link medicine_requests to student_tbl
ALTER TABLE `medicine_requests`
ADD CONSTRAINT `fk_medicine_request_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- Link medicine_requests to medicines_tbl
ALTER TABLE `medicine_requests`
ADD CONSTRAINT `fk_medicine_request_medicine`
FOREIGN KEY (`medicine_id`) 
REFERENCES `medicines_tbl` (`medicine_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- HEALTH_STATUS_TBL RELATIONSHIPS
-- ------------------------------------------------------------

-- Link health_status_tbl to student_tbl
ALTER TABLE `health_status_tbl`
ADD CONSTRAINT `fk_health_status_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- YEAR_PROGRESSION_LOG RELATIONSHIPS
-- ------------------------------------------------------------

-- Link year_progression_log to student_tbl
ALTER TABLE `year_progression_log`
ADD CONSTRAINT `fk_year_progression_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

-- Link year_progression_log to academic_year
ALTER TABLE `year_progression_log`
ADD CONSTRAINT `fk_year_progression_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

-- ============================================================
-- STEP 3: Add Foreign Keys for Archived Tables
-- ============================================================

-- ------------------------------------------------------------
-- ARCHIVED_STUDENTS
-- ------------------------------------------------------------
ALTER TABLE `archived_students`
ADD CONSTRAINT `fk_archived_students_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- ARCHIVED_VITALS
-- ------------------------------------------------------------
ALTER TABLE `archived_vitals`
ADD CONSTRAINT `fk_archived_vitals_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- ARCHIVED_RECORDS
-- ------------------------------------------------------------
ALTER TABLE `archived_records`
ADD CONSTRAINT `fk_archived_records_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- ARCHIVED_INCIDENTS
-- ------------------------------------------------------------
ALTER TABLE `archived_incidents`
ADD CONSTRAINT `fk_archived_incidents_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- ARCHIVED_MEDICINE_REQUESTS
-- ------------------------------------------------------------
ALTER TABLE `archived_medicine_requests`
ADD CONSTRAINT `fk_archived_medicine_requests_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- ARCHIVED_HEALTH_STATUS
-- ------------------------------------------------------------
ALTER TABLE `archived_health_status`
ADD CONSTRAINT `fk_archived_health_status_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE RESTRICT
ON UPDATE CASCADE;

-- ============================================================
-- VERIFICATION QUERY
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
SELECT 'Foreign keys added successfully! Check the results above.' AS status;
SELECT 'Total foreign keys created: 16' AS summary;
