<?php

/**
 * Role-Based Access Control (RBAC) Middleware
 * 
 * This file provides functions for role-based access control.
 * It should be included in any admin page that needs permission checks.
 * 
 * Usage:
 * require_once __DIR__ . '/../includes/permissions.php';
 * requireRole(['super_admin']); // Only super_admin can access
 * requireRole(['super_admin', 'manager']); // Multiple roles allowed
 */

// Define available roles and their hierarchy
define('ROLE_HIERARCHY', [
    'super_admin' => 4,
    'manager' => 3,
    'hr' => 2,
    'staff' => 1
]);

/**
 * Get the current user's role from session
 * 
 * @return string|null Returns role name or null if not logged in
 */
function getCurrentRole()
{
    return $_SESSION['admin_role'] ?? null;
}

/**
 * Check if current user has a specific role
 * 
 * @param string|array $roles Role(s) to check against
 * @return bool True if user has one of the allowed roles
 */
function hasRole($roles)
{
    $currentRole = getCurrentRole();
    
    if ($currentRole === null) {
        return false;
    }
    
    // Convert single role to array
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    
    return in_array($currentRole, $roles, true);
}

/**
 * Check if current user has minimum role level
 * 
 * @param string $minimumRole Minimum role required
 * @return bool True if user meets minimum role requirement
 */
function hasMinimumRole($minimumRole)
{
    $currentRole = getCurrentRole();
    
    if ($currentRole === null) {
        return false;
    }
    
    $currentLevel = ROLE_HIERARCHY[$currentRole] ?? 0;
    $minimumLevel = ROLE_HIERARCHY[$minimumRole] ?? 0;
    
    return $currentLevel >= $minimumLevel;
}

/**
 * Require a specific role to access the page
 * 
 * This function checks if the logged-in user has one of the allowed roles.
 * If not, redirects to dashboard with an error message.
 * 
 * @param array $allowedRoles Array of role names that are allowed access
 * 
 * Usage Examples:
 * requireRole(['super_admin']); // Only super admin
 * requireRole(['super_admin', 'manager']); // Super admin or manager
 * requireRole(['super_admin', 'manager', 'hr', 'staff']); // All roles
 */
function requireRole($allowedRoles)
{
    // Ensure session is started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Check if user is logged in
    if (!isset($_SESSION['admin_id'])) {
        // Not logged in, redirect to login
        header('Location: login.php');
        exit;
    }
    
    // Check if user has required role
    if (!hasRole($allowedRoles)) {
        // User doesn't have permission, redirect to dashboard with error
        setFlash('danger', 'You do not have permission to access that page.');
        header('Location: dashboard.php');
        exit;
    }
}

/**
 * Require minimum role level
 * 
 * @param string $minimumRole Minimum role required
 */
function requireMinimumRole($minimumRole)
{
    // Ensure session is started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Check if user is logged in
    if (!isset($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
    
    // Check minimum role
    if (!hasMinimumRole($minimumRole)) {
        setFlash('danger', 'You do not have sufficient permissions to access that page.');
        header('Location: dashboard.php');
        exit;
    }
}

/**
 * Check if current user is super admin
 * 
 * @return bool True if user is super_admin
 */
function isSuperAdmin()
{
    return getCurrentRole() === 'super_admin';
}

/**
 * Check if current user can access settings
 * 
 * Settings page should only be accessible by super_admin
 * 
 * @return bool True if user can access settings
 */
function canAccessSettings()
{
    return hasRole(['super_admin']);
}

/**
 * Get role display name
 * 
 * @param string $role Role name
 * @return string Human-readable role name
 */
function getRoleDisplayName($role)
{
    $displayNames = [
        'super_admin' => 'Super Admin',
        'manager' => 'Manager',
        'hr' => 'Human Resources',
        'staff' => 'Staff Member'
    ];
    
    return $displayNames[$role] ?? ucfirst(str_replace('_', ' ', $role));
}

/**
 * Get all available roles
 * 
 * @return array List of all role names
 */
function getAllRoles()
{
    return array_keys(ROLE_HIERARCHY);
}

/**
 * Role-based menu visibility helper
 * 
 * Use this in templates to conditionally show menu items
 * 
 * @param string $requiredRole Role required to see the menu item
 * @return bool True if current user can see the item
 */
function canSeeMenuItem($requiredRole)
{
    return hasMinimumRole($requiredRole);
}

/**
 * Wrapper for requireRole with logging (optional enhancement)
 * 
 * @param array $allowedRoles Allowed roles
 * @param string $pageName Name of the page being accessed (for logging)
 */
function requireRoleWithLogging($allowedRoles, $pageName = 'unknown')
{
    $userId = $_SESSION['admin_id'] ?? 0;
    $userRole = getCurrentRole() ?? 'guest';
    
    // Log access attempt (optional - remove if not needed)
    // error_log("Access attempt to '$pageName' by user $userId (role: $userRole)");
    
    requireRole($allowedRoles);
}
