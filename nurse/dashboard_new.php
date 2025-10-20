<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

// Fetch statistics
$total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM student_tbl"))['count'];
$total_records = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl"))['count'];
$total_medicines = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines_tbl WHERE quantity > 0"))['count'];
$total_incidents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM incident_report"))['count'];

// Today's statistics
$today_visits = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE DATE(record_datetime) = CURDATE()"))['count'];
$today_incidents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM incident_report WHERE DATE(created_at) = CURDATE()"))['count'];

// This week statistics
$week_visits = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE YEARWEEK(record_datetime, 1) = YEARWEEK(CURDATE(), 1)"))['count'];

// Pending medicine requests (for notification)
$pending_requests = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM medicine_requests WHERE status = 'pending'"))['count'];

// Low stock medicines (quantity <= 10)
$low_stock_query = "SELECT medicine_name, quantity FROM medicines_tbl WHERE quantity <= 10 AND quantity > 0 ORDER BY quantity ASC";
$low_stock_result = mysqli_query($conn, $low_stock_query);
$low_stock_count = mysqli_num_rows($low_stock_result);
$low_stock_medicines = [];
while ($row = mysqli_fetch_assoc($low_stock_result)) {
    $low_stock_medicines[] = $row;
}

// Out of stock medicines
$out_of_stock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines_tbl WHERE quantity = 0"))['count'];

// Recent activities (last 5)
$recent_activities_query = "
    SELECT 'Clinic Visit' as type, student_name as name, record_datetime as datetime, chief_complaint as details 
    FROM record_tbl 
    ORDER BY record_datetime DESC 
    LIMIT 5
";
$recent_activities = mysqli_query($conn, $recent_activities_query);

// Upcoming reminders
$reminders_query = "SELECT * FROM reminder_tbl WHERE reminder_status = 'new' ORDER BY reminder_timedate_sched ASC LIMIT 5";
$reminders_result = mysqli_query($conn, $reminders_query);
$reminders_count = mysqli_num_rows($reminders_result);

// Chart data - Last 7 days visits
$chart_data = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE DATE(record_datetime) = '$date'"))['count'];
    $chart_data[] = [
        'date' => date('M d', strtotime($date)),
        'count' => $count
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Nurse Dashboard | CKCM Clinic</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <?php include 'side_nav.php'; ?>

    <div class="main-content">
        <?php include 'header.php'; ?>

        <div class="content" style="overflow: auto; padding: 20px;">
            
            <!-- Welcome Section with Notifications -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; background: var(--color4); padding: 20px; border-radius: 10px;">
                <div>
                    <h1 style="color: var(--text-color); margin: 0 0 5px 0;">
                        <i class="fa-solid fa-house-medical"></i> Nurse Dashboard
                    </h1>
                    <p style="color: var(--text-color2); margin: 0;">
                        Welcome back, <?php echo $_SESSION['nurse_name']; ?>! Here's your clinic overview.
                    </p>
                </div>
                
                <!-- Notification Bells -->
                <div style="display: flex; gap: 15px; align-items: center;">
                    <!-- Medicine Requests Notification -->
                    <div class="notification-bell" onclick="showMedicineRequests()" title="Medicine Requests">
                        <i class="fa-solid fa-pills<?php echo ($pending_requests > 0) ? ' shake' : ''; ?>"></i>
                        <?php if ($pending_requests > 0): ?>
                            <span class="notification-badge"><?php echo $pending_requests; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Low Stock Warning -->
                    <div class="notification-bell warning" onclick="showLowStockAlert()" title="Low Stock Medicines">
                        <i class="fa-solid fa-triangle-exclamation<?php echo ($low_stock_count > 0) ? ' shake' : ''; ?>"></i>
                        <?php if ($low_stock_count > 0): ?>
                            <span class="notification-badge warning"><?php echo $low_stock_count; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Reminders Notification -->
                    <div class="notification-bell info" onclick="showReminders()" title="Reminders">
                        <i class="fa-solid fa-bell<?php echo ($reminders_count > 0) ? ' shake' : ''; ?>"></i>
                        <?php if ($reminders_count > 0): ?>
                            <span class="notification-badge info"><?php echo $reminders_count; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Stats Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                <!-- Total Students -->
                <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="stat-icon">
                        <i class="fa-solid fa-user-graduate"></i>
                    </div>
                    <div class="stat-details">
                        <h3>Total Students</h3>
                        <p class="stat-number"><?php echo $total_students; ?></p>
                    </div>
                </div>

                <!-- Total Records -->
                <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <div class="stat-icon">
                        <i class="fa-solid fa-clipboard-list"></i>
                    </div>
                    <div class="stat-details">
                        <h3>Total Records</h3>
                        <p class="stat-number"><?php echo $total_records; ?></p>
                    </div>
                </div>

                <!-- Available Medicines -->
                <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <div class="stat-icon">
                        <i class="fa-solid fa-pills"></i>
                    </div>
                    <div class="stat-details">
                        <h3>Medicines</h3>
                        <p class="stat-number"><?php echo $total_medicines; ?></p>
                        <small style="opacity: 0.9;"><?php echo $out_of_stock; ?> out of stock</small>
                    </div>
                </div>

                <!-- Total Incidents -->
                <div class="stat-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                    <div class="stat-icon">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div class="stat-details">
                        <h3>Incidents</h3>
                        <p class="stat-number"><?php echo $total_incidents; ?></p>
                    </div>
                </div>
            </div>

            <!-- Today's Activity Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 20px;">
                <div style="background: var(--color4); padding: 20px; border-radius: 10px; border-left: 4px solid #28a745;">
                    <h3 style="color: var(--text-color); margin: 0 0 10px 0; font-size: 1rem;">
                        <i class="fa-solid fa-calendar-day"></i> Today's Visits
                    </h3>
                    <p style="font-size: 2rem; font-weight: bold; color: #28a745; margin: 0;"><?php echo $today_visits; ?></p>
                    <small style="color: var(--text-color2);">Clinic visits today</small>
                </div>

                <div style="background: var(--color4); padding: 20px; border-radius: 10px; border-left: 4px solid #ffc107;">
                    <h3 style="color: var(--text-color); margin: 0 0 10px 0; font-size: 1rem;">
                        <i class="fa-solid fa-exclamation-circle"></i> Today's Incidents
                    </h3>
                    <p style="font-size: 2rem; font-weight: bold; color: #ffc107; margin: 0;"><?php echo $today_incidents; ?></p>
                    <small style="color: var(--text-color2);">Incidents reported today</small>
                </div>

                <div style="background: var(--color4); padding: 20px; border-radius: 10px; border-left: 4px solid #007bff;">
                    <h3 style="color: var(--text-color); margin: 0 0 10px 0; font-size: 1rem;">
                        <i class="fa-solid fa-chart-line"></i> This Week
                    </h3>
                    <p style="font-size: 2rem; font-weight: bold; color: #007bff; margin: 0;"><?php echo $week_visits; ?></p>
                    <small style="color: var(--text-color2);">Visits this week</small>
                </div>

                <div style="background: var(--color4); padding: 20px; border-radius: 10px; border-left: 4px solid #dc3545;">
                    <h3 style="color: var(--text-color); margin: 0 0 10px 0; font-size: 1rem;">
                        <i class="fa-solid fa-box-open"></i> Low Stock Alert
                    </h3>
                    <p style="font-size: 2rem; font-weight: bold; color: #dc3545; margin: 0;"><?php echo $low_stock_count; ?></p>
                    <small style="color: var(--text-color2);">Medicines running low</small>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px;">
                <!-- Visits Chart -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px;">
                    <h3 style="color: var(--text-color); margin: 0 0 15px 0;">
                        <i class="fa-solid fa-chart-area"></i> Clinic Visits (Last 7 Days)
                    </h3>
                    <canvas id="visitsChart"></canvas>
                </div>

                <!-- Quick Actions -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px;">
                    <h3 style="color: var(--text-color); margin: 0 0 15px 0;">
                        <i class="fa-solid fa-bolt"></i> Quick Actions
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <a href="records.php" style="padding: 12px; background: #667eea; color: white; border-radius: 5px; text-decoration: none; text-align: center; font-weight: 500;">
                            <i class="fa-solid fa-plus"></i> Add Clinic Record
                        </a>
                        <a href="students.php" style="padding: 12px; background: #f5576c; color: white; border-radius: 5px; text-decoration: none; text-align: center; font-weight: 500;">
                            <i class="fa-solid fa-user-plus"></i> Add Student
                        </a>
                        <a href="medicines.php" style="padding: 12px; background: #00f2fe; color: white; border-radius: 5px; text-decoration: none; text-align: center; font-weight: 500;">
                            <i class="fa-solid fa-pills"></i> Manage Medicines
                        </a>
                        <a href="incidents.php" style="padding: 12px; background: #ffc107; color: #333; border-radius: 5px; text-decoration: none; text-align: center; font-weight: 500;">
                            <i class="fa-solid fa-file-medical"></i> Report Incident
                        </a>
                        <a href="medicine_requests.php" style="padding: 12px; background: #28a745; color: white; border-radius: 5px; text-decoration: none; text-align: center; font-weight: 500;">
                            <i class="fa-solid fa-inbox"></i> Medicine Requests
                            <?php if ($pending_requests > 0): ?>
                                <span style="background: white; color: #28a745; padding: 2px 8px; border-radius: 10px; font-size: 0.85rem; margin-left: 5px;"><?php echo $pending_requests; ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Activities and Low Stock -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <!-- Recent Activities -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px;">
                    <h3 style="color: var(--text-color); margin: 0 0 15px 0;">
                        <i class="fa-solid fa-clock-rotate-left"></i> Recent Activities
                    </h3>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php if (mysqli_num_rows($recent_activities) > 0): ?>
                            <?php while ($activity = mysqli_fetch_assoc($recent_activities)): ?>
                                <div style="padding: 10px; border-bottom: 1px solid var(--border-color); display: flex; gap: 10px; align-items: start;">
                                    <div style="width: 40px; height: 40px; background: #667eea; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; flex-shrink: 0;">
                                        <i class="fa-solid fa-user-injured"></i>
                                    </div>
                                    <div style="flex: 1;">
                                        <strong style="color: var(--text-color);"><?php echo htmlspecialchars($activity['name']); ?></strong>
                                        <p style="margin: 2px 0; font-size: 0.9rem; color: var(--text-color2);"><?php echo htmlspecialchars($activity['details']); ?></p>
                                        <small style="color: var(--text-color2);"><?php echo date('M d, Y h:i A', strtotime($activity['datetime'])); ?></small>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: var(--text-color2); padding: 20px;">No recent activities</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Low Stock Medicines -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px;">
                    <h3 style="color: var(--text-color); margin: 0 0 15px 0;">
                        <i class="fa-solid fa-box-open"></i> Low Stock Medicines
                    </h3>
                    <div style="max-height: 300px; overflow-y: auto;">
                        <?php if (count($low_stock_medicines) > 0): ?>
                            <?php foreach ($low_stock_medicines as $medicine): ?>
                                <div style="padding: 10px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                                    <div>
                                        <strong style="color: var(--text-color);"><?php echo htmlspecialchars($medicine['medicine_name']); ?></strong>
                                    </div>
                                    <div>
                                        <span style="padding: 4px 12px; background: <?php echo $medicine['quantity'] <= 5 ? '#dc3545' : '#ffc107'; ?>; color: white; border-radius: 15px; font-size: 0.85rem; font-weight: bold;">
                                            <?php echo $medicine['quantity']; ?> left
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: var(--text-color2); padding: 20px;">
                                <i class="fa-solid fa-check-circle" style="font-size: 48px; color: #28a745; display: block; margin-bottom: 10px;"></i>
                                All medicines are well stocked!
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
    // Visits Chart
    const ctx = document.getElementById('visitsChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($chart_data, 'date')); ?>,
            datasets: [{
                label: 'Clinic Visits',
                data: <?php echo json_encode(array_column($chart_data, 'count')); ?>,
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#667eea',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    display: false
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

    // Show Medicine Requests
    function showMedicineRequests() {
        <?php if ($pending_requests > 0): ?>
            Swal.fire({
                title: 'Medicine Requests',
                html: '<p>You have <strong><?php echo $pending_requests; ?></strong> pending medicine request(s).</p>',
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'View Requests',
                cancelButtonText: 'Later',
                confirmButtonColor: '#667eea'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'medicine_requests.php';
                }
            });
        <?php else: ?>
            Swal.fire({
                title: 'No Pending Requests',
                text: 'All medicine requests have been processed.',
                icon: 'success',
                confirmButtonColor: '#28a745'
            });
        <?php endif; ?>
    }

    // Show Low Stock Alert
    function showLowStockAlert() {
        <?php if ($low_stock_count > 0): ?>
            let medicinesList = '<ul style="text-align: left; max-height: 200px; overflow-y: auto;">';
            <?php foreach ($low_stock_medicines as $med): ?>
                medicinesList += '<li><strong><?php echo htmlspecialchars($med['medicine_name']); ?></strong>: <span style="color: <?php echo $med['quantity'] <= 5 ? '#dc3545' : '#ffc107'; ?>; font-weight: bold;"><?php echo $med['quantity']; ?> left</span></li>';
            <?php endforeach; ?>
            medicinesList += '</ul>';
            
            Swal.fire({
                title: 'Low Stock Warning!',
                html: '<p><?php echo $low_stock_count; ?> medicine(s) are running low:</p>' + medicinesList,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Manage Medicines',
                cancelButtonText: 'Later',
                confirmButtonColor: '#ffc107'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'medicines.php';
                }
            });
        <?php else: ?>
            Swal.fire({
                title: 'All Good!',
                text: 'All medicines are well stocked.',
                icon: 'success',
                confirmButtonColor: '#28a745'
            });
        <?php endif; ?>
    }

    // Show Reminders
    function showReminders() {
        <?php if ($reminders_count > 0): ?>
            Swal.fire({
                title: 'Reminders',
                html: '<p>You have <strong><?php echo $reminders_count; ?></strong> reminder(s).</p>',
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: 'View Reminders',
                cancelButtonText: 'Later',
                confirmButtonColor: '#667eea'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'reminders.php';
                }
            });
        <?php else: ?>
            Swal.fire({
                title: 'No Reminders',
                text: 'You have no pending reminders.',
                icon: 'info',
                confirmButtonColor: '#667eea'
            });
        <?php endif; ?>
    }
    </script>

    <style>
    /* Stat Cards */
    .stat-card {
        padding: 20px;
        border-radius: 10px;
        color: white;
        display: flex;
        align-items: center;
        gap: 15px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        transition: transform 0.3s;
    }

    .stat-card:hover {
        transform: translateY(-5px);
    }

    .stat-icon {
        font-size: 2.5rem;
        opacity: 0.9;
    }

    .stat-details h3 {
        margin: 0 0 5px 0;
        font-size: 0.9rem;
        opacity: 0.9;
        font-weight: normal;
    }

    .stat-number {
        font-size: 2rem;
        font-weight: bold;
        margin: 0;
    }

    /* Notification Bells */
    .notification-bell {
        position: relative;
        width: 50px;
        height: 50px;
        background: var(--color4);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s;
        border: 2px solid var(--border-color);
    }

    .notification-bell:hover {
        background: var(--color1);
        border-color: var(--color1);
        transform: scale(1.1);
    }

    .notification-bell:hover i {
        color: white;
    }

    .notification-bell i {
        font-size: 1.5rem;
        color: var(--text-color);
        transition: color 0.3s;
    }

    .notification-bell.warning {
        border-color: #ffc107;
    }

    .notification-bell.warning:hover {
        background: #ffc107;
    }

    .notification-bell.info {
        border-color: #007bff;
    }

    .notification-bell.info:hover {
        background: #007bff;
    }

    .notification-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        background: #dc3545;
        color: white;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: bold;
        border: 2px solid white;
    }

    .notification-badge.warning {
        background: #ffc107;
    }

    .notification-badge.info {
        background: #007bff;
    }

    /* Shake Animation */
    @keyframes shake {
        0%, 100% { transform: rotate(0deg); }
        10%, 30%, 50%, 70%, 90% { transform: rotate(-10deg); }
        20%, 40%, 60%, 80% { transform: rotate(10deg); }
    }

    .shake {
        animation: shake 2s infinite;
        transform-origin: center;
    }

    /* Scrollbar */
    ::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }

    ::-webkit-scrollbar-track {
        background: var(--color4);
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb {
        background: var(--color1);
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: var(--color3);
    }
    </style>
</body>
</html>
