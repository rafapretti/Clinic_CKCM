<?php
require_once '../config/db_connect.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get student count
$result = $conn->query("SELECT COUNT(*) as count FROM student_tbl");
$row = $result->fetch_assoc();
$student_count = $row['count'];

echo "<h2>Database Check</h2>";
echo "<p>Total students in database: <strong>$student_count</strong></p>";

// Show first 5 students if any
if ($student_count > 0) {
    $result = $conn->query("SELECT student_id, first_name, last_name, department, year_level FROM student_tbl ORDER BY student_id ASC LIMIT 5");
    
    echo "<h3>Sample Students (first 5):</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Department</th><th>Year Level</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['student_id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['department']) . "</td>";
        echo "<td>" . htmlspecialchars($row['year_level']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Check if there are any vital signs records
$result = $conn->query("SELECT COUNT(*) as count FROM vital_tbl");
$row = $result->fetch_assoc();
$vital_count = $row['count'];
echo "<p>Total vital signs records: <strong>$vital_count</strong></p>";

$conn->close();
?>
