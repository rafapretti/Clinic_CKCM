<?php
/**
 * Server-Sent Events (SSE) for Real-Time Notifications
 * Provides instant notification updates without polling delay
 */

require '../config/db_connect.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    exit();
}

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

// Store previous counts to detect changes
$previousCounts = [
    'pending_requests' => -1,
    'low_stock_count' => -1,
    'reminders_count' => -1,
    'today_visits' => -1,
    'today_incidents' => -1,
    'week_visits' => -1
];

// Keep connection alive and send updates
while (true) {
    // Fetch current counts
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicine_requests WHERE status = 'pending'");
    $pending_requests = $result ? mysqli_fetch_assoc($result)['count'] : 0;

    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines_tbl WHERE stocks = 1");
    $low_stock_count = $result ? mysqli_fetch_assoc($result)['count'] : 0;

    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM reminder_tbl WHERE reminder_status = 'new'");
    $reminders_count = $result ? mysqli_fetch_assoc($result)['count'] : 0;

    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE DATE(record_datetime) = CURDATE()");
    $today_visits = $result ? mysqli_fetch_assoc($result)['count'] : 0;

    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM incident_report WHERE DATE(created_at) = CURDATE()");
    $today_incidents = $result ? mysqli_fetch_assoc($result)['count'] : 0;

    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE YEARWEEK(record_datetime, 1) = YEARWEEK(CURDATE(), 1)");
    $week_visits = $result ? mysqli_fetch_assoc($result)['count'] : 0;

    $currentCounts = [
        'pending_requests' => $pending_requests,
        'low_stock_count' => $low_stock_count,
        'reminders_count' => $reminders_count,
        'today_visits' => $today_visits,
        'today_incidents' => $today_incidents,
        'week_visits' => $week_visits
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
    if ($hasChanged || $previousCounts['pending_requests'] === -1) {
        $data = json_encode([
            'success' => true,
            'pending_requests' => $pending_requests,
            'low_stock_count' => $low_stock_count,
            'reminders_count' => $reminders_count,
            'today_visits' => $today_visits,
            'today_incidents' => $today_incidents,
            'week_visits' => $week_visits,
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

    // Check every 1 second for changes (much faster than 5 seconds)
    sleep(1);

    // Check if connection is still alive
    if (connection_aborted()) {
        break;
    }
}

$conn->close();
?>
