<?php
/**
 * Sections Management - Modern CSS Editor Layout
 */

require_once __DIR__ . '/includes/header.php';

$pageTitle = 'Sections';

// Get all sections
$db = getDb();
$stmt = $db->query("SELECT s.*, p.title as page_title FROM sections s LEFT JOIN pages p ON s.page_id = p.id WHERE s.deleted_at IS NULL ORDER BY s.created_at DESC");
$sections = $stmt->fetchAll();

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    if (!validateCsrfToken($_GET['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid CSRF token');
    } else {
        $sectionId = (int)$_GET['id'];
        if (deleteSection($sectionId)) {
            setFlash('success', 'Section deleted successfully');
        } else {
            setFlash('danger', 'Failed to delete section');
        }
    }
    redirect('sections.php');
}

// Get section types from database
$stmt = $db->query("SELECT DISTINCT section_type FROM sections WHERE deleted_at IS NULL ORDER BY section_type");
$sectionTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="dashboard-container fade-in">
    <div class="dashboard-header">
        <h1 class="dashboard-title">Sections</h1>
        <p class="dashboard-subtitle">Manage reusable sections across your pages</p>
    </div>

    <!-- Stats -->
    <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 24px;">
        <div class="stat-card">
            <div class="stat-icon primary">
                <i class="fas fa-layer-group"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo count($sections); ?></h3>
                <p>Total Sections</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon info">
                <i class="fas fa-th-large"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo count($sectionTypes); ?></h3>
                <p>Section Types</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo count(array_filter($sections, function($s) { return $s['page_id']; })); ?></h3>
                <p>In Use</p>
            </div>
        </div>
    </div>

    <!-- Sections List -->
    <div class="content-card">
        <div class="card-header">
            <h2 class="card-title">All Sections</h2>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (!empty($sections)): ?>
                <div class="section-list" style="padding: 12px;">
                    <?php foreach ($sections as $section): ?>
                        <div class="section-item">
                            <div class="section-header">
                                <div class="section-title">
                                    <?php echo escape($section['title'] ?: 'Untitled Section'); ?>
                                    <span class="section-type"><?php echo escape($section['section_type']); ?></span>
                                    <?php if ($section['page_title']): ?>
                                        <span class="badge badge-secondary"><?php echo escape($section['page_title']); ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Global</span>
                                    <?php endif; ?>
                                </div>
                                <div class="section-actions">
                                    <?php if ($section['page_id']): ?>
                                        <a href="page-edit.php?id=<?php echo $section['page_id']; ?>" class="section-action-btn" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    <?php endif; ?>
                                    <a href="?action=delete&id=<?php echo $section['id']; ?>&csrf_token=<?php echo generateCsrfToken(); ?>" 
                                       class="section-action-btn delete" 
                                       title="Delete"
                                       data-no-confirm="true"
                                       onclick="return confirm('Are you sure you want to delete this section?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-layer-group"></i>
                    <h3>No sections yet</h3>
                    <p>Sections will appear here when you add them to pages</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
