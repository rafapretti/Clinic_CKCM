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
$sql = "SELECT * FROM archived_students WHERE academic_year_id = $year_id";

if ($search) {
    $sql .= " AND (first_name LIKE '%$search%' OR last_name LIKE '%$search%' OR student_id LIKE '%$search%' OR email LIKE '%$search%')";
}

$sql .= " ORDER BY last_name, first_name";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo '<p style="text-align: center; color: #f44336; padding: 40px;">Error: ' . mysqli_error($conn) . '</p>';
    exit();
}

if (mysqli_num_rows($result) == 0) {
    echo '<p style="text-align: center; color: #999; padding: 40px;">No archived students found for this academic year</p>';
    exit();
}
?>

<table class="data-table">
    <thead>
        <tr>
            <th>Student ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Department</th>
            <th>Year Level</th>
            <th>Gender</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = mysqli_fetch_assoc($result)): 
            $full_name = htmlspecialchars($row['first_name'] . ' ' . ($row['middle_name'] ? $row['middle_name'] . ' ' : '') . $row['last_name']);
            $status_class = $row['graduation_status'] === 'graduated' ? 'badge-graduated' : 'badge-continuing';
            $status_text = ucfirst($row['graduation_status']);
        ?>
        <tr>
            <td><?php echo htmlspecialchars($row['student_id']); ?></td>
            <td><?php echo $full_name; ?></td>
            <td><?php echo htmlspecialchars($row['email']); ?></td>
            <td><?php echo htmlspecialchars($row['department']); ?></td>
            <td><?php echo htmlspecialchars($row['year_level']); ?></td>
            <td><?php echo htmlspecialchars($row['gender']); ?></td>
            <td>
                <span class="badge <?php echo $status_class; ?>">
                    <?php echo $status_text; ?>
                </span>
            </td>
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
    
    .badge-graduated {
        background: #28a745;
        color: white;
    }
    
    .badge-continuing {
        background: #007bff;
        color: white;
    }
</style>
