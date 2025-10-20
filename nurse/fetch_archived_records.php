<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo '<p style="text-align: center; color: #999; padding: 40px;">Unauthorized access</p>';
    exit();
}

$year_id = isset($_GET['year_id']) ? (int)$_GET['year_id'] : 0;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

if (!$year_id) {
    echo '<p style="text-align: center; color: #999; padding: 40px;">Please select an academic year</p>';
    exit();
}

// Build query
$sql = "SELECT ar.*, s.first_name, s.last_name 
        FROM archived_records ar
        LEFT JOIN archived_students s ON ar.student_id = s.student_id AND ar.academic_year_id = s.academic_year_id
        WHERE ar.academic_year_id = $year_id AND ar.record_type = 'walk-in'";

if ($search) {
    $sql .= " AND (ar.student_name LIKE '%$search%' OR ar.chief_complaint LIKE '%$search%' OR s.first_name LIKE '%$search%' OR s.last_name LIKE '%$search%')";
}

$sql .= " ORDER BY ar.record_date DESC, ar.record_time DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo '<p style="text-align: center; color: #f44336; padding: 40px;">Error: ' . mysqli_error($conn) . '</p>';
    exit();
}

if (mysqli_num_rows($result) == 0) {
    echo '<p style="text-align: center; color: #999; padding: 40px;">No archived walk-in records found for this academic year</p>';
    exit();
}
?>

<table class="data-table">
    <thead>
        <tr>
            <th>Date</th>
            <th>Time</th>
            <th>Student Name</th>
            <th>Department</th>
            <th>Chief Complaint</th>
            <th>Treatment</th>
            <th>Medicine/Remedy Taken</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
        <tr>
            <td><?php echo date('M d, Y', strtotime($row['record_date'])); ?></td>
            <td><?php echo date('h:i A', strtotime($row['record_time'])); ?></td>
            <td><?php echo htmlspecialchars($row['student_name']); ?></td>
            <td><?php echo htmlspecialchars($row['student_department']); ?></td>
            <td><?php echo htmlspecialchars($row['chief_complaint']); ?></td>
            <td><?php echo htmlspecialchars($row['treatment'] ?? 'N/A'); ?></td>
            <td><?php echo htmlspecialchars($row['medicine_taken'] ?? 'None'); ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<style>
    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }
    
    .data-table th {
        background: var(--color3b);
        color: white;
        padding: 12px;
        text-align: left;
        font-weight: 600;
        white-space: nowrap;
    }
    
    .data-table td {
        padding: 12px;
        border-bottom: 1px solid var(--border-color);
    }
    
    .data-table tr:hover {
        background: var(--background-color1);
    }
</style>
