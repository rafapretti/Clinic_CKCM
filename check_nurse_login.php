<?php
// Diagnostic script to check nurse login setup
require 'config/db_connect.php';

echo "<h1>Nurse Login Diagnostic</h1>";
echo "<style>body{font-family:Arial;padding:20px;} .success{color:green;} .error{color:red;} .info{color:blue;}</style>";

// Check if nurse_tbl exists
echo "<h2>1. Checking if nurse_tbl exists...</h2>";
$check_table = $conn->query("SHOW TABLES LIKE 'nurse_tbl'");
if ($check_table && $check_table->num_rows > 0) {
    echo "<p class='success'>✓ nurse_tbl table EXISTS</p>";
    
    // Check nurse_tbl structure
    echo "<h2>2. Checking nurse_tbl structure...</h2>";
    $structure = $conn->query("DESCRIBE nurse_tbl");
    if ($structure) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
        while ($row = $structure->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$row['Field']}</td>";
            echo "<td>{$row['Type']}</td>";
            echo "<td>{$row['Null']}</td>";
            echo "<td>{$row['Key']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check if nurse account exists
    echo "<h2>3. Checking for nurse account...</h2>";
    $check_nurse = $conn->query("SELECT * FROM nurse_tbl WHERE nurse_username = 'admin_nurse'");
    if ($check_nurse && $check_nurse->num_rows > 0) {
        $nurse = $check_nurse->fetch_assoc();
        echo "<p class='success'>✓ Nurse account EXISTS</p>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        foreach ($nurse as $key => $value) {
            if ($key !== 'nurse_password') {
                echo "<tr><td><strong>$key</strong></td><td>$value</td></tr>";
            } else {
                echo "<tr><td><strong>$key</strong></td><td>[HIDDEN]</td></tr>";
            }
        }
        echo "</table>";
        
        // Test login
        echo "<h2>4. Testing login credentials...</h2>";
        $test_username = 'admin_nurse';
        $test_password = 'admin';
        
        $stmt = $conn->prepare("SELECT * FROM nurse_tbl WHERE nurse_username = ? AND is_active = 1");
        $stmt->bind_param("s", $test_username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $nurse_data = $result->fetch_assoc();
            echo "<p class='info'>Account found. Checking password...</p>";
            
            if ($test_password === $nurse_data['nurse_password']) {
                echo "<p class='success'>✓ Password MATCHES! Login should work.</p>";
                echo "<p class='info'><strong>Try logging in with:</strong></p>";
                echo "<p>Username: <code>admin_nurse</code></p>";
                echo "<p>Password: <code>admin</code></p>";
            } else {
                echo "<p class='error'>✗ Password DOES NOT MATCH</p>";
                echo "<p>Expected: <code>admin</code></p>";
                echo "<p>Stored: <code>{$nurse_data['nurse_password']}</code></p>";
            }
        } else {
            echo "<p class='error'>✗ Account not found or not active</p>";
        }
        
    } else {
        echo "<p class='error'>✗ Nurse account DOES NOT EXIST</p>";
        echo "<p class='info'>You need to run the SQL file to create the nurse account.</p>";
        echo "<p>Run this SQL: <code>config/SEPARATE_TABLES_SETUP.sql</code></p>";
    }
    
} else {
    echo "<p class='error'>✗ nurse_tbl table DOES NOT EXIST</p>";
    echo "<p class='info'>You need to run the SQL file first!</p>";
    echo "<h3>Steps to fix:</h3>";
    echo "<ol>";
    echo "<li>Open phpMyAdmin</li>";
    echo "<li>Select your database (ckcmclinic)</li>";
    echo "<li>Click 'Import' tab</li>";
    echo "<li>Choose file: <code>config/SEPARATE_TABLES_SETUP.sql</code></li>";
    echo "<li>Click 'Go'</li>";
    echo "</ol>";
}

// Check admin_tbl for comparison
echo "<h2>5. Checking admin_tbl (for comparison)...</h2>";
$check_admin_table = $conn->query("SHOW TABLES LIKE 'admin_tbl'");
if ($check_admin_table && $check_admin_table->num_rows > 0) {
    echo "<p class='success'>✓ admin_tbl exists</p>";
    
    $check_admin = $conn->query("SELECT COUNT(*) as count FROM admin_tbl");
    if ($check_admin) {
        $admin_count = $check_admin->fetch_assoc();
        echo "<p class='info'>Admin accounts in database: {$admin_count['count']}</p>";
    }
} else {
    echo "<p class='error'>✗ admin_tbl does not exist</p>";
}

$conn->close();
?>
