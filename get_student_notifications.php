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

// Fetch new reminders count
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM reminder_tbl WHERE reminder_status = 'new'");
$reminders_count = $result ? mysqli_fetch_assoc($result)['count'] : 0;

// Fetch unread medicine request notifications
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicine_requests WHERE student_id = '$student_id' AND notification_sent = 1 AND notification_read = 0");
$medicine_notif_count = $result ? mysqli_fetch_assoc($result)['count'] : 0;

// Fetch pending medicine requests
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicine_requests WHERE student_id = '$student_id' AND status = 'pending'");
$pending_requests = $result ? mysqli_fetch_assoc($result)['count'] : 0;

// Fetch total clinic visits
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE student_id = '$student_id'");
$total_visits = $result ? mysqli_fetch_assoc($result)['count'] : 0;

echo json_encode([
    'success' => true,
    'reminders_count' => $reminders_count,
    'medicine_notif_count' => $medicine_notif_count,
    'pending_requests' => $pending_requests,
    'total_visits' => $total_visits
]);
?>
