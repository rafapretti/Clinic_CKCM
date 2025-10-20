<?php
require '../config/db_connect.php';
session_start();

// Filter parameters with sanitization
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$department = isset($_GET['department']) ? mysqli_real_escape_string($conn, $_GET['department']) : '';
$year_level = isset($_GET['year_level']) ? mysqli_real_escape_string($conn, $_GET['year_level']) : '';
$gender = isset($_GET['gender']) ? mysqli_real_escape_string($conn, $_GET['gender']) : '';

// Build query with filters
$sql = "SELECT `user_id`, `student_id`, `first_name`, `middle_name`, `last_name`, `extension`, `email`, `gender`, 
        `department`, `year_level`, `profile_picture` FROM `student_tbl` WHERE 1";

if ($search) {
    $sql .= " AND (`student_id` LIKE '%$search%' OR `first_name` LIKE '%$search%' OR `middle_name` LIKE '%$search%' OR `last_name` LIKE '%$search%' OR `email` LIKE '%$search%' OR `department` LIKE '%$search%' OR CONCAT(`first_name`, ' ', `last_name`) LIKE '%$search%' OR CONCAT(`first_name`, ' ', `middle_name`, ' ', `last_name`) LIKE '%$search%')";
}
if ($department) {
    $sql .= " AND `department` = '$department'";
}
if ($year_level) {
    $sql .= " AND `year_level` = '$year_level'";
}
if ($gender) {
    $sql .= " AND `gender` = '$gender'";
}

$result = $conn->query($sql);
$total_students = $result->num_rows;

// Output table header
echo "<thead>";
echo "<tr>";
echo "<th><input type='checkbox' id='select-all'></th>";
echo "<th>Student ID</th>";
echo "<th>Full Name</th>";
echo "<th>Gender</th>";
echo "<th>Department</th>";
echo "<th>Year Level</th>";
echo "<th>Email</th>";
echo "<th></th>";
echo "</tr>";
echo "</thead>";
echo "<tbody>";

if ($total_students > 0) {
    while ($row = $result->fetch_assoc()) {
        $full_name = $row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'] . ' ' . $row['extension'];
        $profile_picture = $row['profile_picture'] ?: 'default_profile.png'; // Fallback to default picture
        echo "<tr>";
        echo "<td><input type='checkbox' name='student_ids[]' value='{$row['student_id']}' class='student-checkbox'></td>";
        echo "<td>" . htmlspecialchars($row['student_id']) . "</td>";
        echo "<td>" . htmlspecialchars($full_name) . "</td>";
        echo "<td>" . htmlspecialchars($row['gender']) . "</td>";
        echo "<td>" . htmlspecialchars($row['department']) . "</td>";
        echo "<td>" . htmlspecialchars($row['year_level']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td>\n" .
            "<a href='view_student.php?student_id={$row['student_id']}' class='gray-btn'><i class='fa-solid fa-eye'></i> View Details</a>" .
        "</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='8'>No students found.</td></tr>";
}

echo "</tbody>";

// Add total students as a hidden div for JavaScript
echo "<div id='total-students' style='display:none;'>{$total_students}</div>";
