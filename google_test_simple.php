<?php
/**
 * Simple Google OAuth Test
 * This bypasses all helper files to test directly
 */

// Your credentials
$client_id = '736748495945-q63quekbdb329tkkxg2gsh2h3s5gkk.apps.googleusercontent.com';
$client_secret = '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';
$redirect_uri = 'http://localhost/ckcmclinic/google_callback.php';

// Build Google OAuth URL
$params = [
    'client_id' => $client_id,
    'redirect_uri' => $redirect_uri,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'access_type' => 'online',
    'prompt' => 'select_account'
];

$google_url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Google OAuth Simple Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
        }
        .info-box {
            background: #f0f0f0;
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .warning { background: #fff3cd; color: #856404; }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #4285f4;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 0;
        }
        .btn:hover { background: #357ae8; }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <h1>🔍 Google OAuth Simple Test</h1>
    
    <div class="info-box">
        <h2>Configuration Check:</h2>
        <p><strong>Client ID:</strong> <?php echo $client_id; ?></p>
        <p><strong>Redirect URI:</strong> <?php echo $redirect_uri; ?></p>
        <p><strong>Callback File:</strong> 
            <?php 
            if (file_exists(__DIR__ . '/google_callback.php')) {
                echo '<span style="color:green;">✅ EXISTS</span>';
            } else {
                echo '<span style="color:red;">❌ NOT FOUND</span>';
            }
            ?>
        </p>
    </div>

    <div class="info-box warning">
        <h2>⚠️ Before Testing:</h2>
        <p>Make sure in Google Cloud Console:</p>
        <ol>
            <li><strong>Authorized JavaScript origins:</strong> <code>http://localhost</code></li>
            <li><strong>Authorized redirect URIs:</strong> <code>http://localhost/ckcmclinic/google_callback.php</code></li>
            <li><strong>OAuth consent screen:</strong> Configured with app name "CKCMClinic"</li>
            <li><strong>Test users:</strong> Your email added as a test user</li>
        </ol>
    </div>

    <div class="info-box">
        <h2>Generated Google OAuth URL:</h2>
        <textarea style="width:100%;height:80px;font-size:11px;"><?php echo $google_url; ?></textarea>
    </div>

    <h2>🧪 Test Google Sign-In:</h2>
    <a href="<?php echo $google_url; ?>" class="btn">
        🔐 Sign in with Google
    </a>

    <div class="info-box warning">
        <h2>Expected Behavior:</h2>
        <p><strong>✅ Success:</strong> You'll be redirected to Google → Sign in → Redirected back to your site</p>
        <p><strong>❌ 404 Error:</strong> OAuth consent screen not configured properly in Google Console</p>
        <p><strong>❌ redirect_uri_mismatch:</strong> URIs don't match between code and Google Console</p>
    </div>

    <div class="info-box error">
        <h2>🚨 If You Still Get 404:</h2>
        <p>The problem is in <strong>Google Cloud Console</strong>, not your code. You need to:</p>
        <ol>
            <li>Go to: <a href="https://console.cloud.google.com/apis/credentials/consent" target="_blank">OAuth Consent Screen</a></li>
            <li>Make sure "Publishing status" is NOT "Needs setup"</li>
            <li>Click "EDIT APP" if needed</li>
            <li>Fill in ALL required fields (App name, User support email, Developer contact)</li>
            <li>Add your email in the "Test users" section</li>
            <li>Click "SAVE"</li>
            <li>Wait 5-10 minutes</li>
            <li>Try again in Incognito mode</li>
        </ol>
    </div>

    <hr>
    <p><a href="index.php">← Back to Login Page</a> | <a href="debug_google.php">Debug Page</a></p>
</body>
</html>
