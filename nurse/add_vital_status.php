<?php
require '../config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_POST['student_id'];
    $blood_pressure = $_POST['blood_pressure'];
    $temperature = $_POST['temperature'];
    $pulse_rate = $_POST['pulse_rate'];
    $respiratory_rate = $_POST['respiratory_rate'];
    $height = $_POST['height'];
    $weight = $_POST['weight'];

    // Update all previous entries for the student to "old"
    $update_query = "UPDATE `vital_tbl` SET `vital_status` = 'old' WHERE `student_id` = '$student_id'";
    mysqli_query($conn, $update_query);

    // Insert the new entry with "new" status
    $insert_query = "INSERT INTO `vital_tbl` (`student_id`, `blood_pressure`, `temperature`, `pulse_rate`, `respiratory_rate`, `height`, `weight`, `datetime_created`, `vital_status`) 
                     VALUES ('$student_id', '$blood_pressure', '$temperature', '$pulse_rate', '$respiratory_rate', '$height', '$weight', NOW(), 'new')";

    if (mysqli_query($conn, $insert_query)) {
        header("Location: monitoring.php?success=1");
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>