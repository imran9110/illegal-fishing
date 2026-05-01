<?php
session_start();
require_once 'config/database.php';

// Get database connection - FIXED
$conn = Database::getConnection();

// Check if connection exists
if (!$conn) {
    die("Database connection failed. Please check your configuration.");
}

// Redirect if not admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Pagination
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';

// Build query - Using PDO (not mysqli)
$whereClauses = [];
$params = [];

if (!empty($search)) {
    $whereClauses[] = "(first_name LIKE :search OR last_name LIKE :search OR email LIKE :search OR username LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status_filter)) {
    $whereClauses[] = "status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($role_filter)) {
    $whereClauses[] = "role = :role";
    $params[':role'] = $role_filter;
}

$whereSQL = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

// Get total count
$countSql = "SELECT COUNT(*) as total FROM users $whereSQL";
$countStmt = $conn->prepare($countSql);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$totalResult = $countStmt->fetch(PDO::FETCH_ASSOC);
$totalUsers = $totalResult['total'];
$totalPages = ceil($totalUsers / $limit);

// Fetch users
$sql = "SELECT id, first_name, last_name, email, phone, username, location, role, status, created_at, last_login FROM users $whereSQL ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
$stmt = $conn->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get status badge color
function getStatusBadge($status) {
    $badges = [
        'active' => ['color' => '#6bcb77', 'text' => 'Active'],
        'inactive' => ['color' => '#ffd93d', 'text' => 'Inactive'],
        'suspended' => ['color' => '#ff6b6b', 'text' => 'Suspended']
    ];
    $badge = $badges[$status] ?? $badges['inactive'];
    return '<span style="background: ' . $badge['color'] . '; color: #0a1928; padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 600;">' . $badge['text'] . '</span>';
}

function getRoleBadge($role) {
    if ($role == 'admin') {
        return '<span style="background: #00d4ff; color: #0a1928; padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 600;">Admin</span>';
    }
    return '<span style="background: #94a3b8; color: #0a1928; padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 600;">User</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Manage Users</title>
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
        .users-container { max-width: 1200px; margin: 50px auto; padding: 20px; }
        .users-card {
            background: rgba(10, 25, 40, 0.6);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 40px;
            border: 1px solid rgba(0,212,255,0.3);
        }
        .users-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }
        .users-header h1 { font-size: 2rem; background: linear-gradient(135deg, #00d4ff, #6bcb77); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .add-btn {
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            color: #0a1928;
            padding: 10px 25px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        .add-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,212,255,0.4); }
        .filters { display: flex; gap: 15px; margin-bottom: 25px; flex-wrap: wrap; align-items: center; }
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
        .reset-btn { background: #94a3b8 !important; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; color: #00d4ff; border-bottom: 1px solid rgba(0,212,255,0.3); }
        td { padding: 12px; color: #e2e8f0; border-bottom: 1px solid rgba(0,212,255,0.1); }
        .actions a { color: #00d4ff; text-decoration: none; margin-right: 10px; font-size: 0.9rem; }
        .actions a:hover { text-decoration: underline; }
        .delete-link { color: #ff6b6b !important; }
        .pagination { display: flex; justify-content: center; gap: 10px; margin-top: 30px; flex-wrap: wrap; }
        .pagination a, .pagination span {
            padding: 8px 15px;
            background: rgba(0,212,255,0.1);
            border-radius: 8px;
            text-decoration: none;
            color: #00d4ff;
            transition: all 0.3s;
        }
        .pagination a:hover { background: rgba(0,212,255,0.3); }
        .pagination .active { background: #00d4ff; color: #0a1928; }
        .no-data { text-align: center; padding: 40px; color: #94a3b8; }
        footer { background: #06121e; padding: 30px 0; text-align: center; margin-top: 60px; }
        footer p { color: #94a3b8; }
        @media (max-width: 768px) {
            .users-card { padding: 25px; overflow-x: auto; }
            .nav-links { display: none; }
            .users-header { flex-direction: column; gap: 15px; align-items: flex-start; }
            .filters { flex-direction: column; align-items: stretch; }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="container nav-container">
            <div class="logo">
                <div class="logo-icon">👥</div>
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
                <li><a href="add_user.php">Add User</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="users-container">
        <div class="users-card">
            <!-- Success/Error Messages -->
<?php if (isset($_GET['success'])): ?>
    <div style="background: rgba(107, 203, 119, 0.2); border: 1px solid #6bcb77; border-radius: 10px; padding: 12px 20px; margin-bottom: 20px; color: #6bcb77;">
        ✅ User "<?php echo htmlspecialchars($_GET['username'] ?? ''); ?>" has been deleted successfully!
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div style="background: rgba(255, 107, 107, 0.2); border: 1px solid #ff6b6b; border-radius: 10px; padding: 12px 20px; margin-bottom: 20px; color: #ff6b6b;">
        <?php
        $error_messages = [
            'no_user_id' => 'No user ID provided.',
            'cannot_delete_self' => 'You cannot delete your own account!',
            'user_not_found' => 'User not found.',
            'delete_failed' => 'Failed to delete user. Please try again.'
        ];
        echo $error_messages[$_GET['error']] ?? 'An error occurred.';
        ?>
    </div>
<?php endif; ?>
            <div class="users-header">
                <h1>👥 User Management</h1>
                <a href="add_user.php" class="add-btn">➕ Add New User</a>
            </div>

            <!-- Filters -->
            <form method="GET" action="" class="filters">
                <input type="text" name="search" placeholder="Search by name, email, username..." value="<?php echo htmlspecialchars($search); ?>">
                <select name="status">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    <option value="suspended" <?php echo $status_filter == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                </select>
                <select name="role">
                    <option value="">All Roles</option>
                    <option value="user" <?php echo $role_filter == 'user' ? 'selected' : ''; ?>>User</option>
                    <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
                <button type="submit">Filter</button>
                <a href="view_users.php" class="reset-btn" style="padding: 10px 20px; background: #94a3b8; border-radius: 12px; color: #0a1928; text-decoration: none;">Reset</a>
            </form>

            <!-- Users Table -->
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Location</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="9" class="no-data">No users found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['location'] ?? 'N/A'); ?></td>
                                    <td><?php echo getRoleBadge($user['role']); ?></td>
                                    <td><?php echo getStatusBadge($user['status']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td class="actions">
                                        <a href="edit_user.php?id=<?php echo $user['id']; ?>">Edit</a>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <a href="delete_user.php?id=<?php echo $user['id']; ?>" class="delete-link" onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&role=<?php echo urlencode($role_filter); ?>">← Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&role=<?php echo urlencode($role_filter); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>&role=<?php echo urlencode($role_filter); ?>">Next →</a>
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