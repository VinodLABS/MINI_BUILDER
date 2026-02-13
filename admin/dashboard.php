<?php
/**
 * Admin Dashboard - Modern CSS Editor Layout
 */

require_once __DIR__ . '/includes/header.php';

$pageTitle = 'Dashboard';

// Get statistics
$pages = getAllPages();
$publishedPages = array_filter($pages, function($p) { return $p['status'] === 'publish'; });
$draftPages = array_filter($pages, function($p) { return $p['status'] === 'draft'; });

$db = getDb();
$stmt = $db->query("SELECT COUNT(*) as total FROM sections WHERE deleted_at IS NULL");
$totalSections = $stmt->fetch()['total'];
?>

<div class="dashboard-container fade-in">
    <div class="dashboard-header">
        <h1 class="dashboard-title">Welcome back!</h1>
        <p class="dashboard-subtitle">Here's an overview of your website</p>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon primary">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo count($pages); ?></h3>
                <p>Total Pages</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo count($publishedPages); ?></h3>
                <p>Published</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon warning">
                <i class="fas fa-edit"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo count($draftPages); ?></h3>
                <p>Drafts</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon info">
                <i class="fas fa-layer-group"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $totalSections; ?></h3>
                <p>Sections</p>
            </div>
        </div>
    </div>

    <!-- Content Grid -->
    <div class="content-grid">
        <!-- Recent Pages Card -->
        <div class="content-card">
            <div class="card-header">
                <h2 class="card-title">Recent Pages</h2>
                <a href="pages.php" class="btn btn-secondary btn-sm">View All</a>
            </div>
            <div class="card-body">
                <?php if (!empty($pages)): ?>
                    <div class="section-list">
                        <?php foreach (array_slice($pages, 0, 5) as $page): ?>
                            <div class="section-item">
                                <div class="section-header">
                                    <div class="section-title">
                                        <?php echo escape($page['title']); ?>
                                        <span class="section-type"><?php echo $page['status']; ?></span>
                                    </div>
                                    <div class="section-actions">
                                        <a href="page-edit.php?id=<?php echo $page['id']; ?>" class="section-action-btn" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="../?page=<?php echo urlencode($page['slug']); ?>" target="_blank" class="section-action-btn" title="Preview">
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-file-alt"></i>
                        <h3>No pages yet</h3>
                        <p>Create your first page to get started</p>
                        <a href="page-create.php" class="btn btn-primary">Create Page</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions Card -->
        <div class="content-card">
            <div class="card-header">
                <h2 class="card-title">Quick Actions</h2>
            </div>
            <div class="card-body">
                <div class="quick-actions" style="display: flex; flex-direction: column; gap: 12px;">
                    <a href="page-create.php" class="action-btn primary" style="width: 100%; justify-content: center;">
                        <i class="fas fa-plus"></i>
                        Create New Page
                    </a>
                    <a href="pages.php" class="action-btn secondary" style="width: 100%; justify-content: center;">
                        <i class="fas fa-list"></i>
                        Manage Pages
                    </a>
                    <a href="sections.php" class="action-btn secondary" style="width: 100%; justify-content: center;">
                        <i class="fas fa-layer-group"></i>
                        Manage Sections
                    </a>
                    <a href="settings.php" class="action-btn secondary" style="width: 100%; justify-content: center;">
                        <i class="fas fa-cog"></i>
                        Settings
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
