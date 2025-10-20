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
    // Redirect nurses to their own students page
    header("Location: ../nurse/students.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Admin | View Students CKCM, Inc.</title>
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
                    <i class="fa-solid fa-user-graduate"></i> Students Overview (Read-Only)
                </h1>
                <p style="color: var(--text-color2); margin-bottom: 0;">
                    <i class="fa-solid fa-info-circle"></i> This is a read-only view for administrative oversight. 
                    To add or edit students, please use the Nurse Panel.
                </p>
            </div>

            <?php
            // Fetch filter options
            $departments_query = "SELECT DISTINCT department FROM student_tbl WHERE department IS NOT NULL AND department != '' ORDER BY department";
            $departments_result = mysqli_query($conn, $departments_query);

            // Get filter values
            $filter_department = isset($_GET['department']) ? $_GET['department'] : '';
            $filter_year = isset($_GET['year_level']) ? $_GET['year_level'] : '';
            $filter_gender = isset($_GET['gender']) ? $_GET['gender'] : '';
            $search = isset($_GET['search']) ? $_GET['search'] : '';

            // Build query
            $query = "SELECT user_id, student_id, first_name, middle_name, last_name, email, department, year_level, gender 
                      FROM student_tbl WHERE 1=1";
            
            if ($filter_department) {
                $query .= " AND department = '" . mysqli_real_escape_string($conn, $filter_department) . "'";
            }
            if ($filter_year) {
                $query .= " AND year_level = '" . mysqli_real_escape_string($conn, $filter_year) . "'";
            }
            if ($filter_gender) {
                $query .= " AND gender = '" . mysqli_real_escape_string($conn, $filter_gender) . "'";
            }
            if ($search) {
                $search_term = mysqli_real_escape_string($conn, $search);
                $query .= " AND (student_id LIKE '%$search_term%' OR first_name LIKE '%$search_term%' OR last_name LIKE '%$search_term%' OR email LIKE '%$search_term%')";
            }
            
            $query .= " ORDER BY last_name, first_name";
            
            $students_result = mysqli_query($conn, $query);
            $total_students = mysqli_num_rows($students_result);
            ?>

            <!-- Filters -->
            <div style="background: var(--color4); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: end;">
                    <div style="flex: 1; min-width: 200px;">
                        <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">
                            <i class="fa-solid fa-search"></i> Search
                        </label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Student ID, Name, Email..." 
                               style="width: 100%; padding: 8px; border-radius: 5px; border: 1px solid var(--border-color);">
                    </div>
                    
                    <div style="flex: 1; min-width: 150px;">
                        <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">
                            <i class="fa-solid fa-building"></i> Department
                        </label>
                        <select name="department" style="width: 100%; padding: 8px; border-radius: 5px; border: 1px solid var(--border-color);">
                            <option value="">All Departments</option>
                            <?php 
                            mysqli_data_seek($departments_result, 0);
                            while ($dept = mysqli_fetch_assoc($departments_result)): 
                            ?>
                                <option value="<?php echo htmlspecialchars($dept['department']); ?>" 
                                        <?php echo ($filter_department == $dept['department']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['department']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div style="flex: 1; min-width: 120px;">
                        <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">
                            <i class="fa-solid fa-graduation-cap"></i> Year Level
                        </label>
                        <select name="year_level" style="width: 100%; padding: 8px; border-radius: 5px; border: 1px solid var(--border-color);">
                            <option value="">All Years</option>
                            <option value="1st Year" <?php echo ($filter_year == '1st Year') ? 'selected' : ''; ?>>1st Year</option>
                            <option value="2nd Year" <?php echo ($filter_year == '2nd Year') ? 'selected' : ''; ?>>2nd Year</option>
                            <option value="3rd Year" <?php echo ($filter_year == '3rd Year') ? 'selected' : ''; ?>>3rd Year</option>
                            <option value="4th Year" <?php echo ($filter_year == '4th Year') ? 'selected' : ''; ?>>4th Year</option>
                        </select>
                    </div>
                    
                    <div style="flex: 1; min-width: 120px;">
                        <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">
                            <i class="fa-solid fa-venus-mars"></i> Gender
                        </label>
                        <select name="gender" style="width: 100%; padding: 8px; border-radius: 5px; border: 1px solid var(--border-color);">
                            <option value="">All Genders</option>
                            <option value="Male" <?php echo ($filter_gender == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($filter_gender == 'Female') ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>
                    
                    <div>
                        <button type="submit" style="padding: 8px 20px; background: var(--color3); color: white; border: none; border-radius: 5px; cursor: pointer;">
                            <i class="fa-solid fa-filter"></i> Filter
                        </button>
                    </div>
                    
                    <div>
                        <a href="view_students.php" style="padding: 8px 20px; background: var(--color2); color: white; border: none; border-radius: 5px; text-decoration: none; display: inline-block;">
                            <i class="fa-solid fa-rotate-right"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Results Count -->
            <div style="margin-bottom: 15px; color: var(--text-color);">
                <strong>Total Students:</strong> <?php echo $total_students; ?>
            </div>

            <!-- Students Table -->
            <div style="background: var(--color4); border-radius: 8px; overflow: hidden;">
                <table id="students-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--color1); color: white;">
                            <th style="padding: 12px; text-align: left;">Student ID</th>
                            <th style="padding: 12px; text-align: left;">Name</th>
                            <th style="padding: 12px; text-align: left;">Email</th>
                            <th style="padding: 12px; text-align: left;">Department</th>
                            <th style="padding: 12px; text-align: left;">Year Level</th>
                            <th style="padding: 12px; text-align: left;">Gender</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_students > 0): ?>
                            <?php while ($student = mysqli_fetch_assoc($students_result)): ?>
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo htmlspecialchars($student['student_id']); ?>
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php 
                                        $full_name = trim($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name']);
                                        echo htmlspecialchars($full_name); 
                                        ?>
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo htmlspecialchars($student['email']); ?>
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo htmlspecialchars($student['department']); ?>
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo htmlspecialchars($student['year_level']); ?>
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo htmlspecialchars($student['gender']); ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="padding: 40px; text-align: center; color: var(--text-color2);">
                                    <i class="fa-solid fa-inbox" style="font-size: 48px; opacity: 0.3; display: block; margin-bottom: 10px;"></i>
                                    No students found matching your criteria.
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
        paginateTable('students-table', 10);
    });
    </script>
</body>

</html>
