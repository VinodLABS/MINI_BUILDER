<?php
/**
 * Admin AJAX Handler
 * Handles all AJAX requests including file uploads
 */

// Start session and authenticate
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CORS headers for same-origin requests
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

// Check if user is logged in (try both session variables)
$isAuthenticated = false;
if (isset($_SESSION['user_id']) || isset($_SESSION['admin_id'])) {
    $isAuthenticated = true;
}

if (!$isAuthenticated) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Include required files
require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/functions.php';

// Set JSON header
header('Content-Type: application/json');

// Get the action
$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

switch ($action) {
    case 'upload_image':
        handleImageUpload();
        break;
        
    case 'upload_logo':
        handleLogoUpload();
        break;
        
    case 'delete_image':
        handleImageDelete();
        break;
        
    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
}

/**
 * Handle general image upload
 */
function handleImageUpload() {
    // Check if file was uploaded
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['image'])) {
        echo json_encode(['success' => false, 'error' => 'No file uploaded']);
        return;
    }
    
    $result = uploadImageFile($_FILES['image']);
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'url' => $result['url'],
            'filename' => $result['filename']
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => $result['error']]);
    }
}

/**
 * Handle logo upload specifically
 */
function handleLogoUpload() {
    // Check if file was uploaded
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['logo'])) {
        echo json_encode(['success' => false, 'error' => 'No file uploaded']);
        return;
    }
    
    $result = uploadImageFile($_FILES['logo']);
    
    if ($result['success']) {
        // Save to settings
        $db = getDb();
        $stmt = $db->prepare("UPDATE settings SET site_logo = ? WHERE id = 1");
        $stmt->execute([$result['url']]);
        
        echo json_encode([
            'success' => true,
            'url' => $result['url'],
            'filename' => $result['filename']
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => $result['error']]);
    }
}

/**
 * Handle image delete
 */
function handleImageDelete() {
    $url = isset($_POST['url']) ? $_POST['url'] : '';
    
    if (empty($url)) {
        echo json_encode(['success' => false, 'error' => 'No image URL provided']);
        return;
    }
    
    // Extract filename from URL
    $filename = basename($url);
    $filepath = dirname(__DIR__) . '/uploads/' . $filename;
    
    // Try to delete file
    if (file_exists($filepath)) {
        if (unlink($filepath)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to delete file']);
        }
    } else {
        // File doesn't exist, consider it deleted
        echo json_encode(['success' => true]);
    }
}

/**
 * Upload and process an image file
 * @param array $file The uploaded file array
 * @return array ['success' => bool, 'url' => string, 'filename' => string, 'error' => string]
 */
function uploadImageFile($file) {
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'File is too large (exceeds server limit of ' . ini_get('upload_max_filesize') . ')',
            UPLOAD_ERR_FORM_SIZE => 'File is too large (exceeds form limit)',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'Upload blocked by extension',
        ];
        $errorMsg = $errorMessages[$file['error']] ?? 'Unknown upload error';
        return ['success' => false, 'error' => $errorMsg];
    }
    
    // Allowed file types
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    // Get file info
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Validate MIME type
    if (!in_array($mimeType, $allowedTypes)) {
        return ['success' => false, 'error' => 'Invalid file type. Allowed types: JPEG, PNG, GIF, WebP'];
    }
    
    // Validate extension
    if (!in_array($ext, $allowedExtensions)) {
        return ['success' => false, 'error' => 'Invalid file extension. Allowed: jpg, jpeg, png, gif, webp'];
    }
    
    // Validate file size (max 5MB)
    $maxSize = 5 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'File is too large. Maximum size is 5MB'];
    }
    
    // Create uploads directory if needed
    $basePath = dirname(__DIR__);
    $uploadDir = $basePath . '/uploads/';
    
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            return ['success' => false, 'error' => 'Failed to create uploads directory'];
        }
    }
    
    // Generate unique filename
    $filename = 'img_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = $uploadDir . $filename;
    
    // Try to move the uploaded file
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        // Try copy as fallback
        if (!copy($file['tmp_name'], $destination)) {
            return ['success' => false, 'error' => 'Failed to save file. Check directory permissions (uploads folder should be writable)'];
        }
    }
    
    // Return the URL path
    $urlPath = '/mini_builder/uploads/' . $filename;
    
    return [
        'success' => true,
        'url' => $urlPath,
        'filename' => $filename
    ];
}
