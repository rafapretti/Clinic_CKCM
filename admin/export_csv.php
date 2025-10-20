<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die('Unauthorized access');
}

// Check if this is actually an admin (not a nurse)
$is_nurse = isset($_SESSION['nurse_logged_in']) && $_SESSION['nurse_logged_in'] === true;
if ($is_nurse) {
    die('Unauthorized access');
}

// Get export type
$type = isset($_GET['type']) ? $_GET['type'] : '';

if (empty($type)) {
    die('Export type not specified');
}

// Start output buffering to capture any unwanted output
ob_start();

// Include database connection (this may output HTML)
require '../config/db_connect.php';

// Clear the buffer (removes all HTML output from db_connect.php)
ob_end_clean();

// Set headers for CSV download
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $type . '_export_' . date('Y-m-d') . '.csv"');
header('Pragma: no-cache');
header('Expires: 0');

// Open output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Export based on type
switch ($type) {
    case 'students':
        // Export students
        fputcsv($output, ['Student ID', 'First Name', 'Middle Name', 'Last Name', 'Email', 'Department', 'Year Level', 'Gender']);
        
        $query = "SELECT student_id, first_name, middle_name, last_name, email, department, year_level, gender FROM student_tbl ORDER BY last_name, first_name";
        $result = mysqli_query($conn, $query);
        
        if (!$result) {
            fputcsv($output, ['Error: ' . mysqli_error($conn)]);
            break;
        }
        
        while ($row = mysqli_fetch_assoc($result)) {
            fputcsv($output, [
                $row['student_id'] ?? '',
                $row['first_name'] ?? '',
                $row['middle_name'] ?? '',
                $row['last_name'] ?? '',
                $row['email'] ?? '',
                $row['department'] ?? '',
                $row['year_level'] ?? '',
                $row['gender'] ?? ''
            ]);
        }
        break;
        
    case 'records':
        // Export clinic records (without Record ID, time without seconds)
        fputcsv($output, ['Date', 'Time', 'Student ID', 'Student Name', 'Department', 'Chief Complaint', 'Treatment', 'Medicine/Remedy Taken']);
        
        $query = "SELECT r.record_datetime, r.student_id, r.student_name, r.student_department, r.chief_complaint, r.treatment, r.medicine_taken 
                  FROM record_tbl r 
                  WHERE r.record_datetime IS NOT NULL AND r.record_datetime != '0000-00-00 00:00:00'
                  ORDER BY r.record_datetime DESC";
        $result = mysqli_query($conn, $query);
        
        if (!$result) {
            fputcsv($output, ['Error: ' . mysqli_error($conn)]);
            break;
        }
        
        while ($row = mysqli_fetch_assoc($result)) {
            // Format date and time separately for better Excel compatibility
            $datetime = $row['record_datetime'] ?? '';
            $date = '';
            $time = '';
            
            if (!empty($datetime)) {
                try {
                    $dt = new DateTime($datetime);
                    $date = $dt->format('n/j/Y'); // Format: 10/15/2025 (no leading zeros)
                    $time = $dt->format('g:i A'); // Format: 2:30 PM (no seconds, 12-hour)
                } catch (Exception $e) {
                    // Skip records with invalid dates
                    continue;
                }
            } else {
                // Skip records without datetime
                continue;
            }
            
            fputcsv($output, [
                $date,
                $time,
                $row['student_id'] ?? '',
                $row['student_name'] ?? '',
                $row['student_department'] ?? '',
                $row['chief_complaint'] ?? '',
                $row['treatment'] ?? '',
                $row['medicine_taken'] ?? ''
            ]);
        }
        break;
        
    case 'incidents':
        // Export incident reports (without Incident ID, formatted date)
        fputcsv($output, ['Date', 'Student ID', 'Student Name', 'Incident Type', 'Description', 'Action Taken', 'Reported By']);
        
        $query = "SELECT i.incident_date, i.student_id, CONCAT(s.first_name, ' ', s.last_name) as student_name, 
                  i.incident_type, i.description, i.action_taken, i.reported_by 
                  FROM incident_report i 
                  LEFT JOIN student_tbl s ON i.student_id = s.student_id 
                  WHERE i.incident_date IS NOT NULL AND i.incident_date != '0000-00-00'
                  ORDER BY i.incident_date DESC";
        $result = mysqli_query($conn, $query);
        
        if (!$result) {
            fputcsv($output, ['Error: ' . mysqli_error($conn)]);
            break;
        }
        
        while ($row = mysqli_fetch_assoc($result)) {
            // Format date
            $incident_date = $row['incident_date'] ?? '';
            $formatted_date = '';
            
            if (!empty($incident_date) && $incident_date != '0000-00-00') {
                try {
                    $dt = new DateTime($incident_date);
                    $formatted_date = $dt->format('n/j/Y'); // Format: 10/15/2025
                } catch (Exception $e) {
                    continue; // Skip invalid dates
                }
            } else {
                continue; // Skip records without date
            }
            
            fputcsv($output, [
                $formatted_date,
                $row['student_id'] ?? '',
                $row['student_name'] ?? '',
                $row['incident_type'] ?? '',
                $row['description'] ?? '',
                $row['action_taken'] ?? '',
                $row['reported_by'] ?? ''
            ]);
        }
        break;
        
    case 'medicines':
        // Export medicine inventory
        fputcsv($output, ['Medicine ID', 'Medicine Name', 'Description', 'Stock Level']);
        
        $query = "SELECT medicine_id, medicine_name, medicine_description, stocks FROM medicines_tbl ORDER BY medicine_name";
        $result = mysqli_query($conn, $query);
        
        if (!$result) {
            fputcsv($output, ['Error: ' . mysqli_error($conn)]);
            break;
        }
        
        while ($row = mysqli_fetch_assoc($result)) {
            fputcsv($output, [
                $row['medicine_id'] ?? '',
                $row['medicine_name'] ?? '',
                $row['medicine_description'] ?? '',
                $row['stocks'] ?? '0'
            ]);
        }
        break;
        
    default:
        fputcsv($output, ['Error: Invalid export type']);
        break;
}

fclose($output);
exit();
?>
