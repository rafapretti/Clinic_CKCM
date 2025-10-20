<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simple mail test
$to = 'your-email@example.com'; // Replace with your email
$subject = 'Test Email';
$message = 'This is a test email from your server.';
$headers = 'From: webmaster@example.com' . "\r\n" .
    'Reply-To: webmaster@example.com' . "\r\n" .
    'X-Mailer: PHP/' . phpversion();

if(mail($to, $subject, $message, $headers)) {
    echo 'Email sent successfully!';
} else {
    echo 'Failed to send email. Error: ' . print_r(error_get_last(), true);
}
?>
