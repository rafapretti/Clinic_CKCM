<?php
// Alternative student lookup with inline database connection
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "ckcmclinic_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    echo json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

$q = $_GET['q'] ?? '';
$student_id = $_GET['student_id'] ?? '';

if ($q) {
    // For autocomplete search
    $stmt = $conn->prepare("SELECT student_id, CONCAT(first_name, ' ', last_name) as name FROM student_tbl WHERE student_id LIKE ? OR first_name LIKE ? OR last_name LIKE ? ORDER BY first_name, last_name LIMIT 10");
    $searchTerm = '%' . $q . '%';
    $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $students = [];
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
    
    echo json_encode($students);
} elseif ($student_id) {
    // For getting student name by ID
    $stmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) as name FROM student_tbl WHERE student_id = ?");
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode(['name' => $row['name'], 'success' => true]);
    } else {
        echo json_encode(['name' => '', 'success' => false, 'message' => 'Student not found']);
    }
} else {
    echo json_encode(['error' => 'No search parameter provided']);
}

$conn->close();
?>
