<?php
session_start();
require_once 'config/database.php';

$conn = Database::getConnection();

echo "<h1>Complete Reports Table Fix (With Foreign Key Handling)</h1>";

try {
    // Step 1: Check and remove foreign key constraints
    echo "<h2>Step 1: Checking for foreign key constraints...</h2>";
    
    try {
        // Get foreign key constraints
        $fkQuery = $conn->query("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE REFERENCED_TABLE_NAME = 'reports' 
            AND TABLE_SCHEMA = DATABASE()
        ");
        
        $fkConstraints = [];
        while ($fk = $fkQuery->fetch(PDO::FETCH_ASSOC)) {
            $fkConstraints[] = $fk['CONSTRAINT_NAME'];
        }
        
        // Drop foreign keys if they exist
        foreach ($fkConstraints as $fkName) {
            try {
                $conn->exec("ALTER TABLE reports DROP FOREIGN KEY $fkName");
                echo "<p style='color: green;'>✅ Dropped foreign key: $fkName</p>";
            } catch (PDOException $e) {
                echo "<p style='color: orange;'>Could not drop $fkName: " . $e->getMessage() . "</p>";
            }
        }
        
        // Also check for foreign keys in other tables that reference reports
        $otherTables = $conn->query("
            SELECT TABLE_NAME, CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE REFERENCED_TABLE_NAME = 'reports' 
            AND TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME != 'reports'
        ");
        
        while ($ref = $otherTables->fetch(PDO::FETCH_ASSOC)) {
            try {
                $conn->exec("ALTER TABLE {$ref['TABLE_NAME']} DROP FOREIGN KEY {$ref['CONSTRAINT_NAME']}");
                echo "<p style='color: green;'>✅ Dropped foreign key from {$ref['TABLE_NAME']}</p>";
            } catch (PDOException $e) {
                echo "<p style='color: orange;'>Note: " . $e->getMessage() . "</p>";
            }
        }
        
    } catch (PDOException $e) {
        echo "<p style='color: orange;'>No foreign keys found or unable to check: " . $e->getMessage() . "</p>";
    }
    
    // Step 2: Drop the old reports table
    echo "<h2>Step 2: Dropping old reports table...</h2>";
    $conn->exec("DROP TABLE IF EXISTS reports");
    echo "<p style='color: green;'>✅ Old reports table dropped!</p>";
    
    // Step 3: Create new reports table with correct structure
    echo "<h2>Step 3: Creating new reports table...</h2>";
    $createSQL = "
    CREATE TABLE reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        report_title VARCHAR(255) NOT NULL,
        description TEXT,
        location VARCHAR(255),
        latitude DECIMAL(10, 8),
        longitude DECIMAL(11, 8),
        incident_date DATE,
        severity VARCHAR(50) DEFAULT 'medium',
        reporter_name VARCHAR(255),
        reporter_email VARCHAR(255),
        status VARCHAR(50) DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    $conn->exec($createSQL);
    echo "<p style='color: green;'>✅ New reports table created successfully!</p>";
    
    // Step 4: Add sample data
    echo "<h2>Step 4: Adding sample report...</h2>";
    $insertSQL = "
    INSERT INTO reports (report_title, description, location, severity, reporter_name, reporter_email, status) 
    VALUES ('Test Report - Illegal Fishing', 'Large commercial fishing boats spotted operating in restricted zone.', 'Pacific Ocean, near Galapagos Islands', 'high', 'System Admin', 'admin@bluewardens.org', 'pending')
    ";
    $conn->exec($insertSQL);
    echo "<p style='color: green;'>✅ Sample test report added!</p>";
    
    // Step 5: Show table structure
    echo "<h2>Current Table Structure:</h2>";
    $columns = $conn->query("DESCRIBE reports");
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
    echo "<tr style='background: #00d4ff; color: #0a1928;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    while ($col = $columns->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($col['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($col['Key']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Step 6: Show reports
    echo "<h2>Reports in Database:</h2>";
    $reports = $conn->query("SELECT * FROM reports ORDER BY created_at DESC");
    if ($reports->rowCount() > 0) {
        echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
        echo "<tr style='background: #00d4ff; color: #0a1928;'><th>ID</th><th>Title</th><th>Location</th><th>Severity</th><th>Status</th><th>Submitted By</th><th>Date</th>一个个";
        while ($report = $reports->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td>" . $report['id'] . "</td>";
            echo "<td>" . htmlspecialchars($report['report_title']) . "</td>";
            echo "<td>" . htmlspecialchars($report['location']) . "</td>";
            echo "<td>" . $report['severity'] . "</td>";
            echo "<td>" . $report['status'] . "</td>";
            echo "<td>" . htmlspecialchars($report['reporter_name'] ?? 'Anonymous') . "</td>";
            echo "<td>" . $report['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No reports yet.</p>";
    }
    
    echo "<br><hr>";
    echo "<a href='view_reports.php' style='display: inline-block; padding: 10px 20px; background: #00d4ff; color: #0a1928; text-decoration: none; border-radius: 25px; margin-right: 10px;'>📋 Go to View Reports (Admin)</a>";
    echo "<a href='report.php' style='display: inline-block; padding: 10px 20px; background: #ff6b6b; color: white; text-decoration: none; border-radius: 25px;'>📝 Go to Submit Report (User)</a>";
    
    echo "<h3>Test Credentials:</h3>";
    echo "<p><strong>Admin Login:</strong> admin / admin123</p>";
    echo "<p><strong>User Login:</strong> testuser / test123</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red; font-weight: bold;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>If the error persists, please run this SQL directly in phpMyAdmin:</p>";
    echo "<pre style='background: #0a1928; color: #00d4ff; padding: 15px; border-radius: 10px; overflow-x: auto;'>
DROP TABLE IF EXISTS reports;
CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_title VARCHAR(255) NOT NULL,
    description TEXT,
    location VARCHAR(255),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    incident_date DATE,
    severity VARCHAR(50) DEFAULT 'medium',
    reporter_name VARCHAR(255),
    reporter_email VARCHAR(255),
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
    </pre>";
}
?>