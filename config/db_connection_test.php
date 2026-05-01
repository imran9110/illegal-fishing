<?php
/**
 * Database Connection Test Script
 * Run this file to verify your database configuration
 */

// Include database configuration
require_once 'database.php';

// Enable debug mode for testing
define('DEBUG_MODE', true);

// Set content type for better display
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Wardens | Database Connection Test</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Courier New', monospace;
            background: #0a1928;
            color: #e2e8f0;
            padding: 40px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .test-container {
            max-width: 800px;
            width: 100%;
            background: rgba(10, 25, 40, 0.9);
            border-radius: 20px;
            padding: 30px;
            border: 1px solid rgba(0,212,255,0.3);
        }
        h1 { color: #00d4ff; margin-bottom: 20px; text-align: center; }
        .success { color: #6bcb77; }
        .error { color: #ff6b6b; }
        .info { color: #ffd93d; }
        .section {
            background: rgba(15,42,63,0.5);
            border-radius: 12px;
            padding: 15px;
            margin: 15px 0;
        }
        .section h3 { color: #00d4ff; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 8px; border-bottom: 1px solid rgba(0,212,255,0.1); }
        td:first-child { font-weight: bold; color: #94a3b8; width: 40%; }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        .badge-success { background: #6bcb77; color: #0a1928; }
        .badge-error { background: #ff6b6b; color: #0a1928; }
        hr { border-color: rgba(0,212,255,0.2); margin: 20px 0; }
    </style>
</head>
<body>
    <div class="test-container">
        <h1>🔍 Database Configuration Test</h1>
        
        <?php
        // Run connection test
        $testResult = testDatabaseConnection();
        ?>
        
        <div class="section">
            <h3>📊 Connection Status</h3>
            <?php if ($testResult['success']): ?>
                <p class="success">✅ <?php echo $testResult['message']; ?></p>
                <div class="badge badge-success" style="margin-top: 10px;">CONNECTED</div>
            <?php else: ?>
                <p class="error">❌ <?php echo $testResult['message']; ?></p>
                <div class="badge badge-error" style="margin-top: 10px;">FAILED</div>
            <?php endif; ?>
        </div>
        
        <?php if ($testResult['success'] && !empty($testResult['details'])): ?>
            <div class="section">
                <h3>📋 Database Information</h3>
                <table>
                    <tr><td>Database Name</td><td class="info"><?php echo $testResult['details']['database']; ?></td></tr>
                    <tr><td>MySQL Version</td><td><?php echo $testResult['details']['mysql_version']; ?></td></tr>
                    <tr><td>Server Time</td><td><?php echo $testResult['details']['server_time']; ?></td></tr>
                </table>
            </div>
        <?php endif; ?>
        
        <div class="section">
            <h3>⚙️ Configuration Details</h3>
            <table>
                <tr><td>Host</td><td><?php echo DB_HOST; ?></td></tr>
                <tr><td>Port</td><td><?php echo DB_PORT; ?></td></tr>
                <tr><td>Database Name</td><td><?php echo DB_NAME; ?></td></tr>
                <tr><td>Username</td><td><?php echo DB_USER; ?></td></tr>
                <tr><td>Charset</td><td><?php echo DB_CHARSET; ?></td></tr>
                <tr><td>Collation</td><td><?php echo DB_COLLATION; ?></td></tr>
            </table>
        </div>
        
        <?php if (!$testResult['success']): ?>
            <div class="section">
                <h3>🛠️ Troubleshooting Tips</h3>
                <ul style="margin-left: 20px; color: #94a3b8;">
                    <li>Check if MySQL server is running</li>
                    <li>Verify database credentials in config/database.php</li>
                    <li>Make sure database '<?php echo DB_NAME; ?>' exists</li>
                    <li>Check if user '<?php echo DB_USER; ?>' has proper privileges</li>
                    <li>Verify MySQL port <?php echo DB_PORT; ?> is open</li>
                </ul>
            </div>
        <?php endif; ?>
        
        <hr>
        
        <div class="section">
            <h3>📦 Tables Status</h3>
            <?php
            if ($testResult['success']) {
                $conn = Database::getConnection();
                $tables = ['users', 'reports', 'statistics', 'comments', 'user_activity_log', 'stat_history', 'contact_messages'];
                $existingTables = [];
                $missingTables = [];
                
                foreach ($tables as $table) {
                    try {
                        $result = $conn->query("SHOW TABLES LIKE '$table'");
                        if ($result->rowCount() > 0) {
                            $existingTables[] = $table;
                        } else {
                            $missingTables[] = $table;
                        }
                    } catch (PDOException $e) {
                        $missingTables[] = $table;
                    }
                }
                ?>
                <table>
                    <tr><td>Existing Tables</td>
                        <td><?php 
                            if (count($existingTables) > 0) {
                                foreach ($existingTables as $table) {
                                    echo '<span class="badge badge-success" style="margin-right: 5px; margin-bottom: 5px; display: inline-block;">✓ ' . $table . '</span>';
                                }
                            } else {
                                echo '<span class="error">No tables found</span>';
                            }
                        ?></td>
                    </tr>
                    <tr><td>Missing Tables</td>
                        <td><?php 
                            if (count($missingTables) > 0) {
                                foreach ($missingTables as $table) {
                                    echo '<span class="badge badge-error" style="margin-right: 5px; margin-bottom: 5px; display: inline-block;">✗ ' . $table . '</span>';
                                }
                                echo '<p style="margin-top: 10px;" class="info">Run the SQL installation script to create missing tables.</p>';
                            } else {
                                echo '<span class="success">All tables present! ✓</span>';
                            }
                        ?></td>
                    </tr>
                </table>
                <?php
            } else {
                echo '<p class="error">Cannot check tables - database connection failed.</p>';
            }
            ?>
        </div>
        
        <div class="section">
            <h3>💡 Usage Example</h3>
            <pre style="background: #0a1928; padding: 15px; border-radius: 10px; overflow-x: auto; font-size: 0.8rem;">
&lt;?php
// Include database configuration
require_once 'config/database.php';

// Get connection
$conn = Database::getConnection();

// Execute query
$stmt = Database::executeQuery("SELECT * FROM users WHERE id = ?", [1]);
$user = $stmt->fetch();

// Or use procedural style
$users = dbQuery("SELECT * FROM users")->fetchAll();
?&gt;
            </pre>
        </div>
    </div>
</body>
</html>