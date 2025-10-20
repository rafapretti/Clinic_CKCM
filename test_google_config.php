<?php
/**
 * Test Google OAuth Configuration
 * Visit this file in your browser to verify settings
 */

require_once 'config/google_config.php';
require_once 'config/google_oauth_helper.php';

echo "<h1>Google OAuth Configuration Test</h1>";
echo "<hr>";

echo "<h2>Configuration Values:</h2>";
echo "<strong>Client ID:</strong> " . GOOGLE_CLIENT_ID . "<br>";
echo "<strong>Client Secret:</strong> " . substr(GOOGLE_CLIENT_SECRET, 0, 10) . "... (hidden)<br>";
echo "<strong>Redirect URI:</strong> " . GOOGLE_REDIRECT_URI . "<br>";
echo "<strong>Auth URL:</strong> " . GOOGLE_AUTH_URL . "<br>";
echo "<strong>Token URL:</strong> " . GOOGLE_TOKEN_URL . "<br>";
echo "<strong>User Info URL:</strong> " . GOOGLE_USERINFO_URL . "<br>";
echo "<strong>Scopes:</strong> " . GOOGLE_SCOPES . "<br>";

echo "<hr>";
echo "<h2>Generated Login URL:</h2>";
$login_url = getGoogleLoginUrl();
echo "<textarea style='width:100%;height:100px;'>$login_url</textarea><br>";
echo "<a href='$login_url' style='display:inline-block;margin-top:10px;padding:10px 20px;background:#4285f4;color:white;text-decoration:none;border-radius:5px;'>Test Google Sign-In</a>";

echo "<hr>";
echo "<h2>Expected Redirect URI in Google Console:</h2>";
echo "<code>http://localhost/ckcmclinic/google_callback.php</code><br>";
echo "<code>http://127.0.0.1/ckcmclinic/google_callback.php</code>";

echo "<hr>";
echo "<h2>Callback File Check:</h2>";
$callback_file = __DIR__ . '/google_callback.php';
if (file_exists($callback_file)) {
    echo "✅ <strong style='color:green;'>google_callback.php exists</strong><br>";
    echo "File path: $callback_file";
} else {
    echo "❌ <strong style='color:red;'>google_callback.php NOT FOUND</strong><br>";
    echo "Expected path: $callback_file";
}

echo "<hr>";
echo "<h2>cURL Check:</h2>";
if (function_exists('curl_version')) {
    $curl_info = curl_version();
    echo "✅ <strong style='color:green;'>cURL is enabled</strong><br>";
    echo "Version: " . $curl_info['version'];
} else {
    echo "❌ <strong style='color:red;'>cURL is NOT enabled</strong><br>";
    echo "You need to enable cURL extension in php.ini";
}

echo "<hr>";
echo "<p><a href='index.php'>← Back to Login Page</a></p>";
?>
