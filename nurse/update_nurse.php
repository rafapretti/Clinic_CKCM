<?php
require '../config/db_connect.php';
session_start();

// Check if nurse is logged in, else redirect to login page
if (!isset($_SESSION['nurse_logged_in']) || $_SESSION['nurse_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nurse_id = $_POST['nurse_id'];
    $first_name = $_POST['first_name'];
    $middle_name = $_POST['middle_name'];
    $last_name = $_POST['last_name'];
    $nurse_position = $_POST['nurse_position'];
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $nurse_username = $_POST['nurse_username'];
    $nurse_password = $_POST['nurse_password'];

    // Retrieve current photo from the database
    $current_photo_query = $conn->prepare("SELECT `nurse_pic` FROM `nurse_tbl` WHERE `nurse_id` = ?");
    $current_photo_query->bind_param("i", $nurse_id);
    $current_photo_query->execute();
    $result = $current_photo_query->get_result();
    $current_photo = $result->fetch_assoc()['nurse_pic'];

    // Handle profile picture upload
    $nurse_pic = $_FILES['nurse_pic']['name'];
    $upload_dir = '../admin_pic/';
    $upload_file = $upload_dir . basename($nurse_pic);
    $upload_success = true;

    if (!empty($nurse_pic)) {
        // Validate and move uploaded file
        $file_type = strtolower(pathinfo($upload_file, PATHINFO_EXTENSION));
        if (in_array($file_type, ['jpg', 'jpeg', 'png'])) {
            if (!move_uploaded_file($_FILES['nurse_pic']['tmp_name'], $upload_file)) {
                $upload_success = false;
            }
        } else {
            $upload_success = false;
        }
    } else {
        // If no new photo is uploaded, keep the current photo
        $nurse_pic = $current_photo;
    }

    // Update the nurse details in the database
    $query = $conn->prepare(
        "UPDATE `nurse_tbl` SET 
            `first_name` = ?, 
            `middle_name` = ?, 
            `last_name` = ?, 
            `nurse_position` = ?, 
            `email` = ?,
            `phone` = ?,
            `nurse_username` = ?, 
            `nurse_password` = ?, 
            `nurse_pic` = ? 
        WHERE `nurse_id` = ?"
    );
    $query->bind_param(
        "sssssssssi",
        $first_name,
        $middle_name,
        $last_name,
        $nurse_position,
        $email,
        $phone,
        $nurse_username,
        $nurse_password,
        $nurse_pic,
        $nurse_id
    );

    if ($query->execute()) {
        // Success - Update session variables
        $_SESSION['nurse_name'] = $first_name . ' ' . $last_name;
        $_SESSION['nurse_username'] = $nurse_username;
        $_SESSION['nurse_position'] = $nurse_position;
        $_SESSION['nurse_pic'] = $nurse_pic;
        $_SESSION['nurse_email'] = $email;
        
        // Also update admin_* for backward compatibility
        $_SESSION['admin_name'] = $first_name . ' ' . $last_name;
        $_SESSION['admin_username'] = $nurse_username;
        $_SESSION['admin_position'] = $nurse_position;
        $_SESSION['admin_pic'] = $nurse_pic;
        
        $_SESSION['message'] = "Nurse details updated successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        // Error
        $_SESSION['message'] = "Failed to update nurse details!";
        $_SESSION['message_type'] = "error";
    }

    header("Location: nurse_settings.php");
    exit();
}
?>
