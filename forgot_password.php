<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | CKCM Clinic</title>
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
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
        
        input[type="email"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #DEE2E6;
            color: #0F172A;
            font-size: 14px;
        }
        
        input[type="email"]:focus {
            outline: var(--color1) 1px solid;
        }
        
        .email-hint {
            font-size: 12px;
            color: #718096;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .email-hint i {
            font-size: 11px;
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
        
        .loading {
            display: none;
            text-align: center;
            margin-top: 15px;
        }
        
        .spinner {
            border: 3px solid #e2e8f0;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 0.8s linear infinite;
            margin: 0 auto;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .loading-text {
            margin-top: 12px;
            color: #718096;
            font-size: 14px;
            font-weight: 500;
        }
        
        .security-note {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 5px;
            margin-top: 15px;
            font-size: 12px;
            color: #606060;
            text-align: left;
        }
        
        .security-note strong {
            color: #0F172A;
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
        <h1>Forgot Password?</h1>
        <p>No worries! Enter your registered email address and we'll send you a secure link to reset your password.</p>
        
        <div id="messageDiv"></div>
        
        <form id="forgotPasswordForm" method="POST" action="send_reset_link_new.php">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       placeholder="your.email@ckcm.edu.ph" 
                       required
                       autocomplete="email">
                <div class="email-hint">
                    <i class="fas fa-info-circle"></i>
                    <span>Use your registered institutional email</span>
                </div>
            </div>
            
            <button type="submit" class="btn" id="submitBtn">Send Reset Link</button>
            
            <div class="loading" id="loading">
                <div class="spinner"></div>
                <p class="loading-text">Sending secure reset link...</p>
            </div>
        </form>
        
        <div class="security-note">
            <strong>Security Notice:</strong> The reset link will expire in 1 hour. If you don't receive an email, check your spam folder or try again.
        </div>
        
        <div class="back-link">
            <a href="index.php">← Back to Login</a>
        </div>
    </div>

    <script>
        const form = document.getElementById('forgotPasswordForm');
        const emailInput = document.getElementById('email');
        const submitBtn = document.getElementById('submitBtn');
        const loading = document.getElementById('loading');
        const messageDiv = document.getElementById('messageDiv');
        
        // Email validation
        emailInput.addEventListener('input', function() {
            this.classList.remove('error');
        });
        
        // Form submission
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const email = emailInput.value.trim();
            
            // Client-side validation
            if (!email) {
                showMessage('error', 'Please enter your email address');
                emailInput.classList.add('error');
                emailInput.focus();
                return;
            }
            
            if (!isValidEmail(email)) {
                showMessage('error', 'Please enter a valid email address');
                emailInput.classList.add('error');
                emailInput.focus();
                return;
            }
            
            // Disable form
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Sending...';
            loading.style.display = 'block';
            messageDiv.innerHTML = '';
            
            try {
                const response = await fetch('send_reset_link_new.php', {
                    method: 'POST',
                    body: new FormData(form)
                });
                
                const text = await response.text();
                
                try {
                    const data = JSON.parse(text);
                    
                    if (data.success) {
                        showMessage('success', data.message);
                        form.reset();
                        
                        // Show additional info if rate limited
                        if (data.wait_time) {
                            setTimeout(() => {
                                showMessage('warning', `Please wait ${data.wait_time} seconds before requesting another reset link.`);
                            }, 3000);
                        }
                    } else {
                        showMessage('error', data.message);
                        
                        // Show wait time if rate limited
                        if (data.wait_time) {
                            setTimeout(() => {
                                submitBtn.disabled = true;
                                let countdown = data.wait_time;
                                const interval = setInterval(() => {
                                    submitBtn.innerHTML = `<i class="fas fa-clock"></i> Wait ${countdown}s`;
                                    countdown--;
                                    if (countdown < 0) {
                                        clearInterval(interval);
                                        submitBtn.disabled = false;
                                        submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Reset Link';
                                    }
                                }, 1000);
                            }, 100);
                        }
                    }
                } catch (e) {
                    console.error('JSON parse error:', e);
                    console.error('Response:', text);
                    showMessage('error', 'Server error occurred. Please try again later.');
                }
            } catch (error) {
                console.error('Fetch error:', error);
                showMessage('error', 'Network error. Please check your connection and try again.');
            } finally {
                loading.style.display = 'none';
                if (!submitBtn.disabled) {
                    submitBtn.innerHTML = 'Send Reset Link';
                }
            }
        });
        
        function showMessage(type, message) {
            const className = type === 'success' ? 'success-message' : 'error-message';
            const icon = type === 'success' ? '✓' : '✗';
            
            messageDiv.innerHTML = `
                <div class="${className}">
                    ${icon} ${message}
                </div>
            `;
        }
        
        function isValidEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }
    </script>
</body>
</html>
