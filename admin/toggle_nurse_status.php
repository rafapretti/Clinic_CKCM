<?php
require '../config/db_connect.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nurse_id = (int)$_POST['nurse_id'];
    $status = (int)$_POST['status'];
    
    // Update nurse status
    $update_query = "UPDATE nurse_tbl SET is_active = $status WHERE nurse_id = $nurse_id";
    
    if (mysqli_query($conn, $update_query)) {
        $action = $status == 1 ? 'activated' : 'deactivated';
        echo json_encode(['success' => true, 'message' => "Nurse account $action successfully"]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
