<?php
session_start();
require_once 'dbconnect.php';

// Handle phase change from query parameter
if (isset($_GET['phase']) && $_GET['phase'] === '1') {
    $_SESSION['registration_phase'] = 1;
    unset($_SESSION['temp_password']);
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit();
}

// If not coming from Google registration, redirect to login
if (!isset($_SESSION['temp_registration'])) {
    header('Location: login.php');
    exit();
}

// Set default phase if not set
$phase = isset($_SESSION['registration_phase']) ? $_SESSION['registration_phase'] : 1;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['studentNumber']) && !isset($_POST['programId'])) {
        $_SESSION['error'] = "Please fill in all required fields.";
    }
    // Phase 1: Student Number and Password verification
    else if ($phase === 1 && isset($_POST['studentNumber'], $_POST['password'], $_POST['confirmPassword'])) {
        $studentNumber = trim($_POST['studentNumber']);
        
        // Validate student number format
        if (!preg_match('/^[0-9]+$/', $studentNumber)) {
            $_SESSION['error'] = "Please enter a valid numeric student number.";
        } else if (strlen($studentNumber) !== 6) {
            $_SESSION['error'] = "Student number must be exactly 6 digits.";
        } else {
            // Check if student number already exists in database
            $checkSql = "SELECT studentNumber FROM students WHERE studentNumber = ?";
            $checkStmt = $con->prepare($checkSql);
            $checkStmt->bind_param("s", $studentNumber);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            
            if ($checkResult->num_rows > 0) {
                $_SESSION['error'] = "This student number is already registered. Please use a different student number or contact support if this is an error.";
            } else if ($_POST['password'] !== $_POST['confirmPassword']) {
                $_SESSION['error'] = "Passwords do not match.";
            } else if (strlen($_POST['password']) < 8) {
                $_SESSION['error'] = "Password must be at least 8 characters long.";
            } else {
                // Store password and student number temporarily and move to phase 2
                $_SESSION['temp_password'] = $_POST['password'];
                $_SESSION['temp_registration']['studentNumber'] = $studentNumber;  // Save the manually entered student number
                $_SESSION['registration_phase'] = 2;
                header('Location: ' . $_SERVER['PHP_SELF']);
                exit();
            }
        }
    }
    // Phase 2: Program and Year Level selection
    else if ($phase === 2 && isset($_POST['programId'], $_POST['yearLevel'])) {
        if (!isset($_SESSION['temp_password'])) {
            $_SESSION['error'] = "Password information missing. Please start over.";
            $_SESSION['registration_phase'] = 1;
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        }
        
        // Get active school year
        $schoolYearSql = "SELECT syId FROM school_years WHERE status = 'Active' LIMIT 1";
        $schoolYearResult = $con->query($schoolYearSql);
        
        if (!$schoolYearResult || $schoolYearResult->num_rows === 0) {
            $_SESSION['error'] = "Registration is currently not available. No active school year found.";
            header('Location: login.php');
            exit();
        }
        
        $schoolYear = $schoolYearResult->fetch_assoc();
        $syId = $schoolYear['syId'];
        
        $studentNumber = $_SESSION['temp_registration']['studentNumber'];
        $firstName = $_SESSION['temp_registration']['firstName'];
        $lastName = $_SESSION['temp_registration']['lastName'];
        $email = $_SESSION['temp_registration']['email'];
        $programId = $_POST['programId'];
        $yearLevel = $_POST['yearLevel'];
        $hashedPassword = password_hash($_SESSION['temp_password'], PASSWORD_DEFAULT);

        // Handle profile picture
        $profilePicturePath = null;
        if (!empty($_SESSION['temp_registration']['profilePicture'])) {
            // Include the download function
            require_once 'includes/download_image.php';
            
            // Download and save the profile picture
            $profilePicturePath = downloadGoogleProfileImage(
                $_SESSION['temp_registration']['profilePicture'],
                $studentNumber
            );
            
            if ($profilePicturePath === null) {
                error_log("Failed to download profile picture from: " . $_SESSION['temp_registration']['profilePicture']);
            }
        }
        
        // Double-check student number doesn't exist before inserting (race condition protection)
        $finalCheckSql = "SELECT studentNumber FROM students WHERE studentNumber = ?";
        $finalCheckStmt = $con->prepare($finalCheckSql);
        $finalCheckStmt->bind_param("s", $studentNumber);
        $finalCheckStmt->execute();
        $finalCheckResult = $finalCheckStmt->get_result();
        
        if ($finalCheckResult->num_rows > 0) {
            $_SESSION['error'] = "This student number was recently registered. Please start over with a different student number.";
            $_SESSION['registration_phase'] = 1;
            unset($_SESSION['temp_password']);
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        }
        
        // Insert new student record with syId and profile picture path
        $insertSql = "INSERT INTO students (studentNumber, fname, lname, email, programId, yLId, password, dateAdded, syId, profileImg) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)";
        $insertStmt = $con->prepare($insertSql);
        
        // Bind parameters - 9 parameters total (10th is NOW() in the SQL)
        $insertStmt->bind_param(
            "sssssssss",  // 9 's' for 9 string parameters
            $studentNumber, 
            $firstName, 
            $lastName, 
            $email, 
            $programId, 
            $yearLevel, 
            $hashedPassword, 
            $syId, 
            $profilePicturePath
        );
        
        // Debug: Log the profile picture path
        error_log("Profile Picture Path: " . ($profilePicturePath ?: 'NULL'));

        if ($insertStmt->execute()) {
            $newStudentId = $con->insert_id;

            // Set up session for the new user
            $_SESSION['userId'] = $newStudentId;
            $_SESSION['studentNumber'] = $studentNumber;
            $_SESSION['email'] = $email;
            $_SESSION['firstName'] = $firstName;
            $_SESSION['lastName'] = $lastName;
            $_SESSION['programId'] = $programId;
            $_SESSION['yearLevelId'] = $yearLevel;
            $_SESSION['userType'] = 'student';

            // Clear temporary registration data
            unset($_SESSION['temp_registration']);
            unset($_SESSION['temp_password']);
            unset($_SESSION['registration_phase']);

            // Log the registration
            try {
                $logSql = "INSERT INTO audit_logs (user_type, user_id, action, details, ip_address) 
                          VALUES ('Student', ?, 'Registration', 'Student registered via Google', ?)";
                $logStmt = $con->prepare($logSql);
                $ipAddress = $_SERVER['REMOTE_ADDR'];
                $logStmt->bind_param("is", $newStudentId, $ipAddress);
                $logStmt->execute();
            } catch (mysqli_sql_exception $e) {
                // Silently continue if audit_logs table doesn't exist
            }

            header('Location: studentboard.php');
            exit();
        } else {
            $_SESSION['error'] = "Error creating account: " . $con->error;
        }
    }
}

// Only fetch program and year level data if we're in phase 2
if ($phase === 2) {
    $programsSql = "SELECT programId, programName, programCode FROM programs WHERE status = 'Active'";
    $programsResult = $con->query($programsSql);

    $yearLevelsSql = "SELECT yLId, yearLevel FROM year_levels WHERE status = 'Active' ORDER BY levelOrder";
    $yearLevelsResult = $con->query($yearLevelsSql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Registration</title>
    <link rel="icon" href="img/ckcm.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0e1f3b;
            --accent-color: #facc15;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, rgb(87, 125, 188), rgb(9, 34, 74));
            background-attachment: fixed;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            color: white;
        }

        .card {
            background: rgba(9, 34, 74, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .form-label {
            color: var(--accent-color);
            font-weight: 500;
        }

        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding-right: 40px; /* Add space for the toggle icon */
        }

        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: var(--accent-color);
            color: white;
        }

        .form-select option {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary {
            background: var(--accent-color);
            border: none;
            color: var(--primary-color);
            font-weight: 600;
        }

        .btn-primary:hover {
            background: #e6b800;
            transform: translateY(-2px);
        }

        .password-container {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50px; /* Position relative to the container */
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--accent-color);
            z-index: 10;
            padding: 5px; /* Add some clickable padding */
        }

        .password-requirements {
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.7);
            margin-top: 0.5rem;
        }

        /* Custom Alert Styles */
        .custom-alert-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }

        .custom-alert-box {
            background: rgba(9, 34, 74, 0.95);
            border: 2px solid var(--accent-color);
            border-radius: 15px;
            padding: 30px;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .custom-alert-icon {
            font-size: 3rem;
            color: var(--accent-color);
            text-align: center;
            margin-bottom: 15px;
        }

        .custom-alert-message {
            color: white;
            text-align: center;
            font-size: 1.1rem;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        .custom-alert-button {
            background: var(--accent-color);
            color: var(--primary-color);
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .custom-alert-button:hover {
            background: #e6b800;
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center py-5">
    <!-- Custom Alert Modal -->
    <div class="custom-alert-overlay" id="customAlert">
        <div class="custom-alert-box">
            <div class="custom-alert-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="custom-alert-message" id="alertMessage"></div>
            <button class="custom-alert-button" onclick="closeCustomAlert()">OK</button>
        </div>
    </div>

    <div class="container">
        <div class="card w-100 mx-auto p-4 rounded-4 shadow-lg" style="max-width: 500px;">
            <div class="text-center mb-4">
                <img src="img/ckcm.png" class="mb-3" alt="Logo" style="max-width: 100px;">
                <h2 class="text-warning fw-bold"><?php echo $phase === 1 ? 'Verify Your Identity' : 'Complete Your Registration'; ?></h2>
                <p class="text-light"><?php echo $phase === 1 ? 'Please verify your student number and create a password.' : 'Please select your program and year level to complete registration.'; ?></p>
            </div>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <?php 
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" style="background: rgba(255, 255, 255, 0.1); color: white;" value="<?php echo htmlspecialchars($_SESSION['temp_registration']['email']); ?>" disabled>
                </div>

                <?php if ($phase === 1): ?>
                    <div class="mb-3">
                        <label for="studentNumber" class="form-label">Student Number</label>
                        <input type="text" class="form-control" name="studentNumber" id="studentNumber" required
                               placeholder="Enter your 6-digit student number" pattern="[0-9]{6}" maxlength="6"
                               title="Please enter a 6-digit numeric student number">
                        <div class="password-requirements">
                            Student number must be exactly 6 digits
                        </div>
                    </div>

                    <div class="mb-4 password-container">
                        <label for="password" class="form-label">Create Password</label>
                        <input type="password" class="form-control" name="password" id="password" required minlength="8">
                        <i class="toggle-password fas fa-eye-slash"></i>
                        <div class="password-requirements">
                            Password must be at least 8 characters long
                        </div>
                    </div>

                    <div class="mb-4 password-container">
                        <label for="confirmPassword" class="form-label">Confirm Password</label>
                        <input type="password" class="form-control" name="confirmPassword" id="confirmPassword" required>
                        <i class="toggle-password fas fa-eye-slash"></i>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 rounded-3 py-3">Next</button>

                <?php else: ?>
                    <div class="mb-3">
                        <label for="programId" class="form-label">Program</label>
                        <select class="form-select" name="programId" id="programId" required>
                            <option value="">Select your program</option>
                            <?php while ($program = $programsResult->fetch_assoc()): ?>
                                <option value="<?php echo $program['programId']; ?>">
                                    <?php echo !empty($program['programCode']) ? $program['programName'] . '(' . $program['programCode'] . ')' : $program['programName'] . ' '; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="yearLevel" class="form-label">Year Level</label>
                        <select class="form-select" name="yearLevel" id="yearLevel" required>
                            <option value="">Select your year level</option>
                            <?php while ($year = $yearLevelsResult->fetch_assoc()): ?>
                                <option value="<?php echo $year['yLId']; ?>">
                                    <?php echo $year['yearLevel']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="d-flex gap-3">
                        <button type="button" class="btn btn-secondary w-50 rounded-3 py-3" 
                                onclick="window.location.href='?phase=1'">Back</button>
                        <button type="submit" class="btn btn-primary w-50 rounded-3 py-3">Complete Registration</button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Custom Alert Function
        function showCustomAlert(message) {
            document.getElementById('alertMessage').textContent = message;
            document.getElementById('customAlert').style.display = 'flex';
        }

        function closeCustomAlert() {
            document.getElementById('customAlert').style.display = 'none';
        }

        // Close alert when clicking outside the box
        document.getElementById('customAlert').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCustomAlert();
            }
        });

        // Password visibility toggle
        document.querySelectorAll('.toggle-password').forEach(icon => {
            icon.addEventListener('click', e => {
                const input = e.target.previousElementSibling;
                const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                input.setAttribute('type', type);
                e.target.classList.toggle('fa-eye');
                e.target.classList.toggle('fa-eye-slash');
            });
        });

        // Form validation
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    
                    // Custom validation for Phase 1
                    const studentNumber = document.getElementById('studentNumber');
                    if (studentNumber) {
                        // Check if student number is exactly 6 digits
                        if (studentNumber.value.length !== 6) {
                            event.preventDefault();
                            showCustomAlert('Student number must be exactly 6 digits!');
                            return false;
                        }
                        
                        // Check if student number contains only digits
                        if (!/^[0-9]{6}$/.test(studentNumber.value)) {
                            event.preventDefault();
                            showCustomAlert('Student number must contain only numbers!');
                            return false;
                        }
                    }
                    
                    // Custom password validation
                    const password = document.getElementById('password');
                    const confirmPassword = document.getElementById('confirmPassword');
                    
                    if (password && confirmPassword) {
                        if (password.value !== confirmPassword.value) {
                            event.preventDefault();
                            showCustomAlert('Passwords do not match!');
                            return false;
                        }
                        
                        if (password.value.length < 8) {
                            event.preventDefault();
                            showCustomAlert('Password must be at least 8 characters long!');
                            return false;
                        }
                    }
                    
                    form.classList.add('was-validated')
                }, false)
            })
        })()
        
        // Real-time validation for student number input
        const studentNumberInput = document.getElementById('studentNumber');
        if (studentNumberInput) {
            studentNumberInput.addEventListener('input', function(e) {
                // Remove non-numeric characters
                this.value = this.value.replace(/[^0-9]/g, '');
                
                // Limit to 6 digits
                if (this.value.length > 6) {
                    this.value = this.value.slice(0, 6);
                }
            });
        }
    </script>
</body>
</html>