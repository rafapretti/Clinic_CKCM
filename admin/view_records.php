<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

// Check if this is actually an admin (not a nurse)
$is_nurse = isset($_SESSION['nurse_logged_in']) && $_SESSION['nurse_logged_in'] === true;
if ($is_nurse) {
    header("Location: ../nurse/records.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Admin | View Clinic Records CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <?php include 'side_nav.php'; ?>

    <div class="main-content">
        <?php include 'header.php'; ?>

        <div class="content" style="overflow: auto; padding: 20px;">
            <div style="background: var(--color4); padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                <h1 style="color: var(--text-color); margin-bottom: 10px;">
                    <i class="fa-solid fa-clipboard"></i> Clinic Records Overview (Read-Only)
                </h1>
                <p style="color: var(--text-color2); margin-bottom: 0;">
                    <i class="fa-solid fa-info-circle"></i> View all clinic visit records for administrative oversight.
                </p>
            </div>

            <?php
            // Get filter values
            $filter_date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
            $filter_date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
            $search = isset($_GET['search']) ? $_GET['search'] : '';

            // Build query with proper escaping
            $date_from_escaped = mysqli_real_escape_string($conn, $filter_date_from);
            $date_to_escaped = mysqli_real_escape_string($conn, $filter_date_to);
            
            $query = "SELECT r.*, s.first_name, s.last_name, s.department, s.year_level 
                      FROM record_tbl r 
                      LEFT JOIN student_tbl s ON r.student_id = s.student_id 
                      WHERE DATE(r.record_datetime) BETWEEN '$date_from_escaped' AND '$date_to_escaped'";
            
            if ($search) {
                $search_term = mysqli_real_escape_string($conn, $search);
                $query .= " AND (s.student_id LIKE '%$search_term%' OR s.first_name LIKE '%$search_term%' OR s.last_name LIKE '%$search_term%')";
            }
            
            $query .= " ORDER BY r.record_datetime DESC, r.record_id DESC";
            
            $records_result = mysqli_query($conn, $query);
            
            if (!$records_result) {
                die("Query failed: " . mysqli_error($conn));
            }
            
            $total_records = mysqli_num_rows($records_result);
            ?>

            <!-- Filters -->
            <div style="background: var(--color4); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: end;">
                    <div style="flex: 1; min-width: 200px;">
                        <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">
                            <i class="fa-solid fa-search"></i> Search Student
                        </label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Student ID or Name..." 
                               style="width: 100%; padding: 8px; border-radius: 5px; border: 1px solid var(--border-color);">
                    </div>
                    
                    <div style="flex: 1; min-width: 150px;">
                        <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">
                            <i class="fa-solid fa-calendar"></i> From Date
                        </label>
                        <input type="date" name="date_from" value="<?php echo $filter_date_from; ?>" 
                               style="width: 100%; padding: 8px; border-radius: 5px; border: 1px solid var(--border-color);">
                    </div>
                    
                    <div style="flex: 1; min-width: 150px;">
                        <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">
                            <i class="fa-solid fa-calendar"></i> To Date
                        </label>
                        <input type="date" name="date_to" value="<?php echo $filter_date_to; ?>" 
                               style="width: 100%; padding: 8px; border-radius: 5px; border: 1px solid var(--border-color);">
                    </div>
                    
                    <div>
                        <button type="submit" style="padding: 8px 20px; background: var(--color3); color: white; border: none; border-radius: 5px; cursor: pointer;">
                            <i class="fa-solid fa-filter"></i> Filter
                        </button>
                    </div>
                    
                    <div>
                        <a href="view_records.php" style="padding: 8px 20px; background: var(--color2); color: white; border: none; border-radius: 5px; text-decoration: none; display: inline-block;">
                            <i class="fa-solid fa-rotate-right"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Results Count -->
            <div style="margin-bottom: 15px; color: var(--text-color);">
                <strong>Total Records:</strong> <?php echo $total_records; ?>
                <span style="margin-left: 20px;">
                    <strong>Period:</strong> <?php echo date('M d, Y', strtotime($filter_date_from)); ?> - <?php echo date('M d, Y', strtotime($filter_date_to)); ?>
                </span>
            </div>

            <!-- Records Table -->
            <div style="background: var(--color4); border-radius: 8px; overflow: hidden;">
                <table id="records-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--color1); color: white;">
                            <th style="padding: 12px; text-align: left;">Date & Time</th>
                            <th style="padding: 12px; text-align: left;">Student ID</th>
                            <th style="padding: 12px; text-align: left;">Student Name</th>
                            <th style="padding: 12px; text-align: left;">Department</th>
                            <th style="padding: 12px; text-align: left;">Chief Complaint</th>
                            <th style="padding: 12px; text-align: left;">Treatment</th>
                            <th style="padding: 12px; text-align: left;">Medicine</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_records > 0): ?>
                            <?php while ($record = mysqli_fetch_assoc($records_result)): ?>
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo date('M d, Y h:i A', strtotime($record['record_datetime'])); ?>
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo htmlspecialchars($record['student_id']); ?>
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo htmlspecialchars($record['student_name'] ?: ($record['first_name'] . ' ' . $record['last_name'])); ?>
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo htmlspecialchars($record['student_department'] ?: $record['department']); ?>
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo htmlspecialchars($record['chief_complaint']); ?>
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo htmlspecialchars($record['treatment']); ?>
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo htmlspecialchars($record['medicine_taken']); ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="padding: 40px; text-align: center; color: var(--text-color2);">
                                    <i class="fa-solid fa-inbox" style="font-size: 48px; opacity: 0.3; display: block; margin-bottom: 10px;"></i>
                                    No records found for the selected period.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <script>
    function paginateTable(tableId, rowsPerPage) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const tbody = table.querySelector('tbody');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr'));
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
                table.parentNode.insertBefore(pagDiv, table.nextSibling);
            }
            pagDiv.innerHTML = '';
            
            const prevBtn = document.createElement('button');
            prevBtn.innerHTML = '&#x25C0;'; // Left arrow
            prevBtn.className = 'prev-btn';
            prevBtn.disabled = page === 1;
            prevBtn.onclick = () => { if (page > 1) renderPage(page - 1); };
            pagDiv.appendChild(prevBtn);
            
            const nextBtn = document.createElement('button');
            nextBtn.innerHTML = '&#x25B6;'; // Right arrow
            nextBtn.className = 'next-btn';
            nextBtn.disabled = page === totalPages;
            nextBtn.onclick = () => { if (page < totalPages) renderPage(page + 1); };
            pagDiv.appendChild(nextBtn);
        }
        
        renderPage(currentPage);
    }

    document.addEventListener('DOMContentLoaded', function() {
        paginateTable('records-table', 10);
    });
    </script>
</body>

</html>
