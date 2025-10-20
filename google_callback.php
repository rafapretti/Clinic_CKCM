<?php
/**
 * Google OAuth Callback Handler
 * Handles the redirect from Google after user authorization
 */

session_start();
require_once 'config/db_connect.php';
require_once 'config/google_oauth_helper.php';
require_once 'config/google_profile_picture_helper.php';

// Debug: Log all GET parameters
error_log("Google Callback - GET params: " . print_r($_GET, true));

// Check if we have an authorization code
if (!isset($_GET['code'])) {
    // Check if there's an error from Google
    if (isset($_GET['error'])) {
        $_SESSION['error_message'] = "Google authentication error: " . htmlspecialchars($_GET['error']);
        error_log("Google OAuth Error: " . $_GET['error']);
    } else {
        $_SESSION['error_message'] = "Google authentication failed. No authorization code received.";
    }
    header("Location: index.php");
    exit();
}

$code = $_GET['code'];

// Exchange code for access token
$access_token = getGoogleAccessToken($code);

if (!$access_token) {
    $_SESSION['error_message'] = "Failed to get access token from Google.";
    header("Location: index.php");
    exit();
}

// Get user info from Google
$google_user = getGoogleUserInfo($access_token);

if (!$google_user || !isset($google_user['id'])) {
    $_SESSION['error_message'] = "Failed to get user information from Google.";
    header("Location: index.php");
    exit();
}

// Extract user data
$google_id = $google_user['id'];
$email = isset($google_user['email']) ? $google_user['email'] : '';
$first_name = isset($google_user['given_name']) ? $google_user['given_name'] : '';
$last_name = isset($google_user['family_name']) ? $google_user['family_name'] : '';

// Get higher quality profile picture (400x400 instead of default 96x96)
$profile_picture_url = '';
if (isset($google_user['picture'])) {
    // Try multiple URL formats for better compatibility
    $original_url = $google_user['picture'];
    
    // Method 1: Replace size parameter
    $profile_picture_url = str_replace('=s96-c', '=s400-c', $original_url);
    
    // Method 2: If URL doesn't have size parameter, try adding it
    if ($profile_picture_url === $original_url && strpos($original_url, '=s') === false) {
        $profile_picture_url = $original_url . '?sz=400';
    }
    
    error_log("Original Google picture URL: " . $original_url);
    error_log("Modified picture URL: " . $profile_picture_url);
}

// Check if user already exists by google_id
$stmt = $conn->prepare("SELECT * FROM student_tbl WHERE google_id = ?");
$stmt->bind_param("s", $google_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Existing Google user - log them in
    $student = $result->fetch_assoc();
    
    // Update profile picture if it's empty or outdated
    if (empty($student['profile_picture']) && !empty($profile_picture_url)) {
        error_log("Google Callback: Attempting to download profile picture for existing user: " . $google_id);
        $new_profile_pic = downloadGoogleProfilePicture($google_id, $profile_picture_url);
        
        if (!empty($new_profile_pic)) {
            // Update database with new profile picture
            $update_stmt = $conn->prepare("UPDATE student_tbl SET profile_picture = ? WHERE google_id = ?");
            $update_stmt->bind_param("ss", $new_profile_pic, $google_id);
            $update_stmt->execute();
            $update_stmt->close();
            $student['profile_picture'] = $new_profile_pic;
            error_log("Google Callback: Successfully updated profile picture for existing user: " . $google_id);
        } else {
            error_log("Google Callback: Failed to download profile picture for existing user: " . $google_id);
        }
    }
    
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
        'is_google_user' => true
    ];
    
    $stmt->close();
    $conn->close();
    
    header("Location: student_dashboard.php");
    exit();
    
} else {
    // New Google user - check if email already exists (prevent duplicate accounts)
    $stmt_email = $conn->prepare("SELECT * FROM student_tbl WHERE email = ?");
    $stmt_email->bind_param("s", $email);
    $stmt_email->execute();
    $email_result = $stmt_email->get_result();
    
    if ($email_result->num_rows > 0) {
        // Email already exists with regular account
        $_SESSION['error_message'] = "An account with this email already exists. Please login with your student ID and password.";
        $stmt_email->close();
        $conn->close();
        header("Location: index.php");
        exit();
    }
    
    $stmt_email->close();
    
    // Create new student account for Google user
    $student_id = generateGoogleStudentId($conn);
    $password = generateRandomPassword(); // Random password (not used for Google login)
    $middle_name = '';
    $extension = '';
    $gender = ''; // Will be filled in profile completion
    $birthdate = '2000-01-01'; // Default, will be updated in profile
    $age = calculateAge($birthdate);
    $birth_place = '';
    $marital_status = '';
    $address = '';
    $religion = '';
    $additional_info = 'Registered via Google';
    $department = '';
    $year_level = '';
    $profile_picture = ''; // Will download Google profile pic later
    $datetime_recorded = date('Y-m-d H:i:s');
    
    // Download Google profile picture if available
    if (!empty($profile_picture_url)) {
        error_log("Google Callback: Attempting to download profile picture for new user: " . $google_id);
        $profile_picture = downloadGoogleProfilePicture($google_id, $profile_picture_url);
        
        if (!empty($profile_picture)) {
            error_log("Google Callback: Profile picture downloaded successfully: " . $profile_picture);
        } else {
            error_log("Google Callback: Profile picture download failed for Google ID: " . $google_id);
        }
    } else {
        error_log("Google Callback: No profile picture URL available for Google ID: " . $google_id);
    }
    
    // Insert new student
    $insert_stmt = $conn->prepare("
        INSERT INTO student_tbl (
            google_id, oauth_provider, is_google_user,
            student_id, password, first_name, middle_name, last_name, extension,
            email, gender, birthdate, age, birth_place, marital_status, address,
            religion, additional_info, department, year_level, profile_picture,
            eperson1_name, eperson1_phone, eperson1_relationship,
            eperson2_name, eperson2_phone, eperson2_relationship,
            datetime_recorded
        ) VALUES (
            ?, 'google', 1,
            ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?,
            NULL, NULL, NULL,
            NULL, NULL, NULL,
            ?
        )
    ");
    
    $insert_stmt->bind_param(
        "sisssssssisissssss",
        $google_id, $student_id, $password, $first_name, $middle_name, $last_name, $extension,
        $email, $gender, $birthdate, $age, $birth_place, $marital_status, $address,
        $religion, $additional_info, $department, $year_level, $profile_picture,
        $datetime_recorded
    );
    
    if ($insert_stmt->execute()) {
        $new_user_id = $insert_stmt->insert_id;
        
        // Log the new user in
        $_SESSION['student_logged_in'] = true;
        $_SESSION['student'] = [
            'logged_in' => true,
            'user_id' => $new_user_id,
            'student_id' => $student_id,
            'first_name' => $first_name,
            'middle_name' => $middle_name,
            'last_name' => $last_name,
            'extension' => $extension,
            'email' => $email,
            'gender' => $gender,
            'birthdate' => $birthdate,
            'age' => $age,
            'birth_place' => $birth_place,
            'marital_status' => $marital_status,
            'address' => $address,
            'religion' => $religion,
            'additional_info' => $additional_info,
            'department' => $department,
            'year_level' => $year_level,
            'profile_picture' => $profile_picture,
            'eperson1_name' => null,
            'eperson1_phone' => null,
            'eperson1_relationship' => null,
            'eperson2_name' => null,
            'eperson2_phone' => null,
            'eperson2_relationship' => null,
            'datetime_recorded' => $datetime_recorded,
            'is_google_user' => true,
            'profile_incomplete' => true // Flag to show profile completion prompt
        ];
        
        $insert_stmt->close();
        $conn->close();
        
        // Redirect to dashboard with welcome message
        $_SESSION['welcome_message'] = "Welcome! Please complete your profile to access all features.";
        header("Location: student_dashboard.php");
        exit();
        
    } else {
        $_SESSION['error_message'] = "Failed to create account. Please try again.";
        $insert_stmt->close();
        $conn->close();
        header("Location: index.php");
        exit();
    }
}

// Profile picture download function moved to config/google_profile_picture_helper.php
?>
