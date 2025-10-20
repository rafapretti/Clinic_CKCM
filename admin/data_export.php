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
    <title>Admin | Data Export CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
</head>

<body>
    <?php include 'side_nav.php'; ?>
    <div class="main-content">
        <?php include 'header.php'; ?>
        <div class="content" style="overflow: auto; padding: 20px;">
            <div style="background: var(--color4); padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                <h1 style="color: var(--text-color); margin-bottom: 10px;">
                    <i class="fa-solid fa-download"></i> Data Export & Backup
                </h1>
                <p style="color: var(--text-color2); margin-bottom: 0;">
                    <i class="fa-solid fa-info-circle"></i> Export system data for backup, analysis, or migration purposes.
                </p>
            </div>

            <?php
            // Get counts for export preview
            $student_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM student_tbl"))['count'];
            $record_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM record_tbl"))['count'];
            $incident_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM incident_report"))['count'];
            $medicine_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM medicines_tbl"))['count'];
            ?>

            <!-- Export Options Grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px;">
                
                <!-- Student Data Export -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px; border-left: 4px solid #667eea;">
                    <h3 style="color: var(--text-color); margin-bottom: 15px;">
                        <i class="fa-solid fa-user-graduate"></i> Student Data
                    </h3>
                    <p style="color: var(--text-color2); font-size: 0.9rem; margin-bottom: 15px;">
                        Export all student information including personal details, contact info, and department.
                    </p>
                    <div style="margin-bottom: 15px; padding: 10px; background: var(--background-color1); border-radius: 5px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-color2);">Total Records:</span>
                            <strong style="color: var(--text-color);"><?php echo $student_count; ?></strong>
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <a href="export_csv.php?type=students" style="flex: 1; padding: 10px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; text-align: center; display: block;">
                            <i class="fa-solid fa-file-csv"></i> CSV
                        </a>
                        <button onclick="exportData('students', 'excel')" style="flex: 1; padding: 10px; background: #217346; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">
                            <i class="fa-solid fa-file-excel"></i> Excel
                        </button>
                    </div>
                </div>

                <!-- Clinic Records Export -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px; border-left: 4px solid #f5576c;">
                    <h3 style="color: var(--text-color); margin-bottom: 15px;">
                        <i class="fa-solid fa-clipboard"></i> Clinic Records
                    </h3>
                    <p style="color: var(--text-color2); font-size: 0.9rem; margin-bottom: 15px;">
                        Export all clinic visit records including complaints, treatments, and medicines.
                    </p>
                    <div style="margin-bottom: 15px; padding: 10px; background: var(--background-color1); border-radius: 5px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-color2);">Total Records:</span>
                            <strong style="color: var(--text-color);"><?php echo $record_count; ?></strong>
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <a href="export_csv.php?type=records" style="flex: 1; padding: 10px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; text-align: center; display: block;">
                            <i class="fa-solid fa-file-csv"></i> CSV
                        </a>
                        <button onclick="exportData('records', 'excel')" style="flex: 1; padding: 10px; background: #217346; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">
                            <i class="fa-solid fa-file-excel"></i> Excel
                        </button>
                    </div>
                </div>

                <!-- Incident Reports Export -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px; border-left: 4px solid #ffc107;">
                    <h3 style="color: var(--text-color); margin-bottom: 15px;">
                        <i class="fa-solid fa-triangle-exclamation"></i> Incident Reports
                    </h3>
                    <p style="color: var(--text-color2); font-size: 0.9rem; margin-bottom: 15px;">
                        Export all incident reports for safety audits and compliance documentation.
                    </p>
                    <div style="margin-bottom: 15px; padding: 10px; background: var(--background-color1); border-radius: 5px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-color2);">Total Records:</span>
                            <strong style="color: var(--text-color);"><?php echo $incident_count; ?></strong>
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <a href="export_csv.php?type=incidents" style="flex: 1; padding: 10px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; text-align: center; display: block;">
                            <i class="fa-solid fa-file-csv"></i> CSV
                        </a>
                        <button onclick="exportData('incidents', 'excel')" style="flex: 1; padding: 10px; background: #217346; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">
                            <i class="fa-solid fa-file-excel"></i> Excel
                        </button>
                    </div>
                </div>

                <!-- Medicine Inventory Export -->
                <div style="background: var(--color4); padding: 20px; border-radius: 10px; border-left: 4px solid #00f2fe;">
                    <h3 style="color: var(--text-color); margin-bottom: 15px;">
                        <i class="fa-solid fa-pills"></i> Medicine Inventory
                    </h3>
                    <p style="color: var(--text-color2); font-size: 0.9rem; margin-bottom: 15px;">
                        Export medicine inventory data including stock levels and descriptions.
                    </p>
                    <div style="margin-bottom: 15px; padding: 10px; background: var(--background-color1); border-radius: 5px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-color2);">Total Records:</span>
                            <strong style="color: var(--text-color);"><?php echo $medicine_count; ?></strong>
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <a href="export_csv.php?type=medicines" style="flex: 1; padding: 10px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; text-decoration: none; text-align: center; display: block;">
                            <i class="fa-solid fa-file-csv"></i> CSV
                        </a>
                        <button onclick="exportData('medicines', 'excel')" style="flex: 1; padding: 10px; background: #217346; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">
                            <i class="fa-solid fa-file-excel"></i> Excel
                        </button>
                    </div>
                </div>

            </div>

            <!-- Database Backup -->
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 10px; color: white; margin-bottom: 20px;">
                <h2 style="margin: 0 0 15px 0;">
                    <i class="fa-solid fa-database"></i> Complete Database Backup
                </h2>
                <p style="margin: 0 0 20px 0; opacity: 0.9;">
                    Create a complete backup of the entire database including all tables and data. Recommended for disaster recovery and system migration.
                </p>
                <button onclick="backupDatabase()" style="padding: 12px 30px; background: white; color: #667eea; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 1rem;">
                    <i class="fa-solid fa-download"></i> Create Full Backup
                </button>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    function exportData(type, format) {
        const typeNames = {
            'students': 'Student Data',
            'records': 'Clinic Records',
            'incidents': 'Incident Reports',
            'medicines': 'Medicine Inventory'
        };
        
        Swal.fire({
            title: `Export ${typeNames[type]}`,
            text: `This will export all ${typeNames[type].toLowerCase()} to ${format.toUpperCase()} format.`,
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: `Export ${format.toUpperCase()}`,
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#28a745'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Exporting...',
                    text: 'Please wait while we prepare your file.',
                    icon: 'info',
                    showConfirmButton: false,
                    timer: 2000
                }).then(() => {
                    Swal.fire('Success!', `${typeNames[type]} exported successfully. (Feature in development - actual file download will be implemented)`, 'success');
                });
            }
        });
    }

    function backupDatabase() {
        Swal.fire({
            title: 'Create Database Backup',
            text: 'This will create a complete SQL backup of the entire database. This may take a few moments.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Create Backup',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#667eea'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Creating Backup...',
                    text: 'Please wait while we backup the database.',
                    icon: 'info',
                    showConfirmButton: false,
                    timer: 3000
                }).then(() => {
                    Swal.fire('Success!', 'Database backup created successfully. (Feature in development - actual SQL file download will be implemented)', 'success');
                });
            }
        });
    }
    </script>
</body>
</html>
