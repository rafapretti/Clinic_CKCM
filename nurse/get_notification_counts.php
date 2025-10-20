<?php
require '../config/db_connect.php';
session_start();

header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Fetch pending medicine requests
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicine_requests WHERE status = 'pending'");
$pending_requests = $result ? mysqli_fetch_assoc($result)['count'] : 0;

// Fetch low stock medicines (stocks = 1 only)
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines_tbl WHERE stocks = 1");
$low_stock_count = $result ? mysqli_fetch_assoc($result)['count'] : 0;

// Fetch pending reminders
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM reminder_tbl WHERE reminder_status = 'new'");
$reminders_count = $result ? mysqli_fetch_assoc($result)['count'] : 0;

// Fetch dashboard stats for real-time updates
$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE DATE(record_datetime) = CURDATE()");
$today_visits = $result ? mysqli_fetch_assoc($result)['count'] : 0;

$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM incident_report WHERE DATE(created_at) = CURDATE()");
$today_incidents = $result ? mysqli_fetch_assoc($result)['count'] : 0;

$result = mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE YEARWEEK(record_datetime, 1) = YEARWEEK(CURDATE(), 1)");
$week_visits = $result ? mysqli_fetch_assoc($result)['count'] : 0;

echo json_encode([
    'success' => true,
    'pending_requests' => $pending_requests,
    'low_stock_count' => $low_stock_count,
    'reminders_count' => $reminders_count,
    'today_visits' => $today_visits,
    'today_incidents' => $today_incidents,
    'week_visits' => $week_visits
]);
?>
