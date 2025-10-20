<?php
require '../config/db_connect.php';
session_start();

// Check if nurse is logged in, else redirect to login page
if (!isset($_SESSION['nurse_logged_in']) || $_SESSION['nurse_logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

// Helper function to compute BMI status
function calculate_bmi_status($weight, $height_cm) {
    if (!$weight || !$height_cm) return 'Unchecked';
    $height_m = $height_cm / 100;
    $bmi = $weight / ($height_m * $height_m);
    if ($bmi < 18.5) return 'Underweight';
    if ($bmi < 25) return 'Normal';
    if ($bmi < 30) return 'Overweight';
    return 'Obese';
}

// --- Add PHPMailer includes and sendReminderEmail function if not already present ---
require_once __DIR__ . '/../phpmailer/src/Exception.php';
require_once __DIR__ . '/../phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../phpmailer/src/SMTP.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendReminderEmail($to, $subject, $body) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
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

// --- Handle email form submission from modal ---
if (isset($_POST['modal_email_send']) && isset($_POST['modal_email_recipient']) && isset($_POST['modal_email_subject']) && isset($_POST['modal_email_message'])) {
    $to = trim($_POST['modal_email_recipient']);
    $subject = trim($_POST['modal_email_subject']);
    $body = trim($_POST['modal_email_message']);
    $email_success = null;
    if (filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $sent = sendReminderEmail($to, $subject, $body);
        if ($sent) {
            $email_success = 1;
        } else {
            $email_success = 0;
        }
    } else {
        $email_success = 2;
    }
    // Redirect with status to show message (avoid resubmission)
    header('Location: monitoring.php?email_success=' . $email_success);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Clinic Admin | Monitoring CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <style>
        .custom-modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0; top: 0; width: 100%; height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.7);
        }
        .custom-modal-content {
            background: #222 !important;
            color: #fff !important;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            padding: 30px;
            border: 1px solid #888;
            width: 500px;
            max-width: 90vw;
            max-height: 80vh;
            overflow-y: auto;
            border-radius: 12px;
        }
        .custom-modal input,
        .custom-modal textarea,
        .custom-modal select {
            background: #222 !important;
            color: #fff !important;
            border: 1px solid #555 !important;
        }
        .custom-modal label {
            color: #fff !important;
        }
        .custom-modal .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .custom-modal .close:hover,
        .custom-modal .close:focus {
            color: #fff;
            text-decoration: none;
        }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; }
        .form-actions { display: flex; justify-content: flex-end; gap: 10px; }
        .btn { padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; font-size: .9rem; }
        .btn-primary { background-color: var(--color1); color: #fff; }
        .btn-secondary { background-color: var(--background-color2); color: var(--text-color); text-decoration: none; }
        .btn:hover { opacity: 0.9; }
        .status-card { background: #191c24; border-radius: 8px; padding: 16px; text-align: center; flex: 1; min-width: 180px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);}
        .status-card i { font-size: 2rem; margin-bottom: 8px; }
        .status-card .count { font-size: 1.5rem; font-weight: bold; margin-top: 4px; }
        .vital-record { margin-bottom: 15px; padding: 10px; border: 1px solid #ccc; border-radius: 4px; border: 1px dashed var(--border-color);}
        .new-record { background-color: #d1e7dd; color: #0F172A; }
        .old-record { background-color: #f8d7da; color: #0F172A; }
        .clinic-record { margin-bottom: 15px; padding: 10px; border: 1px solid #ccc; border-radius: 5px; background-color: var(--background-color2);}
        .clinic-record p { margin: 5px 0; }
        .main-content { display: flex; flex-direction: column; width: 100%; }
        .content { overflow-y: scroll; width: 100%; height: 100%; }
        .filter-container { background-color: var(--background-color); padding: 10px; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        .filter-container select { flex-grow: 1; }
        .success-message { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px 15px; border-radius: 5px; margin-bottom: 15px; font-size: 16px; font-weight: bold; text-align: center; transition: opacity 0.5s ease;}
        .badge-info { background: #444; color: #fff; padding: 4px 10px; border-radius: 8px; }
    </style>
    <style>
        /* Responsive table fixes for monitoring.php ONLY - updated to show all content */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }
        .table {
            width: 100%;
            min-width: 1200px;
            border-collapse: collapse;
            table-layout: auto; /* allow columns to size naturally */
        }
        .table th, .table td {
            white-space: normal; /* allow wrapping */
            text-overflow: unset;
            overflow: visible;
            max-width: none;
            word-break: break-word;
        }
        @media (max-width: 1400px) {
            .table {
                min-width: 900px;
            }
        }
        @media (max-width: 900px) {
            .table {
                min-width: 600px;
            }
            .table th, .table td {
                font-size: 0.8rem;
            }
        }
    </style>
    <style>
        .custom-modal-content.dark-modal, .custom-modal-content.bmi-history-modal {
            background: var(--background-color2) !important;
            color: var(--text-color) !important;
            border: 1px solid var(--border-color);
        }
        .custom-modal-content.dark-modal h3 {
            color: var(--color1);
        }
        .bmi-history-table th, .bmi-history-table td {
            background: var(--background-color);
            color: var(--text-color);
            border: 1px solid var(--border-color);
        }
        .bmi-history-table th {
            font-weight: bold;
        }
        .bmi-history-table {
            width: 100%;
            border-radius: 6px;
            overflow: hidden;
        }
        .custom-modal .close {
            color: var(--color6);
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            background: none;
            border: none;
        }
        .custom-modal .close:hover,
        .custom-modal .close:focus {
            color: var(--color1);
            text-decoration: none;
            outline: none;
        }
    </style>
    <style>
        .custom-modal, .modal {
            /* Modal overlay stays dark for focus, but modal content adapts */
        }
        .custom-modal-content, .modal-content {
            background: var(--background-color) !important;
            color: var(--text-color) !important;
            border: 1px solid var(--border-color);
        }
        .custom-modal input,
        .custom-modal textarea,
        .custom-modal select,
        .modal input,
        .modal textarea,
        .modal select {
            background: var(--background-color2) !important;
            color: var(--text-color) !important;
            border: 1px solid var(--border-color) !important;
        }
        .custom-modal label,
        .modal label {
            color: var(--text-color) !important;
        }
        .custom-modal .close, .modal .close-btn {
            color: var(--color6);
        }
    </style>
</head>
<body>
<?php include 'side_nav.php'; ?>
<div class="main-content">
    <?php include 'header.php'; ?>
    <div class="content">
        <div class="message-container">
            <?php
            if (isset($_GET['success']) && $_GET['success'] == 1) {
                echo '<div class="success-message" id="successMessage">New vital signs have been successfully added!</div>';
            }
            if (isset($_GET['success']) && $_GET['success'] == 2) {
                echo '<div class="success-message" id="successMessage">New Medical History have been successfully added!</div>';
            }
            ?>
        </div>
        <?php if (isset($_GET['email_success'])): ?>
            <div class="success-message" id="emailSuccessMessage" style="margin-bottom: 10px;">
                <?php if ($_GET['email_success'] == '1'): ?>
                    Email sent successfully!
                <?php elseif ($_GET['email_success'] == '0'): ?>
                    Failed to send email. Please try again.
                <?php elseif ($_GET['email_success'] == '2'): ?>
                    Invalid recipient email address.
                <?php endif; ?>
            </div>
            <script>setTimeout(() => { const msg = document.getElementById('emailSuccessMessage'); if (msg) msg.style.display = 'none'; }, 5000);</script>
        <?php endif; ?>
        <script>
            setTimeout(() => {
                const successMessage = document.getElementById('successMessage');
                if (successMessage) successMessage.style.display = 'none';
            }, 5000);
        </script>
        <div class="students-list">
            <div class="table-responsive" id="monitoring-tab-all">
                <?php
                // Fetch unique filter values for dropdowns
                $gender_options = [];
                $year_level_options = [];
                $department_options = [];

                $filter_query = "SELECT DISTINCT gender, year_level, department FROM student_tbl";
                $filter_result = mysqli_query($conn, $filter_query);
                
                // Use associative arrays for case-insensitive duplicate removal
                $gender_map = [];
                $year_level_map = [];
                $department_map = [];
                
                while ($filter_row = mysqli_fetch_assoc($filter_result)) {
                    if (!empty($filter_row['gender'])) {
                        $gender_lower = strtolower(trim($filter_row['gender']));
                        if (!isset($gender_map[$gender_lower])) {
                            $gender_map[$gender_lower] = $filter_row['gender'];
                        }
                    }
                    if (!empty($filter_row['year_level'])) {
                        $year_lower = strtolower(trim($filter_row['year_level']));
                        if (!isset($year_level_map[$year_lower])) {
                            $year_level_map[$year_lower] = $filter_row['year_level'];
                        }
                    }
                    if (!empty($filter_row['department'])) {
                        $dept_lower = strtolower(trim($filter_row['department']));
                        if (!isset($department_map[$dept_lower])) {
                            $department_map[$dept_lower] = $filter_row['department'];
                        }
                    }
                }
                
                // Convert maps back to indexed arrays and sort
                $gender_options = array_values($gender_map);
                sort($gender_options);
                $year_level_options = array_values($year_level_map);
                sort($year_level_options);
                $department_options = array_values($department_map);
                sort($department_options);
                ?>
                <!-- Status Summary Cards -->
                <div id="status-summary" style="display: flex; gap: 20px; flex-wrap: wrap; padding: 10px; background-color: var(--background-color2);">
                    <div class="status-card" style="background:#007bff22; border-left:10px solid #007bff;">
                        <div style="font-size:2rem; color:#007bff;"><i class="fa-solid fa-arrow-down"></i></div>
                        <div style="font-size:1.2rem; font-weight:bold;">Underweight</div>
                        <div id="count-underweight" class="count">0</div>
                    </div>
                    <div class="status-card" style="background:#28a74522; border-left:10px solid #28a745;">
                        <div style="font-size:2rem; color:#28a745;"><i class="fa-solid fa-heart"></i></div>
                        <div style="font-size:1.2rem; font-weight:bold;">Normal</div>
                        <div id="count-normal" class="count">0</div>
                    </div>
                    <div class="status-card" style="background:#ffc10722; border-left:10px solid #ffc107;">
                        <div style="font-size:2rem; color:#ffc107;"><i class="fa-solid fa-arrow-up"></i></div>
                        <div style="font-size:1.2rem; font-weight:bold;">Overweight</div>
                        <div id="count-overweight" class="count">0</div>
                    </div>
                    <div class="status-card" style="background:#dc354522; border-left:10px solid #dc3545;">
                        <div style="font-size:2rem; color:#dc3545;"><i class="fa-solid fa-circle-exclamation"></i></div>
                        <div style="font-size:1.2rem; font-weight:bold;">Obese</div>
                        <div id="count-obese" class="count">0</div>
                    </div>
                    <div class="status-card" style="background:#6c757d22; border-left:10px solid #6c757d;">
                        <div style="font-size:2rem; color:#6c757d;"><i class="fa-solid fa-circle-question"></i></div>
                        <div style="font-size:1.2rem; font-weight:bold;">Unchecked</div>
                        <div id="count-unchecked" class="count">0</div>
                    </div>
                </div>
                <!-- Search and Filter Bar -->
                <div class="filter-container">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <input type="text" id="searchInput" class="form-control"
                            placeholder="Search by Name, ID, Email, or Department" style="max-width: 220px; min-width: 200px;">
                        <div style="display:flex; gap:10px;">
                            <button type="button" class="btn btn-primary" id="tab-all-students-btn" onclick="switchMonitoringTab('all')">All Students</button>
                            <button type="button" class="btn btn-secondary" id="tab-monthly-btn" onclick="switchMonitoringTab('monthly')">Monthly Monitoring</button>
                        </div>
                    </div>
                    <select id="genderFilter" class="form-control" style="max-width: 140px;">
                        <option value="">All Genders</option>
                        <?php foreach ($gender_options as $gender): ?>
                            <option value="<?php echo htmlspecialchars($gender); ?>">
                                <?php echo htmlspecialchars(ucfirst($gender)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select id="yearLevelFilter" class="form-control" style="max-width: 140px;">
                        <option value="">All Year Levels</option>
                        <?php foreach ($year_level_options as $year): ?>
                            <option value="<?php echo htmlspecialchars($year); ?>">
                                <?php echo htmlspecialchars($year); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select id="departmentFilter" class="form-control" >
                        <option value="">All Departments</option>
                        <?php foreach ($department_options as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept); ?>">
                                <?php echo htmlspecialchars($dept); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select id="bmiStatusFilter" class="form-control" style="max-width: 180px;">
                        <option value="">All BMI Status</option>
                        <option value="Underweight">Underweight</option>
                        <option value="Normal">Normal</option>
                        <option value="Overweight">Overweight</option>
                        <option value="Obese">Obese</option>
                        <option value="Unchecked">Unchecked</option>
                    </select>
                    <button type="button" id="resetFiltersBtn" class="btn btn-danger" style="display: none; padding: 8px 20px;">
                        <i class="fa-solid fa-rotate-left"></i> Reset
                    </button>
                </div>
                
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const searchInput = document.getElementById('searchInput');
                        const genderFilter = document.getElementById('genderFilter');
                        const yearLevelFilter = document.getElementById('yearLevelFilter');
                        const departmentFilter = document.getElementById('departmentFilter');
                        const bmiStatusFilter = document.getElementById('bmiStatusFilter');
                        const resetFiltersBtn = document.getElementById('resetFiltersBtn');
                        const table = document.querySelector('.table-responsive table');
                        if (!table) {
                            console.error('Table not found');
                            return;
                        }
                        
                        // Restore filters from sessionStorage on page load
                        const savedSearch = sessionStorage.getItem('monitoringSearch');
                        const savedGender = sessionStorage.getItem('monitoringGender');
                        const savedYear = sessionStorage.getItem('monitoringYear');
                        const savedDept = sessionStorage.getItem('monitoringDept');
                        const savedBMI = sessionStorage.getItem('monitoringBMI');
                        
                        if (savedSearch) searchInput.value = savedSearch;
                        if (savedGender) genderFilter.value = savedGender;
                        if (savedYear) yearLevelFilter.value = savedYear;
                        if (savedDept) departmentFilter.value = savedDept;
                        if (savedBMI) bmiStatusFilter.value = savedBMI;
                        
                        // Apply filters if any were restored
                        if (savedSearch || savedGender || savedYear || savedDept || savedBMI) {
                            setTimeout(() => filterTable(), 100);
                        }
                        
                        function checkFiltersActive() {
                            const hasFilters = searchInput.value.trim() !== '' || 
                                             genderFilter.value !== '' || 
                                             yearLevelFilter.value !== '' || 
                                             departmentFilter.value !== '' || 
                                             bmiStatusFilter.value !== '';
                            resetFiltersBtn.style.display = hasFilters ? 'block' : 'none';
                        }
                        
                        function resetFilters() {
                            // Clear all inputs and filters
                            searchInput.value = '';
                            genderFilter.value = '';
                            yearLevelFilter.value = '';
                            departmentFilter.value = '';
                            bmiStatusFilter.value = '';
                            
                            // Clear sessionStorage
                            sessionStorage.removeItem('monitoringSearch');
                            sessionStorage.removeItem('monitoringGender');
                            sessionStorage.removeItem('monitoringYear');
                            sessionStorage.removeItem('monitoringDept');
                            sessionStorage.removeItem('monitoringBMI');
                            
                            // Reload the page to restore original table
                            location.reload();
                        }
                        
                        // NEW DATABASE-BASED SEARCH FUNCTION
                        function filterTable() {
                            const searchRaw = searchInput.value.trim();
                            const gender = genderFilter.value.trim();
                            const year = yearLevelFilter.value.trim();
                            const dept = departmentFilter.value.trim();
                            const bmi = bmiStatusFilter.value.trim();
                            
                            // Save filters to sessionStorage
                            sessionStorage.setItem('monitoringSearch', searchRaw);
                            sessionStorage.setItem('monitoringGender', gender);
                            sessionStorage.setItem('monitoringYear', year);
                            sessionStorage.setItem('monitoringDept', dept);
                            sessionStorage.setItem('monitoringBMI', bmi);
                            
                            // Show loading indicator
                            const tbody = table.querySelector('tbody');
                            if (!tbody) return;
                            
                            // If no filters are active, show all current rows
                            if (!searchRaw && !gender && !year && !dept && !bmi) {
                                const allRows = Array.from(tbody.querySelectorAll('tr'));
                                allRows.forEach(row => {
                                    if (row.id && (row.id.startsWith('vitalSigns') || row.id.startsWith('clinicRecords'))) {
                                        row.style.display = 'none';
                                    } else {
                                        row.style.display = '';
                                    }
                                });
                                updateStatusSummary();
                                checkFiltersActive();
                                return;
                            }
                            
                            // Make AJAX request to search database
                            fetch('search_students.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `search=${encodeURIComponent(searchRaw)}&gender=${encodeURIComponent(gender)}&year_level=${encodeURIComponent(year)}&department=${encodeURIComponent(dept)}&bmi_status=${encodeURIComponent(bmi)}`
                            })
                            .then(response => {
                                // Check if response is JSON
                                const contentType = response.headers.get('content-type');
                                if (!contentType || !contentType.includes('application/json')) {
                                    throw new Error('Server returned HTML instead of JSON. Check PHP errors.');
                                }
                                return response.json();
                            })
                            .then(data => {
                                if (data.success) {
                                    // Get all student IDs from search results
                                    const foundStudentIds = data.students.map(s => s.student_id.toString());
                                    
                                    if (foundStudentIds.length === 0) {
                                        alert('No students found matching your search criteria.');
                                        return;
                                    }
                                    
                                    // Hide all rows first
                                    const allRows = Array.from(tbody.querySelectorAll('tr'));
                                    let visibleCount = 0;
                                    
                                    allRows.forEach(row => {
                                        // Always hide expandable rows
                                        if (row.id && (row.id.startsWith('vitalSigns') || row.id.startsWith('clinicRecords'))) {
                                            row.style.display = 'none';
                                            return;
                                        }
                                        
                                        // Check if this student row matches search results
                                        const tds = row.querySelectorAll('td');
                                        if (tds.length >= 1) {
                                            const studentId = tds[0].textContent.trim();
                                            if (foundStudentIds.includes(studentId)) {
                                                row.style.display = '';
                                                visibleCount++;
                                            } else {
                                                row.style.display = 'none';
                                            }
                                        }
                                    });
                                    
                                    // If no matching students on current page, show them anyway
                                    if (visibleCount === 0 && foundStudentIds.length > 0) {
                                        // Build table rows from search results with full layout
                                        tbody.innerHTML = ''; // Clear existing rows
                                        
                                        data.students.forEach(student => {
                                            const row = document.createElement('tr');
                                            
                                            // Determine BMI status class
                                            let bmiClass = 'bmi-unchecked';
                                            const bmiStatus = student.bmi_status.toLowerCase();
                                            if (bmiStatus === 'underweight') bmiClass = 'bmi-underweight';
                                            else if (bmiStatus === 'normal') bmiClass = 'bmi-normal';
                                            else if (bmiStatus === 'overweight') bmiClass = 'bmi-overweight';
                                            else if (bmiStatus === 'obese') bmiClass = 'bmi-obese';
                                            
                                            row.innerHTML = `
                                                <td>${student.student_id}</td>
                                                <td>${student.full_name}</td>
                                                <td>${student.email || 'N/A'}</td>
                                                <td>${student.gender.charAt(0).toUpperCase() + student.gender.slice(1)}</td>
                                                <td>${student.year_level}</td>
                                                <td>${student.department}</td>
                                                <td>
                                                    <div style="display: flex; gap: 5px;">
                                                        <button class="btn btn-primary btn-sm" id="view-vital-${student.student_id}" onclick="toggleSection('vitalSigns${student.student_id}', 'view-vital-${student.student_id}')">
                                                            <i class="fa-solid fa-eye"></i> View
                                                        </button>
                                                        <button class="btn btn-secondary btn-sm" onclick="openModal('addVitalModal${student.student_id}')">
                                                            <i class="fa-solid fa-notes-medical"></i> Update Vital Signs
                                                        </button>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div style="display: flex; gap: 5px;">
                                                        <button class="btn btn-primary btn-sm" id="view-clinic-${student.student_id}" onclick="toggleSection('clinicRecords${student.student_id}', 'view-clinic-${student.student_id}')">
                                                            <i class="fa-solid fa-eye"></i> View
                                                        </button>
                                                        <button class="btn btn-secondary btn-sm" onclick="showUpdateModal('${student.student_id}', '${student.full_name.replace(/'/g, "\\'")}', '${student.department.replace(/'/g, "\\'")}')">
                                                            <i class="fa-solid fa-notes-medical"></i> Update Record
                                                        </button>
                                                    </div>
                                                </td>
                                                <td style="text-align:center;">
                                                    <span class="bmi-badge ${bmiClass}">${student.bmi_status}</span>
                                                </td>
                                                <td style="vertical-align:middle;">
                                                    <div style="display: flex; flex-direction: column; gap: 8px; align-items: stretch;">
                                                        <button class="btn btn-secondary btn-sm" onclick="openModal('historyBMIStatusModal${student.student_id}')">
                                                            <i class="fa-solid fa-clock-rotate-left"></i> Status History
                                                        </button>
                                                    </div>
                                                </td>
                                            `;
                                            tbody.appendChild(row);
                                        });
                                        
                                        visibleCount = data.students.length;
                                    }
                                    
                                    updateStatusSummary();
                                    checkFiltersActive();
                                } else {
                                    alert('Search error: ' + data.message);
                                }
                            })
                            .catch(error => {
                                console.error('Search error:', error);
                                alert('Failed to search. Error: ' + error.message + '\nPlease check browser console for details.');
                            });
                        }
                        
                        // Auto-search with debouncing (wait 500ms after user stops typing)
                        let searchTimeout;
                        searchInput.addEventListener('input', function() {
                            clearTimeout(searchTimeout);
                            searchTimeout = setTimeout(function() {
                                filterTable();
                            }, 500);
                        });
                        
                        // Filter dropdowns still work on change
                        genderFilter.addEventListener('change', filterTable);
                        yearLevelFilter.addEventListener('change', filterTable);
                        departmentFilter.addEventListener('change', filterTable);
                        bmiStatusFilter.addEventListener('change', filterTable);
                        resetFiltersBtn.addEventListener('click', resetFilters);
                        function updateStatusSummary() {
                            const rows = table.querySelectorAll('tbody > tr:not([id])');
                            let underweight = 0, normal = 0, overweight = 0, obese = 0, unchecked = 0;
                            let visibleCount = 0;
                            rows.forEach(row => {
                                if (row.style.display === "none") return;
                                const tds = row.querySelectorAll('td');
                                if (tds.length < 10) return; // Skip rows that don't have enough columns
                                visibleCount++; // Only count valid student rows
                                let bmiText = tds[8].textContent.trim().toLowerCase();
                                if (bmiText === 'underweight') underweight++;
                                else if (bmiText === 'normal') normal++;
                                else if (bmiText === 'overweight') overweight++;
                                else if (bmiText === 'obese') obese++;
                                else if (bmiText === 'unchecked') unchecked++;
                            });
                            document.getElementById('count-underweight').textContent = underweight;
                            document.getElementById('count-normal').textContent = normal;
                            document.getElementById('count-overweight').textContent = overweight;
                            document.getElementById('count-obese').textContent = obese;
                            document.getElementById('count-unchecked').textContent = unchecked;
                        }
                        
                        // Initial status summary on page load
                        updateStatusSummary();
                    });
                </script>
                <?php
                // PHP-based pagination
                $rows_per_page = 8;
                $current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                $current_page = max(1, $current_page); // Ensure page is at least 1
                $offset = ($current_page - 1) * $rows_per_page;
                
                // Get total count
                $count_query = "SELECT COUNT(*) as total FROM `student_tbl`";
                $count_result = mysqli_query($conn, $count_query);
                $total_users = mysqli_fetch_assoc($count_result)['total'];
                $total_pages = ceil($total_users / $rows_per_page);
                
                // Fetch users with LIMIT
                $students_query = "SELECT `student_id`, `first_name`, `middle_name`, `last_name`, `email`, `gender`, `year_level`, `department` FROM `student_tbl` ORDER BY `student_id` ASC LIMIT $offset, $rows_per_page";
                $students_result = mysqli_query($conn, $students_query);
                
                if (!$students_result) {
                    die("Error fetching students: " . mysqli_error($conn));
                }
                
                $modals_html = '';
                if (mysqli_num_rows($students_result) > 0) {
                    echo '<table class="table table-bordered table-striped table-hover" id="monitoring-all-students-table">';
                    echo '<thead class="table-dark">';
                    echo '<tr>';
                    echo '<th>Student ID</th>';
                    echo '<th>Full Name</th>';
                    echo '<th>Email</th>';
                    echo '<th>Gender</th>';
                    echo '<th>Year Level</th>';
                    echo '<th>Department</th>';
                    echo '<th>Vital Signs</th>';
                    echo '<th>School Clinic Records</th>';
                    echo '<th>BMI Status</th>';
                    echo '<th>BMI Status Action</th>';
                    echo '</tr>';
                    echo '</thead>';
                    echo '<tbody>';
                    $row_counter = 0; // DEBUG: Count rows output
                    while ($row = mysqli_fetch_assoc($students_result)) {
                        $row_counter++; // DEBUG: Increment counter
                        $full_name = $row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'];
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($row['student_id']) . '</td>';
                        echo '<td>' . htmlspecialchars($full_name) . '</td>';
                        echo '<td>' . htmlspecialchars($row['email']) . '</td>';
                        echo '<td>' . htmlspecialchars(ucfirst($row['gender'])) . '</td>';
                        echo '<td>' . htmlspecialchars($row['year_level']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['department']) . '</td>';

                        // VITAL SIGNS SECTION ROW
                        echo '<td>
                            <div style="display: flex; gap: 5px;">
                                <button class="btn btn-primary btn-sm" id="view-vital-' . $row['student_id'] . '" onclick="toggleSection(\'vitalSigns' . $row['student_id'] . '\', \'view-vital-' . $row['student_id'] . '\')"><i class="fa-solid fa-eye"></i> View</button>
                                <button class="btn btn-secondary btn-sm" onclick="openModal(\'addVitalModal' . $row['student_id'] . '\')"><i class="fa-solid fa-notes-medical"></i> Update Vital Signs</button>
                            </div>
                        </td>';
                        // CLINIC RECORDS SECTION ROW
                        echo '<td>
                            <div style="display: flex; gap: 5px;">
                                <button class="btn btn-primary btn-sm" id="view-clinic-' . $row['student_id'] . '" onclick="toggleSection(\'clinicRecords' . $row['student_id'] . '\', \'view-clinic-' . $row['student_id'] . '\')"><i class="fa-solid fa-eye"></i> View</button>
                                <button class="btn btn-secondary btn-sm" onclick="showUpdateModal(\'' . $row['student_id'] . '\', \'' . htmlspecialchars($full_name, ENT_QUOTES) . '\', \'' . htmlspecialchars($row['department'], ENT_QUOTES) . '\')">
                                <i class="fa-solid fa-notes-medical"></i> Update Record
                                              </button>
                            </div>
                        </td>';
                        // --- Fetch BMI and BMI Status from bmi_history table (to match student_dashboard.php) ---
                        $bmi = null;
                        $bmi_status = '';
                        $bmi_sql = "SELECT bmi, bmi_status FROM bmi_history WHERE student_id = '" . $row['student_id'] . "' ORDER BY date_recorded DESC LIMIT 1";
                        $bmi_result = $conn->query($bmi_sql);
                        if ($bmi_result && $bmi_row = $bmi_result->fetch_assoc()) {
                            $bmi = $bmi_row['bmi'];
                            $bmi_status = $bmi_row['bmi_status'];
                        }
                        // Only calculate fallback if there is a vital_tbl record
                        if ($bmi === null) {
                            $vital_query = "SELECT `height`, `weight` FROM `vital_tbl` WHERE `student_id` = '" . $row['student_id'] . "' ORDER BY `datetime_created` DESC LIMIT 1";
                            $vital_result = mysqli_query($conn, $vital_query);
                            if ($vital = mysqli_fetch_assoc($vital_result)) {
                                $height = $vital['height'];
                                $weight = $vital['weight'];
                                if (is_numeric($height) && is_numeric($weight) && $height > 0) {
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
                            }
                        }
                        // If no record exists, show Unchecked
                        if ($bmi === null && $bmi_status === '') {
                            $bmi_status = 'Unchecked';
                        }
                        // BMI Status Color Coding
                        $bmi_class = '';
                        switch (strtolower($bmi_status)) {
                            case 'underweight': $bmi_class = 'bmi-underweight'; break;
                            case 'normal': $bmi_class = 'bmi-normal'; break;
                            case 'overweight': $bmi_class = 'bmi-overweight'; break;
                            case 'obese': $bmi_class = 'bmi-obese'; break;
                            default: $bmi_class = 'bmi-unchecked'; break;
                        }
                        echo '<td style="text-align:center;"><span class="bmi-badge ' . $bmi_class . '">' . htmlspecialchars($bmi_status) . '</span></td>';
                        echo '<td style="vertical-align:middle;">
                            <div style="display: flex; flex-direction: column; gap: 8px; align-items: stretch;">
                                <button class="btn btn-secondary btn-sm" onclick="openModal(\'historyBMIStatusModal' . $row['student_id'] . '\')">
                                    <i class="fa-solid fa-clock-rotate-left"></i> Status History
                                </button>
                            </div>
                        </td>';
                        echo '</tr>';
                        // VITAL SIGNS EXPANDABLE ROW
                        $has_vital_signs = false;
                        $vital_signs_query = "SELECT blood_pressure, temperature, pulse_rate, respiratory_rate, height, weight, datetime_created, vital_status FROM vital_tbl WHERE student_id = '" . $row['student_id'] . "' ORDER BY datetime_created DESC";
                        $vital_signs_result = $conn->query($vital_signs_query);
                        if ($vital_signs_result && $vital_signs_result->num_rows > 0) {
                            $has_vital_signs = true;
                        }
                        if ($has_vital_signs) {
                            echo '<tr id="vitalSigns' . $row['student_id'] . '" style="display:none; background:#232a35;">';
                            echo '<td colspan="10">';
                            echo '<div class="vital-record">';
                            echo '<strong>Vital Signs for ' . htmlspecialchars($full_name) . ':</strong><br>';

                            $vital_signs_query = "SELECT blood_pressure, temperature, pulse_rate, respiratory_rate, height, weight, datetime_created, vital_status FROM vital_tbl WHERE student_id = '" . $row['student_id'] . "' ORDER BY datetime_created DESC";
                            $vital_signs_result = $conn->query($vital_signs_query);
                            if ($vital_signs_result && $vital_signs_result->num_rows > 0) {
                                echo '<table style="width:100%;margin-top:10px;text-align:left;font-size:1rem;background:#1a1d25;border-radius:6px;overflow:hidden;">';
                                echo '<thead><tr style="background:#232a35;"><th>Status</th><th>Blood Pressure</th><th>Temperature (°C)</th><th>Pulse Rate</th><th>Respiratory Rate</th><th>Height (cm)</th><th>Weight (kg)</th><th>Date/Time</th></tr></thead>';
                                echo '<tbody>';
                                while ($vital = $vital_signs_result->fetch_assoc()) {
                                    $status = ($vital['vital_status'] === 'new') ? '<span style="color:#28a745;font-weight:bold;">New</span>' : '<span style="color:#dc3545;">Old</span>';
                                    echo '<tr>';
                                    echo '<td>' . $status . '</td>';
                                    echo '<td>' . htmlspecialchars($vital['blood_pressure']) . '</td>';
                                    echo '<td>' . htmlspecialchars($vital['temperature']) . '</td>';
                                    echo '<td>' . htmlspecialchars($vital['pulse_rate']) . '</td>';
                                    echo '<td>' . htmlspecialchars($vital['respiratory_rate']) . '</td>';
                                    echo '<td>' . htmlspecialchars($vital['height']) . '</td>';
                                    echo '<td>' . htmlspecialchars($vital['weight']) . '</td>';
                                    echo '<td>' . date('m/d/Y h:i A', strtotime($vital['datetime_created'])) . '</td>';
                                    echo '</tr>';
                                }
                                echo '</tbody></table>';
                            } else {
                                echo '<div style="color:#bbb;">No vital signs data found.</div>';
                            }
                            echo '</div>';
                            echo '</td>';
                            echo '</tr>';
                        } else {
                            echo '<tr id="vitalSigns' . $row['student_id'] . '" style="display:none; background:#232a35;">';
                            echo '<td colspan="10">';
                            echo '<div class="vital-record">';
                            echo '<strong>Vital Signs for ' . htmlspecialchars($full_name) . ':</strong><br>';
                            echo '<div style="color:#bbb;">No vital signs data found.</div>';
                            echo '</div>';
                            echo '</td>';
                            echo '</tr>';
                        }
                        // CLINIC RECORDS EXPANDABLE ROW
                        echo '<tr id="clinicRecords' . $row['student_id'] . '" style="display:none; background:#232a35;">';
                        echo '<td colspan="10">';
                        echo '<div class="clinic-record">';
                        echo '<strong>Clinic Records for ' . htmlspecialchars($full_name) . ':</strong><br>';
                        // Fetch and display past clinic records for this student
                        $records_query = "SELECT record_datetime, chief_complaint, treatment, medicine_taken FROM record_tbl WHERE student_id = ? ORDER BY record_datetime DESC LIMIT 10";
                        $records_stmt = $conn->prepare($records_query);
                        $records_stmt->bind_param('s', $row['student_id']);
                        $records_stmt->execute();
                        $records_result = $records_stmt->get_result();
                        if ($records_result->num_rows > 0) {
                            echo '<table id="clinic-records-' . $row['student_id'] . '" style="width:100%;margin-top:6px;font-size:0.96rem;background:#222;border-radius:4px;overflow:hidden;">';
                            echo '<thead><tr><th>Date/Time</th><th>Complaint</th><th>Treatment</th><th>Medicine/Remedy</th></tr></thead>';
                            echo '<tbody>';
                            while($rec = $records_result->fetch_assoc()) {
                                echo '<tr>';
                                echo '<td>' . date('m/d/Y h:i A', strtotime($rec['record_datetime'])) . '</td>';
                                echo '<td>' . htmlspecialchars($rec['chief_complaint']) . '</td>';
                                echo '<td>' . htmlspecialchars($rec['treatment']) . '</td>';
                                echo '<td>' . htmlspecialchars($rec['medicine_taken']) . '</td>';
                                echo '</tr>';
                            }
                            echo '</tbody></table>';
                            echo '<script>setTimeout(() => paginateClinicRecords("clinic-records-' . $row['student_id'] . '", 3), 100);</script>';
                        } else {
                            echo '<div style="color:#bbb;">No clinic records found.</div>';
                        }
                        $records_stmt->close();
                        echo '</div>';
                        echo '</td>';
                        echo '</tr>';
                        // Add modal HTML to $modals_html (not inside table)
                        // ... (repeat your modal collection logic here, as in previous file, for each modal type) ...
                        // Example for vital modal:
                        $modals_html .= '<div class="custom-modal" id="addVitalModal' . $row['student_id'] . '">
                            <div class="custom-modal-content">
                                <span class="close" onclick="closeModal(\'addVitalModal' . $row['student_id'] . '\')">&times;</span>
                                <h3>Add Vital Status - ' . htmlspecialchars($full_name) . '</h3>
                                <form method="POST" action="add_vital_status.php">
                                    <input type="hidden" name="student_id" value="' . htmlspecialchars($row['student_id']) . '">
                                    <div class="form-group">
                                        <label for="blood_pressure">Blood Pressure</label>
                                        <input type="text" id="blood_pressure" name="blood_pressure" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="temperature">Temperature</label>
                                        <input type="text" id="temperature" name="temperature" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="pulse_rate">Pulse Rate</label>
                                        <input type="text" id="pulse_rate" name="pulse_rate" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="respiratory_rate">Respiratory Rate</label>
                                        <input type="text" id="respiratory_rate" name="respiratory_rate" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="height">Height (cm)</label>
                                        <input type="text" id="height" name="height" required>
                                    </div>
                                    <div class="form-group">
                                        <label for="weight">Weight (kg)</label>
                                        <input type="text" id="weight" name="weight" required>
                                    </div>
                                    <div class="form-actions">
                                        <button type="button" class="btn btn-secondary" onclick="closeModal(\'addVitalModal' . $row['student_id'] . '\')">Close</button>
                                        <button type="submit" class="btn btn-primary">Save</button>
                                    </div>
                                </form>
                            </div>
                        </div>';
                        // BMI Status History Modal for this student
                        $bmi_history_query = "SELECT bmi, bmi_status, date_recorded FROM bmi_history WHERE student_id = '" . $row['student_id'] . "' ORDER BY date_recorded DESC";
                        $bmi_history_result = $conn->query($bmi_history_query);
                        $bmi_history_rows = '';
                        if ($bmi_history_result && $bmi_history_result->num_rows > 0) {
                            while ($bmi = $bmi_history_result->fetch_assoc()) {
                                // Color dot for status
                                $status = strtolower($bmi['bmi_status']);
                                $dot_class = '';
                                switch ($status) {
                                    case 'underweight': $dot_class = 'bmi-dot-underweight'; break;
                                    case 'normal': $dot_class = 'bmi-dot-normal'; break;
                                    case 'overweight': $dot_class = 'bmi-dot-overweight'; break;
                                    case 'obese': $dot_class = 'bmi-dot-obese'; break;
                                    default: $dot_class = 'bmi-dot-unchecked'; break;
                                }
                                $bmi_history_rows .= '<tr class="bmi-history-row">';
                                $bmi_history_rows .= '<td><span class="bmi-dot ' . $dot_class . '"></span><span class="bmi-status-label">' . htmlspecialchars($bmi['bmi_status']) . '</span></td>';
                                $bmi_history_rows .= '<td>' . htmlspecialchars($bmi['bmi']) . '</td>';
                                $bmi_history_rows .= '<td>' . htmlspecialchars($bmi['date_recorded']) . '</td>';
                                $bmi_history_rows .= '</tr>';
                            }
                        } else {
                            // Fallback: Try to get current BMI from vital_tbl
                            $vital_query = "SELECT height, weight, datetime_created FROM vital_tbl WHERE student_id = '" . $row['student_id'] . "' ORDER BY datetime_created DESC LIMIT 5";
                            $vital_result = $conn->query($vital_query);
                            
                            if ($vital_result && $vital_result->num_rows > 0) {
                                while ($vital = $vital_result->fetch_assoc()) {
                                    $height = $vital['height'];
                                    $weight = $vital['weight'];
                                    
                                    if ($height > 0 && $weight > 0) {
                                        $height_m = $height / 100;
                                        $calculated_bmi = round($weight / ($height_m * $height_m), 1);
                                        
                                        // Determine status
                                        $calculated_status = 'Unchecked';
                                        $dot_class = 'bmi-dot-unchecked';
                                        if ($calculated_bmi < 18.5) {
                                            $calculated_status = 'Underweight';
                                            $dot_class = 'bmi-dot-underweight';
                                        } elseif ($calculated_bmi >= 18.5 && $calculated_bmi < 25) {
                                            $calculated_status = 'Normal';
                                            $dot_class = 'bmi-dot-normal';
                                        } elseif ($calculated_bmi >= 25 && $calculated_bmi < 30) {
                                            $calculated_status = 'Overweight';
                                            $dot_class = 'bmi-dot-overweight';
                                        } elseif ($calculated_bmi >= 30) {
                                            $calculated_status = 'Obese';
                                            $dot_class = 'bmi-dot-obese';
                                        }
                                        
                                        $bmi_history_rows .= '<tr class="bmi-history-row">';
                                        $bmi_history_rows .= '<td><span class="bmi-dot ' . $dot_class . '"></span><span class="bmi-status-label">' . htmlspecialchars($calculated_status) . '</span></td>';
                                        $bmi_history_rows .= '<td>' . htmlspecialchars($calculated_bmi) . '</td>';
                                        $bmi_history_rows .= '<td>' . htmlspecialchars(date('Y-m-d', strtotime($vital['datetime_created']))) . '</td>';
                                        $bmi_history_rows .= '</tr>';
                                    }
                                }
                            }
                            
                            if (empty($bmi_history_rows)) {
                                $bmi_history_rows = '<tr><td colspan="3" style="text-align:center; padding:20px; color:#888;">No BMI records found. Please update vital signs to generate BMI history.</td></tr>';
                            }
                        }
                        $modals_html .= '
                        <div id="historyBMIStatusModal' . $row['student_id'] . '" class="custom-modal" style="display:none;">
                            <div class="custom-modal-content dark-modal bmi-history-modal">
                                <span class="close" onclick="closeModal(\'historyBMIStatusModal' . $row['student_id'] . '\')">&times;</span>
                                <h3 style="margin-bottom:16px; color:#EB5704;">Health Status History - ' . htmlspecialchars($full_name) . '</h3>
                                <div style="max-width:420px; margin:0 auto;">
                                    <table class="bmi-history-table">
                                        <thead>
                                            <tr>
                                                <th>Status</th>
                                                <th>BMI</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>' . $bmi_history_rows . '</tbody>
                                    </table>
                                </div>
                            </div>
                        </div>';
                        // Add other modals (Medical History, etc) to $modals_html here, following the same pattern.
                        // ...
                    }
                    echo '</tbody></table>';
                    
                    // PHP Pagination Controls (matching monthly_reports.php design)
                    if ($total_pages > 1) {
                        echo '<div class="pagination" style="display: flex; justify-content: center; margin-top: 12px; gap: 12px;">';
                        
                        // Previous button
                        if ($current_page > 1) {
                            echo '<a href="?page=' . ($current_page - 1) . '" class="prev-btn" style="background: var(--color1); color: #fff; border: none; border-radius: 4px; padding: 6px 18px; font-weight: bold; cursor: pointer; font-size: 1rem; display: flex; align-items: center; text-decoration: none;">&#x25C0;</a>';
                        } else {
                            echo '<button class="prev-btn" disabled style="background: var(--color1); color: #fff; border: none; border-radius: 4px; padding: 6px 18px; font-weight: bold; font-size: 1rem; display: flex; align-items: center; opacity: 0.5; cursor: not-allowed;">&#x25C0;</button>';
                        }
                        
                        // Next button
                        if ($current_page < $total_pages) {
                            echo '<a href="?page=' . ($current_page + 1) . '" class="next-btn" style="background: var(--color1); color: #fff; border: none; border-radius: 4px; padding: 6px 18px; font-weight: bold; cursor: pointer; font-size: 1rem; display: flex; align-items: center; text-decoration: none;">&#x25B6;</a>';
                        } else {
                            echo '<button class="next-btn" disabled style="background: var(--color1); color: #fff; border: none; border-radius: 4px; padding: 6px 18px; font-weight: bold; font-size: 1rem; display: flex; align-items: center; opacity: 0.5; cursor: not-allowed;">&#x25B6;</button>';
                        }
                        
                        echo '</div>';
                    }
                    
                    // Output all modals after the table
                    echo $modals_html;
                } else {
                    echo '<div style="padding: 40px; text-align: center; color: #888; font-size: 1.2rem;">No available data.</div>';
                }
                ?>
            </div>

            <?php
            // Monthly Monitoring: Monitored if student has at least one vital_tbl entry in current month
            $month_start = date('Y-m-01');
            $month_end   = date('Y-m-t');
            $monthlyMonitoredMap = [];
            if ($stmt = $conn->prepare("SELECT DISTINCT student_id FROM vital_tbl WHERE DATE(datetime_created) BETWEEN ? AND ?")) {
                $stmt->bind_param('ss', $month_start, $month_end);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($r = $res->fetch_assoc()) { $monthlyMonitoredMap[$r['student_id']] = true; }
                $stmt->close();
            }
            ?>
            <div class="table-responsive" id="monitoring-tab-monthly" style="display:none;">
                <div id="monthly-status-summary" style="display: flex; gap: 20px; flex-wrap: wrap; padding: 10px; background-color: var(--background-color2); margin-top: 8px; margin-bottom: 8px;">
                    <div class="status-card" style="background:#28a74522; border-left:10px solid #28a745;">
                        <div style="font-size:2rem; color:#28a745;"><i class="fa-solid fa-circle-check"></i></div>
                        <div style="font-size:1.2rem; font-weight:bold;">Monitored</div>
                        <div id="count-monitored" class="count">0</div>
                    </div>
                    <div class="status-card" style="background:#6c757d22; border-left:10px solid #6c757d;">
                        <div style="font-size:2rem; color:#6c757d;"><i class="fa-solid fa-circle-question"></i></div>
                        <div style="font-size:1.2rem; font-weight:bold;">Unmonitored</div>
                        <div id="count-unmonitored" class="count">0</div>
                    </div>
                </div>
                <div class="filter-container">
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        <input type="text" id="monthlySearchInput" class="form-control"
                            placeholder="Search by Name, ID, Email, or Department" style="max-width: 220px; min-width: 200px;">
                        <div style="display:flex; gap:10px;">
                            <button type="button" class="btn btn-secondary" id="tab2-all-students-btn" onclick="switchMonitoringTab('all')">All Students</button>
                            <button type="button" class="btn btn-primary" id="tab2-monthly-btn" onclick="switchMonitoringTab('monthly')">Monthly Monitoring</button>
                        </div>
                    </div>
                    <select id="monthlyGenderFilter" class="form-control" style="max-width: 140px;">
                        <option value="">All Genders</option>
                        <?php foreach ($gender_options as $gender): ?>
                            <option value="<?php echo htmlspecialchars($gender); ?>"><?php echo htmlspecialchars($gender); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="monthlyYearLevelFilter" class="form-control" style="max-width: 140px;">
                        <option value="">All Year Levels</option>
                        <?php foreach ($year_level_options as $year): ?>
                            <option value="<?php echo htmlspecialchars($year); ?>"><?php echo htmlspecialchars($year); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select id="monthlyDepartmentFilter" class="form-control" >
                        <option value="">All Departments</option>
                        <?php foreach ($department_options as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept); ?>"><?php echo htmlspecialchars($dept); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <table class="table table-bordered table-striped table-hover" id="monitoring-monthly-students-table">
                    <thead class="table-dark">
                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Gender</th>
                            <th>Year Level</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $students_result_m = mysqli_query($conn, $students_query);
                    $modals_html_monthly = '';
                    if ($students_result_m && mysqli_num_rows($students_result_m) > 0) {
                        while ($row = mysqli_fetch_assoc($students_result_m)) {
                            $full_name = $row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'];
                            $status = isset($monthlyMonitoredMap[$row['student_id']]) ? 'Monitored' : 'Unmonitored';
                            $badgeStyle = ($status === 'Monitored') ? 'background:#28a745;' : 'background:#6c757d;';
                            echo '<tr>';
                            echo '<td>' . htmlspecialchars($row['student_id']) . '</td>';
                            echo '<td>' . htmlspecialchars($full_name) . '</td>';
                            echo '<td>' . htmlspecialchars($row['email']) . '</td>';
                            echo '<td>' . htmlspecialchars($row['gender']) . '</td>';
                            echo '<td>' . htmlspecialchars($row['year_level']) . '</td>';
                            echo '<td>' . htmlspecialchars($row['department']) . '</td>';
                            echo '<td><span class="badge-info" style="' . $badgeStyle . '">' . $status . '</span></td>';
                            $modal_id = 'emailModalMonthly' . $row['student_id'];
                            echo '<td style="vertical-align:middle;">
                                <button class="btn btn-primary btn-sm" onclick="openModal(\'' . $modal_id . '\')">
                                    <i class="fa-solid fa-envelope"></i> Send Email
                                </button>
                            </td>';
                            echo '</tr>';
                            $modals_html_monthly .= '<div class="custom-modal" id="' . $modal_id . '">
                                <div class="custom-modal-content" style="background:var(--background-color2);color:var(--text-color);">
                                    <span class="close" onclick="closeModal(\'' . $modal_id . '\')">&times;</span>
                                    <h3 style="color:#ff6600;font-weight:700;margin-bottom:18px;">Send Email to ' . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . '</h3>
                                    <form method="POST" action="" autocomplete="off">
                                        <input type="hidden" name="modal_email_send" value="1">
                                        <div class="form-group">
                                            <label for="modal_email_recipient_' . $row['student_id'] . '_monthly">Recipient Email</label>
                                            <input type="email" id="modal_email_recipient_' . $row['student_id'] . '_monthly" name="modal_email_recipient" class="form-control" value="' . htmlspecialchars($row['email']) . '" readonly required>
                                        </div>
                                        <div class="form-group">
                                            <label for="modal_email_subject_' . $row['student_id'] . '_monthly">Subject</label>
                                            <input type="text" id="modal_email_subject_' . $row['student_id'] . '_monthly" name="modal_email_subject" class="form-control" placeholder="Enter subject..." required>
                                        </div>
                                        <div class="form-group">
                                            <label for="modal_email_message_' . $row['student_id'] . '_monthly">Message</label>
                                            <textarea id="modal_email_message_' . $row['student_id'] . '_monthly" name="modal_email_message" class="form-control" rows="6" placeholder="Write your message here..." required></textarea>
                                        </div>
                                        <div class="form-actions">
                                            <button type="button" class="btn btn-secondary" onclick="closeModal(\'' . $modal_id . '\')">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Send Email</button>
                                        </div>
                                    </form>
                                </div>
                            </div>';
                        }
                    } else {
                        echo '<tr><td colspan="8" style="text-align:center;">No students found.</td></tr>';
                    }
                    ?>
                    </tbody>
                </table>
                <?php echo $modals_html_monthly; ?>
            </div>
        </div>
    </div>
</div>
<script>
function toggleSection(sectionId, btnId = null) {
    const section = document.getElementById(sectionId);
    if (section.style.display === "none") {
        section.style.display = "table-row";
        if (btnId) {
            const btn = document.getElementById(btnId);
            btn.innerHTML = '<i class="fa-solid fa-xmark"></i> Close';
            btn.style.backgroundColor = "#dc3545";
            btn.style.color = "#fff";
        }
    } else {
        section.style.display = "none";
        if (btnId) {
            const btn = document.getElementById(btnId);
            btn.innerHTML = '<i class="fa-solid fa-eye"></i> View';
            btn.style.backgroundColor = "#EB5704";
            btn.style.color = "#fff";
        }
    }
}
function openModal(modalId) {
    var modal = document.getElementById(modalId);
    if (modal) modal.style.display = 'block';
}
function closeModal(modalId) {
    var modal = document.getElementById(modalId);
    if (modal) modal.style.display = 'none';
}
// For generic modal (like update-modal)
function closeModalGeneric() {
    var modal = document.getElementById('update-modal');
    if (modal) modal.style.display = 'none';
}
// Attach close for all modals with .close or .close-btn
window.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.custom-modal .close, .modal .close-btn, .custom-modal .btn-secondary, .modal .btn-secondary').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            var modal = btn.closest('.custom-modal, .modal');
            if (modal) modal.style.display = 'none';
        });
    });
});
</script>
<script>
function switchMonitoringTab(which) {
    const all = document.getElementById('monitoring-tab-all');
    const monthly = document.getElementById('monitoring-tab-monthly');
    const groups = [
        {all: document.getElementById('tab-all-students-btn'), monthly: document.getElementById('tab-monthly-btn')},
        {all: document.getElementById('tab2-all-students-btn'), monthly: document.getElementById('tab2-monthly-btn')},
    ];
    if (!all || !monthly) return;
    if (which === 'monthly') {
        all.style.display = 'none';
        monthly.style.display = 'block';
        groups.forEach(g => { if(!g.all||!g.monthly) return; g.all.classList.remove('btn-primary'); g.all.classList.add('btn-secondary'); g.monthly.classList.remove('btn-secondary'); g.monthly.classList.add('btn-primary'); });
    } else {
        monthly.style.display = 'none';
        all.style.display = 'block';
        groups.forEach(g => { if(!g.all||!g.monthly) return; g.monthly.classList.remove('btn-primary'); g.monthly.classList.add('btn-secondary'); g.all.classList.remove('btn-secondary'); g.all.classList.add('btn-primary'); });
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // Monthly Monitoring Tab Filters
    const searchInputM = document.getElementById('monthlySearchInput');
    const genderFilterM = document.getElementById('monthlyGenderFilter');
    const yearLevelFilterM = document.getElementById('monthlyYearLevelFilter');
    const departmentFilterM = document.getElementById('monthlyDepartmentFilter');
    const tableM = document.querySelector('#monitoring-tab-monthly table');
    if (!tableM) return;
    const rowsM = tableM.querySelectorAll('tbody > tr');
    function updateMonthlyStatusSummary() {
        let monitored = 0, unmonitored = 0;
        rowsM.forEach(row => {
            if (row.style.display === 'none') return;
            const tds = row.querySelectorAll('td');
            if (tds.length < 8) return;
            const status = tds[6].textContent.trim().toLowerCase();
            if (status === 'monitored') monitored++;
            else if (status === 'unmonitored') unmonitored++;
        });
        document.getElementById('count-monitored').textContent = monitored;
        document.getElementById('count-unmonitored').textContent = unmonitored;
    }
    // NEW DATABASE-BASED SEARCH FOR MONTHLY MONITORING
    function filterMonthly() {
        const searchRaw = searchInputM.value.trim();
        const gender = genderFilterM.value.trim();
        const year = yearLevelFilterM.value.trim();
        const dept = departmentFilterM.value.trim();
        
        const tbody = tableM.querySelector('tbody');
        if (!tbody) return;
        
        // If no filters are active, show all current rows
        if (!searchRaw && !gender && !year && !dept) {
            const allRows = Array.from(tbody.querySelectorAll('tr'));
            allRows.forEach(row => {
                if (row.id && (row.id.startsWith('vitalSigns') || row.id.startsWith('clinicRecords'))) {
                    row.style.display = 'none';
                } else {
                    row.style.display = '';
                }
            });
            updateMonthlyStatusSummary();
            return;
        }
        
        // Make AJAX request to search database
        fetch('search_students.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `search=${encodeURIComponent(searchRaw)}&gender=${encodeURIComponent(gender)}&year_level=${encodeURIComponent(year)}&department=${encodeURIComponent(dept)}`
        })
        .then(response => {
            // Check if response is JSON
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('Server returned HTML instead of JSON. Check PHP errors.');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Get all student IDs from search results
                const foundStudentIds = data.students.map(s => s.student_id.toString());
                
                if (foundStudentIds.length === 0) {
                    alert('No students found matching your search criteria.');
                    return;
                }
                
                // Hide all rows first
                const allRows = Array.from(tbody.querySelectorAll('tr'));
                let visibleCount = 0;
                
                allRows.forEach(row => {
                    // Always hide expandable rows
                    if (row.id && (row.id.startsWith('vitalSigns') || row.id.startsWith('clinicRecords'))) {
                        row.style.display = 'none';
                        return;
                    }
                    
                    // Check if this student row matches search results
                    const tds = row.querySelectorAll('td');
                    if (tds.length >= 1) {
                        const studentId = tds[0].textContent.trim();
                        if (foundStudentIds.includes(studentId)) {
                            row.style.display = '';
                            visibleCount++;
                        } else {
                            row.style.display = 'none';
                        }
                    }
                });
                
                // If no matching students on current page, show them anyway
                if (visibleCount === 0 && foundStudentIds.length > 0) {
                    // Build table rows from search results with full layout
                    tbody.innerHTML = ''; // Clear existing rows
                    
                    data.students.forEach(student => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${student.student_id}</td>
                            <td>${student.full_name}</td>
                            <td>${student.email || 'N/A'}</td>
                            <td>${student.gender.charAt(0).toUpperCase() + student.gender.slice(1)}</td>
                            <td>${student.year_level}</td>
                            <td>${student.department}</td>
                            <td><span class="badge badge-secondary">Unmonitored</span></td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <button class="btn btn-primary btn-sm" id="view-vital-${student.student_id}" onclick="toggleSection('vitalSigns${student.student_id}', 'view-vital-${student.student_id}')">
                                        <i class="fa-solid fa-eye"></i> View
                                    </button>
                                    <button class="btn btn-secondary btn-sm" onclick="openModal('addVitalModal${student.student_id}')">
                                        <i class="fa-solid fa-notes-medical"></i> Update Vital Signs
                                    </button>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; gap: 5px;">
                                    <button class="btn btn-primary btn-sm" id="view-clinic-${student.student_id}" onclick="toggleSection('clinicRecords${student.student_id}', 'view-clinic-${student.student_id}')">
                                        <i class="fa-solid fa-eye"></i> View
                                    </button>
                                    <button class="btn btn-secondary btn-sm" onclick="showUpdateModal('${student.student_id}', '${student.full_name.replace(/'/g, "\\'")}', '${student.department.replace(/'/g, "\\'")}')">
                                        <i class="fa-solid fa-notes-medical"></i> Update Record
                                    </button>
                                </div>
                            </td>
                        `;
                        tbody.appendChild(row);
                    });
                    
                    visibleCount = data.students.length;
                }
                
                updateMonthlyStatusSummary();
            } else {
                alert('Search error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Search error:', error);
            alert('Failed to search. Please try again.');
        });
    }
    // Auto-search with debouncing for Monthly Monitoring
    let monthlySearchTimeout;
    searchInputM.addEventListener('input', function() {
        clearTimeout(monthlySearchTimeout);
        monthlySearchTimeout = setTimeout(function() {
            filterMonthly();
        }, 500);
    });
    
    // Filter dropdowns still work on change
    genderFilterM.addEventListener('change', filterMonthly);
    yearLevelFilterM.addEventListener('change', filterMonthly);
    departmentFilterM.addEventListener('change', filterMonthly);
    updateMonthlyStatusSummary();
});
</script>
<!-- Update Record Modal -->
<div id="update-modal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModalGeneric()">&times;</span>
        <h3>Update Record</h3>
        <form id="update-form" method="POST">
            <input type="hidden" id="student_id" name="student_id">
            <input type="hidden" name="record_type" value="walk-in">
            <label for="student_name">Student Name:</label>
            <input type="text" id="student_name" name="student_name" readonly>

            <label for="student_department">Department:</label>
            <input type="text" id="student_department" name="student_department" readonly>

            <label for="chief_complaint">Chief Complaint:</label>
            <textarea id="chief_complaint" name="chief_complaint" required oninput="autoSuggestMedicines()"></textarea>
            <div id="ai-suggestions" style="margin-top:8px;padding:12px;background:#fff3e0;border-left:4px solid #EB5704;border-radius:4px;display:none;">
                <strong style="color:#EB5704;">🤖 AI Medicine Suggestions:</strong>
                <div id="suggestions-list" style="margin-top:8px;font-size:0.95rem;"></div>
            </div>

            <label for="treatment">Treatment:</label>
            <textarea id="treatment" name="treatment" required></textarea>

            <label>Medicine/Remedy Taken (available only):</label>
            <input type="text" id="medicineSearch" placeholder="Search for medicine..." onkeyup="filterMedicines()">
            <div id="medicineList">
                <?php
                $sql = "SELECT medicine_id, medicine_name FROM medicines_tbl WHERE stocks > 0";
                $result = $conn->query($sql);
                $medicineCount = 0;
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $hiddenClass = ($medicineCount >= 3) ? 'hidden-medicine' : '';
                        echo '<div class="medicine-item ' . $hiddenClass . '">';
                        echo '<span class="medicine-name">' . $row['medicine_name'] . '</span>';
                        echo '<input type="checkbox" name="medicine_taken[]" value="' . $row['medicine_name'] . '"> ';
                        echo '</div>';
                        $medicineCount++;
                    }
                } else {
                    echo '<p style="color: red;">No available medicines.</p>';
                }
                ?>
            </div>

            <button type="submit"><i class="fa-solid fa-file-arrow-up"></i> Save Record</button>
        </form>
    </div>
</div>

<!-- Modal Styles (Paste only if not already present in your CSS) -->
<style>
    .modal {
        position: fixed;
        top: 0; left: 0; width: 100%; height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        display: flex; justify-content: center; align-items: center;
        z-index: 1000; overflow: auto;
    }
    .modal-content {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background-color: var(--background-color);
        border-radius: 12px;
        width: 500px;
        max-width: 90vw;
        max-height: 80vh;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
        padding: 30px;
        overflow-y: auto;
    }
    .close-btn {
        position: absolute;
        right: 18px;
        top: 18px;
        font-size: 20px;
        font-weight: bold;
        color: #555;
        cursor: pointer;
        transition: color 0.3s ease;
    }
    .close-btn:hover {
        color: #000;
    }
    .modal-content h3 {
        margin-top: 0;
        font-size: 2rem;
        text-align: center;
        color: var(--text-color);
        margin-bottom: 20px;
    }
    .modal-content label {
        display: block;
        margin-bottom: 5px;
        font-weight: bold;
        color: var(--text-color);
        font-size: 1.2rem;
    }
    .modal-content input,
    .modal-content textarea,
    .modal-content button {
        width: 100%;
        padding: 8px;
        color: var(--text-color);
        background-color: var(--background-color2);
        border: 0;
        border-bottom: 1px solid var(--border-color);
        margin-bottom: 10px;
    }
    .modal-content input:focus,
    .modal-content textarea:focus {
        background-color: var(--background-color2);
        color: var(--color1);
        border: 0;
        border-bottom: 1px solid var(--color1);
        outline: none;
    }
    .modal-content textarea {
        resize: vertical;
        min-height: 50px;
    }
    .modal-content button {
        background-color: var(--color3b);
        color: white;
        border: none;
        font-weight: bold;
        cursor: pointer;
        transition: background-color 0.3s ease;
    }
    .modal-content button:hover {
        background-color: var(--color3);
    }
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: scale(0.9);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }
    #medicineSearch {
        width: 100%;
        padding: 8px;
        margin-bottom: 10px;
    }
    .medicine-item {
        display: flex;
        flex-direction: row;
        justify-content: space-between;
        margin-bottom: 5px;
    }
    .medicine-item span {
        color: var(--text-color);
        width: 100%;
    }
    .medicine-item input {
        width: 10%;
    }
    .hidden-medicine {
        display: none;
    }
</style>

<!-- Modal Scripts -->
<script>
    function showUpdateModal(studentId, fullName, department) {
        document.getElementById('student_id').value = studentId;
        document.getElementById('student_name').value = fullName;
        document.getElementById('student_department').value = department;
        document.getElementById('update-modal').style.display = 'block';
    }
    function closeModalGeneric() {
        document.getElementById('update-modal').style.display = 'none';
    }
    document.getElementById('update-form').addEventListener('submit', function (event) {
        event.preventDefault();
        const formData = new FormData(this);
        fetch('insert_record.php', {
            method: 'POST',
            body: formData
        })
            .then(response => {
                if (response.redirected) {
                    window.location.href = response.url;
                } else {
                    return response.text();
                }
            })
            .then(data => {
                if (data) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data || 'An unexpected error occurred. Please try again.'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An unexpected error occurred. Please check your connection.'
                });
            });
    });
    function filterMedicines() {
        let input = document.getElementById("medicineSearch").value.toLowerCase();
        let medicines = document.querySelectorAll(".medicine-item");
        medicines.forEach(function(medicine) {
            let name = medicine.querySelector(".medicine-name").textContent.toLowerCase();
            if (name.includes(input) || input === "") {
                medicine.style.display = "flex";
            } else {
                medicine.style.display = "none";
            }
        });
    }

    // Simple pagination - preserves expandable rows
    function paginateMonitoringTable(tableId, rowsPerPage) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const tbody = table.querySelector('tbody');
        if (!tbody) return;
        
        const allRows = Array.from(tbody.querySelectorAll('tr'));
        const studentRows = allRows.filter(row => !row.hasAttribute('id'));
        
        let currentPage = 1;
        const totalPages = Math.ceil(studentRows.length / rowsPerPage);

        function renderPage(page) {
            // Hide all rows
            allRows.forEach(row => row.style.display = 'none');
            
            const start = (page - 1) * rowsPerPage;
            const end = start + rowsPerPage;
            const pageRows = studentRows.slice(start, end);
            
            // Show only current page student rows
            pageRows.forEach(row => row.style.display = '');
            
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
            
            if (totalPages <= 1) return;
            
            const prevBtn = document.createElement('button');
            prevBtn.innerHTML = '&#x25C0;';
            prevBtn.className = 'prev-btn';
            prevBtn.disabled = page === 1;
            prevBtn.onclick = () => { if (page > 1) renderPage(page - 1); };
            pagDiv.appendChild(prevBtn);

            const nextBtn = document.createElement('button');
            nextBtn.innerHTML = '&#x25B6;';
            nextBtn.className = 'next-btn';
            nextBtn.disabled = page === totalPages;
            nextBtn.onclick = () => { if (page < totalPages) renderPage(page + 1); };
            pagDiv.appendChild(nextBtn);
        }

        renderPage(currentPage);
    }

    // AI Medicine Suggestion Database
    const medicineSuggestions = {
        'fever': ['Paracetamol', 'Biogesic', 'Tempra', 'Ibuprofen'],
        'headache': ['Paracetamol', 'Biogesic', 'Ibuprofen', 'Mefenamic Acid'],
        'pain': ['Paracetamol', 'Ibuprofen', 'Mefenamic Acid'],
        'cough': ['Lagundi', 'Salbutamol', 'Carbocisteine'],
        'cold': ['Bioflu', 'Neozep', 'Decolgen'],
        'flu': ['Bioflu', 'Neozep', 'Paracetamol'],
        'stomach': ['Buscopan', 'Kremil-S', 'Antacid'],
        'diarrhea': ['Loperamide', 'Diatabs', 'Imodium'],
        'allergy': ['Cetirizine', 'Loratadine'],
        'wound': ['Betadine', 'Alcohol', 'Povidone Iodine'],
        'nausea': ['Metoclopramide', 'Domperidone'],
        'asthma': ['Salbutamol', 'Ventolin'],
        'period': ['Hot Compress', 'Mefenamic Acid'],
        'menstrual': ['Hot Compress', 'Mefenamic Acid'],
        'dysmenorrhea': ['Hot Compress', 'Mefenamic Acid'],
        'cramp': ['Hot Compress', 'Mefenamic Acid']
    };

    // Auto-suggest medicines based on chief complaint
    function autoSuggestMedicines() {
        const complaint = document.getElementById('chief_complaint').value.toLowerCase().trim();
        const suggestionsDiv = document.getElementById('ai-suggestions');
        const suggestionsList = document.getElementById('suggestions-list');
        
        if (!complaint || complaint.length < 3) {
            suggestionsDiv.style.display = 'none';
            return;
        }
        
        // Find matching medicines
        let suggested = [];
        for (let symptom in medicineSuggestions) {
            if (complaint.includes(symptom)) {
                suggested = suggested.concat(medicineSuggestions[symptom]);
            }
        }
        
        // Remove duplicates
        suggested = [...new Set(suggested)];
        
        if (suggested.length > 0) {
            suggestionsDiv.style.display = 'block';
            let html = '<div style="color:#666;margin-bottom:6px;">Recommended for <strong>' + complaint + '</strong>:</div>';
            html += '<div style="display:flex;flex-wrap:wrap;gap:6px;">';
            suggested.forEach(med => {
                html += `<span onclick="quickSelectMedicine('${med}')" 
                    style="background:#EB5704;color:#fff;padding:6px 12px;border-radius:20px;cursor:pointer;font-size:0.9rem;display:inline-block;transition:background 0.2s;"
                    onmouseover="this.style.background='#d14d03'" 
                    onmouseout="this.style.background='#EB5704'">
                    ${med}
                </span>`;
            });
            html += '</div>';
            suggestionsList.innerHTML = html;
        } else {
            suggestionsDiv.style.display = 'none';
        }
    }
    
    // Quick select medicine from suggestions
    function quickSelectMedicine(medicineName) {
        // Search for the medicine checkbox and auto-check it
        const medicineItems = document.querySelectorAll('.medicine-item');
        let found = false;
        
        medicineItems.forEach(item => {
            const nameSpan = item.querySelector('.medicine-name');
            const checkbox = item.querySelector('input[type="checkbox"]');
            
            if (nameSpan && checkbox) {
                const itemName = nameSpan.textContent.trim().toLowerCase();
                const searchName = medicineName.toLowerCase();
                
                // Check if medicine name matches
                if (itemName === searchName || itemName.includes(searchName)) {
                    checkbox.checked = true;
                    item.style.display = ''; // Make sure it's visible
                    found = true;
                    
                    // Scroll to the checked medicine
                    item.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
        
        // If not found in available medicines, fill the search box
        if (!found) {
            const medicineSearch = document.getElementById('medicineSearch');
            if (medicineSearch) {
                medicineSearch.value = medicineName;
                filterMedicines();
                medicineSearch.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    }

    // Pagination Function for Clinic Records (3 rows per page)
    function paginateClinicRecords(tableId, rowsPerPage) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const tbody = table.querySelector('tbody');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr'));
        if (rows.length === 0) return;
        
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
                pagDiv.style.marginTop = '10px';
                table.parentNode.insertBefore(pagDiv, table.nextSibling);
            }
            pagDiv.innerHTML = '';
            
            const prevBtn = document.createElement('button');
            prevBtn.innerHTML = '&#x25C0;';
            prevBtn.className = 'prev-btn';
            prevBtn.disabled = page === 1;
            prevBtn.onclick = () => { if (page > 1) renderPage(page - 1); };
            pagDiv.appendChild(prevBtn);
            
            const nextBtn = document.createElement('button');
            nextBtn.innerHTML = '&#x25B6;';
            nextBtn.className = 'next-btn';
            nextBtn.disabled = page === totalPages;
            nextBtn.onclick = () => { if (page < totalPages) renderPage(page + 1); };
            pagDiv.appendChild(nextBtn);
        }
        
        if (rows.length > rowsPerPage) {
            renderPage(currentPage);
        }
    }

</script>
</body>
</html>
<style>
    .bmi-badge {
        display: inline-block;
        min-width: 70px;
        padding: 4px 12px;
        border-radius: 16px;
        font-weight: bold;
        text-align: center;
        font-size: 0.98rem;
        color: #fff;
    }

    .bmi-underweight {
        background: #007bff;
    }

    .bmi-normal {
        background: #28a745;
    }

    .bmi-overweight {
        background: #ffc107;
        color: #222;
    }

    .bmi-obese {
        background: #dc3545;
    }

    .bmi-unchecked {
        background: #6c757d;
    }
</style>
<style>
    .bmi-history-modal {
        background: #fff !important;
        color: #222 !important;
        border-radius: 12px;
        max-width: 480px;
        box-shadow: 0 4px 32px rgba(0, 0, 0, 0.18);
        padding: 18px 18px 28px 18px;
        position: relative;
    }

    .bmi-history-modal h3 {
        text-align: left;
        font-size: 1.18rem;
        font-weight: bold;
        color: #EB5704;
        margin-bottom: 12px;
    }

    .bmi-history-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 7px;
        background: transparent;
    }

    .bmi-history-table th {
        background: none;
        color: #888;
        font-weight: 700;
        text-align: left;
        padding-bottom: 6px;
        font-size: .98rem;
        border-bottom: 1.5px solid #eee;
    }

    .bmi-history-row td {
        background: #f7f7f7;
        border-radius: 7px;
        font-size: 1.01rem;
        padding: 8px 8px 8px 0;
        color: #232a35;
        border: none;
    }

    .bmi-dot {
        display: inline-block;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        margin-right: 10px;
        vertical-align: middle;
    }

    .bmi-dot-underweight {
        background: #007bff;
    }

    .bmi-dot-normal {
        background: #28a745;
    }

    .bmi-dot-overweight {
        background: #ffc107;
        border: 1.5px solid #e6c200;
    }

    .bmi-dot-obese {
        background: #dc3545;
    }

    .bmi-dot-unchecked {
        background: #6c757d;
    }

    .bmi-status-label {
        font-weight: 600;
        font-size: 1.04rem;
        vertical-align: middle;
    }

    .bmi-history-table td {
        border: none;
    }

    .bmi-history-modal .close {
        position: absolute;
        right: 18px;
        top: 18px;
        font-size: 1.3rem;
        color: #d33;
        cursor: pointer;
        font-weight: bold;
    }

    /* Pagination Styles - From monthly_reports.php */
    .pagination { 
        display: flex; 
        justify-content: center; 
        margin-top: 12px; 
        gap: 12px; 
    }
    .page-btn, .prev-btn, .next-btn {
        background: var(--color1); 
        color: #fff; 
        border: none; 
        border-radius: 4px;
        padding: 6px 18px; 
        font-weight: bold; 
        cursor: pointer; 
        font-size: 1rem;
        display: flex; 
        align-items: center;
    }
    .page-btn.active, .page-btn:hover, .prev-btn:hover, .next-btn:hover { 
        background: #ff7f32; 
        color: #fff; 
    }
    .page-btn[disabled], .prev-btn[disabled], .next-btn[disabled] { 
        opacity: 0.5; 
        cursor: not-allowed; 
    }

</style>