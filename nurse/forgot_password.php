<?php
require '../config/db_connect.php';
require '../phpmailer/src/PHPMailer.php';
require '../phpmailer/src/SMTP.php';
require '../phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $student = $conn->query("SELECT * FROM student_tbl WHERE email = '$email'")->fetch_assoc();
    if ($student) {
        // Generate secure token
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        // Remove old tokens
        $conn->query("DELETE FROM password_resets WHERE email = '$email'");
        // Store token
        $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $token, $expires);
        $stmt->execute();
        $stmt->close();
        // Send email with reset link
        $reset_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/reset_password.php?token=$token";
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'fjohnrafael450@gmail.com';
        $mail->Password = 'kpeefyefeyxbfahj';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->setFrom('fjohnrafael450@gmail.com', 'CKCM Clinic');
        $mail->addAddress($email, $student['first_name']);
        $mail->Subject = 'CKCM Clinic Password Reset Link';
        $mail->Body = "Click the link below to reset your password. This link will expire in 10 minutes.\n\n$reset_link";
        if ($mail->send()) {
            $message = 'Reset link sent! Please check your email.';
        } else {
            $message = 'Failed to send email. Please contact support.';
        }
    } else {
        $message = 'Email not found.';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password - CKCM Clinic</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <form method="POST" style="max-width:400px;margin:40px auto;">
        <h2>Forgot Password</h2>
        <?php if ($message) echo '<div style="color:#e74c3c;">'.$message.'</div>'; ?>
        <input type="email" name="email" placeholder="Enter your student email" required style="width:100%;padding:10px;margin-bottom:10px;">
        <button type="submit" style="width:100%;padding:10px;">Send Reset Link</button>
    </form>
</body>
</html>