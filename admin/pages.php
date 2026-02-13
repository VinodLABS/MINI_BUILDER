<?php
/**
 * Pages List - Modern CSS Editor Layout
 */

require_once __DIR__ . '/includes/header.php';

$pageTitle = 'Pages';
$pageActions = '<a href="page-create.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Page</a>';

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    if (!validateCsrfToken($_GET['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid CSRF token');
    } else {
        $pageId = (int)$_GET['id'];
        if (deletePage($pageId)) {
            setFlash('success', 'Page deleted successfully');
        } else {
            setFlash('danger', 'Failed to delete page');
        }
    }
    redirect('pages.php');
}

$pages = getAllPages();
?>

<div class="dashboard-container fade-in">
    <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h1 class="dashboard-title">Pages</h1>
            <p class="dashboard-subtitle">Manage all your website pages</p>
        </div>
        <a href="page-create.php" class="btn btn-primary">
            <i class="fas fa-plus"></i>
            New Page
        </a>
    </div>

    <div class="content-card">
        <div class="card-body" style="padding: 0;">
            <?php if (!empty($pages)): ?>
                <div class="section-list" style="padding: 12px;">
                    <?php foreach ($pages as $page): ?>
                        <div class="section-item">
                            <div class="section-header">
                                <div class="section-title">
                                    <?php echo escape($page['title']); ?>
                                    <span class="section-type <?php echo $page['status'] === 'publish' ? 'badge-success' : 'badge-secondary'; ?>">
                                        <?php echo $page['status']; ?>
                                    </span>
                                </div>
                                <div class="section-actions">
                                    <a href="page-edit.php?id=<?php echo $page['id']; ?>" class="section-action-btn" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="../?page=<?php echo urlencode($page['slug']); ?>" target="_blank" class="section-action-btn" title="Preview">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                    <a href="pages.php?action=delete&id=<?php echo $page['id']; ?>&csrf_token=<?php echo generateCsrfToken(); ?>" 
                                       class="section-action-btn delete" 
                                       title="Delete"
                                       data-no-confirm="true"
                                       onclick="return confirm('Are you sure you want to delete this page?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                            <div style="padding: 8px 16px; font-size: 12px; color: var(--text-muted);">
                                <code><?php echo escape($page['slug']); ?></code>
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
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
