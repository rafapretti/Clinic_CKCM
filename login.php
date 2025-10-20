<?php
session_start();
require_once 'config/google_config.php';

$google_client_id = GOOGLE_CLIENT_ID;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="system_images/ckcm_logo.png" type="image/x-icon">
    <title>Login | CKCM Clinic</title>
    <link rel="stylesheet" href="css/main.css?v=<?php echo time(); ?>">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap" rel="stylesheet">
    
    <!-- Google Identity Services -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>
</head>

<body>
    <div class="login-container">
        <img src="system_images/ckcm_logo.png" alt="CKCM Clinic Logo">
        <h1>Clinic | CKCM, Inc.</h1>
        <p>Enter your credentials to access the system.</p>
        
        <!-- Success Messages -->
        <?php if (isset($_GET['reset']) && $_GET['reset'] === 'success'): ?>
            <div class="success-message">
                ✓ Your password has been reset successfully. Please log in with your new password.
            </div>
        <?php endif; ?>
        
        <!-- Error Messages -->
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="error-message">
                <?php
                echo htmlspecialchars($_SESSION['error_message']);
                unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>
        
        <!-- Unified Login Form -->
        <form id="unifiedLoginForm" action="login_process.php" method="POST" onsubmit="showLoadingScreen()">
            <input type="text" name="identifier" placeholder="Student ID / Email / Username" required autocomplete="username">
            
            <div class="password-container">
                <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
                <a href="forgot_password.php" class="forgot-password-link">Forgot your password?</a>
            </div>

            <button type="submit">Login</button>
        </form>

        <!-- Divider (Only for Student Login) -->
        <div id="googleDivider" class="divider">
            <span>OR</span>
        </div>

        <!-- Google Sign-In Button (Only for Student Login) -->
        <div id="googleSignInContainer">
            <?php if ($google_client_id !== 'YOUR_CLIENT_ID_HERE.apps.googleusercontent.com'): ?>
                <div id="g_id_onload"
                     data-client_id="<?php echo htmlspecialchars($google_client_id); ?>"
                     data-callback="handleGoogleSignIn"
                     data-auto_prompt="false"
                     data-cancel_on_tap_outside="true"
                     data-scope="https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email openid">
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
            <?php else: ?>
                <div class="google-config-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p><strong>Google Sign-In Not Configured</strong></p>
                    <p style="font-size: 12px; margin-top: 5px;">Please configure Google OAuth credentials in <code>/config/google_config.php</code></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Hidden form to submit Google credential -->
        <form id="googleSignInForm" action="google_signin_handler.php" method="POST" style="display:none;">
            <input type="hidden" name="credential" id="googleCredential">
        </form>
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
        // Handle Google Sign-In response
        function handleGoogleSignIn(response) {
            try {
                if (!response || !response.credential) {
                    console.error('No credential received from Google');
                    alert('Failed to sign in with Google. Please try again.');
                    return;
                }
                
                console.log('Google Sign-In successful, submitting credentials...');
                
                document.getElementById('googleCredential').value = response.credential;
                showLoadingScreen();
                document.getElementById('googleSignInForm').submit();
            } catch (error) {
                console.error('Error handling Google Sign-In:', error);
                alert('An error occurred during sign-in. Please try again.');
                hideLoadingScreen();
            }
        }
        
        function showLoadingScreen() {
            document.getElementById('loadingOverlay').style.display = 'flex';
        }
        
        function hideLoadingScreen() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            if (loadingOverlay) {
                loadingOverlay.style.display = 'none';
            }
        }
        
        window.onload = function() {
            console.log('Page loaded. Google Sign-In should be available.');
        };
    </script>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #ffffff;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100%25'%3E%3Cdefs%3E%3ClinearGradient id='a' gradientUnits='userSpaceOnUse' x1='0' x2='0' y1='0' y2='100%25' gradientTransform='rotate(0,800,368)'%3E%3Cstop offset='0' stop-color='%23ffffff'/%3E%3Cstop offset='1' stop-color='%230F172A'/%3E%3C/linearGradient%3E%3Cpattern patternUnits='userSpaceOnUse' id='b' width='300' height='250' x='0' y='0' viewBox='0 0 1080 900'%3E%3Cg fill-opacity='0.06'%3E%3Cpolygon fill='%23444' points='90 150 0 300 180 300'/%3E%3Cpolygon points='90 150 180 0 0 0'/%3E%3Cpolygon fill='%23AAA' points='270 150 360 0 180 0'/%3E%3Cpolygon fill='%23DDD' points='450 150 360 300 540 300'/%3E%3Cpolygon fill='%23999' points='450 150 540 0 360 0'/%3E%3Cpolygon points='630 150 540 300 720 300'/%3E%3Cpolygon fill='%23DDD' points='630 150 720 0 540 0'/%3E%3Cpolygon fill='%23444' points='810 150 720 300 900 300'/%3E%3Cpolygon fill='%23FFF' points='810 150 900 0 720 0'/%3E%3Cpolygon fill='%23DDD' points='990 150 900 300 1080 300'/%3E%3Cpolygon fill='%23444' points='990 150 1080 0 900 0'/%3E%3Cpolygon fill='%23DDD' points='90 450 0 600 180 600'/%3E%3Cpolygon points='90 450 180 300 0 300'/%3E%3Cpolygon fill='%23666' points='270 450 180 600 360 600'/%3E%3Cpolygon fill='%23AAA' points='270 450 360 300 180 300'/%3E%3Cpolygon fill='%23DDD' points='450 450 360 600 540 600'/%3E%3Cpolygon fill='%23999' points='450 450 540 300 360 300'/%3E%3Cpolygon fill='%23999' points='630 450 540 600 720 600'/%3E%3Cpolygon fill='%23FFF' points='630 450 720 300 540 300'/%3E%3Cpolygon points='810 450 720 600 900 600'/%3E%3Cpolygon fill='%23DDD' points='810 450 900 300 720 300'/%3E%3Cpolygon fill='%23AAA' points='990 450 900 600 1080 600'/%3E%3Cpolygon fill='%23444' points='990 450 1080 300 900 300'/%3E%3Cpolygon fill='%23222' points='90 750 0 900 180 900'/%3E%3Cpolygon points='270 750 180 900 360 900'/%3E%3Cpolygon fill='%23DDD' points='270 750 360 600 180 600'/%3E%3Cpolygon points='450 750 360 900 540 900'/%3E%3Cpolygon fill='%23666' points='450 750 540 600 360 600'/%3E%3Cpolygon fill='%23222' points='630 750 540 900 720 900'/%3E%3Cpolygon fill='%23FFF' points='630 750 720 600 540 600'/%3E%3Cpolygon points='810 750 720 900 900 900'/%3E%3Cpolygon fill='%23DDD' points='810 750 900 600 720 600'/%3E%3Cpolygon fill='%23AAA' points='990 750 900 900 1080 900'/%3E%3Cpolygon fill='%23444' points='990 750 1080 600 900 600'/%3E%3C/g%3E%3C/pattern%3E%3C/defs%3E%3Crect x='0' y='0' fill='url(%23a)' width='100%25' height='100%25'/%3E%3Crect x='0' y='0' fill='url(%23b)' width='100%25' height='100%25'/%3E%3C/svg%3E");
            background-attachment: fixed;
            background-size: cover;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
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

        /* Login Type Selector */
        .login-type-selector {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .type-btn {
            flex: 1;
            padding: 12px;
            border: 2px solid #DEE2E6;
            border-radius: 5px;
            background-color: #ffffff;
            color: #0F172A;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .type-btn:hover {
            border-color: var(--color1);
            background-color: #F8FAFC;
        }

        .type-btn.active {
            border-color: var(--button-bg);
            background-color: var(--button-bg);
            color: #ffffff;
        }

        .type-btn i {
            font-size: 16px;
        }

        /* Success and Error Messages */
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

        .login-container input[type="number"],
        .login-container input[type="text"],
        .login-container input[type="password"] {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #DEE2E6;
            color: #0F172A;
        }

        .login-container input[type="number"]:focus,
        .login-container input[type="text"]:focus,
        .login-container input[type="password"]:focus {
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

        .login-container button[type="submit"] {
            background-color: var(--button-bg);
            color: #ffffff;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            font-weight: 500;
        }

        .login-container button[type="submit"]:hover {
            background-color: var(--color3b);
        }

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

        .g_id_signin {
            width: 100% !important;
            margin-top: 10px;
        }

        .google-config-warning {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 5px;
            padding: 15px;
            text-align: center;
            color: #856404;
        }

        .google-config-warning i {
            font-size: 24px;
            margin-bottom: 10px;
            color: #ffc107;
        }

        .google-config-warning p {
            margin: 5px 0;
            color: #856404;
        }

        .google-config-warning code {
            background-color: #f8f9fa;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
            font-size: 11px;
        }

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

        .loading-message {
            margin-top: 20px;
            color: white;
            font-size: 1.4rem;
            font-weight: 500;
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

            .type-btn {
                font-size: 12px;
                padding: 10px;
            }

            .divider {
                margin: 15px 0;
            }

            .divider span {
                font-size: 12px;
            }
        }
    </style>

    <!-- Trademark Footer -->
    <div class="trademark-footer">
        <p><span class="brand-name">CKCM Clinic</span> is a trademark of <span class="owner-name">John Rafael Flores</span>. © 2024 - 2025 CKCM Technologies, LLC.</p>
    </div>

    <style>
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
</body>

</html>
