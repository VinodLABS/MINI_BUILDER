<?php
/**
 * RBAC Example Page
 * 
 * This page demonstrates how to use the role-based access control system.
 * It shows different examples of protecting pages based on user roles.
 * 
 * Usage Examples:
 * 
 * 1. Single role protection:
 *    requireRole(['super_admin']);
 * 
 * 2. Multiple roles allowed:
 *    requireRole(['super_admin', 'manager']);
 * 
 * 3. All authenticated users:
 *    requireRole(['super_admin', 'manager', 'hr', 'staff']);
 * 
 * 4. Minimum role level:
 *    requireMinimumRole('manager');
 */

require_once __DIR__ . '/includes/header.php';

// Include the permissions middleware
require_once __DIR__ . '/../../includes/permissions.php';

$pageTitle = 'RBAC Example';

// =============================================================================
// ROLE PROTECTION EXAMPLES
// =============================================================================

// Example 1: Only super_admin can access
// Uncomment to test: requireRole(['super_admin']);

// Example 2: Super admin and manager only
// requireRole(['super_admin', 'manager']);

// Example 3: All authenticated users (common for most admin pages)
// requireRole(['super_admin', 'manager', 'hr', 'staff']);

// =============================================================================
// CODE EXAMPLES (displayed for demonstration)
// =============================================================================

// Get current user info
$currentUser = $auth->getAdmin();
$currentRole = $auth->getRole();
$roleDisplayName = getRoleDisplayName($currentRole);
?>

<div class="dashboard-container fade-in">
    <div class="dashboard-header">
        <h1 class="dashboard-title">RBAC Example Page</h1>
        <p class="dashboard-subtitle">Demonstrating role-based access control</p>
    </div>

    <!-- Current User Info -->
    <div class="content-card">
        <div class="card-header">
            <h2 class="card-title">Your Access Information</h2>
        </div>
        <div class="card-body">
            <div class="info-grid">
                <div class="info-item">
                    <label>Username:</label>
                    <span><?php echo escape($currentUser['username'] ?? 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <label>Your Role:</label>
                    <span class="badge badge-<?php echo $currentRole; ?>">
                        <?php echo escape($roleDisplayName); ?>
                    </span>
                </div>
                <div class="info-item">
                    <label>Email:</label>
                    <span><?php echo escape($currentUser['email'] ?? 'N/A'); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Role Permissions Matrix -->
    <div class="content-card">
        <div class="card-header">
            <h2 class="card-title">Role Permissions Matrix</h2>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Permission</th>
                        <th>super_admin</th>
                        <th>manager</th>
                        <th>hr</th>
                        <th>staff</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Access Dashboard</td>
                        <td><i class="fas fa-check text-success"></i></td>
                        <td><i class="fas fa-check text-success"></i></td>
                        <td><i class="fas fa-check text-success"></i></td>
                        <td><i class="fas fa-check text-success"></i></td>
                    </tr>
                    <tr>
                        <td>Manage Pages</td>
                        <td><i class="fas fa-check text-success"></i></td>
                        <td><i class="fas fa-check text-success"></i></td>
                        <td><i class="fas fa-check text-success"></i></td>
                        <td><i class="fas fa-check text-success"></i></td>
                    </tr>
                    <tr>
                        <td>Manage Sections</td>
                        <td><i class="fas fa-check text-success"></i></td>
                        <td><i class="fas fa-check text-success"></i></td>
                        <td><i class="fas fa-check text-success"></i></td>
                        <td><i class="fas fa-check text-success"></i></td>
                    </tr>
                    <tr>
                        <td>Access Settings</td>
                        <td><i class="fas fa-check text-success"></i></td>
                        <td><i class="fas fa-times text-danger"></i></td>
                        <td><i class="fas fa-times text-danger"></i></td>
                        <td><i class="fas fa-times text-danger"></i></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Code Examples -->
    <div class="content-card">
        <div class="card-header">
            <h2 class="card-title">How to Protect Your Pages</h2>
        </div>
        <div class="card-body">
            <div class="code-example">
                <h4>1. Protect Settings Page (super_admin only)</h4>
                <pre><code>// At the top of settings.php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../../includes/permissions.php';

// Only super_admin can access
requireRole(['super_admin']);</code></pre>
            </div>

            <div class="code-example">
                <h4>2. Protect Multiple Roles</h4>
                <pre><code>// Allow super_admin and manager
requireRole(['super_admin', 'manager']);</code></pre>
            </div>

            <div class="code-example">
                <h4>3. All Authenticated Users</h4>
                <pre><code>// Any logged-in user can access
requireRole(['super_admin', 'manager', 'hr', 'staff']);</code></pre>
            </div>

            <div class="code-example">
                <h4>4. Check Role in Template</h4>
                <pre><code>// In your HTML templates
if (isSuperAdmin()) {
    // Show admin-only content
}

// Or for menu visibility
if (canSeeMenuItem('manager')) {
    // Show manager menu item
}</code></pre>
            </div>

            <div class="code-example">
                <h4>5. Using Session Directly</h4>
                <pre><code>// Check role from session
if ($_SESSION['admin_role'] === 'super_admin') {
    // Super admin code
}

// Or use helper function
if (hasRole(['super_admin', 'manager'])) {
    // Allowed roles
}</code></pre>
            </div>
        </div>
    </div>

    <!-- Test Links -->
    <div class="content-card">
        <div class="card-header">
            <h2 class="card-title">Test Links</h2>
        </div>
        <div class="card-body">
            <div class="btn-group">
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                <a href="pages.php" class="btn btn-secondary">
                    <i class="fas fa-file"></i> Pages
                </a>
                <a href="sections.php" class="btn btn-secondary">
                    <i class="fas fa-layer-group"></i> Sections
                </a>
                <?php if ($isSuperAdmin): ?>
                <a href="settings.php" class="btn btn-primary">
                    <i class="fas fa-cog"></i> Settings
                </a>
                <?php else: ?>
                <button class="btn btn-secondary" disabled title="Only super_admin can access">
                    <i class="fas fa-cog"></i> Settings (Restricted)
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
