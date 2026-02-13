<?php

/**
 * Authentication System
 */

require_once __DIR__ . '/../database/connection.php';

class Auth
{
    private $db;
    private $sessionKey = 'admin_id';
    private $roleKey = 'admin_role';

    public function __construct()
    {
        $this->db = getDb();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Login user
     */
    public function login($username, $password)
    {
        $stmt = $this->db->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);

        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            // Store admin ID in session
            $_SESSION[$this->sessionKey] = $admin['id'];
            // Store role in session for RBAC
            $_SESSION[$this->roleKey] = $admin['role'] ?? 'staff';
            return true;
        }
        return false;
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn()
    {
        return isset($_SESSION[$this->sessionKey]);
    }

    /**
     * Get current admin ID
     */
    public function getAdminId()
    {
        return $_SESSION[$this->sessionKey] ?? null;
    }

    /**
     * Get current admin data
     */
    public function getAdmin() {
        if (!$this->isLoggedIn()) {
            return null;
        }

        $stmt = $this->db->prepare("SELECT id, username, email, role FROM admins WHERE id = ?");
        $stmt->execute([$this->getAdminId()]);
        return $stmt->fetch();
    }

    /**
     * Get current admin role
     */
    public function getRole() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        // Try session first for performance
        if (isset($_SESSION[$this->roleKey])) {
            return $_SESSION[$this->roleKey];
        }
        
        // Fallback to database
        $admin = $this->getAdmin();
        if ($admin && !empty($admin['role'])) {
            $_SESSION[$this->roleKey] = $admin['role'];
            return $admin['role'];
        }
        
        return 'staff'; // Default role
    }

    /**
     * Logout user
     */
    public function logout()
    {
        unset($_SESSION[$this->sessionKey]);
        unset($_SESSION[$this->roleKey]);
        session_destroy();
    }

    /**
     * Redirect if not logged in
     */
    public function requireAuth()
    {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }

    /**
     * Redirect if already logged in
     */
    public function redirectIfLoggedIn()
    {
        if ($this->isLoggedIn()) {
            header('Location: dashboard.php');
            exit;
        }
    }

    /**
     * Update password
     */
    public function updatePassword($adminId, $newPassword)
    {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE admins SET password = ? WHERE id = ?");
        return $stmt->execute([$hashed, $adminId]);
    }
}

// Initialize auth instance
$auth = new Auth();
