<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>



<!-- Page Transition Overlay -->
<div class="page-transition-overlay" id="pageTransitionOverlay">
    <div class="page-transition-spinner"></div>
</div>

<!-- Mobile Menu Toggle Button -->
<button class="mobile-menu-toggle" id="mobileMenuToggle" onclick="toggleMobileMenu()">
    <i class="fa-solid fa-bars"></i>
</button>

<!-- Mobile Overlay -->
<div class="mobile-overlay" id="mobileOverlay" onclick="toggleMobileMenu()"></div>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">

    <div class="sidebar-header">
        <img src="../system_images/ckcm_logo.png" alt="CKCM Logo" class="logo">
        <h2 class="gradient-text">Clinic | CKCM, Inc.</h2>
        <em style="color:#d0d0d0; font-size:1rem; margin-top: 5px;">v.1</em>
        <!-- Close button for mobile -->
        <button class="mobile-close-btn" onclick="toggleMobileMenu()">
            <i class="fa-solid fa-times"></i>
        </button>
    </div>


    <div class="sidebar-menu">
        <div>
            <div class="mini-menu">
                <label for="">Home</label>
                <a href="dashboard.php" title="dashboard"
                    class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-chart-simple"></i> <span>Dashboard</span></a>



                <div class="dropdown">
                    <a href="#" class="dropdown-toggle" title="Documents">
                        <i class="fa-solid fa-folder-open"></i><span>Printables</span> <i
                            class="fa-solid fa-chevron-down dropdown-icon" style="margin-left:20px;"></i>
                    </a>
                    <div class="dropdown-menu">
                        <a href="student_reports.php" title="Student Documents"
                            class="<?php echo ($current_page == 'student_reports.php') ? 'active' : ''; ?>">
                            <i class="fa-solid fa-file"></i> <span>Student Documents</span>
                        </a>
                        <!-- <a href="record_reports.php" title="Record Documents" class="<?php echo ($current_page == 'record_reports.php') ? 'active' : ''; ?>">
                            <i class="fa-solid fa-paste"></i> <span>Record Document</span>
                        </a> -->
                    </div>
                </div>
            </div>

            <div class="mini-menu">
                <label for="">Operation</label>
                <a href="monitoring.php" title="Monitoring"
                    class="<?php echo ($current_page == 'monitoring.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-diagram-project"></i> <span>Monitoring</span></a>
                <a href="reminders.php" title="Reminders"
                    class="<?php echo ($current_page == 'reminders.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-bell"></i> <span>Reminders</span></a>
                <a href="students.php" title="Students"
                    class="<?php echo ($current_page == 'students.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-user-graduate"></i> <span>Students</span></a>
                <a href="records.php" title="Walk-in Records"
                    class="<?php echo ($current_page == 'records.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-clipboard"></i> <span>Walk-in Records</span></a>
                <a href="course_settings.php" title="Courses"
                    class="<?php echo ($current_page == 'course_settings.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-building"></i> <span>Program</span></a>
                <a href="medicines.php" title="Medicines"
                    class="<?php echo ($current_page == 'medicines.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-pills"></i> <span>Medicines</span></a>
                <a href="incidents.php" title="Emergency Reports"
                    class="<?php echo ($current_page == 'incidents.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-triangle-exclamation"></i> <span>Emergency Reports</span></a>
                <a href="monthly_reports.php" title="Reports"
                    class="<?php echo ($current_page == 'monthly_reports.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-chart-column"></i> <span>Reports</span></a>
            </div>

            <div class="mini-menu">
                <label for="">Academic</label>
                <a href="academic_year.php" title="Academic Year"
                    class="<?php echo ($current_page == 'academic_year.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-calendar-days"></i> <span>Academic Year</span></a>
                <a href="archives.php" title="Archives"
                    class="<?php echo ($current_page == 'archives.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-box-archive"></i> <span>Archives</span></a>
            </div>

            <div class="mini-menu">
                <label for="">Settings</label>
                <a href="nurse_settings.php" title="Nurse Settings"
                    class="<?php echo ($current_page == 'nurse_settings.php') ? 'active' : ''; ?>"><i
                        class="fa-solid fa-gears"></i> <span>Nurse</span></a>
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
    // Simple page transition function (content area only, no fade effects)
    function navigateWithTransition(url) {
        const overlay = document.getElementById('pageTransitionOverlay');
        if (overlay) {
            overlay.classList.add('active');
        }
        // Navigate immediately - overlay just shows while loading
        window.location.href = url;
    }

    // Mobile menu toggle function
    function toggleMobileMenu() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('mobileOverlay');
        const body = document.body;
        
        sidebar.classList.toggle('mobile-active');
        overlay.classList.toggle('active');
        body.classList.toggle('menu-open');
    }

    // Close menu when clicking on a link (mobile)
    document.addEventListener("DOMContentLoaded", function () {
        const dropdownToggle = document.querySelector(".dropdown-toggle");
        const dropdown = document.querySelector(".dropdown");

        if (dropdownToggle && dropdown) {
            dropdownToggle.addEventListener("click", function (e) {
                e.preventDefault();
                dropdown.classList.toggle("active");
            });
        }

        // Add simple transition to navigation links
        const sidebarLinks = document.querySelectorAll('.sidebar a:not(.dropdown-toggle)');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                
                // Only apply transition for internal links
                if (href && !href.startsWith('#') && !href.startsWith('javascript:')) {
                    e.preventDefault();
                    
                    // Close mobile menu if open
                    if (window.innerWidth <= 768) {
                        toggleMobileMenu();
                    }
                    
                    // Show overlay and navigate (instant, no delay)
                    navigateWithTransition(href);
                }
            });
        });

        // Add swipe gesture support for mobile
        let touchStartX = 0;
        let touchEndX = 0;
        
        document.addEventListener('touchstart', function(e) {
            touchStartX = e.changedTouches[0].screenX;
        }, false);
        
        document.addEventListener('touchend', function(e) {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, false);
        
        function handleSwipe() {
            const sidebar = document.getElementById('sidebar');
            const isMobile = window.innerWidth <= 768;
            
            if (!isMobile) return;
            
            // Swipe from left edge to open (swipe right)
            if (touchStartX < 50 && touchEndX > touchStartX + 50) {
                if (!sidebar.classList.contains('mobile-active')) {
                    toggleMobileMenu();
                }
            }
            
            // Swipe left to close
            if (touchStartX > touchEndX + 50 && sidebar.classList.contains('mobile-active')) {
                toggleMobileMenu();
            }
        }
    });
</script>



<!-- All sidebar styles moved to main.css for consistency across all pages -->