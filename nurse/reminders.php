<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require_once __DIR__ . '/../phpmailer/src/Exception.php';
require_once __DIR__ . '/../phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/src/SMTP.php';

function sendReminderEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com'; // Your SMTP server
        $mail->SMTPAuth = true;
        $mail->Username = 'noreplyckcmclinic@gmail.com'; // Your email
        $mail->Password = 'iljouozzryynthjf'; // Your app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('noreplyckcmclinic@gmail.com', 'CKCM Clinic');
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}

require '../config/db_connect.php';
session_start();

// Check if admin is logged in, else redirect to login page
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
$active_tab = $_GET['tab'] ?? 'reminders';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Clinic Admin | Settings CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    
    <!-- SweetAlert2 CSS & JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        .main-content {
            display: flex;
            flex-direction: column;
            width: 100%;
        }

        .content {
            overflow-y: scroll;
            width: 100%;
            height: 100%;
        }

        .reminder-form-container {
            padding: 10px;

        }

        .reminder-form {
            background: var(--background-color);
            padding: 20px;

            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .reminder-form label {
            color: var(--text-color);
        }

        .reminder-form button {
            border-radius: 5px;
            padding: 8px;
            background: var(--color1);
            color: #fff;
            border: none;
            cursor: pointer;
        }

        .reminder-form button:hover {
            background-color: var(--color1b);
            transition: ease 0.3s;
        }

        /* Datetime input wrapper */
        .datetime-input-wrapper {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .datetime-input-wrapper input {
            width: 100%;
            padding-right: 70px !important;
        }

        .datetime-input-wrapper .datetime-icons {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            gap: 8px;
            pointer-events: none;
        }

        .datetime-input-wrapper .datetime-icons i {
            font-size: 16px;
            color: #000; /* Black for light mode */
        }

        /* Dark mode icon colors */
        [data-theme="dark"] .datetime-input-wrapper .datetime-icons i {
            color: #fff; /* White for dark mode */
        }

        .success-msg {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 10px;
        }

        .reminder-container {
            padding: 10px;
        }

        /* Enhanced Reminder Card Design */
        .reminders-list-news {
            display: flex;
            flex-wrap: wrap;
            gap: 28px;
            margin-top: 20px;
            justify-content: flex-start;
        }

        .reminder-news-row {
            display: flex;
            flex-direction: column;
            background: #f9fbfd;
            border-radius: 16px;
            box-shadow: 0 4px 24px 0 rgba(0, 0, 0, 0.08), 0 1.5px 4px 0 rgba(0, 0, 0, 0.04);
            padding: 26px 22px 18px 22px;
            position: relative;
            width: 350px;
            min-height: 340px;
            border-left: 7px solid var(--color1, #007bff);
            transition: box-shadow 0.2s, transform 0.2s;
            margin-bottom: 10px;
            overflow: hidden;
        }

        .reminder-news-row:hover {
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.13), 0 2px 8px 0 rgba(0, 0, 0, 0.06);
            transform: translateY(-3px) ;
        }

        .reminder-news-row.archive {
            opacity: 0.7;
            border-left: 7px solid #aaa;
        }

        .reminder-news-content {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .reminder-news-content h3 {
            margin-bottom: 8px;
            color: var(--color1, #007bff);
            font-size: 1.35rem;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        .reminder-news-content .type {
            color: #fff;
            background: var(--color-redb, #007bff);
            font-size: 1.02rem;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 10px;
            font-weight: 500;
            padding: 5px 14px;
           
            box-shadow: 0 1px 4px #e0e0e0;
        }

        .reminder-news-content p {
            margin: 8px 0 12px 0;
            color: #222;
            font-size: 1.13rem;
            flex: 1;
            line-height: 1.5;
        }

        .meta-news {
            display: flex;
            flex-direction: column;
            gap: 5px;
            align-items: flex-start;
            font-size: 1em;
            margin-top: 10px;
            margin-bottom: 10px;
        }

        .meta-label {
            font-weight: bold;
            color: #555;
            margin-right: 4px;
            font-size: 0.98em;
        }

        .meta-value {
            color: #222;
            margin-right: 10px;
            font-size: 0.98em;
        }

        .meta-status {
            font-weight: bold;
            padding: 3px 14px;
            border-radius: 12px;
            margin-left: 5px;
            margin-top: 2px;
            font-size: 0.98em;
            letter-spacing: 0.5px;
            box-shadow: 0 1px 4px #e0e0e0;
        }

        .meta-status.active {
            background: #d4edda;
            color: #155724;
        }

        .meta-status.archive {
            background: #f8d7da;
            color: #721c24;
        }

        .meta-status.new {
            background: #cce5ff;
            color: #004085;
        }

        .reminder-news-img {
            margin-top: 18px;
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: flex-end;
        }

        .reminder-news-img img {
            width: 92%;
            max-width: 230px;
            height: 130px;
            object-fit: cover;
            border-radius: 10px;
            border: 1.5px solid #e3e3e3;
            box-shadow: 0 2px 8px #e0e0e0;
            background: #f4f4f4;
            transition: transform 0.2s;
        }

       
        .delete-form {
            position: absolute;
            top: 18px;
            right: 18px;
        }

        .delete-icon-btn {
            background: none;
            border: none;
            color: #dc3545;
            font-size: 1.35em;
            cursor: pointer;
            padding: 4px;
            transition: color 0.2s, transform 0.2s;
        }

        .delete-icon-btn:hover {
            color: #a71d2a;
            transform: scale(1.15);
        }

        .tabbed-reminders .tab-buttons .tab-btn {
            background: var(--background-color2);
            color: var(--text-color);
            border: none;
            padding: 10px 18px;
            border-radius: 4px 4px 0 0;
            font-weight: bold;
            cursor: pointer;
            margin-bottom: -2px;
            transition: background 0.2s, color 0.2s;
        }
        .tabbed-reminders .tab-buttons .tab-btn.active {
            background: var(--color1);
            color: #fff;
        }
        .tab-content {
            background: var(--background-color2);
            border-radius: 0 0 8px 8px;
            padding: 20px;
            color: var(--text-color);
        }
        
        .autocomplete-items {
            position: absolute;
            border: 1px solid #d4d4d4;
            border-bottom: none;
            border-top: none;
            z-index: 99;
            top: 100%;
            left: 0;
            right: 0;
            background: #fff;
            max-height: 200px;
            overflow-y: auto;
        }
        .autocomplete-items div {
            padding: 10px;
            cursor: pointer;
            background-color: #fff;
            border-bottom: 1px solid #d4d4d4;
        }
        .autocomplete-items div:hover {
            background-color: #e9e9e9;
        }
        .autocomplete-active {
            background-color: #ff6600 !important;
            color: #fff;
        }

        /* --- Send Email Tab (Match Add Reminder Tab & Adaptive Colors) --- */
        #send-email-tab {
            background: var(--background-color);
            color: var(--text-color);
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.10);
        }
        #send-email-tab .form-control {
            width: 100%;
            padding: 9px 12px;
            border-radius: 7px;
            border: 1px solid var(--border-color);
            background: var(--background-color);
            color: var(--text-color);
            transition: background 0.2s, color 0.2s;
        }
        .dark-mode #send-email-tab {
            background: var(--background-color2);
            color: #fff;
        }
        .dark-mode #send-email-tab .form-control {
            color: #fff;
            background: var(--background-color2);
        }
        #send-email-tab .form-control:focus {
            outline: none;
            border-bottom: 2px solid var(--color1);
            background: var(--background-color);
            color: var(--color1);
        }
        .dark-mode #send-email-tab .form-control:focus {
            color: #fff;
            background: var(--background-color2);
        }
        /* Style label and small for adaptive text color */
        #send-email-tab label,
        #send-email-tab small {
            color: var(--text-color);
        }
        .dark-mode #send-email-tab label,
        .dark-mode #send-email-tab small {
            color: #fff;
        }
        /* Success/Error Message Adaptive */
        #send-email-tab .success-msg {
            background: #d4edda;
            color: #155724;
        }
        .dark-mode #send-email-tab .success-msg {
            background: #13321e;
            color: #a7f3d0;
        }
        #send-email-tab .btn-primary {
            background: var(--color1);
            color: #fff;
            border: none;
        }
        #send-email-tab .btn-primary:hover {
            background: var(--color1b);
        }
        #send-email-tab .btn-secondary {
            background: var(--background-color2);
            color: var(--color1);
            border: 2px solid var(--color1);
        }
        #send-email-tab .btn-secondary:hover {
            background: var(--color1);
            color: #fff;
        }
        /* --- Remove background from Send Email container in all modes --- */
        #send-email-tab > div {
            background: none !important;
        }
        
        /* Enhanced form input focus effects */
        #send-email-tab input:focus,
        #send-email-tab textarea:focus {
            border-color: var(--color1) !important;
            outline: none;
            box-shadow: 0 0 0 3px rgba(235, 87, 4, 0.1);
        }
        
        /* Button hover effects */
        #send-email-tab .btn-secondary:hover {
            background: var(--color1) !important;
            color: #fff !important;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(235, 87, 4, 0.2);
        }
        
        #send-email-tab .btn-primary:hover {
            background: #d14a03 !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(235, 87, 4, 0.4);
        }
        
        /* Send to All button hover */
        #send-email-tab button[onclick="sendToAllStudents()"]:hover {
            background: #45a049 !important;
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
        }
    </style>
</head>

<body>
    <?php include 'side_nav.php'; ?>
    <div class="main-content">
        <?php include 'header.php'; ?>
        <div class="content">
            <!-- Tab Navigation for Reminders -->
            <div class="tabbed-reminders" style="margin-bottom: 32px;">
                <div class="tab-buttons" style="display: flex; gap: 1rem; margin-bottom: 1rem;">
                    <button type="button" class="tab-btn<?php if($active_tab==='reminders') echo ' active'; ?>" onclick="toggleTab('add-reminder')">Add New Reminder</button>
                    <button type="button" class="tab-btn<?php if($active_tab==='send-email') echo ' active'; ?>" onclick="toggleTab('send-email')">Send Email</button>
                </div>
            </div>
            <!-- Add New Reminder Tab -->
            <div id="add-reminder-tab" class="tab-content" style="display:block;">
                <div class="reminder-form-container">
                    <form method="POST" class="reminder-form">
                        <h2 style="color: var(--color1); margin-bottom: 10px;">Add New Reminder</h2>
                        <label>Title (UPPERCASE):</label>
                        <input type="text" name="reminder_title" style="text-transform:uppercase;" required>
                        <label>Type:</label>
                        <input type="text" name="reminder_type" required>
                        <label>Description:</label>
                        <textarea name="reminder_description" rows="3" required></textarea>
                        <label>Schedule (Date & Time):</label>
                        <input type="datetime-local" id="reminder_schedule" name="reminder_timedate_sched" required onkeydown="return false" style="cursor: pointer; background: var(--background-color);">
                        <label>Reminder Expiration Date & Time:</label>
                        <input type="datetime-local" id="reminder_expiration" name="reminder_timedate_expiration" required onkeydown="return false" style="cursor: pointer; background: var(--background-color);">
                        <button type="submit"><i class="fa-solid fa-plus"></i> Add Reminder</button>
                    </form>
                </div>
            </div>
            <!-- Send Email Tab -->
            <div id="send-email-tab" class="tab-content" style="display:none;">
                <div style="border-radius:16px;padding:40px 36px 32px 36px;max-width:900px;margin:32px auto 24px auto;box-shadow:0 8px 32px rgba(0,0,0,0.12);background:var(--background-color);">
                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:24px;">
                        <i class="fa-solid fa-envelope" style="font-size:28px;color:var(--color1);"></i>
                        <h2 style="color:var(--color1);font-weight:700;margin:0;">Send Email to Students</h2>
                    </div>
                    <form method="POST" action="" id="reminder-email-form">
                        <input type="hidden" name="send_to_all" id="send_to_all" value="0">
                        
                        <div style="margin-bottom:24px;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                                <label for="recipients" style="font-weight:600;color:var(--text-color);font-size:15px;"><i class="fa-solid fa-users" style="margin-right:6px;color:var(--color1);"></i>Student Email(s):</label>
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:6px 16px;background:#4CAF50;color:#fff;border-radius:6px;font-size:13px;font-weight:600;">
                                    <input type="checkbox" id="send_to_all_checkbox" onchange="toggleSendToAll(this)" style="width:18px;height:18px;cursor:pointer;">
                                    <i class="fa-solid fa-user-group"></i>
                                    <span>Send to All Students</span>
                                </label>
                            </div>
                            <input type="text" name="recipients" id="recipients" class="form-control" style="width:100%;padding:12px 16px;border-radius:8px;border:2px solid #e0e0e0;background:var(--background-color);color:var(--text-color);font-size:14px;transition:border 0.3s;" placeholder="Enter one or more emails, separated by commas or semicolons">
                            
                        </div>
                        
                        <div style="margin-bottom:20px;">
                            <label for="subject" style="font-weight:600;color:var(--text-color);font-size:15px;margin-bottom:8px;display:block;"><i class="fa-solid fa-heading" style="margin-right:6px;color:var(--color1);"></i>Subject:</label>
                            <input type="text" name="subject" id="subject" class="form-control" required style="width:100%;padding:12px 16px;border-radius:8px;border:2px solid #e0e0e0;background:var(--background-color);color:var(--text-color);font-size:14px;transition:border 0.3s;" placeholder="Enter email subject">
                        </div>
                        
                        <div style="margin-bottom:28px;">
                            <label for="message" style="font-weight:600;color:var(--text-color);font-size:15px;margin-bottom:8px;display:block;"><i class="fa-solid fa-message" style="margin-right:6px;color:var(--color1);"></i>Message:</label>
                            <textarea name="message" id="message" rows="6" class="form-control" required style="width:100%;padding:12px 16px;border-radius:8px;border:2px solid #e0e0e0;background:var(--background-color);color:var(--text-color);font-size:14px;line-height:1.6;transition:border 0.3s;resize:vertical;" placeholder="Type your message here..."></textarea>
                        </div>
                        
                        <div style="display:flex;justify-content:flex-end;gap:16px;padding-top:12px;border-top:2px solid #f0f0f0;">
                            <button type="reset" class="btn btn-secondary" style="min-width:130px;padding:12px 24px;background:transparent;color:var(--color1);border:2px solid var(--color1);font-weight:600;border-radius:8px;font-size:14px;cursor:pointer;transition:all 0.3s;">
                                <i class="fa-solid fa-eraser" style="margin-right:6px;"></i>Clear
                            </button>
                            <button type="submit" class="btn btn-primary" style="min-width:130px;padding:12px 24px;background:var(--color1);color:#fff;font-weight:600;border:none;border-radius:8px;font-size:14px;cursor:pointer;box-shadow:0 4px 12px rgba(235,87,4,0.3);transition:all 0.3s;">
                                <i class="fa-solid fa-paper-plane" style="margin-right:6px;"></i>Send Email
                            </button>
                        </div>
                    </form>
                    <?php
                    if (isset($_POST['subject']) && isset($_POST['message'])) {
                        $subject = $_POST['subject'];
                        $body = $_POST['message'];
                        $send_to_all = isset($_POST['send_to_all']) && $_POST['send_to_all'] == '1';
                        
                        if ($send_to_all) {
                            // Fetch all student emails from database
                            $email_query = "SELECT email FROM student_tbl WHERE email IS NOT NULL AND email != ''";
                            $email_result = mysqli_query($conn, $email_query);
                            $recipients = [];
                            while ($row = mysqli_fetch_assoc($email_result)) {
                                if (filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
                                    $recipients[] = $row['email'];
                                }
                            }
                        } else {
                            $recipients_raw = $_POST['recipients'];
                            // Split emails by comma or semicolon, trim each
                            $recipients = preg_split('/[;,]+/', $recipients_raw);
                            $recipients = array_map('trim', $recipients);
                            $recipients = array_filter($recipients, function($e){ return filter_var($e, FILTER_VALIDATE_EMAIL); });
                        }
                        
                        $all_sent = true;
                        $any_sent = false;
                        $sent_count = 0;
                        $total_count = count($recipients);
                        
                        foreach ($recipients as $to) {
                            $sent = sendReminderEmail($to, $subject, $body);
                            if ($sent) {
                                $any_sent = true;
                                $sent_count++;
                            } else {
                                $all_sent = false;
                            }
                        }
                        
                        if ($any_sent && $all_sent) {
                            header("Location: reminders.php?tab=send-email&email_success=1&count=$sent_count");
                            exit();
                        } else if ($any_sent) {
                            header("Location: reminders.php?tab=send-email&email_success=2&count=$sent_count&total=$total_count");
                            exit();
                        } else {
                            header("Location: reminders.php?tab=send-email&email_success=0");
                            exit();
                        }
                    }
                    if (isset($_GET['email_success'])) {
                        $success_code = $_GET['email_success'];
                        $count = isset($_GET['count']) ? $_GET['count'] : 0;
                        $total = isset($_GET['total']) ? $_GET['total'] : 0;
                        
                        echo '<script>
                            document.addEventListener("DOMContentLoaded", function() {';
                        
                        if ($success_code == '1') {
                            echo 'Swal.fire({
                                icon: "success",
                                title: "✅ Email Sent Successfully!",
                                html: "<div style=\"font-size:16px;line-height:1.6;\"><strong style=\"color:#28a745;font-size:32px;\">' . $count . '</strong><br>email(s) delivered successfully!<br><small style=\"color:#666;\">All recipients will receive your message.</small></div>",
                                confirmButtonColor: "#28a745",
                                confirmButtonText: "Great!",
                                timer: 5000,
                                timerProgressBar: true,
                                showClass: {
                                    popup: "animate__animated animate__fadeInDown"
                                },
                                hideClass: {
                                    popup: "animate__animated animate__fadeOutUp"
                                }
                            });';
                        } elseif ($success_code == '2') {
                            echo 'Swal.fire({
                                icon: "warning",
                                title: "⚠️ Partially Sent",
                                html: "<div style=\"font-size:16px;line-height:1.6;\"><strong style=\"color:#ffc107;font-size:28px;\">' . $count . ' / ' . $total . '</strong><br>emails sent successfully.<br><small style=\"color:#666;\">Some emails failed to send. Please check SMTP logs.</small></div>",
                                confirmButtonColor: "#ffc107",
                                confirmButtonText: "OK",
                                timer: 6000,
                                timerProgressBar: true
                            });';
                        } else {
                            echo 'Swal.fire({
                                icon: "error",
                                title: "❌ Failed to Send",
                                html: "<div style=\"font-size:16px;line-height:1.6;\">Unable to send emails.<br><small style=\"color:#666;\">Please check your SMTP settings and try again.</small></div>",
                                confirmButtonColor: "#dc3545",
                                confirmButtonText: "Try Again",
                                showCancelButton: true,
                                cancelButtonText: "Close"
                            });';
                        }
                        
                        echo '});
                        </script>';
                    }
                    if (false) {
                        if ($_GET['email_success'] == '1') {
                            echo "<div class='success-msg'>All emails sent successfully!</div>";
                        } else if ($_GET['email_success'] == '2') {
                            echo "<div class='success-msg' style='background:#fff3cd;color:#856404;'>Some emails sent, but some failed. Check SMTP logs.</div>";
                        } else if ($_GET['email_success'] == '0') {
                            echo "<div class='success-msg' style='background:#f8d7da;color:#721c24;'>Failed to send emails. Check your SMTP settings.</div>";
                        }
                    }
                    ?>
                </div>
            </div>
            <?php if ($active_tab !== 'send-email'): ?>
                <?php
                // Handle form submission
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $reminder_title = isset($_POST['reminder_title']) ? $_POST['reminder_title'] : '';
                    $reminder_type = isset($_POST['reminder_type']) ? $_POST['reminder_type'] : '';
                    $reminder_description = isset($_POST['reminder_description']) ? $_POST['reminder_description'] : '';
                    $reminder_timedate_sched = isset($_POST['reminder_timedate_sched']) ? $_POST['reminder_timedate_sched'] : '';
                    $reminder_timedate_expiration = isset($_POST['reminder_timedate_expiration']) ? $_POST['reminder_timedate_expiration'] : '';
                    $status = 'new'; // Set status as 'new' when added
                    $created = date('Y-m-d H:i:s');
                    $pic = '';

                    $stmt = $conn->prepare("INSERT INTO reminder_tbl (reminder_title, reminder_type, reminder_description, reminder_pic, reminder_timedate_sched, reminder_timedate_expiration, reminder_status, reminder_datetime_created) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssssssss", $reminder_title, $reminder_type, $reminder_description, $pic, $reminder_timedate_sched, $reminder_timedate_expiration, $status, $created);
                    $stmt->execute();
                    echo "<div class='success-msg'>Reminder added!</div>";

                    // Send email after adding reminder
                    // Change recipient to your intended email(s)
                    sendReminderEmail('recipient@example.com', 'New Reminder: ' . $reminder_title, $reminder_description);
                }

                // Archive reminders past expiration
                $now = date('Y-m-d H:i:s');
                $conn->query("UPDATE reminder_tbl SET reminder_status='archive' WHERE reminder_timedate_expiration < '$now' AND reminder_status != 'archive'");

                // Handle delete request
                if (isset($_GET['delete_id'])) {
                    $delete_id = intval($_GET['delete_id']);
                    // Get image path
                    $img_q = $conn->query("SELECT reminder_pic FROM reminder_tbl WHERE reminder_id=$delete_id");
                    if ($img_q && $img = $img_q->fetch_assoc()) {
                        if ($img['reminder_pic'] && file_exists($img['reminder_pic'])) {
                            unlink($img['reminder_pic']);
                        }
                    }
                    $conn->query("DELETE FROM reminder_tbl WHERE reminder_id=$delete_id");
                    echo "<div class='success-msg'>Reminder deleted!</div>";
                }

                // Fetch reminders  
                $reminders = $conn->query("SELECT * FROM reminder_tbl ORDER BY reminder_timedate_sched DESC");
                ?>
                <div id="reminders-section">
                    <h2 style="color:var(--text-color); margin-bottom: 5px;">Reminders</h2>
                    <div class="reminders-list-news">
                        <?php while ($row = $reminders->fetch_assoc()): ?>
                            <div class="reminder-news-row <?php echo $row['reminder_status']; ?>">
                                <div class="reminder-news-content">
                                    <h3><?php echo htmlspecialchars($row['reminder_title']); ?></h3>
                                    <span class="type">Type: <?php echo htmlspecialchars($row['reminder_type']); ?></span>
                                    <p><?php echo nl2br(htmlspecialchars($row['reminder_description'])); ?></p>
                                    <div class="meta-news">
                                        <span class="meta-label">Created:</span>
                                        <span class="meta-value">
                                            <?php echo date('M d, Y h:i A', strtotime($row['reminder_datetime_created'])); ?>
                                        </span>
                                        <span class="meta-label">Schedule:</span>
                                        <span class="meta-value">
                                            <?php echo date('M d, Y h:i A', strtotime($row['reminder_timedate_sched'])); ?>
                                        </span>
                                        <span class="meta-label">Expiration:</span>
                                        <span class="meta-value">
                                            <?php echo date('M d, Y h:i A', strtotime($row['reminder_timedate_expiration'])); ?>
                                        </span>
                                        <span class="meta-label">Status:</span>
                                        <span class="meta-status <?php echo $row['reminder_status']; ?>">
                                            <?php echo ucfirst($row['reminder_status']); ?>
                                        </span>
                                    </div>
                                </div>
                                <?php if ($row['reminder_pic']): ?>
                                    <div class="reminder-news-img">
                                        <img src="<?php echo $row['reminder_pic']; ?>" alt="Reminder Pic">
                                    </div>
                                <?php endif; ?>
                                <form method="get" class="delete-form" onsubmit="return confirmDeleteReminder();">
                                    <input type="hidden" name="delete_id" value="<?php echo $row['reminder_id']; ?>">
                                    <button type="submit" class="delete-icon-btn" title="Delete">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            <?php endif; ?>
            <script>
                function selectAllEmails() {
                    var select = document.getElementById('student_emails');
                    for (var i = 0; i < select.options.length; i++) {
                        select.options[i].selected = true;
                    }
                }
            </script>
          <script>
                // Toggle Send to All Students checkbox
                function toggleSendToAll(checkbox) {
                    const recipientsInput = document.getElementById('recipients');
                    const sendToAllHidden = document.getElementById('send_to_all');
                    
                    if (checkbox.checked) {
                        sendToAllHidden.value = '1';
                        recipientsInput.value = 'All Students';
                        recipientsInput.disabled = true;
                        recipientsInput.style.background = '#f0f0f0';
                        recipientsInput.style.cursor = 'not-allowed';
                    } else {
                        sendToAllHidden.value = '0';
                        recipientsInput.value = '';
                        recipientsInput.disabled = false;
                        recipientsInput.style.background = 'var(--background-color)';
                        recipientsInput.style.cursor = 'text';
                    }
                }
                
                // Send to All Students function (Global scope)
                function sendToAllStudents() {
                    Swal.fire({
                        title: 'Send to All Students?',
                        text: 'This will send the email to all students in the database.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#4CAF50',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Yes, send to all!',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            document.getElementById('send_to_all').value = '1';
                            document.getElementById('recipients').value = 'All Students';
                            document.getElementById('recipients').disabled = true;
                            Swal.fire({
                                icon: 'info',
                                title: 'Ready to Send',
                                text: 'Email will be sent to all students when you click Send Email.',
                                confirmButtonColor: '#EB5704',
                                timer: 2000,
                                timerProgressBar: true
                            });
                        }
                    });
                }
                
                // Reset form handler
                document.addEventListener('DOMContentLoaded', function() {
                    const emailForm = document.getElementById('reminder-email-form');
                    if (emailForm) {
                        // Show loading when form is submitted
                        emailForm.addEventListener('submit', function(e) {
                            const sendToAll = document.getElementById('send_to_all').value;
                            const recipientCount = sendToAll === '1' ? 'all students' : 'selected recipients';
                            
                            Swal.fire({
                                title: 'Sending Emails...',
                                html: '<div style="font-size:16px;">Please wait while we send emails to ' + recipientCount + '.<br><small style="color:#666;">This may take a few moments.</small></div>',
                                icon: 'info',
                                allowOutsideClick: false,
                                allowEscapeKey: false,
                                showConfirmButton: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });
                        });
                        
                        // Reset handler
                        emailForm.addEventListener('reset', function() {
                            document.getElementById('send_to_all').value = '0';
                            document.getElementById('recipients').disabled = false;
                            document.getElementById('recipients').style.background = 'var(--background-color)';
                            document.getElementById('recipients').style.cursor = 'text';
                            const checkbox = document.getElementById('send_to_all_checkbox');
                            if (checkbox) checkbox.checked = false;
                        });
                    }
                });
                
                function toggleTab(tab) {
                    // Show/hide tab content
                    document.getElementById('add-reminder-tab').style.display = (tab === 'add-reminder') ? 'block' : 'none';
                    document.getElementById('send-email-tab').style.display = (tab === 'send-email') ? 'block' : 'none';
                    var remindersSection = document.getElementById('reminders-section');
                    if (remindersSection) remindersSection.style.display = (tab === 'add-reminder') ? 'block' : 'none';
                    
                    // Update active class on buttons
                    var btns = document.querySelectorAll('.tabbed-reminders .tab-btn');
                    btns.forEach(function(btn) { 
                        btn.classList.remove('active'); 
                    });
                    
                    // Add active class to clicked button
                    if (tab === 'add-reminder') {
                        btns[0].classList.add('active');
                    } else if (tab === 'send-email') {
                        btns[1].classList.add('active');
                    }
                }
            </script>
            <script>
                function showReminderTab(tab, event) {
                    document.getElementById('add-reminder-tab').style.display = (tab === 'add-reminder') ? 'block' : 'none';
                    document.getElementById('send-email-tab').style.display = (tab === 'send-email') ? 'block' : 'none';
                    var btns = document.querySelectorAll('.tabbed-reminders .tab-btn');
                    btns.forEach(function(btn) { btn.classList.remove('active'); });
                    if(event) event.target.classList.add('active');
                }
            </script>
            <script>
                function confirmDeleteReminder() {
                    return confirm('Are you sure you want to delete this reminder?');
                }
            </script>
            <script>
                // Fetch all student emails for autocomplete (AJAX)
                document.addEventListener('DOMContentLoaded', function() {
                  fetch('get_student_emails.php')
                    .then(response => response.json())
                    .then(emails => {
                      autocomplete(document.getElementById('recipients'), emails);
                    });
                });

                // Autocomplete function for comma/semicolon-separated emails
                function autocomplete(inp, arr) {
                  let currentFocus;
                  inp.addEventListener('input', function(e) {
                    let val = this.value.split(/[,;]\s*/).pop();
                    closeAllLists();
                    if (!val) return false;
                    currentFocus = -1;
                    let a = document.createElement('DIV');
                    a.setAttribute('id', this.id + 'autocomplete-list');
                    a.setAttribute('class', 'autocomplete-items');
                    this.parentNode.appendChild(a);
                    arr.forEach(function(email) {
                      if (email.substr(0, val.length).toLowerCase() === val.toLowerCase()) {
                        let b = document.createElement('DIV');
                        b.innerHTML = '<strong>' + email.substr(0, val.length) + '</strong>' + email.substr(val.length);
                        b.innerHTML += "<input type='hidden' value='" + email + "'>";
                        b.addEventListener('click', function(e) {
                          let parts = inp.value.split(/[,;]\s*/);
                          parts.pop();
                          parts.push(email);
                          inp.value = parts.join(', ') + ', ';
                          closeAllLists();
                        });
                        a.appendChild(b);
                      }
                    });
                  });
                  inp.addEventListener('keydown', function(e) {
                    let x = document.getElementById(this.id + 'autocomplete-list');
                    if (x) x = x.getElementsByTagName('div');
                    if (e.keyCode == 40) {
                      currentFocus++;
                      addActive(x);
                    } else if (e.keyCode == 38) {
                      currentFocus--;
                      addActive(x);
                    } else if (e.keyCode == 13) {
                      e.preventDefault();
                      if (currentFocus > -1 && x) x[currentFocus].click();
                    }
                  });
                  function addActive(x) {
                    if (!x) return false;
                    removeActive(x);
                    if (currentFocus >= x.length) currentFocus = 0;
                    if (currentFocus < 0) currentFocus = x.length - 1;
                    x[currentFocus].classList.add('autocomplete-active');
                  }
                  function removeActive(x) {
                    for (let i = 0; i < x.length; i++) x[i].classList.remove('autocomplete-active');
                  }
                  function closeAllLists(elmnt) {
                    let x = document.getElementsByClassName('autocomplete-items');
                    for (let i = 0; i < x.length; i++) {
                      if (elmnt != x[i] && elmnt != inp) x[i].parentNode.removeChild(x[i]);
                    }
                  }
                  document.addEventListener('click', function (e) { closeAllLists(e.target); });
                }
            </script>

            <script>
                // Set default date/time for reminder inputs (matching incidents.php)
                document.addEventListener('DOMContentLoaded', function () {
                    // Set reminder_schedule input to current local date/time (YYYY-MM-DDTHH:MM)
                    var scheduleInput = document.getElementById('reminder_schedule');
                    if (scheduleInput && !scheduleInput.value) {
                        var now = new Date();
                        now.setSeconds(0, 0); // Remove seconds/milliseconds for consistency
                        var year = now.getFullYear();
                        var month = String(now.getMonth() + 1).padStart(2, '0');
                        var day = String(now.getDate()).padStart(2, '0');
                        var hours = String(now.getHours()).padStart(2, '0');
                        var minutes = String(now.getMinutes()).padStart(2, '0');
                        scheduleInput.value = year + '-' + month + '-' + day + 'T' + hours + ':' + minutes;
                    }
                    
                    // Set reminder_expiration input to current local date/time + 1 day
                    var expirationInput = document.getElementById('reminder_expiration');
                    if (expirationInput && !expirationInput.value) {
                        var tomorrow = new Date();
                        tomorrow.setDate(tomorrow.getDate() + 1); // Add 1 day
                        tomorrow.setSeconds(0, 0);
                        var year = tomorrow.getFullYear();
                        var month = String(tomorrow.getMonth() + 1).padStart(2, '0');
                        var day = String(tomorrow.getDate()).padStart(2, '0');
                        var hours = String(tomorrow.getHours()).padStart(2, '0');
                        var minutes = String(tomorrow.getMinutes()).padStart(2, '0');
                        expirationInput.value = year + '-' + month + '-' + day + 'T' + hours + ':' + minutes;
                    }
                });
            </script>
</body>

</html>