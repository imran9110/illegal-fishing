<?php
require_once 'config/database.php';

$conn = Database::getConnection();

if ($conn) {
    echo "✅ Connected to database: " . $conn->query("SELECT DATABASE()")->fetchColumn();
} else {
    echo "❌ Error: " . Database::getErrorMessage();
}
?>