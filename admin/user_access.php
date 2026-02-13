<?php
/**
 * User Access Manager
 * 
 * Admin page for managing user roles.
 * This page is ONLY accessible by super_admin.
 * 
 * Features:
 * - View all users with their current roles
 * - Change user roles via AJAX
 * - Prevent self-role changes
 * - Ensure at least one super_admin always exists
 */

// Include header first (handles auth, sessions, etc.)
require_once __DIR__ . '/includes/header.php';

// RBAC: Only super_admin can access this page
requireRole(['super_admin']);

// Additional server-side verification: Check database (not just session)
$db = getDb();
$stmt = $db->prepare("SELECT role FROM admins WHERE id = ?");
$stmt->execute([$auth->getAdminId()]);
$dbRole = $stmt->fetchColumn();

if ($dbRole !== 'super_admin') {
    // Not a super_admin, redirect to dashboard
    setFlash('danger', 'Access denied. Only super_admin can access the User Access Manager.');
    header('Location: dashboard.php');
    exit;
}

// Get all users with their roles
$stmt = $db->query("SELECT id, username, email, role, created_at FROM admins ORDER BY id");
$users = $stmt->fetchAll();

// Get current user ID (to prevent self-modification)
$currentUserId = $auth->getAdminId();

// Set page title
$pageTitle = 'User Access Manager';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php require_once __DIR__ . '/includes/header.php'; ?>
    
    <main class="editor-main">
        <div class="page-header">
            <div class="header-content">
                <h1><i class="fas fa-users-cog"></i> User Access Manager</h1>
                <p class="subtitle">Manage user roles and permissions</p>
            </div>
        </div>
        
        <!-- Flash Messages -->
        <?php displayFlash(); ?>
        
        <!-- Success Message Container -->
        <div id="success-message" class="alert alert-success" style="display: none;">
            <i class="fas fa-check-circle"></i> <span id="success-text"></span>
        </div>
        
        <!-- Error Message Container -->
        <div id="error-message" class="alert alert-danger" style="display: none;">
            <i class="fas fa-exclamation-circle"></i> <span id="error-text"></span>
        </div>
        
        <!-- User Stats -->
        <div class="stats-row">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <div class="stat-info">
                    <span class="stat-value"><?php echo count($users); ?></span>
                    <span class="stat-label">Total Users</span>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-shield-alt"></i>
                <div class="stat-info">
                    <span class="stat-value"><?php echo count(array_filter($users, fn($u) => $u['role'] === 'super_admin')); ?></span>
                    <span class="stat-label">Super Admins</span>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-user-tie"></i>
                <div class="stat-info">
                    <span class="stat-value"><?php echo count(array_filter($users, fn($u) => $u['role'] === 'manager')); ?></span>
                    <span class="stat-label">Managers</span>
                </div>
            </div>
            <div class="stat-card">
                <i class="fas fa-user-tag"></i>
                <div class="stat-info">
                    <span class="stat-value"><?php echo count($users) - count(array_filter($users, fn($u) => $u['role'] === 'super_admin')); ?></span>
                    <span class="stat-label">Other Roles</span>
                </div>
            </div>
        </div>
        
        <!-- Users Table -->
        <div class="data-table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr data-user-id="<?php echo $user['id']; ?>">
                        <td><?php echo $user['id']; ?></td>
                        <td>
                            <div class="user-cell">
                                <i class="fas fa-user-circle"></i>
                                <span><?php echo escape($user['username']); ?></span>
                                <?php if ($user['id'] === $currentUserId): ?>
                                    <span class="badge badge-you">(You)</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><?php echo escape($user['email']); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $user['role']; ?> role-badge">
                                <?php echo getRoleDisplayName($user['role']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                        <td>
                            <?php if ($user['id'] !== $currentUserId): ?>
                            <div class="role-select-wrapper">
                                <select class="role-select" data-user-id="<?php echo $user['id']; ?>" data-current-role="<?php echo $user['role']; ?>">
                                    <option value="super_admin" <?php echo $user['role'] === 'super_admin' ? 'selected' : ''; ?>>
                                        Super Admin
                                    </option>
                                    <option value="manager" <?php echo $user['role'] === 'manager' ? 'selected' : ''; ?>>
                                        Manager
                                    </option>
                                    <option value="hr" <?php echo $user['role'] === 'hr' ? 'selected' : ''; ?>>
                                        Human Resources
                                    </option>
                                    <option value="staff" <?php echo $user['role'] === 'staff' ? 'selected' : ''; ?>>
                                        Staff Member
                                    </option>
                                </select>
                                <span class="loading-indicator" style="display: none;">
                                    <i class="fas fa-spinner fa-spin"></i>
                                </span>
                            </div>
                            <?php else: ?>
                            <span class="text-muted"><i class="fas fa-lock"></i> Cannot change own role</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Info Card -->
        <div class="info-card">
            <h3><i class="fas fa-info-circle"></i> Role Management Guidelines</h3>
            <ul>
                <li><strong>Super Admin:</strong> Full system access, can manage all users and settings</li>
                <li><strong>Manager:</strong> Can manage content and view most admin features</li>
                <li><strong>HR:</strong> View-only access to user information</li>
                <li><strong>Staff:</strong> Limited access based on assigned permissions</li>
            </ul>
            <p class="note"><strong>Note:</strong> You cannot change your own role, and at least one super_admin must always exist in the system.</p>
        </div>
    </main>
    
    <script>
    /**
     * User Access Manager JavaScript
     * Handles AJAX role updates without page reload
     */
    document.addEventListener('DOMContentLoaded', function() {
        // Get all role select elements
        const roleSelects = document.querySelectorAll('.role-select');
        
        // Add change event listener to each select
        roleSelects.forEach(function(select) {
            select.addEventListener('change', function(e) {
                const userId = this.dataset.userId;
                const newRole = this.value;
                const currentRole = this.dataset.currentRole;
                const row = this.closest('tr');
                const loadingIndicator = row.querySelector('.loading-indicator');
                const roleBadge = row.querySelector('.role-badge');
                
                // Confirm before making the change
                if (!confirm('Are you sure you want to change this user\'s role to "' + 
                    this.options[this.selectedIndex].text + '"?')) {
                    // Revert selection if user cancels
                    this.value = currentRole;
                    return;
                }
                
                // Show loading state
                this.disabled = true;
                loadingIndicator.style.display = 'inline-block';
                
                // Hide any previous messages
                hideMessages();
                
                // Make AJAX request
                fetch('update_role.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'user_id=' + encodeURIComponent(userId) + '&role=' + encodeURIComponent(newRole)
                })
                .then(response => {
                    console.log('Response status:', response.status);
                    return response.text().then(text => {
                        console.log('Response text:', text);
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            throw new Error('Invalid JSON response: ' + text.substring(0, 200));
                        }
                    });
                })
                .then(data => {
                    if (data.success) {
                        // Update the badge
                        roleBadge.className = 'badge badge-' + newRole + ' role-badge';
                        roleBadge.textContent = data.new_role_display;
                        
                        // Update current role in dataset
                        this.dataset.currentRole = newRole;
                        
                        // Update current role in the select options
                        this.querySelectorAll('option').forEach(opt => {
                            opt.selected = (opt.value === newRole);
                        });
                        
                        // Show success message
                        showSuccess(data.message);
                    } else {
                        // Show error and revert selection
                        showError(data.error);
                        this.value = currentRole;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('An error occurred. Please try again.');
                    this.value = currentRole;
                })
                .finally(() => {
                    // Hide loading state
                    this.disabled = false;
                    loadingIndicator.style.display = 'none';
                });
            });
        });
        
        // Helper functions
        function showSuccess(message) {
            const successDiv = document.getElementById('success-message');
            const successText = document.getElementById('success-text');
            successText.textContent = message;
            successDiv.style.display = 'block';
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                successDiv.style.display = 'none';
            }, 5000);
        }
        
        function showError(message) {
            const errorDiv = document.getElementById('error-message');
            const errorText = document.getElementById('error-text');
            errorText.textContent = message;
            errorDiv.style.display = 'block';
            
            // Auto-hide after 7 seconds
            setTimeout(() => {
                errorDiv.style.display = 'none';
            }, 7000);
        }
        
        function hideMessages() {
            document.getElementById('success-message').style.display = 'none';
            document.getElementById('error-message').style.display = 'none';
        }
    });
    </script>
    
    <style>
    /* User Access Manager Specific Styles */
    .page-header {
        padding: 30px 40px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        margin-bottom: 30px;
    }
    
    .page-header h1 {
        margin: 0 0 8px 0;
        font-size: 28px;
        font-weight: 600;
    }
    
    .page-header .subtitle {
        margin: 0;
        opacity: 0.9;
    }
    
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
        padding: 0 40px;
    }
    
    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    
    .stat-card i {
        font-size: 32px;
        color: #667eea;
    }
    
    .stat-info {
        display: flex;
        flex-direction: column;
    }
    
    .stat-value {
        font-size: 28px;
        font-weight: 700;
        color: #333;
    }
    
    .stat-label {
        font-size: 13px;
        color: #666;
    }
    
    .data-table-container {
        background: white;
        border-radius: 12px;
        margin: 0 40px 30px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        overflow: hidden;
    }
    
    .data-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .data-table th {
        background: #f8f9fa;
        padding: 15px 20px;
        text-align: left;
        font-weight: 600;
        color: #495057;
        border-bottom: 2px solid #e9ecef;
    }
    
    .data-table td {
        padding: 15px 20px;
        border-bottom: 1px solid #e9ecef;
        vertical-align: middle;
    }
    
    .data-table tbody tr:hover {
        background: #f8f9fa;
    }
    
    .data-table tbody tr:last-child td {
        border-bottom: none;
    }
    
    .user-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .user-cell i {
        font-size: 24px;
        color: #6c757d;
    }
    
    .badge-you {
        background: #667eea;
        color: white;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 11px;
        margin-left: 5px;
    }
    
    .role-select-wrapper {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .role-select {
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 14px;
        background: white;
        cursor: pointer;
        min-width: 150px;
        transition: border-color 0.2s;
    }
    
    .role-select:hover {
        border-color: #667eea;
    }
    
    .role-select:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }
    
    .role-select:disabled {
        opacity: 0.7;
        cursor: not-allowed;
    }
    
    .loading-indicator {
        color: #667eea;
    }
    
    .info-card {
        background: #f8f9fa;
        border-radius: 12px;
        margin: 0 40px 40px;
        padding: 25px;
    }
    
    .info-card h3 {
        margin: 0 0 15px 0;
        color: #495057;
    }
    
    .info-card ul {
        margin: 0;
        padding-left: 20px;
    }
    
    .info-card li {
        margin-bottom: 8px;
        color: #6c757d;
    }
    
    .info-card .note {
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #e9ecef;
        color: #667eea;
        font-weight: 500;
    }
    
    .text-muted {
        color: #6c757d;
        font-size: 13px;
    }
    
    .text-muted i {
        margin-right: 5px;
    }
    
    /* Badge styles */
    .badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .badge-super_admin {
        background: #dc3545;
        color: white;
    }
    
    .badge-manager {
        background: #fd7e14;
        color: white;
    }
    
    .badge-hr {
        background: #6f42c1;
        color: white;
    }
    
    .badge-staff {
        background: #6c757d;
        color: white;
    }
    
    /* Alert styles */
    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    
    .alert-danger {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    
    .alert i {
        font-size: 18px;
    }
    </style>
</body>
</html>
