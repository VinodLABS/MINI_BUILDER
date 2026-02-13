<?php
/**
 * Admin Header - Modern CSS Editor Layout with Logo Support
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/permissions.php';

$auth->requireAuth();
$admin = $auth->getAdmin();

// Get current user role for RBAC
$userRole = $auth->getRole();
$isSuperAdmin = ($userRole === 'super_admin');

// Get all pages for the sidebar
$allPages = getAllPages();

// Get site settings for logo
$siteSettings = getSettings();
$siteLogo = !empty($siteSettings['site_logo']) ? $siteSettings['site_logo'] : '';
$siteName = !empty($siteSettings['site_name']) ? $siteSettings['site_name'] : SITE_NAME;
?>
<?php ob_start(); ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' . $siteName : $siteName; ?></title>
    <link rel="stylesheet" href="/mini_builder/assets/css/admin.css">
    <link rel="stylesheet" href="/mini_builder/assets/css/saas-dark-theme.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.tiny.cloud/1/zum6keowbsz3jruqne7jtxzk5x0w15ns0y2a7cslkagjx56m/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
</head>
<body class="saas-dark-theme">
    <div class="editor-layout">
        <!-- Main Navigation Sidebar -->
        <aside class="nav-sidebar">
            <div class="nav-header">
                <a href="dashboard.php" class="logo sidebar-logo">
                    <?php if (!empty($siteLogo)): ?>
                        <img src="<?php echo escape($siteLogo); ?>" alt="<?php echo escape($siteName); ?>" class="logo-image">
                    <?php else: ?>
                        <i class="fas fa-cube"></i>
                    <?php endif; ?>
                    <span class="logo-text"><?php echo escape($siteName); ?></span>
                </a>
            </div>
            
            <nav class="nav-menu">
                <div class="nav-section">
                    <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-th-large"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-header">
                        <i class="fas fa-file-alt"></i>
                        <span>Pages</span>
                        <a href="page-create.php" class="nav-add-btn" title="Create New Page">
                            <i class="fas fa-plus"></i>
                        </a>
                    </div>
                    <ul class="page-list">
                        <?php foreach ($allPages as $page): ?>
                            <li class="page-item" data-page-id="<?php echo $page['id']; ?>">
                                <a href="page-edit.php?id=<?php echo $page['id']; ?>" class="page-link <?php echo (basename($_SERVER['PHP_SELF']) === 'page-edit.php' && isset($_GET['id']) && $_GET['id'] == $page['id']) ? 'active' : ''; ?>">
                                    <span class="page-title"><?php echo escape($page['title']); ?></span>
                                </a>
                                <div class="page-actions">
                                    <a href="../?page=<?php echo urlencode($page['slug']); ?>" target="_blank" class="page-preview-btn" title="Preview">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                </div>
                            </li>
                        <?php endforeach; ?>
                        <?php if (empty($allPages)): ?>
                            <li class="page-item empty">
                                <span class="empty-text">No pages yet</span>
                                <a href="page-create.php" class="create-link">Create your first page</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <div class="nav-section">
                    <a href="sections.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'sections.php' ? 'active' : ''; ?>">
                        <i class="fas fa-layer-group"></i>
                        <span>Sections</span>
                    </a>
                </div>
                
                <!-- Extended Features: Templates (Manager+) -->
                <?php if (hasMinimumRole('manager')): ?>
                <div class="nav-section">
                    <a href="templates.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'templates.php' ? 'active' : ''; ?>">
                        <i class="fas fa-palette"></i>
                        <span>Templates</span>
                    </a>
                </div>
                <?php endif; ?>
                
                <!-- Extended Features: Audit Logs (Super Admin only) -->
                <?php if ($isSuperAdmin): ?>
                <div class="nav-section">
                    <a href="audit-logs.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'audit-logs.php' ? 'active' : ''; ?>">
                        <i class="fas fa-history"></i>
                        <span>Audit Logs</span>
                    </a>
                </div>
                <?php endif; ?>
                
                <?php if ($isSuperAdmin): ?>
                <div class="nav-section">
                    <a href="user_access.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'user_access.php' ? 'active' : ''; ?>">
                        <i class="fas fa-users-cog"></i>
                        <span>User Access</span>
                    </a>
                </div>
                <?php endif; ?>
                
                <?php if ($isSuperAdmin): ?>
                <div class="nav-section">
                    <a href="settings.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
                    </a>
                </div>
                <?php endif; ?>
            </nav>
            
            <div class="nav-footer">
                <div class="user-profile">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="user-info">
                        <span class="user-name"><?php echo escape($admin['username']); ?></span>
                    </div>
                </div>
                <a href="logout.php" class="logout-btn" title="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="editor-main">
            <?php displayFlash(); ?>
