<?php
require 'config/db_connect.php';
session_start();

if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$student_id = $_SESSION['student']['student_id'];

// Utility to redirect with SweetAlert2 info in the URL
function swal_redirect($type, $title, $text, $redirect) {
    $params = http_build_query([
        'swal_type' => $type,
        'swal_title' => $title,
        'swal_text' => $text
    ]);
    header("Location: $redirect" . (strpos($redirect, '?') === false ? '?' : '&') . $params);
    exit();
}

if (isset($_POST['request_medicine'])) {
    $medicine_id = intval($_POST['medicine_id']);
    // Force quantity to 1, ignore POST value
    $quantity = 1;
    $reason = trim($_POST['reason'] ?? '');
    if ($reason === '') {
        swal_redirect('warning', 'Missing Reason', 'Please provide a reason/purpose for your request.', 'student_dashboard.php#medicines');
    }
    // Check if medicine exists and stocks are enough
    $med_sql = "SELECT stocks FROM medicines_tbl WHERE medicine_id = ?";
    $stmt = $conn->prepare($med_sql);
    $stmt->bind_param("i", $medicine_id);
    $stmt->execute();
    $stmt->bind_result($stocks);
    $stmt->fetch();
    $stmt->close();
    if ($stocks === null || $stocks < 1) {
        swal_redirect('error', 'Not Enough Stocks', 'Not enough stocks available or invalid request.', 'student_dashboard.php#medicines');
    }
    // Lock table to prevent race condition ONLY for request logic
    $conn->query("LOCK TABLES medicine_requests WRITE");
    $today = date('Y-m-d');
    // --- CRITICAL: Prevent race condition by using SELECT ... FOR UPDATE ---
    $check_sql = "SELECT COUNT(*) FROM medicine_requests WHERE student_id = ? AND DATE(requested_at) = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("is", $student_id, $today);
    $stmt->execute();
    $stmt->bind_result($req_count);
    $stmt->fetch();
    $stmt->close();
    if ($req_count > 0) {
        $conn->query("UNLOCK TABLES");
        swal_redirect('error', 'Request Denied', 'You can only make one medicine request per day. Try again tomorrow.', 'student_dashboard.php#medicines');
    }
    // Check for any pending request for this student (any medicine, any date)
    $pending_check_sql = "SELECT COUNT(*) FROM medicine_requests WHERE student_id = ? AND status = 'pending'";
    $pending_stmt = $conn->prepare($pending_check_sql);
    $pending_stmt->bind_param("i", $student_id);
    $pending_stmt->execute();
    $pending_stmt->bind_result($pending_count);
    $pending_stmt->fetch();
    $pending_stmt->close();
    if ($pending_count > 0) {
        $conn->query("UNLOCK TABLES");
        swal_redirect('info', 'Pending Request', 'You have a pending medicine request. Please wait until it is processed before making another request.', 'student_dashboard.php#medicines');
    }
    // Check for any pending request for this medicine (optional, for feedback)
    $existing_req = $conn->query("SELECT status FROM medicine_requests WHERE student_id = '$student_id' AND medicine_id = '$medicine_id' AND DATE(requested_at) = '$today' ORDER BY requested_at DESC LIMIT 1");
    if ($existing_req && $existing_req->num_rows > 0) {
        $row = $existing_req->fetch_assoc();
        if ($row['status'] === 'pending') {
            $conn->query("UNLOCK TABLES");
            swal_redirect('info', 'Already Pending', 'You already have a pending request for this medicine.', 'student_dashboard.php#medicines');
        }
    }
    // Use PHP's current datetime for requested_at (Asia/Manila)
    date_default_timezone_set('Asia/Manila');
    $now = date('Y-m-d H:i:s');
    // Insert request (pending status)
    $req_sql = "INSERT INTO medicine_requests (student_id, medicine_id, quantity, reason, status, requested_at) VALUES (?, ?, 1, ?, 'pending', ?)";
    $stmt = $conn->prepare($req_sql);
    if ($stmt) {
        $stmt->bind_param("iiss", $student_id, $medicine_id, $reason, $now);
        if ($stmt->execute()) {
            $stmt->close();
            $conn->query("UNLOCK TABLES");
            swal_redirect('success', 'Success!', 'Medicine request submitted!', 'student_dashboard.php#medicines');
        } else {
            $error = $stmt->error;
            $stmt->close();
            $conn->query("UNLOCK TABLES");
            swal_redirect('error', 'Error', $error, 'student_dashboard.php#medicines');
        }
    } else {
        $conn->query("UNLOCK TABLES");
        swal_redirect('error', 'Error', $conn->error, 'student_dashboard.php#medicines');
    }
}

?>
