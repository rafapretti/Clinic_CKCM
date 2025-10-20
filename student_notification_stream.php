<?php
/**
 * Server-Sent Events (SSE) for Real-Time Student Notifications
 * Provides instant notification updates without polling delay
 */

require 'config/db_connect.php';
session_start();

// Check if student is logged in
if (!isset($_SESSION['student']) || !isset($_SESSION['student']['student_id'])) {
    exit();
}

$student_id = $_SESSION['student']['student_id'];

// CRITICAL: Close session to prevent session locking
// This allows other pages to load while SSE is running
session_write_close();

// Set headers for SSE
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // Disable nginx buffering

// Prevent timeout
set_time_limit(0);
ini_set('max_execution_time', 0);

// Store previous counts and statuses to detect changes
$previousCounts = [
    'reminders_count' => -1,
    'medicine_notif_count' => -1,
    'pending_requests' => []
];

// Keep connection alive and send updates
while (true) {
    // Fetch current counts
    
    // Reminders count
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM reminder_tbl WHERE student_id = '$student_id' AND reminder_status = 'new'");
    $reminders_count = $result ? mysqli_fetch_assoc($result)['count'] : 0;
    
    // Medicine notification count (unread notifications)
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicine_requests WHERE student_id = '$student_id' AND notification_sent = 1 AND notification_read = 0");
    $medicine_notif_count = $result ? mysqli_fetch_assoc($result)['count'] : 0;

    // Get current pending requests with their statuses
    $pending_result = mysqli_query($conn, "SELECT request_id, status FROM medicine_requests WHERE student_id = '$student_id' ORDER BY request_id");
    $current_pending = [];
    while ($row = mysqli_fetch_assoc($pending_result)) {
        $current_pending[$row['request_id']] = $row['status'];
    }

    $currentCounts = [
        'reminders_count' => $reminders_count,
        'medicine_notif_count' => $medicine_notif_count,
        'pending_requests' => $current_pending
    ];

    // Check if any count has changed
    $hasChanged = false;
    foreach ($currentCounts as $key => $value) {
        if ($previousCounts[$key] !== $value) {
            $hasChanged = true;
            break;
        }
    }

    // Send update if changed or first time
    if ($hasChanged || $previousCounts['reminders_count'] === -1) {
        $data = json_encode([
            'success' => true,
            'reminders_count' => $reminders_count,
            'medicine_notif_count' => $medicine_notif_count,
            'pending_requests' => $current_pending,
            'timestamp' => time()
        ]);

        echo "data: $data\n\n";
        
        // Flush output buffer
        if (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();

        $previousCounts = $currentCounts;
    }

    // Check every 2 seconds for changes (balanced between real-time and server load)
    sleep(2);

    // Check if connection is still alive
    if (connection_aborted()) {
        error_log('SSE connection aborted for student: ' . $student_id);
        break;
    }
}

$conn->close();
?>
