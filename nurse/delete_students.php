<?php
require '../config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['student_ids']) && is_array($_POST['student_ids'])) {
    $student_ids = $_POST['student_ids'];
    $placeholders = implode(',', array_fill(0, count($student_ids), '?'));
    $types = str_repeat('s', count($student_ids));

    $stmt = $conn->prepare("DELETE FROM student_tbl WHERE student_id IN ($placeholders)");
    if ($stmt) {
        $stmt->bind_param($types, ...$student_ids);
        $stmt->execute();
        $stmt->close();
        header('Location: students.php?status=delete_success');
        exit();
    } else {
        header('Location: students.php?status=delete_error');
        exit();
    }
} else {
    header('Location: students.php?status=delete_error');
    exit();
}
?>
