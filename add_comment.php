<?php
session_start();
require_once 'config/database.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$response = ['success' => false, 'message' => '', 'comment' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_id = isset($_POST['report_id']) ? intval($_POST['report_id']) : 0;
    $comment = trim($_POST['comment']);
    $user_id = $_SESSION['user_id'];
    
    if ($report_id <= 0) {
        $response['message'] = 'Invalid report ID.';
    } elseif (empty($comment)) {
        $response['message'] = 'Comment cannot be empty.';
    } else {
        // Insert comment
        $stmt = $conn->prepare("INSERT INTO comments (report_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $report_id, $user_id, $comment);
        
        if ($stmt->execute()) {
            $comment_id = $conn->insert_id;
            
            // Get user info for the response
            $userStmt = $conn->prepare("SELECT first_name, last_name, username FROM users WHERE id = ?");
            $userStmt->bind_param("i", $user_id);
            $userStmt->execute();
            $userResult = $userStmt->get_result();
            $user = $userResult->fetch_assoc();
            
            $response['success'] = true;
            $response['message'] = 'Comment added successfully.';
            $response['comment'] = [
                'id' => $comment_id,
                'user_name' => $user['first_name'] . ' ' . $user['last_name'],
                'username' => $user['username'],
                'comment' => nl2br(htmlspecialchars($comment)),
                'created_at' => date('F j, Y g:i A'),
                'user_id' => $user_id
            ];
        } else {
            $response['message'] = 'Failed to add comment. Please try again.';
        }
        $stmt->close();
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>