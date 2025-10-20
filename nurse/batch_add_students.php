<?php
require '../config/db_connect.php';
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    if (($handle = fopen($file, "r")) !== FALSE) {
        $header = fgetcsv($handle); // Read header row
        // Normalize header keys (trim and lower as-is expected)
        $header = array_map(function($h){ return trim($h); }, $header ?: []);

        $rowCount = 0;
        $duplicateCount = 0;
        $skippedInvalid = 0; // empty rows, invalid IDs, etc.

        while (($data = fgetcsv($handle)) !== FALSE) {
            // Trim each cell
            $data = array_map(function($v){ return is_string($v) ? trim($v) : $v; }, $data);

            // Skip completely empty or near-empty rows
            $nonEmpty = array_filter($data, function($v){ return $v !== null && $v !== '' && $v !== '0'; });
            if (count($nonEmpty) === 0) { $skippedInvalid++; continue; }

            // Align columns: if counts mismatch, pad with empties
            if (count($data) < count($header)) {
                $data = array_pad($data, count($header), '');
            } elseif (count($data) > count($header)) {
                $data = array_slice($data, 0, count($header));
            }

            // Map CSV columns to associative array
            $student = @array_combine($header, $data);
            if ($student === false) { $skippedInvalid++; continue; }

            // Validate student_id
            $student_id_raw = $student['student_id'] ?? '';
            $student_id_raw = trim((string)$student_id_raw);
            if ($student_id_raw === '' || !ctype_digit($student_id_raw) || intval($student_id_raw) <= 0) {
                // invalid or ghost id (e.g., 0) → skip
                $skippedInvalid++;
                continue;
            }
            $student_id = $conn->real_escape_string($student_id_raw);

            // Check for duplicate student_id
            $check = $conn->query("SELECT 1 FROM student_tbl WHERE student_id='$student_id' LIMIT 1");
            if ($check && $check->num_rows > 0) { $duplicateCount++; continue; }

            // Remove password hashing: store plain password, just like add_student.php
            $password = $student['password'] ?? '';
            if (empty($password)) {
                $first_name = trim((string)($student['first_name'] ?? ''));
                $words = preg_split('/\s+/', $first_name);
                if (count($words) === 1) {
                    if (strlen($first_name) === 2) {
                        $password = strtolower($first_name) . '123456';
                    } else if (strlen($first_name) >= 4) {
                        $password = strtolower($first_name) . '1234';
                    } else {
                        $password = strtolower($first_name) . '1234';
                    }
                } else if (count($words) === 2) {
                    $password = strtolower($words[0]) . '1234';
                } else {
                    $password = strtolower($words[0]) . '1234';
                }
            }
            $student['password'] = $password;

            // Basic sanity for required names
            $first_name = trim((string)($student['first_name'] ?? ''));
            $last_name  = trim((string)($student['last_name'] ?? ''));
            if ($first_name === '' || $last_name === '') { $skippedInvalid++; continue; }

            // Prepare values for insertion
            $fields = [
                'student_id','password','first_name','middle_name','last_name','extension','email','gender','birthdate','age','birth_place','marital_status','address','religion','additional_info','department','year_level','profile_picture','eperson1_name','eperson1_phone','eperson1_relationship','eperson2_name','eperson2_phone','eperson2_relationship','datetime_recorded'
            ];
            $values = [];
            foreach ($fields as $field) {
                if ($field === 'profile_picture') {
                    $values[] = "''"; // No image
                } elseif ($field === 'datetime_recorded') {
                    $values[] = "NOW()";
                } elseif ($field === 'password') {
                    $values[] = "'$password'";
                } else {
                    $val = isset($student[$field]) ? $conn->real_escape_string(trim((string)$student[$field])) : '';
                    $values[] = "'$val'";
                }
            }
            $sql = "INSERT INTO student_tbl (" . implode(',', $fields) . ") VALUES (" . implode(',', $values) . ")";
            if ($conn->query($sql)) { $rowCount++; } else { $skippedInvalid++; }
        }
        fclose($handle);
        $success = "$rowCount students added successfully.";
        $msgs = [];
        if ($duplicateCount > 0) { $msgs[] = "$duplicateCount duplicate student IDs were skipped"; }
        if ($skippedInvalid > 0) { $msgs[] = "$skippedInvalid invalid/empty rows were skipped"; }
        if (!empty($msgs)) { $error = implode('. ', $msgs) . '.'; }
    } else {
        $error = "Failed to open uploaded CSV file.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Batch Add Students</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <style>
        .container { max-width: 600px; margin: 50px auto; background: #232a35; color: #fff; border-radius: 8px; padding: 30px; }
        h2 { text-align: center; }
        .success { color: #28a745; margin-bottom: 10px; }
        .error { color: #dc3545; margin-bottom: 10px; }
        input[type=file], button, a { margin-top: 10px; }
        .sample-link { color: #00bfff; }
    </style>
</head>
<body>
<div class="container">
    <h2>Batch Add Students via CSV</h2>
    <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <label for="csv_file">Select CSV File:</label>
        <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
        <button type="submit">Upload & Import</button>
    </form>
    <p>Download a <a class="sample-link" href="sample_students.csv" download>sample CSV template</a>.</p>
    <p><strong>Required columns:</strong> student_id, password, first_name, middle_name, last_name, extension, email, gender, birthdate, age, birth_place, marital_status, address, religion, additional_info, department, year_level, eperson1_name, eperson1_phone, eperson1_relationship, eperson2_name, eperson2_phone, eperson2_relationship</p>
    <a href="students.php" style="color:#fff;display:inline-block;margin-top:20px;">&larr; Back to Students</a>
</div>
</body>
</html>