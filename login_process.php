<?php
require 'config/db_connect.php';
session_start();

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit();
}

// ========== UNIFIED LOGIN SYSTEM ==========
$identifier = trim($_POST['identifier']);
$password = trim($_POST['password']);

// Log login attempt for debugging
error_log("Login Attempt - Identifier: $identifier, Password Length: " . strlen($password));

// Try to determine if it's a student or admin login
// First, try student login (by Student ID, Email, or Username)
$stmt = $conn->prepare("
    SELECT `user_id`, `student_id`, `password`, `first_name`, `middle_name`, `last_name`, `extension`, 
           `email`, `gender`, `birthdate`, `age`, `birth_place`, `marital_status`, `address`, 
           `religion`, `additional_info`, `department`, `year_level`, `profile_picture`, 
           `eperson1_name`, `eperson1_phone`, `eperson1_relationship`, 
           `eperson2_name`, `eperson2_phone`, `eperson2_relationship`, 
           `datetime_recorded`, `google_id`, `is_google_user`
    FROM `student_tbl` 
    WHERE `student_id` = ? OR `email` = ? OR `first_name` = ?
");
$stmt->bind_param("sss", $identifier, $identifier, $identifier);
$stmt->execute();
$result = $stmt->get_result();

error_log("Login Query - Rows found: " . $result->num_rows);

    if ($result->num_rows > 0) {
        $student = $result->fetch_assoc();

        // Google users can now login with their auto-generated password
        // No need to block them from password login

        // Check if the password matches (supports both plain text and hashed passwords)
        $password_match = false;
        error_log("Password Check - Input: $password, Stored: " . $student['password'] . ", Email: " . $student['email']);
        
        if (password_verify($password, $student['password'])) {
            // Hashed password verification
            $password_match = true;
            error_log("Password Match: Hashed verification successful");
        } elseif ($password === $student['password']) {
            // Plain text password (for backwards compatibility)
            $password_match = true;
            error_log("Password Match: Plain text match successful");
        } else {
            error_log("Password Match: FAILED - No match found");
        }
        
        if ($password_match) {
            // Password matches, set all session variables
            $_SESSION['student_logged_in'] = true;
            $_SESSION['student'] = [
                'logged_in' => true,
                'user_id' => $student['user_id'],
                'student_id' => $student['student_id'],
                'first_name' => $student['first_name'],
                'middle_name' => $student['middle_name'],
                'last_name' => $student['last_name'],
                'extension' => $student['extension'],
                'email' => $student['email'],
                'password' => $student['password'],
                'gender' => $student['gender'],
                'birthdate' => $student['birthdate'],
                'age' => $student['age'],
                'birth_place' => $student['birth_place'],
                'marital_status' => $student['marital_status'],
                'address' => $student['address'],
                'religion' => $student['religion'],
                'additional_info' => $student['additional_info'],
                'department' => $student['department'],
                'year_level' => $student['year_level'],
                'profile_picture' => $student['profile_picture'],
                'eperson1_name' => $student['eperson1_name'],
                'eperson1_phone' => $student['eperson1_phone'],
                'eperson1_relationship' => $student['eperson1_relationship'],
                'eperson2_name' => $student['eperson2_name'],
                'eperson2_phone' => $student['eperson2_phone'],
                'eperson2_relationship' => $student['eperson2_relationship'],
                'datetime_recorded' => $student['datetime_recorded'],
            ];

            $stmt->close();
            $conn->close();

            // Redirect to student dashboard
            header("Location: student_dashboard.php");
            exit();
        } else {
            // Incorrect password
            $_SESSION['error_message'] = "Invalid password.";
        }
    } else {
        // Student not found, try nurse login first
        $stmt->close();
        
        // Try nurse login (nurse_tbl) - check both username and email
        $stmt = $conn->prepare("SELECT `nurse_id`, `nurse_username`, `nurse_password`, `first_name`, `middle_name`, `last_name`, `nurse_position`, `nurse_pic`, `email` 
                                FROM `nurse_tbl` WHERE (`nurse_username` = ? OR `email` = ?) AND `is_active` = 1");
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $nurse = $result->fetch_assoc();

            // Compare plain-text password
            if ($password === $nurse['nurse_password']) {
                // Password matches, set nurse session variables
                $_SESSION['nurse_logged_in'] = true;
                $_SESSION['nurse_id'] = $nurse['nurse_id'];
                $_SESSION['nurse_username'] = $nurse['nurse_username'];
                $_SESSION['nurse_password'] = $nurse['nurse_password'];
                $_SESSION['nurse_name'] = $nurse['first_name'] . ' ' . $nurse['last_name'];
                $_SESSION['nurse_position'] = $nurse['nurse_position'];
                $_SESSION['nurse_pic'] = $nurse['nurse_pic'];
                $_SESSION['nurse_email'] = $nurse['email'];
                
                // Also set admin_* for backward compatibility with existing pages
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $nurse['nurse_id'];
                $_SESSION['admin_username'] = $nurse['nurse_username'];
                $_SESSION['admin_password'] = $nurse['nurse_password'];
                $_SESSION['admin_name'] = $nurse['first_name'] . ' ' . $nurse['last_name'];
                $_SESSION['admin_position'] = $nurse['nurse_position'];
                $_SESSION['admin_pic'] = $nurse['nurse_pic'];

                // Update last login
                $update_login = $conn->prepare("UPDATE `nurse_tbl` SET `last_login` = NOW() WHERE `nurse_id` = ?");
                $update_login->bind_param("i", $nurse['nurse_id']);
                $update_login->execute();
                $update_login->close();

                $stmt->close();
                $conn->close();

                // Redirect to nurse dashboard
                header("Location: nurse/dashboard.php");
                exit();
            } else {
                // Incorrect password
                $_SESSION['error_message'] = "Invalid password.";
            }
        } else {
            // Nurse not found, try admin login (admin_tbl) - check both username and email
            $stmt->close();
            
            $stmt = $conn->prepare("SELECT `admin_id`, `admin_username`, `admin_password`, `first_name`, `middle_name`, `last_name`, `admin_position`, `admin_pic`, `email` 
                                    FROM `admin_tbl` WHERE (`admin_username` = ? OR `email` = ?) AND `is_active` = 1");
            $stmt->bind_param("ss", $identifier, $identifier);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $admin = $result->fetch_assoc();

                // Compare plain-text password
                if ($password === $admin['admin_password']) {
                    // Password matches, set admin session variables
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $admin['admin_id'];
                    $_SESSION['admin_username'] = $admin['admin_username'];
                    $_SESSION['admin_password'] = $admin['admin_password'];
                    $_SESSION['admin_name'] = $admin['first_name'] . ' ' . $admin['last_name'];
                    $_SESSION['admin_position'] = $admin['admin_position'];
                    $_SESSION['admin_pic'] = $admin['admin_pic'];
                    $_SESSION['admin_email'] = $admin['email'];

                    // Update last login
                    $update_login = $conn->prepare("UPDATE `admin_tbl` SET `last_login` = NOW() WHERE `admin_id` = ?");
                    $update_login->bind_param("i", $admin['admin_id']);
                    $update_login->execute();
                    $update_login->close();

                    $stmt->close();
                    $conn->close();

                    // Redirect to admin dashboard
                    header("Location: admin/dashboard.php");
                    exit();
                } else {
                    // Incorrect password
                    $_SESSION['error_message'] = "Invalid password.";
                }
            } else {
                // Neither student, nurse, nor admin found
                $_SESSION['error_message'] = "Invalid credentials. Please check your Student ID/Email/Username and password.";
            }
        }
        
        $stmt->close();
        $conn->close();
        
        // Redirect back to login page with error
        header("Location: login.php");
        exit();
    }

    $stmt->close();
    $conn->close();

    // Redirect back to login page with error
    header("Location: login.php");
    exit();
?>
