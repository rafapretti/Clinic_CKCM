<?php
require_once 'config/db_connect.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    echo json_encode([]);
    exit();
}
$student_id = $_SESSION['student']['student_id'] ?? null;
if (!$student_id) {
    echo json_encode([]);
    exit();
}
$today = date('Y-m-d');
$sql = "SELECT medicine_id, status FROM medicine_requests WHERE student_id = ? AND DATE(requested_at) = ? ORDER BY requested_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('is', $student_id, $today);
$stmt->execute();
$result = $stmt->get_result();
$data = [];
while ($row = $result->fetch_assoc()) {
    if (!isset($data[$row['medicine_id']])) {
        $data[$row['medicine_id']] = [
            'status' => $row['status']
        ];
    }
}
echo json_encode($data);
$stmt->close();
$conn->close();
?>
