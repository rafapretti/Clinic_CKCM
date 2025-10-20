<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/phpmailer/src/Exception.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';

$mail = new PHPMailer(true);

try {
    // Enable verbose debug output
    $mail->SMTPDebug = 2;
    $mail->Debugoutput = 'html';
    
    // Server settings
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'noreplyckcmclinic@gmail.com';
    $mail->Password = 'iljouozzryynthjf';
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    
    // Recipients
    $mail->setFrom('noreplyckcmclinic@gmail.com', 'CKCM Clinic Test');
    $mail->addAddress('noreplyckcmclinic@gmail.com'); // Send to yourself for testing
    
    // Content
    $mail->isHTML(true);
    $mail->Subject = 'Test Email from CKCM Clinic';
    $mail->Body    = '<h1>Test Email</h1><p>If you receive this, your email configuration is working!</p>';
    
    $mail->send();
    echo '<div style="background: #d4edda; color: #155724; padding: 20px; margin: 20px; border-radius: 5px;">';
    echo '<h2>✅ SUCCESS!</h2>';
    echo '<p>Email has been sent successfully!</p>';
    echo '<p>Check your inbox at: noreplykckcmclinic@gmail.com</p>';
    echo '</div>';
    
} catch (Exception $e) {
    echo '<div style="background: #f8d7da; color: #721c24; padding: 20px; margin: 20px; border-radius: 5px;">';
    echo '<h2>❌ ERROR!</h2>';
    echo '<p>Message could not be sent.</p>';
    echo '<p><strong>Error:</strong> ' . $mail->ErrorInfo . '</p>';
    echo '</div>';
}
?>

<div style="margin: 20px; padding: 20px; background: #fff3cd; border-radius: 5px;">
    <h3>📋 Configuration Being Used:</h3>
    <ul>
        <li><strong>Email:</strong> noreplyckcmclinic@gmail.com</li>
        <li><strong>Password:</strong> iljouozzryynthjf</li>
        <li><strong>SMTP Host:</strong> smtp.gmail.com</li>
        <li><strong>Port:</strong> 587</li>
        <li><strong>Encryption:</strong> STARTTLS</li>
    </ul>
</div>
