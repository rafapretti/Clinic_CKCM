<?php
// Debug Google OAuth Configuration
require_once 'config/google_config.php';

echo "<h1>Google OAuth Debug Info</h1>";
echo "<hr>";

echo "<h2>Current Configuration:</h2>";
echo "<strong>GOOGLE_REDIRECT_URI:</strong> " . GOOGLE_REDIRECT_URI . "<br>";
echo "<strong>Client ID:</strong> " . GOOGLE_CLIENT_ID . "<br>";
echo "<strong>Client Secret:</strong> " . substr(GOOGLE_CLIENT_SECRET, 0, 15) . "...<br>";

echo "<hr>";
echo "<h2>Server Variables:</h2>";
echo "<strong>\$_SERVER['HTTP_HOST']:</strong> " . $_SERVER['HTTP_HOST'] . "<br>";
echo "<strong>\$_SERVER['REQUEST_URI']:</strong> " . $_SERVER['REQUEST_URI'] . "<br>";
echo "<strong>\$_SERVER['PHP_SELF']:</strong> " . $_SERVER['PHP_SELF'] . "<br>";

echo "<hr>";
echo "<h2>Expected vs Actual:</h2>";
echo "<strong>Expected:</strong> http://localhost/ckcmclinic/google_callback.php<br>";
echo "<strong>Actual:</strong> " . GOOGLE_REDIRECT_URI . "<br>";

if (GOOGLE_REDIRECT_URI === 'http://localhost/ckcmclinic/google_callback.php') {
    echo "<p style='color:green;'><strong>✅ MATCH! Redirect URI is correct.</strong></p>";
} else {
    echo "<p style='color:red;'><strong>❌ MISMATCH! This is the problem.</strong></p>";
}

echo "<hr>";
echo "<h2>Google Console Settings Should Be:</h2>";
echo "<strong>Authorized JavaScript origins:</strong><br>";
echo "- http://localhost<br>";
echo "- http://127.0.0.1<br><br>";

echo "<strong>Authorized redirect URIs:</strong><br>";
echo "- http://localhost/ckcmclinic/google_callback.php<br>";
echo "- http://127.0.0.1/ckcmclinic/google_callback.php<br>";

echo "<hr>";
echo "<h2>Test Links:</h2>";
echo "<a href='http://localhost/ckcmclinic/google_callback.php' target='_blank'>Test Callback URL (localhost)</a><br>";
echo "<a href='http://127.0.0.1/ckcmclinic/google_callback.php' target='_blank'>Test Callback URL (127.0.0.1)</a><br>";

echo "<hr>";
echo "<p><a href='index.php'>← Back to Login</a></p>";
?>
