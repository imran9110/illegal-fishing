<?php
session_start();
require_once 'config/database.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';
$success = '';

if ($report_id > 0) {
    // Check if user has permission to delete
    $stmt = $conn->prepare("SELECT user_id, image_path FROM reports WHERE id = ?");
    $stmt->bind_param("i", $report_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $report = $result->fetch_assoc();
        $isOwner = ($report['user_id'] == $_SESSION['user_id']);
        $isAdmin = ($_SESSION['user_role'] ?? '') === 'admin';
        
        if ($isAdmin || $isOwner) {
            // Delete associated image file
            if ($report['image_path'] && file_exists($report['image_path'])) {
                unlink($report['image_path']);
            }
            
            // Delete report from database
            $deleteStmt = $conn->prepare("DELETE FROM reports WHERE id = ?");
            $deleteStmt->bind_param("i", $report_id);
            
            if ($deleteStmt->execute()) {
                $success = 'Report deleted successfully.';
            } else {
                $error = 'Failed to delete report.';
            }
            $deleteStmt->close();
        } else {
            $error = 'You do not have permission to delete this report.';
        }
    } else {
        $error = 'Report not found.';
    }
    $stmt->close();
} else {
    $error = 'Invalid report ID.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Delete Report</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 20% 50%, #0a1928, #050d18);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .message-container { max-width: 500px; padding: 20px; margin: 20px; }
        .message-card {
            background: rgba(10, 25, 40, 0.6);
            backdrop-filter: blur(20px);
            border-radius: 30px;
            padding: 40px;
            border: 1px solid rgba(0,212,255,0.3);
            text-align: center;
        }
        .success { color: #6bcb77; margin-bottom: 20px; font-size: 1.2rem; }
        .error { color: #ff6b6b; margin-bottom: 20px; font-size: 1.2rem; }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            margin-top: 20px;
        }
        .btn-primary { background: linear-gradient(135deg, #00d4ff, #0088aa); color: #0a1928; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,212,255,0.4); }
    </style>
</head>
<body>
    <div class="message-container">
        <div class="message-card">
            <?php if ($success): ?>
                <div class="success">✅ <?php echo htmlspecialchars($success); ?></div>
                <a href="dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                <a href="create_report.php" class="btn btn-primary" style="margin-left: 10px;">Create New Report</a>
            <?php else: ?>
                <div class="error">⚠️ <?php echo htmlspecialchars($error); ?></div>
                <a href="javascript:history.back()" class