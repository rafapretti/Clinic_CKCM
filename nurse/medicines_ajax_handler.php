<?php
// Start output buffering and error suppression for clean JSON
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

require '../config/db_connect.php';
session_start();

// Clean any previous output
if (ob_get_length()) ob_clean();

header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Validate request
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['ajax_action'])) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$action = $_POST['ajax_action'];
$request_id = intval($_POST['request_id']);

try {
    if ($action === 'approve') {
        $medicine_id = intval($_POST['medicine_id']);
        $quantity = intval($_POST['quantity']);
        
        // Check stock availability
        $stmt = $conn->prepare("SELECT stocks FROM medicines_tbl WHERE medicine_id = ?");
        $stmt->bind_param("i", $medicine_id);
        $stmt->execute();
        $stmt->bind_result($stocks);
        $stmt->fetch();
        $stmt->close();
        
        if ($stocks >= $quantity) {
            // Update medicine stock
            $stmt = $conn->prepare("UPDATE medicines_tbl SET stocks = stocks - ? WHERE medicine_id = ?");
            $stmt->bind_param("ii", $quantity, $medicine_id);
            $stmt->execute();
            $stmt->close();
            
            // Update request status
            $stmt = $conn->prepare("UPDATE medicine_requests SET status = 'approved', notification_sent = 1, notification_read = 0 WHERE request_id = ?");
            $stmt->bind_param("i", $request_id);
            $stmt->execute();
            $stmt->close();
            
            ob_end_clean();
            echo json_encode(['success' => true, 'message' => 'Request approved and stocks updated successfully!']);
        } else {
            ob_end_clean();
            echo json_encode(['success' => false, 'message' => 'Insufficient stock to approve this request.']);
        }
    } 
    elseif ($action === 'reject') {
        $rejection_reason = isset($_POST['rejection_reason']) ? trim($_POST['rejection_reason']) : '';
        
        if (empty($rejection_reason)) {
            ob_end_clean();
            echo json_encode(['success' => false, 'message' => 'Please provide a reason for rejection.']);
            exit();
        }
        
        // Update request status with rejection reason
        $stmt = $conn->prepare("UPDATE medicine_requests SET status = 'rejected', rejection_reason = ?, notification_sent = 1, notification_read = 0 WHERE request_id = ?");
        $stmt->bind_param("si", $rejection_reason, $request_id);
        $stmt->execute();
        $stmt->close();
        
        ob_end_clean();
        echo json_encode(['success' => true, 'message' => 'Request rejected successfully!']);
    } 
    else {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    }
} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}

$conn->close();
exit();
?>
