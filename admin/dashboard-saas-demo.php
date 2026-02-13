<?php
/**
 * SaaS Dark Theme - Example Dashboard Layout
 * 
 * This file demonstrates how to use the modern dark theme
 * Copy components from this file to your existing admin pages.
 */

require_once __DIR__ . '/includes/header.php';

// Get dashboard data
$totalPages = count($allPages ?? []);
$totalUsers = 5; // Demo value
$totalSections = 5; // Demo value
$recentActivity = [
    ['action' => 'Page created', 'item' => 'Homepage', 'time' => '2 hours ago'],
    ['action' => 'Page updated', 'item' => 'About Us', 'time' => '5 hours ago'],
    ['action' => 'Template applied', 'item' => 'Contact', 'time' => '1 day ago'],
    ['action' => 'Settings changed', 'item' => 'General', 'time' => '2 days ago'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo $siteName; ?></title>
    <!-- Load existing admin styles -->
    <link rel="stylesheet" href="/mini_builder/assets/css/admin.css">
    <!-- Load the new SaaS dark theme -->
    <link rel="stylesheet" href="/mini_builder/assets/css/saas-dark-theme.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="saas-dark-theme">
    <div class="editor-layout">
        <!-- Main Navigation Sidebar -->
        <aside class="nav-sidebar">
            <div class="nav-header">
                <a href="dashboard.php" class="sidebar-logo">
                    <?php if (!empty($siteLogo)): ?>
                        <img src="<?php echo escape($siteLogo); ?>" alt="<?php echo escape($siteName); ?>" class="logo-image">
                    <?php else: ?>
                        <i class="fas fa-cube" style="font-size: 24px; color: var(--accent-primary);"></i>
                    <?php endif; ?>
                    <span class="logo-text"><?php echo escape($siteName); ?></span>
                </a>
            </div>
            
            <nav class="nav-menu">
                <div class="nav-section">
                    <a href="dashboard.php" class="nav-item active">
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
                    <a href="sections.php" class="nav-item">
                        <i class="fas fa-layer-group"></i>
                        <span>Sections</span>
                    </a>
                </div>
                
                <?php if ($isSuperAdmin): ?>
                <div class="nav-section">
                    <a href="templates.php" class="nav-item">
                        <i class="fas fa-palette"></i>
                        <span>Templates</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <a href="audit-logs.php" class="nav-item">
                        <i class="fas fa-history"></i>
                        <span>Audit Logs</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <a href="user_access.php" class="nav-item">
                        <i class="fas fa-users-cog"></i>
                        <span>User Access</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <a href="settings.php" class="nav-item">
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
                    <div class="user-name"><?php echo escape($admin['username']); ?></div>
                </div>
                <a href="logout.php" class="logout-btn" title="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="editor-main">
            <?php displayFlash(); ?>
            
            <div class="dashboard-container">
                <!-- Dashboard Header -->
                <header class="dashboard-header fade-down">
                    <div>
                        <h1 class="dashboard-title">Welcome back, <?php echo escape($admin['username']); ?>!</h1>
                        <p class="dashboard-subtitle">Here's what's happening with your site today.</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="page-create.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i>
                            New Page
                        </a>
                    </div>
                </header>

                <!-- Stats Grid -->
                <section class="stats-grid fade-up">
                    <div class="stat-card">
                        <div class="stat-icon primary">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $totalPages; ?></h3>
                            <p>Total Pages</p>
                        </div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> 12%</span>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon success">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $totalUsers; ?></h3>
                            <p>Active Users</p>
                        </div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> 5%</span>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon warning">
                            <i class="fas fa-layer-group"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $totalSections; ?></h3>
                            <p>Sections</p>
                        </div>
                        <span class="stat-trend down"><i class="fas fa-arrow-down"></i> 2%</span>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon info">
                            <i class="fas fa-eye"></i>
                        </div>
                        <div class="stat-info">
                            <h3>1.2K</h3>
                            <p>Views Today</p>
                        </div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> 8%</span>
                    </div>
                </section>

                <!-- Content Grid -->
                <section class="content-grid">
                    <!-- Recent Activity Card -->
                    <div class="content-card glow fade-up">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-clock"></i>
                                Recent Activity
                            </h3>
                            <a href="#" class="btn btn-ghost btn-sm">View All</a>
                        </div>
                        <div class="card-body">
                            <table class="data-table striped">
                                <thead>
                                    <tr>
                                        <th>Action</th>
                                        <th>Item</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentActivity as $activity): ?>
                                    <tr>
                                        <td><?php echo $activity['action']; ?></td>
                                        <td><span class="status-badge neutral"><?php echo $activity['item']; ?></span></td>
                                        <td><?php echo $activity['time']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Quick Actions Card -->
                    <div class="content-card glass fade-up">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-bolt"></i>
                                Quick Actions
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="flex flex-col gap-3">
                                <a href="page-create.php" class="btn btn-primary w-full">
                                    <i class="fas fa-plus-circle"></i>
                                    Create New Page
                                </a>
                                <a href="sections.php" class="btn btn-secondary w-full">
                                    <i class="fas fa-th-large"></i>
                                    Manage Sections
                                </a>
                                <a href="settings.php" class="btn btn-secondary w-full">
                                    <i class="fas fa-cog"></i>
                                    Site Settings
                                </a>
                                <a href="../" target="_blank" class="btn btn-ghost w-full">
                                    <i class="fas fa-external-link-alt"></i>
                                    View Live Site
                                </a>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Form Example Section -->
                <section class="content-grid" style="margin-top: 24px;">
                    <div class="content-card glow fade-up">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-edit"></i>
                                Form Components
                            </h3>
                        </div>
                        <div class="card-body">
                            <form class="demo-inputs">
                                <div class="form-group">
                                    <label class="form-label">Page Title</label>
                                    <input type="text" class="form-input glow" placeholder="Enter page title">
                                    <p class="form-hint">Give your page a descriptive title</p>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Template</label>
                                    <select class="form-select glow">
                                        <option>Default Template</option>
                                        <option>Landing Page</option>
                                        <option>Blog Post</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Description</label>
                                    <textarea class="form-textarea glow" placeholder="Enter description..."></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-check">
                                        <input type="checkbox" class="form-check-input" checked>
                                        <span class="form-check-label">Publish immediately</span>
                                    </label>
                                </div>
                                
                                <div class="flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i>
                                        Save Changes
                                    </button>
                                    <button type="button" class="btn btn-secondary">
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Toast Notification Demo -->
                    <div class="content-card glass fade-up">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-bell"></i>
                                Toast Notifications
                            </h3>
                        </div>
                        <div class="card-body">
                            <p class="text-secondary mb-3">Click buttons to see toast notifications:</p>
                            <div class="flex flex-col gap-2">
                                <button class="btn btn-primary" onclick="showToast('success', 'Success!', 'Your changes have been saved.')">
                                    <i class="fas fa-check"></i> Success Toast
                                </button>
                                <button class="btn btn-danger" onclick="showToast('error', 'Error!', 'Something went wrong.')">
                                    <i class="fas fa-times"></i> Error Toast
                                </button>
                                <button class="btn" style="background: rgba(245, 158, 11, 0.15); color: var(--warning);" onclick="showToast('warning', 'Warning', 'Please review your input.')">
                                    <i class="fas fa-exclamation"></i> Warning Toast
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Loading Skeleton Demo -->
                <section class="content-grid" style="margin-top: 24px;">
                    <div class="content-card glow fade-up">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-spinner"></i>
                                Loading States
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="flex flex-col gap-3">
                                <!-- Skeleton card -->
                                <div class="stat-card" style="opacity: 0.7;">
                                    <div class="skeleton skeleton-avatar"></div>
                                    <div class="flex-1">
                                        <div class="skeleton skeleton-title"></div>
                                        <div class="skeleton skeleton-text"></div>
                                    </div>
                                </div>
                                
                                <!-- Skeleton button -->
                                <div class="skeleton skeleton-button" style="width: 120px;"></div>
                                
                                <!-- Skeleton text -->
                                <div class="flex flex-col gap-2">
                                    <div class="skeleton skeleton-text"></div>
                                    <div class="skeleton skeleton-text"></div>
                                    <div class="skeleton skeleton-text" style="width: 70%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Status Badges Demo -->
                    <div class="content-card glass fade-up">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-tags"></i>
                                Status Badges
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="flex flex-wrap gap-2" style="margin-bottom: 16px;">
                                <span class="status-badge success">Published</span>
                                <span class="status-badge warning">Draft</span>
                                <span class="status-badge danger">Archived</span>
                                <span class="status-badge info">Pending</span>
                                <span class="status-badge neutral">Inactive</span>
                            </div>
                            <p class="text-secondary">Use status badges to indicate content state.</p>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- Theme Toggle Button -->
    <button class="theme-toggle" onclick="toggleTheme()" title="Toggle Theme">
        <i class="fas fa-moon"></i>
    </button>

    <script>
        // Toast notification function
        function showToast(type, title, message) {
            const container = document.getElementById('toastContainer');
            
            const toast = document.createElement('div');
            toast.className = `toast ${type === 'warning' ? 'glow' : ''}`;
            toast.innerHTML = `
                <div class="toast-icon ${type}">
                    <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'times' : type === 'warning' ? 'exclamation' : 'info'}"></i>
                </div>
                <div class="toast-content">
                    <div class="toast-title">${title}</div>
                    <div class="toast-message">${message}</div>
                </div>
                <button class="toast-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            container.appendChild(toast);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                toast.style.animation = 'fadeOut 0.3s ease forwards';
                setTimeout(() => toast.remove(), 300);
            }, 5000);
        }

        // Simple theme toggle (for demo purposes)
        function toggleTheme() {
            document.body.classList.toggle('saas-dark-theme');
        }

        // Add animation on scroll
        document.addEventListener('DOMContentLoaded', () => {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('fade-up');
                    }
                });
            }, { threshold: 0.1 });

            document.querySelectorAll('.stat-card, .content-card').forEach(el => {
                observer.observe(el);
            });
        });
    </script>

    <style>
        /* Additional animations for toast */
        @keyframes fadeOut {
            to {
                opacity: 0;
                transform: translateX(100%);
            }
        }
    </style>
</body>
</html>

<?php
// Include footer
require_once __DIR__ . '/includes/footer.php';
?>
