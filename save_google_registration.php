<?php
/**
 * Save Google Registration
 * Processes the registration form for Google Sign-In users
 */

session_start();
require_once 'config/db_connect.php';
require_once 'config/google_profile_picture_helper.php';

// Check if user has pending Google registration
if (!isset($_SESSION['google_registration_pending']) || !isset($_SESSION['google_data'])) {
    $_SESSION['error_message'] = "Unauthorized access.";
    header("Location: index.php");
    exit();
}

// Validate POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['error_message'] = "Invalid request method.";
    header("Location: google_register.php");
    exit();
}

// Get Google data from session
$google_data = $_SESSION['google_data'];
$google_id = $google_data['google_id'];
$google_email = $google_data['email'];
$google_first_name = $google_data['first_name'];
$google_last_name = $google_data['last_name'];
$profile_picture = $google_data['profile_picture'] ?? ''; // Empty string if not set or download failed
$profile_picture_url = $google_data['profile_picture_url'] ?? ''; // Original Google URL

// Get form data
$student_id = isset($_POST['student_id']) ? intval($_POST['student_id']) : 0;
$middle_name = isset($_POST['middle_name']) ? trim($_POST['middle_name']) : '';
$extension = isset($_POST['extension']) ? trim($_POST['extension']) : '';

// Use Google data for first_name, last_name, and email (from session, not form)
$first_name = $google_first_name;
$last_name = $google_last_name;
$email = $google_email;

// Auto-generate password based on first name length
$password = '';
if (!empty($first_name)) {
    $words = preg_split('/\s+/', $first_name);
    $namepart = '';
    
    // Get first word of first name
    if (count($words) > 0) {
        $namepart = strtolower($words[0]);
    }
    
    // Generate password: full firstname + numbers equal to name length
    $numbersNeeded = strlen($namepart);
    $numbers = '';
    for ($i = 0; $i < $numbersNeeded; $i++) {
        $numbers .= (($i % 9) + 1); // Cycles through 1-9
    }
    $password = $namepart . $numbers;
}
$gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
$birthdate = isset($_POST['birthdate']) ? trim($_POST['birthdate']) : '';

// Calculate age from birthdate (server-side calculation)
$age = 0;
if (!empty($birthdate)) {
    $birth_date_obj = new DateTime($birthdate);
    $today = new DateTime();
    $age = $today->diff($birth_date_obj)->y;
}

$birth_place = isset($_POST['birth_place']) ? trim($_POST['birth_place']) : '';
$address = isset($_POST['address']) ? trim($_POST['address']) : '';
$religion = isset($_POST['religion']) ? trim($_POST['religion']) : '';
// If "Others" is selected, use the religion_others field value
if ($religion === 'Others' && isset($_POST['religion_others']) && !empty(trim($_POST['religion_others']))) {
    $religion = trim($_POST['religion_others']);
}
$marital_status = isset($_POST['marital_status']) ? trim($_POST['marital_status']) : '';
$department = isset($_POST['department']) ? trim($_POST['department']) : '';
$year_level = isset($_POST['year_level']) ? trim($_POST['year_level']) : '';
$additional_info = isset($_POST['additional_info']) ? trim($_POST['additional_info']) : '';

// Emergency contacts
$eperson1_name = isset($_POST['eperson1_name']) ? trim($_POST['eperson1_name']) : '';
$eperson1_phone = isset($_POST['eperson1_phone']) ? trim($_POST['eperson1_phone']) : '';
$eperson1_relationship = isset($_POST['eperson1_relationship']) ? trim($_POST['eperson1_relationship']) : '';
$eperson2_name = isset($_POST['eperson2_name']) ? trim($_POST['eperson2_name']) : null;
$eperson2_phone = isset($_POST['eperson2_phone']) ? trim($_POST['eperson2_phone']) : null;
$eperson2_relationship = isset($_POST['eperson2_relationship']) ? trim($_POST['eperson2_relationship']) : null;

// Validate required fields
if (empty($student_id) || empty($password) || empty($first_name) || empty($last_name) || 
    empty($email) || empty($gender) || empty($birthdate) || empty($birth_place) || 
    empty($address) || empty($religion) || empty($marital_status) || empty($department) || 
    empty($year_level) || empty($eperson1_name) || empty($eperson1_phone) || empty($eperson1_relationship)) {
    
    $_SESSION['error_message'] = "Please fill in all required fields.";
    header("Location: google_register.php");
    exit();
}

// Check if student_id already exists
$check_id_stmt = $conn->prepare("SELECT student_id FROM student_tbl WHERE student_id = ?");
$check_id_stmt->bind_param("i", $student_id);
$check_id_stmt->execute();
$id_result = $check_id_stmt->get_result();

if ($id_result->num_rows > 0) {
    $_SESSION['error_message'] = "This Student ID is already taken. Please use a different one.";
    $check_id_stmt->close();
    header("Location: google_register.php");
    exit();
}
$check_id_stmt->close();

// Re-attempt profile picture download if it failed during OAuth callback
if (empty($profile_picture) && !empty($profile_picture_url)) {
    error_log("Save Google Registration: Profile picture missing, attempting re-download for Google ID: " . $google_id);
    $profile_picture = downloadGoogleProfilePicture($google_id, $profile_picture_url);
    
    if (!empty($profile_picture)) {
        error_log("Save Google Registration: Profile picture re-download successful: " . $profile_picture);
    } else {
        error_log("Save Google Registration: Profile picture re-download failed for Google ID: " . $google_id);
    }
}

// Insert new student record
$datetime_recorded = date('Y-m-d H:i:s');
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
        ?, ?, ?,
        ?, ?, ?,
        ?
    )
");

if (!$insert_stmt) {
    error_log("Save Google Registration: Failed to prepare insert statement - " . $conn->error);
    $_SESSION['error_message'] = "Database error. Please try again.";
    header("Location: google_register.php");
    exit();
}

$insert_stmt->bind_param(
    "sisssssssssissssssssssssss",
    $google_id, $student_id, $password, $first_name, $middle_name, $last_name, $extension,
    $email, $gender, $birthdate, $age, $birth_place, $marital_status, $address,
    $religion, $additional_info, $department, $year_level, $profile_picture,
    $eperson1_name, $eperson1_phone, $eperson1_relationship,
    $eperson2_name, $eperson2_phone, $eperson2_relationship,
    $datetime_recorded
);

if ($insert_stmt->execute()) {
    $new_user_id = $insert_stmt->insert_id;
    error_log("Save Google Registration: Profile completed successfully - User ID: $new_user_id, Student ID: $student_id");
    
    // Set session data for logged-in student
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
        'eperson1_name' => $eperson1_name,
        'eperson1_phone' => $eperson1_phone,
        'eperson1_relationship' => $eperson1_relationship,
        'eperson2_name' => $eperson2_name,
        'eperson2_phone' => $eperson2_phone,
        'eperson2_relationship' => $eperson2_relationship,
        'datetime_recorded' => $datetime_recorded,
        'is_google_user' => true
    ];
    
    // Clear Google registration pending flags
    unset($_SESSION['google_registration_pending']);
    unset($_SESSION['google_data']);
    
    $insert_stmt->close();
    $conn->close();
    
    $_SESSION['success_message'] = "Registration completed successfully! Welcome to CKCM Clinic.";
    header("Location: student_dashboard.php");
    exit();
    
} else {
    error_log("Save Google Registration: Failed to insert profile - " . $insert_stmt->error);
    $_SESSION['error_message'] = "Failed to save registration. Please try again.";
    $insert_stmt->close();
    $conn->close();
    header("Location: google_register.php");
    exit();
}
?>
