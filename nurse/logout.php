<?php
session_start();

// Check if the nurse is logged in
if (isset($_SESSION['nurse_logged_in']) && $_SESSION['nurse_logged_in'] === true) {
    // Unset session variables specific to the logged-in nurse
    unset($_SESSION['nurse_logged_in']);
    unset($_SESSION['nurse_id']);
    unset($_SESSION['nurse_username']);
    unset($_SESSION['nurse_password']);
    unset($_SESSION['nurse_name']);
    unset($_SESSION['nurse_position']);
    unset($_SESSION['nurse_pic']);
    unset($_SESSION['nurse_email']);
    
    // Also unset admin_* for backward compatibility
    unset($_SESSION['admin_logged_in']);
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_username']);
    unset($_SESSION['admin_password']);
    unset($_SESSION['admin_name']);
    unset($_SESSION['admin_position']);
    unset($_SESSION['admin_pic']);
    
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
