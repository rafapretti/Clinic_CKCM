<?php
/**
 * Google Sign-In Registration Form
 * For students who sign in with Google to complete their profile
 */

session_start();
require_once 'config/db_connect.php';

// Check if user has pending Google registration
if (!isset($_SESSION['google_registration_pending']) || !isset($_SESSION['google_data'])) {
    // Check if already logged in with complete profile
    if (isset($_SESSION['student_logged_in']) && isset($_SESSION['student']['is_google_user']) && $_SESSION['student']['is_google_user']) {
        header("Location: student_dashboard.php");
        exit();
    }
    header("Location: index.php");
    exit();
}

// Get Google data from session
$google_data = $_SESSION['google_data'];
$google_id = $google_data['google_id'];
$first_name = $google_data['first_name'];
$last_name = $google_data['last_name'];
$email = $google_data['email'];
$profile_picture = $google_data['profile_picture'] ?? '';

// Debug logging
error_log("Google Register: Profile Picture = " . ($profile_picture ?: 'EMPTY'));
error_log("Google Register: Profile Picture URL = " . ($google_data['profile_picture_url'] ?? 'NOT SET'));

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="theme-color" content="#0F172A">
    <link rel="icon" href="system_images/ckcm_logo.png" type="image/x-icon">
    <title>Complete Your Profile | CKCM Clinic</title>
    <link rel="stylesheet" href="css/main.css?v=<?php echo time(); ?>">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- SweetAlert -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #ffffff;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100%25'%3E%3Cdefs%3E%3ClinearGradient id='a' gradientUnits='userSpaceOnUse' x1='0' x2='0' y1='0' y2='100%25' gradientTransform='rotate(0,800,368)'%3E%3Cstop offset='0' stop-color='%23ffffff'/%3E%3Cstop offset='1' stop-color='%230F172A'/%3E%3C/linearGradient%3E%3Cpattern patternUnits='userSpaceOnUse' id='b' width='300' height='250' x='0' y='0' viewBox='0 0 1080 900'%3E%3Cg fill-opacity='0.06'%3E%3Cpolygon fill='%23444' points='90 150 0 300 180 300'/%3E%3Cpolygon points='90 150 180 0 0 0'/%3E%3Cpolygon fill='%23AAA' points='270 150 360 0 180 0'/%3E%3Cpolygon fill='%23DDD' points='450 150 360 300 540 300'/%3E%3Cpolygon fill='%23999' points='450 150 540 0 360 0'/%3E%3Cpolygon points='630 150 540 300 720 300'/%3E%3Cpolygon fill='%23DDD' points='630 150 720 0 540 0'/%3E%3Cpolygon fill='%23444' points='810 150 720 300 900 300'/%3E%3Cpolygon fill='%23FFF' points='810 150 900 0 720 0'/%3E%3Cpolygon fill='%23DDD' points='990 150 900 300 1080 300'/%3E%3Cpolygon fill='%23444' points='990 150 1080 0 900 0'/%3E%3Cpolygon fill='%23DDD' points='90 450 0 600 180 600'/%3E%3Cpolygon points='90 450 180 300 0 300'/%3E%3Cpolygon fill='%23666' points='270 450 180 600 360 600'/%3E%3Cpolygon fill='%23AAA' points='270 450 360 300 180 300'/%3E%3Cpolygon fill='%23DDD' points='450 450 360 600 540 600'/%3E%3Cpolygon fill='%23999' points='450 450 540 300 360 300'/%3E%3Cpolygon fill='%23999' points='630 450 540 600 720 600'/%3E%3Cpolygon fill='%23FFF' points='630 450 720 300 540 300'/%3E%3Cpolygon points='810 450 720 600 900 600'/%3E%3Cpolygon fill='%23DDD' points='810 450 900 300 720 300'/%3E%3Cpolygon fill='%23AAA' points='990 450 900 600 1080 600'/%3E%3Cpolygon fill='%23444' points='990 450 1080 300 900 300'/%3E%3Cpolygon fill='%23222' points='90 750 0 900 180 900'/%3E%3Cpolygon points='270 750 180 900 360 900'/%3E%3Cpolygon fill='%23DDD' points='270 750 360 600 180 600'/%3E%3Cpolygon points='450 750 360 900 540 900'/%3E%3Cpolygon fill='%23222' points='450 750 540 600 360 600'/%3E%3Cpolygon points='630 750 540 900 720 900'/%3E%3Cpolygon fill='%23444' points='630 750 720 600 540 600'/%3E%3Cpolygon fill='%23AAA' points='810 750 720 900 900 900'/%3E%3Cpolygon fill='%23666' points='810 750 900 600 720 600'/%3E%3Cpolygon fill='%23222' points='990 750 900 900 1080 900'/%3E%3Cpolygon fill='%23DDD' points='990 750 1080 600 900 600'/%3E%3C/g%3E%3C/pattern%3E%3C/defs%3E%3Crect x='0' y='0' fill='url(%23a)' width='100%25' height='100%25'/%3E%3Crect x='0' y='0' fill='url(%23b)' width='100%25' height='100%25'/%3E%3C/svg%3E");
            background-attachment: fixed;
            background-size: cover;
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .register-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            max-width: 800px;
            width: 100%;
            padding: 30px;
            margin: 20px auto;
        }

        .register-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .register-header img {
            width: 80px;
            margin-bottom: 15px;
        }

        .register-header h1 {
            color: #0F172A;
            font-size: 24px;
            margin-bottom: 10px;
        }

        .register-header p {
            color: #666;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .form-step {
            display: none;
        }

        .form-step.active {
            display: block;
        }

        .section-title {
            font-size: 18px;
            color: #0F172A;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #DEE2E6;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .input-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .input-group {
            display: flex;
            flex-direction: column;
        }

        .input-group label {
            color: #0F172A;
            font-weight: 500;
            margin-bottom: 5px;
            font-size: 13px;
        }

        .input-group label em {
            color: #999;
            font-weight: normal;
            font-size: 12px;
        }

        .input-group input,
        .input-group select,
        .input-group textarea {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #DEE2E6;
            color: #0F172A;
            font-size: 14px;
        }

        .input-group input:focus,
        .input-group select:focus,
        .input-group textarea:focus {
            outline: #007B83 1px solid;
            border-color: #007B83;
        }

        .input-group input[readonly] {
            background: #e9ecef;
            cursor: not-allowed;
        }

        .button-container {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            gap: 15px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background-color: #0F172A;
            color: white;
        }

        .btn-primary:hover {
            background-color: #007B83;
        }

        .btn-secondary {
            background: #DEE2E6;
            color: #0F172A;
            border: 1px solid #ccc;
        }

        .btn-secondary:hover {
            background: #c8ccd0;
        }

        .profile-preview {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .profile-preview img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007B83;
            box-shadow: 0 4px 12px rgba(0, 123, 131, 0.3);
            margin-bottom: 15px;
        }

        .profile-info {
            margin-top: 12px;
        }

        .profile-name {
            font-size: 18px;
            font-weight: 600;
            color: #0F172A;
            margin: 8px 0 4px 0;
        }

        .profile-email {
            font-size: 13px;
            color: #666;
            margin: 0 0 12px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .profile-status {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            margin-top: 8px;
        }

        .status-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .status-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .required {
            color: #e74c3c;
        }

        @media (max-width: 1024px) {
            .register-container {
                max-width: 700px;
                padding: 25px;
            }

            .input-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 12px;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 8px;
                min-height: 100vh;
                align-items: flex-start !important;
                padding-top: 10px;
            }

            .register-container {
                padding: 15px 12px;
                max-width: 100%;
                margin: 10px auto;
                border-radius: 10px;
            }

            .register-header img {
                width: 60px;
                margin-bottom: 10px;
            }

            .register-header h1 {
                font-size: 18px;
                margin-bottom: 6px;
            }

            .register-header p {
                font-size: 12px;
                margin-bottom: 15px;
            }

            .section-title {
                font-size: 15px;
                margin-bottom: 12px;
                padding-bottom: 8px;
            }

            .input-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .input-group {
                margin-bottom: 0;
            }

            .input-group label {
                font-size: 12px;
                margin-bottom: 4px;
                font-weight: 500;
            }

            .input-group label em {
                font-size: 10px;
            }

            .input-group input,
            .input-group select,
            .input-group textarea {
                font-size: 14px; /* Smaller but still readable */
                padding: 10px 12px; /* Reduced padding */
                border-radius: 6px;
                -webkit-appearance: none;
                appearance: none;
                min-height: 40px; /* Reduced height */
                height: auto;
            }

            .input-group select {
                background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%230F172A' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
                background-repeat: no-repeat;
                background-position: right 10px center;
                padding-right: 32px;
            }

            .input-group input[type="date"] {
                min-height: 40px;
                padding: 8px 12px;
            }

            .input-group input[type="number"] {
                min-height: 40px;
            }

            .input-group textarea {
                min-height: 80px;
                padding: 10px 12px;
            }

            .button-container {
                flex-direction: column;
                gap: 10px;
                margin-top: 20px;
            }

            .btn {
                width: 100%;
                padding: 12px;
                font-size: 14px;
                border-radius: 6px;
                min-height: 44px;
            }

            .profile-preview {
                padding: 15px;
                margin-bottom: 20px;
            }

            .profile-preview img {
                width: 80px;
                height: 80px;
            }

            .profile-name {
                font-size: 16px;
            }

            .profile-email {
                font-size: 12px;
            }

            .profile-status {
                font-size: 11px;
                padding: 5px 12px;
            }

            /* Password field mobile optimization */
            #auto_password {
                font-size: 14px !important;
                padding: 10px 40px 10px 12px !important;
                min-height: 40px !important;
            }

            .fa-copy {
                right: 12px !important;
                font-size: 16px !important;
                padding: 8px;
            }

            small {
                font-size: 11px !important;
                margin-top: 3px !important;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 5px;
                padding-top: 8px;
            }

            .register-container {
                padding: 12px 10px;
                margin: 8px auto;
                border-radius: 8px;
            }

            .register-header img {
                width: 55px;
                margin-bottom: 8px;
            }

            .register-header h1 {
                font-size: 17px;
                margin-bottom: 5px;
            }

            .register-header p {
                font-size: 11px;
                margin-bottom: 12px;
            }

            .section-title {
                font-size: 14px;
                margin-bottom: 10px;
                padding-bottom: 6px;
            }

            .input-grid {
                gap: 8px;
            }

            .input-group label {
                font-size: 11px;
                margin-bottom: 3px;
            }

            .input-group label em {
                font-size: 9px;
            }

            .input-group input,
            .input-group select,
            .input-group textarea {
                font-size: 13px;
                padding: 8px 10px;
                border-radius: 5px;
                min-height: 38px;
            }

            .input-group input[type="date"] {
                min-height: 38px;
                padding: 7px 10px;
            }

            .input-group textarea {
                min-height: 70px;
                padding: 8px 10px;
            }

            .btn {
                font-size: 13px;
                padding: 11px;
                min-height: 42px;
                border-radius: 6px;
            }

            .profile-preview img {
                width: 70px;
                height: 70px;
            }

            .profile-preview p {
                font-size: 11px;
            }

            .button-container {
                margin-top: 15px;
                gap: 8px;
            }

            #auto_password {
                font-size: 13px !important;
                padding: 8px 38px 8px 10px !important;
                min-height: 38px !important;
            }

            .fa-copy {
                right: 10px !important;
                font-size: 15px !important;
                padding: 6px;
            }

            small {
                font-size: 10px !important;
                margin-top: 2px !important;
            }
        }

        @media (max-width: 360px) {
            body {
                padding: 3px;
                padding-top: 5px;
            }

            .register-container {
                padding: 10px 8px;
                margin: 5px auto;
            }

            .register-header img {
                width: 50px;
                margin-bottom: 6px;
            }

            .register-header h1 {
                font-size: 16px;
                margin-bottom: 4px;
            }

            .register-header p {
                font-size: 10px;
                margin-bottom: 10px;
            }

            .section-title {
                font-size: 13px;
                margin-bottom: 8px;
                padding-bottom: 5px;
            }

            .input-grid {
                gap: 7px;
            }

            .input-group label {
                font-size: 10px;
                margin-bottom: 2px;
            }

            .input-group label em {
                font-size: 8px;
            }

            .input-group input,
            .input-group select,
            .input-group textarea {
                font-size: 12px;
                padding: 7px 9px;
                min-height: 36px;
            }

            .input-group input[type="date"] {
                min-height: 36px;
                padding: 6px 9px;
            }

            .input-group textarea {
                min-height: 65px;
            }

            .btn {
                font-size: 12px;
                padding: 10px;
                min-height: 40px;
            }

            .profile-preview img {
                width: 65px;
                height: 65px;
            }

            #auto_password {
                font-size: 12px !important;
                padding: 7px 36px 7px 9px !important;
                min-height: 36px !important;
            }

            .fa-copy {
                right: 9px !important;
                font-size: 14px !important;
                padding: 5px;
            }

            small {
                font-size: 9px !important;
            }
        }

        /* iOS specific fixes */
        @supports (-webkit-touch-callout: none) {
            .input-group input,
            .input-group select {
                -webkit-appearance: none;
                border-radius: 8px;
            }
        }

        /* Android specific fixes */
        @media screen and (-webkit-min-device-pixel-ratio: 0) and (min-resolution: .001dpcm) {
            .input-group select {
                background-position: right 10px center;
            }
        }
    </style>
</head>

<body>
    <div class="register-container">
        <div class="register-header">
            <img src="system_images/ckcm_logo.png" alt="CKCM Logo">
            <h1>Complete Your Profile</h1>
            <p>Please fill in the required information to access the clinic system</p>
        </div>

        <form id="register-form" action="save_google_registration.php" method="POST" enctype="multipart/form-data">

            <!-- Step 1: Personal Information -->
            <div class="form-step active" id="step-1">
                <h3 class="section-title">📋 Personal Information</h3>

                <?php 
                // Display profile picture if available (local file or Google URL)
                $display_picture = '';
                $picture_status = '';
                $status_class = '';
                
                if (!empty($profile_picture)) {
                    // Profile picture was downloaded successfully
                    $display_picture = 'student_pic/' . htmlspecialchars($profile_picture);
                    $picture_status = '✓ Profile picture fetched successfully';
                    $status_class = 'status-success';
                } elseif (!empty($google_data['profile_picture_url'])) {
                    // Fallback to Google URL if download failed
                    $display_picture = htmlspecialchars($google_data['profile_picture_url']);
                    $picture_status = '⚠ Using Google URL (will retry on save)';
                    $status_class = 'status-warning';
                } else {
                    // No profile picture available
                    $display_picture = 'system_images/default_avatar.svg';
                    $picture_status = 'ℹ No profile picture available';
                    $status_class = 'status-info';
                }
                ?>
                <div class="profile-preview">
                    <img src="<?php echo $display_picture; ?>" alt="Profile Picture" onerror="this.src='system_images/default_avatar.svg';">
                    <div class="profile-info">
                        <div class="profile-name"><?php echo htmlspecialchars($first_name . ' ' . $last_name); ?></div>
                        <div class="profile-email">
                            <i class="fas fa-envelope" style="font-size: 11px;"></i>
                            <?php echo htmlspecialchars($email); ?>
                        </div>
                        <span class="profile-status <?php echo $status_class; ?>">
                            <?php echo $picture_status; ?>
                        </span>
                    </div>
                </div>

                <div class="input-grid">
                    <div class="input-group">
                        <label for="student_id">Student ID <span class="required">*</span></label>
                        <input type="text" name="student_id" id="student_id" placeholder="Enter your 6-digit Student ID" maxlength="6" pattern="[0-9]{6}" required>
                        <small style="color: #666; display: block; margin-top: 4px; font-size: 11px;">
                            <i class="fas fa-info-circle"></i> Must be exactly 6 digits (e.g., 228719)
                        </small>
                    </div>

                    <div class="input-group">
                        <label for="first_name">First Name <span class="required">*</span></label>
                        <input type="text" name="first_name" id="first_name" value="<?php echo htmlspecialchars($first_name); ?>" readonly required>
                    </div>

                    <div class="input-group">
                        <label for="middle_name">Middle Name</label>
                        <input type="text" name="middle_name" id="middle_name">
                    </div>

                    <div class="input-group">
                        <label for="last_name">Last Name <span class="required">*</span></label>
                        <input type="text" name="last_name" id="last_name" value="<?php echo htmlspecialchars($last_name); ?>" readonly required>
                    </div>

                    <div class="input-group">
                        <label for="extension">Extension <em>(e.g., Jr., Sr.)</em></label>
                        <input type="text" name="extension" id="extension">
                    </div>

                    <div class="input-group">
                        <label for="email">Email <span class="required">*</span></label>
                        <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($email); ?>" readonly required>
                    </div>

                    <div class="input-group">
                        <label for="auto_password">Your Auto-Generated Password</label>
                        <div style="position: relative;">
                            <input type="text" id="auto_password" readonly style="width: 100%; padding-right: 40px;">
                            <i class="fas fa-copy" onclick="copyPassword()" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; color: #007B83; font-size: 16px;" title="Copy password"></i>
                        </div>
                        <small style="color: #666; display: block; margin-top: 4px; font-size: 11px;">
                            <i class="fas fa-info-circle"></i> Save this password - you'll need it to login!
                        </small>
                    </div>

                    <div class="input-group">
                        <label for="gender">Gender <span class="required">*</span></label>
                        <select name="gender" id="gender" required>
                            <option value="" selected disabled>Select Gender</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label for="birthdate">Date of Birth <span class="required">*</span></label>
                        <input type="date" name="birthdate" id="birthdate" required max="<?= date('Y-m-d'); ?>">
                    </div>

                    <div class="input-group">
                        <label for="age">Age</label>
                        <input type="number" name="age" id="age" readonly>
                    </div>

                    <div class="input-group">
                        <label for="birth_place">Birth Place <span class="required">*</span></label>
                        <input type="text" name="birth_place" id="birth_place" required>
                    </div>

                    <div class="input-group">
                        <label for="address">Address <span class="required">*</span></label>
                        <input type="text" name="address" id="address" required>
                    </div>

                    <div class="input-group">
                        <label for="religion">Religion <span class="required">*</span></label>
                        <select name="religion" id="religion" required>
                            <option value="" selected disabled>Select Religion</option>
                            <option value="Roman Catholic">Roman Catholic</option>
                            <option value="Muslim/Islam">Muslim/Islam</option>
                            <option value="Seventh Day Adventist">Seventh Day Adventist</option>
                            <option value="Mormons">Mormons</option>
                            <option value="Born Again">Born Again</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>

                    <div class="input-group" id="religion-others-group" style="display: none;">
                        <label for="religion_others">Please Specify Religion <span class="required">*</span></label>
                        <input type="text" name="religion_others" id="religion_others" placeholder="Enter your religion">
                    </div>

                    <div class="input-group">
                        <label for="marital_status">Marital Status <span class="required">*</span></label>
                        <select name="marital_status" id="marital_status" required>
                            <option value="" selected disabled>Select Marital Status</option>
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label for="department">College Department <span class="required">*</span></label>
                        <select name="department" id="department" required>
                            <option value="" selected disabled>Select Department</option>
                            <?php
                            $dept_query = "SELECT `course_id`, `course_name` FROM `course_tbl`";
                            $dept_result = $conn->query($dept_query);
                            if ($dept_result && $dept_result->num_rows > 0) {
                                while ($row = $dept_result->fetch_assoc()) {
                                    echo '<option value="' . htmlspecialchars($row['course_name']) . '">' . htmlspecialchars($row['course_name']) . '</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>

                    <div class="input-group">
                        <label for="year_level">Year Level <span class="required">*</span></label>
                        <select name="year_level" id="year_level" required>
                            <option value="" selected disabled>Select Year Level</option>
                            <?php
                            $year_lvl_query = "SELECT `year_lvl_id`, `year_lvl_name` FROM `year_lvl_tbl`";
                            $year_lvl_result = $conn->query($year_lvl_query);
                            if ($year_lvl_result && $year_lvl_result->num_rows > 0) {
                                while ($row = $year_lvl_result->fetch_assoc()) {
                                    echo '<option value="' . htmlspecialchars($row['year_lvl_name']) . '">' . htmlspecialchars($row['year_lvl_name']) . '</option>';
                                }
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="button-container">
                    <button type="button" class="btn btn-secondary" onclick="logout()">Logout</button>
                    <button type="button" class="btn btn-primary" id="next-1">Next →</button>
                </div>
            </div>

            <!-- Step 2: Emergency Contact Information -->
            <div class="form-step" id="step-2">
                <h3 class="section-title">🚨 Emergency Contact Information</h3>
                <p style="text-align: center; color: #666; margin-bottom: 20px;">At least one emergency contact is required</p>

                <h4 style="color: #667eea; margin-bottom: 15px;">Primary Contact</h4>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="eperson1_name">Name <span class="required">*</span></label>
                        <input type="text" name="eperson1_name" id="eperson1_name" required>
                    </div>

                    <div class="input-group">
                        <label for="eperson1_phone">Phone <span class="required">*</span></label>
                        <input type="tel" name="eperson1_phone" id="eperson1_phone" pattern="[0-9]{10,11}" placeholder="e.g., 09123456789" required>
                    </div>

                    <div class="input-group">
                        <label for="eperson1_relationship">Relationship <span class="required">*</span></label>
                        <input type="text" name="eperson1_relationship" id="eperson1_relationship" placeholder="e.g., Mother, Father, Guardian" required>
                    </div>
                </div>

                <h4 style="color: #667eea; margin: 25px 0 15px 0;">Secondary Contact <em style="color: #999;">(Optional)</em></h4>
                <div class="input-grid">
                    <div class="input-group">
                        <label for="eperson2_name">Name</label>
                        <input type="text" name="eperson2_name" id="eperson2_name">
                    </div>

                    <div class="input-group">
                        <label for="eperson2_phone">Phone</label>
                        <input type="tel" name="eperson2_phone" id="eperson2_phone" pattern="[0-9]{10,11}" placeholder="e.g., 09123456789">
                    </div>

                    <div class="input-group">
                        <label for="eperson2_relationship">Relationship</label>
                        <input type="text" name="eperson2_relationship" id="eperson2_relationship" placeholder="e.g., Sibling, Relative">
                    </div>
                </div>

                <div class="input-group" style="margin-top: 20px;">
                    <label for="additional_info">Additional Health Information <em>(Optional)</em></label>
                    <textarea name="additional_info" id="additional_info" rows="4" placeholder="Any allergies, medical conditions, or other health-related information..."></textarea>
                </div>

                <div class="button-container">
                    <button type="button" class="btn btn-secondary" id="prev-2">← Previous</button>
                    <button type="submit" class="btn btn-primary">Complete Registration ✓</button>
                </div>
            </div>
        </form>
    </div>

    <script>
        // Student ID validation - only allow numbers and max 6 digits
        $('#student_id').on('input', function() {
            let value = $(this).val().replace(/\D/g, ''); // Remove non-digits
            if (value.length > 6) {
                value = value.substring(0, 6); // Limit to 6 digits
            }
            $(this).val(value);
        });

        // Religion "Others" toggle
        $('#religion').on('change', function() {
            if ($(this).val() === 'Others') {
                $('#religion-others-group').slideDown();
                $('#religion_others').prop('required', true);
            } else {
                $('#religion-others-group').slideUp();
                $('#religion_others').prop('required', false);
                $('#religion_others').val('');
            }
        });

        // Step navigation
        $('#next-1').click(function() {
            // Validate Step 1 before proceeding
            const studentId = $('#student_id').val();
            
            if (!studentId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Student ID Required',
                    text: 'Please enter your Student ID before proceeding.',
                    confirmButtonColor: '#007B83'
                });
                $('#student_id').focus();
                return;
            }
            
            if (studentId.length !== 6) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Invalid Student ID',
                    text: 'Student ID must be exactly 6 digits (e.g., 228719)',
                    confirmButtonColor: '#007B83'
                });
                $('#student_id').focus();
                return;
            }
            
            $('#step-1').removeClass('active');
            $('#step-2').addClass('active');
            window.scrollTo(0, 0);
        });

        $('#prev-2').click(function() {
            $('#step-2').removeClass('active');
            $('#step-1').addClass('active');
            window.scrollTo(0, 0);
        });

        // Generate password on page load based on first name
        $(document).ready(function() {
            generatePassword();
        });

        // Generate password based on first name length
        function generatePassword() {
            const firstName = document.getElementById('first_name').value.trim();
            let password = '';
            if (firstName) {
                const words = firstName.split(/\s+/);
                let namepart = '';
                
                // Get first word of first name
                if (words.length > 0) {
                    namepart = words[0].toLowerCase();
                }
                
                // Generate password: full firstname + numbers equal to name length
                const numbersNeeded = namepart.length;
                let numbers = '';
                for (let i = 0; i < numbersNeeded; i++) {
                    numbers += (i % 9) + 1; // Cycles through 1-9
                }
                password = namepart + numbers;
            }
            document.getElementById('auto_password').value = password;
        }

        // Copy password to clipboard
        function copyPassword() {
            const passwordField = document.getElementById('auto_password');
            const copyIcon = document.querySelector('.fa-copy');
            
            passwordField.select();
            passwordField.setSelectionRange(0, 99999); // For mobile devices
            
            try {
                document.execCommand('copy');
                
                // Change icon to checkmark
                copyIcon.classList.remove('fa-copy');
                copyIcon.classList.add('fa-check');
                copyIcon.style.color = '#28a745';
                
                // Show toast notification
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Password copied!',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                });
                
                // Reset icon after 2 seconds
                setTimeout(() => {
                    copyIcon.classList.remove('fa-check');
                    copyIcon.classList.add('fa-copy');
                    copyIcon.style.color = '#007B83';
                }, 2000);
            } catch (err) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Failed to copy',
                    showConfirmButton: false,
                    timer: 2000
                });
            }
        }

        // Age calculation
        document.getElementById('birthdate').addEventListener('change', function() {
            const birthdate = new Date(this.value);
            const today = new Date();
            let age = today.getFullYear() - birthdate.getFullYear();
            const monthDiff = today.getMonth() - birthdate.getMonth();
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthdate.getDate())) {
                age--;
            }
            document.getElementById('age').value = age;
        });

        // Logout function with SweetAlert
        function logout() {
            Swal.fire({
                title: 'Are you sure?',
                text: 'Your registration will not be saved if you logout now.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, logout',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'student_logout.php';
                }
            });
        }

        // Form submission with validation
        $('#register-form').submit(function(e) {
            // Validate required fields before submission
            let isValid = true;
            let missingFields = [];
            
            // Check Step 1 required fields
            if (!$('#student_id').val() || $('#student_id').val().trim() === '') {
                missingFields.push('Student ID');
                isValid = false;
            }
            
            // Check Step 2 required fields (all fields in the form)
            if (!$('#gender').val()) {
                missingFields.push('Gender');
                isValid = false;
            }
            if (!$('#birthdate').val()) {
                missingFields.push('Date of Birth');
                isValid = false;
            }
            if (!$('#birth_place').val() || $('#birth_place').val().trim() === '') {
                missingFields.push('Birth Place');
                isValid = false;
            }
            if (!$('#address').val() || $('#address').val().trim() === '') {
                missingFields.push('Address');
                isValid = false;
            }
            if (!$('#religion').val()) {
                missingFields.push('Religion');
                isValid = false;
            }
            // Check if "Others" is selected and the specify field is empty
            if ($('#religion').val() === 'Others' && (!$('#religion_others').val() || $('#religion_others').val().trim() === '')) {
                missingFields.push('Religion Specification (Others)');
                isValid = false;
            }
            if (!$('#marital_status').val()) {
                missingFields.push('Marital Status');
                isValid = false;
            }
            if (!$('#department').val()) {
                missingFields.push('College Department');
                isValid = false;
            }
            if (!$('#year_level').val()) {
                missingFields.push('Year Level');
                isValid = false;
            }
            
            // Check Emergency Contact fields
            if (!$('#eperson1_name').val() || $('#eperson1_name').val().trim() === '') {
                missingFields.push('Emergency Contact Name');
                isValid = false;
            }
            
            // Validate phone number
            const phone = $('#eperson1_phone').val();
            if (!phone || phone.trim() === '') {
                missingFields.push('Emergency Contact Phone');
                isValid = false;
            } else {
                // Remove any non-numeric characters and check length
                const phoneDigits = phone.replace(/\D/g, '');
                if (phoneDigits.length < 10 || phoneDigits.length > 11) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid Phone Number',
                        text: 'Emergency contact phone must be 10-11 digits (e.g., 09123456789)',
                        confirmButtonColor: '#007B83'
                    });
                    return false;
                }
            }
            
            if (!$('#eperson1_relationship').val() || $('#eperson1_relationship').val().trim() === '') {
                missingFields.push('Emergency Contact Relationship');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Required Fields',
                    html: 'Please fill in the following required fields:<br><br><strong>' + missingFields.join('<br>') + '</strong>',
                    confirmButtonColor: '#007B83'
                });
                return false;
            }
            
            // Show loading if validation passes
            Swal.fire({
                title: 'Saving...',
                text: 'Please wait while we complete your registration',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        });
    </script>
</body>

</html>
