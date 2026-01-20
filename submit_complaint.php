<?php
session_start();
require_once 'includes/db.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to submit a complaint.']);
    exit();
}

$userId = $_SESSION['user_id'];

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

// Get form data
$accusedId = isset($_POST['accused_id']) ? intval($_POST['accused_id']) : null;
$description = isset($_POST['description']) ? trim($_POST['description']) : '';

// Validate inputs
if (empty($description)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a description for your complaint.']);
    exit();
}

if (strlen($description) < 10) {
    echo json_encode(['success' => false, 'message' => 'Description must be at least 10 characters long.']);
    exit();
}

if (strlen($description) > 5000) {
    echo json_encode(['success' => false, 'message' => 'Description is too long (max 5000 characters).']);
    exit();
}

// Handle image upload
$imagePath = null;
if (isset($_FILES['image_proof']) && $_FILES['image_proof']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['image_proof'];

    // Validate file size 
    $maxSize = 5 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        echo json_encode(['success' => false, 'message' => 'Image file is too large. Maximum size is 5MB.']);
        exit();
    }

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF, and WEBP images are allowed.']);
        exit();
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'complaint_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $uploadDir = __DIR__ . '/uploads/complaints/';
    $uploadPath = $uploadDir . $filename;

    // Ensure directory exists
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        $imagePath = 'uploads/complaints/' . $filename;
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to upload image. Please try again.']);
        exit();
    }
}

// Insert complaint into database
try {
    $sql = "INSERT INTO Complaints (ComplainerId, AccusedId, Description, ImageProof, Status, CreatedAt) 
            VALUES (?, ?, ?, ?, 'Pending', GETDATE())";

    $params = [$userId, $accusedId, $description, $imagePath];
    $stmt = sqlsrv_query($conn, $sql, $params);

    if ($stmt === false) {
        // If image was uploaded, delete it
        if ($imagePath && file_exists($imagePath)) {
            unlink($imagePath);
        }

        $errors = sqlsrv_errors();
        error_log("Complaint submission error: " . print_r($errors, true));
        echo json_encode(['success' => false, 'message' => 'Failed to submit complaint. Please try again later.']);
        exit();
    }

    echo json_encode([
        'success' => true,
        'message' => 'Your complaint has been submitted successfully. Our team will review it shortly.'
    ]);

} catch (Exception $e) {
    // If image was uploaded, delete it
    if ($imagePath && file_exists($imagePath)) {
        unlink($imagePath);
    }

    error_log("Complaint submission exception: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again later.']);
}
?>