<?php
/**
 * CKCM Clinic - Print Format Usage Example
 * This file demonstrates how to use the print_format.php template
 */

require '../config/db_connect.php';
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Example: Fetch some data
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Fetch clinic visits
$visits_query = "SELECT * FROM record_tbl WHERE DATE(record_datetime) BETWEEN ? AND ? ORDER BY record_datetime DESC";
$stmt = $conn->prepare($visits_query);
$stmt->bind_param('ss', $start_date, $end_date);
$stmt->execute();
$visits_result = $stmt->get_result();
$visits = $visits_result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Format Example | CKCM Clinic</title>
    <link rel="stylesheet" href="../css/main.css">
</head>
<body>
    <?php include 'side_nav.php'; ?>
    
    <div class="main-content">
        <?php include 'header.php'; ?>
        
        <h2>Print Format Example</h2>
        
        <div style="margin: 20px 0;">
            <button onclick="generateAndPrint()" class="btn btn-primary">
                <i class="fas fa-print"></i> Print Report
            </button>
            <button onclick="generateAndPreview()" class="btn btn-secondary">
                <i class="fas fa-eye"></i> Preview
            </button>
        </div>
        
        <!-- Your page content here -->
        <div class="report-section">
            <h3>Clinic Visits Report</h3>
            <table>
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Date/Time</th>
                        <th>Chief Complaint</th>
                        <th>Treatment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($visits as $visit): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($visit['student_name']); ?></td>
                        <td><?php echo date('m/d/Y h:i A', strtotime($visit['record_datetime'])); ?></td>
                        <td><?php echo htmlspecialchars($visit['chief_complaint']); ?></td>
                        <td><?php echo htmlspecialchars($visit['treatment']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Include the print format template -->
    <?php include 'print_format.php'; ?>
    
    <script>
        // Generate and print the document
        function generateAndPrint() {
            // Prepare the data
            const config = {
                title: 'Clinic Visits Report',
                subtitle: 'Date Range: <?php echo $start_date; ?> to <?php echo $end_date; ?><br><span style="font-size: 1rem; color: #666;">Generated on <?php echo date('F j, Y, g:i a'); ?></span>',
                summary: {
                    'Total Visits': '<?php echo count($visits); ?>',
                    'Date Range': '<?php echo $start_date; ?> to <?php echo $end_date; ?>',
                    'Report Generated': '<?php echo date('F j, Y, g:i a'); ?>'
                },
                content: generateTableContent(),
                signature: {
                    name: 'Scarlet Marinduque',
                    title: 'School Nurse'
                },
                footer: 'CKCM Clinic Management System - Confidential Document'
            };
            
            // Initialize the print document
            initPrintDocument(config);
            
            // Print
            printDocument();
        }
        
        // Generate and preview the document
        function generateAndPreview() {
            const config = {
                title: 'Clinic Visits Report',
                subtitle: 'Date Range: <?php echo $start_date; ?> to <?php echo $end_date; ?>',
                summary: {
                    'Total Visits': '<?php echo count($visits); ?>',
                    'Report Generated': '<?php echo date('F j, Y, g:i a'); ?>'
                },
                content: generateTableContent(),
                signature: {
                    name: 'Scarlet Marinduque',
                    title: 'School Nurse'
                }
            };
            
            initPrintDocument(config);
            previewPrintDocument();
        }
        
        // Generate the table content
        function generateTableContent() {
            const headers = ['Student Name', 'Date/Time', 'Chief Complaint', 'Treatment', 'Medicine/Remedy Taken'];
            const rows = [
                <?php foreach ($visits as $visit): ?>
                [
                    '<?php echo htmlspecialchars($visit['student_name']); ?>',
                    '<?php echo date('m/d/Y h:i A', strtotime($visit['record_datetime'])); ?>',
                    '<?php echo htmlspecialchars($visit['chief_complaint']); ?>',
                    '<?php echo htmlspecialchars($visit['treatment']); ?>',
                    '<?php echo htmlspecialchars($visit['medicine_taken'] ?? 'N/A'); ?>'
                ],
                <?php endforeach; ?>
            ];
            
            return generatePrintTable(headers, rows, 'Clinic Visits Details');
        }
    </script>
</body>
</html>
