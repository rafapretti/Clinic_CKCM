<?php
require '../config/db_connect.php';
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Get search parameter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch ALL students
if (empty($search)) {
    $sql = "SELECT student_id, first_name, middle_name, last_name, extension, department, year_level, datetime_recorded 
            FROM student_tbl 
            ORDER BY last_name, first_name";
    $stmt = $conn->prepare($sql);
} else {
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
        .content { padding: 20px; }
        .search-bar {
            width: 100%;
            max-width: 500px;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            background: var(--background-color);
            color: var(--text-color);
            font-size: 1rem;
        }
        .total-count {
            background: var(--color4);
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 1.1rem;
        }
        .student-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .student-card {
            background: var(--color4);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.2s;
        }
        .student-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }
        .student-info h3 {
            margin: 0 0 8px 0;
            color: var(--text-color);
            font-size: 1.15rem;
            font-weight: 600;
        }
        .student-info p {
            margin: 4px 0;
            color: var(--text-color2);
            font-size: 0.95rem;
        }
        .student-info p strong {
            color: var(--text-color);
        }
        .print-btn {
            background: var(--color1);
            color: #fff;
            border: none;
            padding: 12px 24px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            font-size: 1rem;
            transition: background 0.2s;
            white-space: nowrap;
        }
        .print-btn:hover {
            background: #c0392b;
        }
        .print-btn i {
            font-size: 1.1rem;
        }
        .no-results {
            text-align: center;
            padding: 40px;
            color: var(--text-color2);
            font-size: 1.1rem;
        }
        @media (max-width: 768px) {
            .student-card {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            .print-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'side_nav.php'; ?>
    
    <div class="main-content">
        <?php include 'header.php'; ?>
        
        <div class="content">
            <h2 style="margin-bottom: 20px;">Student Reports</h2>
            
            <!-- Search Bar -->
            <input type="text" 
                   class="search-bar" 
                   id="search-input" 
                   placeholder="Search by student name..." 
                   value="<?php echo htmlspecialchars($search); ?>">
            
            <!-- Total Count -->
            <div class="total-count">
                <i class="fa-solid fa-users"></i> Total Students: <?php echo $totalStudents; ?>
            </div>
            
            <!-- Student List -->
            <div class="student-list">
                <?php if ($totalStudents > 0): ?>
                    <?php while ($student = $students->fetch_assoc()): ?>
                        <div class="student-card">
                            <div class="student-info">
                                <h3><?php echo htmlspecialchars(trim($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name'] . ' ' . $student['extension'])); ?></h3>
                                <p><strong>Student ID:</strong> <?php echo htmlspecialchars($student['student_id']); ?></p>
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
                    <div class="no-results">
                        <i class="fa-solid fa-search" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p>No students found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Real-time search with debounce
        let searchTimeout;
        document.getElementById('search-input').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const search = this.value;
            searchTimeout = setTimeout(function() {
                window.location.href = 'student_reports.php?search=' + encodeURIComponent(search);
            }, 500);
        });
        
        // Print function using iframe (keeps existing print functionality)
        function printStudent(studentId) {
            // Create hidden iframe
            const iframe = document.createElement('iframe');
            iframe.style.display = 'none';
            iframe.src = 'generate_pdf.php?student_id=' + studentId;
            document.body.appendChild(iframe);
            
            // Wait for iframe to load, then print
            iframe.onload = function() {
                setTimeout(function() {
                    try {
                        iframe.contentWindow.print();
                    } catch(e) {
                        console.error('Print error:', e);
                        alert('Unable to print. Please try again.');
                    }
                }, 500);
            };
        }
    </script>
</body>
</html>
