<?php
// Redirect to unified login page
header("Location: login.php");
exit();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="system_images/ckcm_logo.png" type="image/x-icon">
    <title>Student Login | CKCM Clinic</title>
    <link rel="stylesheet" href="css/main.css?v=<?php echo time(); ?>">


    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap"
        rel="stylesheet">
    
    <!-- Google Identity Services -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>

</head>

<body>

    <div class="login-container">
        <img src="system_images/ckcm_logo.png" alt="CKCM Clinic Logo">
        <h1>Clinic | CKCM, Inc.</h1>
        <p>Please login to access your student account.</p>
        
        <!-- Success Messages -->
        <?php if (isset($_GET['reset']) && $_GET['reset'] === 'success'): ?>
            <div class="success-message" style="color:#28a745; background:#d4edda; border:1px solid #c3e6cb; padding:10px; border-radius:5px; text-align:center; margin-bottom:15px;">
                ✓ Your password has been reset successfully. Please log in with your new password.
            </div>
        <?php endif; ?>
        
        <!-- Error Messages -->
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="error-message" style="color:#dc3545; background:#f8d7da; border:1px solid #f5c6cb; padding:10px; border-radius:5px; text-align:center; margin-bottom:15px;">
                <?php
                echo htmlspecialchars($_SESSION['error_message']);
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>
        
        <form action="login.php" method="GET">
            <input type="number" name="student_id" placeholder="Student School ID" required style="-moz-appearance: textfield; appearance: textfield;">
            
            <div class="password-container">
                <input type="password" name="password" placeholder="Password" required>
                <a href="forgot_password.php" class="forgot-password-link">Forgot your password?</a>
            </div>

            <button type="submit">Login</button>
        </form>

        <!-- Divider -->
        <div class="divider">
            <span>OR</span>
        </div>

        <!-- Google Sign-In Button (Enhanced Implementation) -->
        <div id="googleSignInContainer">
            <div id="g_id_onload"
                 data-client_id="<?php echo $google_client_id; ?>"
                 data-callback="handleGoogleSignIn"
                 data-auto_prompt="false"
                 data-cancel_on_tap_outside="true"
                 data-scope="profile email">
            </div>
            
            <div class="g_id_signin"
                 data-type="standard"
                 data-size="large"
                 data-theme="outline"
                 data-text="continue_with"
                 data-shape="rectangular"
                 data-logo_alignment="left"
                 data-width="100%">
            </div>
        </div>

        <!-- Hidden form to submit Google credential -->
        <form id="googleSignInForm" action="google_signin_handler.php" method="POST" style="display:none;">
            <input type="hidden" name="credential" id="googleCredential">
        </form>
    </div>

    <script>
        // Handle Google Sign-In response with error handling
        function handleGoogleSignIn(response) {
            try {
                if (!response || !response.credential) {
                    console.error('No credential received from Google');
                    alert('Failed to sign in with Google. Please try again.');
                    return;
                }
                
                console.log('Google Sign-In successful, submitting credentials...');
                
                // Set the credential token
                document.getElementById('googleCredential').value = response.credential;
                
                // Show loading screen
                showLoadingScreen();
                
                // Submit the form
                document.getElementById('googleSignInForm').submit();
            } catch (error) {
                console.error('Error handling Google Sign-In:', error);
                alert('An error occurred during sign-in. Please try again.');
                hideLoadingScreen();
            }
        }
        
        // Hide loading screen function
        function hideLoadingScreen() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            if (loadingOverlay) {
                loadingOverlay.style.display = 'none';
            }
        }
        
        // Log when Google Sign-In library is loaded
        window.onload = function() {
            console.log('Page loaded. Google Sign-In should be available.');
        };
    </script>

    <!-- Forgot Password Modal -->
    <div id="forgotModal" class="modal-bg" style="display:none;">
        <div class="modal-content">
            <span class="close" onclick="closeForgotModal()">&times;</span>
            <h2>Forgot Password</h2>
            <?php
$forgot_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forgot_email'])) {
    require_once 'config/db_connect.php';
    require_once 'phpmailer/src/PHPMailer.php';
    require_once 'phpmailer/src/SMTP.php';
    require_once 'phpmailer/src/Exception.php';
    $email = trim($_POST['forgot_email']);
    $student = $conn->query("SELECT * FROM student_tbl WHERE email = '$email'")->fetch_assoc();
    if ($student) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        $conn->query("DELETE FROM password_resets WHERE email = '$email'");
        $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $token, $expires);
        $stmt->execute();
        $stmt->close();
        $reset_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . "/nurse/reset_password.php?token=$token";
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'fjohnrafael450@gmail.com';
            $mail->Password = 'kpeefyefeyxbfahj';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->SMTPDebug = 2;
            $mail->Debugoutput = function($str, $level) { error_log('SMTP: ' . $str); };
            $mail->setFrom('fjohnrafael450@gmail.com', 'CKCM Clinic');
            $mail->addAddress($email, $student['first_name']);
            $mail->Subject = 'CKCM Clinic Password Reset Link';
            $mail->Body = "Click the link below to reset your password. This link will expire in 10 minutes.\n\n$reset_link";
            if ($mail->send()) {
                $forgot_message = 'Reset link sent! Please check your email.';
            } else {
                $forgot_message = 'Failed to send email: ' . $mail->ErrorInfo;
            }
        } catch (Exception $e) {
            $forgot_message = 'Mailer Error: ' . $mail->ErrorInfo;
        }
    } else {
        $forgot_message = 'Email not found.';
    }
}
?>
            <form id="forgotForm" method="POST" style="margin-top:10px;" onsubmit="return forgotPasswordAJAX(event);">
                <input type="email" name="forgot_email" placeholder="Enter your student email" required style="width:100%;padding:10px;margin-bottom:10px;">
                <button type="submit" style="width:100%;padding:10px;">Send Reset Link</button>
                <?php if ($forgot_message): ?>
                    <div class="modal-message">
                        <?php echo $forgot_message; ?>
                    </div>
                <?php endif; ?>
            </form>
            <script>
            function forgotPasswordAJAX(e) {
                e.preventDefault();
                var form = document.getElementById('forgotForm');
                var email = form.forgot_email.value;
                var msgDiv = form.parentElement.querySelector('.modal-message') || document.createElement('div');
                msgDiv.className = 'modal-message';
                msgDiv.textContent = '';
                form.parentElement.insertBefore(msgDiv, form);
                fetch(window.location.pathname, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'forgot_email=' + encodeURIComponent(email)
                })
                .then(resp => resp.text())
                .then(html => {
                    // Extract the message from the returned HTML
                    var temp = document.createElement('div');
                    temp.innerHTML = html;
                    var newMsg = temp.querySelector('.modal-message');
                    if (newMsg) {
                        msgDiv.textContent = newMsg.textContent;
                    } else {
                        msgDiv.textContent = 'Check your email for a reset link if it exists.';
                    }
                })
                .catch(() => {
                    msgDiv.textContent = 'An error occurred. Please try again.';
                });
                return false;
            }
            </script>
        </div>
    </div>

    <!-- Loading Screen -->
    <div class="loading-overlay" id="loadingOverlay">
        <div style="display:flex; flex-direction:column; justify-content:center; align-items:center;">
            <div class="lds-heart">
                <div></div>
            </div>
            <div class="loading-message">Loading, please wait...</div>
        </div>
    </div>

    <script>
        function showLoadingScreen() {
            document.getElementById('loadingOverlay').style.display = 'flex';
        }
    </script>

    <script>
        function openForgotModal() {
            document.getElementById('forgotModal').style.display = 'flex';
        }
        function closeForgotModal() {
            document.getElementById('forgotModal').style.display = 'none';
        }
    </script>

    <style>
        /* Loading screen styles */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        /* Heart-shaped loader styles */
        .lds-heart,
        .lds-heart div,
        .lds-heart div:after,
        .lds-heart div:before {
            box-sizing: border-box;
        }

        .lds-heart {
            display: inline-block;
            position: relative;
            width: 120px;
            height: 120px;
            transform: rotate(45deg);
            transform-origin: 60px 60px;
        }

        .lds-heart div {
            top: 40px;
            left: 40px;
            position: absolute;
            width: 48px;
            height: 48px;
            background: red;
            animation: lds-heart 1.2s infinite cubic-bezier(0.215, 0.61, 0.355, 1);
        }

        .lds-heart div:after,
        .lds-heart div:before {
            content: " ";
            position: absolute;
            display: block;
            width: 48px;
            height: 48px;
            background: red;
        }

        .lds-heart div:before {
            left: -36px;
            border-radius: 50% 0 0 50%;
        }

        .lds-heart div:after {
            top: -36px;
            border-radius: 50% 50% 0 0;
        }

        @keyframes lds-heart {
            0% {
                transform: scale(0.95);
            }

            5% {
                transform: scale(1.1);
            }

            39% {
                transform: scale(0.85);
            }

            45% {
                transform: scale(1);
            }

            60% {
                transform: scale(0.95);
            }

            100% {
                transform: scale(0.9);
            }
        }

        /* Text message below the heart */
        .loading-message {
            margin-top: 20px;
            color: white;
            font-size: 1.4rem;
            font-weight: 500;
        }
    </style>

    <style>
        body {
            font-family: Arial, sans-serif;
            /* background: linear-gradient(to bottom,  #F8FAFC, #EB5704); */
            background-color: #ffffff;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100%25'%3E%3Cdefs%3E%3ClinearGradient id='a' gradientUnits='userSpaceOnUse' x1='0' x2='0' y1='0' y2='100%25' gradientTransform='rotate(0,800,368)'%3E%3Cstop offset='0' stop-color='%23ffffff'/%3E%3Cstop offset='1' stop-color='%230F172A'/%3E%3C/linearGradient%3E%3Cpattern patternUnits='userSpaceOnUse' id='b' width='300' height='250' x='0' y='0' viewBox='0 0 1080 900'%3E%3Cg fill-opacity='0.06'%3E%3Cpolygon fill='%23444' points='90 150 0 300 180 300'/%3E%3Cpolygon points='90 150 180 0 0 0'/%3E%3Cpolygon fill='%23AAA' points='270 150 360 0 180 0'/%3E%3Cpolygon fill='%23DDD' points='450 150 360 300 540 300'/%3E%3Cpolygon fill='%23999' points='450 150 540 0 360 0'/%3E%3Cpolygon points='630 150 540 300 720 300'/%3E%3Cpolygon fill='%23DDD' points='630 150 720 0 540 0'/%3E%3Cpolygon fill='%23444' points='810 150 720 300 900 300'/%3E%3Cpolygon fill='%23FFF' points='810 150 900 0 720 0'/%3E%3Cpolygon fill='%23DDD' points='990 150 900 300 1080 300'/%3E%3Cpolygon fill='%23444' points='990 150 1080 0 900 0'/%3E%3Cpolygon fill='%23DDD' points='90 450 0 600 180 600'/%3E%3Cpolygon points='90 450 180 300 0 300'/%3E%3Cpolygon fill='%23666' points='270 450 180 600 360 600'/%3E%3Cpolygon fill='%23AAA' points='270 450 360 300 180 300'/%3E%3Cpolygon fill='%23DDD' points='450 450 360 600 540 600'/%3E%3Cpolygon fill='%23999' points='450 450 540 300 360 300'/%3E%3Cpolygon fill='%23999' points='630 450 540 600 720 600'/%3E%3Cpolygon fill='%23FFF' points='630 450 720 300 540 300'/%3E%3Cpolygon points='810 450 720 600 900 600'/%3E%3Cpolygon fill='%23DDD' points='810 450 900 300 720 300'/%3E%3Cpolygon fill='%23AAA' points='990 450 900 600 1080 600'/%3E%3Cpolygon fill='%23444' points='990 450 1080 300 900 300'/%3E%3Cpolygon fill='%23222' points='90 750 0 900 180 900'/%3E%3Cpolygon points='270 750 180 900 360 900'/%3E%3Cpolygon fill='%23DDD' points='270 750 360 600 180 600'/%3E%3Cpolygon points='450 750 540 600 360 600'/%3E%3Cpolygon points='630 750 540 900 720 900'/%3E%3Cpolygon fill='%23444' points='630 750 720 600 540 600'/%3E%3Cpolygon fill='%23AAA' points='810 750 720 900 900 900'/%3E%3Cpolygon fill='%23666' points='810 750 900 600 720 600'/%3E%3Cpolygon fill='%23999' points='990 750 900 900 1080 900'/%3E%3Cpolygon fill='%23999' points='180 0 90 150 270 150'/%3E%3Cpolygon fill='%23444' points='360 0 270 150 450 150'/%3E%3Cpolygon fill='%23FFF' points='540 0 450 150 630 150'/%3E%3Cpolygon points='900 0 810 150 990 150'/%3E%3Cpolygon fill='%23222' points='0 300 -90 450 90 450'/%3E%3Cpolygon fill='%23FFF' points='0 300 90 150 -90 150'/%3E%3Cpolygon fill='%23FFF' points='180 300 90 450 270 450'/%3E%3Cpolygon fill='%23666' points='180 300 270 150 90 150'/%3E%3Cpolygon fill='%23222' points='360 300 270 450 450 450'/%3E%3Cpolygon fill='%23FFF' points='360 300 450 150 270 150'/%3E%3Cpolygon fill='%23444' points='540 300 450 450 630 450'/%3E%3Cpolygon fill='%23222' points='540 300 630 150 450 150'/%3E%3Cpolygon fill='%23AAA' points='720 300 630 450 810 450'/%3E%3Cpolygon fill='%23666' points='720 300 810 150 630 150'/%3E%3Cpolygon fill='%23FFF' points='900 300 810 450 990 450'/%3E%3Cpolygon fill='%23999' points='900 300 990 150 810 150'/%3E%3Cpolygon points='0 600 -90 750 90 750'/%3E%3Cpolygon fill='%23666' points='0 600 90 450 -90 450'/%3E%3Cpolygon fill='%23AAA' points='180 600 90 750 270 750'/%3E%3Cpolygon fill='%23444' points='180 600 270 450 90 450'/%3E%3Cpolygon fill='%23444' points='360 600 270 750 450 750'/%3E%3Cpolygon fill='%23999' points='360 600 450 450 270 450'/%3E%3Cpolygon fill='%23666' points='540 600 630 450 450 450'/%3E%3Cpolygon fill='%23222' points='720 600 630 750 810 750'/%3E%3Cpolygon fill='%23FFF' points='900 600 810 750 990 750'/%3E%3Cpolygon fill='%23222' points='900 600 990 450 810 450'/%3E%3Cpolygon fill='%23DDD' points='0 900 90 750 -90 750'/%3E%3Cpolygon fill='%23444' points='180 900 270 750 90 750'/%3E%3Cpolygon fill='%23FFF' points='360 900 450 750 270 750'/%3E%3Cpolygon fill='%23AAA' points='540 900 630 750 450 750'/%3E%3Cpolygon fill='%23FFF' points='720 900 810 750 630 750'/%3E%3Cpolygon fill='%23222' points='900 900 990 750 810 750'/%3E%3Cpolygon fill='%23222' points='1080 300 990 450 1170 450'/%3E%3Cpolygon fill='%23FFF' points='1080 300 1170 150 990 150'/%3E%3Cpolygon points='1080 600 990 750 1170 750'/%3E%3Cpolygon fill='%23666' points='1080 600 1170 450 990 450'/%3E%3Cpolygon fill='%23DDD' points='1080 900 1170 750 990 750'/%3E%3C/g%3E%3C/pattern%3E%3C/defs%3E%3Crect x='0' y='0' fill='url(%23a)' width='100%25' height='100%25'/%3E%3Crect x='0' y='0' fill='url(%23b)' width='100%25' height='100%25'/%3E%3C/svg%3E");
        background-attachment: fixed;
        background-size: cover;
        margin: 0;
        padding: 0;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
    }

    .login-container {
        background-color: #ffffff;
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        width: 100%;
        max-width: 400px;
        padding: 20px;
        text-align: center;
    }

    .login-container form {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .login-container img {
        width: 100px;
        margin-bottom: 20px;
    }

    .login-container h1 {
        font-size: 24px;
        margin-bottom: 10px;
        color: var(--button-bg);
    }

    .login-container p {
        font-size: 14px;
        margin-bottom: 20px;
        color: var(--text-color2);

    }
    .login-container input[type="number"],
    .login-container input[type="password"] {
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 5px;
        background-color: #DEE2E6;
        color:#0F172A ;
    }

    .login-container input[type="number"]:focus,
    .login-container input[type="password"]:focus{
        outline: var(--color1) 1px solid;
    }

    .login-container input[type="number"]::-webkit-outer-spin-button,
    .login-container input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .login-container input[type="number"] {
        -moz-appearance: textfield;
        appearance: textfield;
    }

    .login-container button {
        background-color: var(--button-bg);
        color: #ffffff;
        padding: 10px 15px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        width: 100%;
    }

    .login-container button:hover {
        background-color: var(--color3b);
    }

    /* Password container with forgot link */
    .password-container {
        position: relative;
        width: 100%;
    }

    .password-container input[type="password"] {
        width: 100%;
        padding-right: 10px;
    }

    .forgot-password-link {
        display: block;
        text-align: right;
        margin-top: 8px;
        font-size: 13px;
        text-decoration: none;
        color: #007B83;
        transition: color 0.2s;
    }

    .forgot-password-link:hover {
        color: #005f66;
        text-decoration: underline;
    }

    @media screen and (max-width: 480px) {
        body {
            padding: 10px;
        }

        .login-container {
            padding: 15px;
            max-width: 100%;
        }

        .login-container h1 {
            font-size: 20px;
        }

        .login-container p {
            font-size: 12px;
        }

        .login-container button {
            padding: 8px;
        }

        .forgot-password-link {
            font-size: 12px;
            margin-top: 6px;
        }
    }

    .modal-bg {
        position: fixed;
        top: 0; left: 0; width: 100vw; height: 100vh;
        background: rgba(0,0,0,0.4);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10001;
    }
    .modal-content {
        background: #fff;
        padding: 30px 25px 20px 25px;
        border-radius: 12px;
        box-shadow: 0 6px 32px 0 rgba(0,0,0,0.18);
        max-width: 350px;
        width: 100%;
        position: relative;
        text-align: center;
    }
    .modal-content h2 {
        margin-top: 0;
        color: var(--button-bg, #0F172A);
        font-size: 1.5rem;
    }
    .modal-message {
        color: #e74c3c;
        margin-bottom: 10px;
        font-size: 1rem;
    }
    .modal-content input[type="email"] {
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 5px;
        background: #DEE2E6;
        color: #0F172A;
    }
    .modal-content button {
        background: var(--button-bg, #0F172A);
        color: #fff;
        border: none;
        border-radius: 5px;
        padding: 10px 0;
        cursor: pointer;
        width: 100%;
        margin-top: 5px;
    }
    .modal-content button:hover {
        background: var(--color3b, #007B83);
    }
    .close {
        position: absolute;
        top: 12px; right: 18px;
        font-size: 1.5rem;
        color: #888;
        cursor: pointer;
    }

    /* Google Sign-In Styles (New Implementation) */
    .divider {
        display: flex;
        align-items: center;
        text-align: center;
        margin: 20px 0;
        color: #666;
    }

    .divider::before,
    .divider::after {
        content: '';
        flex: 1;
        border-bottom: 1px solid #ddd;
    }

    .divider span {
        padding: 0 10px;
        font-size: 14px;
        font-weight: 500;
    }

    /* Google button container */
    .g_id_signin {
        width: 100% !important;
        margin-top: 10px;
    }

    @media screen and (max-width: 480px) {
        .divider {
            margin: 15px 0;
        }

        .divider span {
            font-size: 12px;
        }
    }

    /* Trademark footer */
    .trademark-footer {
        position: fixed;
        bottom: 20px;
        left: 0;
        right: 0;
        text-align: center;
        font-size: 12px;
        color: #ffffff;
    }

    .trademark-footer .brand-name {
        color: #007B83;
        font-weight: 600;
    }

    .trademark-footer .owner-name {
        color: #EB5704;
        font-weight: 600;
    }

    @media screen and (max-width: 480px) {
        .trademark-footer {
            font-size: 10px;
            bottom: 10px;
            padding: 0 10px;
        }
    }
</style>

<!-- Trademark Footer -->
<div class="trademark-footer">
    <p><span class="brand-name">CKCM Clinic</span> is a trademark of <span class="owner-name">John Rafael Flores</span>. © 2024 - 2025 CKCM Technologies, LLC.</p>
</div>

</body>

</html>