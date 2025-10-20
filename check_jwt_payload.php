<?php
/**
 * Check JWT Payload - See what Google is actually sending
 */
session_start();

if (!isset($_SESSION['google_data'])) {
    die("No Google data in session. Please sign in with Google first.");
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>JWT Payload Check</title>
    <style>
        body {
            font-family: monospace;
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
        }
        pre {
            background: #252526;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #007acc;
            overflow-x: auto;
        }
        h1 { color: #4ec9b0; }
        h2 { color: #569cd6; }
        .key { color: #9cdcfe; }
        .value { color: #ce9178; }
    </style>
</head>
<body>
    <h1>🔍 JWT Payload Analysis</h1>
    
    <h2>Session Data:</h2>
    <pre><?php print_r($_SESSION['google_data']); ?></pre>
    
    <h2>Analysis:</h2>
    <pre><?php
    $data = $_SESSION['google_data'];
    
    echo "Google ID: " . ($data['google_id'] ?? 'NOT SET') . "\n";
    echo "Email: " . ($data['email'] ?? 'NOT SET') . "\n";
    echo "First Name: " . ($data['first_name'] ?? 'NOT SET') . "\n";
    echo "Last Name: " . ($data['last_name'] ?? 'NOT SET') . "\n";
    echo "\n";
    echo "Profile Picture (downloaded): " . ($data['profile_picture'] ?? 'NOT SET') . "\n";
    echo "Profile Picture URL: " . ($data['profile_picture_url'] ?? 'NOT SET') . "\n";
    
    if (empty($data['profile_picture']) && empty($data['profile_picture_url'])) {
        echo "\n❌ PROBLEM: No profile picture data at all!\n";
        echo "This means Google's JWT token is NOT including the 'picture' field.\n";
    } elseif (!empty($data['profile_picture_url']) && empty($data['profile_picture'])) {
        echo "\n⚠️ PROBLEM: URL exists but download failed!\n";
        echo "The URL is: " . $data['profile_picture_url'] . "\n";
    } elseif (!empty($data['profile_picture'])) {
        echo "\n✅ SUCCESS: Profile picture downloaded!\n";
        echo "File: " . $data['profile_picture'] . "\n";
    }
    ?></pre>
    
    <h2>Ask Your Classmate:</h2>
    <pre>
Ask your classmate to check THEIR session data and see if they have:
1. A 'picture' field in the JWT payload
2. What OAuth method they're using (JWT or OAuth 2.0)
3. What scopes they configured
4. If they're using Google Identity Services or OAuth 2.0

Compare their setup with yours!
    </pre>
</body>
</html>
