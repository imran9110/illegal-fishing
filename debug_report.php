<?php
session_start();
require_once 'config/database.php';

$conn = Database::getConnection();

// Check if user is logged in
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

$userName = $_SESSION['user_name'] ?? 'Guest';
$userEmail = $_SESSION['user_email'] ?? '';

// Check if reports table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'reports'");
if ($tableCheck->rowCount() == 0) {
    // Create the reports table
    $createSQL = "
    CREATE TABLE reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        report_title VARCHAR(255) NOT NULL,
        description TEXT,
        location VARCHAR(255),
        latitude DECIMAL(10, 8),
        longitude DECIMAL(11, 8),
        report_date DATE,
        severity VARCHAR(50) DEFAULT 'medium',
        reporter_name VARCHAR(255),
        reporter_email VARCHAR(255),
        status VARCHAR(50) DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($createSQL);
    echo "Reports table created successfully!<br>";
}

// Test insert
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_title = $_POST['report_title'] ?? 'Test Report';
    $description = $_POST['description'] ?? 'Test Description';
    $location = $_POST['location'] ?? 'Test Location';
    $severity = $_POST['severity'] ?? 'medium';
    
    try {
        $stmt = $conn->prepare("INSERT INTO reports (report_title, description, location, severity, reporter_name, reporter_email, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
        $result = $stmt->execute([$report_title, $description, $location, $severity, $userName, $userEmail]);
        
        if ($result) {
            echo "<div style='color: green; padding: 10px;'>✅ Report submitted successfully! Report ID: " . $conn->lastInsertId() . "</div>";
        } else {
            echo "<div style='color: red; padding: 10px;'>❌ Failed to insert: " . print_r($stmt->errorInfo(), true) . "</div>";
        }
    } catch (PDOException $e) {
        echo "<div style='color: red; padding: 10px;'>❌ Error: " . $e->getMessage() . "</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Debug Report</title>
</head>
<body>
    <h1>Debug Report Submission</h1>
    <form method="POST">
        <input type="text" name="report_title" placeholder="Title" required><br>
        <textarea name="description" placeholder="Description" required></textarea><br>
        <input type="text" name="location" placeholder="Location" required><br>
        <select name="severity">
            <option value="low">Low</option>
            <option value="medium">Medium</option>
            <option value="high">High</option>
            <option value="critical">Critical</option>
        </select><br>
        <button type="submit">Submit</button>
    </form>
</body>
</html>