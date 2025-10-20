<?php
require 'config/db_connect.php';
session_start();

header('Content-Type: application/json');

// Check if student is logged in
if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_SESSION['student']['student_id'];
    
    // Handle single request_id (backward compatibility)
    if (isset($_POST['request_id'])) {
        $request_id = intval($_POST['request_id']);
        
        $stmt = $conn->prepare("UPDATE medicine_requests SET notification_read = 1 WHERE request_id = ? AND student_id = ?");
        $stmt->bind_param("is", $request_id, $student_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Notification marked as read']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update notification']);
        }
        
        $stmt->close();
    }
    // Handle multiple request_ids
    elseif (isset($_POST['request_ids'])) {
        $request_ids = explode(',', $_POST['request_ids']);
        $request_ids = array_map('intval', $request_ids);
        
        if (count($request_ids) > 0) {
            $placeholders = implode(',', array_fill(0, count($request_ids), '?'));
            $types = str_repeat('i', count($request_ids)) . 's';
            
            $sql = "UPDATE medicine_requests SET notification_read = 1 WHERE request_id IN ($placeholders) AND student_id = ?";
            $stmt = $conn->prepare($sql);
            
            // Bind parameters dynamically
            $params = $request_ids;
            $params[] = $student_id;
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'All notifications marked as read']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update notifications']);
            }
            
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'No request IDs provided']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
    }
    
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
