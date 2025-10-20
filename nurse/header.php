<header>
    <div class="header-container">
        <img src="../system_images/ckcm_logo.png" alt="CKCM Clinic Logo" class="logo">
        <h1 class="gradient-text" style="font-size:1.5rem">Clinic | CKCM, Inc. <em style="color:#d0d0d0; font-size:1rem">v.1</em></h1>
    </div>
    <div class="burger-menu" onclick="toggleNurseMenu()">
        <div></div>
        <div></div>
        <div></div>
    </div>
    <ul class="nav-links">
        <!-- Home Section -->
        <li class="menu-section-label">HOME</li>
        <li><a href="dashboard.php"><i class="fa-solid fa-chart-simple"></i> Dashboard</a></li>
        <li><a href="student_reports.php"><i class="fa-solid fa-file"></i> Student Documents</a></li>
        
        <!-- Operation Section -->
        <li class="menu-section-label">OPERATION</li>
        <li><a href="monitoring.php"><i class="fa-solid fa-diagram-project"></i> Monitoring</a></li>
        <li><a href="reminders.php"><i class="fa-solid fa-bell"></i> Reminders</a></li>
        <li><a href="students.php"><i class="fa-solid fa-user-graduate"></i> Students</a></li>
        <li><a href="records.php"><i class="fa-solid fa-clipboard"></i> Walk-in Records</a></li>
        <li><a href="course_settings.php"><i class="fa-solid fa-building"></i> Program</a></li>
        <li><a href="medicines.php"><i class="fa-solid fa-pills"></i> Medicines</a></li>
        <li><a href="incidents.php"><i class="fa-solid fa-triangle-exclamation"></i> Emergency Reports</a></li>
        <li><a href="monthly_reports.php"><i class="fa-solid fa-chart-column"></i> Reports</a></li>
        
        <!-- Academic Section -->
        <li class="menu-section-label">ACADEMIC</li>
        <li><a href="academic_year.php"><i class="fa-solid fa-calendar-days"></i> Academic Year</a></li>
        <li><a href="archives.php"><i class="fa-solid fa-box-archive"></i> Archives</a></li>
        
        <!-- Settings Section -->
        <li class="menu-section-label">SETTINGS</li>
        <li><a href="nurse_settings.php"><i class="fa-solid fa-gears"></i> Nurse Settings</a></li>
        
        <!-- Logout -->
        <li><a href="#" id="nurseLogoutButton"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
    </ul>
    
    <!-- Desktop profile and icons (hidden on mobile) -->
    <div class="desktop-only" style="display: flex; align-items: center; gap: 20px;">
        <div class="admin-profile">
            <i class="fa-solid fa-left-right" id="toggle-sidebar-btn" title="Toggle Sidebar"></i>
            <img src="../admin_pic/<?php echo $_SESSION['admin_pic']; ?>" alt="">
            <p><strong style="text-transform:capitalize;"><?php echo $_SESSION['admin_position'] ?> | </strong><?php echo $_SESSION['admin_name'] ?></p>
        </div>
        <div class="icon-container">
            <i class="fa-solid fa-circle-half-stroke" id="dark-mode-btn" title="Change mode"></i>
            <i class="fa-solid fa-expand" id="fullscreen-btn" title="Expand"></i>
        </div>
    </div>
</header>


<script>
    // Mobile menu toggle function
    function toggleNurseMenu() {
        const navLinks = document.querySelector('.nav-links');
        const burgerMenu = document.querySelector('.burger-menu');
        
        navLinks.classList.toggle('active');
        burgerMenu.classList.toggle('open');
    }

    // Logout button handler
    const nurseLogoutButton = document.getElementById('nurseLogoutButton');
    if (nurseLogoutButton) {
        nurseLogoutButton.addEventListener('click', (e) => {
            e.preventDefault();
            Swal.fire({
                title: 'Are you sure?',
                text: "You will be logged out of your session.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, logout',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'nurse_logout.php';
                }
            });
        });
    }

    // Desktop functionality
    const fullscreenBtn = document.getElementById('fullscreen-btn');
    const darkModeBtn = document.getElementById('dark-mode-btn');
    const toggleSidebarBtn = document.getElementById('toggle-sidebar-btn');
    const sidebar = document.getElementById('sidebar');

    if (fullscreenBtn) {
        fullscreenBtn.addEventListener('click', () => {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().then(() => {
                    fullscreenBtn.classList.remove('fa-expand');
                    fullscreenBtn.classList.add('fa-compress');
                    fullscreenBtn.setAttribute('title', 'Compress');
                    localStorage.setItem('fullscreen', 'enabled');
                }).catch(err => {
                    console.error(`Error attempting to enable fullscreen: ${err.message}`);
                });
            } else {
                document.exitFullscreen().then(() => {
                    fullscreenBtn.classList.remove('fa-compress');
                    fullscreenBtn.classList.add('fa-expand');
                    fullscreenBtn.setAttribute('title', 'Expand');
                    localStorage.setItem('fullscreen', 'disabled');
                }).catch(err => {
                    console.error(`Error attempting to exit fullscreen: ${err.message}`);
                });
            }
        });
    }

    if (darkModeBtn) {
        darkModeBtn.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light');
        });
    }

    if (localStorage.getItem('theme') === 'dark') {
        document.body.classList.add('dark-mode');
    }

    if (toggleSidebarBtn) {
        toggleSidebarBtn.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            localStorage.setItem('sidebarState', sidebar.classList.contains('collapsed') ? 'collapsed' : 'expanded');
        });
    }

    if (localStorage.getItem('sidebarState') === 'collapsed' && sidebar) {
        sidebar.classList.add('collapsed');
    }

    if (localStorage.getItem('fullscreen') === 'enabled' && fullscreenBtn) {
        document.documentElement.requestFullscreen();
        fullscreenBtn.classList.remove('fa-expand');
        fullscreenBtn.classList.add('fa-compress');
        fullscreenBtn.setAttribute('title', 'Compress');
    }
</script>

<style>
    .collapsed {
        width: 55px;
        overflow: hidden;
        transition: ease-in-out 0.3s;
    }
</style>

<style>
    header {
        background-color: var(--color3b);
        color: white;
        padding: 10px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: sticky;
        top: 0;
        z-index: 1000;
        box-shadow: rgba(50, 50, 93, 0.25) 0px 6px 12px -2px, rgba(0, 0, 0, 0.3) 0px 3px 7px -3px;
        border-bottom: 1px solid var(--text-hover);
    }

    header ul i {
        margin-right: 5px;
    }

    .header-container {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    img.logo {
        height: 30px;
    }

    .burger-menu {
        display: block;
        cursor: pointer;
    }

    .burger-menu div {
        width: 25px;
        height: 3px;
        background-color: white;
        margin: 5px 0;
        transition: 0.3s;
    }

    .burger-menu.open div:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
    }

    .burger-menu.open div:nth-child(2) {
        opacity: 0;
    }

    .burger-menu.open div:nth-child(3) {
        transform: rotate(-45deg) translate(5px, -5px);
    }

    .nav-links {
        list-style: none;
        padding: 0;
        margin: 0;
        display: none;
        flex-direction: column;
        position: absolute;
        top: 100%;
        right: 0;
        background-color: var(--color3b);
        width: 100%;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .nav-links.active {
        display: flex;
    }

    .nav-links li {
        text-align: center;
    }

    .nav-links li.menu-section-label {
        color: #999;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 12px 15px 8px 15px;
        text-align: left;
        letter-spacing: 1px;
        background-color: var(--color3b);
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    .nav-links li a {
        color: white;
        text-decoration: none;
        font-weight: bold;
        padding: 15px;
        display: block;
        transition: background-color 0.3s;
        border: 1px solid var(--color3b);
        background-color: var(--color3);
    }

    .nav-links li a:hover {
        background-color: var(--color2);
    }

    .icon-container {
        display: flex;
        gap: 20px;
        margin-right: 20px;
    }

    .icon-container i {
        color: var(--text-color);
        position: relative;
        cursor: pointer;
    }

    .icon-container i:hover::after {
        content: attr(title);
        position: absolute;
        top: 100%;
        left: 50%;
        transform: translateX(-50%);
        background-color: var(--color4);
        color: var(--text-color2);
        padding: 5px 10px;
        border-radius: 5px;
        font-size: 0.9rem;
        white-space: nowrap;
        z-index: 10;
        box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
    }

    .admin-profile {
        display: flex;
        gap: 10px;
        align-items: center;
        padding: 0;
        color: var(--text-color);
    }

    .admin-profile img {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        object-fit: cover;
    }

    .admin-profile p {
        margin: 0;
        font-size: 0.95rem;
    }

    .admin-profile i {
        cursor: pointer;
    }

    /* Hide desktop icons on mobile */
    @media (max-width: 768px) {
        .desktop-only {
            display: none !important;
        }

        /* Hide the sidebar on mobile */
        .sidebar,
        #sidebar {
            display: none !important;
            transform: translateX(-100%) !important;
            visibility: hidden !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }

        /* Hide the purple mobile menu toggle button */
        .mobile-menu-toggle,
        #mobileMenuToggle {
            display: none !important;
            visibility: hidden !important;
        }

        /* Hide the mobile overlay */
        .mobile-overlay,
        #mobileOverlay {
            display: none !important;
            visibility: hidden !important;
        }

        /* Adjust main content to take full width */
        .main-content {
            margin-left: 0 !important;
            width: 100% !important;
            padding-left: 0 !important;
        }

        /* Ensure body doesn't have sidebar spacing */
        body {
            padding-left: 0 !important;
        }

        header ul {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .nav-links li a {
            border: 1px solid var(--color3b);
            background-color: var(--color3);
        }

        .header-container h1 {
            font-size: 1.2rem !important;
        }

        .header-container h1 em {
            font-size: 0.8rem !important;
        }

        /* Make sure content area takes full width */
        .content,
        .content-container {
            width: 100% !important;
            margin-left: 0 !important;
            padding-left: 10px !important;
            padding-right: 10px !important;
        }
    }

    /* Show desktop layout on larger screens */
    @media (min-width: 769px) {
        .burger-menu {
            display: none;
        }

        .nav-links {
            display: none !important; /* Hide mobile menu on desktop */
        }

        .desktop-only {
            display: flex !important;
        }

        header {
            background-color: var(--color4);
            border-bottom: 1px solid var(--border-color);
        }

        .header-container {
            display: none; /* Hide logo/title on desktop */
        }
    }
</style>