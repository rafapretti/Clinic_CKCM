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
    <title>Admin | System Reports CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
</head>

<body>
    <?php include 'side_nav.php'; ?>
    <div class="main-content">
        <?php include 'header.php'; ?>
        <div class="content" style="overflow: auto; padding: 20px;">
            <div style="background: var(--color4); padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                <h1 style="color: var(--text-color); margin-bottom: 10px;">
                    <i class="fa-solid fa-chart-column"></i> System Reports
                </h1>
                <p style="color: var(--text-color2); margin-bottom: 0;">
                    <i class="fa-solid fa-info-circle"></i> Generate comprehensive reports for administrative oversight and decision-making.
                </p>
            </div>

            <?php
            // Get current date info
            $current_month = date('F Y');
            $current_year = date('Y');
            
            // Fetch statistics for reports
            $total_students = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM student_tbl"))['count'];
            $total_records = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl"))['count'];
            $total_incidents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM incident_report"))['count'];
            $total_medicines = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines_tbl"))['count'];
            
            // This month stats
            $month_records = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE MONTH(record_datetime) = MONTH(CURDATE()) AND YEAR(record_datetime) = YEAR(CURDATE())"))['count'];
            $month_incidents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM incident_report WHERE MONTH(incident_date) = MONTH(CURDATE()) AND YEAR(incident_date) = YEAR(CURDATE())"))['count'];
            
            // This year stats
            $year_records = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl WHERE YEAR(record_datetime) = YEAR(CURDATE())"))['count'];
            $year_incidents = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM incident_report WHERE YEAR(incident_date) = YEAR(CURDATE())"))['count'];
            ?>

            <!-- Report Categories -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px;">
                
                <!-- Monthly Summary Report -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px; border-left: 4px solid #667eea;">
                    <h3 style="color: var(--text-color); margin-bottom: 15px;">
                        <i class="fa-solid fa-calendar-days"></i> Monthly Summary Report
                    </h3>
                    <p style="color: var(--text-color2); font-size: 0.9rem; margin-bottom: 15px;">
                        Comprehensive overview of all clinic activities for <?php echo $current_month; ?>.
                    </p>
                    <div style="margin-bottom: 15px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span style="color: var(--text-color2);">Clinic Visits:</span>
                            <strong style="color: var(--text-color);"><?php echo $month_records; ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-color2);">Incidents:</span>
                            <strong style="color: var(--text-color);"><?php echo $month_incidents; ?></strong>
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <a href="generate_document.php?type=monthly" style="flex: 1; padding: 10px; background: #667eea; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; text-align: center; display: block;">
                            <i class="fa-solid fa-file-word"></i> Generate Document
                        </a>
                        <a href="export_csv.php?type=records&month=current" style="flex: 1; padding: 10px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; text-align: center; display: block;">
                            <i class="fa-solid fa-file-csv"></i> CSV
                        </a>
                    </div>
                </div>

                <!-- Annual Report -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px; border-left: 4px solid #f5576c;">
                    <h3 style="color: var(--text-color); margin-bottom: 15px;">
                        <i class="fa-solid fa-calendar-year"></i> Annual Health Report
                    </h3>
                    <p style="color: var(--text-color2); font-size: 0.9rem; margin-bottom: 15px;">
                        Year-end summary of all health services for <?php echo $current_year; ?>.
                    </p>
                    <div style="margin-bottom: 15px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span style="color: var(--text-color2);">Total Visits:</span>
                            <strong style="color: var(--text-color);"><?php echo $year_records; ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-color2);">Total Incidents:</span>
                            <strong style="color: var(--text-color);"><?php echo $year_incidents; ?></strong>
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <a href="generate_document.php?type=annual" style="flex: 1; padding: 10px; background: #f5576c; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; text-align: center; display: block;">
                            <i class="fa-solid fa-file-word"></i> Generate Document
                        </a>
                        <a href="export_csv.php?type=records&year=current" style="flex: 1; padding: 10px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; text-align: center; display: block;">
                            <i class="fa-solid fa-file-csv"></i> CSV
                        </a>
                    </div>
                </div>

                <!-- Student Health Summary -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px; border-left: 4px solid #00f2fe;">
                    <h3 style="color: var(--text-color); margin-bottom: 15px;">
                        <i class="fa-solid fa-user-graduate"></i> Student Health Summary
                    </h3>
                    <p style="color: var(--text-color2); font-size: 0.9rem; margin-bottom: 15px;">
                        Overview of student health records and visit history.
                    </p>
                    <div style="margin-bottom: 15px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span style="color: var(--text-color2);">Total Students:</span>
                            <strong style="color: var(--text-color);"><?php echo $total_students; ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-color2);">Total Records:</span>
                            <strong style="color: var(--text-color);"><?php echo $total_records; ?></strong>
                        </div>
                    </div>
                    <a href="export_csv.php?type=students" style="width: 100%; padding: 10px; background: #00f2fe; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; text-align: center; display: block;">
                        <i class="fa-solid fa-file-excel"></i> Export to Excel
                    </a>
                </div>

                <!-- Medicine Usage Report -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px; border-left: 4px solid #fee140;">
                    <h3 style="color: var(--text-color); margin-bottom: 15px;">
                        <i class="fa-solid fa-pills"></i> Medicine Usage Report
                    </h3>
                    <p style="color: var(--text-color2); font-size: 0.9rem; margin-bottom: 15px;">
                        Track medicine inventory, usage, and stock levels.
                    </p>
                    <div style="margin-bottom: 15px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span style="color: var(--text-color2);">Total Medicines:</span>
                            <strong style="color: var(--text-color);"><?php echo $total_medicines; ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-color2);">Low Stock Items:</span>
                            <strong style="color: var(--text-color);">
                                <?php echo mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines_tbl WHERE stocks <= 10"))['count']; ?>
                            </strong>
                        </div>
                    </div>
                    <a href="export_csv.php?type=medicines" style="width: 100%; padding: 10px; background: #fee140; color: #333; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; text-align: center; display: block;">
                        <i class="fa-solid fa-file-excel"></i> Export to Excel
                    </a>
                </div>

            </div>

        </div>
    </div>

</body>
</html>
