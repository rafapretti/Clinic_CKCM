<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in, else redirect to login page
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Clinic Admin | System Dashboard CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <?php include 'side_nav.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <?php include 'header.php'; ?>

        <div class="content" style="overflow: auto;">
            <?php
            // Database connection
            require '../config/db_connect.php';

            // Fetch system-wide statistics
            $students_query = "SELECT COUNT(*) AS total_students FROM student_tbl";
            $students_result = mysqli_query($conn, $students_query);
            $students_data = mysqli_fetch_assoc($students_result);
            $total_students = $students_data['total_students'];

            $records_query = "SELECT COUNT(*) AS total_records FROM record_tbl";
            $records_result = mysqli_query($conn, $records_query);
            $records_data = mysqli_fetch_assoc($records_result);
            $total_records = $records_data['total_records'];

            $medicines_query = "SELECT COUNT(*) AS total_medicines FROM medicines_tbl";
            $medicines_result = mysqli_query($conn, $medicines_query);
            $medicines_data = mysqli_fetch_assoc($medicines_result);
            $total_medicines = $medicines_data['total_medicines'];

            $incidents_query = "SELECT COUNT(*) AS total_incidents FROM incident_report";
            $incidents_result = mysqli_query($conn, $incidents_query);
            $incidents_data = mysqli_fetch_assoc($incidents_result);
            $total_incidents = $incidents_data['total_incidents'];

            // Fetch nurse information
            $nurse_query = "SELECT COUNT(*) AS total_nurses FROM nurse_tbl WHERE is_active = 1";
            $nurse_result = mysqli_query($conn, $nurse_query);
            $nurse_data = mysqli_fetch_assoc($nurse_result);
            $total_nurses = $nurse_data['total_nurses'];

            // Fetch recent activity (last 7 days)
            $recent_records_query = "SELECT COUNT(*) AS recent_records FROM record_tbl WHERE record_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            $recent_records_result = mysqli_query($conn, $recent_records_query);
            $recent_records_data = mysqli_fetch_assoc($recent_records_result);
            $recent_records = $recent_records_data['recent_records'];
            ?>

            <div style="padding: 30px;">

                <!-- Header -->
                <div style="margin-bottom: 30px;">
                    <h1 style="color: #1a1a1a; font-size: 28px; font-weight: 700; margin-bottom: 8px;">
                        <i class="fa-solid fa-chart-line" style="color: #667eea;"></i> System Administration Dashboard
                    </h1>
                    <p style="color: #666; font-size: 14px;">Welcome back! Here's what's happening with your clinic today.</p>
                </div>

                <!-- Stats Cards -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                    <!-- Total Students -->
                    <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-left: 4px solid #667eea;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                            <div>
                                <p style="color: #666; font-size: 13px; margin: 0 0 8px 0; font-weight: 500;">Total Students</p>
                                <h2 style="color: #1a1a1a; font-size: 32px; font-weight: 700; margin: 0;"><?php echo $total_students; ?></h2>
                            </div>
                            <div style="background: #f0f3ff; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-user-graduate" style="color: #667eea; font-size: 20px;"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Total Records -->
                    <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-left: 4px solid #f5576c;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                            <div>
                                <p style="color: #666; font-size: 13px; margin: 0 0 8px 0; font-weight: 500;">Total Records</p>
                                <h2 style="color: #1a1a1a; font-size: 32px; font-weight: 700; margin: 0;"><?php echo $total_records; ?></h2>
                            </div>
                            <div style="background: #fff0f3; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-clipboard" style="color: #f5576c; font-size: 20px;"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Medicines -->
                    <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-left: 4px solid #00d2d3;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                            <div>
                                <p style="color: #666; font-size: 13px; margin: 0 0 8px 0; font-weight: 500;">Medicines</p>
                                <h2 style="color: #1a1a1a; font-size: 32px; font-weight: 700; margin: 0;"><?php echo $total_medicines; ?></h2>
                            </div>
                            <div style="background: #f0feff; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-pills" style="color: #00d2d3; font-size: 20px;"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Incidents -->
                    <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-left: 4px solid #feca57;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                            <div>
                                <p style="color: #666; font-size: 13px; margin: 0 0 8px 0; font-weight: 500;">Incidents</p>
                                <h2 style="color: #1a1a1a; font-size: 32px; font-weight: 700; margin: 0;"><?php echo $total_incidents; ?></h2>
                            </div>
                            <div style="background: #fffbf0; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-triangle-exclamation" style="color: #feca57; font-size: 20px;"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Active Nurses -->
                    <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-left: 4px solid #4ecdc4;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                            <div>
                                <p style="color: #666; font-size: 13px; margin: 0 0 8px 0; font-weight: 500;">Active Nurses</p>
                                <h2 style="color: #1a1a1a; font-size: 32px; font-weight: 700; margin: 0;"><?php echo $total_nurses; ?></h2>
                            </div>
                            <div style="background: #f0fffe; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-user-nurse" style="color: #4ecdc4; font-size: 20px;"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div style="background: white; padding: 24px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); border-left: 4px solid #a29bfe;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                            <div>
                                <p style="color: #666; font-size: 13px; margin: 0 0 8px 0; font-weight: 500;">Recent Activity (7 days)</p>
                                <h2 style="color: #1a1a1a; font-size: 32px; font-weight: 700; margin: 0;"><?php echo $recent_records; ?></h2>
                            </div>
                            <div style="background: #f8f7ff; width: 48px; height: 48px; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                                <i class="fa-solid fa-clock" style="color: #a29bfe; font-size: 20px;"></i>
                            </div>
                        </div>
                        <p style="color: #999; font-size: 12px; margin: 0;">visits</p>
                    </div>
                </div>

                <?php
                // Fetch analytics data for the past 7 days
                
                // 1. Daily visits for the past 7 days
                $daily_visits = [];
                for ($i = 6; $i >= 0; $i--) {
                    $date = date('Y-m-d', strtotime("-$i days"));
                    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE DATE(record_date) = '$date'");
                    $count = $result ? mysqli_fetch_assoc($result)['count'] : 0;
                    $daily_visits[] = [
                        'date' => date('M d', strtotime("-$i days")),
                        'count' => (int)$count
                    ];
                }
                
                // 2. Top 5 common complaints (past 7 days)
                $complaints_query = "SELECT chief_complaint, COUNT(*) as count FROM record_tbl WHERE chief_complaint IS NOT NULL AND chief_complaint != '' AND record_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY chief_complaint ORDER BY count DESC LIMIT 5";
                $complaints_result = mysqli_query($conn, $complaints_query);
                $complaints_data = [];
                if ($complaints_result) {
                    while ($row = mysqli_fetch_assoc($complaints_result)) {
                        $complaints_data[] = $row;
                    }
                }
                
                // Add placeholder if no data
                if (empty($complaints_data)) {
                    $complaints_data[] = ['chief_complaint' => 'No data', 'count' => 0];
                }
                
                // 3. Visits by department (past 7 days)
                $dept_query = "SELECT s.department, COUNT(r.record_id) as count FROM record_tbl r LEFT JOIN student_tbl s ON r.student_id = s.student_id WHERE s.department IS NOT NULL AND r.record_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY s.department ORDER BY count DESC LIMIT 5";
                $dept_result = mysqli_query($conn, $dept_query);
                $dept_data = [];
                $dept_colors = [];
                
                // Function to assign color based on department
                function getDepartmentColor($department) {
                    $dept_lower = strtolower($department);
                    
                    // Computer Science - Green
                    if (strpos($dept_lower, 'computer science') !== false) {
                        return '#4ecdc4'; // Teal/Green
                    }
                    // Social Work - Red
                    elseif (strpos($dept_lower, 'social work') !== false) {
                        return '#f5576c'; // Red
                    }
                    // Criminology - Violet
                    elseif (strpos($dept_lower, 'criminology') !== false) {
                        return '#a29bfe'; // Violet
                    }
                    // Business Administration - Yellow
                    elseif (strpos($dept_lower, 'business') !== false || strpos($dept_lower, 'administration') !== false) {
                        return '#feca57'; // Yellow
                    }
                    // Education (any education-related) - Blue
                    elseif (strpos($dept_lower, 'education') !== false || strpos($dept_lower, 'teaching') !== false || strpos($dept_lower, 'english') !== false) {
                        return '#667eea'; // Blue
                    }
                    // Default color for others
                    else {
                        return '#95a5a6'; // Gray
                    }
                }
                
                if ($dept_result) {
                    while ($row = mysqli_fetch_assoc($dept_result)) {
                        $dept_data[] = $row;
                        $dept_colors[] = getDepartmentColor($row['department']);
                    }
                }
                
                // Add placeholder if no data
                if (empty($dept_data)) {
                    $dept_data[] = ['department' => 'No data', 'count' => 0];
                    $dept_colors[] = '#95a5a6';
                }
                
                // 4. Incidents (past 7 days)
                $incident_query = "SELECT description, COUNT(*) as count FROM incident_report WHERE description IS NOT NULL AND description != '' AND date_reported >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY description ORDER BY count DESC LIMIT 5";
                $incident_result = mysqli_query($conn, $incident_query);
                $incident_data = [];
                if ($incident_result) {
                    while ($row = mysqli_fetch_assoc($incident_result)) {
                        $description = strlen($row['description']) > 30 ? substr($row['description'], 0, 30) . '...' : $row['description'];
                        $incident_data[] = [
                            'description' => $description,
                            'count' => $row['count']
                        ];
                    }
                }
                
                // Add placeholder if no data
                if (empty($incident_data)) {
                    $incident_data[] = ['description' => 'No data', 'count' => 0];
                }
                ?>

                <!-- Analytics Charts (Past 7 Days) -->
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 20px;">
                    
                    <!-- Daily Visits Trend -->
                    <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                        <h3 style="color: #1a1a1a; margin-bottom: 20px; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-chart-line"></i> Daily Visits (Past 7 Days)
                        </h3>
                        <canvas id="dailyVisitsChart" style="max-height: 300px;"></canvas>
                    </div>

                    <!-- Common Complaints -->
                    <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                        <h3 style="color: #1a1a1a; margin-bottom: 20px; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-chart-pie"></i> Top 5 Common Complaints
                        </h3>
                        <canvas id="complaintsChart" style="max-height: 300px;"></canvas>
                    </div>

                    <!-- Visits by Department -->
                    <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                        <h3 style="color: #1a1a1a; margin-bottom: 20px; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-chart-bar"></i> Visits by Department
                        </h3>
                        <canvas id="deptChart" style="max-height: 300px;"></canvas>
                    </div>

                    <!-- Incidents -->
                    <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                        <h3 style="color: #1a1a1a; margin-bottom: 20px; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-triangle-exclamation"></i> Top 5 Incident Descriptions
                        </h3>
                        <canvas id="incidentChart" style="max-height: 300px;"></canvas>
                    </div>

                </div>

                <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                <script>
                    // Daily Visits Chart
                    new Chart(document.getElementById('dailyVisitsChart'), {
                        type: 'line',
                        data: {
                            labels: <?php echo json_encode(array_column($daily_visits, 'date')); ?>,
                            datasets: [{
                                label: 'Clinic Visits',
                                data: <?php echo json_encode(array_column($daily_visits, 'count')); ?>,
                                borderColor: '#667eea',
                                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                                borderWidth: 3,
                                tension: 0.4,
                                fill: true,
                                pointBackgroundColor: '#667eea',
                                pointBorderColor: '#fff',
                                pointBorderWidth: 2,
                                pointRadius: 5,
                                pointHoverRadius: 7
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: true,
                            plugins: {
                                legend: { 
                                    display: true,
                                    position: 'bottom',
                                    labels: {
                                        padding: 15,
                                        font: { size: 12 }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            }
                        }
                    });

                    // Common Complaints Chart
                    new Chart(document.getElementById('complaintsChart'), {
                        type: 'doughnut',
                        data: {
                            labels: <?php echo json_encode(array_column($complaints_data, 'chief_complaint')); ?>,
                            datasets: [{
                                data: <?php echo json_encode(array_column($complaints_data, 'count')); ?>,
                                backgroundColor: [
                                    '#667eea',
                                    '#f5576c',
                                    '#4ecdc4',
                                    '#feca57',
                                    '#00d2d3'
                                ],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: true,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 15,
                                        font: { size: 11 },
                                        usePointStyle: true,
                                        pointStyle: 'circle'
                                    }
                                }
                            }
                        }
                    });

                    // Department Chart with Color Coding
                    new Chart(document.getElementById('deptChart'), {
                        type: 'bar',
                        data: {
                            labels: <?php echo json_encode(array_column($dept_data, 'department')); ?>,
                            datasets: [{
                                label: 'Visits',
                                data: <?php echo json_encode(array_column($dept_data, 'count')); ?>,
                                backgroundColor: <?php echo json_encode($dept_colors); ?>,
                                borderRadius: 8,
                                barThickness: 40
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: true,
                            plugins: {
                                legend: { 
                                    display: true,
                                    position: 'bottom',
                                    labels: {
                                        generateLabels: function(chart) {
                                            return [
                                                { text: 'Computer Science', fillStyle: '#4ecdc4', strokeStyle: '#4ecdc4' },
                                                { text: 'Social Work', fillStyle: '#f5576c', strokeStyle: '#f5576c' },
                                                { text: 'Criminology', fillStyle: '#a29bfe', strokeStyle: '#a29bfe' },
                                                { text: 'Business Admin', fillStyle: '#feca57', strokeStyle: '#feca57' },
                                                { text: 'Education', fillStyle: '#667eea', strokeStyle: '#667eea' }
                                            ];
                                        },
                                        padding: 10,
                                        font: { size: 10 },
                                        usePointStyle: true,
                                        pointStyle: 'circle'
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                },
                                x: {
                                    ticks: {
                                        maxRotation: 0,
                                        minRotation: 0,
                                        font: { size: 10 }
                                    }
                                }
                            }
                        }
                    });

                    // Incidents Chart
                    new Chart(document.getElementById('incidentChart'), {
                        type: 'doughnut',
                        data: {
                            labels: <?php echo json_encode(array_column($incident_data, 'description')); ?>,
                            datasets: [{
                                data: <?php echo json_encode(array_column($incident_data, 'count')); ?>,
                                backgroundColor: [
                                    '#667eea',
                                    '#f5576c',
                                    '#4ecdc4',
                                    '#feca57',
                                    '#00d2d3'
                                ],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: true,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 15,
                                        font: { size: 11 },
                                        usePointStyle: true,
                                        pointStyle: 'circle'
                                    }
                                }
                            }
                        }
                    });
                </script>


            </div>
        </div>
    </div>
</body>

</html>

<style>
    .stat {
        flex: 1;
        min-width: 200px;
        padding: 20px;
        border-radius: 10px;
        color: white;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        transition: transform 0.3s ease;
    }

    .stat:hover {
        transform: translateY(-5px);
    }

    .stat h3 {
        font-size: 1rem;
        margin-bottom: 10px;
        opacity: 0.9;
    }

    .stat p {
        font-size: 2rem;
        font-weight: bold;
        margin: 0;
    }

    .stat i {
        margin-right: 10px;
    }
</style>
