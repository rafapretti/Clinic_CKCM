<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection
require '../config/db_connect.php';

echo "<h2>Monitoring Page Debug</h2>";

// 1. Show database connection info
echo "<h3>Database Connection Info:</h3>";
echo "<pre>";
echo "Host: " . $conn->host_info . "\n";
echo "Database: " . $conn->select_db . "\n";
echo "Server Info: " . $conn->server_info . "\n";
echo "</pre>";

// 2. Run the same query as monitoring.php
$query = "SELECT COUNT(*) as total FROM `student_tbl`";
$result = $conn->query($query);

if ($result) {
    $row = $result->fetch_assoc();
    echo "<p>Total students in student_tbl: <strong>" . $row['total'] . "</strong></p>";
    
    // Show first 5 students
    $students = $conn->query("SELECT student_id, first_name, last_name FROM student_tbl LIMIT 5");
    if ($students->num_rows > 0) {
        echo "<h3>Sample Students:</h3>";
        echo "<ul>";
        while($student = $students->fetch_assoc()) {
            echo "<li>" . htmlspecialchars($student['student_id'] . ': ' . $student['first_name'] . ' ' . $student['last_name']) . "</li>";
        }
        echo "</ul>";
    }
} else {
    echo "<p>Error: " . $conn->error . "</p>";
}

// 3. Check if there are any other database connections
$other_connections = [
    '$db' => isset($db) ? $db : null,
    '$mysqli' => isset($mysqli) ? $mysqli : null,
    '$connection' => isset($connection) ? $connection : null
];

echo "<h3>Other Database Connections:</h3>";
if (count(array_filter($other_connections)) > 0) {
    echo "<pre>" . print_r($other_connections, true) . "</pre>";
} else {
    echo "<p>No other database connections found.</p>";
}

// 4. Check for any custom database includes
$possible_includes = [
    '../config/database.php',
    '../includes/database.php',
    '../includes/config.php',
    '../config/config.inc.php'
];

echo "<h3>Checking for other database config files:</h3>";
foreach ($possible_includes as $file) {
    if (file_exists($file)) {
        echo "<p>Found: $file</p>";
        // Show first few lines of the file
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        echo "<pre>" . htmlspecialchars(implode("\n", array_slice($lines, 0, 10))) . "</pre>";
    } else {
        echo "<p>Not found: $file</p>";
    }
}
?>
