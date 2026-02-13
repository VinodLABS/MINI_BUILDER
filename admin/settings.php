<?php
/**
 * Settings - Modern CSS Editor Layout with Logo Upload
 * 
 * This page is protected and only accessible by super_admin role.
 */

require_once __DIR__ . '/includes/header.php';

// RBAC: Only super_admin can access settings
requireRole(['super_admin']);

$pageTitle = 'Settings';

// Get current settings
$settings = getSettings();

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid CSRF token');
    } else {
        $siteName = sanitize($_POST['site_name'] ?? '');
        $siteTagline = sanitize($_POST['site_tagline'] ?? '');
        $siteUrl = sanitize($_POST['site_url'] ?? '');
        $adminEmail = sanitize($_POST['admin_email'] ?? '');
        $siteStatus = sanitize($_POST['site_status'] ?? 'live');
        $siteLogo = sanitize($_POST['site_logo'] ?? '');
        
        if (empty($siteName)) {
            setFlash('danger', 'Site name is required');
        } else {
            if (updateSettings([
                'site_name' => $siteName,
                'site_tagline' => $siteTagline,
                'site_url' => $siteUrl,
                'admin_email' => $adminEmail,
                'site_status' => $siteStatus,
                'site_logo' => $siteLogo
            ])) {
                setFlash('success', 'Settings updated successfully');
            } else {
                setFlash('danger', 'Failed to update settings');
            }
        }
    }
    redirect('settings.php');
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid CSRF token');
    } else {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Verify current password
        $db = getDb();
        $stmt = $db->prepare("SELECT password FROM admins WHERE id = ?");
        $stmt->execute([$admin['id']]);
        $storedPassword = $stmt->fetch()['password'];
        
        if (!password_verify($currentPassword, $storedPassword)) {
            setFlash('danger', 'Current password is incorrect');
        } elseif ($newPassword !== $confirmPassword) {
            setFlash('danger', 'New passwords do not match');
        } elseif (strlen($newPassword) < 6) {
            setFlash('danger', 'Password must be at least 6 characters');
        } else {
            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $admin['id']]);
            setFlash('success', 'Password changed successfully');
        }
    }
    redirect('settings.php');
}

$csrfToken = generateCsrfToken();
?>

<div class="dashboard-container fade-in">
    <div class="dashboard-header">
        <h1 class="dashboard-title">Settings</h1>
        <p class="dashboard-subtitle">Manage your website configuration</p>
    </div>

    <!-- Settings Grid -->
    <div class="content-grid" style="grid-template-columns: 2fr 1fr;">
        <!-- General Settings -->
        <div class="content-card">
            <div class="card-header">
                <h2 class="card-title">General Settings</h2>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <!-- Logo Upload -->
                    <div class="form-group">
                        <label>Site Logo</label>
                        <input type="hidden" id="site_logo" name="site_logo" value="<?php echo escape($settings['site_logo'] ?? ''); ?>">
                        <div class="logo-upload-wrapper">
                            <div class="logo-preview" id="logo-preview">
                                <?php if (!empty($settings['site_logo'])): ?>
                                    <img src="<?php echo escape($settings['site_logo']); ?>" alt="Logo">
                                <?php else: ?>
                                    <i class="fas fa-image"></i>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="image-upload-btn" data-input="site_logo" data-preview="logo-preview" data-type="logo">
                                <i class="fas fa-upload"></i>
                                <span>Upload Logo</span>
                            </button>
                        </div>
                        <small style="color: var(--text-muted); margin-top: 8px; display: block;">
                            Recommended: PNG or SVG with transparent background, max 200x60px
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="site_name">Site Name *</label>
                        <input type="text" id="site_name" name="site_name" class="form-control" 
                               value="<?php echo escape($settings['site_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="site_tagline">Site Tagline</label>
                        <input type="text" id="site_tagline" name="site_tagline" class="form-control" 
                               value="<?php echo escape($settings['site_tagline'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="site_url">Site URL</label>
                            <input type="url" id="site_url" name="site_url" class="form-control" 
                                   value="<?php echo escape($settings['site_url'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="site_status">Site Status</label>
                            <select id="site_status" name="site_status" class="form-control">
                                <option value="live" <?php echo ($settings['site_status'] ?? '') === 'live' ? 'selected' : ''; ?>>
                                    Live
                                </option>
                                <option value="maintenance" <?php echo ($settings['site_status'] ?? '') === 'maintenance' ? 'selected' : ''; ?>>
                                    Maintenance
                                </option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="admin_email">Admin Email</label>
                        <input type="email" id="admin_email" name="admin_email" class="form-control" 
                               value="<?php echo escape($settings['admin_email'] ?? ''); ?>">
                    </div>
                    
                    <button type="submit" name="save_settings" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Save Settings
                    </button>
                </form>
            </div>
        </div>

        <!-- Password Change -->
        <div class="content-card">
            <div class="card-header">
                <h2 class="card-title">Change Password</h2>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control" required minlength="6">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn btn-primary" style="width: 100%;">
                        <i class="fas fa-key"></i>
                        Change Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
