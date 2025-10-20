<?php
require '../config/db_connect.php';
session_start();

header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['year_id'])) {
    $year_id = (int)$_POST['year_id'];
    
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Get academic year details
        $year_query = mysqli_query($conn, "SELECT * FROM academic_year WHERE academic_year_id = $year_id");
        $year = mysqli_fetch_assoc($year_query);
        
        if (!$year || $year['status'] !== 'active') {
            throw new Exception('Invalid or inactive academic year');
        }
        
        $promoted_count = 0;
        $graduated_count = 0;
        $records_archived = 0;
        
        // Get all students in this academic year
        $students_query = mysqli_query($conn, "SELECT * FROM student_tbl WHERE academic_year_id = $year_id");
        
        while ($student = mysqli_fetch_assoc($students_query)) {
            $student_id = $student['student_id'];
            $current_year_level = $student['year_level'];
            
            // Determine new year level
            $new_year_level = '';
            $status = '';
            $graduation_status = 'continuing';
            
            switch ($current_year_level) {
                case '1st':
                    $new_year_level = '2nd';
                    $status = 'promoted';
                    break;
                case '2nd':
                    $new_year_level = '3rd';
                    $status = 'promoted';
                    break;
                case '3rd':
                    $new_year_level = '4th';
                    $status = 'promoted';
                    break;
                case '4th':
                    $new_year_level = 'Graduated';
                    $status = 'graduated';
                    $graduation_status = 'graduated';
                    break;
                default:
                    $new_year_level = $current_year_level;
                    $status = 'retained';
            }
            
            // Archive student data
            $archive_student_sql = "INSERT INTO archived_students (
                academic_year_id, user_id, student_id, password, first_name, middle_name, last_name, 
                extension, email, gender, birthdate, age, birth_place, marital_status, address, 
                religion, additional_info, department, year_level, profile_picture, 
                eperson1_name, eperson1_phone, eperson1_relationship, 
                eperson2_name, eperson2_phone, eperson2_relationship, 
                datetime_recorded, graduation_status
            ) VALUES (
                $year_id, {$student['user_id']}, {$student['student_id']}, 
                '{$student['password']}', '{$student['first_name']}', '{$student['middle_name']}', 
                '{$student['last_name']}', '{$student['extension']}', '{$student['email']}', 
                '{$student['gender']}', '{$student['birthdate']}', {$student['age']}, 
                '{$student['birth_place']}', '{$student['marital_status']}', '{$student['address']}', 
                '{$student['religion']}', '{$student['additional_info']}', '{$student['department']}', 
                '{$student['year_level']}', '{$student['profile_picture']}', 
                '{$student['eperson1_name']}', {$student['eperson1_phone']}, '{$student['eperson1_relationship']}', 
                '{$student['eperson2_name']}', {$student['eperson2_phone']}, '{$student['eperson2_relationship']}', 
                '{$student['datetime_recorded']}', '$graduation_status'
            )";
            mysqli_query($conn, $archive_student_sql);
            
            // Log year progression
            $log_sql = "INSERT INTO year_progression_log (student_id, academic_year_id, old_year_level, new_year_level, status) 
                        VALUES ($student_id, $year_id, '$current_year_level', '$new_year_level', '$status')";
            mysqli_query($conn, $log_sql);
            
            // Archive records
            $records_sql = "INSERT INTO archived_records (academic_year_id, record_id, record_type, student_id, record_date, record_time, student_name, student_department, chief_complaint, treatment, medicine_taken)
                           SELECT $year_id, record_id, record_type, student_id, record_date, record_time, student_name, student_department, chief_complaint, treatment, medicine_taken
                           FROM record_tbl WHERE student_id = $student_id";
            mysqli_query($conn, $records_sql);
            $records_archived += mysqli_affected_rows($conn);
            
            // Archive incidents
            $incidents_sql = "INSERT INTO archived_incidents (academic_year_id, incident_id, student_id, incident_date, incident_time, incident_type, description, action_taken, reported_by, created_at)
                             SELECT $year_id, incident_id, student_id, incident_date, incident_time, incident_type, description, action_taken, reported_by, created_at
                             FROM incident_report WHERE student_id = $student_id";
            mysqli_query($conn, $incidents_sql);
            
            // Archive vitals
            $vitals_sql = "INSERT INTO archived_vitals (academic_year_id, vital_id, student_id, blood_pressure, temperature, pulse_rate, respiratory_rate, height, weight, datetime_created, vital_status)
                          SELECT $year_id, vital_id, student_id, blood_pressure, temperature, pulse_rate, respiratory_rate, height, weight, datetime_created, vital_status
                          FROM vital_tbl WHERE student_id = $student_id";
            mysqli_query($conn, $vitals_sql);
            
            // Archive medicine requests
            $medicine_sql = "INSERT INTO archived_medicine_requests (academic_year_id, request_id, student_id, medicine_id, quantity, reason, status, requested_at)
                            SELECT $year_id, request_id, student_id, medicine_id, quantity, reason, status, requested_at
                            FROM medicine_requests WHERE student_id = $student_id";
            mysqli_query($conn, $medicine_sql);
            
            // Update or remove student based on graduation status
            if ($status === 'graduated') {
                // Remove graduated students from active table
                mysqli_query($conn, "DELETE FROM student_tbl WHERE student_id = $student_id");
                
                // Also delete their active records
                mysqli_query($conn, "DELETE FROM record_tbl WHERE student_id = $student_id");
                mysqli_query($conn, "DELETE FROM incident_report WHERE student_id = $student_id");
                mysqli_query($conn, "DELETE FROM vital_tbl WHERE student_id = $student_id");
                mysqli_query($conn, "DELETE FROM medicine_requests WHERE student_id = $student_id");
                // health_status_tbl removed from system
                
                $graduated_count++;
            } else {
                // Update year level for continuing students
                mysqli_query($conn, "UPDATE student_tbl SET year_level = '$new_year_level' WHERE student_id = $student_id");
                
                // Clear their records for new year (keep student, update records)
                mysqli_query($conn, "DELETE FROM record_tbl WHERE student_id = $student_id");
                mysqli_query($conn, "DELETE FROM incident_report WHERE student_id = $student_id");
                mysqli_query($conn, "DELETE FROM medicine_requests WHERE student_id = $student_id");
                
                $promoted_count++;
            }
        }
        
        // Update academic year status to ended
        mysqli_query($conn, "UPDATE academic_year SET status = 'ended' WHERE academic_year_id = $year_id");
        
        // Commit transaction
        mysqli_commit($conn);
        
        echo json_encode([
            'success' => true,
            'message' => 'Year end processed successfully!',
            'promoted' => $promoted_count,
            'graduated' => $graduated_count,
            'records_archived' => $records_archived
        ]);
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request'
    ]);
}
?>