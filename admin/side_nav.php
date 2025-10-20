<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>



<!-- Sidebar -->
<div class="sidebar" id="sidebar">

    <div class="sidebar-header">
        <img src="../system_images/ckcm_logo.png" alt="CKCM Logo" class="logo">
        <h2 class="gradient-text">Clinic | CKCM, Inc.</h2>
        <em style="color:#d0d0d0; font-size:1rem; margin-top: 5px;">Admin Panel</em>
    </div>


    <div class="sidebar-menu">
        <div>
            <div class="mini-menu">
                <label for="">Overview</label>
                <a href="dashboard.php" title="dashboard"
                    class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-chart-line"></i> <span>Dashboard</span></a>
            </div>

            <div class="mini-menu">
                <label for="">Reports & Analytics</label>
                <a href="system_reports.php" title="System Reports"
                    class="<?php echo ($current_page == 'system_reports.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-chart-column"></i> <span>Reports</span></a>
                <a href="analytics.php" title="Analytics"
                    class="<?php echo ($current_page == 'analytics.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-chart-pie"></i> <span>Analytics</span></a>
            </div>

            <div class="mini-menu">
                <label for="">System Management</label>
                <a href="data_export.php" title="Data Export"
                    class="<?php echo ($current_page == 'data_export.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-download"></i> <span>Data Export</span></a>
                <a href="audit_logs.php" title="Audit Logs"
                    class="<?php echo ($current_page == 'audit_logs.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-list-check"></i> <span>Audit Logs</span></a>
                <a href="system_settings.php" title="System Settings"
                    class="<?php echo ($current_page == 'system_settings.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-gears"></i> <span>System Settings</span></a>
            </div>
            
            <a class="logout-btn" id="logout-btn" href="#"><i class="fa-solid fa-right-from-bracket fa-flip-horizontal"></i>
                <span>Logout</span></a>
        </div>
    </div>
</div>





<script>
    document.getElementById('logout-btn').addEventListener('click', function (e) {
        e.preventDefault(); // Prevent default link behavior
        Swal.fire({
            title: 'Are you sure?',
            text: "You will be logged out of your session.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, log out!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                // Redirect to the logout page
                window.location.href = 'logout.php';
            }
        });
    });
</script>




<!-- Collapsed sidebar styles moved to main.css for consistency -->








<!-- Dropdown styles moved to main.css for consistency -->


<script>
    document.addEventListener("DOMContentLoaded", function () {
        const dropdownToggle = document.querySelector(".dropdown-toggle");
        const dropdown = document.querySelector(".dropdown");

        if (dropdownToggle && dropdown) {
            dropdownToggle.addEventListener("click", function (e) {
                e.preventDefault();
                dropdown.classList.toggle("active");
            });
        }
    });
</script>



<!-- All sidebar styles moved to main.css for consistency across all pages -->
