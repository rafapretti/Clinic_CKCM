<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in, else redirect to login page
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Fetch records from the database
// Use record_datetime instead of record_date
$sql = "SELECT `record_id`, `record_type`, `student_id`, `record_datetime`, `student_name`, `student_department`, `chief_complaint`, `treatment`, `medicine_taken` FROM `record_tbl` ORDER BY record_id DESC";
$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title> Clinic Admin | Records CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
</head>

<body>
    <?php include 'side_nav.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <?php include 'header.php'; ?>

        <div class="content-container">
            <div class="search-container">
                <!-- Search Input -->
                <input type="text" id="searchInput" placeholder="Search . . ." oninput="searchRecords()" />
                <a href="monitoring.php"><i class="fa-solid fa-file-medical"></i> Add Record</a>
            </div>

            <div class="record-container">
                <!-- Table -->
                <table class="record-table">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Department</th>
                            <th>Admission Type</th>
                            <th>Record Date</th>
                            <th>Chief Complaint</th>
                            <th>Treatment</th>
                            <th>Medicine/Remedy Taken</th>
                        </tr>
                    </thead>
                    <tbody id="recordTableBody">
                        <!-- Table rows will be dynamically populated -->
                        <?php
                        // Initial fetch to show all records on page load
                        $sql = "SELECT `record_id`, `record_type`, `student_id`, `record_datetime`, `student_name`, `student_department`, `chief_complaint`, `treatment`, `medicine_taken` FROM `record_tbl` ORDER BY record_id DESC";
                        $result = $conn->query($sql);

                        if ($result->num_rows > 0):
                            while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['student_department']); ?></td>
                                    <td>
                                        <?php
                                            $type = strtolower(trim($row['record_type']));
                                            if ($type === 'walk-in') {
                                                // Green color, walking icon
                                                echo '<span style="color: #28a745; font-weight: bold;"><i class="fa fa-walking" style="margin-right:4px;"></i>Walk-in</span>';
                                            } elseif ($type === 'emergency') {
                                                // Red color, exclamation icon
                                                echo '<span style="color: #dc3545; font-weight: bold;"><i class="fa fa-exclamation-triangle" style="margin-right:4px;"></i>Emergency</span>';
                                            } elseif (empty($type)) {
                                                // Gray color for null/empty
                                                echo '<span style="color: #6c757d;">N/A</span>';
                                            } else {
                                                // Default fallback
                                                echo htmlspecialchars($row['record_type']);
                                            }
                                        ?>
                                    </td>
                                    <td class="local-datetime" data-datetime="<?php echo htmlspecialchars($row['record_datetime']); ?>"></td>
                                    <td><?php echo htmlspecialchars($row['chief_complaint']); ?></td>
                                    <td><?php echo htmlspecialchars($row['treatment']); ?></td>
                                    <td><?php echo htmlspecialchars($row['medicine_taken']); ?></td>
                                </tr>
                            <?php endwhile;
                        else: ?>
                            <tr>
                                <td colspan="7">No records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>


        </div>



    </div>
</body>

</html>

<script>
    // Function to fetch filtered data as the user types
    function searchRecords() {
        const searchInput = document.getElementById('searchInput').value; // Get search input value
        const xhr = new XMLHttpRequest();

        xhr.open('GET', 'record_search.php?search=' + encodeURIComponent(searchInput), true);
        xhr.onload = function () {
            if (this.status === 200) {
                document.getElementById('recordTableBody').innerHTML = this.responseText; // Update table body
            }
        };
        xhr.send();
    }
</script>



<style>
    /* Main Content */
    .main-content {
        display: flex;
        flex-direction: column;
        width: 100%;
    }

    .content-container {
        width: 100%;
        overflow-y: scroll;
        height: 100%;
        background-color: var(--background-color);
    }

    .search-container {
        width: 100%;
        background-color: var(--color4);
        padding: 10px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 0;

    }


    .search-container a i {
        margin-right: 5px;
    }

    .search-container a {
        color: var(--text-color);
        text-decoration: none;
        font-size: 1.2rem
    }

    .search-container a:hover {
        transform: translateY(-2px);
        color: var(--color1);

    }

    .record-container {
        width: 100%;
    }

    .record-table {
        width: 100%;
        border-collapse: collapse;
        background-color: #fff;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        /* Add shadow for depth */

        /* Rounded corners */
        overflow: hidden;
        /* Prevent content overflow */
    }



    .record-table caption {
        caption-side: top;
        /* Position caption at the top */
        font-size: 1.2rem;
        font-weight: bold;
        margin-bottom: 10px;
        color: var(--color4);
        text-align: left;
    }

    /* Scrollable Table */
    .record-container {
        overflow-x: auto;
        /* Enable horizontal scrolling for small screens */
        padding: 10px;
        /* Add padding around the container */
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
        /* Subtle inset shadow */
    }

    /* Pagination Styles */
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








<script>
    // Check for the status parameter in the URL
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('status') === 'update_success') {
        Swal.fire({
            icon: 'success',
            title: 'Update Successful',
            text: 'Student Record have been updated successfully!',
            confirmButtonText: 'OK'
        }).then(() => {
            // Optionally redirect or clear the query parameter
            history.replaceState(null, '', window.location.pathname);
        });
    }
</script>

<script>
    function convertLocalDateTimes() {
        document.querySelectorAll('.local-datetime').forEach(function(td) {
            var dtStr = td.getAttribute('data-datetime');
            if (!dtStr) return;
            var dt = new Date(dtStr.replace(' ', 'T'));
            if (isNaN(dt)) dt = new Date(dtStr);
            if (!isNaN(dt)) {
                var opts = { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hour12: true };
                td.textContent = dt.toLocaleString(undefined, opts).replace(',', '');
            } else {
                td.textContent = dtStr;
            }
        });
    }
    document.addEventListener('DOMContentLoaded', convertLocalDateTimes);

    // Pagination Function
    function paginateTable(tableClass, rowsPerPage) {
        const table = document.querySelector('.' + tableClass);
        if (!table) return;
        const tbody = table.querySelector('tbody');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr'));
        let currentPage = 1;
        const totalPages = Math.ceil(rows.length / rowsPerPage);

        // Only show pagination if rows exceed rowsPerPage
        if (rows.length <= rowsPerPage) {
            // Remove pagination if it exists
            let pagDiv = table.nextElementSibling;
            if (pagDiv && pagDiv.classList.contains('pagination')) {
                pagDiv.remove();
            }
            return;
        }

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

    // Initialize pagination on page load
    document.addEventListener('DOMContentLoaded', function() {
        paginateTable('record-table', 15);
    });
</script>