<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$firstName = trim($_POST['first_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$username = trim($_POST['username'] ?? '');
$location = trim($_POST['location'] ?? '');
$password = $_POST['password'] ?? '';

// Validation
if (empty($firstName) || empty($lastName) || empty($email) || empty($phone) || empty($username) || empty($location) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all fields.']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit();
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
    exit();
}

$conn = Database::getConnection();

// Check if user exists
$checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
$checkStmt->execute([$username, $email]);

if ($checkStmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Username or email already exists.']);
    exit();
}

// Create new user
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$fullName = $firstName . ' ' . $lastName;

$insertStmt = $conn->prepare("INSERT INTO users (name, first_name, last_name, email, phone, username, location, password, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'user', 'active')");
$insertStmt->execute([$fullName, $firstName, $lastName, $email, $phone, $username, $location, $hashedPassword]);

// Auto login after registration
$userId = $conn->lastInsertId();
$_SESSION['user_id'] = $userId;
$_SESSION['user_name'] = $fullName;
$_SESSION['user_email'] = $email;
$_SESSION['user_username'] = $username;
$_SESSION['user_role'] = 'user';
$_SESSION['is_logged_in'] = true;

echo json_encode(['success' => true, 'message' => 'Account created successfully']);
?>