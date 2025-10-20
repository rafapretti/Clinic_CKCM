<?php
// Database connection
require_once 'config/db_connect.php';

// SQL to create the password_resets table
$sql = "CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `email` varchar(255) NOT NULL,
    `token` varchar(255) NOT NULL,
    `expires_at` datetime NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `email` (`email`),
    KEY `token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

try {
    // Execute the query
    if ($conn->query($sql) === TRUE) {
        echo "Table 'password_resets' created successfully or already exists.\n";
    } else {
        echo "Error creating table: " . $conn->error . "\n";
    }
    
    // Verify the table exists
    $result = $conn->query("SHOW TABLES LIKE 'password_resets'");
    if ($result->num_rows > 0) {
        echo "The password_resets table exists in the database.\n";
    } else {
        echo "The password_resets table does NOT exist. Please check for errors.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

$conn->close();
?>
