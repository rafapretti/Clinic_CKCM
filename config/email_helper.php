<?php
/**
 * Email Helper Functions
 * Centralized email sending functionality using PHPMailer
 * 
 * All email-related functions are consolidated here for easy maintenance
 * and configuration management.
 */

require_once __DIR__ . '/../phpmailer/src/Exception.php';
require_once __DIR__ . '/../phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * SMTP Configuration
 * Update these values with your email credentials
 */
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USERNAME', 'noreplyckcmclinic@gmail.com');
define('SMTP_PASSWORD', 'iljouozzryynthjf'); // App Password
define('SMTP_PORT', 587);
define('SMTP_ENCRYPTION', PHPMailer::ENCRYPTION_STARTTLS);
define('SMTP_FROM_EMAIL', 'noreplyckcmclinic@gmail.com');
define('SMTP_FROM_NAME', 'CKCM Clinic');

/**
 * Initialize PHPMailer with default SMTP settings
 * 
 * @param bool $debug Enable debug mode
 * @return PHPMailer
 */
function initializeMailer($debug = false) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        if ($debug) {
            $mail->SMTPDebug = SMTP::DEBUG_SERVER;
            $mail->Debugoutput = function($str, $level) {
                error_log("PHPMailer Debug: $str");
            };
        }
        
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port = SMTP_PORT;
        
        // Default sender
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        
        // Content type
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        
        return $mail;
        
    } catch (Exception $e) {
        error_log("Failed to initialize mailer: " . $e->getMessage());
        throw $e;
    }
}

/**
 * Send a simple email
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $body Email body (HTML)
 * @param string $recipientName Optional recipient name
 * @return bool True on success, false on failure
 */
function sendEmail($to, $subject, $body, $recipientName = '') {
    try {
        $mail = initializeMailer();
        
        // Add recipient
        if (!empty($recipientName)) {
            $mail->addAddress($to, $recipientName);
        } else {
            $mail->addAddress($to);
        }
        
        // Content
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<p>', '</p>'], ["\n", "\n", "\n\n", ''], $body));
        
        $mail->send();
        error_log("Email sent successfully to: $to");
        return true;
        
    } catch (Exception $e) {
        error_log("Failed to send email to $to: " . $e->getMessage());
        return false;
    }
}

/**
 * Send password reset email
 * 
 * @param string $email Recipient email
 * @param string $firstName Recipient first name
 * @param string $resetLink Password reset link
 * @return bool True on success, false on failure
 */
function sendPasswordResetEmail($email, $firstName, $resetLink) {
    $subject = 'Password Reset Request - CKCM Clinic';
    
    $message = "
    <html>
    <head>
        <title>Password Reset Request</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #0F172A; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 8px 8px; }
            .button { display: inline-block; padding: 12px 30px; background: #0F172A; color: white; text-decoration: none; border-radius: 6px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
            .link-box { word-break: break-all; background: white; padding: 10px; border-radius: 4px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Password Reset Request</h2>
            </div>
            <div class='content'>
                <p>Hello $firstName,</p>
                <p>We received a request to reset your password for your CKCM Clinic account.</p>
                <p>Click the button below to reset your password:</p>
                <p style='text-align: center;'>
                    <a href='$resetLink' class='button'>Reset Password</a>
                </p>
                <p>Or copy and paste this link into your browser:</p>
                <p class='link-box'>$resetLink</p>
                <p><strong>This link will expire in 1 hour.</strong></p>
                <p>If you didn't request a password reset, please ignore this email or contact support if you have concerns.</p>
            </div>
            <div class='footer'>
                <p>© " . date('Y') . " CKCM Clinic. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>";
    
    return sendEmail($email, $subject, $message, $firstName);
}

/**
 * Send reminder email to students
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $body Email body (HTML)
 * @return bool True on success, false on failure
 */
function sendReminderEmail($to, $subject, $body) {
    return sendEmail($to, $subject, $body);
}

/**
 * Send tabulation/report email
 * 
 * @param string $to Recipient email address
 * @param string $subject Email subject
 * @param string $body Email body (HTML)
 * @return bool True on success, false on failure
 */
function sendTabulationEmail($to, $subject, $body) {
    return sendEmail($to, $subject, $body);
}

/**
 * Send bulk emails to multiple recipients
 * 
 * @param array $recipients Array of email addresses
 * @param string $subject Email subject
 * @param string $body Email body (HTML)
 * @return array ['sent' => int, 'failed' => int, 'total' => int]
 */
function sendBulkEmails($recipients, $subject, $body) {
    $sent = 0;
    $failed = 0;
    $total = count($recipients);
    
    foreach ($recipients as $email) {
        if (sendEmail($email, $subject, $body)) {
            $sent++;
        } else {
            $failed++;
        }
        
        // Small delay to avoid rate limiting
        usleep(100000); // 0.1 second delay
    }
    
    return [
        'sent' => $sent,
        'failed' => $failed,
        'total' => $total
    ];
}

/**
 * Validate email address
 * 
 * @param string $email Email address to validate
 * @return bool True if valid, false otherwise
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Log email activity
 * 
 * @param string $message Log message
 * @param string $logFile Optional custom log file path
 */
function logEmailActivity($message, $logFile = null) {
    if ($logFile === null) {
        $logFile = __DIR__ . '/../logs/email_activity.log';
    }
    
    // Create logs directory if it doesn't exist
    $logDir = dirname($logFile);
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message" . PHP_EOL;
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

/**
 * Create HTML email template
 * 
 * @param string $title Email title
 * @param string $content Email content (HTML)
 * @param string $footerText Optional footer text
 * @return string Complete HTML email
 */
function createEmailTemplate($title, $content, $footerText = '') {
    if (empty($footerText)) {
        $footerText = "© " . date('Y') . " CKCM Clinic. All rights reserved.";
    }
    
    return "
    <html>
    <head>
        <title>$title</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background: #f4f4f4; }
            .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
            .header { background: #0F172A; color: white; padding: 30px 20px; text-align: center; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { padding: 30px; }
            .footer { background: #f9f9f9; padding: 20px; text-align: center; font-size: 12px; color: #666; border-top: 1px solid #e0e0e0; }
            .button { display: inline-block; padding: 12px 30px; background: #0F172A; color: white; text-decoration: none; border-radius: 6px; margin: 10px 0; }
            .button:hover { background: #1e293b; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>$title</h1>
            </div>
            <div class='content'>
                $content
            </div>
            <div class='footer'>
                <p>$footerText</p>
            </div>
        </div>
    </body>
    </html>";
}

/**
 * Test email configuration
 * Sends a test email to verify SMTP settings
 * 
 * @param string $testEmail Email address to send test to
 * @return bool True on success, false on failure
 */
function testEmailConfiguration($testEmail) {
    $subject = 'CKCM Clinic - Email Configuration Test';
    $body = createEmailTemplate(
        'Email Test',
        '<p>This is a test email from CKCM Clinic system.</p><p>If you received this, your email configuration is working correctly!</p>',
        'This is an automated test email.'
    );
    
    $result = sendEmail($testEmail, $subject, $body);
    
    if ($result) {
        logEmailActivity("Test email sent successfully to: $testEmail");
    } else {
        logEmailActivity("Test email failed to: $testEmail");
    }
    
    return $result;
}
?>
