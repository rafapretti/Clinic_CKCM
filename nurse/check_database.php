<?php
require_once '../config/db_connect.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Database Connection Check</h2>";

// Check connection
if ($conn->connect_error) {
    die("<p style='color:red'>Connection failed: " . $conn->connect_error . "</p>");
} else {
    echo "<p style='color:green'>✓ Successfully connected to database: " . $dbname . "</p>";
}

// List all tables in the database
$tables = $conn->query("SHOW TABLES");
if ($tables->num_rows > 0) {
    echo "<h3>Tables in database:</h3>";
    echo "<ul>";
    while($table = $tables->fetch_array()) {
        echo "<li>" . $table[0] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>No tables found in the database.</p>";
}

// Check student count
$result = $conn->query("SELECT COUNT(*) as count FROM student_tbl");
if ($result) {
    $row = $result->fetch_assoc();
    echo "<p>Total students in student_tbl: <strong>" . $row['count'] . "</strong></p>";
} else {
    echo "<p>Error counting students: " . $conn->error . "</p>";
}

// Check if there are any other database connections in the project
$db_files = [
    '../config/db_connect.php',
    '../admin/includes/db_connect.php',
    'includes/db_connect.php',
    'db_connect.php'
];

echo "<h3>Checking for other database connection files:</h3>";
foreach ($db_files as $file) {
    if (file_exists($file)) {
        echo "<p>Found: $file</p>";
    } else {
        echo "<p>Not found: $file</p>";
    }
}

$conn->close();
?>
