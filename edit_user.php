<?php
session_start();
require_once 'config/database.php';

// Redirect if not admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user = null;
$error = '';
$success = '';

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
} else {
    header('Location: view_users.php');
    exit();
}
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $username = trim($_POST['username']);
    $location = trim($_POST['location']);
    $role = $_POST['role'];
    $status = $_POST['status'];
    $password = !empty($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($username) || empty($location)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!empty($password) && strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif (!empty($password) && $password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check if username or email already exists for other users
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $checkStmt->bind_param("ssi", $username, $email, $user_id);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            $error = 'Username or email already exists for another user.';
        } else {
            // Update user
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $updateStmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, username = ?, location = ?, password = ?, role = ?, status = ? WHERE id = ?");
                $updateStmt->bind_param("sssssssssi", $first_name, $last_name, $email, $phone, $username, $location, $hashed_password, $role, $status, $user_id);
            } else {
                $updateStmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, username = ?, location = ?, role = ?, status = ? WHERE id = ?");
                $updateStmt->bind_param("ssssssssi", $first_name, $last_name, $email, $phone, $username, $location, $role, $status, $user_id);
            }
            
            if ($updateStmt->execute()) {
                // Log activity
                $logStmt = $conn->prepare("INSERT INTO user_activity_log (user_id, action, details) VALUES (?, 'user_updated', ?)");
                $logDetails = "User $username updated by admin";
                $logStmt->bind_param("is", $user_id, $logDetails);
                $logStmt->execute();
                $logStmt->close();
                
                $success = 'User updated successfully!';
                
                // Refresh data
                $refreshStmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
                $refreshStmt->bind_param("i", $user_id);
                $refreshStmt->execute();
                $user = $refreshStmt->get_result()->fetch_assoc();
                $refreshStmt->close();
            } else {
                $error = 'Failed to update user.';
            }
            $updateStmt->close();
        }
        $checkStmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Edit User</title>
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
        .form-container { max-width: 800px; margin: 50px auto; padding: 20px; }
        .form-card {
            background: rgba(10, 25, 40, 0.6);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 40px;
            border: 1px solid rgba(0,212,255,0.3);
        }
        .form-card h1 { font-size: 2rem; background: linear-gradient(135deg, #00d4ff, #6bcb77); -webkit-background-clip: text; background-clip: text; color: transparent; margin-bottom: 10px; }
        .form-card p { color: #94a3b8; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #cbd5e1; font-weight: 600; font-size: 0.85rem; }
        .form-group input, .form-group select {
            width: 100%; padding: 12px 15px;
            background: rgba(10,25,40,0.8);
            border: 1px solid rgba(0,212,255,0.3);
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: inherit;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none; border-color: #00d4ff; box-shadow: 0 0 15px rgba(0,212,255,0.3);
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .submit-btn {
            width: 100%; padding: 14px;
            background: linear-gradient(135deg, #00d4ff, #0088aa);
            border: none; border-radius: 40px;
            color: #0a1928; font-size: 1rem; font-weight: 800;
            cursor: pointer; transition: all 0.3s; margin-top: 10px;
        }
        .submit-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(0,212,255,0.4); }
        .delete-btn {
            width: 100%; padding: 14px;
            background: linear-gradient(135deg, #ff6b6b, #ff4444);
            border: none; border-radius: 40px;
            color: white; font-size: 1rem; font-weight: 800;
            cursor: pointer; transition: all 0.3s; margin-top: 10px;
        }
        .delete-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(255,68,68,0.4); }
        .error-msg, .success-msg { border-radius: 12px; padding: 12px; text-align: center; margin-bottom: 20px; }
        .error-msg { background: rgba(255,107,107,0.2); border: 1px solid #ff6b6b; color: #ff6b6b; }
        .success-msg { background: rgba(107,203,119,0.2); border: 1px solid #6bcb77; color: #6bcb77; }
        .note { font-size: 0.8rem; color: #94a3b8; margin-top: 5px; }
        footer { background: #06121e; padding: 30px 0; text-align: center; margin-top: 60px; }
        footer p { color: #94a3b8; }
        @media (max-width: 768px) {
            .form-row { grid-template-columns: 1fr; gap: 15px; }
            .form-card { padding: 25px; }
            .nav-links { display: none; }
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
                <li><a href="view_users.php">Users</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="form-container">
        <div class="form-card">
            <h1>✏️ Edit User</h1>
            <p>Editing user: <?php echo htmlspecialchars($user['username']); ?> (ID: <?php echo $user['id']; ?>)</p>
            
            <?php if ($error): ?>
                <div class="error-msg">⚠️ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-msg">✅ <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>First Name *</label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name *</label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Username *</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Location *</label>
                        <input type="text" name="location" value="<?php echo htmlspecialchars($user['location']); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>New Password (leave blank to keep current)</label>
                        <input type="password" name="password" placeholder="Enter new password">
                        <div class="note">Minimum 6 characters</div>
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" placeholder="Confirm new password">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Role *</label>
                        <select name="role" required>
                            <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                            <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status *</label>
                        <select name="status" required>
                            <option value="active" <?php echo $user['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $user['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            <option value="suspended" <?php echo $user['status'] == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="submit-btn">💾 UPDATE USER</button>
                <a href="delete_user.php?id=<?php echo $user['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">🗑️ DELETE USER</a>
            </form>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 Blue Wardens | United Against Illegal Fishing</p>
        </div>
    </footer>
</body>
</html>