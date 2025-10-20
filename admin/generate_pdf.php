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
$report_title = '';
$report_period = '';
$clinic_visits = [];

switch ($type) {
    case 'monthly':
        $report_title = 'Clinic Visits Report';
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
        $report_title = 'Clinic Visits Report';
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

// Generate HTML for PDF
$html = '
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; }
        .header { text-align: center; margin-bottom: 20px; }
        .header img { width: 60px; height: 60px; }
        .header h3 { margin: 5px 0; font-size: 11px; }
        .header h2 { margin: 5px 0; color: #ff7f32; font-size: 14px; }
        .header p { margin: 2px 0; font-size: 9px; }
        .summary { margin: 15px 0; }
        .summary table { width: 100%; border-collapse: collapse; }
        .summary td { padding: 5px; border: 1px solid #ddd; }
        .summary td:first-child { background: #f5f5f5; font-weight: bold; width: 30%; }
        h4 { background: #ff7f32; color: white; padding: 5px; margin: 15px 0 5px 0; font-size: 11px; }
        table.data { width: 100%; border-collapse: collapse; font-size: 8px; }
        table.data th { background: #f5f5f5; border: 1px solid #ddd; padding: 4px; font-weight: bold; text-align: left; }
        table.data td { border: 1px solid #ddd; padding: 4px; }
        .footer { text-align: center; margin-top: 20px; font-size: 8px; color: #666; }
    </style>
</head>
<body>
    <div class="header">
        <h3>Republic of the Philippines</h3>
        <h3>CHRIST THE KING COLLEGE DE MARANDING INC.</h3>
        <h3>Maranding, Lala, Lanao del Norte</h3>
        <h2>' . $report_title . '</h2>
        <p>' . $report_period . '</p>
        <p>Generated: ' . date('F d, Y h:i A') . '</p>
    </div>
    
    <div class="summary">
        <table>
            <tr>
                <td>Total Clinic Visits</td>
                <td>' . count($clinic_visits) . '</td>
            </tr>
            <tr>
                <td>Report Generated</td>
                <td>' . date('F d, Y - h:i A') . '</td>
            </tr>
        </table>
    </div>
    
    <h4>CLINIC VISITS</h4>
    <table class="data">
        <thead>
            <tr>
                <th>STUDENT NAME</th>
                <th>DEPARTMENT</th>
                <th>DATE/TIME</th>
                <th>CHIEF COMPLAINT</th>
                <th>TREATMENT</th>
                <th>MEDICINE/REMEDY TAKEN</th>
            </tr>
        </thead>
        <tbody>';

foreach ($clinic_visits as $visit) {
    $html .= '<tr>
                <td>' . htmlspecialchars($visit['student_name']) . '</td>
                <td>' . htmlspecialchars($visit['student_department']) . '</td>
                <td>' . date('m/d/Y h:i A', strtotime($visit['record_datetime'])) . '</td>
                <td>' . htmlspecialchars($visit['chief_complaint']) . '</td>
                <td>' . htmlspecialchars($visit['treatment']) . '</td>
                <td>' . htmlspecialchars($visit['medicine_taken']) . '</td>
              </tr>';
}

$html .= '
        </tbody>
    </table>
    
    <div class="footer">
        <p>This is an auto-generated report.</p>
        <p>Printed from CKCM Clinic</p>
        <p>Page 1 of 1</p>
    </div>
</body>
</html>';

// Use DomPDF or similar library to convert HTML to PDF
// For now, we'll use a simple HTML to PDF conversion

// Set headers for PDF download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="CKCM_' . $type . '_Report_' . date('Y-m-d') . '.pdf"');
header('Pragma: no-cache');
header('Expires: 0');

// Simple PDF generation using basic PDF structure with embedded HTML-like content
$pdf_content = "%PDF-1.4
1 0 obj
<<
/Type /Catalog
/Pages 2 0 R
>>
endobj
2 0 obj
<<
/Type /Pages
/Kids [3 0 R]
/Count 1
>>
endobj
3 0 obj
<<
/Type /Page
/Parent 2 0 R
/Resources <<
/Font <<
/F1 <<
/Type /Font
/Subtype /Type1
/BaseFont /Helvetica
>>
>>
>>
/MediaBox [0 0 612 792]
/Contents 4 0 R
>>
endobj
4 0 obj
<<
/Length 800
>>
stream
BT
/F1 20 Tf
50 750 Td
(CKCM Clinic - System Report) Tj
ET
BT
/F1 10 Tf
50 720 Td
(Report Type: {$report_title}) Tj
ET
BT
/F1 10 Tf
50 705 Td
(Generated: {$generated_date}) Tj
ET
BT
/F1 9 Tf
50 680 Td
(This is a system-generated report from CKCM Clinic Management System.) Tj
ET
BT
/F1 9 Tf
50 665 Td
(For detailed data export, please use the CSV export option.) Tj
ET
BT
/F1 9 Tf
50 650 Td
(Full PDF report generation with charts and tables is in development.) Tj
ET
BT
/F1 12 Tf
50 615 Td
(Report Summary:) Tj
ET
BT
/F1 10 Tf
50 590 Td
(Month: {$report_data['period']}) Tj
ET
BT
/F1 10 Tf
50 570 Td
(Total Clinic Visits: {$report_data['visits']}) Tj
ET
BT
/F1 10 Tf
50 550 Td
(Total Incidents: {$report_data['incidents']}) Tj
ET
endstream
endobj
xref
0 5
0000000000 65535 f 
0000000009 00000 n 
0000000058 00000 n 
0000000115 00000 n 
0000000317 00000 n 
trailer
<<
/Size 5
/Root 1 0 R
>>
startxref
870
%%EOF";

echo $pdf_content;
exit();
?>
