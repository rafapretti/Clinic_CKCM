<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in, else redirect to login page
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title> Clinic Admin | Dashboard CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
</head>

<body>
    <?php include 'side_nav.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <?php include 'header.php'; ?>

        <div class="content" style="overflow: auto;">
            <?php
            // Database connection
            require '../config/db_connect.php';

            // Fetch total number of students
            $students_query = "SELECT COUNT(*) AS total_students FROM student_tbl";
            $students_result = mysqli_query($conn, $students_query);
            $students_data = mysqli_fetch_assoc($students_result);
            $total_students = $students_data['total_students'];

            // Fetch total number of records
            $records_query = "SELECT COUNT(*) AS total_records FROM record_tbl";
            $records_result = mysqli_query($conn, $records_query);
            $records_data = mysqli_fetch_assoc($records_result);
            $total_records = $records_data['total_records'];

            // Fetch total number of medicines
            $medicines_query = "SELECT COUNT(*) AS total_medicines FROM medicines_tbl";
            $medicines_result = mysqli_query($conn, $medicines_query);
            $medicines_data = mysqli_fetch_assoc($medicines_result);
            $total_medicines = $medicines_data['total_medicines'];

            // Sanitize and validate date input to prevent glitches and ensure valid ranges
            $from_date = isset($_GET['from_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from_date']) ? $_GET['from_date'] : date('Y-m-01');
            $to_date = isset($_GET['to_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to_date']) ? $_GET['to_date'] : date('Y-m-d');
            if (strtotime($from_date) > strtotime($to_date)) {
                $from_date = $to_date;
            }

            // Generate a list of all dates between from_date and to_date
            $date_range = [];
            $current_date = $from_date;
            while (strtotime($current_date) <= strtotime($to_date)) {
                $date_range[] = $current_date;
                $current_date = date('Y-m-d', strtotime($current_date . ' +1 day'));
            }

            // Fetch total visits per day within the selected date range
            $visits_query = "SELECT record_date, COUNT(*) AS visits_per_day 
                             FROM record_tbl 
                             WHERE record_date BETWEEN '$from_date' AND '$to_date' 
                             GROUP BY record_date";
            $visits_result = mysqli_query($conn, $visits_query);

            // Map visits data to the date range
            $visits_data = [];
            while ($row = mysqli_fetch_assoc($visits_result)) {
                $visits_data[$row['record_date']] = $row['visits_per_day'];
            }

            // Prepare data for the graph
            $visit_dates = [];
            $visit_counts = [];
            foreach ($date_range as $date) {
                $visit_dates[] = $date;
                $visit_counts[] = isset($visits_data[$date]) ? $visits_data[$date] : 0;
            }
            ?>

            <div class="dashboard-stats"
                style="display: flex; flex-direction: column; padding: 10px; height:100%; width: 100%; ">

                <div style="display: flex; flex-direction: row; flex-wrap: wrap; gap: 10px; ">
                    <div class="stat">
                        <h3>Total Students</h3>
                        <p><i class="fa-solid fa-user-graduate"></i> <?php echo $total_students; ?></p>
                    </div>
                    <div class="stat">
                        <h3>Total Records</h3>
                        <p><i class="fa-solid fa-clipboard"></i> <?php echo $total_records; ?></p>
                    </div>
                    <div class="stat">
                        <h3>Total Medicines (available)</h3>
                        <p><i class="fa-solid fa-pills"></i> <?php echo $total_medicines; ?></p>
                    </div>

                    <div class="stat">
                        <h3>Total Visits</h3>
                        <p><i class="fa-solid fa-person-walking-dashed-line-arrow-right"></i> <?php echo array_sum($visit_counts); ?></p>
                    </div>


                </div>

                <div class="stat" style="margin-top: 10px;  overflow: auto;">
                    <form method="GET" class="date-filter">
                        <label for="from_date">From:</label>
                        <input type="date" id="from_date" name="from_date" value="<?php echo $from_date; ?>">
                        <label for="to_date">To:</label>
                        <input type="date" id="to_date" name="to_date" value="<?php echo $to_date; ?>">
                        <button type="submit">Filter</button>
                    </form>
                    <canvas id="visitsChart" width="200" height="100"></canvas>
                </div>




            </div>



            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script>
                const ctx = document.getElementById('visitsChart').getContext('2d');
                const visitsChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: <?php echo json_encode($visit_dates); ?>,
                        datasets: [{
                            label: 'Visits Per Day',
                            data: <?php echo json_encode($visit_counts); ?>,
                            backgroundColor: '#b542004d',
                            borderColor: '#EB5704',
                            borderWidth: 1,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top'
                            }
                        },
                        scales: {
                            x: {
                                title: {
                                    display: true,
                                    text: 'Date'
                                }
                            },
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Number of Visits'
                                }
                            }
                        }
                    }
                });
            </script>

            <style>
                .dashboard-stats {
                    display: flex;
                    justify-content: space-around;
                    margin-bottom: 20px;
                }

                .stat {
                    text-align: center;
                    padding: 10px;
                    border: 1px solid var(--border-color);
                    border-radius: 5px;
                    min-width: 300px;
                    flex-grow: 1;
                    background-color:var(--background-color);
                }

                .stat h3 {
                    margin: 0;
                    font-size: 1.5rem;
                    color: var(--text-color);
                }

                .stat p {
                    margin: 5px 0 0;
                    font-size: 1.8rem;
                    font-weight: bold;
                    color:#EB5704;
                }

                .date-filter {
                    margin-bottom: 20px;
                    display: flex;
                    justify-content: center;
                    gap: 10px;
                }

                .date-filter label {
                    font-size: 14px;
                    font-weight: bold;
                    color: var(--text-color);
                }

                .date-filter input {
                    padding: 5px;
                    font-size: 14px;
            
                }

                .date-filter button {
                    padding: 5px 10px;
                    font-size: 14px;
                    background-color: #EB5704;
                    color: #fff;
                    border: none;
                    border-radius: 3px;
                    cursor: pointer;
                }

                .date-filter button:hover {
                    background-color: #0056b3;
                }
            </style>
        </div>
    </div>
</body>

</html>

<style>
    /* Main Content */
    .main-content {
        display: flex;
        flex-direction: column;
        width: 100%;
    }
</style>