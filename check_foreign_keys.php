<?php
session_start();
require_once 'config/database.php';

$conn = Database::getConnection();

echo "<h1>Checking Database Foreign Keys</h1>";

try {
    // Check all tables
    $tables = $conn->query("SHOW TABLES");
    echo "<h2>All Tables:</h2>";
    echo "<ul>";
    while ($table = $tables->fetch(PDO::FETCH_NUM)) {
        echo "<li>" . $table[0] . "</li>";
    }
    echo "</ul>";
    
    // Check foreign keys for reports table
    try {
        $fkCheck = $conn->query("
            SELECT 
                TABLE_NAME,
                COLUMN_NAME,
                CONSTRAINT_NAME,
                REFERENCED_TABLE_NAME,
                REFERENCED_COLUMN_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE REFERENCED_TABLE_NAME = 'reports'
        ");
        
        $hasForeignKeys = false;
        while ($fk = $fkCheck->fetch(PDO::FETCH_ASSOC)) {
            $hasForeignKeys = true;
            echo "<p style='color: orange;'>⚠️ Foreign key found: Table '{$fk['TABLE_NAME']}' references reports table</p>";
        }
        
        if (!$hasForeignKeys) {
            echo "<p style='color: green;'>✅ No tables are referencing the reports table</p>";
        }
    } catch (PDOException $e) {
        // No foreign keys info
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>