<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die('Unauthorized access');
}

// Check if this is actually an admin (not a nurse)
$is_nurse = isset($_SESSION['nurse_logged_in']) && $_SESSION['nurse_logged_in'] === true;
if ($is_nurse) {
    die('Unauthorized access');
}

// Get report type
$type = isset($_GET['type']) ? $_GET['type'] : '';

if (empty($type)) {
    die('Report type not specified');
}

// Start output buffering
ob_start();
require '../config/db_connect.php';
ob_end_clean();

// Get report data based on type
$report_title = 'Clinic Visits Report';
$report_period = '';

switch ($type) {
    case 'monthly':
        $report_period = date('F Y');
        $date_condition = "MONTH(record_datetime) = MONTH(CURDATE()) AND YEAR(record_datetime) = YEAR(CURDATE())";
        $incident_condition = "MONTH(incident_date) = MONTH(CURDATE()) AND YEAR(incident_date) = YEAR(CURDATE())";
        break;
        
    case 'annual':
        $report_period = date('Y');
        $date_condition = "YEAR(record_datetime) = YEAR(CURDATE())";
        $incident_condition = "YEAR(incident_date) = YEAR(CURDATE())";
        break;
}

// Get statistics
$total_visits = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE $date_condition"))['count'];
$total_incidents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM incident_report WHERE $incident_condition"))['count'];

// Get top complaints
$complaints_query = "SELECT chief_complaint, COUNT(*) as count FROM record_tbl WHERE $date_condition AND chief_complaint IS NOT NULL AND chief_complaint != '' GROUP BY chief_complaint ORDER BY count DESC LIMIT 5";
$complaints_result = mysqli_query($conn, $complaints_query);
$complaints = [];
while ($row = mysqli_fetch_assoc($complaints_result)) {
    $complaints[] = $row;
}

// Set headers for Word document download
header('Content-Type: application/msword');
header('Content-Disposition: attachment; filename="CKCM_' . ucfirst($type) . '_Report_' . date('Y-m-d') . '.doc"');
header('Pragma: no-cache');
header('Expires: 0');

// Generate professional document content
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
            line-height: 1.6;
            margin: 1in;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
        }
        .header h1 {
            font-size: 11pt;
            margin: 3px 0;
            font-weight: normal;
        }
        .header h2 {
            font-size: 14pt;
            margin: 10px 0;
            font-weight: bold;
            color: #ff7f32;
        }
        .header p {
            font-size: 10pt;
            margin: 2px 0;
            color: #666;
        }
        .section {
            margin: 20px 0;
        }
        .section-title {
            font-size: 12pt;
            font-weight: bold;
            color: #ff7f32;
            margin: 15px 0 10px 0;
            text-transform: uppercase;
        }
        .content {
            margin-left: 20px;
            text-align: justify;
        }
        .stat-line {
            margin: 8px 0;
            padding-left: 20px;
        }
        .signature-block {
            margin-top: 48px;
            margin-bottom: 18px;
            display: flex;
            justify-content: flex-end;
        }
        .signature-content {
            text-align: center;
        }
        .signature-label {
            font-size: 10pt;
            font-weight: normal;
            margin-bottom: 18px;
        }
        .signature-name {
            font-size: 11pt;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .signature-line {
            border-top: 1.5px solid #333;
            width: 240px;
            margin: 2px auto;
        }
        .signature-title {
            font-size: 10pt;
            color: #444;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Republic of the Philippines</h1>
        <h1>CHRIST THE KING COLLEGE DE MARANDING INC.</h1>
        <h1>Maranding, Lala, Lanao del Norte</h1>
        <h2><?php echo $report_title; ?></h2>
        <p><?php echo $report_period; ?></p>
        <p>Generated: <?php echo date('F d, Y h:i A'); ?></p>
    </div>

    <div class="section">
        <div class="section-title">Executive Summary</div>
        <div class="content">
            <p>This report provides a comprehensive overview of clinic activities for <?php echo $report_period; ?>. The data presented herein reflects the health services provided to students of Christ the King College de Maranding Inc. during the specified period.</p>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Report Statistics</div>
        <div class="content">
            <div class="stat-line"><strong>Report Period:</strong> <?php echo $report_period; ?></div>
            <div class="stat-line"><strong>Total Clinic Visits:</strong> <?php echo $total_visits; ?> student<?php echo $total_visits != 1 ? 's' : ''; ?></div>
            <div class="stat-line"><strong>Total Incident Reports:</strong> <?php echo $total_incidents; ?> incident<?php echo $total_incidents != 1 ? 's' : ''; ?></div>
            <div class="stat-line"><strong>Report Generated:</strong> <?php echo date('F d, Y'); ?> at <?php echo date('h:i A'); ?></div>
            <div class="stat-line"><strong>Generated By:</strong> System Administrator</div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Health Trends Analysis</div>
        <div class="content">
            <p>During the period of <?php echo $report_period; ?>, the clinic recorded a total of <?php echo $total_visits; ?> student visits. The following represents the most common health complaints reported by students:</p>
            
            <?php if (count($complaints) > 0): ?>
                <?php foreach ($complaints as $index => $complaint): ?>
                    <div class="stat-line"><?php echo ($index + 1); ?>. <strong><?php echo htmlspecialchars($complaint['chief_complaint']); ?></strong> - <?php echo $complaint['count']; ?> case<?php echo $complaint['count'] != 1 ? 's' : ''; ?></div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="stat-line">No complaint data available for this period.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Observations and Recommendations</div>
        <div class="content">
            <p>Based on the data collected during <?php echo $report_period; ?>, the clinic has successfully provided health services to <?php echo $total_visits; ?> students. <?php if ($total_incidents > 0): ?>Additionally, <?php echo $total_incidents; ?> incident<?php echo $total_incidents != 1 ? 's were' : ' was'; ?> reported and properly documented.<?php endif; ?></p>
            
            <p>The clinic continues to maintain its commitment to providing quality healthcare services to all students. Regular monitoring of health trends helps in identifying potential health concerns and implementing preventive measures.</p>
            
            <?php if (count($complaints) > 0): ?>
                <p>The prevalence of <?php echo strtolower(htmlspecialchars($complaints[0]['chief_complaint'])); ?> cases suggests the need for continued health education and preventive care programs.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Data Integrity Note</div>
        <div class="content">
            <p>This is an automatically generated summary report from the CKCM Clinic Management System. All data presented in this document has been extracted directly from the clinic database and represents accurate records as of the generation date.</p>
            
            <p>For detailed information including individual student records, specific treatments administered, and medicines dispensed, please refer to the CSV export option available in the System Reports module.</p>
        </div>
    </div>

    <div class="signature-block">
        <div class="signature-content">
            <div class="signature-label">Prepared and submitted by:</div>
            <div class="signature-name">Scarlet Marinduque</div>
            <div class="signature-line"></div>
            <div class="signature-title">School Nurse</div>
        </div>
    </div>
</body>
</html>
<?php
exit();
?>
