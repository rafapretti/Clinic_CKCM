<?php
require '../config/db_connect.php';
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$selected_range = $_GET['range'] ?? 'month';
$ref_date = $_GET['ref'] ?? date('Y-m-d');

// Quick test to see if we can connect to database and get incident data
$test_incidents = $conn->query("SELECT COUNT(*) as count FROM incident_report")->fetch_assoc();

// Date range filter (like dashboard)
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');

// Helper: get Monday of the week for a given date
function get_monday(string $date): string {
    $ts = strtotime($date);
    $dow = (int)date('N', $ts); // 1 = Monday
    return date('Y-m-d', strtotime('-' . ($dow - 1) . ' days', $ts));
}

// Always set start/end date using range and ref param logic
if (isset($_GET['from_date']) && isset($_GET['to_date'])) {
    $start_date = $from_date;
    $end_date = $to_date;
} else {
    if ($selected_range == 'today') {
        // Get the user's local date from JavaScript via a cookie (if available)
        $user_today = isset($_COOKIE['user_today']) ? $_COOKIE['user_today'] : date('Y-m-d');
        $today = $user_today;
        $start_date = $end_date = $today;
    } elseif ($selected_range == 'week') {
        $monday = get_monday($ref_date);
        $start_date = $monday;
        $end_date = date('Y-m-d', strtotime($monday . ' +4 days'));
    } elseif ($selected_range == 'month') {
        $start_date = date('Y-m-01', strtotime($ref_date));
        $end_date = date('Y-m-t', strtotime($ref_date));
    } else {
        $start_date = '';
        $end_date = '';
    }
}

// Fetch Walk-In Records for Clinic Visits tab (for selected range)
$walkin_rows = [];
if ($selected_range == 'today') {
    $walkin_sql = "SELECT record_id, student_name, student_department, record_datetime, chief_complaint, treatment, medicine_taken FROM record_tbl WHERE record_type = 'walk-in' AND DATE(record_datetime) = ? ORDER BY record_id DESC";
    $walkin_stmt = $conn->prepare($walkin_sql);
    $walkin_stmt->bind_param('s', $start_date);
    $walkin_stmt->execute();
    $walkin_result = $walkin_stmt->get_result();
    while ($row = $walkin_result->fetch_assoc()) {
        $walkin_rows[] = $row;
    }
} else {
    $walkin_sql = "SELECT record_id, student_name, student_department, record_datetime, chief_complaint, treatment, medicine_taken FROM record_tbl WHERE record_type = 'walk-in' AND DATE(record_datetime) >= ? AND DATE(record_datetime) <= ? ORDER BY record_id DESC";
    $walkin_stmt = $conn->prepare($walkin_sql);
    $walkin_stmt->bind_param('ss', $start_date, $end_date);
    $walkin_stmt->execute();
    $walkin_result = $walkin_stmt->get_result();
    while ($row = $walkin_result->fetch_assoc()) {
        $walkin_rows[] = $row;
    }
}

// Fetch Incident Reports for Incident Reports tab (for selected range)
if ($selected_range == 'today') {
    $incident_sql = "SELECT ir.incident_date, ir.student_id, s.first_name, s.last_name, ir.description, ir.action_taken, ir.reported_by, ir.created_at FROM incident_report ir LEFT JOIN student_tbl s ON ir.student_id = s.student_id WHERE DATE(ir.incident_date) = ? ORDER BY ir.incident_date DESC";
    $incident_stmt = $conn->prepare($incident_sql);
    $incident_stmt->bind_param('s', $start_date);
    $incident_stmt->execute();
    $incident_result = $incident_stmt->get_result();
} else {
    $incident_sql = "SELECT ir.incident_date, ir.student_id, s.first_name, s.last_name, ir.description, ir.action_taken, ir.reported_by, ir.created_at FROM incident_report ir LEFT JOIN student_tbl s ON ir.student_id = s.student_id WHERE DATE(ir.incident_date) >= ? AND DATE(ir.incident_date) <= ? ORDER BY ir.incident_date DESC";
    $incident_stmt = $conn->prepare($incident_sql);
    $incident_stmt->bind_param('ss', $start_date, $end_date);
    $incident_stmt->execute();
    $incident_result = $incident_stmt->get_result();
}

// Store all rows in an array for screen and print use
$incident_rows = [];
if ($incident_result && $incident_result->num_rows > 0) {
    while ($row = $incident_result->fetch_assoc()) {
        $incident_rows[] = $row;
    }
}

// 1. Most Used Medicines for the Selected Range (including approved medicine requests)
$medicines_sql = "SELECT medicine_name, SUM(med_count) AS usage_count
FROM (
    -- Count from record_tbl
    SELECT TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(r.medicine_taken, ',', numbers.n), ',', -1)) AS medicine_name, COUNT(*) AS med_count
    FROM record_tbl r
    JOIN (
        SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
    ) numbers ON CHAR_LENGTH(r.medicine_taken) - CHAR_LENGTH(REPLACE(r.medicine_taken, ',', '')) >= numbers.n - 1
    WHERE DATE(r.record_datetime) >= ? AND DATE(r.record_datetime) <= ? AND r.medicine_taken != ''
    GROUP BY medicine_name
    UNION ALL
    -- Count from approved medicine_requests
    SELECT m2.medicine_name, SUM(mr.quantity) AS med_count
    FROM medicine_requests mr
    JOIN medicines_tbl m2 ON mr.medicine_id = m2.medicine_id
    WHERE mr.status = 'approved' AND DATE(mr.requested_at) >= ? AND DATE(mr.requested_at) <= ?
    GROUP BY m2.medicine_name
) AS all_meds
WHERE medicine_name IS NOT NULL AND medicine_name != ''
GROUP BY medicine_name
ORDER BY usage_count DESC;";
$medicines_stmt = $conn->prepare($medicines_sql);
if (!$medicines_stmt) {
    die('SQL error: ' . $conn->error);
}
$medicines_stmt->bind_param('ssss', $start_date, $end_date, $start_date, $end_date);
$medicines_stmt->execute();
$medicines_result = $medicines_stmt->get_result();
$medicines_data = [];
while ($row = $medicines_result->fetch_assoc()) {
    $medicines_data[] = $row;
}

// 2. Monthly Visits
$visits_sql = "SELECT MONTH(record_datetime) AS month, COUNT(*) AS visit_count
FROM record_tbl
WHERE DATE(record_datetime) >= ? AND DATE(record_datetime) <= ?
GROUP BY month";
$visits_stmt = $conn->prepare($visits_sql);
if (!$visits_stmt) {
    die('SQL error: ' . $conn->error);
}
$visits_stmt->bind_param('ss', $start_date, $end_date);
$visits_stmt->execute();
$visits_result = $visits_stmt->get_result();
$visits_data = [];
while ($row = $visits_result->fetch_assoc()) {
    $visits_data[$row['month']] = $row['visit_count'];
}

// 3. Monthly Incident Reports
$incidents_sql = "SELECT MONTH(incident_date) AS month, COUNT(*) AS incident_count
FROM incident_report
WHERE DATE(incident_date) >= ? AND DATE(incident_date) <= ?
GROUP BY month";
$incidents_stmt = $conn->prepare($incidents_sql);
if (!$incidents_stmt) {
    die('SQL error: ' . $conn->error);
}
$incidents_stmt->bind_param('ss', $start_date, $end_date);
$incidents_stmt->execute();
$incidents_result = $incidents_stmt->get_result();
$incidents_data = [];
while ($row = $incidents_result->fetch_assoc()) {
    $incidents_data[$row['month']] = $row['incident_count'];
}

// --- Fetch all today's records for each table ---
// Use strict DATE(column) = ? for all queries, no OR logic
if ($selected_range == 'today') {
    $today = $user_today;
    // 1. Walk-in Records
    $walkin_today_rows = [];
    $walkin_today_sql = "SELECT * FROM record_tbl WHERE record_type = 'walk-in' AND DATE(record_datetime) = ? ORDER BY record_id DESC";
    $walkin_today_stmt = $conn->prepare($walkin_today_sql);
    $walkin_today_stmt->bind_param('s', $today);
    $walkin_today_stmt->execute();
    $walkin_today_result = $walkin_today_stmt->get_result();
    while ($row = $walkin_today_result->fetch_assoc()) {
        $walkin_today_rows[] = $row;
    }
    // 2. Incident Reports
    $incident_today_rows = [];
    $incident_today_sql = "SELECT * FROM incident_report WHERE DATE(incident_date) = ? ORDER BY incident_id DESC";
    $incident_today_stmt = $conn->prepare($incident_today_sql);
    $incident_today_stmt->bind_param('s', $today);
    $incident_today_stmt->execute();
    $incident_today_result = $incident_today_stmt->get_result();
    while ($row = $incident_today_result->fetch_assoc()) {
        $incident_today_rows[] = $row;
    }
    // 3. Medicine Requests
    $medreq_today_rows = [];
    $medreq_today_sql = "SELECT mr.*, m2.medicine_name FROM medicine_requests mr JOIN medicines_tbl m2 ON mr.medicine_id = m2.medicine_id WHERE DATE(mr.requested_at) = ? ORDER BY mr.request_id DESC";
    $medreq_today_stmt = $conn->prepare($medreq_today_sql);
    $medreq_today_stmt->bind_param('s', $today);
    $medreq_today_stmt->execute();
    $medreq_today_result = $medreq_today_stmt->get_result();
    while ($row = $medreq_today_result->fetch_assoc()) {
        $medreq_today_rows[] = $row;
    }
    // 4. Medicines (medicines_tbl, show all added today)
    $medicines_today_rows = [];
    $medicines_today_sql = "SELECT * FROM medicines_tbl WHERE DATE(created_at) = ? ORDER BY medicine_id DESC";
    $medicines_today_stmt = $conn->prepare($medicines_today_sql);
    $medicines_today_stmt->bind_param('s', $today);
    $medicines_today_stmt->execute();
    $medicines_today_result = $medicines_today_stmt->get_result();
    while ($row = $medicines_today_result->fetch_assoc()) {
        $medicines_today_rows[] = $row;
    }
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require_once __DIR__ . '/../phpmailer/src/Exception.php';
require_once __DIR__ . '/../phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/src/SMTP.php';

function sendTabulationEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your_email@gmail.com'; // Your email
        $mail->Password = 'your_email_password'; // Your app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('your_email@gmail.com', 'CKCM Clinic');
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Monthly Reports | CKCM, Inc.</title>
    <link rel="icon" type="image/png" href="../system_images/ckcm_logo.png">
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../fontawesome/css/all.min.css">
    <style>
        .report-section {
            background: var(--background-color2);
            color: var(--text-color);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .report-section h3 { margin-top: 0; color: var(--text-color); }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 8px; border: 1px solid var(--border-color); }
        th { background: var(--color3b); color: #fff; }
        tr:nth-child(even) { background: var(--background-color); color: var(--text-color); }
        tr:nth-child(odd) { background: var(--background-color2); color: var(--text-color); }
        .tabbed-report .tab-buttons .tab-btn {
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
        .filter-container {
            background-color: var(--background-color2);
            padding: 18px 18px 12px 18px;
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            align-items: flex-end;
            border-radius: 8px;
            margin-bottom: 24px;
        }
        .filter-container label {
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 0;
            font-size: 1rem;
        }
        .filter-container select,
        .filter-container input[type="text"] {
            background: var(--background-color);
            color: var(--text-color);
            border: 1.5px solid var(--border-color);
            border-radius: 4px;
            padding: 8px 14px;
            font-size: 1rem;
            margin-left: 6px;
            min-width: 120px;
            transition: border-color 0.2s;
        }
        .filter-container select:focus,
        .filter-container input[type="text"]:focus {
            outline: none;
            border-color: var(--color1);
        }
        .filter-container button[type="submit"] {
            background: var(--color1);
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 9px 18px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            margin-left: 10px;
            transition: background 0.2s;
        }
        .filter-container button[type="submit"]:hover {
            background: #ff7f32;
        }
        .monthly-reports-title {
            color: var(--text-color);
            transition: color 0.3s;
        }
        .sorted-asc::after {
            content: '\25B2';
            font-size: 0.8rem;
            margin-left: 0.2rem;
        }
        .sorted-desc::after {
            content: '\25BC';
            font-size: 0.8rem;
            margin-left: 0.2rem;
        }
        .range-btn-group {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .range-btn {
            background: var(--color1);
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 12px 28px;
            font-weight: bold;
            font-size: 1.1rem;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            transition: background 0.18s, color 0.18s, box-shadow 0.18s;
        }
        .range-btn.active, .range-btn:hover {
            background: #ff7f32;
            color: #fff;
            box-shadow: 0 4px 16px rgba(255,127,50,0.12);
        }
        .today-summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            margin-bottom: 25px;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        }
        .today-summary h3 {
            color: white;
            margin-bottom: 15px;
            font-size: 1.5rem;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .summary-card {
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
        }
        .summary-card .number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 8px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .summary-card .label {
            font-size: 0.95rem;
            opacity: 0.9;
            font-weight: 500;
        }
        .pagination { display: flex; justify-content: center; margin-top: 12px; gap: 12px; }
        .page-btn, .prev-btn, .next-btn {
            background: var(--color1); color: #fff; border: none; border-radius: 4px;
            padding: 6px 18px; font-weight: bold; cursor: pointer; font-size: 1rem;
            display: flex; align-items: center;
        }
        .page-btn.active, .page-btn:hover, .prev-btn:hover, .next-btn:hover { background: #ff7f32; color: #fff; }
        .page-btn[disabled], .prev-btn[disabled], .next-btn[disabled] { opacity: 0.5; cursor: not-allowed; }
    </style>
    <style>
        @media print {
            @page { 
                margin: 0; 
                size: auto;
            }
            body * { visibility: hidden !important; }
            .print-document, .print-document * { visibility: visible !important; }
            .print-document { display: block !important; position: absolute; left: 0; top: 0; width: 100vw; background: #fff; color: #222; z-index: 9999; box-shadow: none; }
            .print-title, .print-section-title { color: var(--color1) !important; }
            .print-info-table th, .print-info-table td, .print-table th, .print-table td { border: 1px solid #888 !important; padding: 8px !important; color: #222 !important; }
            .print-table th { background: #f0f0f0 !important; color: #222 !important; }
            .print-section { page-break-inside: avoid; }
            .print-footer { color: #888 !important; }
        }
    </style>
    <style>
        @media print {
            html, body { margin: 0 !important; padding: 0 !important; }
            .print-document {
                margin: 0 !important;
                padding: 16px 18px 12px 18px !important;
                box-sizing: border-box;
                min-height: 98vh;
            }
            .print-document > div:first-child { margin-bottom: 6px !important; }
            hr { margin: 10px 0 14px 0 !important; }
            .print-info-table { margin-bottom: 14px !important; }
            .print-section { margin-bottom: 14px !important; }
            .print-section-title { margin-bottom: 2px !important; }
            .print-table th, .print-table td, .print-info-table th, .print-info-table td {
                padding-top: 5px !important;
                padding-bottom: 5px !important;
                font-size: 0.97rem !important;
            }
            .print-table th, .print-info-table th {
                padding-top: 6px !important;
                padding-bottom: 6px !important;
            }
            .print-document .print-section:last-child {
                margin-bottom: 4px !important;
            }
            .print-document .print-footer, .print-document .signature-block {
                margin-top: 20px !important;
            }
        }
    </style>
</head>
<body>
<?php include 'side_nav.php'; ?>
<div class="main-content">
    <?php include 'header.php'; ?>
    <div style="display: flex; justify-content: flex-end; margin-bottom: 18px; gap: 1rem;">
    </div>
    <div class="tabbed-report" style="margin-bottom: 32px;">
        <div class="tab-buttons" style="display: flex; gap: 1rem; margin-bottom: 1rem;">
            <button type="button" class="tab-btn active" onclick="showTab('tab-meds')">Medicine Usage</button>
            <button type="button" class="tab-btn" onclick="showTab('tab-visits')">Clinic Visits</button>
            <button type="button" class="tab-btn" onclick="showTab('tab-incidents')">Incident Reports</button>
            <button type="button" class="tab-btn" onclick="showTab('tab-medicine-requests')">Medicine Requests</button>
        </div>
        <div id="tab-meds" class="tab-content" style="display:block;">
            <div class="range-btn-group" style="margin-bottom: 1.5rem; flex-wrap: wrap; align-items: center; gap: 1rem;">
                <button type="button" class="range-btn<?php echo ($selected_range=='today') ? ' active' : ''; ?>" onclick="goRange('today')">Today</button>
                <button type="button" class="range-btn<?php echo ($selected_range=='week') ? ' active' : ''; ?>" onclick="goRange('week')">This Week (Mon–Fri)</button>
                <button type="button" class="range-btn<?php echo ($selected_range=='month') ? ' active' : ''; ?>" onclick="goRange('month')">This Month</button>
                <form method="get" style="display:inline-flex; align-items:center; gap:0.5rem; margin-left: 1rem;">
                    <input type="hidden" name="range" value="custom">
                    <label style="margin-right:4px;">From: <input type="date" name="from_date" value="<?php echo htmlspecialchars($_GET['from_date'] ?? ''); ?>" required></label>
                    <label style="margin-right:4px;">To: <input type="date" name="to_date" value="<?php echo htmlspecialchars($_GET['to_date'] ?? ''); ?>" required></label>
                    <button type="submit" class="range-btn" style="padding: 7px 18px;">Apply</button>
                    <button id="print-report-btn" type="button" class="range-btn" style="background: var(--color1); color: #fff; padding: 7px 18px; font-weight: bold; border-radius: 6px; font-size: 1.1rem; border: none; cursor: pointer;">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                    <?php if (($selected_range ?? '') === 'custom'): ?>
                        <button type="button" class="range-btn" style="padding: 7px 18px; background:#aaa; color:#fff;" onclick="goRange('month')">Reset</button>
                    <?php endif; ?>
                </form>
            </div>
            <div class="report-section">
                <h3><?php echo ucfirst($selected_range); ?> - Medicine Usage</h3>
                <?php
                $medicine_usage = [];
                foreach ($walkin_rows as $row) {
                    $meds = array_filter(array_map('trim', explode(',', $row['medicine_taken'])));
                    foreach ($meds as $med) {
                        if ($med !== '') {
                            $medicine_usage[$med] = ($medicine_usage[$med] ?? 0) + 1;
                        }
                    }
                }
                ?>
                <?php if (count($medicine_usage) > 0): ?>
                    <table id="medicine-usage-table"><thead><tr><th>Medicine</th><th>Usage Count</th></tr></thead><tbody>
                    <?php foreach ($medicine_usage as $med => $count): ?>
                        <tr><td><?php echo htmlspecialchars($med); ?></td><td><?php echo $count; ?></td></tr>
                    <?php endforeach; ?>
                    </tbody></table>
                <?php else: ?>
                    <table><tr><td colspan="2" style="text-align:center; color:#888;">No medicine usage data for the selected range.</td></tr></table>
                <?php endif; ?>
            </div>
        </div>
        <div id="tab-visits" class="tab-content" style="display:none;">
            <div class="range-btn-group" style="margin-bottom: 1.5rem; flex-wrap: wrap; align-items: center; gap: 1rem;">
                <button type="button" class="range-btn<?php echo ($selected_range=='today') ? ' active' : ''; ?>" onclick="goRange('today')">Today</button>
                <button type="button" class="range-btn<?php echo ($selected_range=='week') ? ' active' : ''; ?>" onclick="goRange('week')">This Week (Mon–Fri)</button>
                <button type="button" class="range-btn<?php echo ($selected_range=='month') ? ' active' : ''; ?>" onclick="goRange('month')">This Month</button>
                <form method="get" style="display:inline-flex; align-items:center; gap:0.5rem; margin-left: 1rem;">
                    <input type="hidden" name="range" value="custom">
                    <label style="margin-right:4px;">From: <input type="date" name="from_date" value="<?php echo htmlspecialchars($_GET['from_date'] ?? ''); ?>" required></label>
                    <label style="margin-right:4px;">To: <input type="date" name="to_date" value="<?php echo htmlspecialchars($_GET['to_date'] ?? ''); ?>" required></label>
                    <button type="submit" class="range-btn" style="padding: 7px 18px;">Apply</button>
                    <button id="print-report-btn" type="button" class="range-btn" style="background: var(--color1); color: #fff; padding: 7px 18px; font-weight: bold; border-radius: 6px; font-size: 1.1rem; border: none; cursor: pointer;">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                    <?php if (($selected_range ?? '') === 'custom'): ?>
                        <button type="button" class="range-btn" style="padding: 7px 18px; background:#aaa; color:#fff;" onclick="goRange('month')">Reset</button>
                    <?php endif; ?>
                </form>
            </div>
            <div class="screen-only" style="display: flex; justify-content: flex-end; margin-bottom: 12px;">
            </div>
            <div class="screen-only">
                <div class="report-section">
                    <h3><?php echo ucfirst($selected_range); ?> - Clinic Visits</h3>
                    <?php if (count($walkin_rows) > 0): ?>
                        <table id="clinic-visits-table"><thead><tr><th>Student Name</th><th>Student Department</th><th>Record Datetime</th><th>Chief Complaint</th><th>Treatment</th><th>Medicine/Remedy Taken</th></tr></thead><tbody>
                        <?php foreach ($walkin_rows as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['student_department']); ?></td>
                                <td><?php echo date('m/d/Y h:i A', strtotime($row['record_datetime'])); ?></td>
                                <td><?php echo htmlspecialchars($row['chief_complaint']); ?></td>
                                <td><?php echo htmlspecialchars($row['treatment']); ?></td>
                                <td><?php echo htmlspecialchars($row['medicine_taken']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody></table>
                    <?php else: ?>
                        <table><tr><td colspan="6" style="text-align:center; color:#888;">No clinic visit data for the selected range.</td></tr></table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div id="tab-incidents" class="tab-content" style="display:none;">
            <div class="range-btn-group" style="margin-bottom: 1.5rem; flex-wrap: wrap; align-items: center; gap: 1rem;">
                <button type="button" class="range-btn<?php echo ($selected_range=='today') ? ' active' : ''; ?>" onclick="goRange('today')">Today</button>
                <button type="button" class="range-btn<?php echo ($selected_range=='week') ? ' active' : ''; ?>" onclick="goRange('week')">This Week (Mon–Fri)</button>
                <button type="button" class="range-btn<?php echo ($selected_range=='month') ? ' active' : ''; ?>" onclick="goRange('month')">This Month</button>
                <form method="get" style="display:inline-flex; align-items:center; gap:0.5rem; margin-left: 1rem;">
                    <input type="hidden" name="range" value="custom">
                    <label style="margin-right:4px;">From: <input type="date" name="from_date" value="<?php echo htmlspecialchars($_GET['from_date'] ?? ''); ?>" required></label>
                    <label style="margin-right:4px;">To: <input type="date" name="to_date" value="<?php echo htmlspecialchars($_GET['to_date'] ?? ''); ?>" required></label>
                    <button type="submit" class="range-btn" style="padding: 7px 18px;">Apply</button>
                    <button id="print-report-btn" type="button" class="range-btn" style="background: var(--color1); color: #fff; padding: 7px 18px; font-weight: bold; border-radius: 6px; font-size: 1.1rem; border: none; cursor: pointer;">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                    <?php if (($selected_range ?? '') === 'custom'): ?>
                        <button type="button" class="range-btn" style="padding: 7px 18px; background:#aaa; color:#fff;" onclick="goRange('month')">Reset</button>
                    <?php endif; ?>
                </form>
            </div>
            <div class="report-section">
                <h3><?php echo ucfirst($selected_range); ?> - Incident Reports</h3>
                <?php if (count($incident_rows) > 0): ?>
                    <table id="incidents-table">
                        <thead>
                            <tr>
                                <th>Incident Date</th>
                                <th>School ID</th>
                                <th>Student Name</th>
                                <th>Description</th>
                                <th>Action Taken</th>
                                <th>Reported By</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($incident_rows as $row): ?>
                            <tr>
                                <td>
                                <?php
                                    // Prefer created_at if available and not empty/null, else fall back to incident_date
                                    $dt = isset($row['created_at']) && $row['created_at'] && $row['created_at'] !== '0000-00-00 00:00:00' ? $row['created_at'] : $row['incident_date'];
                                    if ($dt && strlen($dt) > 10) {
                                        // Format as MM/DD/YYYY HH:MM AM/PM
                                        $ts = strtotime($dt);
                                        echo date('m/d/Y h:i A', $ts);
                                    } else {
                                        echo htmlspecialchars($dt);
                                    }
                                ?>
                                </td>
                                <td><?php echo $row['student_id']; ?></td>
                                <td><?php echo htmlspecialchars(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))); ?></td>
                                <td><?php echo htmlspecialchars($row['description']); ?></td>
                                <td><?php echo htmlspecialchars($row['action_taken']); ?></td>
                                <td><?php echo htmlspecialchars($row['reported_by']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>No incident report data for this <?php echo $selected_range; ?>.</p>
                <?php endif; ?>
            </div>
        </div>
        <div id="tab-medicine-requests" class="tab-content" style="display:none;">
            <div class="range-btn-group" style="margin-bottom: 1.5rem; flex-wrap: wrap; align-items: center; gap: 1rem;">
                <button type="button" class="range-btn<?php echo ($selected_range=='today') ? ' active' : ''; ?>" onclick="goRange('today')">Today</button>
                <button type="button" class="range-btn<?php echo ($selected_range=='week') ? ' active' : ''; ?>" onclick="goRange('week')">This Week (Mon–Fri)</button>
                <button type="button" class="range-btn<?php echo ($selected_range=='month') ? ' active' : ''; ?>" onclick="goRange('month')">This Month</button>
                <form method="get" style="display:inline-flex; align-items:center; gap:0.5rem; margin-left: 1rem;">
                    <input type="hidden" name="range" value="custom">
                    <label style="margin-right:4px;">From: <input type="date" name="from_date" value="<?php echo htmlspecialchars($_GET['from_date'] ?? ''); ?>" required></label>
                    <label style="margin-right:4px;">To: <input type="date" name="to_date" value="<?php echo htmlspecialchars($_GET['to_date'] ?? ''); ?>" required></label>
                    <button type="submit" class="range-btn" style="padding: 7px 18px;">Apply</button>
                    <button id="print-report-btn" type="button" class="range-btn" style="background: var(--color1); color: #fff; padding: 7px 18px; font-weight: bold; border-radius: 6px; font-size: 1.1rem; border: none; cursor: pointer;">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                    <?php if (($selected_range ?? '') === 'custom'): ?>
                        <button type="button" class="range-btn" style="padding: 7px 18px; background:#aaa; color:#fff;" onclick="goRange('month')">Reset</button>
                    <?php endif; ?>
                </form>
            </div>
            <div class="report-section">
                <h3>Medicine Requests</h3>
                <?php
                $medreq_sql = "SELECT mr.student_id, s.first_name, s.last_name, m2.medicine_name, mr.quantity, mr.status, mr.requested_at FROM medicine_requests mr JOIN medicines_tbl m2 ON mr.medicine_id = m2.medicine_id LEFT JOIN student_tbl s ON mr.student_id = s.student_id WHERE DATE(mr.requested_at) >= ? AND DATE(mr.requested_at) <= ? ORDER BY mr.request_id DESC";
                $medreq_stmt = $conn->prepare($medreq_sql);
                $medreq_stmt->bind_param('ss', $start_date, $end_date);
                $medreq_stmt->execute();
                $medreq_result = $medreq_stmt->get_result();
                ?>
                <table id="medicine-requests-table" style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Medicine</th>
                            <th>Quantity</th>
                            <th>Status</th>
                            <th>Requested At</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    if ($medreq_result && $medreq_result->num_rows > 0):
                        while ($row = $medreq_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['student_id']; ?></td>
                            <td><?php echo htmlspecialchars(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))); ?></td>
                            <td><?php echo htmlspecialchars($row['medicine_name']); ?></td>
                            <td><?php echo $row['quantity']; ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td><?php echo $row['requested_at']; ?></td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="6">No medicine requests found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <!-- Today tab removed per request -->
    </div>
    <!-- Formal/Professional Print Document Structure -->
    <div class="print-document" style="display: none; font-family: Georgia, 'Times New Roman', Times, serif;">
        <div style="display: flex; align-items: center; justify-content: center; gap: 24px; margin-bottom: 12px;">
            <img src="../system_images/ckcm_logo.png" alt="CKCM Logo" style="height: 80px; width: 80px; object-fit: contain;">
            <div style="text-align: center; width: 100%;">
                <div style="font-size: 1.2rem; font-weight: bold; letter-spacing: 1px; color: #222; margin-bottom: 2px;">Republic of the Philippines</div>
                <div style="font-size: 1.3rem; font-weight: bold; letter-spacing: 1px; color: #222;">CHRIST THE KING COLLEGE DE MARANDING INC.</div>
                <div style="font-size: 1rem; font-weight: normal; color: #222;">Maranding, Lala, Lanao del Norte</div>
                <div class="print-title" style="font-size: 2.1rem; font-weight: bold; color: var(--color1); margin-top: 8px;">Monthly Clinic Report</div>
                <div class="print-subtitle" style="font-size: 1.1rem; color: #444; margin-top: 2px; margin-bottom: 0.5rem;">
                    <?php echo ucfirst($selected_range); ?> Report<br>
                    <span style="font-size: 1rem; color: #666;">
                        <?php echo htmlspecialchars($start_date); ?> to <?php echo htmlspecialchars($end_date); ?>
                    </span>
                </div>
            </div>
        </div>
        <hr style="border: 1px solid #bbb; margin-bottom: 18px;">
       <!-- Medicine Usage Summary -->
<div class="print-summary-section" data-tab="tab-meds" style="display:none">
    <table class="print-info-table" style="width: 100%; margin-bottom: 26px;">
        <tr><th colspan="2">Report Summary</th></tr>
        <tr><td>Total Medicine Usage Entries</td><td><?php echo count($medicine_usage); ?></td></tr>
        <tr><td>Most Used Medicine</td><td><?php if (!empty($medicine_usage)) { arsort($medicine_usage); echo htmlspecialchars(array_key_first($medicine_usage)); } else { echo 'N/A'; } ?></td></tr>
        <tr><td>Report Generated</td><td><?php echo date('F j, Y, g:i a'); ?></td></tr>
    </table>
</div>
<!-- Clinic Visits Summary -->
<div class="print-summary-section" data-tab="tab-visits" style="display:none">
    <table class="print-info-table" style="width: 100%; margin-bottom: 26px;">
        <tr><th colspan="2">Report Summary</th></tr>
        <tr><td>Total Clinic Visits</td><td><?php echo array_sum($visits_data); ?></td></tr>
        <tr><td>Report Generated</td><td><?php echo date('F j, Y, g:i a'); ?></td></tr>
    </table>
</div>
<!-- Incident Reports Summary -->
<div class="print-summary-section" data-tab="tab-incidents" style="display:none">
    <table class="print-info-table" style="width: 100%; margin-bottom: 26px;">
        <tr><th colspan="2">Report Summary</th></tr>
        <tr><td>Total Incident Reports</td><td><?php echo array_sum($incidents_data); ?></td></tr>
        <tr><td>Report Generated</td><td><?php echo date('F j, Y, g:i a'); ?></td></tr>
    </table>
</div>
<!-- Medicine Requests Summary -->
<div class="print-summary-section" data-tab="tab-medicine-requests" style="display:none">
    <table class="print-info-table" style="width: 100%; margin-bottom: 26px;">
        <tr><th colspan="2">Report Summary</th></tr>
        <tr><td>Total Medicine Requests</td><td>
            <?php
                $medreq_stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM medicine_requests WHERE DATE(requested_at) >= ? AND DATE(requested_at) <= ?");
                $medreq_stmt->bind_param('ss', $start_date, $end_date);
                $medreq_stmt->execute();
                $medreq_result = $medreq_stmt->get_result();
                $cnt = $medreq_result->fetch_assoc();
                echo $cnt['cnt'];
            ?>
        </td></tr>
        <tr><td>Report Generated</td><td><?php echo date('F j, Y, g:i a'); ?></td></tr>
    </table>
</div>
        <div class="print-section" style="margin-bottom: 26px;">
            <div class="print-section-title" style="font-weight: bold; font-size: 1.08rem; letter-spacing: 1px; color: var(--color1); margin-bottom: 6px; text-transform: uppercase;">Medicine Usage</div>
            <table class="print-table" style="width:100%; border-collapse: collapse; font-size: 0.97rem;">
                <thead><tr><th>Medicine</th><th>Usage Count</th></tr></thead>
                <tbody>
                <?php foreach ($medicine_usage as $med => $count): ?>
                <tr><td><?php echo htmlspecialchars($med); ?></td><td style="text-align: right;"><?php echo $count; ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="print-section" style="margin-bottom: 26px;">
            <div class="print-section-title" style="font-weight: bold; font-size: 1.08rem; letter-spacing: 1px; color: var(--color1); margin-bottom: 6px; text-transform: uppercase;">Clinic Visits</div>
            <table class="print-table" style="width:100%; border-collapse: collapse; font-size: 0.97rem;">
                <thead><tr><th>Student Name</th><th>Department</th><th>Date/Time</th><th>Chief Complaint</th><th>Treatment</th><th>Medicine/Remedy Taken</th></tr></thead>
                <tbody>
                <?php foreach ($walkin_rows as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['student_department']); ?></td>
                    <td><?php echo date('m/d/Y h:i A', strtotime($row['record_datetime'])); ?></td>
                    <td><?php echo htmlspecialchars($row['chief_complaint']); ?></td>
                    <td><?php echo htmlspecialchars($row['treatment']); ?></td>
                    <td><?php echo htmlspecialchars($row['medicine_taken']); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="print-section" style="margin-bottom: 26px;">
            <div class="print-section-title" style="font-weight: bold; font-size: 1.08rem; letter-spacing: 1px; color: var(--color1); margin-bottom: 6px; text-transform: uppercase;">Incident Reports</div>
            <table class="print-table" style="width:100%; border-collapse: collapse; font-size: 0.97rem;">
                <thead><tr><th>Incident Date</th><th>School ID</th><th>Student Name</th><th>Description</th><th>Action Taken</th><th>Reported By</th></tr></thead>
                <tbody>
                <?php if (count($incident_rows) > 0): ?>
                <?php foreach ($incident_rows as $row): ?>
                <tr>
                    <td><?php $dt = isset($row['created_at']) && $row['created_at'] && $row['created_at'] !== '0000-00-00 00:00:00' ? $row['created_at'] : $row['incident_date']; echo (strlen($dt) > 10) ? date('m/d/Y h:i A', strtotime($dt)) : htmlspecialchars($dt); ?></td>
                    <td><?php echo $row['student_id']; ?></td>
                    <td><?php echo htmlspecialchars(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))); ?></td>
                    <td><?php echo htmlspecialchars($row['description']); ?></td>
                    <td><?php echo htmlspecialchars($row['action_taken']); ?></td>
                    <td><?php echo htmlspecialchars($row['reported_by']); ?></td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="6">No incident report data for this <?php echo $selected_range; ?>.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="print-section" style="margin-bottom: 26px;">
            <div class="print-section-title" style="font-weight: bold; font-size: 1.08rem; letter-spacing: 1px; color: var(--color1); margin-bottom: 6px; text-transform: uppercase;">Medicine Requests</div>
            <table class="print-table" style="width:100%; border-collapse: collapse; font-size: 0.97rem;">
                <thead><tr><th>Student ID</th><th>Student Name</th><th>Medicine</th><th>Quantity</th><th>Status</th><th>Requested At</th></tr></thead>
                <tbody>
                <?php
                $medreq_stmt = $conn->prepare("SELECT mr.student_id, s.first_name, s.last_name, m2.medicine_name, mr.quantity, mr.status, mr.requested_at FROM medicine_requests mr JOIN medicines_tbl m2 ON mr.medicine_id = m2.medicine_id LEFT JOIN student_tbl s ON mr.student_id = s.student_id WHERE DATE(mr.requested_at) >= ? AND DATE(mr.requested_at) <= ? ORDER BY mr.request_id DESC");
                $medreq_stmt->bind_param('ss', $start_date, $end_date);
                $medreq_stmt->execute();
                $medreq_result = $medreq_stmt->get_result();
                if ($medreq_result && $medreq_result->num_rows > 0):
                    while ($row = $medreq_result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['student_id']; ?></td>
                    <td><?php echo htmlspecialchars(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))); ?></td>
                    <td><?php echo htmlspecialchars($row['medicine_name']); ?></td>
                    <td style="text-align: right;"><?php echo $row['quantity']; ?></td>
                    <td><?php echo htmlspecialchars($row['status']); ?></td>
                    <td><?php echo $row['requested_at']; ?></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="6">No medicine requests found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top: 48px; margin-bottom: 18px; display: flex; justify-content: flex-end;">
            <div style="text-align: center;">
                <div style="font-size: 1rem; font-weight: normal;">Prepared and submitted by:</div>
                <div style="height: 18px;"></div>
                <div style="font-size: 1.12rem; font-weight: bold;">Scarlet Marinduque</div>
                <div style="border-top: 1.5px solid #333; width: 240px; margin: 2px auto 2px auto;"></div>
                <div style="font-size: 0.98rem; color: #444;">School Nurse</div>
            </div>
        </div>
    </div>
    <style>
        @media print {
            .print-document { font-family: Georgia, 'Times New Roman', Times, serif !important; font-size: 1rem; }
            .print-title { font-size: 2.1rem !important; }
            .print-section-title { font-size: 1.08rem !important; }
            .print-info-table th, .print-info-table td, .print-table th, .print-table td { border: 1px solid #888 !important; padding: 8px 12px !important; }
            .print-table th { background: #f7f7f7 !important; }
            .print-info-table th { background: #eee !important; }
            .print-section { page-break-inside: avoid; }
        }
    </style>
  <script>
document.addEventListener('click', function(e) {
    if (e.target && e.target.id === 'print-report-btn') {
        // Find which tab is currently active
        let activeTabId = null;
        document.querySelectorAll('.tab-content').forEach(tab => {
            if (tab.style.display === 'block') {
                activeTabId = tab.id;
            }
        });

        // Hide all summary sections first
        document.querySelectorAll('.print-summary-section').forEach(s => s.style.display = 'none');
        // Show only the summary for the active tab
        const summary = document.querySelector('.print-summary-section[data-tab="' + activeTabId + '"]');
        if (summary) summary.style.display = 'block';

        // Show only the main print section for the active tab (existing logic)
        const printSections = document.querySelectorAll('.print-document .print-section');
        printSections.forEach((section, index) => {
            if (activeTabId === 'tab-meds' && index === 0) {
                section.style.display = 'block';
            } else if (activeTabId === 'tab-visits' && index === 1) {
                section.style.display = 'block';
            } else if (activeTabId === 'tab-incidents' && index === 2) {
                section.style.display = 'block';
            } else if (activeTabId === 'tab-medicine-requests' && index === 3) {
                section.style.display = 'block';
            } else {
                section.style.display = 'none';
            }
        });

        // Update the print title based on active tab
        const tabTitles = {
            'tab-meds': 'Medicine Usage',
            'tab-visits': 'Clinic Visits',
            'tab-incidents': 'Incident Reports',
            'tab-medicine-requests': 'Medicine Requests'
        };
        const printTitle = document.querySelector('.print-document .print-title');
        if (printTitle && tabTitles[activeTabId]) {
            printTitle.textContent = tabTitles[activeTabId] + ' Report';
        }

        window.print();

        setTimeout(function() {
            printSections.forEach(section => section.style.display = 'block');
            document.querySelectorAll('.print-summary-section').forEach(s => s.style.display = 'block');
            if (printTitle) printTitle.textContent = 'Monthly Clinic Report';
        }, 100);
    }
});
</script>
    <script>
    function paginateTable(tableId, rowsPerPage) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const tbody = table.querySelector('tbody');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr'));
        let currentPage = 1;
        const totalPages = Math.ceil(rows.length / rowsPerPage);

        function renderPage(page) {
            tbody.innerHTML = '';
            const start = (page - 1) * rowsPerPage;
            const end = start + rowsPerPage;
            rows.slice(start, end).forEach(row => tbody.appendChild(row));
            renderPagination(page);
        }
        function renderPagination(page) {
            let pagDiv = table.nextElementSibling;
            if (!pagDiv || !pagDiv.classList.contains('pagination')) {
                pagDiv = document.createElement('div');
                pagDiv.className = 'pagination';
                table.parentNode.insertBefore(pagDiv, table.nextSibling);
            }
            pagDiv.innerHTML = '';
            const prevBtn = document.createElement('button');
            prevBtn.innerHTML = '&#x25C0;'; // Left arrow
            prevBtn.className = 'prev-btn';
            prevBtn.disabled = page === 1;
            prevBtn.onclick = () => { if (page > 1) renderPage(page - 1); };
            pagDiv.appendChild(prevBtn);
            const nextBtn = document.createElement('button');
            nextBtn.innerHTML = '&#x25B6;'; // Right arrow
            nextBtn.className = 'next-btn';
            nextBtn.disabled = page === totalPages;
            nextBtn.onclick = () => { if (page < totalPages) renderPage(page + 1); };
            pagDiv.appendChild(nextBtn);
        }
        renderPage(currentPage);
    }

    document.addEventListener('DOMContentLoaded', function() {
        paginateTable('clinic-visits-table', 10);
        paginateTable('medicine-requests-table', 10);
        paginateTable('medicine-usage-table', 10);
        paginateTable('incidents-table', 10);
    });
    </script>
    <script>
    function showTab(tabId) {
        // Hide all tab-content
        document.querySelectorAll('.tab-content').forEach(tab => tab.style.display = 'none');
        // Remove active from all tab buttons
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        // Show selected tab
        var tab = document.getElementById(tabId);
        if (tab) tab.style.display = 'block';
        // Add active to the correct tab button
        var tabMap = {
            'tab-meds': 0,
            'tab-visits': 1,
            'tab-incidents': 2,
            'tab-medicine-requests': 3
        };
        var btns = document.querySelectorAll('.tab-btn');
        if (tabMap[tabId] !== undefined && btns[tabMap[tabId]]) {
            btns[tabMap[tabId]].classList.add('active');
        }
    }
    </script>
    <script>
    window.addEventListener('DOMContentLoaded', function () {
        // Always set a cookie with the user's local date for PHP to use
        (function() {
            var todayStr = new Date().toISOString().slice(0,10);
            if (document.cookie.indexOf('user_today=' + todayStr) === -1) {
                document.cookie = 'user_today=' + todayStr + ';path=/;max-age=86400';
            }
        })();
        // Always set reference date to user's local date on initial load (overwrite PHP default)
        var refDateInput = document.getElementById('refDate');
        if (refDateInput) {
            var now = new Date();
            var yyyy = now.getFullYear();
            var mm = String(now.getMonth() + 1).padStart(2, '0');
            var dd = String(now.getDate()).padStart(2, '0');
            var todayStr = yyyy + '-' + mm + '-' + dd;
            refDateInput.value = todayStr;
        }
        // Sync other reference date inputs if present (for other tabs)
        ['refDate2','refDate3','refDate4'].forEach(function(id){
            var el = document.getElementById(id);
            if (el && refDateInput) el.value = refDateInput.value;
        });
        // Restrict custom date range to today or earlier
        var today = new Date();
        var yyyy = today.getFullYear();
        var mm = String(today.getMonth() + 1).padStart(2, '0');
        var dd = String(today.getDate()).padStart(2, '0');
        var todayStr = yyyy + '-' + mm + '-' + dd;
        // Set max for all custom range date inputs
        document.querySelectorAll('input[type="date"]').forEach(function(input) {
            if (input.name === 'from_date' || input.name === 'to_date') {
                input.max = todayStr;
            }
        });
        // On page load, always show the correct tab based on hash (or default to Medicine Usage)
        const hash = window.location.hash;
        if (hash && document.querySelector(hash)) {
            showTab(hash.replace('#', ''));
        } else {
            showTab('tab-meds');
        }
        // Keep the active tab button orange after reload
        if (hash) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            let tabBtnMap = {
                '#tab-meds': 0,
                '#tab-visits': 1,
                '#tab-incidents': 2,
                '#tab-medicine-requests': 3
            };
            let idx = tabBtnMap[hash];
            if (typeof idx !== 'undefined') {
                let btns = document.querySelectorAll('.tab-btn');
                if (btns[idx]) btns[idx].classList.add('active');
            }
        }
    });
    </script>
    <script>
    function goRange(range) {
        let todayStr = new Date().toISOString().slice(0,10); // browser's local date
        const url = new URL(window.location.href);
        url.searchParams.delete('from_date');
        url.searchParams.delete('to_date');
        url.searchParams.set('range', range);
        if (range === 'today' || range === 'week' || range === 'month') {
            url.searchParams.set('ref', todayStr);
        }
        // Preserve active tab in localStorage
        const activeTab = document.querySelector('.tab-btn.active');
        let tabName = 'tab-meds';
        if (activeTab && activeTab.getAttribute('onclick')) {
            const match = activeTab.getAttribute('onclick').match(/showTab\('([^']+)'\)/);
            if (match && match[1]) {
                tabName = match[1];
            }
        }
        // Add hash for current tab
        url.hash = '#' + tabName;
        localStorage.setItem('monthlyReportsActiveTab', tabName);
        window.location.href = url.toString();
    }
    </script>
    <script>
    window.addEventListener('DOMContentLoaded', function () {
        const url = new URL(window.location.href);
        if (url.searchParams.get('range') === 'today') {
            const todayStr = new Date().toISOString().slice(0,10);
            if (url.searchParams.get('ref') !== todayStr) {
                url.searchParams.set('ref', todayStr);
                window.location.replace(url.toString());
            }
        }
    });
    </script>
</div>
</body>
</html>