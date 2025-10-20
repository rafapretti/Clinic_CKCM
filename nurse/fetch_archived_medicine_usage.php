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

// Get medicine usage statistics from archived records and medicine requests
$sql = "SELECT medicine_name, SUM(usage_count) AS total_usage
FROM (
    -- Count from archived walk-in records
    SELECT TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(ar.medicine_taken, ',', numbers.n), ',', -1)) AS medicine_name, COUNT(*) AS usage_count
    FROM archived_records ar
    JOIN (
        SELECT 1 n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
        UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
    ) numbers ON CHAR_LENGTH(ar.medicine_taken) - CHAR_LENGTH(REPLACE(ar.medicine_taken, ',', '')) >= numbers.n - 1
    WHERE ar.academic_year_id = $year_id AND ar.medicine_taken != '' AND ar.medicine_taken IS NOT NULL";

if ($search) {
    $sql .= " AND TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(ar.medicine_taken, ',', numbers.n), ',', -1)) LIKE '%$search%'";
}

$sql .= "
    GROUP BY medicine_name
    UNION ALL
    -- Count from archived approved medicine requests
    SELECT m.medicine_name, SUM(amr.quantity) AS usage_count
    FROM archived_medicine_requests amr
    JOIN medicines_tbl m ON amr.medicine_id = m.medicine_id
    WHERE amr.academic_year_id = $year_id AND amr.status = 'approved'";

if ($search) {
    $sql .= " AND m.medicine_name LIKE '%$search%'";
}

$sql .= "
    GROUP BY m.medicine_name
) AS all_meds
WHERE medicine_name IS NOT NULL AND medicine_name != ''
GROUP BY medicine_name
ORDER BY total_usage DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo '<p style="text-align: center; color: #f44336; padding: 40px;">Error: ' . mysqli_error($conn) . '</p>';
    exit();
}

if (mysqli_num_rows($result) == 0) {
    echo '<p style="text-align: center; color: #999; padding: 40px;">No medicine usage data found for this academic year</p>';
    exit();
}

// Calculate total usage for percentage
$total_all_usage = 0;
$medicine_data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $medicine_data[] = $row;
    $total_all_usage += $row['total_usage'];
}
?>

<div style="margin-bottom: 20px;">
    <h4 style="color: var(--color1); margin-bottom: 10px;">Medicine Usage Summary</h4>
    <p style="color: var(--text-color); margin-bottom: 20px;">
        Total medicines dispensed: <strong><?php echo number_format($total_all_usage); ?></strong>
    </p>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th>Rank</th>
            <th>Medicine Name</th>
            <th>Total Usage</th>
            <th>Percentage</th>
            <th>Usage Bar</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $rank = 1;
        foreach ($medicine_data as $row): 
            $percentage = $total_all_usage > 0 ? ($row['total_usage'] / $total_all_usage) * 100 : 0;
            $bar_color = $rank <= 3 ? 'var(--color1)' : 'var(--color3b)';
        ?>
        <tr>
            <td>
                <?php if ($rank <= 3): ?>
                    <span class="badge" style="background: var(--color1); color: white; font-weight: bold;">
                        #<?php echo $rank; ?>
                    </span>
                <?php else: ?>
                    <span style="color: var(--text-color);">#<?php echo $rank; ?></span>
                <?php endif; ?>
            </td>
            <td><strong><?php echo htmlspecialchars($row['medicine_name']); ?></strong></td>
            <td><?php echo number_format($row['total_usage']); ?></td>
            <td><?php echo number_format($percentage, 2); ?>%</td>
            <td>
                <div style="width: 100%; background: var(--background-color1); border-radius: 10px; overflow: hidden; height: 25px;">
                    <div style="width: <?php echo $percentage; ?>%; background: <?php echo $bar_color; ?>; height: 100%; display: flex; align-items: center; justify-content: center; color: white; font-size: 0.8rem; font-weight: 600; transition: width 0.3s;">
                        <?php if ($percentage > 10): ?>
                            <?php echo number_format($percentage, 1); ?>%
                        <?php endif; ?>
                    </div>
                </div>
            </td>
        </tr>
        <?php 
        $rank++;
        endforeach; 
        ?>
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
