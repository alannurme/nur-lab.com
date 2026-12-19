<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

header('Content-Type: application/json');

// Check if file was uploaded
if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['photo'];

$uploadError = null;
$fileExtension = security_validate_image_upload(
    (string) $file['tmp_name'],
    (string) $file['name'],
    5 * 1024 * 1024,
    $uploadError
);

if ($fileExtension === null) {
    echo json_encode(['success' => false, 'message' => $uploadError ?: 'Invalid file type. Allowed: jpg, jpeg, png, gif, webp']);
    exit;
}

// Create uploads directory if not exists
$uploadDir = LEGACY_PUBLIC . 'uploads/team/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate unique filename
$newFilename = security_random_filename('team', $fileExtension);
$uploadPath = $uploadDir . $newFilename;
$relativePath = 'uploads/team/' . $newFilename;

if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
    echo json_encode([
        'success' => true,
        'path' => $relativePath,
        'message' => 'Photo uploaded successfully'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file']);
}
?>
