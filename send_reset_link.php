<?php
/**
 * Improved Password Reset Link Sender
 * Features: Rate limiting, multi-role support, better security, enhanced email templates
 */

// Clean output buffer - CRITICAL for JSON response
while (ob_get_level()) {
    ob_end_clean();
}
ob_start();

session_start();

// Error handling configuration
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set JSON header BEFORE any output
header('Content-Type: application/json; charset=UTF-8');

// Database connection
try {
    require_once 'config/db_connect.php';
} catch (Exception $e) {
    ob_clean();
    logError("DB Connection Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database connection failed. Please try again later.']);
    exit;
}

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Enhanced logging function
function logError($message) {
    $log_file = __DIR__ . '/logs/password_reset.log';
    $log_dir = dirname($log_file);
    
    if (!is_dir($log_dir)) {
        @mkdir($log_dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $log_message = "[$timestamp] [IP: $ip] $message" . PHP_EOL;
    @file_put_contents($log_file, $log_message, FILE_APPEND);
}

// Rate limiting function
function checkRateLimit($email, $conn) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $time_window = 300; // 5 minutes
    $max_attempts = 3;
    
    // Check attempts by email
    $stmt = $conn->prepare("SELECT COUNT(*) as attempts, MAX(created_at) as last_attempt 
                           FROM password_resets 
                           WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)");
    $stmt->bind_param("si", $email, $time_window);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if ($result['attempts'] >= $max_attempts) {
        $last_attempt = strtotime($result['last_attempt']);
        $wait_time = $time_window - (time() - $last_attempt);
        return [
            'allowed' => false,
            'wait_time' => max(0, $wait_time),
            'message' => "Too many reset attempts. Please wait " . ceil($wait_time / 60) . " minutes before trying again."
        ];
    }
    
    return ['allowed' => true];
}

// Initialize database tables
function initializeTables($conn) {
    // Create password_resets table if not exists
    $table_check = $conn->query("SHOW TABLES LIKE 'password_resets'");
    if ($table_check->num_rows == 0) {
        $create_table = "CREATE TABLE password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL,
            token VARCHAR(255) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            ip_address VARCHAR(45),
            user_agent TEXT,
            INDEX idx_email (email),
            INDEX idx_token (token),
            INDEX idx_expires (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        if (!$conn->query($create_table)) {
            logError("Failed to create password_resets table: " . $conn->error);
            return false;
        }
    }
    
    // Clean up expired tokens
    $conn->query("DELETE FROM password_resets WHERE expires_at < NOW()");
    
    return true;
}

// Main execution
logError("Password reset request initiated");

// Validate and sanitize input
$email = trim($_POST['email'] ?? '');

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Please enter your email address']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
    exit;
}

// Initialize tables
if (!initializeTables($conn)) {
    echo json_encode(['success' => false, 'message' => 'System error. Please contact administrator.']);
    exit;
}

// Check rate limiting
$rate_check = checkRateLimit($email, $conn);
if (!$rate_check['allowed']) {
    logError("Rate limit exceeded for email: $email");
    echo json_encode([
        'success' => false, 
        'message' => $rate_check['message'],
        'wait_time' => $rate_check['wait_time']
    ]);
    exit;
}

logError("Looking up email: $email");

// Check if email exists in user_tbl (supports multi-role system)
$stmt = $conn->prepare("SELECT user_id, first_name, last_name, email, role FROM user_tbl WHERE email = ? LIMIT 1");
if (!$stmt) {
    // Fallback to student_tbl if user_tbl doesn't exist
    $stmt = $conn->prepare("SELECT student_id as user_id, first_name, last_name, email, 'student' as role FROM student_tbl WHERE email = ? LIMIT 1");
}

if (!$stmt) {
    logError("Database error: " . $conn->error);
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
    exit;
}

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    logError("Email not found: $email");
    // For security, don't reveal if email exists
    echo json_encode([
        'success' => true, 
        'message' => 'If your email is registered, you will receive a password reset link shortly. Please check your inbox and spam folder.'
    ]);
    exit;
}

// Generate secure token
$token = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

// Delete old tokens for this email
$conn->query("DELETE FROM password_resets WHERE email = '" . $conn->real_escape_string($email) . "'");

// Insert new token
$stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
if (!$stmt) {
    logError("Database error: " . $conn->error);
    echo json_encode(['success' => false, 'message' => 'Failed to create reset token']);
    exit;
}

$stmt->bind_param("sssss", $email, $token, $expires, $ip_address, $user_agent);
if (!$stmt->execute()) {
    logError("Failed to store reset token: " . $stmt->error);
    echo json_encode(['success' => false, 'message' => 'Failed to create reset token']);
    exit;
}
$stmt->close();

// Create reset link
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$reset_link = "$protocol://$host/ckcmclinic/reset_password.php?token=$token";

logError("Sending reset email to: $email");

// Determine user role display name
$role_names = [
    'student' => 'Student',
    'teaching_staff' => 'Teaching Staff',
    'faculty' => 'Faculty',
    'department_head' => 'Department Head'
];
$role_display = $role_names[$user['role']] ?? 'User';

// Enhanced HTML Email Template
$message = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Password Reset Request</title>
</head>
<body style='margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, \"Helvetica Neue\", Arial, sans-serif; background-color: #f7fafc;'>
    <table width='100%' cellpadding='0' cellspacing='0' style='background-color: #f7fafc; padding: 40px 20px;'>
        <tr>
            <td align='center'>
                <table width='600' cellpadding='0' cellspacing='0' style='background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); overflow: hidden;'>
                    <!-- Header -->
                    <tr>
                        <td style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px 30px; text-align: center;'>
                            <h1 style='margin: 0; color: #ffffff; font-size: 28px; font-weight: 700;'>🔐 Password Reset</h1>
                            <p style='margin: 10px 0 0 0; color: #e6e6ff; font-size: 14px;'>CKCM Clinic Management System</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style='padding: 40px 30px;'>
                            <p style='margin: 0 0 20px 0; color: #2d3748; font-size: 16px;'>Hello <strong>{$user['first_name']} {$user['last_name']}</strong>,</p>
                            
                            <p style='margin: 0 0 20px 0; color: #4a5568; font-size: 15px; line-height: 1.6;'>
                                We received a request to reset the password for your <strong>$role_display</strong> account at CKCM Clinic.
                            </p>
                            
                            <p style='margin: 0 0 30px 0; color: #4a5568; font-size: 15px; line-height: 1.6;'>
                                Click the button below to create a new password:
                            </p>
                            
                            <!-- Button -->
                            <table width='100%' cellpadding='0' cellspacing='0'>
                                <tr>
                                    <td align='center' style='padding: 20px 0;'>
                                        <a href='$reset_link' style='display: inline-block; padding: 16px 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 16px; box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);'>Reset My Password</a>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Alternative Link -->
                            <div style='background-color: #f7fafc; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                                <p style='margin: 0 0 10px 0; color: #718096; font-size: 13px;'><strong>Or copy and paste this link:</strong></p>
                                <p style='margin: 0; color: #667eea; font-size: 13px; word-break: break-all; line-height: 1.6;'>$reset_link</p>
                            </div>
                            
                            <!-- Security Info -->
                            <div style='background-color: #fff5f5; border-left: 4px solid #fc8181; padding: 15px; margin: 20px 0; border-radius: 4px;'>
                                <p style='margin: 0; color: #742a2a; font-size: 14px; line-height: 1.6;'>
                                    ⚠️ <strong>Important:</strong> This link will expire in <strong>1 hour</strong> for security reasons.
                                </p>
                            </div>
                            
                            <p style='margin: 20px 0 0 0; color: #718096; font-size: 14px; line-height: 1.6;'>
                                If you didn't request this password reset, please ignore this email or contact our support team if you have concerns about your account security.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style='background-color: #edf2f7; padding: 30px; text-align: center; border-top: 1px solid #e2e8f0;'>
                            <p style='margin: 0 0 10px 0; color: #718096; font-size: 13px;'>
                                This is an automated message from CKCM Clinic Management System
                            </p>
                            <p style='margin: 0; color: #a0aec0; font-size: 12px;'>
                                © " . date('Y') . " CKCM Clinic. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>";

// Send email using PHPMailer
$phpmailer_path = __DIR__ . '/phpmailer/src/';

if (!file_exists($phpmailer_path . 'PHPMailer.php')) {
    logError("PHPMailer not found at: " . $phpmailer_path);
    echo json_encode(['success' => false, 'message' => 'Email system error. Please contact support.']);
    exit;
}

require $phpmailer_path . 'PHPMailer.php';
require $phpmailer_path . 'SMTP.php';
require $phpmailer_path . 'Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

try {
    $mail = new PHPMailer(true);
    $mail->SMTPDebug = 0;
    
    // SMTP Configuration
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'fjohnrafael450@gmail.com';
    $mail->Password = 'kpeefyefeyxbfahj';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';
    
    // Email settings
    $mail->setFrom('fjohnrafael450@gmail.com', 'CKCM Clinic - No Reply');
    $mail->addAddress($email, $user['first_name'] . ' ' . $user['last_name']);
    $mail->addReplyTo('fjohnrafael450@gmail.com', 'CKCM Clinic Support');
    
    // Content
    $mail->isHTML(true);
    $mail->Subject = '🔐 Password Reset Request - CKCM Clinic';
    $mail->Body = $message;
    $mail->AltBody = "Hello {$user['first_name']},\n\nWe received a request to reset your password.\n\nClick this link to reset your password:\n$reset_link\n\nThis link expires in 1 hour.\n\nIf you didn't request this, please ignore this email.\n\n© " . date('Y') . " CKCM Clinic";
    
    $mail->send();
    
    logError("Password reset email sent successfully to: $email");
    ob_clean();
    echo json_encode([
        'success' => true,
        'message' => '✅ Password reset link has been sent to your email! Please check your inbox and spam folder.'
    ]);
    exit();
    
} catch (Exception $e) {
    logError("Email send failed: {$mail->ErrorInfo}");
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Failed to send email. Please try again later or contact support.'
    ]);
    exit();
}
?>
