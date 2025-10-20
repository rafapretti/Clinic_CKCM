<?php
// Prevent any output before headers
ob_start();

// Set proper headers
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Suppress errors from being displayed (they break JSON)
ini_set('display_errors', 0);
error_reporting(0);

// Use standard database connection
@require_once '../config/db_connect.php';

// Clear any output buffer
ob_end_clean();

$q = $_GET['q'] ?? '';
$student_id = $_GET['student_id'] ?? '';

try {
    // Check if connection exists
    if (!isset($conn) || $conn->connect_error) {
        echo json_encode(['error' => 'Database connection failed']);
        exit();
    }
    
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
        $stmt->bind_param("s", $student_id); // Changed to 's' for string to handle leading zeros
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            echo json_encode(['name' => $row['name'], 'success' => true]);
        } else {
            echo json_encode(['name' => '', 'success' => false, 'message' => 'Student not found in database']);
        }
    } else {
        echo json_encode(['error' => 'No search parameter provided']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => 'Exception: ' . $e->getMessage()]);
} catch (Error $e) {
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}
?>