<?php
require '../config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_POST['student_id'];
    $name = $_POST['medical_history_name'];
    $desc = $_POST['medical_history_description'];
    $meds = $_POST['medications'];

    $insert = "INSERT INTO medical_history_tbl (student_id, medical_history_name, medical_history_description, medications, datetime_created, history_status)
               VALUES ('$student_id', '$name', '$desc', '$meds', NOW(), 'active')";
    if (mysqli_query($conn, $insert)) {
        header("Location: monitoring.php?success=2");
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>