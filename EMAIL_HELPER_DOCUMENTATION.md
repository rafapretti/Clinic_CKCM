# 📧 Email Helper Documentation

## Overview

All email-related functions have been consolidated into `config/email_helper.php` for easy maintenance and consistent email sending across the system.

---

## 🔧 Configuration

### SMTP Settings

Edit these constants in `config/email_helper.php`:

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USERNAME', 'your_email@gmail.com');
define('SMTP_PASSWORD', 'your_app_password');
define('SMTP_PORT', 587);
define('SMTP_FROM_EMAIL', 'your_email@gmail.com');
define('SMTP_FROM_NAME', 'CKCM Clinic');
```

---

## 📚 Available Functions

### 1. **sendEmail()**
Send a simple email to one recipient.

```php
require_once 'config/email_helper.php';

$result = sendEmail(
    'student@ckcm.edu.ph',           // Recipient email
    'Test Subject',                   // Subject
    '<p>Hello! This is a test.</p>', // HTML body
    'John Doe'                        // Optional: recipient name
);

if ($result) {
    echo "Email sent successfully!";
} else {
    echo "Failed to send email.";
}
```

---

### 2. **sendPasswordResetEmail()**
Send a password reset email with a pre-formatted template.

```php
require_once 'config/email_helper.php';

$result = sendPasswordResetEmail(
    'student@ckcm.edu.ph',                          // Email
    'John',                                          // First name
    'http://localhost/ckcmclinic/reset_password.php?token=abc123' // Reset link
);
```

**Features:**
- ✅ Professional HTML template
- ✅ Styled reset button
- ✅ Expiration notice
- ✅ Security message

---

### 3. **sendReminderEmail()**
Send reminder emails to students.

```php
require_once 'config/email_helper.php';

$subject = 'Health Checkup Reminder';
$body = '<p>Dear Student,</p><p>This is a reminder for your upcoming health checkup.</p>';

$result = sendReminderEmail('student@ckcm.edu.ph', $subject, $body);
```

---

### 4. **sendBulkEmails()**
Send the same email to multiple recipients.

```php
require_once 'config/email_helper.php';

$recipients = [
    'student1@ckcm.edu.ph',
    'student2@ckcm.edu.ph',
    'student3@ckcm.edu.ph'
];

$subject = 'Important Announcement';
$body = '<p>This is an important announcement for all students.</p>';

$result = sendBulkEmails($recipients, $subject, $body);

echo "Sent: {$result['sent']} / {$result['total']}";
echo "Failed: {$result['failed']}";
```

**Returns:**
```php
[
    'sent' => 2,      // Number of successfully sent emails
    'failed' => 1,    // Number of failed emails
    'total' => 3      // Total emails attempted
]
```

---

### 5. **createEmailTemplate()**
Create a professional HTML email template.

```php
require_once 'config/email_helper.php';

$content = '
    <p>Dear Student,</p>
    <p>Your appointment is scheduled for tomorrow at 10:00 AM.</p>
    <p style="text-align: center;">
        <a href="http://example.com/confirm" class="button">Confirm Appointment</a>
    </p>
';

$htmlEmail = createEmailTemplate(
    'Appointment Confirmation',  // Title
    $content,                     // Content
    'CKCM Clinic - Health Services' // Optional footer
);

sendEmail('student@ckcm.edu.ph', 'Appointment Confirmation', $htmlEmail);
```

---

### 6. **validateEmail()**
Validate an email address.

```php
require_once 'config/email_helper.php';

if (validateEmail('student@ckcm.edu.ph')) {
    echo "Valid email!";
} else {
    echo "Invalid email!";
}
```

---

### 7. **testEmailConfiguration()**
Test if email configuration is working.

```php
require_once 'config/email_helper.php';

if (testEmailConfiguration('your_email@gmail.com')) {
    echo "✅ Email configuration is working!";
} else {
    echo "❌ Email configuration failed!";
}
```

---

## 🔄 Migration Guide

### Before (Old Code):

```php
// Old way - scattered across files
require '../phpmailer/src/PHPMailer.php';
require '../phpmailer/src/SMTP.php';
require '../phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;

$mail = new PHPMailer(true);
$mail->isSMTP();
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = 'fjohnrafael450@gmail.com';
$mail->Password = 'kpeefyefeyxbfahj';
// ... more configuration ...
$mail->send();
```

### After (New Code):

```php
// New way - simple and clean
require_once 'config/email_helper.php';

sendEmail('student@ckcm.edu.ph', 'Subject', '<p>Body</p>');
```

---

## 📝 Files That Need Updating

### 1. **send_reset_link.php**

**Replace lines 217-279 with:**

```php
require_once 'config/email_helper.php';

$result = sendPasswordResetEmail($email, $student['first_name'], $reset_link);

if ($result) {
    logEmailActivity("Password reset email sent to: $email");
    echo json_encode([
        'success' => true,
        'message' => 'Password reset link has been sent to your email.'
    ]);
} else {
    logEmailActivity("Failed to send password reset email to: $email");
    echo json_encode([
        'success' => false,
        'message' => 'Failed to send email. Please try again later.'
    ]);
}
```

---

### 2. **nurse/forgot_password.php**

**Replace lines 3-43 with:**

```php
require '../config/db_connect.php';
require_once '../config/email_helper.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $student = $conn->query("SELECT * FROM student_tbl WHERE email = '$email'")->fetch_assoc();
    
    if ($student) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        $conn->query("DELETE FROM password_resets WHERE email = '$email'");
        
        $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $token, $expires);
        $stmt->execute();
        $stmt->close();
        
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $reset_link = "$protocol://{$_SERVER['HTTP_HOST']}" . dirname($_SERVER['REQUEST_URI']) . "/reset_password.php?token=$token";
        
        if (sendPasswordResetEmail($email, $student['first_name'], $reset_link)) {
            $message = 'Reset link sent! Please check your email.';
        } else {
            $message = 'Failed to send email. Please contact support.';
        }
    } else {
        $message = 'Email not found.';
    }
}
```

---

### 3. **nurse/reminders.php**

**Replace lines 1-32 with:**

```php
<?php
require_once __DIR__ . '/../config/email_helper.php';
require '../config/db_connect.php';
session_start();
```

**Then use:**
```php
// When sending reminders
$result = sendReminderEmail($to, $subject, $body);
```

---

### 4. **nurse/monitoring.php**

**Replace lines 22-28 with:**

```php
require_once __DIR__ . '/../config/email_helper.php';
```

**Then use:**
```php
// When sending reminders
$sent = sendReminderEmail($to, $subject, $body);
```

---

### 5. **nurse/monthly_reports.php**

**Replace lines 209-214 and function with:**

```php
require_once __DIR__ . '/../config/email_helper.php';
```

**Then use:**
```php
// When sending reports
$result = sendTabulationEmail($to, $subject, $body);
```

---

## 🎨 Email Template Examples

### Example 1: Simple Notification

```php
$content = '
    <p>Hello Student,</p>
    <p>This is a reminder about your upcoming appointment.</p>
    <p><strong>Date:</strong> January 20, 2025</p>
    <p><strong>Time:</strong> 10:00 AM</p>
';

$html = createEmailTemplate('Appointment Reminder', $content);
sendEmail('student@ckcm.edu.ph', 'Appointment Reminder', $html);
```

---

### Example 2: With Action Button

```php
$content = '
    <p>Dear Student,</p>
    <p>Your health record has been updated.</p>
    <p style="text-align: center;">
        <a href="http://localhost/ckcmclinic/student_dashboard.php" class="button">
            View Your Record
        </a>
    </p>
';

$html = createEmailTemplate('Health Record Updated', $content);
sendEmail('student@ckcm.edu.ph', 'Health Record Updated', $html);
```

---

### Example 3: Bulk Reminder

```php
$students = [
    ['email' => 'student1@ckcm.edu.ph', 'name' => 'John'],
    ['email' => 'student2@ckcm.edu.ph', 'name' => 'Jane'],
];

foreach ($students as $student) {
    $content = "<p>Dear {$student['name']},</p><p>This is your reminder.</p>";
    $html = createEmailTemplate('Reminder', $content);
    sendEmail($student['email'], 'Health Reminder', $html);
}
```

---

## 🔍 Debugging

### Enable Debug Mode

```php
// In email_helper.php, modify initializeMailer():
$mail = initializeMailer(true); // Enable debug
```

### Check Logs

```php
// Email activity is logged to:
logs/email_activity.log

// View recent logs:
tail -f logs/email_activity.log
```

---

## ⚙️ Advanced Configuration

### Custom SMTP Settings

```php
// For different email providers:

// Outlook/Office365
define('SMTP_HOST', 'smtp.office365.com');
define('SMTP_PORT', 587);

// Yahoo
define('SMTP_HOST', 'smtp.mail.yahoo.com');
define('SMTP_PORT', 465);
define('SMTP_ENCRYPTION', PHPMailer::ENCRYPTION_SMTPS);

// Custom SMTP
define('SMTP_HOST', 'mail.yourdomain.com');
define('SMTP_PORT', 587);
```

---

## 🚨 Troubleshooting

### Issue: Emails not sending

**Check:**
1. ✅ SMTP credentials are correct
2. ✅ App password is used (not regular password)
3. ✅ Less secure app access is enabled (Gmail)
4. ✅ Firewall allows port 587/465
5. ✅ Check `logs/email_activity.log`

### Issue: Emails go to spam

**Solutions:**
1. Use a verified domain email
2. Add SPF/DKIM records
3. Avoid spam trigger words
4. Include unsubscribe link

---

## 📊 Best Practices

1. **Always validate emails** before sending
2. **Use templates** for consistent branding
3. **Log all email activity** for debugging
4. **Handle failures gracefully** with user feedback
5. **Rate limit** bulk emails to avoid blocking
6. **Test configuration** before production

---

## ✅ Benefits of Centralized Email Helper

- ✅ **Single configuration point** - Update SMTP settings in one place
- ✅ **Consistent formatting** - All emails have the same professional look
- ✅ **Error handling** - Built-in logging and error management
- ✅ **Easy maintenance** - Fix bugs in one file, not scattered across many
- ✅ **Reusable functions** - Write once, use everywhere
- ✅ **Better security** - Credentials in one secure location

---

## 🎯 Quick Start

```php
// 1. Include the helper
require_once 'config/email_helper.php';

// 2. Send an email
sendEmail(
    'student@ckcm.edu.ph',
    'Welcome to CKCM Clinic',
    '<p>Welcome! Your account is ready.</p>'
);

// Done! ✅
```

---

**For questions or issues, check the logs or contact the system administrator.**
