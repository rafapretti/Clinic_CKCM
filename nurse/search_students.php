<?php
// Prevent any output before JSON
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

require '../config/db_connect.php';
session_start();

// Clear any output that might have been generated
ob_end_clean();

// Now set JSON header
header('Content-Type: application/json');

// Check if nurse is logged in
if (!isset($_SESSION['nurse_logged_in']) || $_SESSION['nurse_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Please log in as nurse']);
    exit();
}

// Check database connection
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

$search = isset($_POST['search']) ? mysqli_real_escape_string($conn, $_POST['search']) : '';
$gender = isset($_POST['gender']) ? mysqli_real_escape_string($conn, $_POST['gender']) : '';
$year_level = isset($_POST['year_level']) ? mysqli_real_escape_string($conn, $_POST['year_level']) : '';
$department = isset($_POST['department']) ? mysqli_real_escape_string($conn, $_POST['department']) : '';
$bmi_status = isset($_POST['bmi_status']) ? mysqli_real_escape_string($conn, $_POST['bmi_status']) : '';

// Build the query
$query = "SELECT s.*, 
          CONCAT(s.first_name, ' ', s.middle_name, ' ', s.last_name) as full_name
          FROM student_tbl s
          WHERE 1=1";

// Search filter - searches across multiple fields
if (!empty($search)) {
    $query .= " AND (
        s.student_id LIKE '%$search%' OR
        s.first_name LIKE '%$search%' OR
        s.middle_name LIKE '%$search%' OR
        s.last_name LIKE '%$search%' OR
        s.email LIKE '%$search%' OR
        s.department LIKE '%$search%' OR
        CONCAT(s.first_name, ' ', s.middle_name, ' ', s.last_name) LIKE '%$search%' OR
        CONCAT(s.first_name, ' ', s.last_name) LIKE '%$search%'
    )";
}

// Gender filter
if (!empty($gender)) {
    $query .= " AND s.gender = '$gender'";
}

// Year level filter
if (!empty($year_level)) {
    $query .= " AND s.year_level = '$year_level'";
}

// Department filter
if (!empty($department)) {
    $query .= " AND s.department = '$department'";
}

$query .= " ORDER BY s.last_name ASC, s.first_name ASC";

$result = mysqli_query($conn, $query);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    exit();
}

$students = [];
while ($row = mysqli_fetch_assoc($result)) {
    // Get latest vital signs for BMI
    $vital_query = "SELECT height, weight FROM vital_tbl 
                    WHERE student_id = {$row['student_id']} 
                    ORDER BY datetime_created DESC LIMIT 1";
    $vital_result = mysqli_query($conn, $vital_query);
    $vital = mysqli_fetch_assoc($vital_result);
    
    $bmi_status_value = 'Unchecked';
    if ($vital && $vital['height'] > 0 && $vital['weight'] > 0) {
        $height_m = $vital['height'] / 100;
        $bmi = $vital['weight'] / ($height_m * $height_m);
        
        if ($bmi < 18.5) {
            $bmi_status_value = 'Underweight';
        } elseif ($bmi >= 18.5 && $bmi < 25) {
            $bmi_status_value = 'Normal';
        } elseif ($bmi >= 25 && $bmi < 30) {
            $bmi_status_value = 'Overweight';
        } else {
            $bmi_status_value = 'Obese';
        }
    }
    
    // Apply BMI filter if specified
    if (!empty($bmi_status) && $bmi_status !== $bmi_status_value) {
        continue;
    }
    
    $row['bmi_status'] = $bmi_status_value;
    $row['full_name'] = trim($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name']);
    $students[] = $row;
}

echo json_encode([
    'success' => true,
    'count' => count($students),
    'students' => $students
]);
exit();
