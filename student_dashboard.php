<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require 'config/db_connect.php';
session_start();

// Check if the student is logged in
if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

// Check if Google user has incomplete profile
if (isset($_SESSION['student']['is_google_user']) && $_SESSION['student']['is_google_user'] && 
    isset($_SESSION['student']['profile_incomplete']) && $_SESSION['student']['profile_incomplete']) {
    header("Location: google_register.php");
    exit();
}

// --- Check for any pending medicine request for this student (any medicine, any date) ---
$pending_req_result = $conn->query("SELECT COUNT(*) as cnt FROM medicine_requests WHERE student_id = '".$_SESSION['student']['student_id']."' AND status = 'pending'");
$has_pending_request = false;
if ($pending_req_result && $row = $pending_req_result->fetch_assoc()) {
    $has_pending_request = ($row['cnt'] > 0);
}

// Fetch records for the logged-in student (updated SQL)
$student_id = $_SESSION['student']['student_id'];
$sql = "SELECT `record_id`, `student_id`, `record_type`,
        COALESCE(NULLIF(`record_date`, '0000-00-00'), DATE(`record_datetime`)) as record_date,
        COALESCE(NULLIF(`record_time`, '00:00:00'), TIME(`record_datetime`)) as record_time,
        DATE_FORMAT(COALESCE(NULLIF(`record_time`, '00:00:00'), `record_datetime`), '%h:%i %p') as formatted_time,
        `student_name`, `student_department`, `chief_complaint`, `treatment`, `medicine_taken`
        FROM `record_tbl`
        WHERE `student_id` = ?
        ORDER BY COALESCE(NULLIF(`record_date`, '0000-00-00'), DATE(`record_datetime`)) DESC, 
                 COALESCE(NULLIF(`record_time`, '00:00:00'), TIME(`record_datetime`)) DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$records = $stmt->get_result();

// Fetch latest vital signs for the student
$vital_sql = "SELECT `blood_pressure`, `temperature`, `pulse_rate`, `respiratory_rate`, `height`, `weight`, `vital_status`
              FROM `vital_tbl`
              WHERE `student_id` = ?
              ORDER BY `datetime_created` DESC
              LIMIT 1";
$vital_stmt = $conn->prepare($vital_sql);
$vital_stmt->bind_param("s", $student_id);
$vital_stmt->execute();
$vital_result = $vital_stmt->get_result();
$vital = $vital_result->fetch_assoc();

// Set values to null if not found
$blood_pressure = $vital['blood_pressure'] ?? null;
$temperature = $vital['temperature'] ?? null;
$pulse_rate = $vital['pulse_rate'] ?? null;
$respiratory_rate = $vital['respiratory_rate'] ?? null;
$height = $vital['height'] ?? null;
$weight = $vital['weight'] ?? null;
$vital_status = $vital['vital_status'] ?? null;

// --- Fetch BMI and BMI Status from bmi_history table (to match monitoring.php) ---
$bmi = null;
$bmi_status = 'Unchecked';
$bmi_sql = "SELECT bmi, bmi_status FROM bmi_history WHERE student_id = ? ORDER BY date_recorded DESC LIMIT 1";
if ($bmi_stmt = $conn->prepare($bmi_sql)) {
    $bmi_stmt->bind_param("s", $student_id);
    $bmi_stmt->execute();
    $bmi_result = $bmi_stmt->get_result();
    if ($bmi_row = $bmi_result->fetch_assoc()) {
        $bmi = $bmi_row['bmi'];
        $bmi_status = $bmi_row['bmi_status'];
    }
    $bmi_stmt->close();
}

// --- Fallback: Calculate BMI and Status if no bmi_history record exists ---
if ($bmi === null && $height !== null && $weight !== null && is_numeric($height) && is_numeric($weight) && $height > 0) {
    $height_cm = $height > 10 ? $height : $height * 100;
    $height_m = $height_cm / 100;
    $bmi = round($weight / ($height_m * $height_m), 1);
    if ($bmi < 18.5) {
        $bmi_status = 'Underweight';
    } elseif ($bmi < 25) {
        $bmi_status = 'Normal';
    } elseif ($bmi < 30) {
        $bmi_status = 'Overweight';
    } else {
        $bmi_status = 'Obese';
    }
}
// --- End Fallback ---

// Fetch count and list of new reminders
$reminder_sql = "SELECT * FROM `reminder_tbl` WHERE `reminder_status` = 'new' ORDER BY `reminder_timedate_sched` DESC";
$reminder_result = $conn->query($reminder_sql);
$new_reminder_count = $reminder_result->num_rows;
$reminders = [];
while ($row = $reminder_result->fetch_assoc()) {
    $reminders[] = $row;
}

// Fetch unread medicine request notifications
$medicine_notif_sql = "SELECT r.request_id, r.medicine_id, r.quantity, r.status, r.rejection_reason, r.requested_at, m.medicine_name 
                       FROM medicine_requests r 
                       JOIN medicines_tbl m ON r.medicine_id = m.medicine_id 
                       WHERE r.student_id = ? AND r.notification_sent = 1 AND r.notification_read = 0 
                       ORDER BY r.requested_at DESC";
$medicine_notif_stmt = $conn->prepare($medicine_notif_sql);
$medicine_notif_stmt->bind_param("s", $student_id);
$medicine_notif_stmt->execute();
$medicine_notif_result = $medicine_notif_stmt->get_result();
$medicine_notif_count = $medicine_notif_result->num_rows;
$medicine_notifications = [];
while ($row = $medicine_notif_result->fetch_assoc()) {
    $medicine_notifications[] = $row;
}
$medicine_notif_stmt->close();

// --- Fetch all vital signs history for the student ---
$vitals_history_sql = "SELECT blood_pressure, temperature, pulse_rate, respiratory_rate, height, weight, datetime_created, vital_status FROM vital_tbl WHERE student_id = ? ORDER BY datetime_created DESC";
$vitals_history_stmt = $conn->prepare($vitals_history_sql);
$vitals_history_stmt->bind_param("s", $student_id);
$vitals_history_stmt->execute();
$vitals_history_result = $vitals_history_stmt->get_result();

// --- Prepare walk-in and emergency records arrays ---
$walkin_records = [];
$emergency_records = [];
if ($records->num_rows > 0) {
    foreach ($records as $record) {
        $type = !empty($record['record_type']) ? strtolower($record['record_type']) : '';
        if ($type === 'walk-in') {
            $walkin_records[] = $record;
        } elseif ($type === 'emergency') {
            $emergency_records[] = $record;
        }
    }
}

// --- Fetch incident reports for the logged-in student ---
$incident_sql = "SELECT incident_id, incident_date, description, action_taken, reported_by FROM incident_report WHERE student_id = ? ORDER BY incident_date DESC, incident_id DESC";
$incident_stmt = $conn->prepare($incident_sql);
$incident_stmt->bind_param("s", $student_id);
$incident_stmt->execute();
$incident_result = $incident_stmt->get_result();

$today = date('Y-m-d');
// --- Check for any request for today (any status, any medicine) ---
$req_today_result = $conn->query("SELECT COUNT(*) as cnt FROM medicine_requests WHERE student_id = '$student_id' AND DATE(requested_at) = '$today'");
$has_global_req_today = false;
if ($req_today_result && $row = $req_today_result->fetch_assoc()) {
    $has_global_req_today = ($row['cnt'] > 0);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="system_images/ckcm_logo.png" type="image/x-icon">
    <title>Student Dashboard | CKCM Clinic</title>
    <link rel="stylesheet" href="css/main.css?v=<?php echo time(); ?>">
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <?php include 'nav.php'; ?>
    
    <!-- Success/Welcome Message Notification -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: '<?php echo addslashes($_SESSION['success_message']); ?>',
                    confirmButtonColor: '#28a745',
                    timer: 5000,
                    timerProgressBar: true
                });
            });
        </script>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['welcome_message'])): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'info',
                    title: 'Welcome!',
                    text: '<?php echo addslashes($_SESSION['welcome_message']); ?>',
                    confirmButtonColor: '#007B83',
                    timer: 5000,
                    timerProgressBar: true
                });
            });
        </script>
        <?php unset($_SESSION['welcome_message']); ?>
    <?php endif; ?>
    
    <!-- Main Content -->
    <main>

        <!-- Reminder Bell -->
        <div class="reminder-icon-container" id="reminderIcon">
            <i class="fa-solid fa-bell<?php echo ($new_reminder_count > 0) ? ' shake' : ''; ?>"></i>
            <?php if ($new_reminder_count > 0): ?>
                <span class="reminder-badge" id="reminderBadge"><?php echo $new_reminder_count; ?></span>
            <?php endif; ?>
        </div>

        <!-- Medicine Request Notification Bell -->
        <div class="medicine-notif-icon-container" id="medicineNotifIcon">
            <i class="fa-solid fa-pills<?php echo ($medicine_notif_count > 0) ? ' shake' : ''; ?>"></i>
            <?php if ($medicine_notif_count > 0): ?>
                <span class="medicine-notif-badge" id="medicineNotifBadge"><?php echo $medicine_notif_count; ?></span>
            <?php endif; ?>
        </div>

        <!-- Reminder List Sidebar -->
        <div class="reminder-list-sidebar" id="reminderSidebar">
            <div class="reminder-list-header">
                <span>Reminders</span>
                <button id="closeReminderSidebar">&times;</button>
            </div>
            <div class="reminder-list-content">
                <?php if (count($reminders) > 0): ?>
                    <?php foreach ($reminders as $reminder): ?>
                        <div class="reminder-item">
                            <img src="notification_img/<?php echo htmlspecialchars($reminder['reminder_pic']); ?>"
                                alt="Reminder" class="reminder-img">
                            <div class="reminder-info">

                                <strong><?php echo htmlspecialchars($reminder['reminder_title']); ?></strong>
                                <span
                                    class="reminder-type-badge"><?php echo htmlspecialchars($reminder['reminder_type']); ?></span>
                                <p><?php echo htmlspecialchars($reminder['reminder_description']); ?></p>
                                <small>Schedule: <?php echo htmlspecialchars($reminder['reminder_timedate_sched']); ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No new reminders.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Medicine Request Notifications Sidebar -->
        <div class="medicine-notif-sidebar" id="medicineNotifSidebar">
            <div class="medicine-notif-header">
                <span><i class="fa-solid fa-pills"></i> Medicine Requests</span>
                <button id="closeMedicineNotifSidebar">&times;</button>
            </div>
            <div class="medicine-notif-content">
                <?php if (count($medicine_notifications) > 0): ?>
                    <?php foreach ($medicine_notifications as $notif): ?>
                        <div class="medicine-notif-item <?php echo $notif['status']; ?>" data-request-id="<?php echo $notif['request_id']; ?>">
                            <div class="medicine-notif-status">
                                <?php if ($notif['status'] === 'approved'): ?>
                                    <i class="fa-solid fa-check-circle" style="color: #28a745;"></i>
                                    <strong style="color: #28a745;">APPROVED</strong>
                                <?php else: ?>
                                    <i class="fa-solid fa-times-circle" style="color: #dc3545;"></i>
                                    <strong style="color: #dc3545;">REJECTED</strong>
                                <?php endif; ?>
                            </div>
                            <div class="medicine-notif-info">
                                <strong><?php echo htmlspecialchars($notif['medicine_name']); ?></strong>
                                <p>Quantity: <?php echo $notif['quantity']; ?></p>
                                <?php if ($notif['status'] === 'rejected' && !empty($notif['rejection_reason'])): ?>
                                    <div class="rejection-reason">
                                        <strong>Reason:</strong>
                                        <p><?php echo htmlspecialchars($notif['rejection_reason']); ?></p>
                                    </div>
                                <?php endif; ?>
                                <small><?php echo date('M d, Y h:i A', strtotime($notif['requested_at'])); ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; padding: 20px; color: #666;">No new notifications</p>
                <?php endif; ?>
            </div>
        </div>

        <style>
            .reminder-icon-container {
                position: fixed;
                z-index: 500;
                right: 30px;
                top: 80px;


            }

            .reminder-icon-container i {
                font-size: 2.5rem;
                color: var(--color1);
            }

            /* Reminder Badge */
            .reminder-badge {
                position: absolute;
                top: -8px;
                right: -8px;
                background: red;
                color: #fff;
                border-radius: 50%;
                padding: 2px 5px;
                font-size: 1rem;
                font-weight: bold;
                z-index: 501;
                border: 2px solid #fff;
            }

            /* Reminder Sidebar */
            .reminder-list-sidebar {
                position: fixed;
                top: 80px;
                left: -370px;
                width: 350px;
                height: 75vh;
                background: #f9fafc;
                box-shadow: 2px 0 16px rgba(30, 41, 59, 0.18);
                z-index: 999;
                transition: left 0.3s;
                border-radius: 0 16px 16px 0;
                display: flex;
                flex-direction: column;
                border: 1px solid var(--border-color);
            }

            .reminder-list-sidebar.open {
                left: 0;
            }

            .reminder-list-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 15px 18px;
                background: linear-gradient(90deg, var(--color3b) 60%, var(--color1) 100%);
                color: #fff;
                border-radius: 0 16px 0 0;
                font-size: 1.25rem;
                font-weight: bold;
                letter-spacing: 1px;
                box-shadow: 0 2px 8px rgba(30, 41, 59, 0.08);
            }

            .reminder-list-header button {
                background: none;
                border: none;
                color: #fff;
                font-size: 2rem;
                cursor: pointer;
                transition: color 0.2s;
            }

            .reminder-list-header button:hover {
                color: blue;
            }

            .reminder-list-content {
                padding: 18px 18px 18px 12px;
                overflow-y: auto;
                flex: 1;
                background: var(--background-color);
            }

            .reminder-item {
                display: flex;
                align-items: flex-start;
                gap: 14px;
                margin-bottom: 22px;
                border-radius: 10px;
                background: var(--background-color);
                box-shadow: 0 2px 8px rgba(30, 41, 59, 0.06);
                padding: 12px 12px 12px 10px;
                border: 1px dashed var(--text-color);
                  border-left: 5px solid var(--color1);
                transition: box-shadow 0.2s, border-color 0.2s;
                position: relative;
            }

              .reminder-item:hover {
                box-shadow: 0 4px 8px rgba(26, 36, 52, 0.49);
                background: #f7f7f7;
            }


            .reminder-item:last-child {
                margin-bottom: 0;
            }

            .reminder-item .reminder-img {
                width: 54px;
                height: 54px;
                object-fit: cover;
                border-radius: 8px;
                border: 2px solid #ebb009;
                background: #f3f3f3;
                flex-shrink: 0;
            }

            .reminder-info {
                flex: 1;
                display: flex;
                flex-direction: column;
                gap: 2px;
            }

            .reminder-info strong {
                font-size: 1.13rem;
                color: var(--color1);
                margin-bottom: 2px;
                font-weight: bold;
                letter-spacing: 0.5px;
            }

            .reminder-type-badge {
                text-align: center;
                display: inline-block;
                background:var(--color-redb);
                color: #fff;
                font-size: 0.95rem;
                font-weight: 600;
                border-radius: 12px;
                padding: 2px 12px;
                margin-bottom: 4px;
                margin-right: 6px;
                letter-spacing: 0.5px;
                box-shadow: 0 1px 3px rgba(235, 176, 9, 0.08);
            }

            .reminder-info p {
                margin: 0 0 2px 0;
                color: #333;
                font-size: 1rem;
                line-height: 1.3;
            }

            .reminder-info small {
                color: #888;
                font-size: 0.93rem;
                margin-top: 4px;
                display: block;
            }

          
            @keyframes bell-shake {
                0% {
                    transform: rotate(0deg);
                }

                10% {
                    transform: rotate(-15deg);
                }

                20% {
                    transform: rotate(10deg);
                }

                30% {
                    transform: rotate(-10deg);
                }

                40% {
                    transform: rotate(6deg);
                }

                50% {
                    transform: rotate(-4deg);
                }

                60% {
                    transform: rotate(2deg);
                }

                70% {
                    transform: rotate(-1deg);
                }

                80% {
                    transform: rotate(1deg);
                }

                90% {
                    transform: rotate(0deg);
                }

                100% {
                    transform: rotate(0deg);
                }
            }

            .reminder-icon-container .fa-bell.shake {
                animation: bell-shake 3s infinite;
                transform-origin: top center;
            }

            /* Medicine Notification Bell */
            .medicine-notif-icon-container {
                position: fixed;
                z-index: 500;
                right: 30px;
                top: 150px;
                cursor: pointer;
            }

            .medicine-notif-icon-container i {
                font-size: 2.5rem;
                color: #28a745;
            }

            .medicine-notif-badge {
                position: absolute;
                top: -8px;
                right: -8px;
                background: #dc3545;
                color: #fff;
                border-radius: 50%;
                padding: 2px 5px;
                font-size: 1rem;
                font-weight: bold;
                z-index: 501;
                border: 2px solid #fff;
                transition: opacity 0.3s ease, transform 0.3s ease;
                opacity: 1;
                transform: scale(1);
            }

            .medicine-notif-icon-container .fa-pills.shake {
                animation: bell-shake 3s infinite;
                transform-origin: center;
            }

            /* Medicine Notification Sidebar */
            .medicine-notif-sidebar {
                position: fixed;
                top: 80px;
                right: -420px;
                width: 400px;
                height: 75vh;
                background: #f9fafc;
                box-shadow: -2px 0 16px rgba(30, 41, 59, 0.18);
                z-index: 999;
                transition: right 0.3s;
                border-radius: 16px 0 0 16px;
                display: flex;
                flex-direction: column;
                border: 1px solid var(--border-color);
            }

            .medicine-notif-sidebar.open {
                right: 0;
            }

            .medicine-notif-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 15px 18px;
                background: linear-gradient(90deg, #28a745 60%, #20c997 100%);
                color: #fff;
                border-radius: 16px 0 0 0;
                font-size: 1.25rem;
                font-weight: bold;
                letter-spacing: 1px;
                box-shadow: 0 2px 8px rgba(30, 41, 59, 0.08);
            }

            .medicine-notif-header button {
                background: none;
                border: none;
                color: #fff;
                font-size: 2rem;
                cursor: pointer;
                transition: color 0.2s;
            }

            .medicine-notif-header button:hover {
                color: #ffc107;
            }

            .medicine-notif-content {
                padding: 18px;
                overflow-y: auto;
                flex: 1;
                background: var(--background-color);
            }

            .medicine-notif-item {
                margin-bottom: 20px;
                border-radius: 10px;
                background: var(--background-color);
                box-shadow: 0 2px 8px rgba(30, 41, 59, 0.06);
                padding: 15px;
                border: 1px solid var(--border-color);
                border-left: 5px solid #28a745;
                transition: box-shadow 0.2s;
            }

            .medicine-notif-item.rejected {
                border-left-color: #dc3545;
            }

            .medicine-notif-item:hover {
                box-shadow: 0 4px 12px rgba(30, 41, 59, 0.12);
            }

            .medicine-notif-status {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-bottom: 10px;
                font-size: 1.1rem;
            }

            .medicine-notif-info strong {
                color: var(--text-color);
                font-size: 1.1rem;
                display: block;
                margin-bottom: 5px;
            }

            .medicine-notif-info p {
                color: var(--text-color2);
                margin: 5px 0;
                font-size: 0.95rem;
            }

            .medicine-notif-info small {
                color: var(--text-color2);
                font-size: 0.85rem;
            }

            .rejection-reason {
                background: #fff3cd;
                border-left: 3px solid #ffc107;
                padding: 10px;
                margin: 10px 0;
                border-radius: 5px;
            }

            .rejection-reason strong {
                color: #856404;
                font-size: 0.9rem;
            }

            .rejection-reason p {
                color: #856404;
                margin: 5px 0 0 0;
                font-size: 0.9rem;
            }

        </style>

        <!-- Overview Section -->
        <section class="profile-overview" id="profile">
            <div class="profile-container">

                <div class="profile-pic">
                    <?php 
                    // Check if profile picture exists and is valid
                    $profile_picture = $_SESSION['student']['profile_picture'] ?? '';
                    $profile_pic = 'system_images/ckcm_logo.png'; // Default CKCM logo
                    
                    if (!empty($profile_picture)) {
                        $pic_path = 'student_pic/' . $profile_picture;
                        // Check if file exists
                        if (file_exists($pic_path)) {
                            $profile_pic = $pic_path;
                        }
                    }
                    ?>
                    <img id="profilePicture" src="<?php echo $profile_pic; ?>"
                        alt="Profile Picture" onerror="this.src='system_images/ckcm_logo.png'">
                    <label
                        for=""> <?php echo $_SESSION['student']['first_name'] . ' ' . $_SESSION['student']['middle_name'] . ' ' . $_SESSION['student']['last_name'] . ' ' . $_SESSION['student']['extension']; ?></label>
                    <p>Student ID: <?php echo $_SESSION['student']['student_id']; ?></p>
                </div>

                <!-- Fullscreen Image Modal -->
                <div id="fullscreenModal" class="fullscreen-modal">
                    <span class="close-button" id="closeModal">&times;</span>
                    <img class="fullscreen-image" id="fullscreenImage" src="">
                </div>

                <script>
                    const profilePicture = document.getElementById('profilePicture');
                    const fullscreenModal = document.getElementById('fullscreenModal');
                    const fullscreenImage = document.getElementById('fullscreenImage');
                    const closeModal = document.getElementById('closeModal');

                    // Open modal with fullscreen image
                    profilePicture.addEventListener('click', () => {
                        fullscreenImage.src = profilePicture.src;
                        fullscreenModal.style.display = 'flex';
                    });

                    // Close modal
                    closeModal.addEventListener('click', () => {
                        fullscreenModal.style.display = 'none';
                    });

                    // Close modal when clicking outside the image
                    fullscreenModal.addEventListener('click', (event) => {
                        if (event.target === fullscreenModal) {
                            fullscreenModal.style.display = 'none';
                        }
                    });
                </script>
                <style>
                    /* Fullscreen Modal Styles */
                    .fullscreen-modal {
                        display: none;
                        position: fixed;
                        z-index: 1000;
                        top: 0;
                        left: 0;
                        width: 100%;
                        height: 100%;
                        background-color: rgba(0, 0, 0, 0.8);
                        justify-content: center;
                        align-items: center;
                    }

                    .fullscreen-image {
                        max-width: 90%;
                        max-height: 90%;
                        border: 5px solid white;
                        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.5);
                    }

                    .close-button {
                        position: absolute;
                        top: 10px;
                        right: 20px;
                        font-size: 30px;
                        color: white;
                        cursor: pointer;
                        transition: color 0.2s;
                    }

                    .close-button:hover {
                        color: red;
                    }
                </style>

                <!-- <?php if ($vital_status !== null): ?>
                    <div class="info-container">
                        <label for="">Vital Status</label>
                        <p><?php echo htmlspecialchars($vital_status); ?></p>
                    </div>
                <?php endif; ?> -->


                <div class="vital-signs-container">
                    <div class="vital-signs">
                        <label for="">Blood Pressure</label>
                        <i class="fas fa-heartbeat"></i>
                        <p><?php echo $blood_pressure !== null ? htmlspecialchars($blood_pressure) . ' mmHg' : 'null'; ?>
                        </p>
                    </div>
                    <div class="vital-signs">
                        <label for="">Temperature</label>
                        <i class="fas fa-thermometer-half"></i>
                        <p><?php echo $temperature !== null ? htmlspecialchars($temperature) . ' °C' : 'null'; ?></p>
                    </div>
                    <div class="vital-signs">
                        <label for="">Pulse Rate</label>
                        <i class="fas fa-heart"></i>
                        <p><?php echo $pulse_rate !== null ? htmlspecialchars($pulse_rate) . ' beat/min' : 'null'; ?>
                        </p>
                    </div>
                    <div class="vital-signs">
                        <label for="">Respiratory Rate</label>
                        <i class="fas fa-wind"></i>
                        <p><?php echo $respiratory_rate !== null ? htmlspecialchars($respiratory_rate) . ' breath/min' : 'null'; ?>
                        </p>
                    </div>
                    <div class="vital-signs">
                        <label for="">Height</label>
                        <i class="fas fa-ruler-vertical"></i>
                        <p><?php echo $height !== null ? htmlspecialchars($height) . ' meters' : 'null'; ?></p>
                    </div>
                    <div class="vital-signs">
                        <label for="">Weight</label>
                        <i class="fas fa-weight"></i>
                        <p><?php echo $weight !== null ? htmlspecialchars($weight) . ' kg' : 'null'; ?></p>
                    </div>
                    <div class="vital-signs">
                        <label for="">BMI</label>
                        <i class="fas fa-weight-scale"></i>
                        <p><?php echo $bmi !== null ? htmlspecialchars($bmi) : 'null'; ?></p>
                    </div>
                    <div class="vital-signs">
                        <label for="">BMI Status</label>
                        <i class="fas fa-info-circle"></i>
                        <p><?php echo $bmi_status !== null ? htmlspecialchars($bmi_status) : 'null'; ?></p>
                    </div>
                </div>



                <div class="student-info">
                    <div class="info-container">
                        <label for=""><i class="fa-solid fa-envelope"></i> Email</label>
                        <p><?php echo $_SESSION['student']['email']; ?></p>
                    </div>
                    <div class="info-container">
                        <label for=""><i class="fa-solid fa-venus-mars"></i> Gender</label>
                        <p><?php echo $_SESSION['student']['gender']; ?></p>
                    </div>
                    <div class="info-container">
                        <label for=""><i class="fa-solid fa-cake-candles"></i> Birthdate</label>
                        <p><?php echo $_SESSION['student']['birthdate']; ?></p>
                    </div>
                    <div class="info-container">
                        <label for=""><i class="fa-solid fa-heart"></i> Age</label>
                        <p><?php echo $_SESSION['student']['age']; ?></p>
                    </div>
                    <div class="info-container">
                        <label for=""><i class="fa-solid fa-map-location-dot"></i> Birth Place</label>
                        <p><?php echo $_SESSION['student']['birth_place']; ?></p>
                    </div>
                    <div class="info-container">
                        <label for=""><i class="fa-solid fa-heart"></i> Marital Status</label>
                        <p><?php echo $_SESSION['student']['marital_status']; ?></p>
                    </div>
                    <div class="info-container">
                        <label for=""><i class="fa-solid fa-map-location-dot"></i> Address</label>
                        <p><?php echo $_SESSION['student']['address']; ?></p>
                    </div>
                    <div class="info-container">
                        <label for=""><i class="fa-solid fa-hands-praying"></i> Religion</label>
                        <p><?php echo $_SESSION['student']['religion']; ?></p>
                    </div>
                    <div class="info-container">
                        <label for=""><i class="fa-solid fa-building"></i> Department</label>
                        <p><?php echo $_SESSION['student']['department']; ?></p>
                    </div>
                    <div class="info-container">
                        <label for=""><i class="fa-solid fa-building-user"></i> Year Level</label>
                        <p><?php echo $_SESSION['student']['year_level']; ?></p>
                    </div>
                    <div class="info-container">
                        <label for=""><i class="fa-solid fa-info"></i> Additional Info</label>
                        <p><?php echo !empty($_SESSION['student']['additional_info']) ? $_SESSION['student']['additional_info'] : 'N/A'; ?>
                        </p>
                    </div>
                    <div class="info-container">
                        <label for=""><i class="fa-solid fa-key"></i> Password</label>
                        <p><?php echo $_SESSION['student']['password']; ?></p>
                    </div>

                </div>
            </div>

            <div class="record-overview" id="records">
                <div class="record-header">
                    <h2>My Records</h2>
                </div>
                    <div class="tab-buttons" style="display: flex; gap: 1rem; margin-bottom: 0; align-items: flex-end; position: relative;">
                        <button type="button" class="tab-btn active" onclick="showTab('tab-walkin')">Walk-in Records</button>
                        <button type="button" class="tab-btn" onclick="showTab('tab-vital')">Vital Signs History</button>
                        <button type="button" class="tab-btn" onclick="showTab('tab-emergency')">Emergency Records</button>
                        <button type="button" class="tab-btn" id="requestRecordTabBtn" onclick="showTab('tab-request-record')">Request Record</button>
                    </div>
                    <div id="tab-walkin" class="tab-content" style="display:block;">
                        <div class="report-section">
                            <h3>Walk-in Records</h3>
                            <?php if (count($walkin_records) > 0): ?>
                                <table class="record-table" id="walkinTable">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Complaint</th>
                                            <th>Treatment</th>
                                            <th>Medicine/Remedy Taken</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($walkin_records as $record): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y', strtotime($record['record_date'])); ?></td>
                                            <td><?php echo date('h:i A', strtotime($record['record_time'])); ?></td>
                                            <td><?php echo htmlspecialchars($record['chief_complaint']); ?></td>
                                            <td><?php echo htmlspecialchars($record['treatment']); ?></td>
                                            <td><?php echo htmlspecialchars($record['medicine_taken']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <div class="pagination" id="walkinPagination" style="display: flex; justify-content: center; align-items: center; margin-top: 18px; gap: 10px;"></div>
                            <?php else: ?>
                                <p>No walk-in records found.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div id="tab-vital" class="tab-content" style="display:none;">
                        <div class="report-section">
                            <h3>Vital Signs History</h3>
                            <?php if ($vitals_history_result->num_rows > 0): ?>
                                <table class="record-table" id="vitalTable">
                                    <thead>
                                        <tr>
                                            <th>Date/Time</th>
                                            <th>Blood Pressure</th>
                                            <th>Temperature (°C)</th>
                                            <th>Pulse Rate</th>
                                            <th>Respiratory Rate</th>
                                            <th>Height</th>
                                            <th>Weight</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php while ($vital = $vitals_history_result->fetch_assoc()): 
                                        // Calculate BMI status
                                        $height = $vital['height'];
                                        $weight = $vital['weight'];
                                        $bmi_status = 'Unchecked';
                                        
                                        if (is_numeric($height) && is_numeric($weight) && $height > 0 && $weight > 0) {
                                            $height_m = $height / 100; // Convert cm to meters
                                            $bmi = round($weight / ($height_m * $height_m), 1);
                                            
                                            if ($bmi < 18.5) {
                                                $bmi_status = 'Underweight';
                                            } elseif ($bmi >= 18.5 && $bmi < 25) {
                                                $bmi_status = 'Normal';
                                            } elseif ($bmi >= 25 && $bmi < 30) {
                                                $bmi_status = 'Overweight';
                                            } elseif ($bmi >= 30) {
                                                $bmi_status = 'Obese';
                                            }
                                        }
                                    ?>
                                        <tr>
                                            <td><?php echo date('M d, Y h:i A', strtotime($vital['datetime_created'])); ?></td>
                                            <td><?php echo htmlspecialchars($vital['blood_pressure']); ?></td>
                                            <td><?php echo htmlspecialchars($vital['temperature']); ?></td>
                                            <td><?php echo htmlspecialchars($vital['pulse_rate']); ?></td>
                                            <td><?php echo htmlspecialchars($vital['respiratory_rate']); ?></td>
                                            <td><?php echo htmlspecialchars($vital['height']); ?></td>
                                            <td><?php echo htmlspecialchars($vital['weight']); ?></td>
                                            <td><span style="font-weight: bold; color: <?php 
                                                echo $bmi_status === 'Normal' ? '#28a745' : 
                                                    ($bmi_status === 'Underweight' ? '#ffc107' : 
                                                    ($bmi_status === 'Overweight' ? '#fd7e14' : 
                                                    ($bmi_status === 'Obese' ? '#dc3545' : '#6c757d'))); 
                                            ?>;"><?php echo htmlspecialchars($bmi_status); ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                    </tbody>
                                </table>
                                <div class="pagination" id="vitalPagination"></div>
                            <?php else: ?>
                                <p>No vital signs history found.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div id="tab-emergency" class="tab-content" style="display:none;">
                        <div class="report-section">
                            <?php if (count($emergency_records) > 0): ?>
                                <table class="record-table" id="emergencyTable">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Complaint</th>
                                            <th>Treatment</th>
                                            <th>Medicine/Remedy Taken</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($emergency_records as $record): 
                                        // Ensure we have a valid time value
                                        $time_display = !empty($record['formatted_time']) ? $record['formatted_time'] : 
                                                     (!empty($record['record_time']) ? date('h:i A', strtotime($record['record_time'])) : 'N/A');
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($record['record_date']); ?></td>
                                            <td><?php echo htmlspecialchars($time_display); ?></td>
                                            <td><?php echo htmlspecialchars($record['chief_complaint']); ?></td>
                                            <td><?php echo htmlspecialchars($record['treatment']); ?></td>
                                            <td><?php echo htmlspecialchars($record['medicine_taken']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <div class="pagination" id="emergencyPagination"></div>
                            <?php endif; ?>
                            <?php if ($incident_result->num_rows > 0): ?>
                                <table class="record-table">
                                    <thead>
                                        <tr>
                                            <th>Date/Time</th>
                                            <th>Description</th>
                                            <th>Action Taken</th>
                                            <th>Reported By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php while ($incident = $incident_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y h:i A', strtotime($incident['incident_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($incident['description']); ?></td>
                                            <td><?php echo htmlspecialchars($incident['action_taken']); ?></td>
                                            <td><?php echo htmlspecialchars($incident['reported_by']); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>No incident reports found.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div id="tab-request-record" class="tab-content" style="display:none;">
                        <div class="medicine-requests-student">
                            <!-- Filter Controls -->
                            <div class="request-filters-wrapper" style="background:var(--background-color1);padding:16px;border-radius:8px;margin-bottom:20px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;box-shadow:0 2px 8px rgba(0,0,0,0.05);">
                                <div style="flex:1;min-width:250px;">
                                    <input type="text" id="requestSearchInput" class="form-control" placeholder="🔍 Search by Medicine Name" style="width:100%;padding:10px 14px;border-radius:6px;border:1px solid var(--border-color);background:var(--background-color);color:var(--text-color);font-size:0.95rem;">
                                </div>
                                <div style="min-width:180px;">
                                    <select id="requestStatusFilter" class="form-control" style="width:100%;padding:10px 14px;border-radius:6px;border:1px solid var(--border-color);background:var(--background-color);color:var(--text-color);font-size:0.95rem;cursor:pointer;">
                                        <option value="">All Statuses</option>
                                        <option value="approved">✅ Approved</option>
                                        <option value="pending">⏳ Pending</option>
                                        <option value="rejected">❌ Rejected</option>
                                    </select>
                                </div>
                            </div>

                            <?php
                            $req_result = $conn->query("SELECT r.*, m.medicine_name FROM medicine_requests r JOIN medicines_tbl m ON r.medicine_id = m.medicine_id WHERE r.student_id = '".$_SESSION['student']['student_id']."' ORDER BY r.requested_at DESC");
                            if ($req_result && $req_result->num_rows > 0): ?>
                                <table class="medicine-requests-table" id="myRequestsTable">
                                    <thead><tr><th>Medicine</th><th>Quantity</th><th>Status</th><th>Requested At</th></tr></thead>
                                    <tbody>
                                    <?php while ($req = $req_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($req['medicine_name']); ?></td>
                                        <td><?php echo htmlspecialchars($req['quantity']); ?></td>
                                        <td><?php echo htmlspecialchars($req['status']); ?></td>
                                        <td><?php echo htmlspecialchars($req['requested_at']); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                    </tbody>
                                </table>
                                <div class="pagination" id="requestPagination"></div>
                            <?php else:
                                echo '<p>You have not requested any medicines yet.</p>';
                            endif;
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Medicines Section -->
            <section class="medicines-section" id="medicines">
                <h2>Available Medicines</h2>
                <div class="medicine-list-student">
                    <?php if ($has_pending_request): ?>
                        <div id="pending-request-banner" class="pending-request-message" style="background:#fffbe6;color:#b38600;padding:6px 12px;margin-bottom:12px;border-radius:5px;border:1px solid #ffe58f;font-size:0.93rem;display:inline-flex;align-items:center;gap:6px;">
                            <i class="fa fa-exclamation-triangle" aria-hidden="true" style="font-size:1rem;"></i>
                            <span>Pending medicine request. Wait until it is processed before requesting again.</span>
                        </div>
                    <?php endif; ?>
                    <?php
                    $med_result = $conn->query("SELECT * FROM medicines_tbl WHERE stocks > 0");
                    if ($med_result->num_rows > 0):
                        while ($med = $med_result->fetch_assoc()):
                            $disable_btn = '';
                            $btn_tooltip = '';
                            if ($has_pending_request) {
                                $disable_btn = 'disabled style=\"background:#ccc;cursor:not-allowed;\"';
                                $btn_tooltip = 'You have a pending medicine request. Please wait until it is processed.';
                            }
                    ?>
                    <div class="medicine-card-student">
                        <img src="medicines_pic/<?php echo htmlspecialchars($med['medicine_pic']); ?>" alt="Medicine Image">
                        <h4><?php echo htmlspecialchars($med['medicine_name']); ?></h4>
                        <p><?php echo htmlspecialchars($med['medicine_description']); ?></p>
                        <p><strong>Stocks:</strong> <?php echo $med['stocks']; ?></p>
                        <button class="open-request-modal-btn" data-medicine-id="<?php echo $med['medicine_id']; ?>" data-medicine-name="<?php echo htmlspecialchars($med['medicine_name']); ?>" data-max-stocks="1" <?php echo $disable_btn; ?> title="<?php echo $btn_tooltip; ?>">Request</button>
                    </div>
                    <?php endwhile; else: ?>
                    <p>No medicines available.</p>
                    <?php endif; ?>
                </div>
            </section>

                        <!-- Medicine Request Modal (hidden by default) -->
                        <div id="medicineRequestModal" class="modal" style="display:none;position:fixed;z-index:1100;left:0;top:0;width:100vw;height:100vh;background:rgba(0,0,0,0.4);justify-content:center;align-items:center;">
                <div class="modal-content" style="background:#fff;padding:24px 32px 20px 32px;border-radius:10px;max-width:400px;width:95%;box-shadow:0 6px 32px rgba(0,0,0,0.18);position:relative;">
                    <span class="modal-close" id="closeRequestModal" style="position:absolute;top:12px;right:18px;font-size:1.7rem;cursor:pointer;font-weight:bold;">&times;</span>
                    <h3 id="modalMedicineName">Request Medicine</h3>
                    <form id="modalRequestForm" method="POST" action="request_medicine.php" onsubmit="return validateModalRequest(this)">
                        <input type="hidden" name="medicine_id" id="modalMedicineId">
                        <div style="margin-bottom:12px;">
                            <label for="modalQuantity">Quantity:</label>
                            <input type="number" name="quantity" id="modalQuantity" value="1" readonly required style="width:60px; background-color: #f5f5f5; cursor: not-allowed;">
                        </div>
                        <div style="margin-bottom:12px;">
                            <label for="modalReason">Reason/Purpose:</label>
                            <textarea name="reason" id="modalReason" required style="width:100%;min-height:60px;resize:vertical;"></textarea>
                        </div>
                        <button type="submit" name="request_medicine" class="btn-primary" style="width:100%;margin-top:8px;">Submit Request</button>
                    </form>
                </div>
            </div>

            <style>
                /* Modal overlay */
                #medicineRequestModal.modal {
                    display: none;
                    position: fixed;
                    z-index: 1100;
                    left: 0; top: 0;
                    width: 100vw; height: 100vh;
                    background: rgba(0,0,0,0.35);
                    justify-content: center;
                    align-items: center;
                    transition: background 0.2s;
                }
                #medicineRequestModal .modal-content {
                    background: #fff;
                    padding: 32px 32px 20px 32px;
                    border-radius: 18px;
                    max-width: 410px;
                    width: 96%;
                    box-shadow: 0 8px 40px rgba(30,41,59,0.18);
                    position: relative;
                    animation: modalIn 0.22s cubic-bezier(.45,1.4,.62,1) 1;
                }
                #medicineRequestModal .modal-close {
                    position: absolute;
                    top: 14px; right: 18px;
                    font-size: 2rem;
                    color: #888;
                    cursor: pointer;
                    transition: color 0.2s;
                }
                #medicineRequestModal .modal-close:hover { color: #e74c3c; }
                #medicineRequestModal h3 {
                    margin-top: 0;
                    margin-bottom: 18px;
                    color: var(--color1, #2a4365);
                    font-size: 1.22rem;
                    font-weight: 700;
                }
                #medicineRequestModal label {
                    font-weight: 600;
                    color: #333;
                    margin-bottom: 5px;
                    display: block;
                }
                #medicineRequestModal input[type="number"] {
                    border: 1.5px solid #bbb;
                    border-radius: 7px;
                    padding: 4px 8px;
                    font-size: 1.1rem;
                    width: 60px;
                    outline: none;
                    margin-left: 4px;
                }
                /* ✅ FIXED: Remove spinner arrows from quantity input */
                #medicineRequestModal input[type="number"]::-webkit-inner-spin-button,
                #medicineRequestModal input[type="number"]::-webkit-outer-spin-button {
                    -webkit-appearance: none;
                    margin: 0;
                }
                #medicineRequestModal input[type="number"] {
                    -moz-appearance: textfield;
                }
                #medicineRequestModal textarea {
                    border: 1.5px solid #bbb;
                    border-radius: 7px;
                    font-size: 1.08rem;
                    padding: 8px 10px;
                    background: #f1f3f6;
                    resize: vertical;
                    min-height: 64px;
                }
                #medicineRequestModal button.btn-primary {
                    background: var(--color1, #2a4365);
                    color: #fff;
                    border: none;
                    border-radius: 7px;
                    font-size: 1.12rem;
                    font-weight: 600;
                    padding: 10px 0;
                    margin-top: 8px;
                    width: 100%;
                    cursor: pointer;
                    transition: background 0.18s;
                }
                #medicineRequestModal button.btn-primary:hover {
                    background: #1c2e4a;
                }
                @keyframes modalIn {
                    0% { transform: translateY(40px) scale(0.98); opacity: 0; }
                    100% { transform: translateY(0) scale(1); opacity: 1; }
                }
                @media (max-width: 600px) {
                    #medicineRequestModal .modal-content {
                        padding: 16px 6vw 16px 6vw;
                        max-width: 98vw;
                    }
                    #medicineRequestModal h3 { font-size: 1.08rem; }
                }
            </style>

            <!-- Footer Section -->
            <footer class="dashboard-footer">
                <p>&copy; <?php echo date("Y"); ?> CKCM Clinic. All rights reserved.</p>
            </footer>

    </main>
    <script>
        function toggleMenu() {
            const navLinks = document.querySelector('.nav-links');
            const burgerMenu = document.querySelector('.burger-menu');

            navLinks.classList.toggle('active');
            burgerMenu.classList.toggle('open');
        }

        document.getElementById('reminderIcon').addEventListener('click', function () {
            document.getElementById('reminderSidebar').classList.toggle('open');
        });
        document.getElementById('closeReminderSidebar').addEventListener('click', function () {
            document.getElementById('reminderSidebar').classList.remove('open');
        });

        // Medicine Notification Bell - Auto-mark as read when opened
        document.getElementById('medicineNotifIcon').addEventListener('click', function () {
            const sidebar = document.getElementById('medicineNotifSidebar');
            const isOpening = !sidebar.classList.contains('open');
            
            sidebar.classList.toggle('open');
            
            // If opening the sidebar, mark all notifications as read
            if (isOpening) {
                // Immediately hide badge for instant feedback
                const badge = document.getElementById('medicineNotifBadge');
                if (badge) {
                    badge.style.opacity = '0';
                    badge.style.transform = 'scale(0)';
                    setTimeout(() => badge.remove(), 300);
                }
                const icon = document.querySelector('.medicine-notif-icon-container i');
                if (icon) {
                    icon.classList.remove('shake');
                }
                
                // Then mark as read in database
                markAllNotificationsAsRead();
            }
        });
        
        document.getElementById('closeMedicineNotifSidebar').addEventListener('click', function () {
            document.getElementById('medicineNotifSidebar').classList.remove('open');
        });

        // Auto-mark all notifications as read when sidebar opens
        function markAllNotificationsAsRead() {
            const notifItems = document.querySelectorAll('.medicine-notif-item');
            
            if (notifItems.length === 0) {
                console.log('No notification items to mark as read');
                return;
            }
            
            // Collect all request IDs
            const requestIds = [];
            notifItems.forEach(item => {
                const requestId = item.getAttribute('data-request-id');
                if (requestId) {
                    requestIds.push(requestId);
                }
            });
            
            if (requestIds.length === 0) {
                console.log('No request IDs found');
                return;
            }
            
            console.log('Marking notifications as read:', requestIds);
            
            // Mark all as read in one request
            fetch('mark_notification_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `request_ids=${requestIds.join(',')}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('✅ Notifications marked as read successfully');
                    // Badge already removed immediately on click for better UX
                } else {
                    console.error('Failed to mark notifications as read:', data.message);
                }
            })
            .catch(error => {
                console.error('Error marking notifications as read:', error);
            });
        }
    </script>

    <script>
    function showTab(tabId) {
        document.querySelectorAll('.tab-content').forEach(tab => tab.style.display = 'none');
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        document.getElementById(tabId).style.display = 'block';
        document.querySelector('.tab-btn[onclick*="' + tabId + '"]').classList.add('active');
        // Show/hide request record filters
        var filters = document.getElementById('requestRecordFilters');
        if (filters) filters.style.display = (tabId === 'tab-request-record') ? 'flex' : 'none';
    }
    // Hide filters on load if not on request record tab
    window.addEventListener('DOMContentLoaded', function() {
        var filters = document.getElementById('requestRecordFilters');
        if (filters) filters.style.display = 'none';
    });
    </script>

    <script>
        // Pagination for Walk-in Records: Next/Back only
        const walkinRows = document.querySelectorAll('#walkinTable tbody tr');
        const walkinRowsPerPage = 5;
        let walkinCurrentPage = 1;
        function showWalkinPage(page) {
            walkinRows.forEach((row, idx) => {
                row.style.display = (idx >= (page-1)*walkinRowsPerPage && idx < page*walkinRowsPerPage) ? '' : 'none';
            });
            document.getElementById('walkinPagination').innerHTML = `
                <button ${page===1?'disabled':''} onclick='showWalkinPage(${page-1})'>Back</button>
                <span>Page ${page}</span>
                <button ${(page*walkinRowsPerPage)>=walkinRows.length?'disabled':''} onclick='showWalkinPage(${page+1})'>Next</button>
            `;
            walkinCurrentPage = page;
        }
        document.addEventListener('DOMContentLoaded', function() {
            if (walkinRows.length > 0) showWalkinPage(1);
        });
    </script>

    <script>
        function paginateTable(tableId, paginationId, rowsPerPage) {
            const table = document.getElementById(tableId);
            if (!table) return;
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            const totalRows = rows.length;
            const totalPages = Math.ceil(totalRows / rowsPerPage);
            let currentPage = 1;
            function showPage(page) {
                rows.forEach((row, i) => {
                    row.style.display = (i >= (page-1)*rowsPerPage && i < page*rowsPerPage) ? '' : 'none';
                });
                // Update pagination UI
                const pagination = document.getElementById(paginationId);
                if (pagination) {
                    pagination.innerHTML = '';
                    for (let i = 1; i <= totalPages; i++) {
                        const btn = document.createElement('button');
                        btn.textContent = i;
                        btn.className = (i === page) ? 'active' : '';
                        btn.onclick = () => showPage(i);
                        pagination.appendChild(btn);
                    }
                }
            }
            showPage(1);
        }
        document.addEventListener('DOMContentLoaded', function () {
            paginateTable('vitalTable', 'vitalPagination', 6);
            paginateTable('emergencyTable', 'emergencyPagination', 6);
            paginateTable('myRequestsTable', 'requestPagination', 6);
        });
    </script>

    <script>
        // Modal logic for medicine request
        const modal = document.getElementById('medicineRequestModal');
        const closeModalBtn = document.getElementById('closeRequestModal');
        const modalForm = document.getElementById('modalRequestForm');
        const modalMedicineName = document.getElementById('modalMedicineName');
        const modalMedicineId = document.getElementById('modalMedicineId');
        const modalQuantity = document.getElementById('modalQuantity');
        const modalReason = document.getElementById('modalReason');

        // Open modal when Request button is clicked
        const openBtns = document.querySelectorAll('.open-request-modal-btn');
        openBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                modal.style.display = 'flex';
                modalMedicineId.value = btn.getAttribute('data-medicine-id');
                modalMedicineName.textContent = 'Request: ' + btn.getAttribute('data-medicine-name');
                modalQuantity.value = 1;
                modalQuantity.max = btn.getAttribute('data-max-stocks');
                modalReason.value = '';
                setTimeout(() => modalQuantity.focus(), 100);
            });
        });
        // Close modal
        closeModalBtn.onclick = function() { modal.style.display = 'none'; };
        window.onclick = function(event) { if (event.target === modal) modal.style.display = 'none'; };

        // Modal validation
        function validateModalRequest(form) {
            if (!modalReason.value.trim()) {
                alert('Please provide a reason/purpose for your request.');
                modalReason.focus();
                return false;
            }
            if (parseInt(modalQuantity.value) < 1 || parseInt(modalQuantity.value) > parseInt(modalQuantity.max)) {
                alert('Invalid quantity.');
                modalQuantity.focus();
                return false;
            }
            return true;
        }
    </script>

    <script>
        // Prevent double submission of the modal request form
        const modalForm = document.getElementById('modalRequestForm');
        if (modalForm) {
            modalForm.addEventListener('submit', function(e) {
                const submitBtn = modalForm.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.style.background = '#ccc';
                    submitBtn.style.cursor = 'not-allowed';
                }
            });
        }
    </script>

    <script>
        // --- Request Record Search & Filter Functionality ---
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('requestSearchInput');
            const statusFilter = document.getElementById('requestStatusFilter');
            const table = document.getElementById('myRequestsTable');
            if (searchInput && statusFilter && table) {
                function filterTable() {
                    const search = searchInput.value.toLowerCase();
                    const status = statusFilter.value;
                    const rows = table.querySelectorAll('tbody tr');
                    rows.forEach(row => {
                        const med = row.cells[0]?.textContent.toLowerCase() || '';
                        const stat = row.cells[2]?.textContent.toLowerCase() || '';
                        let show = true;
                        if (search && !med.includes(search)) show = false;
                        if (status && stat !== status) show = false;
                        row.style.display = show ? '' : 'none';
                    });
                }
                searchInput.addEventListener('input', filterTable);
                statusFilter.addEventListener('change', filterTable);
            }
        });
    </script>

    <script>
        // SweetAlert2 modal for medicine request feedback
        document.addEventListener('DOMContentLoaded', function() {
            // Support for hash in URL (e.g., student_dashboard.php#medicines&swal_type=...)
            let search = window.location.search;
            // If no search params, check hash for params (for #medicines?swal_type=...)
            if (!search && window.location.hash && window.location.hash.includes('swal_type')) {
                const hash = window.location.hash;
                const qIndex = hash.indexOf('?');
                if (qIndex !== -1) {
                    search = hash.substring(qIndex);
                }
            }
            const urlParams = new URLSearchParams(search);
            const swalType = urlParams.get('swal_type');
            const swalTitle = urlParams.get('swal_title');
            const swalText = urlParams.get('swal_text');
            if (swalType && swalTitle && swalText) {
                Swal.fire({
                    icon: swalType,
                    title: swalTitle,
                    text: swalText,
                    confirmButtonColor: '#ff7f32'
                });
                // Remove params from URL after showing
                if (window.history.replaceState) {
                    let url = new URL(window.location);
                    url.searchParams.delete('swal_type');
                    url.searchParams.delete('swal_title');
                    url.searchParams.delete('swal_text');
                    // Remove from hash if present
                    if (url.hash && url.hash.includes('swal_type')) {
                        let hash = url.hash.split('?')[0];
                        url.hash = hash;
                    }
                    window.history.replaceState({}, document.title, url.pathname + url.search + url.hash);
                }
            }
        });
    </script>

    <script src="js/sweetalert.js"></script>

    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
            color: #333;
            display: flex;
            flex-direction: column;
        }

        main {
            background-color: #E7E9EB;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='300' height='250' viewBox='0 0 1080 900'%3E%3Cg fill-opacity='0.03'%3E%3Cpolygon fill='%23444' points='90 150 0 300 180 300'/%3E%3Cpolygon points='90 150 180 0 0 0'/%3E%3Cpolygon fill='%23AAA' points='270 150 360 0 180 0'/%3E%3Cpolygon fill='%23DDD' points='450 150 360 300 540 300'/%3E%3Cpolygon fill='%23999' points='450 150 540 0 360 0'/%3E%3Cpolygon fill='%23AAA' points='630 150 540 300 720 300'/%3E%3Cpolygon fill='%23FFF' points='630 150 720 0 540 0'/%3E%3Cpolygon points='810 150 720 300 900 300'/%3E%3Cpolygon fill='%23DDD' points='810 150 900 0 720 0'/%3E%3Cpolygon fill='%23444' points='990 150 900 300 1080 300'/%3E%3Cpolygon fill='%23FFF' points='990 150 1080 0 900 0'/%3E%3Cpolygon fill='%23DDD' points='0 450 -90 600 90 600'/%3E%3Cpolygon fill='%23444' points='0 450 90 300 -90 300'/%3E%3Cpolygon fill='%23FFF' points='180 450 90 600 270 600'/%3E%3Cpolygon fill='%23666' points='180 450 270 300 90 300'/%3E%3Cpolygon fill='%23222' points='360 450 270 600 450 600'/%3E%3Cpolygon fill='%23FFF' points='360 450 450 300 270 300'/%3E%3Cpolygon fill='%23444' points='540 450 450 600 630 600'/%3E%3Cpolygon fill='%23222' points='540 450 630 300 450 300'/%3E%3Cpolygon fill='%23AAA' points='720 450 630 600 810 600'/%3E%3Cpolygon fill='%23666' points='720 450 810 300 630 300'/%3E%3Cpolygon fill='%23FFF' points='900 450 810 600 990 600'/%3E%3Cpolygon fill='%23999' points='900 450 990 300 810 300'/%3E%3C/g%3E%3C/svg%3E");
        }

        .profile-overview {
            padding: 20px;

        }

        .profile-pic {
            display: flex;
            align-items: center;
            flex-direction: column;
            justify-content: center;
            background-color: var(--color4);
            padding: 20px;
            border-radius: 5px;
            background-color: #F8FAFC;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1600 900'%3E%3Cdefs%3E%3ClinearGradient id='a' x1='0' x2='0' y1='1' y2='0' gradientTransform='rotate(0,0.5,0.5)'%3E%3Cstop offset='0' stop-color='%230F172A'/%3E%3Cstop offset='1' stop-color='%23EBB009'/%3E%3C/linearGradient%3E%3ClinearGradient id='b' x1='0' x2='0' y1='0' y2='1' gradientTransform='rotate(0,0.5,0.5)'%3E%3Cstop offset='0' stop-color='%23EB5704'/%3E%3Cstop offset='1' stop-color='%23EBB009'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cg fill='%23FFF' fill-opacity='0' stroke-miterlimit='10'%3E%3Cg stroke='url(%23a)' stroke-width='3.3'%3E%3Cpath transform='translate(-57.4 -2) rotate(-5.300000000000001 1409 581) scale(0.9392180000000001)' d='M1409 581 1450.35 511 1490 581z'/%3E%3Ccircle stroke-width='1.1' transform='translate(-89.5 49) rotate(1.1999999999999993 800 450) scale(0.9978569999999999)' cx='500' cy='100' r='40'/%3E%3Cpath transform='translate(0.9000000000000021 -25.5) rotate(-1.5 401 736) scale(0.9978569999999999)' d='M400.86 735.5h-83.73c0-23.12 18.74-41.87 41.87-41.87S400.86 712.38 400.86 735.5z'/%3E%3C/g%3E%3Cg stroke='url(%23b)' stroke-width='1'%3E%3Cpath transform='translate(294 7.399999999999999) rotate(-1.8499999999999996 150 345) scale(1.004406)' d='M149.8 345.2 118.4 389.8 149.8 434.4 181.2 389.8z'/%3E%3Crect stroke-width='2.2' transform='translate(-47.5 -136) rotate(-18 1089 759)' x='1039' y='709' width='100' height='100'/%3E%3Cpath transform='translate(-142.8 33.2) rotate(-3 1400 132) scale(0.865)' d='M1426.8 132.4 1405.7 168.8 1363.7 168.8 1342.7 132.4 1363.7 96 1405.7 96z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            background-size: cover;
            border: 1px solid var(--border-color);
            animation: fadeIn 0.6s ease-in-out;
        }

        .profile-pic img {
            margin-bottom: 10px;
            height: 100px;
            width: 100px;
            border-radius: 50%;
            padding: 12px;
            background-image: linear-gradient(to bottom right, #EB5704, #0F172A, #EB5704);
            -webkit-clip-path: polygon(50% 0%, 80% 10%, 100% 35%, 100% 65%, 80% 90%, 50% 100%, 20% 90%, 0 65%, 0 35%, 20% 10%);
            clip-path: polygon(50% 0%, 80% 10%, 100% 35%, 100% 65%, 80% 90%, 50% 100%, 20% 90%, 0 65%, 0 35%, 20% 10%);
        }

        .profile-pic label {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--color1);

        }

        .profile-pic p {
            font-size: 1.2rem;
            font-weight: bold;
            color: var(--color4);

        }


        .student-info {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            gap: 10px 40px;
            background-color: var(--color4);
            padding: 20px;
            border-radius: 5px;
            border: 1px solid var(--border-color);
        }

        .info-container {
            display: flex;
            flex-direction: column;
            gap: 5px;
            width: 200px;
            animation: fadeIn 0.6s ease-in-out;
        }

        .info-container label {
            font-weight: bold;
            font-size: 1.3rem;
            color: var(--text-color);
        }

        .info-container p {
            font-size: 1.2rem;
            color: var(--text-color)
        }



        .record-overview {
            overflow: auto;
            margin-top: 10px;
            display: flex;
            flex-direction: column;
            flex-wrap: wrap;
            gap: 10px 40px;
            background-color: var(--color4);
            padding: 20px;
            border-radius: 5px;
            border: 1px solid var(--border-color);
            animation: fadeIn 0.6s ease-in-out;
        }


        .record-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
        }

        .record-header a {
            text-decoration: none;
            font-size: 1.2rem;
            color: var(--text-color);
        }

        .record-header a:hover {
            transform: translateY(-2px);
            transition: ease-in-out;
            color: var(--color1);
        }

        .record-container {
            height: 200px;
            overflow: auto;
            background-color: var(--background-color);
        }

        /* Record Type Styles */
        .record-type {
            font-weight: bold;
            padding: 6px 14px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 1rem;
        }

        .record-type.walkin {
            background: #e0f7fa;
            color: #00796b;
            border: 1px solid #4dd0e1;
        }

        .record-type.emergency {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #e57373;
        }

        .record-type.unknown {
            background: #f3f3f3;
            color: #888;
            border: 1px solid #ccc;
        }






        .dashboard-footer {
            background-color: var(--color3);
            color: var(--color4);
            text-align: center;
            padding: 10px 20px;
            position: relative;
            bottom: 0;
            width: 100%;

        }



        .record-table {
            width: 100%;
            border-collapse: collapse;
            background: white;

        }

        .record-table thead {
            background-color: var(--color3b);
            color: white;
            text-align: left;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .record-table th,
        .record-table td {
            padding: 0.75rem 1rem;
            border: 1px solid #ddd;
        }

        .record-table th {
            font-weight: bold;
            font-size: 1.2rem;
        }

        .record-table tbody tr:nth-child(odd) {
            background-color: #f2f2f2;
        }

        .record-table td {
            color: #333;
            font-size: 1rem;
        }

        .mh-date,
        .mh-name,
        .mh-desc,
        .mh-meds {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1.05rem;
            padding: 4px 0;
        }

        .mh-date i {
            color: #1976d2;
        }

        .mh-name i {
            color: #388e3c;
        }

        .mh-desc i {
            color: #fbc02d;
        }

        .mh-meds i {
            color: #c62828;
        }



        @media (max-width: 768px) {

            .profile-overview {
                padding: 0;
            }

            .profile-pic {
                display: flex;
                align-items: center;
                flex-direction: column;
                justify-content: flex-end;
                background-image: url(<?php echo $profile_pic; ?>);
                background-position: center 1%;
                background-repeat: no-repeat;
                background-size: cover;
                height: 300px;
                box-shadow: rgba(0, 0, 0, 0.55) 0px -50px 40px -28px inset;
                padding: 10px;
            }

            .profile-pic img {
                display: none;
            }

            .profile-pic label {
                font-size: 1.5rem;
                font-weight: bold;
                color: var(--color1);

                width: 100%;
                text-align: center;
            }

            .profile-pic p {
                font-size: 1.2rem;
                font-weight: bold;
                color: var(--color4);

                width: 100%;
                text-align: center;
            }

            .student-info {
                justify-content: center;
            }

            .info-container {
                display: flex;
                flex-direction: column;
                gap: 5px;
                width: 120px;

            }

            .record-table th,
            .record-table td {
                padding: 0.75rem 1rem;
                border: 1px solid #ddd;
            }

            .record-table th {
                font-weight: bold;
                font-size: 1rem;
            }

            .record-table tbody tr:nth-child(odd) {
                background-color: #f2f2f2;
            }

            .record-table td {
                color: #333;
                font-size: .9rem;
            }

        }
    </style>

    <style>
        /* --- Tabbed report and table styling to match monthly_reports.php --- */
        .tabbed-report .tab-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .tabbed-report .tab-buttons .tab-btn {
            background: var(--background-color2);
            color: var(--text-color);
            border: none;
            padding: 10px 18px;
            border-radius: 4px 4px 0 0;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s, color 0.2s;
        }
        .tabbed-report .tab-buttons .tab-btn.active {
            background: var(--color1);
            color: #fff;
        }
        .tab-content {
            background: var(--background-color2);
            border-radius: 0 0 8px 8px;
            padding: 20px;
            color: var(--text-color);
        }
        .report-section {
            background: var(--background-color2);
            color: var(--text-color);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .report-section h3 { margin-top: 0; color: var(--text-color); }
        .record-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .record-table th, .record-table td {
            padding: 8px;
            border: 1px solid var(--border-color);
        }
        .record-table th {
            background: var(--color3b);
            color: #fff;
        }
        .record-table tr:nth-child(even) {
            background: var(--background-color);
            color: var(--text-color);
        }
        .record-table tr:nth-child(odd) {
            background: var(--background-color2);
            color: var(--text-color);
        }
    </style>

    <style>
        .vital-signs-container {
            padding: 20px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            justify-content: center;
            animation: fadeIn 0.6s ease-in-out;
        }

        .vital-signs {
            background-color: var(--color4);
            border-radius: 10px;
            padding: 20px;
            width: 150px;
            text-align: center;
            box-shadow: rgba(50, 50, 93, 0.25) 0px 2px 5px -1px, rgba(0, 0, 0, 0.3) 0px 1px 3px -1px;
            transition: transform 0.3s, box-shadow 0.3s;
            animation: fadeIn 0.6s ease-in-out;
        }

        .vital-signs:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 10px rgba(0, 0, 0, 0.2);
        }

        .vital-signs label {
            font-weight: bold;
            margin-bottom: 10px;
            display: block;
            font-size: 1.1rem;
            color: var(--color1);
        }

        .vital-signs i {
            font-size: 2rem;
            margin: 10px 0;
            color: var(--color3);
        }

        /* Add unique animations to each icon */
        .vital-signs:nth-child(1) i {
            animation: heartbeat 1.5s infinite ease-in-out;
            color: red;
        }

        .vital-signs:nth-child(2) i {
            animation: swing 2s infinite linear;
        }

        .vital-signs:nth-child(3) i {
            animation: heartbeat 1.2s infinite ease-in-out;
            color: red;
        }

        .vital-signs:nth-child(4) i {
            animation: float 3s infinite ease-in-out;
            color: gray;
        }

        .vital-signs:nth-child(5) i {
            animation: scale-up 2s infinite alternate;
            color: #d8874d;
        }

        .vital-signs:nth-child(6) i {
            animation: swing 1.5s infinite ease-in-out;
            color: gray;
        }

        .vital-signs:nth-child(7) i {
            animation: swing 1.5s infinite ease-in-out;
            color: gray;
        }

        .vital-signs:nth-child(8) i {
            animation: swing 1.5s infinite ease-in-out;
            color: gray;
        }

        /* Keyframes for animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes heartbeat {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.2);
            }
        }

        @keyframes rotate {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        @keyframes bounce {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-10px);
            }
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-5px);
            }
        }

        @keyframes scale-up {
            from {
                transform: scale(1);
            }

            to {
                transform: scale(1.2);
            }
        }

        @keyframes swing {

            0%,
            100% {
                transform: rotate(0deg);
            }

            50% {
                transform: rotate(10deg);
            }
        }
    </style>

    <style>
        .tab-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .tab-btn {
            background: #f3f4f6;
            border: none;
            padding: 10px 24px;
            border-radius: 8px 8px 0 0;
            font-size: 1.1rem;
            font-weight: 600;
            color: #222;
            cursor: pointer;
            transition: background 0.2s, color 0.2s;
        }
        .tab-btn.active, .tab-btn:hover {
            background: var(--color1, #EB5704);
            color: #fff;
        }
        .tab-content {
            background: #e4e7eb;
            border-radius: 0 0 8px 8px;
            padding: 18px 12px 24px 12px;
        }
    </style>

    <style>
        .pagination { display: flex; gap: 6px; margin-top: 10px; }
        .pagination button { border: none; background: #eee; padding: 6px 12px; border-radius: 4px; cursor: pointer; }
        .pagination button.active, .pagination button:hover { background: var(--color1, #EB5704); color: #fff; }
    </style>

    <style>
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 18px;
            gap: 10px;
        }
    </style>

    <style>
        /* Success Banner (Registration Complete, etc.) */
        .success-banner {
            position: fixed;
            top: 80px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            width: 90%;
            max-width: 600px;
            animation: slideDown 0.5s ease-out;
        }

        .success-content {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 18px 24px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
        }

        .success-content i {
            font-size: 28px;
            color: #d1fae5;
            flex-shrink: 0;
        }

        .success-content span {
            flex: 1;
            font-size: 16px;
            font-weight: 500;
            line-height: 1.5;
        }

        .close-success {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            font-size: 24px;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
            flex-shrink: 0;
        }

        .close-success:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Welcome Banner for New Google Users */
        .welcome-banner {
            position: fixed;
            top: 80px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            width: 90%;
            max-width: 600px;
            animation: slideDown 0.5s ease-out;
        }

        .welcome-content {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 18px 24px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
        }

        .welcome-content i {
            font-size: 28px;
            color: #4ade80;
            flex-shrink: 0;
        }

        .welcome-content span {
            flex: 1;
            font-size: 16px;
            font-weight: 500;
            line-height: 1.5;
        }

        .close-welcome {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            font-size: 24px;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
            flex-shrink: 0;
        }

        .close-welcome:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }

        @media screen and (max-width: 768px) {
            .welcome-banner {
                top: 70px;
                width: 95%;
            }

            .welcome-content {
                padding: 14px 18px;
                gap: 12px;
            }

            .welcome-content i {
                font-size: 24px;
            }

            .welcome-content span {
                font-size: 14px;
            }

            .close-welcome {
                width: 28px;
                height: 28px;
                font-size: 20px;
            }
        }
    </style>

    <script>
        function closeSuccessBanner() {
            const banner = document.getElementById('successBanner');
            if (banner) {
                banner.style.animation = 'slideDown 0.3s ease-out reverse';
                setTimeout(() => {
                    banner.remove();
                }, 300);
            }
        }

        function closeWelcomeBanner() {
            const banner = document.getElementById('welcomeBanner');
            if (banner) {
                banner.style.animation = 'slideDown 0.3s ease-out reverse';
                setTimeout(() => {
                    banner.remove();
                }, 300);
            }
        }

        // Auto-hide success banner after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const successBanner = document.getElementById('successBanner');
            if (successBanner) {
                setTimeout(() => {
                    closeSuccessBanner();
                }, 5000);
            }

            // Auto-hide welcome banner after 8 seconds
            const welcomeBanner = document.getElementById('welcomeBanner');
            if (welcomeBanner) {
                setTimeout(() => {
                    closeWelcomeBanner();
                }, 8000);
            }
        });
    </script>

    <script>
        // Real-time notification updates using Server-Sent Events (SSE)
        let eventSource;
        
        function initializeStudentNotificationStream() {
            // Close existing connection if any
            if (eventSource) {
                eventSource.close();
            }
            
            // Create new SSE connection
            eventSource = new EventSource('student_notification_stream.php');
            
            // Store previous request statuses to detect changes
            let previousRequests = {};
            
            // Handle incoming messages
            eventSource.onmessage = function(event) {
                try {
                    const data = JSON.parse(event.data);
                    
                    if (data.success) {
                        console.log('📡 Notification update:', {
                            time: new Date().toLocaleTimeString(),
                            reminders: data.reminders_count,
                            medicine: data.medicine_notif_count
                        });
                        
                        // Update reminder bell
                        updateBell('reminder', data.reminders_count);
                        
                        // Update medicine notification bell
                        updateBell('medicine', data.medicine_notif_count);
                        
                        // Check for status changes in medicine requests
                        if (data.pending_requests) {
                            checkRequestStatusChanges(data.pending_requests);
                        }
                    }
                } catch (error) {
                    console.error('❌ Error parsing notification data:', error);
                }
            };
            
            // Handle connection open
            eventSource.onopen = function() {
                console.log('✅ SSE connection established');
            };
            
            // Handle errors
            eventSource.onerror = function(error) {
                console.error('❌ SSE connection error:', error);
                eventSource.close();
                
                // Reconnect after 3 seconds
                console.log('🔄 Reconnecting in 3 seconds...');
                setTimeout(initializeStudentNotificationStream, 3000);
            };
            
            // Function to check for status changes and show notifications
            function checkRequestStatusChanges(currentRequests) {
                // Check if there are any pending requests
                const hasPending = Object.values(currentRequests).some(status => status === 'pending');
                
                for (const [requestId, status] of Object.entries(currentRequests)) {
                    // If we have a previous status for this request
                    if (previousRequests[requestId]) {
                        const previousStatus = previousRequests[requestId];
                        
                        // If status changed from pending to approved/rejected
                        if (previousStatus === 'pending' && status !== 'pending') {
                            // Show notification
                            showRequestStatusNotification(requestId, status);
                            
                            // Hide pending banner immediately
                            hidePendingBanner();
                            
                            // Enable all request buttons
                            enableRequestButtons();
                            
                            // Reload after 3 seconds to update full UI
                            setTimeout(() => {
                                location.reload();
                            }, 3000);
                        }
                    }
                }
                
                // If no pending requests, hide banner and enable buttons
                if (!hasPending) {
                    hidePendingBanner();
                    enableRequestButtons();
                }
                
                // Update previous requests
                previousRequests = {...currentRequests};
            }
            
            // Function to hide the pending request banner
            function hidePendingBanner() {
                const banner = document.getElementById('pending-request-banner');
                if (banner) {
                    banner.style.display = 'none';
                }
            }
            
            // Function to enable all request buttons
            function enableRequestButtons() {
                const buttons = document.querySelectorAll('.medicine-card-student button[disabled]');
                buttons.forEach(button => {
                    button.removeAttribute('disabled');
                    button.style.background = '';
                    button.style.cursor = '';
                });
            }
            
            // Function to show status change notification
            function showRequestStatusNotification(requestId, status) {
                const title = status === 'approved' ? '✅ Request Approved!' : '❌ Request Rejected';
                const message = status === 'approved' 
                    ? 'Your medicine request has been approved!' 
                    : 'Your medicine request has been rejected.';
                const icon = status === 'approved' ? 'success' : 'error';
                
                Swal.fire({
                    icon: icon,
                    title: title,
                    text: message,
                    confirmButtonColor: status === 'approved' ? '#28a745' : '#dc3545',
                    timer: 3000,
                    timerProgressBar: true
                });
            }
            
            console.log('🚀 Student notification stream initialized');
        }

        function updateBell(type, count) {
            let iconSelector, badgeId;
            
            if (type === 'reminder') {
                iconSelector = '.reminder-icon-container i';
                badgeId = 'reminderBadge';
            } else if (type === 'medicine') {
                iconSelector = '.medicine-notif-icon-container i';
                badgeId = 'medicineNotifBadge';
            }
            
            const icon = document.querySelector(iconSelector);
            let badge = document.getElementById(badgeId);
            
            if (count > 0) {
                // Add shake animation
                if (icon && !icon.classList.contains('shake')) {
                    icon.classList.add('shake');
                }
                
                // Update or create badge
                if (badge) {
                    badge.textContent = count;
                } else {
                    // Create badge if it doesn't exist
                    const container = icon ? icon.closest(type === 'reminder' ? '.reminder-icon-container' : '.medicine-notif-icon-container') : null;
                    if (container) {
                        badge = document.createElement('span');
                        badge.className = type === 'reminder' ? 'reminder-badge' : 'medicine-notif-badge';
                        badge.id = badgeId;
                        badge.textContent = count;
                        container.appendChild(badge);
                    }
                }
            } else {
                // Remove shake animation
                if (icon) {
                    icon.classList.remove('shake');
                }
                
                // Remove badge
                if (badge) {
                    badge.remove();
                }
            }
        }

        // Start instant notification stream on page load
        document.addEventListener('DOMContentLoaded', function() {
            initializeStudentNotificationStream();
        });
        
        // Close SSE connection when page unloads
        window.addEventListener('beforeunload', function() {
            if (eventSource) {
                eventSource.close();
            }
        });

        // ===== REAL-TIME NOTIFICATION POLLING =====
        function checkNotifications() {
            fetch('check_notifications.php')
                .then(response => response.json())
                .then(data => {
                    // Update medicine notification badge
                    const medicineIcon = document.getElementById('medicineNotifIcon');
                    const medicineBadge = document.getElementById('medicineNotifBadge');
                    
                    if (data.medicine_notif_count > 0) {
                        if (!medicineBadge) {
                            // Create badge if it doesn't exist
                            const badge = document.createElement('span');
                            badge.className = 'medicine-notif-badge';
                            badge.id = 'medicineNotifBadge';
                            badge.textContent = data.medicine_notif_count;
                            medicineIcon.appendChild(badge);
                        } else {
                            // Update existing badge
                            medicineBadge.textContent = data.medicine_notif_count;
                        }
                        
                        // Update notification list
                        updateMedicineNotificationList(data.medicine_notifications);
                    } else {
                        // Remove badge if no notifications
                        if (medicineBadge) {
                            medicineBadge.remove();
                        }
                        
                        // Show "No new notifications" message
                        const notifContent = document.querySelector('.medicine-notif-content');
                        if (notifContent) {
                            notifContent.innerHTML = '<p style="text-align: center; padding: 20px; color: #666;">No new notifications</p>';
                        }
                    }
                    
                    // Hide pending message if request is no longer pending
                    if (!data.has_pending_request) {
                        const pendingMsg = document.querySelector('.pending-request-message');
                        if (pendingMsg) {
                            pendingMsg.style.display = 'none';
                        }
                    }
                })
                .catch(error => console.error('Error checking notifications:', error));
        }
        
        function updateMedicineNotificationList(notifications) {
            const notifContent = document.querySelector('.medicine-notif-content');
            if (!notifContent) return;
            
            if (notifications.length === 0) {
                notifContent.innerHTML = '<p style="text-align: center; padding: 20px; color: #666;">No new notifications</p>';
                return;
            }
            
            notifContent.innerHTML = '';
            notifications.forEach(notif => {
                const notifItem = document.createElement('div');
                notifItem.className = `medicine-notif-item ${notif.status}`;
                notifItem.setAttribute('data-request-id', notif.request_id);
                
                let statusHTML = '';
                if (notif.status === 'approved') {
                    statusHTML = '<i class="fas fa-check-circle" style="color: #28a745;"></i><span style="color: #28a745; font-weight: 600;">Approved</span>';
                } else if (notif.status === 'rejected') {
                    statusHTML = '<i class="fas fa-times-circle" style="color: #dc3545;"></i><span style="color: #dc3545; font-weight: 600;">Rejected</span>';
                }
                
                notifItem.innerHTML = `
                    <div class="medicine-notif-status">
                        ${statusHTML}
                    </div>
                    <div class="medicine-notif-details">
                        <strong>${notif.medicine_name}</strong>
                        <p>Quantity: ${notif.quantity}</p>
                        ${notif.status === 'rejected' && notif.rejection_reason ? `<p class="rejection-reason">Reason: ${notif.rejection_reason}</p>` : ''}
                        <small>${new Date(notif.requested_at).toLocaleString()}</small>
                    </div>
                    <button class="mark-read-btn" onclick="markAsRead(${notif.request_id})">
                        <i class="fas fa-check"></i>
                    </button>
                `;
                
                notifContent.appendChild(notifItem);
            });
        }
        
        // Poll for notifications every 5 seconds
        setInterval(checkNotifications, 5000);
        
        // Check immediately on page load
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(checkNotifications, 1000);
        });
    </script>
</body>

</html>