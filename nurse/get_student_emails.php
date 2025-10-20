<?php
require '../config/db_connect.php';
header('Content-Type: application/json');
$emails = [];
$res = $conn->query("SELECT email FROM student_tbl WHERE email IS NOT NULL AND email != ''");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $emails[] = $row['email'];
    }
}
echo json_encode($emails);
