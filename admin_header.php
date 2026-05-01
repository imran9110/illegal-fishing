<?php
// admin_header.php - Include this at the top of ALL pages for admin view
// Note: session_start() is already called in the parent file

// Check if user is logged in
$isLoggedIn = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$userRole = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? 'Admin';

// If not logged in or not admin, redirect to login
if (!$isLoggedIn || $userRole !== 'admin') {
    header('Location: login.php');
    exit();
}

// Get database connection for admin stats
require_once 'config/database.php';
$conn = Database::getConnection();

// Get admin stats for sidebar
$totalUsers = 0;
$totalReports = 0;
$pendingReports = 0;

if ($conn) {
    try {
        $userStmt = $conn->query("SELECT COUNT(*) as total FROM users");
        if ($userStmt) $totalUsers = $userStmt->fetchColumn();
    } catch (PDOException $e) {}
    
    try {
        $reportStmt = $conn->query("SELECT COUNT(*) as total FROM reports");
        if ($reportStmt) $totalReports = $reportStmt->fetchColumn();
    } catch (PDOException $e) {}
    
    try {
        $pendingStmt = $conn->query("SELECT COUNT(*) as total FROM reports WHERE status = 'pending'");
        if ($pendingStmt) $pendingReports = $pendingStmt->fetchColumn();
    } catch (PDOException $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0a1928, #0a1a2f);
            color: #e2e8f0;
            overflow-x: hidden;
        }

        /* Admin Layout */
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar - Collapsible */
        .admin-sidebar {
            width: 280px;
            background: linear-gradient(180deg, #0a1928, #06121e);
            border-right: 1px solid rgba(0, 212, 255, 0.2);
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            overflow-y: auto;
            z-index: 100;
            transition: all 0.3s ease-in-out;
        }

        /* COLLAPSED SIDEBAR STYLES */
        .admin-sidebar.collapsed {
            width: 80px;
        }

        .admin-sidebar.collapsed .sidebar-header h3,
        .admin-sidebar.collapsed .sidebar-header p,
        .admin-sidebar.collapsed .admin-badge,
        .admin-sidebar.collapsed .nav-text,
        .admin-sidebar.collapsed .nav-badge,
        .admin-sidebar.collapsed .sidebar-stats,
        .admin-sidebar.collapsed .nav-section-title {
            display: none;
        }

        .admin-sidebar.collapsed .sidebar-logo {
            width: 40px;
            height: 40px;
            font-size: 1.2rem;
            margin: 0 auto;
        }

        .admin-sidebar.collapsed .nav-item {
            justify-content: center;
            padding: 12px 0;
        }

        .admin-sidebar.collapsed .nav-icon {
            font-size: 1.3rem;
            margin: 0;
        }

        .admin-sidebar.collapsed .sidebar-header {
            padding: 15px 0;
        }

        /* Main Content - adjusts when sidebar collapses */
        .admin-main {
            flex: 1;
            margin-left: 280px;
            min-height: 100vh;
            transition: margin-left 0.3s ease-in-out;
        }

        .admin-main.expanded {
            margin-left: 80px;
        }

        .sidebar-header {
            padding: 25px;
            text-align: center;
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s;
        }

        .sidebar-logo {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 15px;
            transition: all 0.3s;
        }

        .sidebar-header h3 {
            color: #00d4ff;
            font-size: 1.2rem;
        }

        .sidebar-header p {
            color: #94a3b8;
            font-size: 0.8rem;
            margin-top: 5px;
        }

        .admin-badge {
            display: inline-block;
            background: #ff6b6b;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            margin-top: 8px;
        }

        /* Sidebar Navigation */
        .sidebar-nav {
            padding: 20px 0;
        }

        .nav-section {
            margin-bottom: 25px;
        }

        .nav-section-title {
            padding: 10px 25px;
            color: #94a3b8;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 25px;
            color: #e2e8f0;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .nav-item:hover {
            background: rgba(0, 212, 255, 0.1);
            border-left-color: #00d4ff;
        }

        .nav-item.active {
            background: rgba(0, 212, 255, 0.15);
            border-left-color: #00d4ff;
            color: #00d4ff;
        }

        .nav-icon {
            width: 24px;
            font-size: 1.1rem;
        }

        .nav-text {
            font-size: 0.9rem;
            font-weight: 500;
        }

        .nav-badge {
            margin-left: auto;
            background: #ff6b6b;
            color: white;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.7rem;
        }

        /* Stats in Sidebar */
        .sidebar-stats {
            padding: 20px 25px;
            border-top: 1px solid rgba(0, 212, 255, 0.2);
            margin-top: 20px;
            transition: all 0.3s;
        }

        .stat-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 0.8rem;
        }

        .stat-row .label {
            color: #94a3b8;
        }

        .stat-row .value {
            color: #00d4ff;
            font-weight: 600;
        }

        /* Top Bar */
        .top-bar {
            background: rgba(10, 25, 40, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0, 212, 255, 0.2);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 99;
        }

        /* Toggle Button in Top Bar */
        .toggle-sidebar-btn {
            background: rgba(0, 212, 255, 0.2);
            border: none;
            color: #00d4ff;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.2rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
        }

        .toggle-sidebar-btn:hover {
            background: rgba(0, 212, 255, 0.4);
            transform: scale(1.05);
        }

        .top-bar-left {
            display: flex;
            align-items: center;
        }

        .page-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #00d4ff;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-name {
            color: #e2e8f0;
        }

        .logout-btn {
            background: linear-gradient(135deg, #ff6b6b, #ff4444);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 30px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255,68,68,0.4);
        }

        /* Content Area */
        .content-area {
            padding: 30px;
        }

        /* Mobile Toggle */
        .mobile-sidebar-toggle {
            display: none;
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            background: #00d4ff;
            border-radius: 50%;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 101;
            box-shadow: 0 5px 15px rgba(0,212,255,0.3);
            border: none;
            color: #0a1928;
            font-size: 1.2rem;
        }

        /* Welcome Box */
        .welcome-box {
            background: linear-gradient(135deg, rgba(0,212,255,0.1), rgba(0,136,170,0.05));
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(0,212,255,0.2);
        }

        .welcome-box h1 {
            color: #00d4ff;
            margin-bottom: 10px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .stat-card {
            background: rgba(10, 25, 40, 0.6);
            border-radius: 15px;
            padding: 20px;
            border: 1px solid rgba(0,212,255,0.2);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: #00d4ff;
        }

        .stat-card .icon {
            font-size: 2rem;
            margin-bottom: 15px;
        }

        .stat-card .number {
            font-size: 2rem;
            font-weight: 800;
            color: #00d4ff;
        }

        .stat-card .label {
            color: #94a3b8;
            margin-top: 5px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            .admin-sidebar.open {
                transform: translateX(0);
            }
            .admin-sidebar.collapsed {
                transform: translateX(-100%);
                width: 280px;
            }
            .admin-main {
                margin-left: 0 !important;
            }
            .mobile-sidebar-toggle {
                display: flex;
            }
            .toggle-sidebar-btn {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">👑</div>
                <h3>Admin Panel</h3>
                <p><?php echo htmlspecialchars($userName); ?></p>
                <span class="admin-badge">Administrator</span>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">MAIN</div>
                    <a href="admin_dashboard.php" class="nav-item" id="navDashboard">
                        <i class="fas fa-tachometer-alt nav-icon"></i>
                        <span class="nav-text">Dashboard</span>
                    </a>
                    <a href="index.php" class="nav-item" id="navHome">
                        <i class="fas fa-home nav-icon"></i>
                        <span class="nav-text">Website Home</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">MANAGEMENT</div>
                    <a href="view_users.php" class="nav-item" id="navUsers">
                        <i class="fas fa-users nav-icon"></i>
                        <span class="nav-text">All Users</span>
                        <span class="nav-badge"><?php echo $totalUsers; ?></span>
                    </a>
                    <a href="view_reports.php" class="nav-item" id="navReports">
                        <i class="fas fa-flag nav-icon"></i>
                        <span class="nav-text">All Reports</span>
                        <span class="nav-badge"><?php echo $totalReports; ?></span>
                    </a>
                    <a href="pending_reports.php" class="nav-item" id="navPending">
                        <i class="fas fa-clock nav-icon"></i>
                        <span class="nav-text">Pending Reports</span>
                        <span class="nav-badge"><?php echo $pendingReports; ?></span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">CONTENT</div>
                    <a href="statistics.php" class="nav-item" id="navStats">
                        <i class="fas fa-chart-line nav-icon"></i>
                        <span class="nav-text">Statistics</span>
                    </a>
                    <a href="world-map.php" class="nav-item" id="navMap">
                        <i class="fas fa-globe nav-icon"></i>
                        <span class="nav-text">World Map</span>
                    </a>
                    <a href="solutions.php" class="nav-item" id="navSolutions">
                        <i class="fas fa-lightbulb nav-icon"></i>
                        <span class="nav-text">Solutions</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">SYSTEM</div>
                    <a href="about.php" class="nav-item" id="navAbout">
                        <i class="fas fa-info-circle nav-icon"></i>
                        <span class="nav-text">About</span>
                    </a>
                    <a href="contact.php" class="nav-item" id="navContact">
                        <i class="fas fa-envelope nav-icon"></i>
                        <span class="nav-text">Contact</span>
                    </a>
                </div>
            </nav>

            <div class="sidebar-stats">
                <div class="stat-row">
                    <span class="label">Total Users</span>
                    <span class="value"><?php echo $totalUsers; ?></span>
                </div>
                <div class="stat-row">
                    <span class="label">Total Reports</span>
                    <span class="value"><?php echo $totalReports; ?></span>
                </div>
                <div class="stat-row">
                    <span class="label">Pending Review</span>
                    <span class="value"><?php echo $pendingReports; ?></span>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="admin-main" id="adminMain">
            <div class="top-bar">
                <div class="top-bar-left">
                    <button class="toggle-sidebar-btn" id="toggleSidebarBtn">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="page-title" id="pageTitle">Dashboard</div>
                </div>
                <div class="user-menu">
                    <span class="user-name">👑 <?php echo htmlspecialchars($userName); ?></span>
                    <a href="logout.php" class="logout-btn">🚪 Logout</a>
                </div>
            </div>
            <div class="content-area" id="contentArea">
                <!-- Page content will be displayed here -->
                <?php
                // This is where the original page content will go
                if (file_exists($current_page ?? '')) {
                    include $current_page;
                } else {
                    // Default dashboard content
                    ?>
                    <div class="welcome-box">
                        <h1>Welcome, <?php echo htmlspecialchars($userName); ?>!</h1>
                        <p>You are logged in as an Administrator. Use the sidebar to manage users, reports, and monitor the platform.</p>
                        <p><small>💡 Click the <i class="fas fa-bars"></i> icon in the top bar to collapse/expand the sidebar!</small></p>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="icon">👥</div>
                            <div class="number"><?php echo $totalUsers; ?></div>
                            <div class="label">Total Registered Users</div>
                        </div>
                        <div class="stat-card">
                            <div class="icon">📋</div>
                            <div class="number"><?php echo $totalReports; ?></div>
                            <div class="label">Total Reports Submitted</div>
                        </div>
                        <div class="stat-card">
                            <div class="icon">⏳</div>
                            <div class="number"><?php echo $pendingReports; ?></div>
                            <div class="label">Pending Reports</div>
                        </div>
                        <div class="stat-card">
                            <div class="icon">✅</div>
                            <div class="number"><?php echo $totalReports - $pendingReports; ?></div>
                            <div class="label">Resolved Reports</div>
                        </div>
                    </div>
                    <?php
                }
                ?>
            </div>
        </main>
    </div>

    <!-- Mobile Toggle Button -->
    <button class="mobile-sidebar-toggle" id="mobileSidebarToggle">
        <i class="fas fa-bars"></i>
    </button>

    <script>
        // Get elements
        const sidebar = document.getElementById('adminSidebar');
        const mainContent = document.getElementById('adminMain');
        const toggleBtn = document.getElementById('toggleSidebarBtn');
        const mobileToggleBtn = document.getElementById('mobileSidebarToggle');

        // Check localStorage for saved state
        let isCollapsed = localStorage.getItem('adminSidebarCollapsed') === 'true';

        // Function to toggle sidebar (collapse/expand)
        function toggleSidebar() {
            isCollapsed = !isCollapsed;
            
            if (isCollapsed) {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('expanded');
            } else {
                sidebar.classList.remove('collapsed');
                mainContent.classList.remove('expanded');
            }
            
            // Save state to localStorage
            localStorage.setItem('adminSidebarCollapsed', isCollapsed);
        }

        // Function to open sidebar on mobile
        function openMobileSidebar() {
            sidebar.classList.add('open');
        }

        function closeMobileSidebar() {
            sidebar.classList.remove('open');
        }

        // Toggle sidebar on button click (desktop)
        if (toggleBtn) {
            toggleBtn.addEventListener('click', toggleSidebar);
        }

        // Toggle sidebar on mobile
        if (mobileToggleBtn) {
            mobileToggleBtn.addEventListener('click', openMobileSidebar);
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 768) {
                if (sidebar && !sidebar.contains(event.target) && mobileToggleBtn && !mobileToggleBtn.contains(event.target)) {
                    closeMobileSidebar();
                }
            }
        });

        // Apply saved state on page load (only for desktop)
        if (isCollapsed && window.innerWidth > 768) {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
        }

        // Highlight active nav item based on current page
        const currentPage = window.location.pathname.split('/').pop();
        const navItems = {
            'admin_dashboard.php': 'navDashboard',
            'index.php': 'navHome',
            'view_users.php': 'navUsers',
            'view_reports.php': 'navReports',
            'pending_reports.php': 'navPending',
            'statistics.php': 'navStats',
            'world-map.php': 'navMap',
            'solutions.php': 'navSolutions',
            'about.php': 'navAbout',
            'contact.php': 'navContact'
        };
        
        const activeNavId = navItems[currentPage];
        if (activeNavId) {
            const activeElement = document.getElementById(activeNavId);
            if (activeElement) {
                activeElement.classList.add('active');
            }
        }
        
        // Update page title
        const pageTitles = {
            'admin_dashboard.php': 'Dashboard',
            'index.php': 'Website Home',
            'view_users.php': 'User Management',
            'view_reports.php': 'All Reports',
            'pending_reports.php': 'Pending Reports',
            'statistics.php': 'Statistics',
            'world-map.php': 'World Map',
            'solutions.php': 'Solutions',
            'about.php': 'About Us',
            'contact.php': 'Contact'
        };
        
        const titleElement = document.getElementById('pageTitle');
        if (titleElement && pageTitles[currentPage]) {
            titleElement.textContent = pageTitles[currentPage];
        }
    </script>
</body>
</html>