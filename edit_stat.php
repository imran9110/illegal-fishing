<?php
session_start();
require_once 'config/database.php';

// Redirect if not admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

$stat_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$stat = null;
$error = '';
$success = '';

// Fetch statistic data
$stmt = $conn->prepare("SELECT * FROM statistics WHERE id = ?");
$stmt->bind_param("i", $stat_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $stat = $result->fetch_assoc();
} else {
    header('Location: manage_stats.php');
    exit();
}
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stat_title = trim($_POST['stat_title']);
    $stat_value = trim($_POST['stat_value']);
    $stat_description = trim($_POST['stat_description']);
    $stat_category = $_POST['stat_category'];
    $stat_year = !empty($_POST['stat_year']) ? intval($_POST['stat_year']) : null;
    $source = trim($_POST['source']);
    $icon_class = trim($_POST['icon_class']);
    $display_order = intval($_POST['display_order']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $changed_by = $_SESSION['user_id'];
    
    $old_value = $stat['stat_value'];
    
    if (empty($stat_title) || empty($stat_value)) {
        $error = 'Please fill in all required fields.';
    } else {
        $updateStmt = $conn->prepare("UPDATE statistics SET stat_title = ?, stat_value = ?, stat_description = ?, stat_category = ?, stat_year = ?, source = ?, icon_class = ?, display_order = ?, is_active = ? WHERE id = ?");
        $updateStmt->bind_param("ssssisssii", $stat_title, $stat_value, $stat_description, $stat_category, $stat_year, $source, $icon_class, $display_order, $is_active, $stat_id);
        
        if ($updateStmt->execute()) {
            // Add to history if value changed
            if ($old_value != $stat_value) {
                $historyStmt = $conn->prepare("INSERT INTO stat_history (stat_id, action, old_value, new_value, changed_by) VALUES (?, 'updated', ?, ?, ?)");
                $historyStmt->bind_param("issi", $stat_id, $old_value, $stat_value, $changed_by);
                $historyStmt->execute();
                $historyStmt->close();
            }
            
            $success = 'Statistic updated successfully!';
            
            // Refresh data
            $refreshStmt = $conn->prepare("SELECT * FROM statistics WHERE id = ?");
            $refreshStmt->bind_param("i", $stat_id);
            $refreshStmt->execute();
            $stat = $refreshStmt->get_result()->fetch_assoc();
            $refreshStmt->close();
        } else {
            $error = 'Failed to update statistic.';
        }
        $updateStmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Edit Statistic</title>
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
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 12px 15px;
            background: rgba(10,25,40,0.8);
            border: 1px solid rgba(0,212,255,0.3);
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            transition: all 0.3s;
            font-family: inherit;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none; border-color: #00d4ff; box-shadow: 0 0 15px rgba(0,212,255,0.3);
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .checkbox-group { display: flex; align-items: center; gap: 10px; }
        .checkbox-group input { width: auto; margin: 0; }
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
                <div class="logo-icon">📊</div>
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
                <li><a href="admin_dashboard.php">Admin</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="form-container">
        <div class="form-card">
            <h1>✏️ Edit Statistic</h1>
            <p>Update statistic #<?php echo $stat['id']; ?></p>
            
            <?php if ($error): ?>
                <div class="error-msg">⚠️ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-msg">✅ <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Statistic Title *</label>
                    <input type="text" name="stat_title" value="<?php echo htmlspecialchars($stat['stat_title']); ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Statistic Value *</label>
                        <input type="text" name="stat_value" value="<?php echo htmlspecialchars($stat['stat_value']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Icon Class (Emoji)</label>
                        <input type="text" name="icon_class" value="<?php echo htmlspecialchars($stat['icon_class']); ?>" placeholder="e.g., 🐟 or 📊">
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="stat_description" rows="3"><?php echo htmlspecialchars($stat['stat_description']); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="stat_category" required>
                            <option value="global" <?php echo $stat['stat_category'] == 'global' ? 'selected' : ''; ?>>Global</option>
                            <option value="regional" <?php echo $stat['stat_category'] == 'regional' ? 'selected' : ''; ?>>Regional</option>
                            <option value="economic" <?php echo $stat['stat_category'] == 'economic' ? 'selected' : ''; ?>>Economic</option>
                            <option value="environmental" <?php echo $stat['stat_category'] == 'environmental' ? 'selected' : ''; ?>>Environmental</option>
                            <option value="social" <?php echo $stat['stat_category'] == 'social' ? 'selected' : ''; ?>>Social</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Year</label>
                        <input type="number" name="stat_year" value="<?php echo $stat['stat_year']; ?>" placeholder="e.g., 2024">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Source</label>
                        <input type="text" name="source" value="<?php echo htmlspecialchars($stat['source']); ?>" placeholder="e.g., FAO, World Bank">
                    </div>
                    <div class="form-group">
                        <label>Display Order</label>
                        <input type="number" name="display_order" value="<?php echo $stat['display_order']; ?>" placeholder="0 = first">
                    </div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" name="is_active" id="is_active" <?php echo $stat['is_active'] ? 'checked' : ''; ?>>
                    <label for="is_active">Active (display on website)</label>
                </div>

                <button type="submit" class="submit-btn">💾 UPDATE STATISTIC</button>
                <a href="delete_stat.php?id=<?php echo $stat['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this statistic?')">🗑️ DELETE STATISTIC</a>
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