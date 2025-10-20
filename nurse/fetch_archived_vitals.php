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
$sql = "SELECT av.*, s.first_name, s.last_name, s.student_id as student_number, s.department 
        FROM archived_vitals av
        LEFT JOIN archived_students s ON av.student_id = s.student_id AND av.academic_year_id = s.academic_year_id
        WHERE av.academic_year_id = $year_id";

if ($search) {
    $sql .= " AND (s.first_name LIKE '%$search%' OR s.last_name LIKE '%$search%' OR s.student_id LIKE '%$search%')";
}

$sql .= " ORDER BY av.datetime_created DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo '<p style="text-align: center; color: #f44336; padding: 40px;">Error: ' . mysqli_error($conn) . '</p>';
    exit();
}

if (mysqli_num_rows($result) == 0) {
    echo '<p style="text-align: center; color: #999; padding: 40px;">No archived vital signs found for this academic year</p>';
    exit();
}

// Calculate BMI function
function calculate_bmi($height, $weight) {
    if ($height > 0 && $weight > 0) {
        $height_m = $height / 100; // Convert cm to meters
        $bmi = $weight / ($height_m * $height_m);
        return round($bmi, 2);
    }
    return null;
}

function get_bmi_status($bmi) {
    if ($bmi === null) return 'N/A';
    if ($bmi < 18.5) return 'Underweight';
    if ($bmi < 25) return 'Normal';
    if ($bmi < 30) return 'Overweight';
    return 'Obese';
}

function get_bmi_color($status) {
    switch ($status) {
        case 'Underweight': return '#FFA500';
        case 'Normal': return '#28a745';
        case 'Overweight': return '#FFA500';
        case 'Obese': return '#f44336';
        default: return '#999';
    }
}
?>

<table class="data-table">
    <thead>
        <tr>
            <th>Date & Time</th>
            <th>Student</th>
            <th>Department</th>
            <th>Blood Pressure</th>
            <th>Temperature (°C)</th>
            <th>Pulse Rate (bpm)</th>
            <th>Respiratory Rate</th>
            <th>Height (cm)</th>
            <th>Weight (kg)</th>
            <th>BMI</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($row = mysqli_fetch_assoc($result)): 
            $student_name = htmlspecialchars($row['first_name'] . ' ' . $row['last_name']);
            $bmi = calculate_bmi($row['height'], $row['weight']);
            $bmi_status = get_bmi_status($bmi);
            $bmi_color = get_bmi_color($bmi_status);
        ?>
        <tr>
            <td><?php echo date('M d, Y h:i A', strtotime($row['datetime_created'])); ?></td>
            <td><?php echo $student_name; ?></td>
            <td><?php echo htmlspecialchars($row['department'] ?? 'N/A'); ?></td>
            <td><?php echo htmlspecialchars($row['blood_pressure'] ?? 'N/A'); ?></td>
            <td><?php echo htmlspecialchars($row['temperature'] ?? 'N/A'); ?></td>
            <td><?php echo htmlspecialchars($row['pulse_rate'] ?? 'N/A'); ?></td>
            <td><?php echo htmlspecialchars($row['respiratory_rate'] ?? 'N/A'); ?></td>
            <td><?php echo htmlspecialchars($row['height'] ?? 'N/A'); ?></td>
            <td><?php echo htmlspecialchars($row['weight'] ?? 'N/A'); ?></td>
            <td><?php echo $bmi ? $bmi : 'N/A'; ?></td>
            <td>
                <span class="badge" style="background: <?php echo $bmi_color; ?>; color: white;">
                    <?php echo $bmi_status; ?>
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
