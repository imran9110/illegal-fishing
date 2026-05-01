<?php
require_once 'config/database.php';

$conn = Database::getConnection();

echo "<h1 style='color: #00d4ff;'>🔧 Admin Password Fix Tool</h1>";

// Delete existing admin first to avoid any corruption
$delete = $conn->prepare("DELETE FROM users WHERE username = 'admin' OR email = 'admin@bluewardens.org'");
$delete->execute();

echo "<p>🗑️ Removed existing admin user...</p>";

// Create brand new admin with correct password
$username = 'admin';
$email = 'admin@bluewardens.org';
$name = 'Administrator';
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$insert = $conn->prepare("INSERT INTO users (name, email, username, password, role, status) VALUES (?, ?, ?, ?, 'admin', 'active')");
$insert->execute([$name, $email, $username, $hashed_password]);

echo "<p>✅ Created NEW admin user with password: <strong style='color: #6bcb77;'>admin123</strong></p>";

// Verify the password works
$verify = $conn->prepare("SELECT password FROM users WHERE username = 'admin'");
$verify->execute();
$admin = $verify->fetch();

if ($admin && password_verify($password, $admin['password'])) {
    echo "<p style='color: #6bcb77; font-weight: bold;'>✅ VERIFICATION SUCCESSFUL! Password works!</p>";
} else {
    echo "<p style='color: #ff6b6b;'>❌ Verification failed. Please check database connection.</p>";
}

// Also ensure test user exists
$testUser = $conn->prepare("SELECT id FROM users WHERE username = 'testuser'");
$testUser->execute();

if ($testUser->rowCount() == 0) {
    $testPassword = 'test123';
    $testHash = password_hash($testPassword, PASSWORD_DEFAULT);
    $insertTest = $conn->prepare("INSERT INTO users (name, email, username, password, role, status) VALUES ('Test User', 'test@example.com', 'testuser', ?, 'user', 'active')");
    $insertTest->execute([$testHash]);
    echo "<p>✅ Test user created: <strong>testuser / test123</strong></p>";
}

// Show all users
echo "<h2>📋 Current Users in Database:</h2>";
$users = $conn->query("SELECT id, name, username, email, role FROM users");
echo "<table border='1' cellpadding='8' style='border-collapse: collapse; background: #0a1928;'>";
echo "<tr style='background: #00d4ff; color: #0a1928;'><th>ID</th><th>Name</th><th>Username</th><th>Email</th><th>Role</th></tr>";
while ($row = $users->fetch()) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['name']}</td>";
    echo "<td>{$row['username']}</td>";
    echo "<td>{$row['email']}</td>";
    echo "<td>{$row['role']}</td>";
    echo "</tr>";
}
echo "</table>";

echo "<br>";
echo "<a href='login.php' style='display: inline-block; padding: 10px 20px; background: #00d4ff; color: #0a1928; text-decoration: none; border-radius: 25px; font-weight: bold;'>🔐 Go to Login Page</a>";
echo "&nbsp;&nbsp;";
echo "<a href='admin_dashboard.php' style='display: inline-block; padding: 10px 20px; background: #ff6b6b; color: white; text-decoration: none; border-radius: 25px; font-weight: bold;'>👑 Go to Admin Dashboard (if already logged in)</a>";
?>