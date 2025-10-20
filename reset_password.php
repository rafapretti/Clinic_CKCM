<?php
/**
 * Improved Password Reset Page
 * Features: Password strength validation, better UX, multi-role support
 */

session_start();
require_once __DIR__ . '/config/db_connect.php';

$token = $_GET['token'] ?? '';
$error = '';
$success = '';
$token_valid = false;
$reset = null;

// Validate token
if (empty($token)) {
    $error = 'Invalid reset link. Please request a new password reset.';
} else {
    // Verify token and get user info
    $stmt = $conn->prepare("SELECT email, expires_at FROM password_resets WHERE token = ? LIMIT 1");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $reset = $result->fetch_assoc();
    $stmt->close();
    
    if (!$reset) {
        $error = 'Invalid or expired reset link. Please request a new one.';
    } elseif (strtotime($reset['expires_at']) < time()) {
        $error = 'This reset link has expired. Please request a new password reset.';
        // Delete expired token
        $conn->query("DELETE FROM password_resets WHERE token = '" . $conn->real_escape_string($token) . "'");
    } else {
        $token_valid = true;
    }
}

// Handle password reset submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid && $reset) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($new_password) || empty($confirm_password)) {
        $error = 'Please fill in all fields';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif (strlen($new_password) > 8) {
        $error = 'Password must not exceed 8 characters';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Update password in student_tbl (plain text - no hashing)
        $stmt = $conn->prepare("UPDATE student_tbl SET password = ? WHERE email = ?");
        
        if ($stmt) {
            $stmt->bind_param("ss", $new_password, $reset['email']);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    // Delete used token
                    $conn->query("DELETE FROM password_resets WHERE token = '" . $conn->real_escape_string($token) . "'");
                    $success = 'Password reset successful! You can now login with your new password.';
                    $token_valid = false;
                    
                    // Redirect to login page with success message
                    header("Location: index.php?reset=success");
                    exit();
                } else {
                    $error = 'Email not found in database. Please contact support.';
                }
            } else {
                $error = 'Failed to update password: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = 'Database error: ' . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | CKCM Clinic</title>
    <link rel="icon" type="image/png" href="system_images/ckcm_logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --button-bg: #0F172A;
            --button-text: #F8FAFC;
            --text-color2: #606060;
            --color1: #EB5704;
            --color3b: #1E293B;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Roboto Flex", serif;
        }
        body {
            font-family: Arial, sans-serif;
            background-color: #ffffff;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100%25'%3E%3Cdefs%3E%3ClinearGradient id='a' gradientUnits='userSpaceOnUse' x1='0' x2='0' y1='0' y2='100%25' gradientTransform='rotate(0,800,368)'%3E%3Cstop offset='0' stop-color='%23ffffff'/%3E%3Cstop offset='1' stop-color='%230F172A'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect fill='url(%23a)' width='100%25' height='100%25'/%3E%3C/svg%3E");
            background-attachment: fixed;
            background-size: cover;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        
        .container {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
            padding: 20px;
            text-align: center;
        }
        
        .container img {
            width: 100px;
            margin-bottom: 20px;
        }
        
        .container h1 {
            font-size: 24px;
            margin-bottom: 10px;
            color: var(--button-bg);
        }
        
        .container p {
            font-size: 14px;
            margin-bottom: 20px;
            color: var(--text-color2);
        }
        
        .container form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        label {
            display: block;
            text-align: left;
            margin-bottom: 5px;
            color: #0F172A;
            font-weight: 500;
            font-size: 14px;
        }
        
        .input-wrapper {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
            cursor: pointer;
            font-size: 14px;
            transition: color 0.3s;
        }
        
        .toggle-password:hover {
            color: var(--color1);
        }
        
        input[type="password"],
        input[type="text"] {
            width: 100%;
            padding: 10px;
            padding-right: 35px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #DEE2E6;
            color: #0F172A;
            font-size: 14px;
        }
        
        input[type="password"]:focus,
        input[type="text"]:focus {
            outline: var(--color1) 1px solid;
        }
        
        input.error {
            border-color: #dc3545;
        }
        
        input.success {
            border-color: #28a745;
        }
        
        .password-requirements {
            font-size: 12px;
            color: #606060;
            margin-top: 5px;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 5px;
            text-align: left;
        }
        
        .password-requirements ul {
            margin: 5px 0 0 15px;
            padding: 0;
        }
        
        .password-requirements li {
            margin: 2px 0;
            color: #606060;
        }
        
        .password-requirements li.valid {
            color: #28a745;
        }
        
        .password-requirements li.valid::before {
            content: '✓ ';
            font-weight: bold;
        }
        
        .btn {
            background-color: var(--button-bg);
            color: #ffffff;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            font-weight: 500;
            font-size: 14px;
        }
        
        .btn:hover {
            background-color: var(--color3b);
        }
        
        .btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .success-message {
            color: #28a745;
            background: #d4edda;
            border: 1px solid #c3e6cb;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .error-message {
            color: #dc3545;
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: #007B83;
            text-decoration: none;
            font-size: 13px;
            transition: color 0.2s;
        }
        
        .back-link a:hover {
            color: #005f66;
            text-decoration: underline;
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 35px 25px;
            }
            
            h2 {
                font-size: 24px;
            }
            
            .logo img {
                width: 75px;
                height: 75px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <img src="system_images/ckcm_logo.png" alt="CKCM Clinic Logo">
        <h1>Reset Password</h1>
        
        <?php if ($error): ?>
            <div class="error-message">
                ✗ <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message">
                ✓ <?php echo htmlspecialchars($success); ?>
            </div>
            <div class="back-link">
                <a href="index.php">← Back to Login</a>
            </div>
        <?php elseif ($token_valid): ?>
            <p>Create a strong password for your account</p>
            
            <form method="POST" id="resetForm">
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <div class="input-wrapper">
                        <input type="password" 
                               id="new_password" 
                               name="new_password" 
                               placeholder="Enter new password" 
                               required 
                               minlength="6"
                               maxlength="8">
                        <i class="fas fa-eye toggle-password" onclick="togglePassword('new_password')"></i>
                    </div>
                    <div class="password-requirements">
                        <strong>Password must contain:</strong>
                        <ul id="requirements">
                            <li id="req-length">At least 6 characters (max 8)</li>
                        </ul>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="input-wrapper">
                        <input type="password" 
                               id="confirm_password" 
                               name="confirm_password" 
                               placeholder="Confirm new password" 
                               required 
                               minlength="6"
                               maxlength="8">
                        <i class="fas fa-eye toggle-password" onclick="togglePassword('confirm_password')"></i>
                    </div>
                </div>
                
                <button type="submit" class="btn">Reset Password</button>
            </form>
        <?php else: ?>
            <div class="back-link">
                <a href="forgot_password.php">← Request New Reset Link</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        const newPasswordInput = document.getElementById('new_password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        
        // Password length checker
        if (newPasswordInput) {
            newPasswordInput.addEventListener('input', function() {
                const password = this.value;
                
                // Check requirements
                const hasLength = password.length >= 6 && password.length <= 8;
                
                // Update requirement indicator
                updateRequirement('req-length', hasLength);
                
                // Visual feedback
                if (hasLength) {
                    this.classList.add('success');
                    this.classList.remove('error');
                } else if (password.length > 0) {
                    this.classList.add('error');
                    this.classList.remove('success');
                } else {
                    this.classList.remove('success', 'error');
                }
            });
        }
        
        // Confirm password validation
        if (confirmPasswordInput) {
            confirmPasswordInput.addEventListener('input', function() {
                if (this.value === newPasswordInput.value && this.value !== '') {
                    this.classList.add('success');
                    this.classList.remove('error');
                } else if (this.value !== '') {
                    this.classList.add('error');
                    this.classList.remove('success');
                }
            });
        }
        
        function updateRequirement(id, isValid) {
            const element = document.getElementById(id);
            if (element) {
                if (isValid) {
                    element.classList.add('valid');
                } else {
                    element.classList.remove('valid');
                }
            }
        }
        
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling;
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Form validation
        const form = document.getElementById('resetForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                const password = newPasswordInput.value;
                const confirm = confirmPasswordInput.value;
                
                if (password !== confirm) {
                    e.preventDefault();
                    alert('Passwords do not match!');
                    confirmPasswordInput.focus();
                    return false;
                }
                
                if (password.length < 6) {
                    e.preventDefault();
                    alert('Password must be at least 6 characters long!');
                    newPasswordInput.focus();
                    return false;
                }
                
                if (password.length > 8) {
                    e.preventDefault();
                    alert('Password must not exceed 8 characters!');
                    newPasswordInput.focus();
                    return false;
                }
            });
        }
    </script>
</body>
</html>
