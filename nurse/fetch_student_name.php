<?php
require '../config/db_connect.php';
header('Content-Type: application/json');
$student_id = $_GET['student_id'] ?? '';
if (!$student_id) {
    echo json_encode(['name' => null]);
    exit;
}
$stmt = $conn->prepare('SELECT first_name, middle_name, last_name, extension FROM student_tbl WHERE student_id = ?');
$stmt->bind_param('s', $student_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $full_name = $row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'] . ' ' . $row['extension'];
    $full_name = trim(preg_replace('/\s+/', ' ', $full_name));
    echo json_encode(['name' => $full_name]);
} else {
    echo json_encode(['name' => null]);
}
