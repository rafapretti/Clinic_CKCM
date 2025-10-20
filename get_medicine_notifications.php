<?php
require 'config/db_connect.php';
session_start();

header('Content-Type: application/json');

// Check if student is logged in
if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$student_id = $_SESSION['student']['student_id'];

// Fetch unread notifications
$query = "SELECT r.request_id, r.medicine_id, r.quantity, r.status, r.rejection_reason, r.requested_at, r.notification_read, m.medicine_name 
          FROM medicine_requests r 
          JOIN medicines_tbl m ON r.medicine_id = m.medicine_id 
          WHERE r.student_id = ? AND r.notification_sent = 1 AND r.notification_read = 0 
          ORDER BY r.requested_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode([
    'success' => true,
    'count' => count($notifications),
    'notifications' => $notifications
]);
?>
