<?php
session_start();

// Check if the admin is logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    // Unset session variables specific to the logged-in admin
    unset($_SESSION['admin_logged_in']);
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_username']);
    unset($_SESSION['admin_password']);
    unset($_SESSION['admin_name']);
    unset($_SESSION['admin_position']);
    unset($_SESSION['admin_pic']);
    unset($_SESSION['admin_email']);
    
    // Destroy the session completely
    session_destroy();
    
    // Redirect to login page
    header("Location: ../login.php");
    exit();
} else {
    // If not logged in, redirect to login page
    header("Location: ../login.php");
    exit();
}
?>
