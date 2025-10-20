<?php
/**
 * Test Profile Picture Download
 * Quick test page to verify Google profile picture fetching
 */

session_start();
require_once 'config/db_connect.php';
require_once 'config/google_profile_picture_helper.php';

// Test Google ID (replace with your actual Google ID from error logs)
$test_google_id = isset($_GET['google_id']) ? $_GET['google_id'] : '';

// Test URLs
$test_urls = [];
if (!empty($test_google_id)) {
    $test_urls = [
        "Constructed URL (400px)" => "https://lh3.googleusercontent.com/a/{$test_google_id}=s400-c",
        "Constructed URL (200px)" => "https://lh3.googleusercontent.com/a/{$test_google_id}=s200-c",
        "Constructed URL (96px)" => "https://lh3.googleusercontent.com/a/{$test_google_id}=s96-c",
        "Without size param" => "https://lh3.googleusercontent.com/a/{$test_google_id}",
    ];
}

$download_result = null;
if (isset($_POST['test_download']) && !empty($_POST['test_url'])) {
    $test_url = $_POST['test_url'];
    $test_id = 'test_' . time();
    
    error_log("Test Profile Picture: Attempting download from: " . $test_url);
    $result = downloadGoogleProfilePicture($test_id, $test_url);
    
    if (!empty($result)) {
        $download_result = [
            'success' => true,
            'filename' => $result,
            'path' => 'student_pic/' . $result,
            'message' => 'Download successful!'
        ];
    } else {
        $download_result = [
            'success' => false,
            'message' => 'Download failed. Check error logs for details.'
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Profile Picture Download</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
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
        .form-group {
            margin: 20px 0;
        }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }
        input[type="text"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        button {
            background: #007B83;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }
        button:hover {
            background: #005f66;
        }
        .test-url {
            background: #f8f9fa;
            padding: 15px;
            margin: 10px 0;
            border-radius: 4px;
            border-left: 4px solid #007B83;
        }
        .test-url strong {
            display: block;
            margin-bottom: 5px;
            color: #0F172A;
        }
        .test-url code {
            display: block;
            background: white;
            padding: 8px;
            border-radius: 3px;
            font-size: 12px;
            word-break: break-all;
            margin: 5px 0;
        }
        .test-url img {
            max-width: 100px;
            border-radius: 50%;
            border: 2px solid #007B83;
            margin-top: 10px;
        }
        .result {
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
        }
        .result.success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        .result.error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        .result img {
            max-width: 150px;
            border-radius: 50%;
            border: 3px solid #007B83;
            margin-top: 10px;
        }
        .instructions {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
        }
        .instructions h3 {
            margin-top: 0;
            color: #856404;
        }
        .instructions ol {
            margin: 10px 0;
            padding-left: 20px;
        }
        .instructions code {
            background: white;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 Test Google Profile Picture Download</h1>
        
        <div class="instructions">
            <h3>📋 Instructions:</h3>
            <ol>
                <li>Sign in with Google on your main login page</li>
                <li>Check your PHP error log for: <code>Google Sign-In Handler: User data</code></li>
                <li>Find the line with <code>Full JWT Payload</code></li>
                <li>Copy the <code>"sub"</code> value (your Google ID)</li>
                <li>Paste it in the form below</li>
                <li>Click "Generate Test URLs" to see your profile picture URLs</li>
                <li>Click "Test Download" to verify the download function works</li>
            </ol>
        </div>

        <form method="GET">
            <div class="form-group">
                <label for="google_id">Your Google ID (from error logs):</label>
                <input type="text" name="google_id" id="google_id" 
                       value="<?php echo htmlspecialchars($test_google_id); ?>" 
                       placeholder="e.g., 123456789012345678901">
            </div>
            <button type="submit">Generate Test URLs</button>
        </form>

        <?php if (!empty($test_urls)): ?>
            <h2>🔗 Test URLs for Google ID: <?php echo htmlspecialchars($test_google_id); ?></h2>
            
            <?php foreach ($test_urls as $name => $url): ?>
                <div class="test-url">
                    <strong><?php echo $name; ?></strong>
                    <code><?php echo htmlspecialchars($url); ?></code>
                    
                    <form method="POST" style="margin-top: 10px;">
                        <input type="hidden" name="test_url" value="<?php echo htmlspecialchars($url); ?>">
                        <button type="submit" name="test_download">Test Download</button>
                    </form>
                    
                    <div style="margin-top: 10px;">
                        <strong>Preview (direct from Google):</strong><br>
                        <img src="<?php echo htmlspecialchars($url); ?>" 
                             alt="Profile Picture" 
                             onerror="this.src='system_images/default_avatar.svg'; this.style.border='2px solid red';">
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($download_result): ?>
            <div class="result <?php echo $download_result['success'] ? 'success' : 'error'; ?>">
                <h3><?php echo $download_result['success'] ? '✅ Success!' : '❌ Failed'; ?></h3>
                <p><?php echo $download_result['message']; ?></p>
                
                <?php if ($download_result['success']): ?>
                    <p><strong>Filename:</strong> <?php echo htmlspecialchars($download_result['filename']); ?></p>
                    <p><strong>Path:</strong> <?php echo htmlspecialchars($download_result['path']); ?></p>
                    <img src="<?php echo htmlspecialchars($download_result['path']); ?>" alt="Downloaded Profile Picture">
                <?php else: ?>
                    <p>Check your PHP error log for detailed error messages.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
            <h3>🔍 Debugging Tips:</h3>
            <ul>
                <li>Check PHP error log: <code>tail -f /path/to/error.log | grep "Google"</code></li>
                <li>Verify <code>student_pic/</code> folder exists and is writable (755)</li>
                <li>Test if cURL is enabled: <code>php -m | grep curl</code></li>
                <li>Check if images load directly in browser (paste URL)</li>
            </ul>
        </div>
    </div>
</body>
</html>
