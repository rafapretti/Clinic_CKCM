<?php
/**
 * Google Profile Picture Download Helper
 * Enhanced system for downloading and managing Google profile pictures
 * 
 * Features:
 * - Multiple URL format attempts (high quality, medium quality, original)
 * - Robust error handling and logging
 * - File validation (size, type, integrity)
 * - Automatic cleanup of failed downloads
 * - Support for re-download attempts
 */

/**
 * Download Google profile picture with multiple fallback strategies
 * 
 * @param string $google_id Google user ID
 * @param string $picture_url Original Google picture URL
 * @param bool $force_redownload Force re-download even if file exists
 * @return string Filename on success, empty string on failure
 */
function downloadGoogleProfilePicture($google_id, $picture_url, $force_redownload = false) {
    if (empty($picture_url) || empty($google_id)) {
        error_log("Google Profile Picture: Missing required parameters (google_id or picture_url)");
        return '';
    }
    
    $upload_dir = 'student_pic/';
    
    // Create directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            error_log("Google Profile Picture: Failed to create upload directory: " . $upload_dir);
            return '';
        }
    }
    
    // Generate unique filename
    $filename = 'google_' . $google_id . '_' . time() . '.jpg';
    $filepath = $upload_dir . $filename;
    
    // Try multiple URL formats for better success rate
    // Extract Google ID if present in URL
    $google_id_from_url = '';
    if (preg_match('/\/a[-\/]?([A-Za-z0-9_-]+)/', $picture_url, $matches)) {
        $google_id_from_url = $matches[1];
    }
    
    $url_attempts = [
        // Attempt 1: Original URL as provided
        $picture_url,
        // Attempt 2: High quality (400x400)
        str_replace('=s96-c', '=s400-c', $picture_url),
        // Attempt 3: With /a- prefix (newer format)
        !empty($google_id_from_url) ? "https://lh3.googleusercontent.com/a-/{$google_id_from_url}=s400-c" : null,
        // Attempt 4: Without /a- prefix (older format)
        !empty($google_id_from_url) ? "https://lh3.googleusercontent.com/a/{$google_id_from_url}=s400-c" : null,
        // Attempt 5: Medium quality (200x200)
        str_replace('=s96-c', '=s200-c', $picture_url),
        // Attempt 6: No size parameter
        !empty($google_id_from_url) ? "https://lh3.googleusercontent.com/a/{$google_id_from_url}" : null,
        // Attempt 7: With query string
        (strpos($picture_url, '=s') === false) ? $picture_url . '?sz=400' : null,
    ];
    
    // Remove null values
    $url_attempts = array_filter($url_attempts);
    
    error_log("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
    error_log("🔽 STARTING PROFILE PICTURE DOWNLOAD");
    error_log("Google ID: " . $google_id);
    error_log("Original URL: " . $picture_url);
    error_log("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
    
    foreach ($url_attempts as $index => $url) {
        $attempt_num = $index + 1;
        error_log("Google Profile Picture: Attempt #{$attempt_num} - URL: " . $url);
        
        $result = downloadImageViaCurl($url, $filepath);
        
        if ($result['success']) {
            error_log("Google Profile Picture: SUCCESS on attempt #{$attempt_num} - File: {$filename}, Size: {$result['size']} bytes");
            return $filename;
        } else {
            error_log("Google Profile Picture: FAILED attempt #{$attempt_num} - Reason: {$result['error']}");
        }
    }
    
    error_log("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
    error_log("❌ ALL DOWNLOAD ATTEMPTS FAILED");
    error_log("Google ID: " . $google_id);
    error_log("Tried " . count($url_attempts) . " different URL formats");
    error_log("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
    return '';
}

/**
 * Download image using cURL with enhanced settings
 * 
 * @param string $url Image URL
 * @param string $filepath Destination file path
 * @return array ['success' => bool, 'size' => int, 'error' => string]
 */
function downloadImageViaCurl($url, $filepath) {
    // Initialize cURL
    $ch = curl_init($url);
    
    if (!$ch) {
        return [
            'success' => false,
            'size' => 0,
            'error' => 'Failed to initialize cURL'
        ];
    }
    
    // Open file for writing
    $fp = fopen($filepath, 'wb');
    
    if (!$fp) {
        curl_close($ch);
        return [
            'success' => false,
            'size' => 0,
            'error' => 'Failed to open file for writing: ' . $filepath
        ];
    }
    
    // Set cURL options for maximum compatibility
    curl_setopt_array($ch, [
        CURLOPT_FILE => $fp,
        CURLOPT_HEADER => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        CURLOPT_REFERER => 'https://accounts.google.com/',
        CURLOPT_HTTPHEADER => [
            'Accept: image/webp,image/apng,image/jpeg,image/png,image/*,*/*;q=0.8',
            'Accept-Language: en-US,en;q=0.9',
            'Cache-Control: no-cache',
            'Pragma: no-cache'
        ]
    ]);
    
    // Execute download
    $success = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    
    // Close resources
    curl_close($ch);
    fclose($fp);
    
    // Validate download
    if (!$success) {
        // Clean up failed download
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        return [
            'success' => false,
            'size' => 0,
            'error' => 'cURL execution failed: ' . $curl_error
        ];
    }
    
    // Check HTTP response code
    if ($http_code != 200) {
        // Clean up failed download
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        return [
            'success' => false,
            'size' => 0,
            'error' => 'HTTP error code: ' . $http_code
        ];
    }
    
    // Check file exists and has content
    if (!file_exists($filepath)) {
        return [
            'success' => false,
            'size' => 0,
            'error' => 'File does not exist after download'
        ];
    }
    
    $filesize = filesize($filepath);
    
    // Reject images smaller than 1KB (likely error/placeholder images)
    if ($filesize < 1000) {
        unlink($filepath);
        return [
            'success' => false,
            'size' => $filesize,
            'error' => 'File too small (likely error page): ' . $filesize . ' bytes'
        ];
    }
    
    // Validate image file
    $image_info = @getimagesize($filepath);
    if ($image_info === false) {
        unlink($filepath);
        return [
            'success' => false,
            'size' => $filesize,
            'error' => 'Invalid image file (failed getimagesize check)'
        ];
    }
    
    // Success!
    return [
        'success' => true,
        'size' => $filesize,
        'error' => ''
    ];
}

/**
 * Download profile picture using file_get_contents as fallback
 * (Some servers may have cURL disabled)
 * 
 * @param string $url Image URL
 * @param string $filepath Destination file path
 * @return array ['success' => bool, 'size' => int, 'error' => string]
 */
function downloadImageViaFileGetContents($url, $filepath) {
    // Create stream context with headers
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36\r\n" .
                       "Accept: image/*\r\n" .
                       "Referer: https://accounts.google.com/\r\n",
            'timeout' => 30,
            'follow_location' => 1,
            'max_redirects' => 10
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ]);
    
    // Download image
    $image_data = @file_get_contents($url, false, $context);
    
    if ($image_data === false) {
        return [
            'success' => false,
            'size' => 0,
            'error' => 'file_get_contents failed to download image'
        ];
    }
    
    // Check size
    $size = strlen($image_data);
    if ($size < 1000) {
        return [
            'success' => false,
            'size' => $size,
            'error' => 'Downloaded data too small: ' . $size . ' bytes'
        ];
    }
    
    // Save to file
    $result = file_put_contents($filepath, $image_data);
    
    if ($result === false) {
        return [
            'success' => false,
            'size' => 0,
            'error' => 'Failed to write image data to file'
        ];
    }
    
    // Validate image
    $image_info = @getimagesize($filepath);
    if ($image_info === false) {
        unlink($filepath);
        return [
            'success' => false,
            'size' => $size,
            'error' => 'Invalid image file'
        ];
    }
    
    return [
        'success' => true,
        'size' => $size,
        'error' => ''
    ];
}

/**
 * Get existing profile picture filename for a Google ID
 * 
 * @param string $google_id Google user ID
 * @return string|null Filename if found, null otherwise
 */
function getExistingGoogleProfilePicture($google_id) {
    $upload_dir = 'student_pic/';
    
    if (!file_exists($upload_dir)) {
        return null;
    }
    
    // Search for existing files matching the pattern
    $pattern = $upload_dir . 'google_' . $google_id . '_*.jpg';
    $files = glob($pattern);
    
    if (!empty($files)) {
        // Return the most recent file
        usort($files, function($a, $b) {
            return filemtime($b) - filemtime($a);
        });
        return basename($files[0]);
    }
    
    return null;
}

/**
 * Delete old profile pictures for a Google ID (cleanup)
 * 
 * @param string $google_id Google user ID
 * @param string $keep_filename Filename to keep (optional)
 * @return int Number of files deleted
 */
function cleanupOldGoogleProfilePictures($google_id, $keep_filename = null) {
    $upload_dir = 'student_pic/';
    
    if (!file_exists($upload_dir)) {
        return 0;
    }
    
    $pattern = $upload_dir . 'google_' . $google_id . '_*.jpg';
    $files = glob($pattern);
    $deleted_count = 0;
    
    foreach ($files as $file) {
        $filename = basename($file);
        
        // Skip the file we want to keep
        if ($keep_filename && $filename === $keep_filename) {
            continue;
        }
        
        if (unlink($file)) {
            $deleted_count++;
            error_log("Google Profile Picture: Deleted old file: " . $filename);
        }
    }
    
    return $deleted_count;
}
?>
