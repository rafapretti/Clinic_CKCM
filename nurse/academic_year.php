<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'add_year') {
            // Check if there's already an active academic year
            $check_active = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM academic_year WHERE status = 'active'");
            $active_row = mysqli_fetch_assoc($check_active);
            
            if ($active_row['cnt'] > 0) {
                $error_msg = "Cannot add new academic year! There is already an active academic year. Please end the current year first.";
            } else {
                $year_name = mysqli_real_escape_string($conn, $_POST['year_name']);
                $start_date = mysqli_real_escape_string($conn, $_POST['start_date']);
                $end_date = mysqli_real_escape_string($conn, $_POST['end_date']);
                
                // Always set status to 'active' when adding a new year
                $status = 'active';
                
                $sql = "INSERT INTO academic_year (year_name, start_date, end_date, status) VALUES ('$year_name', '$start_date', '$end_date', '$status')";
                
                if (mysqli_query($conn, $sql)) {
                    $success_msg = "Academic year added successfully and set as active!";
                } else {
                    $error_msg = "Error: " . mysqli_error($conn);
                }
            }
        }
        
        if ($action === 'set_active') {
            $year_id = (int)$_POST['year_id'];
            
            // Set all years to ended/upcoming
            mysqli_query($conn, "UPDATE academic_year SET status = 'ended' WHERE status = 'active'");
            
            // Set selected year to active
            mysqli_query($conn, "UPDATE academic_year SET status = 'active' WHERE academic_year_id = $year_id");
            
            $success_msg = "Academic year activated successfully!";
        }
        
        if ($action === 'delete_year') {
            $year_id = (int)$_POST['year_id'];
            
            // Check if year has archives
            $check = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM archived_students WHERE academic_year_id = $year_id");
            $row = mysqli_fetch_assoc($check);
            
            if ($row['cnt'] > 0) {
                $error_msg = "Cannot delete academic year with existing archives!";
            } else {
                mysqli_query($conn, "DELETE FROM academic_year WHERE academic_year_id = $year_id");
                $success_msg = "Academic year deleted successfully!";
            }
        }
    }
}

// Fetch all academic years
$years_query = "SELECT * FROM academic_year ORDER BY start_date DESC";
$years_result = mysqli_query($conn, $years_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Academic Year Management | CKCM Clinic</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <script src="../js/sweetalert.js"></script>
</head>
<body>
    <?php include 'side_nav.php'; ?>
    
    <div class="main-content">
        <?php include 'header.php'; ?>
        
        <div class="content" style="padding: 20px;">
            <div class="page-header" style="margin-bottom: 30px;">
                <h1><i class="fa-solid fa-calendar-days"></i> Academic Year Management</h1>
                <p>Manage academic years, set active periods, and process year-end archiving</p>
            </div>

            <?php if (isset($success_msg)): ?>
                <script>
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: '<?php echo $success_msg; ?>',
                        confirmButtonColor: '#EB5704'
                    });
                </script>
            <?php endif; ?>

            <?php if (isset($error_msg)): ?>
                <script>
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: '<?php echo $error_msg; ?>',
                        confirmButtonColor: '#EB5704'
                    });
                </script>
            <?php endif; ?>

            <!-- Add New Academic Year Form -->
            <div class="card" style="margin-bottom: 30px; padding: 25px; background: var(--background-color); border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <h3 style="margin-bottom: 20px; color: var(--color1);"><i class="fa-solid fa-plus-circle"></i> Add New Academic Year</h3>
                <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <input type="hidden" name="action" value="add_year">
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Year Name</label>
                        <input type="text" name="year_name" placeholder="e.g., 2025-2026" required 
                               style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 5px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">Start Date</label>
                        <input type="date" name="start_date" required 
                               style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 5px;">
                    </div>
                    <div>
                        <label style="display: block; margin-bottom: 5px; font-weight: 600;">End Date</label>
                        <input type="date" name="end_date" required 
                               style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 5px;">
                    </div>
                    <div style="display: flex; align-items: flex-end;">
                        <button type="submit" class="btn-primary" 
                                style="width: 100%; padding: 10px 20px; background: var(--color1); color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: 600;">
                            <i class="fa-solid fa-plus"></i> Add Year
                        </button>
                    </div>
                </form>
            </div>

            <!-- Academic Years Table -->
            <div class="card" style="padding: 25px; background: var(--background-color); border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <h3 style="margin-bottom: 20px; color: var(--color1);"><i class="fa-solid fa-list"></i> Academic Years</h3>
                <div style="overflow-x: auto;">
                    <table class="data-table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: var(--color3b); color: white;">
                                <th style="padding: 12px; text-align: left;">Year Name</th>
                                <th style="padding: 12px; text-align: left;">Start Date</th>
                                <th style="padding: 12px; text-align: left;">End Date</th>
                                <th style="padding: 12px; text-align: center;">Status</th>
                                <th style="padding: 12px; text-align: center;">Countdown</th>
                                <th style="padding: 12px; text-align: center;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($year = mysqli_fetch_assoc($years_result)): ?>
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <td style="padding: 12px; font-weight: 600;"><?php echo htmlspecialchars($year['year_name']); ?></td>
                                    <td style="padding: 12px;"><?php echo date('M d, Y', strtotime($year['start_date'])); ?></td>
                                    <td style="padding: 12px;"><?php echo date('M d, Y', strtotime($year['end_date'])); ?></td>
                                    <td style="padding: 12px; text-align: center;">
                                        <?php
                                        $badge_color = $year['status'] === 'active' ? '#28a745' : ($year['status'] === 'upcoming' ? '#007bff' : '#6c757d');
                                        ?>
                                        <span style="padding: 5px 15px; background: <?php echo $badge_color; ?>; color: white; border-radius: 20px; font-size: 0.9rem; font-weight: 600;">
                                            <?php echo ucfirst($year['status']); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px; text-align: center;">
                                        <?php
                                        $end_date = strtotime($year['end_date']);
                                        $today = strtotime(date('Y-m-d'));
                                        $days_left = floor(($end_date - $today) / (60 * 60 * 24));
                                        
                                        if ($year['status'] === 'active') {
                                            if ($days_left > 0) {
                                                echo '<span style="color: var(--color1); font-weight: 600; font-size: 1.1rem;">' . $days_left . ' days left</span>';
                                            } elseif ($days_left == 0) {
                                                echo '<span style="color: #FFA500; font-weight: 600;">Ends today</span>';
                                            } else {
                                                echo '<span style="color: #dc3545; font-weight: 600;">Overdue</span>';
                                            }
                                        } else {
                                            echo '<span style="color: #999;">—</span>';
                                        }
                                        ?>
                                    </td>
                                    <td style="padding: 12px; text-align: center;">
                                        <?php if ($year['status'] !== 'active'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="set_active">
                                                <input type="hidden" name="year_id" value="<?php echo $year['academic_year_id']; ?>">
                                                <button type="submit" class="btn-action" 
                                                        style="padding: 6px 12px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; margin-right: 5px;">
                                                    <i class="fa-solid fa-check"></i> Set Active
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <?php if ($year['status'] === 'active'): ?>
                                            <button onclick="processYearEnd(<?php echo $year['academic_year_id']; ?>, '<?php echo $year['year_name']; ?>')" 
                                                    class="btn-action" 
                                                    style="padding: 6px 12px; background: var(--color1); color: white; border: none; border-radius: 5px; cursor: pointer;">
                                                <i class="fa-solid fa-archive"></i> End Year & Archive
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        function processYearEnd(yearId, yearName) {
            Swal.fire({
                title: 'End Academic Year?',
                html: `
                    <p>This will:</p>
                    <ul style="text-align: left; margin: 20px auto; max-width: 400px;">
                        <li>Promote all students to next year level</li>
                        <li>Graduate 4th year students</li>
                        <li>Archive all records from ${yearName}</li>
                        <li>Set year status to "Ended"</li>
                    </ul>
                    <p><strong>This action cannot be undone!</strong></p>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EB5704',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Process Year End',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading
                    Swal.fire({
                        title: 'Processing...',
                        html: 'Please wait while we process the year-end archiving.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Process year end
                    fetch('process_year_end.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'year_id=' + yearId
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Year End Processed!',
                                html: `
                                    <p>${data.message}</p>
                                    <ul style="text-align: left; margin: 20px auto; max-width: 400px;">
                                        <li>Students promoted: ${data.promoted}</li>
                                        <li>Students graduated: ${data.graduated}</li>
                                        <li>Records archived: ${data.records_archived}</li>
                                    </ul>
                                `,
                                confirmButtonColor: '#EB5704'
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: data.message,
                                confirmButtonColor: '#EB5704'
                            });
                        }
                    })
                    .catch(error => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'An error occurred while processing year end.',
                            confirmButtonColor: '#EB5704'
                        });
                    });
                }
            });
        }
    </script>
</body>
</html>