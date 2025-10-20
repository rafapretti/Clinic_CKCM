<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Get search parameter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query - SIMPLE VERSION
if (empty($search)) {
    // Show ALL students
    $sql = "SELECT student_id, first_name, middle_name, last_name, extension, department, year_level, datetime_recorded 
            FROM student_tbl 
            ORDER BY last_name, first_name";
    $stmt = $conn->prepare($sql);
} else {
    // Filter by search term
    $sql = "SELECT student_id, first_name, middle_name, last_name, extension, department, year_level, datetime_recorded 
            FROM student_tbl 
            WHERE CONCAT(first_name, ' ', middle_name, ' ', last_name) LIKE ?
            ORDER BY last_name, first_name";
    $stmt = $conn->prepare($sql);
    $searchParam = '%' . $search . '%';
    $stmt->bind_param('s', $searchParam);
}

$stmt->execute();
$students = $stmt->get_result();
$totalStudents = $students->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Student Reports | CKCM Clinic</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../fontawesome/css/all.min.css">
    <style>
        .search-container {
            background: var(--color4);
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
        }
        .search-container input {
            width: 100%;
            max-width: 500px;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            background: var(--background-color);
            color: var(--text-color);
        }
        .student-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        .student-card {
            background: var(--color4);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: box-shadow 0.2s;
        }
        .student-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .student-info h3 {
            margin: 0 0 5px 0;
            color: var(--text-color);
            font-size: 1.1rem;
        }
        .student-info p {
            margin: 3px 0;
            color: var(--text-color2);
            font-size: 0.9rem;
        }
        .print-btn {
            background: var(--color1);
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: background 0.2s;
        }
        .print-btn:hover {
            background: #c0392b;
        }
        .total-count {
            background: var(--color4);
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <?php include 'side_nav.php'; ?>
    
    <div class="main-content">
        <?php include 'header.php'; ?>
        
        <div class="content">
            <h2>Student Reports</h2>
            
            <!-- Search Bar -->
            <div class="search-container">
                <input type="text" id="search-input" placeholder="Search by student name..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <!-- Total Count -->
            <div class="total-count">
                Total Students: <?php echo $totalStudents; ?>
            </div>
            
            <!-- Student List -->
            <div class="student-list">
                <?php if ($totalStudents > 0): ?>
                    <?php while ($student = $students->fetch_assoc()): ?>
                        <div class="student-card">
                            <div class="student-info">
                                <h3><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name'] . ' ' . $student['extension']); ?></h3>
                                <p><strong>Department:</strong> <?php echo htmlspecialchars($student['department']); ?></p>
                                <p><strong>Year Level:</strong> <?php echo htmlspecialchars($student['year_level']); ?></p>
                                <p><strong>Recorded:</strong> <?php echo date('F d, Y', strtotime($student['datetime_recorded'])); ?></p>
                            </div>
                            <button class="print-btn" onclick="printStudent(<?php echo $student['student_id']; ?>)">
                                <i class="fa-solid fa-file-pdf"></i> Print PDF
                            </button>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="student-card">
                        <p>No students found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Real-time search
        document.getElementById('search-input').addEventListener('input', function() {
            const search = this.value;
            window.location.href = 'student_reports.php?search=' + encodeURIComponent(search);
        });
        
        // Print function
        function printStudent(studentId) {
            window.open('print_student.php?student_id=' + studentId, '_blank');
        }
    </script>
</body>
</html>
