<?php
/**
 * Update Role API Endpoint
 * 
 * Handles AJAX requests to update user roles.
 * Security: Only super_admin can update roles.
 * Safety: Prevents self-role change and ensures at least one super_admin exists.
 */

// Start session and authenticate
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON header
header('Content-Type: application/json');

// Disable error output to prevent breaking JSON
error_reporting(0);
ini_set('display_errors', 0);

// Include required files
require_once __DIR__ . '/../database/connection.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/permissions.php';

// Initialize auth
$auth = new Auth();

/**
 * Get the count of super_admin users
 */
function getSuperAdminCount($db) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM admins WHERE role = 'super_admin'");
    $stmt->execute();
    return $stmt->fetchColumn();
}

/**
 * Validate role value
 */
function isValidRole($role) {
    $validRoles = ['super_admin', 'manager', 'hr', 'staff'];
    return in_array($role, $validRoles, true);
}

// Main execution
try {
    // Check authentication
    if (!$auth->isLoggedIn()) {
        echo json_encode([
            'success' => false,
            'error' => 'Unauthorized. Please log in.'
        ]);
        exit;
    }
    
    // Server-side role verification: Only super_admin can update roles
    // Use the auth object directly instead of calling isSuperAdmin()
    $currentAdmin = $auth->getAdmin();
    if (!$currentAdmin || $currentAdmin['role'] !== 'super_admin') {
        echo json_encode([
            'success' => false,
            'error' => 'Access denied. Only super_admin can update user roles.'
        ]);
        exit;
    }
    
    // Get request method
    $method = $_SERVER['REQUEST_METHOD'];
    
    // Support both POST and GET for flexibility
    if ($method === 'POST') {
        $userId = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
        $newRole = isset($_POST['role']) ? $_POST['role'] : '';
    } else {
        // GET request parameters
        $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
        $newRole = isset($_GET['role']) ? $_GET['role'] : '';
    }
    
    // Validate inputs
    if ($userId <= 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid user ID.'
        ]);
        exit;
    }
    
    if (!isValidRole($newRole)) {
        echo json_encode([
            'success' => false,
            'error' => 'Invalid role selected.'
        ]);
        exit;
    }
    
    // Get database connection
    $db = getDb();
    
    // Get current user's info
    $currentUserId = $auth->getAdminId();
    $currentUser = $auth->getAdmin();
    
    // Get target user info
    $stmt = $db->prepare("SELECT id, username, role FROM admins WHERE id = ?");
    $stmt->execute([$userId]);
    $targetUser = $stmt->fetch();
    
    if (!$targetUser) {
        echo json_encode([
            'success' => false,
            'error' => 'User not found.'
        ]);
        exit;
    }
    
    // SAFETY CHECK 1: Prevent changing your own role
    if ($userId === $currentUserId) {
        echo json_encode([
            'success' => false,
            'error' => 'You cannot change your own role. Please ask another super_admin to do this.'
        ]);
        exit;
    }
    
    // SAFETY CHECK 2: Prevent changing the last super_admin role to something else
    $currentRole = $targetUser['role'];
    
    if ($currentRole === 'super_admin' && $newRole !== 'super_admin') {
        $superAdminCount = getSuperAdminCount($db);
        
        if ($superAdminCount <= 1) {
            echo json_encode([
                'success' => false,
                'error' => 'Cannot change role. At least one super_admin must always exist in the system.'
            ]);
            exit;
        }
    }
    
    // Perform the update with prepared statement
    $stmt = $db->prepare("UPDATE admins SET role = ? WHERE id = ?");
    $result = $stmt->execute([$newRole, $userId]);
    
    if ($result) {
        // Log the role change (optional)
        error_log("Role change: User {$targetUser['username']} (ID: {$userId}) changed from '{$currentRole}' to '{$newRole}' by super_admin (ID: {$currentUserId})");
        
        echo json_encode([
            'success' => true,
            'message' => 'Role updated successfully!',
            'new_role' => $newRole,
            'new_role_display' => getRoleDisplayName($newRole)
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Failed to update role. Please try again.'
        ]);
    }
    
} catch (Exception $e) {
    // Log error
    error_log("Update role error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'error' => 'An error occurred. Please try again later.'
    ]);
}
