<?php
require '../config/db_connect.php';

// Fetch search term from the request
$searchTerm = isset($_GET['search']) ? $_GET['search'] : '';

// SQL query to fetch filtered records
$sql = "SELECT `record_id`, `student_id`, `record_date`, `student_name`, `student_department`, `chief_complaint`, `treatment`, `record_type`, `medicine_taken` 
        FROM `record_tbl` 
        WHERE `student_name` LIKE ? 
           OR `student_department` LIKE ? 
           OR `chief_complaint` LIKE ? 
           OR `treatment` LIKE ? 
           OR `record_date` LIKE ?";
$stmt = $conn->prepare($sql);
$searchParam = "%" . $searchTerm . "%";
$stmt->bind_param("sssss", $searchParam, $searchParam, $searchParam, $searchParam, $searchParam);
$stmt->execute();
$result = $stmt->get_result();

// Generate HTML for the table rows
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<tr>"
            . "<td>" . htmlspecialchars($row['student_name']) . "</td>"
            . "<td>" . htmlspecialchars($row['student_department']) . "</td>"
            // Add Admission Type (record_type) like in main table
            . "<td>";
        $type = isset($row['record_type']) ? strtolower(trim($row['record_type'])) : '';
        if ($type === 'walk-in') {
            echo '<span style=\"color: #28a745; font-weight: bold;\"><i class=\"fa fa-walking\" style=\"margin-right:4px;\"></i>Walk-in</span>';
        } elseif ($type === 'emergency') {
            echo '<span style=\"color: #dc3545; font-weight: bold;\"><i class=\"fa fa-exclamation-triangle\" style=\"margin-right:4px;\"></i>Emergency</span>';
        } elseif (empty($type)) {
            echo '<span style=\"color: #6c757d;\">N/A</span>';
        } else {
            echo htmlspecialchars($row['record_type']);
        }
        echo "</td>"
            . "<td>" . htmlspecialchars($row['record_date']) . "</td>"
            . "<td>" . htmlspecialchars($row['chief_complaint']) . "</td>"
            . "<td>" . htmlspecialchars($row['treatment']) . "</td>"
            // Medicine/Remedy Taken column left blank for now
            . "<td>" . (isset($row['medicine_taken']) ? htmlspecialchars($row['medicine_taken']) : '') . "</td>"
            . "</tr>";
    }
} else {
    echo "<tr><td colspan='7'>No records found.</td></tr>";
}
?>
