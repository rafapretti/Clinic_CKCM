<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require '../config/db_connect.php';
session_start();

// Check authentication
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Content-Type: application/json');
    die(json_encode(['error' => 'Unauthorized', 'details' => 'Not logged in']));
}

// Check student_id parameter
if (!isset($_GET['student_id'])) {
    header('Content-Type: application/json');
    die(json_encode(['error' => 'No student ID provided']));
}

$student_id = intval($_GET['student_id']);

// Check if student_id is valid
if ($student_id <= 0) {
    header('Content-Type: application/json');
    die(json_encode(['error' => 'Invalid student ID', 'received' => $_GET['student_id']]));
}

try {
    // Fetch ALL Walk-in Records
    $walkin_sql = "SELECT DATE_FORMAT(record_date, '%M %d, %Y') as record_date, chief_complaint, treatment, medicine_taken FROM record_tbl WHERE student_id = ? ORDER BY record_date DESC";
    $walkin_stmt = $conn->prepare($walkin_sql);
    if (!$walkin_stmt) {
        throw new Exception('Walk-in query preparation failed: ' . $conn->error);
    }
    $walkin_stmt->bind_param('i', $student_id);
    $walkin_stmt->execute();
    $walkin_result = $walkin_stmt->get_result();
    $walkin_records = $walkin_result->fetch_all(MYSQLI_ASSOC);

    // Fetch ALL Incident Reports
    $incident_sql = "SELECT DATE_FORMAT(COALESCE(created_at, incident_date), '%m/%d/%Y %h:%i %p') as incident_date, description, action_taken, reported_by FROM incident_report WHERE student_id = ? ORDER BY incident_date DESC";
    $incident_stmt = $conn->prepare($incident_sql);
    if (!$incident_stmt) {
        throw new Exception('Incident query preparation failed: ' . $conn->error);
    }
    $incident_stmt->bind_param('i', $student_id);
    $incident_stmt->execute();
    $incident_result = $incident_stmt->get_result();
    $incident_records = $incident_result->fetch_all(MYSQLI_ASSOC);

    // Fetch ALL Vital Signs
    $vitals_sql = "SELECT DATE_FORMAT(datetime_created, '%m/%d/%Y %h:%i %p') as datetime_created, blood_pressure, temperature, pulse_rate, respiratory_rate, height, weight, vital_status FROM vital_tbl WHERE student_id = ? ORDER BY datetime_created DESC";
    $vitals_stmt = $conn->prepare($vitals_sql);
    if (!$vitals_stmt) {
        throw new Exception('Vitals query preparation failed: ' . $conn->error);
    }
    $vitals_stmt->bind_param('i', $student_id);
    $vitals_stmt->execute();
    $vitals_result = $vitals_stmt->get_result();
    $vitals_records = $vitals_result->fetch_all(MYSQLI_ASSOC);

    // Fetch ALL Medicine Requests
    $medicine_sql = "SELECT DATE_FORMAT(mr.requested_at, '%m/%d/%Y %h:%i %p') as requested_at, m2.medicine_name, mr.quantity, mr.status FROM medicine_requests mr JOIN medicines_tbl m2 ON mr.medicine_id = m2.medicine_id WHERE mr.student_id = ? ORDER BY mr.requested_at DESC";
    $medicine_stmt = $conn->prepare($medicine_sql);
    if (!$medicine_stmt) {
        throw new Exception('Medicine query preparation failed: ' . $conn->error);
    }
    $medicine_stmt->bind_param('i', $student_id);
    $medicine_stmt->execute();
    $medicine_result = $medicine_stmt->get_result();
    $medicine_records = $medicine_result->fetch_all(MYSQLI_ASSOC);

    // Set proper JSON header
    header('Content-Type: application/json');

    // Return JSON with success flag
    echo json_encode([
        'success' => true,
        'student_id' => $student_id,
        'walkin' => $walkin_records,
        'incident' => $incident_records,
        'vitals' => $vitals_records,
        'medicine' => $medicine_records
    ]);

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'error' => 'Database error',
        'message' => $e->getMessage(),
        'student_id' => $student_id
    ]);
}
?>