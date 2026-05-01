<?php
session_start();
require_once 'config/database.php';

// Get database connection
$conn = Database::getConnection();

// Check if admin is logged in
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Fetch only pending reports
$stmt = $conn->prepare("SELECT * FROM reports WHERE status = 'pending' ORDER BY created_at DESC");
$stmt->execute();
$pending_reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
$pending_count = count($pending_reports);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Pending Reports</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 20% 50%, #0a1928, #050d18);
            min-height: 100vh;
            padding: 40px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .card {
            background: rgba(10, 25, 40, 0.6);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 40px;
            border: 1px solid rgba(0,212,255,0.3);
        }
        h1 {
            color: #ffd93d;
            margin-bottom: 20px;
        }
        .back-btn {
            display: inline-block;
            margin-top: 20px;
            background: rgba(0,212,255,0.2);
            color: #00d4ff;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
        }
        .report-item {
            background: rgba(0,212,255,0.1);
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .no-data {
            text-align: center;
            padding: 40px;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>⏳ Pending Reports (<?php echo $pending_count; ?>)</h1>
            
            <?php if (empty($pending_reports)): ?>
                <div class="no-data">✅ No pending reports! All caught up.</div>
            <?php else: ?>
                <?php foreach ($pending_reports as $report): ?>
                    <div class="report-item">
                        <strong><?php echo htmlspecialchars($report['report_title']); ?></strong><br>
                        Location: <?php echo htmlspecialchars($report['location'] ?? 'N/A'); ?><br>
                        Reported: <?php echo date('M d, Y', strtotime($report['created_at'])); ?><br>
                        <a href="view_report_detail.php?id=<?php echo $report['id']; ?>" style="color: #00d4ff;">Review →</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <a href="admin_dashboard.php" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>