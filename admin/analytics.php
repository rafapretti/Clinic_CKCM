<?php
require '../config/db_connect.php';
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$is_nurse = isset($_SESSION['nurse_logged_in']) && $_SESSION['nurse_logged_in'] === true;
if ($is_nurse) {
    header("Location: ../nurse/dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Admin | Analytics CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <?php include 'side_nav.php'; ?>
    <div class="main-content">
        <?php include 'header.php'; ?>
        <div class="content" style="overflow: auto; padding: 20px;">
            <div style="background: var(--color4); padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                <h1 style="color: var(--text-color); margin-bottom: 10px;">
                    <i class="fa-solid fa-chart-pie"></i> System Analytics
                </h1>
                <p style="color: var(--text-color2); margin-bottom: 0;">
                    <i class="fa-solid fa-info-circle"></i> Visual data analysis with interactive charts for trend identification and decision-making.
                </p>
            </div>

            <?php
            // Fetch data for charts
            
            // 1. Clinic visits by month (last 6 months)
            $months_data = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = date('Y-m', strtotime("-$i months"));
                $count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE DATE_FORMAT(record_datetime, '%Y-%m') = '$month'"))['count'];
                $months_data[] = [
                    'month' => date('M Y', strtotime("-$i months")),
                    'count' => $count
                ];
            }
            
            // 2. Top 5 common complaints
            $complaints_query = "SELECT chief_complaint, COUNT(*) as count FROM record_tbl WHERE chief_complaint IS NOT NULL AND chief_complaint != '' GROUP BY chief_complaint ORDER BY count DESC LIMIT 5";
            $complaints_result = mysqli_query($conn, $complaints_query);
            $complaints_data = [];
            while ($row = mysqli_fetch_assoc($complaints_result)) {
                $complaints_data[] = $row;
            }
            
            // 3. Visits by department with color coding
            $dept_query = "SELECT s.department, COUNT(r.record_id) as count FROM record_tbl r LEFT JOIN student_tbl s ON r.student_id = s.student_id WHERE s.department IS NOT NULL GROUP BY s.department ORDER BY count DESC LIMIT 5";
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
            
            while ($row = mysqli_fetch_assoc($dept_result)) {
                $dept_data[] = $row;
                $dept_colors[] = getDepartmentColor($row['department']);
            }
            
            // 4. Incidents by description (top 5)
            $incident_query = "SELECT description, COUNT(*) as count FROM incident_report WHERE description IS NOT NULL AND description != '' GROUP BY description ORDER BY count DESC LIMIT 5";
            $incident_result = mysqli_query($conn, $incident_query);
            $incident_data = [];
            while ($row = mysqli_fetch_assoc($incident_result)) {
                // Truncate long descriptions for chart labels
                $description = strlen($row['description']) > 30 ? substr($row['description'], 0, 30) . '...' : $row['description'];
                $incident_data[] = [
                    'description' => $description,
                    'count' => $row['count']
                ];
            }
            ?>

            <!-- Charts Grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(450px, 1fr)); gap: 20px; margin-bottom: 20px;">
                
                <!-- Clinic Visits Trend -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px;">
                    <h3 style="color: var(--text-color); margin-bottom: 15px;">
                        <i class="fa-solid fa-chart-line"></i> Clinic Visits Trend (Last 6 Months)
                    </h3>
                    <canvas id="visitsChart"></canvas>
                </div>

                <!-- Common Complaints -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px;">
                    <h3 style="color: var(--text-color); margin-bottom: 15px;">
                        <i class="fa-solid fa-chart-pie"></i> Top 5 Common Complaints
                    </h3>
                    <canvas id="complaintsChart"></canvas>
                </div>

                <!-- Visits by Department -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px;">
                    <h3 style="color: var(--text-color); margin-bottom: 15px;">
                        <i class="fa-solid fa-chart-bar"></i> Visits by Department
                    </h3>
                    <canvas id="departmentChart"></canvas>
                </div>

                <!-- Incidents by Description -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px;">
                    <h3 style="color: var(--text-color); margin-bottom: 15px;">
                        <i class="fa-solid fa-chart-pie"></i> Top 5 Incident Descriptions
                    </h3>
                    <canvas id="incidentChart"></canvas>
                </div>

            </div>

        </div>
    </div>

    <script>
    // Chart colors
    const colors = {
        primary: '#667eea',
        secondary: '#f5576c',
        success: '#28a745',
        warning: '#ffc107',
        info: '#00f2fe',
        purple: '#764ba2',
        orange: '#ff7f32'
    };

    // 1. Clinic Visits Trend Chart
    const visitsCtx = document.getElementById('visitsChart').getContext('2d');
    new Chart(visitsCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($months_data, 'month')); ?>,
            datasets: [{
                label: 'Clinic Visits',
                data: <?php echo json_encode(array_column($months_data, 'count')); ?>,
                borderColor: colors.primary,
                backgroundColor: colors.primary + '20',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: true }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // 2. Common Complaints Chart
    const complaintsCtx = document.getElementById('complaintsChart').getContext('2d');
    new Chart(complaintsCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_column($complaints_data, 'chief_complaint')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($complaints_data, 'count')); ?>,
                backgroundColor: [colors.primary, colors.secondary, colors.success, colors.warning, colors.info]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // 3. Department Chart with Color Coding
    const deptCtx = document.getElementById('departmentChart').getContext('2d');
    new Chart(deptCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_column($dept_data, 'department')); ?>,
            datasets: [{
                label: 'Visits',
                data: <?php echo json_encode(array_column($dept_data, 'count')); ?>,
                backgroundColor: <?php echo json_encode($dept_colors); ?>
            }]
        },
        options: {
            responsive: true,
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
                        font: { size: 11 },
                        usePointStyle: true,
                        pointStyle: 'circle'
                    }
                }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // 4. Incidents Chart (by Description)
    const incidentCtx = document.getElementById('incidentChart').getContext('2d');
    new Chart(incidentCtx, {
        type: 'pie',
        data: {
            labels: <?php echo json_encode(array_column($incident_data, 'description')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($incident_data, 'count')); ?>,
                backgroundColor: [colors.warning, colors.secondary, colors.primary, colors.success, colors.info]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { 
                    position: 'bottom',
                    labels: {
                        font: { size: 10 },
                        padding: 10
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.parsed + ' incidents';
                        }
                    }
                }
            }
        }
    });
    </script>
</body>
</html>
