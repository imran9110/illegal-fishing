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

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $report_id = $_POST['report_id'];
    $new_status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE reports SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $report_id]);
    $success_message = "Report status updated to " . ucfirst($new_status) . "!";
}

// Handle Report Deletion
if (isset($_GET['delete'])) {
    $report_id = (int)$_GET['delete'];
    
    $checkStmt = $conn->prepare("SELECT id FROM reports WHERE id = ?");
    $checkStmt->execute([$report_id]);
    if ($checkStmt->rowCount() > 0) {
        $deleteStmt = $conn->prepare("DELETE FROM reports WHERE id = ?");
        $deleteStmt->execute([$report_id]);
        $success_message = "Report deleted successfully!";
    } else {
        $error_message = "Report not found!";
    }
}

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$whereClauses = [];
$params = [];

if (!empty($status_filter)) {
    $whereClauses[] = "status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($search)) {
    $whereClauses[] = "(report_title LIKE :search OR description LIKE :search OR location LIKE :search)";
    $params[':search'] = "%$search%";
}

$whereSQL = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

// Get total count
$countSql = "SELECT COUNT(*) as total FROM reports $whereSQL";
$countStmt = $conn->prepare($countSql);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$totalResult = $countStmt->fetch(PDO::FETCH_ASSOC);
$totalReports = $totalResult['total'];
$totalPages = ceil($totalReports / $limit);

// Fetch reports
$sql = "SELECT * FROM reports $whereSQL ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
$stmt = $conn->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get status badge function
function getStatusBadge($status) {
    $badges = [
        'pending' => ['color' => '#ffd93d', 'text' => 'Pending'],
        'reviewing' => ['color' => '#00d4ff', 'text' => 'Reviewing'],
        'resolved' => ['color' => '#6bcb77', 'text' => 'Resolved'],
        'rejected' => ['color' => '#ff6b6b', 'text' => 'Rejected']
    ];
    $badge = $badges[$status] ?? $badges['pending'];
    return '<span style="background: ' . $badge['color'] . '; color: #0a1928; padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 600;">' . $badge['text'] . '</span>';
}

function getSeverityBadge($severity) {
    $badges = [
        'low' => ['color' => '#6bcb77', 'text' => 'Low'],
        'medium' => ['color' => '#ffd93d', 'text' => 'Medium'],
        'high' => ['color' => '#ff6b6b', 'text' => 'High'],
        'critical' => ['color' => '#ff4444', 'text' => 'Critical']
    ];
    $badge = $badges[$severity] ?? $badges['low'];
    return '<span style="background: ' . $badge['color'] . '; color: #0a1928; padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 600;">' . $badge['text'] . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | View Reports</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 20% 50%, #0a1928, #050d18);
            min-height: 100vh;
        }
        .container { max-width: 1400px; margin: 0 auto; padding: 0 25px; }
        
        .header {
            background: rgba(10, 25, 40, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(0,212,255,0.3);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 25px;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .logo-icon {
            width: 45px; height: 45px;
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
        
        .reports-container {
            max-width: 1400px;
            margin: 50px auto;
            padding: 20px;
        }
        .reports-card {
            background: rgba(10, 25, 40, 0.6);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 40px;
            border: 1px solid rgba(0,212,255,0.3);
        }
        .reports-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }
        .reports-header h1 {
            font-size: 2rem;
            background: linear-gradient(135deg, #00d4ff, #6bcb77);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .back-btn {
            background: rgba(0,212,255,0.2);
            color: #00d4ff;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s;
        }
        .back-btn:hover {
            background: #00d4ff;
            color: #0a1928;
        }
        
        .success-message {
            background: rgba(107, 203, 119, 0.2);
            border: 1px solid #6bcb77;
            border-radius: 10px;
            padding: 12px 20px;
            margin-bottom: 20px;
            color: #6bcb77;
        }
        .error-message {
            background: rgba(255, 107, 107, 0.2);
            border: 1px solid #ff6b6b;
            border-radius: 10px;
            padding: 12px 20px;
            margin-bottom: 20px;
            color: #ff6b6b;
        }
        
        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
            align-items: center;
        }
        .filters input, .filters select {
            padding: 10px 15px;
            background: rgba(10,25,40,0.8);
            border: 1px solid rgba(0,212,255,0.3);
            border-radius: 12px;
            color: white;
        }
        .filters button {
            padding: 10px 20px;
            background: #00d4ff;
            border: none;
            border-radius: 12px;
            color: #0a1928;
            font-weight: 600;
            cursor: pointer;
        }
        
        .table-container {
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
            border-bottom: 1px solid rgba(0,212,255,0.3);
        }
        td {
            padding: 12px;
            color: #e2e8f0;
            border-bottom: 1px solid rgba(0,212,255,0.1);
        }
        tr:hover {
            background: rgba(0,212,255,0.05);
        }
        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }
        .actions form {
            display: inline-flex;
            gap: 5px;
            align-items: center;
        }
        .actions select {
            padding: 5px 8px;
            background: rgba(10,25,40,0.8);
            border: 1px solid rgba(0,212,255,0.3);
            border-radius: 8px;
            color: white;
            font-size: 0.75rem;
        }
        .update-btn {
            background: #00d4ff;
            color: #0a1928;
            border: none;
            padding: 5px 10px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .delete-link {
            background: #ff6b6b;
            color: white;
            padding: 5px 10px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .delete-link:hover {
            background: #ff4444;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        .pagination a, .pagination span {
            padding: 8px 15px;
            background: rgba(0,212,255,0.1);
            border-radius: 8px;
            text-decoration: none;
            color: #00d4ff;
            transition: all 0.3s;
        }
        .pagination a:hover {
            background: rgba(0,212,255,0.3);
        }
        .pagination .active {
            background: #00d4ff;
            color: #0a1928;
        }
        .no-data {
            text-align: center;
            padding: 40px;
            color: #94a3b8;
        }
        
        footer {
            background: #06121e;
            padding: 30px 0;
            text-align: center;
            margin-top: 60px;
        }
        footer p {
            color: #94a3b8;
        }
        
        @media (max-width: 768px) {
            .reports-card { padding: 25px; }
            .nav-links { display: none; }
            .filters { flex-direction: column; align-items: stretch; }
            .actions { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>

    <div class="header">
        <div class="header-container">
            <div class="logo">
                <div class="logo-icon">📋</div>
                <span>BLUE WARDENS</span>
            </div>
            <ul class="nav-links">
                <li><a href="admin_dashboard.php">Dashboard</a></li>
                <li><a href="view_users.php">Users</a></li>
                <li><a href="view_reports.php" style="color: #00d4ff;">Reports</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>

    <div class="reports-container">
        <div class="reports-card">
            <div class="reports-header">
                <h1><i class="fas fa-flag"></i> Incident Reports</h1>
                <a href="admin_dashboard.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            </div>

            <?php if (isset($success_message)): ?>
                <div class="success-message"><i class="fas fa-check-circle"></i> <?php echo $success_message; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="error-message"><i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?></div>
            <?php endif; ?>

            <form method="GET" action="" class="filters">
                <input type="text" name="search" placeholder="Search reports..." value="<?php echo htmlspecialchars($search); ?>">
                <select name="status">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="reviewing" <?php echo $status_filter == 'reviewing' ? 'selected' : ''; ?>>Reviewing</option>
                    <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                    <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
                <button type="submit"><i class="fas fa-search"></i> Filter</button>
                <a href="view_reports.php" style="padding: 10px 20px; background: #94a3b8; border-radius: 12px; color: #0a1928; text-decoration: none;">Reset</a>
            </form>

            <div class="table-container">
                 <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Location</th>
                            <th>Reporter</th>
                            <th>Status</th>
                            <th>Severity</th>
                            <th>Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reports)): ?>
                            <tr>
                                <td colspan="8" class="no-data"><i class="fas fa-inbox"></i> No reports found. You have <?php echo $totalReports; ?> total reports.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reports as $report): ?>
                                <tr>
                                    <td><?php echo $report['id']; ?></td>
                                    <td><?php echo htmlspecialchars(substr($report['report_title'], 0, 50)); ?>...</td>
                                    <td><?php echo htmlspecialchars($report['location'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($report['reporter_name'] ?? 'Anonymous'); ?></td>
                                    <td><?php echo getStatusBadge($report['status']); ?></td>
                                    <td><?php echo getSeverityBadge($report['severity']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($report['created_at'])); ?></td>
                                    <td class="actions">
                                        <form method="POST" action="" style="display: inline-flex;">
                                            <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                            <select name="status">
                                                <option value="pending" <?php echo $report['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="reviewing" <?php echo $report['status'] == 'reviewing' ? 'selected' : ''; ?>>Reviewing</option>
                                                <option value="resolved" <?php echo $report['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                                <option value="rejected" <?php echo $report['status'] == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                            </select>
                                            <button type="submit" name="update_status" class="update-btn">Update</button>
                                        </form>
                                        <a href="?delete=<?php echo $report['id']; ?>" class="delete-link" onclick="return confirm('Delete this report?')"><i class="fas fa-trash"></i> Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">← Previous</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>">Next →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 Blue Wardens | United Against Illegal Fishing</p>
        </div>
    </footer>
</body>
</html>