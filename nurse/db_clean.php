<?php
// Clean database connection for AJAX requests
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "ckcmclinic_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

date_default_timezone_set('Asia/Manila');
?>
