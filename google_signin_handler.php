<?php
/**
 * Google Sign-In Handler (Enhanced Implementation)
 * Uses Google Identity Services with robust error handling and security
 * 
 * @version 2.0
 * @author CKCM Clinic System
 */

session_start();
require_once 'config/db_connect.php';
require_once 'config/google_profile_picture_helper.php';

// Enable error logging for debugging
error_log("Google Sign-In Handler: Request received");

// Validate POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = "Invalid request method.";
    header("Location: index.php");
    exit();
}

// Get the credential token from POST
if (!isset($_POST['credential']) || empty($_POST['credential'])) {
    error_log("Google Sign-In Handler: No credential received");
    $_SESSION['error_message'] = "No Google credential received. Please try again.";
    header("Location: index.php");
    exit();
}

$credential = trim($_POST['credential']);

// Decode the JWT token to get user info
// JWT has 3 parts separated by dots: header.payload.signature
$parts = explode('.', $credential);
if (count($parts) !== 3) {
    error_log("Google Sign-In Handler: Invalid JWT format");
    $_SESSION['error_message'] = "Invalid Google credential format. Please try again.";
    header("Location: index.php");
    exit();
}

// Decode the payload (middle part) with proper padding
$payload_encoded = $parts[1];
// Add padding if needed
$payload_encoded = str_pad(strtr($payload_encoded, '-_', '+/'), strlen($payload_encoded) % 4, '=', STR_PAD_RIGHT);
$payload = json_decode(base64_decode($payload_encoded), true);

if (!$payload || !isset($payload['sub'])) {
    error_log("Google Sign-In Handler: Failed to decode payload");
    $_SESSION['error_message'] = "Failed to decode Google credential. Please try again.";
    header("Location: index.php");
    exit();
}

// Extract user data from Google
$google_id = $payload['sub'];
$email = isset($payload['email']) ? trim($payload['email']) : '';
$first_name = isset($payload['given_name']) ? trim($payload['given_name']) : '';
$last_name = isset($payload['family_name']) ? trim($payload['family_name']) : '';
$full_name = isset($payload['name']) ? trim($payload['name']) : "$first_name $last_name";
$profile_picture_url = isset($payload['picture']) ? $payload['picture'] : '';
$email_verified = isset($payload['email_verified']) ? $payload['email_verified'] : false;

// FALLBACK: If Google doesn't provide picture URL, construct it from Google ID
// Google profile pictures follow the pattern: https://lh3.googleusercontent.com/a/[GOOGLE_ID]
if (empty($profile_picture_url) && !empty($google_id)) {
    // Try multiple URL patterns
    $constructed_urls = [
        "https://lh3.googleusercontent.com/a/{$google_id}=s400-c",
        "https://lh3.googleusercontent.com/a-/{$google_id}=s400-c",
        "https://lh3.googleusercontent.com/a/{$google_id}",
    ];
    
    // Use the first pattern by default
    $profile_picture_url = $constructed_urls[0];
    error_log("Google Sign-In Handler: Picture URL not in JWT, constructed from Google ID");
    error_log("Google Sign-In Handler: Will try multiple URL patterns during download");
}

// Log the extracted data for debugging
error_log("=== GOOGLE SIGN-IN DEBUG ===");
error_log("Email: $email");
error_log("Name: $full_name");
error_log("Google ID: $google_id");
error_log("Email Verified: " . ($email_verified ? 'Yes' : 'No'));
error_log("Profile Picture URL from JWT: " . (isset($payload['picture']) ? $payload['picture'] : 'NOT IN JWT'));
error_log("Final Profile Picture URL: " . ($profile_picture_url ?: 'EMPTY'));
error_log("Full JWT Payload: " . json_encode($payload));
error_log("=== END DEBUG ===");

// Security: Verify email is verified
if (!$email_verified) {
    error_log("Google Sign-In Handler: Email not verified");
    $_SESSION['error_message'] = "Please use a verified Google account.";
    header("Location: index.php");
    exit();
}

// Validate required fields
if (empty($email) || empty($google_id)) {
    error_log("Google Sign-In Handler: Missing required fields");
    $_SESSION['error_message'] = "Missing required information from Google. Please try again.";
    header("Location: index.php");
    exit();
}

// Restrict to @ckcm.edu.ph emails only
if (!str_ends_with(strtolower($email), '@ckcm.edu.ph')) {
    error_log("Google Sign-In Handler: Invalid email domain - $email");
    $_SESSION['error_message'] = "Only @ckcm.edu.ph email addresses are allowed to sign in.";
    header("Location: index.php");
    exit();
}

// Check if user already exists by google_id
$stmt = $conn->prepare("SELECT * FROM student_tbl WHERE google_id = ?");
$stmt->bind_param("s", $google_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Existing Google user - log them in
    $student = $result->fetch_assoc();
    
    error_log("Google Sign-In Handler: Existing user found - Student ID: " . $student['student_id']);
    
    // Update last login timestamp (optional)
    $update_stmt = $conn->prepare("UPDATE student_tbl SET datetime_recorded = NOW() WHERE user_id = ?");
    $update_stmt->bind_param("i", $student['user_id']);
    $update_stmt->execute();
    $update_stmt->close();
    
    // Set session variables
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
    
    $_SESSION['success_message'] = "Welcome back, " . htmlspecialchars($student['first_name']) . "!";
    error_log("Google Sign-In Handler: Login successful, redirecting to dashboard");
    header("Location: student_dashboard.php");
    exit();
    
} else {
    // New Google user - check if email already exists
    error_log("Google Sign-In Handler: New user, checking if email exists");
    
    $stmt_email = $conn->prepare("SELECT * FROM student_tbl WHERE email = ?");
    $stmt_email->bind_param("s", $email);
    $stmt_email->execute();
    $email_result = $stmt_email->get_result();
    
    if ($email_result->num_rows > 0) {
        error_log("Google Sign-In Handler: Email already exists in database");
        $_SESSION['error_message'] = "An account with this email already exists. Please login with your student ID and password.";
        $stmt_email->close();
        $conn->close();
        header("Location: index.php");
        exit();
    }
    
    $stmt_email->close();
    
    // Download profile picture from Google using new helper
    $profile_picture = '';
    if (!empty($profile_picture_url)) {
        error_log("=== PROFILE PICTURE DOWNLOAD ATTEMPT ===");
        error_log("Google ID: $google_id");
        error_log("Picture URL: $profile_picture_url");
        
        $profile_picture = downloadGoogleProfilePicture($google_id, $profile_picture_url);
        
        if (!empty($profile_picture)) {
            error_log("✅ SUCCESS: Profile picture downloaded: $profile_picture");
            error_log("File should be at: student_pic/$profile_picture");
        } else {
            error_log("❌ FAILED: Profile picture download failed");
            error_log("Will retry during registration save");
        }
        error_log("=== END DOWNLOAD ATTEMPT ===");
    } else {
        error_log("⚠️ WARNING: No profile picture URL available for download");
    }
    
    // Store Google data in session - DO NOT insert into database yet
    // User must complete registration form first
    $_SESSION['google_registration_pending'] = true;
    $_SESSION['google_data'] = [
        'google_id' => $google_id,
        'email' => $email,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'profile_picture' => $profile_picture,
        'profile_picture_url' => $profile_picture_url // Store original URL for re-download attempts
    ];
    
    $conn->close();
    
    $_SESSION['welcome_message'] = "Welcome to CKCM Clinic, " . htmlspecialchars($first_name) . "! Please complete your profile to continue.";
    error_log("Google Sign-In Handler: New user, redirecting to registration form");
    header("Location: google_register.php");
    exit();
}

// Profile picture download function moved to config/google_profile_picture_helper.php
?>
