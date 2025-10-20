<?php
/**
 * Quick script to get your Google ID from session
 */
session_start();

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Get Google ID</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #0F172A;
            border-bottom: 2px solid #007B83;
            padding-bottom: 10px;
        }
        .google-id {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            border-left: 4px solid #007B83;
            margin: 20px 0;
            font-family: monospace;
            font-size: 16px;
            word-break: break-all;
        }
        .copy-btn {
            background: #007B83;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .copy-btn:hover {
            background: #005f66;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
        }
        .instructions {
            background: #fff3cd;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
        }
        code {
            background: #e9ecef;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔑 Get Your Google ID</h1>
        
        <?php if (isset($_SESSION['google_data']) && isset($_SESSION['google_data']['google_id'])): ?>
            <div class="success">
                <strong>✅ Success!</strong> Your Google ID has been found in the session.
            </div>
            
            <h2>Your Google ID:</h2>
            <div class="google-id" id="googleId">
                <?php echo htmlspecialchars($_SESSION['google_data']['google_id']); ?>
            </div>
            
            <button class="copy-btn" onclick="copyGoogleId()">📋 Copy Google ID</button>
            
            <div class="instructions">
                <h3>📋 Next Steps:</h3>
                <ol>
                    <li>Click "Copy Google ID" button above</li>
                    <li>Go to: <code>test_profile_picture.php</code></li>
                    <li>Paste the Google ID in the form</li>
                    <li>Click "Generate Test URLs"</li>
                    <li>Test the download function</li>
                </ol>
            </div>
            
            <div style="margin-top: 20px;">
                <a href="test_profile_picture.php?google_id=<?php echo urlencode($_SESSION['google_data']['google_id']); ?>" 
                   style="background: #007B83; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block;">
                    🚀 Go to Test Page (with Google ID pre-filled)
                </a>
            </div>
            
        <?php elseif (isset($_SESSION['student']) && isset($_SESSION['student']['user_id'])): ?>
            <div class="error">
                <strong>⚠️ Already Logged In</strong><br>
                You're already logged in with a complete account. Google ID is not stored in session for existing users.
            </div>
            
            <div class="instructions">
                <h3>To get your Google ID:</h3>
                <ol>
                    <li>Logout from your current session</li>
                    <li>Sign in with Google again</li>
                    <li>Come back to this page before completing registration</li>
                </ol>
                <p><strong>Or check the database:</strong></p>
                <pre style="background: #f8f9fa; padding: 10px; border-radius: 4px;">
SELECT google_id FROM student_tbl WHERE email = 'johnflores@ckcm.edu.ph';
                </pre>
            </div>
            
        <?php else: ?>
            <div class="error">
                <strong>❌ No Google Data Found</strong><br>
                You need to sign in with Google first.
            </div>
            
            <div class="instructions">
                <h3>📋 Steps to Get Your Google ID:</h3>
                <ol>
                    <li>Go to: <a href="index.php">index.php</a></li>
                    <li>Click "Sign in with Google"</li>
                    <li>After signing in, come back to this page</li>
                    <li>Your Google ID will be displayed here</li>
                </ol>
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
            <h3>🔍 Session Debug Info:</h3>
            <details>
                <summary style="cursor: pointer; color: #007B83; font-weight: 600;">Click to view session data</summary>
                <pre style="background: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; margin-top: 10px;">
<?php 
echo "Session Data:\n";
echo "=============\n\n";

if (isset($_SESSION['google_data'])) {
    echo "Google Data:\n";
    print_r($_SESSION['google_data']);
    echo "\n";
}

if (isset($_SESSION['student'])) {
    echo "Student Data:\n";
    print_r($_SESSION['student']);
    echo "\n";
}

if (empty($_SESSION)) {
    echo "No session data found.\n";
}
?>
                </pre>
            </details>
        </div>
    </div>
    
    <script>
        function copyGoogleId() {
            const googleId = document.getElementById('googleId').textContent.trim();
            navigator.clipboard.writeText(googleId).then(() => {
                alert('✅ Google ID copied to clipboard!\n\n' + googleId);
            }).catch(err => {
                console.error('Failed to copy:', err);
                alert('❌ Failed to copy. Please select and copy manually.');
            });
        }
    </script>
</body>
</html>
