<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Fetch all academic years for filter
$years_query = "SELECT * FROM academic_year WHERE status = 'ended' ORDER BY start_date DESC";
$years_result = mysqli_query($conn, $years_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Archives | CKCM Clinic</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <script src="../js/sweetalert.js"></script>
</head>
<body>
    <?php include 'side_nav.php'; ?>
    
    <div class="main-content">
        <?php include 'header.php'; ?>
        
        <div class="content" style="padding: 20px;">
            <div class="page-header" style="margin-bottom: 30px;">
                <h1><i class="fa-solid fa-box-archive"></i> Student & Records Archive</h1>
                <p>View archived students and records from past academic years</p>
            </div>

            <!-- Filter Section -->
            <div class="card" style="margin-bottom: 20px; padding: 20px; background: var(--background-color); border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 250px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Academic Year</label>
                        <select id="academicYearFilter" style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 5px;">
                            <option value="">Select Academic Year</option>
                            <?php while ($year = mysqli_fetch_assoc($years_result)): ?>
                                <option value="<?php echo $year['academic_year_id']; ?>">
                                    <?php echo htmlspecialchars($year['year_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div style="flex: 1; min-width: 250px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Search Student</label>
                        <input type="text" id="studentSearch" placeholder="Search by name or student ID" 
                               style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 5px;">
                    </div>
                    <div style="display: flex; align-items: flex-end;">
                        <button onclick="loadArchives()" class="btn-primary" 
                                style="padding: 10px 20px; background: var(--color1); color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: 600;">
                            <i class="fa-solid fa-search"></i> Load Archives
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs" style="margin-bottom: 20px;">
                <button class="tab-btn active" onclick="showTab('students')">
                    <i class="fa-solid fa-user-graduate"></i> Archived Students
                </button>
                <button class="tab-btn" onclick="showTab('records')">
                    <i class="fa-solid fa-clipboard"></i> Archived Walk-in Records
                </button>
                <button class="tab-btn" onclick="showTab('incidents')">
                    <i class="fa-solid fa-triangle-exclamation"></i> Archived Incidents
                </button>
                <button class="tab-btn" onclick="showTab('vitals')">
                    <i class="fa-solid fa-heart-pulse"></i> Archived Vital Signs
                </button>
                <button class="tab-btn" onclick="showTab('medicine-requests')">
                    <i class="fa-solid fa-pills"></i> Archived Medicine Requests
                </button>
                <button class="tab-btn" onclick="showTab('medicine-usage')">
                    <i class="fa-solid fa-chart-line"></i> Archived Medicine Usage
                </button>
            </div>

            <!-- Students Tab -->
            <div id="students-tab" class="tab-content active" style="display: block;">
                <div class="card" style="padding: 25px; background: var(--background-color); border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <h3 style="margin-bottom: 20px; color: var(--color1);">Archived Students</h3>
                    <div id="studentsTableContainer" style="overflow-x: auto;">
                        <p style="text-align: center; color: #999; padding: 40px;">Select an academic year to view archived students</p>
                    </div>
                </div>
            </div>

            <!-- Records Tab -->
            <div id="records-tab" class="tab-content" style="display: none;">
                <div class="card" style="padding: 25px; background: var(--background-color); border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <h3 style="margin-bottom: 20px; color: var(--color1);">Archived Clinic Records</h3>
                    <div id="recordsTableContainer" style="overflow-x: auto;">
                        <p style="text-align: center; color: #999; padding: 40px;">Select an academic year to view archived records</p>
                    </div>
                </div>
            </div>

            <!-- Incidents Tab -->
            <div id="incidents-tab" class="tab-content" style="display: none;">
                <div class="card" style="padding: 25px; background: var(--background-color); border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <h3 style="margin-bottom: 20px; color: var(--color1);">Archived Incident Reports</h3>
                    <div id="incidentsTableContainer" style="overflow-x: auto;">
                        <p style="text-align: center; color: #999; padding: 40px;">Select an academic year to view archived incidents</p>
                    </div>
                </div>
            </div>

            <!-- Vital Signs Tab -->
            <div id="vitals-tab" class="tab-content" style="display: none;">
                <div class="card" style="padding: 25px; background: var(--background-color); border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <h3 style="margin-bottom: 20px; color: var(--color1);">Archived Vital Signs</h3>
                    <div id="vitalsTableContainer" style="overflow-x: auto;">
                        <p style="text-align: center; color: #999; padding: 40px;">Select an academic year to view archived vital signs</p>
                    </div>
                </div>
            </div>

            <!-- Medicine Requests Tab -->
            <div id="medicine-requests-tab" class="tab-content" style="display: none;">
                <div class="card" style="padding: 25px; background: var(--background-color); border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <h3 style="margin-bottom: 20px; color: var(--color1);">Archived Medicine Requests</h3>
                    <div id="medicineRequestsTableContainer" style="overflow-x: auto;">
                        <p style="text-align: center; color: #999; padding: 40px;">Select an academic year to view archived medicine requests</p>
                    </div>
                </div>
            </div>

            <!-- Medicine Usage Tab -->
            <div id="medicine-usage-tab" class="tab-content" style="display: none;">
                <div class="card" style="padding: 25px; background: var(--background-color); border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <h3 style="margin-bottom: 20px; color: var(--color1);">Archived Medicine Usage</h3>
                    <div id="medicineUsageTableContainer" style="overflow-x: auto;">
                        <p style="text-align: center; color: #999; padding: 40px;">Select an academic year to view archived medicine usage</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .tabs {
            display: flex;
            gap: 10px;
            border-bottom: 2px solid var(--border-color);
            flex-wrap: wrap;
        }
        
        .tab-btn {
            padding: 12px 24px;
            background: transparent;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-color);
            transition: all 0.3s;
            white-space: nowrap;
        }
        
        .tab-btn:hover {
            background: var(--background-color1);
            color: var(--color1);
        }
        
        .tab-btn.active {
            color: var(--color1);
            border-bottom-color: var(--color1);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .data-table th {
            background: var(--color3b);
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
        }
        
        .data-table td {
            padding: 12px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .data-table tr:hover {
            background: var(--background-color1);
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .badge-graduated {
            background: #28a745;
            color: white;
        }
        
        .badge-continuing {
            background: #007bff;
            color: white;
        }
        
        @media (max-width: 768px) {
            .tabs {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .tab-btn {
                padding: 10px 16px;
                font-size: 0.9rem;
            }
        }
    </style>

    <script>
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
                tab.style.display = 'none';
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');
            document.getElementById(tabName + '-tab').style.display = 'block';
            
            // Add active class to clicked button
            event.target.classList.add('active');
        }
        
        function loadArchives() {
            const yearId = document.getElementById('academicYearFilter').value;
            const search = document.getElementById('studentSearch').value;
            
            if (!yearId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Select Academic Year',
                    text: 'Please select an academic year to view archives',
                    confirmButtonColor: '#EB5704'
                });
                return;
            }
            
            // Load students
            fetch(`fetch_archived_students.php?year_id=${yearId}&search=${search}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('studentsTableContainer').innerHTML = html;
                });
            
            // Load records
            fetch(`fetch_archived_records.php?year_id=${yearId}&search=${search}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('recordsTableContainer').innerHTML = html;
                });
            
            // Load incidents
            fetch(`fetch_archived_incidents.php?year_id=${yearId}&search=${search}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('incidentsTableContainer').innerHTML = html;
                });
            
            // Load vital signs
            fetch(`fetch_archived_vitals.php?year_id=${yearId}&search=${search}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('vitalsTableContainer').innerHTML = html;
                });
            
            // Load medicine requests
            fetch(`fetch_archived_medicine_requests.php?year_id=${yearId}&search=${search}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('medicineRequestsTableContainer').innerHTML = html;
                });
            
            // Load medicine usage
            fetch(`fetch_archived_medicine_usage.php?year_id=${yearId}&search=${search}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('medicineUsageTableContainer').innerHTML = html;
                });
        }
    </script>
</body>
</html>