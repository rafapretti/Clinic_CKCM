<?php
/**
 * Debug Profile Picture Download
 * Shows exactly what's happening with the download
 */

session_start();
require_once 'config/db_connect.php';
require_once 'config/google_profile_picture_helper.php';

header('Content-Type: text/html; charset=utf-8');

// Check if user has Google data in session
$has_google_data = isset($_SESSION['google_data']);
$google_data = $has_google_data ? $_SESSION['google_data'] : null;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Profile Picture</title>
    <style>
        body {
            font-family: 'Courier New', monospace;
            max-width: 1000px;
            margin: 20px auto;
            padding: 20px;
            background: #1e1e1e;
            color: #d4d4d4;
        }
        .section {
            background: #252526;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            border-left: 4px solid #007acc;
        }
        .success { border-left-color: #4ec9b0; }
        .error { border-left-color: #f48771; }
        .warning { border-left-color: #dcdcaa; }
        h1 { color: #4ec9b0; }
        h2 { color: #569cd6; margin-top: 0; }
        pre {
            background: #1e1e1e;
            padding: 15px;
            border-radius: 4px;
            overflow-x: auto;
            border: 1px solid #3e3e42;
        }
        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: bold;
            margin: 5px 0;
        }
        .status.ok { background: #4ec9b0; color: #1e1e1e; }
        .status.fail { background: #f48771; color: #1e1e1e; }
        .status.warn { background: #dcdcaa; color: #1e1e1e; }
        img {
            max-width: 200px;
            border-radius: 50%;
            border: 3px solid #007acc;
        }
        .test-btn {
            background: #007acc;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            margin: 5px;
        }
        .test-btn:hover { background: #005a9e; }
    </style>
</head>
<body>
    <h1>🔍 Profile Picture Debug Console</h1>
    
    <?php if ($has_google_data): ?>
        <div class="section success">
            <h2>✅ Session Data Found</h2>
            <pre><?php print_r($google_data); ?></pre>
        </div>
        
        <?php
        $google_id = $google_data['google_id'] ?? 'NOT SET';
        $profile_picture = $google_data['profile_picture'] ?? '';
        $profile_picture_url = $google_data['profile_picture_url'] ?? '';
        ?>
        
        <div class="section">
            <h2>📊 Profile Picture Status</h2>
            <p><strong>Google ID:</strong> <?php echo htmlspecialchars($google_id); ?></p>
            <p><strong>Downloaded Filename:</strong> 
                <?php if (!empty($profile_picture)): ?>
                    <span class="status ok">✓ <?php echo htmlspecialchars($profile_picture); ?></span>
                <?php else: ?>
                    <span class="status fail">✗ NOT DOWNLOADED</span>
                <?php endif; ?>
            </p>
            <p><strong>Profile Picture URL:</strong> 
                <?php if (!empty($profile_picture_url)): ?>
                    <span class="status ok">✓ PRESENT</span>
                    <br><code><?php echo htmlspecialchars($profile_picture_url); ?></code>
                <?php else: ?>
                    <span class="status fail">✗ NOT SET</span>
                <?php endif; ?>
            </p>
        </div>
        
        <?php if (!empty($profile_picture_url)): ?>
            <div class="section">
                <h2>🖼️ Image Preview</h2>
                <p><strong>Direct from Google:</strong></p>
                <img src="<?php echo htmlspecialchars($profile_picture_url); ?>" 
                     alt="Profile Picture" 
                     onerror="this.src='system_images/default_avatar.svg'; this.style.border='3px solid #f48771';">
                
                <?php if (!empty($profile_picture) && file_exists('student_pic/' . $profile_picture)): ?>
                    <p><strong>Downloaded File:</strong></p>
                    <img src="student_pic/<?php echo htmlspecialchars($profile_picture); ?>" 
                         alt="Downloaded Picture">
                <?php endif; ?>
            </div>
            
            <div class="section warning">
                <h2>🧪 Test Download</h2>
                <form method="POST">
                    <button type="submit" name="test_download" class="test-btn">🔽 Test Download Now</button>
                </form>
                
                <?php
                if (isset($_POST['test_download'])) {
                    echo "<h3>Download Test Results:</h3>";
                    echo "<pre>";
                    
                    // Enable error reporting
                    error_reporting(E_ALL);
                    ini_set('display_errors', 1);
                    
                    echo "Testing download for Google ID: $google_id\n";
                    echo "URL: $profile_picture_url\n\n";
                    
                    // Test download
                    $result = downloadGoogleProfilePicture($google_id, $profile_picture_url);
                    
                    if (!empty($result)) {
                        echo "✅ SUCCESS!\n";
                        echo "Downloaded file: $result\n";
                        echo "File path: student_pic/$result\n";
                        
                        if (file_exists("student_pic/$result")) {
                            $filesize = filesize("student_pic/$result");
                            echo "File size: " . number_format($filesize) . " bytes\n";
                            
                            // Update session
                            $_SESSION['google_data']['profile_picture'] = $result;
                            echo "\n✅ Session updated with new filename\n";
                            echo "Refresh page to see updated status\n";
                        }
                    } else {
                        echo "❌ DOWNLOAD FAILED\n";
                        echo "Check error log for details\n";
                    }
                    
                    echo "</pre>";
                }
                ?>
            </div>
            
            <div class="section">
                <h2>🔧 Manual Download Test</h2>
                <p>Test if cURL can download the image:</p>
                <form method="POST">
                    <button type="submit" name="test_curl" class="test-btn">Test cURL</button>
                </form>
                
                <?php
                if (isset($_POST['test_curl'])) {
                    echo "<h3>cURL Test Results:</h3>";
                    echo "<pre>";
                    
                    $test_file = 'student_pic/curl_test_' . time() . '.jpg';
                    $ch = curl_init($profile_picture_url);
                    $fp = fopen($test_file, 'wb');
                    
                    curl_setopt($ch, CURLOPT_FILE, $fp);
                    curl_setopt($ch, CURLOPT_HEADER, 0);
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                    
                    $success = curl_exec($ch);
                    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $error = curl_error($ch);
                    
                    curl_close($ch);
                    fclose($fp);
                    
                    echo "HTTP Code: $http_code\n";
                    echo "Success: " . ($success ? 'YES' : 'NO') . "\n";
                    
                    if ($error) {
                        echo "Error: $error\n";
                    }
                    
                    if (file_exists($test_file)) {
                        $size = filesize($test_file);
                        echo "File size: " . number_format($size) . " bytes\n";
                        
                        if ($size > 1000) {
                            echo "✅ File downloaded successfully!\n";
                        } else {
                            echo "❌ File too small (likely error page)\n";
                            unlink($test_file);
                        }
                    } else {
                        echo "❌ File not created\n";
                    }
                    
                    echo "</pre>";
                }
                ?>
            </div>
        <?php endif; ?>
        
        <div class="section">
            <h2>📁 student_pic/ Folder Contents</h2>
            <pre><?php
            $files = glob('student_pic/google_*');
            if (empty($files)) {
                echo "No Google profile pictures found\n";
            } else {
                foreach ($files as $file) {
                    $size = filesize($file);
                    $date = date('Y-m-d H:i:s', filemtime($file));
                    echo basename($file) . " - " . number_format($size) . " bytes - $date\n";
                }
            }
            ?></pre>
        </div>
        
    <?php else: ?>
        <div class="section error">
            <h2>❌ No Google Data in Session</h2>
            <p>You need to sign in with Google first.</p>
            <p><a href="login.php" style="color: #4ec9b0;">Go to Login Page</a></p>
        </div>
    <?php endif; ?>
    
    <div class="section">
        <h2>🔍 PHP Environment</h2>
        <pre><?php
        echo "cURL Enabled: " . (function_exists('curl_version') ? 'YES' : 'NO') . "\n";
        echo "allow_url_fopen: " . (ini_get('allow_url_fopen') ? 'YES' : 'NO') . "\n";
        echo "student_pic/ writable: " . (is_writable('student_pic/') ? 'YES' : 'NO') . "\n";
        echo "student_pic/ exists: " . (file_exists('student_pic/') ? 'YES' : 'NO') . "\n";
        ?></pre>
    </div>
</body>
</html>
