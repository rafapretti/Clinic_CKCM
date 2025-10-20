-- ============================================================
-- ROLLBACK SCRIPT: REMOVE ALL FOREIGN KEY CONSTRAINTS
-- Use this if you need to reverse the foreign key additions
-- ============================================================

USE `ckcmclinic_db`;

-- ============================================================
-- Remove Foreign Keys from Main Tables
-- ============================================================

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

-- ============================================================
-- Remove Foreign Keys from Archived Tables
-- ============================================================

ALTER TABLE `archived_students` DROP FOREIGN KEY `fk_archived_students_academic_year`;
ALTER TABLE `archived_vitals` DROP FOREIGN KEY `fk_archived_vitals_academic_year`;
ALTER TABLE `archived_records` DROP FOREIGN KEY `fk_archived_records_academic_year`;
ALTER TABLE `archived_incidents` DROP FOREIGN KEY `fk_archived_incidents_academic_year`;
ALTER TABLE `archived_medicine_requests` DROP FOREIGN KEY `fk_archived_medicine_requests_academic_year`;
ALTER TABLE `archived_health_status` DROP FOREIGN KEY `fk_archived_health_status_academic_year`;

-- ============================================================
-- Optionally remove the unique constraint on student_id
-- ============================================================
-- ALTER TABLE `student_tbl` DROP KEY `student_id_unique`;

SELECT 'All foreign keys removed successfully!' AS status;
