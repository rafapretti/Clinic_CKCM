<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['student_id'])) {
    die('Student ID not provided');
}

$student_id = $_GET['student_id'];

// Fetch student details
$query = "SELECT student_id, first_name, middle_name, last_name, extension, email, gender, 
                 birthdate, age, birth_place, marital_status, address, religion, additional_info, 
                 department, year_level, profile_picture, eperson1_name, eperson1_phone, eperson1_relationship, 
                 eperson2_name, eperson2_phone, eperson2_relationship, datetime_recorded
          FROM student_tbl 
          WHERE student_id = ?";
$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param('s', $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('Student not found');
}

$student = $result->fetch_assoc();

// Fetch Walk-in Records
$walkin_query = "SELECT record_date, chief_complaint, treatment, medicine_taken
                  FROM record_tbl 
                  WHERE student_id = ?
                  ORDER BY record_date DESC";
$walkin_stmt = $conn->prepare($walkin_query);
$walkin_stmt->bind_param('i', $student_id);
$walkin_stmt->execute();
$walkin_result = $walkin_stmt->get_result();
$walkin_records = $walkin_result->fetch_all(MYSQLI_ASSOC);

// Fetch Incident Reports
$incident_query = "SELECT incident_date, description, action_taken, reported_by, created_at
                   FROM incident_report 
                   WHERE student_id = ?
                   ORDER BY incident_date DESC";
$incident_stmt = $conn->prepare($incident_query);
$incident_stmt->bind_param('i', $student_id);
$incident_stmt->execute();
$incident_result = $incident_stmt->get_result();
$incident_records = $incident_result->fetch_all(MYSQLI_ASSOC);

// Fetch Vital Signs
$vitals_query = "SELECT blood_pressure, temperature, pulse_rate, respiratory_rate, height, weight, datetime_created, vital_status
                 FROM vital_tbl 
                 WHERE student_id = ?
                 ORDER BY datetime_created DESC";
$vitals_stmt = $conn->prepare($vitals_query);
$vitals_stmt->bind_param('i', $student_id);
$vitals_stmt->execute();
$vitals_result = $vitals_stmt->get_result();
$vitals_records = $vitals_result->fetch_all(MYSQLI_ASSOC);

// Fetch Medicine Requests
$medicine_query = "SELECT mr.requested_at, m2.medicine_name, mr.quantity, mr.status
                   FROM medicine_requests mr
                   JOIN medicines_tbl m2 ON mr.medicine_id = m2.medicine_id
                   WHERE mr.student_id = ?
                   ORDER BY mr.requested_at DESC";
$medicine_stmt = $conn->prepare($medicine_query);
$medicine_stmt->bind_param('i', $student_id);
$medicine_stmt->execute();
$medicine_result = $medicine_stmt->get_result();
$medicine_records = $medicine_result->fetch_all(MYSQLI_ASSOC);

function checkEmpty($value) {
    return empty($value) ? 'N/A' : htmlspecialchars($value);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Medical Records - Print</title>
    <style>
        @media screen {
            body { font-family: 'Segoe UI', Arial, Helvetica, sans-serif; padding: 20px; background: #f5f5f5; }
            .print-btn { background: #e67e22; color: #fff; border: none; padding: 10px 20px; font-size: 16px; cursor: pointer; border-radius: 5px; margin-bottom: 20px; }
            .print-btn:hover { background: #d35400; }
        }
        @media print {
            body { margin: 0; padding: 0; }
            .print-btn, .no-print { display: none !important; }
            .page-break { page-break-before: always; }
            @page { 
                margin: 0; 
                size: auto;
            }
        }
        .print-document { 
            background: #fff; 
            padding: 40px; 
            max-width: 900px; 
            margin: 0 auto; 
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
        }
        .print-title { text-align: center; color: #e67e22; font-size: 1.8rem; font-weight: bold; margin-bottom: 5px; }
        .print-subtitle { text-align: center; color: #444; font-size: 1rem; margin-bottom: 20px; }
        .print-section-title { 
            color: #e67e22; 
            font-size: 1.1rem; 
            font-weight: bold; 
            margin-top: 25px; 
            margin-bottom: 12px; 
            padding-bottom: 5px;
            border-bottom: 2px solid #e67e22;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .summary-box {
            border: 2px solid #333;
            padding: 15px;
            margin: 20px 0;
            background: #f9f9f9;
        }
        .summary-title {
            font-weight: bold;
            font-size: 1rem;
            margin-bottom: 10px;
            text-transform: uppercase;
            border-bottom: 1px solid #333;
            padding-bottom: 5px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px solid #ddd;
        }
        .summary-label {
            font-weight: bold;
        }
        .print-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        .print-table th, .print-table td { 
            padding: 10px 8px; 
            border: 1px solid #888; 
            text-align: left;
        }
        .print-table th { 
            background: #f0f0f0; 
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.85rem;
        }
        .print-table tr:nth-child(even) {
            background: #fafafa;
        }
    </style>
</head>
<body>
    <button class="print-btn no-print" onclick="window.print()"><i class="fas fa-print"></i> Print Document</button>
    
    <div class="print-document">
        <!-- Header matching monthly_reports.php -->
        <div style="text-align: center; margin-bottom: 20px;">
            <img src="../system_images/ckcm_logo.png" style="width: 80px; height: 80px; margin-bottom: 10px;">
            <div style="font-size: 1.2rem; font-weight: bold; letter-spacing: 1px; color: #222; margin-bottom: 2px;">Republic of the Philippines</div>
            <div style="font-size: 1.3rem; font-weight: bold; letter-spacing: 1px; color: #222;">CHRIST THE KING COLLEGE DE MARANDING INC.</div>
            <div style="font-size: 1rem; font-weight: normal; color: #222;">Maranding, Lala, Lanao del Norte</div>
            <div class="print-title" style="font-size: 2.1rem; font-weight: bold; color: #e67e22; margin-top: 8px;">Student Health Records</div>
            <div class="print-subtitle" style="font-size: 1.1rem; color: #444; margin-top: 2px; margin-bottom: 1rem;">
                <?php echo $student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name'] . ' ' . $student['extension']; ?><br>
                <span style="font-size: 0.9rem; color: #666;">Student ID: <?php echo $student['student_id']; ?> | <?php echo $student['department']; ?> - <?php echo $student['year_level']; ?></span>
            </div>
        </div>
        
        <!-- Report Summary Box -->
        <div class="summary-box">
            <div class="summary-title">Report Summary</div>
            <div class="summary-row">
                <span class="summary-label">Total Walk-in Visits:</span>
                <span><?php echo count($walkin_records); ?></span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Report Generated:</span>
                <span><?php echo date('F d, Y, g:i A'); ?></span>
            </div>
        </div>
        
        <div class="print-section-title">Walk-in Records</div>
        <?php if (!empty($walkin_records)): ?>
            <table class="print-table">
                <thead>
                    <tr><th>Record Date</th><th>Chief Complaint</th><th>Treatment</th><th>Medicine/Remedy Taken</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($walkin_records as $record): ?>
                        <tr>
                            <td><?php echo date('F d, Y', strtotime($record['record_date'])); ?></td>
                            <td><?php echo checkEmpty($record['chief_complaint']); ?></td>
                            <td><?php echo checkEmpty($record['treatment']); ?></td>
                            <td><?php echo checkEmpty($record['medicine_taken']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No walk-in records available.</p>
        <?php endif; ?>
        
        <div class="print-section-title">Incident Reports</div>
        <?php if (!empty($incident_records)): ?>
            <table class="print-table">
                <thead>
                    <tr><th>Date/Time</th><th>Description</th><th>Action Taken</th><th>Reported By</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($incident_records as $record): ?>
                        <?php $dt = $record['created_at'] ?? $record['incident_date']; ?>
                        <tr>
                            <td><?php echo date('m/d/Y h:i A', strtotime($dt)); ?></td>
                            <td><?php echo checkEmpty($record['description']); ?></td>
                            <td><?php echo checkEmpty($record['action_taken']); ?></td>
                            <td><?php echo checkEmpty($record['reported_by']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No incident reports available.</p>
        <?php endif; ?>
        
        <div class="print-section-title">Vital Signs</div>
        <?php if (!empty($vitals_records)): ?>
            <table class="print-table">
                <thead>
                    <tr><th>Date/Time</th><th>BP</th><th>Temp (°C)</th><th>Pulse</th><th>Resp Rate</th><th>Height (cm)</th><th>Weight (kg)</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($vitals_records as $record): ?>
                        <tr>
                            <td><?php echo date('m/d/Y h:i A', strtotime($record['datetime_created'])); ?></td>
                            <td><?php echo checkEmpty($record['blood_pressure']); ?></td>
                            <td><?php echo checkEmpty($record['temperature']); ?></td>
                            <td><?php echo checkEmpty($record['pulse_rate']); ?></td>
                            <td><?php echo checkEmpty($record['respiratory_rate']); ?></td>
                            <td><?php echo checkEmpty($record['height']); ?></td>
                            <td><?php echo checkEmpty($record['weight']); ?></td>
                            <td><?php echo ($record['vital_status'] === 'new') ? 'New' : 'Old'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No vital signs available.</p>
        <?php endif; ?>
        
        <div class="print-section-title">Medicine Requests</div>
        <?php if (!empty($medicine_records)): ?>
            <table class="print-table">
                <thead>
                    <tr><th>Requested At</th><th>Medicine Name</th><th>Quantity</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($medicine_records as $record): ?>
                        <tr>
                            <td><?php echo date('m/d/Y h:i A', strtotime($record['requested_at'])); ?></td>
                            <td><?php echo checkEmpty($record['medicine_name']); ?></td>
                            <td><?php echo checkEmpty($record['quantity']); ?></td>
                            <td><?php echo ucfirst(checkEmpty($record['status'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No medicine requests available.</p>
        <?php endif; ?>
        
        <!-- School Nurse Signature - positioned on the right -->
        <div style="text-align: right; margin-top: 30px; margin-bottom: 20px; margin-right: 80px;">
            <div style="font-size: 0.9rem; color: #444; margin-bottom: 5px;">Prepared and submitted by:</div>
            <div style="height: 25px;"></div>
            <div style="font-size: 1.05rem; font-weight: bold;">Scarlet Marinduque</div>
            <div style="font-size: 0.9rem; color: #444;">School Nurse</div>
        </div>
    </div><!-- End print-document -->
</body>
</html>