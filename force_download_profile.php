<?php
/**
 * Force Download Profile Picture
 * This will manually download the profile picture using the most reliable method
 */

session_start();
require_once 'config/db_connect.php';

// Check if user has Google data
if (!isset($_SESSION['google_data'])) {
    die("No Google data in session. Please sign in with Google first.");
}

$google_data = $_SESSION['google_data'];
$google_id = $google_data['google_id'];
$profile_picture_url = $google_data['profile_picture_url'] ?? '';

if (empty($profile_picture_url)) {
    die("No profile picture URL available.");
}

// Force download using file_get_contents (simpler, more reliable)
function forceDownloadImage($url, $google_id) {
    $upload_dir = 'student_pic/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $filename = 'google_' . $google_id . '_' . time() . '.jpg';
    $filepath = $upload_dir . $filename;
    
    // Disable SSL verification for local testing
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: Mozilla/5.0\r\n",
            'timeout' => 30,
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
        ]
    ]);
    
    echo "Attempting to download from: $url<br>";
    
    $image_data = @file_get_contents($url, false, $context);
    
    if ($image_data === false) {
        echo "❌ Failed to download image<br>";
        return false;
    }
    
    $size = strlen($image_data);
    echo "Downloaded $size bytes<br>";
    
    if ($size < 1000) {
        echo "❌ File too small (likely error page)<br>";
        return false;
    }
    
    if (file_put_contents($filepath, $image_data) === false) {
        echo "❌ Failed to save image<br>";
        return false;
    }
    
    echo "✅ Image saved to: $filepath<br>";
    
    // Verify it's a valid image
    $image_info = @getimagesize($filepath);
    if ($image_info === false) {
        echo "❌ Invalid image file<br>";
        unlink($filepath);
        return false;
    }
    
    echo "✅ Valid image: {$image_info[0]}x{$image_info[1]} pixels<br>";
    
    return $filename;
}

// Try multiple URL variations
$url_variations = [
    $profile_picture_url,
    str_replace('/a/', '/a-/', $profile_picture_url),
    str_replace('/a-/', '/a/', $profile_picture_url),
    preg_replace('/=s\d+-c/', '=s400-c', $profile_picture_url),
    preg_replace('/=s\d+-c/', '', $profile_picture_url),
];

$url_variations = array_unique($url_variations);

echo "<h2>Trying " . count($url_variations) . " URL variations:</h2>";

$success = false;
$downloaded_filename = '';

foreach ($url_variations as $index => $url) {
    $attempt = $index + 1;
    echo "<h3>Attempt #$attempt:</h3>";
    
    $result = forceDownloadImage($url, $google_id);
    
    if ($result !== false) {
        $success = true;
        $downloaded_filename = $result;
        echo "<h2 style='color: green;'>✅ SUCCESS!</h2>";
        
        // Update session
        $_SESSION['google_data']['profile_picture'] = $downloaded_filename;
        echo "<p>Session updated with filename: $downloaded_filename</p>";
        echo "<p><a href='google_register.php'>Go back to registration page</a></p>";
        echo "<p><img src='student_pic/$downloaded_filename' style='max-width: 200px; border-radius: 50%;'></p>";
        break;
    }
    
    echo "<hr>";
}

if (!$success) {
    echo "<h2 style='color: red;'>❌ All attempts failed</h2>";
    echo "<p>Your Google account might not have a profile picture set.</p>";
    echo "<p>Go to <a href='https://myaccount.google.com/' target='_blank'>Google Account</a> and add a profile picture.</p>";
}
?>
