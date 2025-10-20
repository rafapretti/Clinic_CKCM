<?php
session_start();
require 'config/db_connect.php';

// Check if student is logged in
if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    echo json_encode(['error' => 'Not logged in']);
    exit();
}

$student_id = $_SESSION['student']['student_id'];

// Check for pending medicine requests
$pending_req_result = $conn->query("SELECT COUNT(*) as cnt FROM medicine_requests WHERE student_id = '$student_id' AND status = 'pending'");
$has_pending_request = false;
if ($pending_req_result && $row = $pending_req_result->fetch_assoc()) {
    $has_pending_request = ($row['cnt'] > 0);
}

// Fetch new reminders count
$reminder_sql = "SELECT COUNT(*) as cnt FROM `reminder_tbl` WHERE `reminder_status` = 'new'";
$reminder_result = $conn->query($reminder_sql);
$new_reminder_count = 0;
if ($reminder_result && $row = $reminder_result->fetch_assoc()) {
    $new_reminder_count = $row['cnt'];
}

// Fetch unread medicine notifications
$medicine_notif_sql = "SELECT r.request_id, r.medicine_id, r.quantity, r.status, r.rejection_reason, r.requested_at, m.medicine_name 
                       FROM medicine_requests r 
                       JOIN medicines_tbl m ON r.medicine_id = m.medicine_id 
                       WHERE r.student_id = ? AND r.notification_sent = 1 AND r.notification_read = 0 
                       ORDER BY r.requested_at DESC";
$medicine_notif_stmt = $conn->prepare($medicine_notif_sql);
$medicine_notif_stmt->bind_param("s", $student_id);
$medicine_notif_stmt->execute();
$medicine_notif_result = $medicine_notif_stmt->get_result();
$medicine_notif_count = $medicine_notif_result->num_rows;

$medicine_notifications = [];
while ($row = $medicine_notif_result->fetch_assoc()) {
    $medicine_notifications[] = $row;
}
$medicine_notif_stmt->close();

// Return JSON response
echo json_encode([
    'has_pending_request' => $has_pending_request,
    'reminder_count' => $new_reminder_count,
    'medicine_notif_count' => $medicine_notif_count,
    'medicine_notifications' => $medicine_notifications
]);
?>
