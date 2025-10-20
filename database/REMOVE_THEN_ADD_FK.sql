-- ============================================================
-- REMOVE EXISTING FOREIGN KEYS, THEN ADD ALL 16
-- ============================================================

-- ============================================================
-- STEP 1: Remove any existing foreign keys (ignore errors)
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

ALTER TABLE `student_tbl` DROP FOREIGN KEY IF EXISTS `fk_student_academic_year`;
ALTER TABLE `vital_tbl` DROP FOREIGN KEY IF EXISTS `fk_vital_student`;
ALTER TABLE `bmi_history` DROP FOREIGN KEY IF EXISTS `fk_bmi_student`;
ALTER TABLE `record_tbl` DROP FOREIGN KEY IF EXISTS `fk_record_student`;
ALTER TABLE `incident_report` DROP FOREIGN KEY IF EXISTS `fk_incident_student`;
ALTER TABLE `medicine_requests` DROP FOREIGN KEY IF EXISTS `fk_medicine_request_student`;
ALTER TABLE `medicine_requests` DROP FOREIGN KEY IF EXISTS `fk_medicine_request_medicine`;
ALTER TABLE `health_status_tbl` DROP FOREIGN KEY IF EXISTS `fk_health_status_student`;
ALTER TABLE `year_progression_log` DROP FOREIGN KEY IF EXISTS `fk_year_progression_student`;
ALTER TABLE `year_progression_log` DROP FOREIGN KEY IF EXISTS `fk_year_progression_academic_year`;
ALTER TABLE `archived_students` DROP FOREIGN KEY IF EXISTS `fk_archived_students_academic_year`;
ALTER TABLE `archived_vitals` DROP FOREIGN KEY IF EXISTS `fk_archived_vitals_academic_year`;
ALTER TABLE `archived_records` DROP FOREIGN KEY IF EXISTS `fk_archived_records_academic_year`;
ALTER TABLE `archived_incidents` DROP FOREIGN KEY IF EXISTS `fk_archived_incidents_academic_year`;
ALTER TABLE `archived_medicine_requests` DROP FOREIGN KEY IF EXISTS `fk_archived_medicine_requests_academic_year`;
ALTER TABLE `archived_health_status` DROP FOREIGN KEY IF EXISTS `fk_archived_health_status_academic_year`;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- STEP 2: Fix bmi_history data type
-- ============================================================

ALTER TABLE `bmi_history`
MODIFY `student_id` BIGINT(255) NOT NULL;

-- ============================================================
-- STEP 3: Add all 16 foreign keys
-- ============================================================

ALTER TABLE `student_tbl`
ADD CONSTRAINT `fk_student_academic_year`
FOREIGN KEY (`academic_year_id`) 
REFERENCES `academic_year` (`academic_year_id`)
ON DELETE SET NULL
ON UPDATE CASCADE;

ALTER TABLE `vital_tbl`
ADD CONSTRAINT `fk_vital_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

ALTER TABLE `bmi_history`
ADD CONSTRAINT `fk_bmi_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

ALTER TABLE `record_tbl`
ADD CONSTRAINT `fk_record_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

ALTER TABLE `incident_report`
ADD CONSTRAINT `fk_incident_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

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

ALTER TABLE `health_status_tbl`
ADD CONSTRAINT `fk_health_status_student`
FOREIGN KEY (`student_id`) 
REFERENCES `student_tbl` (`student_id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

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
    TABLE_NAME AS 'Child Table',
    COLUMN_NAME AS 'FK Column',
    CONSTRAINT_NAME AS 'Constraint',
    REFERENCED_TABLE_NAME AS 'Parent Table'
FROM
    INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE
    REFERENCED_TABLE_SCHEMA = DATABASE()
    AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY
    TABLE_NAME;

SELECT '✅ SUCCESS! All 16 foreign keys added!' AS status;
