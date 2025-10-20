<?php
require_once 'dbconnect.php';
require_once 'vendor/autoload.php';
require_once 'config/google-config.php';
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$client = new Google_Client();
$client->setClientId(GOOGLE_CLIENT_ID);
$client->setClientSecret(GOOGLE_CLIENT_SECRET);
$client->setRedirectUri(GOOGLE_REDIRECT_URI);
$client->addScope("email");
$client->addScope("profile");

if (isset($_GET['code'])) {
    try {
        $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
        $client->setAccessToken($token);
        
        $google_oauth = new Google_Service_Oauth2($client);
        $google_account_info = $google_oauth->userinfo->get();
        $email = $google_account_info->email;
        
        // Verify email domain
        $domain = substr(strrchr($email, "@"), 1);
        if ($domain !== 'ckcm.edu.ph') {
            $_SESSION['message'] = "Only email addresses from ckcm.edu.ph domain are allowed.";
            header('Location: login.php');
            exit();
        }
        
        // Check if user exists in either students or admin_users table
        $sql = "SELECT s.*, sy.status as school_year_status 
                FROM students s 
                LEFT JOIN school_years sy ON s.syId = sy.syId 
                WHERE s.email = ?";
        $stmt = $con->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Existing student login
            $row = $result->fetch_assoc();
            
            // Check if student is enrolled in the current active school year
            $checkSql = "SELECT s.studentId 
                        FROM students s 
                        JOIN school_years sy ON s.syId = sy.syId 
                        WHERE s.studentId = ? AND sy.status = 'Active'";
            $checkStmt = $con->prepare($checkSql);
            $checkStmt->bind_param("i", $row['studentId']);
            $checkStmt->execute();
            $enrollmentCheck = $checkStmt->get_result();
            
            if ($enrollmentCheck->num_rows === 0) {
                $_SESSION['message'] = "Your account is not enrolled for the current school year.<br>Please contact the registrar's office.";
                header('Location: login.php');
                exit();
            }
            
            $_SESSION['userId'] = $row['studentId'];
            $_SESSION['studentNumber'] = $row['studentNumber'];
            $_SESSION['email'] = $row['email'];
            $_SESSION['firstName'] = $row['fname'];
            $_SESSION['lastName'] = $row['lname'];
            $_SESSION['programId'] = $row['programId'];
            $_SESSION['yearLevelId'] = $row['yLId'];
            $_SESSION['userType'] = 'student';
            
            // Update last login time
            $updateSql = "UPDATE students SET lastLogin = NOW() WHERE studentId = ?";
            $updateStmt = $con->prepare($updateSql);
            $updateStmt->bind_param("i", $row['studentId']);
            $updateStmt->execute();
            $updateStmt->close();
            
            header('Location: studentboard.php');
            exit();
        } else {
            // Check admin_users table
            $sql = "SELECT * FROM admin_users WHERE email = ?";
            $stmt = $con->prepare($sql);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                // Admin login
                $row = $result->fetch_assoc();
                if ($row['status'] !== 'Active') {
                    $_SESSION['message'] = "Your account is deactivated. Please contact the system administrator.";
                    header('Location: login.php');
                    exit();
                }
                
                $_SESSION['userId'] = $row['adminId'];
                $_SESSION['adminNumber'] = $row['adminNumber'];
                $_SESSION['firstName'] = $row['fname'];
                $_SESSION['lastName'] = $row['lname'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['userType'] = 'admin';
                $_SESSION['role'] = $row['role'];
                
                header('Location: adminboard.php');
                exit();
            } else {
                // New user - Store registration data in session
                $emailParts = explode('@', $email);
                $studentNumber = $emailParts[0];
                
                // Get profile picture URL from Google with higher quality
                $profilePicture = null;
                if (isset($google_account_info->picture)) {
                    // Try to get higher resolution (remove the size parameter if it exists)
                    $profilePicture = str_replace('=s96-c', '=s400-c', $google_account_info->picture);
                }
                
                // Debug: Log the Google account info
                error_log("Google Account Info: " . print_r([
                    'email' => $email,
                    'givenName' => $google_account_info->givenName,
                    'familyName' => $google_account_info->familyName,
                    'picture' => $profilePicture
                ], true));
                
                $_SESSION['temp_registration'] = [
                    'studentNumber' => $studentNumber,
                    'email' => $email,
                    'firstName' => $google_account_info->givenName,
                    'lastName' => $google_account_info->familyName,
                    'profilePicture' => $profilePicture  // Store the profile picture URL
                ];
                
                // Debug: Log the session data
                error_log("Session Data: " . print_r($_SESSION['temp_registration'], true));

                // Redirect to confirmation page
                header('Location: confirm_registration.php');
                exit();
            }
        }
    } catch (Exception $e) {
        error_log("Google Login Error: " . $e->getMessage());
        $_SESSION['message'] = "Login error: " . $e->getMessage();
        header('Location: login.php');
        exit();
    }
} else {
    header('Location: login.php');
    exit();
}
?>
