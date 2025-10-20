<?php
/**
 * Google OAuth Helper Functions
 * Pure PHP implementation (no external libraries needed)
 */

require_once 'google_config.php';

/**
 * Generate Google OAuth login URL
 */
function getGoogleLoginUrl() {
    $params = [
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => GOOGLE_SCOPES,
        'access_type' => 'online',
        'prompt' => 'select_account'
    ];
    
    return GOOGLE_AUTH_URL . '?' . http_build_query($params);
}

/**
 * Exchange authorization code for access token
 */
function getGoogleAccessToken($code) {
    $params = [
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code'
    ];
    
    error_log("Google Token Request - Redirect URI: " . GOOGLE_REDIRECT_URI);
    
    $ch = curl_init(GOOGLE_TOKEN_URL);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For localhost testing
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    error_log("Google Token Response - HTTP Code: $http_code, Response: $response");
    
    if ($http_code !== 200) {
        return false;
    }
    
    $data = json_decode($response, true);
    return isset($data['access_token']) ? $data['access_token'] : false;
}

/**
 * Get user info from Google using access token
 */
function getGoogleUserInfo($access_token) {
    $ch = curl_init(GOOGLE_USERINFO_URL);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $access_token
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For localhost testing
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200) {
        return false;
    }
    
    return json_decode($response, true);
}

/**
 * Generate random student ID for Google users
 * Format: 9XXXXX (starts with 9 to differentiate from regular IDs)
 */
function generateGoogleStudentId($conn) {
    do {
        $student_id = 900000 + rand(0, 99999); // Range: 900000-999999
        $check = $conn->query("SELECT student_id FROM student_tbl WHERE student_id = $student_id");
    } while ($check->num_rows > 0);
    
    return $student_id;
}

/**
 * Generate random password for Google users (not used for login, just for DB)
 */
function generateRandomPassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $password;
}

/**
 * Calculate age from birthdate
 */
function calculateAge($birthdate) {
    if (empty($birthdate)) return 0;
    $dob = new DateTime($birthdate);
    $now = new DateTime();
    return $now->diff($dob)->y;
}
?>
