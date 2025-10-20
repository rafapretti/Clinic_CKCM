<?php
// Simple test file to check if basic PHP and database work
header('Content-Type: application/json');

// Test 1: PHP is working
$tests = [
    'php_working' => true,
    'post_data' => $_POST,
];

// Test 2: Database connection
try {
    require_once 'config/db_connect.php';
    $tests['database'] = 'Connected';
    
    // Test 3: Check if student table exists
    $result = $conn->query("SELECT COUNT(*) as count FROM student_tbl");
    if ($result) {
        $row = $result->fetch_assoc();
        $tests['student_count'] = $row['count'];
    }
    
    // Test 4: Check if email exists
    if (isset($_POST['email'])) {
        $email = $_POST['email'];
        $stmt = $conn->prepare("SELECT email, first_name FROM student_tbl WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $student = $result->fetch_assoc();
            $tests['email_found'] = true;
            $tests['student_name'] = $student['first_name'];
        } else {
            $tests['email_found'] = false;
        }
        $stmt->close();
    }
    
} catch (Exception $e) {
    $tests['database'] = 'Error: ' . $e->getMessage();
}

// Test 5: Check PHPMailer
$tests['phpmailer_exists'] = file_exists('phpmailer/src/PHPMailer.php');

echo json_encode($tests, JSON_PRETTY_PRINT);
?>
