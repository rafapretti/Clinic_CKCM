<?php
require '../config/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_POST['student_id'];
    $health_status_name = $_POST['health_status_name'];

    // Set all previous statuses to old
    $update_query = "UPDATE `health_status_tbl` SET `heal_status_status` = 'old' WHERE `student_id` = '$student_id'";
    mysqli_query($conn, $update_query);

    // Insert new status as 'new'
    $insert_query = "INSERT INTO `health_status_tbl` (`student_id`, `health_status_name`, `heal_status_status`, `datetime_created`)
                     VALUES ('$student_id', '$health_status_name', 'new', NOW())";
    if (mysqli_query($conn, $insert_query)) {
        header("Location: monitoring.php?success=3");
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>