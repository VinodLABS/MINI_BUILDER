<?php
/**
 * Image Upload Handler
 * Handles image uploads for logos, section images, and other media
 */

// Start session and authenticate
session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Get the base path for uploads
$basePath = dirname(__DIR__);
$uploadDir = $basePath . '/uploads/';

// Create uploads directory if it doesn't exist
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        echo json_encode(['error' => 'Failed to create uploads directory']);
        exit;
    }
}

// Check if file was uploaded
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['image'])) {
    echo json_encode(['error' => 'Invalid request method or no file uploaded']);
    exit;
}

$file = $_FILES['image'];

// Check for upload errors
if ($file['error'] !== UPLOAD_ERR_OK) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => 'File is too large (exceeds server limit)',
        UPLOAD_ERR_FORM_SIZE => 'File is too large (exceeds form limit)',
        UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'Upload blocked by extension',
    ];
    $errorMsg = $errorMessages[$file['error']] ?? 'Unknown upload error';
    echo json_encode(['error' => $errorMsg]);
    exit;
}

// Validate file type using multiple methods
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

// Check MIME type
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file['tmp_name']);

if (!in_array($mimeType, $allowedTypes)) {
    echo json_encode(['error' => 'Invalid file type. Allowed types: JPEG, PNG, GIF, WebP']);
    exit;
}

// Check file extension
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowedExtensions)) {
    echo json_encode(['error' => 'Invalid file extension']);
    exit;
}

// Validate file size (max 5MB)
$maxSize = 5 * 1024 * 1024;
if ($file['size'] > $maxSize) {
    echo json_encode(['error' => 'File is too large. Maximum size is 5MB']);
    exit;
}

// Generate unique filename
$filename = 'img_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$destination = $uploadDir . $filename;

// Try to move the uploaded file
if (!move_uploaded_file($file['tmp_name'], $destination)) {
    // If move_uploaded_file fails (may not work in all environments), try copy
    if (!copy($file['tmp_name'], $destination)) {
        echo json_encode(['error' => 'Failed to save file. Check directory permissions']);
        exit;
    }
}

// Return the URL path
// Determine the base URL based on the installation
$scriptName = $_SERVER['SCRIPT_NAME'];
if (strpos($scriptName, '/admin/') !== false) {
    $urlPath = '/mini_builder/uploads/' . $filename;
} else {
    $urlPath = '/uploads/' . $filename;
}

echo json_encode([
    'url' => $urlPath,
    'filename' => $filename,
    'success' => true
]);
