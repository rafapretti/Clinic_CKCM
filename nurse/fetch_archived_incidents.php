<?php
require '../config/db_connect.php';
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    exit('Unauthorized');
}

$year_id = isset($_GET['year_id']) ? (int)$_GET['year_id'] : 0;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

$where = "WHERE ai.academic_year_id = $year_id";
if ($search) {
    $where .= " AND (ai.student_id LIKE '%$search%' OR ai.description LIKE '%$search%')";
}

$sql = "SELECT ai.*, 
        CONCAT(ast.first_name, ' ', ast.middle_name, ' ', ast.last_name) as student_name,
        ast.department
        FROM archived_incidents ai
        LEFT JOIN archived_students ast ON ai.student_id = ast.student_id AND ai.academic_year_id = ast.academic_year_id
        $where 
        ORDER BY ai.incident_date DESC, ai.incident_time DESC";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) > 0):
?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Time</th>
                <th>Student Name</th>
                <th>Department</th>
                <th>Incident Type</th>
                <th>Description</th>
                <th>Action Taken</th>
                <th>Reported By</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($incident = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?php echo date('M d, Y', strtotime($incident['incident_date'])); ?></td>
                    <td><?php echo date('h:i A', strtotime($incident['incident_time'])); ?></td>
                    <td><?php echo htmlspecialchars($incident['student_name'] ?: 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($incident['department'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($incident['incident_type']); ?></td>
                    <td><?php echo htmlspecialchars($incident['description']); ?></td>
                    <td><?php echo htmlspecialchars($incident['action_taken']); ?></td>
                    <td><?php echo htmlspecialchars($incident['reported_by']); ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php else: ?>
    <p style="text-align: center; color: #999; padding: 40px;">No archived incidents found</p>
<?php endif; ?>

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