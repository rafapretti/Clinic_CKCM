<?php
require '../config/db_connect.php';
session_start();

echo "<h2>Search Test Debug</h2>";

echo "<h3>Session Status:</h3>";
echo "nurse_logged_in: " . (isset($_SESSION['nurse_logged_in']) ? 'YES' : 'NO') . "<br>";
echo "Value: " . (isset($_SESSION['nurse_logged_in']) ? $_SESSION['nurse_logged_in'] : 'not set') . "<br>";

echo "<h3>Database Connection:</h3>";
echo "Connection: " . ($conn ? 'SUCCESS' : 'FAILED') . "<br>";

if ($conn) {
    echo "<h3>Test Query:</h3>";
    $test_query = "SELECT COUNT(*) as count FROM student_tbl";
    $result = mysqli_query($conn, $test_query);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        echo "Total students in database: " . $row['count'] . "<br>";
    } else {
        echo "Query failed: " . mysqli_error($conn) . "<br>";
    }
}

echo "<h3>POST Data Test:</h3>";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "Search: " . ($_POST['search'] ?? 'not set') . "<br>";
    echo "Gender: " . ($_POST['gender'] ?? 'not set') . "<br>";
} else {
    echo "No POST data (use form below)<br>";
}
?>

<h3>Test Search:</h3>
<form method="POST">
    <input type="text" name="search" placeholder="Search term" value="<?php echo $_POST['search'] ?? ''; ?>">
    <button type="submit">Test</button>
</form>

<h3>Test AJAX Search:</h3>
<button onclick="testAjaxSearch()">Test AJAX</button>
<div id="result"></div>

<script>
function testAjaxSearch() {
    fetch('search_students.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'search=test&gender=&year_level=&department=&bmi_status='
    })
    .then(response => response.json())
    .then(data => {
        document.getElementById('result').innerHTML = '<pre>' + JSON.stringify(data, null, 2) + '</pre>';
    })
    .catch(error => {
        document.getElementById('result').innerHTML = '<p style="color:red;">Error: ' + error.message + '</p>';
    });
}
</script>
