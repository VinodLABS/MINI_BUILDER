<?php
/**
 * Create New Page - Modern CSS Editor Layout
 */

require_once __DIR__ . '/includes/header.php';

$pageTitle = 'Create Page';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid CSRF token');
    } else {
        $title = sanitize($_POST['title'] ?? '');
        $slug = sanitize($_POST['slug'] ?? '');
        $metaTitle = sanitize($_POST['meta_title'] ?? '');
        $metaDescription = sanitize($_POST['meta_description'] ?? '');
        $content = $_POST['content'] ?? '';
        $status = $_POST['status'] ?? 'draft';

        if (empty($title)) {
            setFlash('danger', 'Page title is required');
        } else {
            // Generate slug if empty
            if (empty($slug)) {
                $slug = generateSlug($title);
            } else {
                $slug = generateSlug($slug);
            }

            // Check if slug exists
            $db = getDb();
            $stmt = $db->prepare("SELECT id FROM pages WHERE slug = ? AND deleted_at IS NULL");
            $stmt->execute([$slug]);
            if ($stmt->fetch()) {
                setFlash('danger', 'A page with this slug already exists. Please choose a different slug.');
            } else {
                $pageId = createPage([
                    'title' => $title,
                    'slug' => $slug,
                    'meta_title' => $metaTitle,
                    'meta_description' => $metaDescription,
                    'content' => $content,
                    'status' => $status
                ]);

                if ($pageId) {
                    setFlash('success', 'Page created successfully');
                    redirect('page-edit.php?id=' . $pageId);
                } else {
                    setFlash('danger', 'Failed to create page');
                }
            }
        }
    }
}

$csrfToken = generateCsrfToken();
?>

<div class="dashboard-container fade-in">
    <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h1 class="dashboard-title">Create New Page</h1>
            <p class="dashboard-subtitle">Add a new page to your website</p>
        </div>
        <a href="pages.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i>
            Back to Pages
        </a>
    </div>

    <div class="content-card">
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                
                <div class="settings-grid">
                    <div class="form-group">
                        <label for="title">Page Title *</label>
                        <input type="text" id="title" name="title" class="form-control" required 
                               placeholder="Enter page title">
                    </div>
                    
                    <div class="form-group">
                        <label for="slug">URL Slug</label>
                        <input type="text" id="slug" name="slug" class="form-control" 
                               placeholder="e.g., about-us">
                        <small>Leave empty to auto-generate from title</small>
                    </div>
                </div>
                
                <div class="settings-grid">
                    <div class="form-group">
                        <label for="meta_title">Meta Title</label>
                        <input type="text" id="meta_title" name="meta_title" class="form-control" 
                               placeholder="SEO title">
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="draft">Draft</option>
                            <option value="publish">Publish</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="meta_description">Meta Description</label>
                    <textarea id="meta_description" name="meta_description" class="form-control" rows="3" 
                              placeholder="SEO description"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="content">Page Content</label>
                    <textarea id="content" name="content" class="form-control tinymce-editor" rows="10" 
                              placeholder="Page content (HTML supported)"></textarea>
                </div>
                
                <div style="display: flex; gap: 12px; margin-top: 24px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Create Page
                    </button>
                    <a href="pages.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
