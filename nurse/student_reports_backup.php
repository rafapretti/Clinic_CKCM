<?php
// VERSION: 2.0 - Fixed to show all students by default
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require '../config/db_connect.php';
session_start();

// Check if admin is logged in, else redirect to login page
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// NO PAGINATION - Show all students
$per_page = 1000;
$current_page = 1;
$offset = 0;

// Get filter parameters
// Force all students to display by default (like localhost)
$search_filter = isset($_GET['search']) ? $_GET['search'] : '';
$department_filter = isset($_GET['department']) ? $_GET['department'] : '';
$year_filter = isset($_GET['year_level']) ? $_GET['year_level'] : '';

// SIMPLIFIED - Show all students, no complex filtering
$whereClause = "1=1";
$params = [];
$types = '';

if (!empty($search_filter)) {
    $whereClause = "CONCAT(first_name, ' ', middle_name, ' ', last_name) LIKE ?";
    $params = ['%' . $search_filter . '%'];
    $types = 's';
}

// Fetch department and year level options
$departments = $conn->query("SELECT DISTINCT `department` FROM `student_tbl` ORDER BY `department`");
$year_levels = $conn->query("SELECT DISTINCT `year_level` FROM `student_tbl` ORDER BY `year_level`");

// Count total students for pagination
$countQuery = "SELECT COUNT(*) as total FROM `student_tbl` WHERE $whereClause";
$countStmt = $conn->prepare($countQuery);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$countResult = $countStmt->get_result();
$totalStudents = $countResult->fetch_assoc()['total'];
$totalPages = ceil($totalStudents / $per_page);

// Fetch ALL students - NO LIMIT
$studentQuery = "SELECT student_id, first_name, middle_name, last_name, extension, department, year_level, profile_picture, datetime_recorded 
                 FROM student_tbl 
                 WHERE $whereClause
                 ORDER BY last_name, first_name";

$stmt = $conn->prepare($studentQuery);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$studentsResult = $stmt->get_result();

// Helper function to fetch ALL student records by type (for print)
function fetchAllStudentRecords($conn, $student_id, $type) {
    if ($type === 'walkin') {
        $sql = "SELECT record_date, chief_complaint, treatment, medicine_taken FROM record_tbl WHERE student_id = ? ORDER BY record_date DESC";
    } elseif ($type === 'incident') {
        $sql = "SELECT incident_date, description, action_taken, reported_by, created_at FROM incident_report WHERE student_id = ? ORDER BY incident_date DESC";
    } elseif ($type === 'vitals') {
        $sql = "SELECT blood_pressure, temperature, pulse_rate, respiratory_rate, height, weight, datetime_created, vital_status FROM vital_tbl WHERE student_id = ? ORDER BY datetime_created DESC";
    } elseif ($type === 'medicine') {
        $sql = "SELECT mr.requested_at, m2.medicine_name, mr.quantity, mr.status FROM medicine_requests mr JOIN medicines_tbl m2 ON mr.medicine_id = m2.medicine_id WHERE mr.student_id = ? ORDER BY mr.requested_at DESC";
    } else {
        return [];
    }
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Helper function to fetch student records by type with pagination (for web view)
function fetchStudentRecords($conn, $student_id, $type, $page = 1, $per_page = 5) {
    $offset = ($page - 1) * $per_page;
    if ($type === 'walkin') {
        $sql = "SELECT record_date, chief_complaint, treatment, medicine_taken FROM record_tbl WHERE student_id = ? ORDER BY record_date DESC LIMIT ?, ?";
    } elseif ($type === 'incident') {
        $sql = "SELECT incident_date, description, action_taken, reported_by, created_at FROM incident_report WHERE student_id = ? ORDER BY incident_date DESC LIMIT ?, ?";
    } elseif ($type === 'vitals') {
        $sql = "SELECT blood_pressure, temperature, pulse_rate, respiratory_rate, height, weight, datetime_created, vital_status FROM vital_tbl WHERE student_id = ? ORDER BY datetime_created DESC LIMIT ?, ?";
    } elseif ($type === 'medicine') {
        $sql = "SELECT mr.requested_at, m2.medicine_name, mr.quantity, mr.status FROM medicine_requests mr JOIN medicines_tbl m2 ON mr.medicine_id = m2.medicine_id WHERE mr.student_id = ? ORDER BY mr.requested_at DESC LIMIT ?, ?";
    } else {
        return [];
    }
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iii', $student_id, $offset, $per_page);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Helper function to count total records by type
function countStudentRecords($conn, $student_id, $type) {
    if ($type === 'walkin') {
        $sql = "SELECT COUNT(*) as total FROM record_tbl WHERE student_id = ?";
    } elseif ($type === 'incident') {
        $sql = "SELECT COUNT(*) as total FROM incident_report WHERE student_id = ?";
    } elseif ($type === 'vitals') {
        $sql = "SELECT COUNT(*) as total FROM vital_tbl WHERE student_id = ?";
    } elseif ($type === 'medicine') {
        $sql = "SELECT COUNT(*) as total FROM medicine_requests WHERE student_id = ?";
    } else {
        return 0;
    }
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['total'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Clinic Admin | Reports CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../fontawesome/css/all.min.css">
</head>

<body>
    <?php include 'side_nav.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <?php include 'header.php'; ?>
        <div class="content">

            <!-- Search Only -->
            <div class="filter-container">
                <input type="text" id="search-bar" placeholder="Search by student name..." value="<?php echo htmlspecialchars($search_filter); ?>" />
            </div>

            <!-- Total Count -->
            <div style="background: var(--color4); padding: 10px; border-radius: 4px; margin-bottom: 15px; font-weight: 600;">
                Total Students: <?php echo $studentsResult->num_rows; ?>
            </div>

            <div class="report-container" id="report-container">
                <?php if ($studentsResult->num_rows > 0): ?>
                    <?php while ($student = $studentsResult->fetch_assoc()): ?>
                        <div class="student-card" data-student-name="<?php echo strtolower($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name'] . ' ' . $student['extension']); ?>">
                            <div class="student-header" onclick="toggleRecords('<?php echo $student['student_id']; ?>')">
                                <div class="student-info">
                                    <h3><?php echo $student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name'] . ' ' . $student['extension']; ?></h3>
                                    <p>Department: <?php echo $student['department']; ?> | Year: <?php echo $student['year_level']; ?></p>
                                    <p>Recorded On: <?php echo date('F d, Y', strtotime($student['datetime_recorded'])); ?></p>
                                </div>
                                <button type="button" class="pdf-btn print-student-btn" data-student-id="<?php echo $student['student_id']; ?>">
                                    <i class="fa-solid fa-file-pdf"></i> Print PDF
                                </button>
                                <span class="arrow">&#9660;</span>
                            </div>

                            <div id="records-<?php echo $student['student_id']; ?>" class="records-container">
                                <hr>
                                <br>
                                <!-- Tabbed Interface for All Record Types -->
                                <div class="student-tabs" id="tabs-<?php echo $student['student_id']; ?>">
                                    <div class="tab-buttons">
                                        <button type="button" class="tab-btn active" onclick="showTab('<?php echo $student['student_id']; ?>', 'walkin')">Walk-in Records</button>
                                        <button type="button" class="tab-btn" onclick="showTab('<?php echo $student['student_id']; ?>', 'incident')">Incident Reports</button>
                                        <button type="button" class="tab-btn" onclick="showTab('<?php echo $student['student_id']; ?>', 'vitals')">Vital Signs</button>
                                        <button type="button" class="tab-btn" onclick="showTab('<?php echo $student['student_id']; ?>', 'medicine')">Medicine Requests</button>
                                    </div>
                                    
                                    <!-- Walk-in Records Tab -->
                                    <div class="tab-content" id="tab-walkin-<?php echo $student['student_id']; ?>" style="display:block;">
                                        <?php
                                        $walkin_records = fetchStudentRecords($conn, $student['student_id'], 'walkin', 1, 5);
                                        $walkin_total = countStudentRecords($conn, $student['student_id'], 'walkin');
                                        ?>
                                        <?php if (!empty($walkin_records)): ?>
                                            <table>
                                                <thead>
                                                    <tr>
                                                        <th>Record Date</th>
                                                        <th>Chief Complaint</th>
                                                        <th>Treatment</th>
                                                        <th>Medicine/Remedy Taken</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($walkin_records as $record): ?>
                                                        <tr>
                                                            <td><?php echo date('F d, Y', strtotime($record['record_date'])); ?></td>
                                                            <td><?php echo htmlspecialchars($record['chief_complaint']); ?></td>
                                                            <td><?php echo htmlspecialchars($record['treatment']); ?></td>
                                                            <td><?php echo htmlspecialchars($record['medicine_taken']); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                            <p style="margin-top:10px; color:var(--text-color2);">Showing <?php echo count($walkin_records); ?> of <?php echo $walkin_total; ?> records</p>
                                        <?php else: ?>
                                            <p>No walk-in records available for this student.</p>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Incident Reports Tab -->
                                    <div class="tab-content" id="tab-incident-<?php echo $student['student_id']; ?>" style="display:none;">
                                        <?php
                                        $incident_records = fetchStudentRecords($conn, $student['student_id'], 'incident', 1, 5);
                                        $incident_total = countStudentRecords($conn, $student['student_id'], 'incident');
                                        ?>
                                        <?php if (!empty($incident_records)): ?>
                                            <table>
                                                <thead>
                                                    <tr>
                                                        <th>Date/Time</th>
                                                        <th>Description</th>
                                                        <th>Action Taken</th>
                                                        <th>Reported By</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($incident_records as $record): ?>
                                                        <tr>
                                                            <td><?php echo date('m/d/Y h:i A', strtotime($record['created_at'] ?? $record['incident_date'])); ?></td>
                                                            <td><?php echo htmlspecialchars($record['description']); ?></td>
                                                            <td><?php echo htmlspecialchars($record['action_taken']); ?></td>
                                                            <td><?php echo htmlspecialchars($record['reported_by']); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                            <p style="margin-top:10px; color:var(--text-color2);">Showing <?php echo count($incident_records); ?> of <?php echo $incident_total; ?> records</p>
                                        <?php else: ?>
                                            <p>No incident reports available for this student.</p>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Vital Signs Tab -->
                                    <div class="tab-content" id="tab-vitals-<?php echo $student['student_id']; ?>" style="display:none;">
                                        <?php
                                        $vitals_records = fetchStudentRecords($conn, $student['student_id'], 'vitals', 1, 5);
                                        $vitals_total = countStudentRecords($conn, $student['student_id'], 'vitals');
                                        ?>
                                        <?php if (!empty($vitals_records)): ?>
                                            <table>
                                                <thead>
                                                    <tr>
                                                        <th>Date/Time</th>
                                                        <th>Blood Pressure</th>
                                                        <th>Temperature (°C)</th>
                                                        <th>Pulse Rate</th>
                                                        <th>Respiratory Rate</th>
                                                        <th>Height (cm)</th>
                                                        <th>Weight (kg)</th>
                                                        <th>Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($vitals_records as $record): ?>
                                                        <tr>
                                                            <td><?php echo date('m/d/Y h:i A', strtotime($record['datetime_created'])); ?></td>
                                                            <td><?php echo htmlspecialchars($record['blood_pressure']); ?></td>
                                                            <td><?php echo htmlspecialchars($record['temperature']); ?></td>
                                                            <td><?php echo htmlspecialchars($record['pulse_rate']); ?></td>
                                                            <td><?php echo htmlspecialchars($record['respiratory_rate']); ?></td>
                                                            <td><?php echo htmlspecialchars($record['height']); ?></td>
                                                            <td><?php echo htmlspecialchars($record['weight']); ?></td>
                                                            <td><?php echo ($record['vital_status'] === 'new') ? '<span style="color:#28a745;">New</span>' : '<span style="color:#dc3545;">Old</span>'; ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                            <p style="margin-top:10px; color:var(--text-color2);">Showing <?php echo count($vitals_records); ?> of <?php echo $vitals_total; ?> records</p>
                                        <?php else: ?>
                                            <p>No vital signs available for this student.</p>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Medicine Requests Tab -->
                                    <div class="tab-content" id="tab-medicine-<?php echo $student['student_id']; ?>" style="display:none;">
                                        <?php
                                        $medicine_records = fetchStudentRecords($conn, $student['student_id'], 'medicine', 1, 5);
                                        $medicine_total = countStudentRecords($conn, $student['student_id'], 'medicine');
                                        ?>
                                        <?php if (!empty($medicine_records)): ?>
                                            <table>
                                                <thead>
                                                    <tr>
                                                        <th>Requested At</th>
                                                        <th>Medicine Name</th>
                                                        <th>Quantity</th>
                                                        <th>Status</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($medicine_records as $record): ?>
                                                        <tr>
                                                            <td><?php echo date('m/d/Y h:i A', strtotime($record['requested_at'])); ?></td>
                                                            <td><?php echo htmlspecialchars($record['medicine_name']); ?></td>
                                                            <td><?php echo htmlspecialchars($record['quantity']); ?></td>
                                                            <td><?php echo htmlspecialchars(ucfirst($record['status'])); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                            <p style="margin-top:10px; color:var(--text-color2);">Showing <?php echo count($medicine_records); ?> of <?php echo $medicine_total; ?> records</p>
                                        <?php else: ?>
                                            <p>No medicine requests available for this student.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Print Document Structure (Hidden on Screen) - PRELOADED WITH ALL RECORDS -->
                                <div class="print-document" id="print-doc-<?php echo $student['student_id']; ?>" style="display:none;">
                                    <div style="text-align: center; margin-bottom: 10px;">
                                        <img src="../system_images/ckcm_logo.png" style="width: 80px; height: 80px; margin-bottom: 10px;">
                                    </div>
                                    
                                    <div style="text-align: center; margin-bottom: 5px; font-size: 11px; color: #666;">
                                        Republic of the Philippines
                                    </div>
                                    <div class="print-title">CHRIST THE KING COLLEGE DE MARANDING INC.</div>
                                    <div style="text-align: center; margin-bottom: 15px; font-size: 13px; color: #e67e22; font-weight: bold;">
                                        Clinic Health Report
                                    </div>
                                    
                                    <?php if (!empty($student['profile_picture'])): ?>
                                        <div style="text-align:center; margin:15px 0;">
                                            <img src="../student_pic/<?php echo $student['profile_picture']; ?>" style="width:80px; height:80px; border-radius:50%; object-fit:cover; border:3px solid #e67e22;">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="print-section-title">Student Information</div>
                                    <table class="print-info-table">
                                        <tr><td>Name</td><td><?php echo $student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name'] . ' ' . $student['extension']; ?></td></tr>
                                        <tr><td>Student ID</td><td><?php echo $student['student_id']; ?></td></tr>
                                        <tr><td>Department</td><td><?php echo $student['department']; ?></td></tr>
                                        <tr><td>Year Level</td><td><?php echo $student['year_level']; ?></td></tr>
                                    </table>
                                    
                                    <!-- Walk-in Records - ALL RECORDS -->
                                    <div class="print-section-title">Walk-in Records</div>
                                    <?php
                                    $all_walkin = fetchAllStudentRecords($conn, $student['student_id'], 'walkin');
                                    if (!empty($all_walkin)): ?>
                                        <table class="print-table">
                                            <thead>
                                                <tr><th>Record Date</th><th>Chief Complaint</th><th>Treatment</th><th>Medicine/Remedy Taken</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($all_walkin as $record): ?>
                                                    <tr>
                                                        <td><?php echo date('F d, Y', strtotime($record['record_date'])); ?></td>
                                                        <td><?php echo htmlspecialchars($record['chief_complaint']); ?></td>
                                                        <td><?php echo htmlspecialchars($record['treatment']); ?></td>
                                                        <td><?php echo htmlspecialchars($record['medicine_taken']); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php else: ?>
                                        <p>No walk-in records available.</p>
                                    <?php endif; ?>
                                    
                                    <!-- Incident Reports - ALL RECORDS -->
                                    <div class="print-section-title">Incident Reports</div>
                                    <?php
                                    $all_incident = fetchAllStudentRecords($conn, $student['student_id'], 'incident');
                                    if (!empty($all_incident)): ?>
                                        <table class="print-table">
                                            <thead>
                                                <tr><th>Date/Time</th><th>Description</th><th>Action Taken</th><th>Reported By</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($all_incident as $record): ?>
                                                    <tr>
                                                        <td><?php echo date('m/d/Y h:i A', strtotime($record['created_at'] ?? $record['incident_date'])); ?></td>
                                                        <td><?php echo htmlspecialchars($record['description']); ?></td>
                                                        <td><?php echo htmlspecialchars($record['action_taken']); ?></td>
                                                        <td><?php echo htmlspecialchars($record['reported_by']); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php else: ?>
                                        <p>No incident reports available.</p>
                                    <?php endif; ?>
                                    
                                    <!-- Vital Signs - ALL RECORDS -->
                                    <div class="print-section-title">Vital Signs</div>
                                    <?php
                                    $all_vitals = fetchAllStudentRecords($conn, $student['student_id'], 'vitals');
                                    if (!empty($all_vitals)): ?>
                                        <table class="print-table">
                                            <thead>
                                                <tr><th>Date/Time</th><th>BP</th><th>Temp</th><th>Pulse</th><th>Resp Rate</th><th>Height</th><th>Weight</th><th>Status</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($all_vitals as $record): ?>
                                                    <tr>
                                                        <td><?php echo date('m/d/Y h:i A', strtotime($record['datetime_created'])); ?></td>
                                                        <td><?php echo htmlspecialchars($record['blood_pressure']); ?></td>
                                                        <td><?php echo htmlspecialchars($record['temperature']); ?></td>
                                                        <td><?php echo htmlspecialchars($record['pulse_rate']); ?></td>
                                                        <td><?php echo htmlspecialchars($record['respiratory_rate']); ?></td>
                                                        <td><?php echo htmlspecialchars($record['height']); ?></td>
                                                        <td><?php echo htmlspecialchars($record['weight']); ?></td>
                                                        <td><?php echo ($record['vital_status'] === 'new') ? 'New' : 'Old'; ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php else: ?>
                                        <p>No vital signs available.</p>
                                    <?php endif; ?>
                                    
                                    <!-- Medicine Requests - ALL RECORDS -->
                                    <div class="print-section-title">Medicine Requests</div>
                                    <?php
                                    $all_medicine = fetchAllStudentRecords($conn, $student['student_id'], 'medicine');
                                    if (!empty($all_medicine)): ?>
                                        <table class="print-table">
                                            <thead>
                                                <tr><th>Requested At</th><th>Medicine Name</th><th>Quantity</th><th>Status</th></tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($all_medicine as $record): ?>
                                                    <tr>
                                                        <td><?php echo date('m/d/Y h:i A', strtotime($record['requested_at'])); ?></td>
                                                        <td><?php echo htmlspecialchars($record['medicine_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($record['quantity']); ?></td>
                                                        <td><?php echo ucfirst(htmlspecialchars($record['status'])); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php else: ?>
                                        <p>No medicine requests available.</p>
                                    <?php endif; ?>
                                    
                                    <div style="margin-top: 48px; margin-bottom: 18px; display: flex; justify-content: flex-end;">
                                        <div style="text-align: center;">
                                            <div style="font-size: 1rem; font-weight: normal;">Prepared and submitted by:</div>
                                            <div style="height: 18px;"></div>
                                            <div style="font-size: 1.12rem; font-weight: bold;">
                                                <?php
                                                // Fetch school nurse name from admin table
                                                $nurse_query = "SELECT CONCAT(first_name, ' ', last_name) as nurse_name FROM admin_tbl WHERE role = 'nurse' LIMIT 1";
                                                $nurse_result = $conn->query($nurse_query);
                                                $nurse_name = "Scarlet Marinduque"; // Default
                                                if ($nurse_result && $nurse_result->num_rows > 0) {
                                                    $nurse = $nurse_result->fetch_assoc();
                                                    $nurse_name = htmlspecialchars($nurse['nurse_name']);
                                                }
                                                echo $nurse_name;
                                                ?>
                                            </div>
                                            <div style="border-top: 1.5px solid #333; width: 240px; margin: 2px auto 2px auto;"></div>
                                            <div style="font-size: 0.98rem; color: #444;">School Nurse</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No student data available.</p>
                <?php endif; ?>
            </div>

            <!-- Pagination Controls -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination-controls">
                    <?php if ($current_page > 1): ?>
                        <a href="?page=<?php echo $current_page - 1; ?><?php echo !empty($department_filter) ? '&department=' . urlencode($department_filter) : ''; ?><?php echo !empty($year_filter) ? '&year_level=' . urlencode($year_filter) : ''; ?>" class="page-btn">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>
                    
                    <span class="page-info">
                        Page <?php echo $current_page; ?> of <?php echo $totalPages; ?>
                    </span>
                    
                    <?php if ($current_page < $totalPages): ?>
                        <a href="?page=<?php echo $current_page + 1; ?><?php echo !empty($department_filter) ? '&department=' . urlencode($department_filter) : ''; ?><?php echo !empty($year_filter) ? '&year_level=' . urlencode($year_filter) : ''; ?>" class="page-btn">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Real-time search functionality
        document.getElementById('search-bar').addEventListener('input', function() {
            var searchTerm = this.value.toLowerCase();
            var studentCards = document.querySelectorAll('.student-card');
            studentCards.forEach(function(card) {
                var studentName = card.getAttribute('data-student-name');
                if (studentName.includes(searchTerm)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });

        function toggleRecords(studentId) {
            const recordsContainer = document.getElementById('records-' + studentId);
            recordsContainer.classList.toggle('show');
        }
        
        function showTab(studentId, tab) {
            // Hide all tabs for this student
            ['walkin', 'incident', 'vitals', 'medicine'].forEach(function(type) {
                document.getElementById('tab-' + type + '-' + studentId).style.display = 'none';
            });
            // Remove active class from all buttons
            document.querySelectorAll('#tabs-' + studentId + ' .tab-btn').forEach(function(btn) {
                btn.classList.remove('active');
            });
            // Show selected tab
            document.getElementById('tab-' + tab + '-' + studentId).style.display = 'block';
            // Add active class to clicked button
            event.target.classList.add('active');
        }
        
        // Apply filters function - copied from students.php
        function applyFilters() {
            const search = document.getElementById('search-bar').value;
            const department = document.getElementById('department-filter').value;
            const yearLevel = document.getElementById('year-filter').value;

            const queryString = `?search=${search}&department=${department}&year_level=${yearLevel}`;
            
            // Reload page with filters
            window.location.href = `student_reports.php${queryString}`;
        }

        // Clear filters function
        function clearFilters() {
            window.location.href = 'student_reports.php';
        }
        
        // Real-time search function
        document.getElementById('search-bar').addEventListener('input', function() {
            applyFilters();
        });
    </script>
    
    <script>
    // Handle print button clicks - Print without opening new page
    document.addEventListener('DOMContentLoaded', function() {
        // FORCE ALL STUDENT CARDS TO BE VISIBLE
        const allCards = document.querySelectorAll('.student-card');
        console.log('Total student cards found:', allCards.length);
        allCards.forEach(function(card, index) {
            console.log('Card ' + index + ':', card.getAttribute('data-student-name'));
            card.style.display = 'block';
            card.style.visibility = 'visible';
            card.style.opacity = '1';
            card.style.marginBottom = '15px';
        });
        
        document.querySelectorAll('.print-student-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const studentId = this.getAttribute('data-student-id');
                
                // Create hidden iframe for printing
                const iframe = document.createElement('iframe');
                iframe.style.display = 'none';
                iframe.src = 'generate_pdf.php?student_id=' + studentId;
                document.body.appendChild(iframe);
                
                // Wait for iframe to load, then print
                iframe.onload = function() {
                    setTimeout(function() {
                        iframe.contentWindow.print();
                    }, 500);
                };
            });
        });
    });
    </script>
</body>

</html>

<style>
    .main-content {
        display: flex;
        flex-direction: column;
        width: 100%;
    }

    .content {
        padding: 20px;
        overflow: auto;
    }

    .report-container {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .student-card {
        background: var(--color4);
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        margin-bottom: 15px;
        overflow: visible;
        min-height: 80px;
        border: 1px solid var(--border-color);
    }

    .student-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 15px;
        cursor: pointer;
        background: var(--color4);
        transition: background 0.2s;
        min-height: 60px; /* Ensure header is always visible */
        border-bottom: 1px solid var(--border-color);
    }

    .student-card:hover {
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .student-info {
        flex: 1;
        min-width: 0;
    }

    .student-header h3 {
        margin: 0 0 4px 0;
        font-size: 1rem;
        font-weight: 600;
    }

    .student-header p{
        color: var(--text-color2);
        margin: 2px 0;
        font-size: 0.85rem;
    }

    .student-header .arrow {
        margin-left: 10px;
        font-size: 1.2rem;
        transform: rotate(90deg);
        transition: transform 0.3s ease;
        flex-shrink: 0;
    }

    .records-container {
        display: block;
        max-height: 0;
        padding: 0 15px;
        overflow: hidden;
        transition: ease 0.3s;
    }

    .records-container.show {
        max-height: 2000px;
        padding: 15px;
        overflow-y: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
    }

    th,
    td {
        padding: 8px;
        text-align: left;
        border: 1px solid var(--border-color);
    }

    th {
        background: var(--color3b);
        color: #fff;
        font-size: 0.85rem;
    }

    td {
        background: var(--background-color);
        color: var(--text-color);
        font-size: 0.85rem;
    }

    hr{
        border: 1px solid var(--border-color);
    }

    .pdf-btn {
        padding: 8px 12px;
        background: var(--color3b);
        color: #fff;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        pointer-events: auto !important;
        z-index: 100;
        position: relative;
        font-size: 0.85rem;
        flex-shrink: 0;
    }

    .pdf-btn:hover {
        background: var(--color5);
    }

    /* Filter Container */
    .filter-container {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
        flex-wrap: wrap;
        align-items: center;
    }

    #search-bar {
        flex: 1;
        min-width: 250px;
        padding: 10px;
        border: 1px solid var(--border-color);
        border-radius: 5px;
        background: var(--background-color);
        color: var(--text-color);
    }

    .filter-container select {
        padding: 10px 15px;
        border: 2px solid var(--border-color);
        border-radius: 5px;
        font-weight: 500;
        min-width: 180px;
        background: var(--background-color);
        color: var(--text-color);
        font-size: 0.9rem;
        cursor: pointer;
        min-width: 180px;
    }

    .clear-filters-btn {
        padding: 10px 15px;
        background: #dc3545;
        color: #fff;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 0.85rem;
        transition: background 0.2s;
    }

    .clear-filters-btn:hover {
        background: #c82333;
    }
    
    /* Pagination Styles */
    .pagination-controls {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 15px;
        margin-top: 25px;
        padding: 15px;
    }

    .page-btn {
        background: var(--color3b);
        color: #fff;
        padding: 10px 18px;
        border-radius: 5px;
        text-decoration: none;
        font-weight: 500;
        transition: background 0.2s;
    }

    .page-btn:hover {
        background: var(--color5);
    }

    .page-info {
        color: var(--text-color);
        font-weight: 500;
        font-size: 1rem;
    }
    
    /* Tab Styles */
    .student-tabs {
        margin-top: 15px;
    }
    
    .tab-buttons {
        display: flex;
        gap: 8px;
        margin-bottom: 12px;
        flex-wrap: wrap;
    }
    
    .tab-btn {
        background: var(--background-color2);
        color: var(--text-color);
        border: 1px solid var(--border-color);
        padding: 8px 14px;
        border-radius: 4px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s, color 0.2s;
        font-size: 0.85rem;
    }
    
    .tab-btn:hover {
        background: var(--color1);
        color: #fff;
    }
    
    .tab-btn.active {
        background: var(--color1);
        color: #fff;
    }
    
    .tab-content {
        background: var(--background-color2);
        border-radius: 4px;
        padding: 12px;
        color: var(--text-color);
    }
    
    /* Print Styles */
    @media print {
        body * { visibility: hidden !important; }
        .print-document, .print-document * { visibility: visible !important; }
        .print-document { 
            display: block !important; 
            position: absolute; 
            left: 0; 
            top: 0; 
            width: 100%; 
            max-width: 210mm;
            background: #fff; 
            color: #222; 
            padding: 15mm;
            margin: 0 auto;
            box-sizing: border-box;
            page-break-after: always;
        }
        .print-document:not([style*="display: block"]) {
            display: none !important;
            visibility: hidden !important;
        }
        .print-title { 
            text-align: center; 
            font-size: 16px; 
            font-weight: bold; 
            color: #2c3e50; 
            margin-bottom: 5px; 
        }
        .print-subtitle { 
            text-align: center; 
            font-size: 14px; 
            color: #34495e; 
            margin-bottom: 15px; 
        }
        .print-section-title { 
            color: #e67e22; 
            font-size: 14px; 
            font-weight: bold; 
            margin-top: 15px; 
            margin-bottom: 8px; 
            border-bottom: 2px solid #e67e22; 
            padding-bottom: 3px; 
        }
        .print-info-table, .print-table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-bottom: 12px; 
            table-layout: fixed;
        }
        .print-info-table td, .print-table th, .print-table td { 
            padding: 6px 4px; 
            border: 1px solid #ddd; 
            font-size: 10px; 
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .print-info-table td:first-child { 
            font-weight: bold; 
            width: 30%; 
            background: #f9f9f9; 
        }
        .print-table th { 
            background: #f4f4f4; 
            font-weight: bold; 
        }
        table {
            border-collapse: collapse;
            width: 100%;
            table-layout: fixed;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 6px 4px;
            font-size: 10px;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        table th:first-child, table td:first-child {
            width: 20%;
        }
        .print-document p {
            font-size: 10px;
        }
        .print-document img {
            max-width: 100%;
            height: auto;
        }
    }
</style>