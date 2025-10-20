<?php
require '../config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $record_type = $_POST['record_type'];
    $student_id = $_POST['student_id'];
    $student_name = $_POST['student_name'];
    $student_department = $_POST['student_department'];
    $chief_complaint = $_POST['chief_complaint'];
    $treatment = $_POST['treatment'];
    $medicine_taken = isset($_POST['medicine_taken']) ? $_POST['medicine_taken'] : [];
    $medicine_taken_str = implode(", ", $medicine_taken);

    // Use PHP's current datetime for record_datetime (Asia/Manila)
    date_default_timezone_set('Asia/Manila');
    $now = date('Y-m-d H:i:s');

    // Corrected SQL: add record_type, remove duplicate student_id, match placeholders
    $stmt = $conn->prepare("INSERT INTO `record_tbl`
        (`record_type`, `student_id`, `record_datetime`, `student_name`, `student_department`, `chief_complaint`, `treatment`, `medicine_taken`)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

    // 8 variables, all strings
    $stmt->bind_param(
        "ssssssss",
        $record_type,
        $student_id,
        $now,
        $student_name,
        $student_department,
        $chief_complaint,
        $treatment,
        $medicine_taken_str
    );

    if ($stmt->execute()) {
        // Reduce the stock of each selected medicine
        if (!empty($medicine_taken)) {
            foreach ($medicine_taken as $medicine_name) {
                $updateStockQuery = "UPDATE medicines_tbl SET stocks = stocks - 1 WHERE medicine_name = ? AND stocks > 0";
                $stockStmt = $conn->prepare($updateStockQuery);
                $stockStmt->bind_param("s", $medicine_name);
                $stockStmt->execute();
                $stockStmt->close();
            }
        }
        header("Location: records.php?status=update_success");
        exit();
    } else {
        echo "Failed to save the record.";
    }

    $stmt->close();
    $conn->close();
}
?>
