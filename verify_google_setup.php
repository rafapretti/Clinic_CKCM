<?php
/**
 * Google Sign-In Setup Verification Script
 * Run this script to verify your Google Sign-In setup is correct
 * 
 * Access: http://localhost/ckcmclinic/verify_google_setup.php
 */

// Prevent caching
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Start output buffering
ob_start();

// Configuration
$required_php_version = '7.0';
$required_extensions = ['mysqli', 'json', 'curl'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Google Sign-In Setup Verification</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .content {
            padding: 30px;
        }
        
        .check-section {
            margin-bottom: 30px;
            border-left: 4px solid #667eea;
            padding-left: 20px;
        }
        
        .check-section h2 {
            font-size: 20px;
            color: #333;
            margin-bottom: 15px;
        }
        
        .check-item {
            display: flex;
            align-items: center;
            padding: 12px;
            margin-bottom: 10px;
            background: #f8f9fa;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .check-item:hover {
            background: #e9ecef;
        }
        
        .status-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            font-weight: bold;
            font-size: 18px;
        }
        
        .status-success {
            background: #28a745;
            color: white;
        }
        
        .status-error {
            background: #dc3545;
            color: white;
        }
        
        .status-warning {
            background: #ffc107;
            color: #333;
        }
        
        .check-details {
            flex: 1;
        }
        
        .check-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .check-description {
            font-size: 13px;
            color: #666;
        }
        
        .code-block {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 15px;
            border-radius: 5px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            overflow-x: auto;
            margin-top: 10px;
        }
        
        .summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 5px;
            text-align: center;
            margin-top: 30px;
        }
        
        .summary h3 {
            font-size: 22px;
            margin-bottom: 10px;
        }
        
        .summary p {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background: white;
            color: #667eea;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
            margin-top: 15px;
            transition: all 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert-danger {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        
        .alert-warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
        }
        
        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔍 Google Sign-In Setup Verification</h1>
            <p>Checking your system configuration and setup...</p>
        </div>
        
        <div class="content">
            <?php
            $total_checks = 0;
            $passed_checks = 0;
            $critical_errors = [];
            
            // Check 1: PHP Version
            echo '<div class="check-section">';
            echo '<h2>1. PHP Environment</h2>';
            
            $php_version = phpversion();
            $php_check = version_compare($php_version, $required_php_version, '>=');
            $total_checks++;
            if ($php_check) $passed_checks++;
            
            echo '<div class="check-item">';
            echo '<div class="status-icon status-' . ($php_check ? 'success' : 'error') . '">' . ($php_check ? '✓' : '✗') . '</div>';
            echo '<div class="check-details">';
            echo '<div class="check-title">PHP Version: ' . $php_version . '</div>';
            echo '<div class="check-description">Required: PHP ' . $required_php_version . ' or higher</div>';
            echo '</div>';
            echo '</div>';
            
            if (!$php_check) {
                $critical_errors[] = "PHP version $php_version is too old. Please upgrade to PHP $required_php_version or higher.";
            }
            
            // Check required extensions
            foreach ($required_extensions as $ext) {
                $ext_loaded = extension_loaded($ext);
                $total_checks++;
                if ($ext_loaded) $passed_checks++;
                
                echo '<div class="check-item">';
                echo '<div class="status-icon status-' . ($ext_loaded ? 'success' : 'error') . '">' . ($ext_loaded ? '✓' : '✗') . '</div>';
                echo '<div class="check-details">';
                echo '<div class="check-title">PHP Extension: ' . $ext . '</div>';
                echo '<div class="check-description">' . ($ext_loaded ? 'Loaded' : 'Not loaded - Required for Google Sign-In') . '</div>';
                echo '</div>';
                echo '</div>';
                
                if (!$ext_loaded) {
                    $critical_errors[] = "PHP extension '$ext' is not loaded. Please enable it in php.ini.";
                }
            }
            
            echo '</div>';
            
            // Check 2: Database Connection
            echo '<div class="check-section">';
            echo '<h2>2. Database Configuration</h2>';
            
            $db_config_exists = file_exists('config/db_connect.php');
            $total_checks++;
            if ($db_config_exists) $passed_checks++;
            
            echo '<div class="check-item">';
            echo '<div class="status-icon status-' . ($db_config_exists ? 'success' : 'error') . '">' . ($db_config_exists ? '✓' : '✗') . '</div>';
            echo '<div class="check-details">';
            echo '<div class="check-title">Database Config File</div>';
            echo '<div class="check-description">' . ($db_config_exists ? 'config/db_connect.php exists' : 'config/db_connect.php not found') . '</div>';
            echo '</div>';
            echo '</div>';
            
            if ($db_config_exists) {
                require_once 'config/db_connect.php';
                
                $db_connected = !$conn->connect_error;
                $total_checks++;
                if ($db_connected) $passed_checks++;
                
                echo '<div class="check-item">';
                echo '<div class="status-icon status-' . ($db_connected ? 'success' : 'error') . '">' . ($db_connected ? '✓' : '✗') . '</div>';
                echo '<div class="check-details">';
                echo '<div class="check-title">Database Connection</div>';
                echo '<div class="check-description">' . ($db_connected ? 'Connected successfully' : 'Connection failed: ' . $conn->connect_error) . '</div>';
                echo '</div>';
                echo '</div>';
                
                if ($db_connected) {
                    // Check if student_tbl exists
                    $table_check = $conn->query("SHOW TABLES LIKE 'student_tbl'");
                    $table_exists = $table_check && $table_check->num_rows > 0;
                    $total_checks++;
                    if ($table_exists) $passed_checks++;
                    
                    echo '<div class="check-item">';
                    echo '<div class="status-icon status-' . ($table_exists ? 'success' : 'error') . '">' . ($table_exists ? '✓' : '✗') . '</div>';
                    echo '<div class="check-details">';
                    echo '<div class="check-title">Student Table</div>';
                    echo '<div class="check-description">' . ($table_exists ? 'student_tbl exists' : 'student_tbl not found') . '</div>';
                    echo '</div>';
                    echo '</div>';
                    
                    if ($table_exists) {
                        // Check for Google OAuth columns
                        $columns_check = $conn->query("SHOW COLUMNS FROM student_tbl LIKE 'google_id'");
                        $google_columns_exist = $columns_check && $columns_check->num_rows > 0;
                        $total_checks++;
                        if ($google_columns_exist) $passed_checks++;
                        
                        echo '<div class="check-item">';
                        echo '<div class="status-icon status-' . ($google_columns_exist ? 'success' : 'error') . '">' . ($google_columns_exist ? '✓' : '✗') . '</div>';
                        echo '<div class="check-details">';
                        echo '<div class="check-title">Google OAuth Columns</div>';
                        echo '<div class="check-description">' . ($google_columns_exist ? 'google_id, oauth_provider, is_google_user columns exist' : 'Google OAuth columns missing - Run migration SQL') . '</div>';
                        echo '</div>';
                        echo '</div>';
                        
                        if (!$google_columns_exist) {
                            $critical_errors[] = "Google OAuth columns are missing. Please run the migration SQL from GOOGLE_SIGNIN_SETUP_GUIDE.md";
                        }
                    } else {
                        $critical_errors[] = "student_tbl table does not exist. Please create the database schema.";
                    }
                } else {
                    $critical_errors[] = "Cannot connect to database. Check your database credentials in config/db_connect.php";
                }
            } else {
                $critical_errors[] = "Database configuration file not found.";
            }
            
            echo '</div>';
            
            // Check 3: Required Files
            echo '<div class="check-section">';
            echo '<h2>3. Required Files</h2>';
            
            $required_files = [
                'index.php' => 'Login page with Google Sign-In button',
                'google_signin_handler.php' => 'Google authentication handler',
                'student_dashboard.php' => 'Student dashboard (redirect target)'
            ];
            
            foreach ($required_files as $file => $description) {
                $file_exists = file_exists($file);
                $total_checks++;
                if ($file_exists) $passed_checks++;
                
                echo '<div class="check-item">';
                echo '<div class="status-icon status-' . ($file_exists ? 'success' : 'error') . '">' . ($file_exists ? '✓' : '✗') . '</div>';
                echo '<div class="check-details">';
                echo '<div class="check-title">' . $file . '</div>';
                echo '<div class="check-description">' . $description . '</div>';
                echo '</div>';
                echo '</div>';
                
                if (!$file_exists) {
                    $critical_errors[] = "Required file '$file' is missing.";
                }
            }
            
            echo '</div>';
            
            // Check 4: Directory Permissions
            echo '<div class="check-section">';
            echo '<h2>4. Directory Permissions</h2>';
            
            $upload_dir = 'student_pic/';
            $dir_exists = file_exists($upload_dir);
            $dir_writable = $dir_exists && is_writable($upload_dir);
            
            if (!$dir_exists) {
                @mkdir($upload_dir, 0755, true);
                $dir_exists = file_exists($upload_dir);
                $dir_writable = $dir_exists && is_writable($upload_dir);
            }
            
            $total_checks++;
            if ($dir_writable) $passed_checks++;
            
            echo '<div class="check-item">';
            echo '<div class="status-icon status-' . ($dir_writable ? 'success' : 'warning') . '">' . ($dir_writable ? '✓' : '⚠') . '</div>';
            echo '<div class="check-details">';
            echo '<div class="check-title">Upload Directory (student_pic/)</div>';
            echo '<div class="check-description">' . ($dir_writable ? 'Directory exists and is writable' : 'Directory not writable - Profile pictures may not save') . '</div>';
            echo '</div>';
            echo '</div>';
            
            echo '</div>';
            
            // Check 5: Google Client ID
            echo '<div class="check-section">';
            echo '<h2>5. Google Configuration</h2>';
            
            if (file_exists('index.php')) {
                $index_content = file_get_contents('index.php');
                preg_match('/\$google_client_id\s*=\s*[\'"]([^\'"]+)[\'"]/', $index_content, $matches);
                $client_id = isset($matches[1]) ? $matches[1] : '';
                $client_id_configured = !empty($client_id) && strlen($client_id) > 20;
                
                $total_checks++;
                if ($client_id_configured) $passed_checks++;
                
                echo '<div class="check-item">';
                echo '<div class="status-icon status-' . ($client_id_configured ? 'success' : 'error') . '">' . ($client_id_configured ? '✓' : '✗') . '</div>';
                echo '<div class="check-details">';
                echo '<div class="check-title">Google Client ID</div>';
                echo '<div class="check-description">' . ($client_id_configured ? 'Client ID configured in index.php' : 'Client ID not configured or invalid') . '</div>';
                if ($client_id_configured) {
                    echo '<div class="check-description" style="margin-top:5px; font-family:monospace; font-size:11px;">' . substr($client_id, 0, 30) . '...</div>';
                }
                echo '</div>';
                echo '</div>';
                
                if (!$client_id_configured) {
                    $critical_errors[] = "Google Client ID is not configured. Please set it in index.php (line 7).";
                }
            }
            
            echo '</div>';
            
            // Display Critical Errors
            if (!empty($critical_errors)) {
                echo '<div class="alert alert-danger">';
                echo '<strong>⚠️ Critical Issues Found:</strong>';
                echo '<ul style="margin-top:10px; margin-left:20px;">';
                foreach ($critical_errors as $error) {
                    echo '<li>' . htmlspecialchars($error) . '</li>';
                }
                echo '</ul>';
                echo '</div>';
            }
            
            // Summary
            $percentage = round(($passed_checks / $total_checks) * 100);
            $status_class = $percentage >= 90 ? 'success' : ($percentage >= 70 ? 'warning' : 'danger');
            
            echo '<div class="summary">';
            echo '<h3>Setup Status: ' . $passed_checks . '/' . $total_checks . ' Checks Passed</h3>';
            echo '<p>Your system is ' . $percentage . '% ready for Google Sign-In</p>';
            
            if ($percentage >= 90) {
                echo '<p style="margin-top:15px;">✅ <strong>Excellent!</strong> Your Google Sign-In setup is ready to use.</p>';
                echo '<a href="index.php" class="btn">Go to Login Page</a>';
            } elseif ($percentage >= 70) {
                echo '<p style="margin-top:15px;">⚠️ <strong>Almost there!</strong> Fix the warnings above for optimal performance.</p>';
                echo '<a href="GOOGLE_SIGNIN_SETUP_GUIDE.md" class="btn">View Setup Guide</a>';
            } else {
                echo '<p style="margin-top:15px;">❌ <strong>Action Required!</strong> Please fix the critical errors above.</p>';
                echo '<a href="GOOGLE_SIGNIN_SETUP_GUIDE.md" class="btn">View Setup Guide</a>';
            }
            
            echo '</div>';
            ?>
            
            <div style="text-align:center; margin-top:30px; padding-top:20px; border-top:1px solid #dee2e6; color:#666; font-size:13px;">
                <p>Google Sign-In Enhanced Version 2.0</p>
                <p style="margin-top:5px;">For detailed setup instructions, see <strong>GOOGLE_SIGNIN_SETUP_GUIDE.md</strong></p>
            </div>
        </div>
    </div>
</body>
</html>
<?php
ob_end_flush();
?>
