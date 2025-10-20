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
$sql = "SELECT amr.*, s.first_name, s.last_name, s.student_id as student_number, s.department, m.medicine_name
        FROM archived_medicine_requests amr
        LEFT JOIN archived_students s ON amr.student_id = s.student_id AND amr.academic_year_id = s.academic_year_id
        LEFT JOIN medicines_tbl m ON amr.medicine_id = m.medicine_id
        WHERE amr.academic_year_id = $year_id";

if ($search) {
    $sql .= " AND (s.first_name LIKE '%$search%' OR s.last_name LIKE '%$search%' OR s.student_id LIKE '%$search%' OR m.medicine_name LIKE '%$search%')";
}

$sql .= " ORDER BY amr.requested_at DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo '<p style="text-align: center; color: #f44336; padding: 40px;">Error: ' . mysqli_error($conn) . '</p>';
    exit();
}

if (mysqli_num_rows($result) == 0) {
    echo '<p style="text-align: center; color: #999; padding: 40px;">No archived medicine requests found for this academic year</p>';
    exit();
}

function get_status_badge($status) {
    $colors = [
        'pending' => '#FFA500',
        'approved' => '#28a745',
        'denied' => '#f44336',
        'completed' => '#007bff'
    ];
    $color = $colors[$status] ?? '#999';
    return "<span class='badge' style='background: $color; color: white;'>" . ucfirst($status) . "</span>";
}
?>

<table class="data-table">
    <thead>
        <tr>
            <th>Request Date</th>
            <th>Student</th>
            <th>Department</th>
            <th>Medicine</th>
            <th>Quantity</th>
            <th>Reason</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = mysqli_fetch_assoc($result)): 
            $student_name = htmlspecialchars($row['first_name'] . ' ' . $row['last_name']);
        ?>
        <tr>
            <td><?php echo date('M d, Y h:i A', strtotime($row['requested_at'])); ?></td>
            <td><?php echo $student_name; ?></td>
            <td><?php echo htmlspecialchars($row['department'] ?? 'N/A'); ?></td>
            <td><?php echo htmlspecialchars($row['medicine_name'] ?? 'Unknown'); ?></td>
            <td><?php echo htmlspecialchars($row['quantity']); ?></td>
            <td><?php echo htmlspecialchars($row['reason'] ?? 'N/A'); ?></td>
            <td><?php echo get_status_badge($row['status']); ?></td>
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
    
    .badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-block;
    }
</style>
