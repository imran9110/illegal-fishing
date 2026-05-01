<?php
session_start();
require_once 'config/database.php';

// Get database connection
$conn = Database::getConnection();

// Check if admin is logged in
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: view_users.php?error=no_user_id');
    exit();
}

$user_id = (int)$_GET['id'];

// Prevent admin from deleting their own account
if ($user_id == $_SESSION['user_id']) {
    header('Location: view_users.php?error=cannot_delete_self');
    exit();
}

// Check if user exists
$checkStmt = $conn->prepare("SELECT id, username, role FROM users WHERE id = ?");
$checkStmt->execute([$user_id]);
$user = $checkStmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: view_users.php?error=user_not_found');
    exit();
}

// Delete the user
$deleteStmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$deleteStmt->execute([$user_id]);

// Check if deletion was successful
if ($deleteStmt->rowCount() > 0) {
    header('Location: view_users.php?success=user_deleted&username=' . urlencode($user['username']));
} else {
    header('Location: view_users.php?error=delete_failed');
}
exit();
?>