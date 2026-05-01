<?php
session_start();
require_once 'config/database.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$currentUser = getCurrentUser($conn);

// Get user stats
$userId = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT COUNT(*) as report_count FROM reports WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$reportCount = $stmt->get_result()->fetch_assoc()['report_count'];

// Get additional stats
$totalReports = $conn->query("SELECT COUNT(*) as total FROM reports")->fetch_assoc()['total'];
$activeUsers = $conn->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'")->fetch_assoc()['total'];

// Get user rank based on reports
$rank = "Ocean Sprout";
if ($reportCount >= 50) {
    $rank = "👑 Ocean Warden";
} elseif ($reportCount >= 25) {
    $rank = "🛡️ Marine Guardian";
} elseif ($reportCount >= 10) {
    $rank = "🐠 Reef Protector";
} else {
    $rank = "🌱 Ocean Sprout";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 20% 50%, #0a1928, #050d18);
            min-height: 100vh;
        }
        .navbar {
            background: rgba(10, 25, 40, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0,212,255,0.3);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 25px; }
        .nav-container { display: flex; justify-content: space-between; align-items: center; }
        .logo { display: flex; align-items: center; gap: 12px; }
        .logo-icon {
            width: 45px; height: 45px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .logo span { font-size: 1.3rem; font-weight: 700; background: linear-gradient(135deg, #ffffff, #00d4ff); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .nav-links { display: flex; list-style: none; gap: 2rem; }
        .nav-links a { color: #e2e8f0; text-decoration: none; font-weight: 600; transition: all 0.3s; }
        .nav-links a:hover { color: #00d4ff; }
        .dashboard-container { max-width: 900px; margin: 50px auto; padding: 20px; }
        .welcome-card {
            background: rgba(10, 25, 40, 0.6);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 40px;
            border: 1px solid rgba(0,212,255,0.3);
            text-align: center;
        }
        .welcome-card h1 { font-size: 2rem; background: linear-gradient(135deg, #00d4ff, #6bcb77); -webkit-background-clip: text; background-clip: text; color: transparent; margin-bottom: 10px; }
        .user-info { background: rgba(0,212,255,0.1); padding: 20px; border-radius: 15px; margin: 20px 0; }
        .user-info p { margin: 8px 0; color: #e2e8f0; }
        .user-info strong { color: #00d4ff; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-top: 30px; }
        .stat-card { background: rgba(15,42,63,0.6); padding: 25px; border-radius: 20px; text-align: center; transition: all 0.3s; }
        .stat-card:hover { transform: translateY(-5px); border: 1px solid rgba(0,212,255,0.3); }
        .stat-number { font-size: 2rem; font-weight: 800; color: #00d4ff; }
        .stat-label { color: #94a3b8; margin-top: 8px; font-size: 0.85rem; }
        .rank-badge {
            display: inline-block;
            padding: 8px 20px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border-radius: 40px;
            color: #0a1928;
            font-weight: 700;
            margin-top: 15px;
        }
        .logout-btn {
            background: linear-gradient(135deg, #ff6b6b, #ff4444);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 40px;
            cursor: pointer;
            font-weight: 600;
            margin-top: 20px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .logout-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(255,68,68,0.4); }
        .btn-primary {
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            color: #0a1928;
            padding: 12px 30px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            margin: 10px 5px;
            transition: all 0.3s;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,212,255,0.4); }
        @media (max-width: 768px) { 
            .nav-links { display: none; }
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container nav-container">
            <div class="logo">
                <div class="logo-icon">🌊</div>
                <span>BLUE WARDENS</span>
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="problem.php">Problem</a></li>
                <li><a href="statistics.php">Statistics</a></li>
                <li><a href="world-map.php">World Map</a></li>
                <li><a href="solutions.php">Solutions</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="create_report.php">Report</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard-container">
        <div class="welcome-card">
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Guardian'); ?>!</h1>
            
            <div class="user-info">
                <p>👑 <strong><?php echo ($_SESSION['user_role'] ?? 'user') === 'admin' ? 'Administrator Access' : 'Ocean Guardian Dashboard'; ?></strong></p>
                <p>📧 Email: <strong><?php echo htmlspecialchars($_SESSION['user_email'] ?? 'N/A'); ?></strong></p>
                <p>📊 Reports Submitted: <strong><?php echo $reportCount; ?></strong></p>
                <p>🏆 Rank: <strong><?php echo $rank; ?></strong></p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $reportCount; ?></div>
                    <div class="stat-label">Your Reports</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $totalReports; ?></div>
                    <div class="stat-label">Total Reports</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $activeUsers; ?></div>
                    <div class="stat-label">Active Guardians</div>
                </div>
            </div>

            <div class="rank-badge">
                🌊 <?php echo $rank; ?>
            </div>

            <div style="margin-top: 25px;">
                <a href="create_report.php" class="btn-primary">📝 New Report</a>
                <a href="view_reports.php" class="btn-primary">📋 My Reports</a>
            </div>

            <a href="logout.php" class="logout-btn">🚪 Logout</a>
        </div>
    </div>
</body>
</html>