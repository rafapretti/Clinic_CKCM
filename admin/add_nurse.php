<?php
require '../config/db_connect.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = mysqli_real_escape_string($conn, $_POST['first_name']);
    $middle_name = mysqli_real_escape_string($conn, $_POST['middle_name'] ?? '');
    $last_name = mysqli_real_escape_string($conn, $_POST['last_name']);
    $nurse_username = mysqli_real_escape_string($conn, $_POST['nurse_username']);
    $nurse_password = mysqli_real_escape_string($conn, $_POST['nurse_password']);
    $email = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
    $phone = mysqli_real_escape_string($conn, $_POST['phone'] ?? '');
    $nurse_position = mysqli_real_escape_string($conn, $_POST['nurse_position']);
    
    // Check if username already exists
    $check_query = "SELECT nurse_id FROM nurse_tbl WHERE nurse_username = '$nurse_username'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        echo json_encode(['success' => false, 'message' => 'Username already exists']);
        exit();
    }
    
    // Insert new nurse
    $insert_query = "INSERT INTO nurse_tbl (nurse_username, nurse_password, first_name, middle_name, last_name, email, phone, nurse_position, is_active, created_at) 
                     VALUES ('$nurse_username', '$nurse_password', '$first_name', '$middle_name', '$last_name', '$email', '$phone', '$nurse_position', 1, NOW())";
    
    if (mysqli_query($conn, $insert_query)) {
        echo json_encode(['success' => true, 'message' => 'Nurse added successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
