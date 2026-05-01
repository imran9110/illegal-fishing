<?php
session_start();
require_once 'config/database.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$response = ['success' => false, 'error' => '', 'image_path' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    $upload_dir = 'uploads/reports/';
    
    // Create directory if not exists
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file = $_FILES['image'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        if (in_array($file_extension, $allowed_extensions)) {
            $new_filename = time() . '_' . uniqid() . '.' . $file_extension;
            $destination = $upload_dir . $new_filename;
            
            // Compress image if it's a JPEG
            if ($file_extension == 'jpg' || $file_extension == 'jpeg') {
                $image = imagecreatefromjpeg($file['tmp_name']);
                if ($image) {
                    imagejpeg($image, $destination, 70);
                    imagedestroy($image);
                    $response['success'] = true;
                    $response['image_path'] = $destination;
                } else {
                    $response['error'] = 'Failed to process image.';
                }
            } elseif (move_uploaded_file($file['tmp_name'], $destination)) {
                $response['success'] = true;
                $response['image_path'] = $destination;
            } else {
                $response['error'] = 'Failed to move uploaded file.';
            }
        } else {
            $response['error'] = 'Invalid file type. Allowed: JPG, PNG, GIF, WEBP';
        }
    } else {
        $response['error'] = 'Upload error.';
    }
} else {
    $response['error'] = 'No image file received.';
}

header('Content-Type: application/json');
echo json_encode($response);
?>