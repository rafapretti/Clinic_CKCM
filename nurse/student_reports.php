<?php
require '../config/db_connect.php';
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$department = isset($_GET['department']) ? trim($_GET['department']) : '';
$year_level = isset($_GET['year_level']) ? trim($_GET['year_level']) : '';

// Build WHERE clause
$whereConditions = [];
$params = [];
$types = '';

if (!empty($search)) {
    $whereConditions[] = "CONCAT(first_name, ' ', middle_name, ' ', last_name) LIKE ?";
    $params[] = '%' . $search . '%';
    $types .= 's';
}

if (!empty($department)) {
    $whereConditions[] = "department = ?";
    $params[] = $department;
    $types .= 's';
}

if (!empty($year_level)) {
    $whereConditions[] = "year_level = ?";
    $params[] = $year_level;
    $types .= 's';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Fetch ALL students with filters
$sql = "SELECT student_id, first_name, middle_name, last_name, extension, department, year_level, datetime_recorded 
        FROM student_tbl 
        $whereClause
        ORDER BY last_name, first_name";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$students = $stmt->get_result();
$totalStudents = $students->num_rows;

// Fetch distinct departments and year levels for filter dropdowns
$departments = $conn->query("SELECT DISTINCT department FROM student_tbl ORDER BY department");
$year_levels = $conn->query("SELECT DISTINCT year_level FROM student_tbl ORDER BY year_level");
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
        .filter-container {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        .search-bar {
            flex: 1;
            min-width: 250px;
            padding: 10px 15px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            background: var(--background-color);
            color: var(--text-color);
            font-size: 0.95rem;
        }
        .filter-select {
            padding: 10px 15px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            background: var(--background-color);
            color: var(--text-color);
            font-size: 0.95rem;
            cursor: pointer;
            min-width: 180px;
        }
        .clear-filters-btn {
            padding: 10px 20px;
            background: var(--color1);
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            transition: background 0.2s;
        }
        .clear-filters-btn:hover {
            background: #c0392b;
        }
        .results-count {
            padding: 10px 15px;
            background: var(--color4);
            border: 1px solid var(--border-color);
            border-radius: 4px;
            margin-bottom: 10px;
            font-size: 0.9rem;
            color: var(--text-color2);
        }
        .results-count strong {
            color: var(--text-color);
            font-size: 1rem;
        }
        .student-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .student-card {
            background: var(--color4);
            border: 1px solid var(--border-color);
            border-radius: 4px;
            padding: 12px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.2s;
        }
        .student-card:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .student-info h3 {
            margin: 0 0 4px 0;
            color: var(--text-color);
            font-size: 1rem;
            font-weight: 600;
        }
        .student-info p {
            margin: 0;
            color: var(--text-color2);
            font-size: 0.85rem;
            line-height: 1.4;
        }
        .card-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .print-btn {
            background: #2c3e50;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
            font-size: 0.85rem;
            transition: background 0.2s;
            white-space: nowrap;
        }
        .print-btn:hover {
            background: #1a252f;
        }
        .print-btn i {
            font-size: 0.9rem;
        }
        .no-results {
            text-align: center;
            padding: 40px;
            color: var(--text-color2);
            font-size: 1rem;
        }
        @media (max-width: 768px) {
            .student-card {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
            .card-actions {
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body>
    <?php include 'side_nav.php'; ?>
    
    <div class="main-content">
        <?php include 'header.php'; ?>
        
        <div class="content">
            <!-- Filter Container -->
            <div class="filter-container">
                <input type="text" 
                       class="search-bar" 
                       id="search-input" 
                       placeholder="Search by student name..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                
                <select class="filter-select" id="department-filter">
                    <option value="">All Departments</option>
                    <?php while ($dept = $departments->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($dept['department']); ?>" 
                                <?php echo $department === $dept['department'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['department']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                
                <select class="filter-select" id="year-filter">
                    <option value="">All Year Levels</option>
                    <?php while ($year = $year_levels->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($year['year_level']); ?>" 
                                <?php echo $year_level === $year['year_level'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($year['year_level']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                
                <button class="clear-filters-btn" onclick="clearFilters()">
                    <i class="fa-solid fa-filter-circle-xmark"></i> Clear
                </button>
            </div>
            
            <!-- Results Count -->
            
            <!-- Student List -->
            <div class="student-list">
                <?php if ($totalStudents > 0): ?>
                    <?php while ($student = $students->fetch_assoc()): ?>
                        <div class="student-card">
                            <div class="student-info">
                                <h3><?php echo htmlspecialchars(trim($student['first_name'] . ' ' . $student['middle_name'] . ' ' . $student['last_name'] . ' ' . $student['extension'])); ?></h3>
                                <p>Department: <?php echo htmlspecialchars($student['department']); ?> | Year: <?php echo htmlspecialchars($student['year_level']); ?><br>
                                Recorded On: <?php echo date('F d, Y', strtotime($student['datetime_recorded'])); ?></p>
                            </div>
                            <div class="card-actions">
                                <button class="print-btn" onclick="printStudent(<?php echo $student['student_id']; ?>)">
                                    <i class="fa-solid fa-file-pdf"></i> Print PDF
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-results">
                        <i class="fa-solid fa-search" style="font-size: 2rem; margin-bottom: 10px; opacity: 0.5;"></i>
                        <p>No students found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Apply filters function
        function applyFilters() {
            const search = document.getElementById('search-input').value;
            const department = document.getElementById('department-filter').value;
            const yearLevel = document.getElementById('year-filter').value;
            
            let url = 'student_reports.php?';
            const params = [];
            
            if (search) params.push('search=' + encodeURIComponent(search));
            if (department) params.push('department=' + encodeURIComponent(department));
            if (yearLevel) params.push('year_level=' + encodeURIComponent(yearLevel));
            
            window.location.href = url + params.join('&');
        }
        
        // Clear all filters
        function clearFilters() {
            window.location.href = 'student_reports.php';
        }
        
        // Real-time search with debounce
        let searchTimeout;
        document.getElementById('search-input').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(applyFilters, 500);
        });
        
        // Filter dropdowns - apply immediately
        document.getElementById('department-filter').addEventListener('change', applyFilters);
        document.getElementById('year-filter').addEventListener('change', applyFilters);
        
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
