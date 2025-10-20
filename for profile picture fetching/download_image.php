<?php
function downloadGoogleProfileImage($url, $studentNumber) {
    if (empty($url)) {
        return null;
    }
    
    $uploadDir = 'uploads/profile_images/';
    
    // Create upload directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate a unique filename
    $filename = uniqid() . '_' . $studentNumber . '.jpg';
    $filepath = $uploadDir . $filename;
    
    // Initialize cURL
    $ch = curl_init($url);
    $fp = fopen($filepath, 'wb');
    
    // Set cURL options
    curl_setopt($ch, CURLOPT_FILE, $fp);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    // Execute cURL request
    $success = curl_exec($ch);
    
    // Close resources
    curl_close($ch);
    fclose($fp);
    
    // Check if the file was downloaded successfully
    if ($success && file_exists($filepath) && filesize($filepath) > 0) {
        return $filepath;
    } else {
        // Clean up if download failed
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        return null;
    }
}
?>
