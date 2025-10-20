<?php
// Prevent any output before JSON
error_reporting(0);
ini_set('display_errors', 0);

// Start output buffering
ob_start();

// Start session
session_start();

// Include database connection
try {
    require_once __DIR__ . '/config/db_connect.php';
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => 'Database connection failed. Please try again later.']);
    exit;
}

// Set JSON header
header('Content-Type: application/json');

// Check if POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// Get and validate email
$email = isset($_POST['email']) ? trim($_POST['email']) : '';

if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Please enter your email address']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
    exit;
}

// Sanitize email
$email = mysqli_real_escape_string($conn, $email);

// Check if email exists in student_tbl
$query = "SELECT student_id, first_name, last_name, email FROM student_tbl WHERE email = '$email' LIMIT 1";
$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    // For security, don't reveal if email exists
    echo json_encode([
        'success' => true,
        'message' => 'If your email is registered, you will receive a password reset link shortly.'
    ]);
    exit;
}

$user = mysqli_fetch_assoc($result);

// Create password_resets table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (token),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

mysqli_query($conn, $create_table);

// Clean up old tokens
mysqli_query($conn, "DELETE FROM password_resets WHERE expires_at < NOW()");

// Generate secure token
$token = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

// Delete old tokens for this email
mysqli_query($conn, "DELETE FROM password_resets WHERE email = '$email'");

// Insert new token
$insert_query = "INSERT INTO password_resets (email, token, expires_at) VALUES ('$email', '$token', '$expires')";
if (!mysqli_query($conn, $insert_query)) {
    echo json_encode(['success' => false, 'message' => 'Failed to create reset token']);
    exit;
}

// Create reset link - Get the current directory path
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$script_dir = dirname($_SERVER['SCRIPT_NAME']);
$reset_link = "$protocol://$host$script_dir/reset_password.php?token=$token";

// Send email using PHPMailer
require __DIR__ . '/phpmailer/src/PHPMailer.php';
require __DIR__ . '/phpmailer/src/SMTP.php';
require __DIR__ . '/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

try {
    $mail = new PHPMailer(true);
    
    // Disable debug output for production
    $mail->SMTPDebug = 0;
    
    // SMTP Configuration
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'noreplyckcmclinic@gmail.com';
    $mail->Password = 'iljouozzryynthjf';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';
    
    // Email settings
    $mail->setFrom('noreplyckcmclinic@gmail.com', 'CKCM Clinic');
    $mail->addAddress($email, $user['first_name'] . ' ' . $user['last_name']);
    $mail->addReplyTo('noreplyckcmclinic@gmail.com', 'CKCM Clinic Support');
    
    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Password Reset Request - CKCM Clinic';
    $mail->Body = "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9f9f9;'>
            <div style='background-color: #667eea; padding: 20px; text-align: center; border-radius: 10px 10px 0 0;'>
                <h1 style='color: white; margin: 0;'>Password Reset</h1>
            </div>
            <div style='background-color: white; padding: 30px; border-radius: 0 0 10px 10px;'>
                <p>Hello <strong>{$user['first_name']} {$user['last_name']}</strong>,</p>
                <p>We received a request to reset your password for your CKCM Clinic account.</p>
                <p>Click the button below to reset your password:</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='$reset_link' style='background-color: #667eea; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; display: inline-block;'>Reset Password</a>
                </div>
                <p>Or copy and paste this link into your browser:</p>
                <p style='background-color: #f0f0f0; padding: 10px; word-break: break-all;'>$reset_link</p>
                <p style='color: #e74c3c;'><strong>Important:</strong> This link will expire in 1 hour.</p>
                <p>If you didn't request this password reset, please ignore this email.</p>
                <hr style='border: none; border-top: 1px solid #ddd; margin: 20px 0;'>
                <p style='font-size: 12px; color: #666;'>© " . date('Y') . " CKCM Clinic. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>";
    
    $mail->AltBody = "Hello {$user['first_name']},\n\nClick this link to reset your password:\n$reset_link\n\nThis link expires in 1 hour.\n\nIf you didn't request this, please ignore this email.";
    
    $mail->send();
    
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => '✅ Password reset link has been sent to your email! Please check your inbox and spam folder.',
        'debug' => [
            'email_sent_to' => $email,
            'token_created' => true,
            'smtp_host' => 'smtp.gmail.com'
        ]
    ]);
    
} catch (Exception $e) {
    ob_end_clean();
    
    // Log the error
    error_log("Email send failed: " . $e->getMessage());
    error_log("PHPMailer Error Info: " . $mail->ErrorInfo);
    
    echo json_encode([
        'success' => false,
        'message' => 'Failed to send email: ' . $e->getMessage(),
        'error_details' => $mail->ErrorInfo,
        'debug' => [
            'smtp_host' => 'smtp.gmail.com',
            'smtp_port' => 587,
            'from_email' => 'noreplyckcmclinic@gmail.com',
            'to_email' => $email
        ]
    ]);
}
?>
