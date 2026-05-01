<?php
session_start();
require_once 'config/database.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comment_id = isset($_POST['comment_id']) ? intval($_POST['comment_id']) : 0;
    $user_id = $_SESSION['user_id'];
    $isAdmin = ($_SESSION['user_role'] ?? '') === 'admin';
    
    if ($comment_id <= 0) {
        $response['message'] = 'Invalid comment ID.';
    } else {
        // Check if user has permission to delete
        $stmt = $conn->prepare("SELECT user_id FROM comments WHERE id = ?");
        $stmt->bind_param("i", $comment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $comment = $result->fetch_assoc();
            $isOwner = ($comment['user_id'] == $user_id);
            
            if ($isAdmin || $isOwner) {
                $deleteStmt = $conn->prepare("DELETE FROM comments WHERE id = ?");
                $deleteStmt->bind_param("i", $comment_id);
                
                if ($deleteStmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Comment deleted successfully.';
                } else {
                    $response['message'] = 'Failed to delete comment.';
                }
                $deleteStmt->close();
            } else {
                $response['message'] = 'You do not have permission to delete this comment.';
            }
        } else {
            $response['message'] = 'Comment not found.';
        }
        $stmt->close();
    }
} else {
    $response['message'] = 'Invalid request method.';
}

header('Content-Type: application/json');
echo json_encode($response);
?>