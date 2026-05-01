<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in AND is admin
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$conn = Database::getConnection();

// Initialize variables with default values
$totalUsers = 0;
$totalUsersToday = 0;
$totalReports = 0;
$pendingReports = 0;
$totalAdmins = 0;
$recentUsers = [];

if ($conn) {
    // Get total users count
    $userStmt = $conn->query("SELECT COUNT(*) as total FROM users");
    if ($userStmt) {
        $totalUsers = $userStmt->fetch()['total'];
    }
    
    // Get users registered today
    $todayStmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE DATE(created_at) = CURDATE()");
    if ($todayStmt) {
        $totalUsersToday = $todayStmt->fetch()['count'];
    }
    
    // Get admin count
    $adminStmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
    if ($adminStmt) {
        $totalAdmins = $adminStmt->fetch()['count'];
    }
    
    // Get total reports
    try {
        $reportStmt = $conn->query("SELECT COUNT(*) as total FROM reports");
        if ($reportStmt) {
            $totalReports = $reportStmt->fetch()['total'];
        }
    } catch (PDOException $e) {
        $totalReports = 0;
    }
    
    // Get pending reports
    try {
        $pendingStmt = $conn->query("SELECT COUNT(*) as total FROM reports WHERE status = 'pending'");
        if ($pendingStmt) {
            $pendingReports = $pendingStmt->fetch()['total'];
        }
    } catch (PDOException $e) {
        $pendingReports = 0;
    }
    
    // Get recent users (last 5)
    $recentStmt = $conn->query("SELECT id, name, email, username, created_at FROM users ORDER BY created_at DESC LIMIT 5");
    if ($recentStmt) {
        $recentUsers = $recentStmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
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
            min-height: 100vh;
        }

        /* Navigation */
        .navbar {
            background: rgba(10, 25, 40, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0, 212, 255, 0.3);
            position: sticky;
            top: 0;
            z-index: 1000;
            padding: 1rem 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 25px;
        }

        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .logo span {
            font-size: 1.3rem;
            font-weight: 700;
            background: linear-gradient(135deg, #ffffff, #00d4ff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 2rem;
        }

        .nav-links a {
            color: #e2e8f0;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .nav-links a:hover {
            color: #00d4ff;
        }

        .hamburger {
            display: none;
            font-size: 1.8rem;
            cursor: pointer;
            color: #00d4ff;
        }

        /* Dashboard Container */
        .dashboard-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 20px;
        }

        /* Welcome Header */
        .welcome-header {
            background: linear-gradient(135deg, rgba(0,212,255,0.1), rgba(0,136,170,0.05));
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(0,212,255,0.2);
        }

        .welcome-header h1 {
            font-size: 1.8rem;
            color: #00d4ff;
        }

        .welcome-header p {
            color: #94a3b8;
            margin-top: 10px;
        }

        .admin-badge {
            display: inline-block;
            background: #ff6b6b;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.75rem;
            margin-top: 10px;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: rgba(15, 42, 63, 0.6);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            text-align: center;
            border: 1px solid rgba(0, 212, 255, 0.2);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: #00d4ff;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: #00d4ff;
        }

        .stat-label {
            color: #94a3b8;
            margin-top: 10px;
            font-size: 0.85rem;
        }

        .stat-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        /* Sections */
        .section-card {
            background: rgba(15, 42, 63, 0.6);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            border: 1px solid rgba(0, 212, 255, 0.2);
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 1.3rem;
            color: #00d4ff;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(0,212,255,0.2);
        }

        /* Users Table */
        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 12px;
            color: #00d4ff;
            border-bottom: 1px solid rgba(0, 212, 255, 0.3);
        }

        td {
            padding: 12px;
            color: #e2e8f0;
            border-bottom: 1px solid rgba(0, 212, 255, 0.1);
        }

        .role-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .role-admin {
            background: #ff6b6b;
            color: white;
        }

        .role-user {
            background: #00d4ff;
            color: #0a1928;
        }

        /* Quick Actions */
        .quick-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .action-btn {
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
        }

        .action-btn-primary {
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            color: #0a1928;
        }

        .action-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,212,255,0.4);
        }

        .action-btn-danger {
            background: linear-gradient(135deg, #ff6b6b, #ff4444);
            color: white;
        }

        .action-btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255,68,68,0.4);
        }

        /* Rain Canvas */
        #rainCanvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 9999;
        }

        footer {
            background: #06121e;
            padding: 30px 0;
            text-align: center;
            margin-top: 60px;
            border-top: 1px solid rgba(0, 212, 255, 0.2);
        }

        footer p {
            color: #94a3b8;
        }

        @media (max-width: 768px) {
            .hamburger {
                display: block;
            }
            .nav-links {
                display: none;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .welcome-header h1 {
                font-size: 1.4rem;
            }
        }
    </style>
</head>
<body>

    <!-- Navigation -->
    <nav class="navbar">
        <div class="container nav-container">
            <div class="logo">
                <div class="logo-icon">👑</div>
                <span>ADMIN PANEL</span>
            </div>
            <ul class="nav-links">
                <li><a href="admin_dashboard.php">Dashboard</a></li>
                <li><a href="index.php">Home</a></li>
                <li><a href="statistics.php">Statistics</a></li>
                <li><a href="world-map.php">World Map</a></li>
                <li><a href="solutions.php">Solutions</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="logout.php" style="color: #ff6b6b;">Logout</a></li>
            </ul>
            <div class="hamburger" id="hamburger">☰</div>
        </div>
    </nav>

    <div class="dashboard-container">
        <!-- Welcome Header -->
        <div class="welcome-header">
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>!</h1>
            <p>Here's your daily overview of Blue Wardens platform activity.</p>
            <div class="admin-badge">👑 Administrator Access</div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?php echo $totalUsers; ?></div>
                <div class="stat-label">Total Registered Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🆕</div>
                <div class="stat-number"><?php echo $totalUsersToday; ?></div>
                <div class="stat-label">New Users Today</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">👑</div>
                <div class="stat-number"><?php echo $totalAdmins; ?></div>
                <div class="stat-label">Administrators</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📋</div>
                <div class="stat-number"><?php echo $totalReports; ?></div>
                <div class="stat-label">Total Reports</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-number"><?php echo $pendingReports; ?></div>
                <div class="stat-label">Pending Reports</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-number">Active</div>
                <div class="stat-label">System Status</div>
            </div>
        </div>

        <!-- Recent Users -->
        <div class="section-card">
            <div class="section-title">
                <span>👥</span> Recently Registered Users
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Registered</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentUsers)): ?>
                            <?php foreach ($recentUsers as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="role-badge role-user">User</span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 40px;">No users found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="section-card">
            <div class="section-title">
                <span>⚡</span> Quick Actions
            </div>
            <div class="quick-actions">
                <a href="view_reports.php" class="action-btn action-btn-primary">📋 View All Reports</a>
                <a href="manage_users.php" class="action-btn action-btn-primary">👥 Manage Users</a>
                <a href="statistics.php" class="action-btn action-btn-primary">📊 View Statistics</a>
                <a href="logout.php" class="action-btn action-btn-danger">🚪 Logout</a>
            </div>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 Blue Wardens | Admin Dashboard | United Against Illegal Fishing</p>
        </div>
    </footer>

    <!-- Rain Effect Canvas -->
    <canvas id="rainCanvas"></canvas>

    <script>
        // Rain Effect
        (function() {
            const rainCanvas = document.getElementById('rainCanvas');
            if (!rainCanvas) return;
            
            rainCanvas.width = window.innerWidth;
            rainCanvas.height = window.innerHeight;
            
            const ctx = rainCanvas.getContext('2d');
            let raindrops = [];
            const RAIN_COUNT = 150;
            
            class Raindrop {
                constructor() {
                    this.x = Math.random() * rainCanvas.width;
                    this.y = Math.random() * rainCanvas.height;
                    this.length = Math.random() * 15 + 10;
                    this.speed = Math.random() * 8 + 5;
                    this.opacity = Math.random() * 0.4 + 0.2;
                }
                
                draw() {
                    ctx.beginPath();
                    ctx.moveTo(this.x, this.y);
                    ctx.lineTo(this.x, this.y + this.length);
                    ctx.strokeStyle = `rgba(0, 212, 255, ${this.opacity})`;
                    ctx.lineWidth = 1;
                    ctx.stroke();
                }
                
                update() {
                    this.y += this.speed;
                    if (this.y > rainCanvas.height) {
                        this.y = -this.length;
                        this.x = Math.random() * rainCanvas.width;
                    }
                }
            }
            
            for (let i = 0; i < RAIN_COUNT; i++) {
                raindrops.push(new Raindrop());
            }
            
            function animateRain() {
                ctx.clearRect(0, 0, rainCanvas.width, rainCanvas.height);
                for (let drop of raindrops) {
                    drop.draw();
                    drop.update();
                }
                requestAnimationFrame(animateRain);
            }
            
            animateRain();
            
            window.addEventListener('resize', () => {
                rainCanvas.width = window.innerWidth;
                rainCanvas.height = window.innerHeight;
                raindrops = [];
                for (let i = 0; i < RAIN_COUNT; i++) {
                    raindrops.push(new Raindrop());
                }
            });
        })();

        // Hamburger Menu
        const hamburger = document.getElementById('hamburger');
        const navLinks = document.querySelector('.nav-links');
        
        if (hamburger && navLinks) {
            hamburger.addEventListener('click', function() {
                if (navLinks.style.display === 'flex') {
                    navLinks.style.display = 'none';
                } else {
                    navLinks.style.display = 'flex';
                    navLinks.style.flexDirection = 'column';
                    navLinks.style.position = 'absolute';
                    navLinks.style.top = '70px';
                    navLinks.style.left = '0';
                    navLinks.style.width = '100%';
                    navLinks.style.backgroundColor = '#0a1928';
                    navLinks.style.padding = '20px';
                    navLinks.style.gap = '15px';
                    navLinks.style.zIndex = '1000';
                }
            });
        }
    </script>
</body>
</html>