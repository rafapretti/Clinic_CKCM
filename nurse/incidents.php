<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Handle creation, update, and deletion of incident reports
$notification = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $student_id = $_POST['student_id'];
        $incident_date = $_POST['incident_date'];
        $description = $_POST['description'];
        $action_taken = $_POST['action_taken'];
        $reported_by = $_POST['reported_by'];
        $created_at = $_POST['created_at'] ?? date('Y-m-d H:i:s');
        if (!$student_id || !$incident_date || !$description) {
            $_SESSION['notification'] = ['type' => 'error', 'title' => 'Missing Fields', 'message' => 'All required fields must be filled.'];
        } else {
            $stmt = $conn->prepare("INSERT INTO incident_report (student_id, incident_date, description, action_taken, reported_by, created_at) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssss", $student_id, $incident_date, $description, $action_taken, $reported_by, $created_at);
            if ($stmt->execute()) {
                $_SESSION['notification'] = ['type' => 'success', 'title' => 'Success!', 'message' => 'Incident report created successfully!'];
            } else {
                $_SESSION['notification'] = ['type' => 'error', 'title' => 'Error', 'message' => 'Failed to create incident report.'];
            }
        }
        header("Location: incidents.php#tab-records");
        exit();
    } elseif ($action === 'update') {
        $incident_id = $_POST['incident_id'];
        $student_id = $_POST['student_id'];
        $incident_date = $_POST['incident_date'];
        $description = $_POST['description'];
        $action_taken = $_POST['action_taken'];
        $reported_by = $_POST['reported_by'];
        if (!$incident_id || !$student_id || !$incident_date || !$description) {
            $_SESSION['notification'] = ['type' => 'error', 'title' => 'Missing Fields', 'message' => 'All required fields must be filled.'];
        } else {
            $stmt = $conn->prepare("UPDATE incident_report SET student_id=?, incident_date=?, description=?, action_taken=?, reported_by=? WHERE incident_id=?");
            $stmt->bind_param("issssi", $student_id, $incident_date, $description, $action_taken, $reported_by, $incident_id);
            if ($stmt->execute()) {
                $_SESSION['notification'] = ['type' => 'success', 'title' => 'Updated!', 'message' => 'Incident report updated successfully!'];
            } else {
                $_SESSION['notification'] = ['type' => 'error', 'title' => 'Error', 'message' => 'Failed to update incident report.'];
            }
        }
        header("Location: incidents.php#tab-records");
        exit();
    } elseif ($action === 'delete') {
        $incident_id = $_POST['incident_id'];
        $stmt = $conn->prepare("DELETE FROM incident_report WHERE incident_id=?");
        $stmt->bind_param("i", $incident_id);
        if ($stmt->execute()) {
            $_SESSION['notification'] = ['type' => 'success', 'title' => 'Deleted!', 'message' => 'Incident report deleted successfully!'];
        } else {
            $_SESSION['notification'] = ['type' => 'error', 'title' => 'Error', 'message' => 'Failed to delete incident report.'];
        }
        header("Location: incidents.php#tab-records");
        exit();
    }
}

// Fetch all incident reports
$filter_month = $_GET['month'] ?? '';
$filter_year = $_GET['year'] ?? '';
$filter_incident_type = $_GET['incident_type'] ?? '';
$filter_student_id = $_GET['student_id'] ?? '';
$period = $_GET['period'] ?? 'all';
$from_date = $_GET['from_date'] ?? '';
$to_date = $_GET['to_date'] ?? '';

// Build WHERE clause based on filters
$where_conditions = [];
$params = [];
$param_types = '';

// Period filter
if ($period === 'today') {
    $where_conditions[] = "DATE(ir.created_at) = CURDATE()";
} elseif ($period === 'week') {
    $where_conditions[] = "YEARWEEK(ir.created_at, 1) = YEARWEEK(CURDATE(), 1)";
} elseif ($period === 'month') {
    $where_conditions[] = "YEAR(ir.created_at) = YEAR(CURDATE()) AND MONTH(ir.created_at) = MONTH(CURDATE())";
}

// Date range filter
if ($from_date) {
    $where_conditions[] = "DATE(ir.created_at) >= ?";
    $params[] = $from_date;
    $param_types .= 's';
}
if ($to_date) {
    $where_conditions[] = "DATE(ir.created_at) <= ?";
    $params[] = $to_date;
    $param_types .= 's';
}

// Month filter
if ($filter_month) {
    $where_conditions[] = "MONTH(ir.created_at) = ?";
    $params[] = $filter_month;
    $param_types .= 'i';
}

// Year filter
if ($filter_year) {
    $where_conditions[] = "YEAR(ir.created_at) = ?";
    $params[] = $filter_year;
    $param_types .= 'i';
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Pagination logic
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM incident_report ir " . $where_clause;
if (!empty($params)) {
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param($param_types, ...$params);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total_records = ($count_result && $row = $count_result->fetch_assoc()) ? (int)$row['total'] : 0;
    $count_stmt->close();
} else {
    $count_result = $conn->query($count_query);
    $total_records = ($count_result && $row = $count_result->fetch_assoc()) ? (int)$row['total'] : 0;
}
$total_pages = ceil($total_records / $per_page);

// Fetch paginated incident reports
$query = "SELECT ir.*, s.first_name, s.last_name FROM incident_report ir LEFT JOIN student_tbl s ON ir.student_id = s.student_id " . $where_clause . " ORDER BY ir.created_at DESC LIMIT ?, ?";
$stmt = $conn->prepare($query);
$params[] = $offset;
$params[] = $per_page;
$param_types .= 'ii';
$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$reports = $stmt->get_result();

// Fetch students for dropdown
$students = $conn->query("SELECT student_id, first_name, last_name FROM student_tbl ORDER BY first_name, last_name");

// Determine if any filter is active
$filter_active = false;
$filter_keys = ['period','from_date','to_date','month','year'];
foreach ($filter_keys as $key) {
    if (!empty($_GET[$key]) && $_GET[$key] !== 'all') {
        $filter_active = true;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Incident Reports | CKCM, Inc.</title>
    <link rel="icon" type="image/png" href="../system_images/ckcm_logo.png">
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="../fontawesome/css/all.min.css">
    <style>
        html, body {
            overflow: hidden !important;
            height: 100%;
        }
        .main-content {
            overflow: hidden !important;
        }
        .incident-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .incident-table th, .incident-table td { padding: 10px; border: 1px solid var(--border-color); }
        .incident-table th { background: var(--color3b); color: #fff; }
        .incident-table tr:nth-child(even) { background: var(--background-color); color: var(--text-color); }
        .incident-table tr:nth-child(odd) { background: var(--background-color2); color: var(--text-color); }
        .form-section { background: var(--background-color2); color: var(--text-color); padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .form-section label { display: block; margin-bottom: 5px; color: var(--text-color); }
        .form-section input, .form-section textarea, .form-section select { width: 100%; padding: 8px; margin-bottom: 10px; border-radius: 4px; border: 1px solid var(--border-color); background: var(--background-color); color: var(--text-color); }
        .form-section button { background: var(--color1); color: #fff; border: none; padding: 10px 18px; border-radius: 4px; font-weight: bold; cursor: pointer; }
        .form-section button:hover { background: #d35400; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .incident-header {
            color: var(--text-color);
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 18px;
            letter-spacing: 1px;
        }
        .filter-container {
            background: var(--background-color2);
            border-radius: 8px;
            padding: 14px 18px 8px 18px;
            margin-bottom: 24px;
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            align-items: flex-end;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .filter-container label {
            color: var(--text-color);
            font-weight: 500;
            margin-bottom: 0;
            font-size: 1rem;
        }
        .filter-container select,
        .filter-container input[type="text"] {
            background: var(--background-color);
            color: var(--text-color);
            border: 1.5px solid var(--border-color);
            border-radius: 4px;
            padding: 8px 14px;
            font-size: 1rem;
            margin-left: 6px;
            min-width: 120px;
            transition: border-color 0.2s;
        }
        .filter-container select:focus,
        .filter-container input[type="text"]:focus {
            outline: none;
            border-color: var(--color1);
        }
        .filter-container button[type="submit"] {
            background: var(--color1);
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 9px 18px;
            font-weight: bold;
            font-size: 1rem;
            cursor: pointer;
            margin-left: 10px;
            transition: background 0.2s;
        }
        .filter-container button[type="submit"]:hover {
            background: #ff7f32;
        }
        .tabbed-report {
            margin-bottom: 32px;
        }
        .tabbed-report .tab-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .tabbed-report .tab-buttons .tab-btn {
            background: var(--background-color2);
            color: var(--text-color);
            border: none;
            padding: 10px 18px;
            border-radius: 4px 4px 0 0;
            font-weight: bold;
            cursor: pointer;
            margin-bottom: -2px;
            transition: background 0.2s, color 0.2s;
        }
        .tabbed-report .tab-buttons .tab-btn.active {
            background: var(--color1);
            color: #fff;
        }
        .tab-content {
            background: var(--background-color2);
            border-radius: 0 0 8px 8px;
            padding: 20px;
            color: var(--text-color);
            min-height: 320px;
        }
        /* Remove default browser tooltip for datalist options in Chrome/Edge */
        input[list]::-webkit-input-placeholder { color: inherit; }
        input[list]::-webkit-input-placeholder,
        input[list]:focus::-webkit-input-placeholder {
            opacity: 1 !important;
        }
        /* Remove black tooltip for datalist in Chrome/Edge */
        input[list]::-webkit-calendar-picker-indicator { display: none !important; }
        /* Remove black tooltip for datalist globally */
        input[list]::-webkit-list-button { display: none !important; }
        input[list]::-webkit-list-box { display: none !important; }
        /* Hide browser datalist popup in all browsers if possible */
        input[list]::-webkit-details-marker { display: none !important; }
        input[list]::-ms-expand { display: none !important; }
        input[list]::-webkit-input-list-button { display: none !important; }
        /* ...existing styles... */
        .autocomplete-dropdown {
            padding: 4px 0;
        }
        .autocomplete-dropdown div {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 16px;
            margin: 2px 8px;
            background: linear-gradient(90deg, #fff7e6 0%, #ffe5d0 100%);
            border: 1px solid #ffb877;
            border-radius: 18px;
            font-size: 1rem;
            color: #d35400;
            cursor: pointer;
            transition: background 0.18s, box-shadow 0.18s;
            box-shadow: 0 1px 3px rgba(255,127,50,0.06);
        }
        .autocomplete-dropdown div:hover, .autocomplete-dropdown div.active {
            background: linear-gradient(90deg, #ffd6b3 0%, #ffb877 100%);
            color: #fff;
            box-shadow: 0 2px 8px rgba(255,127,50,0.13);
        }
        .autocomplete-dropdown .student-icon {
            color: #e67e22;
            font-size: 1.15em;
            flex-shrink: 0;
        }

        /* Pagination Styles */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            gap: 10px;
        }

        .pagination button {
            background: var(--color1);
            color: #fff;
            border: none;
            border-radius: 4px;
            padding: 8px 16px;
            font-weight: bold;
            cursor: pointer;
            font-size: 1rem;
            transition: background 0.3s ease;
        }

        .pagination button:hover:not(:disabled) {
            background: var(--color1b);
        }

        .pagination button:disabled {
            background: #ccc;
            cursor: not-allowed;
            opacity: 0.6;
        }
    </style>
</head>
<body>
<?php include 'side_nav.php'; ?>
<div class="main-content">
    <?php include 'header.php'; ?>
    <?php if ($success): ?>
        <div class="success"><?php echo $success; ?></div>
        <script>
        if (window.history.replaceState) {
            const url = new URL(window.location);
            url.hash = "#tab-records";
            window.history.replaceState(null, null, url);
            setTimeout(() => { if (window.location.hash !== "#tab-records") window.location.hash = "#tab-records"; }, 100);
        }
        </script>
    <?php endif; ?>
    <?php if ($errors): ?><div class="error"><?php echo implode('<br>', $errors); ?></div><?php endif; ?>
    <div class="tabbed-report">
        <div class="tab-buttons">
            <button type="button" class="tab-btn active" onclick="showTab('tab-form')">Incident Report Form</button>
            <button type="button" class="tab-btn" onclick="showTab('tab-records')">Incident Records</button>
        </div>
        <div id="tab-form" class="tab-content" style="display:block; min-height: 320px;">
            <div class="form-section">
                <form method="POST" onsubmit="var now=new Date();var pad=n=>n.toString().padStart(2,'0');document.getElementById('created_at').value=now.getFullYear()+'-'+pad(now.getMonth()+1)+'-'+pad(now.getDate())+' '+pad(now.getHours())+':'+pad(now.getMinutes())+':'+pad(now.getSeconds());">
                    <input type="hidden" name="action" value="create">
                    <input type="hidden" name="created_at" id="created_at">
                    <label for="student_search">Student Name/ID</label>
                    <input type="text" name="student_search" id="student_search" autocomplete="off" placeholder="Enter Student Name or ID" required>
                    <!-- Removed list attribute and datalist for custom autocomplete -->
                    <input type="hidden" name="student_id" id="student_id">
                    <div id="student_name_display" style="margin-top: 8px; margin-bottom: 10px; font-weight: 600; min-height: 24px; padding: 8px 12px; background: #fff; border: 2px solid #dee2e6; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); transition: all 0.3s ease; font-size: 15px; display: flex; align-items: center; gap: 8px; color: var(--text-color);"></div>
                    <div id="student_dropdown" class="autocomplete-dropdown" style="position: absolute; z-index: 1000; background: #fff; border: 1px solid #dee2e6; border-radius: 0 0 8px 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); display: none; max-height: 180px; overflow-y: auto; min-width: 240px; margin-bottom: 18px;"></div>
                    <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const input = document.getElementById('student_search');
                        const hiddenId = document.getElementById('student_id');
                        const nameDisplay = document.getElementById('student_name_display');
                        const dropdown = document.getElementById('student_dropdown');

                        // Helper to extract student_id from "Name (ID)" format
                        function extractId(val) {
                            const match = val.match(/\((\d+)\)$/);
                            return match ? match[1] : '';
                        }

                        // Helper to extract just the name
                        function extractName(val) {
                            const match = val.match(/^(.*) \(\d+\)$/);
                            return match ? match[1] : val;
                        }

                        // When user types or selects a suggestion
                        input.addEventListener('input', function () {
                            const q = input.value.trim();
                            if (!q) {
                                nameDisplay.innerHTML = '';
                                hiddenId.value = '';
                                dropdown.innerHTML = '';
                                dropdown.style.display = 'none';
                                return;
                            }
                            // Suggestion search
                            fetch('student_lookup.php?q=' + encodeURIComponent(q))
                                .then(resp => resp.json())
                                .then(students => {
                                    dropdown.innerHTML = '';
                                    if (students.length > 0) {
                                        students.forEach(stu => {
                                            const option = document.createElement('div');
                                            option.innerHTML = `<i class='fa fa-user student-icon'></i> ${stu.name}`;
                                            option.dataset.studentId = stu.student_id;
                                            dropdown.appendChild(option);
                                        });
                                        dropdown.style.display = 'block';
                                    } else {
                                        dropdown.style.display = 'none';
                                    }
                                });
                            // If input is a number, try to lookup by ID
                            if (/^\d+$/.test(q)) {
                                fetch('student_lookup.php?student_id=' + encodeURIComponent(q))
                                    .then(resp => {
                                        // Check if response is OK
                                        if (!resp.ok) {
                                            throw new Error('HTTP error ' + resp.status);
                                        }
                                        // Check content type
                                        const contentType = resp.headers.get('content-type');
                                        if (!contentType || !contentType.includes('application/json')) {
                                            throw new Error('Response is not JSON');
                                        }
                                        return resp.json();
                                    })
                                    .then(data => {
                                        console.log('Student lookup response:', data); // Debug log
                                        if (data.error) {
                                            nameDisplay.innerHTML = `<i class=\"fa fa-exclamation-triangle\" style=\"color: #ffc107;\"></i> <span style="font-weight:bold;">Error: ${data.error}</span>`;
                                            hiddenId.value = '';
                                        } else if (data.name) {
                                            nameDisplay.innerHTML = `<i class=\"fa fa-user-check\" style=\"color: #28a745;\"></i> Student: <strong>${data.name}</strong>`;
                                            hiddenId.value = q;
                                        } else {
                                            nameDisplay.innerHTML = '<i class=\"fa fa-user-times\" style=\"color: #dc3545;\"></i> <span style="font-weight:bold;">Student not found</span>';
                                            hiddenId.value = '';
                                        }
                                    })
                                    .catch(error => {
                                        console.error('Fetch error:', error);
                                        nameDisplay.innerHTML = `<i class=\"fa fa-exclamation-triangle\" style=\"color: #dc3545;\"></i> <span style="font-weight:bold;">Network error: ${error.message}</span>`;
                                        hiddenId.value = '';
                                    });
                            } else {
                                // Try to extract ID if input matches a suggestion or is in Name (ID) format
                                const idFromText = extractId(q);
                                const nameFromText = extractName(q);
                                if (idFromText) {
                                    hiddenId.value = idFromText;
                                    nameDisplay.innerHTML = `<i class=\"fa fa-user-check\" style=\"color: #28a745;\"></i> Student: <strong>${nameFromText}</strong>`;
                                } else {
                                    // If user typed a name only, try to find the first suggestion match
                                    const firstOption = dropdown.children[0];
                                    if (firstOption && firstOption.textContent.toLowerCase().startsWith(q.toLowerCase())) {
                                        const id = firstOption.dataset.studentId;
                                        const name = firstOption.textContent;
                                        hiddenId.value = id;
                                        nameDisplay.innerHTML = `<i class=\"fa fa-user-check\" style=\"color: #28a745;\"></i> Student: <strong>${name}</strong>`;
                                    } else {
                                        hiddenId.value = '';
                                        nameDisplay.innerHTML = '';
                                    }
                                }
                            }
                        });

                        // Listen to click event for dropdown selection
                        dropdown.addEventListener('click', function(event) {
                            if (event.target.tagName === 'DIV') {
                                const id = event.target.dataset.studentId;
                                const name = event.target.textContent;
                                if (id) {
                                    hiddenId.value = id;
                                    nameDisplay.innerHTML = `<i class=\"fa fa-user-check\" style=\"color: #28a745;\"></i> Student: <strong>${name}</strong>`;
                                    input.value = name;
                                    dropdown.style.display = 'none';
                                }
                            }
                        });
                    });
                    </script>
                    <label for="incident_date">Incident Date & Time</label>
                    <input type="datetime-local" name="incident_date" id="incident_date" required onkeydown="return false" style="cursor:pointer; background-color: var(--background-color2);">
                    <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        // Set incident_date input to current local date/time (YYYY-MM-DDTHH:MM)
                        var dtInput = document.getElementById('incident_date');
                        if (dtInput && !dtInput.value) {
                            var now = new Date();
                            now.setSeconds(0, 0); // Remove seconds/milliseconds for consistency
                            var tzOffset = -now.getTimezoneOffset();
                            var sign = tzOffset >= 0 ? "+" : "-";
                            var pad = n => n.toString().padStart(2, '0');
                            var local = now.getFullYear() + '-' + pad(now.getMonth()+1) + '-' + pad(now.getDate()) + 'T' + pad(now.getHours()) + ':' + pad(now.getMinutes());
                            dtInput.value = local;
                        }
                    });
                    </script>
                    <label for="description">Description</label>
                    <textarea name="description" required></textarea>
                    <label for="action_taken">Action Taken</label>
                    <textarea name="action_taken"></textarea>
                    <label for="reported_by">Reported By</label>
                    <input type="text" name="reported_by" id="reported_by" placeholder="Enter reporter's name" required style="text-transform: capitalize;">
                    <button type="submit">Add Incident Report</button>
                </form>
            </div>
        </div>
        <div id="tab-records" class="tab-content" style="display:none; min-height: 320px;">
            <div class="filter-container">
                <form method="GET" action="#tab-records" style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap;">
                    <label>View:
                        <select name="period" style="min-width:120px;">
                            <option value="all" <?php if(($_GET['period'] ?? '')=='all') echo 'selected'; ?>>All</option>
                            <option value="today" <?php if(($_GET['period'] ?? '')=='today') echo 'selected'; ?>>Today</option>
                            <option value="week" <?php if(($_GET['period'] ?? '')=='week') echo 'selected'; ?>>This Week</option>
                            <option value="month" <?php if(($_GET['period'] ?? '')=='month') echo 'selected'; ?>>This Month</option>
                        </select>
                    </label>
                    <label>From:
                        <input type="date" name="from_date" value="<?php echo htmlspecialchars($_GET['from_date'] ?? ''); ?>" max="<?php echo date('Y-m-d'); ?>" onchange="document.getElementsByName('to_date')[0].min=this.value;">
                    </label>
                    <label>To:
                        <input type="date" name="to_date" value="<?php echo htmlspecialchars($_GET['to_date'] ?? ''); ?>" max="<?php echo date('Y-m-d'); ?>">
                    </label>
                    <label>Filter by Month:
                        <select name="month">
                            <option value="">All</option>
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?php echo $m; ?>" <?php if ($filter_month == $m) echo 'selected'; ?>><?php echo date('F', mktime(0,0,0,$m,1)); ?></option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <label>Year:
                        <select name="year">
                            <option value="">All</option>
                            <?php for ($y = date('Y'); $y >= 2022; $y--): ?>
                                <option value="<?php echo $y; ?>" <?php if ($filter_year == $y) echo 'selected'; ?>><?php echo $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <?php if ($filter_active): ?>
                        <button type="button" onclick="window.location.href='incidents.php#tab-records'" style="background:#aaa; color:#fff; border-radius:4px; font-weight:bold; padding:9px 18px; margin-left:6px; border:none;">Reset</button>
                    <?php else: ?>
                        <button type="submit">Filter</button>
                    <?php endif; ?>
                </form>
                <!-- Search bar for client-side filtering -->
                <input type="text" id="incidentSearchInput" class="form-control"
                    placeholder="Search by Student, Description, Action Taken, or Reporter"
                    style="max-width: 320px; min-width: 200px; margin-left: 10px;">
            </div>
            <table class="incident-table">
                <thead>
                    <tr>
                        <th>Date/Time</th>
                        <th>Student</th>
                        <th>Description</th>
                        <th>Action Taken</th>
                        <th>Reported By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $reports->fetch_assoc()): ?>
                    <tr>
                        <td class="incident-datetime" data-datetime="<?php echo htmlspecialchars($row['created_at']); ?>">
                            <!-- Will be filled by JS -->
                        </td>
                        <td><a href="view_student.php?student_id=<?php echo $row['student_id']; ?>"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></a></td>
                        <td><?php echo htmlspecialchars($row['description']); ?></td>
                        <td><?php echo htmlspecialchars($row['action_taken']); ?></td>
                        <td><?php echo htmlspecialchars($row['reported_by']); ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="incident_id" value="<?php echo $row['incident_id']; ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" onclick="return confirm('Delete this incident report?')"><i class="fa fa-trash"></i></button>
                            </form>
                            <button type="button" onclick="openEditIncidentModal(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>)"><i class="fa fa-edit"></i></button>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <!-- Pagination -->
            <div style="margin-top:20px; text-align:center;">
                <?php if ($total_pages > 1): ?>
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>#tab-records" style="display:inline-block; margin:0 4px; padding:6px 14px; border-radius:4px; background:<?php echo $i == $page ? 'var(--color1)' : '#fff'; ?>; color:<?php echo $i == $page ? '#fff' : 'var(--text-color)'; ?>; text-decoration:none; border:1px solid var(--border-color); font-weight:bold;"> <?php echo $i; ?> </a>
                    <?php endfor; ?>
                <?php endif; ?>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', function () {
                // Display incident date/time exactly as entered (date and time)
                document.querySelectorAll('.incident-datetime').forEach(function(td) {
                    var dtStr = td.getAttribute('data-datetime');
                    if (!dtStr) return;
                    // If string is in 'YYYY-MM-DDTHH:MM' or 'YYYY-MM-DD HH:MM' format, split and reformat
                    var formatted = '';
                    var match = dtStr.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
                    if (match) {
                        var year = match[1], month = match[2], day = match[3], hour = match[4], min = match[5];
                        var ampm = +hour >= 12 ? 'PM' : 'AM';
                        var hour12 = (+hour % 12) || 12;
                        formatted = `${month}/${day}/${year} ${hour12}:${min} ${ampm}`;
                    } else {
                        formatted = dtStr;
                    }
                    td.textContent = formatted;
                });
            });
            </script>
            <script>
            // Search/Filter Function
            let incidentSearchTimeout;
            document.addEventListener('DOMContentLoaded', function () {
                const searchInput = document.getElementById('incidentSearchInput');
                if (!searchInput) return;
                
                searchInput.addEventListener('input', function () {
                    clearTimeout(incidentSearchTimeout);
                    incidentSearchTimeout = setTimeout(() => {
                        filterIncidentTable(searchInput.value.toLowerCase());
                    }, 300);
                });
            });

            function filterIncidentTable(searchTerm) {
                const table = document.querySelector('.incident-table');
                if (!table) return;
                const tbody = table.querySelector('tbody');
                if (!tbody) return;
                
                const rows = Array.from(tbody.querySelectorAll('tr'));
                let visibleRows = [];
                
                rows.forEach(row => {
                    const tds = row.querySelectorAll('td');
                    if (tds.length < 5) return;
                    
                    const student = tds[1].textContent.toLowerCase();
                    const description = tds[2].textContent.toLowerCase();
                    const actionTaken = tds[3].textContent.toLowerCase();
                    const reportedBy = tds[4].textContent.toLowerCase();
                    
                    const matches = !searchTerm || 
                        student.includes(searchTerm) ||
                        description.includes(searchTerm) ||
                        actionTaken.includes(searchTerm) ||
                        reportedBy.includes(searchTerm);
                    
                    if (matches) {
                        visibleRows.push(row);
                    }
                });
                
                // Re-render with filtered rows
                tbody.innerHTML = '';
                visibleRows.forEach(row => tbody.appendChild(row));
                
                // Re-paginate with filtered results
                paginateFilteredTable(visibleRows);
            }

            function paginateFilteredTable(rows) {
                const table = document.querySelector('.incident-table');
                if (!table) return;
                const tbody = table.querySelector('tbody');
                if (!tbody) return;
                
                // Remove existing pagination if any
                let existingPagDiv = table.nextElementSibling;
                if (existingPagDiv && existingPagDiv.classList.contains('pagination')) {
                    existingPagDiv.remove();
                }
                
                // If no rows, don't create pagination
                if (rows.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:20px;color:#999;">No records found</td></tr>';
                    return;
                }
                
                const rowsPerPage = 10;
                let currentPage = 1;
                const totalPages = Math.ceil(rows.length / rowsPerPage);

                function renderPage(page) {
                    tbody.innerHTML = '';
                    const start = (page - 1) * rowsPerPage;
                    const end = start + rowsPerPage;
                    rows.slice(start, end).forEach(row => tbody.appendChild(row));
                    renderPagination(page);
                }
                
                function renderPagination(page) {
                    // Remove old pagination
                    let oldPagDiv = table.nextElementSibling;
                    if (oldPagDiv && oldPagDiv.classList.contains('pagination')) {
                        oldPagDiv.remove();
                    }
                    
                    // Only show pagination if more than 1 page
                    if (totalPages <= 1) return;
                    
                    const pagDiv = document.createElement('div');
                    pagDiv.className = 'pagination';
                    table.parentNode.insertBefore(pagDiv, table.nextSibling);
                    
                    const prevBtn = document.createElement('button');
                    prevBtn.innerHTML = '&#x25C0;';
                    prevBtn.className = 'prev-btn';
                    prevBtn.disabled = page === 1;
                    prevBtn.onclick = () => { if (page > 1) renderPage(page - 1); };
                    pagDiv.appendChild(prevBtn);
                    
                    const nextBtn = document.createElement('button');
                    nextBtn.innerHTML = '&#x25B6;';
                    nextBtn.className = 'next-btn';
                    nextBtn.disabled = page === totalPages;
                    nextBtn.onclick = () => { if (page < totalPages) renderPage(page + 1); };
                    pagDiv.appendChild(nextBtn);
                }
                
                renderPage(currentPage);
            }

            // Pagination Function - From monthly_reports.php
            function paginateTable(tableClass, rowsPerPage) {
                const table = document.querySelector('.' + tableClass);
                if (!table) return;
                const tbody = table.querySelector('tbody');
                if (!tbody) return;
                const rows = Array.from(tbody.querySelectorAll('tr'));
                
                // Remove existing pagination
                let existingPagDiv = table.nextElementSibling;
                if (existingPagDiv && existingPagDiv.classList.contains('pagination')) {
                    existingPagDiv.remove();
                }
                
                // Don't paginate if no rows or only 1 page
                if (rows.length === 0 || rows.length <= rowsPerPage) {
                    return;
                }
                
                let currentPage = 1;
                const totalPages = Math.ceil(rows.length / rowsPerPage);

                function renderPage(page) {
                    tbody.innerHTML = '';
                    const start = (page - 1) * rowsPerPage;
                    const end = start + rowsPerPage;
                    rows.slice(start, end).forEach(row => tbody.appendChild(row));
                    renderPagination(page);
                }
                
                function renderPagination(page) {
                    // Remove old pagination
                    let oldPagDiv = table.nextElementSibling;
                    if (oldPagDiv && oldPagDiv.classList.contains('pagination')) {
                        oldPagDiv.remove();
                    }
                    
                    const pagDiv = document.createElement('div');
                    pagDiv.className = 'pagination';
                    table.parentNode.insertBefore(pagDiv, table.nextSibling);
                    
                    const prevBtn = document.createElement('button');
                    prevBtn.innerHTML = '&#x25C0;'; // Left arrow
                    prevBtn.className = 'prev-btn';
                    prevBtn.disabled = page === 1;
                    prevBtn.onclick = () => { if (page > 1) renderPage(page - 1); };
                    pagDiv.appendChild(prevBtn);
                    
                    const nextBtn = document.createElement('button');
                    nextBtn.innerHTML = '&#x25B6;'; // Right arrow
                    nextBtn.className = 'next-btn';
                    nextBtn.disabled = page === totalPages;
                    nextBtn.onclick = () => { if (page < totalPages) renderPage(page + 1); };
                    pagDiv.appendChild(nextBtn);
                }
                renderPage(currentPage);
            }

            document.addEventListener('DOMContentLoaded', function() {
                paginateTable('incident-table', 10);
            });
            </script>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var toDate = document.getElementsByName('to_date')[0];
        var today = new Date().toISOString().split('T')[0];
        if (toDate) {
            toDate.setAttribute('max', today);
            toDate.addEventListener('change', function () {
                if (toDate.value > today) {
                    toDate.value = today;
                }
            });
        }
    });
    </script>
    <script>
    window.addEventListener('DOMContentLoaded', function () {
        // Auto-activate Incident Records tab if hash is present
        if (window.location.hash === "#tab-records") {
            showTab('tab-records');
            document.getElementById('tab-records').scrollIntoView({behavior: "smooth"});
        }
    });
    </script>
    <script>
    function showTab(tabId) {
        document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
        document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
        document.getElementById(tabId).style.display = 'block';
        event.target.classList.add('active');
    }
    </script>
    <script>
    function openEditIncidentModal(row) {
        if (typeof row === 'string') row = JSON.parse(row);
        document.getElementById('edit_incident_id').value = row.incident_id;
        document.getElementById('edit_student_id').value = row.student_id;
        // Use created_at for time if available, fallback to incident_date
        var dateVal = row.created_at ? row.created_at.replace(' ', 'T') : (row.incident_date ? row.incident_date.replace(' ', 'T') : '');
        document.getElementById('edit_incident_date').value = dateVal;
        document.getElementById('edit_description').value = row.description;
        document.getElementById('edit_action_taken').value = row.action_taken;
        document.getElementById('edit_reported_by').value = row.reported_by;
        var modal = document.getElementById('editIncidentModal');
        modal.style.display = 'flex';
    }
    function closeEditIncidentModal() {
        var modal = document.getElementById('editIncidentModal');
        modal.style.display = 'none';
    }
    document.getElementById('editIncidentForm')?.addEventListener('submit', function() {
        closeEditIncidentModal();
    });

    // Capitalize first letter of each word in Reported By fields
    function capitalizeWords(input) {
        input.addEventListener('input', function(e) {
            let value = e.target.value;
            let words = value.split(' ');
            let capitalizedWords = words.map(word => {
                if (word.length > 0) {
                    return word.charAt(0).toUpperCase() + word.slice(1).toLowerCase();
                }
                return word;
            });
            e.target.value = capitalizedWords.join(' ');
        });
    }

    // Apply to both add and edit forms
    const reportedByAdd = document.getElementById('reported_by');
    const reportedByEdit = document.getElementById('edit_reported_by');
    
    if (reportedByAdd) capitalizeWords(reportedByAdd);
    if (reportedByEdit) capitalizeWords(reportedByEdit);
    </script>
    
    <!-- SweetAlert Notification -->
    <?php 
    // Retrieve notification from session
    $notification = $_SESSION['notification'] ?? null;
    if ($notification) {
        unset($_SESSION['notification']); // Clear notification after retrieving
    }
    ?>
    <?php if ($notification): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: '<?php echo $notification['type']; ?>',
                title: '<?php echo $notification['title']; ?>',
                text: '<?php echo $notification['message']; ?>',
                confirmButtonColor: '<?php echo $notification['type'] === 'success' ? '#28a745' : '#dc3545'; ?>',
                confirmButtonText: 'OK',
                timer: <?php echo $notification['type'] === 'success' ? '3000' : 'null'; ?>,
                timerProgressBar: <?php echo $notification['type'] === 'success' ? 'true' : 'false'; ?>
            });
        });
    </script>
    <?php endif; ?>
    
    <!-- Edit Incident Modal -->
    <div id="editIncidentModal" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.2); z-index:9999; align-items:center; justify-content:center;">
        <div style="background:var(--background-color2); color:var(--text-color); padding:2em; border-radius:8px; min-width:300px; max-width:90vw; position:relative;">
            <button onclick="closeEditIncidentModal()" style="position:absolute; top:10px; right:10px; background:none; border:none; color:var(--text-color); font-size:1.2em; cursor:pointer;"><i class='fa fa-times'></i></button>
            <form method="POST" id="editIncidentForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="incident_id" id="edit_incident_id">
                <label>School ID</label>
                <input type="text" name="student_id" id="edit_student_id" required>
                <label>Incident Date & Time</label>
                <input type="datetime-local" name="incident_date" id="edit_incident_date" required>
                <label>Description</label>
                <textarea name="description" id="edit_description" required></textarea>
                <label>Action Taken</label>
                <textarea name="action_taken" id="edit_action_taken"></textarea>
                <label>Reported By</label>
                <input type="text" name="reported_by" id="edit_reported_by" required style="text-transform: capitalize;">
                <button type="submit">Save Changes</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>