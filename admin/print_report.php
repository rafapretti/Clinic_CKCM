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
$clinic_visits = [];

switch ($type) {
    case 'monthly':
        $report_period = date('F Y');
        
        // Get clinic visits for current month
        $query = "SELECT r.record_id, r.student_name, r.student_department, r.record_datetime, 
                  r.chief_complaint, r.treatment, r.medicine_taken
                  FROM record_tbl r 
                  WHERE MONTH(r.record_datetime) = MONTH(CURDATE()) 
                  AND YEAR(r.record_datetime) = YEAR(CURDATE())
                  ORDER BY r.record_datetime DESC";
        $result = mysqli_query($conn, $query);
        while ($row = mysqli_fetch_assoc($result)) {
            $clinic_visits[] = $row;
        }
        break;
        
    case 'annual':
        $report_period = date('Y');
        
        // Get clinic visits for current year
        $query = "SELECT r.record_id, r.student_name, r.student_department, r.record_datetime, 
                  r.chief_complaint, r.treatment, r.medicine_taken
                  FROM record_tbl r 
                  WHERE YEAR(r.record_datetime) = YEAR(CURDATE())
                  ORDER BY r.record_datetime DESC";
        $result = mysqli_query($conn, $query);
        while ($row = mysqli_fetch_assoc($result)) {
            $clinic_visits[] = $row;
        }
        break;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>CKCM Clinic - <?php echo ucfirst($type); ?> Report</title>
    <style>
        @media print {
            .no-print { display: none; }
            body { margin: 0; }
        }
        body { 
            font-family: Arial, sans-serif; 
            font-size: 10px; 
            margin: 20px;
            background: white;
        }
        .header { 
            text-align: center; 
            margin-bottom: 20px; 
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header img { 
            width: 60px; 
            height: 60px; 
            margin-bottom: 10px;
        }
        .header h3 { 
            margin: 3px 0; 
            font-size: 11px; 
            font-weight: normal;
        }
        .header h2 { 
            margin: 8px 0; 
            color: #ff7f32; 
            font-size: 16px; 
        }
        .header p { 
            margin: 2px 0; 
            font-size: 9px; 
            color: #666;
        }
        .summary { 
            margin: 15px 0; 
        }
        .summary table { 
            width: 100%; 
            border-collapse: collapse; 
        }
        .summary td { 
            padding: 6px; 
            border: 1px solid #ddd; 
        }
        .summary td:first-child { 
            background: #f5f5f5; 
            font-weight: bold; 
            width: 30%; 
        }
        h4 { 
            background: #ff7f32; 
            color: white; 
            padding: 6px 10px; 
            margin: 15px 0 5px 0; 
            font-size: 11px; 
        }
        table.data { 
            width: 100%; 
            border-collapse: collapse; 
            font-size: 8px; 
            margin-bottom: 20px;
        }
        table.data th { 
            background: #f5f5f5; 
            border: 1px solid #ddd; 
            padding: 5px; 
            font-weight: bold; 
            text-align: left; 
        }
        table.data td { 
            border: 1px solid #ddd; 
            padding: 5px; 
            vertical-align: top;
        }
        .footer { 
            text-align: center; 
            margin-top: 30px; 
            font-size: 8px; 
            color: #666; 
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #ff7f32;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .print-btn:hover {
            background: #e66d28;
        }
    </style>
</head>
<body>
    <button class="print-btn no-print" onclick="window.print()">
        <i class="fa-solid fa-print"></i> Print / Save as PDF
    </button>

    <div class="header">
        <img src="../system_images/ckcm_logo.png" alt="CKCM Logo">
        <h3>Republic of the Philippines</h3>
        <h3>CHRIST THE KING COLLEGE DE MARANDING INC.</h3>
        <h3>Maranding, Lala, Lanao del Norte</h3>
        <h2><?php echo $report_title; ?></h2>
        <p><?php echo $report_period; ?></p>
        <p>Generated: <?php echo date('F d, Y h:i A'); ?></p>
    </div>
    
    <div class="summary">
        <table>
            <tr>
                <td>Total Clinic Visits</td>
                <td><?php echo count($clinic_visits); ?></td>
            </tr>
            <tr>
                <td>Report Generated</td>
                <td><?php echo date('F d, Y - h:i A'); ?></td>
            </tr>
        </table>
    </div>
    
    <?php
    // Get additional statistics
    $total_incidents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM incident_report WHERE " . ($type == 'monthly' ? "MONTH(incident_date) = MONTH(CURDATE()) AND YEAR(incident_date) = YEAR(CURDATE())" : "YEAR(incident_date) = YEAR(CURDATE())")))['count'];
    
    // Get most common complaints
    $complaints_query = "SELECT chief_complaint, COUNT(*) as count FROM record_tbl WHERE " . ($type == 'monthly' ? "MONTH(record_datetime) = MONTH(CURDATE()) AND YEAR(record_datetime) = YEAR(CURDATE())" : "YEAR(record_datetime) = YEAR(CURDATE())") . " AND chief_complaint IS NOT NULL AND chief_complaint != '' GROUP BY chief_complaint ORDER BY count DESC LIMIT 5";
    $complaints_result = mysqli_query($conn, $complaints_query);
    ?>
    
    <h4>DETAILED STATISTICS</h4>
    <table class="data">
        <tr>
            <td style="background: #f5f5f5; font-weight: bold; width: 40%;">Total Clinic Visits</td>
            <td><?php echo count($clinic_visits); ?></td>
        </tr>
        <tr>
            <td style="background: #f5f5f5; font-weight: bold;">Total Incident Reports</td>
            <td><?php echo $total_incidents; ?></td>
        </tr>
        <tr>
            <td style="background: #f5f5f5; font-weight: bold;">Report Period</td>
            <td><?php echo $report_period; ?></td>
        </tr>
        <tr>
            <td style="background: #f5f5f5; font-weight: bold;">Generated By</td>
            <td>System Administrator</td>
        </tr>
    </table>
    
    <h4>TOP 5 COMMON COMPLAINTS</h4>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 70%;">COMPLAINT</th>
                <th style="text-align: center;">COUNT</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($complaints_result) > 0): ?>
                <?php while ($complaint = mysqli_fetch_assoc($complaints_result)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($complaint['chief_complaint']); ?></td>
                        <td style="text-align: center; font-weight: bold;"><?php echo $complaint['count']; ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="2" style="text-align: center; padding: 15px; color: #666;">No data available for this period.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <div style="margin-top: 20px; padding: 15px; background: #f9f9f9; border-left: 4px solid #ff7f32; border-radius: 5px;">
        <p style="margin: 0; font-size: 9px; line-height: 1.6;">
            <strong>Note:</strong> This is a summary report. For detailed clinic visit records with student names, 
            treatments, and medicines, please use the CSV export option from the System Reports page.
        </p>
    </div>
    
    <div class="footer">
        <p>This is an auto-generated report.</p>
        <p>Printed from CKCM Clinic</p>
        <p>Page 1 of 1</p>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>
